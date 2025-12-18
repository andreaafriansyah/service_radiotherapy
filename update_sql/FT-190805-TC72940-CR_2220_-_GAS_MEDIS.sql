INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
VALUES ('gudang_gas_medis', '79, 120', 'Kode Gudang Gas Medis', 'integer', 't', 7, 't');

INSERT INTO bill_patient_header 
(bphid, hdrname, tblname, fldname, txtfldname, is_req_doctor, is_req_class, sql_stdprice, sql_specialprice, is_show, txtgmtid, is_req_department, sql_specialprice_p, sql_stdprice_p, no_urut, is_include_askes)
VALUES 
(54, 'Biaya Pemakaian Gas Medis', 'transaksi_d', 'kode_tr', null, 'f', 'f', null, null, 'f', null, 'f', null, null, 54, 't');

ALTER TABLE transaksi_d 
ADD COLUMN dosis_gas NUMERIC(14, 2) DEFAULT 0;

ALTER TABLE transaksi_d_backup
ADD COLUMN dosis_gas NUMERIC(14, 2) DEFAULT 0;
