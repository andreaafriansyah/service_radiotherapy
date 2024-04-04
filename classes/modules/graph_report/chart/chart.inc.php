<?php
/****************************************************
  @author  d-Rak
  Hari/Tanggal : Rabu 01 Okt 2014
****************************************************/

loadClass('dateparse');
class chart extends graph_report
{
	var $tpl = "";
	var $modname = "chart";
	var $errormsg="";
	
	function chart(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("chart: base class not loaded");
    
	    $this->modules();

	    if (method_exists($this,"sub_$submenu"))
	    {
	      $func = "sub_$submenu";
	      $this->$func($base);
	    }
	    else htmldie("chart: no submenu '$submenu' function");
	    return $this;
	}/*}}}*/
	
	/** controller, sub command dari module ini dari param 'cmd',
	 *  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
	    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
	    {
	      $func = "sub_$submenu";
	      $this->$func($base);
	    }
		else return $this->sub_view_flow($base);
	}/*}}}*/

	function sub_chart_census($base)/*{{{*/
	{	
		$tpl = $base->_get_tpl('chart.census.html');		
		$y = $this->get_var('y',date('Y'));
		$m1 = $this->get_var('m',date('m'));		
		$m2 = $this->get_var('m2',date('m'));		
		$areyouready = $this->get_var('areyouready');

		$dp = new dateparse;
    	$dt = $this->fill_date_options($base,$tpl);
		
		if($areyouready)
		{
			$hide = '';

			if($m1==$m2) // 1 bulan 
			{
				$tglawal = 1;
				$tglakhir = date('d-m-Y', mktime(0,0,0,date('m')+1,0,date('Y')));
				$vcat = "";
				for($tgl=$tglawal;$tgl<=$tglakhir;$tgl++)
				{					
					$vcat .= "'{$tgl}',";
				}

				$vcat = rtrim($vcat,"'");

				$m1 = str_pad($m1, 2, '0', STR_PAD_LEFT);
				$sql = "(SELECT d.did, d.name_formal, TO_CHAR(r.reg_date, 'DD') as hari, COUNT(r.regpid) as jml
						FROM regpatient r 
							INNER JOIN department d ON d.did = r.current_dept_nr
						WHERE d.did IN (5,18) AND TO_CHAR(r.reg_date, 'MM-YYYY') = '{$m1}-{$y}'
						GROUP BY d.did, d.name_formal, TO_CHAR(r.reg_date, 'DD')
						ORDER BY d.did, TO_CHAR(r.reg_date, 'DD'))
						UNION ALL
						(SELECT 0, 'Rawat Jalan', TO_CHAR(r.reg_date, 'DD') as hari, COUNT(r.regpid) as jml
						FROM regpatient r 
							INNER JOIN department d ON d.did = r.current_dept_nr
						WHERE d.did NOT IN (5,18) AND TO_CHAR(r.reg_date, 'MM-YYYY') = '{$m1}-{$y}'
						GROUP BY TO_CHAR(r.reg_date, 'DD')
						ORDER BY TO_CHAR(r.reg_date, 'DD'))";
				$rs = $base->dbQuery($sql);
				
				if(!$rs->EOF) while(!$rs->EOF) {
					$dept[$rs->fields['did']] = $rs->fields['name_formal'];
					$arr[$rs->fields['did']][$rs->fields['hari']] = $rs->fields['jml'];
					$rs->moveNext();
				}

				$vseries = "";
				if($arr && is_array($arr) && count($arr)>0) foreach($arr as $did => $arr_isi) {					
					$vseries .= "{name:'{$dept[$did]}', data:[";					
					$vseries_isi = "";
					for($tgl=$tglawal;$tgl<=$tglakhir;$tgl++)
					{
						$day = str_pad($tgl, 2, '0', STR_PAD_LEFT);						
						if($arr[$did][$day]) $vseries_isi .= "{$arr[$did][$day]},";
						else $vseries_isi .= "0,";
					}

					$vseries_isi = rtrim($vseries_isi, ',');
					$vseries .= "{$vseries_isi}]},";
				}
				$vseries = rtrim($vseries, ',');
			}
			else
			{
				$vcat = "";
				for($bln=$m1;$bln<=$m2;$bln++)
				{					
					$bulan = $bln;
					$vcat .= "'{$dp->monthnamelong[$bulan]}',";
				}

				$vcat = rtrim($vcat,"'");

				$m1 = str_pad($m1, 2, '0', STR_PAD_LEFT);
				$m2 = str_pad($m2, 2, '0', STR_PAD_LEFT);
				$sql = "(SELECT d.did, d.name_formal, TO_CHAR(r.reg_date, 'MM') as bln, COUNT(r.regpid) as jml
						FROM regpatient r 
							INNER JOIN department d ON d.did = r.current_dept_nr
						WHERE d.did IN (5,18) AND TO_CHAR(r.reg_date, 'MM-YYYY') BETWEEN '{$m1}-{$y}' AND '{$m2}-{$y}'
						GROUP BY d.did, d.name_formal, TO_CHAR(r.reg_date, 'MM')
						ORDER BY d.did, TO_CHAR(r.reg_date, 'MM'))
						UNION ALL
						(SELECT 0, 'Rawat Jalan', TO_CHAR(r.reg_date, 'MM') as bln, COUNT(r.regpid) as jml
						FROM regpatient r 
							INNER JOIN department d ON d.did = r.current_dept_nr
						WHERE d.did NOT IN (5,18) AND TO_CHAR(r.reg_date, 'MM-YYYY') BETWEEN '{$m1}-{$y}' AND '{$m2}-{$y}'
						GROUP BY TO_CHAR(r.reg_date, 'MM')
						ORDER BY TO_CHAR(r.reg_date, 'MM'))";
				$rs = $base->dbQuery($sql);
				
				if(!$rs->EOF) while(!$rs->EOF) {
					$dept[$rs->fields['did']] = $rs->fields['name_formal'];
					$arr[$rs->fields['did']][$rs->fields['bln']] = $rs->fields['jml'];
					$rs->moveNext();
				}

				$vseries = "";
				if($arr && is_array($arr) && count($arr)>0) foreach($arr as $did => $arr_isi) {										
					$vseries .= "{name:'{$dept[$did]}', data:[";					
					$vseries_isi = "";
					for($bln=$m1;$bln<=$m2;$bln++)
					{						
						$month = str_pad($bln, 2, '0', STR_PAD_LEFT);
						if($arr[$did][$month]) $vseries_isi .= "{$arr[$did][$month]},";
						else $vseries_isi .= "0,";
					}
					
					$vseries_isi = rtrim($vseries_isi, ',');
					$vseries .= "{$vseries_isi}]},";
				}
				$vseries = rtrim($vseries, ',');
			}
		}
		else
			$hide = 'none';
		
		$m1 = intval($m1);
		$tpl->assign(array(
			'TITLE' 	=> $base->getlang('Sensus Pasien'),			
			'Periode'	=> $base->getlang('Periode'),
			'HIDE'		=> $hide,
			'CARI'		=> $base->getlang('Cari'),
			'SUBTITLE'	=> $base->getlang('Periode') . ' : ' . $dp->monthnamelong[$m1] . ' - ' . $dp->monthnamelong[$m2] . ' ' . $y,
			'VCAT'		=> $vcat,
			'VSERIES'	=> $vseries,
			'JUMLAH'	=> $base->getlang('Jumlah'),
			'SID' 		=> MYSID					
		));
		
		$this->tpl = $tpl;
	}	

	function sub_chart_census_inap($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('chart.census_inap.html');		
		$y = $this->get_var('y',date('Y'));
		$m1 = $this->get_var('m',date('m'));		
		$m2 = $this->get_var('m2',date('m'));		
		$areyouready = $this->get_var('areyouready');

		$dp = new dateparse;
    	$dt = $this->fill_date_options($base,$tpl);

    	if($areyouready)
		{
			$hide = '';

			if($m1==$m2) // 1 bulan 
			{
				$tglawal = 1;
				$tglakhir = date('d-m-Y', mktime(0,0,0,date('m')+1,0,date('Y')));
				$vcat = "";
				for($tgl=$tglawal;$tgl<=$tglakhir;$tgl++)
				{					
					$vcat .= "'{$tgl}',";
				}

				$vcat = rtrim($vcat,"'");

				$m1 = str_pad($m1, 2, '0', STR_PAD_LEFT);
				$sql = "SELECT xx.hari, xx.hcid, xx.class_name, SUM(xx.jml) as jml
						FROM (                   
						(SELECT TO_CHAR(a.reg_date, 'DD') as hari, b.hcid, b.class_name, COUNT(a.regpid) as jml
						FROM regpatient a
							INNER JOIN (
						    	SELECT x.hbid, z.hcid, z.class_name
						        FROM hotel_bed x, hotel_room y, hotel_class z
						        WHERE x.hrid=y.hrid AND x.is_del<>'t' AND x.is_temporary_closed<>'t'
						        	AND y.hcid=z.hcid AND y.is_del<>'t' AND y.is_temporary_closed<>'t'
						            AND z.is_delete<>'t' AND z.is_temp_closed<>'t'
						    ) b ON b.hbid=a.current_bed_nr
						WHERE a.regpid NOT IN (SELECT x.regpid FROM patient_bed_usage x GROUP BY x.regpid)
							AND TO_CHAR(a.reg_date, 'MM-YYYY') = '{$m1}-{$y}' 
						GROUP BY TO_CHAR(a.reg_date, 'DD'), b.hcid, b.class_name)
						UNION ALL
						(SELECT TO_CHAR(a.start_date, 'DD'), b.hcid, b.class_name, COUNT(a.pbuid) as jml
						FROM patient_bed_usage a
						INNER JOIN (
						    	SELECT x.hbid, z.hcid, z.class_name
						        FROM hotel_bed x, hotel_room y, hotel_class z
						        WHERE x.hrid=y.hrid AND x.is_del<>'t' AND x.is_temporary_closed<>'t'
						        	AND y.hcid=z.hcid AND y.is_del<>'t' AND y.is_temporary_closed<>'t'
						            AND z.is_delete<>'t' AND z.is_temp_closed<>'t'
						    ) b ON b.hbid=a.hbid
						WHERE TO_CHAR(a.start_date, 'MM') = '{$m1}' AND TO_CHAR(a.exit_date, 'MM') = '{$m1}'
							AND TO_CHAR(a.start_date, 'YYYY') = '{$y}'
						GROUP BY TO_CHAR(a.start_date, 'DD'), b.hcid, b.class_name)    
						) xx
						GROUP BY xx.hari, xx.hcid, xx.class_name";
				$rs = $base->dbQuery($sql);
				
				if(!$rs->EOF) while(!$rs->EOF) {
					$dept[$rs->fields['hcid']] = $rs->fields['class_name'];
					$arr[$rs->fields['hcid']][$rs->fields['hari']] = $rs->fields['jml'];
					$rs->moveNext();
				}

				$vseries = "";
				if($arr && is_array($arr) && count($arr)>0) foreach($arr as $hcid => $arr_isi) {					
					$vseries .= "{name:'{$dept[$hcid]}', data:[";					
					$vseries_isi = "";
					for($tgl=$tglawal;$tgl<=$tglakhir;$tgl++)
					{
						$day = str_pad($tgl, 2, '0', STR_PAD_LEFT);						
						if($arr[$hcid][$day]) $vseries_isi .= "{$arr[$hcid][$day]},";
						else $vseries_isi .= "0,";
					}

					$vseries_isi = rtrim($vseries_isi, ',');
					$vseries .= "{$vseries_isi}]},";
				}
				$vseries = rtrim($vseries, ',');
			}
			else
			{
				$vcat = "";
				for($bln=$m1;$bln<=$m2;$bln++)
				{					
					$bulan = $bln;
					$vcat .= "'{$dp->monthnamelong[$bulan]}',";
				}

				$vcat = rtrim($vcat,"'");

				$m1 = str_pad($m1, 2, '0', STR_PAD_LEFT);
				$m2 = str_pad($m2, 2, '0', STR_PAD_LEFT);
				$sql = "SELECT xx.bln, xx.hcid, xx.class_name, SUM(xx.jml) as jml
						FROM (                   
						(SELECT TO_CHAR(a.reg_date, 'MM') as bln, b.hcid, b.class_name, COUNT(a.regpid) as jml
						FROM regpatient a
							INNER JOIN (
						    	SELECT x.hbid, z.hcid, z.class_name
						        FROM hotel_bed x, hotel_room y, hotel_class z
						        WHERE x.hrid=y.hrid AND x.is_del<>'t' AND x.is_temporary_closed<>'t'
						        	AND y.hcid=z.hcid AND y.is_del<>'t' AND y.is_temporary_closed<>'t'
						            AND z.is_delete<>'t' AND z.is_temp_closed<>'t'
						    ) b ON b.hbid=a.current_bed_nr
						WHERE a.regpid NOT IN (SELECT x.regpid FROM patient_bed_usage x GROUP BY x.regpid)
							AND TO_CHAR(a.reg_date, 'MM') BETWEEN '{$m1}' AND '{$m2}' AND TO_CHAR(a.reg_date, 'YYYY') = '{$y}}'
						GROUP BY TO_CHAR(a.reg_date, 'MM'), b.hcid, b.class_name)
						UNION ALL
						(SELECT TO_CHAR(a.start_date, 'MM'), b.hcid, b.class_name, COUNT(a.pbuid) as jml
						FROM patient_bed_usage a
						INNER JOIN (
						    	SELECT x.hbid, z.hcid, z.class_name
						        FROM hotel_bed x, hotel_room y, hotel_class z
						        WHERE x.hrid=y.hrid AND x.is_del<>'t' AND x.is_temporary_closed<>'t'
						        	AND y.hcid=z.hcid AND y.is_del<>'t' AND y.is_temporary_closed<>'t'
						            AND z.is_delete<>'t' AND z.is_temp_closed<>'t'
						    ) b ON b.hbid=a.hbid
						WHERE TO_CHAR(a.start_date, 'MM') >= '{$m1}' AND TO_CHAR(a.exit_date, 'MM') <= '{$m2}'
							AND TO_CHAR(a.start_date, 'YYYY') = '{$y}'
						GROUP BY TO_CHAR(a.start_date, 'MM'), b.hcid, b.class_name)    
						) xx
						GROUP BY xx.bln, xx.hcid, xx.class_name";
				$rs = $base->dbQuery($sql);
				
				if(!$rs->EOF) while(!$rs->EOF) {
					$dept[$rs->fields['hcid']] = $rs->fields['class_name'];
					$arr[$rs->fields['hcid']][$rs->fields['bln']] = $rs->fields['jml'];
					$rs->moveNext();
				}

				$vseries = "";
				if($arr && is_array($arr) && count($arr)>0) foreach($arr as $hcid => $arr_isi) {										
					$vseries .= "{name:'{$dept[$hcid]}', data:[";					
					$vseries_isi = "";
					for($bln=$m1;$bln<=$m2;$bln++)
					{						
						$month = str_pad($bln, 2, '0', STR_PAD_LEFT);
						if($arr[$hcid][$month]) $vseries_isi .= "{$arr[$hcid][$month]},";
						else $vseries_isi .= "0,";
					}
					
					$vseries_isi = rtrim($vseries_isi, ',');
					$vseries .= "{$vseries_isi}]},";
				}
				$vseries = rtrim($vseries, ',');
			}
		}
		else
			$hide = 'none';

		$tpl->assign(array(
			'TITLE' 	=> $base->getlang('Sensus Pasien Rawat Inap'),			
			'Periode'	=> $base->getlang('Periode'),
			'HIDE'		=> $hide,
			'CARI'		=> $base->getlang('Cari'),
			'SUBTITLE'	=> $base->getlang('Periode') . ' : ' . $dp->monthnamelong[$m1] . ' - ' . $dp->monthnamelong[$m2] . ' ' . $y,			
			'JUMLAH'	=> $base->getlang('Jumlah'),
			'VCAT'		=> $vcat,
			'VSERIES'	=> $vseries,
			'SID' 		=> MYSID					
		));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_chart_region_census($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('chart.region_census.html');		
		$y = $this->get_var('y',date('Y'));
		$m1 = $this->get_var('m',date('m'));		
		$m2 = $this->get_var('m2',date('m'));		
		$areyouready = $this->get_var('areyouready');

		$dp = new dateparse;
    	$dt = $this->fill_date_options($base,$tpl);

    	if($areyouready)
		{
			$hide = '';

			if($m1==$m2) // 1 bulan 
			{
				$tglawal = 1;
				$tglakhir = date('d-m-Y', mktime(0,0,0,date('m')+1,0,date('Y')));
				$vcat = "";
				for($tgl=$tglawal;$tgl<=$tglakhir;$tgl++)
				{					
					$vcat .= "'{$tgl}',";
				}

				$vcat = rtrim($vcat,"'");

				$m1 = str_pad($m1, 2, '0', STR_PAD_LEFT);
				$sql = "(SELECT TO_CHAR(a.reg_date, 'DD') as hari
								, replace(TRIM(replace(TRIM(replace(UPPER(b.kabupaten), 'KOTA', '')) , 'KAB.', '')),' SELATAN', '') as kabupaten
								, COUNT(a.regpid) as jml
						FROM regpatient a
						    INNER JOIN (SELECT a.pid, a.kabupaten
								FROM person a
								WHERE a.pid>0 AND (LOWER(a.kabupaten) LIKE LOWER('%jakarta%')
									OR LOWER(a.kabupaten) LIKE LOWER('%bogor%')
						    		OR LOWER(a.kabupaten) LIKE LOWER('%bekasi%')
						    		OR LOWER(a.kabupaten) LIKE LOWER('%tangerang%')
						    		OR LOWER(a.kabupaten) LIKE LOWER('%depok%'))) b ON b.pid=a.pid
						WHERE TO_CHAR(a.reg_date, 'MM-YYYY') = '{$m1}-{$y}' 
						GROUP BY TO_CHAR(a.reg_date, 'DD'), replace(TRIM(replace(TRIM(replace(UPPER(b.kabupaten), 'KOTA', '')) , 'KAB.', '')),' SELATAN', ''))
						UNION ALL
						(SELECT TO_CHAR(a.reg_date, 'DD') as hari, 'Luar Jabodetabek', COUNT(a.regpid) as jml 
						FROM regpatient a
						WHERE TO_CHAR(a.reg_date, 'MM-YYYY') = '{$m1}-{$y}' 
								AND a.pid NOT IN (SELECT a.pid
												FROM person a
												WHERE a.pid>0 AND (LOWER(a.kabupaten) LIKE LOWER('%jakarta%')
													OR LOWER(a.kabupaten) LIKE LOWER('%bogor%')
										    		OR LOWER(a.kabupaten) LIKE LOWER('%bekasi%')
										    		OR LOWER(a.kabupaten) LIKE LOWER('%tangerang%')
										    		OR LOWER(a.kabupaten) LIKE LOWER('%depok%')))
						GROUP BY TO_CHAR(a.reg_date, 'DD'))";				
				$rs = $base->dbQuery($sql);
				
				if(!$rs->EOF) while(!$rs->EOF) {
					$dept[$rs->fields['kabupaten']] = $rs->fields['kabupaten'];
					$arr[$rs->fields['kabupaten']][$rs->fields['hari']] = $rs->fields['jml'];
					$rs->moveNext();
				}

				$vseries = "";
				if($arr && is_array($arr) && count($arr)>0) foreach($arr as $kabupaten => $arr_isi) {					
					$vseries .= "{name:'{$dept[$kabupaten]}', data:[";					
					$vseries_isi = "";
					for($tgl=$tglawal;$tgl<=$tglakhir;$tgl++)
					{
						$day = str_pad($tgl, 2, '0', STR_PAD_LEFT);						
						if($arr[$kabupaten][$day]) $vseries_isi .= "{$arr[$kabupaten][$day]},";
						else $vseries_isi .= "0,";
					}

					$vseries_isi = rtrim($vseries_isi, ',');
					$vseries .= "{$vseries_isi}]},";
				}
				$vseries = rtrim($vseries, ',');
			}
			else
			{
				$vcat = "";
				for($bln=$m1;$bln<=$m2;$bln++)
				{					
					$bulan = $bln;
					$vcat .= "'{$dp->monthnamelong[$bulan]}',";
				}

				$vcat = rtrim($vcat,"'");

				$m1 = str_pad($m1, 2, '0', STR_PAD_LEFT);
				$m2 = str_pad($m2, 2, '0', STR_PAD_LEFT);				
				$sql = "(SELECT TO_CHAR(a.reg_date, 'MM') as bln
								, replace(TRIM(replace(TRIM(replace(UPPER(b.kabupaten), 'KOTA', '')) , 'KAB.', '')),' SELATAN', '') as kabupaten
								, COUNT(a.regpid) as jml
						FROM regpatient a
						    INNER JOIN (SELECT a.pid, a.kabupaten
								FROM person a
								WHERE a.pid>0 AND (LOWER(a.kabupaten) LIKE LOWER('%jakarta%')
									OR LOWER(a.kabupaten) LIKE LOWER('%bogor%')
						    		OR LOWER(a.kabupaten) LIKE LOWER('%bekasi%')
						    		OR LOWER(a.kabupaten) LIKE LOWER('%tangerang%')
						    		OR LOWER(a.kabupaten) LIKE LOWER('%depok%'))) b ON b.pid=a.pid
						WHERE TO_CHAR(a.reg_date, 'MM') >= '{$m1}' AND TO_CHAR(a.reg_date, 'MM') <= '{$m2}' AND TO_CHAR(a.reg_date, 'YYYY') >= '{$y}' 
						GROUP BY TO_CHAR(a.reg_date, 'MM'), replace(TRIM(replace(TRIM(replace(UPPER(b.kabupaten), 'KOTA', '')) , 'KAB.', '')),' SELATAN', ''))
						UNION ALL
						(SELECT TO_CHAR(a.reg_date, 'MM') as hari, 'Luar Jabodetabek', COUNT(a.regpid) as jml 
						FROM regpatient a
						WHERE TO_CHAR(a.reg_date, 'MM') >= '{$m1}' AND TO_CHAR(a.reg_date, 'MM') <= '{$m2}' AND TO_CHAR(a.reg_date, 'YYYY') >= '{$y}' 
								AND a.pid NOT IN (SELECT a.pid
												FROM person a
												WHERE a.pid>0 AND (LOWER(a.kabupaten) LIKE LOWER('%jakarta%')
													OR LOWER(a.kabupaten) LIKE LOWER('%bogor%')
										    		OR LOWER(a.kabupaten) LIKE LOWER('%bekasi%')
										    		OR LOWER(a.kabupaten) LIKE LOWER('%tangerang%')
										    		OR LOWER(a.kabupaten) LIKE LOWER('%depok%')))
						GROUP BY TO_CHAR(a.reg_date, 'MM'))";
				//echo "<pre>$sql</pre>";
				$rs = $base->dbQuery($sql);
				
				if(!$rs->EOF) while(!$rs->EOF) {
					$dept[$rs->fields['kabupaten']] = $rs->fields['kabupaten'];
					$arr[$rs->fields['kabupaten']][$rs->fields['bln']] = $rs->fields['jml'];
					$rs->moveNext();
				}

				$vseries = "";
				if($arr && is_array($arr) && count($arr)>0) foreach($arr as $kabupaten => $arr_isi) {										
					$vseries .= "{name:'{$dept[$kabupaten]}', data:[";					
					$vseries_isi = "";
					for($bln=$m1;$bln<=$m2;$bln++)
					{						
						$month = str_pad($bln, 2, '0', STR_PAD_LEFT);
						if($arr[$kabupaten][$month]) $vseries_isi .= "{$arr[$kabupaten][$month]},";
						else $vseries_isi .= "0,";
					}
					
					$vseries_isi = rtrim($vseries_isi, ',');
					$vseries .= "{$vseries_isi}]},";
				}
				$vseries = rtrim($vseries, ',');
			}
		}
		else
			$hide = 'none';

		$tpl->assign(array(
			'TITLE' 	=> $base->getlang('Sensus Pasien Per Wilayah'),			
			'Periode'	=> $base->getlang('Periode'),
			'HIDE'		=> $hide,
			'CARI'		=> $base->getlang('Cari'),
			'SUBTITLE'	=> $base->getlang('Periode') . ' : ' . $dp->monthnamelong[$m1] . ' - ' . $dp->monthnamelong[$m2] . ' ' . $y,			
			'JUMLAH'	=> $base->getlang('Jumlah'),
			'VCAT'		=> $vcat,
			'VSERIES'	=> $vseries,
			'SID' 		=> MYSID					
		));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_chart_ok($base)/*{{{*/
	{
		#$base->db->debug = true;

		$tpl = $base->_get_tpl('chart.ok.html');		
		$y = $this->get_var('y',date('Y'));
		$m1 = $this->get_var('m',date('m'));		
		$m2 = $this->get_var('m2',date('m'));		
		$areyouready = $this->get_var('areyouready');
		$tipe_ok = $this->get_var('tipe_ok');

		$dp = new dateparse;
    	$dt = $this->fill_date_options($base,$tpl);

    	if($areyouready)
		{
			$hide = '';

			$addSQL = "";
			if ($tipe_ok)
				$addSQL = " AND a.type_ok = ".$tipe_ok;

			if($m1==$m2) // 1 bulan 
			{
				$tglawal = 1;
				$tglakhir = date('d-m-Y', mktime(0,0,0,date('m')+1,0,date('Y')));
				$vcat = "";
				for($tgl=$tglawal;$tgl<=$tglakhir;$tgl++)
				{					
					$vcat .= "'{$tgl}',";
				}

				$vcat = rtrim($vcat,"'");

				$m1 = str_pad($m1, 2, '0', STR_PAD_LEFT);
				$sql = "SELECT TO_CHAR(a.tgl_operasi, 'DD') as hari
								, b.ortype_name as kabupaten
								, COUNT(a.ooid) as jml
						FROM or_order a
						    LEFT JOIN or_type b ON a.or_type=b.otid
						WHERE TO_CHAR(a.tgl_operasi, 'MM-YYYY') = '{$m1}-{$y}'
							AND a.status_approve = 1 $addSQL
						GROUP BY TO_CHAR(a.tgl_operasi, 'DD'), b.ortype_name";				
				$rs = $base->dbQuery($sql);
				
				if(!$rs->EOF) while(!$rs->EOF) {
					$dept[$rs->fields['kabupaten']] = $rs->fields['kabupaten'];
					$arr[$rs->fields['kabupaten']][$rs->fields['hari']] = $rs->fields['jml'];
					$rs->moveNext();
				}

				$vseries = "";
				if($arr && is_array($arr) && count($arr)>0) foreach($arr as $kabupaten => $arr_isi) {					
					$vseries .= "{name:'{$dept[$kabupaten]}', data:[";					
					$vseries_isi = "";
					for($tgl=$tglawal;$tgl<=$tglakhir;$tgl++)
					{
						$day = str_pad($tgl, 2, '0', STR_PAD_LEFT);						
						if($arr[$kabupaten][$day]) $vseries_isi .= "{$arr[$kabupaten][$day]},";
						else $vseries_isi .= "0,";
					}

					$vseries_isi = rtrim($vseries_isi, ',');
					$vseries .= "{$vseries_isi}]},";
				}
				$vseries = rtrim($vseries, ',');
			}
			else
			{
				$vcat = "";
				for($bln=$m1;$bln<=$m2;$bln++)
				{					
					$bulan = $bln;
					$vcat .= "'{$dp->monthnamelong[$bulan]}',";
				}

				$vcat = rtrim($vcat,"'");

				$m1 = str_pad($m1, 2, '0', STR_PAD_LEFT);
				$m2 = str_pad($m2, 2, '0', STR_PAD_LEFT);								
				$sql = "SELECT TO_CHAR(a.tgl_operasi, 'MM') as bln
								, b.ortype_name as kabupaten
								, COUNT(a.ooid) as jml
						FROM or_order a
						    LEFT JOIN or_type b ON a.or_type=b.otid
						WHERE TO_CHAR(a.tgl_operasi, 'MM') >= '{$m1}' AND TO_CHAR(a.tgl_operasi, 'MM') <= '{$m2}' AND TO_CHAR(a.tgl_operasi, 'YYYY') >= '{$y}' 
							AND a.status_approve = 1 $addSQL
						GROUP BY TO_CHAR(a.tgl_operasi, 'MM'), b.ortype_name";
				//echo "<pre>$sql</pre>";
				$rs = $base->dbQuery($sql);
				
				if(!$rs->EOF) while(!$rs->EOF) {
					$dept[$rs->fields['kabupaten']] = $rs->fields['kabupaten'];
					$arr[$rs->fields['kabupaten']][$rs->fields['bln']] = $rs->fields['jml'];
					$rs->moveNext();
				}

				$vseries = "";
				if($arr && is_array($arr) && count($arr)>0) foreach($arr as $kabupaten => $arr_isi) {										
					$vseries .= "{name:'{$dept[$kabupaten]}', data:[";					
					$vseries_isi = "";
					for($bln=$m1;$bln<=$m2;$bln++)
					{						
						$month = str_pad($bln, 2, '0', STR_PAD_LEFT);
						if($arr[$kabupaten][$month]) $vseries_isi .= "{$arr[$kabupaten][$month]},";
						else $vseries_isi .= "0,";
					}
					
					$vseries_isi = rtrim($vseries_isi, ',');
					$vseries .= "{$vseries_isi}]},";
				}
				$vseries = rtrim($vseries, ',');
			}
		}
		else
			$hide = 'none';

		$sqlto = "SELECT 'OK UMUM' AS name, 1 AS id UNION
				SELECT 'OK MATA' AS name, 2 AS id
				ORDER BY id";
		$rsto = $base->dbQuery($sqlto);

		$tpl->assign(array(
			'TITLE' 	=> $base->getlang('Grafik Pasien OK'),			
			'Periode'	=> $base->getlang('Periode'),
			'HIDE'		=> $hide,
			'CARI'		=> $base->getlang('Cari'),
			'SUBTITLE'	=> $base->getlang('Periode') . ' : ' . $dp->monthnamelong[$m1] . ' - ' . $dp->monthnamelong[$m2] . ' ' . $y,			
			'JUMLAH'	=> $base->getlang('Jumlah'),
			'VCAT'		=> $vcat,
			'VSERIES'	=> $vseries,
			'CBTIPE_OK'	=> $rsto->getMenu2('tipe_ok', $tipe_ok, true, false, 0, 'class="textbox" id="tipe_ok"'),
			'SID' 		=> MYSID					
		));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_chart_vk($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('chart.vk.html');		
		$y = $this->get_var('y',date('Y'));
		$m1 = $this->get_var('m',date('m'));		
		$m2 = $this->get_var('m2',date('m'));		
		$areyouready = $this->get_var('areyouready');

		$dp = new dateparse;
    	$dt = $this->fill_date_options($base,$tpl);

    	if($areyouready)
		{
			$hide = '';

			if($m1==$m2) // 1 bulan 
			{
				$tglawal = 1;
				$tglakhir = date('d-m-Y', mktime(0,0,0,date('m')+1,0,date('Y')));
				$vcat = "";
				for($tgl=$tglawal;$tgl<=$tglakhir;$tgl++)
				{					
					$vcat .= "'{$tgl}',";
				}

				$vcat = rtrim($vcat,"'");

				$m1 = str_pad($m1, 2, '0', STR_PAD_LEFT);
				$sql = "SELECT TO_CHAR(a.tgl_bersalin, 'DD') as hari
								, b.ob_tipe_name as kabupaten
								, COUNT(a.oboid) as jml
						FROM ob_order a
						    INNER JOIN ob_tipe b ON a.tipe_persalinan=b.obtid
						WHERE TO_CHAR(a.tgl_bersalin, 'MM-YYYY') = '{$m1}-{$y}' 
						GROUP BY TO_CHAR(a.tgl_bersalin, 'DD'), b.ob_tipe_name";				
				$rs = $base->dbQuery($sql);
				
				if(!$rs->EOF) while(!$rs->EOF) {
					$dept[$rs->fields['kabupaten']] = $rs->fields['kabupaten'];
					$arr[$rs->fields['kabupaten']][$rs->fields['hari']] = $rs->fields['jml'];
					$rs->moveNext();
				}

				$vseries = "";
				if($arr && is_array($arr) && count($arr)>0) foreach($arr as $kabupaten => $arr_isi) {					
					$vseries .= "{name:'{$dept[$kabupaten]}', data:[";					
					$vseries_isi = "";
					for($tgl=$tglawal;$tgl<=$tglakhir;$tgl++)
					{
						$day = str_pad($tgl, 2, '0', STR_PAD_LEFT);						
						if($arr[$kabupaten][$day]) $vseries_isi .= "{$arr[$kabupaten][$day]},";
						else $vseries_isi .= "0,";
					}

					$vseries_isi = rtrim($vseries_isi, ',');
					$vseries .= "{$vseries_isi}]},";
				}
				$vseries = rtrim($vseries, ',');
			}
			else
			{
				$vcat = "";
				for($bln=$m1;$bln<=$m2;$bln++)
				{					
					$bulan = $bln;
					$vcat .= "'{$dp->monthnamelong[$bulan]}',";
				}

				$vcat = rtrim($vcat,"'");

				$m1 = str_pad($m1, 2, '0', STR_PAD_LEFT);
				$m2 = str_pad($m2, 2, '0', STR_PAD_LEFT);								
				$sql = "SELECT TO_CHAR(a.tgl_bersalin, 'MM') as bln
								, b.ob_tipe_name as kabupaten
								, COUNT(a.oboid) as jml
						FROM ob_order a
						    INNER JOIN ob_tipe b ON a.tipe_persalinan=b.obtid
						WHERE TO_CHAR(a.tgl_bersalin, 'MM') >= '{$m1}' AND TO_CHAR(a.tgl_bersalin, 'MM') <= '{$m2}' AND TO_CHAR(a.tgl_bersalin, 'YYYY') >= '{$y}' 
						GROUP BY TO_CHAR(a.tgl_bersalin, 'MM'), b.ob_tipe_name";
				//echo "<pre>$sql</pre>";
				$rs = $base->dbQuery($sql);
				
				if(!$rs->EOF) while(!$rs->EOF) {
					$dept[$rs->fields['kabupaten']] = $rs->fields['kabupaten'];
					$arr[$rs->fields['kabupaten']][$rs->fields['bln']] = $rs->fields['jml'];
					$rs->moveNext();
				}

				$vseries = "";
				if($arr && is_array($arr) && count($arr)>0) foreach($arr as $kabupaten => $arr_isi) {										
					$vseries .= "{name:'{$dept[$kabupaten]}', data:[";					
					$vseries_isi = "";
					for($bln=$m1;$bln<=$m2;$bln++)
					{						
						$month = str_pad($bln, 2, '0', STR_PAD_LEFT);
						if($arr[$kabupaten][$month]) $vseries_isi .= "{$arr[$kabupaten][$month]},";
						else $vseries_isi .= "0,";
					}
					
					$vseries_isi = rtrim($vseries_isi, ',');
					$vseries .= "{$vseries_isi}]},";
				}
				$vseries = rtrim($vseries, ',');
			}
		}
		else
			$hide = 'none';

		$tpl->assign(array(
			'TITLE' 	=> $base->getlang('Grafik Pasien VK'),			
			'Periode'	=> $base->getlang('Periode'),
			'HIDE'		=> $hide,
			'CARI'		=> $base->getlang('Cari'),
			'SUBTITLE'	=> $base->getlang('Periode') . ' : ' . $dp->monthnamelong[$m1] . ' - ' . $dp->monthnamelong[$m2] . ' ' . $y,			
			'JUMLAH'	=> $base->getlang('Jumlah'),
			'VCAT'		=> $vcat,
			'VSERIES'	=> $vseries,
			'SID' 		=> MYSID					
		));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_chart_people_died($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('chart.people_died.html');		
		$y = $this->get_var('y',date('Y'));
		$m1 = $this->get_var('m',date('m'));		
		$m2 = $this->get_var('m2',date('m'));		
		$areyouready = $this->get_var('areyouready');

		$dp = new dateparse;
    	$dt = $this->fill_date_options($base,$tpl);

    	if($areyouready)
		{
			$hide = '';

			if($m1==$m2) // 1 bulan 
			{
				$tglawal = 1;
				$tglakhir = date('d-m-Y', mktime(0,0,0,date('m')+1,0,date('Y')));
				$vcat = "";
				for($tgl=$tglawal;$tgl<=$tglakhir;$tgl++)
				{					
					$vcat .= "'{$tgl}',";
				}

				$vcat = rtrim($vcat,"'");

				$m1 = str_pad($m1, 2, '0', STR_PAD_LEFT);
				$sql = "SELECT TO_CHAR(a.dead_time, 'DD') as hari
								, (CASE WHEN (a.dead_time - a.reg_date) < interval '48 hours' THEN
										'Kurang 48 Jam'
									ELSE
										'Lebih 48 Jam'
									END) as kabupaten
								, COUNT(a.regpid) as jml
						FROM regpatient a
						WHERE TO_CHAR(a.dead_time, 'MM-YYYY') = '{$m1}-{$y}' AND a.dead_time NOTNULL 
						GROUP BY TO_CHAR(a.dead_time, 'DD'), (CASE WHEN (a.dead_time - a.reg_date) < interval '48 hours' THEN
										'Kurang 48 Jam'
									ELSE
										'Lebih 48 Jam'
									END)";				
				$rs = $base->dbQuery($sql);
				
				if(!$rs->EOF) while(!$rs->EOF) {
					$dept[$rs->fields['kabupaten']] = $rs->fields['kabupaten'];
					$arr[$rs->fields['kabupaten']][$rs->fields['hari']] = $rs->fields['jml'];
					$rs->moveNext();
				}

				$vseries = "";
				if($arr && is_array($arr) && count($arr)>0) foreach($arr as $kabupaten => $arr_isi) {					
					$vseries .= "{name:'{$dept[$kabupaten]}', data:[";					
					$vseries_isi = "";
					for($tgl=$tglawal;$tgl<=$tglakhir;$tgl++)
					{
						$day = str_pad($tgl, 2, '0', STR_PAD_LEFT);						
						if($arr[$kabupaten][$day]) $vseries_isi .= "{$arr[$kabupaten][$day]},";
						else $vseries_isi .= "0,";
					}

					$vseries_isi = rtrim($vseries_isi, ',');
					$vseries .= "{$vseries_isi}]},";
				}
				$vseries = rtrim($vseries, ',');
			}
			else
			{
				$vcat = "";
				for($bln=$m1;$bln<=$m2;$bln++)
				{					
					$bulan = $bln;
					$vcat .= "'{$dp->monthnamelong[$bulan]}',";
				}

				$vcat = rtrim($vcat,"'");

				$m1 = str_pad($m1, 2, '0', STR_PAD_LEFT);
				$m2 = str_pad($m2, 2, '0', STR_PAD_LEFT);
				$sql = "SELECT TO_CHAR(a.dead_time, 'MM') as bln
								, (CASE WHEN (a.dead_time - a.reg_date) < interval '48 hours' THEN
										'Kurang 48 Jam'
									ELSE
										'Lebih 48 Jam'
									END) as kabupaten
								, COUNT(a.regpid) as jml
						FROM regpatient a
						WHERE TO_CHAR(a.dead_time, 'MM') >= '{$m1}' AND TO_CHAR(a.dead_time, 'MM') <= '{$m2}' AND TO_CHAR(a.dead_time, 'YYYY') >= '{$y}' 
							AND a.dead_time NOTNULL 
						GROUP BY TO_CHAR(a.dead_time, 'MM'), (CASE WHEN (a.dead_time - a.reg_date) < interval '48 hours' THEN
										'Kurang 48 Jam'
									ELSE
										'Lebih 48 Jam'
									END)";
				//echo "<pre>$sql</pre>";
				$rs = $base->dbQuery($sql);
				
				if(!$rs->EOF) while(!$rs->EOF) {
					$dept[$rs->fields['kabupaten']] = $rs->fields['kabupaten'];
					$arr[$rs->fields['kabupaten']][$rs->fields['bln']] = $rs->fields['jml'];
					$rs->moveNext();
				}

				$vseries = "";
				if($arr && is_array($arr) && count($arr)>0) foreach($arr as $kabupaten => $arr_isi) {										
					$vseries .= "{name:'{$dept[$kabupaten]}', data:[";					
					$vseries_isi = "";
					for($bln=$m1;$bln<=$m2;$bln++)
					{						
						$month = str_pad($bln, 2, '0', STR_PAD_LEFT);
						if($arr[$kabupaten][$month]) $vseries_isi .= "{$arr[$kabupaten][$month]},";
						else $vseries_isi .= "0,";
					}
					
					$vseries_isi = rtrim($vseries_isi, ',');
					$vseries .= "{$vseries_isi}]},";
				}
				$vseries = rtrim($vseries, ',');
			}
		}
		else
			$hide = 'none';

		$tpl->assign(array(
			'TITLE' 	=> $base->getlang('Grafik Pasien Meninggal'),
			'Periode'	=> $base->getlang('Periode'),
			'HIDE'		=> $hide,
			'CARI'		=> $base->getlang('Cari'),
			'SUBTITLE'	=> $base->getlang('Periode') . ' : ' . $dp->monthnamelong[$m1] . ' - ' . $dp->monthnamelong[$m2] . ' ' . $y,			
			'JUMLAH'	=> $base->getlang('Jumlah'),
			'VCAT'		=> $vcat,
			'VSERIES'	=> $vseries,
			'SID' 		=> MYSID					
		));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_chart_list_lap_igd ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('chart.chart_list_lap_igd.html');

		$dp = New DateParse;
		$y = $this->get_var('y', date('Y'));
		$m1 = $this->get_var('m', date('m'));
		$m2 = $this->get_var('m2', date('m'));
		$did = $this->get_var('did');
		$areyouready = $this->get_var('areyouready');
    	$dt = $this->fill_date_options($base, $tpl);

    	if ($areyouready)
		{
			$hide = '';

			$data = array();
			$data[1] = 'Kunjungan UGD';
	        $data[2] = 'Rawat Inap';
	        $data[3] = 'Rawat Jalan';
	        $data[4] = 'True Emergency';
	        $data[5] = 'False Emergency';
	        $data[6] = 'Kasus Bedah';
	        $data[7] = 'Kasus Non Bedah';
	        $data[8] = 'Pasien Rujuk';
	        $data[9] = 'DOA (Death On Arrival)';
	        $data[10] = 'Meninggal Di UGD';
	        $data[11] = 'Jumlah Pasien UGD Berdasarkan Penjamin Lain';
	        $data[12] = 'Jumlah Pasien UGD Berdasarkan BPJS';
	        $data[13] = 'Jumlah Pasien UGD Berdasarkan KPS';
	        $data[14] = 'Jumlah Pasien UGD Umum atau Pribadi';
	        $data[15] = 'Jenis Kasus : Kecelakaan';

	        $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
        	$ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");

	        $addSQL = '';
	        if ($did)
	        	$addSQL .= ' AND a.current_dept_nr = '.$did;

			if ($m1 == $m2) // 1 bulan
			{
				$tglawal = 1;
				$tglakhir = date('d-m-Y', mktime(0, 0, 0, date('m') + 1, 0, date('Y')));
				$vcat = "";
				for ($tgl = $tglawal; $tgl <= $tglakhir; $tgl++)
					$vcat .= "'{$tgl}',";

				$vcat = rtrim($vcat, "'");

				$sql = "SELECT a.did, b.thn, b.day, b.jml, b.rajal, b.ranap, b.true_e, b.false_e, b.bedah,
							b.non_bedah, b.rujuk, b.doa, b.dead, b.firm, b.bpjs, b.kps, b.umum, b.kecelakaan
						FROM department a
						LEFT JOIN (SELECT a.current_dept_nr, DATE_PART('DAY', a.reg_date) AS day, DATE_PART('YEAR', a.reg_date) AS thn, COUNT(a.regpid) AS jml,
								COUNT(CASE WHEN a.reg_status = 'sembuh' OR a.reg_status = 'pulang_paksa' OR a.reg_status = 'tidak_tahu' OR a.reg_status = 'normal' THEN a.regpid END) AS rajal,
						        COUNT(CASE WHEN a.reg_status = 'inpatient' THEN a.regpid END) AS ranap,
						        COUNT(CASE WHEN a.emg_type = 'Darurat' OR a.emg_type = 'Gawat Darurat' OR a.emg_type = 'True Emergency' THEN a.regpid END) AS true_e,
						        COUNT(CASE WHEN a.emg_type = 'Gawat Tidak Darurat' OR a.emg_type = 'Darurat Tidak Gawat' OR a.emg_type = 'False Emergency' OR a.emg_type = 'Tidak Darurat' THEN a.regpid END) AS false_e,
						        COUNT(CASE WHEN a.illnes_category = '1' THEN a.regpid END) AS bedah,
						        COUNT(CASE WHEN a.illnes_category = '2' THEN a.regpid END) AS non_bedah,
						        COUNT(CASE WHEN a.reg_status = 'rujuk' THEN a.regpid END) AS rujuk,
								COUNT(CASE WHEN a.reg_status = 'dead' AND LOWER(a.js_kematian) = 'doa' THEN a.regpid END) AS doa,
						        COUNT(CASE WHEN a.reg_status = 'dead' AND COALESCE(a.keadaan_keluar, '') IN ('', '4', '5') AND LOWER(COALESCE(a.js_kematian, 'dnr')) = 'dnr' THEN a.regpid END) AS dead,
						        COUNT(CASE WHEN COALESCE(a.ifirm_id, 0) > 0 AND a.ifirm_id NOT IN ($ifirm_jaspel_bpjs) THEN a.regpid END) AS firm,
						        COUNT(CASE WHEN a.ifirm_id = $ifirm_bpjs THEN a.regpid END) AS bpjs,
						        COUNT(CASE WHEN a.ifirm_id = 6961 THEN a.regpid END) AS kps,
						        COUNT(CASE WHEN COALESCE(a.ifirm_id, 0) = 0 THEN a.regpid END) AS umum,
						        COUNT(CASE WHEN COALESCE(a.reg_reason,0)= 1 THEN a.regpid END) as kecelakaan
						    FROM regpatient a
						    LEFT JOIN patient_igd_triage_pengkajian b ON a.regpid = b.regpid
						    WHERE a.is_discharged = 't' AND DATE_PART('YEAR', a.reg_date) = $y 
						    	AND DATE_PART('MONTH', a.reg_date) = $m1 $addSQL
						    GROUP BY a.current_dept_nr, day, thn) b ON a.did = b.current_dept_nr
						WHERE a.dept_code IN ('ugd', 'ponek')";
				$rs = $base->dbQuery($sql);

				if (!$rs->EOF) while (!$rs->EOF) {
					$arr[1][$rs->fields['day']] += $rs->fields['jml'];
					$arr[2][$rs->fields['day']] += $rs->fields['ranap'];
					$arr[3][$rs->fields['day']] += $rs->fields['rajal'];
					$arr[4][$rs->fields['day']] += $rs->fields['true_e'];
					$arr[5][$rs->fields['day']] += $rs->fields['false_e'];
					$arr[6][$rs->fields['day']] += $rs->fields['bedah'];
					$arr[7][$rs->fields['day']] += $rs->fields['non_bedah'];
					$arr[8][$rs->fields['day']] += $rs->fields['rujuk'];
					$arr[9][$rs->fields['day']] += $rs->fields['doa'];
					$arr[10][$rs->fields['day']] += $rs->fields['dead'];
					$arr[11][$rs->fields['day']] += $rs->fields['firm'];
					$arr[12][$rs->fields['day']] += $rs->fields['bpjs'];
					$arr[13][$rs->fields['day']] += $rs->fields['kps'];
					$arr[14][$rs->fields['day']] += $rs->fields['umum'];
					$arr[15][$rs->fields['day']] += $rs->fields['kecelakaan'];

					$rs->MoveNext();
				}

				$vseries = "";
				if ($arr && is_array($arr) && count($arr) > 0) foreach ($arr as $akun => $arr_isi) {
					$vseries .= "{name:'{$data[$akun]}', data:[";
					$vseries_isi = "";
					for ($tgl = $tglawal; $tgl <= $tglakhir; $tgl++)
					{
						if ($arr[$akun][$tgl]) $vseries_isi .= "{$arr[$akun][$tgl]},";
						else $vseries_isi .= "0,";
					}

					$vseries_isi = rtrim($vseries_isi, ',');
					$vseries .= "{$vseries_isi}]},";
				}

				$vseries = rtrim($vseries, ',');
			}
			else
			{
				$vcat = "";
				for ($bln = $m1; $bln <= $m2; $bln++)
				{
					$bulan = $bln;
					$vcat .= "'{$dp->monthnamelong[$bulan]}',";
				}

				$vcat = rtrim($vcat, "'");
				$sql = "SELECT a.did, b.thn, b.bln, b.jml, b.rajal, b.ranap, b.true_e, b.false_e, b.bedah,
							b.non_bedah, b.rujuk, b.doa, b.dead, b.firm, b.bpjs, b.kps, b.umum, b.kecelakaan
						FROM department a
						LEFT JOIN (SELECT a.current_dept_nr, DATE_PART('MONTH', a.reg_date) AS bln, DATE_PART('YEAR', a.reg_date) AS thn, COUNT(a.regpid) AS jml,
								COUNT(CASE WHEN a.reg_status = 'sembuh' OR a.reg_status = 'pulang_paksa' OR a.reg_status = 'tidak_tahu' OR a.reg_status = 'normal' THEN a.regpid END) AS rajal,
						        COUNT(CASE WHEN a.reg_status = 'inpatient' THEN a.regpid END) AS ranap,
						        COUNT(CASE WHEN a.emg_type = 'Darurat' OR a.emg_type = 'Gawat Darurat' OR a.emg_type = 'True Emergency' THEN a.regpid END) AS true_e,
						        COUNT(CASE WHEN a.emg_type = 'Gawat Tidak Darurat' OR a.emg_type = 'Darurat Tidak Gawat' OR a.emg_type = 'False Emergency' OR a.emg_type = 'Tidak Darurat' THEN a.regpid END) AS false_e,
						        COUNT(CASE WHEN a.illnes_category = '1' THEN a.regpid END) AS bedah,
						        COUNT(CASE WHEN a.illnes_category = '2' THEN a.regpid END) AS non_bedah,
						        COUNT(CASE WHEN a.reg_status = 'rujuk' THEN a.regpid END) AS rujuk,
								COUNT(CASE WHEN a.reg_status = 'dead' AND LOWER(a.js_kematian) = 'doa' THEN a.regpid END) AS doa,
						        COUNT(CASE WHEN a.reg_status = 'dead' AND COALESCE(a.keadaan_keluar, '') IN ('', '4', '5') AND LOWER(COALESCE(a.js_kematian, 'dnr')) = 'dnr' THEN a.regpid END) AS dead,
						        COUNT(CASE WHEN COALESCE(a.ifirm_id, 0) > 0 AND a.ifirm_id NOT IN ($ifirm_jaspel_bpjs) THEN a.regpid END) AS firm,
						        COUNT(CASE WHEN a.ifirm_id = $ifirm_bpjs THEN a.regpid END) AS bpjs,
						        COUNT(CASE WHEN a.ifirm_id = 6961 THEN a.regpid END) AS kps,
						        COUNT(CASE WHEN COALESCE(a.ifirm_id, 0) = 0 THEN a.regpid END) AS umum,
						        COUNT(CASE WHEN COALESCE(a.reg_reason,0)= 1 THEN a.regpid END) as kecelakaan
						    FROM regpatient a
						    LEFT JOIN patient_igd_triage_pengkajian b ON a.regpid = b.regpid
						    WHERE a.is_discharged = 't' AND DATE_PART('YEAR', a.reg_date) = $y 
						    	AND DATE_PART('MONTH', a.reg_date) BETWEEN $m1 AND $m2 $addSQL
						    GROUP BY a.current_dept_nr, bln, thn) b ON a.did = b.current_dept_nr
						WHERE a.dept_code IN ('ugd', 'ponek')";
				$rs = $base->dbQuery($sql);
				
				if (!$rs->EOF) while (!$rs->EOF) {
					$arr[1][$rs->fields['bln']] += $rs->fields['jml'];
					$arr[2][$rs->fields['bln']] += $rs->fields['ranap'];
					$arr[3][$rs->fields['bln']] += $rs->fields['rajal'];
					$arr[4][$rs->fields['bln']] += $rs->fields['true_e'];
					$arr[5][$rs->fields['bln']] += $rs->fields['false_e'];
					$arr[6][$rs->fields['bln']] += $rs->fields['bedah'];
					$arr[7][$rs->fields['bln']] += $rs->fields['non_bedah'];
					$arr[8][$rs->fields['bln']] += $rs->fields['rujuk'];
					$arr[9][$rs->fields['bln']] += $rs->fields['doa'];
					$arr[10][$rs->fields['bln']] += $rs->fields['dead'];
					$arr[11][$rs->fields['bln']] += $rs->fields['firm'];
					$arr[12][$rs->fields['bln']] += $rs->fields['bpjs'];
					$arr[13][$rs->fields['bln']] += $rs->fields['kps'];
					$arr[14][$rs->fields['bln']] += $rs->fields['umum'];
					$arr[15][$rs->fields['bln']] += $rs->fields['kecelakaan'];

					$rs->MoveNext();
				}

				$vseries = "";
				if ($arr && is_array($arr) && count($arr) > 0) foreach ($arr as $akun => $arr_isi) {
					$vseries .= "{name:'{$data[$akun]}', data:[";
					$vseries_isi = "";

					for ($bln = $m1; $bln <= $m2; $bln++)
					{
						if ($arr[$akun][$bln]) $vseries_isi .= "{$arr[$akun][$bln]},";
						else $vseries_isi .= "0,";
					}

					$vseries_isi = rtrim($vseries_isi, ',');
					$vseries .= "{$vseries_isi}]},";
				}

				$vseries = rtrim($vseries, ',');
			}
		}
		else
			$hide = 'none';

    	$sqld = "(SELECT 'ALL' AS name_formal, '' AS did) UNION ALL (SELECT name_formal, did::VARCHAR FROM department WHERE dept_code IN ('ugd', 'ponek') ORDER BY name_formal)";
        $rsd = $base->dbQuery($sqld);

//        echo $vseries;

		$tpl->assign(array(
			'TITLE' 	=> $base->getlang('Grafik List Lap IGD'),
			'PERIODE'	=> $base->getlang('Periode'),
			'DEPT'		=> $base->getlang('Department'),
			'CBDEPT'	=> $rsd->GetMenu2('did', $did, false, false, 0, 'class="textbox" id="did"'),
			'HIDE'		=> $hide,
			'SUBTITLE'	=> $base->getlang('Periode') . ' : ' . $dp->monthnamelong[$m1] . ' - ' . $dp->monthnamelong[$m2] . ' ' . $y,			
			'JUMLAH'	=> $base->getlang('Jumlah'),
			'VCAT'		=> $vcat,
			'VSERIES'	=> $vseries,
			'SID' 		=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/
}
?>