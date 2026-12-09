<?php

/**
 * Pengaturan Midtrans Snap.
 * Sandbox dipakai selama akun produksi belum aktif; cukup ganti MIDTRANS_PRODUCTION=true
 * dan isi kunci produksi di .env tanpa mengubah kode.
 */
return [
    'enabled' => (bool) env('MIDTRANS_ENABLED', false),
    'production' => (bool) env('MIDTRANS_PRODUCTION', false),
    'server_key' => env('MIDTRANS_SERVER_KEY', ''),
    'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
    'timeout' => (int) env('MIDTRANS_TIMEOUT', 20),
];
