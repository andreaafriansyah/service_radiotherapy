-- FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] START
-- Tambah field penanda GL/BA/PKS di insurance_firm (integrasi Salesforce - teraMedik)
BEGIN;
ALTER TABLE insurance_firm
	ADD COLUMN IF NOT EXISTS is_gl boolean DEFAULT false,
	ADD COLUMN IF NOT EXISTS is_ba boolean DEFAULT false,
	ADD COLUMN IF NOT EXISTS is_pks boolean DEFAULT false;
END;

-- Tabel mapping many-to-many perujuk_luar (institusi) <-> perujuk_luar (contact/dokter/private insurance)
-- 1 institusi bisa di-mapping ke lebih dari 1 contact, jadi tidak dipakai kolom parent_id (one-to-many) di perujuk_luar
BEGIN;
CREATE TABLE IF NOT EXISTS public.perujuk_luar_relasi (
  plrid SERIAL,
  plid_parent INTEGER NOT NULL,
  plid_child INTEGER NOT NULL,
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE,
  is_del BOOLEAN DEFAULT false,
  CONSTRAINT pk_perujuk_luar_relasi PRIMARY KEY(plrid),
  CONSTRAINT fk_perujuk_luar_relasi_parent FOREIGN KEY (plid_parent) REFERENCES perujuk_luar(plid),
  CONSTRAINT fk_perujuk_luar_relasi_child FOREIGN KEY (plid_child) REFERENCES perujuk_luar(plid),
  CONSTRAINT ck_perujuk_luar_relasi_no_self_ref CHECK (plid_parent <> plid_child),
  CONSTRAINT uq_perujuk_luar_relasi_pair UNIQUE (plid_parent, plid_child)
)
WITH (oids = false);

ALTER TABLE public.perujuk_luar_relasi
  OWNER TO terakorp;
END;

-- Tambah kolom plrid di perujuk_luar_registrasi_ref: snapshot mapping (perujuk_luar_relasi) mana yang berlaku
-- saat registrasi tsb dibuat, supaya laporan historis tetap akurat walau mapping-nya nanti di-nonaktifkan (is_del)
BEGIN;
ALTER TABLE perujuk_luar_registrasi_ref
	ADD COLUMN IF NOT EXISTS plrid integer;
ALTER TABLE perujuk_luar_registrasi_ref
	ADD CONSTRAINT fk_perujuk_luar_registrasi_ref_plrid FOREIGN KEY (plrid) REFERENCES perujuk_luar_relasi(plrid);
END;

-- Guarantor sekarang langsung ke mst_insurance (FASKES/PERUSAHAAN) atau mst_coorporate_insurance (CORPORATE_INSURANCE/PRIVATE_INSURANCE),
-- bukan lagi ke insurance_firm_verification (tabel itu dihapus dari script ini, tidak jadi dipakai)
BEGIN;
ALTER TABLE mst_insurance
	ADD COLUMN IF NOT EXISTS phone_number character varying,
	ADD COLUMN IF NOT EXISTS address text;
ALTER TABLE mst_coorporate_insurance
	ADD COLUMN IF NOT EXISTS phone_number character varying,
	ADD COLUMN IF NOT EXISTS address text;
END;

-- Seed akun sistem "user_api_salesforce" (dipakai sebagai create_id oleh endpoint sf_add_referrer_and_firm),
-- pola sama seperti akun 'by.chatbot' yang sudah ada di beberapa site lain.
-- pid dibuat lebih kecil dari MIN(pid) yang ada supaya tidak bentrok (konvensi ID akun sistem = negatif).
-- login_pass diisi hash acak & is_lock=true supaya akun ini tidak bisa dipakai login sungguhan, murni referensi create_id.
BEGIN;
DO $$
DECLARE
	v_pid integer;
BEGIN
	IF NOT EXISTS (SELECT 1 FROM web_users WHERE login_name = 'user_api_salesforce') THEN
		SELECT MIN(pid) - 1 INTO v_pid FROM person;

		INSERT INTO person (pid, name_real, sex, is_emp, is_doctor, is_nurse, is_del, history)
		VALUES (v_pid, 'User Api Salesforce', 'L', false, false, false, false, 'Akun sistem untuk integrasi API Salesforce (sf_add_referrer_and_firm)');

		INSERT INTO web_users (pid, login_name, login_pass, status, is_admin, is_lock, is_del)
		VALUES (v_pid, 'user_api_salesforce', md5('user_api_salesforce_disabled_' || now()::text), 'active', false, true, false);
	END IF;
END $$;
END;

-- Hak akses baru untuk halaman monitoring mapping Insurance/Corporate Insurance (mod=penjamin&cmd=penjamin_verifikasi_list),
-- ditaruh di bawah modul Master Data (amid=16), supaya bisa diatur per-user/per-group lewat menu setting hak akses seperti biasa.
BEGIN;
INSERT INTO appsubmodule (amid, modname, varname, description, varvalue, is_all)
SELECT 16, 'penjamin', 'cmd', 'Penjamin > Monitoring Mapping Insurance/Corporate Insurance (Salesforce)', 'cmd=penjamin_verifikasi_list', false
WHERE NOT EXISTS (
	SELECT 1 FROM appsubmodule WHERE modname = 'penjamin' AND varname = 'cmd' AND varvalue = 'cmd=penjamin_verifikasi_list'
);
END;
-- FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END
