<?php
/** 
  * @author Iwan S <deon_tom@yahoo.com>
  * September 2007
*/
loadClass('dateparse');
class report_persenicd extends report
{
	var $tpl = "";
	var $modname = "Report Persentase ICD";
	var $errormsg="";
	
	function report_persenicd(&$base,$submenu="")/*{{{*/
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
    		else return $this->sub_report_persenicd($base);
	}/*}}}*/
	
  	function sub_report_persenicd($base)/*{{{*/
  	{
  		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_persentaseicd.xls');
			$tpl=$base->_get_tpl('report_persentaseicd_exel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_persentaseicd.html');
		}
		$this->info_rs($base, $tpl);
		
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
	
		$d	= $this->get_var('d',date("d"));				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d"));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
						
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
		$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
		
		
		$start = mktime(0, 0, 0, $m, $d, $y); 
		$end =  mktime(0, 0, 0, $mm, $dd, $yy); 
	
		$tpl->assign(array(
			'D'			=> $dp->get_combo_option_date($d),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
			));
		
		
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link = "&mod=sensus_bulanan_rawatjalan";
			$link_excel = "print2.php?mod=sensus_bulanan_rawatjalan";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			$link_excel = "print2.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	$link_excel .= $add_link;
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
		
		$dt = $this->fill_date_options($base,$tpl);			
		
		$tg = $start;
		$i =1;
		$tall = $tallip = $ticdip = $tnicdip = 0;
		$tallop = $ticdop = $tnicdop = 0;
		while($tg <= $end) 
		{
		
			$sql = "SELECT persentasi_icd('".date("d-m-Y",$tg)."') as text";
			// $base -> db -> debug = true;
			$rs = $base->dbQuery($sql);		
			// $base -> db -> debug = false;
			$hari_english=date('D',$tg);
			switch($hari_english)
			{
				case 'Mon': $hari_ind=$base->getlang('Senin');
						    break;
				case 'Tue': $hari_ind=$base->getlang('Selasa');
							break;
				case 'Wed':	$hari_ind=$base->getlang('Rabu');
							break;
				case 'Thu':	$hari_ind=$base->getlang('Kamis');
							break;
				case 'Fri':	$hari_ind=$base->getlang('Jum\'at');
							break;
				case 'Sat': $hari_ind=$base->getlang('Sabtu');
							break;
				case 'Sun':	$hari_ind=$base->getlang('Minggu');
							break;			
			
			}
			if($rs-> EOF)
			{
				$tpl->assign('row' , '<tr bgcolor="#F5F5F5" align="center"><td colspan="10">Data Tidak Ditemukan</td></tr>');
			}
			else
			{
				
				$textall = explode(':', $rs->fields['text']);
				
				$tpl->assignDynamic('row', array(
					'NO'			=>	$i++,
					'VDATE'			=>	date("d-m-Y",$tg),
					'VDAYS'			=>	$hari_ind,
					'VALL'			=> 	"<a href=\"?mod=report_persenicdd&cmd=detail&mode=1&date=$tg&SID=".MYSID."\" 
						onClick=\"NewWindow(this.href,'AllDetail','900','650','yes');return false;\">".$textall[0]."</a>",
					'VALLIP'		=>	"<a href=\"?mod=report_persenicdd&cmd=detail&mode=2&date=$tg&SID=".MYSID."\" 
						onClick=\"NewWindow(this.href,'AllDetail','900','650','yes');return false;\">".$textall[1]."</a>",
					'VICDIP'		=>	"<a href=\"?mod=report_persenicdd&cmd=detail&mode=3&date=$tg&SID=".MYSID."\" 
						onClick=\"NewWindow(this.href,'AllDetail','900','650','yes');return false;\">".$textall[2]."</a>",
					'VNOIP'			=>	"<a href=\"?mod=report_persenicdd&cmd=detail&mode=4&date=$tg&SID=".MYSID."\" 
						onClick=\"NewWindow(this.href,'AllDetail','900','650','yes');return false;\">".$textall[3]."</a>",
					'PERSENIP'		=>	round($textall[4],2)."%",
					'VALLOP'		=>	"<a href=\"?mod=report_persenicdd&cmd=detail&mode=5&date=$tg&SID=".MYSID."\" 
						onClick=\"NewWindow(this.href,'AllDetail','900','650','yes');return false;\">".$textall[5]."</a>",
					'VICDOP'		=>	"<a href=\"?mod=report_persenicdd&cmd=detail&mode=6&date=$tg&SID=".MYSID."\" 
						onClick=\"NewWindow(this.href,'AllDetail','900','650','yes');return false;\">".$textall[6]."</a>",
					'VNOOP' 		=>	"<a href=\"?mod=report_persenicdd&cmd=detail&mode=7&date=$tg&SID=".MYSID."\" 
						onClick=\"NewWindow(this.href,'AllDetail','900','650','yes');return false;\">".$textall[7]."</a>",
					'PERSENOP'		=>	round($textall[8],2)."%",
				));
				$tall = (int)$textall[0] + $tall ;
				$tallip = (int)$textall[1] + $tallip ;
				$ticdip = (int)$textall[2] + $ticdip;
				$tnicdip = (int)$textall[3] + $tnicdip;
				$tallop = (int)$textall[5] + $tallop;
				$ticdop = (int)$textall[6] + $ticdop ;
				$tnicdop = (int)$textall[7] +$tnicdop;
			}
			$tpl->parseConcatDynamic('row');
			$tg = mktime(0, 0, 0, $m, date('d',$tg)+1, $y); ;
				
		}
		
	 	if($ticdip != 0)
		{
			$tpericdip = ($ticdip/$tallip) *100;
		}
		else
		{
			$tpericdip = 0;
		}
		if($ticdop != 0)
		{
			$tpericdop = ($ticdop/$tallop) *100;
		}
		else
		{
			$tpericdop = 0;
		}
			
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=report_persenicdd&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&dd='.$this->get_var('dd').'&mm='.$this->get_var('mm').'&yy='.$this->get_var('yy').'&is_excel=1&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'ICD PERCENTAGE REPORT'	=>	$base->getLang('ICD PERCENTAGE REPORT'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'OUTPATIENT'	=>	$base->getLang('Rawat Jalan')." (Include UGD)",
			'INPATIENT'		=>	$base->getLang('Rawat Inap'),
			'DATE'			=>	$base->getLang('Tanggal'),
			'DAYS'			=>	$base->getLang('Hari'),
			'#ALL'			=>	$base->getLang('# Semua'),
			'#ICD'			=>	$base->getLang('# ICD'),
			'#ALL PATIENT'	=>  $base->getLang('# ALL PATIENT'),
			'WICD'			=>	$base->getLang('Dengan ICD'),
			'WOICD'			=>	$base->getLang('Tanpa ICD'),
			'PERCENTAGE'	=>	$base->getLang('Persentase'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'			=>	$tipe,
			'SID'			=>	MYSID,
			'Tampil'		=>  $base->getLang('Tampil'),
			'Tutup'			=>  $base->getLang('Tutup'),
			'VTALL'			=> 	$tall,
			'VTALLIP'		=>	$tallip ,
			'VTICDIP'		=>	$ticdip,
			'VTNOIP'		=>	$tnicdip,
			'VTALLOP'		=>	$tallop,
			'VTICDOP'		=>	$ticdop,
			'VTNOOP' 		=>	$tnicdop,
			'VTPERICDIP'	=>	round($tpericdip,2)."%",
			'VTPERICDOP'	=>	round($tpericdop,2)."%",
		));
		
		$this->tpl=$tpl;
	}/*}}}*/
	
	function sub_detail($base)/*{{{*/
  	{
		$mode = $this->get_var('mode');
		$date = $this->get_var('date');
		
		$tpl=$base->_get_tpl('popup_detail_icd.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$sql = '';
		
		if($mode == '1')
		{
			$sql = "select format_rm(a.pid) as mrn,get_name(a.pid) as name,a.reg_date as regdate,get_doctor_name(a.doctor_id) as doctor,a.discharge_date as disdate, get_department_name(a.current_dept_nr) as department,a.reg_type as reg, a.a_counter as acounter,a.v_counter as vcounter ,(select b.room_location from hotel_room b, hotel_bed c where c.hbid = a.current_bed_nr and c.hrid = b.hrid) as room,(select c.bed_prefix from hotel_bed c where c.hbid = a.current_bed_nr) as bed from regpatient a where	(a.current_dept_nr  in (select did from department where dept_type = '0')
					or a.current_dept_nr = '5')
                    and date(a.discharge_date) = '".date("d-m-y",$date)."'";
		}
		else if($mode == '2')
		{
			$sql = "select format_rm(a.pid) as mrn,get_name(a.pid) as name,a.reg_date as regdate,get_doctor_name(a.doctor_id) as doctor,a.discharge_date as disdate, get_department_name(a.current_dept_nr) as department,a.reg_type as reg, a.a_counter as acounter,a.v_counter as vcounter ,(select b.room_location from hotel_room b, hotel_bed c where c.hbid = a.current_bed_nr and c.hrid = b.hrid) as room,(select c.bed_prefix from hotel_bed c where c.hbid = a.current_bed_nr) as bed from regpatient a where	(a.current_dept_nr  = '5')
                    and date(a.discharge_date) = '".date("d-m-y",$date)."'";
		}
		else if($mode == '3')
		{
			$sql = "select format_rm(a.pid) as mrn,get_name(a.pid) as name,a.reg_date as regdate,get_doctor_name(a.doctor_id) as doctor,a.discharge_date as disdate, get_department_name(a.current_dept_nr) as department,a.reg_type as reg, a.a_counter as acounter,a.v_counter as vcounter ,(select b.room_location from hotel_room b, hotel_bed c where c.hbid = a.current_bed_nr and c.hrid = b.hrid) as room,(select c.bed_prefix from hotel_bed c where c.hbid = a.current_bed_nr) as bed from regpatient a where	a.regpid in (SELECT  distinct(a.regpid)
				 	FROM 	patient_icd a
					WHERE	a.regpid in(SELECT b.regpid
					FROM 	regpatient b
					WHERE	b.current_dept_nr  = '5'
			       and date(b.discharge_date) =  '".date("d-m-y",$date)."'))";
		}
		else if($mode == '4')
		{
			$sql = "select format_rm(a.pid) as mrn,get_name(a.pid) as name,a.reg_date as regdate,get_doctor_name(a.doctor_id) as doctor,a.discharge_date as disdate, get_department_name(a.current_dept_nr) as department,a.reg_type as reg, a.a_counter as acounter,a.v_counter as vcounter ,(select b.room_location from hotel_room b, hotel_bed c where c.hbid = a.current_bed_nr and c.hrid = b.hrid) as room,(select c.bed_prefix from hotel_bed c where c.hbid = a.current_bed_nr) as bed from regpatient a where	a.regpid in ( SELECT a.regpid
				 	FROM 	regpatient a
					WHERE	a.current_dept_nr = '5'
					and   date(a.discharge_date) =  '".date("d-m-y",$date)."'
                    and a.regpid not in(SELECT a.regpid
					FROM 	patient_icd a,regpatient b
					WHERE	b.current_dept_nr  = '5'
					and a.regpid = b.regpid
					  and date(b.discharge_date) =  '".date("d-m-y",$date)."'))";
		}
		else if($mode == '4')
		{
			$sql = "select format_rm(a.pid) as mrn,get_name(a.pid) as name,a.reg_date as regdate,get_doctor_name(a.doctor_id) as doctor,a.discharge_date as disdate, get_department_name(a.current_dept_nr) as department,a.reg_type as reg, a.a_counter as acounter,a.v_counter as vcounter ,(select b.room_location from hotel_room b, hotel_bed c where c.hbid = a.current_bed_nr and c.hrid = b.hrid) as room,(select c.bed_prefix from hotel_bed c where c.hbid = a.current_bed_nr) as bed from regpatient a where	a.regpid in ( SELECT a.regpid
				 	FROM 	regpatient a
					WHERE	a.current_dept_nr = '5'
					and   date(a.discharge_date) =  '".date("d-m-y",$date)."'
                    and a.regpid not in(SELECT a.regpid
					FROM 	patient_icd a,regpatient b
					WHERE	b.current_dept_nr  = '5'
					and a.regpid = b.regpid
					  and date(b.discharge_date) =  '".date("d-m-y",$date)."'))";
		}
		else if($mode == '5')
		{
			$sql = "select format_rm(a.pid) as mrn,get_name(a.pid) as name,a.reg_date as regdate,get_doctor_name(a.doctor_id) as doctor,a.discharge_date as disdate, get_department_name(a.current_dept_nr) as department,a.reg_type as reg, a.a_counter as acounter,a.v_counter as vcounter ,(select b.room_location from hotel_room b, hotel_bed c where c.hbid = a.current_bed_nr and c.hrid = b.hrid) as room,(select c.bed_prefix from hotel_bed c where c.hbid = a.current_bed_nr) as bed from regpatient a where	a.regpid in ( SELECT a.regpid
					FROM 	regpatient a
					WHERE	a.current_dept_nr  in (select did from department where dept_type = '0')
					AND a.is_inpatient='f'
					and a.pid != '0'
					  and date(a.discharge_date) =  '".date("d-m-y",$date)."')";
		}
		else if($mode == '6')
		{
			$sql = "select format_rm(a.pid) as mrn,get_name(a.pid) as name,a.reg_date as regdate,get_doctor_name(a.doctor_id) as doctor,a.discharge_date as disdate, get_department_name(a.current_dept_nr) as department,a.reg_type as reg, a.a_counter as acounter,a.v_counter as vcounter ,(select b.room_location from hotel_room b, hotel_bed c where c.hbid = a.current_bed_nr and c.hrid = b.hrid) as room,(select c.bed_prefix from hotel_bed c where c.hbid = a.current_bed_nr) as bed from regpatient a where	a.regpid in (SELECT distinct(a.regpid)
				 	FROM 	patient_icd a
					WHERE	a.regpid in(SELECT b.regpid
					FROM 	regpatient b
					WHERE	b.current_dept_nr  in (select did from department where dept_type = '0')
					AND b.is_inpatient='f'
					and b.pid != '0'
					and date(b.discharge_date) =  '".date("d-m-y",$date)."'))";
		}
		else if($mode == '7')
		{
			$sql = "select format_rm(a.pid) as mrn,get_name(a.pid) as name,a.reg_date as regdate,get_doctor_name(a.doctor_id) as doctor,a.discharge_date as disdate, get_department_name(a.current_dept_nr) as department,a.reg_type as reg, a.a_counter as acounter,a.v_counter as vcounter ,(select b.room_location from hotel_room b, hotel_bed c where c.hbid = a.current_bed_nr and c.hrid = b.hrid) as room,(select c.bed_prefix from hotel_bed c where c.hbid = a.current_bed_nr) as bed from regpatient a where	a.regpid in ( SELECT a.regpid 
				 	FROM 	regpatient a
					WHERE	a.is_inpatient='f'
					and a.pid != '0'
                    and a.current_dept_nr  in (select did from department where dept_type = '0')
					and   date(a.discharge_date) =  '".date("d-m-y",$date)."'
                    and a.regpid not in(SELECT a.regpid
					FROM 	patient_icd a,regpatient b
					WHERE b.current_dept_nr  in (select did from department where dept_type = '0')
					AND b.is_inpatient='f'
					and b.pid != '0'
					and a.regpid = b.regpid
                    and date(b.discharge_date) =  '".date("d-m-y",$date)."'))";
		}
		
		$rs = $base->dbQuery($sql);		
		$i =1;
		if($rs-> EOF)
		{
			$tpl->assign('row' , '<tr bgcolor="#F5F5F5" align="center"><td colspan="10">Data Tidak Ditemukan</td></tr>');
		}
		else
		{
			while(!$rs-> EOF) 
			{
				if($rs->fields['reg'] == 'A')
				{
					$counter = $rs->fields['reg'] .$rs->fields['acounter'] ;
					$room = $rs->fields['room']. "/ " .$rs->fields['bed'];
				}
				else if($rs->fields['reg'] == 'V')
				{
					$counter = $rs->fields['reg'] .$rs->fields['vcounter'] ;
					$room = "-";
				}
			
				$tpl->assignDynamic('row', array(
						'NO'			=>	$i++,
						'VMRN'			=>	$rs->fields['mrn'],
						'VNAME'			=>	$rs->fields['name'],
						'VDATEREG'		=> 	$dp->dbtstamp2string($rs->fields['regdate']),
						'VDOC'			=>	$rs->fields['doctor'],
						'VDATEDIS'		=>	$dp->dbtstamp2string($rs->fields['disdate']),
						'VDEPT'			=>	$rs->fields['department'],
						'VROOM'			=>	$room,
						'VCOUNTER'		=>	$counter,
						));
					
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
			}
		}
		
		$tpl->assign(array(
			'Tutup'			=>  $base->getLang('Tutup'),
		));
		
		$this->tpl=$tpl;
	}/*}}}*/
	

}
?>
