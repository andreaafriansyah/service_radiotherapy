<?php
/** 
  * @author Megaloman 
  * Januari 2019
*/
loadClass('dateparse');
class report_pasien_masuk extends report
{
	var $tpl = "";
	var $modname = "Report Patient Masuk";
	var $errormsg="";
	
	function report_pasien_masuk(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report.report_pasien_masuk: base class not loaded");

    		//run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("report.report_pasien_masuk: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
  	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_report_pasien_masuk($base);
	}/*}}}*/
	
	function sub_report_pasien_masuk($base)/*{{{*/
	{
		$dp = new dateparse;
		$is_inp = $this->get_var('is_inp', 't');
		$xls = $this->get_var('xls');
		$is_print = $this->get_var('is_print');
		if ($xls == 't') 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_pasien_masuk.xls');
			$tpl=$base->_get_tpl('report_pasien_masuk_excel.html');
			
		}
		elseif($is_print == 1)
		{
			$tpl=$base->_get_tpl('report_pasien_masuk_prn.html');
		}
		else
		{
			$tpl=$base->_get_tpl('report_pasien_masuk.html');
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

		$sql = "SELECT a.regpid, a.no_reg,a.kode_reg, (CASE WHEN a.pid = 0  THEN a.nama_bebas ELSE b.name_real END) as name_real,format_rm(a.pid) as no_rm,
					(CASE WHEN a.pid = 0 THEN '' ELSE b.name_family END) as name_family,
					(CASE WHEN a.pid = 0 THEN CASE WHEN a.sex_bebas = 'f' THEN 'Perempuan' ELSE 'Laki-laki' END ELSE CASE WHEN b.sex = 'f' THEN 'Perempuan' ELSE 'Laki-laki' END END) as jk,
					(CASE WHEN a.pid = 0 THEN TO_CHAR(a.lahir_bebas, 'DD-MM-YYYY') ELSE TO_CHAR(b.date_birth, 'DD-MM-YYYY') END) as date_of_birth, 
					TO_CHAR(a.reg_date, 'HH24:MI') as reg_hour, 
					DATE_PART('YEAR', (CASE WHEN a.pid = 0 THEN AGE(a.reg_date, a.lahir_bebas) ELSE AGE(a.reg_date, b.date_birth) END)) as umur,
					b.religion, (CASE WHEN a.pid = 0 THEN a.alamat_bebas ELSE b.addr_str1 END) as addr_str1,
					d.name_real as docname,y.room_prefix,x.bed_nr,z.class_name,COALESCE(e.ifirm_name,'PRIBADI') as penjamin,COALESCE(f.type_name,'PRIBADI') as tipe_penjamin,
					(CASE  WHEN a.referrer_internal_dr<>0 THEN g.name_real
          ELSE a.referrer_name END) as rujukan,a.referrer_dr as asal
				FROM regpatient a 
					INNER JOIN person b ON b.pid = a.pid
					INNER JOIN person d ON d.pid = a.doctor_id					
					INNER JOIN hotel_bed x ON x.hbid = a.current_bed_nr
          INNER JOIN hotel_room y ON y.hrid = x.hrid
          INNER JOIN hotel_class z ON z.hcid = y.hcid			
					LEFT JOIN insurance_firm e ON (a.ifirm_id = e.ifirm_id)
					LEFT JOIN firm_type f ON (e.ftid = f.ftid)
					LEFT JOIN person g ON (a.referrer_internal_dr = g.pid)
				WHERE a.is_inpatient = 't' AND DATE(a.reg_date) BETWEEN '{$start}' AND '{$end}'
				ORDER BY a.reg_date";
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
			$no = ($this->get_var('row', 0) * 25) + 1;
			while(!$rs->EOF) 
			{

/*				$sqd = "SELECT y.hrid, y.room_location, y.hcid, y.class_name
						FROM patient_bed_usage x 
							INNER JOIN vhotel_allbed y ON x.hbid=y.hbid
						WHERE x.regpid = {$rs->fields['regpid']}
						ORDER BY x.pbuid";
				$rd = $base->dbquery($sqd);
				$room = ''; $class_name = '';
				while(!$rd->EOF) {
					$room .= $rd->fields['room_location'] . ', '; 
					$class_name .= $rd->fields['class_name'] . ', '; 
					$rd->moveNext();
				}
				$room = trim($room,', ');
				$class_name = trim($class_name,', ');*/
				
				$tpl->assignDynamic('row', array(
					'no'			=> $no++,					
					'no_reg'		=> $rs->fields['kode_reg'].'-'.$rs->fields['no_reg'],
					'name_real'		=> $rs->fields['name_real'],
					'name_family'	=> $rs->fields['name_family'],
					'jk'			=> $rs->fields['jk'],
					'date_of_birth'	=> $rs->fields['date_of_birth'],
					'reg_hour'		=> $rs->fields['reg_hour'],
					'age'			=> $rs->fields['umur'],
					'religion'		=> $rs->fields['religion'],
					'addr_str1'		=> $rs->fields['addr_str1'],
/*					'room'			=> $room,
'class_name'	=> $class_name,*/
					'room'		=> $rs->fields['room_prefix']." - ".$rs->fields['bed_nr'],
					'penjamin' => $rs->fields['penjamin'],
					'tipe_penjamin' => $rs->fields['tipe_penjamin'],
					'cara_masuk'    => $rs->fields['asal']." - ".$rs->fields['rujukan'],
					'no_rm'	 => $rs->fields['no_rm'],
					'class_name'		=> $rs->fields['class_name'],
					'docname'		=> $rs->fields['docname']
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
