ALTER TABLE poly_tdk_list ADD COLUMN is_rad bool DEFAULT false NULL;

ALTER TABLE radiologi_order_mst ADD COLUMN source varchar(32) NULL;