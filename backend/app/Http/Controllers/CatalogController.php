<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Package;
use App\Support\Cart;

class CatalogController extends Controller
{
    public function index(Cart $cart)
    {
        return view('store.catalog', [
            'packages' => Package::visible()->get(),
            'addons' => Addon::orderBy('id')->get(),
            'cartPackageId' => $cart->packageId(),
            'cartAddonIds' => collect($cart->raw())->where('kind', 'addon')->whereNull('target_order_id')->pluck('addon_id')->all(),
        ]);
    }

    public function show(Package $package)
    {
        abort_unless($package->is_visible, 404);
        return view('store.package', [
            'package' => $package,
            'addons' => Addon::orderBy('id')->get(),
        ]);
    }
}
