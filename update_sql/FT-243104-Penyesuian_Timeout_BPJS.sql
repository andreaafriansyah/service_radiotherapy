-- Konfig batas waktu (detik) proses Ambil Antrean (getAntrean) Mobile JKN
-- Jika lama proses melebihi batas ini, data di-rollback
INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show, tipe_config)
SELECT 'jkn_timeout_get_antrean', '8', '[JKN] Batas Waktu (Detik) Proses Ambil Antrean Mobile JKN', 'numeric (detik, default 8)', TRUE, 22, TRUE, 'mjkn'
WHERE NOT EXISTS (SELECT 1 FROM configs_rs WHERE confname = 'jkn_timeout_get_antrean');

-- Penanda perjanjian yang diupdate (bukan insert baru) saat Ambil Antrean Mobile JKN dengan data yang sudah ada
-- perjanjian_for_backup diisi trigger taiu_regpatient dengan "SELECT create_id, reg_date, 'registered', a.* FROM perjanjian a" (berdasarkan posisi kolom),
-- jadi kolom baru wajib ada di kedua tabel pada posisi yang sama (paling akhir). Tabel backup di-ALTER lebih dulu.
-- Pastikan sebelum dijalankan kolom terakhir kedua tabel sama (saat ini: is_without_rm).
BEGIN;

ALTER TABLE perjanjian_for_backup ADD COLUMN IF NOT EXISTS is_update_booking_jkn boolean DEFAULT false;
COMMENT ON COLUMN perjanjian_for_backup.is_update_booking_jkn IS 'Penanda perjanjian diupdate kode booking JKN-nya dari getAntrean Mobile JKN (sudah ada perjanjian di tanggal & jadwal yang sama)';

ALTER TABLE perjanjian ADD COLUMN IF NOT EXISTS is_update_booking_jkn boolean DEFAULT false;
COMMENT ON COLUMN perjanjian.is_update_booking_jkn IS 'Penanda perjanjian diupdate kode booking JKN-nya dari getAntrean Mobile JKN (sudah ada perjanjian di tanggal & jadwal yang sama)';

COMMIT;