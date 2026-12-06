
<?php
// ======================================================
// MODUL DENDA
// Menu: Denda
// Fungsi: Mengelola pencatatan denda berdasarkan data pengembalian,
// mengambil data pengembalian, dan menampilkan daftar riwayat denda.
// ======================================================

// Memanggil file helper yang berisi fungsi umum seperti koneksi database,
// validasi tanggal, query database, notifikasi, dan pengaturan halaman.
require_once 'module_helper.php';

// ======================================================
// 1. PROSES TAMBAH DENDA
// Bagian ini digunakan ketika admin mengisi dan mengirim
// formulir Tambah Denda.
// ======================================================

try {
    // Memeriksa apakah halaman menerima permintaan menggunakan metode POST.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Memastikan aksi yang dikirim dari formulir adalah save.
        // Jika bukan, proses akan dihentikan dengan pesan kesalahan.
        if (($_POST['action'] ?? '') !== 'save') {
            throw new Exception('Aksi denda tidak dikenali.');
        }

        // Mengambil ID pengembalian dari formulir dan menghapus spasi di awal/akhir.
        $kid = trim($_POST['id_pengembalian'] ?? '');

        // Mengambil tanggal denda yang dimasukkan oleh admin.
        $date = trim($_POST['tanggal_denda'] ?? '');

        // Mengambil jenis denda yang dimasukkan oleh admin.
        $jenis = trim($_POST['jenis_denda'] ?? '');

        // Mengambil keterangan tambahan mengenai denda.
        $note = trim($_POST['keterangan'] ?? '');

        // Mengambil jumlah denda sebagai teks terlebih dahulu,
        // kemudian menghapus spasi di awal dan akhir.
        $amountRaw = trim((string)($_POST['jumlah_denda'] ?? ''));

        // Memastikan ID pengembalian, tanggal, jenis, dan jumlah denda sudah diisi.
        if ($kid === '' || $date === '' || $jenis === '' || $amountRaw === '') {
            throw new Exception('Lengkapi data denda.');
        }

        // Memeriksa apakah format tanggal denda sudah sesuai dan merupakan tanggal valid.
        if (!isValidDate($date)) {
            throw new Exception('Format tanggal denda tidak valid.');
        }

        // Memastikan tanggal denda tidak melebihi tanggal hari ini.
        if ($date > todayDate()) {
            throw new Exception('Tanggal denda tidak boleh melebihi hari ini.');
        }

        // Membatasi panjang tulisan jenis denda maksimal 20 karakter.
        if (mb_strlen($jenis) > 20) {
            throw new Exception('Jenis denda maksimal 20 karakter.');
        }

        // Memeriksa apakah jumlah denda berupa angka,
        // memiliki nilai terbatas, lebih besar dari nol,
        // dan tidak melebihi batas nominal yang ditentukan sistem.
        if (
            !is_numeric($amountRaw) ||
            !is_finite((float)$amountRaw) ||
            (float)$amountRaw <= 0 ||
            (float)$amountRaw > 99999999.99
        ) {
            throw new Exception('Jumlah denda harus berupa angka lebih dari nol dan tidak melebihi batas sistem.');
        }

        // Mengambil data pengembalian berdasarkan ID yang dipilih admin.
        // Data yang diambil berupa ID pengembalian dan tanggal pengembalian.
        $ret = oneParam(
            $conn,
            'SELECT id_pengembalian,tanggal_kembali
             FROM pengembalian
             WHERE id_pengembalian=?',
            's',
            [$kid]
        );

        // Memastikan ID pengembalian yang dipilih benar-benar tersedia di database.
        if (!$ret) {
            throw new Exception('Data pengembalian tidak ditemukan.');
        }

        // Memastikan tanggal denda tidak lebih awal daripada tanggal pengembalian.
        // Tujuannya agar pencatatan denda sesuai dengan waktu pengembalian kendaraan.
        if ($date < $ret['tanggal_kembali']) {
            throw new Exception(
                'Tanggal denda tidak boleh sebelum tanggal pengembalian (' .
                $ret['tanggal_kembali'] . ').'
            );
        }

        // Membuat ID denda baru secara otomatis dengan awalan DND.
        $id = nextId($conn, 'denda', 'id_denda', 'DND');

        // Mengubah jumlah denda dari teks menjadi tipe data angka desimal.
        $amount = (float)$amountRaw;

        // Menyimpan data denda baru ke tabel denda.
        // Data yang disimpan meliputi ID denda, ID pengembalian,
        // tanggal, jenis, keterangan, dan jumlah denda.
        runStmt(
            $conn,
            'INSERT INTO denda
            (id_denda,id_pengembalian,tanggal_denda,jenis_denda,keterangan,jumlah_denda)
            VALUES(?,?,?,?,?,?)',
            'sssssd',
            [$id, $kid, $date, $jenis, $note, $amount]
        );

        // Menampilkan notifikasi berhasil setelah data denda berhasil disimpan.
        // Pesan juga mengingatkan admin untuk mencatat pembayaran denda
        // melalui menu Pembayaran jika pelanggan sudah membayarnya.
        flashMessage(
            'success',
            "Denda $id berhasil dicatat. Jika sudah dibayar, catat juga sebagai pembayaran jenis DENDA di halaman Pembayaran."
        );
    }

// Menangkap kesalahan yang terjadi selama proses penambahan denda.
} catch (Throwable $e) {

    // Menampilkan notifikasi kesalahan sesuai pesan yang dihasilkan proses validasi.
    flashMessage('error', $e->getMessage());
}

// Memeriksa apakah permintaan yang diterima menggunakan metode POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Mengarahkan kembali admin ke halaman denda setelah formulir diproses.
    header('Location: denda.php');

    // Menghentikan proses PHP setelah pengalihan halaman.
    exit;
}


// ======================================================
// 2. MENGAMBIL DATA PENGEMBALIAN
// Bagian ini digunakan untuk menampilkan pilihan data
// pengembalian pada formulir Tambah Denda.
// ======================================================

// Mengambil data pengembalian beserta nama pelanggan dan merek mobil.
// Data digabungkan menggunakan JOIN agar informasi dari beberapa tabel
// dapat ditampilkan dalam satu daftar.
$returns = rows(
    $conn,
    'SELECT k.id_pengembalian,k.tanggal_kembali,
            COALESCE(r.snapshot_nama_penyewa,p.nama_penyewa) AS nama_penyewa,
            COALESCE(r.snapshot_merk_mobil,m.merk_mobil) AS merk_mobil
     FROM pengembalian k
     JOIN transaksisewa t ON k.id_transaksi=t.id_transaksi
     JOIN reservasi r ON t.id_reservasi=r.id_reservasi
     JOIN penyewa p ON r.id_penyewa=p.id_penyewa
     JOIN mobil m ON r.id_mobil=m.id_mobil
     ORDER BY k.tanggal_kembali DESC'
);


// ======================================================
// 3. MENGAMBIL DAFTAR DENDA
// Bagian ini digunakan untuk menampilkan seluruh riwayat
// denda yang sudah tercatat di database.
// ======================================================

// Mengambil seluruh data denda beserta informasi pengembalian,
// transaksi, pelanggan, dan mobil yang berkaitan dengan denda tersebut.
// Hasilnya diurutkan berdasarkan tanggal denda dari yang terbaru.
$data = rows(
    $conn,
    'SELECT d.*,k.id_transaksi,COALESCE(r.snapshot_nama_penyewa,p.nama_penyewa) AS nama_penyewa,
            COALESCE(r.snapshot_merk_mobil,m.merk_mobil) AS merk_mobil
     FROM denda d
     JOIN pengembalian k ON d.id_pengembalian=k.id_pengembalian
     JOIN transaksisewa t ON k.id_transaksi=t.id_transaksi
     JOIN reservasi r ON t.id_reservasi=r.id_reservasi
     JOIN penyewa p ON r.id_penyewa=p.id_penyewa
     JOIN mobil m ON r.id_mobil=m.id_mobil
     ORDER BY d.tanggal_denda DESC'
);


// ======================================================
// 4. MEMULAI HALAMAN DENDA
// Bagian ini mengatur judul halaman, deskripsi,
// dan menu sidebar yang sedang aktif.
// ======================================================

// Menampilkan kerangka halaman menggunakan fungsi beginPage.
// Parameter pertama adalah judul halaman, parameter kedua deskripsi,
// dan parameter ketiga menentukan menu sidebar yang aktif.
beginPage(
    'Denda',
    'Kelola denda keterlambatan atau kerusakan kendaraan.',
    'denda'
);
?>

<!-- =====================================================
     5. BAGIAN PENGENALAN HALAMAN
     Menampilkan judul dan penjelasan singkat menu Denda.
====================================================== -->

<div class="module-intro">
    <div>
        <!-- Judul utama halaman Denda. -->
        <h2>Data Denda</h2>

        <!-- Penjelasan fungsi halaman untuk admin. -->
        <p>Catat denda jika ada keterlambatan atau kondisi kendaraan yang memerlukan biaya tambahan.</p>
    </div>
</div>


<!-- =====================================================
     6. FORM TAMBAH DENDA
     Digunakan admin untuk memasukkan data denda baru.
====================================================== -->

<div class="module-panel module-form-wrap">

    <!-- Judul bagian formulir. -->
    <h3>Tambah Denda</h3>

    <!-- Formulir menggunakan metode POST untuk mengirim data ke halaman ini. -->
    <form method="POST" class="module-form">

        <!-- Input tersembunyi untuk menandai bahwa aksi formulir adalah save. -->
        <input type="hidden" name="action" value="save">

        <!-- Label dan pilihan data pengembalian yang dikenakan denda. -->
        <label>
            Data Pengembalian

            <!-- Dropdown untuk memilih ID pengembalian dari database. -->
            <select name="id_pengembalian" required>

                <!-- Pilihan awal sebelum admin menentukan data pengembalian. -->
                <option value="">Pilih pengembalian</option>

                <!-- Mengulang seluruh data pengembalian yang sudah diambil sebelumnya. -->
                <?php foreach ($returns as $r): ?>

                    <!-- Menampilkan ID pengembalian, nama pelanggan, dan merek mobil. -->
                    <option value="<?=h($r['id_pengembalian'])?>">
                        <?=h(
                            $r['id_pengembalian'] . ' - ' .
                            $r['nama_penyewa'] . ' - ' .
                            $r['merk_mobil']
                        )?>
                    </option>

                <!-- Mengakhiri perulangan data pengembalian. -->
                <?php endforeach; ?>

            </select>
        </label>

        <!-- Input untuk menentukan jenis denda. -->
        <label>
            Jenis Denda

            <!-- Admin dapat mengisi jenis denda dengan maksimal 20 karakter. -->
            <input
                name="jenis_denda"
                maxlength="20"
                placeholder="Contoh: Keterlambatan"
                required
            >
        </label>

        <!-- Input untuk menentukan tanggal pencatatan denda. -->
        <label>
            Tanggal Denda

            <!--
                type date menampilkan pemilih tanggal.
                Nilai awal menggunakan tanggal hari ini.
                Atribut max membatasi tanggal agar tidak melewati hari ini.
            -->
            <input
                type="date"
                name="tanggal_denda"
                value="<?=h(todayDate())?>"
                max="<?=h(todayDate())?>"
                required
            >
        </label>

        <!-- Input untuk menentukan nominal denda dalam rupiah. -->
        <label>
            Jumlah Denda (Rp)

            <!--
                type number membatasi input menjadi angka.
                min menentukan nominal terkecil.
                max menentukan nominal terbesar.
                step mengizinkan angka dengan dua digit desimal.
            -->
            <input
                type="number"
                name="jumlah_denda"
                min="0.01"
                max="99999999.99"
                step="0.01"
                required
            >
        </label>

        <!-- Input keterangan dibuat selebar area formulir. -->
        <label style="grid-column:1/-1">
            Keterangan

            <!-- Keterangan bersifat opsional sehingga tidak menggunakan required. -->
            <textarea
                name="keterangan"
                placeholder="Keterangan tambahan (opsional)"
            ></textarea>
        </label>

        <!-- Area tombol untuk mengirim formulir. -->
        <div class="form-actions">

            <!-- Tombol untuk menyimpan data denda. -->
            <button class="primary-btn" type="submit">

                <!-- Ikon tambah pada tombol. -->
                <i data-lucide="plus"></i>Simpan Denda

            </button>
        </div>

    </form>
</div>


<!-- =====================================================
     7. TABEL DAFTAR DENDA
     Menampilkan riwayat denda yang sudah tersimpan
     di dalam database.
====================================================== -->

<div class="module-panel">

    <!-- Bagian atas tabel yang berisi judul, jumlah data, dan pencarian. -->
    <div class="module-toolbar">

        <div>

            <!-- Judul tabel daftar denda. -->
            <h3>Daftar Denda</h3>

            <!-- Menghitung dan menampilkan jumlah seluruh data denda. -->
            <p class="muted">Total <?=count($data)?> denda</p>

        </div>

        <!-- Area pencarian data denda. -->
        <div class="module-search">

            <!-- Ikon pencarian. -->
            <i data-lucide="search"></i>

            <!-- Input pencarian yang akan diproses menggunakan JavaScript. -->
            <input id="searchTable" type="search"
                   placeholder="Cari denda, pelanggan...">

        </div>

    </div>


    <!-- Pembungkus tabel agar dapat digulir secara horizontal jika diperlukan. -->
    <div class="module-table">

        <!-- Tabel daftar denda dengan ID untuk kebutuhan pencarian JavaScript. -->
        <table id="dataTable">

            <!-- Bagian kepala tabel yang berisi nama setiap kolom. -->
            <thead>
                <tr>
                    <th>ID Denda</th>
                    <th>ID Pengembalian</th>
                    <th>Transaksi</th>
                    <th>Pelanggan</th>
                    <th>Mobil</th>
                    <th>Tanggal</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Keterangan</th>
                </tr>
            </thead>

            <!-- Bagian isi tabel untuk menampilkan data dari database. -->
            <tbody>

                <!-- Memeriksa apakah belum ada data denda yang ditemukan. -->
                <?php if (!$data): ?>

                    <!-- Menampilkan pesan jika daftar denda masih kosong. -->
                    <tr>
                        <td colspan="9" class="empty-row">Belum ada denda.</td>
                    </tr>

                <!-- Mengambil setiap data denda jika tersedia. -->
                <?php endif; ?>

                <?php foreach ($data as $r): ?>

                    <!-- Membuat satu baris tabel untuk setiap data denda. -->
                    <tr>

                        <!-- Menampilkan ID denda. -->
                        <td><?=h($r['id_denda'])?></td>

                        <!-- Menampilkan ID pengembalian yang berkaitan dengan denda. -->
                        <td><?=h($r['id_pengembalian'])?></td>

                        <!-- Menampilkan ID transaksi penyewaan. -->
                        <td><?=h($r['id_transaksi'])?></td>

                        <!-- Menampilkan nama pelanggan yang dikenakan denda. -->
                        <td><?=h($r['nama_penyewa'])?></td>

                        <!-- Menampilkan merek mobil yang disewa. -->
                        <td><?=h($r['merk_mobil'])?></td>

                        <!-- Menampilkan tanggal pencatatan denda. -->
                        <td><?=h($r['tanggal_denda'])?></td>

                        <!-- Menampilkan jenis denda. -->
                        <td><?=h($r['jenis_denda'])?></td>

                        <!-- Menampilkan jumlah denda dengan format rupiah dan pemisah ribuan. -->
                        <td>Rp <?=number_format((float)$r['jumlah_denda'], 0, ',', '.')?></td>

                        <!-- Menampilkan keterangan tambahan mengenai denda. -->
                        <td><?=h($r['keterangan'])?></td>

                    </tr>

                <!-- Mengakhiri perulangan seluruh data denda. -->
                <?php endforeach; ?>

            </tbody>
        </table>
    </div>
</div>


<!-- =====================================================
     8. JAVASCRIPT PENCARIAN DATA DENDA
     Digunakan untuk mencari data secara langsung
     berdasarkan tulisan yang terdapat pada tabel.
====================================================== -->

<script>

// Mengambil elemen input pencarian berdasarkan ID searchTable.
// Event input dijalankan setiap kali admin mengetik atau menghapus tulisan.
document.getElementById('searchTable').addEventListener('input', function() {

    // Mengambil kata kunci pencarian dan mengubahnya menjadi huruf kecil.
    const q = this.value.toLowerCase();

    // Mengambil seluruh baris pada bagian isi tabel.
    document.querySelectorAll('#dataTable tbody tr').forEach(row => {

        // Membandingkan isi setiap baris dengan kata kunci pencarian.
        // Jika cocok, baris ditampilkan.
        // Jika tidak cocok, baris disembunyikan.
        row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';

    });
});

</script>


<?php

// ======================================================
// 9. MENUTUP HALAMAN DENDA
// Memanggil fungsi endPage untuk mengakhiri kerangka
// halaman yang sebelumnya dibuka dengan beginPage.
// ======================================================

endPage();

?>
