<?php
// HELPER MODUL: file ini berisi fungsi-fungsi umum yang digunakan oleh beberapa halaman modul ONE RENT.
// Fungsi di dalam file ini membantu proses keamanan, pengolahan database, validasi tanggal, notifikasi, dan tampilan halaman.

// Mengatur zona waktu menjadi Asia/Jakarta agar tanggal dan waktu yang digunakan sistem sesuai dengan WIB.
date_default_timezone_set('Asia/Jakarta');

// Memanggil file autentikasi agar setiap halaman yang menggunakan helper ini tetap melewati pemeriksaan login.
require_once __DIR__ . '/auth.php';

// Memanggil file koneksi agar fungsi-fungsi di helper dapat menggunakan koneksi database.
require_once __DIR__ . '/koneksi.php';


// Membuat fungsi h untuk mengamankan teks sebelum ditampilkan pada halaman HTML.
function h($v)
{
    // Mengubah nilai yang diterima menjadi string agar dapat diproses oleh htmlspecialchars.
    // Jika nilainya null, nilai tersebut akan dianggap sebagai string kosong.
    // ENT_QUOTES digunakan agar tanda kutip satu dan kutip dua ikut diamankan.
    // UTF-8 digunakan sebagai standar pengkodean karakter.
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}


// Membuat fungsi untuk mendapatkan tanggal hari ini.
function todayDate()
{
    // Mengembalikan tanggal saat ini dengan format tahun-bulan-tanggal.
    // Contoh hasil: 2026-12-02.
    return date('Y-m-d');
}


// Membuat fungsi untuk memeriksa apakah sebuah nilai merupakan tanggal yang valid.
function isValidDate($value)
{
    // Memeriksa apakah nilai yang diterima berupa string dan mengikuti pola YYYY-MM-DD.
    // Jika salah satu syarat tidak terpenuhi, fungsi langsung mengembalikan false.
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }

    // Mengubah teks tanggal menjadi objek DateTime berdasarkan format tahun-bulan-tanggal.
    // Tanda ! digunakan agar bagian waktu diatur ke nilai awal.
    $d = DateTime::createFromFormat('!Y-m-d', $value);

    // Mengambil informasi kesalahan atau peringatan yang muncul saat tanggal dibuat.
    $errors = DateTime::getLastErrors();

    // Mengembalikan true hanya jika tanggal berhasil dibuat, tidak memiliki kesalahan,
    // dan hasil formatnya sama persis dengan nilai tanggal yang dimasukkan.
    return $d &&
        (!$errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) &&
        $d->format('Y-m-d') === $value;
}


// Membuat fungsi untuk menghasilkan ID berikutnya secara otomatis.
function nextId($conn, $table, $column, $prefix)
{
    // Menentukan daftar tabel dan kolom ID yang diperbolehkan untuk proses pembuatan ID otomatis.
    // Daftar ini membatasi tabel dan kolom yang dapat digunakan oleh fungsi.
    $allowed = [
        // Tabel reservasi menggunakan kolom id_reservasi.
        'reservasi'     => 'id_reservasi',

        // Tabel transaksi sewa menggunakan kolom id_transaksi.
        'transaksisewa' => 'id_transaksi',

        // Tabel pembayaran menggunakan kolom id_pembayaran.
        'pembayaran'    => 'id_pembayaran',

        // Tabel pengembalian menggunakan kolom id_pengembalian.
        'pengembalian'  => 'id_pengembalian',

        // Tabel denda menggunakan kolom id_denda.
        'denda'         => 'id_denda'
    ];

    // Memastikan nama tabel dan kolom yang dikirim sesuai dengan daftar yang diizinkan.
    // Jika tidak sesuai, proses dihentikan dengan menampilkan pesan kesalahan.
    if (!isset($allowed[$table]) || $allowed[$table] !== $column) {
        throw new Exception('Kolom ID tidak valid.');
    }

    // Menyiapkan query untuk mencari ID terakhir berdasarkan awalan yang diberikan.
    // CONCAT digunakan untuk mencocokkan ID yang diawali dengan prefix.
    // SUBSTRING digunakan untuk mengambil bagian angka dari ID.
    // CAST mengubah bagian angka menjadi angka agar dapat diurutkan secara numerik.
    // LIMIT 1 membatasi hasil hanya pada satu ID dengan nomor terbesar.
    $sql = "SELECT `$column` FROM `$table`
            WHERE `$column` LIKE CONCAT(?, '%')
            ORDER BY CAST(SUBSTRING(`$column`, ?) AS UNSIGNED) DESC
            LIMIT 1";

    // Menyiapkan query menggunakan prepared statement agar parameter dapat diikat secara aman.
    $stmt = mysqli_prepare($conn, $sql);

    // Memeriksa apakah query berhasil disiapkan.
    // Jika gagal, fungsi menghentikan proses dan mengirimkan pesan kesalahan.
    if (!$stmt) {
        throw new Exception('Gagal menyiapkan nomor ID.');
    }

    // Menghitung posisi awal angka pada ID berdasarkan panjang prefix ditambah satu karakter.
    // Contohnya, prefix PNY memiliki panjang 3 sehingga angka dimulai dari posisi ke-4.
    $offset = strlen($prefix) + 1;

    // Mengikat parameter prefix dengan tipe string dan offset dengan tipe integer.
    mysqli_stmt_bind_param($stmt, 'si', $prefix, $offset);

    // Menjalankan query yang sudah disiapkan dan diberi parameter.
    mysqli_stmt_execute($stmt);

    // Mengambil hasil query dalam bentuk result set.
    $result = mysqli_stmt_get_result($stmt);

    // Mengambil satu baris hasil query sebagai array asosiatif.
    // Jika hasil query tidak tersedia, nilai $last diisi null.
    $last = $result ? mysqli_fetch_assoc($result) : null;

    // Menutup prepared statement setelah proses pengambilan data selesai.
    mysqli_stmt_close($stmt);

    // Memeriksa apakah ID sebelumnya ditemukan.
    // Jika ditemukan, bagian angka pada ID terakhir diambil lalu ditambah satu.
    // Jika belum ada ID, nomor awal yang digunakan adalah 1.
    $number = $last
        ? (int)substr($last[$column], strlen($prefix)) + 1
        : 1;

    // Menggabungkan prefix dengan nomor urut yang sudah diisi nol di bagian depan.
    // str_pad membuat nomor memiliki panjang minimal tiga digit.
    // Contohnya, PNY1 akan menjadi PNY001.
    return $prefix . str_pad((string)$number, 3, '0', STR_PAD_LEFT);
}


// Membuat fungsi untuk menyimpan notifikasi sementara ke dalam session.
function flashMessage($type, $message)
{
    // Menyimpan jenis notifikasi, misalnya success atau error, ke session.
    $_SESSION['flash_type'] = $type;

    // Menyimpan isi pesan notifikasi ke session agar dapat ditampilkan pada halaman berikutnya.
    $_SESSION['flash_message'] = $message;
}


// Membuat fungsi untuk mengambil notifikasi yang sebelumnya disimpan dalam session.
function getFlash()
{
    // Mengumpulkan jenis dan isi notifikasi ke dalam sebuah array.
    // Operator ?? digunakan agar nilai kosong diberikan jika session belum memiliki data.
    $data = [
        $_SESSION['flash_type'] ?? '',
        $_SESSION['flash_message'] ?? ''
    ];

    // Menghapus kedua data notifikasi dari session setelah diambil.
    // Dengan begitu, notifikasi hanya ditampilkan satu kali.
    unset($_SESSION['flash_type'], $_SESSION['flash_message']);

    // Mengembalikan data notifikasi agar dapat digunakan oleh halaman pemanggil.
    return $data;
}


// Membuat fungsi untuk menjalankan query INSERT, UPDATE, atau DELETE menggunakan prepared statement.
function runStmt($conn, $sql, $types = '', $params = [])
{
    // Menyiapkan query SQL menggunakan koneksi database dan perintah yang diterima.
    $stmt = mysqli_prepare($conn, $sql);

    // Memeriksa apakah query berhasil disiapkan.
    // Jika gagal, pesan kesalahan dari MySQL akan dikirim melalui Exception.
    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    // Memeriksa apakah query memiliki tipe parameter yang harus diikat.
    if ($types !== '') {
        // Membuat array awal yang berisi informasi tipe data parameter.
        $bind = [$types];

        // Mengambil setiap parameter yang dikirim untuk dimasukkan ke dalam proses bind_param.
        // Tanda & digunakan agar nilai parameter dapat diteruskan sebagai referensi.
        foreach ($params as $key => &$value) {
            // Menambahkan setiap parameter ke dalam array pengikat parameter.
            $bind[] = &$value;
        }

        // Memanggil bind_param secara dinamis sesuai jumlah dan tipe parameter yang diterima.
        call_user_func_array([$stmt, 'bind_param'], $bind);

        // Menghapus referensi variabel perulangan setelah proses pengikatan selesai.
        unset($value);
    }

    // Menjalankan query yang sudah disiapkan dan diberi parameter.
    if (!mysqli_stmt_execute($stmt)) {
        // Mengambil pesan kesalahan jika query gagal dijalankan.
        $error = mysqli_stmt_error($stmt);

        // Menutup prepared statement sebelum mengirimkan kesalahan.
        mysqli_stmt_close($stmt);

        // Menghentikan proses dan mengirimkan informasi kesalahan.
        throw new Exception($error);
    }

    // Mengambil jumlah baris data yang berhasil terpengaruh oleh query.
    // Contohnya, jumlah data yang ditambahkan, diubah, atau dihapus.
    $affected = mysqli_stmt_affected_rows($stmt);

    // Menutup prepared statement setelah query berhasil dijalankan.
    mysqli_stmt_close($stmt);

    // Mengembalikan jumlah baris yang terpengaruh agar dapat diperiksa oleh halaman pemanggil.
    return $affected;
}


// Membuat fungsi untuk menjalankan query biasa dan mengambil satu baris data.
function one($conn, $sql)
{
    // Menjalankan query SQL menggunakan koneksi database.
    $result = mysqli_query($conn, $sql);

    // Memeriksa apakah query berhasil dijalankan.
    // Jika gagal, pesan kesalahan database akan dikirim melalui Exception.
    if (!$result) {
        throw new Exception(mysqli_error($conn));
    }

    // Mengambil satu baris hasil query dalam bentuk array asosiatif.
    return mysqli_fetch_assoc($result);
}


// Membuat fungsi untuk mengambil satu baris data menggunakan prepared statement.
function oneParam($conn, $sql, $types, $params)
{
    // Menyiapkan query SQL agar parameter dapat diikat secara terpisah.
    $stmt = mysqli_prepare($conn, $sql);

    // Memeriksa apakah query berhasil disiapkan.
    if (!$stmt) {
        // Jika gagal, fungsi mengirimkan pesan kesalahan dari database.
        throw new Exception(mysqli_error($conn));
    }

    // Membuat array yang berisi tipe data parameter sebagai elemen pertama.
    $bind = [$types];

    // Mengulang seluruh parameter yang dikirim ke fungsi.
    foreach ($params as $key => &$value) {
        // Memasukkan setiap nilai parameter ke dalam array pengikat.
        $bind[] = &$value;
    }

    // Mengikat seluruh parameter ke prepared statement sesuai tipe datanya.
    call_user_func_array([$stmt, 'bind_param'], $bind);

    // Menghapus referensi variabel perulangan setelah parameter selesai diikat.
    unset($value);

    // Menjalankan query yang sudah disiapkan.
    if (!mysqli_stmt_execute($stmt)) {
        // Mengambil pesan kesalahan apabila query gagal dijalankan.
        $error = mysqli_stmt_error($stmt);

        // Menutup prepared statement sebelum proses dihentikan.
        mysqli_stmt_close($stmt);

        // Mengirimkan pesan kesalahan agar dapat ditangani oleh bagian program lain.
        throw new Exception($error);
    }

    // Mengambil hasil query dari prepared statement.
    $result = mysqli_stmt_get_result($stmt);

    // Mengambil satu baris data dalam bentuk array asosiatif.
    // Jika hasil tidak tersedia, nilai yang dikembalikan adalah null.
    $row = $result ? mysqli_fetch_assoc($result) : null;

    // Menutup prepared statement setelah data berhasil diambil.
    mysqli_stmt_close($stmt);

    // Mengembalikan satu baris data kepada bagian program yang memanggil fungsi.
    return $row;
}


// Membuat fungsi untuk mengambil seluruh baris data dari hasil query.
function rows($conn, $sql)
{
    // Menjalankan query SQL menggunakan koneksi database.
    $result = mysqli_query($conn, $sql);

    // Memeriksa apakah query berhasil dijalankan.
    if (!$result) {
        // Jika query gagal, kirimkan pesan kesalahan database.
        throw new Exception(mysqli_error($conn));
    }

    // Mengambil seluruh baris hasil query dalam bentuk array asosiatif.
    // MYSQLI_ASSOC membuat setiap nilai dapat diakses menggunakan nama kolom.
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Membuat fungsi untuk menampilkan kerangka halaman pada setiap modul ONE RENT.
// Parameter $title digunakan untuk judul halaman.
// Parameter $subtitle digunakan untuk deskripsi singkat halaman.
// Parameter $active digunakan untuk menentukan menu sidebar yang sedang aktif.
function beginPage($title, $subtitle, $active)
{
    // Mengambil variabel koneksi database dari ruang lingkup global.
    // Dengan global, fungsi ini dapat menggunakan koneksi yang dibuat di koneksi.php.
    global $conn;

    // Mengambil nama admin dari session.
    // Jika nama admin belum tersedia, sistem menggunakan teks Administrator.
    $admin = $_SESSION['nama_admin'] ?? 'Administrator';

    // Membuat daftar menu utama yang akan ditampilkan pada sidebar.
    // Setiap elemen berisi nama file tujuan, nama ikon, teks menu, dan identitas menu.
    $menu = [
        // Menu untuk membuka halaman dashboard.
        ['dashboard.php', 'layout-dashboard', 'Dashboard', 'dashboard'],

        // Menu untuk membuka halaman pengelolaan data mobil.
        ['mobil.php', 'car-front', 'Data Mobil', 'mobil'],

        // Menu untuk membuka halaman pengelolaan data pelanggan.
        ['pelanggan.php', 'users', 'Data Pelanggan', 'pelanggan'],

        // Menu untuk membuka halaman pengelolaan reservasi.
        ['reservasi.php', 'calendar-check', 'Reservasi', 'reservasi'],

        // Menu untuk membuka halaman pengelolaan transaksi sewa.
        ['transaksi.php', 'clipboard-list', 'Transaksi Sewa', 'transaksi'],

        // Menu untuk membuka halaman pengelolaan pembayaran.
        ['pembayaran.php', 'wallet', 'Pembayaran', 'pembayaran'],

        // Menu untuk membuka halaman pengelolaan pengembalian mobil.
        ['pengembalian.php', 'undo-2', 'Pengembalian', 'pengembalian'],

        // Menu untuk membuka halaman pengelolaan denda.
        ['denda.php', 'receipt', 'Denda', 'denda']
    ];

    // Mengirimkan bagian awal dokumen HTML ke browser.
    // Tag doctype memberi tahu browser bahwa dokumen menggunakan standar HTML5.
    // Atribut lang="id" menunjukkan bahwa bahasa utama halaman adalah bahasa Indonesia.
    // Bagian head berisi informasi halaman, pengaturan tampilan, dan judul tab browser.
    echo '<!DOCTYPE html
    ><html lang="id">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . h($title) . ' - ONE RENT</title>';

    // Memanggil file CSS utama agar halaman menggunakan desain yang sama dengan halaman lainnya.
    // Google Fonts digunakan untuk memuat jenis huruf Outfit.
    // Lucide digunakan untuk menampilkan ikon pada menu dan tombol.
    echo '<link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>';

    // Membuka tag style untuk menambahkan aturan CSS khusus halaman modul.
    echo '<style>

    /* Mengatur jarak bagian konten utama dari sisi halaman. */
    .module-content{
        padding:28px 30px
    }

    /* Mengatur susunan judul halaman dan tombol atau elemen pendukung di bagian pengantar modul. */
    .module-intro{
        display:flex;
        justify-content:space-between;
        align-items:center;
        gap:15px;
        margin-bottom:20px
    }

    /* Mengatur ukuran dan ketebalan tulisan judul pada bagian pengantar modul. */
    .module-intro h2 {
        font-size:22px;
        font-weight:650
    }

    /* Mengatur warna, ukuran, dan jarak atas teks deskripsi pada pengantar modul. */
    .module-intro p{
        color:var(--muted);
        font-size:12px;
        margin-top:5px;
    }

    /* Mengatur tampilan umum tombol utama, tombol sekunder, dan tombol berbahaya. */
    .primary-btn, .secondary-btn, .danger-btn{
        border:0;
        border-radius:7px;
        padding:9px 13px;
        font:600 12px Outfit;
        cursor:pointer;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
        gap:7px;
    }

    /* Mengatur warna latar dan warna teks tombol utama. */
    .primary-btn{
        background:var(--peach);
        color:var(--navy)
    }

    /* Mengatur tampilan tombol sekunder dengan latar transparan dan garis tepi. */
    .secondary-btn{
        background:transparent;
        color:#fff;
        border:1px solid var(--border)
    }

    /* Mengatur tampilan tombol untuk tindakan yang bersifat berbahaya, seperti menghapus data. */
    .danger-btn{
        background:#D9534F;
        color:#fff
    }

    /* Mengatur posisi dan lebar bagian pencarian pada modul. */
    .module-search {
        position: relative;
        display: block;
        width: 260px;
        flex-shrink: 0;
    }

    /* Mengatur ukuran dan posisi input pada bagian pencarian. */
    .module-search input {
        display: block;
        width: 100%;
        min-width: 0 !important;
        box-sizing: border-box;
        padding: 11px 12px 11px 38px !important;
    }

    /* Mengatur posisi ikon pencarian agar berada di dalam area input. */
    .module-search svg {
        position: absolute;
        left: 13px;
        top: 50%;
        transform: translateY(-50%);
        width: 16px;
        height: 16px;
        color: var(--secondary);
        pointer-events: none;
        z-index: 1;
        flex-shrink: 0;
    }

    /* Mengatur tampilan panel yang menjadi wadah konten pada halaman modul. */
    .module-panel{
            background:var(--card);
            border:1px solid var(--border);
            border-radius:11px;
            padding:22px;
            margin-bottom:22px
        }

    /* Mengatur susunan elemen toolbar agar berada di sisi kiri dan kanan. */
    .module-toolbar{
        display:flex;
        justify-content:space-between;
        align-items:center;
        gap:12px;
        margin-bottom:18px
    }

    /* Mengatur ukuran tulisan judul pada toolbar. */
    .module-toolbar h3{
        font-size:15px;
    }

    /* Mengatur jarak atas dan ukuran tulisan keterangan pada toolbar. */
    .module-toolbar .muted {
        margin-top: 6px;
        font-size: 12px;
    }

    /* Mengatur tampilan input, pilihan select, dan textarea pada toolbar maupun formulir modul. */
    .module-toolbar input, .module-toolbar select, .module-form input, .module-form select, .module-form textarea{
        background:var(--navy);
        color:#fff;
        border:1px solid var(--border);
        border-radius:7px;
        padding:11px 12px;
        font:12px Outfit;
        outline:none
    }

    /* Mengatur lebar minimal input yang terdapat pada toolbar. */
    .module-toolbar input{
        min-width:220px
    }

    /* Mengatur formulir agar memiliki dua kolom dengan jarak antar-elemen. */
    .module-form{
        display:grid;
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:16px
    }

    /* Mengatur label formulir agar label dan kolom input tersusun secara vertikal. */
    .module-form label{
        display:flex;
        flex-direction:column;
        gap:6px;
        color:var(--muted);
        font-size:12px
    }

    /* Membuat input, select, dan textarea memenuhi lebar kolom formulir. */
    .module-form input,
    .module-form select,
    .module-form textarea{
        width:100%
    }

    /* Mengatur tinggi minimal textarea dan mengizinkan pengguna mengubah tinggi kolom teks. */
    .module-form textarea{
        min-height:75px;
        resize:vertical
    }

    /* Mengatur posisi tombol aksi formulir agar berada di sisi kanan pada baris tersendiri. */
    .form-actions{
        grid-column:1/-1;
        display:flex;
        justify-content:flex-end;
        gap:10px;
        margin-top:5px
    }

    /* Mengaktifkan scroll horizontal jika tabel memiliki lebar melebihi area konten. */
    .module-table{
        overflow-x:auto
    }

    /* Menentukan lebar minimal tabel agar kolom tidak terlalu sempit. */
    .module-table table{
        min-width:760px
    }

    /* Mengatur warna latar dan warna teks pada bagian judul kolom tabel. */
    .module-table th{
        background:var(--navy);
        color:var(--muted)
    }

    /* Mengatur jarak dalam sel judul dan isi tabel. */
    .module-table td,
    .module-table th{
        padding:13px 12px
    }

    /* Memberikan garis pemisah pada bagian bawah setiap sel isi tabel. */
    .module-table td{
        border-bottom:1px solid var(--border)
    }

    /* Mengatur susunan tombol aksi pada setiap baris tabel. */
    .inline-actions{
        display:flex;
        gap:6px
    }

    /* Mengatur tampilan tombol aksi yang berada di dalam tabel. */
    .inline-actions button{
        background:var(--navy);
        border:1px solid var(--border);
        color:#fff;
        padding:7px 9px;
        border-radius:6px;
        cursor:pointer;
        font:11px Outfit
    }

    /* Mengatur warna teks pada elemen dengan class del di dalam inline-actions. */
    .inline-actions 
    .del{
        color:#F08080
    }

    /* Mengatur tampilan umum kotak notifikasi pada halaman modul. */
    .module-alert{
        padding:13px 16px;
        border-radius:8px;
        margin-bottom:18px;
        font-size:12px
    }

    /* Mengatur warna latar dan teks untuk notifikasi yang menunjukkan proses berhasil. */
    .module-alert.success{
        background:rgba(85,184,137,.12);
        color:#70D0A3
    }

    /* Mengatur warna latar dan teks untuk notifikasi yang menunjukkan kesalahan. */
    .module-alert.error{
        background:rgba(217,83,79,.12);
        color:#F08080
    }

    /* Mengatur tampilan status berhasil agar mudah dibedakan dari status lainnya. */
    .status.success {
        background: rgba(85,184,137,.15) !important;
        color: #55B889 !important;
        border: 1px solid rgba(85,184,137,.25) !important;
    }

    /* Mengatur bentuk sudut dan jarak dalam pada label status. */
    .status {
    border-radius: 15px !important;
    padding: 5px 9px;
    }

    /* Mengatur warna teks untuk elemen yang menggunakan class muted. */
    .muted{
        color:var(--muted)
    }

    /* Memberikan jarak bawah pada wadah formulir modul. */
    .module-form-wrap{
        margin-bottom:22px
    }

    /* Mengatur jarak bawah dan ukuran judul pada wadah formulir. */
    .module-form-wrap h3{
        margin-bottom:18px;
        font-size:15px}.empty-row{text-align:center;
        color:var(--muted);
        padding:25px
    }

    /* Mengatur warna tulisan pada bagian deskripsi brand di sidebar. */
    .sidebar.brand p{
        color:var(--secondary);
    }

    /* Mencegah tombol pembuka menu mengecil ketika ruang tampilan terbatas. */
    .menu-toggle{
        flex-shrink:0
    }

    /* Mengatur jarak antar-elemen pada bagian topbar. */
    .topbar{
        gap:14px
    }

    /* Membuat bagian judul halaman dapat menggunakan ruang yang tersedia. */
    .page-heading{
        flex:1
    }

    /* Menerapkan penyesuaian tampilan ketika lebar layar maksimal 768 piksel. */
    @media(max-width:768px){

        /* Mengurangi jarak tepi konten pada layar yang lebih kecil. */
        .module-content{padding:18px 15px}

        /* Mengubah susunan pengantar modul agar elemen dimulai dari sisi atas. */
        .module-intro{align-items:flex-start;

        /* Membuat kolom pencarian memenuhi lebar area yang tersedia pada layar kecil. */
        .module-search {
    width: 100%;
}

        /* Mengubah susunan elemen pengantar modul menjadi vertikal. */
        flex-direction:column

    }

    /* Mengubah susunan toolbar menjadi vertikal agar lebih mudah digunakan pada layar kecil. */
    .module-toolbar{
        align-items:stretch;
        flex-direction:column
    }

    /* Membuat input toolbar memenuhi lebar wadah dan menghapus batas lebar minimal. */
    .module-toolbar input{
        width:100%;
        min-width:0
    }

    /* Mengubah formulir menjadi satu kolom pada layar kecil. */
    .module-form{
        grid-template-columns:1fr
    }

    /* Mengatur tombol aksi formulir agar hanya menggunakan satu kolom. */
    .form-actions{
        grid-column:1
    }

    /* Mengurangi jarak dalam panel agar konten lebih sesuai dengan layar kecil. */
    .module-panel{
        padding:16px
    }

    }

    /* Menutup bagian CSS khusus halaman modul. */
    </style></head><body><div class="container">';

    // Membuat bagian sidebar yang berisi identitas ONE RENT dan menu navigasi utama.
    // Elemen aside digunakan untuk menampung bagian navigasi samping halaman.
    // Class sidebar digunakan untuk menerapkan desain sidebar dari CSS.
    // ID sidebar digunakan oleh JavaScript untuk membuka atau menutup sidebar pada tampilan kecil.
    echo '<aside class="sidebar" id="sidebar"><div class="brand"><div class="brand-icon"><i data-lucide="car-front"></i></div><div><h2>ONE RENT</h2><p>CAR RENTAL MANAGEMENT</p></div></div><div class="menu-title">MENU UTAMA</div><nav class="menu">';

    // Melakukan perulangan untuk menampilkan setiap menu yang sudah disimpan pada array $menu.
    foreach ($menu as $item) {

        // Memeriksa apakah identitas menu saat ini sama dengan menu aktif yang dikirim ke fungsi.
        // Jika sama, class active ditambahkan agar menu tersebut memiliki tampilan aktif.
        // Jika berbeda, menu hanya menggunakan class menu-item.
        $cls = $active === $item[3] ? 'menu-item active' : 'menu-item';

        // Membuat tautan menu berdasarkan data pada array $menu.
        // h() digunakan untuk mengamankan nama file, ikon, dan teks menu sebelum ditampilkan.
        echo '<a href="' . h($item[0]) . '" class="' . $cls . '"><i data-lucide="' . h($item[1]) . '"></i>' . h($item[2]) . '</a>';
    }

    // Menutup bagian navigasi menu utama dan menampilkan bagian pengaturan.
    // Menu Profil Admin juga diberi class active jika halaman yang sedang dibuka adalah profil.
    echo '</nav><div class="menu-title">PENGATURAN</div><nav class="menu"><a href="profil.php" class="menu-item' . ($active === 'profil' ? ' active' : '') . '"><i data-lucide="settings"></i>Profil Admin</a></nav>';

    // Menampilkan bagian bawah sidebar yang berisi identitas admin dan tombol keluar.
    // strtoupper mengubah huruf pertama nama admin menjadi huruf kapital.
    // substr mengambil satu karakter pertama dari nama admin untuk ditampilkan sebagai avatar.
    // h() mengamankan nama admin sebelum ditampilkan ke halaman.
    echo '<div class="sidebar-bottom"><div class="admin-mini"><div class="avatar">' . h(strtoupper(substr($admin, 0, 1))) . '</div><div><strong>' . h($admin) . '</strong><small>Admin</small></div></div><a href="logout.php" class="logout"><i data-lucide="log-out"></i>Keluar</a></div></aside>';

    // Membuka area konten utama halaman dan menampilkan bagian header atau topbar.
    // Tombol menu menggunakan JavaScript untuk menambahkan atau menghapus class show pada sidebar.
    // Judul dan deskripsi halaman diambil dari parameter fungsi dan diamankan menggunakan h().
    echo '<main class="main-content"><header class="topbar"><button class="menu-toggle" onclick="document.getElementById(\'sidebar\').classList.toggle(\'show\')"><i data-lucide="menu"></i></button><div class="page-heading"><h2>' . h($title) . '</h2><p>' . h($subtitle) . '</p></div></header><section class="module-content">';

    // Mengambil jenis dan isi notifikasi dari session melalui fungsi getFlash().
    // Kedua nilai tersebut disimpan ke variabel $type dan $message.
    [$type, $message] = getFlash();

    // Memeriksa apakah terdapat isi pesan notifikasi yang perlu ditampilkan.
    if ($message) {

        // Menampilkan kotak notifikasi dengan class berdasarkan jenis pesan.
        // h() digunakan untuk mengamankan jenis dan isi pesan sebelum dimasukkan ke HTML.
        echo '<div class="module-alert ' . h($type) . '">' . h($message) . '</div>';
    }


    // Memeriksa transaksi yang sudah melewati tanggal selesai tetapi belum tercatat pengembaliannya.
    // Peringatan ini ditampilkan secara otomatis pada halaman modul.
    try {

        // Memastikan koneksi database tersedia dan merupakan objek MySQLi sebelum query dijalankan.
        if (isset($conn) && $conn instanceof mysqli) {

            // Menyiapkan query untuk mencari transaksi yang terlambat dikembalikan.
            // Data diambil dari tabel transaksi, reservasi, pelanggan, mobil, dan pengembalian.
            // DATEDIFF menghitung selisih hari antara tanggal saat ini dan tanggal selesai sewa.
            $sqlOverdue = "SELECT t.id_transaksi, t.tanggal_selesai, COALESCE(r.snapshot_nama_penyewa,p.nama_penyewa) AS nama_penyewa, COALESCE(r.snapshot_merk_mobil,m.merk_mobil) AS merk_mobil, DATEDIFF(CURDATE(), t.tanggal_selesai) AS hari_terlambat
                FROM transaksisewa t
                JOIN reservasi r ON r.id_reservasi = t.id_reservasi
                JOIN penyewa p ON p.id_penyewa = r.id_penyewa
                JOIN mobil m ON m.id_mobil = r.id_mobil
                LEFT JOIN pengembalian k ON k.id_transaksi = t.id_transaksi
                WHERE k.id_pengembalian IS NULL AND t.tanggal_selesai < CURDATE()
                ORDER BY t.tanggal_selesai ASC";

            // Menjalankan query untuk mendapatkan daftar transaksi yang terlambat.
            $overdueResult = mysqli_query($conn, $sqlOverdue);

            // Memeriksa apakah query berhasil dan menghasilkan setidaknya satu data transaksi terlambat.
            if ($overdueResult && mysqli_num_rows($overdueResult) > 0) {

                // Menampilkan kotak peringatan bahwa terdapat pengembalian mobil yang terlambat.
                echo '<div class="module-alert error overdue-alert"><strong>⚠ Peringatan pengembalian terlambat</strong><div style="margin-top:8px">';

                // Mengulang setiap baris data transaksi terlambat yang diperoleh dari database.
                while ($late = mysqli_fetch_assoc($overdueResult)) {

                    // Menampilkan nama pelanggan, merek mobil, ID transaksi, tanggal batas pengembalian,
                    // dan jumlah hari keterlambatan.
                    // Seluruh data teks diamankan menggunakan h() sebelum ditampilkan.
                    // Nilai hari keterlambatan diubah menjadi integer agar ditampilkan sebagai angka.
                    // Tautan Catat pengembalian mengarahkan admin ke halaman pengembalian.php.
                    echo '<div style="padding:5px 0;border-top:1px solid rgba(240,128,128,.2)">'
                        . '<strong>' . h($late['nama_penyewa']) . '</strong> — ' . h($late['merk_mobil'])
                        . ' | Transaksi ' . h($late['id_transaksi'])
                        . ' | Batas: ' . h($late['tanggal_selesai'])
                        . ' | Terlambat <strong>' . (int)$late['hari_terlambat'] . ' hari</strong>'
                        . ' — <a href="pengembalian.php" style="color:inherit;text-decoration:underline">Catat pengembalian</a></div>';
                }

                // Menutup elemen HTML bagian isi peringatan setelah seluruh transaksi ditampilkan.
                echo '</div></div>';
            }

            // Memeriksa apakah hasil query tersedia sebelum membebaskan memori hasil query.
            if ($overdueResult) {

                // Membebaskan memori yang digunakan untuk menyimpan hasil query.
                mysqli_free_result($overdueResult);
            }
        }

    // Menangkap kesalahan yang mungkin terjadi saat proses pemeriksaan transaksi terlambat.
    } catch (Throwable $e) {

        // Menyimpan informasi kesalahan ke log server.
        // Kesalahan pada bagian peringatan tidak akan menghentikan proses pemuatan halaman utama.
        error_log('ONE RENT overdue notice: ' . $e->getMessage());
    }
}
// Membuat fungsi untuk menutup struktur halaman modul yang sebelumnya dibuka oleh beginPage().
function endPage()
{
    // Menampilkan bagian penutup konten halaman, footer, dan elemen script JavaScript.
    // date('Y') digunakan agar tahun pada footer mengikuti tahun saat ini secara otomatis.
    echo '</section><footer>© ' . date('Y') . ' ONE RENT - Car Rental Management</footer></main></div><script>

    // Mengambil seluruh elemen yang memiliki class module-alert, alert-message, atau customer-alert.
    // forEach digunakan untuk menjalankan proses yang sama pada setiap elemen notifikasi.
    document.querySelectorAll(".module-alert, .alert-message, .customer-alert").forEach(function(alert){

        // Mengatur waktu tunggu selama 3.000 milidetik atau 3 detik sebelum notifikasi mulai menghilang.
        setTimeout(function(){

            // Menambahkan efek transisi agar notifikasi menghilang secara perlahan.
            alert.style.transition="opacity .3s ease, transform .3s ease";

            // Mengubah tingkat transparansi menjadi 0 sehingga notifikasi tidak terlihat.
            alert.style.opacity="0";

            // Menggeser posisi notifikasi sedikit ke atas sebagai efek saat menghilang.
            alert.style.transform="translateY(-8px)";

            // Menunggu 300 milidetik agar animasi selesai, kemudian menghapus elemen notifikasi dari halaman.
            setTimeout(function(){
                alert.remove();
            },300);

        // Menjalankan proses penghilangan notifikasi setelah 3 detik.
        },3000);
    });

    // Memeriksa apakah library Lucide tersedia pada halaman.
    // Jika tersedia, createIcons() digunakan untuk mengubah elemen dengan atribut data-lucide menjadi ikon.
    if(window.lucide) lucide.createIcons();

    // Menutup tag script, body, dan html sebagai penutup dokumen halaman.
    </script></body></html>';
}


// Membuat fungsi untuk menghasilkan pilihan option pada elemen select berdasarkan data yang diterima.
function optionRows($items, $valueKey, $labelKey, $placeholder = 'Pilih data')
{
    // Membuat pilihan pertama sebagai placeholder.
    // Nilai value dibuat kosong dan teksnya diambil dari parameter placeholder.
    // h() digunakan untuk mengamankan teks placeholder sebelum ditampilkan.
    $html = '<option value="">' . h($placeholder) . '</option>';

    // Mengulang seluruh data yang terdapat pada array $items.
    foreach ($items as $r) {

        // Membuat elemen option untuk setiap data.
        // $valueKey menentukan kolom yang digunakan sebagai nilai option.
        // $labelKey menentukan kolom yang digunakan sebagai teks yang ditampilkan.
        // h() mengamankan nilai dan teks agar tidak ditafsirkan sebagai kode HTML.
        $html .= '<option value="' . h($r[$valueKey]) . '">' . h($r[$labelKey]) . '</option>';
    }

    // Mengembalikan seluruh pilihan option yang sudah dibuat agar dapat dimasukkan ke elemen select.
    return $html;
}