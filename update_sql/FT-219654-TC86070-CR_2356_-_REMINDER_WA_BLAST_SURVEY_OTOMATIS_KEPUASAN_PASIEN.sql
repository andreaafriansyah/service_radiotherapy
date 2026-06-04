CREATE TABLE public.survey_log (
	slid serial4 NOT NULL,
	pid int4 NULL,
	regpid int4 NULL,
	request_payload jsonb NULL,
	response_data jsonb NULL,
	status varchar(20) NULL,
	created_at timestamp DEFAULT now() NULL,
	CONSTRAINT survey_log_pkey PRIMARY KEY (slid)
);

INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('link_survey_kepuasan','https://bit.ly/feedbacksmhcibinong2026','Link survey yang dikirimkan pasien ketika pasien sudah bayar',NULL,true,25,true,NULL);