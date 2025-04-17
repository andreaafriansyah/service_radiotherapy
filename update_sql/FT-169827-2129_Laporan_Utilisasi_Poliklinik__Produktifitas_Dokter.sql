INSERT INTO 
list_report_teramedik ("nama", "keterangan", "url", "create_id", 
"kelompok", "is_aktif", "status")
VALUES 
  (E'Laporan Utilitas Poliklinik', E'Laporan Utilitas dan Produktivitas Poliklnik', 
  E'?mod=report_pop&cmd=lap_utilitas_poliklinik', 1,  
  4, True, E'new');
  
INSERT INTO configs_rs ("confname", "data", "description", 
"data_type", "is_editable", "cgid", "is_show", "tipe_config")
VALUES 
  (E'poly_tindakan', 
  E'0,123,112,164,4,6,31,125,7,9,10,126,11,12,154,20,129,24,22,127,8,131,30,13,187,186,38,37', 
  E'Poliklinik dengan tindakan', 
  E'varchar (ex. 0,123)', True, 4, True, NULL);

INSERT INTO configs_rs ("confname", "data", "description", 
"data_type", "is_editable", "cgid", "is_show", "tipe_config")
VALUES 
  (E'poly_non_tindakan', 
  E'3,119,162,172,147,120,121,122,66,25,132,32,185,21,135,133,166,163,134,136,34,138,35,36,16', 
  E'Poliklinik tanpa tindakan', 
  E'varchar (ex. 3,119)', True, 4, True, NULL);
  


CREATE TABLE public.poly_lantai (
  plid SERIAL,
  plname VARCHAR NOT NULL,
  CONSTRAINT poly_lantai_pk PRIMARY KEY(plid)
) 
WITH (oids = false);

ALTER TABLE public.poly_lantai
  OWNER TO terakorp;
  
  

CREATE TABLE public.poly_ruang (
  prid SERIAL,
  plid INTEGER NOT NULL,
  prname VARCHAR NOT NULL,
  CONSTRAINT poly_ruang_unique UNIQUE(prid),
  CONSTRAINT poly_ruang_poly_lantai_fk FOREIGN KEY (plid)
    REFERENCES public.poly_lantai(plid)
    ON DELETE NO ACTION
    ON UPDATE NO ACTION
    NOT DEFERRABLE
) 
WITH (oids = false);

ALTER TABLE public.poly_ruang
  OWNER TO terakorp;
  
  
CREATE TABLE public.poly_utilisasi (
  puid SERIAL,
  dsid INTEGER NOT NULL,
  did INTEGER NOT NULL,
  prid INTEGER NOT NULL,
  plid INTEGER NOT NULL,
  start_time TIMESTAMP WITHOUT TIME ZONE NOT NULL,
  pause_time TIMESTAMP WITHOUT TIME ZONE,
  stop_time TIMESTAMP WITHOUT TIME ZONE,
  is_paused BOOLEAN DEFAULT false NOT NULL,
  pause_log JSONB,
  create_id INTEGER NOT NULL,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now() NOT NULL,
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE,
  CONSTRAINT poly_utilisasi_pk PRIMARY KEY(puid)
) 
WITH (oids = false);

ALTER TABLE public.poly_utilisasi
  OWNER TO terakorp;


ALTER TABLE public.doctor_schedule
ADD COLUMN prid INTEGER

ALTER TABLE public.doctor_schedule
ADD CONSTRAINT doctor_schedule_poly_ruang_fk FOREIGN KEY (prid)
REFERENCES public.poly_ruang(prid)
ON DELETE NO ACTION
ON UPDATE NO ACTION
NOT DEFERRABLE

ALTER TABLE public.doctor_schedule_backup
ADD COLUMN prid INTEGER