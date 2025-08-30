CREATE TABLE public.log_apotek_online (
  laoid SERIAL,
  kode_trans INTEGER,
  no_apotik VARCHAR,
  last_status_code VARCHAR,
  last_response TEXT,
  last_request TEXT,
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE,
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE,
  jenis_obat VARCHAR,
  iterasi VARCHAR,
  no_resep_bpjs INTEGER,
  CONSTRAINT log_apotek_online_pkey PRIMARY KEY(laoid)
) 
WITH (oids = false);

CREATE INDEX log_apotek_online_idx ON public.log_apotek_online
  USING btree ((date(create_time)));

CREATE INDEX log_apotek_online_idx1 ON public.log_apotek_online
  USING btree (kode_trans);

  CREATE TABLE public.log_apotek_online_d (
  laodid SERIAL,
  kode_trans INTEGER,
  data_request TEXT,
  data_response TEXT,
  status_kirim BOOLEAN DEFAULT false,
  status_code VARCHAR,
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE,
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE,
  completeurl VARCHAR,
  arrheader TEXT,
  method VARCHAR,
  api VARCHAR,
  CONSTRAINT log_apotek_online_d_pkey PRIMARY KEY(laodid)
) 
WITH (oids = false);

CREATE INDEX log_apotek_online_d_idx1 ON public.log_apotek_online_d
  USING btree (kode_trans);

CREATE TABLE public.log_apotek_online_item (
  laoiid SERIAL,
  kode_trans INTEGER,
  no_sjp VARCHAR,
  no_resep VARCHAR,
  kd_obat VARCHAR,
  nm_obat VARCHAR,
  signa1 VARCHAR,
  signa2 VARCHAR,
  jml NUMERIC(14,2),
  jho NUMERIC(14,2),
  cat VARCHAR,
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE,
  laodid INTEGER,
  kode_brg VARCHAR,
  jenis_obat VARCHAR,
  biaya_tagihan NUMERIC(14,2),
  CONSTRAINT log_apotek_online_item_pkey PRIMARY KEY(laoiid)
) 
WITH (oids = false);

CREATE INDEX log_apotek_online_item_idx1 ON public.log_apotek_online_item
  USING btree (kode_trans);

CREATE TABLE public.iter_apotek (
  iaid SERIAL,
  kode_trans INTEGER,
  sep VARCHAR,
  iter INTEGER,
  is_send BOOLEAN DEFAULT false,
  CONSTRAINT iter_apotek_pkey PRIMARY KEY(iaid)
) 
WITH (oids = false);

CREATE TABLE public.mapping_obat_bpjs (
  mobid SERIAL,
  kode_brg VARCHAR,
  kode VARCHAR,
  nama VARCHAR,
  harga VARCHAR,
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  sediaan INTEGER,
  CONSTRAINT mapping_obat_bpjs_pkey PRIMARY KEY(mobid),
) 
WITH (oids = true);

CREATE TABLE public.mapping_obat_bpjs_backup (
  mobid BIGINT,
  kode_brg VARCHAR,
  kode VARCHAR,
  nama VARCHAR,
  harga VARCHAR,
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  sediaan INTEGER,
  delete_by INTEGER,
  delete_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  mobbid SERIAL,
  CONSTRAINT mapping_obat_bpjs_backup_pkey PRIMARY KEY(mobbid),
  CONSTRAINT mapping_obat_bpjs_backup_ref FOREIGN KEY (mobid)
    REFERENCES public.mapping_obat_bpjs(mobid)
    ON DELETE CASCADE
    ON UPDATE CASCADE
    NOT DEFERRABLE
) 
WITH (oids = true);

INSERT INTO configs_rs ("confname", "data", "description", "data_type", "is_editable", "cgid", "is_show")
VALUES 
  ('pass_apotek_online', '', 'Pass ID Apotek Online', 'pass ID', True, 22, True),
  ('user_key_apotek_online', '', 'User Key Apotek Online', 'String', True, 22, True),
  ('link_bpjs_apotek_online', '', 'Link BPJS Apotek Online', 'Link BPJS Apotek Online', True, 22, True),
  ('ppk_pelayanan_bpjs_apol', '', 'PPK PELAYANAN BPJS APOTEK ONLINE', 'PPK PELAYANAN BPJS APOTEK ONLINE', True, 22, True),
  ('user_apotek_online', '', 'User ID Apotek Online', 'User ID', True, 22, True);