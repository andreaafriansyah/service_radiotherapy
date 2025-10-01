ALTER TABLE person ADD COLUMN is_send_satusehat BOOLEAN DEFAULT FALSE;
ALTER TABLE regpatient ADD COLUMN is_send_satusehat_reg BOOLEAN DEFAULT FALSE;
ALTER TABLE general_consent ADD COLUMN status varchar(25) NULL;

INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('rs_name','Sentra Medika Hospital Cibinong','Nama rumah sakit untuk keperluan di General Consent Rajal/Ranap','varchar',true,1,true,NULL);

