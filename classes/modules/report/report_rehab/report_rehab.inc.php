<?php
/** 
  * @author Antio <antio_7@yahoo.com>
  * January 2008
*/
loadClass('dateparse');
class report_rehab extends report
{
	var $tpl = "";
	var $modname = "Report Patient Rehab";
	var $errormsg="";
	
	function report_rehab(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report_rehab: base class not loaded");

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
    		else return $this->sub_daily_report($base);
	}/*}}}*/

	function sub_daily_report($base)/*{{{*/
	{
		// $base->db->debug=true;
		$type = $this->get_var('type','Daily');
		$prn = $this->get_var('prn');
		$tpl = $base->_get_tpl('rehab_daily_report.html');
		if($prn=='xls') {
			header('content-type: application/vnd.ms-excel');
			
			if($type=='Daily') {
				header('Content-Disposition: attachment; filename=rehab_daily_report.xls');
				$tpl = $base->_get_tpl('rehab_daily_report_xls.html');
			} else {
				header('Content-Disposition: attachment; filename=rehab_monthly_report.xls');
				$tpl = $base->_get_tpl('rehab_monthly_report_xls.html');
			}
		}
		else $tpl = $base->_get_tpl('rehab_daily_report.html');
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
	  $tipe_penjamin = $this->get_var('tipe_penjamin');
    $tipe_reg = $this->get_var('tipe_reg');

    $sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION ALL
						SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
		$rsf = $base->dbQuery($sqlf);

		$sql_tipe = "SELECT 'UMUM' as name, 0 as id UNION ALL SELECT 'BPJS' as name , 1000 as id UNION ALL SELECT 'PENJAMIN' as name, 9999 as id ORDER BY id ASC ";
        $rs_tipe = $base->dbQuery($sql_tipe);
        $cb_tipe =  $rs_tipe->getMenu2('tipe_penjamin',$tipe_penjamin,true,false,0, 'id="tipe_penjamin" class="textbox"');

    $tpl->Assign(array(
    	'sid' => MYSID,
    	'cbm' => $dp->get_combo_option_month_long($m),
    	'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
    	'cbfirm' => $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
			'CB_PENJAMIN' => $cb_tipe,
    ));
    // e: filter
		
		$m = str_pad($m, 2, "0", STR_PAD_LEFT);		
		$ifirm_id = $this->get_var('ifirm_id');

		$addsql = "";
		$addsql .= $ifirm_id > 0 ? " AND r.ifirm_id = {$ifirm_id}" : "";
		
		if($tipe_penjamin != ''){
    	if($tipe_penjamin == 0 || $tipe_penjamin == 1000){
	      $addsql .= " AND COALESCE(r.ifirm_id,0)= ".$tipe_penjamin." ";
      }else{
        $addsql .= " AND COALESCE(r.ifirm_id,0) NOT IN (1000,0) ";
      }
    }


		if($type=='Daily')
		{
			$sql_1 = "SELECT
						ptl.ptiid AS ID,
						ptl.tdkname AS NAME
					FROM
						rehab_jangmed_order rjo
						JOIN rehab_medik_tindakan_list rmtl ON rmtl.jmid = rjo.jmid
						INNER JOIN poly_tdk_list ptl ON ptl.ptiid = rmtl.ptiid 
						INNER JOIN regpatient r ON r.regpid = rjo.regpid
					WHERE
						TO_CHAR( rjo.tgl_order, 'MM' ) = '{$m}' 
						AND TO_CHAR( rjo.tgl_order, 'YYYY' ) = '{$y}' 
						{$addsql}
					GROUP BY
						ptl.ptiid,
						ptl.tdkname
					ORDER BY ptl.tdkname ASC";
			$rs_1 = $base->dbquery($sql_1);	
			
			$sql_2 = "SELECT
						ptl.ptiid AS ID,
						ptl.tdkname AS NAME,
						TO_CHAR( rjo.tgl_order, 'DD' ) AS DAY,
						COUNT ( rjo.jmid ) AS COUNT 
					FROM
						rehab_jangmed_order rjo
						JOIN rehab_medik_tindakan_list rmtl ON rmtl.jmid = rjo.jmid
						INNER JOIN poly_tdk_list ptl ON ptl.ptiid = rmtl.ptiid 
						INNER JOIN regpatient r ON r.regpid = rjo.regpid
						LEFT JOIN bill_patient_row bpr ON (bpr.bill_id=rmtl.ptid AND bpr.bphid=48)
					WHERE
						TO_CHAR( rjo.tgl_order, 'MM' ) = '{$m}' 
						AND TO_CHAR( rjo.tgl_order, 'YYYY' ) = '{$y}' 
						AND bpr.bill_id IS NOT NULL
						{$addsql}
					GROUP BY
						ptl.ptiid,
						ptl.tdkname,
						TO_CHAR(
						rjo.tgl_order,
						'DD')
					ORDER BY ptl.tdkname ASC";
			$rs_2 = $base->dbquery($sql_2);	

			$number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
			$display_daily = '';
		} // e: Daily
		else
		{
			$sql_1 = "SELECT
						ptl.ptiid AS ID,
						ptl.tdkname AS NAME
					FROM
						rehab_jangmed_order rjo
						JOIN rehab_medik_tindakan_list rmtl ON rmtl.jmid = rjo.jmid
						INNER JOIN poly_tdk_list ptl ON ptl.ptiid = rmtl.ptiid 
						INNER JOIN regpatient r ON r.regpid = rjo.regpid
						LEFT JOIN bill_patient_row bpr ON (bpr.bill_id=rmtl.ptid AND bpr.bphid=48)
					WHERE
						TO_CHAR( rjo.tgl_order, 'YYYY' ) = '{$y}' AND bpr.bill_id IS NOT NULL
						{$addsql}
					GROUP BY
						ptl.ptiid,
						ptl.tdkname
					ORDER BY ptl.tdkname ASC";
			$rs_1 = $base->dbquery($sql_1);

			$sql_2 = "SELECT
						ptl.ptiid AS ID,
						ptl.tdkname AS NAME,
						TO_CHAR( rjo.tgl_order, 'MM' ) AS DAY,
						COUNT ( rjo.jmid ) AS COUNT,
						SUM(CASE WHEN DATE(rjo.tgl_order) <= DATE(now()) THEN 1 ELSE 0 END) as ytd
					FROM
						rehab_jangmed_order rjo
						JOIN rehab_medik_tindakan_list rmtl ON rmtl.jmid = rjo.jmid
						INNER JOIN poly_tdk_list ptl ON ptl.ptiid = rmtl.ptiid 
						INNER JOIN regpatient r ON r.regpid = rjo.regpid
						LEFT JOIN bill_patient_row bpr ON (bpr.bill_id=rmtl.ptid AND bpr.bphid=48)
					WHERE
						TO_CHAR( rjo.tgl_order, 'YYYY' ) = '{$y}' AND bpr.bill_id IS NOT NULL
						{$addsql}
					GROUP BY
						ptl.ptiid,
						ptl.tdkname,
						TO_CHAR(
						rjo.tgl_order,
						'MM')
					ORDER BY ptl.tdkname ASC";
			$rs_2 = $base->dbquery($sql_2);

			$number_of_days = 12;
			$display_daily = 'none';
		} // e: monthly

		$r = array(); $ritem = array(); $ytd = array(); $s = 0;
		while(!$rs_1->EOF) 
		{
			$ritem[$s]['id'] = $rs_1->fields['id'];
			$ritem[$s]['name'] = $rs_1->fields['name'];
			$s++;
			$rs_1->moveNext();
		}	
		
		while(!$rs_2->EOF) 
		{
			$r[$rs_2->fields['id']][$rs_2->fields['day']] = $rs_2->fields['count'];
			$ytd[$rs_2->fields['id']] += $rs_2->fields['ytd'];
			$s++;
			$rs_2->moveNext();
		}	

		// echo "<pre>".print_r($ritem)."</pre>";

		if(is_array($ritem) && count($ritem) > 0) 
		{
			$no = 1; $total = 0; $dtotal = array();
			foreach($ritem as $k => $v)
			{				
				$subtotal = 0; $wnumber = 1; $wcount = 0; $rw = array();
				for($day=1;$day<=$number_of_days;$day++)
				{
					$vday = str_pad($day, 2, "0", STR_PAD_LEFT);
					$tpl1->assignDynamic('row_d', array(
						'vd' => $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0
					));

					$dtotal[$vday] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
					$subtotal += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
					$total += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
					$tpl1->parseConcatDynamic('row_d');

					// s: generate array weekly
					$rw['wcount'][$wcount] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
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
				$wtotal = array();
				foreach($rw['weekly'] as $wk => $wv) 
				{
					$tpl1->assignDynamic('row_w', array(
						'vw' => $rw['wcount'][$wk]
					));
					$wtotal[$wk] += $rw['wcount'][$wk];
					$tpl1->parseConcatDynamic('row_w');
				}
				// e: result weekly

				$tpl->assignDynamic('row', array(
					'vno' => $no++,
					'vpelayanan' => $v['name'],					
					'vd_subtotal' => $type=='Daily' ? $subtotal : $ytd[$v['id']]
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
					'fw' => $wtotal[$wk]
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
			'type' => $type
		));

		$this->tpl=$tpl;
	}/*}}}*/

}
?>
