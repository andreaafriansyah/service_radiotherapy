-- FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI]
-- Config baru: pid Kadiv Keuangan aktif, dipakai untuk auto-signer esign & privilege gating
-- tombol E-Sign/e-Meterai di Kuitansi AR & Surat Pengantar Klaim (khusus Kadiv Keuangan).
-- Ganti -971 sesuai pid Kadiv Keuangan yang aktif di masing-masing RS (cek: SELECT pid, name_real FROM person WHERE esign_certified IS TRUE AND pid < 0;)

INSERT INTO configs_rs (cgid, confname, data, is_editable, is_show)
VALUES (4, 'ass_staff_ketua_keuangan_pid', '-971', true, true);
