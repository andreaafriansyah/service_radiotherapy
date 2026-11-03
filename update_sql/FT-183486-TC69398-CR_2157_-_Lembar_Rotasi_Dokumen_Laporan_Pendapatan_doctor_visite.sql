DECLARE
  myrow RECORD;
  myrew RECORD;
  cekrow RECORD;
  tubrow RECORD;
  myifirm_id regpatient.ifirm_id%TYPE;
  patient_pid regpatient.pid%TYPE;
  jml_visitee_max NUMERIC := 2;
  new_hcid INT4;
  jm numeric(14, 2);
  cekclass hotel_class.is_icu%TYPE;
  xdescripton VARCHAR;
  myfgid INTEGER;
  confignya configs_rs.data%TYPE;
  is_citonya numeric(14, 2) := 0;
  is_dijaminnya boolean;

  mycoaid INTEGER;
  mycoaid_cost INTEGER;
  mycoaid_charges INTEGER;
  dr_cost emp.stdrate%TYPE;
  mydid INTEGER;
  mystatus regpatient.bill_status%TYPE;

  myuse_skb BOOL;
  myskb numeric(14, 2) := 0;

  mytarif numeric(14, 2);
  dibayar numeric(14, 2);

  tarif_dr numeric(14, 2);
  tarif_rs numeric(14, 2);

  discount numeric(14, 2);
  bill_type VARCHAR := 'n';

  ada INTEGER;

  myinput_date TIMESTAMP;
  visite_soap BOOLEAN := 'f';

  replace_doc_fee numeric(14, 2);

  is_gross_net BOOLEAN := 'f';
  
  doc_ttid INTEGER;

BEGIN

  IF TG_OP = 'DELETE' THEN
    SELECT INTO ada bprid FROM bill_patient_row WHERE bphid = 8 AND bill_id = OLD.kdid;
    IF NOT FOUND THEN
      RETURN NULL;
    END IF;

    DELETE FROM bill_patient_row WHERE bphid = 8 AND bill_id = OLD.kdid;
    RETURN NULL;
  END IF;

  SELECT INTO visite_soap data FROM configs_rs WHERE confname = 'visite_soap';
  IF NEW.status <> '1' AND visite_soap = 't' THEN
    RETURN NEW;
  END IF;

  SELECT INTO myifirm_id, patient_pid a.ifirm_id, a.pid FROM regpatient a WHERE a.regpid = NEW.regpid;

  -- nentuin fgid
  IF myifirm_id IS NULL THEN 
    is_dijaminnya := FALSE;
    myfgid := 1;
  ELSE
    is_dijaminnya := TRUE;
    SELECT INTO myfgid b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = NEW.regpid;
  END IF;
    
    SELECT INTO myinput_date get_tanggal_periode_tarif(NEW.regpid, NEW.tgl_kunjungan);
    
    --nentuin tarif
    SELECT INTO myrow b.dtvid,b.pid,b.hcid,b.status,
           (COALESCE(b.tarif_khusus,0) + COALESCE(b.tarif_khusus_p,0)) AS tarif_khusus,
           a.nama,(SELECT c.is_discharged FROM regpatient c WHERE c.regpid=NEW.regpid) AS patient_discharged,
           get_effective_hcid(NEW.hcid,NEW.regpid) AS real_hcid,
           (SELECT ifirm_id FROM regpatient WHERE regpid=NEW.regpid) as ifirm_id
           ,b.tarif_khusus AS mydr_cost
           ,b.tarif_khusus_p AS myrs_cost
           , b.skb, b.periode_id           
    FROM doctor_tarif_visite b,list_dokter a, emp f
    WHERE b.pid=a.pid AND a.pid=f.pid AND b.pid=NEW.pid AND b.hcid=NEW.hcid AND b.fgid = myfgid
        AND periode_start <= myinput_date AND is_active ='t' 
            AND (COALESCE(b.tarif_khusus,0) + COALESCE(b.tarif_khusus_p,0)) > 0 
    ORDER BY periode_start DESC 
    LIMIT 1;
        
    IF NOT FOUND OR myrow.tarif_khusus = 0 THEN
      
      myfgid = 1;
    
        --cek config setting true false
        SELECT INTO confignya data 
        FROM configs_rs a where a.confname = 'visite_tanpa_standarisasi';  
        
        --jika config ga ada
        IF confignya IS NULL OR confignya = '' THEN
          RAISE EXCEPTION '<script language="javascript">alert("Settingan general setup config lab null, cek tarif gagal");history.go(-1);</script>';
        END IF;  
        
        IF confignya = 't' AND confignya = 'f' THEN
          RAISE EXCEPTION '<script language="javascript">alert("Settingan general setup config radiologi bukan f / t, cek tarif gagal");history.go(-1);</script>';
        END IF;
        
        SELECT INTO myrow b.dtvid,b.pid,b.hcid,b.status,
               (COALESCE(b.tarif_khusus,0) + COALESCE(b.tarif_khusus_p,0)) AS tarif_khusus,
               a.nama,(SELECT c.is_discharged FROM regpatient c WHERE c.regpid=NEW.regpid) AS patient_discharged,
               get_effective_hcid(NEW.hcid,NEW.regpid) AS real_hcid,
               (SELECT ifirm_id FROM regpatient WHERE regpid=NEW.regpid) as ifirm_id
               ,b.tarif_khusus AS mydr_cost
               ,b.tarif_khusus_p AS myrs_cost
               , b.skb, b.periode_id, b.unit_cost
        FROM doctor_tarif_visite b,list_dokter a, emp f
        WHERE b.pid=a.pid AND a.pid=f.pid AND b.pid=NEW.pid AND b.hcid=NEW.hcid AND b.fgid = myfgid
                AND periode_start <= myinput_date AND is_active ='t' 
                AND (COALESCE(b.tarif_khusus,0) + COALESCE(b.tarif_khusus_p,0)) > 0 
        ORDER BY periode_start DESC 
        LIMIT 1;
        
        IF NOT FOUND OR myrow.tarif_khusus = 0 THEN
            --RAISE EXCEPTION '<script language="javascript">alert("Cek Tarif.");history.go(-1);</script>';
            RETURN NEW;
        END IF;
    END IF;
        
    IF is_billable(NEW.regpid)=FALSE AND NEW.is_addcomponent=FALSE THEN   
      RETURN NEW;
    END IF;
   

    SELECT INTO jml_visitee_max ROUND(data::numeric,0) FROM configs_rs WHERE confname='visitee_max';    
    IF NOT FOUND THEN
      jml_visitee_max := 1;
    END IF;
   
              
    -- cek kalo dari ICU
    SELECT INTO cekclass b.is_icu FROM regpatient a, hotel_class b WHERE b.hcid=NEW.hcid AND a.regpid=NEW.regpid;
        
    --RAISE EXCEPTION 'cekclass : %' , cekclass;       
    --IF cekclass IS NOT TRUE THEN
    
       -- cek kalo dokter sudah pernah visit di hari yg sama, cek nya ke bill_patient_row aja       
       SELECT INTO cekrow COUNT(*) AS jml
       FROM bill_patient_row 
       WHERE date(input_date)=date(NEW.tgl_kunjungan) AND bphid = 8 AND regpid=NEW.regpid AND doctor_id=NEW.pid and bill_id<>NEW.kdid;       
      
       -- +1 karena di tambah yg mau di input
       IF cekrow.jml IS NOT NULL AND (COALESCE(cekrow.jml,0) + 1) > jml_visitee_max THEN -- udah visite, lewat
          RETURN NEW;
       END IF;
       
    --END IF;
    --======================COAID=================
    SELECT INTO mydid b.did FROM doctor_dept b, emp c WHERE b.empid=c.empid AND
    c.pid=NEW.pid LIMIT 1;
    IF NOT FOUND THEN
      mydid := 28;
    END IF;
   
    --cari coaid konsul inpatient
    SELECT INTO mycoaid,mycoaid_cost,mycoaid_charges coaid, coaid_cost,coaid_provision
    FROM department_coa a WHERE a.did=mydid AND a.mytype='consult_in';

    IF NOT FOUND THEN
      RAISE EXCEPTION 'trigger kunjungan_dokter: belum ada COA untuk visitee dokter. did=%',mydid;
    END IF;
        
    IF TG_OP = 'UPDATE' THEN
      --SELECT INTO cekrow COUNT(*) AS jml FROM bill_patient_row WHERE bphid = 8 AND bill_id = OLD.kdid;
      
       SELECT INTO cekrow COUNT(*) AS jml
       FROM bill_patient_row 
       WHERE date(input_date)=date(NEW.tgl_kunjungan) AND bphid = 8 AND regpid=NEW.regpid AND doctor_id=NEW.pid;  
           
      IF cekrow.jml IS NOT NULL AND cekrow.jml > jml_visitee_max THEN -- udah visite, lewat       
          RETURN NEW;
      END IF;
    END IF;
        
      IF COALESCE(myrow.tarif_khusus,0) < 1 THEN
        --RAISE EXCEPTION '<script language="javascript">alert("Tarif dokter belum dibuat");window.location.replace("?mod=penata_rekening_frame&cmd=add_visite_dokter&penrek=yes&pid=%&regpid=%");</script>',patient_pid,NEW.regpid;
        RETURN NEW;
      END IF;

      jm = myrow.mydr_cost+myrow.myrs_cost;
     
      SELECT INTO mystatus bill_status FROM regpatient WHERE regpid=NEW.regpid;
      IF mystatus = 2 AND NEW.is_addcomponent=FALSE THEN        
         --RAISE EXCEPTION 'trigger kunjungan_dokter: Tarif dokter tidak masuk billing karena sudah konfirmasi billing.';
      ELSE
      
      myuse_skb = is_use_skb(NEW.regpid);
      
      IF myuse_skb = 't' THEN
         myskb := myrow.skb;
      ELSE
         myskb := 0;
      END IF;
       
      xdescripton :=  'Visite '||coalesce((SELECT c.nama FROM list_dokter c WHERE c.pid=NEW.pid),'');  

      --jika replacement_doc_id not null
      IF NEW.replacement_doc_id IS NOT NULL THEN
        --xdescripton := xdescripton||'( dokter pengganti : '||coalesce((SELECT c.nama FROM list_dokter c WHERE c.pid=NEW.replacement_doc_id ),'')||' )';
        xdescripton := 'Visite ' || COALESCE((SELECT c.nama FROM list_dokter c WHERE c.pid = NEW.replacement_doc_id), '') || ' Pengganti' || COALESCE((SELECT c.nama FROM list_dokter c WHERE c.pid = NEW.pid), '');
      END IF; 
      
      --jika cito true
      IF NEW.is_cito = 't' THEN
        --cek cito di row
        SELECT INTO is_citonya data::numeric 
        FROM configs_rs a where a.confname = 'is_cito_visite';  
        
        IF is_citonya <> 0 THEN
            xdescripton := xdescripton||' [CITO]';
        END IF;
        
      END IF;
      
      mytarif := jm+(jm*is_citonya);
      dibayar := jm+(jm*is_citonya);
      
      discount := (dibayar * NEW.discount_doc) / 100;
      
      mytarif := mytarif - (mytarif * NEW.discount_doc) / 100;
      dibayar := dibayar - (dibayar * NEW.discount_doc) / 100;

      tarif_dr := myrow.mydr_cost + (myrow.mydr_cost * is_citonya);
      tarif_rs := myrow.myrs_cost + (myrow.myrs_cost * is_citonya);

      tarif_dr := tarif_dr - (tarif_dr * NEW.discount_doc) / 100;
      tarif_rs := tarif_rs - (tarif_rs * NEW.discount_doc) / 100;

      --discount := (dibayar * NEW.discount_doc) / 100;

      IF NEW.discount_doc > 0 THEN
        bill_type := 'f';
      END IF;

      -- jika dokter pengganti
      IF NEW.replacement_doc_id IS NOT NULL THEN
      
        SELECT INTO replace_doc_fee data FROM configs_rs  WHERE cgid=11 AND confname='replacement_doctor_fee';
        tarif_dr := (tarif_dr * replace_doc_fee) ;
        tarif_rs := (tarif_rs * replace_doc_fee) ;
        
      END IF;
      
      SELECT INTO doc_ttid ttid FROM person WHERE pid=NEW.pid;

      --RAISE EXCEPTION 'status:%',NEW.status; 
      IF TG_OP = 'INSERT' THEN
          -- Nama Poly dicantumkan
          IF NEW.status IS NOT NULL OR doc_ttid <> 1 THEN
            INSERT INTO bill_patient_row 
                   (coaid,coaid_cost,coaid_charges,regpid,
                    bphid,bill_id,doctor_id,
                    real_amount,amount,numcount,discount,skb_amount,
                    description,
                    modify_id,create_id,input_date,
                    cost_dr,sales_rs,
                    cost_dr_orig,sales_rs_orig,
                    base_id,ifirm_id,fgid,is_dijamin, bill_type, periode_id, is_gross_net, unit_cost)
            VALUES (mycoaid,mycoaid_cost,mycoaid_charges,NEW.regpid,
                    8,NEW.kdid,NEW.pid,
                    --mytarif,dibayar,1,0,myskb,
                    mytarif,dibayar,1,discount,myskb,
                    xdescripton,
                    NEW.modify_id,NEW.create_id,NEW.tgl_kunjungan
                    ,tarif_dr, tarif_rs
                    --,myrow.mydr_cost+(myrow.mydr_cost*is_citonya),myrow.myrs_cost+(myrow.myrs_cost*is_citonya)
                    , tarif_dr, tarif_rs
                    ,NEW.pid,myifirm_id,myfgid,is_dijaminnya, bill_type, myrow.periode_id, is_gross_net, myrow.unit_cost);
          END IF;
      END IF;     
      
      -- kalo ada perubahan cito uncito delete yg di bill baru insert yg barunya
      -- kalau update hcid nya aja juga harus ngupdate tarif baru (nitip terkait dengan transfer update tarif ke kelas yang lebih tinggi)
      IF TG_OP = 'UPDATE' THEN
        IF COALESCE(OLD.is_cito,'f') <>NEW.is_cito OR OLD.hcid <> NEW.hcid THEN
          SELECT INTO ada bprid FROM bill_patient_row WHERE bphid = 8 AND bill_id = OLD.kdid;

          IF FOUND THEN
            DELETE FROM bill_patient_row WHERE bphid = 8 AND bill_id = OLD.kdid;
          END IF;

          /*IF NOT FOUND THEN
            RETURN NULL;
          END IF;

          DELETE FROM bill_patient_row WHERE bphid=8 AND bill_id=OLD.kdid;*/
           
         -- Nama Poly dicantumkan
          IF NEW.status IS NOT NULL OR doc_ttid <> 1 THEN
            INSERT INTO bill_patient_row 
                   (coaid,coaid_cost,coaid_charges,regpid,
                    bphid,bill_id,doctor_id,
                    real_amount,amount,numcount,discount,skb_amount,
                    description,
                    modify_id,create_id,input_date,
                    cost_dr,sales_rs,
                    cost_dr_orig,sales_rs_orig,
                    base_id,ifirm_id,fgid,is_dijamin, bill_type, periode_id, is_gross_net, unit_cost)
            VALUES (mycoaid,mycoaid_cost,mycoaid_charges,NEW.regpid,
                    8,NEW.kdid,NEW.pid,
                    --mytarif,dibayar,1,0,myskb,
                    mytarif,dibayar,1,discount,myskb,
                    xdescripton,
                    NEW.modify_id,NEW.create_id,NEW.tgl_kunjungan
                    ,tarif_dr, tarif_rs
                    ,myrow.mydr_cost+(myrow.mydr_cost*is_citonya),myrow.myrs_cost+(myrow.myrs_cost*is_citonya)
                    --,myrow.mydr_cost+(myrow.mydr_cost*is_citonya),myrow.myrs_cost+(myrow.myrs_cost*is_citonya)
                    ,NEW.pid,myifirm_id,myfgid,is_dijaminnya, bill_type, myrow.periode_id, is_gross_net, myrow.unit_cost);
          END If;
        END IF;
      END IF;
   END IF;

   RETURN NEW;
END;