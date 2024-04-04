<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
class jkp_rawat_jalan extends dash_
{
	var $tpl      = "";
	var $modname  = "jkp_rawat_jalan";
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
	
	function jkp_rawat_jalan(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("jkp_rawat_jalan Obat: base class not loaded");
		//run parent's constructor
		$this->Modules();
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("jkp_rawat_jalan Obat: no submenu '$submenu' function");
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
        else return $this->sub_jkp_rawat_jalan($base);
    }/*}}}*/

	function sub_jkp_rawat_jalan($base)/*{{{*/
    {
		$tpl = $base->_get_tpl('dash_jkp_rajalnew.html');
		$dp = new DateParse();
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
    	$y  = $this->get_var('y',date('Y'));
		$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
		
		$tpl->assign(array(
		'title'		 => 'Data Kunjungan Pasien - Rawat Jalan',
		'vbulan1'	 => $bulan1,
		'vbulan2'	 => $bulan2,
		'vtahun'	 => $tahun,
		'm1'		 => $m1,
		'm2'		 => $m2,
		'y'			 => $y,
		'poli'		 => '',
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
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

  function _getjkp_rajal($base,$m1,$m2,$y,$doc_id='')/*{{{*/
  {
    $datapoli = $this->_get_config_poli($base);
        //$base->db->debug=true;
        //add cv 110516
        if($doc_id!=''){
            $filter_doc_id = "AND r.doctor_id=".$doc_id;
            $doctor_name = " Dokter ".$base->db->Getone("SELECT name_real FROM person WHERE pid=".$doc_id)." ";
        }

        $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

        $strSQL = "SELECT COUNT(CASE WHEN r.ifirm_id IS NULL THEN 1 ELSE NULL END) AS jmlmsk_umum,
              			COUNT(CASE WHEN r.ifirm_id IS NOT NULL AND r.ifirm_id <> $ifirm_bpjs THEN 1 ELSE NULL END) AS jmlmsk_asu,
              			COUNT(CASE WHEN r.ifirm_id = $ifirm_bpjs THEN 1 ELSE NULL END) AS jmlmsk_bpjs,
              			TO_CHAR(r.reg_date, 'MM') AS bln
		          	FROM regpatient r 
		          	WHERE is_inpatient IS NOT TRUE 
		    			AND DATE_PART('MONTH', r.reg_date) BETWEEN $m1 AND $m2
		          		AND DATE_PART('YEAR', r.reg_date) = $y
		          		AND r.current_dept_nr IN (".$datapoli['string_did'].")
		          		AND pid <> 0
		                $filter_doc_id
		          	GROUP BY TO_CHAR(r.reg_date, 'MM')";
        $rs = $base->dbquery($strSQL);
        //echo "<pre>".$strSQL."</pre>";

    	if ($rs) {
      while (!$rs->EOF) {
         //$arr['jmlmsk_bpjs'][$rs->fields['bln']] = $rs->fields['jmlmsk_bpjs'];
         $arr['jmlmsk_umum'][$rs->fields['bln']] = $rs->fields['jmlmsk_umum'];
         $arr['jmlmsk_asu'][$rs->fields['bln']] = $rs->fields['jmlmsk_asu'];
         $arr['jmlmsk_bpjs'][$rs->fields['bln']] = $rs->fields['jmlmsk_bpjs'];
         $rs->moveNext();
      }
    }
    $rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
    $strXML = "<chart caption='Jumlah kunjungan pasien ' subcaption='".$doctor_name.$rangewaktu."' yAxisName='Jml Pasien' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' exportEnabled='1' >";
    $strXML .= "\n<categories>";
      for($i=$m1;$i<=$m2;$i++)
    {
      $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
          $tgls  = $bulan." ".$y;
      $strXML .= "<category label='".$this->namabulan[$bulan]."' />";
    }
    $strXML .= "</categories>\n";
    foreach($arr as $k => $v) {
          switch($k) {
            //case 'jmlmsk_bpjs' : $seriesname='BPJS'; break;
            case 'jmlmsk_umum' : $seriesname='Umum'; break;
            case 'jmlmsk_asu' : $seriesname='Asuransi'; break;
            case 'jmlmsk_bpjs' : $seriesname='BPJS'; break;
          }
    $strXML .= "<dataset seriesname='{$seriesname}' link=\\\"JavaScript:view_bulan(".$i.",".$y.");\\\">";

          for($i=$m1;$i<=$m2;$i++) {
            $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);

            if( $arr[$k][$bulan] == "" )
                $arr[$k][$bulan] = 0;

            $strXML .= "<set value='".$arr[$k][$bulan]."' link=\\\"JavaScript:view_bulan(".$i.",".$y.");\\\"/>";
          }
          $strXML .= "</dataset>\n";
        }
    $strXML .= "</chart>";
    //testah
    //$strXML = "[{\"status\":\"1\"},{\"chart1\":\"<chart caption='Jumlah kunjungan pasien ' subcaption='Okt 2016' yAxisName='Jml Pasien' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' exportEnabled='1' ></chart>\"}]";
    //$strXML = "[{\"status\":\"1\"},{\"chart1\":\"<chart caption='Jumlah kunjungan pasien' subcaption='Okt 2016' yAxisName='Jml Pasien' formatNumberScale='0' ><set label='Okt' value='1364' link=\"JavaScript:view_bulan(10,2016);\" \/><\/chart>\"}]";
    return $strXML;
  }/*}}}*/

    
	function _getjkp_rajal_poli($base,$m1,$m2,$y)/*{{{*/
	{
		$datapoli = $this->_get_config_poli($base);
		//echo "<pre>";print_r($datapoli);echo "</pre>";die();
		$strSQL = "SELECT d.did, d.name_short, COUNT(regpid) as jml 
				  FROM regpatient r 
				  INNER JOIN department d ON r.current_dept_nr = d.did
				  WHERE is_inpatient IS NOT TRUE 
				  AND date_part('MONTH', r.reg_date) >= $m1  
				  AND date_part('MONTH', r.reg_date) <= $m2  
				  AND date_part('YEAR', r.reg_date) = $y 
				  AND d.did IN (".$datapoli['string_did'].")
				  GROUP BY d.did, d.name_short
				  ORDER BY d.name_short";
        $rs = $base->dbquery($strSQL);
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		$strXML = "<chart caption='Perbandingan kunjungan per poliklinik' subcaption='".$rangewaktu." ' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1'>";
	    if ($rs) {
			while (!$rs->EOF) {
				$strXML .= "<set label='".str_replace('&','-',$rs->fields['name_short'])."' value='".$rs->fields['jml']."' link=\\\"JavaScript:view_poli(".$m1.",".$m2.",".$y.",".$rs->fields['did'].");\\\" />";
				$rs->moveNext();
			}
		}
		$strXML .= "</chart>";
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
	
	function _getjkp_rajal_dokter($base,$m1,$m2,$y,$poli)/*{{{*/
	{
		$datapoli = $this->_get_config_poli($base);
		if($poli==''){
			$addpoli= "AND a.current_dept_nr IN (".$datapoli['string_did'].")";
			$namapoli = "";
		}else{
			$addpoli= " AND a.current_dept_nr = $poli ";
			$namapoli = $base->dbGetOne("SELECT name_short FROM department WHERE did=$poli");
		}
		$strSQL = "SELECT DISTINCT a.doctor_id, (CASE WHEN a.doctor_id = 0 OR  a.doctor_id IS NULL THEN 'Tanpa Doctor' ELSE TRIM(b.name_real) END) AS name_real, COUNT(a.doctor_id) AS jum_pasien
				   FROM regpatient a
				   LEFT JOIN (SELECT pid,name_real FROM person) b ON b.pid=a.doctor_id 
				   WHERE a.is_inpatient='f'
					  AND date_part('MONTH', a.reg_date) >= $m1  
					  AND date_part('MONTH', a.reg_date) <= $m2  
					  AND date_part('YEAR', a.reg_date) = $y 
					  $addpoli 
					  -- AND a.doctor_id IS NOT NULL 
					  -- AND a.doctor_id <> 0  
					GROUP BY a.doctor_id, b.name_real 
					ORDER BY COUNT(a.doctor_id) DESC LIMIT 10";
		$rs = $base->dbquery($strSQL);
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
		
		$xmlHEAD = "<chart caption='10 dokter dengan kunjungan terbesar' subcaption='".$namapoli."    ".$rangewaktu."' bgColor='FFFFFF' showBorder='0' showValues='0' decimals='0' formatNumberScale='0'>";
		if ($rs) {
			while (!$rs->EOF) {
				$xmlSet  .= "<set label='".str_replace(",","",str_replace(".","",str_replace("'","",$rs->fields['name_real'])))."' value='".$rs->fields['jum_pasien']."' />";
				$rs->moveNext();
			}
		}
		$xmlFOOT = "</chart>";
		$strXML = $xmlHEAD.$xmlSet.$xmlFOOT;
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
	
	function _getjkp_rajal_barulama($base,$m1,$m2,$y,$poli)/*{{{*/
	{
		$datapoli = $this->_get_config_poli($base);
		if($poli==''){
			$namapoli = "";
			$strSQL = "SELECT SUM(CASE WHEN (SELECT COUNT(pid) FROM regpatient WHERE pid = r.pid AND is_inpatient != 't') = 1 THEN
											 1
								 ELSE 
											 0
								 END) as baru,
								 SUM(CASE WHEN (SELECT COUNT(pid) FROM regpatient WHERE pid = r.pid AND is_inpatient != 't' > 1 THEN
											 1
								 ELSE 
											 0
								 END) as lama, to_char(r.reg_date,'mm yyyy') as bln
					FROM regpatient r  
					WHERE r.is_inpatient = 'f' 
					  AND date_part('MONTH', r.reg_date) >= $m1  
					  AND date_part('MONTH', r.reg_date) <= $m2  
					  AND date_part('YEAR', r.reg_date) = $y 
					  AND r.current_dept_nr IN (".$datapoli['string_did'].")
					  GROUP BY to_char(r.reg_date,'mm yyyy')
					  ORDER BY to_char(r.reg_date,'mm yyyy')";
		}else{
			$namapoli = $base->dbGetOne("SELECT name_short FROM department WHERE did=$poli");
			$strSQL = "SELECT SUM(CASE WHEN (SELECT COUNT(pid) FROM regpatient WHERE pid = r.pid AND is_inpatient != 't') = 1 THEN
										 1
							 ELSE 
										 0
							 END) as baru,
							 SUM(CASE WHEN (SELECT COUNT(pid) FROM regpatient WHERE pid = r.pid AND is_inpatient != 't') > 1 THEN
										 1
							 ELSE 
										 0
							 END) as lama, to_char(r.reg_date,'mm yyyy') as bln
					FROM regpatient r  
					WHERE r.is_inpatient = 'f' 
					  AND date_part('MONTH', r.reg_date) >= $m1  
					  AND date_part('MONTH', r.reg_date) <= $m2  
					  AND date_part('YEAR', r.reg_date) = $y 
					  AND r.current_dept_nr = $poli
					  GROUP BY to_char(r.reg_date,'mm yyyy')
					  ORDER BY to_char(r.reg_date,'mm yyyy')";
		}
		//die($strSQL);
		$rs = $base->dbquery($strSQL);
		if ($rs) {
			while (!$rs->EOF) {
				$jkp_rajal[$rs->fields['bln']]['baru'] = $rs->fields['baru'];
				$jkp_rajal[$rs->fields['bln']]['lama'] = $rs->fields['lama'];
				$rs->moveNext();
			}
		}
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
		$xmlHEAD = "<chart caption='Perbandingan kunjungan pasien baru/lama' subcaption='".$namapoli."    ".$rangewaktu." ' formatNumberScale='0' xAxisName='Bulan' yAxisName='Jml Pasien' >";
		$xmlCAT  = "<categories>";
		$xmlJPB  = "<dataset seriesName='Pasien Baru'>";
		$xmlJPL  = "<dataset seriesName='Pasien Lama'>";
		for($i=$m1;$i<=$m2;$i++)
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
	
	function sub_generate_chart1($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart1 = str_replace("\\", "", $this->_getjkp_rajal($base,$m1,$m2,$y));
    /**
    //testah
    $fp = fopen(KCFG_BASEDIR.'test.json','r');
    $f = fgets($fp,999999);
    $ff = $f;
    @fclose($fp);
    die($ff);
    **/


		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart1' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}
	
	function sub_generate_chart2($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart2 = str_replace("\\", "", $this->_getjkp_rajal_poli($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart2' => $xml_chart2,
		);
        die(json_encode($dtJSON));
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
	
	function sub_generate_chart3($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart3 = str_replace("\\", "", $this->_getjkp_rajal_dokter($base,$m1,$m2,$y,$poli));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart3' => $xml_chart3,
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
	
	function sub_generate_chart4($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart4 = $xml_chart4 = str_replace("\\", "", $this->_getjkp_rajal_barulama($base,$m1,$m2,$y,$poli));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart4' => $xml_chart4,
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
	
}
?>
