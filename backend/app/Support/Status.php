<?php

namespace App\Support;

/**
 * Satu sumber kebenaran untuk siklus status pesanan dan tiket.
 * Urutan: menunggu_bayar → verifikasi → konsultasi → pengerjaan → uji_coba → online
 */
class Status
{
    public const ORDER = [
        'menunggu_bayar' => ['label' => 'Menunggu Pembayaran', 'cls' => 'b-warn', 'icon' => 'clock'],
        'verifikasi' => ['label' => 'Verifikasi Pembayaran', 'cls' => 'b-info', 'icon' => 'shield'],
        'konsultasi' => ['label' => 'Konsultasi', 'cls' => 'b-info', 'icon' => 'chat'],
        'pengerjaan' => ['label' => 'Pengerjaan', 'cls' => 'b-info', 'icon' => 'wrench'],
        'uji_coba' => ['label' => 'Uji Coba', 'cls' => 'b-gold', 'icon' => 'eye'],
        'online' => ['label' => 'Selesai · Online', 'cls' => 'b-ok', 'icon' => 'check-circle'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'cls' => 'b-mute', 'icon' => 'x'],
    ];

    /** Tahap yang ditampilkan di stepper. */
    public const STAGES = [
        ['key' => 'pembayaran', 'label' => 'Pembayaran', 'hint' => 'Bayar & verifikasi', 'col' => 'paid_at'],
        ['key' => 'konsultasi', 'label' => 'Konsultasi', 'hint' => 'Brief & materi usaha', 'col' => 'konsultasi_at'],
        ['key' => 'pengerjaan', 'label' => 'Pengerjaan', 'hint' => 'Tim membangun website', 'col' => 'pengerjaan_at'],
        ['key' => 'uji_coba', 'label' => 'Uji Coba', 'hint' => 'Pratinjau & revisi', 'col' => 'uji_coba_at'],
        ['key' => 'online', 'label' => 'Online', 'hint' => 'Website tayang', 'col' => 'online_at'],
    ];

    public const STAGE_INDEX = [
        'menunggu_bayar' => 0, 'verifikasi' => 0, 'konsultasi' => 1, 'pengerjaan' => 2,
        'uji_coba' => 3, 'online' => 4, 'dibatalkan' => -1,
    ];

    /** Status berikutnya yang bisa dipilih admin dengan tombol "Pindahkan". */
    public const NEXT = [
        'konsultasi' => 'pengerjaan',
        'pengerjaan' => 'uji_coba',
        'uji_coba' => 'online',
    ];

    public const ACTIVE = ['konsultasi', 'pengerjaan', 'uji_coba'];

    public const TICKET = [
        'terbuka' => ['label' => 'Terbuka', 'cls' => 'b-warn', 'icon' => 'alert'],
        'diproses' => ['label' => 'Diproses', 'cls' => 'b-info', 'icon' => 'clock'],
        'selesai' => ['label' => 'Selesai', 'cls' => 'b-ok', 'icon' => 'check-circle'],
    ];

    public const MATERIALS = [
        'logo' => 'Logo usaha',
        'foto' => 'Foto produk',
        'harga' => 'Daftar produk & harga',
        'alamat' => 'Alamat & jam buka',
    ];

    public const BIZ_TYPES = ['Kuliner', 'Fashion', 'Kerajinan', 'Jasa', 'Pertanian', 'Lainnya'];

    public const PICS = ['Andi Pratama', 'Siti Nasution', 'Reza Harahap'];
}
