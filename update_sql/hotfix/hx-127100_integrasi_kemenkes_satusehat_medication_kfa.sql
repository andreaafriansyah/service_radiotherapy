CREATE TABLE public.log_perubahan_kodeobat (
	lpkid serial4 NOT NULL,
	"label" varchar(32) NULL,
	"before" varchar(32) NULL,
	"after" varchar(32) NULL,
	"name_user" varchar(128) NULL,
	create_id int4 NULL,
	create_time timestamp(0) DEFAULT now() NOT NULL,
	CONSTRAINT log_perubahan_kodeobat_pkey PRIMARY KEY (lpkid)
);

ALTER TABLE public.mst_barang ADD kfa_bza varchar NULL;
COMMENT ON COLUMN public.mst_barang.kfa_bza IS 'Kebutuhan Satusehat BZA (BAHAN ZAT AKTIF) / KFA 91';
ALTER TABLE public.mst_barang ADD kfa_pov varchar NULL;
COMMENT ON COLUMN public.mst_barang.kfa_pov IS 'Kebutuhan Satusehat POV (PRODUK OBAT VIRTUAL) / KFA 92';
ALTER TABLE public.mst_barang ADD kfa_poa varchar NULL;
COMMENT ON COLUMN public.mst_barang.kfa_poa IS 'Kebutuhan Satusehat POA (PRODUK OBAT AKTUAL) / KFA 93';
ALTER TABLE public.mst_barang ADD kfa_poak varchar NULL;
COMMENT ON COLUMN public.mst_barang.kfa_poak IS 'Kebutuhan Satusehat POAK (PRODUK OBAT AKTUAL DALAM KEMASAN) / KFA 94';
ALTER TABLE public.mst_barang ADD kfa_poa_umum varchar NULL;
COMMENT ON COLUMN public.mst_barang.kfa_poa_umum IS 'Kebutuhan Satusehat POA Umum (PRODUK OBAT AKTUAL) / KFA 93';
ALTER TABLE public.mst_barang ADD kfa_form_code varchar NULL;
COMMENT ON COLUMN public.mst_barang.kfa_form_code IS 'Kebutuhan Satusehat Form Code KFA';