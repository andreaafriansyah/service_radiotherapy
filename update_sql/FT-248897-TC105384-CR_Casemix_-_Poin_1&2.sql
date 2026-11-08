-- FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] START
-- Index parsial untuk LEFT JOIN LATERAL pada Laporan Kunjungan Peserta
-- (Bridging -> Laporan Kunjungan Peserta). Laporan selalu memakai
-- jns_kontrol = '2' (rencana kontrol rawat jalan) dan mengambil surat
-- kontrol terbaru per SEP, sehingga index cukup dibatasi ke baris tersebut.
BEGIN;

CREATE INDEX IF NOT EXISTS idx_vclaim_rk_inap_sep_vrkiid_jns2
    ON vclaim_rencana_kontrol_inap (sep, vrkiid DESC)
    WHERE jns_kontrol = '2';

END;
-- FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] END
