BEGIN;

-- PF-251329-TC109974-Pembuatan_autorisasi_pada_pengiriman_WA_portal_pasien_di_cari_hasil_penunjang_(lab_dan_rad)[AI] START
-- Grup otorisasi baru untuk tombol Send WA pada halaman cari hasil Radiologi & Laboratorium.
-- Idempotent: tidak membuat duplikat. autgid dihitung MAX+1 (bukan sequence) mengikuti pola otorisasi_cetak_ulang_kwitansi.sql.
INSERT INTO auth_group (autgid, description, subtitle)
SELECT COALESCE(MAX(autgid), 0) + 1, 'Otorisasi Kirim WA Hasil Penunjang', 'Otorisasi pengiriman hasil Laboratorium & Radiologi via WhatsApp'
FROM auth_group
WHERE NOT EXISTS (
    SELECT 1 FROM auth_group WHERE description = 'Otorisasi Kirim WA Hasil Penunjang'
);

-- Setelah SQL dijalankan, daftarkan user yang berwenang mengotorisasi lewat menu Otorisasi (mod=otorisasi)
-- pada grup "Otorisasi Kirim WA Hasil Penunjang".
-- PF-251329-TC109974-Pembuatan_autorisasi_pada_pengiriman_WA_portal_pasien_di_cari_hasil_penunjang_(lab_dan_rad)[AI] END

END;
