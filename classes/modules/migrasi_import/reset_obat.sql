BEGIN;
TRUNCATE TABLE mst_harga_perusahaan CASCADE;
TRUNCATE TABLE mst_golongan_obat CASCADE;
TRUNCATE TABLE mst_harga_perusahaan_history CASCADE;
TRUNCATE TABLE barang_satuan CASCADE;
TRUNCATE TABLE mst_setup_minimal CASCADE;

TRUNCATE TABLE mst_supplier CASCADE;

TRUNCATE TABLE mst_barang CASCADE;

END;