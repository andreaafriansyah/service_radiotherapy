ALTER TABLE public.regpatient ADD status_modify_time timestamp NULL;

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show, tipe_config)
VALUES('use_konsep_blocking_encounter', 'f', 'Gunakan Konsep Blocking Encounter pada user Dokter', 'boolean', true, 4, true, NULL);
