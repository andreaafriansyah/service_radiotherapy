<?php
/**
 * @author  Sarkodan  <developer@gmail.com>
*/
loadClass('dateparse');
class report_jangmed extends report
{
	var $tpl = "";
	var $modname = "Report Penunjang Medis";
	var $errormsg="";
	
	var $arr_jangmed = array(
														15 => 'Laboratorium',
														16 => 'Radiology',
														23 => 'Fisioterapy',
														27 => 'MCU'
													);

	//parameter 'base' is a caller class that extends base class
	function report_jangmed(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("report_jangmed: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report_jangmed: no submenu '$submenu' function");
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
	
	function sub_report_jangmed($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('report_jangmed.html');
		
		$did = $this->get_var('did');
		
		$sql = "SELECT 'Laboratorium' AS jangmed,15 AS did
						UNION SELECT 'Radiologi' AS jangmed,16 AS did
						UNION SELECT 'Fisioterapy' AS jangmed,23 AS did
						UNION SELECT 'MCU' AS jangmed,27 AS did
						ORDER BY did";
		$rsj = $base->dbQuery($sql);
		$cbj = $rsj->GetMenu2('did',$did,false,false,0,'');
		
		$dt = $this->fill_date_options($base,$tpl);
		
		$tpl->assign(array(
			'JANGMED_TYPE'	=> $cbj,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_gen_report_jangmed($base)/*{{{*/
	{
		#$base->db->debug = true;
		$did = $this->get_var('did');
		
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=report_'.$this->arr_jangmed[$did].'.xls');
		$tpl=$base->_get_tpl('report_jangmed_'.$did.'.html');
		$tpl->defineDynamicBlock('row');
		
		$dt = $this->fill_date_options($base,$tpl);
		
		$sqlr = array();
		$sqlr[15] = "SELECT DATE(a.order_date) AS date
												 ,(CASE WHEN b.pid=0 THEN b.nama_bebas  ELSE c.name_real END) AS name_real
												 ,format_rm(b.pid) AS mrn,f.lpname AS treatment
												 ,CASE WHEN b.is_inpatient='t' THEN 'IP'
												 ELSE 'OP' END AS regtype
									FROM   lab_order_chem a, regpatient b, person c, lab_order_chem_detail d, lab_test_param e, lab_param f
									WHERE  a.regpid=b.regpid AND b.pid=c.pid AND a.locid=d.locid AND d.ltpid=e.ltpid AND f.lpid=e.lpid
												 AND DATE(a.order_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
												 AND a.is_valid='t'
									ORDER BY a.order_date;";
		$sqlr[16] = "SELECT DATE(a.tgl_order) AS date
											 ,(CASE WHEN b.pid=0 THEN b.nama_bebas||'(OTC)' ELSE c.name_real END) AS name_real
											 ,format_rm(b.pid) AS mrn,e.jenis_periksa AS treatment
											 ,CASE WHEN b.is_inpatient='t' THEN 'IP'
											 ELSE 'OP' END AS regtype
								FROM   radiologi_order_mst a, regpatient b, person c, radiologi_order d, radiologi_setup e
								WHERE  a.regpid=b.regpid AND b.pid=c.pid AND d.romid=a.romid AND e.rsid=d.rsid
											 AND DATE(a.tgl_order) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
											 AND a.is_valid='t'
								ORDER BY a.tgl_order
								";
		$sqlr[23] = "SELECT DATE(a.tgl_tindakan) AS date
												 ,(CASE WHEN b.pid=0 THEN b.nama_bebas||'(OTC)' ELSE c.name_real END) AS name_real
												 ,format_rm(b.pid) AS mrn,d.tdkname AS treatment
												 ,CASE WHEN b.is_inpatient='t' THEN 'IP'
												 ELSE 'OP' END AS regtype
									FROM   patient_tindakan a, regpatient b, person c, poly_tdk_list d
									WHERE  a.regpid=b.regpid AND b.pid=c.pid AND a.ptiid=d.ptiid
												 AND d.ptsid=30
												 AND DATE(a.tgl_tindakan) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
									ORDER BY a.tgl_tindakan";
		$sqlr[27] = "SELECT  DATE(a.reg_date) AS date
												 ,(CASE WHEN a.pid=0 THEN a.nama_bebas||'(OTC)' ELSE b.name_real END) AS name_real
												 ,format_rm(a.pid) AS mrn, d.paket_name AS paket_name
												 ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.ifirm_id) AS ifirm_name
									FROM   regpatient a, person b, mcu_pasien c, mcu_paket d
									WHERE  a.pid=b.pid AND c.regpid=a.regpid AND d.mpid=c.mpid
												 --AND a.ifirm_id IS NOT NULL
												 AND a.current_dept_nr=27
												 AND DATE(a.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
									ORDER BY c.mpaid";
		
		$rs  = $base->dbQuery($sqlr[$did]);
		
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="6">No Data Found</td></tr>');
		}
		
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'NO'					=> $no,
				'DATE'				=> $rs->fields['date'],
				'NAME_REAL'		=> $rs->fields['name_real'],
				'MRN'					=> $rs->fields['mrn'],
				'TREATMENT'		=> $rs->fields['treatment'],
				'REGTYPE'			=> $rs->fields['regtype'],
				'PAKET_NAME'	=> $rs->fields['paket_name'],
				'IFIRM_NAME'	=> $rs->fields['ifirm_name'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
									
		$this->tpl = $tpl;	
		
	}/*}}}*/
	
	/*	fungsi 			: sub_report_jangmed_list
	 *	author 			: dadan <developer7@gmail.com>
	 *	create_date : 2008-04-22
	 */
	function sub_report_jangmed_list($base) /*{{{*/
	{
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_unbill.xls');
			$tpl=$base->_get_tpl('report_jangmed_excel.html');
		}
		else
			$tpl=$base->_get_tpl('report_jangmed.html');
			
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);			
		
		
		
		$this->tpl = $tpl;
	}/*}}}*/

	
}
?>