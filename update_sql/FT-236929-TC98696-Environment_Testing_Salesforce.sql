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

-- FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
-- Refactor perujuk_luar_registrasi_ref: sebelumnya field kedua (Nama Institusi/Nama Perujuk/dst) disimpan
-- lewat 2 kolom yang beda semantik (plnprid = FK ke perujuk_luar_nama_perujuk_ref.plnprid, plrid = FK ke
-- perujuk_luar_relasi.plrid) - keduanya menunjuk ke PK tabel MAPPING, bukan ke entitas aslinya, jadi kalau
-- mapping-nya berubah/dihapus belakangan, histori registrasi lama jadi tidak bisa ditelusuri lagi.
-- Diganti jadi nyimpen entitas asli langsung (plid_parent/plid_child ke perujuk_luar.plid, mnpid ke
-- mst_nama_perujuk.mnpid) - aman ditelusuri walau mapping-nya belakangan berubah, karena perujuk_luar dan
-- mst_nama_perujuk selalu soft-delete (tidak pernah hard-delete data yang masih dirujuk).
-- Kolom lama (plnprid, plrid) DIHAPUS di bagian bawah setelah data lama di-backfill - skema akhir
-- perujuk_luar_registrasi_ref: plrrid, plnprid(dihapus)/plrid(dihapus), rdid, regpid, plid_parent,
-- plid_child, mnpid. Kalau ada yang perlu bikin ulang DDL create table-nya dari nol, pakai skema akhir
-- ini saja (tanpa plnprid/plrid).
ALTER TABLE perujuk_luar_registrasi_ref ADD COLUMN plid_parent INTEGER;
ALTER TABLE perujuk_luar_registrasi_ref ADD COLUMN plid_child INTEGER;
ALTER TABLE perujuk_luar_registrasi_ref ADD COLUMN mnpid INTEGER;

-- ================================================================================================
-- KHUSUS DEVELOPMENT - migrasi backfill data percobaan yang sudah ada di kolom lama ke kolom baru,
-- sebelum kolom lama dihapus. TIDAK PERLU dijalankan di production (data production pasti masih
-- kosong karena fitur ini belum pernah live), cukup jalankan di server dev yang sudah kadung ada
-- data uji coba.
UPDATE perujuk_luar_registrasi_ref r
SET plid_parent = rp.id_perujuk_luar
FROM regpatient rp
WHERE rp.regpid = r.regpid AND r.plid_parent IS NULL;

UPDATE perujuk_luar_registrasi_ref r
SET plid_child = rel.plid_child
FROM perujuk_luar_relasi rel
WHERE r.plrid = rel.plrid AND r.plrid IS NOT NULL AND r.plid_child IS NULL;

UPDATE perujuk_luar_registrasi_ref r
SET mnpid = ref.mnpid
FROM perujuk_luar_nama_perujuk_ref ref
WHERE r.plnprid = ref.plnprid AND r.plnprid IS NOT NULL AND r.mnpid IS NULL;
-- ================================================================================================

-- kolom lama sudah tidak dipakai kode aplikasi sama sekali - dihapus supaya skema tidak membingungkan
ALTER TABLE perujuk_luar_registrasi_ref DROP COLUMN plnprid;
ALTER TABLE perujuk_luar_registrasi_ref DROP COLUMN plrid;

-- FK ke entitas asli - ON DELETE RESTRICT supaya perujuk_luar/mst_nama_perujuk yang masih dirujuk histori
-- registrasi tidak bisa ke-hapus (sejalan dengan aturan project: tidak pernah hard-delete data berelasi).
ALTER TABLE perujuk_luar_registrasi_ref
  ADD CONSTRAINT fk_plrr_plid_parent FOREIGN KEY (plid_parent)
    REFERENCES perujuk_luar(plid) ON DELETE RESTRICT ON UPDATE NO ACTION;
ALTER TABLE perujuk_luar_registrasi_ref
  ADD CONSTRAINT fk_plrr_plid_child FOREIGN KEY (plid_child)
    REFERENCES perujuk_luar(plid) ON DELETE RESTRICT ON UPDATE NO ACTION;
ALTER TABLE perujuk_luar_registrasi_ref
  ADD CONSTRAINT fk_plrr_mnpid FOREIGN KEY (mnpid)
    REFERENCES mst_nama_perujuk(mnpid) ON DELETE RESTRICT ON UPDATE NO ACTION;
-- FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
