<?php
// PROFIL ADMIN: mengambil data akun serta memproses perubahan nama, username, dan password admin.

// Memanggil helper modul yang berisi fungsi umum seperti koneksi database,
// pengambilan data, menjalankan query, notifikasi, dan kerangka halaman.
require_once 'module_helper.php';

// Mengambil ID admin yang sedang login dari session.
$adminId = $_SESSION['id_admin'];

// Mengambil data admin berdasarkan ID admin yang sedang login.
// Data yang diambil meliputi ID, nama, username, dan password.
$admin = oneParam($conn, 'SELECT id_admin,nama_admin,username,password FROM admin WHERE id_admin=?', 's', [$adminId]);

// Memeriksa apakah data admin berhasil ditemukan di database.
if (!$admin) {
    // Menghapus seluruh data session jika akun admin tidak ditemukan.
    session_unset();

    // Mengakhiri session admin yang sedang berjalan.
    session_destroy();

    // Mengarahkan admin kembali ke halaman login.
    header('Location: login.php');

    // Menghentikan proses agar kode berikutnya tidak dijalankan.
    exit;
}

// Memulai blok try untuk menangani kesalahan selama proses perubahan profil.
try {
    // Memeriksa apakah halaman menerima data menggunakan metode POST.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Mengambil nama admin dari form dan menghapus spasi di awal serta akhir.
        $name = trim($_POST['nama_admin'] ?? '');

        // Mengambil username dari form dan menghapus spasi di awal serta akhir.
        $username = trim($_POST['username'] ?? '');

        // Mengambil password saat ini yang dimasukkan admin.
        // Jika tidak ada input, nilainya akan menjadi string kosong.
        $current = (string)($_POST['password_lama'] ?? '');

        // Mengambil password baru yang dimasukkan admin.
        $new = (string)($_POST['password_baru'] ?? '');

        // Mengambil konfirmasi password baru dari form.
        $confirm = (string)($_POST['konfirmasi_password'] ?? '');

        // Memeriksa apakah nama admin kosong atau melebihi batas 60 karakter.
        if ($name === '' || mb_strlen($name) > 60) {
            // Menghentikan proses dan menampilkan pesan jika nama tidak valid.
            throw new Exception('Nama admin wajib diisi dan maksimal 60 karakter.');
        }

        // Validasi username

        // Memeriksa apakah username kosong atau melebihi batas 15 karakter.
        if ($username === '' || strlen($username) > 15) {
            // Menghentikan proses jika username tidak memenuhi ketentuan.
            throw new Exception('Username wajib diisi dan maksimal 15 karakter.');
        }

        // Memeriksa apakah username hanya menggunakan huruf, angka, titik,
        // garis bawah, dan tanda hubung.
        if (!preg_match('/^[a-zA-Z0-9_.-]+$/', $username)) {
            // Menampilkan pesan jika username menggunakan karakter yang tidak diperbolehkan.
            throw new Exception('Username hanya boleh menggunakan huruf, angka, titik, garis bawah, dan tanda hubung.');
        }

        // Memeriksa username agar tidak digunakan admin lain

        // Mencari data admin lain yang menggunakan username yang sama.
        // Admin yang sedang login tidak ikut diperiksa karena ID-nya dikecualikan.
        $cekUsername = oneParam(
            $conn,
            'SELECT id_admin FROM admin WHERE username=? AND id_admin<>?',
            'ss',
            [$username, $adminId]
        );

        // Memeriksa apakah ditemukan admin lain dengan username tersebut.
        if ($cekUsername) {
            // Menghentikan proses jika username sudah digunakan admin lain.
            throw new Exception('Username sudah digunakan admin lain.');
        }

        // Proses perubahan password jika diisi

        // Memeriksa apakah admin mengisi salah satu dari tiga bagian password.
        // Jika ada yang diisi, sistem akan menjalankan proses perubahan password.
        if ($new !== '' || $confirm !== '' || $current !== '') {

            // Memastikan admin memasukkan password saat ini terlebih dahulu.
            if ($current === '') {
                // Menampilkan pesan jika password saat ini belum diisi.
                throw new Exception('Masukkan password saat ini untuk mengubah password.');
            }

            // Memeriksa kecocokan password saat ini dengan password yang tersimpan.
            // password_verify digunakan untuk memeriksa password yang sudah di-hash.
            // hash_equals digunakan untuk membandingkan password lama dalam bentuk teks
            // jika data password sebelumnya masih tersimpan tanpa hash.
            $valid = password_verify($current, $admin['password']) || hash_equals((string)$admin['password'], $current);

            // Memastikan password saat ini benar.
            if (!$valid) {
                // Menghentikan proses jika password saat ini tidak sesuai.
                throw new Exception('Password saat ini tidak sesuai.');
            }

            // Memeriksa apakah password baru memiliki minimal 8 karakter.
            if (strlen($new) < 8) {
                // Menampilkan pesan jika password baru terlalu pendek.
                throw new Exception('Password baru minimal 8 karakter.');
            }

            // Memeriksa apakah password baru sama dengan password konfirmasi.
            if ($new !== $confirm) {
                // Menghentikan proses jika kedua password tidak cocok.
                throw new Exception('Konfirmasi password baru tidak sesuai.');
            }

            // Mengubah password baru menjadi bentuk hash sebelum disimpan ke database.
            // PASSWORD_DEFAULT menggunakan algoritma hash bawaan PHP yang direkomendasikan.
            $hash = password_hash($new, PASSWORD_DEFAULT);

            // Memperbarui nama, username, dan password admin di database.
            // Password yang disimpan adalah hasil hash, bukan password asli.
            runStmt(
                $conn,
                'UPDATE admin SET nama_admin=?,username=?,password=? WHERE id_admin=?',
                'ssss',
                [$name, $username, $hash, $adminId]
            );

        // Jika tidak ada bagian password yang diisi, hanya nama dan username yang diperbarui.
        } else {

            // Memperbarui nama dan username admin tanpa mengubah password.
            runStmt(
                $conn,
                'UPDATE admin SET nama_admin=?,username=? WHERE id_admin=?',
                'sss',
                [$name, $username, $adminId]
            );
        }

        // Memperbarui nama admin pada session agar perubahan langsung berlaku.
        $_SESSION['nama_admin'] = $name;

        // Memperbarui username admin pada session.
        $_SESSION['username'] = $username;

        // Menampilkan notifikasi bahwa profil admin berhasil diperbarui.
        flashMessage('success', 'Profil admin berhasil diperbarui.');

        // Mengarahkan kembali admin ke halaman profil setelah berhasil menyimpan perubahan.
        header('Location: profil.php');

        // Menghentikan proses setelah pengalihan halaman.
        exit;
    }

// Menangkap kesalahan yang terjadi selama proses perubahan profil.
} catch (Throwable $e) {

    // Menampilkan notifikasi kesalahan berdasarkan pesan yang dihasilkan.
    flashMessage('error', $e->getMessage());

    // Mengarahkan kembali admin ke halaman profil.
    header('Location: profil.php');

    // Menghentikan proses setelah pengalihan halaman.
    exit;
}

// Mengambil kembali data admin dari database setelah proses perubahan.
// Pada bagian ini hanya data ID, nama, dan username yang diperlukan untuk ditampilkan.
$admin = oneParam($conn, 'SELECT id_admin,nama_admin,username FROM admin WHERE id_admin=?', 's', [$adminId]);

// Memulai kerangka halaman dengan judul, deskripsi, dan menu aktif Profil Admin.
beginPage('Profil Admin', 'Kelola informasi akun administrator.', 'profil');
?>

<!-- Bagian pengenalan halaman profil admin. -->
<div class="module-intro">
    <div>
        <!-- Judul halaman profil admin. -->
        <h2>Profil Admin</h2>

        <!-- Penjelasan singkat mengenai fungsi halaman ini. -->
        <p>Perbarui nama akun atau ganti password administrator.</p>
    </div>
</div>

<!-- Panel utama yang menampung form pengaturan profil admin. -->
<!-- Lebar maksimal panel dibatasi sebesar 720 piksel. -->
<div class="module-panel" style="max-width:720px">

    <!-- Form untuk mengirim perubahan profil menggunakan metode POST. -->
    <!-- autocomplete="off" digunakan untuk menonaktifkan pengisian otomatis pada form. -->
    <form method="POST" class="module-form" autocomplete="off">

        <!-- Bagian untuk menampilkan ID admin. -->
        <label>
            ID Admin

            <!-- Menampilkan ID admin dari database. -->
            <!-- Fungsi h() digunakan untuk mengamankan teks sebelum ditampilkan. -->
            <!-- Atribut disabled membuat ID tidak dapat diubah melalui form. -->
            <input value="<?=h($admin['id_admin'])?>" disabled>
        </label>

        <!-- Bagian untuk mengubah username admin. -->
        <label>
            Username

            <!-- Input username dengan batas maksimal 15 karakter. -->
            <!-- Nilai awal diambil dari username admin yang tersimpan di database. -->
            <!-- required membuat username wajib diisi. -->
            <input
                type="text"
                name="username"
                maxlength="15"
                value="<?=h($admin['username'])?>"
                required
            >
        </label>

        <!-- Bagian untuk mengubah nama admin. -->
        <!-- grid-column membuat bagian ini menggunakan seluruh lebar kolom form. -->
        <label style="grid-column:1/-1">
            Nama Admin

            <!-- Input nama admin dengan batas maksimal 60 karakter. -->
            <!-- Nilai awal diambil dari nama admin yang tersimpan di database. -->
            <input type="text" name="nama_admin" maxlength="60" value="<?=h($admin['nama_admin'])?>" required>
        </label>

        <!-- Bagian pemisah untuk menandai pengaturan perubahan password. -->
        <!-- Border atas dan padding digunakan untuk membedakan bagian password dari data profil. -->
        <div style="grid-column:1/-1;border-top:1px solid var(--border);padding-top:16px">

            <!-- Judul bagian perubahan password. -->
            <strong>Ganti Password</strong>

            <!-- Informasi bahwa password boleh dikosongkan jika tidak ingin diubah. -->
            <p class="muted" style="font-size:11px;margin-top:5px">
                Kosongkan bagian password jika tidak ingin menggantinya.
            </p>
        </div>

        <!-- Bagian untuk memasukkan password admin yang sedang digunakan. -->
        <label>
            Password Saat Ini

            <!-- Input password lama dengan tipe password agar karakter tidak terlihat. -->
            <!-- autocomplete current-password membantu browser mengenali input password saat ini. -->
            <input type="password" name="password_lama" autocomplete="current-password">
        </label>

        <!-- Bagian untuk memasukkan password baru. -->
        <label>
            Password Baru

            <!-- Input password baru dengan minimal 8 karakter. -->
            <!-- autocomplete new-password menandai input sebagai password baru. -->
            <input type="password" name="password_baru" minlength="8" autocomplete="new-password">
        </label>

        <!-- Bagian untuk memastikan password baru dimasukkan dengan benar. -->
        <!-- grid-column membuat bagian ini menggunakan seluruh lebar kolom form. -->
        <label style="grid-column:1/-1">
            Konfirmasi Password Baru

            <!-- Input untuk mengulangi password baru sebagai konfirmasi. -->
            <!-- Minimal panjang password ditetapkan 8 karakter. -->
            <input type="password" name="konfirmasi_password" minlength="8" autocomplete="new-password">
        </label>

        <!-- Bagian yang menampung tombol untuk menyimpan perubahan profil. -->
        <div class="form-actions">

            <!-- Tombol untuk mengirim form dan menjalankan proses penyimpanan profil. -->
            <button class="primary-btn" type="submit">

                <!-- Ikon simpan menggunakan library Lucide. -->
                <i data-lucide="save"></i>

                <!-- Teks yang ditampilkan pada tombol. -->
                Simpan Perubahan
            </button>
        </div>

    </form>
</div>

<?php
// Mengakhiri kerangka halaman yang sebelumnya dimulai menggunakan beginPage().
endPage();
?>