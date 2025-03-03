-- FT-155262-Peruri_UI_Halaman_Master_Data_Dokter.sql
ALTER TABLE "public"."person" 
  ADD COLUMN "esign_name" varchar(255),
  ADD COLUMN "esign_other" text;
  ADD COLUMN "esign_certified" bool;

COMMENT ON COLUMN "public"."person"."esign_certified" IS 'Kebutuhan untuk e-Sign';

COMMENT ON COLUMN "public"."person"."esign_name" IS 'Kebutuhan untuk e-Sign';

COMMENT ON COLUMN "public"."person"."esign_other" IS 'Kebutuhan untuk e-Sign';

-- FT-155280-Peruri_Modul_e-Sign/1.menu.sql
BEGIN;

INSERT INTO appmenu (apmid,title,description,url,imgurl,urutan,is_show)
VALUES(61, 'e-Sign', 'Module e-Sign', '?mod=e_sign','icons8-edit.png', 17, 't' );

INSERT INTO appmodule 
VALUES(61, 'e-Sign');

INSERT INTO appmenu_ref 
VALUES(61, 61);

INSERT INTO appsubmodule 
VALUES (nextval('appsubmodule_asmid_seq'), 61, 'e_sign', null, 'e-Sign', null, false, null);

INSERT INTO appmenu_paket 
VALUES (61, 'e-Sign', true, true);

END;

-- FT-155266-Peruri_Proses_E-Sign_Di_Setiap_Halaman_Dokumen.sql
-- buat group baru untuk config
INSERT INTO configs_group (cgid, cg_name, cg_urutan) VALUES(27, 'E-Sign', 27);

-- esign_configs
INSERT INTO configs_rs (confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config) VALUES('esign_configs', '{"esign_reason":"on behalf of Sentra Medika Hospital Group.","esign_upload_url":"","esign_channel_id":"RS-SENTRA-MEDIKA","esign_secret":"2b8bfda6-ce9d-4f7a-b9e7-f7b3ddf40a08","esign_api_url":"https://apgdev.peruri.co.id:19044/gateway","esign_teratools_base_url":"http://192.168.0.11:5055","esign_uploader_email": "emailtest@yopmail.com"}', 'Esign - Configs', 'json', true, 27, true, NULL);

-- field baru di askep_data_list
ALTER TABLE public.askep_data_list ADD data_signer jsonb NULL;
COMMENT ON COLUMN public.askep_data_list.data_signer IS 'Penyimpanan data user penandatangan dokumen saat save final (kebutuhan TTE).';

-- field baru di askep_data_list_backup (JANGAN LUPA DI REORDER
ALTER TABLE public.askep_data_list_backup ADD data_signer jsonb NULL;
COMMENT ON COLUMN public.askep_data_list_backup.data_signer IS 'Penyimpanan data user penandatangan dokumen saat save final (kebutuhan TTE).';

-- B: esign_document
CREATE TABLE public.esign_document (
	edid serial4 NOT NULL,
	reff_id int4 NULL, -- id referensi sesuai src¶form_builder: adlid
	regpid int4 NULL,
	title varchar NULL,
	filename varchar NULL, -- pdf file name¶default UUID generated
	pdf_location_original varchar NULL, -- lokasi PDF¶default di 'esign/unsigned/' + filename
	pdf_location_provider varchar NULL, -- lokasi PDF di server provider¶default di server tilaka
	pdf_location_final varchar NULL, -- lokasi PDF setelah statusnya selesai¶default esign/signed/
	"source" varchar NULL, -- source asal esign_document¶ex: form_builder, upload, merge, dll
	status int4 NULL, -- 1. belum diajukan¶2. sudah diajukan¶3. sudah di tanda tangan
	"data" jsonb NULL,
	create_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	latest_upload_time timestamp DEFAULT now() NULL,
	latest_download_time timestamp NULL,
	CONSTRAINT esign_document_pk PRIMARY KEY (edid),
	CONSTRAINT esign_document_regpatient_fk FOREIGN KEY (regpid) REFERENCES public.regpatient(regpid)
);
CREATE INDEX esign_document_reff_id_idx ON public.esign_document (reff_id);
CREATE INDEX esign_document_regpid_idx ON public.esign_document (regpid);

COMMENT ON COLUMN public.esign_document.reff_id IS 'id referensi sesuai src
form_builder: adlid';
COMMENT ON COLUMN public.esign_document.filename IS 'pdf file name
default UUID generated';
COMMENT ON COLUMN public.esign_document.pdf_location_original IS 'lokasi PDF
default di ''esign/unsigned/'' + filename';
COMMENT ON COLUMN public.esign_document.pdf_location_provider IS 'lokasi PDF di server provider
default di server tilaka';
COMMENT ON COLUMN public.esign_document.pdf_location_final IS 'lokasi PDF setelah statusnya selesai
default esign/signed/';
COMMENT ON COLUMN public.esign_document."source" IS 'source asal esign_document
ex: form_builder, upload, merge, dll';
COMMENT ON COLUMN public.esign_document.status IS '1. belum diajukan
2. sudah diajukan
3. sudah di tanda tangan';
-- E: esign_document

-- B: esign_document_signer
CREATE TABLE public.esign_document_signer (
	edsid serial4 NOT NULL,
	edid int4 NULL,
	pid int4 NULL,
	esign_name varchar NULL,
	signature_text varchar NULL,
	signature_data jsonb NULL, -- kumpulan data kebutuhan signature
	coordinate jsonb NULL, -- kumpulan data untuk kebutuhan kordinat¶ex: kordinat X, kordinat Y, parameter request kordinat
	order_id varchar NULL, -- order id dari provider
	signer_status int4 NULL, -- 0: waiting¶1: signed
	erid int4 NULL,
	"data" jsonb NULL,
	signed_time timestamp NULL,
	CONSTRAINT esign_document_signer_pk PRIMARY KEY (edsid),
	CONSTRAINT esign_document_signer_esign_document_fk FOREIGN KEY (edid) REFERENCES public.esign_document(edid) ON DELETE CASCADE ON UPDATE CASCADE,
	CONSTRAINT esign_document_signer_esign_request_fk FOREIGN KEY (erid) REFERENCES public.esign_request(erid) ON DELETE CASCADE ON UPDATE CASCADE,
	CONSTRAINT esign_document_signer_person_fk FOREIGN KEY (pid) REFERENCES public.person(pid)
);
CREATE INDEX esign_document_signer_edid_idx ON public.esign_document_signer USING btree (edid);
CREATE INDEX esign_document_signer_erid_idx ON public.esign_document_signer USING btree (erid);
CREATE INDEX esign_document_signer_pid_idx ON public.esign_document_signer USING btree (pid);

COMMENT ON COLUMN public.esign_document_signer.signature_data IS 'kumpulan data kebutuhan signature';
COMMENT ON COLUMN public.esign_document_signer.coordinate IS 'kumpulan data untuk kebutuhan kordinat
ex: kordinat X, kordinat Y, parameter request kordinat';
COMMENT ON COLUMN public.esign_document_signer.order_id IS 'order id dari provider';
COMMENT ON COLUMN public.esign_document_signer.signer_status IS '0: waiting
1: signed';
-- E: esign_document_signer

-- B: esign_request
CREATE TABLE public.esign_request (
	erid serial4 NOT NULL,
	pid int4 NULL,
	request_no varchar NULL,
	request_date timestamp NULL,
	otp_id varchar NULL, -- OTP ID kebutuhan peruri untuk signing bulk dengan 1 OTP (bulk_id)
	otp_token varchar NULL, -- OTP token kebutuhan peruri untuk signing bulk dengan 1 OTP (bulk_id)
	signer_status int4 NULL, -- 0: waiting¶1: partial¶2: finished
	"data" jsonb NULL,
	CONSTRAINT esign_request_pk PRIMARY KEY (erid),
	CONSTRAINT esign_request_person_fk FOREIGN KEY (pid) REFERENCES public.person(pid)
);
CREATE INDEX esign_request_pid_idx ON public.esign_request USING btree (pid);

COMMENT ON COLUMN public.esign_request.otp_id IS 'OTP ID kebutuhan peruri untuk signing bulk dengan 1 OTP (bulk_id)';
COMMENT ON COLUMN public.esign_request.otp_token IS 'OTP token kebutuhan peruri untuk signing bulk dengan 1 OTP (bulk_id)';
COMMENT ON COLUMN public.esign_request.signer_status IS '0: waiting
1: partial
2: finished';
-- E: esign_request

-- FT-156117-Peruri_-_Tambahkan_fungsi_setting_E-sign_di_casemix.sql
CREATE TABLE public.casemix_mergepdf_esign (
	cmeid serial4 NOT NULL,
	regpid int4 NULL,
	pdf_location varchar NULL,
	pdf_filename varchar NULL,
	data_signer jsonb NULL,
	create_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	CONSTRAINT casemix_mergepdf_data_pk PRIMARY KEY (cmeid)
);

-- FT-162764-Privy_eSign.sql
ALTER TABLE public.person ADD esign_is_registered bool NULL;
COMMENT ON COLUMN public.person.esign_is_registered IS 'Kebutuhan untuk e-Sign';
ALTER TABLE public.person ADD esign_uuid text NULL;
COMMENT ON COLUMN public.person.esign_uuid IS 'Kebutuhan untuk e-Sign';

CREATE TABLE esign_relations (
    ereid SERIAL PRIMARY KEY,           -- ID unik untuk setiap relasi
    pid INT NOT NULL,                   -- Foreign key yang merujuk ke tabel person
    nik VARCHAR(64),
    name_real VARCHAR(128),
    email VARCHAR(225),
    mobile_nr VARCHAR(32),
    esign_name VARCHAR(255),
    esign_certified BOOLEAN DEFAULT FALSE,
    esign_is_registered BOOLEAN DEFAULT FALSE,
    esign_uuid TEXT,
    create_id INT,
    create_time TIMESTAMP,
    modify_id INT,
    modify_time TIMESTAMP,
    
    CONSTRAINT fk_person
        FOREIGN KEY(pid)
        REFERENCES person(pid),         -- Relasi ke tabel person
        
    CONSTRAINT pid_nik_unique
        UNIQUE (pid, nik)              -- Mencegah duplikat pid dan nik
);

-- FT-162812-Privy_Pembuatan_Driver.sql
-- esign_is_use_basedir
INSERT INTO configs_rs (confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config) VALUES('esign_is_use_basedir', 't', 'Gunakan BaseDir pada Penggunaan TeraTools?', 'boolean (t/f)', true, 27, true, NULL);

-- public.esign_otp_daily_backup definition
CREATE TABLE public.esign_otp_daily_backup (
	eodbid serial4 NOT NULL,
	eodid int4 NULL,
	otp varchar NULL,
	otp_date timestamp NULL,
	pid int4 NULL,
	create_id int4 NULL,
	create_time timestamp NULL,
	modify_id int4 NULL,
	modify_time timestamp NULL,
	backup_time timestamp DEFAULT now() NOT NULL,
	CONSTRAINT esign_otp_daily_backup_pk PRIMARY KEY (eodbid)
);

-- public.esign_otp_daily definition
CREATE TABLE public.esign_otp_daily (
	eodid serial4 NOT NULL,
	otp varchar NOT NULL,
	otp_date timestamp DEFAULT now() NOT NULL,
	pid int4 NOT NULL,
	create_id int4 NOT NULL,
	create_time timestamp DEFAULT now() NOT NULL,
	modify_id int4 NULL,
	modify_time timestamp NULL,
	CONSTRAINT esign_otp_daily_pk PRIMARY KEY (eodid)
);

-- Table Triggers Function
CREATE OR REPLACE FUNCTION public.ftbd_esign_otp_daily()
	RETURNS trigger
	LANGUAGE plpgsql
AS $function$
BEGIN
	INSERT INTO esign_otp_daily_backup SELECT nextval('esign_otp_daily_backup_eodbid_seq'), * FROM esign_otp_daily WHERE eodid = NEW.eodid;

  RETURN NEW;
END;
$function$
;

-- Table Triggers
CREATE TRIGGER tbd_esign_otp_daily BEFORE
UPDATE
    ON
    public.esign_otp_daily FOR EACH ROW EXECUTE PROCEDURE ftbd_esign_otp_daily();

