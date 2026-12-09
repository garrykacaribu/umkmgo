<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Pembungkus tipis Midtrans Snap lewat HTTP langsung, tanpa SDK tambahan.
 * Dokumentasi: https://docs.midtrans.com/docs/snap-snap-integration-guide
 */
class Midtrans
{
    /** Status Midtrans yang berarti dana sudah masuk. */
    public const PAID = ['capture', 'settlement'];

    /** Status Midtrans yang berarti transaksi gagal atau batal. */
    public const FAILED = ['deny', 'cancel', 'expire', 'failure'];

    public function enabled(): bool
    {
        return (bool) config('midtrans.enabled') && $this->serverKey() !== '' && $this->clientKey() !== '';
    }

    public function production(): bool
    {
        return (bool) config('midtrans.production');
    }

    public function clientKey(): string
    {
        return (string) config('midtrans.client_key');
    }

    private function serverKey(): string
    {
        return (string) config('midtrans.server_key');
    }

    /** Alamat API Snap: sandbox selama akun produksi belum aktif. */
    public function snapApi(): string
    {
        return $this->production()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    /** Alamat skrip snap.js yang dimuat di halaman pembayaran. */
    public function snapScript(): string
    {
        return $this->production()
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Buat ID transaksi baru untuk satu percobaan pembayaran.
     * Midtrans menolak order_id yang diulang, jadi nomor percobaan ditempel di belakang.
     */
    public function newOrderId(Order $order): string
    {
        $order->pay_attempt = (int) $order->pay_attempt + 1;
        return $order->code.'-'.$order->pay_attempt;
    }

    /** Susun badan permintaan Snap. Jumlah item harus sama persis dengan gross_amount. */
    public function payload(Order $order, string $orderId): array
    {
        $items = $order->items->map(fn ($i) => [
            'id' => (string) $i->id,
            'name' => mb_substr($i->name, 0, 50),
            'price' => (int) $i->price,
            'quantity' => (int) $i->qty,
        ])->values()->all();

        // Kode unik tetap dihitung agar total di Midtrans sama dengan total di invoice.
        if ($order->unique_code > 0) {
            $items[] = ['id' => 'kode-unik', 'name' => 'Kode unik', 'price' => (int) $order->unique_code, 'quantity' => 1];
        }

        $user = $order->user;
        $name = trim((string) ($user->name ?? $order->business_name));
        $space = strpos($name, ' ');

        return [
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $order->total()],
            'item_details' => $items,
            'customer_details' => [
                'first_name' => mb_substr($space === false ? $name : substr($name, 0, $space), 0, 20),
                'last_name' => $space === false ? '' : mb_substr(substr($name, $space + 1), 0, 20),
                'email' => $user->email ?? null,
                'phone' => $user->phone ?? null,
            ],
            'callbacks' => ['finish' => route('orders.show', $order)],
            'expiry' => ['unit' => 'hour', 'duration' => 24],
        ];
    }

    /**
     * Minta token Snap ke Midtrans dan simpan ID transaksinya di pesanan.
     *
     * @throws RuntimeException bila Midtrans menolak permintaan.
     */
    public function createToken(Order $order): string
    {
        abort_unless($this->enabled(), 409, 'Pembayaran online belum diaktifkan.');

        $orderId = $this->newOrderId($order);
        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->timeout((int) config('midtrans.timeout', 20))
            ->post($this->snapApi(), $this->payload($order, $orderId));

        if (! $response->successful() || ! $response->json('token')) {
            Log::warning('Midtrans menolak permintaan token.', [
                'order' => $order->code,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new RuntimeException('Midtrans tidak dapat membuat halaman pembayaran saat ini.');
        }

        $order->forceFill([
            'midtrans_order_id' => $orderId,
            'midtrans_status' => 'pending',
        ])->save();

        return (string) $response->json('token');
    }

    /** Cocokkan signature_key dari webhook agar notifikasi palsu ditolak. */
    public function signatureValid(array $payload): bool
    {
        $expected = hash('sha512',
            ($payload['order_id'] ?? '').
            ($payload['status_code'] ?? '').
            ($payload['gross_amount'] ?? '').
            $this->serverKey()
        );

        return hash_equals($expected, (string) ($payload['signature_key'] ?? ''));
    }

    /** Terjemahkan transaction_status Midtrans menjadi tiga keadaan yang dipakai aplikasi. */
    public function outcome(array $payload): string
    {
        $status = (string) ($payload['transaction_status'] ?? '');
        $fraud = (string) ($payload['fraud_status'] ?? 'accept');

        if ($status === 'capture' && $fraud === 'challenge') {
            return 'pending';
        }
        if (in_array($status, self::PAID, true)) {
            return 'paid';
        }
        if (in_array($status, self::FAILED, true)) {
            return 'failed';
        }
        return 'pending';
    }
}
