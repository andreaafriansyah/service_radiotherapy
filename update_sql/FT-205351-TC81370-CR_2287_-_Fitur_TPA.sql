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
ALTER TABLE insurance_firm ADD COLUMN stid int4 NULL;
ALTER TABLE insurance_firm ADD COLUMN insurance_coorporate int4 NULL;

ALTER TABLE mst_tpa OWNER TO terakorp;

ALTER TABLE regpatient ADD COLUMN tpa_id int4 NULL;
ALTER TABLE regpatient ADD COLUMN firm_tpa int4 NULL;


CREATE TABLE public.sales_type (
	stid serial4 NOT NULL,
	sales_name varchar(64) NOT NULL,
	is_active bool DEFAULT false NOT NULL,
	CONSTRAINT sales_type_pkey PRIMARY KEY (stid)
);
  
ALTER TABLE sales_type OWNER TO terakorp;

INSERT INTO sales_type (stid, sales_name, is_active) VALUES (1, 'Pribadi', 't');
INSERT INTO sales_type (stid, sales_name, is_active) VALUES (2, 'Private Insurance', 't');
INSERT INTO sales_type (stid, sales_name, is_active) VALUES (3, 'Corporate Insurance', 't');
INSERT INTO sales_type (stid, sales_name, is_active) VALUES (4, 'Corporate / Government', 't');
INSERT INTO sales_type (stid, sales_name, is_active) VALUES (5, 'Refferral', 't');
INSERT INTO sales_type (stid, sales_name, is_active) VALUES (6, 'Komunitas', 't');
INSERT INTO sales_type (stid, sales_name, is_active) VALUES (7, 'BPJS Kesehatan', 't');


CREATE TABLE insurance_corporate_rel (
    id SERIAL PRIMARY KEY,
    ifirm_id INT,              -- child
    corporate_ifirm_id INT,   -- corporate parent
    create_id INT,
    modify_id INT,
    create_time INT,
    modify_time INT
);

ALTER TABLE insurance_corporate_rel OWNER TO terakorp;

CREATE TABLE public.mst_coorporate_insurance (
	mcid int4 NOT NULL,
	create_id int4 NULL,
	modify_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	modify_time timestamp DEFAULT now() NULL,
	coorporate_name bpchar(255) NULL,
	is_status bool DEFAULT true NULL,
	CONSTRAINT mst_coorporate_insurance_pkey PRIMARY KEY (mcid)
);

ALTER TABLE mst_coorporate_insurance OWNER TO terakorp;

INSERT INTO list_report_teramedik (nama, keterangan, url, create_id, create_time, modify_id, modify_time, kelompok, is_aktif, status) VALUES 
('Laporan Pendapatan New','Menampilkan Laporan pendapatan dengan format terbaru', '?mod=report_pop&cmd=report_pendapatan',1,NOW(),1,NOW(),4,'t','new' )

ALTER TABLE perujuk_luar ADD COLUMN spesialis varchar(128) NULL; 
ALTER TABLE perujuk_luar ADD COLUMN specialist_id int4 NULL;

ALTER TABLE regpatient ADD COLUMN spesialis_txt varchar(128) NULL;
ALTER TABLE regpatient ADD COLUMN coorperate_id int4 NULL;
ALTER TABLE regpatient ADD COLUMN specialist_id int4 NULL;


CREATE TABLE public.mst_specialist (
	msid int4 NOT NULL,
	create_id int4 NULL,
	modify_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	modify_time timestamp DEFAULT now() NULL,
	specialist_name bpchar(255) NULL,
	is_status bool DEFAULT true NULL,
	CONSTRAINT mst_specialist_pkey PRIMARY KEY (msid)
);

ALTER TABLE mst_specialist OWNER TO terakorp;


CREATE TABLE public.mst_insurance (
	mid int4 NOT NULL,
	create_id int4 NULL,
	modify_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	modify_time timestamp DEFAULT now() NULL,
	insurance_name bpchar(255) NULL,
	is_status bool DEFAULT true NULL,
	CONSTRAINT mst_insurance_pkey PRIMARY KEY (mid)
);

ALTER TABLE mst_insurance OWNER TO terakorp;

ALTER TABLE insurance_firm 
ADD COLUMN insurance_coorporate_source VARCHAR(20) DEFAULT 'insurance_firm';

ALTER TABLE insurance_corporate_rel 
ADD COLUMN corporate_source VARCHAR(20) DEFAULT 'mst_coorporate';

ALTER TABLE regpatient 
ADD COLUMN firm_tpa_source VARCHAR(20) DEFAULT 'insurance_firm';
