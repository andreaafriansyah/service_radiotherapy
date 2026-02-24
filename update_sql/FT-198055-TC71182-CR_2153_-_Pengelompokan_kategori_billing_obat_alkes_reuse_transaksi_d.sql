-- DROP FUNCTION public.faiud_transaksi_d();

CREATE OR REPLACE FUNCTION public.faiud_transaksi_d()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
    myrow_brg RECORD;
    myrow_tr RECORD;
    myrow_sales RECORD;
    myrow_cogs RECORD;
    myrow_inv RECORD;
    mycoaid_sales INTEGER;
    mycoaid_cogs INTEGER;
    newgltid gl_trans.gltid%TYPE;
    discount_bpr bill_patient_row.discount%TYPE;
    amount_bpr bill_patient_row.amount%TYPE;
    amount_bpr_orig bill_patient_row.amount%TYPE;
    mynama_brg mst_barang.nama_brg%TYPE;
    -- tax bill_patient_row.amount_tax%TYPE = 0; --dadan : ga jadi dipake
    hpp float8;

    -- paket
    myppid INTEGER;
    myprid INTEGER;
    myrow_paket RECORD;
    mysales_paket NUMERIC := 0;
    mycoaid_paket_sales INTEGER;
    mycoaid_paket_cost INTEGER;
    my_is_paket BOOLEAN;
    myhcid INTEGER;
    myfgid INTEGER;
    myunit_cost NUMERIC := 0;

BEGIN
    IF TG_OP = 'DELETE' THEN
        -- DELETE FROM bill_patient_row WHERE bphid = 16 AND bill_id = OLD.kode_trans_d;
        DELETE FROM bill_patient_row WHERE bphid = OLD.bphid AND bill_id = OLD.kode_trans_d AND amount >= 0 AND LOWER(title) <> 'retur';

        RETURN NULL;
    END IF;
    
    IF TG_OP = 'UPDATE' THEN
        IF OLD.banyak = NEW.banyak AND
           OLD.kode_brg = NEW.kode_brg AND
           OLD.jumlah = NEW.jumlah AND
           OLD.ppid = NEW.ppid AND
           OLD.is_dijamin = NEW.is_dijamin 
        THEN
            RETURN NEW;
        END IF;
    END IF;

    -- data barang
    SELECT INTO myrow_brg b.coa_inv, b.coa_sales_inpatient, b.coa_sales_outpatient, b.coa_unbill, b.coa_cogs, b.coa_cogs_inpatient, a.*
    FROM mst_barang a, mst_kel_brg b
    WHERE b.kel_brg = a.kel_brg AND a.kode_brg = NEW.kode_brg;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Data barang tidak ditemukan';
    END IF;

    -- data transaksi
    SELECT INTO myrow_tr a.*, b.is_inpatient,b.current_dept_nr,
        (SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d = a.kode_gk) AS mytitle,
        COALESCE(c.hcid, 0) AS hcid, COALESCE(d.fgid, 1) AS fgid
    FROM transaksi a
    LEFT JOIN regpatient b ON a.noreg = b.regpid
    LEFT JOIN vhotel_allbed c ON b.current_bed_nr = c.hbid
    LEFT JOIN insurance_firm d ON b.ifirm_id = d.ifirm_id
    WHERE a.kode_trans = NEW.kode_trans;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Data Transaksi Barang belum dibuat.';
    END IF;

    IF myrow_tr.is_inpatient = 't' OR myrow_tr.current_dept_nr = 18 THEN
        mycoaid_sales := myrow_brg.coa_sales_inpatient;
        mycoaid_cogs := myrow_brg.coa_cogs_inpatient;
    ELSE
        mycoaid_sales := myrow_brg.coa_sales_outpatient;
        mycoaid_cogs := myrow_brg.coa_cogs;
    END IF;

    amount_bpr := NEW.jumlah;
    amount_bpr_orig := amount_bpr;
    discount_bpr := 0;

    mynama_brg := myrow_brg.nama_brg;
    IF COALESCE(myrow_brg.nama_brg_alias, '') != '' THEN
        mynama_brg := myrow_brg.nama_brg_alias;
    ELSE
        mynama_brg := myrow_brg.nama_brg;
    END IF;

   myunit_cost := get_avg_value_new(myrow_brg.kode_brg, myrow_brg.kode_satuan);

    -- kondisi kalau paket rawat
    IF COALESCE(NEW.ppid, 0) > 0 THEN
        -- cek paketnya masih ada atau udah di hapus
        SELECT INTO myppid, myprid ppid, prid FROM paket_pasien WHERE regpid = myrow_tr.noreg AND ppid = NEW.ppid;

        IF COALESCE(myppid) > 0 THEN
            SELECT INTO myrow_paket *
            FROM paket_rawat_detail
            WHERE prid = myprid AND hcid = myrow_tr.hcid
                AND fgid = myrow_tr.fgid AND bphid = 16
                AND item_id = myrow_brg.mbid;

            IF myrow_paket.prdid IS NOT NULL THEN
                my_is_paket         := 't';
                amount_bpr          := 0;
                mysales_paket       := myrow_paket.sales_rs;
                mycoaid_paket_sales := mycoaid_sales;
                mycoaid_paket_cost  := mycoaid_cogs;
            ELSE
                myppid              := NULL;
                my_is_paket         := 'f';
                mysales_paket       := 0;
                mycoaid_paket_sales := NULL;
                mycoaid_paket_cost  := NULL;
            END IF;
        END IF;
    END IF;

	IF COALESCE(NEW.is_etiket,'f') = 't' THEN
      RETURN NEW;
    END IF;


    IF NEW.kode_reuse IS NOT NULL THEN
        IF myrow_tr.is_inpatient IS TRUE THEN
            SELECT INTO mycoaid_sales data FROM configs_rs WHERE confname='coa_reuse_ranap';
        ELSE
            IF myrow_tr.current_dept_nr = 18 THEN
                SELECT INTO mycoaid_sales data FROM configs_rs WHERE confname='coa_reuse_igd';
            ELSE 
                SELECT INTO mycoaid_sales data FROM configs_rs WHERE confname='coa_reuse_rajal';
            END IF;
        END IF;
    END IF;

    -- check bila pasien dari paketrawat
    IF myrow_tr.noreg IS NOT NULL THEN
        IF myrow_tr.is_paketrawat = 't' OR (NEW.is_apotik = 't' AND myrow_tr.is_perusahaan = 't' AND NEW.is_dijamin = 't') THEN -- masuk bill_patient_row
            -- cek kalo masuk bill atau tidak
            IF NEW.not_billed IS NOT TRUE THEN
                IF TG_OP = 'UPDATE' THEN -- hanya mungkin terjadi bila ada perubahan satuan ...
                    UPDATE bill_patient_row
                    SET numcount = NEW.banyak,
                        amount = amount_bpr,
                        potongan = 0,
                        real_amount = amount_bpr_orig,
                        discount = discount_bpr,
                        bill_type = 'n',
                        is_dijamin = NEW.is_dijamin,
                        sales_rs = amount_bpr,
                        sales_rs_orig = amount_bpr_orig,
                        is_fix = NULL,
                        unit_cost = myunit_cost
                    WHERE bphid = OLD.bphid AND bill_id = OLD.kode_trans_d AND amount >= 0 AND LOWER(title) <> 'retur';
                ELSE
                    INSERT INTO bill_patient_row (coaid, coaid_cost, coaid_charges, regpid, bphid, bill_id, doctor_id, real_amount, amount,
                        sales_rs, sales_rs_orig, discount, numcount, description, input_date, amount_other, create_id, modify_id, title,
                        note, base_id, is_dijamin, periode_id, dccid, ppid, is_paket, sales_paket, coaid_paket_sales, coaid_paket_cost, status_obat,unit_cost)
                    VALUES (mycoaid_sales, mycoaid_cogs, myrow_brg.coa_inv, myrow_tr.noreg, NEW.bphid, NEW.kode_trans_d, myrow_tr.kode_dr, amount_bpr, amount_bpr,
                        amount_bpr, amount_bpr_orig, discount_bpr, NEW.banyak, mynama_brg, myrow_tr.tanggal, (NEW.hargaratarata * NEW.banyak), myrow_tr.create_id, myrow_tr.modify_id, myrow_tr.mytitle,
                        myrow_tr.keterangan, myrow_brg.mbid, NEW.is_dijamin, NEW.periode_id, NEW.dccid, myppid, my_is_paket, mysales_paket, mycoaid_paket_sales, mycoaid_paket_cost, NEW.status_obat,myunit_cost);
                END IF;
            END IF;
        END IF;
    END IF;

    RETURN NEW;
END;
$function$
;
