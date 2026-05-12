BEGIN;

INSERT INTO configs_rs ("confname", "data", "description", "data_type", "is_editable", "cgid", "is_show", "tipe_config", "bid", "show_admin", "log")
VALUES 
  (E'status_pengiriman_radiologi', E't', E'Status Pengiriman Resources Radiologi', E'boolean', True, 3, True, E'satusehat', 1, NULL, NULL),
  (E'radiologi_dicom_router_as_mwl', E't', E'konfigurasi penggunaan dicom router sebagai MWL', E'boolean', True, 3, True, E'satusehat', 1, NULL, NULL);

ALTER TABLE public.regpatient
    ADD COLUMN IF NOT EXISTS satusehat BOOLEAN DEFAULT FALSE;

COMMENT ON COLUMN public.regpatient.satusehat IS
    'Menandakan apakah data radiologi pasien akan dikirim ke SATUSEHAT saat konfirmasi.';

CREATE TABLE public.logsatusehat_manual (
  id BIGSERIAL,
  api VARCHAR(500),
  tipe VARCHAR,
  id_satusehat VARCHAR(1000),
  id_table VARCHAR,
  id_referensi TEXT,
  field_referensi VARCHAR(100),
  regpid VARCHAR(100),
  status_kirim BOOLEAN DEFAULT false NOT NULL,
  data_request TEXT,
  waktu_terkirim TIMESTAMP(0) WITHOUT TIME ZONE,
  url VARCHAR(1000),
  status_code VARCHAR(1000),
  http_method VARCHAR(255),
  resp_error TEXT,
  raw_data TEXT,
  satusehat_resp TEXT,
  create_id INTEGER,
  created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT now() NOT NULL,
  updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT now() NOT NULL,
  is_completed BOOLEAN DEFAULT false,
  id_radiology UUID,
  CONSTRAINT logsatusehat_manual_pkey PRIMARY KEY(id)
) 
WITH (oids = false);

INSERT INTO public.configs_rs
(confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config)
VALUES
('radiologi_acsn_field', '', 'konfigurasi untuk kustomisasi lokasi dengan format tabel.kolom atau kolom saja apabila kolom berasal dari tabel radiologi_order; dipakai sebagai ACSN untuk kebutuhan pengiriman satusehat, jika acession number custom', 'string', true, 3, true, 'satusehat'),
('radiologi_dicom_router_url', '', 'alamat url dicom router', 'string', true, 3, true, 'satusehat');
END;