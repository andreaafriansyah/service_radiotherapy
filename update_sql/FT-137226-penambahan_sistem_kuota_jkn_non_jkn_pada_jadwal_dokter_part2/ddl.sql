CREATE TABLE public.doctor_schedule_setup_kuota (
	dsskid serial4 NOT NULL,
	dsid int4 NULL,
	tanggal date NULL,
	kuota_jkn int4 NULL,
	kuota_non_jkn int4 NULL,
	create_id int4 NULL,
	create_time timestamp NULL,
	CONSTRAINT doctor_schedule_setup_kuota_pk PRIMARY KEY (dsskid)
);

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
		THEN kuota_jkn
		ELSE kuota_non_jkn
	END) AS sisa_kuota
	FROM doctor_schedule_setup_kuota
	WHERE tanggal = mytgl AND dsid = mydsid;

	IF total_kuota IS NULL THEN
		SELECT INTO total_kuota (CASE WHEN myis_bpjs 
			THEN COALESCE(a.kuota_jkn, 0)
			ELSE COALESCE(a.kuota_non_jkn, 0)
		END) AS sisa_kuota
		FROM doctor_schedule a
		WHERE a.dsid = mydsid
		GROUP BY a.dsid, a.kuota_jkn;
	END IF;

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

