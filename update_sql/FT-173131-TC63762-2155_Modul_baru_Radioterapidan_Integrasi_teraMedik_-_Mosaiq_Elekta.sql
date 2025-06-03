ALTER TABLE public.radio_therapy_order ADD radiotherapy_ke int NULL;

alter table public.radio_therapy_order add jml_tdk_paket int null;

alter table public.radio_therapy_order_mst add is_finished bool null default false;

-- public.paket_pasien_perjanjian definition

-- Drop table

-- DROP TABLE public.paket_pasien_perjanjian;

CREATE TABLE public.paket_pasien_perjanjian (
	pppid bigserial NOT NULL,
	prid int4 NULL,
	pid int4 NULL,
	status int4 DEFAULT 0 NULL,
	regpid int8 NULL,
	tgl_register_paket timestamp DEFAULT now() NULL,
	create_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	modify_id int4 NULL,
	modify_time timestamp DEFAULT now() NULL,
	hcid int4 NULL,
	ifirm_id int4 NULL,
	tarif numeric(14, 2) DEFAULT 0 NULL,
	jumlah_kunjungan int4 DEFAULT 0 NULL,
	close_id int4 NULL,
	close_time timestamp NULL,
	CONSTRAINT paket_pasien_perjanjian_pkey PRIMARY KEY (pppid)
);

ALTER TABLE public.paket_pasien_kunjungan ADD pppid int8 NULL;
COMMENT ON COLUMN public.paket_pasien_kunjungan.pppid IS 'id untuk pasien perjnajian';

ALTER TABLE public.radio_therapy_order ADD is_closed boolean DEFAULT false NULL;
