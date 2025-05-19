// Untuk Radiologi
ALTER TABLE public.radiologi_order_mst_perj
ADD COLUMN noreg_pasien TEXT,
ADD COLUMN ifirm_id INTEGER,
ADD COLUMN create_time TIMESTAMP WITHOUT TIME ZONE,
ADD COLUMN modify_time TIMESTAMP WITHOUT TIME ZONE,
ADD COLUMN create_id INTEGER,
ADD COLUMN modify_id INTEGER;


ALTER TABLE public.radiologi_order_mst_perj_for_backup
ADD COLUMN noreg_pasien TEXT,
ADD COLUMN ifirm_id INTEGER,
ADD COLUMN create_time TIMESTAMP WITHOUT TIME ZONE,
ADD COLUMN modify_time TIMESTAMP WITHOUT TIME ZONE,
ADD COLUMN create_id INTEGER,
ADD COLUMN modify_id INTEGER;

ALTER TABLE public.radiologi_order_mst_perj_for_backup
ADD COLUMN delete_id_new INTEGER,
ADD COLUMN delete_time_new TIMESTAMP(0) WITHOUT TIME ZONE,
ADD COLUMN delete_desc_new TEXT

UPDATE radiologi_order_mst_perj_for_backup
SET delete_id_new = delete_id,
delete_time_new = delete_time,
delete_desc_new = delete_desc

ALTER TABLE radiologi_order_mst_perj_for_backup DROP COLUMN delete_id
ALTER TABLE radiologi_order_mst_perj_for_backup DROP COLUMN delete_time
ALTER TABLE radiologi_order_mst_perj_for_backup DROP COLUMN delete_desc
 
 ALTER TABLE radiologi_order_mst_perj_for_backup RENAME COLUMN delete_id_new TO delete_id 
 ALTER TABLE radiologi_order_mst_perj_for_backup RENAME COLUMN delete_time_new TO delete_time
 ALTER TABLE radiologi_order_mst_perj_for_backup RENAME COLUMN delete_desc_new TO delete_desc

// Untuk Lab
ALTER TABLE public.laboratory_order_chem_perj
ADD COLUMN noreg_pasien TEXT,
ADD COLUMN ifirm_id INTEGER;


ALTER TABLE public.laboratory_order_chem_perj_backup
ADD COLUMN noreg_pasien TEXT,
ADD COLUMN ifirm_id INTEGER;

ALTER TABLE public.laboratory_order_chem_perj_backup
ADD COLUMN delete_by_new INTEGER,
ADD COLUMN delete_date_new TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT now();

UPDATE laboratory_order_chem_perj_backup
SET delete_by_new = delete_by,
delete_date_new = delete_date;

ALTER TABLE laboratory_order_chem_perj_backup DROP COLUMN delete_by
ALTER TABLE laboratory_order_chem_perj_backup DROP COLUMN delete_date

 ALTER TABLE laboratory_order_chem_perj_backup RENAME COLUMN delete_by_new TO delete_by
 ALTER TABLE laboratory_order_chem_perj_backup RENAME COLUMN delete_date_new TO delete_date
