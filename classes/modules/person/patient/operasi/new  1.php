<?
DECLARE     

    rs_dr RECORD;    
    otdkid_pertama or_order_tdk.otdkid%TYPE;
    ootid_pertama or_order_tdk.ootid%TYPE;
    
    rs_regpid or_order.regpid%TYPE;
    rs_hcid or_order.hcid%TYPE;
    dr_anastesi_id or_order_dokter.doctor_id%TYPE;
    dr_ansthesi_ttid person.ttid%TYPE;
    temp_tarif NUMERIC := 0;
    
    temp_cost_dr NUMERIC := 0;
    temp_cost_jp NUMERIC := 0;
    temp_cost_other NUMERIC := 0;
    temp_sales_rs NUMERIC := 0;
    temp_skb NUMERIC := 0;
    
    rs_oodid or_order_dokter.oodid%TYPE;
    get_ooid or_order.ooid%TYPE;
    
    cost_dr_ref or_tarif_standard.cost_dr%TYPE;
    cost_jp_ref or_tarif_standard.cost_jp%TYPE;
    cost_other_ref or_tarif_standard.cost_other%TYPE;
    sales_rs_ref or_tarif_standard.sales_rs%TYPE;
    skb_ref or_tarif_standard.skb%TYPE;
    
    cost_dr_max or_tarif_standard.cost_dr%TYPE;
    cost_jp_max or_tarif_standard.cost_jp%TYPE;
    cost_other_max or_tarif_standard.cost_other%TYPE;
    sales_rs_max or_tarif_standard.sales_rs%TYPE;
    skb_max or_tarif_standard.skb%TYPE;
    
    orrid or_order.orrid%TYPE;
    ortype or_order.or_type%TYPE;
    usetype or_order.use_type%TYPE;
    usetype_persentase NUMERIC(14,4);
    
    usetype_persentase_operator NUMERIC(14,4);
    usetype_persentase_anastesi NUMERIC(14,4);
    usetype_persentase_resusitator NUMERIC(14,4);
    usetype_persentase_tambahan NUMERIC(14,4);
    usetype_persentase_alat NUMERIC(14,4);
    usetype_persentase_ruangan NUMERIC(14,4);
    
    use_type_operator use_type.use_operator%TYPE;
    use_type_anastesi use_type.use_anastesi%TYPE;
    use_type_resusitator use_type.use_resusitator%TYPE;
    use_type_tambahan use_type.use_tambahan%TYPE;
    use_type_alat use_type.use_alat%TYPE;
    use_type_ruangan use_type.use_ruangan%TYPE;
    
    usetype_tarif bill_patient_row.amount%TYPE;
    usetype_tarif_kso bill_patient_row.amount%TYPE;
    jamlebih or_order.jam_lebih%TYPE;
    rplebih or_order.rp_lebih%TYPE;
    fixed_ttid or_tarif_standard.ttid%TYPE;
            
    dr_anastesi_name person.name_real%TYPE;
    bpid_room bill_patient_row.bpid%TYPE;
    bpid_dr bill_patient_row.bpid%TYPE;
    rs_tdk RECORD;
    rs2 RECORD;
    rs_del    RECORD;
    isvalid VARCHAR;
    jml INTEGER;
    nomor INTEGER :=0;
    myrow RECORD;
    myrow_ans RECORD;
    myrow2 RECORD;
    myrow3 RECORD;
    myrow_tdk RECORD;
    myrow_ref RECORD;
    ket text := 'ROOM OT ';
    myhcid hotel_class.hcid%TYPE;
    default_odc_class int4 := 10;
    myifirm_id regpatient.ifirm_id%TYPE;           
    myfgid regpatient.fgid%TYPE;           
    txt_jamlebih TEXT := 'Biaya penambahan kamar operasi';
    key_title TEXT := 'jamlebih'; --do not change
    mytarif_kamar NUMERIC := 0;   
    tarif_alat NUMERIC := 0;        
    idbprid bill_patient_row.bprid%TYPE;
    persen_jamlebih NUMERIC;
    
    -- or_order_tdk
    myregpid regpatient.regpid%TYPE;
    myorrid or_order.orrid%TYPE;
    persen_cito NUMERIC(14,4) := 0;
    rs record;
    jml_tdk INTEGER := 0;
    
    -- or_order_dokter
    set_ooid or_order.ooid%TYPE;
    ootid2 or_order_tdk.ootid%TYPE;
    otdkid2 or_order_tdk.otdkid%TYPE;
    hcid2 or_order_tdk.hcid%TYPE;
    myid2 INTEGER;
    docref or_order_dokter.docref_id%TYPE;
    mystatus2 TEXT := 'kepala';
    orjid_ or_tindakan.orjid%TYPE;
    orjid_2 or_tindakan.orjid%TYPE;
    orjid or_tindakan.orjid%TYPE;
    oodid2 or_order_dokter.oodid%TYPE;
    get_ootid or_order_tdk.ootid%TYPE;    
    tarif_dokter2 or_tarif_standard.tarif_dokter%TYPE;
    
      tarif2 or_tarif_standard.tarif_dokter%TYPE;
      tarif3 or_tarif_standard.tarif_dokter%TYPE;
      tarif4 or_tarif_standard.tarif_dokter%TYPE;
      tarif4dijamin or_tarif_standard.skb%TYPE;
    
      tarif_cost_dr or_tarif_standard.cost_dr%TYPE;
      tarif_cost_jp or_tarif_standard.cost_jp%TYPE;
      tarif_sales_bahp or_tarif_standard.sales_bahp%TYPE;
      tarif_cost_other or_tarif_standard.cost_other%TYPE;
      tarif_sales_rs or_tarif_standard.sales_rs%TYPE;
      tarif_skb or_tarif_standard.skb%TYPE;
      
      tarif_cost_dr_orig or_tarif_standard.cost_dr%TYPE;
      tarif_cost_jp_orig or_tarif_standard.cost_jp%TYPE;
      tarif_sales_bahp_orig or_tarif_standard.sales_bahp%TYPE;
      tarif_cost_other_orig or_tarif_standard.cost_other%TYPE;
      tarif_sales_rs_orig or_tarif_standard.sales_rs%TYPE;
      tarif_skb_orig or_tarif_standard.skb%TYPE;
      
      get_tarif_dr or_tarif_standard.tarif_dokter%TYPE;
      tarif_max or_tarif_standard.tarif_dokter%TYPE;
      tarif_dokter_ref or_tarif_standard.tarif_dokter%TYPE;
      tarif_sum or_tarif_standard.tarif_dokter%TYPE;
      sum_tarif or_tarif_standard.tarif_dokter%TYPE;
      max_tarif or_tarif_standard.tarif_dokter%TYPE;
      jml_anastesi INTEGER := 0;
      jml_paramedis INTEGER := 0;
      myid INT4 := 0;
      cek BOOL := 'f';
      mystatus TEXT := 'kepala';
      persen_penyulit NUMERIC(14,4) := 0.25;
      persen_penyulit_op NUMERIC(14,4) := 0.25;
      persen_anastesi NUMERIC(14,4) := 0.33;
      persen_paramedis NUMERIC(14,4) := 0.33;
      myifirm_id2 regpatient.ifirm_id%TYPE;
      deskripsi_bill TEXT := '';
      deskripsi_bill_ref TEXT := '';
      text_cito TEXT := '';
      txt_resusitasi TEXT := 'Jasa Resusitasi, ';
      -- mode = array(0=>"normal",1=>"timsama",2=>"timbeda",3=>"konsul",4=>"konsultdk",5=>"nontim");
      persen_resusitasi NUMERIC(14,4) := 0.2;
    tarif_dr or_tarif_standard.tarif_dokter%TYPE;
    tarif_dr2 or_tarif_standard.tarif_dokter%TYPE;

    --ASKES
    kesepakatan NUMERIC := 0;
    vskb NUMERIC := 0;
    iur_bayar NUMERIC := 0;
    diskon NUMERIC := 0;
    is_askes BOOL;

    --pau:coaids
    coaid_kamar integer;
    mycoaid integer;
    mycoaid_cost integer;
    mycoaid_charges integer;
    mycoaid_anasthesi integer;
    mycoaid_anasthesi_cost integer;
    mycoaid_anasthesi_charges integer;
    
    mycoaid_jp integer;
    mycoaid_bahp integer;
    mycoaid_other integer;

    --dokter assisten. (dadan)
    myrowa RECORD;
    a_desc bill_patient_row.description%TYPE := 'PRO CHARGE DOCTOR ASSISTANT';
    a_title bill_patient_row.title%TYPE := 'Dokter Asisten';
    
    mybphid bill_patient_row.bphid%TYPE := 10;
    namaDokterConfigs or_dokter_configs.description%TYPE;
    udahadaorder BOOL := 'f';
    persentase_harga NUMERIC(14,4) := 1;
    no_urut integer := 1;
    persentase_jam_lebih NUMERIC(14,4) := 0;
    tarif_jam_lebih bill_patient_row.amount%TYPE;
    max_tarif_or bill_patient_row.amount%TYPE;
    
    --erik standarisasi
    confignya configs_rs.data%TYPE;
    tarifnya or_tarif_standard.cost_dr%TYPE;
    is_dijaminnya BOOLEAN;
    rs_standar record;
    
    mycoaid_alat integer;
    mycoaid_cost_alat integer;
    mycoaid_charges_alat integer;
    desc_alat VARCHAR(64) := 'Biaya Alat';
    
    
    myinput_date TIMESTAMP;    
    my_or_detail VARCHAR;
    
BEGIN        
    -- SEBELUM INSERT DI DELETE DULU SEMUA yang ada di bill_patient_row jika belum mengandung bpid
    -- karena perhitungan tarif jasa operasi dokter melibatkan semua dokter dan ada aturan tersendiri
        
    IF TG_OP = 'DELETE' THEN
        set_ooid = OLD.ooid;
        isvalid ='t';
    ELSE
        IF(NEW.is_valid ='t') THEN
                   isvalid := 't';
               ELSE
                   SELECT INTO isvalid is_valid FROM or_order WHERE ooid=set_ooid;
               END IF;
        set_ooid = NEW.ooid;
    END IF;
    --RAISE EXCEPTION 'OOID = %',set_ooid;
    
    SELECT INTO bpid_room bpid FROM bill_patient_row WHERE bill_id=set_ooid AND bphid=9;    
    IF bpid_room IS NULL THEN
        DELETE FROM bill_patient_row WHERE bill_id = set_ooid AND bphid IN(9,12);
    ELSE
        IF OLD.tgl_selesai IS NULL AND NEW.tgl_selesai IS NOT NULL THEN
           RETURN NEW;
        ELSE
           RAISE EXCEPTION 'Data tidak bisa dirubah lagi, karena sudah dibuat bill.';
           RETURN NEW;
        END IF;
    END IF;
    
    FOR rs_del IN SELECT oodid FROM or_order_dokter WHERE ooid=set_ooid LOOP
        -- HARUS DIPERIKSA LAGI UDAH DIBUAT BILL ATAU BELUM
        SELECT INTO bpid_dr bpid FROM bill_patient_row WHERE (bphid=10 OR bphid=11) AND bill_id = set_ooid AND bill_id=rs_del.oodid;        
        IF NOT FOUND THEN
            DELETE FROM bill_patient_row WHERE bill_id=rs_del.oodid AND (bphid=10 OR bphid=11);
        ELSE            
            IF bpid_dr IS NOT NULL THEN
               RAISE EXCEPTION 'Data tidak bisa dirubah lagi, karena sudah mengandung bpid';
               RETURN NEW;
            END IF;
        END IF;
    END LOOP;
    
    -- cek apakah masih ada order setelah proses delete
    SELECT INTO get_ooid ooid FROM or_order WHERE ooid=set_ooid;
    IF get_ooid IS NULL THEN
        --RAISE EXCEPTION 'tidak ada ooid di or_order';
        RETURN NEW;
    END IF;
    
    -- cek apakah masih ada tindakan untuk ooid=set_ooid setelah didelete
    SELECT INTO get_ooid ooid FROM or_order_tdk WHERE ooid=set_ooid;
    IF get_ooid IS NULL THEN
        --RAISE EXCEPTION 'tidak ada ooid di or_order_tdk';
        RETURN NEW;
    END IF;
    
    IF TG_OP = 'UPDATE' OR  TG_OP = 'DELETE' THEN
       IF isvalid ='t' THEN
          --Cek pasien perusahaan
          SELECT INTO myifirm_id a.ifirm_id FROM regpatient a WHERE a.regpid=(SELECT c.regpid FROM or_order c WHERE c.ooid=set_ooid);
          IF myifirm_id IS NULL THEN 
            is_dijaminnya := FALSE;
            myfgid := 1;
          ELSE
            is_dijaminnya := TRUE;
            SELECT INTO myfgid b.fgid FROM insurance_firm b WHERE b.ifirm_id=myifirm_id;
          END IF;
           
          SELECT INTO myinput_date get_tanggal_periode_tarif(NEW.regpid, NEW.tgl_operasi);
          
          --cek tarif kepala dari ooid,
          SELECT INTO tarifnya COALESCE(d.cost_dr,0)+COALESCE(d.sales_rs,0)
          FROM or_order a, or_order_tdk b, or_tindakan c, or_tarif_standard d
          WHERE a.ooid = b.ooid AND a.ooid=set_ooid AND a.hcid = b.hcid AND
                b.otdkid = c.otdkid AND c.otdkid = d.otdkid AND 
                b.hcid = d.hcid AND d.ttid = (
                                 SELECT y.ttid FROM or_order_dokter x, person y
                                 WHERE x.is_anastesi = false AND x.is_asisten = false AND 
                                       x.doctor_id = y.pid AND x.ooid = a.ooid AND x.ootid = b.ootid 
                                 ORDER BY x.oodid
                                 LIMIT 1) AND 
                d.fgid = myfgid AND
                d.periode_start <= myinput_date AND
                d.is_active IS TRUE AND
                (COALESCE(d.cost_dr,0)+COALESCE(d.sales_rs,0)) > 0
          ORDER BY d.periode_start DESC;
                                 
          --RAISE EXCEPTION '%',tarifnya;
          --jika ga ada tarif standarkeun
          IF NOT FOUND THEN
              --kalau fgidnya 1 ga bs insert
              IF myfgid = 1 THEN
                RAISE EXCEPTION '<script language="javascript">alert("Belum memiliki harga standar sesuai kelasny. Cek Master Data.");history.go(-1);</script>';
              END IF;

              --cek config setting true false
              SELECT INTO confignya data 
              FROM configs_rs a where a.confname = 'operasi_tanpa_standarisasi';
              
              --jika config ga ada
              IF confignya IS NULL OR confignya = '' THEN
                 RAISE EXCEPTION '<script language="javascript">alert("Settingan general setup config operasi null, cek tarif gagal");history.go(-1);</script>';
              END IF; 
               
              IF confignya = 't' AND confignya = 'f' THEN
                 RAISE EXCEPTION '<script language="javascript">alert("Settingan general setup config operasi bukan f / t, cek tarif gagal");history.go(-1);</script>';
              END IF;
              
              --jika config false dan dijamin maka standarkan
              IF confignya='f' AND myifirm_id IS NOT NULL THEN
                  myfgid := 1;
                  is_dijaminnya := FALSE;
              ELSE
                 RAISE EXCEPTION '<script language="javascript">alert("Tidak dijamin dan tidak ada harga standar. Cek Master Data.");history.go(-1);</script>';
              END IF; 
          END IF;
                               
		  max_tarif_or := 0;
          
          -- mencari tarif terbesar dengan periode tarif
          FOR rs_tdk IN SELECT * FROM or_order_tdk a WHERE ooid=set_ooid
          LOOP
          		SELECT INTO myrow (COALESCE(b.cost_dr,0)+COALESCE(b.sales_rs,0)) as tarif_operator
          		FROM or_tindakan a, or_tarif_standard b
                WHERE a.otdkid = b.otdkid AND
                      a.otdkid = rs_tdk.otdkid AND
                      b.hcid = rs_tdk.hcid AND
                      b.fgid = myfgid AND
                      b.ttid = (SELECT bb.ttid FROM or_order_dokter aa, person bb 
                      			WHERE aa.doctor_id = bb.pid AND aa.ootid = rs_tdk.ootid AND aa.status_dokter = 1
                                ORDER BY aa.oodid
                                LIMIT 1) AND
                      b.periode_start <= myinput_date AND
                      b.is_active IS TRUE AND
                      (COALESCE(b.cost_dr,0)+COALESCE(b.sales_rs,0)) > 0
          		ORDER BY b.periode_start DESC
                LIMIT 1;
                
                IF max_tarif_or < myrow.tarif_operator THEN
                	  max_tarif_or := myrow.tarif_operator;
                      ootid_pertama := rs_tdk.ootid;
                      otdkid_pertama := rs_tdk.otdkid;
                END IF;                
          END LOOP;    
          -- END - mencari tarif terbesar dengan periode tarif      
                               
          --RAISE EXCEPTION 'max_tarif_or = %',max_tarif_or;          
          FOR rs IN SELECT a.*, b.ootid, b.otdkid as otdk_id , b.tgl_tindakan, c.tdkname as longname,
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'ot_in'::text)) AS coaid,
                           (SELECT dd.coaid_cost FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'ot_in'::text)) AS coaid_cost,
                           
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'ot_out'::text)) AS coaid_out,
                           (SELECT dd.coaid_cost FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'ot_out'::text)) AS coaid_cost_out,
                           
                           (SELECT k.coaid_provision FROM department_coa k WHERE e.did=k.did LIMIT 1) AS coaid_provision,
                           
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'jp_in'::text)) AS coaid_jp,
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'jp_out'::text)) AS coaid_jp_out,
                           
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'bahp_in'::text)) AS coaid_bahp,
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'bahp_out'::text)) AS coaid_bahp_out,
                           
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'other_in'::text)) AS coaid_other,
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'other_out'::text)) AS coaid_other_out,
                           
                           COALESCE(c.billname,c.tdkname) as jenis_operasi,
                           e.nama as jenis_ok,
                           c.nama_dokter_1, c.nama_dokter_2, c.nama_dokter_3,
                           c.nama_dokter_4, c.nama_dokter_5,
                           b.discount
                    FROM or_order a, or_order_tdk b, or_tindakan c, or_jenis e
                    WHERE a.ooid = b.ooid AND a.ooid=set_ooid AND a.hcid = b.hcid AND
                          b.otdkid = c.otdkid AND 
                          c.orjid = e.orjid
          LOOP            
                        
       	      -- timpa otdkid yang di or_order dengan or_order_tdk (otdkid yg di or_order itu coding jadul)
              rs.otdkid := rs.otdk_id;
          
              -- ambil seluruh tarif tindakan tersebut
              SELECT INTO myrow2 
              		b.*
              FROM or_tindakan a, or_tarif_standard b
              WHERE a.otdkid = b.otdkid AND
                    a.otdkid = rs.otdkid AND
                    b.hcid = rs.hcid AND
                    b.fgid = myfgid AND
                    b.ttid = (SELECT bb.ttid FROM or_order_dokter aa, person bb 
                              WHERE aa.doctor_id = bb.pid AND aa.ootid = rs.ootid AND aa.status_dokter = 1
                              ORDER BY aa.oodid
                              LIMIT 1) AND
                    b.periode_start <= myinput_date AND
                    b.is_active IS TRUE AND
                    (COALESCE(b.cost_dr,0)+COALESCE(b.sales_rs,0)) > 0
              ORDER BY b.periode_start DESC
              LIMIT 1;
          
          	  -- persentase jika tindakan lebih dari 1 
              IF ootid_pertama <> rs.ootid THEN
              	 SELECT INTO persentase_harga data::numeric FROM configs_rs WHERE confname = 'persentase_tindakan_kedua';
                 IF persentase_harga IS NULL OR NOT FOUND THEN 
                 	persentase_harga := 1;
                 ELSE
                 	persentase_harga := persentase_harga/100;
                 END IF;
              else               
                 persentase_harga := 1;	 
              END IF;
                            
              -- start: biaya ruang ok 
              mytarif_kamar = myrow2.tarif_kamar;
              
              IF rs.hcid <> 0 THEN --inpatient
                 SELECT INTO coaid_kamar coaid FROM gl_coa WHERE default_account='MY_OT_ROOM_INCOME_IP';
              ELSE  -- outpatient
                 SELECT INTO coaid_kamar coaid FROM gl_coa WHERE default_account='MY_OT_ROOM_INCOME_OP';
              END IF;

              IF NOT FOUND THEN
                 RAISE EXCEPTION '<script language="javascript">alert("COAID KAMAR OPERASI BELUM DI SET.");history.go(-1);</script>';
              END IF;
                            
              SELECT INTO usetype_persentase,use_type_operator,use_type_anastesi,use_type_resusitator,use_type_tambahan,use_type_alat,use_type_ruangan,
 						  usetype_persentase_operator, usetype_persentase_anastesi, usetype_persentase_resusitator, usetype_persentase_tambahan, usetype_persentase_alat, usetype_persentase_ruangan
              persentase_tarif, use_operator, use_anastesi, use_resusitator, use_tambahan, use_alat, use_ruangan, persentase_operator, persentase_anastesi, persentase_resusitator, persentase_tambahan, persentase_alat, persentase_ruangan
              FROM use_type a WHERE a.utid = rs.use_type;
              
              IF use_type_ruangan IS TRUE THEN 
                 usetype_tarif := (usetype_persentase_ruangan/100) * mytarif_kamar;
                 usetype_tarif_kso := (usetype_persentase_ruangan/100) * myrow2.kso;
              ELSE
                 usetype_tarif := 0;
                 usetype_tarif_kso := 0;
              END IF;
                            
              mytarif_kamar := mytarif_kamar + usetype_tarif;
              myrow2.kso := myrow2.kso + usetype_tarif_kso;              
              
              IF mytarif_kamar = 0 OR mytarif_kamar IS NULL THEN
              		RAISE EXCEPTION 'Belum ada tarif kamar';
              END IF;
              
              -- tagihan kamar hanya untuk tindakan pertama       
             IF mytarif_kamar IS NOT NULL AND mytarif_kamar > 0 AND ootid_pertama = rs.ootid THEN
                INSERT INTO bill_patient_row (
                       coaid,regpid,bphid,
                       bill_id,amount,numcount,
                       discount,description,create_id,
                       create_time,input_date,title,
                       base_id, sales_rs, sales_rs_orig,
                       ifirm_id,fgid,is_dijamin,
                       periode_id, hcid, kso, kso_orig) 
                VALUES (
                       coaid_kamar,rs.regpid,9,
                       rs.ooid, ROUND(mytarif_kamar,-2), 1,
                       0, ket, NEW.modify_id,
                       NEW.modify_time, rs.tgl_operasi, 'kamar operasi', 
                       otdkid_pertama, ROUND(mytarif_kamar,-2), ROUND(mytarif_kamar,-2),
                       myifirm_id,myfgid,is_dijaminnya,
                       myrow2.periode_id, myrow2.hcid, myrow2.kso, myrow2.kso);
             END IF; 
             -- end: biaya ruang ok
             
             -- tarif kelebihan dipisahkan kata bang joko dan hasilnya di dapat dari NEW.rp_lebihnya
             tarif_jam_lebih := NEW.rp_lebih;
             IF NEW.jam_lebih > 0 AND tarif_jam_lebih > 0 AND ootid_pertama = rs.ootid THEN
                INSERT INTO bill_patient_row (
                       coaid,regpid,bphid,
                       bill_id,amount,numcount,
                       discount,description,create_id,
                       create_time,input_date,title,
                       base_id, sales_rs, sales_rs_orig,
                       ifirm_id,fgid,is_dijamin,
                       periode_id, hcid) 
                VALUES (
                       coaid_kamar,rs.regpid,9,
                       rs.ooid, ROUND(tarif_jam_lebih,-2), 1,
                       0, ket||' - OVERTIME', NEW.modify_id,
                       NEW.modify_time, rs.tgl_operasi, 'kamar operasi', 
                       otdkid_pertama, ROUND(tarif_jam_lebih,-2), ROUND(tarif_jam_lebih,-2),
                       myifirm_id,myfgid,is_dijaminnya,
                       myrow2.periode_id, myrow2.hcid);             
             END IF;
             
             --start recovery room             
             IF NEW.jam_rr > 0 AND NEW.roomrr > 0 AND NEW.rp_lebih_rr > 0 AND ootid_pertama = rs.ootid THEN
                INSERT INTO bill_patient_row (
                       coaid,regpid,bphid,
                       bill_id,amount,numcount,
                       discount,description,create_id,
                       create_time,input_date,title,
                       base_id, sales_rs, sales_rs_orig,
                       ifirm_id,fgid,is_dijamin, periode_id
                       ) 
                VALUES (
                       coaid_kamar, rs.regpid ,9,
                       rs.ooid, NEW.rp_lebih_rr, NEW.jam_rr,
                       0, ket||' - Recovery Room', NEW.modify_id,
                       NEW.modify_time, rs.tgl_operasi, 'kamar_recovery', 
                       otdkid_pertama, NEW.rp_lebih_rr, NEW.rp_lebih_rr,
                       myifirm_id,myfgid,is_dijaminnya,myrow2.periode_id);             
             END IF;
             --end recovery room
         
             -- end: biaya ruang ok
             
             -- start: biaya alat ok                    
             tarif_alat := (myrow2.cost_dr_alat + myrow2.sales_rs_alat);             
             -- pake persentase penggunaan tipe operasi (master data)
 			 IF use_type_alat IS TRUE THEN 
                 tarif_alat := ((usetype_persentase/100) * tarif_alat) + tarif_alat;    
                 myrow2.cost_dr_alat := (((usetype_persentase/100) * myrow2.cost_dr_alat) + myrow2.cost_dr_alat) * persentase_harga;
                 myrow2.sales_rs_alat := (((usetype_persentase/100) * myrow2.sales_rs_alat) + myrow2.sales_rs_alat) * persentase_harga;              
             END IF;
             
             --IF tarif_alat IS NOT NULL AND tarif_alat > 0 AND persentase_harga = 1 THEN
             IF tarif_alat IS NOT NULL AND tarif_alat > 0 AND ootid_pertama = rs.ootid THEN
                IF rs.hcid <> 0 THEN --inpatient
                   mycoaid_alat := rs.coaid;
                   mycoaid_cost_alat := rs.coaid_cost;
                   mycoaid_charges_alat := rs.coaid_provision;
                ELSE
                   mycoaid_alat := rs.coaid_out;
                   mycoaid_cost_alat := rs.coaid_cost_out;
                   mycoaid_charges_alat := rs.coaid_provision;       
                END IF;
    
                INSERT INTO bill_patient_row (
                       coaid,coaid_cost,coaid_charges,
                       regpid,bphid,bill_id,
                       amount,numcount,
                       discount,description,modify_id,
                       create_id,input_date, cost_dr, 
                       sales_rs, cost_dr_orig, sales_rs_orig,
                       base_id,ifirm_id,fgid,is_dijamin,
                       periode_id, hcid) 
                VALUES (
                         mycoaid_alat, mycoaid_cost_alat, mycoaid_charges_alat,
                         rs.regpid,12,rs.ooid,
                         tarif_alat, 1,
                         0,desc_alat || ' ' || (rs.jenis_operasi) /* || ' - ' || (rs.longname) */,NEW.modify_id,
                         NEW.create_id,rs.tgl_operasi, 
                         myrow2.cost_dr_alat, myrow2.sales_rs_alat, myrow2.cost_dr_alat, myrow2.sales_rs_alat,
                         rs.ootid,myifirm_id,myfgid,is_dijaminnya,
                         myrow2.periode_id, myrow2.hcid);             
             END IF;
             -- end: biaya alat ok
              
             FOR rs_tdk IN SELECT a.*, b.name_real as nama_dokter
                           FROM or_order_dokter a, person b
                           WHERE a.ooid = rs.ooid AND a.ootid = rs.ootid AND a.doctor_id = b.pid 
                           ORDER BY a.status_dokter
             LOOP                
                 IF rs.hcid <> 0 THEN --inpatient
                    mycoaid         := rs.coaid;
                    mycoaid_cost    := rs.coaid_cost;
                    mycoaid_charges := rs.coaid_provision;                    
                    mycoaid_jp 		:= rs.coaid_jp;
                    mycoaid_bahp 	:= rs.coaid_bahp;
                    mycoaid_other	:= rs.coaid_other;                    
                    SELECT INTO mycoaid_anasthesi,mycoaid_anasthesi_cost,mycoaid_anasthesi_charges 
                    			coaid,coaid_cost,coaid_provision 
                    FROM department_coa 
                    WHERE did=66 AND mytype='ot_in';
                 ELSE -- outpatient
                    mycoaid         := rs.coaid_out;
                    mycoaid_cost    := rs.coaid_cost_out;
                    mycoaid_charges := rs.coaid_provision;
                    mycoaid_jp 		:= rs.coaid_jp_out;
                    mycoaid_bahp 	:= rs.coaid_bahp_out;
                    mycoaid_other	:= rs.coaid_other_out;
                    SELECT INTO mycoaid_anasthesi,mycoaid_anasthesi_cost,mycoaid_anasthesi_charges 
                    			coaid,coaid_cost,coaid_provision 
                 	FROM department_coa 
                    WHERE did=66 AND mytype='ot_out';
                 END IF;
                 
                 IF rs_tdk.status_dokter = 1 THEN -- dokter operator
                    tarif_dokter2 := (rs_tdk.prosentase/100) * (myrow2.cost_dr + myrow2.sales_rs);                    
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ' (' || rs_tdk.nama_dokter || ')';
                    mystatus2 := 'kepala';
                    tarif_cost_dr 		:= (rs_tdk.prosentase/100) * myrow2.cost_dr;
                    tarif_cost_dr_orig 	:= (rs_tdk.prosentase/100) * myrow2.cost_dr;
                    tarif_cost_jp 		:= (rs_tdk.prosentase/100) * myrow2.cost_jp;
                    tarif_cost_jp_orig 	:= (rs_tdk.prosentase/100) * myrow2.cost_jp;
                    tarif_sales_bahp 		:= (rs_tdk.prosentase/100) * myrow2.sales_bahp;
                    tarif_sales_bahp_orig 	:= (rs_tdk.prosentase/100) * myrow2.sales_bahp;
                    tarif_cost_other 		:= (rs_tdk.prosentase/100) * myrow2.cost_other;
                    tarif_cost_other_orig 	:= (rs_tdk.prosentase/100) * myrow2.cost_other;
                    tarif_sales_rs 		:= (rs_tdk.prosentase/100) * myrow2.sales_rs;
                    tarif_sales_rs_orig := (rs_tdk.prosentase/100) * myrow2.sales_rs;
                    
                    mybphid := 10;
                 ELSIF rs_tdk.status_dokter = 2 THEN -- dokter anasthesi                    
                    tarif_dokter2 := (rs_tdk.prosentase/100) * (myrow2.cost_dr_anas + myrow2.sales_rs_anas);
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ', anasthesy, ('||rs_tdk.nama_dokter||')';
                    mystatus2 := 'anasthesy';
                    tarif_cost_dr := (rs_tdk.prosentase/100) * myrow2.cost_dr_anas;
                    tarif_cost_dr_orig := (rs_tdk.prosentase/100) * myrow2.cost_dr_anas;
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp 		:= 0;
                    tarif_sales_bahp_orig 	:= 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := (rs_tdk.prosentase/100) * myrow2.sales_rs_anas;
                    tarif_sales_rs_orig := (rs_tdk.prosentase/100) * myrow2.sales_rs_anas;
                    IF myhcid <> 0 THEN --inpatient
                       SELECT INTO mycoaid,mycoaid_cost,mycoaid_charges coaid,coaid_cost,coaid_provision FROM department_coa WHERE did=66 AND mytype='ot_in';
                    ELSE
                       SELECT INTO mycoaid,mycoaid_cost,mycoaid_charges coaid,coaid_cost,coaid_provision FROM department_coa WHERE did=66 AND mytype='ot_out';
                    END IF;
                    
                    mybphid := 11;
                 ELSIF rs_tdk.status_dokter = 3 THEN -- ass dokter
                    tarif_dokter2 := myrow2.cost_dr_ass + myrow2.sales_rs_ass;
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ', ' || a_title || ', (' || rs_tdk.nama_dokter || ')';
                    mystatus2 := a_title;
                    tarif_cost_dr := myrow2.cost_dr_ass;
                    tarif_cost_dr_orig := myrow2.cost_dr_ass;
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp 		:= 0;
                    tarif_sales_bahp_orig 	:= 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := myrow2.sales_rs_ass;
                    tarif_sales_rs_orig := myrow2.sales_rs_ass;
                    
                    mybphid := 10;
                 ELSIF rs_tdk.status_dokter = 4 THEN -- ass anasthesi
                    tarif_dokter2 := myrow2.cost_dr_ass_anas + myrow2.sales_rs_ass_anas;                    
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ', Ass. anasthesi, ('||rs_tdk.nama_dokter||')';
                    mystatus2 := 'Ass. anasthesi';
                    tarif_cost_dr := myrow2.cost_dr_ass_anas;
                    tarif_cost_dr_orig := myrow2.cost_dr_ass_anas;
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp 		:= 0;
                    tarif_sales_bahp_orig 	:= 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := myrow2.sales_rs_ass_anas;
                    tarif_sales_rs_orig := myrow2.sales_rs_ass_anas;
                    IF myhcid <> 0 THEN --inpatient
                       SELECT INTO mycoaid,mycoaid_cost,mycoaid_charges coaid,coaid_cost,coaid_provision FROM department_coa WHERE did=66 AND mytype='ot_in';
                    ELSE
                       SELECT INTO mycoaid,mycoaid_cost,mycoaid_charges coaid,coaid_cost,coaid_provision FROM department_coa WHERE did=66 AND mytype='ot_out';
                    END IF;
                    
                    mybphid := 11;
                 ELSIF rs_tdk.status_dokter = 5 THEN -- resusitator                    
                    tarif_dokter2 := myrow2.cost_dr_res + myrow2.sales_rs_res;
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ' , resusitator, (' || rs_tdk.nama_dokter || ')';
                    mystatus2 := 'resusitator';
                    tarif_cost_dr := myrow2.cost_dr_res;
                    tarif_cost_dr_orig := myrow2.cost_dr_res;
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp 		:= 0;
                    tarif_sales_bahp_orig 	:= 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := myrow2.sales_rs_res;
                    tarif_sales_rs_orig := myrow2.sales_rs_res;
                    
                    mybphid := 10;
                 ELSIF rs_tdk.status_dokter = 6 THEN -- dokter 6
                    SELECT INTO namaDokterConfigs a.description FROM or_dokter_configs a WHERE a.odcid = 6;                    
                    tarif_dokter2 := COALESCE(myrow2.cost_dr1,0) + COALESCE(myrow2.sales_rs1,0);
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ' , ' || COALESCE(rs.nama_dokter_1, namaDokterConfigs) || ', (' || rs_tdk.nama_dokter || ')';
                    mystatus2 := namaDokterConfigs;
                    tarif_cost_dr := COALESCE(myrow2.cost_dr1,0);
                    tarif_cost_dr_orig := COALESCE(myrow2.cost_dr1,0);
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp 		:= 0;
                    tarif_sales_bahp_orig 	:= 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := COALESCE(myrow2.sales_rs1,0);
                    tarif_sales_rs_orig := COALESCE(myrow2.sales_rs1,0);
                    
                    mybphid := 10;
                 ELSIF rs_tdk.status_dokter = 7 THEN -- dokter 7
                    SELECT INTO namaDokterConfigs a.description FROM or_dokter_configs a WHERE a.odcid = 7;                    
                    tarif_dokter2 := COALESCE(myrow2.cost_dr2,0) + COALESCE(myrow2.sales_rs2,0);
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ' , ' || COALESCE(rs.nama_dokter_2, namaDokterConfigs) || ', (' || rs_tdk.nama_dokter || ')';
                    mystatus2 := namaDokterConfigs;
                    tarif_cost_dr := COALESCE(myrow2.cost_dr2,0);
                    tarif_cost_dr_orig := COALESCE(myrow2.cost_dr2,0);
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp 		:= 0;
                    tarif_sales_bahp_orig 	:= 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := COALESCE(myrow2.sales_rs2,0);
                    tarif_sales_rs_orig := COALESCE(myrow2.sales_rs2,0);
                    
                    mybphid := 10;
                 ELSIF rs_tdk.status_dokter = 8 THEN -- dokter 8
                    SELECT INTO namaDokterConfigs a.description FROM or_dokter_configs a WHERE a.odcid = 8;                    
                    tarif_dokter2 := COALESCE(myrow2.cost_dr3,0) + COALESCE(myrow2.sales_rs3,0);
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ' , ' || COALESCE(rs.nama_dokter_3, namaDokterConfigs) || ', (' || rs_tdk.nama_dokter || ')';
                    mystatus2 := namaDokterConfigs;
                    tarif_cost_dr := COALESCE(myrow2.cost_dr3,0);
                    tarif_cost_dr_orig := COALESCE(myrow2.cost_dr3,0);
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp 		:= 0;
                    tarif_sales_bahp_orig 	:= 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := COALESCE(myrow2.sales_rs3,0);
                    tarif_sales_rs_orig := COALESCE(myrow2.sales_rs3,0);
                    
                    mybphid := 10;
                 ELSIF rs_tdk.status_dokter = 9 THEN -- dokter 9
                    SELECT INTO namaDokterConfigs a.description FROM or_dokter_configs a WHERE a.odcid = 9;                    
                    tarif_dokter2 := COALESCE(myrow2.cost_dr4,0) + COALESCE(myrow2.sales_rs4,0);
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ' , ' || COALESCE(rs.nama_dokter_4, namaDokterConfigs) || ', (' || rs_tdk.nama_dokter || ')';
                    mystatus2 := namaDokterConfigs;
                    tarif_cost_dr := COALESCE(myrow2.cost_dr4,0);
                    tarif_cost_dr_orig := COALESCE(myrow2.cost_dr4,0);
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp 		:= 0;
                    tarif_sales_bahp_orig 	:= 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := COALESCE(myrow2.sales_rs4,0);
                    tarif_sales_rs_orig := COALESCE(myrow2.sales_rs4,0);
                    
                    mybphid := 10;
                 ELSE -- dokter 10
                    SELECT INTO namaDokterConfigs a.description FROM or_dokter_configs a WHERE a.odcid = 10;                    
                    tarif_dokter2 := COALESCE(myrow2.cost_dr5,0) + COALESCE(myrow2.sales_rs5,0);
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ' , ' || COALESCE(rs.nama_dokter_5, namaDokterConfigs) || ', (' || rs_tdk.nama_dokter || ')';
                    mystatus2 := namaDokterConfigs;
                    tarif_cost_dr := COALESCE(myrow2.cost_dr5,0);
                    tarif_cost_dr_orig := COALESCE(myrow2.cost_dr5,0);
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp 		:= 0;
                    tarif_sales_bahp_orig 	:= 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := COALESCE(myrow2.sales_rs5,0);
                    tarif_sales_rs_orig := COALESCE(myrow2.sales_rs5,0);
                                         
                    mybphid := 10;
                 END IF;
                                  
                 ---Operator
                 IF (use_type_operator IS TRUE AND rs_tdk.status_dokter IN (1,3)) THEN 
                     tarif_dokter2 := ((usetype_persentase_operator/100) * tarif_dokter2) + tarif_dokter2;
                     tarif_cost_dr := ((usetype_persentase_operator/100) * tarif_cost_dr) + tarif_cost_dr;
                     tarif_cost_dr_orig := ((usetype_persentase_operator/100) * tarif_cost_dr_orig) + tarif_cost_dr_orig;                     
                     tarif_cost_jp := ((usetype_persentase_operator/100) * tarif_cost_jp) + tarif_cost_jp;
                     tarif_cost_jp_orig := ((usetype_persentase_operator/100) * tarif_cost_jp_orig) + tarif_cost_jp_orig;                     
                     tarif_sales_bahp := ((usetype_persentase_operator/100) * tarif_sales_bahp) + tarif_sales_bahp;
                     tarif_sales_bahp_orig := ((usetype_persentase_operator/100) * tarif_sales_bahp_orig) + tarif_sales_bahp_orig;                     
                     tarif_cost_other := ((usetype_persentase_operator/100) * tarif_cost_other) + tarif_cost_other;
                     tarif_cost_other_orig := ((usetype_persentase_operator/100) * tarif_cost_other_orig) + tarif_cost_other_orig;                     
                     tarif_sales_rs := ((usetype_persentase_operator/100) * tarif_sales_rs) + tarif_sales_rs;
                     tarif_sales_rs_orig := ((usetype_persentase_operator/100) * tarif_sales_rs_orig) + tarif_sales_rs_orig;
                 END IF;
                 ---Anastesi
                 IF (use_type_anastesi IS TRUE AND rs_tdk.status_dokter IN (2,4)) THEN 
                     tarif_dokter2 := ((usetype_persentase_anastesi/100) * tarif_dokter2) + tarif_dokter2;
                     tarif_cost_dr := ((usetype_persentase_anastesi/100) * tarif_cost_dr) + tarif_cost_dr;
                     tarif_cost_dr_orig := ((usetype_persentase_anastesi/100) * tarif_cost_dr_orig) + tarif_cost_dr_orig;
                     tarif_sales_rs := ((usetype_persentase_anastesi/100) * tarif_sales_rs) + tarif_sales_rs;
                     tarif_sales_rs_orig := ((usetype_persentase_anastesi/100) * tarif_sales_rs_orig) + tarif_sales_rs_orig;
                 END IF;
                 ----Resusitator
                 IF (use_type_resusitator IS TRUE AND rs_tdk.status_dokter = 5) THEN 
                     tarif_dokter2 := ((usetype_persentase_resusitator/100) * tarif_dokter2) + tarif_dokter2;
                     tarif_cost_dr := ((usetype_persentase_resusitator/100) * tarif_cost_dr) + tarif_cost_dr;
                     tarif_cost_dr_orig := ((usetype_persentase_resusitator/100) * tarif_cost_dr_orig) + tarif_cost_dr_orig;
                     tarif_sales_rs := ((usetype_persentase_resusitator/100) * tarif_sales_rs) + tarif_sales_rs;
                     tarif_sales_rs_orig := ((usetype_persentase_resusitator/100) * tarif_sales_rs_orig) + tarif_sales_rs_orig;
                 END IF;
                 ----Tambahan
                 IF (use_type_tambahan IS TRUE AND rs_tdk.status_dokter IN (6,7,8,9,10)) THEN 
                     tarif_dokter2 := ((usetype_persentase_tambahan/100) * tarif_dokter2) + tarif_dokter2;
                     tarif_cost_dr := ((usetype_persentase_tambahan/100) * tarif_cost_dr) + tarif_cost_dr;
                     tarif_cost_dr_orig := ((usetype_persentase_tambahan/100) * tarif_cost_dr_orig) + tarif_cost_dr_orig;
                     tarif_sales_rs := ((usetype_persentase_tambahan/100) * tarif_sales_rs) + tarif_sales_rs;
                     tarif_sales_rs_orig := ((usetype_persentase_tambahan/100) * tarif_sales_rs_orig) + tarif_sales_rs_orig;
                 END IF;
                                                         
                 IF rs.discount > 0 THEN
                    tarif_dokter2 			:= tarif_dokter2 * (rs.discount/100);
                    tarif_cost_dr 			:= tarif_cost_dr * (rs.discount/100);
                    tarif_cost_dr_orig 		:= tarif_cost_dr_orig * (rs.discount/100);   
                    tarif_cost_jp 			:= tarif_cost_jp * (rs.discount/100);
                    tarif_cost_jp_orig 		:= tarif_cost_jp_orig * (rs.discount/100);  
                    tarif_sales_bahp 		:= tarif_sales_bahp * (rs.discount/100);
                    tarif_sales_bahp_orig 	:= tarif_sales_bahp_orig * (rs.discount/100);  
                    tarif_cost_other 		:= tarif_cost_other * (rs.discount/100);
                    tarif_cost_other_orig 	:= tarif_cost_other_orig * (rs.discount/100);                                           
                    tarif_sales_rs 			:= tarif_sales_rs * (rs.discount/100);
                    tarif_sales_rs_orig 	:= tarif_sales_rs_orig * (rs.discount/100);
                 END IF;
                 
                 -- persentase adalah perkalian untuk tindakan lebih dari 1, kalau cuma 1 akan di kali 1
                 tarif_dokter2 			:= tarif_dokter2 		* persentase_harga;
                 tarif_cost_dr 			:= tarif_cost_dr 		* persentase_harga;
                 tarif_cost_dr_orig 	:= tarif_cost_dr_orig 	* persentase_harga;   
                 tarif_cost_jp 			:= tarif_cost_jp 		* persentase_harga;
                 tarif_cost_jp_orig 	:= tarif_cost_jp_orig 	* persentase_harga;  
                 tarif_sales_bahp 		:= tarif_sales_bahp 	* persentase_harga;
                 tarif_sales_bahp_orig 	:= tarif_sales_bahp_orig * persentase_harga;  
                 tarif_cost_other 		:= tarif_cost_other 	 * persentase_harga;
                 tarif_cost_other_orig 	:= tarif_cost_other_orig * persentase_harga;                                           
                 tarif_sales_rs 		:= tarif_sales_rs 		* persentase_harga;
                 tarif_sales_rs_orig 	:= tarif_sales_rs_orig 	* persentase_harga;
                                  
                 IF tarif_dokter2 > 0 THEN
                 	INSERT INTO bill_patient_row (
                        regpid,bphid,bill_id,
                        doctor_id,amount,potongan,
                        numcount,discount,description,
                        modify_id,create_id,input_date,
                        title,coaid,coaid_cost,
                        coaid_charges,cost_dr,cost_dr_orig,
                        cost_jp,cost_jp_orig,
                        sales_bahp,sales_bahp_orig,
                        cost_other,cost_other_orig,
                        sales_rs,sales_rs_orig,base_id,
                        ifirm_id,fgid,is_dijamin,
                        periode_id, hcid,
                        coaid_cost_jp, coaid_sales_bahp, coaid_cost_other) 
                 	VALUES (
                        rs.regpid, mybphid, rs_tdk.oodid,
                        rs_tdk.doctor_id, tarif_dokter2, 0,
                        1, 0, deskripsi_bill,
                        NEW.modify_id,NEW.modify_id,rs.tgl_operasi,
                        mystatus2,mycoaid,mycoaid_cost,
                        mycoaid_charges,tarif_cost_dr,tarif_cost_dr_orig,
                        tarif_cost_jp,tarif_cost_jp_orig,
                        tarif_sales_bahp,tarif_sales_bahp_orig,
                        tarif_cost_other, tarif_cost_other_orig,
                        tarif_sales_rs,tarif_sales_rs_orig,rs_tdk.ootid,
                        myifirm_id,myfgid,is_dijaminnya,
                        myrow2.periode_id, myrow2.hcid,
                        mycoaid_jp, mycoaid_bahp, mycoaid_other);
                 ELSE
                    --RAISE EXCEPTION '<script language="javascript">alert("BELUM ADA TARIF DOKTOR KEPALA OPERASI. Cek Master Data.");history.go(-1);</script>';
                  END IF;
             END LOOP;
             no_urut := no_urut + 1;
          END LOOP;       
          
       END IF;
    END IF;
    
    RETURN NEW;
END;