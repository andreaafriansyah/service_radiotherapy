-- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK
-- Penyesuaian trigger faiud_or_order (or_order_tr): persentase tarif operasi diambil dari
-- master mst_persentase_tarif_operasi / mst_persentase_tarif_operasi_d.
-- Dasar: or_order_tr.sql (versi production). Perubahan ditandai [AI] START / [AI] END,
-- kode lama di-comment (tidak dihapus).

CREATE OR REPLACE FUNCTION public.faiud_or_order()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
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
    usetype_persentase NUMERIC(14, 4);

    usetype_persentase_operator NUMERIC(14, 4);
    usetype_persentase_anastesi NUMERIC(14, 4);
    usetype_persentase_resusitator NUMERIC(14, 4);
    usetype_persentase_tambahan NUMERIC(14, 4);
    usetype_persentase_alat NUMERIC(14, 4);
    usetype_persentase_ruangan NUMERIC(14, 4);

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
    rs_del RECORD;

    isvalid VARCHAR;
    jml INTEGER;
    nomor INTEGER := 0;

    myrow RECORD;
    myrow_ans RECORD;
    myrow2 RECORD;
    myrow3 RECORD;
    myrow_tdk RECORD;
    myrow_ref RECORD;

    -- ket text := 'ROOM OT ';
    ket TEXT := 'Kamar Operasi ';

    myhcid hotel_class.hcid%TYPE;
    default_odc_class int4 := 10;
    myifirm_id regpatient.ifirm_id%TYPE;
    myfgid regpatient.fgid%TYPE;
    txt_jamlebih TEXT := 'Biaya penambahan kamar operasi';
    key_title TEXT := 'jamlebih'; -- do not change
    mytarif_kamar NUMERIC := 0;
    mytarif_kamar_orig NUMERIC := 0;
    tarif_alat NUMERIC := 0;
    idbprid bill_patient_row.bprid%TYPE;
    persen_jamlebih NUMERIC;

    -- or_order_tdk
    myregpid regpatient.regpid%TYPE;
    myorrid or_order.orrid%TYPE;
    persen_cito NUMERIC(14, 4) := 0;
    rs RECORD;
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
    persen_penyulit NUMERIC(14, 4) := 0.25;
    persen_penyulit_op NUMERIC(14, 4) := 0.25;
    persen_anastesi NUMERIC(14, 4) := 0.33;
    persen_paramedis NUMERIC(14, 4) := 0.33;
    myifirm_id2 regpatient.ifirm_id%TYPE;
    deskripsi_bill TEXT := '';
    deskripsi_bill_ref TEXT := '';
    text_cito TEXT := '';
    -- B: FT-173503-TC63284-CR_2156_-_Lembar_Rotasi_Dokumen_Tarif_Tindakan_Operasi
    -- txt_resusitasi TEXT := 'Jasa Resusitasi, ';
        txt_resusitasi TEXT := ', resusitator, ';
		did_kic INT4 := 0;
    -- E: FT-173503-TC63284-CR_2156_-_Lembar_Rotasi_Dokumen_Tarif_Tindakan_Operasi
    -- mode = array(0 => "normal", 1 => "timsama", 2 => "timbeda", 3 => "konsul",  4 => "konsultdk", 5 => "nontim");
    persen_resusitasi NUMERIC(14, 4) := 0.2;
    tarif_dr or_tarif_standard.tarif_dokter%TYPE;
    tarif_dr2 or_tarif_standard.tarif_dokter%TYPE;

    -- ASKES
    kesepakatan NUMERIC := 0;
    vskb NUMERIC := 0;
    iur_bayar NUMERIC := 0;
    diskon NUMERIC := 0;
    is_askes BOOL;

    -- pau:coaids
    coaid_kamar INTEGER;
    mycoaid INTEGER;
    mycoaid_cost INTEGER;
    mycoaid_charges INTEGER;
    mycoaid_anasthesi INTEGER;
    mycoaid_anasthesi_cost INTEGER;
    mycoaid_anasthesi_charges INTEGER;
    mycoaid_anasthesi_doctor INTEGER;
    mycoaid_jp INTEGER;
    mycoaid_bahp INTEGER;
    mycoaid_other INTEGER;
    mycoaid_doctor INTEGER;

    -- dokter assisten. (dadan)
    myrowa RECORD;
    a_desc bill_patient_row.description%TYPE := 'PRO CHARGE DOCTOR ASSISTANT';
--    a_title bill_patient_row.title%TYPE := 'Dokter Asisten';
    a_title bill_patient_row.title%TYPE := 'Asisten Dokter Operator';

    mybphid bill_patient_row.bphid%TYPE := 10;
    namaDokterConfigs or_dokter_configs.description%TYPE;
    udahadaorder BOOL := 'f';
    persentase_harga NUMERIC(14, 4) := 1;
    no_urut INTEGER := 1;
    persentase_jam_lebih NUMERIC(14, 4) := 0;
    tarif_jam_lebih bill_patient_row.amount%TYPE;
    max_tarif_or bill_patient_row.amount%TYPE;

    -- erik standarisasi
    confignya configs_rs.data%TYPE;
    tarifnya or_tarif_standard.cost_dr%TYPE;
    is_dijaminnya BOOLEAN;
    rs_standar RECORD;

    mycoaid_alat INTEGER;
    mycoaid_cost_alat INTEGER;
    mycoaid_charges_alat INTEGER;
    desc_alat VARCHAR(64) := 'Biaya Alat';

    type_room_charge INTEGER;
    room_ditagih BOOLEAN;
    amount_room_bill NUMERIC := 0;
    jml_room_bill INTEGER := 0;

    myinput_date TIMESTAMP;
    my_or_detail VARCHAR;

    is_ok_mata BOOLEAN;
    is_gross_net BOOLEAN;

    model_tarif_tindakan_ok VARCHAR;

    -- paket 
    myppid INTEGER;
    myprid INTEGER;
    myrow_paket RECORD;
    mysales_paket NUMERIC := 0;
    mycoaid_paket_sales INTEGER;
    mycoaid_paket_cost INTEGER;
    my_is_paket BOOLEAN;
    mybphid_paket NUMERIC(5,1);
    mycoaid_doctor_paket INTEGER;

    mycoaid_doctor_in INTEGER;
    mycoaid_doctor_out INTEGER;
    
    curr_tindakan INTEGER;
    jml_tindakan INTEGER;
    jml_dokter INTEGER;

    tindakannya VARCHAR;

    -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] START
    -- penjamin acuan ketentuan: penjamin kedua (regpatient_insurance) jika ada, selain itu regpatient
    ifirm_id_ketentuan regpatient.ifirm_id%TYPE;
    fgid_ketentuan regpatient.fgid%TYPE;
    -- penjamin asli yang dititipkan PHP setting tarif kasir (set_config lokal transaksi), NULL di luar setting tarif
    ifirm_id_asli_setting_tarif INTEGER;
    fgid_asli_setting_tarif INTEGER;
    -- master mst_persentase_tarif_operasi yang terpilih
    mptoid_ketentuan mst_persentase_tarif_operasi.mptoid%TYPE;
    tipe_tarif_kamar_ketentuan mst_persentase_tarif_operasi.tipe_tarif_kamar%TYPE;
    persentase_kamar_ketentuan mst_persentase_tarif_operasi.persentase_kamar%TYPE;
    -- key: 'is_sayatan|tindakan_ke|odcid' => persentase (100% = 1)
    map_persentase_ketentuan JSONB;
    -- key: ootid => tindakan ke berapa untuk dokter operator utama di tindakan tsb (per order + dokter operator)
    -- acuan "tindakan ke" seluruh tim operasi (operator, asisten, anestesi, resusitator, dll) pada tindakan tsb
    map_tindakan_ke_operator JSONB;
    tindakan_ke_operator INTEGER;
    persentase_tim NUMERIC(14, 4) := 1;
    -- tipe_tarif_kamar 2 (SUM kamar x 85%): kamar semua tindakan digabung jadi 1 baris bill,
    -- diakumulasi di loop lalu di-INSERT sekali setelah loop (hindari UPDATE berulang => jurnal dibalik berulang)
    is_kamar_digabung BOOLEAN := FALSE;
    kamar_gabung_jml INTEGER := 0;
    kamar_gabung_amount NUMERIC := 0;
    kamar_gabung_amount_orig NUMERIC := 0;
    kamar_gabung_kso NUMERIC := 0;
    kamar_gabung_sales_paket NUMERIC := 0;
    kamar_gabung_coaid INTEGER;
    kamar_gabung_regpid INTEGER;
    kamar_gabung_tgl_operasi TIMESTAMP;
    kamar_gabung_periode_id BIGINT;
    kamar_gabung_hcid INTEGER;
    kamar_gabung_unit_cost NUMERIC;
    kamar_gabung_ppid BIGINT;
    kamar_gabung_is_paket BOOLEAN;
    kamar_gabung_coaid_paket_sales INTEGER;
    kamar_gabung_coaid_paket_cost INTEGER;
    -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] END
BEGIN
    -- SEBELUM INSERT DI DELETE DULU SEMUA yang ada di bill_patient_row jika belum mengandung bpid
    -- karena perhitungan tarif jasa operasi dokter melibatkan semua dokter dan ada aturan tersendiri
    
    --RAISE EXCEPTION 'tes ';

    IF TG_OP = 'DELETE' THEN
        set_ooid := OLD.ooid;
        isvalid := 't';
    ELSE
        IF NEW.is_valid = 't' THEN
            isvalid := 't';
        ELSE
            SELECT INTO isvalid is_valid FROM or_order WHERE ooid = set_ooid;
        END IF;

        set_ooid := NEW.ooid;
    END IF;

   --RAISE EXCEPTION 'OOID = %', set_ooid;

    SELECT INTO bpid_room bpid FROM bill_patient_row WHERE bill_id = set_ooid AND bphid = 9;
    IF bpid_room IS NULL THEN
        DELETE FROM bill_patient_row WHERE bill_id = set_ooid AND bphid IN (9, 12);
    ELSE
        -- IF OLD.tgl_selesai IS NULL AND NEW.tgl_selesai IS NOT NULL THEN
        IF (OLD.tgl_selesai IS NULL AND NEW.tgl_selesai IS NOT NULL) OR (COALESCE(OLD.is_known, FALSE) <> COALESCE(NEW.is_known, FALSE)) THEN
            RETURN NEW;
        ELSE
            RAISE EXCEPTION 'Data tidak bisa dirubah lagi, karena sudah dibuat bill.';
            RETURN NEW;
        END IF;
    END IF;

    FOR rs_del IN SELECT oodid FROM or_order_dokter WHERE ooid = set_ooid LOOP
        -- HARUS DIPERIKSA LAGI UDAH DIBUAT BILL ATAU BELUM
        SELECT INTO bpid_dr bpid FROM bill_patient_row WHERE bphid IN (10, 11) AND bill_id = set_ooid AND bill_id = rs_del.oodid;
        IF NOT FOUND OR bpid_dr IS NULL THEN
            DELETE FROM bill_patient_row WHERE bill_id = rs_del.oodid AND bphid IN (10, 11);
        ELSE
            IF bpid_dr IS NOT NULL THEN
                RAISE EXCEPTION 'Data tidak bisa dirubah lagi, karena sudah mengandung bpid';
                RETURN NEW;
            END IF;
        END IF;
    END LOOP;

    -- cek apakah masih ada order setelah proses delete
    SELECT INTO get_ooid ooid FROM or_order WHERE ooid = set_ooid;
    IF get_ooid IS NULL THEN
        -- RAISE EXCEPTION 'tidak ada ooid di or_order';
        RETURN NEW;
    END IF;

    -- cek apakah masih ada tindakan untuk ooid=set_ooid setelah didelete
    SELECT INTO get_ooid ooid FROM or_order_tdk WHERE ooid = set_ooid;
    IF get_ooid IS NULL THEN
        -- RAISE EXCEPTION 'tidak ada ooid di or_order_tdk';
        RETURN NEW;
    END IF;

    SELECT INTO model_tarif_tindakan_ok data FROM configs_rs WHERE confname = 'tarif_tindakan_ok';
    IF model_tarif_tindakan_ok = '' THEN
        model_tarif_tindakan_ok := 1;
    END IF;

    IF TG_OP = 'UPDATE' OR  TG_OP = 'DELETE' THEN
        IF isvalid = 't' THEN
            -- Cek pasien perusahaan
            SELECT INTO myifirm_id a.ifirm_id
            FROM regpatient a
            WHERE a.regpid = (SELECT c.regpid FROM or_order c WHERE c.ooid = set_ooid);

            IF myifirm_id IS NULL THEN
                is_dijaminnya := FALSE;
                myfgid := 1;
            ELSE
                is_dijaminnya := TRUE;
                SELECT INTO myfgid b.fgid FROM insurance_firm b WHERE b.ifirm_id = myifirm_id;
            END IF;

            SELECT INTO myinput_date get_tanggal_periode_tarif(NEW.regpid, NEW.tgl_operasi);

          --cek tarif kepala dari ooid,
          SELECT INTO tarifnya,tindakannya COALESCE(d.cost_dr,0)+COALESCE(d.sales_rs,0),c.tdkname
          FROM or_order a, or_order_tdk b, or_tindakan c, or_tarif_standard d
          WHERE a.ooid = b.ooid AND a.ooid=set_ooid --AND a.hcid = b.hcid 
          AND b.otdkid = c.otdkid AND c.otdkid = d.otdkid AND 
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
                                 
          --RAISE EXCEPTION 'fgid = %, myinput_date = %, set_ooid = %',myfgid,myinput_date,set_ooid;
     --     RAISE EXCEPTION 'tarif = %',tarifnya;
          --jika ga ada tarif standarkeun
          IF NOT FOUND THEN
              --kalau fgidnya 1 ga bs insert
              IF myfgid = 1 THEN
              	SELECT INTO tindakannya c.tdkname
                  FROM or_order a, or_order_tdk b, or_tindakan c
                  WHERE a.ooid = b.ooid 
                  AND a.ooid=set_ooid 
                  AND b.otdkid = c.otdkid 
                  ORDER BY c.tdkname DESC;
                RAISE EXCEPTION '<script language="javascript">alert("Tindakan % belum memiliki harga standar sesuai kelasnya. Cek Master Data.");history.go(-1);</script>',tindakannya;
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
          curr_tindakan := 1;  
          
          SELECT INTO jml_tindakan COUNT(ootid) FROM or_order_tdk WHERE ooid = set_ooid;

          -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] START
          -- jml_dokter hanya dipakai di blok "persentase sentra" (lama), diganti hitungan tindakan per order + dokter
          /*
          SELECT INTO jml_dokter count(x.doctor_id) FROM
          (
            select a.doctor_id
              from or_order_dokter a
              where a.ooid = set_ooid
               and a.status_dokter = 1
              group by a.doctor_id
          ) x;
          */

          -- ketentuan biaya operasi HANYA untuk order OT/IBS/Kamar Bedah (or_order.osjid NULL).
          -- Order penunjang lain (ESWL, ENDOSCOPY, CATHLAB, ED; lihat or_sub_jenis) tidak mencari ketentuan:
          -- seluruh variabel ketentuan tetap NULL => kamar, tim operasi & alat dihitung 100%, cara tagih kamar ikut config.
          IF COALESCE(NEW.osjid, 0) = 0 THEN

          -- 1. penjamin acuan: penjamin kedua (regpatient_insurance baris pertama) jika ada, selain itu regpatient.
          --    Saat setting tarif kasir, regpatient.ifirm_id diganti sementara ke "tarif acuan", sehingga penjamin
          --    utama diambil dari titipan PHP (penjamin asli). 0 = UMUM. Di luar setting tarif titipan kosong.
          ifirm_id_asli_setting_tarif := NULLIF(current_setting('teramedik.ketentuan_ifirm_id', true), '')::int;
          fgid_asli_setting_tarif     := NULLIF(current_setting('teramedik.ketentuan_fgid', true), '')::int;

          SELECT INTO ifirm_id_ketentuan, fgid_ketentuan
                 COALESCE(ri.ifirm_id,
                          CASE WHEN ifirm_id_asli_setting_tarif IS NOT NULL THEN NULLIF(ifirm_id_asli_setting_tarif, 0)
                               ELSE rp.ifirm_id END),
                 CASE WHEN ri.ifirm_id IS NOT NULL THEN fi.fgid
                      WHEN ifirm_id_asli_setting_tarif IS NOT NULL THEN COALESCE(NULLIF(fgid_asli_setting_tarif, 0), 1)
                      ELSE rp.fgid END
          FROM or_order oo
          JOIN regpatient rp ON rp.regpid = oo.regpid
          LEFT JOIN regpatient_insurance ri ON ri.riid = (SELECT MIN(x.riid) FROM regpatient_insurance x
                                                          WHERE x.regpid = rp.regpid AND x.ifirm_id IS NOT NULL)
          LEFT JOIN insurance_firm fi ON fi.ifirm_id = ri.ifirm_id
          WHERE oo.ooid = set_ooid;

          -- 2. master ketentuan: (group, penjamin) > (ALL, penjamin) > (group, ALL) > (ALL, ALL)
          --    multi penjamin: penjamin terdaftar di mst_persentase_tarif_operasi_penjamin (1 penjamin = 1 setting),
          --    setting tanpa daftar penjamin ditandai is_semua_penjamin = TRUE (ALL)
          SELECT INTO mptoid_ketentuan, tipe_tarif_kamar_ketentuan, persentase_kamar_ketentuan, map_persentase_ketentuan
                 a.mptoid, a.tipe_tarif_kamar, a.persentase_kamar,
                 jsonb_object_agg(b.is_sayatan::text || '|' || b.tindakan_ke || '|' || b.odcid, b.persentase)
          FROM mst_persentase_tarif_operasi a
          LEFT JOIN mst_persentase_tarif_operasi_penjamin p ON p.mptoid = a.mptoid AND p.ifirm_id = ifirm_id_ketentuan
          JOIN mst_persentase_tarif_operasi_d b ON b.mptoid = a.mptoid
          WHERE (a.fgid = fgid_ketentuan OR a.fgid IS NULL)
            AND (a.is_semua_penjamin OR p.ifirm_id IS NOT NULL)
          GROUP BY a.mptoid, p.ifirm_id
          ORDER BY (p.ifirm_id IS NOT NULL) DESC, (a.fgid IS NOT NULL) DESC
          LIMIT 1;

          -- tipe 2 (SUM kamar x 85%) & tindakan > 1 => tagihan kamar digabung 1 baris
          -- (tipe_tarif_kamar NULL = ketentuan kamar tidak di-setting => tidak digabung, kamar 100%)
          is_kamar_digabung := (jml_tindakan > 1 AND mptoid_ketentuan IS NOT NULL AND tipe_tarif_kamar_ketentuan = 2);

          -- 3. tindakan ke berapa dihitung per order + dokter OPERATOR (urut ootid, sama dengan urutan loop tindakan)
          --    operator utama per tindakan = status_dokter 1 dengan oodid terkecil
          SELECT INTO map_tindakan_ke_operator
                 jsonb_object_agg(x.ootid::text, x.urutan)
          FROM (
              SELECT a.oodid, a.ootid,
                     DENSE_RANK() OVER (PARTITION BY a.doctor_id ORDER BY a.ootid) AS urutan,
                     MIN(a.oodid) OVER (PARTITION BY a.ootid) AS oodid_operator_utama
              FROM or_order_dokter a
              WHERE a.ooid = set_ooid
                AND a.status_dokter = 1
          ) x
          WHERE x.oodid = x.oodid_operator_utama;

          END IF; -- end: ketentuan hanya untuk OT/IBS
          -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] END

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
                           (SELECT dd.coaid_doctor FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'ot_in'::text)) AS coaid_doctor,
                           
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'ot_out'::text)) AS coaid_out,
                           (SELECT dd.coaid_cost FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'ot_out'::text)) AS coaid_cost_out,
                           (SELECT dd.coaid_doctor FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'ot_out'::text)) AS coaid_doctor_out,
                           
                           (SELECT k.coaid_provision FROM department_coa k WHERE e.did=k.did LIMIT 1) AS coaid_provision,
                           
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'jp_in'::text)) AS coaid_jp,
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'jp_out'::text)) AS coaid_jp_out,
                           
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'bahp_in'::text)) AS coaid_bahp,
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'bahp_out'::text)) AS coaid_bahp_out,
                           
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'other_in'::text)) AS coaid_other,
                           (SELECT dd.coaid FROM department_coa dd WHERE (dd.did = e.did) AND ((dd.mytype)::text = 'other_out'::text)) AS coaid_other_out,
                           
                           COALESCE(c.billname,c.tdkname) as jenis_operasi,
                           e.nama as jenis_ok, e.orjid,
                           c.nama_dokter_1, c.nama_dokter_2, c.nama_dokter_3,
                           c.nama_dokter_4, c.nama_dokter_5,
                           b.discount, COALESCE(b.ppid,a.ppid) as ppid,b.is_lubangsama
                    FROM or_order a, or_order_tdk b, or_tindakan c, or_jenis e
                    WHERE a.ooid = b.ooid AND a.ooid=set_ooid --AND a.hcid = b.hcid 
                    AND b.otdkid = c.otdkid AND 
                          c.orjid = e.orjid
                          ORDER BY ootid ASC
                   
          LOOP            
				mysales_paket = 0;
                -- timpa otdkid yang di or_order dengan or_order_tdk (otdkid yg di or_order itu coding jadul)
                rs.otdkid := rs.otdk_id;

                -- ambil seluruh tarif tindakan tersebut
                IF model_tarif_tindakan_ok = '2' THEN
                    SELECT INTO myrow2
                        b.*, cost_dr_alat as cost_dr_alat_orig, sales_rs_alat as sales_rs_alat_orig
                    FROM or_tindakan a, or_tarif_standard b
                    WHERE a.otdkid = b.otdkid AND
                        a.otdkid = rs.otdkid AND
                        b.hcid = rs.hcid AND
                        b.fgid = myfgid AND
                        b.ttid IN (SELECT bb.ttid FROM or_order_dokter aa, person bb
                            WHERE aa.doctor_id = bb.pid AND aa.ootid = rs.ootid AND aa.status_dokter = 1) AND
                        b.periode_start <= myinput_date AND
                        b.is_active IS TRUE AND
                        (COALESCE(b.cost_dr, 0) + COALESCE(b.sales_rs, 0)) > 0
                    ORDER BY b.periode_start DESC, (COALESCE(b.cost_dr, 0) + COALESCE(b.sales_rs, 0)) DESC
                    LIMIT 1;
                ELSE
                    SELECT INTO myrow2
                        b.*, cost_dr_alat as cost_dr_alat_orig, sales_rs_alat as sales_rs_alat_orig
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
                        (COALESCE(b.cost_dr, 0) + COALESCE(b.sales_rs, 0)) > 0
                    ORDER BY b.periode_start DESC
                    LIMIT 1;
                END IF;
          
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
              
              -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] START
              -- hardcode "persentase sentra" diganti master mst_persentase_tarif_operasi
              /*
              -- persentase sentra

              IF jml_tindakan > 1 THEN
                  myrow2.tarif_kamar  := myrow2.tarif_kamar  * 1.5;
              END IF;

              IF jml_dokter > 1 AND jml_tindakan > 1 THEN
                  persentase_harga := 1;
              ELSE
                IF rs.is_lubangsama IS TRUE THEN
                  IF curr_tindakan = 1 THEN
                    persentase_harga := 1;
                  ELSEIF curr_tindakan = 2 THEN
                    persentase_harga := 0.5;
                  ELSEIF curr_tindakan = 3 THEN
                    persentase_harga := 0.3;
                  ELSE
                    persentase_harga := 0.15;
                  END IF;
                ELSE
                  IF curr_tindakan = 1 THEN
                    persentase_harga := 1;
                  ELSEIF curr_tindakan = 2 THEN
                    persentase_harga := 0.8;
                  ELSEIF curr_tindakan = 3 THEN
                    persentase_harga := 0.6;
                  ELSE
                    persentase_harga := 0.5;
                  END IF;
                END IF;
              END IF;

              curr_tindakan := curr_tindakan + 1;
              -- persentase sentra
              */

              -- persentase kamar OK (master belum ada / ketentuan kamar tidak di-setting => 100%)
              IF jml_tindakan > 1 AND mptoid_ketentuan IS NOT NULL AND tipe_tarif_kamar_ketentuan IS NOT NULL THEN
                  myrow2.tarif_kamar := myrow2.tarif_kamar * COALESCE(persentase_kamar_ketentuan, 1);
              END IF;

              -- tindakan ke berapa untuk tindakan ini = tindakan ke dokter operator utama (>= 4 pakai 4)
              tindakan_ke_operator := LEAST(COALESCE((map_tindakan_ke_operator ->> rs.ootid::text)::int, 1), 4);

              -- persentase_harga di level tindakan dipakai biaya alat: ikut persentase dokter operator (odcid 1)
              -- master belum ada / tidak ada settingan => 100%
              persentase_harga := COALESCE((map_persentase_ketentuan ->> (
                                      COALESCE(rs.is_lubangsama, FALSE)::text || '|' ||
                                      tindakan_ke_operator || '|1'
                                  ))::numeric, 1);
              -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] END

              -- start: biaya ruang ok 
           	  IF COALESCE(NEW.osjid,0) NOT IN (2,3) THEN -- start: khusus ESWL dan ENDOSCOPY gaada tarif kamar
              mytarif_kamar = myrow2.tarif_kamar;
              
              SELECT INTO is_ok_mata COALESCE(is_mata,FALSE) FROM or_room WHERE or_room.orrid=NEW.orrid;
              
              IF rs.hcid <> 0 THEN --inpatient
                 
                 IF is_ok_mata THEN
                  SELECT INTO coaid_kamar coaid FROM gl_coa WHERE default_account='MY_OT_ROOM_EYE_INCOME_IP';
                 ELSE
                  SELECT INTO coaid_kamar coaid FROM gl_coa WHERE default_account='MY_OT_ROOM_INCOME_IP';
                 END IF;
                 
              ELSE  -- outpatient
              
                 IF is_ok_mata THEN
                  SELECT INTO coaid_kamar coaid FROM gl_coa WHERE default_account='MY_OT_ROOM_EYE_INCOME_OP';
                 ELSE
                  SELECT INTO coaid_kamar coaid FROM gl_coa WHERE default_account='MY_OT_ROOM_INCOME_IP'; -- khusus di omni, akun na dipake yaa
                 END IF;
                 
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
                 RAISE EXCEPTION '<script language="javascript">alert("TARIF KAMAR OPERASI BELUM DI SET.");history.go(-1);</script>';
              END IF;

              -- cek type_room_charge dari configs_rs
              SELECT INTO type_room_charge data FROM configs_rs WHERE confname = 'or_room_charge_type';
              IF NOT FOUND THEN
                type_room_charge = 1;
              END IF;

              -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] START
              -- jika ada master ketentuan & tindakan > 1, cara tagih kamar mengikuti tipe_tarif_kamar:
              -- 1 = 150% x tarif kamar OK tertinggi  => hanya kamar terbesar yang ditagih (type 2), 1 baris
              -- 2 = SUM(kamar OK) x 85%              => semua kamar ditagih (type 1), tiap baris x 85%
              --                                         sehingga total baris = SUM(kamar OK) x 85%
              IF jml_tindakan > 1 AND mptoid_ketentuan IS NOT NULL AND tipe_tarif_kamar_ketentuan IS NOT NULL THEN
                IF tipe_tarif_kamar_ketentuan = 1 THEN
                  type_room_charge := 2;
                ELSE
                  type_room_charge := 1;
                END IF;
              END IF;
              -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] END

              -- amount_room_bill NUMERIC := 0;
              -- jml_room_bill INTEGER := 0;
              SELECT INTO amount_room_bill COALESCE(MAX(amount + potongan), 0) FROM bill_patient_row WHERE bill_id = set_ooid AND title = 'kamar operasi' AND bphid = 9;
              SELECT INTO jml_room_bill COALESCE(COUNT(bprid), 0) FROM bill_patient_row WHERE bill_id = set_ooid AND title = 'kamar operasi' AND bphid = 9;

              IF type_room_charge = 1 THEN -- jika room ditagih semua
                room_ditagih = TRUE;
              ELSIF type_room_charge = 2 THEN -- jika ditagih yang paling besar
                IF amount_room_bill < mytarif_kamar THEN
                  room_ditagih = TRUE;
                ELSE
                  room_ditagih = FALSE;
                END IF;
              ELSIF type_room_charge = 3 THEN -- jika ditagih yang paling kecil
                IF amount_room_bill > mytarif_kamar OR jml_room_bill < 1 THEN
                  room_ditagih = TRUE;
                ELSE
                  room_ditagih = FALSE;
                END IF;
              END IF;

              -- Tdk yang harganya sama, cek apakah sudah ada yang masuk bill_patient_row atau belum (untuk tipe 2 atau 3)
              -- kalau sudah ada hapus aja, ganti sama yang ini  
              IF mytarif_kamar IS NOT NULL AND mytarif_kamar > 0 AND room_ditagih IS TRUE AND type_room_charge IN (2, 3) THEN
                DELETE FROM bill_patient_row WHERE bill_id = set_ooid AND title = 'kamar operasi' AND bphid = 9;
              END IF;

              -- tagihan kamar hanya untuk tindakan pertama       
             -- IF mytarif_kamar IS NOT NULL AND mytarif_kamar > 0 AND ootid_pertama = rs.ootid THEN
             IF mytarif_kamar IS NOT NULL AND mytarif_kamar > 0 AND room_ditagih IS TRUE THEN             
                mytarif_kamar_orig = mytarif_kamar;
                
                -- kondisi kalau paket rawat
                IF COALESCE(rs.ppid) > 0 THEN
                    -- cek paketnya masih ada atau udah di hapus
                    SELECT INTO myppid, myprid ppid, prid FROM paket_pasien WHERE regpid = NEW.regpid AND ppid = rs.ppid;
                      
                    IF COALESCE(myppid) > 0 THEN                
                        SELECT INTO myrow_paket *
                        FROM paket_rawat_detail
                        WHERE prid = myprid AND hcid = myrow2.hcid AND fgid = myrow2.fgid 
                                AND bphid = 9 AND item_id = otdkid_pertama;
                                           
                        IF myrow_paket.prdid IS NOT NULL THEN  
                            my_is_paket     := 't';  
                            mytarif_kamar   := 0;
                            mysales_paket   := myrow_paket.sales_rs;
                            mycoaid_paket_sales = coaid_kamar;
                            mycoaid_paket_cost  = NULL; 
                        ELSE
                            myppid = NULL;
                            my_is_paket = 'f';
                            mycoaid_paket_sales = NULL;
                            mycoaid_paket_cost  = NULL; 
                            mysales_paket = 0;
                        END IF;
                    END IF;
                END IF;

                -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] START
                IF is_kamar_digabung THEN
                    -- akumulasi kamar, di-INSERT 1 baris setelah loop tindakan selesai
                    IF kamar_gabung_jml = 0 THEN
                        kamar_gabung_coaid             := coaid_kamar;
                        kamar_gabung_regpid            := rs.regpid;
                        kamar_gabung_tgl_operasi       := rs.tgl_operasi;
                        kamar_gabung_periode_id        := myrow2.periode_id;
                        kamar_gabung_hcid              := myrow2.hcid;
                        kamar_gabung_unit_cost         := myrow2.unit_cost_ro;
                        kamar_gabung_ppid              := myppid;
                        kamar_gabung_is_paket          := my_is_paket;
                        kamar_gabung_coaid_paket_sales := mycoaid_paket_sales;
                        kamar_gabung_coaid_paket_cost  := mycoaid_paket_cost;
                    END IF;
                    kamar_gabung_jml         := kamar_gabung_jml + 1;
                    kamar_gabung_amount      := kamar_gabung_amount + COALESCE(mytarif_kamar, 0);
                    kamar_gabung_amount_orig := kamar_gabung_amount_orig + COALESCE(mytarif_kamar_orig, 0);
                    kamar_gabung_kso         := kamar_gabung_kso + COALESCE(myrow2.kso, 0);
                    kamar_gabung_sales_paket := kamar_gabung_sales_paket + COALESCE(mysales_paket, 0);
                ELSE
                -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] END
                INSERT INTO bill_patient_row (
                       coaid,regpid,bphid,
                       bill_id,amount,numcount,
                       discount,description,create_id,
                       create_time,input_date,title,
                       base_id, sales_rs, sales_rs_orig,
                       ifirm_id,fgid,is_dijamin,
                       periode_id, hcid, kso, kso_orig,
                       ppid,is_paket, sales_paket, coaid_paket_sales, coaid_paket_cost, unit_cost)
                VALUES (
                       coaid_kamar,rs.regpid,9,
                       rs.ooid, mytarif_kamar, 1,
                       0, ket, NEW.modify_id,
                       NEW.modify_time, rs.tgl_operasi, 'kamar operasi',
                       otdkid_pertama, mytarif_kamar, mytarif_kamar_orig,
                       myifirm_id,myfgid,is_dijaminnya,
                       myrow2.periode_id, myrow2.hcid, myrow2.kso, myrow2.kso,
                       myppid,my_is_paket, mysales_paket, mycoaid_paket_sales, mycoaid_paket_cost, myrow2.unit_cost_ro);
                -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] START
                END IF;
                -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] END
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
                       periode_id, hcid, unit_cost) 
                VALUES (
                       coaid_kamar,rs.regpid,9,
                       rs.ooid, tarif_jam_lebih, 1,
                       0, ket||' - OVERTIME', NEW.modify_id,
                       NEW.modify_time, rs.tgl_operasi, 'kamar operasi', 
                       otdkid_pertama, tarif_jam_lebih, tarif_jam_lebih,
                       myifirm_id,myfgid,is_dijaminnya,
                       myrow2.periode_id, myrow2.hcid, myrow2.unit_cost_ro);             
             END IF;
             
             --start recovery room             
             IF NEW.jam_rr > 0 AND NEW.roomrr > 0 AND NEW.rp_lebih_rr > 0 AND ootid_pertama = rs.ootid THEN
                INSERT INTO bill_patient_row (
                       coaid,regpid,bphid,
                       bill_id,amount,numcount,
                       discount,description,create_id,
                       create_time,input_date,title,
                       base_id, sales_rs, sales_rs_orig,
                       ifirm_id,fgid,is_dijamin, periode_id, unit_cost
                       ) 
                VALUES (
                       coaid_kamar, rs.regpid ,9,
                       rs.ooid, NEW.rp_lebih_rr, NEW.jam_rr,
                       0, ket||' - Recovery Room', NEW.modify_id,
                       NEW.modify_time, rs.tgl_operasi, 'kamar_recovery', 
                       otdkid_pertama, NEW.rp_lebih_rr, NEW.rp_lebih_rr,
                       myifirm_id,myfgid,is_dijaminnya,myrow2.periode_id, myrow2.unit_cost_ro);             
             END IF;
             --end recovery room
         
             END IF; -- end: khusus ESWL gaada tarif kamar
             -- end: biaya ruang ok
             
             -- start: biaya alat ok                    
             tarif_alat := (myrow2.cost_dr_alat + myrow2.sales_rs_alat);             
             
             -- pake persentase penggunaan tipe operasi (master data)
             IF use_type_alat IS TRUE THEN 
                 tarif_alat := ((usetype_persentase_alat/100) * tarif_alat) + tarif_alat;    
                 myrow2.cost_dr_alat := (((usetype_persentase_alat/100) * myrow2.cost_dr_alat) + myrow2.cost_dr_alat) * persentase_harga;
                 myrow2.sales_rs_alat := (((usetype_persentase_alat/100) * myrow2.sales_rs_alat) + myrow2.sales_rs_alat) * persentase_harga;              
             END IF;
             
             --IF tarif_alat IS NOT NULL AND tarif_alat > 0 AND persentase_harga = 1 THEN
             --IF tarif_alat IS NOT NULL AND tarif_alat > 0 AND ootid_pertama = rs.ootid THEN
			 IF tarif_alat IS NOT NULL AND tarif_alat > 0 AND (ootid_pertama = rs.ootid OR COALESCE(NEW.osjid,0) <> 0) THEN
                IF rs.hcid <> 0 THEN --inpatient
                   mycoaid_alat := rs.coaid;
                   mycoaid_cost_alat := rs.coaid_cost;
                   mycoaid_charges_alat := rs.coaid_provision;
                ELSE
                   mycoaid_alat := rs.coaid_out;
                   mycoaid_cost_alat := rs.coaid_cost_out;
                   mycoaid_charges_alat := rs.coaid_provision;       
                END IF;
                
                myrow2.cost_dr_alat_orig := myrow2.cost_dr_alat;
                myrow2.sales_rs_alat_orig := myrow2.sales_rs_alat;
                
                mysales_paket = 0;                
                -- kondisi kalau paket rawat
                IF COALESCE(rs.ppid) > 0 THEN
                    -- cek paketnya masih ada atau udah di hapus
                    SELECT INTO myppid, myprid ppid, prid FROM paket_pasien WHERE regpid = NEW.regpid AND ppid = rs.ppid;
                      
                    IF COALESCE(myppid) > 0 THEN                
                        SELECT INTO myrow_paket *
                        FROM paket_rawat_detail
                        WHERE prid = myprid AND hcid = myrow2.hcid AND fgid = myrow2.fgid 
                                AND bphid = 12 AND item_id = otdkid_pertama;
                                           
                        IF myrow_paket.prdid IS NOT NULL THEN  
                            my_is_paket             := 't';  
                            tarif_alat              := 0;
                            myrow2.cost_dr_alat     := myrow_paket.cost_dr;
                            myrow2.sales_rs_alat    := 0;
                            mysales_paket           := myrow_paket.sales_rs;
                            mycoaid_paket_sales     := mycoaid_alat;
                            mycoaid_paket_cost      := mycoaid_cost_alat; 
                        ELSE
                            myppid = NULL;
                            my_is_paket = 'f';
                            mycoaid_paket_sales = NULL;
                            mycoaid_paket_cost  = NULL; 
                            mysales_paket = 0;
                        END IF;
                    END IF;
                END IF;    
    
                INSERT INTO bill_patient_row (doctor_id,
                       coaid,coaid_cost,coaid_charges,
                       regpid,bphid,bill_id,
                       amount,numcount,
                       discount,description,modify_id,
                       create_id,input_date, 
                       cost_dr, sales_rs, cost_dr_orig, sales_rs_orig,
                       base_id,ifirm_id,fgid,is_dijamin,
                       periode_id, hcid, is_gross_net,
                       ppid,is_paket, sales_paket, coaid_paket_sales, coaid_paket_cost, unit_cost) 
                VALUES ((SELECT aa.doctor_id FROM or_order_dokter aa WHERE aa.ootid = rs.ootid AND aa.status_dokter = 1 ORDER BY aa.oodid LIMIT 1),
                         mycoaid_alat, mycoaid_cost_alat, mycoaid_charges_alat,
                         rs.regpid,12,rs.ooid,
                         tarif_alat, 1,
                         0,desc_alat || ' ' || (rs.jenis_operasi) /* || ' - ' || (rs.longname) */,NEW.modify_id,
                         NEW.create_id,rs.tgl_operasi, 
                         myrow2.cost_dr_alat, myrow2.sales_rs_alat, myrow2.cost_dr_alat_orig, myrow2.sales_rs_alat_orig,
                         otdkid_pertama,myifirm_id,myfgid,is_dijaminnya,
                         myrow2.periode_id, myrow2.hcid, is_gross_net,
                         myppid,my_is_paket, mysales_paket, mycoaid_paket_sales, mycoaid_paket_cost, myrow2.unit_cost_alat);             
             END IF;
             -- end: biaya alat ok
              
            			-- FT-173503-TC63284-CR_2156_-_Lembar_Rotasi_Dokumen_Tarif_Tindakan_Operasi - Penambahan doctor_dept untuk pengecekan departement dokter
                FOR rs_tdk IN SELECT a.*, b.name_real as nama_dokter, ARRAY_AGG(d.did) AS doc_dept
                    FROM or_order_dokter a, person b, emp c
                    LEFT JOIN doctor_dept d ON c.empid = d.empid
                    WHERE a.ooid = rs.ooid AND a.ootid = rs.ootid AND a.doctor_id = b.pid AND b.pid = c.pid
                    GROUP BY a.oodid, b.pid, c.empid
                    ORDER BY a.status_dokter
                LOOP           
             
                 IF rs.hcid <> 0 THEN --inpatient
                    mycoaid         := rs.coaid;
                    mycoaid_cost    := rs.coaid_cost;
                    mycoaid_charges := rs.coaid_provision;                    
                    mycoaid_jp    := rs.coaid_jp;
                    mycoaid_bahp  := rs.coaid_bahp;
                    mycoaid_other := rs.coaid_other;                    
                    mycoaid_doctor := rs.coaid_doctor;                  
                    SELECT INTO mycoaid_anasthesi,mycoaid_anasthesi_cost,mycoaid_anasthesi_charges ,mycoaid_anasthesi_doctor
                          coaid,coaid_cost,coaid_provision ,coaid_doctor
                    FROM department_coa 
                    WHERE did=66 AND mytype='ot_in';
                 ELSE -- outpatient
                    mycoaid         := rs.coaid_out;
                    mycoaid_cost    := rs.coaid_cost_out;
                    mycoaid_charges := rs.coaid_provision;
                    mycoaid_jp    := rs.coaid_jp_out;
                    mycoaid_bahp  := rs.coaid_bahp_out;
                    mycoaid_other := rs.coaid_other_out;
                    mycoaid_doctor := rs.coaid_doctor_out;    
                    SELECT INTO mycoaid_anasthesi,mycoaid_anasthesi_cost,mycoaid_anasthesi_charges ,mycoaid_anasthesi_doctor
                          coaid,coaid_cost,coaid_provision ,coaid_doctor
                  FROM department_coa 
                    WHERE did=66 AND mytype='ot_out';
                 END IF;
                 
                 IF rs_tdk.status_dokter = 1 THEN -- dokter operator
                 	--RAISE EXCEPTION 'dr : % , rs : % ',myrow2.cost_dr,myrow2.sales_rs;
                    tarif_dokter2 := (rs_tdk.prosentase/100) * (myrow2.cost_dr + myrow2.sales_rs);                    
					--RAISE EXCEPTION 'tarif : %',tarif_dokter2;
                    IF set_ooid = 9741 OR rs.orjid = 8 THEN
                    	deskripsi_bill := rs.jenis_operasi || ' (' || rs_tdk.nama_dokter || ')';
                    ELSE 
                    	deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ' (' || rs_tdk.nama_dokter || ')';
                    END IF;
                    mystatus2 := 'kepala';
                    tarif_cost_dr     := (rs_tdk.prosentase/100) * myrow2.cost_dr;
                    tarif_cost_dr_orig  := (rs_tdk.prosentase/100) * myrow2.cost_dr;
                    tarif_cost_jp     := (rs_tdk.prosentase/100) * myrow2.cost_jp;
                    tarif_cost_jp_orig  := (rs_tdk.prosentase/100) * myrow2.cost_jp;
                    tarif_sales_bahp    := (rs_tdk.prosentase/100) * myrow2.sales_bahp;
                    tarif_sales_bahp_orig   := (rs_tdk.prosentase/100) * myrow2.sales_bahp;
                    tarif_cost_other    := (rs_tdk.prosentase/100) * myrow2.cost_other;
                    tarif_cost_other_orig   := (rs_tdk.prosentase/100) * myrow2.cost_other;
                    tarif_sales_rs    := (rs_tdk.prosentase/100) * myrow2.sales_rs;
                    tarif_sales_rs_orig := (rs_tdk.prosentase/100) * myrow2.sales_rs;
                    
                    mybphid := 10;
                    mybphid_paket := 10;
                 ELSIF rs_tdk.status_dokter = 2 THEN -- dokter anasthesi
                    IF model_tarif_tindakan_ok = '2' THEN
                        SELECT INTO myrow2
                            b.*
                        FROM or_tindakan a, or_tarif_standard b
                        WHERE a.otdkid = b.otdkid AND
                            a.otdkid = rs.otdkid AND
                            b.hcid = rs.hcid AND
                            b.fgid = myfgid AND
                            b.ttid IN (SELECT bb.ttid
                                FROM or_order_dokter aa, person bb 
                                WHERE aa.doctor_id = bb.pid AND aa.ootid = rs.ootid AND aa.status_dokter = 2) AND
                            b.periode_start <= myinput_date AND
                            b.is_active IS TRUE AND
                            (COALESCE(b.cost_dr_anas, 0) + COALESCE(b.sales_rs_anas, 0)) > 0
                        ORDER BY b.periode_start DESC, (COALESCE(b.cost_dr_anas, 0) + COALESCE(b.sales_rs_anas, 0)) DESC
                        LIMIT 1;
                    END IF;

                    tarif_dokter2 := (rs_tdk.prosentase/100) * (myrow2.cost_dr_anas + myrow2.sales_rs_anas);
                    IF set_ooid = 9741 OR rs.orjid = 8 THEN
                    	deskripsi_bill := rs.jenis_operasi || ', anasthesy, ('||rs_tdk.nama_dokter||')';
                    ELSE 
                    	deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ', anasthesy, ('||rs_tdk.nama_dokter||')';
                    END IF;

                    mystatus2 := 'anasthesy';
                    tarif_cost_dr := (rs_tdk.prosentase/100) * myrow2.cost_dr_anas;
                    tarif_cost_dr_orig := (rs_tdk.prosentase/100) * myrow2.cost_dr_anas;
                    tarif_cost_jp := (rs_tdk.prosentase/100) * myrow2.cost_jp_anas;
                    tarif_cost_jp_orig := (rs_tdk.prosentase/100) * myrow2.cost_jp_anas;
                    tarif_sales_bahp    := 0;
                    tarif_sales_bahp_orig   := 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := (rs_tdk.prosentase/100) * myrow2.sales_rs_anas;
                    tarif_sales_rs_orig := (rs_tdk.prosentase/100) * myrow2.sales_rs_anas;
                    
                    mycoaid = mycoaid_anasthesi;
                    mycoaid_cost = mycoaid_anasthesi_cost;
                    mycoaid_charges = mycoaid_anasthesi_charges;
                    mycoaid_doctor = mycoaid_anasthesi_doctor;

                    mybphid := 11;
                    mybphid_paket := 11;
                 ELSIF rs_tdk.status_dokter = 3 THEN -- ass dokter
                    IF model_tarif_tindakan_ok = '2' THEN
                        SELECT INTO myrow2
                            b.*
                        FROM or_tindakan a, or_tarif_standard b
                        WHERE a.otdkid = b.otdkid AND
                            a.otdkid = rs.otdkid AND
                            b.hcid = rs.hcid AND
                            b.fgid = myfgid AND
                            b.ttid IN (SELECT bb.ttid
                                FROM or_order_dokter aa, person bb 
                                WHERE aa.doctor_id = bb.pid AND aa.ootid = rs.ootid AND aa.status_dokter = 3
                                ORDER BY aa.oodid
                                LIMIT 1) AND
                            b.periode_start <= myinput_date AND
                            b.is_active IS TRUE AND
                            (COALESCE(b.cost_dr_ass, 0) + COALESCE(b.sales_rs_ass, 0)) > 0
                        ORDER BY b.periode_start DESC
                        LIMIT 1;
                    END IF;

                    tarif_dokter2 := myrow2.cost_dr_ass + myrow2.sales_rs_ass;
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ', ' || a_title || ', (' || rs_tdk.nama_dokter || ')';
                    mystatus2 := a_title;
                    tarif_cost_dr := myrow2.cost_dr_ass;
                    tarif_cost_dr_orig := myrow2.cost_dr_ass;
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp    := 0;
                    tarif_sales_bahp_orig   := 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := myrow2.sales_rs_ass;
                    tarif_sales_rs_orig := myrow2.sales_rs_ass;
                    
                    mybphid := 10;
                    mybphid_paket := 10.1;
                 ELSIF rs_tdk.status_dokter = 4 THEN -- ass anasthesi
                    IF model_tarif_tindakan_ok = '2' THEN
                        SELECT INTO myrow2
                            b.*
                        FROM or_tindakan a, or_tarif_standard b
                        WHERE a.otdkid = b.otdkid AND
                            a.otdkid = rs.otdkid AND
                            b.hcid = rs.hcid AND
                            b.fgid = myfgid AND
                            b.ttid IN (SELECT bb.ttid
                                FROM or_order_dokter aa, person bb 
                                WHERE aa.doctor_id = bb.pid AND aa.ootid = rs.ootid AND aa.status_dokter = 4
                                ORDER BY aa.oodid
                                LIMIT 1) AND
                            b.periode_start <= myinput_date AND
                            b.is_active IS TRUE AND
                            (COALESCE(b.cost_dr_ass_anas, 0) + COALESCE(b.sales_rs_ass_anas, 0)) > 0
                        ORDER BY b.periode_start DESC
                        LIMIT 1;
                    END IF;

                    tarif_dokter2 := myrow2.cost_dr_ass_anas + myrow2.sales_rs_ass_anas;                    
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ', Ass. anasthesi, ('||rs_tdk.nama_dokter||')';
                    mystatus2 := 'Ass. anasthesi';
                    tarif_cost_dr := myrow2.cost_dr_ass_anas;
                    tarif_cost_dr_orig := myrow2.cost_dr_ass_anas;
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp    := 0;
                    tarif_sales_bahp_orig   := 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := myrow2.sales_rs_ass_anas;
                    tarif_sales_rs_orig := myrow2.sales_rs_ass_anas;
                    
                    mycoaid = mycoaid_anasthesi;
                    mycoaid_cost = mycoaid_anasthesi_cost;
                    mycoaid_charges = mycoaid_anasthesi_charges;
                    mycoaid_doctor = mycoaid_anasthesi_doctor;
                    
                    mybphid := 11;
                    mybphid_paket := 11.1;
                 ELSIF rs_tdk.status_dokter = 5 THEN -- resusitator
                    IF model_tarif_tindakan_ok = '2' THEN
                        SELECT INTO myrow2
                            b.*
                        FROM or_tindakan a, or_tarif_standard b
                        WHERE a.otdkid = b.otdkid AND
                            a.otdkid = rs.otdkid AND
                            b.hcid = rs.hcid AND
                            b.fgid = myfgid AND
                            b.ttid IN (SELECT bb.ttid
                                FROM or_order_dokter aa, person bb 
                                WHERE aa.doctor_id = bb.pid AND aa.ootid = rs.ootid AND aa.status_dokter = 5
                                ORDER BY aa.oodid
                                LIMIT 1) AND
                            b.periode_start <= myinput_date AND
                            b.is_active IS TRUE AND
                            (COALESCE(b.cost_dr_res, 0) + COALESCE(b.sales_rs_res, 0)) > 0
                        ORDER BY b.periode_start DESC
                        LIMIT 1;
                    END IF;

                    -- B: FT-173503-TC63284-CR_2156_-_Lembar_Rotasi_Dokumen_Tarif_Tindakan_Operasi
                    SELECT INTO did_kic COALESCE(NULLIF(data, '')::int4, 0) FROM configs_rs WHERE confname = 'did_kic';
                    IF did_kic = ANY(rs_tdk.doc_dept) THEN
                        txt_resusitasi := ', KIC, ';
                    ELSE
                        txt_resusitasi := ', resusitator, ';
                    END IF;
                    -- E: FT-173503-TC63284-CR_2156_-_Lembar_Rotasi_Dokumen_Tarif_Tindakan_Operasi

                    tarif_dokter2 := myrow2.cost_dr_res + myrow2.sales_rs_res;
                    -- B: FT-173503-TC63284-CR_2156_-_Lembar_Rotasi_Dokumen_Tarif_Tindakan_Operasi
                    -- deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ' , resusitator, (' || rs_tdk.nama_dokter || ')';
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || txt_resusitasi || '(' || rs_tdk.nama_dokter || ')';
                    -- E: FT-173503-TC63284-CR_2156_-_Lembar_Rotasi_Dokumen_Tarif_Tindakan_Operasi
                    mystatus2 := 'resusitator'; 
                    tarif_cost_dr := myrow2.cost_dr_res;
                    tarif_cost_dr_orig := myrow2.cost_dr_res;
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp    := 0;
                    tarif_sales_bahp_orig   := 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := myrow2.sales_rs_res;
                    tarif_sales_rs_orig := myrow2.sales_rs_res;
                    
--                    RAISE EXCEPTION 'tarif_dokter2 = %',tarif_dokter2;
                    mybphid := 10;
                    mybphid_paket := 10.2;
                 ELSIF rs_tdk.status_dokter = 6 THEN -- dokter 6
                    IF model_tarif_tindakan_ok = '2' THEN
                        SELECT INTO myrow2
                            b.*
                        FROM or_tindakan a, or_tarif_standard b
                        WHERE a.otdkid = b.otdkid AND
                            a.otdkid = rs.otdkid AND
                            b.hcid = rs.hcid AND
                            b.fgid = myfgid AND
                            b.ttid IN (SELECT bb.ttid
                                FROM or_order_dokter aa, person bb 
                                WHERE aa.doctor_id = bb.pid AND aa.ootid = rs.ootid AND aa.status_dokter = 6
                                ORDER BY aa.oodid
                                LIMIT 1) AND
                            b.periode_start <= myinput_date AND
                            b.is_active IS TRUE AND
                            (COALESCE(b.cost_dr1, 0) + COALESCE(b.sales_rs1, 0)) > 0
                        ORDER BY b.periode_start DESC
                        LIMIT 1;
                    END IF;

                    SELECT INTO namaDokterConfigs a.description FROM or_dokter_configs a WHERE a.odcid = 6;                    
                    tarif_dokter2 := COALESCE(myrow2.cost_dr1,0) + COALESCE(myrow2.sales_rs1,0);
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ' , ' || COALESCE(rs.nama_dokter_1, namaDokterConfigs) || ', (' || rs_tdk.nama_dokter || ')';
                    mystatus2 := namaDokterConfigs;
                    tarif_cost_dr := COALESCE(myrow2.cost_dr1,0);
                    tarif_cost_dr_orig := COALESCE(myrow2.cost_dr1,0);
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp    := 0;
                    tarif_sales_bahp_orig   := 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := COALESCE(myrow2.sales_rs1,0);
                    tarif_sales_rs_orig := COALESCE(myrow2.sales_rs1,0);
                    
                    mybphid := 10;
                    mybphid_paket := NULL;
                 ELSIF rs_tdk.status_dokter = 7 THEN -- dokter 7
                    IF model_tarif_tindakan_ok = '2' THEN
                        SELECT INTO myrow2
                            b.*
                        FROM or_tindakan a, or_tarif_standard b
                        WHERE a.otdkid = b.otdkid AND
                            a.otdkid = rs.otdkid AND
                            b.hcid = rs.hcid AND
                            b.fgid = myfgid AND
                            b.ttid IN (SELECT bb.ttid
                                FROM or_order_dokter aa, person bb 
                                WHERE aa.doctor_id = bb.pid AND aa.ootid = rs.ootid AND aa.status_dokter = 7
                                ORDER BY aa.oodid
                                LIMIT 1) AND
                            b.periode_start <= myinput_date AND
                            b.is_active IS TRUE AND
                            (COALESCE(b.cost_dr2, 0) + COALESCE(b.sales_rs2, 0)) > 0
                        ORDER BY b.periode_start DESC
                        LIMIT 1;
                    END IF;

                    SELECT INTO namaDokterConfigs a.description FROM or_dokter_configs a WHERE a.odcid = 7;                    
                    tarif_dokter2 := COALESCE(myrow2.cost_dr2,0) + COALESCE(myrow2.sales_rs2,0);
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ' , ' || COALESCE(rs.nama_dokter_2, namaDokterConfigs) || ', (' || rs_tdk.nama_dokter || ')';
                    mystatus2 := namaDokterConfigs;
                    tarif_cost_dr := COALESCE(myrow2.cost_dr2,0);
                    tarif_cost_dr_orig := COALESCE(myrow2.cost_dr2,0);
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp    := 0;
                    tarif_sales_bahp_orig   := 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := COALESCE(myrow2.sales_rs2,0);
                    tarif_sales_rs_orig := COALESCE(myrow2.sales_rs2,0);
                    
                    mybphid := 10;
                    mybphid_paket := NULL;
                 ELSIF rs_tdk.status_dokter = 8 THEN -- dokter 8
                    IF model_tarif_tindakan_ok = '2' THEN
                        SELECT INTO myrow2
                            b.*
                        FROM or_tindakan a, or_tarif_standard b
                        WHERE a.otdkid = b.otdkid AND
                            a.otdkid = rs.otdkid AND
                            b.hcid = rs.hcid AND
                            b.fgid = myfgid AND
                            b.ttid IN (SELECT bb.ttid
                                FROM or_order_dokter aa, person bb 
                                WHERE aa.doctor_id = bb.pid AND aa.ootid = rs.ootid AND aa.status_dokter = 8
                                ORDER BY aa.oodid
                                LIMIT 1) AND
                            b.periode_start <= myinput_date AND
                            b.is_active IS TRUE AND
                            (COALESCE(b.cost_dr3, 0) + COALESCE(b.sales_rs3, 0)) > 0
                        ORDER BY b.periode_start DESC
                        LIMIT 1;
                    END IF;

                    SELECT INTO namaDokterConfigs a.description FROM or_dokter_configs a WHERE a.odcid = 8;                    
                    tarif_dokter2 := COALESCE(myrow2.cost_dr3,0) + COALESCE(myrow2.sales_rs3,0);
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ' , ' || COALESCE(rs.nama_dokter_3, namaDokterConfigs) || ', (' || rs_tdk.nama_dokter || ')';
                    mystatus2 := namaDokterConfigs;
                    tarif_cost_dr := COALESCE(myrow2.cost_dr3,0);
                    tarif_cost_dr_orig := COALESCE(myrow2.cost_dr3,0);
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp    := 0;
                    tarif_sales_bahp_orig   := 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := COALESCE(myrow2.sales_rs3,0);
                    tarif_sales_rs_orig := COALESCE(myrow2.sales_rs3,0);
                    
                    mybphid := 10;
                    mybphid_paket := NULL;
                 ELSIF rs_tdk.status_dokter = 9 THEN -- dokter 9
                    IF model_tarif_tindakan_ok = '2' THEN
                        SELECT INTO myrow2
                            b.*
                        FROM or_tindakan a, or_tarif_standard b
                        WHERE a.otdkid = b.otdkid AND
                            a.otdkid = rs.otdkid AND
                            b.hcid = rs.hcid AND
                            b.fgid = myfgid AND
                            b.ttid IN (SELECT bb.ttid
                                FROM or_order_dokter aa, person bb 
                                WHERE aa.doctor_id = bb.pid AND aa.ootid = rs.ootid AND aa.status_dokter = 9
                                ORDER BY aa.oodid
                                LIMIT 1) AND
                            b.periode_start <= myinput_date AND
                            b.is_active IS TRUE AND
                            (COALESCE(b.cost_dr4, 0) + COALESCE(b.sales_rs4, 0)) > 0
                        ORDER BY b.periode_start DESC
                        LIMIT 1;
                    END IF;

                    SELECT INTO namaDokterConfigs a.description FROM or_dokter_configs a WHERE a.odcid = 9;                    
                    tarif_dokter2 := COALESCE(myrow2.cost_dr4,0) + COALESCE(myrow2.sales_rs4,0);
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ' , ' || COALESCE(rs.nama_dokter_4, namaDokterConfigs) || ', (' || rs_tdk.nama_dokter || ')';
                    mystatus2 := namaDokterConfigs;
                    tarif_cost_dr := COALESCE(myrow2.cost_dr4,0);
                    tarif_cost_dr_orig := COALESCE(myrow2.cost_dr4,0);
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp    := 0;
                    tarif_sales_bahp_orig   := 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := COALESCE(myrow2.sales_rs4,0);
                    tarif_sales_rs_orig := COALESCE(myrow2.sales_rs4,0);
                    
                    mybphid := 10;
                    mybphid_paket := 10.4;
                 ELSE -- dokter 10
                    IF model_tarif_tindakan_ok = '2' THEN
                        SELECT INTO myrow2
                            b.*
                        FROM or_tindakan a, or_tarif_standard b
                        WHERE a.otdkid = b.otdkid AND
                            a.otdkid = rs.otdkid AND
                            b.hcid = rs.hcid AND
                            b.fgid = myfgid AND
                            b.ttid IN (SELECT bb.ttid
                                FROM or_order_dokter aa, person bb 
                                WHERE aa.doctor_id = bb.pid AND aa.ootid = rs.ootid AND aa.status_dokter = 10
                                ORDER BY aa.oodid
                                LIMIT 1) AND
                            b.periode_start <= myinput_date AND
                            b.is_active IS TRUE AND
                            (COALESCE(b.cost_dr5, 0) + COALESCE(b.sales_rs5, 0)) > 0
                        ORDER BY b.periode_start DESC
                        LIMIT 1;
                    END IF;

                    SELECT INTO namaDokterConfigs a.description FROM or_dokter_configs a WHERE a.odcid = 10;                    
                    tarif_dokter2 := COALESCE(myrow2.cost_dr5,0) + COALESCE(myrow2.sales_rs5,0);
                    deskripsi_bill := rs.jenis_ok || ' - ' || rs.jenis_operasi || ' , ' || COALESCE(rs.nama_dokter_5, namaDokterConfigs) || ', (' || rs_tdk.nama_dokter || ')';
                    mystatus2 := namaDokterConfigs;
                    tarif_cost_dr := COALESCE(myrow2.cost_dr5,0);
                    tarif_cost_dr_orig := COALESCE(myrow2.cost_dr5,0);
                    tarif_cost_jp := 0;
                    tarif_cost_jp_orig := 0;
                    tarif_sales_bahp    := 0;
                    tarif_sales_bahp_orig   := 0;
                    tarif_cost_other := 0;
                    tarif_cost_other_orig := 0;
                    tarif_sales_rs := COALESCE(myrow2.sales_rs5,0);
                    tarif_sales_rs_orig := COALESCE(myrow2.sales_rs5,0);
                                         
                    mybphid := 10;
                    mybphid_paket := 10.3;
                 END IF;
                  	--RAISE EXCEPTION 'dokter : % ', tarif_dokter2;                
                 ---Operator
                 IF (use_type_operator IS TRUE AND rs_tdk.status_dokter IN (1,3)) THEN 
                     tarif_dokter2 := ((usetype_persentase_operator/100) * tarif_dokter2) + tarif_dokter2;
                 	--RAISE EXCEPTION 'dokter : % ', tarif_dokter2;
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
                    tarif_dokter2       := tarif_dokter2 * (rs.discount/100);
                    tarif_cost_dr       := tarif_cost_dr * (rs.discount/100);
                    tarif_cost_dr_orig    := tarif_cost_dr_orig * (rs.discount/100);   
                    tarif_cost_jp       := tarif_cost_jp * (rs.discount/100);
                    tarif_cost_jp_orig    := tarif_cost_jp_orig * (rs.discount/100);  
                    tarif_sales_bahp    := tarif_sales_bahp * (rs.discount/100);
                    tarif_sales_bahp_orig   := tarif_sales_bahp_orig * (rs.discount/100);  
                    tarif_cost_other    := tarif_cost_other * (rs.discount/100);
                    tarif_cost_other_orig   := tarif_cost_other_orig * (rs.discount/100);                                           
                    tarif_sales_rs      := tarif_sales_rs * (rs.discount/100);
                    tarif_sales_rs_orig   := tarif_sales_rs_orig * (rs.discount/100);
                 END IF;
                 
                 -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] START
                 -- persentase per anggota tim dari master: is_sayatan | tindakan ke DOKTER OPERATOR (>= 4 pakai 4) | odcid
                 -- seluruh tim pada tindakan ini memakai tindakan ke milik dokter operator (tindakan_ke_operator)
                 -- master belum ada / status_dokter di luar odcid 1-5 => 100%
                 IF rs_tdk.status_dokter BETWEEN 1 AND 5 THEN
                    persentase_tim := COALESCE((map_persentase_ketentuan ->> (
                                          COALESCE(rs.is_lubangsama, FALSE)::text || '|' ||
                                          tindakan_ke_operator || '|' ||
                                          rs_tdk.status_dokter
                                      ))::numeric, 1);
                 ELSE
                    persentase_tim := 1;
                 END IF;

                 /*
                 -- persentase adalah perkalian untuk tindakan lebih dari 1, kalau cuma 1 akan di kali 1
                 tarif_dokter2          := tarif_dokter2    * persentase_harga;

                 tarif_cost_dr          := tarif_cost_dr    * persentase_harga;
                 tarif_cost_dr_orig     := tarif_cost_dr_orig   * persentase_harga;
                 tarif_cost_jp          := tarif_cost_jp    * persentase_harga;
                 tarif_cost_jp_orig     := tarif_cost_jp_orig   * persentase_harga;
                 tarif_sales_bahp       := tarif_sales_bahp   * persentase_harga;
                 tarif_sales_bahp_orig  := tarif_sales_bahp_orig * persentase_harga;
                 tarif_cost_other       := tarif_cost_other    * persentase_harga;
                 tarif_cost_other_orig  := tarif_cost_other_orig * persentase_harga;
                 tarif_sales_rs         := tarif_sales_rs     * persentase_harga;
                 tarif_sales_rs_orig    := tarif_sales_rs_orig  * persentase_harga;
                 */
                 tarif_dokter2          := tarif_dokter2         * persentase_tim;
                 tarif_cost_dr          := tarif_cost_dr         * persentase_tim;
                 tarif_cost_dr_orig     := tarif_cost_dr_orig    * persentase_tim;
                 tarif_cost_jp          := tarif_cost_jp         * persentase_tim;
                 tarif_cost_jp_orig     := tarif_cost_jp_orig    * persentase_tim;
                 tarif_sales_bahp       := tarif_sales_bahp      * persentase_tim;
                 tarif_sales_bahp_orig  := tarif_sales_bahp_orig * persentase_tim;
                 tarif_cost_other       := tarif_cost_other      * persentase_tim;
                 tarif_cost_other_orig  := tarif_cost_other_orig * persentase_tim;
                 tarif_sales_rs         := tarif_sales_rs        * persentase_tim;
                 tarif_sales_rs_orig    := tarif_sales_rs_orig   * persentase_tim;
                 -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] END
                 
--                 RAISE EXCEPTION 'tarif_dokter2 : %',tarif_dokter2;
                                  
                 IF tarif_dokter2 > 0 THEN
                 
                	mysales_paket = 0;   
                    
                    -- kondisi kalau paket rawat
                    IF COALESCE(rs.ppid) > 0 THEN
                        -- cek paketnya masih ada atau udah di hapus
                        SELECT INTO myppid, myprid ppid, prid FROM paket_pasien WHERE regpid = NEW.regpid AND ppid = rs.ppid;
                            
                        IF COALESCE(myppid) > 0 THEN                
                            SELECT INTO myrow_paket *
                            FROM paket_rawat_detail
                            WHERE prid = myprid AND hcid = myrow2.hcid AND fgid = myrow2.fgid 
                                    AND bphid = mybphid_paket AND item_id = rs.otdkid;

                            SELECT INTO mycoaid_doctor_in,mycoaid_doctor_out coaid_doctor,coaid_doctor_out FROM paket_rawat WHERE prid = myprid;
                              
                            IF myrow_paket.prdid IS NOT NULL THEN                   
                                my_is_paket         := 't'; 
                                tarif_dokter2       := 0;
                                tarif_cost_dr       := myrow_paket.cost_dr;
                                tarif_sales_rs      := 0;
                                tarif_cost_jp       := 0;
                                tarif_sales_bahp    := 0;
                                tarif_cost_other    := 0;
                                mysales_paket       := myrow_paket.sales_rs;
                                    
                                mycoaid_paket_sales = mycoaid;
                                mycoaid_paket_cost  = mycoaid_cost;
                                IF rs.hcid <> 0 THEN
                                    mycoaid_doctor_paket := mycoaid_doctor_in;
                                ELSE
                                    mycoaid_doctor_paket := mycoaid_doctor_out;
                                END IF; 
                            ELSE
                                myppid = NULL;
                                my_is_paket = 'f';
                                mysales_paket = 0;
                            END IF;
                        END IF;
                    END IF;


                    --IS_GROSS AMBIL DARI MASTER TINDAKAN
                    SELECT INTO is_gross_net (CASE WHEN a.is_gross_net = 't' THEN 't' ELSE 'f' END) FROM or_tindakan a WHERE a.otdkid = rs.otdkid;
                    -- RAISE EXCEPTION 'is_gross_net = %', is_gross_net;
                    --IS_GROSS AMBIL DARI MASTER TINDAKAN
                 	/*IF rs_tdk.status_dokter = 5 THEN
                    	RAISE EXCEPTION 'tarif_dokter2 = %',tarif_dokter2;
					END IF;*/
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
                          coaid_cost_jp, coaid_sales_bahp, coaid_cost_other, is_gross_net,
                          ppid,is_paket, sales_paket, coaid_paket_sales, coaid_paket_cost,coaid_doctor,coaid_doctor_paket) 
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
                          tarif_sales_rs,tarif_sales_rs_orig,rs.otdkid,
                          myifirm_id,myfgid,is_dijaminnya,
                          myrow2.periode_id, myrow2.hcid,
                          mycoaid_jp, mycoaid_bahp, mycoaid_other, is_gross_net,
                          myppid,my_is_paket, mysales_paket, mycoaid_paket_sales, mycoaid_paket_cost,mycoaid_doctor,mycoaid_doctor_paket);
                 ELSE
                    --RAISE EXCEPTION '<script language="javascript">alert("BELUM ADA TARIF DOKTOR KEPALA OPERASI. Cek Master Data.");history.go(-1);</script>';
                 END IF;
             END LOOP;
             no_urut := no_urut + 1;
          END LOOP;

          -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] START
          -- tipe 2 (SUM kamar x 85%): 1 baris tagihan kamar = total kamar semua tindakan (masing-masing sudah x persentase_kamar)
          IF is_kamar_digabung AND kamar_gabung_jml > 0 THEN
                INSERT INTO bill_patient_row (
                       coaid,regpid,bphid,
                       bill_id,amount,numcount,
                       discount,description,create_id,
                       create_time,input_date,title,
                       base_id, sales_rs, sales_rs_orig,
                       ifirm_id,fgid,is_dijamin,
                       periode_id, hcid, kso, kso_orig,
                       ppid,is_paket, sales_paket, coaid_paket_sales, coaid_paket_cost, unit_cost)
                VALUES (
                       kamar_gabung_coaid, kamar_gabung_regpid, 9,
                       set_ooid, kamar_gabung_amount, 1,
                       0, ket, NEW.modify_id,
                       NEW.modify_time, kamar_gabung_tgl_operasi, 'kamar operasi',
                       otdkid_pertama, kamar_gabung_amount, kamar_gabung_amount_orig,
                       myifirm_id, myfgid, is_dijaminnya,
                       kamar_gabung_periode_id, kamar_gabung_hcid, kamar_gabung_kso, kamar_gabung_kso,
                       kamar_gabung_ppid, kamar_gabung_is_paket, kamar_gabung_sales_paket, kamar_gabung_coaid_paket_sales, kamar_gabung_coaid_paket_cost, kamar_gabung_unit_cost);
          END IF;
          -- FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] END
          
       END IF;
    END IF;
    
    RETURN NEW;
END;
$function$;
