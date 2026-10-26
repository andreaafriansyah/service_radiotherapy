-- BG-248634-Ubah_Kelas_Perawatan_tidak_memperhitungkan_item_retur_dan_qty_racikan
-- Basis: get_bill_price_braw versi prod Sentra Cibinong (trigger_prod/sentra_cibinong/get_bill_price_braw.sql)
-- Perubahan hanya pada perhitungan qty komponen racikan (OBT00000)

BEGIN;

CREATE OR REPLACE FUNCTION public.get_bill_price_braw(integer, integer, integer, text, integer, integer, integer, integer, timestamp without time zone, bigint)
 RETURNS numeric
 LANGUAGE plpgsql
AS $function$
DECLARE
  mybphid ALIAS FOR $1;
  mybill_id ALIAS FOR $2;
  myhcid ALIAS FOR $3;
  mytitle ALIAS FOR $4;
  myifirm_id ALIAS FOR $5;
  mybphid_type ALIAS FOR $6;
  myttid ALIAS FOR $7;
  myfgid_in ALIAS FOR $8;
  myinputdate ALIAS FOR $9;
  myregpid ALIAS FOR $10;  
  
  myfgid INTEGER;  
  myinput_date TIMESTAMP := NOW();
  
  myret NUMERIC := 0;
  rs_temp RECORD;
  recovery_room RECORD;
  
  usetype_persentase NUMERIC(14,2) := 0;
  
  persentase_jam_lebih NUMERIC(14,2) := 0;
  usetype_tarif NUMERIC(14,2) := 0;
  tarif_jam_lebih NUMERIC(14,2) := 0;
  persentase_harga NUMERIC(14,2) := 0;
  tarif_rr NUMERIC(14,2) := 0;
  
  myadmtype TEXT;
  mycito numeric;
  
  is_max_tarif BOOLEAN := FALSE;
BEGIN

	-- jangan lupa untuk edit juga fungsi get_bill_price_braw_cost_dr

	SELECT INTO myinput_date get_tanggal_periode_tarif(myregpid , myinputdate);
	
    IF myfgid_in IS NULL THEN -- kalau null, pakai standard
    	myfgid = 1;
    ELSE
    	myfgid = myfgid_in;
    END IF;
    
    IF mybphid = 7 THEN --kamar rawat inap
                    
        SELECT INTO myret tarif 
        FROM hotel_tarif 
        WHERE hcid=myhcid AND fgid = myfgid AND periode_start <= myinput_date AND tarif > 0 AND is_active = 't'
        ORDER BY periode_start DESC 
        LIMIT 1;
        
        -- untuk toleransi
        IF mytitle <> '' AND mytitle <> '(Tambahan dari Kasir)' AND mytitle <> 'Autocharge' THEN
        	myret = myret * mytitle::numeric;
        END IF;
        
        IF NOT FOUND THEN
          RETURN 0;
        END IF;
        
    ELSIF mybphid = 15 THEN --service kamar rawat inap
                    
        SELECT INTO myret tarif_service 
        FROM hotel_tarif 
        WHERE hcid=myhcid AND fgid = myfgid AND periode_start <= myinput_date AND tarif > 0 AND is_active = 't'
        ORDER BY periode_start DESC 
        LIMIT 1;
        
        -- toleransi dihitung di luar (ada di PHP)                
        IF NOT FOUND THEN
          RETURN 0;
        END IF;
        
    ELSIF mybphid = 25 THEN --service kamar rawat inap
                    
        SELECT INTO myret tarif_drjaga 
        FROM hotel_tarif 
        WHERE hcid=myhcid AND fgid = myfgid AND periode_start <= myinput_date AND tarif > 0 AND is_active = 't'
        ORDER BY periode_start DESC 
        LIMIT 1;
        
        -- toleransi dihitung di luar
                
        IF NOT FOUND THEN
          RETURN 0;
        END IF;
        
    ELSIF mybphid = 14 THEN -- TINDAKAN PERSALINAN
    
          SELECT INTO rs_temp 
                 (CASE WHEN b.ob_detail_type = 1 THEN
                             (SELECT c.tarif
                              FROM ob_room_tarif c
                              WHERE c.obrid = a.obrid AND
                                    c.hcid = myhcid AND
                                    c.fgid = myfgid AND 
                                    periode_start <= myinput_date AND 
                                    c.tarif > 0 AND 
                                    c.is_active = 't'
                              ORDER BY periode_start DESC 
                              LIMIT 1)
                        WHEN b.ob_detail_type = 2 THEN
                             (SELECT coalesce(d.cost_dr,0) + coalesce(d.sales_rs,0)
                              FROM poly_tdk_tarif d
                              WHERE d.ptiid = x.ptiid AND
                                    d.hcid = myhcid AND
                                    d.fgid = myfgid AND
                                    d.ttid = myttid AND 
                                    periode_start <= myinput_date  AND 
                                    coalesce(d.cost_dr,0) + coalesce(d.sales_rs,0) > 0 AND 
                                    d.is_active = 't'
                              ORDER BY periode_start DESC 
                              LIMIT 1)
                              * 
                             (CASE WHEN a.doc_ref < 0 THEN
                                   0.5
                             ELSE
                                   1
                             END)
                        WHEN b.ob_detail_type = 3 THEN
                             (SELECT coalesce(d.cost_dr,0) + coalesce(d.sales_rs,0)
                              FROM poly_tdk_tarif d
                              WHERE d.ptiid = z.ptiid AND
                                    d.hcid = myhcid AND
                                    d.fgid = myfgid AND
                                    d.ttid = myttid AND 
                                    periode_start <= myinput_date  AND 
                                    coalesce(d.cost_dr,0) + coalesce(d.sales_rs,0) > 0 AND 
                                    d.is_active = 't'
                              ORDER BY periode_start DESC 
                              LIMIT 1)
                        WHEN b.ob_detail_type = 4 THEN
                             (SELECT coalesce(d.cost_dr,0) + coalesce(d.sales_rs,0)
                              FROM poly_tdk_tarif d
                              WHERE d.ptiid = y.ptiid AND
                                    d.hcid = myhcid AND
                                    d.fgid = myfgid AND
                                    d.ttid = myttid AND 
                                    periode_start <= myinput_date  AND 
                                    coalesce(d.cost_dr,0) + coalesce(d.sales_rs,0) > 0 AND 
                                    d.is_active = 't'
                              ORDER BY periode_start DESC 
                              LIMIT 1)
                        WHEN b.ob_detail_type = 5 THEN
                             (SELECT e.tarif
                              FROM ob_room_tarif e
                              WHERE e.obrid = a.obrid_observation AND
                                    e.hcid = myhcid AND
                                    e.fgid = myfgid AND 
                                    periode_start <= myinput_date AND 
                                    e.tarif > 0 AND 
                                    e.is_active = 't'
                              ORDER BY periode_start DESC
                              LIMIT 1)                              
                        WHEN b.ob_detail_type = 6 THEN
                             (SELECT coalesce(d.cost_dr,0) + coalesce(d.sales_rs,0)
                              FROM poly_tdk_tarif d
                              WHERE d.ptiid = x.ptiid AND
                                    d.hcid = myhcid AND
                                    d.fgid = myfgid AND
                                    d.ttid = myttid AND 
                                    periode_start <= myinput_date AND 
                                    coalesce(d.cost_dr,0) + coalesce(d.sales_rs,0) > 0 AND 
                                    d.is_active = 't'
                              ORDER BY periode_start DESC 
                              LIMIT 1)
                              * 
                             (CASE WHEN a.doc_ref < 0 THEN
                                   0.5
                             ELSE
                                   1
                             END)
                        END) as tarif,          		
                 (CASE WHEN b.ob_detail_type = 1 AND c.is_room IS TRUE THEN
                 			c.persen_room
                        WHEN b.ob_detail_type = 2 AND c.is_operator IS TRUE THEN
                 			c.persen_operator
                        WHEN b.ob_detail_type = 3 AND c.is_pediatric IS TRUE THEN
                 			c.persen_pediatric
                        WHEN b.ob_detail_type = 4 AND c.is_anastesi IS TRUE THEN
                 			c.persen_anastesi
                        WHEN b.ob_detail_type = 5 AND c.is_observasi IS TRUE THEN
                 			c.persen_observasi
                        WHEN b.ob_detail_type = 6 AND c.is_operator IS TRUE THEN
                 			c.persen_operator
                        ELSE
                        	0
                        END) as persen_cito
          FROM ob_order a
               LEFT JOIN poly_tdk_tarif x ON a.prstid = x.pttid
               LEFT JOIN poly_tdk_tarif y ON a.pttid_anesthesi = y.pttid
               LEFT JOIN poly_tdk_tarif z ON a.pttid_pediatric = z.pttid
               LEFT JOIN ob_tipe c ON a.tipe_persalinan = c.obtid
               , ob_order_detail b
          WHERE a.oboid = b.oboid AND
                b.obodid = mybill_id;         
          
          IF NOT FOUND THEN
              RETURN 0;
          END IF;          
          
          myret = rs_temp.tarif + ((COALESCE(rs_temp.persen_cito,0)/100) * rs_temp.tarif);
        
    ELSIF mybphid = 9 THEN -- KAMAR OPERASI
    	IF mytitle <> 'kamar_recovery' THEN
          SELECT INTO rs_temp e.use_type, c.tarif_kamar, (c.cost_dr + c.sales_rs) as tarif_dokter, e.jam_lebih
          FROM or_order_dokter a, or_order_tdk b, or_tarif_standard c, person d, or_order e
          WHERE b.otdkid = c.otdkid AND
                b.ooid = e.ooid AND
                a.ootid = b.ootid AND
                a.doctor_id = d.pid AND
                c.fgid= coalesce(myfgid,1) AND
                c.ttid = coalesce(d.ttid,1) AND
                a.is_anastesi = false AND
                a.is_asisten = false AND
                c.hcid=myhcid AND 
                b.ooid = mybill_id AND
                c.periode_start <= myinput_date AND
                (c.cost_dr + c.sales_rs) > 0 AND 
                c.is_active = 't'
          ORDER BY c.periode_start DESC 
          LIMIT 1;
                
          persentase_harga := 1;
          
          --SELECT INTO is_max_tarif (CASE WHEN rs_temp.tarif_dokter >= MAX(c.cost_dr + c.sales_rs) THEN
          SELECT INTO is_max_tarif (CASE WHEN rs_temp.tarif_dokter >= (c.cost_dr + c.sales_rs) THEN
                                         TRUE
                                    ELSE
                                         FALSE
                                    END)
          FROM or_order_dokter a, or_order_tdk b, or_tarif_standard c, person d, or_order e
          WHERE b.otdkid = c.otdkid AND
                b.ooid = e.ooid AND
                a.ootid = b.ootid AND
                a.doctor_id = d.pid AND
                c.fgid= coalesce(myfgid,1) AND
                c.ttid = coalesce(d.ttid,1) AND
                a.is_anastesi = false AND
                a.is_asisten = false AND
                c.hcid=myhcid AND 
                e.ooid = mybill_id AND
                c.periode_start <= myinput_date AND
                (c.cost_dr + c.sales_rs) > 0 AND 
                c.is_active = 't'
          ORDER BY c.periode_start DESC 
          LIMIT 1;
          
          IF is_max_tarif = FALSE THEN
              SELECT INTO persentase_harga data 
              FROM configs_rs 
              WHERE confname = 'or_persen_tdk_lanjutan';
                     
              IF NOT FOUND THEN
                 persentase_harga := 0.5;
              END IF;
          END IF;
                 
          SELECT INTO usetype_persentase 
          			  (CASE WHEN a.use_ruangan IS TRUE THEN
                      		a.persentase_ruangan
                      ELSE
                      		0
                      END)
    	  FROM use_type a WHERE a.utid = rs_temp.use_type;
          usetype_tarif := (usetype_persentase/100) * rs_temp.tarif_kamar;
              
          /*SELECT INTO persentase_jam_lebih data FROM configs_rs WHERE confname = 'or_jam_lebih';
          tarif_jam_lebih := coalesce(rs_temp.jam_lebih,0) * (persentase_jam_lebih/100) * rs_temp.tarif_kamar;*/
              
          myret := rs_temp.tarif_kamar + usetype_tarif  + COALESCE(tarif_jam_lebih, 0);
          myret := myret * persentase_harga;
               --RAISE EXCEPTION '%',myret;
          IF NOT FOUND THEN
            RETURN 0;
          END IF;
        
        
        --begin cari tarif untuk recovery room di master data by rino request pak Dede
        ELSIF mytitle = 'kamar_recovery' THEN
        	
        	SELECT INTO recovery_room jam_rr,roomrr FROM or_order WHERE ooid = mybill_id;
            
            persentase_harga := 1;
            
            IF recovery_room.jam_rr > 0 THEN
              SELECT INTO tarif_rr b.tarif 
              FROM hotel_class a JOIN ob_room_tarif b ON a.hcid = b.hcid 
                   and b.obrid = recovery_room.roomrr AND b.fgid=myfgid and a.hcid = myhcid 
              WHERE b.periode_start <= myinput_date AND
                    b.tarif > 0 AND 
                    b.is_active = 't'
              ORDER BY b.periode_start DESC 
              LIMIT 1;
            END IF;
            
            --hitung tarif
            -- udah di kali di sql nya php (disini cuma butuh harga satuan)
            --myret := recovery_room.jam_rr * tarif_rr;
            myret := tarif_rr;
            
            myret := myret * persentase_harga;
            --RAISE EXCEPTION '%',myret;
            IF NOT FOUND THEN
            	RETURN 0;
          	END IF;
            
        END IF;
        
        --END cari tarif untuk recovery room di master data by rino request pak Dede
    ELSIF mybphid = 12 THEN -- ALAT OPERASI
          
          SELECT INTO rs_temp coalesce(c.cost_dr_alat,0) as cost_dr_alat, coalesce(c.sales_rs_alat,0) as sales_rs_alat
                              ,coalesce(e.jam_lebih,0) as jam_lebih, coalesce(e.use_type,0) as use_type
          FROM or_order_alat a, or_order_tdk b, or_tarif_standard c, person d, or_order e
          WHERE a.ooid = mybill_id AND
                a.ooid = e.ooid AND
                e.ooid = b.ooid AND
                b.otdkid = c.otdkid AND
                a.doctor_id = d.pid AND
                c.fgid= coalesce(myfgid,1) AND
                c.hcid=myhcid AND 
                c.ttid = coalesce(d.ttid,1) AND 
                periode_start <= myinput_date AND 
                (coalesce(c.cost_dr_alat,0) + coalesce(c.sales_rs_alat,0)) > 0 AND 
                c.is_active = 't'
          ORDER BY periode_start DESC 
          LIMIT 1;
          
          persentase_harga := 1;
          
          SELECT INTO usetype_persentase 
          			 (CASE WHEN a.use_alat IS TRUE THEN
                      		a.persentase_alat 
                      ELSE
                      		0
                      END)
          FROM use_type a 
          WHERE a.utid = rs_temp.use_type;
          usetype_tarif := (coalesce(usetype_persentase,0)/100) * (rs_temp.cost_dr_alat + rs_temp.sales_rs_alat);
              
          /*SELECT INTO persentase_jam_lebih data FROM configs_rs WHERE confname = 'or_jam_lebih';
          tarif_jam_lebih := coalesce(rs_temp.jam_lebih,0) * (coalesce(persentase_jam_lebih,0)/100) * (rs_temp.cost_dr_alat + rs_temp.sales_rs_alat);*/
              
          myret := (rs_temp.cost_dr_alat + rs_temp.sales_rs_alat) + usetype_tarif  + COALESCE(tarif_jam_lebih, 0);
          myret := myret * persentase_harga;
              
          IF NOT FOUND THEN
            RETURN 0;
          END IF;          
          
    ELSIF mybphid IN (10,11) THEN -- OPERASI
              
            SELECT INTO rs_temp 
                        (c.cost_dr + c.sales_rs) as tarif_dokter
                        ,(c.cost_dr_ass + c.sales_rs_ass) as tarif_asisten
                        ,(c.cost_dr_anas + c.sales_rs_anas) as tarif_anastesi
                        ,(c.cost_dr_ass_anas + c.sales_rs_ass_anas) as tarif_asisten_anastesi
                        ,(c.cost_dr_res + c.sales_rs_res) as tarif_resusitator
                        ,(c.cost_dr1 + c.sales_rs1) as tarif_dokter1
                        ,(c.cost_dr2 + c.sales_rs2) as tarif_dokter2
                        ,(c.cost_dr3 + c.sales_rs3) as tarif_dokter3
                        ,(c.cost_dr4 + c.sales_rs4) as tarif_dokter4
                        ,(c.cost_dr5 + c.sales_rs5) as tarif_dokter5
                        , a.is_asisten
                        , a.status_dokter
                        , e.use_type
                        , e.jam_lebih
            FROM or_order_dokter a, or_order_tdk b, or_tarif_standard c, person d, or_order e
            WHERE a.ootid = b.ootid AND
                  b.ooid = e.ooid AND
                    b.otdkid = c.otdkid AND
                    c.hcid=myhcid AND 
                    c.fgid=coalesce(myfgid,1) AND
                    a.doctor_id = d.pid AND
                    c.ttid = coalesce(d.ttid,1) AND
                    a.oodid = mybill_id AND 
                    periode_start <= myinput_date AND
                   (c.cost_dr + c.sales_rs) > 0 AND 
                    c.is_active = 't'
            ORDER BY periode_start DESC 
            LIMIT 1;
               
        IF mybphid = 10 THEN
           IF rs_temp.status_dokter = 1 THEN
              myret = rs_temp.tarif_dokter;
           ELSIF rs_temp.is_asisten = TRUE THEN
              myret = rs_temp.tarif_asisten;
           ELSIF rs_temp.status_dokter = 5 THEN
              myret = rs_temp.tarif_resusitator;
           ELSIF rs_temp.status_dokter = 6 THEN
              myret = rs_temp.tarif_dokter1;
           ELSIF rs_temp.status_dokter = 7 THEN
              myret = rs_temp.tarif_dokter2;
           ELSIF rs_temp.status_dokter = 8 THEN
              myret = rs_temp.tarif_dokter3;
           ELSIF rs_temp.status_dokter = 9 THEN
              myret = rs_temp.tarif_dokter4;
           ELSIF rs_temp.status_dokter = 10 THEN
              myret = rs_temp.tarif_dokter5;
           END IF;
        ELSIF mybphid = 11 THEN
           IF rs_temp.is_asisten = TRUE THEN
              myret = rs_temp.tarif_asisten_anastesi;
           ELSE
              myret = rs_temp.tarif_anastesi;
           END IF;
        END IF;
        
        persentase_harga := 1;
          
        SELECT INTO is_max_tarif (CASE WHEN rs_temp.tarif_dokter >= MAX(c.tarif_dokter) THEN
                                       TRUE
                                  ELSE
                                       FALSE
                                  END)
        FROM or_order_dokter a, or_order_tdk b, or_tarif_standard c, person d
        WHERE a.ootid = b.ootid AND
                b.otdkid = c.otdkid AND
                c.hcid=myhcid AND 
                c.fgid=coalesce(myfgid,1) AND
                a.doctor_id = d.pid AND
                c.ttid = coalesce(d.ttid,1) AND
                a.oodid = mybill_id;
          
        IF is_max_tarif = FALSE THEN
            SELECT INTO persentase_harga data 
            FROM configs_rs 
            WHERE confname = 'or_persen_tdk_lanjutan';
                     
            IF NOT FOUND THEN
               persentase_harga := 0.5;
            END IF;
        END IF;
        
        -- UNTUK CITO
        IF mybphid = 10 AND (rs_temp.status_dokter = 1 OR rs_temp.is_asisten = TRUE) THEN -- dokter operator
            SELECT INTO usetype_persentase 
                         (CASE WHEN a.use_operator IS TRUE THEN
                                a.persentase_operator
                          ELSE
                                0
                          END)
            FROM use_type a WHERE a.utid = rs_temp.use_type;
        ELSIF mybphid = 11 THEN -- untuk anastesi
            SELECT INTO usetype_persentase 
                         (CASE WHEN a.use_anastesi IS TRUE THEN
                                a.persentase_anastesi 
                          ELSE
                                0
                          END)
            FROM use_type a WHERE a.utid = rs_temp.use_type;        
        ELSIF mybphid = 10 AND rs_temp.status_dokter >= 5 THEN -- dokter tambahan
            SELECT INTO usetype_persentase 
                         (CASE WHEN a.use_tambahan IS TRUE THEN
                                a.persentase_tambahan
                          ELSE
                                0
                          END)
            FROM use_type a WHERE a.utid = rs_temp.use_type;
        END IF;     
        
        usetype_tarif := (usetype_persentase/100) * myret;
        
        -- kelebihan jam
        /*SELECT INTO persentase_jam_lebih data FROM configs_rs WHERE confname = 'or_jam_lebih';
        tarif_jam_lebih := coalesce(rs_temp.jam_lebih,0) * (persentase_jam_lebih/100) * myret;*/
          
        myret := myret + usetype_tarif  + COALESCE(tarif_jam_lebih, 0);
        myret := myret * persentase_harga;
              
        IF NOT FOUND THEN
          RETURN 0;
        END IF;
    ELSIF mybphid = 2 THEN -- pemakaian alat
    
        SELECT INTO myret c.tarif_khusus
        FROM patient_alat a 
             JOIN equipment b ON b.eqid=a.eqid AND a.paid=mybill_id
             JOIN equipment_tarif c ON c.eqid=b.eqid AND c.hcid=myhcid AND c.fgid= myfgid
        WHERE periode_start <= myinput_date AND c.tarif_khusus > 0 AND c.is_active = 't'
        ORDER BY periode_start DESC 
        LIMIT 1;
        
        IF NOT FOUND THEN
          RETURN 0;
        END IF;

    ELSIF mybphid = 3 THEN -- biaya tindakan
        
        SELECT INTO myret tarif_tdk
        FROM patient_tindakan a 
             JOIN poly_tdk_list b ON b.ptiid=a.ptiid AND a.ptid=mybill_id
             JOIN poly_tdk_tarif c ON c.ptiid=b.ptiid AND c.hcid=myhcid AND c.ttid=myttid AND c.fgid=myfgid
        WHERE periode_start <= myinput_date AND c.tarif_tdk > 0 AND c.is_active = 't'
        ORDER BY periode_start DESC LIMIT 1;
        
        IF NOT FOUND THEN
          RETURN 0;
        END IF;

    ELSIF mybphid = 4 THEN -- biaya laboratorium
    
       	SELECT INTO mycito z.data::double precision FROM configs_rs z WHERE z.confname='is_cito_lab';
        
        IF mycito IS NULL THEN 
        	mycito := 1;
    	END IF;
        
        SELECT INTO myret
             (CASE WHEN a.is_cito THEN
                b.tarif + (mycito * b.tarif) 
             ELSE
                b.tarif
             END)
        FROM laboratory_order_chem_detail a
             JOIN laboratory_tarif b ON b.lpid=a.lpid AND a.lodid=mybill_id
                                   AND b.hcid=myhcid AND b.fgid=myfgid
        WHERE periode_start <= myinput_date AND b.tarif > 0 AND b.is_active = 't'
        ORDER BY periode_start DESC LIMIT 1;
        
        IF NOT FOUND THEN
          RETURN 0;
        END IF;

    ELSIF mybphid = 5 THEN -- biaya Radiologi
    
    	SELECT INTO mycito z.data::double precision FROM configs_rs z WHERE z.confname='is_cito_rad';
        
        IF mycito IS NULL THEN 
        	mycito := 1;
    	END IF;
        
        SELECT INTO myret 
              (CASE WHEN a.is_cito THEN
                c.tarif_khusus + (c.tarif_khusus * mycito)
              ELSE
                c.tarif_khusus
              END)
        FROM radiologi_order a 
             JOIN radiologi_setup b ON b.rsid=a.rsid AND a.roid=mybill_id
             JOIN radiologi_tarif c ON c.rsid=b.rsid AND c.hcid=myhcid AND c.fgid=myfgid
        WHERE periode_start <= myinput_date AND c.is_active = 't' AND c.tarif_khusus > 0
        ORDER BY periode_start DESC LIMIT 1;

        IF NOT FOUND THEN
          RETURN 0;
        END IF;

    ELSIF mybphid = 8 THEN -- jasa dokter visite
    
		SELECT INTO mycito z.data::double precision FROM configs_rs z WHERE z.confname='is_cito_visite';
    
        IF mycito IS NULL THEN 
        	mycito := 1;
    	END IF;
        
        --RAISE NOTICE 'mybill_id % # myhcid : % # myfgid % # myinput_date % # mycito % ',mybill_id,myhcid,myfgid,myinput_date,mycito;
        
        SELECT INTO myret 
        		(CASE WHEN b.is_cito THEN
                  		(a.tarif_khusus + a.tarif_khusus_p) + ((a.tarif_khusus + a.tarif_khusus_p) * mycito)
                   ELSE
                   		(a.tarif_khusus + a.tarif_khusus_p)
                   END)
        FROM doctor_tarif_visite a
			LEFT JOIN kunjungan_dokter b ON (a.pid=b.pid)
        WHERE  b.kdid=mybill_id
        	  AND a.hcid=myhcid AND a.fgid = myfgid
         	  AND a.periode_start <= myinput_date 
              AND a.tarif_khusus+a.tarif_khusus_p > 0
              AND a.is_active = 't'
        ORDER BY periode_start DESC 
        LIMIT 1;   
        
        IF NOT FOUND THEN
          RETURN 0;
        END IF;
        
    ELSIF mybphid = 16 OR mybphid = 40 THEN -- obat dan alkes

        SELECT INTO myret 
        	(CASE WHEN a.kode_brg = 'OBT00000' THEN  -- UNTUK yang RACIKAN
            	-- BG-248634-Ubah_Kelas_Perawatan_tidak_memperhitungkan_item_retur_dan_qty_racikan[AI] START
            	-- qty komponen mengikuti modul resep: dibagi dosis hanya jika diinput dengan satuan dosis (MG/ML),
            	-- selain itu (TABLET, dll) qty = banyak per racikan x jumlah racikan
            	((SELECT SUM(CEIL(CASE WHEN c.kode_satuan = cc.satuan_dosis
            	                       THEN c.banyak * ca.banyak / COALESCE(NULLIF(CASE WHEN replace(trim(cc.dosis), ',', '.') ~ '^[0-9]+(\.[0-9]+)?$'
            	                                                                        THEN replace(trim(cc.dosis), ',', '.')::NUMERIC
            	                                                                   END, 0), 1)
            	                       ELSE c.banyak * ca.banyak
            	                  END) * ((SELECT selling
            	-- BG-248634-Ubah_Kelas_Perawatan_tidak_memperhitungkan_item_retur_dan_qty_racikan[AI] END
                						  FROM mst_harga_perusahaan d
                                          WHERE c.kode_brg = d.kode_brg 
                                          		AND d.hcid=myhcid 
                                                AND d.fgid = myfgid
                                                AND periode_start <= myinput_date 
                                                AND d.is_active = 't'
                                                AND d.selling > 0
                                          ORDER BY periode_start DESC 
                                          LIMIT 1) * get_isikecil(c.kode_brg, c.kode_satuan)))
                 FROM transaksi_puyer_d c
				 INNER JOIN mst_barang cc ON c.kode_brg = cc.kode_brg
                 INNER JOIN transaksi_d ca ON c.kode_trans_d = ca.kode_trans_d
                 WHERE c.kode_trans_d = mybill_id) + a.embalase) / a.banyak
             ELSE
        		(b.selling * get_isikecil(a.kode_brg, a.kode_satuan)) + (a.embalase/ a.banyak)
             END)
        FROM transaksi_d a
        	 LEFT JOIN mst_harga_perusahaan b ON a.kode_brg = b.kode_brg  AND b.hcid=myhcid AND b.fgid = myfgid
        WHERE a.kode_trans_d = mybill_id
         	  AND periode_start <= myinput_date 
              AND b.is_active = 't' 
        ORDER BY periode_start DESC 
        LIMIT 1;
                
        IF NOT FOUND OR myret IS NULL THEN
          RETURN 0;
        END IF;

    ELSIF mybphid = 42 THEN -- biaya hemodialisa
    
        SELECT INTO myret tarif_tdk
        FROM hemodialisa_tindakan_list a 
            JOIN poly_tdk_list b ON b.ptiid=a.ptiid AND a.ptid=mybill_id
            JOIN poly_tdk_tarif c ON c.ptiid=b.ptiid AND c.hcid=myhcid AND c.ttid=myttid AND c.fgid=myfgid
        WHERE  periode_start <= myinput_date AND c.is_active = 't' AND c.tarif_tdk > 0
        ORDER BY periode_start DESC 
        LIMIT 1;
        
        IF NOT FOUND THEN
          RETURN 0;
        END IF;
    
    ELSIF mybphid = 48 THEN -- biaya fisioterapi --
       
        SELECT INTO myret tarif_tdk
        FROM rehab_medik_tindakan_list a 
        	 JOIN poly_tdk_list b ON b.ptiid=a.ptiid AND a.ptid=mybill_id
             JOIN poly_tdk_tarif c ON c.ptiid=b.ptiid AND c.hcid=myhcid AND c.ttid=myttid AND c.fgid=myfgid
        WHERE  periode_start <= myinput_date  AND c.is_active = 't' AND c.tarif_tdk > 0
        ORDER BY periode_start DESC LIMIT 1;
        
        IF NOT FOUND THEN
          RETURN 0;
        END IF;
        
    ELSIF mybphid = 24 THEN -- biaya administrasi jika administrasi statis (perkelas)
          SELECT INTO myadmtype data FROM configs_rs 
          WHERE confname ='perhitungan_biaya_adm';
          
          IF myadmtype = 'Perkelas' THEN
             SELECT INTO myret tarif_adm
             FROM adm_inap_tarif 
             WHERE hcid=myhcid AND
                   fgid=myfgid AND 
                   periode_start <= myinput_date  AND 
                   is_active = 't' AND 
                   tarif_adm > 0
             ORDER BY periode_start DESC 
             LIMIT 1;
             
            IF NOT FOUND THEN
              RETURN 0;
            END IF;
          ELSE
            myret = 0;
          END IF;
          
    ELSIF mybphid = 1 THEN -- biaya adm pas registrasi
    
          SELECT INTO myret b.tarif
          FROM tarif_statis a, tarif_statis_group b 
          WHERE a.tsid = mybill_id AND
          		a.tsid = b.tsid AND
                b.fgid = myfgid AND
             	periode_start <= myinput_date AND
                b.tarif > 0 AND
                b.is_active = 't'
          ORDER BY periode_start DESC 
          LIMIT 1;
          
          IF NOT FOUND THEN
            RETURN 0;
          END IF;
          
    END IF;
    
    RETURN myret;
    
END;
$function$;

END;
