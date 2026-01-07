CREATE TABLE ar_reminder_log (
    arlid           SERIAL PRIMARY KEY,

    gaaid           INT NOT NULL,
    invoice_num     VARCHAR(100) NOT NULL,
    coid            INT NOT NULL,

    reminder_type   VARCHAR(10) NOT NULL,   -- H-7 | H-3 | H
    sent_date       DATE NOT NULL,

    status          VARCHAR(10) NOT NULL,   -- SENT | FAILED
    error_message text NULL,
    created_time     TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW(),
	CONSTRAINT ar_reminder_log_pkey PRIMARY KEY (arlid)
);

ALTER TABLE ar_reminder_log OWNER TO terakorp;

CREATE UNIQUE INDEX ux_ar_reminder_unique
ON ar_reminder_log (gaaid, invoice_num, reminder_type);


--------------
--Config
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('username_email_send_ar','noreply.arcbn@smhg.co.id','Username email untuk pengiriman invoice via email',NULL,true,13,true,NULL);
					
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('pass_email_send_ar','1234512345','Password email untuk pengiriman invoice via email',NULL,true,13,true,NULL);

INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('no_marketing_email_ar','08xxxxxx','Nomor kontak marketing untuk pengiriman invoice via email',NULL,true,13,true,NULL);
		
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('no_keuangan_email_ar','08xxxxxx','Nomor kontak marketing untuk pengiriman invoice via email',NULL,true,13,true,NULL);

INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('direktur_keuangan','08xxxxxx','Nama direktur keuangan untuk pengiriman invoice via email',NULL,true,13,true,NULL);


