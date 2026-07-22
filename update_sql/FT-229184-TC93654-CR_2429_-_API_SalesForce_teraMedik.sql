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
