BEGIN;
INSERT INTO "public"."configs_rs" ("confname", "data", "description", "data_type", "is_editable", "cgid", "is_show", "tipe_config") VALUES ('ppgos_kode_unit_rs', '1', '[PPGOS Bridging] Kode Unit RS', 'text', 't', 10, 't', NULL);
INSERT INTO "public"."configs_rs" ("confname", "data", "description", "data_type", "is_editable", "cgid", "is_show", "tipe_config") VALUES ('ppgos_nama_unit_rs', '1', '[PPGOS Bridging] Nama Unit RS', 'text', 't', 10, 't', NULL);
INSERT INTO "public"."configs_rs" ("confname", "data", "description", "data_type", "is_editable", "cgid", "is_show", "tipe_config") VALUES ('ppgos_auth_username', 'STMD', '[PPGOS Bridging] Username API', 'text', 't', 10, 't', NULL);
INSERT INTO "public"."configs_rs" ("confname", "data", "description", "data_type", "is_editable", "cgid", "is_show", "tipe_config") VALUES ('ppgos_auth_password', 'P@ssAp1STMD', '[PPGOS Bridging] Password API', 'text', 't', 10, 't', NULL);
INSERT INTO "public"."configs_rs" ("confname", "data", "description", "data_type", "is_editable", "cgid", "is_show", "tipe_config") VALUES ('ppgos_business_group', 'STMD', '[PPGOS Bridging] Business Group', 'text', 't', 10, 't', NULL);
INSERT INTO "public"."configs_rs" ("confname", "data", "description", "data_type", "is_editable", "cgid", "is_show", "tipe_config") VALUES ('ppgos_base_url', 'https://e-hospital_devapi.sohoglobalhealth.com', '[PPGOS Bridging] BASE URL API', 'text', 't', 10, 't', NULL);
INSERT INTO "public"."configs_rs" ("confname", "data", "description", "data_type", "is_editable", "cgid", "is_show", "tipe_config") VALUES ('ppgos_supplier_code', 'zhrC,G3IS', '[PPGOS Bridging] Kode Supplier Yang Bridging', 'text (pisah dengan koma)', 't', 10, 't', NULL);
INSERT INTO "public"."configs_rs" ("confname", "data", "description", "data_type", "is_editable", "cgid", "is_show", "tipe_config") VALUES ('ppgos_link_convertpdf', 'http://localhost:8302', '[PPGOS Bridging] Link Untuk Konversi PDF', 'text (tanpa garis miring diakhir)', 't', 10, 't', NULL);

CREATE TABLE api_bridging_logs (
    id SERIAL PRIMARY KEY,
    request_url TEXT NOT NULL,
    http_method VARCHAR(10) NOT NULL, -- GET, POST, PUT, DELETE
    request_payload JSONB, -- Data yang dikirim dalam request
    response_payload JSONB, -- Data yang diterima dalam response
    response_status INTEGER NOT NULL, -- HTTP status code (200, 400, 500, dll)
    status TEXT, 
    related_table_name TEXT, -- Nama tabel terkait
    related_record_id TEXT, -- ID record terkait
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

-- Index untuk query cepat berdasarkan waktu
CREATE INDEX idx_api_log_created_at ON api_log(created_at DESC);

ALTER TABLE "public"."spb_gudang_besar" 
  ADD COLUMN "ppgos_bridging_status" text;

COMMENT ON COLUMN "public"."spb_gudang_besar"."ppgos_bridging_status" IS 'done = terkirim,
failed = gagal,
notsended/null = tidak dikirim';

ALTER TABLE "public"."spb_gudang_besar_backup" 
  ADD COLUMN "ppgos_bridging_status" text;

COMMENT ON COLUMN "public"."spb_gudang_besar"."ppgos_bridging_status" IS 'done = terkirim,
failed = gagal,
notsended/null = tidak dikirim';

ALTER TABLE "public"."spb_gudang_besar"
  ADD COLUMN "ppgos_tipe_po" text;

COMMENT ON COLUMN "public"."spb_gudang_besar"."ppgos_tipe_po" IS 'TIPE PO Untuk Bridging PPGOS';

ALTER TABLE "public"."spb_gudang_besar_backup"
  ADD COLUMN "ppgos_tipe_po" text;

COMMENT ON COLUMN "public"."spb_gudang_besar"."ppgos_bridging_status" IS 'TIPE PO Untuk Bridging PPGOS';

END;

