DECLARE
  custom_coa RECORD;
  mykel RECORD;
  myrow RECORD;
  mylist_coa RECORD;
  myregpid INTEGER;
  myhcid INTEGER;
  mydoctor_id INTEGER;
  myifirm_id regpatient.ifirm_id%TYPE;
  odate laboratory_order_chem.order_date%TYPE;
  harga_akhir laboratory_tarif.tarif%TYPE;
  cito_rp laboratory_tarif.tarif%TYPE;
  cito_rate NUMERIC(10,2) := 0.25; -- persen kenaikan akibat cito
  myis_valid laboratory_order_chem.is_valid%TYPE;
  
  -- SKB
  myuse_skb BOOLEAN;
  myskb NUMERIC := 0;
  
  diskon NUMERIC := 0;
  req_hcid INTEGER;
  ur_myhcid INTEGER;
  ur_req_hcid INTEGER;
  is_dijaminnya boolean;
  confignya configs_rs.data%TYPE;  
  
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

  is_askes BOOLEAN;
  is_inpatient BOOLEAN;
  my_is_paket bill_patient_row.is_paket%TYPE;
  myfgid INTEGER;
  
  myinput_date TIMESTAMP;
  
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
  userdb VARCHAR;    
BEGIN

	SELECT INTO userdb current_user;
    
    IF userdb = 'sysmex' THEN 
       RETURN NEW;
    END IF;

    IF TG_OP = 'DELETE' THEN
      DELETE FROM bill_patient_row 
      WHERE bphid=4 AND bill_id=OLD.lodid;
      RETURN NULL;
    END IF;

    IF TG_OP = 'UPDATE' THEN
    IF OLD.is_billed = 't' AND NEW.is_billed = 'f' THEN
            DELETE FROM bill_patient_row 
            WHERE bphid=4 AND bill_id=NEW.lodid;
            RETURN NEW;
        END IF;
    END IF;
    
    -- kalau cuma detail dari pemeriksaan ngga perlu di tagih, kan dah ada kepalanya
    IF NEW.lpid_parent IS NOT NULL THEN 
       RETURN NEW;
    END IF;
    
    /*IF NEW.is_finished IS NOT TRUE AND OLD.is_finished IS TRUE THEN
    	RETURN NEW;
    END IF;*/

    SELECT INTO myregpid, mydoctor_id, odate, myifirm_id, is_inpatient,req_hcid, myinput_date,mydept
        a.regpid, a.tester_id, a.order_date, b.ifirm_id, b.is_inpatient, b.req_hcid, a.order_date,b.current_dept_nr
    FROM laboratory_order_chem a,regpatient b 
    WHERE a.regpid=b.regpid 
      AND a.locid=NEW.locid;
    
    SELECT INTO myinput_date get_tanggal_periode_tarif(myregpid, myinput_date);

    --nentuin fgid
    IF myifirm_id IS NULL THEN 
      is_dijaminnya := FALSE;
      myfgid := 1;
    ELSE
      is_dijaminnya := TRUE;
      SELECT INTO myfgid b.fgid
      FROM regpatient a, insurance_firm b
      WHERE a.ifirm_id = b.ifirm_id AND a.regpid=myregpid;
      
      IF myfgid IS NULL THEN
      myfgid := 1;
      END IF;
    END IF;
        
    --nyari hcidnya
    SELECT INTO myhcid a.hcid FROM laboratory_order_chem a WHERE a.locid = NEW.locid;    
    IF NOT FOUND THEN 
    myhcid := 0;    
    END IF;

    -- RAISE EXCEPTION 'hcid : %',myhcid;
    
    myuse_skb = is_use_skb(myregpid);
    
    -- FT-183486-TC69398-CR_2157_-_Lembar_Rotasi_Dokumen_Laporan_Pendapatan 
    --nentuin tarif
    SELECT INTO myrow 
        d.lpname, 
        b.cost_dr, b.cost_jp, b.sales_bahp, b.cost_other, b.sales_rs, b.skb,  b.kso,
        
        b.cost_dr as cost_dr_orig,
        b.cost_jp as cost_jp_orig,
        b.sales_bahp as sales_bahp_orig,
        b.cost_other as cost_other_orig,
        b.sales_rs as sales_rs_orig,
        b.kso as kso_orig,
        0 as sales_paket,
        b.unit_cost,
        d.coaid,d.coaid_inpatient,d.coaid_provision,
        (CASE WHEN is_inpatient IS TRUE THEN d.coaid_cost_inpatient ELSE d.coaid_cost END) as coaid_cost,
        (coalesce(b.cost_dr,0)+coalesce(b.sales_rs,0)) AS tarif,
        (SELECT status FROM laboratory_order_chem WHERE locid=NEW.locid) AS is_cito, d.is_gross_net ,
        b.periode_id, b.hcid, b.fgid
    FROM laboratory_tarif b, laboratory_param d 
    WHERE b.lpid=d.lpid AND d.lpid= NEW.lpid 
          AND b.hcid=myhcid AND b.fgid = myfgid 
        AND periode_start <= myinput_date AND b.is_active ='t' AND tarif > 0 
  ORDER BY periode_start DESC 
    LIMIT 1;

	--RAISE EXCEPTION 'locid = %, lpid = %, myhcid = %, fgid = %, periode = %',NEW.locid,NEW.lpid,myhcid,myfgid,myinput_date;

    IF NOT FOUND OR myrow.tarif = 0 THEN
    
      --kalau fgidnya 1 ga bs insert
      IF myfgid = 1 AND NEW.is_mcu = 'f' THEN         
         RAISE EXCEPTION '<script language="javascript">alert("Belum memiliki harga standar sesuai kelasnya. Cek Master Data.");history.go(-1);</script>';
      ELSE      
         
         IF NEW.lpid = 323 THEN -- PAP SMEAR : JUST FOR KEDOYA
            -- empty for not execution filter price
         ELSE
            --cek config setting true false
            SELECT INTO confignya data 
            FROM configs_rs a where a.confname = 'rad_tanpa_standarisasi';
            --jika config ga ada
            IF confignya IS NULL OR confignya = '' THEN
               RAISE EXCEPTION '<script language="javascript">alert("Settingan general setup config lab null, cek tarif gagal");history.go(-1);</script>';
            END IF;  
        
            IF confignya = 't' AND confignya = 'f' THEN
               RAISE EXCEPTION '<script language="javascript">alert("Settingan general setup config lab bukan f / t, cek tarif gagal");history.go(-1);</script>';
            END IF;
                
            --jika config false dan dijamin maka standarkan
            --RAISE EXCEPTION 'confignya = % , myifirm_id = %', confignya,myifirm_id;
            IF confignya='f' AND myifirm_id IS NOT NULL THEN
               myfgid := 1;
               is_dijaminnya := FALSE;
          
                -- FT-183486-TC69398-CR_2157_-_Lembar_Rotasi_Dokumen_Laporan_Pendapatan 
               --nentuin tarif standar
               SELECT INTO myrow 
                      d.lpname, 
                      b.cost_dr, b.cost_jp, b.sales_bahp, b.cost_other, b.sales_rs, b.skb, b.kso,
                      b.cost_dr as cost_dr_orig,
                      b.cost_jp as cost_jp_orig,
                      b.sales_bahp as sales_bahp_orig,
                      b.cost_other as cost_other_orig,
                      b.sales_rs as sales_rs_orig,
                      b.kso as kso_orig,
                      0 as sales_paket,
                      b.unit_cost,
                      d.coaid,d.coaid_inpatient,d.coaid_provision,
                      (CASE WHEN is_inpatient IS TRUE THEN d.coaid_cost_inpatient ELSE d.coaid_cost END) as  coaid_cost,
                      (coalesce(b.cost_dr,0)+coalesce(b.sales_rs,0)) AS tarif,
                      (SELECT status FROM laboratory_order_chem WHERE locid=NEW.locid) AS is_cito, d.is_gross_net ,
                b.periode_id, b.hcid, b.fgid
               FROM laboratory_tarif b,laboratory_param d
               WHERE b.lpid=d.lpid AND d.lpid= NEW.lpid 
                     AND b.hcid=myhcid AND b.fgid = myfgid
                     AND periode_start <= myinput_date AND b.is_active ='t' AND tarif > 0 
               ORDER BY periode_start DESC 
               LIMIT 1;
               
               IF NOT FOUND OR myrow.tarif = 0 THEN
                  RAISE EXCEPTION '<script language="javascript">alert("Belum memiliki harga standar sesuai kelasnya. Cek Master Data.");history.go(-1);</script>';
               END IF;          
            ELSE
               IF NEW.is_mcu = 'f' THEN
                  RAISE EXCEPTION 'tes';--'<script language="javascript">alert("Tidak dijamin dan tidak ada harga standar. Cek Master Data.");history.go(-1);</script>';
               END IF;
            END IF;
         END IF;
      END IF;
      
    END IF;  
    
    -- TARIF ASKES : dadan
    IF myuse_skb = 't' THEN
      myskb = myrow.skb;
    ELSE
    myskb = 0;
    END IF;

    -- harga akhir disesuaikan dengan harga rujukan, krn bisa dirubah-rubah
    --IF NEW.harga_rujukan IS NULL OR NEW.harga_rujukan <= 0 OR is_askes = true THEN
    IF NEW.kode_supp IS NULL THEN
      harga_akhir := myrow.tarif;
      NEW.harga_rujukan := myrow.tarif;
    ELSE
      harga_akhir := NEW.harga_rujukan;
    END IF;

    IF NEW.is_cito = 't' THEN
      SELECT INTO cito_rate a.data FROM configs_rs a WHERE a.confname='is_cito_lab';
      
      harga_akhir := harga_akhir + (harga_akhir * cito_rate);
      
      myrow.cost_dr := myrow.cost_dr + (myrow.cost_dr * cito_rate);
      myrow.cost_jp := myrow.cost_jp + (myrow.cost_jp * cito_rate);
      myrow.sales_bahp := myrow.sales_bahp + (myrow.sales_bahp * cito_rate);
      myrow.sales_rs := myrow.sales_rs + (myrow.sales_rs * cito_rate);
      myrow.cost_other := myrow.cost_other + (myrow.cost_other * cito_rate);

      myrow.kso := myrow.kso + (myrow.kso * cito_rate);
      
      myrow.cost_dr_orig := myrow.cost_dr_orig + (myrow.cost_dr_orig * cito_rate);
      myrow.cost_jp_orig := myrow.cost_jp_orig + (myrow.cost_jp_orig * cito_rate);
      myrow.sales_bahp_orig := myrow.sales_bahp_orig + (myrow.sales_bahp_orig * cito_rate);
      myrow.sales_rs_orig := myrow.sales_rs_orig + (myrow.sales_rs_orig * cito_rate);
      myrow.cost_other_orig := myrow.cost_other_orig + (myrow.cost_other_orig * cito_rate);
      myrow.kso_orig := myrow.kso_orig + (myrow.kso_orig * cito_rate);
      
      myrow.lpname := myrow.lpname || '[CITO]';
    ELSIF NEW.is_cito = 'f' THEN
      myrow.lpname := replace(myrow.lpname,'[CITO]','.');
    END IF;
        
    --lihat apakah sudah valid ?
    SELECT INTO myis_valid is_valid FROM laboratory_order_chem WHERE locid=NEW.locid;

        -------------CUSTOM COA--------------------
    --bila coa sudah di set di radiologi_grup, maka gunakan, bila tidak ada gunakan default dari dept.coa
    SELECT INTO custom_coa a.* FROM lab_paramgroup a, laboratory_param b 
    where a.lpgid=b.lpgid AND b.lpid=NEW.lpid;

    IF COALESCE(custom_coa.coaid,0) <> 0 THEN --ada custom COA
      IF COALESCE(is_inpatient, 'f') = 't' OR mydept = 18 THEN ---inap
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
      --coa sales coa cost inpatient beda dgn outpatient
      IF is_inpatient = 't' OR mydept = 18 THEN      
          SELECT INTO mylist_coa * FROM department_coa WHERE did=15 AND mytype = 'treatment_in';
          mycoaid := mylist_coa.coaid;
          mycoaid_cost := mylist_coa.coaid_cost;
          mycoaid_provision := mylist_coa.coaid_provision;
          mycoaid_doctor := mylist_coa.coaid_doctor;
          
          SELECT INTO mycoaid_cost_jp coaid FROM department_coa WHERE did = 15 AND mytype='jp_in';
          SELECT INTO mycoaid_sales_bahp coaid FROM department_coa WHERE did = 15 AND mytype='bahp_in';
          SELECT INTO mycoaid_cost_other coaid FROM department_coa WHERE did = 15 AND mytype='other_in';
      ELSE    
          SELECT INTO mylist_coa * FROM department_coa WHERE did=15 AND mytype = 'treatment_out';          
          mycoaid := mylist_coa.coaid;
          mycoaid_cost := mylist_coa.coaid_cost;
          mycoaid_provision := mylist_coa.coaid_provision;    
          mycoaid_doctor := mylist_coa.coaid_doctor;    
          
          SELECT INTO mycoaid_cost_jp coaid FROM department_coa WHERE did = 15 AND mytype='jp_out';
          SELECT INTO mycoaid_sales_bahp coaid FROM department_coa WHERE did = 15 AND mytype='bahp_out';
          SELECT INTO mycoaid_cost_other coaid FROM department_coa WHERE did = 15 AND mytype='other_out';
      END IF;

    END IF;    
    
    /*
    IF NEW.is_mcu = 't' THEN        
        -- untuk MCU, COA nya diambil dari master data department MCU   
        SELECT INTO mycoaid coaid FROM department_coa WHERE mytype = 'treatment_out' AND did = 27;
        SELECT INTO mycoaid_cost coaid_cost FROM department_coa WHERE mytype = 'treatment_out' AND did = 27;   
        SELECT INTO mycoaid_provision coaid_provision FROM department_coa WHERE mytype = 'treatment_out' AND did = 27;
        
        SELECT INTO mycoaid_cost_jp coaid FROM department_coa WHERE did = 27 AND mytype='jp_out';
        SELECT INTO mycoaid_sales_bahp coaid FROM department_coa WHERE did = 27 AND mytype='bahp_out';
        SELECT INTO mycoaid_cost_other coaid FROM department_coa WHERE did = 27 AND mytype='other_out';
    END IF;
    */

    my_is_paket = 'f';

    -- kondisi kalau paket rawat
    IF COALESCE(NEW.ppid) > 0 THEN
        -- cek paketnya masih ada atau udah di hapus
        SELECT INTO myppid, myprid ppid, prid FROM paket_pasien WHERE regpid = myregpid AND ppid = NEW.ppid;
                
        IF COALESCE(myppid) > 0 THEN
            NEW.mpaid = myppid;
            my_is_paket := 't';
                  
            SELECT INTO myrow_paket *
            FROM paket_rawat_detail
            WHERE prid = myprid AND hcid = myrow.hcid AND fgid = myrow.fgid 
                    AND bphid = 4 AND item_id = NEW.lpid;
            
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
            IF is_inpatient='t' THEN
                mycoaid_doctor_paket := mycoaid_doctor_in;
            ELSE
                mycoaid_doctor_paket := mycoaid_doctor_out;
            END IF;
        END IF;
    END IF;
    
    IF TG_OP = 'INSERT' THEN
      --kalo sudah valid langsung buat bill--
      IF myis_valid = 't' THEN
        IF NEW.is_mcu IS NULL OR NEW.is_mcu = 'f' THEN
        ELSE  
          SELECT INTO mycoaid_sales_mcu, mycoaid_cost_mcu, mycoaid_doctor_mcu b.coaid, b.coaid_cost, b.coaid_doctor
          FROM department_coa b
          WHERE b.did =15 AND b.mytype='mcu';
                    
          SELECT INTO mykel c.tarif, c.cost_dr, c.sales_rs,c.kso, c.cost_jp -- ADD ihsan cost_jp
          FROM mcu_pasien a
               JOIN mcu_paket_d b ON b.mpid=a.mpid AND b.mmid= -1
               JOIN mcu_paket_list c ON c.mpdid=b.mpdid AND c.lpid=NEW.lpid
          WHERE a.regpid=(SELECT x.regpid FROM laboratory_order_chem x WHERE x.locid=NEW.locid);
          
          harga_akhir = 0;
                
          myrow.cost_dr = mykel.cost_dr;
--          myrow.sales_rs = mykel.sales_rs;
          myrow.sales_rs = mykel.sales_rs + mykel.cost_jp; -- ADD ihsan cost_jp
          myrow.sales_bahp = 0;
          -- myrow.cost_jp = 0; -- ADD ihsan cost_jp
          myrow.cost_jp = mykel.cost_jp; -- ADD ihsan cost_jp
          myrow.cost_other = 0;
          myrow.sales_paket := 0;
          myrow.kso = mykel.kso;
          my_is_paket = 't';
          myskb = 0;
          
          IF NEW.persentase_pengurang_tarif > 0 THEN
             myrow.cost_dr := 0; 
          END IF;
        END IF;


        -- FT-183486-TC69398-CR_2157_-_Lembar_Rotasi_Dokumen_Laporan_Pendapatan 
        INSERT INTO bill_patient_row (is_paket
            , cost_dr ,cost_dr_orig
            ,cost_jp, cost_jp_orig
            ,sales_rs, sales_rs_orig
            ,cost_other, cost_other_orig
            ,skb_amount,ifirm_id,fgid,is_dijamin
            ,coaid, coaid_cost, coaid_charges, regpid, bphid
            ,bill_id, doctor_id, amount, real_amount,numcount, discount
            ,description, modify_id, create_id, input_date, base_id,ppid, kso, kso_orig, is_gross_net
            ,sales_bahp,sales_bahp_orig, coaid_cost_jp, coaid_sales_bahp, coaid_cost_other
            ,periode_id, coaid_mcu_sales, coaid_mcu_cost, sales_paket, coaid_paket_sales, coaid_paket_cost,coaid_doctor,coaid_doctor_mcu,coaid_doctor_paket, unit_cost)
        VALUES (my_is_paket
            ,myrow.cost_dr, myrow.cost_dr_orig
            ,myrow.cost_jp, myrow.cost_jp_orig
            ,myrow.sales_rs, myrow.sales_rs_orig
            ,myrow.cost_other, myrow.cost_other_orig
            ,myskb,myifirm_id,myfgid,is_dijaminnya
            ,mycoaid, mycoaid_cost, mycoaid_provision, myregpid, 4
            ,NEW.lodid, mydoctor_id, harga_akhir, harga_akhir, 1, diskon
            ,myrow.lpname, NEW.modify_id, NEW.create_id, odate, NEW.lpid,NEW.mpaid, myrow.kso, myrow.kso_orig, myrow.is_gross_net
            ,myrow.sales_bahp, myrow.sales_bahp_orig, mycoaid_cost_jp, mycoaid_sales_bahp, mycoaid_cost_other
            ,myrow.periode_id,mycoaid_sales_mcu, mycoaid_cost_mcu, myrow.sales_paket, mycoaid_paket_sales, mycoaid_paket_cost,mycoaid_doctor,mycoaid_doctor_mcu,mycoaid_doctor_paket, myrow.unit_cost);
      END IF;
    END IF;
    
    IF TG_OP = 'UPDATE' THEN   
             
      IF NEW.is_mcu = 't' THEN         
          
         SELECT INTO mycoaid_sales_mcu, mycoaid_cost_mcu, mycoaid_doctor_mcu b.coaid, b.coaid_cost,b.coaid_doctor
          FROM department_coa b
          WHERE b.did =15 AND b.mytype='mcu';
              
         SELECT INTO mykel c.tarif, c.cost_dr, c.sales_rs,c.kso, c.cost_jp -- ADD ihsan cost_jp
         FROM mcu_pasien a
              JOIN mcu_paket_d b ON b.mpid=a.mpid AND b.mmid=-1
              JOIN mcu_paket_list c ON c.mpdid=b.mpdid AND c.lpid=NEW.lpid
         WHERE a.regpid=(SELECT x.regpid FROM laboratory_order_chem x WHERE x.locid=NEW.locid);
             
         IF NOT FOUND THEN
            mykel.tarif = 0;
            mykel.cost_dr = 0;
         END IF; 
             
         mycoaid = NULL;
         harga_akhir = 0;
         myrow.cost_dr = mykel.cost_dr;
--         myrow.sales_rs = mykel.sales_rs;
          myrow.sales_rs = mykel.sales_rs + mykel.cost_jp; -- ADD ihsan cost_jp
         -- myrow.cost_jp = 0; -- ADD ihsan cost_jp
         myrow.cost_jp = mykel.cost_jp; -- ADD ihsan cost_jp
         myrow.sales_bahp = 0;
         myrow.cost_other = 0;
         myrow.sales_paket  := 0;
         myrow.kso = mykel.kso;
         my_is_paket = 't';
         myskb = 0;
             
         IF OLD.persentase_pengurang_tarif > 0 THEN
            harga_akhir := harga_akhir - ((OLD.persentase_pengurang_tarif/100) * harga_akhir);
            myrow.cost_dr := 0;
            myrow.sales_rs = harga_akhir;              
         END IF;             
      END IF;    
          
      -- sudah buat bill ?
      IF ((OLD.is_billed='f' OR OLD.is_billed IS NULL) AND NEW.is_billed IS TRUE) THEN 
        IF NEW.is_bill is TRUE THEN
                
        --update ERIK
          IF my_is_paket IS NULL THEN my_is_paket := 'f'; END IF;
        --end update

        
            -- FT-183486-TC69398-CR_2157_-_Lembar_Rotasi_Dokumen_Laporan_Pendapatan         
          INSERT INTO bill_patient_row (is_paket
              ,cost_dr, cost_dr_orig
              ,cost_jp, cost_jp_orig
              ,sales_rs, sales_rs_orig
              ,cost_other, cost_other_orig
              ,skb_amount,ifirm_id,fgid,is_dijamin
              ,coaid, coaid_cost, coaid_charges, regpid, bphid
              ,bill_id, doctor_id, amount, real_amount,numcount, discount
              ,description, modify_id, create_id, input_date, base_id,ppid, kso, kso_orig,is_gross_net
               ,sales_bahp,sales_bahp_orig, coaid_cost_jp, coaid_sales_bahp, coaid_cost_other
               ,periode_id, coaid_mcu_sales, coaid_mcu_cost, sales_paket, coaid_paket_sales, coaid_paket_cost,coaid_doctor,coaid_doctor_mcu,coaid_doctor_paket,unit_cost)
          VALUES (my_is_paket
              ,myrow.cost_dr, myrow.cost_dr_orig
              ,myrow.cost_jp, myrow.cost_jp_orig
              ,myrow.sales_rs, myrow.sales_rs_orig
              ,myrow.cost_other, myrow.cost_other_orig
              ,myskb,myifirm_id,myfgid,is_dijaminnya
              ,mycoaid, mycoaid_cost, mycoaid_provision, myregpid, 4
              ,NEW.lodid, mydoctor_id, harga_akhir,harga_akhir, 1, diskon
              ,myrow.lpname, NEW.modify_id, NEW.create_id, odate, NEW.lpid,NEW.mpaid, myrow.kso, myrow.kso_orig,myrow.is_gross_net
              ,myrow.sales_bahp, myrow.sales_bahp_orig, mycoaid_cost_jp, mycoaid_sales_bahp, mycoaid_cost_other
              ,myrow.periode_id,mycoaid_sales_mcu, mycoaid_cost_mcu, myrow.sales_paket, mycoaid_paket_sales, mycoaid_paket_cost,mycoaid_doctor,mycoaid_doctor_mcu,mycoaid_doctor_paket,myrow.unit_cost);
        END IF;

      ELSIF (NEW.lpid <> OLD.lpid) or (old.modify_time+'1 seconds'::interval = NEW.modify_time) then -- update kl edit kelas doang

        -- FT-183486-TC69398-CR_2157_-_Lembar_Rotasi_Dokumen_Laporan_Pendapatan 
        UPDATE bill_patient_row 
        SET   amount=harga_akhir
              ,real_amount=harga_akhir
              ,discount=diskon
              ,cost_dr=myrow.cost_dr
              ,cost_dr_orig=myrow.cost_dr
              ,sales_rs=myrow.sales_rs
              ,sales_rs_orig=myrow.sales_rs
              ,cost_jp=myrow.cost_jp
              ,cost_jp_orig=myrow.cost_jp
              ,sales_bahp=myrow.sales_bahp
              ,sales_bahp_orig=myrow.sales_bahp
              ,cost_other=myrow.cost_other
              ,cost_other_orig=myrow.cost_other
              ,kso = myrow.kso
              ,kso_orig = myrow.kso
              ,skb_amount = myskb
              ,description=myrow.lpname
              ,modify_id=NEW.modify_id
              ,is_confirmed=false
              -- ,confirm_date=NULL
              -- ,confirm_pid=NULL 
              ,periode_id = myrow.periode_id,
              sales_paket   = myrow.sales_paket, 
              coaid_paket_sales = mycoaid_paket_sales, 
              coaid_paket_cost  = mycoaid_paket_cost,
              coaid_doctor  = mycoaid_doctor,
              coaid_doctor_paket = mycoaid_doctor_paket,
              unit_cost = myrow.unit_cost
        WHERE bphid=4 AND bill_id=OLD.lodid;
        
      ELSIF NEW.is_cito <> OLD.is_cito THEN      -- Tidak ada CITO untuk MCU
        IF OLD.is_mcu <> 't' THEN
            UPDATE bill_patient_row 
            SET cost_dr=myrow.cost_dr
                ,cost_dr_orig=myrow.cost_dr
                ,sales_rs=myrow.sales_rs
                ,sales_rs_orig=myrow.sales_rs
                ,cost_jp=myrow.cost_jp
                ,cost_jp_orig=myrow.cost_jp
                ,sales_bahp=myrow.sales_bahp
                ,sales_bahp_orig=myrow.sales_bahp
                ,cost_other=myrow.cost_other
                ,cost_other_orig=myrow.cost_other
                ,kso = myrow.kso
                ,kso_orig = myrow.kso
                ,amount=harga_akhir
                ,discount = 0
                ,potongan = 0
                ,bill_type = 'n'
                ,real_amount=harga_akhir
                ,skb_amount = myskb
                ,modify_id=NEW.modify_id
                ,description=myrow.lpname
                ,is_confirmed=false
                -- ,confirm_date=NULL
                -- ,confirm_pid=NULL 
                ,is_fix = NULL
                ,periode_id = myrow.periode_id,
                sales_paket     = myrow.sales_paket, 
                coaid_paket_sales = mycoaid_paket_sales, 
                coaid_paket_cost  = mycoaid_paket_cost,
                coaid_doctor  = mycoaid_doctor,
                coaid_doctor_paket = mycoaid_doctor_paket,
                unit_cost = myrow.unit_cost
            WHERE regpid=myregpid AND bpid IS NULL 
            AND bphid=4 AND bill_id=OLD.lodid;
      END IF;
      ELSE        
        IF NEW.is_mcu = 't' THEN
          
           /* SELECT INTO mykel c.tarif, c.cost_dr, c.sales_rs, c.kso
           FROM mcu_pasien a
                JOIN mcu_paket_d b ON b.mpid=a.mpid AND b.mmid=-1
                JOIN mcu_paket_list c ON c.mpdid=b.mpdid AND c.lpid=OLD.lpid
           WHERE a.regpid=(SELECT x.regpid FROM laboratory_order_chem x WHERE x.locid=OLD.locid);
           IF NOT FOUND THEN
                mykel.tarif = 0;
                mykel.cost_dr = 0;
           END IF;
           
           harga_akhir = 0;
           myrow.cost_dr = mykel.cost_dr;
           myrow.sales_rs = 0;
           myrow.cost_jp = 0;
           myrow.sales_bahp = 0;
           myrow.cost_other = 0;
           myrow.kso = mykel.kso; --tambahan icep
           myskb = 0;
           
           IF NEW.persentase_pengurang_tarif > 0 THEN
              myrow.cost_dr := 0;
           END IF; */
                   
            -- FT-183486-TC69398-CR_2157_-_Lembar_Rotasi_Dokumen_Laporan_Pendapatan 
            UPDATE bill_patient_row SET 
                   is_confirmed=false
                   -- ,confirm_date=NULL
                   -- ,confirm_pid=NULL 
                   , amount = harga_akhir 
                   , potongan = 0
                   ,skb_amount = 0
                    ,real_amount=harga_akhir
                   , cost_dr_orig = myrow.cost_dr, cost_dr = myrow.cost_dr 
--                   , sales_rs = myrow.sales_rs, sales_rs_orig = myrow.sales_rs 
                   , sales_rs = (myrow.sales_rs+myrow.cost_jp), sales_rs_orig = (myrow.sales_rs+myrow.cost_jp) -- ADD ihsan cost_jp
                   , cost_jp = myrow.cost_jp, cost_jp_orig = myrow.cost_jp -- ADD ihsan cost_jp
                   ,sales_bahp = myrow.sales_bahp
                   ,sales_bahp_orig = myrow.sales_bahp
                   ,kso = myrow.kso
                   ,kso_orig = myrow.kso
                   ,is_gross_net = myrow.is_gross_net
                   ,unit_cost = myrow.unit_cost
            WHERE bphid=4 AND bill_id=OLD.lodid;
        ELSE
            UPDATE bill_patient_row SET 
                   is_confirmed=false
                   -- ,confirm_date=NULL
                   --,confirm_pid=NULL 
            WHERE bphid=4 AND bill_id=OLD.lodid;        
        END IF;
      
      END IF;      

    END IF;
    --RAISE EXCEPTION 'c';
        
    RETURN NEW;
    
END;