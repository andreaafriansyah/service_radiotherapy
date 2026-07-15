-- otorisasi_cetak_ulang_kwitansi[AI] START
-- Tambah grup otorisasi baru khusus untuk cetak ulang kwitansi (mod=kasir_preview_kwitansi)
-- Idempotent: aman dijalankan berkali-kali, tidak akan membuat duplikat.
-- autgid dihitung manual (MAX+1), bukan mengandalkan sequence auth_group_autgid_seq,
-- karena banyak baris di auth_group historisnya diisi dengan autgid manual sehingga
-- sequence-nya bisa saja tertinggal dan berisiko bentrok.
INSERT INTO auth_group (autgid, description, subtitle)
SELECT COALESCE(MAX(autgid), 0) + 1, 'Otorisasi Cetak Ulang Kuitansi', 'untuk otorisasi cetak ulang kuitansi setelah kuitansi pernah dicetak sebelumnya'
FROM auth_group
WHERE NOT EXISTS (
    SELECT 1 FROM auth_group WHERE description = 'Otorisasi Cetak Ulang Kuitansi'
);

-- Fitur ini nonaktif secara default. Untuk mengaktifkan di suatu RS:
-- 1. INSERT INTO configs_rs (confname, data) VALUES ('otorisasi_cetak_ulang_kwitansi', 't');
-- 2. Daftarkan user yang berwenang mengotorisasi lewat menu Otorisasi (mod=otorisasi)
--    untuk grup "Otorisasi Cetak Ulang Kwitansi".
-- otorisasi_cetak_ulang_kwitansi[AI] END

INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('otorisasi_cetak_ulang_kwitansi','t','Config untuk mengaktifkan/menonkatifkan otorisasi print kuitansi','bool t/f',true,11,true,NULL);

