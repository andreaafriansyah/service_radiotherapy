BEGIN ;

ALTER TABLE icd10 ADD COLUMN validcode bool DEFAULT FALSE NOT NULL;
ALTER TABLE icd10 ADD COLUMN accpdx bool DEFAULT FALSE NOT NULL;
ALTER TABLE icd10 ADD COLUMN im bool DEFAULT FALSE NOT NULL;
ALTER TABLE icd10 ADD COLUMN asterisk bool DEFAULT FALSE NOT NULL;
ALTER TABLE icd10 ADD COLUMN validcode_inacbg bool DEFAULT FALSE NOT NULL;
ALTER TABLE icd9_rel ADD COLUMN im bool DEFAULT FALSE NOT NULL;
ALTER TABLE icd9_rel ADD COLUMN validcode bool DEFAULT FALSE NOT NULL;
ALTER TABLE icd9_rel ADD COLUMN validcode_inacbg bool DEFAULT FALSE NOT NULL;

-- ALTER TABLE history_cbg ADD CONSTRAINT history_cbg_pkey PRIMARY KEY (hcbgid); -- source master sudah ada

ALTER TABLE history_cbg ADD COLUMN icd10_idrg varchar;
ALTER TABLE history_cbg ADD COLUMN icd9_idrg varchar;
ALTER TABLE history_cbg ADD COLUMN is_final_idrg bool DEFAULT FALSE NOT NULL;
ALTER TABLE history_cbg ADD COLUMN is_final_inacbg bool DEFAULT FALSE NOT NULL;
ALTER TABLE history_cbg ADD COLUMN create_id int4 NULL;
ALTER TABLE history_cbg ADD COLUMN create_time timestamptz NULL;
ALTER TABLE history_cbg ADD COLUMN modify_id int4 NULL;
ALTER TABLE history_cbg ADD COLUMN modify_time timestamptz NULL;
ALTER TABLE history_cbg ADD COLUMN is_claim_send bool DEFAULT FALSE NOT NULL;
ALTER TABLE history_cbg ADD COLUMN tarif_total_klaim NUMERIC(14,2);

COMMIT ;
