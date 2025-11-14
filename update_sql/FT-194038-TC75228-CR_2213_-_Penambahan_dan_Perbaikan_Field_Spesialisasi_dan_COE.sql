CREATE TABLE public.mst_coe (
  coeid SERIAL,
  coename TEXT,
  is_aktif boolean DEFAULT TRUE,
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  modify_id INTEGER,
  modify_time TIMESTAMP
  CONSTRAINT mst_coe_pkey PRIMARY KEY(coeid)
) 
WITH (oids = false);

INSERT INTO mst_coe (coename, is_aktif, create_id, create_time, modify_id, modify_time)
VALUES ('Cardiovascular', 'TRUE', 1, 'NOW()', 1, 'NOW()'),
('Dentistry', 'TRUE', 1, 'NOW()', 1, 'NOW()'),
('Gastroenterohepatology', 'TRUE', 1, 'NOW()', 1, 'NOW()'),
('Neurology', 'TRUE', 1, 'NOW()', 1, 'NOW()'),
('Obstetrics', 'TRUE', 1, 'NOW()', 1, 'NOW()'),
('Oncology', 'TRUE', 1, 'NOW()', 1, 'NOW()'),
('Opthalmology', 'TRUE', 1, 'NOW()', 1, 'NOW()'),
('Orthopedics', 'TRUE', 1, 'NOW()', 1, 'NOW()'),
('Pediatrics', 'TRUE', 1, 'NOW()', 1, 'NOW()'),
('Urology', 'TRUE', 1, 'NOW()', 1, 'NOW()'),
('Other', 'TRUE', 1, 'NOW()', 1, 'NOW()');

ALTER TABLE emp
ADD COLUMN coeid INTEGER;

CREATE TABLE public.mst_jenis_medis (
  mjmid SERIAL,
  jenis_medis TEXT,
  is_aktif boolean DEFAULT TRUE,
  CONSTRAINT mst_jenis_medis_pkey PRIMARY KEY(mjmid)
) 
WITH (oids = false);

INSERT INTO mst_jenis_medis (jenis_medis, is_aktif)
VALUES ('Non-Dokter', 'TRUE'),
('Dokter', 'TRUE'),
('Dokter Spesialis', 'TRUE'),
('Dokter Gigi', 'TRUE'),
('Dokter Gigi Spesialis', 'TRUE'),
('Dokter Sub Spesialis Dasar', 'TRUE'),
('Dokter Sub Spesialis / Kompetensi Tambahan Penunjang', 'TRUE'),
('Dokter Sub Spesialis / Kompetensi Tambahan Lainnya ', 'TRUE');

ALTER TABLE tenaga_medis
ADD COLUMN mjmid INTEGER;