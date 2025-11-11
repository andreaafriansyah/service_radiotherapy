CREATE TABLE public.mst_coe (
  coeid SERIAL,
  coename TEXT,
  is_aktif boolean DEFAULT TRUE,
  CONSTRAINT mst_coe_pkey PRIMARY KEY(coeid)
) 
WITH (oids = false);

INSERT INTO mst_coe (coename, is_aktif)
VALUES ('Cardiovascular', 'TRUE'),
('Dentistry', 'TRUE'),
('Gastroenterohepatology', 'TRUE'),
('Neurology', 'TRUE'),
('Obstetrics', 'TRUE'),
('Oncology', 'TRUE'),
('Opthalmology', 'TRUE'),
('Orthopedics', 'TRUE'),
('Pediatrics', 'TRUE'),
('Urology', 'TRUE'),
('Other', 'TRUE');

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