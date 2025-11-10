BEGIN ;

ALTER TABLE icd10 ADD COLUMN validcode bool DEFAULT FALSE NOT NULL;
ALTER TABLE icd10 ADD COLUMN accpdx bool DEFAULT FALSE NOT NULL;
ALTER TABLE icd10 ADD COLUMN im bool DEFAULT FALSE NOT NULL;
ALTER TABLE icd10 ADD COLUMN asterisk bool DEFAULT FALSE NOT NULL;
ALTER TABLE icd10 ADD COLUMN validcode_inacbg bool DEFAULT FALSE NOT NULL;
ALTER TABLE icd9_rel ADD COLUMN im bool DEFAULT FALSE NOT NULL;
ALTER TABLE icd9_rel ADD COLUMN validcode bool DEFAULT FALSE NOT NULL;
ALTER TABLE icd9_rel ADD COLUMN validcode_inacbg bool DEFAULT FALSE NOT NULL;

ALTER TABLE history_cbg ADD CONSTRAINT history_cbg_pkey PRIMARY KEY (hcbgid);

ALTER TABLE history_cbg ADD COLUMN icd10_idrg varchar;
ALTER TABLE history_cbg ADD COLUMN icd9_idrg varchar;
ALTER TABLE history_cbg ADD COLUMN is_final_idrg bool DEFAULT FALSE NOT NULL;
ALTER TABLE history_cbg ADD COLUMN is_final_inacbg bool DEFAULT FALSE NOT NULL;
ALTER TABLE history_cbg ADD COLUMN create_id int4 NULL;
ALTER TABLE history_cbg ADD COLUMN create_time timestamptz NULL;
ALTER TABLE history_cbg ADD COLUMN modify_id int4 NULL;
ALTER TABLE history_cbg ADD COLUMN modify_time timestamptz NULL;
ALTER TABLE history_cbg ADD COLUMN is_claim_send bool DEFAULT FALSE NOT NULL;

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
VALUES ('link_eclaim_dev', 'http://192.168.0.18/E-Klaim/ws.php?mode=debug', 'link EKLAIM development', 'link INACBGS', 't', 22, 't');
INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
VALUES ('is_eclaim_prod', 'f', 'kondisi link eklaim prod atau dev', '', 't', 22, 't');

ALTER TABLE public.regpatient
  ADD COLUMN tipe_meninggal_covid VARCHAR;

ALTER TABLE public.verifikasi_bpjs
  ADD COLUMN hak_kelas_peserta VARCHAR;

CREATE OR REPLACE FUNCTION public.rekap_pasien_covid_tr (
)
RETURNS trigger AS'
DECLARE
	--backup
BEGIN
  IF TG_OP = ''UPDATE'' THEN
  	
    INSERT INTO rekap_pasien_covid_backup SELECT * FROM rekap_pasien_covid WHERE rsoid=OLD.rsoid;
  
  END IF;
   
    RETURN NEW;
END;
'LANGUAGE 'plpgsql'
VOLATILE
CALLED ON NULL INPUT
SECURITY INVOKER
COST 100;
CREATE TABLE public.rekap_pasien_covid (
  rsoid SERIAL,
  regpid INTEGER,
  tpcroid INTEGER,
  jkroid INTEGER,
  tdklanjut VARCHAR,
  jenisventi VARCHAR,
  jrroid INTEGER,
  create_id INTEGER,
  create_time DATE DEFAULT now(),
  modify_id INTEGER,
  modify_time DATE DEFAULT now(),
  CONSTRAINT rekap_pasien_covid_pkey PRIMARY KEY(rsoid)
) 
WITH (oids = false);

COMMENT ON COLUMN public.rekap_pasien_covid.tdklanjut
IS '1=Rawat Inap 
2=Rawat Jalan
3=Dirujuk 
4=Meninggal
5=Kirim IGD
6=Rawat Jalan';

COMMENT ON COLUMN public.rekap_pasien_covid.jenisventi
IS '1=Ventilator
2=Non Ventilator';

CREATE TRIGGER rekap_pasien_covid_tr
  BEFORE UPDATE 
  ON public.rekap_pasien_covid FOR EACH ROW 
  EXECUTE PROCEDURE public.rekap_pasien_covid_tr();
END ;