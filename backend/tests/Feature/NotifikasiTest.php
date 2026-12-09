<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Notifications\OrderUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function pending(): Order
    {
        return Order::where('status', 'menunggu_bayar')->whereNotNull('package_id')->firstOrFail();
    }

    public function test_pelanggan_dan_admin_diberi_email_saat_pesanan_dibuat(): void
    {
        Notification::fake();
        $user = User::where('email', 'rina@kedaikopisenja.id')->firstOrFail();
        $package = Package::where('slug', 'starter')->firstOrFail();

        $this->actingAs($user)->post('/keranjang/paket', ['package_id' => $package->id, 'intent' => 'order']);
        $this->post('/checkout', [
            'name' => 'Rina Kedai', 'phone' => '081200001111', 'method' => 'transfer', 'agree' => '1',
            'business_name' => 'Kedai Kopi Senja', 'business_type' => 'Kuliner', 'city' => 'Medan',
            'need' => 'Saya ingin website katalog menu dan pemesanan sederhana untuk kedai kopi.',
        ])->assertRedirectContains('/bayar');

        Notification::assertSentTo($user, OrderUpdate::class,
            fn ($n) => $n->event === OrderUpdate::DIBUAT);
        Notification::assertSentTo(
            User::where('email', 'admin@umkmgo.id')->firstOrFail(),
            OrderUpdate::class,
            fn ($n) => $n->event === OrderUpdate::ADMIN_BARU
        );
    }

    public function test_pelanggan_diberi_email_saat_pembayaran_diterima(): void
    {
        Notification::fake();
        $order = Order::where('status', 'verifikasi')->whereNotNull('package_id')->firstOrFail();
        $admin = User::where('email', 'admin@umkmgo.id')->firstOrFail();

        $this->actingAs($admin)->post("/admin/pesanan/{$order->code}/terima", [
            'pic' => \App\Support\Status::PICS[0],
            'eta' => now()->addDays(10)->toDateString(),
        ])->assertRedirect();

        Notification::assertSentTo($order->user, OrderUpdate::class,
            fn ($n) => $n->event === OrderUpdate::LUNAS);
    }

    public function test_pelanggan_diberi_email_saat_bukti_ditolak(): void
    {
        Notification::fake();
        $order = Order::where('status', 'verifikasi')->firstOrFail();
        $admin = User::where('email', 'admin@umkmgo.id')->firstOrFail();

        $this->actingAs($admin)->post("/admin/pesanan/{$order->code}/tolak", [
            'reason' => 'Nominal kurang dari total tagihan.',
        ])->assertRedirect();

        Notification::assertSentTo($order->user, OrderUpdate::class,
            fn ($n) => $n->event === OrderUpdate::DITOLAK && str_contains($n->extra, 'Nominal kurang'));
    }

    public function test_pelanggan_diberi_email_saat_website_online(): void
    {
        Notification::fake();
        $order = Order::where('status', 'uji_coba')->firstOrFail();
        $admin = User::where('email', 'admin@umkmgo.id')->firstOrFail();

        $this->actingAs($admin)->post("/admin/pesanan/{$order->code}/lanjut", [])->assertRedirect();

        Notification::assertSentTo($order->user, OrderUpdate::class,
            fn ($n) => $n->event === OrderUpdate::ONLINE);
    }

    public function test_kegagalan_smtp_tidak_menggagalkan_pesanan(): void
    {
        // Mailer yang pasti gagal: alur pesanan tetap harus selesai.
        config()->set('mail.default', 'smtp');
        config()->set('mail.mailers.smtp', [
            'transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1,
        ]);

        $user = User::where('email', 'rina@kedaikopisenja.id')->firstOrFail();
        $package = Package::where('slug', 'starter')->firstOrFail();

        $this->actingAs($user)->post('/keranjang/paket', ['package_id' => $package->id, 'intent' => 'order']);
        $this->post('/checkout', [
            'name' => 'Rina Kedai', 'phone' => '081200001111', 'method' => 'transfer', 'agree' => '1',
            'business_name' => 'Kedai Kopi Senja', 'business_type' => 'Kuliner', 'city' => 'Medan',
            'need' => 'Saya ingin website katalog menu dan pemesanan sederhana untuk kedai kopi.',
        ])->assertRedirectContains('/bayar');

        $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'status' => 'menunggu_bayar']);
    }

    public function test_isi_email_memuat_kode_pesanan_dan_total(): void
    {
        $order = $this->pending();
        $mail = (new OrderUpdate($order, OrderUpdate::DIBUAT))->toMail($order->user);
        $rendered = $mail->subject.' '.implode(' ', $mail->introLines).' '.implode(' ', $mail->outroLines);

        $this->assertStringContainsString($order->code, $rendered);
        $this->assertStringContainsString(\App\Support\Fmt::rp($order->total()), $rendered);
    }
}
