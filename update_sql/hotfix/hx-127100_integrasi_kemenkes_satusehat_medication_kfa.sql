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

-- B: FORM KODE KFA
CREATE TABLE public.mst_form_kode_kfa (
	mfkkid serial4 NOT NULL,
	code_form VARCHAR NULL,
	display_form VARCHAR NULL
);

INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (1, 'BS001', 'Aerosol Foam');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (2, 'BS002', 'Aerosol Metered Dose');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (3, 'BS003', 'Aerosol Spray');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (4, 'BS004', 'Oral Spray');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (5, 'BS005', 'Buscal Spray');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (6, 'BS006', 'Transdermal Spray');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (7, 'BS007', 'Topical Spray');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (8, 'BS008', 'Serbuk Spray');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (9, 'BS009', 'Eliksir');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (10, 'BS010', 'Emulsi');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (11, 'BS011', 'Enema');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (12, 'BS012', 'Gas');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (13, 'BS013', 'Gel');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (14, 'BS014', 'Gel Mata');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (15, 'BS015', 'Granul Eﬀervescent');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (16, 'BS016', 'Granula');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (17, 'BS017', 'Intra Uterine Device (IUD)');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (18, 'BS018', 'Implant');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (19, 'BS019', 'Kapsul');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (20, 'BS020', 'Kapsul Lunak');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (21, 'BS021', 'Kapsul Pelepasan Lambat');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (22, 'BS022', 'Kaplet');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (23, 'BS023', 'Kaplet Salut Selaput');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (24, 'BS024', 'Kaplet Salut Enterik');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (25, 'BS025', 'Kaplet Salut Gula');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (26, 'BS026', 'Kaplet Pelepasan Lambat');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (27, 'BS027', 'Kaplet Pelepasan Cepat');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (28, 'BS028', 'Kaplet Kunyah');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (29, 'BS029', 'Kaplet Kunyah Salut Selaput');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (30, 'BS030', 'Krim');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (31, 'BS031', 'Krim Lemak');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (32, 'BS032', 'Larutan');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (33, 'BS033', 'Larutan Inhalasi');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (34, 'BS034', 'Larutan Injeksi');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (35, 'BS035', 'Infus');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (36, 'BS036', 'Obat Kumur');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (37, 'BS037', 'Ovula');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (38, 'BS038', 'Pasta');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (39, 'BS039', 'Pil');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (40, 'BS040', 'Patch');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (41, 'BS041', 'Pessary');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (42, 'BS042', 'Salep');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (43, 'BS043', 'Salep Mata');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (44, 'BS044', 'Sampo');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (45, 'BS045', 'Semprot Hidung');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (46, 'BS046', 'Serbuk Aerosol');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (47, 'BS047', 'Serbuk Oral');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (48, 'BS048', 'Serbuk Inhaler');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (49, 'BS049', 'Serbuk Injeksi');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (50, 'BS050', 'Serbuk Injeksi Lioﬁlisasi');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (51, 'BS051', 'Serbuk Infus');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (52, 'BS052', 'Serbuk Obat Luar / Serbuk Tabur');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (53, 'BS053', 'Serbuk Steril');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (54, 'BS054', 'Serbuk Eﬀervescent');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (55, 'BS055', 'Sirup');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (56, 'BS056', 'Sirup Kering');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (57, 'BS057', 'Sirup Kering Pelepasan Lambat');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (58, 'BS058', 'Subdermal Implants');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (59, 'BS059', 'Supositoria');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (60, 'BS060', 'Suspensi');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (61, 'BS061', 'Suspensi Injeksi');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (62, 'BS062', 'Suspensi / Cairan Obat Luar');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (63, 'BS063', 'Cairan Steril');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (64, 'BS064', 'Cairan Mata');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (65, 'BS065', 'Cairan Diagnostik');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (66, 'BS066', 'Tablet');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (67, 'BS067', 'Tablet Eﬀervescent');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (68, 'BS068', 'Tablet Hisap');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (69, 'BS069', 'Tablet Kunyah');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (70, 'BS070', 'Tablet Pelepasan Cepat');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (71, 'BS071', 'Tablet Pelepasan Lambat');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (72, 'BS072', 'Tablet Disintegrasi Oral');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (73, 'BS073', 'Tablet Dispersibel');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (74, 'BS074', 'Tablet Cepat Larut');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (75, 'BS075', 'Tablet Salut Gula');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (76, 'BS076', 'Tablet Salut Enterik');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (77, 'BS077', 'Tablet Salut Selaput');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (78, 'BS078', 'Tablet Sublingual');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (79, 'BS079', 'Tablet Sublingual Pelepasan Lambat');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (80, 'BS080', 'Tablet Vaginal');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (81, 'BS081', 'Tablet Lapis');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (82, 'BS082', 'Tablet Lapis Lepas Lambat');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (83, 'BS083', 'Chewing Gum');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (84, 'BS084', 'Tetes Mata');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (85, 'BS085', 'Tetes Hidung');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (86, 'BS086', 'Tetes Telinga');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (87, 'BS087', 'Tetes Oral (Oral Drops)');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (88, 'BS088', 'Tetes Mata Dan Telinga');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (89, 'BS089', 'Transdermal');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (90, 'BS090', 'Transdermal Urethral');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (91, 'BS091', 'Tulle/Plester Obat');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (92, 'BS092', 'Vaginal Cream');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (93, 'BS093', 'Vaginal Gel');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (94, 'BS094', 'Vaginal Douche');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (95, 'BS095', 'Vaginal Ring');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (96, 'BS096', 'Vaginal Tissue');
INSERT INTO "public"."mst_form_kode_kfa" ("mfkkid", "code_form", "display_form") VALUES (97, 'BS097', 'Suspensi Inhalasi');
-- E: FORM KODE KFA

-- B: TRANSAKSI_D
ALTER TABLE transaksi_d
    ADD column medis_type varchar;
COMMENT ON COLUMN transaksi_d.medis_type IS 'Kebutuhan Satusehat Tipe Medis';
-- E: TRANSAKSI_D

-- B: TRANSAKSI_D_BACKUP
ALTER TABLE transaksi_d_backup
    ADD column medis_type varchar;
COMMENT ON COLUMN transaksi_d_backup.medis_type IS 'Kebutuhan Satusehat Tipe Medis';
-- E: TRANSAKSI_D_BACKUP