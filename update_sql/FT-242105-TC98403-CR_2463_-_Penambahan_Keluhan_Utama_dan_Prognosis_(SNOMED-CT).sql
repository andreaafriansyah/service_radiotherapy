-- FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
-- Master Keluhan Utama SNOMED CT untuk popup "Keluhan Utama SNOMED CT" di SOAP Pasien.
-- Isi tabel disalin dari update_sql/Update_prognosis_term.sql (mst_prognosis_term sudah ada di DB ini,
-- yang belum ada hanya mst_keluhan), dibuat idempotent agar aman dijalankan ulang.

CREATE TABLE IF NOT EXISTS public.mst_keluhan (
	mkid serial4 NOT NULL,
	code numeric(255) NULL,
	display varchar(255) NULL,
	code_system varchar(255) NULL,
	ket_keluhan varchar(255) NULL,
	CONSTRAINT mst_keluhan_pkey PRIMARY KEY (mkid)
);

GRANT ALL PRIVILEGES ON TABLE mst_keluhan TO terakorp;
GRANT ALL PRIVILEGES ON SEQUENCE mst_keluhan_mkid_seq TO terakorp;

-- index untuk pencarian autocomplete (LOWER LIKE)
CREATE INDEX IF NOT EXISTS mst_keluhan_ket_keluhan_idx ON public.mst_keluhan (LOWER(ket_keluhan));
CREATE INDEX IF NOT EXISTS mst_keluhan_display_idx     ON public.mst_keluhan (LOWER(display));

INSERT INTO public.mst_keluhan (code,display,code_system,ket_keluhan) VALUES
	 (116289008,'Abdominal bloating','http://snomed.info/sct','Kembung'),
	 (398212009,'Watery stool','http://snomed.info/sct','BAB cair'),
	 (248132003,'Craving for food or drink','http://snomed.info/sct','Ngidam'),
	 (398032003,'Loose stool','http://snomed.info/sct','BAB lembek'),
	 (422587007,'Nausea','http://snomed.info/sct','Mual'),
	 (16932000,'Nausea and vomiting','http://snomed.info/sct','Mual dan muntah'),
	 (386661006,'Fever','http://snomed.info/sct','Demam'),
	 (21522001,'Abdominal pain','http://snomed.info/sct','Nyeri perut'),
	 (34095006,'Dehydration','http://snomed.info/sct','Dehidrasi'),
	 (405729008,'Bloody stool','http://snomed.info/sct','BAB darah');
INSERT INTO public.mst_keluhan (code,display,code_system,ket_keluhan) VALUES
	 (271864008,'Mucus stool','http://snomed.info/sct','BAB lendir'),
	 (422400008,'Vomiting','http://snomed.info/sct','Muntah'),
	 (49727002,'Cough','http://snomed.info/sct','Batuk'),
	 (84229001,'Fatigue','http://snomed.info/sct','Kelelahan'),
	 (367391008,'Malaise','http://snomed.info/sct','Malaise'),
	 (43724002,'Chill','http://snomed.info/sct','Menggigil'),
	 (57676002,'Arthralgia','http://snomed.info/sct','Nyeri sendi'),
	 (62315008,'Diarrhea','http://snomed.info/sct','Diare'),
	 (18165001,'Jaundice','http://snomed.info/sct','Kuning'),
	 (25064002,'Headache','http://snomed.info/sct','Nyeri kepala');
INSERT INTO public.mst_keluhan (code,display,code_system,ket_keluhan) VALUES
	 (91175000,'Seizure','http://snomed.info/sct','Kejang'),
	 (40917007,'Clouded consciousness','http://snomed.info/sct','Kebingungan'),
	 (415690000,'Sweating','http://snomed.info/sct','Berkeringat'),
	 (68962001,'Muscle pain','http://snomed.info/sct','Nyeri otot'),
	 (79890006,'Loss of appetite','http://snomed.info/sct','Hilang nafsu makan'),
	 (64379006,'Decrease in appetite','http://snomed.info/sct','Penurunan nafsu makan'),
	 (271807003,'Skin rash','http://snomed.info/sct','Ruam kulit'),
	 (249366005,'Bleeding from nose','http://snomed.info/sct','Mimisan'),
	 (86276007,'Bleeding gums','http://snomed.info/sct','Gusi berdarah'),
	 (424131007,'Easy bruising','http://snomed.info/sct','Mudah memar');
INSERT INTO public.mst_keluhan (code,display,code_system,ket_keluhan) VALUES
	 (267102003,'Sore throat','http://snomed.info/sct','Nyeri tenggorokan'),
	 (50091001,'Petechiae','http://snomed.info/sct','Petekie'),
	 (34436003,'Hematuria','http://snomed.info/sct','BAK berdarah'),
	 (8765009,'Hematemesis','http://snomed.info/sct','Hematemesis'),
	 (30233002,'Swallowing painful','http://snomed.info/sct','Nyeri telan'),
	 (64531003,'Nasal discharge','http://snomed.info/sct','Pilek'),
	 (443371007,'Decreased level of consciousness','http://snomed.info/sct','Penurunan kesadaran'),
	 (274640006,'Fever with chills','http://snomed.info/sct','Demam menggigil '),
	 (267036007,'Dyspnea','http://snomed.info/sct','Sesak nafas '),
	 (271823003,'Tachypnea','http://snomed.info/sct','Takipnea ');
INSERT INTO public.mst_keluhan (code,display,code_system,ket_keluhan) VALUES
	 (11833005,'Dry cough','http://snomed.info/sct','Batuk kering'),
	 (28743005,'Productive cough','http://snomed.info/sct','Batuk berdahak'),
	 (29857009,'Chest pain','http://snomed.info/sct','Nyeri dada'),
	 (89362005,'Weight loss','http://snomed.info/sct','Penurunan berat badan'),
	 (271795006,'Malaise and fatigue','http://snomed.info/sct','Malaise dan kelelahan'),
	 (267096005,'Frontal headache','http://snomed.info/sct','Nyeri kepala bagian depan '),
	 (698193000,'Coating of mucous membrane of tongue','http://snomed.info/sct','Lidah kotor '),
	 (14760008,'Constipation ','http://snomed.info/sct','Konstipasi '),
	 (52613005,'Excessive sweating','http://snomed.info/sct','Keringat berlebihan '),
	 (301345002,'Difficulty sleeping','http://snomed.info/sct','Sulit tidur');
INSERT INTO public.mst_keluhan (code,display,code_system,ket_keluhan) VALUES
	 (418290006,'Itching','http://snomed.info/sct','Gatal'),
	 (39575007,'Urine looks dark','http://snomed.info/sct','Urin gelap'),
	 (703630003,'Red eye','http://snomed.info/sct','Mata merah'),
	 (289195008,'Slurred speech','http://snomed.info/sct','Cadel'),
	 (76067001,'Sneezing','http://snomed.info/sct','Bersin'),
	 (68235000,'Nasal congestion','http://snomed.info/sct','Hidung tersumbat'),
	 (193982009,'Epiphora','http://snomed.info/sct','Epifora'),
	 (304213008,'Low-grade fever','http://snomed.info/sct','Demam ringan'),
	 (44695005,'Paralysis','http://snomed.info/sct','Paralisis'),
	 (786837007,'Tingling','http://snomed.info/sct','Kesemutan');
INSERT INTO public.mst_keluhan (code,display,code_system,ket_keluhan) VALUES
	 (288509005,'Burning of skin','http://snomed.info/sct','Rasa terbakar'),
	 (193462001,'Insomnia','http://snomed.info/sct','Insomnia'),
	 (48694002,'Anxiety','http://snomed.info/sct','Cemas'),
	 (44548000,'Hyperactivity','http://snomed.info/sct','Hiperaktif'),
	 (24199005,'Feeling agitated','http://snomed.info/sct','Gelisah'),
	 (7011001,'Hallucinations','http://snomed.info/sct','Halusinasi'),
	 (399122003,'Swallowing Problem','http://snomed.info/sct','Sulit menelan'),
	 (399907009,'Animal bite wound','http://snomed.info/sct','Luka gigitan hewan'),
	 (3424008,'Tachycardia','http://snomed.info/sct','Takikardia'),
	 (271687003,'Swelling of scrotum','http://snomed.info/sct','Skrotum bengkak');
INSERT INTO public.mst_keluhan (code,display,code_system,ket_keluhan) VALUES
	 (267055007,'Black feces','http://snomed.info/sct','BAB hitam'),
	 (25064002,'Headache ','http://snomed.info/sct','Sakit kepala '),
	 (444237009,'Risk of exposure to Leptospira (situation)','http://snomed.info/sct','Risiko paparan Leptospirosis '),
	 (444397009,'Exposure to Leptospira (event)','http://snomed.info/sct','Paparan terhadap leptospirosis'),
	 (55300003,'Cramp','http://snomed.info/sct','Kram '),
	 (45007003,'Low blood pressure','http://snomed.info/sct','Tekanan darah rendah '),
	 (18425006,'Passage of rice water stools (finding) |','http://snomed.info/sct','Feses seperti cucian beras'),
	 (224960004,'Tired','http://snomed.info/sct','Lelah'),
	 (161882006,'Stiff neck','http://snomed.info/sct','Kaku leher '),
	 (214264003,'Lethargy','http://snomed.info/sct','Letargi ');
INSERT INTO public.mst_keluhan (code,display,code_system,ket_keluhan) VALUES
	 (95629002,'Excessive crying of newborn','http://snomed.info/sct','Tangis berlebihan pada bayi baru lahir '),
	 (288980000,'Difficulty sucking','http://snomed.info/sct','Kesulitan saat menyusu'),
	 (40739000,'Dysphagia','http://snomed.info/sct','Nyeri telan'),
	 (419045004,'Loss of consciousness','http://snomed.info/sct','Penurunan kesadaran '),
	 (44169009,'Anosmia','http://snomed.info/sct','Anosmia (kehilangan penciuman) '),
	 (36955009,'Augesia ','http://snomed.info/sct','Augesia (kehilangan pengecapan) '),
	 (840546002,'Exposure to severe acute respiratory syndrome coronavirus 2 (event)','http://snomed.info/sct','Paparan COVID-19 '),
	 (267023007,'Excessive eating - polyphagia','http://snomed.info/sct','Polifagia'),
	 (28442001,'Polyuria','http://snomed.info/sct','Poliuria'),
	 (17173007,'Excessive thirst','http://snomed.info/sct','Polidipsi');
INSERT INTO public.mst_keluhan (code,display,code_system,ket_keluhan) VALUES
	 (13791008,'Asthenia','http://snomed.info/sct','Lemah'),
	 (62507009,'Pins and needles','http://snomed.info/sct','Kesemutan'),
	 (111516008,'Blurring of visual image','http://snomed.info/sct','Mata kabur'),
	 (67882000,'Pruritus of vulva','http://snomed.info/sct','Pruritus vulvae'),
	 (789507005,'Delayed healing of wound','http://snomed.info/sct','Luka sulit sembuh'),
	 (66857006,'Hemoptysis','http://snomed.info/sct','Batuk darah'),
	 (42984000,'Night sweats','http://snomed.info/sct','Keringat malam'),
	 (248268002,'Tires quickly','http://snomed.info/sct','Mudah lelah'),
	 (20022000,'Hemiparesis','http://snomed.info/sct','Hemiparesis'),
	 (50582007,'Hemiplegia','http://snomed.info/sct','Hemiplegi');
INSERT INTO public.mst_keluhan (code,display,code_system,ket_keluhan) VALUES
	 (14686007,'Hemianesthesia','http://snomed.info/sct','Hemianesthesi'),
	 (87486003,'Aphasia','http://snomed.info/sct','Afasia'),
	 (20262006,'Ataxia','http://snomed.info/sct','Ataksia'),
	 (399153001,'Vertigo','http://snomed.info/sct','Vertigo'),
	 (24982008,'Diplopia','http://snomed.info/sct','Diplopia (Penglihatan ganda)'),
	 (77674003,'Hemianopia','http://snomed.info/sct','Hemianopsia'),
	 (267095009,'Speech problem','http://snomed.info/sct','Gangguan bicara'),
	 (78691002,'Staggering gait','http://snomed.info/sct','Jalan sempoyongan'),
	 (12184005,'Visual field defect','http://snomed.info/sct','Gangguan lapang pandang'),
	 (83547004,'Cold sweat','http://snomed.info/sct','Keringat dingin');
INSERT INTO public.mst_keluhan (code,display,code_system,ket_keluhan) VALUES
	 (1209208002,'Pale Face','http://snomed.info/sct','Wajah pucat'),
	 (79922009,'Epigastric pain','http://snomed.info/sct','Nyeri epigastrium'),
	 (473434003,'Pain in chin','http://snomed.info/sct','Nyeri dagu'),
	 (81680005,'Neck pain','http://snomed.info/sct','Nyeri leher'),
	 (53057004,'Hand pain','http://snomed.info/sct','Nyeri tangan'),
	 (161891005,'Backache','http://snomed.info/sct','Nyeri punggung'),
	 (80313002,'Palpitations','http://snomed.info/sct','Palpitasi'),
	 (404640003,'Dizziness','http://snomed.info/sct','Pusing'),
	 (271594007,'Syncope','http://snomed.info/sct','Pingsan'),
	 (386813002,'Abnormal breathing','http://snomed.info/sct','Gangguan napas');
INSERT INTO public.mst_keluhan (code,display,code_system,ket_keluhan) VALUES
	 (49650001,'Dysuria','http://snomed.info/sct','Nyeri saat BAK'),
	 (139394000,'Nocturia','http://snomed.info/sct','Nokturia'),
	 (162053006,'Suprapubic pain','http://snomed.info/sct','Nyeri suprapubik'),
	 (279039007,'Low back pain','http://snomed.info/sct','Nyeri pinggang'),
	 (102830001,'Renal angle tenderness','http://snomed.info/sct','Nyeri pada sudut kostovertebra'),
	 (249279003,'Must strain to pass urine','http://snomed.info/sct','Mengejan saat BAK'),
	 (162128006,'Poor stream of urine','http://snomed.info/sct','Pancaran urin mengecil'),
	 (14302001,'Amenorrhea','http://snomed.info/sct','Haid terhenti'),
	 (51885006,'Morning sickness','http://snomed.info/sct','Mual muntah pagi hari');


-- FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
