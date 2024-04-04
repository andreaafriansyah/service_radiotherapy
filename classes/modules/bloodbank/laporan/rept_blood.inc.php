<?php

loadClass('navbar.teranavbar');
loadClass('dateparse');


class laporan extends bloodbank
{

	var $tpl = "";
	var $modname = "Blood Bank";
	var $pesan = "";

	function laporan(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("Blood Bank: base class not loaded");

    //run parent's constructor
    	$this->modules();

    	if (method_exists($this,"sub_$submenu"))
    	{
      		$func = "sub_$submenu";
      		$this->$func($base);
    	}
    	else htmldie("Blood Bank: no submenu '$submenu' function");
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
	
	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
    	$tpl->assign('IMG','images/modul_mcu.png');
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_laporan_pakai($base)/*{{{*/
	{
	
		$tpl = $base->_get_tpl('Lap_Pemakaian_Darah.html');
		
		if(empty($this->P))
		{
			$d = $d2 = date('d');	
			$m = $m2 = date('m');
			$y = $y2 = date('Y');
		}
		else
		{
			$d = $this->P['d'];		$d2 = $this->P['d2'];
			$m = $this->P['m'];		$m2 = $this->P['m2'];
			$y = $this->P['y'];		$y2 = $this->P['y2'];
		}
		
		$start = $y."-".$m."-".$d;
		$end = $y2."-".$m2."-".$d2;
		
		$dp = new dateparse;
		$tpl->assign(array(
			'D'		=> $dp->get_combo_option_date($d),
			'M'		=> $dp->get_combo_option_month_long($m),
			'Y'		=> $dp->get_combo_option_year($y,$y-2,$y+1),
			'MOD'	=> $this->get_var('mod'),
			'SID'	=> MYSID
					));
					
		$this->tpl=$tpl;
		
	}/*}}}*/


	function sub_Laporan_Pakai_Darah($base)/*{{{*/
	{
	    //$is_excel = $this->get_var('is_excel');
		$row = $this->get_var('row');
		$row2 = $this->get_var('row2');
		$row3 = $this->get_var('row3');
		$tpl = $base->_get_tpl('bloodbank_order.html');
		
		$sql="select * from bb_paramgroup";
		$rs=$base->dbquery($sql);
		
		while(!$rs->EOF)
		{
			$A=$rs->fields['bbpgid'];
			
			
			/*
				$tpl1->assignDynamic('row1',array(
						'VPARAM'	=>$rs2->fields['bb_name'].' ('.$rs2->fields['short_name'].')',
            'VPARAMID'=>$rs2->fields['bbpid']
						));
			
			*/
			$row=assignDynamic('row',array(
						'V_DARAH' =>$rs->fields['bbpg_name'],
						));
			
			$row->parseConcatDynamic('row');
			/*			
			$sql2="select * from bb_param where bbpgid='A'";
			$rs2=$base->dbquery($sql2);
			while(!$rs2->EOF)
			{
			
			
			
			
			
			
			
			}
		*/
		
		
		$rs->MoveNext();
		
		
		
		
		}
		
		//$did = $this->get_var('did');
	
		/*$dp = new dateparse;
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_pasien_perusahaan-row_'.$row.'.xls');
			
			$tpl = $base->_get_tpl('rekap_perusahaan_excel.html');
		
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
		
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('rekap_perusahaan.html');	
		}*/
		
		
		
		
	
	}/*}}}*/

}


?>
