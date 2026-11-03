-- FT-229176-TC91882-Mapping_Discount[AI] START
-- Master alasan diskon (dipakai untuk otorisasi diskon billing & payment)
CREATE SEQUENCE alasan_diskon_adid_seq;

CREATE TABLE alasan_diskon
(
    adid integer NOT NULL DEFAULT nextval('alasan_diskon_adid_seq'),
    alasan character varying(100),
    is_active boolean DEFAULT true,
    create_id integer,
    modify_id integer,
    create_time timestamp with time zone DEFAULT now(),
    modify_time timestamp with time zone,
    CONSTRAINT alasan_diskon_pkey PRIMARY KEY (adid)
);

ALTER SEQUENCE alasan_diskon_adid_seq OWNED BY alasan_diskon.adid;
-- FT-229176-TC91882-Mapping_Discount[AI] END


INSERT INTO appsubmodule (amid,modname,varname,description,varvalue,is_all,is_strict) VALUES
 (12,'alasan_diskon','','Setup > Alasan Diskon','',false,NULL);
