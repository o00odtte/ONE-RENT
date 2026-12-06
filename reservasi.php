<?php
// MODUL RESERVASI: mengelola data pemesanan mobil oleh pelanggan dan menampilkan daftar reservasi.

// Memanggil helper modul yang berisi fungsi umum seperti koneksi database,
// pengambilan data, pengelolaan notifikasi, dan kerangka halaman.
require_once 'module_helper.php';

// Mengambil satu data

// Membuat fungsi untuk mengambil satu baris data dari database.
// Parameter $sql berisi perintah SQL, $types berisi tipe data parameter,
// dan $params berisi nilai yang akan digunakan dalam query.
function ambilSatu($sql, $types, $params) {
    // Mengakses variabel koneksi database dari luar fungsi.
    global $conn;

    // Menjalankan query menggunakan helper oneParam() dan mengembalikan satu baris hasil.
    return oneParam($conn, $sql, $types, $params);
}

// Mengambil banyak data

// Membuat fungsi untuk mengambil beberapa baris data dari database.
// Parameter $sql berisi perintah SQL yang akan dijalankan.
function ambilBanyak($sql) {
    // Mengakses variabel koneksi database dari luar fungsi.
    global $conn;

    // Menjalankan query menggunakan helper rows() dan mengembalikan seluruh hasilnya.
    return rows($conn, $sql);
}

// Membuat nomor reservasi berikutnya

// Membuat fungsi untuk menghasilkan ID reservasi secara otomatis.
function buatIdReservasi() {
    // Mengakses variabel koneksi database dari luar fungsi.
    global $conn;

    // Menghasilkan ID berikutnya pada tabel reservasi.
// Format ID menggunakan awalan RSV.
    return nextId($conn, 'reservasi', 'id_reservasi', 'RSV');
}

// Proses tambah dan hapus reservasi

// Menentukan halaman tujuan setelah proses tambah atau hapus reservasi.
$redirect = 'reservasi.php';

// Memulai blok try untuk menangani kesalahan selama proses reservasi.
try {
    // Memeriksa apakah halaman menerima data melalui metode POST.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Mengambil jenis aksi yang dikirim melalui form.
        $action = $_POST['action'] ?? '';

        // Memeriksa apakah aksi yang dilakukan adalah menyimpan reservasi.
        if ($action === 'save') {

            // Mengambil ID pelanggan dari form dan menghapus spasi di awal serta akhir.
            $customer = trim($_POST['id_penyewa'] ?? '');

            // Mengambil ID mobil dari form dan menghapus spasi di awal serta akhir.
            $car = trim($_POST['id_mobil'] ?? '');

            // Mengambil tanggal reservasi dari form dan menghapus spasi di awal serta akhir.
            $date = trim($_POST['tanggal_reservasi'] ?? '');

            // Memeriksa apakah ID pelanggan, ID mobil, atau tanggal reservasi masih kosong.
            if ($customer === '' || $car === '' || $date === '') {
                // Menghentikan proses jika masih ada data yang belum diisi.
                throw new Exception('Lengkapi semua data reservasi.');
            }

            // Memeriksa apakah format tanggal reservasi sudah sesuai.
            if (!isValidDate($date)) {
                // Menghentikan proses jika format tanggal tidak valid.
                throw new Exception('Format tanggal reservasi tidak valid.');
            }

            // Memastikan tanggal reservasi harus sama dengan tanggal hari ini.
            if ($date !== todayDate()) {
                // Menampilkan pesan jika tanggal yang dipilih bukan tanggal hari ini.
                throw new Exception('Tanggal reservasi harus sesuai dengan tanggal hari ini.');
            }

            // Memeriksa apakah ID pelanggan yang dipilih tersedia pada tabel penyewa.
            $pelanggan = ambilSatu(
                'SELECT id_penyewa,nama_penyewa,no_hp FROM penyewa WHERE id_penyewa=?',
                's',
                [$customer]
            );
            if (!$pelanggan) {
                // Menghentikan proses jika pelanggan tidak ditemukan.
                throw new Exception('Pelanggan tidak ditemukan.');
            }

            // Mengambil data mobil berdasarkan ID mobil yang dipilih.
            // Data yang diperiksa meliputi ID mobil dan status mobil.
            $mobil = ambilSatu(
                'SELECT id_mobil,status_mobil,merk_mobil,plat_kendaraan,seat_row,tarif_sewa FROM mobil WHERE id_mobil=?',
                's',
                [$car]
            );

            // Memeriksa apakah mobil ditemukan di database.
            if (!$mobil) {
                // Menghentikan proses jika mobil tidak ditemukan.
                throw new Exception('Mobil tidak ditemukan.');
            }

            // Memeriksa status mobil setelah diubah menjadi huruf kecil.
            // Mobil hanya dapat digunakan jika statusnya tersedia.
            if (strtolower($mobil['status_mobil']) !== 'tersedia') {
                // Menghentikan proses jika mobil sedang tidak tersedia.
                throw new Exception('Mobil tidak tersedia untuk reservasi.');
            }

            // Memeriksa apakah mobil sudah memiliki reservasi yang belum diproses menjadi transaksi.
            // LEFT JOIN digunakan untuk menghubungkan data reservasi dengan transaksi sewa.
            // Jika ID transaksi bernilai NULL, berarti reservasi tersebut belum memiliki transaksi.
            $pending = ambilSatu(
                "SELECT r.id_reservasi
                 FROM reservasi r
                 LEFT JOIN transaksisewa t ON t.id_reservasi = r.id_reservasi
                 WHERE r.id_mobil = ? AND t.id_transaksi IS NULL
                 LIMIT 1",
                's',
                [$car]
            );

            // Memeriksa apakah ditemukan reservasi yang masih belum diproses untuk mobil tersebut.
            if ($pending) {
                // Menghentikan proses agar satu mobil tidak memiliki reservasi yang belum diproses.
                throw new Exception('Mobil sudah memiliki reservasi yang belum diproses menjadi transaksi.');
            }

            // Membuat ID reservasi baru secara otomatis.
            $id = buatIdReservasi();

            // Mengambil ID admin yang sedang login dari session.
            $admin = $_SESSION['id_admin'] ?? null;

            // Menyiapkan query untuk memasukkan data reservasi baru ke tabel reservasi.
            // Data yang dimasukkan meliputi ID reservasi, admin, pelanggan, mobil,
            // tanggal reservasi, dan status reservasi yang ditetapkan sebagai disetujui.
            $stmt = $conn->prepare(
                "INSERT INTO reservasi
                (id_reservasi,id_admin,id_penyewa,id_mobil,tanggal_reservasi,status_reservasi,
                 snapshot_nama_penyewa,snapshot_no_hp,snapshot_merk_mobil,snapshot_plat_kendaraan,snapshot_seat_row,snapshot_tarif_sewa)
                VALUES (?,?,?,?,?,'disetujui',?,?,?,?,?,?)"
            );

            // Memeriksa apakah query berhasil disiapkan oleh database.
            if (!$stmt) {
                // Menghentikan proses dan menampilkan pesan kesalahan dari database.
                throw new Exception($conn->error);
            }

            // Menghubungkan lima nilai data dengan parameter query yang sudah disiapkan.
            // Huruf 's' menunjukkan bahwa seluruh parameter menggunakan tipe data string.
            $stmt->bind_param(
                'ssssssssssd', $id, $admin, $customer, $car, $date,
                $pelanggan['nama_penyewa'], $pelanggan['no_hp'],
                $mobil['merk_mobil'], $mobil['plat_kendaraan'],
                $mobil['seat_row'], $mobil['tarif_sewa']
            );

            // Menjalankan query untuk menyimpan data reservasi ke database.
            if (!$stmt->execute()) {
                // Menghentikan proses jika penyimpanan data reservasi gagal.
                throw new Exception($stmt->error);
            }

            // Menutup statement setelah proses penyimpanan selesai.
            $stmt->close();

            // Menampilkan notifikasi bahwa reservasi berhasil ditambahkan beserta ID reservasinya.
            flashMessage('success', "Reservasi berhasil ditambahkan dengan ID $id.");

            // Mengarahkan admin ke halaman transaksi dengan membawa ID reservasi yang baru dibuat.
            // urlencode() digunakan agar ID aman dimasukkan ke dalam URL.
            $redirect = 'transaksi.php?reservasi_id=' . urlencode($id);

        // Memeriksa apakah aksi yang dilakukan adalah menghapus reservasi.
        } elseif ($action === 'delete') {

            // Mengambil ID reservasi dari form dan menghapus spasi di awal serta akhir.
            $id = trim($_POST['id'] ?? '');

            // Memeriksa apakah ID reservasi kosong.
            if ($id === '') {
                // Menghentikan proses jika ID reservasi tidak valid.
                throw new Exception('ID reservasi tidak valid.');
            }

            // Memeriksa apakah ID reservasi ditemukan pada tabel reservasi.
            if (!ambilSatu(
                'SELECT id_reservasi FROM reservasi WHERE id_reservasi=?',
                's',
                [$id]
            )) {
                // Menghentikan proses jika data reservasi tidak ditemukan.
                throw new Exception('Reservasi tidak ditemukan.');
            }

            // Memeriksa apakah reservasi sudah memiliki transaksi sewa.
            if (ambilSatu(
                'SELECT id_transaksi FROM transaksisewa WHERE id_reservasi=?',
                's',
                [$id]
            )) {
                // Menghentikan proses jika reservasi sudah terhubung dengan transaksi.
                throw new Exception('Reservasi sudah memiliki transaksi dan tidak dapat dihapus.');
            }

            // Menyiapkan query untuk menghapus data reservasi berdasarkan ID reservasi.
            $stmt = $conn->prepare('DELETE FROM reservasi WHERE id_reservasi=?');

            // Memeriksa apakah query berhasil disiapkan.
            if (!$stmt) {
                // Menghentikan proses dan menampilkan pesan kesalahan dari database.
                throw new Exception($conn->error);
            }

            // Menghubungkan ID reservasi dengan parameter query.
            $stmt->bind_param('s', $id);

            // Menjalankan query untuk menghapus data reservasi.
            if (!$stmt->execute()) {
                // Menghentikan proses jika penghapusan data gagal.
                throw new Exception($stmt->error);
            }

            // Menutup statement setelah proses penghapusan selesai.
            $stmt->close();

            // Menampilkan notifikasi bahwa data reservasi berhasil dihapus.
            flashMessage('success', 'Data reservasi berhasil dihapus.');

        // Menangani kondisi jika aksi yang dikirim tidak sesuai dengan aksi yang tersedia.
        } else {
            // Menghentikan proses karena jenis aksi tidak dikenali.
            throw new Exception('Aksi tidak dikenali.');
        }
    }

// Menangkap kesalahan yang terjadi selama proses tambah atau hapus reservasi.
} catch (Throwable $e) {

    // Menampilkan notifikasi kesalahan berdasarkan pesan yang dihasilkan.
    flashMessage('error', $e->getMessage());
}

// Memeriksa kembali apakah halaman menerima data menggunakan metode POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Mengarahkan halaman ke tujuan yang sudah ditentukan sebelumnya.
    header('Location: ' . $redirect);

    // Menghentikan proses setelah pengalihan halaman.
    exit;
}

// Mengambil data untuk halaman reservasi

// Mengambil seluruh data pelanggan untuk ditampilkan pada pilihan pelanggan.
$customers = ambilBanyak(
    'SELECT id_penyewa,nama_penyewa,no_hp
     FROM penyewa
     ORDER BY nama_penyewa'
);

// Mengambil data mobil yang berstatus tersedia dan belum memiliki reservasi yang belum diproses.
// NOT EXISTS digunakan untuk memastikan tidak ada reservasi tanpa transaksi pada mobil tersebut.
$cars = ambilBanyak(
    "SELECT m.id_mobil,m.merk_mobil,m.plat_kendaraan,m.tarif_sewa
     FROM mobil m
     WHERE LOWER(m.status_mobil)='tersedia'
     AND NOT EXISTS (
         SELECT 1 FROM reservasi r
         LEFT JOIN transaksisewa t ON t.id_reservasi=r.id_reservasi
         WHERE r.id_mobil=m.id_mobil AND t.id_transaksi IS NULL
     )
     ORDER BY m.merk_mobil"
);

// Mengambil seluruh data reservasi beserta informasi pelanggan dan mobil.
// LEFT JOIN digunakan agar data reservasi tetap dapat diambil meskipun data terkait tidak ditemukan.
// Hasil diurutkan berdasarkan tanggal reservasi terbaru dan ID reservasi terbaru.
$data = ambilBanyak(
    'SELECT r.*,COALESCE(r.snapshot_nama_penyewa,p.nama_penyewa) AS nama_penyewa,
            COALESCE(r.snapshot_no_hp,p.no_hp) AS no_hp,
            COALESCE(r.snapshot_merk_mobil,m.merk_mobil) AS merk_mobil,
            COALESCE(r.snapshot_plat_kendaraan,m.plat_kendaraan) AS plat_kendaraan
     FROM reservasi r
     LEFT JOIN penyewa p ON r.id_penyewa=p.id_penyewa
     LEFT JOIN mobil m ON r.id_mobil=m.id_mobil
     ORDER BY r.tanggal_reservasi DESC,r.id_reservasi DESC'
);

// Memulai kerangka halaman dengan judul, deskripsi, dan menu Reservasi sebagai menu aktif.
beginPage(
    'Reservasi',
    'Kelola data reservasi penyewaan mobil.',
    'reservasi'
);
?>

<!-- Bagian pengenalan halaman reservasi. -->
<div class="module-intro">
    <div>
        <!-- Judul halaman yang menunjukkan bahwa halaman menampilkan data reservasi. -->
        <h2>Data Reservasi</h2>

        <!-- Penjelasan mengenai fungsi pencatatan reservasi. -->
        <p>Reservasi dicatat untuk pelanggan yang sudah memastikan penyewaan mobil.</p>
    </div>
</div>

<!-- Panel yang menampung form untuk menambahkan reservasi baru. -->
<div class="module-panel module-form-wrap">

    <!-- Judul bagian form tambah reservasi. -->
    <h3>Tambah Reservasi</h3>

    <!-- Form untuk mengirim data reservasi menggunakan metode POST. -->
    <form method="POST" class="module-form">

        <!-- Input tersembunyi untuk menentukan bahwa aksi yang dijalankan adalah save. -->
        <input type="hidden" name="action" value="save">

        <!-- Bagian untuk memilih pelanggan yang akan melakukan reservasi. -->
        <label>
            Nama Pelanggan

            <!-- Dropdown untuk memilih pelanggan yang sudah terdaftar. -->
            <select name="id_penyewa" required>

                <!-- Pilihan awal sebelum admin menentukan pelanggan. -->
                <option value="">Pilih pelanggan</option>

                <!-- Mengulang seluruh data pelanggan yang sudah diambil dari database. -->
                <?php foreach ($customers as $customer): ?>

                    <!-- Menampilkan nama pelanggan dan menyimpan ID pelanggan sebagai nilai pilihan. -->
                    <option value="<?=h($customer['id_penyewa'])?>">
                        <?=h($customer['nama_penyewa'])?>
                    </option>

                <!-- Mengakhiri perulangan data pelanggan. -->
                <?php endforeach; ?>
            </select>
        </label>

        <!-- Bagian untuk memilih mobil yang akan direservasi. -->
        <label>
            Mobil

            <!-- Dropdown untuk memilih mobil yang tersedia. -->
            <select name="id_mobil" required>

                <!-- Pilihan awal sebelum admin menentukan mobil. -->
                <option value="">Pilih mobil tersedia</option>

                <!-- Mengulang seluruh data mobil yang tersedia dan memenuhi ketentuan reservasi. -->
                <?php foreach ($cars as $c): ?>

                    <!-- Menampilkan merek, plat kendaraan, dan ID mobil sebagai informasi pilihan. -->
                    <option value="<?=h($c['id_mobil'])?>">
                        <?=h($c['merk_mobil'].' - '.$c['plat_kendaraan'].' ('.$c['id_mobil'].')')?>
                    </option>

                <!-- Mengakhiri perulangan data mobil. -->
                <?php endforeach; ?>
            </select>
        </label>

        <!-- Bagian untuk menentukan tanggal reservasi. -->
        <label>
            Tanggal Reservasi

            <!-- Input tanggal yang secara otomatis menggunakan tanggal hari ini. -->
            <!-- Nilai minimum dan maksimum juga dibatasi pada tanggal hari ini. -->
            <input type="date" name="tanggal_reservasi"
                   value="<?=todayDate()?>"
                   min="<?=todayDate()?>"
                   max="<?=todayDate()?>"
                   required>
        </label>

        <!-- Bagian untuk menampilkan status reservasi. -->
        <label>
            Status Reservasi

            <!-- Menampilkan status Disetujui secara otomatis dan tidak dapat diubah melalui form. -->
            <input value="Disetujui" disabled>

            <!-- Keterangan mengenai ketentuan pencatatan reservasi. -->
            <small class="muted">
                Reservasi hanya dicatat untuk pelanggan yang sudah fix menyewa.
            </small>
        </label>

        <!-- Bagian yang menampung tombol untuk menyimpan reservasi. -->
        <div class="form-actions">

            <!-- Tombol untuk mengirim data reservasi ke proses PHP. -->
            <button class="primary-btn" type="submit">

                <!-- Ikon tambah menggunakan library Lucide. -->
                <i data-lucide="plus"></i>

                <!-- Teks pada tombol simpan reservasi. -->
                Simpan Reservasi
            </button>
        </div>
    </form>
</div>

<!-- Panel yang menampilkan daftar reservasi yang tersimpan di database. -->
<div class="module-panel">

    <!-- Bagian toolbar yang berisi judul, jumlah data, dan kolom pencarian. -->
    <div class="module-toolbar">
        <div>
            <!-- Judul tabel daftar reservasi. -->
            <h3>Daftar Reservasi</h3>

            <!-- Menampilkan jumlah seluruh data reservasi yang berhasil diambil. -->
            <p class="muted">Total <?=count($data)?> reservasi</p>
        </div>

<!-- Bagian pencarian untuk memfilter data reservasi pada tabel. -->
<div class="module-search">

    <!-- Ikon pencarian menggunakan library Lucide. -->
    <i data-lucide="search"></i>

    <!-- Input pencarian yang akan digunakan oleh JavaScript untuk memfilter tabel. -->
    <input type="search" id="searchTable"
           placeholder="Cari pelanggan, mobil, ID...">
</div>
    </div>

    <!-- Pembungkus tabel agar tampilan tabel mengikuti pengaturan CSS modul. -->
    <div class="module-table">

        <!-- Tabel untuk menampilkan daftar reservasi. -->
        <table id="dataTable">

            <!-- Bagian kepala tabel yang berisi nama setiap kolom. -->
            <thead>
                <tr>
                    <th>ID Reservasi</th>
                    <th>Pelanggan</th>
                    <th>No. HP</th>
                    <th>Mobil</th>
                    <th>Plat</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <!-- Bagian isi tabel yang menampilkan data reservasi dari database. -->
            <tbody>

                <!-- Memeriksa apakah belum ada data reservasi yang ditemukan. -->
                <?php if (!$data): ?>
                    <tr>
                        <!-- Menampilkan pesan kosong yang menggunakan seluruh 8 kolom tabel. -->
                        <td colspan="8" class="empty-row">
                            Belum ada data reservasi.
                        </td>
                    </tr>
                <!-- Mengakhiri kondisi pemeriksaan data kosong. -->
                <?php endif; ?>

                <!-- Mengulang setiap data reservasi untuk ditampilkan sebagai baris tabel. -->
                <?php foreach ($data as $r): ?>
                    <tr>

                        <!-- Menampilkan ID reservasi. -->
                        <td><?=h($r['id_reservasi'])?></td>

                        <!-- Menampilkan nama pelanggan. -->
                        <!-- Jika nama pelanggan kosong, tanda '-' akan ditampilkan. -->
                        <td><?=h($r['nama_penyewa'] ?? '-')?></td>

                        <!-- Menampilkan nomor HP pelanggan. -->
                        <td><?=h($r['no_hp'] ?? '-')?></td>

                        <!-- Menampilkan merek mobil yang direservasi. -->
                        <td><?=h($r['merk_mobil'] ?? '-')?></td>

                        <!-- Menampilkan plat kendaraan mobil. -->
                        <td><?=h($r['plat_kendaraan'] ?? '-')?></td>

                        <!-- Menampilkan tanggal reservasi. -->
                        <td><?=h($r['tanggal_reservasi'])?></td>

                        <!-- Menampilkan status reservasi dengan tampilan status berhasil. -->
                        <td>
                            <span class="status success">DISETUJUI</span>
                        </td>

                        <!-- Bagian aksi yang menyediakan tombol hapus reservasi. -->
                        <td>

                            <!-- Tombol untuk membuka popup konfirmasi penghapusan reservasi. -->
                            <!-- Data reservasi disimpan dalam atribut data-* untuk dibaca JavaScript. -->
                            <button
                                type="button"
                                class="action-btn delete-btn reservation-delete-btn"
                                title="Hapus"
                                data-id="<?=h($r['id_reservasi'])?>"
                                data-nama="<?=h($r['nama_penyewa'] ?? '-')?>"
                                data-mobil="<?=h($r['merk_mobil'] ?? '-')?>"
                                data-plat="<?=h($r['plat_kendaraan'] ?? '-')?>"
                            >

                                <!-- Ikon hapus menggunakan library Lucide. -->
                                <i data-lucide="trash-2"></i>
                            </button>
                        </td>
                    </tr>

                <!-- Mengakhiri perulangan seluruh data reservasi. -->
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- POPUP KONFIRMASI HAPUS RESERVASI -->

<!-- Elemen utama popup yang akan ditampilkan ketika tombol hapus diklik. -->
<div class="delete-modal" id="deleteModal">

    <!-- Bagian isi popup konfirmasi penghapusan. -->
    <div class="delete-modal-content">

        <!-- Bagian ikon peringatan pada popup. -->
        <div class="delete-modal-icon">

            <!-- Ikon peringatan menggunakan library Lucide. -->
            <i data-lucide="alert-triangle"></i>
        </div>

        <!-- Judul popup yang meminta konfirmasi sebelum data dihapus. -->
        <h3>Hapus Data Reservasi?</h3>

        <!-- Penjelasan singkat mengenai tindakan penghapusan. -->
        <p class="delete-description">
            Apakah kamu yakin ingin menghapus reservasi berikut?
        </p>

        <!-- Bagian informasi pelanggan dan mobil yang akan dihapus. -->
        <div class="delete-car-info">

            <!-- Tempat menampilkan nama pelanggan yang dipilih untuk dihapus. -->
            <strong id="deleteCarName">Nama Pelanggan</strong>

            <!-- Tempat menampilkan merek mobil dan plat kendaraan. -->
            <span id="deleteCarPlate">Mobil dan Plat Kendaraan</span>
        </div>

        <!-- Bagian peringatan bahwa data yang sudah dihapus tidak dapat dikembalikan. -->
        <div class="delete-warning">

            <!-- Ikon peringatan tambahan menggunakan library Lucide. -->
            <i data-lucide="alert-circle"></i>

            <!-- Pesan peringatan penghapusan data. -->
            <span>Data yang sudah dihapus tidak dapat dikembalikan.</span>
        </div>

        <!-- Form untuk mengirim permintaan penghapusan reservasi ke halaman reservasi.php. -->
        <form method="POST" action="reservasi.php">

            <!-- Menentukan bahwa aksi form adalah delete. -->
            <input type="hidden" name="action" value="delete">

            <!-- Menyimpan ID reservasi yang akan dihapus. -->
            <input type="hidden" name="id" id="deleteCarId">

            <!-- Bagian tombol aksi pada popup konfirmasi. -->
            <div class="delete-modal-actions">

                <!-- Tombol untuk membatalkan penghapusan dan menutup popup. -->
                <button type="button" class="cancel-btn" id="cancelDelete">
                    Batal
                </button>

                <!-- Tombol untuk mengonfirmasi dan menjalankan proses penghapusan reservasi. -->
                <button type="submit" class="confirm-delete-btn">

                    <!-- Ikon hapus menggunakan library Lucide. -->
                    <i data-lucide="trash-2"></i>

                    <!-- Teks tombol konfirmasi penghapusan. -->
                    Hapus Reservasi
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Pencarian daftar reservasi

// Mengambil elemen input pencarian berdasarkan ID searchTable.
// Event input dijalankan setiap kali isi kolom pencarian berubah.
document.getElementById('searchTable').addEventListener('input', function() {

    // Mengambil teks yang dimasukkan pengguna dan mengubahnya menjadi huruf kecil.
    const q = this.value.toLowerCase();

    // Mengambil seluruh baris pada bagian tbody tabel reservasi.
    // Setiap baris akan diperiksa satu per satu berdasarkan teks pencarian.
    document.querySelectorAll('#dataTable tbody tr').forEach(row => {

        // Mengubah seluruh teks dalam baris menjadi huruf kecil.
        // Jika teks baris mengandung kata yang dicari, baris ditampilkan.
        // Jika tidak ditemukan, baris disembunyikan.
        row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});

// Popup konfirmasi hapus reservasi

// Mengambil elemen utama popup konfirmasi hapus berdasarkan ID-nya.
const deleteModal = document.getElementById('deleteModal');

// Mengambil input tersembunyi yang digunakan untuk menyimpan ID reservasi yang akan dihapus.
const deleteId = document.getElementById('deleteCarId');

// Mengambil elemen untuk menampilkan nama pelanggan pada popup.
const deleteName = document.getElementById('deleteCarName');

// Mengambil elemen untuk menampilkan informasi mobil dan plat kendaraan pada popup.
const deletePlate = document.getElementById('deleteCarPlate');

// Mengambil tombol Batal yang digunakan untuk menutup popup.
const cancelDelete = document.getElementById('cancelDelete');

// Mengambil seluruh tombol hapus pada tabel reservasi.
// Setiap tombol diberikan event click untuk membuka popup konfirmasi.
document.querySelectorAll('.reservation-delete-btn').forEach(button => {

    // Menjalankan fungsi ketika salah satu tombol hapus diklik.
    button.addEventListener('click', function() {

        // Mengisi input ID reservasi berdasarkan data-id pada tombol yang diklik.
        deleteId.value = this.dataset.id;

        // Menampilkan nama pelanggan berdasarkan data-nama pada tombol.
        deleteName.textContent = this.dataset.nama;

        // Menampilkan merek mobil dan plat kendaraan berdasarkan data yang tersedia.
        deletePlate.textContent = this.dataset.mobil + ' - ' + this.dataset.plat;

        // Menambahkan class show agar popup konfirmasi ditampilkan.
        deleteModal.classList.add('show');

        // Menonaktifkan scroll pada halaman utama selama popup terbuka.
        document.body.style.overflow = 'hidden';
    });
});

// Membuat fungsi untuk menutup popup konfirmasi penghapusan.
function hideDeleteModal() {

    // Menghapus class show agar popup disembunyikan.
    deleteModal.classList.remove('show');

    // Mengembalikan pengaturan scroll halaman seperti semula.
    document.body.style.overflow = '';
}

// Menjalankan fungsi hideDeleteModal ketika tombol Batal diklik.
cancelDelete.addEventListener('click', hideDeleteModal);

// Menambahkan event click pada area utama popup.
deleteModal.addEventListener('click', function(event) {

    // Memeriksa apakah bagian yang diklik adalah area luar isi popup.
    // Jika benar, popup akan ditutup.
    if (event.target === deleteModal) {
        hideDeleteModal();
    }
});
</script>

<?php
// Mengakhiri kerangka halaman yang sebelumnya dimulai menggunakan beginPage().
endPage();
?>