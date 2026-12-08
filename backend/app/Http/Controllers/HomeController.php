<?php

namespace App\Http\Controllers;

use App\Models\Package;

class HomeController extends Controller
{
    public function index()
    {
        $packages = Package::visible()->get();
        return view('store.home', ['packages' => $packages, 'faq' => self::faq()]);
    }

    public function terms()
    {
        return view('store.legal', ['title' => 'Syarat & Ketentuan', 'points' => [
            'Harga paket berlaku untuk pembuatan website sekali bayar. Domain dan hosting tahun pertama termasuk dalam paket.',
            'Pengerjaan dimulai setelah pembayaran terverifikasi dan materi usaha lengkap.',
            'Jumlah revisi mengikuti paket. Revisi di luar kuota dapat dikerjakan melalui perawatan bulanan.',
            'Perpanjangan domain dan hosting mulai tahun kedua ditagih sesuai paket.',
            'Teks ini adalah contoh untuk keperluan tugas dan belum berlaku secara hukum.',
        ]]);
    }

    public function privacy()
    {
        return view('store.legal', ['title' => 'Kebijakan Privasi', 'points' => [
            'Data pemilik dan usaha hanya dipakai untuk mengerjakan pesanan dan menghubungi Anda.',
            'Materi usaha (logo, foto, daftar harga) disimpan selama pesanan aktif dan perawatan berjalan.',
            'Kami tidak membagikan data Anda kepada pihak lain tanpa persetujuan.',
            'Teks ini adalah contoh untuk keperluan tugas dan belum berlaku secara hukum.',
        ]]);
    }

    public static function faq(): array
    {
        return [
            ['Bagaimana proses pengerjaan website?', 'Ada lima tahap: pembayaran, konsultasi, pengerjaan, uji coba, lalu online. Setiap tahap tampil di halaman Pesanan Saya beserta tanggalnya.'],
            ['Berapa lama sampai website online?', 'Sekitar 5 hari kerja untuk Starter, 10 hari kerja untuk Business, dan 20 hari kerja untuk E-Commerce, dihitung setelah materi usaha lengkap.'],
            ['Bagaimana cara mengirim materi produk?', 'Setelah pembayaran terverifikasi, unggah logo, foto, dan daftar harga dari halaman detail pesanan.'],
            ['Apa saja yang termasuk perawatan bulanan?', 'Backup mingguan, pembaruan keamanan, dua perubahan konten per bulan, dan bantuan lewat tiket.'],
            ['Apakah ada biaya tahunan?', 'Domain dan hosting tahun pertama sudah termasuk. Mulai tahun kedua ada biaya perpanjangan sesuai paket.'],
            ['Bisakah naik paket nanti?', 'Bisa. Dari halaman Bantuan, pilih Upgrade Paket dan bayar selisih harganya saja.'],
        ];
    }
}
