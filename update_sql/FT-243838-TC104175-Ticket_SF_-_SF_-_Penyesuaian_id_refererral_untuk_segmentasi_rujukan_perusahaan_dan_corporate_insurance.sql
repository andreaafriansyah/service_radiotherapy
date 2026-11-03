BEGIN;
CREATE TABLE IF NOT EXISTS public.perujuk_luar_perusahaan_relasi (
  plprid SERIAL,
  mcid INTEGER NOT NULL,
  plid INTEGER NOT NULL,
  create_id INTEGER,
  create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
  modify_id INTEGER,
  modify_time TIMESTAMP WITHOUT TIME ZONE,
  is_del BOOLEAN DEFAULT false,
  CONSTRAINT pk_perujuk_luar_perusahaan_relasi PRIMARY KEY(plprid),
  CONSTRAINT fk_perujuk_luar_perusahaan_relasi_mcid FOREIGN KEY (mcid) REFERENCES mst_coorporate_insurance(mcid),
  CONSTRAINT fk_perujuk_luar_perusahaan_relasi_plid FOREIGN KEY (plid) REFERENCES perujuk_luar(plid),
  CONSTRAINT uq_perujuk_luar_perusahaan_relasi_pair UNIQUE (mcid, plid)
)
WITH (oids = false);

ALTER TABLE public.perujuk_luar_perusahaan_relasi
  OWNER TO terakorp;
END;

-- FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] START
-- relasi corporate <-> perujuk wajib 1 ke 1 (hanya untuk mapping yang aktif, karena tabel memakai soft-delete is_del)
BEGIN;
CREATE UNIQUE INDEX IF NOT EXISTS uq_perujuk_luar_perusahaan_relasi_mcid_aktif
  ON public.perujuk_luar_perusahaan_relasi (mcid) WHERE is_del IS NOT TRUE;
CREATE UNIQUE INDEX IF NOT EXISTS uq_perujuk_luar_perusahaan_relasi_plid_aktif
  ON public.perujuk_luar_perusahaan_relasi (plid) WHERE is_del IS NOT TRUE;
END;
-- FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] END
