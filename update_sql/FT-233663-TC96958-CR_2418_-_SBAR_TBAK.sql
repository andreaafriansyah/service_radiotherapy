-- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
-- Tabel baru untuk form SBAR (Medical Notes) + checklist TBAK & log verifikasi/revisi
-- (ditampilkan di Catatan Terintegrasi), plus tabel backup untuk hapus SBAR.
CREATE SEQUENCE sbar_sbarid_seq;
CREATE TABLE sbar
(
    sbarid                      bigint NOT NULL DEFAULT nextval('sbar_sbarid_seq'::regclass),
    regpid                      integer NOT NULL,
    situation                   text,
    background                  text,
    assesment                   text,
    recommendation              text,
    need_verif                  boolean DEFAULT true,
    verifikator_id              integer,
    cara_pemberian_instruksi    character varying(20) DEFAULT 'Telepon',
    tbak_baca_ulang             boolean DEFAULT false,
    tbak_konfirmasi             boolean DEFAULT false,
    create_id                   integer,
    create_time                 timestamp without time zone DEFAULT now(),
    modify_id                   integer,
    modify_time                 timestamp without time zone,
    CONSTRAINT sbar_pkey PRIMARY KEY (sbarid)
);
ALTER SEQUENCE sbar_sbarid_seq OWNED BY sbar.sbarid;
CREATE INDEX idx_sbar_regpid ON sbar (regpid);
COMMENT ON COLUMN sbar.need_verif IS 'Apakah SBAR membutuhkan Dokter Verifikator?';
COMMENT ON COLUMN sbar.verifikator_id IS 'fk ke person.pid - dokter yang berhak Konfirmasi/Verifikasi & Revisi TBAK, default DPJP';
COMMENT ON COLUMN sbar.cara_pemberian_instruksi IS 'Lisan / Telepon';
COMMENT ON COLUMN sbar.tbak_baca_ulang IS 'checklist TBAK - Baca Ulang; default dari jawaban readback di Review SBAR, bisa dicentang manual di Catatan Terintegrasi';
COMMENT ON COLUMN sbar.tbak_konfirmasi IS 'checklist TBAK - Konfirmasi/Verifikasi; hanya bisa dicentang oleh verifikator_id';

CREATE SEQUENCE sbar_backup_sbbid_seq;
CREATE TABLE sbar_backup
(
    sbbid                       bigint NOT NULL DEFAULT nextval('sbar_backup_sbbid_seq'::regclass),
    sbarid                      bigint NOT NULL,
    regpid                      integer NOT NULL,
    situation                   text,
    background                  text,
    assesment                   text,
    recommendation              text,
    need_verif                  boolean,
    verifikator_id              integer,
    cara_pemberian_instruksi    character varying(20),
    tbak_baca_ulang             boolean,
    tbak_konfirmasi             boolean,
    create_id                   integer,
    create_time                 timestamp without time zone,
    modify_id                   integer,
    modify_time                 timestamp without time zone,
    delete_id                   integer,
    delete_time                 timestamp without time zone,
    CONSTRAINT sbar_backup_pkey PRIMARY KEY (sbbid)
);
ALTER SEQUENCE sbar_backup_sbbid_seq OWNED BY sbar_backup.sbbid;

-- Log riwayat Verifikasi/Revisi TBAK per entri SBAR (bisa lebih dari 1 kali revisi)
CREATE SEQUENCE sbar_log_id_seq;
CREATE TABLE sbar_log
(
    id            bigint NOT NULL DEFAULT nextval('sbar_log_id_seq'::regclass),
    sbarid        bigint NOT NULL,
    tipe          character varying(20) NOT NULL,
    catatan       text,
    create_id     integer,
    create_time   timestamp without time zone DEFAULT now(),
    CONSTRAINT sbar_log_pkey PRIMARY KEY (id)
);
ALTER SEQUENCE sbar_log_id_seq OWNED BY sbar_log.id;
CREATE INDEX idx_sbar_log_sbarid ON sbar_log (sbarid);
COMMENT ON COLUMN sbar_log.tipe IS 'verifikasi / revisi';
-- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END
