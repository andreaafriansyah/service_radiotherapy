<?php
/** 
  * @author Antio <antio_7@yahoo.com>
  * January 2008
*/
loadClass('dateparse');
class report_patient_visit extends report
{
	var $tpl = "";
	var $modname = "Report Pregnacy Patient";
	var $errormsg="";
	
	function report_patient_visit(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report_patient_visit: base class not loaded");

    		//run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("report: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
  	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_report_patient_visit($base);
	}/*}}}*/
	
  	function sub_report_patient_visit($base)/*{{{*/
  	{
	
		$defaulttime =date('d-m-Y');
  		$is_inp = $this->get_var('is_inp', 't');
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_patient_visit_excel.xls');
			$tpl=$base->_get_tpl('report_patient_visit_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_patient_visit.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);	
		$awal			= $this->get_var('y')."-".$this->get_var('m')."-".$this->get_var('d'); 
		$ahir			= $this->get_var('y2')."-".$this->get_var('m2')."-".$this->get_var('d2'); 
		$berda			= $this->get_var('berdasarkan');

		if ($this->get_var('berdasarkan')){
	$berda		= $this->get_var('berdasarkan');
		}else{
	$berda		= "c.bill_date";
		}
		
		if ($berda =="c.bill_date"){
			$tpl->assign(array(
			'sel'	=>	'',
			'sel2'	=>	'selected="selected"',
			));
			

		}elseif ($berda =="a.discharge_date"){
			$tpl->assign(array(
			'sel'	=>	'selected="selected"',
			'sel2'	=>	'',
			));
		}else{
		$berda =="c.bill_date";
		}

		if ($awal == "--" AND $ahir == "--"){
			$awal	= $defaulttime;
			$ahir	= $defaulttime;
		}		
		
		
$param = 'aa'; 
echo is_int($param);
		// update dikdik 20 maret 2012
		$sql = "SELECT
				a.pid as pid,a.regpid,a.no_reg as no_reg,
				CASE WHEN a.pid=0 THEN a.nama_bebas ELSE b.name_real END as nama_pasien,
				get_doctor_name(A.doctor_id) as dokter_name,
				get_department_name(A.current_dept_nr) as department,
				to_char(a.reg_date,'DD-Mon-YYYY HH24:MI:ss') AS tgl_registrasi,
				to_char(a.discharge_date,'DD-Mon-YYYY HH24:MI:ss') AS tgl_pulang,
				to_char(c.bill_date,'DD-Mon-YYYY HH24:MI:ss') AS tgl_bill,
				EXTRACT(HOUR FROM age(".$berda.",a.reg_date)) as interval_jam,
				EXTRACT(MINUTE FROM age(".$berda.",a.reg_date)) as interval_menit
				
				FROM regpatient a
					LEFT JOIN person b ON (a.pid=b.pid)
					LEFT JOIN bill_patient c ON (a.regpid=c.regpid)
				WHERE 
				EXTRACT(HOUR FROM age(discharge_date,reg_date)) >= '2'
				AND a.is_inpatient = 'f'
				AND date(a.reg_date) BETWEEN '$awal' AND '$ahir'";
		
	
		if ($berda == "c.bill_date" or $berda == ""){
			$sql.= " AND c.bill_date is not null";
		}

		$rs = $base->dbQuery($sql);
		
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
					
					$interval = $rs->fields['interval_jam'] . ' Hours ' . $rs->fields['interval_menit']. ' Minutes ';
					$tpl->assignDynamic('row', array(
					'NO'			=>	$i++,
					'MRNUMBER'		=>	$this->get_medical_record_id($rs->fields['pid']),
					'NAME_REAL'		=>	$rs->fields['nama_pasien'],
					'DEPARTMENT'	=>	$rs->fields['department'],
					'DOCTOR'		=>  $rs->fields['dokter_name'],
					'NO REGISTRASI'	=>  $rs->fields['no_reg'],
					'INTERVAL'		=>  $interval,
                    'BILL_DATE'     =>  $rs->fields['tgl_bill'],
					'ADM DATE'		=> $rs->fields['tgl_registrasi'],
					'DISCHARGE_DATE'=> $rs->fields['tgl_pulang'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
			
		}
		//end update dikdik 20 maret 2012
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=report_patient_visit&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
		));
		
		$this->tpl=$tpl;
	}/*}}}*/

}
?>
