-- FT-256144-TC112443-Ticket_Keuangan_-_Upload_payment_BPJS_TK_trigernya_No_AR,_tapi_jika_Nomor_AR_nya_tidak_sesuai_maka_akan_diupload_manual.[AI] START
-- Config fitur Upload Pembayaran Piutang Penjamin (Keuangan > Piutang > Penjamin > Pembayaran Piutang Penjamin).
--
-- 1. upload_payment_ar_penjamin : penjamin yang boleh memakai upload pembayaran, format JSON
--    {"<ifirm_id>":{"coa_rj":<coaid selisih RJ>,"coa_ri":<coaid selisih RI>,"dccid":<cost center baris selisih>}}
--    - 1588 = Trauma Centre Jamsostek (BPJS Ketenagakerjaan, sesuai config ifirm_bpjstk)
--    - 5895 = 499010102 SELISIH PERHITUNGAN KLAIM ASURANSI - RJ
--    - 6138 = 499020102 SELISIH PERHITUNGAN KLAIM ASURANSI - RI
--    - dccid wajib diisi id dept_cost_center supaya nilai selisih tampil di kolom Diskon
--      Daftar Pembayaran Piutang Penjamin (0 = tanpa cost center).
--    Penjamin baru cukup ditambahkan key ifirm_id baru di JSON ini.
--
-- 2. mapping_bank_coa_ar : bank pilihan di invoice (bank.bankid) ke COA kas/bank penerimaan (gl_coa.coaid),
--    format JSON {"<bankid>":<coaid>}. Isi sesuai data tabel bank di RS, contoh: {"1":6179,"2":5591}
--    (6179 = BCA PENERIMAAN, 5591 = CIMB NIAGA PENERIMAAN). Invoice yang bank-nya belum dimapping akan gagal diupload.
--
-- 3. Kanit/approver yang uploadnya langsung auto approved mengikuti config yang sudah ada: access_btn_petty_ar.

BEGIN;

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
VALUES ('upload_payment_ar_penjamin', '{"1588":{"coa_rj":5895,"coa_ri":6138,"dccid":0}}',
	'Upload pembayaran piutang penjamin: {"ifirm_id":{"coa_rj":coaid selisih RJ,"coa_ri":coaid selisih RI,"dccid":cost center selisih}}',
	'json', true, 22, true)
ON CONFLICT (confname) DO NOTHING;

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
VALUES ('mapping_bank_coa_ar', '{}',
	'Mapping bank pilihan di invoice AR ke COA kas/bank penerimaan: {"bankid":coaid}',
	'json', true, 22, true)
ON CONFLICT (confname) DO NOTHING;

END;
-- FT-256144-TC112443-Ticket_Keuangan_-_Upload_payment_BPJS_TK_trigernya_No_AR,_tapi_jika_Nomor_AR_nya_tidak_sesuai_maka_akan_diupload_manual.[AI] END
