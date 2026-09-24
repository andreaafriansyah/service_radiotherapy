CREATE TABLE log_rme_nasional (
    id                   BIGSERIAL PRIMARY KEY,
    action               VARCHAR(10)  NOT NULL,          -- 'chl' = consent link, 'shl' = buka RME
    pid                  VARCHAR(30)  NOT NULL,
    doctor_id            VARCHAR(30)  NOT NULL,
    regpid               INTEGER,                        -- registrasi asal permintaan, dipakai Laporan Log RME Nasional
    patient_ihs          VARCHAR(50),
    practitioner_ihs     VARCHAR(50),
    organization_id      VARCHAR(50),
    url                  TEXT,
    request              TEXT,                           -- JSON string payload ke SATUSEHAT
    status_code          INTEGER,                        -- HTTP status dari SATUSEHAT (NULL jika timeout)
    success              BOOLEAN      NOT NULL DEFAULT FALSE,
    error_code           VARCHAR(100),                   -- mis. CONSENT_REQUIRED, satusehat_timeout
    message              TEXT,
    response             TEXT,                           -- JSON string respons SATUSEHAT
    satusehat_request_id VARCHAR(100),
    duration_ms          INTEGER,
    ip_address           VARCHAR(45),
    created_at           TIMESTAMP(0) WITHOUT TIME ZONE,
    updated_at           TIMESTAMP(0) WITHOUT TIME ZONE
);

CREATE INDEX idx_log_rme_nasional_pid        ON log_rme_nasional (pid, created_at);
CREATE INDEX idx_log_rme_nasional_doctor     ON log_rme_nasional (doctor_id, created_at);
CREATE INDEX idx_log_rme_nasional_created_at ON log_rme_nasional (created_at);
CREATE INDEX idx_log_rme_nasional_regpid     ON log_rme_nasional (regpid);

-- Permissions
ALTER TABLE public.log_rme_nasional
  OWNER TO terakorp;
