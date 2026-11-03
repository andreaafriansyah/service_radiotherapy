CREATE TABLE esign_document_history (
    delete_id INTEGER,
    delete_time TIMESTAMP,
    edidh SERIAL PRIMARY KEY,
    edid SERIAL,
    reff_id INTEGER,
    regpid INTEGER,
    title VARCHAR,
    filename VARCHAR,
    pdf_location_original VARCHAR,
    pdf_location_provider VARCHAR,
    pdf_location_final VARCHAR,
    source VARCHAR,
    status INTEGER,
    data JSONB,
    create_id INTEGER,
    create_time TIMESTAMP,
    latest_upload_time TIMESTAMP,
    latest_download_time TIMESTAMP
);

ALTER TABLE esign_document_history
ALTER COLUMN edid DROP DEFAULT;

ALTER TABLE esign_document_history OWNER TO terakorp;

