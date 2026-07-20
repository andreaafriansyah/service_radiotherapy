-- FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
BEGIN;

ALTER TABLE referrer_dept ADD COLUMN is_active boolean NOT NULL DEFAULT true;

-- Nonaktifkan seluruh kategori Asal Rujukan lama (tidak dihapus, karena rdid dipakai sebagai FK di regpatient.rdid)
UPDATE referrer_dept SET is_active = false;

-- Aktifkan kembali KOMUNITAS yang sudah ada (dipakai ulang, bukan baris baru)
UPDATE referrer_dept SET is_active = true WHERE deptname = 'KOMUNITAS';

-- Kategori Asal Rujukan baru sesuai revisi
INSERT INTO referrer_dept (deptname, is_active) VALUES
    ('DOKTER', true),
    ('FASKES', true),
    ('PERUSAHAAN', true),
    ('CORPORATE INSURANCE', true),
    ('PRIVATE INSURANCE', true);

ALTER TABLE public.referrer_dept
  ADD COLUMN parent_id BIGINT;

COMMENT ON COLUMN public.referrer_dept.parent_id
IS 'relasi ke referrer_dept.rdid';

ALTER TABLE public.referrer_dept
  ADD CONSTRAINT referrer_dept_fk FOREIGN KEY (rdid)
    REFERENCES public.referrer_dept(rdid)
    ON DELETE RESTRICT
    ON UPDATE NO ACTION
    NOT DEFERRABLE;
END;
-- FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END

-- FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START (bagian 2 - sub tipe rujukan)
BEGIN;

-- Perbaikan FK constraint yang salah (rdid mengacu ke rdid sendiri, seharusnya parent_id -> rdid)
ALTER TABLE public.referrer_dept DROP CONSTRAINT referrer_dept_fk;
ALTER TABLE public.referrer_dept
  ADD CONSTRAINT referrer_dept_fk FOREIGN KEY (parent_id)
    REFERENCES public.referrer_dept(rdid)
    ON DELETE RESTRICT
    ON UPDATE NO ACTION
    NOT DEFERRABLE;

-- Sub Tipe FASKES: pakai ulang row lama supaya data histori (RUMAH SAKIT 645, KLINIK 545, PUSKESMAS 192) tetap konsisten
UPDATE referrer_dept SET parent_id = 20, is_active = true WHERE rdid IN (1, 2, 4); -- RUMAH SAKIT, PUSKESMAS, KLINIK

-- Sub Tipe FASKES baru
INSERT INTO referrer_dept (deptname, is_active, parent_id) VALUES
    ('BIDAN', true, 20);

-- Sub Tipe KOMUNITAS baru
INSERT INTO referrer_dept (deptname, is_active, parent_id) VALUES
    ('SEKOLAH/LEMBAGA PENDIDIKAN', true, 6),
    ('OLAHRAGA', true, 6),
    ('TEMPAT IBADAH', true, 6),
    ('KESEHATAN', true, 6),
    ('NASABAH PRIORITAS BANK', true, 6),
    ('HOBBY', true, 6),
    ('PENSIUNAN', true, 6),
    ('PROFESI', true, 6),
    ('LAINNYA', true, 6);

END;
-- FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END (bagian 2)

-- FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START (bagian 3 - masterdata nama perujuk)
BEGIN;

-- Masterdata nama orang yang merujuk (bisa dipakai berkali-kali, dimapping ke banyak perujuk_luar/institusi)
CREATE TABLE mst_nama_perujuk (
    mnpid SERIAL PRIMARY KEY,
    nama_perujuk VARCHAR(200) NOT NULL,
    create_id INTEGER,
    modify_id INTEGER,
    create_time TIMESTAMP DEFAULT now(),
    modify_time TIMESTAMP
);
ALTER TABLE public.mst_nama_perujuk
  OWNER TO terakorp;

-- Relasi Nama Perujuk <-> Institusi (perujuk_luar). 1 institusi tidak boleh mapping nama yang sama 2x.
CREATE TABLE perujuk_luar_nama_perujuk_ref (
    plnprid SERIAL PRIMARY KEY,
    plid INTEGER NOT NULL REFERENCES perujuk_luar(plid) ON DELETE RESTRICT,
    mnpid INTEGER NOT NULL REFERENCES mst_nama_perujuk(mnpid) ON DELETE RESTRICT,
    UNIQUE (plid, mnpid)
);
ALTER TABLE public.perujuk_luar_nama_perujuk_ref
  OWNER TO terakorp;

-- Relasi registrasi (regpatient) <-> Asal Rujukan yang dipakai saat registrasi.
-- rdid = Asal Rujukan / Sub Asal Rujukan (leaf) - selalu terisi.
-- plnprid = mapping institusi+nama perujuk spesifik - hanya terisi kalau Asal Rujukan itu punya institusi
-- (PERUSAHAAN/CORPORATE INSURANCE tidak punya institusi, jadi plnprid NULL, cukup rdid saja yang tercatat).
CREATE TABLE perujuk_luar_registrasi_ref (
    plrrid SERIAL PRIMARY KEY,
    plnprid INTEGER REFERENCES perujuk_luar_nama_perujuk_ref(plnprid) ON DELETE RESTRICT,
    rdid INTEGER NOT NULL REFERENCES referrer_dept(rdid) ON DELETE RESTRICT,
    regpid INTEGER NOT NULL REFERENCES regpatient(regpid) ON DELETE CASCADE
);
ALTER TABLE public.perujuk_luar_registrasi_ref
  OWNER TO terakorp;

END;
-- FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END (bagian 3)

-- FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START (bagian 4 - urutan tampil Asal Rujukan/Sub Asal Rujukan)
BEGIN;

ALTER TABLE public.referrer_dept ADD COLUMN urutan INTEGER NOT NULL DEFAULT 0;

COMMENT ON COLUMN public.referrer_dept.urutan
IS 'urutan tampil combo Asal Rujukan / Sub Asal Rujukan, diurutkan dari kecil ke besar';

END;
-- FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END (bagian 4)
