<?php
/** 
  * @author Megaloman 
  * Januari 2019
*/
loadClass('dateparse');
class histori_tarif extends pharmacy_report
{
	var $tpl = "";
	var $modname = "Report Perubahan tarif";
	var $errormsg="";
	
	function histori_tarif(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("pharmacy_report.histori_tarif: base class not loaded");

    		//run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("pharmacy_report.histori_tarif: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
  	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_laporan_perubahan_tarif($base);
	}/*}}}*/
	
	function sub_laporan_perubahan_tarif($base)/*{{{*/
	{
		//if($this->S['userdata']->pid==1) $base->db->debug=true;
		$dp = new dateparse;
		$is_inp = $this->get_var('is_inp', 't');
		$xls = $this->get_var('xls');
		$is_print = $this->get_var('is_print');

		if ($xls == 't') 
		{			
			//set_time_limit(0);
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_perubahan_tarif.xls');
			$tpl=$base->_get_tpl('laporan_perubahan_tarif_excel.html');
			
		}
		elseif($is_print == 1)
		{
			$tpl=$base->_get_tpl('laporan_perubahan_tarif_prn.html');
			$this->info_rs($base, $tpl);
		}
		else
		{
			$tpl=$base->_get_tpl('laporan_perubahan_tarif.html');
		}
		//$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
		$periode_id	= $this->get_var('periode_id');
		$fgid	= $this->get_var('fgid');
		$hcid	= $this->get_var('hcid');
		$key	= $this->get_var('key');

		$rsPeriode = $base->dbquery("SELECT COALESCE(periode_name, '') || ' - ' || COALESCE(TO_CHAR(periode_start,'DD-MM-YYYY')::varchar, '') as periode_name, periode_id FROM periode_tarif ORDER BY periode_id");
		$cbPeriodeTarif = $rsPeriode->getMenu2('periode_id', $this->get_var('periode_id'), true, false, 0, 'id="periode_id"');
		$rsGroup = $base->dbquery("SELECT fgname, fgid FROM firm_group ORDER BY fgid");
		$cbGroup = $rsGroup->getMenu2('fgid', $this->get_var('fgid'), true, false, 0, 'id="fgid"');
		$rsClass = $base->dbquery("SELECT class_name, hcid class_name FROM hotel_class ORDER BY urutan");
		$cbClass = $rsClass->getMenu2('hcid', $this->get_var('hcid'), true, false, 0, 'id="hcid"');

		$tpl->assign(array(
			'tgl1' => $start,
			'tgl2' => $end,
			'cbPeriodeTarif' => $cbPeriodeTarif,
			'cbGroup' => $cbGroup,
			'cbClass' => $cbClass,
			'key' => $key
		));	

		$addsql = "";
		if($periode_id) $addsql .= " AND a.periode_id = $periode_id"; 
		if($fgid) $addsql .= " AND a.fgid = $fgid"; 
		if($hcid != '') $addsql .= " AND a.hcid = $hcid"; 
		if($key) $addsql .= " AND (e.kode_brg = '{$key}' OR UPPER(e.nama_brg) LIKE UPPER('%{$key}%'))"; 
		$sql = "SELECT e.kode_brg, e.nama_brg, COALESCE(b.periode_name, '') || ' - ' || COALESCE(TO_CHAR(b.periode_start,'DD-MM-YYYY')::varchar, '') as periode_name,
						c.fgname, d.class_name, a.hna, a.margin_persen, a.margin_rp, a.selling, a.selling_new, f.name_real as userby, TO_CHAR(a.create_time_edit,'DD-MM-YYYY HH24:MI:SS') as createtime
						, a.hna_new, a.margin_persen_new, a.margin_rp_new
				FROM mst_harga_perusahaan_history a 
					INNER JOIN periode_tarif b ON b.periode_id = a.periode_id
					INNER JOIN firm_group c ON c.fgid = a.fgid
					INNER JOIN hotel_class d ON d.hcid = a.hcid
					INNER JOIN mst_barang e ON e.kode_brg = a.kode_brg
					LEFT JOIN person f ON f.pid = a.create_id_edit
				WHERE DATE(a.create_time_edit) BETWEEN '{$start}' AND '{$end}' {$addsql}
				ORDER BY a.create_time_edit DESC, a.kode_brg";
		// echo "<pre>".$sql."</pre>";
		if ($xls == 't' || $is_print == 1)
		{
			$rs = $base->dbQuery($sql);
		}
		else
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}	
					
			foreach($this->Q as $k => $v)
			{
				if($k!='row' && $k!='mod' && $k!='cmd')
				$add_link .= "&".$k."=".$v;
			}	
					
			$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$p = new TeraNavbar($base);
			$p->show_page_num=false;
			$rs = $p->Execute($sql,'25','25');
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				 $l .= $links[$y] . "&nbsp;&nbsp;";
			}

			$tpl->assign('PREVNEXT', $l);
		}		
		
		if($rs->EOF) 
			$tpl->assign('row','<tr><td colspan="14">'.$base->getLang('Data Tidak Ada').'</td></tr>');
		else 
		{			
			$no = ($this->get_var('row', 0) * 25) + 1;
			while(!$rs->EOF) 
			{	
				$tpl->assignDynamic('row', $rs->fields);			
				$tpl->assignDynamic('row', array(
					'no'			=> $no++
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_vk&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
		));
		
		$this->tpl=$tpl;
	}/*}}}*/

}
?>
