CREATE TABLE public.perjanjian_log (
	log_id serial4 NOT NULL,
	peid int4 NOT NULL,
	pid int4 NOT NULL,
	kode_booking varchar(50) NULL,
	response_json text NULL,
	create_time timestamp DEFAULT now() NULL,
	CONSTRAINT perjanjian_log_pkey PRIMARY KEY (log_id)
);

INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('ifirm_chatbot','2562','Ifirm ID (penjamin) Default untuk perjanjian via chatbot','numeric',true,13,true,NULL);