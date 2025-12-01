--------------- SQL ---------------



-- Create a temporary table

CREATE LOCAL TEMPORARY TABLE laboratory_order_chem_detail_for_backup0wsrxp (
  lodid INTEGER,
  locid INTEGER,
  lpid INTEGER,
  result TEXT,
  result_note TEXT,
  status VARCHAR(32),
  history TEXT,
  modify_id INTEGER,
  modify_time TIMESTAMP WITH TIME ZONE,
  create_id INTEGER,
  create_time TIMESTAMP WITH TIME ZONE,
  subdata TEXT,
  harga_rujukan NUMERIC(14,2),
  is_billed BOOLEAN,
  is_mcu BOOLEAN,
  is_printable BOOLEAN,
  lab_prov VARCHAR(10),
  nnormal_sub TEXT,
  nnormal TEXT,
  is_cito BOOLEAN,
  group_deases TEXT,
  is_result BOOLEAN,
  is_bill BOOLEAN,
  lpid_parent BIGINT,
  is_draft BOOLEAN,
  mpaid INTEGER,
  kode_supp VARCHAR(4),
  persentase_pengurang_tarif NUMERIC(14,2),
  no_urut SMALLINT,
  subkode_supp CHAR(500),
  lgdid INTEGER,
  metode TEXT,
  id_parent INTEGER,
  is_deplo BOOLEAN,
  note_nnormal TEXT,
  use_equip INTEGER,
  jenis_parasit INTEGER,
  mapid INTEGER,
  ppid INTEGER,
  delete_id INTEGER,
  delete_time TIMESTAMP WITHOUT TIME ZONE,
  delete_desc VARCHAR,
  ssid INTEGER,
  scmid INTEGER,
  flag VARCHAR,
  specimen_ss_id VARCHAR
) ;

-- Copy the source table's data to the temporary table

INSERT INTO laboratory_order_chem_detail_for_backup0wsrxp (lodid, locid, lpid, result, result_note, status, history, modify_id, modify_time, create_id, create_time, subdata, harga_rujukan, is_billed, is_mcu, is_printable, lab_prov, nnormal_sub, nnormal, is_cito, group_deases, is_result, is_bill, lpid_parent, is_draft, mpaid, kode_supp, persentase_pengurang_tarif, no_urut, subkode_supp, lgdid, metode, id_parent, is_deplo, note_nnormal, use_equip, jenis_parasit, mapid, ppid, delete_id, delete_time, delete_desc, ssid, scmid, flag, specimen_ss_id)
SELECT lodid, locid, lpid, result, result_note, status, history, modify_id, modify_time, create_id, create_time, subdata, harga_rujukan, is_billed, is_mcu, is_printable, lab_prov, nnormal_sub, nnormal, is_cito, group_deases, is_result, is_bill, lpid_parent, is_draft, mpaid, kode_supp, persentase_pengurang_tarif, no_urut, subkode_supp, lgdid, metode, id_parent, is_deplo, note_nnormal, use_equip, jenis_parasit, mapid, ppid, delete_id, delete_time, delete_desc, ssid, scmid, flag, specimen_ss_id FROM public.laboratory_order_chem_detail_for_backup;

-- Drop the source table

DROP TABLE public.laboratory_order_chem_detail_for_backup;

-- Create the destination table

CREATE TABLE public.laboratory_order_chem_detail_for_backup (
  lodid SERIAL NOT NULL,
  locid INTEGER NOT NULL,
  lpid INTEGER NOT NULL,
  result TEXT,
  result_note TEXT,
  status VARCHAR(32),
  history TEXT,
  modify_id INTEGER,
  modify_time TIMESTAMP WITH TIME ZONE DEFAULT now() NOT NULL,
  create_id INTEGER,
  create_time TIMESTAMP WITH TIME ZONE DEFAULT now() NOT NULL,
  subdata TEXT,
  harga_rujukan NUMERIC(14,2) DEFAULT 0,
  is_billed BOOLEAN DEFAULT false,
  is_mcu BOOLEAN DEFAULT false,
  is_printable BOOLEAN DEFAULT true,
  lab_prov VARCHAR(10),
  nnormal_sub TEXT,
  nnormal TEXT,
  is_cito BOOLEAN DEFAULT false NOT NULL,
  group_deases TEXT,
  is_result BOOLEAN DEFAULT false,
  is_bill BOOLEAN DEFAULT false,
  lpid_parent BIGINT,
  is_draft BOOLEAN DEFAULT false,
  mpaid INTEGER,
  kode_supp VARCHAR(4),
  persentase_pengurang_tarif NUMERIC(14,2),
  no_urut SMALLINT,
  subkode_supp CHAR(500),
  lgdid INTEGER,
  metode TEXT,
  id_parent INTEGER,
  is_deplo BOOLEAN,
  note_nnormal TEXT,
  use_equip INTEGER,
  jenis_parasit INTEGER,
  mapid INTEGER,
  ppid INTEGER,
  ssid INTEGER,
  scmid INTEGER,
  flag VARCHAR,
  specimen_ss_id VARCHAR,
  delete_id INTEGER,
  delete_time TIMESTAMP WITHOUT TIME ZONE,
  delete_desc VARCHAR
) 
WITH (oids = false);

COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.is_billed
IS 'ini untuk confirmasi, beda dengan is_bill';

COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.is_cito
IS 'cito yang harus dipakai, bukan di lab_order_chem';

COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.is_bill
IS 'true = masuk ke tagihan pasien';

COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.mpaid
IS 'id key dari table mcu_pasien';

COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.kode_supp
IS 'kode supp asal rujukan';

COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.no_urut
IS 'Penting: untuk mengetahui hubungan antara parent dan child dari laboratorium order parameter';

COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.subkode_supp
IS 'menyimpan data kode supplier atau kode tempat lab rujukan';

COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.note_nnormal
IS 'keterangan dari nilai normal';

COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.use_equip
IS 'Khusus Pemeriksaan Malaria
1 = MIKROSKOP
2 = RDT';

COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.jenis_parasit
IS 'Khusus Pemeriksaan Malaria
1 = PF
2 = PV
3 = PM
4 = PO
5 = MIX';

COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.ssid
IS 'SNOMED CT Speciment (kebutuhan satusehat)';

COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.scmid
IS 'SNOMED CT Collect Method (kebutuhan satusehat)';

COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.flag
IS 'HL7 Interpretation (kebutuhan satusehat)';

COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.specimen_ss_id
IS 'flaging specimen id (kebutuhan satusehat)
reference dari lodid + ''-S''';

SELECT setval('public.laboratory_order_chem_detail_for_backup_lodid_seq', 2, false);


-- Copy the temporary table's data to the destination table

INSERT INTO public.laboratory_order_chem_detail_for_backup (lodid, locid, lpid, result, result_note, status, history, modify_id, modify_time, create_id, create_time, subdata, harga_rujukan, is_billed, is_mcu, is_printable, lab_prov, nnormal_sub, nnormal, is_cito, group_deases, is_result, is_bill, lpid_parent, is_draft, mpaid, kode_supp, persentase_pengurang_tarif, no_urut, subkode_supp, lgdid, metode, id_parent, is_deplo, note_nnormal, use_equip, jenis_parasit, mapid, ppid, ssid, scmid, flag, specimen_ss_id, delete_id, delete_time, delete_desc)
SELECT lodid, locid, lpid, result, result_note, status, history, modify_id, modify_time, create_id, create_time, subdata, harga_rujukan, is_billed, is_mcu, is_printable, lab_prov, nnormal_sub, nnormal, is_cito, group_deases, is_result, is_bill, lpid_parent, is_draft, mpaid, kode_supp, persentase_pengurang_tarif, no_urut, subkode_supp, lgdid, metode, id_parent, is_deplo, note_nnormal, use_equip, jenis_parasit, mapid, ppid, ssid, scmid, flag, specimen_ss_id, delete_id, delete_time, delete_desc FROM laboratory_order_chem_detail_for_backup0wsrxp;