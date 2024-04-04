BEGIN;

-- TRUNCATE TABLE tarif_askes CASCADE;
-- TRUNCATE TABLE tarif_askes_dummy CASCADE;
TRUNCATE TABLE poly_tdk_tarif CASCADE;
TRUNCATE TABLE poly_tdk_list CASCADE;
TRUNCATE TABLE poly_tdk_cost CASCADE;
TRUNCATE TABLE insurance_firm CASCADE;

TRUNCATE TABLE or_tindakan CASCADE;

TRUNCATE TABLE firm_group CASCADE;
INSERT INTO firm_group VALUES (1, 'Standard', 1, 1, '2007-07-30 15:03:55', '2007-07-30 15:03:55', NULL, NULL);
SELECT SETVAL('firm_group_fgid_seq',1,true);

TRUNCATE TABLE equipment_tarif CASCADE;
TRUNCATE TABLE equipment CASCADE;

TRUNCATE TABLE paket_tarif CASCADE;
TRUNCATE TABLE paket_rawat_detail CASCADE;
TRUNCATE TABLE paket_rawat CASCADE;
TRUNCATE TABLE paket_list CASCADE;

END;