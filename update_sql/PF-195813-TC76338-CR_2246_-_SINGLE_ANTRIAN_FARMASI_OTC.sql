-- DROP FUNCTION public.get_next_single_antrian(int4, date, int4);

CREATE OR REPLACE FUNCTION public.get_next_single_antrian(myifirm_id integer, myreg_date date, mydept integer)
 RETURNS character varying
 LANGUAGE plpgsql
AS $function$
DECLARE
  mysingle_antrian_code varchar DEFAULT NULL;
  mysingle_antrian varchar DEFAULT NULL;
  myifirm_bpjs int4[] DEFAULT NULL;
  v_last_number int;
BEGIN
  -- Ambil konfigurasi ifirm_bpjs
  myifirm_bpjs := (
    SELECT string_to_array(data, ',') 
    FROM configs_rs 
    WHERE confname = 'ifirm_bpjs_new'
  )::int4[];

  -- Tentukan kode antrian
IF mydept = 57 THEN
    mysingle_antrian_code := 'F';
ELSE
  mysingle_antrian_code := 'C';
  IF (myifirm_id IS NOT NULL AND myifirm_id <> ALL(myifirm_bpjs)) THEN
    mysingle_antrian_code := 'A';
  ELSIF (myifirm_id = ANY(myifirm_bpjs)) THEN
    mysingle_antrian_code := 'B';
  END IF;
END IF;

  -- Gunakan advisory lock untuk menghindari race condition dengan lebih efisien
  PERFORM pg_advisory_xact_lock(hashtext(mysingle_antrian_code || myreg_date::text));

  -- Hitung nomor antrian terakhir
  SELECT INTO v_last_number
    COALESCE(
      MAX(
        NULLIF(
          regexp_replace(single_antrian, '^[A-Z]', ''),
          ''
        )::INT
      ), 0
    )
  FROM regpatient
  WHERE is_inpatient <> 't'
    AND current_dept_nr <> 18
    AND single_antrian IS NOT NULL
    AND single_antrian LIKE mysingle_antrian_code || '%'
    AND date(reg_date) = myreg_date;

  -- Increment nomor
  v_last_number := v_last_number + 1;
  mysingle_antrian := LPAD(v_last_number::text, 3, '0');

  RETURN mysingle_antrian_code || mysingle_antrian;
END;
$function$
;


Function fbiu_regpatient

	-- B: SINGLE ANTRIAN
	IF (COALESCE(NEW.is_sample, false) = true) THEN
	    -- pasien sample: Tidak pakai single antrian
	    NEW.single_antrian := NULL;
	ELSIF (NEW.pid = 0 OR NEW.current_dept_nr IN (15, 16)) THEN
	    NEW.single_antrian := NEW.no_antrian_pendaftaran;
	ELSIF (NEW.current_dept_nr = 57) THEN
   		SELECT INTO NEW.single_antrian get_next_single_antrian(NEW.ifirm_id, now()::date, NEW.current_dept_nr);
	ELSIF (NEW.current_dept_nr <> 18 AND NEW.is_inpatient <> 't') THEN
	    SELECT INTO NEW.single_antrian get_next_single_antrian(NEW.ifirm_id, now()::date, NEW.current_dept_nr);
	ELSE
	    NEW.single_antrian := NULL;
	END IF;

	IF (NEW.single_antrian IS NOT NULL OR NEW.single_antrian <> '') AND (SELECT TRUE FROM regpatient WHERE date(reg_date) = date(NEW.reg_date) AND single_antrian = NEW.single_antrian) THEN
		RAISE EXCEPTION '<script>alert(''Registrasi Gagal, terdapat registrasi dengan single antrian yang sama (%), silahkan coba lagi!'');window.history.back(-1);</script> ', NEW.single_antrian;
	END IF;	

	-- E: SINGLE ANTRIAN