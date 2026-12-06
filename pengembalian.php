
<?php
// MODUL PENGEMBALIAN: digunakan untuk mencatat pengembalian mobil,
// menghitung jumlah keterlambatan, memperbarui status mobil,
// dan menampilkan riwayat pengembalian.

// Memanggil helper modul yang berisi fungsi umum seperti koneksi database,
// validasi tanggal, pengelolaan notifikasi, dan fungsi untuk menjalankan query.
require_once 'module_helper.php';
?>

<!-- BAGIAN CSS KHUSUS STATUS PENGEMBALIAN -->
<!-- CSS ini digunakan untuk mengatur tampilan label status pada tabel pengembalian. -->
<style>
/* Mengatur tampilan status dengan class warning, yaitu untuk pengembalian yang terlambat. */
.status.warning {
    /* Memberikan warna latar merah transparan pada label status. */
    background: rgba(239, 68, 68, 0.15);

    /* Mengatur warna teks menjadi merah. */
    color: #ff6363;

    /* Memberikan garis tepi merah transparan pada label status. */
    border: 1px solid rgba(239, 68, 68, 0.4);
}

/* Mengatur tampilan status dengan class success, yaitu untuk pengembalian tepat waktu. */
.status.success {
    /* Memberikan warna latar hijau transparan pada label status. */
    background: rgba(34, 197, 94, 0.15);

    /* Mengatur warna teks menjadi hijau. */
    color: #22c55e;
}
</style>

<?php

// PROSES TAMBAH PENGEMBALIAN
// Blok try digunakan untuk menjalankan proses pengembalian dan menangani kesalahan
// yang mungkin terjadi selama validasi maupun penyimpanan data.
try {

    // Memeriksa apakah halaman menerima data menggunakan metode POST.
    // POST digunakan ketika admin mengirimkan formulir pengembalian.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Memastikan aksi yang dikirim melalui formulir adalah 'save'.
        // Jika aksi tidak sesuai, proses dihentikan dengan pesan kesalahan.
        if (($_POST['action'] ?? '') !== 'save') {
            throw new Exception('Aksi pengembalian tidak dikenali.');
        }

        // Mengambil ID transaksi yang dipilih admin dari formulir.
        // trim() digunakan untuk menghapus spasi di awal dan akhir teks.
        $tid = trim($_POST['id_transaksi'] ?? '');

        // Mengambil tanggal pengembalian yang dimasukkan admin.
        $date = trim($_POST['tanggal_kembali'] ?? '');

        // Memastikan ID transaksi dan tanggal pengembalian sudah diisi.
        if ($tid === '' || $date === '') {

            // Menghentikan proses jika salah satu data masih kosong.
            throw new Exception('Pilih transaksi dan tanggal pengembalian.');
        }

        // Memeriksa apakah format tanggal pengembalian sudah valid.
        // Fungsi isValidDate() berasal dari module_helper.php.
        if (!isValidDate($date)) {

            // Menampilkan pesan kesalahan jika format tanggal tidak sesuai.
            throw new Exception('Format tanggal pengembalian tidak valid.');
        }

        // Memastikan tanggal pengembalian tidak melebihi tanggal hari ini.
        // Fungsi todayDate() digunakan untuk mendapatkan tanggal saat ini.
        if ($date > todayDate()) {

            // Menghentikan proses jika admin memilih tanggal di masa depan.
            throw new Exception('Tanggal pengembalian tidak boleh melebihi hari ini.');
        }

        // MENGAMBIL DATA TRANSAKSI
        // Mengambil informasi transaksi berdasarkan ID transaksi yang dipilih admin.
        $tr = oneParam(

            // Menggunakan koneksi database yang sudah tersedia.
            $conn,

            // Mengambil ID transaksi, tanggal mulai sewa, tanggal selesai sewa,
            // dan ID mobil yang berkaitan dengan transaksi tersebut.
            // JOIN digunakan untuk menghubungkan transaksi dengan data reservasi.
            'SELECT t.id_transaksi,t.tanggal_mulai,t.tanggal_selesai,r.id_mobil
             FROM transaksisewa t
             JOIN reservasi r ON r.id_reservasi=t.id_reservasi
             WHERE t.id_transaksi=?',

            // Menentukan tipe parameter yang dikirim, yaitu string.
            's',

            // Mengirimkan ID transaksi sebagai nilai parameter query.
            [$tid]
        );

        // Memeriksa apakah transaksi yang dipilih ditemukan di database.
        if (!$tr) {

            // Menghentikan proses jika data transaksi tidak ditemukan.
            throw new Exception('Transaksi tidak ditemukan.');
        }

        // Memastikan tanggal pengembalian tidak lebih awal daripada tanggal mulai sewa.
        if ($date < $tr['tanggal_mulai']) {

            // Menampilkan tanggal mulai sewa sebagai batas tanggal pengembalian paling awal.
            throw new Exception('Tanggal kembali tidak boleh sebelum tanggal mulai sewa (' . $tr['tanggal_mulai'] . ').');
        }

        // MEMERIKSA DATA PENGEMBALIAN SEBELUMNYA
        // Memeriksa apakah transaksi tersebut sudah memiliki data pengembalian.
        if (
            oneParam(

                // Menggunakan koneksi database.
                $conn,

                // Mencari ID pengembalian berdasarkan ID transaksi.
                'SELECT id_pengembalian FROM pengembalian WHERE id_transaksi=?',

                // Parameter ID transaksi menggunakan tipe string.
                's',

                // Mengirimkan ID transaksi yang sedang diproses.
                [$tid]
            )
        ) {

            // Menolak proses jika transaksi sudah memiliki data pengembalian.
            // Dengan demikian, satu transaksi hanya dapat dicatat pengembaliannya satu kali.
            throw new Exception('Transaksi ini sudah memiliki data pengembalian.');
        }

        // MENGHITUNG KETERLAMBATAN
        // Menghitung selisih hari antara tanggal pengembalian dan tanggal selesai sewa.
        $late = max(

            // Nilai keterlambatan paling kecil adalah 0 hari.
            // Jika mobil dikembalikan lebih awal atau tepat waktu, hasilnya tetap 0.
            0,

            // Menghitung selisih waktu menggunakan strtotime().
            // Hasil pengurangan dibagi 86400 karena jumlah detik dalam satu hari.
            // (int) digunakan untuk mengubah hasil perhitungan menjadi bilangan bulat.
            (int)((strtotime($date) - strtotime($tr['tanggal_selesai'])) / 86400)
        );

        // Menentukan status pengembalian berdasarkan jumlah keterlambatan.
        // Jika terlambat lebih dari 0 hari, status menjadi TERLAMBAT.
        // Jika tidak terlambat, status menjadi DIKEMBALIKAN.
        $status = $late > 0 ? 'TERLAMBAT' : 'DIKEMBALIKAN';

        // MEMBUAT ID PENGEMBALIAN
        // Menghasilkan ID pengembalian baru dengan awalan KMB secara otomatis.
        // Fungsi nextId() berasal dari module_helper.php.
        $id = nextId($conn, 'pengembalian', 'id_pengembalian', 'KMB');

        // MEMULAI TRANSAKSI DATABASE
        // Memulai transaksi agar beberapa perubahan database dapat diproses sebagai satu kesatuan.
        mysqli_begin_transaction($conn);

        // Blok try digunakan untuk menjalankan penyimpanan pengembalian
        // dan perubahan status mobil dalam satu transaksi database.
        try {

            // MENYIMPAN DATA PENGEMBALIAN
            // Menjalankan perintah INSERT untuk memasukkan data pengembalian baru.
            runStmt(

                // Menggunakan koneksi database.
                $conn,

                // Memasukkan ID pengembalian, ID transaksi, tanggal kembali,
                // jumlah keterlambatan, dan status pengembalian ke tabel pengembalian.
                'INSERT INTO pengembalian
                (id_pengembalian,id_transaksi,tanggal_kembali,keterlambatan,status_pengembalian)
                VALUES(?,?,?,?,?)',

                // Menentukan tipe data setiap parameter:
                // s = string dan i = integer.
                'sssis',

                // Mengirimkan seluruh nilai yang akan disimpan ke database.
                [$id, $tid, $date, $late, $status]
            );

            // MEMPERBARUI STATUS MOBIL
            // Mengubah status mobil menjadi Tersedia setelah pengembalian berhasil dicatat.
            runStmt(

                // Menggunakan koneksi database.
                $conn,

                // Memperbarui status mobil pada tabel mobil.
                // Perubahan hanya dilakukan jika status sebelumnya adalah Disewa.
                "UPDATE mobil SET status_mobil='Tersedia'
                 WHERE id_mobil=? AND status_mobil='Disewa'",

                // Parameter ID mobil menggunakan tipe string.
                's',

                // Mengirimkan ID mobil yang berkaitan dengan transaksi pengembalian.
                [$tr['id_mobil']]
            );

            // Menyimpan seluruh perubahan database jika proses INSERT dan UPDATE berhasil.
            mysqli_commit($conn);

        // Menangkap kesalahan yang terjadi saat menyimpan pengembalian
        // atau memperbarui status mobil.
        } catch (Throwable $e) {

            // Membatalkan seluruh perubahan database jika salah satu proses mengalami kegagalan.
            // Dengan begitu, data pengembalian dan status mobil tidak tersimpan secara terpisah.
            mysqli_rollback($conn);

            // Meneruskan kesalahan agar ditangani oleh blok catch di bagian luar.
            throw $e;
        }

        // Menampilkan notifikasi berhasil setelah proses pengembalian selesai.
        // Pesan menampilkan ID pengembalian dan jumlah hari keterlambatan.
        flashMessage(
            'success',
            "Pengembalian $id berhasil dicatat. Keterlambatan: $late hari."
        );
    }

// Menangkap kesalahan yang terjadi selama proses pengembalian.
// Throwable mencakup Exception maupun jenis kesalahan PHP lainnya.
} catch (Throwable $e) {

    // Menyimpan pesan kesalahan agar ditampilkan kepada admin melalui notifikasi.
    flashMessage('error', $e->getMessage());
}

// REDIRECT SETELAH PROSES POST
// Memeriksa apakah halaman sebelumnya menerima permintaan menggunakan metode POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Mengarahkan admin kembali ke halaman pengembalian.
    // Redirect mencegah formulir terkirim ulang ketika halaman diperbarui.
    header('Location: pengembalian.php');

    // Menghentikan eksekusi kode setelah proses pengalihan halaman.
    exit;
}

// SINKRONISASI STATUS MOBIL
// Memperbaiki status mobil yang belum sesuai dengan kondisi transaksi aktif.
// Mobil yang masih memiliki transaksi tanpa data pengembalian akan diatur menjadi Disewa.
// Mobil dengan status Perawatan tidak akan diubah oleh proses ini.

// Menjalankan query UPDATE untuk menyinkronkan status mobil.
$sync = mysqli_query(

    // Menggunakan koneksi database.
    $conn,

    // Mengubah status mobil menjadi Disewa jika mobil masih memiliki transaksi aktif.
    "UPDATE mobil m
     SET m.status_mobil='Disewa'
     WHERE m.status_mobil<>'Perawatan'
     AND EXISTS (
         SELECT 1
         FROM reservasi r
         JOIN transaksisewa t ON t.id_reservasi=r.id_reservasi
         LEFT JOIN pengembalian k ON k.id_transaksi=t.id_transaksi
         WHERE r.id_mobil=m.id_mobil
         AND k.id_pengembalian IS NULL
     )"
);

// Memeriksa apakah query sinkronisasi status mobil berhasil dijalankan.
if (!$sync) {

    // Menghentikan proses dan menampilkan pesan kesalahan dari database
    // jika query UPDATE pertama gagal dijalankan.
    throw new Exception(mysqli_error($conn));
}

// MENYINKRONKAN STATUS MOBIL YANG SUDAH DIKEMBALIKAN
// Memastikan mobil yang tidak lagi memiliki transaksi aktif berstatus Tersedia.
$syncReturned = mysqli_query(

    // Menggunakan koneksi database.
    $conn,

    // Mengubah status mobil menjadi Tersedia.
    "UPDATE mobil m
     SET m.status_mobil='Tersedia'
     WHERE m.status_mobil='Disewa'
     AND NOT EXISTS (
         SELECT 1
         FROM reservasi r
         JOIN transaksisewa t ON t.id_reservasi=r.id_reservasi
         LEFT JOIN pengembalian k ON k.id_transaksi=t.id_transaksi
         WHERE r.id_mobil=m.id_mobil
         AND k.id_pengembalian IS NULL
     )"
);

// Memeriksa apakah query sinkronisasi mobil yang sudah dikembalikan berhasil dijalankan.
if (!$syncReturned) {

    // Menghentikan proses dan menampilkan pesan kesalahan dari database
    // jika query UPDATE kedua gagal dijalankan.
    throw new Exception(mysqli_error($conn));
}

// MENGAMBIL TRANSAKSI YANG BELUM DIKEMBALIKAN
// Mengambil daftar transaksi yang belum memiliki data pengembalian.
// Data ini digunakan sebagai pilihan transaksi pada formulir tambah pengembalian.
$transactions = rows(

    // Menggunakan koneksi database.
    $conn,

    // Mengambil ID transaksi, tanggal selesai sewa, nama pelanggan, dan merek mobil.
    'SELECT t.id_transaksi,t.tanggal_selesai,
            COALESCE(r.snapshot_nama_penyewa,p.nama_penyewa) AS nama_penyewa,
            COALESCE(r.snapshot_merk_mobil,m.merk_mobil) AS merk_mobil
     FROM transaksisewa t
     JOIN reservasi r ON t.id_reservasi=r.id_reservasi
     JOIN penyewa p ON r.id_penyewa=p.id_penyewa
     JOIN mobil m ON r.id_mobil=m.id_mobil
     LEFT JOIN pengembalian k ON t.id_transaksi=k.id_transaksi
     WHERE k.id_pengembalian IS NULL
     ORDER BY t.tanggal_selesai'
);

// MENGAMBIL RIWAYAT PENGEMBALIAN
// Mengambil seluruh data pengembalian yang sudah tercatat untuk ditampilkan pada tabel riwayat.
$data = rows(

    // Menggunakan koneksi database.
    $conn,

    // Mengambil seluruh kolom dari tabel pengembalian menggunakan k.*,
    // serta ID transaksi, nama pelanggan, dan merek mobil.
    'SELECT k.*,t.id_transaksi,COALESCE(r.snapshot_nama_penyewa,p.nama_penyewa) AS nama_penyewa,
            COALESCE(r.snapshot_merk_mobil,m.merk_mobil) AS merk_mobil
     FROM pengembalian k
     JOIN transaksisewa t ON k.id_transaksi=t.id_transaksi
     JOIN reservasi r ON t.id_reservasi=r.id_reservasi
     JOIN penyewa p ON r.id_penyewa=p.id_penyewa
     JOIN mobil m ON r.id_mobil=m.id_mobil
     ORDER BY k.tanggal_kembali DESC'
);

// Menampilkan kerangka halaman menggunakan fungsi beginPage().
// Parameter pertama merupakan judul halaman.
// Parameter kedua merupakan deskripsi halaman.
// Parameter ketiga menentukan menu sidebar yang sedang aktif.
beginPage(
    'Pengembalian',
    'Catat pengembalian mobil dari transaksi sewa.',
    'pengembalian'
);
?>

<!-- BAGIAN KONTEN HALAMAN PENGEMBALIAN -->
<!-- Menampilkan judul halaman dan penjelasan singkat mengenai pengembalian mobil. -->
<div class="module-intro">
    <div>

        <!-- Judul utama bagian data pengembalian. -->
        <h2>Data Pengembalian</h2>

        <!-- Penjelasan bahwa sistem menghitung keterlambatan berdasarkan tanggal selesai sewa. -->
        <p>Sistem menghitung keterlambatan berdasarkan tanggal selesai sewa.</p>
    </div>
</div>

<!-- BAGIAN FORM TAMBAH PENGEMBALIAN -->
<!-- Panel ini digunakan sebagai wadah formulir untuk mencatat pengembalian mobil. -->
<div class="module-panel module-form-wrap">

    <!-- Judul formulir tambah pengembalian. -->
    <h3>Tambah Pengembalian</h3>

    <!-- Formulir menggunakan metode POST untuk mengirim data pengembalian ke halaman ini. -->
    <form method="POST" class="module-form">

        <!-- Input tersembunyi untuk menentukan aksi yang akan diproses PHP.
             Nilai save menunjukkan bahwa admin sedang menyimpan data pengembalian. -->
        <input type="hidden" name="action" value="save">

        <!-- Label sekaligus wadah untuk pilihan transaksi sewa. -->
        <label>
            Transaksi Sewa

            <!-- Dropdown untuk memilih transaksi yang belum memiliki data pengembalian.
                 required membuat pilihan transaksi wajib diisi. -->
            <select name="id_transaksi" required>

                <!-- Pilihan awal yang ditampilkan sebelum admin memilih transaksi. -->
                <option value="">Pilih transaksi yang belum dikembalikan</option>

                <!-- Melakukan perulangan untuk menampilkan seluruh transaksi yang belum dikembalikan. -->
                <?php foreach ($transactions as $t): ?>

                    <!-- Menampilkan setiap transaksi sebagai pilihan pada dropdown. -->
                    <!-- ID transaksi digunakan sebagai nilai yang dikirim ke PHP. -->
                    <option value="<?=h($t['id_transaksi'])?>">

                        <!-- Menampilkan ID transaksi, nama pelanggan, merek mobil,
                             dan tanggal selesai sewa sebagai informasi batas pengembalian.
                             h() digunakan untuk mengamankan teks yang ditampilkan. -->
                        <?=h(
                            $t['id_transaksi'] . ' - ' .
                            $t['nama_penyewa'] . ' - ' .
                            $t['merk_mobil'] . ' (Batas: ' .
                            $t['tanggal_selesai'] . ')'
                        )?>
                    </option>

                <!-- Mengakhiri perulangan daftar transaksi. -->
                <?php endforeach; ?>
            </select>
        </label>

        <!-- Label untuk mengisi tanggal pengembalian mobil. -->
        <label>
            Tanggal Kembali

            <!-- Input tanggal untuk mencatat kapan mobil dikembalikan. -->
            <!-- value mengisi tanggal hari ini secara otomatis. -->
            <!-- max membatasi tanggal agar tidak melebihi hari ini. -->
            <!-- required menjadikan tanggal wajib diisi. -->
            <input
                type="date"
                name="tanggal_kembali"
                value="<?=h(todayDate())?>"
                max="<?=h(todayDate())?>"
                required
            >
        </label>

        <!-- Wadah untuk tombol aksi formulir. -->
        <div class="form-actions">

            <!-- Tombol untuk mengirim formulir dan menyimpan data pengembalian. -->
            <button class="primary-btn" type="submit">

                <!-- Menampilkan ikon tambah menggunakan Lucide Icons. -->
                <i data-lucide="plus"></i>

                <!-- Teks yang ditampilkan pada tombol simpan pengembalian. -->
                Simpan Pengembalian
            </button>
        </div>
    </form>
</div>

<!-- BAGIAN RIWAYAT PENGEMBALIAN -->
<!-- Panel ini digunakan untuk menampilkan seluruh data pengembalian yang sudah tercatat. -->
<div class="module-panel">

    <!-- Toolbar berisi judul riwayat, jumlah data, dan kolom pencarian. -->
    <div class="module-toolbar">
        <div>

            <!-- Judul bagian tabel riwayat pengembalian. -->
            <h3>Riwayat Pengembalian</h3>

            <!-- Menghitung dan menampilkan jumlah seluruh data pengembalian. -->
            <p class="muted">Total <?=count($data)?> pengembalian</p>
        </div>

        <!-- Wadah kolom pencarian untuk memfilter data pengembalian pada tabel. -->
        <div class="module-search">

            <!-- Ikon pencarian menggunakan Lucide Icons. -->
            <i data-lucide="search"></i>

            <!-- Input pencarian yang digunakan JavaScript untuk memfilter baris tabel.
                 ID searchTable menjadi pengenal elemen input tersebut. -->
            <input
                id="searchTable"
                type="search"
                placeholder="Cari pengembalian, pelanggan..."
            >
        </div>
    </div>

    <!-- Wadah tabel agar tampilan tabel dapat diatur melalui CSS. -->
    <div class="module-table">

        <!-- Tabel untuk menampilkan riwayat pengembalian.
             ID dataTable digunakan JavaScript untuk mengakses isi tabel. -->
        <table id="dataTable">

            <!-- Bagian kepala tabel yang berisi nama setiap kolom. -->
            <thead>
                <tr>

                    <!-- Kolom untuk menampilkan ID pengembalian. -->
                    <th>ID Pengembalian</th>

                    <!-- Kolom untuk menampilkan ID transaksi sewa. -->
                    <th>ID Transaksi</th>

                    <!-- Kolom untuk menampilkan nama pelanggan. -->
                    <th>Pelanggan</th>

                    <!-- Kolom untuk menampilkan merek mobil yang dikembalikan. -->
                    <th>Mobil</th>

                    <!-- Kolom untuk menampilkan tanggal mobil dikembalikan. -->
                    <th>Tanggal Kembali</th>

                    <!-- Kolom untuk menampilkan jumlah hari keterlambatan. -->
                    <th>Terlambat</th>

                    <!-- Kolom untuk menampilkan status pengembalian. -->
                    <th>Status</th>
                </tr>
            </thead>

            <!-- Bagian isi tabel yang menampilkan data pengembalian dari database. -->
            <tbody>

                <!-- Memeriksa apakah data pengembalian kosong atau belum tersedia. -->
                <?php if (!$data): ?>

                    <!-- Menampilkan pesan jika belum ada data pengembalian.
                         colspan="7" membuat pesan memenuhi seluruh tujuh kolom tabel. -->
                    <tr>
                        <td colspan="7" class="empty-row">Belum ada pengembalian.</td>
                    </tr>

                <!-- Mengakhiri kondisi pemeriksaan data kosong. -->
                <?php endif; ?>

                <!-- Melakukan perulangan untuk menampilkan setiap data pengembalian. -->
                <?php foreach ($data as $r): ?>
                    <tr>

                        <!-- Menampilkan ID pengembalian dengan fungsi h() untuk mengamankan output. -->
                        <td><?=h($r['id_pengembalian'])?></td>

                        <!-- Menampilkan ID transaksi yang berkaitan dengan pengembalian. -->
                        <td><?=h($r['id_transaksi'])?></td>

                        <!-- Menampilkan nama pelanggan yang melakukan penyewaan mobil. -->
                        <td><?=h($r['nama_penyewa'])?></td>

                        <!-- Menampilkan merek mobil yang dikembalikan. -->
                        <td><?=h($r['merk_mobil'])?></td>

                        <!-- Menampilkan tanggal pengembalian yang tercatat di database. -->
                        <td><?=h($r['tanggal_kembali'])?></td>

                        <!-- Menampilkan jumlah keterlambatan dan menambahkan keterangan hari. -->
                        <td><?=h($r['keterlambatan'])?> hari</td>

                        <!-- Kolom untuk menampilkan status pengembalian. -->
                        <td>

                            <!-- Menampilkan label status dengan class CSS berdasarkan kondisi.
                                 Jika status TERLAMBAT, menggunakan class warning berwarna merah.
                                 Jika bukan TERLAMBAT, menggunakan class success berwarna hijau. -->
                            <span class="status <?=$r['status_pengembalian'] === 'TERLAMBAT' ? 'warning' : 'success'?>">

                                <!-- Menampilkan teks status pengembalian dari database.
                                     h() digunakan untuk mengamankan teks yang ditampilkan. -->
                                <?=h($r['status_pengembalian'])?>
                            </span>
                        </td>
                    </tr>

                <!-- Mengakhiri perulangan data pengembalian. -->
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// BAGIAN JAVASCRIPT UNTUK PENCARIAN RIWAYAT PENGEMBALIAN

// Mengambil elemen input pencarian berdasarkan ID searchTable.
// Event listener digunakan untuk menjalankan fungsi setiap kali isi pencarian berubah.
document.getElementById('searchTable').addEventListener('input', function() {

    // Mengambil teks yang dimasukkan admin pada kolom pencarian.
    // toLowerCase() mengubah teks menjadi huruf kecil agar pencarian tidak membedakan huruf besar dan kecil.
    const q = this.value.toLowerCase();

    // Mengambil seluruh baris tabel yang berada di dalam bagian tbody.
    // Setiap baris akan diperiksa berdasarkan teks yang terdapat di dalamnya.
    document.querySelectorAll('#dataTable tbody tr').forEach(row => {

        // Membandingkan isi teks pada baris dengan kata yang dimasukkan pada kolom pencarian.
        // Jika teks baris mengandung kata pencarian, baris tetap ditampilkan.
        // Jika tidak ditemukan, baris disembunyikan dengan mengubah display menjadi none.
        row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>

<?php
// Mengakhiri tampilan halaman dengan fungsi endPage() dari module_helper.php.
// Fungsi ini menutup kerangka halaman yang sebelumnya dibuka melalui beginPage().
endPage();
?>
