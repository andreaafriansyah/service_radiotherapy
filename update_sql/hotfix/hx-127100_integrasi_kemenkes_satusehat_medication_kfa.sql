-- B: LOG_PERUBAHAN_KODEOBAT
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
-- E: LOG_PERUBAHAN_KODEOBAT

-- B: MST_BARANG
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
ALTER TABLE public.mst_barang ADD kfa_form_display varchar NULL;
COMMENT ON COLUMN public.mst_barang.kfa_form_code IS 'Kebutuhan Satusehat Form Display KFA';
-- e: MST_BARANG

-- B: TRANSAKSI_DAILY_D
ALTER TABLE transaksi_daily_d
    ADD column medis_type varchar;
COMMENT ON COLUMN transaksi_daily_d.medis_type IS 'Kebutuhan Satusehat Tipe Medis';
-- E: TRANSAKSI_DAILY_D

-- B: MST_ROUTE_KFA
CREATE TABLE public.mst_route_kfa (
	mrkid serial4 NOT NULL,
	"code_route" varchar,
	"display_route" varchar,
	"notes" varchar,
	CONSTRAINT mst_route_kfa_pkey PRIMARY KEY (mrkid)
);

INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (1, 'implant', 'Implant', 'Implant');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (2, 'Inhal', 'Inhalation', 'Inhalasi (dihirup)');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (3, 'Instill', 'Instillation', 'Instillation');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (4, 'N', 'Nasal', 'Nasal');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (5, 'O', 'Oral', 'Oral');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (6, 'P', 'Parenteral', 'Parenteral');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (7, 'R', 'Rectal', 'Rektum');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (8, 'SL', 'Sublingual/Buccal/Oro mucosal', 'Sublingual (di bawah lidah) / bukal (diantara gusi & pipi)');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (9, 'TD', 'Transdermal', 'Transdermal');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (10, 'V', 'Vaginal', 'Vagina');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (11, 'Inhal.powder', 'Inhalation Powder', 'Bubuk inhalasi');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (12, 'Inhal.aerosol', 'Inhalation Aerosol', 'Aerosol inhalasi');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (13, 'Inhal.solution', 'Inhalation Solution', 'Larutan inhalasi');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (14, 'urethral', 'Urethral', 'Uretra');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (15, 'TD patch', 'Transdermal Patch', 'Transdermal patch');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (16, 'intravesical', 'Intravesical', 'Intravesical');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (17, 'Instill.solution', 'Instillation Solution', 'Instillation solution');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (18, 'lamella', 'Lamella', 'Ophtalmic');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (19, 'oral aerosol', 'Oral Aerosol', 'Aerosol oral');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (20, 's.c. implant', 'S.C. Implant', 'S.C. implant');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (21, 'ocular', 'Ocular', 'Ocular (mata)');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (22, 'otic', 'Otic', 'Otic (telinga)');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (23, 'cutaneous', 'Cutaneous', 'Kutanea (kulit)');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (24, 'inj.subcutaneous', 'Injection Subcutaneous', 'Subkutan Injeksi (di bawah kulit)');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (25, 'inj.intramuscular', 'Injection Intramuscular', 'Intramuskular Injeksi (di dalam otot)');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (26, 'inj.intravenous', 'Injection Intravenous', 'Intravena Injeksi (ke pembuluh darah)');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (27, 'inj.intrathecal', 'Injection Intrathecal', 'Intratekal Injeksi (sekitar sumsum tulang belakang)');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (28, 'Chewing Gum', 'Chewing Gum', 'Dikunyah');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (29, 'ointment', 'Ointment', 'Topikal');
INSERT INTO "public"."mst_route_kfa" ("mrkid", "code_route", "display_route", "notes") VALUES (30, 'stomatologic', 'stomatologic', 'stomatologic');
-- E: MST_ROUTE_KFA

-- B: MST_MEDIS_TIPE
CREATE TABLE public.mst_medis_tipe (
	mmtid serial4 NOT NULL,
	"code_type" varchar,
	"display_type" varchar,
	"notes" text,
	CONSTRAINT mst_medis_tipe_pkey PRIMARY KEY (mmtid)
);

INSERT INTO "public"."mst_medis_tipe" ("mmtid", "code_type", "display_type", "notes") VALUES (1, 'NC', 'Non-compound', 'Obat non-racikan');
INSERT INTO "public"."mst_medis_tipe" ("mmtid", "code_type", "display_type", "notes") VALUES (2, 'SD', 'Gives of such doses', 'Obat racikan dengan instruksi berikan dalam dosis demikian / d.t.d');
INSERT INTO "public"."mst_medis_tipe" ("mmtid", "code_type", "display_type", "notes") VALUES (3, 'EP', 'Divide into equal parts', 'Obat racikan non-d.t.d');
-- E: MST_MEDIS_TIPE

-- B: APOTEKER -> PERSON
ALTER TABLE public.person ADD COLUMN is_apoteker bool DEFAULT false;
COMMENT ON COLUMN public.person.is_apoteker IS 'Kebutuhan Satusehat USECASE 3';

INSERT INTO "public"."configs" ("cid", "data", "confname", "keterangan", "is_editable", "cgid", "is_show") VALUES (113, 'PID Apoteker', 'pid_apoteker', 'PID Apoteker (Untuk kebutuhan satusehat usecase 3)', 't', 6, 't');
-- E: APOTEKER -> PERSON