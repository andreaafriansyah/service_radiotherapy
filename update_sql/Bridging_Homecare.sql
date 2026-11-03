-- Bridging_Homecare[AI] START
-- API Homecare (api.php?mod=api&cmd=...Homecare): tabel log + config.
-- Aman dijalankan berulang (IF NOT EXISTS / WHERE NOT EXISTS). Tanpa UPDATE/DELETE data lama.

-- 1. Tabel log API Homecare — satu baris per request, semua endpoint homecare
CREATE TABLE IF NOT EXISTS public.homecare_api_log (
	hcalid serial4 NOT NULL,
	request_id varchar(32) NOT NULL,        -- id unik per request (16 hex), untuk penelusuran
	api_name varchar(60) NOT NULL,          -- nilai parameter cmd tanpa prefix sub_ (mis. act_regpatient_homecare)
	http_method varchar(10) NULL,
	endpoint text NULL,                     -- REQUEST_URI (password/token di query string disamarkan)
	client_ip varchar(64) NULL,
	request_body text NULL,                 -- body JSON / parameter; field pass/password/token disamarkan ***
	http_code int4 NULL,
	is_success bool NULL,
	response_body text NULL,                -- dipotong sesuai config hc_api_log_maxlen
	message text NULL,
	duration_ms int4 NULL,
	create_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	CONSTRAINT homecare_api_log_pkey PRIMARY KEY (hcalid)
);

CREATE INDEX IF NOT EXISTS idx_homecare_api_log_create_time ON public.homecare_api_log USING btree (create_time);
CREATE INDEX IF NOT EXISTS idx_homecare_api_log_api_name ON public.homecare_api_log USING btree (api_name, create_time);

-- 2. Config (configs_rs, cgid 13 = grup config API/integrasi). Nilai awal = nilai yang dulu di-hardcode di kode.
INSERT INTO configs_rs (confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config)
SELECT v.confname, v.data, v.description, v.data_type, true, 13, true, NULL
FROM (VALUES
	('hc_api_user_id',        '-845', 'API Homecare: pid user sistem untuk create_id/modify_id data yang dibuat lewat API', 'integer'),
	('hc_api_delete_id',      '-81',  'API Homecare: delete_id saat perjanjian dipindah ke perjanjian_for_backup setelah registrasi', 'integer'),
	('hc_api_bphid_tindakan', '20',   'API Homecare: bphid (header billing) untuk tindakan', 'integer'),
	('hc_api_bphid_paket',    '31',   'API Homecare: bphid (header billing) untuk paket', 'integer'),
	('hc_api_paket_fgid',     '1',    'API Homecare: fgid tarif paket (paket_tarif.fgid)', 'integer'),
	('hc_api_prid_list',      '180,181,183', 'API Homecare: daftar prid paket yang ditampilkan di get_list_paket_homecare (pisahkan koma)', 'text (pisahkan dengan koma)'),
	('hc_api_nurse_did',      '161',  'API Homecare: did (departemen) perawat homecare di doctor_dept saat registrasi perawat', 'integer'),
	('hc_api_excl_did',       '384,374,323,376,377,378,375,29,66,67,18,304,311,303,308,309,340,310,307,306,302,54', 'API Homecare: daftar did yang disembunyikan di get_schedule_doctor_homecare (pisahkan koma)', 'text (pisahkan dengan koma)'),
	('hc_api_booking_prefix', 'HC',   'API Homecare: awalan kode booking (HC + ddmmYYYY + 4 karakter acak)', 'string'),
	('hc_api_auth',           'f',    'API Homecare: t = wajib Basic Auth (secret_user/secret_pass), f = tanpa autentikasi (perilaku lama)', 'boolean (t/f)'),
	('hc_api_log',            't',    'API Homecare: t = catat tiap request ke homecare_api_log, f = matikan log', 'boolean (t/f)'),
	('hc_api_log_maxlen',     '20000','API Homecare: batas karakter request/response yang disimpan di log (minimal 1000)', 'integer')
) AS v(confname, data, description, data_type)
WHERE NOT EXISTS (SELECT 1 FROM configs_rs c WHERE c.confname = v.confname);

-- Pembersihan log lama (jalankan manual/berkala sesuai kebijakan RS, contoh simpan 90 hari):
-- DELETE FROM homecare_api_log WHERE create_time < now() - interval '90 days';
-- Bridging_Homecare[AI] END
