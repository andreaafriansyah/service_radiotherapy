ALTER TABLE askep_data_list_backup
ADD COLUMN ip_address VARCHAR(45) NULL;

ALTER TABLE askep_data_list_backup
ADD COLUMN data_terbaru_json jsonb NOT NULL DEFAULT '{}'::jsonb;