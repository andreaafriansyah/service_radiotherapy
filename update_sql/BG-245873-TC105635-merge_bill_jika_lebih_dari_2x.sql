-- BG-245873-TC105635-merge_bill_jika_lebih_dari_2x[AI] START
-- Riwayat merge bill per item (bill_patient_row), dipakai untuk menentukan registrasi asal
-- paling awal saat perhitungan PPN keluaran obat (merge lebih dari 1x: Rajal > IGD > Ranap).
-- from_regpid di bill_patient_row tetap diisi seperti sebelumnya (asal 1 tingkat sebelumnya).
--
-- Urutan deploy:
--   1. Jalankan file ini (tabel, trigger, backfill)
--   2. Deploy PHP
--   3. Jalankan ulang bagian BACKFILL (idempotent) untuk menangkap merge yang terjadi di antara langkah 1 & 2

BEGIN;

CREATE TABLE IF NOT EXISTS bill_patient_row_merge (
  bprmid        SERIAL PRIMARY KEY,
  bprid         INTEGER NOT NULL REFERENCES bill_patient_row(bprid) ON DELETE CASCADE,
  regpid_asal   INTEGER NOT NULL REFERENCES regpatient(regpid),
  regpid_tujuan INTEGER NOT NULL REFERENCES regpatient(regpid),
  create_id     INTEGER REFERENCES person(pid),
  create_time   TIMESTAMP DEFAULT NOW()
);

COMMENT ON TABLE bill_patient_row_merge IS 'Riwayat merge bill per bprid. Asal paling awal = record dengan bprmid terkecil';
COMMENT ON COLUMN bill_patient_row_merge.regpid_asal IS 'regpid item sebelum di-merge';
COMMENT ON COLUMN bill_patient_row_merge.regpid_tujuan IS 'regpid tujuan merge';
COMMENT ON COLUMN bill_patient_row_merge.create_id IS 'user yang melakukan merge';

CREATE INDEX IF NOT EXISTS idx_bill_patient_row_merge_bprid ON bill_patient_row_merge (bprid, bprmid);


-- TRIGGER: ambil dari versi production (Sentra Cibinong, 12-10-2026),
-- perubahan hanya pada blok "ppn keluaran ketika merge"
CREATE OR REPLACE FUNCTION public.fau_komponen_tarif()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
  mybahppercent NUMERIC;
  myjppercent NUMERIC;
  myotherpercent NUMERIC;
  ppn NUMERIC;
  cek_ranap BOOLEAN;
  cek_dept NUMERIC;
  myregpid_asal INTEGER;

BEGIN

	IF OLD.discount <> NEW.discount THEN
    	IF (NEW.potongan + NEW.amount + NEW.discount) = 0 THEN
        	NEW.kso = NEW.kso_orig;
        ELSE
	        NEW.kso = NEW.kso_orig  * (1 - (NEW.discount / (NEW.potongan + NEW.amount + NEW.discount)));
        END IF;
    END IF;

	-- perhitungan hanya jika ada perubahan discount
	IF NEW.sales_rs <> OLD.sales_rs AND NEW.discount <> OLD.discount THEN
		/*IF OLD.sales_rs_orig = 0 THEN
        	OLD.sales_rs_orig = 1;
        END IF;*/
		mybahppercent = OLD.sales_bahp_orig/OLD.sales_rs_orig;
		NEW.sales_bahp = mybahppercent * NEW.sales_rs;

		myjppercent = OLD.cost_jp_orig/OLD.sales_rs_orig;
		NEW.cost_jp = myjppercent * NEW.sales_rs;

		myotherpercent = OLD.cost_other_orig/OLD.sales_rs_orig;
		NEW.cost_other = myotherpercent * NEW.sales_rs;

		--RAISE EXCEPTION 'joko % : % , % ', NEW.description, NEW.sales_bahp , NEW.cost_jp, NEW.cost_other;
	END IF;

    -- ppn keluaran ketika merge
    -- BG-245873: asal = registrasi paling awal di riwayat merge (bill_patient_row_merge), fallback ke from_regpid
    IF OLD.regpid <> NEW.regpid AND NEW.bpid IS NULL AND NEW.bphid IN (16,29,30,40) THEN
        SELECT INTO myregpid_asal m.regpid_asal
        FROM bill_patient_row_merge m
        WHERE m.bprid = NEW.bprid
        ORDER BY m.bprmid
        LIMIT 1;

        myregpid_asal := COALESCE(myregpid_asal, NEW.from_regpid);

        IF myregpid_asal IS NOT NULL THEN
        	SELECT INTO cek_dept, cek_ranap current_dept_nr, is_inpatient FROM regpatient WHERE regpid = myregpid_asal;
            IF cek_ranap IS TRUE OR cek_dept = 18 THEN
            	SELECT INTO ppn persenip FROM mst_barang WHERE mbid = NEW.base_id LIMIT 1;
            ELSE
            	SELECT INTO ppn persenop FROM mst_barang WHERE mbid = NEW.base_id LIMIT 1;
            END IF;
            NEW.amount_tax := ppn;
        END IF;
    END IF;

    RETURN NEW;

END;
$function$;


-- BACKFILL (idempotent, aman dijalankan ulang)
-- tingkat-0: khusus obat yang sudah terlanjur di-merge 2x (asal resep hilang dari from_regpid),
-- asal diambil dari transaksi.noreg jika noreg = registrasi lain milik pasien yang sama.
-- create_time dibuat 1 detik lebih awal & dijalankan lebih dulu supaya bprmid-nya lebih kecil (asal paling awal)
INSERT INTO bill_patient_row_merge (bprid, regpid_asal, regpid_tujuan, create_id, create_time)
SELECT bpr.bprid, ra.regpid, bpr.from_regpid, p.pid, COALESCE(bpr.time_merge, NOW()) - INTERVAL '1 second'
FROM bill_patient_row bpr
JOIN transaksi_d d ON d.kode_trans_d = bpr.bill_id
JOIN transaksi t ON t.kode_trans = d.kode_trans
JOIN regpatient ra ON ra.regpid = t.noreg
JOIN regpatient rr ON rr.regpid = bpr.regpid AND rr.pid = ra.pid
LEFT JOIN person p ON p.pid = bpr.user_merge
WHERE bpr.bphid IN (16,29,30,40)
  AND bpr.from_regpid IS NOT NULL
  AND bpr.bpid IS NULL
  AND ra.regpid <> bpr.from_regpid
  AND ra.regpid <> bpr.regpid
  AND NOT EXISTS (SELECT 1 FROM bill_patient_row_merge m WHERE m.bprid = bpr.bprid);

-- tingkat-1: from_regpid -> regpid untuk semua item merge yang belum di-bill
INSERT INTO bill_patient_row_merge (bprid, regpid_asal, regpid_tujuan, create_id, create_time)
SELECT bpr.bprid, bpr.from_regpid, bpr.regpid, p.pid, COALESCE(bpr.time_merge, NOW())
FROM bill_patient_row bpr
LEFT JOIN person p ON p.pid = bpr.user_merge
WHERE bpr.from_regpid IS NOT NULL
  AND bpr.bpid IS NULL
  AND NOT EXISTS (SELECT 1 FROM bill_patient_row_merge m
                  WHERE m.bprid = bpr.bprid
                    AND m.regpid_asal = bpr.from_regpid
                    AND m.regpid_tujuan = bpr.regpid);

END;
-- BG-245873-TC105635-merge_bill_jika_lebih_dari_2x[AI] END
