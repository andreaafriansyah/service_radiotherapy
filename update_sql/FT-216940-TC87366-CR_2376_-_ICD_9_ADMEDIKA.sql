CREATE TABLE public.icd9_for_mst (
	ifm_id serial4 NOT NULL,
	code varchar(50) NULL,
	reff_id int4 NULL,
	bphid int4 NOT NULL,
	modify_id int4 NOT NULL,
	modify_time timestamp DEFAULT now() NOT NULL,
	create_id int4 NOT NULL,
	create_time timestamp DEFAULT now() NOT NULL,
	CONSTRAINT icd9_for_mst_pkey PRIMARY KEY (ifm_id)
);