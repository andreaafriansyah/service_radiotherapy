<?php 

	// load class doctor
	require_once('../doctor.php');

	class doctor_dashboard extends doctor
	{

		function __construct(&$base)
		{
			parent::__construct($base);
		}

		function run(&$base)
		{
			$submenu = $this->get_var('cmd');
      if (method_exists($this,"sub_$submenu") && (!eregi('run',$submenu)))
      {
          $func = "sub_$submenu";
          $this->$func($base);
      }
      else 
          $this->index($base);
		}

		function index(&$base)
		{
			$tpl = $base->_get_tpl('modules/doctor/doctor_dashboard/doctor_dashboard.html');
			$jwt = create_token();

			echo "LANG: " . $this->S['language'];

			$tpl->assign(array(
				'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
			));

			# set javascript variable
      echo "<script>
              var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
              var _JWT = '".$jwt."';              
            </script>";

	    $tpl->echoParsedPage();
		}				

		function sub_apiGetPatientCount($base)
		{
			$tgl = date('Y-m-d'); //'2017-11-08';	
			$docId = $this->S['userdata']->pid; //-8;
			//$base->db->debug = 1;

	    //app_count
			$sql = "SELECT COUNT(a.peid) FROM perjanjian a WHERE DATE(a.tgl_janji)=DATE(?) AND a.doctor_id = ?";
			$base->dbsetMode(ADODB_FETCH_ASSOC);
			$app_count = $base->db->GetOne($sql,array($tgl, $docId));
			$rs->fields['app_count'] = $app_count > 0 ? $app_count : 0;

			//reff_count
			$sql = "SELECT COUNT(a.regpid) FROM regpatient a WHERE DATE(a.reg_date)=DATE(?) AND a.referrer_dr='Dalam R.S.' AND a.doctor_id = ?";
			$base->dbsetMode(ADODB_FETCH_ASSOC);
			$reff_count = $base->db->GetOne($sql,array($tgl, $docId));
			$rs->fields['reff_count'] = $reff_count > 0 ? $reff_count : 0;

			//que_count
			$sql = "SELECT COUNT(a.regpid) FROM regpatient a WHERE DATE(a.reg_date)=DATE(?) AND a.doctor_id = ?";
			$base->dbsetMode(ADODB_FETCH_ASSOC);
			$que_count = $base->db->GetOne($sql,array($tgl, $docId));
			$rs->fields['que_count'] = $que_count > 0 ? $que_count : 0;

			//dis_count
			$sql = "SELECT COUNT(a.regpid) FROM regpatient a WHERE a.is_discharged='t' AND DATE(a.reg_date)=DATE(?) AND a.doctor_id = ?";
			$base->dbsetMode(ADODB_FETCH_ASSOC);
			$dis_count = $base->db->GetOne($sql,array($tgl, $docId));
			$rs->fields['dis_count'] = $dis_count > 0 ? $dis_count : 0;

			//header('Content-Type: application/json');
			die(json_encode($rs->fields));

		}

		function _getStartAndEndDateFromWeek($w)
		{
		    $y = date("Y", time());
		    $o = 6; // week starts from sunday by default

		    $days = ($w - 1) * 7 + $o;

		    $firstdayofyear = getdate(mktime(0,0,0,1,1,$y));
		    if ($firstdayofyear["wday"] == 0) $firstdayofyear["wday"] += 7;
		    # in getdate, Sunday is 0 instead of 7
		    $firstmonday = getdate(mktime(0,0,0,1,1-$firstdayofyear["wday"]+1,$y));
		    $calcdate = getdate(mktime(0,0,0,$firstmonday["mon"], $firstmonday["mday"]+$days,$firstmonday["year"]));

		    $sday = $calcdate["mday"];
		    $smonth = $calcdate["mon"];
		    $syear = $calcdate["year"];		   
		       
		    $timestamp['start_timestamp'] = mktime(0, 0, 0, $smonth, $sday, $syear);
		    $timestamp['end_timestamp'] = $timestamp['start_timestamp'] + (60*60*24*6);
		    $timestamp['sday'] = date('d', $timestamp['start_timestamp']);
		    $timestamp['smonth'] = date('m', $timestamp['start_timestamp']);
		    $timestamp['syear'] = date('Y', $timestamp['start_timestamp']);
		    $timestamp['eday'] = date('d', $timestamp['end_timestamp']);
		    $timestamp['emonth'] = date('m', $timestamp['end_timestamp']);
		    $timestamp['eyear'] = date('Y', $timestamp['end_timestamp']);

		    return $timestamp;
		}

		function sub_apiGetMyPatientChart($base)
		{			
			$flt = $this->get_var('flt', 'weekly');
			$docId = $this->S['userdata']->pid; //-500;
			$tanggal = date('Y-m-d'); //'2017-07-01 01:00:00';
			$exp_tgl = explode(' ', $tanggal);
			$exp_date = explode('-', $exp_tgl[0]);
			$whr_date = $exp_date[1].'-'.$exp_date[0];
			//$base->db->debug = 1;
			
			switch($flt) 
			{
				case 'weekly' : 

					$sql = "WITH compras AS (
									    SELECT ( NOW()::DATE + (s::TEXT || ' day')::INTERVAL )::TIMESTAMP(0) AS created
									    FROM generate_series(-7, 7, 1) AS s
									)
									SELECT to_char( created, 'DY'::TEXT) as hari, to_char(created,'DD-MM-YYYY') as tanggal
									FROM compras
									WHERE created BETWEEN ( NOW()::DATE-EXTRACT(DOW FROM NOW()::DATE)::INTEGER) 
										AND ( NOW()::DATE-EXTRACT(DOW FROM NOW()::DATE)::INTEGER+6)";
					$base->dbsetMode(ADODB_FETCH_ASSOC);
					$re = $base->db->Query($sql);

					while(!$re->EOF) {
						$ref[] = $re->fields;
						$re->moveNext();
					}

					$sql = "SELECT TO_CHAR(a.reg_date,'DD-MM-YYYY') as tanggal, 
									        SUM(CASE WHEN a.is_inpatient='f' THEN 1 ELSE 0 END) as rj, 
									        SUM(CASE WHEN a.is_inpatient='t' THEN 1 ELSE 0 END) as ri
									FROM (WITH compras AS (
									          SELECT ( '{$tanggal}'::DATE + (s::TEXT || ' day')::INTERVAL )::TIMESTAMP(0) AS created
									          FROM generate_series(-7, 7, 1) AS s
									      )
									      SELECT to_char( created, 'DY'::TEXT) as hari, DATE(created) as tanggal
									      FROM compras) b
									      LEFT JOIN regpatient a ON b.tanggal = DATE(a.reg_date) AND a.doctor_id = ?
									WHERE DATE(a.reg_date) >= ( '{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER) AND DATE(a.reg_date) < ( '{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7)
									GROUP BY TO_CHAR(a.reg_date,'DD-MM-YYYY')
									ORDER BY TO_CHAR(a.reg_date,'DD-MM-YYYY')";
					$base->dbsetMode(ADODB_FETCH_ASSOC);
					$rs = $base->db->Query($sql,array($docId));

					$arr = array();
					if($rs->EOF) {						

						foreach($ref as $k => $v) {
							$res['labels'][] = $v['tanggal'];
							$arr['rj'][] = 0;
							$arr['ri'][] = 0;
						}

					} else {

						while(!$rs->EOF) {
							$data['rj'][$rs->fields['tanggal']] = $rs->fields['rj'] ? $rs->fields['rj'] : 0;
							$data['ri'][$rs->fields['tanggal']] = $rs->fields['ri'] ? $rs->fields['ri'] : 0;

							$rs->moveNext();
						}

						foreach($ref as $k => $v) {
							$res['labels'][] = $v['tanggal'];

							$arr['rj'][] = $data['rj'][$v['tanggal']] ? $data['rj'][$v['tanggal']] : "0";
							$arr['ri'][] = $data['ri'][$v['tanggal']] ? $data['ri'][$v['tanggal']] : "0";
						}						

					}

					// operasi
					$sql = "SELECT TO_CHAR(a.reg_date,'DD-MM-YYYY') as tanggal, 
									        COUNT(a.ooid) as ok
									FROM (WITH compras AS (
									          SELECT ( '{$tanggal}'::DATE + (s::TEXT || ' day')::INTERVAL )::TIMESTAMP(0) AS created
									          FROM generate_series(-7, 7, 1) AS s
									      )
									      SELECT to_char( created, 'DY'::TEXT) as hari, DATE(created) as tanggal
									      FROM compras) b
									      LEFT JOIN (
																	SELECT aa.ooid, aa.tgl_operasi as reg_date, aa.doctor_id
																	FROM or_order aa, or_order_tdk bb, or_tindakan cc, regpatient dd
																	WHERE aa.ooid=bb.ooid AND bb.otdkid=cc.otdkid AND aa.regpid=dd.regpid
																		) a ON b.tanggal = DATE(a.reg_date) AND a.doctor_id = ?
									WHERE DATE(a.reg_date) >= ( '{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER) AND DATE(a.reg_date) < ( '{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7)
									GROUP BY TO_CHAR(a.reg_date,'DD-MM-YYYY')
									ORDER BY TO_CHAR(a.reg_date,'DD-MM-YYYY')";
					$base->dbsetMode(ADODB_FETCH_ASSOC);
					$rs = $base->db->Query($sql,array($docId));

					$arrok = array();
					if($rs->EOF) {

						foreach($ref as $k => $v) {
							$arrok['ok'][] = 0;
						}

					} else {

						while(!$rs->EOF) {
							$dataok['ok'][] = $rs->fields['ok'] ? $rs->fields['ok'] : 0;
							$rs->moveNext();
						}

						foreach($ref as $k => $v) {
							$res['labels'][] = $v['tanggal'];

							$arrok['ok'][] = $dataok['ok'][$v['tanggal']] ? $dataok['ok'][$v['tanggal']] : "0";							
						}

					}

					$res['datasets'] = array(
						array(
							'label' => "Rawat Jalan",
			        'backgroundColor' => "#3e95cd",
			        'data' => $arr['rj']
						),
						array(
							'label' => "Rawat Inap",
			        'backgroundColor' => "#8e5ea2",
			        'data' => $arr['ri']
						),						
						array(
							'label' => "Operasi",
			        'backgroundColor' => "#8F5FEC",
			        'data' => $arrok['ok']
						)						
					);

					break;
				case 'this_month' : 					

					$res['labels'] = array('Week 01', 'Week 02', 'Week 03', 'Week 04', 'Week 05', 'Week 06');					

					$sql = "SELECT 
										SUM(CASE WHEN a.is_inpatient='f' THEN 1 ELSE 0 END) as rj, 
									    SUM(CASE WHEN a.is_inpatient='t' THEN 1 ELSE 0 END) as ri, 
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) THEN 'Minggu Ke-1' ELSE '' END) as week1,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) THEN 'Minggu Ke-2' ELSE '' END) as week2,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) THEN 'Minggu Ke-3' ELSE '' END) as week3,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) THEN 'Minggu Ke-4' ELSE '' END) as week4,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) THEN 'Minggu Ke-5' ELSE '' END) as week5,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+42) THEN 'Minggu Ke-6' ELSE '' END) as week6
									FROM regpatient a
										LEFT JOIN (
									    	WITH compras AS (
									            SELECT ( '{$tanggal}'::DATE + (s::TEXT || ' day')::INTERVAL )::TIMESTAMP(0) AS created
									            FROM generate_series(-31, 31, 1) AS s
									        )
									        SELECT to_char( created, 'DY'::TEXT) as hari, to_char(created,'DD-MM-YYYY') as tanggal
									        FROM compras
									    ) b ON b.tanggal = TO_CHAR(a.reg_date,'DD-MM-YYYY')
									WHERE TO_CHAR(a.reg_date,'MM-YYYY') = '{$whr_date}' AND a.doctor_id = ?
									GROUP BY 
										(CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) THEN 'Minggu Ke-1' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) THEN 'Minggu Ke-2' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) THEN 'Minggu Ke-3' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) THEN 'Minggu Ke-4' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) THEN 'Minggu Ke-5' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+42) THEN 'Minggu Ke-6' ELSE '' END)";
					//echo "<pre>$sql</pre>";
					$base->dbsetMode(ADODB_FETCH_ASSOC);
					$rs = $base->db->Query($sql,array($docId));

					$arr = array();
					if($rs->EOF) {
						$arr['rj']['week1'] = "0"; $arr['ri']['week1'] = "0";
						$arr['rj']['week2'] = "0"; $arr['ri']['week2'] = "0";
						$arr['rj']['week3'] = "0"; $arr['ri']['week3'] = "0";
						$arr['rj']['week4'] = "0"; $arr['ri']['week4'] = "0";
						$arr['rj']['week5'] = "0"; $arr['ri']['week5'] = "0";
						$arr['rj']['week6'] = "0"; $arr['ri']['week6'] = "0";
					}
					
					while(!$rs->EOF) {
						
						$arr['rj']['week1'] += $rs->fields['week1'] ? $rs->fields['rj'] : "0";			
						$arr['ri']['week1'] += $rs->fields['week1'] ? $rs->fields['ri'] : "0";

						$arr['rj']['week2'] += $rs->fields['week2'] ? $rs->fields['rj'] : "0";				
						$arr['ri']['week2'] += $rs->fields['week2'] ? $rs->fields['ri'] : "0";

						$arr['rj']['week3'] += $rs->fields['week3'] ? $rs->fields['rj'] : "0";			
						$arr['ri']['week3'] += $rs->fields['week3'] ? $rs->fields['ri'] : "0";

						$arr['rj']['week4'] += $rs->fields['week4'] ? $rs->fields['rj'] : "0";		
						$arr['ri']['week4'] += $rs->fields['week4'] ? $rs->fields['ri'] : "0";

						$arr['rj']['week5'] += $rs->fields['week5'] ? $rs->fields['rj'] : "0";			
						$arr['ri']['week5'] += $rs->fields['week5'] ? $rs->fields['ri'] : "0";

						$arr['rj']['week6'] += $rs->fields['week6'] ? $rs->fields['rj'] : "0";			
						$arr['ri']['week6'] += $rs->fields['week6'] ? $rs->fields['ri'] : "0";

						$rs->moveNext();
					}

					// operasi
					$sql = "SELECT 
										COUNT(a.ooid) as ok,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) THEN 'Minggu Ke-1' ELSE '' END) as week1,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) THEN 'Minggu Ke-2' ELSE '' END) as week2,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) THEN 'Minggu Ke-3' ELSE '' END) as week3,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) THEN 'Minggu Ke-4' ELSE '' END) as week4,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) THEN 'Minggu Ke-5' ELSE '' END) as week5,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+42) THEN 'Minggu Ke-6' ELSE '' END) as week6
									FROM (
											SELECT aa.ooid, aa.tgl_operasi as reg_date, aa.doctor_id
											FROM or_order aa, or_order_tdk bb, or_tindakan cc, regpatient dd
											WHERE aa.ooid=bb.ooid AND bb.otdkid=cc.otdkid AND aa.regpid=dd.regpid
												) a
										LEFT JOIN (
									    	WITH compras AS (
									            SELECT ( '{$tanggal}'::DATE + (s::TEXT || ' day')::INTERVAL )::TIMESTAMP(0) AS created
									            FROM generate_series(-31, 31, 1) AS s
									        )
									        SELECT to_char( created, 'DY'::TEXT) as hari, to_char(created,'DD-MM-YYYY') as tanggal
									        FROM compras
									    ) b ON b.tanggal = TO_CHAR(a.reg_date,'DD-MM-YYYY')
									WHERE TO_CHAR(a.reg_date,'MM-YYYY') = '{$whr_date}' AND a.doctor_id = ?
									GROUP BY 
										(CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) THEN 'Minggu Ke-1' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) THEN 'Minggu Ke-2' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) THEN 'Minggu Ke-3' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) THEN 'Minggu Ke-4' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) THEN 'Minggu Ke-5' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+42) THEN 'Minggu Ke-6' ELSE '' END)";
					$base->dbsetMode(ADODB_FETCH_ASSOC);
					$rs = $base->db->Query($sql,array($docId));

					$arrok = array();
					if($rs->EOF) {
						$arrok['week1'] = "0";
						$arrok['week2'] = "0";
						$arrok['week3'] = "0";
						$arrok['week4'] = "0";
						$arrok['week5'] = "0";
						$arrok['week6'] = "0";
					}

					while(!$rs->EOF) {
						
						$arrok['week1'] += $rs->fields['week1'] ? $rs->fields['ok'] : "0";
						$arrok['week2'] += $rs->fields['week2'] ? $rs->fields['ok'] : "0";
						$arrok['week3'] += $rs->fields['week3'] ? $rs->fields['ok'] : "0";
						$arrok['week4'] += $rs->fields['week4'] ? $rs->fields['ok'] : "0";
						$arrok['week5'] += $rs->fields['week5'] ? $rs->fields['ok'] : "0";
						$arrok['week6'] += $rs->fields['week6'] ? $rs->fields['ok'] : "0";

						$rs->moveNext();
					}

					$res['datasets'] = array(
						array(
							'label' => "Rawat Jalan",
			        'backgroundColor' => "#3e95cd",
			        'data' => array($arr['rj']['week1'],$arr['rj']['week2'],$arr['rj']['week3'],$arr['rj']['week4'],$arr['rj']['week5'],$arr['rj']['week6'])
						),
						array(
							'label' => "Rawat Inap",
			        'backgroundColor' => "#8e5ea2",
			        'data' => array($arr['ri']['week1'],$arr['ri']['week2'],$arr['ri']['week3'],$arr['ri']['week4'],$arr['ri']['week5'],$arr['ri']['week6'])
						),						
						array(
							'label' => "Operasi",
			        'backgroundColor' => "#8F5FEC",
			        'data' => array($arrok['week1'],$arrok['week2'],$arrok['week3'],$arrok['week4'],$arrok['week5'],$arrok['week6'])
						)						
					);

					break;
				default:
					$res['labels'] = array('Week 01', 'Week 02', 'Week 03', 'Week 04', 'Week 05', 'Week 06');

					//$docId = -477;
					//$tanggal = '2017-05-01 01:00:00';
					$arrDate = explode('-', $tanggal);					
					$whr_date = date('m-Y', mktime(0,0,0,$arrDate[1]-1,$arrDate[2],$arrDate[0]));

					$sql = "SELECT 
										SUM(CASE WHEN a.is_inpatient='f' THEN 1 ELSE 0 END) as rj, 
									    SUM(CASE WHEN a.is_inpatient='t' THEN 1 ELSE 0 END) as ri, 
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) THEN 'Minggu Ke-1' ELSE '' END) as week1,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) THEN 'Minggu Ke-2' ELSE '' END) as week2,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) THEN 'Minggu Ke-3' ELSE '' END) as week3,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) THEN 'Minggu Ke-4' ELSE '' END) as week4,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) THEN 'Minggu Ke-5' ELSE '' END) as week5,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+42) THEN 'Minggu Ke-6' ELSE '' END) as week6
									FROM regpatient a
										LEFT JOIN (
									    	WITH compras AS (
									            SELECT ( '{$tanggal}'::DATE + (s::TEXT || ' day')::INTERVAL )::TIMESTAMP(0) AS created
									            FROM generate_series(-31, 31, 1) AS s
									        )
									        SELECT to_char( created, 'DY'::TEXT) as hari, to_char(created,'DD-MM-YYYY') as tanggal
									        FROM compras
									    ) b ON b.tanggal = TO_CHAR(a.reg_date,'DD-MM-YYYY')
									WHERE TO_CHAR(a.reg_date,'MM-YYYY') = '{$whr_date}' AND a.doctor_id = ?
									GROUP BY 
										(CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) THEN 'Minggu Ke-1' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) THEN 'Minggu Ke-2' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) THEN 'Minggu Ke-3' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) THEN 'Minggu Ke-4' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) THEN 'Minggu Ke-5' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+42) THEN 'Minggu Ke-6' ELSE '' END)";
					//echo "<pre>$sql</pre>";
					$base->dbsetMode(ADODB_FETCH_ASSOC);
					$rs = $base->db->Query($sql,array($docId));

					$arr = array();
					if($rs->EOF) {
						$arr['rj']['week1'] = "0"; $arr['ri']['week1'] = "0";
						$arr['rj']['week2'] = "0"; $arr['ri']['week2'] = "0";
						$arr['rj']['week3'] = "0"; $arr['ri']['week3'] = "0";
						$arr['rj']['week4'] = "0"; $arr['ri']['week4'] = "0";
						$arr['rj']['week5'] = "0"; $arr['ri']['week5'] = "0";
						$arr['rj']['week6'] = "0"; $arr['ri']['week6'] = "0";
					}

					while(!$rs->EOF) {
						
						$arr['rj']['week1'] += $rs->fields['week1'] ? $rs->fields['rj'] : "0";				
						$arr['ri']['week1'] += $rs->fields['week1'] ? $rs->fields['ri'] : "0";

						$arr['rj']['week2'] += $rs->fields['week2'] ? $rs->fields['rj'] : "0";				
						$arr['ri']['week2'] += $rs->fields['week2'] ? $rs->fields['ri'] : "0";

						$arr['rj']['week3'] += $rs->fields['week3'] ? $rs->fields['rj'] : "0";				
						$arr['ri']['week3'] += $rs->fields['week3'] ? $rs->fields['ri'] : "0";

						$arr['rj']['week4'] += $rs->fields['week4'] ? $rs->fields['rj'] : "0";				
						$arr['ri']['week4'] += $rs->fields['week4'] ? $rs->fields['ri'] : "0";

						$arr['rj']['week5'] += $rs->fields['week5'] ? $rs->fields['rj'] : "0";				
						$arr['ri']['week5'] += $rs->fields['week5'] ? $rs->fields['ri'] : "0";

						$arr['rj']['week6'] += $rs->fields['week6'] ? $rs->fields['rj'] : "0";				
						$arr['ri']['week6'] += $rs->fields['week6'] ? $rs->fields['ri'] : "0";

						$rs->moveNext();
					}

					// operasi
					$sql = "SELECT 
										COUNT(a.ooid) as ok,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) THEN 'Minggu Ke-1' ELSE '' END) as week1,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) THEN 'Minggu Ke-2' ELSE '' END) as week2,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) THEN 'Minggu Ke-3' ELSE '' END) as week3,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) THEN 'Minggu Ke-4' ELSE '' END) as week4,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) THEN 'Minggu Ke-5' ELSE '' END) as week5,
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+42) THEN 'Minggu Ke-6' ELSE '' END) as week6
									FROM (
											SELECT aa.ooid, aa.tgl_operasi as reg_date, aa.doctor_id
											FROM or_order aa, or_order_tdk bb, or_tindakan cc, regpatient dd
											WHERE aa.ooid=bb.ooid AND bb.otdkid=cc.otdkid AND aa.regpid=dd.regpid
												) a
										LEFT JOIN (
									    	WITH compras AS (
									            SELECT ( '{$tanggal}'::DATE + (s::TEXT || ' day')::INTERVAL )::TIMESTAMP(0) AS created
									            FROM generate_series(-31, 31, 1) AS s
									        )
									        SELECT to_char( created, 'DY'::TEXT) as hari, to_char(created,'DD-MM-YYYY') as tanggal
									        FROM compras
									    ) b ON b.tanggal = TO_CHAR(a.reg_date,'DD-MM-YYYY')
									WHERE TO_CHAR(a.reg_date,'MM-YYYY') = '{$whr_date}' AND a.doctor_id = ?
									GROUP BY 
										(CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) THEN 'Minggu Ke-1' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+7) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) THEN 'Minggu Ke-2' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+14) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) THEN 'Minggu Ke-3' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+21) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) THEN 'Minggu Ke-4' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+28) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) THEN 'Minggu Ke-5' ELSE '' END),
									    (CASE WHEN DATE(a.reg_date) >= ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+35) AND DATE(a.reg_date) < ('{$tanggal}'::DATE-EXTRACT(DOW FROM '{$tanggal}'::DATE)::INTEGER+42) THEN 'Minggu Ke-6' ELSE '' END)";
					$base->dbsetMode(ADODB_FETCH_ASSOC);
					$rs = $base->db->Query($sql,array($docId));

					$arrok = array();
					if($rs->EOF) {
						$arrok['week1'] = "0";
						$arrok['week2'] = "0";
						$arrok['week3'] = "0";
						$arrok['week4'] = "0";
						$arrok['week5'] = "0";
						$arrok['week6'] = "0";

					}

					while(!$rs->EOF) {
						
						$arrok['week1'] += $rs->fields['week1'] ? $rs->fields['ok'] : "0";
						$arrok['week2'] += $rs->fields['week2'] ? $rs->fields['ok'] : "0";
						$arrok['week3'] += $rs->fields['week3'] ? $rs->fields['ok'] : "0";
						$arrok['week4'] += $rs->fields['week4'] ? $rs->fields['ok'] : "0";
						$arrok['week5'] += $rs->fields['week5'] ? $rs->fields['ok'] : "0";
						$arrok['week6'] += $rs->fields['week6'] ? $rs->fields['ok'] : "0";

						$rs->moveNext();
					}

					$res['datasets'] = array(
						array(
							'label' => "Rawat Jalan",
			        'backgroundColor' => "#3e95cd",
			        'data' => array($arr['rj']['week1'],$arr['rj']['week2'],$arr['rj']['week3'],$arr['rj']['week4'],$arr['rj']['week5'],$arr['rj']['week6'])
						),
						array(
							'label' => "Rawat Inap",
			        'backgroundColor' => "#8e5ea2",
			        'data' => array($arr['ri']['week1'],$arr['ri']['week2'],$arr['ri']['week3'],$arr['ri']['week4'],$arr['ri']['week5'],$arr['ri']['week6'])
						),						
						array(
							'label' => "Operasi",
			        'backgroundColor' => "#8F5FEC",
			        'data' => array($arrok['week1'],$arrok['week2'],$arrok['week3'],$arrok['week4'],$arrok['week5'],$arrok['week6'])
						)						
					);

					break;
			}		

			header('Content-Type: application/json');
			die(json_encode($res));
		}

		function sub_apiGetResultPatient($base)
		{
			//$base->db->debug = 1;
			$type = $this->get_var('type');
			$offset = intval($this->get_var('offset',0));
			$docId = $this->S['userdata']->pid; //-466;
			//$docId = -466; // demo

			if($type=='Lab') {
				$mustache = 'LabResult';
				$countmustache = 'LabCount';

				$sql = "SELECT (CASE WHEN d.pid=0 THEN (CASE WHEN d.sex_bebas='f' THEN 'female' ELSE 'male' END) ELSE (CASE WHEN e.sex='f' THEN 'female' ELSE 'male' END) END) as gender, (CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END) as pasien,
											TO_CHAR(a.order_date, 'Month DD, YYYY') as tanggal, a.locid as id_order, d.pid, d.regpid, d.no_reg as regnum 
								FROM laboratory_order_chem a
										INNER JOIN regpatient d ON d.regpid=a.regpid
										INNER JOIN person e ON e.pid=d.pid
								WHERE a.finish_date NOTNULL AND d.is_discharged <> 't' AND a.tester_id = ?
								ORDER BY a.order_date DESC LIMIT 4 OFFSET ?";
			} else {
				$mustache = 'RadResult';
				$countmustache = 'RadCount';
				//$docId = -461; //demo

				$sql = "SELECT (CASE WHEN d.pid=0 THEN (CASE WHEN d.sex_bebas='f' THEN 'female' ELSE 'male' END) ELSE (CASE WHEN e.sex='f' THEN 'female' ELSE 'male' END) END) as gender, (CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END) as pasien,
											TO_CHAR(a.tgl_order, 'Month DD, YYYY') as tanggal, d.pid, d.regpid, d.no_reg as regnum, a.romid as id_order
								FROM radiologi_order_mst a
										INNER JOIN regpatient d ON d.regpid=a.regpid
										INNER JOIN person e ON e.pid=d.pid
								WHERE a.tgl_selesai NOTNULL AND d.is_discharged <> 't' AND a.tester_id = ?
								ORDER BY a.tgl_order DESC LIMIT 4 OFFSET ?";
			}
			//echo "<pre>$sql</pre>";
			$base->dbsetMode(ADODB_FETCH_ASSOC);
			$rs = $base->db->Query($sql,array($docId, $offset));
			
			$count = 0;
			while(!$rs->EOF) {

				if($type=='Lab') {

					$sqd = "SELECT c.tipe_hasil, a.result, a.result_note, c.lpid, a.nnormal, c.is_header
                  FROM  laboratory_order_chem_detail a, laboratory_param c
                  WHERE a.lpid=c.lpid AND a.locid={$rs->fields['id_order']} AND a.id_parent=1";
	        $base->dbsetMode(ADODB_FETCH_ASSOC);
	        $rd = $base->db->Execute($sqd);

	        $flag = 'success';

	        while(!$rd->EOF) {
						$result = $this->_get_nilai_hasil($rd->fields['tipe_hasil'], $rd->fields['result']);
	          if($result=='Negatif') $result = "Negative";
	          if($result=='Positif') $result = $rd->fields['result_note'];
	          if($result=='Reactive') $result .= " (".$rd->fields['result_note'].")";

	          $flag_rev = $this->_get_flagging($base, $rd->fields['lpid'], $rd->fields['tipe_hasil'], $rd->fields['nnormal'], $result); 
	          if ($flag_rev=='*') {
	          	$flag = 'danger';
	          	break;
	          }

	          $sql_child = "SELECT c.lpname as sublpname2, a.result as subresult2, a.result_note as subresult_note2, 
	                              a.nnormal as subnnormal2, c.lpsatuan as sublpsatuan2, c.is_header as is_header2, a.lpid,
	                              c.tipe_hasil as subtipe_hasil2
	                        FROM laboratory_order_chem_detail a
	                            LEFT JOIN laboratory_param c ON c.lpid=a.lpid, laboratory_param_detail b 
	                        WHERE a.locid={$rs->fields['id_order']} AND a.lpid_parent=b.lpid_parent AND a.lpid=b.lpid 
	                              AND b.lpid_parent=".$rd->fields['lpid']." AND a.lpid_parent = ".$rd->fields['lpid']." AND a.id_parent=2 
	                        ORDER BY b.lpid_urut";
	          $base->dbsetMode(ADODB_FETCH_ASSOC);
	          $rs_child = $base->dbquery($sql_child);

	          while((!$rs_child->EOF)&&($rd->fields['is_header']=='t'))
          	{
          		$subresult = $this->_get_nilai_hasil($rs_child->fields['subtipe_hasil2'], $rs_child->fields['subresult2']);
	            if($subresult=='Negatif') $subresult = "Negative";
	            if($subresult=='Positif') $subresult = $rs_child->fields['subresult_note2'];
	            if($subresult=='Reactive') $subresult .= " (".$rs_child->fields['subresult_note2'].")";

	            $subflag_rev = $this->_get_flagging($base, $rs_child->fields['lpid'], $rs_child->fields['subtipe_hasil2'], $rs_child->fields['subnnormal2'], $subresult); 
	            if ($subflag_rev=='*') {
		          	$subflag = 'danger';
		          	break;
		          }

		          $sql_child3="SELECT c.lpname as subsublpname3, a.result as subsubresult3, COALESCE(a.result_note,'') as subsubresult_note3, 
	                                a.nnormal as subsubnnormal3, c.lpsatuan as subsublpsatuan3, c.tipe_hasil as subsubtipe_hasil3
	                        FROM laboratory_order_chem_detail a
	                              LEFT JOIN laboratory_param c ON c.lpid=a.lpid, laboratory_param_detail b 
	                        WHERE a.locid={$rs->fields['id_order']} AND a.lpid_parent=b.lpid_parent AND a.lpid=b.lpid 
	                              AND b.lpid_parent=".$rs_child->fields['lpid']." AND a.lpid_parent = ".$rs_child->fields['lpid']." AND a.id_parent=3 
	                        ORDER BY b.lpid_urut";
	            $base->dbsetMode(ADODB_FETCH_ASSOC);
	            $rs_child3=$base->dbquery($sql_child3);

	            $iii = 0;
	            while((!$rs_child3->EOF)&&($rs_child->fields['is_header2']=='t'))
	            {
	              $subsubresult = $this->_get_nilai_hasil($rs_child3->fields['subsubtipe_hasil3'], $rs_child3->fields['subsubresult3']);
	              if($subsubresult=='Negatif') $subsubresult = "Negative";
	              if($subsubresult=='Positif') $subsubresult = $rs_child3->fields['subsubresult_note3'];
	              if($subsubresult=='Reactive') $subsubresult .= " (".$rs_child3->fields['subsubresult_note3'].")";

	              $subsubflag_rev = $this->_get_flagging($base, $rs_child3->fields['lpid'], $rs_child3->fields['subsubtipe_hasil3'], $rs_child3->fields['subsubnnormal3'], $subsubresult); 
	              if ($subsubflag_rev=='*') {
			          	$subsubflag = 'danger';
			          	break;
			          }

	              $rs_child3->moveNext();
	            }

	            if ($subsubflag=='danger') {
		          	$subflag = 'danger';
		          	break;
		          }

          		$rs_child->moveNext();
          	}

          	if ($subflag=='danger') {
	          	$flag = 'danger';
	          	break;
	          }

	          $rd->moveNext();
	        }

          $rs->fields['alert'] = $flag;
				}

				$res[$mustache][] = $rs->fields;
				$count++;
				$rs->moveNext();
			}

			$res[$mustache][0][$countmustache] = $count;

			header('Content-Type: application/json');
			die(json_encode((object)$res));
		}

	}

	auto_exec(__FILE__);