<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Order;
use App\Models\Package;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data contoh untuk demonstrasi tugas. Semua nama usaha dan transaksi fiktif.
 * Akun: admin@umkmgo.id / admin123 · pelanggan: rina@kedaikopisenja.id / demo1234
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Setting::put(Setting::DEFAULTS);

        // ---------- Paket & layanan ----------
        $starter = Package::create([
            'slug' => 'starter', 'name' => 'Starter', 'price' => 499000, 'est_days' => 5, 'revisions' => 2, 'renewal_price' => 250000,
            'tagline' => 'Untuk usaha yang baru mulai tampil online dan ingin mudah dihubungi.', 'domain_ext' => '.my.id',
            'pages_label' => '1 halaman (landing page)', 'products_label' => 'Hingga 20', 'emails' => 0, 'sort' => 1,
            'features' => ['Landing page 1 halaman', 'Katalog hingga 20 produk', 'Tombol pesan via WhatsApp', 'Domain .my.id + hosting 1 tahun', 'Sertifikat keamanan (SSL)', '2 kali revisi'],
        ]);
        $business = Package::create([
            'slug' => 'business', 'name' => 'Business', 'price' => 999000, 'est_days' => 10, 'revisions' => 3, 'renewal_price' => 450000,
            'tagline' => 'Untuk usaha yang ingin tampil lebih terpercaya dengan profil lengkap.', 'domain_ext' => '.com',
            'pages_label' => 'Hingga 5 halaman', 'products_label' => 'Hingga 100', 'emails' => 2, 'is_recommended' => true, 'sort' => 2,
            'features' => ['Website hingga 5 halaman', 'Katalog hingga 100 produk', 'WhatsApp & peta Google Maps', 'Domain .com + hosting 1 tahun', '2 akun email bisnis', '3 kali revisi'],
        ]);
        $ecom = Package::create([
            'slug' => 'ecommerce', 'name' => 'E-Commerce', 'price' => 1999000, 'est_days' => 20, 'revisions' => 3, 'renewal_price' => 750000,
            'tagline' => 'Untuk usaha yang siap menerima pesanan dan pembayaran online.', 'domain_ext' => '.com',
            'pages_label' => 'Toko online lengkap', 'products_label' => 'Hingga 500', 'emails' => 5, 'has_shop' => true, 'has_training' => true, 'sort' => 3,
            'features' => ['Toko online dengan keranjang & checkout', 'Katalog hingga 500 produk', 'Pembayaran transfer & QRIS', 'Domain .com + hosting 1 tahun', '5 akun email bisnis', 'Pelatihan admin toko 1 sesi'],
        ]);
        $maint = Addon::create(['slug' => 'perawatan', 'name' => 'Perawatan Bulanan', 'price' => 100000, 'unit' => 'bulan', 'icon' => 'wrench',
            'description' => 'Backup mingguan, pembaruan keamanan, 2 perubahan konten per bulan, dan bantuan lewat tiket.']);
        $foto = Addon::create(['slug' => 'foto', 'name' => 'Foto Produk', 'price' => 250000, 'unit' => 'sekali', 'icon' => 'camera',
            'description' => '10 foto produk berlatar bersih, siap dipakai di katalog website.']);
        $gbp = Addon::create(['slug' => 'gbp', 'name' => 'Profil Google Bisnis', 'price' => 150000, 'unit' => 'sekali', 'icon' => 'pin',
            'description' => 'Membuat dan merapikan profil usaha agar muncul di Google Maps & Penelusuran.']);

        // ---------- Akun ----------
        User::create(['name' => 'Admin UMKMGo', 'email' => 'admin@umkmgo.id', 'password' => 'admin123', 'role' => 'admin', 'email_verified_at' => now()]);
        $u = fn ($name, $email, $phone, $biz, $type, $city) => User::create([
            'name' => $name, 'email' => $email, 'password' => 'demo1234', 'role' => 'customer', 'phone' => $phone,
            'business_name' => $biz, 'business_type' => $type, 'city' => $city, 'email_verified_at' => now(),
        ]);
        $rina = $u('Rina Siregar', 'rina@kedaikopisenja.id', '0812-0000-1101', 'Kedai Kopi Senja', 'Kuliner', 'Medan');
        $dewi = $u('Dewi Lubis', 'dewi@batikmedanasri.id', '0813-0000-2202', 'Batik Medan Asri', 'Fashion', 'Medan');
        $yusuf = $u('Yusuf Ginting', 'yusuf@keripikbaraka.id', '0821-0000-3303', 'Keripik Baraka', 'Kuliner', 'Binjai');
        $donya = $u('Donya Tarigan', 'donya@dapurdonya.id', '0852-0000-4404', 'Dapur Donya', 'Kuliner', 'Berastagi');
        $maria = $u('Maria Sembiring', 'maria@kuesinar.id', '0812-0000-5505', 'Toko Kue Sinar', 'Kuliner', 'Kabanjahe');
        $hendra = $u('Hendra Purba', 'hendra@bengkelsejahtera.id', '0822-0000-6606', 'Bengkel Sejahtera Motor', 'Jasa', 'Pematangsiantar');

        // ---------- Pesanan ----------
        $d = fn (int $days, string $time = '10:00') => now('Asia/Jakarta')->subDays($days)->setTimeFromTimeString($time)->utc();
        $seq = [];
        $make = function (User $user, ?Package $pkg, array $addons, string $status, Carbon $created, array $extra = [], array $logs = []) use (&$seq) {
            $ym = $created->copy()->setTimezone('Asia/Jakarta')->format('ym');
            $seq[$ym] = ($seq[$ym] ?? 0) + 1;
            $items = [];
            if ($pkg) {
                $items[] = ['kind' => 'package', 'package_id' => $pkg->id, 'name' => 'Paket '.$pkg->name, 'price' => $pkg->price, 'qty' => 1];
            }
            foreach ($addons as [$addon, $qty]) {
                $items[] = ['kind' => 'addon', 'addon_id' => $addon->id, 'name' => $addon->name, 'price' => $addon->price, 'qty' => $qty, 'unit' => $addon->unit];
            }
            $maintQty = collect($addons)->first(fn ($a) => $a[0]->slug === 'perawatan')[1] ?? 0;
            $order = Order::create(array_merge([
                'code' => 'UMG-'.$ym.'-'.str_pad((string) $seq[$ym], 3, '0', STR_PAD_LEFT),
                'user_id' => $user->id, 'package_id' => $pkg?->id, 'business_name' => $user->business_name,
                'subtotal' => collect($items)->sum(fn ($i) => $i['price'] * $i['qty']), 'unique_code' => random_int(101, 499),
                'payment_method' => 'transfer', 'status' => $status, 'pay_deadline' => $created->copy()->addDay(),
                'revisions_left' => $pkg?->revisions ?? 0, 'maint_months' => $maintQty,
                'materials' => ['logo' => false, 'foto' => false, 'harga' => false, 'alamat' => false],
                'created_at' => $created, 'updated_at' => $created,
            ], $extra));
            foreach ($items as $i) {
                $order->items()->create($i);
            }
            $order->logs()->create(['actor' => 'pelanggan', 'message' => 'Pesanan dibuat.', 'created_at' => $created, 'updated_at' => $created]);
            foreach ($logs as [$actor, $msg, $at]) {
                $order->logs()->create(['actor' => $actor, 'message' => $msg, 'created_at' => $at, 'updated_at' => $at]);
            }
            return $order;
        };

        $allMat = ['logo' => true, 'foto' => true, 'harga' => true, 'alamat' => true];

        $catering = $make($rina, $starter, [[$maint, 3]], 'online', $d(110), [
            'business_name' => 'Senja Catering', 'domain' => 'senjacatering.my.id', 'need' => 'Halaman pemesanan katering harian dan paket acara.',
            'payment_method' => 'qris', 'pic' => 'Andi Pratama', 'eta' => $d(95)->toDateString(), 'materials' => $allMat, 'revisions_left' => 0,
            'proof_name' => 'qris-senja-catering.png', 'paid_at' => $d(110, '13:40'), 'konsultasi_at' => $d(108), 'pengerjaan_at' => $d(107),
            'uji_coba_at' => $d(100), 'online_at' => $d(95), 'maint_until' => $d(95)->addDays(90),
        ], [['sistem', 'Pembayaran terverifikasi.', $d(110, '13:40')], ['tim', 'Pratinjau siap diuji.', $d(100)], ['pelanggan', 'Menyetujui hasil akhir.', $d(96)], ['sistem', 'Website senjacatering.my.id online.', $d(95)]]);

        $make($rina, $business, [[$maint, 1]], 'pengerjaan', $d(24), [
            'domain' => 'kedaikopisenja.com', 'need' => 'Website untuk menampilkan menu kopi dan makanan ringan, lokasi kedai, jam buka, dan tombol pesan lewat WhatsApp.',
            'pic' => 'Andi Pratama', 'eta' => now()->addDays(6)->toDateString(), 'materials' => ['logo' => true, 'foto' => true, 'harga' => true, 'alamat' => false],
            'proof_name' => 'bukti-transfer-rina.jpg', 'paid_at' => $d(24, '15:02'), 'konsultasi_at' => $d(21), 'pengerjaan_at' => $d(20),
        ], [['sistem', 'Pembayaran terverifikasi.', $d(24, '15:02')], ['tim', 'Sesi konsultasi selesai. Brief kebutuhan disepakati.', $d(21, '09:30')], ['pelanggan', 'Mengirim materi: logo, 18 foto produk, daftar harga.', $d(21, '14:20')], ['sistem', 'Pesanan masuk tahap Pengerjaan.', $d(20, '08:00')], ['tim', 'Desain beranda disetujui. Pengerjaan halaman lain dimulai.', $d(10, '11:15')], ['tim', 'Halaman Menu dan Lokasi selesai dibuat.', $d(2, '16:40')]]);

        $batik = $make($dewi, $ecom, [[$foto, 1]], 'uji_coba', $d(30), [
            'domain' => 'batikmedanasri.com', 'need' => 'Toko online kain batik dan kemeja dengan ukuran, stok per warna, dan pembayaran QRIS.',
            'pic' => 'Siti Nasution', 'eta' => now()->addDays(3)->toDateString(), 'materials' => $allMat,
            'proof_name' => 'bukti-transfer-dewi.jpg', 'paid_at' => $d(30, '14:10'), 'konsultasi_at' => $d(28), 'pengerjaan_at' => $d(26), 'uji_coba_at' => $d(1),
        ], [['sistem', 'Pembayaran terverifikasi.', $d(30, '14:10')], ['sistem', 'Pesanan masuk tahap Pengerjaan.', $d(26)], ['tim', 'Pratinjau toko siap diuji di pratinjau.umkmgo.id/batikmedanasri.', $d(1)]]);

        $baraka = $make($yusuf, $starter, [], 'online', $d(40), [
            'domain' => 'keripikbaraka.my.id', 'need' => 'Landing page keripik singkong dan pisang dengan tombol pesan WhatsApp.', 'payment_method' => 'qris',
            'pic' => 'Siti Nasution', 'eta' => $d(32)->toDateString(), 'materials' => $allMat, 'revisions_left' => 1, 'proof_name' => 'qris-baraka.png',
            'paid_at' => $d(40, '09:05'), 'konsultasi_at' => $d(39), 'pengerjaan_at' => $d(38), 'uji_coba_at' => $d(34), 'online_at' => $d(32),
        ], [['sistem', 'Pembayaran terverifikasi.', $d(40, '09:05')], ['sistem', 'Website keripikbaraka.my.id online.', $d(32)]]);

        $make($donya, $business, [[$gbp, 1]], 'konsultasi', $d(4), [
            'domain' => 'dapurdonya.com', 'need' => 'Website rumah makan khas Karo dengan menu, reservasi meja lewat WhatsApp, dan galeri foto.',
            'pic' => 'Andi Pratama', 'eta' => now()->addDays(14)->toDateString(), 'materials' => ['logo' => true, 'foto' => false, 'harga' => false, 'alamat' => true],
            'proof_name' => 'bukti-transfer-donya.jpg', 'paid_at' => $d(3, '10:20'), 'konsultasi_at' => $d(3, '10:20'),
        ], [['sistem', 'Pembayaran terverifikasi.', $d(3, '10:20')], ['tim', 'Jadwal konsultasi daring dikirim lewat WhatsApp.', $d(2, '13:00')]]);

        $make($maria, $starter, [[$foto, 1]], 'verifikasi', $d(1, '19:40'), [
            'domain' => 'kuesinar.my.id', 'need' => 'Katalog kue ulang tahun dan kue kering lebaran dengan form pesan lewat WhatsApp.',
            'proof_name' => 'bukti-transfer-maria.jpg',
        ], [['pelanggan', 'Mengunggah bukti pembayaran.', $d(1, '20:05')]]);

        $make($hendra, $business, [], 'menunggu_bayar', $d(0, '09:12'), [
            'domain' => 'bengkelsejahtera.com', 'need' => 'Profil bengkel, daftar layanan servis, dan booking servis lewat WhatsApp.',
            'pay_deadline' => $d(0, '09:12')->addDay(),
        ]);

        // ---------- Tiket ----------
        $ticket = function (User $user, Order $order, string $code, string $cat, string $title, string $status, array $msgs) {
            $t = Ticket::create(['code' => $code, 'user_id' => $user->id, 'order_id' => $order->id, 'category' => $cat, 'title' => $title, 'status' => $status,
                'created_at' => $msgs[0][2], 'updated_at' => end($msgs)[2]]);
            foreach ($msgs as [$sender, $body, $at]) {
                $t->messages()->create(['sender' => $sender, 'user_id' => $sender === 'pelanggan' ? $user->id : null, 'body' => $body, 'created_at' => $at, 'updated_at' => $at]);
            }
        };
        $ticket($rina, $catering, 'TKT-0012', 'Perubahan konten', 'Ganti 4 foto menu di halaman katalog', 'diproses', [
            ['pelanggan', 'Halo, saya mau mengganti 4 foto menu katering karena ada menu baru.', $d(4, '19:10')],
            ['tim', 'Baik, Bu Rina. Penggantian dijadwalkan besok dan memakai 1 dari 2 kuota perubahan konten bulan ini.', $d(3, '09:05')],
        ]);
        $ticket($yusuf, $baraka, 'TKT-0011', 'Kendala teknis', 'Tombol WhatsApp masih membuka nomor lama', 'terbuka', [
            ['pelanggan', 'Nomor WhatsApp toko sudah ganti, tapi tombol di website masih ke nomor lama. Mohon diganti ke 0821-0000-3303.', $d(1, '08:20')],
        ]);
        $ticket($dewi, $batik, 'TKT-0009', 'Pertanyaan tagihan', 'Apakah ongkos kirim bisa dihitung otomatis?', 'selesai', [
            ['pelanggan', 'Apakah toko online saya bisa menghitung ongkir otomatis?', $d(20, '11:00')],
            ['tim', 'Bisa, Bu Dewi. Paket E-Commerce mendukung tarif ongkir per kota yang Ibu atur sendiri.', $d(19, '10:12')],
        ]);
    }
}
