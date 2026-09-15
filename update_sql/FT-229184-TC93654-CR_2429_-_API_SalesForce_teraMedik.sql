BEGIN;
CREATE TABLE public.insurance_firm_verification (
  ifvid SERIAL,
  ifirm_id BIGINT,
  ifirm_name VARCHAR(64) NOT NULL,
  ftid INTEGER NOT NULL,
  addr_email VARCHAR,
  phone_main VARCHAR,
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  tpa_id INTEGER,
  type_tpa INTEGER,
  is_cob BOOLEAN DEFAULT false,
  type_cob INTEGER,
  gl BOOLEAN,
  ba BOOLEAN,
  pks BOOLEAN,
  CONSTRAINT pk_insurance_firm_verification PRIMARY KEY(ifvid)
) 
WITH (oids = false);

ALTER TABLE public.insurance_firm_verification
  OWNER TO terakorp;
END;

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
-- FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END
