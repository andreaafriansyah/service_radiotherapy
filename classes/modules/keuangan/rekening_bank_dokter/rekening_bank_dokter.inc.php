<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki
 * last modified: 2010-02-11 04:03:56 PM
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class rekening_bank_dokter extends keuangan
{
	//parameter 'base' is a caller class that extends base class
  function rekening_bank_dokter(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("keuangan.rekening_bank_dokter: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("keuangan.rekening_bank_dokter: no submenu '$submenu' function");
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
  
  function sub_rekening_bank_dokter($base)/*{{{*/
  {
	set_time_limit(0);
	
	$excel = $this->get_var('to_excel');
    $tpl = $base->_get_tpl("rekening_bank_dokter.html");
	$cbistatus = $this->get_var('cbistatus',2);
	
	if($excel)
	{
		$tpl = $base->_get_tpl("rekening_bank_dokter_xls.html");
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_jasa_medis.'.xls);					
	} 
	$tpl->defineDynamicBlock('row');
	$dp = new dateparse;
	
	$m	= $this->get_var('m',date('m'));
	$ynow = $this->get_var('ryear',date('Y'));
	
	$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
					FROM gl_period ORDER BY thn";
	$rs = $base->dbQuery($sql);
	$ryear = '<select name="ryear" id="ryear">';
	while (!$rs->EOF)
	{
	  $sel = '';
	  $i = $rs->fields['thn'];
	  if ($i == $ynow) $sel = 'selected';
	  $ryear .= "<option value='$i' $sel>$i</option>";
	  $rs->moveNext();
	}
	$ryear .= "</select>";
	switch($m)
	{
		case '01' : $vbln=$base->getLang('Januari');break;
		case '02' : $vbln=$base->getLang('Februari');break;
		case '03' : $vbln=$base->getLang('Maret');break;
		case '04' : $vbln=$base->getLang('April');break;
		case '05' : $vbln=$base->getLang('Mei');break;
		case '06' : $vbln=$base->getLang('Juni');break;
		case '07' : $vbln=$base->getLang('Juli');break;
		case '08' : $vbln=$base->getLang('Agustus');break;
		case '09' : $vbln=$base->getLang('September');break;
		case '10' : $vbln=$base->getLang('Oktober');break;
		case '11' : $vbln=$base->getLang('November');break;
		case '12' : $vbln=$base->getLang('Desember');break;
		default:$vbln='Not Defined';break;
	}	
	
	$tpl->assign(array(
		'VCB_MONTH'	=> $dp->get_combo_option_month_long2($m),
		'VCB_YEAR'	=> $ryear,
		'VBLN' => $vbln,
		'VYEAR' => $ynow
	));
	
	$bulan = ltrim($m,'0');
	$select_1=($cbistatus==1)?'selected':'';
	$select_2=($cbistatus==2)?'selected':'';
	$select_4=($cbistatus==4)?'selected':'';
	$select_0=($cbistatus==0)?'selected':'';
	
	$tpl->assign(array(
		'SELECT_1'	=> $select_1,
		'SELECT_2'	=> $select_2,
		'SELECT_4'	=> $select_4,
		'SELECT_0'	=> $select_0,
	));
	//$base->db->debug = true;
	$sql = "SELECT 	a.*,b.name_real,b.pid
					,(SELECT SUM(x.debet)-SUM(x.credit) FROM cashbank_inoutdetail x WHERE x.cbiid=a.cbiid) - a.pph AS cbid_amount
			FROM    cashbank_inout a,
					person b
			WHERE  	a.ref_id=b.pid 
					AND a.cbitype=4 and date_part('month', date(a.cbidate))='$bulan' 
				and date_part('year', date(a.cbidate))='$ynow'
			";
	$sql.= ($cbistatus!=0)?" AND a.cbistatus=".$cbistatus:" ";
  	$sql.= " ORDER BY a.paydate,b.name_real";	
	
	//echo '<pre>'.$sql.'</pre>';
	if($excel)
	{
		$rs = $base->dbQuery($sql);
		$tpl->assign('PREVNEXT','');
		$tpl->assign('VIEW_ONLY','none');
	}else if($this->get_var('print')=='yes'){
		$rs = $base->dbQuery($sql);
		$tpl->assign('PREVNEXT','');
		$tpl->assign('window_print','window.print();window.close();');
		$tpl->assign('VIEW_ONLY','none');
		
	}
	else
	{
		$rs = $base->dbQuery($sql);
		$tpl->assign('PREVNEXT','');
		/*$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
	
		$p = new TeraNavbar($base);
		$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");
	
		if($count_row > $base->kcfg['maxnum'])
		{
		  for ($y = 0; $y < count($links); $y++)
			{
			  $l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}else{
		  $tpl->assign('PREVNEXT','');
		}*/
	}
	
	if($rs->EOF)
	{
		$tpl->assign(array('row'=>$base->getLang('Tidak ada data'), 'PREVNEXT'=>''));
	}
	else
	{
		$no = ($base->kcfg['maxnum'] * $this->get_var('row')) + 1;
		while(!$rs->EOF)
		{
			//$sql_dok = "SELECT bank,bank_an,bank_norek,bank_cabang FROM emp WHERE pid=".$rs->fields['pid'];
			//$rs_dok = $base->dbquery($sql_dok);
			
			$total_amount += $rs->fields['cbid_amount'];
			$tpl->assignDynamic('row', array(
				'vno' => $no++,
				'vnama_dokter'	=> $rs->fields['name_real'],
				'VAMOUNT'		=> $this->format_money($base,$rs->fields['cbid_amount']),
				'no_rekening'	=> $rs->fields['no_rek'],
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
	}
			
	$tpl->assign(array(					
		'JUDUL'				=> $base->getlang('Rekening Bank Dokter'),
		'BULAN'				=> $base->getLang('Bulan'),
		'TAHUN' 			=> $base->getLang('Tahun'),
		'CARI'				=> $base->getLang('Cari'),
		'Nama Dokter' 		=> $base->getLang('Nama Dokter'),
		'Tunai'				=> $base->getLang('Tunai'),
		'Pelunasan'			=> $base->getLang('Pelunasan'),
		'Jasa Kena Pajak'	=> $base->getLang('Jasa Kena Pajak'),
		'Penambahan'		=> $base->getLang('Penambahan'),
		'Pengurangan'		=> $base->getLang('Pengurangan'),
		'Pajak'				=> $base->getLang('Pajak'),
		'Kredit'			=> $base->getLang('Kredit'),
		'vtotal_pembayaran'	=> $this->format_money($base,$total_amount)///
	));
	
	
    $this->tpl =& $tpl;
  }/*}}}*/
    
  //-----------------------------------------------------------
}

?>
