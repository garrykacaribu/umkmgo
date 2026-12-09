<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => \App\Http\Middleware\EnsureAdmin::class]);
        // Webhook Midtrans datang dari server mereka, bukan dari browser pengguna.
        $middleware->validateCsrfTokens(except: ['midtrans/notifikasi']);
        // Di hosting berbagi, HTTPS diterminasi di depan aplikasi.
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn ($request) => $request->user()?->isAdmin() ? route('admin.dashboard') : route('orders.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
