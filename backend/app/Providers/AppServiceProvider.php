<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\Setting;
use App\Models\Ticket;
use App\Support\Cart;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Cart::class);
    }

    public function boot(): void
    {
        // Di hosting berbagi, HTTPS diterminasi di proksi sehingga Laravel
        // mengira koneksinya http dan membuat tautan yang salah.
        if ($this->app->environment('production') || env('FORCE_HTTPS', false)) {
            URL::forceScheme('https');
        }

        View::composer('layouts.app', function ($view) {
            $view->with('cartCount', app(Cart::class)->count());
        });

        View::composer('*', function ($view) {
            if (! $view->offsetExists('site')) {
                static $site = null;
                $site ??= Schema::hasTable('settings') ? Setting::all_values() : Setting::DEFAULTS;
                $view->with('site', $site);
            }
        });

        View::composer('layouts.admin', function ($view) {
            $view->with('adminCounts', [
                'verifikasi' => Order::where('status', 'verifikasi')->count(),
                'tiket' => Ticket::where('status', 'terbuka')->count(),
            ]);
        });
    }
}
