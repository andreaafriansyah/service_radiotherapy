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

CREATE TABLE ar_estatement_log (
    aelid           SERIAL PRIMARY KEY,

    invoice_num     VARCHAR(100) NOT NULL,
    coid            INT NOT NULL,

    sent_date        DATE NOT NULL,
	period_start     DATE NOT NULL,
	period_end       DATE NOT NULL,

    status          VARCHAR(10) NOT NULL,   -- SENT | FAILED
    error_message text NULL,
    created_time     TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW(),
	CONSTRAINT ar_estatement_log_pkey PRIMARY KEY (aelid)
);

ALTER TABLE ar_estatement_log OWNER TO terakorp;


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

-- Kontak keuangan AR 
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('nama_keuangan_ar','Christina','Nama kontak keuangan sebagai PIC pengiriman invoice via email',NULL,true,13,true,NULL);
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('nomor_keuangan_ar','083872272746','Nomor kontak keuangan sebagai PIC pengiriman invoice via email',NULL,true,13,true,NULL);
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('email_keuangan_ar','ar.cibinong@smhg.co.id','Email kontak keuangan sebagai PIC pengiriman invoice via email',NULL,true,13,true,NULL);


-- Kontak marketing AR 
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('nama_marketing_ar','Dwi Puspita','Nama kontak marketing sebagai PIC pengiriman invoice via email',NULL,true,13,true,NULL);
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('nomor_marketing_ar','081928821899','Nomor kontak marketing sebagai PIC pengiriman invoice via email',NULL,true,13,true,NULL);
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('email_marketing_ar','marketing.cibinong@smhg.co.id','Email kontak keuangan sebagai PIC pengiriman invoice via email',NULL,true,13,true,NULL);


-- Kontak Kanit 
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('nama_kanit','Dwi Puspita','Nama kontak Kanit sebagai PIC pengiriman AR via email',NULL,true,13,true,NULL);
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('no_telp_kanit','081928821899','Nomor kontak Kanit sebagai PIC pengiriman AR via email',NULL,true,13,true,NULL);
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('email_kanit','marketing.cibinong@smhg.co.id','Email kontak Kanit sebagai PIC pengiriman AR via email',NULL,true,13,true,NULL);


