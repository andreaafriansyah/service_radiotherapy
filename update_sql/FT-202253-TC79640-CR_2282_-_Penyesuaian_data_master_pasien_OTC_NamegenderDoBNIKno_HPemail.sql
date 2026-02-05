ALTER TABLE perjanjian ADD COLUMN mobile_nr varchar(128) NULL;
ALTER TABLE perjanjian ADD COLUMN nat_id_nr varchar(64) NULL;
ALTER TABLE perjanjian ADD COLUMN email varchar(64) NULL;

ALTER TABLE perjanjian_for_backup ADD COLUMN mobile_nr varchar(128) NULL;
ALTER TABLE perjanjian_for_backup ADD COLUMN nat_id_nr varchar(64) NULL;
ALTER TABLE perjanjian_for_backup ADD COLUMN email varchar(64) NULL;