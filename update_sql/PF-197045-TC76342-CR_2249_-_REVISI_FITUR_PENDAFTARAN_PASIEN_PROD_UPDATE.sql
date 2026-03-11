INSERT INTO configs_rs 
(confname, data, description, data_type, is_editable, cgid, is_show, tipe_config)
VALUES
('pendaftaran_dan_tpa', 'f', 'pendaftaran_dan_tpa', 'varchar', TRUE, 4, TRUE, NULL);

select * from configs_rs a where a.confname = 'pendaftaran_dan_tpa'