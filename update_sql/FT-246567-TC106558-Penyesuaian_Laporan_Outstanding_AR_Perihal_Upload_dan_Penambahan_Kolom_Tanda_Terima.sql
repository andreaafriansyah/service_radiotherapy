-- FT-246567-TC106558-Penyesuaian_Laporan_Outstanding_AR_Perihal_Upload_dan_Penambahan_Kolom_Tanda_Terima[AI] START
--
-- Laporan Outstanding AR sekarang mengambil tanda terima (tgl terima / nomor resi /
-- nama penerima) langsung dari gl_ap_ar lewat kolom invoice_num, supaya AR manual
-- dan AR migrasi (mytype 105, tidak punya baris di gl_ar_ap_jo) ikut tampil.
--
-- gl_ap_ar saat ini hanya punya index primary key (gaaid), jadi join by invoice_num
-- perlu index sendiri. Tidak ada perubahan struktur tabel pada task ini.
--
BEGIN;

CREATE INDEX IF NOT EXISTS gl_ap_ar_invoice_num_idx ON gl_ap_ar (invoice_num);

END;
-- FT-246567-TC106558-Penyesuaian_Laporan_Outstanding_AR_Perihal_Upload_dan_Penambahan_Kolom_Tanda_Terima[AI] END
