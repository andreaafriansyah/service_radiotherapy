CREATE TABLE public.laporan_backdate_billing (
	lbbid serial4 NOT NULL,
	regpid int4 NOT NULL,
	bpid int4 NOT NULL,
	bpayid int4 NULL,
	date_before timestamp NULL,
	date_after timestamp NULL,
	tipe varchar NULL,
	create_time timestamp DEFAULT now() NULL,
	create_id int4 NULL,
	CONSTRAINT laporan_backdate_billing_pk PRIMARY KEY (lbbid)
);

-- Permissions

ALTER TABLE public.laporan_backdate_billing OWNER TO terakorp;
