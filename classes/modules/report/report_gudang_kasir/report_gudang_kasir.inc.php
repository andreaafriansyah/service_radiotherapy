<?php
/** 
 */
loadClass('dateparse');
class report_gudang_kasir extends report
{
	var $tpl = "";
	var $modname = "Report Gudang Kasir";
	var $errormsg="";
	
	function report_gudang_kasir(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report_discharge: base class not loaded");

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
    		else return $this->sub_report_gudang_kasir($base);
	}/*}}}*/
	
  	function sub_report_gudang_kasir($base)/*{{{*/
  	{
  		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			if($is_inp=='f') $row = 'outpatient';
			else $row = 'inpatient';
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_discharge_patient_'.$row.'.xls');
			$tpl=$base->_get_tpl('report_gudang_kasir.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_gudang_kasir.html');
		}
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);			
				$sql = "select  a.create_time  as time
       , b.pid as mrn
       , get_name(b.pid) as name
       , b.no_reg as noreg
       , a.description
       , a.note
       , get_name(a.create_id) as petugas
	   , a.numcount
from bill_patient_row a
     , regpatient b
where
     a.regpid = b.regpid
     and a.bphid = '16'
     and a.title = 'CASHIER'
     and date(a.create_time) between '{$dt['start']}' AND '{$dt['end']}'
	 order by a.create_time 
           		";
	#echo $sql;

		$rs = $base->dbQuery($sql);
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
				$date = explode(' ', $rs->fields['time']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$date = $dp->dbtstamp2string($date[0]);
				
				if($pid==$rs->fields['mrn']) {
					$mrn = '';
					$nama = '';
				} else {
					$mrn = $this->get_medical_record_id($rs->fields['mrn']);
					$nama = ($rs->fields['mrn']==0)?$rs->fields['nama_bebas']:$rs->fields['nama'];
				}
				
				
				$tpl->assignDynamic('row', array(
					'NO'			=>	$i++,
					'VDATE'			=>	$date,
					'VMRN'			=>	$rs->fields['mrn'],
					'VNAME'			=>	$rs->fields['name'],
					'VNOREG'	    =>	$rs->fields['noreg'],
					'VDESC'			=>	$rs->fields['description'] ,
					'VUSER'			=>  $rs->fields['petugas'],
					'VNOTE'			=>  $rs->fields['note'],
					'VQTY'			=>	 $rs->fields['numcount'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=report_discharge&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'UNBILL REPORT'	=>	$base->getLang('UNBILL REPORT'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'OUTPATIENT'	=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'		=>	$base->getLang('Rawat Inap'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'TIME'			=>	$base->getLang('Jam Masuk'),
			'CORP CODE'		=>	$base->getLang('Kode Perusahaan'),
			'WARD'			=>	$base->getLang('Info Ruang Inap'),
			'TOTAL'			=>	$base->getLang('Total'),
			'VTOTAL'		=>	$this->format_money($base, $vtotal),
			'Tutup'			=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'			=>	$tipe,
			'SID'			=>	MYSID,
		));
		
		$this->tpl=$tpl;
	}/*}}}*/

}
?>
