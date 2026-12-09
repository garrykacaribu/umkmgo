<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Isi awal untuk server sungguhan: hanya paket, layanan tambahan, pengaturan,
 * dan satu akun admin. Tidak ada pesanan atau pelanggan contoh.
 *
 * Jalankan: php artisan db:seed --class=ProductionSeeder --force
 * Kata sandi admin diambil dari ADMIN_PASSWORD di .env dan wajib diisi.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        Setting::put(Setting::DEFAULTS);

        // ---------- Paket & layanan ----------
        // Hanya diisi sekali; perubahan harga berikutnya dilakukan lewat panel admin.
        if (Package::count() === 0) {
            Package::create([
                'slug' => 'starter', 'name' => 'Starter', 'price' => 499000, 'est_days' => 5, 'revisions' => 2, 'renewal_price' => 250000,
                'tagline' => 'Untuk usaha yang baru mulai tampil online dan ingin mudah dihubungi.', 'domain_ext' => '.my.id',
                'pages_label' => '1 halaman (landing page)', 'products_label' => 'Hingga 20', 'emails' => 0, 'sort' => 1,
                'features' => ['Landing page 1 halaman', 'Katalog hingga 20 produk', 'Tombol pesan via WhatsApp', 'Domain .my.id + hosting 1 tahun', 'Sertifikat keamanan (SSL)', '2 kali revisi'],
            ]);
            Package::create([
                'slug' => 'business', 'name' => 'Business', 'price' => 999000, 'est_days' => 10, 'revisions' => 3, 'renewal_price' => 450000,
                'tagline' => 'Untuk usaha yang ingin tampil lebih terpercaya dengan profil lengkap.', 'domain_ext' => '.com',
                'pages_label' => 'Hingga 5 halaman', 'products_label' => 'Hingga 100', 'emails' => 2, 'is_recommended' => true, 'sort' => 2,
                'features' => ['Website hingga 5 halaman', 'Katalog hingga 100 produk', 'WhatsApp & peta Google Maps', 'Domain .com + hosting 1 tahun', '2 akun email bisnis', '3 kali revisi'],
            ]);
            Package::create([
                'slug' => 'ecommerce', 'name' => 'E-Commerce', 'price' => 1999000, 'est_days' => 20, 'revisions' => 3, 'renewal_price' => 750000,
                'tagline' => 'Untuk usaha yang siap menerima pesanan dan pembayaran online.', 'domain_ext' => '.com',
                'pages_label' => 'Toko online lengkap', 'products_label' => 'Hingga 500', 'emails' => 5, 'has_shop' => true, 'has_training' => true, 'sort' => 3,
                'features' => ['Toko online dengan keranjang & checkout', 'Katalog hingga 500 produk', 'Pembayaran transfer & QRIS', 'Domain .com + hosting 1 tahun', '5 akun email bisnis', 'Pelatihan admin toko 1 sesi'],
            ]);
            Addon::create(['slug' => 'perawatan', 'name' => 'Perawatan Bulanan', 'price' => 100000, 'unit' => 'bulan', 'icon' => 'wrench',
                'description' => 'Backup mingguan, pembaruan keamanan, 2 perubahan konten per bulan, dan bantuan lewat tiket.']);
            Addon::create(['slug' => 'foto', 'name' => 'Foto Produk', 'price' => 250000, 'unit' => 'sekali', 'icon' => 'camera',
                'description' => '10 foto produk berlatar bersih, siap dipakai di katalog website.']);
            Addon::create(['slug' => 'gbp', 'name' => 'Profil Google Bisnis', 'price' => 150000, 'unit' => 'sekali', 'icon' => 'pin',
                'description' => 'Membuat dan merapikan profil usaha agar muncul di Google Maps & Penelusuran.']);
        }

        $email = env('ADMIN_EMAIL', 'admin@umkmgo.id');
        $password = (string) env('ADMIN_PASSWORD', '');

        if (strlen($password) < 12) {
            $this->command?->error('Isi ADMIN_PASSWORD di .env minimal 12 karakter sebelum menjalankan seeder ini.');

            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME', 'Administrator'),
                'password' => $password,
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        $this->command?->info("Akun admin siap: {$email}");
    }
}
