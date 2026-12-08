<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Order;
use App\Models\Package;
use App\Support\Cart;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), ['tiket', 'perawatan', 'upgrade', 'faq']) ? $request->query('tab') : 'tiket';
        $user = $request->user();
        return view('support.index', [
            'tab' => $tab,
            'tickets' => $user->tickets()->with('order')->latest('updated_at')->get(),
            'sites' => $user->orders()->with('package')->whereNotNull('package_id')->where('status', '!=', 'dibatalkan')->latest()->get(),
            'maintAddon' => Addon::where('slug', 'perawatan')->first(),
            'packages' => Package::visible()->get(),
            'faq' => HomeController::faq(),
        ]);
    }

    public function maintenance(Request $request, Order $order, Cart $cart)
    {
        abort_unless($order->user_id === $request->user()->id && $order->status === 'online', 404);
        $data = $request->validate(['months' => ['required', 'in:1,3,6,12']]);
        $addon = Addon::where('slug', 'perawatan')->firstOrFail();
        $cart->setTargetedAddon($addon->id, (int) $data['months'], $order->id, $order->code);
        return redirect()->route('cart')->with('ok', "Perawatan {$data['months']} bulan untuk ".($order->domain ?? $order->business_name).' masuk keranjang.');
    }

    public function upgrade(Request $request, Order $order, Cart $cart)
    {
        abort_unless($order->user_id === $request->user()->id && $order->package_id, 404);
        abort_if(in_array($order->status, ['menunggu_bayar', 'dibatalkan']), 409);
        $data = $request->validate(['package_id' => ['required', 'exists:packages,id']]);
        $to = Package::findOrFail($data['package_id']);
        abort_unless($to->is_visible && $to->price > $order->package->price, 422);
        $cart->addUpgrade($order->package_id, $to->id, $order->id, $order->code);
        return redirect()->route('cart')->with('ok', 'Upgrade masuk keranjang. Anda hanya membayar selisih harga.');
    }
}
