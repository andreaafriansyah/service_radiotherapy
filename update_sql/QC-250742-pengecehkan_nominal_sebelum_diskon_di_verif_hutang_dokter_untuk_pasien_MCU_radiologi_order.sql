-- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU
--
-- Radiologi paket MCU: kolom *_orig di bill_patient_row diisi dari harga paket
-- (mcu_paket_list), bukan tarif normal, supaya Simpan di View Bill (reset ke *_orig)
-- tidak mengembalikan jasa dokter & share RS ke tarif normal.
-- Basis: fungsi aktif production Sentra Cibinong.

CREATE OR REPLACE FUNCTION public.ftaiud_radiologi_order()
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
        DELETE FROM bill_patient_row WHERE bphid = 5 AND bill_id = OLD.roid;
        RETURN NULL;
    END IF;

    IF TG_OP = 'UPDATE' THEN
        IF OLD.is_billed = 't' and NEW.is_billed = 'f' THEN
            DELETE FROM bill_patient_row WHERE bphid = 5 AND bill_id = OLD.roid;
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
        b.unit_cost,
        b.skb,
        (SELECT c.is_discharged FROM regpatient c WHERE c.regpid = NEW.regpid) AS patient_discharged,
        a.gmtid,
        (SELECT is_cito FROM radiologi_order_mst WHERE romid = NEW.romid) AS is_cito,
        a.is_gross_net,
        b.periode_id, b.hcid, b.fgid
    FROM radiologi_setup a
    LEFT JOIN radiologi_tarif b ON a.rsid = b.rsid AND b.hcid = NEW.hcid AND b.fgid = group_id_perusahaan
    WHERE a.rsid = NEW.rsid AND periode_start <= myinput_date AND b.is_active = 't' AND b.tarif_khusus > 0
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
            b.unit_cost,
            b.skb,
            (SELECT c.is_discharged FROM regpatient c WHERE c.regpid = NEW.regpid) AS patient_discharged,
            a.gmtid,
            (SELECT is_cito FROM radiologi_order_mst WHERE romid = NEW.romid) AS is_cito,
            a.is_gross_net,
            b.periode_id,
            b.hcid,
            b.fgid
        FROM radiologi_setup a
        LEFT JOIN radiologi_tarif b ON a.rsid = b.rsid AND b.hcid = NEW.hcid AND b.fgid = group_id_perusahaan
        WHERE a.rsid = NEW.rsid AND periode_start <= myinput_date AND b.is_active = 't' AND b.tarif_khusus > 0
        ORDER BY periode_start DESC LIMIT 1;

        IF NOT FOUND THEN
            RAISE EXCEPTION 'trigger_radiologi_order: TARIFF NOT FOUND. PLEASE SET IT FIRST.';
        END IF;
    END IF;
    -- end standarisasi harga total 0 berdasarkan config

    -- RAISE EXCEPTION 'Tarif : %, %, %, % ', harga_akhir, NEW.hcid, group_id_perusahaan, myinput_date;

    -- lihat apakah sudah valid ?
    SELECT INTO myis_valid is_valid FROM radiologi_order_mst WHERE romid = NEW.romid;

    -------------CUSTOM COA--------------------
    --bila coa sudah di set di radiologi_grup, maka gunakan, bila tidak ada gunakan default dari dept.coa
    SELECT INTO custom_coa a.* FROM radiologi_group a, radiologi_setup b 
    where a.rgrid=b.rgrid AND b.rsid=NEW.rsid;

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
        SELECT INTO cito_rate a.data FROM configs_rs a WHERE a.confname = 'is_cito_rad';

        harga_akhir := myrow.stdprice + (myrow.stdprice * cito_rate);
        -- RAISE EXCEPTION 'harga_akhir : %', harga_akhir;

        myrow.cost_dr := myrow.cost_dr + (myrow.cost_dr * cito_rate);
        myrow.cost_jp := myrow.cost_jp + (myrow.cost_jp * cito_rate);
        myrow.sales_bahp := myrow.sales_bahp + (myrow.sales_bahp * cito_rate);
        myrow.sales_rs := myrow.sales_rs + (myrow.sales_rs * cito_rate);
        myrow.cost_other := myrow.cost_other + (myrow.cost_other * cito_rate);
        myrow.kso := myrow.kso + (myrow.kso * cito_rate);
        
        myrow.cost_dr_orig 		:= myrow.cost_dr;
        myrow.cost_jp_orig 		:= myrow.cost_jp;
        myrow.sales_bahp_orig 	:= myrow.sales_bahp;
        myrow.sales_rs_orig 	:= myrow.sales_rs;
        myrow.cost_other_orig 	:= myrow.cost_other;
        myrow.kso_orig 			:= myrow.kso_orig;
        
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

    SELECT INTO mytester tester_id FROM radiologi_order_mst WHERE romid = NEW.romid;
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
                    AND bphid = 5 AND item_id = NEW.rsid;
                                     
            SELECT INTO mycoaid_doctor_in,mycoaid_doctor_out coaid_doctor,coaid_doctor_out FROM paket_rawat WHERE prid = myprid;

            harga_akhir 		:= 0;
            myrow.cost_dr 		:= myrow_paket.cost_dr;
            myrow.sales_rs 		:= 0;
            myrow.sales_paket	:= myrow_paket.sales_rs;
            myrow.cost_jp 		:= 0;
            myrow.sales_bahp 	:= 0;
            myrow.cost_other 	:= 0;
                    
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

            IF NEW.is_mcu = 't' THEN
                SELECT INTO mycoaid_sales_mcu, mycoaid_cost_mcu,mycoaid_doctor_mcu b.coaid, b.coaid_cost,b.coaid_doctor
                FROM department_coa b
                WHERE b.did = 16 AND b.mytype = 'mcu';

                SELECT INTO mykel c.tarif, c.cost_dr, c.sales_rs, c.cost_jp -- ADD ihsan cost_jp
                FROM mcu_pasien a
                JOIN mcu_paket_d b ON b.mpid = a.mpid AND b.mmid = -2
                JOIN mcu_paket_list c ON c.mpdid = b.mpdid AND c.rsid = OLD.rsid
                WHERE a.regpid = NEW.regpid;

                IF NOT FOUND THEN
                    mykel.tarif := 0;
                    mykel.cost_dr := 0;
                END IF;

                mycoaid := NULL;
                harga_akhir := 0;
                myrow.cost_dr := mykel.cost_dr;
--                myrow.sales_rs := mykel.sales_rs;
                myrow.sales_rs := mykel.sales_rs + mykel.cost_jp; -- ADD ihsan cost_jp
                myrow.cost_jp := mykel.cost_jp; -- ADD ihsan cost_jp
                -- myrow.cost_jp := 0; -- ADD ihsan cost_jp
                myrow.sales_bahp := 0;
                myrow.cost_other := 0;
                myrow.sales_paket := 0;
                my_is_paket := 't';
                myskb := 0;

                IF OLD.persentase_pengurang_tarif > 0 THEN
                    myrow.cost_dr := 0;
                END IF;

                -- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] START
                -- *_orig ikut harga paket, kalau tidak Simpan View Bill (reset ke *_orig) kembali ke tarif normal
                myrow.cost_dr_orig    := myrow.cost_dr;
                myrow.sales_rs_orig   := myrow.sales_rs;
                myrow.cost_jp_orig    := myrow.cost_jp;
                myrow.sales_bahp_orig := 0;
                myrow.cost_other_orig := 0;
                -- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] END
            END IF;
            
            -- cek sudah ada atau belu, kalau sudah ada jangan di insert lagi
            SELECT INTO mycekbprid COUNT(bprid) FROM bill_patient_row WHERE bphid = 5 AND bill_id = NEW.roid;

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
                    periode_id, coaid_mcu_sales, coaid_mcu_cost, sales_paket, coaid_paket_sales, coaid_paket_cost,coaid_doctor,coaid_doctor_mcu,coaid_doctor_paket, unit_cost)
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
                    mycoaid, mycoaid_cost, mycoaid_provision, NEW.regpid, 5, NEW.roid,
                    NEW.tester_id, harga_akhir, 1, diskon, harga_akhir, myrow.jenis_periksa,
                    NEW.modify_id, NEW.create_id, NEW.tgl_order, NEW.rsid, my_is_paket, NEW.mpaid, myrow.is_gross_net,
                    mycoaid_cost_jp, mycoaid_sales_bahp, mycoaid_cost_other,
                    myrow.periode_id, mycoaid_sales_mcu, mycoaid_cost_mcu, myrow.sales_paket, mycoaid_paket_sales, mycoaid_paket_cost,mycoaid_doctor,mycoaid_doctor_mcu,mycoaid_doctor_paket, myrow.unit_cost);
            END IF;
            
        ELSIF NEW.rsid <> OLD.rsid OR OLD.tester_id <> NEW.tester_id THEN
        
            IF OLD.is_mcu = 't' THEN
                SELECT INTO mykel c.tarif, c.cost_dr, c.sales_rs, c.cost_jp -- ADD ihsan cost_jp
                FROM mcu_pasien a
                JOIN mcu_paket_d b ON b.mpid = a.mpid AND b.mmid = -2
                JOIN mcu_paket_list c ON c.mpdid = b.mpdid AND c.rsid = OLD.rsid
                WHERE a.regpid = NEW.regpid;

                IF NOT FOUND THEN
                    mykel.tarif := 0;
                    mykel.cost_dr := 0;
                END IF;

                mycoaid := NULL;
                harga_akhir := 0;
                myrow.cost_dr := mykel.cost_dr;
--                myrow.sales_rs := mykel.sales_rs;
                myrow.sales_rs := mykel.sales_rs + mykel.cost_jp; -- ADD ihsan cost_jp
                myrow.cost_jp := mykel.cost_jp; -- ADD ihsan cost_jp
                -- myrow.cost_jp := 0; -- ADD ihsan cost_jp
                myrow.sales_bahp := 0;
                myrow.cost_other := 0;
                myrow.sales_paket := 0;
                my_is_paket := 't';
                myskb := 0;

                IF OLD.persentase_pengurang_tarif > 0 THEN
                    myrow.cost_dr := 0;
                END IF;

                -- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] START
                -- *_orig ikut harga paket, kalau tidak Simpan View Bill (reset ke *_orig) kembali ke tarif normal
                myrow.cost_dr_orig    := myrow.cost_dr;
                myrow.sales_rs_orig   := myrow.sales_rs;
                myrow.cost_jp_orig    := myrow.cost_jp;
                myrow.sales_bahp_orig := 0;
                myrow.cost_other_orig := 0;
                -- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] END
            END IF;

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
                sales_paket		  = myrow.sales_paket, 
                coaid_paket_sales = mycoaid_paket_sales, 
                coaid_paket_cost  = mycoaid_paket_cost,
                coaid_doctor  = mycoaid_doctor,
                coaid_doctor_paket = mycoaid_doctor_paket,
                unit_cost = myrow.unit_cost
            WHERE bphid = 5 AND bill_id = OLD.roid AND bpid IS NULL;
        ELSIF NEW.is_cito <> OLD.is_cito THEN
            -- RAISE EXCEPTION 'masuk 3';
            IF OLD.is_mcu <> 't' THEN
                -- RAISE EXCEPTION 'harga_akhir : %, cost_dr : %, sales_rs : %', harga_akhir, myrow.cost_dr, myrow.sales_rs;
                UPDATE bill_patient_row
                SET cost_dr    		= myrow.cost_dr,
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
                    sales_paket		  = myrow.sales_paket, 
                    coaid_paket_sales = mycoaid_paket_sales, 
                    coaid_paket_cost  = mycoaid_paket_cost,
                    coaid_doctor  = mycoaid_doctor,
                    coaid_doctor_paket = mycoaid_doctor_paket,
                    unit_cost = myrow.unit_cost
                WHERE bphid = 5 AND bill_id = OLD.roid AND bpid IS NULL;
            END IF;
        ELSE
            
            IF OLD.is_mcu = 't' THEN
                -- RAISE EXCEPTION 'masuk 4.1';
                SELECT INTO mykel c.tarif, c.cost_dr, c.sales_rs, c.cost_jp -- ADD ihsan cost_jp
                FROM mcu_pasien a
                JOIN mcu_paket_d b ON b.mpid = a.mpid AND b.mmid = -2
                JOIN mcu_paket_list c ON c.mpdid = b.mpdid AND c.rsid = OLD.rsid
                WHERE a.regpid = OLD.regpid;

                IF NOT FOUND THEN
                    mykel.tarif := 0;
                    mykel.cost_dr := 0;
                END IF;

                harga_akhir := 0;
                myrow.cost_dr := mykel.cost_dr;
--                myrow.sales_rs := mykel.sales_rs;
                myrow.sales_rs := mykel.sales_rs + mykel.cost_jp; -- ADD ihsan cost_jp
                myrow.cost_jp := mykel.cost_jp; -- ADD ihsan cost_jp
                -- myrow.cost_jp := 0; -- ADD ihsan cost_jp
                myrow.sales_bahp := 0;
                myrow.cost_other := 0;
                myrow.sales_paket := 0;
                myskb := 0;

                IF NEW.persentase_pengurang_tarif > 0 THEN
                    myrow.cost_dr := 0;
                END IF;

                -- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] START
                myrow.cost_dr_orig    := myrow.cost_dr;
                myrow.sales_rs_orig   := myrow.sales_rs;
                myrow.cost_jp_orig    := myrow.cost_jp;
                myrow.sales_bahp_orig := 0;
                myrow.cost_other_orig := 0;
                -- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] END

                -- RAISE EXCEPTION 'masuk 4.2 : cost_dr: %, sales_rs: %', myrow.cost_dr, myrow.sales_rs;
                UPDATE bill_patient_row
                SET amount          = harga_akhir,
                    real_amount     = harga_akhir,
                    potongan        = 0,
                    cost_dr         = myrow.cost_dr,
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
                    discount        = 0,
                    bill_type       = 'n',
                    skb_amount      = myskb,
                    modify_time     = NOW(),
                    modify_id       = NEW.modify_id,
                    is_gross_net    = myrow.is_gross_net,
                    periode_id      = myrow.periode_id,
                    sales_paket		  = myrow.sales_paket, 
                    coaid_paket_sales = mycoaid_paket_sales, 
                    coaid_paket_cost  = mycoaid_paket_cost,
                    coaid_doctor  = mycoaid_doctor,
                    coaid_doctor_paket = mycoaid_doctor_paket,
                    unit_cost = myrow.unit_cost
                WHERE bphid = 5 AND bill_id = OLD.roid AND bpid IS NULL;
            ELSE -- add icep
            
                -- RAISE EXCEPTION 'masuk 4.3, cost_dr : %, sales_rs : %', myrow.cost_dr, myrow.sales_rs;
                IF OLD.is_billed = 't' and old.hcid=new.hcid THEN -- kalo sudah di bayar, update cost_dr sama sales_rs nya ja
                    -- RAISE EXCEPTION 'Tindakan sudah di bayar';
                    -- cek sudah simpan bill atau belum
                    SELECT INTO mydatabill * FROM bill_patient_row WHERE bphid = 5 AND bill_id = OLD.roid;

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
                        SET cost_dr    		= mycost_dr,
                            cost_dr_orig    = myrow.cost_dr_orig,
                            sales_rs        = mysales_rs,
                            sales_rs_orig   = myrow.sales_rs_orig,
                            modify_time     = NOW(),
                            modify_id       = NEW.modify_id,
                            unit_cost = myrow.unit_cost
                        WHERE bphid = 5 AND bill_id = OLD.roid;
                    END IF;
                   
                else
                    --RAISE INFO 'ubah semua ...';
                    UPDATE bill_patient_row
                    SET cost_dr		    = myrow.cost_dr,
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
                        sales_paket		  = myrow.sales_paket, 
                        coaid_paket_sales = mycoaid_paket_sales, 
                        coaid_paket_cost  = mycoaid_paket_cost,
                        coaid_doctor  = mycoaid_doctor,
                        coaid_doctor_paket = coaid_doctor_paket,
                        unit_cost = myrow.unit_cost
                    WHERE bphid = 5 AND bill_id = OLD.roid AND bpid IS NULL;
                END IF;
            END IF;
            -- RAISE EXCEPTION 'masuk 4.4, cost_dr : %, sales_rs : %, roid : %, old.bill : %, NEW.bill: %', myrow.cost_dr, myrow.sales_rs, OLD.roid, OLD.is_billed, NEW.is_billed;
        END IF;
    ELSE
        -- RAISE EXCEPTION 'masuk 5';
        -- kalo sudah valid langsung buat bill
        IF myis_valid = 't' THEN
            IF NEW.is_mcu IS NULL OR NEW.is_mcu = 'f' THEN
                
            ELSE
                SELECT INTO mycoaid_sales_mcu, mycoaid_cost_mcu,mycoaid_doctor_mcu b.coaid, b.coaid_cost,b.coaid_doctor
                FROM department_coa b
                WHERE b.did = 16 AND b.mytype = 'mcu';

                SELECT INTO mykel c.tarif, c.cost_dr, c.sales_rs, c.cost_jp -- ADD ihsan cost_jp
                FROM mcu_pasien a
                JOIN mcu_paket_d b ON b.mpid = a.mpid AND b.mmid = -2
                JOIN mcu_paket_list c ON c.mpdid = b.mpdid AND c.rsid = NEW.rsid
                WHERE a.regpid = NEW.regpid;

                harga_akhir := 0;
                myrow.cost_dr := mykel.cost_dr;
--                myrow.sales_rs := mykel.sales_rs;
                myrow.sales_rs := mykel.sales_rs + mykel.cost_jp; -- ADD ihsan cost_jp
                myrow.cost_jp := mykel.cost_jp; -- ADD ihsan cost_jp
                -- myrow.cost_jp := 0; -- ADD ihsan cost_jp
                myrow.sales_bahp := 0;
                myrow.cost_other := 0;
                my_is_paket := 't';
                myskb := 0;
                -- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] START
                myrow.cost_dr_orig    := myrow.cost_dr;
                myrow.sales_rs_orig   := myrow.sales_rs;
                myrow.cost_jp_orig    := myrow.cost_jp;
                myrow.sales_bahp_orig := 0;
                myrow.cost_other_orig := 0;
                -- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] END
            END IF;

            IF NEW.tester_id IS NULL THEN
                SELECT INTO mytester tester_id FROM radiologi_order_mst WHERE romid = NEW.romid;
                NEW.tester_id := mytester;
            END IF;

            -- RAISE EXCEPTION 'doctor_id = %, romid = %', NEW.tester_id, NEW.romid;

            -- cek sudah ada atau belu, kalau sudah ada jangan di insert lagi
            SELECT INTO mycekbprid COUNT(bprid) FROM bill_patient_row WHERE bphid = 5 AND bill_id = NEW.roid;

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
                    periode_id, coaid_mcu_sales, coaid_mcu_cost, sales_paket, coaid_paket_sales, coaid_paket_cost,coaid_doctor,coaid_doctor_mcu,coaid_doctor_paket, unit_cost)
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
                    mycoaid, mycoaid_cost, mycoaid_provision, NEW.regpid, 5,
                    NEW.roid, NEW.tester_id, harga_akhir, 1, diskon, harga_akhir, myrow.jenis_periksa,
                    NEW.modify_id, NEW.create_id, NEW.tgl_order, NEW.rsid, NEW.mpaid,
                    myrow.is_gross_net, mycoaid_cost_jp, mycoaid_sales_bahp, mycoaid_cost_other,
                    myrow.periode_id, mycoaid_sales_mcu, mycoaid_cost_mcu, myrow.sales_paket, mycoaid_paket_sales, mycoaid_paket_cost,mycoaid_doctor,mycoaid_doctor_mcu,mycoaid_doctor_paket, myrow.unit_cost);
            END IF;
        END IF;
    END IF;

    RETURN NEW;
END;

$function$
