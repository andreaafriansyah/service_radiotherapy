<?php
/** 
  * @author Megaloman 
  * Januari 2019
*/
loadClass('dateparse');
class laporan_kunjungan extends webservice
{
	var $tpl = "";
	var $modname = "Laporan Kunjungan Peserta";
	var $errormsg="";
	
	function laporan_kunjungan(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("webservice.laporan_kunjungan: base class not loaded");

    		//run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("webservice.laporan_kunjungan: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
  	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_laporan_kunjungan_peserta($base);
	}/*}}}*/
	
	function sub_laporan_kunjungan_peserta($base)/*{{{*/
	{
		//$base->db->debug = 1;
		$dp = new dateparse;
		$is_inp = $this->get_var('is_inp', 't');
		$xls = $this->get_var('xls');
		$is_print = $this->get_var('is_print');
		if ($xls == 't') 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_pasien_masuk.xls');
			$tpl=$base->_get_tpl('bpjs_laporan_kunjungan_peserta_xls.html');
			
		}
		elseif($is_print == 1)
		{
			$tpl=$base->_get_tpl('bpjs_laporan_kunjungan_peserta_prn.html');
		}
		else
		{
			$tpl=$base->_get_tpl('bpjs_laporan_kunjungan_peserta.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
		$tpl->assign(array(
			'tgl1' => $start,
			'tgl2' => $end,
		));	

		$sql = "SELECT c.name_real, b.is_inpatient, b.no_reg, a.sep, a.no_kartu, 
					TO_CHAR(b.reg_date, 'DD-MM-YYYY HH24:MI:SS') as reg_date,
					TO_CHAR(b.discharge_date, 'DD-MM-YYYY HH24:MI:SS') as discharge_date,
					TO_CHAR(c.date_birth, 'DD-MM-YYYY') as date_birth
				FROM verifikasi_bpjs a 
					INNER JOIN regpatient b ON b.regpid = a.regpid
					INNER JOIN person c ON c.pid = b.pid
				WHERE DATE(b.reg_date) BETWEEN '{$start}' AND '{$end}'
				ORDER BY b.reg_date DESC";
		// echo "<pre>".$sql."</pre>";
		if ($xls == 't')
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
			$no = ($this->get_var('row')*25)+1;
			while(!$rs->EOF) 
			{				
				$tpl->assignDynamic('row', array(
					'no'				=> $no++,
					'name_real'			=> $rs->fields['name_real'],
					'no_reg'			=> $rs->fields['no_reg'],					
					'sep'				=> $rs->fields['sep'],
					'no_kartu'			=> $rs->fields['no_kartu'],
					'reg_date'			=> $rs->fields['reg_date'],
					'discharge_date'	=> $rs->fields['discharge_date'],
					'date_birth'		=> $rs->fields['date_birth']
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_vk&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'sid' => MYSID
		));
		
		$this->tpl=$tpl;
	}/*}}}*/

}
?>
