-- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] START
-- Koreksi data bill_patient_row paket MCU (tindakan bphid 3 & radiologi bphid 5)
-- yang cost_dr/sales_rs/*_orig-nya tidak sama dengan harga paket.
-- Jalankan SETELAH 2 fungsi trigger di update_sql/ terpasang.
-- Batas tanggal input_date >= '2026-10-01' -> sesuaikan bila perlu.
-- Hanya baris tanpa diskon (bill_type 'n', discount 0).

------------------------------------------------------------------------
-- TAHAP 1. PREVIEW (SELECT) — baris yang akan dikoreksi + status AP dokter
------------------------------------------------------------------------

-- 1a. Tindakan MCU
SELECT a.bprid, a.no_reg, a.bpid, a.description, a.doctor_id,
       a.cost_dr, a.sales_rs, a.cost_jp, a.cost_dr_orig, a.sales_rs_orig, a.cost_jp_orig,
       (CASE WHEN COALESCE(pt.persentase_pengurang_tarif,0) > 0 THEN 0 ELSE h.cost_dr END) AS new_cost_dr,
       h.sales_rs + COALESCE(h.cost_jp,0) AS new_sales_rs,
       COALESCE(h.cost_jp,0) AS new_cost_jp,
       ap.amsid, ap.status AS ap_status, ap.amount_paid
FROM bill_patient_row a
JOIN patient_tindakan pt ON (a.bphid = 3 AND a.bill_id = pt.ptid AND pt.is_mcu = 't')
JOIN mcu_dokter md ON (md.mcudid = pt.mcudid)
JOIN mcu_paket_d h ON (h.mpdid = md.mpdid)
LEFT JOIN ap_medical_service ap ON (ap.bpid = a.bpid AND ap.pid = a.doctor_id)
WHERE a.input_date >= '2026-10-01'
  AND a.bill_type = 'n' AND COALESCE(a.discount,0) = 0
  AND (   a.cost_dr       <> (CASE WHEN COALESCE(pt.persentase_pengurang_tarif,0) > 0 THEN 0 ELSE h.cost_dr END)
       OR a.sales_rs      <> h.sales_rs + COALESCE(h.cost_jp,0)
       OR a.cost_dr_orig  <> (CASE WHEN COALESCE(pt.persentase_pengurang_tarif,0) > 0 THEN 0 ELSE h.cost_dr END)
       OR a.sales_rs_orig <> h.sales_rs + COALESCE(h.cost_jp,0))
ORDER BY a.input_date, a.bprid;

-- 1b. Radiologi MCU
SELECT a.bprid, a.no_reg, a.bpid, a.description, a.doctor_id,
       a.cost_dr, a.sales_rs, a.cost_jp, a.cost_dr_orig, a.sales_rs_orig, a.cost_jp_orig,
       (CASE WHEN COALESCE(ro.persentase_pengurang_tarif,0) > 0 THEN 0 ELSE c.cost_dr END) AS new_cost_dr,
       c.sales_rs + COALESCE(c.cost_jp,0) AS new_sales_rs,
       COALESCE(c.cost_jp,0) AS new_cost_jp,
       ap.amsid, ap.status AS ap_status, ap.amount_paid
FROM bill_patient_row a
JOIN radiologi_order ro ON (a.bphid = 5 AND ro.roid = a.bill_id AND ro.is_mcu = 't')
JOIN mcu_pasien mp ON (mp.regpid = ro.regpid)
JOIN mcu_paket_d b ON (b.mpid = mp.mpid AND b.mmid = -2)
JOIN mcu_paket_list c ON (c.mpdid = b.mpdid AND c.rsid = ro.rsid)
LEFT JOIN ap_medical_service ap ON (ap.bpid = a.bpid AND ap.pid = a.doctor_id)
WHERE a.input_date >= '2026-10-01'
  AND a.bill_type = 'n' AND COALESCE(a.discount,0) = 0
  AND (   a.cost_dr       <> (CASE WHEN COALESCE(ro.persentase_pengurang_tarif,0) > 0 THEN 0 ELSE c.cost_dr END)
       OR a.sales_rs      <> c.sales_rs + COALESCE(c.cost_jp,0)
       OR a.cost_jp       <> COALESCE(c.cost_jp,0)
       OR a.cost_dr_orig  <> (CASE WHEN COALESCE(ro.persentase_pengurang_tarif,0) > 0 THEN 0 ELSE c.cost_dr END)
       OR a.sales_rs_orig <> c.sales_rs + COALESCE(c.cost_jp,0)
       OR a.cost_jp_orig  <> COALESCE(c.cost_jp,0))
ORDER BY a.input_date, a.bprid;

------------------------------------------------------------------------
-- TAHAP 2. UPDATE — hanya baris yang dokternya BELUM dibuat AP
--          (baris yang sudah ada AP: tangani terpisah, jangan ikut di-update)
--          Trigger faiud_bill_patient_row_v2 akan membuat jurnal pembalik + jurnal baru.
------------------------------------------------------------------------
BEGIN;

-- 2a. Tindakan MCU
UPDATE bill_patient_row a
SET cost_dr         = (CASE WHEN COALESCE(pt.persentase_pengurang_tarif,0) > 0 THEN 0 ELSE h.cost_dr END),
    cost_dr_orig    = (CASE WHEN COALESCE(pt.persentase_pengurang_tarif,0) > 0 THEN 0 ELSE h.cost_dr END),
    sales_rs        = h.sales_rs + COALESCE(h.cost_jp,0),
    sales_rs_orig   = h.sales_rs + COALESCE(h.cost_jp,0),
    sales_bahp_orig = 0,
    modify_time     = now()
FROM patient_tindakan pt, mcu_dokter md, mcu_paket_d h
WHERE a.bphid = 3 AND a.bill_id = pt.ptid AND pt.is_mcu = 't'
  AND md.mcudid = pt.mcudid AND h.mpdid = md.mpdid
  AND a.input_date >= '2026-10-01'
  AND a.bill_type = 'n' AND COALESCE(a.discount,0) = 0
  AND (   a.cost_dr       <> (CASE WHEN COALESCE(pt.persentase_pengurang_tarif,0) > 0 THEN 0 ELSE h.cost_dr END)
       OR a.sales_rs      <> h.sales_rs + COALESCE(h.cost_jp,0)
       OR a.cost_dr_orig  <> (CASE WHEN COALESCE(pt.persentase_pengurang_tarif,0) > 0 THEN 0 ELSE h.cost_dr END)
       OR a.sales_rs_orig <> h.sales_rs + COALESCE(h.cost_jp,0))
  AND NOT EXISTS (SELECT 1 FROM ap_medical_service ap WHERE ap.bpid = a.bpid AND ap.pid = a.doctor_id);

-- 2b. Radiologi MCU
UPDATE bill_patient_row a
SET cost_dr         = (CASE WHEN COALESCE(ro.persentase_pengurang_tarif,0) > 0 THEN 0 ELSE c.cost_dr END),
    cost_dr_orig    = (CASE WHEN COALESCE(ro.persentase_pengurang_tarif,0) > 0 THEN 0 ELSE c.cost_dr END),
    sales_rs        = c.sales_rs + COALESCE(c.cost_jp,0),
    sales_rs_orig   = c.sales_rs + COALESCE(c.cost_jp,0),
    cost_jp         = COALESCE(c.cost_jp,0),
    cost_jp_orig    = COALESCE(c.cost_jp,0),
    sales_bahp_orig = 0,
    cost_other_orig = 0,
    modify_time     = now()
FROM radiologi_order ro, mcu_pasien mp, mcu_paket_d b, mcu_paket_list c
WHERE a.bphid = 5 AND ro.roid = a.bill_id AND ro.is_mcu = 't'
  AND mp.regpid = ro.regpid
  AND b.mpid = mp.mpid AND b.mmid = -2
  AND c.mpdid = b.mpdid AND c.rsid = ro.rsid
  AND a.input_date >= '2026-10-01'
  AND a.bill_type = 'n' AND COALESCE(a.discount,0) = 0
  AND (   a.cost_dr       <> (CASE WHEN COALESCE(ro.persentase_pengurang_tarif,0) > 0 THEN 0 ELSE c.cost_dr END)
       OR a.sales_rs      <> c.sales_rs + COALESCE(c.cost_jp,0)
       OR a.cost_jp       <> COALESCE(c.cost_jp,0)
       OR a.cost_dr_orig  <> (CASE WHEN COALESCE(ro.persentase_pengurang_tarif,0) > 0 THEN 0 ELSE c.cost_dr END)
       OR a.sales_rs_orig <> c.sales_rs + COALESCE(c.cost_jp,0)
       OR a.cost_jp_orig  <> COALESCE(c.cost_jp,0))
  AND NOT EXISTS (SELECT 1 FROM ap_medical_service ap WHERE ap.bpid = a.bpid AND ap.pid = a.doctor_id);

------------------------------------------------------------------------
-- TAHAP 3. VERIFIKASI (masih di dalam transaksi) — contoh pasien 2611020237
--          EKG harus: cost_dr 18540, sales_rs 50126 -> Tot Sebelum Diskon 68666
--          USG harus: cost_dr 128802, sales_rs 228981 -> 357783
------------------------------------------------------------------------
SELECT a.bprid, a.bphid, a.description, a.cost_dr, a.sales_rs, a.cost_jp,
       a.cost_dr_orig, a.sales_rs_orig, a.cost_jp_orig,
       (a.cost_dr + a.sales_rs + a.discount) AS tot_sebelum_diskon
FROM bill_patient_row a
WHERE a.regpid = 1145116 AND a.bphid IN (3,5)
ORDER BY a.bphid, a.bprid;

-- Kalau hasil sesuai: COMMIT;   kalau tidak: ROLLBACK;
-- QC-250742-pengecehkan_nominal_sebelum_diskon_di_verif_hutang_dokter_untuk_pasien_MCU[AI] END
