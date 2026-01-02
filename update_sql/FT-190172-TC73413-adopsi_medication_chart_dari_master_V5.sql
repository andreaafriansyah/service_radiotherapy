CREATE TABLE public.patient_medication_daily (
  pmdid BIGSERIAL,
  pmsid BIGINT,
  tgl_plot DATE,
  jam_plot INTEGER,
  qty_plot NUMERIC(14,4) DEFAULT 0,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  create_id INTEGER NOT NULL,
  modify_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  modify_id INTEGER NOT NULL,
  tidak_diberikan BOOLEAN DEFAULT false,
  data_tidak_diberikan TEXT,
  alasan_tidak_diberikan VARCHAR,
  alasan_tidak_diberikan_txt TEXT,
  CONSTRAINT patient_medication_daily_pkey PRIMARY KEY(pmdid)
) 
WITH (oids = false);

COMMENT ON COLUMN public.patient_medication_daily.tidak_diberikan
IS 'flag penanda pada ploting ini, obat tidak diberikan';

COMMENT ON COLUMN public.patient_medication_daily.data_tidak_diberikan
IS 'berisi serialize user dan waktu tidak diberikan';

COMMENT ON COLUMN public.patient_medication_daily.alasan_tidak_diberikan
IS 'dari dropdown';

COMMENT ON COLUMN public.patient_medication_daily.alasan_tidak_diberikan_txt
IS 'tambahan alasan tidak diberikan (freetext)';


CREATE TABLE public.patient_medication_daily_d (
  pmddid BIGSERIAL,
  pmdid BIGINT,
  tgl_realisasi DATE NOT NULL,
  jam_realisasi TIME WITHOUT TIME ZONE,
  ttd_petugas TEXT,
  ttd_pasien TEXT,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  create_id INTEGER NOT NULL,
  modify_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  modify_id INTEGER NOT NULL,
  CONSTRAINT patient_medication_daily_d_pkey PRIMARY KEY(pmddid)
) 
WITH (oids = false);


CREATE TABLE public.patient_medication_changes (
  pmcid SERIAL,
  kode_trans_daily INTEGER,
  kode_brg_orig VARCHAR,
  kode_brg_new VARCHAR,
  notes VARCHAR,
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  kode_trans_d INTEGER,
  is_closed BOOLEAN DEFAULT false,
  kode_trans_d_head INTEGER,
  CONSTRAINT patient_medication_changes_pkey PRIMARY KEY(pmcid)
) 
WITH (oids = false);

COMMENT ON COLUMN public.patient_medication_changes.kode_trans_d
IS 'Flag sudah tersimpan saat ganti';

COMMENT ON COLUMN public.patient_medication_changes.kode_trans_d_head
IS 'terisi apabila resep yg terdapat ganti obat dilakukan edit';

CREATE TABLE public.patient_medication_daily_trans (
  pmdtid BIGSERIAL,
  pmdid BIGINT,
  kode_trans_d INTEGER,
  qty_use NUMERIC(14,4) DEFAULT 0,
  CONSTRAINT patient_medication_daily_trans_pkey PRIMARY KEY(pmdtid)
) 
WITH (oids = false);

COMMENT ON COLUMN public.patient_medication_daily_trans.kode_trans_d
IS 'Relasi dengan transaksi.kode_trans_d';

COMMENT ON COLUMN public.patient_medication_daily_trans.qty_use
IS 'QTY yang diberikan berdasarkan eksekusi farmasi';

CREATE TABLE public.patient_medication_daily_verif (
  pmdvid BIGSERIAL,
  pmdid BIGINT,
  data_benar TEXT,
  ttd_verif TEXT,
  is_completed BOOLEAN DEFAULT false,
  keterangan TEXT,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  create_id INTEGER NOT NULL,
  modify_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  modify_id INTEGER NOT NULL,
  CONSTRAINT patient_medication_daily_verif_pkey PRIMARY KEY(pmdvid)
) 
WITH (oids = false);

COMMENT ON COLUMN public.patient_medication_daily_verif.data_benar
IS 'serialize data 7 benar (user id dan waktu)';


CREATE TABLE public.patient_medication_interval (
  pmiid BIGSERIAL,
  signa VARCHAR,
  aturan_pakai VARCHAR,
  standard_interval_jam VARCHAR,
  CONSTRAINT patient_medication_interval_pkey PRIMARY KEY(pmiid)
) 
WITH (oids = false);

CREATE TABLE public.patient_medication_item_manual (
  pmimid BIGSERIAL,
  kode_manual INTEGER DEFAULT 0 NOT NULL,
  regpid INTEGER,
  nama_brg VARCHAR,
  signa VARCHAR,
  kode_signa VARCHAR,
  satuan_obat VARCHAR,
  kegunaan_obat VARCHAR,
  waktu_minum_tambahan VARCHAR,
  instruksi_tambahan VARCHAR,
  rute_obat VARCHAR,
  jumlah NUMERIC(14,2),
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  create_id INTEGER NOT NULL,
  modify_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  modify_id INTEGER NOT NULL,
  CONSTRAINT patient_medication_item_manual_pkey PRIMARY KEY(pmimid)
) 
WITH (oids = false);


CREATE TABLE public.patient_medication_setting (
  pmsid BIGSERIAL,
  regpid INTEGER,
  kode_trans_daily_d INTEGER,
  kode_trans_manual INTEGER,
  tgl_mulai DATE,
  jam_mulai TIME WITHOUT TIME ZONE,
  jam_mulai_real TIME WITHOUT TIME ZONE,
  signa VARCHAR,
  rute VARCHAR,
  kegunaan VARCHAR,
  aturan_interval INTEGER,
  obat_dihentikan BOOLEAN DEFAULT false,
  obat_dihentikan_ket TEXT,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  create_id INTEGER NOT NULL,
  modify_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  modify_id INTEGER NOT NULL,
  data_hari_pertama TEXT,
  satuan VARCHAR,
  konversi_satuan NUMERIC(14,2) DEFAULT 1 NOT NULL,
  kode_trans_d INTEGER,
  keterangan TEXT,
  CONSTRAINT patient_medication_setting_pkey PRIMARY KEY(pmsid)
) 
WITH (oids = false);

COMMENT ON COLUMN public.patient_medication_setting.kode_trans_manual
IS 'Apabila Dari Obat Manual Medication Chart';

COMMENT ON COLUMN public.patient_medication_setting.aturan_interval
IS 'Relasi dengan table patient_medication_interval';

COMMENT ON COLUMN public.patient_medication_setting.data_hari_pertama
IS 'khusus kegunaan rutin (penentuan plotting hari pertama)';

COMMENT ON COLUMN public.patient_medication_setting.kode_trans_d
IS 'Khusus obat tambahan (relasi transkasi.transaksi_d)';

CREATE TABLE public.patient_medication_ttd_patient (
  pmtpid BIGSERIAL,
  regpid INTEGER,
  tgl DATE,
  jam VARCHAR,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  create_id INTEGER NOT NULL,
  ttd_pasien TEXT,
  CONSTRAINT patient_medication_ttd_patient_pkey PRIMARY KEY(pmtpid)
) 
WITH (oids = false);

ALTER TABLE patient_medication_daily_verif
ADD COLUMN level_verif INTEGER DEFAULT (1);