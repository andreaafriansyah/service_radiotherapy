DECLARE
    myrow RECORD;
    newgltid gl_trans.gltid%TYPE;
    coaid_bill INTEGER;
    coaid_deposit INTEGER;
    mydesc TEXT;
    harus_update BOOLEAN;
    myname VARCHAR;
    myrm VARCHAR;
BEGIN
    harus_update := TRUE;

    IF TG_OP = 'DELETE' THEN

        IF OLD.pay_type = 2 THEN -- cuma untuk CC
            -- bisi ada del
            SELECT INTO myrow settled_amount, bpayid
            FROM bill_patient_payment
            WHERE (CASE WHEN COALESCE(gmtid, 0) > 0 THEN gmtid = OLD.bpdid ELSE (amount = OLD.amount AND cc_number = OLD.cc_number AND assurance_id = OLD.cc_id
                    AND batch_num = OLD.batch_num AND auth_num = OLD.auth_num AND (create_time - OLD.create_time) BETWEEN '0 seconds'::INTERVAL AND '300 seconds'::INTERVAL) END);

            IF myrow.settled_amount <> 0 THEN
                RAISE EXCEPTION 'DATA CC SUDAH ADA SETTLEMENT, TIDAK BISA DIHAPUS';
            END IF;

            DELETE FROM bill_patient_payment WHERE bpayid = myrow.bpayid;
        END IF;

        -- update
        -- UPDATE person SET deposit = (deposit - OLD.amount) WHERE pid = OLD.pid;
        -- S: TID: 209776
        IF OLD.deposit_type = '2' THEN -- deposit paket
            UPDATE person SET deposit_paket = (deposit_paket - OLD.amount) WHERE pid = OLD.pid;
        ELSE
            UPDATE person SET deposit = (deposit - OLD.amount) WHERE pid = OLD.pid;
        END IF;
        -- E: TID: 209776

        -- del dltrans
        PERFORM reverse_journal(18, OLD.bpdid);

        RETURN NULL;
    END IF;

    IF TG_OP = 'UPDATE' THEN
        -- cuma update status
        -- IF (OLD.amount = NEW.amount AND COALESCE(OLD.cc_number, '') = COALESCE(NEW.cc_number, '')
            -- AND COALESCE(OLD.cc_id, -1) = COALESCE(NEW.cc_id, -1) AND COALESCE(OLD.batch_num, '') = COALESCE(NEW.batch_num, '')
            -- AND COALESCE(OLD.auth_num, '') = COALESCE(NEW.auth_num, '')) THEN

        -- TID: 209776 [nambah kondisi AND OLD.deposit_type = NEW.deposit_type]
        IF (OLD.amount = NEW.amount AND COALESCE(OLD.cc_number, '') = COALESCE(NEW.cc_number, '')
            AND COALESCE(OLD.cc_id, 0) = COALESCE(NEW.cc_id, 0) AND COALESCE(OLD.batch_num, '') = COALESCE(NEW.batch_num, '')
            AND COALESCE(OLD.auth_num, '') = COALESCE(NEW.auth_num, '') AND OLD.deposit_type = NEW.deposit_type) THEN
            RETURN NEW;
        END IF;

        -- kalo sudah settlement, tidak bisa edit
        SELECT INTO myrow settled_amount, bpayid
        FROM bill_patient_payment
        WHERE (CASE WHEN COALESCE(gmtid, 0) > 0 THEN gmtid = OLD.bpdid ELSE (amount = OLD.amount AND cc_number = OLD.cc_number AND assurance_id = OLD.cc_id
                AND batch_num = OLD.batch_num AND auth_num = OLD.auth_num AND (create_time - OLD.create_time) BETWEEN '0 seconds'::INTERVAL AND '300 seconds'::INTERVAL) END);

        IF myrow.settled_amount <> 0 THEN
            RAISE EXCEPTION 'DATA CC SUDAH ADA SETTLEMENT, TIDAK BISA DIEDIT';
        END IF;

        -- update payment
        UPDATE bill_patient_payment SET cc_number = NEW.cc_number, assurance_id = NEW.cc_id, batch_num = NEW.batch_num, auth_num = NEW.auth_num WHERE bpayid = myrow.bpayid;

        -- spy di skip di bawah
        harus_update := FALSE;

        -- S: TID: 209776
        -- kalo ada perubahan dari deposit_type nya
        IF OLD.deposit_type <> NEW.deposit_type THEN
            IF NEW.deposit_type = 2 THEN
                -- kalo diubah ke paket, kurangin deposit yang biasa
                UPDATE person SET deposit = deposit - OLD.amount WHERE pid = OLD.pid;
            ELSE
                -- kalo ubah ke deposit biasa, maka kurangin paket nya
                UPDATE person SET deposit_paket = deposit_paket - OLD.amount WHERE pid = OLD.pid;
            END IF;
        ELSE
            -- update
            -- UPDATE person SET deposit = (deposit - OLD.amount) WHERE pid = OLD.pid;
            IF NEW.deposit_type = '2' THEN -- deposit paket
                UPDATE person SET deposit_paket = (deposit_paket - OLD.amount) WHERE pid = OLD.pid;
            ELSE
                UPDATE person SET deposit = (deposit - OLD.amount) WHERE pid = OLD.pid;
            END IF;
        END IF;
        -- E: TID: 209776

        -- del dltrans
        PERFORM reverse_journal(18, OLD.bpdid);
    END IF;

    IF NEW.amount IS NULL OR NEW.amount <= 0 THEN
        RAISE EXCEPTION 'invalid amount.';
    END IF;

    IF NEW.cc_id IS NOT NULL THEN
        IF NEW.cc_number IS NULL THEN
            RAISE EXCEPTION 'Tidak ada nomor kartu kredit';
        END IF;
    END IF;

    -- UPDATE person SET deposit = (deposit + NEW.amount) WHERE pid = NEW.pid;
    -- S: TID: 209776
    IF NEW.deposit_type = '2' THEN -- deposit paket
        UPDATE person SET deposit_paket = (deposit_paket + NEW.amount) WHERE pid = NEW.pid;
    ELSE
        UPDATE person SET deposit = (deposit + NEW.amount) WHERE pid = NEW.pid;
    END IF;
    -- E: TID: 209776
    

    SELECT INTO coaid_bill coaid FROM gl_coa WHERE default_account = 'BILLING_FLOAT';
    IF NOT FOUND THEN
        RAISE EXCEPTION 'trigger patient_deposit: COAID BILL Tidak ditemukan';
    END IF;

    SELECT INTO coaid_deposit coaid FROM gl_coa WHERE default_account = 'DEPOSIT_PATIENT';
    IF NOT FOUND THEN
        RAISE EXCEPTION 'trigger patient_deposit: COAID DEPOSIT PATIENT Tidak ditemukan';
    END IF;

    IF NEW.pay_type = 1 THEN
        mydesc := 'Cash';
    ELSIF NEW.pay_type = 2 THEN
        mydesc := 'Credit Card #' || NEW.cc_number;

        SELECT INTO coaid_bill coaid FROM gl_coa WHERE default_account = 'MY_CC_PAYMENT';
        IF NOT FOUND THEN
            RAISE EXCEPTION 'trigger patient_deposit: COAID BILL CC Tidak ditemukan';
        END IF;

        IF harus_update = TRUE THEN
            -- INSERT KE PAYMENT
            INSERT INTO bill_patient_payment (amount, pay_date, pay_type, cc_number, assurance_id, create_id, modify_id, batch_num, auth_num, description, gmtid)
            VALUES (NEW.amount, NEW.deposit_date, 9, NEW.cc_number, NEW.cc_id, NEW.create_id, NEW.modify_id, NEW.batch_num, NEW.auth_num, NEW.description, NEW.bpdid);
        END IF;
    ELSE -- TRANSFER
        mydesc := 'Transfer #' || NEW.account_no;
        coaid_bill := NEW.coaid;
    END IF;

    SELECT INTO myname get_name(NEW.pid);
        
    SELECT INTO myrm format_rm(NEW.pid);
    -- INSERT GL
    INSERT INTO gl_trans (reff_id, gttid, description, trans_date, is_posted, modify_id, create_id)
    VALUES (NEW.bpdid, 18, 'Patient Deposit Payment By ' || mydesc || ', Number:' || NEW.bpdid || ', PS: '||'['||myrm||'] '|| myname, NEW.deposit_date, 'f', NEW.modify_id, NEW.create_id);

    SELECT INTO newgltid CURRVAL('gl_trans_gltid_seq');

    INSERT INTO gl_transdetail (reff_id, gltid, coaid, trans_date, modify_id, create_id, debet, credit, detailnote)
    VALUES (NEW.pid, newgltid, coaid_bill, NEW.deposit_date, new.modify_id, NEW.create_id, NEW.amount, 0, 'Patient Deposit Payment By ' || mydesc || ', Number:' || NEW.bpdid || ', PS: ' ||'['||myrm||'] '||  myname);
    INSERT INTO gl_transdetail (reff_id, gltid, coaid, trans_date, modify_id, create_id, debet, credit, detailnote)
    VALUES (NEW.pid, newgltid, coaid_deposit, NEW.deposit_date, new.modify_id, NEW.create_id, 0, NEW.amount, 'Patient Deposit Payment By ' || mydesc || ', Number:' || NEW.bpdid || ', PS: '||'['||myrm||'] '|| myname);

    -- POST
    SELECT INTO myrow setup_value FROM global_setup WHERE setup_group = 'accounting' AND setup_name = 'auto_posting';
    IF myrow.setup_value = 't' THEN
        UPDATE gl_trans SET is_posted = 't' WHERE gltid = newgltid;
    END IF;

    RETURN NEW;
END;
