-- Task    : FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap
-- Dibuat  : 2026-09-16 09:00:56
-- Ket     : Tambah kolom tgl_po ke gl_fixed_asset + backfill dari spb_gudang_besar
-- ─────────────────────────────────────────────────────────

-- FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] START
-- Kolom baru penampung Tanggal PO pada aktiva tetap.
-- Aset dari PO  -> diisi dari spb_gudang_besar.tgl_spbgb
-- Aset manual   -> diisi manual lewat form Pendaftaran Aktiva Tetap
ALTER TABLE gl_fixed_asset ADD COLUMN tgl_po date;

COMMENT ON COLUMN gl_fixed_asset.tgl_po IS 'Tanggal PO. Dari spb_gudang_besar.tgl_spbgb bila aset berasal dari PO, atau diisi manual';

-- Backfill data lama yang sudah punya kode PO.
-- Tidak perlu backup: kolom tgl_po baru dibuat di atas, seluruh nilainya masih NULL.
UPDATE gl_fixed_asset a
   SET tgl_po = d.tgl_spbgb::date
  FROM spb_gudang_besar d
 WHERE REPLACE(COALESCE(a.kode_spbgb, ''), 'PO#', '') = d.kode_spbgb
   AND COALESCE(a.kode_spbgb, '') <> ''
   AND a.tgl_po IS NULL;
-- FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] END
