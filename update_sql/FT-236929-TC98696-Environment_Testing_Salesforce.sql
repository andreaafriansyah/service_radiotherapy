-- FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
-- Kolom baru utk simpan Salesforce record ID hasil upsert (kalau kosong -> Sales Force insert baru,
-- kalau terisi -> Sales Force update record yg sama). Diisi otomatis oleh aplikasi setelah kirim sukses.
ALTER TABLE mcu_paket ADD COLUMN salesforce_id VARCHAR(50);
ALTER TABLE paket_rawat ADD COLUMN salesforce_id VARCHAR(50);

-- Config koneksi Sales Force - isi manual "data" sesuai environment (dev/staging/production).
-- cgid dipakai 4 (grup config umum/general) - sesuaikan kalau ada grup config khusus integrasi di RS ini.
INSERT INTO configs_rs (confname, data, description, data_type, cgid, is_editable, is_show)
VALUES
  ('salesforce_base_url', '', 'Base URL / instance URL Sales Force (mis. https://xxx.sandbox.my.salesforce.com)', 'text', 4, true, true),
  ('salesforce_client_id', '', 'Client ID (Consumer Key) Connected App Sales Force', 'text', 4, true, true),
  ('salesforce_client_secret', '', 'Client Secret (Consumer Secret) Connected App Sales Force', 'text', 4, true, true),
  ('salesforce_grant_type', 'client_credentials', 'OAuth2 grant_type utk autentikasi ke Sales Force', 'text', 4, true, true);
-- FT-236929-TC98696-Environment_Testing_Salesforce[AI] END

-- FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
-- Log request/response API Sales Force - generik utk 2 arah (dibedakan kolom direction):
--   outbound = kita -> Sales Force (dipakai send_to_salesforce, modules.inc.php)
--   inbound  = Sales Force -> kita (mis. sub_sf_add_referrer_and_firm, menyusul di task terpisah)
CREATE TABLE salesforce_api_log (
  salid SERIAL PRIMARY KEY,
  direction VARCHAR(10) NOT NULL,
  api_type VARCHAR(50) NOT NULL,
  endpoint TEXT,
  request_body TEXT,
  http_code INTEGER,
  is_success BOOLEAN,
  response_body TEXT,
  message TEXT,
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now()
);
-- FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
