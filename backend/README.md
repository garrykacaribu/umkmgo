# UMKMGo — Backend Laravel

Aplikasi web UMKMGo versi lengkap dengan **backend Laravel 12** dan **database MySQL**. Tampilannya sama dengan prototype web demo di folder atas (`../index.html`), tetapi semua data (akun, pesanan, pembayaran, tiket) sudah tersimpan di database dan bisa dipakai bersama oleh pelanggan dan admin.

Proyek PBL D4 Teknologi Rekayasa Perangkat Lunak, Politeknik Negeri Medan — Garry Nicholin Kacaribu.

---

## Fitur

**Pelanggan**
- Daftar, masuk, keluar, lupa kata sandi (tautan reset lewat email)
- Katalog paket dengan tabel perbandingan, detail paket, layanan tambahan
- Keranjang (session) dengan aturan satu pesanan satu paket
- Checkout dengan validasi, unggah logo, kode unik pembayaran 3 digit
- Halaman pembayaran (transfer/QRIS), unggah bukti bayar, invoice siap cetak
- Pesanan Saya dengan progres 5 tahap: Pembayaran → Konsultasi → Pengerjaan → Uji Coba → Online
- Kirim materi usaha (checklist + file), ajukan revisi (kuota per paket), setujui hasil
- Tiket bantuan dengan percakapan dan lampiran
- Perpanjang perawatan bulanan dan upgrade paket (bayar selisih)

**Admin** (`/admin`)
- Dashboard: kartu ringkasan, alur pesanan per status, daftar "perlu tindakan"
- Pesanan: cari, filter status, terima/tolak bukti bayar, pindahkan tahap, catatan progres, batalkan
- Layanan & Paket: tambah/ubah/sembunyikan/hapus paket, ubah harga layanan tambahan
- Pelanggan, Tiket Bantuan (balas & ubah status), Pengaturan (kontak & rekening)

**Keamanan dasar**
- Password di-hash (bcrypt), proteksi CSRF, validasi semua input di server
- Pelanggan hanya bisa membuka pesanan/tiket/file miliknya sendiri
- Halaman admin dilindungi middleware `admin`
- File bukti bayar & materi disimpan di `storage/app/private` (tidak bisa diakses langsung dari URL)
- Rate limit percobaan login

---

## Yang perlu disiapkan di laptop

| Perangkat lunak | Versi | Catatan |
|---|---|---|
| PHP | 8.2 atau lebih baru | Sudah termasuk di **XAMPP 8.2** atau **Laragon** |
| Composer | 2.x | https://getcomposer.org/download/ |
| MySQL / MariaDB | 5.7+ / 10.3+ | Sudah termasuk di XAMPP/Laragon |
| Git | terbaru | Untuk `git clone` |

Ekstensi PHP yang dibutuhkan (umumnya sudah aktif di XAMPP/Laragon): `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`. Untuk menjalankan tes juga `pdo_sqlite`.

> Pengguna XAMPP: pastikan `extension=zip` dan `extension=fileinfo` tidak diawali `;` di `C:\xampp\php\php.ini`.

---

## Cara menjalankan (langkah demi langkah)

1. **Ambil kode**
   ```bash
   git clone https://github.com/garrykacaribu/umkmgo.git
   cd umkmgo/backend
   ```
2. **Pasang dependensi**
   ```bash
   composer install
   ```
3. **Siapkan file `.env`**
   ```bash
   cp .env.example .env        # Windows CMD: copy .env.example .env
   php artisan key:generate
   ```
4. **Buat database** bernama `umkmgo` di phpMyAdmin (http://localhost/phpmyadmin) → **New** → nama `umkmgo` → collation `utf8mb4_unicode_ci`.
   Bila password MySQL Anda tidak kosong, isi `DB_PASSWORD` di `.env`.
5. **Buat tabel dan isi data contoh**
   ```bash
   php artisan migrate --seed
   ```
6. **Jalankan server**
   ```bash
   php artisan serve
   ```
   Buka **http://127.0.0.1:8000**

> Ingin cepat tanpa MySQL? Ubah `.env` menjadi `DB_CONNECTION=sqlite` (hapus/komentari baris `DB_HOST` s.d. `DB_PASSWORD`), lalu jalankan `php artisan migrate --seed`. File `database/database.sqlite` dibuat otomatis.

### Akun contoh (dari seeder)

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | admin@umkmgo.id | admin123 |
| Pelanggan | rina@kedaikopisenja.id | demo1234 |
| Pelanggan lain | dewi@batikmedanasri.id, yusuf@keripikbaraka.id, donya@dapurdonya.id, maria@kuesinar.id, hendra@bengkelsejahtera.id | demo1234 |

Ulang dari awal kapan saja: `php artisan migrate:fresh --seed`

### Menjalankan tes otomatis
```bash
php artisan test
```
Ada **28 tes fitur** di tiga berkas:

| Berkas | Isi |
|---|---|
| `tests/Feature/UmkmgoFlowTest.php` | 12 tes: halaman publik, login, daftar, alur lengkap pesan → bayar → verifikasi admin → materi → uji coba → revisi → online, hak akses, ubah harga paket, tiket, perpanjangan perawatan |
| `tests/Feature/MidtransTest.php` | 10 tes: pembuatan token Snap, kecocokan total, penolakan signature palsu, pelunasan otomatis, notifikasi ganda, transaksi kedaluwarsa, hak akses |
| `tests/Feature/NotifikasiTest.php` | 6 tes: email pesanan dibuat, pembayaran diterima, bukti ditolak, website online, dan jaminan bahwa kegagalan SMTP tidak membatalkan pesanan |

---

## Skenario demo untuk presentasi

1. **Pelanggan memesan:** masuk sebagai Rina → Paket & Harga → Business → centang Perawatan → *Pesan Sekarang* → tekan *Buat Pesanan* kosong (lihat validasi) → isi form → halaman pembayaran → unggah gambar apa saja sebagai bukti.
2. **Admin memverifikasi:** keluar, masuk sebagai admin → kartu *Perlu verifikasi pembayaran* → buka pesanan → *Terima & mulai konsultasi*.
3. **Proses pengerjaan:** admin *Pindahkan ke Pengerjaan* → *Pindahkan ke Uji Coba*.
4. **Pelanggan menyetujui:** masuk sebagai Rina → pesanan → ajukan revisi → *Setujui hasil* → status Online, perawatan aktif.
5. **Tiket:** pelanggan buat tiket dari halaman pesanan → admin membalas di *Tiket Bantuan*.

---

## Struktur database

```mermaid
erDiagram
    users ||--o{ orders : membuat
    users ||--o{ tickets : membuat
    packages ||--o{ orders : dipilih
    orders ||--|{ order_items : berisi
    orders ||--o{ order_logs : mencatat
    orders ||--o{ tickets : terkait
    addons ||--o{ order_items : dipesan
    orders ||--o{ order_items : "target (perawatan/upgrade)"
    tickets ||--|{ ticket_messages : berisi

    users {
        bigint id PK
        string name
        string email UK
        string password
        string role
        string phone
        string business_name
        string business_type
        string city
    }
    packages {
        bigint id PK
        string slug UK
        string name
        int price
        smallint est_days
        tinyint revisions
        int renewal_price
        json features
        bool is_visible
        bool is_recommended
    }
    addons {
        bigint id PK
        string slug UK
        string name
        int price
        string unit
    }
    orders {
        bigint id PK
        string code UK
        bigint user_id FK
        bigint package_id FK
        int subtotal
        smallint unique_code
        string status
        string proof_path
        json materials
        timestamp paid_at
        timestamp online_at
        timestamp maint_until
    }
    order_items {
        bigint id PK
        bigint order_id FK
        string kind
        bigint addon_id FK
        bigint target_order_id FK
        int price
        smallint qty
    }
    order_logs {
        bigint id PK
        bigint order_id FK
        string actor
        text message
        string file_path
    }
    tickets {
        bigint id PK
        string code UK
        bigint user_id FK
        bigint order_id FK
        string category
        string status
    }
    ticket_messages {
        bigint id PK
        bigint ticket_id FK
        string sender
        text body
        string file_path
    }
    settings {
        string key PK
        text value
    }
```

**Status pesanan** (kolom `orders.status`): `menunggu_bayar` → `verifikasi` → `konsultasi` → `pengerjaan` → `uji_coba` → `online`, atau `dibatalkan`.

---

## Struktur kode penting

| Lokasi | Isi |
|---|---|
| `routes/web.php` | Semua rute: publik, autentikasi, pelanggan, admin |
| `app/Http/Controllers/` | Controller pelanggan (`OrderController`, `CheckoutController`, `TicketController`, ...) |
| `app/Http/Controllers/Admin/` | Controller panel admin |
| `app/Http/Middleware/EnsureAdmin.php` | Middleware pembatas halaman admin |
| `app/Models/` | Model Eloquent; logika status ada di `Order.php` |
| `app/Support/Status.php` | Daftar status, tahap, dan materi (satu sumber kebenaran) |
| `app/Support/Cart.php` | Keranjang berbasis session |
| `app/Support/Fmt.php` | Format Rupiah dan tanggal WIB |
| `database/migrations/` | Struktur tabel |
| `database/seeders/DatabaseSeeder.php` | Data contoh |
| `resources/views/` | Tampilan Blade (`store/`, `orders/`, `support/`, `auth/`, `admin/`) |
| `public/css/umkmgo.css` | Gaya tampilan (sama dengan web demo) |
| `lang/id/` | Pesan validasi bahasa Indonesia |

---

## Pembayaran otomatis (Midtrans)

Selain transfer manual, pesanan bisa dibayar lewat **Midtrans Snap**: Virtual Account, QRIS, GoPay, atau kartu. Pesanan langsung lunas tanpa unggah bukti dan tanpa menunggu admin memeriksa.

Aktifkan dengan mengisi `.env`:

```env
MIDTRANS_ENABLED=true
MIDTRANS_PRODUCTION=false        # false = sandbox, uang tidak sungguhan
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxx
```

Lalu isi **Payment Notification URL** di dashboard Midtrans dengan `https://alamat-situs/midtrans/notifikasi`. Tanpa itu status pesanan tidak berubah otomatis.

Catatan teknis:
- Tidak memakai SDK tambahan; permintaan dikirim langsung lewat `Http` (`app/Support/Midtrans.php`).
- Webhook dikecualikan dari CSRF dan keasliannya dibuktikan `signature_key` (SHA-512).
- Notifikasi ulang dari Midtrans aman: pelunasan hanya dicatat sekali.
- Setiap percobaan bayar memakai `order_id` baru (`UMG-2612-003-1`), karena Midtrans menolak ID yang diulang.

---

## Notifikasi email

Email dikirim ke pelanggan saat pesanan dibuat, pembayaran diterima, bukti ditolak, tahap pengerjaan berpindah, dan website online. Admin diberi email saat ada pesanan baru atau bukti bayar baru.

Pengiriman dibungkus `app/Support/Notify.php`: kalau SMTP gagal, pesanan tetap tersimpan dan penyebabnya dicatat di `storage/logs/laravel.log`.

---

## Menerbitkan ke internet

Panduan lengkap ada di [`deploy/README.md`](deploy/README.md): menyiapkan database produksi, folder `vendor`, akun hosting gratis, HTTPS, SMTP, sampai Midtrans. Contoh pengaturan server ada di `.env.production.example`, dan `deploy/htdocs.htaccess` dipakai agar file aplikasi tidak bisa dibuka dari browser.

Isi awal server memakai seeder terpisah tanpa data palsu:

```bash
php artisan db:seed --class=ProductionSeeder --force
```

---

## Keterbatasan (dan rencana berikutnya)

- **Verifikasi email pendaftar belum ada**, jadi siapa pun bisa mendaftar dengan alamat palsu.
- **Notifikasi WhatsApp otomatis belum dibuat**; tombol pengingat hanya mencatat di riwayat.
- **Tidak ada pekerja antrian** di hosting gratis, sehingga email dikirim langsung saat permintaan berlangsung.
- Syarat & Ketentuan dan Kebijakan Privasi masih berisi teks contoh.
- Nomor rekening dan WhatsApp di pengaturan adalah contoh; ubah lewat menu **Pengaturan** admin.
