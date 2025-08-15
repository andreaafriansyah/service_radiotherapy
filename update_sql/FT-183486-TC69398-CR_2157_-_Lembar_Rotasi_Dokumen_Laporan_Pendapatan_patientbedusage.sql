DECLARE
    hari FLOAT;
    cek_bill RECORD;

    harga_svc patient_bed_usage.price_per_day%TYPE := 0;
    harga_drjaga patient_bed_usage.price_per_day%TYPE := 0;
    txtkamar VARCHAR(64) := 'Room Charge';

    txtjasa VARCHAR(64) := 'Jasa Paramedis Kamar';
    is_use_jasa CHAR(1);
    coaid_jasa BIGINT;

    txtdrjaga VARCHAR(64) := 'Jasa Dokter Ruangan';
    is_use_drjaga CHAR(1);
    coaid_drjaga BIGINT;

    bphid_paramedis INT4 := 15;
    bphid_drjaga INT4 := 25;

    myifirm_id regpatient.ifirm_id%TYPE;
    myfgid firm_group.fgid%TYPE;

    urutan_didapat hotel_class.urutan%TYPE;
    urutan_diminta hotel_class.urutan%TYPE;
    kelas_didapat hotel_class.hcid%TYPE;
    kelas_diminta hotel_class.hcid%TYPE;
    kelas_dipakai hotel_class.hcid%TYPE;

    harga_skb hotel_class.stdprice_skb%TYPE;
    groupname VARCHAR(64);
    inpt_date TIMESTAMP;

    myinput_date TIMESTAMP;
    myrowa_periode RECORD;

    use_mom_class configs_rs.data%TYPE;
    use_room_price_mom_class configs_rs.data%TYPE;
    baby_price_type configs_rs.data%TYPE;
    special_class hotel_class.special_class%TYPE;
    mom_regpid mom_child.regpid%TYPE;
    mom_hcid hotel_class.hcid%TYPE;
    mom_req_hcid hotel_class.hcid%TYPE;
    is_tarif_bayi BOOLEAN := FALSE;
    persentase_tarif_ibu BOOLEAN := FALSE;
    bayiregpid regpatient.regpid%TYPE;

    nama_kelas hotel_class.class_name%TYPE;

    insert_bill BOOLEAN;
    delete_bill BOOLEAN;
    is_exit BOOLEAN;
    model VARCHAR;
    tole_jam_bebas_cas VARCHAR;
    tole_jam_masuk VARCHAR;
    persen_tole_bill VARCHAR;
    ri_jam_cas VARCHAR;
    charge_hour2 VARCHAR;
    tole_jam_masuk2 VARCHAR;
    tole_jam_bebas_cas2 VARCHAR;

    is_transfer BOOLEAN;
    pbuid_awal patient_bed_usage.pbuid%TYPE;
    pbuid_last patient_bed_usage.pbuid%TYPE;
    vhbid_to patient_bed_usage.hbid_to%TYPE := NULL;
    is_pbuid_awal BOOLEAN := FALSE;

    my_toleransi_tarif_bed_tambahan NUMERIC;
    my_bed_tambahan VARCHAR;

    patient_req_hcid patient_request_class.req_hcid%TYPE;
    bpr_regpid bill_patient_row.regpid%TYPE; -- handle merge bill
    amount_bill bill_patient_row.amount%TYPE;
    
    ifirm_cob INTEGER;
BEGIN

    IF TG_OP = 'DELETE' THEN
        -- DELETE FROM bill_patient_row WHERE bphid = 7 AND bill_id = OLD.pbuid;
        -- DELETE FROM bill_patient_row WHERE bphid = bphid_drjaga AND bill_id = OLD.pbuid;

        -- jgn di delete, update aja bill_id nya jadi -7
        UPDATE bill_patient_row SET bill_id = -7 WHERE bphid = 7 AND bill_id = OLD.pbuid;

        -- B : Dikomen Sementaun, Because OMNI Hospital Tidak Berlaku
        /*
        UPDATE bill_patient_row SET bill_id = -1 * bphid_drjaga WHERE bphid = bphid_drjaga AND bill_id = OLD.pbuid;
        UPDATE bill_patient_row SET bill_id = -1 * bphid_paramedis WHERE bphid = bphid_paramedis AND bill_id = OLD.pbuid;
        */
        -- E : Dikomen Sementaun, Because OMNI Hospital Tidak Berlaku

        RETURN NULL;
    END IF;

    IF TG_OP = 'UPDATE' THEN
        -- DELETE FROM bill_patient_row WHERE bphid IN (7, 25) AND bill_id = OLD.pbuid;

        -- hapus nya utk tgl input_date >= NEW.exit_date ketika update tgl di billing
        DELETE FROM bill_patient_row WHERE bphid IN (7, bphid_drjaga, bphid_paramedis) AND bill_id = OLD.pbuid AND DATE(input_date) > DATE(NEW.exit_date);

        -- jgn di delete, update aja bill_id nya jadi -7
        UPDATE bill_patient_row SET bill_id = -7 WHERE bphid = 7 AND bill_id = OLD.pbuid;

        -- B : Dikomen Sementaun, Because OMNI Hospital Tidak Berlaku
        /*
        UPDATE bill_patient_row SET bill_id = -1 * bphid_drjaga WHERE bphid = bphid_drjaga AND bill_id = OLD.pbuid;
        UPDATE bill_patient_row SET bill_id = -1 * bphid_paramedis WHERE bphid = bphid_paramedis AND bill_id = OLD.pbuid;
        */
        -- E : Dikomen Sementaun, Because OMNI Hospital Tidak Berlaku

        -- cek pbuid awalnya
        SELECT INTO pbuid_awal pbuid FROM patient_bed_usage WHERE regpid = OLD.regpid ORDER BY pbuid ASC LIMIT 1;
        IF pbuid_awal = OLD.pbuid THEN
            is_pbuid_awal := TRUE;
        END IF;

        vhbid_to := OLD.hbid_to;

       -- RAISE EXCEPTION 'pbuid_awal : %, pbuid_old : %, is_pbuid_awal : %' , pbuid_awal, OLD.pbuid, is_pbuid_awal;
    END IF;

    SELECT INTO myifirm_id, myfgid a.ifirm_id, b.fgid
    FROM regpatient a
    LEFT JOIN insurance_firm b ON a.ifirm_id = b.ifirm_id
    WHERE a.regpid = NEW.regpid;


    IF myfgid IS NULL THEN
        myfgid := 1;
    END IF;
    
    SELECT INTO ifirm_cob ifirm_id FROM regpatient_insurance WHERE regpid = NEW.regpid ORDER BY riid DESC LIMIT 1;
	IF ifirm_cob IS NOT NULL THEN
    	SELECT INTO myfgid fgid FROM insurance_firm WHERE ifirm_id = ifirm_cob;
    END IF;    
    

    -- query titipan
    SELECT INTO kelas_diminta, urutan_diminta a.req_hcid, b.urutan
    FROM regpatient a, hotel_class b
    WHERE b.hcid = a.req_hcid AND a.regpid = NEW.regpid;

    -- query current class
    SELECT INTO kelas_didapat, urutan_didapat, special_class, nama_kelas b.hcid, b.urutan, b.special_class, b.class_name
    FROM hotel_class b, hotel_room c, hotel_bed d
    WHERE b.hcid = c.hcid AND c.hrid = d.hrid AND d.hbid = NEW.hbid;

    IF NEW.hbid_to IS NOT NULL OR vhbid_to IS NOT NULL THEN
        is_transfer := TRUE;
    ELSE
        is_transfer := FALSE;
    END IF;

    -- RAISE EXCEPTION 'is_transfer : %', is_transfer;

    -- configs
    -- Model charge kamar 1 = cek in cek out, 2 = n - 1
    SELECT INTO model data FROM configs_rs WHERE confname = 'perhitungan_lama_rawat';
    IF model ='' THEN
        model := 1;
    END IF;

    -- Toleransi jam masuk tidak kena charge
    SELECT INTO tole_jam_bebas_cas data FROM configs_rs WHERE confname = 'toleransi_jam_bebas_cas';

    -- toleransi jam masuk kamar
    SELECT INTO tole_jam_masuk data FROM configs_rs WHERE confname = 'toleransi_jam_masuk';

    -- Persentase potongan biaya kamar dalam waktu toleransi
    SELECT INTO persen_tole_bill data FROM configs_rs WHERE confname = 'ri_tole_bill';

    -- Jam Charge kamar
    SELECT INTO ri_jam_cas data FROM configs_rs WHERE confname = 'ri_jam_cas';
    IF ri_jam_cas = '' OR ri_jam_cas = '-' THEN
        ri_jam_cas := '00:00:00';
    END IF;
    
    -- s: dipindahkan
    -- empty code because transferred inside looping day
    -- e: dipindahkan    

    hari := menghitung_hari(NEW.start_date, NEW.exit_date);
    IF hari <= 0 THEN
        hari := 1;
    END IF;
	--RAISE EXCEPTION 'hari:%',hari;

    inpt_date := NEW.start_date;
    FOR i IN 1..hari LOOP
        insert_bill := TRUE;
        delete_bill := TRUE;
        is_exit := FALSE;

        IF i = hari THEN
            /*IF NEW.exit_date IS NULL THEN
                inpt_date := NOW();
            ELSE
                inpt_date := NEW.exit_date;
            END IF;*/
            inpt_date := TO_CHAR(inpt_date, 'YYYY-MM-DD 00:00:00');
            is_exit := TRUE;
        ELSE
            inpt_date := TO_CHAR(inpt_date, 'YYYY-MM-DD 00:00:00');
            delete_bill := FALSE;
        END IF;

        IF is_exit = TRUE THEN
            -- untuk model cek in cek out
            IF model = '1' THEN
                -- B : Kebijakan Jam Keluar Ranap OMNI Hospital
                IF tole_jam_bebas_cas <> '' AND tole_jam_bebas_cas <> '-' THEN
                    charge_hour2 := TO_CHAR(inpt_date, 'HH24:MI');
                    tole_jam_bebas_cas2 := tole_jam_bebas_cas || ':00';

                    -- Jika Keluar Kurang Dari Jam 12, Maka Hari Tersebut Bebas Room Charge
                    IF charge_hour2::TIME < tole_jam_bebas_cas2::TIME THEN
                        insert_bill := FALSE;
                    END IF;
                END IF;
                -- E : Kebijakan Jam Keluar Ranap OMNI Hospital
            END IF;
            -- model cek in cek out
        END IF;
        
        -- RAISE EXCEPTION 'i : %, hari : %, is_exit : %, insert_bill : %, delete_bill : %', i, hari, is_exit, insert_bill, delete_bill;

        -- cek tarif sesuai tanggal (periode tarif)
        -- RAISE EXCEPTION 'NEW.regpid : %, inpt_date : %', NEW.regpid, inpt_date;
        SELECT INTO myinput_date get_tanggal_periode_tarif(NEW.regpid, inpt_date);
        
        RAISE NOTICE 'inpt_date : %', inpt_date;
        
        -- s: dipindahkan
        IF special_class = TRUE THEN -- kalau special class abaikan semuanya
            IF kelas_diminta ISNULL THEN
                kelas_dipakai := kelas_didapat;
            ELSE
                kelas_dipakai := kelas_diminta;
            END IF;
        ELSE -- selain special class
            -- cek ibu atau bayi
            SELECT INTO bayiregpid child_regpid FROM mom_child WHERE child_regpid = NEW.regpid;

            -- cek configs_rs apakah rumah sakit ini pakai bayi ikut kelas ibu ata tidak
            SELECT INTO use_mom_class data FROM configs_rs WHERE confname = 'baby_use_mom_class';

            -- cek tipe tarif kamar bayi
            SELECT INTO baby_price_type data FROM configs_rs WHERE confname = 'baby_room_price_type';

            IF bayiregpid = NEW.regpid AND use_mom_class = 't' THEN -- kalau pasiennya bayi, dan config bayi ikut ibu
                -- cek atuan bayi
                IF baby_price_type = '1' OR baby_price_type = '' THEN -- tetap tarif bayi
                    kelas_dipakai := kelas_didapat;
                ELSIF baby_price_type = '2' OR baby_price_type = '3' THEN
                    SELECT INTO mom_regpid, mom_hcid, mom_req_hcid a.regpid, c.hcid, COALESCE(b.req_hcid, 0) AS req_hcid
                    FROM mom_child a, regpatient b, vhotel_allbed c
                    WHERE b.regpid = a.regpid AND c.hbid = b.current_bed_nr AND a.child_regpid = NEW.regpid;

                    IF kelas_diminta IS NOT NULL THEN
                        kelas_dipakai := kelas_diminta;
                    ELSE
                        -- s: pasien titipan
                        --SELECT INTO patient_req_hcid req_hcid FROM patient_request_class WHERE regpid = mom_regpid ORDER BY prcid DESC LIMIT 1; --AND DATE(req_date) = DATE(myinput_date);
                        SELECT INTO patient_req_hcid req_hcid FROM regpatient WHERE regpid = mom_regpid;

                        IF patient_req_hcid > 0 THEN
                            kelas_dipakai := patient_req_hcid;
                        ELSE
                            kelas_dipakai := mom_hcid;
                        END IF;
                    END IF;

                    IF baby_price_type = '2' THEN -- mengunakan persentasi tarif kamar ibu, persentase ada di config
                        SELECT INTO use_room_price_mom_class data FROM configs_rs WHERE confname = 'baby_room_price_use_mom_class';

                        persentase_tarif_ibu := TRUE;
                    ELSIF baby_price_type = '3' THEN -- menggunakan tarif kelas bayi yang ada di mastering kelas ibu
                        use_room_price_mom_class := 0;
                        is_tarif_bayi := TRUE;
                    END IF;
                END IF;
            ELSE -- kalau pasiennya bukan bayi
                -- s: pasien titipan
                --SELECT INTO patient_req_hcid req_hcid FROM patient_request_class WHERE regpid = NEW.regpid ORDER BY prcid DESC LIMIT 1;-- AND DATE(req_date) = DATE(myinput_date);
                SELECT INTO patient_req_hcid req_hcid FROM regpatient WHERE regpid = NEW.regpid;

                IF patient_req_hcid > 0 THEN
                    kelas_dipakai := patient_req_hcid;
                ELSE
                    kelas_dipakai := kelas_didapat;
                END IF;
                -- e: pasien titipan

                -- RAISE NOTICE 'nama_kelas : %', nama_kelas;
            END IF;
        END IF;
        -- e: dipindahkan

        -- keterangan bill
        SELECT INTO nama_kelas class_name FROM hotel_class WHERE hcid = kelas_dipakai;

        SELECT INTO myrowa_periode
            a.tarif AS price_per_day,
            a.tarif, a.cost_jp, a.sales_bahp, a.cost_other, a.sales_rs, a.kso, a.unit_cost, a.unit_cost_bayi,
            a.tarif_bayi, a.cost_jp_bayi, a.sales_bahp_bayi, a.cost_other_bayi, a.sales_rs_bayi, a.kso_bayi,
            a.tarif_service, a.tarif_drjaga, a.fgid, a.hcid, a.periode_id,
            b.coaid, b.coaid_cost_jp, b.coaid_sales_bahp, b.coaid_cost_other,
            b.class_name
        FROM hotel_tarif a
        JOIN hotel_class b ON b.hcid = a.hcid
        WHERE a.hcid = kelas_dipakai
            AND a.fgid = myfgid
            AND DATE(a.periode_start) <= myinput_date
            AND (CASE WHEN is_tarif_bayi = FALSE THEN a.tarif > 0 ELSE a.tarif_bayi > 0 END)
            AND a.is_active = TRUE
        ORDER BY a.periode_start DESC
        LIMIT 1;

        -- RAISE EXCEPTION 'kelas_dipakai : %, myfgid : %, myinput_date : %, is_tarif_bayi : %', kelas_dipakai, myfgid, myinput_date, is_tarif_bayi;
        -- RAISE EXCEPTION 'Tarif price_per_day : %', myrowa_periode.price_per_day;


        -- kalau ngga ada coba cek tarif standard
        IF (is_tarif_bayi = FALSE AND myrowa_periode.tarif = 0) OR (is_tarif_bayi = TRUE AND myrowa_periode.tarif_bayi = 0) THEN
            myfgid = 1;

            SELECT INTO myrowa_periode
                a.tarif AS price_per_day,
                a.tarif, a.cost_jp, a.sales_bahp, a.cost_other, a.sales_rs, a.kso, a.unit_cost, a.unit_cost_bayi,
                a.tarif_bayi, a.cost_jp_bayi, a.sales_bahp_bayi, a.cost_other_bayi, a.sales_rs_bayi, a.kso_bayi,
                a.tarif_service, a.tarif_drjaga, a.fgid, a.hcid, a.periode_id,
                b.coaid, b.coaid_cost_jp, b.coaid_sales_bahp, b.coaid_cost_other,
                b.class_name
            FROM hotel_tarif a
            JOIN hotel_class b ON b.hcid = a.hcid
            WHERE a.hcid = kelas_dipakai
                AND a.fgid = myfgid
                AND DATE(a.periode_start) <= myinput_date
                AND (CASE WHEN is_tarif_bayi = FALSE THEN a.tarif > 0 ELSE a.tarif_bayi > 0 END)
                AND a.is_active = TRUE
            ORDER BY a.periode_start DESC
            LIMIT 1;
        END IF;

        -- RAISE EXCEPTION 'Tarif : %, %, %', myrowa_periode.tarif_bayi, myinput_date , kelas_dipakai;
        -- RAISE EXCEPTION 'is_tarif_bayi : % ', is_tarif_bayi;

        IF is_tarif_bayi = TRUE THEN -- menggunakan tarif kamar bayi
            myrowa_periode.price_per_day    := myrowa_periode.tarif_bayi;
            myrowa_periode.sales_rs         := myrowa_periode.sales_rs_bayi;
            myrowa_periode.cost_jp          := myrowa_periode.cost_jp_bayi;
            myrowa_periode.sales_bahp       := myrowa_periode.sales_bahp_bayi;
            myrowa_periode.cost_other       := myrowa_periode.cost_other_bayi;
            myrowa_periode.kso              := myrowa_periode.kso_bayi;
            myrowa_periode.unit_cost        := myrowa_periode.unit_cost_bayi;
        ELSIF persentase_tarif_ibu = TRUE THEN -- menggunakan persentase dari tarif kamar ibu (untuk bayi)
            myrowa_periode.price_per_day    := (use_room_price_mom_class::NUMERIC / 100) * myrowa_periode.tarif;
            myrowa_periode.sales_rs         := (use_room_price_mom_class::NUMERIC / 100) * myrowa_periode.sales_rs;
            myrowa_periode.cost_jp          := (use_room_price_mom_class::NUMERIC / 100) * myrowa_periode.cost_jp;
            myrowa_periode.sales_bahp       := (use_room_price_mom_class::NUMERIC / 100) * myrowa_periode.sales_bahp;
            myrowa_periode.cost_other       := (use_room_price_mom_class::NUMERIC / 100) * myrowa_periode.cost_other;
            myrowa_periode.kso              := (use_room_price_mom_class::NUMERIC / 100) * myrowa_periode.kso;
            myrowa_periode.unit_cost        := myrowa_periode.unit_cost;
        ELSE -- untuk pasien normal dan bukan bayi
            myrowa_periode.price_per_day    := myrowa_periode.tarif;
            myrowa_periode.sales_rs         := myrowa_periode.sales_rs;
            myrowa_periode.cost_jp          := myrowa_periode.cost_jp;
            myrowa_periode.sales_bahp       := myrowa_periode.sales_bahp;
            myrowa_periode.cost_other       := myrowa_periode.cost_other;
            myrowa_periode.kso              := myrowa_periode.kso;
            myrowa_periode.unit_cost        := myrowa_periode.unit_cost;
        END IF;

        -- RAISE EXCEPTION 'TARIF : %', myrowa_periode.price_per_day;

        -- B : Kebijakan OMNI
        -- untuk bed tambahan tarifnya 50 % dari tarif kelas nya
        /*SELECT INTO my_toleransi_tarif_bed_tambahan data FROM configs_rs WHERE confname = 'toleransi_tarif_bed_tambahan';
        SELECT INTO my_bed_tambahan status FROM hotel_bed WHERE hbid = NEW.hbid;
        IF my_bed_tambahan = '2' THEN
            myrowa_periode.price_per_day    := my_toleransi_tarif_bed_tambahan::NUMERIC * myrowa_periode.price_per_day;
            myrowa_periode.sales_rs         := my_toleransi_tarif_bed_tambahan::NUMERIC * myrowa_periode.sales_rs;
            myrowa_periode.cost_jp          := my_toleransi_tarif_bed_tambahan::NUMERIC * myrowa_periode.cost_jp;
            myrowa_periode.sales_bahp       := my_toleransi_tarif_bed_tambahan::NUMERIC * myrowa_periode.sales_bahp;
            myrowa_periode.cost_other       := my_toleransi_tarif_bed_tambahan::NUMERIC * myrowa_periode.cost_other;
            myrowa_periode.kso              := my_toleransi_tarif_bed_tambahan::NUMERIC * myrowa_periode.kso;
        END IF;*/
        -- E : Kebijakan OMNI

        harga_svc := harga_svc + myrowa_periode.tarif_service;
        harga_drjaga := harga_drjaga + myrowa_periode.tarif_drjaga;

        -- RAISE EXCEPTION 'Tarif : %', myrowa_periode.price_per_day;
        -- RAISE EXCEPTION 'myrowa_periode.price_per_day : %', myrowa_periode.price_per_day;

        IF myrowa_periode.price_per_day = 0 OR myrowa_periode.price_per_day IS NULL THEN
            SELECT INTO groupname fgname FROM firm_group WHERE fgid = myfgid;
            SELECT INTO myrowa_periode.class_name class_name FROM hotel_class WHERE hcid = kelas_dipakai;
 
            RAISE EXCEPTION '<script type="text/javascript">alert("TIDAK DAPAT DIPULANGKAN / DITRASNFERS, tarif % untuk kamar % masih 0 %");window.close();</script>', groupname, myrowa_periode.class_name, i;
        END IF;

        -- RAISE EXCEPTION 'i : %, hari : %, is_exit : %, insert_bill : %, delete_bill : %', i, hari, is_exit, insert_bill, delete_bill;

        -- kebutuhan di OMNI Hospital, utk bilingan di hari terakhir perlu ada hapus bill dulu. 
        -- terkait hitungan charge / tidaknya jika keluar kurang daru jam 12 siang
        IF delete_bill = TRUE THEN
            DELETE FROM bill_patient_row WHERE bphid = 7 AND DATE(input_date) = DATE(inpt_date) AND regpid = NEW.regpid AND old_regpid IS NULL AND base_id = kelas_dipakai;
        END IF;

        IF insert_bill = TRUE AND myrowa_periode.price_per_day <> 0 THEN
            -- cek apakah sudah ada tagihan kamar pada tanggal yg sama
            -- handle merge bill
            SELECT INTO cek_bill * FROM bill_patient_row WHERE bphid = 7 AND DATE(input_date) = DATE(inpt_date) AND (regpid = NEW.regpid OR old_regpid = NEW.regpid OR from_regpid = NEW.regpid);
            IF cek_bill.old_regpid IS NOT NULL OR cek_bill.from_regpid IS NOT NULL THEN
                bpr_regpid := cek_bill.regpid;
            ELSE
                bpr_regpid := NEW.regpid;
            END IF;

            amount_bill := COALESCE((cek_bill.amount + cek_bill.potongan + cek_bill.discount), 0);

            -- RAISE EXCEPTION 'bprid : %, amount : %, price_per_day : %, is_paket : %', cek_bill.bprid, amount_bill, myrowa_periode.price_per_day, COALESCE(cek_bill.is_paket, FALSE);

            IF (cek_bill.bprid ISNULL OR amount_bill < myrowa_periode.price_per_day) AND COALESCE(cek_bill.is_paket, FALSE) = FALSE THEN -- kalau masih belum ada atau harga lebih kecil insert baru
                IF amount_bill < myrowa_periode.price_per_day THEN -- kalau harga lama lebih kecil hapus aja
                    -- RAISE EXCEPTION 'bpr_regpid : %', bpr_regpid;
                    -- handle merge bill
                    DELETE FROM bill_patient_row WHERE bphid = 7 AND DATE(input_date) = DATE(inpt_date) AND regpid = bpr_regpid AND old_regpid IS NULL;
                END IF;

                INSERT INTO bill_patient_row (regpid, bphid, bill_id, amount, real_amount, numcount, gmtid,
                    description, bphid_type, coaid, create_id, modify_id, input_date, base_id, skb_amount,
                    sales_rs, cost_jp, sales_bahp, cost_other, kso,
                    sales_rs_orig, cost_jp_orig, sales_bahp_orig, cost_other_orig, kso_orig,
                    coaid_cost_jp, coaid_sales_bahp, coaid_cost_other,
                    periode_id, fgid, hcid, unit_cost)
                VALUES (bpr_regpid, 7, NEW.pbuid, myrowa_periode.price_per_day, myrowa_periode.price_per_day, 1, 0,
                    COALESCE(txtkamar, '') || ' ' || COALESCE(nama_kelas, ''), 0, myrowa_periode.coaid, NEW.create_id, NEW.modify_id, inpt_date, kelas_dipakai, harga_skb,
                    myrowa_periode.sales_rs, myrowa_periode.cost_jp, myrowa_periode.sales_bahp, myrowa_periode.cost_other, myrowa_periode.kso,
                    myrowa_periode.sales_rs, myrowa_periode.cost_jp, myrowa_periode.sales_bahp, myrowa_periode.cost_other, myrowa_periode.kso,
                    myrowa_periode.coaid_cost_jp, myrowa_periode.coaid_sales_bahp, myrowa_periode.coaid_cost_other,
                    myrowa_periode.periode_id, myrowa_periode.fgid, myrowa_periode.hcid, myrowa_periode.unit_cost);
            ELSE
                -- kalau sudah ada, cek bill_id kalau -7 itu artinya autocharge atau add componen, update aja bill_id nya
                IF cek_bill.bill_id = -7 THEN
                    UPDATE bill_patient_row SET title = NULL, bill_id = NEW.pbuid WHERE bphid = 7 AND bprid = cek_bill.bprid;
                END IF;
            END IF;
        END IF;

        inpt_date := inpt_date + INTERVAL '1 day';
    END LOOP;

    -- B : Dikomen Sementaun, Because OMNI Hospital Tidak Berlaku
    /*
    -- SERVICE
    SELECT INTO is_use_jasa data FROM configs_rs WHERE confname = 'hotel_use_service_cost';
    IF is_use_jasa = 't' THEN
        SELECT INTO coaid_jasa b.coaid FROM configs_rs a, gl_coa b WHERE a.confname = 'hotel_use_service_cost_coaid' AND a.data = b.coacode;

        INSERT INTO bill_patient_row (regpid, bphid, bill_id, amount, numcount, coaid,
            gmtid, description, bphid_type, base_id,
            periode_id, fgid, hcid)
        VALUES (NEW.regpid, bphid_paramedis, NEW.pbuid, harga_svc, hari, coaid_jasa,
            0, txtjasa || ' ' || nama_kelas, 1, kelas_dipakai,
            myrowa_periode.pxeriode_id, myrowa_periode.fgid, myrowa_periode.hcid);
    END IF;

    -- DOKTER JAGA
    SELECT INTO is_use_drjaga data FROM configs_rs WHERE confname = 'hotel_use_doctor_cost';

    IF is_use_drjaga = 't' THEN
        SELECT INTO coaid_drjaga b.coaid FROM configs_rs a, gl_coa b WHERE a.confname = 'hotel_use_doctor_cost_coaid' AND a.data = b.coacode;

        INSERT INTO bill_patient_row (regpid, bphid, bill_id, amount, numcount, coaid,
            gmtid, description, base_id,
            periode_id, fgid, hcid)
        VALUES (NEW.regpid, bphid_drjaga, NEW.pbuid, harga_drjaga, hari, coaid_drjaga,
            0, txtdrjaga || ' ' || nama_kelas, kelas_dipakai,
            myrowa_periode.periode_id, myrowa_periode.fgid, myrowa_periode.hcid);
    END IF;
    */
    -- E : Dikomen Sementaun, Because OMNI Hospital Tidak Berlaku

    RETURN NEW;
END;