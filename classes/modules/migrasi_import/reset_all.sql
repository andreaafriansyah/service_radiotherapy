BEGIN;

TRUNCATE
  public.adv_pertanggungjawaban
CASCADE;


SELECT SETVAL('adv_pencairan_detail_pendid_seq',1,true);
SELECT SETVAL('adv_pencairan_pencid_seq',1,true);
SELECT SETVAL('adv_pengajuan_log_plogid_seq',1,true);
SELECT SETVAL('adv_pengajuan_pengid_seq',1,true);
SELECT SETVAL('adv_pertanggungjawaban_d_ptjdid_seq',1,true);
SELECT SETVAL('adv_pertanggungjawaban_ptjid_seq',1,true);

TRUNCATE TABLE ap_medical_service CASCADE;
SELECT SETVAL('ap_medical_service_amsid_seq',1,true);

TRUNCATE TABLE ap_medical_service_log CASCADE;
SELECT SETVAL('ap_medical_service_log_amslid_seq',1,true);

TRUNCATE TABLE approval_log CASCADE;
SELECT SETVAL('approval_log_alid_seq',1,true);

TRUNCATE TABLE backup_log CASCADE;
SELECT SETVAL('backup_log_blid_seq',1,true);

TRUNCATE TABLE bb_order CASCADE;
SELECT SETVAL('bb_order_bboid_seq',1,true);

TRUNCATE TABLE bb_order_detail CASCADE;
SELECT SETVAL('bb_order_detail_bbodid_seq',1,true);



TRUNCATE TABLE bill_patient CASCADE;
SELECT SETVAL('bill_patient_bpid_seq',1,true);

TRUNCATE TABLE bill_patient_deposit CASCADE;
SELECT SETVAL('bill_patient_deposit_bpdid_seq',1,true);

TRUNCATE TABLE bill_patient_payback CASCADE;
SELECT SETVAL('bill_patient_payback_bppid_seq',1,true);

TRUNCATE TABLE bill_patient_payment CASCADE;
SELECT SETVAL('bill_patient_payment_bpayid_seq',1,true);

TRUNCATE TABLE bill_patient_row CASCADE;
SELECT SETVAL('bill_patient_row_bprid_seq',1,true);


TRUNCATE TABLE cancel_bill_patient_header CASCADE;
SELECT SETVAL('cancel_bill_patient_header_cbphid_seq',1,true);

TRUNCATE TABLE cancel_bill_patient_row CASCADE;
SELECT SETVAL('cancel_bill_patient_row_cbprid_seq',1,true);

TRUNCATE TABLE cashbank_inout CASCADE;
SELECT SETVAL('cashbank_inout_cbiid_seq',1,true);

TRUNCATE TABLE cashbank_inoutdetail CASCADE;
SELECT SETVAL('cashbank_inoutdetail_cbidid_seq',1,true);

TRUNCATE TABLE gl_ap_ar CASCADE;
TRUNCATE TABLE gl_ap_ar_backup CASCADE;
SELECT SETVAL('gl_ap_ar_gaaid_seq',1,true);
TRUNCATE TABLE gl_ar_ap_jo CASCADE;
TRUNCATE TABLE gl_ar_ap_jo_backup CASCADE;
SELECT SETVAL('gl_ar_ap_jo_gajid_seq',1,true);
TRUNCATE TABLE gl_ar_ap_others CASCADE;
SELECT SETVAL('gl_ar_ap_others_gaoid_seq',1,true);
TRUNCATE TABLE gl_giro CASCADE;
SELECT SETVAL('gl_giro_glgid_seq',1,true);



SELECT SETVAL('histori_food_id_key_seq',1,true);
SELECT SETVAL('histori_konf_call_id_call_seq',1,true);
SELECT SETVAL('histori_print_kwitansi_id_kwi_print_seq',1,true);

TRUNCATE TABLE icd10_stat_daily CASCADE;
SELECT SETVAL('icd10_stat_daily_icdsdid_seq',1,true);
TRUNCATE TABLE icd10_stat CASCADE;
SELECT SETVAL('icd10_stat_icdsid_seq',1,true);

TRUNCATE TABLE jangmed_order CASCADE;
SELECT SETVAL('jangmed_order_jmid_seq',1,true);

TRUNCATE TABLE kasir_modal CASCADE;
SELECT SETVAL('kasir_modal_kmid_seq',1,true);
TRUNCATE TABLE kasir_pengeluaran_kembali CASCADE;
SELECT SETVAL('kasir_pengeluaran_kembali_kpdid_seq',1,true);
TRUNCATE TABLE kasir_pengeluaran CASCADE;
SELECT SETVAL('kasir_pengeluaran_kpid_seq',1,true);

TRUNCATE TABLE kunjungan_dokter CASCADE;
SELECT SETVAL('kunjungan_dokter_kdid_seq',1,true);
TRUNCATE TABLE makanan_d CASCADE;
SELECT SETVAL('makanan_d_mdid_seq',1,true);
TRUNCATE TABLE makanan CASCADE;
SELECT SETVAL('makanan_idmak_seq',1,true);

TRUNCATE TABLE mom_child CASCADE;
SELECT SETVAL('mom_child_mcid_seq',1,true);

TRUNCATE TABLE ob_order_alat CASCADE;
SELECT SETVAL('ob_order_alat_obaid_seq',1,true);
TRUNCATE TABLE ob_order CASCADE;
SELECT SETVAL('ob_order_oboid_seq',1,true);
TRUNCATE TABLE or_order_alat CASCADE;
SELECT SETVAL('or_order_alat_ooaid_seq',1,true);
TRUNCATE TABLE or_order_dokter CASCADE;
SELECT SETVAL('or_order_dokter_oodid_seq',1,true);
TRUNCATE TABLE or_order CASCADE;
SELECT SETVAL('or_order_ooid_seq',1,true);
TRUNCATE TABLE or_order_tdk CASCADE;
SELECT SETVAL('or_order_tdk_ootid_seq',1,true);
TRUNCATE TABLE or_order_trobat CASCADE;
SELECT SETVAL('or_order_trobat_ootoid_seq',1,true);
TRUNCATE TABLE or_order_temp CASCADE;
SELECT SETVAL('or_order_temp_ootid_seq',1,true);
TRUNCATE TABLE or_order_backup CASCADE;
SELECT SETVAL('or_order_backup_ooid_seq',1,true);

TRUNCATE TABLE patient_alat CASCADE;
SELECT SETVAL('patient_alat_paid_seq',1,true);

TRUNCATE TABLE patient_bed_usage CASCADE;
SELECT SETVAL('patient_bed_usage_pbuid_seq',1,true);

TRUNCATE TABLE pembayaran CASCADE;
SELECT SETVAL('pembayaran_seq',1,true);
TRUNCATE TABLE perjanjian_ok_vk CASCADE;
SELECT SETVAL('perjanjian_ok_vk_povid_seq',1,true);
TRUNCATE TABLE perjanjian CASCADE;
SELECT SETVAL('perjanjian_peid_seq',1,true);

TRUNCATE TABLE radiologi_order_mst CASCADE;
SELECT SETVAL('radiologi_order_mst_romid_seq',1,true);
TRUNCATE TABLE radiologi_order CASCADE;
SELECT SETVAL('radiologi_order_roid_seq',1,true);

TRUNCATE TABLE receipt_other CASCADE;
SELECT SETVAL('receipt_other_receipt_no_seq',1,true);

TRUNCATE TABLE regcancel CASCADE;
SELECT SETVAL('regcancel_rcid_seq',1,true);
TRUNCATE TABLE regdischarge_backdate CASCADE;
SELECT SETVAL('regdischarge_backdate_rbdid_seq',1,true);

TRUNCATE TABLE regpatient CASCADE;
SELECT SETVAL('regpatient_regpid_seq',1,true);
TRUNCATE TABLE regpatient_sequence CASCADE;
SELECT SETVAL('regpatient_sequence_regseq_seq',1,true);


SELECT SETVAL('salinan_resep_pasien_d_srpid_d_seq',1,true);
TRUNCATE TABLE salinan_resep_pasien CASCADE;
SELECT SETVAL('salinan_resep_pasien_srpid_seq',1,true);

TRUNCATE TABLE spb_gudang_besar_d CASCADE;
SELECT SETVAL('spb_gudang_besar_d_kode_spbgb_d_seq',1,true);
TRUNCATE TABLE spb_gudang_besar CASCADE;
SELECT SETVAL('spb_gudang_besar_po_id_seq',1,true);
TRUNCATE TABLE spb_gudang_kecil_d CASCADE;
SELECT SETVAL('spb_gudang_kecil_d_kode_po_d_seq',1,true);
TRUNCATE TABLE spb_gudang_kecil CASCADE;
SELECT SETVAL('spb_gudang_kecil_kode_po_seq',1,true);

TRUNCATE TABLE stock_take_detail CASCADE;
SELECT SETVAL('stock_take_detail_stidd_seq',1,true);
TRUNCATE TABLE stock_take CASCADE;
SELECT SETVAL('stock_take_stid_seq',1,true);

TRUNCATE TABLE uncheck_bill_patient_row CASCADE;
SELECT SETVAL('uncheck_bill_patient_row_ubprid_seq',1,true);

TRUNCATE TABLE gl_summary CASCADE;
SELECT SETVAL('gl_summary_gsid_seq',1,true);
TRUNCATE TABLE gl_trans CASCADE;
SELECT SETVAL('gl_trans_gltid_seq',1,true);
TRUNCATE TABLE gl_transdetail CASCADE;
SELECT SETVAL('gl_transdetail_gltdid_seq',1,true);


TRUNCATE TABLE gl_trans_backup CASCADE;
TRUNCATE TABLE gl_transdetail_backup CASCADE;

DELETE FROM global_setup WHERE setup_group='accounting_gcode';
DELETE FROM global_setup WHERE setup_group='accounting_gltid';
UPDATE global_setup SET setup_link=0 WHERE setup_group='billing' AND setup_name='max_op_num';
UPDATE global_setup SET setup_link=0 WHERE setup_group='billing' AND setup_name='max_ip_num';


ALTER table person DISABLE TRIGGER ALL;
DELETE FROM person WHERE pid NOT IN (0,1);
ALTER table person ENABLE TRIGGER ALL;
SELECT SETVAL('person_pid_seq',1,true);

DELETE FROM web_users WHERE pid NOT IN (0,1);
SELECT SETVAL('web_users_login_id_seq',2,true);

TRUNCATE TABLE emp_schedule CASCADE;
TRUNCATE TABLE emp_relation CASCADE;

DELETE FROM emp WHERE pid NOT IN (0,1);
SELECT SETVAL('emp_empid_seq',(SELECT MAX(empid) FROM emp),true);


TRUNCATE TABLE history_edit_kamar CASCADE;
TRUNCATE TABLE histori_print_kwitansi  CASCADE;
TRUNCATE TABLE cancel_payment  CASCADE;
TRUNCATE TABLE auth_history CASCADE;
TRUNCATE TABLE transaksi_backup  CASCADE;
TRUNCATE TABLE transaksi_d_backup  CASCADE;
TRUNCATE TABLE transaksi_puyer_d_backup  CASCADE;
TRUNCATE TABLE pinjam_status CASCADE;
TRUNCATE TABLE bill_patient_row_backup CASCADE; 

TRUNCATE TABLE event CASCADE;
TRUNCATE TABLE event_registration CASCADE;
TRUNCATE TABLE fabrikasi CASCADE;
TRUNCATE TABLE fabrikasi_d CASCADE;
TRUNCATE TABLE formula_obat CASCADE;
TRUNCATE TABLE formula_obat_d CASCADE;
TRUNCATE TABLE formula_soap CASCADE;

--DELETE FROM firm_group WHERE fgid > 1;
TRUNCATE TABLE firm_group CASCADE;
INSERT INTO firm_group VALUES (1, 'Standard', 1, 1, '2007-07-30 15:03:55', '2007-07-30 15:03:55', NULL, NULL);
SELECT SETVAL('firm_group_fgid_seq',1,true);


TRUNCATE TABLE gl_fixed_asset_reg CASCADE;
SELECT SETVAL('gl_fixed_asset_reg_gfarid_seq',1,true);

TRUNCATE TABLE gl_fixed_asset CASCADE;
SELECT SETVAL('gl_fixed_asset_gfaid_seq',1,true);

TRUNCATE  TABLE nomor_kwitansi CASCADE;
SELECT SETVAL('nomor_kwitansi_nokwi_seq',1,true);

--TRUNCATE TABLE  CASCADE;
--SELECT SETVAL('_seq',,true);

TRUNCATE TABLE observasi_transfer_pasien_detail CASCADE;
SELECT SETVAL('observasi_transfer_pasien_detail_otpdid_seq', 1, true);

TRUNCATE TABLE observasi_transfer_pasien CASCADE;
SELECT SETVAL('observasi_transfer_pasien_otpid_seq', 1, true);

TRUNCATE TABLE askep_data_list CASCADE;
SELECT SETVAL('askep_data_list_adlid_seq', 1, true);

TRUNCATE TABLE askep_data_list_backup CASCADE;







TRUNCATE TABLE  firm_piutang_fields CASCADE;
TRUNCATE TABLE fixed_asset CASCADE;

TRUNCATE  TABLE hemodialisa_tindakan_list CASCADE;
TRUNCATE  TABLE histori_print_bill CASCADE;
TRUNCATE  TABLE histori_konf_call CASCADE;
TRUNCATE  TABLE history_edit_penjamin CASCADE;
TRUNCATE  TABLE hotel_waiting CASCADE;
TRUNCATE  TABLE icopim_patient CASCADE;
TRUNCATE  TABLE insurance_firm CASCADE;
TRUNCATE  TABLE kasir_modal CASCADE;
TRUNCATE  TABLE kasir_pengeluaran CASCADE;
TRUNCATE  TABLE kesembangan_cairan CASCADE;
TRUNCATE  TABLE laboratory_order_chem_detail CASCADE;
TRUNCATE  TABLE laboratory_order_chem_detail_for_backup CASCADE;
TRUNCATE  TABLE messages CASCADE;
TRUNCATE  TABLE messages_doctor CASCADE;
TRUNCATE  TABLE mst_barang_history CASCADE;
-- TRUNCATE  TABLE mst_barang_temp CASCADE;
TRUNCATE  TABLE mst_harga_perusahaan_history CASCADE;
TRUNCATE  TABLE regpatient_package CASCADE;
TRUNCATE  TABLE regpatient_sequence CASCADE;
TRUNCATE  TABLE hotel_bed_dashboard CASCADE;
--TRUNCATE  TABLE CASCADE;


-- SET TO DEFAULT TERAMOBILE
UPDATE configs_rs SET data = 'f' WHERE confname = 'mobileapps_v2';
UPDATE configs_rs SET data = '' WHERE confname = 'rsidmobile_v2';
UPDATE configs_rs SET data = '' WHERE confname = 'token_v2';
-- SET TO DEFAULT TERAMOBILE


END;