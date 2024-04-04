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
		
        //add cv 110516
        $doc_id = $this->get_var('doc_id');
        $sqlDok = "SELECT nama, pid FROM list_dokter WHERE is_discharged IS NOT TRUE ORDER BY UPPER(nama)";
		$rsDok = $base->dbQuery($sqlDok);
		$cbDok = $rsDok->getMenu2('doc_id', $doc_id, true, false, 0, ' class="textbox" id="doc_id"');
        
		$tpl->assign(array(
		'title'		 => 'Data Kunjungan Pasien - Rawat Jalan',
		'vbulan1'	 => $bulan1,
		'vbulan2'	 => $bulan2,
		'vtahun'	 => $tahun,
		'm1'		 => $m1,
		'm2'		 => $m2,
		'y'			 => $y,
		'poli'		 => '',
        'cb_dokter'  => $cbDok,
        'valdoc_id'  => $doc_id,
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function _getjkp_rajal($base,$m1,$m2,$y,$doc_id)/*{{{*/
	{
		$datapoli = $this->_get_config_poli($base);
        
        //add cv 110516
        if($doc_id!=''){
            $filter_doc_id = "AND r.doctor_id=".$doc_id;
            $doctor_name = " Dokter ".$base->db->Getone("SELECT name_real FROM person WHERE pid=".$doc_id)." ";
        }
        
		$strSQL = "SELECT COUNT(regpid) as jml, to_char(r.reg_date,'mm yyyy') as bln
				  FROM regpatient r 
				  WHERE is_inpatient IS NOT TRUE 
				  AND date_part('MONTH', r.reg_date) >= $m1  
				  AND date_part('MONTH', r.reg_date) <= $m2  
				  AND date_part('YEAR', r.reg_date) = $y   
				  AND r.current_dept_nr IN (".$datapoli['string_did'].")
                  ".$filter_doc_id."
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
		$strXML = "<chart caption='Jumlah kunjungan pasien ' subcaption='".$doctor_name.$rangewaktu."' yAxisName='Jml Pasien' formatNumberScale='0' exportEnabled='1' >";
	    for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
			$strXML .= "<set label='".$this->namabulan[$bulan]."' value='".$jkp_rajal[$tgls]."' link=\\\"JavaScript:view_bulan(".$i.",".$y.");\\\" />";
		}
		$strXML .= "</chart>";
		return $strXML;
	}/*}}}*/
    
	function _getjkp_rajal_poli($base,$m1,$m2,$y,$doc_id)/*{{{*/
	{
		$datapoli = $this->_get_config_poli($base);
		//echo "<pre>";print_r($datapoli);echo "</pre>";die();
        
        //add cv 110516
        if($doc_id!=''){
            $filter_doc_id = "AND r.doctor_id=".$doc_id;
            $doctor_name = " Dokter ".$base->db->Getone("SELECT name_real FROM person WHERE pid=".$doc_id)." ";
        }
        
		$strSQL = "SELECT d.did, d.name_short, COUNT(regpid) as jml 
				  FROM regpatient r 
				  INNER JOIN department d ON r.current_dept_nr = d.did
				  WHERE is_inpatient IS NOT TRUE 
				  AND date_part('MONTH', r.reg_date) >= $m1  
				  AND date_part('MONTH', r.reg_date) <= $m2  
				  AND date_part('YEAR', r.reg_date) = $y 
				  AND d.did IN (".$datapoli['string_did'].")
                  ".$filter_doc_id."
				  GROUP BY d.did, d.name_short
				  ORDER BY d.name_short";
        $rs = $base->dbquery($strSQL);
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		$strXML = "<chart caption='Perbandingan kunjungan per poliklinik' subcaption='".$doctor_name.$rangewaktu." ' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' exportEnabled='1'>";
	    if ($rs) {
			while (!$rs->EOF) {
				$strXML .= "<set label='".$rs->fields['name_short']."' value='".$rs->fields['jml']."' link=\\\"JavaScript:view_poli(".$m1.",".$m2.",".$y.",".$rs->fields['did'].",'".$doc_id."');\\\" />";
				$rs->moveNext();
			}
		}
		$strXML .= "</chart>";
		return $strXML;
	}/*}}}*/
	
	function _getjkp_rajal_poli_nitrans($base,$m1,$m2,$y,$doc_id)/*{{{*/
	{
		$datapoli = $this->_get_config_poli($base);
		//$databphid = $this->_get_config_bphid_rajal($base);
		//echo "<pre>";print_r($datapoli);echo "</pre>";die();
        //add cv 110516
        if($doc_id!=''){
            $filter_doc_id = "AND r.doctor_id=".$doc_id;
            $doctor_name = " Dokter ".$base->db->Getone("SELECT name_real FROM person WHERE pid=".$doc_id)." ";
        }
        
		$strSQL = "SELECT d.did, d.name_short, SUM(bpr.amount+bpr.potongan) as jml 
				  FROM regpatient r 
				  INNER JOIN department d ON r.current_dept_nr = d.did
				  INNER JOIN bill_patient_row bpr ON r.regpid = bpr.regpid
				  WHERE is_inpatient IS NOT TRUE 
				  AND date_part('MONTH', r.reg_date) >= $m1  
				  AND date_part('MONTH', r.reg_date) <= $m2  
				  AND date_part('YEAR', r.reg_date) = $y 
				  AND d.did IN (".$datapoli['string_did'].") 
                  ".$filter_doc_id."
				  GROUP BY d.did, d.name_short
				  ORDER BY d.name_short";
        $rs = $base->dbquery($strSQL);
		// -- AND bpr.bphid IN (".$databphid['string_bphid'].")  
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		$strXML = "<chart caption='Nilai Transaksi Pasien' subcaption='".$doctor_name.$rangewaktu."' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1'>";
	    if ($rs) {
			while (!$rs->EOF) {
				$strXML .= "<set label='".$rs->fields['name_short']."' value='".$rs->fields['jml']."' link=\\\"JavaScript:view_poli_nitrans(".$m1.",".$m2.",".$y.",".$rs->fields['did'].",'".$doc_id."');\\\" />";
				$rs->moveNext();
			}
		}
		$strXML .= "</chart>";
		return $strXML;
	}/*}}}*/
	
	function _getjkp_rajal_dokter($base,$m1,$m2,$y,$poli,$doc_id)/*{{{*/
	{
		$datapoli = $this->_get_config_poli($base);
		if($poli==''){
			$addpoli= "AND a.current_dept_nr IN (".$datapoli['string_did'].")";
			$namapoli = "";
		}else{
			$addpoli= " AND a.current_dept_nr = $poli ";
			$namapoli = $base->dbGetOne("SELECT name_short FROM department WHERE did=$poli");
		}
        
        //add cv 110516
        if($doc_id!=''){
            $filter_doc_id = "AND a.doctor_id=".$doc_id;
            $doctor_name = " Dokter ".$base->db->Getone("SELECT name_real FROM person WHERE pid=".$doc_id)." ";
        }
        
		$strSQL = "SELECT DISTINCT a.doctor_id, (CASE WHEN a.doctor_id = 0 OR  a.doctor_id IS NULL THEN 'Tanpa Doctor' ELSE TRIM(b.name_real) END) AS name_real, COUNT(a.doctor_id) AS jum_pasien
				   FROM regpatient a
				   LEFT JOIN (SELECT pid,name_real FROM person) b ON b.pid=a.doctor_id 
				   WHERE a.is_inpatient='f'
					  AND date_part('MONTH', a.reg_date) >= $m1  
					  AND date_part('MONTH', a.reg_date) <= $m2  
					  AND date_part('YEAR', a.reg_date) = $y 
					  $addpoli 
                      ".$filter_doc_id."
					  -- AND a.doctor_id IS NOT NULL 
					  -- AND a.doctor_id <> 0  
					GROUP BY a.doctor_id, b.name_real 
					ORDER BY COUNT(a.doctor_id) DESC LIMIT 10";
		$rs = $base->dbquery($strSQL);
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
		
		$xmlHEAD = "<chart caption='10 dokter dengan kunjungan terbesar' subcaption='".$namapoli.$doctor_name."    ".$rangewaktu."' bgColor='FFFFFF' showBorder='0' showValues='0' decimals='0' formatNumberScale='0' exportEnabled='1'>";
		if ($rs) {
			while (!$rs->EOF) {
				$xmlSet  .= "<set label='".str_replace(",","",str_replace(".","",str_replace("'","",$rs->fields['name_real'])))."' value='".$rs->fields['jum_pasien']."' link=\\\"JavaScript:view_pasien(".$m1.",".$m2.",".$y.",'".$poli."',".$rs->fields['doctor_id'].");\\\" />";
				$rs->moveNext();
			}
		}
		$xmlFOOT = "</chart>";
		$strXML = $xmlHEAD.$xmlSet.$xmlFOOT;
		return $strXML;
	}/*}}}*/
	
	function _getjkp_rajal_nilaitindakan($base,$m1,$m2,$y,$poli,$doc_id)/*{{{*/
	{
		if($poli==''){
			$addpoli= "";
			$namapoli = "";
		}else{
			$addpoli= " AND a.current_dept_nr = $poli ";
			$namapoli = $base->dbGetOne("SELECT name_short FROM department WHERE did=$poli");
		}
        
        //add cv 110516
        if($doc_id!=''){
            $filter_doc_id = "AND a.doctor_id=".$doc_id;
            $doctor_name = " Dokter ".$base->db->Getone("SELECT name_real FROM person WHERE pid=".$doc_id)." ";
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
                      ".$filter_doc_id."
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
		
		$xmlHEAD = "<chart caption='Nilai Transaksi Tindakan Pasien' subcaption='[ Poli Rawat Jalan ".$namapoli.$doctor_name." - ".$rangewaktu." ]' formatNumberScale='0'  manageLabelOverflow='1' useEllipsesWhenOverflow='1'>";
		if($rs){
			while (!$rs->EOF) {
				$xmlSet  .= "<set label='".str_replace(",","",str_replace(".","",str_replace("'","",$rs->fields['hdrname'])))."' value='".$rs->fields['jum']."' />";
				$rs->moveNext();
			}
		}
		$xmlFOOT = "</chart>";
		$strXML = $xmlHEAD.$xmlSet.$xmlFOOT;
		return $strXML;
	}/*}}}*/
	
	function _getjkp_rajal_barulama($base,$m1,$m2,$y,$poli,$doc_id)/*{{{*/
	{
		$datapoli = $this->_get_config_poli($base);
        
        //add cv 110516
        if($doc_id!=''){
            $filter_doc_id = "AND r.doctor_id=".$doc_id;
            $doctor_name = " Dokter ".$base->db->Getone("SELECT name_real FROM person WHERE pid=".$doc_id)." ";
        }
        
		if($poli==''){
			$namapoli = "";
			$strSQL = "SELECT  SUM(CASE WHEN  (p.old_rm = '' AND jml_kunjungan_by_reg_date(r.pid,DATE(r.reg_date)) = 1) THEN 1 ELSE 0 END) AS baru,
                               SUM(CASE WHEN p.old_rm <>'' OR jml_kunjungan_by_reg_date(r.pid,DATE(r.reg_date)) > 1 THEN 1 ELSE 0 END) AS lama,
                               to_char(r.reg_date,'mm yyyy') as bln
    					FROM regpatient r  
                        INNER JOIN person p ON r.pid=p.pid
    					WHERE r.is_inpatient = 'f' 
    					  AND date_part('MONTH', r.reg_date) >= $m1  
    					  AND date_part('MONTH', r.reg_date) <= $m2  
    					  AND date_part('YEAR', r.reg_date) = $y 
    					  AND r.current_dept_nr IN (".$datapoli['string_did'].")
                          ".$filter_doc_id."
    					  GROUP BY to_char(r.reg_date,'mm yyyy')
    					  ORDER BY to_char(r.reg_date,'mm yyyy')";
		}else{
			$namapoli = $base->dbGetOne("SELECT name_short FROM department WHERE did=$poli");
			$strSQL = " SELECT  SUM(CASE WHEN  (p.old_rm = '' AND jml_kunjungan_by_reg_date(r.pid,DATE(r.reg_date)) = 1) THEN 1 ELSE 0 END) AS baru,
                               SUM(CASE WHEN p.old_rm <>'' OR jml_kunjungan_by_reg_date(r.pid,DATE(r.reg_date)) > 1 THEN 1 ELSE 0 END) AS lama,
                               to_char(r.reg_date,'mm yyyy') as bln
    					FROM regpatient r  
                        INNER JOIN person p ON r.pid=p.pid
    					WHERE r.is_inpatient = 'f' 
    					  AND date_part('MONTH', r.reg_date) >= $m1  
    					  AND date_part('MONTH', r.reg_date) <= $m2  
    					  AND date_part('YEAR', r.reg_date) = $y 
    					  AND r.current_dept_nr = $poli
                          ".$filter_doc_id."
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
		$xmlHEAD = "<chart caption='Perbandingan kunjungan pasien baru/lama' subcaption='".$namapoli."    ".$doctor_name.$rangewaktu." ' formatNumberScale='0' xAxisName='Bulan' yAxisName='Jml Pasien' exportEnabled='1' >";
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
	}/*}}}*/
	
	function _getjkp_selisihrs($base,$m1,$m2,$y,$poli,$doc_id)/*{{{*/
	{
		if($poli==''){
			$addpoli= "";
			$namapoli = "";
		}else{
			$addpoli= " AND a.current_dept_nr = $poli ";
			$namapoli = $base->dbGetOne("SELECT name_short FROM department WHERE did=$poli");
		}
        
        //add cv 110516
        if($doc_id!=''){
            $filter_doc_id = "AND a.doctor_id=".$doc_id;
            $doctor_name = " Dokter ".$base->db->Getone("SELECT name_real FROM person WHERE pid=".$doc_id)." ";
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
                      ".$filter_doc_id."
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
		$xmlHEAD = "<chart caption='Selisih Nilai Transaksi dan Pendapatan RS' subcaption='[ Poli Rawat Jalan ".$namapoli.$doctor_name." - ".$rangewaktu." ]' formatNumberScale='0' xAxisName='Bulan' yAxisName='Jml Pasien' >";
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
	}/*}}}*/
	
	function sub_generate_chart1($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
        $doc_id = $this->get_var('doc_id');//add cv 110516
		$xml_chart1 = str_replace("\\", "", $this->_getjkp_rajal($base,$m1,$m2,$y,$doc_id));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart1' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_generate_chart2($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
        $doc_id = $this->get_var('doc_id');//add cv 110516
		$xml_chart2 = str_replace("\\", "", $this->_getjkp_rajal_poli($base,$m1,$m2,$y,$doc_id));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart2' => $xml_chart2,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_generate_chart2_nitrans($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
        $doc_id = $this->get_var('doc_id');//add cv 110516
		$xml_chart2 = str_replace("\\", "", $this->_getjkp_rajal_poli_nitrans($base,$m1,$m2,$y,$doc_id));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart2' => $xml_chart2,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_generate_chart3($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
        $doc_id = $this->get_var('doc_id');//add cv 110516
		$xml_chart3 = str_replace("\\", "", $this->_getjkp_rajal_dokter($base,$m1,$m2,$y,$poli,$doc_id));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart3' => $xml_chart3,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_generate_chart3_nitrans($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
        $doc_id = $this->get_var('doc_id');//add cv 110516
		$xml_chart3 = str_replace("\\", "", $this->_getjkp_rajal_nilaitindakan($base,$m1,$m2,$y,$poli,$doc_id));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart3' => $xml_chart3,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_generate_chart4($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
        $doc_id = $this->get_var('doc_id');//add cv 110516
		$xml_chart4 = $xml_chart4 = str_replace("\\", "", $this->_getjkp_rajal_barulama($base,$m1,$m2,$y,$poli,$doc_id));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart4' => $xml_chart4,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_generate_chart4_nitrans($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
        $doc_id = $this->get_var('doc_id');//add cv 110516
		$xml_chart4 = $xml_chart4 = str_replace("\\", "", $this->_getjkp_selisihrs($base,$m1,$m2,$y,$poli,$doc_id));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart4' => $xml_chart4,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
    
    /**
     * function sub_generate_data_pasien
     * by cv 09052016
     * tampil detail data pasien nya
    */
    function sub_generate_data_pasien($base)/*{{{*/
	{
		//$base->db->debug = true;
        $d     = new dateparse;
        $m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
        $poli = $this->get_var('poli');
        $doc_id = $this->get_var('doc_id');
        //die("masuk sub_generate_data_pasien");
        
        $addSQL = "";
        
        if($poli!='')
            $addSQL .= " AND a.current_dept_nr = ".$poli." ";
            
        if($doc_id!='')
            $addSQL .= " AND a.doctor_id = ".$doc_id." ";
        
        $sql = "
            SELECT a.regpid,DATE(a.reg_date) as tgl_reg,to_char(a.reg_date,'HH24:MI:SS') as regtime, a.pid, b.old_rm,
            	(CASE WHEN a.pid=0 THEN a.nama_bebas ELSE b.name_real END) AS pasien,
                --(SELECT ARRAY(SELECT diagnosa_name FROM patient_icd aa, icd10 bb,icd_diagnosa cc WHERE a.regpid=aa.regpid AND aa.icdid=bb.icdid AND cc.icddid=bb.icddid)) AS diagnosa,
                (SELECT ARRAY(SELECT nama FROM patient_icd aa, icd10 bb WHERE aa.regpid=a.regpid AND aa.icdid=bb.icdid)) AS nama_icd
            FROM regpatient a
            LEFT JOIN person b ON a.pid=b.pid
            WHERE a.is_inpatient='f'
              AND date_part('MONTH', a.reg_date) >= ".$m1."  
              AND date_part('MONTH', a.reg_date) <= ".$m2."  
              AND date_part('YEAR', a.reg_date) = ".$y." 
              ".$addSQL."
            ORDER BY a.reg_date
        ";
        
        //$rs = $base->db->CacheExecute($this->second_cached, $sql);
        $rs = $base->dbquery($sql);
        
        if($rs->EOF) {
			$dtJSON['status'] = 0;			
			$dtJSON['row'] = '<tr><td colspan="5">'.$base->getLang('Tidak ada data untuk perioda ini.').'</td></tr>';
		} else {
			$dtJSON['status'] = 1;
			$data = "";
			$no = 1;
			
			while(!$rs->EOF) {
			    $no_rm = ($rs->fields['old_rm']=='')? $this->get_medical_record_id($rs->fields['pid']) : $this->get_medical_record_old_rm($rs->fields['old_rm']); 
			    $nama_icd =  str_replace('"',"",str_replace("}","",str_replace("{","",str_replace(',',",<br/>",$rs->fields['nama_icd'])))); 
				$data .= '
					 <tr>
						<td style="text-align: right;">'.($no++).'</td>
						<td style="text-align: center;">'.$no_rm.'</td>
						<td style="text-align: left;">'.$rs->fields['pasien'].'</td>
                        <td style="text-align: center;">'.$d->isodate2stringina($rs->fields['tgl_reg']).' '.$rs->fields['regtime'].'</td>
                        <td style="text-align: left;">'.$nama_icd.'</td>
					</tr>';
				
				$rs->moveNext();
			}
            
            $dtJSON['row'] = $data;
		}
        
        die(json_encode($dtJSON));
	}/*}}}*/
	
}
?>
