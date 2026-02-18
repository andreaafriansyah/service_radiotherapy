ALTER TABLE mst_barang
ADD COLUMN is_reuse BOOLEAN DEFAULT(false),
ADD COLUMN limit_reuse numeric(14,2) DEFAULT(0),
ADD COLUMN special_reuse BOOLEAN DEFAULT(false);

ALTER TABLE transaksi_d
ADD COLUMN is_reuse BOOLEAN DEFAULT(false),
ADD COLUMN kode_reuse VARCHAR(100);

CREATE TABLE public.reuse_brg (
  rbid SERIAL,
  kode_brg VARCHAR(32),
  jumlah NUMERIC(14,2) DEFAULT 0,
  harga_satuan NUMERIC(14,2) DEFAULT 0,
  kode_trans_d INTEGER,
  kode_satuan VARCHAR(32),
  nama_barang VARCHAR,
  kode_reuse VARCHAR(100),
  kode_gk INTEGER,
  status VARCHAR(10),
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE,
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE,
  CONSTRAINT pk_reuse_brg PRIMARY KEY(rbid)
) 
WITH (oids = false);

CREATE INDEX reuse_brg_idx ON public.reuse_brg
  USING btree (rbid);

CREATE INDEX reuse_brg_kode_trans_d_idx ON public.reuse_brg
  USING btree (kode_trans_d);

CREATE INDEX reuse_brg_kode_brg_idx ON public.reuse_brg
  USING btree (kode_brg COLLATE pg_catalog."default");

CREATE TABLE public.reuse_order (
  rsoid SERIAL,
  regpid INTEGER,
  kode_reuse VARCHAR(32),
  jumlah NUMERIC(14,2) DEFAULT 0,
  harga_satuan NUMERIC(14,2) DEFAULT 0,
  kode_satuan VARCHAR(32),
  nama_barang VARCHAR,
  kode_gk INTEGER,
  reuse_ke VARCHAR(10),
  user_order INTEGER,
  tgl_order TIMESTAMP,
  status INTEGER,
  user_app INTEGER,
  app_time TIMESTAMP,
  CONSTRAINT pk_reuse_order PRIMARY KEY(rsoid)
) 
WITH (oids = false);

CREATE INDEX reuse_order_idx ON public.reuse_order
  USING btree (regpid);

CREATE INDEX reuse_order_idx_1 ON public.reuse_order
  USING btree (kode_reuse);

CREATE INDEX reuse_order_idx_2 ON public.reuse_order
  USING btree (rsoid);

CREATE INDEX reuse_order_idx_3 ON public.reuse_order
  USING btree (user_app);

CREATE INDEX reuse_order_idx_4 ON public.reuse_order
  USING btree (user_order);


CREATE TABLE public.request_reuse (
  rreid SERIAL,
  kode_brg VARCHAR(32),
  jumlah NUMERIC(14,2) DEFAULT 0,
  kode_trans_d INTEGER,
  nama_barang VARCHAR,
  kode_reuse VARCHAR(100),
  status VARCHAR(10),
  keterangan TEXT, 
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE,
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE,
  CONSTRAINT pk_request_reuse PRIMARY KEY(rreid)
) 
WITH (oids = false);

CREATE INDEX request_reuse_idx ON public.request_reuse
  USING btree (rreid);

CREATE INDEX request_reuse_kode_trans_d_idx ON public.request_reuse
  USING btree (kode_trans_d);

CREATE INDEX request_reuse_kode_brg_idx ON public.request_reuse
  USING btree (kode_brg);

CREATE INDEX request_reuse_kode_reuse_idx ON public.request_reuse
  USING btree (kode_reuse);

CREATE TABLE public.request_reuse_backup (
  rreid SERIAL,
  kode_brg VARCHAR(32),
  jumlah NUMERIC(14,2) DEFAULT 0,
  kode_trans_d INTEGER,
  nama_barang VARCHAR,
  kode_reuse VARCHAR(100),
  status VARCHAR(10),
  keterangan TEXT, 
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE,
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE,
  delete_id INTEGER,
  delete_time TIMESTAMP WITHOUT TIME ZONE,
  CONSTRAINT pk_request_reuse PRIMARY KEY(rreid)
) 
WITH (oids = false);

CREATE INDEX request_reuse_backup_idx ON public.request_reuse_backup
  USING btree (rreid);

CREATE INDEX request_reuse_backup_kode_trans_d_idx ON public.request_reuse_backup
  USING btree (kode_trans_d);

CREATE INDEX request_reuse_backup_kode_brg_idx ON public.request_reuse_backup
  USING btree (kode_brg);

CREATE INDEX request_reuse_backup_kode_reuse_idx ON public.request_reuse_backup
  USING btree (kode_reuse);


  status reuse
  0 = belum confirmed
  1 = confirmed
  2 = reject
  3 = sedang digunakan
  4 = habis
  5 = hangus

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
VALUES ('gudang_reuse', '210', 'Kode Gudang Reuse', 'integer', 't', 7, 't');

INSERT INTO appsubmodule(amid, modname, varname, description, varvalue)
VALUES (25, 'depo_cssd', 'cmd', 'Transaksi > Pengajuan Reuse', 'cmd=daftar_cssd');

INSERT INTO appsubmodule(amid, modname, varname, description, varvalue)
VALUES (25, 'room_depot', 'cmd', 'Laporan > Laporan Reuse > Laporan Penggunaan Reuse', 'cmd=report_penggunaan_reuse');

INSERT INTO appsubmodule(amid, modname, varname, description, varvalue)
VALUES (25, 'room_depot', 'cmd', 'Laporan > Laporan Reuse > List Stok Reuse', 'cmd=report_stok_reuse');

INSERT INTO appsubmodule(amid, modname, varname, description, varvalue)
VALUES (59, 'cssd', 'cmd', 'Approve CSSD', 'cmd=approve_cssd');

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
VALUES ('cost_bpjs', '80', 'Reduce Cost Group Tarif BPJS', 'float', 't', 7, 't');

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
VALUES ('cost_non_bpjs_sc', '80', 'Reduce Cost Group Tarif Non BPJS Special Case', 'float', 't', 7, 't');

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
VALUES ('cost_bpjs_sc', '80', 'Reduce Cost Group Tarif BPJS Special Case', 'float', 't', 7, 't');

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
VALUES ('coa_reuse_rajal', '6526', 'COA Pendapatan Rajal Reuse', 'Integer', 't', 7, 't');

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
VALUES ('coa_reuse_ranap', '6527', 'COA Pendapatan Ranap Reuse', 'Integer', 't', 7, 't');

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
VALUES ('coa_reuse_igd', '6528', 'COA Pendapatan IGD Reuse', 'Integer', 't', 7, 't');