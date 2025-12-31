ALTER TABLE bridging_radiotherapy_log
ADD COLUMN schedule_type VARCHAR(10),
ADD COLUMN schedule_number VARCHAR(50);

ALTER TABLE paket_pasien_perjanjian
ADD COLUMN schedule_number VARCHAR(50);
