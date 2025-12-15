ALTER TABLE mst_barang
ADD COLUMN is_reuse BOOLEAN DEFAULT(false),
ADD COLUMN limit_reuse numeric(14,2) DEFAULT(0);