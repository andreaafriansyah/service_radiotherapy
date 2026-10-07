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

COMMENT ON TABLE mst_persentase_tarif_operasi_d IS 'Detail persentase tarif operasi per tim operasi, sayatan, dan tindakan ke';
COMMENT ON COLUMN mst_persentase_tarif_operasi_d.odcid IS 'FK or_dokter_configs.odcid (yang dipakai odcid 1-5)';
COMMENT ON COLUMN mst_persentase_tarif_operasi_d.persentase IS 'Persentase tarif, 100% = 1';
COMMENT ON COLUMN mst_persentase_tarif_operasi_d.is_sayatan IS 'TRUE = Satu Sayatan, FALSE = Beda Sayatan';
COMMENT ON COLUMN mst_persentase_tarif_operasi_d.tindakan_ke IS '1,2,3,4 (4 = tindakan ke 4 dan seterusnya)';

-- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] END
