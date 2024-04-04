<?php
/** 
  * @author Benetto <haekal@terakorp.com>
  * Agustus 2018
*/
loadClass('dateparse');
class report_endoscopy extends report
{
	var $tpl = "";
	var $modname = "Report Patient Endoscopy";
	var $errormsg="";
	
	function report_endoscopy(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report.report_endoscopy: base class not loaded");

    		//run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("report.report_endoscopy: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
  	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_daily_report($base);
	}/*}}}*/
	
	function sub_daily_report($base)/*{{{*/
	{
		$type = $this->get_var('type','Daily');
		$prn = $this->get_var('prn');
		$tpl = $base->_get_tpl('endoscopy_daily_report.html');
		if($prn=='xls') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=endoscopy_daily_report.xls');
			if($type=='Daily') $tpl = $base->_get_tpl('endoscopy_daily_report_xls.html');
			else $tpl = $base->_get_tpl('endoscopy_monthly_report_xls.html');
		}
		else $tpl = $base->_get_tpl('endoscopy_daily_report.html');
		$tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('row_d');
		$tplw =& $tpl1->defineDynamicBlock('row_w');
		$dp = new dateparse;

		// s: filter
		$m = $this->get_var('m');    
    if ($m) $y = $this->get_var('y');
    if (!$m) $m = date("m");    
    if (!$y) $y = date("Y");
    $ifirm_id = $this->get_var('ifirm_id');

    $sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION ALL
						SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
		$rsf = $base->dbQuery($sqlf);

    $tpl->Assign(array(
    	'sid' => MYSID,
    	'cbm' => $dp->get_combo_option_month_long($m),
    	'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
    	'cbfirm' => $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
      'Tanggal' => $type=='Daily' ? $base->getLang('Tanggal') : $base->getLang('Bulan'),
      'selected_daily' => $type=='Daily' ? 'selected' : '',
      'selected_monthly' => $type=='Daily' ? '' : 'selected',
      'type_report' => $type,
    ));
    // e: filter
		
		$m = str_pad($m, 2, "0", STR_PAD_LEFT);		
		$ifirm_id = $this->get_var('ifirm_id');

		$addsql = "";
		$addsql .= $ifirm_id > 0 ? " AND ad.ifirm_id = {$ifirm_id}" : "";

		if($type=='Daily')
		{
      $sql = "SELECT ac.ptiid as id, ac.tdkname as name,
                TO_CHAR(aa.tgl_tindakan, 'DD') as day, SUM(aa.jumlah) as count
              FROM patient_tindakan aa
                  INNER JOIN poly_tdk_tarif ab ON ab.pttid = aa.pttid
                  INNER JOIN poly_tdk_list ac on ab.ptiid = ac.ptiid
                  INNER JOIN poly_tdk_list_sub ae ON ae.ptiid = ac.ptiid
                  INNER JOIN poly_tdk_sub af ON af.ptsid = ae.ptsid
                  INNER JOIN department ag ON ag.did=af.did
                  INNER JOIN regpatient ad ON ad.regpid = aa.regpid  
              WHERE ag.dept_type='1' AND ag.is_dept_list='3' AND ag.dept_code = 'Endoscopy' AND 
                    TO_CHAR(aa.tgl_tindakan,'MM') = '{$m}' AND TO_CHAR(aa.tgl_tindakan,'YYYY') = '{$y}' {$addsql}
              GROUP BY ac.ptiid, ac.tdkname, TO_CHAR(aa.tgl_tindakan, 'DD')
              ORDER BY TO_CHAR(aa.tgl_tindakan, 'DD')";
			$rs = $base->dbquery($sql);			

			$number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
			$display_daily = '';
		} // e: Daily
		else
		{
			$sql = "SELECT ac.ptiid as id, ac.tdkname as name, 
								TO_CHAR(aa.tgl_tindakan, 'MM') as day, SUM(aa.jumlah) as count,
    						SUM(CASE WHEN DATE(aa.tgl_tindakan) <= DATE(now()) THEN 1 ELSE 0 END) as ytd
							FROM patient_tindakan aa
								INNER JOIN poly_tdk_tarif ab ON ab.pttid = aa.pttid
								INNER JOIN poly_tdk_list ac on ab.ptiid = ac.ptiid
                INNER JOIN poly_tdk_list_sub ae ON ae.ptiid = ac.ptiid
                INNER JOIN poly_tdk_sub af ON af.ptsid = ae.ptsid
                INNER JOIN department ag ON ag.did=af.did
								INNER JOIN regpatient ad ON ad.regpid = aa.regpid
							WHERE ag.dept_type='1' AND ag.is_dept_list='3' AND ag.dept_code = 'Endoscopy' AND 
                    TO_CHAR(aa.tgl_tindakan,'YYYY') = '{$y}' {$addsql}
							GROUP BY ac.ptiid, ac.tdkname, TO_CHAR(aa.tgl_tindakan, 'MM')
							ORDER BY TO_CHAR(aa.tgl_tindakan, 'MM')";
			$rs = $base->dbquery($sql);

			$number_of_days = 12;
			$display_daily = 'none';
		} // e: monthly

		$r = array(); $ritem = array(); $ytd = array(); $s = 0;
		while(!$rs->EOF) 
		{
      $ritem[$rs->fields['id']] = $rs->fields['name'];
			$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
			$ytd[$rs->fields['id']] += $rs->fields['ytd'];
			$s++;
			$rs->moveNext();
    }

		if(is_array($ritem) && count($ritem) > 0) 
		{
			$no = 1; $total = 0; $dtotal = array();
			foreach($ritem as $id => $name)
			{			
				$subtotal = 0; $wnumber = 1; $wcount = 0; $rw = array();
				for($day=1;$day<=$number_of_days;$day++)
				{
					$vday = str_pad($day, 2, "0", STR_PAD_LEFT);
					$tpl1->assignDynamic('row_d', array(
						'vd' => $r[$id][$vday] ? $r[$id][$vday] : 0
					));

					$dtotal[$vday] += $r[$id][$vday] ? $r[$id][$vday] : 0;
					$subtotal += $r[$id][$vday] ? $r[$id][$vday] : 0;
					$total += $r[$id][$vday] ? $r[$id][$vday] : 0;
					$tpl1->parseConcatDynamic('row_d');

					// s: generate array weekly
					$rw['wcount'][$wcount] += $r[$id][$vday] ? $r[$id][$vday] : 0;
					if($wnumber == 1) $rw['weekly'][$wcount] .= $day . '~';

					if($wnumber <= 7)	{
						$wnumber++;
					}

					if($wnumber > 7) {
						$rw['weekly'][$wcount] .= $day;
						$wcount++;
						$wnumber=1;
					}
					// e: generate array weekly
				}

				$rw['weekly'][$wcount] .= $day - 1;

				// s: result weekly
				//$wtotal = array();
				foreach($rw['weekly'] as $wk => $wv) 
				{
					$tpl1->assignDynamic('row_w', array(
						'vw' => $rw['wcount'][$wk]
					));

					$wtotal[$wv] += $rw['wcount'][$wk];
					$tpl1->parseConcatDynamic('row_w');
				}
				// e: result weekly

				$tpl->assignDynamic('row', array(
					'vno' => $no++,
					'vpelayanan' => $name,					
					'vd_subtotal' => $type=='Daily' ? $subtotal : $ytd[$id]
				));

				$tpl->parseConcatDynamic('row');
				$tpl2->emptyParsedPage(); // ngosongin yg row_d
				$tplw->emptyParsedPage(); // ngosongin yg row_w
			}
		} else { // jika tidak ada data
			$tpl1->assignDynamic('row_d', array(
				'vd' => ''
			));

			$tpl1->assignDynamic('row_w', array(
				'vw' => ''
			));

			$tpl->assignDynamic('row', array(
				'vno' => '',
				'vpelayanan' => '',
				'vd_subtotal' => ''
			));

			$tpl->parseConcatDynamic('row');
		}

		for($day=1;$day<=$number_of_days;$day++)
		{
			$vday = str_pad($day, 2, "0", STR_PAD_LEFT);
			$tpl->assignDynamic('head_d', array(
				'd' => $vday
			));

			$tpl->parseConcatDynamic('head_d');
			
			$tpl->assignDynamic('foot_d', array(
				'fd' => $dtotal[$vday]
			));

			$tpl->parseConcatDynamic('foot_d');
		}

		// s: header weekly
		if(is_array($rw) && count($rw) > 0)
		{
			foreach($rw['weekly'] as $wk => $wv) 
			{
				$tpl->assignDynamic('head_w', array(
					'w' => $wv
				));

				$tpl->parseConcatDynamic('head_w');

				$tpl->assignDynamic('foot_w', array(
					'fw' => $wtotal[$wv]
				));

				$tpl->parseConcatDynamic('foot_w');
			}
		} else {
			$tpl->assignDynamic('head_w', array(
				'w' => '-'
			));

			$tpl->assignDynamic('foot_w', array(
				'fw' => '-'
			));
		}
		// e: header weekly
		
		$tpl->assign(array(
			'colspan' => $number_of_days,
			'colspan_weekly' => count($rw['weekly']),
			'display_daily' => $display_daily,
			'fd_total'	=> $total,
			'Total' => $type=='Daily' ? $base->getLang('Total') : $base->getLang('YTD') . ' ' . $y,
			'Daily Report' => $type=='Daily' ? $base->getLang('Daily Report') : $base->getLang('Monthly Report'),
			'vperiode' => $type=='Daily' ? ($dp->monthnamelong[ltrim($m,'0')] . ' ' . $y) : $y,
			'vifirm_name' => $ifirm_id > 0 ? $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id={$ifirm_id}") : '',
		));

		$this->tpl=$tpl;
	}/*}}}*/

}
?>
