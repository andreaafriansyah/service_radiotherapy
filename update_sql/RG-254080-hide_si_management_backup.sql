-- RG-254080-hide_si_management[AI] START
-- Backup baris appmenu apmid 48 ("SI Management") sebelum is_show diubah jadi 'f'.
-- Baris tidak dihapus oleh task ini, jadi untuk mengembalikan cukup:
--   UPDATE appmenu SET is_show = 't' WHERE apmid = 48;
-- INSERT di bawah hanya dipakai kalau barisnya sudah tidak ada.
BEGIN;

INSERT INTO appmenu (apmid, title, description, url, imgurl, urutan, is_show)
SELECT 48, 'SI Management', 'SI Management', '?mod=dash_popup', 'graph.png', 32, 't'
WHERE NOT EXISTS (SELECT 1 FROM appmenu WHERE apmid = 48);

END;
-- RG-254080-hide_si_management[AI] END
