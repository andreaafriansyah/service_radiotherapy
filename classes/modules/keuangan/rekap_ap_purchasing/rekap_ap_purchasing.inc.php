<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki
 * last modified: 2010-02-11 04:03:56 PM
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class rekap_ap_purchasing extends keuangan
{

  //parameter 'base' is a caller class that extends base class
  function rekap_ap_purchasing(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("keuangan: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("keuangan: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/keuangan_flow.png');
    $this->info_rs($base,$tpl);

    $this->tpl =& $tpl;
	}/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
	 *  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controller($base)/*{{{*/
	{
		//print('kontroller bapak : '.$_SERVER['REQUEST_URI'].'<br>');
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
			else
		{
		  if ($this->get_var('type') == 'accounting')
			return $this->sub_view_acc_flow($base);
		  else //default
			return $this->sub_view_flow($base);
		}
	}/*}}}*/
  
  function sub_rekap_ap_purchasing($base)/*{{{*/
  {
	$excel = $this->get_var('excel');	  
    $tpl = $base->_get_tpl("rekap_ap_purchasing.html");
//	if($this->S['userdata']->pid==1)$base->db->debug=true;
	if($excel == 'yes')
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_ap_purchasing.'.xls);			
		$filename = $base->kcfg['basedir']."/images/style.css";
		$fd 			= fopen ($filename, "r");
		$css 			= fread ($fd, filesize ($filename));
		fclose ($fd);			
		$tpl->assign('STYLE.CSS'	, $css);
	}
	
	$tpl->defineDynamicBlock('form');
	$tpl->defineDynamicBlock('row');
	
	$mydate1 = $this->get_var('mydate1', '01-'.date('m-Y'));
	$mydate2 = $this->get_var('mydate2', date('d-m-Y'));
	$act = $this->get_var('act');
	$coid = $this->get_var('coid');
	$coaid = $this->get_var('coaid');

	$header_print = $this->temp_kop_surat($base);
        $header_excel = $this->temp_kop_excel($base);
        $tpl->assign(array(
                'header_print' => ($excel != 'yes') ? $header_print : '',
                'header_excel' => ($excel == 'yes') ? $header_excel : '',
                'TITLE' => 'Rekap Hutang Pembelian',
		'SHOW_EXCEL' => ($excel != 'yes') ? 'none' : '',
                'PERIODE' => 'Periode : '.date('d-m-Y',strtotime($mydate1)). 's/d' . date('d-m-Y',strtotime($mydate2)),
		'STYLE_DATA_EXCEL' => "font-family: 'Tw Cen MT', sans-serif; font-size:8pt;",
        ));

	$sql_supp = "SELECT nama_supp, coid FROM mst_supplier ORDER BY UPPER(nama_supp)";
    $rs_supp = $base->dbQuery($sql_supp);
	$cb_supp = $rs_supp->GetMenu2('coid', $coid, true, false, 0, "class='textbox' id='coid'");

	$sql_coa = "SELECT b.coaname, b.coaid FROM setup_coa_supplier a,gl_coa b WHERE a.coaid=b.coaid ";
	$rs_coa = $base->dbQuery($sql_coa);
        $cb_coa = $rs_coa->GetMenu2('coaid', $coaid, true, false, 0, "class='textbox' id='coaid'");
		
	$tpl->assign(array(					
		'TITLE'			=> strtoupper($base->getlang('Rekap Hutang Pembelian')),
		'Periode' 		=> $base->getlang('Periode'),
		'MYDATE1' 		=> $mydate1,
		'MYDATE2' 		=> $mydate2,
		'Perusahaan' 	=> $base->getlang('Supplier'),
		'PENERIMAAN' 	=> $base->getlang('PENERIMAAN'),
		'BELUMDIAKUI' 	=> $base->getlang('BELUM').'<br>'.$base->getlang('DIAKUI'),
		'DIAKUI' 		=> $base->getlang('DIAKUI'),
		'PPN' 			=> $base->getlang('PPN'),
		'PPV' 			=> $base->getlang('PRICE').'<br>'.$base->getlang('VARIANCE'),
		'DISKON' 		=> $base->getlang('DISKON'),
		'RETUR' 		=> $base->getlang('RETUR'),
		'OTHER' 		=> $base->getlang('OTHER'),
		'TOTAL' 		=> $base->getlang('TOTAL'),
		'PAYMENT' 		=> $base->getlang('DIBAYAR'),
		'NOTPAID' 		=> $base->getlang('BELUM').'<br>'.$base->getlang('DIBAYAR'),
		'CB_SUPP'       => $cb_supp,
		'CB_COA'	=> $cb_coa,
	));
	
   	$totpenerimaan		= 0;
   	$totbelum_diakui	= 0;
   	$totdiakui			= 0;
   	$totppn				= 0;
   	$totppv				= 0;
   	$totdiskon			= 0;
   	$totretur			= 0;
   	$totother_cost		= 0;
   	$tottotal			= 0;
   	$totdibayar			= 0;
   	$totbelumdibayar	= 0;
	
	if($act=='src')
	{
		if($excel == 'yes')
		{
			$tpl->assign('form','');
		}
		
		$tgl1 = explode('-',$mydate1);
		$tgl2 = explode('-',$mydate2);
		
		$tgl1 = $tgl1[2].'-'.$tgl1[1].'-'.$tgl1[0];
		$tgl2 = $tgl2[2].'-'.$tgl2[1].'-'.$tgl2[0];

		if ($coid != "") $suppx = "AND b.coid = ".$coid;

		if ($coaid != "") $add_coa = "AND b.coaid_ap = ".$coaid;
		
		$sql = "select a.coid,
					   b.nama_supp,
					   SUM(CASE WHEN a.gttid = 5 AND a.gttid_type = 1 THEN a.debet ELSE 0 END) as penerimaan,
					   SUM(CASE WHEN a.gttid = 6 AND a.gttid_type = 1 THEN a.debet ELSE 0 END) as diakui,
					   SUM(CASE WHEN a.gttid = 6 AND a.gttid_type = 3 THEN a.debet ELSE 0 END) as ppn,
					   SUM(CASE WHEN a.gttid = 6 AND a.gttid_type = 7 THEN a.credit ELSE 0 END) as ppv,
					   SUM(CASE WHEN a.gttid = 6 AND a.gttid_type = 2 THEN a.credit ELSE 0 END) as diskon,
					   SUM(CASE WHEN a.gttid = 6 AND a.gttid_type = 20 THEN a.credit ELSE 0 END) as retur,
					   SUM(CASE WHEN a.gttid = 6 AND a.gttid_type = 4 THEN a.debet ELSE 0 END) as other_cost,
					   SUM(CASE WHEN a.gttid = 6 AND a.gttid_type = 6 THEN a.credit ELSE 0 END) as total,
					   SUM(CASE WHEN a.gttid = 28 AND a.gttid_type = 1 THEN a.debet ELSE 0 END) as dibayar
				FROM gl_transdetail a, mst_supplier b
				WHERE DATE(a.trans_date) BETWEEN '".$tgl1."' AND '".$tgl2."'
					  AND a.gttid IN (5,6,28)
					  AND a.coid = b.coid $suppx $add_coa
				GROUP BY a.coid, b.nama_supp
				ORDER BY b.nama_supp;";		
		//echo '<pre>'.$sql.'</pre>';
		$rs = $base->dbquery($sql);
		
		$no = 1;
		
		if($rs->EOF)
			$tpl->assign('row','');
		
		while(!$rs->EOF)
		{
			
			$belumdiakui 	= $rs->fields['penerimaan'] - $rs->fields['diakui'];
			$belumdibayar 	= $rs->fields['total'] - $rs->fields['dibayar'];
			
			$tpl->assignDynamic('row',array(
				'VNo' 			=> $no++,
				'VPerusahaan'	=> $rs->fields['nama_supp'],
				'VPENERIMAAN'	=> ($excel == 'yes') ? round($rs->fields['penerimaan']) 	: $this->format_money($base,$rs->fields['penerimaan']),
				'VBELUMDIAKUI'	=> ($excel == 'yes') ? round($belumdiakui)				 	: $this->format_money($base,$belumdiakui),
				'VDIAKUI'		=> ($excel == 'yes') ? round($rs->fields['diakui']) 		: $this->format_money($base,$rs->fields['diakui']),
				'VPPN'			=> ($excel == 'yes') ? round($rs->fields['ppn']) 			: $this->format_money($base,$rs->fields['ppn']),
				'VPPV'			=> ($excel == 'yes') ? round($rs->fields['ppv']) 			: $this->format_money($base,$rs->fields['ppv']),
				'VDISKON'		=> ($excel == 'yes') ? round($rs->fields['diskon']) 		: $this->format_money($base,$rs->fields['diskon']),
				'VRETUR'		=> ($excel == 'yes') ? round($rs->fields['retur']) 		: $this->format_money($base,$rs->fields['retur']),
				'VOTHER'		=> ($excel == 'yes') ? round($rs->fields['other_cost']) 	: $this->format_money($base,$rs->fields['other_cost']),
				'VTOTAL'		=> ($excel == 'yes') ? round($rs->fields['total']) 		: $this->format_money($base,$rs->fields['total']),
				'VPAYMENT'		=> ($excel == 'yes') ? round($rs->fields['dibayar']) 		: $this->format_money($base,$rs->fields['dibayar']),
				'VNOTPAID'		=> ($excel == 'yes') ? round($belumdibayar)		 		: $this->format_money($base,$belumdibayar),
			));
			$tpl->parseConcatDynamic('row');
			
			$totpenerimaan		+= $rs->fields['penerimaan'];
			$totbelum_diakui	+= $belumdiakui;
			$totdiakui			+= $rs->fields['diakui'];
			$totppn				+= $rs->fields['ppn'];
			$totppv				+= $rs->fields['ppv'];
			$totdiskon			+= $rs->fields['diskon'];
			$totretur			+= $rs->fields['retur'];
			$totother_cost		+= $rs->fields['other_cost'];
			$tottotal			+= $rs->fields['total'];
			$totdibayar			+= $rs->fields['dibayar'];
			$totbelumdibayar	+= $belumdibayar;
									
			$rs->movenext();
		}
	}
	else
	{
		$tpl->assign('row','');
	}
	
	$tpl->assign(array(				
		'VTOTPENERIMAAN'	=> ($excel == 'yes') ? $totpenerimaan 	: $this->format_money($base,$totpenerimaan),
		'VTOTBELUMDIAKUI'	=> ($excel == 'yes') ? $totbelum_diakui : $this->format_money($base,$totbelum_diakui),
		'VTOTDIAKUI'		=> ($excel == 'yes') ? $totdiakui 		: $this->format_money($base,$totdiakui),
		'VTOTPPN'			=> ($excel == 'yes') ? $totppn 			: $this->format_money($base,$totppn),
		'VTOTPPV'			=> ($excel == 'yes') ? $totppv 			: $this->format_money($base,$totppv),
		'VTOTDISKON'		=> ($excel == 'yes') ? $totdiskon 		: $this->format_money($base,$totdiskon),
		'VTOTRETUR'			=> ($excel == 'yes') ? $totretur 		: $this->format_money($base,$totretur),
		'VTOTOTHER'			=> ($excel == 'yes') ? $totother_cost 	: $this->format_money($base,$totother_cost),
		'VTOTTOTAL'			=> ($excel == 'yes') ? $tottotal 		: $this->format_money($base,$tottotal),
		'VTOTPAYMENT'		=> ($excel == 'yes') ? $totdibayar 		: $this->format_money($base,$totdibayar), 
		'VTOTNOTPAID'		=> ($excel == 'yes') ? $totbelumdibayar	: $this->format_money($base,$totbelumdibayar), 
	));
	
    $this->tpl =& $tpl;
  }/*}}}*/

   /*
		name        : rekap_ap_purchasing_po
		description : report rekap manual jurnal ap 
		              gttid:  62 - Manual AP 
		                      64 - Manual Payment AP
   */
  function sub_rekap_ap_purchasing_po($base)/*{{{*/
  {
	$excel = $this->get_var('excel');	  
    $tpl = $base->_get_tpl("rekap_ap_purchasing_po.html");
	
	if($excel == 'yes')
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_ap_purchasing.'.xls);			
		$filename = $base->kcfg['basedir']."/images/style.css";
		$fd 			= fopen ($filename, "r");
		$css 			= fread ($fd, filesize ($filename));
		fclose ($fd);			
		$tpl->assign('STYLE.CSS'	, $css);
	}
	
	$tpl->defineDynamicBlock('form');
	$tpl->defineDynamicBlock('row');
	
	$mydate1 = $this->get_var('mydate1', '01-'.date('m-Y'));
	$mydate2 = $this->get_var('mydate2', date('d-m-Y'));
	$act = $this->get_var('act');
	//dedy filtering by supp
	$vkode_supp = $this->get_var('kode_supp','');
  	$rs_supp = $base->dbQuery("SELECT nama_supp, kode_supp FROM mst_supplier");
		$cb_supp = $rs_supp->getMenu2('kode_supp',$vkode_supp,true,false,1,'id="kode_supp"');
		
		$supp_title="";
		$add_sql="";
		if($vkode_supp != ''){
			$add_sql=" AND b.kode_supp = '{$vkode_supp}' ";
			$supp_title = $base->getLang("Untuk Supplier")." ".$base->dbGetOne("SELECT nama_supp FROM mst_supplier WHERE kode_supp = '{$vkode_supp}'");
		}
		
	$tpl->assign(array(					
		'TITLE'			=> $base->getlang('Report Manual Jurnal AP'),
		'Periode' 		=> $base->getlang('Periode'),
		'MYDATE1' 		=> $mydate1,
		'MYDATE2' 		=> $mydate2,
		'Nama_Supp'		=> $base->getLang('Nama Supplier'),
        	'CBNAME_SUPP'            => $cb_supp,
		'Perusahaan' 	=> $base->getlang('Supplier'),
		'FAKTUR'        => $base->getLang('Faktur Pajak'),
		//'PENERIMAAN' 	=> $base->getlang('PENERIMAAN'),
		//'BELUMDIAKUI' 	=> $base->getlang('BELUM').'<br>'.$base->getlang('DIAKUI'),
		'DIAKUI' 		=> $base->getlang('DIAKUI'),
		'PPN' 			=> $base->getlang('PPN'),
		//'PPV' 			=> $base->getlang('PRICE').'<br>'.$base->getlang('VARIANCE'),
		'DISKON' 		=> $base->getlang('DISKON'),
		//'RETUR' 		=> $base->getlang('RETUR'),
		//'OTHER' 		=> $base->getlang('OTHER'),
		'TOTAL' 		=> $base->getlang('TOTAL'),
		'PAYMENT' 		=> $base->getlang('DIBAYAR'),
		'NOTPAID' 		=> $base->getlang('BELUM').'<br>'.$base->getlang('DIBAYAR'),
	));
	
   	$totpenerimaan		= 0;
   	$totbelum_diakui	= 0;
   	$totdiakui			= 0;
   	$totppn				= 0;
   	$totppv				= 0;
   	$totdiskon			= 0;
   	$totretur			= 0;
   	$totother_cost		= 0;
   	$tottotal			= 0;
   	$totdibayar			= 0;
   	$totbelumdibayar	= 0;
	
	if($act=='src')
	{
		if($excel == 'yes')
		{
			$tpl->assign('form','');
		}
		
		$tgl1 = explode('-',$mydate1);
		$tgl2 = explode('-',$mydate2);
		
		$tgl1 = $tgl1[2].'-'.$tgl1[1].'-'.$tgl1[0];
		$tgl2 = $tgl2[2].'-'.$tgl2[1].'-'.$tgl2[0];
		
		$sql = "select a.coid,
					   b.nama_supp,
					   SUM(CASE WHEN a.gttid = 62 THEN a.credit ELSE 0 END) as penerimaan,
					   SUM(CASE WHEN a.gttid = 62 THEN a.credit ELSE 0 END) as diakui,
					   SUM(CASE WHEN a.gttid = 62 AND a.gttid_type = 3 THEN a.debet ELSE 0 END) as ppn,
					   SUM(CASE WHEN a.gttid = 62 AND a.gttid_type = 2 THEN a.credit ELSE 0 END) as diskon,
					   SUM(CASE WHEN a.gttid = 62 THEN a.credit ELSE 0 END) as total,
					   SUM(CASE WHEN a.gttid = 64 THEN a.debet ELSE 0 END) as dibayar,
					   c.faktur_pajak
				FROM gl_transdetail a, mst_supplier b, gl_trans c
				WHERE DATE(a.trans_date) BETWEEN '".$tgl1."' AND '".$tgl2."'
					  $add_sql
					  AND a.gttid IN (5,62,64)
					  AND a.coid = b.coid
				GROUP BY a.coid, b.nama_supp, c.faktur_pajak
				ORDER BY b.nama_supp;";		
		//echo '<pre>'.$sql.'</pre>';
		$rs = $base->dbquery($sql);
		
		$no = 1;
		
		if($rs->EOF)
			$tpl->assign('row','');
		
		while(!$rs->EOF)
		{
			
			$belumdiakui 	= $rs->fields['penerimaan'] - $rs->fields['diakui'];
			$belumdibayar 	= $rs->fields['total'] - $rs->fields['dibayar'];
			
			$tpl->assignDynamic('row',array(
				'VNo' 			=> $no++,
				'VPerusahaan'	=> $rs->fields['nama_supp'],
				'VFaktur'       => $rs->fields['faktur_pajak'],
				//'VPENERIMAAN'	=> ($excel == 'yes') ? $rs->fields['penerimaan'] 	: $this->format_money($base,$rs->fields['penerimaan']),
				//'VBELUMDIAKUI'	=> ($excel == 'yes') ? $belumdiakui				 	: $this->format_money($base,$belumdiakui),
				'VDIAKUI'		=> ($excel == 'yes') ? $rs->fields['diakui'] 		: $this->format_money($base,$rs->fields['diakui']),
				'VPPN'			=> ($excel == 'yes') ? $rs->fields['ppn'] 			: $this->format_money($base,$rs->fields['ppn']),
				//'VPPV'			=> ($excel == 'yes') ? $rs->fields['ppv'] 			: $this->format_money($base,$rs->fields['ppv']),
				'VDISKON'		=> ($excel == 'yes') ? $rs->fields['diskon'] 		: $this->format_money($base,$rs->fields['diskon']),
				//'VRETUR'		=> ($excel == 'yes') ? $rs->fields['retur'] 		: $this->format_money($base,$rs->fields['retur']),
				//'VOTHER'		=> ($excel == 'yes') ? $rs->fields['other_cost'] 	: $this->format_money($base,$rs->fields['other_cost']),
				'VTOTAL'		=> ($excel == 'yes') ? $rs->fields['total'] 		: $this->format_money($base,$rs->fields['total']),
				'VPAYMENT'		=> ($excel == 'yes') ? $rs->fields['dibayar'] 		: $this->format_money($base,$rs->fields['dibayar']),
				'VNOTPAID'		=> ($excel == 'yes') ? $belumdibayar		 		: $this->format_money($base,$belumdibayar),
			));
			$tpl->parseConcatDynamic('row');
			
			$totpenerimaan		+= $rs->fields['penerimaan'];
			$totbelum_diakui	+= $belumdiakui;
			$totdiakui			+= $rs->fields['diakui'];
			$totppn				+= $rs->fields['ppn'];
			/*$totppv				+= $rs->fields['ppv'];*/
			$totdiskon			+= $rs->fields['diskon'];
			/*$totretur			+= $rs->fields['retur'];
			$totother_cost		+= $rs->fields['other_cost'];*/
			$tottotal			+= $rs->fields['total'];
			$totdibayar			+= $rs->fields['dibayar'];
			$totbelumdibayar	+= $belumdibayar;
									
			$rs->movenext();
		}
	}
	else
	{
		$tpl->assign('row','');
	}
	
	$tpl->assign(array(				
		//'VTOTPENERIMAAN'	=> ($excel == 'yes') ? $totpenerimaan 	: $this->format_money($base,$totpenerimaan),
		//'VTOTBELUMDIAKUI'	=> ($excel == 'yes') ? $totbelum_diakui : $this->format_money($base,$totbelum_diakui),
		'VTOTDIAKUI'		=> ($excel == 'yes') ? $totdiakui 		: $this->format_money($base,$totdiakui),
		'VTOTPPN'			=> ($excel == 'yes') ? $totppn 			: $this->format_money($base,$totppn),
		//'VTOTPPV'			=> ($excel == 'yes') ? $totppv 			: $this->format_money($base,$totppv),
		'VTOTDISKON'		=> ($excel == 'yes') ? $totdiskon 		: $this->format_money($base,$totdiskon),
		//'VTOTRETUR'			=> ($excel == 'yes') ? $totretur 		: $this->format_money($base,$totretur),
		//'VTOTOTHER'			=> ($excel == 'yes') ? $totother_cost 	: $this->format_money($base,$totother_cost),
		'VTOTTOTAL'			=> ($excel == 'yes') ? $tottotal 		: $this->format_money($base,$tottotal),
		'VTOTPAYMENT'		=> ($excel == 'yes') ? $totdibayar 		: $this->format_money($base,$totdibayar), 
		'VTOTNOTPAID'		=> ($excel == 'yes') ? $totbelumdibayar	: $this->format_money($base,$totbelumdibayar), 
	));
	
    $this->tpl =& $tpl;
  }/*}}}*/
    
  //-----------------------------------------------------------
}

?>
