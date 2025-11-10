-- B: APOTEKER -> PERSON
ALTER TABLE public.person ADD COLUMN is_apoteker bool DEFAULT false;
COMMENT ON COLUMN public.person.is_apoteker IS 'Kebutuhan Satusehat USECASE 3';

INSERT INTO "public"."configs" ("cid", "data", "confname", "keterangan", "is_editable", "cgid", "is_show") VALUES (113, 'PID Apoteker', 'pid_apoteker', 'PID Apoteker (Untuk kebutuhan satusehat usecase 3)', 't', 6, 't');
-- E: APOTEKER -> PERSON

CREATE TABLE "public"."transaksi_tanggapan_kuisioner" (
  "kode_trans_farmasi" int4 NOT NULL,
  "pid_pasien" int4,
  "regpid_pasien" int4,
  "nama_pasien" varchar(255),
	"pid_dokter" int4,
	"nama_dokter" varchar(255),
  "dept_id" int4,
	"nama_dept" varchar(255),
  "no_resep" varchar(255),
  "tgl_resep" timestamp,
  "data" text,
  "create_time" timestamp,
  "create_id" int4,
	"modify_time" timestamp,
  "modify_id" int4,
  PRIMARY KEY ("kode_trans_farmasi")
);