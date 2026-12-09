<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Support\Fmt;
use App\Notifications\OrderUpdate;
use App\Support\Midtrans;
use App\Support\Notify;
use App\Support\Status;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /** Pelanggan hanya boleh membuka pesanan miliknya sendiri. */
    private function own(Request $request, Order $order): Order
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        return $order->load(['package', 'items', 'logs']);
    }

    public function index(Request $request)
    {
        $orders = $request->user()->orders()->with('package')->latest()->get();
        return view('orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order)
    {
        $order = $this->own($request, $order);
        return view('orders.show', compact('order'));
    }

    public function payment(Request $request, Order $order)
    {
        $order = $this->own($request, $order);
        if ($order->status !== 'menunggu_bayar') {
            return redirect()->route('orders.show', $order)->with('info', 'Pembayaran untuk pesanan ini sudah dikirim.');
        }
        $pay = app(Midtrans::class);
        return view('orders.payment', [
            'order' => $order,
            'site' => Setting::all_values(),
            'onlinePay' => $pay->enabled(),
            'snapScript' => $pay->snapScript(),
            'snapClientKey' => $pay->clientKey(),
            'snapSandbox' => ! $pay->production(),
        ]);
    }

    public function method(Request $request, Order $order)
    {
        $order = $this->own($request, $order);
        $methods = Setting::get('qris') === '1' ? ['transfer', 'qris'] : ['transfer'];
        $data = $request->validate(['method' => ['required', Rule::in($methods)]]);
        if ($order->status === 'menunggu_bayar') {
            $order->update(['payment_method' => $data['method']]);
        }
        return redirect()->route('orders.payment', $order);
    }

    public function uploadProof(Request $request, Order $order)
    {
        $order = $this->own($request, $order);
        abort_unless($order->status === 'menunggu_bayar', 409, 'Pesanan ini tidak sedang menunggu pembayaran.');
        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'proof.required' => 'Unggah bukti pembayaran terlebih dahulu.',
            'proof.max' => 'Ukuran file melebihi 5 MB. Pilih file yang lebih kecil.',
            'proof.mimes' => 'Gunakan file JPG, PNG, atau PDF.',
        ]);
        $file = $request->file('proof');
        $order->update([
            'proof_path' => $file->store("orders/{$order->id}", 'local'),
            'proof_name' => $file->getClientOriginalName(),
            'status' => 'verifikasi',
        ]);
        $order->log('pelanggan', 'Mengunggah bukti pembayaran '.Fmt::rp($order->total()).'.');
        // Admin perlu tahu ada bukti baru yang menunggu diperiksa.
        Notify::admins($order);

        return redirect()->route('orders.success', $order);
    }

    public function success(Request $request, Order $order)
    {
        $order = $this->own($request, $order);
        return view('orders.success', compact('order'));
    }

    public function invoice(Request $request, Order $order)
    {
        $order = $this->own($request, $order);
        return view('orders.invoice', ['order' => $order, 'site' => Setting::all_values()]);
    }

    public function materials(Request $request, Order $order)
    {
        $order = $this->own($request, $order);
        abort_unless($order->package_id && in_array($order->status, ['konsultasi', 'pengerjaan']), 409);
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*' => [Rule::in(array_keys(Status::MATERIALS))],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,pdf,zip,xlsx,docx', 'max:10240'],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['items.required' => 'Centang minimal satu materi yang Anda kirim.']);

        $materials = $order->materialList();
        foreach ($data['items'] as $k) {
            $materials[$k] = true;
        }
        $order->update(['materials' => $materials]);

        $labels = collect($data['items'])->map(fn ($k) => mb_strtolower(Status::MATERIALS[$k]))->implode(', ');
        $files = $request->file('files', []);
        if ($files) {
            foreach ($files as $f) {
                $order->log('pelanggan', 'Lampiran materi.', $f->store("orders/{$order->id}", 'local'), $f->getClientOriginalName());
            }
        }
        $order->log('pelanggan', "Mengirim materi: {$labels}.".(! empty($data['note']) ? ' Catatan: '.$data['note'] : ''));
        return back()->with('ok', 'Materi terkirim. Tim akan memeriksanya.');
    }

    public function revision(Request $request, Order $order)
    {
        $order = $this->own($request, $order);
        abort_unless($order->status === 'uji_coba', 409);
        if ($order->revisions_left < 1) {
            return back()->withErrors(['text' => 'Kuota revisi sudah habis.']);
        }
        $data = $request->validate(['text' => ['required', 'string', 'min:15', 'max:2000']], [
            'text.min' => 'Jelaskan perubahan minimal 15 karakter agar tim tidak salah paham.',
        ]);
        $order->decrement('revisions_left');
        $order->log('pelanggan', 'Mengajukan revisi: '.$data['text']);
        return back()->with('ok', "Revisi terkirim. Sisa kuota {$order->revisions_left} kali.");
    }

    public function approve(Request $request, Order $order)
    {
        $order = $this->own($request, $order);
        abort_unless($order->status === 'uji_coba', 409);
        $order->markOnline();
        $order->log('pelanggan', 'Menyetujui hasil akhir.');
        $order->log('sistem', "Website {$order->domain} online.");
        return back()->with('ok', "Selamat, {$order->domain} sudah online.");
    }
}
