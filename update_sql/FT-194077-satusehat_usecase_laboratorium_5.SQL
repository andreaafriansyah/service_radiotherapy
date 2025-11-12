--------------- SQL ---------------



-- Create a temporary table

CREATE LOCAL TEMPORARY TABLE laboratory_order_chem_for_backup0ggsuq (
  locid INTEGER,
  regpid INTEGER,
  doctor_id INTEGER,
  tester_id INTEGER,
  order_date TIMESTAMP WITH TIME ZONE,
  order_note TEXT,
  finish_date TIMESTAMP WITH TIME ZONE,
  finish_note TEXT,
  status VARCHAR(32),
  history TEXT,
  modify_id INTEGER,
  modify_time TIMESTAMP WITH TIME ZONE,
  create_id INTEGER,
  create_time TIMESTAMP WITH TIME ZONE,
  hcid INTEGER,
  is_billed BOOLEAN,
  is_finished BOOLEAN,
  is_valid BOOLEAN,
  diag_klinik TEXT,
  lprov INTEGER,
  blood_no VARCHAR(32),
  urine_no VARCHAR(32),
  stool_no VARCHAR(32),
  bodyfluid_no VARCHAR(32),
  specimen_time VARCHAR(32),
  specimen_id INTEGER,
  specimen_date TIMESTAMP(0) WITH TIME ZONE,
  verify_time TIMESTAMP(0) WITH TIME ZONE,
  verify_id INTEGER,
  valid_by INTEGER,
  valid_date TIMESTAMP(0) WITH TIME ZONE,
  mpaid INTEGER,
  sampling_date TIMESTAMP(0) WITH TIME ZONE,
  perawat_id INTEGER,
  no_lab VARCHAR,
  confirmation_time TIMESTAMP WITHOUT TIME ZONE,
  konfirm_id INTEGER,
  tgl_konfirm TIMESTAMP(0) WITHOUT TIME ZONE,
  is_send_wa INTEGER,
  diterima_date TIMESTAMP(0) WITH TIME ZONE,
  issued_date TIMESTAMP(0) WITH TIME ZONE,
  efektif_date TIMESTAMP(0) WITH TIME ZONE,
  delete_id INTEGER,
  delete_time TIMESTAMP WITH TIME ZONE,
  delete_desc VARCHAR,
  type_conclusion VARCHAR,
  hl7_category VARCHAR
) ;

-- Copy the source table's data to the temporary table

INSERT INTO laboratory_order_chem_for_backup0ggsuq (locid, regpid, doctor_id, tester_id, order_date, order_note, finish_date, finish_note, status, history, modify_id, modify_time, create_id, create_time, hcid, is_billed, is_finished, is_valid, diag_klinik, lprov, blood_no, urine_no, stool_no, bodyfluid_no, specimen_time, specimen_id, specimen_date, verify_time, verify_id, valid_by, valid_date, mpaid, sampling_date, perawat_id, no_lab, confirmation_time, konfirm_id, tgl_konfirm, is_send_wa, diterima_date, issued_date, efektif_date, delete_id, delete_time, delete_desc, type_conclusion, hl7_category)
SELECT locid, regpid, doctor_id, tester_id, order_date, order_note, finish_date, finish_note, status, history, modify_id, modify_time, create_id, create_time, hcid, is_billed, is_finished, is_valid, diag_klinik, lprov, blood_no, urine_no, stool_no, bodyfluid_no, specimen_time, specimen_id, specimen_date, verify_time, verify_id, valid_by, valid_date, mpaid, sampling_date, perawat_id, no_lab, confirmation_time, konfirm_id, tgl_konfirm, is_send_wa, diterima_date, issued_date, efektif_date, delete_id, delete_time, delete_desc, type_conclusion, hl7_category FROM public.laboratory_order_chem_for_backup;

-- Drop the source table

DROP TABLE public.laboratory_order_chem_for_backup;

-- Create the destination table

CREATE TABLE public.laboratory_order_chem_for_backup (
  locid SERIAL NOT NULL,
  regpid INTEGER NOT NULL,
  doctor_id INTEGER,
  tester_id INTEGER,
  order_date TIMESTAMP WITH TIME ZONE DEFAULT now() NOT NULL,
  order_note TEXT,
  finish_date TIMESTAMP WITH TIME ZONE,
  finish_note TEXT,
  status VARCHAR(32),
  history TEXT,
  modify_id INTEGER,
  modify_time TIMESTAMP WITH TIME ZONE DEFAULT now() NOT NULL,
  create_id INTEGER,
  create_time TIMESTAMP WITH TIME ZONE DEFAULT now() NOT NULL,
  hcid INTEGER,
  is_billed BOOLEAN DEFAULT false,
  is_finished BOOLEAN DEFAULT false,
  is_valid BOOLEAN DEFAULT false,
  diag_klinik TEXT,
  lprov INTEGER,
  blood_no VARCHAR(32),
  urine_no VARCHAR(32),
  stool_no VARCHAR(32),
  bodyfluid_no VARCHAR(32),
  specimen_time VARCHAR(32),
  specimen_id INTEGER,
  specimen_date TIMESTAMP(0) WITH TIME ZONE DEFAULT now(),
  verify_time TIMESTAMP(0) WITH TIME ZONE DEFAULT now(),
  verify_id INTEGER,
  valid_by INTEGER,
  valid_date TIMESTAMP(0) WITH TIME ZONE DEFAULT now(),
  mpaid INTEGER,
  sampling_date TIMESTAMP(0) WITH TIME ZONE,
  perawat_id INTEGER,
  no_lab VARCHAR,
  confirmation_time TIMESTAMP WITHOUT TIME ZONE,
  konfirm_id INTEGER,
  tgl_konfirm TIMESTAMP(0) WITHOUT TIME ZONE,
  is_send_wa INTEGER,
  diterima_date TIMESTAMP(0) WITH TIME ZONE,
  issued_date TIMESTAMP(0) WITH TIME ZONE,
  efektif_date TIMESTAMP(0) WITH TIME ZONE,
  type_conclusion VARCHAR,
  hl7_category VARCHAR,
  delete_id INTEGER,
  delete_time TIMESTAMP WITH TIME ZONE,
  delete_desc VARCHAR
) 
WITH (oids = false);

COMMENT ON COLUMN public.laboratory_order_chem_for_backup.type_conclusion
IS 'value: snomed-ct, loinc, hl7, text';

COMMENT ON COLUMN public.laboratory_order_chem_for_backup.hl7_category
IS 'kategori hl7 (untuk kebutuhan satusehat)';

SELECT setval('public.laboratory_order_chem_for_backup_locid_seq', 2, false);


-- Copy the temporary table's data to the destination table

INSERT INTO public.laboratory_order_chem_for_backup (locid, regpid, doctor_id, tester_id, order_date, order_note, finish_date, finish_note, status, history, modify_id, modify_time, create_id, create_time, hcid, is_billed, is_finished, is_valid, diag_klinik, lprov, blood_no, urine_no, stool_no, bodyfluid_no, specimen_time, specimen_id, specimen_date, verify_time, verify_id, valid_by, valid_date, mpaid, sampling_date, perawat_id, no_lab, confirmation_time, konfirm_id, tgl_konfirm, is_send_wa, diterima_date, issued_date, efektif_date, type_conclusion, hl7_category, delete_id, delete_time, delete_desc)
SELECT locid, regpid, doctor_id, tester_id, order_date, order_note, finish_date, finish_note, status, history, modify_id, modify_time, create_id, create_time, hcid, is_billed, is_finished, is_valid, diag_klinik, lprov, blood_no, urine_no, stool_no, bodyfluid_no, specimen_time, specimen_id, specimen_date, verify_time, verify_id, valid_by, valid_date, mpaid, sampling_date, perawat_id, no_lab, confirmation_time, konfirm_id, tgl_konfirm, is_send_wa, diterima_date, issued_date, efektif_date, type_conclusion, hl7_category, delete_id, delete_time, delete_desc FROM laboratory_order_chem_for_backup0ggsuq;
