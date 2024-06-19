INSERT INTO configs_rs (confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config) VALUES('is_use_kuota_jkn', 't', 'Proses Pendaftaran dan Perjanjian menggunakan konsep Kuota JKN dan Non JKN?', 'boolean (t/f)', true, 22, true, 'mjkn');

ALTER TABLE public.doctor_schedule ADD kuota_jkn int4 NULL;
COMMENT ON COLUMN public.doctor_schedule.kuota_jkn IS 'Kuota Pasien BPJS sesuai mapping kapasitaspasien di referensi Jadwal Dokter';

ALTER TABLE public.doctor_schedule ADD kuota_non_jkn int4 NULL;

-- public.doctor_schedule_backup definition

-- Drop table

-- DROP TABLE public.doctor_schedule_backup;

CREATE TABLE public.doctor_schedule_backup (
	dsbid serial4 NOT NULL,
	delete_by int4 NULL,
	delete_time timestamp DEFAULT now() NULL,
	delete_note varchar NULL,
	dsid int4 NULL,
	pid int4 NULL,
	did int4 NULL,
	weekday int2 NULL,
	start_hour int2 NULL,
	end_hour int2 NULL,
	status varchar(32) NULL,
	history text NULL,
	modify_id int4 NULL,
	modify_time timestamptz NULL,
	create_id int4 NULL,
	create_time timestamptz NULL,
	spare_time int4 NULL,
	start_minute int2 NULL,
	end_minute int2 NULL,
	maks_pasien_kunjungan int4 NULL,
	maks_pasien_perjanjian int4 NULL,
	is_delay bool NULL,
	delay_period int4 NULL,
	delay_date timestamp(0) NULL,
	daily_room varchar(64) NULL,
	daily_floor varchar(15) NULL,
	is_slot bool NULL,
	max_slot int4 NULL,
	tipe int4 NULL,
	is_vip bool NULL,
	kuota_jkn int4 NULL,
	kuota_non_jkn int4 NULL,
	CONSTRAINT doctor_schedule_backup_pkey PRIMARY KEY (dsbid)
);

-- DROP FUNCTION public.get_sisa_kuota_jadwal_dokter(int4, bool, date);

CREATE OR REPLACE FUNCTION public.get_sisa_kuota_jadwal_dokter(mydsid integer, myis_bpjs boolean, mytgl date)
 RETURNS character varying
 LANGUAGE plpgsql
 STABLE
AS $function$
DECLARE
	ifirm_bpjs int4;
	total_kuota int4;
	total_pasien int4;
	sisa_kuota int4;
BEGIN
	SELECT INTO ifirm_bpjs "data"::int4 FROM configs_rs WHERE confname = 'ifirm_bpjs';

	SELECT INTO total_kuota (CASE WHEN myis_bpjs
		THEN COALESCE(a.kuota_jkn, 0)
		ELSE COALESCE(a.kuota_non_jkn, 0)
	END) AS sisa_kuota
	FROM doctor_schedule a
	WHERE a.dsid = mydsid
	GROUP BY a.dsid, a.kuota_jkn;

	SELECT INTO total_pasien COUNT(x.id) AS total_pasien FROM (
		SELECT 1 AS src, ba.regpid AS id
		FROM regpatient ba
		WHERE ba.dsid = mydsid
			AND ba.reg_date::date = mytgl::date
			AND (CASE WHEN myis_bpjs
				THEN COALESCE(ba.ifirm_id, 0) = ifirm_bpjs
				ELSE COALESCE(ba.ifirm_id, 0) <> ifirm_bpjs
			END)
		UNION ALL
		SELECT 2 AS src, bb.peid AS id
		FROM perjanjian bb
		WHERE bb.dsid = mydsid
			AND bb.tgl_janji::date = mytgl::date
			AND (CASE WHEN myis_bpjs
				THEN COALESCE(bb.ifirm_id, 0) = ifirm_bpjs
				ELSE COALESCE(bb.ifirm_id, 0) <> ifirm_bpjs
			END)
		) x;

	sisa_kuota := total_kuota - total_pasien;

--	RAISE EXCEPTION 'ifirm_bpjs: %, total_kuota: %, total_pasien: %, sisa_kuota: %', ifirm_bpjs, total_kuota, total_pasien, sisa_kuota;

	RETURN sisa_kuota;
END;
$function$
;
