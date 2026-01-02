INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show) VALUES
('ifirm_allianz', '12512', 'Penjamin Allianz untuk print bill allianz', 'int', '1', 4, '1');

CREATE TABLE public.class_allianz (
  claid SERIAL,
  class_name VARCHAR(50),
  description TEXT,
  status VARCHAR(32),
  CONSTRAINT class_allianz_pkey PRIMARY KEY(claid)
) 
WITH (oids = false);

INSERT INTO class_allianz (class_name, description,status) VALUES
('Kelas 1', 'Kelas 1', 'active'),
('Kelas 2', 'Kelas 2', 'active'),
('Kelas 3', 'Kelas 3', 'active'),
('Critical Care', 'Kelas Kelas Critical', 'active'),
('IGD', 'IGD', 'active'),
('Isolasi', 'Kelas Isolasi', 'active')
('JR Suite', 'Kelas Suite', 'active'),
('ODC', 'Kelas ODC', 'active'),
('RJ', 'Rawat Jalan', 'active'),
('RJ', 'Rawat Jalan Prioritas', 'active'),
('Suite', 'Kelas Suite', 'active'),
('SVIP', 'Kelas SVIP', 'active')
('VIP', 'Kelas VIP', 'active'),
('VIP Deluxe', 'Kelas VIP Deluxe', 'active');

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show) VALUES
('orjid_non_bedah', '17, 18', 'ID Jenis Operasi Non Bedah', 'int', '1', 4, '1');

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show) VALUES
('id_makanan', '17, 18', 'ID Tindakan Makanan', 'int', '1', 4, '1');

ALTER TABLE radiologi_setup
ADD COLUMN service_code VARCHAR NULL;

ALTER TABLE laboratory_param
ADD COLUMN service_code VARCHAR NULL;

ALTER TABLE or_tindakan
ADD COLUMN service_code VARCHAR NULL,
ADD COLUMN service_code_ass_dr VARCHAR NULL,
ADD COLUMN service_code_anes VARCHAR NULL,
ADD COLUMN service_code_ass_anes VARCHAR NULL,
ADD COLUMN service_code_resu VARCHAR NULL,
ADD COLUMN service_code_alat VARCHAR NULL,
ADD COLUMN service_code_rr VARCHAR NULL;

ALTER TABLE tarif_statis
ADD COLUMN service_code VARCHAR NULL;

ALTER TABLE tariff_type
ADD COLUMN service_code VARCHAR NULL;

ALTER TABLE hotel_class
ADD COLUMN claid INTEGER DEFAULT NULL,
ADD COLUMN service_code VARCHAR NULL;

CREATE OR REPLACE VIEW public.vhotel_allbed (
    coaid,
    hcid,
    class_name,
    stdprice,
    stdprice_p,
    is_class_closed,
    service_price,
    service_price_p,
    gmtid_akomodasi,
    gmtid_pelayanan,
    drjaga_price,
    drjaga_price_p,
    urutan,
    hrid,
    room_nr,
    room_location,
    room_prefix,
    is_room_closed,
    hbid,
    bed_nr,
    bed_location,
    bed_prefix,
    is_bed_closed,
    is_booked,
    start_booked,
    last_booked,
    coaid_service,
    dccid,
    value_kelas_cbg,
    hrid_plus,
    claid)
AS
 SELECT a.coaid,
    a.hcid,
    a.class_name,
    a.stdprice,
    a.stdprice_p,
    a.is_temp_closed AS is_class_closed,
    a.service_price,
    a.service_price_p,
    a.gmtid_akomodasi,
    a.gmtid_pelayanan,
    a.drjaga_price,
    a.drjaga_price_p,
    a.urutan,
    b.hrid,
    b.room_nr,
    b.room_location,
    b.room_prefix,
    b.is_temporary_closed AS is_room_closed,
    c.hbid,
    c.bed_nr,
    c.bed_location,
    c.bed_prefix,
    c.is_temporary_closed AS is_bed_closed,
    c.is_booked,
    c.start_booked,
    c.last_booked,
    a.coaid_service,
    b.dccid,
    a.value_kelas_cbg,
    b.hrid_plus,
    a.claid
   FROM hotel_class a,
    hotel_room b,
    hotel_bed c
  WHERE a.hcid = b.hcid AND b.hrid = c.hrid;