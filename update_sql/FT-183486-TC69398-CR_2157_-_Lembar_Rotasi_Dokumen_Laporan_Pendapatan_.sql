ALTER TABLE bill_patient_row
ADD COLUMN unit_cost NUMERIC(14, 2) DEFAULT 0;

ALTER TABLE poly_tdk_tarif
ADD COLUMN unit_cost NUMERIC(14, 2) DEFAULT 0;

ALTER TABLE equipment_tarif
ADD COLUMN unit_cost NUMERIC(14, 2) DEFAULT 0;

ALTER TABLE or_tarif_standard
ADD COLUMN unit_cost NUMERIC(14, 2) DEFAULT 0;

ALTER TABLE hotel_tarif
ADD COLUMN unit_cost NUMERIC(14, 2) DEFAULT 0,
ADD COLUMN unit_cost_bayi NUMERIC(14, 2) DEFAULT 0;

ALTER TABLE hotel_tarif_history
ADD COLUMN unit_cost NUMERIC(14, 2) DEFAULT 0,
ADD COLUMN unit_cost_bayi NUMERIC(14, 2) DEFAULT 0,
ADD COLUMN new_unit_cost NUMERIC(14, 2) DEFAULT 0,
ADD COLUMN new_unit_cost_bayi NUMERIC(14, 2) DEFAULT 0;

ALTER TABLE ob_room_tarif
ADD COLUMN unit_cost NUMERIC(14, 2) DEFAULT 0;

ALTER TABLE radiologi_tarif
ADD COLUMN unit_cost NUMERIC(14, 2) DEFAULT 0;  

ALTER TABLE radio_therapy_tarif
ADD COLUMN unit_cost NUMERIC(14, 2) DEFAULT 0;  

ALTER TABLE laboratory_tarif
ADD COLUMN unit_cost NUMERIC(14, 2) DEFAULT 0;

ALTER TABLE mst_barang
ADD COLUMN unit_cost NUMERIC(14, 2) DEFAULT 0;

ALTER TABLE mst_barang_history
ADD COLUMN unit_cost NUMERIC(14, 2) DEFAULT 0;

ALTER TABLE mst_menu
ADD COLUMN unit_cost NUMERIC(14, 2) DEFAULT 0;

ALTER TABLE doctor_tarif_visite
ADD COLUMN unit_cost NUMERIC(14, 2) DEFAULT 0;