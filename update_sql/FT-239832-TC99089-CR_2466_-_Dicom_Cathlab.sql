-- FT-239832-TC99089-CR_2466_-_Dicom_Cathlab
-- Jalankan manual sebelum deploy kode terkait (poin 2: flag PACS pada master data operasi cathlab)

ALTER TABLE or_tindakan ADD COLUMN is_pacs boolean DEFAULT false;
COMMENT ON COLUMN or_tindakan.is_pacs IS 'Flag: jika true, orderan cathlab dengan tindakan ini menampilkan tombol view PACS & input ekspertise';

-- poin 4: template ekspertise cathlab (formula_obat, mengikuti pola is_rad/is_rdt/is_farmasi)
ALTER TABLE formula_obat ADD COLUMN is_cathlab boolean DEFAULT false;
COMMENT ON COLUMN formula_obat.is_cathlab IS 'Flag: template ini adalah template ekspertise cathlab';

-- Endoskopi: flag ekspertise pada master data tindakan operasi (mirip is_pacs, khusus utk endoskopi)
ALTER TABLE or_tindakan ADD COLUMN is_ekspertise boolean DEFAULT false;
COMMENT ON COLUMN or_tindakan.is_ekspertise IS 'Flag: jika true, orderan endoskopi dengan tindakan ini menampilkan tombol view ekspertise';
