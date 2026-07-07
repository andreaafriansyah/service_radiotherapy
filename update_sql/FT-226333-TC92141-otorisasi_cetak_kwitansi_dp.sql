-- otorisasi_cetak_ulang_kwitansi_dp[AI] START
-- Histori cetak untuk kuitansi DP (uang muka) & PU (pengembalian uang muka).
-- Dipisah dari histori_print_kwitansi karena kolom bpid di tabel itu dipakai
-- di tempat lain (laporan_print_kwitansi) sebagai literal numerik tanpa quote,
-- sehingga tidak aman diisi identitas non-numerik seperti bpdid/bppid milik DP.
-- Config aktif/nonaktif dan grup otorisasi (autgid 8 & 101) dipakai bersama
-- dengan fitur yang sama di mod=kasir_preview_kwitansi, tidak perlu duplikasi.
CREATE TABLE IF NOT EXISTS histori_print_kwitansi_dp (
    id_kwi_print   serial PRIMARY KEY,
    tipe           character varying(2) NOT NULL, -- 'DP' atau 'PU'
    bpdid          integer,
    bppid          integer,
    regpid         bigint,
    pid            bigint,
    print_no       integer,
    create_id      character varying,
    create_time    timestamp with time zone DEFAULT now(),
    is_otorisasi   boolean DEFAULT false,
    otorisasi_id   integer
);
-- otorisasi_cetak_ulang_kwitansi_dp[AI] END
