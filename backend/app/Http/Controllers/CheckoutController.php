<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Notifications\OrderUpdate;
use App\Support\Cart;
use App\Support\Notify;
use App\Support\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function show(Request $request, Cart $cart)
    {
        if ($cart->count() === 0) {
            return redirect()->route('cart');
        }
        $lines = $cart->lines();
        $package = $lines->firstWhere('kind', 'package')['model'] ?? null;
        return view('store.checkout', [
            'user' => $request->user(),
            'lines' => $lines,
            'total' => $cart->total(),
            'blocked' => $cart->blocked(),
            'package' => $package,
            'qrisEnabled' => Setting::get('qris') === '1',
            'targetOnly' => ! $package,
        ]);
    }

    public function store(Request $request, Cart $cart)
    {
        $lines = $cart->lines();
        if ($lines->isEmpty() || $cart->blocked()) {
            return redirect()->route('cart')->withErrors(['cart' => 'Keranjang belum bisa diproses. Tambahkan paket terlebih dahulu.']);
        }
        $package = $lines->firstWhere('kind', 'package')['model'] ?? null;
        $user = $request->user();

        // Pesanan khusus layanan tambahan untuk website yang sudah ada: data usaha diambil dari pesanan tujuan.
        $targetIds = $lines->pluck('target')->filter()->unique();
        $targets = Order::whereIn('id', $targetIds)->where('user_id', $user->id)->get();
        abort_if($targets->count() !== $targetIds->count(), 403);

        $methods = Setting::get('qris') === '1' ? ['transfer', 'qris'] : ['transfer'];
        $rules = [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'regex:/^(\+?62|0)8[0-9\-\s]{8,14}$/'],
            'method' => ['required', Rule::in($methods)],
            'agree' => ['accepted'],
        ];
        if ($package) {
            $rules += [
                'business_name' => ['required', 'string', 'max:120'],
                'business_type' => ['required', Rule::in(Status::BIZ_TYPES)],
                'city' => ['required', 'string', 'max:100'],
                'social' => ['nullable', 'string', 'max:150'],
                'need' => ['required', 'string', 'min:20', 'max:2000'],
                'domain' => ['nullable', 'regex:/^[a-z0-9-]{3,40}$/i'],
                'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
            ];
        }
        $data = $request->validate($rules, [
            'phone.regex' => 'Gunakan format 08xxxxxxxxxx atau +62, 10–13 digit.',
            'need.min' => 'Ceritakan minimal 20 karakter agar tim memahami kebutuhan Anda.',
            'domain.regex' => 'Gunakan huruf, angka, atau tanda hubung (3–40 karakter), tanpa spasi.',
            'agree.accepted' => 'Centang persetujuan Syarat & Ketentuan untuk melanjutkan.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ], [
            'name' => 'nama lengkap', 'phone' => 'nomor WhatsApp', 'business_name' => 'nama usaha',
            'business_type' => 'jenis usaha', 'city' => 'kota', 'need' => 'kebutuhan website', 'method' => 'metode pembayaran',
        ]);

        $order = DB::transaction(function () use ($data, $user, $lines, $package, $targets, $request, $cart) {
            $user->update([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'business_name' => $data['business_name'] ?? $user->business_name,
                'business_type' => $data['business_type'] ?? $user->business_type,
                'city' => $data['city'] ?? $user->city,
            ]);

            $first = $targets->first();
            $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '', $data['domain'] ?? ($data['business_name'] ?? 'usahaanda'))) ?: 'usahaanda';
            $maint = $lines->first(fn ($l) => $l['kind'] === 'addon' && $l['monthly'] && ! $l['target']);

            $order = Order::create([
                'code' => Order::nextCode(),
                'user_id' => $user->id,
                'package_id' => $package?->id,
                'business_name' => $data['business_name'] ?? $first?->business_name ?? $user->business_name ?? $user->name,
                'need' => $data['need'] ?? 'Layanan tambahan untuk '.$targets->pluck('code')->implode(', '),
                'social' => $data['social'] ?? null,
                'domain' => $package ? substr($slug, 0, 30).$package->domain_ext : null,
                'subtotal' => $lines->sum('total'),
                'unique_code' => random_int(101, 499),
                'payment_method' => $data['method'],
                'status' => 'menunggu_bayar',
                'pay_deadline' => now()->addDay(),
                'revisions_left' => $package?->revisions ?? 0,
                'materials' => array_fill_keys(array_keys(Status::MATERIALS), false),
                'maint_months' => $maint ? $maint['qty'] : 0,
            ]);

            if ($package && $request->hasFile('logo')) {
                $file = $request->file('logo');
                $order->logo_path = $file->store("orders/{$order->id}", 'local');
                $order->materials = array_merge($order->materials, ['logo' => true]);
                $order->save();
            }

            foreach ($lines as $l) {
                $order->items()->create([
                    'kind' => $l['kind'],
                    'package_id' => in_array($l['kind'], ['package', 'upgrade']) ? $l['model']->id : null,
                    'addon_id' => $l['kind'] === 'addon' ? $l['model']->id : null,
                    'target_order_id' => $l['target'],
                    'name' => $l['name'],
                    'price' => $l['unit_price'],
                    'qty' => $l['qty'],
                    'unit' => $l['kind'] === 'addon' ? $l['model']->unit : null,
                ]);
            }
            $order->log('pelanggan', 'Pesanan dibuat.');
            $cart->clear();
            return $order;
        });

        Notify::customer($order, OrderUpdate::DIBUAT);
        Notify::admins($order);

        return redirect()->route('orders.payment', $order)->with('ok', "Pesanan {$order->code} dibuat. Selesaikan pembayaran.");
    }
}
