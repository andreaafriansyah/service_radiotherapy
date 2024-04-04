<?php
/**
  * @author Antio <antio_7@yahoo.com>
   
*/
loadClass('dateparse');
class report extends MasterData_SuportService
{
  	var $modname = 'Report Suport Service';
	
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		$func = "sub_".$submenu;
		if(method_exists($this,$func))
		{
			return $this->$func($base);
		}
		else
		{
			die("controller : no submenu '".$submenu."'");
		}
	} /*}}}*/
	
	function sub_report_complain_suportservice($base)
	{
		$is_excel = $this->get_var('is_excel');
		
		if ($is_excel == 1) 
		{
			$tpl=$base->_get_tpl('report_complain_ss.html');
			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_complain_ss.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_complain_ss.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);			
		$sql = "select a.report,a.date_finish,a.date_complain,a.is_cito,a.complain_user,
				a.is_finish,a.work_note,b.name as loc,b.floor,c.name as unit
				from complain_suport_service a, location b, cost_center c
				where a.lid = b.lid and a.ccid = c.ccid
							AND date(a.date_complain) >= '{$dt['start']}'
							AND date(a.date_complain) <= '{$dt['end']}'
							";
		$rs = $base->dbQuery($sql);
		
				
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
				$date = explode(' ', $rs->fields['date_complain']);				
				$time_x = explode(':', $date[1]);
				$time1 = $time_x[0].':'.$time_x[1];
				$complain_date = $dp->dbtstamp2string($date[0]);
				
				$date = explode(' ', $rs->fields['date_finish']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$finish_date = $dp->dbtstamp2string($date[0]);
				
				if($rs->fields['is_cito'] == 't') {
					$cito= "true";
				} 
				else 
				{
					$cito= "false";
				}
				
				if($rs->fields['is_finish'] == 't') {
					$finish= "true";
				} 
				else 
				{
					$finish= "false";
				}
		
				
				$tpl->assignDynamic('row', array(
					'VNO'			=>	$i++,
					'VCOMPLAINDATE'	=>	$complain_date.' - '.$time1,	
					'VNAME'			=>	$rs->fields['complain_user'],
					'VCOMPLAIN'		=>	$rs->fields['report'],
					'VCITO'			=>	$cito,
					'VLOC'			=>	$rs->fields['loc'].' / '. $rs->fields['floor'],
					'VUNIT'			=>	$rs->fields['unit'],
					'VFINISH'		=>	$finish,	
					'VDATEFINISH'	=>	$finish_date.' - '.$time,	
					'VNOTEFINISH'	=>	$rs->fields['work_note'],
				));
				
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
	
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=masterdata_suportservice_report&cmd=report_complain_suportservice&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'PERIODA'		=>	$base->getLang('Perioda'),
			'COMLAIN'		=>	$base->getLang('Note'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'UNIT'			=>	$base->getLang('Unit'),
			'USER COMPLAIN'	=>	$base->getLang('Nama'),
			'COMPLAIN'		=>	$base->getLang('Complain'),
			'CITO'			=>	$base->getLang('Darurat'),
			'Tutup'			=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'SID'			=>	MYSID,
			'NO'			=>	$base->getLang('No'),
			'DATE FINISH'	=>	$base->getLang('Tgl. Finish'),
			'COMPLAIN DATE'	=>	$base->getLang('Tgl. Complain'),
			'LOCATION'		=>	$base->getLang('Location'),
			'FINISH'		=>	$base->getLang('Finish'),
			'FINISH NOTE'	=>	$base->getLang('Note finish'),

		));
		
		$this->tpl=$tpl;	
    }
	

}
?>
