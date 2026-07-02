-- FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] START
-- Integrasi CT SIM teraMedik - PACS
-- 1. Flagging PACS (gambar) & Ekspertise (hasil) pada masterdata radioterapi
ALTER TABLE radio_therapy_setup ADD COLUMN IF NOT EXISTS is_pacs boolean DEFAULT false;       -- flag "gambar" / PACS
ALTER TABLE radio_therapy_setup ADD COLUMN IF NOT EXISTS is_ekspertise boolean DEFAULT false;  -- flag "hasil" / ekspertise

COMMENT ON COLUMN radio_therapy_setup.is_pacs IS 'Flag bridging gambar PACS untuk parameter radioterapi';
COMMENT ON COLUMN radio_therapy_setup.is_ekspertise IS 'Flag bridging hasil/ekspertise untuk parameter radioterapi';

-- 2. Config untuk menonaktifkan tombol view (antisipasi server vendor bermasalah)
--    'f' = tombol disembunyikan, 't' = tombol tampil
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('radiotherapy_view_pacs','t','Config untuk mengaktifkan/menonaktifkan fitur view PACS radiotheraphy',NULL,true,4,true,NULL);

INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('radiotherapy_view_ekspertise','t','Config untuk mengaktifkan/menonaktifkan fitur view ekspertise radiotheraphy',NULL,true,4,true,NULL);

-- 3. Placeholder API ekspertise (diisi saat dokumentasi API tersedia)
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('radiotherapy_ekspertise_api_url','','URL API brigding dengan portal untuk radiotheraphy',NULL,true,4,true,NULL);

INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('radiotherapy_eks_api_token','','Token API brigding dengan portal untuk radiotheraphy',NULL,true,4,true,NULL);
-- FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] END
