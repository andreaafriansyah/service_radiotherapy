-- FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] START
-- Config untuk fitur batal final dokumen medis pada tab Document (patient_notes)
INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
SELECT 'enable_batal_final_document', 't', 'Enable batal final document (t/f)', 'string (t/f)', 't', 4, 't'
WHERE NOT EXISTS (SELECT 1 FROM configs_rs WHERE confname = 'enable_batal_final_document');

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
SELECT 'pid_batal_final_document', '1', 'PID user yang berhak melakukan batal final document, pisahkan dengan koma (ex: 1,-32,-33)', 'varchar (ex: 1,-32,-33)', 't', 4, 't'
WHERE NOT EXISTS (SELECT 1 FROM configs_rs WHERE confname = 'pid_batal_final_document');
-- FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] END
