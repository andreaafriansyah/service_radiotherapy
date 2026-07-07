begin;
INSERT INTO configs_rs ("confname", "data", "description", "data_type", "is_editable", "cgid", "is_show", "tipe_config")
VALUES 
  (E'insurance_mandatory_for_icd10', E'1381,1563', E'Penjamin yang mewajibkan menginput ICD 10 (diagnosa keluar( pada resume medis', NULL, True, 4, True, NULL);
end;
