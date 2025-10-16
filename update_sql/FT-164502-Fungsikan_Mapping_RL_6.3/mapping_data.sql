CREATE TABLE public.rl_data_mapping(
	rdmid serial4 NOT NULL,
	parent_id int4 NULL,
	data_name varchar NULL,
	data_order int4 NULL,
	is_header bool DEFAULT false NOT NULL,
	rtmid int4 NOT NULL,
	CONSTRAINT rl_data_mapping_pkey PRIMARY KEY (rdmid),
	CONSTRAINT rl_data_mapping_rl_type_mapping_fk FOREIGN KEY (rtmid) REFERENCES public.rl_type_mapping(rtmid) ON DELETE CASCADE ON UPDATE CASCADE
);
COMMENT ON TABLE public.rl_data_mapping IS 'data mapping RL 6.3';

-- Auto-generated SQL script #202502202320
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (1,'PATOLOGI KLINIK',1,true,1);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (2,'MIKROBIOLOGI KLINIK',2,true,1);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (3,'PARASITOLOGI KLINIK',3,true,1);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (4,'PATOLOGI ANATOMI',4,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (5,1,'Hematologi',1,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (6,1,'Kimia Klinik',2,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (7,1,'Imunologi Klinik',3,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (8,1,'Urinalisis dan analisis cairan',4,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (9,1,'Hemostasis',5,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (10,2,'Pemeriksaan dahak mikroskopis TBC Bakteri Tahan Asam (Mycobakterium tuberkulosis)',6,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (11,2,'Biakan dan identifikasi bakteri aerob, serta uji kepekaan terhadap antibiotik',7,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (12,2,'Biakan virus dan uji kepekaan terhadap antivirus',8,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (13,2,'Biakan dan identifikasi M. tuberculosis dan uji kepekaan terhadap OAT',9,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (14,2,'Pemeriksaan berbasis molekuler untuk deteksi virus DNA dan RNA terutama virus Influenza, SARS-CoV 1 dan 2, HIV',10,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (15,2,'Pemeriksaan Tes Cepat Molekuler (TCM) untuk TBC dan TBC Resistan Obat (RO)',11,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (16,2,'Pemeriksaan berbasis molekuler untuk deteksi bakteri aerob, anaerob dan bakteri fastidious lainnya',12,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (17,2,'Pemeriksaan berbasis molekuler untuk deteksi gen pengkode resistensi antimikroba',13,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (18,2,'Pemeriksaan berbasis molekuler untuk deteksi jamur',14,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (19,3,'Pemeriksaan Mikroskopis',15,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (20,3,'Pemeriksaan Jamur',16,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (21,4,'Pemeriksaan tindakan biopsi aspirasi jarum halus dan/atau tindakan kedokteran lainnya',17,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (22,4,'Pemeriksaan Sitopatologi',18,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (23,4,'Pemeriksaan Histopatologi',19,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (24,4,'Pemeriksaan Imunopatologi',20,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,is_header,rtmid)
	VALUES (25,4,'Pemeriksaan Patologi Molekuler',21,true,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (26,4,'Pemeriksaan Potong Beku',22,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (27,4,'Pemeriksaan Otopsi Klinik',23,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (28,5,'Kadar Hemoglobin',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (29,5,'Nilai Hematokrit',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (30,5,'Hitung Lekosit',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (31,5,'Hitung Eritrosit',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (32,5,'Hitung Eosinophil',5,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (33,5,'Hitung Jenis Lekosit (%/absolut)',6,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (34,5,'Laju Endap Darah',7,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (35,5,'Hitung Retikulosit',8,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (36,5,'Hitung Trombosit',9,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (37,6,'Protein Total',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (38,6,'Albumin',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (39,6,'Globulin',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (40,6,'Bilirubin Total/Direk/Indirek',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (41,6,'SGOT/AST',5,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (42,6,'SGPT/ALT',6,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (43,6,'Ureum/BUN',7,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (44,6,'Kreatinin (eGFR)',8,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (45,6,'Asam Urat',9,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (46,6,'Trigliserida',10,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (47,6,'Kolesterol Total',11,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (48,6,'Kolesterol HDL',12,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (49,6,'Kolesterol LDL (direk)',13,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (50,6,'Glukosa Sewaktu/Puasa / 2jam PP',14,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (51,6,'HbA1c',15,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (52,6,'Fosfatase alkali',16,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (53,6,'Gamma GT',17,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (54,6,'LDH',18,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (55,6,'G 6 PD',19,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (56,6,'Amilase',20,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (57,6,'Lipase',21,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (58,6,'Cholinesterase',22,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (59,6,'CK Total -CK MB',23,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (60,6,'SI/TIBC',24,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (61,6,'Elektrolit Darah (Na, K, Cl, Ca, Mg, P)',25,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (62,6,'Analisa Gas Darah',26,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (63,7,'Widal',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (64,7,'Antibodi anti SARS-CoV-2',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (65,7,'Antigen SARS-CoV-2',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (66,7,'Dengue IgG-IgM',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (67,7,'HBs Ag',5,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (68,7,'Anti HBs',6,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (69,7,'Anti HBc',7,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (70,7,'Anti HBe',8,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (71,7,'Hbe Ag',9,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (72,7,'Anti HCV',10,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (73,7,'IgM Anti HAV',11,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (74,7,'Anti HIV',12,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (75,7,'NS1 (non structure antigen) Dengue',13,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (76,7,'Tes Antigen Malaria',14,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (77,7,'T3/T4 total',15,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (78,7,'FT3/FT4',16,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (79,7,'TSH',17,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (80,8,'Protein/albumin',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (81,8,'Urobilinogen',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (82,8,'Bilirubin',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (83,8,'Sedimen Urine',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (84,8,'NAPZA Skrining',5,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (85,9,'Masa perdarahan',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (86,9,'Masa pembekuan',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (87,9,'Masa prothrombin plasma',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (88,9,'Masa tromboplastin partial teraktivasi',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (89,9,'Masa thrombin',5,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (90,9,'Fibrinogen',6,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (91,9,'D-dimer',7,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (92,9,'Lupus anticoagulant',8,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (93,10,'Negatif',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (94,10,'1-9',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (95,10,'1+',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (96,10,'2+',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (97,10,'3+',5,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (98,10,'Tidak Dilakukan',6,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (99,14,'PCR',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (100,14,'Real time PCR',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (101,14,'Tes Cepat Molekuler',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (102,14,'Hibridisasi',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (103,14,'Sekuensing',5,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (104,14,'Metode lainnya',6,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (105,15,'Negatif',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (106,15,'Rif Sen',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (107,15,'Rif Res',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (108,15,'Rif Indet',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (109,15,'Invalid',5,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (110,15,'Error',6,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (111,15,'No Result',7,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (112,15,'Tidak Dilakukan',8,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (113,16,'PCR',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (114,16,'Real time PCR',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (115,16,'Tes Cepat Molekuler',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (116,16,'Hibridisasi',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (117,16,'Sekuensing',5,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (118,16,'Metode lainnya',6,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (119,17,'PCR',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (120,17,'Real time PCR',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (121,17,'Tes Cepat Molekuler',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (122,17,'Hibridisasi',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (123,17,'Sekuensing',5,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (124,17,'Metode lainnya',6,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (125,18,'PCR',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (126,18,'Real time PCR',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (127,18,'Tes Cepat Molekuler',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (128,18,'Hibridisasi',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (129,18,'Sekuensing',5,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (130,18,'Metode lainnya',6,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (131,19,'Identifikasi cacing, larva/proglottid',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (132,19,'Identifikasi arthropoda (tuma, tungau, pinjal, kutu, arachnida, crustacea)',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (133,19,'Identifikasi nyamuk, larva nyamuk',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (134,19,'Identifikasi lalat dan larva lalat',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (135,20,'Pemeriksaan langsung KOH',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (136,20,'Pemeriksaan langsung LPCB/tinta India',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (137,20,'Pemeriksaan jamur dengan pulasan khusus',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (138,20,'Kultur dan identifikasi jamur dari spesimen kulit, rambut, kuku, mukosa, cairan tubuh (LCS, darah, urin, sputum, BAL, cairan pleura, cairan mata, cairan telinga)',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (139,20,'Identifikasi jamur dari biakan',5,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (140,20,'Uji kepekaan jamur ragi (manual/semiotomatis)',6,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (141,20,'Uji kepekaan jamur kapang (manual)',7,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (142,22,'Pemeriksaan Pap''s Smear',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (143,22,'Pemeriksaan sitologi apus non ginekologi',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (144,22,'Pemeriksaan sitologi cairan',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (145,23,'Pemeriksaan jaringan kecil',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (146,23,'Pemeriksaan jaringan sedang',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (147,23,'Pemeriksaan jaringan besar',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (148,24,'Pemeriksaan imunohistokimia Payudara',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (149,24,'Pemeriksaan imunohistokimia Limfoma',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (150,24,'Pemeriksaan imunohistokimia lanjutan (limfoma lanjut, kasus sulit, GIST, PD-L1, ALK, dll)',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (151,24,'Pemeriksaan imunositokimia',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (152,24,'Pemeriksaan imunofluoresensi (deteksi auto antibodi, deteksi komplek imun pada jaringan kulit dan ginjal, dll)',5,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (153,25,'Deteksi mutasi EGFR',1,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (154,25,'Deteksi mutasi all-RAS',2,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (155,25,'Deteksi mutasi BRAF',3,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (156,25,'Deteksi HPV Genotyping',4,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (157,25,'ISH',5,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (158,25,'CISH',6,1);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (159,25,'FISH',7,1);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (160,'Radiodiagnostik',1,true,2);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (161,'Radioterapi',2,true,2);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (162,'Kedokteran Nuklir',3,true,2);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (163,'Imaging/Pencitraan',4,true,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (164,160,'Foto tanpa bahan kontras',1,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (165,160,'Foto dengan bahan kontras',2,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (166,160,'Foto dengan rol film',3,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (167,160,'Flouroskopi',4,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (168,160,'Foto Gigi',5,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (169,160,'C.T. Scan',6,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (170,160,'Lymphografi',7,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (171,160,'Angiograpi',8,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (172,160,'Lain-Lain',9,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (173,161,'Radioterapi dengan Linac',1,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (174,161,'Radioterapi dengan Cobalt',2,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (175,161,'Radioterapi dengan Brakhiterapi',3,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (176,161,'Lain-Lain',4,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (177,162,'Diagnostik',1,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (178,162,'Therapi',2,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (179,162,'Lain-Lain',3,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (180,163,'USG',1,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (181,163,'MRI',2,2);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (182,163,'Lain-lain',3,2);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (183,'Medis',1,true,3);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (184,'Fisioterapi',2,true,3);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (185,'Okupasiterapi',3,true,3);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (186,'Terapi Wicara',4,true,3);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (187,'Psikologi',5,true,3);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (188,'Sosial Medik',6,true,3);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (189,'Ortotik Prostetik',7,true,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (190,183,'Gait Analyzer',1,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (191,183,'E M G',2,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (192,183,'Uro Dinamic',3,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (193,183,'Side Back',4,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (194,183,'E N Tree',5,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (195,183,'Spyrometer',6,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (196,183,'Static Bicycle',7,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (197,183,'Tread Mill',8,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (198,183,'Body Platysmograf',9,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (199,183,'Lain-lain',10,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (200,184,'Latihan Fisik',1,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (201,184,'Aktinoterapi',2,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (202,184,'Elektroterapi',3,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (203,184,'Hidroterapi',4,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (204,184,'Traksi Lumbal dan Cervical',5,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (205,184,'Fisioterapi Anak',6,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (206,184,'Lain-lain',7,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (207,185,'Snoosien Room',1,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (208,185,'Sensori Integrasi',2,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (209,185,'Latihan aktivitas kehidupan sehari-hari',3,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (210,185,'Proper Body Mekanik',4,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (211,185,'Pembuatan Alat Lontar dan Adaptasi Alat',5,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (212,185,'Analisa Persiapan Kerja',6,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (213,185,'Latihan Relaksasi',7,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (214,185,'Analisa dan Intervensi, Persepsi, Kognitif, Psikomotorik',8,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (215,185,'Okupasiterapi Anak',9,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (216,185,'Lain-lain',10,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (217,186,'Fungsi Bicara',1,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (218,186,'Fungsi Bahasa / Laku',2,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (219,186,'Fungsi Menelan',3,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (220,186,'Terapi Wicara Anak',4,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (221,186,'Lain-lain',5,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (222,187,'Psikologi Anak',1,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (223,187,'Psikologi Dewasa',2,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (224,187,'Lain-lain',3,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (225,188,'Evaluasi Lingkungan Rumah',1,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (226,188,'Evaluasi Ekonomi',2,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (227,188,'Evaluasi Pekerjaan',3,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (228,188,'Lain-lain',4,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (229,189,'Pembuatan Alat Bantu',1,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (230,189,'Pembuatan Alat Anggota Tiruan',2,3);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (231,189,'Lain-Lain',3,3);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (232,'Tumpatan Gigi Tetap',1,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (233,'Tumpatan Gigi Sulung',2,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (234,'Pengobatan Pulpa',3,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (235,'Pencabutan Gigi Tetap',4,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (236,'Pencabutan Gigi Sulung',5,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (237,'Pengobatan Periodontal',6,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (238,'Pengobatan Abses',7,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (239,'Pembersihan Karang Gigi',8,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (240,'Prothese Lengkap',9,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (241,'Prothese Sebagian',10,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (242,'Prothese Cekat',11,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (243,'Orthodonti',12,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (244,'Jacket/Bridge',13,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (245,'Bedah Mulut',14,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (246,'Implan Gigi',15,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (247,'Penyakit Mulut',16,4);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (248,'Elektro Kardiographi (EKG)',1,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (249,'Elektro Myographi (EMG)',2,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (250,'Echo Cardiographi (ECG)',3,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (251,'Endoskopi (semua bentuk)',4,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (252,'Hemodialisa',5,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (253,'Densometri Tulang',6,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (254,'Pungsi',7,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (255,'Spirometri',8,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (256,'Tes Kulit/Alergi/Histamin',9,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (257,'Topometri',10,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (258,'Akupunktur Medik',11,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (259,'Akupunktur Tradisional',12,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (260,'Akupressur',13,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (261,'Herbal/Jamu',14,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (262,'Pijat Baduta',15,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (263,'Kunjungan Rumah (Homecare)',16,true,5);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (264,263,'Kunjungan Rumah (Homecare) Non Lansia',1,5);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (265,263,'Rehabilitasi Medis Lansia',2,5);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (266,263,'Pemeriksaan Medis Umum dan Spesialis Bagi Lansia',3,5);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (267,263,'Asuhan dan/atau Tindakan Keperawatan Bagi Lansia',4,5);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (268,263,'Kunjungan Rumah (Homecare) Lansia Lainnya',5,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (269,'Tidak lanjut lesi pra Kanker Leher Rahim',17,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (270,'Lain-Lain',18,5);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (271,'Pemeriksaan Psikiatri',1,6);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (272,'Penatalaksanaan Medikamentosa',2,6);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (273,'Psikoterapi',3,6);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (274,'Konseling',4,6);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (275,'Elektro Medik',5,6);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (276,'Terapi Perilaku',6,6);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (277,'Rehabilitasi Medik Psikiatrik',7,6);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (278,'Assessment',8,6);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (279,'Bedah',1,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (280,'Obstetri dan Ginekologi',2,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (281,'Bedah Saraf (Non Stroke)',3,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (282,'THT',4,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (283,'Mata',5,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (284,'Kulit dan Kelamin',6,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (285,'Gigi dan Mulut',7,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (286,'Bedah Anak',8,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (287,'Kardiovaskular',9,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (288,'Bedah Orthopedi',10,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (289,'Thoraks',11,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (290,'Digestif',12,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (291,'Urologi',13,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (292,'Bedah Saraf (Stroke)',14,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (293,'Kanker',15,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (294,'Lain-lain',16,7);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (295,'Penyakit Dalam',1,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (296,'Bedah',2,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (297,'Kesehatan Anak (Neonatal)',3,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (298,'Kesehatan Anak (Lainnya)',4,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (299,'Obstetri & Ginekologi (Ibu Hamil)',5,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (300,'Obstetri & Ginekologi (Lainnya)',6,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (301,'Keluarga Berencana',7,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (302,'Jiwa',8,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (303,'Napza',9,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (304,'Psikologi',10,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (305,'THT',11,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (306,'Mata',12,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (307,'Kulit dan Kelamin',13,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (308,'Gigi & Mulut',14,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (309,'Geriatri',15,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (310,'Kardiologi',16,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (311,'Radiologi',17,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (312,'Bedah Orthopedi',18,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (313,'Paru - Paru',19,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (314,'Kanker',20,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (315,'Uronefrologi',21,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (316,'Kusta',22,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (317,'Umum',23,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (318,'Rawat Darurat',24,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (319,'Rehabilitasi Medik',25,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (320,'Akupungtur Medik',26,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (321,'Konsultasi Gizi',27,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (322,'Day Care',28,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (323,'Medical Check Up',29,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (324,'Bedah Saraf (Stroke)',30,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (325,'Bedah Saraf (Lainnya)',31,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (326,'Saraf (Stroke)',32,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (327,'Saraf (Lainnya)',33,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (328,'Lain - Lain',34,8);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (329,'Pemberian Buku KIA pada Ibu Hamil',1,9);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (330,'Pelayanan Antenatal',2,9);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (331,'Persalinan',3,true,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (332,331,'Persalinan pervaginam tanpa penyulit (normal)',1,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (333,331,'Persalinan pervaginam spontan dengan penyulit',2,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (334,331,'Persalinan pervaginam dengan bantuan',3,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (335,331,'Persalinan Sectio caesaria',4,9);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (336,'Komplikasi obstetri pada ibu hamil, bersalin, dan nifas',4,true,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (337,336,'Perdarahan sebelum persalinan',1,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (338,336,'Perdarahan setelah persalinan',2,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (339,336,'Pre eklamsia',3,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (340,336,'Eklamsia',4,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (341,336,'Infeksi',5,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (342,336,'Abortus',6,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (343,336,'Komplikasi lainnya',7,9);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (344,'Aborsi',5,true,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (345,344,'Aborsi atas indikasi kedaruratan medis',1,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (346,344,'Aborsi atas indikasi kehamilan akibat perkosaan',2,9);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (347,'Skrining Status Imunisasi Tetanus',6,9);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (348,'Komplikasi non obstetri pada ibu hamil, bersalin, dan nifas',7,true,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (349,348,'HIV',1,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (350,348,'Hepatitis B',2,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (351,348,'Sifilis',3,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (352,348,'Tuberkulosis',4,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (353,348,'Penyakit jantung',5,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (354,348,'Anemia',6,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (355,348,'Diabetes Melitus',7,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (356,348,'Terkonfirmasi COVID-19',8,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (357,348,'Komplikasi lainnya',9,9);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (358,'Ibu Hamil berisiko mempunyai bayi prematur',8,true,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (359,358,'Diberikan antenatal kortikosteroid',1,9);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (360,358,'Tidak diberikan antenatal kortikosteroid',2,9);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (361,'Pelayanan Nifas',9,9);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (362,'Ibu Nifas mendapat vitamin A',10,9);
	
-- Auto-generated SQL script #202502261435
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (363,'Penyakit Dalam',1,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (364,'Bedah',2,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (365,'Kesehatan Anak',3,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (366,'Kesehatan Remaja',4,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (367,'Obstetri',5,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (368,'Ginekologi',6,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (369,'Keluarga Berencana',7,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (370,'Saraf (Non Stroke)',8,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (371,'Jiwa',9,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (372,'THT',10,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (373,'Mata',11,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (374,'Kulit dan Kelamin',12,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (375,'Gigi dan Mulut',13,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (376,'Radiologi',14,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (377,'Paru',15,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (378,'Kardiologi',16,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (379,'Kanker',17,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (380,'Uronefrologi',18,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (381,'Saraf (Stroke)',19,10);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (382,'Spesialisasi Lain',20,10);

-- Auto-generated SQL script #202502270044
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (383,'Umum',1,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (384,'Penyakit Dalam',2,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (385,'Kesehatan Anak',3,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (386,'Kesehatan Remaja',4,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (387,'Obstetri',5,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (388,'Ginekologi',6,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (389,'Bedah',7,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (390,'Bedah Orthopedi',8,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (391,'Bedah Saraf',9,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (392,'Luka Bakar',10,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (393,'Saraf',11,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (394,'Jiwa',12,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (395,'Psikologi',13,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (396,'Penatalaksana Penyalahgunaan NAPZA',14,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (397,'THT',15,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (398,'Mata',16,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (399,'Kulit dan Kelamin',17,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (400,'Kardiologi',18,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (401,'Paru',19,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (402,'Kanker',20,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (403,'Uronefrologi',21,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (404,'Geriatri',22,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (405,'Kusta',23,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (406,'Radioterapi',24,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (407,'Kedokteran Nuklir',25,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (408,'Rehabilitasi Medik',26,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (409,'ICU',27,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (410,'HCU',28,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (411,'ICCU/ICVCU',29,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (412,'RICU',30,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (413,'NICU',31,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (414,'PICU',32,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (415,'Isolasi',33,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (416,'Gigi dan Mulut',34,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (417,'Pelayanan Rawat Darurat',35,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (418,'Perinatologi',36,11);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (419,'VVIP',1,12);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (420,'VIP',2,12);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (421,'I',3,12);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (422,'II',4,12);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (423,'III',5,12);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (424,'Kelas Khusus',6,12);

-- Auto-generated SQL script #202502281058
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (425,'Khusus',1,13);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (426,'Besar',2,13);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (427,'Sedang',3,13);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (428,'Kecil',4,13);

-- Auto-generated SQL script #202503141524
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (429,'Bayi baru lahir yang dilakukan Skrining Hipertiroid Kongenital',7,14);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (430,'Balita menggunakan Buku KIA',10,14);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (431,'Balita dilakukan skrining pertumbuhan dan perkembangan',11,true,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (432,431,'Skrining Pertumbuhan sesuai umur',1,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (433,431,'Skrining perkembangan sesuai umur',2,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (434,431,'Skrining keterlambatan bicara dan bahasa',3,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (435,431,'Assessment kelainan motoric',4,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (436,431,'Skrining Kelainan Perilaku',5,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (437,431,'Skrining Gangguan Pendengaran',6,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (438,431,'Skrining Gangguan Penglihatan',7,14);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (439,'Bayi mendapatkan imunisasi, Vitamin, dan Pengobatan Profilaksis',12,true,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (440,439,'Hb 0',1,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (441,439,'BCG',2,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (442,439,'Polio 1,2,3',3,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (443,439,'DPT-HB-HiB 1,2,3,4',4,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (444,439,'IPV',5,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (445,439,'Campak-Rubella',6,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (446,439,'Vitamin A 100.000 SI (1 kali dalam setahun)',7,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (447,439,'Pemberian Komunikasi, Informasi dan Edukasi (KIE)',8,14);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (448,'Bayi yang lahir dari Ibu HIV +',13,true,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (449,448,'Pemeriksaan Early Infant Diagnosis (EID)',1,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (450,448,'Pengobatan ARV bagi balita HIV+',2,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (451,448,'Pengobatan profilaksis kotrimoksazol',3,14);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (452,'Bayi yang lahir dari Ibu Sifilis +',14,true,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (453,452,'Pemeriksaan Titer RPR',1,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (454,452,'Pengobatan dosis tunggal Benzatin Penicilin G',2,14);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (455,'Bayi yang lahir dari Ibu Hepatitis +',15,true,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (456,455,'Pemeriksaan serologis HBs Ag',1,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (457,455,'Pemberian Hb 0',2,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (458,455,'Pemberian Hb Ig',3,14);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,is_header,rtmid)
	VALUES (459,'Anak Balita (12 – 59 bulan) mendapatkan Imunisasi, Vitamin, dan Pengobatan profilaksis',16,true,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (460,459,'Campak-Rubela',1,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (461,459,'Vitamin A 200.000 SI (2 kali dalam setahun)',2,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (462,459,'Anak balita mendapat obat pencegahan kecacingan 1 kali setahun',3,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (463,459,'Balita (0-59 bulan) terduga TBC/kontak erat mendapat TPT (Terapi Pencegahan TBC) ',4,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (464,459,'Balita (0-59 bulan) TBC mendapatkan OAT',5,14);
INSERT INTO public.rl_data_mapping (rdmid,parent_id,data_name,data_order,rtmid)
	VALUES (465,459,'Pemberian Komunikasi, Informasi dan Edukasi (KIE)',6,14);

-- Auto-generated SQL script #202509121032
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (466,'Formularium Nasional',1,15);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (467,'Non Formularium Nasional',2,15);

-- Auto-generated SQL script #202510130957
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (468,'Tubektomi/MOW/Sterilisasi wanita',1,16);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (469,'Vasektomi/MOP/Sterilisasi pria',2,16);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (470,'Implan',3,16);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (471,'Alat Kontrasepsi Dalam Rahim (AKDR) / Intra Uterine Device (IUD)',4,16);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (472,'Suntik',5,16);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (473,'Pil',6,16);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (474,'Kondom',7,16);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (475,'MAL (Metode Amenore Laktasi)',8,16);

-- Auto-generated SQL script #202510130958
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (476,'Bersalin',1,17);
INSERT INTO public.rl_data_mapping (rdmid,data_name,data_order,rtmid)
	VALUES (477,'Keguguran',2,17);
