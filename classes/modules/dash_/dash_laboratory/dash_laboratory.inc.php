<?php
	/**
	 	* @author rahmat.hidayat@terakorp.com
	 	* @create: 2017-02-02 13:21:30
	 	* grafik penunjang medis laboratory
	 	*
	*/

	loadClass('navbar.teranavbar');
	loadClass('dateparse');

	class dash_laboratory extends dash_
	{
		var $tpl       = "";
		var $modname   = "dash_laboratory";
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

	  	//berapa lama sql query di cache dlm detik
	  	var $second_cached = 86400;
	  	var $myvalue = array();

		function dash_laboratory (&$base, $submenu = "") /*{{{*/
		{
			if (!defined("BASE_LOADED"))
				die("dash_laboratory : base class not loaded");

			//run parent's constructor
			$this->Modules();
			if (method_exists($this, "sub_$submenu")) {
			  	$func = "sub_$submenu";
			  	$this->$func($base);
			} else
				htmldie("dash_laboratory : no submenu '$submenu' function");

			return $this;
		} /*}}}*/

	    /**
	    	* controller, sub command dari module ini dari param 'cmd',
	    	* dibuat spy file xml tdk terlalu banyak
	    */
	    function sub_controller ($base) /*{{{*/
	    {
	        $submenu = $this->get_var('cmd');
	        if (method_exists($this, "sub_$submenu") && (!eregi('controller', $submenu))) {
	            $func = "sub_$submenu";
	      		$this->$func($base);
	    	} else
	    		return $this->sub_dash_laboratory($base);
	    } /*}}}*/

		function sub_dash_laboratory($base) /*{{{*/
	    {
			$tpl = $base->_get_tpl('dash_laboratory.html');

			$dp = new DateParse;
			$m1 = $this->get_var('m1', date('m'));
			$m2 = $this->get_var('m2', date('m'));
	    	$y  = $this->get_var('y', date('Y'));

			$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
			$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
	   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";

			$tpl->assign(array(
				'TITLE'		 		=> $base->getLang('Data Pemeriksaan Laboratorium'),
				'vbulan1'	 		=> $bulan1,
				'vbulan2'	 		=> $bulan2,
				'vtahun'	 		=> $tahun,
				'm1'		 		=> $m1,
				'm2'		 		=> $m2,
				'y'			 		=> $y,
				'tipe'				=> '',
				'firm'				=> '',
				'YEAR'			 	=> date('Y'),
			));

			$this->tpl = $tpl;
		} /*}}}*/

		function sub_generate_chart1 ($base) /*{{{*/
		{
			$m1 = $this->get_var('m1');
			$m2 = $this->get_var('m2');
			$y = $this->get_var('y');
			$end = date('t', mktime (0, 0, 0, $m2, 1, $y));

			$xml_chart1 = str_replace("\\", "", $this->_get_order_lab($base, $end, $m1, $m2, $y));
			$dtJSON[] = array('status' => '1');
	        $dtJSON[] = array(
				'chart1' => $xml_chart1,
			);

	        die(json_encode($dtJSON));
		} /*}}}*/

		function _get_order_lab($base, $end, $m1, $m2, $y) /*{{{*/
		{
			$sql = "SELECT TO_CHAR(a.order_date, 'MM') AS bln,
						COUNT(CASE WHEN b.is_inpatient = 't' THEN 1 ELSE NULL END) AS jml_ranap,
					    COUNT(CASE WHEN b.is_inpatient != 't' AND b.pid != 0 THEN 1 ELSE NULL END) AS jml_rajal,
					    COUNT(CASE WHEN b.pid = 0 THEN 1 ELSE NULL END) AS jml_otc
					FROM laboratory_order_chem a
					INNER JOIN regpatient b ON b.regpid = a.regpid
					WHERE DATE_TRUNC('MONTH', a.order_date) BETWEEN '$y-$m1-1' AND '$y-$m2-$end'
					GROUP BY TO_CHAR(a.order_date, 'MM')";
			$rs = @$base->db->CacheExecute($this->second_cached, $sql);

			$arr = array();
			if (!$rs->EOF) while (!$rs->EOF) {
				$arr['jml_ranap'][$rs->fields['bln']] = $rs->fields['jml_ranap'];
				$arr['jml_rajal'][$rs->fields['bln']] = $rs->fields['jml_rajal'];
				$arr['jml_otc'][$rs->fields['bln']] = $rs->fields['jml_otc'];

				$rs->MoveNext();
			}

	        $rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
	        $strXML = "<chart caption='Jumlah Order Laboratorium' subcaption='".$rangewaktu."' yAxisName='Jml Order' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' exportEnabled='1' >";
	        $strXML .= "\n<categories>";

			for ($i = $m1; $i <= $m2; $i++) {
	            $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
	        	$tgls  = $bulan." ".$y;
				$strXML .= "<category label='".$this->namabulan[$bulan]."' />";
	        }

			$strXML .= "</categories>\n";

			foreach ($arr as $k => $v) {
	          	switch ($k) {
	            	case 'jml_ranap' : $seriesname = 't|Rawat Inap'; break;
	            	case 'jml_rajal' : $seriesname = 'f|Rawat Jalan'; break;
	            	case 'jml_otc' : $seriesname = '0|OTC'; break;
	          	}

	          	$seriesname = explode('|', $seriesname);

	          	$strXML .= "<dataset seriesname='{$seriesname[1]}' link=\\\"JavaScript:view_jp(".$i.", ".$y.", '".$seriesname[0]."', '');\\\">";

	          	for ($i = $m1; $i <= $m2; $i++) {
	            	$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);

	            	if ($arr[$k][$bulan] == "")
	                	$arr[$k][$bulan] = 0;

	            	$strXML .= "<set value='".$arr[$k][$bulan]."' link=\\\"JavaScript:view_jp(".$i.", ".$y.", '".$seriesname[0]."', '');\\\"/>";
	          	}

	          	$strXML .= "</dataset>\n";
	        }

	        $strXML .= "</chart>";

	        return $strXML;
    	} /*}}}*/

    	function sub_generate_chart2 ($base) /*{{{*/
	    {
	        $m1 = $this->get_var('m1');
	        $m2 = $this->get_var('m2');
	        $y = $this->get_var('y');
	        $tipe = $this->get_var('tipe');
	        $end = date('t', mktime (0, 0, 0, $m2, 1, $y));

	        $xml_chart2 = str_replace("\\", "", $this->_get_order_lab_firm($base, $end, $m1, $m2, $y, $tipe));
	        $dtJSON[] = array('status' => '1');
	        $dtJSON[] = array(
	            'chart2' => $xml_chart2,
	        );

	        die(json_encode($dtJSON));
	    } /*}}}*/

	    function _get_order_lab_firm ($base, $end, $m1, $m2, $y, $tipe) /*{{{*/
	    {
	    	$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

	    	$addSQL = "";
	    	if ($tipe == 't')
	    		$addSQL .= " AND b.is_inpatient = 't'";
	    	elseif ($tipe == 'f')
	    		$addSQL .= " AND b.is_inpatient != 't' AND b.pid != 0";
	    	elseif ($tipe == '0')
	    		$addSQL .= " AND b.pid = 0";

	        $strSQL = "SELECT COUNT(CASE WHEN b.ifirm_id IN ($ifirm_bpjs) THEN 1 ELSE NULL END) AS jml_bpjs,
					    COUNT(CASE WHEN b.ifirm_id IS NULL THEN 1 ELSE NULL END) AS jml_umum,
					    COUNT(CASE WHEN b.ifirm_id NOT IN ($ifirm_bpjs) THEN 1 ELSE NULL END) AS jml_asu
					FROM laboratory_order_chem a
					INNER JOIN regpatient b ON b.regpid = a.regpid
					WHERE DATE_TRUNC('MONTH', a.order_date) BETWEEN '$y-$m1-1' AND '$y-$m2-$end' $addSQL";
	        $rs = $base->dbQuery($strSQL);

	        $arr = array();
			if (!$rs->EOF) while (!$rs->EOF) {
				$arr['jml_umum'] = $rs->fields['jml_umum'];
				$arr['jml_bpjs'] = $rs->fields['jml_bpjs'];
				$arr['jml_asu'] = $rs->fields['jml_asu'];

				$rs->MoveNext();
			}

	        $$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
        	$strXML = "<chart caption='Perbandingan Order Pasien Per Penjamin' subcaption='".$rangewaktu." ' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' exportEnabled='1'>";

			foreach ($arr as $k => $v) {
	          	switch ($k) {
	                case 'jml_umum' : $seriesname = '-1|Umum'; break;
	            	case 'jml_bpjs' : $seriesname = $ifirm_bpjs.'|BPJS'; break;
	                case 'jml_asu' : $seriesname = '1|Asuransi'; break;
	          	}

	          	$seriesname = explode('|', $seriesname);

	          	$strXML .= "<set label='".$seriesname[1]."' value='".$v."' link=\\\"JavaScript:view_test(".$m1.", ".$m2.", ".$y.", '".$tipe."', '".$seriesname[0]."');\\\" />";
	        }

	        $strXML .= "</chart>";

	        return $strXML;
	    } /*}}}*/

	    function sub_generate_chart3 ($base) /*{{{*/
	    {
	        $m1 = $this->get_var('m1');
	        $m2 = $this->get_var('m2');
	        $y = $this->get_var('y');
	        $tipe = $this->get_var('tipe');
	        $firm = $this->get_var('firm');
	        $end = date('t', mktime (0, 0, 0, $m2, 1, $y));

	        $xml_chart3 = str_replace("\\", "", $this->_get_param_tes_firm($base, $end, $m1, $m2, $y, $tipe, $firm));
	        $dtJSON[] = array('status' => '1');
	        $dtJSON[] = array(
	          'chart3' => $xml_chart3,
	        );

	        die(json_encode($dtJSON));
	    } /*}}}*/

	    function _get_param_tes_firm ($base, $end, $m1, $m2, $y, $tipe, $firm) /*{{{*/
	    {
	    	$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

	    	$addSQL = "";
	    	if ($tipe == 't')
	    		$addSQL .= " AND f.is_inpatient = 't'";
	    	elseif ($tipe == 'f')
	    		$addSQL .= " AND f.is_inpatient != 't' AND f.pid != 0";
	    	elseif ($tipe == '0')
	    		$addSQL .= " AND f.pid = 0";

	    	if ($firm == '-1')
	    		$addSQL .= " AND COALESCE(f.ifirm_id, 0) = 0";
	    	elseif ($firm == $ifirm_bpjs)
	    		$addSQL .= " AND f.ifirm_id = ".$ifirm_bpjs;
	    	elseif ($firm == '0')
	    		$addSQL .= " AND COALESCE(f.ifirm_id, 0) != 0 AND f.ifirm_id != ".$ifirm_bpjs;

	        $sql = "SELECT c.lpname, COUNT(a.lodid) AS jml
					FROM laboratory_order_chem_detail a
					INNER JOIN laboratory_order_chem b ON b.locid = a.locid
					INNER JOIN laboratory_param c ON c.lpid = a.lpid
					INNER JOIN lab_paramgroup d ON d.lpgid = c.lpgid
					INNER JOIN regpatient f ON f.regpid = b.regpid
					WHERE DATE(b.order_date) BETWEEN '$y-$m1-1' AND '$y-$m2-$end' $addSQL
					GROUP BY c.lpname
					ORDER BY jml DESC LIMIT 10";
	        $rs = $base->dbQuery($sql);

	        $rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
	        $xmlHEAD = "<chart caption='10 Parameter Test Terbanyak' subcaption='".$rangewaktu."' bgColor='FFFFFF' showBorder='0' showValues='0' decimals='0' formatNumberScale='0' exportEnabled='1'>";
	        if ($rs) {
	            while (!$rs->EOF) {
	                $xmlSet .= "<set label='".str_replace(",", "", str_replace(".", "", str_replace("'", "", $rs->fields['lpname'])))."' value='".$rs->fields['jml']."' />";
	                $rs->MoveNext();
	            }
	        }

	        $xmlFOOT = "</chart>";
	        $strXML = $xmlHEAD.$xmlSet.$xmlFOOT;

	        return $strXML;
	    } /*}}}*/
	}
?>