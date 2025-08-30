-- plasma_single_antrian definition
CREATE TABLE plasma_single_antrian (
	psaid serial4 NOT NULL,
	name varchar NULL,
	did int4 NULL,
	is_active bool DEFAULT true NOT NULL,
	CONSTRAINT plasma_single_antrian_pk PRIMARY KEY (psaid)
);

-- plasma_single_antrian foreign keys
ALTER TABLE plasma_single_antrian ADD CONSTRAINT plasma_single_antrian_department_fk FOREIGN KEY (did) REFERENCES department(did);

-- plasma_single_antrian data
INSERT INTO plasma_single_antrian ("name", did) VALUES('Laboratorium', 15);
INSERT INTO plasma_single_antrian ("name", did) VALUES('Radiologi', 16);
INSERT INTO plasma_single_antrian ("name", did) VALUES('Rehabilitasi Medik', 23);

-- plasma_single_antrian_loket definition
CREATE TABLE plasma_single_antrian_loket (
	psalid serial4 NOT NULL,
	psaid int4 NOT NULL,
	name varchar NOT NULL,
	code varchar(1) NOT NULL,
	create_time timestamp DEFAULT now() NULL,
	create_id int4 NULL,
	modify_time timestamp NULL,
	modify_id int4 NULL,
	is_active bool DEFAULT true NULL,
	CONSTRAINT plasma_single_antrian_loket_pk PRIMARY KEY (psalid),
	CONSTRAINT plasma_single_antrian_loket_unique UNIQUE (psaid, name)
);

-- plasma_single_antrian_loket foreign keys
ALTER TABLE plasma_single_antrian_loket ADD CONSTRAINT plasma_single_antrian_loket_plasma_single_antrian_fk FOREIGN KEY (psaid) REFERENCES plasma_single_antrian(psaid);

-- plasma_single_antrian_checkin definition
CREATE TABLE plasma_single_antrian_checkin (
	psacid serial4 NOT NULL,
	psaid int4 NULL,
	psalid int4 NULL,
	regpid int4 NULL,
	akktid int4 NULL,
	single_antrian varchar NULL,
	create_time timestamp DEFAULT now() NULL,
	checkin_time timestamp DEFAULT now() NULL,
	upcall_time timestamp NULL,
	upcall_id int4 NULL,
	other_data jsonb NULL,
	CONSTRAINT plasma_single_antrian_checkin_pk PRIMARY KEY (psacid)
);

-- plasma_single_antrian_checkin foreign keys
ALTER TABLE plasma_single_antrian_checkin ADD CONSTRAINT plasma_single_antrian_checkin_plasma_single_antrian_fk FOREIGN KEY (psaid) REFERENCES plasma_single_antrian(psaid);
ALTER TABLE plasma_single_antrian_checkin ADD CONSTRAINT plasma_single_antrian_checkin_plasma_single_antrian_loket_fk FOREIGN KEY (psalid) REFERENCES plasma_single_antrian_loket(psalid);
ALTER TABLE plasma_single_antrian_checkin ADD CONSTRAINT plasma_single_antrian_checkin_regpatient_fk FOREIGN KEY (regpid) REFERENCES regpatient(regpid);
ALTER TABLE public.plasma_single_antrian_checkin ADD CONSTRAINT plasma_single_antrian_checkin_ant_klik_kiostombol_fk FOREIGN KEY (akktid) REFERENCES public.ant_klik_kiostombol(akktid);

-- FUNCTION get_next_single_antrian
CREATE OR REPLACE FUNCTION public.get_next_single_antrian(myifirm_id int4, myreg_date date)
	RETURNS character varying
	LANGUAGE plpgsql
	STABLE
AS $function$
DECLARE
	mysingle_antrian_code varchar DEFAULT NULL;
	mysingle_antrian varchar DEFAULT NULL;
	myifirm_bpjs int4[] DEFAULT NULL;
BEGIN
	myifirm_bpjs := (SELECT string_to_array(data, ',') FROM configs_rs WHERE confname = 'ifirm_bpjs_new')::int4[];

	mysingle_antrian_code := 'C'; -- UMUM
	IF (myifirm_id IS NOT NULL AND myifirm_id <> ALL(myifirm_bpjs)) THEN
		mysingle_antrian_code := 'A'; -- JAMINAN
	ELSEIF (myifirm_id = ANY(myifirm_bpjs)) THEN
		mysingle_antrian_code := 'B'; -- BPJS
	END IF;

	SELECT INTO mysingle_antrian LPAD((COALESCE(MAX(RIGHT(single_antrian, LENGTH(single_antrian) - 1)::INT), 0) + 1)::varchar, 3, '0')
		FROM regpatient
		WHERE is_inpatient <> 't' AND current_dept_nr <> 18
			AND single_antrian IS NOT NULL
			AND (CASE
					WHEN mysingle_antrian_code = 'A' THEN ifirm_id IS NOT NULL AND ifirm_id <> ALL(myifirm_bpjs)
					WHEN mysingle_antrian_code = 'B' THEN ifirm_id = ANY(myifirm_bpjs)
					WHEN mysingle_antrian_code = 'C' THEN ifirm_id IS NULL
				END)
			AND date(reg_date) = myreg_date;

	RETURN mysingle_antrian_code||mysingle_antrian;
END;
$function$
;

-- FUNCTION fbiu_regpatient();
-- update on SINGLE ANTRIAN tag
CREATE OR REPLACE FUNCTION public.fbiu_regpatient()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
  myvar integer;
  mydate varchar;
  myregpid varchar;
  cekranap integer;

  jml_kunjungan integer;
  jml_kunjungan2 integer;
  myfgid integer;
  tmpid integer;
  
  jns_kerjasama insurance_firm.cooperation_type%TYPE;
  penjaminnya insurance_firm.ifirm_name%TYPE;
  nma_jns_kerjasama TEXT;
  is_dijamin BOOLEAN;
  is_dept_list varchar;
BEGIN

-- CEK RAWAT REGISTRASI INAP
SELECT INTO cekranap COUNT(regpid) FROM regpatient WHERE pid = NEW.pid AND is_inpatient IS TRUE and is_discharged IS NOT TRUE;
-- jika masih ada rawat inap yang masih aktif, tidak boleh ada registrasi baru. kecuali APOTEK OTC (OTC bisa pilih RM)
    IF cekranap > 0 AND NEW.current_dept_nr NOT IN (57,15,16) THEN
    RAISE EXCEPTION '<script>alert(''Batal Registrasi. Masih ada registrasi rawat inap yang aktif. (%)'');</script> ', cekranap;
    END IF;
    
    --B : Cek Jenis Kerjasama Penjamin (IP/OP/MCU)
    /* 
     Kalo registrasi pasien penjamin tidak sesuai dg jenis kerjasama penjaminnya, 
     maka registrasi di alert dan di block
    */
    IF (NEW.ifirm_id IS NOT NULL) THEN
        IF (NEW.is_inpatient) THEN --RANAP (ip aja)
        	jns_kerjasama = 'ip';
            nma_jns_kerjasama = 'Rawat Inap';
        ELSEIF (NEW.current_dept_nr = 27) THEN --MCU (mcu aja)
        	jns_kerjasama = 'mcu'; 
            nma_jns_kerjasama = 'MCU';
        ELSEIF (NEW.current_dept_nr = 18 OR NEW.current_dept_nr = 304 ) THEN --UGD (op aja), lihat form edit master penjamin, gabung ke op
        	--jns_kerjasama = 'ip::op';
            jns_kerjasama = 'op';
            nma_jns_kerjasama = 'UGD';
        ELSE
        	jns_kerjasama = 'op';  --RAJAL (op aja)
            nma_jns_kerjasama = 'Rawat Jalan';
        END IF;
        
        SELECT INTO is_dijamin, penjaminnya (CASE WHEN LOWER(a.cooperation_type) LIKE LOWER('%' || jns_kerjasama || '%') THEN
        		true
        	ELSE
            	false 
            END), a.ifirm_name
        FROM insurance_firm a
        WHERE a.ifirm_id = NEW.ifirm_id;
        
        IF (is_dijamin='f') THEN
        	RAISE EXCEPTION '<script>alert(''REGISTRASI GAGAL!.\nJenis kerjasama penjamin % tidak untuk registrasi %.\nSilakan hubungi bagian keuangan untuk melakukan konfirmasi.'');window.top.location.replace(''index5.php#m/patient/patient_profile/?pid=%'');</script> ',penjaminnya,nma_jns_kerjasama,NEW.pid;
            --RAISE EXCEPTION '<br>REGISTRASI GAGAL!.<br>Jenis kerjasama penjamin % tidak untuk registrasi %.<br>Silakan hubungi bagian keuangan untuk melakukan konfirmasi<br>',penjaminnya,nma_jns_kerjasama;
        END IF;
    END IF;
    --E : Cek Jenis Kerjasama Penjamin (IP/OP/MCU)
    
  --COUNTER V1...(rajal) / A1... (rawin)
        IF NEW.is_inpatient='t' THEN
          IF NEW.a_counter IS NULL THEN
             SELECT INTO jml_kunjungan count(regpid) FROM regpatient WHERE pid=NEW.pid AND is_inpatient='t' AND reg_date <= NEW.reg_date AND a_counter IS NOT NULL;
             NEW.a_counter:=COALESCE(jml_kunjungan,0)+1;
          END IF;
          NEW.reg_type := 'A';
        ELSE
          IF NEW.v_counter IS NULL THEN
            SELECT INTO jml_kunjungan count(regpid) FROM regpatient WHERE pid=NEW.pid AND is_inpatient<>'t' AND reg_date <= NEW.reg_date AND v_counter IS NOT NULL;
            NEW.v_counter:=COALESCE(jml_kunjungan,0)+1;
          END IF;
          NEW.reg_type := 'V';
        END IF;



  IF NEW.regpid IS NULL THEN
     RAISE EXCEPTION 'Error : Department Not Found';
  END IF;

  IF NEW.ifirm_id IS NOT NULL THEN
    NEW.financial_class_nr := 2;
    SELECT INTO myfgid fgid FROM insurance_firm a WHERE a.ifirm_id = NEW.ifirm_id;
    IF NOT FOUND OR myfgid IS NULL THEN
      myfgid := 1;
    END IF;
    NEW.fgid := myfgid;
  ELSE
    NEW.fgid := 1; --standard
  END IF;

  --SELECT INTO myvar peid FROM perjanjian WHERE pid=NEW.pid AND did=NEW.current_dept_nr;

  --IF myvar IS NOT NULL THEN
    --NEW.is_perjanjian = 't';
  --END IF;

  select into mydate to_char(NEW.reg_date, 'YYMMDD');

  --PAU:lock
  SELECT INTO tmpid gpid FROM gl_period FOR UPDATE;

  --PAU: PAKE MAX, ngga pake COUNT
  SELECT into myregpid int4(substring(substring(MAX(a.no_reg),7,6)  FROM '[0-9][0-9][0-9][0-9]'))+1
  FROM regpatient a WHERE a.no_reg LIKE mydate||'%';
  --select into myregpid count(a.regpid)+1 from regpatient a where date(a.reg_date) = date(NEW.reg_date);

  IF myregpid IS NULL OR myregpid='0' THEN
     myregpid := 1;
  END IF;

  IF char_length(myregpid) = 1 THEN
     NEW.no_reg = mydate || '000' || myregpid;
  ELSIF char_length(myregpid) = 2 THEN
       NEW.no_reg = mydate || '00' || myregpid;
  ELSIF char_length(myregpid) = 3 THEN
       NEW.no_reg = mydate || '0' || myregpid;
  ELSE
      NEW.no_reg = mydate || '' || myregpid;
  END IF;

  
  SELECT into is_dept_list a.is_dept_list FROM department  a WHERE a.did = NEW.current_dept_nr;

  IF (NEW.current_dept_nr = 18) THEN
  	NEW.kode_reg = 'EM';
  ELSEIF (NEW.current_dept_nr = 27) THEN
  	NEW.kode_reg = 'MCU';
  ELSEIF (NEW.is_inpatient = 't') THEN
  	NEW.kode_reg = 'IP';
  ELSEIF (NEW.current_dept_nr <> 27 AND NEW.current_dept_nr <> 18 AND NEW.is_inpatient != 't' AND is_dept_list != '3') THEN
  	NEW.kode_reg = 'OP';
  ELSEIF (is_dept_list = '3' AND NEW.current_dept_nr <> 27) THEN
  	NEW.kode_reg = 'PM';
  ELSE
  	NEW.kode_reg = 'OP';
  END IF;

  --RAISE EXCEPTION 'myregpid : %',NEW.no_reg;

	-- B: SINGLE ANTRIAN
	iF (NEW.pid = 0) THEN
		NEW.single_antrian = NEW.no_antrian_pendaftaran;
  ELSEIF (NEW.current_dept_nr <> 18 AND NEW.is_inpatient <> 't') THEN
		SELECT INTO NEW.single_antrian get_next_single_antrian(NEW.ifirm_id, now()::date);
  END IF;

	IF NEW.single_antrian IS NOT NULL AND (SELECT TRUE FROM regpatient WHERE date(reg_date) = date(NEW.reg_date) AND single_antrian = NEW.single_antrian) THEN
		RAISE EXCEPTION '<script>alert(''Registrasi Gagal, terdapat registrasi dengan single antrian yang sama (%), silahkan coba lagi!'');window.history.back(-1);</script> ', NEW.single_antrian;
	END IF;
	-- E: SINGLE ANTRIAN

--  RAISE EXCEPTION 'single_antrian : %', NEW.single_antrian;

  RETURN NEW;
END;
$function$
;

ALTER TABLE public.plasma_lokasi_socket ADD is_use_video bool DEFAULT true NULL;

