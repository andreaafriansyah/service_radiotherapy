-- FT-250190-TC109283-CR_2494_-_Report_Reuse[AI] START
-- Laporan Kartu Stok Item Reuse & Kartu Item Reuse.
--
-- Approve/pemusnahan kode reuse di CSSD (sub_approve_reuse / sub_destroy_reuse)
-- sebelumnya hanya menjalankan "UPDATE request_reuse SET status = ..." tanpa
-- menulis waktu maupun user, sehingga jam aktivasi untuk pemakaian ke-2 dst
-- tidak tersimpan di mana pun (reuse_brg hanya menyimpan aktivasi pertama di
-- create_time dan aktivasi terakhir di modify_time). Dua kolom di bawah
-- membuat tiap keputusan CSSD punya tanggal, jam, dan user sendiri.

BEGIN;

ALTER TABLE request_reuse ADD COLUMN IF NOT EXISTS approve_time timestamp without time zone;
ALTER TABLE request_reuse ADD COLUMN IF NOT EXISTS approve_id integer;

COMMENT ON COLUMN request_reuse.approve_time IS 'Tanggal & jam kode reuse diaktifkan / dimusnahkan oleh CSSD';
COMMENT ON COLUMN request_reuse.approve_id IS 'User CSSD yang mengaktifkan / memusnahkan kode reuse';

-- Dipakai Kartu Stok Item Reuse untuk menarik event CSSD per kode reuse,
-- dan Kartu Item Reuse untuk menghitung jumlah aktivasi per kode reuse.
CREATE INDEX IF NOT EXISTS idx_request_reuse_kode_reuse_status
    ON request_reuse (kode_reuse, status);
CREATE INDEX IF NOT EXISTS idx_request_reuse_kode_trans_d
    ON request_reuse (kode_trans_d);

-- Kartu Stok Item Reuse mengurutkan event reuse_brg per kode barang.
CREATE INDEX IF NOT EXISTS idx_reuse_brg_kode_brg_status
    ON reuse_brg (kode_brg, status);

-- Kedua laporan selalu memfilter transaksi_d lewat kode_reuse / is_reuse.
CREATE INDEX IF NOT EXISTS idx_transaksi_d_kode_reuse
    ON transaksi_d (kode_reuse)
    WHERE kode_reuse IS NOT NULL;

END;
-- FT-250190-TC109283-CR_2494_-_Report_Reuse[AI] END
