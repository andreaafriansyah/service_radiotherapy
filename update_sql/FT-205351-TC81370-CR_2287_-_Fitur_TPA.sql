CREATE TABLE public.mst_tpa (
	mtid int4 NOT NULL,
	create_id int4 NULL,
	modify_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	modify_time timestamp DEFAULT now() NULL,
	tpa_name bpchar(255) NULL,
	is_status bool DEFAULT true NULL,
	CONSTRAINT mst_tpa_pkey PRIMARY KEY (mtid)
);

ALTER TABLE insurance_firm ADD COLUMN tpa_id int4 NULL;
ALTER TABLE insurance_firm ADD COLUMN type_tpa int4 NULL;
ALTER TABLE insurance_firm ADD COLUMN is_cob bool default false NULL;
ALTER TABLE insurance_firm ADD COLUMN type_cob int4 NULL;