-- FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START
-- Log catatan verifikasi SOAP (bulk per tanggal, gaya "Posting Jurnal Perhari Manual").
-- Menyimpan 1 baris per dokumen SOAP (ops_diagnosa/ops_diagnosa_perawat/ops_catper/kunjungan_dokter)
-- yang diverifikasi dalam satu batch tanggal, agar catatan bisa ditampilkan di Catatan Terintegrasi.
CREATE SEQUENCE verifikasi_soap_log_id_seq;
CREATE TABLE verifikasi_soap_log
(
    id            bigint NOT NULL DEFAULT nextval('verifikasi_soap_log_id_seq'::regclass),
    source_table  character varying(32) NOT NULL,
    source_id     bigint NOT NULL,
    regpid        integer NOT NULL,
    catatan       text,
    create_id     integer,
    create_time   timestamp without time zone DEFAULT now(),
    CONSTRAINT verifikasi_soap_log_pkey PRIMARY KEY (id)
);
ALTER SEQUENCE verifikasi_soap_log_id_seq OWNED BY verifikasi_soap_log.id;
CREATE INDEX idx_verifikasi_soap_log_source ON verifikasi_soap_log (source_table, source_id);
CREATE INDEX idx_verifikasi_soap_log_regpid ON verifikasi_soap_log (regpid);
COMMENT ON COLUMN verifikasi_soap_log.source_table IS 'ops_diagnosa / ops_diagnosa_perawat / ops_catper / kunjungan_dokter';
COMMENT ON COLUMN verifikasi_soap_log.source_id IS 'PK baris pada source_table (odid/odpid/catperid/kdid)';
-- FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END
