ALTER TABLE kelurahan
ADD COLUMN kode_wil BIGINT;

ALTER TABLE kecamatan
ADD COLUMN kode_wil BIGINT;

ALTER TABLE kabupaten
ADD COLUMN kode_wil BIGINT;

ALTER TABLE provinsi
ADD COLUMN kode_wil BIGINT;

ALTER TABLE person
ADD COLUMN rt_ktp, rw_ktp BIGINT;