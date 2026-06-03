-- Tambah kolom untuk menyimpan list topup_options dari response Stage 1 IDRG.
-- Diperlukan supaya saat popup eclaim dibuka ulang, dropdown Top-up Drug bisa
-- di-rebuild dengan semua pilihan (description, code, cost_weight) tanpa harus
-- memanggil ulang API grouping stage 1.
ALTER TABLE public.history_cbg ADD topup_codes varchar NULL;

ALTER TABLE history_cbg
    ADD COLUMN IF NOT EXISTS topup_options TEXT;

COMMENT ON COLUMN history_cbg.topup_options IS
    'Array JSON dari response_idrg.topup_options (InaCBG WS 5.10.7). Elemen: {code, description, type, cost_weight}. Disimpan saat IDRG grouping stage 1, dipakai untuk repopulate dropdown saat reload popup.';

alter table history_cbg
ADD COLUMN IF NOT exists tarif_total_klaim numeric(14, 2) NULL,
ADD COLUMN IF NOT exists cost_weight numeric(14, 2) NULL,
ADD COLUMN IF NOT exists sub_acute_weight numeric(14, 2) NULL,
ADD COLUMN IF NOT exists chronic_weight numeric(14, 2) NULL,
ADD COLUMN IF NOT exists total_cost_weight numeric(14, 2) NULL,
ADD COLUMN IF NOT exists nbr numeric(14, 2) null;

CREATE TABLE public.history_cbg_sync (
	hcsid serial4 NOT NULL,
	hcbgid int4 NULL,
	history_request jsonb NULL,
	history_response jsonb NULL,
	"type" varchar NULL,
	create_time timestamp DEFAULT now() NULL,
	create_id int4 NULL,
	modify_time timestamp DEFAULT now() NULL,
	modify_id int4 NULL,
	regpid int4 NULL,
	CONSTRAINT history_cbg_sync_pkey PRIMARY KEY (hcsid),
	CONSTRAINT hcbg_sync_ref_regpatient FOREIGN KEY (regpid) REFERENCES public.regpatient(regpid) ON DELETE CASCADE ON UPDATE CASCADE
);