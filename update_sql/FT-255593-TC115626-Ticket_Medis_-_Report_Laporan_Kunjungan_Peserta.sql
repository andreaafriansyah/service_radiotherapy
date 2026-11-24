-- FT-255593-TC115626-Ticket_Medis_-_Report_Laporan_Kunjungan_Peserta[AI] START
BEGIN;

ALTER TABLE verifikasi_bpjs ADD COLUMN IF NOT EXISTS perlu_rencana_kontrol BOOLEAN;
COMMENT ON COLUMN verifikasi_bpjs.perlu_rencana_kontrol IS 'Keputusan dokter saat simpan SOAP: t = perlu rencana kontrol, f = tidak perlu kontrol, NULL = belum ada keputusan';

END;
-- FT-255593-TC115626-Ticket_Medis_-_Report_Laporan_Kunjungan_Peserta[AI] END
