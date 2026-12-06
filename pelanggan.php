<?php
// Menandai awal kode PHP.

// MODUL DATA PELANGGAN: menangani proses pengelolaan data pelanggan,
// mulai dari validasi, penambahan, pengeditan, penghapusan, hingga menampilkan data.

// Memanggil file auth.php untuk memastikan admin sudah login.
require_once 'auth.php';

// Memanggil file koneksi.php untuk menghubungkan halaman dengan database.
require_once 'koneksi.php';

// Mengatur zona waktu menjadi WIB agar pengolahan tanggal sesuai waktu Indonesia.
date_default_timezone_set('Asia/Jakarta');


// Membuat fungsi e() untuk mengamankan data sebelum ditampilkan ke HTML.
function e($data) {
    // Mengubah karakter khusus HTML agar tidak dianggap sebagai kode HTML atau JavaScript.
    // Operator ?? '' berarti menggunakan string kosong jika nilai data adalah null.
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}


// Membuat fungsi formatHP() untuk memeriksa dan membersihkan nomor HP.
function formatHP($nomor) {
    // Menghapus spasi di awal dan akhir, kemudian menghilangkan seluruh spasi di dalam nomor.
    $nomor = preg_replace('/\s+/', '', trim($nomor));

    // Memeriksa apakah nomor hanya berisi angka dengan panjang 10 sampai 15 digit.
    // Jika sesuai, nomor dikembalikan. Jika tidak, fungsi mengembalikan false.
    return preg_match('/^[0-9]{10,15}$/', $nomor) ? $nomor : false;
}


// Membuat fungsi tampilkanHP() untuk mengatur format nomor HP saat ditampilkan.
function tampilkanHP($nomor) {
    // Menghapus semua karakter selain angka dari nomor HP.
    $nomor = preg_replace('/[^0-9]/', '', $nomor);

    // Menghitung jumlah digit nomor HP.
    $panjang = strlen($nomor);

    // Jika nomor memiliki maksimal 4 digit, tampilkan tanpa perubahan.
    if ($panjang <= 4) {
        return $nomor;
    }

    // Jika panjang nomor maksimal 11 digit, pisahkan nomor menjadi beberapa kelompok.
    if ($panjang <= 11) {
        return substr($nomor, 0, 4) . '-' .
               substr($nomor, 4, 4) . '-' .
               substr($nomor, 8);
    }

    // Jika nomor lebih dari 11 digit, tetap pisahkan menjadi tiga kelompok.
    return substr($nomor, 0, 4) . '-' .
           substr($nomor, 4, 4) . '-' .
           substr($nomor, 8);
}


// Membuat fungsi formatKTP() untuk memeriksa nomor KTP.
function formatKTP($nomor) {
    // Menghapus spasi di awal, akhir, dan bagian dalam nomor KTP.
    $nomor = preg_replace('/\s+/', '', trim($nomor));

    // Memastikan nomor KTP hanya terdiri dari 16 digit angka.
    // Jika valid, kembalikan nomor. Jika tidak, kembalikan false.
    return preg_match('/^[0-9]{16}$/', $nomor) ? $nomor : false;
}


// Membuat fungsi formatSIM() untuk memeriksa nomor SIM A.
function formatSIM($nomor) {
    // Menghapus spasi di awal, akhir, dan bagian dalam nomor SIM A.
    $nomor = preg_replace('/\s+/', '', trim($nomor));

    // Memastikan nomor SIM A hanya terdiri dari 16 digit angka.
    // Jika valid, kembalikan nomor. Jika tidak, kembalikan false.
    return preg_match('/^[0-9]{16}$/', $nomor) ? $nomor : false;
}


// Membuat fungsi validasiPelanggan() untuk memeriksa kelengkapan dan kebenaran data pelanggan.
function validasiPelanggan($nama, $hp, $ktp, $sim, $tanggal, $alamat) {

    // Memeriksa apakah nama kosong atau melebihi 60 karakter.
    // Memeriksa apakah nomor HP, KTP, dan SIM A tidak valid.
    // Memeriksa apakah tanggal lahir atau alamat belum diisi.
    if (
        $nama === '' || strlen($nama) > 60 ||
        !$hp || !$ktp || !$sim || $tanggal === '' || $alamat === ''
    ) {
        // Mengembalikan pesan jika ada data yang kosong atau tidak sesuai.
        return 'Periksa kembali data pelanggan. Pastikan semua data terisi dengan benar.';
    }

    // Memeriksa apakah alamat melebihi 500 karakter atau tidak mengandung huruf.
    if (strlen($alamat) > 500 || !preg_match('/[a-zA-Z]/', $alamat)) {
        // Mengembalikan pesan jika alamat tidak valid atau terlalu panjang.
        return 'Alamat tidak valid atau terlalu panjang.';
    }

    // Memastikan format tanggal lahir menggunakan pola tahun-bulan-tanggal.
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        // Mengembalikan pesan jika format tanggal tidak sesuai.
        return 'Format tanggal lahir tidak valid.';
    }

    // Memisahkan tanggal, bulan, dan tahun berdasarkan tanda hubung (-).
    $bagianTanggal = explode('-', $tanggal);

    // Memeriksa apakah kombinasi tanggal, bulan, dan tahun benar-benar ada di kalender.
    if (!checkdate((int)$bagianTanggal[1], (int)$bagianTanggal[2], (int)$bagianTanggal[0])) {
        // Mengembalikan pesan jika tanggal kalender tidak valid.
        return 'Tanggal lahir tidak valid.';
    }

    // Memeriksa apakah tanggal lahir lebih besar daripada tanggal hari ini.
    if ($tanggal > date('Y-m-d')) {
        // Mengembalikan pesan jika tanggal lahir berada di masa depan.
        return 'Tanggal lahir tidak boleh melebihi hari ini.';
    }

    // Mengembalikan string kosong jika seluruh data berhasil melewati validasi.
    return '';
}

// Membuat variabel untuk menampung pesan notifikasi berhasil.
$pesan = '';

// Membuat variabel untuk menampung pesan kesalahan saat proses pengelolaan pelanggan.
$error = '';


// PROSES TAMBAH PELANGGAN

// Memeriksa apakah halaman menerima data melalui metode POST
// dan apakah tombol tambah pelanggan dikirim.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_pelanggan'])) {

    // Mengambil nama pelanggan dari form dan menghapus spasi di awal serta akhir.
    $nama = trim($_POST['nama_penyewa'] ?? '');

    // Mengambil nomor HP dari form, kemudian membersihkan dan memvalidasinya.
    $hp = formatHP($_POST['no_hp'] ?? '');

    // Mengambil nomor KTP dari form, kemudian membersihkan dan memvalidasinya.
    $ktp = formatKTP($_POST['no_KTP'] ?? '');

    // Mengambil nomor SIM A dari form, kemudian membersihkan dan memvalidasinya.
    $sim = formatSIM($_POST['no_simA'] ?? '');

    // Mengambil tanggal lahir dari form dan menghapus spasi di awal serta akhir.
    $tanggal = trim($_POST['tanggal_lahir'] ?? '');

    // Mengambil alamat pelanggan dan menghapus spasi di awal serta akhir.
    $alamat = trim($_POST['alamat'] ?? '');

    // Memeriksa seluruh data pelanggan menggunakan fungsi validasiPelanggan().
    // Hasil validasi berupa string kosong jika data benar atau pesan kesalahan jika tidak valid.
    $error = validasiPelanggan($nama, $hp, $ktp, $sim, $tanggal, $alamat);

    // Melanjutkan proses penyimpanan hanya jika tidak ditemukan kesalahan validasi.
    if ($error === '') {

        // Menyiapkan query untuk memeriksa apakah nomor KTP atau SIM A sudah digunakan.
        // Tanda tanya (?) merupakan tempat untuk parameter yang akan diisi.
        $cek = $conn->prepare(
            "SELECT id_penyewa FROM penyewa WHERE no_KTP = ? OR no_simA = ?"
        );

        // Mengisi dua parameter bertipe string dengan nomor KTP dan SIM A.
        $cek->bind_param('ss', $ktp, $sim);

        // Menjalankan query pemeriksaan nomor identitas pelanggan.
        $cek->execute();

        // Mengambil hasil pemeriksaan dari database.
        $hasilCek = $cek->get_result();

        // Memeriksa apakah ditemukan nomor KTP atau SIM A yang sudah terdaftar.
        if ($hasilCek->num_rows > 0) {

            // Mengisi variabel error jika nomor identitas sudah digunakan.
            $error = 'Nomor KTP atau SIM A sudah terdaftar.';

        } else {

            // Menjalankan query untuk mencari nomor ID pelanggan terbesar.
            // SUBSTRING mengambil bagian nomor setelah tiga karakter awal "PNY".
            // CAST mengubah bagian nomor tersebut menjadi angka agar dapat dibandingkan.
            $hasilID = $conn->query("
                SELECT MAX(CAST(SUBSTRING(id_penyewa, 4) AS UNSIGNED)) AS nomor
                FROM penyewa
                WHERE id_penyewa REGEXP '^PNY[0-9]+$'
            ");

            // Mengambil hasil query dalam bentuk array asosiatif.
            $dataID = $hasilID->fetch_assoc();

            // Mengambil nomor ID terbesar, lalu menambahkan angka 1 untuk ID berikutnya.
            // Jika belum ada data, nomor awal dianggap 0.
            $nomorBaru = (int)($dataID['nomor'] ?? 0) + 1;

            // Membuat ID pelanggan dengan awalan PNY dan nomor tiga digit.
            // Contoh: PNY001, PNY002, dan seterusnya.
            $id = 'PNY' . str_pad($nomorBaru, 3, '0', STR_PAD_LEFT);

            // Menyiapkan query INSERT untuk menyimpan data pelanggan baru.
            $stmt = $conn->prepare("
                INSERT INTO penyewa
                (id_penyewa, nama_penyewa, no_hp, no_KTP, no_simA, tanggal_lahir, alamat)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            // Menghubungkan tujuh parameter string dengan kolom yang akan disimpan.
            $stmt->bind_param(
                'sssssss',
                $id, $nama, $hp, $ktp, $sim, $tanggal, $alamat
            );

            // Menjalankan proses penyimpanan data pelanggan ke database.
            if ($stmt->execute()) {

                // Mengarahkan kembali admin ke halaman pelanggan
                // dengan parameter berhasil sebagai tanda bahwa data sudah ditambahkan.
                header('Location: pelanggan.php?berhasil=1');

                // Menghentikan proses PHP setelah pengalihan halaman.
                exit;
            }

            // Menampilkan pesan jika proses penambahan pelanggan gagal.
            $error = 'Gagal menambahkan pelanggan.';
        }

        // Menutup prepared statement pemeriksaan nomor identitas.
        $cek->close();
    }
}


// PROSES EDIT PELANGGAN

// Memeriksa apakah halaman menerima metode POST
// dan apakah tombol edit pelanggan dikirim.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_pelanggan'])) {

    // Mengambil ID pelanggan yang akan diedit dari form.
    $id = trim($_POST['id_penyewa'] ?? '');

    // Mengambil nama pelanggan baru dari form.
    $nama = trim($_POST['nama_penyewa'] ?? '');

    // Mengambil dan memvalidasi nomor HP baru.
    $hp = formatHP($_POST['no_hp'] ?? '');

    // Mengambil dan memvalidasi nomor KTP baru.
    $ktp = formatKTP($_POST['no_KTP'] ?? '');

    // Mengambil dan memvalidasi nomor SIM A baru.
    $sim = formatSIM($_POST['no_simA'] ?? '');

    // Mengambil tanggal lahir baru dari form.
    $tanggal = trim($_POST['tanggal_lahir'] ?? '');

    // Mengambil alamat baru dari form.
    $alamat = trim($_POST['alamat'] ?? '');

    // Memeriksa kelengkapan dan kebenaran seluruh data yang akan diperbarui.
    $error = validasiPelanggan($nama, $hp, $ktp, $sim, $tanggal, $alamat);

    // Memeriksa apakah validasi berhasil tetapi ID pelanggan tidak ditemukan dalam input.
    if ($error === '' && $id === '') {

        // Mengisi pesan kesalahan jika ID pelanggan kosong.
        $error = 'Data pelanggan tidak ditemukan.';
    }

    // Melanjutkan pemeriksaan jika belum ditemukan kesalahan.
    if ($error === '') {

        // Menyiapkan query untuk memastikan ID pelanggan benar-benar tersedia di database.
        $cekID = $conn->prepare("SELECT id_penyewa FROM penyewa WHERE id_penyewa = ?");

        // Menghubungkan ID pelanggan ke parameter query.
        $cekID->bind_param('s', $id);

        // Menjalankan query pemeriksaan ID pelanggan.
        $cekID->execute();

        // Memeriksa apakah ID pelanggan tidak ditemukan dalam database.
        if ($cekID->get_result()->num_rows === 0) {

            // Mengisi pesan kesalahan jika data pelanggan tidak tersedia.
            $error = 'Data pelanggan tidak ditemukan.';
        }

        // Menutup prepared statement pemeriksaan ID.
        $cekID->close();
    }

    // Melanjutkan proses edit jika seluruh pemeriksaan sebelumnya berhasil.
    if ($error === '') {

        // Menyiapkan query untuk memeriksa apakah KTP atau SIM A
        // digunakan oleh pelanggan lain selain pelanggan yang sedang diedit.
        $cek = $conn->prepare("
            SELECT id_penyewa FROM penyewa
            WHERE (no_KTP = ? OR no_simA = ?) AND id_penyewa != ?
        ");

        // Menghubungkan nomor KTP, nomor SIM A, dan ID pelanggan ke query.
        $cek->bind_param('sss', $ktp, $sim, $id);

        // Menjalankan pemeriksaan nomor identitas.
        $cek->execute();

        // Memeriksa apakah nomor identitas sudah digunakan pelanggan lain.
        if ($cek->get_result()->num_rows > 0) {

            // Mengisi pesan kesalahan jika KTP atau SIM A sudah digunakan.
            $error = 'Nomor KTP atau SIM A sudah digunakan pelanggan lain.';

        } else {

            // Menyiapkan query UPDATE untuk memperbarui informasi pelanggan.
            $stmt = $conn->prepare("
                UPDATE penyewa
                SET nama_penyewa = ?, no_hp = ?, no_KTP = ?,
                    no_simA = ?, tanggal_lahir = ?, alamat = ?
                WHERE id_penyewa = ?
            ");

            // Menghubungkan enam data baru dan ID pelanggan ke query UPDATE.
            $stmt->bind_param(
                'sssssss',
                $nama, $hp, $ktp, $sim, $tanggal, $alamat, $id
            );

            // Menjalankan proses pembaruan data pelanggan.
            if ($stmt->execute()) {

                // Mengarahkan admin kembali ke halaman pelanggan
                // dengan parameter diedit sebagai tanda pembaruan berhasil.
                header('Location: pelanggan.php?diedit=1');

                // Menghentikan proses PHP setelah pengalihan halaman.
                exit;
            }

            // Menampilkan pesan jika pembaruan data gagal.
            $error = 'Gagal memperbarui data pelanggan.';
        }

        // Menutup prepared statement pemeriksaan nomor identitas.
        $cek->close();
    }
}


// PROSES HAPUS PELANGGAN

// Memeriksa apakah halaman menerima metode POST
// dan apakah tombol hapus pelanggan dikirim.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_pelanggan'])) {

    // Mengambil ID pelanggan yang akan dihapus dari form.
    $id = trim($_POST['id_penyewa'] ?? '');

    // Menyiapkan query DELETE untuk menghapus pelanggan berdasarkan ID.
    $stmt = $conn->prepare("DELETE FROM penyewa WHERE id_penyewa = ?");

    // Menghubungkan ID pelanggan ke parameter query.
    $stmt->bind_param('s', $id);

    // Menjalankan proses penghapusan data pelanggan.
    if ($stmt->execute()) {

        // Memeriksa apakah ada baris data yang benar-benar berhasil dihapus.
        if ($stmt->affected_rows > 0) {

            // Mengarahkan admin kembali ke halaman pelanggan
            // dengan parameter dihapus sebagai tanda penghapusan berhasil.
            header('Location: pelanggan.php?dihapus=1');

            // Menghentikan proses PHP setelah pengalihan halaman.
            exit;
        }

        // Menampilkan pesan jika ID pelanggan tidak ditemukan atau tidak ada data yang terhapus.
        $error = 'Data pelanggan tidak ditemukan.';

    } else {

        // Memeriksa apakah penghapusan gagal karena data pelanggan masih terhubung
        // dengan data lain melalui relasi foreign key.
        if ($stmt->errno === 1451) {

            // Menampilkan pesan bahwa pelanggan masih digunakan pada reservasi atau transaksi.
            $error = 'Pelanggan tidak dapat dihapus karena masih digunakan pada data reservasi atau transaksi.';

        } else {

            // Menampilkan pesan umum jika proses penghapusan mengalami kegagalan lain.
            $error = 'Gagal menghapus data pelanggan.';
        }
    }
}


// PENGATURAN PESAN NOTIFIKASI

// Memeriksa apakah URL memiliki parameter berhasil.
if (isset($_GET['berhasil'])) {

    // Menampilkan pesan bahwa pelanggan berhasil ditambahkan.
    $pesan = 'Pelanggan berhasil ditambahkan.';

// Jika tidak ada parameter berhasil, periksa parameter diedit.
} elseif (isset($_GET['diedit'])) {

    // Menampilkan pesan bahwa data pelanggan berhasil diperbarui.
    $pesan = 'Data pelanggan berhasil diperbarui.';

// Jika tidak ada parameter sebelumnya, periksa parameter dihapus.
} elseif (isset($_GET['dihapus'])) {

    // Menampilkan pesan bahwa data pelanggan berhasil dihapus.
    $pesan = 'Data pelanggan berhasil dihapus.';
}


// MENGAMBIL DATA PELANGGAN

// Mengambil seluruh data dari tabel penyewa dan mengurutkannya berdasarkan ID pelanggan secara menaik.
$queryPelanggan = $conn->query("SELECT * FROM penyewa ORDER BY id_penyewa ASC");

// Menghitung jumlah seluruh data pelanggan yang diperoleh dari hasil query.
$totalPelanggan = $queryPelanggan->num_rows;

// Menutup bagian kode PHP dan melanjutkan ke bagian HTML.
?>

<!DOCTYPE html>
<!-- Menentukan bahwa dokumen menggunakan standar HTML5. -->

<html lang="id">
<!-- Membuka dokumen HTML dan menentukan bahasa halaman adalah bahasa Indonesia. -->

<head>
    <!-- Membuka bagian head yang berisi informasi halaman dan pemanggilan file pendukung. -->

    <meta charset="UTF-8">
    <!-- Mengatur karakter halaman agar mendukung berbagai huruf dan simbol. -->

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Membuat ukuran tampilan halaman menyesuaikan lebar perangkat. -->

    <title>Data Pelanggan | ONE RENT</title>
    <!-- Menentukan judul yang ditampilkan pada tab browser. -->

    <link rel="stylesheet" href="style.css">
    <!-- Menghubungkan halaman pelanggan dengan file CSS utama. -->

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Mengambil jenis huruf Outfit dari Google Fonts. -->

    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Memanggil pustaka Lucide untuk menampilkan ikon pada halaman. -->


<style>
/* Membuka bagian CSS khusus untuk mengatur tampilan halaman pelanggan. */

body {
    /* Mengatur jenis huruf utama yang digunakan pada halaman. */
    font-family: 'Outfit', sans-serif;
}

/* JUDUL HALAMAN */

/* Mengatur susunan bagian judul halaman dan tombol tambah pelanggan. */
.customer-heading {
    display: flex; /* Menyusun isi secara horizontal. */
    justify-content: space-between; /* Memberi jarak antara judul dan tombol. */
    align-items: center; /* Menyelaraskan isi secara vertikal. */
    gap: 15px; /* Memberikan jarak antar elemen. */
    margin-bottom: 24px; /* Memberikan jarak di bawah bagian judul. */
}

/* Mengatur tampilan teks judul halaman. */
.customer-heading h2 {
    color: var(--white); /* Menggunakan warna putih dari variabel CSS. */
    font-size: 22px; /* Mengatur ukuran huruf judul. */
    margin-bottom: 5px; /* Memberikan jarak di bawah judul. */
}

/* Mengatur tampilan deskripsi di bawah judul halaman. */
.customer-heading p {
    color: #a7abc1; /* Memberikan warna abu-abu kebiruan pada deskripsi. */
    font-size: 12px; /* Mengatur ukuran huruf deskripsi. */
}

/* TOTAL PELANGGAN */

/* Mengatur kotak ringkasan jumlah pelanggan. */
.customer-summary {
    display: flex; /* Menyusun ikon dan informasi secara horizontal. */
    align-items: center; /* Menyelaraskan ikon dan teks secara vertikal. */
    gap: 16px; /* Memberikan jarak antara ikon dan informasi. */
    max-width: 300px; /* Membatasi lebar maksimal kotak ringkasan. */
    padding: 20px; /* Memberikan ruang di dalam kotak. */
    margin-bottom: 22px; /* Memberikan jarak dengan bagian di bawahnya. */
    background: var(--card); /* Menggunakan warna latar kotak dari variabel CSS. */
    border-radius: 14px; /* Membuat sudut kotak melengkung. */
}

/* Mengatur kotak latar belakang ikon jumlah pelanggan. */
.customer-summary-icon {
    display: flex; /* Mengaktifkan pengaturan tata letak flex. */
    align-items: center; /* Menempatkan ikon di tengah secara vertikal. */
    justify-content: center; /* Menempatkan ikon di tengah secara horizontal. */
    width: 48px; /* Mengatur lebar kotak ikon. */
    height: 48px; /* Mengatur tinggi kotak ikon. */
    color: var(--peach); /* Memberikan warna peach pada ikon. */
    background: rgba(249,177,122,.15); /* Memberikan latar peach transparan. */
    border-radius: 12px; /* Membuat sudut kotak ikon melengkung. */
}

/* Mengatur tampilan teks kecil pada ringkasan pelanggan. */
.customer-summary small {
    color: #c0c2d0; /* Memberikan warna abu-abu terang. */
    font-size: 12px; /* Mengatur ukuran teks kecil. */
}

/* Mengatur angka jumlah pelanggan. */
.customer-summary h3 {
    margin-top: 4px; /* Memberikan jarak antara label dan angka. */
    color: white; /* Menggunakan warna putih. */
    font-size: 23px; /* Mengatur ukuran angka jumlah pelanggan. */
}

/* PENCARIAN DAN TOMBOL TAMBAH */

/* Mengatur susunan bagian pencarian dan tombol tambah pelanggan. */
.customer-toolbar {
    display: flex; /* Menyusun elemen secara horizontal. */
    justify-content: space-between; /* Memisahkan bagian informasi dan pencarian. */
    align-items: center; /* Menyelaraskan elemen secara vertikal. */
    flex-wrap: wrap; /* Memungkinkan elemen turun ke baris berikutnya. */
    gap: 15px; /* Memberikan jarak antar elemen. */
    margin-bottom: 20px; /* Memberikan jarak dengan bagian berikutnya. */
}

/* Mengatur area pembungkus kolom pencarian. */
.customer-search {
    position: relative; /* Menjadi acuan posisi ikon pencarian. */
    flex: 1; /* Memungkinkan area pencarian menggunakan ruang yang tersedia. */
    max-width: 350px; /* Membatasi lebar maksimal kolom pencarian. */
}

/* Mengatur posisi dan ukuran ikon pencarian. */
.customer-search i, .customer-search svg {
    position: absolute; /* Memungkinkan ikon ditempatkan di dalam kolom pencarian. */
    top: 50%; /* Menempatkan ikon pada bagian tengah vertikal. */
    left: 14px; /* Memberikan jarak ikon dari sisi kiri. */
    width: 17px; /* Mengatur lebar ikon. */
    height: 17px; /* Mengatur tinggi ikon. */
    transform: translateY(-50%); /* Menggeser ikon agar benar-benar berada di tengah. */
    color: #999fb9; /* Memberikan warna abu-abu kebiruan pada ikon. */
}

/* Mengatur tampilan kolom input pencarian. */
.customer-search input {
    width: 100%; /* Membuat input memenuhi lebar pembungkusnya. */
    padding: 12px 14px 12px 42px; /* Memberikan ruang, khususnya untuk ikon di sebelah kiri. */
    color: white; /* Mengatur warna teks yang diketik menjadi putih. */
    background: #2D3250; /* Memberikan latar belakang biru navy. */
    border: 1px solid rgba(255,255,255,.1); /* Memberikan garis tepi transparan. */
    border-radius: 9px; /* Membuat sudut input melengkung. */
    outline: none; /* Menghilangkan garis luar bawaan browser. */
    font-family: inherit; /* Menggunakan jenis huruf yang sama dengan halaman. */
    font-size: 12px; /* Mengatur ukuran teks input. */
}

/* Mengubah warna garis tepi ketika kolom pencarian sedang dipilih. */
.customer-search input:focus {
    border-color: var(--peach); /* Menggunakan warna peach ketika input aktif. */
}

/* Mengatur tampilan tombol utama seperti tombol Tambah Pelanggan. */
.primary-btn {
    border: 0; /* Menghilangkan garis tepi tombol. */
    border-radius: 7px; /* Membuat sudut tombol melengkung. */
    padding: 9px 13px; /* Mengatur ruang di dalam tombol. */
    font: 600 12px Outfit, sans-serif; /* Mengatur ketebalan, ukuran, dan jenis huruf. */
    cursor: pointer; /* Mengubah kursor menjadi tangan ketika diarahkan ke tombol. */
    text-decoration: none; /* Menghilangkan garis bawah jika tombol berupa tautan. */
    display: inline-flex; /* Menyusun ikon dan teks secara sejajar. */
    align-items: center; /* Menyelaraskan ikon dan teks secara vertikal. */
    gap: 7px; /* Memberikan jarak antara ikon dan teks. */
    background: var(--peach); /* Memberikan warna latar peach. */
    color: var(--navy); /* Memberikan warna teks navy. */
}

/* Mengatur efek ketika kursor diarahkan ke tombol utama. */
.primary-btn:hover {
    opacity: .9; /* Sedikit mengurangi tingkat transparansi tombol. */
}

/* TABEL PELANGGAN */

/* Membuat pembungkus tabel dapat digulir secara horizontal jika diperlukan. */
.customer-table-wrap {
    overflow-x: auto; /* Menampilkan scroll horizontal jika tabel terlalu lebar. */
}

/* Mengatur ukuran dan susunan tabel pelanggan. */
.customer-table {
    width: 100%; /* Membuat tabel memenuhi lebar pembungkus. */
    min-width: 750px; /* Menentukan lebar minimum agar kolom tidak terlalu sempit. */
    border-collapse: collapse; /* Menggabungkan garis batas antarsel tabel. */
}

/* Mengatur tampilan judul kolom tabel. */
.customer-table th {
    padding: 15px 13px; /* Memberikan ruang di dalam sel judul kolom. */
    color: #aeb2c8; /* Mengatur warna teks judul kolom. */
    background: rgba(45,50,80,.6); /* Memberikan latar navy transparan. */
    font-size: 12px; /* Mengatur ukuran teks judul kolom. */
    font-weight: 600; /* Membuat teks judul kolom lebih tebal. */
    text-align: left; /* Menempatkan teks di sisi kiri. */
}

/* Mengatur tampilan isi sel tabel. */
.customer-table td {
    padding: 16px 13px; /* Memberikan ruang di dalam setiap sel. */
    color: #f2f2f7; /* Mengatur warna teks isi tabel. */
    border-bottom: 1px solid rgba(255,255,255,.07); /* Memberikan garis pemisah di bawah baris. */
    font-size: 12px; /* Mengatur ukuran teks isi tabel. */
}

/* Memberikan efek latar ketika kursor diarahkan ke baris tabel. */
.customer-table tr:hover td {
    background: rgba(255,255,255,.025); /* Memberikan latar putih yang sangat transparan. */
}

/* Mengatur warna dan ketebalan teks ID pelanggan. */
.customer-id {
    color: var(--peach); /* Menggunakan warna peach untuk ID pelanggan. */
    font-weight: 400; /* Mengatur ketebalan teks normal. */
}

/* Mengatur susunan dan jarak antar tombol Detail, Edit, dan Hapus. */
.customer-actions {
    display: flex; /* Membuat tombol berjajar ke samping. */
    gap: 8px; /* Memberikan jarak 8 piksel antar tombol. */
}

/* Mengatur ukuran dan tampilan dasar tombol aksi. */
.customer-action {
    display: flex; /* Mengaktifkan pengaturan flex pada tombol. */
    align-items: center; /* Menempatkan ikon di tengah secara vertikal. */
    justify-content: center; /* Menempatkan ikon di tengah secara horizontal. */
    width: 29px; /* Mengatur lebar tombol. */
    height: 29px; /* Mengatur tinggi tombol. */
    background: transparent; /* Membuat latar tombol transparan. */
    border: none; /* Menghilangkan garis tepi tombol. */
    border-radius: 8px; /* Membuat sudut tombol melengkung. */
    cursor: pointer; /* Menampilkan kursor tangan saat tombol diarahkan. */
}

/* Mengatur ukuran ikon mata, pensil, dan tempat sampah. */
.customer-action i,
.customer-action svg {
    width: 16px; /* Mengatur lebar ikon. */
    height: 16px; /* Mengatur tinggi ikon. */
}

/* Mengatur warna dan latar tombol detail. */
.customer-detail-btn {
    color: #3979B8; /* Memberikan warna biru pada ikon detail. */
    background: #2D3250; /* Memberikan latar navy pada tombol. */
}

/* Mengatur warna dan latar tombol edit. */
.customer-edit-btn {
    color: #D98B42; /* Memberikan warna oranye pada ikon edit. */
    background: #2D3250; /* Memberikan latar navy pada tombol. */
}

/* Mengatur warna dan latar tombol hapus. */
.customer-delete-btn {
    color: #D9534F; /* Memberikan warna merah pada ikon hapus. */
    background:#2D3250; /* Memberikan latar navy pada tombol. */
}

/* HOVER TOMBOL DETAIL - BIRU */

/* Mengatur tampilan tombol detail ketika kursor diarahkan ke tombol. */
.customer-detail-btn:hover {
    background: rgba(70, 144, 218, 0.13); /* Memberikan latar biru transparan. */
    border: 1px solid #58a0e9; /* Memberikan garis tepi biru. */
}

/* HOVER TOMBOL EDIT - ORANYE */

/* Mengatur tampilan tombol edit ketika kursor diarahkan ke tombol. */
.customer-edit-btn:hover {
    background: rgba(217, 139, 66, 0.13); /* Memberikan latar oranye transparan. */
    border: 1px solid rgba(217, 139, 66, 0.5); /* Memberikan garis tepi oranye transparan. */
}

/* HOVER TOMBOL HAPUS - MERAH */

/* Mengatur tampilan tombol hapus ketika kursor diarahkan ke tombol. */
.customer-delete-btn:hover {
    background: rgba(217, 83, 79, 0.13); /* Memberikan latar merah transparan. */
    border: 1px solid rgba(217, 83, 79, 0.5); /* Memberikan garis tepi merah transparan. */
}

/* Mengatur tampilan baris ketika tabel tidak memiliki data atau hasil pencarian. */
.customer-empty {
    padding: 35px !important; /* Memberikan ruang di dalam baris kosong. */
    color: #aeb2c8 !important; /* Memberikan warna abu-abu kebiruan. */
    text-align: center; /* Menempatkan teks di tengah. */
}

/* MODAL */

/* Mengatur lapisan modal yang menutupi seluruh halaman. */
.customer-modal {
    position: fixed; /* Membuat modal tetap pada posisi layar. */
    inset: 0; /* Membuat modal memenuhi seluruh sisi layar. */
    z-index: 999; /* Menempatkan modal di atas elemen lainnya. */
    display: none; /* Menyembunyikan modal secara default. */
    align-items: center; /* Menempatkan kotak modal di tengah secara vertikal. */
    justify-content: center; /* Menempatkan kotak modal di tengah secara horizontal. */
    padding: 20px; /* Memberikan jarak dari tepi layar. */
    background: rgba(10,12,25,.72); /* Memberikan lapisan gelap transparan di belakang modal. */
    backdrop-filter: blur(5px); /* Memberikan efek blur pada halaman di belakang modal. */
}

/* Menampilkan modal ketika memiliki class show. */
.customer-modal.show {
    display: flex; /* Mengubah modal menjadi terlihat dengan tata letak flex. */
}

/* Mengatur kotak utama yang menjadi isi modal. */
.customer-modal-card {
    width: 100%; /* Membuat kotak modal menggunakan lebar yang tersedia. */
    max-width: 650px; /* Membatasi lebar maksimal kotak modal. */
    max-height: 90vh; /* Membatasi tinggi modal maksimal 90% tinggi layar. */
    overflow-y: auto; /* Menampilkan scroll vertikal jika isi modal terlalu panjang. */
    padding: 26px; /* Memberikan ruang di dalam kotak modal. */
    background: #424769; /* Memberikan latar belakang biru keabu-abuan. */
    border-radius: 16px; /* Membuat sudut kotak modal melengkung. */
    box-shadow: 0 20px 60px rgba(0,0,0,.35); /* Memberikan bayangan pada kotak modal. */
}

/* Mengatur susunan judul dan tombol tutup modal. */
.customer-modal-header {
    display: flex; /* Menyusun judul dan tombol tutup secara horizontal. */
    align-items: center; /* Menyelaraskan keduanya secara vertikal. */
    justify-content: space-between; /* Memisahkan judul dan tombol tutup. */
    margin-bottom: 23px; /* Memberikan jarak dengan isi modal. */
}

/* Mengatur tampilan judul pada bagian atas modal. */
.customer-modal-header h3 {
    color: white; /* Menggunakan warna putih. */
    font-size: 19px; /* Mengatur ukuran judul modal. */
}

/* Mengatur tampilan tombol tutup modal. */
.customer-close {
    color: #c6c8d7; /* Memberikan warna abu-abu terang pada ikon tutup. */
    background: transparent; /* Membuat latar tombol transparan. */
    border: none; /* Menghilangkan garis tepi tombol. */
    cursor: pointer; /* Mengubah kursor menjadi tangan ketika diarahkan. */
}

/* FORM PELANGGAN */

/* Mengatur susunan kolom form dan detail pelanggan. */
.customer-form-grid,
.customer-detail-grid {
    display: grid; /* Menggunakan tata letak grid. */
    grid-template-columns: 1fr 1fr; /* Membuat dua kolom dengan lebar yang sama. */
    gap: 17px; /* Memberikan jarak antar kolom dan baris. */
}

/* Mengatur susunan label dan input dalam setiap bagian form. */
.customer-field {
    display: flex; /* Mengaktifkan tata letak flex. */
    flex-direction: column; /* Menyusun label dan input secara vertikal. */
    gap: 8px; /* Memberikan jarak antara label dan input. */
}

/* Membuat elemen dengan class full memenuhi seluruh kolom grid. */
.customer-field.full {
    grid-column: 1 / -1; /* Memperluas elemen dari kolom pertama sampai terakhir. */
}

/* Mengatur tampilan label pada form pelanggan. */
.customer-field label {
    color: #e1e2ec; /* Memberikan warna abu-abu terang. */
    font-size: 12px; /* Mengatur ukuran teks label. */
    font-weight: 700; /* Membuat teks label tebal. */
}

/* Mengatur tampilan input dan textarea pada form. */
.customer-field input,
.customer-field textarea {
    width: 100%; /* Membuat input memenuhi lebar pembungkus. */
    padding: 12px; /* Memberikan ruang di dalam input. */
    color: white; /* Mengatur warna teks input menjadi putih. */
    background: #2D3250; /* Memberikan latar navy. */
    border: 1px solid rgba(255,255,255,.12); /* Memberikan garis tepi transparan. */
    border-radius: 8px; /* Membuat sudut input melengkung. */
    outline: none; /* Menghilangkan garis luar bawaan browser. */
    font-family: inherit; /* Menggunakan jenis huruf yang sama dengan halaman. */
    font-size: 13px; /* Mengatur ukuran teks input. */
}

/* Mengubah warna garis tepi ketika input atau textarea dipilih. */
.customer-field input:focus,
.customer-field textarea:focus {
    border-color: var(--peach); /* Memberikan garis tepi warna peach. */
}

/* Mengatur tinggi minimum dan kemampuan mengubah ukuran textarea. */
.customer-field textarea {
    min-height: 75px; /* Menentukan tinggi minimum area alamat. */
    resize: vertical; /* Mengizinkan perubahan ukuran secara vertikal. */
}

/* Mengatur warna teks petunjuk pada input dan textarea. */
.customer-field input::placeholder,
.customer-field textarea::placeholder {
    color: #9298b1; /* Memberikan warna abu-abu kebiruan pada placeholder. */
}

/* TOMBOL FORM */

/* Mengatur posisi tombol Batal dan Simpan. */
.customer-form-actions {
    display: flex; /* Menyusun tombol secara horizontal. */
    justify-content: flex-end; /* Menempatkan tombol di sisi kanan. */
    gap: 10px; /* Memberikan jarak antar tombol. */
    margin-top: 24px; /* Memberikan jarak antara form dan tombol. */
}

/* Mengatur tampilan dasar tombol Batal dan Simpan. */
.customer-cancel,
.customer-save {
    padding: 11px 18px; /* Memberikan ruang di dalam tombol. */
    border: none; /* Menghilangkan garis tepi tombol. */
    border-radius: 8px; /* Membuat sudut tombol melengkung. */
    font-family: inherit; /* Menggunakan jenis huruf halaman. */
    font-weight: 700; /* Membuat tulisan tombol tebal. */
    cursor: pointer; /* Mengubah kursor menjadi tangan. */
}

/* Mengatur warna tombol Batal. */
.customer-cancel {
    color: white; /* Mengatur teks tombol menjadi putih. */
    background: #555b7d; /* Memberikan latar abu-abu kebiruan. */
}

/* Mengatur warna tombol Simpan. */
.customer-save {
    color: #2D3250; /* Mengatur warna teks menjadi navy. */
    background: var(--peach); /* Memberikan latar peach. */
}

/* DETAIL PELANGGAN */

/* Mengatur jarak antarbagian informasi pada modal detail. */
.customer-detail-grid {
    gap: 18px; /* Memberikan jarak antar kotak informasi. */
}

/* Mengatur tampilan setiap kotak informasi pelanggan. */
.customer-detail-item {
    min-width: 0; /* Mengizinkan elemen mengecil sesuai ruang yang tersedia. */
    padding: 14px; /* Memberikan ruang di dalam kotak informasi. */
    background: #2D3250; /* Memberikan latar navy. */
    border-radius: 9px; /* Membuat sudut kotak melengkung. */
}

/* Mengatur tampilan label kecil pada setiap informasi detail. */
.customer-detail-item small {
    display: block; /* Membuat label berada pada baris tersendiri. */
    margin-bottom: 7px; /* Memberikan jarak antara label dan isi. */
    color: #aeb2c8; /* Memberikan warna abu-abu kebiruan. */
    font-size: 11px; /* Mengatur ukuran teks label. */
}

/* Mengatur tampilan isi informasi detail pelanggan. */
.customer-detail-item p {
    color: white; /* Menggunakan warna putih. */
    font-size: 13px; /* Mengatur ukuran teks informasi. */
    overflow-wrap: anywhere; /* Memungkinkan teks panjang berpindah baris. */
}

/* NOTIFIKASI */

/* Mengatur tampilan umum notifikasi berhasil dan gagal. */
.customer-alert {
    display: flex; /* Menyusun pesan dan tombol tutup secara horizontal. */
    align-items: center; /* Menyelaraskan isi secara vertikal. */
    justify-content: space-between; /* Memisahkan pesan dan tombol tutup. */
    padding: 13px 16px; /* Memberikan ruang di dalam notifikasi. */
    margin-bottom: 18px; /* Memberikan jarak dengan elemen berikutnya. */
    border-radius: 9px; /* Membuat sudut notifikasi melengkung. */
    font-size: 13px; /* Mengatur ukuran teks notifikasi. */
}

/* Mengatur warna notifikasi ketika proses berhasil. */
.customer-alert.success {
    color: #a6e5c3; /* Memberikan warna hijau muda pada teks. */
    background: rgba(85,184,137,.14); /* Memberikan latar hijau transparan. */
    border: 1px solid rgba(85,184,137,.25); /* Memberikan garis tepi hijau transparan. */
}

/* Mengatur warna notifikasi ketika terjadi kesalahan. */
.customer-alert.error {
    color: #ffb1b1; /* Memberikan warna merah muda pada teks. */
    background: rgba(217,83,79,.14); /* Memberikan latar merah transparan. */
    border: 1px solid rgba(217,83,79,.25); /* Memberikan garis tepi merah transparan. */
}

/* Mengatur tampilan tombol tutup notifikasi. */
.customer-alert button {
    color: inherit; /* Menggunakan warna teks dari elemen induk. */
    background: transparent; /* Membuat latar tombol transparan. */
    border: none; /* Menghilangkan garis tepi tombol. */
    cursor: pointer; /* Mengubah kursor menjadi tangan. */
}

/* MODAL HAPUS */

/* Mengatur ukuran dan posisi khusus kotak konfirmasi hapus. */
.customer-delete-card {
    max-width: 430px; /* Membatasi lebar kotak konfirmasi hapus. */
    text-align: center; /* Menempatkan teks di tengah. */
}

/* Mengatur lingkaran latar belakang ikon hapus. */
.customer-delete-icon {
    display: flex; /* Mengaktifkan tata letak flex. */
    align-items: center; /* Menempatkan ikon di tengah secara vertikal. */
    justify-content: center; /* Menempatkan ikon di tengah secara horizontal. */
    width: 65px; /* Mengatur lebar lingkaran ikon. */
    height: 65px; /* Mengatur tinggi lingkaran ikon. */
    margin: 0 auto 18px; /* Menempatkan ikon di tengah dan memberikan jarak bawah. */
    color: #e47777; /* Memberikan warna merah muda pada ikon. */
    background: rgba(217,83,79,.15); /* Memberikan latar merah transparan. */
    border-radius: 50%; /* Membuat latar berbentuk lingkaran. */
}

/* Mengatur ukuran ikon tempat sampah pada modal hapus. */
.customer-delete-icon i,
.customer-delete-icon svg {
    width: 30px; /* Mengatur lebar ikon. */
    height: 30px; /* Mengatur tinggi ikon. */
}

/* Mengatur tampilan judul pada modal hapus. */
.customer-delete-card h3 {
    margin-bottom: 10px; /* Memberikan jarak antara judul dan deskripsi. */
    color: white; /* Menggunakan warna putih. */
    font-size: 19px; /* Mengatur ukuran judul. */
}

/* Mengatur tampilan deskripsi pada modal hapus. */
.customer-delete-card p {
    color: #c0c2d0; /* Memberikan warna abu-abu terang. */
    font-size: 13px; /* Mengatur ukuran teks. */
    line-height: 1.7; /* Memberikan jarak antarbaris teks. */
}

/* Memberikan penekanan pada nama pelanggan yang akan dihapus. */
.customer-delete-name {
    color: #ffb1b1; /* Menggunakan warna merah muda. */
    font-weight: 800; /* Membuat nama pelanggan sangat tebal. */
}

/* Mengatur kotak pesan peringatan pada modal hapus. */
.customer-delete-warning {
    padding: 11px; /* Memberikan ruang di dalam kotak peringatan. */
    margin-top: 15px; /* Memberikan jarak dari deskripsi. */
    color: #ffb1b1; /* Memberikan warna merah muda pada teks. */
    background: rgba(217,83,79,.12); /* Memberikan latar merah transparan. */
    border: 1px solid rgba(217,83,79,.2); /* Memberikan garis tepi merah transparan. */
    border-radius: 9px; /* Membuat sudut kotak melengkung. */
    font-size: 11px; /* Mengatur ukuran teks peringatan. */
    line-height: 1.6; /* Mengatur jarak antarbaris. */
}

/* Mengatur posisi tombol Batal dan Ya, Hapus. */
.customer-delete-actions {
    display: flex; /* Menyusun tombol secara horizontal. */
    justify-content: center; /* Menempatkan tombol di tengah. */
    gap: 10px; /* Memberikan jarak antar tombol. */
    margin-top: 23px; /* Memberikan jarak dari pesan peringatan. */
}

/* Mengatur tampilan tombol konfirmasi penghapusan. */
.customer-delete-confirm {
    padding: 11px 18px; /* Memberikan ruang di dalam tombol. */
    color: white; /* Menggunakan warna teks putih. */
    background: #D9534F; /* Memberikan latar merah. */
    border: none; /* Menghilangkan garis tepi tombol. */
    border-radius: 8px; /* Membuat sudut tombol melengkung. */
    font-family: inherit; /* Menggunakan jenis huruf halaman. */
    font-weight: 700; /* Membuat teks tombol tebal. */
    cursor: pointer; /* Mengubah kursor menjadi tangan. */
}

/* Mengubah warna tombol hapus ketika kursor diarahkan ke tombol. */
.customer-delete-confirm:hover {
    background: #c9433f; /* Menggunakan warna merah yang lebih gelap. */
}

/* TAMPILAN HP */

/* Mengatur tampilan halaman ketika lebar layar maksimal 650 piksel. */
@media (max-width: 650px) {

    /* Menyusun judul halaman dan tombol tambah secara vertikal. */
    .customer-heading {
        align-items: flex-start; /* Menyelaraskan elemen ke sisi awal. */
        flex-direction: column; /* Menyusun elemen dari atas ke bawah. */
    }

    /* Mengatur bagian pencarian dan tombol tambah agar memenuhi ruang. */
    .customer-toolbar {
        align-items: stretch; /* Membuat elemen mengikuti lebar area yang tersedia. */
    }

    /* Menghilangkan batas lebar maksimal kolom pencarian. */
    .customer-search {
        max-width: none; /* Mengizinkan kolom pencarian menggunakan lebar penuh. */
    }

    /* Membuat tombol tambah pelanggan berada di tengah. */
    .customer-add-btn {
        justify-content: center; /* Menempatkan isi tombol di tengah. */
    }

    /* Mengubah form dan detail pelanggan menjadi satu kolom. */
    .customer-form-grid,
    .customer-detail-grid {
        grid-template-columns: 1fr; /* Menggunakan satu kolom pada layar kecil. */
    }

    /* Mengembalikan elemen full agar mengikuti satu kolom. */
    .customer-field.full {
        grid-column: auto; /* Menggunakan posisi kolom otomatis. */
    }

    /* Mengurangi ruang di dalam kotak modal pada layar kecil. */
    .customer-modal-card {
        padding: 20px; /* Mengatur padding modal menjadi 20 piksel. */
    }
}

/* Mengatur tampilan judul bagian toolbar. */
.customer-toolbar h3 {
    color: var(--white); /* Menggunakan warna putih. */
    font-size: 16px; /* Mengatur ukuran judul. */
    margin-bottom: 5px; /* Memberikan jarak di bawah judul. */
}

/* Mengatur tampilan deskripsi pada toolbar. */
.customer-toolbar .muted {
    color: #a7abc1; /* Menggunakan warna abu-abu kebiruan. */
    font-size: 12px; /* Mengatur ukuran teks deskripsi. */
}

/* Menutup bagian CSS khusus halaman pelanggan. */
</style>
<!-- Menutup bagian style. -->

</head>
<!-- Menutup bagian head. -->

<body>
<!-- Membuka bagian isi halaman yang akan ditampilkan di browser. -->

<div class="container">
<!-- Membuat pembungkus utama halaman untuk menampung sidebar dan konten. -->

    <!-- SIDEBAR -->
<!-- Menandai awal bagian sidebar atau menu navigasi samping. -->

<aside class="sidebar" id="sidebar">
<!-- Membuat sidebar dengan ID sidebar agar dapat dikendalikan melalui JavaScript. -->

    <div class="brand">
    <!-- Membuat bagian identitas atau logo sistem. -->

        <div class="brand-icon">
        <!-- Membuat pembungkus ikon logo. -->

            <i data-lucide="car-front"></i>
            <!-- Menampilkan ikon mobil dari pustaka Lucide. -->

        </div>
        <!-- Menutup pembungkus ikon logo. -->

        <div>
        <!-- Membungkus nama dan deskripsi sistem. -->

            <h2>ONE RENT</h2>
            <!-- Menampilkan nama sistem penyewaan mobil. -->

            <p>CAR RENTAL MANAGEMENT</p>
            <!-- Menampilkan keterangan jenis sistem. -->

        </div>
        <!-- Menutup pembungkus identitas sistem. -->

    </div>
    <!-- Menutup bagian brand. -->

    <div class="menu-title">MENU UTAMA</div>
    <!-- Menampilkan judul kelompok menu utama. -->

    <nav class="menu">
    <!-- Membuka navigasi yang berisi daftar menu utama. -->

        <a href="dashboard.php" class="menu-item">
        <!-- Membuat tautan menuju halaman dashboard. -->

            <i data-lucide="layout-dashboard"></i>
            <!-- Menampilkan ikon dashboard. -->

            Dashboard
            <!-- Menampilkan teks menu dashboard. -->

        </a>
        <!-- Menutup tautan dashboard. -->

        <a href="mobil.php" class="menu-item">
        <!-- Membuat tautan menuju halaman data mobil. -->

            <i data-lucide="car-front"></i>
            <!-- Menampilkan ikon mobil. -->

            Data Mobil
            <!-- Menampilkan teks menu data mobil. -->

        </a>
        <!-- Menutup tautan data mobil. -->

        <a href="pelanggan.php" class="menu-item active">
        <!-- Membuat tautan halaman pelanggan dan memberikan class active karena halaman sedang dibuka. -->

            <i data-lucide="users"></i>
            <!-- Menampilkan ikon pengguna atau pelanggan. -->

            Data Pelanggan
            <!-- Menampilkan teks menu data pelanggan. -->

        </a>
        <!-- Menutup tautan data pelanggan. -->

        <a href="reservasi.php" class="menu-item">
        <!-- Membuat tautan menuju halaman reservasi. -->

            <i data-lucide="calendar-check"></i>
            <!-- Menampilkan ikon kalender dengan tanda centang. -->

            Reservasi
            <!-- Menampilkan teks menu reservasi. -->

        </a>
        <!-- Menutup tautan reservasi. -->

        <a href="transaksi.php" class="menu-item">
        <!-- Membuat tautan menuju halaman transaksi sewa. -->

            <i data-lucide="clipboard-list"></i>
            <!-- Menampilkan ikon daftar transaksi. -->

            Transaksi Sewa
            <!-- Menampilkan teks menu transaksi sewa. -->

        </a>
        <!-- Menutup tautan transaksi sewa. -->

        <a href="pembayaran.php" class="menu-item">
        <!-- Membuat tautan menuju halaman pembayaran. -->

            <i data-lucide="wallet"></i>
            <!-- Menampilkan ikon dompet. -->

            Pembayaran
            <!-- Menampilkan teks menu pembayaran. -->

        </a>
        <!-- Menutup tautan pembayaran. -->

        <a href="pengembalian.php" class="menu-item">
        <!-- Membuat tautan menuju halaman pengembalian mobil. -->

            <i data-lucide="undo-2"></i>
            <!-- Menampilkan ikon pengembalian. -->

            Pengembalian
            <!-- Menampilkan teks menu pengembalian. -->

        </a>
        <!-- Menutup tautan pengembalian. -->

        <a href="denda.php" class="menu-item">
        <!-- Membuat tautan menuju halaman denda. -->

            <i data-lucide="receipt"></i>
            <!-- Menampilkan ikon bukti atau tagihan. -->

            Denda
            <!-- Menampilkan teks menu denda. -->

        </a>
        <!-- Menutup tautan denda. -->

    </nav>
    <!-- Menutup navigasi menu utama. -->

    <div class="menu-title">PENGATURAN</div>
    <!-- Menampilkan judul kelompok menu pengaturan. -->

    <nav class="menu">
    <!-- Membuka navigasi untuk menu pengaturan. -->

        <a href="profil.php" class="menu-item">
        <!-- Membuat tautan menuju halaman profil admin. -->

            <i data-lucide="settings"></i>
            <!-- Menampilkan ikon pengaturan. -->

            Profil Admin
            <!-- Menampilkan teks menu profil admin. -->

        </a>
        <!-- Menutup tautan profil admin. -->

    </nav>
    <!-- Menutup navigasi menu pengaturan. -->

    <div class="sidebar-bottom">
    <!-- Membuka bagian bawah sidebar yang berisi informasi admin dan tombol keluar. -->

        <div class="admin-mini">
        <!-- Membuat bagian informasi singkat akun admin. -->

            <div class="avatar"><?= e(strtoupper(substr($_SESSION["nama_admin"] ?? "A", 0, 1))) ?></div>
            <!-- Mengambil nama admin dari session, mengambil huruf pertamanya,
                 mengubahnya menjadi huruf kapital, mengamankannya, lalu menampilkannya sebagai avatar. -->

            <div>
            <!-- Membungkus nama dan jenis akun admin. -->

                <strong><?= e($_SESSION["nama_admin"] ?? "Administrator") ?></strong>
                <!-- Menampilkan nama admin dari session dengan teks pengganti Administrator jika kosong. -->

                <small>Admin</small>
                <!-- Menampilkan jenis akun sebagai Admin. -->

            </div>
            <!-- Menutup pembungkus informasi akun. -->

        </div>
        <!-- Menutup bagian informasi singkat admin. -->

        <a href="logout.php" class="logout">
        <!-- Membuat tautan untuk menjalankan proses logout. -->

            <i data-lucide="log-out"></i>
            <!-- Menampilkan ikon keluar. -->

            Keluar
            <!-- Menampilkan teks tombol keluar. -->

        </a>
        <!-- Menutup tautan logout. -->

    </div>
    <!-- Menutup bagian bawah sidebar. -->

</aside>
<!-- Menutup seluruh bagian sidebar. -->


    <!-- MAIN CONTENT -->
<!-- Menandai awal bagian konten utama halaman. -->

    <main class="main-content">
    <!-- Membuat area utama yang berisi header dan isi halaman pelanggan. -->

        <header class="topbar">
        <!-- Membuka bagian header atau bar atas halaman. -->

    <button class="menu-toggle" onclick="toggleSidebar()">
    <!-- Membuat tombol untuk membuka atau menutup sidebar melalui fungsi toggleSidebar(). -->

        <i data-lucide="menu"></i>
        <!-- Menampilkan ikon menu tiga garis. -->

    </button>
    <!-- Menutup tombol menu. -->

    <div class="page-heading">
    <!-- Membuat pembungkus judul dan deskripsi halaman. -->

        <h2>Data Pelanggan</h2>
        <!-- Menampilkan judul halaman yang sedang dibuka. -->

        <p>Kelola informasi pelanggan ONE RENT.</p>
        <!-- Menampilkan deskripsi fungsi halaman pelanggan. -->

    </div>
    <!-- Menutup pembungkus judul halaman. -->

</header>
<!-- Menutup bagian header. -->


        <section class="content">
        <!-- Membuka bagian isi utama halaman pelanggan. -->

            <!-- NOTIFIKASI BERHASIL -->
            <!-- Menandai bagian untuk menampilkan pesan ketika proses berhasil. -->

            <?php if ($pesan !== ""): ?>
            <!-- Memeriksa apakah variabel pesan berisi informasi keberhasilan. -->

                <div class="customer-alert success">
                <!-- Membuat kotak notifikasi dengan tampilan berhasil. -->

                    <span><?= e($pesan) ?></span>
                    <!-- Menampilkan pesan keberhasilan setelah diamankan menggunakan fungsi e(). -->

                    <button onclick="this.parentElement.remove()">
                    <!-- Membuat tombol untuk menghapus notifikasi dari tampilan. -->

                        <i data-lucide="x"></i>
                        <!-- Menampilkan ikon X sebagai tanda tutup. -->

                    </button>
                    <!-- Menutup tombol tutup notifikasi. -->

                </div>
                <!-- Menutup kotak notifikasi berhasil. -->

            <?php endif; ?>
            <!-- Mengakhiri kondisi pemeriksaan notifikasi berhasil. -->


            <!-- NOTIFIKASI ERROR -->
            <!-- Menandai bagian untuk menampilkan pesan kesalahan. -->

            <?php if ($error !== ""): ?>
            <!-- Memeriksa apakah variabel error berisi pesan kesalahan. -->

                <div class="customer-alert error">
                <!-- Membuat kotak notifikasi dengan tampilan kesalahan. -->

                    <span><?= e($error) ?></span>
                    <!-- Menampilkan pesan kesalahan setelah diamankan menggunakan fungsi e(). -->

                    <button onclick="this.parentElement.remove()">
                    <!-- Membuat tombol untuk menutup notifikasi kesalahan. -->

                        <i data-lucide="x"></i>
                        <!-- Menampilkan ikon X sebagai tombol tutup. -->

                    </button>
                    <!-- Menutup tombol tutup notifikasi. -->

                </div>
                <!-- Menutup kotak notifikasi kesalahan. -->

            <?php endif; ?>
            <!-- Mengakhiri kondisi pemeriksaan notifikasi kesalahan. -->


            <div class="customer-heading">
            <!-- Membuat bagian judul daftar pelanggan dan tombol tambah. -->

                <div>
                <!-- Membungkus judul dan deskripsi daftar pelanggan. -->

                    <h2>Daftar Pelanggan</h2>
                    <!-- Menampilkan judul bagian daftar pelanggan. -->

                    <p>Informasi pelanggan yang terdaftar dalam sistem.</p>
                    <!-- Menampilkan keterangan mengenai data pelanggan. -->

                </div>
                <!-- Menutup pembungkus judul dan deskripsi. -->

<button class="primary-btn" type="button" onclick="openAddModal()">
<!-- Membuat tombol untuk membuka modal tambah pelanggan melalui fungsi openAddModal(). -->

    <i data-lucide="plus"></i>
    <!-- Menampilkan ikon tambah. -->

    Tambah Pelanggan
    <!-- Menampilkan teks pada tombol tambah pelanggan. -->

</button>
<!-- Menutup tombol tambah pelanggan. -->

            </div>
            <!-- Menutup bagian judul daftar pelanggan. -->


            <!-- TOTAL PELANGGAN -->
            <!-- Menandai bagian ringkasan jumlah pelanggan. -->

            <div class="customer-summary">
            <!-- Membuat kotak ringkasan total pelanggan. -->

                <div class="customer-summary-icon">
                <!-- Membuat pembungkus ikon jumlah pelanggan. -->

                    <i data-lucide="users"></i>
                    <!-- Menampilkan ikon pengguna. -->

                </div>
                <!-- Menutup pembungkus ikon. -->

                <div>
                <!-- Membungkus label dan jumlah pelanggan. -->

                    <small>Total Pelanggan Terdaftar</small>
                    <!-- Menampilkan keterangan jumlah pelanggan. -->

                    <h3><?= $totalPelanggan ?></h3>
                    <!-- Menampilkan jumlah pelanggan yang diperoleh dari database. -->

                </div>
                <!-- Menutup pembungkus informasi jumlah pelanggan. -->

            </div>
            <!-- Menutup kotak ringkasan pelanggan. -->


            <!-- TABEL PELANGGAN -->
            <!-- Menandai bagian tabel yang menampilkan seluruh data pelanggan. -->

            <div class="panel">
            <!-- Membuat panel pembungkus tabel pelanggan. -->

<div class="customer-toolbar">
<!-- Membuat toolbar yang berisi informasi tabel dan kolom pencarian. -->

    <div>
    <!-- Membungkus judul dan deskripsi tabel. -->

        <h3>Data Pelanggan</h3>
        <!-- Menampilkan judul tabel pelanggan. -->

        <p class="muted">Daftar seluruh pelanggan yang terdaftar.</p>
        <!-- Menampilkan keterangan isi tabel. -->

    </div>
    <!-- Menutup pembungkus judul dan deskripsi tabel. -->

    <div class="customer-search">
    <!-- Membuat area pencarian data pelanggan. -->

        <i data-lucide="search"></i>
        <!-- Menampilkan ikon pencarian. -->

        <input
            type="text"
            id="searchPelanggan"
            placeholder="Cari nama, ID, atau nomor HP..."
        >
        <!-- Membuat kolom pencarian yang akan digunakan JavaScript
             untuk mencari pelanggan berdasarkan nama, ID, atau nomor HP. -->

    </div>
    <!-- Menutup area pencarian. -->

</div>
<!-- Menutup toolbar tabel. -->

                <div class="customer-table-wrap">
                <!-- Membuat pembungkus tabel agar dapat digulir jika lebar tabel melebihi layar. -->

                    <table class="customer-table" id="tablePelanggan">
                    <!-- Membuat tabel pelanggan dengan ID yang dapat digunakan oleh JavaScript. -->

                        <thead>
                        <!-- Membuka bagian kepala tabel. -->

                            <tr>
                            <!-- Membuat satu baris judul kolom. -->

                                <th>Id Pelanggan</th>
                                <!-- Membuat judul kolom ID pelanggan. -->

                                <th>Nama Pelanggan</th>
                                <!-- Membuat judul kolom nama pelanggan. -->

                                <th>No. HP</th>
                                <!-- Membuat judul kolom nomor HP. -->

                                <th>No. KTP</th>
                                <!-- Membuat judul kolom nomor KTP. -->

                                <th>Aksi</th>
                                <!-- Membuat judul kolom tombol tindakan. -->

                            </tr>
                            <!-- Menutup baris judul tabel. -->

                        </thead>
                        <!-- Menutup bagian kepala tabel. -->


                        <tbody>
                        <!-- Membuka bagian isi tabel yang berisi data pelanggan dari database. -->

                        <?php if ($totalPelanggan > 0): ?>
                        <!-- Memeriksa apakah jumlah pelanggan lebih dari nol. -->

                            <?php while ($row = mysqli_fetch_assoc($queryPelanggan)): ?>
                            <!-- Mengambil setiap baris data pelanggan dari hasil query
                                 dan menyimpannya sementara dalam variabel row. -->

                                <tr>
                                <!-- Membuat baris tabel untuk satu pelanggan. -->

                                    <td class="customer-id">
                                    <!-- Membuka sel untuk menampilkan ID pelanggan. -->

                                        <?= e($row["id_penyewa"]) ?>
                                        <!-- Menampilkan ID pelanggan dari database dengan pengamanan HTML. -->

                                    </td>
                                    <!-- Menutup sel ID pelanggan. -->

                                    <td>
                                    <!-- Membuka sel nama pelanggan. -->

                                        <?= e($row["nama_penyewa"]) ?>
                                        <!-- Menampilkan nama pelanggan dari database. -->

                                    </td>
                                    <!-- Menutup sel nama pelanggan. -->

                                    <td>
                                    <!-- Membuka sel nomor HP. -->

                                        <?= e(tampilkanHP($row["no_hp"])) ?>
                                        <!-- Mengubah format nomor HP agar lebih mudah dibaca,
                                             kemudian mengamankan hasilnya sebelum ditampilkan. -->

                                    </td>
                                    <!-- Menutup sel nomor HP. -->

                                    <td>
                                    <!-- Membuka sel nomor KTP. -->

                                        <?= e($row["no_KTP"]) ?>
                                        <!-- Menampilkan nomor KTP pelanggan. -->

                                    </td>
                                    <!-- Menutup sel nomor KTP. -->

                                    <td>
                                    <!-- Membuka sel yang berisi tombol tindakan pelanggan. -->

                                        <div class="customer-actions">
                                        <!-- Membuat pembungkus tombol Detail, Edit, dan Hapus. -->

                                            <!-- DETAIL -->
                                            <!-- Menandai tombol untuk melihat informasi lengkap pelanggan. -->

                                            <button
                                                type="button"
                                                class="customer-action customer-detail-btn"
                                                title="Detail"
                                                onclick="showDetail(this)"
                                                data-id="<?= e($row["id_penyewa"]) ?>"
                                                data-nama="<?= e($row["nama_penyewa"]) ?>"
                                                data-hp="<?= e(tampilkanHP($row["no_hp"])) ?>"                                                data-ktp="<?= e($row["no_KTP"]) ?>"
                                                data-sim="<?= e($row["no_simA"]) ?>"
                                                data-tanggal="<?= e($row["tanggal_lahir"]) ?>"
                                                data-alamat="<?= e($row["alamat"]) ?>"
                                            >
                                            <!-- Membuat tombol detail.
                                                 Fungsi showDetail(this) akan menerima tombol yang diklik.
                                                 Atribut data-* menyimpan informasi pelanggan yang akan ditampilkan pada modal. -->

                                                <i data-lucide="eye"></i>
                                                <!-- Menampilkan ikon mata sebagai tanda melihat detail. -->

                                            </button>
                                            <!-- Menutup tombol detail. -->


                                            <!-- EDIT -->
                                            <!-- Menandai tombol untuk mengubah data pelanggan. -->

                                            <button
                                                type="button"
                                                class="customer-action customer-edit-btn"
                                                title="Edit"
                                                onclick="showEdit(this)"
                                                data-id="<?= e($row["id_penyewa"]) ?>"
                                                data-nama="<?= e($row["nama_penyewa"]) ?>"
                                                data-hp="<?= e($row["no_hp"]) ?>"
                                                data-ktp="<?= e($row["no_KTP"]) ?>"
                                                data-sim="<?= e($row["no_simA"]) ?>"
                                                data-tanggal="<?= e($row["tanggal_lahir"]) ?>"
                                                data-alamat="<?= e($row["alamat"]) ?>"
                                            >
                                            <!-- Membuat tombol edit.
                                                 Fungsi showEdit(this) menerima tombol yang diklik.
                                                 Seluruh atribut data-* digunakan untuk mengisi data lama ke dalam form edit. -->

                                                <i data-lucide="pencil"></i>
                                                <!-- Menampilkan ikon pensil sebagai tanda edit. -->

                                            </button>
                                            <!-- Menutup tombol edit. -->


                                            <!-- HAPUS -->
                                            <!-- Menandai tombol untuk menghapus data pelanggan. -->

                                            <button
                                                type="button"
                                                class="customer-action customer-delete-btn"
                                                title="Hapus"
                                                onclick="showDelete(this)"
                                                data-id="<?= e($row["id_penyewa"]) ?>"
                                                data-nama="<?= e($row["nama_penyewa"]) ?>"
                                            >
                                            <!-- Membuat tombol hapus.
                                                 Fungsi showDelete(this) akan menerima tombol yang diklik.
                                                 ID dan nama pelanggan disimpan dalam atribut data untuk ditampilkan pada modal konfirmasi. -->

                                                <i data-lucide="trash-2"></i>
                                                <!-- Menampilkan ikon tempat sampah sebagai tanda hapus. -->

                                            </button>
                                            <!-- Menutup tombol hapus. -->

                                        </div>
                                        <!-- Menutup pembungkus tombol tindakan. -->

                                    </td>
                                    <!-- Menutup sel tindakan. -->

                                </tr>
                                <!-- Menutup baris data pelanggan. -->

                            <?php endwhile; ?>
                            <!-- Mengakhiri perulangan setelah seluruh data pelanggan ditampilkan. -->

                        <?php else: ?>
                        <!-- Menjalankan bagian berikutnya jika tidak terdapat data pelanggan. -->

                            <tr>
                            <!-- Membuat baris khusus untuk informasi data kosong. -->

                                <td colspan="5" class="customer-empty">
                                <!-- Membuat sel yang melebar sepanjang lima kolom tabel. -->

                                    Belum ada data pelanggan.
                                    <!-- Menampilkan pesan ketika tabel pelanggan masih kosong. -->

                                </td>
                                <!-- Menutup sel informasi data kosong. -->

                            </tr>
                            <!-- Menutup baris informasi data kosong. -->

                        <?php endif; ?>
                        <!-- Mengakhiri pemeriksaan apakah data pelanggan tersedia. -->

                        </tbody>
                        <!-- Menutup bagian isi tabel. -->

                    </table>
                    <!-- Menutup tabel pelanggan. -->


                    <p id="noSearchResult" class="customer-empty" style="display:none;">
                    <!-- Membuat tempat pesan ketika pencarian tidak menemukan data.
                         Secara default disembunyikan menggunakan display:none. -->

                        Pelanggan tidak ditemukan.
                        <!-- Menampilkan pesan jika hasil pencarian kosong. -->

                    </p>
                    <!-- Menutup pesan hasil pencarian kosong. -->

                </div>
                <!-- Menutup pembungkus tabel. -->

            </div>
            <!-- Menutup panel tabel pelanggan. -->

        </section>
        <!-- Menutup bagian isi utama halaman pelanggan. -->

    </main>
    <!-- Menutup area konten utama. -->

</div>
<!-- Menutup pembungkus utama halaman. -->
 <!-- ===================================== -->
<!-- MODAL TAMBAH DAN EDIT -->
<!-- ===================================== -->
<!-- Menandai awal modal yang digunakan untuk menambah dan mengedit pelanggan. -->

<div class="customer-modal" id="customerFormModal">
<!-- Membuat lapisan modal dengan ID customerFormModal.
     Modal ini awalnya disembunyikan dan akan ditampilkan melalui JavaScript. -->

    <div class="customer-modal-card">
    <!-- Membuat kotak utama yang menampung isi form. -->

        <div class="customer-modal-header">
        <!-- Membuat bagian atas modal yang berisi judul dan tombol tutup. -->

            <h3 id="customerFormTitle">Tambah Pelanggan</h3>
            <!-- Menampilkan judul modal.
                 Teksnya dapat diubah JavaScript menjadi Edit Pelanggan ketika mode edit dibuka. -->

            <button type="button" class="customer-close" onclick="closeCustomerForm()">
            <!-- Membuat tombol X untuk menutup modal melalui fungsi closeCustomerForm(). -->

                <i data-lucide="x"></i>
                <!-- Menampilkan ikon X dari Lucide. -->

            </button>
            <!-- Menutup tombol tutup modal. -->

        </div>
        <!-- Menutup bagian header modal. -->


        <form method="POST" action="pelanggan.php" id="customerForm">
        <!-- Membuat form yang mengirim data menggunakan metode POST ke halaman pelanggan.php.
             ID customerForm digunakan JavaScript untuk mengatur form tambah dan edit. -->

            <input type="hidden" name="id_penyewa" id="formId">
            <!-- Membuat input tersembunyi untuk menyimpan ID pelanggan saat proses edit. -->

            <div class="customer-form-grid">
            <!-- Membuat pembungkus form dengan tata letak grid. -->

                <div class="customer-field full">
                <!-- Membuat bagian input nama yang menggunakan seluruh lebar grid. -->

                    <label>Nama Lengkap</label>
                    <!-- Memberikan label untuk input nama pelanggan. -->

                    <input
                        type="text"
                        name="nama_penyewa"
                        id="formNama"
                        maxlength="60"
                        placeholder="Masukkan nama lengkap"
                        required
                    >
                    <!-- Membuat input nama pelanggan.
                         Maksimal 60 karakter, wajib diisi, dan memiliki petunjuk pengisian. -->

                </div>
                <!-- Menutup bagian input nama. -->


                <div class="customer-field">
                <!-- Membuat bagian input nomor HP. -->

                    <label>Nomor HP</label>
                    <!-- Memberikan label nomor HP. -->

                    <input
                        type="tel"
                        name="no_hp"
                        id="formHP"
                        minlength="10"
                        maxlength="15"
                        pattern="[0-9]{10,15}"
                        inputmode="numeric"
                        placeholder="Contoh: 081234567890"
                        title="Nomor HP harus terdiri dari 10 sampai 15 digit angka"
                        required
                    >
                    <!-- Membuat input nomor HP.
                         Tipe tel digunakan untuk nomor telepon.
                         Nomor harus terdiri dari 10 sampai 15 digit angka.
                         inputmode numeric membantu menampilkan keyboard angka pada perangkat yang mendukung. -->

                </div>
                <!-- Menutup bagian input nomor HP. -->


                <div class="customer-field">
                <!-- Membuat bagian input nomor KTP. -->

                    <label>Nomor KTP</label>
                    <!-- Memberikan label nomor KTP. -->

                    <input
                        type="text"
                        name="no_KTP"
                        id="formKTP"
                        minlength="16"
                        maxlength="16"
                        pattern="[0-9]{16}"
                        inputmode="numeric"
                        placeholder="16 digit nomor KTP"
                        title="Nomor KTP harus terdiri dari 16 digit angka"
                        required
                    >
                    <!-- Membuat input nomor KTP.
                         Nomor harus tepat 16 digit angka dan wajib diisi. -->

                </div>
                <!-- Menutup bagian input nomor KTP. -->


                <div class="customer-field">
                <!-- Membuat bagian input nomor SIM A. -->

                    <label>Nomor SIM A</label>
                    <!-- Memberikan label nomor SIM A. -->

                    <input
                        type="text"
                        name="no_simA"
                        id="formSIM"
                        minlength="16"
                        maxlength="16"
                        pattern="[0-9]{16}"
                        inputmode="numeric"
                        placeholder="16 digit nomor SIM A"
                        title="Nomor SIM A harus terdiri dari 16 digit angka"
                        required
                    >
                    <!-- Membuat input nomor SIM A.
                         Nomor harus tepat 16 digit angka dan wajib diisi. -->

                </div>
                <!-- Menutup bagian input SIM A. -->


                <div class="customer-field">
                <!-- Membuat bagian input tanggal lahir. -->

                    <label>Tanggal Lahir</label>
                    <!-- Memberikan label tanggal lahir. -->

                    <input
                        type="date"
                        name="tanggal_lahir"
                        id="formTanggal"
                        max="<?= date('Y-m-d') ?>"
                        required
                    >
                    <!-- Membuat input tanggal lahir menggunakan pemilih tanggal.
                         Nilai max membatasi tanggal yang dapat dipilih sampai tanggal hari ini. -->

                </div>
                <!-- Menutup bagian input tanggal lahir. -->


                <div class="customer-field full">
                <!-- Membuat bagian input alamat yang menggunakan seluruh lebar grid. -->

                    <label>Alamat</label>
                    <!-- Memberikan label alamat pelanggan. -->

                    <textarea
                        name="alamat"
                        id="formAlamat"
                        maxlength="500"
                        placeholder="Masukkan alamat lengkap"
                        required
                    ></textarea>
                    <!-- Membuat area teks untuk memasukkan alamat.
                         Maksimal 500 karakter dan wajib diisi. -->

                    <small
                        id="alamatError"
                        style="color: #ff9999; font-size: 11px; display: none;"
                    >
                    <!-- Membuat elemen pesan kesalahan alamat.
                         Pesan ini awalnya disembunyikan dan dapat ditampilkan melalui JavaScript. -->

                        Alamat harus diisi dengan alamat yang valid.
                        <!-- Menampilkan keterangan jika alamat tidak memenuhi ketentuan. -->

                    </small>
                    <!-- Menutup elemen pesan kesalahan alamat. -->

                </div>
                <!-- Menutup bagian input alamat. -->

            </div>
            <!-- Menutup pembungkus seluruh input form. -->


            <!-- TOMBOL FORM -->
            <!-- Menandai bagian tombol tindakan form. -->

            <div class="customer-form-actions">
            <!-- Membuat pembungkus tombol Batal dan Simpan. -->

                <button
                    type="button"
                    class="customer-cancel"
                    onclick="closeCustomerForm()"
                >
                    Batal
                </button>
                <!-- Membuat tombol Batal yang menutup modal tanpa mengirim data. -->

                <button
                    type="submit"
                    name="tambah_pelanggan"
                    id="customerSubmit"
                    class="customer-save"
                >
                    Simpan
                </button>
                <!-- Membuat tombol untuk mengirim form ke PHP.
                     Nama tombol tambah_pelanggan digunakan PHP untuk mengenali proses penambahan.
                     JavaScript dapat mengubah atribut name ini ketika form digunakan untuk edit. -->

            </div>
            <!-- Menutup pembungkus tombol form. -->

        </form>
        <!-- Menutup form tambah dan edit pelanggan. -->

    </div>
    <!-- Menutup kotak modal form. -->

</div>
<!-- Menutup modal tambah dan edit pelanggan. -->

<!-- ===================================== -->
<!-- MODAL DETAIL -->
<!-- ===================================== -->
<!-- Menandai awal modal untuk menampilkan informasi lengkap pelanggan. -->

<div class="customer-modal" id="customerDetailModal">
<!-- Membuat lapisan modal detail dengan ID customerDetailModal. -->

    <div class="customer-modal-card">
    <!-- Membuat kotak utama yang menampung informasi detail pelanggan. -->

        <div class="customer-modal-header">
        <!-- Membuat bagian judul dan tombol tutup modal. -->

            <h3>Detail Pelanggan</h3>
            <!-- Menampilkan judul modal detail pelanggan. -->

            <button type="button" class="customer-close" onclick="closeDetailModal()">
            <!-- Membuat tombol X untuk menutup modal melalui fungsi closeDetailModal(). -->

                <i data-lucide="x"></i>
                <!-- Menampilkan ikon X. -->

            </button>
            <!-- Menutup tombol tutup. -->

        </div>
        <!-- Menutup bagian header modal. -->


        <div class="customer-detail-grid">
        <!-- Membuat susunan grid untuk menampilkan informasi pelanggan. -->

            <div class="customer-detail-item">
            <!-- Membuat kotak informasi ID pelanggan. -->

                <small>ID Pelanggan</small>
                <!-- Menampilkan label ID pelanggan. -->

                <p id="detailId"></p>
                <!-- Menyediakan tempat untuk menampilkan ID pelanggan melalui JavaScript. -->

            </div>
            <!-- Menutup kotak ID pelanggan. -->

            <div class="customer-detail-item">
            <!-- Membuat kotak informasi nama pelanggan. -->

                <small>Nama Lengkap</small>
                <!-- Menampilkan label nama lengkap. -->

                <p id="detailNama"></p>
                <!-- Menyediakan tempat untuk menampilkan nama pelanggan melalui JavaScript. -->

            </div>
            <!-- Menutup kotak nama pelanggan. -->

            <div class="customer-detail-item">
            <!-- Membuat kotak informasi nomor HP. -->

                <small>Nomor HP</small>
                <!-- Menampilkan label nomor HP. -->

                <p id="detailHP"></p>
                <!-- Menyediakan tempat untuk menampilkan nomor HP melalui JavaScript. -->

            </div>
            <!-- Menutup kotak nomor HP. -->

            <div class="customer-detail-item">
            <!-- Membuat kotak informasi nomor KTP. -->

                <small>Nomor KTP</small>
                <!-- Menampilkan label nomor KTP. -->

                <p id="detailKTP"></p>
                <!-- Menyediakan tempat untuk menampilkan nomor KTP melalui JavaScript. -->

            </div>
            <!-- Menutup kotak nomor KTP. -->

            <div class="customer-detail-item">
            <!-- Membuat kotak informasi nomor SIM A. -->

                <small>Nomor SIM A</small>
                <!-- Menampilkan label nomor SIM A. -->

                <p id="detailSIM"></p>
                <!-- Menyediakan tempat untuk menampilkan nomor SIM A melalui JavaScript. -->

            </div>
            <!-- Menutup kotak nomor SIM A. -->

            <div class="customer-detail-item">
            <!-- Membuat kotak informasi tanggal lahir. -->

                <small>Tanggal Lahir</small>
                <!-- Menampilkan label tanggal lahir. -->

                <p id="detailTanggal"></p>
                <!-- Menyediakan tempat untuk menampilkan tanggal lahir melalui JavaScript. -->

            </div>
            <!-- Menutup kotak tanggal lahir. -->

            <div class="customer-detail-item" style="grid-column:1/-1;">
            <!-- Membuat kotak alamat yang memenuhi seluruh kolom grid. -->

                <small>Alamat</small>
                <!-- Menampilkan label alamat. -->

                <p id="detailAlamat"></p>
                <!-- Menyediakan tempat untuk menampilkan alamat melalui JavaScript. -->

            </div>
            <!-- Menutup kotak alamat. -->

        </div>
        <!-- Menutup susunan informasi detail pelanggan. -->


        <div class="customer-form-actions">
        <!-- Membuat bagian tombol untuk menutup modal detail. -->

            <button type="button" class="customer-cancel" onclick="closeDetailModal()">
                Tutup
            </button>
            <!-- Membuat tombol Tutup yang menjalankan fungsi closeDetailModal(). -->

        </div>
        <!-- Menutup bagian tombol modal detail. -->

    </div>
    <!-- Menutup kotak modal detail. -->

</div>
<!-- Menutup modal detail pelanggan. -->

<!-- ===================================== -->
<!-- MODAL KONFIRMASI HAPUS -->
<!-- ===================================== -->
<!-- Menandai awal modal yang digunakan untuk meminta konfirmasi sebelum menghapus pelanggan. -->

<div class="customer-modal" id="customerDeleteModal">
<!-- Membuat lapisan modal konfirmasi hapus dengan ID customerDeleteModal. -->

    <div class="customer-modal-card customer-delete-card">
    <!-- Membuat kotak modal dengan tambahan class customer-delete-card
         untuk memberikan tampilan khusus konfirmasi penghapusan. -->

        <div class="customer-delete-icon">
        <!-- Membuat pembungkus ikon peringatan penghapusan. -->

            <i data-lucide="trash-2"></i>
            <!-- Menampilkan ikon tempat sampah dari Lucide. -->

        </div>
        <!-- Menutup pembungkus ikon hapus. -->

        <h3>Hapus Data Pelanggan?</h3>
        <!-- Menampilkan judul konfirmasi penghapusan. -->

        <p>
        <!-- Membuka paragraf yang berisi pertanyaan konfirmasi. -->

            Apakah kamu yakin ingin menghapus data pelanggan
            <!-- Menampilkan pertanyaan kepada admin sebelum menghapus data. -->

            <span class="customer-delete-name" id="deleteNama"></span>?
            <!-- Menampilkan nama pelanggan yang dipilih melalui JavaScript. -->

        </p>
        <!-- Menutup paragraf konfirmasi. -->

        <div class="customer-delete-warning">
        <!-- Membuat kotak peringatan mengenai akibat penghapusan data. -->

            Data pelanggan yang berhasil dihapus tidak dapat dikembalikan.
            Jika masih digunakan pada reservasi atau transaksi, data tidak dapat dihapus.
            <!-- Menampilkan informasi bahwa data yang dihapus tidak dapat dikembalikan
                 dan data yang masih memiliki hubungan dengan reservasi atau transaksi tidak dapat dihapus. -->

        </div>
        <!-- Menutup kotak peringatan. -->

        <form method="POST" action="pelanggan.php">
        <!-- Membuat form untuk mengirim permintaan penghapusan menggunakan metode POST. -->

            <input
                type="hidden"
                name="id_penyewa"
                id="hapusId"
            >
            <!-- Membuat input tersembunyi untuk menyimpan ID pelanggan yang akan dihapus.
                 Nilainya diisi melalui JavaScript. -->

            <div class="customer-delete-actions">
            <!-- Membuat pembungkus tombol Batal dan Ya, Hapus. -->

                <button
                    type="button"
                    class="customer-cancel"
                    onclick="closeDeleteModal()"
                >
                    Batal
                </button>
                <!-- Membuat tombol Batal untuk menutup modal tanpa menghapus data. -->

                <button
                    type="submit"
                    name="hapus_pelanggan"
                    class="customer-delete-confirm"
                >
                    Ya, Hapus
                </button>
                <!-- Membuat tombol konfirmasi yang mengirim form ke PHP.
                     Atribut name hapus_pelanggan digunakan untuk mengenali proses penghapusan. -->

            </div>
            <!-- Menutup pembungkus tombol konfirmasi hapus. -->

        </form>
        <!-- Menutup form penghapusan pelanggan. -->

    </div>
    <!-- Menutup kotak modal konfirmasi hapus. -->

</div>
<!-- Menutup modal konfirmasi hapus. -->


<script src="script.js"></script>
<!-- Memanggil file JavaScript utama yang menangani interaksi halaman,
     seperti membuka dan menutup sidebar, modal, pencarian, serta pengisian data modal. -->

</body>
<!-- Menutup bagian isi halaman HTML. -->

</html>
<!-- Menutup seluruh dokumen HTML. -->


