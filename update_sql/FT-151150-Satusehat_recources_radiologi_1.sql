--------------- SQL ---------------



-- Create a temporary table

CREATE LOCAL TEMPORARY TABLE radiologi_order_for_backup0ykvye (
  roid INTEGER,
  regpid INTEGER,
  tgl_order TIMESTAMP WITHOUT TIME ZONE,
  tgl_selesai TIMESTAMP WITHOUT TIME ZONE,
  rsid INTEGER,
  hcid INTEGER,
  tester_id INTEGER,
  diagnosa TEXT,
  is_billed BOOLEAN,
  status VARCHAR(32),
  history TEXT,
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE,
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE,
  romid INTEGER,
  is_mcu BOOLEAN,
  tarif NUMERIC(14,2),
  jml_film INTEGER,
  mpaid INTEGER,
  persentase_pengurang_tarif NUMERIC(14,2),
  is_cito BOOLEAN,
  no_scan VARCHAR,
  is_notread BOOLEAN,
  doc_op INTEGER,
  jenis_film INTEGER,
  mapid INTEGER,
  pacs_status VARCHAR,
  pacs_study_link VARCHAR,
  jml_cd INTEGER,
  ppid INTEGER,
  delete_id BIGINT,
  delete_time TIMESTAMP WITHOUT TIME ZONE,
  delete_desc VARCHAR,
  kesimpulan TEXT
) ;

-- Copy the source table's data to the temporary table

INSERT INTO radiologi_order_for_backup0ykvye (roid, regpid, tgl_order, tgl_selesai, rsid, hcid, tester_id, diagnosa, is_billed, status, history, modify_id, modify_time, create_id, create_time, romid, is_mcu, tarif, jml_film, mpaid, persentase_pengurang_tarif, is_cito, no_scan, is_notread, doc_op, jenis_film, mapid, pacs_status, pacs_study_link, jml_cd, ppid, delete_id, delete_time, delete_desc, kesimpulan)
SELECT roid, regpid, tgl_order, tgl_selesai, rsid, hcid, tester_id, diagnosa, is_billed, status, history, modify_id, modify_time, create_id, create_time, romid, is_mcu, tarif, jml_film, mpaid, persentase_pengurang_tarif, is_cito, no_scan, is_notread, doc_op, jenis_film, mapid, pacs_status, pacs_study_link, jml_cd, ppid, delete_id, delete_time, delete_desc, kesimpulan FROM public.radiologi_order_for_backup;

-- Drop the source table

DROP TABLE public.radiologi_order_for_backup;

-- Create the destination table

CREATE TABLE public.radiologi_order_for_backup (
  roid SERIAL NOT NULL,
  regpid INTEGER NOT NULL,
  tgl_order TIMESTAMP WITHOUT TIME ZONE DEFAULT now() NOT NULL,
  tgl_selesai TIMESTAMP WITHOUT TIME ZONE,
  rsid INTEGER NOT NULL,
  hcid INTEGER,
  tester_id INTEGER,
  diagnosa TEXT,
  is_billed BOOLEAN DEFAULT false NOT NULL,
  status VARCHAR(32),
  history TEXT,
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  romid INTEGER NOT NULL,
  is_mcu BOOLEAN DEFAULT false,
  tarif NUMERIC(14,2) DEFAULT 0,
  jml_film INTEGER DEFAULT 0,
  mpaid INTEGER,
  persentase_pengurang_tarif NUMERIC(14,2),
  is_cito BOOLEAN,
  no_scan VARCHAR,
  is_notread BOOLEAN,
  doc_op INTEGER,
  jenis_film INTEGER,
  mapid INTEGER,
  pacs_status VARCHAR,
  pacs_study_link VARCHAR,
  jml_cd INTEGER,
  ppid INTEGER,
  kesimpulan TEXT,
  delete_id BIGINT,
  delete_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  delete_desc VARCHAR
) 
WITH (oids = false);

COMMENT ON COLUMN public.radiologi_order_for_backup.mpaid
IS 'id key dari table mcu_pasien';

COMMENT ON COLUMN public.radiologi_order_for_backup.jenis_film
IS 'relasi ke mst_jenis_film';

COMMENT ON COLUMN public.radiologi_order_for_backup.kesimpulan
IS 'hasil kesimpulan pemeriksaan';

SELECT setval('public.radiologi_order_for_backup_roid_seq', 1, false);


-- Copy the temporary table's data to the destination table

INSERT INTO public.radiologi_order_for_backup (roid, regpid, tgl_order, tgl_selesai, rsid, hcid, tester_id, diagnosa, is_billed, status, history, modify_id, modify_time, create_id, create_time, romid, is_mcu, tarif, jml_film, mpaid, persentase_pengurang_tarif, is_cito, no_scan, is_notread, doc_op, jenis_film, mapid, pacs_status, pacs_study_link, jml_cd, ppid, kesimpulan, delete_id, delete_time, delete_desc)
SELECT roid, regpid, tgl_order, tgl_selesai, rsid, hcid, tester_id, diagnosa, is_billed, status, history, modify_id, modify_time, create_id, create_time, romid, is_mcu, tarif, jml_film, mpaid, persentase_pengurang_tarif, is_cito, no_scan, is_notread, doc_op, jenis_film, mapid, pacs_status, pacs_study_link, jml_cd, ppid, kesimpulan, delete_id, delete_time, delete_desc FROM radiologi_order_for_backup0ykvye;