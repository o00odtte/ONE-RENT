<?php
// ======================================================
// DASHBOARD ONE RENT
// Halaman dashboard berfungsi menampilkan ringkasan data,
// pendapatan, grafik penyewaan, dan reservasi terbaru.
// ======================================================

// Memanggil file helper yang berisi fungsi umum seperti koneksi database,
// autentikasi admin, serta fungsi untuk membuat kerangka halaman.
require_once 'module_helper.php';


// ------------------------------------------------------
// FUNGSI MENGHITUNG TOTAL DATA
// ------------------------------------------------------

// Membuat fungsi untuk menghitung jumlah seluruh data pada tabel tertentu.
// Parameter $conn digunakan untuk koneksi database.
// Parameter $table digunakan untuk menentukan nama tabel yang akan dihitung.
function totalDataDashboard($conn, $table)
{
    // Menentukan daftar tabel yang diperbolehkan untuk dihitung.
    // Pembatasan ini mencegah penggunaan nama tabel yang tidak diizinkan.
    $allowed = ['mobil', 'penyewa'];

    // Memeriksa apakah nama tabel yang diberikan terdapat dalam daftar yang diizinkan.
    if (!in_array($table, $allowed, true)) {
        // Mengembalikan nilai 0 apabila nama tabel tidak valid.
        return 0;
    }

    // Menjalankan query SQL untuk menghitung seluruh baris pada tabel yang dipilih.
    $result = mysqli_query(
        $conn, // Menggunakan koneksi database.
        "SELECT COUNT(*) AS total FROM `$table`" // Menghitung jumlah baris dan memberi nama hasilnya total.
    );

    // Memeriksa apakah query berhasil dijalankan.
    if (!$result) {
        // Mengembalikan 0 jika query gagal.
        return 0;
    }

    // Mengambil hasil query dalam bentuk array asosiatif.
    $data = mysqli_fetch_assoc($result);

    // Mengembalikan jumlah data dalam bentuk integer.
    // Jika nilai total tidak tersedia, maka hasilnya menggunakan angka 0.
    return (int)($data['total'] ?? 0);
}


// ------------------------------------------------------
// FUNGSI FORMAT RUPIAH
// ------------------------------------------------------

// Membuat fungsi untuk mengubah angka menjadi format mata uang Rupiah.
// Parameter $angka berisi nilai yang akan diformat.
function rupiahDashboard($angka)
{
    // Menggabungkan tulisan Rp dengan angka yang sudah diformat.
    return 'Rp ' . number_format(
        (float)$angka, // Mengubah nilai menjadi tipe data float.
        0, // Menentukan jumlah angka di belakang koma, yaitu 0 digit.
        ',', // Menentukan tanda koma sebagai pemisah desimal.
        '.' // Menentukan tanda titik sebagai pemisah ribuan.
    );
}


// ------------------------------------------------------
// FUNGSI MENGAMBIL PERIODE BULAN
// ------------------------------------------------------

// Membuat fungsi untuk mengambil bulan dan tahun yang dipilih pada Dashboard.
// Parameter bulanKey dan tahunKey merupakan nama parameter yang dibaca dari URL.
// Parameter bulanSekarang dan tahunSekarang digunakan sebagai nilai bawaan.
function ambilPeriodeDashboard($bulanKey, $tahunKey, $bulanSekarang, $tahunSekarang)
{
    // Memeriksa apakah parameter bulan tersedia di URL dan memiliki nilai tunggal.
    $bulan = isset($_GET[$bulanKey]) && is_scalar($_GET[$bulanKey])
        ? (int)$_GET[$bulanKey] // Mengambil bulan dari URL dan mengubahnya menjadi integer.
        : $bulanSekarang; // Menggunakan bulan sekarang jika parameter tidak tersedia atau tidak valid.

    // Memeriksa apakah parameter tahun tersedia di URL dan memiliki nilai tunggal.
    $tahun = isset($_GET[$tahunKey]) && is_scalar($_GET[$tahunKey])
        ? (int)$_GET[$tahunKey] // Mengambil tahun dari URL dan mengubahnya menjadi integer.
        : $tahunSekarang; // Menggunakan tahun sekarang jika parameter tidak tersedia atau tidak valid.

    // Memeriksa apakah bulan dan tahun yang dipilih berada dalam rentang yang diperbolehkan.
    if (
        $bulan < 1 || // Memeriksa apakah bulan kurang dari 1.
        $bulan > 12 || // Memeriksa apakah bulan lebih dari 12.
        $tahun < 2000 || // Memeriksa apakah tahun kurang dari 2000.
        $tahun > 2100 || // Memeriksa apakah tahun lebih dari 2100.
        !checkdate($bulan, 1, $tahun) // Memeriksa apakah kombinasi bulan dan tahun merupakan tanggal yang valid.
    ) {
        // Mengembalikan bulan ke bulan sekarang jika periode yang dipilih tidak valid.
        $bulan = $bulanSekarang;

        // Mengembalikan tahun ke tahun sekarang jika periode yang dipilih tidak valid.
        $tahun = $tahunSekarang;
    }

    // Membuat objek tanggal berdasarkan bulan dan tahun yang sudah diperiksa.
    return new DateTimeImmutable(
        sprintf('%04d-%02d-01', $tahun, $bulan) // Menyusun tanggal dengan format tahun-bulan-tanggal menggunakan tanggal 1.
    );
}


// ------------------------------------------------------
// FUNGSI MEMBUAT LINK NAVIGASI BULAN
// ------------------------------------------------------

// Membuat fungsi untuk menghasilkan link navigasi pergantian bulan pada Dashboard.
// Fungsi ini mempertahankan pilihan periode pada bagian lainnya.
function linkBulanDashboard(
    $jenis, // Menentukan jenis data yang periodenya ingin diubah.
    $tanggal, // Menyimpan tanggal atau periode bulan yang dipilih.
    $periodeReservasi, // Menyimpan periode bulan dan tahun reservasi.
    $periodeSewa, // Menyimpan periode bulan dan tahun transaksi sewa.
    $periodeDenda // Menyimpan periode bulan dan tahun denda.
) {
    // Membuat array untuk menyimpan seluruh parameter periode pada URL.
    $params = [
        // Menyimpan bulan dan tahun periode reservasi.
        'bulan_reservasi' => $periodeReservasi->format('m'),
        'tahun_reservasi' => $periodeReservasi->format('Y'),

        // Menyimpan bulan dan tahun periode transaksi sewa.
        'bulan_sewa' => $periodeSewa->format('m'),
        'tahun_sewa' => $periodeSewa->format('Y'),

        // Menyimpan bulan dan tahun periode penerimaan denda.
        'bulan_denda' => $periodeDenda->format('m'),
        'tahun_denda' => $periodeDenda->format('Y')
    ];

    // Memeriksa apakah periode yang akan diubah merupakan periode reservasi.
    if ($jenis === 'reservasi') {
        // Mengubah parameter bulan reservasi sesuai tanggal yang dipilih.
        $params['bulan_reservasi'] = $tanggal->format('m');

        // Mengubah parameter tahun reservasi sesuai tanggal yang dipilih.
        $params['tahun_reservasi'] = $tanggal->format('Y');
    }

    // Memeriksa apakah periode yang akan diubah merupakan periode sewa.
    if ($jenis === 'sewa') {
        // Mengubah parameter bulan sewa sesuai tanggal yang dipilih.
        $params['bulan_sewa'] = $tanggal->format('m');

        // Mengubah parameter tahun sewa sesuai tanggal yang dipilih.
        $params['tahun_sewa'] = $tanggal->format('Y');
    }

    // Memeriksa apakah periode yang akan diubah merupakan periode denda.
    if ($jenis === 'denda') {
        // Mengubah parameter bulan denda sesuai tanggal yang dipilih.
        $params['bulan_denda'] = $tanggal->format('m');

        // Mengubah parameter tahun denda sesuai tanggal yang dipilih.
        $params['tahun_denda'] = $tanggal->format('Y');
    }

    // Mengubah array parameter menjadi format URL dan menambahkan tanda tanya di awal.
    return '?' . http_build_query($params);
}


// ------------------------------------------------------
// FUNGSI MENGHITUNG RESERVASI BULANAN
// ------------------------------------------------------

// Membuat fungsi untuk menghitung jumlah reservasi berdasarkan bulan dan tahun tertentu.
// Parameter $conn digunakan untuk koneksi database.
// Parameter $bulan dan $tahun digunakan sebagai filter periode reservasi.
function totalReservasiBulanan($conn, $bulan, $tahun)
{
    // Menyiapkan query untuk menghitung jumlah reservasi pada bulan dan tahun tertentu.
    $sql = "
        SELECT COUNT(*) AS total
        FROM reservasi
        WHERE MONTH(tanggal_reservasi) = ?
        AND YEAR(tanggal_reservasi) = ?
    ";

    // Menyiapkan query agar nilai parameter dapat dimasukkan dengan aman.
    $stmt = mysqli_prepare($conn, $sql);

    // Memeriksa apakah query berhasil disiapkan.
    if (!$stmt) {
        // Mengembalikan 0 jika proses persiapan query gagal.
        return 0;
    }

    // Mengikat nilai bulan dan tahun ke tanda tanya pada query.
    // Tipe 'ii' menunjukkan bahwa kedua parameter bertipe integer.
    mysqli_stmt_bind_param($stmt, 'ii', $bulan, $tahun);

    // Menjalankan query yang sudah disiapkan.
    mysqli_stmt_execute($stmt);

    // Mengambil hasil dari query yang sudah dijalankan.
    $result = mysqli_stmt_get_result($stmt);

    // Menyiapkan nilai awal total reservasi.
    $total = 0;

    // Memeriksa apakah hasil query tersedia.
    if ($result) {
        // Mengambil data hasil query dalam bentuk array asosiatif.
        $data = mysqli_fetch_assoc($result);

        // Mengambil nilai total dan mengubahnya menjadi integer.
        $total = (int)($data['total'] ?? 0);
    }

    // Menutup statement setelah query selesai digunakan.
    mysqli_stmt_close($stmt);

    // Mengembalikan jumlah reservasi yang ditemukan.
    return $total;
}


// ------------------------------------------------------
// FUNGSI MENGHITUNG PEMBAYARAN BULANAN
// ------------------------------------------------------

// Membuat fungsi untuk menghitung total pembayaran lunas berdasarkan jenis,
// bulan, dan tahun yang dipilih.
function totalPembayaranBulanan($conn, $jenis, $bulan, $tahun)
{
    // Menentukan jenis pembayaran yang diperbolehkan untuk dihitung.
    $allowed = ['PELUNASAN', 'DENDA'];

    // Memeriksa apakah jenis pembayaran termasuk dalam daftar yang diperbolehkan.
    if (!in_array($jenis, $allowed, true)) {
        // Mengembalikan 0 jika jenis pembayaran tidak valid.
        return 0;
    }

    // Menyiapkan query untuk menjumlahkan pembayaran yang sudah lunas.
    $sql = "
        SELECT COALESCE(SUM(jumlah_pembayaran), 0) AS total
        FROM pembayaran
        WHERE jenis_pembayaran = ?
        AND status_pembayaran = 'LUNAS'
        AND MONTH(tanggal_pembayaran) = ?
        AND YEAR(tanggal_pembayaran) = ?
    ";

    // Menyiapkan query agar parameter dapat dimasukkan dengan aman.
    $stmt = mysqli_prepare($conn, $sql);

    // Memeriksa apakah query berhasil disiapkan.
    if (!$stmt) {
        // Mengembalikan 0 jika persiapan query gagal.
        return 0;
    }

    // Mengikat nilai jenis pembayaran, bulan, dan tahun ke query.
    mysqli_stmt_bind_param(
        $stmt,
        'sii', // Menentukan tipe data parameter: string, integer, dan integer.
        $jenis, // Mengisi parameter jenis pembayaran.
        $bulan, // Mengisi parameter bulan pembayaran.
        $tahun // Mengisi parameter tahun pembayaran.
    );

    // Menjalankan query untuk menghitung total pembayaran.
    mysqli_stmt_execute($stmt);

    // Mengambil hasil query yang telah dijalankan.
    $result = mysqli_stmt_get_result($stmt);

    // Menyiapkan nilai awal total pembayaran.
    $total = 0;

    // Memeriksa apakah hasil query tersedia.
    if ($result) {
        // Mengambil hasil query dalam bentuk array asosiatif.
        $data = mysqli_fetch_assoc($result);

        // Mengambil nilai total dan mengubahnya menjadi float.
        $total = (float)($data['total'] ?? 0);
    }

    // Menutup statement setelah selesai digunakan.
    mysqli_stmt_close($stmt);

    // Mengembalikan total pembayaran sesuai periode yang dipilih.
    return $total;
}


// ------------------------------------------------------
// FUNGSI TOTAL KESELURUHAN PEMBAYARAN
// ------------------------------------------------------

// Membuat fungsi untuk menghitung seluruh pembayaran lunas
// tanpa membatasi bulan dan tahun.
function totalPembayaranKeseluruhan($conn, $jenis)
{
    // Menentukan jenis pembayaran yang diperbolehkan untuk dihitung.
    $allowed = ['PELUNASAN', 'DENDA'];

    // Memeriksa apakah jenis pembayaran termasuk dalam daftar yang diperbolehkan.
    if (!in_array($jenis, $allowed, true)) {
        // Mengembalikan 0 jika jenis pembayaran tidak valid.
        return 0;
    }

    // Menyiapkan query untuk menjumlahkan seluruh pembayaran yang sudah lunas.
    $sql = "
        SELECT COALESCE(SUM(jumlah_pembayaran), 0) AS total
        FROM pembayaran
        WHERE jenis_pembayaran = ?
        AND status_pembayaran = 'LUNAS'
    ";

    // Menyiapkan query agar parameter jenis pembayaran dapat dimasukkan dengan aman.
    $stmt = mysqli_prepare($conn, $sql);

    // Memeriksa apakah query berhasil disiapkan.
    if (!$stmt) {
        // Mengembalikan 0 jika persiapan query gagal.
        return 0;
    }

    // Mengikat jenis pembayaran ke parameter pada query.
    // Tipe 's' menunjukkan bahwa parameter berupa string.
    mysqli_stmt_bind_param($stmt, 's', $jenis);

    // Menjalankan query yang sudah disiapkan.
    mysqli_stmt_execute($stmt);

    // Mengambil hasil query.
    $result = mysqli_stmt_get_result($stmt);

    // Menyiapkan nilai awal total pembayaran.
    $total = 0;

    // Memeriksa apakah hasil query tersedia.
    if ($result) {
        // Mengambil hasil query dalam bentuk array asosiatif.
        $data = mysqli_fetch_assoc($result);

        // Mengambil nilai total dan mengubahnya menjadi float.
        $total = (float)($data['total'] ?? 0);
    }

    // Menutup statement setelah selesai digunakan.
    mysqli_stmt_close($stmt);

    // Mengembalikan total seluruh pembayaran sesuai jenisnya.
    return $total;
}


// ------------------------------------------------------
// FUNGSI PERBANDINGAN BULAN SEBELUMNYA
// ------------------------------------------------------

// Membuat fungsi untuk membandingkan nilai bulan yang sedang ditampilkan
// dengan nilai pada bulan sebelumnya.
function perbandinganDashboard($sekarang, $sebelumnya)
{
    // Mengubah kedua nilai menjadi tipe data float agar dapat dihitung.
    $sekarang = (float)$sekarang;
    $sebelumnya = (float)$sebelumnya;

    // Memeriksa apakah nilai sekarang sama dengan nilai bulan sebelumnya.
    if ($sekarang == $sebelumnya) {
        // Mengembalikan informasi bahwa tidak ada perubahan.
        return [
            'class' => 'equal', // Class CSS untuk kondisi nilai tetap.
            'icon' => 'minus', // Ikon yang menunjukkan tidak ada perubahan.
            'text' => '0% dari bulan lalu' // Keterangan perubahan nilai.
        ];
    }

    // Memeriksa apakah nilai bulan sebelumnya sama dengan 0.
    if ($sebelumnya == 0) {
        // Mengembalikan informasi peningkatan jika nilai sekarang berbeda dari 0.
        return [
            'class' => 'up', // Class CSS untuk menunjukkan peningkatan.
            'icon' => 'trending-up', // Ikon yang menunjukkan tren naik.
            'text' => 'Ada peningkatan dari bulan lalu' // Keterangan peningkatan.
        ];
    }

    // Menghitung persentase perubahan antara nilai sekarang dan sebelumnya.
    // Fungsi abs digunakan agar hasil persentase selalu bernilai positif.
    $persentase = abs(
        (($sekarang - $sebelumnya) / $sebelumnya) * 100
    );

    // Memeriksa apakah nilai sekarang lebih besar daripada nilai sebelumnya.
    if ($sekarang > $sebelumnya) {
        // Mengembalikan informasi bahwa terjadi peningkatan.
        return [
            'class' => 'up', // Class CSS untuk kondisi meningkat.
            'icon' => 'trending-up', // Ikon tren naik.
            'text' => number_format($persentase, 1, ',', '.') . '% dari bulan lalu' // Menampilkan persentase peningkatan.
        ];
    }

    // Mengembalikan informasi jika nilai sekarang lebih kecil daripada sebelumnya.
    return [
        'class' => 'down', // Class CSS untuk kondisi menurun.
        'icon' => 'trending-down', // Ikon tren turun.
        'text' => number_format($persentase, 1, ',', '.') . '% dari bulan lalu' // Menampilkan persentase penurunan.
    ];
}


// ------------------------------------------------------
// DATA ADMIN DAN PERIODE BULAN
// ------------------------------------------------------

// Mengambil nama admin dari session.
// Jika nama admin tidak tersedia, maka menggunakan nama Administrator.
$nama = $_SESSION['nama_admin'] ?? 'Administrator';

// Mengambil bulan sekarang dalam bentuk angka.
$bulanSekarang = (int)date('m');

// Mengambil tahun sekarang dalam bentuk angka.
$tahunSekarang = (int)date('Y');

// Membuat array yang berisi nama lengkap bulan dalam bahasa Indonesia.
$namaBulan = [
    1 => 'Januari',
    2 => 'Februari',
    3 => 'Maret',
    4 => 'April',
    5 => 'Mei',
    6 => 'Juni',
    7 => 'Juli',
    8 => 'Agustus',
    9 => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember'
];

// Membuat array yang berisi nama singkat bulan dalam bahasa Indonesia.
// Array ini digunakan untuk menampilkan bulan pada bagian Dashboard.
$namaBulanSingkat = [
    1 => 'Jan',
    2 => 'Feb',
    3 => 'Mar',
    4 => 'Apr',
    5 => 'Mei',
    6 => 'Jun',
    7 => 'Jul',
    8 => 'Agu',
    9 => 'Sep',
    10 => 'Okt',
    11 => 'Nov',
    12 => 'Des'
];


// ------------------------------------------------------
// PERIODE RESERVASI
// ------------------------------------------------------

// Mengambil periode bulan dan tahun reservasi dari URL.
// Jika tidak ada parameter, fungsi menggunakan bulan dan tahun sekarang.
$periodeReservasi = ambilPeriodeDashboard(
    'bulan_reservasi',
    'tahun_reservasi',
    $bulanSekarang,
    $tahunSekarang
);

// Mengambil angka bulan dari objek periode reservasi.
$bulanReservasi = (int)$periodeReservasi->format('m');

// Mengambil angka tahun dari objek periode reservasi.
$tahunReservasi = (int)$periodeReservasi->format('Y');

// Menghitung periode satu bulan sebelum periode reservasi yang dipilih.
$reservasiSebelumnya = $periodeReservasi->modify('-1 month');

// Menghitung periode satu bulan setelah periode reservasi yang dipilih.
$reservasiBerikutnya = $periodeReservasi->modify('+1 month');


// ------------------------------------------------------
// PERIODE PENDAPATAN SEWA
// ------------------------------------------------------

// Mengambil periode bulan dan tahun pendapatan sewa dari URL.
// Jika tidak ada parameter, fungsi menggunakan bulan dan tahun sekarang.
$periodeSewa = ambilPeriodeDashboard(
    'bulan_sewa',
    'tahun_sewa',
    $bulanSekarang,
    $tahunSekarang
);

// Mengambil angka bulan dari objek periode sewa.
$bulanSewa = (int)$periodeSewa->format('m');

// Mengambil angka tahun dari objek periode sewa.
$tahunSewa = (int)$periodeSewa->format('Y');

// Menghitung periode satu bulan sebelum periode sewa yang dipilih.
$sewaSebelumnya = $periodeSewa->modify('-1 month');

// Menghitung periode satu bulan setelah periode sewa yang dipilih.
$sewaBerikutnya = $periodeSewa->modify('+1 month');


// ------------------------------------------------------
// PERIODE PENERIMAAN DENDA
// ------------------------------------------------------

// Mengambil periode bulan dan tahun penerimaan denda dari URL.
// Jika tidak ada parameter, fungsi menggunakan bulan dan tahun sekarang.
$periodeDenda = ambilPeriodeDashboard(
    'bulan_denda',
    'tahun_denda',
    $bulanSekarang,
    $tahunSekarang
);

// Mengambil angka bulan dari objek periode denda.
$bulanDenda = (int)$periodeDenda->format('m');

// Mengambil angka tahun dari objek periode denda.
$tahunDenda = (int)$periodeDenda->format('Y');

// Menghitung periode satu bulan sebelum periode denda yang dipilih.
$dendaSebelumnya = $periodeDenda->modify('-1 month');

// Menghitung periode satu bulan setelah periode denda yang dipilih.
$dendaBerikutnya = $periodeDenda->modify('+1 month');


// ------------------------------------------------------
// LINK NAVIGASI BULAN
// ------------------------------------------------------

// Membuat link untuk berpindah ke bulan sebelumnya pada bagian reservasi.
$linkReservasiSebelumnya = linkBulanDashboard(
    'reservasi',
    $reservasiSebelumnya,
    $periodeReservasi,
    $periodeSewa,
    $periodeDenda
);

// Membuat link untuk berpindah ke bulan berikutnya pada bagian reservasi.
$linkReservasiBerikutnya = linkBulanDashboard(
    'reservasi',
    $reservasiBerikutnya,
    $periodeReservasi,
    $periodeSewa,
    $periodeDenda
);

// Membuat link untuk berpindah ke bulan sebelumnya pada bagian pendapatan sewa.
$linkSewaSebelumnya = linkBulanDashboard(
    'sewa',
    $sewaSebelumnya,
    $periodeReservasi,
    $periodeSewa,
    $periodeDenda
);

// Membuat link untuk berpindah ke bulan berikutnya pada bagian pendapatan sewa.
$linkSewaBerikutnya = linkBulanDashboard(
    'sewa',
    $sewaBerikutnya,
    $periodeReservasi,
    $periodeSewa,
    $periodeDenda
);

// Membuat link untuk berpindah ke bulan sebelumnya pada bagian penerimaan denda.
$linkDendaSebelumnya = linkBulanDashboard(
    'denda',
    $dendaSebelumnya,
    $periodeReservasi,
    $periodeSewa,
    $periodeDenda
);

// Membuat link untuk berpindah ke bulan berikutnya pada bagian penerimaan denda.
$linkDendaBerikutnya = linkBulanDashboard(
    'denda',
    $dendaBerikutnya,
    $periodeReservasi,
    $periodeSewa,
    $periodeDenda
);


// ------------------------------------------------------
// 1. STATISTIK JUMLAH DATA
// ------------------------------------------------------

// Menghitung jumlah seluruh mobil yang terdaftar pada tabel mobil.
$totalMobil = totalDataDashboard($conn, 'mobil');

// Menghitung jumlah seluruh pelanggan yang terdaftar pada tabel penyewa.
$totalPelanggan = totalDataDashboard($conn, 'penyewa');


// ------------------------------------------------------
// 2. TOTAL RESERVASI BULANAN
// ------------------------------------------------------

// Menghitung jumlah reservasi berdasarkan bulan dan tahun yang dipilih.
$totalReservasi = totalReservasiBulanan(
    $conn,
    $bulanReservasi,
    $tahunReservasi
);

// Menghitung total seluruh reservasi tanpa membatasi periode bulan dan tahun.
$resultTotalReservasi = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM reservasi"
);

// Menyiapkan nilai awal untuk total seluruh reservasi.
$totalReservasiKeseluruhan = 0;

// Memeriksa apakah query berhasil dijalankan.
if ($resultTotalReservasi) {
    // Mengambil hasil query dalam bentuk array asosiatif.
    $dataTotalReservasi = mysqli_fetch_assoc($resultTotalReservasi);

    // Mengambil jumlah seluruh reservasi dan mengubahnya menjadi integer.
    $totalReservasiKeseluruhan = (int)($dataTotalReservasi['total'] ?? 0);
}


// ------------------------------------------------------
// 3. PENDAPATAN SEWA BULANAN
// ------------------------------------------------------

// Menghitung total pembayaran pelunasan yang berstatus lunas
// berdasarkan bulan dan tahun sewa yang dipilih.
$pendapatanSewa = totalPembayaranBulanan(
    $conn,
    'PELUNASAN',
    $bulanSewa,
    $tahunSewa
);

// Menghitung total pembayaran pelunasan pada bulan sebelumnya.
// Nilai ini digunakan sebagai pembanding pendapatan sewa.
$pendapatanSewaBulanLalu = totalPembayaranBulanan(
    $conn,
    'PELUNASAN',
    (int)$sewaSebelumnya->format('m'),
    (int)$sewaSebelumnya->format('Y')
);

// Membandingkan pendapatan sewa bulan yang dipilih dengan bulan sebelumnya.
$perbandinganSewa = perbandinganDashboard(
    $pendapatanSewa,
    $pendapatanSewaBulanLalu
);


// ------------------------------------------------------
// 4. PENERIMAAN DENDA BULANAN
// ------------------------------------------------------

// Menghitung total pembayaran denda yang berstatus lunas
// berdasarkan bulan dan tahun denda yang dipilih.
$penerimaanDenda = totalPembayaranBulanan(
    $conn,
    'DENDA',
    $bulanDenda,
    $tahunDenda
);

// Menghitung total pembayaran denda pada bulan sebelumnya.
// Nilai ini digunakan sebagai pembanding penerimaan denda.
$penerimaanDendaBulanLalu = totalPembayaranBulanan(
    $conn,
    'DENDA',
    (int)$dendaSebelumnya->format('m'),
    (int)$dendaSebelumnya->format('Y')
);

// Membandingkan penerimaan denda bulan yang dipilih dengan bulan sebelumnya.
$perbandinganDenda = perbandinganDashboard(
    $penerimaanDenda,
    $penerimaanDendaBulanLalu
);


// ------------------------------------------------------
// 5. TOTAL KESELURUHAN PENDAPATAN
// ------------------------------------------------------

// Menghitung seluruh pendapatan sewa dari pembayaran pelunasan yang berstatus lunas.
$totalPendapatanSewa = totalPembayaranKeseluruhan(
    $conn,
    'PELUNASAN'
);

// Menghitung seluruh penerimaan denda dari pembayaran denda yang berstatus lunas.
$totalPenerimaanDenda = totalPembayaranKeseluruhan(
    $conn,
    'DENDA'
);


// ------------------------------------------------------
// 6. DATA GRAFIK PENYEWAAN 12 BULAN
// ------------------------------------------------------

// Mengambil tahun sekarang untuk menentukan data transaksi yang akan ditampilkan.
$tahunIni = date('Y');

// Membuat array kosong untuk menyimpan label bulan pada grafik.
$labelGrafik = [];

// Membuat array kosong untuk menyimpan jumlah transaksi setiap bulan.
$dataGrafik = [];

// Melakukan perulangan dari bulan Januari sampai Desember.
for ($i = 1; $i <= 12; $i++) {

    // Memasukkan nama singkat bulan ke dalam array label grafik.
    $labelGrafik[] = $namaBulanSingkat[$i];

    // Mengisi nilai awal setiap bulan dengan angka 0.
    $dataGrafik[] = 0;
}

// Menyiapkan query untuk menghitung jumlah transaksi sewa setiap bulan.
// Data yang dihitung berdasarkan tanggal mulai penyewaan pada tahun sekarang.
$sqlGrafik = "
    SELECT
        MONTH(tanggal_mulai) AS bulan,
        COUNT(*) AS total
    FROM transaksisewa
    WHERE YEAR(tanggal_mulai) = ?
    GROUP BY MONTH(tanggal_mulai)
    ORDER BY MONTH(tanggal_mulai)
";

// Menyiapkan query grafik menggunakan prepared statement.
$stmtGrafik = mysqli_prepare($conn, $sqlGrafik);

// Memeriksa apakah query berhasil disiapkan.
if ($stmtGrafik) {

    // Mengikat tahun sekarang ke parameter query.
    // Tipe 'i' menunjukkan bahwa parameter berupa integer.
    mysqli_stmt_bind_param(
        $stmtGrafik,
        'i',
        $tahunIni
    );

    // Menjalankan query untuk mengambil jumlah transaksi setiap bulan.
    mysqli_stmt_execute($stmtGrafik);

    // Mengambil hasil query yang telah dijalankan.
    $resultGrafik = mysqli_stmt_get_result($stmtGrafik);

    // Memeriksa apakah hasil query tersedia.
    if ($resultGrafik) {

        // Mengambil data transaksi satu per satu dari hasil query.
        while ($row = mysqli_fetch_assoc($resultGrafik)) {

            // Mengubah nomor bulan menjadi indeks array.
            // Dikurangi 1 karena indeks array dimulai dari angka 0.
            $index = (int)$row['bulan'] - 1;

            // Memastikan indeks berada dalam rentang 0 sampai 11.
            if ($index >= 0 && $index < 12) {

                // Memasukkan jumlah transaksi ke posisi bulan yang sesuai.
                $dataGrafik[$index] = (int)$row['total'];
            }
        }
    }

    // Menutup statement setelah seluruh data grafik selesai diambil.
    mysqli_stmt_close($stmtGrafik);
}


// ------------------------------------------------------
// 7. RESERVASI TERBARU
// ------------------------------------------------------

// Menyiapkan query untuk mengambil lima data reservasi terbaru.
// Data reservasi digabungkan dengan data pelanggan dan mobil.
$sqlReservasi = "
    SELECT
        r.id_reservasi,
        r.tanggal_reservasi,
        r.status_reservasi,
        COALESCE(r.snapshot_nama_penyewa,p.nama_penyewa) AS nama_penyewa,
        COALESCE(r.snapshot_merk_mobil,m.merk_mobil) AS merk_mobil

    FROM reservasi r

    LEFT JOIN penyewa p
        ON r.id_penyewa = p.id_penyewa

    LEFT JOIN mobil m
        ON r.id_mobil = m.id_mobil

    ORDER BY
        r.tanggal_reservasi DESC,
        r.id_reservasi DESC

    LIMIT 5
";

// Menjalankan query untuk mengambil lima reservasi terbaru.
$resultReservasi = mysqli_query($conn, $sqlReservasi);


// ------------------------------------------------------
// MEMULAI HALAMAN
// ------------------------------------------------------

// Memanggil fungsi beginPage untuk memulai struktur halaman Dashboard.
// Parameter pertama merupakan judul halaman.
// Parameter kedua merupakan deskripsi halaman.
// Parameter ketiga menentukan menu sidebar yang sedang aktif.
beginPage(
    'Dashboard',
    'Ringkasan pengelolaan rental mobil ONE RENT.',
    'dashboard'
);

?>

<!-- =====================================================
     LIBRARY GRAFIK
====================================================== -->

<!-- Memanggil library Chart.js dari CDN untuk membuat grafik penyewaan. -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<style>

/* =====================================================
   DASHBOARD UTAMA
===================================================== */

/* Mengatur area utama yang menampung seluruh isi Dashboard. */
.dashboard-page {
    width: 100%;
}


/* =====================================================
   WELCOME
===================================================== */

/* Mengatur tampilan kotak sambutan admin pada bagian atas Dashboard. */
.dashboard-welcome {
    /* Memberikan warna gradasi dari navy ke warna kartu. */
    background: linear-gradient(
        110deg,
        #2D3250,
        #424769
    );

    /* Memberikan garis tepi tipis dengan transparansi. */
    border: 1px solid rgba(255,255,255,.08);

    /* Membuat sudut kotak melengkung. */
    border-radius: 12px;

    /* Mengatur jarak isi kotak dengan batas kotak. */
    padding: 23px 25px;

    /* Memberikan jarak dengan bagian di bawahnya. */
    margin-bottom: 25px;

    /* Mengatur warna teks menjadi putih. */
    color: #fff;
}

/* Mengatur judul pada kotak sambutan. */
.dashboard-welcome h2 {
    font-size: 20px;
    font-weight: 600;
    margin: 0 0 7px;
}

/* Mengatur paragraf pada kotak sambutan. */
.dashboard-welcome p {
    font-size: 12px;
    color: #d7d9e5;
    margin: 0;
    line-height: 1.7;
}


/* =====================================================
   JUDUL SECTION
===================================================== */

/* Mengatur tampilan judul setiap bagian Dashboard. */
.dashboard-section-title {
    font-size: 16px;
    font-weight: 600;
    color: #fff;
    margin: 0 0 15px;
}

/* Mengatur tampilan teks penjelas di bawah judul bagian. */
.dashboard-section-subtitle {
    font-size: 11px;
    color: var(--muted);
    margin-top: -9px;
    margin-bottom: 17px;
}


/* =====================================================
   STATISTIK
===================================================== */

/* Mengatur susunan kartu statistik menggunakan CSS Grid. */
.dashboard-stat-grid {
    /* Membagi area menjadi enam kolom dengan ukuran yang menyesuaikan. */
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));

    /* Mengatur jarak antarkartu. */
    gap: 14px;

    /* Memberikan jarak dengan bagian berikutnya. */
    margin-bottom: 27px;
}

/* Mengatur tampilan dasar setiap kartu statistik. */
.dashboard-stat-card {
    /* Setiap kartu menggunakan dua kolom dari enam kolom yang tersedia. */
    grid-column: span 2;

    /* Menggunakan warna latar belakang dan garis tepi dari variabel tema. */
    background: var(--card);
    border: 1px solid var(--border);

    /* Membuat sudut kartu melengkung. */
    border-radius: 11px;

    /* Mengatur jarak isi kartu dengan batas kartu. */
    padding: 17px;

    /* Menjadikan kartu sebagai acuan posisi elemen di dalamnya. */
    position: relative;

    /* Mencegah isi kartu melebar melebihi ukuran kolom. */
    min-width: 0;

    /* Menghilangkan garis bawah pada link dan mengatur warna teks. */
    text-decoration: none;
    color: #fff;

    /* Memberikan animasi perubahan tampilan selama 0,2 detik. */
    transition: .2s;
}

/* Memberikan efek saat kursor diarahkan ke kartu statistik. */
.dashboard-stat-card:hover {
    /* Menggeser kartu sedikit ke atas. */
    transform: translateY(-3px);

    /* Mengubah warna garis tepi ketika kartu diarahkan kursor. */
    border-color: var(--secondary);
}

/* Mengatur ukuran kartu khusus untuk informasi pendapatan. */
.dashboard-stat-card.income-card {
    /* Kartu pendapatan menggunakan tiga kolom. */
    grid-column: span 3;
}

/* Mengatur susunan bagian atas kartu statistik. */
.dashboard-stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 7px;
}

/* Mengatur tampilan teks judul kartu statistik. */
.dashboard-stat-label {
    font-size: 12px;
    color: var(--white);
    line-height: 1.5;
    font-weight: 500;
    text-decoration: none;
}

/* Mengubah warna judul kartu ketika kursor diarahkan ke judul. */
.dashboard-stat-label:hover {
    color: var(--peach);
}

/* Mengatur tampilan kotak ikon pada kartu statistik. */
.dashboard-stat-icon {
    /* Menentukan ukuran kotak ikon. */
    width: 36px;
    height: 36px;

    /* Mencegah kotak ikon mengecil. */
    flex-shrink: 0;

    /* Membuat sudut kotak ikon melengkung. */
    border-radius: 9px;

    /* Mengatur posisi ikon agar berada di tengah kotak. */
    display: flex;
    align-items: center;
    justify-content: center;

    /* Memberikan warna latar belakang dan ikon. */
    background: rgba(249,177,122,.13);
    color: var(--peach);
}

/* Mengatur ukuran ikon SVG di dalam kotak ikon. */
.dashboard-stat-icon svg {
    width: 19px;
    height: 19px;
}

/* Mengatur tampilan angka utama pada kartu statistik. */
.dashboard-stat-number {
    font-size: 25px;
    font-weight: 700;
    margin-top: 18px;
    line-height: 1.3;

    /* Memungkinkan angka panjang berpindah baris jika diperlukan. */
    overflow-wrap: anywhere;
}

/* Mengatur ukuran angka khusus untuk nilai uang. */
.dashboard-stat-number.money {
    font-size: 23px;
    margin-top: 17px;
}

/* Mengatur tampilan keterangan tambahan pada kartu statistik. */
.dashboard-stat-desc {
    color: var(--muted);
    font-size: 10px;
    margin-top: 5px;
}


/* =====================================================
   HEADER KARTU DENGAN NAVIGASI BULAN
===================================================== */

/* Mengatur susunan judul kartu dan navigasi bulan. */
.dashboard-card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    min-width: 0;
}

/* Mengatur susunan ikon dan judul kartu. */
.dashboard-card-title {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

/* Menyesuaikan ukuran kotak ikon pada bagian judul kartu. */
.dashboard-card-title .dashboard-stat-icon {
    width: 34px;
    height: 34px;
}

/* Mencegah judul kartu terpotong menjadi beberapa baris. */
.dashboard-card-title .dashboard-stat-label {
    white-space: nowrap;
}

/* Mengatur susunan tombol navigasi dan pemilihan bulan. */
.dashboard-income-month {
    display: flex;
    align-items: center;
    gap: 5px;
    flex-shrink: 0;
}

/* Mengatur tampilan tombol panah untuk berpindah bulan. */
.dashboard-month-btn {
    width: 20px;
    height: 22px;

    /* Mengatur posisi ikon di tengah tombol. */
    display: inline-flex;
    align-items: center;
    justify-content: center;

    /* Menghilangkan latar belakang dan garis tepi tombol. */
    background: transparent;
    border: none;
    padding: 0;

    /* Mengatur warna dan tampilan link. */
    color: var(--peach);
    text-decoration: none;

    /* Memberikan efek perubahan warna. */
    transition: .2s;

    /* Mencegah tombol mengecil. */
    flex-shrink: 0;

    /* Mengubah kursor menjadi pointer saat diarahkan ke tombol. */
    cursor: pointer;
}

/* Mengubah warna tombol panah saat kursor diarahkan ke tombol. */
.dashboard-month-btn:hover {
    color: var(--white);
}

/* Mengatur ukuran ikon panah pada tombol navigasi bulan. */
.dashboard-month-btn svg {
    width: 15px;
    height: 15px;
}


/* =====================================================
   TOMBOL BULAN
===================================================== */

/* Menjadi pembungkus tombol bulan dan popup pemilih bulan. */
.dashboard-month-picker-wrap {
    position: relative;
    display: inline-flex;
    align-items: center;
}

/* Mengatur tampilan tombol yang menampilkan bulan dan tahun. */
.dashboard-month-label-btn {
    border: none;
    background: transparent;
    padding: 4px 3px;

    /* Mengatur warna, jenis huruf, dan ukuran tulisan. */
    color: var(--peach);
    font-family: inherit;
    font-size: 11px;
    font-weight: 500;

    /* Mencegah tulisan bulan dan tahun berpindah baris. */
    white-space: nowrap;

    /* Mengatur kursor dan sudut tombol. */
    cursor: pointer;
    border-radius: 5px;

    /* Memberikan efek perubahan tampilan. */
    transition: .2s;
}

/* Memberikan efek ketika tombol pemilih bulan diarahkan kursor. */
.dashboard-month-label-btn:hover {
    background: rgba(249,177,122,.12);
    color: var(--white);
}


/* =====================================================
   POPUP PEMILIH BULAN
===================================================== */

/* Mengatur tampilan dasar popup pemilihan bulan. */
.dashboard-month-popup {
    /* Menyembunyikan popup sebelum tombol diklik. */
    display: none;

    /* Mengatur posisi popup agar muncul di bawah tombol pemilih bulan. */
    position: absolute;
    top: calc(100% + 8px);
    right: 0;

    /* Mengatur ukuran dan jarak isi popup. */
    width: 220px;
    padding: 12px;

    /* Mengatur warna latar belakang, garis tepi, dan sudut popup. */
    background: #2D3250;
    border: 1px solid #676F9D;
    border-radius: 9px;

    /* Memberikan bayangan pada popup. */
    box-shadow: 0 10px 25px rgba(0,0,0,.3);

    /* Menentukan urutan tampilan agar popup berada di atas elemen lain. */
    z-index: 999;
}

/* Mengatur posisi kartu ketika popup pemilihan bulan sedang terbuka. */
.dashboard-stat-card:has(.dashboard-month-popup.active) {
    z-index: 10;
}

/* Menampilkan popup ketika class active ditambahkan melalui JavaScript. */
.dashboard-month-popup.active {
    display: block;
}

/* Mengatur susunan bagian atas popup yang berisi tombol tahun dan angka tahun. */
.dashboard-month-popup-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 11px;
}

/* Mengatur tampilan angka tahun pada popup. */
.dashboard-month-popup-header strong {
    color: #FFFFFF;
    font-size: 13px;
    font-weight: 600;
}

/* Mengatur tampilan tombol untuk berpindah tahun. */
.dashboard-year-btn {
    width: 25px;
    height: 25px;

    /* Mengatur posisi ikon di tengah tombol. */
    display: inline-flex;
    align-items: center;
    justify-content: center;

    /* Mengatur warna latar belakang dan garis tepi. */
    background: #424769;
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 5px;

    /* Mengatur warna ikon dan kursor. */
    color: #F9B17A;
    cursor: pointer;

    /* Memberikan efek perubahan tampilan. */
    transition: .2s;
}

/* Mengubah tampilan tombol tahun ketika diarahkan kursor. */
.dashboard-year-btn:hover {
    background: #676F9D;
    color: #FFFFFF;
}

/* Mengatur ukuran ikon pada tombol tahun. */
.dashboard-year-btn svg {
    width: 14px;
    height: 14px;
}

/* Mengatur susunan pilihan bulan menjadi empat kolom. */
.dashboard-month-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 5px;
}

/* Mengatur tampilan setiap tombol pilihan bulan. */
.dashboard-month-option {
    min-width: 0;
    padding: 8px 3px;

    /* Mengatur latar belakang, garis tepi, dan sudut tombol. */
    background: #424769;
    border: 1px solid transparent;
    border-radius: 5px;

    /* Mengatur tampilan teks tombol. */
    color: #FFFFFF;
    font-family: inherit;
    font-size: 10px;
    font-weight: 500;

    /* Mengatur kursor dan animasi. */
    cursor: pointer;
    transition: .2s;
}

/* Memberikan efek ketika pilihan bulan diarahkan kursor. */
.dashboard-month-option:hover {
    background: #676F9D;
    border-color: #858DB8;
}

/* Memberikan tampilan berbeda pada bulan yang sedang dipilih. */
.dashboard-month-option.selected {
    background: #F9B17A;
    border-color: #F9B17A;
    color: #2D3250;
    font-weight: 700;
}

/* Mengatur tampilan keterangan pada bagian bawah popup. */
.dashboard-month-popup-footer {
    margin-top: 10px;
    padding-top: 8px;
    border-top: 1px solid rgba(255,255,255,.09);

    color: #A7ABC0;
    font-size: 9px;
    text-align: center;
}

/* Mengatur tampilan informasi total keseluruhan pada kartu statistik. */
.dashboard-stat-total {
    color: var(--muted);
    font-size: 10px;
    margin-top: 8px;
    line-height: 1.5;
}


/* =====================================================
   INDIKATOR PERBANDINGAN
===================================================== */

/* Mengatur susunan ikon dan teks perbandingan pendapatan. */
.dashboard-comparison {
    display: flex;
    align-items: center;
    gap: 5px;

    font-size: 10px;
    margin-top: 7px;
}

/* Mengatur ukuran ikon pada indikator perbandingan. */
.dashboard-comparison svg {
    width: 13px;
    height: 13px;
}

/* Mengatur warna indikator ketika terjadi peningkatan. */
.dashboard-comparison.up {
    color: #55B889;
}

/* Mengatur warna indikator ketika terjadi penurunan. */
.dashboard-comparison.down {
    color: #F08B8B;
}

/* Mengatur warna indikator ketika tidak terjadi perubahan. */
.dashboard-comparison.equal {
    color: var(--muted);
}


/* =====================================================
   GRID BAGIAN BAWAH
===================================================== */

/* Mengatur susunan panel grafik dan reservasi terbaru. */
.dashboard-bottom-grid {
    display: grid;

    /* Membagi area menjadi dua kolom dengan perbandingan ukuran 1,5 : 1. */
    grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr);

    /* Mengatur jarak antara kedua panel. */
    gap: 18px;

    /* Membuat tinggi kedua panel menyesuaikan isi. */
    align-items: stretch;
}


/* =====================================================
   PANEL
===================================================== */

/* Mengatur tampilan dasar panel grafik dan reservasi. */
.dashboard-panel {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 11px;
    padding: 21px;
    min-width: 0;
}

/* Mengatur susunan judul dan informasi tambahan pada panel. */
.dashboard-panel-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 20px;
}

/* Mengatur tampilan judul panel. */
.dashboard-panel-header h3 {
    font-size: 14px;
    font-weight: 600;
    margin: 0 0 5px;
    color: #fff;
}

/* Mengatur tampilan keterangan di bawah judul panel. */
.dashboard-panel-header p {
    color: var(--muted);
    font-size: 10px;
    margin: 0;
}

/* Mengatur tampilan label tahun pada panel grafik. */
.dashboard-year {
    color: var(--peach);
    background: rgba(249,177,122,.12);
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 11px;
    white-space: nowrap;
}


/* =====================================================
   GRAFIK
===================================================== */

/* Mengatur ukuran area tempat grafik akan ditampilkan. */
.dashboard-chart-wrap {
    width: 100%;
    height: 280px;
    position: relative;
}


/* =====================================================
   TABEL RESERVASI
===================================================== */

/* Mengatur pembungkus tabel agar dapat digulir secara horizontal jika diperlukan. */
.dashboard-table-wrap {
    width: 100%;
    overflow-x: auto;

    /* Mengatur tampilan scrollbar pada browser yang mendukung properti ini. */
    scrollbar-width: auto;
    scrollbar-color: #676F9D #424769;
}

/* Mengatur warna latar belakang bagian jalur scrollbar pada browser WebKit. */
.dashboard-table-wrap::-webkit-scrollbar-track {
    background: #424769;
}

/* Mengatur warna dan sudut bagian scrollbar yang dapat digeser. */
.dashboard-table-wrap::-webkit-scrollbar-thumb {
    background: #676F9D;
    border-radius: 10px;
}

/* Mengatur ukuran dan susunan dasar tabel reservasi. */
.dashboard-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 430px;
}

/* Mengatur tampilan judul kolom tabel. */
.dashboard-table th {
    text-align: left;
    padding: 11px 9px;

    color: var(--muted);
    font-size: 10px;
    font-weight: 600;

    /* Memberikan warna latar belakang pada judul kolom. */
    background: var(--navy);
}

/* Mengatur tampilan isi setiap sel tabel. */
.dashboard-table td {
    padding: 13px 9px;

    font-size: 11px;
    color: #fff;

    /* Memberikan garis pemisah pada bagian bawah setiap baris. */
    border-bottom: 1px solid var(--border);

    /* Menempatkan isi sel secara vertikal di tengah. */
    vertical-align: middle;

    /* Memastikan elemen sel tetap menggunakan perilaku tampilan tabel. */
    display: table-cell;
}

/* Menghilangkan garis bawah pada baris tabel paling akhir. */
.dashboard-table tbody tr:last-child td {
    border-bottom: none;
}

/* Menebalkan tulisan nama pelanggan pada tabel. */
.dashboard-table .customer-name {
    font-weight: 600;
}

/* Mengatur tampilan ID reservasi di bawah nama pelanggan. */
.dashboard-table .reservation-id {
    color: var(--muted);
    font-size: 10px;
    margin-top: 4px;
}

/* Mengatur tampilan nama mobil pada tabel. */
.dashboard-table .car-name {
    color: #d7d9e5;
    padding-top: 13px;
    line-height: 1.5;
}

/* Mengatur tampilan dasar label status reservasi. */
.dashboard-status {
    display: inline-block;
    padding: 5px 8px;
    border-radius: 15px;
    font-size: 9px;
    font-weight: 600;
    white-space: nowrap;
    border: 1px solid rgba(85,184,137,.25);
}

/* Mengatur tampilan status reservasi yang disetujui. */
.dashboard-status.approved {
    background: rgba(85,184,137,.13);
    color: #55B889;
}

/* Mengatur tampilan status reservasi yang belum disetujui. */
.dashboard-status.pending {
    background: rgba(249,177,122,.13);
    color: #F9B17A;
}

/* Mengatur tampilan pesan ketika belum ada data reservasi. */
.dashboard-empty {
    text-align: center;
    padding: 35px 10px !important;
    color: var(--muted) !important;
    font-size: 11px !important;
}

/* Mengatur tampilan link untuk membuka seluruh data reservasi. */
.dashboard-view-all {
    display: inline-flex;
    align-items: center;
    gap: 6px;

    margin-top: 15px;

    color: var(--peach);
    font-size: 11px;
    font-weight: 600;

    /* Menghilangkan garis bawah link. */
    text-decoration: none;
}

/* Memberikan efek transparansi saat link diarahkan kursor. */
.dashboard-view-all:hover {
    opacity: .8;
}


/* =====================================================
   RESPONSIVE
===================================================== */

/* Mengatur tampilan Dashboard ketika lebar layar maksimal 1200 piksel. */
@media(max-width:1200px) {

    /* Mengubah susunan kartu statistik menjadi tiga kolom. */
    .dashboard-stat-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    /* Membuat setiap kartu menggunakan satu kolom. */
    .dashboard-stat-card,
    .dashboard-stat-card.income-card {
        grid-column: span 1;
    }

    /* Mengubah panel grafik dan reservasi menjadi satu kolom. */
    .dashboard-bottom-grid {
        grid-template-columns: 1fr;
    }

}

/* Mengatur tampilan Dashboard ketika lebar layar maksimal 750 piksel. */
@media(max-width:750px) {

    /* Mengubah susunan kartu statistik menjadi dua kolom. */
    .dashboard-stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 11px;
    }

    /* Mengurangi jarak isi kartu pada layar yang lebih kecil. */
    .dashboard-stat-card {
        padding: 14px;
    }

    /* Mengecilkan ukuran angka statistik. */
    .dashboard-stat-number {
        font-size: 22px;
    }

    /* Mengecilkan ukuran angka khusus nilai uang. */
    .dashboard-stat-number.money {
        font-size: 18px;
    }

    /* Mengubah susunan judul kartu dan navigasi bulan menjadi vertikal. */
    .dashboard-card-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    /* Memberikan jarak ke kiri pada navigasi bulan. */
    .dashboard-income-month {
        margin-left: 44px;
    }

    /* Mengurangi jarak isi kotak sambutan. */
    .dashboard-welcome {
        padding: 19px;
    }

    /* Mengurangi jarak isi panel. */
    .dashboard-panel {
        padding: 16px;
    }

    /* Mengurangi tinggi area grafik pada layar kecil. */
    .dashboard-chart-wrap {
        height: 240px;
    }

}

/* Mengatur tampilan Dashboard ketika lebar layar maksimal 400 piksel. */
@media(max-width:400px) {

    /* Menampilkan kartu statistik dalam satu kolom. */
    .dashboard-stat-grid {
        grid-template-columns: 1fr;
    }

    /* Mengembalikan susunan judul kartu menjadi horizontal. */
    .dashboard-card-heading {
        flex-direction: row;
        align-items: center;
    }

    /* Menghilangkan jarak tambahan di sebelah kiri navigasi bulan. */
    .dashboard-income-month {
        margin-left: 0;
    }

    /* Menyesuaikan lebar popup pemilihan bulan. */
    .dashboard-month-popup {
        width: 210px;
    }

}

</style>


<!-- =================================================
     KONTEN UTAMA DASHBOARD
================================================== -->

<!-- Pembungkus seluruh isi halaman Dashboard. -->
<div class="dashboard-page">


    <!-- =================================================
         WELCOME
    ================================================== -->

    <!-- Menampilkan kotak sambutan untuk admin yang sedang login. -->
    <div class="dashboard-welcome">

        <!-- Menampilkan sapaan beserta nama admin yang diambil dari session. -->
        <h2>
            Selamat datang, <?=h($nama)?>!
        </h2>

        <!-- Menampilkan keterangan singkat mengenai fungsi sistem ONE RENT. -->
        <p>
            Kelola aktivitas penyewaan mobil dengan mudah
            melalui sistem informasi ONE RENT.
        </p>

    </div>


    <!-- =================================================
         STATISTIK
    ================================================== -->

    <!-- Menampilkan judul bagian ringkasan data. -->
    <h3 class="dashboard-section-title">
        Ringkasan Data
    </h3>

    <!-- Menampilkan keterangan mengenai informasi yang tersedia pada bagian ini. -->
    <p class="dashboard-section-subtitle">
        Informasi keseluruhan data dan keuangan bulan ini.
    </p>


    <!-- Pembungkus seluruh kartu statistik. -->
    <div class="dashboard-stat-grid">


        <!-- TOTAL MOBIL -->

        <!-- Kartu statistik yang menampilkan jumlah mobil terdaftar. -->
        <!-- Ketika diklik, admin diarahkan ke halaman data mobil. -->
        <a href="mobil.php" class="dashboard-stat-card">

            <!-- Bagian atas kartu yang berisi judul dan ikon. -->
            <div class="dashboard-stat-top">

                <!-- Menampilkan judul kartu. -->
                <span class="dashboard-stat-label">
                    Total Mobil
                </span>

                <!-- Menampilkan ikon mobil. -->
                <span class="dashboard-stat-icon">
                    <i data-lucide="car-front"></i>
                </span>

            </div>

            <!-- Menampilkan jumlah seluruh mobil dengan format pemisah ribuan. -->
            <div class="dashboard-stat-number">
                <?=number_format($totalMobil, 0, ',', '.')?>
            </div>

            <!-- Menampilkan keterangan jumlah mobil yang terdaftar. -->
            <div class="dashboard-stat-desc">
                Seluruh kendaraan terdaftar
            </div>

        </a>


        <!-- TOTAL PELANGGAN -->

        <!-- Kartu statistik yang menampilkan jumlah pelanggan terdaftar. -->
        <!-- Ketika diklik, admin diarahkan ke halaman data pelanggan. -->
        <a href="pelanggan.php" class="dashboard-stat-card">

            <!-- Bagian atas kartu yang berisi judul dan ikon. -->
            <div class="dashboard-stat-top">

                <!-- Menampilkan judul kartu. -->
                <span class="dashboard-stat-label">
                    Total Pelanggan
                </span>

                <!-- Menampilkan ikon pelanggan. -->
                <span class="dashboard-stat-icon">
                    <i data-lucide="users"></i>
                </span>

            </div>

            <!-- Menampilkan jumlah seluruh pelanggan dengan format pemisah ribuan. -->
            <div class="dashboard-stat-number">
                <?=number_format($totalPelanggan, 0, ',', '.')?>
            </div>

            <!-- Menampilkan keterangan jumlah pelanggan yang terdaftar. -->
            <div class="dashboard-stat-desc">
                Seluruh pelanggan terdaftar
            </div>

        </a>


        <!-- TOTAL RESERVASI -->

        <!-- Kartu statistik yang menampilkan jumlah reservasi berdasarkan periode. -->
        <div class="dashboard-stat-card">

            <!-- Bagian atas kartu berisi judul dan navigasi periode bulan. -->
            <div class="dashboard-card-heading">

                <!-- Bagian judul kartu dan ikon reservasi. -->
                <div class="dashboard-card-title">

                    <!-- Menampilkan ikon reservasi. -->
                    <span class="dashboard-stat-icon">
                        <i data-lucide="calendar-check"></i>
                    </span>

                    <!-- Mengarahkan admin ke halaman reservasi ketika judul diklik. -->
                    <a href="reservasi.php" class="dashboard-stat-label">
                        Total Reservasi
                    </a>

                </div>

                <!-- Bagian navigasi untuk memilih bulan reservasi. -->
                <div class="dashboard-income-month">

                    <!-- Tombol untuk berpindah ke bulan reservasi sebelumnya. -->
                    <a
                        href="<?=h($linkReservasiSebelumnya)?>"
                        class="dashboard-month-btn"
                        title="Bulan sebelumnya"
                    >
                        <i data-lucide="chevron-left"></i>
                    </a>

                    <!-- Pembungkus tombol pemilihan bulan dan popup. -->
                    <div class="dashboard-month-picker-wrap">

                        <!-- Tombol untuk membuka popup pemilihan bulan reservasi. -->
                        <button
                            type="button"
                            class="dashboard-month-label-btn"
                            onclick="toggleMonthPickerDashboard('picker-reservasi')"
                        >
                            <!-- Menampilkan nama singkat bulan dan tahun yang sedang dipilih. -->
                            <?=$namaBulanSingkat[$bulanReservasi]?> <?=$tahunReservasi?>
                        </button>

                        <!-- Popup untuk memilih bulan dan tahun reservasi. -->
                        <div
                            class="dashboard-month-popup"
                            id="picker-reservasi"
                            data-year="<?=$tahunReservasi?>"
                            data-month-key="bulan_reservasi"
                            data-year-key="tahun_reservasi"
                            data-selected-month="<?=$bulanReservasi?>"
                        >

                            <!-- Bagian atas popup yang berisi tombol pergantian tahun. -->
                            <div class="dashboard-month-popup-header">

                                <!-- Tombol untuk mengurangi tahun yang dipilih. -->
                                <button
                                    type="button"
                                    class="dashboard-year-btn"
                                    onclick="ubahTahunPickerDashboard('picker-reservasi', -1)"
                                    title="Tahun sebelumnya"
                                >
                                    <i data-lucide="chevron-left"></i>
                                </button>

                                <!-- Menampilkan tahun yang sedang dipilih pada popup. -->
                                <strong class="dashboard-picker-year">
                                    <?=$tahunReservasi?>
                                </strong>

                                <!-- Tombol untuk menambah tahun yang dipilih. -->
                                <button
                                    type="button"
                                    class="dashboard-year-btn"
                                    onclick="ubahTahunPickerDashboard('picker-reservasi', 1)"
                                    title="Tahun berikutnya"
                                >
                                    <i data-lucide="chevron-right"></i>
                                </button>

                            </div>

                            <!-- Menampilkan pilihan bulan Januari sampai Desember. -->
                            <div class="dashboard-month-grid">

                                <!-- Melakukan perulangan untuk menampilkan setiap pilihan bulan. -->
                                <?php foreach ($namaBulanSingkat as $nomor => $bulan): ?>

                                    <!-- Tombol untuk memilih bulan reservasi. -->
                                    <button
                                        type="button"
                                        class="dashboard-month-option <?=$nomor === $bulanReservasi ? 'selected' : ''?>"
                                        onclick="pilihBulanDashboard('picker-reservasi', <?=$nomor?>)"
                                    >
                                        <!-- Menampilkan nama singkat bulan. -->
                                        <?=$bulan?>
                                    </button>

                                <!-- Mengakhiri perulangan pilihan bulan. -->
                                <?php endforeach; ?>

                            </div>

                            <!-- Menampilkan petunjuk penggunaan popup. -->
                            <div class="dashboard-month-popup-footer">
                                Pilih bulan yang ingin ditampilkan
                            </div>

                        </div>

                    </div>

                    <!-- Tombol untuk berpindah ke bulan reservasi berikutnya. -->
                    <a
                        href="<?=h($linkReservasiBerikutnya)?>"
                        class="dashboard-month-btn"
                        title="Bulan berikutnya"
                    >
                        <i data-lucide="chevron-right"></i>
                    </a>

                </div>

            </div>

            <!-- Menampilkan jumlah reservasi pada bulan dan tahun yang dipilih. -->
            <div class="dashboard-stat-number">
                <?=number_format($totalReservasi, 0, ',', '.')?>
            </div>

            <!-- Menampilkan keterangan jumlah reservasi berdasarkan periode. -->
            <div class="dashboard-stat-desc">
                Total reservasi bulan ini
            </div>

            <!-- Menampilkan jumlah seluruh reservasi tanpa batasan periode. -->
            <div class="dashboard-stat-total">
                Total keseluruhan: <?=number_format($totalReservasiKeseluruhan, 0, ',', '.')?> reservasi
            </div>

        </div>


        <!-- PENDAPATAN SEWA -->

        <!-- Kartu statistik yang menampilkan pendapatan dari pembayaran sewa. -->
        <div class="dashboard-stat-card income-card">

            <!-- Bagian atas kartu berisi judul dan navigasi bulan. -->
            <div class="dashboard-card-heading">

                <!-- Bagian judul kartu dan ikon pendapatan. -->
                <div class="dashboard-card-title">

                    <!-- Menampilkan ikon pendapatan. -->
                    <span class="dashboard-stat-icon">
                        <i data-lucide="wallet"></i>
                    </span>

                    <!-- Mengarahkan admin ke halaman pembayaran ketika judul diklik. -->
                    <a href="pembayaran.php" class="dashboard-stat-label">
                        Pendapatan Sewa
                    </a>

                </div>

                <!-- Bagian navigasi untuk memilih periode pendapatan sewa. -->
                <div class="dashboard-income-month">

                    <!-- Tombol untuk berpindah ke bulan pendapatan sebelumnya. -->
                    <a
                        href="<?=h($linkSewaSebelumnya)?>"
                        class="dashboard-month-btn"
                        title="Bulan sebelumnya"
                    >
                        <i data-lucide="chevron-left"></i>
                    </a>

                    <!-- Pembungkus tombol pemilihan bulan dan popup. -->
                    <div class="dashboard-month-picker-wrap">

                        <!-- Tombol untuk membuka popup pemilihan bulan pendapatan sewa. -->
                        <button
                            type="button"
                            class="dashboard-month-label-btn"
                            onclick="toggleMonthPickerDashboard('picker-sewa')"
                        >
                            <!-- Menampilkan nama singkat bulan dan tahun pendapatan sewa. -->
                            <?=$namaBulanSingkat[$bulanSewa]?> <?=$tahunSewa?>
                        </button>

                        <!-- Popup untuk memilih bulan dan tahun pendapatan sewa. -->
                        <div
                            class="dashboard-month-popup"
                            id="picker-sewa"
                            data-year="<?=$tahunSewa?>"
                            data-month-key="bulan_sewa"
                            data-year-key="tahun_sewa"
                            data-selected-month="<?=$bulanSewa?>"
                        >

                            <!-- Bagian atas popup untuk navigasi tahun. -->
                            <div class="dashboard-month-popup-header">

                                <!-- Tombol untuk memilih tahun sebelumnya. -->
                                <button
                                    type="button"
                                    class="dashboard-year-btn"
                                    onclick="ubahTahunPickerDashboard('picker-sewa', -1)"
                                    title="Tahun sebelumnya"
                                >
                                    <i data-lucide="chevron-left"></i>
                                </button>

                                <!-- Menampilkan tahun yang sedang dipilih. -->
                                <strong class="dashboard-picker-year">
                                    <?=$tahunSewa?>
                                </strong>

                                <!-- Tombol untuk memilih tahun berikutnya. -->
                                <button
                                    type="button"
                                    class="dashboard-year-btn"
                                    onclick="ubahTahunPickerDashboard('picker-sewa', 1)"
                                    title="Tahun berikutnya"
                                >
                                    <i data-lucide="chevron-right"></i>
                                </button>

                            </div>

                            <!-- Menampilkan seluruh pilihan bulan. -->
                            <div class="dashboard-month-grid">

                                <!-- Melakukan perulangan untuk menampilkan pilihan bulan. -->
                                <?php foreach ($namaBulanSingkat as $nomor => $bulan): ?>

                                    <!-- Tombol untuk memilih bulan pendapatan sewa. -->
                                    <button
                                        type="button"
                                        class="dashboard-month-option <?=$nomor === $bulanSewa ? 'selected' : ''?>"
                                        onclick="pilihBulanDashboard('picker-sewa', <?=$nomor?>)"
                                    >
                                        <!-- Menampilkan nama singkat bulan. -->
                                        <?=$bulan?>
                                    </button>

                                <!-- Mengakhiri perulangan pilihan bulan. -->
                                <?php endforeach; ?>

                            </div>

                            <!-- Menampilkan petunjuk penggunaan popup. -->
                            <div class="dashboard-month-popup-footer">
                                Pilih bulan yang ingin ditampilkan
                            </div>

                        </div>

                    </div>

                    <!-- Tombol untuk berpindah ke bulan pendapatan berikutnya. -->
                    <a
                        href="<?=h($linkSewaBerikutnya)?>"
                        class="dashboard-month-btn"
                        title="Bulan berikutnya"
                    >
                        <i data-lucide="chevron-right"></i>
                    </a>

                </div>

            </div>

            <!-- Menampilkan total pendapatan sewa pada periode yang dipilih dalam format Rupiah. -->
            <div class="dashboard-stat-number money">
                <?=rupiahDashboard($pendapatanSewa)?>
            </div>

            <!-- Menampilkan keterangan pendapatan sewa berdasarkan periode. -->
            <div class="dashboard-stat-desc">
                Pendapatan sewa bulan ini
            </div>

            <!-- Menampilkan total seluruh pendapatan sewa tanpa batasan periode. -->
            <div class="dashboard-stat-total">
                Total keseluruhan: <?=rupiahDashboard($totalPendapatanSewa)?>
            </div>

        </div>


        <!-- PENERIMAAN DENDA -->

        <!-- Kartu statistik yang menampilkan penerimaan dari pembayaran denda. -->
        <div class="dashboard-stat-card income-card">

            <!-- Bagian atas kartu berisi judul dan navigasi bulan. -->
            <div class="dashboard-card-heading">

                <!-- Bagian judul kartu dan ikon penerimaan denda. -->
                <div class="dashboard-card-title">

                    <!-- Menampilkan ikon penerimaan denda. -->
                    <span class="dashboard-stat-icon">
                        <i data-lucide="receipt"></i>
                    </span>

                    <!-- Mengarahkan admin ke halaman denda ketika judul diklik. -->
                    <a href="denda.php" class="dashboard-stat-label">
                        Penerimaan Denda
                    </a>

                </div>

                <!-- Bagian navigasi untuk memilih periode penerimaan denda. -->
                <div class="dashboard-income-month">

                    <!-- Tombol untuk berpindah ke bulan denda sebelumnya. -->
                    <a
                        href="<?=h($linkDendaSebelumnya)?>"
                        class="dashboard-month-btn"
                        title="Bulan sebelumnya"
                    >
                        <i data-lucide="chevron-left"></i>
                    </a>

                    <!-- Pembungkus tombol pemilihan bulan dan popup. -->
                    <div class="dashboard-month-picker-wrap">

                        <!-- Tombol untuk membuka popup pemilihan bulan denda. -->
                        <button
                            type="button"
                            class="dashboard-month-label-btn"
                            onclick="toggleMonthPickerDashboard('picker-denda')"
                        >
                            <!-- Menampilkan nama singkat bulan dan tahun penerimaan denda. -->
                            <?=$namaBulanSingkat[$bulanDenda]?> <?=$tahunDenda?>
                        </button>

                        <!-- Popup untuk memilih bulan dan tahun penerimaan denda. -->
                        <div
                            class="dashboard-month-popup"
                            id="picker-denda"
                            data-year="<?=$tahunDenda?>"
                            data-month-key="bulan_denda"
                            data-year-key="tahun_denda"
                            data-selected-month="<?=$bulanDenda?>"
                        >

                            <!-- Bagian atas popup untuk navigasi tahun. -->
                            <div class="dashboard-month-popup-header">

                                <!-- Tombol untuk memilih tahun sebelumnya. -->
                                <button
                                    type="button"
                                    class="dashboard-year-btn"
                                    onclick="ubahTahunPickerDashboard('picker-denda', -1)"
                                    title="Tahun sebelumnya"
                                >
                                    <i data-lucide="chevron-left"></i>
                                </button>

                                <!-- Menampilkan tahun yang sedang dipilih. -->
                                <strong class="dashboard-picker-year">
                                    <?=$tahunDenda?>
                                </strong>

                                <!-- Tombol untuk memilih tahun berikutnya. -->
                                <button
                                    type="button"
                                    class="dashboard-year-btn"
                                    onclick="ubahTahunPickerDashboard('picker-denda', 1)"
                                    title="Tahun berikutnya"
                                >
                                    <i data-lucide="chevron-right"></i>
                                </button>

                            </div>

                            <!-- Menampilkan seluruh pilihan bulan. -->
                            <div class="dashboard-month-grid">

                                <!-- Melakukan perulangan untuk menampilkan pilihan bulan. -->
                                <?php foreach ($namaBulanSingkat as $nomor => $bulan): ?>

                                    <!-- Tombol untuk memilih bulan penerimaan denda. -->
                                    <button
                                        type="button"
                                        class="dashboard-month-option <?=$nomor === $bulanDenda ? 'selected' : ''?>"
                                        onclick="pilihBulanDashboard('picker-denda', <?=$nomor?>)"
                                    >
                                        <!-- Menampilkan nama singkat bulan. -->
                                        <?=$bulan?>
                                    </button>

                                <!-- Mengakhiri perulangan pilihan bulan. -->
                                <?php endforeach; ?>

                            </div>

                            <!-- Menampilkan petunjuk penggunaan popup. -->
                            <div class="dashboard-month-popup-footer">
                                Pilih bulan yang ingin ditampilkan
                            </div>

                        </div>

                    </div>

                    <!-- Tombol untuk berpindah ke bulan penerimaan denda berikutnya. -->
                    <a
                        href="<?=h($linkDendaBerikutnya)?>"
                        class="dashboard-month-btn"
                        title="Bulan berikutnya"
                    >
                        <i data-lucide="chevron-right"></i>
                    </a>

                </div>

            </div>

            <!-- Menampilkan total penerimaan denda pada periode yang dipilih dalam format Rupiah. -->
            <div class="dashboard-stat-number money">
                <?=rupiahDashboard($penerimaanDenda)?>
            </div>

            <!-- Menampilkan keterangan penerimaan denda berdasarkan periode. -->
            <div class="dashboard-stat-desc">
                Denda dibayar bulan ini
            </div>

            <!-- Menampilkan total seluruh penerimaan denda tanpa batasan periode. -->
            <div class="dashboard-stat-total">
                Total keseluruhan: <?=rupiahDashboard($totalPenerimaanDenda)?>
            </div>

        </div>


    </div>


    <!-- =================================================
         GRAFIK DAN RESERVASI
    ================================================== -->

    <!-- Membagi bagian bawah Dashboard menjadi panel grafik dan reservasi terbaru. -->
    <div class="dashboard-bottom-grid">


        <!-- GRAFIK PENYEWAAN -->

        <!-- Panel untuk menampilkan grafik jumlah transaksi penyewaan. -->
        <div class="dashboard-panel">

            <!-- Bagian judul panel grafik. -->
            <div class="dashboard-panel-header">

                <div>

                    <!-- Judul grafik penyewaan mobil. -->
                    <h3>
                        Tren Penyewaan Mobil
                    </h3>

                    <!-- Keterangan isi grafik. -->
                    <p>
                        Jumlah transaksi penyewaan setiap bulan
                    </p>

                </div>

                <!-- Menampilkan tahun yang digunakan sebagai dasar data grafik. -->
                <span class="dashboard-year">
                    <?=$tahunIni?>
                </span>

            </div>


            <!-- Pembungkus area grafik. -->
            <div class="dashboard-chart-wrap">

                <!-- Elemen canvas menjadi tempat Chart.js menggambar grafik. -->
                <canvas id="grafikPenyewaan"></canvas>

            </div>

        </div>


        <!-- RESERVASI TERBARU -->

        <!-- Panel untuk menampilkan lima reservasi terbaru. -->
        <div class="dashboard-panel">

            <!-- Bagian judul panel reservasi. -->
            <div class="dashboard-panel-header">

                <div>

                    <!-- Judul panel reservasi terbaru. -->
                    <h3>
                        Reservasi Terbaru
                    </h3>

                    <!-- Keterangan jumlah data yang ditampilkan. -->
                    <p>
                        Lima reservasi terakhir yang tercatat
                    </p>

                </div>

            </div>


            <!-- Pembungkus tabel agar dapat digulir secara horizontal jika diperlukan. -->
            <div class="dashboard-table-wrap">

                <!-- Tabel untuk menampilkan informasi reservasi terbaru. -->
                <table class="dashboard-table">

                    <!-- Bagian kepala tabel. -->
                    <thead>

                        <tr>
                            <!-- Kolom nama pelanggan. -->
                            <th>Pelanggan</th>

                            <!-- Kolom nama mobil. -->
                            <th>Mobil</th>

                            <!-- Kolom status reservasi. -->
                            <th>Status</th>
                        </tr>

                    </thead>

                    <!-- Bagian isi tabel yang berisi data dari database. -->
                    <tbody>

                        <!-- Memeriksa apakah query berhasil dan memiliki data reservasi. -->
                        <?php if ($resultReservasi && mysqli_num_rows($resultReservasi) > 0): ?>

                            <!-- Mengambil setiap baris data reservasi satu per satu. -->
                            <?php while ($row = mysqli_fetch_assoc($resultReservasi)): ?>

                                <?php

                                // Mengambil status reservasi dari data yang sedang diproses.
                                $status = $row['status_reservasi'] ?? '';

                                // Memeriksa apakah status reservasi bernilai disetujui.
                                // strtolower mengubah teks menjadi huruf kecil.
                                // trim menghilangkan spasi di awal dan akhir teks.
                                $disetujui = strtolower(trim($status)) === 'disetujui';

                                ?>

                                <!-- Menampilkan satu baris data reservasi. -->
                                <tr>

                                    <!-- Kolom informasi pelanggan dan ID reservasi. -->
                                    <td>

                                        <!-- Menampilkan nama pelanggan.
                                             Jika nama tidak tersedia, menampilkan tanda -. -->
                                        <div class="customer-name">
                                            <?=h($row['nama_penyewa'] ?? '-')?>
                                        </div>

                                        <!-- Menampilkan ID reservasi di bawah nama pelanggan. -->
                                        <div class="reservation-id">
                                            <?=h($row['id_reservasi'])?>
                                        </div>

                                    </td>

                                    <!-- Kolom nama mobil yang digunakan dalam reservasi. -->
                                    <td class="car-name">
                                        <?=h($row['merk_mobil'] ?? '-')?>
                                    </td>

                                    <!-- Kolom status reservasi. -->
                                    <td>

                                        <!-- Menampilkan status dengan class berbeda berdasarkan hasil pemeriksaan. -->
                                        <span class="dashboard-status <?=$disetujui ? 'approved' : 'pending'?>">

                                            <!-- Menampilkan DISETUJUI jika status sesuai,
                                                 dan tanda - jika status lainnya. -->
                                            <?=$disetujui ? 'DISETUJUI' : '-'?>

                                        </span>

                                    </td>

                                </tr>

                            <!-- Mengakhiri perulangan data reservasi. -->
                            <?php endwhile; ?>

                        <!-- Jika tidak ada data reservasi, tampilkan pesan berikut. -->
                        <?php else: ?>

                            <tr>

                                <!-- Menggabungkan tiga kolom untuk menampilkan pesan kosong. -->
                                <td colspan="3" class="dashboard-empty">

                                    Belum ada data reservasi.

                                </td>

                            </tr>

                        <!-- Mengakhiri pemeriksaan ketersediaan data reservasi. -->
                        <?php endif; ?>

                    </tbody>

                </table>

            </div>


            <!-- Link untuk membuka halaman yang menampilkan seluruh data reservasi. -->
            <a href="reservasi.php" class="dashboard-view-all">

                Lihat semua reservasi

                <!-- Menampilkan ikon panah ke kanan. -->
                <i data-lucide="arrow-right"></i>

            </a>

        </div>


    </div>


</div>


<!-- =====================================================
     JAVASCRIPT PEMILIH BULAN
====================================================== -->

<script>

// Membuat fungsi untuk membuka atau menutup popup pemilihan bulan.
// Parameter id berisi ID popup yang ingin ditampilkan.
function toggleMonthPickerDashboard(id) {

    // Mengambil elemen popup berdasarkan ID yang diberikan.
    const target = document.getElementById(id);

    // Memeriksa apakah elemen popup ditemukan.
    if (!target) {
        // Menghentikan fungsi jika popup tidak ditemukan.
        return;
    }

    // Memeriksa apakah popup sedang dalam keadaan terbuka.
    const isOpen = target.classList.contains('active');

    // Mengambil seluruh popup pemilihan bulan yang ada pada halaman.
    document.querySelectorAll('.dashboard-month-popup').forEach(function(popup) {

        // Menutup seluruh popup dengan menghapus class active.
        popup.classList.remove('active');

    });

    // Jika popup sebelumnya belum terbuka, tampilkan popup tersebut.
    if (!isOpen) {
        target.classList.add('active');
    }
}


// Membuat fungsi untuk mengubah tahun pada popup pemilihan bulan.
// Parameter id menentukan popup yang akan diubah.
// Parameter perubahan menentukan jumlah tahun yang ditambahkan atau dikurangi.
function ubahTahunPickerDashboard(id, perubahan) {

    // Mengambil elemen popup berdasarkan ID.
    const popup = document.getElementById(id);

    // Menghentikan fungsi jika popup tidak ditemukan.
    if (!popup) {
        return;
    }

    // Mengambil tahun yang tersimpan pada atribut data-year.
    let tahun = parseInt(popup.dataset.year, 10);

    // Menambahkan atau mengurangi tahun sesuai nilai perubahan.
    tahun += perubahan;

    // Membatasi tahun agar tidak kurang dari 2000 atau lebih dari 2100.
    if (tahun < 2000 || tahun > 2100) {
        return;
    }

    // Memperbarui nilai tahun pada atribut data-year.
    popup.dataset.year = tahun;

    // Mengambil elemen yang menampilkan angka tahun pada popup.
    const labelTahun = popup.querySelector('.dashboard-picker-year');

    // Memeriksa apakah elemen tahun ditemukan.
    if (labelTahun) {

        // Memperbarui tulisan tahun sesuai nilai yang baru.
        labelTahun.textContent = tahun;
    }
}


// Membuat fungsi untuk memilih bulan pada popup.
// Parameter id menentukan popup yang digunakan.
// Parameter bulan berisi nomor bulan yang dipilih.
function pilihBulanDashboard(id, bulan) {

    // Mengambil elemen popup berdasarkan ID.
    const popup = document.getElementById(id);

    // Menghentikan fungsi jika popup tidak ditemukan.
    if (!popup) {
        return;
    }

    // Mengambil tahun yang sedang dipilih dari atribut data-year.
    const tahun = popup.dataset.year;

    // Mengambil nama parameter bulan yang akan dikirim melalui URL.
    const bulanKey = popup.dataset.monthKey;

    // Mengambil nama parameter tahun yang akan dikirim melalui URL.
    const tahunKey = popup.dataset.yearKey;

    // Mengambil seluruh parameter yang saat ini terdapat pada URL.
    const params = new URLSearchParams(window.location.search);

    // Memperbarui parameter bulan sesuai pilihan pengguna.
    // padStart digunakan agar angka bulan selalu memiliki dua digit.
    params.set(bulanKey, String(bulan).padStart(2, '0'));

    // Memperbarui parameter tahun sesuai tahun yang dipilih.
    params.set(tahunKey, tahun);

    // Memperbarui URL berdasarkan parameter yang sudah diubah.
    // Halaman akan dimuat ulang agar data sesuai periode baru.
    window.location.search = params.toString();
}


// Menutup popup jika pengguna mengklik bagian di luar area pemilih bulan.
document.addEventListener('click', function(event) {

    // Memeriksa apakah elemen yang diklik berada di luar pembungkus pemilih bulan.
    if (!event.target.closest('.dashboard-month-picker-wrap')) {

        // Mengambil seluruh popup pemilihan bulan.
        document.querySelectorAll('.dashboard-month-popup').forEach(function(popup) {

            // Menutup popup dengan menghapus class active.
            popup.classList.remove('active');

        });

    }

});


// Menutup popup ketika pengguna menekan tombol Escape pada keyboard.
document.addEventListener('keydown', function(event) {

    // Memeriksa apakah tombol yang ditekan adalah Escape.
    if (event.key === 'Escape') {

        // Mengambil seluruh popup pemilihan bulan.
        document.querySelectorAll('.dashboard-month-popup').forEach(function(popup) {

            // Menutup popup dengan menghapus class active.
            popup.classList.remove('active');

        });

    }

});

</script>


<!-- =====================================================
     JAVASCRIPT GRAFIK
====================================================== -->

<script>

// Menjalankan kode setelah seluruh struktur HTML selesai dimuat.
document.addEventListener('DOMContentLoaded', function () {

    // Mengambil elemen canvas yang digunakan untuk menampilkan grafik penyewaan.
    const canvas = document.getElementById('grafikPenyewaan');

    // Memeriksa apakah elemen canvas tersedia dan library Chart.js berhasil dimuat.
    if (!canvas || typeof Chart === 'undefined') {

        // Menghentikan proses jika salah satu kebutuhan grafik tidak tersedia.
        return;
    }

    // Mengambil data label bulan dari PHP dan mengubahnya menjadi array JavaScript.
    const labels = <?=json_encode($labelGrafik)?>;

    // Mengambil data jumlah transaksi setiap bulan dari PHP.
    // json_encode mengubah array PHP menjadi format JSON yang dapat dibaca JavaScript.
    const values = <?=json_encode($dataGrafik)?>;

    // Membuat grafik baru menggunakan library Chart.js.
    new Chart(canvas, {

        // Menentukan jenis grafik yang digunakan, yaitu grafik garis.
        type: 'line',

        // Menentukan data yang akan ditampilkan pada grafik.
        data: {

            // Menggunakan nama bulan sebagai label pada sumbu horizontal.
            labels: labels,

            // Menentukan kumpulan data yang akan ditampilkan pada grafik.
            datasets: [{

                // Menentukan nama data pada grafik.
                label: 'Jumlah Penyewaan',

                // Mengambil nilai jumlah transaksi setiap bulan.
                data: values,

                // Menentukan warna garis grafik.
                borderColor: '#F9B17A',

                // Menentukan warna area di bawah garis grafik.
                backgroundColor: 'rgba(249,177,122,0.12)',

                // Menentukan ketebalan garis grafik.
                borderWidth: 2.5,

                // Menentukan warna titik pada setiap data.
                pointBackgroundColor: '#F9B17A',

                // Menentukan warna garis tepi titik data.
                pointBorderColor: '#2D3250',

                // Menentukan ketebalan garis tepi titik data.
                pointBorderWidth: 2,

                // Menentukan ukuran titik data pada grafik.
                pointRadius: 4,

                // Menentukan ukuran titik ketika kursor diarahkan ke titik tersebut.
                pointHoverRadius: 6,

                // Mengatur tingkat kelengkungan garis grafik.
                tension: 0.35,

                // Mengaktifkan warna area di bawah garis grafik.
                fill: true

            }]

        },

        // Mengatur tampilan dan perilaku grafik.
        options: {

            // Mengaktifkan penyesuaian ukuran grafik mengikuti area pembungkusnya.
            responsive: true,

            // Menonaktifkan rasio ukuran bawaan agar tinggi mengikuti CSS.
            maintainAspectRatio: false,

            // Mengatur perilaku interaksi ketika pengguna mengarahkan kursor ke grafik.
            interaction: {

                // Menonaktifkan kebutuhan kursor tepat berada pada titik data.
                intersect: false,

                // Menampilkan informasi berdasarkan posisi indeks data.
                mode: 'index'

            },

            // Mengatur tampilan tambahan seperti legenda dan tooltip.
            plugins: {

                // Mengatur legenda grafik.
                legend: {

                    // Menyembunyikan legenda grafik.
                    display: false

                },

                // Mengatur tampilan informasi ketika kursor diarahkan ke grafik.
                tooltip: {

                    // Mengatur warna latar belakang tooltip.
                    backgroundColor: '#2D3250',

                    // Mengatur warna judul tooltip.
                    titleColor: '#FFFFFF',

                    // Mengatur warna isi tooltip.
                    bodyColor: '#FFFFFF',

                    // Mengatur jarak isi tooltip dengan batasnya.
                    padding: 11,

                    // Menyembunyikan kotak warna penanda data pada tooltip.
                    displayColors: false,

                    // Mengatur format teks yang ditampilkan pada tooltip.
                    callbacks: {

                        // Mengubah label tooltip agar menampilkan jumlah penyewaan.
                        label: function(context) {

                            // Mengambil nilai sumbu Y dan menambahkan keterangan penyewaan.
                            return context.parsed.y + ' penyewaan';

                        }

                    }

                }

            },

            // Mengatur tampilan kedua sumbu grafik.
            scales: {

                // Mengatur sumbu horizontal yang menampilkan nama bulan.
                x: {

                    // Menyembunyikan garis kisi pada sumbu horizontal.
                    grid: {

                        display: false

                    },

                    // Mengatur tampilan tulisan bulan.
                    ticks: {

                        // Menentukan warna tulisan bulan.
                        color: '#A7ABC0',

                        // Mengatur ukuran tulisan bulan.
                        font: {

                            size: 10

                        }

                    },

                    // Menyembunyikan garis batas sumbu horizontal.
                    border: {

                        display: false

                    }

                },

                // Mengatur sumbu vertikal yang menampilkan jumlah penyewaan.
                y: {

                    // Memulai skala grafik dari angka 0.
                    beginAtZero: true,

                    // Mengatur tampilan angka pada sumbu vertikal.
                    ticks: {

                        // Menggunakan angka bulat tanpa angka desimal.
                        precision: 0,

                        // Menentukan warna tulisan angka.
                        color: '#A7ABC0',

                        // Mengatur ukuran tulisan angka.
                        font: {

                            size: 10

                        }

                    },

                    // Mengatur garis kisi pada sumbu vertikal.
                    grid: {

                        // Memberikan warna garis kisi dengan transparansi.
                        color: 'rgba(255,255,255,0.07)'

                    },

                    // Menyembunyikan garis batas sumbu vertikal.
                    border: {

                        display: false

                    }

                }

            }

        }

    });

});

</script>


<?php

// ------------------------------------------------------
// MENUTUP HALAMAN
// ------------------------------------------------------

// Memanggil fungsi endPage untuk menutup struktur halaman yang sebelumnya
// telah dibuka menggunakan fungsi beginPage().
endPage();

?>