-- PF-250202-TC107139-Ticket_Tarif_-_Ebilling_Allianz
-- Konfigurasi PROVID & PROVIDER_NAME untuk report Kasir > Bridging Allianz
-- (cetak.php?mod=kasir_nh&cmd=bridging_allianz)
--
-- Referensi Prov ID per site (isi sesuai site tempat script ini dijalankan) :
--   OSENCI-000  RS SENTRA MEDIKA CIBINONG
--   OSENMM-000  RS SENTRA MEDIKA MINAHASA UTARA
--   OSENME-000  RS SENTRA MEDIKA CISALAK
--   OSENME-000  RS SENTRA MEDIKA CIKARANG
--   OSENME-000  RS SENTRA MEDIKA HARAPAN BUNDA
--   OSENME-000  RS SENTRA MEDIKA GEMPOL

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
SELECT 'allianz_provid', 'OSENCI-000', '[Allianz] Prov ID RS untuk kolom PROVID report Bridging Allianz', 'text', TRUE, 24, TRUE
WHERE NOT EXISTS (SELECT 1 FROM configs_rs WHERE confname = 'allianz_provid');

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show)
SELECT 'allianz_provider_name', 'RS SENTRA MEDIKA CIBINONG', '[Allianz] Nama provider RS untuk kolom PROVIDER_NAME report Bridging Allianz', 'text', TRUE, 24, TRUE
WHERE NOT EXISTS (SELECT 1 FROM configs_rs WHERE confname = 'allianz_provider_name');
