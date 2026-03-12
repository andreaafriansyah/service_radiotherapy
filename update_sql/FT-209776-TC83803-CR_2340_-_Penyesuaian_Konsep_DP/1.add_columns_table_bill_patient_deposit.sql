begin;
ALTER TABLE public.bill_patient_deposit
  ADD COLUMN deposit_type INTEGER DEFAULT 1;

COMMENT ON COLUMN public.bill_patient_deposit.deposit_type
IS '1. Non Paket
2. Paket';
end;

begin;
ALTER TABLE public.bill_patient_deposit_backup
  ADD COLUMN deposit_type INTEGER DEFAULT 1;

COMMENT ON COLUMN public.bill_patient_deposit_backup.deposit_type
IS '1. Non Paket
2. Paket';
end;

-- re index


-- Create a temporary table

CREATE LOCAL TEMPORARY TABLE bill_patient_deposit_backup0qnila (
  bpdid INTEGER,
  coaid INTEGER,
  amount NUMERIC(14,2),
  deposit_date TIMESTAMP WITHOUT TIME ZONE,
  description VARCHAR(250),
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE,
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE,
  pid INTEGER,
  is_taken BOOLEAN,
  gmtid INTEGER,
  cc_number VARCHAR,
  cc_id INTEGER,
  is_acc_done BOOLEAN,
  batch_num VARCHAR(32),
  auth_num VARCHAR(32),
  is_notall BOOLEAN,
  cc_status CHAR(1),
  pay_type INTEGER,
  transfer_from VARCHAR(256),
  account_no VARCHAR(256),
  an VARCHAR(256),
  id_setor INTEGER,
  delete_id INTEGER,
  delete_time TIMESTAMP WITHOUT TIME ZONE,
  deposit_type INTEGER
) ;

-- Copy the source table's data to the temporary table

INSERT INTO bill_patient_deposit_backup0qnila (bpdid, coaid, amount, deposit_date, description, modify_id, modify_time, create_id, create_time, pid, is_taken, gmtid, cc_number, cc_id, is_acc_done, batch_num, auth_num, is_notall, cc_status, pay_type, transfer_from, account_no, an, id_setor, delete_id, delete_time, deposit_type)
SELECT bpdid, coaid, amount, deposit_date, description, modify_id, modify_time, create_id, create_time, pid, is_taken, gmtid, cc_number, cc_id, is_acc_done, batch_num, auth_num, is_notall, cc_status, pay_type, transfer_from, account_no, an, id_setor, delete_id, delete_time, deposit_type FROM public.bill_patient_deposit_backup;

-- Drop the source table

DROP TABLE public.bill_patient_deposit_backup;

-- Create the destination table

CREATE TABLE public.bill_patient_deposit_backup (
  bpdid INTEGER,
  coaid INTEGER,
  amount NUMERIC(14,2) DEFAULT 0 NOT NULL,
  deposit_date TIMESTAMP WITHOUT TIME ZONE DEFAULT now() NOT NULL,
  description VARCHAR(250),
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  pid INTEGER NOT NULL,
  is_taken BOOLEAN DEFAULT false NOT NULL,
  gmtid INTEGER,
  cc_number VARCHAR,
  cc_id INTEGER,
  is_acc_done BOOLEAN DEFAULT false NOT NULL,
  batch_num VARCHAR(32),
  auth_num VARCHAR(32),
  is_notall BOOLEAN DEFAULT false,
  cc_status CHAR(1),
  pay_type INTEGER DEFAULT 1,
  transfer_from VARCHAR(256),
  account_no VARCHAR(256),
  an VARCHAR(256),
  id_setor INTEGER,
  deposit_type INTEGER DEFAULT 1,
  delete_id INTEGER,
  delete_time TIMESTAMP WITHOUT TIME ZONE
) 
WITH (oids = false);

COMMENT ON COLUMN public.bill_patient_deposit_backup.cc_status
IS '1 = Credit
2 = Debet
3 = VISA BCA';

COMMENT ON COLUMN public.bill_patient_deposit_backup.pay_type
IS '1 = Cash
2 = Credit Card
3 = Transfer';

COMMENT ON COLUMN public.bill_patient_deposit_backup.id_setor
IS 'gltid setoran kasir';

COMMENT ON COLUMN public.bill_patient_deposit_backup.deposit_type
IS '1. Non Paket
2. Paket';

-- Copy the temporary table's data to the destination table

INSERT INTO public.bill_patient_deposit_backup (bpdid, coaid, amount, deposit_date, description, modify_id, modify_time, create_id, create_time, pid, is_taken, gmtid, cc_number, cc_id, is_acc_done, batch_num, auth_num, is_notall, cc_status, pay_type, transfer_from, account_no, an, id_setor, deposit_type, delete_id, delete_time)
SELECT bpdid, coaid, amount, deposit_date, description, modify_id, modify_time, create_id, create_time, pid, is_taken, gmtid, cc_number, cc_id, is_acc_done, batch_num, auth_num, is_notall, cc_status, pay_type, transfer_from, account_no, an, id_setor, deposit_type, delete_id, delete_time FROM bill_patient_deposit_backup0qnila;

