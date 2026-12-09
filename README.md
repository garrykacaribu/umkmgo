# UMKMGo — Prototype Web

UMKMGo adalah jasa pembuatan website, katalog digital, dan toko online untuk UMKM. Repositori ini berisi **prototype web interaktif** yang dibuat untuk tugas PBL di Politeknik Negeri Medan.

**Demo online:** https://garrykacaribu.github.io/umkmgo/ 

> Semua nama usaha, harga, pesanan, dan transaksi di dalam demo adalah **data contoh**. Tidak ada pembayaran atau pesan WhatsApp yang benar-benar dikirim.

## Fitur

**Sisi pelanggan**
- Beranda, Paket & Harga dengan tabel perbandingan, dan detail paket
- Keranjang, checkout dengan validasi form, dan instruksi pembayaran (transfer/QRIS contoh)
- Unggah bukti bayar, halaman pesanan berhasil, dan invoice
- Pesanan Saya dengan progres 5 tahap: Pembayaran → Konsultasi → Pengerjaan → Uji Coba → Online
- Kirim materi usaha, ajukan revisi, dan setujui hasil
- Tiket bantuan, perawatan bulanan, dan upgrade paket
- Masuk, daftar, dan lupa kata sandi

**Sisi admin**
- Dashboard alur pesanan dan daftar "perlu tindakan"
- Verifikasi atau tolak pembayaran, serta pindahkan tahap pengerjaan
- Kelola paket dan layanan tambahan (perubahan langsung tampil di situs)
- Daftar pelanggan, balas tiket, dan pengaturan

## Akun demo

| Peran | Email | Kata sandi |
|---|---|---|
| Pelanggan | rina@kedaikopisenja.id | demo1234 |
| Admin | admin@umkmgo.id | admin123 |

Gunakan tombol **Panduan demo** di strip atas untuk menjalankan 6 skenario uji. Tombol **Atur ulang** mengembalikan semua data ke kondisi awal.

## Teknologi

- HTML, CSS, dan JavaScript murni dalam satu file (`index.html`), tanpa framework
- Data disimpan di `localStorage` browser masing-masing pengunjung
- Responsif untuk desktop dan HP

## Versi backend (Laravel + MySQL)

Folder [`backend/`](backend/) berisi aplikasi lengkap dengan Laravel 12 dan database MySQL: akun sungguhan, pesanan tersimpan di database, unggah bukti bayar, panel admin, tiket, **pembayaran otomatis lewat Midtrans**, **notifikasi email**, dan 28 tes otomatis. Cara menjalankan ada di [`backend/README.md`](backend/README.md).

Panduan menerbitkannya ke internet dengan hosting gratis ada di [`backend/deploy/README.md`](backend/deploy/README.md).

## Keterbatasan versi demo (index.html)

Halaman demo di GitHub Pages adalah prototype frontend tanpa backend:
- login, pembayaran, dan notifikasi hanya disimulasikan,
- data tersimpan per browser, sehingga pesanan dari satu perangkat tidak terlihat di perangkat lain.


## Pembuat

Garry Nicholin Kacaribu — D4 Teknologi Rekayasa Perangkat Lunak, Politeknik Negeri Medan
