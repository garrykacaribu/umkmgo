<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publik
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/paket', [CatalogController::class, 'index'])->name('catalog');
Route::get('/paket/{package}', [CatalogController::class, 'show'])->name('package.show');
Route::get('/syarat-ketentuan', [HomeController::class, 'terms'])->name('terms');
Route::get('/kebijakan-privasi', [HomeController::class, 'privacy'])->name('privacy');

// Keranjang (boleh tanpa login)
Route::get('/keranjang', [CartController::class, 'index'])->name('cart');
Route::post('/keranjang/paket', [CartController::class, 'addPackage'])->name('cart.package');
Route::post('/keranjang/layanan', [CartController::class, 'addAddon'])->name('cart.addon');
Route::patch('/keranjang/{index}', [CartController::class, 'update'])->whereNumber('index')->name('cart.update');
Route::delete('/keranjang/{index}', [CartController::class, 'remove'])->whereNumber('index')->name('cart.remove');

// Webhook Midtrans — tanpa sesi & CSRF, keasliannya dibuktikan signature_key.
Route::post('/midtrans/notifikasi', [PaymentController::class, 'notify'])->name('midtrans.notify');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::get('/lupa-password', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/lupa-password', [PasswordController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'update'])->name('password.update');
});
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Pelanggan
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/pesanan/{order}/bayar', [OrderController::class, 'payment'])->name('orders.payment');
    Route::post('/pesanan/{order}/metode', [OrderController::class, 'method'])->name('orders.method');
    Route::post('/pesanan/{order}/bayar-online', [PaymentController::class, 'snap'])
        ->middleware('throttle:12,1')->name('orders.snap');
    Route::post('/pesanan/{order}/bukti', [OrderController::class, 'uploadProof'])->name('orders.proof');
    Route::get('/pesanan/{order}/berhasil', [OrderController::class, 'success'])->name('orders.success');
    Route::get('/pesanan/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
    Route::post('/pesanan/{order}/materi', [OrderController::class, 'materials'])->name('orders.materials');
    Route::post('/pesanan/{order}/revisi', [OrderController::class, 'revision'])->name('orders.revision');
    Route::post('/pesanan/{order}/setujui', [OrderController::class, 'approve'])->name('orders.approve');

    Route::get('/bantuan', [SupportController::class, 'index'])->name('support');
    Route::post('/bantuan/perawatan/{order}', [SupportController::class, 'maintenance'])->name('support.maintenance');
    Route::post('/bantuan/upgrade/{order}', [SupportController::class, 'upgrade'])->name('support.upgrade');

    Route::get('/tiket/baru', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tiket', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tiket/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tiket/{ticket}/balas', [TicketController::class, 'reply'])->name('tickets.reply');
    Route::post('/tiket/{ticket}/selesai', [TicketController::class, 'close'])->name('tickets.close');

    // Unduh file privat (bukti bayar, materi, lampiran tiket) — dicek kepemilikannya
    Route::get('/berkas/pesanan/{order}/bukti', [FileController::class, 'proof'])->name('files.proof');
    Route::get('/berkas/log/{log}', [FileController::class, 'log'])->name('files.log');
    Route::get('/berkas/tiket/{message}', [FileController::class, 'ticket'])->name('files.ticket');
});

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/pesanan', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order}/terima', [Admin\OrderController::class, 'verify'])->name('orders.verify');
    Route::post('/pesanan/{order}/tolak', [Admin\OrderController::class, 'reject'])->name('orders.reject');
    Route::post('/pesanan/{order}/lanjut', [Admin\OrderController::class, 'advance'])->name('orders.advance');
    Route::post('/pesanan/{order}/catatan', [Admin\OrderController::class, 'note'])->name('orders.note');
    Route::post('/pesanan/{order}/batal', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/pesanan/{order}/pengingat', [Admin\OrderController::class, 'remind'])->name('orders.remind');

    Route::get('/paket', [Admin\PackageController::class, 'index'])->name('packages.index');
    Route::get('/paket/baru', [Admin\PackageController::class, 'create'])->name('packages.create');
    Route::post('/paket', [Admin\PackageController::class, 'store'])->name('packages.store');
    Route::get('/paket/{package}/ubah', [Admin\PackageController::class, 'edit'])->name('packages.edit');
    Route::put('/paket/{package}', [Admin\PackageController::class, 'update'])->name('packages.update');
    Route::post('/paket/{package}/tampil', [Admin\PackageController::class, 'toggle'])->name('packages.toggle');
    Route::delete('/paket/{package}', [Admin\PackageController::class, 'destroy'])->name('packages.destroy');
    Route::get('/layanan/{addon}/ubah', [Admin\PackageController::class, 'editAddon'])->name('addons.edit');
    Route::put('/layanan/{addon}', [Admin\PackageController::class, 'updateAddon'])->name('addons.update');

    Route::get('/pelanggan', [Admin\CustomerController::class, 'index'])->name('customers.index');

    Route::get('/tiket', [Admin\TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tiket/{ticket}', [Admin\TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tiket/{ticket}/balas', [Admin\TicketController::class, 'reply'])->name('tickets.reply');
    Route::post('/tiket/{ticket}/status', [Admin\TicketController::class, 'status'])->name('tickets.status');

    Route::get('/pengaturan', [Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/pengaturan', [Admin\SettingController::class, 'update'])->name('settings.update');
});
