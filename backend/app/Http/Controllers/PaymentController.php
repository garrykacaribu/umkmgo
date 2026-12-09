<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Notifications\OrderUpdate;
use App\Support\Midtrans;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Pembayaran otomatis lewat Midtrans Snap.
 * Transfer manual tetap tersedia dan ditangani OrderController.
 */
class PaymentController extends Controller
{
    public function __construct(private readonly Midtrans $midtrans) {}

    /** Minta token Snap, lalu kembali ke halaman pembayaran yang akan membuka popup. */
    public function snap(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        abort_unless($order->status === 'menunggu_bayar', 409, 'Pesanan ini tidak sedang menunggu pembayaran.');

        if (! $this->midtrans->enabled()) {
            return back()->withErrors(['pay' => 'Pembayaran online belum diaktifkan. Silakan gunakan transfer manual.']);
        }

        try {
            $token = $this->midtrans->createToken($order->load(['items', 'user']));
        } catch (RuntimeException $e) {
            return back()->withErrors(['pay' => $e->getMessage().' Silakan coba lagi atau gunakan transfer manual.']);
        }

        return redirect()->route('orders.payment', $order)->with('snap_token', $token);
    }

    /**
     * Webhook Midtrans. Tidak memakai sesi maupun CSRF, jadi keasliannya
     * dibuktikan sepenuhnya oleh signature_key.
     */
    public function notify(Request $request)
    {
        $payload = $request->all();
        $orderId = (string) ($payload['order_id'] ?? '');

        if ($orderId === '' || ! $this->midtrans->signatureValid($payload)) {
            Log::warning('Notifikasi Midtrans ditolak: signature tidak cocok.', ['order_id' => $orderId]);
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $order = Order::where('midtrans_order_id', $orderId)->first();
        if (! $order) {
            Log::warning('Notifikasi Midtrans untuk pesanan yang tidak dikenal.', ['order_id' => $orderId]);
            return response()->json(['message' => 'Pesanan tidak ditemukan.'], 404);
        }

        $type = (string) ($payload['payment_type'] ?? 'midtrans');

        switch ($this->midtrans->outcome($payload)) {
            case 'paid':
                // Hanya kirim email pada notifikasi pertama; Midtrans mengulang kiriman.
                if ($order->settleByGateway($type)) {
                    Notify::customer($order, $order->status === 'online' ? OrderUpdate::ONLINE : OrderUpdate::LUNAS);
                    Notify::admins($order);
                }
                break;
            case 'failed':
                $order->failGateway($type, (string) ($payload['transaction_status'] ?? ''));
                break;
            default:
                $order->forceFill(['midtrans_status' => 'pending', 'midtrans_type' => $type])->save();
        }

        return response()->json(['message' => 'OK']);
    }
}
