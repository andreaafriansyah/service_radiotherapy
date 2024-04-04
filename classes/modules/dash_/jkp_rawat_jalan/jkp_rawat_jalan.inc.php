<?php

	loadClass('navbar.teranavbar');
	loadClass('dateparse');

	class jkp_rawat_jalan extends dash_
	{
		var $tpl = "";
		var $modname = "jkp_rawat_jalan";

		var $namabulan = array(
			'01' => 'Jan',
			'02' => 'Feb',
			'03' => 'Mar',
			'04' => 'Apr',
			'05' => 'Mei',
			'06' => 'Jun',
			'07' => 'Jul',
			'08' => 'Ags',
			'09' => 'Sep',
			'10' => 'Okt',
			'11' => 'Nov',
			'12' => 'Des',
		);

		function jkp_rawat_jalan (&$base, $submenu = "") /*{{{*/
		{
			if (!defined("BASE_LOADED")) die("jkp_rawat_jalan Obat: base class not loaded");

			//run parent's constructor
			$this->Modules();
			if (method_exists($this, "sub_$submenu"))
			{
			  	$func = "sub_$submenu";
			  	$this->$func($base);
			} else
				htmldie("jkp_rawat_jalan Obat: no submenu '$submenu' function");

			return $this;
		} /*}}}*/

	    /** controller, sub command dari module ini dari param 'cmd',
	    *  dibuat spy file xml tdk terlalu banyak
	    */
	    function sub_controller ($base) /*{{{*/
	    {
	        $submenu = $this->get_var('cmd');
	        if (method_exists($this, "sub_$submenu") && (!eregi('controller', $submenu)))
	    	{
	            $func = "sub_$submenu";
	      		$this->$func($base);
	    	} else
	    		return $this->sub_jkp_rawat_jalan($base);
	    } /*}}}*/

		function sub_jkp_rawat_jalan ($base) /*{{{*/
	    {
			$tpl = $base->_get_tpl('dash_jkp_rajal_new.html');

			$dp = new DateParse();
			$m1 = $this->get_var('m1', date('m'));
			$m2 = $this->get_var('m2', date('m'));
	    	$y  = $this->get_var('y', date('Y'));
	    	$poli  = $this->get_var('poli');

			$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
			$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
	   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y, $y - 3, $y)."</select>";

	   		$sqlp = "SELECT 'ALL' AS name, '' AS id UNION
	   				SELECT 'IGD' AS name, '-1' AS id UNION
	   				SELECT 'OTC' AS name, '-2' AS id UNION
	   				SELECT 'POLIKLINIK' AS name, '-3' AS id UNION
	   				SELECT 'PENUNJANG' AS name, '-4' AS id 
	   				ORDER BY name";
	   		$rsp = $base->dbQuery($sqlp);

			$tpl->assign(array(
				'title'		 => 'Data Kunjungan Pasien - Rawat Jalan',
				'vbulan1'	 => $bulan1,
				'vbulan2'	 => $bulan2,
				'vtahun'	 => $tahun,
				'm1'		 => $m1,
				'm2'		 => $m2,
				'y'			 => $y,
				'poli'		 => $poli,
				'did'		 => '',
				'CBPOLI'	 => $rsp->getMenu2('poli', $poli, false, false, 0, 'class="textbox" id="poli"'),
			));

			$this->tpl = $tpl;
		} /*}}}*/

		function _getjkp_rajal_orig($base,$m1,$m2,$y)/*{{{*/
		{
			$datapoli = $this->_get_config_poli($base);
			$strSQL = "SELECT 
	      COUNT(regpid) as jml, to_char(r.reg_date,'mm yyyy') as bln
					  FROM regpatient r 
					  WHERE is_inpatient IS NOT TRUE 
					  AND date_part('MONTH', r.reg_date) >= $m1  
					  AND date_part('MONTH', r.reg_date) <= $m2  
					  AND date_part('YEAR', r.reg_date) = $y   
					  AND r.current_dept_nr IN (".$datapoli['string_did'].")
					  GROUP BY to_char(r.reg_date,'mm yyyy')
					  ORDER BY to_char(r.reg_date,'mm yyyy')";
	        $rs = $base->dbquery($strSQL);
			if ($rs) {
				while (!$rs->EOF) {
					$jkp_rajal[$rs->fields['bln']] = $rs->fields['jml'];
					$rs->moveNext();
				}
			}
			$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
			$strXML = "<chart caption='Jumlah kunjungan pasien' subcaption='".$rangewaktu."' yAxisName='Jml Pasien' formatNumberScale='0' >";
		    for($i=$m1;$i<=$m2;$i++)
			{
				$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
				$tgls  = $bulan." ".$y;
				$strXML .= "<set label='".$this->namabulan[$bulan]."' value='".$jkp_rajal[$tgls]."' link=\\\"JavaScript:view_bulan(".$i.",".$y.");\\\" />";
			}
			$strXML .= "</chart>";

			return $strXML;
		}

		function sub_generate_chart1 ($base) /*{{{*/
		{
			$m1 = $this->get_var('m1');
			$m2 = $this->get_var('m2');
			$y = $this->get_var('y');
			$poli = $this->get_var('poli');
			$xml_chart1 = str_replace("\\", "", $this->_getjkp_rajal($base, $m1, $m2, $y, NULL, $poli));

			$dtJSON[] = array('status'	=> '1');
	        $dtJSON[] = array(
				'chart1' => $xml_chart1,
			);

	        die(json_encode($dtJSON));
		}

	  	function _getjkp_rajal ($base, $m1, $m2, $y, $doc_id = '', $poli) /*{{{*/
	  	{
			//$base->db->debug = true;

		    $datapoli = $this->_get_config_poli($base, $poli);

		    $addSQL = "AND r.current_dept_nr IN ({$datapoli['string_did']})";
		    if ($poli == -1 || $poli == -3)
		    	$addSQL .= "AND r.pid <> 0";
		    elseif ($poli == -2)
		    	$addSQL = "AND r.pid = 0";

	        //add cv 110516
	        if ($doc_id != '') {
	            $filter_doc_id = "AND r.doctor_id = ".$doc_id;
	            $doctor_name = " Dokter ".$base->db->Getone("SELECT name_real FROM person WHERE pid = ".$doc_id)." ";
	        }

	        $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

	        $strSQL = "SELECT COUNT(CASE WHEN r.ifirm_id IS NULL THEN 1 ELSE NULL END) AS jmlmsk_umum,
	              			COUNT(CASE WHEN r.ifirm_id IS NOT NULL AND r.ifirm_id NOT IN ($ifirm_bpjs) THEN 1 ELSE NULL END) AS jmlmsk_asu,
	              			COUNT(CASE WHEN r.ifirm_id IN ($ifirm_bpjs) THEN 1 ELSE NULL END) AS jmlmsk_bpjs,
	              			TO_CHAR(r.reg_date, 'MM') AS bln
			          	FROM regpatient r 
			          	WHERE is_inpatient = 'f' AND DATE_PART('MONTH', r.reg_date) BETWEEN $m1 AND $m2
			          		AND DATE_PART('YEAR', r.reg_date) = $y $filter_doc_id $addSQL
			          	GROUP BY TO_CHAR(r.reg_date, 'MM')";
	        $rs = $base->dbquery($strSQL);

		   	if ($rs) {
		     	while (!$rs->EOF) {
		         	$arr['jmlmsk_umum'][$rs->fields['bln']] = $rs->fields['jmlmsk_umum'];
		         	$arr['jmlmsk_asu'][$rs->fields['bln']] = $rs->fields['jmlmsk_asu'];
		         	$arr['jmlmsk_bpjs'][$rs->fields['bln']] = $rs->fields['jmlmsk_bpjs'];

		         	$rs->MoveNext();
		      	}
		    }

		    $rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		    $strXML = "<chart caption='Jumlah kunjungan pasien ' subcaption='".$doctor_name.$rangewaktu."' yAxisName='Jml Pasien' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' exportEnabled='1' >";
		    $strXML .= "\n<categories>";

		    for ($i = $m1; $i <= $m2; $i++)
		    {
		      	$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
		        $tgls  = $bulan." ".$y;
		      	$strXML .= "<category label='".$this->namabulan[$bulan]."' />";
		    }

		    $strXML .= "</categories>\n";
		    foreach ($arr as $k => $v) {
		        switch ($k) {
		        	case 'jmlmsk_umum' : $seriesname = 'Umum'; break;
		            case 'jmlmsk_asu' : $seriesname = 'Asuransi'; break;
		            case 'jmlmsk_bpjs' : $seriesname = 'BPJS'; break;
		        }

		    	$strXML .= "<dataset seriesname='{$seriesname}' link=\\\"JavaScript:view_bulan(".$i.", ".$y.");\\\">";

		        for ($i = $m1; $i <= $m2; $i++) {
		            $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);

		            if ($arr[$k][$bulan] == "")
		                $arr[$k][$bulan] = 0;

	            	$strXML .= "<set value='".$arr[$k][$bulan]."' link=\\\"JavaScript:view_bulan(".$i.", ".$y.");\\\"/>";
	          	}

		        $strXML .= "</dataset>\n";
		    }

		    $strXML .= "</chart>";

		    return $strXML;
	  	} /*}}}*/

	  	function sub_generate_chart2 ($base) /*{{{*/
		{
			//$base->db->debug = true;

			$m1 = $this->get_var('m1');
			$m2 = $this->get_var('m2');
			$y = $this->get_var('y');
			$poli = $this->get_var('poli');
			$xml_chart2 = str_replace("\\", "", $this->_getjkp_rajal_poli($base, $m1, $m2, $y, $poli));

			$dtJSON[] = array('status'	=> '1');
	        $dtJSON[] = array(
				'chart2' => $xml_chart2,
			);

	        die(json_encode($dtJSON));
		}

		function _getjkp_rajal_poli($base, $m1, $m2, $y, $poli) /*{{{*/
		{
			$datapoli = $this->_get_config_poli($base, $poli);

		    $addSQL = "AND d.did IN ({$datapoli['string_did']})";
		    if ($poli == -1 || $poli == -3)
		    	$addSQL .= "AND r.pid <> 0";
		    elseif ($poli == -2)
		    	$addSQL = "AND r.pid = 0";

			$strSQL = "SELECT d.did, d.name_short, COUNT(regpid) AS jml
					  	FROM regpatient r 
					  	INNER JOIN department d ON r.current_dept_nr = d.did
					  	WHERE is_inpatient = 'f' AND DATE_PART('MONTH', r.reg_date) BETWEEN $m1 AND $m2
					  		AND DATE_PART('YEAR', r.reg_date) = $y $addSQL
					  	GROUP BY d.did, d.name_short
					  	ORDER BY d.name_short";
	        $rs = $base->dbquery($strSQL);

			$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
			//showLegend='1'
			$strXML = "<chart caption='Perbandingan kunjungan per poliklinik' subcaption='".$rangewaktu." ' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1'>";

		    if ($rs) {
				while (!$rs->EOF) {
					$strXML .= "<set label='".str_replace('&', '-', $rs->fields['name_short'])."' value='".$rs->fields['jml']."' link=\\\"JavaScript:view_poli(".$m1.", ".$m2.", ".$y.", ".$poli.", ".$rs->fields['did'].");\\\" />";

					$rs->MoveNext();
				}
			}

			$strXML .= "</chart>";

			return $strXML;
		}

		function sub_generate_chart3 ($base) /*{{{*/
		{
			$m1 = $this->get_var('m1');
			$m2 = $this->get_var('m2');
			$y = $this->get_var('y');
			$poli = $this->get_var('poli');
			$did = $this->get_var('did');
			$xml_chart3 = str_replace("\\", "", $this->_getjkp_rajal_dokter($base, $m1, $m2, $y, $poli, $did));

			$dtJSON[] = array('status'	=> '1');
	        $dtJSON[] = array(
				'chart3' => $xml_chart3,
			);

	        die(json_encode($dtJSON));
		}

		function _getjkp_rajal_dokter ($base, $m1, $m2, $y, $poli, $did) /*{{{*/
		{
			$datapoli = $this->_get_config_poli($base);

			$addSQL = "AND a.current_dept_nr IN ({$datapoli['string_did']})";
		    if ($poli == -1 || $poli == -3)
		    	$addSQL .= "AND a.pid <> 0";
		    elseif ($poli == -2)
		    	$addSQL = "AND a.pid = 0";

			if ($did == '')
				$namapoli = "";
			else {
				$addSQL .= " AND a.current_dept_nr = ".$did;
				$namapoli = $base->dbGetOne("SELECT name_short FROM department WHERE did = ".$did);
			}

			$strSQL = "SELECT DISTINCT a.doctor_id, COUNT(a.regpid) AS jum_pasien,
							(CASE WHEN a.doctor_id = 0 OR a.doctor_id IS NULL THEN
								'Tanpa Doctor'
							ELSE
								TRIM(b.name_real)
							END) AS name_real
					   	FROM regpatient a
					   	LEFT JOIN (SELECT pid,name_real FROM person) b ON b.pid = a.doctor_id 
					   	WHERE a.is_inpatient = 'f' AND DATE_PART('MONTH', a.reg_date) BETWEEN $m1 AND $m2
						  	AND DATE_PART('YEAR', a.reg_date) = $y $addSQL
						GROUP BY a.doctor_id, b.name_real 
						ORDER BY COUNT(a.regpid) DESC LIMIT 10";
			$rs = $base->dbQuery($strSQL);

			$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
			$xmlHEAD = "<chart caption='10 dokter dengan kunjungan terbesar' subcaption='".$namapoli."    ".$rangewaktu."' bgColor='FFFFFF' showBorder='0' showValues='0' decimals='0' formatNumberScale='0'>";

			if ($rs) {
				while (!$rs->EOF) {
					$xmlSet .= "<set label='".str_replace(",", "", str_replace(".", "", str_replace("'", "", $rs->fields['name_real'])))."' value='".$rs->fields['jum_pasien']."' />";

					$rs->MoveNext();
				}
			}

			$xmlFOOT = "</chart>";
			$strXML = $xmlHEAD.$xmlSet.$xmlFOOT;

			return $strXML;
		}

		function sub_generate_chart4 ($base) /*{{{*/
		{
			$m1 = $this->get_var('m1');
			$m2 = $this->get_var('m2');
			$y = $this->get_var('y');
			$poli = $this->get_var('poli');
			$did = $this->get_var('did');
			$xml_chart4 = $xml_chart4 = str_replace("\\", "", $this->_getjkp_rajal_barulama($base, $m1, $m2, $y, $poli, $did));

			$dtJSON[] = array('status'	=> '1');
	        $dtJSON[] = array(
				'chart4' => $xml_chart4,
			);

	        die(json_encode($dtJSON));
		}

		function _getjkp_rajal_barulama ($base, $m1, $m2, $y, $poli, $did) /*{{{*/
		{
			$datapoli = $this->_get_config_poli($base);

			$addSQL = "AND r.current_dept_nr IN ({$datapoli['string_did']})";
		    if ($poli == -1 || $poli == -3)
		    	$addSQL .= "AND r.pid <> 0";
		    elseif ($poli == -2)
		    	$addSQL = "AND r.pid = 0";

			if ($did == '') {
				$namapoli = "";
			} else {
				$namapoli = $base->dbGetOne("SELECT name_short FROM department WHERE did = ".$did);
				$addSQL .= "AND r.current_dept_nr = ".$did;
			}

			$strSQL = "SELECT SUM(CASE WHEN (SELECT COUNT(pid) FROM regpatient WHERE pid = r.pid AND is_inpatient != 't') = 1 THEN
								1
							ELSE 
								0
							END) AS baru,
							SUM(CASE WHEN (SELECT COUNT(pid) FROM regpatient WHERE pid = r.pid AND is_inpatient != 't') > 1 THEN
								1
							ELSE 
								0
							END) AS lama, TO_CHAR(r.reg_date, 'mm yyyy') AS bln
						FROM regpatient r  
						WHERE r.is_inpatient = 'f' AND DATE_PART('MONTH', r.reg_date) BETWEEN $m1 AND $m2
						  	AND DATE_PART('YEAR', r.reg_date) = $y $addSQL
						GROUP BY TO_CHAR(r.reg_date, 'mm yyyy')
						ORDER BY TO_CHAR(r.reg_date, 'mm yyyy')";
			$rs = $base->dbQuery($strSQL);

			if ($rs) {
				while (!$rs->EOF) {
					$jkp_rajal[$rs->fields['bln']]['baru'] = $rs->fields['baru'];
					$jkp_rajal[$rs->fields['bln']]['lama'] = $rs->fields['lama'];

					$rs->MoveNext();
				}
			}

			$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
			$xmlHEAD = "<chart caption='Perbandingan kunjungan pasien baru/lama' subcaption='".$namapoli."    ".$rangewaktu." ' formatNumberScale='0' xAxisName='Bulan' yAxisName='Jml Pasien' >";
			$xmlCAT = "<categories>";
			$xmlJPB = "<dataset seriesName='Pasien Baru'>";
			$xmlJPL = "<dataset seriesName='Pasien Lama'>";

			for ($i = $m1; $i <= $m2; $i++)
			{
				$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
				$tgls  = $bulan." ".$y;
				$xmlCAT .= "<category label='".$this->namabulan[$bulan]."' />";
				$xmlJPB  .= "<set value='".$jkp_rajal[$tgls]['baru']."' />";
				$xmlJPL  .= "<set value='".$jkp_rajal[$tgls]['lama']."' />";
			}

			$xmlCAT  .= "</categories>";
			$xmlJPB  .= "</dataset>";
			$xmlJPL  .= "</dataset>";
			$xmlFOOT = "</chart>";
			$strXML = $xmlHEAD.$xmlCAT.$xmlJPB.$xmlJPL.$xmlFOOT;

			return $strXML;
		}
		
		function _getjkp_rajal_poli_nitrans($base,$m1,$m2,$y)/*{{{*/
		{
			$datapoli = $this->_get_config_poli($base);
			//$databphid = $this->_get_config_bphid_rajal($base);
			//echo "<pre>";print_r($datapoli);echo "</pre>";die();
			$strSQL = "SELECT d.did, d.name_short, SUM(bpr.amount+bpr.potongan) as jml 
					  FROM regpatient r 
					  INNER JOIN department d ON r.current_dept_nr = d.did
					  INNER JOIN bill_patient_row bpr ON r.regpid = bpr.regpid
					  WHERE is_inpatient IS NOT TRUE 
					  AND date_part('MONTH', r.reg_date) >= $m1  
					  AND date_part('MONTH', r.reg_date) <= $m2  
					  AND date_part('YEAR', r.reg_date) = $y 
					  AND d.did IN (".$datapoli['string_did'].") 
					  GROUP BY d.did, d.name_short
					  ORDER BY d.name_short";
	        $rs = $base->dbquery($strSQL);
			// -- AND bpr.bphid IN (".$databphid['string_bphid'].")  
			$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
			$strXML = "<chart caption='Nilai Transaksi Pasien' subcaption='".$rangewaktu."' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1'>";
		    if ($rs) {
				while (!$rs->EOF) {
					$strXML .= "<set label='".$rs->fields['name_short']."' value='".$rs->fields['jml']."' link=\\\"JavaScript:view_poli_nitrans(".$m1.",".$m2.",".$y.",".$rs->fields['did'].");\\\" />";
					$rs->moveNext();
				}
			}
			$strXML .= "</chart>";
			return $strXML;
		}
		
		function _getjkp_rajal_nilaitindakan($base,$m1,$m2,$y,$poli)/*{{{*/
		{
			if($poli==''){
				$addpoli= "";
				$namapoli = "";
			}else{
				$addpoli= " AND a.current_dept_nr = $poli ";
				$namapoli = $base->dbGetOne("SELECT name_short FROM department WHERE did=$poli");
			}
			$databphid = $this->_get_config_bphid_rajal($base); 
			$strSQL = "(SELECT DISTINCT bpr.bphid, bph.hdrname, SUM(bpr.amount+bpr.potongan) AS jum
					   FROM regpatient a
					   INNER JOIN bill_patient_row bpr ON a.regpid = bpr.regpid 
					   INNER JOIN bill_patient_header bph ON bph.bphid = bpr.bphid 
					   WHERE a.is_inpatient='f'
						  AND date_part('MONTH', a.reg_date) >= $m1  
						  AND date_part('MONTH', a.reg_date) <= $m2  
						  AND date_part('YEAR', a.reg_date) = $y 
						  AND bpr.bphid IN (".$databphid['string_bphid'].")  
						  $addpoli  
						GROUP BY bpr.bphid, bph.hdrname )
						UNION ALL
						(SELECT DISTINCT -1 as bphid,  'Others' as hdrname, SUM(bpr.amount+bpr.potongan) AS jum
					   FROM regpatient a
					   INNER JOIN bill_patient_row bpr ON a.regpid = bpr.regpid 
					   INNER JOIN bill_patient_header bph ON bph.bphid = bpr.bphid 
					   WHERE a.is_inpatient='f'
						  AND date_part('MONTH', a.reg_date) >= $m1  
						  AND date_part('MONTH', a.reg_date) <= $m2  
						  AND date_part('YEAR', a.reg_date) = $y 
						  AND bpr.bphid NOT IN (".$databphid['string_bphid'].")  
						  $addpoli )
						
						";
			$rs = $base->dbquery($strSQL);
			$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
			
			$xmlHEAD = "<chart caption='Nilai Transaksi Tindakan Pasien' subcaption='[ Poli Rawat Jalan ".$namapoli." - ".$rangewaktu." ]' formatNumberScale='0'  manageLabelOverflow='1' useEllipsesWhenOverflow='1'>";
			if($rs){
				while (!$rs->EOF) {
					$xmlSet  .= "<set label='".str_replace(",","",str_replace(".","",str_replace("'","",$rs->fields['hdrname'])))."' value='".$rs->fields['jum']."' />";
					$rs->moveNext();
				}
			}
			$xmlFOOT = "</chart>";
			$strXML = $xmlHEAD.$xmlSet.$xmlFOOT;
			return $strXML;
		}
		
		function _getjkp_selisihrs($base,$m1,$m2,$y,$poli)/*{{{*/
		{
			if($poli==''){
				$addpoli= "";
				$namapoli = "";
			}else{
				$addpoli= " AND a.current_dept_nr = $poli ";
				$namapoli = $base->dbGetOne("SELECT name_short FROM department WHERE did=$poli");
			}
			$databphid = $this->_get_config_bphid_rajal($base); 
			$strSQL = "SELECT DISTINCT to_char(a.reg_date,'mm yyyy') as bln, SUM(bpr.sales_rs) AS jumrs,  SUM(bpr.amount+bpr.potongan) AS jum
					   FROM regpatient a
					   INNER JOIN bill_patient_row bpr ON a.regpid = bpr.regpid 
					   INNER JOIN bill_patient_header bph ON bph.bphid = bpr.bphid 
					   WHERE a.is_inpatient='f'
						  AND date_part('MONTH', a.reg_date) >= $m1  
						  AND date_part('MONTH', a.reg_date) <= $m2  
						  AND date_part('YEAR', a.reg_date) = $y 
						  AND bpr.bphid IN (".$databphid['string_bphid'].")  
						  $addpoli  
						GROUP BY  to_char(a.reg_date,'mm yyyy') 
						ORDER BY  to_char(a.reg_date,'mm yyyy')";
					  
			$rs = $base->dbquery($strSQL);
			if ($rs) {
				while (!$rs->EOF) {
					$jkp_rajal[$rs->fields['bln']]['all'] = $rs->fields['jum'];
					$jkp_rajal[$rs->fields['bln']]['srs'] = $rs->fields['jumrs'];
					$rs->moveNext();
				}
			}
			$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
			$xmlHEAD = "<chart caption='Selisih Nilai Transaksi dan Pendapatan RS' subcaption='[ Poli Rawat Jalan ".$namapoli." - ".$rangewaktu." ]' formatNumberScale='0' xAxisName='Bulan' yAxisName='Jml Pasien' >";
			$xmlCAT  = "<categories>";
			$xmlJPB  = "<dataset seriesName='Nilai Transaksi'>";
			$xmlJPL  = "<dataset seriesName='Pendapatan RS'>";
			for($i=$m1;$i<=$m2;$i++)
			{
				$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
				$tgls  = $bulan." ".$y;
				$xmlCAT .= "<category label='".$this->namabulan[$bulan]."' />";
				$xmlJPB  .= "<set value='".$jkp_rajal[$tgls]['all']."' />";
				$xmlJPL  .= "<set value='".$jkp_rajal[$tgls]['srs']."' />";
				
			}
			$xmlCAT  .= "</categories>";
			$xmlJPB  .= "</dataset>";
			$xmlJPL  .= "</dataset>";
			$xmlFOOT = "</chart>";
			$strXML = $xmlHEAD.$xmlCAT.$xmlJPB.$xmlJPL.$xmlFOOT;
			return $strXML;
		}
		
		function sub_generate_chart2_nitrans($base)/*{{{*/
		{
			$m1 = $this->get_var('m1');
			$m2 = $this->get_var('m2');
			$y = $this->get_var('y');
			$poli = $this->get_var('poli');
			$xml_chart2 = str_replace("\\", "", $this->_getjkp_rajal_poli_nitrans($base,$m1,$m2,$y));
			$dtJSON[] = array('status'=>'1');
	        $dtJSON[] = array(
			'chart2' => $xml_chart2,
			);
	        die(json_encode($dtJSON));
		}

		function sub_generate_chart3_nitrans($base)/*{{{*/
		{
			$m1 = $this->get_var('m1');
			$m2 = $this->get_var('m2');
			$y = $this->get_var('y');
			$poli = $this->get_var('poli');
			$xml_chart3 = str_replace("\\", "", $this->_getjkp_rajal_nilaitindakan($base,$m1,$m2,$y,$poli));
			$dtJSON[] = array('status'=>'1');
	        $dtJSON[] = array(
			'chart3' => $xml_chart3,
			);
	        die(json_encode($dtJSON));
		}

		function sub_generate_chart4_nitrans($base)/*{{{*/
		{
			$m1 = $this->get_var('m1');
			$m2 = $this->get_var('m2');
			$y = $this->get_var('y');
			$poli = $this->get_var('poli');
			$xml_chart4 = $xml_chart4 = str_replace("\\", "", $this->_getjkp_selisihrs($base,$m1,$m2,$y,$poli));
			$dtJSON[] = array('status'=>'1');
	        $dtJSON[] = array(
			'chart4' => $xml_chart4,
			);
	        die(json_encode($dtJSON));
		}

		function sub_jkp_igd($base)/*{{{*/
	    {
			$tpl = $base->_get_tpl('dash_jkp_igd.html'); 
			$dp = new DateParse();
			$m1 = $this->get_var('m1',date('m'));
			$m2 = $this->get_var('m2',date('m'));
	    	$y  = $this->get_var('y',date('Y'));
			$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
			$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
	   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
			
	        //add cv 110516
	        $doc_id = $this->get_var('doc_id');
	        $sqlDok = "SELECT nama, pid FROM list_dokter WHERE is_discharged IS NOT TRUE ORDER BY UPPER(nama)";
			$rsDok = $base->dbQuery($sqlDok);
			$cbDok = $rsDok->getMenu2('doc_id', $doc_id, true, false, 0, ' class="textbox" id="doc_id"');
	        $tipe_pasien = $this->get_var('tipe_pasien','0');
			$sql = "SELECT 'ALL' as tipe, 0 as tipeid
						   UNION ALL
						   SELECT 'Umum' as tipe, 1 as tipeid
						   UNION ALL
						   SELECT 'Asuransi' as tipe, 2 as tipeid
						   UNION ALL
						   SELECT 'BPJS' as tipe, 3 as tipeid";
			$rs_tp = $base->dbQuery($sql);
			$cb_tp = $rs_tp->getMenu2('tipe_pasien',$tipe_pasien,false,false,0,'class="textbox" id="tipe_pasien"');
			$tpl->assign(array(
				'title'		 => 'Data Kunjungan Pasien - IGD',
				'vbulan1'	 => $bulan1,
				'vbulan2'	 => $bulan2,
				'vtahun'	 => $tahun,
				'm1'		 => $m1,
				'm2'		 => $m2,
				'y'			 => $y,
				'tipe_pasien'=> '',
		        'cb_dokter'  => $cbDok,
		        'valdoc_id'  => $doc_id,
		        'valtipe_pasien'  => $tipe_pasien,
		        'cbpenjamin'  => $cb_tp
			));
			$this->tpl = $tpl;
		}/*}}}*/

		/**
	     * function generate_chart1_igd
	     * by cv 29 Maret 2018
	     * generate chart1 IGD
	    */
		function sub_generate_chart1_igd ($base) /*{{{*/
		{
			$m1 = $this->get_var('m1');
			$m2 = $this->get_var('m2');
			$y = $this->get_var('y');
			$tipe_pasien = $this->get_var('tipe_pasien'); 
			$xml_chart1 = str_replace("\\", "", $this->_getjkp_igd($base, $m1, $m2, $y, $tipe_pasien));

			$dtJSON[] = array('status'	=> '1');
	        $dtJSON[] = array(
				'chart1' => $xml_chart1,
			);

	        die(json_encode($dtJSON));
		}/*}}}*/

		/**
	     * function generate_chart2_igd
	     * by cv 03 April 2018
	     * generate chart2 IGD
	    */
		function sub_generate_chart2_igd ($base) /*{{{*/
		{
			$m1 = $this->get_var('m1');
			$m2 = $this->get_var('m2');
			$y = $this->get_var('y');
			$tipe_pasien = $this->get_var('tipe_pasien'); 
			$xml_chart2 = str_replace("\\", "", $this->_getjkp_igd_dirawat($base, $m1, $m2, $y, $tipe_pasien));

			$dtJSON[] = array('status'	=> '1');
	        $dtJSON[] = array(
				'chart2' => $xml_chart2,
			);

	        die(json_encode($dtJSON));
		}/*}}}*/

		/**
	     * function generate_chart3_igd
	     * by cv 03 April 2018
	     * generate chart3 IGD
	    */
		function sub_generate_chart3_igd ($base) /*{{{*/
		{
			$m1 = $this->get_var('m1');
			$m2 = $this->get_var('m2');
			$y = $this->get_var('y');
			$tipe_pasien = $this->get_var('tipe_pasien'); 
			$status_rawat = $this->get_var('status_rawat');
			
			$xml_chart3 = str_replace("\\", "", $this->_getjkp_igd_barulama($base, $m1, $m2, $y, $tipe_pasien, $status_rawat));

			$dtJSON[] = array('status'	=> '1');
	        $dtJSON[] = array(
				'chart3' => $xml_chart3,
			);

	        die(json_encode($dtJSON));
		}/*}}}*/

		/**
	     * function generate_chart4_igd
	     * by cv 04 April 2018
	     * generate chart4 IGD
	    */
		function sub_generate_chart4_igd ($base) /*{{{*/
		{
			$m1 = $this->get_var('m1');
			$m2 = $this->get_var('m2');
			$y = $this->get_var('y');
			$tipe_pasien = $this->get_var('tipe_pasien'); 
			$status_rawat = $this->get_var('status_rawat');
			
			$xml_chart4 = str_replace("\\", "", $this->_getjkp_igd_kelas($base, $m1, $m2, $y, $tipe_pasien, $status_rawat));

			$dtJSON[] = array('status'	=> '1');
	        $dtJSON[] = array(
				'chart4' => $xml_chart4,
			);

	        die(json_encode($dtJSON));
		}/*}}}*/

		/**
	     * function _getjkp_igd
	     * by cv 29 Maret 2018
	     * show data jumlah kunjungan pasien IGD chart1
	    */
		function _getjkp_igd($base, $m1, $m2, $y, $tipe_pasien) /*{{{*/
	  	{
			//$base->db->debug = true;
	  		
	        //add cv 110516
	        /*if ($doc_id != '') {
	            $filter_doc_id = "AND r.doctor_id = ".$doc_id;
	            $doctor_name = " Dokter ".$base->db->Getone("SELECT name_real FROM person WHERE pid = ".$doc_id)." ";
	        }*/

	        $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

	        $addSQL = "";

	        # UMUM
	        if($tipe_pasien=='1') 
	        	$addSQL .= " AND r.ifirm_id IS NULL ";

	        # ASURANSI
	        if($tipe_pasien=='2')
	        	$addSQL .= " AND r.ifirm_id IS NOT NULL AND r.ifirm_id NOT IN ({$ifirm_bpjs}) ";

	        # BPJS
	        if($tipe_pasien=='3')
	        	$addSQL .= " AND r.ifirm_id IN ({$ifirm_bpjs}) ";


	        $strSQL = "SELECT 
	        				COUNT(CASE WHEN r.ifirm_id IS NULL THEN 1 ELSE NULL END) AS jmlmsk_umum,
	              			COUNT(CASE WHEN r.ifirm_id IS NOT NULL AND r.ifirm_id NOT IN ($ifirm_bpjs) THEN 1 ELSE NULL END) AS jmlmsk_ins,
	              			COUNT(CASE WHEN r.ifirm_id IN ($ifirm_bpjs) THEN 1 ELSE NULL END) AS jmlmsk_bpjs,
	              			--TO_CHAR(r.reg_date, 'mm yyyy') AS bln
	              			TO_CHAR(r.reg_date, 'MM') AS bln
			          	FROM regpatient r 
			          	WHERE is_inpatient = 'f' AND DATE_PART('MONTH', r.reg_date) BETWEEN '{$m1}' AND '{$m2}'
			          		AND DATE_PART('YEAR', r.reg_date) = '{$y}' AND r.current_dept_nr='18' {$filter_doc_id} {$addSQL}
			          	GROUP BY bln 
			          	ORDER BY bln";
	        $rs = $base->dbquery($strSQL);

		    if ($rs) {
				while (!$rs->EOF) {
					$arr['jmlmsk_bpjs'][$rs->fields['bln']] = $rs->fields['jmlmsk_bpjs'];
					$arr['jmlmsk_umum'][$rs->fields['bln']] = $rs->fields['jmlmsk_umum'];
					$arr['jmlmsk_ins'][$rs->fields['bln']] = $rs->fields['jmlmsk_ins'];
					$rs->MoveNext();
				}
			}
			
			$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
	        $strXML = "<chart caption='Jumlah kunjungan pasien IGD' subcaption='".$rangewaktu."' yAxisName='Jml Pasien' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' exportEnabled='1' >";
	        $strXML .= "\n<categories>";

			for ($i = $m1; $i <= $m2; $i++) {
	            $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
	        	$tgls  = $bulan." ".$y;
				$strXML .= "<category label='".$this->namabulan[$bulan]."' />";
	        }

			$strXML .= "</categories>\n";

			#echo "<pre>"; var_dump($arr); echo "<pre/>";

			$tipe_pasien_val = $tipe_pasien;

			if($arr){
				foreach ($arr as $k => $v) {
		            switch ($k) {
		                case 'jmlmsk_bpjs' : 
		                	$seriesname = 'BPJS'; 
		                	if($tipe_pasien=='0'){
		                		$tipe_pasien_val = '3';
		                	}else{
		                		$tipe_pasien_val = $tipe_pasien;
		                	}
		                	break;

		                case 'jmlmsk_umum' : 
		                	$seriesname = 'Umum'; 
		                	if($tipe_pasien=='0'){
		                		$tipe_pasien_val = '1';
		                	}else{
		                		$tipe_pasien_val = $tipe_pasien;
		                	}
		                	break;

		                case 'jmlmsk_ins' : 
		                	$seriesname = 'Asuransi'; 
		                	if($tipe_pasien=='0'){
		                		$tipe_pasien_val = '2';
		                	}else{
		                		$tipe_pasien_val = $tipe_pasien;
		                	}
		                	break;
		            }

		            $strXML .= "<dataset seriesname='{$seriesname}' link=\\\"JavaScript:view_bulan(".$i.",".$y.",".$tipe_pasien_val.");\\\">";

		            for ($i = $m1; $i <= $m2; $i++) {
		                $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);

		                if ($arr[$k][$bulan] == "")
		                    $arr[$k][$bulan] = 0;

		                $strXML .= "<set value='".$arr[$k][$bulan]."' link=\\\"JavaScript:view_bulan(".$i.",".$y.",".$tipe_pasien_val.");\\\"/>";
		            }

		            $strXML .= "</dataset>\n";
		        }

		    }else{

		    	$strXML .= "<dataset seriesname='BPJS'>";
		    	$strXML .= "</dataset>\n";

		    	$strXML .= "<dataset seriesname='Umum'>";
		    	$strXML .= "</dataset>\n";

		    	$strXML .= "<dataset seriesname='Asuransi'>";
		    	$strXML .= "</dataset>\n";

		    }


	        $strXML .= "</chart>";

	        return $strXML;
	  	} /*}}}*/

	  	/**
	     * function _getjkp_igd_dirawat
	     * by cv 03 April 2018
	     * show data jumlah kunjungan pasien IGD dirawat / tidak dirawat ,  chart2
	    */
		function _getjkp_igd_dirawat($base, $m1, $m2, $y, $tipe_pasien) /*{{{*/
	  	{
	  		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

	  		$addSQL = "";

	        # UMUM
	        if($tipe_pasien=='1') 
	        	$addSQL .= " AND r.ifirm_id IS NULL ";

	        # ASURANSI
	        if($tipe_pasien=='2')
	        	$addSQL .= " AND r.ifirm_id IS NOT NULL AND r.ifirm_id NOT IN ({$ifirm_bpjs}) ";

	        # BPJS
	        if($tipe_pasien=='3')
	        	$addSQL .= " AND r.ifirm_id IN ({$ifirm_bpjs}) ";

	        $strSQL = "SELECT 
	        				/*(CASE WHEN ((CASE WHEN (r.reg_status='inpatient' OR (SELECT x.pid FROM regpatient x WHERE DATE(x.reg_date)=DATE(r.reg_date) AND x.pid=r.pid AND x.is_inpatient='t' AND x.current_dept_nr=5) IS NOT NULL) THEN 't' ELSE 'f' END)='t') THEN 'dirawat' ELSE 'tidak dirawat' END) AS status,*/
	        				(CASE WHEN (r.reg_status='inpatient' OR (SELECT x.pid FROM regpatient x WHERE DATE(x.reg_date)=DATE(r.reg_date) AND x.pid=r.pid AND x.is_inpatient='t' AND x.current_dept_nr=5) IS NOT NULL) THEN 't' ELSE 'f' END) AS status,
	              			COUNT(CASE WHEN ((CASE WHEN (r.reg_status='inpatient' OR (SELECT x.pid FROM regpatient x WHERE DATE(x.reg_date)=DATE(r.reg_date) AND x.pid=r.pid AND x.is_inpatient='t' AND x.current_dept_nr=5) IS NOT NULL) THEN 't' ELSE 'f' END)='t') THEN 1 ELSE NULL END) AS jml_dirawat,
            				COUNT(CASE WHEN ((CASE WHEN (r.reg_status='inpatient' OR (SELECT x.pid FROM regpatient x WHERE DATE(x.reg_date)=DATE(r.reg_date) AND x.pid=r.pid AND x.is_inpatient='t' AND x.current_dept_nr=5) IS NOT NULL) THEN 't' ELSE 'f' END)='f') THEN 1 ELSE NULL END) AS jml_tdk_dirawat,
            				COUNT(r.regpid) AS jml_igd
			          	FROM regpatient r 
			          	WHERE is_inpatient = 'f' AND DATE_PART('MONTH', r.reg_date) BETWEEN '{$m1}' AND '{$m2}'
			          		AND DATE_PART('YEAR', r.reg_date) = '{$y}' AND r.current_dept_nr='18' 
			          		{$addSQL}
			          	GROUP BY 
			          		/*(CASE WHEN ((CASE WHEN (r.reg_status='inpatient' OR (SELECT x.pid FROM regpatient x WHERE DATE(x.reg_date)=DATE(r.reg_date) AND x.pid=r.pid AND x.is_inpatient='t' AND x.current_dept_nr=5) IS NOT NULL) THEN 't' ELSE 'f' END)='t') THEN 'dirawat' ELSE 'tidak dirawat' END)*/
			          		(CASE WHEN (r.reg_status='inpatient' OR (SELECT x.pid FROM regpatient x WHERE DATE(x.reg_date)=DATE(r.reg_date) AND x.pid=r.pid AND x.is_inpatient='t' AND x.current_dept_nr=5) IS NOT NULL) THEN 't' ELSE 'f' END)
			          	";
	        $rs = $base->dbquery($strSQL);

			$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
			//showLegend='1'
			$strXML = "<chart caption='Perbandingan kunjungan pasien IGD dirawat dan tidak dirawat' subcaption='".$rangewaktu." ' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' exportEnabled='1'>";

		    if ($rs) {
				while (!$rs->EOF) {
					if($rs->fields['status']=='t')
						$status = "Dirawat";
					else
						$status = "Tidak Dirawat";

					$strXML .= "<set label='".$status."' value='".$rs->fields['jml_igd']."' link=\\\"JavaScript:view_rawat(".$m1.", ".$m2.", ".$y.", ".$tipe_pasien.",'".$rs->fields['status']."');\\\" />";

					$rs->MoveNext();
				}
			}

			$strXML .= "</chart>";

			return $strXML;
	  	} /*}}}*/

	  	/**
	     * function _getjkp_igd_barulama
	     * by cv 03 April 2018
	     * show data jumlah kunjungan pasien IGD baru lama ,  chart3
	    */
	  	function _getjkp_igd_barulama ($base, $m1, $m2, $y, $tipe_pasien, $status_rawat) /*{{{*/
		{
			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

	  		$addSQL = "";

	        # UMUM
	        if($tipe_pasien=='1') 
	        	$addSQL .= " AND r.ifirm_id IS NULL ";

	        # ASURANSI
	        if($tipe_pasien=='2')
	        	$addSQL .= " AND r.ifirm_id IS NOT NULL AND r.ifirm_id NOT IN ({$ifirm_bpjs}) ";

	        # BPJS
	        if($tipe_pasien=='3')
	        	$addSQL .= " AND r.ifirm_id IN ({$ifirm_bpjs}) ";

	        if($status_rawat){
	        	$addSQL .= " AND (CASE WHEN (r.reg_status='inpatient' OR (SELECT x.pid FROM regpatient x WHERE DATE(x.reg_date)=DATE(r.reg_date) AND x.pid=r.pid AND x.is_inpatient='t' AND x.current_dept_nr=5) IS NOT NULL) THEN 't' ELSE 'f' END)='{$status_rawat}' ";
	        }

			$strSQL = "SELECT SUM(CASE WHEN (SELECT COUNT(pid) FROM regpatient WHERE pid = r.pid AND is_inpatient != 't') = 1 THEN
								1
							ELSE 
								0
							END) AS baru,
							SUM(CASE WHEN (SELECT COUNT(pid) FROM regpatient WHERE pid = r.pid AND is_inpatient != 't') > 1 THEN
								1
							ELSE 
								0
							END) AS lama,
							TO_CHAR(r.reg_date, 'MM') AS bln
						FROM regpatient r  
						WHERE r.is_inpatient = 'f' AND DATE_PART('MONTH', r.reg_date) BETWEEN '{$m1}' AND '{$m2}'
			          		AND DATE_PART('YEAR', r.reg_date) = '{$y}' AND r.current_dept_nr='18' 
			          		{$addSQL}
						GROUP BY bln
						ORDER BY bln";
			$rs = $base->dbQuery($strSQL);

			if ($rs) {
				while (!$rs->EOF) {
					$arr['baru'][$rs->fields['bln']] = $rs->fields['baru'];
					$arr['lama'][$rs->fields['bln']] = $rs->fields['lama'];
					$rs->MoveNext();
				}
			}
			
			$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
	        $strXML = "<chart caption='Jumlah kunjungan pasien IGD baru/lama' subcaption='".$rangewaktu."' yAxisName='Jml Pasien' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' exportEnabled='1' >";
	        $strXML .= "\n<categories>";

			for ($i = $m1; $i <= $m2; $i++) {
	            $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
	        	$tgls  = $bulan." ".$y;
				$strXML .= "<category label='".$this->namabulan[$bulan]."' />";
	        }

			$strXML .= "</categories>\n";

			$tipe_pasien_val = $tipe_pasien;

			if($arr){
				foreach ($arr as $k => $v) {
		            switch ($k) {
		                case 'baru' : $seriesname = 'Pasien Baru'; break;
		                case 'lama' : $seriesname = 'Pasien Lama'; break;
		            }

		            $strXML .= "<dataset seriesname='{$seriesname}'>";

		            for ($i = $m1; $i <= $m2; $i++) {
		                $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);

		                if ($arr[$k][$bulan] == "")
		                    $arr[$k][$bulan] = 0;

		                $strXML .= "<set value='".$arr[$k][$bulan]."' />";
		            }

		            $strXML .= "</dataset>\n";
		        }

		    }else{

		    	$strXML .= "<dataset seriesname='Pasien Baru'>";
		    	$strXML .= "</dataset>\n";

		    	$strXML .= "<dataset seriesname='Pasien Lama'>";
		    	$strXML .= "</dataset>\n";

		    }

			$strXML .= "</chart>";

	        return $strXML;
		}/*}}}*/

	  	/**
	     * function _getjkp_igd_kelas
	     * by cv 04 April 2018
	     * show data jumlah kunjungan pasien IGD dirawat perkelas ,  chart4
	    */
	    function _getjkp_igd_kelas ($base, $m1, $m2, $y, $tipe_pasien, $status_rawat) /*{{{*/
		{
			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

	  		$addSQL = "";

	        # UMUM
	        if($tipe_pasien=='1') 
	        	$addSQL .= " AND r.ifirm_id IS NULL ";

	        # ASURANSI
	        if($tipe_pasien=='2')
	        	$addSQL .= " AND r.ifirm_id IS NOT NULL AND r.ifirm_id NOT IN ({$ifirm_bpjs}) ";

	        # BPJS
	        if($tipe_pasien=='3')
	        	$addSQL .= " AND r.ifirm_id IN ({$ifirm_bpjs}) ";

	        /*if($status_rawat){
	        	$addSQL .= " AND (CASE WHEN (r.reg_status='inpatient' OR (SELECT x.pid FROM regpatient x WHERE DATE(x.reg_date)=DATE(r.reg_date) AND x.pid=r.pid AND x.is_inpatient='t' AND x.current_dept_nr=5) IS NOT NULL) THEN 't' ELSE 'f' END)='{$status_rawat}' ";
	        }*/

			$strSQL = "
				SELECT x.kelas, COUNT(x.regpid) AS jml
			    FROM (
			          SELECT r.pid,r.regpid,r.no_reg
			            ,COALESCE((SELECT b.class_name 
			                FROM regpatient a
			                LEFT JOIN vhotel_allbed b ON (a.current_bed_nr=b.hbid)
			                LEFT JOIN v_pbu_class_hrid c ON (a.regpid=c.regpid AND a.reg_date=c.start_date) 
			                WHERE a.is_inpatient='t'
			                AND a.pid=r.pid --AND DATE(a.reg_date)=DATE(r.reg_date)
			                AND (CASE WHEN c.pbuid IS NULL THEN 
			                    --DATE(a.reg_date)=DATE(r.reg_date)
			                    DATE(a.reg_date) BETWEEN DATE(r.reg_date) AND DATE(COALESCE(r.discharge_date,r.reg_date))
			                 ELSE 
			                    --DATE(c.start_date)=DATE(r.reg_date)
			                    DATE(c.start_date) BETWEEN DATE(r.reg_date) AND DATE(COALESCE(r.discharge_date,r.reg_date))
			                END)
			             LIMIT 1),'TIDAK DIRAWAT') AS kelas
			          FROM regpatient r 
			          WHERE is_inpatient = 'f' AND DATE_PART('MONTH', r.reg_date) BETWEEN '{$m1}' AND '{$m2}'
			            AND DATE_PART('YEAR', r.reg_date) = '{$y}' AND r.current_dept_nr='18'
			           /* AND (CASE WHEN (r.reg_status='inpatient' OR (SELECT x.pid FROM regpatient x WHERE DATE(x.reg_date)=DATE(r.reg_date) AND x.pid=r.pid AND x.is_inpatient='t' AND x.current_dept_nr=5) IS NOT NULL) THEN 't' ELSE 'f' END)='t'*/
			            {$addSQL}
			    ) x
			    GROUP BY x.kelas
			    ORDER BY x.kelas
			";

	        $rs = $base->dbquery($strSQL);

			$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
			//showLegend='1'

			$strXML = "<chart caption='Jumlah kunjungan pasien IGD per Kelas' subcaption='".$rangewaktu."' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' exportEnabled='1'>";
		    if ($rs) {
				while (!$rs->EOF) {
					$strXML .= "<set label='".$rs->fields['kelas']."' value='".$rs->fields['jml']."' />";
					$rs->moveNext();
				}
			}

			$strXML .= "</chart>";
			return $strXML;
	  	}/*}}}*/	
	}
?>
