<?php
/** 
  * @author Antio <antio_7@yahoo.com>
  * January 2008
*/
loadClass('dateparse');
class nurse_statistik extends report
{
	var $tpl = "";
	var $modname = "Report Patient OK";
	var $errormsg="";
	
	function nurse_statistik(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report_ok: base class not loaded");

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
    		else return $this->sub_nurse_statistik($base);
	}/*}}}*/
	
  	function sub_nurse_statistik($base)/*{{{*/
  	{
  		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_nurse_statistik.xls');
			$tpl=$base->_get_tpl('cat_per_statistik.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('cat_per_statistik.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
			
		$sql = "select a.regpid ,
				  format_rm(a.pid) as mrn,
				   get_name(a.pid) as name,date(a.reg_date) as reg_date
				   ,date(a.discharge_date) as discharge_date
				   ,menghitung_hari(date(a.reg_date),date(a.discharge_date)) as live
				   ,get_department_name(a.current_dept_nr) as dept
				   ,get_doctor_name(a.doctor_id) as doctor_name
				   ,a.a_counter as visit_number
				   ,(select bed_prefix from hotel_bed where hbid = a.current_bed_nr) as bed
				   ,(select count(distinct(date(b.tanggal))) from ops_catper b where regpid = a.regpid) as soap_per
				   ,(select count(distinct(date(b.diag_date))) from ops_diagnosa b where regpid = a.regpid) as cat_per
				   ,(select count(oclid) from ops_checklist where regpid = a.regpid) as checklist
				   ,(select count(oddid) from ops_data_dasar where regpid = a.regpid) as datadasar
					from
					regpatient a
					where a.is_inpatient = 't'
						  and date(a.discharge_date) BETWEEN  '{$dt['start']}' and '{$dt['end']}'
					order by a.discharge_date desc
		";

		$rs = $base->dbQuery($sql);
		
		
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$i = 1;
			while(!$rs->EOF) 
			{
					if( $rs->fields['checklist'] > 0 )
					{ 
						$sqlcl = "select is_finish from   ops_checklist where regpid = '".  $rs->fields['regpid']."'";
						$rscl = $base->dbQuery($sqlcl);
						if($rscl->fields['is_finish'] == 't')
						{
							$cl = 'Finish';
						}
						else
						{
							$cl = 'Un Finish';
						}
					}
					else
					{
						$cl = '-';
					} 
					if( $rs->fields['datadasar'] > 0 )
					{ 
						$sqldd = "select is_finish from ops_data_dasar where regpid = '".  $rs->fields['regpid']."'";
						$rsdd = $base->dbQuery($sqldd);
						if($rsdd->fields['is_finish'] == 't')
						{
							$dd = 'Finish';
						}
						else
						{
							$dd = 'Un Finish';
						}
					}
					else
					{
						$dd = '-';
					} 
					$tpl->assignDynamic('row', array(
						'VNO'				=>	$i++,
						'VMRN'				=>	$rs->fields['mrn'],
						'VNAMA'				=>	$rs->fields['name'],
						'VDOCTOR'			=>	$rs->fields['doctor_name'],
						'VTANGGAL_DAFTAR'	=>	$rs->fields['reg_date'],
						'VDISCHARGE_DATE'	=>	$rs->fields['discharge_date'],
						'VLAMARAWAT'		=>  $rs->fields['live'],
						'VNURSENOTE'		=>  $rs->fields['cat_per'],
						'VSOAP'				=>  $rs->fields['soap_per'],
						'VBED' 				=>  $rs->fields['bed'],
						'VCHECKLIST' 		=>  $cl ,
						'VMAINDATA' 		=>  $dd,
					));
				
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
			}
		}
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=report_nurse_statistik&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'ADM DATE'      =>  $base->getLang('Addmit Date'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
		));
		
		$this->tpl=$tpl;
	}/*}}}*/

}
?>
