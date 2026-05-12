ALTER TABLE poly_tdk_list ADD COLUMN is_rad bool DEFAULT false NULL;

ALTER TABLE radiologi_order_mst ADD COLUMN source varchar(32) NULL;
ALTER TABLE radiologi_order_mst_for_backup ADD COLUMN source varchar(32) NULL;

ALTER TABLE poly_tdk_list ADD COLUMN kode_rad_loinc text NULL;
ALTER TABLE poly_tdk_list ADD COLUMN nama_rad_loinc varchar NULL;
ALTER TABLE poly_tdk_list ADD COLUMN group_rad_loinc varchar NULL;
ALTER TABLE poly_tdk_list ADD COLUMN display_rad_loinc varchar NULL;

BEGIN;

-- Buat tampungan untuk membackup data lama
ALTER TABLE public.radiologi_order_mst_for_backup
ADD COLUMN tmp_delete_id int4,
ADD COLUMN tmp_delete_time timestamptz(0),
ADD COLUMN tmp_delete_desc varchar;

-- Copy data dari kolom asli ke kolom tampungan
UPDATE public.radiologi_order_mst_for_backup
SET
    tmp_delete_id = delete_id,
    tmp_delete_time = delete_time,
    tmp_delete_desc = delete_desc;

-- Hapus kolom asli dan kolom source yang posisinya salah
ALTER TABLE public.radiologi_order_mst_for_backup
DROP COLUMN delete_id,
DROP COLUMN delete_time,
DROP COLUMN delete_desc,
DROP COLUMN "source";

-- Tambahkan kembali kolom sesuai dengan urutam
ALTER TABLE public.radiologi_order_mst_for_backup
ADD COLUMN "source" varchar(32),
ADD COLUMN delete_id int4,
ADD COLUMN delete_time timestamptz(0) DEFAULT now(),
ADD COLUMN delete_desc varchar;

-- Kembalikan data dari tampungan ke kolom baru
UPDATE public.radiologi_order_mst_for_backup
SET
    delete_id = tmp_delete_id,
    delete_time = tmp_delete_time,
    delete_desc = tmp_delete_desc;

-- Hapus kolom tampungan
ALTER TABLE public.radiologi_order_mst_for_backup
DROP COLUMN tmp_delete_id,
DROP COLUMN tmp_delete_time,
DROP COLUMN tmp_delete_desc;

COMMIT;

