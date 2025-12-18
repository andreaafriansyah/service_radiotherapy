DECLARE
  ret timestamp;
  startvol numeric;
  myrec RECORD;
BEGIN
/***
FUNGSI INI MENCARI TANGGAL DIMANA ITEM AKAN MINUS
BILA DIKURANGI "myvol" PADA RANGE WAKTU TERTENTU
BILA RETURN NULL MAKA TIDAK AKAN ADA YG MINUS
***/

  SELECT INTO ret a.trans_date
  FROM (SELECT DISTINCT trans_date 
          FROM inventory_daily 
          WHERE kode_brg = mykode_brg AND kode_gk = mykode_gk AND 
                trans_date >= DATE(myfrom_date) AND trans_date <= myto_date) a 
  WHERE a.trans_date >= DATE(myfrom_date) AND a.trans_date <= myto_date AND
      (get_valid_qty(mykode_brg,mykode_satuan,mykode_gk,a.trans_date, myreff_date)-myvol) < 0
  LIMIT 1;
  IF ret IS NOT NULL THEN
    return ret;
  END IF;

  --cek per transaksi
  SELECT INTO startvol get_valid_qty(mykode_brg,mykode_satuan,mykode_gk,(myfrom_date-'1 day'::interval)::date, myreff_date);
  startvol := coalesce(startvol,0) - myvol;

  --RAISE INFO 'here %', startvol;

  FOR myrec IN SELECT a.kode_satuan, a.kode_gk, a.kode_brg, a.reff_date, SUM(a.vol*b.isikecil) AS myvol, a.trans_date
            FROM gl_transdetail a, barang_satuan b
            WHERE a.gttid <> 6 AND a.kode_brg=mykode_brg AND a.kode_gk=mykode_gk AND a.reff_date=myreff_date AND a.vol <> 0
            AND trans_date >= myfrom_date AND DATE(trans_date) <= myto_date
            AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan 
			GROUP BY a.gltid, a.kode_satuan, a.kode_gk, a.kode_brg, a.reff_date, a.trans_date
			ORDER BY a.trans_date
            LOOP
    startvol := startvol + myrec.myvol;
    --RAISE INFO 'here %:%:%', myrec.trans_date, startvol, myrec.myvol;
    IF ((startvol < 0) AND (myrec.trans_date >= myfrom_date)) THEN -- dihitung persis pada jam menit detik row tsb
      ret := myrec.trans_date;
      
      return ret;
    END IF;
    
  END LOOP;

  return null;          
END;
