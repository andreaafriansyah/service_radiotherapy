ALTER TABLE public.bill_patient_payback
  ADD COLUMN nama_penerima VARCHAR;

COMMENT ON COLUMN public.bill_patient_payback.nama_penerima
IS 'freetext orang yang menerima pengembalian DP';

ALTER TABLE public.bill_patient_payback_backup
  ADD COLUMN nama_penerima VARCHAR;

COMMENT ON COLUMN public.bill_patient_payback_backup.nama_penerima
IS 'freetext orang yang menerima pengembalian DP';

/* DI BAWAH INI REINDEX, DIPASTIKAN DB 11 DAN DB PROD NYA SAMA KARENA KONSEP REINDEX BIKIN ULANG TABLE */
/* KALO MAU AMAN RE INDEX MANUAL LANGSUNG UNTUK YANG PROD NYA JANGAN RUNNING QUERY INI */

-- Create a temporary table

CREATE LOCAL TEMPORARY TABLE bill_patient_payback_backup0stwhe (
  bppid INTEGER,
  pid INTEGER,
  payback_date TIMESTAMP WITHOUT TIME ZONE,
  payback_by INTEGER,
  amount NUMERIC(14,2),
  ket TEXT,
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE,
  is_acc_done BOOLEAN,
  bpayid INTEGER,
  coaid INTEGER,
  transfer_form VARCHAR(256),
  account_no VARCHAR(256),
  an VARCHAR(256),
  pay_type CHAR(1),
  cc_status CHAR(1),
  id_setor INTEGER,
  deposit_type VARCHAR(10),
  delete_id INTEGER,
  delete_time TIMESTAMP WITHOUT TIME ZONE,
  nama_penerima VARCHAR
) ;

-- Copy the source table's data to the temporary table

INSERT INTO bill_patient_payback_backup0stwhe (bppid, pid, payback_date, payback_by, amount, ket, create_id, create_time, is_acc_done, bpayid, coaid, transfer_form, account_no, an, pay_type, cc_status, id_setor, deposit_type, delete_id, delete_time, nama_penerima)
SELECT bppid, pid, payback_date, payback_by, amount, ket, create_id, create_time, is_acc_done, bpayid, coaid, transfer_form, account_no, an, pay_type, cc_status, id_setor, deposit_type, delete_id, delete_time, nama_penerima FROM public.bill_patient_payback_backup;

-- Drop the source table

DROP TABLE public.bill_patient_payback_backup;

-- Create the destination table

CREATE TABLE public.bill_patient_payback_backup (
  bppid INTEGER,
  pid INTEGER NOT NULL,
  payback_date TIMESTAMP WITHOUT TIME ZONE DEFAULT now() NOT NULL,
  payback_by INTEGER NOT NULL,
  amount NUMERIC(14,2) DEFAULT 0 NOT NULL,
  ket TEXT,
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  is_acc_done BOOLEAN DEFAULT false NOT NULL,
  bpayid INTEGER,
  coaid INTEGER,
  transfer_form VARCHAR(256),
  account_no VARCHAR(256),
  an VARCHAR(256),
  pay_type CHAR(1) DEFAULT 1,
  cc_status CHAR(1),
  id_setor INTEGER,
  deposit_type VARCHAR(10) DEFAULT 'regular'::character varying,
  nama_penerima VARCHAR,
  delete_id INTEGER,
  delete_time TIMESTAMP WITHOUT TIME ZONE
)
WITH (oids = false);

COMMENT ON COLUMN public.bill_patient_payback_backup.pay_type
IS '1 = cash
2 = credit
3 = transfer';

COMMENT ON COLUMN public.bill_patient_payback_backup.cc_status
IS '1 = credit
2 = debet
3 = bca card';

COMMENT ON COLUMN public.bill_patient_payback_backup.id_setor
IS 'gltid setoran kasir';

COMMENT ON COLUMN public.bill_patient_payback_backup.nama_penerima
IS 'freetext orang yang menerima pengembalian DP';

-- Copy the temporary table's data to the destination table

INSERT INTO public.bill_patient_payback_backup (bppid, pid, payback_date, payback_by, amount, ket, create_id, create_time, is_acc_done, bpayid, coaid, transfer_form, account_no, an, pay_type, cc_status, id_setor, deposit_type, nama_penerima, delete_id, delete_time)
SELECT bppid, pid, payback_date, payback_by, amount, ket, create_id, create_time, is_acc_done, bpayid, coaid, transfer_form, account_no, an, pay_type, cc_status, id_setor, deposit_type, nama_penerima, delete_id, delete_time FROM bill_patient_payback_backup0stwhe;

