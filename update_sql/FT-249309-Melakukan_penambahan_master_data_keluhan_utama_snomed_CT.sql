-- FT-249309-Melakukan_penambahan_master_data_keluhan_utama_snomed_CT[AI] START
-- Master Data Keluhan Utama Snomed CT (SatuSehat -> Setup).
-- mst_keluhan belum punya penanda aktif/non-aktif, padahal menu barunya menyediakan
-- tombol Nonaktifkan dan centang Status Aktif.
BEGIN;

ALTER TABLE mst_keluhan ADD COLUMN IF NOT EXISTS is_aktif boolean DEFAULT TRUE;

-- data lama dianggap aktif supaya autocomplete keluhan tidak berubah perilakunya
UPDATE mst_keluhan SET is_aktif = TRUE WHERE is_aktif IS NULL;

COMMENT ON COLUMN mst_keluhan.is_aktif IS 'penanda data keluhan snomed masih dipakai (TRUE) atau sudah dinonaktifkan (FALSE)';

-- filter pencarian di master data memakai display dan code
CREATE INDEX IF NOT EXISTS mst_keluhan_display_idx ON mst_keluhan (upper(display));
CREATE INDEX IF NOT EXISTS mst_keluhan_code_idx ON mst_keluhan (code);

END;
-- FT-249309-Melakukan_penambahan_master_data_keluhan_utama_snomed_CT[AI] END
