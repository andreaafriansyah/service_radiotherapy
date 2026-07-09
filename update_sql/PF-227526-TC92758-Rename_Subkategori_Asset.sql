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
('Plumbing', '01', 2, true),
('Building', '02', 2, true),
-- FA PERALATAN MEDIS KELOMPOK I
('Tools', '01', 3, true),
('Spareparts', '02', 3, true),
('Accessories', '03', 3, true),
('Instrument', '04', 3, true),
('Medical Gas', '05', 3, true),
('Unit', '06', 3, true),
-- FA PERALATAN MEDIS KELOMPOK II
('Tools', '01', 4, true),
('Spareparts', '02', 4, true),
('Accessories', '03', 4, true),
('Instrument', '04', 4, true),
('Medical Gas', '05', 4, true),
('Unit', '06', 4, true),
-- FA PERALATAN KANTOR KELOMPOK I
('Tools', '01', 5, true),
('Spareparts', '02', 5, true),
('Accessories', '03', 5, true),
('Hardware', '04', 5, true),
-- FA PERALATAN KANTOR KELOMPOK II
('Tools', '01', 6, true),
('Spareparts', '02', 6, true),
('Accessories', '03', 6, true),
('Hardware', '04', 6, true),
-- FA FURNITURE KELOMPOK I
('Tools', '01', 7, true),
('Spareparts', '02', 7, true),
('Accessories', '03', 7, true),
('Furniture', '04', 7, true),
-- FA FURNITURE KELOMPOK II
('Tools', '01', 8, true),
('Spareparts', '02', 8, true),
('Accessories', '03', 8, true),
('Furniture', '04', 8, true),
-- FA MEKANIKAL & ELEKTRIKAL KELOMPOK I
('Tools', '01', 9, true),
('Spareparts', '02', 9, true),
('Accessories', '03', 9, true),
('Mechanical', '04', 9, true),
('Electrical', '05', 9, true),
('Electronic', '06', 9, true),
('HVAC', '07', 9, true),
('CCTV', '08', 9, true),
-- FA MEKANIKAL & ELEKTRIKAL KELOMPOK II
('Tools', '01', 10, true),
('Spareparts', '02', 10, true),
('Accessories', '03', 10, true),
('Mechanical', '04', 10, true),
('Electrical', '05', 10, true),
('Electronic', '06', 10, true),
('HVAC', '07', 10, true),
('CCTV', '08', 10, true),
-- FA KENDARAAN KELOMPOK I
('Tools', '01', 11, true),
('Spareparts', '02', 11, true),
('Accessories', '03', 11, true),
('Vehicle', '04', 11, true),
-- FA KENDARAAN KELOMPOK II
('Tools', '01', 12, true),
('Spareparts', '02', 12, true),
('Accessories', '03', 12, true),
('Vehicle', '04', 12, true),
-- F/A ASET TIDAK BERWUJUD
('Software', '01', 13, true),
('License', '02', 13, true),
-- INVENTARIS MEDIS
('Tools', '01', 14, true),
('Spareparts', '02', 14, true),
('Accessories', '03', 14, true),
('Instrument', '04', 14, true),
('HSE', '05', 14, true),
-- INVENTARIS UMUM
('Tools', '01', 15, true),
('Spareparts', '02', 15, true),
('Accessories', '03', 15, true),
('Mechanical', '04', 15, true),
('Electrical', '05', 15, true),
('Electronic', '06', 15, true),
('Sanitary', '07', 15, true),
('CCTV', '08', 15, true);
-- FA TANAH (fatid 1) dan FA AHG KELOMPOK I/II/III, FA PROPERTI INVESTASI BANGUNAN/TANAH (fatid 16-20)
-- tidak mendapat Sub Kategori Asset baru, sesuai lampiran PDF (ditandai "-")
-- PF-227526-TC92758-Rename_Subkategori_Asset[AI] END
