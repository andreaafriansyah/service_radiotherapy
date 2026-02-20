DECLARE
  myrow RECORD;
  myrow_otc RECORD;
  newpatient BOOL;
  myval INTEGER;
  statval VARCHAR;
  myprioritas BOOLEAN;
  tarif_dokter emp.stdrate%TYPE := 0;
  didcoaid INTEGER;
  myhcid hotel_class.hcid%TYPE;
  myfgid INTEGER;
  myjpk_harga hotel_class.service_price%TYPE;
  mydept_code department.dept_code%TYPE;
  myamount tarif_statis.amount%TYPE;
  myskb tarif_statis_group.skb%TYPE;
  myunit_cost tarif_statis_group.unit_cost%TYPE; -- penambahan laporan pendapatan
  bphid_jasa INTEGER := 1; -- bphid administrasi
  ket_rs TEXT := 'Jasa Rumah Sakit';
  tarif_rs emp.tarif_rs%TYPE := 0;
  gmtid_jasars INTEGER := 0;
  newdiscount emp.stdrate_skb%TYPE := 0;
  new_askes BOOL;
  urutan_janji INTEGER := 0;
  
  mydepartment INTEGER := 0;
  
  myis_dijamin BOOLEAN;

  mycoaid INTEGER;
  mycoaid_cost INTEGER;
  mycoaid_charges INTEGER;
  dr_cost emp.stdrate%TYPE;
  tsid_reg_fee INTEGER := 10; --tsid registration fee. value Static, jadi jika ada perubahan harus diganti valuenya sesuai dengan id di data tarif_statisnya
  tsid_kartu_fee INTEGER; --tsid kartu pasien, ada di configs_rs => confname = 'tsid_kartu'
 
  use_doctor_id INTEGER;
  cur_ttid INTEGER;
  old_ttid INTEGER;
  
  cek_doc_rad INTEGER := 0;
  my_visit_fisio INTEGER := 0;
  mydidkaryawan department.did%TYPE;
  is_karyawan BOOLEAN := 't';
  
  double_regis INTEGER := 1;
  
  use_autocharge BOOLEAN := 'f';
  ada_regis INTEGER;
  
  mypttid INTEGER;  
  myinput_date TIMESTAMP;
  
  myperiode_id INTEGER;  
  
  newhcid INTEGER;
  mydeptlist INTEGER;
  mydepttype INTEGER;
BEGIN

  -- add biaya administrasi
    SELECT INTO newpatient is_new_patient(NEW.pid);
    -- cari tarif statis
    IF newpatient = 't' THEN
      myval := 3;
    ELSE
      myval := 2;
    END IF;
  
   -- cari tarif status
    IF NEW.is_inpatient = 't' THEN
      statval := 'c';
    ELSE
      statval := 'b';
    END IF;
    
    IF NEW.is_prioritas = 't' THEN
      myprioritas := 't';
    ELSE
      myprioritas := 'f';
    END IF;
    
    -- poly karyawan, di setting tida ada biaya registrasi
    -- keinginan Bu Lili tidak mau memakai fasilitas penjamin
    /*
    SELECT INTO mydidkaryawan did FROM department WHERE dept_code = 'karyawan';
    IF mydidkaryawan = NEW.current_dept_nr THEN
       is_karyawan = 'f';
    END IF;
    */
    SELECT INTO tsid_kartu_fee data FROM configs_rs WHERE confname='tsid_kartu';
    IF NOT FOUND THEN
      tsid_kartu_fee = 0;
    END IF;
    
    SELECT INTO myinput_date get_tanggal_periode_tarif(NEW.regpid, NEW.reg_date);
    
    -- outpatient: cek apakah ada kunjungan ke dokter yang sama di waktu jadwal yang sama
    IF NEW.is_inpatient = 'f' THEN
       SELECT INTO double_regis COUNT(r.pid) 
       FROM regpatient r 
       WHERE r.pid = NEW.pid AND DATE(r.reg_date) = DATE(NEW.reg_date)
             AND r.is_inpatient = 'f' AND r.dsid = NEW.dsid 
             AND r.current_dept_nr = NEW.current_dept_nr;     
       IF double_regis > 1 THEN
          RAISE EXCEPTION 'SUDAH ADA REGISTRASI KE JADWAL DOKTER INI.';
       END IF;
    END IF;
  -- RAISE EXCEPTION 'SELECT a.* FROM tarif_statis a WHERE a.tstype<>% AND a.status<>\\'%\\' AND a.charge_to<>3',myval,statval;
    -- untuk selain pasien bebas
    
    --cek jumlah registrasi pasien perhari ini
    ada_regis := 0;
    IF NEW.pid <> 0 AND NEW.is_inpatient = 'f' THEN
      SELECT INTO ada_regis COUNT(a.regpid) FROM regpatient a 
        WHERE a.pid=NEW.pid AND a.is_inpatient = 'f' AND a.current_dept_nr NOT IN(15,16) AND DATE(a.reg_date) = DATE(now()) AND a.regpid <> NEW.regpid;
    END IF;
                
    --RAISE EXCEPTION 'jml_regis %, double_regis % ',ada_regis,double_regis;
    /* IF ada_regis > 0 THEN
    RAISE EXCEPTION 'SELECT COUNT(a.regpid) FROM regpatient a WHERE a.pid=% AND a.is_inpatient = \\'f\\' AND DATE(reg_date) = % ; jml %',NEW.pid,DATE(NEW.reg_date),ada_regis;
    ELSE
    RAISE EXCEPTION 'Hari ini belum registrasi % tgl %',ada_regis,DATE(now());
    END IF;*/
    
    IF NEW.pid <> 0 AND NEW.is_admission='t' AND is_karyawan = 't' THEN     
      FOR myrow IN SELECT a.* 
              FROM tarif_statis a 
                    WHERE a.tstype<>myval AND a.status <> statval AND a.charge_to <> 3 AND a.tstype < 4 AND a.is_prioritas = myprioritas
                                        ORDER BY a.tsid ASC LOOP 
                     
  
        -- cek departmentnya, khusus untuk administrasi yang tipenya rawat jalan
        IF myrow.status = 'c' THEN
            SELECT INTO mydepartment COUNT(tsdid) 
            FROM tarif_statis_dept 
            WHERE tsid = myrow.tsid AND did = NEW.current_dept_nr;
        ELSE
          mydepartment := 1;
        END IF;
        
        /*IF myrow.tsid IN (10,16) THEN
          RAISE EXCEPTION 'tsid=%',myrow.tsid;
        END IF;*/
                
        --RAISE EXCEPTION 'SELECT INTO mydepartment COUNT(tsdid) FROM tarif_statis_dept WHERE tsid = % AND did = %',myrow.tsid,NEW.current_dept_nr;
        IF mydepartment > 0 THEN
              IF NEW.ifirm_id IS NULL or NEW.ifirm_id = 0 THEN
                  myfgid = 1;
                  myis_dijamin = 'f';
              ELSE
                  SELECT INTO myfgid fgid FROM insurance_firm WHERE ifirm_id = NEW.ifirm_id; 
                  
                  IF myfgid IS NULL THEN
                    RAISE EXCEPTION 'BELUM ADA GROUP TARIF PERUSAHAAN.';
                  END IF;
                  
                  myis_dijamin = 't';
              END IF;
              
              -- RAISE EXCEPTION 'myamount : %',myinput_date;
                   
              SELECT INTO myamount,myskb, myunit_cost,myperiode_id coalesce(tarif,0),coalesce(skb,0), coalesce(unit_cost,0),periode_id
              FROM tarif_statis_group 
              WHERE fgid = myfgid AND tsid = myrow.tsid AND 
                  periode_start <= myinput_date AND is_active ='t' AND tarif > 0 
              ORDER BY periode_start DESC 
              LIMIT 1;


              IF NEW.is_inpatient='f' THEN
                mycoaid := myrow.coaid;
              ELSE
                mycoaid := myrow.coaid_inpatient;
              END IF;
                      
              SELECT INTO cek_doc_rad COUNT(c.ddid)
              FROM person a, emp b, doctor_dept c 
              WHERE a.pid = b.pid AND a.is_doctor = true AND b.empid = c.empid AND c.did = 16 AND a.pid = NEW.doctor_id;
              
              -- JIKA DARI REHAB MEDIK UNTUK BIAYA REGISTRASI HANYA DI CAS SATU KALI DALAM 1 PAKET
              IF NEW.current_dept_nr = 23 THEN
                  -- IF myamount > 0 AND NEW.is_package_fisio IS FALSE AND (is_reg_outpat_today_open(NEW.pid)=FALSE) THEN
                  IF myamount > 0 AND NEW.is_package_fisio IS FALSE THEN
                    -- icep cek kartu pasien tsid = 24 (bisa di ganti / disesuaikan)
                    IF myrow.tsid = tsid_kartu_fee THEN
                      IF myamount > 0 AND NEW.kartu_pasien = TRUE THEN
                        --RAISE EXCEPTION 'masuk 1 : % : %',myrow.tsid, NEW.kartu_pasien;
                        INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id, base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig,is_dijamin, periode_id)
                        VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date, myamount, myamount,myis_dijamin,myperiode_id);
                      END IF;
                    -- icep, cek masker anak / dewasa, tsid = 13 dan 15 (bisa di sesuaikan)
                    ELSEIF myrow.tsid = 13 THEN -- masker anak
                      IF myamount > 0 AND NEW.masker_anak = TRUE THEN
                          --RAISE EXCEPTION 'masuk 1 : % : %',myrow.tsid, NEW.masker;
                        INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig,is_dijamin, periode_id)
                        VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date, myamount, myamount,myis_dijamin,myperiode_id);
                      END IF;
                    ELSEIF myrow.tsid = 15 THEN -- masker dewasa
                      IF myamount > 0 AND NEW.masker_dewasa = TRUE THEN
                          --RAISE EXCEPTION 'masuk 1 : % : %',myrow.tsid, NEW.masker;
                        INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig,is_dijamin, periode_id)
                        VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date, myamount, myamount,myis_dijamin, myperiode_id);
                      END IF;
                    ELSEIF myrow.tsid IN (10,16) AND ada_regis > 0 THEN
                    --ELSEIF myrow.tsid IN (10,16) THEN
                      --RAISE EXCEPTION 'tarif administrasi fisio % ada_regis %',  myrow.tsid,ada_regis;
                      --- tidak di cas lagi biaya administrasi nya jika dlmsatu hari sudah registrasi
                    ELSE
                      --RAISE EXCEPTION 'masuk 2 : % : %',myrow.tsid, NEW.kartu_pasien;
                      INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig,is_dijamin, periode_id)
                      VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date, myamount, myamount,myis_dijamin, myperiode_id);
                    END IF;
                    
                 ELSE
                   SELECT INTO my_visit_fisio count(case when a.paket_parent_ptid = d.ptid THEN NULL else d.ptid end) as jml
                   FROM rehab_medik_tindakan_list a, poly_tdk_list b, regpatient c, rehab_medik_tindakan_list d
                   WHERE a.regpid = c.regpid
                         AND a.ptiid = b.ptiid 
                         AND c.pid = NEW.pid
                         AND a.ptid = d.paket_parent_ptid
                         AND a.is_paket_closed IS NOT TRUE
                         GROUP BY b.tdkname, a.paket_parent_ptid
                         HAVING count(case when a.paket_parent_ptid = d.ptid THEN NULL else d.ptid end) < max(a.jml_tdk_paket);
                  
                   IF FOUND THEN
                     my_visit_fisio := 1; 
                   ELSE
                     my_visit_fisio := 0;
                   END IF;
                   
                 
                   -- IF myamount > 0 AND my_visit_fisio < 1 AND (is_reg_outpat_today_open(NEW.pid)=FALSE) THEN
                   IF myamount > 0 AND my_visit_fisio < 1 THEN
                        -- icep cek kartu pasien tsid = 24 (bisa di ganti / disesuaikan)
                        IF myrow.tsid = tsid_kartu_fee THEN 
                            IF myamount > 0 AND NEW.kartu_pasien = TRUE THEN 
                                INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig, is_dijamin, periode_id)
                                VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date,myamount,myamount,myis_dijamin, myperiode_id);
                            END IF;
                        -- icep, cek masker anak / dewasa, tsid = 13 dan 15 (bisa di sesuaikan)
                        ELSEIF myrow.tsid = 13 THEN -- masker anak
                            IF myamount > 0 AND NEW.masker_anak = TRUE THEN
                                --RAISE EXCEPTION 'masuk 1 : % : %',myrow.tsid, NEW.masker;
                                INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig,is_dijamin, periode_id)
                                VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date, myamount, myamount,myis_dijamin, myperiode_id);
                            END IF;
                        ELSEIF myrow.tsid = 15 THEN -- masker dewasa
                            IF myamount > 0 AND NEW.masker_dewasa = TRUE THEN
                                --RAISE EXCEPTION 'masuk 1 : % : %',myrow.tsid, NEW.masker;
                                INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig,is_dijamin, periode_id)
                                VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date, myamount, myamount,myis_dijamin, myperiode_id);
                            END IF;
                        ELSEIF myrow.tsid IN (10,16) AND ada_regis > 0 THEN
                        --ELSEIF myrow.tsid IN (10,16) THEN
                          --RAISE EXCEPTION 'tarif administrasi fisio % ada_regis %',  myrow.tsid,ada_regis;
                            --- tidak di cas lagi biaya administrasi nya jika dlmsatu hari sudah registrasi
                        ELSE
                          INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig, is_dijamin, periode_id)
                          VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date,myamount,myamount,myis_dijamin, myperiode_id);
                        END IF;
                   ELSE
                      -- icep cek kartu pasien tsid = 24 (bisa di ganti / disesuaikan)
                      IF  myamount > 0 AND myrow.tsid = tsid_kartu_fee THEN 
                          IF myamount > 0 AND NEW.kartu_pasien = TRUE THEN 
                              INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig, is_dijamin, periode_id)
                              VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date,myamount,myamount,myis_dijamin, myperiode_id);
                          END IF;
                        --RAISE EXCEPTION 'Paket lanjutan';
                      ELSEIF  myamount > 0 AND myrow.tsid = 13 THEN -- masker anak
                            IF myamount > 0 AND NEW.masker_anak = TRUE THEN
                                --RAISE EXCEPTION 'masuk 1 : % : %',myrow.tsid, NEW.masker;
                                INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig,is_dijamin, periode_id)
                                VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date, myamount, myamount,myis_dijamin, myperiode_id);
                            END IF;
                      ELSEIF myamount > 0 AND myrow.tsid = 15 THEN -- masker dewasa
                            IF myamount > 0 AND NEW.masker_dewasa = TRUE THEN
                                --RAISE EXCEPTION 'masuk 1 : % : %',myrow.tsid, NEW.masker;
                                INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig,is_dijamin, periode_id)
                                VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date, myamount, myamount,myis_dijamin, myperiode_id);
                            END IF;
                      ELSE 
                            -- gak ada pilihan masker
                      END IF;
                   END IF;
                 END IF;                                           
              
              ELSIF NEW.current_dept_nr = 81 THEN -- HEMODIALISA
                 -- IF myamount > 0 AND NEW.is_package_fisio IS FALSE AND (is_reg_outpat_today_open(NEW.pid)=FALSE) THEN
                 IF myamount > 0 AND NEW.is_package_fisio IS FALSE THEN
                    -- icep cek kartu pasien tsid = 24 (bisa di ganti / disesuaikan)
                    IF myrow.tsid = tsid_kartu_fee THEN 
                        IF myamount > 0 AND NEW.kartu_pasien = TRUE THEN 
                          --RAISE EXCEPTION 'masuk 1 : % : %',myrow.tsid, NEW.kartu_pasien;
                          INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs,sales_rs_orig, periode_id)
                          VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date,myamount,myamount, myperiode_id);
                        END IF;
                        --RAISE EXCEPTION 'masuk 1.2 : % : %',myrow.tsid, NEW.kartu_pasien;
                    ELSEIF myrow.tsid = 13 THEN -- masker anak
                      -- tidak ada aksi
                    ELSEIF myrow.tsid = 15 THEN -- masker dewasa
                      -- tidak ada aksi
                    ELSEIF myrow.tsid IN (10,16) AND ada_regis > 0 THEN
                    --ELSEIF myrow.tsid IN (10,16) THEN
                      --RAISE EXCEPTION 'tarif administrasi hemo % ada_regis %',  myrow.tsid,ada_regis;
                    --- tidak di cas lagi biaya administrasi nya jika dlmsatu hari sudah registrasi
                    ELSE
                      INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs,sales_rs_orig, periode_id)
                      VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date,myamount,myamount, myperiode_id);
                    END IF;
                 ELSE
                   SELECT INTO my_visit_fisio count(case when a.paket_parent_ptid = d.ptid THEN
                                                          NULL
                                                    else
                                                          d.ptid
                                                    end) as jml
                   FROM hemodialisa_tindakan_list a, poly_tdk_list b, regpatient c, hemodialisa_tindakan_list d
                   WHERE a.regpid = c.regpid
                        AND a.ptiid = b.ptiid 
                        AND c.pid = NEW.pid
                        AND a.ptid = d.paket_parent_ptid
                        AND a.is_paket_closed IS NOT TRUE
                   GROUP BY b.tdkname, a.paket_parent_ptid
                   HAVING count(case when a.paket_parent_ptid = d.ptid THEN NULL else d.ptid end) < max(a.jml_tdk_paket);
                  
                   IF FOUND THEN
                     my_visit_fisio := 1;
                   ELSE
                     my_visit_fisio := 0;
                   END IF;
                 
                   -- IF myamount > 0 AND my_visit_fisio < 1 AND (is_reg_outpat_today_open(NEW.pid)=FALSE) THEN
                   IF myamount > 0 AND my_visit_fisio < 1 THEN
                      -- icep cek kartu pasien tsid = 24 (bisa di ganti / disesuaikan)
                      IF myrow.tsid = tsid_kartu_fee THEN 
                          IF myamount > 0 AND NEW.kartu_pasien = TRUE THEN 
                            INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig,is_dijamin, periode_id)
                            VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date,myamount,myamount,myis_dijamin, myperiode_id);
                          END IF;
                      ELSEIF myrow.tsid = 13 THEN -- masker anak
                          -- tidak ada aksi
                      ELSEIF myrow.tsid = 15 THEN -- masker dewasa
                          -- tidak ada aksi
                      ELSEIF myrow.tsid IN (10,16) AND ada_regis > 0 THEN
                          --ELSEIF myrow.tsid IN (10,16) THEN
                          --RAISE EXCEPTION 'tarif administrasi hemo % ada_regis %',  myrow.tsid,ada_regis;
                          --- tidak di cas lagi biaya administrasi nya jika dlmsatu hari sudah registrasi
                      ELSE
                        INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig,is_dijamin, periode_id)
                        VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date,myamount,myamount,myis_dijamin, myperiode_id);
                      END IF;
                   END IF;
                 END IF;        
              
              -- Dadan : bila masih ada bill yg belum dibayar dan dihari yg sama maka biaya registrasi ga usah bayar
              -- ELSIF myamount > 0 AND (is_reg_outpat_today_open(NEW.pid)=FALSE) AND (cek_doc_rad = 0) AND (NEW.current_dept_nr <> 27) THEN
              -- ELSIF myamount > 0 AND (is_reg_outpat_today_open(NEW.pid)=FALSE) AND (NEW.current_dept_nr <> 27) THEN
              ELSIF myamount > 0 AND (NEW.current_dept_nr <> 27) THEN
              -- RAISE EXCEPTION 'myamount : %',myamount;
                  -- ICEP : tarif Kartu pasien
                  IF myrow.tsid = tsid_kartu_fee THEN
                      IF myamount > 0 AND  NEW.kartu_pasien = TRUE THEN
                        INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig,is_dijamin, periode_id)
                        VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date,myamount,myamount,myis_dijamin, myperiode_id);
                      END IF;
                  ELSEIF myrow.tsid = 13 THEN -- masker anak
                      -- tidak ada aksi
                  ELSEIF myrow.tsid = 15 THEN -- masker dewasa
                      -- tidak ada aksi
                  ELSEIF myrow.tsid IN (10,16) AND ada_regis > 0 THEN
                      --ELSEIF myrow.tsid IN (10,16) THEN
                      --RAISE EXCEPTION 'tarif administrasi poli % ada_regis %',  myrow.tsid,ada_regis;
                      --- tidak di cas lagi biaya administrasi nya jika dlmsatu hari sudah registrasi
                  ELSEIF NEW.bebas_biaya_reg ='t' THEN
                      --RAISE EXCEPTION 'tarif administrasi poli % ada_regis %',  myrow.tsid,ada_regis;
                      --tidak ada aksi
                  ELSE
                      INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig,is_dijamin, periode_id)
                      VALUES (mycoaid,NEW.regpid,1,myrow.tsid,myrow.tsid,myamount,myskb,myunit_cost,1,0,myrow.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date,myamount,myamount,myis_dijamin, myperiode_id);
                  END IF;
              
              ELSE
                   -- kosong
                   -- RAISE EXCEPTION 'no 4';
              END IF;
          END IF; -- END IF (IF mydepartment > 0 THEN)

      END LOOP;
      
    ELSEIF ( NEW.pid = 0 AND NEW.is_admission='t' ) THEN -- ADM OTC
      --- BEGIN ADM OTC ---
    FOR myrow_otc IN SELECT a.* FROM tarif_statis a WHERE a.tstype<>myval AND a.tstype=4 LOOP 
            -- cek departmentnya, khusus untuk administrasi yang tipenya rawat jalan
            IF (myrow_otc.status = 'c' AND myrow_otc.tstype=4) THEN
                SELECT INTO mydepartment COUNT(tsdid) FROM tarif_statis_dept WHERE tsid = myrow_otc.tsid AND did = NEW.current_dept_nr;
            ELSE
                mydepartment := 1;
            END IF;
            
            IF mydepartment > 0 THEN
            
              IF NEW.ifirm_id IS NULL or NEW.ifirm_id = 0 THEN
                  myfgid = 1;
                  myis_dijamin = 'f';
              ELSE
                  SELECT INTO myfgid fgid FROM insurance_firm WHERE ifirm_id = NEW.ifirm_id; 
                  
                  IF myfgid IS NULL THEN
                    RAISE EXCEPTION 'BELUM ADA GROUP TARIF PERUSAHAAN.';
                  END IF;
                  
                  myis_dijamin = 't';
              END IF;
                   
              SELECT INTO myamount,myskb, myunit_cost, myperiode_id coalesce(tarif,0),coalesce(skb,0), coalesce(unit_cost,0), periode_id
              FROM tarif_statis_group 
              WHERE fgid = myfgid AND tsid = myrow_otc.tsid AND 
                  periode_start <= myinput_date AND 
                    is_active ='t' AND 
                    coalesce(tarif,0) > 0 
              ORDER BY periode_start DESC 
              LIMIT 1;
              
              --mycoaid := myrow_otc.coaid;
              
              IF myamount > 0 THEN
                INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,base_id,amount,skb_amount,unit_cost,numcount,discount,description,modify_id,create_id,input_date, sales_rs, sales_rs_orig,is_dijamin, periode_id)
                VALUES (myrow_otc.coaid,NEW.regpid,1,myrow_otc.tsid,myrow_otc.tsid,myamount,myskb,myunit_cost,1,0,myrow_otc.tsname,NEW.modify_id,NEW.create_id,NEW.reg_date,myamount,myamount,myis_dijamin, myperiode_id);
              END IF;
              
              --RAISE EXCEPTION 'myamount : %',myamount;
            
            END IF; -- END IF (IF mydepartment > 0 THEN)
            
        END LOOP; -- END LOOP tarif_statis OTC   
      --- END ADM OTC ---
    END IF;

    -- coaid dept
    SELECT INTO didcoaid,mydept_code gmtid,dept_code FROM department WHERE did=NEW.current_dept_nr;


    -- DADAN : pilih tarif dokter yg paling mahal antara dokter yg dituju & dokter pengganti
    IF NEW.old_doctor_id IS NOT NULL THEN
       SELECT INTO cur_ttid ttid FROM person WHERE pid=NEW.doctor_id;
       SELECT INTO old_ttid ttid FROM person WHERE pid=NEW.old_doctor_id;
       IF(old_ttid > cur_ttid) THEN
         use_doctor_id := NEW.old_doctor_id;
       ELSE
         use_doctor_id := NEW.doctor_id;
       END IF;
    ELSE
        use_doctor_id := NEW.doctor_id;
    END IF;

    IF NEW.is_inpatient='f' AND NEW.doctor_id IS NOT NULL AND mydept_code <> 'odc' THEN -- ada biaya dokter

      -- tarif dokter===========================
        IF NEW.ifirm_id IS NULL THEN
          IF NEW.is_malam IS NULL OR NEW.is_malam = 'f' THEN -- poly pagi

            SELECT INTO tarif_dokter,tarif_rs,dr_cost MAX(a.stdrate),
            MAX(a.tarif_rs),MAX(a.stdrate)*MAX(a.share_konsul)/100
            FROM emp a,person b
            WHERE a.pid=b.pid AND b.is_doctor='t' AND b.pid=use_doctor_id;

          ELSE -- poly malam

            SELECT INTO tarif_dokter,tarif_rs,dr_cost MAX(a.stdrate_malam),
            MAX(a.tarif_rs_malam),MAX(a.stdrate_malam)*MAX(a.share_konsul_m)/100
            FROM emp a,person b
            WHERE a.pid=b.pid AND b.is_doctor='t' AND b.pid=use_doctor_id;

            IF tarif_dokter IS NULL OR tarif_dokter<=0 THEN

              SELECT INTO tarif_dokter,tarif_rs,dr_cost MAX(a.stdrate),
              MAX(a.tarif_rs),MAX(a.stdrate)*MAX(a.share_konsul)/100
              FROM emp a,person b
              WHERE a.pid=b.pid AND b.is_doctor='t' AND b.pid=use_doctor_id;

            END IF;
          END IF;
        ELSE

          IF new_askes = 't' THEN

             SELECT INTO tarif_dokter,tarif_rs,newdiscount
             MAX(a.stdrate_kesepakatan - a.stdrate_skb),MAX(a.tarif_rs_p),
             MAX(a.stdrate_skb)
             FROM emp a,person b
             WHERE a.pid=b.pid AND b.is_doctor='t' AND b.pid=use_doctor_id;

          ELSE

            IF NEW.is_malam IS NULL OR NEW.is_malam = 'f' THEN -- poly pagi

              SELECT INTO tarif_dokter,tarif_rs, dr_cost
              MAX(a.stdrate_p),MAX(a.tarif_rs_p),MAX(a.stdrate_p)*MAX(a.share_konsul)/100
              FROM emp a,person b
              WHERE a.pid=b.pid AND b.is_doctor='t' AND b.pid=use_doctor_id;

            ELSE -- poly malam

              SELECT INTO tarif_dokter,tarif_rs, dr_cost
              MAX(a.stdrate_p_malam),MAX(a.tarif_rs_p_malam),MAX(a.stdrate_p_malam)*MAX(a.share_konsul_m)/100
              FROM emp a,person b
              WHERE a.pid=b.pid AND b.is_doctor='t' AND b.pid=use_doctor_id;

              IF tarif_dokter IS NULL OR tarif_dokter<=0 THEN

                SELECT INTO tarif_dokter,tarif_rs,dr_cost
                MAX(a.stdrate_p),MAX(a.tarif_rs_p),MAX(a.stdrate_p)*MAX(a.share_konsul)/100
                FROM emp a,person b
                WHERE a.pid=b.pid AND b.is_doctor='t' AND b.pid=use_doctor_id;

              END IF;
            END IF;
          END IF;
        END IF;
--
      IF tarif_dokter IS NULL THEN
        tarif_dokter := 0;
      END IF;

   -- set tarif askes disini sajah

      IF NEW.is_phone_call = 't' THEN
         tarif_dokter := tarif_dokter + (0.5 * tarif_dokter);
         --tarif_rs = tarif_rs + (0.5 * tarif_dokter); --Di Brawijaya tidak ada Tarif RS (rio)
         dr_cost := (dr_cost * 1.5);
      END IF;
      --RAISE EXCEPTION 'tarif : %', tarif_dokter;

      -- biaya dokter
      ---[Nama POly tidak di cantumkan]
      --INSERT INTO bill_patient_row (gmtid,regpid,bphid,bill_id,amount,numcount,discount,description,modify_id,create_id,input_date) VALUES (didcoaid,NEW.regpid,6,NEW.doctor_id,tarif_dokter,1,0,(SELECT c.nama FROM list_dokter c WHERE c.pid=NEW.doctor_id),NEW.modify_id,NEW.create_id,NEW.reg_date);
      IF NEW.is_consul_now THEN
         RETURN NEW;
      END IF;

    --======================COAID=================
    --cari coaid konsul outpatient
    SELECT INTO mycoaid,mycoaid_cost,mycoaid_charges coaid, coaid_cost,coaid_provision
    FROM department_coa a WHERE a.did=NEW.current_dept_nr AND a.mytype='consult_out';

    --cari coaid accrued charges
    /** sudah di atas
    SELECT INTO mycoaid_charges coaid FROM gl_coa WHERE default_account='MY_ACCRUED_CHARGES';
    IF NOT FOUND THEN
      RAISE EXCEPTION 'COA ACCRUED CHARGES NOT FOUND. SET IT FIRST.';
    END IF;
    */
    --======================COAID=================

    --=====pembulatan
    dr_cost := round(dr_cost,-2);

    -- Nama Poly dicantumkan
    /* ditutup karena untuk pengisian konsultasi untuk SELAMANYA tidak secara otomatis */
    -- jadi harus lewat add treatment
    /*IF NEW.is_consul_now IS NULL THEN
       -- Dadan : BILA ada dokter pengganti maka sharenya split up 50:50
       IF NEW.old_doctor_id IS NOT NULL THEN
          tarif_dokter := (tarif_dokter / 2);
          dr_cost      := (dr_cost / 2);
          -- INSERT buat dokter Pengganti
          INSERT INTO bill_patient_row (coaid,coaid_cost,coaid_charges,regpid,bphid,bill_id,amount,
                  numcount,discount,description,modify_id,create_id,input_date,cost_dr,sales_rs,cost_dr_orig,sales_rs_orig
                  ,title)
           VALUES (mycoaid,mycoaid_cost,mycoaid_charges,NEW.regpid,6,NEW.doctor_id,tarif_dokter,1,newdiscount,
                  (SELECT d.name_formal  FROM department d WHERE d.did=NEW.current_dept_nr),
                  NEW.modify_id,NEW.create_id,NEW.reg_date,dr_cost,(tarif_dokter-coalesce(dr_cost,0)),
                  dr_cost,(tarif_dokter-coalesce(dr_cost,0))
                  ,'Reffer From '||get_doctor_name(NEW.old_doctor_id)
                  );
          -- INSERT buat dokter Awal
          INSERT INTO bill_patient_row (coaid,coaid_cost,coaid_charges,regpid,bphid,bill_id,amount,
                  numcount,discount,description,modify_id,create_id,input_date,cost_dr,sales_rs,cost_dr_orig,sales_rs_orig
                  ,title)
           VALUES (mycoaid,mycoaid_cost,mycoaid_charges,NEW.regpid,6,NEW.old_doctor_id,tarif_dokter,1,newdiscount,
                  (SELECT d.name_formal  FROM department d WHERE d.did=NEW.current_dept_nr),
                  NEW.modify_id,NEW.create_id,NEW.reg_date,dr_cost,(tarif_dokter-coalesce(dr_cost,0)),
                  dr_cost,(tarif_dokter-coalesce(dr_cost,0))
                  ,'Reffer To '||get_doctor_name(NEW.doctor_id)
                  );
       -- ELSE dibawah untuk kondisi normal, ga pake dokter pengganti
       ELSE
           INSERT INTO bill_patient_row (coaid,coaid_cost,coaid_charges,regpid,bphid,bill_id,amount,
                  numcount,discount,description,modify_id,create_id,input_date,cost_dr,sales_rs,cost_dr_orig,sales_rs_orig)
           VALUES (mycoaid,mycoaid_cost,mycoaid_charges,NEW.regpid,6,NEW.doctor_id,tarif_dokter,1,newdiscount,
                  --(SELECT c.nama ||' ['||d.name_formal||']' FROM list_dokter c,department d WHERE c.pid=NEW.doctor_id AND d.did=NEW.current_dept_nr),
                  (SELECT d.name_formal  FROM department d WHERE d.did=NEW.current_dept_nr),
                  NEW.modify_id,NEW.create_id,NEW.reg_date,dr_cost,(tarif_dokter-coalesce(dr_cost,0)),
                  dr_cost,(tarif_dokter-coalesce(dr_cost,0)));
       END IF;
    END IF;
    */

    /**tidak ada jasa rs di brawijaya, pau
      SELECT INTO gmtid_jasars gmtid FROM system_gmt WHERE keyname='jasa_rs';
      -- biaya jasa rs
      IF tarif_rs > 0 AND new_askes='f' THEN    
        INSERT INTO bill_patient_row (gmtid,regpid,bphid,bill_id,amount,numcount,discount,description,modify_id,create_id,input_date)
        VALUES (gmtid_jasars,NEW.regpid,bphid_jasa,NEW.doctor_id,tarif_rs,1,0,ket_rs,NEW.modify_id,NEW.create_id,NEW.reg_date);
      END IF;
    */

    END IF;


/*
    IF NEW.is_inpatient = 't' THEN -- ada biaya jpk
      SELECT INTO myjpk_harga a.service_price FROM vhotel_bed a WHERE a.hbid=NEW.current_bed_nr;
      IF NOT FOUND THEN
        RETURN NEW;
      END IF;
      INSERT INTO bill_patient_row (gmtid,regpid,bphid,bill_id,amount,numcount,discount,description,modify_id,create_id,input_date) VALUES (didcoaid,NEW.regpid,22,NEW.regpid,myjpk_harga,1,0,'Jasa Pelayanan Keperawatan',NEW.modify_id,NEW.create_id,NEW.reg_date);
    END IF;
*/
    -- cleanup
/*  -- di rem dulu ama dadan 2007-11-17
    -- di buka lagi ama haekal 2007-11-20
*/
    --IF NEW.is_inpatient = 'f' AND NEW.current_dept_nr <> 26 THEN
       SELECT INTO urutan_janji urutan FROM regpatient_sequence WHERE regpid=(SELECT peid FROM perjanjian WHERE pid=NEW.pid AND did=NEW.current_dept_nr AND DATE(tgl_janji) = DATE(NEW.reg_date));
       --DELETE FROM perjanjian WHERE pid=NEW.pid AND did=NEW.current_dept_nr AND DATE(tgl_janji) = DATE(NEW.reg_date);
      
      	--GANTI KONSEP TIDAK LANGSUNG HAPUS NAMUN DIPINDAHKAN KE TABLE PERJANJIAN_FOR_BACKUP DENGAN FLAGING REGPID TERISI SEBAGAI PEMBEDA BAHWA PERJANJIAN INI TELAH BERHASIL REGISTRASI
		UPDATE perjanjian SET regpid = NEW.regpid WHERE peid = NEW.peid;
		INSERT INTO perjanjian_for_backup SELECT NEW.create_id,NEW.reg_date, 'registered',a.* FROM perjanjian a WHERE a.peid = NEW.peid;
		DELETE FROM perjanjian WHERE peid = NEW.peid;
		--GANTI KONSEP TIDAK LANGSUNG HAPUS NAMUN DIPINDAHKAN KE TABLE PERJANJIAN_FOR_BACKUP DENGAN FLAGING REGPID TERISI SEBAGAI PEMBEDA BAHWA PERJANJIAN INI TELAH BERHASIL REGISTRASI
    --END IF;

    -- start : antrian pasien
    -- by kel
    IF NEW.is_phone_call = 'f' AND NEW.is_inpatient = 'f' AND NEW.dsid IS NOT NULL AND NEW.pid <> 0 THEN
       IF urutan_janji IS NOT NULL THEN 
       INSERT INTO regpatient_sequence (regpid,reg_date,reg_date_orig,doc_id,dsid,did,urutan,urutan_orig,is_perjanjian, single_antrian) VALUES (NEW.regpid,NEW.reg_date,NEW.reg_date,NEW.doctor_id,NEW.dsid,NEW.current_dept_nr,urutan_janji,NEW.urutan,NEW.is_perjanjian, NEW.single_antrian);
       END IF;
       IF urutan_janji IS NULL THEN 
       INSERT INTO regpatient_sequence (regpid,reg_date,reg_date_orig,doc_id,dsid,did,urutan,urutan_orig,is_perjanjian, single_antrian) VALUES (NEW.regpid,NEW.reg_date,NEW.reg_date,NEW.doctor_id,NEW.dsid,NEW.current_dept_nr,NEW.urutan,NEW.urutan,NEW.is_perjanjian, NEW.single_antrian);
       END IF;
    END IF;
    ----- end : antrian pasien


  -- START  AUTO CHARGE TREATMENT (HANYA UNTUK RAWAT JALAN DAN CEK CONFIGS_RS) --------
    SELECT INTO use_autocharge data FROM configs_rs WHERE confname = 'use_autocharge_treatment_reg_rj';
	SELECT INTO mydeptlist is_dept_list FROM department WHERE did = NEW.current_dept_nr;
    SELECT INTO mydepttype dept_type FROM department WHERE did = NEW.current_dept_nr;
    
    IF NEW.is_inpatient = 'f'  AND mydeptlist = 2 AND mydepttype = 0 AND NEW.current_dept_nr NOT IN (18) AND use_autocharge = 't' THEN
    
    SELECT INTO newhcid get_effective_hcid(0, NEW.regpid);
    
	/*
      FOR myrow IN SELECT a.ptiid, c.did
        FROM poly_tdk_list a,poly_tdk_list_sub aa, poly_tdk_sub c
        WHERE a.ptiid = aa.ptiid AND
              aa.ptsid = c.ptsid AND 
              c.did = NEW.current_dept_nr and
              a.is_del is FALSE AND
              a.is_autocharge = 't' LOOP 
	*/

      FOR myrow IN SELECT ptiid FROM emp WHERE pid = NEW.doctor_id AND ptiid IS NOT NULL LOOP
      
          SELECT INTO mypttid pttid
              FROM poly_tdk_tarif
              WHERE ptiid = myrow.ptiid AND
                    hcid = newhcid AND
                  ttid = (SELECT ttid FROM person WHERE pid = NEW.doctor_id) AND
                    fgid = COALESCE((SELECT fgid FROM insurance_firm WHERE ifirm_id = COALESCE(NEW.ifirm_id,0)),1) AND
                    periode_start <= myinput_date AND 
                    is_active ='t' AND 
                    tarif_tdk > 0 
              ORDER BY periode_start DESC 
              LIMIT 1;
              
              IF mypttid IS NULL THEN -- kalau ngga ketemu coba cek tarif umum              
                  SELECT INTO mypttid pttid
                  FROM poly_tdk_tarif
                  WHERE ptiid = myrow.ptiid AND
                        hcid = newhcid AND
                        ttid = (SELECT ttid FROM person WHERE pid = NEW.doctor_id) AND
                        fgid = 1 AND
                        periode_start <= myinput_date AND 
                        is_active ='t' AND 
                        tarif_tdk > 0 
                  ORDER BY periode_start DESC 
                  LIMIT 1;
              END IF;
          
              -- kalau ada tarif di insert
              IF mypttid > 0 THEN 
                INSERT INTO patient_tindakan (regpid, tgl_tindakan, doctor_id, ptiid, modify_id, create_id, jumlah, pttid, doctor_id_k, did)
                  VALUES (NEW.regpid, NEW.reg_date, NEW.doctor_id, myrow.ptiid, NEW.modify_id, NEW.create_id, 1, mypttid, NEW.nurse_id, NEW.current_dept_nr);
              ELSE
                RAISE EXCEPTION 'TARIF TINDAKAN KONSULTASI BELUM DISET, ptiid = %', myrow.ptiid;
              END IF;
              
        END LOOP;
    END IF;
  -- END  AUTO CHARGE TREATMENT --------

    RETURN NEW;
END;