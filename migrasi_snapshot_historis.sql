-- MIGRASI ONE RENT: snapshot data pelanggan dan mobil pada saat reservasi dibuat.
-- Jalankan setelah BACKUP database mbdminiproject. Tidak menghapus tabel/record apa pun.
USE mbdminiproject;

ALTER TABLE reservasi
  ADD COLUMN snapshot_nama_penyewa VARCHAR(60) NULL,
  ADD COLUMN snapshot_no_hp VARCHAR(20) NULL,
  ADD COLUMN snapshot_merk_mobil VARCHAR(30) NULL,
  ADD COLUMN snapshot_plat_kendaraan VARCHAR(10) NULL,
  ADD COLUMN snapshot_seat_row VARCHAR(10) NULL,
  ADD COLUMN snapshot_tarif_sewa DECIMAL(10,2) NULL;

-- Untuk reservasi lama, nilai diisi dari data master yang masih tersedia saat migrasi.
-- Jika data master pernah diedit sebelumnya, nilai asli yang lama tidak dapat ditebak/dipulihkan dari database ini.
UPDATE reservasi r
LEFT JOIN penyewa p ON p.id_penyewa = r.id_penyewa
LEFT JOIN mobil m ON m.id_mobil = r.id_mobil
SET r.snapshot_nama_penyewa = COALESCE(r.snapshot_nama_penyewa, p.nama_penyewa),
    r.snapshot_no_hp = COALESCE(r.snapshot_no_hp, p.no_hp),
    r.snapshot_merk_mobil = COALESCE(r.snapshot_merk_mobil, m.merk_mobil),
    r.snapshot_plat_kendaraan = COALESCE(r.snapshot_plat_kendaraan, m.plat_kendaraan),
    r.snapshot_seat_row = COALESCE(r.snapshot_seat_row, m.seat_row),
    r.snapshot_tarif_sewa = COALESCE(r.snapshot_tarif_sewa, m.tarif_sewa);
