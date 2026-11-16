-- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU
--
-- Tindakan paket MCU: kolom *_orig di bill_patient_row diisi sama dengan nilai aktif
-- paket (sales_rs_orig termasuk cost_jp), supaya Simpan di View Bill (reset ke *_orig)
-- tidak menghilangkan cost_jp. Basis: fungsi aktif production Sentra Cibinong.

CREATE OR REPLACE FUNCTION public.ftaiu_patient_tindakan()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
mykel RECORD;
myrow_mcu RECORD;
myrow RECORD;
myrew RECORD;
is_rawin BOOL;
is_consul BOOL;
myval INTEGER;
myifirm_id regpatient.ifirm_id%TYPE;
mydept_id regpatient.current_dept_nr%TYPE;
persen_subspecialist NUMERIC(14,2) := 0.25;
mytarif NUMERIC(14,2) := 0;
diskon NUMERIC(14,2) := 0;
jm NUMERIC(14,2) := 0;
pttid_diminta poly_tdk_tarif.pttid%TYPE;
namatindakan TEXT;
namadokter TEXT;
share_visite numeric(14,2);
jasa_medik numeric(14,2) := 0;
is_dijaminnya boolean;
--FIRM GROUP
myfgid INTEGER;
fgid_asli INTEGER;

--SKB
myskb NUMERIC := 0;
myuse_skb BOOL;

--coa
coatype TEXT;
mycoaid INTEGER;
mycoaid_cost INTEGER;
mycoaid_charges INTEGER;
mycoaid_doctor INTEGER;

mycoaid_cost_jp INTEGER;
mycoaid_cost_other INTEGER;
mycoaid_sales_bahp INTEGER;

mycoaid_sales_mcu INTEGER;
mycoaid_cost_mcu INTEGER;
mycoaid_doctor_mcu INTEGER;
--bphid
bphid_ongkir INTEGER := 17; --addon ongkir apotek
bphid_ambulance INTEGER := 41;
bphid_visite INTEGER := 8;
mybphid_tdk INTEGER := 3;
mybphid INTEGER;

myetid INTEGER;
mycost_dr_orig NUMERIC := 0;
myreal_amount NUMERIC := 0;
my_is_paket bill_patient_row.is_paket%TYPE;
mytitle VARCHAR(64) := 'Tambahan dari Kasir';
mydid INTEGER;

-- paket 
myppid INTEGER;
myprid INTEGER;
myrow_paket RECORD;
mycoaid_paket_sales INTEGER;
mycoaid_paket_cost INTEGER;
mycoaid_doctor_paket INTEGER;

mycoaid_doctor_in INTEGER;
mycoaid_doctor_out INTEGER;

mypplid RECORD;
mypplid_tindakan INTEGER;
mypplid_bhp INTEGER;
mypplid_jp INTEGER;
myhbid INTEGER;

-- FT-227527-TC92142-Discount_Bertingkat[AI] START
-- diskon dr + promo (bill_type 'c')
mypromo_plid BIGINT;
mypromo_disc_type VARCHAR(1);
mypromo_disc_percent NUMERIC(18,10); -- presisi lebih besar, dipakai untuk konversi diskon amount ke persen sebelum dibagi ke cost_dr & sales_rs
mypromo_disc_amount NUMERIC(14,2);
mypromo_disc NUMERIC(14,2);
mypromo_cost_dr NUMERIC(14,2);
mypromo_sales_rs NUMERIC(14,2);
-- FT-227527-TC92142-Discount_Bertingkat[AI] END

BEGIN

  IF TG_OP = 'INSERT' THEN
    IF NEW.ptiid = '-1' THEN
    RETURN NEW;
    END IF;
  END IF;  

  IF TG_OP = 'DELETE' THEN
    IF COALESCE(OLD.status,'0') = '0' THEN       
      -- RAISE EXCEPTION 'Tidak ada tarif : %', OLD.ptid;
      DELETE FROM bill_patient_row WHERE bphid=3 AND bill_id=OLD.ptid;
    ELSIF COALESCE(OLD.status,'0') = '2' THEN -- ambulance
      DELETE FROM bill_patient_row WHERE bphid=bphid_ambulance AND bill_id=OLD.ptid;
    ELSIF COALESCE(OLD.status,'0') = '3' THEN --addon ongkir apotek
      DELETE FROM bill_patient_row WHERE bphid=bphid_ongkir AND bill_id=OLD.ptid; --addon ongkir apotek
      --DELETE FROM bill_patient_row WHERE bphid=bphid_ambulance AND bill_id=-1;
    ELSE --visite
      DELETE FROM bill_patient_row WHERE bphid=bphid_visite AND bill_id=OLD.ptid;
    END IF;
    RETURN NULL;
  END IF;

  IF COALESCE(NEW.status,'0') = '0' THEN
    mybphid := mybphid_tdk;
  ELSIF COALESCE(NEW.status,'0') = '1' THEN --visite
    mybphid := bphid_visite;
  ELSIF COALESCE(NEW.status,'0') = '2' THEN --ambulance
    mybphid := bphid_ambulance;
  ELSIF COALESCE(NEW.status,'0') = '3' THEN --addon ongkir apotek
    mybphid := bphid_ongkir;
  END IF;

  SELECT INTO myifirm_id,is_rawin,mydept_id, myhbid, mypromo_plid
              a.ifirm_id,a.is_inpatient,a.current_dept_nr , a.current_bed_nr, a.plid
  FROM regpatient a 
  WHERE a.regpid=NEW.regpid;
  
  myuse_skb := is_use_skb(NEW.regpid);
  
  -- erik nentuin is dijamin
  IF myifirm_id IS NOT NULL THEN
      is_dijaminnya := TRUE;
  ELSE
      is_dijaminnya := FALSE;
  END IF;
  
  -- kalau pasien rawin dan bill udah confirm ... ga ada tindakan yg masuk ke bill
  IF is_rawin='t' AND is_billable(NEW.regpid)=FALSE 
  AND NEW.is_tambahan_kasir IS NOT TRUE THEN
    RETURN NEW;
  END IF;
 
  IF is_rawin='t' THEN
  		SELECT INTO mypplid a.pplid_medik,a.pplid_keperawatan, a.pplid_bhp FROM hotel_room a, hotel_bed b WHERE a.hrid=b.hrid AND b.hbid=myhbid;
  ELSE
  		SELECT INTO mypplid pplid_medik,pplid_keperawatan, pplid_bhp FROM department WHERE did=NEW.did;
  END IF;
  
  IF NEW.pttid IS NOT NULL THEN -- ada tarif kelas
  
    SELECT INTO myrow 
        b.ptiid,bb.ptsid, (CASE WHEN b.billname IS NULL OR b.billname='' 
        THEN b.tdkname ELSE b.billname END) as tdkname,
        b.is_gross_net,
        b.tdkcode,
        b.coaid,
        b.coaid_inpatient ,
        b.coaid_provision ,
        b.coaid_cost_inpatient ,
        b.coaid_cost ,
        b.coaid_cost_jp_in ,
        b.coaid_cost_jp_out ,
        b.coaid_sales_bahp_in ,
        b.coaid_sales_bahp_out ,
        b.coaid_cost_other_in ,
        b.coaid_cost_other_out ,
        b.coaid_doctor_in ,
        b.coaid_doctor_out ,        
        b.is_active,b.specialdata,b.status,b.gmtid,
        b.doctor_share,b.hospital_share,b.is_req_doctor,b.eqid,
        c.tarif_tdk AS tdkprice,d.did,c.fgid,c.hcid, c.fgid,
        (SELECT c.is_discharged FROM regpatient c WHERE c.regpid=NEW.regpid) AS patient_discharged ,
        c.hcid,get_effective_hcid(c.hcid,NEW.regpid) AS effective_hcid,
        c.cost_dr,c.cost_jp,c.cost_other,c.sales_rs, c.skb,
        c.cost_dr as cost_dr_orig,c.cost_jp as cost_jp_orig,c.cost_other as cost_other_orig, c.sales_rs as sales_rs_orig,
        c.sales_bahp, c.sales_bahp as sales_bahp_orig,
        c.kso, c.kso as kso_orig, c.periode_id
        ,0 as sales_paket
        , b.pplid_medik, b.pplid_keperawatan, b.pplid_bhp, b.is_custom_pos, d.tipe_sub, c.unit_cost
    FROM poly_tdk_list b, poly_tdk_list_sub bb, poly_tdk_tarif c,poly_tdk_sub d
    WHERE b.ptiid=bb.ptiid AND b.ptiid=NEW.ptiid 
    	AND c.pttid=NEW.pttid AND d.ptsid=bb.ptsid AND d.did=NEW.did;

    --RAISE EXCEPTION 'ptiid : %, pttid : %',NEW.ptiid,NEW.pttid;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Belum ada tarif per kelas untuk tindakan ini. (TRIGER)';
    END IF;

    myrow.tdkprice := myrow.tdkprice;
    
    IF myuse_skb = 't' THEN
    	myskb := myrow.skb; -- skb
    ELSE
    	myskb := 0;
    END IF;
    
    myfgid  := myrow.fgid;
    
    SELECT INTO fgid_asli
    	b.fgid FROM regpatient a, insurance_firm b
    WHERE a.ifirm_id = b.ifirm_id AND a.regpid=NEW.regpid;
                    
    --cek kalo dijaminnya true tp fgidnya beda dari  berarti ga dijamin (DEFAULTNYA TRUE DULU, KALAU BUKAN FORMULARIUM)
    IF ((is_dijaminnya IS TRUE) AND (myfgid != fgid_asli)) AND myifirm_id > 0 THEN
          is_dijaminnya := TRUE;
    END IF;
     
  ELSE --pttid ga ada
      RAISE EXCEPTION 'TRIGGER pat*_tdk: PTTID UNDEFINED';
  END IF; 

  mytarif := myrow.tdkprice;
  
  -- check tarifnya
  -- just for bu lili kedoya
  -- klinik karyawan, id: 177
  SELECT INTO mydid current_dept_nr FROM regpatient WHERE regpid = NEW.regpid;
  IF mydid = 177 THEN  
     IF (NEW.jumlah = 0 OR mytarif IS NULL) AND NEW.is_mcu = 'f' THEN
        RAISE EXCEPTION 'Tidak ada tarif Tindakan % (1).', myrow.tdkname;
        RETURN NEW;
     END IF;
  ELSE
     IF (NEW.jumlah = 0 OR mytarif <= 0) AND NEW.is_mcu = 'f' THEN
        RAISE EXCEPTION 'Tidak ada tarif Tindakan % (2).', myrow.tdkname;
        RETURN NEW;
     END IF;
  END IF;

  -- subspecialist
  IF NEW.is_subspecialist = 't' THEN
    SELECT INTO persen_subspecialist ROUND(data::numeric,2) 
    FROM configs_rs 
    WHERE confname='sub_specialist_prosentase';
    IF NOT FOUND OR persen_subspecialist <=0 THEN
      persen_subspecialist := 0.25;
    END IF;
    mytarif := ROUND(mytarif * (1 + persen_subspecialist),-2);
  END IF;

  IF diskon IS NULL THEN diskon := 0; END IF;
  -- Free Doctor Fee
  mycost_dr_orig := myrow.cost_dr_orig;
  myreal_amount  := mytarif + diskon + myskb;

  IF NEW.is_tub = 'f' THEN -- FOC
    mytarif       := mytarif - myrow.cost_dr;
    diskon        := myrow.cost_dr;
    myrow.cost_dr := 0;
  END IF;
  
  IF NEW.is_disc = 't' THEN -- DISKON
  	
  	IF NEW.disc_type = 'f' THEN -- DISC DR
    	diskon 				:= myrow.cost_dr * (NEW.disc_value/100);
    	myrow.cost_dr 		:= myrow.cost_dr - (myrow.cost_dr * (NEW.disc_value/100));
    ELSIF NEW.disc_type = 's' THEN  -- DISC RS
    	diskon 				:= myrow.sales_rs * (NEW.disc_value/100);    
        myrow.sales_rs 		:= myrow.sales_rs - (myrow.sales_rs * (NEW.disc_value/100));
        myrow.cost_jp 		:= myrow.cost_jp - (myrow.cost_jp * (NEW.disc_value/100));
        myrow.cost_other 	:= myrow.cost_other - (myrow.cost_other * (NEW.disc_value/100));
        myrow.sales_bahp 	:= myrow.sales_bahp - (myrow.sales_bahp * (NEW.disc_value/100));
    ELSIF NEW.disc_type = 'd' THEN -- DISC ALL
  		diskon        		:= mytarif * (NEW.disc_value/100);  
        myrow.cost_dr 		:= myrow.cost_dr - (myrow.cost_dr * (NEW.disc_value/100));
        myrow.sales_rs 		:= myrow.sales_rs - (myrow.sales_rs * (NEW.disc_value/100));
        myrow.cost_jp 		:= myrow.cost_jp - (myrow.cost_jp * (NEW.disc_value/100));
        myrow.cost_other 	:= myrow.cost_other - (myrow.cost_other * (NEW.disc_value/100));
        myrow.sales_bahp 	:= myrow.sales_bahp - (myrow.sales_bahp * (NEW.disc_value/100));  
         
    ELSIF NEW.disc_type = 'c' THEN -- FT-227527-TC92142-Discount_Bertingkat[AI] DISC DR + PROMO (gabungan)

      mypromo_disc_type := NULL;

      IF mypromo_plid IS NOT NULL THEN
        SELECT INTO mypromo_disc_type, mypromo_disc_percent, mypromo_disc_amount
            a.discount_type, a.discount_percent, a.discount_amount
        FROM promo_rules a
            JOIN promo_rules_type b ON a.rule_type = b.rule_type
        WHERE a.plid = mypromo_plid AND a.bphid = mybphid AND
            (CASE WHEN a.rule_type = 1 THEN a.base_id IS NULL
                WHEN a.rule_type = 2 THEN a.base_id IS NULL AND (mytarif BETWEEN COALESCE(a.price_from,0) AND COALESCE(a.price_to,999999999999))
                WHEN a.rule_type = 3 THEN a.base_id = NEW.ptiid
                ELSE FALSE
            END)
        ORDER BY b.rule_urutan DESC
        LIMIT 1;

        IF NOT FOUND THEN
          mypromo_disc_type := NULL;
        END IF;
      END IF;

      mypromo_cost_dr  := myrow.cost_dr;
      mypromo_sales_rs := myrow.sales_rs;
      mypromo_disc     := 0;

      IF mypromo_disc_type = 'f' THEN -- promo diskon dr

        IF COALESCE(mypromo_disc_percent,0) > 0 THEN
          mypromo_disc := mypromo_disc_percent * myrow.cost_dr / 100;
        ELSE
          mypromo_disc := LEAST(COALESCE(mypromo_disc_amount,0), myrow.cost_dr);
        END IF;
        mypromo_cost_dr := myrow.cost_dr - mypromo_disc;

      ELSIF mypromo_disc_type = 's' THEN -- promo diskon rs

        IF COALESCE(mypromo_disc_percent,0) > 0 THEN
          mypromo_disc := mypromo_disc_percent * myrow.sales_rs / 100;
        ELSE
          mypromo_disc := LEAST(COALESCE(mypromo_disc_amount,0), myrow.sales_rs);
        END IF;
        mypromo_sales_rs := myrow.sales_rs - mypromo_disc;

      ELSIF mypromo_disc_type = 'd' THEN -- promo diskon all

        IF COALESCE(mypromo_disc_percent,0) > 0 THEN
          mypromo_disc := mypromo_disc_percent * (myrow.cost_dr + myrow.sales_rs) / 100;
        ELSE
          mypromo_disc := LEAST(COALESCE(mypromo_disc_amount,0), myrow.cost_dr + myrow.sales_rs);
          IF (myrow.cost_dr + myrow.sales_rs) > 0 THEN
            mypromo_disc_percent := (mypromo_disc / (myrow.cost_dr + myrow.sales_rs)) * 100;
          ELSE
            mypromo_disc_percent := 0;
          END IF;
        END IF;
        mypromo_cost_dr  := myrow.cost_dr  - (mypromo_disc_percent * myrow.cost_dr  / 100);
        mypromo_sales_rs := myrow.sales_rs - (mypromo_disc_percent * myrow.sales_rs / 100);

      END IF;

      -- diskon dr diambil dari cost_dr SETELAH kena diskon promo (kalau ada)
      diskon        := mypromo_disc + (mypromo_cost_dr * (NEW.disc_value/100));
      myrow.cost_dr := mypromo_cost_dr - (mypromo_cost_dr * (NEW.disc_value/100));
      myrow.sales_rs := mypromo_sales_rs;

      -- kalau tidak ada promo yang berlaku untuk tindakan ini, ini otomatis jadi persis skema 'f' (diskon dr murni)
      IF mypromo_disc_type IS NULL THEN
        NEW.disc_type := 'f';
      END IF;

	IF TG_OP = 'UPDATE' THEN 
		IF current_setting('app.skip_ftaiu_patient_tindakan', true) IS DISTINCT FROM 'true' THEN
	      PERFORM set_config('app.skip_ftaiu_patient_tindakan', 'true', true);
	      UPDATE patient_tindakan
	         SET disc_type = NEW.disc_type
	       WHERE ptid = NEW.ptid;
	      PERFORM set_config('app.skip_ftaiu_patient_tindakan', 'false', true);
	    END IF;
	END IF;

    END IF;
          	
    mytarif       := mytarif - diskon;  
      
    NEW.is_tub = NEW.disc_type;
  END IF;

  --BEGIN : KEBIJAKAN TARIF AINI 
  --3) C.tarif dibebaskan dengan persetujuan direksi
  --7) G.Her Koreksi
  IF NEW.kebijakan_tarif = 3 OR NEW.kebijakan_tarif = 7 THEN 
  	diskon		:=mytarif;
  	mytarif		:=0;
    myrow.cost_dr := 0;
    myrow.sales_rs := 0;
    NEW.is_tub = 'd';
  END IF;
  --END : KEBIJAKAN TARIF
    
  -- kalo bth dokter tampil di bill
  IF myrow.is_req_doctor is NULL OR myrow.is_req_doctor <> 't' THEN
    namatindakan := myrow.tdkname;
  ELSE
    IF NEW.doctor_id = 0 THEN
      RAISE EXCEPTION 'TINDAKAN MEMBUTUHKAN DOKTER. PILIH DOKTER YANG MELAKUKAN TINDAKAN.';
    END IF;       
    SELECT INTO namadokter nama FROM list_dokter WHERE pid = NEW.doctor_id;
    IF NOT FOUND THEN    
      namadokter   := '';
      namatindakan := myrow.tdkname;
    ELSE
      namatindakan  := myrow.tdkname||' ['||namadokter||']';
    END IF;
  END IF;

  IF NEW.kebijakan_tarif = 7 THEN
  	namatindakan  := namatindakan||'[Tindakan Her Koreksi]';
  END IF;
  
  mytarif          		:= (mytarif*NEW.jumlah);
  myskb      			:= myskb * NEW.jumlah;
  myreal_amount   		:= myreal_amount * NEW.jumlah;
  myrow.cost_dr    		:= myrow.cost_dr * NEW.jumlah;
  myrow.cost_jp    		:= myrow.cost_jp * NEW.jumlah;
  myrow.cost_other 		:= myrow.cost_other * NEW.jumlah;
  myrow.sales_rs   		:= myrow.sales_rs * NEW.jumlah;
  diskon      			:= diskon * NEW.jumlah;
  myrow.cost_dr_orig    := myrow.cost_dr_orig * NEW.jumlah;
  myrow.sales_rs_orig   := myrow.sales_rs_orig * NEW.jumlah;
  myrow.kso      		:= myrow.kso * NEW.jumlah;
  myrow.kso_orig    	:= myrow.kso_orig * NEW.jumlah;
  myrow.sales_bahp      := myrow.sales_bahp * NEW.jumlah;
  myrow.sales_bahp_orig := myrow.sales_bahp_orig * NEW.jumlah;
  
  IF TG_OP = 'UPDATE' THEN 
     IF OLD.is_mcu = 't' THEN
        /*SELECT INTO mykel c.tarif, c.cost_dr, c.sales_rs, d.persentase_pengurang_tarif, c.cost_jp -- ADD ihsan cost_jp
        FROM mcu_pasien a
             JOIN mcu_paket_d b ON b.mpid=a.mpid AND b.mmid=0
             JOIN mcu_dokter d ON d.mpaid = NEW.mpaid AND d.mpdid = b.mpdid 
             JOIN mcu_paket_list c ON c.mpdid=b.mpdid AND c.pttid=OLD.ptiid
        WHERE a.regpid=OLD.regpid;
        */
        -- BG-236470-TC98462-Error_Edit_Penjamin[AI] START
        -- FIX: mcu_paket_list.pttid sudah tidak ada di skema (root cause error
        -- "column c.pttid does not exist"). Diganti pola yang sudah terbukti
        -- benar & aktif dipakai di cabang INSERT fungsi ini (lihat SELECT INTO
        -- myrow_mcu di bawah, beberapa ratus baris setelah ini) -- mencocokkan
        -- lewat mcudid (FK langsung patient_tindakan.mcudid -> mcu_dokter.mcudid),
        -- tanpa perlu mcu_paket_list/mcu_module/ptiid sama sekali.
        -- Sudah diuji read-only ke 72.299 baris is_mcu=true production
        -- (db_sentracibinong_01072026): 100% tepat 1 match, 0 ambigu, 0 not-found.
        SELECT INTO mykel b.cost_dr, b.sales_rs, b.cost_jp
        FROM mcu_dokter a
             JOIN mcu_paket_d b ON a.mpdid = b.mpdid
        WHERE a.mcudid = NEW.mcudid;
        -- BG-236470-TC98462-Error_Edit_Penjamin[AI] END
            
        myrow.cost_dr    = mykel.cost_dr;
        myrow.sales_rs   = mykel.sales_rs + mykel.cost_jp; -- ADD ihsan cost_jp
        myrow.cost_jp	 = mykel.cost_jp; -- ADD ihsan cost_jp
        myrow.cost_other = 0;  
        myrow.sales_bahp = 0;
        myskb := 0;   
            
        IF NEW.persentase_pengurang_tarif > 0 THEN        
           myrow.cost_dr    = 0;
        END IF;
     
        UPDATE bill_patient_row SET 
               doctor_id=NEW.doctor_id 
               , amount = 0 
               , potongan = 0 
               , discount = 0 
               , skb_amount = 0
               , cost_dr = myrow.cost_dr 
               , sales_rs = myrow.sales_rs
               , cost_jp = 0
               , cost_other = 0
               , sales_bahp = 0
               -- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] START
               , cost_dr_orig = myrow.cost_dr
               , sales_rs_orig = myrow.sales_rs
               , cost_jp_orig = 0
               , cost_other_orig = 0
               , sales_bahp_orig = 0
               -- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] END
               , kso = myrow.kso 
               , kso_orig = myrow.kso_orig
               , is_gross_net = myrow.is_gross_net
               , unit_cost = myrow.unit_cost
        WHERE bphid=mybphid AND regpid=OLD.regpid AND bill_id=OLD.ptid; 
     ELSE
        IF NEW.is_oncall IS TRUE THEN
             --perubahan kenaikan tarif
             mytarif    		:= mytarif + ((NEW.persentase_penambah_tarif/100) * mytarif);
             myreal_amount    	:= myreal_amount + ((NEW.persentase_penambah_tarif/100) * myreal_amount);
             myrow.cost_dr    	:= myrow.cost_dr + ((NEW.persentase_penambah_tarif/100) * myrow.cost_dr);
             myrow.sales_rs   	:= myrow.sales_rs + ((NEW.persentase_penambah_tarif/100) * myrow.sales_rs);
             myrow.cost_jp    	:= myrow.cost_jp + ((NEW.persentase_penambah_tarif/100) * myrow.cost_jp);
             myrow.cost_other 	:= myrow.cost_other + ((NEW.persentase_penambah_tarif/100) * myrow.cost_other);
             myrow.sales_bahp   := myrow.sales_bahp + ((NEW.persentase_penambah_tarif/100) * myrow.sales_bahp);
             diskon     		:= diskon + ((NEW.persentase_penambah_tarif/100) * diskon);
             myrow.cost_dr_orig  := myrow.cost_dr_orig + ((NEW.persentase_penambah_tarif/100) * myrow.cost_dr_orig);
             myrow.sales_rs_orig := myrow.sales_rs_orig + ((NEW.persentase_penambah_tarif/100) * myrow.sales_rs_orig);
             myrow.cost_jp_orig    	:= myrow.cost_jp_orig + ((NEW.persentase_penambah_tarif/100) * myrow.cost_jp_orig);
             myrow.cost_other_orig 	:= myrow.cost_other_orig + ((NEW.persentase_penambah_tarif/100) * myrow.cost_other_orig);
             myrow.sales_bahp_orig   := myrow.sales_bahp_orig + ((NEW.persentase_penambah_tarif/100) * myrow.sales_bahp_orig);
             myrow.kso    		:= myrow.kso + ((NEW.persentase_penambah_tarif/100) * myrow.kso);
             myrow.kso_orig 	:= myrow.kso_orig + ((NEW.persentase_penambah_tarif/100) * myrow.kso_orig);
        
        END IF;
        
        IF NEW.doctor_id >= 0 THEN
             myrow.sales_rs := myrow.sales_rs + myrow.cost_dr;
             myrow.sales_rs_orig := myrow.sales_rs_orig + myrow.cost_dr_orig;
             myrow.cost_dr  := 0;
             myrow.cost_dr_orig  := 0;
        END IF;
        
        -- kondisi kalau paket rawat
        IF COALESCE(NEW.ppid) > 0 THEN
            -- cek paketnya masih ada atau udah di hapus
            SELECT INTO myppid, myprid ppid, prid FROM paket_pasien WHERE regpid = NEW.regpid AND ppid = NEW.ppid;
            
            IF COALESCE(myppid) > 0 THEN
                NEW.mpaid = myppid;
                my_is_paket := 't';
            	
                SELECT INTO myrow_paket *
                FROM paket_rawat_detail
                WHERE prid = myprid AND hcid = myrow.hcid AND fgid = myrow.fgid 
                        AND bphid = mybphid AND item_id = NEW.ptiid;
                                 
                SELECT INTO mycoaid_doctor_in,mycoaid_doctor_out coaid_doctor,coaid_doctor_out FROM paket_rawat WHERE prid = myprid;                                 

                mytarif 			:= 0;
                myskb = 0;
                myrow.cost_dr 		:= myrow_paket.cost_dr;
                myrow.sales_rs 		:= 0;
                myrow.sales_paket	:= myrow_paket.sales_rs;
                myrow.cost_jp 		:= 0;
                myrow.sales_bahp 	:= 0;
                myrow.cost_other 	:= 0;
                
                mycoaid_paket_sales = mycoaid;
                mycoaid_paket_cost = mycoaid_cost; 
                IF is_rawin='t' THEN
                    mycoaid_doctor_paket := mycoaid_doctor_in;
                ELSE
                    mycoaid_doctor_paket := mycoaid_doctor_out;
                END IF;
            END IF;
        END IF;
        
        UPDATE bill_patient_row SET 
               doctor_id=NEW.doctor_id 
               , amount = mytarif 
               , potongan = 0 
               , discount = diskon 
               , skb_amount = myskb
               , cost_dr = myrow.cost_dr 
               , sales_rs = myrow.sales_rs
               , cost_jp = myrow.cost_jp 
               , cost_other = myrow.cost_other 
               , sales_bahp = myrow.sales_bahp 
               , cost_dr_orig = myrow.cost_dr_orig
               , sales_rs_orig = myrow.sales_rs_orig
               , cost_jp_orig = myrow.cost_jp_orig
               , cost_other_orig = myrow.cost_other_orig
               , sales_bahp_orig = myrow.sales_bahp_orig 
               , kso = myrow.kso 
               , kso_orig = myrow.kso_orig
               , is_gross_net = myrow.is_gross_net
               , unit_cost = myrow.unit_cost
               , bill_type = NEW.disc_type -- FT-219789-TC89033-penyesuaian_diskon_tindakan
        WHERE bphid=mybphid AND regpid=OLD.regpid AND bill_id=OLD.ptid;   
     END IF;
  ELSE -- INSERT
    --cari coaid
    SELECT INTO is_consul is_konsul 
    FROM poly_tdk_list 
    WHERE ptiid = NEW.ptiid;
      
    IF is_consul IS TRUE THEN
      IF is_rawin='t' OR mydept_id = 18 THEN
          coatype := 'consult_in';
      ELSE
          coatype := 'consult_out';
      END IF;
    ELSE
      IF is_rawin='t' OR mydept_id = 18 THEN
          coatype := 'treatment_in';
      ELSE
          coatype := 'treatment_out';
      END IF;
    END IF;
        
    IF is_consul IS TRUE THEN
       SELECT INTO mycoaid,mycoaid_cost,mycoaid_charges,mycoaid_doctor coaid,coaid_cost, coaid_provision, coaid_doctor
       FROM v_coaid_konsultasi a 
       WHERE a.ptiid=NEW.ptiid AND a.did = NEW.did AND a.mytype=coatype;       
      -- RAISE EXCEPTION 'myreal_amount %,  myrow.sales_rs %, myrow.cost_dr %, myrow.cost_jp %, myrow.cost_other %, diskon %',myreal_amount,  myrow.sales_rs, myrow.cost_dr,myrow.cost_jp,myrow.cost_other, diskon;
       
    ELSE
         SELECT INTO mycoaid,mycoaid_cost,mycoaid_charges,mycoaid_doctor coaid,coaid_cost, coaid_provision, coaid_doctor
         FROM v_coaid_tindakan a 
         WHERE a.ptiid=NEW.ptiid AND a.did = NEW.did AND a.mytype=coatype;
    END IF;

     IF mycoaid IS NULL THEN
        IF coatype = 'consult_in' OR coatype = 'consult_out' THEN
           RAISE EXCEPTION 'COAID FOR CONSULTATION IS NOT SET.';
        ELSE 
           RAISE EXCEPTION 'COAID FOR TREATMENT IS NOT SET. ';
        END IF;
     END IF;
   
      IF is_rawin = 't' OR mydept_id = 18 THEN      
      	SELECT INTO mycoaid_cost_jp coaid FROM department_coa WHERE did = NEW.did AND mytype = 'jp_in';        
      	SELECT INTO mycoaid_sales_bahp coaid FROM department_coa WHERE did = NEW.did AND mytype = 'bahp_in';        
      	SELECT INTO mycoaid_cost_other coaid FROM department_coa WHERE did = NEW.did AND mytype = 'other_in';        
      ELSE      
      	SELECT INTO mycoaid_cost_jp coaid FROM department_coa WHERE did = NEW.did AND mytype = 'jp_out';        
      	SELECT INTO mycoaid_sales_bahp coaid FROM department_coa WHERE did = NEW.did AND mytype = 'bahp_out';        
      	SELECT INTO mycoaid_cost_other coaid FROM department_coa WHERE did = NEW.did AND mytype = 'other_out';        
      END IF;
   
  IF myrow.is_custom_pos THEN
      		
      			IF myrow.tipe_sub=1 THEN
                		mypplid_tindakan := COALESCE(myrow.pplid_medik,mypplid.pplid_medik);
                ELSE
                		mypplid_tindakan := COALESCE(myrow.pplid_keperawatan,mypplid.pplid_keperawatan);
                END IF;
                
                mypplid_bhp := mypplid_tindakan; --COALESCE(myrow.pplid_bhp, mypplid.pplid_bhp);--perubahan 20-08-2019 sesuai tindakannya 
                
                IF COALESCE(myrow.cost_jp,0) > 0 THEN
                          mypplid_jp := COALESCE(myrow.pplid_keperawatan,mypplid.pplid_keperawatan);
                END IF;
                
      ELSE
      			IF myrow.tipe_sub=1 THEN
      					mypplid_tindakan := mypplid.pplid_medik;
                ELSE
                		mypplid_tindakan := mypplid.pplid_keperawatan;
                END IF;
                
                mypplid_bhp := mypplid_tindakan;--mypplid.pplid_bhp;--perubahan 20-08-2019 sesuai tindakannya 
                
                IF COALESCE(myrow.cost_jp,0) > 0 THEN
                          mypplid_jp := mypplid.pplid_keperawatan;
                END IF;
                
      END IF;
      
   --jika pasien oncall data kenaikannya adaan
   IF NEW.is_oncall IS TRUE THEN
         --perubahan kenaikan tarif
         mytarif    := mytarif + ((NEW.persentase_penambah_tarif/100) * mytarif);
         myreal_amount    := myreal_amount + ((NEW.persentase_penambah_tarif/100) * myreal_amount);
         myrow.cost_dr    := myrow.cost_dr + ((NEW.persentase_penambah_tarif/100) * myrow.cost_dr);
         myrow.sales_rs   := myrow.sales_rs + ((NEW.persentase_penambah_tarif/100) * myrow.sales_rs);
         myrow.cost_jp    := myrow.cost_jp + ((NEW.persentase_penambah_tarif/100) * myrow.cost_jp);
         myrow.cost_other := myrow.cost_other + ((NEW.persentase_penambah_tarif/100) * myrow.cost_other);
         myrow.sales_bahp := myrow.sales_bahp + ((NEW.persentase_penambah_tarif/100) * myrow.sales_bahp);
         
         diskon     := diskon + ((NEW.persentase_penambah_tarif/100) * diskon);
         
         myrow.cost_dr_orig    := myrow.cost_dr_orig + ((NEW.persentase_penambah_tarif/100) * myrow.cost_dr_orig);
         myrow.sales_rs_orig := myrow.sales_rs_orig + ((NEW.persentase_penambah_tarif/100) * myrow.sales_rs_orig);
         myrow.cost_jp_orig    := myrow.cost_jp_orig + ((NEW.persentase_penambah_tarif/100) * myrow.cost_jp_orig);
         myrow.cost_other_orig := myrow.cost_other_orig + ((NEW.persentase_penambah_tarif/100) * myrow.cost_other_orig);
         myrow.sales_bahp_orig := myrow.sales_bahp_orig + ((NEW.persentase_penambah_tarif/100) * myrow.sales_bahp_orig);
         myrow.kso    := myrow.kso + ((NEW.persentase_penambah_tarif/100) * myrow.kso);
         myrow.kso_orig := myrow.kso_orig + ((NEW.persentase_penambah_tarif/100) * myrow.kso_orig);
        
    END IF;
        
    IF NEW.doctor_id >= 0 THEN
      myrow.sales_rs := myrow.sales_rs + myrow.cost_dr;
      myrow.sales_rs_orig := myrow.sales_rs_orig + myrow.cost_dr_orig;
      myrow.cost_dr  := 0;
      myrow.cost_dr_orig  := 0;
    END IF;
    
    IF NEW.is_mcu = 't' THEN      
      /*
      -- untuk MCU, COA nya diambil dari master data department MCU   
      IF is_consul IS TRUE THEN
        SELECT INTO mycoaid coaid FROM department_coa WHERE mytype = 'consult_out' AND did = 27;
        SELECT INTO mycoaid_cost coaid_cost FROM department_coa WHERE mytype = 'consult_out' AND did = 27;   
        SELECT INTO mycoaid_charges coaid_provision FROM department_coa WHERE mytype = 'consult_out' AND did = 27;
      ELSE
        SELECT INTO mycoaid coaid FROM department_coa WHERE mytype = 'treatment_out' AND did = 27;
        SELECT INTO mycoaid_cost coaid_cost FROM department_coa WHERE mytype = 'treatment_out' AND did = 27;   
        SELECT INTO mycoaid_charges coaid_provision FROM department_coa WHERE mytype = 'treatment_out' AND did = 27;
      END IF;
      
      IF is_rawin = 't' THEN      
      	SELECT INTO mycoaid_cost_jp coaid FROM department_coa WHERE did = 27 AND mytype = 'jp_in';        
      	SELECT INTO mycoaid_sales_bahp coaid FROM department_coa WHERE did = 27 AND mytype = 'bahp_in';        
      	SELECT INTO mycoaid_cost_other coaid FROM department_coa WHERE did = 27 AND mytype = 'other_in';        
      ELSE      
      	SELECT INTO mycoaid_cost_jp coaid FROM department_coa WHERE did = 27 AND mytype = 'jp_out';        
      	SELECT INTO mycoaid_sales_bahp coaid FROM department_coa WHERE did = 27 AND mytype = 'bahp_out';        
      	SELECT INTO mycoaid_cost_other coaid FROM department_coa WHERE did = 27 AND mytype = 'other_out';        
      END IF;
            
      IF mycoaid IS NULL OR mycoaid_cost IS NULL OR mycoaid_charges IS NULL THEN
          RAISE EXCEPTION 'Data gagal simpan. Pastikan set COA pada master data Departemen MCU sudah benar.';
      END IF;
      */
      
      SELECT INTO mypplid_tindakan, mypplid_bhp, mypplid_jp pplid_medik, pplid_bhp, pplid_keperawatan FROM department WHERE did=27;
      
      SELECT INTO mycoaid_sales_mcu, mycoaid_cost_mcu, mycoaid_doctor_mcu b.coaid, b.coaid_cost, b.coaid_doctor
      FROM department a, department_coa b, poly_tdk_list c, poly_tdk_list_sub x, poly_tdk_sub d
      WHERE a.did = b.did AND a.did = d.did AND
            c.ptiid = x.ptiid AND x.ptsid = d.ptsid AND b.mytype::text = 'mcu' 
            AND c.ptiid=NEW.ptiid AND b.did = NEW.did;
            
      SELECT INTO myrow_mcu a.mpaid,c.module_name, b.cost_dr, b.sales_rs, b.cost_jp -- ADD ihsan cost_jp
      FROM mcu_dokter a, mcu_paket_d b, mcu_module c
      WHERE a.mpdid = b.mpdid AND b.mmid = c.mmid AND a.mcudid = NEW.mcudid;
      
      namatindakan := myrow_mcu.module_name;
      mytarif          = 0;
      myrow.cost_dr    = myrow_mcu.cost_dr;
      myrow.cost_dr_orig = myrow_mcu.cost_dr;   -- TAMBAH: orig ikut share dokter paket MCU
--      myrow.sales_rs   = myrow_mcu.sales_rs;
      myrow.sales_rs   = myrow_mcu.sales_rs + myrow_mcu.cost_jp; -- ADD ihsan cost_jp
      -- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] START
      -- sales_rs_orig harus ikut cost_jp seperti sales_rs, kalau tidak JP hilang saat Simpan View Bill (reset ke *_orig)
      myrow.sales_rs_orig = myrow_mcu.sales_rs + myrow_mcu.cost_jp;
      -- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] END
      myrow.cost_jp    = myrow_mcu.cost_jp; -- ADD ihsan cost_jp
      -- myrow.cost_jp    = 0; -- ADD ihsan cost_jp
      myrow.cost_other = 0;
      myrow.sales_bahp = 0;
      my_is_paket      = 't'; 
      myskb 		   = 0;
            
      IF NEW.persentase_pengurang_tarif > 0 THEN
         myrow.cost_dr    = 0;
      END IF;
      -- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] START
      -- *_orig disamakan dengan nilai paket final (termasuk pengurang tarif)
      myrow.cost_dr_orig    = myrow.cost_dr;
      myrow.sales_bahp_orig = 0;
      -- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] END
    ELSE
      my_is_paket      = 'f';
      
      SELECT INTO mycoaid_sales_mcu, mycoaid_cost_mcu,mycoaid_doctor_mcu NULL, NULL, NULL;
      
    END IF;

    IF NEW.is_tambahan_kasir IS TRUE THEN
      mytitle := '(Tambahan dari Kasir)';
    ELSE
      mytitle := NULL;
    END IF;

    ----------------------------------------------------------------------------------
    ---custom COA per tindakan
    ----------------------------------------------------------------------------------
    IF ((COALESCE(myrow.coaid,0) <> 0) AND (COALESCE(myrow.coaid_inpatient,0) <> 0)) THEN
      IF is_rawin = 't' OR mydept_id = 18 THEN
        mycoaid_charges = myrow.coaid_provision;
        mycoaid_cost = myrow.coaid_cost_inpatient;
        mycoaid = myrow.coaid_inpatient;
        mycoaid_cost_jp = myrow.coaid_cost_jp_in;
        mycoaid_cost_other = myrow.coaid_cost_other_in;
        mycoaid_sales_bahp = myrow.coaid_sales_bahp_in;
        mycoaid_doctor = myrow.coaid_doctor_in;
      ELSE
        mycoaid_charges = myrow.coaid_provision;
        mycoaid_cost = myrow.coaid_cost;
        mycoaid = myrow.coaid;
        mycoaid_cost_jp = myrow.coaid_cost_jp_out;
        mycoaid_cost_other = myrow.coaid_cost_other_out;
        mycoaid_sales_bahp = myrow.coaid_sales_bahp_out; 
        mycoaid_doctor = myrow.coaid_doctor_out;           
      END IF;
    END IF;
	
    -- kondisi kalau paket rawat
    IF COALESCE(NEW.ppid) > 0 THEN
    	-- cek paketnya masih ada atau udah di hapus
    	SELECT INTO myppid, myprid ppid, prid FROM paket_pasien WHERE regpid = NEW.regpid AND ppid = NEW.ppid;
        
        IF COALESCE(myppid) > 0 THEN
        	NEW.mpaid = myppid;
        	my_is_paket := 't';
        	
            SELECT INTO myrow_paket *
            FROM paket_rawat_detail
            WHERE prid = myprid AND hcid = myrow.hcid AND fgid = myrow.fgid 
            		AND bphid = mybphid AND item_id = NEW.ptiid;
                               
            SELECT INTO mycoaid_doctor_in,mycoaid_doctor_out coaid_doctor,coaid_doctor_out FROM paket_rawat WHERE prid = myprid;

            mytarif 			:= 0;
      		myskb = 0;
            myrow.cost_dr 		:= myrow_paket.cost_dr;
            myrow.sales_rs 		:= 0;
            myrow.sales_paket	:= myrow_paket.sales_rs;
            myrow.cost_jp 		:= 0;
            myrow.sales_bahp 	:= 0;
            myrow.cost_other 	:= 0;
            
            mycoaid_paket_sales = mycoaid;
            mycoaid_paket_cost = mycoaid_cost; 
            IF is_rawin='t' THEN
                mycoaid_doctor_paket := mycoaid_doctor_in;
            ELSE
                mycoaid_doctor_paket := mycoaid_doctor_out;
            END IF;
        END IF;
    END IF;

    INSERT INTO bill_patient_row (
        real_amount,coaid_charges,coaid_cost
        ,coaid,gmtid,regpid,bphid,bill_id
        ,doctor_id,amount,numcount,discount,skb_amount
        ,title, description,modify_id,create_id
        ,input_date,bill_type,cost_dr,cost_jp,cost_other,sales_rs, sales_bahp
        ,cost_dr_orig,cost_jp_orig,cost_other_orig,sales_rs_orig, sales_bahp_orig
        , is_paket, base_id,is_dijamin,fgid,ifirm_id,ppid,kso,kso_orig
        ,coaid_cost_jp, coaid_cost_other, coaid_sales_bahp
        ,is_gross_net,kebijakan_tarif, periode_id, coaid_mcu_sales, coaid_mcu_cost, coaid_doctor_mcu,
    	sales_paket, coaid_paket_sales, coaid_paket_cost, pplid, pplid_bhp, pplid_jp,coaid_doctor,coaid_doctor_paket, unit_cost)
    VALUES (
        myreal_amount,mycoaid_charges,mycoaid_cost
        ,mycoaid,myrow.gmtid,NEW.regpid,mybphid,NEW.ptid
        ,NEW.doctor_id,(mytarif),NEW.jumlah,diskon,myskb
        ,mytitle, namatindakan,NEW.modify_id,NEW.create_id
        ,NEW.tgl_tindakan,NEW.is_tub
        ,myrow.cost_dr,myrow.cost_jp,myrow.cost_other,myrow.sales_rs, myrow.sales_bahp
        ,myrow.cost_dr_orig,myrow.cost_jp,myrow.cost_other,myrow.sales_rs_orig, myrow.sales_bahp_orig
        , my_is_paket, NEW.ptiid,is_dijaminnya, myfgid,myifirm_id,NEW.mpaid, myrow.kso, myrow.kso_orig
        ,mycoaid_cost_jp, mycoaid_cost_other, mycoaid_sales_bahp
        ,myrow.is_gross_net,NEW.kebijakan_tarif, myrow.periode_id,mycoaid_sales_mcu, mycoaid_cost_mcu,mycoaid_doctor_mcu,
        myrow.sales_paket, mycoaid_paket_sales, mycoaid_paket_cost, mypplid_tindakan, mypplid_bhp, mypplid_jp,mycoaid_doctor,mycoaid_doctor_paket, myrow.unit_cost);

    --insert alat bila ada
    IF myrow.eqid IS NOT NULL AND mydept_id <> 27 THEN
      SELECT INTO myetid a.etid 
      FROM equipment_tarif a
      WHERE a.eqid=myrow.eqid AND a.hcid=myrow.hcid AND a.fgid = myfgid AND
      		a.periode_id < myrow.periode_id AND is_active IS TRUE AND tarif_khusus > 0
      ORDER BY periode_start DESC
      LIMIT 1;
      
      -- kalau harga kosong coba cek ke group tarif umum
      IF myetid IS NULL THEN      
          SELECT INTO myetid a.etid 
          FROM equipment_tarif a
          WHERE a.eqid=myrow.eqid AND a.hcid=myrow.hcid AND a.fgid = 1 AND
                a.periode_id < myrow.periode_id AND is_active IS TRUE AND tarif_khusus > 0
          ORDER BY periode_start DESC
          LIMIT 1;
      END IF;
      
      IF myetid IS NOT NULL THEN
        INSERT INTO patient_alat (etid,eqid,regpid,tgl_pakai,doctor_id,did,ptid,create_id,modify_id,is_tambahan_kasir)
        VALUES (myetid,myrow.eqid,NEW.regpid,NEW.tgl_tindakan,NEW.doctor_id,myrow.did,NEW.ptid,NEW.create_id,NEW.create_id, NEW.is_tambahan_kasir);
      ELSE
        RAISE EXCEPTION 'NO EQUIPMENT TARIFF FOUND WITH EQID:% AND HCID:%',myrow.eqid,myrow.hcid;
      END IF;
    END IF;
  
  END IF;
  
  RETURN NEW;

END;

$function$
