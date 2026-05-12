begin;
-- object recreation
DROP TRIGGER tfaid_bill_patient_payback ON public.bill_patient_payback;

CREATE TRIGGER tfaid_bill_patient_payback
  AFTER INSERT OR UPDATE OR DELETE 
  ON public.bill_patient_payback
  
FOR EACH ROW 
  EXECUTE PROCEDURE public.faid_bill_patient_payback();

rollback;

DECLARE
    coaid_float_bill INTEGER;
    coaid_dp INTEGER;
    myrow RECORD;
    mycoaid_cc INTEGER;
    myname VARCHAR;
    newgltid gl_trans.gltid%TYPE;
    harus_update BOOLEAN;

BEGIN
    IF TG_OP = 'DELETE' THEN
        IF OLD.pay_type = '2' THEN -- cuma untuk CC
            -- kalo sudah settlement, tidak bisa edit
            SELECT INTO myrow settled_amount, bpayid FROM bill_patient_payment WHERE bpayid = OLD.bpayid;
            IF myrow.settled_amount <> 0 THEN
                RAISE EXCEPTION 'DATA CC SUDAH ADA SETTLEMENT, TIDAK BISA DIHAPUS';
            END IF;

            DELETE FROM bill_patient_payment WHERE bpayid = myrow.bpayid;
        END IF;

        -- update
        -- UPDATE person SET deposit = (deposit + OLD.amount) WHERE pid = OLD.pid;
        -- S: TID: 209776
        IF OLD.deposit_type = 'paket' THEN
            UPDATE person SET deposit_paket = (deposit_paket + OLD.amount) WHERE pid = OLD.pid;
        ELSE
            UPDATE person SET deposit = (deposit + OLD.amount) WHERE pid = OLD.pid;
        END IF;
        -- E: TID: 209776

        -- reverse journal
        PERFORM reverse_journal(8, OLD.bppid);

        RETURN NULL;
    END IF;

    IF TG_OP = 'UPDATE' THEN
        -- cuma update status
        -- TID: 209776 [nambah kondisi AND OLD.deposit_type = NEW.deposit_type]
        IF (OLD.amount = NEW.amount AND OLD.deposit_type = NEW.deposit_type) THEN
            RETURN NEW;
        END IF;

        -- kalo sudah settlement, tidak bisa edit
        SELECT INTO myrow settled_amount, bpayid FROM bill_patient_payment WHERE bpayid = OLD.bpayid;

        IF myrow.settled_amount <> 0 THEN
            RAISE EXCEPTION 'DATA CC SUDAH ADA SETTLEMENT, TIDAK BISA DIEDIT';
        END IF;

        -- update payment
        -- UPDATE bill_patient_payment SET cc_number = NEW.cc_number, assurance_id = NEW.cc_id, batch_num = NEW.batch_num, auth_num = NEW.auth_num WHERE bpayid = myrow.bpayid;

        -- spy di skip di bawah
        harus_update := FALSE;

        -- S: TID: 209776
        IF (OLD.deposit_type <> NEW.deposit_type) THEN
            IF NEW.deposit_type = 'paket' THEN
                -- kalo diubah ke paket, balikin lagi deposit yang regular
                UPDATE person SET deposit = deposit + OLD.amount WHERE pid = OLD.pid;
            ELSE
                -- kalo ubah ke deposit biasa, balikin lagi deposit yang paket
                UPDATE person SET deposit_paket = deposit_paket + OLD.amount WHERE pid = OLD.pid;
            END IF;
        ELSE
            -- update
            -- UPDATE person SET deposit = (deposit - OLD.amount) WHERE pid = OLD.pid;
            -- S: TID: 209776
            IF OLD.deposit_type = 'paket' THEN
                UPDATE person SET deposit_paket = (deposit_paket + (OLD.amount - NEW.amount)) WHERE pid = OLD.pid;
            ELSE
                UPDATE person SET deposit = (deposit + (OLD.amount - NEW.amount)) WHERE pid = OLD.pid;
            END IF;
            -- E: TID: 209776
        END IF;
        -- E: TID: 209776

        -- del dltrans
        PERFORM reverse_journal(8, OLD.bppid);
    END IF;

    SELECT INTO coaid_float_bill a.coaid FROM gl_coa a, configs_rs b WHERE b.data = a.coacode AND b.confname = 'coacode_cash_refund_dp';

    IF NOT FOUND THEN
        SELECT INTO coaid_float_bill coaid FROM gl_coa WHERE default_account = 'BILLING_FLOAT';
        IF NOT FOUND THEN
            RAISE EXCEPTION 'trigger payback: COAID BILLING FLOAT NOT FOUND.';
        END IF;
    END IF;

    coaid_float_bill := NEW.coaid;

    SELECT INTO coaid_dp coaid FROM gl_coa WHERE default_account = 'DEPOSIT_PATIENT';
    IF NOT FOUND THEN
        RAISE EXCEPTION 'trigger payback: COAID PATIENT DOWN PAYMENT NOT FOUND.';
    END IF;

    -- transfer
    IF NEW.pay_type = '3' THEN
        coaid_float_bill := NEW.coaid;
    END IF;

    IF NEW.bpayid IS NOT NULL THEN -- credit card
        SELECT INTO myrow * FROM bill_patient_payment a WHERE a.bpayid = NEW.bpayid;
        IF myrow.pay_type = 8 THEN -- credit card
            -- cari coaid credit card
            SELECT INTO mycoaid_cc coaid FROM gl_coa a WHERE a.default_account = 'MY_CC_PAYMENT';
            IF NOT FOUND THEN
                RAISE EXCEPTION 'ERROR trigger: bill_patient_payback: Please set coaid credit card';
            END IF;

            -- ganti
            coaid_float_bill := mycoaid_cc;
        END IF;
    END IF;

    -- RAISE EXCEPTION 'test : %', 'Refund Down Payment, ID#' || 'PU' || LPAD(TO_CHAR(NEW.bppid, '0000000'), 8, '0');

    SELECT INTO myname get_name(NEW.pid);

    -- gl_trans
    INSERT INTO gl_trans (gttid, reff_id, trans_date, description, create_id, modify_id)
    VALUES (8, NEW.bppid, NEW.payback_date, 'Refund Down Payment, ID#' || 'PU' || LPAD(TO_CHAR(NEW.bppid, '0000000'), 8, '0') || ', PS: ' || myname, NEW.create_id, NEW.create_id);

    SELECT INTO newgltid CURRVAL('gl_trans_gltid_seq');

    -- Credit bill_float
    INSERT INTO gl_transdetail (gltid, coaid, debet, credit, detailnote, trans_date, create_id, modify_id, reff_id)
    VALUES (newgltid, coaid_float_bill, 0, NEW.amount, 'Refund Down Payment, ID#' || 'PU' || LPAD(TO_CHAR(NEW.bppid, '0000000'), 8, '0') || ', PS: ' || myname,
        NEW.payback_date, NEW.create_id, NEW.create_id, NEW.pid);

    -- debet dp
    INSERT INTO gl_transdetail (gltid, coaid, debet, credit, detailnote, trans_date, create_id, modify_id, reff_id)
    VALUES (newgltid, coaid_dp, NEW.amount, 0, 'Refund Down Payment, ID#' || 'PU' || LPAD(TO_CHAR(NEW.bppid, '0000000'), 8, '0') || ', PS: ' || myname,
        NEW.payback_date, NEW.create_id, NEW.create_id, NEW.pid);

    -- POST
    SELECT INTO myrow setup_value FROM global_setup WHERE setup_group = 'accounting' AND setup_name = 'auto_posting';
    IF myrow.setup_value = 't' THEN
        UPDATE gl_trans SET is_posted = 't' WHERE gltid = newgltid;
    END IF;

    RETURN NEW;
END;
