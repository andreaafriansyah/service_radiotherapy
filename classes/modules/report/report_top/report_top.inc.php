<?php
/** 
  * @author Antio <antio_7@yahoo.com>
  * January 2008
*/
loadClass('dateparse');
class report_top extends report
{
	var $tpl = "";
	var $modname = "Report Patient VK";
	var $errormsg="";
	
	function report_top(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report_vk: base class not loaded");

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
    		else return $this->sub_report_top($base);
	}/*}}}*/

	function sub_daily_report_mcu($base)/*{{{*/
	{

		$dp = new dateparse;
		$tpl 		= $base->_get_tpl('top_filter_mcu.html');
		$m          = $this->get_var('m');    
	    if ($m) $y 	= $this->get_var('y');
	    if (!$m) $m = date("m");    
	    if (!$y) $y = date("Y");    
	    $type 		= $this->get_var('type');
		


		$result = $this->sub_show_daily_report_mcu($base);		

	    $tpl->Assign(array(
	    	'sid' => MYSID,
	    	'cbm' => $dp->get_combo_option_month_long($m),
	    	'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
	    	'RESULT' => $result,
	    	'RESULT2' => $result2,
	    	'type' => $type,
	    	'chk_daily' => ($type=='Daily')?'selected="selected"':'',
	    	'chk_monthly' => ($type=='Monthly')?'selected="selected"':'',
	    ));    

		$this->tpl=$tpl;

	}

	function sub_show_daily_report_mcu($base){
		$tpl=$base->_get_tpl('top_daily_report.html');
		#$base->db->debug=true;
		$type 		= $this->get_var('type','Daily');
		$tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('row_d');
		$tplw =& $tpl1->defineDynamicBlock('row_w');
		$dp = new dateparse;

		$m = str_pad($this->get_var('m',date("m")), 2, "0", STR_PAD_LEFT);
		$y = $this->get_var('y',date("Y"));

		if($type=='Daily')
		{
			$sql = "SELECT data_kunjungan.tipe_pasien AS id
						 , (CASE WHEN data_kunjungan.tipe_pasien = 0 THEN 'PERSONAL' 
					        ELSE 'INSURANCE & COMPANY' END) AS name
					     , TO_CHAR(data_kunjungan.reg_date, 'DD') as day
					     , count(data_kunjungan.pid) AS count
					FROM (

						SELECT a.pid
					         , a.reg_date
					         , (
					                CASE WHEN a.ifirm_id IS NULL THEN 1 
					                ELSE 0 END
					           ) AS tipe_pasien
					    FROM regpatient a 
					    WHERE a.current_dept_nr = '27' AND  TO_CHAR(a.reg_date,'MM') = '{$m}' AND TO_CHAR(a.reg_date,'YYYY') = '{$y}' AND a.is_inpatient = 'f'

					) AS data_kunjungan
					GROUP BY data_kunjungan.tipe_pasien, TO_CHAR(data_kunjungan.reg_date, 'DD')
					ORDER BY data_kunjungan.tipe_pasien DESC, TO_CHAR(data_kunjungan.reg_date, 'DD')";
			$rs = $base->dbquery($sql);			

			$number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
			$display_daily = '';

			$r = array(); $ritem = array(); $ytd = array(); 

			$rs2 = $base->dbquery("SELECT '1' AS id, 'PERSONAL' AS name
								   UNION ALL
								   SELECT '0' AS id, 'INSURANCE & COMPANY' AS name");

			while(!$rs2->EOF) 
			{
				$ritem[] = $rs2->fields;
				
				$rs2->moveNext();
			}

			#print_r($ritem);


			while(!$rs->EOF) 
			{

				$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
				$ytd[$rs->fields['id']] += $rs->fields['ytd'];
				$s++;
				$rs->moveNext();
			}	

		}else{

			$sql = "SELECT data_kunjungan.tipe_pasien AS id
						 , (CASE WHEN data_kunjungan.tipe_pasien = 0 THEN 'PERSONAL' 
					        ELSE 'INSURANCE & COMPANY' END) AS name
					     , TO_CHAR(data_kunjungan.reg_date, 'MM') as day
					     , count(data_kunjungan.pid) AS count
					     , SUM(CASE WHEN DATE(data_kunjungan.reg_date) <= DATE(now()) THEN 1 ELSE 0 END) as ytd
					FROM (

						SELECT a.pid
					         , a.reg_date
					         , (
					                CASE WHEN a.ifirm_id IS NULL THEN 1 
					                ELSE 0 END
					           ) AS tipe_pasien
					    FROM regpatient a 
					    WHERE a.current_dept_nr = '27' AND TO_CHAR(a.reg_date,'YYYY') = '{$y}' AND a.is_inpatient = 'f'

					) AS data_kunjungan
					GROUP BY data_kunjungan.tipe_pasien, TO_CHAR(data_kunjungan.reg_date, 'MM')
					ORDER BY data_kunjungan.tipe_pasien DESC, TO_CHAR(data_kunjungan.reg_date, 'MM')";
			$rs = $base->dbquery($sql);

			$number_of_days = 12;
			$display_daily = 'none';

			$r = array(); $ritem = array(); $ytd = array(); 

			$rs2 = $base->dbquery("SELECT '1' AS id, 'PERSONAL' AS name
								   UNION ALL
								   SELECT '0' AS id, 'INSURANCE & COMPANY' AS name");

			while(!$rs2->EOF) 
			{
				$ritem[] = $rs2->fields;
				
				$rs2->moveNext();
			}

			#print_r($ritem);


			while(!$rs->EOF) 
			{

				$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
				$ytd[$rs->fields['id']] += $rs->fields['ytd'];
				$s++;
				$rs->moveNext();
			}	

		}

			

		#print_r($ritem);

		if(is_array($ritem) && count($ritem) > 0) 
		{
			$no = 1; $total = 0; $dtotal = array(); $wtotal = array();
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
		));   

		return $tpl->parsedPage();
	}

	function sub_daily_report_er($base)/*{{{*/
	{

		$dp = new dateparse;
		$tpl 		= $base->_get_tpl('top_filter_er.html');
		$m          = $this->get_var('m');    
	    if ($m) $y 	= $this->get_var('y');
	    if (!$m) $m = date("m");    
	    if (!$y) $y = date("Y");    
	    $type 		= $this->get_var('type');
		


		$result = $this->sub_show_daily_report_er($base);
		$result2 = $this->sub_show_daily_report_er2($base);
		

	    

	    $tpl->Assign(array(
	    	'sid' => MYSID,
	    	'cbm' => $dp->get_combo_option_month_long($m),
	    	'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
	    	'RESULT' => $result,
	    	'RESULT2' => $result2,
	    	'type' => $type,
	    	'chk_daily' => ($type=='Daily')?'selected="selected"':'',
	    	'chk_monthly' => ($type=='Monthly')?'selected="selected"':'',
	    ));    

		$this->tpl=$tpl;

	}

	function sub_show_daily_report_er2($base){
		$tpl=$base->_get_tpl('top_daily_report_er.html');
		#$base->db->debug=true;
		$type 		= $this->get_var('type');
		$tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('row_d');
		$tplw =& $tpl1->defineDynamicBlock('row_w');
		$dp = new dateparse;

		$m = str_pad($this->get_var('m'), 2, "0", STR_PAD_LEFT);
		$y = $this->get_var('y');

		if($type=='Daily')
		{
			$sql = "SELECT data_kunjungan.id, data_kunjungan.tipe_pasien AS name, TO_CHAR(data_kunjungan.reg_date, 'DD') AS day,
            COUNT(data_kunjungan.regpid) AS count
          FROM (SELECT (CASE WHEN COALESCE(b.illnes_category, a.illnes_category) = 1 THEN 1 ELSE 2 END) AS id,
              (CASE WHEN COALESCE(b.illnes_category, a.illnes_category) = 1 THEN 'SURGICAL' ELSE 'MEDICAL' END) AS tipe_pasien,
              a.reg_date, a.regpid
              FROM regpatient a
              LEFT JOIN igd_notes b ON a.regpid = b.regpid
              WHERE TO_CHAR(a.reg_date,'MM') = '$m'
                AND TO_CHAR(a.reg_date,'YYYY') = '$y'
                AND a.current_dept_nr = '18'
                AND COALESCE(b.illnes_category, a.illnes_category) > 0
              ) AS data_kunjungan
          GROUP BY data_kunjungan.id, data_kunjungan.tipe_pasien, TO_CHAR(data_kunjungan.reg_date, 'DD')
          ORDER BY data_kunjungan.tipe_pasien DESC, TO_CHAR(data_kunjungan.reg_date, 'DD')";
			$rs = $base->dbquery($sql);			

			$number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
			$display_daily = '';

			$r = array(); $ritem = array(); $ytd = array(); 

			$rs2 = $base->dbquery("SELECT '1' AS id, '-  SURGICAL' AS name
								   UNION ALL
								   SELECT '2' AS id, ' -  MEDICAL' AS name");

			while(!$rs2->EOF) 
			{
				$ritem[] = $rs2->fields;
				
				$rs2->moveNext();
			}

			#print_r($ritem);


			while(!$rs->EOF) 
			{

				$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
				$ytd[$rs->fields['id']] += $rs->fields['ytd'];
				$s++;
				$rs->moveNext();
			}	

		}else{
          $sql = "SELECT data_kunjungan.id, data_kunjungan.tipe_pasien AS name, TO_CHAR(data_kunjungan.reg_date, 'MM') AS day,
            COUNT(data_kunjungan.regpid) AS count, SUM(CASE WHEN DATE(data_kunjungan.reg_date) <= DATE(NOW()) THEN 1 ELSE 0 END) AS ytd
          FROM (SELECT (CASE WHEN COALESCE(b.illnes_category, a.illnes_category) = 1 THEN 1 ELSE 2 END) AS id,
              (CASE WHEN COALESCE(b.illnes_category, a.illnes_category) = 1 THEN 'SURGICAL' ELSE 'MEDICAL' END) AS tipe_pasien,
              a.reg_date, a.regpid
              FROM regpatient a
              LEFT JOIN igd_notes b ON a.regpid = b.regpid
              WHERE TO_CHAR(a.reg_date,'YYYY') = '$y'
                AND a.current_dept_nr = '18'
                AND COALESCE(b.illnes_category, a.illnes_category) > 0
              ) AS data_kunjungan
          GROUP BY data_kunjungan.id, data_kunjungan.tipe_pasien, TO_CHAR(data_kunjungan.reg_date, 'MM')
          ORDER BY data_kunjungan.tipe_pasien DESC, TO_CHAR(data_kunjungan.reg_date, 'MM')";
			$rs = $base->dbquery($sql);

			$number_of_days = 12;
			$display_daily = 'none';

			$r = array(); $ritem = array(); $ytd = array(); 

			$rs2 = $base->dbquery("SELECT '1' AS id, '-  SURGICAL' AS name
								   UNION ALL
								   SELECT '2' AS id, ' -  MEDICAL' AS name");

			while(!$rs2->EOF) 
			{
				$ritem[] = $rs2->fields;
				
				$rs2->moveNext();
			}

			#print_r($ritem);


			while(!$rs->EOF) 
			{

				$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
				$ytd[$rs->fields['id']] += $rs->fields['ytd'];
				$s++;
				$rs->moveNext();
			}	

		}

			

		#print_r($ritem);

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
		));   

		return $tpl->parsedPage();
	}

	function sub_show_daily_report_er($base){
		$tpl=$base->_get_tpl('top_daily_report_er.html');
		#$base->db->debug=true;
		$type 		= $this->get_var('type','Daily');
		$tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('row_d');
		$tplw =& $tpl1->defineDynamicBlock('row_w');
		$dp = new dateparse;

		$m = str_pad($this->get_var('m',date("m")), 2, "0", STR_PAD_LEFT);
		$y = $this->get_var('y',date("Y"));

		if($type=='Daily')
		{
			$sql = "SELECT data_kunjungan.id, data_kunjungan.tipe_pasien AS name,
            TO_CHAR(data_kunjungan.reg_date, 'DD') AS day,
            COUNT(data_kunjungan.regpid) AS count
          FROM (SELECT a.regpid, a.reg_date, COALESCE(b.reg_status, a.reg_status) AS reg_status,
              COALESCE(b.js_kematian, COALESCE(a.js_kematian, 'dnr')) AS js_kematian,
              (CASE WHEN COALESCE(b.reg_status, a.reg_status) = 'normal' THEN 3
              WHEN COALESCE(b.reg_status, a.reg_status) = 'sembuh' THEN 3
              WHEN COALESCE(b.reg_status, a.reg_status) = 'dead' AND COALESCE(b.js_kematian, a.js_kematian) = 'doa' THEN 4
              WHEN COALESCE(b.reg_status, a.reg_status) = 'dead' AND (COALESCE(b.js_kematian, a.js_kematian) IS NULL OR COALESCE(b.js_kematian, a.js_kematian) = 'dnr') THEN 5
              WHEN COALESCE(b.reg_status, a.reg_status) = 'rujuk' THEN 2
              WHEN COALESCE(b.reg_status, a.reg_status) = 'inpatient' THEN 1
              ELSE NULL END) AS id,
              (CASE WHEN COALESCE(b.reg_status, a.reg_status) = 'normal' THEN 'DISCHARGE'
              WHEN COALESCE(b.reg_status, a.reg_status) = 'sembuh' THEN 'DISCHARGE'
              WHEN COALESCE(b.reg_status, a.reg_status) = 'dead' AND COALESCE(b.js_kematian, a.js_kematian) = 'doa' THEN 'DOA'
              WHEN COALESCE(b.reg_status, a.reg_status) = 'dead' AND (COALESCE(b.js_kematian, a.js_kematian) IS NULL OR COALESCE(b.js_kematian, a.js_kematian) = 'dnr') THEN 'DOE'
              WHEN COALESCE(b.reg_status, a.reg_status) = 'rujuk' THEN 'REFERED'
              WHEN COALESCE(b.reg_status, a.reg_status) = 'inpatient' THEN 'HOSPITALIZATION'
              ELSE NULL END) AS tipe_pasien
            FROM regpatient a
            LEFT JOIN igd_notes b ON a.regpid = b.regpid
            WHERE TO_CHAR(a.reg_date, 'MM') = '$m'
              AND TO_CHAR(a.reg_date, 'YYYY') = '$y'
              AND a.current_dept_nr = '18'
              AND COALESCE(b.reg_status, a.reg_status) IS NOT NULL) AS data_kunjungan
          GROUP BY data_kunjungan.id, data_kunjungan.tipe_pasien, TO_CHAR(data_kunjungan.reg_date, 'DD')
          ORDER BY data_kunjungan.tipe_pasien DESC, TO_CHAR(data_kunjungan.reg_date, 'DD')";
			$rs = $base->dbquery($sql);			

			$number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
			$display_daily = '';

			$r = array(); $ritem = array(); $ytd = array(); 

			$rs2 = $base->dbquery("SELECT '1' AS id, '-  HOSPITALIZATION' AS name
								   UNION ALL
								   SELECT '2' AS id, '-  REFERED' AS name
								   UNION ALL
								   SELECT '3' AS id, '-  DISCHARGE' AS name
								   UNION ALL
								   SELECT '4' AS id, '-  DOA' AS name
								   UNION ALL
								   SELECT '5' AS id, ' -  DOE' AS name");

			while(!$rs2->EOF) 
			{
				$ritem[] = $rs2->fields;
				
				$rs2->moveNext();
			}

			#print_r($ritem);


			while(!$rs->EOF) 
			{

				$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
				$ytd[$rs->fields['id']] += $rs->fields['ytd'];
				$s++;
				$rs->moveNext();
			}	

		}else{
      $sql = "SELECT data_kunjungan.id, data_kunjungan.tipe_pasien AS name, TO_CHAR(data_kunjungan.reg_date, 'MM') AS day,
            COUNT(data_kunjungan.regpid) AS count, SUM(CASE WHEN DATE(data_kunjungan.reg_date) <= DATE(NOW()) THEN 1 ELSE 0 END) AS ytd
          FROM (SELECT a.regpid, a.reg_date, COALESCE(b.reg_status, a.reg_status) AS reg_status, COALESCE(b.js_kematian, COALESCE(a.js_kematian, 'dnr')) AS js_kematian,
              (CASE WHEN COALESCE(b.reg_status, a.reg_status) = 'normal' THEN 3
              WHEN COALESCE(b.reg_status, a.reg_status) = 'sembuh' THEN 3
              WHEN COALESCE(b.reg_status, a.reg_status) = 'dead' AND COALESCE(b.js_kematian, a.js_kematian) = 'doa' THEN 4
              WHEN COALESCE(b.reg_status, a.reg_status) = 'dead' AND (COALESCE(b.js_kematian, a.js_kematian) IS NULL OR COALESCE(b.js_kematian, a.js_kematian) = 'dnr') THEN 5
              WHEN COALESCE(b.reg_status, a.reg_status) = 'rujuk' THEN 2
              WHEN COALESCE(b.reg_status, a.reg_status) = 'inpatient' THEN 1
              ELSE NULL END) AS id,
              (CASE WHEN COALESCE(b.reg_status, a.reg_status) = 'normal' THEN 'DISCHARGE'
              WHEN COALESCE(b.reg_status, a.reg_status) = 'sembuh' THEN 'DISCHARGE'
              WHEN COALESCE(b.reg_status, a.reg_status) = 'dead' AND COALESCE(b.js_kematian, a.js_kematian) = 'doa' THEN 'DOA'
              WHEN COALESCE(b.reg_status, a.reg_status) = 'dead' AND (COALESCE(b.js_kematian, a.js_kematian) IS NULL OR COALESCE(b.js_kematian, a.js_kematian) = 'dnr') THEN 'DOE'
              WHEN COALESCE(b.reg_status, a.reg_status) = 'rujuk' THEN 'REFERED'
              WHEN COALESCE(b.reg_status, a.reg_status) = 'inpatient' THEN 'HOSPITALIZATION'
              ELSE NULL END) AS tipe_pasien
            FROM regpatient a
            LEFT JOIN igd_notes b ON a.regpid = b.regpid
            WHERE TO_CHAR(a.reg_date,'YYYY') = '$y'
              AND a.current_dept_nr = '18'
              AND COALESCE(b.reg_status, a.reg_status) IS NOT NULL) AS data_kunjungan
          GROUP BY data_kunjungan.id, data_kunjungan.tipe_pasien, TO_CHAR(data_kunjungan.reg_date, 'MM')
          ORDER BY data_kunjungan.tipe_pasien DESC, TO_CHAR(data_kunjungan.reg_date, 'MM')";
			$rs = $base->dbquery($sql);

			$number_of_days = 12;
			$display_daily = 'none';

			$r = array(); $ritem = array(); $ytd = array(); 

			$rs2 = $base->dbquery("SELECT '1' AS id, '-  HOSPITALIZATION' AS name
								   UNION ALL
								   SELECT '2' AS id, '-  REFERED' AS name
								   UNION ALL
								   SELECT '2' AS id, '-  DISCHARGE' AS name
								   UNION ALL
								   SELECT '2' AS id, '-  DOA' AS name
								   UNION ALL
								   SELECT '2' AS id, ' -  DOE' AS name");

			while(!$rs2->EOF) 
			{
				$ritem[] = $rs2->fields;
				
				$rs2->moveNext();
			}

			#print_r($ritem);


			while(!$rs->EOF) 
			{

				$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
				$ytd[$rs->fields['id']] += $rs->fields['ytd'];
				$s++;
				$rs->moveNext();
			}	

		}

			

		#print_r($ritem);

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
		));   

		return $tpl->parsedPage();
	}


	function sub_daily_report($base)/*{{{*/
	{

		$dp = new dateparse;
		$tpl 		= $base->_get_tpl('top_filter.html');
		$m          = $this->get_var('m',date('m'));    
	    if ($m) $y 	= $this->get_var('y',date('Y'));
	    if (!$m) $m = date("m");    
	    if (!$y) $y = date("Y");    
	    $type 		= $this->get_var('type','Daily');
		$this->tpl=$tpl;


		$result = $this->sub_show_daily_report($base);

		if($type!='Daily'){

			$result3 = $this->sub_show_daily_report_attandace_poli($base);

		}
		 $result2 = $this->sub_show_daily_report_poli($base);

	    

	    $tpl->Assign(array(
	    	'sid' => MYSID,
	    	'cbm' => $dp->get_combo_option_month_long($m),
	    	'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
	    	'RESULT' => $result,
	    	'RESULT2' => $result2,
	    	'RESULT3' => $result3,
	    	'chk_daily' => ($type=='Daily')?'selected="selected"':'',
	    	'chk_monthly' => ($type=='Monthly')?'selected="selected"':'',
	    ));    

		$this->tpl=$tpl;

	}

	function sub_show_daily_report_attandace_poli($base){
		$tpl=$base->_get_tpl('top_daily_attandance_report.html');
		#$base->db->debug=true;
		$type 		= $this->get_var('type','Daily');
		$tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('row_d');
		$tplw =& $tpl1->defineDynamicBlock('row_w');
		$dp = new dateparse;

		$m = str_pad($this->get_var('m',date("m")), 2, "0", STR_PAD_LEFT);
		$y = $this->get_var('y',date("Y"));

		if($type=='Daily')
		{
			$sql = "SELECT 1=1";
			$rs = $base->dbquery($sql);			

			$number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
			$display_daily = '';

			$r = array(); $ritem = array(); $ytd = array(); 

			$rs2 = $base->dbquery("SELECT '1' AS id, 'NO. OF POLICLINIC DAY' AS name
								   UNION ALL
								   SELECT '0' AS id, 'AVERAGE DAILY OUTPATIENT ATTENDANCE' AS name");

			while(!$rs2->EOF) 
			{
				$ritem[] = $rs2->fields;
				
				$rs2->moveNext();
			}

			#print_r($ritem);


			while(!$rs->EOF) 
			{

				$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
				$ytd[$rs->fields['id']] += $rs->fields['ytd'];
				$s++;
				$rs->moveNext();
			}	

		}else{

			$sql = "(SELECT data_bulan.id
						 , data_bulan.tipe_pasien::TEXT AS name 
					     , data_attandance.bulan AS day
					     , data_attandance.jumlah_hari_kerja AS count
					     , SUM(CASE WHEN data_attandance.bulan::INTEGER <= '08'::INTEGER THEN data_attandance.jumlah_hari_kerja ELSE 0 END) as ytd
					FROM (
						SELECT 1 AS id
					         , 'NO. OF POLICLINIC DAY'::TEXT AS tipe_pasien
					         , TO_CHAR(a.reg_date, 'MM') AS bulan
					    FROM regpatient a 
					    WHERE TO_CHAR(a.reg_date,'YYYY') = '".$y."'
					      AND a.current_dept_nr <> '18'
					      AND a.is_inpatient = 'f'
					    GROUP BY TO_CHAR(a.reg_date, 'MM')
					) AS data_bulan 
					JOIN (
						SELECT COUNT(data_table.hari) AS jumlah_hari_kerja
					         , data_table.bulan
					    FROM (
					        SELECT TO_CHAR(x.reg_date, 'DD') AS hari
					             , TO_CHAR(x.reg_date, 'MM') AS bulan
					        FROM regpatient x
					        WHERE TO_CHAR(x.reg_date,'YYYY') = '".$y."'
					          AND x.current_dept_nr <> '18'
					          AND x.is_inpatient = 'f'
					        GROUP BY TO_CHAR(x.reg_date, 'DD'), TO_CHAR(x.reg_date, 'MM')
					    ) AS data_table
					    GROUP BY data_table.bulan
					) data_attandance ON (data_bulan.bulan = data_attandance.bulan)
					GROUP BY data_bulan.id
						   , data_bulan.tipe_pasien
					       , data_attandance.bulan
					       , data_attandance.jumlah_hari_kerja)
					UNION ALL
					(SELECT data_bulan.id
						 , data_bulan.tipe_pasien::TEXT AS name 
					     , data_attandance.bulan AS day
					     , (data_bulan.jumlah_kunjungan / data_attandance.jumlah_hari_kerja) AS count
					     , SUM(CASE WHEN data_attandance.bulan::INTEGER <= '08'::INTEGER THEN (data_bulan.jumlah_kunjungan / data_attandance.jumlah_hari_kerja) ELSE 0 END) as ytd
					FROM (
						SELECT 2 AS id
					         , 'AVERAGE DAILY OUTPATIENT ATTENDANCE'::TEXT AS tipe_pasien
					         , TO_CHAR(a.reg_date, 'MM') AS bulan
					         , COUNT(a.regpid) AS jumlah_kunjungan
					    FROM regpatient a 
					    WHERE TO_CHAR(a.reg_date,'YYYY') = '".$y."'
					      AND a.current_dept_nr <> '18'
					      AND a.is_inpatient = 'f'
					    GROUP BY TO_CHAR(a.reg_date, 'MM')
					) AS data_bulan 
					JOIN (
						SELECT COUNT(data_table.hari) AS jumlah_hari_kerja
					         , data_table.bulan
					    FROM (
					        SELECT TO_CHAR(x.reg_date, 'DD') AS hari
					             , TO_CHAR(x.reg_date, 'MM') AS bulan
					        FROM regpatient x
					        WHERE TO_CHAR(x.reg_date,'YYYY') = '".$y."' 
					          AND x.current_dept_nr <> '18'
					          AND x.is_inpatient = 'f'
					        GROUP BY TO_CHAR(x.reg_date, 'DD'), TO_CHAR(x.reg_date, 'MM')
					    ) AS data_table
					    GROUP BY data_table.bulan
					) data_attandance ON (data_bulan.bulan = data_attandance.bulan)
					GROUP BY data_bulan.id
						   , data_bulan.tipe_pasien
					       , data_attandance.bulan
					       , data_attandance.jumlah_hari_kerja
					       , data_bulan.jumlah_kunjungan)";
			$rs = $base->dbquery($sql);

			$number_of_days = 12;
			$display_daily = 'none';

			$r = array(); $ritem = array(); $ytd = array(); 

			$rs2 = $base->dbquery("SELECT '1' AS id, 'NO. OF POLICLINIC DAY' AS name
								   UNION ALL
								   SELECT '2' AS id, 'AVERAGE DAILY OUTPATIENT ATTENDANCE' AS name");

			while(!$rs2->EOF) 
			{
				$ritem[] = $rs2->fields;
				
				$rs2->moveNext();
			}

			#print_r($ritem);


			while(!$rs->EOF) 
			{

				$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
				$ytd[$rs->fields['id']] += $rs->fields['ytd'];
				$s++;
				$rs->moveNext();
			}	

		}

			

		#print_r($ritem);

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
		));   

		return $tpl->parsedPage();
	}

	function sub_show_daily_report_poli($base){
		$tpl=$base->_get_tpl('top_daily_report_poli.html');
		#$base->db->debug=true;
		$type 		= $this->get_var('type','Daily');
		$tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('row_d');
		$tplw =& $tpl1->defineDynamicBlock('row_w');
		$dp = new dateparse;

		$m = str_pad($this->get_var('m'), 2, "0", STR_PAD_LEFT);
		$y = $this->get_var('y');

		$m = str_pad($this->get_var('m',date("m")), 2, "0", STR_PAD_LEFT);
	    if ($m) $y 	= $this->get_var('y',date('Y'));
	    if (!$m) $m = date("m");    
	    if (!$y) $y = date("Y");    

	    

		if($type=='Daily')
		{
			$sql = "SELECT data_kunjungan.id
					     , TO_CHAR(data_kunjungan.reg_date, 'DD') as day
					     , count(data_kunjungan.regpid) AS count
					FROM (

						SELECT a.regpid
					         , a.reg_date
					         , a.doctor_id AS id
					    FROM regpatient a 
					    WHERE TO_CHAR(a.reg_date,'MM') = '08' 
					      AND TO_CHAR(a.reg_date,'YYYY') = '2018' 
					      AND a.is_inpatient = 'f'
						  AND a.doctor_id IS NOT NULL
					) AS data_kunjungan
					GROUP BY data_kunjungan.id, TO_CHAR(data_kunjungan.reg_date, 'DD')
					ORDER BY TO_CHAR(data_kunjungan.reg_date, 'DD')";
			$rs = $base->dbquery($sql);			

			$number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
			$display_daily = '';

			$r = array(); $ritem = array(); $ytd = array(); 

			$rs2 = $base->dbquery("SELECT c.name_formal AS name_dept
									     , a.doctor_id AS id
									     , f.name_real AS name
								   FROM regpatient a JOIN department c ON a.current_dept_nr = c.did
								   JOIN emp e ON (a.doctor_id = e.pid)
								   JOIN doctor_dept d ON (e.empid = d.empid AND c.did = d.did)
								   JOIN person f ON (e.pid = f.pid)
								   WHERE TO_CHAR(a.reg_date,'MM') = '08' 
									    AND TO_CHAR(a.reg_date,'YYYY') = '2018'  AND a.pid <> 0
									    AND c.is_del <> 't' 
									    AND c.did NOT IN (326, 324, 303, 29, 66, 325, 317, 322, 311, 54, 304, 18, 8, 10, 81, 57, 15, 16, 17, 67, 5) 
									    AND c.dept_type = '0' 
									    AND c.admit_outpatient = 't'
								   GROUP BY a.doctor_id, c.did, f.name_real
								   ORDER BY c.name_formal");

			while(!$rs2->EOF) 
			{
				$ritem[] = $rs2->fields;
				
				$rs2->moveNext();
			}

			#print_r($ritem);


			while(!$rs->EOF) 
			{

				$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
				$ytd[$rs->fields['id']] += $rs->fields['ytd'];
				$s++;
				$rs->moveNext();
			}	

		}else{

			$sql = "SELECT data_kunjungan.id
					     , TO_CHAR(data_kunjungan.reg_date, 'MM') as day
					     , count(data_kunjungan.regpid) AS count
					     , SUM(CASE WHEN DATE(data_kunjungan.reg_date) <= DATE(now()) THEN 1 ELSE 0 END) as ytd
					FROM (

						SELECT a.regpid
					         , a.reg_date
					         , a.doctor_id AS id
					    FROM regpatient a 
					    WHERE TO_CHAR(a.reg_date,'YYYY') = '2018' 
					      AND a.is_inpatient = 'f'
						  AND a.doctor_id IS NOT NULL
					) AS data_kunjungan
					GROUP BY data_kunjungan.id, TO_CHAR(data_kunjungan.reg_date, 'MM')
					ORDER BY TO_CHAR(data_kunjungan.reg_date, 'MM')";
			$rs = $base->dbquery($sql);

			$number_of_days = 12;
			$display_daily = 'none';

			$r = array(); $ritem = array(); $ytd = array(); 

			$rs2 = $base->dbquery("SELECT c.name_formal AS name_dept
									     , a.doctor_id AS id
									     , f.name_real AS name
								   FROM regpatient a JOIN department c ON a.current_dept_nr = c.did
								   JOIN emp e ON (a.doctor_id = e.pid)
								   JOIN doctor_dept d ON (e.empid = d.empid AND c.did = d.did)
								   JOIN person f ON (e.pid = f.pid)
								   WHERE TO_CHAR(a.reg_date,'MM') = '08' 
									    AND TO_CHAR(a.reg_date,'YYYY') = '2018'  AND a.pid <> 0
									    AND c.is_del <> 't' 
									    AND c.did NOT IN (326, 324, 303, 29, 66, 325, 317, 322, 311, 54, 304, 18, 8, 10, 81, 57, 15, 16, 17, 67, 5) 
									    AND c.dept_type = '0' 
									    AND c.admit_outpatient = 't'
								   GROUP BY a.doctor_id, c.did, f.name_real
								   ORDER BY c.name_formal");

			while(!$rs2->EOF) 
			{
				$ritem[] = $rs2->fields;
				
				$rs2->moveNext();
			}

			#print_r($ritem);


			while(!$rs->EOF) 
			{

				$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
				$ytd[$rs->fields['id']] += $rs->fields['ytd'];
				$s++;
				$rs->moveNext();
			}	

		}

			

		#print_r($ritem);

		if(is_array($ritem) && count($ritem) > 0) 
		{
			 $no = 1;$total = 0; $dtotal = array();
			foreach($ritem as $k => $v)
			{				
				$subtotal = 0; $wnumber = 1; $wcount = 0; $rw = array();
				$nama_poli = '';

				if($polinya != $v['name_dept']){
					$nama_poli = '<tr><td>'.$no++.'</td><td colspan="100">'.$v['name_dept'].'</td></tr>';
				}else{
					$nama_poli = '';
				}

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
					'vno' => '',
					'vpelayanan' => '- '.$v['name'],	
					'poly'		 => $nama_poli,				
					'vd_subtotal' => $type=='Daily' ? $subtotal : $ytd[$v['id']]
				));

				$polinya = $v['name_dept'];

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
				'poly'		 =>'',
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
		));   

		return $tpl->parsedPage();
	}

	function sub_show_daily_report($base){
		$tpl=$base->_get_tpl('top_daily_report.html');
		#$base->db->debug=true;
		$type 		= $this->get_var('type','Daily');
		$tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('row_d');
		$tplw =& $tpl1->defineDynamicBlock('row_w');
		$dp = new dateparse;

		$m = str_pad($this->get_var('m',date("m")), 2, "0", STR_PAD_LEFT);
		$y = $this->get_var('y',date("Y"));

		if($type=='Daily')
		{
			$sql = "SELECT data_kunjungan.tipe_pasien AS id
						 , (CASE WHEN data_kunjungan.tipe_pasien = 0 THEN 'Pasien Lama' 
					        ELSE 'Pasien Baru' END) AS name
					     , TO_CHAR(data_kunjungan.reg_date, 'DD') as day
					     , count(data_kunjungan.pid) AS count
					FROM (

						SELECT a.pid
					         , a.reg_date
					         , (
					                CASE WHEN (SELECT COALESCE(COUNT(x.regpid),0) FROM regpatient x WHERE x.pid = a.pid AND x.regpid < a.regpid AND x.reg_date < a.reg_date) > 1 THEN 0 
					                ELSE 1 END
					           ) AS tipe_pasien
					    FROM regpatient a 
					    WHERE TO_CHAR(a.reg_date,'MM') = '{$m}' AND TO_CHAR(a.reg_date,'YYYY') = '{$y}' AND a.is_inpatient = 'f'

					) AS data_kunjungan
					GROUP BY data_kunjungan.tipe_pasien, TO_CHAR(data_kunjungan.reg_date, 'DD')
					ORDER BY data_kunjungan.tipe_pasien DESC, TO_CHAR(data_kunjungan.reg_date, 'DD')";
			$rs = $base->dbquery($sql);			

			$number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
			$display_daily = '';

			$r = array(); $ritem = array(); $ytd = array(); 

			$rs2 = $base->dbquery("SELECT '1' AS id, 'Pasien Baru' AS name
								   UNION ALL
								   SELECT '0' AS id, 'Pasien Lama' AS name");

			while(!$rs2->EOF) 
			{
				$ritem[] = $rs2->fields;
				
				$rs2->moveNext();
			}

			#print_r($ritem);


			while(!$rs->EOF) 
			{

				$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
				$ytd[$rs->fields['id']] += $rs->fields['ytd'];
				$s++;
				$rs->moveNext();
			}	

		}else{

			$sql = "SELECT data_kunjungan.tipe_pasien AS id
						 , (CASE WHEN data_kunjungan.tipe_pasien = 0 THEN 'Pasien Lama' 
					        ELSE 'Pasien Baru' END) AS name
					     , TO_CHAR(data_kunjungan.reg_date, 'MM') as day
					     , count(data_kunjungan.pid) AS count
					     , SUM(CASE WHEN DATE(data_kunjungan.reg_date) <= DATE(now()) THEN 1 ELSE 0 END) as ytd
					FROM (

						SELECT a.pid
					         , a.reg_date
					         , (
					                CASE WHEN (SELECT COALESCE(COUNT(x.regpid),0) FROM regpatient x WHERE x.pid = a.pid AND x.regpid < a.regpid AND x.reg_date < a.reg_date) > 0 THEN 1 
					                ELSE 0 END
					           ) AS tipe_pasien
					    FROM regpatient a 
					    WHERE TO_CHAR(a.reg_date,'YYYY') = '{$y}' AND a.is_inpatient = 'f'

					) AS data_kunjungan
					GROUP BY data_kunjungan.tipe_pasien, TO_CHAR(data_kunjungan.reg_date, 'MM')
					ORDER BY data_kunjungan.tipe_pasien DESC, TO_CHAR(data_kunjungan.reg_date, 'MM')";
			$rs = $base->dbquery($sql);

			$number_of_days = 12;
			$display_daily = 'none';

			$r = array(); $ritem = array(); $ytd = array(); 

			$rs2 = $base->dbquery("SELECT '1' AS id, 'Pasien Baru' AS name
								   UNION ALL
								   SELECT '0' AS id, 'Pasien Lama' AS name");

			while(!$rs2->EOF) 
			{
				$ritem[] = $rs2->fields;
				
				$rs2->moveNext();
			}

			#print_r($ritem);


			while(!$rs->EOF) 
			{

				$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
				$ytd[$rs->fields['id']] += $rs->fields['ytd'];
				$s++;
				$rs->moveNext();
			}	

		}

			

		#print_r($ritem);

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
		));   

		return $tpl->parsedPage();
	}

	function sub_daily_report_kang_haekal($base)/*{{{*/
	{
		$dp = new dateparse;
		$tpl=$base->_get_tpl('vk_filter.html');
		
		$m = $this->get_var('m');    
    if ($m) $y = $this->get_var('y');
    if (!$m) $m = date("m");    
    if (!$y) $y = date("Y");    
    $type = $this->get_var('type');
    $ifirm_id = $this->get_var('ifirm_id');

    $sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION ALL
						SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
		$rsf = $base->dbQuery($sqlf);

		if($type=='Daily') $result = $this->sub_show_daily_report($base);
    else $result = $this->sub_show_daily_report($base);

    $tpl->Assign(array(
    	'sid' => MYSID,
    	'cbm' => $dp->get_combo_option_month_long($m),
    	'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
    	'cbfirm' => $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
    	'RESULT' => $result
    ));    

		$this->tpl=$tpl;
	}/*}}}*/

	function sub_show_daily_report_($base)/*{{{*/
	{
		$type = $this->get_var('type');
		$prn = $this->get_var('prn');
		if($prn=='view') $tpl = $base->_get_tpl('vk_daily_report.html');
		elseif($prn=='xls') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=vk_daily_report.xls');
			if($type=='Daily') $tpl = $base->_get_tpl('vk_daily_report_xls.html');
			else $tpl = $base->_get_tpl('vk_monthly_report_xls.html');
		}
		else $tpl = $base->_get_tpl('vk_daily_report.html');
		$tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('row_d');
		$tplw =& $tpl1->defineDynamicBlock('row_w');
		$dp = new dateparse;
		
		$m = str_pad($this->get_var('m'), 2, "0", STR_PAD_LEFT);
		$y = $this->get_var('y');
		$ifirm_id = $this->get_var('ifirm_id');

		$addsql = "";
		$addsql .= $ifirm_id > 0 ? " AND ad.ifirm_id = {$ifirm_id}" : "";

		if($type=='Daily')
		{
			$sql = "SELECT ac.ptiid as id, ac.tdkname as name, 
								TO_CHAR(aa.tgl_bersalin, 'DD') as day, COUNT(aa.oboid) as count
							FROM ob_order aa
								INNER JOIN poly_tdk_tarif ab ON ab.pttid = aa.prstid
								INNER JOIN poly_tdk_list ac on ab.ptiid = ac.ptiid
								INNER JOIN regpatient ad ON ad.regpid = aa.regpid
							WHERE TO_CHAR(aa.tgl_bersalin,'MM') = '{$m}' AND TO_CHAR(aa.tgl_bersalin,'YYYY') = '{$y}' {$addsql}
							GROUP BY ac.ptiid, ac.tdkname, TO_CHAR(aa.tgl_bersalin, 'DD')
							ORDER BY TO_CHAR(aa.tgl_bersalin, 'DD')";
			$rs = $base->dbquery($sql);			

			$number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
			$display_daily = '';
		} // e: Daily
		else
		{
			$sql = "SELECT ac.ptiid as id, ac.tdkname as name, 
								TO_CHAR(aa.tgl_bersalin, 'MM') as day, COUNT(aa.oboid) as count,
    						SUM(CASE WHEN DATE(aa.tgl_bersalin) <= DATE(now()) THEN 1 ELSE 0 END) as ytd
							FROM ob_order aa
								INNER JOIN poly_tdk_tarif ab ON ab.pttid = aa.prstid
								INNER JOIN poly_tdk_list ac on ab.ptiid = ac.ptiid
								INNER JOIN regpatient ad ON ad.regpid = aa.regpid
							WHERE TO_CHAR(aa.tgl_bersalin,'YYYY') = '{$y}' {$addsql}
							GROUP BY ac.ptiid, ac.tdkname, TO_CHAR(aa.tgl_bersalin, 'MM')
							ORDER BY TO_CHAR(aa.tgl_bersalin, 'MM')";
			$rs = $base->dbquery($sql);

			$number_of_days = 12;
			$display_daily = 'none';
		} // e: monthly

		$r = array(); $ritem = array(); $ytd = array(); $s = 0;
		while(!$rs->EOF) 
		{
			$ritem[$s]['id'] = $rs->fields['id'];
			$ritem[$s]['name'] = $rs->fields['name'];
			$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
			$ytd[$rs->fields['id']] += $rs->fields['ytd'];
			$s++;
			$rs->moveNext();
		}		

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
		));

		$this->tpl=$tpl;
	}/*}}}*/

  /* Add by opan */
    function sub_report_key_revenue_activity($base){
        $dp = new dateparse;
        $tpl    = $base->_get_tpl('top_filter_key_revenue.html');
        $m          = $this->get_var('m',date('m'));    
          if ($m) $y  = $this->get_var('y',date('Y'));
          if (!$m) $m = date("m");    
          if (!$y) $y = date("Y");    
          $type     = $this->get_var('type','Daily');
        $this->tpl=$tpl;


        $result = $this->report_key_revenue_non_bpjs($base);
        $result2 = $this->report_key_revenue_bpjs($base);
        $result3 = $this->report_key_revenue_hemodialisa($base);

          $tpl->Assign(array(
            'sid' => MYSID,
            'cbm' => $dp->get_combo_option_month_long($m),
            'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
            'RESULT' => $result,
            'RESULT2' => $result2,
            'RESULT3' => $result3,
            'chk_daily' => ($type=='Daily')?'selected="selected"':'',
            'chk_monthly' => ($type=='Monthly')?'selected="selected"':'',
          ));    

        $this->tpl=$tpl;
    }

    function report_key_revenue_non_bpjs($base){
      $tpl=$base->_get_tpl('top_key_revenue_nonbpjs.html');
      #$base->db->debug=true;
      $type     = $this->get_var('type','Daily');
      $tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
      $tpl1 =& $tpl->defineDynamicBlock('row');
      $tpl2 =& $tpl1->defineDynamicBlock('row_d');
      $tplw =& $tpl1->defineDynamicBlock('row_w');
      $dp = new dateparse;

      $m = str_pad($this->get_var('m',date("m")), 2, "0", STR_PAD_LEFT);
      $y = $this->get_var('y',date("Y"));

      if($type=='Daily')
      {
        $sql = "
          SELECT
            C .or_type AS ID,
            TO_CHAR(C .tgl_tindakan, 'DD') AS DAY,
            (
              CASE
              WHEN C .or_type = 1 THEN
                'Operasi Khusus'
              WHEN C .or_type = 2 THEN
                'Operasi Besar'
              WHEN C .or_type = 3 THEN
                'Operasi Sedang'
              WHEN C .or_type = 4 THEN
                'Operasi Kecil'
              ELSE
                'Undefined'
              END
            ) AS tipe_operasi,
            COUNT (C .ootid) AS COUNT
          FROM
            regpatient A
          JOIN or_order B ON A .regpid = B.regpid
          JOIN or_order_tdk C ON B.ooid = C .ooid
          WHERE
            TO_CHAR(C .tgl_tindakan, 'MM') = '{$m}'
          AND TO_CHAR(C .tgl_tindakan, 'YYYY') = '{$y}'
          AND (A .ifirm_id NOT IN (7464, 7465) OR A.ifirm_id ISNULL)
          GROUP BY
            C .tgl_tindakan,
            C .or_type
          ORDER BY
            C.or_type ASC,
            C.tgl_tindakan ASC
        ";
        $rs = $base->dbquery($sql);     

        $number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
        $display_daily = '';

        $r = array(); $ritem = array(); $ytd = array(); 

        $rs2 = $base->dbquery("
          SELECT '1' AS id, 'Operasi Khusus' AS name, 'cases' AS type_uom
          UNION ALL
          SELECT '2' AS id, 'Operasi Besar' AS name, 'cases' AS type_uom
          UNION ALL
          SELECT '3' AS id, 'Operasi Sedang' AS name, 'cases' AS type_uom
          UNION ALL
          SELECT '4' AS id, 'Operasi Kecil' AS name, 'cases' AS type_uom
        ");

        while(!$rs2->EOF) 
        {
          $ritem[] = $rs2->fields;
          
          $rs2->moveNext();
        }

        #print_r($ritem);


        while(!$rs->EOF) 
        {

          $r[$rs->fields['id']][$rs->fields['day']] += $rs->fields['count'];
          $ytd[$rs->fields['id']] += $rs->fields['ytd'];
          $s++;
          $rs->moveNext();
        } 

      }else{

        $sql = "
          SELECT
            AA. ID,
            AA. DAY,
            AA.tipe_operasi,
            COUNT (AA. COUNT)
          FROM
            (
              SELECT
                C .or_type AS ID,
                TO_CHAR(C .tgl_tindakan, 'MM') AS DAY,
                (
                  CASE
                  WHEN C .or_type = 1 THEN
                    'Operasi Khusus'
                  WHEN C .or_type = 2 THEN
                    'Operasi Besar'
                  WHEN C .or_type = 3 THEN
                    'Operasi Sedang'
                  WHEN C .or_type = 4 THEN
                    'Operasi Kecil'
                  ELSE
                    'Undefined'
                  END
                ) AS tipe_operasi,
                COUNT (C .ootid) AS COUNT
              FROM
                regpatient A
              JOIN or_order B ON A .regpid = B.regpid
              JOIN or_order_tdk C ON B.ooid = C .ooid
              WHERE
                TO_CHAR(C .tgl_tindakan, 'YYYY') = '{$y}'
              AND (A .ifirm_id NOT IN (7464, 7465) OR A.ifirm_id ISNULL)
              GROUP BY
                C .tgl_tindakan,
                C .or_type
              ORDER BY
                C .or_type ASC,
                C .tgl_tindakan ASC
            ) AS AA
          GROUP BY
            AA. ID,
            AA. DAY,
            AA.tipe_operasi
          ORDER BY
            AA. ID,
            AA. DAY
        ";
        $rs = $base->dbquery($sql);

        $number_of_days = 12;
        $display_daily = 'none';

        $r = array(); $ritem = array(); $ytd = array(); 

        $rs2 = $base->dbquery("
        SELECT '1' AS id, 'Operasi Khusus' AS name, 'cases' AS type_uom
        UNION ALL
        SELECT '2' AS id, 'Operasi Besar' AS name, 'cases' AS type_uom
        UNION ALL
        SELECT '3' AS id, 'Operasi Sedang' AS name, 'cases' AS type_uom
        UNION ALL
        SELECT '4' AS id, 'Operasi Kecil' AS name, 'cases' AS type_uom
      ");

      while(!$rs2->EOF) 
      {
        $ritem[] = $rs2->fields;
        
        $rs2->moveNext();
      }

      #print_r($ritem);


      while(!$rs->EOF) 
      {

        $r[$rs->fields['id']][$rs->fields['day']] += $rs->fields['count'];
        $ytd[$rs->fields['id']] += $rs->fields['count'];
        $s++;
        $rs->moveNext();
      } 

    }

      

    #print_r($ritem);

    if(is_array($ritem) && count($ritem) > 0) 
    {
      $no = 1; $dtotal = array();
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
          $tpl1->parseConcatDynamic('row_d');

          // s: generate array weekly
          $rw['wcount'][$wcount] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
          if($wnumber == 1) $rw['weekly'][$wcount] .= $day . '~';

          if($wnumber <= 7) {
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
          'type_uom' => $v['type_uom'],     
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
      }
    } else {
      $tpl->assignDynamic('head_w', array(
        'w' => '-'
      ));
    }
    // e: header weekly
    
    $tpl->assign(array(
      'colspan' => $number_of_days,
      'colspan_weekly' => count($rw['weekly']),
      'display_daily' => $display_daily,
      'Total' => $type=='Daily' ? $base->getLang('Total') : $base->getLang('YTD') . ' ' . $y,
      'Daily Report' => $type=='Daily' ? $base->getLang('Daily Report') : $base->getLang('Monthly Report'),
      'vperiode' => $type=='Daily' ? ($dp->monthnamelong[ltrim($m,'0')] . ' ' . $y) : $y,
    ));   

    return $tpl->parsedPage();
  }

  function report_key_revenue_bpjs($base){
    $tpl=$base->_get_tpl('top_key_revenue_bpjs.html');
    #$base->db->debug=true;
    $type     = $this->get_var('type','Daily');
    $tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row_d');
    $tplw =& $tpl1->defineDynamicBlock('row_w');
    $dp = new dateparse;

    $m = str_pad($this->get_var('m',date("m")), 2, "0", STR_PAD_LEFT);
    $y = $this->get_var('y',date("Y"));

    if($type=='Daily')
    {
      $sql = "
        SELECT
          C .or_type AS ID,
          TO_CHAR(C .tgl_tindakan, 'DD') AS DAY,
          (
            CASE
            WHEN C .or_type = 1 THEN
              'Operasi Khusus'
            WHEN C .or_type = 2 THEN
              'Operasi Besar'
            WHEN C .or_type = 3 THEN
              'Operasi Sedang'
            WHEN C .or_type = 4 THEN
              'Operasi Kecil'
            ELSE
              'Undefined'
            END
          ) AS tipe_operasi,
          COUNT (C .ootid) AS COUNT
        FROM
          regpatient A
        JOIN or_order B ON A .regpid = B.regpid
        JOIN or_order_tdk C ON B.ooid = C .ooid
        WHERE
          TO_CHAR(C .tgl_tindakan, 'MM') = '{$m}'
        AND TO_CHAR(C .tgl_tindakan, 'YYYY') = '{$y}'
        AND A .ifirm_id IN (7464, 7465)
        GROUP BY
          C .tgl_tindakan,
          C .or_type
        ORDER BY
          C.or_type ASC,
          C.tgl_tindakan ASC
      ";
      $rs = $base->dbquery($sql);     

      $number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
      $display_daily = '';

      $r = array(); $ritem = array(); $ytd = array(); 

      $rs2 = $base->dbquery("
        SELECT '1' AS id, 'Operasi Khusus' AS name, 'cases' AS type_uom
        UNION ALL
        SELECT '2' AS id, 'Operasi Besar' AS name, 'cases' AS type_uom
        UNION ALL
        SELECT '3' AS id, 'Operasi Sedang' AS name, 'cases' AS type_uom
        UNION ALL
        SELECT '4' AS id, 'Operasi Kecil' AS name, 'cases' AS type_uom
      ");

      while(!$rs2->EOF) 
      {
        $ritem[] = $rs2->fields;
        
        $rs2->moveNext();
      }

      #print_r($ritem);


      while(!$rs->EOF) 
      {

        $r[$rs->fields['id']][$rs->fields['day']] += $rs->fields['count'];
        $ytd[$rs->fields['id']] += $rs->fields['count'];
        $s++;
        $rs->moveNext();
      } 

    }else{

      $sql = "
        SELECT
          AA. ID,
          AA. DAY,
          AA.tipe_operasi,
          COUNT (AA. COUNT)
        FROM
          (
            SELECT
              C .or_type AS ID,
              TO_CHAR(C .tgl_tindakan, 'MM') AS DAY,
              (
                CASE
                WHEN C .or_type = 1 THEN
                  'Operasi Khusus'
                WHEN C .or_type = 2 THEN
                  'Operasi Besar'
                WHEN C .or_type = 3 THEN
                  'Operasi Sedang'
                WHEN C .or_type = 4 THEN
                  'Operasi Kecil'
                ELSE
                  'Undefined'
                END
              ) AS tipe_operasi,
              COUNT (C .ootid) AS COUNT
            FROM
              regpatient A
            JOIN or_order B ON A .regpid = B.regpid
            JOIN or_order_tdk C ON B.ooid = C .ooid
            WHERE
              TO_CHAR(C .tgl_tindakan, 'YYYY') = '{$y}'
            AND A .ifirm_id IN (7464, 7465)
            GROUP BY
              C .tgl_tindakan,
              C .or_type
            ORDER BY
              C .or_type ASC,
              C .tgl_tindakan ASC
          ) AS AA
        GROUP BY
          AA. ID,
          AA. DAY,
          AA.tipe_operasi
        ORDER BY
          AA. ID,
          AA. DAY
      ";
      $rs = $base->dbquery($sql);

      $number_of_days = 12;
      $display_daily = 'none';

      $r = array(); $ritem = array(); $ytd = array(); 

      $rs2 = $base->dbquery("
        SELECT '1' AS id, 'Operasi Khusus' AS name, 'cases' AS type_uom
        UNION ALL
        SELECT '2' AS id, 'Operasi Besar' AS name, 'cases' AS type_uom
        UNION ALL
        SELECT '3' AS id, 'Operasi Sedang' AS name, 'cases' AS type_uom
        UNION ALL
        SELECT '4' AS id, 'Operasi Kecil' AS name, 'cases' AS type_uom
      ");

      while(!$rs2->EOF) 
      {
        $ritem[] = $rs2->fields;
        
        $rs2->moveNext();
      }

      #print_r($ritem);


      while(!$rs->EOF) 
      {

        $r[$rs->fields['id']][$rs->fields['day']] += $rs->fields['count'];
        $ytd[$rs->fields['id']] += $rs->fields['count'];
        $s++;
        $rs->moveNext();
      } 

    }

      

    #print_r($ritem);

    if(is_array($ritem) && count($ritem) > 0) 
    {
      $no = 1; $dtotal = array();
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
          $tpl1->parseConcatDynamic('row_d');

          // s: generate array weekly
          $rw['wcount'][$wcount] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
          if($wnumber == 1) $rw['weekly'][$wcount] .= $day . '~';

          if($wnumber <= 7) {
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
          'type_uom' => $v['type_uom'],     
          'vd_subtotal' => $type=='Daily' ? $subtotal : $ytd[$v['id']] != '' ? $ytd[$v['id']] : 0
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
      }
    } else {
      $tpl->assignDynamic('head_w', array(
        'w' => '-'
      ));
    }
    // e: header weekly
    
    $tpl->assign(array(
      'colspan' => $number_of_days,
      'colspan_weekly' => count($rw['weekly']),
      'display_daily' => $display_daily,
      'Total' => $type=='Daily' ? $base->getLang('Total') : $base->getLang('YTD') . ' ' . $y,
      'Daily Report' => $type=='Daily' ? $base->getLang('Daily Report') : $base->getLang('Monthly Report'),
      'vperiode' => $type=='Daily' ? ($dp->monthnamelong[ltrim($m,'0')] . ' ' . $y) : $y,
    ));   

    return $tpl->parsedPage();
  }

  function report_key_revenue_hemodialisa($base){
    $tpl=$base->_get_tpl('top_key_revenue_hemodialisa.html');
    // $base->db->debug=true;
    $type     = $this->get_var('type','Daily');
    $tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row_d');
    $tplw =& $tpl1->defineDynamicBlock('row_w');
    $dp = new dateparse;

    $m = str_pad($this->get_var('m',date("m")), 2, "0", STR_PAD_LEFT);
    $y = $this->get_var('y',date("Y"));

    if($type=='Daily')
    {
      $sql = "
      SELECT
        AA. DAY,
        COUNT (AA. COUNT) AS COUNT,
        AA. ID
      FROM(
        SELECT
          TO_CHAR(A .reg_date, 'DD') AS DAY,
          count(A.regpid) as count,
          (CASE WHEN A.ifirm_id IN (7464,7465) THEN '1' ELSE '2' END) as id
        FROM
          regpatient A
        WHERE
          A .current_dept_nr = 81
        AND TO_CHAR(A .reg_date, 'MM') = '{$m}'
        AND TO_CHAR(A .reg_date, 'YYYY') = '{$y}'
        GROUP BY A.ifirm_id, A.reg_date
        UNION ALL
        SELECT
          TO_CHAR(A .reg_date, 'DD') AS DAY,
          COUNT (A .regpid) AS COUNT,
          (CASE WHEN A.ifirm_id IN (7464,7465) THEN '1' ELSE '2' END) as id
        FROM
          regpatient A
        JOIN jangmed_order B ON A .regpid = B.regpid
        WHERE
          B.did = 81
        AND TO_CHAR(B.tgl_order, 'MM') = '{$m}'
        AND TO_CHAR(B.tgl_order, 'YYYY') = '{$y}'
        GROUP BY
          A .ifirm_id,
          A .reg_date
      ) AA GROUP BY AA.day, AA.id

      ";
      $rs = $base->dbquery($sql);     

      $number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
      $display_daily = '';

      $r = array(); $ritem = array(); $ytd = array(); 

      $rs2 = $base->dbquery("
        SELECT '1' AS id, 'BPJS / JKN' AS name
        UNION ALL
        SELECT '2' AS id, 'Pribadi' AS name
      ");

      while(!$rs2->EOF) 
      {
        $ritem[] = $rs2->fields;
        
        $rs2->moveNext();
      }

      #print_r($ritem);


      while(!$rs->EOF) 
      {

        $r[$rs->fields['id']][$rs->fields['day']] += $rs->fields['count'];
        $ytd[$rs->fields['id']] += $rs->fields['count'];
        $s++;
        $rs->moveNext();
      } 

    }else{

      $sql = "
        SELECT
          AA.day, count(AA.count) as count, AA.id
        FROM
        (
          SELECT
            TO_CHAR(A .reg_date, 'MM') AS DAY,
            COUNT (A .regpid) AS COUNT,
            (CASE WHEN A.ifirm_id IN (7464,7465) THEN '1' ELSE '2' END) as id
          FROM
            regpatient A
          WHERE
            A .current_dept_nr = 81
          AND TO_CHAR(A .reg_date, 'YYYY') = '{$y}'
          GROUP BY
            A .ifirm_id,
            A .reg_date
          UNION ALL
          SELECT
            TO_CHAR(A .reg_date, 'MM') AS DAY,
            COUNT (A .regpid) AS COUNT,
            (CASE WHEN A.ifirm_id IN (7464,7465) THEN '1' ELSE '2' END) as id
          FROM
            regpatient A
          JOIN jangmed_order B ON A .regpid = B.regpid
          WHERE
            B.did = 81
          AND TO_CHAR(B.tgl_order, 'YYYY') = '{$y}'
          GROUP BY
            A .ifirm_id,
            A .reg_date
        ) AS AA GROUP BY AA.day, AA.id
      ";
      $rs = $base->dbquery($sql);

      $number_of_days = 12;
      $display_daily = 'none';

      $r = array(); $ritem = array(); $ytd = array(); 

      $rs2 = $base->dbquery("
        SELECT '1' AS id, 'BPJS / JKN' AS name
        UNION ALL
        SELECT '2' AS id, 'Pribadi' AS name
      ");

      while(!$rs2->EOF) 
      {
        $ritem[] = $rs2->fields;
        
        $rs2->moveNext();
      }

      #print_r($ritem);


      while(!$rs->EOF) 
      {

        $r[$rs->fields['id']][$rs->fields['day']] += $rs->fields['count'];
        $ytd[$rs->fields['id']] += $rs->fields['count'];
        $s++;
        $rs->moveNext();
      } 

    }

      

    #print_r($ritem);

    if(is_array($ritem) && count($ritem) > 0) 
    {
      $no = 1; $dtotal = array();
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
          $tpl1->parseConcatDynamic('row_d');

          // s: generate array weekly
          $rw['wcount'][$wcount] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
          if($wnumber == 1) $rw['weekly'][$wcount] .= $day . '~';

          if($wnumber <= 7) {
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
          'type_uom' => $v['type_uom'],     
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
      }
    } else {
      $tpl->assignDynamic('head_w', array(
        'w' => '-'
      ));
    }
    // e: header weekly
    
    $tpl->assign(array(
      'colspan' => $number_of_days,
      'colspan_weekly' => count($rw['weekly']),
      'display_daily' => $display_daily,
      'Total' => $type=='Daily' ? $base->getLang('Total') : $base->getLang('YTD') . ' ' . $y,
      'Daily Report' => $type=='Daily' ? $base->getLang('Daily Report') : $base->getLang('Monthly Report'),
      'vperiode' => $type=='Daily' ? ($dp->monthnamelong[ltrim($m,'0')] . ' ' . $y) : $y,
    ));   

    return $tpl->parsedPage();
  }
  /* End add by opan*/

	  function sub_show_all_rekap_kso ($base)
        {
                // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

                $tpl = $base->_get_tpl('show_all_rekap_kso.html');

                $tgl1 = $this->get_var('mydate', date('d-m-Y'));
                $tgl2 = $this->get_var('mydate2', date('d-m-Y'));
                $is_print = $this->get_var('is_print');

                if ($is_print == 't')
                {
                        /*if ($this->S['userdata']->pid == 1)
                        {
                                $tpl = $base->_get_tpl('show_all_rekap_kso_print_admin.html');
                        }
                        else
                        {*/
                                $tpl = $base->_get_tpl('show_all_rekap_kso_print.html');
                        // }
                }

                $tpl->defineDynamicBlock(array('row_kunjungan', 'row_kunjungan_dept', 'row_kunjungan_class'));
                $is_admin1 = $_SESSION['userdata']->pid == 1 ? '' : 'none';
                $is_admin_col1 = $_SESSION['userdata']->pid == 1 ? 5 : 3;

                $arr_kunjungan = array(
                        'f'     => array(
                                'name'  => 'RAWAT JALAN',
                                'color' => 'aquamarine',
                        ),

                        't'     => array(
                                'name'  => 'RAWAT INAP',
                                'color' => 'orange',
                        ),
                );

                $arr_jaminan = array(
                        1       => 'BPJS',
                        2       => 'UMUM & ASURANSI',
                       // 3       => 'ASURANSi'
                );
                $tarif_kso = array(
                        // Rawat Jalan
                        'f' => array(
                                '1'     => 2000, // BPJS
                                '2'     => 3500, // Umum
                               // '3'     => 3500 // Asuransi
                        ),

                        // Rawat Inap
                        't' => array(
                                '1'     => 2000, // BPJS
                                '2'     => 3500, // Umum
                                //'3'     => 3500 // Asuransi
                        ),
                );

                $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
								$did_facility = intval($base->dbGetOne("SELECT did FROM department WHERE lower(dept_code) = 'facility'"));

                $sql = "SELECT aa.name_formal, aa.class_name, aa.is_inpatient, aa.urutan, aa.jaminan, SUM(aa.jml) AS jml
                                                FROM (
                                                    SELECT c.name_formal, 'RAWAT JALAN' AS class_name, b.is_inpatient, 0 AS urutan,
                                                        (CASE WHEN b.ifirm_id IN ($ifirm_bpjs) THEN 1 ELSE 2 /*WHEN COALESCE(b.ifirm_id, 0) = 0 THEN 2 ELSE 3*/ END) AS jaminan,
                                                        COUNT(DISTINCT b.regpid) AS jml
                                                    FROM regpatient b
                                                    INNER JOIN person a ON a.pid = b.pid
                                                    INNER JOIN department c ON c.did = b.current_dept_nr
                                                    LEFT JOIN insurance_firm d ON b.ifirm_id = d.ifirm_id
																										LEFT JOIN bill_patient e ON b.regpid = e.regpid
                                                    WHERE DATE(b.reg_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
																											AND b.current_dept_nr NOT IN (57)
																											AND b.current_dept_nr NOT IN ({$did_facility})
																											AND b.is_inpatient = 'f' AND b.pid <> 0
																											AND (CASE WHEN b.ifirm_id IN ($ifirm_bpjs) THEN e.bpid IS NOT NULL ELSE TRUE END)
                                                    GROUP BY c.name_formal, b.is_inpatient, jaminan

                                                    UNION ALL

                                                    SELECT
                                                        c.name_formal, f.class_name, b.is_inpatient, f.urutan,
                                                        (CASE WHEN b.ifirm_id IN ($ifirm_bpjs) THEN 1 ELSE 2/*WHEN COALESCE(b.ifirm_id, 0) = 0 THEN 2 ELSE 3*/ END) AS jaminan,
                                                        SUM(e.numcount) AS jml
                                                    FROM regpatient b
                                                    INNER JOIN person a ON a.pid = b.pid
                                                    INNER JOIN department c ON c.did = b.current_dept_nr
                                                    LEFT JOIN insurance_firm d ON b.ifirm_id = d.ifirm_id
                                                    --INNER JOIN bill_patient_row e ON b.regpid = e.regpid AND e.bphid = 7
																										INNER JOIN
																									  (
																											SELECT e.regpid, (CASE WHEN SUM(e.numcount) > 3 THEN 3 ELSE  SUM(e.numcount) END) as numcount
																											FROM bill_patient_row e
																											JOIN regpatient x ON (e.regpid = x.regpid)
																											WHERE bphid = 7
																											AND x.is_inpatient IS TRUE
																											AND DATE(x.reg_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
																											GROUP BY e.regpid
																										) e ON b.regpid = e.regpid
                                                    LEFT JOIN vhotel_allbed f ON b.current_bed_nr = f.hcid
                                                    WHERE DATE(b.reg_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND b.is_inpatient = 't'
                                                    GROUP BY c.name_formal, f.class_name, b.is_inpatient, f.urutan, jaminan
                                                ) aa
                                                GROUP BY aa.name_formal, aa.class_name, aa.is_inpatient, aa.urutan, aa.jaminan
                                                ORDER BY aa.is_inpatient, aa.name_formal, aa.urutan";
                $rs = $base->dbQuery($sql);

                $no = 1;
                $data_kunjungan = [];
                $data_kunjungan_dept = $data_kunjungan_class = '';
                while (!$rs->EOF)
                {
                        $data_kunjungan[$rs->fields['is_inpatient']][$rs->fields['jaminan']] += $rs->fields['jml'];

                        if ($rs->fields['is_inpatient'] == 'f')
                                $data_kunjungan_dept[$rs->fields['name_formal']][$rs->fields['jaminan']] += $rs->fields['jml'];

                        if ($rs->fields['is_inpatient'] == 't')
                                $data_kunjungan_class[$rs->fields['class_name']][$rs->fields['jaminan']] += $rs->fields['jml'];

                        $rs->MoveNext();
                }
								//myprint_r($data_kunjungan_class);

                foreach ($arr_kunjungan as $is_inp => $data)
                {
                        $kunjungan_color = $data['color'];
                        $kunjungan_name = $data['name'];

                        foreach ($arr_jaminan as $idx => $txt)
                        {
                                if ($idx == 2)
                                        $kunjungan_row_empty = '<tr>
                                                                                                      <td colspan="'.$is_admin_col1.'">&nbsp;</td>
                                                                                                    </tr>';
                                else
                                        $kunjungan_row_empty = '';

                                $kunjungan_jml = intval($data_kunjungan[$is_inp][$idx]);
                                $kunjungan_tarif = $tarif_kso[$is_inp][$idx];
                                $kunjungan_amount = ($kunjungan_tarif * $kunjungan_jml);

                                $sub_kunjungan_jml += $kunjungan_jml;
                                $sub_kunjungan_amount += $kunjungan_amount;

                                $tot_kunjungan_jml += $kunjungan_jml;
                                $tot_kunjungan_amount += $kunjungan_amount;

                                if ($idx == 2)
                                {
                                        $kunjungan_row_sum = '<tr style="background-color: '.$kunjungan_color.';">
                                                                                        <td colspan="2"><b>TOTAL '.$kunjungan_name.'</b></td>
                                                                                        <td align="center"><b>'.$sub_kunjungan_jml.'</b></td>
                                                                                        <td colspan="2" align="right" style="display: '.$is_admin1.'"><b>'.$this->format_money($base, $sub_kunjungan_amount).'</b></td>
                                                                                            </tr>';

                                        $sub_kunjungan_jml = $sub_kunjungan_amount = 0;
                                }
                                else
                                        $kunjungan_row_sum = '';

                                $tpl->assignDynamic('row_kunjungan', array(
                                        'kunjungan_color'                       => $kunjungan_color,
                                        'kunjungan_name'                        => $kunjungan_name,
                                        'kunjungan_jaminan'             => $txt,
                                        'kunjungan_jml'                         => $kunjungan_jml,
                                        'kunjungan_tarif'                       => $this->format_money($base, $kunjungan_tarif),
                                        'kunjungan_amount'              => $this->format_money($base, $kunjungan_amount),
                                        'kunjungan_row_sum'             => $kunjungan_row_sum,
                                        'kunjungan_row_empty'   => $kunjungan_row_empty
                                ));

                                $tpl->parseConcatDynamic('row_kunjungan');
                        }
                }

                $dept_tot = array();
                if ($data_kunjungan_dept != '')
                {
                        foreach ($data_kunjungan_dept as $dept => $data_dept)
                        {
                                $dept_jaminan = '';

                                foreach ($arr_jaminan as $k => $v)
                                {
                                        $dept_jml = intval($data_dept[$k]);
                                        $dept_tot[$k] += $dept_jml;

                                        $dept_jaminan .= '<td align="center">'.$dept_jml.'</td>';
                                }

                                $tpl->assignDynamic('row_kunjungan_dept', array(
                                        'dept'                                  => $dept,
                                        'dept_jaminan'  => $dept_jaminan,
                                ));

                                $tpl->parseConcatDynamic('row_kunjungan_dept');
                        }
                }
                else
                        $tpl->assign('row_kunjungan_dept', '<tr><td colspan="4" align="center">Data Kosong</td></tr>');

                $class_tot = array();
                if ($data_kunjungan_class != '')
                {
                        foreach ($data_kunjungan_class as $class => $data_class)
                        {
                                $class_jaminan = '';

                                foreach ($arr_jaminan as $k => $v)
                                {
                                        $class_jml = intval($data_class[$k]);
                                        $class_tot[$k] += $class_jml;

                                        $class_jaminan .= '<td align="center">'.$class_jml.'</td>';
                                }

                                $tpl->assignDynamic('row_kunjungan_class', array(
                                        'class'                                 => $class,
                                        'class_jaminan' => $class_jaminan,
                                ));

                                $tpl->parseConcatDynamic('row_kunjungan_class');
                        }
                }
                else
                        $tpl->assign('row_kunjungan_class', '<tr><td colspan="4" align="center">Data Kosong</td></tr>');

                $thead_jaminan = $tot_dept_jaminan = $tot_class_jaminan = '';
                foreach ($arr_jaminan as $id => $val)
                {
                        $thead_jaminan .= '<th style="text-align: center;">'.$val.'</th>';

                        $tot_dept_jaminan .= '<td align="center"><b>'.intval($dept_tot[$id]).'</b></td>';

                        $tot_class_jaminan .= '<td align="center"><b>'.intval($class_tot[$id]).'</b></td>';
                }
                $this->_infors($base, $tpl);

                $tpl->assign(array(
                        'tgl1'                                                                  => $tgl1,
                        'tgl2'                                                                  => $tgl2,
                        'is_admin1'                                                     => $is_admin1,
                        'tot_kunjungan_jml'                     => $tot_kunjungan_jml,
                        'tot_kunjungan_amount'  => $this->format_money($base, $tot_kunjungan_amount),
                        'thead_jaminan'                                 => $thead_jaminan,
                        'tot_dept_jaminan'                      => $tot_dept_jaminan,
                        'tot_class_jaminan'                     => $tot_class_jaminan,
                        'SID'                                                                           => MYSID
                ));

                $this->tpl = $tpl;
        }
        function sub_show_all_detail_kso ($base)
        {
                // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;


                $tpl = $base->_get_tpl('show_all_detail_kso.html');

                $is_excel = $this->get_var('is_excel');

        if ($is_excel == 't')
        {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=laporan_pasien_kso.xls');
      $tpl = $base->_get_tpl('show_all_detail_kso.html');

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');
    }

    $tpl->defineDynamicBlock('row');
                $tgl1 = $this->get_var('mydate', date('01-m-Y'));
    $tgl2 = $this->get_var('mydate2', date('t-m-Y'));
    $status = $this->get_var('status', 'f');
    $jamin = $this->get_var('jamin');
    $did = $this->get_var('did');

    $addSQL = "";
    $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

    if ($status == 'f')
      $addSQL .= " AND b.is_inpatient = 'f' AND b.pid <> 0";
    elseif ($status == 't')
      $addSQL .= " AND b.is_inpatient = 't'";
    elseif ($status == 'o')
      $addSQL .= " AND b.pid = 0";
	  if ($status == 'a')
      $addSQL .= " AND (b.is_inpatient = 'f' OR b.pid = 0)";

		if ($jamin == '0') // UMUM
      $addSQL .= " AND COALESCE(b.ifirm_id, 0) = 0";
    elseif ($jamin == '1' AND $ifirm_bpjs != '') // JKN
      $addSQL .= " AND b.ifirm_id IN ($ifirm_bpjs)";
    elseif ($jamin == '2') // KONTRAKTOR
      $addSQL .= " AND (COALESCE(b.ifirm_id, 0) != 0 AND b.ifirm_id NOT IN ($ifirm_bpjs))";

    if ($did)
      $addSQL .= " AND b.current_dept_nr = '{$did}'";

		$did_facility = intval($base->dbGetOne("SELECT did FROM department WHERE lower(dept_code) = 'facility'"));

    $sql = "SELECT aa.is_inpatient, aa.pid, aa.nama_pasien, aa.no_reg, aa.reg_date, aa.discharge_date, aa.name_formal
                                                        , aa.class_name, aa.room_prefix, aa.room_nr, aa.bed_nr, aa.penjamin,aa.regpid,aa.nama_dokter,tipe_penjamin,aa.lama_rawat
                                                FROM (
                                            SELECT DISTINCT 999 as bprid ,b.is_inpatient, b.pid, (CASE WHEN a.pid = 0 THEN b.nama_bebas ELSE a.name_real END) AS nama_pasien
                                        , b.no_reg, b.reg_date, b.discharge_date, c.name_formal, NULL AS class_name, NULL AS room_prefix
                                        , NULL AS room_nr, NULL::int AS bed_nr
                                        , (CASE WHEN COALESCE(b.ifirm_id, 0) = 0 THEN 'PASIEN PRIBADI' ELSE d.ifirm_name END) AS penjamin,b.regpid,e.name_real as nama_dokter
																				, (CASE WHEN b.ifirm_id IS NOT NULL AND b.ifirm_id <> 1000 THEN 'JAMINAN' WHEN b.ifirm_id = 1000 THEN 'BPJS' ELSE 'UMUM' END) as tipe_penjamin
																				, 0 as lama_rawat
                                            FROM regpatient b
                                            INNER JOIN person a ON a.pid = b.pid
                                            INNER JOIN department c ON c.did = b.current_dept_nr
                                            LEFT JOIN insurance_firm d ON b.ifirm_id = d.ifirm_id
																						LEFT JOIN person e ON (b.doctor_id = e.pid)
                                            LEFT JOIN bill_patient f ON b.regpid = f.regpid
                                            WHERE DATE(b.reg_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
																							AND b.current_dept_nr NOT IN (57)
																							AND b.current_dept_nr NOT IN ({$did_facility})
																							AND b.is_inpatient = 'f' $addSQL
																							AND (CASE WHEN b.ifirm_id IN ($ifirm_bpjs) THEN f.bpid IS NOT NULL ELSE TRUE END)

                                            UNION ALL

                                            SELECT e.bprid,b.is_inpatient, b.pid, (CASE WHEN a.pid = 0 THEN b.nama_bebas ELSE a.name_real END) AS nama_pasien
                                        , b.no_reg, b.reg_date, b.discharge_date, c.name_formal, f.class_name, f.room_prefix
                                        , f.room_nr, f.bed_nr
                                        , (CASE WHEN COALESCE(b.ifirm_id, 0) = 0 THEN 'PASIEN PRIBADI' ELSE d.ifirm_name END) AS penjamin,b.regpid,g.name_real as nama_dokter
																				, (CASE WHEN b.ifirm_id IS NOT NULL AND b.ifirm_id <> 1000 THEN 'JAMINAN' WHEN b.ifirm_id = 1000 THEN 'BPJS' ELSE 'UMUM' END) as tipe_penjamin
																				, x.lama_rawat
                                            FROM regpatient b
                                            INNER JOIN person a ON a.pid = b.pid
                                            INNER JOIN department c ON c.did = b.current_dept_nr
                                            LEFT JOIN insurance_firm d ON b.ifirm_id = d.ifirm_id
                                            INNER JOIN bill_patient_row e ON b.regpid = e.regpid AND e.bphid = 7
																						INNER JOIN (
																							SELECT COUNT(aa.bprid) as lama_rawat ,aa.regpid
																							FROM bill_patient_row aa
																							JOIN regpatient bb ON (aa.regpid = bb.regpid)
																							WHERE aa.bphid = 7 AND bb.is_inpatient IS TRUE 
																							GROUP BY aa.regpid
																						)x ON (x.regpid = b.regpid)
                                            LEFT JOIN vhotel_allbed f ON b.current_bed_nr = f.hbid
																						JOIN person g ON (b.doctor_id = g.pid)
                                            WHERE DATE(b.reg_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND b.is_inpatient = 't' $addSQL
                                                ) aa
																						                                                ORDER BY aa.regpid";
																								    $rs = $base->dbquery($sql);

                if ($rs->EOF)
        $tpl->assign('row', 'Data Tidak Diketemukan');

    $no = 1;
    while (!$rs->EOF)
    {
	//	echo $nomax."<br>";
				if($rs->fields['is_inpatient'] == 't'){
					if($pemicu_rm != $rs->fields['pid']){
						$nomax = 1;	
//						echo $rs->fields['pid']." | ".$nomax;
					}else{
						$nomax = $nomax+1;
					}
				}

				$pemicu_rm = $rs->fields['pid'];
//				echo "<br>".$nomax;
				if($nomax > 3 && $rs->fields['is_inpatient'] == 't'){
					$rs->MoveNext();
					$tpl->emptyParsedPage();
				}else{
//				echo "tes";
        $rm_new = $this->get_medical_record_id($rs->fields['pid']);
                        if ($is_excel == 't') $rm_new = "<span style=\"color: #fff;\">'</span>".$rm_new;

                  if ($rs->fields['pid'] == 0) $status_pasien = "OTC";
            elseif ($rs->fields['is_inpatient'] == 't') $status_pasien = "Rawat Inap";
            else $status_pasien = "Rawat Jalan";

            if ($status == 't')
            {
                $td_status = '<td>'.$rs->fields['class_name'].'</td>
                                                                        <td>'.$rs->fields['room_prefix'].' '.$rs->fields['room_nr'].'</td>
                                                                        <td>'.$rs->fields['bed_nr'].'</td>
																																				<td>'.$rs->fields['lama_rawat'].'</td>';
            }
            else
                $td_status = '<td>'.$rs->fields['name_formal'].'</td>';

								

      $tpl->assignDynamic('row', array(
                    'no'                                => $no++,
                    'status_pasien'             => $status_pasien,
        'mrn'                                           => $rm_new,
				'nama_dokter'           => $rs->fields['nama_dokter'],
				'tipe_penjamin'           => $rs->fields['tipe_penjamin'],
        'nama_pasien'           => $rs->fields['nama_pasien'],
                    'no_reg'                            => $rs->fields['no_reg'],
                        'reg_date'                              => date('d-m-Y H:i', strtotime($rs->fields['reg_date'])),
                    'discharge_date'    => $rs->fields['discharge_date'] == '' ? '' : date('d-m-Y H:i', strtotime($rs->fields['discharge_date'])),
        'td_status'                             => $td_status,
        'penjamin'                      => $rs->fields['penjamin'],
                        ));

                        $tot_pasien++;

      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
			}
                }

    $status_pas ="SELECT 'ALL RAJAL (OTC + Rawat Jalan)' AS nama, 'a' AS id UNION
                                                        SELECT 'Rawat Jalan' AS nama, 'f' AS id UNION
                                                        SELECT 'Rawat Inap' AS nama, 't' AS id UNION
                                                        SELECT 'OTC' AS nama, 'o' AS id
                                                        ORDER BY nama";
    $rs_status = $base->dbQuery($status_pas);
        $cmb_status = $rs_status->GetMenu2('status', $status, false, false, 1, 'class="textbox" id="status"');

    $sql_jamin = "SELECT 'UMUM' AS nama, 0 AS id UNION ALL
                                                        SELECT 'JKN / BPJS' AS nama, 1 AS id UNION ALL
                                                        SELECT 'KONTRAKTOR' AS nama, 2 AS id
                                                        ORDER BY id";
    $rs_jamin = $base->dbQuery($sql_jamin);
    $cmb_penjamin = $rs_jamin->GetMenu2('jamin', $jamin, true, 0, true, 'class="textbox" id="jamin"');

		$rd = $this->_get_data_department($base, 'f', '0', 't');
    $cmb_dept = $rd->getMenu2('did', $did, true, 0, 0, 'id="did" class="textbox"');

    if ($status == 't')
    {
        $th_status = '<th>Kelas</th>
                                                                <th>Ruangan</th>
                                                                <th>Bed</th>
																																<th>Lama Rawat</th>';
    }
    else
        $th_status = '<th>Department / Poly</th>';

                $tpl->assign(array(
        'tgl1'                          => $tgl1,
      'tgl2'                            => $tgl2,
      'cmb_status'              => $cmb_status,
			'cmb_penjamin'  => $cmb_penjamin,
			'cmb_dept'  => $cmb_dept,
      'tot_pasien'              => $tot_pasien,
      'th_status'                       => $th_status,
      'SID'                             => MYSID,
                ));

                $this->tpl = $tpl;
        }
        function sub_print_invoice_kso ($base)
        {
                // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

                $is_excel = $this->get_var('is_excel');

        if ($is_excel != 't')
        {
                $tpl = $base->_get_tpl('print_invoice_kso.html');
        }
        else
        {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=laporan_pasien_kso.xls');
      $tpl = $base->_get_tpl('print_invoice_kso.html');

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');
    }

          $dp  = new dateparse;
          $tgl_sekarang = date('Y-m-d');
          $tgl1 = $this->get_var('tgl1');
          $tgl2 = $this->get_var('tgl2');

          $hari_array = array(
      'Minggu',
      'Senin',
      'Selasa',
      'Rabu',
      'Kamis',
      'Jumat',
      'Sabtu'
    );

    $hr = date('w', strtotime($tgl_sekarang));
    $hari = $hari_array[$hr];
		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
		$did_facility = intval($base->dbGetOne("SELECT did FROM department WHERE lower(dept_code) = 'facility'"));

		$sql_rajal = "SELECT DISTINCT a.pid, (CASE WHEN a.pid = 0 THEN b.nama_bebas ELSE a.name_real END) AS nama_pasien
				, DATE(b.reg_date) AS tgl_regis, c.name_formal
				, (CASE WHEN COALESCE(b.ifirm_id, 0) = 0 THEN 'PASIEN UMUM' ELSE d.ifirm_name END) AS penjamin
				, b.no_reg, DATE(b.discharge_date) AS discharge_date
			FROM person a
			LEFT JOIN regpatient b ON a.pid = b.pid
			LEFT JOIN department c ON c.did = b.current_dept_nr
			LEFT JOIN insurance_firm d ON d.ifirm_id = b.ifirm_id
			LEFT JOIN bill_patient e ON b.regpid = e.regpid
			WHERE DATE(b.reg_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
				AND b.is_inpatient = 'f'
				AND b.current_dept_nr NOT IN (57)
				AND b.current_dept_nr NOT IN ({$did_facility})
				AND b.pid <> 0
				AND (CASE WHEN b.ifirm_id IN ($ifirm_bpjs) THEN e.bpid IS NOT NULL ELSE TRUE END)
			-- GROUP BY a.pid, nama_pasien, DATE(b.reg_date), c.name_formal, penjamin, b.no_reg, DATE(b.discharge_date)";
    $rs_rajal = $base->dbQuery($sql_rajal);

    $no_raj = 1;
    while (!$rs_rajal->EOF)
    {
        $no_rajal = $no_raj++;

                $rs_rajal->MoveNext();
    }

		$did_facility = intval($base->dbGetOne("SELECT did FROM department WHERE lower(dept_code) = 'facility'"));

		$sql_otc = "SELECT a.pid, (CASE WHEN a.pid = 0 THEN b.nama_bebas ELSE a.name_real END) AS nama_pasien
				, DATE(b.reg_date) AS tgl_regis, c.name_formal
				, (CASE WHEN COALESCE(b.ifirm_id, 0) = 0 THEN 'PASIEN UMUM' ELSE d.ifirm_name END) AS penjamin
				, b.no_reg, DATE(b.discharge_date) AS discharge_date
			FROM person a
			LEFT JOIN regpatient b ON a.pid = b.pid
			LEFT JOIN department c ON c.did = b.current_dept_nr
			LEFT JOIN insurance_firm d ON d.ifirm_id = b.ifirm_id
			WHERE DATE(b.reg_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
				AND b.is_inpatient = 'f'
				AND b.current_dept_nr NOT IN (57, {$did_facility}) AND b.pid = 0
			-- GROUP BY a.pid, nama_pasien, DATE(b.reg_date), c.name_formal, penjamin, b.no_reg, DATE(b.discharge_date)";
    $rs_otc = $base->dbQuery($sql_otc);

    $no_luar = 1;
    while (!$rs_otc->EOF)
    {
        $no_otc = $no_luar++;

                        $rs_otc->MoveNext();
    }

		$sql_ranap = "SELECT ROUND(sum(aa.numcount)) AS jml FROM (
			SELECT e.regpid, (CASE WHEN SUM(e.numcount) > 3 THEN 3 ELSE SUM(e.numcount) END) as numcount
			FROM bill_patient_row e
			JOIN regpatient x ON (e.regpid = x.regpid)
			WHERE bphid = 7
			AND x.is_inpatient IS TRUE
			AND DATE(x.reg_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
			GROUP BY e.regpid
		) aa";
		$no_ranap = $base->dbGetOne($sql_ranap);

    $total = $no_rajal + $no_ranap + $no_otc;

                $startTimeStamp = strtotime($tgl1);
                $endTimeStamp = strtotime('+1 days',strtotime($tgl2)) ;

                $timeDiff = abs($endTimeStamp - $startTimeStamp);

                $numberDays = $timeDiff / 86400;  // 86400 seconds in one day

                // and you might want to convert to integer
                $numberDays = intval($numberDays);

                $rata2 = number_format($total / $numberDays);

                /*if ($rata2 <= 150)
                {
                  $payout = '25.000.000';
                }
                elseif ($rata2 > 150 && $rata2 <= 250)
                {
                        $payout = '27.000.000';
                }
                elseif ($rata2 > 250 && $rata2 <= 400)
                {
                        $payout = '29.000.000';
                }
                else
                {
                  $payout = '33.000.000';
                }*/

                # $payout = '11.500.000';

        $this->info_rs($base, $tpl);

        $tpl->assign(array(
                'TGL1'                          => $tgl1,
            'TGL2'                      => $tgl2,
            'VTGL_NOW'          => $hari.', '.$dp->dbtstamp2stringina(date('Y-m-d')),
            'VJML_RAJAL'        => $no_rajal,
            'VJML_RANAP'  => $no_ranap,
            'VJML_OTC'          => $no_otc,
            'VTOTAL'            => $total,
            'VRATA2'            => $rata2,
            'VPAYOUT'           => $payout,
          ));

          $this->tpl = $tpl;
  }

}
?>
