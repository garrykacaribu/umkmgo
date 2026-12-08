<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Package;
use App\Support\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Cart $cart)
    {
        $lines = $cart->lines();
        $inCart = $lines->where('kind', 'addon')->whereNull('target')->pluck('model.id')->all();
        return view('store.cart', [
            'lines' => $lines,
            'total' => $cart->total(),
            'blocked' => $cart->blocked(),
            'moreAddons' => Addon::whereNotIn('id', $inCart)->get(),
        ]);
    }

    public function addPackage(Request $request, Cart $cart)
    {
        $data = $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
            'addons' => ['array'],
            'addons.*' => ['integer', 'exists:addons,id'],
            'intent' => ['nullable', 'in:cart,order'],
        ]);
        $package = Package::findOrFail($data['package_id']);
        abort_unless($package->is_visible, 404);
        $replaced = $cart->packageId() && $cart->packageId() !== $package->id;
        $cart->setPackage($package->id, $data['addons'] ?? []);

        if (($data['intent'] ?? 'cart') === 'order') {
            return redirect()->route('checkout');
        }
        return redirect()->route('cart')->with('ok', $replaced
            ? "Paket di keranjang diganti menjadi Paket {$package->name}."
            : "Paket {$package->name} masuk keranjang.");
    }

    public function addAddon(Request $request, Cart $cart)
    {
        $data = $request->validate(['addon_id' => ['required', 'exists:addons,id']]);
        $cart->addAddon((int) $data['addon_id']);
        return back()->with('ok', Addon::find($data['addon_id'])->name.' ditambahkan ke keranjang.');
    }

    public function update(Request $request, Cart $cart, int $index)
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:1', 'max:12']]);
        $cart->setQty($index, (int) $data['qty']);
        return redirect()->route('cart');
    }

    public function remove(Cart $cart, int $index)
    {
        $cart->remove($index);
        return redirect()->route('cart')->with('ok', 'Item dihapus dari keranjang.');
    }
}
