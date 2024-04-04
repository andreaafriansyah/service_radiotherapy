<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki
 * last modified: 2010-02-11 04:03:56 PM
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class rekap_jasa_medis extends keuangan
{

  //parameter 'base' is a caller class that extends base class
  function rekap_jasa_medis(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("keuangan.rekap_jasa_medis: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("keuangan.rekap_jasa_medis: no submenu '$submenu' function");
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
  
  function sub_lap_rekap_jasa_medis($base)/*{{{*/
  {
	set_time_limit(0);
	
	$excel = $this->get_var('to_excel');
    $tpl = $base->_get_tpl("lap_rekap_jasa_medis.html");
	
	if($excel)
	{
		$tpl = $base->_get_tpl("lap_rekap_jasa_medis_xls.html");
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
	$sql = "select b.name_real
			from ap_medical_service a
				inner join person b on b.pid=a.pid --and status=0
			where date_part('month', a.apdate) = '{$bulan}' and date_part('year', a.apdate) = '{$ynow}'
			group by b.name_real
			order by lower(b.name_real)";	
	//echo '<pre>'.$sql.'</pre>';
	if($excel)
	{
		$rs = $base->dbQuery($sql);
		$tpl->assign('PREVNEXT','');
	}
	else
	{
		$rss= $base->db->Execute($sql);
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
		}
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
			$tpl->assignDynamic('row', array(
				'vno' => $no++,
				'vdokter' => $rs->fields['name_real'],
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
	}
			
	$tpl->assign(array(					
		'JUDUL'	=> $base->getlang('LAPORAN REKAP JASA MEDIS'),
		'BULAN'	=> $base->getLang('Bulan'),
		'TAHUN' => $base->getLang('Tahun'),
		'CARI'	=> $base->getLang('Cari'),
		'Nama Dokter' => $base->getLang('Nama Dokter'),
		'Tunai'	=> $base->getLang('Tunai'),
		'Pelunasan'	=> $base->getLang('Pelunasan'),
		'Jasa Kena Pajak'	=> $base->getLang('Jasa Kena Pajak'),
		'Penambahan'	=> $base->getLang('Penambahan'),
		'Pengurangan'	=> $base->getLang('Pengurangan'),
		'Pajak'	=> $base->getLang('Pajak'),
		'Kredit'	=> $base->getLang('Kredit'),
	));
	
	
    $this->tpl =& $tpl;
  }/*}}}*/
    
  //-----------------------------------------------------------
}

?>
