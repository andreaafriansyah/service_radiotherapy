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

-- Tambah relasi parent_id di perujuk_luar, untuk kebutuhan link institutions bersegment DOKTER ke contact (perujuk_luar) induknya
BEGIN;
ALTER TABLE perujuk_luar
	ADD COLUMN IF NOT EXISTS parent_id bigint;
END;
-- FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END
