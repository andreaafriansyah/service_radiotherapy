CREATE TABLE public.rl_type_mapping(
	rtmid serial4 NOT NULL,
	type_name varchar NOT NULL,
	CONSTRAINT rl_type_mapping_pkey PRIMARY KEY (rtmid)
);
COMMENT ON TABLE public.rl_type_mapping IS 'type mapping RL 6.3';

INSERT INTO rl_type_mapping (rtmid,type_name) VALUES
	 (1,'LAB'),
	 (2,'RAD'),
	 (3,'REHABMEDIK'),
	 (4,'GIGI'),
	 (5,'KHUSUS'),
	 (6,'JIWA'),
	 (7,'BEDAH'),
	 (8,'KUNJUNGAN'),
	 (9,'KEBIDANAN'),
	 (10,'SPESIALISASI');
INSERT INTO rl_type_mapping (rtmid,type_name) VALUES
	 (11,'RANAP_PELAYANAN'),
	 (12,'KELAS'),
	 (13,'TIPE_OPERASI'),
	 (14,'KIA');
INSERT INTO rl_type_mapping (rtmid,type_name)
	VALUES (15,'FORNAS');
INSERT INTO rl_type_mapping (rtmid,type_name) VALUES 
	(16,'KB'),
	(17,'STATUS_PERSALINAN');
