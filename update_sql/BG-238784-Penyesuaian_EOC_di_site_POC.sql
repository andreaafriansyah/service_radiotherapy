-- Tambah status "planned" (FHIR SatuSehat EpisodeOfCare.status) sebagai status 5.
-- Kolom status bertipe integer tanpa constraint, jadi cukup update dokumentasinya.
COMMENT ON COLUMN episodeofcare.status IS 'status episode of care:
- 0 | active
- 1 | onhold    -- sementara tidak dilanjutkan atau dipause
- 2 | done      -- eoc selesai
- 3 | cancelled
- 4 | waitlist  -- menunggu, belum mulai ditangani
- 5 | planned   -- direncanakan, belum berjalan
';

COMMENT ON COLUMN episodeofcare_log.status IS 'status episode of care:
- 0 | active
- 1 | onhold    -- sementara tidak dilanjutkan atau dipause
- 2 | done      -- eoc selesai
- 3 | cancelled
- 4 | waitlist  -- menunggu, belum mulai ditangani
- 5 | planned   -- direncanakan, belum berjalan
';

WITH cgss AS (
  INSERT INTO configs_group (cg_name, cg_urutan)
  VALUES ('SATUSEHAT', (SELECT MAX(scg.cg_urutan) FROM configs_group scg))
  RETURNING cgid
)
INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
SELECT 'satusehat_wln_eoc_filter_options', 'f', 'filter pilihan EpisodeOfCare (EOC) per-poli ?', 'boolean', true, cgss.cgid, true
FROM cgss;