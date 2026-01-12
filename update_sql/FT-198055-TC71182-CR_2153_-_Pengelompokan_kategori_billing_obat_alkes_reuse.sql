ALTER TABLE mst_barang
ADD COLUMN is_reuse BOOLEAN DEFAULT(false),
ADD COLUMN limit_reuse numeric(14,2) DEFAULT(0);

ALTER TABLE transaksi_d
ADD COLUMN is_reuse BOOLEAN DEFAULT(false);

CREATE TABLE public.reuse_brg (
  rbid SERIAL,
  kode_brg VARCHAR(32),
  jumlah NUMERIC(14,2) DEFAULT 0,
  harga_satuan NUMERIC(14,2) DEFAULT 0,
  kode_trans_d INTEGER,
  kode_satuan VARCHAR(32),
  nama_barang VARCHAR,
  kode_reuse VARCHAR(100),
  bphid INTEGER DEFAULT 16,
  is_reuse BOOLEAN DEFAULT false,
  CONSTRAINT pk_reuse_brg PRIMARY KEY(rbid)
) 
WITH (oids = false);

CREATE INDEX reuse_brg_idx ON public.reuse_brg
  USING btree (rbid);

CREATE INDEX reuse_brg_kode_trans_d_idx ON public.reuse_brg
  USING btree (kode_trans_d);

CREATE INDEX reuse_brg_kode_brg_idx ON public.reuse_brg
  USING btree (kode_brg COLLATE pg_catalog."default");