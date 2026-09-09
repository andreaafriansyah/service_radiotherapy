-- PF-227526-TC92758-Rename_Subkategori_Asset[AI] START
-- Kode Fixed Asset tidak lagi menggabungkan kode Sub Kategori Asset (ska)
CREATE OR REPLACE FUNCTION public.format_facode(character varying, integer, timestamp without time zone, integer)
 RETURNS character varying
 LANGUAGE plpgsql
AS $function$
DECLARE
    mysupp ALIAS FOR $1;
    mytype ALIAS FOR $2;
    mydate ALIAS FOR $3;
    mysub ALIAS FOR $4;
    mybulan VARCHAR;
    mytahun VARCHAR;
    tipe_fa VARCHAR;
    urutan INTEGER;
    tes VARCHAR;
    myzero INTEGER := 4;
    myprefix VARCHAR := 'FA';

BEGIN
    mybulan := TO_CHAR(mydate, 'MM');
    mytahun := TO_CHAR(mydate, 'YY');

    SELECT INTO tipe_fa kode FROM fixed_asset_type WHERE fatid = mytype;

    SELECT INTO urutan LTRIM(MAX(SPLIT_PART(gfacode_seq,'-',3)),'0') FROM gl_fixed_asset WHERE TO_CHAR(mydate, 'YY') = mytahun and gfacode_seq is not null;

    IF NOT FOUND OR urutan IS NULL OR urutan = 0 THEN
        tes := LPAD('1', myzero, '0');
    ELSE
        urutan := urutan + 1;
        tes := LPAD(urutan::VARCHAR, myzero, '0');
    END IF;

    RAISE NOTICE 'supplier %', mysupp;
    RAISE NOTICE 'tipe fa %', tipe_fa;
    RAISE NOTICE 'bulan %', mybulan;
    RAISE NOTICE 'tahun %', mytahun;
    RAISE NOTICE 'urutan %', tes;

    RETURN mysupp || '-' || tipe_fa || mytahun || '-' || tes;
END;
$function$;
-- PF-227526-TC92758-Rename_Subkategori_Asset[AI] END

-- PF-227526-TC92758-Rename_Subkategori_Asset[AI] START

-- S: buat unique nya berdasarkan fascname, fatid
-- object recreation
ALTER TABLE public.fixed_asset_sub_category
  DROP CONSTRAINT fixed_asset_sub_category_fascname_key RESTRICT;

ALTER TABLE public.fixed_asset_sub_category
  ADD CONSTRAINT fixed_asset_sub_category_fascname_key
    UNIQUE (fascname, fatid) NOT DEFERRABLE;
-- E: buat unique nya berdasarkan fascname, fatid

-- Nonaktifkan data lama Sub Kategori Asset, ganti dengan mapping baru sesuai lampiran PDF
ALTER TABLE fixed_asset_sub_category ADD COLUMN is_active boolean NOT NULL DEFAULT true;

UPDATE fixed_asset_sub_category SET is_active = false;

INSERT INTO fixed_asset_sub_category (fascname, kode_ska, fatid, is_active) VALUES
-- FA BANGUNAN
('Plumbing adalah Sistem jaringan perpipaan yg berfungsi utk menyalurkan air bersih ke seluruh bagian bangunan, serta mengalirkan & membuang air limbah/ kotoran', '01', 2, true),
('Building adalah gedung atau bangunan permanen', '02', 2, true),
-- FA PERALATAN MEDIS KELOMPOK I
('Tools adalah Alat/ perkakas/ sarana yg digunakan secara langsung dgn tangan untuk membantu & mempermudah menyelesaikan pekerjaan', '01', 3, true),
('Spareparts adalah Komponen/ bagian dari suatu alat yg digunakan utk memperbaiki/ menggantikan bagian peralatan/ mesin yg rusak, aus/ tidak berfungsi sesuai standar kinerja yg diharapkan', '02', 3, true),
('Accessories adalah Benda/ barang tambahan yg tdk termasuk dalam unit utama, berfungsi sebagai pelengkap yg memberikan nilai tambah baik dari segi kenyamanan maupun fungsionalitas suatu peralatan', '03', 3, true),
('Instrument adalah Alat kesehatan yang digunakan langsung dalam tindakan operasi, pembedahan, dan/atau perawatan kepada pasien', '04', 3, true),
('Medical Gas adalah segala sesuatu yang berkaitan dengan gas medis dan vakum medis mulai dari sumber gas, instalasi, maupun outlet dan peralatan pendukungnya', '05', 3, true),
('Unit adalah Peralatan kesehatan/ medis lengkap yang berfungsi secara mandiri untuk menjalankan proses/ tugas tertentu', '06', 3, true),
-- FA PERALATAN MEDIS KELOMPOK II
('Tools adalah Alat/ perkakas/ sarana yg digunakan secara langsung dgn tangan untuk membantu & mempermudah menyelesaikan pekerjaan', '01', 4, true),
('Spareparts adalah Komponen/ bagian dari suatu alat yg digunakan utk memperbaiki/ menggantikan bagian peralatan/ mesin yg rusak, aus/ tidak berfungsi sesuai standar kinerja yg diharapkan', '02', 4, true),
('Accessories adalah Benda/ barang tambahan yg tdk termasuk dalam unit utama, berfungsi sebagai pelengkap yg memberikan nilai tambah baik dari segi kenyamanan maupun fungsionalitas suatu peralatan', '03', 4, true),
('Instrument adalah Alat kesehatan yang digunakan langsung dalam tindakan operasi, pembedahan, dan/atau perawatan kepada pasien', '04', 4, true),
('Medical Gas adalah segala sesuatu yang berkaitan dengan gas medis dan vakum medis mulai dari sumber gas, instalasi, maupun outlet dan peralatan pendukungnya', '05', 4, true),
('Unit adalah Peralatan kesehatan/ medis lengkap yang berfungsi secara mandiri untuk menjalankan proses/ tugas tertentu', '06', 4, true),
-- FA PERALATAN KANTOR KELOMPOK I
('Tools adalah Alat/ perkakas/ sarana yg digunakan secara langsung dgn tangan untuk membantu & mempermudah menyelesaikan pekerjaan', '01', 5, true),
('Spareparts adalah Komponen/ bagian dari suatu alat yg digunakan utk memperbaiki/ menggantikan bagian peralatan/ mesin yg rusak, aus/ tidak berfungsi sesuai standar kinerja yg diharapkan', '02', 5, true),
('Accessories adalah Benda/ barang tambahan yg tdk termasuk dalam unit utama, berfungsi sebagai pelengkap yg memberikan nilai tambah baik dari segi kenyamanan maupun fungsionalitas suatu peralatan', '03', 5, true),
('Hardware adalah semua komponen fisik pada komputer atau perangkat elektronik yang dapat dilihat secara kasat mata dan disentuh secara langsung', '04', 5, true),
-- FA PERALATAN KANTOR KELOMPOK II
('Tools adalah Alat/ perkakas/ sarana yg digunakan secara langsung dgn tangan untuk membantu & mempermudah menyelesaikan pekerjaan', '01', 6, true),
('Spareparts adalah Komponen/ bagian dari suatu alat yg digunakan utk memperbaiki/ menggantikan bagian peralatan/ mesin yg rusak, aus/ tidak berfungsi sesuai standar kinerja yg diharapkan', '02', 6, true),
('Accessories adalah Benda/ barang tambahan yg tdk termasuk dalam unit utama, berfungsi sebagai pelengkap yg memberikan nilai tambah baik dari segi kenyamanan maupun fungsionalitas suatu peralatan', '03', 6, true),
('Hardware adalah semua komponen fisik pada komputer atau perangkat elektronik yang dapat dilihat secara kasat mata dan disentuh secara langsung', '04', 6, true),
-- FA FURNITURE KELOMPOK I
('Tools adalah Alat/ perkakas/ sarana yg digunakan secara langsung dgn tangan untuk membantu & mempermudah menyelesaikan pekerjaan', '01', 7, true),
('Spareparts adalah Komponen/ bagian dari suatu alat yg digunakan utk memperbaiki/ menggantikan bagian peralatan/ mesin yg rusak, aus/ tidak berfungsi sesuai standar kinerja yg diharapkan', '02', 7, true),
('Accessories adalah Benda/ barang tambahan yg tdk termasuk dalam unit utama, berfungsi sebagai pelengkap yg memberikan nilai tambah baik dari segi kenyamanan maupun fungsionalitas suatu peralatan', '03', 7, true),
('Furniture adalah Perabot/ perlengkapan rumah tangga yg digunakan utk melengkapi ruangan, mendukung aktivitas/ pekerjaan sehari-hari', '04', 7, true),
-- FA FURNITURE KELOMPOK II
('Tools adalah Alat/ perkakas/ sarana yg digunakan secara langsung dgn tangan untuk membantu & mempermudah menyelesaikan pekerjaan', '01', 8, true),
('Spareparts adalah Komponen/ bagian dari suatu alat yg digunakan utk memperbaiki/ menggantikan bagian peralatan/ mesin yg rusak, aus/ tidak berfungsi sesuai standar kinerja yg diharapkan', '02', 8, true),
('Accessories adalah Benda/ barang tambahan yg tdk termasuk dalam unit utama, berfungsi sebagai pelengkap yg memberikan nilai tambah baik dari segi kenyamanan maupun fungsionalitas suatu peralatan', '03', 8, true),
('Furniture adalah Perabot/ perlengkapan rumah tangga yg digunakan utk melengkapi ruangan, mendukung aktivitas/ pekerjaan sehari-hari', '04', 8, true),
-- FA MEKANIKAL & ELEKTRIKAL KELOMPOK I
('Tools adalah Alat/ perkakas/ sarana yg digunakan secara langsung dgn tangan untuk membantu & mempermudah menyelesaikan pekerjaan', '01', 9, true),
('Spareparts adalah Komponen/ bagian dari suatu alat yg digunakan utk memperbaiki/ menggantikan bagian peralatan/ mesin yg rusak, aus/ tidak berfungsi sesuai standar kinerja yg diharapkan', '02', 9, true),
('Accessories adalah Benda/ barang tambahan yg tdk termasuk dalam unit utama, berfungsi sebagai pelengkap yg memberikan nilai tambah baik dari segi kenyamanan maupun fungsionalitas suatu peralatan', '03', 9, true),
('Mechanical adalah Sesuatu yg berkaitan dgn mesin & alat2 mekanik yg cara kerjanya mengandalkan pergerakan fisik komponen seperti roda gigi & tuas', '04', 9, true),
('Electrical adalah Sesuatu yang menggunakan, menghasilkan/ berkaitan dgn arus, muatan, dan energi listrik, baik dalam skala kecil maupun besar', '05', 9, true),
('Electronic adalah Segala hal yg berkaitan dgn alat/ sistem yg bekerja menggunakan aliran listrik & berdasarkan prinsip elektronika', '06', 9, true),
('HVAC adalah singkatan dari Heating, Ventilation, and Air Conditioning (Pemanasan, Ventilasi, dan Pengkondisian Udara) yang merupakan sistem terintegrasi yang berfungsi untuk mengatur suhu, kelembapan, dan menjaga kualitas udara agar ruangan tetap nyaman dan aman bagi penghuninya', '07', 9, true),
('CCTV adalah sistem pengawasan yang menggunakan kamera video untuk menangkap dan mengirimkan gambar ke monitor atau perangkat perekam di lokasi tertentu', '08', 9, true),
-- FA MEKANIKAL & ELEKTRIKAL KELOMPOK II
('Tools adalah Alat/ perkakas/ sarana yg digunakan secara langsung dgn tangan untuk membantu & mempermudah menyelesaikan pekerjaan', '01', 10, true),
('Spareparts adalah Komponen/ bagian dari suatu alat yg digunakan utk memperbaiki/ menggantikan bagian peralatan/ mesin yg rusak, aus/ tidak berfungsi sesuai standar kinerja yg diharapkan', '02', 10, true),
('Accessories adalah Benda/ barang tambahan yg tdk termasuk dalam unit utama, berfungsi sebagai pelengkap yg memberikan nilai tambah baik dari segi kenyamanan maupun fungsionalitas suatu peralatan', '03', 10, true),
('Mechanical adalah Sesuatu yg berkaitan dgn mesin & alat2 mekanik yg cara kerjanya mengandalkan pergerakan fisik komponen seperti roda gigi & tuas', '04', 10, true),
('Electrical adalah Sesuatu yang menggunakan, menghasilkan/ berkaitan dgn arus, muatan, dan energi listrik, baik dalam skala kecil maupun besar', '05', 10, true),
('Electronic adalah Segala hal yg berkaitan dgn alat/ sistem yg bekerja menggunakan aliran listrik & berdasarkan prinsip elektronika', '06', 10, true),
('HVAC adalah singkatan dari Heating, Ventilation, and Air Conditioning (Pemanasan, Ventilasi, dan Pengkondisian Udara) yang merupakan sistem terintegrasi yang berfungsi untuk mengatur suhu, kelembapan, dan menjaga kualitas udara agar ruangan tetap nyaman dan aman bagi penghuninya', '07', 10, true),
('CCTV adalah sistem pengawasan yang menggunakan kamera video untuk menangkap dan mengirimkan gambar ke monitor atau perangkat perekam di lokasi tertentu', '08', 10, true),
-- FA KENDARAAN KELOMPOK I
('Tools adalah Alat/ perkakas/ sarana yg digunakan secara langsung dgn tangan untuk membantu & mempermudah menyelesaikan pekerjaan', '01', 11, true),
('Spareparts adalah Komponen/ bagian dari suatu alat yg digunakan utk memperbaiki/ menggantikan bagian peralatan/ mesin yg rusak, aus/ tidak berfungsi sesuai standar kinerja yg diharapkan', '02', 11, true),
('Accessories adalah Benda/ barang tambahan yg tdk termasuk dalam unit utama, berfungsi sebagai pelengkap yg memberikan nilai tambah baik dari segi kenyamanan maupun fungsionalitas suatu peralatan', '03', 11, true),
('Vehicle adalah Kendaraan/ alat transportasi yg digunakan utk membawa/ mengangkut orang dan/atau barang dari satu tempat ke tempat lain', '04', 11, true),
-- FA KENDARAAN KELOMPOK II
('Tools adalah Alat/ perkakas/ sarana yg digunakan secara langsung dgn tangan untuk membantu & mempermudah menyelesaikan pekerjaan', '01', 12, true),
('Spareparts adalah Komponen/ bagian dari suatu alat yg digunakan utk memperbaiki/ menggantikan bagian peralatan/ mesin yg rusak, aus/ tidak berfungsi sesuai standar kinerja yg diharapkan', '02', 12, true),
('Accessories adalah Benda/ barang tambahan yg tdk termasuk dalam unit utama, berfungsi sebagai pelengkap yg memberikan nilai tambah baik dari segi kenyamanan maupun fungsionalitas suatu peralatan', '03', 12, true),
('Vehicle adalah Kendaraan/ alat transportasi yg digunakan utk membawa/ mengangkut orang dan/atau barang dari satu tempat ke tempat lain', '04', 12, true),
-- F/A ASET TIDAK BERWUJUD
('Software adalah kumpulan instruksi, data, atau program digital yang digunakan untuk mengoperasikan komputer dan menjalankan perintah tertentu', '01', 13, true),
('License adalah pemberian izin resmi dari pemilik Hak Kekayaan Intelektual (HKI) kepada pihak lain untuk menggunakan, memproduksi, atau mengomersialkan karya, merek, atau teknologi tersebut tanpa mengalihkan kepemilikannya, biasanya diatur dalam perjanjian berjangka waktu dan syarat tertentu', '02', 13, true),
-- INVENTARIS MEDIS
('Tools adalah Alat/ perkakas/ sarana yg digunakan secara langsung dgn tangan untuk membantu & mempermudah menyelesaikan pekerjaan', '01', 14, true),
('Spareparts adalah Komponen/ bagian dari suatu alat yg digunakan utk memperbaiki/ menggantikan bagian peralatan/ mesin yg rusak, aus/ tidak berfungsi sesuai standar kinerja yg diharapkan', '02', 14, true),
('Accessories adalah Benda/ barang tambahan yg tdk termasuk dalam unit utama, berfungsi sebagai pelengkap yg memberikan nilai tambah baik dari segi kenyamanan maupun fungsionalitas suatu peralatan', '03', 14, true),
('Instrument adalah Alat kesehatan yang digunakan langsung dalam tindakan operasi, pembedahan, dan/atau perawatan kepada pasien', '04', 14, true),
('HSE adalah segala sesuatu yang berkaitan dengan Keselamatan dan Kesehatan Kerja', '05', 14, true),
-- INVENTARIS UMUM
('Tools adalah Alat/ perkakas/ sarana yg digunakan secara langsung dgn tangan untuk membantu & mempermudah menyelesaikan pekerjaan', '01', 15, true),
('Spareparts adalah Komponen/ bagian dari suatu alat yg digunakan utk memperbaiki/ menggantikan bagian peralatan/ mesin yg rusak, aus/ tidak berfungsi sesuai standar kinerja yg diharapkan', '02', 15, true),
('Accessories adalah Benda/ barang tambahan yg tdk termasuk dalam unit utama, berfungsi sebagai pelengkap yg memberikan nilai tambah baik dari segi kenyamanan maupun fungsionalitas suatu peralatan', '03', 15, true),
('Mechanical adalah Sesuatu yg berkaitan dgn mesin & alat2 mekanik yg cara kerjanya mengandalkan pergerakan fisik komponen seperti roda gigi & tuas', '04', 15, true),
('Electrical adalah Sesuatu yang menggunakan, menghasilkan/ berkaitan dgn arus, muatan, dan energi listrik, baik dalam skala kecil maupun besar', '05', 15, true),
('Electronic adalah Segala hal yg berkaitan dgn alat/ sistem yg bekerja menggunakan aliran listrik & berdasarkan prinsip elektronika', '06', 15, true),
('Sanitary adalah Segala peralatan/ perlengkapan yg terpasang dilingkungan yg berfungsi untuk menunjang kebersihan, kesehatan & kenyamanan', '07', 15, true),
('CCTV adalah sistem pengawasan yang menggunakan kamera video untuk menangkap dan mengirimkan gambar ke monitor atau perangkat perekam di lokasi tertentu', '08', 15, true);
-- FA TANAH (fatid 1) dan FA AHG KELOMPOK I/II/III, FA PROPERTI INVESTASI BANGUNAN/TANAH (fatid 16-20)
-- tidak mendapat Sub Kategori Asset baru, sesuai lampiran PDF (ditandai "-")
-- PF-227526-TC92758-Rename_Subkategori_Asset[AI] END

-- PF-227526-TC92758-Rename_Subkategori_Asset[AI] START
-- Perbaikan: fascname yang sudah terlanjur di-insert pakai label singkat (kolom "Sub Category HAMSTER"),
-- padahal seharusnya pakai teks kolom "TERAMEDIK -> yang akan menjadi Sub Category" (lampiran PDF)
UPDATE fixed_asset_sub_category SET fascname = 'Software adalah kumpulan instruksi, data, atau program digital yang digunakan untuk mengoperasikan komputer dan menjalankan perintah tertentu' WHERE fascname = 'Software' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'License adalah pemberian izin resmi dari pemilik Hak Kekayaan Intelektual (HKI) kepada pihak lain untuk menggunakan, memproduksi, atau mengomersialkan karya, merek, atau teknologi tersebut tanpa mengalihkan kepemilikannya, biasanya diatur dalam perjanjian berjangka waktu dan syarat tertentu' WHERE fascname = 'License' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Plumbing adalah Sistem jaringan perpipaan yg berfungsi utk menyalurkan air bersih ke seluruh bagian bangunan, serta mengalirkan & membuang air limbah/ kotoran' WHERE fascname = 'Plumbing' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Building adalah gedung atau bangunan permanen' WHERE fascname = 'Building' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Tools adalah Alat/ perkakas/ sarana yg digunakan secara langsung dgn tangan untuk membantu & mempermudah menyelesaikan pekerjaan' WHERE fascname = 'Tools' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Spareparts adalah Komponen/ bagian dari suatu alat yg digunakan utk memperbaiki/ menggantikan bagian peralatan/ mesin yg rusak, aus/ tidak berfungsi sesuai standar kinerja yg diharapkan' WHERE fascname = 'Spareparts' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Accessories adalah Benda/ barang tambahan yg tdk termasuk dalam unit utama, berfungsi sebagai pelengkap yg memberikan nilai tambah baik dari segi kenyamanan maupun fungsionalitas suatu peralatan' WHERE fascname = 'Accessories' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Furniture adalah Perabot/ perlengkapan rumah tangga yg digunakan utk melengkapi ruangan, mendukung aktivitas/ pekerjaan sehari-hari' WHERE fascname = 'Furniture' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Vehicle adalah Kendaraan/ alat transportasi yg digunakan utk membawa/ mengangkut orang dan/atau barang dari satu tempat ke tempat lain' WHERE fascname = 'Vehicle' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Mechanical adalah Sesuatu yg berkaitan dgn mesin & alat2 mekanik yg cara kerjanya mengandalkan pergerakan fisik komponen seperti roda gigi & tuas' WHERE fascname = 'Mechanical' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Electrical adalah Sesuatu yang menggunakan, menghasilkan/ berkaitan dgn arus, muatan, dan energi listrik, baik dalam skala kecil maupun besar' WHERE fascname = 'Electrical' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Electronic adalah Segala hal yg berkaitan dgn alat/ sistem yg bekerja menggunakan aliran listrik & berdasarkan prinsip elektronika' WHERE fascname = 'Electronic' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'HVAC adalah singkatan dari Heating, Ventilation, and Air Conditioning (Pemanasan, Ventilasi, dan Pengkondisian Udara) yang merupakan sistem terintegrasi yang berfungsi untuk mengatur suhu, kelembapan, dan menjaga kualitas udara agar ruangan tetap nyaman dan aman bagi penghuninya' WHERE fascname = 'HVAC' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'CCTV adalah sistem pengawasan yang menggunakan kamera video untuk menangkap dan mengirimkan gambar ke monitor atau perangkat perekam di lokasi tertentu' WHERE fascname = 'CCTV' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Hardware adalah semua komponen fisik pada komputer atau perangkat elektronik yang dapat dilihat secara kasat mata dan disentuh secara langsung' WHERE fascname = 'Hardware' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Sanitary adalah Segala peralatan/ perlengkapan yg terpasang dilingkungan yg berfungsi untuk menunjang kebersihan, kesehatan & kenyamanan' WHERE fascname = 'Sanitary' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Instrument adalah Alat kesehatan yang digunakan langsung dalam tindakan operasi, pembedahan, dan/atau perawatan kepada pasien' WHERE fascname = 'Instrument' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Medical Gas adalah segala sesuatu yang berkaitan dengan gas medis dan vakum medis mulai dari sumber gas, instalasi, maupun outlet dan peralatan pendukungnya' WHERE fascname = 'Medical Gas' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'Unit adalah Peralatan kesehatan/ medis lengkap yang berfungsi secara mandiri untuk menjalankan proses/ tugas tertentu' WHERE fascname = 'Unit' AND is_active = true;
UPDATE fixed_asset_sub_category SET fascname = 'HSE adalah segala sesuatu yang berkaitan dengan Keselamatan dan Kesehatan Kerja' WHERE fascname = 'HSE' AND is_active = true;
-- PF-227526-TC92758-Rename_Subkategori_Asset[AI] END
