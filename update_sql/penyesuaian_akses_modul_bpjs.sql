-- Task    : penyesuaian_akses_modul_bpjs
-- Dibuat  : 2026-09-24 07:59:45
-- Ket     : Tambah baris appsubmodule (kontrol akses) untuk menu-menu di modul BPJS (index.php?mod=bpjs) yang belum punya baris akses sesuai mod aktual pada link menunya
-- ─────────────────────────────────────────────────────────

-- Akses (appsubmodule) untuk menu-menu pada index.php?mod=bpjs (sub_bpjs_menu di classes/modules/webservice/webservice.inc.php)
-- amid=37 = appmodule "BPJS Kesehatan"
-- Hanya menambahkan kombinasi (modname,cmd) yang BELUM ada baris appsubmodule-nya.
-- Beberapa cmd lama sudah terdaftar di bawah modname='verifikasi_bpjs_new' (legacy), namun link menu saat ini
-- sudah pindah ke mod lain (vclaim/eklaim/apotek_online/dll) sehingga tanpa baris baru ini check_perm() tidak
-- menemukan baris apapun untuk mod tsb dan akses jadi terbuka untuk semua user.

INSERT INTO appsubmodule (amid, modname, varname, description, varvalue, is_all, is_strict) VALUES
(37, 'vclaim', 'cmd', 'Bridging V-Claim > Pengajuan SEP > Pengajuan SEP', 'pengajuan_sep', false, false),
(37, 'vclaim', 'cmd', 'Bridging V-Claim > Pengajuan SEP > Approval SEP', 'approval_sep', false, false),
(37, 'vclaim', 'cmd', 'Bridging V-Claim > Pengajuan SEP > Lembar Pengajuan Klaim', 'lembar_pengajuan_klaim', false, false),
(37, 'vclaim', 'cmd', 'Bridging V-Claim > Rujukan > Rujukan', 'rujukan', false, false),
(37, 'vclaim_prb', 'cmd', 'Bridging V-Claim > Rujukan > Pembuatan Rujuk Balik (PRB)', 'list_prb', false, false),
(37, 'vclaim_spri', 'cmd', 'Bridging V-Claim > Rencana Kontrol', 'rencana_kontrol', false, false),
(37, 'vclaim', 'cmd', 'Bridging V-Claim > SEP Internal', 'sep_internal', false, false),
(37, 'vclaim', 'cmd', 'Bridging V-Claim > Laporan > Detail SEP Peserta', 'cari_detail_sep', false, false),
(37, 'vclaim', 'cmd', 'Bridging V-Claim > Laporan > Data Riwayat Pelayanan Peserta', 'riwayat_pelayanan', false, false),
(37, 'pasien_bpjs', 'cmd', 'Bridging V-Claim > Laporan > Laporan Kunjungan Peserta', 'laporan_kunjungan_peserta', false, false),
(37, 'vclaim', 'cmd', 'Bridging V-Claim > Setup > Master Validasi Finger Print', 'master_validasi_finger_print', false, false),
(37, 'webservice_jkn_v2', 'cmd', 'Bridging V-Claim / Bridging JKN > Monitoring Koneksi', 'dashboard_koneksi', false, false),
(37, 'verifikasi_bpjs_new', 'cmd', 'Bridging V-Claim / Aplicares / E-Klaim / JKN > Konfigurasi', 'konfigurasi_new', false, false),
(37, 'verifikasi_bpjs_new', 'cmd', 'Bridging Aplicares > Mapping Class', 'mapping_class', false, false),
(37, 'verifikasi_bpjs_new', 'cmd', 'Bridging Aplicares > Mapping Room', 'mapping_room', false, false),
(37, 'verifikasi_bpjs_new', 'cmd', 'Bridging Aplicares > Insert Class (Room)', 'insert_class', false, false),
(37, 'verifikasi_bpjs_new', 'cmd', 'Bridging Aplicares > Clear Data', 'clear_data_aplicare', false, false),
(37, 'verifikasi_bpjs_new', 'cmd', 'Bridging Aplicares > Metode Agent', 'metode_agent', false, false),
(37, 'eklaim', 'cmd', 'Bridging E-Klaim > Coding / Grouping', 'eclaim_list_patient', false, false),
(37, 'eklaim', 'cmd', 'Bridging E-Klaim > Update Data Pasien', 'eclaim_update_data_pasien', false, false),
(37, 'vclaim', 'cmd', 'Bridging E-Klaim > Laporan > Monitoring Verifikasi Claim', 'monitoring_verifikasi_claim', false, false),
(37, 'eklaim', 'cmd', 'Bridging E-Klaim > Setup > Payment Plan Name Setup', 'eclaim_setup_payor', false, false),
(37, 'eklaim', 'cmd', 'Bridging E-Klaim > Setup > Coder Setup', 'eclaim_coder_setup', false, false),
(37, 'eklaim', 'cmd', 'Bridging E-Klaim > Setup > Jenis Tarif Setup', 'eclaim_jenis_tarif', false, false),
(37, 'eklaim', 'cmd', 'Bridging E-Klaim > Setup > COB Setup', 'cob_setup', false, false),
(37, 'eklaim', 'cmd', 'Bridging E-Klaim > Setup > Setup Komponen Coding / Grouping', 'setup_komponen_grouping', false, false),
(37, 'eklaim', 'cmd', 'Bridging E-Klaim > Setup > Mapping Kelengkapan Berkas', 'mapping_dokumen', false, false),
(37, 'webservice_jkn_v2_head', 'cmd', 'Bridging JKN > Laporan > Report List waktu', 'report_list_waktu', false, false),
(37, 'webservice_jkn_v2_head', 'cmd', 'Bridging JKN > Laporan > Report Dashboard per tanggal', 'report_dashboard_tanggal', false, false),
(37, 'webservice_jkn_v2_head', 'cmd', 'Bridging JKN > Laporan > Report Dashboard per bulan', 'report_dashboard_bulan', false, false),
(37, 'webservice_jkn_v2_head', 'cmd', 'Bridging JKN > Laporan > Report Antrean', 'report_antrean', false, false),
(37, 'webservice_jkn_v2_head', 'cmd', 'Bridging JKN > Laporan > Log Internal Pengiriman JKN', 'monitoring_pengiriman', false, false),
(37, 'webservice_jkn_v2_head', 'cmd', 'Bridging JKN > Laporan > Log Internal Pengiriman JKN (Format Baru)', 'monitoring_pengiriman_new', false, false),
(37, 'webservice_jkn_v2_head', 'cmd', 'Bridging JKN > Setup > Generate Timestamp dan Signature (admin only)', 'generate_signa_timestmp', false, false),
(37, 'webservice_jkn_v2_head', 'cmd', 'Bridging JKN > JKN Operasi Testing', 'jkn_cloud_testing', false, false),
(37, 'verifikasi_bpjs_new', 'cmd', 'BPJS Frista', 'view_logs_frista', false, false),
(37, 'apotek_online', 'cmd', 'Bridging Apotek Online > Klaim Obat', 'klaim_obat', false, false),
(37, 'apotek_online', 'cmd', 'Bridging Apotek Online > Monitoring', 'monitoring_obat', false, false),
(37, 'apotek_online', 'cmd', 'Bridging Apotek Online > Laporan Log Internal', 'log_pengiriman', false, false),
(37, 'apotek_online', 'cmd', 'Bridging Apotek Online > Riwayat Pelayanan Obat', 'riwayat_pelayanan_obat', false, false),
(37, 'apotek_online', 'cmd', 'Bridging Apotek Online > Mapping Data', 'mapping', false, false),
(37, 'apotek_online', 'cmd', 'Bridging Apotek Online > Konfigurasi Bridging', 'konfig', false, false);
