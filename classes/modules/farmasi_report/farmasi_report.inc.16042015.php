<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2009-01-07 12:59:48 PM
**/  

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
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
      }
      $tpl->assign('VTOTALPRICE',($excel=='t')? $totalprice : number_format($totalprice,2,',','.'));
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
  
  
  function sub_print_report_penerimaan_rekap($base)/*{{{*/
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
    #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    $tpl = $base->_get_tpl('farmasi_report_slowfast.html');

    $this->tpl = $tpl;

    $mode = $this->get_var('mode');
    $cari = $this->get_var('search');
    $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    $exp_tgl = $this->get_var('exp_tgl',date('d-m-Y'));
    $tgl1ori = $this->get_var('tgl1');
    $tgl2ori = $this->get_var('tgl2');
    $brg = $this->get_var('brg');
    $kode_gk = $this->get_var('kode_gk', $_SESSION['userdata']->ruang);
    $kel_brg = $this->get_var('kel_brg');
    $brg = $this->get_var('brg');
    $jenis_report = $this->get_var('jenis_report');
    $jenis_trans = $this->get_var('jenis_trans');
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

    $sql = "SELECT 'Fast Moving', 'fast' UNION ALL SELECT 'Slow Moving','slow'";
    $rsrep = $base->dbquery($sql);
    $sql = "SELECT 'Penjualan ke pasien','sales' UNION ALL SELECT 'Pembelian dari suplier','purchase'";
    $rstr = $base->dbquery($sql);


    if ($this->get_var('xls') != 'yes')
    {
        $fungsi =  $base->getLang('Fungsi');
    }

    $title = 'Slow / Fast Moving Report';
    if ($jenis_report == 'fast') $title = 'Fast Moving Report';
    elseif ($jenis_report == 'slow') $title = 'Slow Moving Report';

    if ($jenis_trans == 'sales') $title .= ' , Sales';
    elseif ($jenis_trans == 'purchase') $title .= ' , Purchasing';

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
          'combo_report'    => $rsrep->getMenu2('jenis_report',$jenis_report,false,false,0,"class='textbox'"),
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
    if ($kode_gk != '-1' && $kode_gk !='0')
    {
        $addJOIN = " INNER JOIN mst_otoritas_d e ON (a.kode_gk=e.kode_otoritas_d)";
        $addsql = " AND a.kode_gk=$kode_gk ";
        $addField = ", a.kode_gk ";
        $addField2= ", e.otoritas_d AS ruanngan ";
    }
    else
    {
        $addJOIN = "";
        $addsql = "";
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
      $addsql2 = 'ORDER BY qty';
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
      /*  
      $sql = "
                 SELECT a.kode_brg,b.nama_brg,b.kode_satuan,c.golongan, e.otoritas_d AS ruangan,
                      SUM(CASE WHEN (a.gttid=10 AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND a.vol < 0) THEN 
                            (a.vol*d.isikecil*-1) ELSE 0 END) AS qty, 
                      SUM(a.vol*d.isikecil) AS stok
                  FROM gl_transdetail a
                  INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
                  INNER JOIN mst_golongan c ON (b.kode_golbrg=c.kode_golongan) 
                  INNER JOIN barang_satuan d ON (a.kode_satuan=d.kode_satuan AND a.kode_brg=d.kode_brg) 
                  INNER JOIN mst_otoritas_d e ON (a.kode_gk=e.kode_otoritas_d) 
                  WHERE  a.kode_brg IS NOT NULL 
                        AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
                        AND a.kode_satuan IS NOT NULL AND a.reff_date NOTNULL
                        $addsql 
						AND a.kode_brg<>'OBT00000' AND a.gttid<>6
                        AND (SUBSTRING(a.log_data,1,7)<>'HD_ADM:' OR a.log_data ISNULL) --- hide Hack data akibat retur
                  GROUP BY a.kode_brg,b.nama_brg,b.kode_satuan,c.golongan, e.otoritas_d--, a.reff_date, a.other_text
                  $addsql2
                  LIMIT $limit_data OFFSET 0 
              ";
      */
      $sql="SELECT a.kode_brg,b.nama_brg,b.kode_satuan,c.golongan, a.qty, a.stok $addField2
            FROM (SELECT 
            	         SUM(CASE WHEN (a.gttid=10 AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND a.vol < 0) THEN 
                         (a.vol*d.isikecil*-1) ELSE 0 END) AS qty, 
                         SUM(a.vol*d.isikecil) AS stok, a.kode_brg $addField
                  FROM gl_transdetail a
            	  INNER JOIN barang_satuan d ON (a.kode_satuan=d.kode_satuan AND a.kode_brg=d.kode_brg) 
                  WHERE  a.kode_brg IS NOT NULL 
                        AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
                        AND a.kode_satuan IS NOT NULL AND a.reff_date NOTNULL
                        AND a.kode_brg<>'OBT00000' AND a.gttid<>6
                        $addsql
                        AND (SUBSTRING(a.log_data,1,7)<>'HD_ADM:' OR a.log_data ISNULL) --- hide Hack data akibat retur
                  GROUP BY a.kode_brg $addField) a
            INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg {$addsql_kat})
            INNER JOIN mst_golongan c ON (b.kode_golbrg=c.kode_golongan {$addJoin_gol}) 
            $addJOIN 
            $addsql2
            LIMIT $limit_data OFFSET 0";
           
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
    else
    {
      $sql = 'select 1 where 1=2';
    }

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
        'VBATCH'    => $rs->fields['other_text']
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
      #$base->db->debug = true;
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
            'TITLE'           => $base->getLang('Report Dead Stock'),
            'Tanggal Awal'    => $base->getLang('Tanggal Awal'),
            'Tanggal Akhir'   => $base->getLang('Tanggal Akhir'),
            'Ruangan'         => $base->getLang('Ruangan'),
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
}
?>
