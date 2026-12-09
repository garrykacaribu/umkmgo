<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Notifications\OrderUpdate;
use App\Support\Fmt;
use App\Support\Notify;
use App\Support\Status;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public const FILTERS = [
        'semua' => 'Semua', 'verifikasi' => 'Perlu verifikasi', 'menunggu_bayar' => 'Menunggu bayar',
        'dikerjakan' => 'Dikerjakan', 'online' => 'Selesai', 'dibatalkan' => 'Dibatalkan',
    ];

    private function applyFilter($query, string $f)
    {
        return match ($f) {
            'semua' => $query,
            'dikerjakan' => $query->whereIn('status', Status::ACTIVE),
            default => $query->where('status', $f),
        };
    }

    public function index(Request $request)
    {
        $f = array_key_exists($request->query('status'), self::FILTERS) ? $request->query('status') : 'semua';
        $q = trim((string) $request->query('q'));

        $query = Order::with(['package', 'user'])->latest();
        $this->applyFilter($query, $f);
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('code', 'like', "%{$q}%")->orWhere('business_name', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
            });
        }

        $counts = collect(self::FILTERS)->map(fn ($l, $k) => $this->applyFilter(Order::query(), $k)->count());

        return view('admin.orders.index', [
            'orders' => $query->paginate(15)->withQueryString(),
            'filter' => $f, 'q' => $q, 'counts' => $counts,
        ]);
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', ['order' => $order->load(['package', 'items.targetOrder', 'logs', 'user'])]);
    }

    public function verify(Request $request, Order $order)
    {
        abort_unless($order->status === 'verifikasi', 409);
        $rules = $order->package_id ? [
            'pic' => ['required', Rule::in(Status::PICS)],
            'eta' => ['required', 'date', 'after_or_equal:today'],
        ] : [];
        $data = $request->validate($rules, ['eta.after_or_equal' => 'Tanggal tidak boleh sebelum hari ini.'], ['pic' => 'penanggung jawab', 'eta' => 'estimasi online']);

        // Pesanan yang lunas lewat Midtrans sudah dicatat pembayarannya oleh webhook;
        // langkah ini tinggal menjadwalkan pengerjaan.
        if ($order->paid_at === null) {
            $order->paid_at = now();
            $order->log('sistem', 'Pembayaran '.Fmt::rp($order->total()).' terverifikasi.');
            $order->applyLinkedItems();
        }

        if ($order->package_id) {
            $order->fill(['status' => 'konsultasi', 'konsultasi_at' => now(), 'pic' => $data['pic'], 'eta' => $data['eta']])->save();
            $order->log('tim', "Penanggung jawab: {$data['pic']}. Jadwal konsultasi akan dikirim lewat WhatsApp.");
            Notify::customer($order, OrderUpdate::LUNAS);
        } else {
            $order->save();
            $order->markOnline();
            Notify::customer($order, OrderUpdate::ONLINE);
        }
        return back()->with('ok', "Pembayaran {$order->code} diterima.");
    }

    public function reject(Request $request, Order $order)
    {
        abort_unless($order->status === 'verifikasi', 409);
        // Dana gateway sudah masuk, jadi tidak ada bukti yang bisa ditolak.
        abort_if($order->paidByGateway(), 409, 'Pesanan ini sudah lunas otomatis dan tidak bisa ditolak.');
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:500']], [
            'reason.min' => 'Tulis alasan minimal 10 karakter agar pelanggan tahu yang harus diperbaiki.',
        ]);
        $order->update(['status' => 'menunggu_bayar', 'proof_path' => null, 'proof_name' => null, 'pay_deadline' => now()->addDay()]);
        $order->log('tim', "Bukti pembayaran ditolak: {$data['reason']} Mohon unggah ulang.");
        Notify::customer($order, OrderUpdate::DITOLAK, $data['reason']);
        return back()->with('info', "Bukti {$order->code} ditolak. Pelanggan diminta mengunggah ulang.");
    }

    public function advance(Request $request, Order $order)
    {
        $next = Status::NEXT[$order->status] ?? null;
        abort_unless($next, 409);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        if ($next === 'online') {
            $order->markOnline();
        } else {
            $order->fill(['status' => $next, $next.'_at' => now()])->save();
        }
        $label = Status::STAGES[Status::STAGE_INDEX[$next]]['label'];
        $order->log('sistem', "Pesanan masuk tahap {$label}.");
        if (! empty($data['note'])) {
            $order->log('tim', $data['note']);
        } elseif ($next === 'uji_coba') {
            $order->log('tim', 'Pratinjau siap dicoba di pratinjau.umkmgo.id/'.$order->slug().'.');
        }
        Notify::customer($order, $next === 'online' ? OrderUpdate::ONLINE : OrderUpdate::TAHAP, $data['note'] ?? '');

        return back()->with('ok', "{$order->code} dipindahkan ke {$label}.");
    }

    public function note(Request $request, Order $order)
    {
        $data = $request->validate(['text' => ['required', 'string', 'min:5', 'max:1000']], ['text.min' => 'Tulis catatan minimal 5 karakter.']);
        $order->log('tim', $data['text']);
        return back()->with('ok', 'Catatan ditambahkan.');
    }

    public function cancel(Order $order)
    {
        abort_unless($order->status === 'menunggu_bayar', 409);
        $order->update(['status' => 'dibatalkan']);
        $order->log('tim', 'Pesanan dibatalkan karena belum ada pembayaran.');
        return back()->with('info', "Pesanan {$order->code} dibatalkan.");
    }

    public function remind(Order $order)
    {
        $order->log('tim', 'Pengingat pembayaran dikirim ke WhatsApp pelanggan.');
        return back()->with('info', 'Pengingat dicatat. Pengiriman WhatsApp otomatis belum diaktifkan.');
    }
}
