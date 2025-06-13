
CREATE TABLE public.paket_pasien_perjanjian (
	pppid bigserial NOT NULL,
	prid int4 NULL,
	pid int4 NULL,
	status int4 DEFAULT 0 NULL,
	regpid int8 NULL,
	tgl_register_paket timestamp DEFAULT now() NULL,
	create_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	modify_id int4 NULL,
	modify_time timestamp DEFAULT now() NULL,
	hcid int4 NULL,
	ifirm_id int4 NULL,
	tarif numeric(14, 2) DEFAULT 0 NULL,
	jumlah_kunjungan int4 DEFAULT 0 NULL,
	close_id int4 NULL,
	close_time timestamp NULL,
	doctor_id int4 NULL,
	diagnosa varchar NULL,
	CONSTRAINT paket_pasien_perjanjian_pkey PRIMARY KEY (pppid)
);				


ALTER TABLE public.paket_pasien_kunjungan ADD pppid int8 NULL;
COMMENT ON COLUMN public.paket_pasien_kunjungan.pppid IS 'id untuk pasien perjnajian';

-- public.radio_therapy_order definition

-- Drop table

-- DROP TABLE public.radio_therapy_order;

CREATE TABLE public.radio_therapy_order (
	rtoid serial4 NOT NULL,
	regpid int4 NOT NULL,
	tgl_order timestamp DEFAULT now() NOT NULL,
	tgl_selesai timestamp NULL,
	rtsid int4 NOT NULL,
	hcid int4 NULL,
	tester_id int4 NULL,
	diagnosa text NULL,
	is_billed bool DEFAULT false NOT NULL,
	status varchar(32) NULL,
	history text NULL,
	modify_id int4 NULL,
	modify_time timestamp DEFAULT now() NULL,
	create_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	rtomid int4 NOT NULL,
	is_mcu bool DEFAULT false NULL,
	tarif numeric(14, 2) DEFAULT 0 NULL,
	jml_film int4 DEFAULT 0 NULL,
	mpaid int4 NULL,
	persentase_pengurang_tarif numeric(14, 2) NULL,
	is_cito bool NULL,
	no_scan varchar NULL,
	is_notread bool DEFAULT false NULL,
	doc_op int4 NULL,
	jenis_film int4 NULL,
	mapid int4 NULL,
	pacs_status varchar NULL,
	pacs_study_link varchar NULL,
	jml_cd int4 NULL,
	ppid int4 DEFAULT 0 NULL,
	pacs_time timestamp(0) NULL,
	pacs_emergency varchar NULL,
	is_kritis bool DEFAULT false NULL,
	radiotherapy_ke int4 NULL,
	is_closed bool DEFAULT false NULL,
	is_confirmed bool DEFAULT false NULL,
	is_verif_upj bool DEFAULT false NULL,
	CONSTRAINT radio_therapy_order_pkey PRIMARY KEY (rtoid)
);

INSERT INTO public.bill_patient_header
(bphid, hdrname, tblname, fldname, txtfldname, is_req_doctor, is_req_class, sql_stdprice, sql_specialprice, is_show, txtgmtid, is_req_department, sql_specialprice_p, sql_stdprice_p, no_urut, is_include_askes)
VALUES(53, 'Biaya Radiotherapy', 'radio_therapy_order', 'rtoid', 'SELECT a.jenis_periksa ||  '' # '' || c.rad_group_name,a.rtsid FROM radio_therapy_setup a, radio_therapy_group c WHERE a.rtsid NOT IN(select rtsid from radio_therapy_order where a.rtgrid=c.rtgrid) ORDER BY a.jenis_periksa,c.rad_group_name', true, true, 'select tarif_khusus from radio_therapy_tarif where hcid=%s and rtsid=%s and fgid=%s', 'select tarif_khusus from radio_therapy_tarif where hcid=%s and rtsid=%s and fgid=%s', true, 'SELECT gmtid FROM radio_therapy_setup WHERE rsid=%s', NULL, 'select tarif_khusus from radio_therapy_tarif where hcid=%s and rtsid=%s and fgid=%s', NULL, NULL, false);


-- DROP FUNCTION public.ftaiud_radio_therapy_order();

CREATE OR REPLACE FUNCTION public.ftaiud_radio_therapy_order()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE

    mykel RECORD;
    myrow RECORD;
    custom_coa RECORD;
    myval INTEGER;
    myifirm_id regpatient.ifirm_id%TYPE;
    cito_rate NUMERIC(10, 2); -- kenaikan harga akibat pemeriksaan CITO
    harga_akhir radiologi_setup.stdprice%TYPE;
    myis_valid BOOL;
    kesepakatan INTEGER := 0;

    -- SKB
    myuse_skb BOOLEAN;
    myskb NUMERIC(14, 2) := 0;

    diskon INTEGER := 0;
    group_id_perusahaan INTEGER := 1;

    mylist_coa RECORD;
    mycoaid INTEGER;
    mycoaid_cost INTEGER;
    mycoaid_provision INTEGER;
    mycoaid_doctor INTEGER;

    mycoaid_cost_jp INTEGER;
    mycoaid_sales_bahp INTEGER;
    mycoaid_cost_other INTEGER;

    mycoaid_sales_mcu INTEGER;
    mycoaid_cost_mcu INTEGER;
    mycoaid_doctor_mcu INTEGER;

    myis_inpatient BOOLEAN;
    is_dijaminnya BOOLEAN;
    plus_from_cito NUMERIC(14, 2) := 0;
    my_is_paket bill_patient_row.is_paket%TYPE;
    mytester INTEGER;
    mydoctor_name VARCHAR;

    myinput_date TIMESTAMP;

    mycekbprid INTEGER;
    mydatabill RECORD;
    mysales_rs bill_patient_row.sales_rs%TYPE;
    mycost_dr bill_patient_row.cost_dr%TYPE;

    -- paket 
    myppid INTEGER;
    myprid INTEGER;
    myrow_paket RECORD;
    mycoaid_paket_sales INTEGER;
    mycoaid_paket_cost INTEGER;
    mycoaid_doctor_paket INTEGER;

    mycoaid_doctor_in INTEGER;
    mycoaid_doctor_out INTEGER;

    mydept INTEGER;

BEGIN

    IF TG_OP = 'DELETE' THEN
        DELETE FROM bill_patient_row WHERE bphid = 53 AND bill_id = OLD.rtoid;
        RETURN NULL;
    END IF;

    IF TG_OP = 'UPDATE' THEN
        IF OLD.is_billed = 't' and NEW.is_billed = 'f' THEN
            DELETE FROM bill_patient_row WHERE bphid = 53 AND bill_id = OLD.rtoid;
            RETURN NEW;
        END IF;
    END IF;

    SELECT INTO myifirm_id, myis_inpatient,mydept a.ifirm_id, is_inpatient ,a.current_dept_nr
    FROM regpatient a
    WHERE a.regpid = NEW.regpid;

    IF myifirm_id IS NOT NULL THEN
        is_dijaminnya := TRUE;
    ELSE
        is_dijaminnya := FALSE;
    END IF;

    SELECT INTO group_id_perusahaan b.fgid
    FROM regpatient a, insurance_firm b
    WHERE a.ifirm_id = b.ifirm_id AND a.regpid = NEW.regpid;

    IF group_id_perusahaan IS NULL THEN
       group_id_perusahaan := 1;
    END IF;

    myuse_skb := is_use_skb(NEW.regpid);

    IF NEW.hcid IS NULL THEN
        NEW.hcid := 0;
    END IF;

    SELECT INTO myinput_date get_tanggal_periode_tarif(NEW.regpid, NEW.tgl_order);

    SELECT INTO myrow
        a.jenis_periksa,
        (SELECT ' (' || c.class_name || ')' FROM hotel_class c WHERE c.hcid = b.hcid) AS kelas,
        COALESCE(b.tarif_khusus, 0) AS stdprice,
        
        b.cost_dr,
        b.cost_jp,
        b.sales_bahp,
        b.cost_other,
        b.sales_rs,
        b.kso,
        
        b.cost_dr as cost_dr_orig,
        b.cost_jp as cost_jp_orig,
        b.sales_bahp as sales_bahp_orig,
        b.cost_other as cost_other_orig,
        b.sales_rs as sales_rs_orig,
        b.kso as kso_orig,
        
        0 as sales_paket,
        
        b.skb,
        (SELECT c.is_discharged FROM regpatient c WHERE c.regpid = NEW.regpid) AS patient_discharged,
        a.gmtid,
        (SELECT is_cito FROM radio_therapy_order_mst WHERE rtomid = NEW.rtomid) AS is_cito,
        a.is_gross_net,
        b.periode_id, b.hcid, b.fgid
    FROM radio_therapy_setup a
    LEFT JOIN radio_therapy_tarif b ON a.rtsid = b.rtsid AND b.hcid = NEW.hcid AND b.fgid = group_id_perusahaan
    WHERE a.rtsid = NEW.rtsid AND periode_start <= myinput_date  AND b.tarif_khusus > 0
    ORDER BY periode_start DESC LIMIT 1;

    harga_akhir := COALESCE(myrow.stdprice, 0);

    -- RAISE EXCEPTION 'Tarif : %, %, %, % ', harga_akhir, NEW.hcid, group_id_perusahaan, myinput_date;

    IF harga_akhir = 0 THEN
        is_dijaminnya := FALSE;
        group_id_perusahaan := 1;

        SELECT INTO myrow
            a.jenis_periksa,
            (SELECT ' (' || c.class_name || ')' FROM hotel_class c WHERE c.hcid = b.hcid) AS kelas,
            COALESCE(b.tarif_khusus, 0) AS stdprice,
            
            b.cost_dr,
            b.cost_jp,
            b.sales_bahp,
            b.cost_other,
            b.sales_rs,
            b.kso,
            
            b.cost_dr as cost_dr_orig,
            b.cost_jp as cost_jp_orig,
            b.sales_bahp as sales_bahp_orig,
            b.cost_other as cost_other_orig,
            b.sales_rs as sales_rs_orig,
            b.kso as kso_orig,
            
            0 as sales_paket,
            
            b.skb,
            (SELECT c.is_discharged FROM regpatient c WHERE c.regpid = NEW.regpid) AS patient_discharged,
            a.gmtid,
            (SELECT is_cito FROM radio_therapy_order_mst WHERE rtomid = NEW.rtomid) AS is_cito,
            a.is_gross_net,
            b.periode_id,
            b.hcid,
            b.fgid
        FROM radio_therapy_setup a
        LEFT JOIN radio_therapy_tarif b ON a.rtsid = b.rtsid AND b.hcid = NEW.hcid AND b.fgid = group_id_perusahaan
        WHERE a.rtsid = NEW.rtsid AND periode_start <= myinput_date AND b.tarif_khusus > 0
        ORDER BY periode_start DESC LIMIT 1;

        IF NOT FOUND THEN
            RAISE EXCEPTION 'trigger_radio_therapy_order: TARIFF NOT FOUND. PLEASE SET IT FIRST.';
        END IF;
    END IF;
    -- end standarisasi harga total 0 berdasarkan config

    -- RAISE EXCEPTION 'Tarif : %, %, %, % ', harga_akhir, NEW.hcid, group_id_perusahaan, myinput_date;

    -- lihat apakah sudah valid ?
    SELECT INTO myis_valid is_valid FROM radio_therapy_order_mst WHERE rtomid = NEW.rtomid;

    -------------CUSTOM COA--------------------
    --bila coa sudah di set di radiologi_grup, maka gunakan, bila tidak ada gunakan default dari dept.coa
    SELECT INTO custom_coa a.* FROM radio_therapy_group a, radio_therapy_setup b 
    where a.rtgrid=b.rtgrid AND b.rtsid=NEW.rtsid;

    IF COALESCE(custom_coa.coaid,0) <> 0 THEN --ada custom COA
      IF COALESCE(myis_inpatient, 'f') = 't' OR mydept = 18 THEN ---inap
         mycoaid := custom_coa.coaid_inpatient;
         mycoaid_cost := custom_coa.coaid_cost_inpatient;
         mycoaid_provision := custom_coa.coaid_provision; 
         mycoaid_cost_jp := custom_coa.coaid_cost_jp_in;
         mycoaid_sales_bahp := custom_coa.coaid_sales_bahp_in;
         mycoaid_cost_other := custom_coa.coaid_cost_other_in;
         mycoaid_doctor := custom_coa.coaid_doctor_in;
       ELSE --rajal
         mycoaid := custom_coa.coaid;
         mycoaid_cost := custom_coa.coaid_cost;
         mycoaid_provision := custom_coa.coaid_provision; 
         mycoaid_cost_jp := custom_coa.coaid_cost_jp_out;
         mycoaid_sales_bahp := custom_coa.coaid_sales_bahp_out;
         mycoaid_cost_other := custom_coa.coaid_cost_other_out;       
         mycoaid_doctor := custom_coa.coaid_doctor_out;       
       END IF;
    ELSE -- default

      IF COALESCE(myis_inpatient, 'f') = 't' OR mydept = 18 THEN
          SELECT INTO mylist_coa * FROM department_coa WHERE did = 16 AND mytype = 'treatment_in';

          mycoaid := mylist_coa.coaid;
          mycoaid_cost := mylist_coa.coaid_cost;
          mycoaid_provision := mylist_coa.coaid_provision;
          mycoaid_doctor := mylist_coa.coaid_doctor;

          SELECT INTO mycoaid_cost_jp coaid FROM department_coa WHERE did = 16 AND mytype = 'jp_in';
          SELECT INTO mycoaid_sales_bahp coaid FROM department_coa WHERE did = 16 AND mytype = 'bahp_in';
          SELECT INTO mycoaid_cost_other coaid FROM department_coa WHERE did = 16 AND mytype = 'other_in';
      ELSE
          SELECT INTO mylist_coa * FROM department_coa WHERE did = 16 AND mytype = 'treatment_out';

          mycoaid := mylist_coa.coaid;
          mycoaid_cost := mylist_coa.coaid_cost;
          mycoaid_provision := mylist_coa.coaid_provision;
          mycoaid_doctor := mylist_coa.coaid_doctor;

          SELECT INTO mycoaid_cost_jp coaid FROM department_coa WHERE did = 16 AND mytype = 'jp_out';
          SELECT INTO mycoaid_sales_bahp coaid FROM department_coa WHERE did = 16 AND mytype = 'bahp_out';
          SELECT INTO mycoaid_cost_other coaid FROM department_coa WHERE did = 16 AND mytype = 'other_out';
      END IF;

    
    END IF;


    /*
    IF NEW.is_mcu = 't' THEN
        -- untuk MCU, COA nya diambil dari master data department MCU
        SELECT INTO mycoaid coaid FROM department_coa WHERE mytype = 'treatment_out' AND did = 27;
        SELECT INTO mycoaid_cost coaid_cost FROM department_coa WHERE mytype = 'treatment_out' AND did = 27;
        SELECT INTO mycoaid_provision coaid_provision FROM department_coa WHERE mytype = 'treatment_out' AND did = 27;

        SELECT INTO mycoaid_cost_jp coaid FROM department_coa WHERE did = 27 AND mytype = 'jp_out';
        SELECT INTO mycoaid_sales_bahp coaid FROM department_coa WHERE did = 27 AND mytype = 'bahp_out';
        SELECT INTO mycoaid_cost_other coaid FROM department_coa WHERE did = 27 AND mytype = 'other_out';
    END IF;
    */

    -- RAISE EXCEPTION 'harga akhir %, harga dokter %, harga rumah sakit %', harga_akhir, myrow.cost_dr, myrow.sales_rs;
    IF NEW.is_cito = 't' THEN
        SELECT INTO cito_rate a.data FROM configs_rs a WHERE a.confname = 'is_cito_radiootherapy';

        harga_akhir := myrow.stdprice + (myrow.stdprice * cito_rate);
        -- RAISE EXCEPTION 'harga_akhir : %', harga_akhir;

        myrow.cost_dr := myrow.cost_dr + (myrow.cost_dr * cito_rate);
        myrow.cost_jp := myrow.cost_jp + (myrow.cost_jp * cito_rate);
        myrow.sales_bahp := myrow.sales_bahp + (myrow.sales_bahp * cito_rate);
        myrow.sales_rs := myrow.sales_rs + (myrow.sales_rs * cito_rate);
        myrow.cost_other := myrow.cost_other + (myrow.cost_other * cito_rate);
        myrow.kso := myrow.kso + (myrow.kso * cito_rate);
        
        myrow.cost_dr_orig    := myrow.cost_dr;
        myrow.cost_jp_orig    := myrow.cost_jp;
        myrow.sales_bahp_orig   := myrow.sales_bahp;
        myrow.sales_rs_orig   := myrow.sales_rs;
        myrow.cost_other_orig   := myrow.cost_other;
        myrow.kso_orig      := myrow.kso_orig;
        
        myrow.jenis_periksa := myrow.jenis_periksa || '[CITO]';
    ELSIF NEW.is_cito = 'f' THEN
        myrow.jenis_periksa := replace(myrow.jenis_periksa, '[CITO]', '.');
    END IF;

    IF myuse_skb = 't' THEN
        myskb := myrow.skb;
    ELSE
        myskb := 0;
    END IF;

    -- jika hasil tidak dibaca maka dokter tidak dapat jasa
    IF NEW.is_notread = 't' THEN
        myrow.cost_dr := 0;
        myrow.sales_rs := harga_akhir;
    END IF;

    SELECT INTO mytester tester_id FROM radio_therapy_order_mst WHERE rtomid = NEW.rtomid;
    IF mytester IS NOT NULL THEN
        SELECT INTO mydoctor_name name_real FROM person WHERE pid = mytester;
        myrow.jenis_periksa := myrow.jenis_periksa ||' [ '|| mydoctor_name ||' ]';
    END IF;

  my_is_paket := 'f';
            
    -- kondisi kalau paket rawat
    IF COALESCE(NEW.ppid) > 0 THEN
        -- cek paketnya masih ada atau udah di hapus
        SELECT INTO myppid, myprid ppid, prid FROM paket_pasien WHERE regpid = NEW.regpid AND ppid = NEW.ppid;
                
        IF COALESCE(myppid,0) > 0 THEN
            NEW.mpaid = myppid;
            my_is_paket := 't';
                  
            SELECT INTO myrow_paket *
            FROM paket_rawat_detail
            WHERE prid = myprid AND hcid = myrow.hcid AND fgid = myrow.fgid 
                    AND bphid = 53 AND item_id = NEW.rtsid;
                                     
            SELECT INTO mycoaid_doctor_in,mycoaid_doctor_out coaid_doctor,coaid_doctor_out FROM paket_rawat WHERE prid = myprid;

            harga_akhir     := 0;
            myrow.cost_dr     := myrow_paket.cost_dr;
            myrow.sales_rs    := 0;
            myrow.sales_paket := myrow_paket.sales_rs;
            myrow.cost_jp     := 0;
            myrow.sales_bahp  := 0;
            myrow.cost_other  := 0;
                    
            mycoaid_paket_sales = mycoaid;
            mycoaid_paket_cost  = mycoaid_cost; 
            IF myis_inpatient='t' THEN
                mycoaid_doctor_paket := mycoaid_doctor_in;
            ELSE
                mycoaid_doctor_paket := mycoaid_doctor_out;
            END IF;
            
        END IF;
    END IF;
    
    -- RAISE EXCEPTION '%, %, %, %, %, %', myppid, myprid, myrow.hcid, myrow.fgid, myrow.cost_dr, myrow.sales_paket;
            
    -- RAISE EXCEPTION '%', myrow.jenis_periksa;
    IF TG_OP = 'UPDATE' THEN
        -- sudah buat bill ?
        IF OLD.is_billed = 'f' AND NEW.is_billed = 't' THEN -- buat baru
            -- RAISE EXCEPTION 'masuk 1';
            
            -- cek sudah ada atau belu, kalau sudah ada jangan di insert lagi
            SELECT INTO mycekbprid COUNT(bprid) FROM bill_patient_row WHERE bphid = 53 AND bill_id = NEW.rtoid;

            IF NOT FOUND OR mycekbprid = 0 THEN
                INSERT INTO bill_patient_row (
                    cost_dr,
                    cost_dr_orig,
                    cost_jp,
                    cost_jp_orig,
                    sales_rs,
                    sales_rs_orig,
                    cost_other,
                    cost_other_orig,
                    kso, 
                    kso_orig, 
                    sales_bahp, 
                    sales_bahp_orig,
                    skb_amount,
                    fgid,
                    is_dijamin,
                    coaid, coaid_cost, coaid_charges, regpid, bphid, bill_id,
                    doctor_id, amount, numcount, discount, real_amount, description,
                    modify_id, create_id, input_date, base_id, is_paket, ppid, is_gross_net,
                    coaid_cost_jp, coaid_sales_bahp, coaid_cost_other,
                    periode_id, coaid_mcu_sales, coaid_mcu_cost, sales_paket, coaid_paket_sales, coaid_paket_cost,coaid_doctor,coaid_doctor_mcu,coaid_doctor_paket)
                VALUES (
                    myrow.cost_dr,
                    myrow.cost_dr_orig,
                    myrow.cost_jp,
                    myrow.cost_jp_orig,
                    myrow.sales_rs,
                    myrow.sales_rs_orig,
                    myrow.cost_other,
                    myrow.cost_other_orig,
                    myrow.kso, 
                    myrow.kso_orig, 
                    myrow.sales_bahp, 
                    myrow.sales_bahp_orig,
                    myskb,
                    group_id_perusahaan,
                    is_dijaminnya,
                    mycoaid, mycoaid_cost, mycoaid_provision, NEW.regpid, 53, NEW.rtoid,
                    NEW.tester_id, harga_akhir, 1, diskon, harga_akhir, myrow.jenis_periksa,
                    NEW.modify_id, NEW.create_id, NEW.tgl_order, NEW.rtsid, my_is_paket, NEW.mpaid, myrow.is_gross_net,
                    mycoaid_cost_jp, mycoaid_sales_bahp, mycoaid_cost_other,
                    myrow.periode_id, mycoaid_sales_mcu, mycoaid_cost_mcu, myrow.sales_paket, mycoaid_paket_sales, mycoaid_paket_cost,mycoaid_doctor,mycoaid_doctor_mcu,mycoaid_doctor_paket);
            END IF;
            
        ELSIF NEW.rtsid <> OLD.rtsid OR OLD.tester_id <> NEW.tester_id THEN                   

            -- RAISE EXCEPTION  'masuk 2';
            UPDATE bill_patient_row
            SET doctor_id       = NEW.tester_id,
                amount          = harga_akhir,
                potongan        = 0,
                real_amount     = harga_akhir,
                cost_dr         = myrow.cost_dr,
                cost_dr_orig    = myrow.cost_dr_orig,
                sales_rs        = myrow.sales_rs,
                sales_rs_orig   = myrow.sales_rs_orig,
                cost_jp         = myrow.cost_jp,
                cost_jp_orig    = myrow.cost_jp_orig,
                sales_bahp      = myrow.sales_bahp,
                sales_bahp_orig = myrow.sales_bahp_orig,
                cost_other      = myrow.cost_other,
                cost_other_orig = myrow.cost_other_orig,
                kso             = myrow.kso,
                kso_orig        = myrow.kso_orig,
                description     = myrow.jenis_periksa,
                modify_id       = NEW.modify_id,
                skb_amount      = myskb,
                discount        = 0,
                bill_type       = 'n',
                modify_time     = NOW(),
                is_gross_net    = myrow.is_gross_net,
                coaid           = mycoaid,
                coaid_cost      = mycoaid_cost,
                coaid_charges   = mycoaid_provision,
                periode_id      = myrow.periode_id,
                sales_paket     = myrow.sales_paket, 
                coaid_paket_sales = mycoaid_paket_sales, 
                coaid_paket_cost  = mycoaid_paket_cost,
                coaid_doctor  = mycoaid_doctor,
                coaid_doctor_paket = mycoaid_doctor_paket
            WHERE bphid = 53 AND bill_id = OLD.rtoid AND bpid IS NULL;
        ELSIF NEW.is_cito <> OLD.is_cito THEN
            -- RAISE EXCEPTION 'masuk 3';
            IF OLD.is_mcu <> 't' THEN
                -- RAISE EXCEPTION 'harga_akhir : %, cost_dr : %, sales_rs : %', harga_akhir, myrow.cost_dr, myrow.sales_rs;
                UPDATE bill_patient_row
                SET cost_dr       = myrow.cost_dr,
                    cost_dr_orig    = myrow.cost_dr_orig,
                    cost_jp         = myrow.cost_jp,
                    cost_jp_orig    = myrow.cost_jp_orig,
                    sales_bahp      = myrow.sales_bahp,
                    sales_bahp_orig = myrow.sales_bahp_orig,
                    cost_other      = myrow.cost_other,
                    cost_other_orig = myrow.cost_other_orig,
                    sales_rs        = myrow.sales_rs,
                    sales_rs_orig   = myrow.sales_rs_orig,
                    kso             = myrow.kso,
                    kso_orig        = myrow.kso_orig,
                    skb_amount      = myskb,
                    amount          = harga_akhir,
                    real_amount     = harga_akhir,
                    potongan        = 0,
                    discount        = 0,
                    bill_type       = 'n',
                    description     = myrow.jenis_periksa,
                    is_fix          = NULL,
                    modify_time     = NOW(),
                    modify_id       = NEW.modify_id,
                    is_gross_net    = myrow.is_gross_net,
                    periode_id      = myrow.periode_id,
                    sales_paket     = myrow.sales_paket, 
                    coaid_paket_sales = mycoaid_paket_sales, 
                    coaid_paket_cost  = mycoaid_paket_cost,
                    coaid_doctor  = mycoaid_doctor,
                    coaid_doctor_paket = mycoaid_doctor_paket
                WHERE bphid = 53 AND bill_id = OLD.rtoid AND bpid IS NULL;
            END IF;
        ELSE
                                 
                -- RAISE EXCEPTION 'masuk 4.3, cost_dr : %, sales_rs : %', myrow.cost_dr, myrow.sales_rs;
                IF OLD.is_billed = 't' and old.hcid=new.hcid THEN -- kalo sudah di bayar, update cost_dr sama sales_rs nya ja
                    -- RAISE EXCEPTION 'Tindakan sudah di bayar';
                    -- cek sudah simpan bill atau belum
                    SELECT INTO mydatabill * FROM bill_patient_row WHERE bphid = 53 AND bill_id = OLD.rtoid;

                    IF mydatabill.discount <> 0 THEN
                        mycost_dr := myrow.cost_dr - (myrow.cost_dr * mydatabill.discount / (mydatabill.amount + mydatabill.potongan + mydatabill.discount));
                        mysales_rs := myrow.sales_rs - (myrow.sales_rs * mydatabill.discount / (mydatabill.amount + mydatabill.potongan + mydatabill.discount));
                    ELSE
                        mycost_dr := myrow.cost_dr;
                        mysales_rs := myrow.sales_rs;
                    END IF;

                    IF NEW.is_notread = 't' THEN
                        mycost_dr := 0;
                        mysales_rs := mysales_rs + mycost_dr;
                    END IF;

                    -- RAISE EXCEPTION 'IS NOTREAD : %, COST DR : %, SALES RS : %', NEW.is_notread, mycost_dr, mysales_rs;

                    -- DITUTUP, KARENA KONDISI TIDAK UPDATE ID DOKTER JUGA
                    -- KONDISI SUDAH BAYAR, SEHARUSNYA TIDAK BOLEH ADA UPDATE JIKA KONDISI SUDAH BAYAR
                    -- DIBUKA LAGI, KARENA ADA KONDISI is_notread, JIKA NILAI TRUE MAKA COST_DR MASUK SHARE_RS
                    -- hanya diupdate jika is_notread berubah

                    IF OLD.is_notread <> NEW.is_notread THEN
                        UPDATE bill_patient_row
                        SET cost_dr       = mycost_dr,
                            cost_dr_orig    = myrow.cost_dr_orig,
                            sales_rs        = mysales_rs,
                            sales_rs_orig   = myrow.sales_rs_orig,
                            modify_time     = NOW(),
                            modify_id       = NEW.modify_id
                        WHERE bphid = 53 AND bill_id = OLD.rtoid;
                    END IF;
                   
                else
                    --RAISE INFO 'ubah semua ...';
                    UPDATE bill_patient_row
                    SET cost_dr       = myrow.cost_dr,
                        cost_dr_orig    = myrow.cost_dr_orig,
                        cost_jp         = myrow.cost_jp,
                        cost_jp_orig    = myrow.cost_jp_orig,
                        sales_bahp      = myrow.sales_bahp,
                        sales_bahp_orig = myrow.sales_bahp_orig,
                        cost_other      = myrow.cost_other,
                        cost_other_orig = myrow.cost_other_orig,
                        sales_rs        = myrow.sales_rs,
                        sales_rs_orig   = myrow.sales_rs_orig,
                        kso             = myrow.kso,
                        kso_orig        = myrow.kso_orig,
                        skb_amount      = myskb,
                        amount          = harga_akhir,
                        real_amount     = harga_akhir,
                        potongan        = 0,
                        discount        = 0,
                        bill_type       = 'n',
                        description     = myrow.jenis_periksa,
                        is_fix          = NULL,
                        modify_time     = NOW(),
                        modify_id       = NEW.modify_id,
                        is_gross_net    = myrow.is_gross_net,
                        periode_id      = myrow.periode_id,
                        sales_paket     = myrow.sales_paket, 
                        coaid_paket_sales = mycoaid_paket_sales, 
                        coaid_paket_cost  = mycoaid_paket_cost,
                        coaid_doctor  = mycoaid_doctor,
                        coaid_doctor_paket = coaid_doctor_paket
                    WHERE bphid = 53 AND bill_id = OLD.rtoid AND bpid IS NULL;
                END IF;
            
            -- RAISE EXCEPTION 'masuk 4.4, cost_dr : %, sales_rs : %, rtoid : %, old.bill : %, NEW.bill: %', myrow.cost_dr, myrow.sales_rs, OLD.rtoid, OLD.is_billed, NEW.is_billed;
        END IF;
    ELSE
        -- RAISE EXCEPTION 'masuk 5';
        -- kalo sudah valid langsung buat bill
        IF myis_valid = 't' THEN            

            IF NEW.tester_id IS NULL THEN
                SELECT INTO mytester tester_id FROM radio_therapy_order_mst WHERE rtomid = NEW.rtomid;
                NEW.tester_id := mytester;
            END IF;

            -- RAISE EXCEPTION 'doctor_id = %, romid = %', NEW.tester_id, NEW.rtomid;

            -- cek sudah ada atau belu, kalau sudah ada jangan di insert lagi
            SELECT INTO mycekbprid COUNT(bprid) FROM bill_patient_row WHERE bphid = 53 AND bill_id = NEW.rtoid;

            IF NOT FOUND OR mycekbprid = 0 THEN
                INSERT INTO bill_patient_row (
                    is_paket,
                    cost_dr,
                    cost_dr_orig,
                    cost_jp,
                    cost_jp_orig,
                    sales_rs,
                    sales_rs_orig,
                    cost_other,
                    cost_other_orig,
                    kso, 
                    kso_orig,
                    sales_bahp, 
                    sales_bahp_orig,
                    skb_amount,
                    fgid,
                    is_dijamin,
                    coaid, coaid_cost, coaid_charges, regpid, bphid,
                    bill_id, doctor_id, amount, numcount, discount, real_amount, description,
                    modify_id, create_id, input_date, base_id, ppid,
                    is_gross_net, coaid_cost_jp, coaid_sales_bahp, coaid_cost_other,
                    periode_id, coaid_mcu_sales, coaid_mcu_cost, sales_paket, coaid_paket_sales, coaid_paket_cost,coaid_doctor,coaid_doctor_mcu,coaid_doctor_paket)
                VALUES (
                    my_is_paket,
                    myrow.cost_dr,
                    myrow.cost_dr_orig,
                    myrow.cost_jp,
                    myrow.cost_jp_orig,
                    myrow.sales_rs,
                    myrow.sales_rs_orig,
                    myrow.cost_other,
                    myrow.cost_other_orig,
                    myrow.kso, 
                    myrow.kso_orig,
                    myrow.sales_bahp,
                    myrow.sales_bahp_orig,
                    myskb,
                    group_id_perusahaan,
                    is_dijaminnya,
                    mycoaid, mycoaid_cost, mycoaid_provision, NEW.regpid, 53,
                    NEW.rtoid, NEW.tester_id, harga_akhir, 1, diskon, harga_akhir, myrow.jenis_periksa,
                    NEW.modify_id, NEW.create_id, NEW.tgl_order, NEW.rtsid, NEW.mpaid,
                    myrow.is_gross_net, mycoaid_cost_jp, mycoaid_sales_bahp, mycoaid_cost_other,
                    myrow.periode_id, mycoaid_sales_mcu, mycoaid_cost_mcu, myrow.sales_paket, mycoaid_paket_sales, mycoaid_paket_cost,mycoaid_doctor,mycoaid_doctor_mcu,mycoaid_doctor_paket);
            END IF;
        END IF;
    END IF;

    RETURN NEW;
END;
$function$
;

-- Table Triggers

create trigger tftaiud_radio_therapy_order after
insert
    or
delete
    or
update
    on
    public.radio_therapy_order for each row execute procedure ftaiud_radio_therapy_order();




-- public.radio_therapy_order foreign keys

ALTER TABLE public.radio_therapy_order ADD CONSTRAINT radio_therapy_order_ref_person FOREIGN KEY (tester_id) REFERENCES public.person(pid) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE public.radio_therapy_order ADD CONSTRAINT radio_therapy_order_ref_rad_order_mst FOREIGN KEY (rtomid) REFERENCES public.radio_therapy_order_mst(rtomid) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE public.radio_therapy_order ADD CONSTRAINT radio_therapy_order_ref_radiologi_setup FOREIGN KEY (rtsid) REFERENCES public.radio_therapy_setup(rtsid) ON UPDATE CASCADE;
ALTER TABLE public.radio_therapy_order ADD CONSTRAINT radio_therapy_order_ref_regpatient FOREIGN KEY (regpid) REFERENCES public.regpatient(regpid) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE public.radio_therapy_order ADD CONSTRAINT radio_therapy_ref_hotel_class FOREIGN KEY (hcid) REFERENCES public.hotel_class(hcid) ON UPDATE CASCADE;


-- public.radio_therapy_order_mst definition

-- Drop table

-- DROP TABLE public.radio_therapy_order_mst;

CREATE TABLE public.radio_therapy_order_mst (
	rtomid serial4 NOT NULL,
	regpid int4 NOT NULL,
	tgl_order timestamp DEFAULT now() NOT NULL,
	tgl_selesai timestamp NULL,
	tester_id int4 NULL,
	diag_klinik text NULL,
	status bool DEFAULT false NOT NULL,
	is_cito bool DEFAULT false NULL,
	is_valid bool DEFAULT false NULL,
	perujuk_id int4 NULL,
	no_photo int4 NULL,
	jaga_id int4 NULL,
	confirmed_id int8 NULL,
	temp_nomor text NULL,
	temp_diagnosa_klinis text NULL,
	mpaid int4 NULL,
	no_scan varchar(32) NULL,
	petugas_pid text NULL,
	petugas_nama text NULL,
	confirmation_time timestamp NULL,
	notes text NULL,
	konfirm_id int4 NULL,
	tgl_konfirm timestamp(0) NULL,
	tgl_sampling date NULL,
	hasil text NULL,
	tipe_echo varchar NULL,
	pinjam date NULL,
	ambil date NULL,
	kembali date NULL,
	nm_pinjam text NULL,
	nm_kembali text NULL,
	nm_ambil text NULL,
	is_send_wa int4 DEFAULT 0 NULL,
	is_sent_to_patient bool DEFAULT false NULL,
	sent_to_patient_user int4 NULL,
	sent_to_patient_time timestamp(0) NULL,
	tgl_waktu_ambil timestamp NULL,
	receiver_type varchar NULL,
	receiver_name varchar NULL,
	no_foto varchar NULL,
	is_finished bool DEFAULT false NULL,
	CONSTRAINT radio_therapy_order_mst_pkey PRIMARY KEY (rtomid)
);
CREATE INDEX radio_therapy_order_mst_regpid_idx ON public.radio_therapy_order_mst USING btree (regpid);

-- Table Triggers

-- DROP FUNCTION public.fau_radio_therapy_order_mst();

CREATE OR REPLACE FUNCTION public.fau_radio_therapy_order_mst()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
  myrow RECORD;
  myval INTEGER;
  cito_rate numeric(10,2) := 0.25; -- kenaikan harga akibat pemeriksaan CITO
  cito_num numeric(10,2); -- kenaikan harga akibat pemeriksaan CITO
  harga_akhir radio_therapy_setup.stdprice%TYPE;
BEGIN
    IF TG_OP = 'DELETE' THEN
      RETURN NULL;
    END IF;

    IF TG_OP='INSERT' THEN
      RETURN NEW;
    END IF;

    IF OLD.is_cito = NEW.is_cito AND OLD.is_valid=NEW.is_valid THEN
      RETURN NEW;
    END IF;

    IF OLD.is_valid <> NEW.is_valid THEN
      UPDATE radio_therapy_order SET is_billed='t',tester_id=NEW.tester_id WHERE rtomid=NEW.rtomid;
    END IF;

    IF OLD.is_cito = NEW.is_cito THEN
      RETURN NEW;
    END IF;
    
    SELECT INTO cito_rate a.data FROM configs_rs a WHERE a.confname='is_cito';
    RAISE EXCEPTION 'is_cito : %, cito rate : %, rotmid : %', cito_rate, OLD.is_cito, myval;
    myval := NEW.rtomid;
    IF OLD.is_cito=FALSE THEN -- berarti naek
      cito_num := 1 + cito_rate;
      UPDATE bill_patient_row 
      SET amount=(amount*cito_num),
          potongan=(potongan*cito_num),
          discount=(discount*cito_num),
          skb_amount=(skb_amount*cito_num),
          description=replace(description,'[CITO]','')||'[CITO]' 
      WHERE bpid IS NULL AND bphid=53 AND regpid=NEW.regpid AND bill_id IN (SELECT rtoid FROM radio_therapy_order c WHERE c.rtomid=myval);
    ELSE
      cito_num := 1/(1+cito_rate);
      UPDATE bill_patient_row 
      SET amount=(amount*cito_num),
          potongan=(potongan*cito_num),
          discount=(discount*cito_num),
          skb_amount=(skb_amount*cito_num),
          description=replace(description,'[CITO]','') 
      WHERE bpid IS NULL AND bphid=53 AND regpid=NEW.regpid AND bill_id IN (SELECT rtoid FROM radio_therapy_order c WHERE c.rtomid=myval);
    END IF;


    RETURN NEW;
END;
$function$
;


create trigger tfau_radio_therapy_order_mst after
update
    on
    public.radio_therapy_order_mst for each row execute procedure fau_radio_therapy_order_mst();


-- public.radio_therapy_order_mst foreign keys

ALTER TABLE public.radio_therapy_order_mst ADD CONSTRAINT radio_therapy_order_mst_ref_person FOREIGN KEY (tester_id) REFERENCES public.person(pid) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE public.radio_therapy_order_mst ADD CONSTRAINT radio_therapy_order_mst_ref_regpatient FOREIGN KEY (regpid) REFERENCES public.regpatient(regpid) ON DELETE CASCADE ON UPDATE CASCADE;


-- public.radio_therapy_order_mst_perj definition

-- Drop table

-- DROP TABLE public.radio_therapy_order_mst_perj;

CREATE TABLE public.radio_therapy_order_mst_perj (
	rtomid serial4  NOT NULL,
	regpid int4 NOT NULL,
	tgl_order timestamp DEFAULT now() NOT NULL,
	tgl_selesai timestamp NULL,
	tester_id int4 NULL,
	diag_klinik text NULL,
	status bool DEFAULT false NOT NULL,
	is_cito bool DEFAULT false NULL,
	is_valid bool DEFAULT false NULL,
	perujuk_id int4 NULL,
	no_photo int4 NULL,
	jaga_id int4 NULL,
	confirmed_id int8 NULL,
	temp_nomor text NULL,
	temp_diagnosa_klinis text NULL,
	mpaid int4 NULL,
	no_scan varchar(32) NULL,
	petugas_pid text NULL,
	petugas_nama text NULL,
	confirmation_time timestamp NULL,
	notes text NULL,
	konfirm_id int4 NULL,
	tgl_konfirm timestamp(0) NULL,
	to_regpid int4 NULL,
	nama_pasien varchar(128) NULL,
	tgl_lahir_pasien timestamp(0) NULL,
	tempat_lahir_pasien varchar(88) NULL,
	alamat_pasien text NULL,
	jk_pasien bpchar(1) NULL,
	kantor_pasien text NULL,
	telp_pasien varchar(18) NULL,
	hp_pasien varchar(18) NULL,
	pid_pasien int4 NULL
);


-- public.radio_therapy_order_perj definition

-- Drop table

-- DROP TABLE public.radio_therapy_order_perj;

CREATE TABLE public.radio_therapy_order_perj (
	rtoid serial4 NOT NULL,
	regpid int4 NOT NULL,
	tgl_order timestamp DEFAULT now() NOT NULL,
	tgl_selesai timestamp NULL,
	rtsid int4 NOT NULL,
	hcid int4 NULL,
	tester_id int4 NULL,
	diagnosa text NULL,
	is_billed bool DEFAULT false NOT NULL,
	status varchar(32) NULL,
	history text NULL,
	modify_id int4 NULL,
	modify_time timestamp DEFAULT now() NULL,
	create_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	rtomid int4 NOT NULL,
	is_mcu bool DEFAULT false NULL,
	tarif numeric(14, 2) DEFAULT 0 NULL,
	jml_film int4 DEFAULT 0 NULL,
	mpaid int4 NULL,
	persentase_pengurang_tarif numeric(14, 2) NULL,
	is_cito bool NULL,
	no_scan varchar NULL,
	is_notread bool DEFAULT false NULL,
	doc_op int4 NULL,
	jenis_film int4 NULL,
	mapid int4 NULL,
	pacs_status varchar NULL,
	pacs_study_link varchar NULL,
	jml_cd int4 NULL,
	ppid int4 DEFAULT 0 NULL
);


-- public.radio_therapy_setup definition

-- Drop table

-- DROP TABLE public.radio_therapy_setup;

CREATE TABLE public.radio_therapy_setup (
	rtsid serial4 NOT NULL,
	jenis_periksa varchar(128) NOT NULL,
	jml_film int4 DEFAULT 1 NOT NULL,
	stdprice numeric(14, 2) DEFAULT 0 NOT NULL,
	history text NULL,
	modify_id int4 NULL,
	modify_time timestamp DEFAULT now() NULL,
	create_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	coaid int4 NULL,
	gmtid int4 NULL,
	is_kontras bool DEFAULT false NULL,
	is_reserve bool DEFAULT false NULL,
	stdprice_p numeric(14, 2) DEFAULT 0 NULL,
	doctor_share numeric(5, 2) DEFAULT 100 NOT NULL,
	rtgrid int4 NOT NULL,
	doctor_share_m numeric(14, 2) NULL,
	group_kode_brg text NULL,
	coaid_inpatient int4 DEFAULT 4572 NULL,
	coaid_provision int4 DEFAULT 4416 NULL,
	coaid_cost int4 DEFAULT 4599 NULL,
	coaid_cost_inpatient int4 DEFAULT 4894 NULL,
	urutan int4 NULL,
	is_gross_net bool NULL,
	rkdid int4 NULL,
	is_active bool DEFAULT true NULL,
	pacs_modality varchar(10) NULL,
	pacs_studyiuid varchar(250) NULL,
	is_use_equip bool DEFAULT false NULL,
	id_konsol int4 NULL,
	CONSTRAINT radiologi_therapy_setup_pkey PRIMARY KEY (rtsid)
);
CREATE UNIQUE INDEX u_radio_therapy_jenis_periksa ON public.radio_therapy_setup USING btree (jenis_periksa, rtgrid);

-- public.radio_therapy_group definition

-- Drop table

-- DROP TABLE public.radio_therapy_group;

CREATE TABLE public.radio_therapy_group (
	rtgrid serial4 NOT NULL,
	rad_group_name varchar(150) NULL,
	no_urut int4 NULL,
	is_aktif bool DEFAULT true NULL,
	coaid int4 NULL,
	coaid_inpatient int4 NULL,
	coaid_provision int4 NULL,
	coaid_cost_inpatient int4 NULL,
	coaid_cost int4 NULL,
	coaid_cost_jp_in int4 NULL,
	coaid_cost_jp_out int4 NULL,
	coaid_sales_bahp_in int4 NULL,
	coaid_sales_bahp_out int4 NULL,
	coaid_cost_other_in int4 NULL,
	coaid_cost_other_out int4 NULL,
	coaid_doctor_in int4 NULL,
	coaid_doctor_out int4 NULL,
	tipe_group varchar NULL,
	CONSTRAINT radio_therapy_group_pkey PRIMARY KEY (rtgrid)
);

-- public.radio_therapy_setup foreign keys

ALTER TABLE public.radio_therapy_setup ADD CONSTRAINT radio_therapy_setup_fk FOREIGN KEY (coaid) REFERENCES public.gl_coa(coaid) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE public.radio_therapy_setup ADD CONSTRAINT radio_therapy_setup_fk1 FOREIGN KEY (rtgrid) REFERENCES public.radio_therapy_group(rtgrid) ON DELETE RESTRICT ON UPDATE CASCADE;


-- public.radio_therapy_tarif definition

-- Drop table

-- DROP TABLE public.radio_therapy_tarif;

CREATE TABLE public.radio_therapy_tarif (
	rttid serial4 NOT NULL,
	rtsid int4 NOT NULL,
	tarif_khusus numeric(14, 2) DEFAULT 0 NOT NULL,
	hcid int4 NOT NULL,
	coaid int4 NULL,
	history text NULL,
	modify_id int4 NULL,
	modify_time timestamp DEFAULT now() NULL,
	create_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	tarif_khusus_p numeric(14, 2) DEFAULT 0 NULL,
	cost_dr numeric(14, 2) DEFAULT 0 NULL,
	cost_jp numeric(14, 2) DEFAULT 0 NULL,
	cost_other numeric(14, 2) DEFAULT 0 NULL,
	sales_rs numeric(14, 2) DEFAULT 0 NULL,
	fgid int4 DEFAULT 1 NOT NULL,
	skb numeric(14, 2) NULL,
	kso int4 NULL,
	sales_bahp numeric(14, 2) DEFAULT 0 NULL,
	periode_id int8 NULL,
	periode_start timestamp NULL,
	is_active bool DEFAULT true NULL,
	CONSTRAINT radio_therapy_tarif_tarif_pkey PRIMARY KEY (rttid)
);
CREATE UNIQUE INDEX unique_radio_therapy_tarif ON public.radio_therapy_tarif USING btree (rtsid, hcid, fgid, periode_id);


-- public.radio_therapy_tarif foreign keys

ALTER TABLE public.radio_therapy_tarif ADD CONSTRAINT radio_therapy_tarif_ref_hotel_class FOREIGN KEY (hcid) REFERENCES public.hotel_class(hcid) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE public.radio_therapy_tarif ADD CONSTRAINT radio_therapy_tarif_ref_radiologi_setup FOREIGN KEY (rtsid) REFERENCES public.radio_therapy_setup(rtsid) ON DELETE CASCADE ON UPDATE CASCADE;


-- public.radiotherapy_order_for_backup definition

-- Drop table

-- DROP TABLE public.radiotherapy_order_for_backup;

CREATE TABLE public.radiotherapy_order_for_backup (
	rtoid serial4 NOT NULL,
	regpid int4 NOT NULL,
	tgl_order timestamp DEFAULT now() NOT NULL,
	tgl_selesai timestamp NULL,
	rtsid int4 NOT NULL,
	hcid int4 NULL,
	tester_id int4 NULL,
	diagnosa text NULL,
	is_billed bool DEFAULT false NOT NULL,
	status varchar(32) NULL,
	history text NULL,
	modify_id int4 NULL,
	modify_time timestamp DEFAULT now() NULL,
	create_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	rtomid int4 NOT NULL,
	is_mcu bool DEFAULT false NULL,
	tarif numeric(14, 2) DEFAULT 0 NULL,
	jml_film int4 DEFAULT 0 NULL,
	mpaid int4 NULL,
	persentase_pengurang_tarif numeric(14, 2) NULL,
	is_cito bool NULL,
	no_scan varchar NULL,
	is_notread bool NULL,
	doc_op int4 NULL,
	jenis_film int4 NULL,
	mapid int4 NULL,
	pacs_status varchar NULL,
	pacs_study_link varchar NULL,
	jml_cd int4 NULL,
	ppid int4 NULL,
	pacs_time timestamp NULL,
	pacs_emergency varchar NULL,
	is_kritis bool DEFAULT false NULL,
	delete_id int8 NULL,
	delete_time timestamp DEFAULT now() NULL,
	delete_desc varchar NULL,
	radiotherapy_ke int4 NULL,
	is_closed bool DEFAULT false NULL
);


-- public.radiotherapy_order_mst_for_backup definition

-- Drop table

-- DROP TABLE public.radiotherapy_order_mst_for_backup;

CREATE TABLE public.radiotherapy_order_mst_for_backup (
	rtomid serial4 NOT NULL,
	regpid int4 NOT NULL,
	tgl_order timestamp DEFAULT now() NOT NULL,
	tgl_selesai timestamp NULL,
	tester_id int4 NULL,
	diag_klinik text NULL,
	status bool DEFAULT false NOT NULL,
	is_cito bool DEFAULT false NULL,
	is_valid bool DEFAULT false NULL,
	perujuk_id int4 NULL,
	no_photo int4 NULL,
	jaga_id int4 NULL,
	confirmed_id int8 NULL,
	temp_nomor text NULL,
	temp_diagnosa_klinis text NULL,
	mpaid int4 NULL,
	no_scan varchar(32) NULL,
	petugas_pid text NULL,
	petugas_nama text NULL,
	confirmation_time timestamp NULL,
	notes text NULL,
	konfirm_id int4 NULL,
	tgl_konfirm timestamp(0) NULL,
	tgl_sampling date NULL,
	hasil text NULL,
	tipe_echo varchar NULL,
	pinjam date NULL,
	ambil date NULL,
	kembali date NULL,
	nm_pinjam text NULL,
	nm_kembali text NULL,
	nm_ambil text NULL,
	is_send_wa int4 DEFAULT 0 NULL,
	is_sent_to_patient bool DEFAULT false NULL,
	sent_to_patient_user int4 NULL,
	sent_to_patient_time timestamp(0) NULL,
	tgl_waktu_ambil timestamp NULL,
	receiver_type varchar NULL,
	receiver_name varchar NULL,
	no_foto varchar NULL,
	delete_id int4 NULL,
	delete_time timestamptz(0) DEFAULT now() NULL,
	delete_desc varchar NULL
);				


-- public.radiotherapy_stok_history definition

-- Drop table

-- DROP TABLE public.radiotherapy_stok_history;

CREATE TABLE public.radiotherapy_stok_history (
	rshid serial4 NOT NULL,
	roid int4 NOT NULL,
	kode_trans_d int8 NOT NULL,
	create_id int4 NOT NULL,
	create_time timestamp(0) DEFAULT now() NULL,
	CONSTRAINT radiotherapy_stok_history_pkey PRIMARY KEY (rshid)
);


INSERT INTO public.department
(did, parent_dept_nr, dept_code, name_short, name_formal, iphone, dept_type, description, work_hours, consult_hours, dept_location, sig_line, sig_stamp, admit_inpatient, admit_outpatient, has_oncall_doc, has_oncall_nurse, does_surgery, is_sub_dept, is_inactive, status, history, modify_id, modify_time, create_id, create_time, is_del, start_hour, end_hour, coaid, gmtid, gmtid_visite, is_office, plid, dccid, is_dept_list, bpjs_dept_code, spesialist_id, need_anastesi, smf_group, pplid_medik, pplid_keperawatan, pplid_bhp, pplid_adm, pplid_alat, urutan_tampilan_kiosk, suara_plasma, suara_plasma_nama, is_spesialis, is_mobile, ihs_location, longlat, dgid, kuota_jkn, kuota_non_jkn)
VALUES(205, NULL, 'RADIOTERAPI', 'RADIOTERAPI', 'RADIOTERAPI', '398123971238', '0', 'RADIOTERAPI', NULL, NULL, 'RADIOTERAPI', NULL, NULL, true, true, true, true, false, true, false, NULL, NULL, -994, '2025-06-05 00:00:00.000', NULL, '2025-05-28 13:06:38.922', false, NULL, NULL, NULL, NULL, NULL, false, NULL, 26, '3', '', NULL, false, 0, 0, 0, 0, 0, 0, NULL, NULL, NULL, false, false, NULL, NULL, 5, NULL, NULL);

INSERT INTO public.appmenu
(apmid, title, description, url, imgurl, urutan, is_show)
VALUES(66, 'Radiotherapy', 'radioterapi', '?mod=radiotherapy', 'radiology.png', 66, true);

--select rtomid, * from radio_therapy_order where regpid = 252668

INSERT INTO public.appmenu_paket
(apmid, title, is_show, addon)
VALUES(66, 'Radiotherapy', true, false);

INSERT INTO public.appmenu_ref
(amid, apmid)
VALUES(66, 66);

INSERT INTO public.appmodule
(amid, modtitle)
VALUES(66, 'Radiotherapy');

INSERT INTO public.appsubmodule
(asmid, amid, modname, varname, description, varvalue, is_all, is_strict)
VALUES(6666, 66, 'radiotherapy', 'mod', 'radiotherapy', '', false, NULL);


INSERT INTO public.auth_group
(autgid, description, subtitle, modify_id, modify_time, create_id, create_time)
VALUES(97, 'Otorisasi Modul Radioterapi', 'untuk akese radioterapi', 1, '2025-06-03 10:09:30.729', 1, '2025-06-03 10:09:30.729');

ALTER TABLE public.radio_therapy_order ADD rtt_id int NULL;

