-- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] START
-- Master Setup Ketentuan Persentase Tarif Operasi

CREATE TABLE mst_persentase_tarif_operasi (
  mptoid           serial PRIMARY KEY,
  fgid             integer NULL REFERENCES firm_group(fgid),
  ifirm_id         integer NULL REFERENCES insurance_firm(ifirm_id),
  persentase_kamar numeric(7,4) NOT NULL DEFAULT 0,
  tipe_tarif_kamar smallint NOT NULL CHECK (tipe_tarif_kamar IN (1,2)),
  create_id        integer,
  create_time      timestamp without time zone DEFAULT now(),
  modify_id        integer,
  modify_time      timestamp without time zone
);
ALTER TABLE mst_persentase_tarif_operasi OWNER TO terakorp;

COMMENT ON TABLE mst_persentase_tarif_operasi IS 'Header setup ketentuan persentase tarif operasi per group tarif & penjamin';
COMMENT ON COLUMN mst_persentase_tarif_operasi.fgid IS 'FK firm_group.fgid, NULL = ALL';
COMMENT ON COLUMN mst_persentase_tarif_operasi.ifirm_id IS 'FK insurance_firm.ifirm_id, NULL = ALL';
COMMENT ON COLUMN mst_persentase_tarif_operasi.persentase_kamar IS 'Persentase kamar OK, 100% = 1';
COMMENT ON COLUMN mst_persentase_tarif_operasi.tipe_tarif_kamar IS '1 = 150% x tarif kamar OK yang tertinggi, 2 = SUM(kamar OK) x 85%';

CREATE UNIQUE INDEX uq_mst_persentase_tarif_operasi_fg_ifirm
  ON mst_persentase_tarif_operasi (COALESCE(fgid, -1), COALESCE(ifirm_id, -1));

CREATE TABLE mst_persentase_tarif_operasi_d (
  mptodid     serial PRIMARY KEY,
  mptoid      integer NOT NULL REFERENCES mst_persentase_tarif_operasi(mptoid) ON DELETE CASCADE,
  odcid       integer NOT NULL REFERENCES or_dokter_configs(odcid),
  persentase  numeric(7,4) NOT NULL DEFAULT 0,
  is_sayatan  boolean NOT NULL,
  tindakan_ke smallint NOT NULL CHECK (tindakan_ke BETWEEN 1 AND 4),
  CONSTRAINT uq_mst_persentase_tarif_operasi_d UNIQUE (mptoid, odcid, is_sayatan, tindakan_ke)
);
ALTER TABLE mst_persentase_tarif_operasi_d OWNER TO terakorp;

COMMENT ON TABLE mst_persentase_tarif_operasi_d IS 'Detail persentase tarif operasi per tim operasi, sayatan, dan tindakan ke';
COMMENT ON COLUMN mst_persentase_tarif_operasi_d.odcid IS 'FK or_dokter_configs.odcid (yang dipakai odcid 1-5)';
COMMENT ON COLUMN mst_persentase_tarif_operasi_d.persentase IS 'Persentase tarif, 100% = 1';
COMMENT ON COLUMN mst_persentase_tarif_operasi_d.is_sayatan IS 'TRUE = Satu Sayatan, FALSE = Beda Sayatan';
COMMENT ON COLUMN mst_persentase_tarif_operasi_d.tindakan_ke IS '1,2,3,4 (4 = tindakan ke 4 dan seterusnya)';

-- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] END

-- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] START
-- REVISI 2026-10-08 (jalankan setelah DDL di atas)

-- 1. ketentuan kamar operasi tidak wajib (NULL = tidak di-setting, trigger memakai 100%)
ALTER TABLE mst_persentase_tarif_operasi ALTER COLUMN tipe_tarif_kamar DROP NOT NULL;
ALTER TABLE mst_persentase_tarif_operasi ALTER COLUMN persentase_kamar DROP NOT NULL;
ALTER TABLE mst_persentase_tarif_operasi ALTER COLUMN persentase_kamar DROP DEFAULT;
COMMENT ON COLUMN mst_persentase_tarif_operasi.tipe_tarif_kamar IS '1 = 150% x tarif kamar OK yang tertinggi, 2 = SUM(kamar OK) x 85%, NULL = tidak di-setting (100%)';
COMMENT ON COLUMN mst_persentase_tarif_operasi.persentase_kamar IS 'Persentase kamar OK, 100% = 1, NULL bila tipe_tarif_kamar tidak di-setting';

-- 2. log perubahan (edit & hapus): snapshot data sebelum diubah, siapa, kapan
CREATE TABLE mst_persentase_tarif_operasi_log (
  mptolid     serial PRIMARY KEY,
  mptoid      integer NOT NULL,
  aksi        varchar(10) NOT NULL,
  data_lama   jsonb,
  create_id   integer,
  create_time timestamp without time zone DEFAULT now()
);
ALTER TABLE mst_persentase_tarif_operasi_log OWNER TO terakorp;

COMMENT ON TABLE mst_persentase_tarif_operasi_log IS 'Log perubahan mst_persentase_tarif_operasi (data sebelum edit/hapus)';
COMMENT ON COLUMN mst_persentase_tarif_operasi_log.mptoid IS 'mst_persentase_tarif_operasi.mptoid (tanpa FK agar log hapus tetap tersimpan)';
COMMENT ON COLUMN mst_persentase_tarif_operasi_log.aksi IS 'edit / hapus';
COMMENT ON COLUMN mst_persentase_tarif_operasi_log.data_lama IS 'Snapshot header + detail (key detail) sebelum perubahan';
COMMENT ON COLUMN mst_persentase_tarif_operasi_log.create_id IS 'pid user yang mengubah';
COMMENT ON COLUMN mst_persentase_tarif_operasi_log.create_time IS 'waktu perubahan';

CREATE INDEX idx_mst_persentase_tarif_operasi_log_mptoid ON mst_persentase_tarif_operasi_log (mptoid);
-- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] END

-- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] START
-- REVISI 2026-10-09: multi penjamin per setting (jalankan setelah revisi 2026-10-08)
-- 1 penjamin hanya boleh terdaftar di 1 setting (unique ifirm_id)

-- 1. header: penanda setting untuk semua penjamin (ALL)
ALTER TABLE mst_persentase_tarif_operasi ADD COLUMN is_semua_penjamin boolean NOT NULL DEFAULT TRUE;
COMMENT ON COLUMN mst_persentase_tarif_operasi.is_semua_penjamin IS 'TRUE = berlaku untuk semua penjamin (ALL), FALSE = hanya penjamin di mst_persentase_tarif_operasi_penjamin';

-- 2. daftar penjamin per setting
CREATE TABLE mst_persentase_tarif_operasi_penjamin (
  mptopid  serial PRIMARY KEY,
  mptoid   integer NOT NULL REFERENCES mst_persentase_tarif_operasi(mptoid) ON DELETE CASCADE,
  ifirm_id integer NOT NULL REFERENCES insurance_firm(ifirm_id),
  CONSTRAINT uq_mst_persentase_tarif_operasi_penjamin_ifirm UNIQUE (ifirm_id)
);
ALTER TABLE mst_persentase_tarif_operasi_penjamin OWNER TO terakorp;

COMMENT ON TABLE mst_persentase_tarif_operasi_penjamin IS 'Daftar penjamin per setting ketentuan biaya operasi (1 penjamin hanya di 1 setting)';
COMMENT ON COLUMN mst_persentase_tarif_operasi_penjamin.mptoid IS 'FK mst_persentase_tarif_operasi.mptoid';
COMMENT ON COLUMN mst_persentase_tarif_operasi_penjamin.ifirm_id IS 'FK insurance_firm.ifirm_id';

CREATE INDEX idx_mst_persentase_tarif_operasi_penjamin_mptoid ON mst_persentase_tarif_operasi_penjamin (mptoid);

-- 3. migrasi data lama (1 penjamin di header => tabel penjamin)
INSERT INTO mst_persentase_tarif_operasi_penjamin (mptoid, ifirm_id)
SELECT mptoid, ifirm_id FROM mst_persentase_tarif_operasi WHERE ifirm_id IS NOT NULL;

UPDATE mst_persentase_tarif_operasi SET is_semua_penjamin = (ifirm_id IS NULL);

-- 4. unique lama (fgid, ifirm_id) diganti: setting "semua penjamin" hanya 1 per group tarif
DROP INDEX uq_mst_persentase_tarif_operasi_fg_ifirm;
CREATE UNIQUE INDEX uq_mst_persentase_tarif_operasi_fg_semua_penjamin
  ON mst_persentase_tarif_operasi (COALESCE(fgid, -1)) WHERE is_semua_penjamin;

-- 5. kolom penjamin tunggal tidak dipakai lagi
ALTER TABLE mst_persentase_tarif_operasi DROP COLUMN ifirm_id;
-- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] END
