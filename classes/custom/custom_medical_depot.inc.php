<?php
class custom_medical_depot extends medical_depot
{
  /** new barang masuk keluar **/
  function sub_stok_inout ($base)/*{{{*/
  {
  //   if($this->S['userdata']->pid==1)$base->db->debug = true;
    $tpl = $base->_get_tpl('stock_inout.html');

    $mode = $this->get_var('mode');
    $cari = $this->get_var('search');
    $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    $tgl1ori = $this->get_var('tgl1');
    $tgl2ori = $this->get_var('tgl2');
  $kodebrg = trim($this->get_var('kodebrg'));
    $brg = trim($this->get_var('brg'));
    $kode_gk = $this->get_var('kode_gk');
    $kel_brg = $this->get_var('kel_brg');
  $kode_bentuk = $this->get_var('kode_bentuk');
    $gol = $this->get_var('gol');
    $brg = $this->get_var('brg');
  $from = $this->get_var('from');
  $coaid    = trim($this->get_var('coaid'));
  /**
  if($from=='apotek'){
    $vmod = "apotek_pharmacy_depot";
  }else{
    $vmod = "pharmacy_depot";
  }
  **/
    $vmod = "pharmacy_depot";


    //XLS ATAU HTML ?
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=barang_masuk_keluar.xls');

      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd     = fopen ($filename, "r");
      $css    = fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
      $fd     = fopen ($filename, "r");
      $css    .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
      $fd     = fopen ($filename, "r");
      $css    .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $newtpl = $base->_get_tpl('one_var.html');
      $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
      $newtpl->parseConcat();
    }
    else
    {
      $tpl->defineDynamicBlock(array('row'));
    }

    $sql = "SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
            FROM mst_otoritas_d b 
            WHERE b.kode_otoritas<>-2  ORDER BY lower(b.otoritas_d) ";
    $rs  = $base->dbquery($sql);
    $sql = "SELECT kel_brg,kel_brg FROM mst_barang GROUP BY kel_brg ORDER BY kel_brg";
    $rst = $base->dbquery($sql);

    if ($mode == '')
    {
      $listxt = $base->getLang('Stok Barang Di Ruangan');
    }
    else
    {
      $listxt = $base->getLang('Stok Barang Expired Di Ruangan');
    }

    if ($this->get_var('xls') != 'yes')
    {
        $fungsi =  $base->getLang('Fungsi');
    }

    // golongan
    $Gsql = "SELECT 'Logistik', 1 UNION SELECT 'Obat/Alkes', 2";
    $Grs = $base->dbquery($Gsql);
    //cbcoa
  //$sqlcoa = "SELECT coacode||'::'||coaname, coaid FROM gl_coa WHERE coacode LIKE '1112%%%' and allow_post = 't'";
  $sqlcoa = "select DISTINCT ON (b.coacode) b.coacode||'::'||b.coaname, b.coaid
    from mst_kel_brg a, gl_coa b
    where a.coa_inv=b.coaid AND b.coacode LIKE '11%' AND a.coa_adjustment is not null AND allow_post='t'
    ORDER BY b.coacode";
  $coa  = $base->dbquery($sqlcoa);
  $cbcoa  = $coa->getMenu2('coaid',$coaid,true,false,0,"class='textbox' id='coaid'");

  $rsbentuk = $base->dbquery("SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk");

    $tpl->assign(array(
  'Coa Inv'   => $base->getLang("Coa Inventory"),
  'CBCOA'     => $cbcoa,

          'LIST'           => $listxt,
          'MODE'           => $mode,
          'golongan'       => $base->getLang('Kategori Barang'),
          'gol'       => $base->getLang('Golongan Barang'),
          'ruangan'        => $base->getLang('Ruangan'),
          'SEMUA_GDG'      => $base->getLang('Semua'),
          'LIHAT'          => $base->getLang('Lihat'),
          'KODE'           => $base->getLang('Kode Item'),
          'barang'         => $base->getLang('Nama Item'),
          'ITEM'           => $base->getLang('Nama Item'),
          'GOL'            => $base->getLang('Kategori Item'),
          'SAT'            => $base->getLang('Satuan'),
          'AWAL'           => $base->getLang('Awal Qty'),
          'AWALAMOUNT'     => $base->getLang('Awal<br>Rp.'),
          'ADJ'            => $base->getLang('Adj.'),
          'ADJAMOUNT'      => $base->getLang('Adj.<br>Rp.'),
          'IN'             => $base->getLang('Masuk Qty'),
          'INAMOUNT'       => $base->getLang('Masuk<br>Rp.'),
          'OUT'            => $base->getLang('Keluar Qty'),
          'OUTAMOUNT'      => $base->getLang('Keluar<br>Rp.'),
          'AKHIR'          => $base->getLang('Akhir'),
      'kodebrg'      => $kodebrg,
          'brg'            => $brg,
          'tanggal'        => $base->getLang('Tanggal'),
          'TERSEDIA'       => $base->getLang('Tersedia'),
          'DLM_PESANAN'    => $base->getLang('Dlm Pesanan'),
          'UNIT'           => $base->getLang('Satuan'),
          'EXP'            => $base->getLang('Expired'),
          'MIN'            => $base->getLang('Min Qty'),
      'Material Group'  => $base->getLang('Material Group'),
      'CBMATERIAL'    => $rsbentuk->getMenu2('kode_bentuk',$kode_bentuk,true,false,0,"class='textbox'"),
          'FUNGSI'         => $fungsi,
          'EXP_TIME'       => $base->getLang('Jenis'),
          'combo_ruangan'  => $rs->getMenu2('kode_gk',$kode_gk,true,false,0,"class='textbox'"),
          'combo_golongan' => $rst->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox'"),
          'cmbGol' => $Grs->getMenu2('gol',$gol,true,false,0,"class='textbox'"),
      'SID'            => MYSID,
      'VMOD'      => $vmod,
      'VFROM'     => $from,
          'tgl1'           => $tgl1,
          'tgl2'           => $tgl2,
          'TITLE'          => $base->getLang("Summary Barang Masuk dan Keluar"),
          ));

    $addJOIN = '';

    if ($kel_brg != '')
    {
      $addJOIN = " AND cc.kel_brg='$kel_brg'";
    }

  if($kode_gk!='')
    {
        //$addsqlnya = " AND aa.kode_gk={$kode_gk} ";

    }

  if($coaid != '') {
    $addsqlnya .= " AND aa.coaid='$coaid' ";
    $addsqlnya2 .= " AND aa.coaid='$coaid'";
  }

  if($kodebrg != '')  $addsqlnya .= " AND lower(cc.kode_brg) LIKE lower('%$kodebrg%')";

  if($brg != '') $addsqlnya .= " AND lower(cc.nama_brg) LIKE lower('%$brg%')";

    if($gol!="")
    {
    if($gol=="1")
    {
      $addJOIN2 = "INNER JOIN mst_golongan ff ON (ff.kode_golongan=cc.kode_golbrg AND ff.is_log='t')";
    }
    elseif($gol=="2")
    {
      $addJOIN2 = " INNER JOIN mst_golongan ff ON (ff.kode_golongan=cc.kode_golbrg AND (ff.is_log='f' OR ff.is_log IS NULL))";
    }
  }

  if($kode_bentuk != '')
    $addsqlnya .= " AND cc.kode_benbrg = '".$kode_bentuk."' ";

    if ($kode_gk != '')
    {
      //$addsqlnya .= " AND aa.kode_gk=".intval($kode_gk);
    }

    
    /*$sql = "SELECT
          aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg,  
                SUM(CASE WHEN (DATE(aa.trans_date) < DATE('$tgl1')) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS awal,
                SUM(CASE WHEN (DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol > 0) THEN 
                  (aa.vol*bb.isikecil) ELSE 0 END) AS masuk,
                SUM(CASE WHEN (DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0) THEN 
                            (aa.vol*bb.isikecil) ELSE 0 END) AS keluar,
        SUM(aa.vol*bb.isikecil) as volume_akhir,
                (SUM(CASE WHEN (DATE(aa.trans_date) < DATE('$tgl1')) THEN (aa.debet-aa.credit) ELSE 0 END))  AS amount_awal,
                
                (SUM(CASE WHEN (DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND (aa.vol >= 0 OR (aa.vol < 0 AND (aa.debet-aa.credit) > 0)) ) THEN (aa.debet-aa.credit) ELSE 0 END)) AS masuk_amount,
                 
                (SUM(CASE WHEN (DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0 AND (aa.credit-aa.debet)>=0 ) THEN (aa.credit-aa.debet) ELSE 0 END)) AS keluar_amount,
                
                  SUM(aa.debet-aa.credit) AS amount
                
            FROM gl_transdetail aa
            JOIN gl_trans ab ON (aa.gltid=ab.gltid AND ab.is_posted='t')
            INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
            INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg {$addJOIN})
            INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
            {$addJOIN2}
      
            WHERE 1=1 
              AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.kode_satuan IS NOT NULL AND aa.reff_date IS NOT NULL AND aa.vol IS NOT NULL
        {$addsqlnya}
                AND DATE(aa.trans_date) <= date('$tgl2')
                  /**
                AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                AND aa.kode_satuan IS NOT NULL AND aa.reff_date IS NOT NULL
                
            GROUP BY aa.kode_brg, cc.nama_brg, cc.kel_brg,  cc.kode_satuan
      ORDER BY cc.nama_brg";*/

      
      $sql = "SELECT * FROM (
	      SELECT cc.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg,
                SUM(awal) AS awal, SUM(masuk) AS masuk, SUM(keluar) AS keluar, SUM(volume_akhir) AS volume_akhir
                ,SUM(amount_awal) AS amount_awal, SUM(masuk_amount) AS masuk_amount, SUM(keluar_amount) AS keluar_amount
                ,SUM(amount) AS amount
              FROM
              (

              
                (SELECT
                    aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg,  
                          SUM(CASE WHEN (DATE(aa.trans_date) < DATE('$tgl1')) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS awal,
                          SUM(CASE WHEN (DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol > 0) THEN 
                            (aa.vol*bb.isikecil) ELSE 0 END) AS masuk,
                          SUM(CASE WHEN (DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0) THEN 
                                      (aa.vol*bb.isikecil) ELSE 0 END) AS keluar,
                  SUM(aa.vol*bb.isikecil) as volume_akhir,
                          (SUM(CASE WHEN (DATE(aa.trans_date) < DATE('$tgl1')) THEN (aa.debet-aa.credit) ELSE 0 END))  AS amount_awal,
                          
                          (SUM(CASE WHEN (DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND (aa.vol >= 0 OR (aa.vol < 0 AND (aa.debet-aa.credit) > 0)) ) THEN (aa.debet-aa.credit) ELSE 0 END)) AS masuk_amount,
                           
                          (SUM(CASE WHEN (DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0 AND (aa.credit-aa.debet)>=0 ) THEN (aa.credit-aa.debet) ELSE 0 END)) AS keluar_amount,
                          
                            SUM(aa.debet-aa.credit) AS amount
                          
                      FROM gl_transdetail aa
                      JOIN gl_trans ab ON (aa.gltid=ab.gltid /*AND ab.is_posted='t'*/)
                      INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                      INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg )
                      INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                      
                
                      WHERE 1=1 
                        
                        AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.kode_satuan IS NOT NULL AND aa.reff_date IS NOT NULL AND aa.vol IS NOT NULL
                        $addsqlnya
                          AND DATE(aa.trans_date) <= date('$tgl2')
                      GROUP BY aa.kode_brg, cc.nama_brg, cc.kel_brg,  cc.kode_satuan
                      --ORDER BY cc.nama_brg
                )
            UNION ALL
                (
                  --lain - lain itu dari salah kode satuan, gak ada reff_date nya trus dari manual jurnal
                  SELECT
                          'Lain - Lain' AS kode_brg, 'Lain - Lain' as nama_brg, '' as kode_satuan, '' as kel_brg,  
                            0 as awal, 0 as masuk, 0 as keluar, 0 as volume_akhir
			    --, 0 as amount_awal
			    , (SUM(CASE WHEN (DATE(aa.trans_date) < DATE('$tgl1')) THEN (aa.debet-aa.credit) ELSE 0 END))  AS amount_awal
			    ,(SUM(CASE WHEN (DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND (aa.debet-aa.credit) > 0 ) THEN (aa.debet-aa.credit) ELSE 0 END)) AS masuk_amount
			    ,(SUM(CASE WHEN (DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND (aa.credit-aa.debet)>=0 ) THEN (aa.credit-aa.debet) ELSE 0 END)) AS keluar_amount
			    --, 0 as masuk_amount
                            --, 0 as keluar_amount, 
                      ,SUM(debet-credit) AS amount
                            
                        FROM gl_transdetail aa
                        LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                        LEFT JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg )
                        
                  WHERE 1=1
                        $addsqlnya2
                        AND DATE(aa.trans_date) <= date('$tgl2')
                        AND (bb.kode_satuan is null OR aa.reff_date IS NULL OR cc.kode_brg IS NULL)
                   
                  )
              ) cc
              GROUP BY cc.kode_brg, cc.nama_brg, cc.kel_brg,  cc.kode_satuan ) a
	      ORDER BY a.nama_brg

	";


	if($kode_gk !=''){
        $sql = "SELECT * FROM (
                      SELECT cc.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg,
                              SUM(awal) AS awal, SUM(masuk) AS masuk, SUM(keluar) AS keluar, SUM(volume_akhir) AS volume_akhir
                              ,SUM(amount_awal) AS amount_awal, SUM(masuk_amount) AS masuk_amount, SUM(keluar_amount) AS keluar_amount
                              ,SUM(amount) AS amount
                            FROM
                            (

                            
                              (SELECT
                                  aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg,  
                                        SUM(CASE WHEN (DATE(aa.trans_date) < DATE('$tgl1') AND aa.kode_gk=$kode_gk) THEN 
                                          (aa.vol*bb.isikecil) ELSE 0 END) AS awal,

                                        SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND 
                                        DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol > 0  AND aa.kode_gk=$kode_gk) THEN 
                                        (aa.vol*bb.isikecil) ELSE 0 END) AS masuk,
                                        
                                        SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0  AND aa.kode_gk=$kode_gk) THEN 
                                            (aa.vol*bb.isikecil) ELSE 0 END) AS keluar,
                                              
                                        SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.vol*bb.isikecil ELSE 0 END) as volume_akhir,
                                        
                                        (SELECT 
                                                (SUM(CASE WHEN  xx.kode_gk=$kode_gk THEN xx.vol*yy.isikecil ELSE 0 END)
                                                *
                                                SUM(CASE WHEN xx.debet>0 THEN xx.debet ELSE (-1 * xx.credit) END) / CASE WHEN SUM(xx.vol*yy.isikecil)=0 THEN 1 ELSE SUM(xx.vol*yy.isikecil) END) AS amount

                                          FROM gl_transdetail xx
                                            INNER JOIN barang_satuan yy ON (xx.kode_brg=yy.kode_brg AND xx.kode_satuan=yy.kode_satuan)
                                            INNER JOIN mst_barang zz ON (xx.kode_brg=zz.kode_brg )
                                          WHERE 1=1
                                            AND xx.kode_brg = aa.kode_brg
                                            AND DATE(xx.trans_date) <= (SELECT date('$tgl2') - interval '1 month')
                                            AND xx.kode_brg IS NOT NULL AND xx.kode_gk IS NOT NULL AND xx.vol IS NOT NULL 
                                            AND xx.kode_satuan IS NOT NULL AND xx.reff_date IS NOT NULL
                                            AND (SUBSTRING(xx.log_data,1,7)<>'HD_ADM:' OR xx.log_data ISNULL)
                                          GROUP BY xx.kode_brg, zz.nama_brg, zz.kel_brg, zz.kode_satuan 
                                          ORDER BY zz.nama_brg ) AS amount_awal,
                                        
                                        (SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') 
                                            AND DATE('$tgl2') AND aa.vol > 0  AND aa.kode_gk=$kode_gk) THEN (aa.vol*bb.isikecil) ELSE 0 END)
                                           *
                                          SUM(CASE WHEN aa.debet>0 THEN aa.debet ELSE (-1 * aa.credit) END) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 
                                                THEN 1 ELSE SUM(aa.vol*bb.isikecil) END) AS masuk_amount,
                                         
                                        (SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') 
                                            AND DATE('$tgl2') AND aa.vol < 0  AND aa.kode_gk=$kode_gk) THEN (aa.vol*bb.isikecil) ELSE 0 END)
                                           *
                                          SUM(CASE WHEN aa.debet>0 THEN aa.debet ELSE (-1 * aa.credit) END) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 
                                              THEN 1 ELSE SUM(aa.vol*bb.isikecil) END) AS keluar_amount,
                                        
                                        (SUM(CASE WHEN  aa.kode_gk=$kode_gk THEN aa.vol*bb.isikecil ELSE 0 END)
                                           *
                                          SUM(CASE WHEN aa.debet>0 THEN aa.debet ELSE (-1 * aa.credit) END) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 
                                            THEN 1 ELSE SUM(aa.vol*bb.isikecil) END) AS amount
                                        
                                    FROM gl_transdetail aa
                                    JOIN gl_trans ab ON (aa.gltid=ab.gltid /*AND ab.is_posted='t'*/)
                                    INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                                    INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg )
                                    INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                                    
                              
                                    WHERE 1=1 
                                      
                                      AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.kode_satuan IS NOT NULL AND aa.reff_date IS NOT NULL AND aa.vol IS NOT NULL
                                       $addsqlnya
                                        AND DATE(aa.trans_date) <= date('$tgl2')
                                    GROUP BY aa.kode_brg, cc.nama_brg, cc.kel_brg,  cc.kode_satuan
                                    --ORDER BY cc.nama_brg
                              )
                          /*UNION ALL
                              (
                                --lain - lain itu dari salah kode satuan, gak ada reff_date nya trus dari manual jurnal
                                SELECT
                                        'Lain - Lain' AS kode_brg, 'Lain - Lain' as nama_brg, '' as kode_satuan, '' as kel_brg,  
                                          0 as awal, 0 as masuk, 0 as keluar, 0 as volume_akhir
                                        , (SUM(CASE WHEN (DATE(aa.trans_date) < DATE('01-03-2017')) THEN (aa.debet-aa.credit) ELSE 0 END))  AS amount_awal
                                        ,(SUM(CASE WHEN (DATE(aa.trans_date) BETWEEN DATE('01-03-2017') AND DATE('21-03-2017') AND (aa.debet-aa.credit) > 0 ) THEN (aa.debet-aa.credit) ELSE 0 END)) AS masuk_amount
                                        ,(SUM(CASE WHEN (DATE(aa.trans_date) BETWEEN DATE('01-03-2017') AND DATE('21-03-2017') AND (aa.credit-aa.debet)>=0 ) THEN (aa.credit-aa.debet) ELSE 0 END)) AS keluar_amount
                                        
                                    ,SUM(debet-credit) AS amount
                                          
                                      FROM gl_transdetail aa
                                      LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                                      LEFT JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg )
                                      
                                WHERE 1=1
                                       $addsqlnya2
                                      AND DATE(aa.trans_date) <= date('$tgl2')
                                      AND (bb.kode_satuan is null OR aa.reff_date IS NULL OR cc.kode_brg IS NULL)
                                 
                                )*/
                            ) cc
                            GROUP BY cc.kode_brg, cc.nama_brg, cc.kel_brg,  cc.kode_satuan ) a
                      ORDER BY a.nama_brg";
      }




    //TODO: data inventory yg ga ada attribut barangnya (inject, hack, dll ...)

    //die("<pre>$sql</pre>");
    if($this->get_var('tampil')=='yes')
    {
        $base->db->Execute("set statement_timeout=0");
        $base->dbquery("set work_mem to '400MB'");
        $p = new TeraNavbar($base);
      $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...

    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
    }
    //buat total
    //$rsx = $base->dbquery($sql);

    $l= "";
    $links = $p->getlinks("all","on");
    if(count($links) > 0)
    {
      for ($y = 0; $y < count($links); $y++)
      {
      $l .= $links[$y] ."&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
    }
    else
    {
      $tpl->assign('PREVNEXT','');
    }

    //$rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','<tr><td colspan="12">'.$base->getLang('Data tidak ditemukan !').'</td></tr>');
      $tpl->Assign('TVT','none');
    }else{
      $tpl->Assign('TVT','');
      while (!$rs->EOF)
      {
        if ($this->get_var('xls') != 'yes')
        {
          //mod=pharmacy_depot_detail_stok&cmd=detail_stok_rev&kel_brg=&kode_gk=0&kode_brg=OBT0047&coaid=&tgl_trans=17-05-2016&kode_golbrg=-1&mat_group=-1&kode_gk=0&gol=&nama_brg=amlo&CIPUTRA=gdjaosdu7ligldfbjinfj3d883
          /**
          $del_ref="<a href=\"\" onclick=\"NewWindow('?mod=pharmacy_depot_detail_stok&cmd=detail_stok_rev&tgl1=".$tgl1ori."&tgl2=".$tgl2ori."&kel_brg=".$kel_brg."&kode_gk=".$kode_gk."&kode_brg=".$rs->fields['kode_brg']."&".MYSID."','stok_detil_trans','800','600','yes');return false\">[Kartu stok]</a>" ;
          **/
          $del_ref = '';
        }

        $awal   = $rs->fields['awal'];//$rs_stok->fields['stok_awal'];
        $akhir  = $rs->fields['volume_akhir'];
        //$akhir  = $awal+$rs->fields['masuk']+$rs->fields['keluar']+$rs->fields['adj'];
        if($rs->fields['volume_akhir']==0) $volakhir = 1; else $volakhir = $rs->fields['volume_akhir'];
        $wacc   = $rs->fields['wacc'];//$rs->fields['amount']/$volakhir;//$base->dbGetOne("SELECT get_avg_value('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
        //$awalamount   = $wacc * $awal; //$rs->fields['amount_awal'];
        $awalamount = $rs->fields['amount_awal'];
        //$masukamount  = $wacc * $rs->fields['masuk'];//$rs->fields['masuk_amount'];
        $masukamount  = $rs->fields['masuk_amount'];
        //$keluaramount   = $wacc * $rs->fields['keluar'];//$rs->fields['keluar_amount'];//
        $keluaramount   = $rs->fields['keluar_amount'];//$rs->fields['keluar_amount'];//
        $adjamount    = $wacc * $rs->fields['adj']; //$rs->fields['adj_amount'];
        //$amount     = $wacc * $akhir; //$rs->fields['amount'];//
        $amount     = $rs->fields['amount'];//

        $tpl->assignDynamic('row', array(
        'VKODE'       => $rs->fields['kode_brg'],
        'VITEM'       => $rs->fields['nama_brg'],
        'VGOL'        => $rs->fields['kel_brg'],
        'VSAT'        => $rs->fields['kode_satuan'],
        'VMIN'        => $rs->fields['min_stok'],
      //  'VAWAL'       => $awal,
        'VAWAL'       => ceil($awal), //saya diminta buat menambahin syntak pembulatan ke atas..
        'VAWALAMOUNT'   => $this->get_var('xls') == 'yes' ? number_format($awalamount,2,',','') : number_format($awalamount,2,'.',','),
        'VIN'         => $rs->fields['masuk'],
        'VINAMOUNT'   => $this->get_var('xls') == 'yes' ? number_format($masukamount,2,',','') : number_format($masukamount,2,'.',','),
        'VOUT'        => ceil($rs->fields['keluar']),
        'VOUTAMOUNT'  => $this->get_var('xls') == 'yes' ? number_format($keluaramount,2,',','') :number_format($keluaramount,2,'.',','),
        'VADJ'        => $rs->fields['adj'],
        'VADJAMOUNT'  => $this->get_var('xls') == 'yes' ? number_format($adjamount,2,',','') : number_format($adjamount,2,'.',','),
      //  'VAKHIR'      => $akhir,
        'VAKHIR'      => ceil($akhir), //saya diminta buat menambahin syntak pembulatan ke atas..
        'VWACC'       => $this->get_var('xls') == 'yes' ? number_format($wacc,2,',','') : number_format($wacc,2,'.',','),
        'VAMOUNT'     => $this->get_var('xls') == 'yes' ? number_format($amount,2,',','') : number_format($amount,2,'.',','),
        'DEL_BUTT'    => $del,
        'VFUNGSI'     => $del_ref
        ));

        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
      //ngitung total
      $TVAWALAMOUNT = $TVINAMOUNT = $TVOUTAMOUNT =  $TVADJAMOUNT = $TVAMOUNT = 0;
      $sqlc = "SELECT SUM(x.amount_awal) as tvawalamount,
              SUM(x.masuk_amount) as tvinamount,
              SUM(x.keluar_amount) as tvoutamount, 
              SUM(x.amount) as tvamount
           FROM (".$sql.") x ";
      //echo "<pre>$sqlc</pre>";
      $rsx = $base->dbquery($sqlc);
      $TVAWALAMOUNT = $rsx->fields['tvawalamount'];
      $TVINAMOUNT   = $rsx->fields['tvinamount'];
      $TVOUTAMOUNT  = $rsx->fields['tvoutamount'];
      $TVADJAMOUNT  = $rsx->fields['tvadjamount'];
      $TVAMOUNT     = $rsx->fields['tvamount'];

      $tpl->assign(array(
      'TVAWALAMOUNT'  =>$this->get_var('xls') == 'yes' ? number_format($TVAWALAMOUNT,2,',','') :  number_format($TVAWALAMOUNT,2,'.',','),
      'TVINAMOUNT'  => $this->get_var('xls') == 'yes' ? number_format($TVINAMOUNT,2,',','') : number_format($TVINAMOUNT,2,'.',','),
      'TVOUTAMOUNT'   => $this->get_var('xls') == 'yes' ? number_format($TVOUTAMOUNT,2,',','') : number_format($TVOUTAMOUNT,2,'.',','),
      'TVADJAMOUNT'   => $this->get_var('xls') == 'yes' ? number_format($TVADJAMOUNT,2,',','') : number_format($TVADJAMOUNT,2,'.',','),
      'TVAMOUNT'    => $this->get_var('xls') == 'yes' ? number_format($TVAMOUNT,2,',','') : number_format($TVAMOUNT,2,'.',','),
      ));

    }
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->assign("PREVNEXT"," ");
      $newtpl->assign("PREVNEXT"," ");
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }

        $base->dbquery("set work_mem to DEFAULT");
    }
    else
    {
        $tpl->assign(array('row'=>'<tr><td colspan="12">&nbsp</td></tr>','PREVNEXT'=>''));
    $tpl->Assign('TVT','none');
    }



    $this->tpl = $tpl;
  }/*}}}*/

}

