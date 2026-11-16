-- Task    : PF-253198-penyesuaian_laporan_outstanding_penjamin
-- Dibuat  : 2026-11-12 07:38:07
-- Ket     : Tabel master take-out (exclude) Laporan Outstanding Penjamin + seed dari nilai hardcode lama
-- ─────────────────────────────────────────────────────────

BEGIN;

-- Master take-out untuk Laporan Outstanding Penjamin (accounting::sub_laporan_piutang_perusahaan).
-- Satu baris = satu aturan. Baris jurnal (gl_trans a + gl_transdetail b) dibuang dari laporan
-- jika SEMUA kolom yang terisi cocok. Kolom NULL = berlaku untuk semua nilai.
-- regpid = -1 berarti gl_transdetail.regpid kosong (NULL).
CREATE TABLE IF NOT EXISTS custom_ar_outstanding_exclude (
    id          SERIAL PRIMARY KEY,
    gltid       INTEGER,
    coaid       INTEGER,
    gttid       INTEGER,
    regpid      INTEGER,
    keterangan  VARCHAR(255),
    is_active   BOOLEAN NOT NULL DEFAULT true,
    create_id   INTEGER,
    create_time TIMESTAMP NOT NULL DEFAULT now(),
    CONSTRAINT chk_custom_ar_outstanding_exclude_rule
        CHECK (gltid IS NOT NULL OR gttid IS NOT NULL OR regpid IS NOT NULL)
);

CREATE INDEX IF NOT EXISTS idx_custom_ar_outstanding_exclude_coaid
    ON custom_ar_outstanding_exclude (coaid) WHERE is_active;

COMMENT ON TABLE custom_ar_outstanding_exclude IS 'Take-out Laporan Outstanding Penjamin. Kolom NULL = semua nilai; regpid -1 = regpid kosong.';

-- Seed dari kondisi hardcode lama (hanya jika tabel masih kosong)
INSERT INTO custom_ar_outstanding_exclude (gltid, coaid, gttid, regpid, keterangan)
SELECT v.gltid, v.coaid, v.gttid, v.regpid, v.keterangan
FROM (VALUES
    (16655493, NULL::int, NULL::int, NULL::int, 'Take out gltid (migrasi hardcode)'),
    (16655458, NULL, NULL, NULL, 'Take out gltid (migrasi hardcode)'),
    (16654962, NULL, NULL, NULL, 'Take out gltid (migrasi hardcode)'),
    (10459305, NULL, NULL, NULL, 'Take out gltid (migrasi hardcode)'),
    (NULL, 6283, 1,  NULL, 'Piutang RS Harapan Bunda - take out gttid 1'),
    (NULL, 6283, 51, NULL, 'Piutang RS Harapan Bunda - take out gttid 51'),
    (NULL, 6284, 1,  NULL, 'Piutang RS Sentra Medika Cisalak - take out gttid 1'),
    (NULL, 6284, 51, NULL, 'Piutang RS Sentra Medika Cisalak - take out gttid 51'),
    (NULL, 5632, NULL, -1, 'Piutang BPJS - regpid kosong (perilaku NOT IN lama)')
) v(gltid, coaid, gttid, regpid, keterangan)
WHERE NOT EXISTS (SELECT 1 FROM custom_ar_outstanding_exclude);

INSERT INTO custom_ar_outstanding_exclude (coaid, regpid, keterangan)
SELECT 5632, r.regpid, 'Piutang BPJS - take out regpid (migrasi hardcode)'
FROM unnest(ARRAY[741787, 743910, 277459, 250566, 411437, 358467, 379445, 356909, 356026, 341920,
                  342022, 336995, 318536, 316685, 391464, 405416, 414184, 427452, 443365, 511442,
                  540932, 543279, 572215, 587738, 610054, 752127, 702043, 710312, 711428, 722919,
                  726952, 729263]) AS r(regpid)
WHERE NOT EXISTS (SELECT 1 FROM custom_ar_outstanding_exclude WHERE coaid = 5632 AND regpid > 0);

END;
