<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2009-01-07 12:59:48 PM
**/  
loadClass('dateparse');
class farmasi_report extends modules
{
  var $tpl = '';

  function farmasi_report(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("farmasi_report: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi_report: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
	
	if($submenu=='') $submenu = $this->get_var('mod');
    //echo( "HERE submenu=$submenu <br>\r\n");
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return;
  }/*}}}*/

  function sub_print_report_penerimaan($base)/*{{{*/
  {
      // if($_SESSION['userdata']->pid==1) $base->db->debug = true;


	  set_time_limit(0);
	  $sql = "set statement_timeout=0";
	  $base->dbquery($sql);

	  //B: use_db_mirror
	  $this->_check_use_db_mirror($base);
	  if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
	  $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

	  $base->dbQuery("set statement_timeout=0"); // no timeout
	  $base->dbQuery("set work_mem to '1GB'"); // set work memory
	  }
	  //E: use_db_mirror

      //B : cv 180215
      $itemprice   = $this->get_var('itemprice','f');
      $gizi   = $this->get_var('gizi','f');
      $narkotika = $this->get_var('narkotika','f');
      $excel = $this->get_var('xls');
      if($itemprice=="t"){
	if($gizi=='t')
          $tpl  = $base->_get_tpl('print_report_penerimaan_itemprice_gizi.html');
        else
          $tpl  = $base->_get_tpl('print_report_penerimaan_itemprice.html');
        $tpl->defineDynamicBlock('row');
      }else{
        $tpl  = $base->_get_tpl('print_report_penerimaan.html');
        $tpl1 =& $tpl->defineDynamicBlock('group');
        $tpl2 =& $tpl1->defineDynamicBlock('list');
      }
      if ($this->get_var('xls')=='t')
      {
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; '.'filename=report_penerimaan.xls');
        
        $filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
        $this->no_format_money = true;
      }
      $kate_brg = $this->get_var('kate_brg');
      $kate_log = $this->get_var('kate_log');
      //E : cv 180215
      
      $is_log      = $this->get_var('is_log');
      $type_report = $this->get_var('type_report');
      $coid        = $this->get_var('coid');
      $kode_brg    = $this->get_var('kode_brg');
      $nama_brg    = $this->get_var('nama_brg');
      $kode_supp   = $this->get_var('kode_supp');
      $kode_principal = $this->get_var('kode_principal');
      $tgl1        = date('d F Y',strtotime($this->get_var('tgl1')));
      $tgl2        = date('d F Y',strtotime($this->get_var('tgl2')));
      $tgl_sql1    = date('d-m-Y',strtotime($this->get_var('tgl1')));
      $tgl_sql2    = date('d-m-Y',strtotime($this->get_var('tgl2')));
      $is_bonus    = $this->get_var('is_bonus');
      
      //$base->db->debug = true;
      if($is_log=='t') 
      {
          $add_judul = "Logistik";
          $addJOIN   = " AND gol.is_log='t'";
          //B : cv 180215
          if($kate_log!=''){
            $add_judul .= " (".$kate_log.")";
            $addKate = " AND e.kel_brg='".$kate_log."' ";
          }
          //E : cv 180215
      }
      else if($is_log=='f')
      {
          $add_judul = "Obat/Alkes";
          $addJOIN   = " AND (gol.is_log='f' OR gol.is_log IS NULL)";

          if($kate_brg!='')
          {
            $addKate = " AND e.kel_brg='".$kate_brg."' ";
          }
      }
      else
      {
          $add_judul = "";
          $addJOIN   ="";
      }

           //B : cv 180215
          if($gizi=='t'){
      		$addKate = " AND e.kel_brg IN ('PERSEDIAAN BMHP DAPUR','PERSEDIAAN BMK','PERSEDIAAN BMS')";
      		if($kate_log!='')
                  $addKate = " AND e.kel_brg='".$kate_log."' ";
                }
          //E : cv 180215
      

      if($type_report=='2')
      {
          $addSQL = " AND a.coid=$coid";
          $tpl->assign('NONBARANG',"");
          $tpl->assign('BARANG',"style='display:none;'");
      }
      else if($type_report=='3')
      {
          $addSQL = " AND pp.kode_pabrik='{$kode_principal}'";
          $tpl->assign('NONBARANG',"");
          $tpl->assign('BARANG',"style='display:none;'");
      }
      else if($type_report=='4')
      {
          $addSQL = " AND a.kode_brg='{$kode_brg}'";
          $tpl->assign('BARANG',"");
          $tpl->assign('NONBARANG',"style='display:none;'");
      }
      else
      {
          $addSQL ="";
          $tpl->assign('NONBARANG',"");
          $tpl->assign('BARANG',"style='display:none;'");
      }
      
      if($is_bonus=='1')
      {
          $addSQL .= " AND a.gttid_sub_type ilike lower('%bonus%') ";
          $add_judul .= " Bonus";
      }
      
		if($narkotika=='t'){
			$addKate = " AND b.kode_benbrg = 'M001'"; // kode dari mst_bentuk
		}

      $tpl->assign(array(
            'JUDUL'           => $base->getLang("Laporan Penerimaan Barang ".$add_judul),
            'Tanggal Laporan' => $base->getLang("Tanggal Laporan"),
            'VTGL'            => $tgl1." - ".$tgl2,
            'NAMA ITEM'       => $base->getLang("NAMA ITEM"),
            'HARGA'           => $base->getLang("HARGA"),
            'SATUAN'          => $base->getLang("SATUAN"),
            'DISKON'          => $base->getLang("DISKON"),
            'SUBTOTAL'        => $base->getLang("SUBTOTAL"),
            'Tanggal Terima'  => $base->getLang('Tanggal Terima'),
            'GRAND TOTAL'     => $base->getLang('GRAND TOTAL'),
            'TANGGAL TERIMA'  => $base->getLang('TANGGAL TERIMA'),
            'SUPPLIER'        => $base->getLang('SUPPLIER'),
            'VSUPP'           => "",
            'VGRN'            => "",
            'VTGL_TERIMA'     => "",
            'VSATUAN'         => "",  
            'VNAMA_ITEM'      => "",
            'VNO_BATCH'       => "",
            'VEXP_DATE'       => "",
            'VJML'            => "",
            'VJML_PO'         => "",
            'VHARGA'          => "",
            'VAFTER_DISC'     => "",
            'VSUBTOTAL'       => "",
            'VSUB_TOTAL'      => "",
            'VPPN'            => "",
            'VTOTAL'          => "",
            'VFAKTUR'         => "",
            'VGUDANG'         => "",
            'VKET'            => "",
           
      ));


      
      $sql = "SELECT b.nama_brg, a.vol AS terima, a.kode_satuan ,a.debet, a.debet_curr, ((a.debet+(a.other_value*a.vol))/a.vol) AS harga,
                   a.other_code AS no_faktur, a.reff_code AS kode_terima, a.gcid, a.other_reff_code AS no_po, spb.tgl_spbgb,
                   a.other_id AS asal_bayar, (a.other_value*a.vol) AS disc_rp, a.trans_date AS tgl_terima, a.other_date AS tgl_faktur,
                   glt.reff_date AS tgl_jatuh_tempo, glt.other_data AS materai, glt.other_value AS ppn_rp, c.nama_supp, d.name_real,
                   a.other_text AS no_batch, glt.description, a.gcid, a.curr_rate, a.gttid_sub_type, e.is_consignee, pp.nama_pabrik,
                   mod.otoritas_d, a.reff_date AS exp_date, SUM(spbd.banyak) AS jml_po
             FROM gl_transdetail a
                   LEFT JOIN mst_supplier c ON (a.coid = c.coid)
                   INNER JOIN spb_gudang_besar spb ON (spb.kode_spbgb = a.other_reff_code)
                   LEFT JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id AND spbd.kode_brg=a.kode_brg)
                   LEFT JOIN gl_trans glt ON (a.gltid = glt.gltid)
                   INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                   INNER JOIN mst_golongan gol ON (gol.kode_golongan=b.kode_golbrg {$addJOIN})
                   INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg {$addKate})
                   INNER JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
                   LEFT JOIN mst_pabrik pp ON(pp.kode_pabrik=b.kode_pabrik)
                   INNER JOIN mst_otoritas_d mod ON mod.kode_otoritas_d = a.kode_gk
             WHERE a.gttid = 5 AND a.kode_brg NOTNULL AND a.kode_gk NOTNULL AND 
                   a.vol NOTNULL AND a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol>0 AND 
                   DATE(a.trans_date) BETWEEN DATE('".$tgl_sql1."') AND DATE('".$tgl_sql2."') {$addSQL}
             GROUP BY b.nama_brg, a.vol, a.kode_satuan, a.debet, a.debet_curr, ((a.debet + a.other_value) / a.vol), a.other_code,
              a.reff_code, a.gcid, a.other_reff_code, spb.tgl_spbgb, a.other_id, a.other_value, a.trans_date, a.other_date, glt.reff_date,
              glt.other_data, glt.other_value, c.nama_supp, d.name_real, a.other_text, glt.description, a.gcid, a.curr_rate, a.gttid_sub_type,
              e.is_consignee, pp.nama_pabrik, mod.otoritas_d, a.reff_date
             ORDER BY a.trans_date, b.nama_brg";
	//if($_SESSION['userdata']->pid==1) echo "<pre>$sql</pre>";
      //$rs = $base->dbQuery($sql);
      //B : cv 180215
      if($itemprice=="t"){
          $rs = $base->dbQuery("SELECT x.nama_brg, x.kode_satuan, SUM(x.terima) as terima
                                    , SUM(x.harga) as harga, SUM(x.disc_rp) as disc_rp, SUM(x.debet) as debet, SUM(x.ppn_rp) as ppn_rp, x.nama_supp
                                FROM (".$sql.") x 
                                GROUP BY x.nama_brg, x.kode_satuan, x.nama_supp
                                ORDER BY x.nama_brg");
	  if($gizi=='t')
            $rs = $base->dbQuery("SELECT x.*
                                FROM (".$sql.") x                                 
                                ORDER BY x.nama_brg, x.nama_supp");
      }else{
        $rs = $base->dbQuery($sql);
      }
      //E : cv 180215
      
      if($type_report=='3')
          $tpl->assign('VPRINCIPAL',"<br /> Principal : ".$rs->fields['nama_pabrik']);
      else
          $tpl->assign('VPRINCIPAL','');
      //print report berdasarkan supplier & mix
      $kode        = "";
      $first       = true;
      $grand_total = 0;
    
      while((!$rs->EOF) AND (($type_report=='1')OR($type_report=='2')OR($type_report=='3')) AND ($itemprice!='t'))
      {
    
        if($kode!=$rs->fields['kode_terima'])
        {
            if(!$first)
            {
                $total       = $subtotal + $ppn;
                $grand_total = $grand_total + $total;
                
                $tpl->assignDynamic('group',array('VTOTAL'=> ($excel=='t')? $total : number_format($total,2,',','.')));
                $tpl->parseConcatDynamic('group');
                $tpl2->emptyParsedPage();
            }
            $tpl->assignDynamic('group', array(
                  'VSUPP'       => $rs->fields['nama_supp'], 
                  'VGRN'        => $rs->fields['kode_terima'],
                  'VTGL_TERIMA' => date('d M Y',strtotime($rs->fields['tgl_terima'])),
                  'VGUDANG'     => ', GUDANG PENERIMA : '.$rs->fields['otoritas_d'],
                  'VKET'        => '<br />KETERANGAN : '.$rs->fields['description'],
                  'VFAKTUR'     => 'No. Faktur : '.$rs->fields['no_faktur'],
            ));
            
            $total    = 0;
            $subtotal = 0;
        }
        
        $tpl1->assignDynamic('list', array(
               'VNAMA_ITEM'  => $rs->fields['nama_brg'],
               'VJML'        => $rs->fields['terima'],
               'VJML_PO'     => $rs->fields['jml_po'],
               'VSATUAN'     => $rs->fields['kode_satuan'],
               'VNO_BATCH'   => $rs->fields['no_batch'],
               'VEXP_DATE'   => $rs->fields['exp_date'],
               'VHARGA'      => ($excel=='t')? number_format($rs->fields['harga'],2,',','') : number_format($rs->fields['harga'],2,',','.'),
               'VAFTER_DISC' => ($excel=='t')? number_format($rs->fields['disc_rp'],2,',','') : number_format($rs->fields['disc_rp'],2,',','.'),
               'VSUB_TOTAL'  => ($excel=='t')? number_format($rs->fields['debet'],2,',','') : number_format($rs->fields['debet'],2,',','.')    
        ));
        
        $ppn      = $rs->fields['ppn_rp'];
        $subtotal = $subtotal + $rs->fields['debet'];
        
        $tpl->assignDynamic('group',array(
              'VSUBTOTAL'  => ($excel=='t')? number_format($subtotal,2,',','') : number_format($subtotal,2,',','.'),  
              'VPPN'       => ($excel=='t')? number_format($ppn,2,',','') : number_format($ppn,2,',','.')
        ));
        
        $kode  = $rs->fields['kode_terima'];
        $first = false;  
        $tpl1->parseConcatDynamic('list');
        
        $rs->movenext();  
        
        if($rs->EOF)
        {            
            $total       = $subtotal + $ppn;
            $grand_total = $grand_total + $total;
            $tpl->assignDynamic('group',array('VTOTAL' => ($excel=='t')? number_format($total,2,',','') : number_format($total,2,',','.')));
            $tpl->parseConcatDynamic('group');
            $tpl2->emptyParsedPage();
        }
      }
      
      //B : cv 180215
      if(($rs->EOF) AND ($itemprice=='t') AND ($gizi=='f'))$tpl->assign('row','');
      $totalprice = 0;
      $no = 1;  
      while((!$rs->EOF) AND ($itemprice=='t') AND ($gizi=='f'))
      {
        $tpl->assignDynamic('row',array(
            'VNO'         => $no++,
            'VNAMA_ITEM'  => $rs->fields['nama_brg'],
            'VJML'        => $rs->fields['terima'],
            'VJML_PO'     => $rs->fields['jml_po'],
            'VPBF'        => $rs->fields['nama_supp'],
            'VSATUAN'     => $rs->fields['kode_satuan'],
            'VNO_BATCH'   => $rs->fields['no_batch'],
            'VEXP_DATE'   => $rs->fields['exp_date'],
            'VHARGA'      => ($excel=='t')? number_format($rs->fields['harga'],2,',','') : number_format($rs->fields['harga'],2,',','.'),
            'VAFTER_DISC' => ($excel=='t')? number_format($rs->fields['disc_rp'],2,',','') : number_format($rs->fields['disc_rp'],2,',','.'),
            'VSUB_TOTAL'  => ($excel=='t')? number_format($rs->fields['debet'],2,',','')   : number_format($rs->fields['debet'],2,',','.')   
        ));
        
	$totalprice = $totalprice + $rs->fields['debet'];
	$total_diskon = $total_diskon + $rs->fields['disc_rp'];
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
      }
      $tpl->assign('VTOTALPRICE',($excel=='t')? number_format($totalprice,2,',','') : number_format($totalprice,2,',','.'));
	$tpl->assign('VTOTAL_DISKON',($excel=='t')? number_format($total_diskon,2,',','') : number_format($total_diskon,2,',','.'));
      $tpl->assign('XLSLINK', str_replace("index.php?","print_no_style.php?",$_SERVER['REQUEST_URI'].'&xls=t'));
      //E : cv 180215

      //B : cv 180215
      if(($rs->EOF) AND ($itemprice=='t') AND ($gizi=='t'))$tpl->assign('row','');
      $nm_brg=$rs->fields['nama_brg'];
      $totalprice = 0;
      $no = 1;
      while((!$rs->EOF) AND ($itemprice=='t') AND ($gizi=='t'))
      {

	if($nm_brg!=$rs->fields['nama_brg']) {
                $subtotal = '<tr><td colspan="5">&nbsp;</td><td align="right">'.(($excel=='t')? number_format($vsubqty,0,',','') : number_format($vsubqty,0,',','.')).'</td><td colspan="2">&nbsp;</td><td align="right">'.(($excel=='t')? number_format($vsubtotal,2,',','') : number_format($vsubtotal,2,',','.')).'</td><td>&nbsp;</td></tr>';
                $vsubtotal = 0; $vsubqty = 0;
                $nm_brg=$rs->fields['nama_brg'];
        } else {
                $subtotal = '';
        }

        $tpl->assignDynamic('row',array(
            'VNO'           => $no++,
	    'PO'	  => $rs->fields['no_po'],
	    'TGLPO'	  => date('d M Y',strtotime($rs->fields['tgl_spbgb'])),
            'VNAMA_ITEM'  => $rs->fields['nama_brg'],
            'VJML'        => $rs->fields['terima'],
            'VJML_PO'     => $rs->fields['jml_po'],
            'VPBF'        => $rs->fields['nama_supp'],
            'VSATUAN'     => $rs->fields['kode_satuan'],
            'VNO_BATCH'   => $rs->fields['no_batch'],
            'VEXP_DATE'   => $rs->fields['exp_date'],
            'VHARGA'      => ($excel=='t')? number_format($rs->fields['harga'],2,',','') : number_format($rs->fields['harga'],2,',','.'),
            'VAFTER_DISC' => ($excel=='t')? number_format($rs->fields['disc_rp'],2,',','') : number_format($rs->fields['disc_rp'],2,',','.'),
            'VSUB_TOTAL'  => ($excel=='t')? number_format($rs->fields['debet'],2,',','') : number_format($rs->fields['debet'],2,',','.'),
	    'TGLTERIMA'	  => date('d M Y',strtotime($rs->fields['tgl_terima'])),
	    'TSUB_TOTAL'  => ($excel=='t')? number_format($subtotal,2,',','') : number_format($subtotal,2,',','.')
        ));

	$arr_qty[$rs->fields['nama_brg']] += $rs->fields['terima'];
	$arr_subtotal[$rs->fields['nama_brg']] += $rs->fields['debet'];

	$vsubtotal += $rs->fields['debet'];
        $vsubqty += $rs->fields['terima'];

	$totalprice = $totalprice + $rs->fields['debet'];
	$total_diskon = $total_diskon + $rs->fields['disc_rp'];

        $tpl->parseConcatDynamic('row');
        $rs->movenext();
      }

	$subtotal = '<tr><td colspan="5">&nbsp;</td><td align="right">'.(($excel=='t')? number_format($arr_qty[$nm_brg],0,',','') : number_format($arr_qty[$nm_brg],0,',','.')).'</td><td colspan="2">&nbsp;</td><td align="right">'.(($excel=='t')? number_format($arr_subtotal[$nm_brg],2,',','') : number_format($arr_subtotal[$nm_brg],2,',','.')).'</td><td>&nbsp;</td></tr>';

	if(($itemprice=='t') AND ($gizi=='t'))
	{
		$tpl->assign('VTOTALPRICE',($excel=='t')? number_format($totalprice,2,',','') : number_format($totalprice,2,',','.'));
		$tpl->assign('VTOTAL_DISKON',($excel=='t')? number_format($total_diskon,2,',','') : number_format($total_diskon,2,',','.'));
      		$tpl->assign('XLSLINK', str_replace("index.php?","print_no_style.php?",$_SERVER['REQUEST_URI'].'&xls=t'));
	}
      //E : cv 180215
      
      $tpl->assign('VGRAND_TOT1',($excel=='t')? number_format($grand_total,2,',','') : number_format($grand_total,2,',','.'));
      
      
      //print report berdasarkan barang
      $tpl->defineDynamicBlock('listBarang');
      if(($rs->EOF) AND ($type_report=='3'))
        $tpl->assign('listBarang','');
      
      $total = 0;
      while((!$rs->EOF) AND ($type_report=='4') AND ($itemprice!='t'))
      {        
        $tpl->assignDynamic('listBarang', array(
               'VGRN'        => $rs->fields['kode_terima'],
               'VTGL_TERIMA' => date('d M Y',strtotime($rs->fields['tgl_terima'])),
               'VSUPP'       => $rs->fields['nama_supp'],
               'VJML'        => $rs->fields['terima'],
               'VSATUAN'     => $rs->fields['kode_satuan'],
               'VHARGA'      => ($excel=='t')? number_format($rs->fields['harga'],2,',','') : number_format($rs->fields['harga'],2,',','.'),
               'VAFTER_DISC' => ($excel=='t')? number_format($rs->fields['disc_rp'],2,',','') : number_format($rs->fields['disc_rp'],2,',','.'),
               'VSUB_TOTAL'  => ($excel=='t')? number_format($rs->fields['debet'],2,',','') : number_format($rs->fields['debet'],2,',','.')    
        ));
        
        $total = $total + $rs->fields['debet'];
          
        $tpl->parseConcatDynamic('listBarang');
        $rs->movenext();  
        
      }
      
      $tpl->assign(array(
						'LSUB_TOTAL'  => ($excel=='t')? number_format(intval($subtotal),2,',','') : number_format(intval($subtotal),2,',','.'),
            'VKODE_BRG'   => $kode_brg,
            'VNAMA_BRG'   => $nama_brg,
            'VGRAND_TOT2' => ($excel=='t')? number_format($total,2,',','') : number_format($total,2,',','.')
      ));

      if($this->use_db_mirror == 't') {
	      $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
	      $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
	      $base->db = $db; // kembalikan variabel $base->db ke state awal
      }
      
      
      $this->tpl = $tpl;  
  }/*}}}*/
  
  function sub_print_report_penerimaan___16042015($base)/*{{{*/
  {
      //$tpl  = $base->_get_tpl('print_report_penerimaan.html');
      //$tpl1 =& $tpl->defineDynamicBlock('group');
      //$tpl2 =& $tpl1->defineDynamicBlock('list');
      //B : cv 180215
      $itemprice   = $this->get_var('itemprice','f');
      $excel = $this->get_var('xls');
      if($itemprice=="t"){
        $tpl  = $base->_get_tpl('print_report_penerimaan_itemprice.html');
        $tpl->defineDynamicBlock('row');
      }else{
        $tpl  = $base->_get_tpl('print_report_penerimaan.html');
        $tpl1 =& $tpl->defineDynamicBlock('group');
        $tpl2 =& $tpl1->defineDynamicBlock('list');
      }
      if ($this->get_var('xls')=='t')
      {
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; '.'filename=report_penerimaan.xls');
        
        $filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
        $this->no_format_money = true;
      }
      $kate_brg = $this->get_var('kate_brg');
      $kate_log = $this->get_var('kate_log');
      //E : cv 180215
      
      $is_log      = $this->get_var('is_log');
      $type_report = $this->get_var('type_report');
      $coid        = $this->get_var('coid');
      $kode_brg    = $this->get_var('kode_brg');
      $nama_brg    = $this->get_var('nama_brg');
      $kode_supp   = $this->get_var('kode_supp');
      $kode_principal = $this->get_var('kode_principal');
      $tgl1        = date('d F Y',strtotime($this->get_var('tgl1')));
      $tgl2        = date('d F Y',strtotime($this->get_var('tgl2')));
      $tgl_sql1    = date('d-m-Y',strtotime($this->get_var('tgl1')));
      $tgl_sql2    = date('d-m-Y',strtotime($this->get_var('tgl2')));
      //$base->db->debug = true;
      if($is_log=='t') 
      {
          $add_judul = "Logistik";
          $addJOIN   = " AND gol.is_log='t'";
	  //B : cv 180215
          if($kate_log!=''){
            $add_judul .= " (".$kate_log.")";
            $addKate = " AND e.kel_brg='".$kate_log."' ";
          }
          //E : cv 180215
      }
      else if($is_log=='f')
      {
          $add_judul = "Obat/Alkes";
          $addJOIN   = " AND (gol.is_log='f' OR gol.is_log IS NULL)";
	  //B : cv 180215
          if($kate_brg!=''){
            $add_judul .= " (".$kate_brg.")";
            $addKate = " AND e.kel_brg='".$kate_brg."' ";
          }
          //E : cv 180215
      }
      else
      {
          $add_judul = "";
          $addJOIN   ="";
      }
      
      if($type_report=='2')
      {
          $addSQL = " AND a.coid=$coid";
          $tpl->assign('NONBARANG',"");
          $tpl->assign('BARANG',"style='display:none;'");
      }
      else if($type_report=='3')
      {
          $addSQL = " AND pp.kode_pabrik='{$kode_principal}'";
          $tpl->assign('NONBARANG',"");
          $tpl->assign('BARANG',"style='display:none;'");
      }
      else if($type_report=='4')
      {
          $addSQL = " AND a.kode_brg='{$kode_brg}'";
          $tpl->assign('BARANG',"");
          $tpl->assign('NONBARANG',"style='display:none;'");
      }
      else
      {
          $addSQL ="";
          $tpl->assign('NONBARANG',"");
          $tpl->assign('BARANG',"style='display:none;'");
      }

      $tpl->assign(array(
            'JUDUL'           => $base->getLang("Laporan Penerimaan Barang ".$add_judul),
            'Tanggal Laporan' => $base->getLang("Tanggal Laporan"),
            'VTGL'            => $tgl1." - ".$tgl2,
            'NAMA ITEM'       => $base->getLang("NAMA ITEM"),
            'HARGA'           => $base->getLang("HARGA"),
            'SATUAN'          => $base->getLang("SATUAN"),
            'DISKON'          => $base->getLang("DISKON"),
            'SUBTOTAL'        => $base->getLang("SUBTOTAL"),
            'Tanggal Terima'  => $base->getLang('Tanggal Terima'),
            'GRAND TOTAL'     => $base->getLang('GRAND TOTAL'),
            'TANGGAL TERIMA'  => $base->getLang('TANGGAL TERIMA'),
            'SUPPLIER'        => $base->getLang('SUPPLIER'),
            'VSUPP'           => "",
            'VGRN'            => "",
            'VTGL_TERIMA'     => "",
            'VSATUAN'         => "",  
            'VNAMA_ITEM'      => "",
            'VJML'            => "",
            'VHARGA'          => "",
            'VAFTER_DISC'     => "",
            'VSUBTOTAL'       => "",
            'VSUB_TOTAL'      => "",
            'VPPN'            => "",
            'VTOTAL'          => "",
      ));
      
      $sql = "SELECT b.nama_brg, a.vol AS terima, a.kode_satuan ,a.debet, a.debet_curr, ((a.debet+a.other_value)/a.vol) AS harga,
                   a.other_code AS no_faktur, a.reff_code AS kode_terima, a.gcid,
                   a.other_reff_code AS no_po, a.other_id AS asal_bayar, a.other_value AS disc_rp,
                   a.trans_date AS tgl_terima, a.other_date AS tgl_faktur, glt.reff_date AS tgl_jatuh_tempo,
                   glt.other_data AS materai, glt.other_value AS ppn_rp, c.nama_supp, d.name_real, 
                   glt.description, a.gcid, a.curr_rate, a.gttid_sub_type, e.is_consignee, pp.nama_pabrik
             FROM gl_transdetail a
                   LEFT JOIN mst_supplier c ON (a.coid = c.coid)
                   INNER JOIN spb_gudang_besar spb ON (spb.kode_spbgb = a.other_reff_code)
                   INNER JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id AND spbd.kode_brg=a.kode_brg)
                   LEFT JOIN gl_trans glt ON (a.gltid = glt.gltid)
                   INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                   INNER JOIN mst_golongan gol ON (gol.kode_golongan=b.kode_golbrg {$addJOIN})
                   INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg {$addKate})
                   INNER JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
                   LEFT JOIN mst_pabrik pp ON(pp.kode_pabrik=b.kode_pabrik)
             WHERE a.gttid = 5 AND a.kode_brg NOTNULL AND a.kode_gk NOTNULL AND 
                   a.vol NOTNULL AND a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol>0 AND 
                   DATE(a.trans_date) BETWEEN DATE('".$tgl_sql1."') AND DATE('".$tgl_sql2."') {$addSQL}
             ORDER BY a.trans_date, b.nama_brg";
      //$rs = $base->dbQuery($sql);
	//B : cv 180215
      if($itemprice=="t"){
          $rs = $base->dbQuery("SELECT x.nama_brg, x.kode_satuan, SUM(x.terima) as terima
                                    , SUM(x.harga) as harga, SUM(x.disc_rp) as disc_rp, SUM(x.debet) as debet, SUM(x.ppn_rp) as ppn_rp, x.nama_supp
                                FROM (".$sql.") x 
                                GROUP BY x.nama_brg, x.kode_satuan, x.nama_supp
                                ORDER BY x.nama_brg");
      }else{
        $rs = $base->dbQuery($sql);
      }
      //E : cv 180215
      
      if($type_report=='3')
          $tpl->assign('VPRINCIPAL',"<br /> Principal : ".$rs->fields['nama_pabrik']);
      else
          $tpl->assign('VPRINCIPAL','');
      //print report berdasarkan supplier & mix
      $kode        = "";
      $first       = true;
      $grand_total = 0;
    
      while((!$rs->EOF) AND (($type_report=='1')OR($type_report=='2')OR($type_report=='3')) AND ($itemprice!='t'))
      {
    
        if($kode!=$rs->fields['kode_terima'])
        {
            if(!$first)
            {
                $total       = $subtotal + $ppn;
                $grand_total = $grand_total + $total;
                
                $tpl->assignDynamic('group',array('VTOTAL'=> ($excel=='t')? $total : number_format($total,2,',','.')));
                $tpl->parseConcatDynamic('group');
                $tpl2->emptyParsedPage();
            }
            $tpl->assignDynamic('group', array(
                  'VSUPP'       => $rs->fields['nama_supp'], 
                  'VGRN'        => $rs->fields['kode_terima'],
                  'VTGL_TERIMA' => date('d M Y',strtotime($rs->fields['tgl_terima'])),
            ));
            
            $total    = 0;
            $subtotal = 0;
        }
        
        $tpl1->assignDynamic('list', array(
               'VNAMA_ITEM'  => $rs->fields['nama_brg'],
               'VJML'        => $rs->fields['terima'],
               'VSATUAN'     => $rs->fields['kode_satuan'],
               'VHARGA'      => ($excel=='t')? $rs->fields['harga'] : number_format($rs->fields['harga'],2,',','.'),
               'VAFTER_DISC' => ($excel=='t')? $rs->fields['disc_rp'] : number_format($rs->fields['disc_rp'],2,',','.'),
               'VSUB_TOTAL'  => ($excel=='t')? $rs->fields['debet'] : number_format($rs->fields['debet'],2,',','.')    
        ));
        
        $ppn      = $rs->fields['ppn_rp'];
        $subtotal = $subtotal + $rs->fields['debet'];
        
        $tpl->assignDynamic('group',array(
              'VSUBTOTAL'  => ($excel=='t')? $subtotal : number_format($subtotal,2,',','.'),  
              'VPPN'       => ($excel=='t')? $ppn : number_format($ppn,2,',','.')
        ));
        
        $kode  = $rs->fields['kode_terima'];
        $first = false;  
        $tpl1->parseConcatDynamic('list');
        
        $rs->movenext();  
        
        if($rs->EOF)
        {            
            $total       = $subtotal + $ppn;
            $grand_total = $grand_total + $total;
            $tpl->assignDynamic('group',array('VTOTAL'=> ($excel=='t')? $total : number_format($total,2,',','.')));
            $tpl->parseConcatDynamic('group');
            $tpl2->emptyParsedPage();
        }
      }
      
      //B : cv 180215
      if(($rs->EOF) AND ($itemprice=='t'))$tpl->assign('row','');
      $totalprice = 0;
      $no = 1;
      while((!$rs->EOF) AND ($itemprice=='t'))
      {
        $tpl->assignDynamic('row',array(
            'VNO'           => $no++,
            'VNAMA_ITEM'  => $rs->fields['nama_brg'],
            'VJML'        => $rs->fields['terima'],
            'VSATUAN'     => $rs->fields['kode_satuan'],
            'VHARGA'      => ($excel=='t')? $rs->fields['harga'] : number_format($rs->fields['harga'],2,',','.'),
            'VAFTER_DISC' => ($excel=='t')? $rs->fields['disc_rp'] : number_format($rs->fields['disc_rp'],2,',','.'),
            'VSUB_TOTAL'  => ($excel=='t')? $rs->fields['debet'] : number_format($rs->fields['debet'],2,',','.'),
	    'VPBF'        => $rs->fields['nama_supp'],   
        ));
        
	$totalprice = $totalprice + $rs->fields['debet'];
	$total_diskon = $total_diskon + $rs->fields['disc_rp'];
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
      }
      $tpl->assign('VTOTALPRICE',($excel=='t')? $totalprice : number_format($totalprice,2,',','.'));
      $tpl->assign('VTOTAL_DISKON',($excel=='t')? $total_diskon : number_format($total_diskon,2,',','.'));
      $tpl->assign('XLSLINK', str_replace("index.php?","print_no_style.php?",$_SERVER['REQUEST_URI'].'&xls=t'));
      //E : cv 180215
	

      $tpl->assign('VGRAND_TOT1',($excel=='t')? $grand_total : number_format($grand_total,2,',','.'));
      
      
      //print report berdasarkan barang
      $tpl->defineDynamicBlock('listBarang');
      if(($rs->EOF) AND ($type_report=='3') AND ($itemprice!='t'))
        $tpl->assign('listBarang','');
      
      $total = 0;
      while((!$rs->EOF) AND ($type_report=='4'))
      {        
        $tpl->assignDynamic('listBarang', array(
               'VGRN'        => $rs->fields['kode_terima'],
               'VTGL_TERIMA' => date('d M Y',strtotime($rs->fields['tgl_terima'])),
               'VSUPP'       => $rs->fields['nama_supp'],
               'VJML'        => $rs->fields['terima'],
               'VSATUAN'     => $rs->fields['kode_satuan'],
               'VHARGA'      => ($excel=='t')? $rs->fields['harga'] : number_format($rs->fields['harga'],2,',','.'),
               'VAFTER_DISC' => ($excel=='t')? $rs->fields['disc_rp'] : number_format($rs->fields['disc_rp'],2,',','.'),
               'VSUB_TOTAL'  => ($excel=='t')? $rs->fields['debet'] : number_format($rs->fields['debet'],2,',','.')    
        ));
        
        $total = $total + $rs->fields['debet'];
          
        $tpl->parseConcatDynamic('listBarang');
        $rs->movenext();  
        
      }
      
      $tpl->assign(array(
            'VKODE_BRG'   => $kode_brg,
            'VNAMA_BRG'   => $nama_brg,
            'VGRAND_TOT2' => ($excel=='t')? $total : number_format($total,2,',','.')
      ));
      
      
      $this->tpl = $tpl;  
  }/*}}}*/
  
  function sub_print_report_penerimaan_rekap ($base) /*{{{*/
  {
//    if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
	  //


	  set_time_limit(0);
	  $sql = "set statement_timeout=0";
	  $base->dbquery($sql);

	  //B: use_db_mirror
	  $this->_check_use_db_mirror($base);
	  if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
	  $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

	  $base->dbQuery("set statement_timeout=0"); // no timeout
	  $base->dbQuery("set work_mem to '1GB'"); // set work memory
	  }
	  //E: use_db_mirror


    $tpl  = $base->_get_tpl('print_report_penerimaan_rekap.html');

      if ($this->get_var('xls')=='t')
        {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; '.'filename=report_penerimaan'.date('d F Y').'.xls');
                $tpl->defineDynamicBlock('row');
                $tpl->assign('XLSHIDE','');
                $this->no_format_money= true;
        }

    $tpl->defineDynamicBlock('row');
    $is_log      = $this->get_var('is_log');
    $kate_brg      = $this->get_var('kate_brg');
    $kate_log      = $this->get_var('kate_log');
    $type_report = $this->get_var('type_report');
    $coid        = $this->get_var('coid');
    $kode_brg    = $this->get_var('kode_brg');
    $nama_brg    = $this->get_var('nama_brg');
    $kode_supp   = $this->get_var('kode_supp');
    $kode_principal = $this->get_var('kode_principal');
    $is_bonus    = $this->get_var('is_bonus');
    $tgl1        = date('d F Y', strtotime($this->get_var('tgl1')));
    $tgl2        = date('d F Y', strtotime($this->get_var('tgl2')));
    $tgl_sql1    = date('d-m-Y', strtotime($this->get_var('tgl1')));
    $tgl_sql2    = date('d-m-Y', strtotime($this->get_var('tgl2')));

    $tpl->assign('XLSLINK', $_SERVER['REQUEST_URI'].'&xls=t');


    if ($is_log == 't')
    {
      $add_judul = "Logistik";
      $addJOIN   = " AND gol.is_log='t'";
      $kel_brg 	 = $kate_log;
    }
    else if ($is_log == 'f')
    {
      $add_judul = "Obat/Alkes";
      $addJOIN   = " AND (gol.is_log='f' OR gol.is_log IS NULL)";
      $kel_brg 	 = $kate_brg;
    }
    else
    {
      $add_judul = "";
      $addJOIN   ="";
      $kel_brg 	 = "";
    }

    if ($type_report == '2')
    {
      $addSQL = " AND a.coid=$coid";
      $tpl->assign('NONBARANG',"");
      $tpl->assign('BARANG',"style='display:none;'");
    }
    else if ($type_report == '3')
    {
      $addSQL = " AND pp.kode_pabrik='{$kode_principal}'";
      $tpl->assign('NONBARANG',"");
      $tpl->assign('BARANG',"style='display:none;'");
    }
    else if ($type_report == '4')
    {
      $addSQL = " AND a.kode_brg='{$kode_brg}'";
      $tpl->assign('BARANG',"");
      $tpl->assign('NONBARANG',"style='display:none;'");
    }
    else
    {
      $addSQL = "";
      $tpl->assign('NONBARANG',"");
      $tpl->assign('BARANG',"style='display:none;'");
    }

    #erfin
    if ($is_bonus == '1')
    {
      $addSQL .= " AND a.gttid_sub_type ilike lower('%bonus%') ";
      $add_judul .= " Bonus";
    }
		
    if ($kel_brg != '')
    {
      $addSQL .= " AND b.kel_brg='$kel_brg' ";
    }

    $tpl->assign(array(
      'JUDUL'           => $base->getLang("Laporan Penerimaan Barang ".$add_judul),
      'Tanggal Laporan' => $base->getLang("Tanggal Laporan"),
      'VTGL'            => $tgl1." - ".$tgl2,
      'SUBTOTAL'        => $base->getLang("SUBTOTAL"),
      'Tanggal Terima'  => $base->getLang('Tanggal Terima'),
      'GRAND TOTAL'     => $base->getLang('GRAND TOTAL'),
      'TANGGAL TERIMA'  => $base->getLang('TANGGAL TERIMA'),
      'SUPPLIER'        => $base->getLang('SUPPLIER'),
      'VSUPP'           => "",
      'VGRN'            => "",
      'VTGL_TERIMA'     => "",
      'VSATUAN'         => "",  
      'VNAMA_ITEM'      => "",
      'VJML'            => "",
      'VHARGA'          => "",
      'VAFTER_DISC'     => "",
      'VSUBTOTAL'       => "",
      'VSUB_TOTAL'      => "",
      'VPPN'            => "",
      'VTOTAL'          => "",
      // 'VTSUBTOTAL'      => "",
      // 'VTPPN'           => "",
      // 'VTONGKIR'        => "",
      // 'VTDISKON'        => "",
    ));
      
    $sql = "SELECT a.debet, a.debet_curr,
                 a.other_code AS no_faktur, a.reff_code AS kode_terima, a.gcid,
                 a.trans_date AS tgl_terima, a.other_date AS tgl_faktur, glt.reff_date AS tgl_jatuh_tempo,
                 glt.other_data AS materai, glt.other_value AS ppn_rp, c.nama_supp, d.name_real, 
                 glt.description, a.gcid, a.curr_rate, a.gttid_sub_type, e.is_consignee, pp.nama_pabrik,
			   glt.other_data2 AS ongkir,a.other_value as disc_rp,spb.kode_spbgb as kode_po,a.vol as terima
           FROM gl_transdetail a
                 LEFT JOIN mst_supplier c ON (a.coid = c.coid)
                 INNER JOIN spb_gudang_besar spb ON (spb.kode_spbgb = a.other_reff_code)
                 INNER JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id AND spbd.kode_brg=a.kode_brg)
                 LEFT JOIN gl_trans glt ON (a.gltid = glt.gltid)
                 INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                 INNER JOIN mst_golongan gol ON (gol.kode_golongan=b.kode_golbrg {$addJOIN})
                 INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg)
                 INNER JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
                 LEFT JOIN mst_pabrik pp ON(pp.kode_pabrik=b.kode_pabrik)
           WHERE a.gttid = 5 AND a.kode_brg NOTNULL AND a.kode_gk NOTNULL AND 
                 a.vol NOTNULL AND a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol>0 AND 
                 DATE(a.trans_date) BETWEEN DATE('".$tgl_sql1."') AND DATE('".$tgl_sql2."') {$addSQL}
           GROUP BY a.debet, a.debet_curr, a.other_code, a.reff_code, a.gcid, a.trans_date, a.other_date,
                 glt.reff_date, glt.other_data, glt.other_value, c.nama_supp, d.name_real, glt.description,
                 a.gcid, a.curr_rate, a.gttid_sub_type, e.is_consignee, pp.nama_pabrik, glt.other_data2,
                 a.other_value, b.nama_brg,spb.kode_spbgb,a.vol
           ORDER BY a.trans_date, a.reff_code, b.nama_brg";     
    $rs = $base->dbQuery($sql);
    
    if ($type_report == '3')
      $tpl->assign('VPRINCIPAL',"<br /> Principal : ".$rs->fields['nama_pabrik']);
    else
      $tpl->assign('VPRINCIPAL','');

    //print report berdasarkan supplier & mix
    $kode        = "";
    $first       = true;
    $vtsubtotal = $vtppn = $vtongkir = $vtdiskon = $grand_total = 0;

	  if ($rs->EOF)
	  	$tpl->assign('row','<tr><td colspan="6">Data Tidak Ditemukan</td></tr>');

    while((!$rs->EOF) AND (($type_report=='1')OR($type_report=='2')OR($type_report=='3')))
    {
  
      if($kode!=$rs->fields['kode_terima'])
      {
          if(!$first)
          {
              $total       = $subtotal + $ppn + $ongkir;
              $grand_total = $grand_total + $total;
              $vtsubtotal = $vtsubtotal + $subtotal;
              $vtppn = $vtppn + $ppn;
              $vtongkir = $vtongkir + $ongkir;
              $vtdiskon = $vtdiskon + $discount;
              
              $tpl->assignDynamic('row',array('VTOTAL'=>number_format($total,2,',','.')));
              $tpl->parseConcatDynamic('row');
              
          }
          $tpl->assignDynamic('row', array(
          'VNAMA_SUPP'       => $rs->fields['nama_supp'], 
          'VNOINV'       => $rs->fields['no_faktur'], 
	  'VGRN'        => $rs->fields['kode_terima'],
	  'VPO'		=> $rs->fields['kode_po'],
          'VTGL_TERIMA' => date('d F Y',strtotime($rs->fields['tgl_terima'])),
          ));
          
          $total    = 0;
	  $subtotal = 0;
	  $discount = 0;
      }
      

      $ppn      = $rs->fields['ppn_rp'];
      $ongkir   = $rs->fields['ongkir'];
      $subtotal = $subtotal + $rs->fields['debet'];
      $discount = $discount + ($rs->fields['disc_rp']*$rs->fields['terima']);

//      echo $discount.'<br>';
      
      $tpl->assignDynamic('row',array(
            'VSUBTOT'  => number_format($subtotal,2,',','.'),  
            'VPPN'     => number_format($ppn,2,',','.'),
            'VONGKIR'     => number_format($ongkir,2,',','.'),
            'VDISKON'     => number_format($discount,2,',','.'),

      ));
      
      $kode  = $rs->fields['kode_terima'];
      $first = false; 
      
      $rs->movenext();  
      
      if($rs->EOF)
      {            
          $total        = $subtotal + $ppn + $ongkir;
          $grand_total  = $grand_total + $total;
          $vtppn        = $vtppn + $ppn;
          $vtsubtotal   = $vtsubtotal + $subtotal;
          $vtongkir     = $vtongkir + $ongkir;
          $vtdiskon     = $vtdiskon + $discount;
          $tpl->assignDynamic('row',array(
            'VTOTAL'    =>number_format($total,2,',','.'),
            'VSUBTOT'   => number_format($subtotal,2,',','.'),  
            'VPPN'      => number_format($ppn,2,',','.'),
            'VONGKIR'   => number_format($ongkir,2,',','.'),
            'VDISKON'   => number_format($discount,2,',','.'),

            ));
          $tpl->parseConcatDynamic('row');
      }
    }
      
    $tpl->assign(array(
      'VGRAND_TOT1' => number_format($grand_total,2,',','.'),
      'VTSUBTOTAL'  => number_format($vtsubtotal,2,',','.'),
      'VTPPN'       => number_format($vtppn,2,',','.'),
      'VTONGKIR'       => number_format($vtongkir,2,',','.'),
      'VTDISKON'       => number_format($vtdiskon,2,',','.'),
    ));

    if($this->use_db_mirror == 't') {
	    $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
	    $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
	    $base->db = $db; // kembalikan variabel $base->db ke state awal
    }

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_print_report_penerimaan_rekap___16042015($base)/*{{{*/
  {
      //if($_SESSION['userdata']->pid==1) $base->db->debug = true;
      $tpl  = $base->_get_tpl('print_report_penerimaan_rekap.html');
      $tpl->defineDynamicBlock('row');
      //$base->db->debug = true;    
      $is_log      = $this->get_var('is_log');
      $type_report = $this->get_var('type_report');
      $coid        = $this->get_var('coid');
      $kode_brg    = $this->get_var('kode_brg');
      $nama_brg    = $this->get_var('nama_brg');
      $kode_supp   = $this->get_var('kode_supp');
      $kode_principal = $this->get_var('kode_principal');
      $tgl1        = date('d F Y',strtotime($this->get_var('tgl1')));
      $tgl2        = date('d F Y',strtotime($this->get_var('tgl2')));
      $tgl_sql1    = date('d-m-Y',strtotime($this->get_var('tgl1')));
      $tgl_sql2    = date('d-m-Y',strtotime($this->get_var('tgl2')));
      //$base->db->debug = true;
      if($is_log=='t') 
      {
          $add_judul = "Logistik";
          $addJOIN   = " AND gol.is_log='t'";
      }
      else if($is_log=='f')
      {
          $add_judul = "Obat/Alkes";
          $addJOIN   = " AND (gol.is_log='f' OR gol.is_log IS NULL)";
      }
      else
      {
          $add_judul = "";
          $addJOIN   ="";
      }
      
      if($type_report=='2')
      {
          $addSQL = " AND a.coid=$coid";
          $tpl->assign('NONBARANG',"");
          $tpl->assign('BARANG',"style='display:none;'");
      }
      else if($type_report=='3')
      {
          $addSQL = " AND pp.kode_pabrik='{$kode_principal}'";
          $tpl->assign('NONBARANG',"");
          $tpl->assign('BARANG',"style='display:none;'");
      }
      else if($type_report=='4')
      {
          $addSQL = " AND a.kode_brg='{$kode_brg}'";
          $tpl->assign('BARANG',"");
          $tpl->assign('NONBARANG',"style='display:none;'");
      }
      else
      {
          $addSQL ="";
          $tpl->assign('NONBARANG',"");
          $tpl->assign('BARANG',"style='display:none;'");
      }

      $tpl->assign(array(
            'JUDUL'           => $base->getLang("Laporan Penerimaan Barang ".$add_judul),
            'Tanggal Laporan' => $base->getLang("Tanggal Laporan"),
            'VTGL'            => $tgl1." - ".$tgl2,
            'SUBTOTAL'        => $base->getLang("SUBTOTAL"),
            'Tanggal Terima'  => $base->getLang('Tanggal Terima'),
            'GRAND TOTAL'     => $base->getLang('GRAND TOTAL'),
            'TANGGAL TERIMA'  => $base->getLang('TANGGAL TERIMA'),
            'SUPPLIER'        => $base->getLang('SUPPLIER'),
            'VSUPP'           => "",
            'VGRN'            => "",
            'VTGL_TERIMA'     => "",
            'VSATUAN'         => "",  
            'VNAMA_ITEM'      => "",
            'VJML'            => "",
            'VHARGA'          => "",
            'VAFTER_DISC'     => "",
            'VSUBTOTAL'       => "",
            'VSUB_TOTAL'      => "",
            'VPPN'            => "",
            'VTOTAL'          => "",
      ));
      
      $sql = "SELECT a.debet, a.debet_curr,
                   a.other_code AS no_faktur, a.reff_code AS kode_terima, a.gcid,
                   a.trans_date AS tgl_terima, a.other_date AS tgl_faktur, glt.reff_date AS tgl_jatuh_tempo,
                   glt.other_data AS materai, glt.other_value AS ppn_rp, c.nama_supp, d.name_real, 
                   glt.description, a.gcid, a.curr_rate, a.gttid_sub_type, e.is_consignee, pp.nama_pabrik
             FROM gl_transdetail a
                   LEFT JOIN mst_supplier c ON (a.coid = c.coid)
                   INNER JOIN spb_gudang_besar spb ON (spb.kode_spbgb = a.other_reff_code)
                   INNER JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id AND spbd.kode_brg=a.kode_brg)
                   LEFT JOIN gl_trans glt ON (a.gltid = glt.gltid)
                   INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                   INNER JOIN mst_golongan gol ON (gol.kode_golongan=b.kode_golbrg {$addJOIN})
                   INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg)
                   INNER JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
                   LEFT JOIN mst_pabrik pp ON(pp.kode_pabrik=b.kode_pabrik)
             WHERE a.gttid = 5 AND a.kode_brg NOTNULL AND a.kode_gk NOTNULL AND 
                   a.vol NOTNULL AND a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol>0 AND 
                   DATE(a.trans_date) BETWEEN DATE('".$tgl_sql1."') AND DATE('".$tgl_sql2."') {$addSQL}
             ORDER BY a.trans_date, a.reff_code, b.nama_brg";
      $rs = $base->dbQuery($sql);
      
      if($type_report=='3')
          $tpl->assign('VPRINCIPAL',"<br /> Principal : ".$rs->fields['nama_pabrik']);
      else
          $tpl->assign('VPRINCIPAL','');
      //print report berdasarkan supplier & mix
      $kode        = "";
      $first       = true;
      $grand_total = 0;
    
	  if($rs->EOF)
	  {
	  		$tpl->assign('row','<tr><td colspan="6">Data Tidak Ditemukan</td></tr>');
	  }
	
      while((!$rs->EOF) AND (($type_report=='1')OR($type_report=='2')OR($type_report=='3')))
      {
    
        if($kode!=$rs->fields['kode_terima'])
        {
            if(!$first)
            {
                $total       = $subtotal + $ppn;
                $grand_total = $grand_total + $total;
                
                $tpl->assignDynamic('row',array('VTOTAL'=>number_format($total,2,',','.')));
                $tpl->parseConcatDynamic('row');
                
            }
            $tpl->assignDynamic('row', array(
            'VNAMA_SUPP'       => $rs->fields['nama_supp'], 
            'VNOINV'       => $rs->fields['no_faktur'], 
            'VGRN'        => $rs->fields['kode_terima'],
            'VTGL_TERIMA' => date('d F Y',strtotime($rs->fields['tgl_terima'])),
            ));
            
            $total    = 0;
            $subtotal = 0;
        }
        

        $ppn      = $rs->fields['ppn_rp'];
        $subtotal = $subtotal + $rs->fields['debet'];
        
        $tpl->assignDynamic('row',array(
              'VSUBTOT'  => number_format($subtotal,2,',','.'),  
              'VPPN'       => number_format($ppn,2,',','.')
        ));
        
        $kode  = $rs->fields['kode_terima'];
        $first = false; 
        
        $rs->movenext();  
        
        if($rs->EOF)
        {            
            $total       = $subtotal + $ppn;
            $grand_total = $grand_total + $total;
            $tpl->assignDynamic('row',array('VTOTAL'=>number_format($total,2,',','.')));
            $tpl->parseConcatDynamic('row');
        }
      }
      
      $tpl->assign('VGRAND_TOT1',number_format($grand_total,2,',','.'));
      
      $this->tpl = $tpl;  
  }/*}}}*/
  
  function sub_penerimaan_barang($base)/*{{{*/
  {
      $tpl = $base->_get_tpl('farmasi_report_penerimaan_barang.html');

      //B : cv 180215
      $rs_kate_brg  = $base->dbQuery("select kel_brg,kel_brg from mst_kel_brg where is_log is not true ORDER BY kel_brg");
      $comb_kate_brg= $rs_kate_brg->getMenu2('kate_brg',$kate_brg,true,0,true,'class="textbox" id="kate_brg" ');
      $rs_kate_log  = $base->dbQuery("select kel_brg,kel_brg from mst_kel_brg where is_log='t' ORDER BY kel_brg");
      $comb_kate_log= $rs_kate_log->getMenu2('kate_log',$kate_log,true,0,true,'class="textbox" id="kate_log" ');
      //E : cv 180215
      $is_use_ptkp = $base->dbGetone("SELECT data FROM configs_rs WHERE confname='is_use_ptkp'");
      
      $tpl->assign(array(
            'Judul'         => $base->getLang('Report Penerimaan Barang'),    
            'Tampil'        => $base->getLang('Tampil Berdasarkan'),
            'Jenis Barang'  => $base->getLang('Jenis Barang'),
            'Nama Supplier' => $base->getLang('Nama Supplier'),
            'Principal Name'=> $base->getLang('Principal Name'),
            'Nama Barang'   => $base->getLang('Nama Barang'),
            'Obat/Alkes'    => $base->getLang('Obat/Alkes'),
            'Logistik'      => $base->getLang('Logistik'),
            'TGL1'          => $base->getLang('Tanggal Awal'),
            'TGL2'          => $base->getLang('Tanggal Akhir'),
            'View'          => $base->getLang('View'),
            'VTGL1'         => date('01-m-Y'),
            'VTGL2'         => date('d-m-Y'),
	    'CB_KATE_BRG'   => $comb_kate_brg,
	    'CB_KATE_LOG'   => $comb_kate_log,
	    'DISP_PKP1'      => $is_use_ptkp=='t' ? '' : 'none',
            'DISP_PKP2'      => $is_use_ptkp=='t' ? 'none' : '',
      ));
      
      $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_popup_principal($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('select_principal_report_penerimaan.html');
    $tpl->defineDynamicBlock('row');
    
    $nama_principal = $this->get_var('nama_principal');
    
    $tpl->assign(array(
          'TITLE'           => $base->getLang('Principal List'),
          'Principal Name'  => $base->getLang('Principal name'),
          'Principal ID'    => $base->getLang('Principal ID'),
          'Cari'            => $base->getLang('Cari'),
          'Principal'       => $base->getLang('Principal'),
          'Alamat'          => $base->getLang('Alamat'),
          'Kota'            => $base->getLang('Kota'),
          'Action'          => $base->getLAng('Action'),
          'VNAMA_PRINCIPAL' => $nama_principal,
    ));
    
    $addSQL ="";
    if($nama_principal!='') 
        $addSQL = " AND LOWER(nama_pabrik) LIKE LOWER('%".$nama_principal."%')";
     
    $sql ="SELECT * FROM mst_pabrik WHERE 1=1 {$addSQL} ORDER BY nama_pabrik";
    
    if(!empty($this->P))	$arr=$this->P;
	else if(!empty($this->Q))	$arr=$this->Q;
	
    foreach($arr as $k => $v){
	   if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	}
    
	$link .= $add_link;
	global $QUERY_STRING;
	$QUERY_STRING = $link; 
	
	$p = new TeraNavbar($base,'row');
	$p->show_page_num=false;
  	$maxnum = 30;
	$rs = $p->Execute($sql,$maxnum,$maxnum);
	$l = "";
	$links = $p->getlinks("all", "on");
	for ($y = 0; $y < count($links); $y++)
	{
		$l .= $links[$y] . "&nbsp;&nbsp;";
	}
	$tpl->assign('PREVNEXT',$l);
	if($rs->EOF)
	{
		$tpl->assign('row',"<tr><td colspan='10'>Data tidak ditemukan</td></tr>");
	}
	$no=1*$arr['row']*30;
    
    if($rs->recordCount() <1)
        $tpl->assign('row',"<tr><td colspan='5'>Data tidak ditemukan</td></tr>");
    
    $no = 1;
    while(!$rs->EOF)
    {
        $tpl->assignDynamic('row',array(
              'VNO'           => $no++,
              'VNM_PRINCIPAL' => $rs->fields['nama_pabrik'],
              'VKD_PRINCIPAL' => $rs->fields['kode_pabrik'],
              'VALAMAT'       => $rs->fields['alamat_supp'],
              'VKOTA'         => $rs->fields['kota_supp']    
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }
    
    $this->tpl = $tpl;
    
  }/*}}}*/
  
  function sub_popup_supplier($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('select_supplier_report_penerimaan.html');
    $tpl->defineDynamicBlock('row');
    
    $nama_supp = $this->get_var('nama_supplier');
    $kode_supp = $this->get_var('kode_supplier');
    
    $tpl->assign(array(
          'List Supplier'   => 'List Supplier',
          'Nama Supplier'   => 'Nama Suplier',
          'Kode Supplier'   => 'Kode Supplier',
          'Action'          => $base->getLang('Action'),
          'Cari'            => $base->getLang('Cari'),
          'Supplier'        => $base->getLang('Supplier'),
          'Alamat'          => $base->getLang('Alamat'),
          'Kota'            => $base->getLang('Kota'),
          'VNAMA_SUPPLIER'  => $this->get_var('nama_supp'),
          'VKODE_SUPPLIER'  => $this->get_var('kode_supp')   
    ));
    
    $addSQL ="";
    if($nama_supp!='') 
        $addSQL = " AND LOWER(nama_supp) LIKE LOWER('%".$nama_supp."%')";
    
    if($kode_supp!='')
        $addSQL .= " AND kode_supp='".$kode_supp."'"; 
    $sql ="SELECT * FROM mst_supplier WHERE 1=1 {$addSQL} ORDER BY nama_supp";
    
    if(!empty($this->P))	$arr=$this->P;
	else if(!empty($this->Q))	$arr=$this->Q;
	
    foreach($arr as $k => $v){
	   if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	}
    
	$link .= $add_link;
	global $QUERY_STRING;
	$QUERY_STRING = $link; 
	
	$p = new TeraNavbar($base,'row');
	$p->show_page_num=false;
  	$maxnum = 30;
	$rs = $p->Execute($sql,$maxnum,$maxnum);
	$l = "";
	$links = $p->getlinks("all", "on");
	for ($y = 0; $y < count($links); $y++)
	{
		$l .= $links[$y] . "&nbsp;&nbsp;";
	}
	$tpl->assign('PREVNEXT',$l);
	if($rs->EOF)
	{
		$tpl->assign('row',"<tr><td colspan='10'>Data tidak ditemukan</td></tr>");
	}
	$no=1*$arr['row']*30;
    
    if($rs->recordCount() <1)
        $tpl->assign('row',"<tr><td colspan='5'>Data tidak ditemukan</td></tr>");
    
    $no = 1;
    while(!$rs->EOF)
    {
        $tpl->assignDynamic('row',array(
              'VNO'        => $no++,
              'VNAMA_SUPP' => $rs->fields['nama_supp'],
              'VKODE_SUPP' => $rs->fields['kode_supp'],
              'VCOID'      => $rs->fields['coid'],
              'VALAMAT'    => $rs->fields['alamat_supp'],
              'VKOTA'      => $rs->fields['kota_supp']    
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_popup_barang($base) /*{{{*/
  {
      //$base->db->debug = true;
    $tpl = $base->_get_tpl('select_barang_report_penerimaan.html');
    $tpl->defineDynamicBlock(array('row'));
    
    $is_log = $this->get_var('is_log');
	$keyw   = trim($this->get_var('keyw',''));
    $cmd    = $this->get_var('cmd');
    $mod    = $this->get_var('mod');
    
    $tpl->assign(array(
          'IS_LOG' => $is_log, 
          'VKEY'   => $keyw,
          'VMOD'   => $mod,
          'VCMD'   => $cmd
    ));
    
    if($is_log=='t')
        $addSQL = " AND b.is_log='t'";
    else if($is_log=='f')
        $addSQL = " AND (b.is_log='f' OR b.is_log IS NULL)";
    else
        $addSQL ="";
                
    $sql =  "SELECT a.kode_brg, a.nama_brg, a.kode_satuan, a.harga_dasar 
             FROM mst_barang a
             INNER JOIN mst_golongan b ON (b.kode_golongan=a.kode_golbrg {$addSQL})
             WHERE UPPER(a.kode_brg) LIKE UPPER('%".trim($keyw)."%') OR UPPER(a.nama_brg) LIKE UPPER('%".trim($keyw)."%')
		     ORDER BY nama_brg ";
                 
	$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if(!$rs->EOF)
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

    if ($rs->recordCount()<1)
      $tpl->assign('row','<tr><td colspan="4">'.$base->getLang('Data tidak ditemukan').'</td></tr>');

    while (!$rs->EOF)
    {
      $tpl->AssignDynamic('row', array(
            'VKODE' => $rs->fields['kode_brg'],
            'VITEM' => $rs->fields['nama_brg'],
            'VSAT'  => $rs->fields['kode_satuan']
      ));
      
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    
    $this->tpl = $tpl; 
  
  }/*}}}*/
  
  
	function sub_penerimaan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_report_penerimaan_obat.html');
		
		//$mode = $this->get_var('mode');
		
        $judul_atas  = $this->get_var('judul_atas');
		$judul_bawah = $this->get_var('judul_bawah');
		$tgl_awal 	 = $this->get_var('tgl_awal',date('d-m-Y'));
        $tgl_akhir	 = $this->get_var('tgl_akhir',date('d-m-Y'));
        $base->db->debug = true;
		
    //XLS ATAU HTML ?
        if ($this->get_var('xls') == 'yes')
        {
          $tpl->defineDynamicBlock('xlshide');
    	  $tpl1 =& $tpl->defineDynamicBlock('row');
          $tpl2 =& $tpl1->defineDynamicBlock('row1');
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=penerimaan_barang_report.xls');
          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
    			//$tpl->defineDynamicBlock('row');
    	  $tpl1 =& $tpl->defineDynamicBlock('row');
          $tpl2 =& $tpl1->defineDynamicBlock('row1');
        }

        $listxt = $base->getLang('Laporan Penerimaan Barang');
    	$c_phone = $base->dbQuery("SELECT data FROM configs WHERE confname='company_phone'");
    	$c_name = $base->dbQuery("SELECT data FROM configs WHERE confname='company_name'");
    		
		
    	$tpl->assign(array(
          'LIST'  		   => $listxt,
          'MODE'  		   => $mode,
          'VJUDUL1' 	   => $base->getLang('INSTALASI FARMASI'),
          'VJUDUL2'		   => $base->getLang('Daftar Penerimaan Obat/Alkes Farmasi'),
          'VTGL'  		   => $base->getLang('Periode'),
          'tgl_awal'	   => $tgl_awal,
          'tgl_akhir'	   => $tgl_akhir,
          'VJUDUL'		   => $base->getLang('Judul'),
          'LIHAT'		   => $base->getLang('Lihat'),
    	  'NO'			   => $base->getLang('No'),
    	  'TGL'			   => $base->getLang('Tanggal'),
    	  'NAMA'		   => $base->getLang('Nama'),
    	  'JUMLAH'		   => $base->getLang('Jumlah'),
    	  'SATUAN'		   => $base->getLang('Satuan'),
    	  'HARGA'		   => $base->getLang('Harga @'),
    	  'DISCOUNT'	   => $base->getLang('Discount'),					
    	  'HARGABELI'	   => $base->getLang('Harga Beli'),
    	  'SUBTOT'		   => $base->getLang('Sub Total'),
    	  'TXTOTAL'		   => '',
          'judul_atas'     => '',
    	  'judul_bawah'    => '',
    	  'periode'        => '',
    	  'company_name'   => '',
      	  'company_phone'  => '',
    	  'total_discount' => '',
    	  'total_all'      => '',
    	  'SID'			   => MYSID
          ));
      
			
		  if($this->get_var('ok')==1)
		  {
		    $tpl->assign(array(
	          'judul_atas' => $judul_atas,
		  	  'judul_bawah' => $judul_bawah,
			  'periode' => $tgl_awal .' - '. $tgl_akhir,
			  'company_name' => $c_name->fields['data'],
			  'company_phone' => $c_phone->fields['data'],
			  'TXTOTAL'		=> $base->getLang('TOTAL'),
		  ));

			//$base->db->debug = true;
	
			$sql = "SELECT format_id_date(a.trans_date) AS tgl,b.nama_brg AS item,
							a.vol, a.kode_satuan ,(CASE WHEN (a.vol IS NULL) OR (a.vol=0) THEN 0 ELSE (a.debet/a.vol) END) AS hrgsat,
							c.nama_supp AS pbf,a.gltid,a.other_value as discount,(a.debet*a.vol) as sub_total,(a.debet-a.credit) AS hrgbeli,
							format_id_date(a.other_date) AS tglfaktur,glt.other_value as ppn,glt.other_data as materai, 
							a.other_code AS faktur,a.reff_code AS kode,
							a.detailnote AS descr,format_id_date(a.reff_date) AS expdate,
							d.name_real AS by,a.other_reff_code AS po,glt.gltid
							FROM gl_transdetail a 
							LEFT JOIN  mst_supplier c ON (a.coid=c.coid)
							LEFT JOIN  gl_trans glt ON (a.gltid=glt.gltid)
							LEFT JOIN mst_barang b ON (a.kode_brg=b.kode_brg), (SELECT d.pid,d.name_real FROM person d WHERE d.pid<=2) d
							WHERE a.gttid=5 AND a.gttid_type=1 AND a.kode_brg IS NOT NULL AND a.trans_date IS NOT NULL AND a.coid IS NOT NULL
							AND a.reff_code IS NOT NULL AND a.create_id=d.pid AND DATE(a.trans_date) BETWEEN '$tgl_awal' AND '$tgl_akhir' order by a.reff_code,a.trans_date";
			$rs  = $base->dbquery($sql);

	  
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
				$tpl->Assign('row','');
			}
			
			$first = true;
			while (!$rs->EOF)
			{				
					#echo "<pre>". $kode ."==". $rs->fields['kode'] ."<br /></pre>";					

					if($kode != $rs->fields['kode'])
					{
						$kode = $rs->fields['kode'];
											
						if(!$first)
						{
							//echo $kode;
							$tpl->assignDynamic('row', array(
								'subtotal' => $this->format_money($base,$subtotal),
								'tot_discount' => $tot_discount,
								'total' => $this->format_money($base,$total)
								));
							$tpl->parseConcatDynamic('row');
							$tpl2->emptyParsedPage();							
						}
						
						$tpl->assignDynamic('row', array(
								'pbf' => $rs->fields['pbf'],
								'grn' => $rs->fields['grn'],
								//'tot_discount' => $tot_discount,
								//'subtotal' => $subtotal,
								'code' => $kode,					
								'ppn' => $this->format_money($base,$rs->fields['ppn']),
								'materai' => $this->format_money($base,$rs->fields['materai']),
								//'total' => $total
							));
						$first = false;			
						$tot_discount = 0;
						$subtotal = 0;
						$total = 0;					
					}
								
					$tpl1->assignDynamic('row1', array(
								'1'	=> ++$i,
								'2' => $rs->fields['tgl'],
								'3' => $kode,
								'4' => $rs->fields['item'],
								'5' => $rs->fields['vol'],
								'6' => $rs->fields['kode_satuan'],
								'7' => $this->format_money($base,$rs->fields['hrgsat']),
								'8'	=> $rs->fields['discount'],
								'9' => $this->format_money($base,$rs->fields['hrgbeli']),
								'10' => $this->format_money($base,$rs->fields['sub_total']),
							));
							
					$tot_discount += $rs->fields['discount'];
					$subtotal += $rs->fields['sub_total'];
					$total = $subtotal+$rs->fields['ppn']+$rs->fields['materai'];			

					$tpl1->parseConcatDynamic('row1');
				
					$total_discount += $rs->fields['discount'];
					$total_all += $rs->fields['sub_total']+$rs->fields['ppn']+$rs->fields['materai'];
					$tpl->assign(array(
						'total_discount' => $total_discount,
						'total_all' => $this->format_money($base,$total_all),
					));

				
				$rs->moveNext();
				if($rs->EOF)
				{								
					$tpl->assignDynamic('row', array(
						'subtotal' => $this->format_money($base,$subtotal),
						'tot_discount' => $tot_discount,
						'total' => $this->format_money($base,$total)
						));

					$tpl->parseConcatDynamic('row');
					//$tpl2->emptyParsedPage();
				}				
			}
		}		
		else
		{
			$tpl->Assign('row','');
		}
		
		
    if ($this->get_var('xls') == 'yes')
    {
      $newtpl->assign('ONE',$tpl,'template');
			$newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;
	}/*}}}*/
    
  function sub_slowfast_moving_report ($base)/*{{{*/
  {
    if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    $tpl = $base->_get_tpl('farmasi_report_slowfast.html');

    $this->tpl = $tpl;

    $mode = $this->get_var('mode');
    $cari = $this->get_var('search');
    $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2 = $base->dbGetOne("SELECT (date('".$tgl1."') - interval '31 days')::DATE AS tanggal");
    $exp_tgl = $this->get_var('exp_tgl',date('d-m-Y'));
    $tgl1ori = $this->get_var('tgl1');
    $tgl2ori = $tgl2;
    $brg = $this->get_var('brg');
    // $kode_gk = $this->get_var('kode_gk', $_SESSION['userdata']->ruang);
    $kode_gk = $this->get_var('kode_gk');
    $kel_brg = $this->get_var('kel_brg');
    $brg = $this->get_var('brg');
    $jenis_report = $this->get_var('jenis_report');
    $jenis_trans = $this->get_var('jenis_trans','sales');
    //$limit_data = $this->get_var('limit',10);
	  $limit_data = $this->get_var('limit_data',25);

	  $kat_brg  = trim($this->get_var('kat_brg'));//icep
    $is_log 	  = $this->get_var('is_log');//icep


    //XLS ATAU HTML ?
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stok_status_report.xls');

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
    $sql = "(SELECT 'ALL' AS nama_ruang, '-1' AS kode_ruang) UNION ALL
            (SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
             FROM mst_otoritas_d b 
             WHERE (b.kode_otoritas = 2) OR (b.kode_otoritas = 1)  ORDER BY lower(b.otoritas_d)) ";

    $rs  = $base->dbquery($sql);
    $sql = "(SELECT 'ALL' AS golongan, '-1' AS kode_golongan)UNION ALL(SELECT golongan,kode_golongan FROM mst_golongan WHERE coalesce(is_log,'f')='f' ORDER BY golongan)";
    $rst = $base->dbquery($sql);

    $sql = "SELECT 'Fast : 20 - 31 Hari', 'fast'
            UNION ALL
            SELECT 'Medium Fast : 15 - 19 Hari', 'medium_fast'
            UNION ALL 
            SELECT 'Medium : 6 -14 Hari', 'medium'
            UNION ALL
            SELECT 'Slow : 3 - 5 Hari','slow'
            UNION ALL 
            SELECT 'Very Slow : 1 - 2 Hari', 'very_slow'
            UNION ALL 
            SELECT 'Death Stock : 0 Hari', 'dead_stock'";
    $rsrep = $base->dbquery($sql);
    $sql = "SELECT 'Penjualan ke pasien','sales' UNION ALL SELECT 'Pembelian dari suplier','purchase' UNION ALL SELECT 'Pemakaian Barang di Unit','cost'";
    $rstr = $base->dbquery($sql);


    if ($this->get_var('xls') != 'yes')
    {
        $fungsi =  $base->getLang('Fungsi');
    }

    $title = 'Slow / Fast Moving Report';
    if ($jenis_report == 'fast') $title = 'Fast Moving Report';
    elseif ($jenis_report == 'slow') $title = 'Slow Moving Report';

    if ($jenis_trans == 'sales') $title .= ' ';
    elseif ($jenis_trans == 'purchase') $title .= ' ';
		elseif ($jenis_trans == 'cost') $title .= ' ';

//B:icep
    // golongan
    $ol_sql = "SELECT 'Logistik', 't' UNION SELECT 'Obat/Alkes', 'f' ";
    $ol_rs = $base->dbquery($ol_sql);
    $cb_obat_log = $ol_rs->getMenu2('is_log',$is_log,true,false,0,"class='textbox' id='gol'");
     
    $sql_katbrg = "select kel_brg,kel_brg from mst_kel_brg ORDER BY kel_brg";
    $rs_katbrg=$base->dbQuery($sql_katbrg); 
   	$cb_katbrg = $rs_katbrg->getMenu2('kat_brg',$kat_brg,true,0,true,'class="textbox" id="kat_brg" ');
    //E:icep

    $tpl->assign(array(
          'LIST'            => $listxt,
          'MODE'            => $mode,
          'golongan'        => $base->getLang('Tipe Item'),
          'ruangan'         => $base->getLang('Ruangan'),
          'SEMUA_GDG'       => $base->getLang('Semua'),
          'LIHAT'           => $base->getLang('Lihat'),
          'KODE'            => $base->getLang('Kode'),
          'barang'          => $base->getLang('Nama Item'),
          'ITEM'            => $base->getLang('Nama Item'),
          'GOL'             => $base->getLang('Tipe Item'),
          'SAT'             => $base->getLang('Satuan'),
          'AKHIR'           => $base->getLang('QTY'),
          'Tanggal Awal'    => $base->getLang('Tanggal Awal'),
          'Tanggal Akhir'   => $base->getLang('Tanggal Akhir'),
          'brg'             => $brg,
          'tanggal'         => $base->getLang('Tanggal'),
          'tgl'             => $base->getLang('Tanggal Expired'),
          'TERSEDIA'        => $base->getLang('Tersedia'),
          'DLM_PESANAN'     => $base->getLang('Dlm Pesanan'),
          'UNIT'            => $base->getLang('Satuan'),
          'EXP'             => $base->getLang('Expired'),
          'MIN'             => $base->getLang('Min Qty'),
          'FUNGSI'          => $fungsi,
          'EXP_TIME'        => $base->getLang('Jenis'),
          'combo_ruangan'   => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox'"),
          'combo_golongan'  => $rst->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox'"),
          'combo_report'    => $rsrep->getMenu2('jenis_report',$jenis_report,true,false,0,"class='textbox'"),
          'combo_trans'     => $rstr->getMenu2('jenis_trans',$jenis_trans,false,false,0,"class='textbox'"),
          'SID'             => MYSID,
          'tgl1'            => $tgl1,
          'tgl2'            => $tgl2,
          'exp_tgl'         => $exp_tgl,
          'TITLE'           => $title,
          'VLIMIT'          => $limit_data,
          'Jenis Report'    => $base->getLang('Jenis Report'),
          'Jenis Transaksi' => $base->getLang('Jenis Transaksi'),
	//B:icep
          'Obat_Log'        => $base->getLang('Obat/ Logistik'),
          'kategori barang' => $base->getLang('Kategori Barang'),
          'CB_OBT_LOG'      => $cb_obat_log,
          'CB_KATBRG'       => $cb_katbrg,
          //E:icep
          ));

    //hanya barang aja
    //$addsql = " AND a.reff_date IS NOT NULL";
    #echo 'sini'.$kode_gk;
    if ($kode_gk != '-1' && $kode_gk !='0' && $kode_gk !='')
    {   
        $addsql22 = " AND a.kode_gk=$kode_gk ";
        $addJOIN2 = " INNER JOIN mst_otoritas_d e ON (a.kode_gk=e.kode_otoritas_d $addsql22)";
        $addJOIN = " INNER JOIN mst_otoritas_d e ON (a.kode_gk=e.kode_otoritas_d)";
        $addsql = " AND a.kode_gk=$kode_gk ";
        
        $addField = ", a.kode_gk ";
        $addField2= ", e.otoritas_d AS ruanngan ";
    }
    else
    {

        $addJOIN2 = "";
        $addsql22 = "";
        $addJOIN = "";
        $addsql = "";
        $addsql2 = "";
        $addField = "";
    }
    if ($kel_brg != '')
    {
      //$addsql .= " AND b.kel_brg='$kel_brg'";
    }
    if ($brg != '')
    {
      $addsql = " AND (b.kode_brg||b.nama_brg) ILIKE '%$brg%'";
    }

    if ($jenis_report == 'fast')
    {
      $addsql2 = 'ORDER BY qty DESC';
    }
    else
    {
      $addsql2 = 'ORDER BY qty DESC';
    }


	//B:icep
    if($is_log!="")
	{
		if($is_log=="t")
		{
            $addJoin_gol = " AND c.is_log='t'";
			$addsql_log = " AND c.is_log='t'";
		}
		elseif($is_log=="f")
		{
			$addJoin_gol = "  AND (c.is_log='f' OR c.is_log IS NULL)";
            $addsql_log = "  AND (c.is_log='f' OR c.is_log IS NULL)";
		}
	}
    if($kat_brg!=''){
        $addsql_kat = " AND TRIM(upper(b.kel_brg))=TRIM(upper('".$kat_brg."'))";
    }
    //E:icep	



    if ($jenis_trans == 'sales')
    {
      
      #Temp Table Outstanding
      $ok = $base->dbQuery("CREATE TEMP TABLE temp_frekuensi_tbl(
                                tempid SERIAL,
                                kode_brg VARCHAR,
                                jumlah_frekuensi_obat INTEGER,
                                jumlah_qty INTEGER,
                                PRIMARY KEY(tempid)
                            ) WITHOUT OIDS");

      $sql_tmp = "SELECT a.kode_brg
                     , SUM(a.frekuensi_obat) AS jumlah_frekuensi_obat
                       , SUM(a.qty) AS jumlah_qty
                  FROM (
                      SELECT DATE(a.trans_date) AS tanggal
                           , a.kode_brg
                           , SUM((a.vol*d.isikecil*-1)) AS qty
                           , 1 AS frekuensi_obat
                      FROM gl_transdetail a
                      INNER JOIN barang_satuan d ON (a.kode_satuan=d.kode_satuan AND a.kode_brg=d.kode_brg) 
                      $addJOIN2
                      WHERE a.kode_brg IS NOT NULL 
                        AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
                        AND a.kode_satuan IS NOT NULL AND a.reff_date NOTNULL
                        AND a.kode_brg<>'OBT00000' AND a.gttid<>6
                        AND (SUBSTRING(a.log_data,1,7)<>'HD_ADM:' OR a.log_data ISNULL) --- hide Hack data akibat retur
                        AND a.vol < 0
                        AND a.gttid = 10
                        AND DATE(a.trans_date) BETWEEN DATE('$tgl2') AND DATE('$tgl1')
                      GROUP BY DATE(a.trans_date), a.kode_brg
                  ) AS a
                  INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg {$addsql_kat})
                  INNER JOIN mst_golongan c ON (b.kode_golbrg=c.kode_golongan {$addJoin_gol}) 

                  GROUP BY a.kode_brg";
      $ok = $base->dbQuery("INSERT INTO temp_frekuensi_tbl (kode_brg, jumlah_frekuensi_obat,jumlah_qty) 
                              ".$sql_tmp."");
      $addsqlFilter = '';

      if($jenis_report=='very_slow'){
          $addsqlFilter .= ' AND (COALESCE(fr.jumlah_frekuensi_obat,0) >= 1  AND COALESCE(fr.jumlah_frekuensi_obat,0) <= 2)';
      }

      if($jenis_report=='slow'){
          $addsqlFilter .= ' AND (COALESCE(fr.jumlah_frekuensi_obat,0) >= 3  AND COALESCE(fr.jumlah_frekuensi_obat,0) <= 5)';
      }

      if($jenis_report=='medium'){
          $addsqlFilter .= ' AND (COALESCE(fr.jumlah_frekuensi_obat,0) >= 6  AND COALESCE(fr.jumlah_frekuensi_obat,0) <= 14)';
      }

      if($jenis_report=='medium_fast'){
          $addsqlFilter .= ' AND (COALESCE(fr.jumlah_frekuensi_obat,0) >= 15  AND COALESCE(fr.jumlah_frekuensi_obat,0) <= 19)';
      }

      if($jenis_report=='fast'){
          $addsqlFilter .= ' AND (COALESCE(fr.jumlah_frekuensi_obat,0) >= 20  AND COALESCE(fr.jumlah_frekuensi_obat,0) <= 21)';
      }

      if($jenis_report=='dead_stock'){
          $addsqlFilter .= ' AND (COALESCE(fr.jumlah_frekuensi_obat,0) = 0)';
      }

      $sql="SELECT a.kode_brg,b.nama_brg,b.kode_satuan,c.golongan, a.qty, a.stok, COALESCE(fr.jumlah_frekuensi_obat,0) AS jumlah_frekuensi_obat $addField2
            FROM (SELECT 
            	         SUM(CASE WHEN (a.gttid=10 AND DATE(a.trans_date) BETWEEN DATE('$tgl2') AND DATE('$tgl1') AND a.vol < 0) THEN 
                         (a.vol*d.isikecil*-1) ELSE 0 END) AS qty, 
                         ROUND(SUM(a.vol*d.isikecil)) AS stok, a.kode_brg $addField
                  FROM gl_transdetail a
            	  INNER JOIN barang_satuan d ON (a.kode_satuan=d.kode_satuan AND a.kode_brg=d.kode_brg) 
                INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg {$addsql_kat})
                  WHERE  a.kode_brg IS NOT NULL 
                        AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
                        AND a.kode_satuan IS NOT NULL AND a.reff_date NOTNULL
                        AND a.kode_brg<>'OBT00000' AND a.gttid<>6
                        $addsql
                        AND (SUBSTRING(a.log_data,1,7)<>'HD_ADM:' OR a.log_data ISNULL) --- hide Hack data akibat retur
                  GROUP BY a.kode_brg $addField) a
            INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg {$addsql_kat})
            INNER JOIN mst_golongan c ON (b.kode_golbrg=c.kode_golongan {$addJoin_gol}) 
            LEFT JOIN temp_frekuensi_tbl fr ON (a.kode_brg = fr.kode_brg)
            $addJOIN 
            WHERE 1=1 ".$addsqlFilter."
            ORDER BY fr.jumlah_frekuensi_obat DESC

            LIMIT $limit_data OFFSET 0";



      $sql = "SELECT data_report.*
                   , (CASE WHEN (data_report.jumlah_frekuensi_obat >= 1  AND data_report.jumlah_frekuensi_obat <= 2 ) THEN 'Very Slow : 1 - 2 Hari' 
                           WHEN (data_report.jumlah_frekuensi_obat >= 3  AND data_report.jumlah_frekuensi_obat <= 5 ) THEN 'Slow : 3 - 5 Hari'
                           WHEN (data_report.jumlah_frekuensi_obat >= 6  AND data_report.jumlah_frekuensi_obat <= 14 ) THEN 'Medium : 6 -14 Hari'
                           WHEN (data_report.jumlah_frekuensi_obat >= 15  AND data_report.jumlah_frekuensi_obat <= 19 ) THEN 'Medium Fast : 15 - 19 Hari'
                           WHEN (data_report.jumlah_frekuensi_obat >= 20  AND data_report.jumlah_frekuensi_obat <= 32 ) THEN 'Fast : 20 - 31 Hari'
                      ELSE 'Death Stock : 0 Hari' END) AS keterangan 
              FROM (".$sql.") AS data_report
              WHERE 1=1 ";
           
    }
    elseif ($jenis_trans == 'purchase')
    {
      $sql = "
                 SELECT a.kode_brg,b.nama_brg,b.kode_satuan,c.golongan, e.otoritas_d AS ruangan,
                      SUM(CASE WHEN (a.vol > 0) THEN 
                        (a.vol * d.isikecil) 
                      ELSE 0 END) AS qty
                  FROM gl_transdetail a, mst_barang b , mst_golongan c, barang_satuan d, mst_otoritas_d e
                  WHERE a.gttid=5 AND a.kode_brg IS NOT NULL 
                        AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
                        AND a.kode_satuan IS NOT NULL
                        $addsql
			{$addsql_log} {$addsql_kat}
                        AND a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan
                        AND a.kode_satuan=d.kode_satuan AND a.kode_brg=d.kode_brg AND a.kode_gk=e.kode_otoritas_d
                  GROUP BY a.kode_brg,b.nama_brg,b.kode_satuan,c.golongan, e.otoritas_d
                  $addsql2
                  LIMIT $limit_data OFFSET 0
              ";
    }
		elseif ($jenis_trans == 'cost')
    {
			      #Temp Table Outstanding
      $ok = $base->dbQuery("CREATE TEMP TABLE temp_frekuensi_tbl(
                                tempid SERIAL,
                                kode_brg VARCHAR,
                                jumlah_frekuensi_obat INTEGER,
                                jumlah_qty INTEGER,
                                PRIMARY KEY(tempid)
                            ) WITHOUT OIDS");

      $sql_tmp = "SELECT a.kode_brg
                     , SUM(a.frekuensi_obat) AS jumlah_frekuensi_obat
                       , SUM(a.qty) AS jumlah_qty
                  FROM (
                      SELECT DATE(a.trans_date) AS tanggal
                           , a.kode_brg
                           , SUM((a.vol*d.isikecil*-1)) AS qty
                           , 1 AS frekuensi_obat
                      FROM gl_transdetail a
                      INNER JOIN barang_satuan d ON (a.kode_satuan=d.kode_satuan AND a.kode_brg=d.kode_brg)
                      $addJOIN2
                      WHERE a.kode_brg IS NOT NULL
                        AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
                        AND a.kode_satuan IS NOT NULL AND a.reff_date NOTNULL
                        AND a.kode_brg<>'OBT00000' AND a.gttid<>6
                        AND (SUBSTRING(a.log_data,1,7)<>'HD_ADM:' OR a.log_data ISNULL) --- hide Hack data akibat retur
                        AND a.vol < 0
                        AND a.gttid = 59
                        AND DATE(a.trans_date) BETWEEN DATE('$tgl2') AND DATE('$tgl1')
                      GROUP BY DATE(a.trans_date), a.kode_brg
                  ) AS a
                  INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg {$addsql_kat})
                  INNER JOIN mst_golongan c ON (b.kode_golbrg=c.kode_golongan {$addJoin_gol})

                  GROUP BY a.kode_brg";
      $ok = $base->dbQuery("INSERT INTO temp_frekuensi_tbl (kode_brg, jumlah_frekuensi_obat,jumlah_qty)
                              ".$sql_tmp."");
      $addsqlFilter = '';

      if($jenis_report=='very_slow'){
          $addsqlFilter .= ' AND (COALESCE(fr.jumlah_frekuensi_obat,0) >= 1  AND COALESCE(fr.jumlah_frekuensi_obat,0) <= 2)';
      }

      if($jenis_report=='slow'){
          $addsqlFilter .= ' AND (COALESCE(fr.jumlah_frekuensi_obat,0) >= 3  AND COALESCE(fr.jumlah_frekuensi_obat,0) <= 5)';
      }

      if($jenis_report=='medium'){
          $addsqlFilter .= ' AND (COALESCE(fr.jumlah_frekuensi_obat,0) >= 6  AND COALESCE(fr.jumlah_frekuensi_obat,0) <= 14)';
      }

      if($jenis_report=='medium_fast'){
          $addsqlFilter .= ' AND (COALESCE(fr.jumlah_frekuensi_obat,0) >= 15  AND COALESCE(fr.jumlah_frekuensi_obat,0) <= 19)';
      }

      if($jenis_report=='fast'){
          $addsqlFilter .= ' AND (COALESCE(fr.jumlah_frekuensi_obat,0) >= 20  AND COALESCE(fr.jumlah_frekuensi_obat,0) <= 21)';
      }

      if($jenis_report=='dead_stock'){
          $addsqlFilter .= ' AND (COALESCE(fr.jumlah_frekuensi_obat,0) = 0)';
      }

      $sql = "
                 SELECT a.kode_brg,b.nama_brg,b.kode_satuan,c.golongan, e.otoritas_d AS ruangan,
                      SUM(CASE WHEN (a.vol > 0) THEN
                        (a.vol * d.isikecil)
                      ELSE 0 END) AS qty
                  FROM gl_transdetail a
									JOIN mst_barang b ON a.kode_brg=b.kode_brg
									JOIN mst_golongan c ON b.kode_golbrg=c.kode_golongan
									JOIN barang_satuan d ON a.kode_satuan=d.kode_satuan AND a.kode_brg=d.kode_brg
									JOIN mst_otoritas_d e ON a.kode_gk=e.kode_otoritas_d
									LEFT JOIN temp_frekuensi_tbl fr ON (a.kode_brg = fr.kode_brg)
                  WHERE a.gttid=59 AND a.kode_brg IS NOT NULL
                        AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
                        AND a.kode_satuan IS NOT NULL
                        $addsql
      {$addsql_log} {$addsql_kat}
												$addsqlFilter
                  GROUP BY a.kode_brg,b.nama_brg,b.kode_satuan,c.golongan, e.otoritas_d
                  $addsql2
                  LIMIT $limit_data OFFSET 0
              ";
    }

    else
    {
      $sql = 'select 1 where 1=2';
    }


//    if($this->S['userdata']->pid == 1) echo "<pre>".$sql."</pre>";

    $p = new TeraNavbar($base);
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    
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
      $tpl->Assign('row','<tr><td colspan="11">'.$base->getLang('Data tidak ditemukan !').'</td></tr>');
    }

    $akhir =0;

    while (!$rs->EOF)
    {
        if ($this->get_var('xls') != 'yes')
        {
      $del_ref="<a href=\"\" onclick=\"NewWindow('?mod=medical_depot_stock_detil_trans&cmd=stock_detail_trans&tgl1=".$tgl1ori."&tgl2=".$tgl2ori."&kel_brg=".$kel_brg."&kode_gk=".$kode_gk."&nm_brg=".$rs->fields['nama_brg']."&kode_brg=".$rs->fields['kode_brg']."&".MYSID."','stok_detil_trans','1000','600','yes');return false\">[Kartu stok]</a>" ;
    }
           //$del = ($rs->fields['banyak'] =='0')?"":$del_ref;
      //$del = $del_ref;
      $stok = ($rs->fields['stok'] > -0.0001)?0:$rs->fields['stok'];

      $tpl->assignDynamic('row', array(
        'VKODE'     => $rs->fields['kode_brg'],
        'VITEM'     => $rs->fields['nama_brg'],
        'VGOL'      => $rs->fields['golongan'],
        'VRUANGAN'  => $rs->fields['ruangan'],
        'VSAT'      => $rs->fields['kode_satuan'],
        'VAKHIR'    => $this->format_money($base,$rs->fields['qty']),
        'VEXP_DATE' => date('d-m-Y',strtotime($rs->fields['reff_date'])),
        'VSTOK'     => $rs->fields['stok'],//$this->format_money($base,$stok),
        'VBATCH'    => $rs->fields['other_text'],
        'VFREQUENSI'    => $rs->fields['jumlah_frekuensi_obat'],
        'VKETERANGAN'    => $rs->fields['keterangan']
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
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

  }/*}}}*/
  
  
  function sub_faktur_jatuh_tempo($base) /*{{{*/
  {
    $tpl = $base->_get_tpl("faktur_jatuh_tempo.html");
     //$base->db->debug =true;
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','search'));
      $tpl->Assign('search','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=report_tukar_faktur.xls');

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
    $tampil    = $this->get_var("tampil");
    $xls       = $this->get_var('xls');
    $tgl1      = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2      = $this->get_var("tgl2",date('d-m-Y'));
    $no_faktur = trim($this->get_var('no_faktur'));
    $grn       = trim($this->get_var('grn'));
    $nama_supp = trim($this->get_var('nama_supp'));
    $petugas   = trim($this->get_var('petugas'));
    
    $tpl->assign(array(
          'TITLE'            => $base->getLang("Faktur Jatuh Tempo"),
          'Tanggal Awal'     => $base->getLAng('Tanggal Awal Transaksi'),
          'Tanggal Akhir'    => $base->getLang('Tanggal Akhir Transaksi'),
          'Nama Supplier'    => $base->getLang('Nama Supplier'),
          'Petugas Penerima' => $base->getLang('Petugas Penerima'),
          'Search'           => $base->getLang('Search'),
          'VTGL1'            => $tgl1,
          'VTGL2'            => $tgl2,
          'SNO_FAKTUR'       => $no_faktur,
          'SGRN'             => $grn,
          'SNAMA_SUPP'       => $nama_supp,
          'SPETUGAS'         => $petugas,
          'Nominal'          => $base->getlang('Nominal'),
          'LEGEND'			 => ""
          
    ));
    
    if(($tampil=='yes') || ($xls=='yes')) 
    {
        
        if($no_faktur!='')
        {
            $addSQL  = " AND UPPER(b.other_code) LIKE UPPER('%$no_faktur%')";
        }
        if($grn!='')
        {
            $addSQL .= " AND UPPER(b.reff_code) LIKE UPPER('%$grn%')";
        }
        if($nama_supp!='')
        {
            $addSQL .= " AND UPPER(d.nama_supp) LIKE UPPER('%$nama_supp%')";
        }
        if($petugas!='')
        {
            $addSQL .= " AND UPPER(c.name_real) LIKE UPPER('%$petugas%')";
        }
        $sql ="SELECT a.gltid, b.trans_date, b.reff_code AS kode_grn, b.other_reff_code AS no_po,  b.other_code AS no_faktur,
                      a.other_date AS tgl_faktur, a.reff_date AS tgl_jatuh_tempo, a.trans_date AS tgl_grn, 
                      c.name_real AS petugas, d.nama_supp, SUM(b.debet) AS nominal, a.other_value AS ppn
               FROM gl_trans a
               INNER JOIN gl_transdetail b ON(a.gltid=b.gltid)
               INNER JOIN person c ON(c.pid=a.create_id)
               INNER JOIN mst_supplier d ON(b.coid=d.coid)
               WHERE a.gttid=5 AND date(a.trans_date) BETWEEN date('$tgl1') AND date('$tgl2') {$addSQL}
               GROUP BY a.gltid, b.trans_date, b.reff_code, b.other_reff_code,  b.other_code,
                      a.other_date, a.reff_date, a.trans_date, c.name_real, d.nama_supp, a.other_value
               ORDER BY a.reff_date";
               
        if(!empty($this->P))	$arr=$this->P;
		else if(!empty($this->Q))	$arr=$this->Q;
		foreach($arr as $k => $v){
	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	  	}  
		$link .= $add_link;
	 	
		//print_r($link);
		
		global $QUERY_STRING;
	 	$QUERY_STRING = $link; 
		
		$p = new TeraNavbar($base,'row');
		$p->show_page_num=false;
	    $maxnum = 30;
		$rs = $p->Execute($sql,$maxnum,$maxnum);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
    
        $now    = strtotime('now');
        $margin = $now+(86400*3);
  
        if($rs->recordCount()<1)
            $tpl->assign('row','<tr><td colspan="8">Data tidak ditemukan</td></tr>');
		
		$no=1*$arr['row']*30;
        $total = 0;
        while (!$rs->EOF)
        {
            $tgl_faktur = strtotime($rs->fields['tgl_jatuh_tempo']);
      
            if($tgl_faktur > $margin)
                $legend='';
            elseif($tgl_faktur < $now)
                $legend = "style='color:red;'";
            else
                $legend="style='color:blue;'";
                
            $tpl->assignDynamic('row',array(
                  'VNO'          => ++$no,
                  'VTGL_GRN'     => date('d F Y H:i:s',strtotime($rs->fields['trans_date'])),
                  'VJATUH_TEMPO' => date('d F Y',strtotime($rs->fields['tgl_jatuh_tempo'])),
                  'VNO_FAKTUR'   => $rs->fields['no_faktur'],
                  'VNO_PO'       => $rs->fields['no_po'],
                  'VGRN'         => $rs->fields['kode_grn'],
                  'VNAMA_SUPP'   => $rs->fields['nama_supp'],
                  'VPETUGAS'     => $rs->fields['petugas'],
                  'VNOMINAL'     => 'Rp '.number_format($rs->fields['nominal']+$rs->fields['ppn'],2,',','.'),
                  'LEGEND'       => $legend
            ));
            
            $total = $total + $rs->fields['nominal']+$rs->fields['ppn'];
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        
        $tpl->assign('VTOTAL','Rp '.number_format($total,2,',','.'));
    }
    else
    {
        $tpl->assign(array('row'=>"<tr><td colspan='8'>&nbsp;</td></tr>",'PREVNEXT'=>"&nbsp;",'VTOTAL'=>''));
    }
    
    if ($this->get_var('xls') == 'yes')
    {
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_report_po($base) /*{{{*/
    {
      $tpl = $base->_get_tpl('report_po.html');
      
      $tpl->assign(array(
            'Judul'         => $base->getLang('Report PO'),    
            'Tampil'        => $base->getLang('Tampil Berdasarkan'),
            'Jenis Barang'  => $base->getLang('Jenis Barang'),
            'Nama Supplier' => $base->getLang('Nama Supplier'),
            'Principal Name'=> $base->getLang('Principal Name'),
            'Nama Barang'   => $base->getLang('Nama Barang'),
            'Obat/Alkes'    => $base->getLang('Obat/Alkes'),
            'Logistik'      => $base->getLang('Logistik'),
            'TGL1'          => $base->getLang('Tanggal Awal'),
            'TGL2'          => $base->getLang('Tanggal Akhir'),
            'View'          => $base->getLang('View'),
            'VTGL1'         => date('01-m-Y'),
            'VTGL2'         => date('d-m-Y'),
      
      ));
      
      $this->tpl = $tpl;
	}/*}}}*/
	
  function sub_print_report_po($base)/*{{{*/
  {
      $tpl  = $base->_get_tpl('print_report_po.html');
      $tpl1 =& $tpl->defineDynamicBlock('daftar');

      $is_log      = $this->get_var('is_log');
      $type_report = $this->get_var('type_report');
      $coid        = $this->get_var('coid');
      $kode_supp   = $this->get_var('kode_supp');
      $tgl1        = date('d F Y',strtotime($this->get_var('tgl1')));
      $tgl2        = date('d F Y',strtotime($this->get_var('tgl2')));
      $tgl_sql1    = date('d-m-Y',strtotime($this->get_var('tgl1')));
      $tgl_sql2    = date('d-m-Y',strtotime($this->get_var('tgl2')));
      $type_po     = $this->get_var('type_po');
      
      if($type_po=='1') $add_jenis_po ='';
      elseif($type_po=='2') $add_jenis_po = " AND a.kode_spbgb LIKE('%PMC%')";
      elseif($type_po=='3') $add_jenis_po = " AND a.kode_spbgb LIKE('%LOG%')";
      elseif($type_po=='4') $add_jenis_po = " AND a.kode_spbgb LIKE('%XPO%')";
      
      //$base->db->debug = true;

      $tpl->assign(array(
            'JUDUL'          => $base->getLang("Laporan PO ".$add_judul),
            'NO'			 => $base->getLang("NO"),
            'TANGGALPO'		 => $base->getLang("TANGGAL"),
            'NOPO'			 => $base->getLang("NO PO"),
            'NAMA SUPPLIER'	 => $base->getLang("NAMA SUPPLIER"),
            'NILAI PO'		 => $base->getLang("NILAI PO"),
      ));
      
    //    echo $base->db->debug = true;

	  $sql	= "SELECT
				a.tgl_spbgb,a.kode_spbgb,b.kode_supp,b.nama_supp,a.totalall
				FROM spb_gudang_besar a
				INNER JOIN mst_supplier b ON b.kode_supp = a.kode_supp
				WHERE DATE(a.tgl_spbgb) BETWEEN DATE('".$tgl_sql1."') AND DATE('".$tgl_sql2."') $add_jenis_po AND a.is_lab='f'
				ORDER BY a.tgl_spbgb ASC";
			
	   $rs = $base->dbQuery($sql);
    
        if($rs->EOF) $tpl->assign('daftar','<tr><td colspan="5">Data tidak ditemukan</td><tr>');
        $no = 1;
	$total = 0;
      while((!$rs->EOF))
      {
		  $i++;
    		  $total += $rs->fields['totalall'] ; 
            $tpl->assignDynamic('daftar', array(
              	 'URUT'          => $no++,
              	 'TGLPO'	     => $rs->fields['tgl_spbgb'],
                  'NPO'          => $rs->fields['kode_spbgb'],
                  'NMSUP'        => $rs->fields['nama_supp'],
                  'TOTALALL'     => $this->format_money($base,$rs->fields['totalall']),
				  ));
        $tpl->parseConcatDynamic('daftar');
        $rs->movenext();  

        }

	$tpl->assign('GRANDTOTAL',$this->format_money($base,$total));

      $this->tpl = $tpl;  
  }/*}}}*/  
  
  function sub_report_dead_stok($base) /*{{{*/
  {
      $tpl = $base->_get_tpl('report_dead_stok.html');
      $tpl->defineDynamicBlock('row');
//      if($this->S['userdata']->pid==1)$base->db->debug = true;
      $tgl1        = $this->get_var('tgl1',date('01-m-Y'));
      $tgl2        = $this->get_var('tgl2',date('d-m-Y'));
      $kode_gk     = $this->get_var('kode_gk','3');
      $kode_golbrg = $this->get_var('kode_golbrg');
      
      $sql = "SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
               FROM mst_otoritas_d b 
               WHERE (b.kode_otoritas = 2) OR (b.kode_otoritas = 1)  ORDER BY lower(b.otoritas_d) ";

      $rs  = $base->dbquery($sql);
      $sql = "(SELECT 'ALL' AS golongan, '-1' AS kode_golongan)UNION ALL(SELECT golongan,kode_golongan FROM mst_golongan WHERE coalesce(is_log,'f')='f' ORDER BY golongan)";
      $rst = $base->dbquery($sql);
    
      $tpl->assign(array(
            'TITLE'           => $base->getLang('Laporan Dead Stock'),
            'Tanggal Awal'    => $base->getLang('Tanggal Awal'),
            'Tanggal Akhir'   => $base->getLang('Tanggal Akhir'),
            'Ruangan'         => $base->getLang('Bagian'),
            'Golongan'        => $base->getLang('Golongan'),
            'Kode'            => $base->getLang('Kode'),
            'Item'            => $base->getLang('Item'),
            'Stock'           => $base->getLang('Stock'),
            'Sisa Stock'      => $base->getLang('Sisa Stock'),
            'tgl1'            => $tgl1,
            'tgl2'            => $tgl2,
            'combo_ruangan'   => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox'"),
            'combo_golongan'  => $rst->getMenu2('kode_golbrg',$kel_brg,false,false,0,"class='textbox'"),
      ));
      
      if($kode_golbrg!='-1')
          $addsql = "AND cc.kode_golbrg='{$kode_golbrg}'";
            
      $sql ="SELECT
                 aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kode_golbrg, cc.is_aktif, ff.golongan,
                 SUM(aa.vol*bb.isikecil) AS stok,
                 SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,
                 SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa 
             FROM gl_transdetail aa
             INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
             INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
             INNER JOIN mst_golongan ff ON(ff.kode_golongan=cc.kode_golbrg AND (ff.is_log IS NULL OR ff.is_log='f'))
             WHERE aa.kode_gk={$kode_gk}
                 AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                 AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL AND aa.gttid IS NOT NULL AND aa.gttid<>6 
                 AND aa.kode_brg NOT IN(SELECT kode_brg FROM gl_transdetail 
                                        WHERE gttid=10 AND kode_gk={$kode_gk} AND date(trans_date) BETWEEN date('$tgl1') AND date('$tgl2') AND reff_date NOTNULL 
                                        GROUP BY kode_brg)
             GROUP BY aa.kode_brg, cc.nama_brg,cc.kode_satuan, cc.kode_golbrg, cc.is_aktif, ff.golongan
             ORDER BY cc.nama_brg";
      
      if(!empty($this->P))  
          $arr=$this->P;
      else if(!empty($this->Q)) 
          $arr=$this->Q;

      $p = new TeraNavbar($base,'row');
      $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
      if ($this->get_var('xls') == 'yes')
      {
        $rs = $base->dbquery($sql); //ngga ada paging
      }
      else
      {
        $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
      }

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

      if ($rs->EOF) 
          $tpl->assign('row',"<tr><td colspan='7'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
      
      while(!$rs->EOF)
      {
          $tpl->assignDynamic('row',array(
                'VKODE' => $rs->fields['kode_brg'],
                'VITEM' => $rs->fields['nama_brg'],
                'VGOL'  => $rs->fields['golongan'],
                'VSAT'  => $rs->fields['kode_satuan'],
                'VAWAL' => $rs->fields['stok'],
                'VEXP'  => $rs->fields['volume_expired'],
                'VAKHIR'=> $rs->fields['volume_sisa'], 
          ));
          
          $tpl->parseConcatDynamic('row');
          $rs->movenext();
          
      }
      $this->tpl = $tpl;
  }/*}}}*/

	function sub_report_dead_stok_log($base) /*{{{*/
  {
			$is_excel = $this->get_var('is_excel');
			if($is_excel=='t') {
        $tpl = $base->_get_tpl('report_dead_stok_log_excel.html');
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; '.'filename=report_dead_stok_log.xls');
      }else{
      	$tpl = $base->_get_tpl('report_dead_stok_log.html');
			}
      $tpl->defineDynamicBlock('row');
  //    if($this->S['userdata']->pid==1)$base->db->debug = true;
      $tgl1        = $this->get_var('tgl1',date('01-m-Y'));
      $tgl2        = $this->get_var('tgl2',date('d-m-Y'));
      $kode_gk     = $this->get_var('kode_gk','3');
      $kode_golbrg = $this->get_var('kode_golbrg');

      $sql = "SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang
               FROM mst_otoritas_d b
               WHERE (b.kode_otoritas = 2) OR (b.kode_otoritas = 1)  ORDER BY lower(b.otoritas_d) ";

      $rs  = $base->dbquery($sql);
      $sql = "(SELECT 'ALL' AS golongan, '-1' AS kode_golongan)UNION ALL(SELECT golongan,kode_golongan FROM mst_golongan WHERE coalesce(is_log,'f')='t' ORDER BY golongan)";
      $rst = $base->dbquery($sql);

      $tpl->assign(array(
            'TITLE'           => $base->getLang('Laporan Dead Stock (Logistik)'),
            'Tanggal Awal'    => $base->getLang('Tanggal Awal'),
            'Tanggal Akhir'   => $base->getLang('Tanggal Akhir'),
            'Ruangan'         => $base->getLang('Bagian'),
            'Golongan'        => $base->getLang('Golongan'),
            'Kode'            => $base->getLang('Kode'),
            'Item'            => $base->getLang('Item'),
            'Stock'           => $base->getLang('Stock'),
            'Sisa Stock'      => $base->getLang('Sisa Stock'),
            'tgl1'            => $tgl1,
            'tgl2'            => $tgl2,
						'kode_gk'					=> $kode_gk,
						'kode_golbrg'		  => $kel_brg,
            'combo_ruangan'   => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox'"),
            'combo_golongan'  => $rst->getMenu2('kode_golbrg',$kode_golbrg,false,false,0,"class='textbox'"),
      ));
      if($kode_golbrg!='-1')
          $addsql = "AND cc.kode_golbrg='{$kode_golbrg}'";

      $sql ="SELECT
                 aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kode_golbrg, cc.is_aktif, ff.golongan,
                 SUM(aa.vol*bb.isikecil) AS stok,
                 SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,
                 SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa
             FROM gl_transdetail aa
             INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
             INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
             INNER JOIN mst_golongan ff ON(ff.kode_golongan=cc.kode_golbrg AND ff.is_log IS TRUE)
             WHERE aa.kode_gk={$kode_gk}
                 AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL
                 AND aa.reff_date IS NOT NULL
								 AND aa.kode_satuan IS NOT NULL AND aa.gttid IS NOT NULL AND aa.gttid<>6
	                 AND aa.kode_brg NOT IN(SELECT kode_brg FROM gl_transdetail
                                        WHERE gttid=59 AND kode_gk={$kode_gk} AND date(trans_date) BETWEEN date('$tgl1') AND date('$tgl2')
                                        GROUP BY kode_brg)
																				$addsql
             GROUP BY aa.kode_brg, cc.nama_brg,cc.kode_satuan, cc.kode_golbrg, cc.is_aktif, ff.golongan
             ORDER BY cc.nama_brg";

      if(!empty($this->P))
          $arr=$this->P;
      else if(!empty($this->Q))
          $arr=$this->Q;

      $p = new TeraNavbar($base,'row');
      $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
      if ($this->get_var('is_excel') == 't')
      {
        $rs = $base->dbquery($sql); //ngga ada paging
      }
      else
      {
        $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
      }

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

      if ($rs->EOF)
          $tpl->assign('row',"<tr><td colspan='7'>".$base->getLang('Data tidak ditemukan')."</td></tr>");

      while(!$rs->EOF)
      {
          $tpl->assignDynamic('row',array(
                'VKODE' => $rs->fields['kode_brg'],
                'VITEM' => $rs->fields['nama_brg'],
                'VGOL'  => $rs->fields['golongan'],
                'VSAT'  => $rs->fields['kode_satuan'],
                'VAWAL' => $rs->fields['stok'],
                'VEXP'  => $rs->fields['volume_expired'],
                'VAKHIR'=> $rs->fields['volume_sisa'],
          ));

          $tpl->parseConcatDynamic('row');
          $rs->movenext();

      }
      $this->tpl = $tpl;
  }/*}}}*/


	function sub_report_morning_briefing($base) /*{{{*/
	{
		$dp = new dateparse;
		
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');
		
		if($is_print=='t') {
			$tpl = $base->_get_tpl('morning_briefing_farmasi_print.html');
			if($is_excel=='t') {
				$tpl = $base->_get_tpl('morning_briefing_farmasi_xls.html');
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; '.'filename=report_morning_briefing_farmasi.xls');
			}
		} else {
			$tpl = $base->_get_tpl('morning_briefing_farmasi.html');
		}
		
		$tpl->defineDynamicBlock("row");
		
		$this->info_rs($base,$tpl);
		
		$shift = $this->get_var('shift');
		
		$tgl1 = $this->get_var('tgl',date('d-m-Y'));
		$tgl2 = date('d-m-Y', strtotime('+1 day', strtotime($tgl1)));
		
		$tgl1X = $dp->iddate2isodate($tgl1);
		$tgl2X = $dp->iddate2isodate($tgl2);		
		
		if ($shift == '1') {
			$sdate = $tgl1X . " 07:01";
			$edate = $tgl1X . " 14:00";
		}  elseif ($shift == '2') {
			$sdate = $tgl1X . " 14:01";
			$edate = $tgl1X . " 21:00";
		}  elseif ($shift == '3') {
			$sdate = $tgl1X . " 21:01";
			$edate = $tgl2X . " 07:00";
		} else {
			$sdate = $tgl1X . " 07:01";
			$edate = $tgl2X . " 07:00";
		}
		
		$sql = "SELECT a.kode_trans, a.tanggal, b.ifirm_id, b.current_dept_nr,
							(CASE WHEN b.pid=0 THEN 'OTC' ELSE c.name_formal END) as bagian,
							c.name_formal, b.pid
					FROM transaksi a
							LEFT JOIN regpatient b ON (a.noreg=b.regpid)
							LEFT JOIN department c ON (b.current_dept_nr=c.did)
					WHERE a.tanggal BETWEEN '$sdate' AND '$edate'
							AND a.kode_gk NOT IN (108)
					ORDER BY bagian,a.tanggal";
					
		// $this->myprint_r($sql);
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF) {
			$tpl->assign("row","<tr><td colspan='6' align='center'>tidak ada transaksi.</td></tr>");
		} else {
			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs' ");
			
			$arr_transaksi = array();
			while(!$rs->EOF) {
			
				if ($rs->fields['ifirm_id'] == $ifirm_bpjs) {
					$jamin = 'JKN';
				} elseif ($rs->fields['ifirm_id'] != $ifirm_bpjs AND $rs->fields['ifirm_id'] != '') {
					$jamin = 'KONTRAKTOR';
				} else {
					$jamin = 'UMUM';
				}
				
				$arr_transaksi[$rs->fields['bagian']][$jamin] ++;
				$rs->moveNext();
			}
			
			// $this->myprint_r($arr_transaksi);
			
			if (!empty($arr_transaksi)) {
				$no = 1;
				foreach ($arr_transaksi as $k => $v) {
					$subtotal = (is_array($v)) ? (array_sum($v)) : '' ;
					$tpl->assignDynamic('row',array(
						'VNO'	=> $no++,
						'VDEPARTEMENT'	=> $k,
						'VUMUM' => $v['UMUM'],
						'VKONTRAKTOR' => $v['KONTRAKTOR'],
						'JKN' => $v['JKN'],
						'SUBTOTAL'	=> $subtotal,
					));
					$tpl->parseConcatDynamic('row');
					
					$total_umum += @intval($v['UMUM']);
					$total_kontraktor += @intval($v['KONTRAKTOR']);
					$total_jkn += @intval($v['JKN']);
					$total += @intval($subtotal);
				}
			}
		}
		
		// $this->myprint_r($arr_transaksi);
		
		$sql_shift = "select * from (
								SELECT 'PAGI (07:01 - 14:00)' as desc, 1 as id UNION
								SELECT 'SIANG (14:01 - 21:00)' as desc, 2 as id UNION
								SELECT 'SORE (21:01 - 07:00)' as desc, 3 as id
							) a
							order by a.id";
		$rs_shift = $base->dbQuery($sql_shift);
		$cb_shift = $rs_shift->getMenu2('shift',$shift,true,0,true," id='shift' ");
		
		if ($shift != '') {
			$vshift = $base->dbGetOne("select a.desc from (
														SELECT 'PAGI (07:01 - 14:00)' as desc, 1 as id UNION
														SELECT 'SIANG (14:01 - 21:00)' as desc, 2 as id UNION
														SELECT 'SORE (21:01 - 07:00)' as desc, 3 as id
													) a where id=$shift" );
			$vshift = "[$vshift]";
		} else {
			$vshift='';
		}
		
		$tpl->assign(array(
			'TITLE'			=> $base->getLang('Laporan <i>Morning Briefing</i> Farmasi'),
			'VTGL'			=> $tgl1,
			'VHARI'			=> $dp->dayname[date('w', strtotime($tgl1))],
			'VSHIFT'		=> $vshift,
			'VUSER'		=> $this->get_var('petugas',$_SESSION['userdata']->real_name),
			'CB_SHIFT'	=> $cb_shift,
			'TOTAL_UMUM'	=> ($total_umum == 0 ) ? '' : $total_umum,
			'TOTAL_KONTRAKTOR'	=> ($total_kontraktor == 0 ) ? '' : $total_kontraktor,
			'TOTAL_JKN'	=> ($total_jkn == 0 ) ? '' : $total_jkn,
			'TOTAL'	=> ($total == 0 ) ? '' : $total,
			'URL_XLS'		=> str_replace("&is_excel=t", "", $_SERVER["QUERY_STRING"])."&is_excel=t",
			'SID'				=> MYSID,
		));
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_report_penulisan_resep($base) /*{{{*/
	{
		$dp = new dateparse;
		
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');
		
		if($is_print=='t') {
			$tpl = $base->_get_tpl("report_penulisan_resep_prn.html");
			if($is_excel=='t') {
				$this->no_format_money =true;
				$tpl->defineDynamicBlock("print");
				$tpl->assign("print","");
				
				header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; '.'filename=laporan_penulisan_resep.xls');
			}
		} else {
			$tpl = $base->_get_tpl("report_penulisan_resep.html");
		}
		
		$tpl->defineDynamicBlock("row");
		
		$year = $this->get_var('y',date('Y'));
		$curyear = date('Y');
		$jns_pasien = $this->get_var('jns_pasien');
		
		$sql="SELECT a.kode_trans, b.kode_trans_d, a.no_resep, b.kode_brg,
            (CASE WHEN c.generik = '0' THEN
              'generik'
            WHEN c.generik != '0' AND c.is_askes = 't' THEN
              'fornas'
            WHEN c.generik != '0' AND c.is_askes = 'f' THEN
              'non fornas'
            END) jns_obat,
						--(CASE WHEN b.kode_brg='OBT00000' THEN f.generik ELSE c.generik END)generik,
						-- (CASE WHEN b.kode_brg='OBT00000' THEN f.kode_lokasi ELSE c.kode_lokasi END)kode_lokasi,
						-- (CASE WHEN ((b.kode_brg<>'OBT00000' AND c.generik='0') OR (b.kode_brg='OBT00000' AND f.generik='0')) 
						-- 			THEN 'generik'
						-- 		WHEN ((b.kode_brg<>'OBT00000' AND c.kode_lokasi=11001) OR (b.kode_brg='OBT00000' AND f.kode_lokasi=11001)) 
						-- 				THEN 'fornas'
						-- 		WHEN ((b.kode_brg<>'OBT00000' AND c.kode_lokasi=12001) OR (b.kode_brg='OBT00000' AND f.kode_lokasi=12001))
						-- 				THEN 'non fornas' 
						-- 		ELSE 
						-- 				'lain-lain'
						-- END) jns_obat,
						(CASE  
							WHEN d.pid=0 THEN 'OTC'
							WHEN d.current_dept_nr=18 THEN 'UGD'
							WHEN d.is_inpatient='t' THEN 'RANAP'
							ELSE 'RAJAL'
						END) ruang, DATE_PART('MONTH', a.tanggal) bln
					FROM transaksi a
						JOIN transaksi_d b ON (a.kode_trans=b.kode_trans)
						JOIN mst_barang c ON (b.kode_brg=c.kode_brg)
            INNER JOIN (SELECT bphid, bill_id, (amount + potongan) AS nominal
                  FROM bill_patient_row
                  WHERE bphid IN (16)) e ON e.bill_id = b.kode_trans_d AND e.bphid = b.bphid
						--LEFT JOIN transaksi_puyer_d e ON (b.kode_trans_d=e.kode_trans_d)
						--LEFT JOIN mst_barang f ON (e.kode_brg=f.kode_brg)
						LEFT JOIN regpatient d ON (a.noreg=d.regpid)
					WHERE DATE_PART('YEAR', a.tanggal) = $year
						AND a.kode_gk IN (128,78)
					ORDER BY a.kode_trans ASC, b.kode_trans_d ASC, c.generik ASC, c.is_askes --c.kode_lokasi ASC";

		// $this->myprint_r($sql."<br><br><br><br><br><br>");
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF) {
			$tpl->assign("row","<tr><td align='center' colspan='14'>tidak ada data!.</td></tr>");
		} else {
			
			$arr_data = array();
			for($i=1;$i<=12;$i++) {
				$arr_data['jml_resep'][$i]['RANAP']['jml_resep'] = 0;
				$arr_data['jml_resep'][$i]['RANAP']['generik'] = 0;
				$arr_data['jml_resep'][$i]['RANAP']['fornas'] = 0;
				$arr_data['jml_resep'][$i]['RANAP']['non_fornas'] = 0;
				$arr_data['jml_resep'][$i]['RANAP']['total_r'] = 0;
				
				$arr_data['jml_resep'][$i]['RAJAL']['jml_resep'] = 0;
				$arr_data['jml_resep'][$i]['RAJAL']['generik'] = 0;
				$arr_data['jml_resep'][$i]['RAJAL']['fornas'] = 0;
				$arr_data['jml_resep'][$i]['RAJAL']['non_fornas'] = 0;
				$arr_data['jml_resep'][$i]['RAJAL']['total_r'] = 0;
				
				$arr_data['jml_resep'][$i]['UGD']['jml_resep'] = 0;
				$arr_data['jml_resep'][$i]['UGD']['generik'] = 0;
				$arr_data['jml_resep'][$i]['UGD']['fornas'] = 0;
				$arr_data['jml_resep'][$i]['UGD']['non_fornas'] = 0;
				$arr_data['jml_resep'][$i]['UGD']['total_r'] = 0;
				
				$arr_data['jml_resep'][$i]['OTC']['jml_resep'] = 0;
				$arr_data['jml_resep'][$i]['OTC']['generik'] = 0;
				$arr_data['jml_resep'][$i]['OTC']['fornas'] = 0;
				$arr_data['jml_resep'][$i]['OTC']['non_fornas'] = 0;
				$arr_data['jml_resep'][$i]['OTC']['total_r'] = 0;
			}
			
			// $this->myprint_r($arr_data);
			while(!$rs->EOF) {								
			
				$bln = ltrim($rs->fields['bln'],'0');
				$ruang = $rs->fields['ruang'];				
				
				//Jumlah Resep
				if($kode_trans != $rs->fields['kode_trans']) {
					$arr_data['jml_resep'][$bln][$ruang]['jml_resep']++;
				} 															
				$kode_trans = $rs->fields['kode_trans'];
				
				//Total R/
				#if($kode_trans0 != $rs->fields['kode_trans'] || $kode_trans_d != $rs->fields['kode_trans_d']) {
					$arr_data['jml_resep'][$bln][$ruang]['total_r']++;
				#} 															
				$kode_trans0 = $rs->fields['kode_trans'];
				$kode_trans_d = $rs->fields['kode_trans_d'];
				
				//Generik
				if($rs->fields['jns_obat'] == 'generik') {
					#if ($kode_trans1 != $rs->fields['kode_trans']) {
						$arr_data['jml_resep'][$bln][$ruang]['generik']++;						
					#}						
					$kode_trans1 = $rs->fields['kode_trans'];
				}
				
				//Non Generik - Fornas/
				if($rs->fields['jns_obat'] == 'fornas') {
					#if ($kode_trans2 != $rs->fields['kode_trans']) {
						$arr_data['jml_resep'][$bln][$ruang]['fornas']++;						
					#}						
					$kode_trans2 = $rs->fields['kode_trans'];
				}
				
				//Non Generik - Non Fornas/
				if($rs->fields['jns_obat'] == 'non fornas') {
					#if ($kode_trans3 != $rs->fields['kode_trans']) {
						$arr_data['jml_resep'][$bln][$ruang]['non_fornas']++;						
					#}						
					$kode_trans3 = $rs->fields['kode_trans'];
				}
				$rs->moveNext();
			}
			
			// $this->myprint_r($arr_data['jml_resep'][4]);
			// die();
			
			for($i=1;$i<=12;$i++) {
				$total_resep = 0;
				$total_r = 0;
				$total_resep_ranap = $total_resep_rajal = $total_resep_ugd = $total_resep_otc = 0;
				$total_r_ranap = $total_r_rajal = $total_r_ugd = $total_r_otc = 0;
				
				$total_resep_ranap = $arr_data['jml_resep'][$i]['RANAP']['jml_resep'];
				$total_resep_rajal = $arr_data['jml_resep'][$i]['RAJAL']['jml_resep'];
				$total_resep_ugd = $arr_data['jml_resep'][$i]['UGD']['jml_resep'];
				$total_resep_otc = $arr_data['jml_resep'][$i]['OTC']['jml_resep'];
				
				$total_r_ranap = $arr_data['jml_resep'][$i]['RANAP']['total_r'];
				$total_r_rajal = $arr_data['jml_resep'][$i]['RAJAL']['total_r'];
				$total_r_ugd = $arr_data['jml_resep'][$i]['UGD']['total_r'];
				$total_r_otc = $arr_data['jml_resep'][$i]['OTC']['total_r'];
				
				if ($jns_pasien == '1') { //ranap
					$total_resep = $total_resep_ranap;
					$total_r = $total_r_ranap;
				} else if ($jns_pasien == '2') { //rajal
					$total_resep = $total_resep_rajal;
					$total_r = $total_r_rajal;
				} else if ($jns_pasien == '3') { //ugd
					$total_resep = $total_resep_ugd;
					$total_r = $total_r_ugd;
				} else if ($jns_pasien == '4') { //otc
					$total_resep = $total_resep_otc;
					$total_r = $total_r_otc;
				} else {
					$total_resep = $total_resep_ranap+$total_resep_rajal+$total_resep_ugd+$total_resep_otc;
					$total_r = $total_r_ranap+$total_r_rajal+$total_r_ugd+$total_r_otc;
				}
				
				$tpl->assignDynamic('row',array(
					'VMONTH'			   => $dp->monthnamelong[$i],
					
					'VRESEP_RI'    	 => $this->format_money($base,$arr_data['jml_resep'][$i]['RANAP']['jml_resep']),
					'VTOTAL_R_RI'    => $this->format_money($base,$arr_data['jml_resep'][$i]['RANAP']['total_r']),
					'VGENERIK_RI'    => $this->format_money($base,$arr_data['jml_resep'][$i]['RANAP']['generik']),
					'VFORNAS_RI'     => $this->format_money($base,$arr_data['jml_resep'][$i]['RANAP']['fornas']),
					'VNON_FORNAS_RI' => $this->format_money($base,$arr_data['jml_resep'][$i]['RANAP']['non_fornas']),
					
					'VRESEP_RJ'    	 => $this->format_money($base,$arr_data['jml_resep'][$i]['RAJAL']['jml_resep']),
					'VTOTAL_R_RJ'    => $this->format_money($base,$arr_data['jml_resep'][$i]['RAJAL']['total_r']),
					'VGENERIK_RJ'    => $this->format_money($base,$arr_data['jml_resep'][$i]['RAJAL']['generik']),
					'VFORNAS_RJ'     => $this->format_money($base,$arr_data['jml_resep'][$i]['RAJAL']['fornas']),
					'VNON_FORNAS_RJ' => $this->format_money($base,$arr_data['jml_resep'][$i]['RAJAL']['non_fornas']),
					
					'VRESEP_UGD'     => $this->format_money($base,$arr_data['jml_resep'][$i]['UGD']['jml_resep']),
					'VTOTAL_R_UGD'   => $this->format_money($base,$arr_data['jml_resep'][$i]['UGD']['total_r']),
					'VGENERIK_UGD'   => $this->format_money($base,$arr_data['jml_resep'][$i]['UGD']['generik']),
					'VFORNAS_UGD'    => $this->format_money($base,$arr_data['jml_resep'][$i]['UGD']['fornas']),
					'VNON_FORNAS_UGD'=> $this->format_money($base,$arr_data['jml_resep'][$i]['UGD']['non_fornas']),
					
					'VRESEP_OTC'     => $this->format_money($base,$arr_data['jml_resep'][$i]['OTC']['jml_resep']),
					'VTOTAL_R_OTC'   => $this->format_money($base,$arr_data['jml_resep'][$i]['OTC']['total_r']),
					'VGENERIK_OTC'   => $this->format_money($base,$arr_data['jml_resep'][$i]['OTC']['generik']),
					'VFORNAS_OTC'    => $this->format_money($base,$arr_data['jml_resep'][$i]['OTC']['fornas']),
					'VNON_FORNAS_OTC'=> $this->format_money($base,$arr_data['jml_resep'][$i]['OTC']['non_fornas']),
					
					'VJML_RESEP'     => $this->format_money($base,$total_resep),
					'VTOTAL_R'       => $this->format_money($base,$total_r),
				));
				$tpl->parseConcatDynamic('row');
			}
		}
		
		$cb_tahun = "<select name=\"y\" id=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($year,2016,$curyear)."</select>\r\n";
		
		$sql_jp ="SELECT * FROM (
								select 'Rawat Inap' txt, 1 id union all
								select 'Rawat Jalan' txt, 2 id union all
								select 'Rawat Darurat' txt, 3 id union all
								select 'Penjualan Bebas' txt, 4 id 
							) a
							ORDER BY a.id";
		$rs_jp = $base->dbQuery($sql_jp);
		$cb_jp = $rs_jp->getMenu2("jns_pasien",$jns_pasien,true,false,0,"id='jns_pasien'");
		
		$begin_cmnt = "<!--";
		$end_cmnt = "-->";
		if ($jns_pasien != '') {
			$title = "Penulisan Resep Berdasarkan Jenis Pasien";
			$ruangan = "Jenis Pasien";
			// $csp_th1 = 3;
			$csp_th1 = 4;
		} else {
			$title = "Laporan Penulisan dan Pelayanan Resep" ;
			$ruangan = "Ruangan";
			$csp_th1 = 4;
		}
		
		$tpl->assign(array(
			'TITLE'			=> $base->getLang($title),
			'URL_XLS'		=> str_replace("&is_excel=t", "", $_SERVER["QUERY_STRING"])."&is_excel=t",
			'SID'				=> MYSID,
			'VTAHUN'		=> $year,
			'CB_TAHUN'	=> $cb_tahun,
			'CB_JP'			=> $cb_jp,
			'B_CMNT'		=> ($jns_pasien == '') ? '' : $begin_cmnt,
			'E_CMNT'		=> ($jns_pasien == '') ? '' : $end_cmnt,
			'B_CMNT_1'	=> ($jns_pasien == '1' || $jns_pasien == '') ? '' : $begin_cmnt,
			'E_CMNT_1'	=> ($jns_pasien == '1' || $jns_pasien == '') ? '' : $end_cmnt,
			'B_CMNT_2'	=> ($jns_pasien == '2' || $jns_pasien == '') ? '' : $begin_cmnt,
			'E_CMNT_2'	=> ($jns_pasien == '2' || $jns_pasien == '') ? '' : $end_cmnt,
			'B_CMNT_3'	=> ($jns_pasien == '3' || $jns_pasien == '') ? '' : $begin_cmnt,
			'E_CMNT_3'	=> ($jns_pasien == '3' || $jns_pasien == '') ? '' : $end_cmnt,
			'B_CMNT_4'	=> ($jns_pasien == '4' || $jns_pasien == '') ? '' : $begin_cmnt,
			'E_CMNT_4'	=> ($jns_pasien == '4' || $jns_pasien == '') ? '' : $end_cmnt,
			'Ruangan'		=> $ruangan,
			'CSP_TH1'		=> $csp_th1,
		));
		
		//B: Grafik Penulisan Resep
		$tpl->assign('GRAPH_RESEP', $this->_grafik_penulisan_resep($base,$year,$jns_pasien,$arr_data),'template');
		//E: Grafik Penulisan Resep
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function _grafik_penulisan_resep($base,$year,$jns_pasien,$arr_data) /*{{{*/
	{
		$tpl = $base->_get_tpl('grafik_penulisan_resep.html');
		$tpl->defineDynamicBlock('series');
		
		$jns_pasien2 = $this->get_var('jns_pasien2');
		$jns_pasien2 = $jns_pasien;
		
		if($jns_pasien2 == '') {
			$tpl->assign(array(
				'VSERIES'		=> "{}",
				'HIDE'			=> "none",
				'NOTE_NULL'	=> "<div style='text-align:center;'>Grafik tidak dapat ditampilkan. Silakan pilih Jenis Pasien untuk menampilkan grafiknya.</div>",
			));
			return $tpl;
		}
			
		$arr_data_new = $arr_data['jml_resep'];
		
		switch ($jns_pasien2) {
			case '1' : $key='RANAP'; $vjns_pasien='Rawat Inap'; break;
			case '2' : $key='RAJAL'; $vjns_pasien='Rawat Jalan'; break;
			case '3' : $key='UGD'; $vjns_pasien='Rawat Darurat'; break;
			case '4' : $key='OTC'; $vjns_pasien='Penjualan Bebas'; break;
			default	 : $key='RANAP'; $vjns_pasien='Rawat Inap'; break;
		}
		
		// $this->myprint_r($arr_data_new);
		foreach($arr_data_new as $k=>$v) {
			foreach($v[$key] as $kk => $vv) {
				switch ($kk) {
					case 'total_r' : $kk='Total R/'; break;
					case 'generik' : $kk='Obat Generik'; break;
					case 'fornas' : $kk='Non Generik (Formularium)'; break;
					case 'non_fornas' : $kk='Non Generik (Non Formularium)'; break;
					case 'jml_resep' : $kk='Jml. Resep'; break;
					// default	 : $kk='Total R/'; break;
				}
				$arr_bln[$kk] .= "$vv,";
			}
		}
		
		// $this->myprint_r($arr_bln);
		// echo("<br><br><br><br><br>");
		
		foreach($arr_bln as $k=>$v) {
			$v = rtrim($v,',');
			$vseries = "{
										name: '$k',
										data: [$v]
									},";
					
			$tpl->assignDynamic('series',array(
				'VSERIES'		=> $vseries,
			));
			$tpl->parseConcatDynamic('series');
		}
		
		$sql_jp ="SELECT * FROM (
								select 'Rawat Inap' txt, 1 id union all
								select 'Rawat Jalan' txt, 2 id union all
								select 'Rawat Darurat' txt, 3 id union all
								select 'Penjualan Bebas' txt, 4 id 
							) a
							ORDER BY a.id";
		$rs_jp = $base->dbQuery($sql_jp);
		$cb_jp = $rs_jp->getMenu2("jns_pasien2",$jns_pasien2,false,false,0,"id='jns_pasien2'  onchange='change_jp(this.value);' ");
		
		$tpl->assign(array(
			'TITLE'			 => $base->getLang("GRAFIK PENULISAN RESEP"),
			'SUBTITLE'	 => $base->getLang("TAHUN ") . $year,
			'JNS_PASIEN2'=> $vjns_pasien,
			'VTAHUN'		 => $year,
			'JNS_PASIEN' => $jns_pasien,
			'CB_JP'			 => $cb_jp,
			'HIDE'			 => "",
			'NOTE_NULL'	 => "",
			'SID'				 => MYSID,
		));
		
		return $tpl;
	} /*}}}*/

	function sub_report_rekap_resep_firm ($base) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('report_rekap_resep_firm.html');

    $is_excel = $this->get_var('is_excel');
    $is_print = $this->get_var('is_print');
    if ($is_excel == 'yes') {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=report_rekap_resep_firm.xls');
      $tpl = $base->_get_tpl('report_rekap_resep_firm_prn.html');

      // CSS. dadan 2006-08-31
      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd         = fopen ($filename, "r");
      $css        = fread ($fd, filesize ($filename));
      fclose ($fd);
      $tpl->assign('STYLE.CSS', $css);

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');

      $this->no_format_money = true;
    } elseif ($is_print == 'yes')
      $tpl = $base->_get_tpl('report_rekap_resep_firm_prn.html');

    $dp = New Dateparse;
    $type_report = $this->get_var('type_report', 1);
    $ryear = $this->get_var('ryear', date('Y'));
    $kuartil = $this->get_var('kuartil', 1);

    if ($type_report == 2) {
      if ($kuartil == 1) {
        $sdate = '01-01-'.$ryear;
        $edate = '30-04-'.$ryear;

        $addSQL2 = " AND DATE(a.tanggal) BETWEEN '$sdate' AND '$edate'";
        $addSQL3 = " AND DATE(a.trans_date) BETWEEN '$sdate' AND '$edate'";
      }

      if ($kuartil == 2){
        $sdate = '01-05-'.$ryear;
        $edate = '31-08-'.$ryear;

        $addSQL2 = " AND DATE(a.tanggal) BETWEEN '$sdate' AND '$edate'";
        $addSQL3 = " AND DATE(a.trans_date) BETWEEN '$sdate' AND '$edate'";
      }

      if ($kuartil == 3) {
        $sdate = '01-09-'.$ryear;
        $edate = '31-12-'.$ryear;

        $addSQL2 = " AND DATE(a.tanggal) BETWEEN '$sdate' AND '$edate'";
        $addSQL3 = " AND DATE(a.trans_date) BETWEEN '$sdate' AND '$edate'";
      }
    } else
      $addSQL = "AND aa.tahun = ".$ryear;

    // Query Utama
    $sql = "SELECT aa.bulan, aa.tahun, aa.penjamin, SUM(aa.generik) AS generik, SUM(aa.formularium) AS formularium,
              SUM(aa.non_formularium) AS non_formularium, SUM(aa.resep) AS resep, SUM(aa.item) AS item, SUM(aa.harga) AS harga
            FROM (SELECT 1 AS type, DATE_PART('MONTH', a.tanggal) AS bulan, DATE_PART('YEAR', a.tanggal) AS tahun,
                (CASE WHEN b.ifirm_id IS NULL THEN 'UMUM' ELSE c.ifirm_name END) AS penjamin, SUM(d.generik) AS generik,
                SUM(d.formularium) AS formularium, SUM(d.non_formularium) AS non_formularium,
                COUNT(a.no_resep) AS resep, SUM(d.jml) AS item, SUM(d.total) AS harga
              FROM transaksi a
              INNER JOIN regpatient b ON b.regpid = a.noreg
              LEFT JOIN insurance_firm c ON b.ifirm_id = c.ifirm_id
              INNER JOIN (SELECT a.kode_trans, COUNT(CASE WHEN c.generik = '0' THEN 1 END) AS generik,
                  COUNT(CASE WHEN c.generik != '0' AND c.is_askes = 't' THEN 1 END) AS formularium,
                  COUNT(CASE WHEN c.generik != '0' AND c.is_askes = 'f' THEN 1 END) AS non_formularium,
                  COUNT(a.kode_trans_d) AS jml, SUM(b.nominal) AS total
                  --SUM(CASE WHEN c.subid IS NOT NULL THEN 0 ELSE b.nominal END) AS total
                  --COUNT(CASE WHEN d.generik = '0' AND d.kode_brg <> 'OBT00000' THEN 1 END) AS generik,
                  --COUNT(CASE WHEN d.generik != '0' AND d.is_askes = 't' AND d.kode_brg <> 'OBT00000' THEN 1 END) AS formularium,
                  --COUNT(CASE WHEN d.generik != '0' AND d.is_askes = 'f' AND d.kode_brg <> 'OBT00000' THEN 1 END) AS non_formularium,
                  --COUNT(CASE WHEN d.kode_brg <> 'OBT00000' THEN a.kode_trans_d END) AS jml,
                  --SUM(CASE WHEN c.subid IS NOT NULL THEN 0 ELSE b.nominal END) AS total
                FROM transaksi_d a
                INNER JOIN (SELECT bphid, bill_id, (amount + potongan) AS nominal
                  FROM bill_patient_row
                  WHERE bphid IN (16)) b ON b.bill_id = a.kode_trans_d AND b.bphid = a.bphid
                  --LEFT JOIN (SELECT gttid_type, subid, kode_brg, kode_satuan, SUM(vol) AS vol
                    --FROM gl_transdetail
                    --WHERE gttid = 10 AND kode_brg IS NOT NULL AND kode_gk IS NOT NULL
                      --AND vol IS NOT NULL AND reff_date IS NOT NULL AND kode_satuan IS NOT NULL
                    --GROUP BY gttid_type, subid, kode_brg, kode_satuan) c ON a.kode_trans_d = c.gttid_type
                  --INNER JOIN mst_barang d ON d.kode_brg = c.kode_brg
                  INNER JOIN mst_barang c ON c.kode_brg = a.kode_brg
                  GROUP BY a.kode_trans) d ON d.kode_trans = a.kode_trans
              WHERE a.kode_gk IN (78, 128) $addSQL2
              GROUP BY bulan, tahun, penjamin

              UNION ALL

              SELECT 2 AS type, DATE_PART('MONTH', a.trans_date) AS bulan, DATE_PART('YEAR', a.trans_date) AS tahun,
                -- (CASE WHEN b.ifirm_id IS NULL THEN 'UMUM' ELSE c.ifirm_name END) AS penjamin, SUM(d.generik * -1) AS generik,
                -- SUM(d.formularium * -1) AS formularium, SUM(d.non_formularium * -1) AS non_formularium, 0 AS resep,
                -- SUM(d.jml * -1) AS item, SUM(d.total * -1) AS harga
                (CASE WHEN b.ifirm_id IS NULL THEN 'UMUM' ELSE c.ifirm_name END) AS penjamin, 0 AS generik, 0 AS formularium,
                0 AS non_formularium, 0 AS resep, 0 AS item, SUM(d.total * -1) AS harga
              FROM gl_trans a
              INNER JOIN regpatient b ON b.regpid = a.regpid
              LEFT JOIN insurance_firm c ON b.ifirm_id = c.ifirm_id
              INNER JOIN (SELECT a.gltid, SUM(b.nominal) AS total,
                  COUNT(CASE WHEN c.generik = '0' THEN 1 END) AS generik,
                  COUNT(CASE WHEN c.generik != '0' AND c.is_askes = 't' THEN 1 END) AS formularium,
                  COUNT(CASE WHEN c.generik != '0' AND c.is_askes = 'f' THEN 1 END) AS non_formularium,
                  COUNT(a.gltdid) AS jml
                FROM gl_Transdetail a
                INNER JOIN (SELECT bphid, retur_bprid, regpid, bill_id, (amount + potongan) AS nominal
                  FROM bill_patient_row
                  WHERE bphid IN (16)) b ON b.retur_bprid = a.other_id AND b.regpid = a.regpid AND b.bill_id = a.gltid
                INNER JOIN mst_barang c ON c.kode_brg = a.kode_brg
                WHERE a.gttid_type = '1' AND a.kode_gk IN (78, 128)
                GROUP BY a.gltid) d ON d.gltid = a.gltid
              WHERE a.gttid = 55 $addSQL3
              GROUP BY bulan, tahun, penjamin) aa
            WHERE 1 = 1 $addSQL
            GROUP BY aa.bulan, aa.tahun, aa.penjamin
            ORDER BY aa.penjamin, aa.bulan, aa.tahun";
    $rs = $base->dbQuery($sql);

    while (!$rs->EOF) {
      $record[$rs->fields['penjamin']]['generik'] += $rs->fields['generik'];
      $record[$rs->fields['penjamin']]['formularium'] += $rs->fields['formularium'];
      $record[$rs->fields['penjamin']]['non_formularium'] += $rs->fields['non_formularium'];
      $record[$rs->fields['penjamin']]['resep'] += $rs->fields['resep'];
      $record[$rs->fields['penjamin']]['item'] += $rs->fields['item'];
      $record[$rs->fields['penjamin']]['harga'] += $rs->fields['harga'];

      $rs->MoveNext();
    }

    $no = 1;
    if ($type_report == 1) {
      $tpl->defineDynamicBlock('kuartil');
      $tpl->assign('kuartil', '');

      $tpl1 =& $tpl->defineDynamicBlock('tahun');
      $tpl2 =& $tpl1->defineDynamicBlock('row_tahun');

      $cols = 8;
      if (is_array($record)) {
        foreach ($record as $penjamin => $row) {
          $tpl1->assignDynamic('row_tahun', array(
            'VNO'               => $no++,
            'VNAMA_INST'        => $penjamin,
            'VGENERIK'          => $this->format_money($base, $row['generik']),
            'VFORMULARIUM'      => $this->format_money($base, $row['formularium']),
            'VNON_FORMULARIUM'  => $this->format_money($base, $row['non_formularium']),
            'VJUM_RES'          => $this->format_money($base, $row['resep']),
            'VITEM'             => $this->format_money($base, $row['item']),
            'VJUM'              => $this->format_money($base, $row['harga']),
          ));

          $tot_generik += $row['generik'];
          $tot_formularium += $row['formularium'];
          $tot_non_formularium += $row['non_formularium'];
          $tot_resep += $row['resep'];
          $tot_item += $row['item'];
          $tot_harga += $row['harga'];

          $tpl1->parseConcatDynamic('row_tahun');
        }
      } else
        $tpl1->assign('row_tahun', '<tr><td align="center" colspan="'.$cols.'">Data Tidak Ditemukan</td></tr>');
    } elseif ($type_report == 2) {
      $tpl->defineDynamicBlock('tahun');
      $tpl->assign('tahun', '');

      $tpl1 =& $tpl->defineDynamicBlock('kuartil');
      $tpl2 =& $tpl1->defineDynamicBlock('row_kuartil');

      $cols = 4;
      if (is_array($record)) {
        foreach ($record as $penjamin => $row) {
          $tpl1->assignDynamic('row_kuartil', array(
            'VNO'         => $no++,
            'VNAMA_INST'  => $penjamin,
            'VJUM_RES'    => $this->format_money($base, $row['resep']),
            'VNOMI'       => $this->format_money($base, $row['harga']),
          ));

          $tot_resep += $row['resep'];
          $tot_harga += $row['harga'];

          $tpl1->parseConcatDynamic('row_kuartil');
        }
      } else
        $tpl1->assign('row_kuartil', '<tr><td align="center" colspan="'.$cols.'">Data Tidak Ditemukan</td></tr>');
    }

    $sqlk = "SELECT 'Kuartil I' AS name, 1 AS id UNION
            SELECT 'Kuartil II' AS name, 2 AS id UNION
            SELECT 'Kuartil III' AS name, 3 AS id
            ORDER BY id";
    $rsk = $base->dbQuery($sqlk);

    $this->_infors($base, $tpl);
    $tpl->assign(array(
      'TITLE'                 => $base->getLang('Laporan Rekapitulasi Resep Per Penjamin'),
      'TYPE_REP'              => $base->getLang('Tipe Laporan'),
      'CHK_TYPE_REP1'         => $type_report == 1 ? 'checked="checked"' : '',
      'CHK_TYPE_REP2'         => $type_report == 2 ? 'checked="checked"' : '',
      'THN'                   => $base->getLang('Tahun'),
      'CBTHN'                 => '<select name="ryear" id="ryear">'.$dp->get_combo_option_year($ryear, 2016, date('Y')).'</select>',
      'KUARTIL'               => $base->getLang('Kuartil'),
      'CBKUARTIL'             => $rsk->getMenu2('kuartil', $kuartil, false, false, 0, 'class="textbox" id="kuartil"'),
      'NAMA_INST'             => $base->getLang('Nama Instansi'),
      'JUM_RES'               => $base->getLang('Jumlah Resep'),
      'JUM'                   => $base->getLang('Resep'),
      'NOMI'                  => $base->getLang('Nominal'),
      'TOTAL'                 => $base->getLang('TOTAL'),
      'VTOT_GENERIK'          => $this->format_money($base, $tot_generik),
      'VTOT_FORMULARIUM'      => $this->format_money($base, $tot_formularium),
      'VTOT_NON_FORMULARIUM'  => $this->format_money($base, $tot_non_formularium),
      'VTOT_JUM_RES'          => $this->format_money($base, $tot_resep),
      'VTOT_ITEM'             => $this->format_money($base, $tot_item),
      'VTOT_JUM'              => $this->format_money($base, $tot_harga),
      'SID'                   => MYSID,
    ));

    $this->tpl = $tpl;
  } /*}}}*/
	
	function sub_graphik_rekap_resep_firm ($base) /*{{{*/
	{
		$dp = new dateparse;
		$is_print  = $this->get_var('is_print');
		if($is_print=='t') {
			$tpl = $base->_get_tpl("graphik_rekap_resep_firm_prn.html");
		} else {
			$tpl = $base->_get_tpl("graphik_rekap_resep_firm.html");
		}
		
		$m1 = $this->get_var('m1',1);
		$m2 = $this->get_var('m2',12);
		$y  = $this->get_var('y',date('Y'));
		$is_billing  = $this->get_var('is_billing');
		$type_report = $this->get_var('type_report',1);		
		$kuartil = $this->get_var('kuartil',0);		
		
		$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
		$tahun  = '<select name="y" id="y" class="textbox" onChange="change_tampil();">'.$dp->get_combo_option_year($y, 2016, $y).'</select>';
		
    $this->_infors($base, $tpl);
		
		$title = ($is_billing=='t') ? 'Graphik 5 Besar Total Tagihan Obat Per Penjamin' : 'Graphik 5 Besar Jumlah Resep Per Penjamin';
		
		$sqlk = "SELECT '-- pilih kuartil --' AS name, 0 AS id UNION
            SELECT 'Kuartil I' AS name, 1 AS id UNION
            SELECT 'Kuartil II' AS name, 2 AS id UNION
            SELECT 'Kuartil III' AS name, 3 AS id
            ORDER BY id";
    $rsk = $base->dbQuery($sqlk);
		
    $tpl->assign(array(
      'TITLE'           => $base->getLang($title),
      'TYPE_REP'        => $base->getLang('Tipe Laporan'),
      'CHK_TYPE_REP1'   => $type_report == 1 ? 'checked="checked"' : '',
      'CHK_TYPE_REP2'   => $type_report == 2 ? 'checked="checked"' : '',
      'THN'             => $base->getLang('Tahun'),
      'KUARTIL'         => $base->getLang('Kuartil'),
      'CBKUARTIL'       => $rsk->getMenu2('kuartil', $kuartil, false, false, 0, 'class="textbox" id="kuartil" onchange="change_tampil();"'),
      'CBTHN'           => $tahun,
			'm1'		 					=> $m1,
			'm2'		 					=> $m2,
			'y'			 					=> $y,
			'is_billing'			=> $is_billing,
      'SID'             => MYSID,
    ));
		$this->tpl = $tpl;
  } /*}}}*/
	
	function sub_generate_chart_jml_resep_firm($base) /*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$ryear = $this->get_var('y');
		$is_billing = $this->get_var('is_billing');
		$type_report = $this->get_var('type_report',1);		
		$kuartil = $this->get_var('kuartil',0);
		
		// Query Utama
    $sql = "SELECT aa.bulan, aa.tahun, aa.penjamin, SUM(aa.generik) AS generik, SUM(aa.formularium) AS formularium,
								SUM(aa.non_formularium) AS non_formularium, SUM(aa.resep) AS resep, SUM(aa.item) AS item, SUM(aa.harga) AS harga
            FROM (
							SELECT 1 AS type, DATE_PART('MONTH', a.tanggal) AS bulan, DATE_PART('YEAR', a.tanggal) AS tahun,
                (CASE WHEN b.ifirm_id IS NULL THEN 'PRIBADI' ELSE c.ifirm_name END) AS penjamin, SUM(d.generik) AS generik,
                SUM(d.formularium) AS formularium, SUM(d.non_formularium) AS non_formularium,
                COUNT(a.no_resep) AS resep, SUM(d.jml) AS item, SUM(d.total) AS harga, SUM(d.potongan) AS dijamin
              FROM transaksi a
								INNER JOIN regpatient b ON b.regpid = a.noreg
								LEFT JOIN insurance_firm c ON b.ifirm_id = c.ifirm_id
								INNER JOIN (
										SELECT a.kode_trans, COUNT(CASE WHEN c.generik = '0' THEN 1 END) AS generik,
											COUNT(CASE WHEN c.generik != '0' AND c.is_askes = 't' THEN 1 END) AS formularium,
											COUNT(CASE WHEN c.generik != '0' AND c.is_askes = 'f' THEN 1 END) AS non_formularium,
											COUNT(a.kode_trans_d) AS jml, SUM(b.nominal) AS total, SUM (b.potongan) AS potongan
										FROM transaksi_d a
											INNER JOIN (
												SELECT bphid, bill_id, (amount + potongan) AS nominal, potongan
												FROM bill_patient_row
												WHERE bphid IN (16)
											) b ON b.bill_id = a.kode_trans_d AND b.bphid = a.bphid
											INNER JOIN mst_barang c ON c.kode_brg = a.kode_brg
										GROUP BY a.kode_trans
								) d ON d.kode_trans = a.kode_trans
              WHERE a.kode_gk IN (78, 128)
              GROUP BY bulan, tahun, penjamin

              UNION ALL

              SELECT 2 AS type, DATE_PART('MONTH', a.trans_date) AS bulan, DATE_PART('YEAR', a.trans_date) AS tahun,
                (CASE WHEN b.ifirm_id IS NULL THEN 'PRIBADI' ELSE c.ifirm_name END) AS penjamin, 0 AS generik, 0 AS formularium,
                0 AS non_formularium, 0 AS resep, 0 AS item, SUM(d.total * -1) AS harga, SUM(d.potongan) AS dijamin
              FROM gl_trans a
								INNER JOIN regpatient b ON b.regpid = a.regpid
								LEFT JOIN insurance_firm c ON b.ifirm_id = c.ifirm_id
								INNER JOIN (
									SELECT a.gltid, SUM(b.nominal) AS total, SUM(b.potongan) potongan,
										COUNT(CASE WHEN c.generik = '0' THEN 1 END) AS generik,
										COUNT(CASE WHEN c.generik != '0' AND c.is_askes = 't' THEN 1 END) AS formularium,
										COUNT(CASE WHEN c.generik != '0' AND c.is_askes = 'f' THEN 1 END) AS non_formularium,
										COUNT(a.gltdid) AS jml
									FROM gl_Transdetail a
										INNER JOIN (
											SELECT bphid, retur_bprid, regpid, bill_id, (amount + potongan) AS nominal, potongan
											FROM bill_patient_row
											WHERE bphid IN (16)
										) b ON b.retur_bprid = a.other_id AND b.regpid = a.regpid AND b.bill_id = a.gltid
										INNER JOIN mst_barang c ON c.kode_brg = a.kode_brg
									WHERE a.gttid_type = '1' AND a.kode_gk IN (78, 128)
									GROUP BY a.gltid
								) d ON d.gltid = a.gltid
              WHERE a.gttid = 55
              GROUP BY bulan, tahun, penjamin
						) aa
            WHERE aa.tahun = $ryear
            GROUP BY aa.bulan, aa.tahun, aa.penjamin
            ORDER BY aa.penjamin, aa.bulan, aa.tahun";
		// $this->myprint_r($sql);
    $rs = $base->dbQuery($sql);

    while (!$rs->EOF) {
			
      $record[$rs->fields['penjamin']]['generik'] += $rs->fields['generik'];
      $record[$rs->fields['penjamin']]['formularium'] += $rs->fields['formularium'];
      $record[$rs->fields['penjamin']]['non_formularium'] += $rs->fields['non_formularium'];
      $record[$rs->fields['penjamin']]['resep'] += $rs->fields['resep'];
      $record[$rs->fields['penjamin']]['item'] += $rs->fields['item'];
      $record[$rs->fields['penjamin']]['harga'] += $rs->fields['harga'];
      $record[$rs->fields['penjamin']]['dijamin'] += $rs->fields['dijamin'];
			
			if ($type_report == 2) {
				if ($kuartil == 1 && ($rs->fields['bulan'] >= 1 && $rs->fields['bulan'] <= 4) ) {
					$record2[$rs->fields['penjamin']] += $rs->fields['resep'];
					$record3[$rs->fields['penjamin']] += $rs->fields['harga'];
				}
				if ($kuartil == 2 && ($rs->fields['bulan'] >= 5 && $rs->fields['bulan'] <= 6) ) {
					$record2[$rs->fields['penjamin']] += $rs->fields['resep'];
					$record3[$rs->fields['penjamin']] += $rs->fields['harga'];
				}
				if ($kuartil == 3 && ($rs->fields['bulan'] >= 7 && $rs->fields['bulan'] <= 12) ) {
					$record2[$rs->fields['penjamin']] += $rs->fields['resep'];
					$record3[$rs->fields['penjamin']] += $rs->fields['harga'];
				}
			} else {
				$record2[$rs->fields['penjamin']] += $rs->fields['resep'];
				$record3[$rs->fields['penjamin']] += $rs->fields['harga'];
			}
			
      $rs->MoveNext();
    }
		
		if ($is_billing=='t') {
			$title = $base->getLang('Graphik 5 Besar Total Tagihan Obat Per Penjamin');
			$record_view = $record3;
		} else {
			$title = $base->getLang('Graphik 5 Besar Jumlah Resep Per Penjamin');
			$record_view = $record2;
		}
		
		$rangewaktu = "Tahun $ryear";
		$kuartil_txt = $this->format_romawi($kuartil);
		$rangewaktu .= ($type_report==2) ? " (Kuartil $kuartil_txt) " : "";
		
		if (is_array($record_view)) {
			arsort($record_view);
			$data = array_slice($record_view, 0, 5);
			
			$strXML = "<chart caption='$title' subcaption='".$rangewaktu." ' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' showpercentvalues='1' showPercentInTooltip='0' showlegend='1' legendPosition='right' showLabels='0' exportEnabled='1' exportAtClient='1' exportHandler='http://export.api3.fusioncharts.com/' html5ExportHandler='http://export.api3.fusioncharts.com' isSliced='1' legendAllowDrag='1'>";
			
			foreach ($data as $penjamin => $resep) {
				// $strXML .= "<set label='".str_replace('&','-',$rs->fields['name_short'])."' value='".$rs->fields['jml']."' link=\\\"JavaScript:view_poli(".$m1.",".$m2.",".$y.",".$rs->fields['did'].");\\\" />";
				$resepX = $this->format_money($base,$resep);
				
				$label = ($is_billing=='t') ? "$penjamin (Rp.$resepX)" : "$penjamin ($resepX Resep)";
				$strXML .= "<set label='$label' value='".$resep."' link='' color='' toolText='".$penjamin." ($resepX Resep)' />";
			}
			
			$strXML .= "</chart>";
		} else {
			//array kososng
		}
		
		
		$dtJSON[] = array('status'=>'1');
		$dtJSON[] = array('chart2' => $strXML);
		die(json_encode($dtJSON));
	} /*}}}*/

  function sub_report_penulisan_resep_kuartal ($base) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('report_penulisan_resep_kuartal.html');

    $is_excel = $this->get_var('is_excel');
    $is_print = $this->get_var('is_print');
    if ($is_excel == 'yes') {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=report_penulisan_resep_kuartal.xls');
      $tpl = $base->_get_tpl('report_penulisan_resep_kuartal_prn.html');

      // CSS. dadan 2006-08-31
      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd         = fopen ($filename, "r");
      $css        = fread ($fd, filesize ($filename));
      fclose ($fd);
      $tpl->assign('STYLE.CSS', $css);

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');

      $this->no_format_money = true;
    } elseif ($is_print == 'yes')
      $tpl = $base->_get_tpl('report_penulisan_resep_kuartal_prn.html');

    $dp = New Dateparse;
    $tpl->defineDynamicBlock('row');
    $ryear = $this->get_var('ryear', date('Y'));
    $kuartal = $this->get_var('kuartal', 1);

    // Query Utama
    $sql = "SELECT aa.bulan, aa.tahun, aa.penjamin, SUM(aa.generik) AS generik, SUM(aa.formularium) AS formularium,
              SUM(aa.non_formularium) AS non_formularium, SUM(aa.resep) AS resep, SUM(aa.item) AS item, SUM(aa.harga) AS harga
            FROM (SELECT 1 AS type, DATE_PART('MONTH', a.tanggal) AS bulan, DATE_PART('YEAR', a.tanggal) AS tahun,
                (CASE WHEN b.ifirm_id IS NULL THEN 'UMUM' ELSE c.ifirm_name END) AS penjamin, SUM(d.generik) AS generik,
                SUM(d.formularium) AS formularium, SUM(d.non_formularium) AS non_formularium,
                COUNT(a.no_resep) AS resep, SUM(d.jml) AS item, SUM(d.total) AS harga
              FROM transaksi a
              INNER JOIN regpatient b ON b.regpid = a.noreg
              LEFT JOIN insurance_firm c ON b.ifirm_id = c.ifirm_id
              INNER JOIN (SELECT a.kode_trans, COUNT(CASE WHEN c.generik = '0' THEN 1 END) AS generik,
                  COUNT(CASE WHEN c.generik != '0' AND c.is_askes = 't' THEN 1 END) AS formularium,
                  COUNT(CASE WHEN c.generik != '0' AND c.is_askes = 'f' THEN 1 END) AS non_formularium,
                  COUNT(a.kode_trans_d) AS jml, SUM(b.nominal) AS total
                  --SUM(CASE WHEN c.subid IS NOT NULL THEN 0 ELSE b.nominal END) AS total
                  --COUNT(CASE WHEN d.generik = '0' AND d.kode_brg <> 'OBT00000' THEN 1 END) AS generik,
                  --COUNT(CASE WHEN d.generik != '0' AND d.is_askes = 't' AND d.kode_brg <> 'OBT00000' THEN 1 END) AS formularium,
                  --COUNT(CASE WHEN d.generik != '0' AND d.is_askes = 'f' AND d.kode_brg <> 'OBT00000' THEN 1 END) AS non_formularium,
                  --COUNT(CASE WHEN d.kode_brg <> 'OBT00000' THEN a.kode_trans_d END) AS jml,
                  --SUM(CASE WHEN c.subid IS NOT NULL THEN 0 ELSE b.nominal END) AS total
                FROM transaksi_d a
                INNER JOIN (SELECT bphid, bill_id, (amount + potongan) AS nominal
                  FROM bill_patient_row
                  WHERE bphid IN (16)) b ON b.bill_id = a.kode_trans_d AND b.bphid = a.bphid
                  --LEFT JOIN (SELECT gttid_type, subid, kode_brg, kode_satuan, SUM(vol) AS vol
                    --FROM gl_transdetail
                    --WHERE gttid = 10 AND kode_brg IS NOT NULL AND kode_gk IS NOT NULL
                      --AND vol IS NOT NULL AND reff_date IS NOT NULL AND kode_satuan IS NOT NULL
                    --GROUP BY gttid_type, subid, kode_brg, kode_satuan) c ON a.kode_trans_d = c.gttid_type
                  --INNER JOIN mst_barang d ON d.kode_brg = c.kode_brg
                  INNER JOIN mst_barang c ON c.kode_brg = a.kode_brg
                  GROUP BY a.kode_trans) d ON d.kode_trans = a.kode_trans
              WHERE a.kode_gk IN (78, 128)
              GROUP BY bulan, tahun, penjamin

              UNION ALL

              SELECT 2 AS type, DATE_PART('MONTH', a.trans_date) AS bulan, DATE_PART('YEAR', a.trans_date) AS tahun,
                -- (CASE WHEN b.ifirm_id IS NULL THEN 'UMUM' ELSE c.ifirm_name END) AS penjamin, SUM(d.generik * -1) AS generik,
                -- SUM(d.formularium * -1) AS formularium, SUM(d.non_formularium * -1) AS non_formularium, 0 AS resep,
                -- SUM(d.jml * -1) AS item, SUM(d.total * -1) AS harga
                (CASE WHEN b.ifirm_id IS NULL THEN 'UMUM' ELSE c.ifirm_name END) AS penjamin, 0 AS generik, 0 AS formularium,
                0 AS non_formularium, 0 AS resep, 0 AS item, SUM(d.total * -1) AS harga
              FROM gl_trans a
              INNER JOIN regpatient b ON b.regpid = a.regpid
              LEFT JOIN insurance_firm c ON b.ifirm_id = c.ifirm_id
              INNER JOIN (SELECT a.gltid, SUM(b.nominal) AS total,
                  COUNT(CASE WHEN c.generik = '0' THEN 1 END) AS generik,
                  COUNT(CASE WHEN c.generik != '0' AND c.is_askes = 't' THEN 1 END) AS formularium,
                  COUNT(CASE WHEN c.generik != '0' AND c.is_askes = 'f' THEN 1 END) AS non_formularium,
                  COUNT(a.gltdid) AS jml
                FROM gl_Transdetail a
                INNER JOIN (SELECT bphid, retur_bprid, regpid, bill_id, (amount + potongan) AS nominal
                  FROM bill_patient_row
                  WHERE bphid IN (16)) b ON b.retur_bprid = a.other_id AND b.regpid = a.regpid AND b.bill_id = a.gltid
                INNER JOIN mst_barang c ON c.kode_brg = a.kode_brg
                WHERE a.gttid_type = '1' AND a.kode_gk IN (78, 128)
                GROUP BY a.gltid) d ON d.gltid = a.gltid
              WHERE a.gttid = 55
              GROUP BY bulan, tahun, penjamin) aa
            WHERE aa.tahun = $ryear
            GROUP BY aa.bulan, aa.tahun, aa.penjamin
            ORDER BY aa.penjamin, aa.bulan, aa.tahun";
    $rs = $base->dbQuery($sql);

    while (!$rs->EOF) {
      $record[$rs->fields['bulan']]['generik'] += $rs->fields['generik'];
      $record[$rs->fields['bulan']]['formularium'] += $rs->fields['formularium'];
      $record[$rs->fields['bulan']]['non_formularium'] += $rs->fields['non_formularium'];

      $rs->MoveNext();
    }

    $kuartal_bln = array();
    $kuartal_bln[1][1] = 'Januari';
    $kuartal_bln[1][2] = 'Februari';
    $kuartal_bln[1][3] = 'Maret';
    $kuartal_bln[1][4] = 'April';
    $kuartal_bln[2][5] = 'Mei';
    $kuartal_bln[2][6] = 'Juni';
    $kuartal_bln[2][7] = 'Juli';
    $kuartal_bln[2][8] = 'Agustus';
    $kuartal_bln[3][9] = 'September';
    $kuartal_bln[3][10] = 'Oktober';
    $kuartal_bln[3][11] = 'November';
    $kuartal_bln[3][12] = 'Desember';

    $no = 1;
    $cols = 8;
    if (is_array($record)) {
      foreach ($kuartal_bln[$kuartal] as $id => $bulan) {
        $tpl->assignDynamic('row', array(
          'VPERIODE'          => $bulan,
          'VGENERIK'          => $this->format_money($base, $record[$id]['generik']),
          'VFORMULARIUM'      => $this->format_money($base, $record[$id]['formularium']),
          'VNON_FORMULARIUM'  => $this->format_money($base, $record[$id]['non_formularium']),
        ));

        $tot_generik += $record[$id]['generik'];
        $tot_formularium += $record[$id]['formularium'];
        $tot_non_formularium += $record[$id]['non_formularium'];

        $tpl->parseConcatDynamic('row');
      }
    } else
      $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');

    $sqlk = "SELECT 'Kuartil I' AS name, 1 AS id UNION
            SELECT 'Kuartil II' AS name, 2 AS id UNION
            SELECT 'Kuartil III' AS name, 3 AS id
            ORDER BY id";
    $rsk = $base->dbQuery($sqlk);

    $this->_infors($base, $tpl);
    $tpl->assign(array(
      'TITLE'                 => $base->getLang('Laporan Penulisan Resep Kuartil'),
      'THN'                   => $base->getLang('Tahun'),
      'CBTHN'                 => '<select name="ryear" id="ryear">'.$dp->get_combo_option_year($ryear, 2016, date('Y')).'</select>',
      'KUARTIL'               => $base->getLang('Kuartal'),
      'CBKUARTIL'             => $rsk->getMenu2('kuartal', $kuartal, false, false, 0, 'class="textbox" id="kuartil"'),
      'PERIODE'               => $base->getLang('Periode'),
      'JENIS_OBAT'            => $base->getLang('Jenis Obat'),
      'TOT_OBAT'              => $base->getLang('Total Obat'),
      'VTOT_GENERIK'          => $this->format_money($base, $tot_generik),
      'VTOT_FORMULARIUM'      => $this->format_money($base, $tot_formularium),
      'VTOT_NON_FORMULARIUM'  => $this->format_money($base, $tot_non_formularium),
      'SID'                   => MYSID,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_laporan_pareto ($base) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('laporan_pareto.html');

    $is_excel = $this->get_var('is_excel');
    $is_print = $this->get_var('is_print');
    if ($is_excel == 'yes') {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=laporan_pareto.xls');
      $tpl = $base->_get_tpl('laporan_pareto_prn.html');

      // CSS. dadan 2006-08-31
      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd         = fopen ($filename, "r");
      $css        = fread ($fd, filesize ($filename));
      fclose ($fd);
      $tpl->assign('STYLE.CSS', $css);

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');
    } elseif ($is_print == 'yes')
      $tpl = $base->_get_tpl('laporan_pareto_prn.html');

    $dp = New Dateparse;
    $tpl->defineDynamicBlock('row');
    $keyword = $this->get_var('keyword');



    $addSQL = '';

    if($keyword != '')
    {
       $addSQL .= " AND (lower(a.kode_brg) like lower('%".$keyword."%') OR lower(b.nama_brg) like lower('%".$keyword."%'))";
    }

    $sql = "SELECT a.kode_brg, b.nama_brg, a.kebutuhan_barang, a.biaya_pemesanan,
              a.biaya_penyimpanan, (CASE WHEN a.eoq_first = 0 THEN a.eoq ELSE a.eoq_first END) AS eoq, a.eoq_rev
            FROM mst_barang_eoq a
            INNER JOIN mst_barang b ON b.kode_brg = a.kode_brg
            WHERE 1 = 1 $addSQL
            ORDER BY b.nama_brg";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
      $tpl->assign('row', '<tr><td align="center" colspan="5">Data Tidak Ditemukan</td></tr>');

    $no = 1;
    while (!$rs->EOF) {
      $tpl->assignDynamic('row', array(
        'VNO'       => $no++,
        'VKODE_BRG' => $rs->fields['kode_brg'],
        'VNAMA_BRG' => $rs->fields['nama_brg'],
        'VEOQ'      => $rs->fields['eoq'],
        'VEOQ_REV'  => $rs->fields['eoq_rev'],
      ));

      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
    }

    $this->_infors($base, $tpl);
    $tpl->assign(array(
      'TITLE'     => $base->getLang('Laporan EOQ'),
      'VKEYWORD'  => $keyword,
      'SID'       => MYSID,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_laporan_rop ($base) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('laporan_rop.html');

    $is_excel = $this->get_var('is_excel');
    $is_print = $this->get_var('is_print');
    if ($is_excel == 'yes') {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=laporan_pareto.xls');
      $tpl = $base->_get_tpl('laporan_rop_prn.html');

      // CSS. dadan 2006-08-31
      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd         = fopen ($filename, "r");
      $css        = fread ($fd, filesize ($filename));
      fclose ($fd);
      $tpl->assign('STYLE.CSS', $css);

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');
    } elseif ($is_print == 'yes')
      $tpl = $base->_get_tpl('laporan_rop_prn.html');

    $dp = New Dateparse;
    $tpl->defineDynamicBlock('row');
    $keyword = $this->get_var('keyword');

    $warna = array();
    $warna[1][1] = 'Hampir Habis';
    $warna[1][2] = 'rgba(253, 211, 0, .1)';
    $warna[1][3] = 'rgba(17, 17, 17, .1)';
    $warna[2][1] = 'Segera Pesan';
    $warna[2][2] = 'rgba(0, 153, 0, .1)';
    $warna[2][3] = '#333';
    $warna[3][1] = 'Terlambat';
    $warna[3][2] = 'rgba(204, 0, 0, .1)';
    $warna[3][3] = '#333';

    $addSQL = "";
    $addSQL2 = "";
    if ($keyword)
      $addSQL .= "AND LOWER(a.kode_brg || b.nama_brg) LIKE LOWER('%$keyword%')";

    if($this->get_var('tipe') !='' ){
      $addSQL .= "AND b.is_logistik = '".$this->get_var('tipe')."'";
      $addSQL2 .= "AND b.is_logistik = '".$this->get_var('tipe')."'";
    }

    $sql = "SELECT a.kode_brg, b.nama_brg, x.eoq, x.eoq_rev, a.rop,pq.name_real,pq.create_time,pq.thrid,
              a.ss, a.rop_ss, COALESCE(c.volume_sisa, 0) AS stock
            FROM mst_barang_rop_eoq a
            INNER JOIN mst_barang b ON b.kode_brg = a.kode_brg
            LEFT JOIN mst_barang_eoq x on (a.kode_brg = x.kode_brg and x.eoq is not null)
            LEFT JOIN (SELECT aa.kode_brg, SUM(CASE WHEN DATE(aa.reff_date) <= DATE(NOW()) THEN 0 ELSE (aa.vol * bb.isikecil) END) AS volume_sisa
              FROM gl_transdetail aa
              LEFT JOIN barang_satuan bb ON aa.kode_brg = bb.kode_brg AND aa.kode_satuan = bb.kode_satuan
              INNER JOIN mst_barang cc ON aa.kode_brg = cc.kode_brg
              INNER JOIN mst_kel_brg ee ON ee.kel_brg = cc.kel_brg AND ee.coa_inv = aa.coaid
              INNER JOIN mst_golongan ff ON ff.kode_golongan = cc.kode_golbrg

              WHERE DATE(aa.trans_date) <= DATE(NOW())
                AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0
                AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                AND aa.gttid IS NOT NULL AND aa.kode_gk IN (1, 2)
              GROUP BY aa.kode_brg) c ON a.kode_brg = c.kode_brg
              LEFT JOIN (SELECT pp.name_real,hh.create_time,hh.kode_brg,hh.thrid 
                          FROM history_rop hh
                          INNER JOIN person pp on hh.create_id = pp.pid
                          AND hh.thrid not in (SELECT a.thrid FROM history_rop a
              JOIN mst_barang_rop_eoq c on (a.kode_brg = c.kode_brg)
              JOIN spb_gudang_kecil_d b on (a.thrid = b.thrid and c.kode_brg = b.kode_brg and c.kode_satuan = b.kode_satuan)
              JOIN spb_gudang_besar_d e on (b.kode_spbgk_d = e.nomorpr_d)
              JOIN spb_gudang_besar f on (e.po_id = f.po_id)
              JOIN gl_transdetail g on (a.kode_brg = g.kode_brg and c.kode_satuan = g.kode_satuan and g.gttid = 5 and g.other_reff_code = f.kode_spbgb)
            
              AND a.kode_brg = hh.kode_brg and b.thrid = hh.thrid
                                  )
                          ORDER by thrid DESC) pq on (pq.kode_brg = a.kode_brg)
            WHERE 1 = 1 $addSQL


            ORDER BY b.nama_brg";
    $rs = $base->dbQuery($sql);

  //  echo "<pre>".$sql."</pre>";

    if ($rs->EOF)
      $tpl->assign('row', '<tr><td align="center" colspan="8">Data Tidak Ditemukan</td></tr>');

    $no = 1;
    while (!$rs->EOF) {
      $nilai = $rs->fields['rop_ss'] ? $rs->fields['rop_ss'] : $rs->fields['rop'];
      $result = ($rs->fields['stock'] != 0 && $nilai != 0) ? ($rs->fields['stock'] / $nilai) * 100 : 0;




      if ($result < 75) // Terlambat
        $txt_result = 3;
      elseif ($result > 75 and $result <= 100) // Segera Pesan
        $txt_result = 2;
      elseif ($result > 100 and $result < 150) // Hampir Habis
        $txt_result = 1;
      else
        $txt_result = '';




      # CEK KALO ADA PENERIMAAN dari PR ROP

        $cek_ada_penerimaan = ($rs->fields['thrid'] != '' ) ? $this->_cek_penerimaan_barang($base,$rs->fields['kode_brg'],$rs->fields['thrid']) : 0;

        $time = date('d M Y H:i:s',strtotime($rs->fields['create_time']));
        $text = '<i>Aksi terakhir oleh <b>'.$rs->fields['name_real'].' '.$time.'</b></i>';

         if($cek_ada_penerimaan > 0)
         {
            $text = '';
         }
       

        $get_current_rop = $this->get_his_rop($base,$rs->fields['kode_brg'],$_SESSION['userdata']->pid);

      $tpl->assignDynamic('row', array(
        'VNO'         => $no++,
        'VKODE_BRG'   => $rs->fields['kode_brg'],
        'VEOQ'        => ($rs->fields['eoq_rev'] != '') ? $rs->fields['eoq_rev'] : $rs->fields['eoq'],
        'VNAMA_BRG'   => $rs->fields['nama_brg'],
        'VROP'        => $rs->fields['rop'],
        'VSS'         => $rs->fields['ss'],
        'VROP_SS'     => ($rs->fields['ss'] == 0 || $rs->fields['ss'] == '' ) ? '' : $rs->fields['rop_ss'],
        'VSTOCK'      => number_format($rs->fields['stock'], 2, '.', ','),
        'VRESULT'     => $txt_result == '' ? '' : $warna[$txt_result][1],
        'VCOL'        => $txt_result == '' ? '' : $warna[$txt_result][2],
        'VCOL2'       => $txt_result == '' ? '' : $warna[$txt_result][3],
        'VDISP_INFO'  => $txt_result == '' ? 'none' : '',
        'VUSER'       => ($rs->fields['name_real']=='') ? '' : $text,
        'VADA_HIS'    => $get_current_rop,
        'VCEK_PNR'    => $cek_ada_penerimaan,
      ));

      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
    }

      $sq_tipe = "SELECT 'Logistik','t' UNION ALL
                  SELECT 'Obat/Alkes','f'";

                $rs_tipe = $base->dbquery($sq_tipe);
                $combo_tipe = $rs_tipe->getMenu2('tipe',$this->get_var('tipe'),true,false,0,'class="textboxt" id="tipe"');


    $this->_infors($base, $tpl);
    $TOT_DATA = $base->dbGetone("SELECT count(a.*) FROM history_rop a,mst_barang b 
                                where a.kode_brg = b.kode_brg 
                                $addSQL2 
                                and a.create_id='".$_SESSION['userdata']->pid."' and (a.status_pr in(0,1) or status_pr is null)");

   // echo $TOT_DATA;
    $tpl->assign(array(
      'TITLE'     => $base->getLang('Laporan ROP'),
      'VKEYWORD'  => $keyword,
      'SID'       => MYSID,
      #'vopc'     => ($TOT_DATA > 0 ) ? '1' : '0',
      'vopc'     => '1',
      'SUM_DATA_HISTORY'=>$TOT_DATA ,
      'SUM_DATA_HISTORY_TEXT'=>$TOT_DATA ,
      'COMBO_TIPE'=> $combo_tipe,
    ));

    $this->tpl = $tpl;
  } /*}}}*/  
  
  function _cek_penerimaan_barang($base,$kode_brg,$thrid)
  {
     $sql = "SELECT count(a.*) FROM history_rop a
              JOIN mst_barang_rop_eoq c on (a.kode_brg = c.kode_brg)
              JOIN spb_gudang_kecil_d b on (a.thrid = b.thrid and c.kode_brg = b.kode_brg and c.kode_satuan = b.kode_satuan)
              JOIN spb_gudang_besar_d e on (b.kode_spbgk_d = e.nomorpr_d)
              JOIN spb_gudang_besar f on (e.po_id = f.po_id)
              JOIN gl_transdetail g on (a.kode_brg = g.kode_brg and c.kode_satuan = g.kode_satuan and g.gttid = 5 and g.other_reff_code = f.kode_spbgb)
              AND a.kode_brg = '".$kode_brg."' and b.thrid = '".$thrid."'
            ";

      return $base->dbgetone($sql);
  }

  function sub_laporan_rop_old01agustus2017 ($base) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('laporan_rop.html');

    $is_excel = $this->get_var('is_excel');
    $is_print = $this->get_var('is_print');
    if ($is_excel == 'yes') {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=laporan_pareto.xls');
      $tpl = $base->_get_tpl('laporan_rop_prn.html');

      // CSS. dadan 2006-08-31
      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd         = fopen ($filename, "r");
      $css        = fread ($fd, filesize ($filename));
      fclose ($fd);
      $tpl->assign('STYLE.CSS', $css);

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');
    } elseif ($is_print == 'yes')
      $tpl = $base->_get_tpl('laporan_rop_prn.html');

    $dp = New Dateparse;
    $tpl->defineDynamicBlock('row');
    $keyword = $this->get_var('keyword');

    $warna = array();
    $warna[1][1] = 'Hampir Habis';
    $warna[1][2] = '#F1C40F';
    $warna[2][1] = 'Segera Pesan';
    $warna[2][2] = '#2ECC71';
    $warna[3][1] = 'Terlambat';
    $warna[3][2] = '#E74C3C';

    $addSQL = "";
    if ($keyword)
      $addSQL = "AND LOWER(a.kode_brg || b.nama_brg) LIKE LOWER('%$keyword%')";

    $sql = "SELECT a.kode_brg, b.nama_brg, a.eoq, a.eoq_rev, a.rop,
              a.ss, a.rop_ss, COALESCE(c.volume_sisa, 0) AS stock
            FROM mst_barang_rop_eoq a
            INNER JOIN mst_barang b ON b.kode_brg = a.kode_brg
            LEFT JOIN (SELECT aa.kode_brg, SUM(CASE WHEN DATE(aa.reff_date) <= DATE(NOW()) THEN 0 ELSE (aa.vol * bb.isikecil) END) AS volume_sisa
              FROM gl_transdetail aa
              LEFT JOIN barang_satuan bb ON aa.kode_brg = bb.kode_brg AND aa.kode_satuan = bb.kode_satuan
              INNER JOIN mst_barang cc ON aa.kode_brg = cc.kode_brg
              INNER JOIN mst_kel_brg ee ON ee.kel_brg = cc.kel_brg AND ee.coa_inv = aa.coaid
              INNER JOIN mst_golongan ff ON ff.kode_golongan = cc.kode_golbrg
              WHERE DATE(aa.trans_date) <= DATE(NOW())
                AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0
                AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                AND aa.gttid IS NOT NULL AND aa.kode_gk IN (1, 2)
              GROUP BY aa.kode_brg) c ON a.kode_brg = c.kode_brg
            WHERE 1 = 1 $addSQL
            ORDER BY b.nama_brg";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
      $tpl->assign('row', '<tr><td align="center" colspan="8">Data Tidak Ditemukan</td></tr>');

    $no = 1;
    while (!$rs->EOF) {
      $nilai = $rs->fields['rop_ss'] ? $rs->fields['rop_ss'] : $rs->fields['rop'];
      $result = ($rs->fields['stock'] != 0 && $nilai != 0) ? ($rs->fields['stock'] / $nilai) * 100 : 0;

      if ($result < 75) // Terlambat
        $txt_result = 3;
      elseif ($result <= 100) // Segera Pesan
        $txt_result = 2;
      elseif ($result < 150) // Hampir Habis
        $txt_result = 1;
      else
        $txt_result = '';

      $tpl->assignDynamic('row', array(
        'VNO'         => $no++,
        'VKODE_BRG'   => $rs->fields['kode_brg'],
        'VNAMA_BRG'   => $rs->fields['nama_brg'],
        'VROP'        => $rs->fields['rop'],
        'VSS'         => $rs->fields['ss'],
        'VROP_SS'     => $rs->fields['rop_ss'],
        'VSTOCK'      => number_format($rs->fields['stock'], 2, '.', ','),
        'VRESULT'     => $txt_result == '' ? '' : $warna[$txt_result][1],
        'VCOL'        => $txt_result == '' ? '' : $warna[$txt_result][2],
        'VDISP_INFO'  => $txt_result == '' ? 'none' : '',
      ));

      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
    }

    $this->_infors($base, $tpl);
    $tpl->assign(array(
      'TITLE'     => $base->getLang('Laporan ROP'),
      'VKEYWORD'  => $keyword,
      'SID'       => MYSID,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

    function get_his_rop($base,$kode_brg,$pid)/*{{{*/
  {

    $sql = "SELECT count(*) FROM history_rop where kode_brg = '".$kode_brg."' and create_id='".$pid."' and (status_pr in(0,1) or status_pr is null)";

    return $base->dbGetone($sql);

  }/*}}}*/

   function sub_list_keranjang_rop($base)/*{{{*/
  {
     $pid = $_SESSION['userdata']->pid;

     $tpl = $base->_get_tpl('list_keranjang_rop.html');
     $is_log = $this->get_var('is_log');

     $addsql = ($is_log!='') ? "and b.is_logistik = '".$is_log."'" : '';
     $tpl->defineDynamicBlock('row');
     $sql = "SELECT a.* FROM history_rop a
              JOIN mst_barang b on (a.kode_brg = b.kode_brg)
              AND a.periode_pesan is null 
              and (status_pr in (0,1) or status_pr is null) 
              and a.create_id = '".$pid."'
              and b.is_logistik = '".$is_log."' ";
     $rs  = $base->dbQuery($sql);
     $count_data = $rs->recordCount();

     $tpl->assign('JML',$count_data);
     $tpl->assign('IS_RELOAD',$this->get_var('is_reload','f'));
     if($rs->EOF)
     {
       $tpl->assign('row','<tr><td>Tidak ada data</td></tr>');
     }
     else
     {
       $no = 1;
       while(!$rs->EOF)
       {

         $tpl->assignDynamic('row',array( 

            'VNO'=> $no,
            'VKODE_BRG'=> $rs->fields['kode_brg'],
            'VNAMA_BRG'=> $rs->fields['nama_brg'],
            'VROP'     => $rs->fields['rop'],
            'VSS'      => $rs->fields['ss'],
            'VROP_SS'  => $rs->fields['rop_ss'],
            'VTHRID'   => $rs->fields['thrid'],   
          ));

         $tpl->parseConcatDynamic('row');
         $no++;
         $rs->moveNext();
       }
     }

     $tpl->assign('VIS_LOG',$is_log);


     $this->tpl = $tpl;


  }/*}}}*/
  
  function sub_get_insert_history_rop($base)
  {
     $kode_brg = $this->get_var('kode_brg');
     $nama_brg = $this->get_var('nama_brg');
     $rop      = $this->get_var('rop');
     $ss       = $this->get_var('ss');
     $rop_ss   = $this->get_var('rop_ss');
     $result   = $this->get_var('result');

     $data     = array();
     $data['kode_brg']    = $kode_brg;
     $data['nama_brg']    = $nama_brg;
     $data['rop']         = $rop;
     $data['ss']          = $ss;
     $data['rop_ss']      = $rop_ss;
     $data['create_id']   = $_SESSION['userdata']->pid;
     $data['create_time'] = 'now()';
     $data['keterangan']      = $result;
     # $data['periode_pesan']= $base->dbGetone("SELECT max(coalesce(periode_user,0)) FROM history_rop where create_id = '".$_SESSION['userdata']->pid."'")+1;
     $sql                 = "SELECT * FROM history_rop where 1=2";
     $rs                  = $base->dbQuery($sql);
     $insert              = $base->db->getInsertSQL($rs, $data);
     $ok                  = $base->dbquery($insert);


     if($ok)
     {
        $name_real = $base->dbGetone("SELECT name_real from person where pid = '".$_SESSION['userdata']->pid."'");
        $time = date('d M Y H:i:s',strtotime($base->dbGetone("SELECT create_time FROM history_rop order by thrid desc limit 1")));
        $text = '<i>Aksi terakhir oleh <b>'.$name_real.' '.$time.'</b></i>';
     }

     die($text);
  }
  
  function sub_ajax_new_data($base)/*{{{*/
  {
     $pid = $_SESSION['userdata']->pid;
     $sql = "SELECT count(*) FROM history_rop where periode_pesan is null and (status_pr in (0,1) or status_pr is null) and create_id = '".$pid."'";
     $rs  = $base->dbGetone($sql);


     die($rs);
  }/*}}}*/

  function sub_ajax_update_status($base)/*{{{*/
  {
      $base->db->debug = true;
     $status = $this->get_var('status');
     $id     = $this->get_var('id');

     $base->dbQuery("UPDATE history_rop SET input_pr='".$status."' where thrid='".$id."'");
  }/*}}}*/

  function sub_laporan_pemesanan_rop($base)/*{{{*/
  {
      $is_excel = $this->get_var('is_excel');
      $is_print = $this->get_var('is_print');
      if($is_excel == '1')
      { 
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=laporan_pemesanan_rop.xls');
          $tpl = $base->_get_tpl('laporan_pemesanan_rop_prn.html');

      }
      elseif($is_print ==1)
      {
          $tpl = $base->_get_tpl('laporan_pemesanan_rop_prn_2.html');
      }
      else
      {
          $tpl = $base->_get_tpl('laporan_pemesanan_rop.html');
      }
      $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
      $tgl2 = $this->get_var('tgl2',date('d-m-Y'));

      $tpl->defineDynamicBlock('row');


      $addsql = '';
      if($this->get_var('kd_brg')!='')
      {
         $addsql .= " AND a.kode_brg = '".$this->get_var('kd_brg')."'";
      }

      if($this->get_var('nm_brg')!='')
      {
         $addsql .= " AND lower(a.nama_brg) like lower('%".$this->get_var('kd_brg')."%')";
      }

      if($this->get_var('tipe')!='')
      {
         $addsql .= " AND d.is_logistik = '".$this->get_var('tipe')."'";
      }

      if($this->get_var('stat')!='')
      {
         if($this->get_var('stat')=='1')
         {
          $addsql .= " AND lower(a.keterangan) like lower('%Segera Pesan%')";
         }
         else
         {
          $addsql .= " AND lower(a.keterangan) like lower('%Terlambat%')";
         }
      }

      $sql = "SELECT a.*,b.rop,b.eoq,b.eoq_rev,b.ss,c.name_real FROM history_rop a,mst_barang_rop_eoq b,person c ,mst_barang d
              where a.kode_brg = b.kode_brg and d.kode_brg = b.kode_brg
              AND date(a.create_time) between date('".$tgl1."') and date('".$tgl2."')
              $addsql
              AND c.pid = a.create_id
              ORDER by a.create_time DESC";
      $rs  = $base->dbQuery($sql);

     // echo"<pre>".$sql."</pre>";

      $sq_tipe = "SELECT 'Logistik','t' UNION ALL
                  SELECT 'Obat/Alkes','f'";

                $rs_tipe = $base->dbquery($sq_tipe);
                $combo_tipe = $rs_tipe->getMenu2('tipe',$this->get_var('tipe'),true,false,0,'class="textboxt"');

      $sq_stat = "SELECT 'Segera Pesan','1' UNION ALL
                  SELECT 'Terlambat','2'";
                $rs_stat = $base->dbquery($sq_stat);
                $combo_stat = $rs_stat->getMenu2('stat',$this->get_var('stat'),true,false,0,'class="textboxt"');      

      $tpl->assign(array(
        'tgl1'=> $tgl1,
        'tgl2'=> $tgl2,
        'COMBO_TIPE'=> $combo_tipe,
        'COMBO_STAT'=> $combo_stat,
        'kd_brg'=> $this->get_var('kd_brg'),
        'nm_brg'=> $this->get_var('nm_brg'),
        ));
      if($rs->EOF)
      {
        $tpl->assign('row','<tr><td colspan="3">Tidak ada data</td></tr>');
      }
      else
      {
         $no = 1;
         while(!$rs->EOF)
         {
          $tpl->assignDynamic('row',array(
            'VNO'=> $no,
            'VTGL'=> date('d F Y H:i:s',strtotime($rs->fields['create_time'])),
            'VKODE_BRG'=> $rs->fields['kode_brg'],
            'VNAMA_BRG'=> $rs->fields['nama_brg'],
            'VUSER'    => $rs->fields['name_real'],
            'VROP'     => $rs->fields['rop'],
            'VSS'     => $rs->fields['ss'],
            'VEOQ'     => ($rs->fields['eoq_rev'] != '') ? $rs->fields['eoq_rev'] : $rs->fields['eoq'],
            'VKETERANGAN'=> $rs->fields['keterangan'],

            ));
          $tpl->parseConcatDynamic('row');
          $no++;
          $rs->moveNext();
         }
      }



      $this->tpl = $tpl;
  }/*}}}*/

   function sub_list_barang_segera_pesan($base)/*{{{*/
  { 

       $sql = "SELECT count(*)
            FROM mst_barang_rop_eoq a
            INNER JOIN mst_barang b ON b.kode_brg = a.kode_brg
            LEFT JOIN (SELECT aa.kode_brg, SUM(CASE WHEN DATE(aa.reff_date) <= DATE(NOW()) THEN 0 ELSE (aa.vol * bb.isikecil) END) AS volume_sisa
              FROM gl_transdetail aa
              LEFT JOIN barang_satuan bb ON aa.kode_brg = bb.kode_brg AND aa.kode_satuan = bb.kode_satuan
              INNER JOIN mst_barang cc ON aa.kode_brg = cc.kode_brg
              INNER JOIN mst_kel_brg ee ON ee.kel_brg = cc.kel_brg AND ee.coa_inv = aa.coaid
              INNER JOIN mst_golongan ff ON ff.kode_golongan = cc.kode_golbrg
              WHERE DATE(aa.trans_date) <= DATE(NOW())
                AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0
                AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                AND aa.gttid IS NOT NULL AND aa.kode_gk IN (1, 2)
              GROUP BY aa.kode_brg) c ON a.kode_brg = c.kode_brg
              LEFT JOIN (SELECT pp.name_real,hh.create_time,hh.kode_brg,hh.thrid FROM history_rop hh
                          INNER JOIN person pp on hh.create_id = pp.pid
                          ORDER by thrid DESC) pq on (pq.kode_brg = a.kode_brg)
            WHERE 1 = 1
            AND (CASE WHEN a.rop_ss > 0 OR a.rop > 0 THEN (COALESCE(c.volume_sisa, 0) / (CASE WHEN a.rop_ss > 0 THEN a.rop_ss ELSE (CASE WHEN a.rop > 0 THEN a.rop ELSE 0 END)END) * 100)END) > 75 and (CASE WHEN a.rop_ss > 0 OR a.rop > 0 THEN (COALESCE(c.volume_sisa, 0) / (CASE WHEN a.rop_ss > 0 THEN a.rop_ss ELSE (CASE WHEN a.rop > 0 THEN a.rop ELSE 0 END)END) * 100)END) < 100 
            
      

             ";
    $rs = $base->dbgetOne($sql);



    die($rs);
        
  }/*}}}*/
 

  function sub_hapus_keranjang($base)/*{{{*/
  {
     $thrid = $this->get_var('bpayid');

     $base->dbQuery("DELETE FROM history_rop where thrid in ($thrid)");
  }/*}}}*/

  function sub_lap_cancel_resep($base)/*{{{*/
  {
    if($this->S['userdata']->pid == 1) $base->db->debug = true;
    $tpl=$base->_get_tpl('lap_cancel_resep.html');
        $is_excel = $this->get_var('is_excel');
        $du = $this->get_var('du');
    if($is_excel=='yes') {
      $vnone = 'none';
      
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=lap_cancel_resep.'.xls);
      $tpl=$base->_get_tpl('lap_cancel_resep_xls.html');
      
    }
        $tpl->defineDynamicBlock('row');
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
        $is_status = $this->get_var('is_status','');
        
        //add icep
        $addSQL = "";
        if($du=='d'){
            $chk1 = '';
            $chk2 = 'checked';
            $chk3 = '';
            $addSQL .= "AND a.du='d'";
        }else if ($du=='u'){
            $chk1 = '';
            $chk2 = '';
            $chk3 = 'checked';
            $addSQL .= "AND a.du='u'";
        }else if ($du=='all'){
            $chk1 = 'checked';
            $chk2 = '';
            $chk3 = '';
            $addSQL .= "";
        }else{
            $chk1 = 'checked';
            $chk2 = '';
            $chk3 = '';
            $addSQL .= "";
        }
        
        $statusSQL = "";
        if($is_status != ""){
            $statusSQL .= " AND a.asal_pasien = '".$is_status."' ";
        }else {
            $statusSQL .= "";   
        }
        //end icep
    $sql = "SELECT a.no_resep,a.create_id,a.nama_pasien,a.norm,a.asal_pasien,date(a.tanggal) as tanggal,a.kode_trans,a.status_pasien,a.kode_dr,a.du
                FROM transaksi_backup a  
                WHERE  date(a.tanggal) BETWEEN '".$tgl1."' AND '".$tgl2."' ".$statusSQL." ".$addSQL."";
        //echo "<pre>$sql</pre>";
        $rs = $base->dbquery($sql);
        if($rs->EOF) $tpl->assign('row',$base->getLang('<tr><td colspan=13>Data Tidak Ada</td></tr>'));
    else {  
  
            $i = 1;
            while(!$rs->EOF){
                $dokter = $rs->fields['kode_dr'];
                $user = $base->dbgetone("SELECT name_real FROM person WHERE pid =".$rs->fields['create_id']);
                
                //add icep 210613
                if(trim($rs->fields['du'])=='u'){
                    $vket = $base->getLang('Edit');
                }else if(trim($rs->fields['du'])=='d') {
                    $vket = $base->getLang('Delete');
                }else{
                    $vket = '';
                }   
                //end add icep
                
                $tpl->assignDynamic('row', array(
          'NO'            =>  $i++,
          'MRN'           =>  $this->get_medical_record_id($rs->fields['norm']),
                    'DOCTOR'              =>  $this->_get_doctor_name($base,$rs->fields['kode_dr']),
          'NAME'            =>  $rs->fields['nama_pasien'],
                    'vresep'              =>  $rs->fields['no_resep'],
          'vtanggal_delete'   =>  $rs->fields['tanggal'], 
          'vstatus_pasien'      =>  $rs->fields['status_pasien'],
                    'vasal_pasien'        =>  $rs->fields['asal_pasien'],
          'WARD'            =>  $rs->fields['name_formal'],
          'DESC'            =>  $rs->fields['cancel_reason'],
          'vuser_delete'        =>  $user,
                    'vkode_trans'         =>  $rs->fields['kode_trans'],
                    'vket'                =>  $vket,//add icep 21-0613
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
            }
        }
        
        $sql ="SELECT 'Rawat Jalan' as val, 'Rawat Jalan' as id UNION
               SELECT 'Rawat Inap' as val, 'Rawat Inap' as id UNION
               SELECT 'OTC' as val, 'OTC' as id";
        $rs_cb =$base->dbquery($sql);
        $cbstatus = $rs_cb->getmenu2('is_status',$is_status,true,false,0,'class="textbox" id="is_status" ');
    $tpl->assign(array(
      
      'SAVE_TO_EXCEL' =>  $save_to_excel,
      'TIPE'      =>  $tipe,
            'tgl1'          =>  $tgl1,
            'tgl2'          =>  $tgl2,
            'RESEP'         =>  $base->getLang('Resep'),
            'Tanggal_delete'=>  $base->getLang('Tanggal Delete'),
            'status_pasien' =>  $base->getLang('Status Pasien'),
            'SID'     =>  MYSID,
            //add icep 210613
            'ket'           => $base->getLang('Keterangan'), 
            'chk_1'         =>  $chk1,
            'chk_2'         =>  $chk2,
            'chk_3'         =>  $chk3,
            'CBSTATUS'      => $cbstatus,
        ));
        
    $this->tpl=$tpl;
  }/*{{{*/

  function sub_print_report_penerimaan_diskon ($base) /*{{{*/
  {
//     if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;


    $tpl  = $base->_get_tpl('print_report_penerimaan_diskon.html');

      if ($this->get_var('xls')=='t')
        {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; '.'filename=report_penerimaan'.date('d F Y').'.xls');
                $tpl->defineDynamicBlock('row');
                $tpl->assign('XLSHIDE','');
                $this->no_format_money= true;
        }

    $tpl->defineDynamicBlock('row');
    $is_log      = $this->get_var('is_log');
    $kate_brg      = $this->get_var('kate_brg');
    $kate_log      = $this->get_var('kate_log');
    $type_report = $this->get_var('type_report');
    $coid        = $this->get_var('coid');
    $kode_brg    = $this->get_var('kode_brg');
    $nama_brg    = $this->get_var('nama_brg');
    $kode_supp   = $this->get_var('kode_supp');
    $kode_principal = $this->get_var('kode_principal');
    $is_bonus    = $this->get_var('is_bonus');
    $tgl1        = date('d F Y', strtotime($this->get_var('tgl1')));
    $tgl2        = date('d F Y', strtotime($this->get_var('tgl2')));
    $tgl_sql1    = date('d-m-Y', strtotime($this->get_var('tgl1')));
    $tgl_sql2    = date('d-m-Y', strtotime($this->get_var('tgl2')));

    $tpl->assign('XLSLINK', $_SERVER['REQUEST_URI'].'&xls=t');


    if ($is_log == 't')
    {
      $add_judul = "Logistik";
      $addJOIN   = " AND gol.is_log='t'";
      $kel_brg   = $kate_log;
    }
    else if ($is_log == 'f')
    {
      $add_judul = "Obat/Alkes";
      $addJOIN   = " AND (gol.is_log='f' OR gol.is_log IS NULL)";
      $kel_brg   = $kate_brg;
    }
    else
    {
      $add_judul = "";
      $addJOIN   ="";
      $kel_brg   = "";
    }

    if ($type_report == '2')
    {
      $addSQL = " AND a.coid=$coid";
      $tpl->assign('NONBARANG',"");
      $tpl->assign('BARANG',"style='display:none;'");
    }
    else if ($type_report == '3')
    {
      $addSQL = " AND pp.kode_pabrik='{$kode_principal}'";
      $tpl->assign('NONBARANG',"");
      $tpl->assign('BARANG',"style='display:none;'");
    }
    else if ($type_report == '4')
    {
      $addSQL = " AND a.kode_brg='{$kode_brg}'";
      $tpl->assign('BARANG',"");
      $tpl->assign('NONBARANG',"style='display:none;'");
    }
    else
    {
      $addSQL = "";
      $tpl->assign('NONBARANG',"");
      $tpl->assign('BARANG',"style='display:none;'");
    }

    #erfin
    if ($is_bonus == '1')
    {
      $addSQL .= " AND a.gttid_sub_type ilike lower('%bonus%') ";
      $add_judul .= " Bonus";
    }

    if ($kel_brg != '')
    {
      $addSQL .= " AND b.kel_brg='$kel_brg' ";
    }

    $tpl->assign(array(
      'JUDUL'           => $base->getLang("Laporan Penerimaan Barang ".$add_judul),
      'Tanggal Laporan' => $base->getLang("Tanggal Laporan"),
      'VTGL'            => $tgl1." - ".$tgl2,
      'SUBTOTAL'        => $base->getLang("SUBTOTAL"),
      'Tanggal Terima'  => $base->getLang('Tanggal Terima'),
      'GRAND TOTAL'     => $base->getLang('GRAND TOTAL'),
      'TANGGAL TERIMA'  => $base->getLang('TANGGAL TERIMA'),
      'SUPPLIER'        => $base->getLang('SUPPLIER'),
      'VSUPP'           => "",
      'VGRN'            => "",
      'VTGL_TERIMA'     => "",
      'VSATUAN'         => "",
      'VNAMA_ITEM'      => "",
      'VJML'            => "",
      'VHARGA'          => "",
      'VAFTER_DISC'     => "",
      'VSUBTOTAL'       => "",
      'VSUB_TOTAL'      => "",
      'VPPN'            => "",
      'VTOTAL'          => "",
      // 'VTSUBTOTAL'      => "",
      // 'VTPPN'           => "",
      // 'VTONGKIR'        => "",
      // 'VTDISKON'        => "",
    ));

    $sql = "SELECT a.debet, a.debet_curr,a.other_subtotal as diskon_final,
                 a.other_code AS no_faktur, a.reff_code AS kode_terima, a.gcid,
                 a.trans_date AS tgl_terima, a.other_date AS tgl_faktur, glt.reff_date AS tgl_jatuh_tempo,
                 glt.other_data AS materai, glt.other_value AS ppn_rp, c.nama_supp, d.name_real,
                 glt.description, a.gcid, a.curr_rate, a.gttid_sub_type, e.is_consignee, pp.nama_pabrik,
                 glt.other_data2 AS ongkir,a.other_value as disc_rp,((a.debet/1.1)+(a.other_value * a.vol))/a.vol as harga_beli,a.vol as terima
                 ,(((a.debet/1.1)+(a.other_value * a.vol))/a.vol*a.vol)-(a.other_value*a.vol) as hitung_ppn,a.ppn_persen_barang as ptkp
           FROM gl_transdetail a
                 LEFT JOIN mst_supplier c ON (a.coid = c.coid)
                 INNER JOIN spb_gudang_besar spb ON (spb.kode_spbgb = a.other_reff_code)
                 INNER JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id AND spbd.kode_brg=a.kode_brg)
                 LEFT JOIN gl_trans glt ON (a.gltid = glt.gltid)
                 INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                 INNER JOIN mst_golongan gol ON (gol.kode_golongan=b.kode_golbrg {$addJOIN})
                 INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg)
                 INNER JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
                 LEFT JOIN mst_pabrik pp ON(pp.kode_pabrik=b.kode_pabrik)
           WHERE a.gttid = 5 AND a.kode_brg NOTNULL AND a.kode_gk NOTNULL AND
                 a.vol NOTNULL AND a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol>0 AND
                 DATE(a.trans_date) BETWEEN DATE('".$tgl_sql1."') AND DATE('".$tgl_sql2."') {$addSQL}
           GROUP BY a.debet, a.debet_curr,a.other_subtotal, a.other_code, a.reff_code, a.gcid, a.trans_date, a.other_date,
                 glt.reff_date, glt.other_data, glt.other_value, c.nama_supp, d.name_real, glt.description,
                 a.gcid, a.curr_rate, a.gttid_sub_type, e.is_consignee, pp.nama_pabrik, glt.other_data2,
                 a.other_value, b.nama_brg,b.harga_dasar,a.vol,a.ppn_persen_barang,spbd.harga_satuan
           ORDER BY a.trans_date, a.reff_code, b.nama_brg";
    $rs = $base->dbQuery($sql);

    if ($type_report == '3')
      $tpl->assign('VPRINCIPAL',"<br /> Principal : ".$rs->fields['nama_pabrik']);
    else
      $tpl->assign('VPRINCIPAL','');

    //print report berdasarkan supplier & mix
    $kode        = "";
    $first       = true;
    $vtsubtotal = $vtppn = $vtongkir = $vtdiskon = $grand_total = $vtdiskon_final = $vtmaterai = $grand_total_net = 0;

    if ($rs->EOF)
      $tpl->assign('row','<tr><td colspan="6">Data Tidak Ditemukan</td></tr>');

    while((!$rs->EOF) AND (($type_report=='1')OR($type_report=='2')OR($type_report=='3')))
    {

      if($kode!=$rs->fields['kode_terima'])
      {
          if(!$first)
          {
              // $total       = $subtotal + $ppn + $ongkir;
              $total       = $subtotal - $discount + $ppn;
              $vtsubtotal = $vtsubtotal + $subtotal;
              $vtppn = $vtppn + $ppn;
              $vtongkir = $vtongkir + $ongkir;
              $vtdiskon = $vtdiskon + $discount;
              $vtdiskon_final = $vtdiskon_final + $diskon_final;
              $vtmaterai = $vtmaterai + $materai;
              $total_net = ($total + $ongkir + $materai) - $diskon_final;
              $grand_total_net = $grand_total_net + $total_net;

              $tpl->assignDynamic('row',array('VTOTAL'=>($this->get_var('xls')=='t') ? number_format($total,2,',','') : number_format($total,2,',','.')));
              $tpl->assignDynamic('row',array('VTOTAL_NET'=>($this->get_var('xls')=='t') ? number_format($total_net,2,',','') : number_format($total_net,2,',','.')));
              $tpl->parseConcatDynamic('row');

          }
          $tpl->assignDynamic('row', array(
          'VNAMA_SUPP'       => $rs->fields['nama_supp'],
          'VNOINV'       => $rs->fields['no_faktur'],
          'VGRN'        => $rs->fields['kode_terima'],
          'VTGL_TERIMA' => date('d F Y',strtotime($rs->fields['tgl_terima'])),
          ));

          $total    = 0;
          $subtotal = 0;
          $discount = 0;
	  $ppn = 0;
	  $grand_total = 0;
      }


      $ongkir   = $rs->fields['ongkir'];
      $subtotal = $subtotal + ($rs->fields['harga_beli']*$rs->fields['terima']);
      $diskon_final   = $rs->fields['diskon_final'];
      $materai   = $rs->fields['materai'];
      $discount = $discount + ($rs->fields['disc_rp']*$rs->fields['terima']);
      // $ppn      = $rs->fields['ppn_rp'];
      $ppn      = $ppn + $rs->fields['hitung_ppn']*($rs->fields['ptkp']/100);


      $tpl->assignDynamic('row',array(
            'VSUBTOT'  => ($this->get_var('xls')=='t') ? number_format($subtotal,2,',','') : number_format($subtotal,2,',','.'),
            'VPPN'     => ($this->get_var('xls')=='t') ? number_format($ppn,2,',','') : number_format($ppn,2,',','.'),
            'VONGKIR'     => ($this->get_var('xls')=='t') ? number_format($ongkir,2,',','') : number_format($ongkir,2,',','.'),
            'VDISKON'     => ($this->get_var('xls')=='t') ? number_format($discount,2,',','') : number_format($discount,2,',','.'),
            'VDISKON_FINAL'     => ($this->get_var('xls')=='t') ? number_format($diskon_final,2,',','') : number_format($diskon_final,2,',','.'),
            'VMATERAI'     => ($this->get_var('xls')=='t') ? number_format($materai,2,',','') : number_format($materai,2,',','.'),

      ));

      $kode  = $rs->fields['kode_terima'];
      $first = false;

      $rs->movenext();

      if($rs->EOF)
      {
          // $total        = $subtotal + $ppn + $ongkir;
          $total          = $subtotal - $discount + $ppn;
//          $grand_total    = $grand_total + $total;
          $vtppn          = $vtppn + $ppn;
          $vtsubtotal     = $vtsubtotal + $subtotal;
          $vtongkir       = $vtongkir + $ongkir;
	  $vtdiskon       = $vtdiskon + $discount;
	  $grand_total    = $vtsubtotal + $vtppn  - $vtdiskon;
          $vtdiskon_final = $vtdiskon_final + $diskon_final;
          $vtmaterai       = $vtmaterai + $materai;
          $total_net = ($total + $ongkir + $materai) - $diskon_final;
          $grand_total_net = $grand_total_net + $total_net;

          $tpl->assignDynamic('row',array(
            'VTOTAL'    => ($this->get_var('xls')=='t') ? number_format($total,2,',','') : number_format($total,2,',','.'),
            'VSUBTOT'   => ($this->get_var('xls')=='t') ? number_format($subtotal,2,',','') : number_format($subtotal,2,',','.'),
            'VPPN'      => ($this->get_var('xls')=='t') ? number_format($ppn,2,',','') : number_format($ppn,2,',','.'),
            'VONGKIR'   => ($this->get_var('xls')=='t') ? number_format($ongkir,2,',','') : number_format($ongkir,2,',','.'),
            'VDISKON'   => ($this->get_var('xls')=='t') ? number_format($discount,2,',','') : number_format($discount,2,',','.'),
            'VDISKON_FINAL'   => ($this->get_var('xls')=='t') ? number_format($diskon_final,2,',','') : number_format($diskon_final,2,',','.'),
            'VMATERAI'   => ($this->get_var('xls')=='t') ? number_format($materai,2,',','') : number_format($materai,2,',','.'),
            'VTOTAL_NET'    =>($this->get_var('xls')=='t') ? number_format($total_net,2,',','') : number_format($total_net,2,',','.'),

            ));
          $tpl->parseConcatDynamic('row');
      }
    }

    $tpl->assign(array(
      'VGRAND_TOT1' => ($this->get_var('xls')=='t') ? number_format($grand_total,2,',','') : number_format($grand_total,2,',','.'),
      'VTSUBTOTAL'  => ($this->get_var('xls')=='t') ? number_format($vtsubtotal,2,',','') : number_format($vtsubtotal,2,',','.'),
      'VTPPN'       => ($this->get_var('xls')=='t') ? number_format($vtppn,2,',','') : number_format($vtppn,2,',','.'),
      'VTONGKIR'       => ($this->get_var('xls')=='t') ? number_format($vtongkir,2,',','') : number_format($vtongkir,2,',','.'),
      'VTDISKON'       => ($this->get_var('xls')=='t') ? number_format($vtdiskon,2,',','') : number_format($vtdiskon,2,',','.'),
      'VTDISKON_FINAL' => ($this->get_var('xls')=='t') ? number_format($vtdiskon_final,2,',','') : number_format($vtdiskon_final,2,',','.'),
      'VTMATERAI'       => ($this->get_var('xls')=='t') ? number_format($vtmaterai,2,',','') : number_format($vtmaterai,2,',','.'),
      'VGRAND_TOT_NET'       => ($this->get_var('xls')=='t') ? number_format($grand_total_net,2,',','') : number_format($grand_total_net,2,',','.'),
    ));

    $this->tpl = $tpl;
  } /*}}}*/


}


?>
