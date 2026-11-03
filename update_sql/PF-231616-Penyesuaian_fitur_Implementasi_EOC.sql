-- PF-231616-Penyesuaian_fitur_Implementasi_EOC[AI] START
-- card "Laporan Episode Perawatan" di Daftar Laporan tab Rawat Inap (kelompok = 2)
INSERT INTO list_report_teramedik
  (nama, keterangan, url, create_id, create_time, modify_id, modify_time, kelompok, is_aktif, status)
VALUES
  ('Laporan Episode Perawatan',
   'Monitoring Episode of Care (EOC) pasien - daftar episode beserta status, jenis episode, dan kunjungan yang tergabung di dalamnya.',
   '?mod=satusehat_episodeofcare_report&{SID}',
   1, now(), 1, now(), 1, 't', 'new');
-- PF-231616-Penyesuaian_fitur_Implementasi_EOC[AI] END

-- PF-231616-Penyesuaian_fitur_Implementasi_EOC[AI] START
-- SatuSehat membedakan `onhold` dan `waitlist`; tambahkan enum 4 = waitlist.
-- Kolom status bertipe integer tanpa constraint, jadi cukup update dokumentasinya.
COMMENT ON COLUMN episodeofcare.status IS 'status episode of care:
- 0 | active
- 1 | onhold    -- sementara tidak dilanjutkan atau dipause
- 2 | done      -- eoc selesai
- 3 | cancelled
- 4 | waitlist  -- menunggu, belum mulai ditangani
';

COMMENT ON COLUMN episodeofcare_log.status IS 'status episode of care:
- 0 | active
- 1 | onhold    -- sementara tidak dilanjutkan atau dipause
- 2 | done      -- eoc selesai
- 3 | cancelled
- 4 | waitlist  -- menunggu, belum mulai ditangani
';
-- PF-231616-Penyesuaian_fitur_Implementasi_EOC[AI] END