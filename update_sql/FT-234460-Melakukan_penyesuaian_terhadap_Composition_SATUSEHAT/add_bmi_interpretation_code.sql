-- FT-234460-Melakukan_penyesuaian_terhadap_Composition_SATUSEHAT[AI] START
-- Tambah kolom untuk menyimpan kode SNOMED CT hasil auto-interpretasi BMI
-- (acuan status gizi SatuSehat, Tabel 7 - Lampiran Terminologi Gizi)
ALTER TABLE patient_vital_signs
  ADD COLUMN IF NOT EXISTS bmi_interpretation_code character varying;

COMMENT ON COLUMN patient_vital_signs.bmi_interpretation_code IS
  'Kode SNOMED CT hasil kategori IMT (Tabel 7 SatuSehat >18 tahun): 717933005 Sangat Kurus, 248342006 Kurus, 43664005 Normal, 238131007 Gemuk, 414915002 Obesitas';
-- FT-234460-Melakukan_penyesuaian_terhadap_Composition_SATUSEHAT[AI] END
