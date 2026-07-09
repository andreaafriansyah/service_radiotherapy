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
