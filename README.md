# ONE RENT
## Sistem Informasi Pengelolaan Penyewaan Mobil Berbasis Web

ONE RENT merupakan aplikasi berbasis web untuk membantu admin rental mobil mengelola kegiatan operasional penyewaan kendaraan. Sistem ini mengintegrasikan pengelolaan data mobil, pelanggan, reservasi, transaksi sewa, pembayaran, pengembalian, dan denda dalam satu aplikasi.

Aplikasi dikembangkan menggunakan PHP dan MySQL dengan antarmuka yang dirancang agar mudah digunakan oleh admin.

## Fitur Utama

1. **Dashboard** — Menampilkan ringkasan informasi dan aktivitas penyewaan.
2. **Data Mobil** — Mengelola informasi kendaraan, tarif sewa, dan status mobil.
3. **Data Pelanggan** — Mengelola informasi pelanggan.
4. **Reservasi** — Mencatat dan mengelola pemesanan kendaraan.
5. **Transaksi Sewa** — Mengelola transaksi penyewaan berdasarkan reservasi.
6. **Pembayaran** — Mencatat pembayaran transaksi dan pelunasan.
7. **Pengembalian** — Mencatat pengembalian kendaraan.
8. **Denda** — Mengelola denda akibat keterlambatan pengembalian.
9. **Autentikasi dan Profil Admin** — Mengatur akses masuk serta informasi akun admin.

## Teknologi

- **Bahasa pemrograman:** PHP
- **Basis data:** MySQL
- **Lingkungan pengembangan:** Laragon
- **Editor kode:** Visual Studio Code
- **Browser:** Google Chrome atau browser modern lainnya

## Menjalankan Aplikasi di Lokal

### Persyaratan

- Laragon atau lingkungan server lokal yang menyediakan Apache dan MySQL.
- PHP dan MySQL yang kompatibel dengan proyek.
- Browser web.

### Langkah instalasi

1. Unduh atau clone repositori ini.
2. Letakkan folder proyek di direktori web server lokal, misalnya `C:\laragon\www\rental-mobil-ui`.
3. Jalankan Apache dan MySQL melalui Laragon.
4. Buat database MySQL untuk aplikasi.
5. Impor file database `dbUAS.sql` ke database yang telah dibuat.
6. Sesuaikan konfigurasi koneksi database pada file `koneksi.php` dengan lingkungan lokal masing-masing.
7. Buka browser dan akses alamat lokal proyek, misalnya `http://localhost/rental-mobil-ui`.

> **Catatan:** Sesuaikan nama database dan konfigurasi koneksi dengan lingkungan yang digunakan. Jangan mengunggah password database atau kredensial akun ke repositori publik.

## Ruang Lingkup

ONE RENT ditujukan untuk penggunaan internal admin rental mobil. Sistem berfokus pada pencatatan dan pengelolaan administrasi penyewaan kendaraan. Sistem ini tidak mencakup pemesanan mandiri oleh pelanggan, aplikasi mobile, maupun integrasi payment gateway.

## Tahapan Pengembangan

### Milestone 1 — Perancangan dan Pembangunan Awal
- Perancangan struktur aplikasi dan basis data.
- Pembuatan antarmuka sistem.
- Pembangunan fitur utama pengelolaan rental mobil.

### Milestone 2 — Pengembangan dan Penyempurnaan
- Penyempurnaan pengelolaan data mobil dan pelanggan.
- Pengembangan alur reservasi dan transaksi penyewaan.
- Penyempurnaan pencatatan pembayaran, pengembalian, dan denda.
- Penyesuaian validasi input dan pengolahan data.
- Perbaikan antarmuka dan penyesuaian struktur basis data.

## Status Proyek

Proyek ONE RENT dikembangkan sebagai aplikasi pengelolaan penyewaan mobil berbasis web. Pengembangan dilakukan secara bertahap melalui proses perancangan, implementasi, pengujian, dan penyempurnaan fitur sesuai kebutuhan operasional rental mobil.
