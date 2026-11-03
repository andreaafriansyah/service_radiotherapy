CREATE TABLE booking_log (
    blid BIGSERIAL PRIMARY KEY,

    session_id VARCHAR(100) UNIQUE,
    rsid VARCHAR(10),
    booking_code VARCHAR(50),

    request_payload JSONB,
    response_data JSONB,

    reminder_status VARCHAR(20),   -- proses / sukses / gagal
    confirm_status VARCHAR(20),   -- DATANG / BATAL

    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP
);

CREATE INDEX idx_booking_code
ON booking_log(booking_code);

ALTER TABLE doctor_schedule_history ADD COLUMN is_active bool DEFAULT TRUE;
ALTER TABLE doctor_schedule ADD COLUMN is_active bool DEFAULT TRUE;

ALTER TABLE emp ADD COLUMN is_doc_mobile bool DEFAULT TRUE;

INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('access_key_vendor','trmdk-0000-1111-xy123','Access Key untuk API Vendor (Pengiriman data perjanjian)',NULL,true,25,true,NULL);