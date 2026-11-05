-- PF-250202-TC107139-Ticket_Tarif_-_Ebilling_Allianz
-- Config PROVID untuk report Kasir > Bridging Allianz
-- (cetak.php?mod=kasir_nh&cmd=bridging_allianz)
--
-- WAJIB dijalankan di setiap site. Tanpa baris config ini, kolom PROVID tampil kosong.
-- Kolom PROVIDER_NAME TIDAK dibuat config -- nilainya hardcode di
-- classes/modules/kasir/kasir.inc.php, fungsi sub_bridging_allianz.
--
-- Referensi Prov ID per site (sesuaikan 'data' di bawah dengan site tempat script dijalankan) :
--   OSENCI-000  RS SENTRA MEDIKA CIBINONG
--   OSENMM-000  RS SENTRA MEDIKA MINAHASA UTARA
--   OSENME-000  RS SENTRA MEDIKA CISALAK
--   OSENME-000  RS SENTRA MEDIKA CIKARANG
--   OSENME-000  RS SENTRA MEDIKA HARAPAN BUNDA
--   OSENME-000  RS SENTRA MEDIKA GEMPOL

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
SELECT 'allianz_provid', 'OSENCI-000', '[Allianz] Prov ID RS untuk kolom PROVID report Bridging Allianz', 'text', TRUE, 24, TRUE
WHERE NOT EXISTS (SELECT 1 FROM configs_rs WHERE confname = 'allianz_provid');
