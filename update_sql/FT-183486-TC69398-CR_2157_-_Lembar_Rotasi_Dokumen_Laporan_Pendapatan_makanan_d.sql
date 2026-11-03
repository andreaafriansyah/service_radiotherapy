DECLARE
  myrow RECORD;
  mybphid bill_patient_header.bphid%TYPE := 26;
  vreg integer;

BEGIN
  IF TG_OP = 'DELETE' THEN
     --IF COALESCE(OLD.is_billing,'f')='f' THEN
        DELETE FROM bill_patient_row WHERE bphid=mybphid AND bill_id=OLD.mdid;
        RETURN NULL;
     --END IF;
  --ELSIF TG_OP = 'INSERT' AND COALESCE(NEW.is_billing,'f')='f' THEN
  ELSIF COALESCE(NEW.is_billing,'f')='f' THEN
     RETURN NEW;

  ELSE
     IF TG_OP = 'DELETE' THEN
        SELECT INTO vreg regpid from makanan a, makanan_d b where a.idmak=b.idmak and b.idmak=OLD.idmak;
     END IF;

     IF TG_OP = 'UPDATE' THEN
        SELECT INTO vreg regpid from makanan a, makanan_d b where a.idmak=b.idmak and b.idmak=OLD.idmak;
     END IF;

     IF TG_OP = 'INSERT' THEN
        SELECT INTO vreg regpid from makanan a, makanan_d b where a.idmak=b.idmak and b.idmak=NEW.idmak;
     END IF;

     IF vreg is null THEN
        RETURN NEW;
     END IF;

    IF TG_OP = 'DELETE' THEN
      DELETE FROM bill_patient_row WHERE bphid=mybphid AND bill_id=OLD.mdid;
      RETURN NULL;
    END IF;

    IF TG_OP='INSERT' AND NEW.jumlah <= 0 THEN
      RETURN NEW;
    END IF;


    -- menu dan makanan info
    SELECT INTO myrow
    (SELECT coaid FROM gl_coa WHERE default_account='MY_INCOME_FOOD_BEVERAGE_IP' LIMIT 1) AS coaid,
    a.*, b.nama,
    (b.harga*NEW.jumlah) AS sub_tot, b.unit_cost
    FROM makanan a,mst_menu b,regpatient c WHERE b.mid=NEW.mid AND a.idmak=NEW.idmak AND a.regpid=c.regpid;

    IF NOT FOUND THEN
      RAISE EXCEPTION 'ftaiud_makanan_d Trigger Error: No sufficient data';
    END IF;

    IF myrow.coaid IS NULL THEN
      RAISE EXCEPTION 'ftaiud_makanan_d Trigger Error: COAID INCOME NOT FOUND';
    END IF;

    IF TG_OP = 'UPDATE' THEN
      IF NEW.jumlah <> OLD.jumlah OR NEW.mid <> OLD.mid THEN
        UPDATE bill_patient_row SET coaid=myrow.coaid, numcount=NEW.jumlah,amount=myrow.sub_tot,description=myrow.nama, unit_cost = myrow.unit_cost
               ,modify_id=NEW.modify_id,modify_time=NOW()
        WHERE bphid=mybphid AND bill_id=NEW.mdid;
      END IF;
    ELSE
      INSERT INTO bill_patient_row (coaid,regpid,bphid,bill_id,doctor_id,amount,numcount,discount,description,modify_id,create_id,input_date,base_id, unit_cost)
      VALUES (myrow.coaid,myrow.regpid,mybphid,NEW.mdid,myrow.doc_id,myrow.sub_tot,NEW.jumlah,0,myrow.nama,NEW.modify_id,NEW.create_id,NOW(),NEW.mid, myrow.unit_cost);
    END IF;
  END IF;
  RETURN NEW;
END;