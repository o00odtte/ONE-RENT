<?php
// HALAMAN LOGIN: menangani autentikasi admin serta menampilkan form masuk/pendaftaran.

// Memulai session untuk menyimpan informasi login admin.
session_start();

// Menghubungkan halaman login dengan database.
require_once 'koneksi.php';

// Jika admin sudah login, langsung ke dashboard.
if (isset($_SESSION['id_admin'])) {
    header("Location: dashboard.php");
    exit;
}

// Fungsi untuk mengamankan output agar karakter HTML tidak dieksekusi sebagai kode.
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Menentukan panel yang pertama kali ditampilkan, yaitu login.
$activePanel = 'login';

// Variabel untuk menyimpan pesan kesalahan dan keberhasilan.
$error = '';
$success = '';

// Variabel untuk menyimpan kembali input username dan nama jika validasi gagal.
$loginUsername = '';
$registerName = '';
$registerUsername = '';

// Memeriksa apakah halaman menerima data dari form melalui metode POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Mengambil jenis aksi dari form, yaitu login atau register.
    $action = $_POST['action'] ?? 'login';

    // =========================
    // PROSES SIGN UP
    // =========================
    // Bagian ini dijalankan ketika pengguna memilih mendaftarkan akun baru.
    if ($action === 'register') {

        // Mengatur agar panel pendaftaran tetap ditampilkan.
        $activePanel = 'register';

        // Mengambil data nama, username, password, dan konfirmasi password.
        // trim() menghapus spasi di awal dan akhir input nama serta username.
        $registerName = trim($_POST['nama_admin'] ?? '');
        $registerUsername = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Memeriksa apakah seluruh kolom pendaftaran sudah diisi.
        if (
            $registerName === '' ||
            $registerUsername === '' ||
            $password === '' ||
            $confirmPassword === ''
        ) {
            $error = 'Semua kolom wajib diisi.';

        // Memeriksa panjang nama maksimal 60 karakter.
        } elseif (mb_strlen($registerName) > 60) {
            $error = 'Nama lengkap maksimal 60 karakter.';

        // Memeriksa panjang username maksimal 15 karakter.
        } elseif (strlen($registerUsername) > 15) {
            $error = 'Username maksimal 15 karakter.';

        // Memastikan username hanya berisi huruf, angka, titik, garis bawah, atau tanda hubung.
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]+$/', $registerUsername)) {
            $error = 'Username hanya boleh berisi huruf, angka, titik, atau garis bawah.';

        // Memastikan password minimal terdiri dari 8 karakter.
        } elseif (strlen($password) < 8) {
            $error = 'Password minimal 8 karakter.';

        // Memeriksa apakah password dan konfirmasi password sama.
        } elseif ($password !== $confirmPassword) {
            $error = 'Konfirmasi password tidak sesuai.';

        } else {

            // Memeriksa apakah username sudah digunakan oleh admin lain.
            // Prepared statement digunakan agar input lebih aman saat menjalankan query.
            $check = mysqli_prepare(
                $conn,
                "SELECT id_admin FROM admin WHERE username = ? LIMIT 1"
            );

            // Mengikat username ke parameter query.
            mysqli_stmt_bind_param($check, "s", $registerUsername);
            mysqli_stmt_execute($check);
            $resultCheck = mysqli_stmt_get_result($check);

            // Jika username ditemukan, pendaftaran tidak dapat dilanjutkan.
            if (mysqli_num_rows($resultCheck) > 0) {

                $error = 'Username sudah digunakan. Silakan pilih username lain.';

            } else {

                // Membuat ID admin otomatis berdasarkan ID terakhir yang tersimpan.
                // Urutan ID menggunakan format ADM001, ADM002, dan seterusnya.
                $query_id = mysqli_query($conn, "
                    SELECT id_admin FROM admin
                    ORDER BY CAST(SUBSTRING(id_admin, 4) AS UNSIGNED) DESC
                    LIMIT 1
                ");

                // Memeriksa apakah query untuk mengambil ID terakhir berhasil.
                if (!$query_id) {
                    $error = 'Gagal membuat ID admin. Periksa database.';
                } else {

                    // Mengambil data ID admin terakhir dari hasil query.
                    $data_id = mysqli_fetch_assoc($query_id);

                    // Jika sudah ada admin, nomor ID berikutnya ditambah satu.
                    if ($data_id) {
                        $nomor_terakhir = (int) substr($data_id['id_admin'], 3);
                        $nomor_baru = $nomor_terakhir + 1;
                    } else {
                        // Jika belum ada admin, nomor ID dimulai dari 1.
                        $nomor_baru = 1;
                    }

                    // Menggabungkan ADM dengan nomor baru yang memiliki tiga digit.
                    $id_admin = 'ADM' . str_pad(
                        $nomor_baru,
                        3,
                        '0',
                        STR_PAD_LEFT
                    );

                    // Mengubah password menjadi hash sebelum disimpan ke database.
                    // PASSWORD_DEFAULT menggunakan algoritma hash bawaan PHP.
                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Menyiapkan query untuk menyimpan akun admin baru.
                    $insert = mysqli_prepare(
                        $conn,
                        "INSERT INTO admin
                        (id_admin, nama_admin, username, password)
                        VALUES (?, ?, ?, ?)"
                    );

                    // Mengikat data ID, nama, username, dan password hash ke query.
                    mysqli_stmt_bind_param(
                        $insert,
                        "ssss",
                        $id_admin,
                        $registerName,
                        $registerUsername,
                        $hashedPassword
                    );

                    // Menjalankan query untuk menyimpan akun admin ke database.
                    if (mysqli_stmt_execute($insert)) {

                        // Jika berhasil, kembali menampilkan panel login.
                        $activePanel = 'login';

                        // Menampilkan pesan bahwa akun berhasil dibuat.
                        $success = 'Akun berhasil dibuat. Silakan sign in.';

                        // Mengisi username secara otomatis pada form login.
                        $loginUsername = $registerUsername;
                    } else {

                        // Menampilkan pesan jika proses penyimpanan akun gagal.
                        $error = 'Pendaftaran gagal. Silakan coba kembali.';
                    }

                    // Menutup statement setelah proses penyimpanan selesai.
                    mysqli_stmt_close($insert);
                }
            }

            // Menutup statement pemeriksaan username.
            mysqli_stmt_close($check);
        }

    // =========================
    // PROSES SIGN IN
    // =========================
    // Bagian ini dijalankan jika aksi yang dikirim bukan register.
    } else {

        // Mengatur agar panel login ditampilkan.
        $activePanel = 'login';

        // Mengambil username dan password yang dimasukkan admin.
        $loginUsername = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // Memeriksa apakah username dan password sudah diisi.
        if ($loginUsername === '' || $password === '') {

            $error = 'Username dan password wajib diisi.';

        } else {

            // Menyiapkan query untuk mencari akun admin berdasarkan username.
            $stmt = mysqli_prepare(
                $conn,
                "SELECT id_admin, nama_admin, username, password
                 FROM admin
                 WHERE username = ?
                 LIMIT 1"
            );

            // Mengikat username ke parameter query.
            mysqli_stmt_bind_param($stmt, "s", $loginUsername);
            mysqli_stmt_execute($stmt);

            // Mengambil hasil pencarian akun admin.
            $result = mysqli_stmt_get_result($stmt);
            $admin = mysqli_fetch_assoc($result);

            // Mendukung password lama dan password yang sudah di-hash.
            // password_verify() memeriksa password terhadap hash.
            // hash_equals() membandingkan password lama yang masih berbentuk teks biasa.
            $validPassword = false;

            // Memeriksa password jika akun admin ditemukan.
            if ($admin) {
                $validPassword =
                    password_verify($password, $admin['password']) ||
                    hash_equals((string)$admin['password'], (string)$password);
            }

            // Jika username dan password valid, proses login dilanjutkan.
            if ($validPassword) {

                // Jika akun masih memakai password lama berbentuk teks biasa,
                // ubah otomatis menjadi hash setelah login berhasil.
                if (!password_verify($password, $admin['password'])) {

                    // Membuat hash baru dari password yang dimasukkan.
                    $newHash = password_hash($password, PASSWORD_DEFAULT);

                    // Menyiapkan query untuk memperbarui password pada database.
                    $upgrade = mysqli_prepare($conn, "UPDATE admin SET password=? WHERE id_admin=?");

                    // Jika statement berhasil dibuat, simpan password hash yang baru.
                    if ($upgrade) {
                        mysqli_stmt_bind_param($upgrade, "ss", $newHash, $admin['id_admin']);
                        mysqli_stmt_execute($upgrade);
                        mysqli_stmt_close($upgrade);
                    }
                }

                // Membuat ulang ID session untuk meningkatkan keamanan setelah login.
                session_regenerate_id(true);

                // Menyimpan informasi admin yang berhasil login ke dalam session.
                $_SESSION['id_admin'] = $admin['id_admin'];
                $_SESSION['nama_admin'] = $admin['nama_admin'];
                $_SESSION['username'] = $admin['username'];

                // Mengarahkan admin ke halaman dashboard setelah berhasil login.
                header("Location: dashboard.php");
                exit;

            } else {

                // Menampilkan pesan jika username atau password tidak sesuai.
                $error = 'Username atau password yang kamu masukkan salah.';
            }

            // Menutup statement setelah proses login selesai.
            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!-- BAGIAN HTML: menampilkan struktur halaman login dan pendaftaran admin. -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <!-- Mengatur tampilan agar menyesuaikan ukuran layar perangkat. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Judul halaman yang ditampilkan pada tab browser. -->
    <title>Login Admin | ONE RENT</title>

    <!-- Menghubungkan Google Fonts untuk menggunakan jenis huruf Outfit. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- BAGIAN CSS: mengatur warna, tata letak, ukuran, dan tampilan halaman. -->
    <style>
        /* Variabel warna utama yang digunakan pada halaman login. */
        :root {
            --navy: #2D3250;
            --card: #424769;
            --secondary: #676F9D;
            --peach: #F9B17A;
            --white: #FFFFFF;
            --muted: #A3A9C5;
        }

        /* Mengatur ulang margin, padding, dan perhitungan ukuran seluruh elemen. */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Mengatur tampilan dasar halaman login. */
        body {
            font-family: 'Outfit', sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px;
            background:
                radial-gradient(circle at 12% 15%, rgba(103,111,157,.55), transparent 27%),
                radial-gradient(circle at 90% 85%, rgba(249,177,122,.20), transparent 25%),
                radial-gradient(circle at 80% 10%, rgba(66,71,105,.8), transparent 30%),
                #20253E;
            position: relative;
            overflow-x: hidden;
        }

        /* Membuat pola garis kotak-kotak sebagai dekorasi latar belakang. */
        body::before {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;
            background-image:
                linear-gradient(rgba(255,255,255,.025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.025) 1px, transparent 1px);
            background-size: 42px 42px;
        }

        /* Membuat elemen lingkaran dekoratif di bagian kanan atas halaman. */
        body::after {
            content: "";
            position: fixed;
            width: 300px;
            height: 300px;
            border: 1px solid rgba(249,177,122,.18);
            border-radius: 50%;
            top: -150px;
            right: -80px;
            pointer-events: none;
        }

        /* Mengatur kotak utama yang menampung form dan panel informasi brand. */
        .auth-card {
            position: relative;
            width: 100%;
            max-width: 980px;
            height: 555px;
            background: var(--navy);
            border-radius: 17px;
            overflow: hidden;
            box-shadow:
                0 30px 70px rgba(0,0,0,.35),
                0 0 0 1px rgba(255,255,255,.08);
        }

        /* Mengatur posisi dan tampilan area form login serta pendaftaran. */
        .form-side {
            position: absolute;
            top: 0;
            left: 0;
            width: 50%;
            height: 100%;
            z-index: 2;
            background: var(--navy);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 55px;
            transition: transform .65s cubic-bezier(.65,0,.35,1);
        }

        /* Membatasi lebar konten form agar tetap rapi. */
        .form-content {
            width: 100%;
            max-width: 350px;
        }

        /* Secara default menyembunyikan panel form yang tidak aktif. */
        .form-panel {
            display: none;
            animation: appear .4s ease;
        }

        /* Menampilkan panel form yang memiliki class active. */
        .form-panel.active {
            display: block;
        }

        /* Animasi ketika panel form ditampilkan. */
        @keyframes appear {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Mengatur judul pada form login dan pendaftaran. */
        .form-panel h1 {
            font-size: 25px;
            font-weight: 700;
            color: var(--white);
            margin-bottom: 5px;
        }

        /* Mengatur teks deskripsi di bawah judul form. */
        .form-description {
            color: var(--muted);
            font-size: 11px;
            margin-bottom: 27px;
        }

        /* Memberikan jarak antar kelompok input. */
        .field {
            margin-bottom: 15px;
        }

        /* Mengatur tampilan label setiap input. */
        .field label {
            display: block;
            color: #C6C9D9;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: .5px;
            margin-bottom: 6px;
        }

        /* Mengatur tampilan kotak input. */
        .field input {
            width: 100%;
            height: 40px;
            padding: 0 13px;
            background: var(--card);
            border: 1px solid rgba(255,255,255,.05);
            border-radius: 6px;
            color: var(--white);
            font-family: inherit;
            font-size: 11px;
            outline: none;
            transition: .25s;
        }

        /* Mengatur warna teks petunjuk pada input. */
        .field input::placeholder {
            color: #A3A9C5;
        }

        /* Memberikan efek ketika input sedang dipilih atau diisi. */
        .field input:focus {
            border-color: var(--peach);
            box-shadow: 0 0 0 2px rgba(249,177,122,.12);
        }

        /* Menjadi pembungkus input password dan tombol tampilkan password. */
        .password-wrapper {
            position: relative;
            width: 100%;
        }

        /* Memberikan ruang di sebelah kanan input untuk tombol mata. */
        .password-wrapper input {
            padding-right: 43px;
        }

        /* Mengatur posisi dan tampilan tombol untuk melihat password. */
        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #A3A9C5;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3px;
        }

        /* Mengubah warna tombol mata ketika kursor diarahkan ke tombol. */
        .toggle-password:hover {
            color: var(--peach);
        }

        /* Mengatur ukuran ikon SVG pada tombol tampilkan password. */
        .toggle-password svg {
            width: 17px;
            height: 17px;
        }

        /* Mengatur tampilan tombol utama untuk masuk atau mendaftar. */
        .submit-btn {
            width: 100%;
            height: 39px;
            border: none;
            border-radius: 6px;
            background: var(--peach);
            color: var(--navy);
            font-family: inherit;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
            margin-top: 5px;
            transition: .25s;
        }

        /* Memberikan efek hover pada tombol utama. */
        .submit-btn:hover {
            background: #F6A568;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(249,177,122,.2);
        }

        /* Mengatur teks untuk berpindah antara login dan pendaftaran. */
        .switch-text {
            color: var(--muted);
            font-size: 10px;
            margin-top: 20px;
        }

        /* Mengatur tampilan tombol Sign In dan Sign Up. */
        .switch-text button {
            border: none;
            background: none;
            color: var(--peach);
            font-family: inherit;
            font-size: 10px;
            font-weight: 800;
            cursor: pointer;
        }

        /* Memberikan garis bawah saat kursor diarahkan ke tombol perpindahan form. */
        .switch-text button:hover {
            text-decoration: underline;
        }

        /* Mengatur teks keterangan di bagian bawah form login. */
        .form-footer {
            color: #8289A8;
            font-size: 9px;
            margin-top: 24px;
        }

        /* Mengatur tampilan umum untuk pesan kesalahan dan keberhasilan. */
        .message {
            padding: 10px 12px;
            border-radius: 6px;
            font-size: 10px;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        /* Mengatur tampilan pesan kesalahan. */
        .error {
            background: rgba(220,53,69,.13);
            border: 1px solid rgba(220,53,69,.4);
            color: #FFB8BE;
        }

        /* Mengatur tampilan pesan keberhasilan. */
        .success {
            background: rgba(40,167,69,.13);
            border: 1px solid rgba(40,167,69,.4);
            color: #A8E6B7;
        }

        /* Mengatur panel informasi dan identitas brand ONE RENT. */
        .brand-side {
            position: absolute;
            top: 0;
            right: 0;
            width: 50%;
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: left;
            padding: 55px;
            color: var(--white);
            background:
                radial-gradient(circle at 85% 80%, rgba(249,177,122,.48), transparent 31%),
                linear-gradient(135deg, #676F9D, #424769 75%);
            transition: transform .65s cubic-bezier(.65,0,.35,1);
            overflow: hidden;
        }

        /* Membuat lingkaran dekoratif pada panel brand. */
        .brand-side::before {
            content: "";
            position: absolute;
            width: 310px;
            height: 310px;
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 50%;
            right: -170px;
            top: -160px;
        }

        /* Membuat efek cahaya dekoratif pada bagian bawah panel brand. */
        .brand-side::after {
            content: "";
            position: absolute;
            width: 240px;
            height: 240px;
            border-radius: 50%;
            background: rgba(249,177,122,.15);
            filter: blur(45px);
            bottom: -100px;
            right: -30px;
        }

        /* Mengatur posisi dan lebar isi informasi brand. */
        .brand-content {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 340px;
        }

        /* Mengatur tampilan tulisan logo ONE Rent. */
        .brand-logo {
            font-size: 43px;
            font-weight: 800;
            letter-spacing: -2px;
            margin-bottom: 14px;
            line-height: 1.1;
        }

        /* Memberikan warna berbeda pada tulisan Rent di logo. */
        .brand-logo span {
            color: var(--peach);
            font-weight: 400;
        }

        /* Mengatur tampilan deskripsi brand. */
        .brand-content p {
            color: #E0E2EE;
            font-size: 11px;
            line-height: 1.8;
            max-width: 290px;
        }

        /* Mengatur posisi tag informasi layanan ONE RENT. */
        .brand-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            margin-top: 18px;
        }

        /* Mengatur tampilan setiap tag layanan. */
        .brand-tags span {
            font-size: 9px;
            color: #F1F1F7;
            background: rgba(255,255,255,.12);
            border: 1px solid rgba(255,255,255,.08);
            padding: 5px 10px;
            border-radius: 20px;
        }

        /* Mengatur teks kecil pada bagian bawah panel brand. */
        .brand-small {
            color: rgba(255,255,255,.55);
            font-size: 9px;
            margin-top: 28px;
        }

        /* Menggeser panel form ke kanan ketika pengguna masuk ke mode pendaftaran. */
        .auth-card.register-mode .form-side {
            transform: translateX(100%);
        }

        /* Menggeser panel brand ke kiri ketika mode pendaftaran aktif. */
        .auth-card.register-mode .brand-side {
            transform: translateX(-100%);
        }

        /* Mengatur ulang tata letak halaman pada layar dengan lebar maksimal 700px. */
        @media (max-width: 700px) {
            body {
                padding: 15px;
            }

            /* Mengatur ukuran kotak utama pada perangkat berlayar kecil. */
            .auth-card {
                height: 620px;
                max-width: 440px;
            }

            /* Form mengambil seluruh lebar dan menempati bagian atas. */
            .form-side {
                width: 100%;
                height: 72%;
                padding: 35px;
                top: 0;
            }

            /* Panel brand ditempatkan di bagian bawah form. */
            .brand-side {
                width: 100%;
                height: 28%;
                top: 72%;
                right: 0;
                padding: 20px 35px;
                justify-content: flex-start;
                align-items: center;
            }

            /* Mengecilkan ukuran logo pada layar kecil. */
            .brand-logo {
                font-size: 27px;
                margin-bottom: 5px;
            }

            /* Mengecilkan ukuran deskripsi brand. */
            .brand-content p {
                font-size: 9px;
            }

            /* Menyembunyikan tag dan keterangan kecil pada layar kecil. */
            .brand-tags,
            .brand-small {
                display: none;
            }

            /* Mengatur pergeseran form ketika mode pendaftaran aktif pada layar kecil. */
            .auth-card.register-mode .form-side {
                transform: translateY(38.9%);
            }

            /* Mengatur pergeseran panel brand pada mode pendaftaran di layar kecil. */
            .auth-card.register-mode .brand-side {
                transform: translateY(-257%);
            }

            /* Mengecilkan ukuran judul form pada layar kecil. */
            .form-panel h1 {
                font-size: 22px;
            }
        }

        /* Penyesuaian tambahan untuk layar dengan lebar maksimal 380px. */
        @media (max-width: 380px) {
            .form-side {
                padding: 25px;
            }
        }
    </style>
</head>

<body>

<!-- KOTAK UTAMA: menampung form autentikasi dan panel informasi ONE RENT. -->
<!-- Class register-mode digunakan untuk menentukan posisi panel saat pendaftaran aktif. -->
<div class="auth-card <?= $activePanel === 'register' ? 'register-mode' : '' ?>" id="authCard">

    <!-- BAGIAN FORM: menampilkan form Sign In dan Sign Up. -->
    <div class="form-side">
        <div class="form-content">

            <!-- PANEL SIGN IN: digunakan admin untuk masuk ke sistem. -->
            <section class="form-panel <?= $activePanel === 'login' ? 'active' : '' ?>" id="loginPanel">

                <!-- Judul dan deskripsi halaman login. -->
                <h1>Selamat datang kembali</h1>

                <p class="form-description">
                    Masuk untuk mengelola ONE RENT
                </p>

                <!-- Menampilkan pesan kesalahan jika proses login gagal. -->
                <?php if ($activePanel === 'login' && $error): ?>
                    <div class="message error"><?= e($error) ?></div>
                <?php endif; ?>

                <!-- Menampilkan pesan keberhasilan setelah pendaftaran akun selesai. -->
                <?php if ($success): ?>
                    <div class="message success"><?= e($success) ?></div>
                <?php endif; ?>

                <!-- Form login mengirimkan username dan password ke login.php menggunakan POST. -->
                <form method="POST" action="login.php">

                    <!-- Menandai bahwa aksi yang dilakukan adalah login. -->
                    <input type="hidden" name="action" value="login">

                    <!-- Input untuk username admin. -->
                    <div class="field">
                        <label for="loginUsername">USERNAME</label>
                        <input
                            type="text"
                            id="loginUsername"
                            name="username"
                            placeholder="Masukkan username"
                            value="<?= e($loginUsername) ?>"
                            maxlength="15"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <!-- Input password admin beserta tombol untuk melihat password. -->
                    <div class="field">
                        <label for="loginPassword">PASSWORD</label>

                        <div class="password-wrapper">
                            <input
                                type="password"
                                id="loginPassword"
                                name="password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                            >

                            <!-- Tombol untuk menampilkan atau menyembunyikan password. -->
                            <button
                                type="button"
                                class="toggle-password"
                                onclick="togglePassword('loginPassword', this)"
                                aria-label="Lihat password"
                            >
                                <!-- Ikon mata dalam bentuk SVG. -->
                                <svg viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="1.7"
                                     stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Tombol untuk mengirim data login ke server. -->
                    <button type="submit" class="submit-btn">
                        Masuk
                    </button>
                </form>

                <!-- Tombol untuk berpindah ke panel pendaftaran akun. -->
                <div class="switch-text">
                    Belum memiliki akun?
                    <button type="button" onclick="showRegister()">Sign Up</button>
                </div>

                <!-- Keterangan bahwa halaman login hanya ditujukan untuk administrator. -->
                <div class="form-footer">
                    Khusus administrator ONE RENT.
                </div>
            </section>

            <!-- PANEL SIGN UP: digunakan untuk mendaftarkan akun admin baru. -->
            <section class="form-panel <?= $activePanel === 'register' ? 'active' : '' ?>" id="registerPanel">

                <!-- Judul dan deskripsi halaman pendaftaran. -->
                <h1>Buat akun admin</h1>

                <p class="form-description">
                    Daftarkan akun baru untuk mengakses ONE RENT
                </p>

                <!-- Menampilkan pesan kesalahan jika proses pendaftaran gagal. -->
                <?php if ($activePanel === 'register' && $error): ?>
                    <div class="message error"><?= e($error) ?></div>
                <?php endif; ?>

                <!-- Form pendaftaran mengirimkan data akun baru ke login.php menggunakan POST. -->
                <form method="POST" action="login.php">

                    <!-- Menandai bahwa aksi yang dilakukan adalah register. -->
                    <input type="hidden" name="action" value="register">

                    <!-- Input nama lengkap admin. -->
                    <div class="field">
                        <label for="registerName">NAMA LENGKAP</label>
                        <input
                            type="text"
                            id="registerName"
                            name="nama_admin"
                            placeholder="Masukkan nama lengkap"
                            value="<?= e($registerName) ?>"
                            maxlength="60"
                            autocomplete="name"
                            required
                        >
                    </div>

                    <!-- Input username yang akan digunakan untuk login. -->
                    <div class="field">
                        <label for="registerUsername">USERNAME</label>
                        <input
                            type="text"
                            id="registerUsername"
                            name="username"
                            placeholder="Buat username"
                            value="<?= e($registerUsername) ?>"
                            maxlength="15"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <!-- Input password baru beserta tombol untuk melihat password. -->
                    <div class="field">
                        <label for="registerPassword">PASSWORD</label>

                        <div class="password-wrapper">
                            <input
                                type="password"
                                id="registerPassword"
                                name="password"
                                placeholder="Minimal 8 karakter"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            >

                            <!-- Tombol untuk menampilkan atau menyembunyikan password. -->
                            <button
                                type="button"
                                class="toggle-password"
                                onclick="togglePassword('registerPassword', this)"
                                aria-label="Lihat password"
                            >
                                <!-- Ikon mata dalam bentuk SVG. -->
                                <svg viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="1.7"
                                     stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Input untuk memastikan password yang dimasukkan sudah benar. -->
                    <div class="field">
                        <label for="confirmPassword">KONFIRMASI PASSWORD</label>

                        <div class="password-wrapper">
                            <input
                                type="password"
                                id="confirmPassword"
                                name="confirm_password"
                                placeholder="Ulangi password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            >

                            <!-- Tombol untuk menampilkan atau menyembunyikan konfirmasi password. -->
                            <button
                                type="button"
                                class="toggle-password"
                                onclick="togglePassword('confirmPassword', this)"
                                aria-label="Lihat password"
                            >
                                <!-- Ikon mata dalam bentuk SVG. -->
                                <svg viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="1.7"
                                     stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Tombol untuk mengirim data pendaftaran akun admin. -->
                    <button type="submit" class="submit-btn">
                        Daftar Akun
                    </button>
                </form>

                <!-- Tombol untuk kembali ke panel login. -->
                <div class="switch-text">
                    Sudah memiliki akun?
                    <button type="button" onclick="showLogin()">Sign In</button>
                </div>
            </section>

        </div>
    </div>

    <!-- BRAND PANEL: menampilkan identitas dan informasi singkat ONE RENT. -->
    <aside class="brand-side">
        <div class="brand-content">

            <!-- Logo atau nama sistem penyewaan mobil ONE RENT. -->
            <div class="brand-logo">
                ONE<span>Rent</span>
            </div>

            <!-- Deskripsi singkat mengenai fungsi sistem. -->
            <p>
                Kelola armada, reservasi, dan pembayaran
                dalam satu panel.
            </p>

            <!-- Tag yang menunjukkan layanan utama pada sistem ONE RENT. -->
            <div class="brand-tags">
                <span>Armada</span>
                <span>Reservasi</span>
                <span>Pembayaran</span>
            </div>

            <!-- Keterangan singkat mengenai sistem. -->
            <div class="brand-small">
                CAR RENTAL MANAGEMENT
            </div>

        </div>
    </aside>

</div>

<!-- BAGIAN JAVASCRIPT: mengatur perpindahan panel dan fitur tampilkan password. -->
<script>
    // Mengambil elemen utama dan kedua panel form berdasarkan ID.
    const authCard = document.getElementById('authCard');
    const loginPanel = document.getElementById('loginPanel');
    const registerPanel = document.getElementById('registerPanel');

    // Fungsi untuk berpindah dari panel login ke panel pendaftaran.
    function showRegister() {

        // Menambahkan class register-mode agar posisi panel berubah.
        authCard.classList.add('register-mode');

        // Menyembunyikan panel login.
        loginPanel.classList.remove('active');

        // Menampilkan panel pendaftaran.
        registerPanel.classList.add('active');
    }

    // Fungsi untuk kembali dari panel pendaftaran ke panel login.
    function showLogin() {

        // Menghapus class register-mode agar posisi panel kembali seperti semula.
        authCard.classList.remove('register-mode');

        // Menyembunyikan panel pendaftaran.
        registerPanel.classList.remove('active');

        // Menampilkan kembali panel login.
        loginPanel.classList.add('active');
    }

    // Fungsi untuk menampilkan atau menyembunyikan password.
    // inputId digunakan untuk menentukan input password yang akan diubah.
    // button merupakan tombol yang diklik oleh pengguna.
    function togglePassword(inputId, button) {

        // Mengambil elemen input berdasarkan ID yang dikirimkan.
        const input = document.getElementById(inputId);

        // Jika tipe input masih password, ubah menjadi text agar isinya terlihat.
        if (input.type === "password") {
            input.type = "text";

            // Mengubah ikon menjadi ikon mata tercoret.
            button.innerHTML = `
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.7"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 3l18 18"/>
                    <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                    <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a14 14 0 0 1-3.1 3.8"/>
                    <path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/>
                </svg>
            `;
        } else {

            // Jika password sedang terlihat, ubah kembali menjadi password.
            input.type = "password";

            // Mengembalikan ikon menjadi ikon mata biasa.
            button.innerHTML = `
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.7"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
            `;
        }
    }
</script>

</body>
</html>