-- BG-250644-kode_asset_doubel[AI] START
-- Pengaman terakhir agar gfacode_seq tidak bisa dobel (kode kosong/NULL tetap boleh banyak).
-- Sebelum dijalankan pastikan query berikut hasilnya kosong, jika tidak index gagal dibuat:
--   SELECT gfacode_seq, COUNT(*), STRING_AGG(gfaid::text, ',')
--   FROM gl_fixed_asset
--   WHERE COALESCE(gfacode_seq,'') <> ''
--   GROUP BY gfacode_seq HAVING COUNT(*) > 1;
CREATE UNIQUE INDEX gl_fixed_asset_gfacode_seq_uniq
  ON public.gl_fixed_asset (gfacode_seq)
  WHERE COALESCE(gfacode_seq, '') <> '';
-- BG-250644-kode_asset_doubel[AI] END
