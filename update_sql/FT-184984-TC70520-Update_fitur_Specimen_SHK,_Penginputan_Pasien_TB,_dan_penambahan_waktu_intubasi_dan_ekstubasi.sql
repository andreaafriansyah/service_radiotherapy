ALTER TABLE public.history_cbg
ADD COLUMN is_ventilator BOOLEAN,
ADD COLUMN intubasi TIMESTAMP WITHOUT TIME ZONE,
ADD COLUMN ekstubasi TIMESTAMP WITHOUT TIME ZONE,
ADD COLUMN add_payment_amt NUMERIC;

CREATE TABLE public.history_cbg_sitb (
  hcbgsid SERIAL,
  regpid INTEGER,
  nomor_sep VARCHAR,
  nomor_register_sitb VARCHAR,
  code VARCHAR,
  message VARCHAR,
  status VARCHAR,
  detail VARCHAR,
  create_time TIMESTAMP WITH TIME ZONE DEFAULT now(),
  create_id INTEGER,
  is_use BOOLEAN DEFAULT true,
  from_method VARCHAR,
  tipe_send VARCHAR
) 
WITH (oids = true);


ALTER TABLE public.history_persalinan_delivery
  ADD COLUMN shk_spesimen_ambil VARCHAR;

ALTER TABLE public.history_persalinan_delivery
  ADD COLUMN shk_alasan VARCHAR;

ALTER TABLE public.history_persalinan_delivery
  ADD COLUMN shk_lokasi VARCHAR;

ALTER TABLE public.history_persalinan_delivery
  ADD COLUMN shk_spesimen_dttm TIMESTAMP;