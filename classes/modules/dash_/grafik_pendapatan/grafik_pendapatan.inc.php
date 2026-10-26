<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
class grafik_pendapatan extends dash_
{
	var $tpl      = "";
	var $modname  = "grafik_pendapatan";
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
	
	function grafik_pendapatan(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("grafik_pendapatan : base class not loaded");
		//run parent's constructor
		$this->Modules();
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("grafik_pendapatan : no submenu '$submenu' function");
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
        else return $this->sub_grafik_pendapatan($base);
    }/*}}}*/

    //=====================START LINK UTAMA DARI MENU==============

	function sub_grafik_pendapatan($base)/*{{{*/
    {
		$tpl = $base->_get_tpl('dash_grafik_pendapatan.html');
		$dp = new DateParse();
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
    	$y  = $this->get_var('y',date('Y'));
		$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
		
		$tpl->assign(array(
		'title'		 => 'Transaksi Kasir',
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

	function sub_grafik_pendapatan_biaya($base)/*{{{*/
    {
		$tpl = $base->_get_tpl('dash_grafik_pendapatan_biaya.html');
		$dp = new DateParse();
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
    	$y  = $this->get_var('y',date('Y'));
		$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
		
		$tpl->assign(array(
		'title'		 => 'Grafik Pendapatan dan Biaya',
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

	function sub_grafik_by_coa($base)/*{{{*/
    {
		$tpl = $base->_get_tpl('dash_grafik_by_coa.html');
		$dp = new DateParse();
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
    	$y  = $this->get_var('y',date('Y'));
		$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
		
		$tpl->assign(array(
		'title'		 => 'Grafik Berdasarkan COA Accounting',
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

	function sub_grafik_ap_purchasing($base)/*{{{*/
    {
		$tpl = $base->_get_tpl('dash_ap_purchasing.html');
		$dp = new DateParse();
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
    	$y  = $this->get_var('y',date('Y'));
		$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
		
		$tpl->assign(array(
		'title'		 => 'Grafik Hutang Ke Supplier',
		'vbulan1'	 => $bulan1,
		'vbulan2'	 => $bulan2,
		'vtahun'	 => $tahun,
		'm1'		 => $m1,
		'm2'		 => $m2,
		'y'			 => $y,
		'YEAR'			 => $y,
		'poli'		 => '',
    'MYROWS' => $this->_get_total_ap($base),
		));
		$this->tpl = $tpl;
	}/*}}}*/

    //=====================END LINK UTAMA DARI MENU==============


  // AO-247705-TC107240-_WebShell_High__SI_Management[AI] START
  // Fungsi _draw_progress_chart() (renderer PNG pChart2) dihapus. Library pChart2
  // di classes/pchart2/ terdeteksi WebShell: examples/index.php mengizinkan
  // highlight_file($_GET["Script"]) alias arbitrary file read.
  // Margin Obat/Operasi sekarang digambar sebagai pie chart FusionCharts, lihat
  // sub_generate_chart_margin_obat() dan sub_generate_chart_margin_operasi().
  // AO-247705-TC107240-_WebShell_High__SI_Management[AI] END



	function sub_generate_chart1($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart1 = str_replace("\\", "", $this->_get_total_pendapatan($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart1' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
  
	function _get_total_pendapatan($base,$m1,$m2,$y)/*{{{*/
	{
    $strSQL = "SELECT   
      SUM(cash) as sum_cash ,SUM(credit) as sum_credit , SUM(debet) as sum_debet, SUM(bcacard) as sum_bcacard
                  ,SUM(insurance) as sum_insurance 
                  ,SUM(company) as sum_company ,SUM(downpayment) as sum_downpayment
                  ,SUM(transfer) as sum_transfer, SUM(piutang_karyawan) as sum_piutang_karyawan  
                  , SUM(dptransfer) as sum_dptransfer
                  ,SUM(cash+credit+debet+bcacard+downpayment+transfer+piutang_karyawan+dptransfer) AS jml
                  ,SUM(insurance+company) AS jml_company
                  ,to_char(pay_date,'mm yyyy') AS bln
              FROM  (SELECT *
              FROM (
                      SELECT 1 as cbid, c.no_reg,c.current_dept_nr,c.doctor_id,d.pid,
                          CASE WHEN d.pid=0 THEN c.nama_bebas ELSE d.name_real END as name_real
                          ,a.*
                          ,FALSE AS is_dp_in
                              ,FALSE AS is_dp_out
                          ,FALSE AS is_cn
                          ,(SELECT text_sum(aa.cc_number) FROM bill_patient_payment aa WHERE aa.bpid=a.bpid AND pay_type=2) AS cc_num
                          , NULL AS cc_status
                          , NULL AS assurance_id
                          , 0 as dptransfer
                      FROM  vbill_patient_payment_sum a,bill_patient b,regpatient c, person d
                      WHERE   b.bpid=a.bpid and c.regpid=b.regpid and d.pid=c.pid 
                          
                          
                          
                    UNION ALL
                      SELECT 2 as cbid, NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,bpdid,NULL as bpayid,deposit_date as pay_date                          
                          ,CASE WHEN pay_type = 1 THEN amount ELSE 0 END as cash                                                    
                                                    ,CASE WHEN pay_type = 2 AND a.cc_status = '1' THEN amount ELSE 0 END as credit
                                                    ,CASE WHEN pay_type = 2 AND a.cc_status = '2' THEN amount ELSE 0 END as debet
                                                    ,CASE WHEN pay_type = 2 AND a.cc_status = '3' THEN amount ELSE 0 END as bcacard
                          ,0 as insurance,0 as company,0 as downpayment
                          ,0 AS transfer, 0 as piutang_karyawan 
                          ,a.create_id
                          ,TRUE AS is_dp_in
                          ,FALSE AS is_dp_out
                          ,FALSE AS is_cn
                          ,a.cc_number AS cc_num
                          , a.cc_status 
                          , a.cc_id as assurance_id
                          ,CASE WHEN pay_type = 3 THEN amount ELSE 0 END as dptransfer
                      FROM bill_patient_deposit a,person d
                      WHERE a.pid=d.pid
                    UNION ALL
                      SELECT 3 as cbid, NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,a.bppid AS bpdid,
                            NULL as bpayid,a.payback_date as pay_date
                          ,(CASE WHEN a.pay_type = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as cash
                                      ,0 as credit
                                      ,0 as debet
                                      ,0 as bcacard
                          ,0 as insurance,0 as company,0 as downpayment
                          ,0 AS transfer, 0 as piutang_karyawan 
                          ,a.create_id
                          ,FALSE AS is_dp_in
                          ,TRUE AS is_dp_out
                          ,FALSE AS is_cn
                          ,'' AS cc_num
                          , NULL as cc_status
                          , NULL as assurance_id
                          , (CASE WHEN a.pay_type = '3' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as dptransfer
                      FROM bill_patient_payback a,person d
                      WHERE a.pid=d.pid AND a.bpayid IS NULL
                    UNION ALL
                      SELECT 4 as cbid, NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,a.bppid AS bpdid,
                              NULL as bpayid,a.payback_date as pay_date
                              ,0 as cash
                              , (CASE WHEN e.cc_status_done = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as credit 
                              , (CASE WHEN e.cc_status_done = '2' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as debet 
                              , (CASE WHEN e.cc_status_done = '3' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as bcacard 
                              ,0 as insurance,0 as company,0 as downpayment
                              ,0 AS transfer, 0 as piutang_karyawan 
                              ,a.create_id
                              ,FALSE AS is_dp_in
                              ,TRUE AS is_dp_out
                              ,FALSE AS is_cn
                              ,e.cc_number AS cc_num
                              , e.cc_status_done
                              , e.assurance_id
                          , 0 as dptransfer
                      FROM bill_patient_payback a,person d,bill_patient_payment e
                      WHERE a.pid=d.pid
                            AND a.bpayid IS NOT NULL
                            AND a.bpayid=e.bpayid
                    UNION ALL
                      SELECT 5 as cbid,NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,e.name_real,a.cbiid AS bpdid,NULL as bpayid,a.cbidate as pay_date
                           ,(CASE WHEN a.paytype=1 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) as cash
                           ,(CASE WHEN a.paytype=4 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) as credit
                           , 0 as debet 
                           , 0 as bcacard 
                           ,0 AS transfer
                           ,0 as insurance,0 as company,0 as downpayment, 0 as piutang_karyawan 
                           ,a.create_id
                           ,FALSE AS is_dp_in
                           ,FALSE AS is_dp_out
                           ,TRUE AS is_cn
                          ,'' AS cc_num
                          , NULL as cc_status
                          , NULL as assurance_id
                          , 0 as dptransfer
                      FROM   cashbank_inout a,
                           cashbank_inoutdetail b , bill_patient c, regpatient d, person e
                      WHERE  a.cbiid=b.cbiid AND a.cbitype=5 AND b.credit>0
                           AND a.ref_id=c.bpid AND c.regpid=d.regpid AND d.pid=e.pid
                           AND a.is_closed='t'
                    UNION ALL
                                            SELECT 6 as cbid,c.no_reg,c.current_dept_nr,c.doctor_id,d.pid,CASE WHEN d.pid=0 THEN c.nama_bebas ELSE d.name_real END as name_real, b.bpid AS bpdid,NULL as bpayid,b.bill_date as pay_date
                                                     ,0 as cash
                                                     ,0 as credit
                                                     , 0 as debet 
                                                     , 0 as bcacard                                                      
                                                     ,b.total_discount as insurance
                                                     ,0 as company
                                                     ,0 as downpayment
                                                     ,0 AS transfer
                                                     ,0 as piutang_karyawan 
                                                     ,b.create_id
                                                     ,FALSE AS is_dp_in
                                                     ,FALSE AS is_dp_out
                                                     ,FALSE AS is_cn
                                                    ,'' AS cc_num
                                                    , NULL as cc_status
                                                    , NULL as assurance_id
                          , 0 as dptransfer
                      FROM  bill_patient b,regpatient c, person d
                      WHERE   c.regpid=b.regpid and d.pid=c.pid and b.total_discount > 0 
                    )a
              WHERE DATE_TRUNC('month',pay_date) between '$y-$m1-1' and '$y-$m2-1' 
                    
              ) t GROUP BY to_char(pay_date,'mm yyyy')";


        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);

		if ($rs) {
			while (!$rs->EOF) {
        if ($rs->fields['jml'] <> 0) $rs->fields['jml'] = $rs->fields['jml']/1000000;
        if ($rs->fields['jml_company'] <> 0) $rs->fields['jml_company'] = $rs->fields['jml_company']/1000000;
				$jkp_rajal[$rs->fields['bln']] = array($rs->fields['jml'], $rs->fields['jml_company']);
				$rs->moveNext();
			}
		}
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
		//$strXML = "<chart caption='Cashier Receipt' subcaption='".$rangewaktu."' xAxisName='Bulan' yAxisName='Rp. (000)' formatNumberScale='0' >";
    $strXML = "<chart caption='Transaksi Kasir' xAxisName='Bulan' yAxisName='Rp. (juta)' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0'>";

    $strXML .= "\n<categories>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
			//$strXML .= "<set label='".$this->namabulan[$bulan]."' value='".$jkp_rajal[$tgls]."' link=\\\"JavaScript:view_bulan(".$i.",".$y.");\\\" />";
      $strXML .= "<category label='{$this->namabulan[$bulan]}' />";
		}
    $strXML .= "</categories>\n";

    $strXML .= "<dataset seriesName='Cash&Transfer'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][0]}' />";
		}
    $strXML .= "</dataset>\n";

    $strXML .= "<dataset seriesName='Penjamin'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][1]}' />";
		}
    $strXML .= "</dataset>\n";



		$strXML .= "</chart>";
		return $strXML;
	} /*}}}*/



	function sub_generate_chart2($base)/*{{{*/
	{
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
		$y = $this->get_var('y',date('Y'));
		$poli = $this->get_var('poli');
		$xml_chart2 = str_replace("\\", "", $this->_get_detail_pendapatan($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart2' => $xml_chart2,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function _get_detail_pendapatan($base,$m1,$m2,$y)/*{{{*/
	{
    /***
    $strSQL = "SELECT   SUM(cash) as sum_cash ,SUM(credit) as sum_credit , SUM(debet) as sum_debet, SUM(bcacard) as sum_bcacard
                  ,SUM(insurance) as sum_insurance 
                  ,SUM(company) as sum_company ,SUM(downpayment) as sum_downpayment
                  ,SUM(transfer) as sum_transfer, SUM(piutang_karyawan) as sum_piutang_karyawan  
                  , SUM(dptransfer) as sum_dptransfer
              FROM  (SELECT *
              FROM (
                      SELECT 1 as cbid, c.no_reg,c.current_dept_nr,c.doctor_id,d.pid,
                          CASE WHEN d.pid=0 THEN c.nama_bebas ELSE d.name_real END as name_real
                          ,a.*
                          ,FALSE AS is_dp_in
                              ,FALSE AS is_dp_out
                          ,FALSE AS is_cn
                          ,(SELECT text_sum(aa.cc_number) FROM bill_patient_payment aa WHERE aa.bpid=a.bpid AND pay_type=2) AS cc_num
                          , NULL AS cc_status
                          , NULL AS assurance_id
                          , 0 as dptransfer
                      FROM  vbill_patient_payment_sum a,bill_patient b,regpatient c, person d
                      WHERE   b.bpid=a.bpid and c.regpid=b.regpid and d.pid=c.pid 
                          
                          
                          
                    UNION ALL
                      SELECT 2 as cbid, NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,bpdid,NULL as bpayid,deposit_date as pay_date                          
                          ,CASE WHEN pay_type = 1 THEN amount ELSE 0 END as cash                                                    
                                                    ,CASE WHEN pay_type = 2 AND a.cc_status = '1' THEN amount ELSE 0 END as credit
                                                    ,CASE WHEN pay_type = 2 AND a.cc_status = '2' THEN amount ELSE 0 END as debet
                                                    ,CASE WHEN pay_type = 2 AND a.cc_status = '3' THEN amount ELSE 0 END as bcacard
                          ,0 as insurance,0 as company,0 as downpayment
                          ,0 AS transfer, 0 as piutang_karyawan 
                          ,a.create_id
                          ,TRUE AS is_dp_in
                          ,FALSE AS is_dp_out
                          ,FALSE AS is_cn
                          ,a.cc_number AS cc_num
                          , a.cc_status 
                          , a.cc_id as assurance_id
                          ,CASE WHEN pay_type = 3 THEN amount ELSE 0 END as dptransfer
                      FROM bill_patient_deposit a,person d
                      WHERE a.pid=d.pid
                    UNION ALL
                      SELECT 3 as cbid, NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,a.bppid AS bpdid,
                            NULL as bpayid,a.payback_date as pay_date
                          ,(CASE WHEN a.pay_type = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as cash
                                      ,0 as credit
                                      ,0 as debet
                                      ,0 as bcacard
                          ,0 as insurance,0 as company,0 as downpayment
                          ,0 AS transfer, 0 as piutang_karyawan 
                          ,a.create_id
                          ,FALSE AS is_dp_in
                          ,TRUE AS is_dp_out
                          ,FALSE AS is_cn
                          ,'' AS cc_num
                          , NULL as cc_status
                          , NULL as assurance_id
                          , (CASE WHEN a.pay_type = '3' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as dptransfer
                      FROM bill_patient_payback a,person d
                      WHERE a.pid=d.pid AND a.bpayid IS NULL
                    UNION ALL
                      SELECT 4 as cbid, NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,a.bppid AS bpdid,
                              NULL as bpayid,a.payback_date as pay_date
                              ,0 as cash
                              , (CASE WHEN e.cc_status_done = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as credit 
                              , (CASE WHEN e.cc_status_done = '2' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as debet 
                              , (CASE WHEN e.cc_status_done = '3' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as bcacard 
                              ,0 as insurance,0 as company,0 as downpayment
                              ,0 AS transfer, 0 as piutang_karyawan 
                              ,a.create_id
                              ,FALSE AS is_dp_in
                              ,TRUE AS is_dp_out
                              ,FALSE AS is_cn
                              ,e.cc_number AS cc_num
                              , e.cc_status_done
                              , e.assurance_id
                          , 0 as dptransfer
                      FROM bill_patient_payback a,person d,bill_patient_payment e
                      WHERE a.pid=d.pid
                            AND a.bpayid IS NOT NULL
                            AND a.bpayid=e.bpayid
                    UNION ALL
                      SELECT 5 as cbid,NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,e.name_real,a.cbiid AS bpdid,NULL as bpayid,a.cbidate as pay_date
                           ,(CASE WHEN a.paytype=1 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) as cash
                           ,(CASE WHEN a.paytype=4 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) as credit
                           , 0 as debet 
                           , 0 as bcacard 
                           ,0 AS transfer
                           ,0 as insurance,0 as company,0 as downpayment, 0 as piutang_karyawan 
                           ,a.create_id
                           ,FALSE AS is_dp_in
                           ,FALSE AS is_dp_out
                           ,TRUE AS is_cn
                          ,'' AS cc_num
                          , NULL as cc_status
                          , NULL as assurance_id
                          , 0 as dptransfer
                      FROM   cashbank_inout a,
                           cashbank_inoutdetail b , bill_patient c, regpatient d, person e
                      WHERE  a.cbiid=b.cbiid AND a.cbitype=5 AND b.credit>0
                           AND a.ref_id=c.bpid AND c.regpid=d.regpid AND d.pid=e.pid
                           AND a.is_closed='t'
                    UNION ALL
                                            SELECT 6 as cbid,c.no_reg,c.current_dept_nr,c.doctor_id,d.pid,CASE WHEN d.pid=0 THEN c.nama_bebas ELSE d.name_real END as name_real, b.bpid AS bpdid,NULL as bpayid,b.bill_date as pay_date
                                                     ,0 as cash
                                                     ,0 as credit
                                                     , 0 as debet 
                                                     , 0 as bcacard                                                      
                                                     ,b.total_discount as insurance
                                                     ,0 as company
                                                     ,0 as downpayment
                                                     ,0 AS transfer
                                                     ,0 as piutang_karyawan 
                                                     ,b.create_id
                                                     ,FALSE AS is_dp_in
                                                     ,FALSE AS is_dp_out
                                                     ,FALSE AS is_cn
                                                    ,'' AS cc_num
                                                    , NULL as cc_status
                                                    , NULL as assurance_id
                          , 0 as dptransfer
                      FROM  bill_patient b,regpatient c, person d
                      WHERE   c.regpid=b.regpid and d.pid=c.pid and b.total_discount > 0 
                    )a
              WHERE DATE_TRUNC('month',pay_date) between '$y-$m1-1' and '$y-$m2-1' 
                    
              ) t";
    **/

    $strSQL = "SELECT   
      SUM(cash) as sum_cash ,SUM(credit) as sum_credit , SUM(debet) as sum_debet, SUM(bcacard) as sum_bcacard
                  ,SUM(insurance) as sum_insurance 
                  ,SUM(company) as sum_company ,SUM(downpayment) as sum_downpayment
                  ,SUM(transfer) as sum_transfer, SUM(piutang_karyawan) as sum_piutang_karyawan  
                  , SUM(dptransfer) as sum_dptransfer
                  ,SUM(cash+credit+debet+bcacard+downpayment+transfer+piutang_karyawan+dptransfer) AS jml
                  ,SUM(insurance+company) AS jml_company
                  ,to_char(pay_date,'mm yyyy') AS bln
              FROM  (SELECT *
              FROM (
                      SELECT 1 as cbid, c.no_reg,c.current_dept_nr,c.doctor_id,d.pid,
                          CASE WHEN d.pid=0 THEN c.nama_bebas ELSE d.name_real END as name_real
                          ,a.*
                          ,FALSE AS is_dp_in
                              ,FALSE AS is_dp_out
                          ,FALSE AS is_cn
                          ,(SELECT text_sum(aa.cc_number) FROM bill_patient_payment aa WHERE aa.bpid=a.bpid AND pay_type=2) AS cc_num
                          , NULL AS cc_status
                          , NULL AS assurance_id
                          , 0 as dptransfer
                      FROM  vbill_patient_payment_sum a,bill_patient b,regpatient c, person d
                      WHERE   b.bpid=a.bpid and c.regpid=b.regpid and d.pid=c.pid 
                          
                          
                          
                    UNION ALL
                      SELECT 2 as cbid, NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,bpdid,NULL as bpayid,deposit_date as pay_date                          
                          ,CASE WHEN pay_type = 1 THEN amount ELSE 0 END as cash                                                    
                                                    ,CASE WHEN pay_type = 2 AND a.cc_status = '1' THEN amount ELSE 0 END as credit
                                                    ,CASE WHEN pay_type = 2 AND a.cc_status = '2' THEN amount ELSE 0 END as debet
                                                    ,CASE WHEN pay_type = 2 AND a.cc_status = '3' THEN amount ELSE 0 END as bcacard
                          ,0 as insurance,0 as company,0 as downpayment
                          ,0 AS transfer, 0 as piutang_karyawan 
                          ,a.create_id
                          ,TRUE AS is_dp_in
                          ,FALSE AS is_dp_out
                          ,FALSE AS is_cn
                          ,a.cc_number AS cc_num
                          , a.cc_status 
                          , a.cc_id as assurance_id
                          ,CASE WHEN pay_type = 3 THEN amount ELSE 0 END as dptransfer
                      FROM bill_patient_deposit a,person d
                      WHERE a.pid=d.pid
                    UNION ALL
                      SELECT 3 as cbid, NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,a.bppid AS bpdid,
                            NULL as bpayid,a.payback_date as pay_date
                          ,(CASE WHEN a.pay_type = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as cash
                                      ,0 as credit
                                      ,0 as debet
                                      ,0 as bcacard
                          ,0 as insurance,0 as company,0 as downpayment
                          ,0 AS transfer, 0 as piutang_karyawan 
                          ,a.create_id
                          ,FALSE AS is_dp_in
                          ,TRUE AS is_dp_out
                          ,FALSE AS is_cn
                          ,'' AS cc_num
                          , NULL as cc_status
                          , NULL as assurance_id
                          , (CASE WHEN a.pay_type = '3' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as dptransfer
                      FROM bill_patient_payback a,person d
                      WHERE a.pid=d.pid AND a.bpayid IS NULL
                    UNION ALL
                      SELECT 4 as cbid, NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,a.bppid AS bpdid,
                              NULL as bpayid,a.payback_date as pay_date
                              ,0 as cash
                              , (CASE WHEN e.cc_status_done = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as credit 
                              , (CASE WHEN e.cc_status_done = '2' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as debet 
                              , (CASE WHEN e.cc_status_done = '3' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as bcacard 
                              ,0 as insurance,0 as company,0 as downpayment
                              ,0 AS transfer, 0 as piutang_karyawan 
                              ,a.create_id
                              ,FALSE AS is_dp_in
                              ,TRUE AS is_dp_out
                              ,FALSE AS is_cn
                              ,e.cc_number AS cc_num
                              , e.cc_status_done
                              , e.assurance_id
                          , 0 as dptransfer
                      FROM bill_patient_payback a,person d,bill_patient_payment e
                      WHERE a.pid=d.pid
                            AND a.bpayid IS NOT NULL
                            AND a.bpayid=e.bpayid
                    UNION ALL
                      SELECT 5 as cbid,NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,e.name_real,a.cbiid AS bpdid,NULL as bpayid,a.cbidate as pay_date
                           ,(CASE WHEN a.paytype=1 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) as cash
                           ,(CASE WHEN a.paytype=4 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) as credit
                           , 0 as debet 
                           , 0 as bcacard 
                           ,0 AS transfer
                           ,0 as insurance,0 as company,0 as downpayment, 0 as piutang_karyawan 
                           ,a.create_id
                           ,FALSE AS is_dp_in
                           ,FALSE AS is_dp_out
                           ,TRUE AS is_cn
                          ,'' AS cc_num
                          , NULL as cc_status
                          , NULL as assurance_id
                          , 0 as dptransfer
                      FROM   cashbank_inout a,
                           cashbank_inoutdetail b , bill_patient c, regpatient d, person e
                      WHERE  a.cbiid=b.cbiid AND a.cbitype=5 AND b.credit>0
                           AND a.ref_id=c.bpid AND c.regpid=d.regpid AND d.pid=e.pid
                           AND a.is_closed='t'
                    UNION ALL
                                            SELECT 6 as cbid,c.no_reg,c.current_dept_nr,c.doctor_id,d.pid,CASE WHEN d.pid=0 THEN c.nama_bebas ELSE d.name_real END as name_real, b.bpid AS bpdid,NULL as bpayid,b.bill_date as pay_date
                                                     ,0 as cash
                                                     ,0 as credit
                                                     , 0 as debet 
                                                     , 0 as bcacard                                                      
                                                     ,b.total_discount as insurance
                                                     ,0 as company
                                                     ,0 as downpayment
                                                     ,0 AS transfer
                                                     ,0 as piutang_karyawan 
                                                     ,b.create_id
                                                     ,FALSE AS is_dp_in
                                                     ,FALSE AS is_dp_out
                                                     ,FALSE AS is_cn
                                                    ,'' AS cc_num
                                                    , NULL as cc_status
                                                    , NULL as assurance_id
                          , 0 as dptransfer
                      FROM  bill_patient b,regpatient c, person d
                      WHERE   c.regpid=b.regpid and d.pid=c.pid and b.total_discount > 0 
                    )a
              WHERE DATE_TRUNC('month',pay_date) between '$y-$m1-1' and '$y-$m2-1' 
                    
              ) t GROUP BY to_char(pay_date,'mm yyyy')";

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);

		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		$strXML = "<chart caption='Detail Transaksi Kasir' subcaption='".$rangewaktu." Rp. (juta)' formatNumberScale='0' manageLabelOverflow='1' decimals='0' useEllipsesWhenOverflow='1' showZeroPies='0'>";

    $data = array();
    if ($rs)
	  while (!$rs->EOF) {
        foreach ($rs->fields as $k=>$v)
        {
          if ($v<>0) $rs->fields[$k] = $v/1000000;
        }
        $data['Cash'] += $rs->fields['sum_cash'];
        $data['Transfer'] += $rs->fields['sum_transfer'];
        $data['CreditCard'] += $rs->fields['sum_credit'];
        $data['DebetCard'] += $rs->fields['sum_debet'];
        $data['BCACard'] += $rs->fields['sum_bcacard'];
        $data['(Karyawan)'] += $rs->fields['sum_piutang_karyawan'];
        $data['(Asuransi)'] += ($rs->fields['sum_insurance']+$rs->fields['sum_company']);
        /*
     $strXML .= "
       <set label='Cash' value='".($rs->fields['sum_cash'])."' /> <set label='Transfer' value='".($rs->fields['sum_transfer'])."' /> <set label='CreditCard' value='".($rs->fields['sum_credit'])."' /> <set label='DebetCard' value='{$rs->fields['sum_debet']}' /> <set label='BCACard' value='{$rs->fields['sum_bcacard']}' /> <set label='(Karyawan)' value='{$rs->fields['sum_piutang_karyawan']}' /> <set label='(Asuransi)' value='".($rs->fields['sum_insurance']+$rs->fields['sum_company'])."' />";
       */
        $rs->moveNext();
		}

    foreach ($data as $k=>$v)
    {
     $strXML .= "<set label='$k' value='$v' />";
    }
		$strXML .= "</chart>";
		return $strXML;
	}/*}}}*/

	

	function sub_generate_chart3($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart3 = str_replace("\\", "", $this->_get_pendapatan_bphid($base,$m1,$m2,$y,$poli));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart3' => $xml_chart3,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
	
	function _get_pendapatan_bphid($base,$m1,$m2,$y,$poli)/*{{{*/
	{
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
	}/*}}}*/
	

	function sub_generate_chart1_biaya($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart1 = str_replace("\\", "", $this->_get_total_pendapatan_biaya($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart1' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function _get_total_pendapatan_biaya($base,$m1,$m2,$y)/*{{{*/
	{
    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
		if ($rs) {
			while (!$rs->EOF) {
        if ($rs->fields['pendapatan'] <> 0) $rs->fields['pendapatan'] = $rs->fields['pendapatan']/1000000;
        if ($rs->fields['pendapatan0'] <> 0) $rs->fields['pendapatan0'] = $rs->fields['pendapatan0']/1000000;
        if ($rs->fields['biaya'] <> 0) $rs->fields['biaya'] = $rs->fields['biaya']/1000000;
        if ($rs->fields['biaya0'] <> 0) $rs->fields['biaya0'] = $rs->fields['biaya0']/1000000;
				//$jkp_rajal[$rs->fields['bln']] = array($rs->fields['pendapatan'], $rs->fields['biaya'], $rs->fields['pendapatan0'], $rs->fields['biaya0']);
				$jkp_rajal[$rs->fields['bln']][0] += $rs->fields['pendapatan'];
        $jkp_rajal[$rs->fields['bln']][1] += $rs->fields['biaya'];
        $jkp_rajal[$rs->fields['bln']][2] += $rs->fields['pendapatan0'];
        $jkp_rajal[$rs->fields['bln']][3] += $rs->fields['biaya0'];
				$rs->moveNext();
			}
		}
    //print_r($jkp_rajal);

		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
		//$strXML = "<chart caption='Cashier Receipt' subcaption='".$rangewaktu."' xAxisName='Bulan' yAxisName='Rp. (000)' formatNumberScale='0' >";
    $strXML = "<chart caption='Total Sales' xAxisName='Bulan' yAxisName='Rp. (juta)' showValues='0' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0'>";

    $strXML .= "\n<categories>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
			//$strXML .= "<set label='".$this->namabulan[$bulan]."' value='".$jkp_rajal[$tgls]."' link=\\\"JavaScript:view_bulan(".$i.",".$y.");\\\" />";
      $strXML .= "<category label='{$this->namabulan[$bulan]}' />";
		}
    $strXML .= "</categories>\n";

    $strXML .= "<dataset seriesName='$y'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][0]}' />";
		}
    $strXML .= "</dataset>\n";

    $strXML .= "<dataset seriesName='$y0' renderAs='Line'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y0;
      $strXML .= "<set value='{$jkp_rajal[$tgls][2]}' />";
		}
    $strXML .= "</dataset>\n";



		$strXML .= "</chart>";
		return $strXML;
	} /*}}}*/

	function sub_generate_chart2_sales($base)/*{{{*/
	{
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
		$y = $this->get_var('y',date('Y'));
		$poli = $this->get_var('poli');
		$xml_chart2 = str_replace("\\", "", $this->_get_sales($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart2' => $xml_chart2,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function _get_sales($base,$m1,$m2,$y)/*{{{*/
	{
    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $bphid_gabung = $this->_get_config_bphid_gabung_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
     
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		$strXML = "<chart caption='Sales by Category' subcaption='".$rangewaktu." Rp. (Juta)' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' showZeroPies='0'>";

      $data = array();
	    if ($rs) {
        while (!$rs->EOF)
        {
          $blns = explode(' ',$rs->fields['bln']);
          if ($blns[1] != $y)
          {
            //echo "skip ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
            $rs->moveNext();
            continue;
          }

          foreach ($rs->fields as $k=>$v)
          {
            if ($v<>0) $rs->fields[$k] = $v/1000000;
          }
            //echo "go ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
          $nama = $rs->fields['hdrname'];
          if ($bphid_gabung['bphid'][$rs->fields['hdrname']] != '')
          {
            $nama = $bphid_gabung['bphid'][$rs->fields['hdrname']];
          }
          $data[$nama] += $rs->fields['pendapatan'];
          $rs->moveNext();
        }
		}

      foreach ($data as $k=>$v)
      {

          $strXML .= "<set label='".str_replace(array('Biaya ','Pemakaian ','Administrasi '),array('','','Adm. '),$k)."' value='".$v."' />";
      }

		$strXML .= "</chart>";
		return $strXML;
	}/*}}}*/

	function sub_generate_chart3_obat($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart1 = str_replace("\\", "", $this->_get_total_obat($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart3' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function _get_total_obat($base,$m1,$m2,$y)/*{{{*/
	{
    //cari hdrname obat*pemaiakan obat di ruangan
    $sql = "SELECT hdrname FROM bill_patient_header WHERE bphid IN (16,40)";
    $rsc = $base->dbquery($sql);
    $hdrs = array();
    while (!$rsc->EOF)
    {
      $hdrs[$rsc->fields['hdrname']] = $rsc->fields['hdrname'];
      $rsc->moveNext();
    }

    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
		if ($rs) {
			while (!$rs->EOF) {
       $blns = explode(' ',$rs->fields['bln']);
       if (($hdrs[$rs->fields['hdrname']] == $rs->fields['hdrname']) && ($blns[1]=="$y"))
       {
        if ($rs->fields['pendapatan'] <> 0) $rs->fields['pendapatan'] = $rs->fields['pendapatan']/1000000;
        if ($rs->fields['pendapatan0'] <> 0) $rs->fields['pendapatan0'] = $rs->fields['pendapatan0']/1000000;
        if ($rs->fields['biaya'] <> 0) $rs->fields['biaya'] = $rs->fields['biaya']/1000000;
        if ($rs->fields['biaya0'] <> 0) $rs->fields['biaya0'] = $rs->fields['biaya0']/1000000;
				//$jkp_rajal[$rs->fields['bln']] = array($rs->fields['pendapatan'], $rs->fields['biaya'], $rs->fields['pendapatan0'], $rs->fields['biaya0']);
				$jkp_rajal[$rs->fields['bln']][0] += $rs->fields['pendapatan'];
        $jkp_rajal[$rs->fields['bln']][1] += $rs->fields['biaya'];
        $jkp_rajal[$rs->fields['bln']][2] += $rs->fields['pendapatan0'];
        $jkp_rajal[$rs->fields['bln']][3] += $rs->fields['biaya0'];
       }
			 $rs->moveNext();
			}
		}
    //print_r($jkp_rajal);

		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
    $strXML = "<chart caption='Sales Obat vs COGS' xAxisName='Bulan (".$y.")' yAxisName='Rp. (juta)' showValues='0' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0'>";

    $strXML .= "\n<categories>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<category label='{$this->namabulan[$bulan]}' />";
		}
    $strXML .= "</categories>\n";

    $strXML .= "<dataset seriesName='Sales'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][0]}' />";
		}
    $strXML .= "</dataset>\n";

    $strXML .= "<dataset seriesName='COGS' renderAs='Line'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][1]}' />";
		}
    $strXML .= "</dataset>\n";



		$strXML .= "</chart>";
		return $strXML;
	} /*}}}*/

	function sub_generate_chart_margin_obat($base)/*{{{*/
	{
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
		$y = $this->get_var('y',date('Y'));
		$poli = $this->get_var('poli');
    // AO-247705-TC107240-_WebShell_High__SI_Management[AI] START
    if ($this->get_var('image','','string') == 'yes')
    {
      $maintpl = $base->_get_tpl('dash_widget.html');
      $tpl = $base->_get_tpl('dash_grafik_pendapatan_iframe_pie.html');

      $tpl->assign(array(
      'URL'    => '?mod=dash_grafik_pendapatan&cmd=generate_chart_margin_obat&image=pie_data',
      'm1'     => $m1,
      'm2'     => $m2,
      'y'      => $y,
      'poli'   => '',
      ));

      $maintpl->assign(array(
        'top' => '',
        'low' => '',
      ));

      $maintpl->Assign('mid',$tpl,'template');
      $maintpl->echoParsedPage();exit;
    }
    elseif ($this->get_var('image','','string') == 'pie_data')
    {
      $xml_chart2 = str_replace("\\", "", $this->_get_margin_obat($base,$m1,$m2,$y));
      $dtJSON[] = array('status'=>'1','myvalue'=>$this->myvalue[1], 'mypersen'=>$this->myvalue[0]);
      $dtJSON[] = array(
      'chart0' => $xml_chart2,
      );
      die(json_encode($dtJSON));
    }
    // AO-247705-TC107240-_WebShell_High__SI_Management[AI] END
    elseif ($this->get_var('image') == 'iframe_data')
    {
		  $xml_chart2 = str_replace("\\", "", $this->_get_margin_obat_widget($base,$m1,$m2,$y));
      $dtJSON[] = array('status'=>'1','myvalue'=>$this->myvalue[1], 'mypersen'=>$this->myvalue[0]);
          $dtJSON[] = array(
      'chart0' => $xml_chart2,
      );
        die(json_encode($dtJSON));
    }
    elseif ($this->get_var('image') == 'iframe')
    {
      $maintpl = $base->_get_tpl('dash_widget.html');
      $tpl = $base->_get_tpl('dash_grafik_pendapatan_iframe.html');
      $dp = new DateParse();
      $m1 = $this->get_var('m1',date('m'));
      $m2 = $this->get_var('m2',date('m'));
      $y  = $this->get_var('y',date('Y'));
      
      $tpl->assign(array(
      'URL'		 => '?mod=dash_grafik_pendapatan&cmd=generate_chart_margin_obat&image=iframe_data',
      'm1'		 => $m1,
      'm2'		 => $m2,
      'y'			 => $y,
      ));

      $maintpl->assign(array(
        'top' => '',
        'low'=>  '',
      ));

      $maintpl->Assign('mid',$tpl,'template');
      $maintpl->echoParsedPage();exit;
    }
    else
    {
		  $xml_chart2 = str_replace("\\", "", $this->_get_margin_obat_widget($base,$m1,$m2,$y));
      $dtJSON[] = array('status'=>'1','myvalue'=>$this->myvalue[1], 'mypersen'=>$this->myvalue[0]);
          $dtJSON[] = array(
      'chart0' => $xml_chart2,
      );
        die(json_encode($dtJSON));
    }
	}/*}}}*/

	function _get_margin_obat($base,$m1,$m2,$y)/*{{{*/
	{
    //cari hdrname obat*pemaiakan obat di ruangan
    $sql = "SELECT hdrname FROM bill_patient_header WHERE bphid IN (16,40)";
    $rsc = $base->dbquery($sql);
    $hdrs = array();
    while (!$rsc->EOF)
    {
      $hdrs[$rsc->fields['hdrname']] = $rsc->fields['hdrname'];
      $rsc->moveNext();
    }

    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
     
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		$strXML = "<chart caption='Margin Obat' subcaption='".$rangewaktu." Rp. (Juta)' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' showZeroPies='0'>";

      $data = array();
	    if ($rs) {
        while (!$rs->EOF)
        {
          $blns = explode(' ',$rs->fields['bln']);
          if (($blns[1] != $y) || ($hdrs[$rs->fields['hdrname']] != $rs->fields['hdrname']))
          {
            //echo "skip ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
            $rs->moveNext();
            continue;
          }

          foreach ($rs->fields as $k=>$v)
          {
            if ($v<>0) $rs->fields[$k] = $v/1000000;
          }
            //echo "go ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
          $data['pendapatan'] += $rs->fields['pendapatan'];
          $data['biaya'] += $rs->fields['biaya'];
          $rs->moveNext();
        }
		}

    $strXML .= "<set label='COGS' value='".$data['biaya']."' />";
    $strXML .= "<set label='Margin' value='".($data['pendapatan']-$data['biaya'])."' />";

		$strXML .= "</chart>";
    //
    if ($data['pendapatan'] <> 0)
      $this->myvalue = array(round((($data['pendapatan']-$data['biaya']) / $data['pendapatan']) * 100), ($data['pendapatan']-$data['biaya']));
    else
      $this->myvalue = array(0, ($data['pendapatan']-$data['biaya']));
		return $strXML;
	}/*}}}*/

	function _get_margin_obat_widget($base,$m1,$m2,$y)/*{{{*/
	{
    //cari hdrname obat*pemaiakan obat di ruangan
    $sql = "SELECT hdrname FROM bill_patient_header WHERE bphid IN (16,40)";
    $rsc = $base->dbquery($sql);
    $hdrs = array();
    while (!$rsc->EOF)
    {
      $hdrs[$rsc->fields['hdrname']] = $rsc->fields['hdrname'];
      $rsc->moveNext();
    }

    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
     
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		//$strXML = "<chart caption='Margin Obat' subcaption='".$rangewaktu." Rp. (Juta)' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' showZeroPies='0'>";
    $mym1 = str_pad($m1, 2, "0", STR_PAD_LEFT);
    $mym2 = str_pad($m2, 2, "0", STR_PAD_LEFT);
    $strXML = str_replace('"',"'",'<chart caption="Margin Obat" subcaption="'."{$this->namabulan[$mym1]}-{$this->namabulan[$mym2]} $y".'" manageResize="1" palette="3" bgColor="FFFFFF" bgAlpha="0" showBorder="0" lowerLimit="0" upperLimit="100" lowerLimitDisplay="Low" upperLimitDisplay="High" numberSuffix="%" majorTMHeight="4" minorTMNumber="5" useSameFillColor="0" showTickValues="1" decimals="0" chartLeftMargin="30" chartBottomMargin="30" thmBulbRadius="20" showToolTip="1" chartTopMargin="10">');

      $data = array();
	    if ($rs) {
        while (!$rs->EOF)
        {
          $blns = explode(' ',$rs->fields['bln']);
          if (($blns[1] != $y) || ($hdrs[$rs->fields['hdrname']] != $rs->fields['hdrname']))
          {
            //echo "skip ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
            $rs->moveNext();
            continue;
          }

          foreach ($rs->fields as $k=>$v)
          {
            if ($v<>0) $rs->fields[$k] = $v/1000000;
          }
            //echo "go ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
          $data['pendapatan'] += $rs->fields['pendapatan'];
          $data['biaya'] += $rs->fields['biaya'];
          $rs->moveNext();
        }
		}

    //$strXML .= "<set label='COGS' value='".$data['biaya']."' />";
    //$strXML .= "<set label='Margin' value='".($data['pendapatan']-$data['biaya'])."' />";
    //
    if ($data['pendapatan'] <> 0)
      $this->myvalue = array(round((($data['pendapatan']-$data['biaya']) / $data['pendapatan']) * 100), ($data['pendapatan']-$data['biaya']));
    else
      $this->myvalue = array(0, ($data['pendapatan']-$data['biaya']));

    //print_r($this->myvalue);print_r($data);exit;

    $strXML .= "<value>{$this->myvalue[0]}</value>";

    if ($this->myvalue[1] <= 1)
      $nilai = $this->format_money($base,$this->myvalue[1]*1000000,0);
    else
      $nilai = $this->format_money($base,$this->myvalue[1],0) . ' juta';
    $strXML .= "<annotations> <annotationGroup id='Grp1'> <annotation align='center' fontColor='639ACE' type='text' x='45' y='227' label=' (Rp. {$nilai})' /> </annotationGroup> </annotations>";

		$strXML .= "</chart>";


		return $strXML;
	}/*}}}*/


	function sub_generate_chart_tindakan($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart1 = str_replace("\\", "", $this->_get_tindakan($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart0' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function _get_tindakan($base,$m1,$m2,$y)/*{{{*/
	{
    //cari hdrname tindakan
    $sql = "SELECT hdrname FROM bill_patient_header WHERE bphid IN (3)";
    $rsc = $base->dbquery($sql);
    $hdrs = array();
    while (!$rsc->EOF)
    {
      $hdrs[$rsc->fields['hdrname']] = $rsc->fields['hdrname'];
      $rsc->moveNext();
    }

    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
		if ($rs) {
			while (!$rs->EOF) {
       $blns = explode(' ',$rs->fields['bln']);
       if (($hdrs[$rs->fields['hdrname']] == $rs->fields['hdrname']) && ($blns[1]=="$y"))
       {
        if ($rs->fields['pendapatan'] <> 0) $rs->fields['pendapatan'] = $rs->fields['pendapatan']/1000000;
        if ($rs->fields['pendapatan0'] <> 0) $rs->fields['pendapatan0'] = $rs->fields['pendapatan0']/1000000;
        if ($rs->fields['biaya'] <> 0) $rs->fields['biaya'] = $rs->fields['biaya']/1000000;
        if ($rs->fields['biaya0'] <> 0) $rs->fields['biaya0'] = $rs->fields['biaya0']/1000000;
				//$jkp_rajal[$rs->fields['bln']] = array($rs->fields['pendapatan'], $rs->fields['biaya'], $rs->fields['pendapatan0'], $rs->fields['biaya0']);
				$jkp_rajal[$rs->fields['bln']][0] += $rs->fields['pendapatan'];
        $jkp_rajal[$rs->fields['bln']][1] += $rs->fields['biaya'];
        $jkp_rajal[$rs->fields['bln']][2] += $rs->fields['pendapatan0'];
        $jkp_rajal[$rs->fields['bln']][3] += $rs->fields['biaya0'];
       }
			 $rs->moveNext();
			}
		}
    //print_r($jkp_rajal);

		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
    $strXML = "<chart caption='Tindakan vs Jasa Dokter' xAxisName='Bulan (".$y.")' yAxisName='Rp. (juta)' showValues='0' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0'>";

    $strXML .= "\n<categories>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<category label='{$this->namabulan[$bulan]}' />";
		}
    $strXML .= "</categories>\n";

    $strXML .= "<dataset seriesName='Sales'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][0]}' />";
		}
    $strXML .= "</dataset>\n";

    $strXML .= "<dataset seriesName='Jasa Dokter' renderAs='Line'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][1]}' />";
		}
    $strXML .= "</dataset>\n";



		$strXML .= "</chart>";
		return $strXML;
	} /*}}}*/

	function sub_generate_chart_margin_tindakan($base)/*{{{*/
	{
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
		$y = $this->get_var('y',date('Y'));
		$poli = $this->get_var('poli');

    if ($this->get_var('image') == 'iframe')
    {
      $maintpl = $base->_get_tpl('dash_widget.html');
      $tpl = $base->_get_tpl('dash_grafik_pendapatan_iframe.html');
      $dp = new DateParse();
      $m1 = $this->get_var('m1',date('m'));
      $m2 = $this->get_var('m2',date('m'));
      $y  = $this->get_var('y',date('Y'));
      
      $tpl->assign(array(
      'URL'		 => '?mod=dash_grafik_pendapatan&cmd=generate_chart_margin_tindakan&image=iframe_data',
      'm1'		 => $m1,
      'm2'		 => $m2,
      'y'			 => $y,
      ));

      $maintpl->assign(array(
        'top' => '',
        'low'=>  '',
      ));

      $maintpl->Assign('mid',$tpl,'template');
      $maintpl->echoParsedPage();exit;

    }
    elseif ($this->get_var('image') == 'iframe_data')
    {
      $xml_chart2 = str_replace("\\", "", $this->_get_margin_tindakan($base,$m1,$m2,$y));
      $dtJSON[] = array('status'=>'1','myvalue'=>$this->myvalue[1], 'mypersen'=>$this->myvalue[0]);
      $dtJSON[] = array(
      'chart0' => $xml_chart2,
      );
      die(json_encode($dtJSON));
    }
	}/*}}}*/

	function _get_margin_tindakan($base,$m1,$m2,$y)/*{{{*/
	{
    //cari hdrname tindakan
    $sql = "SELECT hdrname FROM bill_patient_header WHERE bphid IN (3)";
    $rsc = $base->dbquery($sql);
    $hdrs = array();
    while (!$rsc->EOF)
    {
      $hdrs[$rsc->fields['hdrname']] = $rsc->fields['hdrname'];
      $rsc->moveNext();
    }

    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
     
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		//$strXML = "<chart caption='Margin Tindakan' subcaption='".$rangewaktu." Rp. (Juta)' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' showZeroPies='0'>";
    $mym1 = str_pad($m1, 2, "0", STR_PAD_LEFT);
    $mym2 = str_pad($m2, 2, "0", STR_PAD_LEFT);
    $strXML = str_replace('"',"'",'<chart caption="Margin Tindakan" subcaption="'."{$this->namabulan[$mym1]}-{$this->namabulan[$mym2]} $y".'" manageResize="1" palette="3" bgColor="FFFFFF" bgAlpha="0" showBorder="0" lowerLimit="0" upperLimit="100" lowerLimitDisplay="Low" upperLimitDisplay="High" numberSuffix="%" majorTMHeight="4" minorTMNumber="5" useSameFillColor="0" showTickValues="1" decimals="0" chartLeftMargin="30" chartBottomMargin="30" thmBulbRadius="20" showToolTip="1" chartTopMargin="10">');

      $data = array();
	    if ($rs) {
        while (!$rs->EOF)
        {
          $blns = explode(' ',$rs->fields['bln']);
          if (($blns[1] != $y) || ($hdrs[$rs->fields['hdrname']] != $rs->fields['hdrname']))
          {
            //echo "skip ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
            $rs->moveNext();
            continue;
          }

          foreach ($rs->fields as $k=>$v)
          {
            if ($v<>0) $rs->fields[$k] = $v/1000000;
          }
            //echo "go ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
          $data['pendapatan'] += $rs->fields['pendapatan'];
          $data['biaya'] += $rs->fields['biaya'];
          $rs->moveNext();
        }
		}

    //$strXML .= "<set label='Jasa Dokter' value='".$data['biaya']."' />";
    //$strXML .= "<set label='Margin' value='".($data['pendapatan']-$data['biaya'])."' />";

    if ($data['pendapatan'] <> 0)
      $this->myvalue = array(round((($data['pendapatan']-$data['biaya']) / $data['pendapatan']) * 100), ($data['pendapatan']-$data['biaya']));
    else
      $this->myvalue = array(0, ($data['pendapatan']-$data['biaya']));

    //print_r($this->myvalue);print_r($data);exit;

    $strXML .= "<value>{$this->myvalue[0]}</value>";

    if ($this->myvalue[1] <= 1)
      $nilai = $this->format_money($base,$this->myvalue[1]*1000000,0);
    else
      $nilai = $this->format_money($base,$this->myvalue[1],0) . ' juta';
    $strXML .= "<annotations> <annotationGroup id='Grp1'> <annotation align='center' fontColor='639ACE' type='text' x='45' y='227' label=' (Rp. {$nilai})' /> </annotationGroup> </annotations>";

		$strXML .= "</chart>";

		return $strXML;
	}/*}}}*/


	function sub_generate_chart_operasi($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart1 = str_replace("\\", "", $this->_get_operasi($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart0' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function _get_operasi($base,$m1,$m2,$y)/*{{{*/
	{
    //cari hdrname tindakan
    $sql = "SELECT hdrname FROM bill_patient_header WHERE bphid IN (10)";
    $rsc = $base->dbquery($sql);
    $hdrs = array();
    while (!$rsc->EOF)
    {
      $hdrs[$rsc->fields['hdrname']] = $rsc->fields['hdrname'];
      $rsc->moveNext();
    }

    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
		if ($rs) {
			while (!$rs->EOF) {
       $blns = explode(' ',$rs->fields['bln']);
       if (($hdrs[$rs->fields['hdrname']] == $rs->fields['hdrname']) && ($blns[1]=="$y"))
       {
        if ($rs->fields['pendapatan'] <> 0) $rs->fields['pendapatan'] = $rs->fields['pendapatan']/1000000;
        if ($rs->fields['pendapatan0'] <> 0) $rs->fields['pendapatan0'] = $rs->fields['pendapatan0']/1000000;
        if ($rs->fields['biaya'] <> 0) $rs->fields['biaya'] = $rs->fields['biaya']/1000000;
        if ($rs->fields['biaya0'] <> 0) $rs->fields['biaya0'] = $rs->fields['biaya0']/1000000;
				//$jkp_rajal[$rs->fields['bln']] = array($rs->fields['pendapatan'], $rs->fields['biaya'], $rs->fields['pendapatan0'], $rs->fields['biaya0']);
				$jkp_rajal[$rs->fields['bln']][0] += $rs->fields['pendapatan'];
        $jkp_rajal[$rs->fields['bln']][1] += $rs->fields['biaya'];
        $jkp_rajal[$rs->fields['bln']][2] += $rs->fields['pendapatan0'];
        $jkp_rajal[$rs->fields['bln']][3] += $rs->fields['biaya0'];
       }
			 $rs->moveNext();
			}
		}
    //print_r($jkp_rajal);

		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
    $strXML = "<chart caption='Operasi vs Jasa Dokter' xAxisName='Bulan (".$y.")' yAxisName='Rp. (juta)' showValues='0' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0'>";

    $strXML .= "\n<categories>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<category label='{$this->namabulan[$bulan]}' />";
		}
    $strXML .= "</categories>\n";

    $strXML .= "<dataset seriesName='Sales'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][0]}' />";
		}
    $strXML .= "</dataset>\n";

    $strXML .= "<dataset seriesName='Jasa Dokter' renderAs='Line'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][1]}' />";
		}
    $strXML .= "</dataset>\n";



		$strXML .= "</chart>";
		return $strXML;
	} /*}}}*/


	function sub_generate_chart_margin_operasi($base)/*{{{*/
	{
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
		$y = $this->get_var('y',date('Y'));
		$poli = $this->get_var('poli');

    // AO-247705-TC107240-_WebShell_High__SI_Management[AI] START
    if ($this->get_var('image','','string') == 'yes')
    {
      $maintpl = $base->_get_tpl('dash_widget.html');
      $tpl = $base->_get_tpl('dash_grafik_pendapatan_iframe_pie.html');

      $tpl->assign(array(
      'URL'    => '?mod=dash_grafik_pendapatan&cmd=generate_chart_margin_operasi&image=pie_data',
      'm1'     => $m1,
      'm2'     => $m2,
      'y'      => $y,
      'poli'   => '',
      ));

      $maintpl->assign(array(
        'top' => '',
        'low' => '',
      ));

      $maintpl->Assign('mid',$tpl,'template');
      $maintpl->echoParsedPage();exit;
    }
    elseif ($this->get_var('image','','string') == 'pie_data')
    {
      $xml_chart2 = str_replace("\\", "", $this->_get_margin_operasi($base,$m1,$m2,$y,true));
      $dtJSON[] = array('status'=>'1','myvalue'=>$this->myvalue[1], 'mypersen'=>$this->myvalue[0]);
      $dtJSON[] = array(
      'chart0' => $xml_chart2,
      );
      die(json_encode($dtJSON));
    }
    // AO-247705-TC107240-_WebShell_High__SI_Management[AI] END
    elseif ($this->get_var('image') == 'iframe')
    {
      $maintpl = $base->_get_tpl('dash_widget.html');
      $tpl = $base->_get_tpl('dash_grafik_pendapatan_iframe.html');
      $dp = new DateParse();
      $m1 = $this->get_var('m1',date('m'));
      $m2 = $this->get_var('m2',date('m'));
      $y  = $this->get_var('y',date('Y'));
      
      $tpl->assign(array(
      'URL'		 => '?mod=dash_grafik_pendapatan&cmd=generate_chart_margin_operasi&image=iframe_data',
      'm1'		 => $m1,
      'm2'		 => $m2,
      'y'			 => $y,
      ));

      $maintpl->assign(array(
        'top' => '',
        'low'=>  '',
      ));

      $maintpl->Assign('mid',$tpl,'template');
      $maintpl->echoParsedPage();exit;

    }
    elseif ($this->get_var('image') == 'iframe_data')
    {
      $xml_chart2 = str_replace("\\", "", $this->_get_margin_operasi($base,$m1,$m2,$y));
      $dtJSON[] = array('status'=>'1','myvalue'=>$this->myvalue[1], 'mypersen'=>$this->myvalue[0]);
      $dtJSON[] = array(
      'chart0' => $xml_chart2,
      );
      die(json_encode($dtJSON));
    }
	}/*}}}*/

	// AO-247705-TC107240-_WebShell_High__SI_Management[AI] START
	function _get_margin_operasi($base,$m1,$m2,$y,$as_pie=false)/*{{{*/
	// AO-247705-TC107240-_WebShell_High__SI_Management[AI] END
	{
    //cari hdrname tindakan
    $sql = "SELECT hdrname FROM bill_patient_header WHERE bphid IN (10)";
    $rsc = $base->dbquery($sql);
    $hdrs = array();
    while (!$rsc->EOF)
    {
      $hdrs[$rsc->fields['hdrname']] = $rsc->fields['hdrname'];
      $rsc->moveNext();
    }

    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
     
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		//$strXML = "<chart caption='Margin Operasi' subcaption='".$rangewaktu." Rp. (Juta)' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' showZeroPies='0'>";
    $mym1 = str_pad($m1, 2, "0", STR_PAD_LEFT);
    $mym2 = str_pad($m2, 2, "0", STR_PAD_LEFT);
    // AO-247705-TC107240-_WebShell_High__SI_Management[AI] START
    if ($as_pie)
      $strXML = "<chart caption='Margin Operasi' subcaption='".$rangewaktu." Rp. (Juta)' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' showZeroPies='0'>";
    else
      $strXML = str_replace('"',"'",'<chart caption="Margin Operasi" subcaption="'."{$this->namabulan[$mym1]}-{$this->namabulan[$mym2]} $y".'" manageResize="1" palette="3" bgColor="FFFFFF" bgAlpha="0" showBorder="0" lowerLimit="0" upperLimit="100" lowerLimitDisplay="Low" upperLimitDisplay="High" numberSuffix="%" majorTMHeight="4" minorTMNumber="5" useSameFillColor="0" showTickValues="1" decimals="0" chartLeftMargin="30" chartBottomMargin="30" thmBulbRadius="20" showToolTip="1" chartTopMargin="10">');
    // AO-247705-TC107240-_WebShell_High__SI_Management[AI] END




      $data = array();
	    if ($rs) {
        while (!$rs->EOF)
        {
          $blns = explode(' ',$rs->fields['bln']);
          if (($blns[1] != $y) || ($hdrs[$rs->fields['hdrname']] != $rs->fields['hdrname']))
          {
            //echo "skip ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
            $rs->moveNext();
            continue;
          }

          foreach ($rs->fields as $k=>$v)
          {
            if ($v<>0) $rs->fields[$k] = $v/1000000;
          }
            //echo "go ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
          $data['pendapatan'] += $rs->fields['pendapatan'];
          $data['biaya'] += $rs->fields['biaya'];
          $rs->moveNext();
        }
		}

    if ($data['pendapatan'] <> 0)
      $this->myvalue = array(round((($data['pendapatan']-$data['biaya']) / $data['pendapatan']) * 100), ($data['pendapatan']-$data['biaya']));
    else
      $this->myvalue = array(0, ($data['pendapatan']-$data['biaya']));

    //print_r($this->myvalue);print_r($data);exit;

    // AO-247705-TC107240-_WebShell_High__SI_Management[AI] START
    if ($as_pie)
    {
      $strXML .= "<set label='Jasa Dokter' value='".$data['biaya']."' />";
      $strXML .= "<set label='Margin' value='".($data['pendapatan']-$data['biaya'])."' />";
    }
    else
    {
      $strXML .= "<value>{$this->myvalue[0]}</value>";

      if ($this->myvalue[1] <= 1)
        $nilai = $this->format_money($base,$this->myvalue[1]*1000000,0);
      else
        $nilai = $this->format_money($base,$this->myvalue[1],0) . ' juta';
      $strXML .= "<annotations> <annotationGroup id='Grp1'> <annotation align='center' fontColor='639ACE' type='text' x='45' y='227' label=' (Rp. {$nilai})' /> </annotationGroup> </annotations>";
    }
    // AO-247705-TC107240-_WebShell_High__SI_Management[AI] END

		$strXML .= "</chart>";

		return $strXML;
	}/*}}}*/




	function sub_generate_chart_visite($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart1 = str_replace("\\", "", $this->_get_visite($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart0' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function _get_visite($base,$m1,$m2,$y)/*{{{*/
	{
    $hdrs = array();
    $hdrs['Biaya Visite'] = 'Biaya Visite';

    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
		if ($rs) {
			while (!$rs->EOF) {
       $blns = explode(' ',$rs->fields['bln']);
       if (($hdrs[$rs->fields['hdrname']] == $rs->fields['hdrname']) && ($blns[1]=="$y"))
       {
        if ($rs->fields['pendapatan'] <> 0) $rs->fields['pendapatan'] = $rs->fields['pendapatan']/1000000;
        if ($rs->fields['pendapatan0'] <> 0) $rs->fields['pendapatan0'] = $rs->fields['pendapatan0']/1000000;
        if ($rs->fields['biaya'] <> 0) $rs->fields['biaya'] = $rs->fields['biaya']/1000000;
        if ($rs->fields['biaya0'] <> 0) $rs->fields['biaya0'] = $rs->fields['biaya0']/1000000;
				//$jkp_rajal[$rs->fields['bln']] = array($rs->fields['pendapatan'], $rs->fields['biaya'], $rs->fields['pendapatan0'], $rs->fields['biaya0']);
				$jkp_rajal[$rs->fields['bln']][0] += $rs->fields['pendapatan'];
        $jkp_rajal[$rs->fields['bln']][1] += $rs->fields['biaya'];
        $jkp_rajal[$rs->fields['bln']][2] += $rs->fields['pendapatan0'];
        $jkp_rajal[$rs->fields['bln']][3] += $rs->fields['biaya0'];
       }
			 $rs->moveNext();
			}
		}
    //print_r($jkp_rajal);

		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
    $strXML = "<chart caption='Visite vs Jasa Dokter' xAxisName='Bulan (".$y.")' yAxisName='Rp. (juta)' showValues='0' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0'>";

    $strXML .= "\n<categories>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<category label='{$this->namabulan[$bulan]}' />";
		}
    $strXML .= "</categories>\n";

    $strXML .= "<dataset seriesName='Sales'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][0]}' />";
		}
    $strXML .= "</dataset>\n";

    $strXML .= "<dataset seriesName='Jasa Dokter' renderAs='Line'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][1]}' />";
		}
    $strXML .= "</dataset>\n";



		$strXML .= "</chart>";
		return $strXML;
	} /*}}}*/

	function sub_generate_chart_margin_visite($base)/*{{{*/
	{
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
		$y = $this->get_var('y',date('Y'));
		$poli = $this->get_var('poli');

    if ($this->get_var('image') == 'iframe')
    {
      $maintpl = $base->_get_tpl('dash_widget.html');
      $tpl = $base->_get_tpl('dash_grafik_pendapatan_iframe.html');
      $dp = new DateParse();
      $m1 = $this->get_var('m1',date('m'));
      $m2 = $this->get_var('m2',date('m'));
      $y  = $this->get_var('y',date('Y'));
      
      $tpl->assign(array(
      'URL'		 => '?mod=dash_grafik_pendapatan&cmd=generate_chart_margin_visite&image=iframe_data',
      'm1'		 => $m1,
      'm2'		 => $m2,
      'y'			 => $y,
      ));

      $maintpl->assign(array(
        'top' => '',
        'low'=>  '',
      ));

      $maintpl->Assign('mid',$tpl,'template');
      $maintpl->echoParsedPage();exit;

    }
    elseif ($this->get_var('image') == 'iframe_data')
    {
      $xml_chart2 = str_replace("\\", "", $this->_get_margin_visite($base,$m1,$m2,$y));
      $dtJSON[] = array('status'=>'1','myvalue'=>$this->myvalue[1], 'mypersen'=>$this->myvalue[0]);
          $dtJSON[] = array(
      'chart0' => $xml_chart2,
      );
          die(json_encode($dtJSON));
    }
	}/*}}}*/

	function _get_margin_visite($base,$m1,$m2,$y)/*{{{*/
	{
    $hdrs = array();
    $hdrs["Biaya Visite"] = "Biaya Visite";

    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
     
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		//$strXML = "<chart caption='Margin Other' subcaption='".$rangewaktu." Rp. (Juta)' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' showZeroPies='0'>";
    $mym1 = str_pad($m1, 2, "0", STR_PAD_LEFT);
    $mym2 = str_pad($m2, 2, "0", STR_PAD_LEFT);
    $strXML = str_replace('"',"'",'<chart caption="Margin Visite" subcaption="'."{$this->namabulan[$mym1]}-{$this->namabulan[$mym2]} $y".'" manageResize="1" palette="3" bgColor="FFFFFF" bgAlpha="0" showBorder="0" lowerLimit="0" upperLimit="100" lowerLimitDisplay="Low" upperLimitDisplay="High" numberSuffix="%" majorTMHeight="4" minorTMNumber="5" useSameFillColor="0" showTickValues="1" decimals="0" chartLeftMargin="30" chartBottomMargin="30" thmBulbRadius="20" showToolTip="1" chartTopMargin="10">');



      $data = array();
	    if ($rs) {
        while (!$rs->EOF)
        {
          $blns = explode(' ',$rs->fields['bln']);
          if (($blns[1] != $y) || ($hdrs[$rs->fields['hdrname']] != $rs->fields['hdrname']))
          {
            //echo "skip ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
            $rs->moveNext();
            continue;
          }

          foreach ($rs->fields as $k=>$v)
          {
            if ($v<>0) $rs->fields[$k] = $v/1000000;
          }
            //echo "go ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
          $data['pendapatan'] += $rs->fields['pendapatan'];
          $data['biaya'] += $rs->fields['biaya'];
          $rs->moveNext();
        }
		}

    //$strXML .= "<set label='Jasa DOkter' value='".$data['biaya']."' />";
    //$strXML .= "<set label='Margin' value='".($data['pendapatan']-$data['biaya'])."' />";

    if ($data['pendapatan'] <> 0)
      $this->myvalue = array(round((($data['pendapatan']-$data['biaya']) / $data['pendapatan']) * 100), ($data['pendapatan']-$data['biaya']));
    else
      $this->myvalue = array(0, ($data['pendapatan']-$data['biaya']));

    //print_r($this->myvalue);print_r($data);exit;

    $strXML .= "<value>{$this->myvalue[0]}</value>";

    if ($this->myvalue[1] <= 1)
      $nilai = $this->format_money($base,$this->myvalue[1]*1000000,0);
    else
      $nilai = $this->format_money($base,$this->myvalue[1],0) . ' juta';
    $strXML .= "<annotations> <annotationGroup id='Grp1'> <annotation align='center' fontColor='639ACE' type='text' x='45' y='227' label=' (Rp. {$nilai})' /> </annotationGroup> </annotations>";


		$strXML .= "</chart>";



		return $strXML;
	}/*}}}*/





	function sub_generate_chart_other($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart1 = str_replace("\\", "", $this->_get_other($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart0' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function _get_other($base,$m1,$m2,$y)/*{{{*/
	{
    $hdrs = array();
    $hdrs['OTHER'] = 'OTHER';

    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
		if ($rs) {
			while (!$rs->EOF) {
       $blns = explode(' ',$rs->fields['bln']);
       if (($hdrs[$rs->fields['hdrname']] == $rs->fields['hdrname']) && ($blns[1]=="$y"))
       {
        if ($rs->fields['pendapatan'] <> 0) $rs->fields['pendapatan'] = $rs->fields['pendapatan']/1000000;
        if ($rs->fields['pendapatan0'] <> 0) $rs->fields['pendapatan0'] = $rs->fields['pendapatan0']/1000000;
        if ($rs->fields['biaya'] <> 0) $rs->fields['biaya'] = $rs->fields['biaya']/1000000;
        if ($rs->fields['biaya0'] <> 0) $rs->fields['biaya0'] = $rs->fields['biaya0']/1000000;
				//$jkp_rajal[$rs->fields['bln']] = array($rs->fields['pendapatan'], $rs->fields['biaya'], $rs->fields['pendapatan0'], $rs->fields['biaya0']);
				$jkp_rajal[$rs->fields['bln']][0] += $rs->fields['pendapatan'];
        $jkp_rajal[$rs->fields['bln']][1] += $rs->fields['biaya'];
        $jkp_rajal[$rs->fields['bln']][2] += $rs->fields['pendapatan0'];
        $jkp_rajal[$rs->fields['bln']][3] += $rs->fields['biaya0'];
       }
			 $rs->moveNext();
			}
		}
    //print_r($jkp_rajal);

		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
    $strXML = "<chart caption='Other vs Jasa Dokter' xAxisName='Bulan (".$y.")' yAxisName='Rp. (juta)' showValues='0' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0'>";

    $strXML .= "\n<categories>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<category label='{$this->namabulan[$bulan]}' />";
		}
    $strXML .= "</categories>\n";

    $strXML .= "<dataset seriesName='Sales'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][0]}' />";
		}
    $strXML .= "</dataset>\n";

    $strXML .= "<dataset seriesName='Jasa Dokter' renderAs='Line'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][1]}' />";
		}
    $strXML .= "</dataset>\n";



		$strXML .= "</chart>";
		return $strXML;
	} /*}}}*/


	function sub_generate_chart_margin_other($base)/*{{{*/
	{
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
		$y = $this->get_var('y',date('Y'));
		$poli = $this->get_var('poli');
		$xml_chart2 = str_replace("\\", "", $this->_get_margin_other($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart0' => $xml_chart2,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function _get_margin_other($base,$m1,$m2,$y)/*{{{*/
	{
    $hdrs = array();
    $hdrs['OTHER'] = 'OTHER';

    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
     
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		$strXML = "<chart caption='Margin Other' subcaption='".$rangewaktu." Rp. (Juta)' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' showZeroPies='0'>";

      $data = array();
	    if ($rs) {
        while (!$rs->EOF)
        {
          $blns = explode(' ',$rs->fields['bln']);
          if (($blns[1] != $y) || ($hdrs[$rs->fields['hdrname']] != $rs->fields['hdrname']))
          {
            //echo "skip ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
            $rs->moveNext();
            continue;
          }

          foreach ($rs->fields as $k=>$v)
          {
            if ($v<>0) $rs->fields[$k] = $v/1000000;
          }
            //echo "go ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
          $data['pendapatan'] += $rs->fields['pendapatan'];
          $data['biaya'] += $rs->fields['biaya'];
          $rs->moveNext();
        }
		}

    $strXML .= "<set label='Jasa DOkter' value='".$data['biaya']."' />";
    $strXML .= "<set label='Margin' value='".($data['pendapatan']-$data['biaya'])."' />";

		$strXML .= "</chart>";
		return $strXML;
	}/*}}}*/


	function sub_generate_chart_lab($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart1 = str_replace("\\", "", $this->_get_lab($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart0' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function _get_lab($base,$m1,$m2,$y)/*{{{*/
	{
    //cari hdrname tindakan
    $sql = "SELECT hdrname FROM bill_patient_header WHERE bphid IN (4)";
    $rsc = $base->dbquery($sql);
    $hdrs = array();
    while (!$rsc->EOF)
    {
      $hdrs[$rsc->fields['hdrname']] = $rsc->fields['hdrname'];
      $rsc->moveNext();
    }

    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
		if ($rs) {
			while (!$rs->EOF) {
       $blns = explode(' ',$rs->fields['bln']);
       if (($hdrs[$rs->fields['hdrname']] == $rs->fields['hdrname']) && ($blns[1]=="$y"))
       {
        if ($rs->fields['pendapatan'] <> 0) $rs->fields['pendapatan'] = $rs->fields['pendapatan']/1000000;
        if ($rs->fields['pendapatan0'] <> 0) $rs->fields['pendapatan0'] = $rs->fields['pendapatan0']/1000000;
        if ($rs->fields['biaya'] <> 0) $rs->fields['biaya'] = $rs->fields['biaya']/1000000;
        if ($rs->fields['biaya0'] <> 0) $rs->fields['biaya0'] = $rs->fields['biaya0']/1000000;
				//$jkp_rajal[$rs->fields['bln']] = array($rs->fields['pendapatan'], $rs->fields['biaya'], $rs->fields['pendapatan0'], $rs->fields['biaya0']);
				$jkp_rajal[$rs->fields['bln']][0] += $rs->fields['pendapatan'];
        $jkp_rajal[$rs->fields['bln']][1] += $rs->fields['biaya'];
        $jkp_rajal[$rs->fields['bln']][2] += $rs->fields['pendapatan0'];
        $jkp_rajal[$rs->fields['bln']][3] += $rs->fields['biaya0'];
       }
			 $rs->moveNext();
			}
		}
    //print_r($jkp_rajal);

		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
    $strXML = "<chart caption='Laboratorium' xAxisName='Bulan (".$y.")'  yAxisName='Rp. (juta)' showValues='0' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0'>";

    $strXML .= "\n<categories>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<category label='{$this->namabulan[$bulan]}' />";
		}
    $strXML .= "</categories>\n";

    $strXML .= "<dataset seriesName='Sales'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][0]}' />";
		}
    $strXML .= "</dataset>\n";

    /**
    $strXML .= "<dataset seriesName='COS' renderAs='Line'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][1]}' />";
		}
    $strXML .= "</dataset>\n";
    **/



		$strXML .= "</chart>";
		return $strXML;
	} /*}}}*/


	function sub_generate_chart_rad($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart1 = str_replace("\\", "", $this->_get_rad($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart0' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function _get_rad($base,$m1,$m2,$y)/*{{{*/
	{
    //cari hdrname tindakan
    $sql = "SELECT hdrname FROM bill_patient_header WHERE bphid IN (5)";
    $rsc = $base->dbquery($sql);
    $hdrs = array();
    while (!$rsc->EOF)
    {
      $hdrs[$rsc->fields['hdrname']] = $rsc->fields['hdrname'];
      $rsc->moveNext();
    }

    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
		if ($rs) {
			while (!$rs->EOF) {
       $blns = explode(' ',$rs->fields['bln']);
       if (($hdrs[$rs->fields['hdrname']] == $rs->fields['hdrname']) && ($blns[1]=="$y"))
       {
        if ($rs->fields['pendapatan'] <> 0) $rs->fields['pendapatan'] = $rs->fields['pendapatan']/1000000;
        if ($rs->fields['pendapatan0'] <> 0) $rs->fields['pendapatan0'] = $rs->fields['pendapatan0']/1000000;
        if ($rs->fields['biaya'] <> 0) $rs->fields['biaya'] = $rs->fields['biaya']/1000000;
        if ($rs->fields['biaya0'] <> 0) $rs->fields['biaya0'] = $rs->fields['biaya0']/1000000;
				//$jkp_rajal[$rs->fields['bln']] = array($rs->fields['pendapatan'], $rs->fields['biaya'], $rs->fields['pendapatan0'], $rs->fields['biaya0']);
				$jkp_rajal[$rs->fields['bln']][0] += $rs->fields['pendapatan'];
        $jkp_rajal[$rs->fields['bln']][1] += $rs->fields['biaya'];
        $jkp_rajal[$rs->fields['bln']][2] += $rs->fields['pendapatan0'];
        $jkp_rajal[$rs->fields['bln']][3] += $rs->fields['biaya0'];
       }
			 $rs->moveNext();
			}
		}
    //print_r($jkp_rajal);

		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
    $strXML = "<chart caption='Radiologi' xAxisName='Bulan (".$y.")'  yAxisName='Rp. (juta)' showValues='0' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0'>";

    $strXML .= "\n<categories>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<category label='{$this->namabulan[$bulan]}' />";
		}
    $strXML .= "</categories>\n";

    $strXML .= "<dataset seriesName='Sales'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][0]}' />";
		}
    $strXML .= "</dataset>\n";

    /**
    $strXML .= "<dataset seriesName='COS' renderAs='Line'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][1]}' />";
		}
    $strXML .= "</dataset>\n";
    **/



		$strXML .= "</chart>";
		return $strXML;
	} /*}}}*/


	function sub_generate_chart_kamar($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
		$xml_chart1 = str_replace("\\", "", $this->_get_kamar($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart0' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function _get_kamar($base,$m1,$m2,$y)/*{{{*/
	{
    //cari hdrname tindakan
    $sql = "SELECT hdrname FROM bill_patient_header WHERE bphid IN (7,9)";
    $rsc = $base->dbquery($sql);
    $hdrs = array();
    while (!$rsc->EOF)
    {
      $hdrs[$rsc->fields['hdrname']] = $rsc->fields['hdrname'];
      $rsc->moveNext();
    }

    $bphids = $this->_get_config_bphid_pendapatan_biaya($base);
    $y0 = $y - 1;
    $strSQL = "SELECT 
      SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (amount+potongan) ELSE 0 END) AS pendapatan
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) ELSE 0 END) AS biaya
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (amount+potongan) END) AS pendapatan0
      ,SUM(CASE WHEN to_char(input_date,'yyyy')='$y' THEN 0 ELSE (COALESCE(cost_dr,0)+COALESCE(amount_other,0)) END) AS biaya0
      ,to_char(input_date,'mm yyyy') AS bln
      ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END) AS hdrname
      FROM bill_patient_row a
      LEFT JOIN bill_patient_header c ON (a.bphid=c.bphid AND c.bphid IN ({$bphids['string_bphid']}))
      WHERE 
      (
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y-$m1-01') AND DATE('$y-$m2-01'))
      OR
      (DATE_TRUNC('month',input_date) BETWEEN DATE('$y0-$m1-01') AND DATE('$y0-$m2-01'))
      )
      AND a.bpid IS NOT NULL
      GROUP BY 
        to_char(input_date,'mm yyyy')
        ,(CASE WHEN c.hdrname IS NOT NULL THEN c.hdrname ELSE 'OTHER' END)";
    //die($strSQL);

        $rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
		if ($rs) {
			while (!$rs->EOF) {
       $blns = explode(' ',$rs->fields['bln']);
       if (($hdrs[$rs->fields['hdrname']] == $rs->fields['hdrname']) && ($blns[1]=="$y"))
       {
        if ($rs->fields['pendapatan'] <> 0) $rs->fields['pendapatan'] = $rs->fields['pendapatan']/1000000;
        if ($rs->fields['pendapatan0'] <> 0) $rs->fields['pendapatan0'] = $rs->fields['pendapatan0']/1000000;
        if ($rs->fields['biaya'] <> 0) $rs->fields['biaya'] = $rs->fields['biaya']/1000000;
        if ($rs->fields['biaya0'] <> 0) $rs->fields['biaya0'] = $rs->fields['biaya0']/1000000;
				//$jkp_rajal[$rs->fields['bln']] = array($rs->fields['pendapatan'], $rs->fields['biaya'], $rs->fields['pendapatan0'], $rs->fields['biaya0']);
				$jkp_rajal[$rs->fields['bln']][0] += $rs->fields['pendapatan'];
        $jkp_rajal[$rs->fields['bln']][1] += $rs->fields['biaya'];
        $jkp_rajal[$rs->fields['bln']][2] += $rs->fields['pendapatan0'];
        $jkp_rajal[$rs->fields['bln']][3] += $rs->fields['biaya0'];
       }
			 $rs->moveNext();
			}
		}
    //print_r($jkp_rajal);

		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
    $strXML = "<chart caption='Kamar Rawat&OT' xAxisName='Bulan (".$y.")'  yAxisName='Rp. (juta)' showValues='0' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0'>";

    $strXML .= "\n<categories>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<category label='{$this->namabulan[$bulan]}' />";
		}
    $strXML .= "</categories>\n";

    $strXML .= "<dataset seriesName='Sales'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][0]}' />";
		}
    $strXML .= "</dataset>\n";

    /**
    $strXML .= "<dataset seriesName='COS' renderAs='Line'>";
	  for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
      $strXML .= "<set value='{$jkp_rajal[$tgls][1]}' />";
		}
    $strXML .= "</dataset>\n";
    **/



		$strXML .= "</chart>";
		return $strXML;
	} /*}}}*/


  //=================grafik by COA

	function sub_sales_summary_by_coa($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
    $mytype = $this->get_var('tipe',$tipe);
    //panggil dr class lain
    loadclass('modules.dash_.custom_accounting');
    $app = new custom_accounting($base,'_dummy');
    //setting variable
    $app->Q['ryear'] = $y;
    $app->Q['getdata'] = 'yes';

      $mylink =array(
        array(
          'idx' => '2',
          'obj' => 'ada',
          'url' => "",
          'id'  => ""
          ),
        array(
          'idx' => '4',
          'obj' => 'ada',
          'url' => "",
          'id'  => ""
          )
      );
    $app->Q['mylink'] = base64_encode(serialize($mylink));


		$xml_chart1 = str_replace("\\", "", $app->sub_chart_sales_summary_by_coa($base,true));
    //$xml_chart1 = "";
    /*
    $fp = fopen('/tmp/apus.xml','r');
    while (!@feof($fp))
    {
      $xml_chart1 .= fread($fp,1024);
    }
    */


		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart0' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function sub_total_income_cost_by_coa($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
    $mytype = $this->get_var('tipe',$tipe);
    //panggil dr class lain
    loadclass('modules.dash_.custom_accounting');
    $app = new custom_accounting($base,'_dummy');
    //setting variable
    $app->Q['ryear'] = $y;
    $app->Q['getdata'] = 'yes';
    if ($this->get_var('rmonth') != '') $app->Q['rmonth'] = $this->get_var('rmonth');
    //$app->Q['mylink'] = $this->get_var('mylink');
		$xml_chart1 = str_replace("\\", "", $app->sub_chart_total_income_cost_by_coa($base,true));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart0' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function sub_total_gross_margin($base)/*{{{*/
	{
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
		$y = $this->get_var('y',date('Y'));
		$poli = $this->get_var('poli');

    if ($this->get_var('image') == 'iframe')
    {
      $maintpl = $base->_get_tpl('dash_widget.html');
      $tpl = $base->_get_tpl('dash_grafik_pendapatan_iframe.html');
      $dp = new DateParse();
      $m1 = $this->get_var('m1',date('m'));
      $m2 = $this->get_var('m2',date('m'));
      $y  = $this->get_var('y',date('Y'));
      
      $tpl->assign(array(
      'URL'		 => '?mod=dash_grafik_pendapatan&cmd=total_gross_margin&image=iframe_data',
      'm1'		 => $m1,
      'm2'		 => $m2,
      'y'			 => $y,
      ));

      $maintpl->assign(array(
        'top' => '',
        'low'=>  '',
      ));

      $maintpl->Assign('mid',$tpl,'template');
      $maintpl->echoParsedPage();exit;

    }
    elseif ($this->get_var('image') == 'iframe_data')
    {

      loadclass('modules.dash_.custom_accounting');
      $app = new custom_accounting($base,'_dummy');
      //setting variable
      $y  = $this->get_var('y',date('Y'));
      $app->Q['ryear'] = $y;
      $app->Q['getdata'] = 'yes';
      $xml_chart2 = str_replace("\\", "", $app->sub_chart_total_gross_margin($base,true));

      $dtJSON[] = array('status'=>'1','myvalue'=>$this->myvalue[1], 'mypersen'=>$this->myvalue[0]);
          $dtJSON[] = array(
      'chart0' => $xml_chart2,
      );
          die(json_encode($dtJSON));
    }
	}/*}}}*/

	function sub_sales_by_type($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$poli = $this->get_var('poli');
    $mytype = $this->get_var('tipe',$tipe);
    //panggil dr class lain
    loadclass('modules.dash_.custom_accounting');
    $app = new custom_accounting($base,'_dummy');
    //setting variable
    $app->Q['ryear'] = $y;
    $app->Q['getdata'] = 'yes';
    if ($this->get_var('rmonth') != '') $app->Q['rmonth'] = $this->get_var('rmonth');
		$xml_chart1 = str_replace("\\", "", $app->sub_chart_sales_by_type($base,true));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart0' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/


  //=============grafik_ap_purchasing


  function _get_total_ap ($base)/*{{{*/
  {
    $coacodes = $this->_get_config_list_coacode_ap($base);
    $addsql = '(1=2 ';
    foreach ($coacodes['coacode'] as $k=>$v)
    {
      $addsql .= "OR coacode LIKE '$v'";
    }
    $addsql .= ' )';

    $sql = "SELECT --SUM(b.credit-b.debet)/1000000 AS saldo
            SUM(b.credit-b.debet) AS saldo
        ,aa.coaid,aa.coacode,aa.coaname,aa.default_account
        FROM gl_trans a, gl_transdetail b, 
        (SELECT coacode,coaname,coaid,default_account FROM gl_coa 
         WHERE $addsql AND allow_post='t' /* AND COALESCE(default_account,'') != 'NOTINVOICEDRECEIPTS_ACCT' */ ) aa
        WHERE a.gltid=b.gltid AND b.coaid=aa.coaid
        AND a.is_posted='t'
        AND DATE(a.trans_date)<=DATE('".date('Y')."-12-31')
        GROUP BY aa.coaid,aa.coacode,aa.coaname,aa.default_account
        ORDER BY aa.coacode";
    $rs = @$base->db->CacheExecute($this->second_cached,$sql);
    $mymax = array();
    $total = 0;
    while (!$rs->EOF)
    {
      #$ret .= "<div class=\"span\">{$rs->fields['coaname']} :<span>".$this->format_money($base,$rs->fields['saldo'])." juta</span></div>";
      $ret .= "<div class=\"span\">{$rs->fields['coaname']} :<span>".$this->format_money($base,$rs->fields['saldo'])."</span></div>";
      if (($mymax['saldo'] < $rs->fields['saldo']) && ($rs->fields['default_account'] != "NOTINVOICEDRECEIPTS_ACCT"))
      {
        $mymax = $rs->fields;
      }
      $total += $rs->fields['saldo'];
      $rs->moveNext();
    }

    #$ret .= "<div class=\"span\"><b>TOTAL A/P</b> :<span>".$this->format_money($base,$total)." juta</span></div>";
    $ret .= "<div class=\"span\"><b>TOTAL A/P</b> :<span>".$this->format_money($base,$total)."</span></div>";

    return $ret;
  }/*}}}*/

	function sub_generate_chart_ap_purchasing($base)/*{{{*/
	{
	  $coacodes = $this->_get_config_list_coacode_ap($base);
    $addsql = '(1=2 ';
    foreach ($coacodes['coacode'] as $k=>$v)
    {
      $addsql .= "OR coacode LIKE '$v'";
    }
    $addsql .= ' )';

    $sql = "SELECT SUM(b.credit-b.debet)/1000000 AS saldo
        ,aa.coaid,aa.coacode,aa.coaname,aa.default_account
        FROM gl_trans a, gl_transdetail b, 
        (SELECT coacode,coaname,coaid,default_account FROM gl_coa 
         WHERE $addsql AND allow_post='t' /* AND COALESCE(default_account,'') != 'NOTINVOICEDRECEIPTS_ACCT' */ ) aa
        WHERE a.gltid=b.gltid AND b.coaid=aa.coaid
        AND a.is_posted='t'
        AND DATE(a.trans_date)<=DATE('".date('Y')."-12-31')
        GROUP BY aa.coaid,aa.coacode,aa.coaname,aa.default_account
        ORDER BY aa.coacode";
    $rs = @$base->db->CacheExecute($this->second_cached,$sql);
	
		$xmlHEAD = "<chart caption='A/P Purchasing' subcaption='year to date' formatNumberScale='0'  manageLabelOverflow='1' useEllipsesWhenOverflow='1' showValues='0'>";
		if($rs){
			while (!$rs->EOF) {
				$xmlSet  .= "<set label='".str_replace(",","",str_replace(".","",str_replace("'","",$rs->fields['coaname'])))."' value='".$rs->fields['saldo']."' />";
				$rs->moveNext();
			}
		}
		$xmlFOOT = "</chart>";
		$strXML = $xmlHEAD.$xmlSet.$xmlFOOT;

      $dtJSON = array();
      $dtJSON[] = array('status'=>'1','myvalue'=>$this->myvalue[1], 'mypersen'=>$this->myvalue[0]);
      $dtJSON[] = array(
      'chart1' => $strXML,
      );
          die(json_encode($dtJSON));
	}/*}}}*/

  function sub_grafik_by_cost_center ($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('dash_grafik_by_cost_center.html');

    $dp = new DateParse;
    $m = $this->get_var('m', date('m'));
    $m2 = $this->get_var('m2', date('m'));
    $y = $this->get_var('y', date('Y'));
    $dccgid = $this->get_var('dccgid');
    $is_penunjang = $this->get_var('is_penunjang');

    $bulan = "<select id=\"m\" name=\"m\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m)."</select>";
    $bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
    $tahun = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y, 2016, $y)."</select>";

    $sqlg = "SELECT group_name, dccgid FROM dept_cost_center_group ORDER BY REPLACE(group_name, '&', '&amp;')";
    $rsg = $base->dbQuery($sqlg);
    $cb_ccg = $rsg->getMenu2('dccgid', $dccgid, true, false, 0, 'class="textbox" id="dccgid"');

    $sqla = "SELECT 'ALL' AS name, 1 AS id UNION
            SELECT 'Tanpa Unit Penunjang' AS name, 0 AS id
            ORDER BY name";
    $rsa = $base->dbQuery($sqla);
    $cbakun = $rsa->getMenu2('is_penunjang', $is_penunjang, false, false, 0, 'class="textbox" id="is_penunjang"');

    $tpl->assign(array(
      'title'     => 'Grafik Berdasarkan Cost Center',
      'vbulan'    => $bulan,
      'vbulan2'    => $bulan2,
      'vtahun'    => $tahun,
      'm'         => $m,
      'm2'         => $m2,
      'y'         => $y,
      'vccgroup'  => $cb_ccg,
      'vccakun'   => $cbakun,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_generate_chart1_by_cost_center ($base) /*{{{*/
  {
    $m = $this->get_var('m');
    $m2 = $this->get_var('m2');
    $y = $this->get_var('y');
    $dccgid = $this->get_var('dccgid');
    $is_penunjang = $this->get_var('is_penunjang');

    //panggil dr class lain
    loadclass('modules.dash_.custom_accounting');
    $app = new custom_accounting($base, '_dummy');

    //setting variable
    $app->Q['rmonth'] = $m;
    $app->Q['rmonth2'] = $m2;
    $app->Q['ryear'] = $y;
    $app->Q['dccgid'] = $dccgid;
    $app->Q['is_penunjang'] = $is_penunjang;

    $xml_chart1 = str_replace("\\", "", $app->sub_chart_group_by_cost_center($base, true));
    $dtJSON[] = array('status' => '1');
    $dtJSON[] = array(
      'chart1' => $xml_chart1,
    );

    die(json_encode($dtJSON));
  } /*}}}*/

  function sub_generate_chart2_by_cost_center ($base) /*{{{*/
  {
    $m = $this->get_var('m');
    $m2 = $this->get_var('m2');
    $y = $this->get_var('y');
    $dccgid = $this->get_var('dccgid');
    $is_penunjang = $this->get_var('is_penunjang');

    //panggil dr class lain
    loadclass('modules.dash_.custom_accounting');
    $app = new custom_accounting($base, '_dummy');

    //setting variable
    $app->Q['rmonth'] = $m;
    $app->Q['rmonth2'] = $m2;
    $app->Q['ryear'] = $y;
    $app->Q['dccgid'] = $dccgid;
    $app->Q['is_penunjang'] = $is_penunjang;

    $xml_chart1 = str_replace("\\", "", $app->sub_chart_detail_group_by_cost_center($base, true));
    $dtJSON[] = array('status' => '1');
    $dtJSON[] = array(
      'chart1' => $xml_chart1,
    );

    die(json_encode($dtJSON));
  } /*}}}*/

  function sub_generate_chart3_by_cost_center ($base) /*{{{*/
  {

    //$base->db->debug = true;

    $m = $this->get_var('m');
    $m2 = $this->get_var('m2');
    $y = $this->get_var('y');
    $dccgid = $this->get_var('dccgid');
    $dccid = $this->get_var('dccid');
    $is_penunjang = $this->get_var('is_penunjang');

    //panggil dr class lain
    loadclass('modules.dash_.custom_accounting');
    $app = new custom_accounting($base, '_dummy');

    //setting variable
    $app->Q['rmonth'] = $m;
    $app->Q['rmonth2'] = $m2;
    $app->Q['ryear'] = $y;
    $app->Q['dccgid'] = $dccgid;
    $app->Q['dccid'] = $dccid;
    $app->Q['is_penunjang'] = $is_penunjang;

    $xml_chart1 = str_replace("\\", "", $app->sub_chart_detail_cost_by_cost_center($base, true));
    $dtJSON[] = array('status' => '1');
    $dtJSON[] = array(
      'chart1' => $xml_chart1,
    );

    die(json_encode($dtJSON));
  } /*}}}*/

  function sub_grafik_by_medical_support ($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('dash_grafik_by_medical_support.html');

    $dp = new DateParse;
    $m = $this->get_var('m', date('m'));
    $y = $this->get_var('y', date('Y'));

    $bulan = "<select id=\"m\" name=\"m\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m)."</select>";
    $tahun = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y, 2016, $y)."</select>";

    $sqlu = "
            SELECT 'FARMASI' AS name, 2 AS id UNION
            SELECT 'RADIOLOGI' AS name, 3 AS id UNION
            SELECT 'LABORATORIUM' AS name, 4 AS id UNION
            SELECT 'REHAB MEDIK' AS name, 5 AS id UNION
            SELECT 'VK' AS name, 6 AS id UNION
            SELECT 'OK UMUM' AS name, 7 AS id UNION
            SELECT 'OK MATA' AS name, 8 AS id
            ORDER BY id";
    $rsu = $base->dbQuery($sqlu);
    $cbunit = $rsu->getMenu2('akun', $akun, true, false, 0, 'class="textbox" id="akun"');

    $tpl->assign(array(
      'title'     => 'Grafik Berdasarkan Medical Support',
      'vbulan'    => $bulan,
      'vtahun'    => $tahun,
      'm'         => $m,
      'y'         => $y,
      'vccunit'   => $cbunit,
      'unit'      => '',
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_generate_chart1_by_medical_support ($base) /*{{{*/
  {
    $m = $this->get_var('m');
    $y = $this->get_var('y');
    $unit = $this->get_var('unit');

    //panggil dr class lain
    loadclass('modules.dash_.custom_accounting');
    $app = new custom_accounting($base, '_dummy');

    //setting variable
    $app->Q['rmonth'] = $m;
    $app->Q['ryear'] = $y;
    $app->Q['unit'] = $unit;

    $xml_chart1 = str_replace("\\", "", $app->sub_chart_unit_by_medical_support($base, true));
    $dtJSON[] = array('status' => '1');
    $dtJSON[] = array(
      'chart1' => $xml_chart1,
    );

    die(json_encode($dtJSON));
  } /*}}}*/

  function sub_generate_chart2_by_medical_support ($base) /*{{{*/
  {
    $m = $this->get_var('m');
    $y = $this->get_var('y');
    $unit = $this->get_var('unit');

    //panggil dr class lain
    loadclass('modules.dash_.custom_accounting');
    $app = new custom_accounting($base, '_dummy');

    //setting variable
    $app->Q['rmonth'] = $m;
    $app->Q['ryear'] = $y;
    $app->Q['unit'] = $unit;

    $xml_chart1 = str_replace("\\", "", $app->sub_chart_coa_by_medical_support($base, true));
    $dtJSON[] = array('status' => '1');
    $dtJSON[] = array(
      'chart1' => $xml_chart1,
    );

    die(json_encode($dtJSON));
  } /*}}}*/
}
?>