INSERT INTO configs_rs (cgid, confname, data, description, data_type, is_editable, is_show)
SELECT 22, 'ifirm_kadiv_ttd_ar', '2661',
       'IFIRM ID penjamin yang tetap pakai format ttd KaDiv Keuangan di kuitansi AR (pisah koma jika lebih dari satu; isi 0 untuk berlaku ke semua penjamin)',
       'numeric (1,2,3)', true, true
WHERE NOT EXISTS (SELECT 1 FROM configs_rs WHERE confname = 'ifirm_kadiv_ttd_ar');
