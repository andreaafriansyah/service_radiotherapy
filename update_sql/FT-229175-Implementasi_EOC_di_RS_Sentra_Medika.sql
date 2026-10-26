-- ============================================================
-- 1. Master data & tabel inti Episode of Care (dari FT-219544)
-- ============================================================

create table mst_type_episodeofcare
(
  mteocid serial primary key,
  code    varchar(20) unique not null,
  display text,
  deskripsi text
);

comment on table mst_type_episodeofcare is 'mengikuti satusehat EpisodeOfCare.type';

insert into mst_type_episodeofcare (code, display, deskripsi)
values
  ('ANC', 'Antenatal Care', 'Masa Kehamilan'),
  ('PNC', 'Postnatal Care', 'Masa Nifas (pasca persalinan)'),
  ('Neonate', 'Neonate', 'Neonatus - Tumbuh kembang anak'),
  ('TB-SO', 'Tuberkulosis Sensitif Obat', NULL),
  ('TB-RO', 'Tuberkulosis Resisten Obat', NULL),
  ('hacc', 'Home and Community Care', NULL),
  ('pac', 'Post Acute Care', NULL),
  ('diab', 'Post coordinated diabetes program', NULL),
  ('da', 'Drug and alcohol rehabilitation', NULL)
;

create table episodeofcare
(
  eocid        serial primary key,
  pid          integer not null,

  create_at timestamp with time zone not null default now(),
  create_id integer,

  update_at timestamp with time zone,
  update_id integer,

  closed_at timestamp with time zone,
  closed_id integer,

  expire    bool not null default false,
  expire_at date,

  jenis        integer not null,
  status       integer,
  satusehat_id varchar(37),
  is_sync      bool not null default false,
  is_managed   bool
);

create index idx_episodeofcare_satusehat_id on episodeofcare using btree (satusehat_id);

comment on column episodeofcare.jenis is 'jenis eoc id dari mst_type_episodeofcare';
comment on column episodeofcare.status is 'status episode of care:
- 0 | active
- 1 | onhold    -- sementara tidak dilanjutkan atau dipause
- 2 | done      -- eoc selesai
- 3 | cancelled
';
comment on column episodeofcare.satusehat_id is 'id episode of care satusehat';

create table episodeofcare_log
(
  eoclid serial primary key,
  eocid  integer not null,

  regpid integer,
  status integer,
  message text,

  create_at timestamp with time zone default now(),

  constraint fk_eocid foreign key (eocid) references episodeofcare (eocid) on delete cascade
);
comment on column episodeofcare_log.status is 'status episode of care:
- 0 | active
- 1 | onhold    -- sementara tidak dilanjutkan atau dipause
- 2 | done      -- eoc selesai
- 3 | cancelled
';


CREATE TABLE department_episodeofcare (
  did     integer NOT NULL REFERENCES department(did) ON DELETE CASCADE,
  mteocid integer NOT NULL REFERENCES mst_type_episodeofcare(mteocid) ON DELETE CASCADE,
  PRIMARY KEY (did, mteocid)
);

COMMENT ON TABLE department_episodeofcare IS 'mapping langsung department -> jenis EpisodeOfCare yang boleh dimulai di department tsb (menggantikan mst_type_dept.mteocid/is_merged + mst_subtype_dept)';

-- ============================================================
-- 2. Linking regpatient <-> episodeofcare (dari FT-219544/FT-214367)
-- ============================================================

alter table regpatient
  add column eocid integer references episodeofcare(eocid) on delete set null,
  add column eocno integer,
  add constraint unq_eocid_eocno unique (eocid, eocno);

comment on column regpatient.eocid is 'id episode (episodeofcare)';
comment on column regpatient.eocno is 'urutan kunjungan eoc';

-- ============================================================
-- 2b. Kolom HPHT/HPL di patient_vital_signs
--    DICEK LANGSUNG ke DB dev (db_sentramedika, 2026-07-21): kolom ini BELUM ADA.
--    Dipakai satusehat.inc.php::askep_antenatal_load/save (baca+tulis HPHT/HPL pasien
--    hamil). Migration penambahan kolom ini di upstream tidak ketemu di update_sql/*
--    manapun (kemungkinan diterapkan manual di DB upstream, tidak ter-track di git) -
--    jadi definisi kolom ini hasil inferensi dari cara pakainya di kode, bukan copy
--    dari file SQL upstream. Cek lagi ke tim upstream kalau ragu.
-- ============================================================

alter table patient_vital_signs
  add column hpht date,
  add column hpl date,
  add column status_kehamilan varchar(50);

comment on column patient_vital_signs.hpht is 'hari pertama haid terakhir';
comment on column patient_vital_signs.hpl is 'hari perkiraan lahir';
comment on column patient_vital_signs.status_kehamilan is 'status kehamilan pasien, contoh: Pasien Hamil';

-- ============================================================
-- 3. Form Builder ANC hook mechanism (dari FT-193216)
--    askep_list.kode_askep_satusehat / is_satusehat sudah ada sejak FT-193716
-- ============================================================

ALTER TABLE askep_list
  ADD COLUMN hook_module text,
  ADD COLUMN hook_fn_load text,
  ADD COLUMN hook_fn_save text,
  ADD CONSTRAINT unq_kode_askep_satusehat UNIQUE (kode_askep_satusehat);

COMMENT ON COLUMN askep_list.hook_module IS 'module path teramedik, path diload menggunakan fungsi LoadClass, detail bisa dilihat lebih lanjut di patient_medical_document.inc.php -> _use_askep_hook';
COMMENT ON COLUMN askep_list.hook_fn_load IS 'fungsi yang akan dijalankan pada class, dijalankan saat askep dibuka';
COMMENT ON COLUMN askep_list.hook_fn_save IS 'fungsi yang akan dijalankan pada class, dijalankan saat askep disimpan';

CREATE INDEX idx_askep_list_hook_module ON askep_list USING btree (lower(hook_module));

UPDATE askep_list
SET hook_module = 'modules.satusehat',
  hook_fn_load = 'askep_antenatal_load',
  hook_fn_save = 'askep_antenatal_save'
WHERE is_satusehat = true
  AND kode_askep_satusehat = 'ANTENATALCARE';