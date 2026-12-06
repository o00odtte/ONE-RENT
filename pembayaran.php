
<?php
// MODUL PEMBAYARAN: digunakan untuk mencatat pembayaran pelunasan sewa dan pembayaran denda,
// serta menampilkan seluruh riwayat pembayaran yang sudah tersimpan di database.

// Memanggil helper modul yang berisi fungsi umum seperti koneksi database,
// validasi tanggal, pengelolaan notifikasi, dan fungsi untuk menjalankan query.
require_once 'module_helper.php';

// PROSES TAMBAH PEMBAYARAN
// Blok try digunakan untuk menjalankan proses pembayaran dan menangani kesalahan
// yang mungkin terjadi selama validasi maupun penyimpanan data.
try {
    // Memeriksa apakah halaman menerima permintaan menggunakan metode POST.
    // Metode POST digunakan ketika admin mengirimkan formulir pembayaran.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Memastikan aksi yang dikirim melalui formulir adalah 'save'.
        // Jika aksi tidak sesuai, proses dihentikan dengan menampilkan pesan kesalahan.
        if (($_POST['action'] ?? '') !== 'save') {
            throw new Exception('Aksi pembayaran tidak dikenali.');
        }

        // Mengambil ID transaksi dari formulir dan menghapus spasi di awal maupun akhir.
        $tid = trim($_POST['id_transaksi'] ?? '');

        // Mengambil tanggal pembayaran yang dimasukkan oleh admin.
        $date = trim($_POST['tanggal_pembayaran'] ?? '');

        // Mengambil jenis pembayaran, yaitu pelunasan atau denda.
        $jenis = $_POST['jenis_pembayaran'] ?? '';

        // Mengambil metode pembayaran, yaitu cash, transfer, atau e-wallet.
        $method = $_POST['metode_pembayaran'] ?? '';

        // Mengambil jumlah pembayaran dari formulir.
        // Nilai diubah menjadi string terlebih dahulu agar dapat diproses dengan trim().
        $amountRaw = trim((string)($_POST['jumlah_pembayaran'] ?? ''));

        // Memeriksa kelengkapan dan kesesuaian seluruh data yang dikirimkan.
        if (
            // Memastikan ID transaksi, tanggal pembayaran, dan jumlah pembayaran tidak kosong.
            $tid === '' || $date === '' || $amountRaw === '' ||

            // Memastikan jenis pembayaran hanya boleh PELUNASAN atau DENDA.
            !in_array($jenis, ['PELUNASAN', 'DENDA'], true) ||

            // Memastikan metode pembayaran hanya boleh CASH, TRANSFER, atau E-WALLET.
            !in_array($method, ['CASH', 'TRANSFER', 'E-WALLET'], true)
        ) {
            // Menghentikan proses jika terdapat data kosong atau pilihan yang tidak sesuai.
            throw new Exception('Periksa kembali seluruh data pembayaran.');
        }

        // Memeriksa apakah format tanggal pembayaran sudah valid.
        // Fungsi isValidDate() berasal dari module_helper.php.
        if (!isValidDate($date)) {
            throw new Exception('Format tanggal pembayaran tidak valid.');
        }

        // Memastikan tanggal pembayaran tidak melebihi tanggal hari ini.
        // Fungsi todayDate() digunakan untuk mendapatkan tanggal saat ini.
        if ($date > todayDate()) {
            throw new Exception('Tanggal pembayaran tidak boleh melebihi hari ini.');
        }

        // Memvalidasi jumlah pembayaran yang dimasukkan oleh admin.
        if (
            // Memastikan jumlah pembayaran harus berupa angka.
            !is_numeric($amountRaw) ||

            // Memastikan angka yang dimasukkan merupakan angka yang valid dan bukan INF atau NAN.
            !is_finite((float)$amountRaw) ||

            // Memastikan jumlah pembayaran harus lebih besar dari nol.
            (float)$amountRaw <= 0 ||

            // Memastikan jumlah pembayaran tidak melebihi batas maksimum sistem.
            (float)$amountRaw > 99999999.99
        ) {
            // Menghentikan proses jika jumlah pembayaran tidak memenuhi ketentuan.
            throw new Exception('Jumlah pembayaran harus berupa angka lebih dari nol dan tidak melebihi batas sistem.');
        }

        // Mengubah jumlah pembayaran menjadi tipe data float agar dapat digunakan dalam perhitungan.
        $amount = (float)$amountRaw;

        // Mengambil informasi transaksi berdasarkan ID transaksi yang dipilih admin.
        // Data yang diambil meliputi ID transaksi, total harga, dan tanggal reservasi.
        $tr = oneParam(
            // Menggunakan koneksi database.
            $conn,

            // Mengambil data transaksi dan menghubungkannya dengan tabel reservasi.
            // JOIN digunakan agar tanggal reservasi dapat diperoleh dari transaksi terkait.
            'SELECT t.id_transaksi,t.total_harga,r.tanggal_reservasi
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
            throw new Exception('Transaksi tidak ditemukan.');
        }

        // Memastikan tanggal pembayaran tidak lebih awal daripada tanggal reservasi.
        // Pembayaran hanya boleh dicatat pada tanggal reservasi atau setelahnya.
        if ($date < $tr['tanggal_reservasi']) {
            throw new Exception('Tanggal pembayaran tidak boleh sebelum tanggal reservasi (' . $tr['tanggal_reservasi'] . ').');
        }

        // MEMERIKSA JENIS PEMBAYARAN
        // Jika jenis pembayaran adalah PELUNASAN, sistem menjalankan validasi pelunasan.
        if ($jenis === 'PELUNASAN') {

            // Memeriksa apakah transaksi tersebut sudah memiliki pembayaran pelunasan.
            // LIMIT 1 digunakan karena sistem hanya perlu mengetahui apakah datanya sudah ada.
            if (
                oneParam(
                    // Menggunakan koneksi database.
                    $conn,

                    // Mencari data pembayaran dengan ID transaksi yang sama
                    // dan jenis pembayaran PELUNASAN.
                    "SELECT id_pembayaran FROM pembayaran
                     WHERE id_transaksi=? AND jenis_pembayaran='PELUNASAN'
                     LIMIT 1",

                    // Parameter ID transaksi menggunakan tipe string.
                    's',

                    // Mengirimkan ID transaksi yang sedang diproses.
                    [$tid]
                )
            ) {
                // Menolak pembayaran jika pelunasan untuk transaksi tersebut sudah tercatat.
                // Ketentuan ini membuat pelunasan hanya dapat dilakukan satu kali.
                throw new Exception('Pelunasan untuk transaksi ini sudah tercatat. Pelunasan hanya boleh satu kali.');
            }

            // Memastikan jumlah pembayaran pelunasan sama dengan total harga sewa.
            // Toleransi 0.009 digunakan untuk menghindari perbedaan kecil akibat tipe data desimal.
            if (abs($amount - (float)$tr['total_harga']) > 0.009) {

                // Menampilkan pesan kesalahan sekaligus total harga sewa yang harus dibayarkan.
                // number_format() digunakan untuk menampilkan angka dengan format rupiah.
                throw new Exception(
                    'Jumlah pelunasan harus sama dengan total harga sewa: Rp ' .
                    number_format((float)$tr['total_harga'], 0, ',', '.') . '.'
                );
            }

        // Jika jenis pembayaran bukan PELUNASAN, sistem akan memproses pembayaran DENDA.
        } else {

            // Memeriksa apakah pembayaran denda untuk transaksi tersebut sudah pernah dicatat.
            if (
                oneParam(
                    // Menggunakan koneksi database.
                    $conn,

                    // Mencari pembayaran dengan ID transaksi yang sama
                    // dan jenis pembayaran DENDA.
                    "SELECT id_pembayaran FROM pembayaran
                     WHERE id_transaksi=? AND jenis_pembayaran='DENDA'
                     LIMIT 1",

                    // Parameter ID transaksi menggunakan tipe string.
                    's',

                    // Mengirimkan ID transaksi yang sedang diproses.
                    [$tid]
                )
            ) {
                // Menolak pencatatan jika pembayaran denda sudah pernah dilakukan.
                throw new Exception('Pembayaran denda untuk transaksi ini sudah tercatat.');
            }

            // Mengambil informasi denda yang berkaitan dengan transaksi tersebut.
            $fine = oneParam(
                // Menggunakan koneksi database.
                $conn,

                // Menghitung total seluruh denda menggunakan SUM().
                // MAX() digunakan untuk mengambil tanggal denda paling akhir.
                // Tanggal kembali diambil dari tabel pengembalian.
                "SELECT SUM(d.jumlah_denda) AS total_denda,
                        MAX(d.tanggal_denda) AS tanggal_denda,
                        k.tanggal_kembali
                 FROM denda d
                 JOIN pengembalian k ON d.id_pengembalian=k.id_pengembalian
                 WHERE k.id_transaksi=?
                 GROUP BY k.id_transaksi,k.tanggal_kembali",

                // Parameter ID transaksi menggunakan tipe string.
                's',

                // Mengirimkan ID transaksi yang sedang diproses.
                [$tid]
            );

            // Memastikan transaksi memiliki data denda dengan total lebih dari nol.
            if (!$fine || (float)$fine['total_denda'] <= 0) {
                // Menghentikan proses jika belum ada denda yang tercatat.
                throw new Exception('Belum ada denda yang tercatat untuk transaksi ini.');
            }

            // Menentukan tanggal paling awal pembayaran denda diperbolehkan.
            // max() memilih tanggal yang lebih akhir antara tanggal kembali dan tanggal denda.
            $minDate = max($fine['tanggal_kembali'], $fine['tanggal_denda']);

            // Memastikan pembayaran denda tidak dilakukan sebelum tanggal yang ditentukan.
            if ($date < $minDate) {
                // Menampilkan tanggal minimum pembayaran denda yang diperbolehkan.
                throw new Exception('Tanggal pembayaran denda tidak boleh sebelum tanggal pengembalian dan tanggal denda (' . $minDate . ').');
            }

            // Memastikan jumlah pembayaran denda sama dengan total denda yang tercatat.
            // Toleransi 0.009 digunakan untuk menghindari perbedaan kecil pada nilai desimal.
            if (abs($amount - (float)$fine['total_denda']) > 0.009) {

                // Menampilkan pesan kesalahan beserta total denda yang harus dibayarkan.
                throw new Exception(
                    'Jumlah pembayaran denda harus sama dengan total denda: Rp ' .
                    number_format((float)$fine['total_denda'], 0, ',', '.') . '.'
                );
            }
        }

        // MEMBUAT ID PEMBAYARAN
        // Menghasilkan ID pembayaran baru dengan awalan BYR secara otomatis.
        // Fungsi nextId() berasal dari module_helper.php.
        $id = nextId($conn, 'pembayaran', 'id_pembayaran', 'BYR');

        // MENYIMPAN DATA PEMBAYARAN
        // Menjalankan perintah INSERT untuk memasukkan pembayaran baru ke database.
        runStmt(
            // Menggunakan koneksi database.
            $conn,

            // Memasukkan data pembayaran ke tabel pembayaran.
            // Status pembayaran secara otomatis diisi dengan nilai LUNAS.
            "INSERT INTO pembayaran
            (id_pembayaran,id_transaksi,tanggal_pembayaran,jenis_pembayaran,
             jumlah_pembayaran,metode_pembayaran,status_pembayaran)
             VALUES(?,?,?,?,?,?,'LUNAS')",

            // Menentukan tipe data setiap parameter:
            // s = string, d = double.
            'ssssds',

            // Mengirimkan seluruh nilai yang akan disimpan ke database.
            [$id, $tid, $date, $jenis, $amount, $method]
        );

        // Menampilkan notifikasi berhasil setelah data pembayaran berhasil disimpan.
        // Pesan menampilkan ID pembayaran yang baru dibuat.
        flashMessage('success', "Pembayaran $id berhasil dicatat.");
    }

// Menangkap kesalahan yang terjadi selama proses pembayaran.
// Throwable mencakup Exception maupun jenis kesalahan PHP lainnya.
} catch (Throwable $e) {

    // Menyimpan pesan kesalahan agar ditampilkan kepada admin melalui notifikasi.
    flashMessage('error', $e->getMessage());
}

// REDIRECT SETELAH PROSES POST
// Memeriksa apakah halaman sebelumnya menerima permintaan POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Mengarahkan kembali admin ke halaman pembayaran.
    // Redirect dilakukan agar halaman tidak mengulangi pengiriman formulir ketika diperbarui.
    header('Location: pembayaran.php');

    // Menghentikan eksekusi kode setelah proses pengalihan halaman.
    exit;
}

// Mengambil ID transaksi dari URL jika halaman dibuka melalui tautan dari halaman lain.
// Contohnya, admin membuka halaman pembayaran dari transaksi tertentu.
$selectedTransaction = trim($_GET['transaksi_id'] ?? '');

// MENGAMBIL DAFTAR TRANSAKSI
// Mengambil seluruh data transaksi yang akan ditampilkan pada pilihan transaksi di formulir.
$transactions = rows(
    // Menggunakan koneksi database.
    $conn,

    // Mengambil ID transaksi, total harga, tanggal mulai sewa, dan tanggal reservasi.
    // Nama pelanggan dan merek mobil diperoleh melalui JOIN dengan tabel terkait.
    'SELECT t.id_transaksi,t.total_harga,t.tanggal_mulai,
            r.tanggal_reservasi,COALESCE(r.snapshot_nama_penyewa,p.nama_penyewa) AS nama_penyewa,
            COALESCE(r.snapshot_merk_mobil,m.merk_mobil) AS merk_mobil
     FROM transaksisewa t
     JOIN reservasi r ON t.id_reservasi=r.id_reservasi
     JOIN penyewa p ON r.id_penyewa=p.id_penyewa
     JOIN mobil m ON r.id_mobil=m.id_mobil
     ORDER BY t.id_transaksi DESC'
);

// MENGAMBIL RIWAYAT PEMBAYARAN
// Mengambil seluruh data pembayaran yang sudah tersimpan untuk ditampilkan dalam tabel riwayat.
$data = rows(
    // Menggunakan koneksi database.
    $conn,

    // Mengambil seluruh kolom dari tabel pembayaran menggunakan b.*
    // serta nama pelanggan dan merek mobil dari tabel terkait.
    'SELECT b.*,COALESCE(r.snapshot_nama_penyewa,p.nama_penyewa) AS nama_penyewa,
            COALESCE(r.snapshot_merk_mobil,m.merk_mobil) AS merk_mobil
     FROM pembayaran b
     JOIN transaksisewa t ON b.id_transaksi=t.id_transaksi
     JOIN reservasi r ON t.id_reservasi=r.id_reservasi
     JOIN penyewa p ON r.id_penyewa=p.id_penyewa
     JOIN mobil m ON r.id_mobil=m.id_mobil
     ORDER BY b.id_pembayaran DESC'
);

// Menampilkan kerangka utama halaman menggunakan fungsi beginPage().
// Parameter pertama adalah judul halaman, parameter kedua adalah deskripsi,
// dan parameter ketiga menentukan menu sidebar yang sedang aktif.
beginPage('Pembayaran', 'Catat pelunasan sewa dan pembayaran denda.', 'pembayaran');
?>

<!-- BAGIAN KONTEN HALAMAN PEMBAYARAN -->
<!-- Menampilkan pengenalan halaman yang berisi judul dan penjelasan singkat. -->
<div class="module-intro">
    <div>
        <!-- Judul utama bagian data pembayaran. -->
        <h2>Data Pembayaran</h2>

        <!-- Penjelasan aturan pencatatan pelunasan dan pembayaran denda. -->
        <p>Pelunasan sewa dicatat satu kali. Pembayaran denda dicatat terpisah jika ada.</p>
    </div>
</div>

<!-- BAGIAN FORM TAMBAH PEMBAYARAN -->
<!-- module-panel digunakan sebagai wadah atau panel untuk formulir pembayaran. -->
<div class="module-panel module-form-wrap">

    <!-- Judul formulir untuk menambahkan pembayaran baru. -->
    <h3>Tambah Pembayaran</h3>

    <!-- Formulir menggunakan metode POST untuk mengirim data pembayaran ke halaman ini. -->
    <form method="POST" class="module-form">

        <!-- Input tersembunyi untuk menentukan aksi yang akan diproses oleh PHP.
             Nilai save menunjukkan bahwa admin sedang menyimpan pembayaran baru. -->
        <input type="hidden" name="action" value="save">

        <!-- Label sekaligus wadah untuk pilihan transaksi sewa. -->
        <label>
            Transaksi Sewa

            <!-- Dropdown untuk memilih transaksi yang akan dibayar.
                 required membuat pilihan transaksi wajib diisi. -->
            <select name="id_transaksi" required>

                <!-- Pilihan awal yang ditampilkan sebelum admin memilih transaksi. -->
                <option value="">Pilih transaksi</option>

                <!-- Melakukan perulangan untuk menampilkan seluruh transaksi dari database. -->
                <?php foreach ($transactions as $t): ?>

                    <!-- Setiap transaksi ditampilkan sebagai satu pilihan dropdown. -->
                    <!-- value menyimpan ID transaksi yang dikirim ketika formulir disubmit. -->
                    <!-- Transaksi dipilih otomatis jika ID-nya sesuai dengan parameter URL. -->
                    <option
                        value="<?=h($t['id_transaksi'])?>"
                        <?= $selectedTransaction === $t['id_transaksi'] ? 'selected' : '' ?>
                    >
                        <!-- Menampilkan ID transaksi, nama pelanggan, merek mobil,
                             dan total harga sewa pada pilihan dropdown.
                             h() digunakan untuk mengamankan teks yang ditampilkan.
                             number_format() digunakan untuk memformat total harga. -->
                        <?=h(
                            $t['id_transaksi'] . ' - ' .
                            $t['nama_penyewa'] . ' - ' .
                            $t['merk_mobil'] . ' (Rp ' .
                            number_format((float)$t['total_harga'], 0, ',', '.') . ')'
                        )?>
                    </option>

                <!-- Mengakhiri perulangan daftar transaksi. -->
                <?php endforeach; ?>
            </select>
        </label>

        <!-- Label untuk pilihan jenis pembayaran. -->
        <label>
            Jenis Pembayaran

            <!-- Dropdown untuk menentukan apakah pembayaran merupakan pelunasan atau denda. -->
            <select name="jenis_pembayaran" required>

                <!-- Pilihan pembayaran untuk melunasi total harga sewa. -->
                <option value="PELUNASAN">Pelunasan</option>

                <!-- Pilihan pembayaran untuk membayar denda pengembalian. -->
                <option value="DENDA">Denda</option>
            </select>
        </label>

        <!-- Label untuk mengisi tanggal pembayaran. -->
        <label>
            Tanggal Pembayaran

            <!-- Input tanggal untuk mencatat kapan pembayaran dilakukan. -->
            <!-- value mengisi tanggal hari ini secara otomatis. -->
            <!-- max membatasi tanggal agar tidak melebihi hari ini. -->
            <!-- required menjadikan tanggal wajib diisi. -->
            <input
                type="date"
                name="tanggal_pembayaran"
                value="<?=h(todayDate())?>"
                max="<?=h(todayDate())?>"
                required
            >
        </label>

        <!-- Label untuk mengisi nominal pembayaran. -->
        <label>
            Jumlah Pembayaran (Rp)

            <!-- Input angka untuk memasukkan jumlah uang yang dibayarkan. -->
            <!-- min menentukan nilai minimum pembayaran sebesar 0,01. -->
            <!-- max menentukan batas maksimum sesuai ketentuan sistem. -->
            <!-- step mengizinkan nilai desimal dengan kelipatan 0,01. -->
            <!-- required menjadikan jumlah pembayaran wajib diisi. -->
            <input
                type="number"
                name="jumlah_pembayaran"
                min="0.01"
                max="99999999.99"
                step="0.01"
                required
            >
        </label>

        <!-- Label untuk pilihan metode pembayaran. -->
        <label>
            Metode Pembayaran

            <!-- Dropdown untuk menentukan metode pembayaran yang digunakan pelanggan. -->
            <select name="metode_pembayaran" required>

                <!-- Pilihan awal agar admin menentukan metode pembayaran terlebih dahulu. -->
                <option value="">Pilih metode</option>

                <!-- Pilihan pembayaran secara tunai. -->
                <option value="CASH">Cash</option>

                <!-- Pilihan pembayaran melalui transfer. -->
                <option value="TRANSFER">Transfer</option>

                <!-- Pilihan pembayaran menggunakan dompet digital. -->
                <option value="E-WALLET">E-Wallet</option>
            </select>
        </label>

        <!-- Wadah untuk tombol aksi pada formulir. -->
        <div class="form-actions">

            <!-- Tombol untuk mengirim formulir dan menyimpan data pembayaran. -->
            <button class="primary-btn" type="submit">

                <!-- Menampilkan ikon tambah menggunakan Lucide Icons. -->
                <i data-lucide="plus"></i>

                <!-- Teks yang ditampilkan pada tombol simpan. -->
                Simpan Pembayaran
            </button>
        </div>
    </form>
</div>

<!-- BAGIAN RIWAYAT PEMBAYARAN -->
<!-- Panel ini digunakan untuk menampilkan daftar pembayaran yang sudah tercatat. -->
<div class="module-panel">

    <!-- Toolbar berisi judul riwayat, jumlah data, dan kolom pencarian. -->
    <div class="module-toolbar">
        <div>

            <!-- Judul bagian tabel riwayat pembayaran. -->
            <h3>Riwayat Pembayaran</h3>

            <!-- Menghitung dan menampilkan jumlah seluruh data pembayaran yang diambil dari database. -->
            <p class="muted">Total <?=count($data)?> pembayaran</p>
        </div>

        <!-- Wadah kolom pencarian untuk memfilter data pembayaran pada tabel. -->
        <div class="module-search">

            <!-- Ikon pencarian menggunakan Lucide Icons. -->
            <i data-lucide="search"></i>

            <!-- Input pencarian yang akan digunakan oleh JavaScript untuk memfilter baris tabel.
                 ID searchTable menjadi pengenal elemen input tersebut. -->
            <input id="searchTable" type="search"
                   placeholder="Cari pembayaran, pelanggan...">
        </div>
    </div>

    <!-- Wadah tabel agar tampilan tabel dapat diatur melalui CSS. -->
    <div class="module-table">

        <!-- Tabel untuk menampilkan riwayat pembayaran.
             ID dataTable digunakan oleh JavaScript untuk mengakses isi tabel. -->
        <table id="dataTable">

            <!-- Bagian kepala tabel yang berisi nama setiap kolom. -->
            <thead>
                <tr>

                    <!-- Kolom untuk menampilkan ID pembayaran. -->
                    <th>ID Pembayaran</th>

                    <!-- Kolom untuk menampilkan ID transaksi sewa. -->
                    <th>ID Transaksi</th>

                    <!-- Kolom untuk menampilkan nama pelanggan yang melakukan pembayaran. -->
                    <th>Pelanggan</th>

                    <!-- Kolom untuk menampilkan merek mobil yang disewa. -->
                    <th>Mobil</th>

                    <!-- Kolom untuk menampilkan tanggal pembayaran dilakukan. -->
                    <th>Tanggal</th>

                    <!-- Kolom untuk menampilkan jenis pembayaran, yaitu pelunasan atau denda. -->
                    <th>Jenis</th>

                    <!-- Kolom untuk menampilkan jumlah uang yang dibayarkan. -->
                    <th>Jumlah</th>

                    <!-- Kolom untuk menampilkan metode pembayaran. -->
                    <th>Metode</th>

                    <!-- Kolom untuk menampilkan status pembayaran. -->
                    <th>Status</th>
                </tr>
            </thead>

            <!-- Bagian isi tabel yang menampilkan data pembayaran dari database. -->
            <tbody>

                <!-- Memeriksa apakah data pembayaran kosong atau belum tersedia. -->
                <?php if (!$data): ?>

                    <!-- Menampilkan satu baris informasi jika belum ada pembayaran.
                         colspan="9" membuat pesan memenuhi seluruh sembilan kolom tabel. -->
                    <tr>
                        <td colspan="9" class="empty-row">Belum ada pembayaran.</td>
                    </tr>

                <!-- Mengakhiri kondisi pemeriksaan data kosong. -->
                <?php endif; ?>

                <!-- Melakukan perulangan untuk menampilkan setiap data pembayaran. -->
                <?php foreach ($data as $r): ?>
                    <tr>

                        <!-- Menampilkan ID pembayaran dengan fungsi h() untuk mengamankan output. -->
                        <td><?=h($r['id_pembayaran'])?></td>

                        <!-- Menampilkan ID transaksi yang berkaitan dengan pembayaran. -->
                        <td><?=h($r['id_transaksi'])?></td>

                        <!-- Menampilkan nama pelanggan yang melakukan pembayaran. -->
                        <td><?=h($r['nama_penyewa'])?></td>

                        <!-- Menampilkan merek mobil yang disewa oleh pelanggan. -->
                        <td><?=h($r['merk_mobil'])?></td>

                        <!-- Menampilkan tanggal pembayaran yang tercatat di database. -->
                        <td><?=h($r['tanggal_pembayaran'])?></td>

                        <!-- Menampilkan jenis pembayaran, yaitu PELUNASAN atau DENDA. -->
                        <td><?=h($r['jenis_pembayaran'])?></td>

                        <!-- Menampilkan jumlah pembayaran dengan format mata uang rupiah.
                             number_format() mengatur pemisah ribuan menggunakan titik. -->
                        <td>Rp <?=number_format((float)$r['jumlah_pembayaran'], 0, ',', '.')?></td>

                        <!-- Menampilkan metode pembayaran yang digunakan. -->
                        <td><?=h($r['metode_pembayaran'])?></td>

                        <!-- Menampilkan status pembayaran dengan label berwarna sesuai CSS.
                             Pada modul ini status pembayaran yang berhasil dicatat adalah LUNAS. -->
                        <td><span class="status success">LUNAS</span></td>
                    </tr>

                <!-- Mengakhiri perulangan data pembayaran. -->
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// BAGIAN JAVASCRIPT UNTUK PENCARIAN RIWAYAT PEMBAYARAN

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
