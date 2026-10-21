-- BG-248310-TC107975-merge_untuk_diskon[AI]
-- RS      : Sentra Medika Cibinong
-- Fungsi  : faiud_bill_patient_row_v2 (basis: salinan prod 21 Okt 2026)
-- Masalah : COA diskon baris hasil merge (rajal/penunjang -> ranap) berubah ke RI setiap kali jurnal dibuat ulang,
--           karena jenis registrasi dibaca dari NEW.regpid (registrasi tujuan merge).
-- Perbaikan: COA diskon baris hasil merge mengikuti registrasi asal. Hanya 3 titik perubahan, cari tag BG-248310-TC107975-merge_untuk_diskon[AI]:
--           1. DECLARE  : variabel myis_inpatient_disc, myregpid_asal_disc
--           2. setelah "SELECT INTO myis_inpatient ..." : penentuan registrasi asal
--           3. "IF myis_inpatient IS TRUE THEN" (pemilihan COA diskon) diganti myis_inpatient_disc
--           myis_inpatient untuk COA dokter tidak diubah.
-- Prasyarat: tabel bill_patient_row_merge (BG-245873). Jika belum ada di RS lain, buang SELECT ke
--           bill_patient_row_merge di titik 2 dan langsung pakai NEW.from_regpid.
-- Jurnal lama yang sudah terlanjur RI tidak ikut terkoreksi (koreksi data terpisah).
CREATE OR REPLACE FUNCTION public.faiud_bill_patient_row_v2()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
  myrow RECORD;
  gmtrow RECORD;
  tmprow RECORD;
  myvol gl_transdetail.vol%TYPE;
  myrec RECORD;  
  newgltid gl_trans.gltid%TYPE;
  waktu TIMESTAMP;
  addtxt TEXT := '';

  mycoaid_unbill INTEGER;
  myno_reg TEXT;
  header_done boolean := 'f';
  mycoaid_tax INTEGER;
  myamount bill_patient_row.amount%TYPE;
  mycost_dr bill_patient_row.cost_dr%TYPE;

  ada_gl_trans BOOLEAN := 'f';
  
  mycoaid_provision_default INTEGER := 4416;
  -- mycoaid_discount INTEGER := 4602;
  mycoaid_discount INTEGER;

  mycoaid_doctor INTEGER;
  mycoaid_sales INTEGER;

  mydccid INTEGER;
  mynama_pasien VARCHAR;
  my_typereg boolean := 'f';
  mycoaid_mcu_header INTEGER;
  mycoaid_cost INTEGER;
  mydid INTEGER;
  mynominal_detail_mcu NUMERIC;
  mymcoaid_mcu_lainnya INTEGER;
  
  -- untuk reverse jurnal  
  mybprdate TIMESTAMP;
  myjournaldate TIMESTAMP;
  mytransdate TIMESTAMP;
  is_locked BOOLEAN;
  
  mygltid gl_trans.gltid%TYPE;
  
  myftid INTEGER;
  myis_inpatient BOOLEAN;
  -- BG-248310-TC107975-merge_untuk_diskon[AI] START
  myis_inpatient_disc BOOLEAN; -- jenis registrasi acuan COA diskon (registrasi asal jika baris hasil merge)
  myregpid_asal_disc INTEGER;
  -- BG-248310-TC107975-merge_untuk_diskon[AI] END
  desc_far TEXT;  

  -- BG-245872-TC105634-jurnal_diskon_campuran[AI] START
  mydisc_dr NUMERIC := 0;
  mydisc_rs NUMERIC := 0;
  myprov_done BOOLEAN := 'f'; -- jasa dokter (PS1-PS4) sudah dijurnal di blok provisi
  -- BG-245872-TC105634-jurnal_diskon_campuran[AI] END

  -- FIX-PPN-PAKET
  myppn_paket NUMERIC;
BEGIN

  --cari coaid unbill
  SELECT INTO mycoaid_unbill coaid FROM gl_coa WHERE default_account='MY_AR_UNBILL';
  IF NOT FOUND THEN
    RAISE EXCEPTION 'COA A/R NOT FOUND. SET IT FIRST.';
  END IF;
  
  IF TG_OP = 'DELETE' OR TG_OP = 'UPDATE' THEN
     IF TG_OP = 'DELETE' THEN
      mybprdate = OLD.input_date;
     ELSE
      mybprdate = NEW.input_date;
     END IF;
  
     SELECT INTO myjournaldate trans_date 
     FROM gl_trans 
     WHERE gttid= 3 AND reff_id= OLD.bprid 
     ORDER BY gltid DESC LIMIT 1;
     
     IF NOT FOUND OR myjournaldate IS NULL THEN
       mytransdate = now();
     ELSE       
       -- cek dulu tanggal bpr nya (untuk yang locknya dimundurin setelah ada reverse)          
         SELECT INTO is_locked is_coaid_locked(OLD.coaid, mybprdate);         
         IF is_locked IS NOT TRUE THEN          
          SELECT INTO is_locked is_coaid_locked(mycoaid_unbill, mybprdate);  
         END IF;
         IF is_locked IS TRUE THEN
             -- cek tanggal jurnalnya
             SELECT INTO is_locked is_coaid_locked(OLD.coaid, myjournaldate);         
             IF is_locked IS NOT TRUE THEN          
                SELECT INTO is_locked is_coaid_locked(mycoaid_unbill, myjournaldate);  
             END IF;
             IF is_locked IS TRUE OR TG_OP = 'DELETE' THEN
                mytransdate = now();
             ELSE  
                mytransdate = myjournaldate;
             END IF;    
         ELSE
          mytransdate = mybprdate;
         END IF;
     END IF;          
  ELSE -- INSERT    
     -- tanggal jurnal untuk insert sama dengan tgl trans nya
     -- mytransdate = NEW.input_date;       
     SELECT INTO is_locked is_coaid_locked(NEW.coaid, NEW.input_date);          
     IF is_locked IS NOT TRUE THEN          
        SELECT INTO is_locked is_coaid_locked(mycoaid_unbill, NEW.input_date);  
     END IF;
     IF is_locked IS TRUE THEN
      mytransdate = NOW();     
     ELSE
      mytransdate = NEW.input_date;  
     END IF; 
  END IF;
  
  IF mytransdate IS NULL THEN
    mytransdate = NOW();
  END IF;
  
  IF TG_OP = 'DELETE' THEN

    IF OLD.skip_trigger='t' THEN
      RETURN NULL;
    END IF;

    IF OLD.bpid IS NOT NULL THEN      
    --RAISE EXCEPTION '%',OLD.bpid;       
     RAISE EXCEPTION '<h2>YOU CAN NOT DELETE CONFIRMED BILL tes</h2>';
    END IF;

    --reverse journal
    IF is_locked IS TRUE THEN
      PERFORM  reverse_journal_locked(3,OLD.bprid);
    ELSE
      PERFORM  reverse_journal(3,OLD.bprid);
    END IF;

    RETURN NULL;

  END IF; -- tg_op=delete

  -- periode_id harus di isi
  --IF NEW.bphid IN (2,3,42,48,13,14,4,5,8,1,7,16,29,30,40,43,9,10,11,12) AND NEW.periode_id IS NULL THEN
  IF NEW.bphid NOT IN (17, 24, 26, 31, 32, 41, 52) AND NEW.periode_id IS NULL THEN
      RAISE EXCEPTION 'PERIODE TARIF : HARAP ISI PERIODE ID UNTUK [BPHID:%] % : %', NEW.bphid, NEW.bprid, NEW.description;
  END IF;

  -- base_id harus di isi
  IF NEW.bphid NOT IN (17, 24, 52) AND NEW.base_id IS NULL THEN
      RAISE EXCEPTION 'HARAP ISI BASE_ID UNTUK [BPHID:%] % : %', NEW.bphid, NEW.bprid, NEW.description;
  END IF;
  
  IF TG_OP = 'UPDATE' THEN
    IF OLD.bpid IS NOT NULL AND (OLD.amount <> NEW.amount OR OLD.potongan <> NEW.potongan) THEN
      RAISE EXCEPTION '<h2>YOU CAN NOT UPDATE AMOUNT OF A CONFIRMED BILL</h2>';
    END IF;
  END IF;
   
  IF NEW.skip_trigger='t' THEN
    RETURN NEW;
  END IF;

  IF TG_OP = 'INSERT' THEN
    IF COALESCE(NEW.cost_dr_orig,0) <= 0 THEN
      NEW.cost_dr_orig := NEW.cost_dr;
    ELSIF COALESCE(NEW.sales_rs_orig,0) <= 0 THEN
      NEW.sales_rs_orig := NEW.sales_rs;
    END IF;
  END IF;

  --cari coaid diskon
  SELECT INTO myis_inpatient is_inpatient FROM regpatient WHERE regpid = NEW.regpid;
  -- BG-248310-TC107975-merge_untuk_diskon[AI] START
  -- baris hasil merge: COA diskon mengikuti registrasi asal, bukan registrasi tujuan merge
  -- asal = riwayat merge paling awal (bill_patient_row_merge, BG-245873), fallback ke from_regpid
  -- registrasi asal ranap atau IGD (dept 18) -> RI, selain itu -> RJ (sama dengan fau_komponen_tarif)
  myis_inpatient_disc := myis_inpatient;
  IF NEW.from_regpid IS NOT NULL THEN
    SELECT INTO myregpid_asal_disc m.regpid_asal
    FROM bill_patient_row_merge m
    WHERE m.bprid = NEW.bprid
    ORDER BY m.bprmid
    LIMIT 1;

    myregpid_asal_disc := COALESCE(myregpid_asal_disc, NEW.from_regpid);

    SELECT INTO myis_inpatient_disc (a.is_inpatient IS TRUE OR a.current_dept_nr = 18)
    FROM regpatient a
    WHERE a.regpid = myregpid_asal_disc;

    myis_inpatient_disc := COALESCE(myis_inpatient_disc, myis_inpatient);
  END IF;
  -- BG-248310-TC107975-merge_untuk_diskon[AI] END
  SELECT INTO myftid b.ftid 
    FROM regpatient a 
    LEFT JOIN insurance_firm b ON a.ifirm_id = b.ifirm_id
    WHERE a.regpid = NEW.regpid AND b.ftid IN (1,2,3);
    
  -- BG-248310-TC107975-merge_untuk_diskon[AI] START
  -- IF myis_inpatient IS TRUE THEN
  IF myis_inpatient_disc IS TRUE THEN
  -- BG-248310-TC107975-merge_untuk_diskon[AI] END
    IF myftid = 1 THEN
      SELECT INTO mycoaid_discount coaid FROM gl_coa WHERE default_account='DISCOUNT_PATIENT_ASURANSI_RI';
    ELSEIF myftid = 2 THEN 
      SELECT INTO mycoaid_discount coaid FROM gl_coa WHERE default_account='DISCOUNT_PATIENT_PERUSAHAAN_RI';    
    ELSEIF myftid = 3 THEN
      SELECT INTO mycoaid_discount coaid FROM gl_coa WHERE default_account='DISCOUNT_PATIENT_BPJS_RI';         
    ELSE 
      SELECT INTO mycoaid_discount coaid FROM gl_coa WHERE default_account='DISCOUNT_PATIENT_PRIBADI_RI';
    END IF;
  ELSE 
    IF myftid = 1 THEN
      SELECT INTO mycoaid_discount coaid FROM gl_coa WHERE default_account='DISCOUNT_PATIENT_ASURANSI_RJ';
    ELSEIF myftid = 2 THEN 
      SELECT INTO mycoaid_discount coaid FROM gl_coa WHERE default_account='DISCOUNT_PATIENT_PERUSAHAAN_RJ';    
    ELSEIF myftid = 3 THEN
      SELECT INTO mycoaid_discount coaid FROM gl_coa WHERE default_account='DISCOUNT_PATIENT_BPJS_RJ';         
    ELSE 
      SELECT INTO mycoaid_discount coaid FROM gl_coa WHERE default_account='DISCOUNT_PATIENT_PRIBADI_RJ';
    END IF;
  END IF;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'COA DISCOUNT NOT FOUND. SET IT FIRST.';
  END IF; 
  
  IF NEW.bphid IN (16,40) THEN
    desc_far := ' - FRMS';
  ELSE 
    desc_far := '';
  END IF;

  SELECT INTO mynama_pasien CASE WHEN a.pid>0 THEN name_real ELSE nama_bebas END FROM regpatient a, person b WHERE a.pid=b.pid AND a.regpid=NEW.regpid;

  IF TG_OP = 'UPDATE' THEN
  
    --2008-12-17 tidak boleh ada double bill, bila bpid sudah ada tidak boleh diganti baru
    IF ((COALESCE(OLD.bpid,0) <> 0) AND (COALESCE(NEW.bpid,0) <> 0)
    AND (COALESCE(OLD.bpid,0)<>COALESCE(NEW.bpid,0))) THEN
      RAISE EXCEPTION 'BILL IS ALREADY DEFINED. DOUBLE BILL IS NOT ALLOWED.';
    END IF;
  
    --TODO: FINISH IT, gimana kalo ada update harga ...?

    --kalo yg berubah bukan hal penting, liwat aja, biar ga terlalu banyak pembalik
    IF (COALESCE(OLD.amount,0)+COALESCE(OLD.potongan,0)+COALESCE(OLD.discount,0))=(COALESCE(NEW.amount,0)+COALESCE(NEW.potongan,0)+COALESCE(NEW.discount,0))  AND
      COALESCE(OLD.numcount,0)=COALESCE(NEW.numcount,0) AND
      COALESCE(OLD.discount,0)=COALESCE(NEW.discount,0) AND
      COALESCE(OLD.doctor_id,0)=COALESCE(NEW.doctor_id,0) AND
      (COALESCE(OLD.real_amount,0)=COALESCE(NEW.real_amount,0) OR COALESCE(NEW.real_amount,0)=COALESCE(NEW.amount,0)) AND
      COALESCE(OLD.cost_dr,0)=COALESCE(NEW.cost_dr,0) AND
      COALESCE(OLD.cost_jp,0)=COALESCE(NEW.cost_jp,0) AND
      COALESCE(OLD.cost_other,0)=COALESCE(NEW.cost_other,0) AND
      COALESCE(OLD.sales_rs,0)=COALESCE(NEW.sales_rs,0) AND
      COALESCE(OLD.is_paket,'f')=COALESCE(NEW.is_paket,'f') AND
      COALESCE(OLD.cost_dr_orig,0)=COALESCE(NEW.cost_dr_orig,0) AND
      COALESCE(OLD.cost_jp_orig,0)=COALESCE(NEW.cost_jp_orig,0) AND
      COALESCE(OLD.cost_other_orig,0)=COALESCE(NEW.cost_other_orig,0) AND
      COALESCE(OLD.sales_rs_orig,0)=COALESCE(NEW.sales_rs_orig,0) AND
      COALESCE(OLD.amount_other,0)=COALESCE(NEW.amount_other,0) AND
      COALESCE(OLD.coaid,0)=COALESCE(NEW.coaid,0) AND
      COALESCE(OLD.coaid_cost,0)=COALESCE(NEW.coaid_cost,0) AND
      COALESCE(OLD.coaid_charges,0)=COALESCE(NEW.coaid_charges,0) AND
      COALESCE(OLD.description,'')=COALESCE(NEW.description,'') AND
      COALESCE(OLD.amount_tax,0)=COALESCE(NEW.amount_tax,0) AND
      COALESCE(OLD.coaid_mcu_sales,0)=COALESCE(NEW.coaid_mcu_sales,0) AND
      COALESCE(OLD.coaid_mcu_cost,0)=COALESCE(NEW.coaid_mcu_cost,0) AND
      COALESCE(OLD.coaid_paket_sales,0)=COALESCE(NEW.coaid_paket_sales,0) AND
      COALESCE(OLD.coaid_paket_cost,0)=COALESCE(NEW.coaid_paket_cost,0) AND
      COALESCE(OLD.sales_paket,0)=COALESCE(NEW.sales_paket,0) -- FIX-PPN-PAKET
      -- AND OLD.regpid=NEW.regpid -- komen khusus merge bill tidak perlu create ulang jurnal
      THEN
      
    -- khusus merge bill (yg regpid nya saja berubah), update regpid jurnal nya saja
        IF OLD.regpid <> NEW.regpid THEN
            UPDATE gl_transdetail SET regpid = NEW.regpid WHERE gttid=3 AND reff_id=NEW.bprid;
            UPDATE gl_trans SET regpid = NEW.regpid WHERE gttid=3 AND reff_id=NEW.bprid;
        END IF;
        
        RETURN NEW;

    END IF;

    --PERFORM  reverse_journal(3,OLD.bprid);
    IF is_locked IS TRUE THEN
      PERFORM  reverse_journal_locked(3,OLD.bprid);
    ELSE
      PERFORM  reverse_journal(3,OLD.bprid);
    END IF;

  END IF;

  --IF COALESCE(NEW.real_amount,0) = 0 THEN
  -- myamount := COALESCE(NEW.amount,0);
  --ELSE
    --myamount := COALESCE(NEW.real_amount,0);
    myamount := COALESCE(NEW.amount,0) + COALESCE(NEW.potongan,0) + COALESCE(NEW.discount,0);
 -- END IF;


  myno_reg := NEW.no_reg;
  mydccid := NEW.dccid;

  --cari no_reg
  ----SELECT INTO myno_reg no_reg FROM regpatient a WHERE a.regpid=NEW.regpid;
  IF NEW.no_reg IS NULL OR NEW.dccid IS NULL THEN
    SELECT INTO myno_reg, mydccid a.no_reg, COALESCE(g.dccid, COALESCE(c.dccid, b.dccid))
    FROM regpatient a
    JOIN department b ON (a.current_dept_nr = b.did)
    LEFT JOIN vhotel_allbed c ON (a.current_bed_nr=c.hbid)
    LEFT JOIN (SELECT * FROM patient_bed_usage e WHERE e.regpid=NEW.regpid AND NEW.input_date BETWEEN e.start_date AND e.exit_date LIMIT 1) f ON (f.regpid=NEW.regpid)
    LEFT JOIN vhotel_allbed g ON (f.hbid=g.hbid)
    WHERE a.regpid = NEW.regpid;
  END IF;
  
  --OK hardcode dccid
/*  IF NEW.bphid IN(9,10,11,12) THEN
    mydccid := 453;
  END IF;
  
  --VK hardcode dccid
  IF NEW.bphid=14 THEN
    mydccid := 454;
  END IF;
*/
  
  --TODO: lepas saja, spy ketahuan mana transaksi
  -- yg belum di set COA NYA !!!!!

 --  SELECT INTO my_typereg, mydid is_inpatient, current_dept_nr FROM regpatient WHERE regpid = NEW.regpid;
 --  IF my_typereg = 't' THEN
  -- mycoaid_discount := 4622;
 --  ELSE
 --   mycoaid_discount := 4602;
 --  END IF;
  
  -- KONTROL COA
  IF NEW.coaid IS NULL AND NEW.amount + NEW.potongan <> 0 THEN
    RAISE EXCEPTION 'COA BELUM DI SET.';
  END IF;
  IF (NEW.coaid_charges IS NULL OR NEW.coaid_cost IS NULL) AND NEW.cost_dr <> 0 THEN
    RAISE EXCEPTION 'COA PROVISION DAN COA COST BELUM DI SET.';
  END IF;
  IF (NEW.coaid_sales_bahp IS NULL) AND NEW.sales_bahp <> 0 THEN
    RAISE EXCEPTION 'COA BAHP BELUM DI SET.';
  END IF;
  IF (NEW.coaid_cost_jp IS NULL) AND NEW.cost_jp <> 0 THEN
    RAISE EXCEPTION 'COA COST JP BELUM DI SET.';
  END IF;
  IF (NEW.coaid_cost_other IS NULL) AND NEW.cost_other <> 0 THEN
    RAISE EXCEPTION 'COA COST OTHER BELUM DI SET.';
  END IF;
  IF NEW.coaid IS NOT NULL OR NEW.coaid_cost IS NOT NULL THEN

    --income
    IF NEW.coaid IS NOT NULL AND myamount <> 0 THEN
--    IF NEW.coaid IS NOT NULL AND (myamount <> 0 OR NEW.is_paket IS TRUE) THEN
    
      SELECT INTO mygltid nextval('gl_trans_gltid_seq');
      IF TG_OP = 'INSERT' AND NEW.bphid IN (16, 29, 30, 40) THEN
        mytransdate = NOW();
      END IF;
            
      --insert gl_trans
      INSERT INTO gl_trans (gltid, gttid,reff_id,trans_date,description,regpid,create_id,modify_id)
      VALUES (mygltid, 3,NEW.bprid,mytransdate,'Patient Transaction, Reg.'||COALESCE(myno_reg,'')||', '||coalesce(NEW.description,'') || ' PS: ' || mynama_pasien, NEW.regpid,NEW.create_id,NEW.create_id);
      header_done := 't';
      ada_gl_trans := 't';
      --

      --unbill, always full
      IF myamount < 0 THEN
         INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
         VALUES (mygltid,mycoaid_unbill,0,myamount * -1,NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
      ELSE
         INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
         VALUES (mygltid,mycoaid_unbill,myamount,0,NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
      END IF;
      --PPN

      IF COALESCE(NEW.amount_tax,0) <> 0 AND NEW.bphid IN(16,40,29,30) THEN

       --tax 
       SELECT INTO mycoaid_tax coaid FROM gl_coa a WHERE a.default_account='MY_PPN_KELUAR';
       IF NOT FOUND THEN
          RAISE EXCEPTION 'COAID PPN KELUAR NOT FOUND.';
       END IF;
          
       ---sales dibalik sejumlah ppn setelah dikurangi diskon    
       ---ingat kondisi amount adalah sudah 110%, maka ppn = amount / 110% * 10%
       IF myamount < 0 THEN
          INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid, pplid)
          VALUES (mygltid,NEW.coaid,(myamount - ((NEW.amount+NEW.potongan) / ((NEW.amount_tax+100)/100) * (NEW.amount_tax/100))) * -1,0, NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid, NEW.pplid);
                  
          ---ppn setelah diskon
          INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid, pplid)
          VALUES (mygltid,mycoaid_tax,((NEW.amount+NEW.potongan) / ((NEW.amount_tax+100)/100) * (NEW.amount_tax/100)) * -1,0,'PPN ' || NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid, NEW.pplid);
       
       ELSE
          INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid, pplid)
          VALUES (mygltid,NEW.coaid,0,myamount - ((NEW.amount+NEW.potongan) / ((NEW.amount_tax+100)/100) * (NEW.amount_tax/100)), NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid, NEW.pplid);
                  
          ---ppn setelah diskon
          INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid, pplid)
          VALUES (mygltid,mycoaid_tax,0,(NEW.amount+NEW.potongan) / ((NEW.amount_tax+100)/100) * (NEW.amount_tax/100),'PPN ' || NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid, NEW.pplid);
       END IF;

      ELSE

        --sales, always full
         
        IF myamount < 0 THEN
           INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid,pplid)
           VALUES (mygltid,NEW.coaid,myamount * -1,0,NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
        ELSE
           INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
           VALUES (mygltid,NEW.coaid,0,myamount,NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
        END IF;
          
        --JIKA HEADER MCU SAVE FINAL BILL, maka balik default pendapatan mcu ke pendapatan mcu lain2

        IF NEW.bphid=32 AND NEW.bpid NOTNULL THEN
        
--          SELECT INTO mynominal_detail_mcu SUM(sales_rs+cost_dr) FROM bill_patient_row WHERE ppid=NEW.bill_id AND regpid=NEW.regpid;
--          RAISE EXCEPTION 'bill_id = % , regpid = %',NEW.bill_id,NEW.regpid;
--RAISE EXCEPTION 'detail_mcu = % , total = %',mynominal_detail_mcu,(NEW.amount + NEW.potongan);
          
          IF mynominal_detail_mcu <> (NEW.amount + NEW.potongan) THEN
           mynominal_detail_mcu := mynominal_detail_mcu - (NEW.amount + NEW.potongan);
--           RAISE EXCEPTION 'detail_mcu = % , total = %',mynominal_detail_mcu,(NEW.amount + NEW.potongan);
           IF mynominal_detail_mcu <> 0 THEN
            
             SELECT INTO mymcoaid_mcu_lainnya coaid FROM gl_coa WHERE default_account='MY_MCU_LAINNYA';
             
             IF mynominal_detail_mcu < 0 THEN
                 INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
                 VALUES (mygltid,mymcoaid_mcu_lainnya,mynominal_detail_mcu * -1,0,NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
                 
                 INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
                 VALUES (mygltid,NEW.coaid,0,mynominal_detail_mcu * -1,NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
             ELSE
                 INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
                 VALUES (mygltid,NEW.coaid,mynominal_detail_mcu,0,NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
                 
                 INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
                 VALUES (mygltid,mymcoaid_mcu_lainnya,0,mynominal_detail_mcu,NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
             END IF;
           
           END IF;
           
          END IF;
          
        END IF;
        
      END IF;

      --  sales bhp
      IF NEW.sales_bahp <> 0 THEN
          IF NEW.sales_bahp < 0 THEN
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
             VALUES (mygltid,NEW.coaid_sales_bahp,NEW.sales_bahp * -1,0,NEW.description || ' [BAHP] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid_bhp);             
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
             VALUES (mygltid,NEW.coaid,0,NEW.sales_bahp * -1,NEW.description || ' [BAHP] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
          ELSE
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid,pplid)
             VALUES (mygltid,NEW.coaid_sales_bahp,0,NEW.sales_bahp,NEW.description || ' [BAHP] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid_bhp);
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid,pplid)
             VALUES (mygltid,NEW.coaid,NEW.sales_bahp,0,NEW.description || ' [BAHP] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
          END IF;
      END IF;

      --  cost_jp
      IF NEW.cost_jp <> 0 THEN
          IF NEW.cost_jp < 0 THEN
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid,pplid)
             VALUES (mygltid,NEW.coaid_cost_jp,NEW.cost_jp * -1,0,NEW.description || ' [JP] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid_jp);             
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
             VALUES (mygltid,NEW.coaid,0,NEW.cost_jp * -1,NEW.description || ' [JP] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
          ELSE
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
             VALUES (mygltid,NEW.coaid_cost_jp,0,NEW.cost_jp,NEW.description || ' [JP] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid_jp);
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
             VALUES (mygltid,NEW.coaid,NEW.cost_jp,0,NEW.description || ' [JP] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
          END IF;
      END IF;
      
      --  cost_other
      IF NEW.cost_other <> 0 THEN
          IF NEW.cost_other < 0 THEN
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
             VALUES (mygltid,NEW.coaid_cost_other,NEW.cost_other * -1,0,NEW.description || ' [OTHER] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);             
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
             VALUES (mygltid,NEW.coaid,0,NEW.cost_other * -1,NEW.description || ' [OTHER] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
          ELSE
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
             VALUES (mygltid,NEW.coaid_cost_other,0,NEW.cost_other,NEW.description || ' [OTHER] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
             VALUES (mygltid,NEW.coaid,NEW.cost_other,0,NEW.description || ' [OTHER] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
          END IF;
      END IF;
    
    -- FIX-PPN-PAKET: blok ELSE (PPN paket lama) dihapus, PPN paket dipindah ke blok "JURNAL DETAIL PAKET"
    END IF;

  --- JURNAL DETAIL MCU
  IF NEW.ppid NOTNULL AND NEW.is_paket = TRUE AND (NEW.sales_rs + NEW.cost_dr) > 0 AND NEW.coaid_mcu_sales NOTNULL THEN
      
      SELECT INTO mycoaid_mcu_header coaid FROM department_coa WHERE mytype = 'treatment_out' AND did = 27;
        
        IF header_done = 'f' THEN
          SELECT INTO mygltid nextval('gl_trans_gltid_seq');
          
          INSERT INTO gl_trans (gltid, gttid,reff_id,trans_date,description,regpid,create_id,modify_id)
          VALUES (mygltid, 3,NEW.bprid,mytransdate,'Patient Transaction, Reg.'||COALESCE(myno_reg,'')||', '||coalesce(NEW.description,'') || ' PS: ' || mynama_pasien, NEW.regpid,NEW.create_id,NEW.create_id);
          header_done := 't';
          ada_gl_trans := 't';
        END IF;

        -- ADD ihsan cost_jp
    INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid,pplid)
     VALUES (mygltid,mycoaid_mcu_header,(NEW.sales_rs + NEW.cost_dr),0,NEW.description || ' [DETAIL MCU] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);

    -- ADD ihsan cost_jp
    INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
     VALUES (mygltid,NEW.coaid_mcu_sales,0,(NEW.sales_rs + NEW.cost_dr),NEW.description || ' [DETAIL MCU] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid,NEW.pplid);

        --  ADD ihsan cost_jp
        IF NEW.cost_jp <> 0 THEN
            IF NEW.cost_jp < 0 THEN
               INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid,pplid)
               VALUES (mygltid,NEW.coaid_cost_jp,NEW.cost_jp * -1,0,NEW.description || ' [JP] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid_jp);             
               INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
               VALUES (mygltid,NEW.coaid_mcu_sales,0,NEW.cost_jp * -1,NEW.description || ' [JP] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
            ELSE
               INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
               VALUES (mygltid,NEW.coaid_cost_jp,0,NEW.cost_jp,NEW.description || ' [JP] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid_jp);
               INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
               VALUES (mygltid,NEW.coaid_mcu_sales,NEW.cost_jp,0,NEW.description || ' [JP] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
            END IF;
        END IF;
      
    END IF;
    
    --- JURNAL DETAIL PAKET
    IF NEW.ppid NOTNULL AND NEW.is_paket = TRUE AND (NEW.sales_paket + NEW.cost_dr) > 0 AND NEW.coaid_paket_sales NOTNULL THEN
      
        SELECT INTO mycoaid_mcu_header coaid FROM bill_patient_row WHERE bill_id=NEW.ppid AND regpid=NEW.regpid;
        
        IF header_done = 'f' THEN
          SELECT INTO mygltid nextval('gl_trans_gltid_seq');
          
          INSERT INTO gl_trans (gltid, gttid,reff_id,trans_date,description,regpid,create_id,modify_id)
          VALUES (mygltid, 3,NEW.bprid,mytransdate,'Patient Transaction, Reg.'||COALESCE(myno_reg,'')||', '||coalesce(NEW.description,'') || ' PS: ' || mynama_pasien, NEW.regpid,NEW.create_id,NEW.create_id);
          header_done := 't';
          ada_gl_trans := 't';
        END IF;
        
        -- FIX-PPN-PAKET: debug RAISE EXCEPTION untuk bprid 10304719 dihapus

        -- FIX-PPN-PAKET START
        -- PPN item paket (obat/farmasi) digabung di jurnal detail paket, format 3 baris
        -- seperti jurnal PPN non-paket:
        --    Dr pendapatan header paket        sales_paket + cost_dr
        --    Cr coaid_paket_sales              sales_paket + cost_dr - PPN
        --    Cr PPN Keluar                     PPN
        -- sales_paket diasumsikan sudah termasuk PPN: PPN = sales_paket / (100+tax)% * tax%
        -- task: BG-242587-TC103384-PPN_rajal_pada_paket_obat
        myppn_paket := 0;
        IF COALESCE(NEW.amount_tax,0) <> 0 AND NEW.bphid IN (16,40,29,30) AND COALESCE(NEW.sales_paket,0) > 0 THEN
          SELECT INTO mycoaid_tax coaid FROM gl_coa a WHERE a.default_account='MY_PPN_KELUAR';
          IF NOT FOUND THEN
            RAISE EXCEPTION 'COAID PPN KELUAR NOT FOUND.';
          END IF;
          myppn_paket := ROUND(NEW.sales_paket / ((NEW.amount_tax+100)/100) * (NEW.amount_tax/100), 2);
        END IF;

        INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
             VALUES (mygltid,mycoaid_mcu_header,(NEW.sales_paket + NEW.cost_dr),0,NEW.description || ' [DETAIL PAKET] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid,NEW.pplid);
             
        INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
             VALUES (mygltid,NEW.coaid_paket_sales,0,(NEW.sales_paket + NEW.cost_dr) - myppn_paket,NEW.description || ' [DETAIL PAKET] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid,NEW.pplid);

        IF myppn_paket > 0 THEN
          INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
               VALUES (mygltid,mycoaid_tax,0,myppn_paket,'PPN ' || NEW.description || ' [DETAIL PAKET] PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid,NEW.pplid);
        END IF;
        -- FIX-PPN-PAKET END
      
    END IF;

    NEW.discount := COALESCE(NEW.discount,0);
    NEW.cost_dr := COALESCE(NEW.cost_dr,0);
    NEW.sales_rs := COALESCE(NEW.sales_rs,0);

    --cost_dr dikoreksi bila ada discount, kita ambil nilai originalnya
    -- RAISE EXCEPTION 'nama %, coaid_diskon %, sales_paket % ',NEW.description, mycoaid_discount, NEW.sales_paket;

    IF NEW.discount <> 0 THEN

      IF NEW.bill_type = 'f' THEN
        mycost_dr := NEW.cost_dr + NEW.discount;
      ELSIF NEW.bill_type = 's' THEN --disc. rs, dokter tdk terpengaruh
        mycost_dr := NEW.cost_dr;
      ELSIF NEW.bill_type = 'c' THEN -- FT-227527-TC92142-Discount_Bertingkat[AI] diskon promo+dr, cost_dr_orig sudah pasti nilai gross-nya
        mycost_dr := NEW.cost_dr_orig;
      ELSIF (NEW.cost_dr+NEW.sales_rs > 0) THEN
        mycost_dr := ((NEW.cost_dr/(NEW.cost_dr+NEW.sales_rs)) * NEW.discount) + NEW.cost_dr;
      ELSE
        mycost_dr := 0;
      END IF;

    ELSE
      mycost_dr := NEW.cost_dr;
    END IF;

    --- Jika MCU maka coa cost diganti dengan settinga coa cost MCU dan jika Paket diganti dengan settingan paket
    IF NEW.ppid NOTNULL AND NEW.is_paket = TRUE AND NEW.coaid_mcu_cost NOTNULL THEN
      mycoaid_cost := NEW.coaid_mcu_cost;
      mycoaid_doctor := NEW.coaid_doctor_mcu;
      mycoaid_sales := NEW.coaid_mcu_sales;
    ELSEIF NEW.ppid NOTNULL AND NEW.is_paket = TRUE AND NEW.coaid_paket_cost NOTNULL THEN
      mycoaid_cost := NEW.coaid_paket_cost;
      mycoaid_doctor := NEW.coaid_doctor;
      mycoaid_sales := NEW.coaid_paket_sales;
    ELSE
      mycoaid_cost := NEW.coaid_cost;
      mycoaid_doctor := NEW.coaid_doctor;
      mycoaid_sales := NEW.coaid;
    END IF;

  -- coaid doctor
  IF mycoaid_doctor IS NULL THEN 
    IF NEW.bphid IN (3, 48) THEN
      IF myis_inpatient THEN
        SELECT INTO mycoaid_doctor coaid_doctor_in FROM poly_tdk_list WHERE ptiid = NEW.base_id;
      ELSE
        SELECT INTO mycoaid_doctor coaid_doctor_out FROM poly_tdk_list WHERE ptiid = NEW.base_id;
      END IF;
  
    ELSIF NEW.bphid = 5 THEN
      SELECT INTO mycoaid_doctor coaid_provision FROM radiologi_setup WHERE rsid = NEW.base_id;
    END IF;
    --SELECT INTO mycoaid_doctor coaid FROM gl_coa WHERE default_account='MY_DR_AP_CTRL_ACC';
      IF NOT FOUND THEN
        RAISE EXCEPTION 'Doctors A/P Control A/C NOT FOUND. SET IT FIRST.';
     END IF;
  END IF;
    
    IF mycost_dr <> 0 AND NEW.coaid_cost IS NOT NULL AND NEW.coaid_charges IS NOT NULL THEN
      myprov_done := 't'; -- BG-245872-TC105634-jurnal_diskon_campuran[AI]
      --
      IF header_done = 'f' THEN
        SELECT INTO mygltid nextval('gl_trans_gltid_seq');
        --insert gl_trans
        INSERT INTO gl_trans ( gltid,gttid,reff_id,trans_date,description,regpid,create_id,modify_id)
        VALUES (mygltid,3,NEW.bprid,mytransdate,'Patient Transaction,  Reg.'||COALESCE(myno_reg,'')||', '||coalesce(NEW.description,'') || ' PS: ' || mynama_pasien, NEW.regpid,NEW.create_id,NEW.create_id);
        header_done := 't';
      END IF;
      
      IF mycost_dr < 0 THEN
           INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
           VALUES (mygltid,mycoaid_doctor,mycost_dr * -1,0,NEW.description || ' [DOCTOR] PS1: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);             
           INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
           VALUES (mygltid,mycoaid_sales,0,mycost_dr * -1,NEW.description || ' [DOCTOR] PS2: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
        ELSE
           INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
           VALUES (mygltid,mycoaid_doctor,0,mycost_dr,NEW.description || ' [DOCTOR] PS3: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
           INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id,dccid, pplid)
           VALUES (mygltid,mycoaid_sales,mycost_dr,0,NEW.description || ' [DOCTOR] PS4: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
        END IF;

      IF mycost_dr < 0 THEN
         --insert gl_trans: cost
         INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid, pplid)
         VALUES (mygltid,mycoaid_cost,0,mycost_dr * -1,NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid, NEW.pplid);
         --
         INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
         VALUES (mygltid,NEW.coaid_charges,mycost_dr * -1,0,NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid);
         --
      ELSE
         --insert gl_trans: cost
         INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid, pplid)
         VALUES (mygltid,mycoaid_cost,mycost_dr,0,NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid,NEW.pplid);
         --
         INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
         VALUES (mygltid,NEW.coaid_charges,0,mycost_dr,NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid);
         --
      END IF;
    END IF; -- IF mycost_dr > 0

    -- untuk discount
    IF NEW.discount <> 0 THEN

      IF NEW.coaid_charges IS NULL THEN
        NEW.coaid_charges := mycoaid_provision_default;
      END IF;

      IF header_done = 'f' THEN
        SELECT INTO mygltid nextval('gl_trans_gltid_seq');
      
        --insert gl_trans
        INSERT INTO gl_trans (gltid,gttid,reff_id,trans_date,description,regpid,create_id,modify_id)
        VALUES (mygltid, 3,NEW.bprid,mytransdate,'Patient Transaction,  Reg.'||COALESCE(myno_reg,'')||', '||coalesce(NEW.description,'') || ' PS: ' || mynama_pasien, NEW.regpid,NEW.create_id,NEW.create_id);
        header_done := 't';
      END IF;

      IF NEW.bill_type = 'f' THEN -- FOC, prov <> ar unbill
         IF NEW.discount < 0 THEN
            INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
            VALUES (mygltid,NEW.coaid_charges,0,NEW.discount * -1,'Discount FOC, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid);
            --
            INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
            VALUES (mygltid,mycoaid_unbill,NEW.discount * -1,0,'Discount FOC, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);

            INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
            VALUES (mygltid,mycoaid_doctor,0,NEW.discount * -1,'Discount FOC, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid);
            --
            INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
            VALUES (mygltid,mycoaid_cost,NEW.discount * -1,0,'Discount FOC, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
         ELSIF NEW.discount > 0 THEN
            INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
            VALUES (mygltid,NEW.coaid_charges,NEW.discount,0,'Discount FOC, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid);
            --
            INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
            VALUES (mygltid,mycoaid_unbill,0,NEW.discount,'Discount FOC, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);

            INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
            VALUES (mygltid,mycoaid_doctor,NEW.discount,0,'Discount FOC, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id,mydccid);
            --
            INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
            VALUES (mygltid,mycoaid_cost,0,NEW.discount,'Discount FOC, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
         END IF;

      ELSIF NEW.bill_type = 's' THEN -- RS, cost <> unbill
         IF NEW.discount < 0 THEN
            INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid, pplid)
            VALUES (mygltid,mycoaid_discount,0,NEW.discount * -1,'Discount Hospital, '||NEW.description || ' PS: ' || mynama_pasien || desc_far, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid,NEW.pplid);
            --
            INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
            VALUES (mygltid,mycoaid_unbill,NEW.discount * -1,0,'Discount Hospital, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
         ELSIF NEW.discount > 0 THEN
            INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid, pplid)
            VALUES (mygltid,mycoaid_discount,NEW.discount,0,'Discount Hospital, '||NEW.description || ' PS: ' || mynama_pasien || desc_far, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid, NEW.pplid);
            --
            INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
            VALUES (mygltid,mycoaid_unbill,0,NEW.discount,'Discount Hospital, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
         END IF;
      -- BG-245872-TC105634-jurnal_diskon_campuran[AI] START
      -- diskon campuran (promo + dr): tiap pihak menanggung potongan yang benar-benar diberikan.
      -- porsi dokter = cost_dr_orig - cost_dr, hanya jika jasa dokter ikut dijurnal di blok provisi (pasangan mycost_dr = cost_dr_orig).
      -- porsi rs = sisa discount, supaya total discount yang dijurnal selalu = NEW.discount
      -- (termasuk baris yang cost_dr/sales_rs-nya tidak dikurangi, mis. 'c' yang dipilih manual di kasir).
      ELSIF NEW.bill_type = 'c' THEN

        IF myprov_done IS TRUE THEN
          mydisc_dr := COALESCE(NEW.cost_dr_orig,0) - NEW.cost_dr;
        ELSE
          mydisc_dr := 0;
        END IF;
        mydisc_rs := NEW.discount - mydisc_dr;

        -- porsi dokter, prov <> ar unbill
          IF mydisc_dr < 0 THEN
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,NEW.coaid_charges,0,mydisc_dr * -1,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_unbill,mydisc_dr * -1,0,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);

             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_doctor,0,mydisc_dr * -1,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_cost,mydisc_dr * -1,0,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
          ELSIF mydisc_dr > 0 THEN
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,NEW.coaid_charges,mydisc_dr,0,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_unbill,0,mydisc_dr,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);

             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_doctor,mydisc_dr,0,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_cost,0,mydisc_dr,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
          END IF;

        -- porsi rs, cost <> unbill
          IF mydisc_rs < 0 THEN
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid, pplid)
             VALUES (mygltid,mycoaid_discount,0,mydisc_rs * -1,'Discount, '||NEW.description || ' PS: ' || mynama_pasien || desc_far, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid, NEW.pplid);
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_unbill,mydisc_rs * -1,0,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
          ELSIF mydisc_rs > 0 THEN
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid, pplid)
             VALUES (mygltid,mycoaid_discount,mydisc_rs,0,'Discount, '||NEW.description || ' PS: ' || mynama_pasien || desc_far, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid, NEW.pplid);
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_unbill,0,mydisc_rs,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
          END IF;
      -- BG-245872-TC105634-jurnal_diskon_campuran[AI] END
      ELSE -- campur

        -- FOC, prov <> ar unbill
        IF (NEW.cost_dr+NEW.sales_rs) <> 0 AND NEW.cost_dr <> 0 THEN

          myamount := (NEW.cost_dr/(NEW.cost_dr+NEW.sales_rs)) * NEW.discount; -- BG-245872-TC105634-jurnal_diskon_campuran[AI] (logika 'c' dipindah ke cabang ELSIF 'c')
          
          IF myamount < 0 THEN
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,NEW.coaid_charges,0,myamount * -1,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_unbill,myamount * -1,0,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);

             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_doctor,0,myamount * -1,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_cost,myamount * -1,0,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
          ELSIF myamount > 0 THEN
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,NEW.coaid_charges,myamount,0,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_unbill,0,myamount,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);

             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_doctor,myamount,0,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_cost,0,myamount,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
          END IF;

        ELSE
          myamount := 0;
        END IF;

        -- RS, cost <> unbill
        IF (NEW.cost_dr+NEW.sales_rs) <> 0 THEN

          myamount := (NEW.sales_rs/(NEW.cost_dr+NEW.sales_rs)) * NEW.discount; -- BG-245872-TC105634-jurnal_diskon_campuran[AI] (logika 'c' dipindah ke cabang ELSIF 'c')
          
          IF myamount < 0 THEN
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid, pplid)
             VALUES (mygltid,mycoaid_discount,0,myamount * -1,'Discount, '||NEW.description || ' PS: ' || mynama_pasien || desc_far, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid, NEW.pplid);
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_unbill,myamount * -1,0,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
          ELSIF myamount > 0 THEN
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid, pplid)
             VALUES (mygltid,mycoaid_discount,myamount,0,'Discount, '||NEW.description || ' PS: ' || mynama_pasien || desc_far, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid, NEW.pplid);
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_unbill,0,myamount,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
          END IF;

        ELSE
          myamount := 0;
        END IF;

        -- kemungkinan terakhir, tidak ada cost_dr dan sales_rs, maka discount masuk ke rs
        IF NEW.cost_dr = 0 AND NEW.sales_rs = 0 THEN

          myamount := NEW.discount;
          
          IF myamount < 0 THEN
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid, pplid)
             VALUES (mygltid,mycoaid_discount,0,myamount * -1,'Discount, '||NEW.description || ' PS: ' || mynama_pasien || desc_far, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid, NEW.pplid);
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_unbill,myamount * -1,0,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
          ELSIF myamount > 0 THEN
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid, pplid)
             VALUES (mygltid,mycoaid_discount,myamount,0,'Discount, '||NEW.description || ' PS: ' || mynama_pasien || desc_far, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid, NEW.pplid);
             --
             INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid)
             VALUES (mygltid,mycoaid_unbill,0,myamount,'Discount, '||NEW.description || ' PS: ' || mynama_pasien, NEW.regpid, NEW.bprid,mytransdate,NEW.create_id,NEW.create_id, mydccid);
          END IF;

        END IF;

      END IF;

    END IF;

    --DELAY POST
    /*
    IF header_done = 't' THEN
      SELECT INTO myrow setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='auto_posting';
      IF myrow.setup_value='t' THEN *
        UPDATE gl_trans SET is_posted='t' WHERE gltid=mygltid;
      END IF;
    END IF;
    */     
    
  END IF;

  RETURN NEW;
END;
$function$

