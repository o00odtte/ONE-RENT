<?php
// MODUL TRANSAKSI SEWA: mengelola transaksi dari reservasi, perhitungan biaya, dan riwayat penyewaan.

require_once 'module_helper.php';

// =====================================
// PROSES TAMBAH DAN HAPUS TRANSAKSI
// =====================================
$redirect = 'transaksi.php';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        // =====================================
        // TAMBAH TRANSAKSI
        // =====================================
        if ($action === 'save') {

            $rid = trim($_POST['id_reservasi'] ?? '');
            $start = trim($_POST['tanggal_mulai'] ?? '');
            $end = trim($_POST['tanggal_selesai'] ?? '');

            if ($rid === '' || $start === '' || $end === '') {
                throw new Exception('Lengkapi data transaksi.');
            }

            if (!isValidDate($start) || !isValidDate($end)) {
                throw new Exception('Format tanggal sewa tidak valid.');
            }

            if ($start < todayDate()) {
                throw new Exception('Tanggal mulai sewa tidak boleh sebelum hari ini.');
            }

            if ($end < $start) {
                throw new Exception('Tanggal selesai tidak boleh sebelum tanggal mulai.');
            }

            // Mengambil data reservasi dan mobil
            $res = oneParam(
                $conn,
                "SELECT r.id_reservasi,
                        r.id_mobil,
                        r.status_reservasi,
                        COALESCE(r.snapshot_tarif_sewa,m.tarif_sewa) AS tarif_sewa,
                        m.status_mobil
                 FROM reservasi r
                 JOIN mobil m ON r.id_mobil = m.id_mobil
                 WHERE r.id_reservasi = ?",
                's',
                [$rid]
            );

            if (!$res) {
                throw new Exception('Reservasi tidak ditemukan.');
            }

            if (strtolower($res['status_reservasi']) !== 'disetujui') {
                throw new Exception('Reservasi belum disetujui.');
            }

            // Memastikan reservasi belum memiliki transaksi
            if (oneParam(
                $conn,
                'SELECT id_transaksi
                 FROM transaksisewa
                 WHERE id_reservasi = ?',
                's',
                [$rid]
            )) {
                throw new Exception('Reservasi ini sudah memiliki transaksi sewa.');
            }

            // Menghitung durasi dan total harga
            $days = (int)(
                (strtotime($end) - strtotime($start)) / 86400
            ) + 1;

            $total = $days * (float)$res['tarif_sewa'];

            if ($total <= 0 || $total > 99999999.99) {
                throw new Exception('Total harga sewa berada di luar batas yang diizinkan.');
            }

            $id = nextId(
                $conn,
                'transaksisewa',
                'id_transaksi',
                'TRX'
            );

            // Menjalankan transaksi database
            mysqli_begin_transaction($conn);

            try {

                runStmt(
                    $conn,
                    'INSERT INTO transaksisewa
                    (
                        id_transaksi,
                        id_reservasi,
                        tanggal_mulai,
                        tanggal_selesai,
                        total_harga
                    )
                    VALUES (?, ?, ?, ?, ?)',
                    'ssssd',
                    [$id, $rid, $start, $end, $total]
                );

                runStmt(
                    $conn,
                    "UPDATE mobil
                     SET status_mobil = 'Disewa'
                     WHERE id_mobil = ?",
                    's',
                    [$res['id_mobil']]
                );

                mysqli_commit($conn);

            } catch (Throwable $e) {

                mysqli_rollback($conn);
                throw $e;
            }

            flashMessage(
                'success',
                "Transaksi $id berhasil dibuat. Durasi $days hari, total Rp " .
                number_format($total, 0, ',', '.') . '.'
            );

            $redirect = 'pembayaran.php?transaksi_id=' . urlencode($id);
        }

        // =====================================
        // HAPUS TRANSAKSI
        // =====================================
        elseif ($action === 'delete') {

            $id = trim($_POST['id'] ?? '');

            if ($id === '') {
                throw new Exception('ID transaksi tidak valid.');
            }

            // Memastikan transaksi tersedia
            $tr = oneParam(
                $conn,
                'SELECT t.id_transaksi, r.id_mobil
                 FROM transaksisewa t
                 JOIN reservasi r
                    ON t.id_reservasi = r.id_reservasi
                 WHERE t.id_transaksi = ?',
                's',
                [$id]
            );

            if (!$tr) {
                throw new Exception('Transaksi tidak ditemukan.');
            }

            // Memeriksa pembayaran dan pengembalian
            if (
                oneParam(
                    $conn,
                    'SELECT id_pembayaran
                     FROM pembayaran
                     WHERE id_transaksi = ?
                     LIMIT 1',
                    's',
                    [$id]
                ) ||

                oneParam(
                    $conn,
                    'SELECT id_pengembalian
                     FROM pengembalian
                     WHERE id_transaksi = ?
                     LIMIT 1',
                    's',
                    [$id]
                )
            ) {
                throw new Exception(
                    'Transaksi sudah memiliki pembayaran atau pengembalian sehingga tidak dapat dihapus.'
                );
            }

            mysqli_begin_transaction($conn);

            try {

                // Menghapus transaksi
                runStmt(
                    $conn,
                    'DELETE FROM transaksisewa
                     WHERE id_transaksi = ?',
                    's',
                    [$id]
                );

                // Mengembalikan status mobil
                runStmt(
                    $conn,
                    "UPDATE mobil
                     SET status_mobil = 'Tersedia'
                     WHERE id_mobil = ?
                     AND status_mobil = 'Disewa'",
                    's',
                    [$tr['id_mobil']]
                );

                mysqli_commit($conn);

            } catch (Throwable $e) {

                mysqli_rollback($conn);
                throw $e;
            }

            flashMessage(
                'success',
                'Transaksi berhasil dihapus.'
            );

        } else {

            throw new Exception('Aksi tidak dikenali.');
        }
    }

} catch (Throwable $e) {

    flashMessage('error', $e->getMessage());
}

// Redirect setelah POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Location: ' . $redirect);
    exit;
}


// =====================================
// MENGAMBIL DATA RESERVASI
// =====================================
$selectedReservation = trim($_GET['reservasi_id'] ?? '');

$reservations = rows(
    $conn,
    "SELECT
        r.id_reservasi,
        COALESCE(r.snapshot_nama_penyewa,p.nama_penyewa) AS nama_penyewa,
        COALESCE(r.snapshot_merk_mobil,m.merk_mobil) AS merk_mobil,
        COALESCE(r.snapshot_plat_kendaraan,m.plat_kendaraan) AS plat_kendaraan,
        COALESCE(r.snapshot_tarif_sewa,m.tarif_sewa) AS tarif_sewa

     FROM reservasi r

     JOIN penyewa p
        ON r.id_penyewa = p.id_penyewa

     JOIN mobil m
        ON r.id_mobil = m.id_mobil

     LEFT JOIN transaksisewa t
        ON r.id_reservasi = t.id_reservasi

     WHERE t.id_transaksi IS NULL
        AND LOWER(r.status_reservasi) = 'disetujui'

     ORDER BY r.tanggal_reservasi DESC"
);


// =====================================
// MENGAMBIL DATA TRANSAKSI
// =====================================
$data = rows(
    $conn,
    "SELECT
        t.*,
        r.id_reservasi,
        COALESCE(r.snapshot_nama_penyewa,p.nama_penyewa) AS nama_penyewa,
        COALESCE(r.snapshot_merk_mobil,m.merk_mobil) AS merk_mobil,
        COALESCE(r.snapshot_plat_kendaraan,m.plat_kendaraan) AS plat_kendaraan,

        CASE
            WHEN EXISTS (
                SELECT 1
                FROM pengembalian pg
                WHERE pg.id_transaksi = t.id_transaksi
            ) THEN 'Selesai'

            WHEN CURDATE() < t.tanggal_mulai
                THEN 'Menunggu'

            WHEN CURDATE() > t.tanggal_selesai
                THEN 'Terlambat'

            ELSE 'Berlangsung'
        END AS status_transaksi

     FROM transaksisewa t

     JOIN reservasi r
        ON t.id_reservasi = r.id_reservasi

     JOIN penyewa p
        ON r.id_penyewa = p.id_penyewa

     JOIN mobil m
        ON r.id_mobil = m.id_mobil

     ORDER BY t.id_transaksi DESC"
);


// =====================================
// TAMPILAN HALAMAN
// =====================================
beginPage(
    'Transaksi Sewa',
    'Kelola transaksi penyewaan mobil ONE RENT.',
    'transaksi'
);

?>

<!-- INTRO -->
<div class="module-intro">
    <div>
        <h2>Data Transaksi Sewa</h2>
        <p>Buat transaksi dari reservasi yang sudah disetujui.</p>
    </div>
</div>


<!-- =====================================
     FORM TAMBAH TRANSAKSI
===================================== -->
<div class="module-panel module-form-wrap">

    <h3>Tambah Transaksi Sewa</h3>

    <form method="POST" class="module-form">

        <input type="hidden" name="action" value="save">

        <label>
            Reservasi

            <select name="id_reservasi" required>
                <option value="">Pilih reservasi</option>

                <?php foreach ($reservations as $r): ?>

                    <option
                        value="<?= h($r['id_reservasi']) ?>"
                        data-tarif="<?= h($r['tarif_sewa']) ?>"
                        <?= $selectedReservation === $r['id_reservasi'] ? 'selected' : '' ?>
                    >
                        <?= h(
                            $r['id_reservasi'] .
                            ' - ' .
                            $r['nama_penyewa'] .
                            ' - ' .
                            $r['merk_mobil'] .
                            ' (' .
                            $r['plat_kendaraan'] .
                            ')'
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>
        </label>


        <label>
            Tanggal Mulai

            <input
                type="date"
                name="tanggal_mulai"
                min="<?= h(todayDate()) ?>"
                required
            >
        </label>


        <label>
            Tanggal Selesai

            <input
                type="date"
                name="tanggal_selesai"
                min="<?= h(todayDate()) ?>"
                required
            >
        </label>


        <!-- PERKIRAAN HARGA -->
        <div style="
            grid-column:1/-1;
            background:var(--navy);
            border:1px solid var(--border);
            border-radius:8px;
            padding:14px 16px;
        ">

            <div class="muted" style="font-size:11px">
                Perkiraan total harga sewa
            </div>

            <strong
                id="priceTotal"
                style="
                    display:block;
                    font-size:20px;
                    color:var(--peach);
                    margin-top:5px;
                "
            >
                Rp 0
            </strong>

            <small id="priceDetail" class="muted">
                Pilih reservasi dan tanggal sewa untuk menghitung total.
            </small>

        </div>


        <!-- TOMBOL SIMPAN -->
        <div class="form-actions">

            <button class="primary-btn" type="submit">
                <i data-lucide="plus"></i>
                Simpan Transaksi
            </button>

        </div>

    </form>

    <p class="muted" style="font-size:11px;margin-top:12px">
        Perhitungan menggunakan jumlah hari kalender,
        termasuk tanggal mulai dan selesai.
    </p>

</div>


<!-- =====================================
     DAFTAR TRANSAKSI
===================================== -->
<div class="module-panel">

    <div class="module-toolbar">

        <div>
            <h3>Daftar Transaksi</h3>

            <p class="muted">
                Total <?= count($data) ?> transaksi
            </p>
        </div>

        <div class="module-search">
            <i data-lucide="search"></i>
            <input
                id="searchTable"
                type="search"
                placeholder="Cari transaksi, pelanggan, mobil..."
            >
        </div>

    </div>


    <div class="module-table">

        <table id="dataTable">

            <thead>
                <tr>
                    <th>ID Transaksi</th>
                    <th>Pelanggan</th>
                    <th>Mobil</th>
                    <th>Total Harga</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>


            <tbody>

                <?php if (!$data): ?>

                    <tr>
                        <td colspan="6" class="empty-row">
                            Belum ada transaksi.
                        </td>
                    </tr>

                <?php endif; ?>


                <?php foreach ($data as $r): ?>

                    <?php
                    $statusClass = '';

                    if ($r['status_transaksi'] === 'Menunggu') {
                        $statusClass = 'waiting';
                    } elseif ($r['status_transaksi'] === 'Berlangsung') {
                        $statusClass = 'ongoing';
                    } elseif ($r['status_transaksi'] === 'Terlambat') {
                        $statusClass = 'late';
                    } elseif ($r['status_transaksi'] === 'Selesai') {
                        $statusClass = 'completed';
                    }
                    ?>

                    <tr>

                        <td>
                            <?= h($r['id_transaksi']) ?>
                        </td>

                        <td>
                            <?= h($r['nama_penyewa']) ?>
                        </td>

                        <td>
                            <?= h(
                                $r['merk_mobil'] .
                                ' / ' .
                                $r['plat_kendaraan']
                            ) ?>
                        </td>

                        <td>
                            Rp <?= number_format(
                                (float)$r['total_harga'],
                                0,
                                ',',
                                '.'
                            ) ?>
                        </td>

                        <td>
                            <span class="transaction-status <?= h($statusClass) ?>">
                                <?= h(strtoupper($r['status_transaksi'])) ?>
                            </span>
                        </td>


                        <!-- TOMBOL DETAIL -->
                        <td>

                            <div class="action-buttons">

                                <button
                                    class="action-btn detail-btn"
                                    type="button"
                                    title="Detail"

                                    data-id="<?= h($r['id_transaksi']) ?>"
                                    data-reservasi="<?= h($r['id_reservasi']) ?>"
                                    data-pelanggan="<?= h($r['nama_penyewa']) ?>"
                                    data-mobil="<?= h($r['merk_mobil']) ?>"
                                    data-plat="<?= h($r['plat_kendaraan']) ?>"
                                    data-mulai="<?= h($r['tanggal_mulai']) ?>"
                                    data-selesai="<?= h($r['tanggal_selesai']) ?>"
                                    data-total="<?= h(number_format((float)$r['total_harga'], 0, ',', '.')) ?>"
                                    data-status="<?= h($r['status_transaksi']) ?>"
                                >
                                    <i data-lucide="eye"
                                    style="color: #58A0E9 !important; stroke: #58A0E9 !important;"
                                    ></i>
                                </button>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>


<!-- =====================================
     POPUP DETAIL TRANSAKSI
===================================== -->
<div class="transaction-modal" id="detailModal">

    <div class="transaction-modal-content">

        <div class="transaction-modal-header">

            <div>
                <h3>Detail Transaksi</h3>
                <p class="muted">Informasi lengkap penyewaan mobil.</p>
            </div>

            <button
                type="button"
                class="transaction-close-btn"
                id="closeDetail"
                title="Tutup"
            >
                <i data-lucide="x"></i>
            </button>

        </div>


        <div class="transaction-detail-grid">

            <div class="transaction-detail-item">
                <span>ID Transaksi</span>
                <strong id="detailId">-</strong>
            </div>

            <div class="transaction-detail-item">
                <span>ID Reservasi</span>
                <strong id="detailReservasi">-</strong>
            </div>

            <div class="transaction-detail-item">
                <span>Nama Pelanggan</span>
                <strong id="detailPelanggan">-</strong>
            </div>

            <div class="transaction-detail-item">
                <span>Mobil</span>
                <strong id="detailMobil">-</strong>
            </div>

            <div class="transaction-detail-item">
                <span>Nomor Polisi</span>
                <strong id="detailPlat">-</strong>
            </div>

            <div class="transaction-detail-item">
                <span>Tanggal Mulai</span>
                <strong id="detailMulai">-</strong>
            </div>

            <div class="transaction-detail-item">
                <span>Tanggal Selesai</span>
                <strong id="detailSelesai">-</strong>
            </div>

            <div class="transaction-detail-item">
                <span>Total Harga</span>
                <strong id="detailTotal">-</strong>
            </div>

            <div class="transaction-detail-item">
                <span>Status Transaksi</span>
                <strong id="detailStatus">-</strong>
            </div>

        </div>


        <!-- AKSI DETAIL -->
        <div class="transaction-modal-actions">

            <form method="POST" action="transaksi.php" id="deleteTransactionForm">

                <input type="hidden" name="action" value="delete">

                <input
                    type="hidden"
                    name="id"
                    id="detailDeleteId"
                >

                <button
                    type="submit"
                    class="confirm-delete-btn"
                    id="deleteTransactionBtn"
                >
                    <i data-lucide="trash-2"></i>
                    Hapus Transaksi
                </button>

            </form>

            <button
                type="button"
                class="cancel-btn"
                id="closeDetailBottom"
            >
                Tutup
            </button>

        </div>

    </div>

</div>


<!-- =====================================
     POPUP KONFIRMASI HAPUS
===================================== -->
<div class="delete-modal" id="deleteModal">

    <div class="delete-modal-content">

        <div class="delete-modal-icon">
            <i data-lucide="alert-triangle"></i>
        </div>

        <h3>Hapus Data Transaksi?</h3>

        <p class="delete-description">
            Apakah kamu yakin ingin menghapus transaksi berikut?
        </p>

        <div class="delete-car-info">

            <strong id="deleteCarName">
                Nama Pelanggan
            </strong>

            <span id="deleteCarPlate">
                Informasi Mobil
            </span>

        </div>

        <div class="delete-warning">

            <i data-lucide="alert-circle"></i>

            <span>
                Data yang sudah dihapus tidak dapat dikembalikan.
            </span>

        </div>

        <div class="delete-modal-actions">

            <button
                type="button"
                class="cancel-btn"
                id="cancelDelete"
            >
                Batal
            </button>

            <button
                type="button"
                class="confirm-delete-btn"
                id="confirmDelete"
            >
                <i data-lucide="trash-2"></i>
                Hapus Transaksi
            </button>

        </div>

    </div>

</div>


<!-- =====================================
     CSS TAMBAHAN TRANSAKSI
===================================== -->
<style>

/* =====================================
   STATUS TRANSAKSI
===================================== */

.transaction-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 6px 9px;
    border-radius: 15px;
    font-size: 10px;
    font-weight: 600;
    white-space: nowrap;
    border: 1px solid;
}

/* Menunggu - Abu-abu kebiruan */
.transaction-status.waiting {
    background: rgba(103, 111, 157, 0.25);
    color: #BFC2D2;
    border-color: rgba(103, 111, 157, 0.4);
}

/* Berlangsung - Biru */
.transaction-status.ongoing {
    background: rgba(70, 144, 218, 0.15);
    color: #75B5F0;
    border-color: rgba(70, 144, 218, 0.3);
}

/* Terlambat - Merah */
.transaction-status.late {
    background: rgba(217, 83, 79, 0.15);
    color: #E87979;
    border-color: rgba(217, 83, 79, 0.3);
}

/* Selesai - Hijau */
.transaction-status.completed {
    background: rgba(85, 184, 137, 0.15);
    color: #55B889;
    border-color: rgba(85, 184, 137, 0.25);
}

/* =====================================
   POPUP DETAIL TRANSAKSI
===================================== */

.transaction-modal {
    position: fixed;
    inset: 0;
    z-index: 9998;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(0, 0, 0, .55);
}

.transaction-modal.show {
    display: flex;
}

.transaction-modal-content {
    width: 100%;
    max-width: 520px;
    max-height: 90vh;
    overflow-y: auto;
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 22px;
}

.transaction-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
    margin-bottom: 22px;
}

.transaction-modal-header h3 {
    margin: 0 0 5px;
}

.transaction-modal-header p {
    margin: 0;
    font-size: 12px;
}


/* TOMBOL X */
.transaction-close-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border: 1px solid var(--border);
    border-radius: 7px;
    background: transparent;
    color: var(--white);
    cursor: pointer;
    transition: .2s ease;
}

.transaction-close-btn:hover {
    background: var(--secondary);
    border-color: var(--secondary);
    color: var(--white);
}


/* DETAIL */
.transaction-detail-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

.transaction-detail-item {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
    padding: 12px;
    background: var(--navy);
    border: 1px solid var(--border);
    border-radius: 8px;
}

.transaction-detail-item span {
    color: var(--secondary);
    font-size: 11px;
}

.transaction-detail-item strong {
    color: var(--white);
    font-size: 13px;
    overflow-wrap: anywhere;
}


/* TOMBOL BAGIAN BAWAH POPUP */
.transaction-modal-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-top: 22px;
}

.transaction-modal-actions form {
    margin: 0;
}

/* Hover khusus tombol Tutup pada popup Detail */
.transaction-modal-actions .cancel-btn {
    transition: .2s ease;
}

.transaction-modal-actions .cancel-btn:hover {
    background: var(--secondary);
    border-color: var(--secondary);
    color: var(--white);
}


/* RESPONSIVE */
@media (max-width: 520px) {

    .transaction-modal-content {
        padding: 17px;
    }

    .transaction-detail-grid {
        grid-template-columns: 1fr;
    }

    .transaction-modal-actions {
        flex-direction: column-reverse;
        align-items: stretch;
    }

    .transaction-modal-actions form,
    .transaction-modal-actions button {
        width: 100%;
    }

}

</style>


<!-- =====================================
     JAVASCRIPT
===================================== -->
<script>

// =====================================
// HITUNG PERKIRAAN TOTAL HARGA
// =====================================

const sf = document.querySelector('.module-form');

if (sf) {

    const r = sf.querySelector('[name="id_reservasi"]');
    const s = sf.querySelector('[name="tanggal_mulai"]');
    const e = sf.querySelector('[name="tanggal_selesai"]');

    const out = document.getElementById('priceTotal');
    const det = document.getElementById('priceDetail');

    const rp = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID', {
        maximumFractionDigits: 0
    });

    function calc() {

        const rate = Number(
            r.options[r.selectedIndex]?.dataset.tarif || 0
        );

        if (!r.value || !s.value || !e.value) {

            out.textContent = 'Rp 0';

            det.textContent =
                'Pilih reservasi dan tanggal sewa untuk menghitung total.';

            return;
        }

        const days = Math.floor(
            (
                new Date(e.value + 'T00:00:00') -
                new Date(s.value + 'T00:00:00')
            ) / 86400000
        ) + 1;

        if (days <= 0) {

            out.textContent = 'Tanggal tidak valid';

            det.textContent =
                'Tanggal selesai harus sama atau setelah tanggal mulai.';

            return;
        }

        out.textContent = rp(rate * days);

        det.textContent =
            days + ' hari × ' + rp(rate) + ' per hari';
    }

    r.addEventListener('change', calc);

    s.addEventListener('change', function() {

        e.min = s.value;

        if (e.value && e.value < s.value) {
            e.value = '';
        }

        calc();
    });

    e.addEventListener('change', calc);
}


// =====================================
// PENCARIAN TRANSAKSI
// =====================================

const search = document.getElementById('searchTable');

if (search) {

    search.addEventListener('input', function() {

        const q = this.value.toLowerCase();

        document.querySelectorAll('#dataTable tbody tr').forEach(row => {

            row.style.display =
                row.innerText.toLowerCase().includes(q) ? '' : 'none';

        });
    });
}


// =====================================
// POPUP DETAIL TRANSAKSI
// =====================================

const detailModal = document.getElementById('detailModal');

document.querySelectorAll('.detail-btn').forEach(button => {

    button.addEventListener('click', function() {

        const d = this.dataset;

        document.getElementById('detailId').textContent = d.id;
        document.getElementById('detailReservasi').textContent = d.reservasi;
        document.getElementById('detailPelanggan').textContent = d.pelanggan;
        document.getElementById('detailMobil').textContent = d.mobil;
        document.getElementById('detailPlat').textContent = d.plat;
        document.getElementById('detailMulai').textContent = d.mulai;
        document.getElementById('detailSelesai').textContent = d.selesai;
        document.getElementById('detailTotal').textContent = 'Rp ' + d.total;
        document.getElementById('detailStatus').textContent = d.status.toUpperCase();

        document.getElementById('detailDeleteId').value = d.id;

        detailModal.classList.add('show');

        document.body.style.overflow = 'hidden';

        if (window.lucide) {
            window.lucide.createIcons();
        }
    });
});


// =====================================
// TUTUP POPUP DETAIL
// =====================================

function closeTransactionDetail() {

    detailModal?.classList.remove('show');

    document.body.style.overflow = '';
}

document.getElementById('closeDetail')?.addEventListener(
    'click',
    closeTransactionDetail
);

document.getElementById('closeDetailBottom')?.addEventListener(
    'click',
    closeTransactionDetail
);

detailModal?.addEventListener('click', function(event) {

    if (event.target === detailModal) {
        closeTransactionDetail();
    }
});


// =====================================
// POPUP KONFIRMASI HAPUS
// =====================================

const deleteModal = document.getElementById('deleteModal');

document.getElementById('deleteTransactionBtn')?.addEventListener(
    'click',
    function(event) {

        event.preventDefault();

        const id = document.getElementById('detailDeleteId').value;

        const row = [...document.querySelectorAll('.detail-btn')].find(
            button => button.dataset.id === id
        );

        if (!row) return;

        document.getElementById('deleteCarName').textContent =
            row.dataset.pelanggan;

        document.getElementById('deleteCarPlate').textContent =
            row.dataset.mobil + ' - ' + row.dataset.plat;

        document.getElementById('confirmDelete').dataset.id = id;

        closeTransactionDetail();

        deleteModal.classList.add('show');

        document.body.style.overflow = 'hidden';

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }
);


// =====================================
// KONFIRMASI HAPUS TRANSAKSI
// =====================================

document.getElementById('confirmDelete')?.addEventListener(
    'click',
    function() {

        const id = this.dataset.id;

        if (!id) return;

        const form = document.createElement('form');

        form.method = 'POST';
        form.action = 'transaksi.php';

        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';

        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id';
        idInput.value = id;

        form.appendChild(actionInput);
        form.appendChild(idInput);

        document.body.appendChild(form);

        form.submit();
    }
);


// =====================================
// TUTUP POPUP HAPUS
// =====================================

function hideTransactionDeleteModal() {

    deleteModal?.classList.remove('show');

    document.body.style.overflow = '';
}

document.getElementById('cancelDelete')?.addEventListener(
    'click',
    hideTransactionDeleteModal
);

deleteModal?.addEventListener('click', function(event) {

    if (event.target === deleteModal) {
        hideTransactionDeleteModal();
    }
});


// =====================================
// IKON LUCIDE
// =====================================

if (window.lucide) {
    window.lucide.createIcons();
}

</script>


<?php endPage(); ?>