<?php
/**
 * @author gungun abdul basit 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class mcu_bill_report extends report
{
	var $tpl = "";
	var $modname = "Mcu Bill Report";
	var $pesan = "";
	
	//parameter 'base' is a caller class that extends base class
    function mcu_bill_report(&$base,$submenu="")/*{{{*/
		{
    if (!defined("BASE_LOADED")) die("Medical Check Up Report: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Medical Check Up Report: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_view_flow($base);
	}/*}}}*/
	
	function sub_mcu_bill_report($base)
	{
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_bill_mcu_usg.'.xls);
			$tpl=$base->_get_tpl('lap_bill_mcu_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('lap_bill_mcu.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=mcu_bill_report&cmd=mcu_bill_report&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&row='.$this->get_var('row').'&'.MYSID.'\');"  class="buttons">';
		
		$sql = "SELECT b.name_real, format_rm(a.pid) AS mrn, d.paket_name, DATE(a.reg_date), d.tarif
       					,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.ifirm_id) AS ifirm_name
						FROM   regpatient a, person b, mcu_pasien c, mcu_paket d
						WHERE  a.pid=b.pid AND c.regpid=a.regpid AND d.mpid=c.mpid
       					AND a.current_dept_nr=27
								AND DATE(a.reg_date) BETWEEN '{$dt['start']}' AND '{$dt['end']}'
						ORDER BY a.reg_date";
					
		/* TERA NAVBAR */
		foreach($this->P as $k => $v){
	      		$add_link .= "&".$k."=".$v;
	  }  
    $link .= "mod=mcu_bill_report&cmd=mcu_bill_report".$add_link;
	  global $QUERY_STRING;
	  $QUERY_STRING = $link; 
		
		$p = new TeraNavbar($base,'row');
	  $maxnum = 40;
		$rs = $p->Execute($sql,$maxnum,$maxnum);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
	
		$i=@intval($this->get_var('row') * $maxnum);
	
		if($rs->EOF) 
		{
			$tpl->assign('PREVNEXT',"");
			$tpl->assign('row',$base->getLang('Data Tidak Ada'));
		}
		/* END TERA NAVBAR */
		
		while(!$rs->EOF) 
		{			
			$tpl->assignDynamic('row', array(
				'VNO'						=>	++$i,
				'VMRN' 					=> 	$rs->fields['mrn'],
				'VNAMA'					=>	$rs->fields['name_real'],
				'VREGDATE'			=>	$dp->dbtstamp2string($rs->fields['date']),
				'VNAMA_PAKET'		=>	$rs->fields['paket_name'],
				'VTARIF_PAKET'	=>	$rs->fields['tarif'],
				'VGUARANTOR'		=>	$rs->fields['ifirm_name'],
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign(array(
			'Cetak'			=>	$base->getLang('Cetak'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'Tutup'			=>	$base->getLang('Tutup'),
			'NAMA_PAKET'			=>	$base->getLang('nama paket'),
			'NAMA'			=>	$base->getLang('Nama'),
			'TARIF PAKET'			=>	$base->getLang('tarif'),
			'GUARANTOR'	=>	$base->getLang('Penjamin'),
			'REGDATE'		=>	$base->getLang('Tanggal Registrasi'),
			'Periode'		=>	$base->getLang('Periode'),
			'Laporan Tagihan Medical Check Up (MCU)'	=>	$base->getLang('Laporan Tagihan Medical Check Up (MCU)'),
			'SAVE_TO_EXCEL'		=>	$save_to_excel,
			'SID'				=>	MYSID,
		));
		
		$this->tpl=$tpl;
	}
	
}
?>
