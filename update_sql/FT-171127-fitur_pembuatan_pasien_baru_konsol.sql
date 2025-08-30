ALTER TABLE public.person ADD primary_pid integer NULL;
COMMENT ON COLUMN public.person.primary_pid IS 'NOMOR RM PUSAT KONSOLIDASI';

INSERT INTO public.configs_group (cgid, cg_name, cg_urutan) VALUES(28, 'KONSOLIDASI', 28);

INSERT INTO public.configs_rs (confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config) VALUES('url_api_konsol', 'http://192.168.0.11:74/v6_konsol', 'Base URL API Konsolidasi', 'text', true, 28, true, NULL);
INSERT INTO public.configs_rs (confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config) VALUES('user_konsol', 'test', 'Username API Konsolidasi', 'text', true, 28, true, NULL);
INSERT INTO public.configs_rs (confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config) VALUES('pass_konsol', 'test123', 'Password API Konsolidasi', 'text', true, 28, true, NULL);

CREATE TABLE public.api_konsol_log (
	id serial4 NOT NULL,
	endpoint varchar NOT NULL,
	"data" jsonb NOT NULL,
	status bpchar(1) NOT NULL,
	last_executed timestamp NULL,
	created_by int4 NOT NULL,
	created_at timestamp NOT NULL,
	log_response text NULL,
	CONSTRAINT api_log_pk_1 PRIMARY KEY (id)
);
CREATE INDEX idx_api_log_created_at_1 ON public.api_konsol_log (created_at DESC);


INSERT INTO public.configs_rs (confname, "data", description, data_type, is_editable, cgid, is_show) VALUES('start_rm_konsol', '1000000000', 'Nomor Pertama Rekam Medis Untuk RM Pusat (Kebutuhan Konsol)', 'integer', false, 1, true);

CREATE EXTENSION IF NOT EXISTS pgcrypto;

CREATE OR REPLACE FUNCTION public.pgdecrypt(character varying)
 RETURNS character varying
 LANGUAGE plpgsql
AS $function$BEGIN

	RETURN $1;

END;$function$
;

CREATE OR REPLACE FUNCTION public.pgdecrypt(character varying, character varying)
 RETURNS character varying
 LANGUAGE sql
 IMMUTABLE
AS $function$select encode(decrypt(decode($1,'base64')::bytea,$2::bytea,'aes'::text),'escape');$function$
;

CREATE OR REPLACE FUNCTION public.safepgdecrypt(character varying)
 RETURNS character varying
 LANGUAGE plpgsql
 IMMUTABLE
AS $function$
	declare ret varchar;
	begin
		select into ret case when (coalesce(current_setting('myapp.enc_key','t'),'')='') then $1 else encode(decrypt(decode((case when trim($1)='' then null else $1 end),'base64')::bytea,(select current_setting('myapp.enc_key','t'))::bytea,'aes'::text),'escape') end;
		return ret;
		EXCEPTION
			WHEN data_exception then
				return $1;
	END;
$function$
;


CREATE OR REPLACE FUNCTION public.format_rm_konsol(integer)
 RETURNS text
 LANGUAGE plpgsql
AS $function$
DECLARE
  --myprefix VARCHAR := '9000-';
  myprefix VARCHAR := '';
BEGIN
  return myprefix || ltrim(to_char($1,'00-00-00-00-00'));
END;
$function$
;


INSERT INTO public.configs_rs (confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config) VALUES('use_konsol', 't', 'Aktifkan integrasi dengan aplikasi Konsol (t/f)', 'boolean (t/f)', true, 28, true, NULL);
