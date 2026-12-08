<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Package;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UmkmgoFlowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function rina(): User
    {
        return User::where('email', 'rina@kedaikopisenja.id')->firstOrFail();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@umkmgo.id')->firstOrFail();
    }

    public function test_halaman_publik_bisa_dibuka(): void
    {
        $this->get('/')->assertOk()->assertSee('tanpa ribet urusan teknis');
        $this->get('/paket')->assertOk()->assertSee('Rp999.000')->assertSee('Bandingkan isi paket');
        $this->get('/paket/business')->assertOk()->assertSee('Paket Business');
        $this->get('/keranjang')->assertOk()->assertSee('Keranjang masih kosong');
        $this->get('/masuk')->assertOk();
        $this->get('/daftar')->assertOk();
    }

    public function test_tamu_diarahkan_ke_login_saat_checkout(): void
    {
        $this->get('/checkout')->assertRedirect('/masuk');
        $this->get('/pesanan')->assertRedirect('/masuk');
    }

    public function test_login_salah_dan_benar(): void
    {
        $this->post('/masuk', ['email' => 'rina@kedaikopisenja.id', 'password' => 'salah123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/masuk', ['email' => 'rina@kedaikopisenja.id', 'password' => 'demo1234'])
            ->assertRedirect('/pesanan');
        $this->assertAuthenticatedAs($this->rina());
    }

    public function test_daftar_akun_baru(): void
    {
        $this->post('/daftar', [
            'name' => 'Budi Santoso', 'email' => 'budi@warungbudi.id', 'phone' => '081200001234',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'agree' => '1',
        ])->assertRedirect('/pesanan');
        $this->assertDatabaseHas('users', ['email' => 'budi@warungbudi.id', 'role' => 'customer']);
    }

    public function test_alur_lengkap_pesan_bayar_verifikasi_sampai_online(): void
    {
        Storage::fake('local');
        $business = Package::where('slug', 'business')->first();
        $rina = $this->rina();

        // 1. Pilih paket + perawatan, lalu checkout
        $this->actingAs($rina)->post('/keranjang/paket', ['package_id' => $business->id, 'addons' => [1], 'intent' => 'order'])
            ->assertRedirect('/checkout');
        $this->get('/checkout')->assertOk()->assertSee('Data usaha');

        // validasi form
        $this->post('/checkout', [])->assertSessionHasErrors(['business_name', 'need', 'agree']);

        $this->post('/checkout', [
            'name' => 'Rina Siregar', 'phone' => '081200001101', 'business_name' => 'Warung Senja', 'business_type' => 'Kuliner',
            'city' => 'Medan', 'need' => 'Website menu warung dengan tombol pesan WhatsApp dan lokasi.', 'domain' => 'warungsenja',
            'method' => 'transfer', 'agree' => '1',
        ])->assertRedirect();

        $order = Order::where('business_name', 'Warung Senja')->firstOrFail();
        $this->assertSame('menunggu_bayar', $order->status);
        $this->assertSame(999000 + 100000, $order->subtotal);
        $this->assertSame('warungsenja.com', $order->domain);
        $this->assertCount(2, $order->items);

        // 2. Bayar: tanpa file ditolak, dengan file berhasil
        $this->get("/pesanan/{$order->code}/bayar")->assertOk()->assertSee('Selesaikan pembayaran');
        $this->post("/pesanan/{$order->code}/bukti", [])->assertSessionHasErrors('proof');
        $this->post("/pesanan/{$order->code}/bukti", ['proof' => UploadedFile::fake()->image('bukti.jpg')])
            ->assertRedirect("/pesanan/{$order->code}/berhasil");
        $this->assertSame('verifikasi', $order->fresh()->status);

        // 3. Admin menerima pembayaran
        $this->actingAs($this->admin())->post("/admin/pesanan/{$order->code}/terima", [
            'pic' => 'Andi Pratama', 'eta' => now()->addDays(10)->toDateString(),
        ])->assertRedirect();
        $order->refresh();
        $this->assertSame('konsultasi', $order->status);
        $this->assertNotNull($order->paid_at);

        // 4. Pelanggan kirim materi
        $this->actingAs($rina)->post("/pesanan/{$order->code}/materi", ['items' => ['foto', 'harga']])->assertRedirect();
        $this->assertTrue($order->fresh()->materialList()['foto']);

        // 5. Admin memindahkan tahap sampai uji coba
        $this->actingAs($this->admin())->post("/admin/pesanan/{$order->code}/lanjut")->assertRedirect();
        $this->actingAs($this->admin())->post("/admin/pesanan/{$order->code}/lanjut")->assertRedirect();
        $this->assertSame('uji_coba', $order->fresh()->status);

        // 6. Pelanggan revisi lalu setujui -> online & perawatan aktif
        $this->actingAs($rina)->post("/pesanan/{$order->code}/revisi", ['text' => 'Ganti foto utama beranda dengan foto kopi.'])->assertRedirect();
        $this->assertSame(2, $order->fresh()->revisions_left);
        $this->actingAs($rina)->post("/pesanan/{$order->code}/setujui")->assertRedirect();
        $order->refresh();
        $this->assertSame('online', $order->status);
        $this->assertTrue($order->maintActive());
    }

    public function test_pelanggan_tidak_bisa_melihat_pesanan_orang_lain(): void
    {
        $other = Order::whereHas('user', fn ($q) => $q->where('email', 'dewi@batikmedanasri.id'))->firstOrFail();
        $this->actingAs($this->rina())->get("/pesanan/{$other->code}")->assertNotFound();
    }

    public function test_pelanggan_tidak_bisa_membuka_admin(): void
    {
        $this->actingAs($this->rina())->get('/admin')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee('Alur pesanan');
    }

    public function test_halaman_admin_bisa_dibuka(): void
    {
        $this->actingAs($this->admin());
        foreach (['/admin/pesanan', '/admin/pesanan?status=verifikasi', '/admin/paket', '/admin/paket/baru', '/admin/paket/business/ubah',
            '/admin/pelanggan', '/admin/tiket', '/admin/pengaturan', '/admin/tiket/TKT-0011', '/admin/layanan/1/ubah'] as $url) {
            $this->get($url)->assertOk();
        }
        $order = Order::first();
        $this->get("/admin/pesanan/{$order->code}")->assertOk();
    }

    public function test_admin_ubah_harga_paket_tampil_di_katalog(): void
    {
        $p = Package::where('slug', 'business')->first();
        $this->actingAs($this->admin())->put('/admin/paket/business', [
            'name' => 'Business', 'tagline' => $p->tagline, 'price' => 1099000, 'est_days' => 10, 'revisions' => 3,
            'renewal_price' => 450000, 'domain_ext' => '.com', 'features' => implode("\n", $p->features), 'is_visible' => '1', 'is_recommended' => '1',
        ])->assertRedirect('/admin/paket');
        $this->get('/paket')->assertSee('Rp1.099.000');
    }

    public function test_tiket_dibuat_dan_dibalas_admin(): void
    {
        $rina = $this->rina();
        $order = $rina->orders()->first();
        $this->actingAs($rina)->post('/tiket', [
            'category' => 'Kendala teknis', 'order_id' => $order->id, 'title' => 'Website tidak bisa dibuka',
            'body' => 'Sejak tadi pagi website saya tidak bisa dibuka dari HP.',
        ])->assertRedirect();
        $ticket = Ticket::where('title', 'Website tidak bisa dibuka')->firstOrFail();
        $this->assertSame('terbuka', $ticket->status);

        $this->actingAs($this->admin())->post("/admin/tiket/{$ticket->code}/balas", ['body' => 'Sedang kami cek, mohon tunggu.'])->assertRedirect();
        $this->assertSame('diproses', $ticket->fresh()->status);
        $this->assertCount(2, $ticket->fresh()->messages);
    }

    public function test_perawatan_untuk_website_online_lewat_keranjang(): void
    {
        $rina = $this->rina();
        $online = $rina->orders()->where('status', 'online')->firstOrFail();
        $this->actingAs($rina)->post("/bantuan/perawatan/{$online->code}", ['months' => 3])->assertRedirect('/keranjang');
        $this->get('/keranjang')->assertSee('Perawatan Bulanan')->assertSee('Rp300.000');
        $this->post('/checkout', ['name' => 'Rina Siregar', 'phone' => '081200001101', 'method' => 'transfer', 'agree' => '1'])->assertRedirect();
        $newOrder = Order::whereNull('package_id')->latest('id')->firstOrFail();
        $this->assertSame(300000, $newOrder->subtotal);
    }

    public function test_semua_halaman_pelanggan_bisa_dibuka(): void
    {
        foreach (Order::with('user')->get() as $order) {
            $this->actingAs($order->user);
            $this->get("/pesanan/{$order->code}")->assertOk()->assertSee($order->code);
            $this->get("/pesanan/{$order->code}/invoice")->assertOk()->assertSee('INVOICE');
            $this->get('/pesanan')->assertOk();
            if ($order->status === 'menunggu_bayar') {
                $this->get("/pesanan/{$order->code}/bayar")->assertOk()->assertSee('Rincian tagihan');
            }
        }
        $this->actingAs($this->rina());
        foreach (['tiket', 'perawatan', 'upgrade', 'faq'] as $tab) {
            $this->get("/bantuan?tab={$tab}")->assertOk();
        }
        $this->get('/tiket/baru')->assertOk();
        $this->get('/tiket/TKT-0012')->assertOk()->assertSee('Ganti 4 foto menu');
        $this->get('/tiket/TKT-0011')->assertNotFound();
    }
}
