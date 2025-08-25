-- Query add Laporan
INSERT INTO list_report_teramedik (nama,keterangan,url,create_id,create_time,modify_id,modify_time,kelompok,is_aktif,status) VALUES
	 ('Laporan Utilitas Ruangan','Laporan Utilitas Ruangan','?mod=report_pop&cmd=lap_utilitas_ruangan',1,NULL,NULL,NULL,4,true,'new');

INSERT INTO list_report_teramedik (nama,keterangan,url,create_id,create_time,modify_id,modify_time,kelompok,is_aktif,status) VALUES
	 ('Laporan Utilitas Dokter','Laporan Utilitas Dokter','?mod=report_pop&cmd=lap_utilitas_dokter',1,NULL,NULL,NULL,4,true,'new');


-- Query Log History Jadwal Dokter
CREATE TABLE doctor_schedule_history (
  dshid         BIGSERIAL PRIMARY KEY,
  dsid          INT NOT NULL,
  pid           INT NOT NULL,
  did           INT NOT NULL,
  weekday       SMALLINT NOT NULL,

  start_hour    SMALLINT NOT NULL,
  start_minute  SMALLINT NOT NULL,
  end_hour      SMALLINT NOT NULL,
  end_minute    SMALLINT NOT NULL,

  spare_time    SMALLINT,
  is_vip        BOOLEAN DEFAULT FALSE,

  valid_from    DATE NOT NULL,
  valid_to      DATE,

  action_type   VARCHAR(16) NOT NULL,
  changed_by    INT,
  changed_at    TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  note          TEXT,

  valid_during  DATERANGE NOT NULL,
  kuota_jkn integer,
  kuota_non_jkn integer,

  prid int4 NULL,
  id_lantai varchar NULL,
  id_lokasi varchar NULL
);

-- Trigger untuk isi valid_during
CREATE FUNCTION fill_valid_during()
RETURNS TRIGGER AS $$
BEGIN
  NEW.valid_during := daterange(NEW.valid_from, COALESCE(NEW.valid_to, DATE '9999-12-31'), '[]');
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_fill_valid_during
BEFORE INSERT OR UPDATE
ON doctor_schedule_history
FOR EACH ROW
EXECUTE PROCEDURE fill_valid_during();

-- Copy untuk data awal
INSERT INTO doctor_schedule_history (
    dsid, pid, did, weekday, start_hour, start_minute, end_hour, end_minute,
    spare_time, is_vip, valid_from, valid_to, action_type, changed_by, changed_at,
    note, valid_during, kuota_jkn, kuota_non_jkn, prid
)
SELECT 
    d.dsid, d.pid, d.did, d.weekday, d.start_hour, d.start_minute, d.end_hour, d.end_minute,
    d.spare_time, d.is_vip,
    NOW() AS valid_from,
    NULL AS valid_to,
    'INIT' AS action_type,
    0 AS changed_by,
    NOW() AS changed_at,
    NULL AS note,
    daterange(NOW()::date, NULL) AS valid_during, 
    d.kuota_jkn, d.kuota_non_jkn, d.prid
FROM doctor_schedule d;

ALTER TABLE doctor_schedule_history OWNER TO terakorp
