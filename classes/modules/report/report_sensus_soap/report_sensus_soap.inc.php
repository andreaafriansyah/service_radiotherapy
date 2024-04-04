<?php
/** 
  * @author Antio <antio_7@yahoo.com>
  * January 2008
*/
loadClass('dateparse');
class report_sensus_soap extends report
{
	var $tpl = "";
	var $modname = "Report Sensus SOAP";
	var $errormsg="";
	
	function report_sensus_soap(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report_sensus_soap: base class not loaded");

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
    		else return $this->sub_report_sensus_soap($base);
	}/*}}}*/
	
  	function sub_report_sensus_soap($base)/*{{{*/
  	{
  		$is_inp = $this->get_var('is_inp', 't');
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_sensus_soap_patient.xls');
			$tpl=$base->_get_tpl('report_sensus_soap_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_sensus_soap.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);	
        
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));	
        		
		$sql1 = "select a.pid, a.name_real from person a where a.is_doctor = true and a.is_del = false";
					
		$rs = $base->dbQuery($sql1);
				
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
				$sql2 = "select count(a.kdid) from kunjungan_dokter a,regpatient b where  b.doctor_id = '".$rs->fields['pid'] ."'
     	and a.regpid = b.regpid
      	and date(a.create_time) between date('$start') and date('$end')";
				
				$jml_pas = $base->dbGetOne($sql2);
				$jml_tot_pas += $jml_pas;
	
				$sql3 = "select count(a.kdid) from kunjungan_dokter a,regpatient b where a.status is null
      	and b.doctor_id = '".$rs->fields['pid'] ."'
		and b.doctor_id = a.pid
     	and a.regpid = b.regpid
      	and date(a.create_time) between  date('$start') and date('$end')";
				
				$jml_soap_isi_s = $base->dbGetOne($sql3);
				$jml_tot_soap_isi_s += $jml_soap_isi_s;
				
				$sql4 = "select count(a.kdid) from kunjungan_dokter a,regpatient b where a.status is null
      	and b.doctor_id = '".$rs->fields['pid'] ."'
		and b.doctor_id <> a.pid
     	and a.regpid = b.regpid
      	and date(a.create_time) between  date('$start') and date('$end')";
				
				$jml_soap_isi_o = $base->dbGetOne($sql4);
				$jml_tot_soap_isi_o += $jml_soap_isi_o;
				
				
				$sql5 = "select count(a.kdid) from kunjungan_dokter a,regpatient b where a.status ='1'
      	and b.doctor_id = '".$rs->fields['pid'] ."'
		and a.regpid = b.regpid
      	and date(a.create_time) between  date('$start') and date('$end')";
				
				$jml_soap_bill = $base->dbGetOne($sql5);
				$jml_tot_soap_bill += $jml_soap_bill;
				
				
				$tpl->assignDynamic('row', array(
					'NO'			=>	$i++,
					'VTOTALPAS'		=>$jml_pas,	
					'VSOAPLAIN'	=>	$jml_soap_isi_o,
					'VSOAPSENDIRI'			=> $jml_soap_isi_s,
					'DOCTOR'			=>  $rs->fields['name_real'],
					'VSOAPBILL'			=> $jml_soap_bill
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		
		$tpl->assign(array(
	        'VTOT'		=> $jml_tot_pas,
			'VISIS'		=> $jml_tot_soap_isi_s,
			'VISIO'		=> $jml_tot_soap_isi_o,
			'VKOS'		=>$jml_tot_soap_bill,	
		));
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=report_sensus_soap&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
            'JUDUL'		    =>	$base->getLang('Laporan Sensus Soap'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'Jumlah'			=>	$base->getLang('Jumlah'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'			=>	$tipe,
		));
		
		$this->tpl=$tpl;
	}/*}}}*/

}
?>
