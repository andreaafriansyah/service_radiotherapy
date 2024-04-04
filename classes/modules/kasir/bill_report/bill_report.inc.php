<?php
/** 
  * @author Antio <antio_7@yahoo.com>
  * Januari 2008
*/

/**
 * Load TeraNavbar for page navigation.
 */
loadClass('navbar.teranavbar');

/**
 * Load DateParse for date parse.
 */
loadClass('dateparse');

class bill_report extends modules
{
	var $tpl = "";
	var $modname = "Bill Header and Detail Report";
	var $errormsg="";
	
    	function bill_report(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("bill_report: base class not loaded");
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
    		else return $this->sub_bill_report_list($base);
	}/*}}}*/
	
	function sub_bill_report_list($base){		/*{{{*/
		loadclass('Bs_CsvUtil');
		$tpl = $base->_get_tpl('bill_report.html');
		$mode = $this->get_var('mode');
		$pt = $this->get_var('patient_type');;
		$bt = $this->get_var('bill_type');
		
		
		
		
		$dt = $this->fill_date_options($base,$tpl);
		
		/*-- download : to file csv --*/
		if ($mode=='download')
		{
		
		  $csv = new Bs_CsvUtil;
		
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename="Bill '.$pt.' '.$bt.'.csv"');
	
		  $separator = ";";
		 
		  $hdr = array("Report Patient Bill ".$bt.' '. $pt);
		  $hdr2 = array($dt['start'].' '.$dt['end']);
		 
		  if($pt == 'InPatient')
		  {
		  	if($bt === 'Detail')
			{
				$hdr3 = array("No Registrasi", "Visit No", "MRN","Nama Patient","Bill Date", "Header Name", 
				"Bill Type","Bill NO", "Desc", "Qty", "Discount", "Total Amount", "COA Code", "COA Name", "Cost 			Doctor","Other Amount", "Doctor Name", "Company");
				
				 $sql = "
				SELECT *
				FROM rep_detail_ip 
				WHERE date(bill_date) BETWEEN '{$dt['start']}' AND '{$dt['end']}' 
				";
				
			}
			else if ($bt == 'Header')
			{
				$hdr3 = array("No Registrasi", "Visit No", "MRN","Nama Patient","Bill Date",  
				"Bill Type","Bill NO", "Total Amount", "Cost Doctor","Cost of Drug", "Discount", "Tax", "Doctor Name", "Name Formal", "Company");	
			
				 $sql = "
				SELECT *
				FROM rep_header_ip 
				WHERE date(bill_date) BETWEEN '{$dt['start']}' AND '{$dt['end']}' 
				";
			}
		  }
		  else  if($pt == 'OutPatient')
		  {
		  	if($bt == 'Detail')
			{
				$hdr3 = array("No Registrasi", "Visit No", "MRN","Nama Patient","Bill Date", "Header Name", 
				"Bill Type","Bill NO", "Desc", "Qty", "Discount", "Total Amount", "COA Code", "COA Name", "Cost 			Doctor","Other Amount", "Doctor Name", "Company");
				
				 $sql = "
				SELECT *
				FROM rep_detail_op 
				WHERE date(bill_date) BETWEEN '{$dt['start']}' AND '{$dt['end']}' 
				";
			
			
			}
			else if ($bt == 'Header')
			{
				$hdr3 = array("No Registrasi", "Visit No", "MRN","Nama Patient","Bill Date",  
				"Bill Type","Bill NO", "Total Amount", "Cost Doctor","Cost of Drug", "Discount", "Tax", "Doctor Name", "Name Formal", "Company");	
				
				 $sql = "
				SELECT *
				FROM rep_header_op 
				WHERE date(bill_date) BETWEEN '{$dt['start']}' AND '{$dt['end']}' 
				";
			}
		  
		  }
		   
		   echo $csv->arrayToCsvString($hdr,$separator)."\r\n"; 
		   echo $csv->arrayToCsvString($hdr2,$separator)."\r\n\n\n\n\n"; 
		   echo $csv->arrayToCsvString($hdr3,$separator)."\r\n";
		 
		 if($bt == 'Detail')
			{
			  $rs = $base->dbQuery($sql);
			  while (!$rs->EOF)
			  {
				  $arr = array($rs->fields['no_reg'],$rs->fields['vno']
				  ,$rs->fields['mrn']
				  ,$rs->fields['patient']
				  ,$rs->fields['bill_date']
				  ,$rs->fields['hdrname']
				  ,$rs->fields['bill_type']
				  ,$rs->fields['bill_no']
				  ,str_replace(',',' ',$rs->fields['description'])
				  ,$rs->fields['qty']
				  ,$rs->fields['discount']
				  ,$rs->fields['total_amount']
				  ,$rs->fields['coacode']
				  ,$rs->fields['coaname']
				  ,$rs->fields['cost_dr']
				  ,$rs->fields['amount_other']
				  ,str_replace(',',' ',$rs->fields['doctor'])
				  ,$rs->fields['company']
				);
				echo $csv->arrayToCsvString($arr,$separator)."\r\n";
				$rs->moveNext();
			 }
		 }
		else if ($bt == 'Header')
		 {
		 	 $rs = $base->dbQuery($sql);
			  while (!$rs->EOF)
			  {
				  $arr = array($rs->fields['no_reg'],
				  $rs->fields['vno']
				  ,$rs->fields['mrn']
				  ,$rs->fields['patient']
				  ,$rs->fields['bill_date']
				  ,$rs->fields['bill_type']
				  ,$rs->fields['bill_no']
				  ,$rs->fields['total_bill_amount']
				  ,$rs->fields['cost_dr']
				  ,$rs->fields['cogs_drugs']
				  ,$rs->fields['discount']
				  ,$rs->fields['tax']
				  ,str_replace(',',' ',$rs->fields['doctor'])
				  ,$rs->fields['name_formal']
				  ,$rs->fields['company']
				);
				echo $csv->arrayToCsvString($arr,$separator)."\r\n";
				$rs->moveNext();
			 }
		 
		 }
		 
		  exit;
		}
		/*-- download : to file csv --*/
		
		//company
		$sql = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
		$rs = $base->dbQuery($sql);
		$ctipe = $rs->getMenu2('fgid',$fgid,false,0);
	
	
		/*$tpl->assign(array(
		 // 'CYEAR'  	=> $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
		  //'CMONTH' 	=> $dp->get_combo_option_month_long($m),
		));*/
		
		$this->tpl = $tpl;
	}/*}}}*/

}
?>
