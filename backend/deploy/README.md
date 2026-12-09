# Menerbitkan UMKMGo ke hosting gratis (InfinityFree)

Panduan ini membawa UMKMGo dari laptop ke alamat yang bisa dibuka siapa saja,
tanpa biaya. Perkiraan waktu: 1–2 jam untuk pertama kali.

InfinityFree dipilih karena gratis selamanya, servernya menjalankan PHP 8.4,
menyediakan MySQL dan sertifikat HTTPS, serta tidak pernah tidur. Batasannya:
tidak ada SSH, jadi perintah `php artisan` dan `composer` **tidak bisa dijalankan
di server**. Semua disiapkan di laptop lebih dulu, lalu diunggah.

---

## Ringkasan

| Tahap | Dikerjakan di | Hasil |
|---|---|---|
| 1. Siapkan database produksi | Laptop | File `umkmgo-produksi.sql` |
| 2. Siapkan folder `vendor` | Laptop | Folder `vendor` tanpa paket pengembangan |
| 3. Buat akun & subdomain | InfinityFree | Alamat `namaanda.infinityfreeapp.com` |
| 4. Buat database di server | InfinityFree | Nama DB, user, dan host |
| 5. Siapkan `.env` | Laptop | File `.env` berisi data server |
| 6. Unggah berkas | FTP | Aplikasi tayang |
| 7. Aktifkan HTTPS | InfinityFree | Situs memakai `https://` |
| 8. Pasang SMTP | Brevo | Email notifikasi terkirim |
| 9. Aktifkan Midtrans | Midtrans | Pembayaran otomatis |

---

## Tahap 1 — Siapkan database produksi (di laptop)

Database di server harus berisi tabel dan paket, **tanpa** data contoh.
Caranya dengan membuat database kedua di XAMPP.

1. Buka phpMyAdmin, klik **New**, buat database `umkmgo_produksi`
   dengan collation `utf8mb4_unicode_ci`.
2. Di VS Code, buka `.env`, ubah sementara satu baris:
   ```env
   DB_DATABASE=umkmgo_produksi
   ```
3. Tambahkan juga akun admin pertama di `.env` (minimal 12 karakter):
   ```env
   ADMIN_NAME="Administrator UMKMGo"
   ADMIN_EMAIL=email-anda@gmail.com
   ADMIN_PASSWORD=ganti-dengan-sandi-panjang
   ```
4. Jalankan di terminal:
   ```powershell
   php artisan migrate --force
   php artisan db:seed --class=ProductionSeeder --force
   ```
   Isinya hanya 3 paket, 3 layanan tambahan, pengaturan, dan 1 akun admin.
5. Di phpMyAdmin, pilih database `umkmgo_produksi` → tab **Export** →
   **Go**. Simpan hasilnya sebagai `umkmgo-produksi.sql`.
6. Kembalikan `.env` ke `DB_DATABASE=umkmgo` supaya laptop memakai data contoh lagi.

---

## Tahap 2 — Siapkan folder `vendor` (di laptop)

Server tidak bisa menjalankan Composer, jadi folder `vendor` ikut diunggah.

```powershell
composer install --no-dev --optimize-autoloader
composer dump-autoload --no-dev --optimize=false
```

Perintah kedua penting: peta kelas yang terlalu besar bisa melewati batas
ukuran file PHP di hosting gratis dan membuat situs gagal jalan.

Setelah selesai menerbitkan, jalankan `composer install` biasa lagi supaya
`php artisan test` di laptop tetap berfungsi.

---

## Tahap 3 — Buat akun dan subdomain

1. Daftar di **infinityfree.com**, lalu verifikasi email.
2. Klik **Create Account**, pilih **Free Subdomain**.
3. Pilih nama, misalnya `umkmgo`, dan satu akhiran yang tersedia.
   Alamat Anda menjadi `umkmgo.infinityfreeapp.com` atau serupa.
4. Catat **FTP hostname**, **FTP username**, dan **FTP password** dari
   halaman *Account Details*.

---

## Tahap 4 — Buat database di server

1. Di panel InfinityFree, buka **MySQL Databases**.
2. Buat database baru, misalnya `umkmgo`.
3. Catat nama lengkap yang diberikan (berawalan, contoh `if0_12345678_umkmgo`),
   beserta **hostname**, **username**, dan **password**-nya.
4. Buka **phpMyAdmin** milik InfinityFree, pilih database tadi,
   lalu tab **Import** → pilih `umkmgo-produksi.sql` → **Go**.
5. Pastikan 17 tabel muncul.

---

## Tahap 5 — Siapkan `.env` untuk server (di laptop)

1. Buat kunci aplikasi baru:
   ```powershell
   php artisan key:generate --show
   ```
   Salin hasilnya (diawali `base64:`).
2. Salin `backend/.env.production.example` menjadi file baru bernama `.env`
   di folder terpisah, lalu isi setiap bagian `<...>`:
   - `APP_KEY` — hasil langkah 1
   - `APP_URL` — `https://umkmgo.infinityfreeapp.com`
   - `DB_*` — data dari Tahap 4
   - `MAIL_*` — diisi pada Tahap 8
   - `ADMIN_*` — boleh dikosongkan, karena akun admin sudah ikut di SQL

Periksa ulang dua baris ini sebelum lanjut:

```env
APP_ENV=production
APP_DEBUG=false
```

Kalau `APP_DEBUG` bernilai `true`, setiap error akan menampilkan isi `.env`
termasuk kata sandi database kepada siapa pun yang membuka situs.

---

## Tahap 6 — Unggah berkas

Pakai **FileZilla** (gratis, filezilla-project.org) karena jumlah filenya ribuan.

1. Di FileZilla, isi Host, Username, Password dari Tahap 3, lalu **Quickconnect**.
2. Masuk ke folder **htdocs** di panel kanan, lalu hapus file bawaan di dalamnya.
3. Unggah **seluruh isi folder `backend`** ke dalam `htdocs`, termasuk
   `app`, `bootstrap`, `config`, `database`, `lang`, `public`, `resources`,
   `routes`, `storage`, `vendor`, `artisan`, dan `composer.json`.
   **Jangan** unggah `node_modules` dan `tests`.
4. Unggah file `.env` yang dibuat di Tahap 5 ke dalam `htdocs`.
   Di FileZilla, aktifkan **Server → Force showing hidden files** supaya
   file berawalan titik terlihat.
5. Unggah `deploy/htdocs.htaccess` ke `htdocs`, lalu **ganti namanya
   menjadi `.htaccess`** (klik kanan → Rename).

Isi file itu membelokkan semua permintaan ke folder `public`:

```apache
RewriteEngine On
RewriteRule (.*) /public/$1 [L]
```

Tanpa langkah ini, alamat `situsanda.com/.env` bisa dibuka siapa saja.

6. Hapus isi folder `bootstrap/cache` di server kalau ada file selain
   `.gitignore`, karena berisi jalur folder laptop Anda.

Buka alamat situs Anda. Beranda UMKMGo seharusnya tampil.

---

## Tahap 7 — Aktifkan HTTPS

1. Di panel InfinityFree, buka **Free SSL Certificates**.
2. Pilih subdomain Anda, lalu ikuti proses penerbitan sertifikat
   (biasanya 10–15 menit).
3. Setelah aktif, pastikan `.env` memuat:
   ```env
   APP_URL=https://alamat-anda
   FORCE_HTTPS=true
   SESSION_SECURE_COOKIE=true
   ```

Selama HTTPS belum aktif, biarkan `SESSION_SECURE_COOKIE=false`, kalau tidak
Anda tidak akan bisa login.

---

## Tahap 8 — Pasang pengiriman email

Hosting gratis membatasi fungsi `mail()` bawaan PHP, jadi email dikirim lewat
layanan luar. Akun gratis hanya boleh terhubung ke SMTP di **port 587**
dengan STARTTLS; port 25 dan 465 diblokir.

1. Daftar gratis di **brevo.com** (alternatif: MailerSend, Resend, atau Gmail).
2. Masuk ke **SMTP & API → SMTP**, lalu salin *login* dan *master password*.
3. Verifikasi alamat pengirim Anda di menu **Senders**.
4. Isi di `.env` server:
   ```env
   MAIL_MAILER=smtp
   MAIL_HOST=smtp-relay.brevo.com
   MAIL_PORT=587
   MAIL_ENCRYPTION=tls
   MAIL_USERNAME=login-dari-brevo
   MAIL_PASSWORD=master-password-dari-brevo
   MAIL_FROM_ADDRESS="email-yang-sudah-diverifikasi"
   ```
5. Uji dengan mendaftar akun pelanggan baru lalu membuat pesanan.
   Email "Pesanan menunggu pembayaran" harus masuk.

Kalau email gagal terkirim, pesanan tetap tersimpan — kegagalan SMTP sengaja
tidak dibuat menggagalkan proses. Penyebabnya bisa dilihat di
`storage/logs/laravel.log`.

---

## Tahap 9 — Aktifkan pembayaran otomatis (Midtrans)

Mulai dari **Sandbox** supaya bisa diuji tanpa uang sungguhan.

1. Daftar di **midtrans.com/passport**. Login pertama otomatis masuk mode Sandbox.
2. Buka **Settings → Access Keys**, salin **Server Key** dan **Client Key**.
3. Isi di `.env` server:
   ```env
   MIDTRANS_ENABLED=true
   MIDTRANS_PRODUCTION=false
   MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxx
   MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxx
   ```
4. Di dashboard Midtrans, buka **Settings → Configuration**, lalu isi
   **Payment Notification URL** dengan:
   ```
   https://alamat-anda/midtrans/notifikasi
   ```
   Alamat ini yang dipanggil Midtrans saat pembayaran lunas. Tanpa itu,
   status pesanan tidak akan berubah otomatis.
5. Buat pesanan percobaan, klik **Bayar otomatis**, pilih salah satu metode,
   lalu selesaikan dengan data uji dari dokumentasi Midtrans.
   Status pesanan harus berubah menjadi "Lunas · Menunggu Jadwal".

### Pindah ke uang sungguhan

Mode Production baru terbuka setelah aktivasi akun. Untuk bisnis individu,
dokumen yang diminta adalah KTP. Setelah disetujui, Anda bisa menerima
Bank Transfer VA, GoPay, dan QRIS. Lalu di `.env`, ganti kunci dengan kunci
produksi dan ubah `MIDTRANS_PRODUCTION=true`. Jangan lupa mengisi ulang
Payment Notification URL di dashboard mode Production.

---

## Memperbarui situs setelah ada perubahan kode

1. Di laptop, jalankan dan pastikan lulus: `php artisan test`
2. Unggah ulang hanya folder yang berubah (biasanya `app`, `resources`, `routes`).
3. Kalau ada migrasi baru:
   - jalankan `php artisan migrate --force` di database `umkmgo_produksi` lokal,
   - ekspor hanya tabel yang berubah lewat phpMyAdmin,
   - impor ke phpMyAdmin server.
4. Hapus isi `bootstrap/cache` di server supaya pengaturan lama tidak tersangkut.

---

## Masalah yang sering muncul

| Gejala | Penyebab dan solusi |
|---|---|
| HTTP 500 di semua halaman | `.env` belum diunggah, atau `APP_KEY` kosong. Periksa `storage/logs/laravel.log`. |
| Halaman putih kosong | Folder `vendor` belum lengkap terunggah. Ulangi unggah folder itu. |
| "No application encryption key" | `APP_KEY` di `.env` server belum diisi hasil `key:generate --show`. |
| Bisa buka `/.env` dari browser | `htdocs/.htaccess` belum ada atau namanya masih `htdocs.htaccess`. Perbaiki segera. |
| Login selalu kembali ke halaman masuk | `SESSION_SECURE_COOKIE=true` padahal HTTPS belum aktif. Ubah ke `false` dulu. |
| 419 Page Expired | Tabel `sessions` kosong atau `.env` baru diganti. Muat ulang halaman, lalu coba lagi. |
| Email tidak terkirim | Port SMTP bukan 587, atau alamat pengirim belum diverifikasi di Brevo. |
| Status pesanan tidak berubah setelah bayar | Payment Notification URL di Midtrans salah, atau masih memakai `http://`. |
| Situs tiba-tiba mati | Batas pemakaian harian hosting gratis terlampaui. Tunggu, atau pindah ke hosting berbayar. |

---

## Yang masih perlu diperhatikan

- **Tanpa antrian.** Email dikirim langsung saat pengunjung menekan tombol,
  jadi halaman terasa sedikit lebih lambat. Ini konsekuensi tidak adanya SSH.
- **Backup manual.** Ekspor database dari phpMyAdmin secara berkala, dan unduh
  isi `storage/app/private` yang berisi bukti bayar serta materi pelanggan.
- **Verifikasi email pendaftar belum ada.** Siapa pun masih bisa mendaftar
  dengan alamat email palsu.
- **Syarat & Ketentuan dan Kebijakan Privasi masih berisi contoh**, bukan teks
  hukum. Perlu diganti sebelum menerima pelanggan sungguhan.
