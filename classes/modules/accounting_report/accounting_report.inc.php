<?php

/**
 * Showing main App accounting report
 * @author luki@karet.org
 * @last 2007-10-30
 *
 */

loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('jpgraph');

class accounting_report extends modules
{

  var $tpl = "";
  var $modname = "Accounting Report";
  var $pesan = "";


  var $_total_asset = 0;
  var $_total_liability = 0;
  var $_total_equity = 0;

  //value of field 'default_account' in gl_coa
  var $_sql_ret_earning_code = 'RETAINEDEARNING_ACCT';
  var $_sql_income_summary = 'INCOMESUMMARY_ACCT';
  //var $_sql_ret_earning_code = 'INCOMESUMMARY_ACCT';
  //var $_sql_income_summary = 'RETAINEDEARNING_ACCT';
  var $arr_result = array();

  function accounting_report(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Accounting Report: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Accounting Report: no submenu '$submenu' function");
    return $this;

  }/*}}}*/

  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_mainpage($base);
  }/*}}}*/

  function sub_mainpage($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('accrep_mainpage.html');
    loadClass('modules.accounting');
    $getrep = $this->get_var('getrep');
    if ($getrep != '')
    {
      $tpl->Assign('SVR',$getrep);
    }

    //admin only
    if ($_SESSION['userdata']->is_admin != 't')
    {
      $tpl->defineDynamicBlock('admin');
      $tpl->Assign('admin','');
    }

    $ynow = date('Y');
    //$base->db->debug = 2;
    $sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
            FROM gl_period ORDER BY to_char(gpend,'YYYY')";
    $rs = $base->dbQuery($sql);
    while (!$rs->EOF)
    {
      $sel = '';
      $i = $rs->fields['thn'];
      if ($i == $ynow) $sel = 'selected';
      $ryear .= "<option value='$i' $sel>$i</option>";
      $rs->moveNext();
    }
    /*
     for ($i=$ynow-5; $i<$ynow+2;$i++)
     {
     $sel = '';
     if ($i == $ynow) $sel = 'selected';
     $ryear .= "<option value='$i' $sel>$i</option>";
     }
     */
    $mnow = date('m');
    for ($i=1; $i<=15;$i++)
    {
      $sel = '';
      if ($i == $mnow) $sel = 'selected';
      $nama_bulan = ($i<=12)?"(".date('F',strtotime('2000-'.$i.'-01')).")":"(Koreksi Tahunan)";
      $rmonth .= "<option value='$i' $sel>{$i} {$nama_bulan}</option>";
    }
    //
    $glperiods = accounting::get_htmlselect_gpid($base,'gpid',$this->get_var('gpid'));
    //
    loadclass('modules.accounting');
    $start_coa = accounting::get_htmlselect_coaid($base,'coaid',$this->get_var('coaid'),true,'',' AND allow_post=\'t\' AND is_valid=\'t\'');
    $end_coa = accounting::get_htmlselect_coaid($base,'coaid2',$this->get_var('coaid2'),true,'',' AND allow_post=\'t\' AND is_valid=\'t\'');

  //cb cost center
  $dccid = $this->get_var('dccid');
  $sql_cc = "SELECT dcccode||' '||dccname as name,dccid FROM dept_cost_center ORDER BY dcccode";
    $rscc = $base->dbquery($sql_cc);
  $cbcc = $rscc->getMenu2('dccid',$dccid,true, false, 0, 'class="textbox" id="dccid" ');


  $sql_dkt = "SELECT name_real,pid FROM person WHERE is_doctor='t' ORDER BY name_real ASC";
    $rsdkt = $base->dbquery($sql_dkt);
  $cbdok = $rsdkt->getMenu2('doctor_id',$dccid,false, false, 0, 'class="textbox" id="doctor_id" ');

    if ($getrep == 'trial_balance') {
    $distb = '';
    $disis = $disbs = $discf = $discr = "none";
  } else if ($getrep == 'income_statement'  || $getrep == 'rugi_laba_baru' || $getrep == 'rugi_laba_rekap_baru' || $getrep == 'rugi_laba_daily' || $getrep == 'rugi_laba_daily_detail' || $getrep == 'rugi_laba_coa') {
    $disis = '';
    $distb = $disbs = $discf = $discr = "none";
  } else if ($getrep == 'balance_sheet_m'  || $getrep == 'bs_baru' || $getrep == 'bs_detail_baru') {
    $disbs = '';
    $distb = $disis = $discf = $discr = "none";
  } else if ($getrep == 'cash_flow') {
    $discf = '';
    $distb = $disis = $disbs = $discr = "none";
  } else if ($getrep == 'ratio_analisis_rev') {
    $discr = "";
    $discf = $distb = $disis = $disbs = "none";
  }

  //Kebutuhan perapihan aplikasi sebagian report dihide khusus login admin pid 1 masih bisa lihat
  //silahkan diaktifkan kalau dibutuhkan dimasing2 project
  if($_SESSION['userdata']->pid=='1')
  	$hide_nonadmin ='';
  else
  	$hide_nonadmin = 'none';


    $tpl->Assign(array(
      'DISTB'     => $distb,
      'DISIS'     => $disis,
      'DISBS'     => $disbs,
      'DISCF'     => $discf,
	'DISCR'     => $discr,
      'VSTGL'     => $this->get_var('stardate',date('d-m-Y')),
      'VETGL'     => $this->get_var('enddate',date('d-m-Y')),
      'SRYEAR'    => $ryear,
      'SRMONTH'   => $rmonth,
      'SPERIOD'   => $glperiods,
      'START_COA' => $start_coa,
      'END_COA'   => $end_coa,
      'SID'       => MYSID,
      'CBCC'      => $cbcc,
      'VDOK'      => $cbdok,
      'HIDE_NONADMIN' => $hide_nonadmin
    ));

    $this->tpl =& $tpl;;
  }/*}}}*/

  function sub_mainpage_old($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('accrep_mainpage.html');
    loadClass('modules.accounting');
    $getrep = $this->get_var('getrep');
    if ($getrep != '')
    {
      $tpl->Assign('SVR',$getrep);
    }

    //admin only
    if ($_SESSION['userdata']->is_admin != 't')
    {
      $tpl->defineDynamicBlock('admin');
      $tpl->Assign('admin','');
    }

    $ynow = date('Y');
    //$base->db->debug = 2;
    $sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
						FROM gl_period ORDER BY to_char(gpend,'YYYY')";
    $rs = $base->dbQuery($sql);
    while (!$rs->EOF)
    {
      $sel = '';
      $i = $rs->fields['thn'];
      if ($i == $ynow) $sel = 'selected';
      $ryear .= "<option value='$i' $sel>$i</option>";
      $rs->moveNext();
    }
    /*
     for ($i=$ynow-5; $i<$ynow+2;$i++)
     {
     $sel = '';
     if ($i == $ynow) $sel = 'selected';
     $ryear .= "<option value='$i' $sel>$i</option>";
     }
     */
    $mnow = date('m');
    for ($i=1; $i<=12;$i++)
    {
      $sel = '';
      if ($i == $mnow) $sel = 'selected';
      $rmonth .= "<option value='$i' $sel>$i</option>";
    }
    //
    $glperiods = accounting::get_htmlselect_gpid($base,'gpid',$this->get_var('gpid'));
    //
    loadclass('modules.accounting');
    $start_coa = accounting::get_htmlselect_coaid($base,'coaid',$this->get_var('coaid'),true,'',' AND allow_post=\'t\' AND is_valid=\'t\'');
    $end_coa = accounting::get_htmlselect_coaid($base,'coaid2',$this->get_var('coaid2'),true,'',' AND allow_post=\'t\' AND is_valid=\'t\'');
	
	//cb cost center
	$dccid = $this->get_var('dccid');
	$sql_cc = "SELECT dcccode||' '||dccname as name,dccid FROM dept_cost_center ORDER BY dcccode";
    $rscc = $base->dbquery($sql_cc);
	$cbcc = $rscc->getMenu2('dccid',$dccid,true, false, 0, 'class="textbox" id="dccid" ');
		
    $tpl->Assign(array(
	'VSTGL'   	=> $this->get_var('stardate',date('d-m-Y')),
	'VETGL'   	=> $this->get_var('enddate',date('d-m-Y')),
	'SRYEAR'   	=> $ryear,
	'SRMONTH'  	=> $rmonth,
	'SPERIOD'  	=> $glperiods,
	'START_COA' => $start_coa,
	'END_COA' 	=> $end_coa,
	'SID'      	=> MYSID,
	'CBCC'		=> $cbcc,
    ));
    $this->tpl =& $tpl;
  }/*}}}*/

	function sub_promo_report($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('promo_report.html');
		
		$dp = new dateparse;
		
		$tpl->defineDynamicBlock('myform');
		$tpl->defineDynamicBlock('xlsshow');
		$tpl->defineDynamicBlock('xlsshow2');
		
		$tplgroup  =& $tpl->defineDynamicBlock('rowgroup');
		$tpldetail =& $tplgroup->defineDynamicBlock('rowdetail');
		
		$is_excel=$this->get_var('is_excel');

    if($is_excel != '1') {
      $tpl->assign('xlsshow', '');
      $tpl->assign('xlsshow2', '');
    }

		if ($is_excel == '1') 
		{
			$tpl->assign('myform','');
      $tpl->assign('xlsclass', 'class="table-content"');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_promo.'.xls);
		
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd 			= fopen ($filename, "r");
			$css 			= fread ($fd, filesize ($filename));
			fclose ($fd);
		
			$tpl->assign('STYLE.CSS'	, $css);
		}
		
		$mydate1 =$this->get_var('mydate1',date('d-m-Y'));
		$mydate2 =$this->get_var('mydate2',date('d-m-Y'));
			
		$mytgl1 = explode("-",$mydate1);
		$mytgl1 = $mytgl1[2].'-'.$mytgl1[1].'-'.$mytgl1[0];
		
		$mytgl2 = explode("-",$mydate2);
		$mytgl2 = $mytgl2[2].'-'.$mytgl2[1].'-'.$mytgl2[0];
	
		$plname		= $this->get_var('plname');
		$pmcode		= $this->get_var('pmcode');
		$pgid		= $this->get_var('pgid');
		$ptid		= $this->get_var('ptid');
		$cpid		= $this->get_var('cpid');
		$cno_reg	= $this->get_var('cno_reg');
		$cname_real	= $this->get_var('cname_real');
		$jenis_rawat= $this->get_var('jenis_rawat');
		$jenis_lap	= $this->get_var('jenis_lap');
	
		$sql = "SELECT pgname,pgid FROM promo_group order by pgid";
		$rsc = $base->dbquery($sql);
		$cmbgroup = $rsc->getMenu2('pgid', $pgid,true,false);
		
		$sql = "SELECT ptname ,ptid FROM promo_type order by ptid";
		$rst = $base->dbquery($sql);
		$cmbtipe = $rst->getMenu2('ptid', $ptid,true,false);
		
		$sql = "SELECT 'Rawat Inap' as jenis,1 as jenis
				UNION ALL
				SELECT 'Rawat Jalan' as jenis,2 as jenis";
		$rst = $base->dbquery($sql);
		$cmbjenisrawat = $rst->getMenu2('jenis_rawat', $jenis_rawat,true,false);
		
		$sql = "SELECT 'Rekap' as jenis_lap,1 as jenis_lap
				UNION ALL
				SELECT 'Detail' as jenis_lap,2 as jenis_lap";
		$rst = $base->dbquery($sql);
		$cmbjenislap = $rst->getMenu2('jenis_lap', $jenis_lap,false,false);
		
		$tpl->assign(array(
			'TITLE'			=> $base->getLang('Laporan Promo Pasien'),
			'MYDATE1'		=> $mydate1,
			'MYDATE2'		=> $mydate2,
			'CPLNAME'		=> $plname,
			'CPMCODE'		=> $pmcode,
			'CMBGROUP'		=> $cmbgroup,
			'CMBTIPE'		=> $cmbtipe,
			'CPID'			=> $cpid,
			'CNO_REG'		=> $cno_reg,
			'CNAME_REAL'	=> $cname_real,
			'CMBJENISRAWAT'	=> $cmbjenisrawat,
			'CMBJENISLAP'	=> $cmbjenislap,
      'header_excel' => ($is_excel == '1') ? $this->temp_kop_excel($base) : '',
      'xlsclass' => ($is_excel == '1') ? 'class="table-content"' : '',
		));
		
		// filter
		$sql_filter = "";
		
		if($plname!='')
			$sql_filter .= " AND LOWER(b.plname) LIKE '%".strtolower($plname)."%' ";
		
		if($pmcode!='')
			$sql_filter .= " AND LOWER(c.pmcode) LIKE '%".strtolower($pmcode)."%' ";
		
		if($pgid!='')
			$sql_filter .= " AND b.pgid = ".$pgid." ";
			
		if($ptid!='')
			$sql_filter .= " AND b.ptid = ".$ptid." ";
		
		if($cpid!='')
		{
			$cpid		= str_replace(" ","",$cpid);
			$cpid		= str_replace("-","",$cpid);
			
			if($cpid!='')
				$cpid		= intval($cpid);
				
			$sql_filter .= " AND a.pid = ".$cpid." ";
		}
		
		if($cname_real!='')
			$sql_filter .= " AND LOWER(g.name_real) LIKE ".strtolower($cname_real)." ";
			
		if($jenis_rawat==1)
			$sql_filter .= " AND a.is_inpatient = 't' ";
		if($jenis_rawat==2)
			$sql_filter .= " AND a.is_inpatient = 'f' ";
					
		$sql = "SELECT a.regpid, a.no_reg, a.reg_date, a.pid, g.name_real, b.plid, b.plname, c.pmcode, 
						(e.total_amount + e.total_discount) as total_tagihan,
						SUM(CASE WHEN a.plid = d.plid THEN
								d.discount
							ELSE
								0
							END) as total_bpr_promo,
						(CASE WHEN a.plid = f.plid THEN
								f.amount
							ELSE
								0
							END) as total_pay_promo
				FROM regpatient a
					JOIN person g ON a.pid = g.pid
					JOIN promo_list b ON a.plid = b.plid
					LEFT JOIN promo_member c ON a.pmid = c.pmid
					LEFT JOIN bill_patient_row d ON a.regpid = d.regpid AND a.plid = d.plid
					LEFT JOIN bill_patient_payment f ON a.plid = f.plid
					LEFT JOIN bill_patient_header dd ON d.bphid = dd.bphid
					JOIN bill_patient e ON a.regpid = e.regpid AND (d.bpid = e.bpid OR f.bpid = e.bpid)
				WHERE DATE(a.reg_date) BETWEEN '".$mytgl1."' AND '".$mytgl2."'
						AND a.plid IS NOT NULL
						".$sql_filter."
				GROUP BY a.regpid, a.no_reg, a.reg_date, a.pid, g.name_real, b.plid, b.plname, c.pmcode, total_tagihan, total_pay_promo
				HAVING SUM(CASE WHEN a.plid = d.plid THEN
								d.discount
							ELSE
								0
							END) <> 0 
							OR 
							(CASE WHEN a.plid = f.plid THEN
								f.amount
							ELSE
								0
							END) <> 0
				ORDER BY a.reg_date ";
		//$this->myprint_r($sql);		
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
		{
			$tpl->assign('rowdetail', '');
			$tpl->assign('rowgroup', '');
		}
		
		$no = 1;
		$totharga 	= 0;			
		$totdisc 	= 0;
		$totsisa 	= 0;
		
		while(!$rs->EOF)
		{
			if($jenis_lap == 2 && $rs->fields['total_bpr_promo'] != 0)	
			{
				$sqldet = "SELECT * FROM bill_patient_row a, bill_patient_header b 
							WHERE a.bphid = b.bphid AND regpid = ".$rs->fields['regpid']." AND plid = ".$rs->fields['plid']."
							ORDER BY b.no_urut, a.input_date";
				$rsdet = $base->dbquery($sqldet);
								
				$nodet = 1;
				
				while(!$rsdet->EOF)
				{					
					$dettagihan	= $rsdet->fields['amount'] + $rsdet->fields['potongan'] + $rsdet->fields['discount'];
					$detdisc	= $rsdet->fields['discount'];
					$detbayar 	= $rsdet->fields['amount'] + $rsdet->fields['potongan'];
					
					$tplgroup->assignDynamic('rowdetail',array(	
						'VNOD'			=> $nodet++,
						'VDETAIL' 		=> $rsdet->fields['description'],
						'VHARGA' 		=> ($is_excel == '1') ? $dettagihan : $this->format_money($base,$dettagihan),
						'VDISCOUNT' 	=> ($is_excel == '1') ? $detdisc : $this->format_money($base,$detdisc),
						'VSISA' 		=> ($is_excel == '1') ? $detbayar : $this->format_money($base,$detbayar),					
					));			
					$tplgroup->parseConcatDynamic('rowdetail');
			
					$rsdet->movenext();
				}				
			}
			else
			{
					$tplgroup->assignDynamic('rowdetail',array(	
						'VNOD'			=> '',
						'VDETAIL' 		=> '',
						'VHARGA' 		=> '',
						'VDISCOUNT' 	=> '',
						'VSISA' 		=> '',					
					));			
					$tplgroup->parseConcatDynamic('rowdetail');
			}
			
			$totaltagihan = $rs->fields['total_tagihan'] +  $rs->fields['total_bpr_promo'];			
			$promo = $rs->fields['total_bpr_promo'] + $rs->fields['total_pay_promo'];			
			$wajib = $rs->fields['total_tagihan'] - $promo;
			
			$totharga 	+= $totaltagihan;			
			$totdisc 	+= $promo;
			$totsisa 	+= $wajib;
						
			$tpl->assignDynamic('rowgroup',array(
				'VNo' 			=> $no++,
				'VNamaPromo' 	=> $rs->fields['plname'],
				'VCard'			=> $rs->fields['pmcode'],
				'VRM'			=> $this->get_medical_record_id($rs->fields['pid']),
				'VNoReg'		=> $rs->fields['no_reg'],
				'VTanggalReg'	=> $dp->dbtstamp2stringlong($rs->fields['reg_date']),
				'VNamaPasien'	=> $rs->fields['name_real'],
				'VTotalTagihan' => ($is_excel == '1') ? $totaltagihan : $this->format_money($base,$totaltagihan),
				'VDiscountPromo' => ($is_excel == '1') ? $promo : $this->format_money($base,$promo),
				'VWajibBayar' 	=> ($is_excel == '1') ? $wajib : $this->format_money($base,$wajib),
				'DISPDET'		=> ($jenis_lap == 1 || $rs->fields['total_pay_promo']<>0) ? 'none' : '',
			));			
			$tpl->parseConcatDynamic('rowgroup');
			$tpldetail->emptyparsedpage();
			
			$rs->movenext();
		}
		
		$tpl->assign(array(
			'VTOTHARGA' 	=> ($is_excel == '1') ? $totharga : $this->format_money($base,$totharga),
			'VTOTDISCOUNT' 	=> ($is_excel == '1') ? $totdisc : $this->format_money($base,$totdisc),
			'VTOTSISA'	 	=> ($is_excel == '1') ? $totsisa : $this->format_money($base,$totsisa),
		));
		
		$this->tpl =& $tpl;
	}/*}}}*/

  function sub_show_report($base)/*{{{*/
  {
    $rep = 'sub_report_' . $this->get_var('reptype');
    if (method_exists($this,$rep))
    {
      return $this->$rep($base);
    }
    else
    {
      return $base->get_message_page('Report not found');
    }
  }/*}}}*/

  function sub_report_trial_balance_original($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('accrep_trial_balance_printable.html');
    $tpl->defineDynamicBlock(array('row'));
    //$tpl = $base->_get_tpl('accrep_trial_balance.html');
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));

    $tpl->Assign(array(
		  'VTHN'   => $ryear,
			'VBLN'  => $rmonth,
			'SID'      => MYSID,
			'VCURR'      => '',
    ));

    $sql = "
			SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
			FROM gl_period a
			WHERE 
			  DATE('$ryear-$rmonth-1') BETWEEN 
			  a.gpbegin AND a.gpend
			ORDER BY a.gpbegin DESC
				";
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      $tpl->Assign('row','');
      $this->tpl = $tpl;return;
    }

    $tpl->Assign(array(
		  'VAP'   => $rs->UserDate("{$rs->fields['gpbegin']}","M Y") . ' - ' . $rs->UserDate("{$rs->fields['gpend']}","M Y"),
      'PDF_URL'   => "?mod=accounting_report&cmd=report_trial_balance_pdf&ryear=$ryear&rmonth=$rmonth&" . MYSID,
      'CSV_URL'   => "?mod=accounting_report&cmd=report_trial_balance_csv&ryear=$ryear&rmonth=$rmonth&" . MYSID,
    ));

    $mymonth = intval($rmonth) - intval($rs->fields['month_begin']) + 1;
    if ($mymonth < 1)
    {
      $mymonth = 12 - intval($rs->fields['month_begin']) + intval($rmonth);
    }
    $curgpid = $rs->fields['gpid'];
    //real sql
    $sql = "
SELECT a.*,
  b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
FROM gl_summary a, gl_coa b, gl_period c
WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
  c.gpend=(
    SELECT MAX(d.gpend) 
    FROM gl_summary e,gl_period d 
    WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) 
ORDER BY b.coatid,b.level,b.coacode";
    /*
     $sql = "SELECT a.*,
     b.coatid,b.coacode,b.coaname,b.default_debet,b.period_reset
     FROM gl_summary a, gl_coa b
     WHERE a.coaid=b.coaid AND
     a.gpid=(SELECT MAX(d.gpid) FROM gl_period d WHERE d.gpend<=DATE('{$rs->fields['gpend']}'))
     ORDER BY b.coatid,b.level,b.coacode";
     */
    //echo "TEST: $sql <br>\n";
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    $i = 0;
    while (!$rs->EOF)
    {
      //print_r($rs->fields);echo "<br>\r\n";
      $bb = $this->calc_opening_bal($base,$mymonth,$rs,$curgpid);
      if ($curgpid != $rs->fields['gpid']) //prev acc.period values ...
      {
        if ($rs->fields['period_reset'] == 'f')
        {
          $eb = $bb;
        }
        else
        {
          $eb = 0; // P/L account is resetted on new period
          $bb = 0; // P/L account is resetted on new period
          $rs->moveNext();continue;
        }
        $cre = 0;
        $deb = 0;
      }
      else
      {
        $eb = $bb + $rs->fields['amount'.$mymonth];
        //echo "$eb = $bb + ".$rs->fields['amount'.$mymonth]." month: $mymonth<br>\r\n";
        $cre = $rs->fields['amount'.$mymonth.'_credit'];
        $deb = $rs->fields['amount'.$mymonth.'_debet'];
      }
      $i++;
      $tpl->assignDynamic('row', array(
			  'VNO'   => $i,
				'VCOA'  => $rs->fields['coacode'],
				'VDESC' => $rs->fields['coaname'],
				'SNORM' => $rs->fields['default_debet'] == 't' ? 'Dr':'Cr',
				'BBAL'  => $this->format_money($base,$bb),
				'EB'    => $this->format_money($base,$eb),
				'KRE'   => $this->format_money($base,$cre),
				'DEB'   => $this->format_money($base,$deb),
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    //echo "DEBUG:TESTTTTTTTTT $sql";
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_report_trial_balance($base, $is_excel=false, $from_cf_report = false)/*{{{*/
  {
//  	$base->db->debug = true;
	  //
	

	  set_time_limit(0);
	  $sql = "set statement_timeout=0";
	  $base->dbquery($sql);

	  //B: use_db_mirror
	  $this->_check_use_db_mirror($base);
	  if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
	  $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

	  $base->dbQuery("set statement_timeout=0"); // no timeout
	  $base->dbQuery("set work_mem to '1GB'"); // set work memory
	  }
	  //E: use_db_mirror

    //luki: auto balance ajalah
    loadclass('modules.accounting');
    $app = new Accounting($base,'_dummy');
    $app->sub_balance_ledger_tb($base,false,true);

    
    
    //$tpl = $base->_get_tpl('accrep_trial_balance.html');
   
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $tbtype = $this->get_var('tbtype');
    $tbreverse = $this->get_var('tbreverse');
    $show_all_coa = $this->get_var('all_coa');

    if ($is_excel)
    {
      $this->no_format_money = false;
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename="trial_balance_'.$ryear.'-'.$rmonth.'.xls"');
      $tpl = $base->_get_tpl('accrep_trial_balance_printable_xls.html');
    }else{
      $tpl = $base->_get_tpl('accrep_trial_balance_printable.html');
    }
    $tpl->defineDynamicBlock(array('row'));
     $this->_fill_static_report($base,$tpl);

    //STATIC PARAM
    $num_digit_group = 3;

    $header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);
    $tpl->Assign(array(
		  'VTHN'   => $ryear,
			'VBLN'  => $rmonth,
			'SID'      => MYSID,
			'VCURR'      => '',
      'header_print' => $header_print,
      'header_excel' => $header_excel
    ));

    // untuk bulan koreksi
    if($rmonth>12)
    	$rmonth_period = 12;
    else
    	$rmonth_period = $rmonth;

    $sql = "
    SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
    FROM gl_period a
    WHERE 
      --DATE('$ryear-$rmonth-1') BETWEEN       
      DATE('$ryear-$rmonth_period-1') BETWEEN 
      a.gpbegin AND a.gpend
    ORDER BY a.gpbegin DESC
      ";
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      $tpl->Assign('row','');
      $this->tpl = $tpl;return;
    }

    $tpl->Assign(array(
    	'VAP'   => $rs->UserDate("{$rs->fields['gpbegin']}","M Y") . ' - ' . $rs->UserDate("{$rs->fields['gpend']}","M Y"),
    	'PDF_URL'   => "?mod=accounting_report&cmd=report_trial_balance_pdf&ryear=$ryear&rmonth=$rmonth&tbtype=$tbtype&all_coa=$show_all_coa&" . MYSID,
    	'CSV_URL'   => "?mod=accounting_report&cmd=report_trial_balance_csv&ryear=$ryear&rmonth=$rmonth&tbtype=$tbtype&all_coa=$show_all_coa&" . MYSID,
    ));

    $mymonth = intval($rmonth) - intval($rs->fields['month_begin']) + 1;
    if ($mymonth < 1)
    {
      $mymonth = 12 - intval($rs->fields['month_begin']) + intval($rmonth);
    }
    $curgpid = $rs->fields['gpid'];
    //real sql

    if ($tbtype == '')
    {
      if ( $show_all_coa == 'yes' )
      {
        $sql = "SELECT a.*, b.coatid, b.coacode, b.coaname, b.default_debet, b.period_reset, b.default_account
				FROM gl_coa b
				LEFT JOIN (
					SELECT a.*
					FROM gl_summary a, gl_coa b, gl_period c
					WHERE b.coaid = a.coaid AND c.gpid = a.gpid
						AND c.gpend = (SELECT MAX(d.gpend)
							FROM gl_summary e, gl_period d
							WHERE d.gpid = e.gpid AND e.coaid = a.coaid AND d.gpend <= DATE('{$rs->fields['gpend']}'))
					) a ON b.coaid = a.coaid
				WHERE (CASE WHEN b.coatid = 3 THEN b.coacode NOT IN ('33000000', '34000000') ELSE 1 = 1 END)
				ORDER BY b.coacode";
      }
      else
      {
        $sql = "
        SELECT a.*,
          b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
        FROM gl_summary a, gl_coa b, gl_period c
        WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
          c.gpend=(
            SELECT MAX(d.gpend) 
            FROM gl_summary e,gl_period d 
            WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) 
        ORDER BY b.coacode";
      }
    }
    elseif ($tbtype == 'group')
    {
      	if ( $show_all_coa == 'yes' )
      	{
      		$sql = "SELECT a.*, b.coatid, b.coacode, b.coaname, b.default_debet, b.period_reset, b.default_account
					FROM gl_coa b
					LEFT JOIN (
						SELECT a.*
						FROM gl_summary a, gl_coa b, gl_period c
						WHERE b.coaid = a.coaid AND c.gpid = a.gpid
							AND c.gpend = (SELECT MAX(d.gpend)
								FROM gl_summary e, gl_period d
								WHERE d.gpid = e.gpid AND e.coaid = a.coaid AND d.gpend <= DATE('{$rs->fields['gpend']}'))
						) a ON b.coaid = a.coaid
					WHERE (CASE WHEN b.coatid = 3 THEN b.coacode NOT IN ('33000000', '34000000') ELSE 1 = 1 END)
					ORDER BY b.coacode";
      	}
      	else
      	{
      		$sql = "
		    SELECT a.*,
		      b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
		    FROM gl_summary a, gl_coa b, gl_period c
		    WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
		      c.gpend=(
		        SELECT MAX(d.gpend) 
		        FROM gl_summary e,gl_period d 
		        WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) 
		    ORDER BY b.coacode";
      	}
    }
    /*
     $sql = "SELECT a.*,
     b.coatid,b.coacode,b.coaname,b.default_debet,b.period_reset
     FROM gl_summary a, gl_coa b
     WHERE a.coaid=b.coaid AND
     a.gpid=(SELECT MAX(d.gpid) FROM gl_period d WHERE d.gpend<=DATE('{$rs->fields['gpend']}'))
     ORDER BY b.coatid,b.level,b.coacode";
     */
    //echo "TEST: $sql <br>\n";
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      $tpl->assign('row','');
      $this->tpl = $tpl;return;
    }
    $i = 0;
    $totdeb = $totcre = $totdebg = $totcreg = $bbg = $ebg = 0;
    $old_coagroup = '';
    while (!$rs->EOF)
    {
      //print subtotal
      $coagroup = substr($rs->fields['coacode'],0,$num_digit_group);
//			if($coagroup = 802) $coagroup = 802000;
      if (($i > 0) && ($old_coagroup <> $coagroup))
      {
//			echo $coagroup."<br>";
        //get coadetail
        $sql = "SELECT coacode,coaname FROM gl_coa WHERE coacode='{$old_coagroup}000000'";
        $rsd = $base->dbquery($sql);
        $coacode = $rsd->fields['coacode'];
        $coaname = $rsd->fields['coaname'];
        if ($rsd->EOF)
        {
          $coacode = $old_coagroup.'000000';
          $coaname = '';
        }
        /* ebg, bbg sudah di jml sesuai default_debetnya ...*/
        $tpl->assignDynamic('row', array(
          'VNO'   => '',
          'VCOA'  => $coacode,
          'VDESC' => '&nbsp;&nbsp;<B>SUBTOTAL '.$coaname.'</b>',
          'SNORM' => '',
          'BBAL'  => ($is_excel) ? number_format($bbg, 2, ',', '') : $this->format_money($base,$bbg,false,2),
          'EB'    => ($is_excel) ? number_format($ebg, 2, ',', '') : $this->format_money($base,$ebg,false,2),
          'KRE'   => ($is_excel) ? number_format($totcreg, 2, ',', '') : $this->format_money($base,$totcreg,false,2),
          'DEB'   => ($is_excel) ? number_format($totdebg, 2, ',', '') : $this->format_money($base,$totdebg,false,2),
        ));
        $tpl->parseConcatDynamic('row');

        if ($from_cf_report)
        {
          $this->arr_result[$coacode]['coaname'] = $coaname;
          $this->arr_result[$coacode]['bbg'] = $bbg;
          $this->arr_result[$coacode]['ebg'] = $ebg;
          $this->arr_result[$coacode]['totcreg'] = $totcreg;
          $this->arr_result[$coacode]['totdebg'] = $totdebg;
        }

        $old_coagroup = $coagroup;
        $totdebg = $totcreg = $bbg = $ebg = 0;
      }
      elseif ($old_coagroup=='')
      {
        $coagroup = substr($rs->fields['coacode'],0,$num_digit_group);
        $old_coagroup = $coagroup;
				//echo $old_coagroup."<br>";
      }

      //print_r($rs->fields);echo "<br>\r\n";
      $bb = $this->calc_opening_bal($base,$mymonth,$rs,$curgpid);
      if ($curgpid != $rs->fields['gpid']) //prev acc.period values ...
      {
        if ($rs->fields['period_reset'] == 'f')
        {
          $eb = $bb;
        }
        else if ( $show_all_coa == 'yes' ) # munculkan semua coa walaupun blm pernah ada transaksi
        {
          $eb = 0;
          $bb = 0;
        }
        else
        {
          $eb = 0; // P/L account is resetted on new period
          $bb = 0; // P/L account is resetted on new period
          $rs->moveNext();continue;
        }
        $cre = 0;
        $deb = 0;
      }
      else
      {
        $eb = $bb + $rs->fields['amount'.$mymonth];
        //echo "$eb = $bb + ".$rs->fields['amount'.$mymonth]." month: $mymonth<br>\r\n";
        $cre = $rs->fields['amount'.$mymonth.'_credit'];
        $deb = $rs->fields['amount'.$mymonth.'_debet'];
        $totdeb += $deb;
        $totcre += $cre;
      }

      $totdebg += $deb;
      $totcreg += $cre;
      if (($rs->fields['coatid'] == '1') && ($rs->fields['default_debet'] == 'f') && ($rs->fields['default_account']!='RETAINEDEARNING_ACCT'))
      {
        $bbg += (-1 * $bb);
        $ebg += (-1 * $eb);
      }
      else//default debet
      {
        $bbg += $bb;
        $ebg += $eb;
      }
/*
        //luki: harusnya minus
        if ($rs->fields['default_account']=='RETAINEDEARNING_ACCT')
        {
          $bb = $bb * -1;
          $eb = $eb * -1;
        }
*/
      $i++;
      if ($tbtype == '')
      {
        /* lihat dulu nilai normalnya ...*/
        if (($rs->fields['coatid'] == '1') && ($rs->fields['default_debet']=='f') && ($rs->fields['default_account']!='RETAINEDEARNING_ACCT'))
        {
          $bb = $bb * -1;
          $eb = $eb * -1;
        }

	$tglAkhir=$this->_tglAkhirBulan($base,$ryear,$rmonth);

        $rmonth_ledger = str_pad($rmonth, 2, "0", STR_PAD_LEFT);
        $href = "index.php?mod=accounting_noheader&cmd=overview_bs_list&subledger=&startdate=01-$rmonth_ledger-$ryear&enddate=$tglAkhir-$rmonth_ledger-$ryear&coaid={$rs->fields['coaid']}&coaid2={$rs->fields['coaid']}&rtype=undefined&rtype2=fast&is_posted=all&jurnal_tipe=normal&".MYSID;

        $tpl->assignDynamic('row', array(
          'VNO'   => $i,
          'VCOA'  => $rs->fields['coacode'],
          //'VDESC' => '&nbsp;'.$rs->fields['coaname'],
	  #'VDESC' => '&nbsp;<a href = "?mod=accounting_report_print&cmd=show_report&reptype=overview_ledger&is_excel=0&ryear='.$ryear.'&rmonth='.$rmonth.'&gpid=10&coaid='.$rs->fields['coaid'].'&coaid2='.$rs->fields['coaid'].'&tbtype='.$tbtype.'&startdate=01-'.$rmonth.'-'.$ryear.'&enddate='.$tglAkhir.'-'.$rmonth.'-'.$ryear.'&'.MYSID.'&cctype=&show_coa=&eyear=2014&emonth1=7&emonth2=7&is_penunjang=1" onClick="NewWindow(this.href,\'detail\',\'1050\',\'700\',\'yes\');return false;">'.$rs->fields['coaname'].'</a>',
          'VDESC' => '&nbsp;<a href = "'.$href.'" onClick="NewWindow(this.href, \'test\', \'1050\', \'700\', \'yes\'); return false;">'.$rs->fields['coaname'].'</a>',
          'SNORM' => $rs->fields['default_debet'] == 't' ? 'Dr':'Cr',
          // 'BBAL'  => $this->format_money($base,$bb,false,2),
          // 'EB'    => $this->format_money($base,$eb,false,2),
          // 'KRE'   => $this->format_money($base,$cre,false,2),
          // 'DEB'   => $this->format_money($base,$deb,false,2),
          'BBAL'  => ($is_excel) ? number_format($bb, 2, ',', '') : $this->format_money($base,$bb,false,2),
          'EB'    => ($is_excel) ? number_format($eb, 2, ',', '') : $this->format_money($base,$eb,false,2),
          'KRE'   => ($is_excel) ? number_format($cre, 2, ',', '') : $this->format_money($base,$cre,false,2),
          'DEB'   => ($is_excel) ? number_format($deb, 2, ',', '') : $this->format_money($base,$deb,false,2),
        ));
        $tpl->parseConcatDynamic('row');
      }
      $rs->moveNext();
    }

    //last subtot
    if ($i > 0)
    {
      //print subtotal
      //get coadetail
      $sql = "SELECT coacode,coaname FROM gl_coa WHERE coacode='{$old_coagroup}000000'";
      $rsd = $base->dbquery($sql);
      $coacode = $rsd->fields['coacode'];
      $coaname = $rsd->fields['coaname'];
      if ($rsd->EOF)
      {
        $coacode = $old_coagroup.'000000';
        $coaname = '';
      }

/*	if($totcre==$totdeb)
	{
		$selisih=0;
		
	}
	else
	{
		$selisih=$totcre-$totdeb;
		if ($selisih < 0)
		   $totcre = $totcre + abs($selisih);
		else
		   $totdeb = $totdeb + abs($selisih);
	}*/

      /* ebg, bbg sudah di jml sesuai default_debetnya ...*/
      $tpl->assignDynamic('row', array(
          'VNO'   => '',
          'VCOA'  => $coacode,
          'VDESC' => '&nbsp;&nbsp;<B>SUBTOTAL '.$coaname.'</b>',
          'SNORM' => '',
          // 'BBAL'  => $this->format_money($base,$bbg,false,2),
          // 'EB'    => $this->format_money($base,$ebg,false,2),
          // 'KRE'   => $this->format_money($base,$totcreg,false,2),
          // 'DEB'   => $this->format_money($base,$totdebg,false,2),
          'BBAL'  => ($is_excel) ? number_format($bbg, 2, ',', '') : $this->format_money($base,$bbg,false,2),
          'EB'    => ($is_excel) ? number_format($ebg, 2, ',', '') : $this->format_money($base,$ebg,false,2),
          'KRE'   => ($is_excel) ? number_format($totcreg, 2, ',', '') : $this->format_money($base,$totcreg,false,2),
          'DEB'   => ($is_excel) ? number_format($totdebg, 2, ',', '') : $this->format_money($base,$totdebg,false,2),
      ));
      $tpl->parseConcatDynamic('row');

    }

    //SUBTOTAL
    $tpl->assignDynamic('row', array(
			  'VNO'   => '',
				'VCOA'  => '',
				'VDESC' => '<b>S U B T O T A L</b>',
				'SNORM' => '',
				'BBAL'  => '',
				'EB'    => '',
				// 'KRE'   => $this->format_money($base,$totcre,false,2),
				// 'DEB'   => $this->format_money($base,$totdeb,false,2),
				'KRE'   => ($is_excel) ? number_format($totcre, 2, ',', '') : $this->format_money($base,$totcre,false,2),
				'DEB'   => ($is_excel) ? number_format($totdeb, 2, ',', '') : $this->format_money($base,$totdeb,false,2),
    ));
    $tpl->parseConcatDynamic('row');

    if ($is_excel)
    {
      $tpl->echoParsedPage();
      exit;
    }

    //echo "DEBUG:TESTTTTTTTTT $sql";

    if($this->use_db_mirror == 't') {
            $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
            $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
            $base->db = $db; // kembalikan variabel $base->db ke state awal
    }

    $this->tpl =& $tpl;


  }/*}}}*/

  function sub_report_trial_balance_aslii($base, $is_excel=false, $from_cf_report = false)/*{{{*/
  {
    //luki: auto balance ajalah
    loadclass('modules.accounting');
    $app = new Accounting($base,'_dummy');
    $app->sub_balance_ledger_tb($base,false,true);

    $tpl = $base->_get_tpl('accrep_trial_balance_printable.html');
    $tpl->defineDynamicBlock(array('row'));
    //$tpl = $base->_get_tpl('accrep_trial_balance.html');
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $tbtype = $this->get_var('tbtype');
    $tbreverse = $this->get_var('tbreverse');

    if ($is_excel)
    {
      $this->no_format_money = true;
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename="trial_balance_'.$ryear.'-'.$rmonth.'.xls"');
    }

    //STATIC PARAM
    $num_digit_group = 3;

    $tpl->Assign(array(
		  'VTHN'   => $ryear,
			'VBLN'  => $rmonth,
			'SID'      => MYSID,
			'VCURR'      => '',
    ));

    $sql = "
    SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
    FROM gl_period a
    WHERE 
      DATE('$ryear-$rmonth-1') BETWEEN 
      a.gpbegin AND a.gpend
    ORDER BY a.gpbegin DESC
      ";
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      $tpl->Assign('row','');
      $this->tpl = $tpl;return;
    }

    $tpl->Assign(array(
		  'VAP'   => $rs->UserDate("{$rs->fields['gpbegin']}","M Y") . ' - ' . $rs->UserDate("{$rs->fields['gpend']}","M Y"),
      'PDF_URL'   => "?mod=accounting_report&cmd=report_trial_balance_pdf&ryear=$ryear&rmonth=$rmonth&" . MYSID,
      'CSV_URL'   => "?mod=accounting_report&cmd=report_trial_balance_csv&ryear=$ryear&rmonth=$rmonth&tbtype=$tbtype&" . MYSID,
    ));

    $mymonth = intval($rmonth) - intval($rs->fields['month_begin']) + 1;
    if ($mymonth < 1)
    {
      $mymonth = 12 - intval($rs->fields['month_begin']) + intval($rmonth);
    }
    $curgpid = $rs->fields['gpid'];
    //real sql
    if ($tbtype == '')
    {
      $sql = "
    SELECT a.*,
      b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
    FROM gl_summary a, gl_coa b, gl_period c
    WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
      c.gpend=(
        SELECT MAX(d.gpend) 
        FROM gl_summary e,gl_period d 
        WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) 
    ORDER BY b.coacode";
    }
    elseif ($tbtype == 'group')
    {
      $sql = "
    SELECT a.*,
      b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
    FROM gl_summary a, gl_coa b, gl_period c
    WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
      c.gpend=(
        SELECT MAX(d.gpend) 
        FROM gl_summary e,gl_period d 
        WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) 
    ORDER BY b.coacode";

    }
    /*
     $sql = "SELECT a.*,
     b.coatid,b.coacode,b.coaname,b.default_debet,b.period_reset
     FROM gl_summary a, gl_coa b
     WHERE a.coaid=b.coaid AND
     a.gpid=(SELECT MAX(d.gpid) FROM gl_period d WHERE d.gpend<=DATE('{$rs->fields['gpend']}'))
     ORDER BY b.coatid,b.level,b.coacode";
     */
    //echo "TEST: $sql <br>\n";
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      $tpl->assign('row','');
      $this->tpl = $tpl;return;
    }
    $i = 0;
    $totdeb = $totcre = $totdebg = $totcreg = $bbg = $ebg = 0;
    $old_coagroup = '';
    while (!$rs->EOF)
    {
      //print subtotal
      $coagroup = substr($rs->fields['coacode'],0,$num_digit_group);
      if (($i > 0) && ($old_coagroup <> $coagroup))
      {
        //get coadetail
        $sql = "SELECT coacode,coaname FROM gl_coa WHERE coacode='{$old_coagroup}000'";
        $rsd = $base->dbquery($sql);
        $coacode = $rsd->fields['coacode'];
        $coaname = $rsd->fields['coaname'];
        if ($rsd->EOF)
        {
          $coacode = $old_coagroup.'000';
          $coaname = '';
        }
        /* ebg, bbg sudah di jml sesuai default_debetnya ...*/
        $tpl->assignDynamic('row', array(
          'VNO'   => '',
          'VCOA'  => $coacode,
          'VDESC' => '&nbsp;&nbsp;<B>SUBTOTAL '.$coaname.'</b>',
          'SNORM' => '',
          'BBAL'  => $this->format_money($base,$bbg,false,2),
          'EB'    => $this->format_money($base,$ebg,false,2),
          'KRE'   => $this->format_money($base,$totcreg,false,2),
          'DEB'   => $this->format_money($base,$totdebg,false,2),
        ));
        $tpl->parseConcatDynamic('row');

        if ($from_cf_report)
        {
          $this->arr_result[$coacode]['coaname'] = $coaname;
          $this->arr_result[$coacode]['bbg'] = $bbg;
          $this->arr_result[$coacode]['ebg'] = $ebg;
          $this->arr_result[$coacode]['totcreg'] = $totcreg;
          $this->arr_result[$coacode]['totdebg'] = $totdebg;
        }

        $old_coagroup = $coagroup;
        $totdebg = $totcreg = $bbg = $ebg = 0;
      }
      elseif ($old_coagroup=='')
      {
        $coagroup = substr($rs->fields['coacode'],0,$num_digit_group);
        $old_coagroup = $coagroup;
      }

      //print_r($rs->fields);echo "<br>\r\n";
      $bb = $this->calc_opening_bal($base,$mymonth,$rs,$curgpid);
      if ($curgpid != $rs->fields['gpid']) //prev acc.period values ...
      {
        if ($rs->fields['period_reset'] == 'f')
        {
          $eb = $bb;
        }
        else
        {
          $eb = 0; // P/L account is resetted on new period
          $bb = 0; // P/L account is resetted on new period
          $rs->moveNext();continue;
        }
        $cre = 0;
        $deb = 0;
      }
      else
      {
        $eb = $bb + $rs->fields['amount'.$mymonth];
        //echo "$eb = $bb + ".$rs->fields['amount'.$mymonth]." month: $mymonth<br>\r\n";
        $cre = $rs->fields['amount'.$mymonth.'_credit'];
        $deb = $rs->fields['amount'.$mymonth.'_debet'];
        $totdeb += $deb;
        $totcre += $cre;
      }

      $totdebg += $deb;
      $totcreg += $cre;
      if (($rs->fields['default_debet'] == 'f') && ($rs->fields['default_account']!='RETAINEDEARNING_ACCT'))
      {
        $bbg += (-1 * $bb);
        $ebg += (-1 * $eb);
      }
      else//default debet
      {
        $bbg += $bb;
        $ebg += $eb;
      }
/*
        //luki: harusnya minus
        if ($rs->fields['default_account']=='RETAINEDEARNING_ACCT')
        {
          $bb = $bb * -1;
          $eb = $eb * -1;
        }
*/
      $i++;
      if ($tbtype == '')
      {
        /* lihat dulu nilai normalnya ...*/
        if (($rs->fields['default_debet']=='f') && ($rs->fields['default_account']!='RETAINEDEARNING_ACCT'))
        {
          $bb = $bb * -1;
          $eb = $eb * -1;
        }

	$tglAkhir=$this->_tglAkhirBulan($base,$ryear,$rmonth);

        $rmonth_ledger = str_pad($rmonth, 2, "0", STR_PAD_LEFT);
        $href = "?mod=accounting_noheader&cmd=overview_bs_list&subledger=&startdate=01-$rmonth_ledger-$ryear&enddate=$tglAkhir-$rmonth_ledger-$ryear&coaid={$rs->fields['coaid']}&coaid2={$rs->fields['coaid']}&rtype=undefined&rtype2=fast&is_posted=all&jurnal_tipe=normal&".MYSID;

        $tpl->assignDynamic('row', array(
          'VNO'   => $i,
          'VCOA'  => $rs->fields['coacode'],
          //'VDESC' => '&nbsp;'.$rs->fields['coaname'],
	  #'VDESC' => '&nbsp;<a href = "?mod=accounting_report_print&cmd=show_report&reptype=overview_ledger&is_excel=0&ryear='.$ryear.'&rmonth='.$rmonth.'&gpid=10&coaid='.$rs->fields['coaid'].'&coaid2='.$rs->fields['coaid'].'&tbtype='.$tbtype.'&startdate=01-'.$rmonth.'-'.$ryear.'&enddate='.$tglAkhir.'-'.$rmonth.'-'.$ryear.'&'.MYSID.'&cctype=&show_coa=&eyear=2014&emonth1=7&emonth2=7&is_penunjang=1" onClick="NewWindow(this.href,\'detail\',\'1050\',\'700\',\'yes\');return false;">'.$rs->fields['coaname'].'</a>',
          'VDESC' => '&nbsp;<a href = "'.$href.'" onClick="NewWindow(this.href, \'test\', \'1050\', \'700\', \'yes\'); return false;">'.$rs->fields['coaname'].'</a>',
          'SNORM' => $rs->fields['default_debet'] == 't' ? 'Dr':'Cr',
          'BBAL'  => $this->format_money($base,$bb,false,2),
          'EB'    => $this->format_money($base,$eb,false,2),
          'KRE'   => $this->format_money($base,$cre,false,2),
          'DEB'   => $this->format_money($base,$deb,false,2),
        ));
        $tpl->parseConcatDynamic('row');
      }
      $rs->moveNext();
    }

    //last subtot
    if ($i > 0)
    {
      //print subtotal
      //get coadetail
      $sql = "SELECT coacode,coaname FROM gl_coa WHERE coacode='{$old_coagroup}000'";
      $rsd = $base->dbquery($sql);
      $coacode = $rsd->fields['coacode'];
      $coaname = $rsd->fields['coaname'];
      if ($rsd->EOF)
      {
        $coacode = $old_coagroup.'000';
        $coaname = '';
      }

/*	if($totcre==$totdeb)
	{
		$selisih=0;
		
	}
	else
	{
		$selisih=$totcre-$totdeb;
		if ($selisih < 0)
		   $totcre = $totcre + abs($selisih);
		else
		   $totdeb = $totdeb + abs($selisih);
	}*/

      /* ebg, bbg sudah di jml sesuai default_debetnya ...*/
      $tpl->assignDynamic('row', array(
          'VNO'   => '',
          'VCOA'  => $coacode,
          'VDESC' => '&nbsp;&nbsp;<B>SUBTOTAL '.$coaname.'</b>',
          'SNORM' => '',
          'BBAL'  => $this->format_money($base,$bbg,false,2),
          'EB'    => $this->format_money($base,$ebg,false,2),
          'KRE'   => $this->format_money($base,$totcreg,false,2),
          'DEB'   => $this->format_money($base,$totdebg,false,2),
      ));
      $tpl->parseConcatDynamic('row');

    }

    //SUBTOTAL
    $tpl->assignDynamic('row', array(
			  'VNO'   => '',
				'VCOA'  => '',
				'VDESC' => '<b>S U B T O T A L</b>',
				'SNORM' => '',
				'BBAL'  => '',
				'EB'    => '',
				'KRE'   => $this->format_money($base,$totcre,false,2),
				'DEB'   => $this->format_money($base,$totdeb,false,2),
    ));
    $tpl->parseConcatDynamic('row');

    if ($is_excel)
    {
      $tpl->echoParsedPage();
      exit;
    }

    //echo "DEBUG:TESTTTTTTTTT $sql";

    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_report_trial_balance_pdf($base)/*{{{*/
  {
    loadClass('fpdf');
    loadClass('fpdf.terareport_fpdf');
    $pdf = new terareport_fpdf($base->db,'L','pt','A4');
    $pdf->SetMargins(40,40,40);

    $pdf->SetFont('Arial','',9);
    $pdf->AliasNbPages();

    $col = array(
                 'No.',
                 'COA',
                 'Description',
                 'Cr/Dr Position',
                 'Beginning Balance',
                 'Debit',
                 'Credit',
                 'Ending Balance'
                 );
                 $pdf->tablewidths = array(27,40,150,40,120,120,120,120);
                 $pdf->numFields = 8;


                 $attr=array('titleFontSize'=>9,'titleText'=>'Trial Balance');

                 $ryear = $this->get_var('ryear',date('Y'));
                 $rmonth = $this->get_var('rmonth',date('m'));

                 $sql = "
SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
FROM gl_period a
WHERE 
  DATE('$ryear-$rmonth-1') BETWEEN 
  a.gpbegin AND a.gpend
ORDER BY a.gpbegin DESC
	";

                 $rs = $base->dbQuery($sql);
                 if ($rs->EOF)
                 {
                   //todo: what to do ?
                   //$pdf->Cell(90,90,'aas asdas',1,'','C');
                   //$pdf->Report('',false,$attr);
                   $pdf->run();
                   $pdf->output();
                   exit;
                 }

                 //more titles
                 $pdf->more_titles = $this->_fill_static_report_pdf($base,$rmonth,$ryear,$rs->UserDate("{$rs->fields['gpbegin']}","M Y") . ' - ' . $rs->UserDate("{$rs->fields['gpend']}","M Y"));

                 $mymonth = intval($rmonth) - intval($rs->fields['month_begin']) + 1;
                 if ($mymonth < 1)
                 {
                   $mymonth = 12 - intval($rs->fields['month_begin']) + intval($rmonth);
                 }
                 $curgpid = $rs->fields['gpid'];

                 //real sql
                 $sql = "
SELECT a.*,
  b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
FROM gl_summary a, gl_coa b, gl_period c
WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
  c.gpend=(
    SELECT MAX(d.gpend) 
    FROM gl_summary e,gl_period d 
    WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) 
ORDER BY b.coatid,b.level,b.coacode";
                 //echo "TEST: $sql <br>\n";

                 $datas = array();
                 $datas['fetchField'] = array();
                 foreach($col as $kk=>$vv)
                 {
                   $datas['fetchField'][$kk] = new dummy_field($col[$kk],'C',$pdf->tablewidths[$kk]);
                 }

                 $rs = $base->dbQuery($sql);
                 $i = 0;
                 while (!$rs->EOF)
                 {
                   $bb = $this->calc_opening_bal($base,$mymonth,$rs,$curgpid);
                   if ($curgpid != $rs->fields['gpid']) //prev acc.period values ...
                   {
                     if ($rs->fields['period_reset'] == 'f')
                     {
                       $eb = $bb;
                     }
                     else
                     {
                       $eb = 0; // P/L account is resetted on new period
                       $bb = 0; // P/L account is resetted on new period
                       $rs->moveNext();continue;
                     }
                     $cre = 0;
                     $deb = 0;
                   }
                   else
                   {
                     $eb = $bb + $rs->fields['amount'.$mymonth];
                     $cre = $rs->fields['amount'.$mymonth.'_credit'];
                     $deb = $rs->fields['amount'.$mymonth.'_debet'];
                   }
                   $i++;
                   /*
                    $tpl->assignDynamic('row', array(
                    'VNO'   => $i,
                    'VCOA'  => $rs->fields['coacode'],
                    'VDESC' => $rs->fields['coaname'],
                    'SNORM' => $rs->fields['default_debet'] == 't' ? 'Dr':'Cr',
                    'BBAL'  => $this->format_money($base,$bb),
                    'EB'    => $this->format_money($base,$eb),
                    'KRE'   => $this->format_money($base,$cre),
                    'DEB'   => $this->format_money($base,$deb),
                    ));
                    */
                   $datas['data'][] = array($i,
                   $rs->fields['coacode'],
                   $rs->fields['coaname'],
                   $rs->fields['default_debet'] == 't' ? 'Dr':'Cr',
                   $this->format_money($base,$bb),
                   $this->format_money($base,$deb),
                   $this->format_money($base,$cre),
                   $this->format_money($base,$eb),
                   );

                   $rs->moveNext();
                 }
                 //print_r($datas);exit;

                 $pdf->result = $datas;
                 $pdf->report('',false,$attr);
                 $pdf->run();
                 $pdf->output();
                 //print_r($pdf);exit;
                 exit;
  }/*}}}*/

  function sub_report_trial_balance_csv($base,$return_array=false)/*{{{*/
  {
    ///////////////////COBA MAKE XLS HTML AJA /////////////
    if (!$return_array)
    {
      return $this->sub_report_trial_balance($base,true);
    }
    else
    {
      return $this->sub_report_trial_balance_csv_old($base,$return_array);
    }
  }/*}}}*/

  function sub_report_trial_balance_csv_old($base,$return_array=false)/*{{{*/
  {
    $sep = ";";
    loadClass('bs_csvutil');
    $bs = new Bs_CsvUtil;
    //$tpl = $base->_get_tpl('accrep_trial_balance_printable.html');
    //$this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));

    $col = array(
                 'No.',
                 'COA',
                 'Description',
                 'Cr/Dr Position',
                 'Beginning Balance',
                 'Debit',
                 'Credit',
                 'Ending Balance'
                 );


                 $sql = "
SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
FROM gl_period a
WHERE 
  DATE('$ryear-$rmonth-1') BETWEEN 
  a.gpbegin AND a.gpend
ORDER BY a.gpbegin DESC
	";
                 $rs = $base->dbQuery($sql);
                 if ($rs->EOF)
                 {
                   if (!$return_array)
                   {
                     //todo: what to do ?
                     $ret = $bs->arrayToCsvString($col,$sep);
                     header('Content-type: application/csv');
                     header('Content-disposition: inline; filename=trial_balance_'.$ryear.'_'.$rmonth.'.csv');
                     echo $ret;exit;
                   }
                   else
                   {
                     return $col;
                   }
                 }

                 /*
                  $tpl->Assign(array(
                  'VAP'   => $rs->UserDate("{$rs->fields['gpbegin']}","M Y") . ' - ' . $rs->UserDate("{$rs->fields['gpend']}","M Y"),
                  'PDF_URL'   => "?mod=accounting_report&cmd=report_trial_balance_pdf&ryear=$ryear&rmonth=$rmonth&" . MYSID,
                  'PDF_URL'   => "?mod=accounting_report&cmd=report_trial_balance_csv&ryear=$ryear&rmonth=$rmonth&" . MYSID,
                  ));
                  */

                 $mymonth = intval($rmonth) - intval($rs->fields['month_begin']) + 1;
                 if ($mymonth < 1)
                 {
                   $mymonth = 12 - intval($rs->fields['month_begin']) + intval($rmonth);
                 }
                 $curgpid = $rs->fields['gpid'];
                 //real sql
                 $sql = "
SELECT a.*,
  b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
FROM gl_summary a, gl_coa b, gl_period c
WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
  c.gpend=(
    SELECT MAX(d.gpend) 
    FROM gl_summary e,gl_period d 
    WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) 
ORDER BY b.coacode";
                 /*
                  $sql = "SELECT a.*,
                  b.coatid,b.coacode,b.coaname,b.default_debet,b.period_reset
                  FROM gl_summary a, gl_coa b
                  WHERE a.coaid=b.coaid AND
                  a.gpid=(SELECT MAX(d.gpid) FROM gl_period d WHERE d.gpend<=DATE('{$rs->fields['gpend']}'))
                  ORDER BY b.coatid,b.level,b.coacode";
                  */
                 //echo "TEST: $sql <br>\n";
                 $datas = array();
                 $datas[] = $col;
                 $rs = $base->dbQuery($sql);
                 $i = 0;
                 while (!$rs->EOF)
                 {
                   $bb = $this->calc_opening_bal($base,$mymonth,$rs,$curgpid);
                   if ($curgpid != $rs->fields['gpid']) //prev acc.period values ...
                   {
                     if ($rs->fields['period_reset'] == 'f')
                     {
                       $eb = $bb;
                     }
                     else
                     {
                       $eb = 0; // P/L account is resetted on new period
                       $bb = 0; // P/L account is resetted on new period
                       $rs->moveNext();continue;
                     }
                     $cre = 0;
                     $deb = 0;
                   }
                   else
                   {
                     $eb = $bb + $rs->fields['amount'.$mymonth];
                     $cre = $rs->fields['amount'.$mymonth.'_credit'];
                     $deb = $rs->fields['amount'.$mymonth.'_debet'];
                   }
                   $i++;
                   if ($rs->fields['default_debet']=='f')
                   {
                     $bb = $bb * -1;
                     $eb = $eb * -1;
                   }
                   $datas[] = array($i,
                   $rs->fields['coacode'],
                   $rs->fields['coaname'],
                   $rs->fields['default_debet'] == 't' ? 'Dr':'Cr',
                   round($bb,2),
                   round($deb,2),
                   round($cre,2),
                   round($eb,2),
                   );

                   $rs->moveNext();
                 }

                 if (!$return_array)
                 {
                   $ret = $bs->arrayToCsvString($datas,$sep);
                   header('Content-type: application/csv');
                   header('Content-disposition: inline; filename=trial_balance'.$ryear.'_'.$rmonth.'.csv');
                   echo $ret;exit;
                 }
                 else
                 {
                   return $datas;
                 }
  }/*}}}*/

  //-----------------------------------------------
  //teramedikv3
  function sub_report_trial_balance_csv_daily($base)/*{{{*/
  {
    //$base->db->debug = true;

    $base->dbSetMode(ADODB_FETCH_ASSOC);
    $orig_startdate = $this->get_var('startdate',date('d-m-Y'));
    $orig_enddate = $this->get_var('enddate',date('d-m-Y'));

    //check, tahun harus sama
    $c0 = explode('-',$orig_startdate);
    $c1 = explode('-',$orig_enddate);
    if (intval($c0[2])!=intval($c1[2]))
    {
      $this->tpl = $base->getMessagePage($base->getLang("CANCELLED: Dates must in the same year. {$c0[2]} != {$c1[2]}"));return;
    }

    //$datas = $this->sub_report_trial_balance_csv($base,true);
    //print_r($datas); [0] => No. [1] => COA [2] => Description [3] => Cr/Dr Position [4] => Beginning Balance [5] => Debit [6] => Credit [7] => Ending Balance
    $col0 = array(
                 'No.',
                 'COA',
                 'Description',
                 'Cr/Dr Position',
                 'Beginning Balance',
                 'Debit',
                 'Credit',
                 'Ending Balance'
                 );





                 $cache_expired = -1;
                 $ahref0 = "A";
                 $header_print = $this->temp_kop_surat($base);

                 if ($this->get_var('xls')=='yes')
                 {
                   header('content-type: application/vnd.ms-excel');
                   header('Content-Disposition: attachment; '.
        "filename=TB_DAILY_{$orig_startdate}_{$orig_enddate}".'.xls');
                   $this->no_format_money = true;
                   $ahref0 = "TMPA";
                   $cache_expired = 360*100;
                   $header_print = '<b>' . $this->temp_kop_excel($base) . '</b> - ';
                 }

                 $dp = new dateparse;

                 $startdate = $dp->iddate2isodate($orig_startdate);
                 $enddate = $dp->iddate2isodate($orig_enddate);

                 $sep = ";";
                 loadClass('bs_csvutil');
                 $bs = new Bs_CsvUtil;


                 //real sql
                 $sql = " SELECT c.coacode,c.coaname,c.default_debet,
      --beginning balance coa non p/l
      SUM(CASE WHEN DATE(a.trans_date) < '$startdate' AND coatid < 4 THEN (b.debet-b.credit) ELSE 0 END) AS bbalcoa,
      --beginning balance coa p/l
      SUM(CASE WHEN DATE_TRUNC('year',a.trans_date)=DATE_TRUNC('year',DATE('$startdate')) AND DATE(a.trans_date) < '$startdate' AND coatid >= 4 THEN (b.debet-b.credit) ELSE 0 END) AS bbalcoapl,
      ---transaction debet
      SUM(CASE WHEN DATE(a.trans_date) BETWEEN '$startdate' AND '$enddate' THEN b.debet ELSE 0 END) AS debet,
      ---transaction credit
      SUM(CASE WHEN DATE(a.trans_date) BETWEEN '$startdate' AND '$enddate' THEN b.credit ELSE 0 END) AS credit
    				 FROM gl_trans a,gl_transdetail b, gl_coa c
    				 WHERE a.gltid=b.gltid AND b.coaid=c.coaid
    						AND DATE(a.trans_date) <= '$enddate'
                AND a.is_posted='t'
            GROUP BY c.coacode,c.coaname,c.default_debet
            ORDER BY c.coacode
                ";
                 //die($sql);

                 if ($this->get_var('xls')!='yes')
                 {
                   @$base->db->CacheFlush($sql);
                 }
                 //echo "DEBUG: cache_expired=$cache_expired<br>";
                 //$arr = $base->db->CacheGetAll($sql);

                 $newdatas = array();
                 //$newdatas[] = $col0;

                 $rs = $base->db->CacheExecute($sql);
                 $i = 0;
                 $totdeb=$totcre=0;
                 if ($rs)
                 while (!$rs->EOF)
                 {
                   $i++;
                   $col = array(
                   $i,//'No.',
                   $rs->fields['coacode'],//'COA',
                   $rs->fields['coaname'],//'Description',
                   ($rs->fields['default_debet']=='t') ? 'Dr':'Cr',//'Cr/Dr Position',
                   ($rs->fields['bbalcoapl']==0) ? $this->format_money($base,$rs->fields['bbalcoa']):$this->format_money($base,$rs->fields['bbalcoapl']),//'Beginning Balance',
                   $this->format_money($base,$rs->fields['debet']),//'Debit',
                   $this->format_money($base,$rs->fields['credit']) ,//'Credit',
                   $this->format_money($base,$rs->fields['bbalcoa']+$rs->fields['bbalcoapl']+$rs->fields['debet']-$rs->fields['credit']) //'Ending Balance'
                   );

                   $newdatas[] = $col;
                   $totdeb += $rs->fields['debet'];
                   $totcre += $rs->fields['credit'];
                   $rs->moveNext();
                 }
                   $col = array(
                   '',//'No.',
                   '',//'COA',
                   'SUBTOTAL',//'Description',
                   '',//'Cr/Dr Position',
                   '',//'Beginning Balance',
                   $this->format_money($base,$totdeb),//'Debit',
                   $this->format_money($base,$totcre) ,//'Credit',
                   '' //'Ending Balance'
                   );

                   $newdatas[] = $col;

                 //$this->my_print_r($newdatas);


                 /*
                  $i = 0;
                  foreach ($datas as $k=>$v)
                  {
                  $i++;
                  //cari trans
                  $debet = 0;
                  $credit = 0;
                  foreach ($arr as $kk=>$vv)
                  {
                  if ($vv['coacode']==$v[1])
                  {
                  $debet = $vv['debet'];
                  $credit = $vv['credit'];
                  //echo "{$vv['coacode']}::";
                  break 1;
                  }
                  }

                  if ($mov == '') $mov = 0;
                  $newdatas[] = array($i,$v[1],$v[2],$v[3],$this->format_money($base,$v[4]),$this->format_money($base,$debet),$this->format_money($base,$credit),$this->format_money($base,($v[4]+$debet-$credit)));
                  //$newdatas[] = array($i,$datas[1],$datas[2],$datas[3],$datas[4]);
                  }
                  */
                  

                 require_once(KCFG_CLASSDIR.'adodb/tohtml.inc.php');
                 echo "<html>
<head>
<title>Sistem Informasi Rumah Sakit</title>
<meta http-equiv=\"Content-Type\" content=\"text/html; charset=iso-8859-1\">
  <style type=\"text/css\">
      @import url(\"assets/styles/reset.css\");
      @import url(\"assets/styles/frame.css\");
    </style>
  <style type=\"text/css\" media=\"print\">
      @import url(\"assets/styles/print.css\");
    </style>
    
    <script language=\"JavaScript\" src=\"images/popUp.js\"></script>
</head>
                   
                   <body>
                   {$header_print}
                   \r\n<b>TB DAILY from {$orig_startdate} to {$orig_enddate} <{$ahref0} href='?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')
                 ."&reptype=".$this->get_var('reptype')."&xls=yes&startdate=$orig_startdate&enddate=$orig_enddate&".MYSID."'>[XLS]</{$ahref0}></b><br /><div class=\"print\">";
                 arr2html($newdatas,'cellpadding=2 cellspacing=2 border=1 style="border-collapse:collapse"',$col0);
                 echo "\r\n</div>\r\n</body></html>\r\n";
                 exit;

                 /*
                  $ret = $bs->arrayToCsvString($datas,$sep);
                  header('Content-type: application/csv');
                  header('Content-disposition: inline; filename=trial_balance'.$ryear.'_'.$rmonth.'.csv');
                  echo $ret;exit;
                  */

  }/*}}}*/


  function sub_report_trial_balance_csv_daily_error($base)/*{{{*/
  {
    //$base->db->debug = true;

    $base->dbSetMode(ADODB_FETCH_ASSOC);
    $orig_startdate = $this->get_var('startdate',date('d-m-Y'));
    $orig_enddate = $this->get_var('enddate',date('d-m-Y'));

    $reverse = $this->get_var('tbreverse');

    //check, bulan/tahun harus sama
    $c0 = explode('-',$orig_startdate);
    $c1 = explode('-',$orig_enddate);

    /*
     if ((intval($c0[1])!=intval($c1[1])) || (intval($c0[2])!=intval($c1[2])))
     {
     $this->tpl = $base->getMessagePage($base->getLang("CANCELLED: Dates must in the same month and year.intval($c0[1])!=intval($c1[1]) intval($c0[2])!=intval($c1[2]))"));return;
     }
     */

    //cari beginning via tb biasa
    $this->Q['ryear'] = intval($c0[2]);
    $this->Q['rmonth'] = intval($c0[1]);

    $datas = $this->sub_report_trial_balance_csv($base,true);
    //print_r($datas); [0] => No. [1] => COA [2] => Description [3] => Cr/Dr Position [4] => Beginning Balance [5] => Debit [6] => Credit [7] => Ending Balance
    $cache_expired = -1;
    $ahref0 = "A";

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        "filename=TB_DAILY_{$orig_startdate}_{$orig_enddate}".'.xls');
      $this->no_format_money = true;
      $ahref0 = "TMPA";
      $cache_expired = 360*100;
    }

    $dp = new dateparse;

    $startdate = $dp->iddate2isodate($orig_startdate);
    $enddate = $dp->iddate2isodate($orig_enddate);

    $sep = ";";
    loadClass('bs_csvutil');
    $bs = new Bs_CsvUtil;

    $col = array(
                 'No.',
                 'COA',
                 'Description',
                 'Cr/Dr Position',
                 'Beginning Balance',
                 'Debit',
                 'Credit',
    //'Debit',
    //'Credit',
                 'Ending Balance'
                 );


                 //real sql
                 $sql = " SELECT c.coacode,SUM(b.debet) as debet, sum(b.credit) AS credit
    				 FROM gl_trans a,gl_transdetail b, gl_coa c
    				 WHERE a.gltid=b.gltid AND b.coaid=c.coaid
    						AND DATE(a.trans_date) BETWEEN '$startdate' AND '$enddate'
                AND a.is_posted='t'";

                 // jika reverse maka include keluarkan reverse
                 //if ($reverse == '') $sql .= " AND a.is_revjournal = 'f' AND is_reversed(a.gltid,'$startdate', '$enddate',a.is_revjournal) = 'f' ";
                  
                 $sql .= "GROUP BY c.coacode ";

                 //echo 'reverse ' . $reverse;

                 if ($this->get_var('xls')!='yes')
                 {
                   @$base->db->CacheFlush($sql);
                 }
                 //echo "DEBUG: cache_expired=$cache_expired<br>";
                 $arr = $base->db->CacheGetAll($sql);

                 $newdatas = array();
                 //$newdatas[] = $col;
                 $i = 0;
                 foreach ($datas as $k=>$v)
                 {
                   $i++;
                   //cari trans
                   $debet = 0;
                   $credit = 0;
                   foreach ($arr as $kk=>$vv)
                   {
                     if ($vv['coacode']==$v[1])
                     {
                       $debet = $vv['debet'];
                       $credit = $vv['credit'];
                       //echo "{$vv['coacode']}::";
                       break 1;
                     }
                   }

                   if ($mov == '') $mov = 0;
                   $newdatas[] = array($i,$v[1],$v[2],$v[3],$this->format_money($base,$v[4]),$this->format_money($base,$debet),$this->format_money($base,$credit),$this->format_money($base,($v[4]+$debet-$credit)));
                   //$newdatas[] = array($i,$datas[1],$datas[2],$datas[3],$datas[4]);
                 }

                 require_once(KCFG_CLASSDIR.'adodb/tohtml.inc.php');
                 echo "<html><body>\r\n<b>TB DAILY from {$orig_startdate} to {$orig_enddate} <{$ahref0} href='?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')
                 ."&reptype=".$this->get_var('reptype')."&xls=yes&startdate=$orig_startdate&enddate=$orig_enddate&".MYSID."'>[XLS]</{$ahref0}></b><br />";
                 arr2html($newdatas,'cellpadding=2 cellspacing=2 border=1 style="border-collapse:collapse"',$col);
                 echo "\r\n</body></html>\r\n";
                 exit;

                 /*
                  $ret = $bs->arrayToCsvString($datas,$sep);
                  header('Content-type: application/csv');
                  header('Content-disposition: inline; filename=trial_balance'.$ryear.'_'.$rmonth.'.csv');
                  echo $ret;exit;
                  */

  }/*}}}*/

  //----------------------------------------------

  function sub_report_trial_balance_csv_daily_ORG($base)/*{{{*/
  {
    //$base->db->debug = true;

    $base->dbSetMode(ADODB_FETCH_ASSOC);
    $orig_startdate = $this->get_var('startdate',date('d-m-Y'));
    $orig_enddate = $this->get_var('enddate',date('d-m-Y'));

    $reverse = $this->get_var('reverse');

    //check, bulan/tahun harus sama
    $c0 = explode('-',$orig_startdate);
    $c1 = explode('-',$orig_enddate);

    /*
     if ((intval($c0[1])!=intval($c1[1])) || (intval($c0[2])!=intval($c1[2])))
     {
     $this->tpl = $base->getMessagePage($base->getLang("CANCELLED: Dates must in the same month and year.intval($c0[1])!=intval($c1[1]) intval($c0[2])!=intval($c1[2]))"));return;
     }
     */

    //cari beginning via tb biasa
    $this->Q['ryear'] = intval($c0[2]);
    $this->Q['rmonth'] = intval($c0[1]);

    $datas = $this->sub_report_trial_balance_csv($base,true);
    $cache_expired = -1;
    $ahref0 = "A";

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        "filename=TB_DAILY_{$orig_startdate}_{$orig_enddate}".'.xls');
      $this->no_format_money = true;
      $ahref0 = "TMPA";
      $cache_expired = 360*100;
    }

    $dp = new dateparse;

    $startdate = $dp->iddate2isodate($orig_startdate);
    $enddate = $dp->iddate2isodate($orig_enddate);

    $sep = ";";
    loadClass('bs_csvutil');
    $bs = new Bs_CsvUtil;

    $col = array(
                 'No.',
                 'COA',
                 'Description',
                 'Cr/Dr Position',
                 'Beginning Balance',
                 'Movement',
    //'Debit',
    //'Credit',
                 'Ending Balance'
                 );


                 //real sql
                 $sql = " SELECT c.coacode,SUM(b.debet-b.credit) AS akhir
    				 FROM gl_trans a,gl_transdetail b, gl_coa c
    				 WHERE a.gltid=b.gltid AND b.coaid=c.coaid
    						AND DATE(a.trans_date) BETWEEN '$startdate' AND '$enddate'
                AND a.is_posted='t'";

                 // jika reverse maka include keluarkan reverse
                 if ($reverse == '') $sql .= " AND a.is_revjournal = 'f' AND is_reversed(a.gltid,'$startdate', '$enddate',a.is_revjournal) = 'f' ";
                  
                 $sql .= "GROUP BY c.coacode ";

                 //echo $sql;

                 if ($this->get_var('xls')!='yes')
                 {
                   @$base->db->CacheFlush($sql);
                 }
                 //echo "DEBUG: cache_expired=$cache_expired<br>";
                 $arr = $base->db->CacheGetAll($sql);

                 $newdatas = array();
                 //$newdatas[] = $col;
                 $i = 0;
                 foreach ($datas as $k=>$v)
                 {
                   $i++;
                   //cari trans
                   $mov = 0;
                   foreach ($arr as $kk=>$vv)
                   {
                     if ($vv['coacode']==$v[1])
                     {
                       $mov = $vv['akhir'];
                       //echo "{$vv['coacode']}::";
                       break 1;
                     }
                   }

                   if ($mov == '') $mov = 0;
                   $newdatas[] = array($i,$v[1],$v[2],$v[3],$this->format_money($base,$v[4]),$this->format_money($base,$mov),$this->format_money($base,($v[4]+$mov)));
                   //$newdatas[] = array($i,$datas[1],$datas[2],$datas[3],$datas[4]);
                 }

                 require_once(KCFG_CLASSDIR.'adodb/tohtml.inc.php');
                 echo "<html><body>\r\n<b>TB DAILY from {$orig_startdate} to {$orig_enddate} <{$ahref0} href='?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')
                 ."&reptype=".$this->get_var('reptype')."&xls=yes&startdate=$orig_startdate&enddate=$orig_enddate&".MYSID."'>[XLS]</{$ahref0}></b><br />";
                 arr2html($newdatas,'cellpadding=2 cellspacing=2 border=1 style="border-collapse:collapse"',$col);
                 echo "\r\n</body></html>\r\n";
                 exit;

                 /*
                  $ret = $bs->arrayToCsvString($datas,$sep);
                  header('Content-type: application/csv');
                  header('Content-disposition: inline; filename=trial_balance'.$ryear.'_'.$rmonth.'.csv');
                  echo $ret;exit;
                  */

  }/*}}}*/

  //----------------------------------------------

  function sub_report_trial_balance_csv_daily_oldbeforereversenirwandec2008 ($base)/*{{{*/
  {
    //$base->db->debug = true;

    $base->dbSetMode(ADODB_FETCH_ASSOC);
    $orig_startdate = $this->get_var('startdate',date('d-m-Y'));
    $orig_enddate = $this->get_var('enddate',date('d-m-Y'));

    //check, bulan/tahun harus sama
    $c0 = explode('-',$orig_startdate);
    $c1 = explode('-',$orig_enddate);
    if ((intval($c0[1])!=intval($c1[1])) || (intval($c0[2])!=intval($c1[2])))
    {
      $this->tpl = $base->getMessagePage($base->getLang("CANCELLED: Dates must in the same month and year.intval($c0[1])!=intval($c1[1]) intval($c0[2])!=intval($c1[2]))"));return;
    }

    //cari beginning via tb biasa
    $this->Q['ryear'] = intval($c0[2]);
    $this->Q['rmonth'] = intval($c0[1]);
    $datas = $this->sub_report_trial_balance_csv($base,true);
    //datas[7] = endbal, datas[1]=coacode $datas[4]=bbal
    $cache_expired = -1;
    $ahref0 = "A";
    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        "filename=TB_DAILY_{$orig_startdate}_{$orig_enddate}".'.xls');
      $this->no_format_money = true;
      $ahref0 = "TMPA";
      $cache_expired = 360*100;
    }

    $dp = new dateparse;

    $startdate = $dp->iddate2isodate($orig_startdate);
    $enddate = $dp->iddate2isodate($orig_enddate);

    $sep = ";";
    loadClass('bs_csvutil');
    $bs = new Bs_CsvUtil;

    $col = array(
                 'No.',
                 'COA',
                 'Description',
                 'Cr/Dr Position',
                 'Beginning Balance',
                 'Movement',
    //'Debit',
    //'Credit',
                 'Ending Balance'
                 );

                 //real sql
                 $sql = "
    SELECT c.coacode,
    --SUM(CASE WHEN (DATE(a.trans_date)<'$startdate') THEN b.debet-credit ELSE 0 END) AS awal,
    --SUM(CASE WHEN (DATE(a.trans_date)>='$startdate') THEN b.debet ELSE 0 END) AS debet,
    --SUM(CASE WHEN (DATE(a.trans_date)>='$startdate') THEN b.credit ELSE 0 END) AS credit,
    SUM(b.debet-b.credit) AS akhir
    FROM gl_trans a,gl_transdetail b, gl_coa c
    WHERE a.gltid=b.gltid AND b.coaid=c.coaid
    AND DATE(a.trans_date) BETWEEN '$startdate' AND '$enddate'
    GROUP BY c.coacode
    --ORDER BY c.coacode
    ";
                 //echo "<pre>TEST: $sql <br>\n";exit;
                 //$arr = $base->db->GetAll($sql);
                 //echo "<pre>";print_r($arr);exit;
                 if ($this->get_var('xls')!='yes')
                 {
                   @$base->db->CacheFlush($sql);
                 }
                 //echo "DEBUG: cache_expired=$cache_expired<br>";
                 $arr = $base->db->CacheGetAll($sql);

                 $newdatas = array();
                 //$newdatas[] = $col;
                 $i = 0;
                 foreach ($datas as $k=>$v)
                 {
                   $i++;
                   //cari trans
                   $mov = 0;
                   foreach ($arr as $kk=>$vv)
                   {
                     if ($vv['coacode']==$v[1])
                     {
                       $mov = $vv['akhir'];
                       //echo "{$vv['coacode']}::";
                       break 1;
                     }
                   }

                   if ($mov == '') $mov = 0;
                   $newdatas[] = array($i,$v[1],$v[2],$v[3],$this->format_money($base,$v[4]),$this->format_money($base,$mov),$this->format_money($base,($v[4]+$mov)));
                   //$newdatas[] = array($i,$datas[1],$datas[2],$datas[3],$datas[4]);
                 }

                 require_once(KCFG_CLASSDIR.'adodb/tohtml.inc.php');
                 echo "<html><body>\r\n<b>TB DAILY from {$orig_startdate} to {$orig_enddate} <{$ahref0} href='?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')
                 ."&reptype=".$this->get_var('reptype')."&xls=yes&startdate=$orig_startdate&enddate=$orig_enddate&".MYSID."'>[XLS]</{$ahref0}></b><br />";
                 arr2html($newdatas,'cellpadding=2 cellspacing=2 border=1 style="border-collapse:collapse"',$col);
                 echo "\r\n</body></html>\r\n";
                 exit;

                 /*
                  $ret = $bs->arrayToCsvString($datas,$sep);
                  header('Content-type: application/csv');
                  header('Content-disposition: inline; filename=trial_balance'.$ryear.'_'.$rmonth.'.csv');
                  echo $ret;exit;
                  */

  }/*}}}*/


  function sub_report_balance_sheet($base,$monthly='')/*{{{*/
  {
    //if($this->S['userdata']->pid==1)$base->db->debug=true;
	  //
	  //
	

	  set_time_limit(0);
	  $sql = "set statement_timeout=0";
	  $base->dbquery($sql);

	  //B: use_db_mirror
	  $this->_check_use_db_mirror($base);
	  if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
	  $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

	  $base->dbQuery("set statement_timeout=0"); // no timeout
	  $base->dbQuery("set work_mem to '1GB'"); // set work memory
	  }
	  //E: use_db_mirror  

    //luki: auto balance ajalah
    loadclass('modules.accounting');
    $app = new Accounting($base,'_dummy');
    $app->sub_balance_ledger_tb($base,false,true);


    loadclass('dateparse');

    $is_excel = $this->get_var('is_excel');


    //jika excel
    if ($is_excel == 1)
    {
      /*echo"<script language='javascript'>window.alert('excel');</script>";*/
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=balance_sheet.xls');
      $tpl=$base->_get_tpl('accrep_balance_sheet_printable.html');
      $this->no_format_money = true;
    }
    else
    {
	
      $tpl = $base->_get_tpl('accrep_balance_sheet_printable.html');
    }

    $header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);
    $tpl->assign(array(
      'header_print' => ($is_excel != 1) ? $header_print : '',
      'header_excel' => ($is_excel == 1) ? $header_excel : ''
    ));

    //	$tpl = $base->_get_tpl('accrep_balance_sheet_printable.html');
    $tpl->defineDynamicBlock(array('row','row2'));
    $this->_fill_static_report($base,$tpl);

    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));


    /*
     //check
     $gpid = $this->get_var('gpid',0);
     $sql = "SELECT a.* FROM gl_period a
     WHERE
     a.gpid=$gpid";
     */
     $mybulan = ($rmonth>12)?12:$rmonth;
    $sql = "
    SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
    FROM gl_period a
    WHERE
      DATE('$ryear-$mybulan-1') BETWEEN
      a.gpbegin AND a.gpend
    ORDER BY a.gpbegin DESC
      ";
    $rs = $base->dbQuery($sql);


    $rs = $base->dbQuery($sql);
    if ($rs === FALSE)
    {
      return $base->get_message_page('accounting_report: Exception '.$base->db->errorMsg() . " $sql");
    }
    if ($rs->EOF)
    {
      //todo: what to do ?
      $tpl->Assign('row','');
      $tpl->Assign('row2','');
      $this->tpl = $tpl;return;
    }

    if ($monthly=='')
    {
      $BSTYPE = 'Yearly';
    }
    else
    {
    	$txtperiod = $rmonth > 12 ? $rmonth : $rs->UserDate("2007-$rmonth-1",'F');

      $BSTYPE = "Monthly";
      $addtxt = "<br>\r\nReport Month: ".$txtperiod.' '.$this->get_var('ryear');
    }


    $tpl->assign(array(
      'BSTYPE' => $BSTYPE,
			'VPERIOD' => $addtxt,
      'PDF_URL'   => "?mod=accounting_report&cmd=report_balance_sheet_pdf&ryear=$ryear&rmonth=$rmonth&gpid=$gpid&" . MYSID,
      'CSV_URL'   => "?mod=accounting_report&cmd=report_balance_sheet_csv&ryear=$ryear&rmonth=$rmonth&" . MYSID,
      'VTHN' => '',
      'CURR' => '',
		  'VTHN'   => $ryear,
			'VBLN'  => $rmonth,
    ));

    if ($monthly == '')
    {
      $mymonth = '';
    }
    else
    {
      $mymonth = $rmonth;
    }

    //B.S Asset
    $ret = $this->_fill_bal_sheet($base,$tpl,1,$rs->fields['gpend'],'row',$mymonth);
    if ($ret == false) return $tpl;

    //B.S Liability
    $ret = $this->_fill_bal_sheet($base,$tpl,2,$rs->fields['gpend'],'row2',$mymonth);
    if ($ret == false) return $tpl;
    //$base->db->debug = 2;
    //B.S Equity
    $ret = $this->_fill_bal_sheet($base,$tpl,3,$rs->fields['gpend'],'row2',$mymonth);

    $tpl->assignDynamic('row2', array(
				  'VNO' => '&nbsp;',
				  'VCOA' => '<br><b>TOTAL KEWAJIBAN + EQUITY </b>',
				  'VDESC'=> '&nbsp;',
			  	'SBLN'=> '&nbsp;',
				  'STHN'=> '<br><b>'.$this->format_money($base,$this->_total_liability+$this->_total_equity).'</b>',
    ));
    $tpl->parseCOncatDynamic('row2');

    if($this->use_db_mirror == 't') {
            $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
            $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
            $base->db = $db; // kembalikan variabel $base->db ke state awal
    }

    $this->tpl =& $tpl;

  }/*}}}*/

  function sub_report_balance_sheet_m ($base)/*{{{*/
  {
    $this->sub_report_balance_sheet ($base,'yes');

  }/*}}}*/

  function sub_report_income_statement($base)/*{{{*/
  {
	  $tbtype = $this->get_var('tbtype');
	   // if($this->S['userdata']->pid==1)$base->db->debug = true;
    return $this->sub_report_income_statement_group($base);
    /*

    if ($tbtype == 'group')
    {
    return $this->sub_report_income_statement_group($base);
    }
    $base->db->debug = 1;
    $tpl = $base->_get_tpl('accrep_income_statement.html');
    $tpl->defineDynamicBlock(array('row','row2'));
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));

    //check
    $sql = "SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
    FROM gl_period a
    WHERE
    DATE('$ryear-$rmonth-1') BETWEEN
    a.gpbegin AND a.gpend
    ORDER BY a.gpbegin DESC ";
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
    //todo: what to do ?
    //$tpl->parse('main');return $tpl;
    $tpl->assign('row','');
    $tpl->assign('row2','');
    $this->tpl = $tpl;
    return;
    }

    $gpid = $rs->fields['gpid'];
    if ($rs === FALSE)
    {
    return $base->get_message_page('accounting_report: Exception '.$base->db->errorMsg() . " $sql");
    }

    $tpl->assign(array(
    'VPERIOD' => $rs->UserDate($rs->fields['gpbegin'],'M Y') .' - '.$rs->UserDate($rs->fields['gpend'],'M Y'),
    'VBLN'=>$this->get_var('rmonth'),
    'VTHN'=>$this->get_var('ryear'),
    ));

    $base->dbsetMode(ADODB_FETCH_ASSOC);
    $sql = "SELECT level,allow_post,
    b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
    format_coa(b.coacode,b.coaname) AS mycoa,
    f.coatype
    FROM gl_coa b, gl_coatype f
    WHERE b.coatid=f.coatid AND
    f.coatid=4 AND b.level=1
    ORDER BY b.coatid,b.level,b.coacode DESC";
    $rs = $base->dbQuery($sql);
    $data[] = $rs->fields;


    $sql = "SELECT a.closingbal,
    a.amount".$this->get_var('rmonth',date('m')).",
    b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
    format_coa(b.coacode,b.coaname) AS mycoa,
    f.coatype
    FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
    WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
    b.default_account = 'P_REVENUE_ACCT' AND
    c.gpid=$gpid
    ORDER BY b.coatid,b.level,b.coacode DESC";
    $arr = $base->db->getAll($sql);

    $arr[]=$data[0];
    //print_r($arr);
    $data = $arr;


    $no = $amo = $amot = 0;
    $data = array_reverse($data);
    //print_r($data);exit;
    foreach ($data as $k=>$v)
    {
    $no++;
    if ($v['default_debet'] == 't')
    {
    $amot -= $v['closingbal'];
    $amo -= $v['amount'.$this->get_var('rmonth',date('m'))];
    }
    else
    {
    $amot += $v['closingbal'];
    $amo += $v['amount'.$this->get_var('rmonth',date('m'))];
    }
    if ($v['allow_post'] == 'f')
    {
    $v['mycoa'] = '<b>'.$v['mycoa'].'</b>';
    }

    if ($v['level'] == 1 && $v['parent_coaid'] == '')
    {
    $tpl->assignDynamic('row', array(
    'VNO' => '&nbsp;',
    'VCOA'=> '&nbsp;',
    'VDESC'=> '',
    'SBLN'=> '',
    'STHN'=> '',
    ));
    }
    $s = '';
    for ($i=1;$i< $v['level'];$i++) $s .= '&nbsp;&nbsp;';
    $tpl->assignDynamic('row', array(
    'VNO' => $no.'.',
    'VCOA'=> $s . $v['mycoa'],
    'VDESC'=> '',
    'SBLN'=> !isset($v['allow_post']) ? $this->format_money($base,$v['amount'.$this->get_var('rmonth',date('m'))]) : '',
    'STHN'=> !isset($v['allow_post']) ? $this->format_money($base,$v['closingbal']) : '',
    ));
    $tpl->parseConcatDynamic('row');
    }
    //subtotal income
    $tpl->assignDynamic('row', array(
    'VNO' => '',
    'VCOA'=> '<b>'.'SUBTOTAL PENDAPATAN'.'</b>',
    'VDESC'=> '',
    'SBLN'=> '<b>'.$this->format_money($base,$amo).'</b>',
    'STHN'=> '<b>'.$this->format_money($base,$amot).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
    'VNO' => '&nbsp;',
    'VCOA'=> '<b>'.''.'</b>',
    'VDESC'=> '',
    'SBLN'=> '<b></b>',
    'STHN'=> '<b></b>',
    ));
    $tpl->parseConcatDynamic('row');


    //HPP
    $data = array();
    $sql = "SELECT level,allow_post,
    b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
    format_coa(b.coacode,b.coaname) AS mycoa,
    f.coatype
    FROM gl_coa b, gl_coatype f
    WHERE b.coatid=f.coatid AND
    f.coatid=5 AND b.level=1
    ORDER BY b.coatid,b.level,b.coacode DESC";
    $rs = $base->dbQuery($sql);
    $data[] = $rs->fields;


    $sql = "SELECT a.closingbal,
    a.amount".$this->get_var('rmonth',date('m')).",
    b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
    format_coa(b.coacode,b.coaname) AS mycoa,
    f.coatype
    FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
    WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
    b.default_account = 'P_COGS_ACCT' AND
    c.gpid=$gpid
    ORDER BY b.coatid,b.level,b.coacode DESC";
    $arr = $base->db->getAll($sql);

    $arr[]=$data[0];
    $data = $arr;

    $amo_sales = $amo;$amot_sales = $amot;

    $amo = $amot = 0;
    $data = array_reverse($data);
    foreach ($data as $k=>$v)
    {
    $no++;
    if ($v['default_debet'] == 't')
    {
    $amot -= $v['closingbal'];
    $amo -= $v['amount'.$this->get_var('rmonth',date('m'))];
    }
    else
    {
    $amot += $v['closingbal'];
    $amo += $v['amount'.$this->get_var('rmonth',date('m'))];
    }
    if ($v['allow_post'] == 'f')
    {
    $v['mycoa'] = '<b>'.$v['mycoa'].'</b>';
    }

    if ($v['level'] == 1 && $v['parent_coaid'] == '')
    {
    $tpl->assignDynamic('row', array(
    'VNO' => '&nbsp;',
    'VCOA'=> '&nbsp;',
    'VDESC'=> '',
    'SBLN'=> '',
    'STHN'=> '',
    ));
    }
    $s = '';
    for ($i=1;$i< $v['level'];$i++) $s .= '&nbsp;&nbsp;';
    $tpl->assignDynamic('row', array(
    'VNO' => $no.'.',
    'VCOA'=> $s . $v['mycoa'],
    'VDESC'=> '',
    'SBLN'=> !isset($v['allow_post']) ? $this->format_money($base,$v['amount'.$this->get_var('rmonth',date('m'))]) : '',
    'STHN'=> !isset($v['allow_post']) ? $this->format_money($base,$v['closingbal']) : '',
    ));
    $tpl->parseConcatDynamic('row');
    }
    //subtotal income
    $tpl->assignDynamic('row', array(
    'VNO' => '',
    'VCOA'=> '<b>SUBTOTAL HPP</b>',
    'VDESC'=> '',
    'SBLN'=> '<b>'.$this->format_money($base,$amo).'</b>',
    'STHN'=> '<b>'.$this->format_money($base,$amot).'</b>',
    ));
    $tpl->parseConcatDynamic('row');




    if ($no == 0)
    {
    $tpl->assign('row','');
    $tpl->assign('row2','');
    }

    $tpl->assign(array(
    'TOT' => $this->format_money($base,$amo),
    'TOTY' => $this->format_money($base,$amot),
    ));

    $this->tpl =& $tpl;

    */
  }/*}}}*/


  function sub_report_income_statement_budget($base)/*{{{*/
  {
    return $this->sub_report_income_statement_group ($base,'_VS_BUDGET');
  }/*}}}*/

  function sub_report_income_statement_cc_budget ($base)/*{{{*/
  {
    return $this->sub_report_income_statement_cc($base,'_VS_BUDGET');
  }/*}}}*/

  //cost dilihat per coa, lookup ke gl_summary
  function sub_report_income_statement_cc_by_coa($base,$mode='')/*{{{*/
  {
    //luki: auto balance ajalah
    loadclass('modules.accounting');
    $app = new Accounting($base,'_dummy');
    $app->sub_balance_ledger_tb($base,false,true);

    if ($mode == '')
    $tpl = $base->_get_tpl('new_pl_printable_cc.html');
    else
    $tpl = $base->_get_tpl('new_pl_printable_cc_budget.html');
    $this->info_rs($base, $tpl);
    $tpl->defineDynamicBlock(array('row'));
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $tbtype = $this->get_var('tbtype');

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=INCOME_STATEMENT_BY_COST_CENTER_'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }

    //check
    $sql = "SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
						FROM gl_period a
						WHERE 
						  DATE('$ryear-$rmonth-1') BETWEEN 
						  a.gpbegin AND a.gpend
						ORDER BY a.gpbegin DESC ";#echo $sql;
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      //$tpl->parse('main');return $tpl;
      $tpl->assign('row','');
      $tpl->assign('row2','');
      //echo "KOSONG<br><br>";
      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];
    $date_prev = date("Y-m-d",mktime(0,0,0,$rmonth-1,1,$ryear-1));

    $tpl->assign(array(
      'RMONTH'  => $rmonth,
      'RYEAR'   => $ryear,
      'GPID'    => $gpid,
			'VPERIOD' => $rs->UserDate($rs->fields['gpbegin'],'M Y') .' - '.$rs->UserDate($rs->fields['gpend'],'M Y'),
			'VBLN_PREV'=>$rs->UserDate($date_prev,'F'),
			'VBLN'=>$rs->UserDate('2007-'.$this->get_var('rmonth').'-1','F'),
			'VTHN'=>$rs->UserDate($this->get_var('ryear').'-'.$this->get_var('rmonth').'-1','Y'),
    ));


    //loop ccenter
    $sql = "SELECT *,
    (SELECT k.bval FROM budget_cost_center k WHERE k.dccid=a.dccid AND k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
    FROM dept_cost_center a ORDER BY a.dcccode";
    $rs0 = $base->dbquery($sql);

    $totpm = $totm = $toty = 0;
    while (!$rs0->EOF)
    {
      //loop detail
      $sql = "SELECT
                a.*,
                b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
                format_coa(b.coacode,b.coaname) AS mycoa,
                f.coatype,
                (SELECT k.bval FROM budget_coa k WHERE k.coaid=a.coaid AND k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
              FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f, dept_cost_center h, cost_center_coa i
              WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
                b.coaid=i.coaid AND i.dccid=h.dccid AND h.dccid={$rs0->fields['dccid']} AND
                c.gpid='$gpid'
              ORDER BY b.coacode DESC";
      //echo $sql;
      if ($tbtype == '')
      {
        $sales = $this->hitung_gl_income($base,$sql,$tpl,'',true);
      }
      else //group
      {
        $sales = $this->hitung_gl_income($base,$sql,$tpl,'',false);
      }
      //echo "TESTTTTTTT: $tbtype <br><br>\r\n";
      ///*
      $sales[0] = -1 * $sales[0];
      $sales[1] = -1 * $sales[1];

      $sales[2] = -1 * $sales[2];
      $sales[3] = -1 * $sales[3];

      $totpm += $sales[2];
      $totm += $sales[0];
      $toty += $sales[1];
      //*/

      if ($sales[2]!=0 && $sales[0]!=0 && $sales[1]!= 0)
      {
        $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$rs0->fields['dccname'].'</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.$this->format_money($base,$sales[2]).'</b>',
			  'BUDGET_M'=> '<b>'.$this->format_money($base,$rs0->fields['budget_m']).'</b>',
			  'SBLN'=> '<b>'.$this->format_money($base,$sales[0]).'</b>',
			  'STHN'=> '<b>'.$this->format_money($base,$sales[1]).'</b>',
        ));
        $tpl->parseConcatDynamic('row');

        $tpl->assignDynamic('row', array(
            'VNO' => '&nbsp;',
            'VCOA'=> '&nbsp;',
            'VDESC'=> '',
            'ADD'=> '',
            'SBLN_PREV'=> '',
            'SBLN'=> '',
            'BUDGET_M'=> '',
            'STHN'=> '',
        ));
        $tpl->parseConcatDynamic('row');

      }

      $rs0->moveNext();
    }

    //for unsetted coa
    $sql = "SELECT
                a.*,
                b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
                format_coa(b.coacode,b.coaname) AS mycoa,
                f.coatype,
                (SELECT k.bval FROM budget_coa k WHERE k.coaid=a.coaid AND k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
              FROM gl_summary a, gl_coa b LEFT JOIN cost_center_coa i ON (b.coaid=i.coaid), gl_period c, gl_coatype f
              WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
                i.cccid IS NULL AND b.coacode >= '400000' AND
                c.gpid='$gpid'
              ORDER BY b.coacode,b.coatid,b.level DESC";
    //echo $sql;
    $sales = $this->hitung_gl_income($base,$sql,$tpl,'',false);
    ///*
    $sales[0] = -1 * $sales[0];
    $sales[1] = -1 * $sales[1];

    $sales[2] = -1 * $sales[2];
    $sales[3] = -1 * $sales[3];

    $totpm += $sales[2];
    $totm += $sales[0];
    $toty += $sales[1];
    //*/

    if ($sales[2]!=0 && $sales[0]!=0 && $sales[1]!= 0)
    {
      $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;OTHERS</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.$this->format_money($base,$sales[2]).'</b>',
			  'BUDGET_M'=> '',
			  'SBLN'=> '<b>'.$this->format_money($base,$sales[0]).'</b>',
			  'STHN'=> '<b>'.$this->format_money($base,$sales[1]).'</b>',
      ));
      $tpl->parseConcatDynamic('row');
    }

    $tpl->assignDynamic('row', array(
            'VNO' => '&nbsp;',
            'VCOA'=> '&nbsp;',
            'VDESC'=> '',
            'ADD'=> '',
            'SBLN_PREV'=> '',
            'SBLN'=> '',
            'BUDGET_M'=> '',
            'STHN'=> '',
    ));
    $tpl->parseConcatDynamic('row');




    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>TOTAL</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.$this->format_money($base,$totpm).'</b>',
			  'SBLN'=> '<b>'.$this->format_money($base,$totm).'</b>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<b>'.$this->format_money($base,$toty).'</b>',
    ));
    $tpl->parseConcatDynamic('row');


    if ($this->get_var('xls')=='yes')
    {
      //langsung aja
      $tpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;

  }/*}}}*/

  //lookup langsung ke gl_transdetail
  function sub_report_income_statement_cc($base,$mode='')/*{{{*/
  {
    //$base->db->debug = true;

    //if ($mode == '')
    $tpl = $base->_get_tpl('new_pl_printable_cc.html');
    //else
    //$tpl = $base->_get_tpl('new_pl_printable_cc_budget.html');
    //die ();
    $tpl->defineDynamicBlock(array('row'));
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $tbtype = $this->get_var('tbtype');
    $dccid = $this->get_var('dccid');
    if($dccid=='') $addsql_dccid = ''; else $addsql_dccid = " AND b.dccid = $dccid ";

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=INCOME_STATEMENT_BY_COST_CENTER_'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }

     if($rmonth > 12)
     {
     	$bulan_period = 12;
     	$addsql_dccid = " AND a.gttid = -".$rmonth." ";
     }
     else
     	$bulan_period = $rmonth;

    //check
    $sql = "SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
            FROM gl_period a
            WHERE 
              DATE('$ryear-$bulan_period-1') BETWEEN 
              a.gpbegin AND a.gpend
            ORDER BY a.gpbegin DESC ";#echo $sql;
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      //$tpl->parse('main');return $tpl;
      $tpl->assign('row','');
      $tpl->assign('row2','');
      //echo "KOSONG<br><br>";
      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];
    $date_prev = date("Y-m-d",mktime(0,0,0,$rmonth-1,1,$ryear-1));
    $header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);
    $tpl->assign(array(
      'RMONTH'  => $rmonth,
      'RYEAR'   => $ryear,
      'GPID'    => $gpid,
    //'VPERIOD' => $rs->UserDate($rs->fields['gpbegin'],'M Y') .' - '.$rs->UserDate($rs->fields['gpend'],'M Y'),
      'VPERIOD' => "Year $ryear , Month $rmonth",
      'VBLN_PREV'=> 'Real',
      'VBLN'=>      'Budget',
      'VTHN'=>      '',
      'WHAT'=>      '',
      'header_print' => ($this->get_var('xls')!='yes') ? $header_print : '',
      'header_excel' => ($this->get_var('xls')=='yes') ? $header_excel : '' 
    ));


    //loop by ccenter
    $sql = "SELECT COALESCE(b.dccid,-1) AS dccid,b.coaid,
          -- c.dcccode||' '||c.dccname AS cc,
          -- d.coacode||' '||d.coaname AS coa,
          c.dcccode,COALESCE(c.dccname,'Other') AS dccname, d.coacode,d.coaname,d.coatid,
          SUM(b.debet) as debet, SUM(b.credit) as credit,
          d.default_debet, d.allow_post, MAX(k.bval) AS budget_m
          /*
          (SELECT k.bval FROM budget_cost_center k 
           WHERE k.dccid=COALESCE(b.dccid,-1) AND k.coaid=b.coaid AND
           k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
           */
          FROM gl_trans a, gl_transdetail b 
          LEFT JOIN dept_cost_center c ON (b.dccid=c.dccid)
          LEFT JOIN (SELECT MAX(kk.bval) AS bval,kk.dccid,kk.coaid FROM budget_cost_center kk WHERE kk.byear=$ryear AND kk.bmonth=$rmonth GROUP BY kk.dccid,kk.coaid) k ON (k.dccid=c.dccid) AND (k.coaid=b.coaid)
          , gl_coa d
          WHERE a.gltid=b.gltid AND b.coaid=d.coaid
          AND d.coatid>=4 AND a.is_posted='t'
          AND date_part('month',a.trans_date) = $bulan_period
          AND date_part('year',a.trans_date) = $ryear 
        {$addsql_dccid}
          GROUP BY COALESCE(b.dccid,-1),b.coaid,d.default_debet, d.allow_post, 
          -- cc ,coa
          c.dcccode,COALESCE(c.dccname,'Other'), d.coacode,d.coaname,d.coatid
          ORDER BY
          c.dcccode,d.coatid,d.coacode
          -- cc
          ";
    //echo "<pre>$sql</pre>";
    $rs0 = $base->dbquery($sql);


    $tot_income = $tot_cost = $old_dccid = $old_coatid = $total_all = 0;
    $old_dccname = '';
    while (!$rs0->EOF)
    {
      if ($tbtype == '')
      {
        //$sales = $this->hitung_gl_income($base,$sql,$tpl,'',true);
      }
      else //group
      {
        //$sales = $this->hitung_gl_income($base,$sql,$tpl,'',false);
      }

      //buat subtotal cost / income
      if ((($old_coatid != 0) && ($old_coatid != $rs0->fields['coatid'])) ||
      (($old_dccid != 0) && ($old_dccid != $rs0->fields['dccid'])))
      {
        if ($old_coatid==4)
        {
          $addtxt = 'Income';
          $subtot = $tot_income;
        }
        else
        {
          $addtxt = 'Cost';
          $subtot = $tot_cost;
        }

        $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$old_dccname.' : '.$addtxt.'</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '<b>'.$this->format_money($base,$subtot).'</b>',
        'BUDGET_M'=> '<b>'.'</b>',
        'STHN'=> '<b>'.'</b>',
        'SBLN'=> '<b>'.'</b>',
        ));
        $tpl->parseConcatDynamic('row');

        $tpl->assignDynamic('row', array(
            'VNO' => '&nbsp;',
            'VCOA'=> '&nbsp;',
            'VDESC'=> '',
            'ADD'=> '',
            'SBLN_PREV'=> '',
            'SBLN'=> '',
            'BUDGET_M'=> '',
            'STHN'=> '',
        ));
        $tpl->parseConcatDynamic('row');

      }

      //buat subtotal dccname
      if (($old_dccid != 0) && ($old_dccid != $rs0->fields['dccid']))
      {
        $tpl->assignDynamic('row', array(
          'VNO' => '&nbsp;',
          'VCOA'=> '<b>'.$old_dccname.' TOTAL </b>',
          'VDESC'=> '',
          'ADD'=> '',
          'SBLN_PREV'=> '<b>'.$this->format_money($base,$tot_income - $tot_cost).'</b>',
          'BUDGET_M'=> '<b>'.'</b>',
          'STHN'=> '<b>'.'</b>',
          'SBLN'=> '<b>'.'</b>',
        ));
        $tpl->parseConcatDynamic('row');

        for ($i=0; $i<2;$i++)
        {
          $tpl->assignDynamic('row', array(
              'VNO' => '&nbsp;',
              'VCOA'=> '&nbsp;',
              'VDESC'=> '',
              'ADD'=> '',
              'SBLN_PREV'=> '',
              'SBLN'=> '',
              'BUDGET_M'=> '',
              'STHN'=> '',
          ));
          $tpl->parseConcatDynamic('row');
        }

        //reset
        $tot_income = $tot_cost = 0;
      }

      //fill detail values

      if ($rs0->fields['default_debet'] == 'f')
      {
        $val = $rs0->fields['credit'] - $rs0->fields['debet'];
      }
      else
      {
        $val = $rs0->fields['debet'] - $rs0->fields['credit'];
      }

      if ($rs0->fields['coatid'] == 4) //income
      {
        $tot_income += $val;
        $total_all += $val;
      }
      else
      {
        $tot_cost += $val;
        $total_all -= $val;
      }


      $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> $rs0->fields['coacode'].' '.$rs0->fields['coaname'],
        'VDESC'=> '',
        'ADD'=> '',
        'BUDGET_M'=> $this->format_money($base,$rs0->fields['budget_m']),
        'SBLN'=> $this->format_money($base,$rs0->fields['budget_m']),
        'SBLN_PREV'=> $this->format_money($base,$val),
        'STHN'=> '',
      ));
      $tpl->parseConcatDynamic('row');


      $old_dccid = $rs0->fields['dccid'];
      $old_dccname  = $rs0->fields['dccname'];
      $old_coatid  = $rs0->fields['coatid'];
      $rs0->moveNext();
    }

    //buat nilai yang paling akhir
    if ($old_coatid==4)
    {
      $addtxt = 'Income';
      $subtot = $tot_income;
    }
    else
    {
      $addtxt = 'Cost';
      $subtot = $tot_cost;
    }

    $tpl->assignDynamic('row', array(
    'VNO' => '&nbsp;',
    'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$old_dccname.' : '.$addtxt.'</b>',
    'VDESC'=> '',
    'ADD'=> '',
    'SBLN_PREV'=> '<b>'.$this->format_money($base,$subtot).'</b>',
    'BUDGET_M'=> '<b>'.'</b>',
    'STHN'=> '<b>'.'</b>',
    'SBLN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '&nbsp;',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '',
        'SBLN'=> '',
        'BUDGET_M'=> '',
        'STHN'=> '',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
          'VNO' => '&nbsp;',
          'VCOA'=> '<b>'.$old_dccname.' TOTAL </b>',
          'VDESC'=> '',
          'ADD'=> '',
          'SBLN_PREV'=> '<b>'.$this->format_money($base,$tot_income - $tot_cost).'</b>',
          'BUDGET_M'=> '<b>'.'</b>',
          'STHN'=> '<b>'.'</b>',
          'SBLN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');


    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '&nbsp;',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '',
        'SBLN'=> '',
        'BUDGET_M'=> '',
        'STHN'=> '',
    ));
    $tpl->parseConcatDynamic('row');




    $tpl->assignDynamic('row', array(
    'VNO' => '&nbsp;',
    'VCOA'=> '<b>TOTAL PROFIT / LOSS</b>',
    'VDESC'=> '',
    'ADD'=> '',
    'SBLN_PREV'=> '<b>'.$this->format_money($base,$total_all).'</b>',
    'SBLN'=> '<b>'.'</b>',
    'BUDGET_M'=> '',
    'STHN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');



    if ($this->get_var('xls')=='yes')
    {
      //langsung aja
      $tpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;

  }/*}}}*/

  //lookup langsung ke gl_transdetail 
  function sub_report_income_statement_cc_20160926backup($base,$mode='')/*{{{*/
  {
    //$base->db->debug = true;

    //if ($mode == '')
    $tpl = $base->_get_tpl('new_pl_printable_cc.html');
    //else
    //$tpl = $base->_get_tpl('new_pl_printable_cc_budget.html');
	   //die ();
    $tpl->defineDynamicBlock(array('row'));
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $tbtype = $this->get_var('tbtype');
  	$dccid = $this->get_var('dccid');
  	if($dccid=='') $addsql_dccid = ''; else $addsql_dccid = " AND b.dccid = $dccid ";
    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=INCOME_STATEMENT_BY_COST_CENTER_'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }

    //check
    $sql = "SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
						FROM gl_period a
						WHERE 
						  DATE('$ryear-$rmonth-1') BETWEEN 
						  a.gpbegin AND a.gpend
						ORDER BY a.gpbegin DESC ";#echo $sql;
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      //$tpl->parse('main');return $tpl;
      $tpl->assign('row','');
      $tpl->assign('row2','');
      //echo "KOSONG<br><br>";
      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];
    $date_prev = date("Y-m-d",mktime(0,0,0,$rmonth-1,1,$ryear-1));

    $tpl->assign(array(
      'RMONTH'  => $rmonth,
      'RYEAR'   => $ryear,
      'GPID'    => $gpid,
    //'VPERIOD' => $rs->UserDate($rs->fields['gpbegin'],'M Y') .' - '.$rs->UserDate($rs->fields['gpend'],'M Y'),
      'VPERIOD' => "Year $ryear , Month $rmonth",
			'VBLN_PREV'=> 'Real',
			'VBLN'=>      'Budget',
			'VTHN'=>      '',
			'WHAT'=>      '',
    ));


    //loop by ccenter
    $sql = "SELECT COALESCE(b.dccid,-1) AS dccid,b.coaid,
      -- c.dcccode||' '||c.dccname AS cc,
      -- d.coacode||' '||d.coaname AS coa,
      c.dcccode,COALESCE(c.dccname,'Other') AS dccname, d.coacode,d.coaname,d.coatid,
      SUM(b.debet) as debet, SUM(b.credit) as credit,
      d.default_debet, d.allow_post, MAX(k.bval) AS budget_m
      /*
      (SELECT k.bval FROM budget_cost_center k 
       WHERE k.dccid=COALESCE(b.dccid,-1) AND k.coaid=b.coaid AND
       k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
       */
      FROM gl_trans a, gl_transdetail b 
      LEFT JOIN dept_cost_center c ON (b.dccid=c.dccid)
      LEFT JOIN (SELECT MAX(kk.bval) AS bval,kk.dccid,kk.coaid FROM budget_cost_center kk WHERE kk.byear=$ryear AND kk.bmonth=$rmonth GROUP BY kk.dccid,kk.coaid) k ON (k.dccid=c.dccid) AND (k.coaid=b.coaid)
      , gl_coa d
      WHERE a.gltid=b.gltid AND b.coaid=d.coaid
      AND d.coatid>=4 AND a.is_posted='t'
      AND date_part('month',a.trans_date) = $rmonth
      AND date_part('year',a.trans_date) = $ryear 
	  {$addsql_dccid}
      GROUP BY COALESCE(b.dccid,-1),b.coaid,d.default_debet, d.allow_post, 
      -- cc ,coa
      c.dcccode,COALESCE(c.dccname,'Other'), d.coacode,d.coaname,d.coatid
      ORDER BY
      c.dcccode,d.coatid,d.coacode
      -- cc
      ";
	  //echo "<pre>$sql</pre>";
    $rs0 = $base->dbquery($sql);


    $tot_income = $tot_cost = $old_dccid = $old_coatid = $total_all = 0;
    $old_dccname = '';
    while (!$rs0->EOF)
    {
      if ($tbtype == '')
      {
        //$sales = $this->hitung_gl_income($base,$sql,$tpl,'',true);
      }
      else //group
      {
        //$sales = $this->hitung_gl_income($base,$sql,$tpl,'',false);
      }

      //buat subtotal cost / income
      if ((($old_coatid != 0) && ($old_coatid != $rs0->fields['coatid'])) ||
      (($old_dccid != 0) && ($old_dccid != $rs0->fields['dccid'])))
      {
        if ($old_coatid==4)
        {
          $addtxt = 'Income';
          $subtot = $tot_income;
        }
        else
        {
          $addtxt = 'Cost';
          $subtot = $tot_cost;
        }

        $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$old_dccname.' : '.$addtxt.'</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.$this->format_money($base,$subtot).'</b>',
			  'BUDGET_M'=> '<b>'.'</b>',
			  'STHN'=> '<b>'.'</b>',
			  'SBLN'=> '<b>'.'</b>',
        ));
        $tpl->parseConcatDynamic('row');

        $tpl->assignDynamic('row', array(
            'VNO' => '&nbsp;',
            'VCOA'=> '&nbsp;',
            'VDESC'=> '',
            'ADD'=> '',
            'SBLN_PREV'=> '',
            'SBLN'=> '',
            'BUDGET_M'=> '',
            'STHN'=> '',
        ));
        $tpl->parseConcatDynamic('row');

      }

      //buat subtotal dccname
      if (($old_dccid != 0) && ($old_dccid != $rs0->fields['dccid']))
      {
        $tpl->assignDynamic('row', array(
          'VNO' => '&nbsp;',
          'VCOA'=> '<b>'.$old_dccname.' TOTAL </b>',
          'VDESC'=> '',
          'ADD'=> '',
          'SBLN_PREV'=> '<b>'.$this->format_money($base,$tot_income - $tot_cost).'</b>',
          'BUDGET_M'=> '<b>'.'</b>',
          'STHN'=> '<b>'.'</b>',
          'SBLN'=> '<b>'.'</b>',
        ));
        $tpl->parseConcatDynamic('row');

        for ($i=0; $i<2;$i++)
        {
          $tpl->assignDynamic('row', array(
              'VNO' => '&nbsp;',
              'VCOA'=> '&nbsp;',
              'VDESC'=> '',
              'ADD'=> '',
              'SBLN_PREV'=> '',
              'SBLN'=> '',
              'BUDGET_M'=> '',
              'STHN'=> '',
          ));
          $tpl->parseConcatDynamic('row');
        }

        //reset
        $tot_income = $tot_cost = 0;
      }

      //fill detail values

      if ($rs0->fields['default_debet'] == 'f')
      {
        $val = $rs0->fields['credit'] - $rs0->fields['debet'];
      }
      else
      {
        $val = $rs0->fields['debet'] - $rs0->fields['credit'];
      }

      if ($rs0->fields['coatid'] == 4) //income
      {
        $tot_income += $val;
        $total_all += $val;
      }
      else
      {
        $tot_cost += $val;
        $total_all -= $val;
      }


      $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> $rs0->fields['coacode'].' '.$rs0->fields['coaname'],
        'VDESC'=> '',
        'ADD'=> '',
        'BUDGET_M'=> $this->format_money($base,$rs0->fields['budget_m']),
        'SBLN'=> $this->format_money($base,$rs0->fields['budget_m']),
        'SBLN_PREV'=> $this->format_money($base,$val),
        'STHN'=> '',
      ));
      $tpl->parseConcatDynamic('row');


      $old_dccid = $rs0->fields['dccid'];
      $old_dccname  = $rs0->fields['dccname'];
      $old_coatid  = $rs0->fields['coatid'];
      $rs0->moveNext();
    }

    //buat nilai yang paling akhir
    if ($old_coatid==4)
    {
      $addtxt = 'Income';
      $subtot = $tot_income;
    }
    else
    {
      $addtxt = 'Cost';
      $subtot = $tot_cost;
    }

    $tpl->assignDynamic('row', array(
    'VNO' => '&nbsp;',
    'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$old_dccname.' : '.$addtxt.'</b>',
    'VDESC'=> '',
    'ADD'=> '',
    'SBLN_PREV'=> '<b>'.$this->format_money($base,$subtot).'</b>',
    'BUDGET_M'=> '<b>'.'</b>',
    'STHN'=> '<b>'.'</b>',
    'SBLN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '&nbsp;',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '',
        'SBLN'=> '',
        'BUDGET_M'=> '',
        'STHN'=> '',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
          'VNO' => '&nbsp;',
          'VCOA'=> '<b>'.$old_dccname.' TOTAL </b>',
          'VDESC'=> '',
          'ADD'=> '',
          'SBLN_PREV'=> '<b>'.$this->format_money($base,$tot_income - $tot_cost).'</b>',
          'BUDGET_M'=> '<b>'.'</b>',
          'STHN'=> '<b>'.'</b>',
          'SBLN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');


    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '&nbsp;',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '',
        'SBLN'=> '',
        'BUDGET_M'=> '',
        'STHN'=> '',
    ));
    $tpl->parseConcatDynamic('row');




    $tpl->assignDynamic('row', array(
    'VNO' => '&nbsp;',
    'VCOA'=> '<b>TOTAL PROFIT / LOSS</b>',
    'VDESC'=> '',
    'ADD'=> '',
    'SBLN_PREV'=> '<b>'.$this->format_money($base,$total_all).'</b>',
    'SBLN'=> '<b>'.'</b>',
    'BUDGET_M'=> '',
    'STHN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');



    if ($this->get_var('xls')=='yes')
    {
      //langsung aja
      $tpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;

  }/*}}}*/

  function sub_report_income_statement_by_dept ($base)/*{{{*/
  {
    //$base->db->debug = true;

    //if ($mode == '')
    $tpl = $base->_get_tpl('new_pl_printable_dept.html');
    //else
    //$tpl = $base->_get_tpl('new_pl_printable_cc_budget.html');

    $tpl->defineDynamicBlock(array('row'));
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $tbtype = $this->get_var('tbtype');

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=INCOME_STATEMENT_BY_COST_CATEGORY_'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }

    //check
    $sql = "SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
            FROM gl_period a
            WHERE
              DATE('$ryear-$rmonth-1') BETWEEN
              a.gpbegin AND a.gpend
            ORDER BY a.gpbegin DESC ";#echo $sql;
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      //$tpl->parse('main');return $tpl;
      $tpl->assign('row','');
      $tpl->assign('row2','');
      //echo "KOSONG<br><br>";
      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];
    $date_prev = date("Y-m-d",mktime(0,0,0,$rmonth-1,1,$ryear-1));

    $tpl->assign(array(
      'RMONTH'  => $rmonth,
      'RYEAR'   => $ryear,
      'GPID'    => $gpid,
    //'VPERIOD' => $rs->UserDate($rs->fields['gpbegin'],'M Y') .' - '.$rs->UserDate($rs->fields['gpend'],'M Y'),
      'VPERIOD' => "Year $ryear , Month $rmonth",
      'VBLN_PREV'=> 'Real',
      'VBLN'=>      '',
      'VTHN'=>      '',
      'WHAT'=>      '',
    ));


    //loop by dept
    //) p ON ((n.is_inpatient='t' OR n.current_dept_nr=26) AND n.doctor_id=p.pid)
    $sql = "SELECT e.did,b.coaid,
      e.name_short, d.coacode,d.coaname,d.coatid,
      SUM(b.debet) as debet, SUM(b.credit) as credit,
      SUM(CASE WHEN b.debet <> 0 THEN 1
           ELSE 0 END) as count_debet,
      SUM(CASE WHEN b.credit <> 0 THEN 1
           ELSE 0 END) as count_credit,
      d.default_debet, d.allow_post
      FROM gl_trans a 
                      LEFT JOIN
                      (
                        SELECT COALESCE(o.did,p.did) AS real_did,n.regpid
                        FROM regpatient n
                        LEFT JOIN
                        (
                          SELECT MIN(a.did) AS did, c.pid
                          FROM doctor_dept a, emp b, person c
                          WHERE a.empid=b.empid AND b.pid=c.pid AND c.is_doctor='t'
                          GROUP BY c.pid
                        ) p ON ((n.is_inpatient='t' OR n.current_dept_nr=26) AND n.doctor_id=p.pid)
                        LEFT JOIN department o ON (n.is_inpatient='f' AND n.current_dept_nr=o.did AND n.current_dept_nr<>26)
                      ) f ON (a.regpid=f.regpid)
                      LEFT JOIN department e ON (f.real_did=e.did),

      gl_transdetail b, gl_coa d
      WHERE a.gltid=b.gltid AND b.coaid=d.coaid
      AND d.coatid>=4
      AND date_part('month',a.trans_date) = $rmonth
      AND date_part('year',a.trans_date) = $ryear
      AND a.is_posted='t'
      GROUP BY e.did,b.coaid,d.default_debet, d.allow_post,
      e.name_short, d.coacode,d.coaname,d.coatid
      ORDER BY
      e.name_short,d.coatid,d.coacode
      ";
    $rs0 = $base->dbquery($sql);

    // echo $sql;


    $tot_income = $tot_cost = $old_did = $old_coatid = $total_all = 0;
    $tot_count = $tot_ = $old_did = $old_coatid = $total_all = 0;

    $old_name_short = '';
    while (!$rs0->EOF)
    {
      if ($tbtype == '')
      {
        //$sales = $this->hitung_gl_income($base,$sql,$tpl,'',true);
      }
      else //group
      {
        //$sales = $this->hitung_gl_income($base,$sql,$tpl,'',false);
      }

      //buat subtotal cost / income
      if ((($old_coatid != 0) && ($old_coatid != $rs0->fields['coatid'])) ||
      (($old_did != 0) && ($old_did != $rs0->fields['did'])))
      {
        if ($old_coatid==4)
        {
          $addtxt = 'Income';
          $subtot = $tot_income;
        }
        else
        {
          $addtxt = 'Cost';
          $subtot = $tot_cost;
        }

        $subcount = $tot_count;

        $tpl->assignDynamic('row', array(
        'VNO' 			=> '&nbsp;',
        'VCOA'			=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$old_name_short.' : '.$addtxt.'</b>',
        'VDESC'			=> '',
        'ADD'				=> '',
        'SBLN_PREV'	=> '<b>'.$this->format_money($base,$subtot).'</b>',
        'TCOUNT'		=> '',
        'BUDGET_M'	=> '<b>'.'</b>',
        'STHN'			=> '<b>'.'</b>',
        'SBLN'			=> '<b>'.'</b>',
        ));
        $tpl->parseConcatDynamic('row');

        $tpl->assignDynamic('row', array(
            'VNO' => '&nbsp;',
            'VCOA'=> '&nbsp;',
            'VDESC'=> '',
            'ADD'=> '',
            'SBLN_PREV'=> '',
            'SBLN'=> '',
            'BUDGET_M'=> '',
            'STHN'=> '',
        ));
        $tpl->parseConcatDynamic('row');

      }

      //buat subtotal dccname
      if (($old_did != 0) && ($old_did != $rs0->fields['did']))
      {
        $tpl->assignDynamic('row', array(
          'VNO' => '&nbsp;',
          'VCOA'=> '<b>'.$old_name_short.' TOTAL </b>',
          'VDESC'=> '',
          'ADD'=> '',
          'SBLN_PREV'=> '<b>'.$this->format_money($base,$tot_income - $tot_cost).'</b>',
          'TCOUNT'		=> '',
          'BUDGET_M'=> '<b>'.'</b>',
          'STHN'=> '<b>'.'</b>',
          'SBLN'=> '<b>'.'</b>',
        ));
        $tpl->parseConcatDynamic('row');

        //total all
        $total_all += ($tot_income - $tot_cost);

        for ($i=0; $i<2;$i++)
        {
          $tpl->assignDynamic('row', array(
              'VNO' => '&nbsp;',
              'VCOA'=> '&nbsp;',
              'VDESC'=> '',
              'ADD'=> '',
              'SBLN_PREV'=> '',
              'SBLN'=> '',
              'BUDGET_M'=> '',
              'STHN'=> '',
          ));
          $tpl->parseConcatDynamic('row');
        }

        //reset
        $tot_income = $tot_cost = 0;
      }

      //fill detail values

      if ($rs0->fields['default_debet'] == 'f')
      {
        $val = $rs0->fields['credit'] - $rs0->fields['debet'];
      }
      else
      {
        $val = $rs0->fields['debet'] - $rs0->fields['credit'];
      }

      $tot_count = $rs0->fields['count_credit'] - $rs0->fields['count_debet'];

      if ($rs0->fields['coatid'] == 4) //income
      {
        $tot_income += $val;
      }
      else
      {
        $tot_cost += $val;
      }


      $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> $rs0->fields['coacode'].' '.$rs0->fields['coaname'],
        'VDESC'=> '',
        'ADD'=> '',
        'BUDGET_M'=> $this->format_money($base,$rs0->fields['budget_m']),
        'SBLN'=> '',
        'SBLN_PREV'=> $this->format_money($base,$val),
        'TCOUNT'		=> '<b>'.$tot_count.'</b>',
        'STHN'=> '',
      ));
      $tpl->parseConcatDynamic('row');


      $old_did = $rs0->fields['did'];
      $old_name_short  = $rs0->fields['name_short'] == '' ? 'Others' : $rs0->fields['name_short'];
      $old_coatid  = $rs0->fields['coatid'];
      $rs0->moveNext();
    }

    //buat nilai yang paling akhir
    if ($old_coatid==4)
    {
      $addtxt = 'Income';
      $subtot = $tot_income;
    }
    else
    {
      $addtxt = 'Cost';
      $subtot = $tot_cost;
    }

    $tpl->assignDynamic('row', array(
    'VNO' => '&nbsp;',
    'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$old_name_short.' : '.$addtxt.'</b>',
    'VDESC'=> '',
    'ADD'=> '',
    'SBLN_PREV'=> '<b>'.$this->format_money($base,$subtot).'</b>',
    'TCOUNT'		=> '',
    'BUDGET_M'=> '<b>'.'</b>',
    'STHN'=> '<b>'.'</b>',
    'SBLN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '&nbsp;',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '',
        'SBLN'=> '',
        'BUDGET_M'=> '',
        'STHN'=> '',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
          'VNO' => '&nbsp;',
          'VCOA'=> '<b>'.$old_name_short.' TOTAL </b>',
          'VDESC'=> '',
          'ADD'=> '',
          'SBLN_PREV'=> '<b>'.$this->format_money($base,$tot_income - $tot_cost).'</b>',
          'BUDGET_M'=> '<b>'.'</b>',
          'STHN'=> '<b>'.'</b>',
          'SBLN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    //total all
    $total_all += ($tot_income - $tot_cost);

    $tpl->Assign('TOTALL',$this->format_money($base,$total_all));


    if ($this->get_var('xls')=='yes')
    {
      //langsung aja
      $tpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;
  }/*}}}*/

  //=========================

  function sub_report_income_statement_by_dept_ORG_march162009 ($base)/*{{{*/
  {
    //$base->db->debug = true;

    //if ($mode == '')
    $tpl = $base->_get_tpl('new_pl_printable_dept.html');
    //else
    //$tpl = $base->_get_tpl('new_pl_printable_cc_budget.html');

    $tpl->defineDynamicBlock(array('row'));
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $tbtype = $this->get_var('tbtype');

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=INCOME_STATEMENT_BY_COST_CATEGORY_'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }

    //check
    $sql = "SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
            FROM gl_period a
            WHERE
              DATE('$ryear-$rmonth-1') BETWEEN
              a.gpbegin AND a.gpend
            ORDER BY a.gpbegin DESC ";#echo $sql;
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      //$tpl->parse('main');return $tpl;
      $tpl->assign('row','');
      $tpl->assign('row2','');
      //echo "KOSONG<br><br>";
      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];
    $date_prev = date("Y-m-d",mktime(0,0,0,$rmonth-1,1,$ryear-1));

    $tpl->assign(array(
      'RMONTH'  => $rmonth,
      'RYEAR'   => $ryear,
      'GPID'    => $gpid,
    //'VPERIOD' => $rs->UserDate($rs->fields['gpbegin'],'M Y') .' - '.$rs->UserDate($rs->fields['gpend'],'M Y'),
      'VPERIOD' => "Year $ryear , Month $rmonth",
      'VBLN_PREV'=> 'Real',
      'VBLN'=>      '',
      'VTHN'=>      '',
      'WHAT'=>      '',
    ));


    //loop by dept
    //) p ON ((n.is_inpatient='t' OR n.current_dept_nr=26) AND n.doctor_id=p.pid)
    $sql = "SELECT e.did,b.coaid,
      e.name_short, d.coacode,d.coaname,d.coatid,
      SUM(b.debet) as debet, SUM(b.credit) as credit,
      d.default_debet, d.allow_post
      FROM gl_trans a 
--      LEFT JOIN regpatient f ON (a.regpid=f.regpid) LEFT JOIN department e ON (f.current_dept_nr=e.did),
                      LEFT JOIN
                      (
                        SELECT COALESCE(o.did,p.did) AS real_did,n.regpid
                        FROM regpatient n
                        LEFT JOIN
                        (
                          SELECT MIN(a.did) AS did, c.pid
                          FROM doctor_dept a, emp b, person c
                          WHERE a.empid=b.empid AND b.pid=c.pid AND c.is_doctor='t'
                          GROUP BY c.pid
                        ) p ON ((n.is_inpatient='t' OR n.current_dept_nr=26) AND n.doctor_id=p.pid)
                        LEFT JOIN department o ON (n.is_inpatient='f' AND n.current_dept_nr=o.did AND n.current_dept_nr<>26)
                      ) f ON (a.regpid=f.regpid)
                      LEFT JOIN department e ON (f.real_did=e.did),

      gl_transdetail b, gl_coa d
      WHERE a.gltid=b.gltid AND b.coaid=d.coaid
      AND d.coatid>=4
      AND date_part('month',a.trans_date) = $rmonth
      AND date_part('year',a.trans_date) = $ryear
      AND a.is_posted='t'
      GROUP BY e.did,b.coaid,d.default_debet, d.allow_post,
      e.name_short, d.coacode,d.coaname,d.coatid
      ORDER BY
      e.name_short,d.coatid,d.coacode
      ";
    $rs0 = $base->dbquery($sql);


    $tot_income = $tot_cost = $old_did = $old_coatid = $total_all = 0;
    $old_name_short = '';
    while (!$rs0->EOF)
    {
      if ($tbtype == '')
      {
        //$sales = $this->hitung_gl_income($base,$sql,$tpl,'',true);
      }
      else //group
      {
        //$sales = $this->hitung_gl_income($base,$sql,$tpl,'',false);
      }

      //buat subtotal cost / income
      if ((($old_coatid != 0) && ($old_coatid != $rs0->fields['coatid'])) ||
      (($old_did != 0) && ($old_did != $rs0->fields['did'])))
      {
        if ($old_coatid==4)
        {
          $addtxt = 'Income';
          $subtot = $tot_income;
        }
        else
        {
          $addtxt = 'Cost';
          $subtot = $tot_cost;
        }

        $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$old_name_short.' : '.$addtxt.'</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '<b>'.$this->format_money($base,$subtot).'</b>',
        'BUDGET_M'=> '<b>'.'</b>',
        'STHN'=> '<b>'.'</b>',
        'SBLN'=> '<b>'.'</b>',
        ));
        $tpl->parseConcatDynamic('row');

        $tpl->assignDynamic('row', array(
            'VNO' => '&nbsp;',
            'VCOA'=> '&nbsp;',
            'VDESC'=> '',
            'ADD'=> '',
            'SBLN_PREV'=> '',
            'SBLN'=> '',
            'BUDGET_M'=> '',
            'STHN'=> '',
        ));
        $tpl->parseConcatDynamic('row');

      }

      //buat subtotal dccname
      if (($old_did != 0) && ($old_did != $rs0->fields['did']))
      {
        $tpl->assignDynamic('row', array(
          'VNO' => '&nbsp;',
          'VCOA'=> '<b>'.$old_name_short.' TOTAL </b>',
          'VDESC'=> '',
          'ADD'=> '',
          'SBLN_PREV'=> '<b>'.$this->format_money($base,$tot_income - $tot_cost).'</b>',
          'BUDGET_M'=> '<b>'.'</b>',
          'STHN'=> '<b>'.'</b>',
          'SBLN'=> '<b>'.'</b>',
        ));
        $tpl->parseConcatDynamic('row');

        //total all
        $total_all += ($tot_income - $tot_cost);

        for ($i=0; $i<2;$i++)
        {
          $tpl->assignDynamic('row', array(
              'VNO' => '&nbsp;',
              'VCOA'=> '&nbsp;',
              'VDESC'=> '',
              'ADD'=> '',
              'SBLN_PREV'=> '',
              'SBLN'=> '',
              'BUDGET_M'=> '',
              'STHN'=> '',
          ));
          $tpl->parseConcatDynamic('row');
        }

        //reset
        $tot_income = $tot_cost = 0;
      }

      //fill detail values

      if ($rs0->fields['default_debet'] == 'f')
      {
        $val = $rs0->fields['credit'] - $rs0->fields['debet'];
      }
      else
      {
        $val = $rs0->fields['debet'] - $rs0->fields['credit'];
      }

      if ($rs0->fields['coatid'] == 4) //income
      {
        $tot_income += $val;
      }
      else
      {
        $tot_cost += $val;
      }

      $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> $rs0->fields['coacode'].' '.$rs0->fields['coaname'],
        'VDESC'=> '',
        'ADD'=> '',
        'BUDGET_M'=> $this->format_money($base,$rs0->fields['budget_m']),
        'SBLN'=> '',
        'SBLN_PREV'=> $this->format_money($base,$val),
        'STHN'=> '',
      ));
      $tpl->parseConcatDynamic('row');


      $old_did = $rs0->fields['did'];
      $old_name_short  = $rs0->fields['name_short'] == '' ? 'Others' : $rs0->fields['name_short'];
      $old_coatid  = $rs0->fields['coatid'];
      $rs0->moveNext();
    }

    //buat nilai yang paling akhir
    if ($old_coatid==4)
    {
      $addtxt = 'Income';
      $subtot = $tot_income;
    }
    else
    {
      $addtxt = 'Cost';
      $subtot = $tot_cost;
    }

    $tpl->assignDynamic('row', array(
    'VNO' => '&nbsp;',
    'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$old_name_short.' : '.$addtxt.'</b>',
    'VDESC'=> '',
    'ADD'=> '',
    'SBLN_PREV'=> '<b>'.$this->format_money($base,$subtot).'</b>',
    'BUDGET_M'=> '<b>'.'</b>',
    'STHN'=> '<b>'.'</b>',
    'SBLN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '&nbsp;',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '',
        'SBLN'=> '',
        'BUDGET_M'=> '',
        'STHN'=> '',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
          'VNO' => '&nbsp;',
          'VCOA'=> '<b>'.$old_name_short.' TOTAL </b>',
          'VDESC'=> '',
          'ADD'=> '',
          'SBLN_PREV'=> '<b>'.$this->format_money($base,$tot_income - $tot_cost).'</b>',
          'BUDGET_M'=> '<b>'.'</b>',
          'STHN'=> '<b>'.'</b>',
          'SBLN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    //total all
    $total_all += ($tot_income - $tot_cost);

    $tpl->Assign('TOTALL',$this->format_money($base,$total_all));


    if ($this->get_var('xls')=='yes')
    {
      //langsung aja
      $tpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;
  }/*}}}*/

  //==========================
  function hitung_gl_income($base,$sql,$tpl,$add='',$parse=true)/*{{{*/
  {
    $arr = $base->db->getAll($sql);
    $data = $arr;

    $no = $amo = $amot = 0;
    $data = array_reverse($data);
    $rmonth = $this->get_var('rmonth');
    #print_r($data);exit;
    foreach ($data as $k=>$v)
    {
      $no++;
      if ($v['default_debet'] != 't')
      {
        //$amot -= $v['closingbal'];
        for ($n=1; $n <= $rmonth; $n++)
        {
          $amot -= $v['amount'.$n];
          if($n<$rmonth)
          $amot2 -= $v['amount'.$n];
        }
        $amo -= $v['amount'.$this->get_var('rmonth',date('m'))];
        $amo2 -= $v['amount'.($this->get_var('rmonth',date('m'))-1)];
      }
      else
      {
        //$amot += $v['closingbal'];
        for ($n=1; $n <= $rmonth; $n++)
        {
          $amot += $v['amount'.$n];
          if($n<$rmonth)
          $amot2 += $v['amount'.$n];
        }

        $amo += $v['amount'.$this->get_var('rmonth',date('m'))];
        $amo2 += $v['amount'.($this->get_var('rmonth',date('m'))-1)];
      }
      if ($v['allow_post'] == 'f')
      {
        $v['mycoa'] = '<b>'.$v['mycoa'].'</b>';
      }

      if ($v['level'] == 1 && $v['parent_coaid'] == '' && $parse)
      {
        $tpl->assignDynamic('row', array(
				  'VNO' => '&nbsp;',
				  'VCOA'=> '&nbsp;',
				  'VDESC'=> '',
			  	'SBLN'=> '',
				  'STHN'=> '',
        ));
      }
      $s = '';
      $amount_month = $v['amount'.$this->get_var('rmonth',date('m'))];
      $amount_month2 = $v['amount'.($this->get_var('rmonth',date('m'))-1)];
      //$amount_bal = $v['closingbal'];
      $amount_bal = 0;
      for ($n=1; $n <= $rmonth; $n++)
      {
        $amount_bal += $v['amount'.$n];
        if($n<$rmonth)
        $amount_bal2 += $v['amount'.$n];
      }

      $budget_m = floatval($v['budget_m']);


      $a1=$a2=$a3=$a4 = '';
      $a1_2=$a2_2=$a3_2=$a4_2 = '';
      $a1_3=$a2_3= '';
      if ($add == '-')
      {
        if (round($amount_month) > 0) { $a1="-"; $a2=""; }
        else $amount_month = abs($amount_month);

        if (round($amount_bal) > 0)   { $a3="-"; $a4=""; }
        else $amount_bal = abs($amount_bal);
        //------------------------------------------
        if (round($amount_month2) > 0) { $a1_2="-"; $a2_2=""; }
        else $amount_month2 = abs($amount_month2);

        if (round($amount_bal2) > 0)   { $a3_2="-"; $a4_2=""; }
        else $amount_bal2 = abs($amount_bal2);

        if ($budget_m > 0) { $a1_3="-"; $a2_3=""; }
        else $budget_m = abs($budget_m);
      }
      //for ($i=1;$i< $v['level'];$i++) $s .= '&nbsp;&nbsp;';
      if ($parse)
      {
        $tpl->assignDynamic('row', array(
			  'VNO' 	=> $no.'.',
			  'VCOA'	=> $s . $v['mycoa'],
			  'VDESC'	=> '',
			  'ADD'		=> '',
				// 'SBLN_PREV'	=> (!isset($v['allow_post']) ? $a1_2.$this->format_money($base,$amount_month2).$a2_2 : ''),
			  // 'SBLN'	=> (!isset($v['allow_post']) ? $a1.$this->format_money($base,$amount_month).$a2 : ''),
			  // 'STHN'	=> (!isset($v['allow_post']) ? $a3.$this->format_money($base,$amount_bal).$a4 : ''),
				'SBLN_PREV'	=> (!isset($v['allow_post']) ? $a1_2.number_format($amount_month2, 2, ',', '').$a2_2 : ''),
				'SBLN'	=> (!isset($v['allow_post']) ? $a1.number_format($amount_month, 2, ',', '').$a2 : ''),
			  'STHN'	=> (!isset($v['allow_post']) ? $a3.number_format($amount_bal, 2, ',', '').$a4 : ''),
			  'BUDGET_M'	=> (!isset($v['allow_post']) ? $a3.$this->format_money($base,$budget_m).$a4 : ''),
        ));
        $tpl->parseConcatDynamic('row');
      }
    }
    return array($amo,$amot,$amo2,$amot2);

  }/*}}}*/

	function hitung_gl_income_sentra($base,$sql,$tpl,$add='',$parse=true)/*{{{*/
  {
    $arr = $base->db->getAll($sql);
    $data = $arr;

    $no = $amo = $amot = 0;
    $data = array_reverse($data);
    $rmonth = $this->get_var('rmonth');
   // myprint_r($data);//exit;
		$tamount_month2 = $tamount_month = $tamount_bal = $tbudget_m = 0;
		$old_coagroup = '';
		$i = 0;
    foreach ($data as $k=>$v)
    {
      $no++;
      if ($v['default_debet'] != 't')
      {
        //$amot -= $v['closingbal'];
        for ($n=1; $n <= $rmonth; $n++)
        {
          $amot -= $v['amount'.$n];
          if($n<$rmonth)
          $amot2 -= $v['amount'.$n];
        }
        $amo -= $v['amount'.$this->get_var('rmonth',date('m'))];
        $amo2 -= $v['amount'.($this->get_var('rmonth',date('m'))-1)];
      }
      else
      {
        //$amot += $v['closingbal'];
        for ($n=1; $n <= $rmonth; $n++)
        {
          $amot += $v['amount'.$n];
          if($n<$rmonth)
          $amot2 += $v['amount'.$n];
        }

        $amo += $v['amount'.$this->get_var('rmonth',date('m'))];
        $amo2 += $v['amount'.($this->get_var('rmonth',date('m'))-1)];
      }
      if ($v['allow_post'] == 'f')
      {
        $v['mycoa'] = '<b>'.$v['mycoa'].'</b>';
      }

			if ($v['level'] == 1 && $v['parent_coaid'] == '' && $parse)
      {
        $tpl->assignDynamic('row', array(
          'VNO' => '&nbsp;',
          'VCOA'=> '&nbsp;',
          'VDESC'=> '',
          'SBLN'=> '',
          'STHN'=> '',
        ));
      }
      $s = '';
      $amount_month = $v['amount'.$this->get_var('rmonth',date('m'))];
      $amount_month2 = $v['amount'.($this->get_var('rmonth',date('m'))-1)];
      //$amount_bal = $v['closingbal'];
      $amount_bal = 0;
      for ($n=1; $n <= $rmonth; $n++)
      {
        $amount_bal += $v['amount'.$n];
        if($n<$rmonth)
        $amount_bal2 += $v['amount'.$n];
      }

      $budget_m = floatval($v['budget_m']);


      $a1=$a2=$a3=$a4 = '';
      $a1_2=$a2_2=$a3_2=$a4_2 = '';
      $a1_3=$a2_3= '';
      if ($add == '-')
      {
        if (round($amount_month) > 0) { $a1="-"; $a2=""; }
        else $amount_month = abs($amount_month);

        if (round($amount_bal) > 0)   { $a3="-"; $a4=""; }
        else $amount_bal = abs($amount_bal);
        //------------------------------------------
        if (round($amount_month2) > 0) { $a1_2="-"; $a2_2=""; }
        else $amount_month2 = abs($amount_month2);

        if (round($amount_bal2) > 0)   { $a3_2="-"; $a4_2=""; }
        else $amount_bal2 = abs($amount_bal2);

        if ($budget_m > 0) { $a1_3="-"; $a2_3=""; }
        else $budget_m = abs($budget_m);
      }
      //for ($i=1;$i< $v['level'];$i++) $s .= '&nbsp;&nbsp;';
			
			if($parse){
				$coagroup = substr($v['coacode'],0,3);
//      if($coagroup = 802) $coagroup = 802000;
  	    if (($i > 0) && ($old_coagroup <> $coagroup))
	      {
        	//get coadetail
        	$sql = "SELECT coacode,coaname FROM gl_coa WHERE coacode='{$old_coagroup}000000'";
        	$rsd = $base->dbquery($sql);
        	$coacode = $rsd->fields['coacode'];
        	$coaname = $rsd->fields['coaname'];
        	if (!$v['coacode'])
        	{
          	$coacode = $old_coagroup.'000000';
          	$coaname = '';
        	}
        	/* ebg, bbg sudah di jml sesuai default_debetnya ...*/
					$tpl->assignDynamic('row', array(
					'BGROW' => 'style="background-color:#c2c0c0"',
    	    'VNO'   => '',
  	      'VCOA'  => '<b>'.$coacode.'&nbsp;&nbsp;SUBTOTAL '.$coaname.'</b>',
	        'VDESC' => '',
      	  'ADD'   => '',
    	    // 'SBLN_PREV'  => (!isset($v['allow_post']) ? $a1_2.$this->format_money($base,$amount_month2).$a2_2 : ''),
  	      // 'SBLN' => (!isset($v['allow_post']) ? $a1.$this->format_money($base,$amount_month).$a2 : ''),
	        // 'STHN' => (!isset($v['allow_post']) ? $a3.$this->format_money($base,$amount_bal).$a4 : ''),
        	'SBLN_PREV' => (!isset($v['allow_post']) ? '<b>'.$a1_2.number_format($tamount_month2, 0, ',', '').$a2_2.'</b>' : ''),
        	'SBLN'  => (!isset($v['allow_post']) ? '<b>'.$a1.number_format($tamount_month, 0, ',', '').$a2.'</b>' : ''),
      	  'STHN'  => (!isset($v['allow_post']) ? '<b>'.$a3.number_format($tamount_bal, 0, ',', '').$a4.'</b>' : ''),
    	    'BUDGET_M'  => (!isset($v['allow_post']) ? '<b>'.$a3.$this->format_money($base,$tbudget_m).$a4.'</b>' : ''),
  	      ));
	        $tpl->parseConcatDynamic('row');

        	$old_coagroup = $coagroup;
        	$tamount_month2 = $tamount_month = $tamount_bal = $tbudget_m = 0;
      	}elseif ($old_coagroup==''){
        	$coagroup = substr($v['coacode'],0,3);
        	$old_coagroup = $coagroup;
      	}

			}

      if ($parse)
      {
				$i++;	
				$tamount_month2 += $amount_month2;
				$tamount_month += $amount_month;
				$tamount_bal += $amount_bal;
				$tbudget_m += $budget_m;

        $tpl->assignDynamic('row', array(
				'BGROW' => 'style="background-color:"',
        'VNO'   => $no.'.',
        'VCOA'  => $s . $v['mycoa'],
        'VDESC' => '',
        'ADD'   => '',
        // 'SBLN_PREV'  => (!isset($v['allow_post']) ? $a1_2.$this->format_money($base,$amount_month2).$a2_2 : ''),
        // 'SBLN' => (!isset($v['allow_post']) ? $a1.$this->format_money($base,$amount_month).$a2 : ''),
        // 'STHN' => (!isset($v['allow_post']) ? $a3.$this->format_money($base,$amount_bal).$a4 : ''),
        'SBLN_PREV' => (!isset($v['allow_post']) ? $a1_2.number_format($amount_month2, 0, ',', '').$a2_2 : ''),
        'SBLN'  => (!isset($v['allow_post']) ? $a1.number_format($amount_month, 0, ',', '').$a2 : ''),
        'STHN'  => (!isset($v['allow_post']) ? $a3.number_format($amount_bal, 0, ',', '').$a4 : ''),
        'BUDGET_M'  => (!isset($v['allow_post']) ? $a3.$this->format_money($base,$budget_m).$a4 : ''),
        ));
        $tpl->parseConcatDynamic('row');
      }
    }

		if($parse){
        $coagroup = substr($v['coacode'],0,3);
//      if($coagroup = 802) $coagroup = 802000;
        if ($i > 0)
        {
          //get coadetail
          $sql = "SELECT coacode,coaname FROM gl_coa WHERE coacode='{$old_coagroup}000000'";
          $rsd = $base->dbquery($sql);
          $coacode = $rsd->fields['coacode'];
          $coaname = $rsd->fields['coaname'];
          if (!$v['coacode'])
          {
            $coacode = $old_coagroup.'000000';
            $coaname = '';
          }
          /* ebg, bbg sudah di jml sesuai default_debetnya ...*/
          $tpl->assignDynamic('row', array(
					'BGROW'	=> 'style="background-color:#c2c0c0"',
          'VNO'   => '',
          'VCOA'  => '<b>'.$coacode.'&nbsp;&nbsp;SUBTOTAL '.$coaname.'</b>',
          'VDESC' => '',
          'ADD'   => '',
          // 'SBLN_PREV'  => (!isset($v['allow_post']) ? $a1_2.$this->format_money($base,$amount_month2).$a2_2 : ''),
          // 'SBLN' => (!isset($v['allow_post']) ? $a1.$this->format_money($base,$amount_month).$a2 : ''),
          // 'STHN' => (!isset($v['allow_post']) ? $a3.$this->format_money($base,$amount_bal).$a4 : ''),
          'SBLN_PREV' => (!isset($v['allow_post']) ? '<b>'.$a1_2.number_format($tamount_month2, 0, ',', '').$a2_2.'</b>' : ''),
          'SBLN'  => (!isset($v['allow_post']) ? '<b>'.$a1.number_format($tamount_month, 0, ',', '').$a2.'</b>' : ''),
          'STHN'  => (!isset($v['allow_post']) ? '<b>'.$a3.number_format($tamount_bal, 0, ',', '').$a4.'</b>' : ''),
          'BUDGET_M'  => (!isset($v['allow_post']) ? '<b>'.$a3.$this->format_money($base,$tbudget_m).$a4.'</b>' : ''),
          ));
          $tpl->parseConcatDynamic('row');

        }
      }
//			echo $amot;
    return array($amo,$amot,$amo2,$amot2);

  }/*}}}*/

  function sub_report_income_statement_group ($base,$mode='')/*{{{*/
  {
  //  if($this->S['userdata']->pid==1)$base->db->debug = 1;

    //luki: auto balance ajalah
    loadclass('modules.accounting');
    $app = new Accounting($base,'_dummy');
    $app->sub_balance_ledger_tb($base,false,true);
		$app->sub_ready_to_post($base,false);		


    if ($mode == '')
    $tpl = $base->_get_tpl('new_pl_printable.html');
    else
    $tpl = $base->_get_tpl('new_pl_printable_budget.html');

    $tpl->defineDynamicBlock(array('row'));
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $tbtype = $this->get_var('tbtype');

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=INCOME_STATEMENT'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }

    if ($tbtype == 'group')
    {
      //return $this->sub_report_income_statement_group($base);
    }

     if($rmonth > 12)
     {
     	$bulan_period = 12;
     }
     else
     	$bulan_period = $rmonth;

    //check
    $sql = "SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
            FROM gl_period a
            WHERE 
              DATE('$ryear-$bulan_period-1') BETWEEN 
              a.gpbegin AND a.gpend
            ORDER BY a.gpbegin DESC ";#echo $sql;
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      //$tpl->parse('main');return $tpl;
      $tpl->assign('row','');
      $tpl->assign('row2','');
      //echo "KOSONG<br><br>";
      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];
    $date_prev = date("Y-m-d",mktime(0,0,0,$rmonth-1,1,$ryear-1));
    /*  $gpid_prev = $base->dbGetOne("SELECT a.gpid FROM gl_period a WHERE DATE('".$date_prev."') BETWEEN a.gpbegin AND a.gpend LIMIT 1");
     */
    if ($rs === FALSE)
    {
      return $base->get_message_page('accounting_report: Exception '.$base->db->errorMsg() . " $sql");
    }

    $header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);
    $tpl->assign(array(
      'RMONTH'  => $rmonth,
      'RYEAR'   => $ryear,
      'GPID'    => $gpid,
      'header_print' => ($this->get_var('xls')!='yes') ? $header_print : '',
      'header_excel' => ($this->get_var('xls')=='yes') ? $header_excel : ''
    ));


    $tpl->assign(array(
      #'VPERIOD' => $rs->UserDate($rs->fields['gpbegin'],'M Y') .' - '.$rs->UserDate($rs->fields['gpend'],'M Y'),
      'VPERIOD'    => $rmonth > 12 ? $rmonth."-".$ryear : $rs->UserDate($ryear."-".$rmonth.'-1', 'F Y'),
      'VBLN_PREV'=> $rmonth > 13 ? ($rmonth-1) : $rs->UserDate($date_prev,'F'),
      'VBLN'=> $rmonth > 12 ? $rmonth : $rs->UserDate('2007-'.$this->get_var('rmonth').'-1','F'),
      'VTHN'=> $rmonth > 12 ? $this->get_var('ryear') : $rs->UserDate($this->get_var('ryear').'-'.$this->get_var('rmonth').'-1','Y'),
    ));

    //hasil usaha
    $sql = "SELECT
              -- a.closingbal,
              -- a.amount".$this->get_var('rmonth',date('m')).",
              a.*,
              b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
              format_coa(b.coacode,b.coaname) AS mycoa,
              f.coatype,
              (SELECT k.bval FROM budget_coa k WHERE k.coaid=a.coaid AND k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
            FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
            WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
              b.coatid=4 AND
							b.coacode::integer < 501000000 AND
              c.gpid='$gpid'
            ORDER BY b.coacode DESC,b.coatid,b.level ASC";#echo $sql;
    $sales = $this->hitung_gl_income_sentra($base,$sql,$tpl);
    $sales[0] = -1 * $sales[0];
    $sales[1] = -1 * $sales[1];

    $sales[2] = -1 * $sales[2];
    $sales[3] = -1 * $sales[3];

    $tpl->assignDynamic('row', array(
			  'BGROW' => 'style="background-color:"',
        'VNO' => '&nbsp;',
        #'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;TOTAL INCOME</b>',
        'VCOA'=> '<b>TOTAL INCOME</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> ($this->get_var('xls')=='yes') ? '<b>'.number_format($sales[2], 0, ',', '').'</b>' : '<b>'.$this->format_money($base,$sales[2]).'</b>',
        'BUDGET_M'=> '',
        'SBLN'=> ($this->get_var('xls')=='yes') ? '<b>'.number_format($sales[0], 0, ',', '').'</b>' : '<b>'.$this->format_money($base,$sales[0]).'</b>',
        'STHN'=> ($this->get_var('xls')=='yes') ? '<b>'.number_format($sales[1], 0, ',', '').'</b>' : '<b>'.$this->format_money($base,$sales[1]).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
				'BGROW' => 'style="background-color:"',
        'VNO' => '&nbsp;',
        'VCOA'=> '<h3>&nbsp;</h3>',
        'VDESC'=> '<h3>&nbsp;</h3>',
        'ADD'=> '',
        'SBLN_PREV'=> '<h3>&nbsp;</h3>',
        'SBLN'=> '<h3>&nbsp;</h3>',
        'BUDGET_M'=> '',
        'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');

    /*
    //HPP, DIRECT COST
    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$base->getLang('DIRECT COST').'</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '<b>'.'</b>',
        'SBLN'=> '<b>'.'</b>',
        'BUDGET_M'=> '',
        'STHN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');
    */

    $sql = "SELECT
              -- a.closingbal,
              -- a.amount".$this->get_var('rmonth',date('m')).",
              a.*,
              b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
              format_coa(b.coacode,b.coaname) AS mycoa,
              f.coatype,
              (SELECT k.bval FROM budget_coa k WHERE k.coaid=a.coaid AND k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
            FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
            WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
              b.coacode::integer >= 501000000 AND --  LIKE '5%'  AND
              c.gpid=$gpid
            ORDER BY b.coacode DESC,b.coatid,b.level ASC";
    //print_r($cogs);
    $cogs = $this->hitung_gl_income_sentra($base,$sql,$tpl);

    /*
    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;TOTAL DIRECT COST</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '<b>'.$this->format_money($base,$cogs[2]).'</b>',
        'BUDGET_M'=> '',
        'SBLN'=> '<b>'.$this->format_money($base,$cogs[0]).'</b>',
        'STHN'=> '<b>'.$this->format_money($base,$cogs[1]).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<h3>&nbsp;</h3>',
        'VDESC'=> '<h3>&nbsp;</h3>',
        'ADD'=> '',
        'SBLN_PREV'=> '<h3>&nbsp;</h3>',
        'SBLN'=> '<h3>&nbsp;</h3>',
        'BUDGET_M'=> '',
        'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');


    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<b>GROSS MARGIN</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '<b>'.$this->format_money($base,$sales[2]-$cogs[2]).'</b>',
        'SBLN'=> '<b>'.$this->format_money($base,$sales[0]-$cogs[0]).'</b>',
        'BUDGET_M'=> '',
        'STHN'=> '<b>'.$this->format_money($base,$sales[1]-$cogs[1]).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<h3>&nbsp;</h3>',
        'VDESC'=> '<h3>&nbsp;</h3>',
        'ADD'=> '',
        'SBLN_PREV'=> '<h3>&nbsp;</h3>',
        'SBLN'=> '<h3>&nbsp;</h3>',
        'BUDGET_M'=> '',
        'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');


    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$base->getLang('BEBAN OPERASIONAL').'</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '<b>'.'</b>',
        'SBLN'=> '<b>'.'</b>',
        'BUDGET_M'=> '',
        'STHN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');
    */

    $sql = "SELECT
              -- a.closingbal,
              -- a.amount".$this->get_var('rmonth',date('m')).",
              a.*,
              b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
              format_coa(b.coacode,b.coaname) AS mycoa,
              f.coatype,
              (SELECT k.bval FROM budget_coa k WHERE k.coaid=a.coaid AND k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
            FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
            WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
              --b.default_account = '' AND
              b.coacode BETWEEN '520000' AND '539999' 
              --b.coacode BETWEEN '700000' AND '723999' 
              AND c.gpid=$gpid
	    --ORDER BY b.coatid,b.level,b.coacode DESC
	    ORDER BY b.coacode DESC,b.coatid,b.level,b.coacode ASC";

    $cost = $this->hitung_gl_income_sentra($base,$sql,$tpl);

    /*
    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<h3>&nbsp;</h3>',
        'VDESC'=> '<h3>&nbsp;</h3>',
        'ADD'=> '',
        'SBLN_PREV'=> '<h3>&nbsp;</h3>',
        'SBLN'=> '<h3>&nbsp;</h3>',
        'BUDGET_M'=> '',
        'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;TOTAL '.$base->getLang('BEBAN OPERASIONAL').'</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '<b>'.$this->format_money($base,$cost[2]).'</b>',
        'SBLN'=> '<b>'.$this->format_money($base,$cost[0]).'</b>',
        'BUDGET_M'=> '',
        'STHN'=> '<b>'.$this->format_money($base,$cost[1]).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<h3>&nbsp;</h3>',
        'VDESC'=> '<h3>&nbsp;</h3>',
        'ADD'=> '',
        'SBLN_PREV'=> '<h3>&nbsp;</h3>',
        'SBLN'=> '<h3>&nbsp;</h3>',
        'BUDGET_M'=> '',
        'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$base->getLang('BEBAN DAN PENDAPATAN NON OPERASIONAL').'</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '<b>'.'</b>',
        'SBLN'=> '<b>'.'</b>',
        'BUDGET_M'=> '',
        'STHN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');
    */

    $sql = "SELECT
              -- a.closingbal,
              -- a.amount".$this->get_var('rmonth',date('m')).",
              a.*,
              b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
              format_coa(b.coacode,b.coaname) AS mycoa,
              f.coatype,
              (SELECT k.bval FROM budget_coa k WHERE k.coaid=a.coaid AND k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
            FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
            WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
              b.coacode BETWEEN '540000' AND '569999' 
              --b.coacode BETWEEN '800000' AND '899999' 
              AND c.gpid=$gpid
	    --ORDER BY b.coatid,b.level,b.coacode DESC
		ORDER BY b.coacode DESC ,b.coatid,b.level ASC";
    $cost2 = $this->hitung_gl_income_sentra($base,$sql,$tpl);

    /*
    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<h3>&nbsp;</h3>',
        'VDESC'=> '<h3>&nbsp;</h3>',
        'ADD'=> '',
        'SBLN_PREV'=> '<h3>&nbsp;</h3>',
        'SBLN'=> '<h3>&nbsp;</h3>',
        'BUDGET_M'=> '',
        'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;TOTAL<br>&nbsp;&nbsp;&nbsp;&nbsp;'.$base->getLang('BEBAN DAN PENDAPATAN NON OPERASIONAL').'</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '<b>'.$this->format_money($base,$cost2[2]).'</b>',
        'SBLN'=> '<b>'.$this->format_money($base,$cost2[0]).'</b>',
        'STHN'=> '<b>'.$this->format_money($base,$cost2[1]).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<h3>&nbsp;</h3>',
        'VDESC'=> '<h3>&nbsp;</h3>',
        'ADD'=> '',
        'SBLN_PREV'=> '<h3>&nbsp;</h3>',
        'SBLN'=> '<h3>&nbsp;</h3>',
        'BUDGET_M'=> '',
        'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<b>'.$base->getLang('LABA RUGI DAN BERSIH SEBELUM PAJAK').'</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '<b>'.$this->format_money($base,($sales[2]-$cogs[2]-$cost[2]-$cost2[2])).'</b>',
        'SBLN'=> '<b>'.$this->format_money($base,($sales[0]-$cogs[0]-$cost[0]-$cost2[0])).'</b>',
        'STHN'=> '<b>'.$this->format_money($base,($sales[1]-$cogs[1]-$cost[1]-$cost2[1])).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<h3>&nbsp;</h3>',
        'VDESC'=> '<h3>&nbsp;</h3>',
        'ADD'=> '',
        'SBLN_PREV'=> '<h3>&nbsp;</h3>',
        'SBLN'=> '<h3>&nbsp;</h3>',
        'BUDGET_M'=> '',
        'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');


    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$base->getLang('BIAYA PAJAK PENGHASILAN').'</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '',
        'SBLN'=> '',
        'BUDGET_M'=> '',
        'STHN'=> '',
    ));
    $tpl->parseConcatDynamic('row');
    */

    $sql = "SELECT
              -- a.closingbal,
              -- a.amount".$this->get_var('rmonth',date('m')).",
              a.*,
              b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
              format_coa(b.coacode,b.coaname) AS mycoa,
              f.coatype,
              (SELECT k.bval FROM budget_coa k WHERE k.coaid=a.coaid AND k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
            FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
            WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
              b.coacode::integer >= 5700000000000
              AND c.gpid=$gpid
	    --ORDER BY b.coatid,b.level,b.coacode DESC
		ORDER BY b.coacode DESC,b.coatid,b.level ASC";

    $pph = $this->hitung_gl_income_sentra($base,$sql,$tpl);

    /*
    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$base->getLang('TOTAL BIAYA PAJAK PENGHASILAN').'</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '<b>'.$this->format_money($base,$pph[2]).'</b>',
        'SBLN'=> '<b>'.$this->format_money($base,$pph[0]).'</b>',
        'BUDGET_M'=> '',
        'STHN'=> '<b>'.$this->format_money($base,$pph[1]).'</b>',
    ));
    $tpl->parseConcatDynamic('row');
    */

    $tot_cog1 = $cogs[2] + $cost[2] + $cost2[2];
    $tot_cog2 = $cogs[0] + $cost[0] + $cost2[0];
    $tot_cog3 = $cogs[1] + $cost[1] + $cost2[1];

    $tpl->assignDynamic('row', array(
				'BGROW' => 'style="background-color:"',
        'VNO' => '&nbsp;',
        'VCOA'=> '<b>TOTAL DIRECT COST</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> ($this->get_var('xls')=='yes') ? '<b>'.number_format($tot_cog1, 0, ',', '').'</b>' : '<b>'.$this->format_money($base, $tot_cog1).'</b>',
        'BUDGET_M'=> '',
        'SBLN'=> ($this->get_var('xls')=='yes') ? '<b>'.number_format($tot_cog2, 0, ',', '').'</b>' : '<b>'.$this->format_money($base, $tot_cog2).'</b>',
        'STHN'=> ($this->get_var('xls')=='yes') ? '<b>'.number_format($tot_cog3, 0, ',', '').'</b>' : '<b>'.$this->format_money($base, $tot_cog3).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
				'BGROW' => 'style="background-color:"',
        'VNO' => '&nbsp;',
        'VCOA'=> '<h3>&nbsp;</h3>',
        'VDESC'=> '<h3>&nbsp;</h3>',
        'ADD'=> '',
        'SBLN_PREV'=> '<h3>&nbsp;</h3>',
        'SBLN'=> '<h3>&nbsp;</h3>',
        'BUDGET_M'=> '',
        'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
				'BGROW' => 'style="background-color:"',
        'VNO' => '&nbsp;',
        #'VCOA'=> '<b>'.$base->getLang('LABA / RUGI BERSIH SETELAH PAJAK').'</b>',
        'VCOA'=> '<b>'.$base->getLang('TOTAL LABA / RUGI').'</b>',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> ($this->get_var('xls')=='yes') ? '<b>'.number_format(($sales[2]-$cogs[2]-$cost[2]-$cost2[2]-$pph[2]), 0, ',', '').'</b>' :'<b>'.$this->format_money($base,($sales[2]-$cogs[2]-$cost[2]-$cost2[2]-$pph[2])).'</b>',
        'SBLN'=> ($this->get_var('xls')=='yes') ? '<b>'.number_format(($sales[0]-$cogs[0]-$cost[0]-$cost2[0]-$pph[0]), 0, ',', '').'</b>' :'<b>'.$this->format_money($base,($sales[0]-$cogs[0]-$cost[0]-$cost2[0]-$pph[0])).'</b>',
        'BUDGET_M'=> '',
        'STHN'=> ($this->get_var('xls')=='yes') ? '<b>'.number_format(($sales[1]-$cogs[1]-$cost[1]-$cost2[1]-$pph[1]), 0, ',', '').'</b>' :'<b>'.$this->format_money($base,($sales[1]-$cogs[1]-$cost[1]-$cost2[1]-$pph[1])).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    //hack: for other functions ...
    $this->arr_result['net_profit_after_tax_prev_m'] = ($sales[2]-$cogs[2]-$cost[2]-$cost2[2]-$pph[2]);
    $this->arr_result['net_profit_after_tax_m'] = ($sales[0]-$cogs[0]-$cost[0]-$cost2[0]-$pph[0]);
    $this->arr_result['net_profit_after_tax_y'] = ($sales[1]-$cogs[1]-$cost[1]-$cost2[1]-$pph[1]);



    $this->tpl = $tpl;

    //langsung aja
    if ($this->get_var('xls')=='yes')
    {
      $tpl->echoParsedPage();
      exit;
    }

  }/*}}}*/

  function sub_report_income_statement_group_old ($base,$mode='')/*{{{*/
  {
    //luki: auto balance ajalah
    loadclass('modules.accounting');
    $app = new Accounting($base,'_dummy');
    $app->sub_balance_ledger_tb($base,false,true);

    if ($mode == '')
    $tpl = $base->_get_tpl('new_pl_printable.html');
    else
    $tpl = $base->_get_tpl('new_pl_printable_budget.html');

    $tpl->defineDynamicBlock(array('row'));
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $tbtype = $this->get_var('tbtype');

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=INCOME_STATEMENT'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }

    if ($tbtype == 'group')
    {
      //return $this->sub_report_income_statement_group($base);
    }
    //$base->db->debug = 1;

    //check
    $sql = "SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
						FROM gl_period a
						WHERE 
						  DATE('$ryear-$rmonth-1') BETWEEN 
						  a.gpbegin AND a.gpend
						ORDER BY a.gpbegin DESC ";#echo $sql;
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      //$tpl->parse('main');return $tpl;
      $tpl->assign('row','');
      $tpl->assign('row2','');
      //echo "KOSONG<br><br>";
      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];
    $date_prev = date("Y-m-d",mktime(0,0,0,$rmonth-1,1,$ryear-1));
    /*	$gpid_prev = $base->dbGetOne("SELECT a.gpid	FROM gl_period a WHERE DATE('".$date_prev."') BETWEEN a.gpbegin AND a.gpend LIMIT 1");
     */
    if ($rs === FALSE)
    {
      return $base->get_message_page('accounting_report: Exception '.$base->db->errorMsg() . " $sql");
    }

    $tpl->assign(array(
      'RMONTH'  => $rmonth,
      'RYEAR'   => $ryear,
      'GPID'    => $gpid,
    ));


    $tpl->assign(array(
			#'VPERIOD' => $rs->UserDate($rs->fields['gpbegin'],'M Y') .' - '.$rs->UserDate($rs->fields['gpend'],'M Y'),
			'VPERIOD'    => $rs->UserDate($ryear."-".$rmonth.'-1', 'F Y'),
			'VBLN_PREV'=>$rs->UserDate($date_prev,'F'),
			'VBLN'=>$rs->UserDate('2007-'.$this->get_var('rmonth').'-1','F'),
			'VTHN'=>$rs->UserDate($this->get_var('ryear').'-'.$this->get_var('rmonth').'-1','Y'),
    ));

    //hasil usaha
    $sql = "SELECT
              -- a.closingbal,
							-- a.amount".$this->get_var('rmonth',date('m')).",
              a.*,
						  b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
							format_coa(b.coacode,b.coaname) AS mycoa,
							f.coatype,
              (SELECT k.bval FROM budget_coa k WHERE k.coaid=a.coaid AND k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
						FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
						WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
							b.coatid=4 AND
							c.gpid='$gpid'
						ORDER BY b.coatid,b.level,b.coacode DESC";#echo $sql;
    $sales = $this->hitung_gl_income($base,$sql,$tpl);
    $sales[0] = -1 * $sales[0];
    $sales[1] = -1 * $sales[1];

    $sales[2] = -1 * $sales[2];
    $sales[3] = -1 * $sales[3];

    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;TOTAL INCOME</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.$this->format_money($base,$sales[2]).'</b>',
			  'BUDGET_M'=> '',
			  'SBLN'=> '<b>'.$this->format_money($base,$sales[0]).'</b>',
			  'STHN'=> '<b>'.$this->format_money($base,$sales[1]).'</b>',
    ));
    $tpl->parseConcatDynamic('row');


    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<h3>&nbsp;</h3>',
			  'VDESC'=> '<h3>&nbsp;</h3>',
			  'ADD'=> '',
				'SBLN_PREV'=> '<h3>&nbsp;</h3>',
			  'SBLN'=> '<h3>&nbsp;</h3>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');



    //HPP, DIRECT COST

    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$base->getLang('DIRECT COST').'</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.'</b>',
			  'SBLN'=> '<b>'.'</b>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $sql = "SELECT
              -- a.closingbal,
							-- a.amount".$this->get_var('rmonth',date('m')).",
              a.*,
						  b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
							format_coa(b.coacode,b.coaname) AS mycoa,
							f.coatype,
              (SELECT k.bval FROM budget_coa k WHERE k.coaid=a.coaid AND k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
						FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
						WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
							b.coacode LIKE '51%' AND
							c.gpid=$gpid
						ORDER BY b.coatid,b.level,b.coacode DESC";
    //print_r($cogs);
    $cogs = $this->hitung_gl_income($base,$sql,$tpl);
    //echo $sql;
    //print_r($cogs);
    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;TOTAL DIRECT COST</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.$this->format_money($base,$cogs[2]).'</b>',
			  'BUDGET_M'=> '',
			  'SBLN'=> '<b>'.$this->format_money($base,$cogs[0]).'</b>',
			  'STHN'=> '<b>'.$this->format_money($base,$cogs[1]).'</b>',
    ));
    $tpl->parseConcatDynamic('row');



    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<h3>&nbsp;</h3>',
			  'VDESC'=> '<h3>&nbsp;</h3>',
			  'ADD'=> '',
				'SBLN_PREV'=> '<h3>&nbsp;</h3>',
			  'SBLN'=> '<h3>&nbsp;</h3>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');


    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>GROSS MARGIN</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.$this->format_money($base,$sales[2]-$cogs[2]).'</b>',
			  'SBLN'=> '<b>'.$this->format_money($base,$sales[0]-$cogs[0]).'</b>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<b>'.$this->format_money($base,$sales[1]-$cogs[1]).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<h3>&nbsp;</h3>',
			  'VDESC'=> '<h3>&nbsp;</h3>',
			  'ADD'=> '',
				'SBLN_PREV'=> '<h3>&nbsp;</h3>',
			  'SBLN'=> '<h3>&nbsp;</h3>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');


    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$base->getLang('BEBAN OPERASIONAL').'</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.'</b>',
			  'SBLN'=> '<b>'.'</b>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $sql = "SELECT
              -- a.closingbal,
							-- a.amount".$this->get_var('rmonth',date('m')).",
              a.*,
						  b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
							format_coa(b.coacode,b.coaname) AS mycoa,
							f.coatype,
              (SELECT k.bval FROM budget_coa k WHERE k.coaid=a.coaid AND k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
						FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
						WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
							--b.default_account = '' AND
							b.coacode BETWEEN '520000' AND '539999' 
							--b.coacode BETWEEN '700000' AND '723999' 
              AND c.gpid=$gpid
						ORDER BY b.coatid,b.level,b.coacode DESC";

    $cost = $this->hitung_gl_income($base,$sql,$tpl);

    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<h3>&nbsp;</h3>',
			  'VDESC'=> '<h3>&nbsp;</h3>',
			  'ADD'=> '',
				'SBLN_PREV'=> '<h3>&nbsp;</h3>',
			  'SBLN'=> '<h3>&nbsp;</h3>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;TOTAL '.$base->getLang('BEBAN OPERASIONAL').'</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.$this->format_money($base,$cost[2]).'</b>',
			  'SBLN'=> '<b>'.$this->format_money($base,$cost[0]).'</b>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<b>'.$this->format_money($base,$cost[1]).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<h3>&nbsp;</h3>',
			  'VDESC'=> '<h3>&nbsp;</h3>',
			  'ADD'=> '',
				'SBLN_PREV'=> '<h3>&nbsp;</h3>',
			  'SBLN'=> '<h3>&nbsp;</h3>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$base->getLang('BEBAN DAN PENDAPATAN NON OPERASIONAL').'</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.'</b>',
			  'SBLN'=> '<b>'.'</b>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $sql = "SELECT
              -- a.closingbal,
							-- a.amount".$this->get_var('rmonth',date('m')).",
              a.*,
						  b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
							format_coa(b.coacode,b.coaname) AS mycoa,
							f.coatype,
              (SELECT k.bval FROM budget_coa k WHERE k.coaid=a.coaid AND k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
						FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
						WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
							b.coacode BETWEEN '540000' AND '569999' 
							--b.coacode BETWEEN '800000' AND '899999' 
              AND c.gpid=$gpid
						ORDER BY b.coatid,b.level,b.coacode DESC";
    $cost2 = $this->hitung_gl_income($base,$sql,$tpl);

    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<h3>&nbsp;</h3>',
			  'VDESC'=> '<h3>&nbsp;</h3>',
			  'ADD'=> '',
				'SBLN_PREV'=> '<h3>&nbsp;</h3>',
			  'SBLN'=> '<h3>&nbsp;</h3>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;TOTAL<br>&nbsp;&nbsp;&nbsp;&nbsp;'.$base->getLang('BEBAN DAN PENDAPATAN NON OPERASIONAL').'</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.$this->format_money($base,$cost2[2]).'</b>',
			  'SBLN'=> '<b>'.$this->format_money($base,$cost2[0]).'</b>',
			  'STHN'=> '<b>'.$this->format_money($base,$cost2[1]).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<h3>&nbsp;</h3>',
			  'VDESC'=> '<h3>&nbsp;</h3>',
			  'ADD'=> '',
				'SBLN_PREV'=> '<h3>&nbsp;</h3>',
			  'SBLN'=> '<h3>&nbsp;</h3>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>'.$base->getLang('LABA RUGI DAN BERSIH SEBELUM PAJAK').'</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.$this->format_money($base,($sales[2]-$cogs[2]-$cost[2]-$cost2[2])).'</b>',
			  'SBLN'=> '<b>'.$this->format_money($base,($sales[0]-$cogs[0]-$cost[0]-$cost2[0])).'</b>',
			  'STHN'=> '<b>'.$this->format_money($base,($sales[1]-$cogs[1]-$cost[1]-$cost2[1])).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<h3>&nbsp;</h3>',
			  'VDESC'=> '<h3>&nbsp;</h3>',
			  'ADD'=> '',
				'SBLN_PREV'=> '<h3>&nbsp;</h3>',
			  'SBLN'=> '<h3>&nbsp;</h3>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');



    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$base->getLang('BIAYA PAJAK PENGHASILAN').'</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '',
			  'SBLN'=> '',
			  'BUDGET_M'=> '',
			  'STHN'=> '',
    ));
    $tpl->parseConcatDynamic('row');

    $sql = "SELECT
              -- a.closingbal,
							-- a.amount".$this->get_var('rmonth',date('m')).",
              a.*,
						  b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.parent_coaid,b.level,
							format_coa(b.coacode,b.coaname) AS mycoa,
							f.coatype,
              (SELECT k.bval FROM budget_coa k WHERE k.coaid=a.coaid AND k.byear=$ryear AND k.bmonth=$rmonth LIMIT 1) AS budget_m
						FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
						WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
							b.coacode >= '570000'
              AND c.gpid=$gpid
						ORDER BY b.coatid,b.level,b.coacode DESC";

    $pph = $this->hitung_gl_income($base,$sql,$tpl);

    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$base->getLang('TOTAL BIAYA PAJAK PENGHASILAN').'</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.$this->format_money($base,$pph[2]).'</b>',
			  'SBLN'=> '<b>'.$this->format_money($base,$pph[0]).'</b>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<b>'.$this->format_money($base,$pph[1]).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<h3>&nbsp;</h3>',
			  'VDESC'=> '<h3>&nbsp;</h3>',
			  'ADD'=> '',
				'SBLN_PREV'=> '<h3>&nbsp;</h3>',
			  'SBLN'=> '<h3>&nbsp;</h3>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<h3>&nbsp;</h3>',
    ));
    $tpl->parseConcatDynamic('row');


    $tpl->assignDynamic('row', array(
			  'VNO' => '&nbsp;',
			  'VCOA'=> '<b>'.$base->getLang('LABA / RUGI BERSIH SETELAH PAJAK').'</b>',
			  'VDESC'=> '',
			  'ADD'=> '',
				'SBLN_PREV'=> '<b>'.$this->format_money($base,($sales[2]-$cogs[2]-$cost[2]-$cost2[2]-$pph[2])).'</b>',
			  'SBLN'=> '<b>'.$this->format_money($base,($sales[0]-$cogs[0]-$cost[0]-$cost2[0]-$pph[0])).'</b>',
			  'BUDGET_M'=> '',
			  'STHN'=> '<b>'.$this->format_money($base,($sales[1]-$cogs[1]-$cost[1]-$cost2[1]-$pph[1])).'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    //hack: for other functions ...
    $this->arr_result['net_profit_after_tax_prev_m'] = ($sales[2]-$cogs[2]-$cost[2]-$cost2[2]-$pph[2]);
    $this->arr_result['net_profit_after_tax_m'] = ($sales[0]-$cogs[0]-$cost[0]-$cost2[0]-$pph[0]);
    $this->arr_result['net_profit_after_tax_y'] = ($sales[1]-$cogs[1]-$cost[1]-$cost2[1]-$pph[1]);



    $this->tpl = $tpl;

    //langsung aja
    if ($this->get_var('xls')=='yes')
    {
      $tpl->echoParsedPage();
      exit;
    }

  }/*}}}*/

  function sub_report_ratio_analysis_m ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('accrep_ratio_analysis.html');

    $tpl->defineDynamicBlock(array('row'));

    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));

    $tpl->assign(array(
      'WHAT'  => "",
      'PERIODE'  => "Month: $rmonth Year: $ryear",
    ));

    //kumpulin data p/l
    $this->sub_report_income_statement_group ($base);
    //kumpilin data b/s
    $this->sub_report_balance_sheet ($base,'yes');

    //ROA: net profit after tax / total asset
    /*
     $data = new JPGraph;
     $data->rawdata->tipe = "3dbar";
     $data->rawdata->title = "ROA";
     $data->rawdata->xtitle = "";
     $data->rawdata->ytitle = "Tahun";
     $val = array();
     $val[] = (round(($this->arr_result['net_profit_after_tax_y']/$this->_total_asset)*100,3));
     $data->add($val);
     $data->rawdata->xlabels = array("2007","2008","avg");
     $data->rawdata->margin = array(20,20,20,30);
     $data->rawdata->imgsize = array(200,100);
     $data->rawdata->tick = 0.0001;
     */

    $tpl->assignDynamic('row',array(
      'TITLE' => "Return On Asset",
      'VAL'   => round(($this->arr_result['net_profit_after_tax_y']/$this->_total_asset)*100,3)."%",
      'CHART' => '( '.$this->format_money($base,$this->arr_result['net_profit_after_tax_y']).'/'.$this->format_money($base,$this->_total_asset).' x100% )',
    //'CHART' => '( '.$this->format_money($base,$this->arr_result['net_profit_after_tax_y']).'/'.$this->format_money($base,$this->_total_asset).' x100% )'.'<img src="'.$data->get_url_link().'" onLoad="mywait.innerHTML=\'\';return true;">',
    ));
    $tpl->parseConcatDynamic('row');



    //ROE: net profit after tax / total equity
    $tpl->assignDynamic('row',array(
      'TITLE' => "Return On Equity",
      'VAL'   => round(($this->arr_result['net_profit_after_tax_y']/$this->_total_equity)*100,3)."%",
      'CHART' => '( '.$this->format_money($base,$this->arr_result['net_profit_after_tax_y']).'/'.$this->format_money($base,$this->_total_equity).' x100% )',
    ));
    $tpl->parseConcatDynamic('row');

    //ROE: net profit after tax / total equity
    $tpl->assignDynamic('row',array(
      'TITLE' => "Current Ratio",
      'VAL'   => round(($this->_total_asset/$this->_total_liability)*100,3)."%",
      'CHART' => '( '.$this->format_money($base,$this->_total_asset).'/'.$this->format_money($base,$this->_total_liability).' x100% )',
    ));
    $tpl->parseConcatDynamic('row');






    $this->tpl = $tpl;

  }/*}}}*/



  function sub_report_balance_sheet_pdf($base)/*{{{*/
  {
    die('NOT YET');
    $tpl = $base->_get_tpl('accrep_balance_sheet_printable.html');
    $this->_fill_static_report($base,$tpl);

    //check
    $gpid = $this->get_var('gpid',0);
    $sql = "SELECT a.* FROM gl_period a
						WHERE 
						  a.gpid=$gpid";
    $rs = $base->dbQuery($sql);
    if ($rs === FALSE)
    {
      return $base->get_message_page('accounting_report: Exception '.$base->db->errorMsg() . " $sql");
    }
    if ($rs->EOF)
    {
      //todo: what to do ?
      $tpl->parse('main');return $tpl;
    }

    $tpl->assign(array(
			'VPERIOD' => $rs->UserDate($rs->fields['gpbegin'],'M Y') .' - '.$rs->UserDate($rs->fields['gpend'],'M Y'),
      'PDF_URL'   => "?mod=accounting_report&cmd=report_balance_sheet_pdf&ryear=$ryear&rmonth=$rmonth&" . MYSID,
      'CSV_URL'   => "?mod=accounting_report&cmd=report_balance_sheet_csv&ryear=$ryear&rmonth=$rmonth&" . MYSID,
    ));

    //B.S Asset
    $ret = $this->_fill_bal_sheet($base,$tpl,1,$rs->fields['gpend'],'main.row');
    if ($ret == false) return $tpl;

    //B.S Liability
    $ret = $this->_fill_bal_sheet($base,$tpl,2,$rs->fields['gpend'],'main.row2');
    if ($ret == false) return $tpl;
    //$base->db->debug = 2;
    //B.S Equity
    $ret = $this->_fill_bal_sheet($base,$tpl,3,$rs->fields['gpend'],'main.row2');

    $tpl->assignDynamic('row2', array(
				  'VNO' => '&nbsp;',
				  'VCOA' => '<br><b>TOTAL </b>',
				  'VDESC'=> '&nbsp;',
			  	'SBLN'=> '&nbsp;',
				  'STHN'=> '<br>&nbsp;<b>'.$this->format_money($base,$this->_total_liability+$this->_total_equity).'</b>',
    ));


    $this->tpl =& $tpl;
  }/*}}}*/


  function sub_report_cash_flow ($base) /*{{{*/
  {
   //  if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('accrep_cf.html');

    $this->_fill_static_report($base, $tpl);

    $m = $this->get_var('rmonth');
    $y = $this->get_var('ryear');

    $orig_startdate = '01-'.$m.'-'.$y;
    $orig_startdate = $base->dbGetOne("SELECT '".$orig_startdate."'::date");
    $orig_enddate = $base->dbGetOne("SELECT (date_trunc('MONTH', '".$orig_startdate."'::date) + INTERVAL '1 MONTH - 1 day')::DATE");

    if ($this->get_var('xls') == 'yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=CASH_FLOW_'.$orig_startdate.'_'.$orig_enddate.'.xls');

      $this->no_format_money = true;
    }

    $dp = new dateparse;
    $tpl->defineDynamicBlock(array('row','row_bbalance_det','row_ebalance_det'));

    $startdate = $dp->iddate2isodate($orig_startdate);
    $enddate = $dp->iddate2isodate($orig_enddate);

    // B : tanggal begining balance
    $b_edate = date('Y-m-d',strtotime('-1 day',strtotime($orig_startdate)));
    $b_sdate = date('Y-m-01',strtotime($b_edate));
    // E : tanggal begining balance

    $row0 = "
            <tr>
                <td class=\"label\">
                  <b>{TITLE}</b>
                </td>
                <td align=\"right\" class=\"label\" colspan=\"3\">
                    <b>{VAL}</b>
                </td>
             </tr>
            ";

    $row1 = "
            <tr>
                <td class=\"level1\">
                    <b>{TITLE}</b>
                </td>
                <td width=\"10%\" align=\"right\">
                </td>
                <td width=\"10%\" align=\"right\">
                    <b>{VAL}</b>
                </td>
                <td width=\"10%\" align=\"right\">
                </td>
             </tr>
            ";

    $row2 = "
            <!-- BEGIN DYNAMIC BLOCK:row_d -->
            <tr>
                <td class=\"level2\">
                    {TITLE}
                </td>
                <td align=\"right\">
                    {VAL}
                </td>
                <td align=\"right\">
                </td>
                <td align=\"right\">
                </td>
            </tr>
            <!-- END DYNAMIC BLOCK:row_d -->
              ";

    $tr = '';

    //edit
    //filter coa cash
    $sql = "SELECT setup_value FROM global_setup WHERE setup_group = 'accounting' AND setup_name = 'cashflow_cash_coacode'";
    $filter_cash_coa = $base->dbGetOne($sql);

    //sql campur terbaru/*{{{*/
    $sql = "SELECT COALESCE(ddd.cf_activity,'Cash Flows from COA Unmapped') AS setup_name
              ,COALESCE(bbb.cf_group,'COA YANG BELUM DIMAPPING KE ARUS KAS') AS setup_desc
              ,ttt.cf_type as setup_type, bbb.cf_group_id  as setup_link
              ,SUM(COALESCE(aaa.credit, 0)-COALESCE(aaa.debet, 0)) AS amount
            FROM
            (
              SELECT *
              FROM
              (
                SELECT a.gltid
                FROM gl_trans a, gl_transdetail b, (SELECT coaid FROM gl_coa WHERE $filter_cash_coa) c
                WHERE a.gltid=b.gltid AND b.coaid=c.coaid AND DATE(a.trans_date) BETWEEN '{$startdate}' AND '{$enddate}'
                  AND a.is_posted='t'
                GROUP BY a.gltid
              ) aa, gl_transdetail bb
              WHERE aa.gltid=bb.gltid AND bb.coaid NOT IN (SELECT coaid FROM gl_coa WHERE $filter_cash_coa)
            ) aaa
              LEFT JOIN (
                SELECT DISTINCT ON (coaid) coaid, cf_group_id 
                FROM cashflow_coa_map 
                GROUP BY coaid, cf_group_id
              ) ccc ON (aaa.coaid=ccc.coaid AND aaa.cf_group_id IS NULL)
                LEFT JOIN cashflow_group bbb ON (bbb.cf_group_id=COALESCE(aaa.cf_group_id,COALESCE(ccc.cf_group_id,2)))
                LEFT JOIN cashflow_activity ddd ON (ddd.cf_activity_id=bbb.cf_activity_id)
                LEFT JOIN cashflow_type ttt ON (bbb.cf_type_id=ttt.cf_type_id)
            GROUP BY bbb.cf_activity_id, ddd.cf_activity, bbb.cf_group , ttt.cf_type, bbb.cf_group_id
            ORDER BY bbb.cf_activity_id, ddd.cf_activity, ttt.cf_type, setup_link";
    $rs = $base->dbQuery($sql);
    // if($this->S['userdata']->pid == 1) $this->myprint_r($sql);

    //cari bbal 2007
    /*
    $sql_bal = "
                SELECT SUM(ee2.debet-ee2.credit)
                FROM gl_trans cc2,  gl_transdetail ee2,
                      (
                        SELECT b.coaid
                        FROM gl_coa b
                        WHERE $filter_cash_coa
                      ) kk2
                WHERE cc2.gltid=ee2.gltid AND ee2.coaid=kk2.coaid AND cc2.is_posted='t'
                --HACK: opening balances
                AND DATE(cc2.trans_date)<'{$startdate}'";
    if($this->S['userdata']->pid == 1) $this->myprint_r($sql_bal); 
    $tot_bamount = $base->dbGetOne($sql_bal);
    */
    //echo "AWAL: $tot_bamount<br>\n";

    //B: cari detail begining dan end balance, sekaligus totalannya
    $sql_bal = "SELECT kk2.coaid, kk2.coacode, kk2.coaname , SUM(ee2.debet-ee2.credit) AS eamount
                  ,SUM(CASE WHEN date(cc2.trans_date) < date('$orig_startdate') THEN (ee2.debet-ee2.credit) ELSE 0 END) AS bamount
                FROM gl_trans cc2,  gl_transdetail ee2,
                  (
                    SELECT b.coaid,b.coaname,b.coacode
                    FROM gl_coa b
                    WHERE $filter_cash_coa
                  ) kk2
                WHERE cc2.gltid=ee2.gltid AND ee2.coaid=kk2.coaid AND cc2.is_posted='t'
                  --HACK: opening balances
                  AND DATE(cc2.trans_date) <= date('{$orig_enddate}')
                GROUP BY kk2.coaid, kk2.coacode, kk2.coaname
                ORDER BY kk2.coacode";
    // if($this->S['userdata']->pid == 1) $this->myprint_r($sql_bal);
    $rs_bal = $base->dbQuery($sql_bal);

    $tot_bamount = 0;

    if($rs_bal->EOF) {
      $tpl->assign(array(
        'ROW_BBALANCE_DET'  => '',
        'ROW_EBALANCE_DET'  => '',
      ));
    } else {
      while(!$rs_bal->EOF) {
        $url_gl  = "cetak.php?mod=accounting_report_print&cmd=detail_cashflow_new&from=cash&tgl=VSDATE&tgl2=VEDATE&coaid={$rs_bal->fields['coaid']}&coaid2={$rs_bal->fields['coaid']}&".MYSID;

        $url_bgl = str_replace('VSDATE',$b_sdate,str_replace('VEDATE',$b_edate,$url_gl));
        $vbcoaname = "<a href='$url_bgl' onClick='NewWindow(this.href, \"test\", \"1050\", \"700\", \"yes\"); return false;'>".$rs_bal->fields['coaname']."</a>";
        if($this->get_var('xls') == 'yes'){
         $vbcoaname  = $rs_bal->fields['coaname'];
        }
        $tpl->assignDynamic('row_bbalance_det',array(
          'ROW_BBALANCE_DET' => str_replace('{VAL}',$this->format_money($base,$rs_bal->fields['bamount'],false,2),str_replace('{TITLE}',$vbcoaname,$row2)),
        ));
        $tpl->parseConcatDynamic('row_bbalance_det');

        $url_egl = str_replace('VSDATE',$orig_startdate,str_replace('VEDATE',$orig_enddate,$url_gl));
        $vecoaname = "<a href='$url_egl' onClick='NewWindow(this.href, \"test\", \"1050\", \"700\", \"yes\"); return false;'>".$rs_bal->fields['coaname']."</a>";
        if($this->get_var('xls') == 'yes'){
          $vecoaname  = $rs_bal->fields['coaname'];
        }
        $tpl->assignDynamic('row_ebalance_det',array(
          'ROW_EBALANCE_DET' => str_replace('{VAL}',$this->format_money($base,$rs_bal->fields['eamount'],false,2),str_replace('{TITLE}',$vecoaname,$row2)),
        ));
        $tpl->parseConcatDynamic('row_ebalance_det');

        $tot_bamount += $rs_bal->fields['bamount'];
        $rs_bal->moveNext();
      }
    }
    //E: cari detail begining dan end balance, sekaligus totalannya

    $oval = $oval1 = $oval2 = '';
    while (!$rs->EOF)
    {
    	if ($oval != $rs->fields['setup_name'])
      {
        ++$j;
        $oval = $rs->fields['setup_name'];
        $oval1 = $oval2 = '';
        $tot_amount1[$j] = 0;
        $tot_bamount1[$j] = 0;
        $tpl->assignDynamic('row',array(
          'ROW' => str_replace('{VAL}','{VAL1'.$j.'}',str_replace('{TITLE}',$oval,$row0)),
        ));
        $tpl->parseConcatDynamic('row');
      }

      if ($oval1 != $rs->fields['setup_type'])
      {
        ++$i;
        $oval1 = $rs->fields['setup_type'];
        $oval2 = '';
        $tot_amount0[$i] = 0;
        $tpl->assignDynamic('row',array(
          'ROW' => str_replace('{VAL}','{VAL0'.$i.'}',str_replace('{TITLE}',$oval1,$row1)),
        ));
        $tpl->parseConcatDynamic('row');
      }

      // $oval2  = "<a href=# onclick= \"NewWindow('print.php?mod=accounting_report_print&cmd=detail_cashflow&setup_link=".$rs->fields['setup_link']."&tgl=".$orig_startdate."&tgl2=".$orig_enddate."','Changes CashFlow MAP',800,830,'yes');return false;\">".$rs->fields['setup_desc']."</a>";

      $oval2  = "<a href=# onclick= \"NewWindow('cetak.php?mod=accounting_report_print&cmd=detail_cashflow_new&setup_link=".$rs->fields['setup_link']."&tgl=".$orig_startdate."&tgl2=".$orig_enddate."','Changes CashFlow MAP',800,830,'yes');return false;\">".$rs->fields['setup_desc']."</a>";

      if($this->get_var('xls') == 'yes'){
         $oval2  = $rs->fields['setup_desc'];
      }
      $amount = $rs->fields['amount'];
      $tot_amount0[$i] += $amount;
      $tot_amount1[$j] += $amount;

      $tpl->assignDynamic('row',array(
        'ROW' => str_replace('{VAL}',$this->format_money($base,$amount,false,2),str_replace('{TITLE}',$oval2,$row2)),
      ));
      $tpl->parseConcatDynamic('row');

      $rs->moveNext();
    }

    foreach ($tot_amount0 as $k => $v)
      $tpl->assign('VAL0'.$k, $this->format_money($base, $v,false,2));

    foreach ($tot_amount1 as $k => $v)
    {
      $tot_amount += $v;
      $tpl->assign('VAL1'.$k, $this->format_money($base, $v,false,2));
    }

    $header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);

    $tpl->assign(array(
      'header_print' => ($this->get_var('xls') != 'yes') ? $header_print : '',
      'header_excel' => ($this->get_var('xls') == 'yes') ? $header_excel : ''
    ));

    $tpl->Assign(array(
      'FROM'    => $y,//$orig_startdate,
      'UNTIL'   => $m,//$orig_enddate,
      'INDEC'   => $this->format_money($base, $tot_amount,false,2),
      'CBEGIN'  => $this->format_money($base, $tot_bamount,false,2),
      'CEND'    => $this->format_money($base, $tot_amount + $tot_bamount,false,2),
    ));

    if ($this->get_var('xls') == 'yes')
    {
      $tpl->echoParsedPage();
      exit;
    }

    $this->tpl =& $tpl;
  } /*}}}*/


  function sub_report_cash_flow_OLD18ags2022 ($base) /*{{{*/
  {
    //$base->db->debug = true;

    $tpl = $base->_get_tpl('accrep_cf.html');

    $this->_fill_static_report($base, $tpl);

    $m = $this->get_var('rmonth');
    $y = $this->get_var('ryear');

    $orig_startdate = '01-'.$m.'-'.$y;
    $orig_startdate = $m > 12 ? $orig_startdate : $base->dbGetOne("SELECT '".$orig_startdate."'::date");
    $orig_enddate =  $m > 12 ? '31-'.$m.'-'.$y : $base->dbGetOne("SELECT (date_trunc('MONTH', '".$orig_startdate."'::date) + INTERVAL '1 MONTH - 1 day')::DATE");

    if ($this->get_var('xls') == 'yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=CASH_FLOW_{$orig_startdate}_{$orig_enddate}.xls');

      $this->no_format_money = true;
    }

    $dp = new dateparse;
    $tpl->defineDynamicBlock('row');

    if($m > 12)
    {
	    $startdate = '01-12-'.$y;
	    $enddate = '31-12-'.$y;
	    $sql_filter = " AND a.gttid = -".$m." ";
    }
    else
    {
    	$sql_filter = " AND a.gttid NOT IN (-13,-14,-15) ";
	    $startdate = $dp->iddate2isodate($orig_startdate);
	    $enddate = $dp->iddate2isodate($orig_enddate);
	}

    $row0 = "
            <tr>
                <td class=\"label\">
                    {TITLE}
                </td>
                <td align=\"right\" class=\"label\" colspan=\"3\">
                    {VAL}
                </td>
             </tr>
            ";

    $row1 = "
            <tr>
                <td class=\"level1\">
                    {TITLE}
                </td>
                <td width=\"10%\" align=\"right\">
                </td>
                <td width=\"10%\" align=\"right\">
                    {VAL}
                </td>
                <td width=\"10%\" align=\"right\">
                </td>
             </tr>
            ";

    $row2 = "
            <!-- BEGIN DYNAMIC BLOCK:row_d -->
            <tr>
                <td class=\"level2\">
                    {TITLE}
                </td>
                <td align=\"right\">
                    {VAL}
                </td>
                <td align=\"right\">
                </td>
                <td align=\"right\">
                </td>
            </tr>
            <!-- END DYNAMIC BLOCK:row_d -->
              ";

    $tr = '';

    //edit
    //filter coa cash
    $sql = "SELECT setup_value FROM global_setup WHERE setup_group = 'accounting' AND setup_name = 'cashflow_cash_coacode'";
    $filter_cash_coa = $base->dbGetOne($sql);

    //sql campur terbaru/*{{{*/
    $sql = "SELECT ddd.cf_activity as setup_name, bbb.cf_group as setup_desc, ttt.cf_type as setup_type, bbb.cf_group_id  as setup_link
                   ,  SUM(COALESCE(aaa.credit, 0)-COALESCE(aaa.debet, 0)) AS amount
            FROM
            (
            SELECT *
            FROM
            (
              SELECT a.gltid
              FROM gl_trans a, gl_transdetail b, (SELECT coaid FROM gl_coa WHERE $filter_cash_coa) c
              WHERE a.gltid=b.gltid AND b.coaid=c.coaid AND DATE(a.trans_date) BETWEEN '{$startdate}' AND '{$enddate}'
              		{$sql_filter}
              AND a.is_posted='t'
              GROUP BY a.gltid
              ) aa, gl_transdetail bb
              WHERE aa.gltid=bb.gltid AND bb.coaid NOT IN (SELECT coaid FROM gl_coa WHERE $filter_cash_coa)
            ) aaa
            LEFT JOIN (SELECT DISTINCT ON (coaid) coaid, cf_group_id FROM cashflow_coa_map GROUP BY coaid, cf_group_id) ccc ON (aaa.coaid=ccc.coaid AND aaa.cf_group_id IS NULL)
            LEFT JOIN cashflow_group bbb ON (bbb.cf_group_id=COALESCE(aaa.cf_group_id,COALESCE(ccc.cf_group_id,2)))
            LEFT JOIN cashflow_activity ddd ON (ddd.cf_activity_id=bbb.cf_activity_id)
            LEFT JOIN cashflow_type ttt ON (bbb.cf_type_id=ttt.cf_type_id)
            GROUP BY bbb.cf_activity_id, ddd.cf_activity, bbb.cf_group , ttt.cf_type, bbb.cf_group_id
            ORDER BY bbb.cf_activity_id, ddd.cf_activity, ttt.cf_type, setup_link";
    $rs = $base->dbQuery($sql);

    //cari bbal 2007
    if($m > 12)
    {
    	$sql_filter_bb = " AND DATE(cc2.trans_date)<='{$enddate}' ";

    	if($m == 13)
    		$sql_filter_bb .= " AND cc2.gttid NOT IN (-13,-14,-15) ";
    	elseif($m == 14)
    		$sql_filter_bb .= " AND cc2.gttid NOT IN (-14,-15) ";
    	elseif($m == 15)
    		$sql_filter_bb .= " AND cc2.gttid NOT IN (-15) ";
    }
    else
    	$sql_filter_bb = " AND DATE(cc2.trans_date)<'{$startdate}' ";

    $sql_bal = "
                SELECT SUM(ee2.debet-ee2.credit)
                FROM gl_trans cc2,  gl_transdetail ee2,
                      (
                        SELECT b.coaid
                        FROM gl_coa b
                        WHERE $filter_cash_coa
                      ) kk2
                WHERE cc2.gltid=ee2.gltid AND ee2.coaid=kk2.coaid AND cc2.is_posted='t'
                --HACK: opening balances
                AND 1=1 {$sql_filter_bb}";
    $tot_bamount = $base->dbGetOne($sql_bal);
    //echo "AWAL: $tot_bamount<br>\n";

    $oval = $oval1 = $oval2 = '';

    if($rs->EOF)
    	$tpl->assign('row', '');

    while (!$rs->EOF)
    {
      if ($oval != $rs->fields['setup_name'])
      {
        ++$j;
        $oval = $rs->fields['setup_name'];
        $oval1 = $oval2 = '';
        $tot_amount1[$j] = 0;
        $tot_bamount1[$j] = 0;
        $tpl->assignDynamic('row',array(
          'ROW' => str_replace('{VAL}','{VAL1'.$j.'}',str_replace('{TITLE}',$oval,$row0)),
        ));
        $tpl->parseConcatDynamic('row');
      }

      if ($oval1 != $rs->fields['setup_type'])
      {
        ++$i;
        $oval1 = $rs->fields['setup_type'];
        $oval2 = '';
        $tot_amount0[$i] = 0;
        $tpl->assignDynamic('row',array(
          'ROW' => str_replace('{VAL}','{VAL0'.$i.'}',str_replace('{TITLE}',$oval1,$row1)), 
        ));
        $tpl->parseConcatDynamic('row');
      }

      $oval2  = "<a href=# onclick= \"NewWindow('cetak.php?mod=accounting_report_print&cmd=detail_cashflow_new&setup_link=".$rs->fields['setup_link']."&tgl=".$orig_startdate."&tgl2=".$orig_enddate."','Changes CashFlow MAP',800,830,'yes');return false;\">".$rs->fields['setup_desc']."</a>";
      $amount = $rs->fields['amount'];
      $tot_amount0[$i] += $amount;
      $tot_amount1[$j] += $amount;

      $tpl->assignDynamic('row',array(
        'ROW' => str_replace('{VAL}',$this->format_money($base,$amount),str_replace('{TITLE}',$oval2,$row2)),
      ));
      $tpl->parseConcatDynamic('row');
        
      $rs->moveNext();
    }

    if(!empty($tot_amount0))
    {
	    foreach ($tot_amount0 as $k => $v)
	      $tpl->assign('VAL0'.$k, $this->format_money($base, $v));
	}

    if(!empty($tot_amount1))
    {
	    foreach ($tot_amount1 as $k => $v)
	    {
	      $tot_amount += $v;
	      $tpl->assign('VAL1'.$k, $this->format_money($base, $v));
	    }
	}

    $tpl->Assign(array(
      'FROM'    => $orig_startdate,
      'UNTIL'   => $orig_enddate,
      'INDEC'   => $this->format_money($base, $tot_amount),
      'CBEGIN'  => $this->format_money($base, $tot_bamount),
      'CEND'    => $this->format_money($base, $tot_amount + $tot_bamount),
    ));

    if ($this->get_var('xls') == 'yes')
    {
      $tpl->echoParsedPage();
      exit;
    }

    $this->tpl =& $tpl;
  } /*}}}*/

  function sub_detail_cashflow($base){

    $tpl = $base->_get_tpl('detail_cashflow.html');
    $tpl->defineDynamicBlock(array('row'));

//    $base->db->debug =true;
    $startdate    = $this->get_var('tgl');
    $enddate      = $this->get_var('tgl2');
    $setup_link      = $this->get_var('setup_link');

    $sql = "SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='cashflow_cash_coacode'";
    $filter_cash_coa = $base->dbGetOne($sql);
    $sql = "SELECT aaa.gltdid,zzz.coaname,zzz.coacode,ddd.cf_activity as setup_name, bbb.cf_group as setup_desc, ttt.cf_type as setup_type, bbb.cf_group_id  as setup_link
                   ,  SUM(COALESCE(aaa.credit, 0)-COALESCE(aaa.debet, 0)) AS amount
    FROM
    (
    SELECT *
    FROM
    (
      SELECT a.gltid
      FROM gl_trans a, gl_transdetail b, (SELECT coaid FROM gl_coa WHERE $filter_cash_coa) c
      WHERE a.gltid=b.gltid AND b.coaid=c.coaid AND DATE(a.trans_date) BETWEEN '{$startdate}' AND '{$enddate}'
      AND a.is_posted='t'
      GROUP BY a.gltid
      ) aa, gl_transdetail bb
      WHERE aa.gltid=bb.gltid AND bb.coaid NOT IN (SELECT coaid FROM gl_coa WHERE $filter_cash_coa)
    ) aaa
    LEFT JOIN (SELECT DISTINCT ON (coaid) coaid, cf_group_id FROM cashflow_coa_map GROUP BY coaid, cf_group_id) ccc ON (aaa.coaid=ccc.coaid AND aaa.cf_group_id IS NULL)
    LEFT JOIN cashflow_group bbb ON (bbb.cf_group_id=COALESCE(aaa.cf_group_id,COALESCE(ccc.cf_group_id,2)))
    LEFT JOIN cashflow_activity ddd ON (ddd.cf_activity_id=bbb.cf_activity_id)
    LEFT JOIN cashflow_type ttt ON (bbb.cf_type_id=ttt.cf_type_id)
    LEFT JOIN gl_coa zzz ON (aaa.coaid=zzz.coaid)
    WHERE bbb.cf_group_id = '".$setup_link."'
    GROUP BY ddd.cf_activity , bbb.cf_group , ttt.cf_type, bbb.cf_group_id,aaa.gltdid,zzz.coaname,zzz.coacode
    ORDER BY setup_link";/*}}}*/
    //die('<pre>'.$sql.'</pre>');
    $rs = $base->dbquery($sql);
    $i = 1;
    $tot = 0;
    while (!$rs->EOF)
    {

      $tot += $rs->fields['amount'];
          $tpl->assignDynamic('row', array(
          'VNO'   => $i++,
          'VCOANAME'  => $rs->fields['coacode'].' '.$rs->fields['coaname'],
          'VAMOUNT'  => $this->format_money($base,$rs->fields['amount']),
          ));
      $rs->moveNext();
      $tpl->parseConcatDynamic('row');
    }

    $tpl->assign(array(
          'TOTAL'  => $this->format_money($base,$tot)
    ));

    $this->tpl =& $tpl;

      }

  function sub_report_cash_flow_ori($base)/*{{{*/
  {
    // $base->db->debug = true; //CBEGIN
    $tpl = $base->_get_tpl('accrep_cf.html');
    $this->_fill_static_report($base,$tpl);

    $orig_startdate = $this->get_var('startdate',date('d-m-Y'));
    $orig_enddate = $this->get_var('enddate',date('d-m-Y'));

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        "filename=CASH_FLOW_{$orig_startdate}_{$orig_enddate}".'.xls');
      $this->no_format_money = true;
    }

    $tpl->defineDynamicBlock(array('row'));

    $dp = new dateparse;

    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));


    $tglAkhir=$this->_tglAkhirBulan($base,$ryear,$rmonth);


    $startdate = $dp->iddate2isodate($orig_startdate);
    $enddate = $dp->iddate2isodate($orig_enddate);



    $row0 = "
            <tr>
                <td class=\"label\">
                    {TITLE}
                </td>
                <td align=\"right\" class=\"label\" colspan=\"3\">
                    {VAL}
                </td>
             </tr>
            ";
    $row1 = "
            <tr>
                <td class=\"level1\">
                    {TITLE}
                </td>
                <td width=\"10%\" align=\"right\">
                </td>
                <td width=\"10%\" align=\"right\">
                    {VAL}
                </td>
                <td width=\"10%\" align=\"right\">
                </td>
             </tr>
            ";
    $row2 = "
            <!-- BEGIN DYNAMIC BLOCK:row_d -->
            <tr>
                <td class=\"level2\">
                    {TITLE}
                </td>
                <td align=\"right\">
                    {VAL}
                </td>
                <td align=\"right\">
                </td>
                <td align=\"right\">
                </td>
            </tr>
            <!-- END DYNAMIC BLOCK:row_d -->
              ";
    $tr = '';

    //edit
    //filter coa cash
    $sql = "SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='cashflow_cash_coacode'";
    $filter_cash_coa = $base->dbGetOne($sql);

    //sql old pau/*{{{*/
    $sql_old = "SELECT aaa.setup_name, aaa.setup_desc, aaa.setup_type, aaa.setup_link
                   ,  SUM(COALESCE(ccc.bcredit, 0)-COALESCE(ccc.bdebet, 0)) AS bamount
                   ,  SUM(COALESCE(ccc.credit, 0)-COALESCE(ccc.debet, 0)) AS amount
        FROM global_setup aaa
        LEFT JOIN gl_coa bbb ON (aaa.setup_value=bbb.coacode)
        LEFT JOIN
             (
                SELECT ll.coaid
                        , CASE WHEN DATE(cc.trans_date) < '{$startdate}' THEN ee.debet END as bdebet
                        , CASE WHEN DATE(cc.trans_date) BETWEEN '{$startdate}' AND '{$enddate}' THEN ee.debet END as debet
                        , CASE WHEN DATE(cc.trans_date) < '{$startdate}' THEN ee.credit END as bcredit
                        , CASE WHEN DATE(cc.trans_date) BETWEEN '{$startdate}' AND '{$enddate}' THEN ee.credit END as credit
                FROM gl_trans cc,  gl_transdetail ee,
                      (
                        SELECT DISTINCT c.gltid
                        FROM gl_trans c,  gl_transdetail e, (SELECT coaid FROM gl_coa WHERE $filter_cash_coa) b
                        WHERE c.gltid=e.gltid
                        AND e.coaid=b.coaid
                        AND DATE(c.trans_date) BETWEEN '{$startdate}' AND '{$enddate}'
                        --HACK: no opening balances
                        --AND DATE(c.trans_date) > '2007-11-30'
                      ) kk,
                      (
                          SELECT DISTINCT b0.coaid
                          FROM global_setup a0,  gl_coa b0
                          WHERE a0.setup_group='accounting_cflow_report'
                          AND a0.setup_name<>'cash_coa' AND a0.setup_value=b0.coacode
                      ) ll
                WHERE cc.gltid=ee.gltid AND cc.gltid=kk.gltid AND ee.coaid=ll.coaid
            ) ccc
            ON (bbb.coaid=ccc.coaid)
        WHERE aaa.setup_group='accounting_cflow_report' AND aaa.setup_name <> 'cash_coa'
        GROUP BY aaa.setup_name, aaa.setup_desc, aaa.setup_type, aaa.setup_link
        ORDER BY aaa.setup_link";/*}}}*/


    //sql campur terbaru/*{{{*/
    $sql_old2 = "SELECT ddd.cf_activity as setup_name, bbb.cf_group as setup_desc, ttt.cf_type as setup_type, bbb.cf_group_id::int  as setup_link
                   ,  SUM(COALESCE(aaa.credit, 0)-COALESCE(aaa.debet, 0)) AS amount,ccc.coaid
    FROM
    (
    SELECT *
    FROM
    (
      SELECT a.gltid
      FROM gl_trans a, gl_transdetail b, (SELECT coaid FROM gl_coa WHERE $filter_cash_coa) c
      WHERE a.gltid=b.gltid AND b.coaid=c.coaid AND DATE(a.trans_date) BETWEEN '{$startdate}' AND '{$enddate}'
      AND a.is_posted='t'
      GROUP BY a.gltid
      ) aa, gl_transdetail bb
      WHERE aa.gltid=bb.gltid AND bb.coaid NOT IN (SELECT coaid FROM gl_coa WHERE $filter_cash_coa)
    ) aaa
    LEFT JOIN (SELECT DISTINCT ON (coaid) coaid, cf_group_id FROM cashflow_coa_map GROUP BY coaid, cf_group_id) ccc ON (aaa.coaid=ccc.coaid AND aaa.cf_group_id IS NULL)
    LEFT JOIN cashflow_group bbb ON (bbb.cf_group_id=COALESCE(aaa.cf_group_id,COALESCE(ccc.cf_group_id,2)))
    LEFT JOIN cashflow_activity ddd ON (ddd.cf_activity_id=bbb.cf_activity_id)
    LEFT JOIN cashflow_type ttt ON (bbb.cf_type_id=ttt.cf_type_id)
    GROUP BY ddd.cf_activity , bbb.cf_group , ttt.cf_type, bbb.cf_group_id,ccc.coaid
    ORDER BY setup_link";/*}}}*/

    $sql = "SELECT ddd.cf_activity as setup_name, bbb.cf_group as setup_desc, ttt.cf_type as setup_type /*, bbb.cf_group_id::int  as setup_link */
                   ,  SUM(COALESCE(aaa.credit, 0)-COALESCE(aaa.debet, 0)) AS amount,ccc.coaid
    FROM
    (
    SELECT *
    FROM
    (
      SELECT a.gltid
      FROM gl_trans a, gl_transdetail b, (SELECT coaid FROM gl_coa WHERE $filter_cash_coa) c
      WHERE a.gltid=b.gltid AND b.coaid=c.coaid AND DATE(a.trans_date) BETWEEN '{$startdate}' AND '{$enddate}'
      AND a.is_posted='t'
      GROUP BY a.gltid
      ) aa, gl_transdetail bb
      WHERE aa.gltid=bb.gltid AND bb.coaid NOT IN (SELECT coaid FROM gl_coa WHERE $filter_cash_coa)
    ) aaa
    LEFT JOIN (SELECT DISTINCT ON (coaid) coaid, cf_group_id FROM cashflow_coa_map GROUP BY coaid, cf_group_id) ccc ON (aaa.coaid=ccc.coaid AND aaa.cf_group_id IS NULL)
    LEFT JOIN cashflow_group bbb ON (bbb.cf_group_id=COALESCE(aaa.cf_group_id,COALESCE(ccc.cf_group_id,2)))
    LEFT JOIN cashflow_activity ddd ON (ddd.cf_activity_id=bbb.cf_activity_id)
    LEFT JOIN cashflow_type ttt ON (bbb.cf_type_id=ttt.cf_type_id)
    -- GROUP BY ddd.cf_activity , bbb.cf_group , ttt.cf_type, bbb.cf_group_id,ccc.coaid
    -- ORDER BY setup_link
    GROUP BY ddd.cf_activity_id , ddd.cf_activity , bbb.cf_group , ttt.cf_type ,ccc.coaid
    ORDER BY ddd.cf_activity_id, ttt.cf_type";

    //die('<pre>'.$sql.'</pre>');
    $rs = $base->dbquery($sql);

    //cari bbal 2007
    $sql_bal = "
                SELECT SUM(ee2.debet-ee2.credit)
                FROM gl_trans cc2,  gl_transdetail ee2,
                      (
                        SELECT b.coaid
                        FROM gl_coa b
                        WHERE $filter_cash_coa
                      ) kk2
                WHERE cc2.gltid=ee2.gltid AND ee2.coaid=kk2.coaid 
                --HACK: opening balances
                AND DATE(cc2.trans_date)<'{$startdate}'";
                //AND DATE(cc2.trans_date)<'2007-12-01'";
  // echo "<pre>$sql_bal</pre>";
    $tot_bamount = $base->dbGetOne($sql_bal);
    //echo "AWAL: $tot_bamount<br>\n";


    $oval = $oval1 = $oval2 = '';
    while (!$rs->EOF)
    {
      if ($oval != $rs->fields['setup_name'])
      {
        ++$j;
        $oval = $rs->fields['setup_name'];
        $oval1 = $oval2 = '';
        $tot_amount1[$j] = 0;
        $tot_bamount1[$j] = 0;
        $tpl->assignDynamic('row',array(
          'ROW' => str_replace('{VAL}','{VAL1'.$j.'}',str_replace('{TITLE}',$oval,$row0)),
        ));
        $tpl->parseConcatDynamic('row');
      }
      if ($oval1 != $rs->fields['setup_type'])
      {
        ++$i;
        $oval1 = $rs->fields['setup_type'];
        $oval2 = '';
        $tot_amount0[$i] = 0;
        //$tot_bamount0[$i] = 0;
        $tpl->assignDynamic('row',array(
          'ROW' => str_replace('{VAL}','{VAL0'.$i.'}',str_replace('{TITLE}',$oval1,$row1)), 
        ));
        $tpl->parseConcatDynamic('row');
      }

      switch(true)
      {
        case strpos($rs->fields['setup_desc'],'Pendapatan RJ dan RI')!== false:
          $method='cash';
          break;
        case strpos($rs->fields['setup_desc'],'Piutang Jaminan')!== false:  
          $method='dijamin';
          break;
        case strpos($rs->fields['setup_desc'],'Piutang Perorangan')!== false:  
          $method='perorangan';
          break;
        case strpos($rs->fields['setup_desc'],'Piutang Kartu Kredit')!== false:  
          $method='card';
          break;
        case strpos($rs->fields['setup_desc'],'Pendapatan Sewa')!== false:  
          $method='sewa';
          break;  
      }

      

      
      
      $oval2 = (strpos($rs->fields['setup_type'], 'Cash Inflow') !== false && ($rs->fields['coaid']=='4314') || $rs->fields['coaid']=='4313' || $rs->fields['coaid']=='4323' || $rs->fields['coaid']=='4318' || $rs->fields['coaid']=='4898') ? '&nbsp;<a href = "?mod=accounting_report_print&cmd=show_report&reptype=overview_ledger_cf_d&method='.$method.'&from=cash_flow&is_excel=0&ryear='.$ryear.'&rmonth='.$rmonth.'&gpid=10&coaid='.$rs->fields['coaid'].'&coaid2='.$rs->fields['coaid'].'&tbtype='.$tbtype.'&startdate='.$orig_startdate.'&enddate='.$orig_enddate.'&'.MYSID.'&cctype=&show_coa=&eyear=2014&emonth1=7&emonth2=7&is_penunjang=1" onClick="NewWindow(this.href,\'detail\',\'1050\',\'700\',\'yes\');return false;">'.$rs->fields['setup_desc'].'</a>' : '&nbsp;<a href = "?mod=accounting_report_print&cmd=show_report&reptype=overview_ledger&setup_link='.$rs->fields['setup_link'].'&is_excel=0&ryear='.$ryear.'&rmonth='.$rmonth.'&gpid=10&coaid='.$rs->fields['coaid'].'&coaid2='.$rs->fields['coaid'].'&tbtype='.$tbtype.'&startdate='.$orig_startdate.'&enddate='.$orig_enddate.'&'.MYSID.'&cctype=&show_coa=&eyear=2014&emonth1=7&emonth2=7&is_penunjang=1" onClick="NewWindow(this.href,\'detail\',\'1050\',\'700\',\'yes\');return false;">'.$rs->fields['setup_desc'].'</a>' ;
      $amount = $rs->fields['amount'];
      $tot_amount0[$i] += $amount;
      //$tot_amount1[$j] = $tot_amount0[$i-1] + $tot_amount0[$i];
      $tot_amount1[$j] += $amount;

      //$bamount = $rs->fields['bamount'];
      //$tot_bamount0[$i] += $bamount;
      //$tot_bamount1[$j] = $tot_bamount0[$i-1] + $tot_bamount0[$i];
        
      $tpl->assignDynamic('row',array(
        'ROW' => str_replace('{VAL}',$this->format_money($base,$amount),str_replace('{TITLE}',$oval2,$row2)),
      ));
      $tpl->parseConcatDynamic('row');
        
      $rs->moveNext();
    }

    foreach($tot_amount0 as $k => $v)
    {
      $tpl->assign('VAL0'.$k, $this->format_money($base,$v));
    }
    foreach($tot_amount1 as $k => $v)
    {
      $tot_amount += $v;
      $tpl->assign('VAL1'.$k, $this->format_money($base,$v));
      //$tot_bamount += $tot_bamount1[$k];
    }
    //print_r($tot_amount1);

    #print_r($tot_bamount1);
    #print_r($tot_bamount0);


    //cari range cash coacode
    $sql = "SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='cashflow_cash_coacode'";
    $sqlwhere = $base->dbGetOne($sql);
    if (rtrim($sqlwhere) == '') $sqlwhere = "coacode LIKE '111%'";
    //cari 3 huruf coa cash
    $sql = "SELECT SUBSTRING(coacode,1,3) FROM gl_coa WHERE $sqlwhere limit 1";
    $coacash = $base->dbGetOne($sql);

    $cashval = array();
    //cari bbal
    $this->Q['tbtype'] = 'group';
    $this->sub_report_trial_balance($base, false, true);
    // print_r($this->arr_result);exit;
    foreach ($this->arr_result as $k=>$v)
    {
          $kode = substr($k,0,3);
          if ($kode == $coacash)
          {
            $myfound = true;
            $cashval = $v;
          }
    }

    $tpl->Assign(array(
        'FROM'    => $orig_startdate,
        'UNTIL'   => $orig_enddate,
        'INDEC'   =>  $this->format_money($base,$tot_amount),
        // 'CBEGIN' =>  $this->format_money($base,$tot_bamount),
        'CBEGIN'  =>  $this->format_money($base,$cashval['bbg']),
        // 'CEND'   =>  $this->format_money($base,$tot_amount + $tot_bamount),
        'CEND'    =>  $this->format_money($base,$tot_amount + $cashval['bbg']),
  'URL_XLS'   => str_replace("&xls=yes", "", $_SERVER["QUERY_STRING"])."&xls=yes",
    ));

    if ($this->get_var('xls')=='yes')
    {
      $tpl->echoParsedPage();exit;
    }

    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_report_cash_flow_lama($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('accrep_cf.html');
    $this->_fill_static_report($base,$tpl);

    $orig_startdate = $this->get_var('startdate',date('d-m-Y'));
    $orig_enddate = $this->get_var('enddate',date('d-m-Y'));

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        "filename=CASH_FLOW_{$orig_startdate}_{$orig_enddate}".'.xls');
      $this->no_format_money = true;
    }

    $tpl->defineDynamicBlock(array('row'));

    $dp = new dateparse;


    $startdate = $dp->iddate2isodate($orig_startdate);
    $enddate = $dp->iddate2isodate($orig_enddate);

    $row0 = "
            <tr>
                <td class=\"label\">
                    {TITLE}
                </td>
                <td align=\"right\" class=\"label\" colspan=\"3\">
                    {VAL}
                </td>
             </tr>
						";
    $row1 = "
            <tr>
                <td class=\"level1\">
                    {TITLE}
                </td>
                <td width=\"10%\" align=\"right\">
                </td>
                <td width=\"10%\" align=\"right\">
                    {VAL}
                </td>
                <td width=\"10%\" align=\"right\">
                </td>
             </tr>
						";
    $row2 = "
            <!-- BEGIN DYNAMIC BLOCK:row_d -->
            <tr>
                <td class=\"level2\">
                    {TITLE}
                </td>
                <td align=\"right\">
                    {VAL}
                </td>
                <td align=\"right\">
                </td>
                <td align=\"right\">
                </td>
            </tr>
            <!-- END DYNAMIC BLOCK:row_d -->
							";
    $tr = '';

    //edit
    //filter coa cash
    $sql = "SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='cashflow_cash_coacode'";
    $filter_cash_coa = $base->dbGetOne($sql);

    //sql old pau/*{{{*/
    $sql_old = "SELECT aaa.setup_name, aaa.setup_desc, aaa.setup_type, aaa.setup_link
                   ,  SUM(COALESCE(ccc.bcredit, 0)-COALESCE(ccc.bdebet, 0)) AS bamount
                   ,  SUM(COALESCE(ccc.credit, 0)-COALESCE(ccc.debet, 0)) AS amount
        FROM global_setup aaa
        LEFT JOIN gl_coa bbb ON (aaa.setup_value=bbb.coacode)
        LEFT JOIN
             (
                SELECT ll.coaid
                        , CASE WHEN DATE(cc.trans_date) < '{$startdate}' THEN ee.debet END as bdebet
                        , CASE WHEN DATE(cc.trans_date) BETWEEN '{$startdate}' AND '{$enddate}' THEN ee.debet END as debet
                        , CASE WHEN DATE(cc.trans_date) < '{$startdate}' THEN ee.credit END as bcredit
                        , CASE WHEN DATE(cc.trans_date) BETWEEN '{$startdate}' AND '{$enddate}' THEN ee.credit END as credit
                FROM gl_trans cc,  gl_transdetail ee,
                      (
                        SELECT DISTINCT c.gltid
                        FROM gl_trans c,  gl_transdetail e, (SELECT coaid FROM gl_coa WHERE $filter_cash_coa) b
                        WHERE c.gltid=e.gltid
                        AND e.coaid=b.coaid
                        AND DATE(c.trans_date) BETWEEN '{$startdate}' AND '{$enddate}'
                        --HACK: no opening balances
                        --AND DATE(c.trans_date) > '2007-11-30'
                      ) kk,
                      (
                          SELECT DISTINCT b0.coaid
                          FROM global_setup a0,  gl_coa b0
                          WHERE a0.setup_group='accounting_cflow_report'
                          AND a0.setup_name<>'cash_coa' AND a0.setup_value=b0.coacode
                      ) ll
                WHERE cc.gltid=ee.gltid AND cc.gltid=kk.gltid AND ee.coaid=ll.coaid
            ) ccc
            ON (bbb.coaid=ccc.coaid)
        WHERE aaa.setup_group='accounting_cflow_report' AND aaa.setup_name <> 'cash_coa'
        GROUP BY aaa.setup_name, aaa.setup_desc, aaa.setup_type, aaa.setup_link
        ORDER BY aaa.setup_link";/*}}}*/


    //sql campur terbaru/*{{{*/
    $sql = "SELECT ddd.cf_activity as setup_name, bbb.cf_group as setup_desc, ttt.cf_type as setup_type, bbb.cf_group_id  as setup_link
                   ,  SUM(COALESCE(aaa.credit, 0)-COALESCE(aaa.debet, 0)) AS amount
    FROM
    (
    SELECT *
    FROM
    (
      SELECT a.gltid
      FROM gl_trans a, gl_transdetail b, (SELECT coaid FROM gl_coa WHERE $filter_cash_coa) c
      WHERE a.gltid=b.gltid AND b.coaid=c.coaid AND DATE(a.trans_date) BETWEEN '{$startdate}' AND '{$enddate}'
      AND a.is_posted='t'
      GROUP BY a.gltid
      ) aa, gl_transdetail bb
      WHERE aa.gltid=bb.gltid AND bb.coaid NOT IN (SELECT coaid FROM gl_coa WHERE $filter_cash_coa)
    ) aaa
    LEFT JOIN (SELECT DISTINCT ON (coaid) coaid, cf_group_id FROM cashflow_coa_map GROUP BY coaid, cf_group_id) ccc ON (aaa.coaid=ccc.coaid AND aaa.cf_group_id IS NULL)
    LEFT JOIN cashflow_group bbb ON (bbb.cf_group_id=COALESCE(aaa.cf_group_id,COALESCE(ccc.cf_group_id,2)))
    LEFT JOIN cashflow_activity ddd ON (ddd.cf_activity_id=bbb.cf_activity_id)
    LEFT JOIN cashflow_type ttt ON (bbb.cf_type_id=ttt.cf_type_id)
    GROUP BY ddd.cf_activity , bbb.cf_group , ttt.cf_type, bbb.cf_group_id
    ORDER BY setup_link";/*}}}*/

    //die('<pre>'.$sql.'</pre>');
    $rs = $base->dbquery($sql);

    //cari bbal 2007
    $sql_bal = "
                SELECT SUM(ee2.debet-ee2.credit)
                FROM gl_trans cc2,  gl_transdetail ee2,
                      (
                        SELECT b.coaid
                        FROM gl_coa b
                        WHERE $filter_cash_coa
                      ) kk2
                WHERE cc2.gltid=ee2.gltid AND ee2.coaid=kk2.coaid 
                --HACK: opening balances
                AND DATE(cc2.trans_date)<'{$startdate}'";
                //AND DATE(cc2.trans_date)<'2007-12-01'";
    $tot_bamount = $base->dbGetOne($sql_bal);
    //echo "AWAL: $tot_bamount<br>\n";


    $oval = $oval1 = $oval2 = '';
    while (!$rs->EOF)
    {
      if ($oval != $rs->fields['setup_name'])
      {
        ++$j;
        $oval = $rs->fields['setup_name'];
        $oval1 = $oval2 = '';
        $tot_amount1[$j] = 0;
        $tot_bamount1[$j] = 0;
        $tpl->assignDynamic('row',array(
          'ROW' => str_replace('{VAL}','{VAL1'.$j.'}',str_replace('{TITLE}',$oval,$row0)),
        ));
        $tpl->parseConcatDynamic('row');
      }
      if ($oval1 != $rs->fields['setup_type'])
      {
        ++$i;
        $oval1 = $rs->fields['setup_type'];
        $oval2 = '';
        $tot_amount0[$i] = 0;
        //$tot_bamount0[$i] = 0;
        $tpl->assignDynamic('row',array(
          'ROW' => str_replace('{VAL}','{VAL0'.$i.'}',str_replace('{TITLE}',$oval1,$row1)),	
        ));
        $tpl->parseConcatDynamic('row');
      }

      $oval2 = $rs->fields['setup_desc'];
      $amount = $rs->fields['amount'];
      $tot_amount0[$i] += $amount;
      //$tot_amount1[$j] = $tot_amount0[$i-1] + $tot_amount0[$i];
      $tot_amount1[$j] += $amount;

      //$bamount = $rs->fields['bamount'];
      //$tot_bamount0[$i] += $bamount;
      //$tot_bamount1[$j] = $tot_bamount0[$i-1] + $tot_bamount0[$i];
        
      $tpl->assignDynamic('row',array(
        'ROW' => str_replace('{VAL}',$this->format_money($base,$amount),str_replace('{TITLE}',$oval2,$row2)),
      ));
      $tpl->parseConcatDynamic('row');
      	
      $rs->moveNext();
    }

    foreach($tot_amount0 as $k => $v)
    {
      $tpl->assign('VAL0'.$k, $this->format_money($base,$v));
    }
    foreach($tot_amount1 as $k => $v)
    {
      $tot_amount += $v;
      $tpl->assign('VAL1'.$k, $this->format_money($base,$v));
      //$tot_bamount += $tot_bamount1[$k];
    }
    //print_r($tot_amount1);

    #print_r($tot_bamount1);
    #print_r($tot_bamount0);

    $tpl->Assign(array(
      'FROM' 		=> $orig_startdate,
      'UNTIL' 	=> $orig_enddate,
			'INDEC'		=>	$this->format_money($base,$tot_amount),
			'CBEGIN'	=>	$this->format_money($base,$tot_bamount),
			'CEND'		=>	$this->format_money($base,$tot_amount + $tot_bamount),
    ));

    if ($this->get_var('xls')=='yes')
    {
      $tpl->echoParsedPage();exit;
    }

    $this->tpl =& $tpl;
  }/*}}}*/


  function sub_report_overview_ledger($base)/*{{{*/
  {
    //$base->db->debug = true;
    loadclass('dateparse');
		$is_excel = $this->get_var('is_excel');
		$coaid = $this->get_var('coaid',0);
    $coaid2 = $this->get_var('coaid2',0);
    $coacode = $base->dbGetOne("SELECT b.coacode FROM gl_coa b WHERE b.coaid=$coaid");
    $coacode2 = $base->dbGetOne("SELECT b.coacode FROM gl_coa b WHERE b.coaid=$coaid2");
		
		$coaname = $base->dbGetOne("SELECT b.coaname FROM gl_coa b WHERE b.coaid=$coaid");
    $coaname2 = $base->dbGetOne("SELECT b.coaname FROM gl_coa b WHERE b.coaid=$coaid2");
		
		$formatMoney = true;
		if($is_excel==1) {
			header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        		"filename=Overview Ledger_{$startdate}_{$enddate}_{$coacode}-{$coaname}_{$coacode2}-{$coaname2}".'.xls');
			$formatMoney = false;
		}
		
    $tpl = $base->_get_tpl('accrep_overview_ledger_printable.html');
    $tpl->defineDynamicBlock(array('row'));
    //$tpl = $base->_get_tpl('accrep_trial_balance.html');
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));    

    $startdate = $this->get_var('startdate',date('d-m-Y'));
    $enddate = $this->get_var('enddate',date('d-m-Y'));
		$gpid = $this->get_var('gpid');	

    $tpl->Assign(array(
		  'VTHN'   => $ryear,
			'VBLN'  => $rmonth,
      'SDATE' => $startdate,
      'EDATE' => $enddate,
			'SID'      => MYSID,
			'VCURR'      => '',
    ));

    /*
     $sql = "
     SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
     FROM gl_period a
     WHERE
     DATE('$ryear-$rmonth-1') BETWEEN
     a.gpbegin AND a.gpend
     ORDER BY a.gpbegin DESC
     ";
     $rs = $base->dbQuery($sql);
     if ($rs->EOF)
     {
     //todo: what to do ?
     $tpl->Assign('row','');
     $this->tpl = $tpl;return;
     }

     $tpl->Assign(array(
     'VAP'   => $rs->UserDate("{$rs->fields['gpbegin']}","M Y") . ' - ' . $rs->UserDate("{$rs->fields['gpend']}","M Y"),
     //'PDF_URL'   => "?mod=accounting_report&cmd=report_overview_ledger_pdf&ryear=$ryear&rmonth=$rmonth&" . MYSID,
     'CSV_URL'   => "?mod=accounting_report&cmd=report_overview_ledger_csv&ryear=$ryear&rmonth=$rmonth&coaid=$coaid&coaid2=$coaid2" . MYSID,
     ));

     $mymonth = intval($rmonth) - intval($rs->fields['month_begin']) + 1;
     if ($mymonth < 1)
     {
    	$mymonth = 12 - intval($rs->fields['month_begin']) + intval($rmonth);
    	}
    	$curgpid = $rs->fields['gpid'];
    	$curgpbegin = $rs->fields['gpbegin'];
    	$curgpend = $rs->fields['gpend'];


    	//coacode
    	$coacode = $base->dbGetOne("SELECT coacode FROM gl_coa WHERE coaid=$coaid");
    	$coacode2 = $base->dbGetOne("SELECT coacode FROM gl_coa WHERE coaid=$coaid2");
    	//real sql
    	$sql = "
    	SELECT a.*,
    	b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset
    	FROM gl_summary a, gl_coa b, gl_period c
    	WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND
    	b.coacode between '$coacode' AND '$coacode2'
    	AND
    	c.gpend=(
    	SELECT MAX(d.gpend)
    	FROM gl_summary e,gl_period d
    	WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}'))
    	ORDER BY b.coatid,b.level,b.coacode";
    	//echo "TEST: $sql <br>\n";
    	$rs = $base->dbQuery($sql);
    	if ($rs->EOF)
    	{
    	$tpl->assign('row','');
    	}
    	$i = 0;
    	while (!$rs->EOF)
    	{
    	//print_r($rs->fields);echo "<br>\r\n";
    	$bb = $this->calc_opening_bal($base,$mymonth,$rs,$curgpid);
    	if ($curgpid != $rs->fields['gpid']) //prev acc.period values ...
    	{
    	if ($rs->fields['period_reset'] == 'f')
    	{
    	$eb = $bb;
    	}
    	else
    	{
    	$eb = 0; // P/L account is resetted on new period
    	$bb = 0; // P/L account is resetted on new period
    	$rs->moveNext();continue;
    	}
    	$cre = 0;
    	$deb = 0;
    	}
    	else
    	{
    	$eb = $bb + $rs->fields['amount'.$mymonth];
    	//echo "$eb = $bb + ".$rs->fields['amount'.$mymonth]." month: $mymonth<br>\r\n";
    	$cre = $rs->fields['amount'.$mymonth.'_credit'];
    	$deb = $rs->fields['amount'.$mymonth.'_debet'];
    	}
    	$i++;

    	*/



    //loop all coa
    /*
     $sql = "SELECT * FROM gl_coa a WHERE a.allow_post='t'
     AND a.coacode BETWEEN
     (SELECT b.coacode FROM gl_coa b WHERE b.coaid=$coaid) AND
     (SELECT c.coacode FROM gl_coa c WHERE c.coaid=$coaid2) ORDER BY coacode";
     $rs = $base->dbquery($sql);
     */

    /*
     //beginning
     $balbegin = "<tr bgcolor=\"#ffffff\"><td class=\"garis_bwh2\">{$rs->fields['coacode']} {$rs->fields['coaname']}</td><td class=\"garis_bwh2\" colspan=3>Opening Balance</td><td class=\"garis_bwh2\" align=right><b>".$this->format_money($base,$bb)."</td><td class=\"garis_bwh2\" align=center></td></tr>";
     //ending
     $balend = "<tr bgcolor=\"#ffffff\"><td class=\"garis_bwh2\">{$rs->fields['coacode']} {$rs->fields['coaname']}</td><td class=\"garis_bwh2\" colspan=3>Closing Balance</td><td class=\"garis_bwh2\" align=right><b>".$this->format_money($base,$eb)."</td><td class=\"garis_bwh2\" align=center></td></tr>";
     */

    //while (!$rs->EOF)
    //{

    //detail trans
    $sql = "SELECT a.*,DATE(b.trans_date) AS tdate,b.description,
        c.coacode,c.coaname,c.default_debet, b.glcode 
        FROM gl_transdetail a
        JOIN gl_coa c ON (a.coaid=c.coaid)
        JOIN v_gl_trans b ON (a.gltid=b.gltid)
        WHERE ---c.allow_post='t' AND 
        c.coacode BETWEEN
        '$coacode' AND '$coacode2' AND
        b.is_posted='t' AND 
        DATE(b.trans_date) BETWEEN '".dateparse::iddate2isodate($startdate)."' AND '".dateparse::iddate2isodate($enddate)."'
        ORDER BY DATE(b.trans_date),a.gltid,a.gltdid
        ";
    $rs2 = $base->dbquery($sql);
    $tot_val = 0;
    if ($rs2->EOF)
    {
      //TODO: finish it
      $tpl->Assign('row','');
    }
    else
    {
      $first_start = true;
      while (!$rs2->EOF)
      {
        if ($first_start)
        {
          $first_start = false;
        }
        else
        {
          $balbegin = '';
        }
        $detailnote = $rs2->fields['detailnote'];
        $gltid = $rs2->fields['gltid'];
        $tdate = $rs2->fields['tdate'];
        $jocode = $rs2->fields['jocode'];

        if ($rs2->fields['default_debet'] == 't')
        {
          $val = $rs2->fields['debet'] - $rs2->fields['credit'];
        }
        else
        {
          $val = $rs2->fields['credit'] - $rs2->fields['debet'];
        }
	$totval += $val;
        $tpl->assignDynamic('row', array(
          'VCOA'  => $rs2->fields['coacode'],
          'VDESC' => $rs2->fields['coaname'],
          'BALBEGIN' => $balbegin,
          'BALEND' => $realbalend,
          'BBAL'  => $this->format_money($base,$bb),
          'EB'    => $this->format_money($base,$eb),
          'GLTID'   => $rs2->fields['glcode'],
          'DESC'  => $detailnote,
          'TDATE' => $tdate,
          'JOCODE' => $jocode,
          'DEB'   => ($formatMoney) ? $this->format_money($base,$val) : $val,
        ));
        $tpl->parseConcatDynamic('row');

        $rs2->moveNext();

        if ($rs2->EOF)
        {
          $realbalend = $balend;
        }
        else
        {
          $realbalend = '';
        }
      }
    }
    //$rs->moveNext();
    //}		

    $tpl->Assign(array(
			'PERIODE'  => 'From '.$startdate.' Until '.$enddate,
			'APERIODE'  => '',
			'YEAR'  => '',
			'VTHN'  => '',
			'VBLN'  => '',
			'VAP'  => '',
			'TOTDEB'  => ($formatMoney) ? $this->format_money($base,$totval) : $totval,
			'CSV_URL'	=>	'?mod=accounting_report_print&cmd=show_report&reptype=overview_ledger&is_excel=1&ryear='.$ryear.'&rmonth='.$rmonth.'&gpid='.$gpid.'&coaid='.$coaid.'&coaid2='.$coaid2.'&tbtype=&startdate='.$startdate.'&enddate='.$enddate.'&'.MYSID,
    ));


    $this->tpl =& $tpl;
  }/*}}}*/


  function sub_report_overview_ledger_monthly($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('accrep_overview_ledger_printable.html');
    $tpl->defineDynamicBlock(array('row'));
    //$tpl = $base->_get_tpl('accrep_trial_balance.html');
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $coaid = $this->get_var('coaid',0);
    $coaid2 = $this->get_var('coaid2',0);

    $startdate = $this->get_var('startdate',date('d-m-Y'));
    $enddate = $this->get_var('enddate',date('d-m-Y'));

    $tpl->Assign(array(
		  'VTHN'   => $ryear,
			'VBLN'  => $rmonth,
      'SDATE' => $startdate,
      'EDATE' => $enddate,
			'SID'      => MYSID,
			'VCURR'      => '',
    ));

    $sql = "
SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
FROM gl_period a
WHERE 
  DATE('$ryear-$rmonth-1') BETWEEN 
  a.gpbegin AND a.gpend
ORDER BY a.gpbegin DESC
	";
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      $tpl->Assign('row','');
      $this->tpl = $tpl;return;
    }

    $tpl->Assign(array(
		  'VAP'   => $rs->UserDate("{$rs->fields['gpbegin']}","M Y") . ' - ' . $rs->UserDate("{$rs->fields['gpend']}","M Y"),
    //'PDF_URL'   => "?mod=accounting_report&cmd=report_overview_ledger_pdf&ryear=$ryear&rmonth=$rmonth&" . MYSID,
      'CSV_URL'   => "?mod=accounting_report&cmd=report_overview_ledger_csv&ryear=$ryear&rmonth=$rmonth&coaid=$coaid&coaid2=$coaid2" . MYSID,
    ));

    $mymonth = intval($rmonth) - intval($rs->fields['month_begin']) + 1;
    if ($mymonth < 1)
    {
      $mymonth = 12 - intval($rs->fields['month_begin']) + intval($rmonth);
    }
    $curgpid = $rs->fields['gpid'];
    $curgpbegin = $rs->fields['gpbegin'];
    $curgpend = $rs->fields['gpend'];


    //coacode
    $coacode = $base->dbGetOne("SELECT coacode FROM gl_coa WHERE coaid=$coaid");
    $coacode2 = $base->dbGetOne("SELECT coacode FROM gl_coa WHERE coaid=$coaid2");
    //real sql
    $sql = "
SELECT a.*,
  b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
FROM gl_summary a, gl_coa b, gl_period c
WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
  b.coacode between '$coacode' AND '$coacode2'
  AND
  c.gpend=(
    SELECT MAX(d.gpend) 
    FROM gl_summary e,gl_period d 
    WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) 
ORDER BY b.coatid,b.level,b.coacode";
    /*
     $sql = "SELECT a.*,
     b.coatid,b.coacode,b.coaname,b.default_debet,b.period_reset
     FROM gl_summary a, gl_coa b
     WHERE a.coaid=b.coaid AND
     a.gpid=(SELECT MAX(d.gpid) FROM gl_period d WHERE d.gpend<=DATE('{$rs->fields['gpend']}'))
     ORDER BY b.coatid,b.level,b.coacode";
     */
    //echo "TEST: $sql <br>\n";
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    $i = 0;
    while (!$rs->EOF)
    {
      //print_r($rs->fields);echo "<br>\r\n";
      $bb = $this->calc_opening_bal($base,$mymonth,$rs,$curgpid);
      if ($curgpid != $rs->fields['gpid']) //prev acc.period values ...
      {
        if ($rs->fields['period_reset'] == 'f')
        {
          $eb = $bb;
        }
        else
        {
          $eb = 0; // P/L account is resetted on new period
          $bb = 0; // P/L account is resetted on new period
          $rs->moveNext();continue;
        }
        $cre = 0;
        $deb = 0;
      }
      else
      {
        $eb = $bb + $rs->fields['amount'.$mymonth];
        //echo "$eb = $bb + ".$rs->fields['amount'.$mymonth]." month: $mymonth<br>\r\n";
        $cre = $rs->fields['amount'.$mymonth.'_credit'];
        $deb = $rs->fields['amount'.$mymonth.'_debet'];
      }
      $i++;

      //beginning
      $balbegin = "<tr bgcolor=\"#ffffff\"><td class=\"garis_bwh2\">{$rs->fields['coacode']} {$rs->fields['coaname']}</td><td class=\"garis_bwh2\" colspan=3>Opening Balance</td><td class=\"garis_bwh2\" align=right><b>".$this->format_money($base,$bb)."</td><td class=\"garis_bwh2\" align=center></td></tr>";
      //ending
      $balend = "<tr bgcolor=\"#ffffff\"><td class=\"garis_bwh2\">{$rs->fields['coacode']} {$rs->fields['coaname']}</td><td class=\"garis_bwh2\" colspan=3>Closing Balance</td><td class=\"garis_bwh2\" align=right><b>".$this->format_money($base,$eb)."</td><td class=\"garis_bwh2\" align=center></td></tr>";

      //detail trans
      $sql = "SELECT a.*,DATE(b.trans_date) AS tdate,b.description,
        c.jocode FROM gl_transdetail a 
        JOIN gl_trans b ON (a.gltid=b.gltid)
        LEFT JOIN v_list_jo c ON (b.joid=c.joid)
        WHERE a.coaid={$rs->fields['coaid']} AND 
        b.is_posted='t' AND date_part('year',b.trans_date) = $ryear AND 
        date_part('month',b.trans_date) = $rmonth
        ORDER BY b.trans_date
        ";
      $rs2 = $base->dbquery($sql);
      if ($rs2->EOF)
      {
        //TODO: finish it
      }
      else
      {
        $first_start = true;
        while (!$rs2->EOF)
        {
          if ($first_start)
          {
            $first_start = false;
          }
          else
          {
            $balbegin = '';
          }
          $detailnote = $rs2->fields['description'] .' : '. $rs2->fields['detailnote'];
          $gltid = $rs2->fields['gltid'];
          $tdate = $rs2->fields['tdate'];
          $jocode = $rs2->fields['jocode'];

          if ($rs->fields['default_debet'] == 't')
          {
            $val = $rs2->fields['debet'] - $rs2->fields['credit'];
          }
          else
          {
            $val = $rs2->fields['credit'] - $rs2->fields['debet'];
          }

          $rs2->moveNext();

          if ($rs2->EOF)
          {
            $realbalend = $balend;
          }
          else
          {
            $realbalend = '';
          }

          $tpl->assignDynamic('row', array(
          'VCOA'  => $rs->fields['coacode'],
          'VDESC' => $rs->fields['coaname'],
          'BALBEGIN' => $balbegin,
          'BALEND' => $realbalend,
          'BBAL'  => $this->format_money($base,$bb),
          'EB'    => $this->format_money($base,$eb),
          'GLTID'   => $gltid,
          'DESC'  => $detailnote,
          'TDATE' => $tdate,
          'JOCODE' => $jocode,
          'DEB'   => $this->format_money($base,$val),
          ));
          $tpl->parseConcatDynamic('row');

        }

      }
      $rs->moveNext();
    }

    //echo "DEBUG:TESTTTTTTTTT $sql";
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_report_subledger ($base)/*{{{*/
  {
    //$base->db->debug = true;

    require_once(KCFG_CLASSDIR.'adodb/tohtml.inc.php');
    loadclass('dateparse');
    $tpl = $base->_get_tpl('one_var.html');
    //$tpl = $base->_get_tpl('accrep_trial_balance.html');
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $coaid = $this->get_var('coaid',0);
    $coaid2 = $this->get_var('coaid2',0);
    $tbtype = $this->get_var('tbtype');
    $coacode = $base->dbGetOne("SELECT b.coacode FROM gl_coa b WHERE b.coaid=$coaid");
    $coacode2 = $base->dbGetOne("SELECT b.coacode FROM gl_coa b WHERE b.coaid=$coaid2");

    $startdate = $this->get_var('startdate',date('d-m-Y'));
    $enddate = $this->get_var('enddate',date('d-m-Y'));
    $mydate = $this->get_var('mydate',date('d-m-Y'));

    $tpl->Assign(array(
      'VTHN'   => $ryear,
      'VBLN'  => $rmonth,
      'SDATE' => $startdate,
      'EDATE' => $enddate,
      'SID'      => MYSID,
      'VCURR'      => '',
    ));

    $sql = "
    SELECT c.coaid, c.coacode||' '||c.coaname AS coa,
    SPLIT_PART(b.detailnote,'::',1) AS company,
    SPLIT_PART(b.detailnote,'::',2) AS invno,
    SUM(b.debet-b.credit) AS sisa,
    MAX(CASE WHEN b.trans_date<>b.create_time THEN DATE(b.trans_date) ELSE DATE('1-1-2000') END) AS due_date,
    SPLIT_PART(b.detailnote,'::',1)||'::'||SPLIT_PART(b.detailnote,'::',2)||'::' AS heading
    FROM gl_trans a,gl_transdetail b, gl_coa c
    WHERE a.gltid=b.gltid
    AND SPLIT_PART(b.detailnote,'::',2)<>''
    AND b.coaid=c.coaid
    --AND SUBSTR(c.coacode,1,3) IN ('114','115','212','213','214','215','216','217','218')
    AND lower(c.coacode) BETWEEN '$coacode' AND '$coacode2'
    --AND DATE(a.trans_date) BETWEEN '$startdate' AND '$enddate'
    AND DATE(a.trans_date) <= '$mydate'
    GROUP BY c.coaid, c.coacode||' '||c.coaname
    , SPLIT_PART(b.detailnote,'::',1),
    SPLIT_PART(b.detailnote,'::',2),
    SPLIT_PART(b.detailnote,'::',1)||'::'||SPLIT_PART(b.detailnote,'::',2)||'::'
    HAVING SUM(b.debet-b.credit)<>0
";

    $base->dbSetMode(ADODB_FETCH_ASSOC);
    $col = array(
      'COA',
      'Company',
      'invno',
      'Outstanding',
      'Due Date',
    );

    $cache_expired = -1;
    $ahref0 = "A";
    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        "filename=Other_SubLedger_{$startdate}_{$enddate}".'.xls');
      $this->no_format_money = true;
      $ahref0 = "TMPA";
      $cache_expired = 360*100;
    }

    if ($this->get_var('xls')!='yes')
    {
      //@$base->db->CacheFlush($sql);
    }
    //$base->db->debug = true;

    $arr = $base->db->GetAll($sql);
    //$arr = $base->db->CacheGetAll($sql);

    $newdatas = array();


    if (is_array($arr))
    {
      foreach ($arr as $k=>$v)
      {
        if ($tbtype=='group')
        {
          $newdatas[] = array($v['coa'],$v['company'],$v['invno'],$this->format_money($base,$v['sisa']),$v['due_date']);
        }
        else
        {
          $n = count($newdatas);
          $newdatas[] = array($v['coa'],$v['company'],$v['invno'],'',$v['due_date']);

          //subquery
          $sql = "
          SELECT c.coacode||' '||c.coaname AS coa,
          SPLIT_PART(b.detailnote,'::',3) AS detail,
          (b.debet-b.credit) AS sisa,
          DATE(a.trans_date) AS trans_date,
          (CASE WHEN b.trans_date<>b.create_time THEN DATE(b.trans_date) ELSE DATE('1-1-2000') END) AS due_date,
          SPLIT_PART(b.detailnote,'::',1)||'::'||SPLIT_PART(b.detailnote,'::',2)||'::' AS heading
          FROM gl_trans a,gl_transdetail b, gl_coa c
          WHERE a.gltid=b.gltid
          -- AND SPLIT_PART(b.detailnote,'::',2)<>''
          AND b.coaid=c.coaid
          -- AND SUBSTR(c.coacode,1,3) IN ('114','115','212','213','214','215','216','217','218')
          -- AND lower(c.coacode) BETWEEN '$coacode' AND '$coacode2'
          AND DATE(a.trans_date) <= '$mydate'
          AND SPLIT_PART(b.detailnote,'::',1)='{$v['company']}'
          AND SPLIT_PART(b.detailnote,'::',2)='{$v['invno']}'
          AND c.coaid = '{$v['coaid']}'
          ORDER BY a.trans_date,a.gltid
          ";
          $rs = $base->dbquery($sql);
          $amt = 0;
          while (!$rs->EOF)
          {
            $amt += $rs->fields['sisa'];
            $newdatas[] = array('',$rs->fields['trans_date'],$rs->fields['detail'],$this->format_money($base,$rs->fields['sisa']),'');
            $rs->moveNext();
          }
          $newdatas[] = array('','','',$this->format_money($base,$v['sisa']),'');
          //$newdatas[$n] = array($v['coa'],$v['company'],$v['invno'],$this->format_money($base,$v['sisa']+$amt),$v['due_date']);
          $newdatas[$n] = array($v['coa'],$v['company'],$v['invno'],$this->format_money($base,$amt),$v['due_date']);


          //$newdatas[] = array($v['coa'],$v['company'],$v['invno'],$this->format_money($base,$v['sisa']),$v['due_date']);

        }
      }
    }

    echo "<html>     
".'<title>Sistem Informasi Rumah Sakit</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
  <style type="text/css">
      @import url("assets/styles/reset.css");
      @import url("assets/styles/frame.css");
    </style>
  <style type="text/css" media="print">
      @import url("assets/styles/print.css");
    </style>
    
    <script type="text/javascript" src="assets/scripts/jquery.js" language="javascript"></script>
    <script language="JavaScript" src="images/popUp.js"></script>
</head>'."<body>\r\n<div class=\"print\"><center><b>Other Sub Ledger On {$mydate} <{$ahref0} href='?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')
    ."&reptype=".$this->get_var('reptype')."&tbtype=$tbtype&xls=yes&mydate=$mydate&coaid=$coaid&coaid2=$coaid2&".MYSID."'>[XLS]</{$ahref0}></b></center><br />";
    arr2html($newdatas,'cellpadding=2 cellspacing=2 border=1 style="border-collapse:collapse"',$col);
    echo "\r\n</div>\r\n</body></html>\r\n";
    exit;

  }/*}}}*/


  //================================================================

  function calc_opening_bal($base,$month,$rs,$curgpid)/*{{{*/
  {
    $add_bal = 0;
    if ($rs->fields['default_account'] == $this->_sql_ret_earning_code)//special
    {
      //sum semua p/l sampai periode ini plus laba ditahan migrasi
      $sql = "SELECT SUM(CASE WHEN b.default_debet='t' THEN a.closingbal ELSE (-1*a.closingbal) END) AS laba_ditahan
        FROM gl_summary a, gl_coa b
        WHERE a.coaid=b.coaid AND a.gpid<$curgpid AND b.period_reset='t'";
      $add_bal = $base->dbGetOne($sql);
      //echo "<br>HERE : {$add_bal}<br>\r\n";

      //sum transaksi manual ke laba ditahan
      $sql = "SELECT SUM(CASE WHEN b.default_debet='t' THEN a.closingbal ELSE (-1*a.closingbal) END) AS laba_ditahan
        FROM gl_summary a, gl_coa b
        WHERE a.coaid=b.coaid AND a.gpid<$curgpid AND b.default_account='{$this->_sql_ret_earning_code}'";
      $add_bal += $base->dbGetOne($sql);

    }

    if ($curgpid != $rs->fields['gpid'])
    {
      if ($rs->fields['default_account'] == $this->_sql_ret_earning_code)//special
      {
        return $add_bal;
      }
      else
      {
        return $rs->fields['closingbal'];
      }
    }
    if ($month == 1)
    {
      return $rs->fields['openingbal'] - $add_bal;
    }
    $bb = $rs->fields['openingbal'] - $add_bal;
    for ($i=1; $i<$month; $i++)
    {
      //echo $rs->fields['amount'.$i];
      $bb += floatval($rs->fields['amount'.$i]);
    }
    return $bb;
  }/*}}}*/

  function _fill_static_report($base,&$tpl)/*{{{*/
  {
    $sql = "SELECT data FROM configs WHERE confname='company_name'";
    $comname = $base->db->getOne($sql);

    $tpl->Assign(array(
		  'VCOMPANY'   => $comname,
			'PERIODE'  => $base->getLang('Month: '),
			'YEAR'  => $base->getLang('Year: '),
			'APERIODE'  => $base->getLang('Accounting Periode &nbsp;'),
			'SID'      => MYSID,
			'VCURR'      => '',
			'GENERAETED_DATE' => 'Generated on '.date('d M Y'),
    ));
  }/*}}}*/


  function _fill_static_report_pdf($base,$month,$year,$accp)/*{{{*/
  {
    $titles = array();
    $sql = "SELECT data FROM configs WHERE confname='company_name'";
    $comname = $base->db->getOne($sql);

    $titles[] = array('titleText'=>$comname, 'align' => 'C');
    $titles[] = array('titleText'=>$base->getLang('Month: ') . $month . '  ' . $base->getLang('Year: ') . $year, 'align' => 'C');
    $titles[] = array('titleText'=>$base->getLang('Accounting Periode  ') . $accp, 'align' => 'C');
    $titles[]= array('titleText'=>'Generated on '.date('d M Y'), 'align' => 'C');
    return $titles;
  }/*}}}*/

  function _fill_bal_sheet($base,&$tpl,$std_type,$gpend,$rowname,$mymonth='')/*{{{*/
  {
	if($_SESSION['userdata']->pid == 1) $base->db->debug = 1;
    //cari gpid periode yg dicari
    $sql = "
    SELECT a.gpid
    FROM gl_period a
    WHERE
      DATE('$gpend') BETWEEN
      a.gpbegin AND a.gpend
    ORDER BY a.gpbegin DESC
      ";
    $gpid = $base->dbGetOne($sql);

    $is_excel = $this->get_var('is_excel');

    //penentuan kolom apa yang akan diambil sebagai nilai open bal dan closing balance
    $month_amount = $mymonth;
    //echo 'month_amount ='. $month_amount.'<br>';
    $col_closing = 'a.closingbal';
    $col_opening = 'a.openingbal';
    if ( $month_amount == '')
    {
      $month_amount = 12;
    }

    if ( $month_amount != '')
    {
      $col_closing = 'a.openingbal + a.amount'.$month_amount;
      $col_opening = "a.openingbal";
      for ($i = 1; $i < $month_amount; $i++){
        $col_closing .= " + a.amount".$i;
        $col_opening .= " + a.amount".$i;
      }
    }


    //special
    if ($std_type == 3)
    {
      $sqladd1 = "( (b.period_reset='t' AND c.gpend>=DATE('{$gpend}') ) OR ";
      $sqladd2 = ")";
      //exclude Income summary from calc
      $sql = "SELECT coaid FROM gl_coa
			        WHERE default_account='".$this->_sql_income_summary."'";
      $coaid_income = $base->db->GetOne($sql);
      if ($coaid_income != '')
      {
        $sqladd2 = ") AND a.coaid <> $coaid_income ";
      }
    }
    $sql = "SELECT a.*,
						  b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,
							format_coa(b.coacode,b.coaname) AS mycoa,b.default_account,
							f.coatype
						FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
						WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
						$sqladd1 (f.std_type=$std_type) $sqladd2 AND
						  c.gpend=(
						    SELECT MAX(d.gpend) 
						    FROM gl_summary e,gl_period d 
						    WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND 
									d.gpend<=DATE('{$gpend}')) 
						ORDER BY b.coatid,b.coacode,b.level";
						//echo "TESTAH: <br>\r\n$sql\r\n<br>";
						$rs = $base->dbQuery($sql);


						if ($rs === FALSE)
						{
						  $tpl= $base->get_message_page('accounting_report: Exception '.$base->db->errorMsg());
						  return false;
						}

						$sql = "SELECT * FROM gl_coatype WHERE std_type=$std_type";
						$rt = $base->dbQuery($sql);
						if ($std_type == 3)
						{
						  //jeda diatas title "EQUITY"
						  $tpl->assignDynamic($rowname, array(
				  'VNO' => '&nbsp;',
				  'VCOA' => '&nbsp;',
				  'VCOA_NAME' => '&nbsp;',
				  'VDESC'=> '&nbsp;',
			  	'SBLN'=> '&nbsp;',
				  'STHN'=> '&nbsp;',
						  ));
						  $tpl->parseConcatDynamic($rowname);
						}

						$tpl->assignDynamic($rowname, array(
				  'VNO' => ' &nbsp;',
				  'VCOA' => '<b>' . strtoupper($rt->fields['coatype']).'</b>',
				  'VCOA_NAME' => '&nbsp;',
				  'VDESC'=> '&nbsp;',
			  	'SBLN'=> '&nbsp;',
				  'STHN'=> '&nbsp;',
						));
						$tpl->parseConcatDynamic($rowname);


						$no = 0;
						$amo = 0;
						$pl = 0;
						while (!$rs->EOF)
						{
						  //echo "TESTAH: {$rs->fields['mycoa']} {$rs->fields['closingbal']}<br>\r\n";
						  //if already presents
						  if ($rs->fields['default_account'] == $this->_sql_ret_earning_code)
						  {
						    if ($rs->fields['default_debet'] == 't')
						    {
						      //$pl -= $rs->fields['closingbal'];
						      //$amo -= $rs->fields['closingbal'];
						    }
						    else
						    {
						      //$pl += $rs->fields['closingbal'];
						      //$amo += $rs->fields['closingbal'];
						    }
						    $rs->moveNext();
						    continue;
						  }

						  //default, yearly
						  $closingbal = $rs->fields['closingbal'];
						  $openingbal = $rs->fields['openingbal'];
						  if (($mymonth != '') && ($rs->fields['gpid'] == $gpid))
						  {
						    $closingbal = 0;
						    $openingbal = 0;
						    for ($n=0; $n < $mymonth; $n++)
						    {
						      if ($n==0)
						      {
						        $closingbal = $rs->fields['openingbal'];
						      }
						      else
						      {
						        $closingbal += $rs->fields['amount'.$n];
						      }
						    }

						    $openingbal = $closingbal;
						    $closingbal += $rs->fields['amount'.$n];

						  }

						  if ($rs->fields['gpid'] != $gpid)
						  {
						    $openingbal = $closingbal;
						  }

						  if (($std_type == 3) && ($rs->fields['period_reset']=='t'))
						  {
						    //echo " THIS {$pl} -= {$rs->fields['closingbal']}<br>\n";
						    if ($rs->fields['default_debet'] == 't')
						    {
						      $pl -= $closingbal;
						      $amo -= $closingbal;
						    }
						    else
						    {
						      $pl += $closingbal;
						      $amo += $closingbal;
						    }
						    $rs->moveNext();
						    continue;
						  }
						  $no++;

						  //special untuk acc. akumulasi penyusutan, asset tapi default credet
						  $a1=$a2='';
						  if (($std_type == 1) && ($rs->fields['default_debet']=='f'))
						  {
						    $amo -= $closingbal;
						    $a1 = "-"; # $a2=")";
						  }
						  else
						  {
						    $amo += $closingbal;
						  }
						  $tpl->assignDynamic($rowname, array(
			  'VNO' => $no . '. &nbsp; ',
			   'VCOA'=> $rs->fields['coacode'],
			  'VCOA_NAME'=> $rs->fields['coaname'],
			  'VDESC'=> '',

//edit by dikdik			  
//			  'STHN'=> ($is_excel==1) ? round($closingbal) : $a1.$this->format_money($base,$closingbal).$a2,
			  'SBLN'=> ($is_excel==1) ? $a1.round($openingbal) : $a1.$this->format_money($base,$openingbal).$a2,
			  'STHN'=> ($is_excel==1) ? $a1.round($closingbal) : $a1.$this->format_money($base,round($closingbal)),
//end edit dikdik
						  ));
						  $tpl->parseConcatDynamic($rowname);
						  $rs->moveNext();
						}

						//$base->db->debug = true;

						if ($std_type == 1)
						{
						  $this->_total_asset = $amo;
						}
						elseif ($std_type == 2)
						{
						  $this->_total_liability = $amo;
						}
						elseif ($std_type == 3) //special
						{
						  //MENCARI LABA DITAHAN (RE):
						  //Bila di periode thn report sudah ada acc. laba ditahan, maka
						  // RE=laba ditahan thn report
						  //Bila belum ada maka
						  // cari laba ditahan terkini periode sebelum periode report +
						  // sum() dari laba berjalan  pd periode sesuai periode laba ditahan
						  // sampai periode SEBELUM periode report

						  //REVISI PAU 2009:
						  //REVISI INI BERLAKU JIKA KITA TIDAK MEMBUAT JURNAL
						  //OTOMATIC P/L KE LABA DITAHAN
						  //jumlahkan saja semua acc. laba ditahan di gl_summary plus p/l
						  //ini karena gl_summary tidak mengambil closingbal=opening bal
						  //tahun berikutnya

						  //Penjumlahan laba ditahan gl_summary
						  $sql = "SELECT
        SUM(CASE WHEN a.gpid=$gpid THEN $col_closing ELSE a.closingbal END) AS tb
        --,c.gpend,DATE('$gpend') AS gpreport
        --            ,b.default_debet
        FROM gl_summary a,gl_coa b ,gl_period c
        WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND
                    c.gpend <=DATE('{$gpend}') AND
                    b.default_account='{$this->_sql_ret_earning_code}'
                  ";
						  $rscek = $base->dbquery($sql);

						  $ret = $rscek->fields['tb'];
						  //cari seluruh p/l sampai periode SEBELUM periode report
						  $sql = "SELECT SUM(a.closingbal) AS tot,b.coatid
                FROM gl_summary a,gl_coa b ,gl_period c
                WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND
                c.gpend < DATE('$gpend') AND
                b.period_reset='t'
                GROUP BY b.coatid";
						  $ru = $base->dbQuery($sql);
						  $rets = array();
						  while (!$ru->EOF)
						  {
						    $rets[$ru->fields['coatid']] += $ru->fields['tot'];
						    $ru->moveNext();
						  }
						  $ret += $rets[4] - $rets[5] - $rets[6] + $rets[3];//bisi aya nu jurnal laba_ditahan misal akibat migration
						  $amo += $ret;


						  /*
						   //cek ada ngga laba ditahan sesuai periode report
						   $sql = "SELECT a.closingbal AS tb,c.gpend,DATE('$gpend') AS gpreport,
						   b.default_debet
						   FROM gl_summary a,gl_coa b ,gl_period c
						   WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND
						   c.gpend=(
						   SELECT MAX(d.gpend)
						   FROM gl_summary e,gl_period d
						   WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND
						   d.gpend<=DATE('{$gpend}')) AND
						   b.default_account='{$this->_sql_ret_earning_code}'
						   ORDER BY c.gpend DESC";
						   $rscek = $base->dbquery($sql);
						   //echo "TESTAH: $sql <br>";
						   if ($rscek->EOF) //samasekali ga ada ...
						   {
						   //find prev. periode ret earn			todo" NOTYET


						   $sql = "SELECT SUM(a.closingbal) AS tot,b.coatid
						   FROM gl_summary a,gl_coa b ,gl_period c
						   WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND
						   c.gpend < DATE('$gpend') AND
						   b.period_reset='t'
						   GROUP BY b.coatid";
						   $ru = $base->dbQuery($sql);
						   //echo "TESTAH: $sql<br>\r\n";
						   $rets = array();
						   while (!$ru->EOF)
						   {
						   $rets[$ru->fields['coatid']] += $ru->fields['tot'];
						   $ru->moveNext();
						   }
						   //echo "TESTAH: PLHERE:$pl RET: $ret<br>\r\n";
						   $ret = $rets[4] - $rets[5] - $rets[6] + $rets[3];//bisi aya nu jurnal laba_ditahan misal akibat migration
						   $amo += $ret;
						   $amo -= $rets[3];
						   $pl -= $rets[3];
						   }
						   else //ada laba ditahan
						   {
						   if ($rscek->fields['gpend'] != $rscek->fields['gpreport'])//ada tp di period sebelumnya
						   {
						   //laba ditahan periode terakhir yg ditemukan ...
						   $ret = $rscek->fields['tb'];
						   //cari jumlah seluruh p/l sampai ke periode report
						   $sql = "SELECT SUM(a.closingbal) AS tot,b.coatid
						   FROM gl_summary a,gl_coa b ,gl_period c
						   WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid>=4 AND
						   c.gpend >= '{$rscek->fields['gpend']}'
						   AND c.gpend < '{$rscek->fields['gpreport']}'
						   AND b.period_reset='t'
						   GROUP BY b.coatid";
						   //echo $sql;
						   $ru = $base->dbquery($sql);
						   $rets = array();
						   while (!$ru->EOF)
						   {
						   $rets[$ru->fields['coatid']] += $ru->fields['tot'];
						   $ru->moveNext();
						   }
						   //echo "TESTAH: RET: $ret {$rets[4]} - {$rets[5]} - {$rets[6]}<br>\r\n";
						   $ret += $rets[4] - $rets[5] - $rets[6];
						   $amo += $ret;
						   //echo "TESTAH: RET: $ret<br>\r\n";

						   }
						   else //pas
						   {
						   //echo "TEST: amp=$amo : ret=$ret pl=$pl ({$rscek->fields['tb']})<br>";
						   $ret = $rscek->fields['tb'];
						   $amo += $ret;
						   //$amo -= $ret;
						   //$pl -= $ret;
						   //echo "TEST: amp=$amo : ret=$ret pl=$pl <br>";
						   }
						   }
						   //echo "TEST: amp=$amo : ret=$ret pl=$pl <br>";
						   */


						  /*
						   $sql = "SELECT SUM(a.closingbal) AS tot,b.coatid
						   FROM gl_summary a,gl_coa b ,gl_period c
						   WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND
						   (
							  (c.gpend < DATE('$gpend') AND b.period_reset='t')
							  OR
							  (c.gpend=DATE('$gpend') AND b.default_account='{$this->_sql_ret_earning_code}')
							  )
							  GROUP BY b.coatid";

							  */

						  //echo "TESTAH: PLHERE:$pl RET: $ret<br>\r\n";
						  $sql = "SELECT format_coa(coacode,coaname) AS mycoa,coacode,coaname,default_debet FROM gl_coa
			        WHERE default_account='".$this->_sql_ret_earning_code."'";
						  $rs = $base->dbQuery($sql);
						  if (!$rs->EOF)
						  {
						    if ($rs->fields['default_debet'] == 't')
						    {
						      $a1="(";$a2="";
						    }
						    else
						    {
						      $a1=$a2="";
						    }
						    //LABA DITAHAN
						    $tpl->assignDynamic($rowname, array(
				  'VNO' => ++$no . '. &nbsp ',
				  'VCOA' => $rs->fields['coacode'].'</b>',
				  'VCOA_NAME' => $rs->fields['coaname'].'</b>',
				  'VDESC'=> '&nbsp;',
			  	'SBLN'=> '&nbsp;',
			  	'SBLN'=> ($is_excel==1) ? 0 : $a1.$this->format_money($base,0).$a2,
				  'STHN'=> ($is_excel==1) ? round($ret) : $a1.$this->format_money($base,round($ret)).$a2,
						    ));
						    $tpl->parseConcatDynamic($rowname);
						  }
						  	
						  //find income summary
						  $sql = "SELECT format_coa(coacode,coaname) AS mycoa,coacode,coaname FROM gl_coa
			        WHERE default_account='".$this->_sql_income_summary."'";
						  $rs = $base->dbQuery($sql);
						  if (!$rs->EOF)
						  {
						    $tpl->assignDynamic($rowname, array(
				  'VNO' => ++$no .'. &nbsp;',
				  'VCOA' => $rs->fields['coacode'].'</b>',
				  'VCOA_NAME' => $rs->fields['coaname'].'</b>',
				  'VDESC'=> '&nbsp;',
			  	'SBLN'=> '&nbsp;',
			  	'SBLN'=> ($is_excel==1) ? 0 : $this->format_money($base,0),
				 'STHN'=> ($is_excel==1) ? round($pl) : $this->format_money($base,$pl),
						    ));
						    $tpl->parseConcatDynamic($rowname);
						  }
						  if ($rs === FALSE)
						  {
						    die("BAL_SHEET: " . $base->db->errorMsg());
						  }
						  $this->_total_equity = $amo;

						} //std_type == 3

						$tpl->assignDynamic($rowname, array(
				  'VNO' => '&nbsp;',
				  'VCOA' => '<b>TOTAL ' . strtoupper($rt->fields['coatype']).'</b>',
				  'VCOA_NAME' => '&nbsp;',
				  'VDESC'=> '&nbsp;',
			  	'SBLN'=> '&nbsp;',
				  'STHN'=> ($is_excel==1)? round($amo) : '<b>'.$this->format_money($base,round($amo)).'</b>',
						));
						$tpl->parseConcatDynamic($rowname);
						return true;
  }/*}}}*/

  function sub_report_cash_flow_old($base)/*{{{*/
  {

    set_time_limit(0);
        $base->db->debug = true;
    $tpl = $base->_get_tpl('accrep_cf_new.html');
    $this->_fill_static_report($base,$tpl);

    $orig_startdate = $this->get_var('startdate',date('d-m-Y'));
    $orig_enddate = $this->get_var('enddate',date('d-m-Y'));

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        "filename=CASH_FLOW_{$orig_startdate}_{$orig_enddate}".'.xls');
      $this->no_format_money = true;
    }

    $tpl->defineDynamicBlock(array('row'));

    $dp = new dateparse;


    $startdate = $dp->iddate2isodate($orig_startdate);
    $enddate = $dp->iddate2isodate($orig_enddate);

    $row0 = "
            <tr>
                <td class=\"label\">
                    {TITLE}
                </td>
                <td align=\"right\" class=\"label\" colspan=\"3\">
                    {VAL}
                </td>
             </tr>
			";
    $row1 = "
            <tr>
                <td class=\"level1\">
                    {TITLE}
                </td>
                <td width=\"10%\" align=\"right\">
                </td>
                <td width=\"10%\" align=\"right\">
                    {VAL}
                </td>
                <td width=\"10%\" align=\"right\">
                </td>
             </tr>
			";
    $row2 = "
            <!-- BEGIN DYNAMIC BLOCK:row_d -->
            <tr>
                <td class=\"level2\">
                    {TITLE}
                </td>
                <td align=\"right\">
                    {VAL}
                </td>
                <td align=\"right\">
                </td>
                <td align=\"right\">
                </td>
            </tr>
            <!-- END DYNAMIC BLOCK:row_d -->
			";
    $tr = '';

    //cari range cash coacode
    $sql = "SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='cashflow_cash_coacode'";
    $sqlwhere = $base->dbGetOne($sql);

    //sql new pau/*{{{*/
    //ambil semua transksi di <= end date kemudian hitung begining balance dan amount yg dimaksud

    $sql = "SELECT bbb.cf_activity as setup_name, aaa.cf_group as setup_desc, ttt.cf_type as setup_type, aaa.cf_group_id  as setup_link
                   ,  SUM(COALESCE(ccc.bcredit, 0)-COALESCE(ccc.bdebet, 0)) AS bamount
                   ,  SUM(COALESCE(ccc.credit, 0)-COALESCE(ccc.debet, 0)) AS amount
        FROM cashflow_group aaa
        LEFT JOIN cashflow_activity bbb ON (aaa.cf_activity_id=bbb.cf_activity_id)
        LEFT JOIN cashflow_type ttt ON (aaa.cf_type_id=ttt.cf_type_id)
        LEFT JOIN
             (
                SELECT  ee.cf_group_id,ee.coaid,SUM(CASE WHEN DATE(cc.trans_date) < '{$startdate}' THEN ee.debet END) as bdebet
                        , SUM(CASE WHEN DATE(cc.trans_date) BETWEEN '{$startdate}' AND '{$enddate}' THEN ee.debet END) as debet
                        , SUM(CASE WHEN DATE(cc.trans_date) < '{$startdate}' THEN ee.credit END) as bcredit
                        , SUM(CASE WHEN DATE(cc.trans_date) BETWEEN '{$startdate}' AND '{$enddate}' THEN ee.credit END) as credit
                FROM gl_trans cc,  gl_transdetail ee
                WHERE cc.gltid=ee.gltid AND ee.cf_group_id is not null
                        AND cc.is_posted='t'
                        AND DATE(cc.trans_date) <= '{$enddate}'
                GROUP BY ee.cf_group_id,ee.coaid
            ) ccc
            ON (aaa.cf_group_id=ccc.cf_group_id)
        GROUP BY bbb.cf_activity, aaa.cf_group, ttt.cf_type, aaa.cf_group_id
        ORDER BY aaa.cf_group_id";/*}}}*/

    //echo $sql;

    //die('<pre>'.$sql.'</pre>');
    $rs = $base->dbquery($sql);

    $tot_bamount = 0;

    $oval = $oval1 = $oval2 = '';
    while (!$rs->EOF)
    {
      if ($oval != $rs->fields['setup_name'])
      {
        ++$j;
        $oval = $rs->fields['setup_name'];
        $oval1 = $oval2 = '';
        $tot_amount1[$j] = 0;
        $tot_bamount1[$j] = 0;
        $tpl->assignDynamic('row',array(
          'ROW' => str_replace('{VAL}','{VAL1'.$j.'}',str_replace('{TITLE}',$oval,$row0)),
        ));
        $tpl->parseConcatDynamic('row');
      }
      if ($oval1 != $rs->fields['setup_type'])
      {
        ++$i;
        $oval1 = $rs->fields['setup_type'];
        $oval2 = '';
        $tot_amount0[$i] = 0;
        $tot_bamount0[$i] = 0;
        $tpl->assignDynamic('row',array(
          'ROW' => str_replace('{VAL}','{VAL0'.$i.'}',str_replace('{TITLE}',$oval1,$row1)),	
        ));
        $tpl->parseConcatDynamic('row');
      }

      {
        $oval2 = $rs->fields['setup_desc'];
        $amount = $rs->fields['amount'];
        $tot_amount0[$i] += $amount;
        $tot_amount1[$j] = $tot_amount0[$i-1] + $tot_amount0[$i];

        $bamount = $rs->fields['bamount'];
        $tot_bamount0[$i] += $bamount;
        $tot_bamount1[$j] = $tot_bamount0[$i-1] + $tot_bamount0[$i];
        	
        $tpl->assignDynamic('row',array(
					'ROW' => str_replace('{VAL}',$this->format_money($base,$amount),str_replace('{TITLE}',$oval2,$row2)),
        ));
        $tpl->parseConcatDynamic('row');
      }
      	
      $rs->moveNext();
    }

    foreach($tot_amount0 as $k => $v)
    {
      $tpl->assign('VAL0'.$k, $this->format_money($base,$v));
    }
    foreach($tot_amount1 as $k => $v)
    {
      $tpl->assign('VAL1'.$k, $this->format_money($base,$v));
      $tot_amount += $v;
      $tot_bamount += $tot_bamount1[$k];
    }

    #print_r($tot_bamount1);
    #print_r($tot_bamount0);

    $tpl->Assign(array(
      'FROM' 		=> $orig_startdate,
      'UNTIL' 	=> $orig_enddate,
			'INDEC'		=>	$this->format_money($base,$tot_amount),
			'CBEGIN'	=>	$this->format_money($base,$tot_bamount),
			'CEND'		=>	$this->format_money($base,$tot_amount + $tot_bamount),
    ));

    if ($this->get_var('xls')=='yes')
    {
      $tpl->echoParsedPage();exit;
    }

    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_report_cash_flow_new($base)/*{{{*/
  {
    //if($this->S['userdata']->pid==1)$base->db->debug = true;

    set_time_limit(0);

    $tpl = $base->_get_tpl('accrep_cf_new.html');
    $this->_fill_static_report($base,$tpl);

    $tpl->defineDynamicBlock(array('row'));

    $dp = new dateparse;

    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $tgl1 = "$ryear-$rmonth-01";

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        "filename=CASH_FLOW_{$ryear}_{$rmonth}".'.xls');
      $this->no_format_money = true;
    }

    $header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);

    $tpl->Assign(array(
      'header_print' => ($this->get_var('xls')!='yes') ? $header_print : '',
      'header_excel' => ($this->get_var('xls')=='yes') ? $header_excel : '',
    ));

    //cari tgl akhir
    if($rmonth > 12)
    {
    	$tgl1 = "$ryear-$rmonth-31";
    }
	else
	{
	    $sql = "select DATE(date('$tgl1') + '1 month'::interval - '1 day'::interval)";
	    $tgl2 = $base->dbGetOne($sql);
	}

    //cari range cash coacode
    $sql = "SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='cashflow_cash_coacode'";
    $sqlwhere = $base->dbGetOne($sql);
    if (rtrim($sqlwhere) == '') $sqlwhere = "coacode LIKE '111%'";
    //cari 3 huruf coa cash
    $sql = "SELECT SUBSTRING(coacode,1,3) FROM gl_coa WHERE $sqlwhere limit 1";
    $coacash = $base->dbGetOne($sql);
    
    //cari settingan cashflow
    $sql = "SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='cashflow_report_category'";
    $val = $base->dbGetOne($sql);
    if ($val == '')
    {
      $sql = "INSERT INTO global_setup (setup_group,setup_name,setup_value,modify_id,create_id) VALUES ('accounting','cashflow_report_category','invest=121-199&finance=300-399',1,1)";
      $base->dbquery($sql);
    }
    $sql = "SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='cashflow_report_category'";
    $val = $base->dbGetOne($sql);
    if ($val == '') $val = "invest=121-199&finance=300-399";
    //parse
    parse_str($val,$kat);
    $kat_invest = explode('-',$kat['invest']);
    if ($kat_invest[1] == '') $kat_invest[1] = $kat_invest[0];
    //
    $kat_finance = explode('-',$kat['finance']);
    if ($kat_finance[1] == '') $kat_finance[1] = $kat_finance[0];

    //print_r($kat);exit;


    //cari bbal
    $this->Q['tbtype'] = 'group';
    $this->sub_report_trial_balance($base, false, true);
    //print_r($this->arr_result);exit;

    //sort
    //cari ada ngga coa cash di tb, dan sum net income
    $myfound = false;
    $net_income = 0;
    $cashval = array();
    $arr = array();
    $arr['invest'] = $arr['finance'] = $arr['operating'] = array();
    foreach ($this->arr_result as $k=>$v)
    {
      $kode = substr($k,0,3);
      if ($kode == $coacash)
      {
        $myfound = true;
        $cashval = $v;
      }
      elseif (intval($kode) >= 400)
      {
        $net_income += ($v['totdebg'] - $v['totcreg']);
      }
      elseif ((intval($kode) >= $kat_invest[0]) && (intval($kode) <= $kat_invest[1]) && ($v['bbg'] != $v['ebg']))
      {
        $arr['invest'][$k] = $v;
      }
      elseif ((intval($kode) >= $kat_finance[0]) && (intval($kode) <= $kat_finance[1]) && ($v['bbg'] != $v['ebg']))
      {
        $arr['finance'][$k] = $v;
      }
      elseif ($v['bbg'] != $v['ebg'])
      {
        $arr['operating'][$k] = $v;
      }
    }

    //print_r($arr);

    if (!$myfound)
    {
      //die('BEGINNING BALANCE KODE COA DENGAN 3 DIGIT AWAL "'.$coacash.'" TIDAK DITEMUKAN');
    }

    //$startdate = $dp->iddate2isodate($orig_startdate);
    //$enddate = $dp->iddate2isodate($orig_enddate);

    $row0 = "
            <tr>
                <td class=\"label\">
                    {TITLE}
                </td>
                <td align=\"right\" class=\"label\" colspan=\"3\">
                    {VAL}
                </td>
             </tr>
			";
    $row1 = "
            <tr>
                <td class=\"level1\">
                    {TITLE}
                </td>
                <td width=\"10%\" align=\"right\">
                </td>
                <td width=\"10%\" align=\"right\">
                    {VAL}
                </td>
                <td width=\"10%\" align=\"right\">
                </td>
             </tr>
			";
    $row2 = "
            <!-- BEGIN DYNAMIC BLOCK:row_d -->
            <tr>
                <td class=\"level2\">
                    {TITLE}
                </td>
                <td align=\"right\">
                    {VAL}
                </td>
                <td align=\"right\">
                </td>
                <td align=\"right\">
                </td>
            </tr>
            <!-- END DYNAMIC BLOCK:row_d -->
			";
    $tr = '';

    /***
    //trans
    $sql = "SELECT SUBSTRING(cc.coacode,1,3) AS coa, SUM(bb.debet)-SUM(bb.credit) AS bal
      FROM
      (
      SELECT b.gltid
      FROM
      gl_trans a, gl_transdetail b, (SELECT coaid FROM gl_coa c WHERE $sqlwhere AND c.allow_post='t') c
      WHERE a.gltid=b.gltid AND a.is_posted='t'
      AND DATE(a.trans_date) BETWEEN '$tgl1' AND '$tgl2' 
      AND b.coaid=c.coaid 
      GROUP BY b.gltid
      ) aa, gl_transdetail bb, (SELECT coaid,coacode,coaname FROM gl_coa c WHERE NOT ( $sqlwhere ) AND c.allow_post='t') cc
      WHERE aa.gltid=bb.gltid AND bb.coaid=cc.coaid
      GROUP BY SUBSTRING(cc.coacode,1,3)
      ORDER BY SUBSTRING(cc.coacode,1,3)
    ";
    $rs = $base->dbquery($sql);
    */


    $tot_bamount = $nn = 0;
    $oval = $oval1 = $oval2 = '';
    //operating
    $tpl->assignDynamic('row',array(
      'ROW' => str_replace('{VAL}','',str_replace('{TITLE}','CASH FLOWS FROM OPERATING ACTIVITIES',$row0)),
    ));
    $tpl->parseConcatDynamic('row');
    //
    foreach ($arr['operating'] as $k=>$v)
    {
      $kode = substr($k,0,3);
      $n++;
      if ($n == 1) //pertamax
      {
        $tpl->assignDynamic('row',array(
          'ROW' => str_replace('{VAL}',$this->format_money($base,($net_income * -1)),str_replace('{TITLE}','NET INCOME',$row2)),
        ));
        $tpl->parseConcatDynamic('row');
        $tot_bamount += ($net_income * -1);
      }

      $tpl->assignDynamic('row',array(
        'ROW' => str_replace('{VAL}',$this->format_money($base,(($v['totdebg']-$v['totcreg']) * -1)),str_replace('{TITLE}',str_replace('SUBTOTAL ','',$v['coaname']),$row2)),
      ));
      $tpl->parseConcatDynamic('row');
      $tot_bamount += (($v['totdebg']-$v['totcreg']) * -1);
    }

    //subtotal operating
    $tpl->assignDynamic('row',array(
      'ROW' => str_replace('{VAL}',$this->format_money($base,$tot_bamount),str_replace('{TITLE}','NET CASH PROVIDED BY OPERATING ACTIVITIES',$row1)),
    ));
    $tpl->parseConcatDynamic('row');

    $tot_bamount = $nn = 0;
    //invest
    $tpl->assignDynamic('row',array(
      'ROW' => str_replace('{VAL}','',str_replace('{TITLE}','CASH FLOWS FROM INVESTING ACTIVITIES',$row0)),
    ));
    $tpl->parseConcatDynamic('row');

    foreach ($arr['invest'] as $k=>$v)
    {
      $kode = substr($k,0,3);
      $n++;

      $tpl->assignDynamic('row',array(
        'ROW' => str_replace('{VAL}',$this->format_money($base,(($v['totdebg']-$v['totcreg']) * -1)),str_replace('{TITLE}',str_replace('SUBTOTAL ','',$v['coaname']),$row2)),
      ));
      $tpl->parseConcatDynamic('row');
      $tot_bamount += (($v['totdebg']-$v['totcreg']) * -1);
    }

    //subtotal invest
    $tpl->assignDynamic('row',array(
      'ROW' => str_replace('{VAL}',$this->format_money($base,$tot_bamount),str_replace('{TITLE}','NET CASH USED BY INVESTING ACTIVITIES',$row1)),
    ));
    $tpl->parseConcatDynamic('row');

    $tot_bamount = $nn = 0;
    //finance
    $tpl->assignDynamic('row',array(
      'ROW' => str_replace('{VAL}','',str_replace('{TITLE}','CASH FLOWS FROM FINANCING ACTIVITIES',$row0)),
    ));
    $tpl->parseConcatDynamic('row');

    foreach ($arr['finance'] as $k=>$v)
    {
      $kode = substr($k,0,3);
      $n++;

      $tpl->assignDynamic('row',array(
        'ROW' => str_replace('{VAL}',$this->format_money($base,(($v['totdebg']-$v['totcreg']) * -1)),str_replace('{TITLE}',str_replace('SUBTOTAL ','',$v['coaname']),$row2)),
      ));
      $tpl->parseConcatDynamic('row');
      $tot_bamount += (($v['totdebg']-$v['totcreg']) * -1);
    }

    //subtotal finance
    $tpl->assignDynamic('row',array(
      'ROW' => str_replace('{VAL}',$this->format_money($base,$tot_bamount),str_replace('{TITLE}','NET CASH PROVIDED BY FINANCING ACTIVITIES',$row1)),
    ));
    $tpl->parseConcatDynamic('row');



    $tpl->Assign(array(
      'FROM' 		=> $ryear,
      'UNTIL' 	=> $rmonth,
			'INDEC'		=>	$this->format_money($base,$cashval['totdebg'] - $cashval['totcreg']),
			'CBEGIN'	=>	$this->format_money($base,$cashval['bbg']),
			'CEND'		=>	$this->format_money($base,$cashval['ebg']),
    ));

    if ($this->get_var('xls')=='yes')
    {
      $tpl->echoParsedPage();exit;
    }

    $this->tpl =& $tpl;
  }/*}}}*/

  //===============================

  function sub_report_billing_sensus($base)/*{{{*/
  {
    #$base->db->debug = true;
  		$bill_type = $this->get_var('bill_type', 'ALL');
  		$is_excel = $this->get_var('is_excel');
  			

  		if ($is_excel == 1)
  		{
  		  header('content-type: application/vnd.ms-excel');
  		  header('Content-Disposition: attachment; filename=bill_sensus_by_billheader'.xls);
  		  $tpl=$base->_get_tpl('report_inpatient_finance_excel.html');
  		  	
  		  $filename 	= $base->kcfg['basedir']."/images/style.css";
  		  $fd 				= fopen ($filename, "r");
  		  $css 				= fread ($fd, filesize ($filename));
  		  fclose ($fd);
  		  	
  		  $tpl->assign('STYLE.CSS'	, $css);
  		}
  		else
  		{
  		  $tpl=$base->_get_tpl('report_inpatient_finance.html');
  		}
  		$this->info_rs($base, $tpl);
  		$tpl->defineDynamicBlock('row');
  		$dp = new dateparse;
  		$dt = $this->fill_date_options($base,$tpl);

  			
  		$sql = "SELECT a.regpid,a.no_reg,a.pid,format_rm(a.pid) AS mrn,
              	hc.class_name ,d.name_real ,a.reg_date,a.discharge_date ,
              	c.create_time AS born_date ,a.doctor_id,get_doctor_name(a.doctor_id) AS doctor ,
              	c.total_discount+c.total_amount as total_bill ,
              	c.bill_type || '-' || c.bill_no as bill_no,
              	(select min(x.name_formal) as department from department x, doctor_dept y, emp z where y.did = x.did 
              	 and a.doctor_id=z.pid and z.empid=y.empid group by y.empid) as spec,
              	 (select sum(x.amount) from bill_patient_row x where x.bphid=4 and x.bpid = c.bpid) as lab_amount, 
              	 (select sum(x.amount) from bill_patient_row x where x.bphid=5 and x.bpid = c.bpid) as rad_amount,
              	 (select count(x.amount) from bill_patient_row x where x.bphid=4 and x.bpid = c.bpid) as lab_vol, 
              	 (select count(x.amount) from bill_patient_row x where x.bphid=5 and x.bpid = c.bpid) as rad_vol,
              	 (select x.name_short from department x where x.did = a.current_dept_nr) as department
              FROM regpatient a
	              INNER JOIN bill_patient c on a.regpid=c.regpid
	              INNER JOIN person d on d.pid=a.pid
	              LEFT JOIN hotel_bed hb on a.current_bed_nr = hb.hbid
	              LEFT JOIN hotel_room hr on hb.hrid=hr.hrid
	              LEFT JOIN hotel_class hc on hr.hcid=hc.hcid
	           WHERE 
              	DATE(c.bill_date) BETWEEN '".$dt['start']."' and '".$dt['end']."'";

  		$select1='';$select2='';$select3='';
  		 
  		if ($bill_type == 'OP')
  		{
  		  $sql .= " AND is_inpatient = 'f' ";
  		  $select1='';$select2='';$select3='SELECTED';
  		}
  		 
  		if ($bill_type == 'IP')
  		{
  		  $sql .= " AND is_inpatient = 't' ";
  		  $select1='';$select2='SELECTED';$select3='';
  		}
  		 
  		$sql .= " ORDER BY c.create_time";
  			

  		$rs = $base->dbQuery($sql);
  		//echo $sql;

  		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
  		else {
  		  $vtotal = 0;
  		  $i = 1;
  		  while(!$rs->EOF)
  		  {

  		    $date = explode(' ', $rs->fields['reg_date']);
  		    $time_x = explode(':', $date[1]);
  		    $time = $time_x[0].':'.$time_x[1];
  		    $adm_date = $dp->dbtstamp2string($date[0]);

  		    $date = explode(' ', $rs->fields['discharge_date']);
  		    $time_x = explode(':', $date[1]);
  		    $time = $time_x[0].':'.$time_x[1];
  		    $discharge_date = $dp->dbtstamp2string($date[0]);

  		    $date = explode(' ', $rs->fields['born_date']);
  		    $time_x = explode(':', $date[1]);
  		    $time = $time_x[0].':'.$time_x[1];
  		    $born_date = $dp->dbtstamp2string($date[0]);


  		    //definisi treatment
  		    $vtreatment='';

  		    $sql_treatment = "select b.tdkname from patient_tindakan a, poly_tdk_list b
				                  where a.ptiid=b.ptiid and a.regpid=". $rs->fields['regpid'] .
				                  "group by b.tdkname" ;

  		    $rs_treatment = $base->dbQuery($sql_treatment);
  		    //echo $sql_treatment;



  		    while(!$rs_treatment->EOF)
  		    {
  		      $vtreatment.= $rs_treatment->fields['tdkname'] . '; ';
  		      $rs_treatment->moveNext();
  		    }

  		    //echo 'doc-id' . $rs->fields['doctor_id'] . 'spec' . $rs->fields['spec'];


  		    	
  		    $tpl->assignDynamic('row', array(
					'NO'							=>	$i++,
					'MRNUMBER'				=>	$rs->fields['mrn'],
					'NAME_REAL'				=>	'-' . $rs->fields['name_real'],
					'ADM DATE'				=>	$adm_date,	
					'DISCHARGE DATE'	=>	$discharge_date,
					'DOCTOR'					=>  $rs->fields['doctor'],
					'VSPEC'						=>  ($rs->fields['spec']=='') ? $rs->fields['department'] : $rs->fields['spec'],
					'NO REGISTRASI'		=>  $rs->fields['no_reg'],
					'NO_BILL'					=>  $rs->fields['bill_no'],
					'VTREATMENT'			=> 	$vtreatment,
					'VLAB_AMT'				=> 	($is_excel == 1) ? $rs->fields['lab_amount'] : $this->format_money($base,$rs->fields['lab_amount']),
					'VRAD_AMT'				=> 	($is_excel == 1) ? $rs->fields['rad_amount'] : $this->format_money($base,$rs->fields['rad_amount']),
					'VLAB_VOL'				=> 	$rs->fields['lab_vol'],
					'VRAD_VOL'				=> 	$rs->fields['rad_vol'],
					'BILL_MOM'				=> ($is_excel == 1) ? $rs->fields['total_bill'] : $this->format_money($base,$rs->fields['total_bill']),
					'CLASS'						=> $rs->fields['class_name'],
  		    ));

  		    $tpl->parseConcatDynamic('row');
  		    $rs->moveNext();
  		  }
  		}

  		$tpl->assign(array(
			'UNBILL REPORT'	=>	$base->getLang('UNBILL REPORT'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'WARD'			=>	$base->getLang('Info Ruang Inap'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SELECT1'			  => 	$select1,
			'SELECT2'			  => 	$select2,
			'SELECT3'			  => 	$select3,
		  'TIPE'			=>	$tipe,
  		));

  		$this->tpl=$tpl;
  }/*}}}*/

  //===============================

  function sub_report_pregnacy2($base)/*{{{*/
  {
    #$base->db->debug = true;
  		$is_inp = $this->get_var('is_inp', 't');
  		$is_excel = $this->get_var('is_excel');
  		if ($is_excel == 1)
  		{
  		  header('content-type: application/vnd.ms-excel');
  		  header('Content-Disposition: attachment; filename=report_pregnacy_patient_'.xls);
  		  $tpl=$base->_get_tpl('report_pregnacy_excel.html');
  		  	
  		  $filename 	= $base->kcfg['basedir']."/images/style.css";
  		  $fd 		= fopen ($filename, "r");
  		  $css 		= fread ($fd, filesize ($filename));
  		  fclose ($fd);
  		  	
  		  $tpl->assign('STYLE.CSS'	, $css);
  		}
  		else
  		{
  		  $tpl=$base->_get_tpl('report_pregnacy.html');
  		}
  		$this->info_rs($base, $tpl);
  		$tpl->defineDynamicBlock('row');
  		$dp = new dateparse;
  		$dt = $this->fill_date_options($base,$tpl);


  		$sql = "SELECT a.regpid,a.no_reg,a.pid,format_rm(a.pid) AS mrn,
              hc.class_name ,d.name_real ,a.reg_date,a.discharge_date ,
              c.create_time AS born_date ,c.doctor_id ,
              get_doctor_name(c.doctor_id) AS doctor ,
              format_rm(b.childpid) AS mrn_baby ,
              e.name_real as name_real_baby ,
              c.description,
              (select sum(x.total_discount+x.total_amount)
              from bill_patient x where x.regpid = a.regpid group by x.regpid) as bill_mom ,
              (select sum(x.total_discount+x.total_amount) from bill_patient x where
              x.regpid = b.child_regpid group by x.regpid) as bill_child ,
              (select max(x.bill_type || '-' || x.bill_no) as bill_no from bill_patient x
              where x.regpid = a.regpid group by x.regpid) as bill_mom_no ,
              (select max(x.bill_type || '-' || x.bill_no) as bill_no from bill_patient x
              where x.regpid = b.child_regpid group by x.regpid) as bill_child_no,
              (select sum(y.credit) as CN  from cashbank_inout x, cashbank_inoutdetail y
where x.cbiid = y.cbiid and x.cbitype = 5
AND x.ref_id in (select min(z.bpid) from bill_patient z where z.regpid = a.regpid group by z.regpid))
 as CNMOM,
							(select sum(y.credit) as CN  from cashbank_inout x, cashbank_inoutdetail y
where x.cbiid = y.cbiid and x.cbitype = 5
AND x.ref_id in (select min(z.bpid) from bill_patient z where z.regpid = b.child_regpid group by z.regpid))
 as CNCHILD
              FROM regpatient a, mom_child b, bill_patient_row c, person d, person e, hotel_room hr,
              hotel_class hc, hotel_bed hb WHERE a.regpid=b.regpid
              AND a.regpid=c.regpid
              AND upper(c.description) like '%PARTUS%'
              AND upper(c.description) NOT like '%,%'
              AND c.note is null
              AND d.pid=a.pid
              AND e.pid=b.childpid
              AND DATE(a.reg_date) BETWEEN '".$dt['start']."' and '".$dt['end']."'
              AND a.current_bed_nr = hb.hbid
              AND hb.hrid=hr.hrid AND hr.hcid=hc.hcid
              order by c.create_time";		

  		$rs = $base->dbQuery($sql);
  		//echo $sql;

  		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
  		else {
  		  $vtotal = 0;
  		  $i = 1;
  		  while(!$rs->EOF)
  		  {

  		    $date = explode(' ', $rs->fields['reg_date']);
  		    $time_x = explode(':', $date[1]);
  		    $time = $time_x[0].':'.$time_x[1];
  		    $adm_date = $dp->dbtstamp2string($date[0]);

  		    $date = explode(' ', $rs->fields['discharge_date']);
  		    $time_x = explode(':', $date[1]);
  		    $time = $time_x[0].':'.$time_x[1];
  		    $discharge_date = $dp->dbtstamp2string($date[0]);

  		    $date = explode(' ', $rs->fields['born_date']);
  		    $time_x = explode(':', $date[1]);
  		    $time = $time_x[0].':'.$time_x[1];
  		    $born_date = $dp->dbtstamp2string($date[0]);

  		    	
  		    $tpl->assignDynamic('row', array(
					'NO'			=>	$i++,
					'MRNUMBER'			=>	$rs->fields['mrn'],
					'NAME_REAL'			=>	'-' . $rs->fields['name_real'],
					'MRNUMBER1'			=>	$rs->fields['mrn_baby'],
					'NAME_REAL1'			=>	'-' . $rs->fields['name_real_baby'],
					'ADM DATE'		=>	$adm_date,	
					'DISCHARGE DATE'	=>	$discharge_date,
					'BORN DATE'			=>	$born_date,
					'DOCTOR'			=>  $rs->fields['doctor'],
					'NO REGISTRASI'			=>  $rs->fields['no_reg'],
					'VTREATMENT'		=> $rs->fields['description'],
					'BILL_MOM'		=> ($is_excel == 1) ? $rs->fields['bill_mom'] : $this->format_money($base,$rs->fields['bill_mom']),
					'BILL_CHILD'		=> ($is_excel == 1) ? $rs->fields['bill_child'] : $this->format_money($base,$rs->fields['bill_child']),
					'CN_MOM'		=> ($is_excel == 1) ? $rs->fields['cnmom'] : $this->format_money($base,$rs->fields['cnmom']),
					'CN_CHILD'		=> ($is_excel == 1) ? $rs->fields['cnchild'] : $this->format_money($base,$rs->fields['cnchild']),
					'CLASS'		=> $rs->fields['class_name'],
  		    ));

  		    $tpl->parseConcatDynamic('row');
  		    $rs->moveNext();
  		  }
  		}


  		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_pregnacy&cmd=report_pregnacy2&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';

  		$tpl->assign(array(
			'UNBILL REPORT'	=>	$base->getLang('UNBILL REPORT'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'WARD'			=>	$base->getLang('Info Ruang Inap'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'			=>	$tipe,
  		));

  		$this->tpl=$tpl;
  }/*}}}*/

  //===============================


  function sub_report_inpatient_sensus($base)/*{{{*/
  {
    #$base->db->debug = true;
  		$bill_type = $this->get_var('bill_type', 'ALL');
  		$is_excel = $this->get_var('is_excel');
  			

  		if ($is_excel == 1)
  		{
  		  header('content-type: application/vnd.ms-excel');
  		  header('Content-Disposition: attachment; filename=inpatient_sensus_finance'.xls);
  		  $tpl=$base->_get_tpl('report_inpatient_sensus_finance_excel.html');
  		  	
  		  $filename 	= $base->kcfg['basedir']."/images/style.css";
  		  $fd 				= fopen ($filename, "r");
  		  $css 				= fread ($fd, filesize ($filename));
  		  fclose ($fd);
  		  	
  		  $tpl->assign('STYLE.CSS'	, $css);
  		}
  		else
  		{
  		  $tpl=$base->_get_tpl('report_inpatient_sensus_finance.html');
  		}
  		$this->info_rs($base, $tpl);
  		$tpl->defineDynamicBlock('row');
  		$dp = new dateparse;
  		$dt = $this->fill_date_options($base,$tpl);

  			
  		$sql = "SELECT	regpid,no_reg,mrn,class_name,name_real,reg_date,discharge_date,
              	doctor,sum(total_bill) as total_bill ,spec, department,guarantor, room_no	          
            FROM (
		        SELECT a.regpid,a.no_reg,a.pid AS mrn,
              	hc.class_name ,d.name_real ,a.reg_date,a.discharge_date ,
              	c.create_time AS born_date ,a.doctor_id,get_doctor_name(a.doctor_id) AS doctor ,
              	c.total_discount+c.total_amount as total_bill ,
              	(select min(x.name_formal) as department from department x, doctor_dept y, emp z where y.did = x.did 
              	 and a.doctor_id=z.pid and z.empid=y.empid group by y.empid) as spec,
              	 (select x.name_short from department x where x.did = a.current_dept_nr) as department,
              	 ins.ifirm_name as guarantor, hr.room_prefix as room_no
              FROM regpatient a
	              LEFT JOIN bill_patient c on a.regpid=c.regpid
	              INNER JOIN person d on d.pid=a.pid
	              LEFT JOIN hotel_bed hb on a.current_bed_nr = hb.hbid
	              LEFT JOIN hotel_room hr on hb.hrid=hr.hrid
	              LEFT JOIN hotel_class hc on hr.hcid=hc.hcid
	              LEFT JOIN insurance_firm ins on ins.ifirm_id = a.ifirm_id
	           WHERE 
              	DATE(a.reg_date) BETWEEN '".$dt['start']."' and '".$dt['end']."' ";


  		$select1='';$select2='';$select3='';
  		 
  		if ($bill_type == 'OP')
  		{
  		  $sql .= " AND is_inpatient = 'f' ";
  		  $select1='';$select2='';$select3='SELECTED';
  		}
  		 
  		if ($bill_type == 'IP')
  		{
  		  $sql .= " AND is_inpatient = 't' ";
  		  $select1='';$select2='SELECTED';$select3='';
  		}

  		 
  		$sql .= ") as qy
             GROUP BY regpid,no_reg,mrn,class_name,name_real,reg_date,discharge_date,
              	doctor,spec, department,guarantor, room_no	";
  		 
  		$sql .= " ORDER BY regpid";



  		$rs = $base->dbQuery($sql);

  		//echo 'bisa';

  		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
  		else {
  		  $vtotal = 0;
  		  $i = 1;
  		  while(!$rs->EOF)
  		  {

  		    $date = explode(' ', $rs->fields['reg_date']);
  		    $time_x = explode(':', $date[1]);
  		    $time = $time_x[0].':'.$time_x[1];
  		    $adm_date = $dp->dbtstamp2string($date[0]);

  		    $date = explode(' ', $rs->fields['discharge_date']);
  		    $time_x = explode(':', $date[1]);
  		    $time = $time_x[0].':'.$time_x[1];
  		    $discharge_date = $dp->dbtstamp2string($date[0]);

  		    $date = explode(' ', $rs->fields['born_date']);
  		    $time_x = explode(':', $date[1]);
  		    $time = $time_x[0].':'.$time_x[1];
  		    $born_date = $dp->dbtstamp2string($date[0]);


  		    //definisi treatment
  		    $vtreatment='';

  		    //original
  		    $sql_treatment = "select b.tdkname from patient_tindakan a, poly_tdk_list b
				                  where a.ptiid=b.ptiid and a.regpid=". $rs->fields['regpid'] .
				                  "group by b.tdkname" ;

  		    $sql_treatment = "select a.description from bill_patient_row a
				                  where a.regpid=". $rs->fields['regpid'] .
				                  " and a.bphid in (3,10,11,14,21,23,25) group by a.description" ;                  

  		    //echo $sql_treatment;

  		    $rs_treatment = $base->dbQuery($sql_treatment);




  		    while(!$rs_treatment->EOF)
  		    {
  		      $vtreatment.= $rs_treatment->fields['description'] . '; ';
  		      $rs_treatment->moveNext();
  		    }

  		    //echo 'doc-id' . $rs->fields['doctor_id'] . 'spec' . $rs->fields['spec'];

  		    /*
  		     <td align="center" valign="top">{NO}</td>
  		     <td align="center" valign="top">{NO REGISTRASI}</td>
  		     <td align="center" valign="top">{NO_BILL}</td>
  		     <td align="center" valign="top">{CLASS}</td>
  		     <td align="center" valign="top">{MRNUMBER}</td>
  		     <td valign="top">{NAME_REAL}</td>
  		     <td align="center" valign="top">{ADM DATE}</td>
  		     <td align="center" valign="top">{DISCHARGE DATE}</td>
  		     <td align="center" valign="top">{BILL_MOM}</td>
  		     <td align="left" valign="top">{VROOM}</td>
  		     <td align="left" valign="top">{DOCTOR}</td>
  		     <td align="left" valign="top">{VSPEC}</td>
  		     <td align="left" valign="top">{VTREATMENT}</td>
  		     <td align="center" valign="top">{VGUARANTOR}</td>
         */
  		    	
  		    $tpl->assignDynamic('row', array(
					'NO'							=>	$i++,
					'MRNUMBER'				=>	$rs->fields['mrn'],
					'NAME_REAL'				=>	$rs->fields['name_real'],
					'ADM DATE'				=>	$adm_date,	
					'DISCHARGE DATE'	=>	$discharge_date,
					'DOCTOR'					=>  $rs->fields['doctor'],
					'VSPEC'						=>  ($rs->fields['spec']=='') ? $rs->fields['department'] : $rs->fields['spec'],
					'NO REGISTRASI'		=>  $rs->fields['no_reg'],
					'NO_BILL'					=>  $rs->fields['bill_no'],
					'VTREATMENT'			=> 	$vtreatment,
					'VLAB_AMT'				=> 	($is_excel == 1) ? $rs->fields['lab_amount'] : $this->format_money($base,$rs->fields['lab_amount']),
					'VRAD_AMT'				=> 	($is_excel == 1) ? $rs->fields['rad_amount'] : $this->format_money($base,$rs->fields['rad_amount']),
					'VLAB_VOL'				=> 	$rs->fields['lab_vol'],
					'VRAD_VOL'				=> 	$rs->fields['rad_vol'],
					'BILL_MOM'				=> ($is_excel == 1) ? $rs->fields['total_bill'] : $this->format_money($base,$rs->fields['total_bill']),
					'CLASS'						=> $rs->fields['class_name'],
					'VROOM'						=> $rs->fields['room_no'],
					'VGUARANTOR'			=> $rs->fields['guarantor'],
  		    ));

  		    $tpl->parseConcatDynamic('row');
  		    $rs->moveNext();
  		  }
  		}

  		$tpl->assign(array(
			'UNBILL REPORT'	=>	$base->getLang('UNBILL REPORT'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'WARD'			=>	$base->getLang('Info Ruang Inap'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SELECT1'			  => 	$select1,
			'SELECT2'			  => 	$select2,
			'SELECT3'			  => 	$select3,
		  'TIPE'			=>	$tipe,
  		));

  		$this->tpl=$tpl;
  }/*}}}*/

  //===============================
  
  //====================================
    /*
    * sub_report_rekap_pembayaran
    * untuk inputan honor dokter setiap bulan,untuk inputan pendapatan setiap bulan,untuk dasar pembayaran PPN setiap bulan,untuk rekap pembayaran asuransi per dokter per pasien per penjamin
    * author @icep mulyana [icep@terakorp.com , icepmulyana@gmail.com]
    */
    function sub_report_rekap_pembayaran($base)/*{{{*/
    {
        //if($_SESSION['userdata']->pid == 1) $base->db->debug = true; 
        $dp = new dateparse;
        $tpl = $base->_get_tpl('accounting_report_rekap_pembayaran.html'); 
        $is_excel   = $this->get_var('is_excel');
        $ifirm_id   = $this->get_var('ifirm_id','');
        $jepas 		= $this->get_var('jenis','semua');
        $is_inp     = $this->get_var('is_inp','');
        $start      = $this->get_var('tgl1',date('d-m-Y'));
        $end        = $this->get_var('tgl2',date('d-m-Y'));
        $doc_id     = $this->get_var('doc_id');
        $srcnama    = $this->get_var('srcnama');
        $notag      = $this->get_var('srcnotag');
        
        if($is_excel==1){
            $tpl = $base->_get_tpl('accounting_report_rekap_pembayaran_excel.html');	
    		header('content-type: application/vnd.ms-excel');
    		header('Content-Disposition: attachment; filename=report_rekap_pembayaran.xls');
        }else{
            $tpl = $base->_get_tpl('accounting_report_rekap_pembayaran.html');     
        }
        $tpl->defineDynamicBlock('row');
        
        //PENJAMIN
        $sqltp      = "(SELECT 'ALL' AS ifirm_nama, -1 AS ifirm_id) UNION ALL (SELECT ifirm_name,ifirm_id FROM insurance_firm 
                WHERE is_valid IS TRUE AND status_aktif IS TRUE AND status_kontrak IS TRUE ORDER BY ifirm_name)";
        $rstp       = $base->db->query($sqltp);
        $tampil_penjamin    = $rstp->getmenu2('ifirm_id',$ifirm_id,false,false,0,'class="textbox" id="ifirm_id" ');
        
        //DOKTER
        $sql = "(SELECT 'ALL',NULL) UNION ALL (SELECT a.nama,a.pid FROM list_dokter a)";
		$rs  = $base->dbQuery($sql);
		$cb_doc = $rs->GetMenu2('doc_id',$doc_id,false,false,0, '');
        
        //STATIC
        $tpl->assign(array(
            'JUDUL'     => $base->getlang('LAPORAN REKAP PEMBAYARAN PASIEN'),
            'PERIODE'   => $base->getlang('Periode Registrasi'),
            'SAMPAI'   => $base->getlang('Sampai'),
            'DOKTER'    => $base->getlang('Dokter Praktek'),
            'JEPAS'     => $base->getlang('Jenis Pasien'),
            'Semua'     => $base->getlang('Semua'),
            'Umum'      => $base->getlang('Umum'),
            'Jaminan'   => $base->getlang('Jaminan'),
            'NAMA_PENJAMIN'   => $base->getlang('Nama Penjamin'),
            'PERAWATAN' => $base->getlang('Jenis Perawatan'),
            'Inap'      => $base->getlang('Rawat Inap'),
            'Jalan'     => $base->getlang('Rawat Jalan'),
            'Jalin'     => $base->getlang('Jalin'),
            'TAMPIL'    => $base->getlang('Tampil'),
            'SAVE_EXCEL'=> $base->getlang('Save To Excel'),
            'TSRC'      => $base->getlang('Nama / No. RM Pasien'),
            'NO'        => $base->getlang('No.'),
            'NOTAG'     => $base->getlang('No. Tagihan'),
            'PASIEN'    => $base->getlang('Nama Pasien'),
            'NORM'      => $base->getlang('No. RM'),
            'NOREG'     => $base->getlang('No. Reg'),
            'TGLREG'    => $base->getlang('Tgl. Reg'),
            'TGLOUT'    => $base->getlang('Tgl. Keluar'),
            'PENJAMIN'  => $base->getlang('Penjamin'),
            'DOCTORNAME'=> $base->getlang('Nama Dokter'),
            'KET'       => $base->getlang('Keterangan'),
            'KEL'       => $base->getlang('Kelompok'),
            'JENIS'     => $base->getlang('Jenis'),
            'UNIT'      => $base->getlang('Unit'),
            'BIAYA'     => $base->getlang('Biaya (Rp)'),
            'VDOKTER'   => $cb_doc,
            'VT_JAMIN'  => ($jepas == 'jaminan') ? $tampil_penjamin : '',
            'TAMPIL_PENJAMIN'   => $tampil_penjamin,
            'CHKALL'    => ($jepas == 'semua')?'checked="checked"':'',
            'CHKUMUM'   => ($jepas == 'umum')?'checked="checked"':'',
            'CHKPENJAMIN'=> ($jepas == 'jaminan')?'checked="checked"':'',
            'CHKIN'     => ($is_inp == 't')?'checked="checked"':'',
            'CHKOUT'    => ($is_inp == 'f')?'checked="checked"':'',
            'CHKIO'     => ($is_inp == '')?'checked="checked"':'',
            'tgl1'      => $start,
            'tgl2'      => $end,  
            'VSRCNAMA'  => $srcnama,
            'VSRCNOTAG' => $notag,         
        ));
        
        $sqladdnya = "";
        if($is_inp != '')
			$sqladdnya .= " AND c.is_inpatient='".$is_inp."'";
        if($jepas == 'semua')
            $sqladdnya .= " ";
        if($jepas == 'umum')
            $sqladdnya .= " AND c.ifirm_id IS NULL";
        if($jepas == 'jaminan' && $ifirm_id !='')	{	
			if($ifirm_id==-1)
				$sqladdnya .= " AND c.ifirm_id IS NOT NULL";
			else
				$sqladdnya .= " AND c.ifirm_id='".$ifirm_id."' ";
		}
        if($doc_id!='')
            $sqladdnya .= " AND a.doctor_id='".$doc_id."' ";
        
        // cari nama atau no RM (hilangkan angka '9000'-nya))
        $mypid = preg_replace("/\D/","",$srcnama);
		$chars = preg_split('/[9000]/', $mypid, -1, PREG_SPLIT_NO_EMPTY);
        $addSQL = "";
		if($srcnama!='')
		{
			if (!empty($mypid)){
			     $sqladdnya .= " AND c.pid = $mypid ";
			}else{
			     $sqladdnya .= " AND ( LOWER(d.name_real) LIKE '%".strtolower($srcnama)."%' OR LOWER(c.nama_bebas) LIKE '%".strtolower($srcnama)."%' )";
			}
            
		}
       
        $sql    = "SELECT date(c.reg_date) AS tgl_reg,b.bpid, b.bill_type || '-' || b.bill_no AS notag,
                    	(CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END) AS pasien,
                        (CASE WHEN c.is_inpatient ='t' THEN 'Rawat Inap' ELSE 'Rawat Jalan' END) AS perawatan,
                        (CASE WHEN a.doctor_id='0' OR a.doctor_id ISNULL THEN '-' ELSE g.name_real END) AS doctor,
                    	c.pid,format_rm(c.pid)as no_rm,c.no_reg,date(c.discharge_date) AS tgl_out,
                        f.ifirm_name AS penjamin,a.bphid, e.hdrname AS kel,a.description AS jenis,a.numcount::integer AS unit,(a.amount+a.potongan) AS biaya
                    FROM bill_patient_row a
                    	JOIN bill_patient b ON (a.bpid=b.bpid)
                        JOIN regpatient c ON (a.regpid=c.regpid)
                        LEFT JOIN person d ON (c.pid=d.pid)
                        JOIN bill_patient_header  e ON (a.bphid=e.bphid)
                        LEFT JOIN insurance_firm f ON (c.ifirm_id=f.ifirm_id)
                        LEFT JOIN person g ON (a.doctor_id=g.pid)
                    WHERE date(c.reg_date) >= '".$start."' AND date(c.reg_date) <= '".$end."'
                        $sqladdnya
                    ORDER BY date(c.reg_date),b.bpid,e.hdrname";
        //if($_SESSION['userdata']->pid == 1) echo '<pre>'.$sql.'</pre>';
        //$rs     = $base->dbquery($sql);
        
        if($is_excel =='1')
		{
			$rs = $base->dbQuery($sql);
		}
		else
		{    
            $rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
	
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
            foreach($this->P as $k => $v)
			{
				if($k!='row') $add_link .= "&".$k."=".$v;
			}
			//$link = $add_link."&".$add_link_dr_peminta."&".$add_link_ahli_rad;
            $link = $add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link;
			$l= "";
			$links = $p->getlinks("all","on");

			if($count_row > 15)
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
        }
        if($rs->EOF){
            $tpl->assign('row','<tr><td colspan="13" align="center">No Data</td></tr>');
            $tpl->assign('PREVNEXT','');
        }
        //DYNAMIC
        while(!$rs->EOF){
            $tpl->assignDynamic('row',array(
                'VNOTAG'    => $this->get_patient_bill_no($base, $rs->fields['bpid']),
                'VPASIEN'   => $rs->fields['pasien'],
                'VNORM'     => $this->get_medical_record_id($rs->fields['pid']),
                'VNOREG'    => $rs->fields['no_reg'],
                'VTGLREG'   => $dp->isodate2stringina($rs->fields['tgl_reg']),
                'VTGLOUT'   => $dp->isodate2stringina($rs->fields['tgl_out']),
                'VPERAWATAN'=> $rs->fields['perawatan'],
                'VPENJAMIN' => $rs->fields['penjamin'],
                'VDOCTORNAME'=> $rs->fields['doctor'],
                'VKEL'      => $rs->fields['kel'],
                'VJENIS'    => $rs->fields['jenis'],
                'VUNIT'     => $rs->fields['unit'],
                'VBIAYA'    => ($is_excel==1)? $rs->fields['biaya'] : str_replace('Rp. ','',$this->format_money($base,$rs->fields['biaya'])),
            ));
            $tpl->parseConcatDynamic('row');
			$rs->movenext();
        }
        $this->tpl = $tpl;
    }/*}}}*/
    //====================================
    
    
    //====================================
    /*
    * sub_report_deposit_pasien
    * untuk rekap deposit pasien setiap bulan,untuk rekap semua piutang
    * author @icep mulyana [icep@terakorp.com , icepmulyana@gmail.com]
    */
    function sub_report_deposit_pasien($base)/*{{{*/
    {
        //if($_SESSION['userdata']->pid == 1) $base->db->debug = true; 
        $dp = new dateparse;
        $is_excel=$this->get_var('is_excel');
        $ifirm_id   = $this->get_var('ifirm_id','');
        $jenis 		= $this->get_var('jenis','all');
        $is_inp     = $this->get_var('is_inp','');
        $start      = $this->get_var('tgl1',date('d-m-Y'));
        $end        = $this->get_var('tgl2',date('d-m-Y'));
        $srcnama     = $this->get_var('srcnama','');
	    
        if($is_excel==1){
            $tpl = $base->_get_tpl('accounting_report_deposit_patient_excel.html');	
    		header('content-type: application/vnd.ms-excel');
    		header('Content-Disposition: attachment; filename=report_rekap_pembayaran.xls');
        }else{
            $tpl = $base->_get_tpl('accounting_report_deposit_patient.html');     
        }
        $tpl->defineDynamicBlock('row');
        
        //PENJAMIN
        $sqltp      = "(SELECT 'ALL' AS ifirm_nama, -1 AS ifirm_id) UNION ALL (SELECT ifirm_name,ifirm_id FROM insurance_firm 
                WHERE is_valid IS TRUE AND status_aktif IS TRUE AND status_kontrak IS TRUE ORDER BY ifirm_name)";
        $rstp       = $base->db->query($sqltp);
        $tampil_penjamin    = $rstp->getmenu2('ifirm_id',$ifirm_id,false,false,0,'class="textbox" id="ifirm_id" ');
        
        //DOKTER
        $sql = "(SELECT 'ALL',NULL) UNION ALL (SELECT a.nama,a.pid FROM list_dokter a)";
		$rs  = $base->dbQuery($sql);
		$cb_doc = $rs->GetMenu2('doc_id',$doc_id,false,false,0, '');
        
        //STATIC
        $tpl->assign(array(
            'JUDUL'     => $base->getlang('LAPORAN DEPOSIT PASIEN'),
            'PERIODE'   => $base->getlang('Periode Registrasi'),
            'SAMPAI'   => $base->getlang('Sampai'),
            'JEPAS'     => $base->getlang('Jenis Pasien'),
            'Semua'     => $base->getlang('Semua'),
            'Umum'      => $base->getlang('Umum'),
            'Jaminan'   => $base->getlang('Jaminan'),
            'NAMA_PENJAMIN'   => $base->getlang('Nama Penjamin'),
            'PERAWATAN' => $base->getlang('Jenis Perawatan'),
            'Inap'      => $base->getlang('Rawat Inap'),
            'Jalan'     => $base->getlang('Rawat Jalan'),
            'Jalin'     => $base->getlang('Jalin'),
            'TAMPIL'    => $base->getlang('Tampil'),
            'SAVE_EXCEL'=> $base->getlang('Save To Excel'),
            'TSRC'      => $base->getlang('Nama / No. RM Pasien'),
            'NO'        => $base->getlang('No.'),
            'NOTAG'     => $base->getlang('No. Tagihan'),
            'PASIEN'    => $base->getlang('Nama Pasien'),
            'NORM'      => $base->getlang('No. RM'),
            'NOREG'     => $base->getlang('No. Reg'),
            'TGLREG'    => $base->getlang('Tgl. Reg'),
            'TGLOUT'    => $base->getlang('Tgl. Keluar'),
            'TOTTAGIHAN'=> $base->getlang('Total Tagihan'),
            'PEMBAYARAN'=> $base->getlang('Pembayaran'),
            'DP'        => $base->getlang('DP'),
            'PELUNASAN' => $base->getlang('Pelunasan'),
            'CASH'      => $base->getlang('Tunai'),
            'CC'        => $base->getlang('Kartu Kredit'),
            'DITANGGUNG'=> $base->getlang('Ditanggung Penjamin'),
            'SISA'      => $base->getlang('Sisa yg Harus Dibayar'),
            'PENJAMIN'  => $base->getlang('Penjamin'),
            
            
            'VDOKTER'   => $cb_doc,
            'VT_JAMIN'  => ($jenis == 'jaminan') ? $tampil_penjamin : '',
            'TAMPIL_PENJAMIN'   => $tampil_penjamin,
            'CHKALL'    => ($jenis == 'all')?'checked="checked"':'',
            'CHKUMUM'   => ($jenis == 'umum')?'checked="checked"':'',
            'CHKPENJAMIN'=> ($jenis == 'jaminan')?'checked="checked"':'',
            'CHKIN'     => ($is_inp == 't')?'checked="checked"':'',
            'CHKOUT'    => ($is_inp == 'f')?'checked="checked"':'',
            'CHKIO'     => ($is_inp == '')?'checked="checked"':'',
            'tgl1'      => $start,
            'tgl2'      => $end,  
            'VSRCNAMA'  => $srcnama, 
            'SHOW_PRINT1'=> ($is_excel==1)?'none':'', 
            'SHOW_PRINT2'=> ($is_excel==1)?'none':'',      
        ));
        
        $sqladdnya = "";
        if($is_inp != '')
			$sqladdnya .= " AND c.is_inpatient='".$is_inp."'";
        if($jenis == 'all')
            $sqladdnya .= " ";
        if($jenis == 'umum')
            $sqladdnya .= " AND c.ifirm_id IS NULL";
        if($jenis == 'jaminan' && $ifirm_id !='')	{	
			if($ifirm_id==-1)
				$sqladdnya .= " AND c.ifirm_id IS NOT NULL";
			else
				$sqladdnya .= " AND c.ifirm_id=$ifirm_id ";
		}
        // cari nama atau no RM (hilangkan angka '9000'-nya))
        $mypid = preg_replace("/\D/","",$srcnama);
		$chars = preg_split('/[9000]/', $mypid, -1, PREG_SPLIT_NO_EMPTY);
        $addSQL = "";
		if($srcnama!='')
		{
			if (!empty($mypid)){
			     $sqladdnya .= " AND c.pid = $mypid ";
			}else{
			     $sqladdnya .= " AND (LOWER(d.name_real) LIKE '%".strtolower($srcnama)."%' OR LOWER(c.nama_bebas) LIKE '%".strtolower($srcnama)."%' )";
			}
            
		}
        
        $sql = "SELECT x.*, (x.tot_tagihan-(x.tot_bayar+x.asuransi)) as sisa_tagihan 
                FROM (
                      SELECT date(c.reg_date) AS tgl_reg,a.bpid,date(c.discharge_date) AS tgl_out,
                          (CASE WHEN c.pid=0 THEN max(c.nama_bebas) ELSE max(d.name_real) END) AS pasien,c.pid,c.no_reg,
                          (CASE WHEN c.is_inpatient ='t' THEN 'Rawat Inap' ELSE 'Rawat Jalan' END) AS perawatan, max(e.ifirm_name) AS penjamin,
                          (a.total_amount+a.total_discount) tot_tagihan, 
                          sum(CASE WHEN b.pay_type=5 THEN b.amount ELSE 0 END) AS dp,
                          sum(CASE WHEN b.pay_type=1 THEN b.amount ELSE 0 END) AS cash,
                          sum(CASE WHEN b.pay_type=2 THEN b.amount ELSE 0 END) AS cc,
                          (CASE WHEN c.ins_pay_type=0 THEN a.total_discount ELSE sum(CASE WHEN b.pay_type=3 THEN b.amount ELSE 0 END) END) AS asuransi,
                          sum(CASE WHEN b.pay_type<>3 THEN b.amount ELSE 0 END) AS tot_bayar
                      FROM bill_patient a
                          LEFT JOIN bill_patient_payment b ON (a.bpid=b.bpid)
                          JOIN regpatient c ON (a.regpid=c.regpid)
                          JOIN person d ON (c.pid=d.pid)
                          LEFT JOIN insurance_firm e ON (c.ifirm_id=e.ifirm_id)
                      WHERE date(c.reg_date) >= '".$start."' AND date(c.reg_date) <= '".$end."' 
                            $sqladdnya
                      GROUP BY d.name_real, c.pid, c.no_reg, date(c.reg_date), date(c.discharge_date), 
                              c.is_inpatient, a.total_amount, a.total_discount, c.ins_pay_type, a.bpid, e.ifirm_name
                      ORDER BY date(c.reg_date),a.bpid
                ) x";
        //if($_SESSION['userdata']->pid == 1) 
        //echo '<pre>'.$sql.'</pre>';
        $rs     = $base->dbquery($sql);
        $rss= $base->db->Execute($sql);
    	$count_row= $rss->RecordCount();

		if($is_excel =='1')
		{
			$rs = $base->dbQuery($sql);
		}
		else
		{    
            $rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
	
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
            foreach($this->P as $k => $v)
			{
				if($k!='row') $add_link .= "&".$k."=".$v;
			}
			$link = $add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link;
			$l= "";
			$links = $p->getlinks("all","on");

			if($count_row > 15)
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
        }
        if($rs->EOF){
            $tpl->assign('row','<tr><td colspan="13" align="center">No Data</td></tr>');
            $tpl->assign('PREVNEXT','');
        }
        //DYNAMIC
        while(!$rs->EOF){
            $tpl->assignDynamic('row',array(
                'VNOTAG'    => $this->get_patient_bill_no($base, $rs->fields['bpid']),
                'VPASIEN'   => $rs->fields['pasien'],
                'VNORM'     => $this->get_medical_record_id($rs->fields['pid']),
                'VNOREG'    => $rs->fields['no_reg'],
                'VTGLREG'   => $dp->isodate2stringina($rs->fields['tgl_reg']),
                'VTGLOUT'   => $dp->isodate2stringina($rs->fields['tgl_out']),
                'VPERAWATAN'=> $rs->fields['perawatan'],
                'VPENJAMIN' => $rs->fields['penjamin'],
                'VTOTTAGIHAN'=> ($is_excel==1)? $rs->fields['tot_tagihan'] : str_replace('Rp. ','',$this->format_money($base,$rs->fields['tot_tagihan'])),
                'VDP'       => ($is_excel==1)? $rs->fields['dp'] : str_replace('Rp. ','',$this->format_money($base,$rs->fields['dp'])),
                'VCASH'     => ($is_excel==1)? $rs->fields['cash'] : str_replace('Rp. ','',$this->format_money($base,$rs->fields['cash'])),
                'VCC'       => ($is_excel==1)? $rs->fields['cc'] : str_replace('Rp. ','',$this->format_money($base,$rs->fields['cc'])),
                'VDITANGGUNG'=> ($is_excel==1)? $rs->fields['asuransi'] : str_replace('Rp. ','',$this->format_money($base,$rs->fields['asuransi'])),
                'VSISA'    => ($is_excel==1)? $rs->fields['sisa_tagihan'] : str_replace('Rp. ','',$this->format_money($base,$rs->fields['sisa_tagihan'])),
                
            ));
            $tpl->parseConcatDynamic('row');
			$rs->movenext();
        }
        $this->tpl = $tpl;
    }/*}}}*/
    //====================================   

    function sub_laporan_pajak($base){
    $tpl = $base->_get_tpl('laporan_pajak.html');
    $config_default = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'config_default_coa_laporan_pajak'");
    $sql    = "(SELECT 'ALL',NULL) UNION ALL ( 
                SELECT b.coacode ||' '|| a.description as description, b.default_account 
                                    FROM gl_default_coa a
                                    LEFT JOIN gl_coa b ON (a.default_account=b.default_account)
                                    WHERE a.is_mandatory='t' 
                                    AND a.gdcid IN ($config_default)
				    ORDER BY a.description ) 
		UNION ALL
			(SELECT '101070201 PPN Masukan NEW', 'MY_PPN_MASUK_NEW')
		UNION ALL 
			(SELECT '201020205 PPN Keluaran Penjualan Asset', 'MY_PPN_WO')";
    	$rs     = $base->dbquery($sql);
	$cb_paj = $rs->GetMenu2('account',true,false,0, '','id="account" onclick="change_pajak();" ');

        $sql = "(SELECT 'ALL',NULL) UNION ALL (SELECT a.nama,a.pid FROM list_dokter a)";
		$rs  = $base->dbQuery($sql);
		$cb_doc = $rs->GetMenu2('doc_id',$doc_id,false,false,0, '');
        
    	$sqls = "SELECT nama_supp,coid FROM mst_supplier ORDER BY nama_supp asc";
        $rss  = $base->dbquery($sqls);
        $cb_supplier = $rss->getMenu2('kode_supp',$kode_supp,true,0,false,'class=textbox style="width:250px" id="" ');

	$ifirm_id = $this->get_var('ifirm_id');
    $sql_penjamin = "SELECT ifirm_name, ifirm_id FROM insurance_firm WHERE is_valid='t' AND is_penjamin='t' ORDER BY ifirm_name";
  	$rs_penjamin = $base->dbQuery($sql_penjamin);
  	$combo_penjamin = $rs_penjamin->getMenu2('ifirm_id', $ifirm_id, true,0,false,'class=textbox style="width:250px" ');
    
	$no_reg = $this->get_var('no_reg');
	$regpid = $this->get_var('regpid');
    
        $tpl->assign(array(
            'Laporan_Pajak'     => $base->getlang('LAPORAN PAJAK'),
            'PERIODE'   => $base->getlang('Periode Registrasi'),
            'SAMPAI'   => $base->getlang('Sampai'),
        	'VSTGL'   	=> $this->get_var('stardate',date('d-m-Y')),
        	'VETGL'   	=> $this->get_var('enddate',date('d-m-Y')),
            'cb_pajak' => $cb_paj,
            'cb_doktor' => $cb_doc,
            'cb_supplier' => $cb_supplier,
            'cb_penjamin' => $combo_penjamin,
        	'no_reg'		=> $no_reg,
        	'regpid'		=> $regpid,
            ));
            
            $this->tpl = $tpl;

            }
            
    //modified by cx  
  function sub_report_income_statement_by_cost_center($base,$mode='')/*{{{*/
  {
//    if($this->S['userdata']->pid==1)$base->db->debug = true;

    //luki: auto balance ajalah
    loadclass('modules.accounting');
    $app = new Accounting($base,'_dummy');
    $app->sub_balance_ledger_tb($base,false,true);
  

    $tpl = $base->_get_tpl('pl_printable_cost_center.html');
    $tpl->defineDynamicBlock(array('row'));
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $cctype = $this->get_var('cctype');
    $tpl->Assign('CCTYPE',$cctype);
    $dccid = $this->get_var('dccid');
    $is_penunjang = $this->get_var('is_penunjang','1');

    if($dccid=='') $addsql_dccid = ''; else $addsql_dccid = " AND b.dccid = $dccid ";
    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=INCOME_STATEMENT_GROUPED_BY_COST_CENTER_'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }

     if($rmonth > 12)
     {
     	$bulan_period = 12;
     }
     else
     	$bulan_period = $rmonth;

    //check
    $sql = "SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
            FROM gl_period a
            WHERE 
              DATE('$ryear-$bulan_period-1') BETWEEN 
              a.gpbegin AND a.gpend
            ORDER BY a.gpbegin DESC ";#echo $sql;
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      //$tpl->parse('main');return $tpl;
      $tpl->assign('row','');
      $tpl->assign('row2','');
      $tpl->assign('TH','');
      //echo "KOSONG<br><br>";
      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];
    $date_prev = date("Y-m-d",mktime(0,0,0,$rmonth-1,1,$ryear-1));

    $tpl->assign(array(
      'RMONTH'  => $rmonth,
      'RYEAR'   => $ryear,
      'GPID'    => $gpid,
    //'VPERIOD' => $rs->UserDate($rs->fields['gpbegin'],'M Y') .' - '.$rs->UserDate($rs->fields['gpend'],'M Y'),
      'VPERIOD' => "Year $ryear , Month $rmonth",
      'VBLN_PREV'=> 'Real',
      'VBLN'=>      'Budget',
      'VTHN'=>      '',
      'WHAT'=>      '',
    ));


    $addsql = '';
    if ($cctype == '1') $addsql = " AND c.tipe='1'";
    elseif ($cctype == '2') $addsql = " AND c.tipe='2'";

    if($is_penunjang=='0')
    $addsql2 =" AND d.is_akun_penunjang='f'";

    //loop by ccenter
    $sql = "SELECT COALESCE(b.dccid,-1) AS dccid,b.coaid,
      c.dcccode,COALESCE(c.dccname,'Other') AS dccname, d.coacode,d.coaname,
      SUM(b.debet) as debet, SUM(b.credit) as credit,
      d.default_debet, COALESCE(d.pl_type,'1') AS pl_type
      FROM gl_trans a, gl_transdetail b 
      LEFT JOIN dept_cost_center c ON (b.dccid=c.dccid)
      , gl_coa d
      WHERE a.gltid=b.gltid AND b.coaid=d.coaid
      AND d.coacode >= '400000000' 
      AND a.is_posted='t'
      AND date_part('month',a.trans_date) = $rmonth
      AND date_part('year',a.trans_date) = $ryear 
    {$addsql_dccid} {$addsql} {$addsql2}
      GROUP BY COALESCE(b.dccid,-1),b.coaid,d.default_debet,
      c.dcccode,COALESCE(c.dccname,'Other'), d.coacode,d.coaname, COALESCE(d.pl_type,'1')
      ORDER BY COALESCE(d.pl_type,'1'), 
          d.coacode";
    //echo "<pre>$sql</pre>";exit;
    $rs0 = $base->dbquery($sql);
    $tot_income = $tot_cost = $old_dccid = $old_coatid = $total_all = 0;
    $old_dccname = '';

    $vals_dccid = array();
    $vals_coaid = array();
    $vals_sort = array();
    while (!$rs0->EOF)
    {
      $vals_sort[$rs0->fields['dcccode']]             = $rs0->fields['dcccode'];
      $vals_dccid[$rs0->fields['dcccode']]['dccid']   = $rs0->fields['dccid'];
      $vals_dccid[$rs0->fields['dcccode']]['name']    = $rs0->fields['dccname'];
      $vals_dccid[$rs0->fields['dcccode']]['debet']  += $rs0->fields['debet'];
      $vals_dccid[$rs0->fields['dcccode']]['credit'] += $rs0->fields['credit'];
      $vals_coaid[$rs0->fields['coaid']][$rs0->fields['dccid']] = $rs0->fields;


      $rs0->moveNext();
    }
    
    $rs_cost_center = $base->dbQuery("SELECT dcccode, dccname, dccid, tipe FROM dept_cost_center c WHERE 1=1 $addsql ORDER BY dcccode, dccname");
    $th = "";
    $jum_cp = 0;
    while(!$rs_cost_center->EOF)
    {
        $legend = ($rs_cost_center->fields['tipe']=='1')?'':'class="indirect"';
        
        $th .="<th $legend>".$rs_cost_center->fields['dcccode']."<br />".$rs_cost_center->fields['dccname']."</th>";
        $jum_cp++;
        $rs_cost_center->movenext();
    }
    
    $rs_cost_center->movefirst();
    
    $tpl->Assign('TH',$th);
    //detail
    
    $tpl->assignDynamic('row',array(
          'VCOA'               => '<h1>Revenue</h1>',
          'TD'                 => '<td colspan="'.$jum_cp.'">&nbsp;</td>',
          'VTOT_DIRECT_INCOME' => '',
          'VTOT_DIRECT_COST'   => '',
          'VTOT_INDIRECT_COST' => ''
    ));
    
    $tpl->parseConcatDynamic('row');
    
    $tot_direct_sales = $tot_direct_cost = $tot_indirect_cost = array();
    
    /**
    * Note :
    * hasil query harus sudah diurutkan berdasarkan tipe direct/indirect & coacode
    */
    foreach ($vals_coaid as $k=>$v)
    {
      $td = $coa = $coacode = "";
      
      $rs_cost_center->movefirst();
      
      while(!$rs_cost_center->EOF)
      {
        if ($v[$rs_cost_center->fields['dccid']]['coacode'] != '')
        {
          $coa = "{$v[$rs_cost_center->fields['dccid']]['coacode']} {$v[$rs_cost_center->fields['dccid']]['coaname']}";
          $coacode = intval($v[$rs_cost_center->fields['dccid']]['coacode']);
          $pl_type = $v[$rs_cost_center->fields['dccid']]['pl_type'];
        }
        //jika pendapatan maka credit - debet
        if ($coacode < 500000000)
        {
          $nilai = $v[$rs_cost_center->fields['dccid']]['credit'] - $v[$rs_cost_center->fields['dccid']]['debet']; 
          $tot_income += $nilai;
        }
        else//jika cost maka debet - credit
        {
          $nilai = $v[$rs_cost_center->fields['dccid']]['debet'] - $v[$rs_cost_center->fields['dccid']]['credit'];
          $tot_cost += $nilai;
        }
        
        $tot_direct_sales[$rs_cost_center->fields['dccid']] += ($coacode < 500000000)?$nilai:0;
        
        $tot_direct_cost[$rs_cost_center->fields['dccid']] += ($coacode >= 500000000 AND $pl_type=='1')?$nilai:0;
        
        $tot_indirect_cost[$rs_cost_center->fields['dccid']] += ($coacode >= 500000000 AND $pl_type=='2')?$nilai:0;
        
        $legend = ($rs_cost_center->fields['tipe']=='1')?'':'class="indirect_data"';
        
        $td .= "<td align='right' $legend>".$this->format_money($base,$nilai)."</td>";
        
        $rs_cost_center->movenext();
      }
      
      //Jika looping sudah masuk ke data cost, maka tampilkan total dari revenue
      if($coacode >= 500000000 AND $tampil_tot_direct_sales=='')
      {
          $subtot_pendapatan = '<tr class="mytot"><td>TOTAL REVENUE (Rp)</td>';
          
          $subtot_pendapatan_persentase = '<tr class="mytot"><td>TOTAL REVENUE (%)</td>';
          
          $rs_cost_center->movefirst();
        
          while(!$rs_cost_center->EOF)
          {
            
            $subtot_pendapatan .='<td align="right">'.$this->format_money($base,$tot_direct_sales[$rs_cost_center->fields['dccid']]).'</td>';
            $subtot_pendapatan_persentase .='<td align="right">'.$this->format_money($base,$tot_direct_sales[$rs_cost_center->fields['dccid']]/$tot_income*100,false,2).'</td>';
           
            $rs_cost_center->movenext();
          }
          
          $subtot_pendapatan .='</tr>';
          
          $subtot_pendapatan_persentase .='</tr><tr><td><h1>Direct Cost</h1></td><td colspan="'.$jum_cp.'">&nbsp;</td></tr>';
          
          $tampil_tot_direct_sales = 'done';
          
          $vtot_dir_cost = $vmargin_income_from_direct_cost = $vmargin_income_from_direct_cost_persen = '';
      }
      else
      {   //Jika looping telah sampai pada data indirect cost maka tampilkan total direct costnya  
          if($pl_type=='2' AND $tampil_tot_direct_cost=='')
          {
              $vtot_dir_cost = '<tr class="mysubtot"><td>TOTAL DIRECT COST (Rp)</td>';
          
              $vmargin_income_from_direct_cost = '<tr class="mytot"><td>PROFIT MARGIN ON DIRECT COST (Rp)</td>';
              
              $vmargin_income_from_direct_cost_persen = '<tr class="mytot"><td>PROFIT MARGIN ON DIRECT COST (%)</td>';
              
              $rs_cost_center->movefirst();
            
              while(!$rs_cost_center->EOF)
              {
                
                $vtot_dir_cost .='<td align="right">'.$this->format_money($base,$tot_direct_cost[$rs_cost_center->fields['dccid']]).'</td>';
                
                $direct_income = $tot_direct_sales[$rs_cost_center->fields['dccid']];
                
                $margin_pendapatan_rp = $tot_direct_sales[$rs_cost_center->fields['dccid']]-$tot_direct_cost[$rs_cost_center->fields['dccid']];
                
                //Persentase dibuat 0 jika margin pendapatan minus
                if($margin_pendapatan_rp<=0)
                    $margin_pendapatan_persen = 0;
                else
                {
                    if($direct_income<=0)
                    $margin_pendapatan_persen = ($margin_pendapatan_rp/1)*100;
                    else
                    $margin_pendapatan_persen = ($margin_pendapatan_rp/$direct_income)*100;
                }
                
                $vmargin_income_from_direct_cost .='<td align="right">'.$this->format_money($base,$margin_pendapatan_rp).'</td>';
                
                $vmargin_income_from_direct_cost_persen .='<td align="right">'.$this->format_money($base,$margin_pendapatan_persen,false,2).'</td>';
               
                $rs_cost_center->movenext();
              }
              
              $vtot_dir_cost .='</tr>';
              
              $vmargin_income_from_direct_cost .='</tr>';
              
              $vmargin_income_from_direct_cost_persen .='</tr><tr><td><h1>Indirect Cost</h1></td><td colspan="'.$jum_cp.'">&nbsp;</td></tr>';
              
              $tampil_tot_direct_cost = 'done'; 
          }
          else
          {
              $vtot_dir_cost = $vmargin_income_from_direct_cost = $vmargin_income_from_direct_cost_persen = '';
          }
          $subtot_pendapatan = $subtot_pendapatan_persentase = '';
          
      }
      
      $tpl->assignDynamic('row',array(
        'VCOA'               => $coa,
        'TD'                 => $td,
        'VTOT_DIRECT_INCOME' => $subtot_pendapatan.''.$subtot_pendapatan_persentase,
        'VTOT_DIRECT_COST'   => $vtot_dir_cost.''.$vmargin_income_from_direct_cost.''.$vmargin_income_from_direct_cost_persen,
        'VTOT_INDIRECT_COST' => ''
      ));
      
      $tpl->parseConcatDynamic('row');
    }
    
    #$vtot_indir_cost = '<tr class="mysubtot"><td>TOTAL INDIRECT COST (Rp)</td>';
    $vtot_indir_cost = '<tr class="mysubtot"><td>TOTAL COST (Rp)</td>';
          
    $vmargin_income_from_indirect_cost = '<tr class="mytot"><td>TOTAL PROFIT MARGIN (Rp)</td>';
    
    $vmargin_income_from_indirect_cost_persen = '<tr class="mytot"><td>TOTAL PROFIT MARGIN (%)</td>';
    
    $rs_cost_center->movefirst();
    //Menampilkan total indiret cost & total margin
    while(!$rs_cost_center->EOF)
    { 
      $margin = $tot_direct_sales[$rs_cost_center->fields['dccid']] - $tot_direct_cost[$rs_cost_center->fields['dccid']] - $tot_indirect_cost[$rs_cost_center->fields['dccid']];
     
      if($margin<=0)
          $margin_pendapatan_persen = 0;
      else
      {
        if($tot_direct_sales[$rs_cost_center->fields['dccid']]<=0)
        $margin_pendapatan_persen = ($margin/1)*100;
        else
        $margin_pendapatan_persen = ($margin/$tot_direct_sales[$rs_cost_center->fields['dccid']])*100;
      }
            
      $vmargin_income_from_indirect_cost .= "<td align='right'><b>".$this->format_money($base,$margin)."</b></td>";
      
      $vmargin_income_from_indirect_cost_persen .= "<td align='right'><b>".$this->format_money($base,$margin_pendapatan_persen,false,2)."</b></td>";
      
      #$vtot_indir_cost .='<td align="right">'.$this->format_money($base,$tot_indirect_cost[$rs_cost_center->fields['dccid']]).'</td>';
      $vtot_indir_cost .='<td align="right">'.$this->format_money($base,$tot_direct_cost[$rs_cost_center->fields['dccid']]).'</td>';
      
      $rs_cost_center->movenext();
    }
    
    $vtot_indir_cost .='</tr>';
    
    $vmargin_income_from_indirect_cost .='</tr>';
    
    $vmargin_income_from_indirect_cost_persen .='</tr>';
     
    $tpl->assign(array('VTOT' => $vtot_indir_cost.''.$vmargin_income_from_indirect_cost.''.$vmargin_income_from_indirect_cost_persen));
    
    if ($this->get_var('xls')=='yes')
    {
      //langsung aja
      $tpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;

  }/*}}}*/

	function sub_report_income_statement_by_cost_center_kategori($base,$mode='')/*{{{*/
  {
  //  if($this->S['userdata']->pid==1)$base->db->debug = true;

    //luki: auto balance ajalah
    loadclass('modules.accounting');
    $app = new Accounting($base,'_dummy');
    $app->sub_balance_ledger_tb($base,false,true);


    $tpl = $base->_get_tpl('pl_printable_cost_center.html');
    $tpl->defineDynamicBlock(array('row'));
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $cctype = $this->get_var('cctype');
    $tpl->Assign('CCTYPE',$cctype);
    $dccid = $this->get_var('dccid');
    $is_penunjang = $this->get_var('is_penunjang','1');

    if($dccid=='') $addsql_dccid = ''; else $addsql_dccid = " AND b.dccid = $dccid ";
    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=INCOME_STATEMENT_GROUPED_BY_COST_CENTER_'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }

     if($rmonth > 12)
     {
      $bulan_period = 12;
     }
     else
      $bulan_period = $rmonth;

    //check
    $sql = "SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
            FROM gl_period a
            WHERE
              DATE('$ryear-$bulan_period-1') BETWEEN
              a.gpbegin AND a.gpend
            ORDER BY a.gpbegin DESC ";#echo $sql;
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      //$tpl->parse('main');return $tpl;
      $tpl->assign('row','');
      $tpl->assign('row2','');
      $tpl->assign('TH','');
      //echo "KOSONG<br><br>";
      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];
    $date_prev = date("Y-m-d",mktime(0,0,0,$rmonth-1,1,$ryear-1));

    $tpl->assign(array(
      'RMONTH'  => $rmonth,
      'RYEAR'   => $ryear,
      'GPID'    => $gpid,
    //'VPERIOD' => $rs->UserDate($rs->fields['gpbegin'],'M Y') .' - '.$rs->UserDate($rs->fields['gpend'],'M Y'),
      'VPERIOD' => "Year $ryear , Month $rmonth",
      'VBLN_PREV'=> 'Real',
      'VBLN'=>      'Budget',
      'VTHN'=>      '',
      'WHAT'=>      '',
    ));


    $addsql = '';
    if ($cctype == '1') $addsql = " AND c.tipe='1'";
    elseif ($cctype == '2') $addsql = " AND c.tipe='2'";

    if($is_penunjang=='0')
    $addsql2 =" AND d.is_akun_penunjang='f'";

    //loop by ccenter
    $sql = "SELECT COALESCE(e.dcckid,-1) AS dcckid,b.coaid,
      COALESCE(e.kategori_name,'Other') AS dccname, d.coacode,d.coaname,
      SUM(b.debet) as debet, SUM(b.credit) as credit,
      d.default_debet, COALESCE(d.pl_type,'1') AS pl_type
      FROM gl_trans a, gl_transdetail b
      LEFT JOIN dept_cost_center c ON (b.dccid=c.dccid)
			LEFT JOIN dept_cost_center_kategori e ON (c.dcckid= e.dcckid)
      , gl_coa d
      WHERE a.gltid=b.gltid AND b.coaid=d.coaid
      AND d.coacode >= '400000000'
      AND a.is_posted='t'
      AND date_part('month',a.trans_date) = $rmonth
      AND date_part('year',a.trans_date) = $ryear
    {$addsql_dccid} {$addsql} {$addsql2}
      GROUP BY COALESCE(e.dcckid,-1),b.coaid,d.default_debet,
      COALESCE(e.kategori_name,'Other'), d.coacode,d.coaname, COALESCE(d.pl_type,'1')
      ORDER BY COALESCE(d.pl_type,'1'),
          d.coacode";
    //echo "<pre>$sql</pre>";exit;
    $rs0 = $base->dbquery($sql);
    $tot_income = $tot_cost = $old_dccid = $old_coatid = $total_all = 0;
    $old_dccname = '';

    $vals_dccid = array();
    $vals_coaid = array();
    $vals_sort = array();
    while (!$rs0->EOF)
    {
      $vals_sort[$rs0->fields['dcckid']]             = $rs0->fields['dcckid'];
      $vals_dccid[$rs0->fields['dcckid']]['name']    = $rs0->fields['dccname'];
      $vals_dccid[$rs0->fields['dcckid']]['debet']  += $rs0->fields['debet'];
      $vals_dccid[$rs0->fields['dcckid']]['credit'] += $rs0->fields['credit'];
      $vals_coaid[$rs0->fields['coaid']][$rs0->fields['dcckid']] = $rs0->fields;


      $rs0->moveNext();
    }



    $rs_cost_center = $base->dbQuery("SELECT  kategori_name, dcckid FROM dept_cost_center_kategori c WHERE 1=1 $addsql ORDER BY kategori_name");
    $th = "";
    $jum_cp = 0;
    while(!$rs_cost_center->EOF)
    {
        $legend = ($rs_cost_center->fields['tipe']=='1')?'':'class="indirect"';

        $th .="<th $legend>".$rs_cost_center->fields['dcckid']."<br />".$rs_cost_center->fields['kategori_name']."</th>";
        $jum_cp++;
        $rs_cost_center->movenext();
    }

    $rs_cost_center->movefirst();

    $tpl->Assign('TH',$th);
    //detail

    $tpl->assignDynamic('row',array(
          'VCOA'               => '<h1>Revenue</h1>',
          'TD'                 => '<td colspan="'.$jum_cp.'">&nbsp;</td>',
          'VTOT_DIRECT_INCOME' => '',
          'VTOT_DIRECT_COST'   => '',
          'VTOT_INDIRECT_COST' => ''
    ));

    $tpl->parseConcatDynamic('row');

    $tot_direct_sales = $tot_direct_cost = $tot_indirect_cost = array();

    /**
    * Note :
    * hasil query harus sudah diurutkan berdasarkan tipe direct/indirect & coacode
    */
    foreach ($vals_coaid as $k=>$v)
    {
      $td = $coa = $coacode = "";

      $rs_cost_center->movefirst();

      while(!$rs_cost_center->EOF)
      {
        if ($v[$rs_cost_center->fields['dcckid']]['coacode'] != '')
        {
          $coa = "{$v[$rs_cost_center->fields['dcckid']]['coacode']} {$v[$rs_cost_center->fields['dcckid']]['coaname']}";
          $coacode = intval($v[$rs_cost_center->fields['dcckid']]['coacode']);
          $pl_type = $v[$rs_cost_center->fields['dcckid']]['pl_type'];
        }
        //jika pendapatan maka credit - debet
        if ($coacode < 500000000)
        {
          $nilai = $v[$rs_cost_center->fields['dcckid']]['credit'] - $v[$rs_cost_center->fields['dcckid']]['debet'];
          $tot_income += $nilai;
        }
        else//jika cost maka debet - credit
        {
          $nilai = $v[$rs_cost_center->fields['dcckid']]['debet'] - $v[$rs_cost_center->fields['dcckid']]['credit'];
          $tot_cost += $nilai;
        }

        $tot_direct_sales[$rs_cost_center->fields['dcckid']] += ($coacode < 500000000)?$nilai:0;

        $tot_direct_cost[$rs_cost_center->fields['dcckid']] += ($coacode >= 500000000 AND $pl_type=='1')?$nilai:0;

        $tot_indirect_cost[$rs_cost_center->fields['dcckid']] += ($coacode >= 500000000 AND $pl_type=='2')?$nilai:0;

        $legend = ($rs_cost_center->fields['tipe']=='1')?'':'class="indirect_data"';

        $td .= "<td align='right' $legend>".$this->format_money($base,$nilai)."</td>";

        $rs_cost_center->movenext();
      }

      //Jika looping sudah masuk ke data cost, maka tampilkan total dari revenue
      if($coacode >= 500000000 AND $tampil_tot_direct_sales=='')
      {
          $subtot_pendapatan = '<tr class="mytot"><td>TOTAL REVENUE (Rp)</td>';

          $subtot_pendapatan_persentase = '<tr class="mytot"><td>TOTAL REVENUE (%)</td>';

          $rs_cost_center->movefirst();

          while(!$rs_cost_center->EOF)
          {

            $subtot_pendapatan .='<td align="right">'.$this->format_money($base,$tot_direct_sales[$rs_cost_center->fields['dcckid']]).'</td>';
            $subtot_pendapatan_persentase .='<td align="right">'.$this->format_money($base,$tot_direct_sales[$rs_cost_center->fields['dcckid']]/$tot_income*100,false,2).'</td>';

            $rs_cost_center->movenext();
          }

          $subtot_pendapatan .='</tr>';

          $subtot_pendapatan_persentase .='</tr><tr><td><h1>Direct Cost</h1></td><td colspan="'.$jum_cp.'">&nbsp;</td></tr>';

          $tampil_tot_direct_sales = 'done';

          $vtot_dir_cost = $vmargin_income_from_direct_cost = $vmargin_income_from_direct_cost_persen = '';
      }
      else
      {   //Jika looping telah sampai pada data indirect cost maka tampilkan total direct costnya
          if($pl_type=='2' AND $tampil_tot_direct_cost=='')
          {
              $vtot_dir_cost = '<tr class="mysubtot"><td>TOTAL DIRECT COST (Rp)</td>';

              $vmargin_income_from_direct_cost = '<tr class="mytot"><td>PROFIT MARGIN ON DIRECT COST (Rp)</td>';

              $vmargin_income_from_direct_cost_persen = '<tr class="mytot"><td>PROFIT MARGIN ON DIRECT COST (%)</td>';

              $rs_cost_center->movefirst();

              while(!$rs_cost_center->EOF)
              {

                $vtot_dir_cost .='<td align="right">'.$this->format_money($base,$tot_direct_cost[$rs_cost_center->fields['dcckid']]).'</td>';

                $direct_income = $tot_direct_sales[$rs_cost_center->fields['dcckid']];

                $margin_pendapatan_rp = $tot_direct_sales[$rs_cost_center->fields['dcckid']]-$tot_direct_cost[$rs_cost_center->fields['dcckid']];

                //Persentase dibuat 0 jika margin pendapatan minus
                if($margin_pendapatan_rp<=0)
                    $margin_pendapatan_persen = 0;
                else
                {
                    if($direct_income<=0)
                    $margin_pendapatan_persen = ($margin_pendapatan_rp/1)*100;
                    else
                    $margin_pendapatan_persen = ($margin_pendapatan_rp/$direct_income)*100;
                }

                $vmargin_income_from_direct_cost .='<td align="right">'.$this->format_money($base,$margin_pendapatan_rp).'</td>';

                $vmargin_income_from_direct_cost_persen .='<td align="right">'.$this->format_money($base,$margin_pendapatan_persen,false,2).'</td>';

                $rs_cost_center->movenext();
              }

              $vtot_dir_cost .='</tr>';

              $vmargin_income_from_direct_cost .='</tr>';

              $vmargin_income_from_direct_cost_persen .='</tr><tr><td><h1>Indirect Cost</h1></td><td colspan="'.$jum_cp.'">&nbsp;</td></tr>';

              $tampil_tot_direct_cost = 'done';
          }
          else
          {
              $vtot_dir_cost = $vmargin_income_from_direct_cost = $vmargin_income_from_direct_cost_persen = '';
          }
          $subtot_pendapatan = $subtot_pendapatan_persentase = '';

      }

      $tpl->assignDynamic('row',array(
        'VCOA'               => $coa,
        'TD'                 => $td,
        'VTOT_DIRECT_INCOME' => $subtot_pendapatan.''.$subtot_pendapatan_persentase,
        'VTOT_DIRECT_COST'   => $vtot_dir_cost.''.$vmargin_income_from_direct_cost.''.$vmargin_income_from_direct_cost_persen,
        'VTOT_INDIRECT_COST' => ''
      ));

      $tpl->parseConcatDynamic('row');
    }

    #$vtot_indir_cost = '<tr class="mysubtot"><td>TOTAL INDIRECT COST (Rp)</td>';
    $vtot_indir_cost = '<tr class="mysubtot"><td>TOTAL COST (Rp)</td>';

    $vmargin_income_from_indirect_cost = '<tr class="mytot"><td>TOTAL PROFIT MARGIN (Rp)</td>';

    $vmargin_income_from_indirect_cost_persen = '<tr class="mytot"><td>TOTAL PROFIT MARGIN (%)</td>';

    $rs_cost_center->movefirst();
    //Menampilkan total indiret cost & total margin
    while(!$rs_cost_center->EOF)
    {
      $margin = $tot_direct_sales[$rs_cost_center->fields['dcckid']] - $tot_direct_cost[$rs_cost_center->fields['dcckid']] - $tot_indirect_cost[$rs_cost_center->fields['dcckid']];

      if($margin<=0)
          $margin_pendapatan_persen = 0;
      else
      {
        if($tot_direct_sales[$rs_cost_center->fields['dcckid']]<=0)
        $margin_pendapatan_persen = ($margin/1)*100;
        else
        $margin_pendapatan_persen = ($margin/$tot_direct_sales[$rs_cost_center->fields['dcckid']])*100;
      }

      $vmargin_income_from_indirect_cost .= "<td align='right'><b>".$this->format_money($base,$margin)."</b></td>";

      $vmargin_income_from_indirect_cost_persen .= "<td align='right'><b>".$this->format_money($base,$margin_pendapatan_persen,false,2)."</b></td>";

      #$vtot_indir_cost .='<td align="right">'.$this->format_money($base,$tot_indirect_cost[$rs_cost_center->fields['dccid']]).'</td>';
      $vtot_indir_cost .='<td align="right">'.$this->format_money($base,$tot_direct_cost[$rs_cost_center->fields['dcckid']]).'</td>';

      $rs_cost_center->movenext();
    }

    $vtot_indir_cost .='</tr>';

    $vmargin_income_from_indirect_cost .='</tr>';

    $vmargin_income_from_indirect_cost_persen .='</tr>';

    $tpl->assign(array('VTOT' => $vtot_indir_cost.''.$vmargin_income_from_indirect_cost.''.$vmargin_income_from_indirect_cost_persen));

    if ($this->get_var('xls')=='yes')
    {
      //langsung aja
      $tpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;

  }/*}}}*/

  function sub_report_income_statement_by_cost_center_old($base,$mode='')/*{{{*/
  {
    #$base->db->debug = true;

    $tpl = $base->_get_tpl('pl_printable_cost_center.html');
    $tpl->defineDynamicBlock(array('row'));
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $cctype = $this->get_var('cctype');
    $tpl->Assign('CCTYPE',$cctype);

  	$dccid = $this->get_var('dccid');

  	if($dccid=='') $addsql_dccid = ''; else $addsql_dccid = " AND b.dccid = $dccid ";
    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=INCOME_STATEMENT_GROUPED_BY_COST_CENTER_'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }

    //check
    $sql = "SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
						FROM gl_period a
						WHERE 
						  DATE('$ryear-$rmonth-1') BETWEEN 
						  a.gpbegin AND a.gpend
						ORDER BY a.gpbegin DESC ";#echo $sql;
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      //$tpl->parse('main');return $tpl;
      $tpl->assign('row','');
      $tpl->assign('row2','');
      $tpl->assign('TH','');
      //echo "KOSONG<br><br>";
      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];
    $date_prev = date("Y-m-d",mktime(0,0,0,$rmonth-1,1,$ryear-1));

    $tpl->assign(array(
      'RMONTH'  => $rmonth,
      'RYEAR'   => $ryear,
      'GPID'    => $gpid,
    //'VPERIOD' => $rs->UserDate($rs->fields['gpbegin'],'M Y') .' - '.$rs->UserDate($rs->fields['gpend'],'M Y'),
      'VPERIOD' => "Year $ryear , Month $rmonth",
			'VBLN_PREV'=> 'Real',
			'VBLN'=>      'Budget',
			'VTHN'=>      '',
			'WHAT'=>      '',
    ));

    /*
    $addsql = '';
    if ($cctype == 'medical') $addsql = " AND c.dcccode LIKE '4%'";
    elseif ($cctype == 'non') $addsql = " AND c.dcccode NOT LIKE '4%'";
    */
    //loop by ccenter
    $sql = "SELECT COALESCE(b.dccid,1000000) AS dccid,b.coaid,
      COALESCE(c.dcccode,'1000000') AS dcccode,COALESCE(c.dccname,'Other') AS dccname, d.coacode,d.coaname,
      SUM(b.debet) as debet, SUM(b.credit) as credit,
      d.default_debet
      FROM gl_trans a, gl_transdetail b 
      LEFT JOIN dept_cost_center c ON (b.dccid=c.dccid)
      , gl_coa d
      WHERE a.gltid=b.gltid AND b.coaid=d.coaid
      AND d.coacode >= '400000' 
      AND a.is_posted='t'
      AND date_part('month',a.trans_date) = $rmonth
      AND date_part('year',a.trans_date) = $ryear 
	  {$addsql_dccid} {$addsql}
      GROUP BY COALESCE(b.dccid,1000000),b.coaid,d.default_debet,
      COALESCE(c.dcccode,'1000000'),COALESCE(c.dccname,'Other'), d.coacode,d.coaname
      ORDER BY
      d.coacode,COALESCE(c.dcccode,'1000000')
      ";
	  //echo "<pre>$sql</pre>";exit;
    $rs0 = $base->dbquery($sql);


    $tot_income = $tot_cost = $old_dccid = $old_coatid = $total_all = 0;
    $old_dccname = '';

    $vals_dccid = array();
    $vals_coaid = array();
    $vals_sort = array();
    while (!$rs0->EOF)
    {
      $vals_sort[$rs0->fields['dcccode']] = $rs0->fields['dcccode'];
      $vals_dccid[$rs0->fields['dcccode']]['dccid']   = $rs0->fields['dccid'];
      $vals_dccid[$rs0->fields['dcccode']]['name']   = $rs0->fields['dccname'];
      $vals_dccid[$rs0->fields['dcccode']]['debet']  += $rs0->fields['debet'];
      $vals_dccid[$rs0->fields['dcccode']]['credit'] += $rs0->fields['credit'];
      $vals_coaid[$rs0->fields['coaid']][$rs0->fields['dccid']] = $rs0->fields;


      $rs0->moveNext();
    }
    array_multisort($vals_sort,SORT_DESC,SORT_NUMERIC);

    //headear
    $th = '';
    foreach ($vals_sort as $k=>$v)
    {
      $th .= "<th>{$v}<br>{$vals_dccid[$v]['name']}</th>";
    }
    $tpl->Assign('TH',$th);
    //detail
    foreach ($vals_coaid as $k=>$v)
    {
      $td = "";
      $coa = "";
      $coacode = '';
      foreach ($vals_sort as $kkk=>$vvv)
      {
        $vv = $vals_dccid[$vvv];
        if ($v[$vv['dccid']]['coacode'] != '')
        {
          $coa = "{$v[$vv['dccid']]['coacode']} {$v[$vv['dccid']]['coaname']}";
          $coacode = intval($v[$vv['dccid']]['coacode']);
        }

        if ($coacode < 500000)
        {
          $nilai = $v[$vv['dccid']]['credit'] - $v[$vv['dccid']]['debet'];
        }
        else
        {
          $nilai = $v[$vv['dccid']]['debet'] - $v[$vv['dccid']]['credit'];
        }
        $td .= "<td align='right'>".$this->format_money($base,$nilai)."</td>";
      }
      $tpl->assignDynamic('row',array(
        'VCOA' => $coa,
        'TD' => $td
      ));
      $tpl->parseConcatDynamic('row');
    }
    //total
    $td = '';
    foreach ($vals_sort as $kkk=>$vvv)
    {
      $vv = $vals_dccid[$vvv];
      $nilai = $vv['credit'] - $vv['debet'];
      $td .= "<td align='right'><b>".$this->format_money($base,$nilai)."</b></td>";
    }
    $tpl->assignDynamic('row',array(
      'VCOA' => '<b>SUB TOTAL</b>',
      'TD' => $td
    ));
    $tpl->parseConcatDynamic('row');





    if ($this->get_var('xls')=='yes')
    {
      //langsung aja
      $tpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;

  }/*}}}*/

  #erfin
  function sub_report_income_statement_by_penunjang_medis($base,$mode='')/*{{{*/
  {
    //$base->db->debug = true;

    #$this->debug_rasa_admin($base);
    //luki: auto balance ajalah
    loadclass('modules.accounting');
    $app = new Accounting($base,'_dummy');
    $app->sub_balance_ledger_tb($base,false,true);


    $tpl = $base->_get_tpl('income_statement_penunjang_medis.html');
    $tpl->defineDynamicBlock(array('row'));
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $cctype = $this->get_var('cctype');
    $tpl->Assign('CCTYPE',$cctype);
    $dccid          = $this->get_var('dccid');
    $is_penunjang = $this->get_var('is_penunjang','1');

    if($dccid=='') $addsql_dccid = ''; else $addsql_dccid = " AND b.dccid = $dccid ";
    if($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=INCOME_STATEMENT_GROUPED_BY_MEDICAL_SUPPORT_'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;

    }

     if($rmonth > 12)
     {
     	$bulan_period = 12;
     	$addsql = " AND a.gttid = -".$rmonth." ";
     }
     else
     	$bulan_period = $rmonth;

    //check
    $sql = "SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
            FROM gl_period a
            WHERE
              DATE('$ryear-$bulan_period-1') BETWEEN
              a.gpbegin AND a.gpend
            ORDER BY a.gpbegin DESC ";#echo $sql;
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      //$tpl->parse('main');return $tpl;
      $tpl->assign('row','');
      $tpl->assign('row2','');
      $tpl->assign('TH','');
      //echo "KOSONG<br><br>";
      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];
    $date_prev = date("Y-m-d",mktime(0,0,0,$rmonth-1,1,$ryear-1));

    $header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);

    $tpl->assign(array(
      'RMONTH'  => $rmonth,
      'RYEAR'   => $ryear,
      'GPID'    => $gpid,
    //'VPERIOD' => $rs->UserDate($rs->fields['gpbegin'],'M Y') .' - '.$rs->UserDate($rs->fields['gpend'],'M Y'),
      'VPERIOD' => "Year $ryear , Month $rmonth",
      'VBLN_PREV'=> 'Real',
      'VBLN'=>      'Budget',
      'VTHN'=>      '',
      'WHAT'=>      '',
      'header_print' => ($this->get_var('xls')!='yes') ? $header_print : '',
      'header_excel' => ($this->get_var('xls')=='yes')  ? $header_excel : '', 
    ));

    $unit_penunjang = array();

    $unit_penunjang['2'] ='FARMASI';
    $unit_penunjang['3'] ='RADIOLOGI';
    $unit_penunjang['4'] ='LABORATORIUM';
    $unit_penunjang['5'] ='REHAB MEDIK';
    $unit_penunjang['6'] ='VK';
    $unit_penunjang['7'] ='OK UMUM';
    $unit_penunjang['8'] ='OK MATA';

    $th = "";
    foreach ($unit_penunjang AS $id => $value){

        $th .="<th>".$value."</th>";
    }

    $tpl->Assign('TH',$th);

    $tgl_end = date('t-m-Y',strtotime('01-'.$bulan_period.'-'.$ryear));

    $sql  ="SELECT a.coacode, a.coaname, a.unit, a.default_debet, b.*
            FROM gl_coa a
            LEFT JOIN
            (
                SELECT
                     SUM(b.debet) as debet, SUM(b.credit) as credit, b.coaid
                FROM gl_trans a, gl_transdetail b
                , gl_coa d
                WHERE a.gltid=b.gltid AND b.coaid=d.coaid AND d.is_akun_penunjang='t'
                    AND a.is_posted='t' AND date(a.trans_date) BETWEEN '01-$bulan_period-$ryear' AND '$tgl_end'
                    $addsql
              GROUP BY b.coaid
            ) b ON b.coaid=a.coaid
            WHERE a.is_akun_penunjang='t'
            ORDER BY a.coacode, a.unit";
    #echo "<hr><pre>".$sql."</pre><hr>";
    $rs0 = $base->dbquery($sql);

    $tpl->assignDynamic('row',array(
          'VCOA'               => '<h1>Revenue</h1>',
          'TD'                 => '<td colspan="7">&nbsp;</td>',
          'VTOT_INCOME'        => ''
    ));


    $tpl->parseConcatDynamic('row');
    $tot_revenue = $tot_cost = array();
    while (!$rs0->EOF)
    {
       $td = "";

       foreach ($unit_penunjang AS $id => $value){

            $nominal = ($rs0->fields['default_debet']=='t')?($rs0->fields['debet']-$rs0->fields['credit']):($rs0->fields['credit']-$rs0->fields['debet']);

            if($rs0->fields['coacode']<'500000')
            $tot_revenue[$id] += ($id==$rs0->fields['unit'])?$nominal:0;
            else
            $tot_cost[$id] +=($id==$rs0->fields['unit'])?$nominal:0;

            if($id==$rs0->fields['unit'])
            $td .="<td class='mynominal'>".$this->format_money($base,$nominal)."</td>";
            else
            $td .="<td class='mynominal'>0</td>";
       }

       if($rs0->fields['coacode']>='500000' AND $tampil_revenue=='')
       {
           $tampil_revenue = 'done';
           $view_total_revenue = "<tr class='mytot'><td>Total Revenue</td>";
           foreach ($unit_penunjang AS $id => $value){

                $view_total_revenue .="<td class='mynominal'>".$this->format_money($base,$tot_revenue[$id])."</td>";
           }
           $view_total_revenue .="</tr><tr><td><h1>Cost</h1></td><td colspan='7'></td></tr>";
       }
       else
       {
           $view_total_revenue = "";
       }

       $tpl->assignDynamic('row',array(
            'VCOA'  => $rs0->fields['coacode'].' '.$rs0->fields['coaname'],
            'TD'    => $td,
            'VTOT_INCOME'   => $view_total_revenue
       ));

       $tpl->parseConcatDynamic('row');

       $rs0->moveNext();
    }

    $view_total_cost = "<tr class='mysubtot'><td>Total Cost</td>";
    $vprofit_margin_rp = "<tr class='mytot'><td>Profit Margin (Rp)</td>";
    $vprofit_margin_persen = "<tr class='mytot'><td>Profit Margin (%)</td>";

    foreach ($unit_penunjang AS $id => $value){

        $profit_margin_rp = $tot_revenue[$id] - $tot_cost[$id];
        $profit_margin_persen = ($profit_margin_rp) ? $profit_margin_rp/$tot_revenue[$id]*100 : 0;
        $view_total_cost .="<td class='mynominal'>".$this->format_money($base,$tot_cost[$id])."</td>";
        $vprofit_margin_rp .="<td class='mynominal'>".$this->format_money($base,$profit_margin_rp)."</td>";
        $vprofit_margin_persen .="<td class='mynominal'>".$this->format_money($base,$profit_margin_persen, false, 2)." %</td>";
    }

    $view_total_cost .="</tr>";
    $vprofit_margin_rp.="</tr>";
    $vprofit_margin_persen.="</tr>";

    $tpl->assign(array(
          'VTOT_COST' => $view_total_cost,
          'VPROFIT_MARGIN_RP'   => $vprofit_margin_rp,
          'VPROFIT_MARGIN_PERSEN'   => $vprofit_margin_persen
    ));

    if ($this->get_var('xls')=='yes')
    {
      //langsung aja
      $tpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;

  }/*{{{*/

  function _tglAkhirBulan($base,$thn,$bln){
        $bulan[1]='31';
        $bulan[2]='28';
        $bulan[3]='31';
        $bulan[4]='30';
        $bulan[5]='31';
        $bulan[6]='30';
        $bulan[7]='31';
        $bulan[8]='31';
        $bulan[9]='30';
        $bulan[10]='31';
        $bulan[11]='30';
        $bulan[12]='31';

        if ($thn%4==0){
          $bulan[2]=29;
        }
        return $bulan[$bln];
    }

  function sub_report_income_statment_group_range_month ($base) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

     //luki: auto balance ajalah
    loadclass('modules.accounting');
    $app = new Accounting($base,'_dummy');
    $app->sub_balance_ledger_tb($base, false, true);

    $tpl = $base->_get_tpl('income_statment_group_range_month_new.html');

    $bulan = date('m');
    $ryear = $this->get_var('ryear', date('Y'));
    $tahun = date('Y');
    $tbtype = $this->get_var('tbtype');
    $is_excel = $this->get_var('is_excel');

    if ($is_excel == 1)
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=accrep_income_group_range_month_tahun_'.$ryear.'.xls');

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');

      $this->no_format_money = true;
    }

    $tpl->defineDynamicBlock('row');
    $tpl->defineDynamicBlock('bulan');

    $bln = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");

    if ($ryear < $tahun)
      $rmonth = 12;
    elseif ($ryear > $tahun)
      $rmonth = 1;
    else
      $rmonth = @intval($bulan);

    $tr_bln = "";
    for ($j = 1; $j <= $rmonth; $j++)
      $tr_bln .= '<th>'.$bln[$j].'</th>';

    //check
    $sql = "SELECT a.*, DATE_PART('MONTH', a.gpbegin) AS month_begin
            FROM gl_period a
            WHERE DATE('$ryear-$bulan-1') BETWEEN a.gpbegin AND a.gpend
            ORDER BY a.gpbegin DESC";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
    {
      $tpl->assign('row', '');

      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];

    if ($rs === FALSE)
      return $base->get_message_page('accounting_report: Exception '.$base->db->errorMsg() . " $sql");

    $sql = "SELECT bb.coaid, cc.coacode, cc.coaname, cc.coatid || '||' || format_coa(cc.coacode, cc.coaname) AS mycoa, dd.coatype,
              SUM(bb.debet) AS debet, SUM(bb.credit) AS credit, DATE_PART('MONTH', aa.trans_date) AS bulan
            FROM gl_trans aa, gl_transdetail bb, gl_coa cc, gl_coatype dd
            WHERE bb.coaid = cc.coaid AND aa.gltid = bb.gltid AND dd.coatid = cc.coatid
              AND DATE_PART('MONTH', aa.trans_date) <= $rmonth
              AND DATE_PART('YEAR', aa.trans_date) = $ryear
              AND aa.is_posted = 't' AND cc.coatid >= 4
            GROUP BY bb.coaid, cc.coacode, cc.coaname, mycoa, dd.coatype, bulan, cc.coatid
            ORDER BY cc.coacode";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
      $tpl->assign('row', '');

    $arr = array();
    while (!$rs->EOF) {
      $arr[$rs->fields['mycoa']][$rs->fields['bulan']] = $rs->fields;

      $rs->MoveNext();
    }

    $myincome = '';
    $noo = 0;
    foreach ($arr as $arr_mycoa => $row) {
      $mycoa = explode('||', $arr_mycoa);
      $jml_bln = '';
      $tot_amount = 0;

      if ($myincome != $mycoa[0]) // income
      {
        if ($noo > 0) {
          for ($j = 1; $j <= $rmonth; $j++)
            $jml_sub_bln .= '<td align="right"><b>'.$this->format_money($base, $tot_sub_bln_amount[$j]).'</b></td>';

          $tr_sub = '<tr>
                      <td><b>TOTAL '.$myprofit.'</b></td>
                      '.$jml_sub_bln.'
                      <td align="right"><b>'.$this->format_money($base, $tot_sub_amount).'</b></td>
                    </tr>
                    <tr><td colspan="{COLS}">&nbsp;</td></tr>';
        }

        $noo++;
        $myprofit = $mycoa[0] == 4 ? 'INCOME' : 'COST';
        $tot_sub_amount = 0;
        unset($tot_sub_bln_amount);
        $jml_sub_bln = '';
      } else // cost
        $tr_sub = '';

      for ($j = 1; $j <= $rmonth; $j++) {
        $income = $row[$j]['credit'] - $row[$j]['debet'];
        $cost = $row[$j]['debet'] - $row[$j]['credit'];

        if ($mycoa[0] == 4) {
          $amount = $income;
          $tot_income += $income;
          $tot_income_sub[$j] += $income;
        } else {
          $amount = $cost;
          $tot_cost += $cost;
          $tot_cost_sub[$j] += $cost;
        }

        $jml_bln .= '<td align="right">'.$this->format_money($base, $amount).'</td>';

        $tot_amount += $amount;
        $tot_sub_bln_amount[$j] += $amount;
        $tot_sub_amount += $amount;
      }

      $tpl->assignDynamic('row', array(
        'VCOA'      => $mycoa[1],
        'VBLN'      => $jml_bln,
        'VAMOUNT'   => $this->format_money($base, $tot_amount),
        'SUBTOT'    => $tr_sub,
      ));

      $myincome = $mycoa[0];

      $tpl->parseConcatDynamic('row');
    }

    for ($j = 1; $j <= $rmonth; $j++) {
      $jml_sub_bln .= '<td align="right"><b>'.$this->format_money($base, $tot_sub_bln_amount[$j]).'</b></td>';

      $sub_profit = $tot_income_sub[$j] - $tot_cost_sub[$j];
      $sub_profit_bln .= '<td align="right"><b>'.$this->format_money($base, $sub_profit).'</b></td>';
    }

    $tot_profit = $tot_income - $tot_cost;

              $header_print = $this->temp_kop_surat($base);
			$header_excel = $this->temp_kop_excel($base);
    $tpl->assign(array(
      'XLSLINK'     => str_replace('print.php', 'print_no_style.php', $_SERVER['REQUEST_URI']).'&is_excel=1',
      'VTAHUN'      => $ryear,
      'GPID'        => $gpid,
      'BSTYPE'      => ($tbtype == '') ? 'Detail' : 'Group',
      'BLN'         => $tr_bln,
      'COLS'        => $rmonth + 2,
      'MYPROFIT'    => $myprofit,
      'SUBTOT2'     => $jml_sub_bln,
      'MYSUBAMOUNT' => $this->format_money($base, $tot_sub_amount),
      'SUBTOT3'     => $sub_profit_bln,
      'SUBMYPROFIT' => $this->format_money($base, $tot_profit),
      'header_print' => ($is_excel != 1) ? $header_print : '',
      'header_excel' => ($is_excel == 1) ? $header_excel : ''
    ));

    $this->tpl = $tpl;
  } /*}}}*/

function sub_report_income_statment_group_range_monthi_old($base)
  {
    //$base->db->debug = true;
    $year = $this->get_var('ryear',date('Y'));
    $is_excel = $this->get_var('is_excel');
     if ($is_excel == 1)
    {
      /*echo"<script language='javascript'>window.alert('excel');</script>";*/
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=accrep_income_group_range_month_tahun_'.$year.'.xls');
      $tpl=$base->_get_tpl('accrep_income_group_range_month_printable.html');
      $this->no_format_money = true;
    }
    else
    {
      $tpl = $base->_get_tpl('income_statment_group_range_month_baru.html');
    }
      $tpl->defineDynamicBlock('row');
      $tpl->defineDynamicBlock('bulan');
      
    
    
    
    $tbtype = $this->get_var('tbtype');
    
    $tpl->assign(array(
      'VTAHUN' => $year,
      'BSTYPE' => ($tbtype == '')? 'Detail' : 'Group',
    ));

/*    $sql = "-- TUTUP KEPALA LAMA (level 1)
        (SELECT yy.level, yy.coaid, 
            -- COALESCE(yy.parent_coaid, 0) as parent, 
            (CASE WHEN yy.level = 2 THEN  -- (Ubah level 2 supaya mengikut ke level 1 yang baru)
                  (CASE WHEN SUBSTR(yy.coacode, 1, 2) IN ('41','42','43') THEN 1      -- pendapatan operasional
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('51','52') THEN 2       -- beban operasional
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('53') THEN 4          -- beban usaha
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('44','54') THEN 5       -- lain lain
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('57') THEN 7          -- depresisai
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('55','56') THEN 9       -- pajak
                   END)
                ELSE COALESCE(yy.parent_coaid, 0)  -- (level 3 ke bawah ngga perlu diubah)
                END) as parent,
            yy.coacode, yy.coaname, 
            SUM(zz.credit - zz.debet) as amount,
            sum(CASE WHEN DATE_PART('month', zz.trans_date) = '1'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as jan,
            sum(CASE WHEN DATE_PART('month', zz.trans_date) = '2'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as feb,
                sum(CASE WHEN DATE_PART('month', zz.trans_date) = '3'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as mar,
                sum(CASE WHEN DATE_PART('month', zz.trans_date) = '4'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as apr,
                sum(CASE WHEN DATE_PART('month', zz.trans_date) = '5'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as mei,
                 sum(CASE WHEN DATE_PART('month', zz.trans_date) = '6'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as jun,
                 sum(CASE WHEN DATE_PART('month', zz.trans_date) = '7'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as jul,
                 sum(CASE WHEN DATE_PART('month', zz.trans_date) = '8'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as ags,
                 sum(CASE WHEN DATE_PART('month', zz.trans_date) = '9'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as sep,
                 sum(CASE WHEN DATE_PART('month', zz.trans_date) = '10'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as okt,
                 sum(CASE WHEN DATE_PART('month', zz.trans_date) = '11'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as nov,
                 sum(CASE WHEN DATE_PART('month', zz.trans_date) = '12'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as des
            /*SUM(CASE WHEN yy.coatid = 4 THEN 
                  zz.credit - zz.debet
                ELSE
                  zz.debet - zz.credit
              END) as amount
        FROM gl_coa yy 
           LEFT JOIN
            (SELECT bb.coaid, bb.debet, bb.credit,bb.trans_date
             FROM gl_trans aa,
                gl_transdetail bb,
                gl_coa cc
             WHERE bb.coaid = cc.coaid AND aa.gltid = bb.gltid AND 
                TO_CHAR(aa.trans_date,'yyyy') = '".$year."' AND 
                aa.is_posted = 't' AND cc.coatid >= 4) zz ON yy.coaid = zz.coaid
        WHERE yy.coatid >= 4 AND COALESCE(yy.parent_coaid, 0) <> 0 AND yy.is_valid = 't'
        GROUP BY yy.level, yy.coaid, COALESCE(yy.parent_coaid, 0), yy.coacode, yy.coaname
        ORDER BY yy.coacode)
        
        -- GENERATE KEPALA BARU (level 1)
        UNION ALL
        (SELECT 1, 1, 0 as parent, 'A', 'Pendapatan Operasional', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 2, 0 as parent, 'B', 'Beban Operasional', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 3, 0 as parent, 'C', 'Laba Kotor', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 4, 0 as parent, 'D', 'Beban Usaha', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 5, 0 as parent, 'E', 'Pendapatan / Beban Lain-lain', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 6, 0 as parent, 'F', 'EBITDA', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 7, 0 as parent, 'G', 'Depresiasi', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 8, 0 as parent, 'H', 'EBIT', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 9, 0 as parent, 'I', 'Beban Pajak', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 10, 0 as parent, 'J', 'Laba Setelah Pajak', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        ";*/

   $sql = "-- TUTUP KEPALA LAMA (level 1)
        (SELECT yy.level, yy.coaid, 
            -- COALESCE(yy.parent_coaid, 0) as parent, 
            (CASE WHEN yy.level = 2 THEN  -- (Ubah level 2 supaya mengikut ke level 1 yang baru)
                  (CASE WHEN SUBSTR(yy.coacode, 1, 2) IN ('41','42','43','45') THEN 1      -- pendapatan operasional
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('51','52') THEN 2       -- beban operasional
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('53') THEN 4          -- beban usaha
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('44','54') THEN 5       -- lain lain
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('57') THEN 7          -- depresisai
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('55','56') THEN 9       -- pajak
                   END)
                ELSE COALESCE(yy.parent_coaid, 0)  -- (level 3 ke bawah ngga perlu diubah)
                END) as parent,
            yy.coacode, yy.coaname, 
            SUM(zz.credit - zz.debet) as amount,
            sum(CASE WHEN zz.trans_date = '1'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as jan,
            sum(CASE WHEN zz.trans_date = '2'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as feb,
                sum(CASE WHEN zz.trans_date = '3'
                THEN (zz.credit - zz.debet) 
                ELSE 0 END) as mar,
                sum(CASE WHEN zz.trans_date = '4'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as apr,
                sum(CASE WHEN zz.trans_date = '5'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as mei,
                 sum(CASE WHEN zz.trans_date = '6'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as jun,
                 sum(CASE WHEN zz.trans_date = '7'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as jul,
                 sum(CASE WHEN zz.trans_date = '8'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as ags,
                 sum(CASE WHEN zz.trans_date = '9'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as sep,
                 sum(CASE WHEN zz.trans_date = '10'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as okt,
                 sum(CASE WHEN zz.trans_date = '11'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as nov,
                 sum(CASE WHEN zz.trans_date = '12'
                THEN zz.credit - zz.debet 
                ELSE 0 END) as des
            
            /*SUM(CASE WHEN yy.coatid = 4 THEN 
                  zz.credit - zz.debet
                ELSE
                  zz.debet - zz.credit
              END) as amount*/
        FROM gl_coa yy 
           LEFT JOIN
            (SELECT bb.coaid, bb.debet, bb.credit,date_part('month',aa.trans_date) as trans_date
             FROM gl_trans aa,
                gl_transdetail bb,
                gl_coa cc
             WHERE bb.coaid = cc.coaid AND aa.gltid = bb.gltid AND 
                TO_CHAR(aa.trans_date,'yyyy') = '".$year."' AND 
                aa.is_posted = 't' AND cc.coatid >= 4) zz ON yy.coaid = zz.coaid
        WHERE yy.coatid >= 4 AND COALESCE(yy.parent_coaid, 0) <> 0 AND yy.is_valid = 't'
        GROUP BY yy.level, yy.coaid, COALESCE(yy.parent_coaid, 0), yy.coacode, yy.coaname
        ORDER BY yy.coacode)
        
        -- GENERATE KEPALA BARU (level 1)
       UNION ALL
        (SELECT 1, 1, 0 as parent, 'A', 'Pendapatan Operasional', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 2, 0 as parent, 'B', 'Beban Operasional', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 3, 0 as parent, 'C', 'Laba Kotor', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 4, 0 as parent, 'D', 'Beban Usaha', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 5, 0 as parent, 'E', 'Pendapatan / Beban Lain-lain', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 6, 0 as parent, 'F', 'EBITDA', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 7, 0 as parent, 'G', 'Depresiasi', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 8, 0 as parent, 'H', 'EBIT', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 9, 0 as parent, 'I', 'Beban Pajak', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        UNION ALL
        (SELECT 1, 10, 0 as parent, 'J', 'Laba Setelah Pajak', 0 as amount,0 as jan,0 as feb,0 as mar,0 as apr,0 as mei,0 as jun,0 as jul,0 as ags,0 as sep,0 as okt,0 as nov,0 as des)
        ";   

     /*   $sql = "-- TUTUP KEPALA LAMA (level 1)
        (SELECT yy.level, yy.coaid, 
            -- COALESCE(yy.parent_coaid, 0) as parent, 
            (CASE WHEN yy.level = 2 THEN  -- (Ubah level 2 supaya mengikut ke level 1 yang baru)
                  (CASE WHEN SUBSTR(yy.coacode, 1, 2) IN ('41','42','43') THEN 1      -- pendapatan operasional
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('51','52') THEN 2       -- beban operasional
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('53') THEN 4          -- beban usaha
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('44','54') THEN 5       -- lain lain
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('57') THEN 7          -- depresisai
                      WHEN SUBSTR(yy.coacode, 1, 2) IN ('55','56') THEN 9       -- pajak
                   END)
                ELSE COALESCE(yy.parent_coaid, 0)  -- (level 3 ke bawah ngga perlu diubah)
                END) as parent,
            yy.coacode, yy.coaname, 
            SUM(zz.credit - zz.debet) as amount
            
            /*SUM(CASE WHEN yy.coatid = 4 THEN 
                  zz.credit - zz.debet
                ELSE
                  zz.debet - zz.credit
              END) as amount
        FROM gl_coa yy 
           LEFT JOIN
            (SELECT bb.coaid, bb.debet, bb.credit
             FROM gl_trans aa,
                gl_transdetail bb,
                gl_coa cc
             WHERE bb.coaid = cc.coaid AND aa.gltid = bb.gltid AND 
                (DATE(aa.trans_date) BETWEEN '01-02-2015' AND '28-02-2015') AND 
                aa.is_posted = 't' AND cc.coatid >= 4) zz ON yy.coaid = zz.coaid
        WHERE yy.coatid >= 4 AND COALESCE(yy.parent_coaid, 0) <> 0 AND yy.is_valid = 't'
        GROUP BY yy.level, yy.coaid, COALESCE(yy.parent_coaid, 0), yy.coacode, yy.coaname
        ORDER BY yy.coacode)
        
        -- GENERATE KEPALA BARU (level 1)
        UNION ALL
        (SELECT 1, 1, 0 as parent, 'A', 'Pendapatan Operasional', 0 as amount)
        UNION ALL
        (SELECT 1, 2, 0 as parent, 'B', 'Beban Operasional', 0 as amount)
        UNION ALL
        (SELECT 1, 3, 0 as parent, 'C', 'Laba Kotor', 0 as amount)
        UNION ALL
        (SELECT 1, 4, 0 as parent, 'D', 'Beban Usaha', 0 as amount)
        UNION ALL
        (SELECT 1, 5, 0 as parent, 'E', 'Pendapatan / Beban Lain-lain', 0 as amount)
        UNION ALL
        (SELECT 1, 6, 0 as parent, 'F', 'EBITDA', 0 as amount)
        UNION ALL
        (SELECT 1, 7, 0 as parent, 'G', 'Depresiasi', 0 as amount)
        UNION ALL
        (SELECT 1, 8, 0 as parent, 'H', 'EBIT', 0 as amount)
        UNION ALL
        (SELECT 1, 9, 0 as parent, 'I', 'Beban Pajak', 0 as amount)
        UNION ALL
        (SELECT 1, 10, 0 as parent, 'J', 'Laba Setelah Pajak', 0 as amount)
        "; */


  // echo"<pre>".$sql."</pre>";    
    $rs = $base->dbquery($sql);
    
    $mydata = array();

       

        
    while(!$rs->EOF)
    {
      $detail = array();
      $detail['coacode']  = $rs->fields['coacode'];
      $detail['coaname']  = $rs->fields['coaname'];
      $detail['amount']   = $rs->fields['amount'];
      $detail['jan']      = $rs->fields['jan'];
      $detail['feb']      = $rs->fields['feb'];
      $detail['mar']      = $rs->fields['mar'];
      $detail['apr']      = $rs->fields['apr'];
      $detail['mei']      = $rs->fields['mei'];
      $detail['jun']      = $rs->fields['jun'];
      $detail['jul']      = $rs->fields['jul'];
      $detail['ags']      = $rs->fields['ags'];
      $detail['sep']      = $rs->fields['sep'];
      $detail['okt']      = $rs->fields['okt'];
      $detail['nov']      = $rs->fields['nov'];
      $detail['des']      = $rs->fields['des'];

        
      $mydata[$rs->fields['level']][$rs->fields['parent']][$rs->fields['coaid']] = $detail;
      
      $rs->movenext();
    }   
    
    ksort($mydata);
    
    /*echo '<pre>';
    print_r($mydata);
    echo '</pre>';*/
    
    $total = array();
    $totaljan = array();
    $totalfeb = array();
    $totalmar = array();
    $totalapr = array();
    $totalmei = array();
    $totaljun = array();
    $totaljul = array();
    $totalags = array();
    $totalsep = array();
    $totalokt = array();
    $totalnov = array();
    $totaldes = array();  
   
    $total_sub = 0;
    $totalsubjan = 0;

    $bulan = $base->dbquery("SELECT date_part('month',NOW()) as bulan, date_part('year',NOW()) as tahun");
    
      if($year < $bulan->fields['tahun'])
      {
        $tpl->assign(array(
        'cek1' => '',
        'cek2' => '',
        'cek3' => '',
        'cek4' => '',
        'cek5' => '',
        'cek6' => '',
        'cek7' => '',
        'cek8' => '',
        'cek9' => '',
        'cek10' => '',
        'cek11' => '',
        'cek12' => '',
        'width' => 'width="120%"',
        ));
      }
      elseif($year == $bulan->fields['tahun'])
      {
        if($bulan->fields['bulan'] == '1')
        {
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => 'style="display:none;"',
          'cek3' => 'style="display:none;"',
          'cek4' => 'style="display:none;"',
          'cek5' => 'style="display:none;"',
          'cek6' => 'style="display:none;"',
          'cek7' => 'style="display:none;"',
          'cek8' => 'style="display:none;"',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="100%"',
          ));
        }
        elseif($bulan->fields['bulan'] == '2')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => 'style="display:none;"',
          'cek4' => 'style="display:none;"',
          'cek5' => 'style="display:none;"',
          'cek6' => 'style="display:none;"',
          'cek7' => 'style="display:none;"',
          'cek8' => 'style="display:none;"',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="100%"',
          ));
        }
        elseif($bulan->fields['bulan'] == '3')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => 'style="display:none;"',
          'cek5' => 'style="display:none;"',
          'cek6' => 'style="display:none;"',
          'cek7' => 'style="display:none;"',
          'cek8' => 'style="display:none;"',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="100%"',
          ));
        }
        elseif($bulan->fields['bulan'] == '4')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => 'style="display:none;"',
          'cek6' => 'style="display:none;"',
          'cek7' => 'style="display:none;"',
          'cek8' => 'style="display:none;"',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="100%"',
          ));
        }
        elseif($bulan->fields['bulan'] == '5')
        {
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => 'style="display:none;"',
          'cek7' => 'style="display:none;"',
          'cek8' => 'style="display:none;"',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="100%"',
          ));
        }
        elseif($bulan->fields['bulan'] == '6')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => '',
          'cek7' => 'style="display:none;"',
          'cek8' => 'style="display:none;"',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="110%"',
          ));
        }
        elseif($bulan->fields['bulan'] == '7')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => '',
          'cek7' => '',
          'cek8' => 'style="display:none;"',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="110%"',
          ));
        }
        elseif($bulan->fields['bulan'] == '8')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => '',
          'cek7' => '',
          'cek8' => '',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="120%"',
          ));
        }
        elseif($bulan->fields['bulan'] == '9')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => '',
          'cek7' => '',
          'cek8' => '',
          'cek9' => '',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="120%"',
          ));
        }
         elseif($bulan->fields['bulan'] == '10')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => '',
          'cek7' => '',
          'cek8' => '',
          'cek9' => '',
          'cek10' => '',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="120%"',
          ));
        }
         elseif($bulan->fields['bulan'] == '11')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => '',
          'cek7' => '',
          'cek8' => '',
          'cek9' => '',
          'cek10' => '',
          'cek11' => '',
          'cek12' => 'style="display:none;"',
           'width' => 'width="120%"',
          ));
        }
         elseif($bulan->fields['bulan'] == '12')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => '',
          'cek7' => '',
          'cek8' => '',
          'cek9' => '',
          'cek10' => '',
          'cek11' => '',
          'cek12' => '',
           'width' => 'width="120%"',
          ));
        }
      }
      elseif($year > $bulan->fields['tahun'])
      {
        if($bulan->fields['bulan']== '1')
        {
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => 'style="display:none;"',
          'cek3' => 'style="display:none;"',
          'cek4' => 'style="display:none;"',
          'cek5' => 'style="display:none;"',
          'cek6' => 'style="display:none;"',
          'cek7' => 'style="display:none;"',
          'cek8' => 'style="display:none;"',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="100%"',
          ));
        }
        elseif($bulan->fields['bulan']== '2')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => 'style="display:none;"',
          'cek4' => 'style="display:none;"',
          'cek5' => 'style="display:none;"',
          'cek6' => 'style="display:none;"',
          'cek7' => 'style="display:none;"',
          'cek8' => 'style="display:none;"',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="100%"',
          ));
        }
        elseif($bulan->fields['bulan']== '3')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => 'style="display:none;"',
          'cek5' => 'style="display:none;"',
          'cek6' => 'style="display:none;"',
          'cek7' => 'style="display:none;"',
          'cek8' => 'style="display:none;"',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="100%"',
          ));
        }
        elseif($bulan->fields['bulan']== '4')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => 'style="display:none;"',
          'cek6' => 'style="display:none;"',
          'cek7' => 'style="display:none;"',
          'cek8' => 'style="display:none;"',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="100%"',
          ));
        }
        elseif($bulan->fields['bulan']== '5')
        {
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => 'style="display:none;"',
          'cek7' => 'style="display:none;"',
          'cek8' => 'style="display:none;"',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="100%"',
          ));
        }
        elseif($bulan->fields['bulan']== '6')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => '',
          'cek7' => 'style="display:none;"',
          'cek8' => 'style="display:none;"',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="110%"',
          ));
        }
        elseif($bulan->fields['bulan']== '7')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => '',
          'cek7' => '',
          'cek8' => 'style="display:none;"',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="110%"',
          ));
        }
        elseif($bulan->fields['bulan']== '8')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => '',
          'cek7' => '',
          'cek8' => '',
          'cek9' => 'style="display:none;"',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="120%"',
          ));
        }
        elseif($bulan->fields['bulan']== '9')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => '',
          'cek7' => '',
          'cek8' => '',
          'cek9' => '',
          'cek10' => 'style="display:none;"',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="120%"',
          ));
        }
         elseif($bulan->fields['bulan']== '10')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => '',
          'cek7' => '',
          'cek8' => '',
          'cek9' => '',
          'cek10' => '',
          'cek11' => 'style="display:none;"',
          'cek12' => 'style="display:none;"',
           'width' => 'width="120%"',
          ));
        }
         elseif($bulan->fields['bulan']== '11')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => '',
          'cek7' => '',
          'cek8' => '',
          'cek9' => '',
          'cek10' => '',
          'cek11' => '',
          'cek12' => 'style="display:none;"',
           'width' => 'width="120%"',
          ));
        }
         elseif($bulan->fields['bulan'] == '12')
        { 
          $tpl->assign(array( 
          'cek1' => '',
          'cek2' => '',
          'cek3' => '',
          'cek4' => '',
          'cek5' => '',
          'cek6' => '',
          'cek7' => '',
          'cek8' => '',
          'cek9' => '',
          'cek10' => '',
          'cek11' => '',
          'cek12' => '',
           'width' => 'width="120%"',
          ));
        }
      }
    

      
    
    // level 1
    foreach($mydata[1][0] as $type => $typename)
    { 
      $total[1] = 0;
              $totaljan[1] = 0;
              $totalfeb[1] = 0;
              $totalmar[1] = 0;
              $totalapr[1] = 0;
              $totalmei[1] = 0;
              $totaljun[1] = 0;
              $totaljul[1] = 0;
              $totalags[1] = 0;
              $totalsep[1] = 0;
              $totalokt[1] = 0;
              $totalnov[1] = 0;
              $totaldes[1] = 0;

     
      if($typename['coacode'] == 'C') 
      {
          $total_sub   = $total['A'] + $total['B']; 
          $totalsubjan = $totaljan['A'] + $totaljan['B'];
          $totalsubfeb = $totalfeb['A'] + $totalfeb['B'];
          $totalsubmar = $totalmar['A'] + $totalmar['B'];
          $totalsubapr = $totalapr['A'] + $totalapr['B'];
          $totalsubmei = $totalmei['A'] + $totalmei['B'];
          $totalsubjun = $totaljun['A'] + $totaljun['B'];
          $totalsubjul = $totaljul['A'] + $totaljul['B'];
          $totalsubags = $totalags['A'] + $totalags['B'];
          $totalsubsep = $totalsep['A'] + $totalsep['B'];
          $totalsubokt = $totalokt['A'] + $totalokt['B'];
          $totalsubnov = $totalnov['A'] + $totalnov['B'];
          $totalsubdes = $totaldes['A'] + $totaldes['B'];
      }
      elseif($typename['coacode'] == 'F')
      { 
          $total_sub   = $total['A'] + $total['B'] + $total['D'] + $total['E']; 
          $totalsubjan = $totaljan['A'] + $totaljan['B'] + $totaljan['D'] + $totaljan['E'];
          $totalsubfeb = $totalfeb['A'] + $totalfeb['B'] + $totalfeb['D'] + $totalfeb['E'];
          $totalsubmar = $totalmar['A'] + $totalmar['B'] + $totalmar['D'] + $totalmar['E'];
          $totalsubapr = $totalapr['A'] + $totalapr['B'] + $totalapr['D'] + $totalapr['E'];
          $totalsubmei = $totalmei['A'] + $totalmei['B'] + $totalmei['D'] + $totalmei['E'];
          $totalsubjun = $totaljun['A'] + $totaljun['B'] + $totaljun['D'] + $totaljun['E'];
          $totalsubjul = $totaljul['A'] + $totaljul['B'] + $totaljul['D'] + $totaljul['E'];
          $totalsubags = $totalags['A'] + $totalags['B'] + $totalags['D'] + $totalags['E'];
          $totalsubsep = $totalsep['A'] + $totalsep['B'] + $totalsep['D'] + $totalsep['E'];
          $totalsubokt = $totalokt['A'] + $totalokt['B'] + $totalokt['D'] + $totalokt['E'];
          $totalsubnov = $totalnov['A'] + $totalnov['B'] + $totalnov['D'] + $totalnov['E'];
          $totalsubdes = $totaldes['A'] + $totaldes['B'] + $totaldes['D'] + $totaldes['E'];
      }
      elseif($typename['coacode'] == 'H')  
      { 
          $total_sub   = $total['A'] + $total['B'] + $total['D'] + $total['E'] +  $total['G']; 
          $totalsubjan = $totaljan['A'] + $totaljan['B'] + $totaljan['D'] + $totaljan['E'] + $totaljan['G'];
          $totalsubfeb = $totalfeb['A'] + $totalfeb['B'] + $totalfeb['D'] + $totalfeb['E'] + $totalfeb['G'];
          $totalsubmar = $totalmar['A'] + $totalmar['B'] + $totalmar['D'] + $totalmar['E'] + $totalmar['G'];
          $totalsubapr = $totalapr['A'] + $totalapr['B'] + $totalapr['D'] + $totalapr['E'] + $totalapr['G'];
          $totalsubmei = $totalmei['A'] + $totalmei['B'] + $totalmei['D'] + $totalmei['E'] + $totalmei['G'];
          $totalsubjun = $totaljun['A'] + $totaljun['B'] + $totaljun['D'] + $totaljun['E'] + $totaljun['G'];
          $totalsubjul = $totaljul['A'] + $totaljul['B'] + $totaljul['D'] + $totaljul['E'] + $totaljul['G'];
          $totalsubags = $totalags['A'] + $totalags['B'] + $totalags['D'] + $totalags['E'] + $totalags['G'];
          $totalsubsep = $totalsep['A'] + $totalsep['B'] + $totalsep['D'] + $totalsep['E'] + $totalsep['G'];
          $totalsubokt = $totalokt['A'] + $totalokt['B'] + $totalokt['D'] + $totalokt['E'] + $totalokt['G'];
          $totalsubnov = $totalnov['A'] + $totalnov['B'] + $totalnov['D'] + $totalnov['E'] + $totalnov['G'];
          $totalsubdes = $totaldes['A'] + $totaldes['B'] + $totaldes['D'] + $totaldes['E'] + $totaldes['G'];  
      }
      elseif($typename['coacode'] == 'J')
      { 
          $total_sub   = $total['A'] + $total['B'] + $total['D'] + $total['E'] + $total['G'] + $total['I']; 
          $totalsubjan = $totaljan['A'] + $totaljan['B'] + $totaljan['D'] + $totaljan['E'] + $totaljan['G'] + $totaljan['I'];
          $totalsubfeb = $totalfeb['A'] + $totalfeb['B'] + $totalfeb['D'] + $totalfeb['E'] + $totalfeb['G'] + $totalfeb['I'];
          $totalsubmar = $totalmar['A'] + $totalmar['B'] + $totalmar['D'] + $totalmar['E'] + $totalmar['G'] + $totalmar['I'];
          $totalsubapr = $totalapr['A'] + $totalapr['B'] + $totalapr['D'] + $totalapr['E'] + $totalapr['G'] + $totalapr['I'];
          $totalsubmei = $totalmei['A'] + $totalmei['B'] + $totalmei['D'] + $totalmei['E'] + $totalmei['G'] + $totalmei['I'];
          $totalsubjun = $totaljun['A'] + $totaljun['B'] + $totaljun['D'] + $totaljun['E'] + $totaljun['G'] + $totaljun['I'];
          $totalsubjul = $totaljul['A'] + $totaljul['B'] + $totaljul['D'] + $totaljul['E'] + $totaljul['G'] + $totaljul['I'];
          $totalsubags = $totalags['A'] + $totalags['B'] + $totalags['D'] + $totalags['E'] + $totalags['G'] + $totalags['I'];
          $totalsubsep = $totalsep['A'] + $totalsep['B'] + $totalsep['D'] + $totalsep['E'] + $totalsep['G'] + $totalsep['I'];
          $totalsubokt = $totalokt['A'] + $totalokt['B'] + $totalokt['D'] + $totalokt['E'] + $totalokt['G'] + $totalokt['I'];
          $totalsubnov = $totalnov['A'] + $totalnov['B'] + $totalnov['D'] + $totalnov['E'] + $totalnov['G'] + $totalnov['I'];
          $totalsubdes = $totaldes['A'] + $totaldes['B'] + $totaldes['D'] + $totaldes['E'] + $totaldes['G'] + $totaldes['I']; 
      }
      else 
      {
          $total_sub   = '';
          $totalsubjan = '';
          $totalsubjan = '';
          $totalsubfeb = '';
          $totalsubmar = '';
          $totalsubapr = '';
          $totalsubmei = '';
          $totalsubjun = '';
          $totalsubjul = '';
          $totalsubags = '';
          $totalsubsep = '';
          $totalsubokt = '';
          $totalsubnov = '';
          $totalsubdes = '';
      }
      
      
      $tpl->assignDynamic('row', array(
        'STRONGFONT'=>  'strongfont', //(count($mydata[2][$type]) == 0) ? '' : 'strongfont', 
        'VCOA'    => $typename['coacode'].'. '.$typename['coaname'],
        'VAMOUNT'   => /*($total_sub!='')*/ in_array($typename['coacode'],array('C','F','H','J')) ? $this->format_money($base,$total_sub) : '',
        'jan' => in_array($typename['coacode'],array('C','F','H','J')) ? $this->format_money($base,$totalsubjan) : '',
        'feb' => in_array($typename['coacode'],array('C','F','H','J')) ? $this->format_money($base,$totalsubfeb) : '', 
        'mar' => in_array($typename['coacode'],array('C','F','H','J')) ? $this->format_money($base,$totalsubmar) : '', 
        'apr' => in_array($typename['coacode'],array('C','F','H','J')) ? $this->format_money($base,$totalsubapr) : '', 
        'mei' => in_array($typename['coacode'],array('C','F','H','J')) ? $this->format_money($base,$totalsubmei) : '', 
        'jun' => in_array($typename['coacode'],array('C','F','H','J')) ? $this->format_money($base,$totalsubjun) : '',                                                                                 
        'jul' => in_array($typename['coacode'],array('C','F','H','J')) ? $this->format_money($base,$totalsubjul) : '',                                                                                  
        'ags' => in_array($typename['coacode'],array('C','F','H','J')) ? $this->format_money($base,$totalsubags) : '',                                                                                  
        'sep' => in_array($typename['coacode'],array('C','F','H','J')) ? $this->format_money($base,$totalsubsep) : '',                                                                                 
        'okt' => in_array($typename['coacode'],array('C','F','H','J')) ? $this->format_money($base,$totalsubokt) : '',                                                                                  
        'nov' => in_array($typename['coacode'],array('C','F','H','J')) ? $this->format_money($base,$totalsubnov) : '',                                                                                  
        'des' => in_array($typename['coacode'],array('C','F','H','J')) ? $this->format_money($base,$totalsubdes) : '',  
    
      ));
      $tpl->parseConcatDynamic('row');  
                   
      
      // level 2
      if(is_array($mydata[2][$type]))
      {
        foreach($mydata[2][$type] as $type2 => $typename2)
        { 
          $total[2] = 0;
          $totaljan[2] = 0;
              $totalfeb[2] = 0;
              $totalmar[2] = 0;
              $totalapr[2] = 0;
              $totalmei[2] = 0;
              $totaljun[2] = 0;
              $totaljul[2] = 0;
              $totalags[2] = 0;
              $totalsep[2] = 0;
              $totalokt[2] = 0;
              $totalnov[2] = 0;
              $totaldes[2] = 0;

          $tab2 = '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
          $tpl->assignDynamic('row', array(
            'STRONGFONT'=> (count($mydata[3][$type2]) == 0) ? '' : 'strongfont', 
            'VCOA'    => $typename2['coaname'],
            'VAMOUNT'   => (count($mydata[3][$type2]) == 0) ? $this->format_money($base,$typename2['amount']) : '',
            'jan' => '',
            'feb' => '',
            'mar' => '',
             'apr' => '',
             'mei' => '',
             'jun' => '',
             'jul' => '',
             'ags' => '',
             'sep' => '',
             'okt' => '',
             'nov' => '',
             'des' => '',
           
          ));
          $tpl->parseConcatDynamic('row');  
              $total[2] += $typename2['amount'];  
              $total[1] += $typename2['amount'];  

              $totaljan[1] += $typename2['jan'];
              $totalfeb[1] += $typename2['feb'];
              $totalmar[1] += $typename2['mar'];
              $totalapr[1] += $typename2['apr'];
              $totalmei[1] += $typename2['mei'];
              $totaljun[1] += $typename2['jun'];
              $totaljul[1] += $typename2['jul'];
              $totalags[1] += $typename2['ags'];
              $totalsep[1] += $typename2['sep'];
              $totalokt[1] += $typename2['okt'];
              $totalnov[1] += $typename2['nov'];
              $totaldes[1] += $typename2['des'];  

              $totaljan[2] += $typename2['jan'];
              $totalfeb[2] += $typename2['feb'];
              $totalmar[2] += $typename2['mar'];
              $totalapr[2] += $typename2['apr'];
              $totalmei[2] += $typename2['mei'];
              $totaljun[2] += $typename2['jun'];
              $totaljul[2] += $typename2['jul'];
              $totalags[2] += $typename2['ags'];
              $totalsep[2] += $typename2['sep'];
              $totalokt[2] += $typename2['okt'];
              $totalnov[2] += $typename2['nov'];
              $totaldes[2] += $typename2['des'];

              
          // level 3
          if(is_array($mydata[3][$type2]))
          {
            foreach($mydata[3][$type2] as $type3 => $typename3)
            { 
              $total[3] = 0;
              $totaljan[3] = 0;
              $totalfeb[3] = 0;
              $totalmar[3] = 0;
              $totalapr[3] = 0;
              $totalmei[3] = 0;
              $totaljun[3] = 0;
              $totaljul[3] = 0;
              $totalags[3] = 0;
              $totalsep[3] = 0;
              $totalokt[3] = 0;
              $totalnov[3] = 0;
              $totaldes[3] = 0;
              $tab3 = $tab2.'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
                
              if ($tbtype != 'group') {
                $tpl->assignDynamic('row', array(
                  'STRONGFONT'=> (count($mydata[4][$type3]) == 0) ? '' : 'strongfont', 
                  'VCOA'    => $typename3['coaname'],
                  'VAMOUNT'   => (count($mydata[4][$type3]) == 0) ? $this->format_money($base,$typename3['amount']) : '', 
                  'jan'       =>(count($mydata[4][$type3]) == 0) ? $this->format_money($base,$typename3['jan']) : '',
                  'feb' => (count($mydata[4][$type3]) == 0) ? $this->format_money($base,$typename3['feb']) : '',
                  'mar' => (count($mydata[4][$type3]) == 0) ? $this->format_money($base,$typename3['mar']) : '',
                  'apr' => (count($mydata[4][$type3]) == 0) ? $this->format_money($base,$typename3['apr']) : '',
                  'mei' => (count($mydata[4][$type3]) == 0) ? $this->format_money($base,$typename3['mei']) : '',
                  'jun' => (count($mydata[4][$type3]) == 0) ? $this->format_money($base,$typename3['jun']) : '',
             'jul' => (count($mydata[4][$type3]) == 0) ? $this->format_money($base,$typename3['jul']) : '',
             'ags' => (count($mydata[4][$type3]) == 0) ? $this->format_money($base,$typename3['ags']) : '',
             'sep' => (count($mydata[4][$type3]) == 0) ? $this->format_money($base,$typename3['sep']) : '',
             'okt' => (count($mydata[4][$type3]) == 0) ? $this->format_money($base,$typename3['okt']) : '',
             'nov' => (count($mydata[4][$type3]) == 0) ? $this->format_money($base,$typename3['nov']) : '',
             'des' => (count($mydata[4][$type3]) == 0) ? $this->format_money($base,$typename3['des']) : '',
                
                  
                ));
                $tpl->parseConcatDynamic('row');  
              }
              $total[3] += $typename3['amount']; 
              $total[2] += $typename3['amount'];  
              $total[1] += $typename3['amount']; 

              $totaljan[1] += $typename3['jan'];
              $totalfeb[1] += $typename3['feb'];
              $totalmar[1] += $typename3['mar'];
              $totalapr[1] += $typename3['apr'];
              $totalmei[1] += $typename3['mei'];
              $totaljun[1] += $typename3['jun'];
              $totaljul[1] += $typename3['jul'];
              $totalags[1] += $typename3['ags'];
              $totalsep[1] += $typename3['sep'];
              $totalokt[1] += $typename3['okt'];
              $totalnov[1] += $typename3['nov'];
              $totaldes[1] += $typename3['des'];  

              $totaljan[2] += $typename3['jan']; 
              $totalfeb[2] += $typename3['feb'];
              $totalmar[2] += $typename3['mar'];
              $totalapr[2] += $typename3['apr'];
              $totalmei[2] += $typename3['mei'];
              $totaljun[2] += $typename3['jun'];
              $totaljul[2] += $typename3['jul'];
              $totalags[2] += $typename3['ags'];
              $totalsep[2] += $typename3['sep'];
              $totalokt[2] += $typename3['okt'];
              $totalnov[2] += $typename3['nov'];
              $totaldes[2] += $typename3['des'];

              $totaljan[3] += $typename3['jan']; 
              $totalfeb[3] += $typename3['feb'];
              $totalmar[3] += $typename3['mar'];
              $totalapr[3] += $typename3['apr'];
              $totalmei[3] += $typename3['mei'];
              $totaljun[3] += $typename3['jun'];
              $totaljul[3] += $typename3['jul'];
              $totalags[3] += $typename3['ags'];
              $totalsep[3] += $typename3['sep'];
              $totalokt[3] += $typename3['okt'];
              $totalnov[3] += $typename3['nov'];
              $totaldes[3] += $typename3['des'];
             
             
            

                    
              // level 4
              if(is_array($mydata[4][$type3]))
              {
                foreach($mydata[4][$type3] as $type4 => $typename4)
                { 
                  $total[4] = 0;
                  $totaljan[4] = 0;
                  $totalfeb[4] = 0;
                  $totalmar[4] = 0;
                  $totalapr[4] = 0;
                  $totalmei[4] = 0;
                  $totaljun[4] = 0;
                  $totaljul[4] = 0;
                  $totalags[4] = 0;
                  $totalsep[4] = 0;
                  $totalokt[4] = 0;
                  $totalnov[4] = 0;
                  $totaldes[4] = 0;
                  $tab4 = $tab3.'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
                  
                  if ($tbtype != 'group') {
                    $tpl->assignDynamic('row', array(
                      'STRONGFONT'=> (count($mydata[5][$type4]) == 0) ? '' : 'strongfont', 
                      'VCOA'    => $typename4['coaname'],
                      'VAMOUNT'   => (count($mydata[5][$type4]) == 0) ? $this->format_money($base,$typename4['amount']) : '',
                        'jan'       =>(count($mydata[4][$type4]) == 0) ? $this->format_money($base,$typename4['jan']) : '',
                  'feb' => (count($mydata[5][$type4]) == 0) ? $this->format_money($base,$typename4['feb']) : '',
                  'mar' => (count($mydata[5][$type4]) == 0) ? $this->format_money($base,$typename4['mar']) : '',
                  'apr' => (count($mydata[5][$type4]) == 0) ? $this->format_money($base,$typename4['apr']) : '',
                  'mei' => (count($mydata[5][$type4]) == 0) ? $this->format_money($base,$typename4['mei']) : '',
                  'jun' => (count($mydata[5][$type4]) == 0) ? $this->format_money($base,$typename4['jun']) : '',
             'jul' => (count($mydata[5][$type4]) == 0) ? $this->format_money($base,$typename4['jul']) : '',
             'ags' => (count($mydata[5][$type4]) == 0) ? $this->format_money($base,$typename4['ags']) : '',
             'sep' => (count($mydata[5][$type4]) == 0) ? $this->format_money($base,$typename4['sep']) : '',
             'okt' => (count($mydata[5][$type4]) == 0) ? $this->format_money($base,$typename4['okt']) : '',
             'nov' => (count($mydata[5][$type4]) == 0) ? $this->format_money($base,$typename4['nov']) : '',
             'des' => (count($mydata[5][$type4]) == 0) ? $this->format_money($base,$typename4['des']) : '',
                      
                    ));
                    $tpl->parseConcatDynamic('row');
                  }
                  $total[4] += $typename4['amount'];
                  $total[3] += $typename4['amount'];    
                  $total[2] += $typename4['amount'];    
                  $total[1] += $typename4['amount'];

              $totaljan[1] += $typename4['jan'];
              $totalfeb[1] += $typename4['feb'];
              $totalmar[1] += $typename4['mar'];
              $totalapr[1] += $typename4['apr'];
              $totalmei[1] += $typename4['mei'];
              $totaljun[1] += $typename4['jun'];
              $totaljul[1] += $typename4['jul'];
              $totalags[1] += $typename4['ags'];
              $totalsep[1] += $typename4['sep'];
              $totalokt[1] += $typename4['okt'];
              $totalnov[1] += $typename4['nov'];
              $totaldes[1] += $typename4['des'];     

              $totaljan[2] += $typename4['jan'];              
              $totalfeb[2] += $typename4['feb'];
              $totalmar[2] += $typename4['mar'];
              $totalapr[2] += $typename4['apr'];
              $totalmei[2] += $typename4['mei'];
              $totaljun[2] += $typename4['jun'];
              $totaljul[2] += $typename4['jul'];
              $totalags[2] += $typename4['ags'];
              $totalsep[2] += $typename4['sep'];
              $totalokt[2] += $typename4['okt'];
              $totalnov[2] += $typename4['nov'];
              $totaldes[2] += $typename4['des'];

              $totaljan[3] += $typename4['jan'];
              $totalfeb[3] += $typename4['feb'];
              $totalmar[3] += $typename4['mar'];
              $totalapr[3] += $typename4['apr'];
              $totalmei[3] += $typename4['mei'];
              $totaljun[3] += $typename4['jun'];
              $totaljul[3] += $typename4['jul'];
              $totalags[3] += $typename4['ags'];
              $totalsep[3] += $typename4['sep'];
              $totalokt[3] += $typename4['okt'];
              $totalnov[3] += $typename4['nov'];
              $totaldes[3] += $typename4['des'];
              
              $totaljan[4] += $typename4['jan'];
              $totalfeb[4] += $typename4['feb'];
              $totalmar[4] += $typename4['mar'];
              $totalapr[4] += $typename4['apr'];
              $totalmei[4] += $typename4['mei'];
              $totaljun[4] += $typename4['jun'];
              $totaljul[4] += $typename4['jul'];
              $totalags[4] += $typename4['ags'];
              $totalsep[4] += $typename4['sep'];
              $totalokt[4] += $typename4['okt'];
              $totalnov[4] += $typename4['nov'];
              $totaldes[4] += $typename4['des'];
                    
                  // level 5
                  if(is_array($mydata[5][$type4]))
                  {
                    foreach($mydata[5][$type4] as $type5 => $typename5)
                    { 
                      $tab5 = $tab4.'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
                  
                      if ($tbtype != 'group') {
                        $tpl->assignDynamic('row', array(
                          'STRONGFONT'=> '', 
                          'VCOA'    => $typename5['coaname'],
                          'VAMOUNT'   => $this->format_money($base,$typename5['amount']),

                          
                        ));
                        $tpl->parseConcatDynamic('row');
                      }
                      
                      $total[4] += $typename5['amount'];  
                      $total[3] += $typename5['amount'];  
                      $total[2] += $typename5['amount'];  
                      $total[1] += $typename5['amount'];  
                    } 
                    if ($tbtype != 'group') {
                      $tpl->assignDynamic('row', array(
                        'STRONGFONT'=> 'totalfont', 
                        'VCOA'    => 'Jumlah '.$typename4['coaname'],
                        'VAMOUNT'   => $this->format_money($base,$total[4]),
                        
                      ));
                      $tpl->parseConcatDynamic('row');
                    }
                  }
                  
                  // total 3
                  if(isset($mydata[5][$type4]))
                  {           
                    $txt_jumlah = ($tbtype != 'group') ? 'Jumlah ' : '';
                    $tpl->assignDynamic('row', array(
                      'STRONGFONT'=> 'totalfont', 
                      'VCOA'    => $txt_jumlah.$typename4['coaname'],
                      'VAMOUNT'   => $this->format_money($base,$total[4]),
                      
                    ));
                    $tpl->parseConcatDynamic('row');
                  }
                  
                }
              }   
              
              // total 3
              if(isset($mydata[4][$type3]))
              {           
                $txt_jumlah = ($tbtype != 'group') ? 'Jumlah ' : '';
                $tpl->assignDynamic('row', array(
                  'STRONGFONT'=> 'totalfont', 
                  'VCOA'    => $txt_jumlah.$typename3['coaname'],
                  'VAMOUNT'   => $this->format_money($base,$total[3]),
                   'jan'       => $this->format_money($base,$totaljan[3]),
                  'feb' => $this->format_money($base,$totalfeb[3]),
                  'mar' => $this->format_money($base,$totalmar[3]),
                  'apr' => $this->format_money($base,$totalapr[3]),
                  'mei' => $this->format_money($base,$totalmei[3]),
                  'jun' => $this->format_money($base,$totaljun[3]),
             'jul' => $this->format_money($base,$totaljul[3]),
             'ags' => $this->format_money($base,$totalags[3]),
             'sep' =>$this->format_money($base,$totalsep[3]),
             'okt' => $this->format_money($base,$totalokt[3]),
             'nov' => $this->format_money($base,$totalnov[3]),
             'des' => $this->format_money($base,$totaldes[3]),
                
                ));
                $tpl->parseConcatDynamic('row');
              }
            } 
            
            // total 2
            if(isset($mydata[3][$type2]))
            {
              $tpl->assignDynamic('row', array(
                'STRONGFONT'=> 'totalfont', 
                'VCOA'    => 'Jumlah '.$typename2['coaname'],
                'VAMOUNT'   => $this->format_money($base,$total[2]),
                 'jan'       =>$this->format_money($base,$totaljan[2]),
                  'feb' => $this->format_money($base,$totalfeb[2]),
                  'mar' => $this->format_money($base,$totalmar[2]),
                  'apr' => $this->format_money($base,$totalapr[2]),
                  'mei' => $this->format_money($base,$totalmei[2]),
                  'jun' => $this->format_money($base,$totaljun[2]),
             'jul' => $this->format_money($base,$totaljul[2]),
             'ags' => $this->format_money($base,$totalags[2]),
             'sep' => $this->format_money($base,$totalsep[2]),
             'okt' => $this->format_money($base,$totalokt[2]),
             'nov' => $this->format_money($base,$totalnov[2]),
             'des' => $this->format_money($base,$totaldes[2]),
                
              ));
              $tpl->parseConcatDynamic('row');
            }
          }
          
        } 
      }
      
      $total['all'][$typename['coacode']] = $total[1];
      
      // total 1
      if(isset($mydata[2][$type]))
      {
       

        $tpl->assignDynamic('row', array(
          'STRONGFONT'=> 'totalfont', 
          'VCOA'    => 'Jumlah '.$typename['coaname'],
          'VAMOUNT'   => $this->format_money($base,$total[1]),
          'jan' =>$this->format_money($base,$totaljan[1])  ,
        'feb' => $this->format_money($base,$totalfeb[1]),
        'mar' => $this->format_money($base,$totalmar[1]),
        'apr' => $this->format_money($base,$totalapr[1]),
        'mei' => $this->format_money($base,$totalmei[1]),
        'jun' => $this->format_money($base,$totaljun[1]),
        'jul' => $this->format_money($base,$totaljul[1]),
        'ags' => $this->format_money($base,$totalags[1]),
        'sep' => $this->format_money($base,$totalsep[1]),
        'okt' => $this->format_money($base,$totalokt[1]),
        'nov' => $this->format_money($base,$totalnov[1]),
        'des' => $this->format_money($base,$totaldes[1]),
          
        ));
        


        $tpl->parseConcatDynamic('row');


      } 
      
      $total[$typename['coacode']]    = $total[1];
      $totaljan[$typename['coacode']] = $totaljan[1];
      $totalfeb[$typename['coacode']] = $totalfeb[1];
      $totalmar[$typename['coacode']] = $totalmar[1];
      $totalapr[$typename['coacode']] = $totalapr[1];
      $totalmei[$typename['coacode']] = $totalmei[1];
      $totaljun[$typename['coacode']] = $totaljun[1];
      $totaljul[$typename['coacode']] = $totaljul[1];
      $totalags[$typename['coacode']] = $totalags[1];
      $totalsep[$typename['coacode']] = $totalsep[1];
      $totalokt[$typename['coacode']] = $totalokt[1];
      $totalnov[$typename['coacode']] = $totalnov[1];
      $totaldes[$typename['coacode']] = $totaldes[1];
    //W  echo $total['A'] + $total['B'];
  //  echo 'TOTAL'.$typename['coacode'].' : '.$totaljan[1].'<br>';   
      // row kosong
      $tpl->assignDynamic('row', array(
        'STRONGFONT'=> 'totalfont', 
        'VCOA'    => '&nbsp;',
        'VAMOUNT'   => '',
        'jan' => '',
        'feb' => '',
        'mar' => '',
        'apr' => '',
        'mei' => '',
        'jun' => '',
        'jul' => '',
        'ags' => '',
        'sep' => '',
        'okt' => '',
        'nov' => '',
        'des' => '',
       
      ));
      $tpl->parseConcatDynamic('row');  
          
    }
    
    //echo '<pre>';
    //print_r($total['all']);
    //echo '</pre>';
      
    /*$tpl->assign(array(
      'VLABARUGI' => $this->format_money($base,$total['all']['400000'] - $total['all']['500000']),
    ));*/
      
    $this->tpl = $tpl;
  }

  function sub_report_overview_ledger_cf_d($base)/*{{{*/
  {
    // $base->db->debug = true;
    loadclass('dateparse');
    $is_excel = $this->get_var('is_excel');
    $coaid = $this->get_var('coaid',0);
    $coaid2 = $this->get_var('coaid2',0);
    $coacode = $base->dbGetOne("SELECT b.coacode FROM gl_coa b WHERE b.coaid=$coaid");
    $coacode2 = $base->dbGetOne("SELECT b.coacode FROM gl_coa b WHERE b.coaid=$coaid2");
    
    $coaname = $base->dbGetOne("SELECT b.coaname FROM gl_coa b WHERE b.coaid=$coaid");
    $coaname2 = $base->dbGetOne("SELECT b.coaname FROM gl_coa b WHERE b.coaid=$coaid2");
    
    $formatMoney = true;
    if($is_excel==1) {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
            "filename=Overview Ledger_{$startdate}_{$enddate}_{$coacode}-{$coaname}_{$coacode2}-{$coaname2}".'.xls');
      $formatMoney = false;
    }
    
    $method=$this->get_var('method');
    if($method=='dijamin')
      $tpl = $base->_get_tpl('accrep_overview_ledger_printable_cf_d_firm.html');
    else
      $tpl = $base->_get_tpl('accrep_overview_ledger_printable_cf_d.html');

    $tpl->defineDynamicBlock(array('row'));
    //$tpl = $base->_get_tpl('accrep_trial_balance.html');
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));    

    $startdate = $this->get_var('startdate',date('d-m-Y'));
    $enddate = $this->get_var('enddate',date('d-m-Y'));
    $gpid = $this->get_var('gpid'); 

    $tpl->Assign(array(
      'VTHN'   => $ryear,
      'VBLN'  => $rmonth,
      'SDATE' => $startdate,
      'EDATE' => $enddate,
      'SID'      => MYSID,
      'VCURR'      => '',
    ));

    //detail trans
    /*
    if($setup_link == '21')
    {
      $where =  "AND a.detailnote LIKE '%Payment By Cash%' AND aa.pay_type='1' ";
      $type2 = ",a1.pay_type";
      $join = "LEFT JOIN (
              SELECT ax.bpid,ax.regpid,ay.pay_type FROM bill_patient ax, bill_patient_payment ay WHERE ax.bpid=ay.bpid
            ) a1 on a1.regpid=a.regpid";
    }
    else if ($setup_link == '22')
    {
      $where = "AND a.detailnote LIKE '%AR Guarantor Payment%'";
      $type = ",(SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = aa.ifirm_id) as ifirm_name";
      $type2= ",a.ifirm_id";
    } 
    else
    {
      $where = "AND b.gttid=15 ";
    }
    */

    if($method=='cash')
    {
      $where = " AND b.gttid=15 AND ab.pay_type=1 ";
      // $wwhere2 = " AND b.pay_tipe = 1 ";
    }
    else if($method=='dijamin') 
    {
      $where = " AND b.gttid=21 ";
    }
    else if($method=='perorangan') 
    {
      $where = " AND b.gttid=61 ";
    }
    else if($method=='card') 
    {
      $where = " AND b.gttid=16 ";
    }
    else
    {
      $where = " AND a.gttid is null ";
    }

    $sql = "SELECT a.*,DATE(b.trans_date) AS tdate,b.description,
        c.coacode,c.coaname,c.default_debet, b.glcode 
        ,c.coatid,aa.no_rm,aa.nama as nama_pasien , (case when aa.is_inpatient is not true then 0 else 1 end) as is_inpatient
        ,ab.pay_type,(CASE WHEN aa.ifirm_id is null then '' ELSE (SELECT ifirm_name FROM insurance_firm WHERE ifirm_id=aa.ifirm_id) END) as ifirm_name
        FROM gl_transdetail a
        --add cv 070715
        LEFT JOIN ( 
          SELECT a.regpid,a.pid,format_rm(a.pid) as no_rm, CASE WHEN a.pid=0 THEN a.nama_bebas ELSE b.name_real END as nama, a.is_inpatient, a.ifirm_id
            FROM regpatient a
            , person b
            WHERE a.pid = b.pid
            GROUP BY a.regpid,a.pid,(CASE WHEN a.pid=0 THEN a.nama_bebas ELSE b.name_real END) ,a.is_inpatient,a.ifirm_id
        ) aa ON aa.regpid=a.regpid        
        JOIN gl_coa c ON (a.coaid=c.coaid)
        JOIN v_gl_trans b ON (a.gltid=b.gltid)
        LEFT JOIN (
          SELECT a.regpid,b.pay_type,b.bpayid
          FROM bill_patient a, bill_patient_payment b WHERE a.bpid=b.bpid $where2
          ) ab ON (ab.bpayid=b.reff_id)
        WHERE ---c.allow_post='t' AND 
        c.coacode BETWEEN
        '$coacode' AND '$coacode2' AND
        b.is_posted='t' 
        AND DATE(b.trans_date) BETWEEN '".dateparse::iddate2isodate($startdate)."' AND '".dateparse::iddate2isodate($enddate)."'
        $where
        ORDER BY aa.is_inpatient,aa.regpid,DATE(b.trans_date),a.gltid,a.gltdid
        ";
    $rs2 = $base->dbquery($sql);
    if ($rs2->EOF)
    {
      //TODO: finish it
      $tpl->Assign('row','');
    }
    else
    {
      $first_start = true;
      $is_inpatient_temp = '';
      while (!$rs2->EOF)
      {
        if ($first_start)
        {
          $first_start = false;
        }
        else
        {
          $balbegin = '';
        }
        $detailnote = $rs2->fields['detailnote'];
        $gltid = $rs2->fields['gltid'];
        $tdate = $rs2->fields['tdate'];
        $jocode = $rs2->fields['jocode'];

        if ($rs2->fields['default_debet'] == 't')
        {
          $val = $rs2->fields['debet'] - $rs2->fields['credit'];
        }
        else
        {
          $val = $rs2->fields['credit'] - $rs2->fields['debet'];
        }

        if($is_inpatient_temp!=$rs2->fields['is_inpatient'])
        {
          if($setup_link<>'27')
            $thead = ($rs2->fields['is_inpatient'] == '1') ? '<tr><td colspan=8 style="background-color:#ccc;"><b>RAWAT INAP</b></td></tr>' : '<tr><td colspan=8 style="background-color:#ccc;"><b>RAWAT JALAN</b></td></tr>';
          else
            $thead = "";
        } 
        else 
        {
          $thead = "";
        }




        $tpl->assignDynamic('row', array(
          'VCOA'  => $rs2->fields['coacode'],
          'VDESC' => $rs2->fields['coaname'],
          'BALBEGIN' => $balbegin,
          'BALEND' => $realbalend,
          'BBAL'  => $this->format_money($base,$bb),
          'EB'    => $this->format_money($base,$eb),
          //'GLTID'   => $rs2->fields['glcode'],
    'GLTID'   => '<a href="?mod=accounting_noheader&cmd=edit_trans_simple&gltid='.$rs2->fields['gltid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'gltid\',\'950\',\'600\',\'yes\');return false;" >'.$rs2->fields['glcode'].'</a>',
          'DESC'  => $detailnote,
          'TDATE' => $tdate,
          'JOCODE' => $jocode,
          'DEB'   => ($formatMoney) ? $this->format_money($base,$val) : $val,
          //B : add cv 070715
          'VNORM'   => $rs2->fields['no_rm'],
          'VPASIEN' => $rs2->fields['nama_pasien'],
          'SHOWRM'  => ($rs2->fields['coatid']=='4' || $rs2->fields['coatid']=='5')? '' : 'none',
          'TYPE_PASIEN'=>$thead,
          'VIFIRM'=>$rs2->fields['ifirm_name'],
          //E : add cv 070715
        ));
        $tpl->parseConcatDynamic('row');

        $is_inpatient_temp = $rs2->fields['is_inpatient'];
        $rs2->moveNext();

        if ($rs2->EOF)
        {
          $realbalend = $balend;
        }
        else
        {
          $realbalend = '';
        }
      }
    }
    //$rs->moveNext();
    //}   
    $tpl->Assign(array(
      'PERIODE'  => 'From '.$startdate.' Until '.$enddate,
      'APERIODE'  => '',
      'YEAR'  => '',
      'VTHN'  => '',
      'VBLN'  => '',
      'VAP'  => '',
      'CSV_URL' =>  '?mod=accounting_report_print&cmd=show_report&reptype=overview_ledger&is_excel=1&ryear='.$ryear.'&rmonth='.$rmonth.'&gpid='.$gpid.'&coaid='.$coaid.'&coaid2='.$coaid2.'&tbtype=&startdate='.$startdate.'&enddate='.$enddate.'&'.MYSID,
            'SHOWRM'  => (substr($coacode,0,1)=='4' || substr($coacode,0,1)=='5')? '' : 'none', //add cv 070715
    ));


    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_report_income_statement_by_case_dokter ($base)/*{{{*/
  {
    return $this->sub_report_income_statement_by_case_dokter_rev ($base);

    if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    //if ($mode == '')
    $tpl = $base->_get_tpl('new_pl_printable_case_dokter.html');
    //else
    //$tpl = $base->_get_tpl('new_pl_printable_cc_budget.html');

    $tpl->defineDynamicBlock(array('row'));
    $this->_fill_static_report($base,$tpl);
    $ryear = str_pad($this->get_var('ryear',date('Y')), 2, "0", STR_PAD_LEFT);
    $rmonth =  str_pad($this->get_var('rmonth',date('m')), 2, "0", STR_PAD_LEFT) ;
    $tbtype = $this->get_var('tbtype');
    $vdk = $this->get_var('doctor_id');

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=INCOME_STATEMENT_BY_CASE_DOKTER_'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }

    //check
    $sql = "SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
            FROM gl_period a
            WHERE
              DATE('$ryear-$rmonth-1') BETWEEN
              a.gpbegin AND a.gpend
            ORDER BY a.gpbegin DESC ";#echo $sql;
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      //$tpl->parse('main');return $tpl;
      $tpl->assign('row','');
      $tpl->assign('row2','');
      //echo "KOSONG<br><br>";
      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];
    $date_prev = date("Y-m-d",mktime(0,0,0,$rmonth-1,1,$ryear-1));

    $tpl->assign(array(
      'RMONTH'  => $rmonth,
      'RYEAR'   => $ryear,
      'GPID'    => $gpid,
    //'VPERIOD' => $rs->UserDate($rs->fields['gpbegin'],'M Y') .' - '.$rs->UserDate($rs->fields['gpend'],'M Y'),
      'VPERIOD' => "Year $ryear , Month $rmonth",
      'VBLN_PREV'=> 'Real',
      'VBLN'=>      '',
      'VTHN'=>      '',
      'WHAT'=>      '',
      'VDK' => $vdk,
    ));

    //loop by dept
    //) p ON ((n.is_inpatient='t' OR n.current_dept_nr=26) AND n.doctor_id=p.pid)
    $sql_oridaridev = "SELECT e.did,b.coaid,
      e.name_short, d.coacode,d.coaname,d.coatid,
      SUM(b.debet) as debet, SUM(b.credit) as credit,
      SUM(CASE WHEN b.debet <> 0 THEN 1
           ELSE 0 END) as count_debet,
      SUM(CASE WHEN b.credit <> 0 THEN 1
           ELSE 0 END) as count_credit,
      d.default_debet, d.allow_post
      FROM gl_trans a 
                      LEFT JOIN
                      (
                        SELECT COALESCE(o.did,p.did) AS real_did,n.regpid,n.doctor_id
                        FROM regpatient n
                        LEFT JOIN
                        (
                          SELECT MIN(a.did) AS did, c.pid
                          FROM doctor_dept a, emp b, person c
                          WHERE a.empid=b.empid AND b.pid=c.pid AND c.is_doctor='t'
                          GROUP BY c.pid
                        ) p ON ((n.is_inpatient='t' OR n.current_dept_nr=26) AND n.doctor_id=p.pid)
                        LEFT JOIN department o ON (n.is_inpatient='f' AND n.current_dept_nr=o.did AND n.current_dept_nr<>26)
                      ) f ON (a.regpid=f.regpid)
                      LEFT JOIN department e ON (f.real_did=e.did),

      gl_transdetail b, gl_coa d,bill_patient_row x 
      WHERE a.gltid=b.gltid AND b.coaid=d.coaid
      AND d.coatid>=4
      AND date_part('month',a.trans_date) = $rmonth
      AND date_part('year',a.trans_date) = $ryear
      AND a.is_posted='t'
      AND b.bprid=x.bprid      
      -- AND x.doctor_id=".$this->get_var('doctor_id')."
      GROUP BY e.did,b.coaid,d.default_debet, d.allow_post,
      e.name_short, d.coacode,d.coaname,d.coatid
      ORDER BY
      e.name_short,d.coatid,d.coacode
      ";


$sql    = "SELECT * FROM (
                            (
                            SELECT e.did,b.coaid,
                                  e.name_short, d.coacode,d.coaname,d.coatid,
                                  SUM(b.debet) as debet, SUM(b.credit) as credit,
                                  SUM(CASE WHEN b.debet <> 0 THEN 1
                                       ELSE 0 END) as count_debet,
                                  SUM(CASE WHEN b.credit <> 0 THEN 1
                                       ELSE 0 END) as count_credit,
                                  d.default_debet, d.allow_post
                                  FROM gl_trans a 
                                                  LEFT JOIN
                                                  (
                                                    SELECT COALESCE(o.did,p.did) AS real_did,n.regpid,n.doctor_id,n.current_dept_nr
                                                    FROM regpatient n
                                                    LEFT JOIN
                                                    (
                                                      SELECT MIN(a.did) AS did, c.pid
                                                      FROM doctor_dept a, emp b, person c
                                                      WHERE a.empid=b.empid AND b.pid=c.pid AND c.is_doctor='t'
                                                      GROUP BY c.pid
                                                    ) p ON ((n.is_inpatient='t' OR n.current_dept_nr=26) AND n.doctor_id=p.pid)
                                                    LEFT JOIN department o ON (n.is_inpatient='f' AND n.current_dept_nr=o.did AND n.current_dept_nr<>26)
                                                  ) f ON (a.regpid=f.regpid)
                                                  LEFT JOIN department e ON (f.current_dept_nr=e.did),
                            
                                  gl_transdetail b, gl_coa d,bill_patient_row x 
                                  WHERE a.gltid=b.gltid AND b.coaid=d.coaid
                                  AND d.coatid>=4
                                  AND date_part('month',a.trans_date) = $rmonth
                                  AND date_part('year',a.trans_date) = $ryear
                                  AND a.is_posted='t'
                                  AND b.bprid=x.bprid      
                                  AND x.doctor_id=".$this->get_var('doctor_id')."
                                  GROUP BY e.did,b.coaid,d.default_debet, d.allow_post,
                                  e.name_short, d.coacode,d.coaname,d.coatid
                                  ORDER BY
                                  e.name_short,d.coatid,d.coacode
                            )
                            UNION ALL
                            (
                            SELECT e.did,a.coaid,e.name_short,c.coacode,c.coaname,c.coatid,
                                SUM(a.debet) as debet, SUM(a.credit) as credit,
                                    SUM(CASE WHEN a.debet <> 0 THEN 1
                                         ELSE 0 END) as count_debet,
                                    SUM(CASE WHEN a.credit <> 0 THEN 1
                                       ELSE 0 END) as count_credit,
                                       c.default_debet, c.allow_post
                            FROM gl_transdetail a
                            LEFT JOIN bill_patient_row b ON (b.bill_id=a.gttid_type)
                            LEFT JOIN gl_coa c ON (a.coaid=c.coaid)
                            LEFT JOIN regpatient d ON (b.regpid=d.regpid)
                            LEFT JOIN department e ON (d.current_dept_nr=e.did)
                            WHERE a.gttid=10
                            AND b.bphid IN (16,10)
                            AND b.coaid_cost=a.coaid
                            AND to_char(a.trans_date,'MM-YYYY') = '$rmonth-$ryear'
                            AND b.doctor_id=".$this->get_var('doctor_id')."
                            GROUP BY
                            e.did,a.coaid,e.name_short,c.coacode,c.coaname,c.coatid,
                                --a.debet,a.credit,
                             (CASE WHEN a.debet <> 0 THEN 1
                                       ELSE 0 END),
                                  (CASE WHEN a.credit <> 0 THEN 1
                                       ELSE 0 END),
                                       c.default_debet, c.allow_post
                            
                            )  ) as data
                             ORDER BY
                                  name_short,coatid,coacode";
    $rs0 = $base->dbquery($sql);

    $tot_income = $tot_cost = $old_did = $old_coatid = $total_all = 0;
    $tot_count = $tot_ = $old_did = $old_coatid = $total_all = 0;

    $old_name_short = '';
    while (!$rs0->EOF)
    {
      if ($tbtype == '')
      {
        //$sales = $this->hitung_gl_income($base,$sql,$tpl,'',true);
      }
      else //group
      {
        //$sales = $this->hitung_gl_income($base,$sql,$tpl,'',false);
      }

      //buat subtotal cost / income
      if ((($old_coatid != 0) && ($old_coatid != $rs0->fields['coatid'])) ||
      (($old_did != 0) && ($old_did != $rs0->fields['did'])))
      {
        if ($old_coatid==4)
        {
          $addtxt = 'Income';
          $subtot = $tot_income;
        }
        else
        {
          $addtxt = 'Cost';
          $subtot = $tot_cost;
        }

        $subcount = $tot_count;

        $tpl->assignDynamic('row', array(
        'VNO'       => '&nbsp;',
        'VCOA'      => '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$old_name_short.' : '.$addtxt.'</b>',
        'VDESC'     => '',
        'ADD'       => '',
        'SBLN_PREV' => '<b>'.$this->format_money($base,$subtot).'</b>',
        'TCOUNT'    => '',
        'BUDGET_M'  => '<b>'.'</b>',
        'STHN'      => '<b>'.'</b>',
        'SBLN'      => '<b>'.'</b>',
        ));
        $tpl->parseConcatDynamic('row');

        $tpl->assignDynamic('row', array(
            'VNO' => '&nbsp;',
            'VCOA'=> '&nbsp;',
            'VDESC'=> '',
            'ADD'=> '',
            'SBLN_PREV'=> '',
            'SBLN'=> '',
            'BUDGET_M'=> '',
            'STHN'=> '',
        ));
        $tpl->parseConcatDynamic('row');

      }

      //buat subtotal dccname
      if (($old_did != 0) && ($old_did != $rs0->fields['did']))
      {
        $tpl->assignDynamic('row', array(
          'VNO' => '&nbsp;',
          'VCOA'=> '<b>'.$old_name_short.' TOTAL </b>',
          'VDESC'=> '',
          'ADD'=> '',
          'SBLN_PREV'=> '<b>'.$this->format_money($base,$tot_income - $tot_cost).'</b>',
          'TCOUNT'    => '',
          'BUDGET_M'=> '<b>'.'</b>',
          'STHN'=> '<b>'.'</b>',
          'SBLN'=> '<b>'.'</b>',
        ));
        $tpl->parseConcatDynamic('row');

        //total all
        $total_all += ($tot_income - $tot_cost);

        for ($i=0; $i<2;$i++)
        {
          $tpl->assignDynamic('row', array(
              'VNO' => '&nbsp;',
              'VCOA'=> '&nbsp;',
              'VDESC'=> '',
              'ADD'=> '',
              'SBLN_PREV'=> '',
              'SBLN'=> '',
              'BUDGET_M'=> '',
              'STHN'=> '',
          ));
          $tpl->parseConcatDynamic('row');
        }

        //reset
        $tot_income = $tot_cost = 0;
      }

      //fill detail values

      if ($rs0->fields['default_debet'] == 'f')
      {
        $val = $rs0->fields['credit'] - $rs0->fields['debet'];
      }
      else
      {
        $val = $rs0->fields['debet'] - $rs0->fields['credit'];
      }

      $tot_count = $rs0->fields['count_credit'] - $rs0->fields['count_debet'];

      if ($rs0->fields['coatid'] == 4) //income
      {
        $tot_income += $val;
      }
      else
      {
        $tot_cost += $val;
      }


      $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> $rs0->fields['coacode'].' '.$rs0->fields['coaname'],
        'VDESC'=> '',
        'ADD'=> '',
        'BUDGET_M'=> $this->format_money($base,$rs0->fields['budget_m']),
        'SBLN'=> '',
        'SBLN_PREV'=> $this->format_money($base,$val),
        'TCOUNT'    => '<b>'.$tot_count.'</b>',
        'STHN'=> '',
      ));
      $tpl->parseConcatDynamic('row');


      $old_did = $rs0->fields['did'];
      $old_name_short  = $rs0->fields['name_short'] == '' ? 'Others' : $rs0->fields['name_short'];
      $old_coatid  = $rs0->fields['coatid'];
      $rs0->moveNext();
    }
    //buat nilai yang paling akhir
    if ($old_coatid==4)
    {
      $addtxt = 'Income';
      $subtot = $tot_income;
    }
    else
    {
      $addtxt = 'Cost';
      $subtot = $tot_cost;
    }

    $tpl->assignDynamic('row', array(
    'VNO' => '&nbsp;',
    'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$old_name_short.' : '.$addtxt.'</b>',
    'VDESC'=> '',
    'ADD'=> '',
    'SBLN_PREV'=> '<b>'.$this->format_money($base,$subtot).'</b>',
    'TCOUNT'    => '',
    'BUDGET_M'=> '<b>'.'</b>',
    'STHN'=> '<b>'.'</b>',
    'SBLN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '&nbsp;',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '',
        'SBLN'=> '',
        'BUDGET_M'=> '',
        'STHN'=> '',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
          'VNO' => '&nbsp;',
          'VCOA'=> '<b>'.$old_name_short.' TOTAL </b>',
          'VDESC'=> '',
          'ADD'=> '',
          'SBLN_PREV'=> '<b>'.$this->format_money($base,$tot_income - $tot_cost).'</b>',
          'BUDGET_M'=> '<b>'.'</b>',
          'STHN'=> '<b>'.'</b>',
          'SBLN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    //total all
    $total_all += ($tot_income - $tot_cost);

    $tpl->Assign('TOTALL',$this->format_money($base,$total_all));
    $tpl->Assign('NMDOKTER',$base->dbGetOne("SELECT name_real FROM person WHERE pid=".$this->get_var('doctor_id')));


    if ($this->get_var('xls')=='yes')
    {
      //langsung aja
      $tpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_report_income_statement_by_cost_center_summary ($base, $mode = '') /*{{{*/
  {
    //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    //luki: auto balance ajalah
    loadclass('modules.accounting');
    $app = new Accounting($base,'_dummy');
    $app->sub_balance_ledger_tb($base, false, true);

    $tpl = $base->_get_tpl('pl_printable_cost_center_summary.html');

    $tpl->defineDynamicBlock('row');
    $ryear = $this->get_var('ryear', date('Y'));
    $rmonth = $this->get_var('rmonth', date('m'));
    $cctype = $this->get_var('cctype');

    $tpl->Assign('CCTYPE', $cctype);

    $dccid = $this->get_var('dccid');
    $is_penunjang = $this->get_var('is_penunjang', '1');
    $bulan = date('m');
    $tahun = date('Y');

    $this->_fill_static_report($base, $tpl);

    if ($dccid == '')
      $addsql_dccid = '';
    else
      $addsql_dccid = " AND b.dccid = ".$dccid;

    if ($this->get_var('xls') == 'yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=INCOME_STATEMENT_GROUPED_BY_COST_CENTER_SUMMARY_'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');

      $this->no_format_money = true;
    }

    $bln = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");

    $tr_bln = "";
    for ($j = 1; $j <= $rmonth; $j++)
      $tr_bln .= '<th>'.$bln[$j].'</th>';

     if($rmonth > 12)
     {
     	$bulan_period = 12;
     }
     else
     	$bulan_period = $rmonth;

    //check
    $sql = "SELECT a.*, DATE_PART('month', a.gpbegin) AS month_begin
            FROM gl_period a
            WHERE DATE('$ryear-$bulan_period-1') BETWEEN a.gpbegin AND a.gpend
            ORDER BY a.gpbegin DESC ";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
    {
      $tpl->assign('row', '');

      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];
    $date_prev = date("Y-m-d", mktime(0, 0, 0, $rmonth - 1, 1, $ryear - 1));

    $tpl->assign(array(
      'XLSLINK'   => str_replace('print.php', 'print_no_style.php', $_SERVER['REQUEST_URI']).'&xls=yes',
      'RMONTH'    => $rmonth,
      'RYEAR'     => $ryear,
      'GPID'      => $gpid,
      'TR_BLN'    => $tr_bln,
      'COLS'      => $rmonth + 1,
      'COLS2'     => $rmonth + 4,
      'COLS3'     => $rmonth + 3,
      'VPERIOD'   => "Year $ryear , Month $rmonth",
      'VBLN_PREV' => 'Real',
      'VBLN'      => 'Budget',
      'VTHN'      => '',
      'WHAT'      => '',
    ));

    $addsql = '';
    if ($cctype == '1') $addsql = " AND c.tipe = '1'";
    elseif ($cctype == '2') $addsql = " AND c.tipe = '2'";

    if ($is_penunjang == '0')
      $addsql2 =" AND d.is_akun_penunjang = 'f'";

    $sql = "SELECT COALESCE(b.dccid, 25) AS dccid, b.coaid, c.dcccode, c.dccname, d.coacode,
              d.coaname, SUM(b.debet) AS debet, SUM(b.credit) AS credit, d.default_debet, COALESCE(d.pl_type, '1') AS pl_type,
              COALESCE(c.dccgid, 7) AS dccgid, COALESCE(e.group_name, 'PENDAPATAN LAINNYA') AS group_name,
              DATE_PART('MONTH', a.trans_date) AS bln, (CASE WHEN COALESCE(c.dccgid, 7) = 8 THEN 2 ELSE 1 END) AS tipe
            FROM gl_trans a, gl_transdetail b
            LEFT JOIN dept_cost_center c ON b.dccid = c.dccid
            LEFT JOIN dept_cost_center_group e ON c.dccgid = e.dccgid, gl_coa d
            WHERE a.gltid = b.gltid AND b.coaid = d.coaid
              AND d.coacode >= '400000' 
              AND a.is_posted = 't'
              AND DATE_PART('MONTH', a.trans_date) <= $rmonth
              AND DATE_PART('YEAR', a.trans_date) = $ryear
              $addsql_dccid $addsql $addsql2
            GROUP BY COALESCE(b.dccid, 25), b.coaid, d.default_debet, c.dcccode, c.dccname, d.coacode, d.coaname,
              COALESCE(d.pl_type, '1'), COALESCE(c.dccgid, 7), COALESCE(e.group_name, 'PENDAPATAN LAINNYA'), DATE_PART('MONTH', a.trans_date),
              (CASE WHEN COALESCE(c.dccgid, 7) = 8 THEN 2 ELSE 1 END)
            ORDER BY (CASE WHEN COALESCE(c.dccgid, 7) = 8 THEN 2 ELSE 1 END), COALESCE(c.dccgid, 7), c.dcccode";
    $rs0 = $base->dbQuery($sql);

    $data_group = array();
    while (!$rs0->EOF)
    {
      $rs0->fields['dccid'] = $rs0->fields['dccid'] == 0 || $rs0->fields['dccid'] == '' ? 25 : $rs0->fields['dccid'];
      if (substr($rs0->fields['coacode'], 0, 1) == '4') // income
        $data_group[$rs0->fields['tipe']][$rs0->fields['dccgid']][$rs0->fields['dccid']][$rs0->fields['bln']][1] += $rs0->fields['credit'] - $rs0->fields['debet'];
      else // cost
        $data_group[$rs0->fields['tipe']][$rs0->fields['dccgid']][$rs0->fields['dccid']][$rs0->fields['bln']][2] += $rs0->fields['debet'] - $rs0->fields['credit'];

      $rs0->MoveNext();
    }

    $jenis_income = array();
    $jenis_income[1] = 'PENDAPATAN';
    $jenis_income[2] = 'BEBAN';

    $type_income[1] = 'PENDAPATAN';
    $type_income[2] = 'BEBAN';
    $type_income[3] = 'PROFIT';

    // Row Jenis (PENDAPATAN / BEBAN)
    $jenis_head = $tr_head_jenis = '';

    // Row Subtotal
    $noo = 0;
    $tr_sub_jenis = "";

    // Row DCCGID
    $row_dccgid = $tr_dccgid = '';

    // Row DCCID
    $row_dccid = $tr_dccid = '';

    foreach ($data_group as $jenis => $data) {
      $type = array();
      if ($jenis != 2) {
        $type[1] = 'PENDAPATAN';
        $type[2] = 'BEBAN';
        $type[3] = 'PROFIT';
      } else
        $type[2] = 'BEBAN';

      foreach ($data as $dccgid => $row) {
        foreach ($row as $dccid => $val) {
          foreach ($type as $id => $nilai) {
            $tr_jml = $tr_sub_all = '';
            for ($j = 1; $j <= $rmonth; $j++) {
              $profit = $val[$j][1] - $val[$j][2];

              if ($id == 3) {
                $tr_jml .= '<td align="right">'.$this->format_money($base, $profit).'</td>';
                $total[3] += $profit;

                $totall1[$j][3] += $profit;
                $tot_all1[3] += $profit;
              } else {
                $tr_jml .= '<td align="right">'.$this->format_money($base, $val[$j][$id]).'</td>';
                $total[$id] += $val[$j][$id];

                if ($jenis == 2) {
                  $totall[$j][2] += $val[$j][2];
                  $tot_all[2] += $val[$j][2];
                } else {
                  $totall1[$j][$id] += $val[$j][$id];
                  $tot_all1[$id] += $val[$j][$id];
                }
              }
            }

            // $tr_sub_jenis = "";
            if ($jenis_head != $jenis) {
              $tr_head_jenis = '<tr><td colspan="{COLS2}"><b>'.$jenis_income[$jenis].'</b></td></tr>';

              if ($noo > 0) {
                foreach ($type_income as $k => $v) {
                  $judul = $k == 1 ? 'TOTAL '.$jenis_income_sub : '';

                  $tr_sub_jenis .= '<tr>
                                        <td align="right" colspan="2"><b>'.$judul.'</b></td>
                                        <td><b>'.$v.'</b></td>';

                  for ($l = 1; $l <= $rmonth; $l++)
                    $tr_sub_jenis .= '<td align="right"><b>'.$this->format_money($base, $totall1[$l][$k]).'</b></td>';

                  $tr_sub_jenis .= '  <td align="right"><b>'.$this->format_money($base, $tot_all1[$k]).'</b></td>
                                    </tr>';
                }
              }

              $noo++;
              $jenis_income_sub = $jenis_income[$jenis];
            } else
              $tr_head_jenis = $tr_sub_jenis = '';

            if ($row_dccgid != $jenis.$dccgid) {
              $group_name = $base->dbGetOne("SELECT group_name FROM dept_cost_center_group WHERE dccgid = ".$dccgid);

              if ($group_name == '')
                $group_name = 'PENDAPATAN LAINNYA';

              $tr_dccgid = '<tr>
                                    <td align="center"><b>'.++$no.'</b></td>
                                    <td colspan="{COLS3}"><b>'.$group_name.'</b></td>
                                  </tr>';
            } else {
              $tr_dccgid = '';
            }

            if ($row_dccid != $jenis.$dccgid.$dccid)
              $dccname = $base->dbGetOne("SELECT dcccode || ' - ' || dccname FROM dept_cost_center WHERE dccid = ".$dccid);
            else
              $dccname = "";

            $tpl->assignDynamic('row', array(
              'TR_HEAD_JENIS' => $tr_head_jenis,
              'TR_DCCGID'     => $tr_dccgid,
              'VCOST_CENTER'  => $dccname,
              'VTYPE'         => $nilai,
              'TR_JML'        => $tr_jml,
              'VTOT_RP'       => $this->format_money($base, $total[$id]),
              'TR_SUB_JENIS'  => $tr_sub_jenis,
            ));

            unset($total[$id]);
            $jenis_head = $jenis;
            $row_dccgid = $jenis.$dccgid;
            $row_dccid = $jenis.$dccgid.$dccid;

            $tpl->parseConcatDynamic('row');
          }
        }
      }
    }

    $tr_sub_cost = '';
    for ($k = 1; $k <= $rmonth; $k++)
      $tr_sub_cost .= '<td align="right"><b>'.$this->format_money($base, $totall[$k][2]).'</b></td>';

    $tpl->assign(array(
      'JENIS_INCOME_SUB'  => $jenis_income_sub,
      'TR_SUB_COST'       => $tr_sub_cost,
      'VSUB_COST_ALL'     => $this->format_money($base, $tot_all[2]),
    ));

    if ($this->get_var('xls') == 'yes')
    {
      //langsung aja
      $tpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_report_ratio_analisis_rev($base){
      
      $tpl = $base->_get_tpl('ratio_analisys_rev.html');

      $year = $this->get_var('year',date('Y'));

      if ($this->get_var('xls')=='yes')
      {
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; '.'filename=ratio_analisys_'.$year.'.xls');
        $this->no_format_money = true;
      }
      
      $header_print = $this->temp_kop_surat($base);
	    $header_excel = $this->temp_kop_excel($base);
      $tpl->assign(array(
        'header_print' => ($this->get_var('xls')!='yes') ? $header_print : '',
        'header_excel' => ($this->get_var('xls')=='yes') ? $header_excel : '',

      ));

      #$base->db->debug =true;
      $gpid = $base->dbGetOne("SELECT gpid FROM gl_period WHERE DATE('01-01-$year') BETWEEN date(gpbegin) AND date(gpend) LIMIT 1");

      $rs = $base->dbquery("SELECT SUM(CASE WHEN b.coacode BETWEEN '110000' AND '112999' THEN a.closingbal ELSE 0 END) AS aset_lancar,
                              SUM(CASE WHEN b.coacode BETWEEN '210000' AND '218999' THEN a.closingbal ELSE 0 END) AS hutang_lancar,
                              SUM(CASE WHEN b.coacode BETWEEN '114000' AND '114999' THEN a.closingbal ELSE 0 END) AS persediaan, 
                              SUM(CASE WHEN b.coacode BETWEEN '111000' AND '112399' THEN a.closingbal ELSE 0 END) AS kas_bank, 
                              SUM(CASE WHEN b.coacode BETWEEN '113000' AND '113999' THEN a.closingbal ELSE 0 END) AS piutang, 
                              SUM(CASE WHEN b.coacode BETWEEN '130000' AND '132999' THEN a.closingbal ELSE 0 END) AS aktiva_tetap, 
                              SUM(CASE WHEN a.coaid IN(4313,5037,5523) THEN a.closingbal ELSE 0 END) AS piutang_asuransi, 
                              SUM(CASE WHEN b.coatid=1 THEN a.closingbal ELSE 0 END) AS aktiva,
                              SUM(CASE WHEN b.coatid=2 THEN a.closingbal ELSE 0 END) AS liability,
                              SUM(CASE WHEN b.coatid=4 THEN a.closingbal WHEN b.coatid=5 THEN a.closingbal*-1 ELSE 0 END) AS re,
                              SUM(CASE WHEN b.coatid=4 THEN a.closingbal ELSE 0 END) AS income,
                              SUM(CASE WHEN b.coatid=5 THEN a.closingbal ELSE 0 END) AS cost,
                              SUM(CASE WHEN a.coaid=5373 THEN a.closingbal ELSE 0 END) AS persediaan_farmasi,
                              SUM(CASE WHEN a.coaid IN (4596,4854) THEN a.closingbal ELSE 0 END) AS hpp_farmasi,
                              SUM(CASE WHEN b.coacode BETWEEN '410000' AND '439999' THEN a.closingbal ELSE 0 END) AS penjualan,
                              SUM(CASE WHEN b.coacode BETWEEN '511000' AND '512999' THEN a.closingbal ELSE 0 END) AS hpp,
                              SUM(CASE WHEN b.coacode BETWEEN '114000' AND '114999' THEN a.openingbal ELSE 0 END) AS persediaan0, 
                              SUM(CASE WHEN b.coacode BETWEEN '111000' AND '112999' THEN a.openingbal ELSE 0 END) AS kas_bank0,
                              SUM(CASE WHEN b.coatid=2 THEN a.openingbal ELSE 0 END) AS liability0,
                              SUM(CASE WHEN b.coacode BETWEEN '110000' AND '112999' THEN a.openingbal ELSE 0 END) AS aset_lancar0,
                              SUM(CASE WHEN b.coacode BETWEEN '110000' AND '112999' THEN a.amount1 ELSE 0 END) AS aset_lancar1,
                              SUM(CASE WHEN b.coacode BETWEEN '110000' AND '112999' THEN a.amount2 ELSE 0 END) AS aset_lancar2,
                              SUM(CASE WHEN b.coacode BETWEEN '110000' AND '112999' THEN a.amount3 ELSE 0 END) AS aset_lancar3,
                              SUM(CASE WHEN b.coacode BETWEEN '110000' AND '112999' THEN a.amount4 ELSE 0 END) AS aset_lancar4,
                              SUM(CASE WHEN b.coacode BETWEEN '110000' AND '112999' THEN a.amount5 ELSE 0 END) AS aset_lancar5,
                              SUM(CASE WHEN b.coacode BETWEEN '110000' AND '112999' THEN a.amount6 ELSE 0 END) AS aset_lancar6,
                              SUM(CASE WHEN b.coacode BETWEEN '110000' AND '112999' THEN a.amount7 ELSE 0 END) AS aset_lancar7,
                              SUM(CASE WHEN b.coacode BETWEEN '110000' AND '112999' THEN a.amount8 ELSE 0 END) AS aset_lancar8,
                              SUM(CASE WHEN b.coacode BETWEEN '110000' AND '112999' THEN a.amount9 ELSE 0 END) AS aset_lancar9,
                              SUM(CASE WHEN b.coacode BETWEEN '110000' AND '112999' THEN a.amount10 ELSE 0 END) AS aset_lancar10,
                              SUM(CASE WHEN b.coacode BETWEEN '110000' AND '112999' THEN a.amount11 ELSE 0 END) AS aset_lancar11,
                              SUM(CASE WHEN b.coacode BETWEEN '110000' AND '112999' THEN a.amount12 ELSE 0 END) AS aset_lancar12,
                              SUM(CASE WHEN b.coacode BETWEEN '210000' AND '219999' THEN a.openingbal ELSE 0 END) AS hutang_lancar0,
                              SUM(CASE WHEN b.coacode BETWEEN '210000' AND '219999' THEN a.amount1 ELSE 0 END) AS hutang_lancar1,
                              SUM(CASE WHEN b.coacode BETWEEN '210000' AND '219999' THEN a.amount2 ELSE 0 END) AS hutang_lancar2,
                              SUM(CASE WHEN b.coacode BETWEEN '210000' AND '219999' THEN a.amount3 ELSE 0 END) AS hutang_lancar3,
                              SUM(CASE WHEN b.coacode BETWEEN '210000' AND '219999' THEN a.amount4 ELSE 0 END) AS hutang_lancar4,
                              SUM(CASE WHEN b.coacode BETWEEN '210000' AND '219999' THEN a.amount5 ELSE 0 END) AS hutang_lancar5,
                              SUM(CASE WHEN b.coacode BETWEEN '210000' AND '219999' THEN a.amount6 ELSE 0 END) AS hutang_lancar6,
                              SUM(CASE WHEN b.coacode BETWEEN '210000' AND '219999' THEN a.amount7 ELSE 0 END) AS hutang_lancar7,
                              SUM(CASE WHEN b.coacode BETWEEN '210000' AND '219999' THEN a.amount8 ELSE 0 END) AS hutang_lancar8,
                              SUM(CASE WHEN b.coacode BETWEEN '210000' AND '219999' THEN a.amount9 ELSE 0 END) AS hutang_lancar9,
                              SUM(CASE WHEN b.coacode BETWEEN '210000' AND '219999' THEN a.amount10 ELSE 0 END) AS hutang_lancar10,
                              SUM(CASE WHEN b.coacode BETWEEN '210000' AND '219999' THEN a.amount11 ELSE 0 END) AS hutang_lancar11,
                              SUM(CASE WHEN b.coacode BETWEEN '210000' AND '219999' THEN a.amount12 ELSE 0 END) AS hutang_lancar12,
                              SUM(CASE WHEN b.coacode BETWEEN '114000' AND '114999' THEN a.amount1 ELSE 0 END) AS persediaan1, 
                              SUM(CASE WHEN b.coacode BETWEEN '114000' AND '114999' THEN a.amount2 ELSE 0 END) AS persediaan2, 
                              SUM(CASE WHEN b.coacode BETWEEN '114000' AND '114999' THEN a.amount3 ELSE 0 END) AS persediaan3, 
                              SUM(CASE WHEN b.coacode BETWEEN '114000' AND '114999' THEN a.amount4 ELSE 0 END) AS persediaan4, 
                              SUM(CASE WHEN b.coacode BETWEEN '114000' AND '114999' THEN a.amount5 ELSE 0 END) AS persediaan5, 
                              SUM(CASE WHEN b.coacode BETWEEN '114000' AND '114999' THEN a.amount6 ELSE 0 END) AS persediaan6, 
                              SUM(CASE WHEN b.coacode BETWEEN '114000' AND '114999' THEN a.amount7 ELSE 0 END) AS persediaan7, 
                              SUM(CASE WHEN b.coacode BETWEEN '114000' AND '114999' THEN a.amount8 ELSE 0 END) AS persediaan8, 
                              SUM(CASE WHEN b.coacode BETWEEN '114000' AND '114999' THEN a.amount9 ELSE 0 END) AS persediaan9, 
                              SUM(CASE WHEN b.coacode BETWEEN '114000' AND '114999' THEN a.amount10 ELSE 0 END) AS persediaan10, 
                              SUM(CASE WHEN b.coacode BETWEEN '114000' AND '114999' THEN a.amount11 ELSE 0 END) AS persediaan11, 
                              SUM(CASE WHEN b.coacode BETWEEN '114000' AND '114999' THEN a.amount12 ELSE 0 END) AS persediaan12, 
                              SUM(CASE WHEN b.coacode BETWEEN '111000' AND '112399' THEN a.amount1 ELSE 0 END) AS kas_bank1, 
                              SUM(CASE WHEN b.coacode BETWEEN '111000' AND '112399' THEN a.amount2 ELSE 0 END) AS kas_bank2, 
                              SUM(CASE WHEN b.coacode BETWEEN '111000' AND '112399' THEN a.amount3 ELSE 0 END) AS kas_bank3, 
                              SUM(CASE WHEN b.coacode BETWEEN '111000' AND '112399' THEN a.amount4 ELSE 0 END) AS kas_bank4, 
                              SUM(CASE WHEN b.coacode BETWEEN '111000' AND '112399' THEN a.amount5 ELSE 0 END) AS kas_bank5, 
                              SUM(CASE WHEN b.coacode BETWEEN '111000' AND '112399' THEN a.amount6 ELSE 0 END) AS kas_bank6, 
                              SUM(CASE WHEN b.coacode BETWEEN '111000' AND '112399' THEN a.amount7 ELSE 0 END) AS kas_bank7, 
                              SUM(CASE WHEN b.coacode BETWEEN '111000' AND '112399' THEN a.amount8 ELSE 0 END) AS kas_bank8, 
                              SUM(CASE WHEN b.coacode BETWEEN '111000' AND '112399' THEN a.amount9 ELSE 0 END) AS kas_bank9, 
                              SUM(CASE WHEN b.coacode BETWEEN '111000' AND '112399' THEN a.amount10 ELSE 0 END) AS kas_bank10, 
                              SUM(CASE WHEN b.coacode BETWEEN '111000' AND '112399' THEN a.amount11 ELSE 0 END) AS kas_bank11, 
                              SUM(CASE WHEN b.coacode BETWEEN '111000' AND '112399' THEN a.amount12 ELSE 0 END) AS kas_bank12, 
                              SUM(CASE WHEN b.coatid=1 THEN a.amount1 ELSE 0 END) AS aktiva1,
                              SUM(CASE WHEN b.coatid=1 THEN a.amount2 ELSE 0 END) AS aktiva2,
                              SUM(CASE WHEN b.coatid=1 THEN a.amount3 ELSE 0 END) AS aktiva3,
                              SUM(CASE WHEN b.coatid=1 THEN a.amount4 ELSE 0 END) AS aktiva4,
                              SUM(CASE WHEN b.coatid=1 THEN a.amount5 ELSE 0 END) AS aktiva5,
                              SUM(CASE WHEN b.coatid=1 THEN a.amount6 ELSE 0 END) AS aktiva6,
                              SUM(CASE WHEN b.coatid=1 THEN a.amount7 ELSE 0 END) AS aktiva7,
                              SUM(CASE WHEN b.coatid=1 THEN a.amount8 ELSE 0 END) AS aktiva8,
                              SUM(CASE WHEN b.coatid=1 THEN a.amount9 ELSE 0 END) AS aktiva9,
                              SUM(CASE WHEN b.coatid=1 THEN a.amount10 ELSE 0 END) AS aktiva10,
                              SUM(CASE WHEN b.coatid=1 THEN a.amount11 ELSE 0 END) AS aktiva11,
                              SUM(CASE WHEN b.coatid=1 THEN a.amount12 ELSE 0 END) AS aktiva12,
                              SUM(CASE WHEN b.coatid=2 THEN a.amount1 ELSE 0 END) AS liability1,
                              SUM(CASE WHEN b.coatid=2 THEN a.amount2 ELSE 0 END) AS liability2,
                              SUM(CASE WHEN b.coatid=2 THEN a.amount3 ELSE 0 END) AS liability3,
                              SUM(CASE WHEN b.coatid=2 THEN a.amount4 ELSE 0 END) AS liability4,
                              SUM(CASE WHEN b.coatid=2 THEN a.amount5 ELSE 0 END) AS liability5,
                              SUM(CASE WHEN b.coatid=2 THEN a.amount6 ELSE 0 END) AS liability6,
                              SUM(CASE WHEN b.coatid=2 THEN a.amount7 ELSE 0 END) AS liability7,
                              SUM(CASE WHEN b.coatid=2 THEN a.amount8 ELSE 0 END) AS liability8,
                              SUM(CASE WHEN b.coatid=2 THEN a.amount9 ELSE 0 END) AS liability9,
                              SUM(CASE WHEN b.coatid=2 THEN a.amount10 ELSE 0 END) AS liability10,
                              SUM(CASE WHEN b.coatid=2 THEN a.amount11 ELSE 0 END) AS liability11,
                              SUM(CASE WHEN b.coatid=2 THEN a.amount12 ELSE 0 END) AS liability12,
                              SUM(CASE WHEN b.coatid=4 THEN a.openingbal ELSE 0 END) AS income0,
                              SUM(CASE WHEN b.coatid=4 THEN a.amount1 ELSE 0 END) AS income1,
                              SUM(CASE WHEN b.coatid=4 THEN a.amount2 ELSE 0 END) AS income2,
                              SUM(CASE WHEN b.coatid=4 THEN a.amount3 ELSE 0 END) AS income3,
                              SUM(CASE WHEN b.coatid=4 THEN a.amount4 ELSE 0 END) AS income4,
                              SUM(CASE WHEN b.coatid=4 THEN a.amount5 ELSE 0 END) AS income5,
                              SUM(CASE WHEN b.coatid=4 THEN a.amount6 ELSE 0 END) AS income6,
                              SUM(CASE WHEN b.coatid=4 THEN a.amount7 ELSE 0 END) AS income7,
                              SUM(CASE WHEN b.coatid=4 THEN a.amount8 ELSE 0 END) AS income8,
                              SUM(CASE WHEN b.coatid=4 THEN a.amount9 ELSE 0 END) AS income9,
                              SUM(CASE WHEN b.coatid=4 THEN a.amount10 ELSE 0 END) AS income10,
                              SUM(CASE WHEN b.coatid=4 THEN a.amount11 ELSE 0 END) AS income11,
                              SUM(CASE WHEN b.coatid=4 THEN a.amount12 ELSE 0 END) AS income12,
                              SUM(CASE WHEN b.coatid=5 THEN a.openingbal ELSE 0 END) AS cost0,
                              SUM(CASE WHEN b.coatid=5 THEN a.amount1 ELSE 0 END) AS cost1,
                              SUM(CASE WHEN b.coatid=5 THEN a.amount2 ELSE 0 END) AS cost2,
                              SUM(CASE WHEN b.coatid=5 THEN a.amount3 ELSE 0 END) AS cost3,
                              SUM(CASE WHEN b.coatid=5 THEN a.amount4 ELSE 0 END) AS cost4,
                              SUM(CASE WHEN b.coatid=5 THEN a.amount5 ELSE 0 END) AS cost5,
                              SUM(CASE WHEN b.coatid=5 THEN a.amount6 ELSE 0 END) AS cost6,
                              SUM(CASE WHEN b.coatid=5 THEN a.amount7 ELSE 0 END) AS cost7,
                              SUM(CASE WHEN b.coatid=5 THEN a.amount8 ELSE 0 END) AS cost8,
                              SUM(CASE WHEN b.coatid=5 THEN a.amount9 ELSE 0 END) AS cost9,
                              SUM(CASE WHEN b.coatid=5 THEN a.amount10 ELSE 0 END) AS cost10,
                              SUM(CASE WHEN b.coatid=5 THEN a.amount11 ELSE 0 END) AS cost11,
                              SUM(CASE WHEN b.coatid=5 THEN a.amount12 ELSE 0 END) AS cost12,
                              SUM(CASE WHEN b.coacode BETWEEN '410000' AND '439999' THEN a.openingbal ELSE 0 END) AS penjualan0,
                              SUM(CASE WHEN b.coacode BETWEEN '410000' AND '439999' THEN a.amount1 ELSE 0 END) AS penjualan1,
                              SUM(CASE WHEN b.coacode BETWEEN '410000' AND '439999' THEN a.amount2 ELSE 0 END) AS penjualan2,
                              SUM(CASE WHEN b.coacode BETWEEN '410000' AND '439999' THEN a.amount3 ELSE 0 END) AS penjualan3,
                              SUM(CASE WHEN b.coacode BETWEEN '410000' AND '439999' THEN a.amount4 ELSE 0 END) AS penjualan4,
                              SUM(CASE WHEN b.coacode BETWEEN '410000' AND '439999' THEN a.amount5 ELSE 0 END) AS penjualan5,
                              SUM(CASE WHEN b.coacode BETWEEN '410000' AND '439999' THEN a.amount6 ELSE 0 END) AS penjualan6,
                              SUM(CASE WHEN b.coacode BETWEEN '410000' AND '439999' THEN a.amount7 ELSE 0 END) AS penjualan7,
                              SUM(CASE WHEN b.coacode BETWEEN '410000' AND '439999' THEN a.amount8 ELSE 0 END) AS penjualan8,
                              SUM(CASE WHEN b.coacode BETWEEN '410000' AND '439999' THEN a.amount9 ELSE 0 END) AS penjualan9,
                              SUM(CASE WHEN b.coacode BETWEEN '410000' AND '439999' THEN a.amount10 ELSE 0 END) AS penjualan10,
                              SUM(CASE WHEN b.coacode BETWEEN '410000' AND '439999' THEN a.amount11 ELSE 0 END) AS penjualan11,
                              SUM(CASE WHEN b.coacode BETWEEN '410000' AND '439999' THEN a.amount12 ELSE 0 END) AS penjualan12,
                              SUM(CASE WHEN b.coacode BETWEEN '511000' AND '512999' THEN a.openingbal ELSE 0 END) AS hpp0,
                              SUM(CASE WHEN b.coacode BETWEEN '511000' AND '512999' THEN a.amount1 ELSE 0 END) AS hpp1,
                              SUM(CASE WHEN b.coacode BETWEEN '511000' AND '512999' THEN a.amount2 ELSE 0 END) AS hpp2,
                              SUM(CASE WHEN b.coacode BETWEEN '511000' AND '512999' THEN a.amount3 ELSE 0 END) AS hpp3,
                              SUM(CASE WHEN b.coacode BETWEEN '511000' AND '512999' THEN a.amount4 ELSE 0 END) AS hpp4,
                              SUM(CASE WHEN b.coacode BETWEEN '511000' AND '512999' THEN a.amount5 ELSE 0 END) AS hpp5,
                              SUM(CASE WHEN b.coacode BETWEEN '511000' AND '512999' THEN a.amount6 ELSE 0 END) AS hpp6,
                              SUM(CASE WHEN b.coacode BETWEEN '511000' AND '512999' THEN a.amount7 ELSE 0 END) AS hpp7,
                              SUM(CASE WHEN b.coacode BETWEEN '511000' AND '512999' THEN a.amount8 ELSE 0 END) AS hpp8,
                              SUM(CASE WHEN b.coacode BETWEEN '511000' AND '512999' THEN a.amount9 ELSE 0 END) AS hpp9,
                              SUM(CASE WHEN b.coacode BETWEEN '511000' AND '512999' THEN a.amount10 ELSE 0 END) AS hpp10,
                              SUM(CASE WHEN b.coacode BETWEEN '511000' AND '512999' THEN a.amount11 ELSE 0 END) AS hpp11,
                              SUM(CASE WHEN b.coacode BETWEEN '511000' AND '512999' THEN a.amount12 ELSE 0 END) AS hpp12,
                              SUM(CASE WHEN b.coatid=3 THEN a.openingbal ELSE 0 END) AS setoran_modal0,
                              SUM(CASE WHEN b.coatid=3 THEN a.amount1 ELSE 0 END) AS setoran_modal1,
                              SUM(CASE WHEN b.coatid=3 THEN a.amount2 ELSE 0 END) AS setoran_modal2,
                              SUM(CASE WHEN b.coatid=3 THEN a.amount3 ELSE 0 END) AS setoran_modal3,
                              SUM(CASE WHEN b.coatid=3 THEN a.amount4 ELSE 0 END) AS setoran_modal4,
                              SUM(CASE WHEN b.coatid=3 THEN a.amount5 ELSE 0 END) AS setoran_modal5,
                              SUM(CASE WHEN b.coatid=3 THEN a.amount6 ELSE 0 END) AS setoran_modal6,
                              SUM(CASE WHEN b.coatid=3 THEN a.amount7 ELSE 0 END) AS setoran_modal7,
                              SUM(CASE WHEN b.coatid=3 THEN a.amount8 ELSE 0 END) AS setoran_modal8,
                              SUM(CASE WHEN b.coatid=3 THEN a.amount9 ELSE 0 END) AS setoran_modal9,
                              SUM(CASE WHEN b.coatid=3 THEN a.amount10 ELSE 0 END) AS setoran_modal10,
                              SUM(CASE WHEN b.coatid=3 THEN a.amount11 ELSE 0 END) AS setoran_modal11,
                              SUM(CASE WHEN b.coatid=3 THEN a.amount12 ELSE 0 END) AS setoran_modal12,
                              SUM(CASE WHEN a.coaid=5373 THEN a.openingbal ELSE 0 END) AS persediaan_farmasi0,
                              SUM(CASE WHEN a.coaid=5373 THEN a.amount1 ELSE 0 END) AS persediaan_farmasi1,
                              SUM(CASE WHEN a.coaid=5373 THEN a.amount2 ELSE 0 END) AS persediaan_farmasi2,
                              SUM(CASE WHEN a.coaid=5373 THEN a.amount3 ELSE 0 END) AS persediaan_farmasi3,
                              SUM(CASE WHEN a.coaid=5373 THEN a.amount4 ELSE 0 END) AS persediaan_farmasi4,
                              SUM(CASE WHEN a.coaid=5373 THEN a.amount5 ELSE 0 END) AS persediaan_farmasi5,
                              SUM(CASE WHEN a.coaid=5373 THEN a.amount6 ELSE 0 END) AS persediaan_farmasi6,
                              SUM(CASE WHEN a.coaid=5373 THEN a.amount7 ELSE 0 END) AS persediaan_farmasi7,
                              SUM(CASE WHEN a.coaid=5373 THEN a.amount8 ELSE 0 END) AS persediaan_farmasi8,
                              SUM(CASE WHEN a.coaid=5373 THEN a.amount9 ELSE 0 END) AS persediaan_farmasi9,
                              SUM(CASE WHEN a.coaid=5373 THEN a.amount10 ELSE 0 END) AS persediaan_farmasi10,
                              SUM(CASE WHEN a.coaid=5373 THEN a.amount11 ELSE 0 END) AS persediaan_farmasi11,
                              SUM(CASE WHEN a.coaid=5373 THEN a.amount12 ELSE 0 END) AS persediaan_farmasi12,
                              SUM(CASE WHEN a.coaid IN (4596,4854) THEN a.openingbal ELSE 0 END) AS hpp_farmasi0,
                              SUM(CASE WHEN a.coaid IN (4596,4854) THEN a.amount1 ELSE 0 END) AS hpp_farmasi1,
                              SUM(CASE WHEN a.coaid IN (4596,4854) THEN a.amount2 ELSE 0 END) AS hpp_farmasi2,
                              SUM(CASE WHEN a.coaid IN (4596,4854) THEN a.amount3 ELSE 0 END) AS hpp_farmasi3,
                              SUM(CASE WHEN a.coaid IN (4596,4854) THEN a.amount4 ELSE 0 END) AS hpp_farmasi4,
                              SUM(CASE WHEN a.coaid IN (4596,4854) THEN a.amount5 ELSE 0 END) AS hpp_farmasi5,
                              SUM(CASE WHEN a.coaid IN (4596,4854) THEN a.amount6 ELSE 0 END) AS hpp_farmasi6,
                              SUM(CASE WHEN a.coaid IN (4596,4854) THEN a.amount7 ELSE 0 END) AS hpp_farmasi7,
                              SUM(CASE WHEN a.coaid IN (4596,4854) THEN a.amount8 ELSE 0 END) AS hpp_farmasi8,
                              SUM(CASE WHEN a.coaid IN (4596,4854) THEN a.amount9 ELSE 0 END) AS hpp_farmasi9,
                              SUM(CASE WHEN a.coaid IN (4596,4854) THEN a.amount10 ELSE 0 END) AS hpp_farmasi10,
                              SUM(CASE WHEN a.coaid IN (4596,4854) THEN a.amount11 ELSE 0 END) AS hpp_farmasi11,
                              SUM(CASE WHEN a.coaid IN (4596,4854) THEN a.amount12 ELSE 0 END) AS hpp_farmasi12,
                              SUM(CASE WHEN b.coacode BETWEEN '113000' AND '113999' THEN a.openingbal ELSE 0 END) AS piutang0,
                              SUM(CASE WHEN b.coacode BETWEEN '113000' AND '113999' THEN a.amount1 ELSE 0 END) AS piutang1, 
                              SUM(CASE WHEN b.coacode BETWEEN '113000' AND '113999' THEN a.amount2 ELSE 0 END) AS piutang2, 
                              SUM(CASE WHEN b.coacode BETWEEN '113000' AND '113999' THEN a.amount3 ELSE 0 END) AS piutang3, 
                              SUM(CASE WHEN b.coacode BETWEEN '113000' AND '113999' THEN a.amount4 ELSE 0 END) AS piutang4, 
                              SUM(CASE WHEN b.coacode BETWEEN '113000' AND '113999' THEN a.amount5 ELSE 0 END) AS piutang5, 
                              SUM(CASE WHEN b.coacode BETWEEN '113000' AND '113999' THEN a.amount6 ELSE 0 END) AS piutang6, 
                              SUM(CASE WHEN b.coacode BETWEEN '113000' AND '113999' THEN a.amount7 ELSE 0 END) AS piutang7, 
                              SUM(CASE WHEN b.coacode BETWEEN '113000' AND '113999' THEN a.amount8 ELSE 0 END) AS piutang8, 
                              SUM(CASE WHEN b.coacode BETWEEN '113000' AND '113999' THEN a.amount9 ELSE 0 END) AS piutang9, 
                              SUM(CASE WHEN b.coacode BETWEEN '113000' AND '113999' THEN a.amount10 ELSE 0 END) AS piutang10, 
                              SUM(CASE WHEN b.coacode BETWEEN '113000' AND '113999' THEN a.amount11 ELSE 0 END) AS piutang11, 
                              SUM(CASE WHEN b.coacode BETWEEN '113000' AND '113999' THEN a.amount12 ELSE 0 END) AS piutang12, 
                              SUM(CASE WHEN a.coaid IN(4313,5037,5523) THEN a.openingbal ELSE 0 END) AS piutang_asuransi0, 
                              SUM(CASE WHEN a.coaid IN(4313,5037,5523) THEN a.amount1 ELSE 0 END) AS piutang_asuransi1, 
                              SUM(CASE WHEN a.coaid IN(4313,5037,5523) THEN a.amount2 ELSE 0 END) AS piutang_asuransi2, 
                              SUM(CASE WHEN a.coaid IN(4313,5037,5523) THEN a.amount3 ELSE 0 END) AS piutang_asuransi3, 
                              SUM(CASE WHEN a.coaid IN(4313,5037,5523) THEN a.amount4 ELSE 0 END) AS piutang_asuransi4, 
                              SUM(CASE WHEN a.coaid IN(4313,5037,5523) THEN a.amount5 ELSE 0 END) AS piutang_asuransi5, 
                              SUM(CASE WHEN a.coaid IN(4313,5037,5523) THEN a.amount6 ELSE 0 END) AS piutang_asuransi6, 
                              SUM(CASE WHEN a.coaid IN(4313,5037,5523) THEN a.amount7 ELSE 0 END) AS piutang_asuransi7, 
                              SUM(CASE WHEN a.coaid IN(4313,5037,5523) THEN a.amount8 ELSE 0 END) AS piutang_asuransi8, 
                              SUM(CASE WHEN a.coaid IN(4313,5037,5523) THEN a.amount9 ELSE 0 END) AS piutang_asuransi9, 
                              SUM(CASE WHEN a.coaid IN(4313,5037,5523) THEN a.amount10 ELSE 0 END) AS piutang_asuransi10, 
                              SUM(CASE WHEN a.coaid IN(4313,5037,5523) THEN a.amount11 ELSE 0 END) AS piutang_asuransi11, 
                              SUM(CASE WHEN a.coaid IN(4313,5037,5523) THEN a.amount12 ELSE 0 END) AS piutang_asuransi12,
                              SUM(CASE WHEN b.coacode BETWEEN '130000' AND '132999' THEN a.openingbal ELSE 0 END) AS aktiva_tetap0, 
                              SUM(CASE WHEN b.coacode BETWEEN '130000' AND '132999' THEN a.amount1 ELSE 0 END) AS aktiva_tetap1, 
                              SUM(CASE WHEN b.coacode BETWEEN '130000' AND '132999' THEN a.amount2 ELSE 0 END) AS aktiva_tetap2, 
                              SUM(CASE WHEN b.coacode BETWEEN '130000' AND '132999' THEN a.amount3 ELSE 0 END) AS aktiva_tetap3, 
                              SUM(CASE WHEN b.coacode BETWEEN '130000' AND '132999' THEN a.amount4 ELSE 0 END) AS aktiva_tetap4, 
                              SUM(CASE WHEN b.coacode BETWEEN '130000' AND '132999' THEN a.amount5 ELSE 0 END) AS aktiva_tetap5, 
                              SUM(CASE WHEN b.coacode BETWEEN '130000' AND '132999' THEN a.amount6 ELSE 0 END) AS aktiva_tetap6, 
                              SUM(CASE WHEN b.coacode BETWEEN '130000' AND '132999' THEN a.amount7 ELSE 0 END) AS aktiva_tetap7, 
                              SUM(CASE WHEN b.coacode BETWEEN '130000' AND '132999' THEN a.amount8 ELSE 0 END) AS aktiva_tetap8, 
                              SUM(CASE WHEN b.coacode BETWEEN '130000' AND '132999' THEN a.amount9 ELSE 0 END) AS aktiva_tetap9, 
                              SUM(CASE WHEN b.coacode BETWEEN '130000' AND '132999' THEN a.amount10 ELSE 0 END) AS aktiva_tetap10, 
                              SUM(CASE WHEN b.coacode BETWEEN '130000' AND '132999' THEN a.amount11 ELSE 0 END) AS aktiva_tetap11, 
                              SUM(CASE WHEN b.coacode BETWEEN '130000' AND '132999' THEN a.amount12 ELSE 0 END) AS aktiva_tetap12
                              FROM gl_summary a
                              INNER JOIN gl_coa b ON a.coaid=b.coaid
                              WHERE a.gpid=$gpid");
      
      $laba_ditahan = $base->dbGetOne("SELECT SUM(CASE WHEN c.coatid IN(3,4) THEN a.closingbal ELSE a.closingbal *-1 END)
                                FROM gl_summary a, gl_period b, gl_coa c
                                WHERE a.gpid=b.gpid AND DATE(b.gpbegin)<'$year-01-01' AND a.coaid=c.coaid AND c.coatid>=3");
      
      $equity = $laba_ditahan + $rs->fields['income'] - $rs->fields['cost'];

      $cur_ratio = $rs->fields['aset_lancar']/$rs->fields['hutang_lancar'];
      $acid_test = ($rs->fields['aset_lancar'] - $rs->fields['persediaan'])/$rs->fields['hutang_lancar'];
      $cash_ratio = $rs->fields['kas_bank']/$rs->fields['hutang_lancar'];
      $debt_to_equity = $equity/$rs->fields['liability'];
      $working_capital = ($rs->fields['aset_lancar'] - $rs->fields['hutang_lancar']) / $rs->fields['aktiva'];
      $gross_profit_margin = ($rs->fields['penjualan']-$rs->fields['hpp'])/$rs->fields['penjualan'];
      $net_profit_margin = ($rs->fields['income']-$rs->fields['cost'])/$rs->fields['income'];
      $roi = ($rs->fields['income']-$rs->fields['cost'])/$rs->fields['aktiva'];
      $roe = ($rs->fields['income']-$rs->fields['cost'])/$equity;
      $persediaan = ($rs->fields['hpp_farmasi'] == 0 || $rs->fields['persediaan'] == 0) ? 0 : ($rs->fields['hpp_farmasi']/$rs->fields['persediaan']);
      $colection = $rs->fields['piutang']/$rs->fields['piutang_asuransi']/360;
      $perputaran_aktiva = $rs->fields['income']/$rs->fields['aktiva_tetap'];
      $perputaran_aset = $rs->fields['income']/$rs->fields['aktiva'];

      $tpl->assign(array(
        'tahun' => $year,
        'curr_ratio' => round($cur_ratio,2),
        'acid_test' => round($acid_test,2),
        'cash_ratio' => round($cash_ratio,2),
        'debt_to_equity_ratio' => round($debt_to_equity,2),
        'working_capital' => round($working_capital,2),
        'gross_profit_margin' => round($gross_profit_margin,2),
        'net_profit_margin' => round($net_profit_margin,2),
        'roi' => round($roi,2),
        'roe' => round($roe,2),
        'vpersediaan' => round($persediaan,2),
        'colection' => round($colection,3),
        'perputaran_aktiva' => round($perputaran_aktiva,2),
        'perputaran_aset' => round($perputaran_aset,2)
      ));
      
      $data = array();
      $total_cur_ratio  = $total_acid_test = $total_cash_ratio = $total_debt_to_equity = $total_gross_profit_margin  = 0;
      for ($i=0;$i<=12;$i++){
        $hutang_lancar = ($rs->fields['hutang_lancar'.$i]==0)?1:$rs->fields['hutang_lancar'.$i];
        $liability = ($rs->fields['liability'.$i]==0)?1:$rs->fields['liability'.$i];
        $penjualan = ($rs->fields['penjualan'.$i]==0)?1:$rs->fields['penjualan'.$i];
        $income = ($rs->fields['income'.$i]==0)?1:$rs->fields['income'.$i];
        $aktiva = ($rs->fields['aktiva'.$i]==0)?1:$rs->fields['aktiva'.$i];
        $equity_bln = $rs->fields['setoran_modal'.$i]+$rs->fields['income'.$i]-$rs->fields['cost'.$i];
        $equity_bln = ($equity_bln==0)?1:$equity_bln;
        $persediaan_farmasi = ($rs->fields['persediaan_farmasi'.$i]==0)?1:$rs->fields['persediaan_farmasi'.$i];
        $piutang_asuransi  = ($rs->fields['piutang_asuransi'.$i]==0)?1:$rs->fields['piutang_asuransi'.$i];
        $aktiva_tetap = ($rs->fields['aktiva_tetap'.$i]==0)?1:$rs->fields['aktiva_tetap'.$i];
        //if($i==0) {$rs->fields['income0'] = $laba_ditahan; var_dump($laba_ditahan, $aktiva_tetap);}

        $data['cur_ratio'][$i] = $rs->fields['aset_lancar'.$i]/$hutang_lancar;
        $data['acid_test'][$i] = ($rs->fields['aset_lancar'.$i] - $rs->fields['persediaan'.$i])/$hutang_lancar;
        $data['cash_ratio'][$i] = $rs->fields['kas_bank'.$i]/$hutang_lancar;
        $data['working_capital'][$i] = ($rs->fields['aset_lancar'.$i] - $rs->fields['hutang_lancar'.$i])/$aktiva;
        $data['gross_profit_margin'][$i] = ($rs->fields['penjualan'.$i]-$rs->fields['hpp'.$i])/$penjualan;
        $data['net_profit_margin'][$i] = ($rs->fields['income'.$i]-$rs->fields['cost'.$i])/$income;
        $data['roi'][$i] = $rs->fields['income'.$i]-$rs->fields['cost'.$i]/$aktiva;
        $data['roe'][$i] = $rs->fields['income'.$i]-$rs->fields['cost'.$i]/$equity_bln;
        $data['persediaan'][$i] = $rs->fields['hpp_farmasi'.$i]/$persediaan_farmasi;
        $data['colection'][$i] = $rs->fields['piutang'.$i]/$piutang_asuransi/360;
        $data['perputaran_aktiva'][$i] = $rs->fields['income'.$i]/$aktiva_tetap;
        $data['perputaran_aset'][$i] = $rs->fields['income'.$i]/$aktiva;

        $total_cur_ratio += $rs->fields['aset_lancar'.$i]/$hutang_lancar;
        $total_acid_test += ($rs->fields['aset_lancar'.$i] - $rs->fields['persediaan'.$i])/$hutang_lancar;
        $total_cash_ratio += $rs->fields['kas_bank'.$i]/$hutang_lancar;
        $total_working_capital += ($rs->fields['aset_lancar'.$i] - $rs->fields['hutang_lancar'.$i])/$aktiva;
        $total_gross_profit_margin += ($rs->fields['penjualan'.$i]-$rs->fields['hpp'.$i])/$penjualan;
        $total_net_profit_margin += ($rs->fields['income'.$i]-$rs->fields['cost'.$i])/$income;
        $total_roi += $rs->fields['income'.$i]-$rs->fields['cost'.$i]/$aktiva;
        $total_roe += $rs->fields['income'.$i]-$rs->fields['cost'.$i]/$equity_bln;
        $total_persediaan += $rs->fields['hpp_farmasi'.$i]/$persediaan_farmasi;
        $total_colection += $rs->fields['piutang'.$i]/$piutang_asuransi/360;
        $total_perputaran_aktiva += $rs->fields['income'.$i]/$aktiva_tetap;
        $total_perputaran_aset += $rs->fields['income'.$i]/$aktiva;

        if($i==0){
          $data['debt_to_equity'][$i] = $laba_ditahan/$liability; 
          $total_debt_to_equity += $laba_ditahan/$liability;
        }
        else{
          $data['debt_to_equity'][$i] = ($rs->fields['income'.$i] - $rs->fields['cost'.$i])/$liability;
          $total_debt_to_equity += ($rs->fields['income'.$i] - $rs->fields['cost'.$i])/$liability;
        }
      }

      for ($i=0;$i<=12;$i++){
        
        $tpl->assign(array(
          'curr_ratio'.$i => round($data['cur_ratio'][$i]/$total_cur_ratio*$cur_ratio,3),
          'acid_test'.$i => round($data['acid_test'][$i]/$total_acid_test*$acid_test,3),
          'cash_ratio'.$i => round($data['cash_ratio'][$i]/$total_cash_ratio*$cash_ratio,3),
          'debt_to_equity_ratio'.$i => round($data['debt_to_equity'][$i]/$total_debt_to_equity*$debt_to_equity,3),
          'working_capital'.$i => round($data['working_capital'][$i]/$total_working_capital*$working_capital,3),
          'gross_profit_margin'.$i => round($data['gross_profit_margin'][$i]/$total_gross_profit_margin*$gross_profit_margin,3),
          'net_profit_margin'.$i => round($data['net_profit_margin'][$i]/$total_net_profit_margin*$net_profit_margin,3),
          'roi'.$i => round($data['roi'][$i]/$total_roi*$roi,3),
          'roe'.$i => round($data['roe'][$i]/$total_roe*$roe,3),
          'vpersediaan'.$i => round($data['persediaan'][$i]/$total_persediaan*$persediaan,3),
          'colection'.$i => round($data['colection'][$i]/$total_colection*$colection,4),
          'perputaran_aktiva'.$i => round($data['perputaran_aktiva'][$i]/$total_perputaran_aktiva*$perputaran_aktiva,4),
          'perputaran_aset'.$i => round($data['perputaran_aset'][$i]/$total_perputaran_aset*$perputaran_aset,4),
        ));
      }


      $this->tpl = $tpl;
    }

    /**
    * function sub_report_income_statement_rev
    * By Rahmat 15032017
    * Income Statement New Format, Gabungan Income Statement By Cost Center, Income Statement By Medical Support Dan Grouping Coa Beban.
  */
  function sub_report_income_statement_rev ($base) /*{{{*/
  {
    //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('pl_rev_printable.html');

    $ryear = $this->get_var('ryear', date('Y'));
    $rmonth = $this->get_var('rmonth', date('m'));
    $rmonth = str_pad($rmonth, 2, '0', STR_PAD_LEFT);

    $startdate = '01-01-'.$ryear;
    $enddate = date('t-m-Y', strtotime('01-'.$rmonth.'-'.$ryear));

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=INCOME_STATEMENT_NEW_FORMAT_{$ryear}_{$rmonth}.xls');
      $this->no_format_money = true;
    }

    if($rmonth > 12)
    {
    	$sql_filter = " AND a.gttid = -".$rmonth." ";
    	$rmonth = 12;
    }

    $sql = "SELECT COALESCE(c.dccgid, 7) AS dccgid, e.group_name, (CASE WHEN b.dccid = 0 THEN 25 ELSE COALESCE(b.dccid, 25) END) AS dccid,
              c.dcccode, c.dccname, SUM(CASE WHEN d.is_akun_penunjang = 'f' THEN b.credit - b.debet ELSE 0 END) AS nominal,
              SUM(CASE WHEN d.unit = '2' AND d.is_akun_penunjang = 't' THEN b.credit - b.debet ELSE 0 END) AS farmasi,
              SUM(CASE WHEN d.unit = '3' AND d.is_akun_penunjang = 't' THEN b.credit - b.debet ELSE 0 END) AS radiologi,
              SUM(CASE WHEN d.unit = '4' AND d.is_akun_penunjang = 't' THEN b.credit - b.debet ELSE 0 END) AS laboratorium,
              SUM(CASE WHEN d.unit = '5' AND d.is_akun_penunjang = 't' THEN b.credit - b.debet ELSE 0 END) AS fisioterapi,
              SUM(CASE WHEN d.unit = '6' AND d.is_akun_penunjang = 't' THEN b.credit - b.debet ELSE 0 END) AS vk,
              SUM(CASE WHEN d.unit = '7' AND d.is_akun_penunjang = 't' THEN b.credit - b.debet ELSE 0 END) AS ok_umum,
              SUM(CASE WHEN d.unit = '8' AND d.is_akun_penunjang = 't' THEN b.credit - b.debet ELSE 0 END) AS ok_mata
            FROM gl_trans a
            INNER JOIN gl_transdetail b ON a.gltid = b.gltid
            LEFT JOIN dept_cost_center c ON CASE WHEN b.dccid = 0 THEN 25 ELSE COALESCE(b.dccid, 25) END = c.dccid
            INNER JOIN gl_coa d ON b.coaid = d.coaid
            LEFT JOIN dept_cost_center_group e ON COALESCE(c.dccgid, 7) = e.dccgid
            WHERE d.coatid = 4 AND a.is_posted = 't'
              AND DATE_PART('MONTH', a.trans_date) = $rmonth
              AND DATE_PART('YEAR', a.trans_date) = $ryear
              {$sql_filter}
            GROUP BY COALESCE(c.dccgid, 7), e.group_name, (CASE WHEN b.dccid = 0 THEN 25 ELSE COALESCE(b.dccid, 25) END), c.dcccode, c.dccname
            ORDER BY COALESCE(c.dccgid, 7), c.dcccode";
    $rsin = $base->dbQuery($sql);

    $row_income = false;
    while (!$rsin->EOF) {
      $row_income = true;

      // Record PENDAPATAN ALL
      $record[$rsin->fields['dccgid']][$rsin->fields['dccname']] += $rsin->fields['nominal'];

      // Record PENDAPATAN PENUNJANG MEDIS, Punten Hardcode because get data nya ke field unit bukan cost center
      $record[4]['FARMASI'] += $rsin->fields['farmasi'];
      $record[4]['RADIOLOGI'] += $rsin->fields['radiologi'];
      $record[4]['LABORATORIUM'] += $rsin->fields['laboratorium'];
      $record[4]['FISIOTERAPI'] += $rsin->fields['fisioterapi'];
      $record[4]['VK'] += $rsin->fields['vk'];
      $record[4]['OK UMUM'] += $rsin->fields['ok_umum'];

      // Record PENDAPATAN UPF MATA, Punten Hardcode because get data nya ke field unit bukan cost center
      $record[5]['OK MATA'] += $rsin->fields['ok_mata'];

      $rsin->MoveNext();
    }

    ksort($record);

    if (!$row_income)
      $tpl->assign('income', '');
    else {
      $tpl1 =& $tpl->defineDynamicBlock('income');
      $tpl2 =& $tpl1->defineDynamicBlock('row_income');
      $header_income = '';
      $noo = 0;
      $no = 1;
      foreach ($record as $dccgid => $data) {
        $group_name = $base->dbGetOne("SELECT group_name FROM dept_cost_center_group WHERE dccgid = ".$dccgid);

        foreach ($data as $cost_center => $nilai) {
          if ($header_income != $group_name) {
            $tr_income = '<tr>
                            <td align="center"><b>'.$no++.'</b></td>
                            <td colspan="2"><b>'.$group_name.'</b></td>
                          </tr>';

            if ($noo > 0)
              $tr_sub_income = '<tr>
                                <td colspan="2" align="right"><b>TOTAL '.$income_header.'</b></td>
                                <td align="right"><b>'.$this->format_money($base, $totat_sub_income).'</b></td>
                              </tr>';
            else
              $tr_sub_income = '';

            $noo++;
            $income_header = $group_name;
            $totat_sub_income = 0;
          } else
            $tr_income = $tr_sub_income = '';

          $tpl1->assignDynamic('row_income', array(
            'HEAD_INCOME'     => $tr_income,
            'SUB_INCOME'      => $tr_sub_income,
            'VDESC_INCOME'    => $cost_center,
            'VAMOUNT_INCOME'  => $this->format_money($base, $nilai),
          ));

          $header_income = $group_name;
          $totat_sub_income += $nilai;
          $totat_income += $nilai;

          $tpl1->parseConcatDynamic('row_income');
        }
      }
    }

    $sql = "SELECT COALESCE(f.groupname, 'BEBAN LAINNYA') AS header, f.urutan AS header_urutan, COALESCE(e.groupname, 'BEBAN LAINNYA') AS detail,
              e.urutan AS detail_urutan, SUM(b.debet - b.credit) AS nominal
            FROM gl_trans a
            INNER JOIN gl_transdetail b ON a.gltid = b.gltid
            INNER JOIN gl_coa c ON c.coaid = b.coaid
            LEFT JOIN group_beban_mapping_pl d ON b.coaid = d.coaid
            LEFT JOIN group_beban_pl e ON d.gbplid = e.gbplid
            LEFT JOIN group_beban_pl f ON e.parent_gbplid = f.gbplid
            WHERE c.coatid = 5 AND a.is_posted = 't'
              AND DATE_PART('MONTH', a.trans_date) = $rmonth
              AND DATE_PART('YEAR', a.trans_date) = $ryear
              {$sql_filter}
            GROUP BY header, header_urutan, detail, detail_urutan
            ORDER BY header_urutan, detail_urutan";
    $rscost = $base->dbQuery($sql);

    $tpl1 =& $tpl->defineDynamicBlock('cost');
    $tpl2 =& $tpl1->defineDynamicBlock('row_cost');
    $row_cost = false;
    $header_cost = '';
    $noo = 0;
    $no = 1;
    while (!$rscost->EOF) {
      $row_cost = true;

      if ($header_cost != $rscost->fields['header']) {
        $tr_cost = '<tr>
                      <td align="center"><b>'.$no++.'</b></td>
                      <td colspan="2"><b>'.$rscost->fields['header'].'</b></td>
                    </tr>';

        if ($noo > 0)
          $tr_sub_cost = '<tr>
                            <td colspan="2" align="right"><b>TOTAL '.$cost_header.'</b></td>
                            <td align="right"><b>'.$this->format_money($base, $totat_sub_cost).'</b></td>
                          </tr>';
        else
          $tr_sub_cost = '';

        $noo++;
        $cost_header = $rscost->fields['header'];
        $totat_sub_cost = 0;
      } else
        $tr_cost = $tr_sub_cost = '';

      $tpl1->assignDynamic('row_cost', array(
        'HEAD_COST'     => $tr_cost,
        'SUB_COST'      => $tr_sub_cost,
        'VDESC_COST'    => '&nbsp;&nbsp;'.$rscost->fields['detail'],
        'VAMOUNT_COST'  => $this->format_money($base, $rscost->fields['nominal']),
      ));

      $header_cost = $rscost->fields['header'];
      $totat_sub_cost += $rscost->fields['nominal'];
      $totat_cost += $rscost->fields['nominal'];

      $tpl1->parseConcatDynamic('row_cost');
      $rscost->MoveNext();
    }

    if (!$row_cost)
      $tpl->assign('cost', '');

    $total_laba_rugi = $totat_income - $totat_cost;

    $this->info_rs($base, $tpl);
    $tpl->assign(array(
      'VPERIOD'       => strtoupper(date('F Y', strtotime('01-'.$rmonth.'-'.$ryear))),
      'myurl'         => "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]",

      'INCOME_HEAD'   => $income_header,
      'SUB_INCOME'    => $this->format_money($base, $totat_sub_income),
      'TOT_INCOME'    => $this->format_money($base, $totat_income),

      'COST_HEAD'     => $cost_header,
      'SUB_COST'      => $this->format_money($base, $totat_sub_cost),
      'TOT_COST'      => $this->format_money($base, $totat_cost),

      'TOT_LABA_RUGI' => $this->format_money($base, $total_laba_rugi),
      'header_print' => ($this->get_var('xls')!='yes') ? $this->temp_kop_surat($base) : '',
      'header_excel' => ($this->get_var('xls')=='yes') ? $this->temp_kop_excel($base) : '',

    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_report_income_statement_by_case_dokter_rev ($base)/*{{{*/
  {
    //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('new_pl_printable_case_dokter_rev.html');

    $tpl->defineDynamicBlock(array('row'));
    $this->_fill_static_report($base, $tpl);

    $rmonth = $this->get_var('rmonth', date('m'));
    $ryear = $this->get_var('ryear', date('Y'));
    $vdk = $this->get_var('doctor_id');

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=INCOME_STATEMENT_BY_CASE_DOKTER_{$ryear}_{$rmonth}.xls');
      $this->no_format_money = true;
    }

     if($rmonth > 12)
     {
     	$bulan_period = 12;
     	$sql_filter = " AND a.gttid = -".$rmonth." ";
     }
     else
     	$bulan_period = $rmonth;

    //check
    $sql = "SELECT a.*, DATE_PART('MONTH', a.gpbegin) AS month_begin
            FROM gl_period a
            WHERE DATE('$ryear-$bulan_period-1') BETWEEN a.gpbegin AND a.gpend
            ORDER BY a.gpbegin DESC ";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
    {
      $tpl->assign('row', '');
      $tpl->assign('row2', '');

      $this->tpl = $tpl;
      return;
    }

    $gpid = $rs->fields['gpid'];
    $date_prev = date("Y-m-d", mktime(0, 0, 0, $rmonth - 1, 1, $ryear - 1));
    $header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);
    $tpl->assign(array(
      'RMONTH'  => $rmonth,
      'RYEAR'   => $ryear,
      'GPID'    => $gpid,
      'VPERIOD' => "Year $ryear , Month $rmonth",
      'VBLN_PREV'=> 'Real',
      'VBLN'=>      '',
      'VTHN'=>      '',
      'WHAT'=>      '',
      'VDK' => $vdk,
      'header_print' => ($this->get_var('xls')!='yes') ? $header_print : '',
      'header_excel' => ($this->get_var('xls')=='yes') ? $header_excel : '',
    ));

    $sql    = "SELECT * FROM (
                            (
                            SELECT e.did,b.coaid,
                                  e.name_short, d.coacode,d.coaname,d.coatid,
                                  SUM(b.debet) as debet, SUM(b.credit) as credit,
                                  SUM(CASE WHEN b.debet <> 0 THEN 1
                                       ELSE 0 END) as count_debet,
                                  SUM(CASE WHEN b.credit <> 0 THEN 1
                                       ELSE 0 END) as count_credit,
                                  d.default_debet, d.allow_post
                                  FROM gl_trans a 
                                                  LEFT JOIN
                                                  (
                                                    SELECT COALESCE(o.did,p.did) AS real_did,n.regpid,n.doctor_id,n.current_dept_nr
                                                    FROM regpatient n
                                                    LEFT JOIN
                                                    (
                                                      SELECT MIN(a.did) AS did, c.pid
                                                      FROM doctor_dept a, emp b, person c
                                                      WHERE a.empid=b.empid AND b.pid=c.pid AND c.is_doctor='t'
                                                      GROUP BY c.pid
                                                    ) p ON ((n.is_inpatient='t' OR n.current_dept_nr=26) AND n.doctor_id=p.pid)
                                                    LEFT JOIN department o ON (n.is_inpatient='f' AND n.current_dept_nr=o.did AND n.current_dept_nr<>26)
                                                  ) f ON (a.regpid=f.regpid)
                                                  LEFT JOIN department e ON (f.current_dept_nr=e.did),
                            
                                  gl_transdetail b, gl_coa d,bill_patient_row x 
                                  WHERE a.gltid=b.gltid AND b.coaid=d.coaid
                                  AND d.coatid>=4
                                  AND date_part('month',a.trans_date) = $bulan_period
                                  AND date_part('year',a.trans_date) = $ryear
                                  AND a.is_posted='t'
                                  AND b.bprid=x.bprid      
                                  AND x.doctor_id=".$this->get_var('doctor_id')."
                                  ".$sql_filter."
                                  GROUP BY e.did,b.coaid,d.default_debet, d.allow_post,
                                  e.name_short, d.coacode,d.coaname,d.coatid
                                  ORDER BY
                                  e.name_short,d.coatid,d.coacode
                            )
                            UNION ALL
                            (
                            SELECT e.did,a.coaid,e.name_short,c.coacode,c.coaname,c.coatid,
                                SUM(a.debet) as debet, SUM(a.credit) as credit,
                                    SUM(CASE WHEN a.debet <> 0 THEN 1
                                         ELSE 0 END) as count_debet,
                                    SUM(CASE WHEN a.credit <> 0 THEN 1
                                       ELSE 0 END) as count_credit,
                                       c.default_debet, c.allow_post
                            FROM gl_transdetail a
                            LEFT JOIN bill_patient_row b ON (b.bill_id=a.gttid_type)
                            LEFT JOIN gl_coa c ON (a.coaid=c.coaid)
                            LEFT JOIN regpatient d ON (b.regpid=d.regpid)
                            LEFT JOIN department e ON (d.current_dept_nr=e.did)
                            WHERE a.gttid=10
                            AND b.bphid IN (16,10)
                            AND b.coaid_cost=a.coaid
                            --AND to_char(a.trans_date,'MM-YYYY') = '$bulan_period-$ryear'
                            AND date_part('month',a.trans_date) = $bulan_period
                                  AND date_part('year',a.trans_date) = $ryear
                            AND b.doctor_id=".$this->get_var('doctor_id')."
                                  ".$sql_filter."
                            GROUP BY
                            e.did,a.coaid,e.name_short,c.coacode,c.coaname,c.coatid,
                                --a.debet,a.credit,
                             (CASE WHEN a.debet <> 0 THEN 1
                                       ELSE 0 END),
                                  (CASE WHEN a.credit <> 0 THEN 1
                                       ELSE 0 END),
                                       c.default_debet, c.allow_post
                            
                            )  ) as data
                             ORDER BY
                                  name_short,coatid,coacode";
    $rs0 = $base->dbquery($sql);

    //echo "<pre>".$sql."</pre>";

    $tot_income = $tot_cost = $old_did = $old_coatid = $total_all = 0;
    $tot_count = $tot_ = $old_did = $old_coatid = $total_all = 0;

    $old_name_short = '';
    while (!$rs0->EOF)
    {
      if ($tbtype == '')
      {
        //$sales = $this->hitung_gl_income($base,$sql,$tpl,'',true);
      }
      else //group
      {
        //$sales = $this->hitung_gl_income($base,$sql,$tpl,'',false);
      }

      //buat subtotal cost / income
      if ((($old_coatid != 0) && ($old_coatid != $rs0->fields['coatid'])) ||
      (($old_did != 0) && ($old_did != $rs0->fields['did'])))
      {
        if ($old_coatid==4)
        {
          $addtxt = 'Income';
          $subtot = $tot_income;
        }
        else
        {
          $addtxt = 'Cost';
          $subtot = $tot_cost;
        }

        $subcount = $tot_count;

        $tpl->assignDynamic('row', array(
        'VNO'       => '&nbsp;',
        'VCOA'      => '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$old_name_short.' : '.$addtxt.'</b>',
        'VDESC'     => '',
        'ADD'       => '',
        'SBLN_PREV' => '<b>'.$this->format_money($base,$subtot).'</b>',
        'TCOUNT'    => '',
        'BUDGET_M'  => '<b>'.'</b>',
        'STHN'      => '<b>'.'</b>',
        'SBLN'      => '<b>'.'</b>',
        ));
        $tpl->parseConcatDynamic('row');

        $tpl->assignDynamic('row', array(
            'VNO' => '&nbsp;',
            'VCOA'=> '&nbsp;',
            'VDESC'=> '',
            'ADD'=> '',
            'SBLN_PREV'=> '',
            'SBLN'=> '',
            'BUDGET_M'=> '',
            'STHN'=> '',
        ));
        $tpl->parseConcatDynamic('row');

      }

      //buat subtotal dccname
      if (($old_did != 0) && ($old_did != $rs0->fields['did']))
      {
        $tpl->assignDynamic('row', array(
          'VNO' => '&nbsp;',
          'VCOA'=> '<b>'.$old_name_short.' TOTAL </b>',
          'VDESC'=> '',
          'ADD'=> '',
          'SBLN_PREV'=> '<b>'.$this->format_money($base,$tot_income - $tot_cost).'</b>',
          'TCOUNT'    => '',
          'BUDGET_M'=> '<b>'.'</b>',
          'STHN'=> '<b>'.'</b>',
          'SBLN'=> '<b>'.'</b>',
        ));
        $tpl->parseConcatDynamic('row');

        //total all
        $total_all += ($tot_income - $tot_cost);

        for ($i=0; $i<2;$i++)
        {
          $tpl->assignDynamic('row', array(
              'VNO' => '&nbsp;',
              'VCOA'=> '&nbsp;',
              'VDESC'=> '',
              'ADD'=> '',
              'SBLN_PREV'=> '',
              'SBLN'=> '',
              'BUDGET_M'=> '',
              'STHN'=> '',
          ));
          $tpl->parseConcatDynamic('row');
        }

        //reset
        $tot_income = $tot_cost = 0;
      }

      //fill detail values

      if ($rs0->fields['default_debet'] == 'f')
      {
        $val = $rs0->fields['credit'] - $rs0->fields['debet'];
      }
      else
      {
        $val = $rs0->fields['debet'] - $rs0->fields['credit'];
      }

      $tot_count = $rs0->fields['count_credit'] - $rs0->fields['count_debet'];

      if ($rs0->fields['coatid'] == 4) //income
      {
        $tot_income += $val;
      }
      else
      {
        $tot_cost += $val;
      }


      $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> $rs0->fields['coacode'].' '.$rs0->fields['coaname'],
        'VDESC'=> '',
        'ADD'=> '',
        'BUDGET_M'=> $this->format_money($base,$rs0->fields['budget_m']),
        'SBLN'=> '',
        'SBLN_PREV'=> $this->format_money($base,$val),
        'TCOUNT'    => '<b>'.$tot_count.'</b>',
        'STHN'=> '',
      ));
      $tpl->parseConcatDynamic('row');


      $old_did = $rs0->fields['did'];
      $old_name_short  = $rs0->fields['name_short'] == '' ? 'Others' : $rs0->fields['name_short'];
      $old_coatid  = $rs0->fields['coatid'];
      $rs0->moveNext();
    }
    //buat nilai yang paling akhir
    if ($old_coatid==4)
    {
      $addtxt = 'Income';
      $subtot = $tot_income;
    }
    else
    {
      $addtxt = 'Cost';
      $subtot = $tot_cost;
    }

    $tpl->assignDynamic('row', array(
    'VNO' => '&nbsp;',
    'VCOA'=> '<b>&nbsp;&nbsp;&nbsp;&nbsp;'.$old_name_short.' : '.$addtxt.'</b>',
    'VDESC'=> '',
    'ADD'=> '',
    'SBLN_PREV'=> '<b>'.$this->format_money($base,$subtot).'</b>',
    'TCOUNT'    => '',
    'BUDGET_M'=> '<b>'.'</b>',
    'STHN'=> '<b>'.'</b>',
    'SBLN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
        'VNO' => '&nbsp;',
        'VCOA'=> '&nbsp;',
        'VDESC'=> '',
        'ADD'=> '',
        'SBLN_PREV'=> '',
        'SBLN'=> '',
        'BUDGET_M'=> '',
        'STHN'=> '',
    ));
    $tpl->parseConcatDynamic('row');

    $tpl->assignDynamic('row', array(
          'VNO' => '&nbsp;',
          'VCOA'=> '<b>'.$old_name_short.' TOTAL </b>',
          'VDESC'=> '',
          'ADD'=> '',
          'SBLN_PREV'=> '<b>'.$this->format_money($base,$tot_income - $tot_cost).'</b>',
          'BUDGET_M'=> '<b>'.'</b>',
          'STHN'=> '<b>'.'</b>',
          'SBLN'=> '<b>'.'</b>',
    ));
    $tpl->parseConcatDynamic('row');

    //total all
    $total_all += ($tot_income - $tot_cost);

    $tpl->Assign('TOTALL',$this->format_money($base,$total_all));
    $tpl->Assign('NMDOKTER',$base->dbGetOne("SELECT name_real FROM person WHERE pid=".$this->get_var('doctor_id')));


    if ($this->get_var('xls')=='yes')
    {
      //langsung aja
      $tpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;
  }/*}}}*/

  	function sub_utang_dokter ($base)
  	{
    	// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    	$tpl = $base->_get_tpl('utang_dokter.html');

    	$tpl->defineDynamicBlock(array('row', 'search'));

      $xls = $this->get_var('xls', '', 'txt');
      if ($xls == 'yes') {
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=Hutang_dokter.xls');
          $tpl->assign('search', '');
      }

      	$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
      	// add by man
     	$header_print = $this->temp_kop_surat($base);
     	$header_excel = $this->temp_kop_excel($base);
     	$tpl->assign(array(
        	'header_print' => ($xls != 'yes') ?  $header_print : '',
        	'header_excel' => ($xls == 'yes') ? $header_excel : '',
		'TITLE' => ($xls == 'yes') ? 'Aging AP Dokter' : '',
		'PERIODE' => ($xls == 'yes') ? 'Periode: '.date('d-m-Y',strtotime($tgl1)) : '',
		'TABLE_STYLE_EXCEL' => ($xls == 'yes') ? "font-family: 'Tw Cen MT', sans-serif;font-size:8pt;" : '',
     	));
	// end by man

    	$pid_dokter = $this->get_var('pid_dokter');
    	$show = $this->get_var('show');

    	if ($show == '') $sql = "SELECT 1 WHERE 1 = 2";
	    else
	    {
	    	$coaid_dr_ap_ctrl_ac = $base->dbGetOne("SELECT coaid FROM gl_coa a WHERE a.default_account = 'MY_DR_AP_CTRL_ACC'");

	    	if ($pid_dokter != '') $add_filter = " AND COALESCE(c.pid, 0) = ".$pid_dokter;

	    	$sql = "SELECT c.pid,SUM(b.credit - b.debet) AS nominal, (CASE WHEN COALESCE(c.pid, 0) = 0 THEN 'LAIN - LAIN' ELSE c.name_real END) AS nama_dokter
					FROM gl_trans a
	                INNER JOIN gl_transdetail b ON a.gltid = b.gltid
					LEFT JOIN person c ON (CASE WHEN a.gttid IN (17, 19) THEN a.coid ELSE 0 END) = c.pid
					WHERE b.coaid = $coaid_dr_ap_ctrl_ac AND DATE(a.trans_date) <= '$tgl1' $add_filter
					GROUP BY nama_dokter,c.pid
					HAVING SUM(b.credit - b.debet) <> 0
					ORDER BY nama_dokter";
	    }

	    $rs = $base->dbQuery($sql);

	    if ($rs->EOF) $tpl->assign('row','<tr><td colspan="3">&nbsp;</td></tr>');

	    $total = 0;
	    $no = 1;
	    while (!$rs->EOF)
	    {
	    	$tpl->assignDynamic('row', array(
	    		'vno' 			=> $no++,
	    		'nama_dokter'	=> ($xls != 'yes') ? '<a href="javascript:void(0)" onclick="check_detail('.$rs->fields['pid'].')">'.$rs->fields['nama_dokter'].'</a>' : $rs->fields['nama_dokter'],
	    		'nominal' 		=> $xls == 'yes' ? $rs->fields['nominal'] * 1 : number_format($rs->fields['nominal'], 2, ',', '.'),
          'VPID' => $rs->fields['pid']
	      	));

	      	$total += $rs->fields['nominal'];

	      	$tpl->parseConcatDynamic('row');
	      	$rs->MoveNext();
	    }

    	$sql_dokter = "SELECT nama, pid FROM list_dokter WHERE is_dead = 'f' AND is_discharged = 'f' ORDER BY UPPER(nama)";
	    $rs_dokter = $base->dbQuery($sql_dokter);

	    $tpl->assign(array(
	    	'VTGL1' 	=> $tgl1,
	    	'cb_dokter'	=> $rs_dokter->GetMenu2('pid_dokter', $pid_dokter, true, false, 1, 'class="textbox" id="pid_dokter"'),
	    	'total' 	=> $xls == 'yes' ? $total : number_format($total, 2, ',', '.'),
	    ));

	    $this->tpl = $tpl;
	}

        function sub_utang_dokter_detail ($base)
	{
    	//if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
      $is_excel = $this->get_var('is_excel');
      $pid_dokter = $this->get_var('doc_id');
      if($is_excel == '1'){
        $nama = $base->dbGetOne("SELECT name_real FROM person a WHERE a.pid = $pid_dokter");
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=Aging AP Dokter - '.$nama.'.xls');
        $tpl= $base->_get_tpl('utang_dokter_detail.html');
        $this->no_format_money = false;
      
      }else{

        $tpl = $base->_get_tpl('utang_dokter_detail.html');
      }

      	// add by man
     	$header_print = $this->temp_kop_surat($base);
     	$header_excel = $this->temp_kop_excel($base);
     	$tpl->assign(array(
        	'header_print' => ($is_excel != 1) ?  $header_print : '',
        	'header_excel' => ($is_excel == 1) ? $header_excel : ''
     	));
	// end by man
    	$tpl->defineDynamicBlock('row');
    	$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
    	
    	$show = $this->get_var('show');

	    	$coaid_dr_ap_ctrl_ac = $base->dbGetOne("SELECT coaid FROM gl_coa a WHERE a.default_account = 'MY_DR_AP_CTRL_ACC'");

	$sql = "
			select sum(b.debet - b.credit) as nominal,
					case
						when p.name_real = '' then rp.nama_bebas 
						else p.name_real
					end as nama_pasien,
					p.pid,
					rp.no_reg,c.name_real as nama_dokter FROM gl_trans a
	                INNER JOIN gl_transdetail b ON a.gltid = b.gltid
					LEFT JOIN person c ON (CASE WHEN a.gttid IN (17, 19) THEN a.coid ELSE 0 END) = c.pid
					left join regpatient rp on rp.regpid = b.regpid
					left join person p on rp.pid = p.pid
					WHERE b.coaid = $coaid_dr_ap_ctrl_ac AND DATE(a.trans_date) <= '$tgl1'
					and c.pid = $pid_dokter
					group by p.name_real,rp.no_reg,c.name_real,rp.nama_bebas,p.pid
		";

	    $rs = $base->dbQuery($sql);

	    if ($rs->EOF) $tpl->assign('row','<tr><td colspan="3">&nbsp;</td></tr>');

	    $total = 0;
	    $no = 1;
	    while (!$rs->EOF)
	    {
	    	$tpl->assignDynamic('row', array(
	    		'vno' 			=> $no++,
	    		'nama_dokter'	=> $rs->fields['nama_dokter'],
	    		'nama_pasien'	=> $rs->fields['nama_pasien'],
	    		'no_reg'	=> $rs->fields['no_reg'],
			'nominal' 		=> $is_excel == '1' ? $rs->fields['nominal'] * 1 : number_format($rs->fields['nominal'], 2, ',', '.'),
			'vrm'    => $this->get_medical_record_id($rs->fields['pid']),
	      	));

	      	$total += $rs->fields['nominal'];

	      	$tpl->parseConcatDynamic('row');
	      	$rs->MoveNext();
	    }

    	$sql_dokter = "SELECT nama, pid FROM list_dokter WHERE is_dead = 'f' AND is_discharged = 'f' ORDER BY UPPER(nama)";
	    $rs_dokter = $base->dbQuery($sql_dokter);

	    $tpl->assign(array(
	    	'VTGL1' 	=> $tgl1,
	    	'cb_dokter'	=> $rs_dokter->GetMenu2('pid_dokter', $pid_dokter, true, false, 1, 'class="textbox" id="pid_dokter"'),
	    	'total' 	=> $xls == 'yes' ? $total : number_format($total, 2, ',', '.'),
	    ));
		
	    $this->tpl = $tpl;
	}
    	function sub_utang_dokter_belum_proses($base){ 

	   $this->_check_use_db_mirror($base);
           if($this->use_db_mirror == 't') {
                  $db = $base->db; // simpan state $base->db ke variabel sementara
                  $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

                  $base->dbQuery("set statement_timeout=0"); // no timeout
                  $base->dbQuery("set work_mem to '1GB'"); // set work memory
	   }

	   //if($this->S['userdata']->pid==1)$base->db->debug=true;

    $tpl = $base->_get_tpl('utang_dokter_belum_proses.html');

    //$tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock(array('row','search','excelonly'));

    $xls = $this->get_var('xls');
    if ($xls == 'yes')
    {
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=utang_supplier_belum_proses_farmasi.xls');
        $tpl->assign('search','');
    } else {
    	$tpl->assign('excelonly','');
    }

    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));

    $pid_dokter = $this->get_var('pid_dokter');

    $show = $this->get_var('show');

    $header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);
    $tpl->assign(array(
      'header_print' => ($xls != 'yes') ? $header_print : '',
      'header_excel' => ($xls == 'yes') ? $header_excel : '',
      'TITLE' => 'Aging AP Dokter Belum Diverifikasi',
      'PERIODE' => 'Periode: sampai dengan tanggal: '.$tgl1,
    ));

    $rs_dokter = $base->dbquery("SELECT 'LAIN-LAIN' AS name_real, 0 AS pid
				UNION ALL
				SELECT name_real, pid FROM person WHERE is_doctor = 't'
				ORDER BY name_real");

    /*$rs_dokter = $base->dbquery("SELECT DISTINCT
        CASE WHEN COALESCE(d.pid,0)=0 THEN 'LAIN-LAIN' ELSE d.name_real END AS name_real,
        COALESCE(d.pid, 0) AS pid
    FROM gl_trans a
    INNER JOIN gl_transdetail b ON a.gltid=b.gltid
    LEFT JOIN bill_patient_row c ON b.bprid=c.bprid
    LEFT JOIN regpatient e ON e.regpid = COALESCE(c.regpid,b.regpid)
    LEFT JOIN (SELECT pid, name_real FROM person WHERE pid < 3) d
        ON(d.pid=(CASE WHEN a.gttid=19 THEN b.reff_id ELSE COALESCE(c.doctor_id,e.doctor_id) END))
    WHERE b.coaid=4804
        AND a.is_posted='t'
        AND DATE(a.trans_date)<='$tgl1'
	ORDER BY name_real");*/

    $add_filter = ($pid_dokter!='')?" AND c.pid=$pid_dokter":"";

    if($pid_dokter=='0') {
    	$addsql = "AND (d.pid=0 OR d.pid IS NULL OR b.gttid = 1)";
    } else if ($pid_dokter!='') {
    	$addsql = "AND d.pid=$pid_dokter /*AND b.gttid <> 1*/";
    } else {
    	//$addsql .= " AND b.gttid <> 1";
    }

    $this->info_rs($base, $tpl);
    if($show=='')
    $rs = $base->dbquery("SELECT 1 WHERE 1=2");
    else
    $rs = $base->dbQuery("SELECT SUM(credit-debet) AS nominal, 
    SUM(CASE WHEN e.no_reg IS NOT NULL THEN credit - debet ELSE 0 END) AS sum_registered,
    SUM(CASE WHEN e.no_reg IS NULL THEN credit - debet ELSE 0 END) AS sum_unregistered,
    CASE WHEN COALESCE(d.pid,0)=0 OR b.gttid = 1 THEN 'LAIN-LAIN' ELSE d.name_real END AS nama_dokter,COALESCE((CASE WHEN b.gttid = 1 THEN NULL ELSE d.pid END), 0) as pid
                          FROM gl_trans a
                          INNER JOIN gl_transdetail b ON a.gltid=b.gltid 
                          LEFT JOIN bill_patient_row c ON b.bprid=c.bprid
			 -- LEFT JOIN regpatient e ON e.regpid = c.regpid
			-- LEFT JOIN regpatient e ON e.regpid = CASE WHEN a.gttid IN (19,76,77,89,3) THEN b.regpid ELSE c.regpid END
			LEFT JOIN regpatient e ON e.regpid = COALESCE(c.regpid,b.regpid)
			  --left join ap_medical_service aps on aps.bpid = c.bpid
                          -- LEFT JOIN person d ON  CASE WHEN a.gttid=3 THEN c.doctor_id WHEN a.gttid=17 THEN a.coid ELSE NULL END= d.pid
			--  LEFT JOIN (SELECT pid, name_real FROM person WHERE pid < 3) d ON(d.pid=(CASE WHEN a.gttid=19 THEN b.reff_id WHEN a.gttid IN (76,77,89,3) THEN e.doctor_id ELSE c.doctor_id END))
			 LEFT JOIN (SELECT pid, name_real FROM person WHERE pid < 3) d ON(d.pid=(CASE WHEN a.gttid=19 THEN b.reff_id ELSE COALESCE(c.doctor_id,e.doctor_id) END))
                          --WHERE b.coaid=4416 AND a.is_posted='t' AND DATE(a.trans_Date)<='$tgl1'
			  WHERE b.coaid=4804 AND a.is_posted='t' --and aps.bpid is null 
			AND DATE(a.trans_Date)<='$tgl1' $addsql
                          GROUP BY CASE WHEN COALESCE(d.pid,0)=0 OR b.gttid = 1 THEN 'LAIN-LAIN' ELSE d.name_real END,COALESCE((CASE WHEN b.gttid = 1 THEN NULL ELSE d.pid END), 0)
                          HAVING SUM(debet-credit) <> 0
			  ORDER BY CASE WHEN COALESCE(d.pid,0)=0 OR b.gttid = 1 THEN 'LAIN-LAIN' ELSE d.name_real END");

    if($rs->EOF) $tpl->assign('row','<tr><td colspan="3">&nbsp;</td></tr>');
    $total = 0;
    $total_registered = 0;
    $total_unregistered = 0;
    $no = 1;
    while (!$rs->EOF) {
      $pid = ($rs->fields['pid'] != '') ? $rs->fields['pid'] : 0;
      $tpl->assignDynamic('row',array(
        'vno' => $no++,
	'pid_dokter' => $rs->fields['pid'],
	      'nama_dokter'	=> $xls == 'yes' ? $rs->fields['nama_dokter'] : '<a href="javascript:void(0)" onclick="check_detail('.$rs->fields['pid'].')">'.$rs->fields['nama_dokter'].'</a>',
        'nominal' => ($xls=='yes')?$rs->fields['nominal']*1:number_format($rs->fields['nominal'],2,',','.'),
        'registered' => $xls == 'yes' ? $rs->fields['sum_registered']*1 : '<a href="javascript:void(0)" onclick="check_detail('.$pid.',\'registered\')">'.
                     (($xls=='yes')?$rs->fields['sum_registered']*1:number_format($rs->fields['sum_registered'],2,',','.')).'</a>',
        'unregistered' => $xls == 'yes' ? $rs->fields['sum_unregistered']*1 : '<a href="javascript:void(0)" onclick="check_detail('.$pid.',\'unregistered\')">'.
                     (($xls=='yes')?$rs->fields['sum_unregistered']*1:number_format($rs->fields['sum_unregistered'],2,',','.')).'</a>',
	'cb_dokter' => $xls == 'yes' ? '' : '<input type="checkbox" name="dokter_export[]" class="check_dokter" value="'.$rs->fields['pid'].'">',
      ));
    
      $total += $rs->fields['nominal'];
       $total_registered += $rs->fields['sum_registered'];
  $total_unregistered += $rs->fields['sum_unregistered'];
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }

    $tpl->assign(array(
	    'header_excel' => ($xls=='yes')?$this->temp_kop_excel($base):'',
      'VTGL1' => $tgl1,
      'cb_dokter' => $rs_dokter->getMenu2('pid_dokter',$pid_dokter,true,false,1,'id="pid_dokter"'),
      'total' => ($xls=='yes')?$total:number_format($total,2,',','.'),
      'total_registered' => ($is_excel == 't') ? number_format($total_registered, 2, '.', '') : number_format($total_registered, 2, ',', '.'),
      'total_unregistered' => ($is_excel == 't') ? number_format($total_unregistered, 2, '.', '') : number_format($total_unregistered, 2, ',', '.')
    ));

    $this->tpl = $tpl;
	}

        function sub_utang_dokter_belum_diproses_detail ($base)
	{
   //	if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

	$this->_check_use_db_mirror($base);
                if($this->use_db_mirror == 't') {
                        $db = $base->db; // simpan state $base->db ke variabel sementara
                        $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

                        $base->dbQuery("set statement_timeout=0"); // no timeout
                        $base->dbQuery("set work_mem to '1GB'"); // set work memory
                }
      
    	$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
    	$pid_dokter = $this->get_var('doc_id');
    	$show = $this->get_var('show');
			$is_excel = $this->get_var('is_excel');
      $jenis = $this->get_var('jenis');
      
      if($jenis == 'unregistered') {
        $tpl = $base->_get_tpl('utang_dokter_belum_proses_unregistered.html');
      } else {
        $tpl = $base->_get_tpl('utang_dokter_belum_proses_detail.html');
      }
			
      $tpl->defineDynamicBlock('row');
      $addsql = '';

      $header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);
    $tipe_text = $jenis == 'unregistered' ? 'Detail Unregistered' : 'Detail Registered';
    $tpl->assign(array(
      'header_print' => ($is_excel != 't') ? $header_print : '',
      'header_excel' => ($is_excel == 't') ? $header_excel : '',
      'TITLE' => 'Aging AP Dokter Belum Diverifikasi '.$tipe_text,
      'PERIODE' => 'Periode: sampai dengan tanggal: '.$tgl1,
    ));

      if($is_excel == 't'){
	      header('content-type: application/vnd.ms-excel');
	      header('Content-Disposition: attachment; filename=utang_dokter_belum_proses_detail.xls');
	      $tpl->assign('search','');
	      if ($pid_dokter == 'undefined' || $pid_dokter == '' || $pid_dokter == '0') {
		      // Tidak ada dokter yang dipilih/ dokter lain-lain
		      $addsql .= " and (d.pid is null OR d.pid =0 OR b.gttid <> 1)";
	      } elseif ($pid_dokter == 'all') {
		      // Semua dokter (check all)
		      //$addsql .= " AND b.gttid <> 1";
	      } else {
		      // Jika ada beberapa dokter dipilih
		      $pid_dokter_list = array_map('intval', explode(',', $pid_dokter));

		      //$addsql .= " AND b.gttid <> 1";

		      // Kalau 0 termasuk dalam pilihan, handle khusus
		      if (in_array(0, $pid_dokter_list)) {
			      // Ambil semua dokter termasuk yg pid null atau 0
			      $pid_dokter_list = array_diff($pid_dokter_list, [0]); // hapus 0 dari list agar tidak error di IN()
			      if (count($pid_dokter_list) > 0) {
				      $addsql .= " AND (COALESCE(d.pid,0) IN (" . implode(',', $pid_dokter_list) . ") OR d.pid IS NULL OR d.pid = 0)";
			      } else {
				      $addsql .= " AND (d.pid IS NULL OR d.pid = 0)";
			      }
		      } else {
			      // Hanya dokter biasa
			      $addsql .= " AND COALESCE(d.pid,0) IN (" . implode(',', $pid_dokter_list) . ")";
		      }
	      }


      }else{

	      if ($pid_dokter == 'undefined' || $pid_dokter == '' || $pid_dokter == '0') {
		      // Tidak ada dokter yang dipilih/ dokter lain-lain
		      $addsql .= " and (d.pid is null OR d.pid =0 OR b.gttid <> 1)";
	      } elseif ($pid_dokter == 'all') {
		      // Semua dokter (check all)
		      //$addsql .= " AND b.gttid <> 1";
	      } else {
		      // Jika ada beberapa dokter dipilih
		      $pid_dokter_list = array_map('intval', explode(',', $pid_dokter));

		      //$addsql .= " AND b.gttid <> 1";

		      // Kalau 0 termasuk dalam pilihan, handle khusus
		      if (in_array(0, $pid_dokter_list)) {
			      // Ambil semua dokter termasuk yg pid null atau 0
			      $pid_dokter_list = array_diff($pid_dokter_list, [0]); // hapus 0 dari list agar tidak error di IN()
			      if (count($pid_dokter_list) > 0) {
				      $addsql .= " AND (COALESCE(d.pid,0) IN (" . implode(',', $pid_dokter_list) . ") OR d.pid IS NULL OR d.pid = 0)";
			      } else {
				      $addsql .= " AND (d.pid IS NULL OR d.pid = 0)";
			      }
		      } else {
			      // Hanya dokter biasa
			      $addsql .= " AND COALESCE(d.pid,0) IN (" . implode(',', $pid_dokter_list) . ")";
		      }
	      }

      }

      $this->info_rs($base, $tpl);
      if ($jenis == 'registered') {
          $addsql .= " AND e.no_reg IS NOT NULL ";
      }

      if ($jenis == 'unregistered') {

        $sql = "SELECT a.gltid,to_char(a.trans_date,'dd-mon-yyyy') AS trans_date,
                  b.credit,b.debet,(b.credit - b.debet) AS nominal,
                  CASE WHEN COALESCE(d.pid, 0) = 0 THEN 'LAIN-LAIN' ELSE d.name_real END AS nama_dokter,
                  e.no_reg,COALESCE(f.pid,0) as pid,CASE WHEN f.name_real = '' THEN e.nama_bebas ELSE f.name_real END AS nama_pasien,
                  COALESCE(g.ifirm_name, 'Umum') AS ifirm_name, c.description, b.detailnote as keterangan, w.typename, x.coacode ||' - '||x.coaname as coa
              FROM gl_trans a
              JOIN gl_transdetail b ON a.gltid = b.gltid
              LEFT JOIN bill_patient_row c ON b.bprid = c.bprid
	     -- LEFT JOIN regpatient e ON e.regpid = c.regpid
	     --LEFT JOIN regpatient e ON e.regpid = CASE WHEN a.gttid IN (19,76,77,89,3) THEN b.regpid ELSE c.regpid END
	      LEFT JOIN regpatient e ON e.regpid = COALESCE(c.regpid,b.regpid)
	      LEFT JOIN person f ON f.pid = e.pid
              LEFT JOIN insurance_firm g ON g.ifirm_id = e.ifirm_id
              JOIN gl_transtype w ON (a.gttid = w.gttid)
              LEFT JOIN gl_coa x ON (b.coaid = x.coaid)
              LEFT JOIN (
                  SELECT pid, name_real FROM person WHERE pid < 3
              ) d ON d.pid = (
		  --CASE WHEN a.gttid = 19 THEN b.reff_id WHEN a.gttid IN (76,77,89,3) THEN e.doctor_id ELSE c.doctor_id END
		CASE WHEN a.gttid = 19 THEN b.reff_id ELSE COALESCE(c.doctor_id,e.doctor_id) END
              )
              WHERE 
                  b.coaid = 4804
                  AND a.is_posted = 't'
                  AND e.no_reg IS NULL
                  AND DATE(a.trans_date) <= '$tgl1'
                  $addsql
              ORDER BY nama_dokter, nama_pasien";

      } else {

	      $sql = "WITH grouped AS (
  SELECT
      MIN(to_char(a.trans_date,'dd-mon-yyyy')) AS trans_date,
      SUM(credit - debet) AS nominal,
      CASE WHEN COALESCE(d.pid,0)=0 THEN 'LAIN-LAIN' ELSE d.name_real END AS nama_dokter,
      e.no_reg,
      COALESCE(f.pid,0) AS pid,
      CASE WHEN f.name_real = '' THEN e.nama_bebas ELSE f.name_real END AS nama_pasien,
      COALESCE(g.ifirm_name,'Umum') AS ifirm_name,
      COALESCE(c.description, b.detailnote) AS description
  FROM gl_trans a
  INNER JOIN gl_transdetail b ON a.gltid = b.gltid
  LEFT JOIN bill_patient_row c ON b.bprid = c.bprid
  LEFT JOIN regpatient e ON e.regpid = COALESCE(c.regpid,b.regpid)
  LEFT JOIN person f ON f.pid = e.pid
  LEFT JOIN insurance_firm g ON g.ifirm_id = e.ifirm_id
  LEFT JOIN (
      SELECT pid, name_real
      FROM person
      WHERE pid < 3
  ) d ON (
      d.pid = CASE WHEN a.gttid=19 THEN b.reff_id ELSE COALESCE(c.doctor_id,e.doctor_id) END
  )
  WHERE b.coaid = 4804
    AND a.is_posted = 't'
    AND DATE(a.trans_date) <= '$tgl1'
    $addsql
  GROUP BY
      CASE WHEN COALESCE(d.pid,0)=0 THEN 'LAIN-LAIN' ELSE d.name_real END,
      e.no_reg,f.pid,f.name_real,
      e.nama_bebas,g.ifirm_name,COALESCE(c.description, b.detailnote)
)
SELECT *
FROM grouped
WHERE nominal <> 0 AND (no_reg, nama_dokter) NOT IN (
    SELECT no_reg, nama_dokter
    FROM grouped
    GROUP BY no_reg, nama_dokter
    HAVING SUM(nominal) = 0
)
ORDER BY nama_dokter";

	      $sqlhide = "SELECT MIN(to_char(a.trans_date,'dd-mon-yyyy')) AS trans_date,  SUM(credit-debet) AS nominal, CASE WHEN COALESCE(d.pid,0)=0 THEN 'LAIN-LAIN' ELSE d.name_real END AS nama_dokter,
          e.no_reg,COALESCE(f.pid,0) as pid, case
                                                      when f.name_real = '' then e.nama_bebas
                                                      else f.name_real
                                              end as nama_pasien,
                                              coalesce(g.ifirm_name,'Umum') as ifirm_name
                                              , COALESCE(c.description, b.detailnote) as description
                                FROM gl_trans a
                                INNER JOIN gl_transdetail b ON a.gltid=b.gltid
                                LEFT JOIN bill_patient_row c ON b.bprid=c.bprid
				--left join regpatient e on e.regpid = c.regpid
			--	LEFT JOIN regpatient e ON e.regpid = CASE WHEN a.gttid IN (19,76,77,89,3) THEN b.regpid ELSE c.regpid END
			LEFT JOIN regpatient e ON e.regpid = COALESCE(c.regpid,b.regpid)
				left join person f on f.pid = e.pid
                                left join insurance_firm g on g.ifirm_id = e.ifirm_id
              --left join ap_medical_service aps on aps.bpid = c.bpid
                                --LEFT JOIN person d ON  CASE WHEN a.gttid=3 THEN c.doctor_id WHEN a.gttid=17 THEN a.coid ELSE NULL END= d.pid
	      --LEFT JOIN (SELECT pid, name_real FROM person WHERE pid < 3) d ON(d.pid=(CASE WHEN a.gttid=19 THEN b.reff_id WHEN a.gttid IN (76,77,89,3) THEN e.doctor_id ELSE c.doctor_id END))
		 LEFT JOIN (SELECT pid, name_real FROM person WHERE pid < 3) d ON(d.pid=(CASE WHEN a.gttid=19 THEN b.reff_id ELSE COALESCE(c.doctor_id,e.doctor_id) END))
                                --WHERE b.coaid=4416 AND a.is_posted='t' AND DATE(a.trans_Date)<='24-03-2025'
              WHERE b.coaid=4804 AND a.is_posted='t' --and aps.bpid is null
	    AND DATE(a.trans_Date)<='$tgl1' $addsql
                                GROUP BY  CASE WHEN COALESCE(d.pid,0)=0 THEN 'LAIN-LAIN' ELSE d.name_real end,e.no_reg,f.pid,f.name_real,e.nama_bebas,g.ifirm_name, COALESCE(c.description, b.detailnote)
                                HAVING SUM(debet-credit) <> 0
                                ORDER BY CASE WHEN COALESCE(d.pid,0)=0 THEN 'LAIN-LAIN' ELSE d.name_real END ";

        $sql_old = "SELECT to_char(a.trans_date,'dd-mon-yyyy') AS trans_date, SUM(credit-debet) AS nominal, CASE WHEN COALESCE(d.pid,0)=0 THEN 'LAIN-LAIN' ELSE d.name_real END AS nama_dokter,
          e.no_reg,COALESCE(f.pid,0) as pid, case
                                                      when f.name_real = '' then e.nama_bebas
                                                      else f.name_real
                                              end as nama_pasien,
                                              coalesce(g.ifirm_name,'Umum') as ifirm_name
                                              , COALESCE(c.description, b.detailnote) as description
                                FROM gl_trans a
                                INNER JOIN gl_transdetail b ON a.gltid=b.gltid 
                                LEFT JOIN bill_patient_row c ON b.bprid=c.bprid
				--left join regpatient e on e.regpid = c.regpid 
			--	LEFT JOIN regpatient e ON e.regpid = CASE WHEN a.gttid IN (19,76,77,89,3) THEN b.regpid ELSE c.regpid END
			LEFT JOIN regpatient e ON e.regpid = COALESCE(c.regpid,b.regpid)  
				left join person f on f.pid = e.pid
                                left join insurance_firm g on g.ifirm_id = e.ifirm_id
              --left join ap_medical_service aps on aps.bpid = c.bpid
                                --LEFT JOIN person d ON  CASE WHEN a.gttid=3 THEN c.doctor_id WHEN a.gttid=17 THEN a.coid ELSE NULL END= d.pid
	      --LEFT JOIN (SELECT pid, name_real FROM person WHERE pid < 3) d ON(d.pid=(CASE WHEN a.gttid=19 THEN b.reff_id WHEN a.gttid IN (76,77,89,3) THEN e.doctor_id ELSE c.doctor_id END))
		 LEFT JOIN (SELECT pid, name_real FROM person WHERE pid < 3) d ON(d.pid=(CASE WHEN a.gttid=19 THEN b.reff_id ELSE COALESCE(c.doctor_id,e.doctor_id) END))
                                --WHERE b.coaid=4416 AND a.is_posted='t' AND DATE(a.trans_Date)<='24-03-2025'
              WHERE b.coaid=4804 AND a.is_posted='t' --and aps.bpid is null 
            AND DATE(a.trans_Date)<='$tgl1' $addsql
                                GROUP BY CASE WHEN COALESCE(d.pid,0)=0 THEN 'LAIN-LAIN' ELSE d.name_real end,e.no_reg,f.pid,f.name_real,e.nama_bebas,g.ifirm_name, COALESCE(c.description, b.detailnote), a.trans_date
                                HAVING SUM(debet-credit) <> 0
                                ORDER BY CASE WHEN COALESCE(d.pid,0)=0 THEN 'LAIN-LAIN' ELSE d.name_real END ";

      }

	    $rs = $base->dbQuery($sql);

	    if ($rs->EOF) $tpl->assign('row','<tr><td colspan="3">&nbsp;</td></tr>');

	    $total = 0;
	    $no = 1;

	    while (!$rs->EOF)
	    {
	    	$tpl->assignDynamic('row', array(
	    		'vno' 			=> $no++,
	    		'nama_dokter'	=> $rs->fields['nama_dokter'],
	    		'nama_pasien'	=> $rs->fields['nama_pasien'],
	    		'no_reg'	=> $rs->fields['no_reg'],
			    'nominal' 		=> $is_excel == 't' ? number_format($rs->fields['nominal'], 2, '.', '') : number_format($rs->fields['nominal'], 2, ',', '.'),
			    'vrm'    => $this->get_medical_record_id($rs->fields['pid']),
			    'vifirm_name'    => $rs->fields['ifirm_name'],
          'VTINDAKAN' => $rs->fields['description'],
          'VTRANS_DATE' => $rs->fields['trans_date'],
          'VTRANS_TYPE' => $rs->fields['typename'],
          'VKODE_DOKUMEN' => $rs->fields['gltid'],
          'VCOA' => $rs->fields['coa'],
          'VKETERANGAN' => $rs->fields['keterangan'],
	      	));

	      	$total += $rs->fields['nominal'];

	      	$tpl->parseConcatDynamic('row');
	      	$rs->MoveNext();
	    }

    	$sql_dokter = "SELECT nama, pid FROM list_dokter WHERE is_dead = 'f' AND is_discharged = 'f' ORDER BY UPPER(nama)";
	    $rs_dokter = $base->dbQuery($sql_dokter);

	    $tpl->assign(array(
	    	'VTGL1' 	=> $tgl1,
	    	'cb_dokter'	=> $rs_dokter->GetMenu2('pid_dokter', $pid_dokter, true, false, 1, 'class="textbox" id="pid_dokter"'),
	    	'total' 	=> $is_excel == 't' ? number_format($total, 2, '.', '') : number_format($total, 2, ',', '.'),
	    ));
		
	    $this->tpl = $tpl;
	}

  	function sub_utang_dokter_belum_proses_21april2020 ($base)
  	{
  		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

	    $tpl = $base->_get_tpl('utang_dokter_belum_proses.html');

	    $tpl->defineDynamicBlock('row');
	    $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
	    $pid_dokter = $this->get_var('pid_dokter');
	    $show = $this->get_var('show');

	    if ($show == '') $sql = "SELECT 1 WHERE 1 = 2";
	    else
	    {
	    	if ($pid_dokter != '') $add_filter = " AND COALESCE(d.pid, 0) = ".$pid_dokter;

	    	$sql = "SELECT SUM(b.credit - b.debet) AS nominal, (CASE WHEN COALESCE(d.pid, 0) = 0 THEN 'LAIN - LAIN' ELSE d.name_real END) AS nama_dokter
	    			FROM gl_trans a
	                INNER JOIN gl_transdetail b ON a.gltid = b.gltid
	                LEFT JOIN bill_patient_row c ON b.bprid = c.bprid
	                LEFT JOIN person d ON (CASE WHEN a.gttid = 3 THEN c.doctor_id WHEN a.gttid = 17 THEN a.coid ELSE NULL END) = d.pid
					WHERE b.coaid = 4416 AND a.is_posted = 't' AND DATE(a.trans_Date) <= '$tgl1' $add_filter
	                GROUP BY nama_dokter
	                HAVING SUM(b.credit - b.debet) <> 0
	                ORDER BY nama_dokter";
	    }

	    $rs = $base->dbQuery($sql);

	    if ($rs->EOF) $tpl->assign('row','<tr><td colspan="3">&nbsp;</td></tr>');

	    $total = 0;
	    $no = 1;
	    while (!$rs->EOF)
	    {
	    	$tpl->assignDynamic('row', array(
	    		'vno' 			=> $no++,
	    		'nama_dokter'	=> $rs->fields['nama_dokter'],
	    		'nominal' 		=> $xls == 'yes' ? $rs->fields['nominal'] * 1 : number_format($rs->fields['nominal'], 2, ',', '.'),
	      	));

	      	$total += $rs->fields['nominal'];

	      	$tpl->parseConcatDynamic('row');
	      	$rs->MoveNext();
	    }

	    $sql_dokter = "SELECT nama, pid FROM list_dokter WHERE is_dead = 'f' AND is_discharged = 'f' ORDER BY UPPER(nama)";
	    $rs_dokter = $base->dbQuery($sql_dokter);

	    $tpl->assign(array(
	    	'VTGL1' 	=> $tgl1,
	    	'cb_dokter'	=> $rs_dokter->GetMenu2('pid_dokter', $pid_dokter, true, false, 1, 'class="textbox" id="pid_dokter"'),
	    	'total' 	=> $xls == 'yes' ? $total : number_format($total, 2, ',', '.'),
	    ));

	    $this->tpl = $tpl;
	}

	function sub_utang_supplier_belum_proses($base){


		set_time_limit(0);
		$sql = "set statement_timeout=0";
		$base->dbquery($sql);

		//B: use_db_mirror
		$this->_check_use_db_mirror($base);
		if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
		$base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

		$base->dbQuery("set statement_timeout=0"); // no timeout
		$base->dbQuery("set work_mem to '1GB'"); // set work memory
		}
		//E: use_db_mirror

    $tipe = $this->get_var('tipe',1);
    if($tipe == 1){
       $tpl = $base->_get_tpl('utang_supplier_belum_proses.html');
    }
    else{
       $tpl = $base->_get_tpl('utang_supplier_belum_proses_rekap.html');
    }
//    if($this->S['userdata']->pid=='1')$base->db->debug  = true;
    $tpl->defineDynamicBlock(array('row','search','excelonly'));

    $xls = $this->get_var('xls');
    if ($xls == 'yes')
    {
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=utang_supplier_belum_diakui.xls');
        $tpl->assign('search','');
    } else {
    	$tpl->assign('excelonly','');
    }

    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));

    $coid = $this->get_var('coid');

    $show = $this->get_var('show');

    $xls =  $this->get_var('xls');

//    $tipe = $this->get_var('tipe',1);

    $rs_supplier = $base->dbquery("SELECT nama_supp, coid FROM mst_supplier ORDER BY nama_supp");

    $add_filter = ($coid!='')?" AND b.coid=$coid":"";

    $header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);
    $tipe_text = $tipe == 1 ? 'Detail' : 'Rekap';
    $tpl->assign(array(
      'header_print' => ($xls != 'yes') ? $header_print : '',
      'header_excel' => ($xls == 'yes') ? $header_excel : '',
      'TITLE' => 'Utang Belum Proses AP Purchasing '.$tipe_text,
      'PERIODE' => 'Periode: sampai dengan tanggal: '.$tgl1,
    ));

    if($show=='')
    $rs = $base->dbquery("SELECT 1 WHERE 1=2");
    else
    if($tipe == 1){
	    $rs = $base->dbQuery("SELECT SUM(b.credit-b.debet) AS nominal, c.nama_supp,
                            CASE WHEN a.gttid IN(5,6) THEN b.other_reff_code ELSE '' END AS no_po,
                           --   MAX(CASE WHEN a.gttid=5 THEN DATE(a.trans_date) ELSE '2010-01-01'::DATE END) AS tgl_penerimaan
        MAX(CASE
          WHEN a.gttid=5 THEN DATE(a.trans_date)
          WHEN a.gttid=6 THEN DATE(d.trans_date)
          ELSE '2010-01-01'::DATE
            END) as tgl_penerimaan
                          FROM gl_trans a
                          INNER JOIN gl_transdetail b ON a.gltid=b.gltid
        LEFT JOIN gl_transdetail d ON (d.gltdid = b.other_id AND d.gttid = 5)
                          LEFT JOIN mst_supplier c ON b.coid=c.coid
                          WHERE a.is_posted='t' AND DATE(a.trans_date) <= '$tgl1' AND b.coaid=4767 $add_filter
                          GROUP BY c.nama_supp,CASE WHEN a.gttid IN(5,6) THEN b.other_reff_code ELSE '' END
                          HAVING ABS(SUM(b.credit-b.debet)) > 0.09
                          ORDER BY MAX(CASE
                                        WHEN a.gttid=5 THEN DATE(a.trans_date)
                                        WHEN a.gttid=6 THEN DATE(d.trans_date)
                                        ELSE '2010-01-01'::DATE
                                    END)
        --MAX(CASE WHEN a.gttid=5 THEN DATE(a.trans_date) ELSE '2010-01-01'::DATE END)");
    }
    else{
	$rs = $base->dbQuery("SELECT SUM(b.credit-b.debet) AS nominal, c.nama_supp--,
--                            CASE WHEN a.gttid IN(5,6) THEN b.other_reff_code ELSE '' END AS no_po,
                           --   MAX(CASE WHEN a.gttid=5 THEN DATE(a.trans_date) ELSE '2010-01-01'::DATE END) AS tgl_penerimaan
/*        MAX(CASE
          WHEN a.gttid=5 THEN DATE(a.trans_date)
          WHEN a.gttid=6 THEN DATE(d.trans_date)
          ELSE '2010-01-01'::DATE
            END) as tgl_penerimaan*/
                          FROM gl_trans a
                          INNER JOIN gl_transdetail b ON a.gltid=b.gltid
        LEFT JOIN gl_transdetail d ON (d.gltdid = b.other_id AND d.gttid = 5)
                          LEFT JOIN mst_supplier c ON b.coid=c.coid
                          WHERE a.is_posted='t' AND DATE(a.trans_date) <= '$tgl1' AND b.coaid=4767 $add_filter
                          GROUP BY c.nama_supp--,CASE WHEN a.gttid IN(5,6) THEN b.other_reff_code ELSE '' END
                          HAVING ABS(SUM(b.credit-b.debet)) > 0.09
                          ORDER BY MAX(CASE
                                        WHEN a.gttid=5 THEN DATE(a.trans_date)
                                        WHEN a.gttid=6 THEN DATE(d.trans_date)
                                        ELSE '2010-01-01'::DATE
                                    END)
        --MAX(CASE WHEN a.gttid=5 THEN DATE(a.trans_date) ELSE '2010-01-01'::DATE END)");
    }

    if($rs->EOF) $tpl->assign('row','<tr><td colspan="3">&nbsp;</td></tr>');
    $total = 0;
    $no = 1;
		$pembulatan_akhir = 0;
    while (!$rs->EOF) {

			if($rs->fields['nominal'] < 1){
      	$pembulatan_akhir += $rs->fields['nominal'];
      	$total += $rs->fields['nominal'];
      	$rs->movenext();
    	}else{
      	$tpl->assignDynamic('row',array(
        	'vno' => $no++,
        	'nama_supp' => $rs->fields['nama_supp'],
        	'nominal' => ($xls=='yes')?$rs->fields['nominal']*1:number_format($rs->fields['nominal'],2,',','.'),
        	'no_po' => $rs->fields['no_po'],
					'DISP_TIPE' => $tipe == 2 ? 'none' : '',
        	'tgl_penerimaan' => date('d-m-Y',strtotime($rs->fields['tgl_penerimaan']))
      	));

      	$total += $rs->fields['nominal'];
      	$tpl->parseConcatDynamic('row');
     	 	$rs->movenext();
			}
    }

    $tpl->assign(array(
			'VROW_PEMBULATAN' => '<tr><td>'.$no++.'</td><td colspan="3" align="right">Total Rounding</td><td align="right">'.$pembulatan_akhir.'</td></tr>',
      'VTGL1' => $tgl1,
      'cb_dokter' => $rs_supplier->getMenu2('coid',$coid,true,false,1,'id="coid"'),
      'DISP_TIPE' => $tipe == 2 ? 'none' : '',
      'CHK_TIPE1' => $tipe == 1 ? 'checked="checked"' : '',
      'CHK_TIPE2' => $tipe == 2 ? 'checked="checked"' : '',
      'COLS_TIPE' => $tipe == 2 ? '2' : '4',
      'total' => ($xls=='yes')?$total:number_format($total,2,',','.')
    ));

    if($this->use_db_mirror == 't') {
            $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
            $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
            $base->db = $db; // kembalikan variabel $base->db ke state awal
    }

    $this->tpl = $tpl;


  }

    function sub_utang_supplier_belum_proses_22april2020 ($base)
    {
      #if ($this->S['userdata']->pid == 1) $base->db->debug  = true;

      $tpl = $base->_get_tpl('utang_supplier_belum_proses.html');

      $tpl->defineDynamicBlock(array('row', 'search'));
      $xls = $this->get_var('xls');
      $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
      $coid = $this->get_var('coid');
      $show = $this->get_var('show');

      if ($xls == 'yes')
      {
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=utang_supplier_belum_diakui.xls');

      $tpl->assign('search', '');
      }

      $add_filter = $coid != '' ? " AND b.coid = ".$coid : "";
      $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'NOTINVOICEDRECEIPTS_ACCT'");

      if ($show == '')
        $sql = "SELECT 1 WHERE 1 = 2";
      else
        $sql = "SELECT SUM(b.credit - b.debet) AS nominal, c.nama_supp,
              (CASE WHEN a.gttid IN (5, 6) THEN b.other_reff_code ELSE '' END) AS no_po,
              MAX(CASE WHEN a.gttid = 5 THEN DATE(a.trans_date) ELSE '2010-01-01'::DATE END) AS tgl_penerimaan
            FROM gl_trans a
            INNER JOIN gl_transdetail b ON a.gltid = b.gltid
            LEFT JOIN mst_supplier c ON b.coid = c.coid
            WHERE a.is_posted = 't' AND DATE(a.trans_date) <= '$tgl1' AND b.coaid = $coaid $add_filter
            GROUP BY c.nama_supp, (CASE WHEN a.gttid IN (5, 6) THEN b.other_reff_code ELSE '' END)
            HAVING ABS(SUM(b.credit - b.debet)) > 0.09
            ORDER BY MAX(CASE WHEN a.gttid = 5 THEN DATE(a.trans_date) ELSE '2010-01-01'::DATE END)";

      $rs = $base->dbQuery($sql);

      if ($rs->EOF) $tpl->assign('row', '<tr><td colspan="5">Data Tidak Ditemukan</td></tr>');

      $total = 0;
      $no = 1;
      while (!$rs->EOF)
      {
        $tpl->assignDynamic('row', array(
          'vno'         => $no++,
          'nama_supp'     => $rs->fields['nama_supp'],
          'nominal'       => $xls == 'yes' ? $rs->fields['nominal'] * 1 : number_format($rs->fields['nominal'], 2, ',', '.'),
          'no_po'       => $rs->fields['no_po'],
          'tgl_penerimaan'  => date('d-m-Y', strtotime($rs->fields['tgl_penerimaan']))
        ));

          $total += $rs->fields['nominal'];

          $tpl->parseConcatDynamic('row');
          $rs->MoveNext();
      }

      $sql_supp = "SELECT nama_supp, coid FROM mst_supplier ORDER BY nama_supp";
      $rs_supp = $base->dbQuery($sql_supp);

      $tpl->assign(array(
        'VTGL1'   => $tgl1,
        'cb_dokter' => $rs_supp->GetMenu2('coid', $coid, true, false, 1, 'class="textbox" id="coid"'),
        'total'   => $xls == 'yes' ? $total : number_format($total, 2, ',', '.')
      ));

      $this->tpl = $tpl;
    }

    function sub_report_bs_baru($base){

     //if($this->S['userdata']->pid==1)$base->db->debug = true; 

     loadclass('modules.accounting'); 
     $app = new Accounting($base,'_dummy');
     $app->sub_balance_ledger_tb($base,false,true);
    
     $tpl = $base->_get_tpl('report_bs_baru.html');
     $tpl->defineDynamicBlock('row');
     $tpl->defineDynamicBlock('row_pasiva');
  
         $tahun = $this->get_var('ryear');
     $bulan = $this->get_var('rmonth');
     $gpid = $this->get_var('gpid');

         if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=bs_baru_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }

    	$header_print = $this->temp_kop_surat($base);
	    $header_excel = $this->temp_kop_excel($base);
      $tpl->assign(array(
        'header_print' => ($this->get_var('xls')!='yes') ? $header_print : '',
        'header_excel' => ($this->get_var('xls')=='yes') ? $header_excel : '',

      ));

     $this->info_rs($base, $tpl);
     $bulan_sebelum = $bulan - 1;
     $bulan_sebelum = ($bulan_sebelum<1)?1:$bulan_sebelum;
     $awal_tahun = '01-01-'.$tahun;
     $periode_report = date('t-m-Y',strtotime('01-'.$bulan.'-'.$tahun));
     $vtgl1 = date('t F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun));
     $vtgl2 = date('t F Y',strtotime('01-'.$bulan.'-'.$tahun));

     if($bulan > 12)
     {
     	$bulan_period = 12;
	     $vtgl1 = '31-'.$bulan_sebelum.'-'.$tahun;
	     $vtgl2 = '31-'.$bulan.'-'.$tahun;
     }
     else
     	$bulan_period = $bulan;

     $gpend = $base->dbgetOne("SELECT a.gpend, DATE_PART('month',a.gpbegin) AS month_begin
                             FROM gl_period a
                             WHERE DATE('$tahun-$bulan_period-1') BETWEEN a.gpbegin AND a.gpend ORDER BY a.gpbegin DESC
                            ");

     $gpid = $base->dbGetOne("SELECT a.gpid FROM gl_period a
             WHERE DATE('$gpend') BETWEEN a.gpbegin AND a.gpend
             ORDER BY a.gpbegin DESC");

     $rs_data = $base->dbQuery("SELECT a.*,
                                  b.coatid,b.default_debet, b.period_reset,
                                  b.default_account,
                                  f.coatype,b.parent_coaid, b.ppnid
                                FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
                                WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND f.std_type IN(1,2) AND
                                  c.gpend=(
                                    SELECT MAX(d.gpend) 
                                    FROM gl_summary e,gl_period d 
                                    WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND 
                                      d.gpend<=DATE('{$gpend}')) 
                                                        UNION ALL
                                SELECT a.*,
                                    b.coatid,b.default_debet, b.period_reset,
                                    b.default_account,
                                    f.coatype,b.parent_coaid, CASE WHEN f.std_type > 3 THEN 57 ELSE b.ppnid END AS ppnid --hardcode akun pl masuk ke ppnid=35 //tidak terikat
                                  FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
                                  WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
                                  ( (b.period_reset='t' AND c.gpend>=DATE('{$gpend}') ) OR  (f.std_type=3) ) AND a.coaid <> 4459  AND
                                    c.gpend=(
				    SELECT MAX(d.gpend) 
                                      FROM gl_summary e,gl_period d 
                                      WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND 
                                        d.gpend<=DATE('{$gpend}')) 
                                ");

     $data = array();
     $data_pasiva = array();

     while(!$rs_data->EOF)
     {

        $closingbal = $closingbal_prev = $rs_data->fields['closingbal'];
        if ($rs_data->fields['gpid'] == $gpid)
        {
          $closingbal = $closingbal_prev = $rs_data->fields['openingbal'];
          for ($n=1; $n <= $bulan; $n++)
          {
              $closingbal += $rs_data->fields['amount'.$n];
              if ($n<$bulan)
                $closingbal_prev += $rs_data->fields['amount'.$n];
          }
        }

        if (($rs_data->fields['coatid'] == 1) && ($rs_data->fields['default_debet']=='f')){
          $closingbal = $closingbal * -1;
          $closingbal_prev = $closingbal_prev * -1;
        }
        else if (($rs_data->fields['coatid'] > 3) && ($rs_data->fields['period_reset']=='t'))
        {
            if ($rs_data->fields['default_debet'] == 't'){
                    $closingbal = $closingbal * -1;
              $closingbal_prev = $closingbal_prev * -1;
            }
        }
        //jika bulan jan dipilih maka prev nya bulan jan aja    
        if($bulan_sebelum==1) $closingbal_prev = $closingbal;

        $data[$rs_data->fields['ppnid']]['nominal'] += $closingbal;
        $data[$rs_data->fields['ppnid']]['nominal_prev'] += $closingbal_prev;
        $data_pasiva[$rs_data->fields['ppnid']]['nominal'] += $closingbal;
        $data_pasiva[$rs_data->fields['ppnid']]['nominal_prev'] += $closingbal_prev;
        $rs_data->movenext();
     }

     $col_closing = 'a.openingbal + a.amount'.$bulan;
     $col_closing_prev = ($bulan_sebelum==1)?$col_closing:'a.openingbal';
     for ($i = 1; $i < $bulan; $i++){
        $col_closing .= " + a.amount".$i;
        $col_closing_prev .= " + a.amount".$i;
     }

     $sql = "SELECT 
                  SUM(CASE WHEN a.gpid=$gpid THEN $col_closing ELSE a.closingbal END) AS tb,
                  SUM(CASE WHEN a.gpid=$gpid THEN $col_closing_prev ELSE a.closingbal END) AS tb_prev
             FROM gl_summary a,gl_coa b ,gl_period c
             WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND
                    c.gpend <=DATE('{$gpend}') AND
                    b.default_account='{$this->_sql_ret_earning_code}'
                  ";
     $rs_laba = $base->dbquery($sql);
     $laba_ditahan = $rs_laba->fields['tb'];
     $laba_ditahan_prev = $rs_laba->fields['tb_prev'];

     //cari seluruh p/li sampai periode SEBELUM periode report
     $sql = "SELECT SUM(a.closingbal) AS tot,b.coatid
                FROM gl_summary a,gl_coa b ,gl_period c
                WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND
                c.gpend < DATE('$gpend') AND
                b.period_reset='t'
                GROUP BY b.coatid";
     $ru = $base->dbQuery($sql);
     $rets = array();
     while (!$ru->EOF)
     {
        $rets[$ru->fields['coatid']] += $ru->fields['tot'];
        $ru->moveNext();
     }
     $laba_ditahan += $rets[4] - $rets[5] - $rets[6] + $rets[3];//bisi aya nu jurnal laba_ditahan misal akibat migration
     $laba_ditahan_prev = $rets[4] - $rets[5] - $rets[6] + $rets[3];//bisi aya nu jurnal laba_ditahan misal akibat migration
//     $data[57]['nominal'] += $laba_ditahan;
  //   $data[57]['nominal_prev'] += $laba_ditahan_prev;
      $data[35]['nominal'] += $laba_ditahan;
     $data[35]['nominal_prev'] += $laba_ditahan_prev;

    // $data_pasiva[57]['nominal'] += $laba_ditahan;
     //$data_pasiva[57]['nominal_prev'] += $laba_ditahan_prev;
     $data_pasiva[35]['nominal'] += $laba_ditahan;
     $data_pasiva[35]['nominal_prev'] += $laba_ditahan_prev;

     $rs = $base->dbQuery("SELECT * FROM pos_na WHERE ppnid>0 AND urutan < 200 ORDER BY urutan");

     $subtotal = array();
     while(!$rs->EOF)
     {
        $space = '&nbsp;&nbsp;&nbsp;&nbsp;';
        $space = str_repeat($space,$rs->fields['level']);
        $nama = $rs->fields['nama_na'];
        $nama = ($rs->fields['is_header']=='t')?'<strong>'.$nama.'</strong>':$nama;

        $subtotal[$rs->fields['ppnid_total']]['prev_month'] += $data[$rs->fields['ppnid']]['nominal_prev'];
        $subtotal[$rs->fields['ppnid_total']]['until_month'] += $data[$rs->fields['ppnid']]['nominal'];

        if($rs->fields['tipe_data']=='2')
        {   //replace data array, dengan subtotal, biar viewnya ga banyak kondisi
            $data[$rs->fields['ppnid']]['nominal_prev'] = $subtotal[$rs->fields['ppnid']]['prev_month'];
            $data[$rs->fields['ppnid']]['nominal'] = $subtotal[$rs->fields['ppnid']]['until_month'];

            //jika ppnid_total dari row ppnid subtotal tidak kosong, maka tambahkan ke subtotal parentnya
            if($rs->fields['ppnid_total']!='')
            {
		$subtotal[$rs->fields['ppnid_total']]['prev_month'] += $subtotal[$rs->fields['ppnid']]['prev_month'];
                $subtotal[$rs->fields['ppnid_total']]['until_month'] += $subtotal[$rs->fields['ppnid']]['until_month'];
            }
        }

        if($rs->fields['is_header']=='t' AND $rs->fields['tipe_data']=='1')
        {

            $prevmonth_amount = $untilmonth_amount = $currmonth_amount = '';
        }
        else
        {
         if ($this->get_var('xls')=='yes')
    {

            $prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['ppnid']]['nominal_prev'],2,',','').'</b></u>':number_format($data[$rs->fields['ppnid']]['nominal_prev'],2,',','');
            $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['ppnid']]['nominal'],2,',','').'</b></u>':number_format($data[$rs->fields['ppnid']]['nominal'],2,',','');

	}else {
                $prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['ppnid']]['nominal_prev'],2,'.',',').'</b></u>':number_format($data[$rs->fields['ppnid']]['nominal_prev'],2,'.',',');
            $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['ppnid']]['nominal'],2,'.',',').'</b></u>':number_format($data[$rs->fields['ppnid']]['nominal'],2,'.',',');
        }
        }
        $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => $space.$nama,
            'ppnid' => $rs->fields['ppnid'],
            'SBLN_PREV' => $prevmonth_amount,
			'STHN' => $untilmonth_amount,
        ));

        $tpl->parseConcatDynamic('row');
        $rs->movenext();
     }

 //     if($data[0]['nominal']<>0)
 //     {
	// if ($this->get_var('xls')=='yes')
 //    {

 //        $tpl->assignDynamic('row',array(
 //            'pos_rugi_laba' => 'POS NERACA LAINNYA',
 //            'ppnid' => '0',
 //            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,'.',''),
 //            'STHN' => number_format($data[0]['nominal'],2,'.',''),
 //        ));
 //        }else {
 //         $tpl->assignDynamic('row',array(
 //            'pos_rugi_laba' => 'POS NERACA LAINNYA',
 //            'ppnid' => '0',
 //            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,'.',','),
 //            'STHN' => number_format($data[0]['nominal'],2,'.',','),
 //        ));

 //        }

 //        $tpl->parseConcatDynamic('row');

 //     }

     $rs_pasiva = $base->dbQuery("SELECT * FROM pos_na WHERE ppnid>0 AND urutan >=200 ORDER BY urutan");

     $subtotal = array();
     while(!$rs_pasiva->EOF)
     {
        $space = '&nbsp;&nbsp;&nbsp;&nbsp;';
        $space = str_repeat($space,$rs_pasiva->fields['level']);
        $nama = $rs_pasiva->fields['nama_na'];
        $nama = ($rs_pasiva->fields['is_header']=='t')?'<strong>'.$nama.'</strong>':$nama;

        $subtotal[$rs_pasiva->fields['ppnid_total']]['prev_month'] += $data_pasiva[$rs_pasiva->fields['ppnid']]['nominal_prev'];
        $subtotal[$rs_pasiva->fields['ppnid_total']]['until_month'] += $data_pasiva[$rs_pasiva->fields['ppnid']]['nominal'];

        if($rs_pasiva->fields['tipe_data']=='2')
        {   //replace data array, dengan subtotal, biar viewnya ga banyak kondisi
            $data_pasiva[$rs_pasiva->fields['ppnid']]['nominal_prev'] = $subtotal[$rs_pasiva->fields['ppnid']]['prev_month'];
            $data_pasiva[$rs_pasiva->fields['ppnid']]['nominal'] = $subtotal[$rs_pasiva->fields['ppnid']]['until_month'];

            //jika ppnid_total dari row_pasiva ppnid subtotal tidak kosong, maka tambahkan ke subtotal parentnya
            if($rs_pasiva->fields['ppnid_total']!='')
            {
        $subtotal[$rs_pasiva->fields['ppnid_total']]['prev_month'] += $subtotal[$rs_pasiva->fields['ppnid']]['prev_month'];
                $subtotal[$rs_pasiva->fields['ppnid_total']]['until_month'] += $subtotal[$rs_pasiva->fields['ppnid']]['until_month'];
            }
        }

        if($rs_pasiva->fields['is_header']=='t' AND $rs_pasiva->fields['tipe_data']=='1')
        {

            $prevmonth_amount = $untilmonth_amount = $currmonth_amount = '';
        }
        else
        {
         if ($this->get_var('xls')=='yes')
    {

            $prevmonth_amount = ($rs_pasiva->fields['tipe_data']=='2')?'<b><u>'.number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal_prev'],2,',','').'</b></u>':number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal_prev'],2,',','');
            $untilmonth_amount = ($rs_pasiva->fields['tipe_data']=='2')?'<b><u>'.number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal'],2,',','').'</b></u>':number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal'],2,',','');

    }else {
                $prevmonth_amount = ($rs_pasiva->fields['tipe_data']=='2')?'<b><u>'.number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal_prev'],2,'.',',').'</b></u>':number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal_prev'],2,'.',',');
            $untilmonth_amount = ($rs_pasiva->fields['tipe_data']=='2')?'<b><u>'.number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal'],2,'.',',').'</b></u>':number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal'],2,'.',',');
        }
        }
        $tpl->assignDynamic('row_pasiva',array(
            'pos_rugi_laba' => $space.$nama,
            'ppnid' => $rs_pasiva->fields['ppnid'],
            'SBLN_PREV' => $prevmonth_amount,
			'STHN' => $untilmonth_amount,
        ));

        $tpl->parseConcatDynamic('row_pasiva');
        $rs_pasiva->movenext();
     }

     if($data_pasiva[0]['nominal']<>0)
     {
    if ($this->get_var('xls')=='yes')
    {

        $tpl->assignDynamic('row_pasiva',array(
            'pos_rugi_laba' => 'POS NERACA LAINNYA',
            'ppnid' => '0',
            'SBLN_PREV' => number_format($data_pasiva[0]['nominal_prev'],2,',',''),
            'STHN' => number_format($data_pasiva[0]['nominal'],2,',',''),
        ));
        }else {
         $tpl->assignDynamic('row_pasiva',array(
            'pos_rugi_laba' => 'POS NERACA LAINNYA',
            'ppnid' => '0',
            'SBLN_PREV' => number_format($data_pasiva[0]['nominal_prev'],2,'.',','),
            'STHN' => number_format($data_pasiva[0]['nominal'],2,'.',','),
        ));

        }

        $tpl->parseConcatDynamic('row_pasiva');

     }

     $tpl->assign(array(
  'tgl_print' => date('d-m-Y'),
  'tgl_awal' => $vtgl1,
  'tgl_akhir' => $vtgl2,
  'VBLN_PREV' => ($bulan_sebelum > 12) ? $bulan_sebelum.'-'.$tahun : date('F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun)),
  'VBLN'      => ($bulan > 12) ? $bulan.'-'.$tahun : date('F Y',strtotime('01-'.$bulan.'-'.$tahun)),
'RYEAR' => $tahun,
        'RMONTH' => $bulan,
        'GPID' => $gpid,
        'DISP_REKAP' => 'none',
     ));
  $this->tpl = $tpl;
    }


  function sub_report_bs_detail_baru($base){
    
     loadclass('modules.accounting'); 
     $app = new Accounting($base,'_dummy');
     $app->sub_balance_ledger_tb($base,false,true);
    
     $tpl = $base->_get_tpl('report_bs_baru.html');
     $tpl->defineDynamicBlock('row');
     $tpl->defineDynamicBlock('row_pasiva');
     #$base->db->debug = true; 
     $tahun = $this->get_var('ryear');
     $bulan = $this->get_var('rmonth');
     $gpid = $this->get_var('gpid');


        if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=bs_baru_rekap_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;

    }
    	$header_print = $this->temp_kop_surat($base);
	    $header_excel = $this->temp_kop_excel($base);
      $tpl->assign(array(
        'header_print' => ($this->get_var('xls')!='yes') ? $header_print : '',
        'header_excel' => ($this->get_var('xls')=='yes') ? $header_excel : '',

      ));
    $this->info_rs($base, $tpl);
     $bulan_sebelum = $bulan - 1;
     $bulan_sebelum = ($bulan_sebelum<1)?1:$bulan_sebelum;
     $awal_tahun = '01-01-'.$tahun;
     $periode_report = date('t-m-Y',strtotime('01-'.$bulan.'-'.$tahun));
     $vtgl1 = date('t F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun));
     $vtgl2 = date('t F Y',strtotime('01-'.$bulan.'-'.$tahun));

     if($bulan > 12)
     {
     	$bulan_period = 12;
	     $vtgl1 = '31-'.$bulan_sebelum.'-'.$tahun;
	     $vtgl2 = '31-'.$bulan.'-'.$tahun;
     }
     else
     	$bulan_period = $bulan;

     $gpend = $base->dbgetOne("SELECT a.gpend, DATE_PART('month',a.gpbegin) AS month_begin
                             FROM gl_period a
                             WHERE DATE('$tahun-$bulan_period-1') BETWEEN a.gpbegin AND a.gpend ORDER BY a.gpbegin DESC
                            ");

     $gpid = $base->dbGetOne("SELECT a.gpid FROM gl_period a
             WHERE DATE('$gpend') BETWEEN a.gpbegin AND a.gpend
             ORDER BY a.gpbegin DESC");

     $rs_data = $base->dbQuery("SELECT a.*,
                                  b.coatid,b.default_debet, b.period_reset,
                                  b.default_account,
                                  f.coatype,b.parent_coaid, b.ppnid, a.coaid AS coaid_new
                                FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
                                WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND f.std_type IN(1,2) AND
                                  c.gpend=(
                                    SELECT MAX(d.gpend) 
                                    FROM gl_summary e,gl_period d 
                                    WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND 
                                      d.gpend<=DATE('{$gpend}')) 
                                UNION ALL
                                SELECT a.*,
                                    b.coatid,b.default_debet, b.period_reset,
                                    b.default_account,
                                    f.coatype,b.parent_coaid, CASE WHEN f.std_type > 3 THEN 57 ELSE b.ppnid END AS ppnid, --hardcode akun pl masuk ke ppnid=35 //tidak terikat                                   
                                    CASE WHEN f.std_type > 3 THEN 4459 ELSE a.coaid END AS coaid_new
                                  FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
                                  WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
				  ( (b.period_reset='t' AND c.gpend>=DATE('{$gpend}') ) OR  (f.std_type=3) ) AND a.coaid <> 4459  AND
                                    c.gpend=(
                                      SELECT MAX(d.gpend) 
                                      FROM gl_summary e,gl_period d 
                                      WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND 
                                        d.gpend<=DATE('{$gpend}')) 
        ");

     $data = array();
     $data_pasiva = array();

     while(!$rs_data->EOF)
     {

        $closingbal = $closingbal_prev = $rs_data->fields['closingbal'];
        if ($rs_data->fields['gpid'] == $gpid)
        {
          $closingbal = $closingbal_prev = $rs_data->fields['openingbal'];
          for ($n=1; $n <= $bulan; $n++)
          {
              $closingbal += $rs_data->fields['amount'.$n];
	      if ($n<$bulan)
                $closingbal_prev += $rs_data->fields['amount'.$n];
          }
        }

        if (($rs_data->fields['coatid'] == 1) && ($rs_data->fields['default_debet']=='f')){
          $closingbal = $closingbal * -1;
          $closingbal_prev = $closingbal_prev * -1;
        }
        else if (($rs_data->fields['coatid'] > 3) && ($rs_data->fields['period_reset']=='t'))
        {
            if ($rs_data->fields['default_debet'] == 't'){
              $closingbal = $closingbal * -1;
              $closingbal_prev = $closingbal_prev * -1;
            }
        }

        //jika bulan jan dipilih maka prev nya bulan jan aja  
        if($bulan_sebelum==1) $closingbal_prev = $closingbal;

	$data[$rs_data->fields['ppnid']]['nominal'] += $closingbal;
        $data[$rs_data->fields['ppnid']]['nominal_prev'] += $closingbal_prev;
        $data_pasiva[$rs_data->fields['ppnid']]['nominal'] += $closingbal;
        $data_pasiva[$rs_data->fields['ppnid']]['nominal_prev'] += $closingbal_prev;

        $data_detail[$rs_data->fields['coaid_new']]['nominal'] += $closingbal;
        $data_detail[$rs_data->fields['coaid_new']]['nominal_prev'] += $closingbal_prev;
        $data_detail_pasiva[$rs_data->fields['coaid_new']]['nominal'] += $closingbal;
        $data_detail_pasiva[$rs_data->fields['coaid_new']]['nominal_prev'] += $closingbal_prev;

        $rs_data->movenext();
     }

     $col_closing = 'a.openingbal + a.amount'.$bulan;
     $col_closing_prev = ($bulan_sebelum==1)?$col_closing:'a.openingbal';
     for ($i = 1; $i < $bulan; $i++){
        $col_closing .= " + a.amount".$i;
        $col_closing_prev .= " + a.amount".$i;
     }

     $sql = "SELECT 
                  SUM(CASE WHEN a.gpid=$gpid THEN $col_closing ELSE a.closingbal END) AS tb,
                  SUM(CASE WHEN a.gpid=$gpid THEN $col_closing_prev ELSE a.closingbal END) AS tb_prev
             FROM gl_summary a,gl_coa b ,gl_period c
	     WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND
                    c.gpend <=DATE('{$gpend}') AND
                    b.default_account='{$this->_sql_ret_earning_code}'
                  ";
     $rs_laba = $base->dbquery($sql);
     $laba_ditahan = $rs_laba->fields['tb'];
     $laba_ditahan_prev = $rs_laba->fields['tb_prev'];

     //cari seluruh p/l sampai periode SEBELUM periode report
     $sql = "SELECT SUM(a.closingbal) AS tot,b.coatid
                FROM gl_summary a,gl_coa b ,gl_period c
                WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND
                c.gpend < DATE('$gpend') AND
                b.period_reset='t'
                GROUP BY b.coatid";
     $ru = $base->dbQuery($sql);
     $rets = array();
     while (!$ru->EOF)
     {
        $rets[$ru->fields['coatid']] += $ru->fields['tot'];
	$ru->moveNext();
     }
     $laba_ditahan += $rets[4] - $rets[5] - $rets[6] + $rets[3];//bisi aya nu jurnal laba_ditahan misal akibat migration
     $laba_ditahan_prev = $rets[4] - $rets[5] - $rets[6] + $rets[3];//bisi aya nu jurnal laba_ditahan misal akibat migration
     $data[35]['nominal'] += $laba_ditahan;
     $data[35]['nominal_prev'] += $laba_ditahan_prev;
     $data_pasiva[35]['nominal'] += $laba_ditahan;
     $data_pasiva[35]['nominal_prev'] += $laba_ditahan_prev;

     $coaid_re = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='{$this->_sql_ret_earning_code}'");
     $data_detail[$coaid_re]['nominal'] += $laba_ditahan;
     $data_detail[$coaid_re]['nominal_prev'] += $laba_ditahan_prev;
     $data_detail_pasiva[$coaid_re]['nominal'] += $laba_ditahan;
     $data_detail_pasiva[$coaid_re]['nominal_prev'] += $laba_ditahan_prev;

     $rs = $base->dbQuery("SELECT * FROM pos_na WHERE ppnid>0 AND urutan < 200 ORDER BY urutan");

     $subtotal = array();
     while(!$rs->EOF)
     {
        $space = '&nbsp;&nbsp;&nbsp;&nbsp;';
        $space = str_repeat($space,$rs->fields['level']);
        $nama = '<strong>'.$rs->fields['nama_na'].'</strong>';

	$subtotal[$rs->fields['ppnid_total']]['prev_month'] += $data[$rs->fields['ppnid']]['nominal_prev'];
        $subtotal[$rs->fields['ppnid_total']]['until_month'] += $data[$rs->fields['ppnid']]['nominal'];

        if($rs->fields['tipe_data']=='2')
        {   //replace data array, dengan subtotal, biar viewnya ga banyak kondisi
            $data[$rs->fields['ppnid']]['nominal_prev'] = $subtotal[$rs->fields['ppnid']]['prev_month'];
            $data[$rs->fields['ppnid']]['nominal'] = $subtotal[$rs->fields['ppnid']]['until_month'];

            //jika ppnid_total dari row ppnid subtotal tidak kosong, maka tambahkan ke subtotal parentnya
            if($rs->fields['ppnid_total']!='')
            {
                $subtotal[$rs->fields['ppnid_total']]['prev_month'] += $subtotal[$rs->fields['ppnid']]['prev_month'];
                $subtotal[$rs->fields['ppnid_total']]['until_month'] += $subtotal[$rs->fields['ppnid']]['until_month'];
            }
        }

        if($rs->fields['is_header']=='t' AND $rs->fields['tipe_data']=='1')
        {

            $prevmonth_amount = $untilmonth_amount = $currmonth_amount = '';
	}
        else
        {
         if ($this->get_var('xls')=='yes')
    {

            $prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['ppnid']]['nominal_prev'],2,',','').'</b></u>':'<b style="background-color:red;">'.number_format($data[$rs->fields['ppnid']]['nominal_prev'],2,',','').'</b>';
            $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['ppnid']]['nominal'],2,',','').'</b></u>':'<b style="background-color:red;">'.number_format($data[$rs->fields['ppnid']]['nominal'],2,',','').'</b>';

        }else {
                 $prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['ppnid']]['nominal_prev'],2,'.',',').'</b></u>':'<b>'.number_format($data[$rs->fields['ppnid']]['nominal_prev'],2,'.',',').'</b>';
            $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['ppnid']]['nominal'],2,'.',',').'</b></u>':'<b>'.number_format($data[$rs->fields['ppnid']]['nominal'],2,'.',',').'</b>';

        }
        }
        $tpl->assignDynamic('row',array(
	    'pos_rugi_laba' => $space.$nama,
            'ppnid' => $rs->fields['ppnid'],
            'SBLN_PREV' => $prevmonth_amount,
			'STHN' => $untilmonth_amount,
            'BG_COLOR' => $rs->fields['is_header']=='t' && $rs->fields['tipe_data']=='2' ? '#f2ecec' : '',
        ));

        $tpl->parseConcatDynamic('row');

        if($rs->fields['is_header']!='t')
        {
            //tampilkan detail jurnal
            $rs_detail = $base->dbquery("SELECT coaid, coacode, coaname FROM gl_coa WHERE allow_post='t' AND ppnid=".$rs->fields['ppnid']." ORDER BY coacode");

            while (!$rs_detail->EOF) {

         if ($this->get_var('xls')=='yes')
    {
		$tpl->assignDynamic('row',array(
                    'pos_rugi_laba' => $space.$space.$rs_detail->fields['coacode'].' '.$rs_detail->fields['coaname'],
                    'ppnid' => $rs->fields['ppnid'],
                    'SBLN_PREV' => number_format($data_detail[$rs_detail->fields['coaid']]['nominal_prev'],2,',',''),
                    'STHN' => number_format($data_detail[$rs_detail->fields['coaid']]['nominal'],2,',',''),
                    'BG_COLOR' => $rs->fields['is_header']=='t' && $rs->fields['tipe_data']=='2' ? '#f2ecec' : '',
                ));
                } else {
                $tpl->assignDynamic('row',array(
                    'pos_rugi_laba' => $space.$space.$rs_detail->fields['coacode'].' '.$rs_detail->fields['coaname'],
                    'ppnid' => $rs->fields['ppnid'],
                    'SBLN_PREV' => number_format($data_detail[$rs_detail->fields['coaid']]['nominal_prev'],2,'.',','),
                    'STHN' => number_format($data_detail[$rs_detail->fields['coaid']]['nominal'],2,'.',','),
                ));

        }

                $tpl->parseConcatDynamic('row');

                $rs_detail->movenext();
	    }
            //hanya space kosong biar ada jarak
            $tpl->assignDynamic('row',array(
                    'pos_rugi_laba' => '',
                    'ppnid' => '',
                    'SBLN_PREV' => '',
                    'STHN' => '',
                ));
            $tpl->parseConcatDynamic('row');

        }
        $rs->movenext();
     }

     if($data[0]['nominal']<>0)
     {
        if ($this->get_var('xls')=='yes')
    {

        $tpl->assignDynamic('row',array(
	    'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'ppnid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,',',''),
            'STHN' => number_format($data[0]['nominal'],2,',',''),
            'BG_COLOR' => $rs->fields['is_header']=='t' && $rs->fields['tipe_data']=='2' ? '#f2ecec' : '',
        ));
        }else {
         $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'ppnid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,'.',','),
            'STHN' => number_format($data[0]['nominal'],2,'.',','),
            'BG_COLOR' => $rs->fields['is_header']=='t' && $rs->fields['tipe_data']=='2' ? '#f2ecec' : '',
        ));

        }

        $tpl->parseConcatDynamic('row');
     }

     $rs_pasiva = $base->dbQuery("SELECT * FROM pos_na WHERE ppnid>0 AND urutan >= 200 ORDER BY urutan");

     $subtotal = array();
     while(!$rs_pasiva->EOF)
     {
        $space = '&nbsp;&nbsp;&nbsp;&nbsp;';
        $space = str_repeat($space,$rs_pasiva->fields['level']);
        $nama = '<strong>'.$rs_pasiva->fields['nama_na'].'</strong>';

	$subtotal[$rs_pasiva->fields['ppnid_total']]['prev_month'] += $data_pasiva[$rs_pasiva->fields['ppnid']]['nominal_prev'];
        $subtotal[$rs_pasiva->fields['ppnid_total']]['until_month'] += $data_pasiva[$rs_pasiva->fields['ppnid']]['nominal'];

        if($rs_pasiva->fields['tipe_data']=='2')
        {   //replace data array, dengan subtotal, biar viewnya ga banyak kondisi
            $data_pasiva[$rs_pasiva->fields['ppnid']]['nominal_prev'] = $subtotal[$rs_pasiva->fields['ppnid']]['prev_month'];
            $data_pasiva[$rs_pasiva->fields['ppnid']]['nominal'] = $subtotal[$rs_pasiva->fields['ppnid']]['until_month'];

            //jika ppnid_total dari row ppnid subtotal tidak kosong, maka tambahkan ke subtotal parentnya
            if($rs_pasiva->fields['ppnid_total']!='')
            {
                $subtotal[$rs_pasiva->fields['ppnid_total']]['prev_month'] += $subtotal[$rs_pasiva->fields['ppnid']]['prev_month'];
                $subtotal[$rs_pasiva->fields['ppnid_total']]['until_month'] += $subtotal[$rs_pasiva->fields['ppnid']]['until_month'];
            }
        }

        if($rs_pasiva->fields['is_header']=='t' AND $rs_pasiva->fields['tipe_data']=='1')
        {

            $prevmonth_amount = $untilmonth_amount = $currmonth_amount = '';
	}
        else
        {
         if ($this->get_var('xls')=='yes')
    {

            $prevmonth_amount = ($rs_pasiva->fields['tipe_data']=='2')?'<b><u>'.number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal_prev'],2,',','').'</b></u>':'<b>'.number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal_prev'],2,',','').'</b>';
            $untilmonth_amount = ($rs_pasiva->fields['tipe_data']=='2')?'<b><u>'.number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal'],2,',','').'</b></u>':'<b>'.number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal'],2,',','').'</b>';

        }else {
                 $prevmonth_amount = ($rs_pasiva->fields['tipe_data']=='2')?'<b><u>'.number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal_prev'],2,'.',',').'</b></u>':'<b>'.number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal_prev'],2,'.',',').'</b>';
            $untilmonth_amount = ($rs_pasiva->fields['tipe_data']=='2')?'<b><u>'.number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal'],2,'.',',').'</b></u>':'<b>'.number_format($data_pasiva[$rs_pasiva->fields['ppnid']]['nominal'],2,'.',',').'</b>';

        }
        }
        $tpl->assignDynamic('row_pasiva',array(
	    'pos_rugi_laba' => $space.$nama,
            'ppnid' => $rs_pasiva->fields['ppnid'],
            'SBLN_PREV' => $prevmonth_amount,
			'STHN' => $untilmonth_amount,
            'BG_COLOR' => $rs_pasiva->fields['is_header']=='t' && $rs_pasiva->fields['tipe_data']=='2' ? '#f2ecec' : '',
        ));

        $tpl->parseConcatDynamic('row_pasiva');

        if($rs_pasiva->fields['is_header']!='t')
        {
            //tampilkan detail jurnal
            $rs_detail_pasiva = $base->dbquery("SELECT coaid, coacode, coaname FROM gl_coa WHERE allow_post='t' AND ppnid=".$rs_pasiva->fields['ppnid']." ORDER BY coacode");

            while (!$rs_detail_pasiva->EOF) {

         if ($this->get_var('xls')=='yes')
    {
		$tpl->assignDynamic('row_pasiva',array(
                    'pos_rugi_laba' => $space.$space.$rs_detail_pasiva->fields['coacode'].' '.$rs_detail_pasiva->fields['coaname'],
                    'ppnid' => $rs_pasiva->fields['ppnid'],
                    'SBLN_PREV' => number_format($data_detail_pasiva[$rs_detail_pasiva->fields['coaid']]['nominal_prev'],2,',',''),
                    'STHN' => number_format($data_detail_pasiva[$rs_detail_pasiva->fields['coaid']]['nominal'],2,',',''),
                    'BG_COLOR' => $rs_pasiva->fields['is_header']=='t' && $rs_pasiva->fields['tipe_data']=='2' ? '#f2ecec' : '',
                ));
                } else {
                $tpl->assignDynamic('row_pasiva',array(
                    'pos_rugi_laba' => $space.$space.$rs_detail_pasiva->fields['coacode'].' '.$rs_detail_pasiva->fields['coaname'],
                    'ppnid' => $rs->fields['ppnid'],
                    'SBLN_PREV' => number_format($data_detail_pasiva[$rs_detail_pasiva->fields['coaid']]['nominal_prev'],2,'.',','),
                    'STHN' => number_format($data_detail_pasiva[$rs_detail_pasiva->fields['coaid']]['nominal'],2,'.',','),
                    'BG_COLOR' => $rs_pasiva->fields['is_header']=='t' && $rs_pasiva->fields['tipe_data']=='2' ? '#f2ecec' : '',
                ));

        }

                $tpl->parseConcatDynamic('row_pasiva');

                $rs_detail_pasiva->movenext();
	    }
            //hanya space kosong biar ada jarak
            $tpl->assignDynamic('row',array(
                    'pos_rugi_laba' => '',
                    'ppnid' => '',
                    'SBLN_PREV' => '',
                    'STHN' => '',
                ));
            $tpl->parseConcatDynamic('row');

        }
        $rs_pasiva->movenext();
     }

     if($data_pasiva[0]['nominal']<>0)
     {
        if ($this->get_var('xls')=='yes')
    {

        $tpl->assignDynamic('row_pasiva',array(
	    'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'ppnid' => '0',
            'SBLN_PREV' => number_format($data_pasiva[0]['nominal_prev'],2,',',''),
            'STHN' => number_format($data_pasiva[0]['nominal'],2,',',''),
            'BG_COLOR' => $rs_pasiva->fields['is_header']=='t' && $rs_pasiva->fields['tipe_data']=='2' ? '#f2ecec' : '',
        ));
        }else {
         $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'ppnid' => '0',
            'SBLN_PREV' => number_format($data_pasiva[0]['nominal_prev'],2,'.',','),
            'STHN' => number_format($data_pasiva[0]['nominal'],2,'.',','),
            'BG_COLOR' => $rs_pasiva->fields['is_header']=='t' && $rs_pasiva->fields['tipe_data']=='2' ? '#f2ecec' : '',
        ));

        }

        $tpl->parseConcatDynamic('row');
     }

     $tpl->assign(array(
  'tgl_print' => date('d-m-Y'),
  'tgl_awal' => $vtgl1,
  'tgl_akhir' => $vtgl2,
  'VBLN_PREV' => ($bulan_sebelum > 12) ? $bulan_sebelum.'-'.$tahun : date('F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun)),
  'VBLN'      => ($bulan > 12) ? $bulan.'-'.$tahun : date('F Y',strtotime('01-'.$bulan.'-'.$tahun)),
  'RYEAR'       => $tahun,
        'RMONTH' => $bulan,
'GPID'  => $gpid ,
'DISP_NOW' => 'none',
     ));
  $this->tpl = $tpl;
  }

  function sub_report_bs_detail_baru_9nov2020($base){
    
     loadclass('modules.accounting'); 
     $app = new Accounting($base,'_dummy');
     $app->sub_balance_ledger_tb($base,false,true);
    
     $tpl = $base->_get_tpl('report_bs_baru.html');
     $tpl->defineDynamicBlock('row');
     #$base->db->debug = true; 
     $tahun = $this->get_var('ryear');
     $bulan = $this->get_var('rmonth');
     $gpid = $this->get_var('gpid');


        if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=bs_baru_rekap_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;

    }

    $this->info_rs($base, $tpl);
     $bulan_sebelum = $bulan - 1;
     $bulan_sebelum = ($bulan_sebelum<1)?1:$bulan_sebelum;
     $awal_tahun = '01-01-'.$tahun;
     $periode_report = date('t
-m-Y',strtotime('01-'.$bulan.'-'.$tahun));
     $vtgl1 = date('t F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun));
     $vtgl2 = date('t F Y',strtotime('01-'.$bulan.'-'.$tahun));

     $gpend = $base->dbgetOne("SELECT a.gpend, DATE_PART('month',a.gpbegin) AS month_begin
                             FROM gl_period a
                             WHERE DATE('$tahun-$bulan-1') BETWEEN a.gpbegin AND a.gpend ORDER BY a.gpbegin DESC
                            ");

     $gpid = $base->dbGetOne("SELECT a.gpid FROM gl_period a
             WHERE DATE('$gpend') BETWEEN a.gpbegin AND a.gpend
             ORDER BY a.gpbegin DESC");

     $rs_data = $base->dbQuery("SELECT a.*,
                                  b.coatid,b.default_debet, b.period_reset,
                                  b.default_account,
                                  f.coatype,b.parent_coaid, b.ppnid, a.coaid AS coaid_new
                                FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
                                WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND f.std_type IN(1,2) AND
                                  c.gpend=(
                                    SELECT MAX(d.gpend) 
                                    FROM gl_summary e,gl_period d 
                                    WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND 
                                      d.gpend<=DATE('{$gpend}')) 
                                UNION ALL
                                SELECT a.*,
                                    b.coatid,b.default_debet, b.period_reset,
                                    b.default_account,
                                    f.coatype,b.parent_coaid, CASE WHEN f.std_type > 3 THEN 35 ELSE b.ppnid END AS ppnid, --hardcode akun pl masuk ke ppnid=35 //tidak terikat                                   
                                    CASE WHEN f.std_type > 3 THEN 4459 ELSE a.coaid END AS coaid_new
                                  FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
                                  WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
				  ( (b.period_reset='t' AND c.gpend>=DATE('{$gpend}') ) OR  (f.std_type=3) ) AND a.coaid <> 4459  AND
                                    c.gpend=(
                                      SELECT MAX(d.gpend) 
                                      FROM gl_summary e,gl_period d 
                                      WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND 
                                        d.gpend<=DATE('{$gpend}')) 
        ");

     $data = array();

     while(!$rs_data->EOF)
     {

        $closingbal = $closingbal_prev = $rs_data->fields['closingbal'];
        if ($rs_data->fields['gpid'] == $gpid)
        {
          $closingbal = $closingbal_prev = $rs_data->fields['openingbal'];
          for ($n=1; $n <= $bulan; $n++)
          {
              $closingbal += $rs_data->fields['amount'.$n];
	      if ($n<$bulan)
                $closingbal_prev += $rs_data->fields['amount'.$n];
          }
        }

        if (($rs_data->fields['coatid'] == 1) && ($rs_data->fields['default_debet']=='f')){
          $closingbal = $closingbal * -1;
          $closingbal_prev = $closingbal_prev * -1;
        }
        else if (($rs_data->fields['coatid'] > 3) && ($rs_data->fields['period_reset']=='t'))
        {
            if ($rs_data->fields['default_debet'] == 't'){
              $closingbal = $closingbal * -1;
              $closingbal_prev = $closingbal_prev * -1;
            }
        }

        //jika bulan jan dipilih maka prev nya bulan jan aja  
        if($bulan_sebelum==1) $closingbal_prev = $closingbal;

	$data[$rs_data->fields['ppnid']]['nominal'] += $closingbal;
        $data[$rs_data->fields['ppnid']]['nominal_prev'] += $closingbal_prev;

        $data_detail[$rs_data->fields['coaid_new']]['nominal'] += $closingbal;
        $data_detail[$rs_data->fields['coaid_new']]['nominal_prev'] += $closingbal_prev;

        $rs_data->movenext();
     }

     $col_closing = 'a.openingbal + a.amount'.$bulan;
     $col_closing_prev = ($bulan_sebelum==1)?$col_closing:'a.openingbal';
     for ($i = 1; $i < $bulan; $i++){
        $col_closing .= " + a.amount".$i;
        $col_closing_prev .= " + a.amount".$i;
     }

     $sql = "SELECT 
                  SUM(CASE WHEN a.gpid=$gpid THEN $col_closing ELSE a.closingbal END) AS tb,
                  SUM(CASE WHEN a.gpid=$gpid THEN $col_closing_prev ELSE a.closingbal END) AS tb_prev
             FROM gl_summary a,gl_coa b ,gl_period c
	     WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND
                    c.gpend <=DATE('{$gpend}') AND
                    b.default_account='{$this->_sql_ret_earning_code}'
                  ";
     $rs_laba = $base->dbquery($sql);
     $laba_ditahan = $rs_laba->fields['tb'];
     $laba_ditahan_prev = $rs_laba->fields['tb_prev'];

     //cari seluruh p/l sampai periode SEBELUM periode report
     $sql = "SELECT SUM(a.closingbal) AS tot,b.coatid
                FROM gl_summary a,gl_coa b ,gl_period c
                WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND
                c.gpend < DATE('$gpend') AND
                b.period_reset='t'
                GROUP BY b.coatid";
     $ru = $base->dbQuery($sql);
     $rets = array();
     while (!$ru->EOF)
     {
        $rets[$ru->fields['coatid']] += $ru->fields['tot'];
	$ru->moveNext();
     }
     $laba_ditahan += $rets[4] - $rets[5] - $rets[6] + $rets[3];//bisi aya nu jurnal laba_ditahan misal akibat migration
     $laba_ditahan_prev = $rets[4] - $rets[5] - $rets[6] + $rets[3];//bisi aya nu jurnal laba_ditahan misal akibat migration
     $data[35]['nominal'] += $laba_ditahan;
     $data[35]['nominal_prev'] += $laba_ditahan_prev;

     $coaid_re = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='{$this->_sql_ret_earning_code}'");
     $data_detail[$coaid_re]['nominal'] += $laba_ditahan;
     $data_detail[$coaid_re]['nominal_prev'] += $laba_ditahan_prev;

     $rs = $base->dbQuery("SELECT * FROM pos_na WHERE ppnid>0 ORDER BY urutan");

     $subtotal = array();
     while(!$rs->EOF)
     {
        $space = '&nbsp;&nbsp;&nbsp;&nbsp;';
        $space = str_repeat($space,$rs->fields['level']);
        $nama = '<strong>'.$rs->fields['nama_na'].'</strong>';

	$subtotal[$rs->fields['ppnid_total']]['prev_month'] += $data[$rs->fields['ppnid']]['nominal_prev'];
        $subtotal[$rs->fields['ppnid_total']]['until_month'] += $data[$rs->fields['ppnid']]['nominal'];

        if($rs->fields['tipe_data']=='2')
        {   //replace data array, dengan subtotal, biar viewnya ga banyak kondisi
            $data[$rs->fields['ppnid']]['nominal_prev'] = $subtotal[$rs->fields['ppnid']]['prev_month'];
            $data[$rs->fields['ppnid']]['nominal'] = $subtotal[$rs->fields['ppnid']]['until_month'];

            //jika ppnid_total dari row ppnid subtotal tidak kosong, maka tambahkan ke subtotal parentnya
            if($rs->fields['ppnid_total']!='')
            {
                $subtotal[$rs->fields['ppnid_total']]['prev_month'] += $subtotal[$rs->fields['ppnid']]['prev_month'];
                $subtotal[$rs->fields['ppnid_total']]['until_month'] += $subtotal[$rs->fields['ppnid']]['until_month'];
            }
        }

        if($rs->fields['is_header']=='t' AND $rs->fields['tipe_data']=='1')
        {

            $prevmonth_amount = $untilmonth_amount = $currmonth_amount = '';
	}
        else
        {
         if ($this->get_var('xls')=='yes')
    {

            $prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['ppnid']]['nominal_prev'],2,'.','').'</b></u>':'<b>'.number_format($data[$rs->fields['ppnid']]['nominal_prev'],2,'.','').'</b>';
            $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['ppnid']]['nominal'],2,'.','').'</b></u>':'<b>'.number_format($data[$rs->fields['ppnid']]['nominal'],2,'.','').'</b>';

        }else {
                 $prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['ppnid']]['nominal_prev'],2,'.',',').'</b></u>':'<b>'.number_format($data[$rs->fields['ppnid']]['nominal_prev'],2,'.',',').'</b>';
            $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['ppnid']]['nominal'],2,'.',',').'</b></u>':'<b>'.number_format($data[$rs->fields['ppnid']]['nominal'],2,'.',',').'</b>';

        }
        }
        $tpl->assignDynamic('row',array(
	    'pos_rugi_laba' => $space.$nama,
            'ppnid' => $rs->fields['ppnid'],
            'SBLN_PREV' => $prevmonth_amount,
            'STHN' => $untilmonth_amount,
        ));

        $tpl->parseConcatDynamic('row');

        if($rs->fields['is_header']!='t')
        {
            //tampilkan detail jurnal
            $rs_detail = $base->dbquery("SELECT coaid, coacode, coaname FROM gl_coa WHERE allow_post='t' AND ppnid=".$rs->fields['ppnid']." ORDER BY coacode");

            while (!$rs_detail->EOF) {

         if ($this->get_var('xls')=='yes')
    {
		$tpl->assignDynamic('row',array(
                    'pos_rugi_laba' => $space.$space.$rs_detail->fields['coacode'].' '.$rs_detail->fields['coaname'],
                    'ppnid' => $rs->fields['ppnid'],
                    'SBLN_PREV' => number_format($data_detail[$rs_detail->fields['coaid']]['nominal_prev'],2,'.',''),
                    'STHN' => number_format($data_detail[$rs_detail->fields['coaid']]['nominal'],2,'.',''),
                ));
                } else {
                $tpl->assignDynamic('row',array(
                    'pos_rugi_laba' => $space.$space.$rs_detail->fields['coacode'].' '.$rs_detail->fields['coaname'],
                    'ppnid' => $rs->fields['ppnid'],
                    'SBLN_PREV' => number_format($data_detail[$rs_detail->fields['coaid']]['nominal_prev'],2,'.',','),
                    'STHN' => number_format($data_detail[$rs_detail->fields['coaid']]['nominal'],2,'.',','),
                ));

        }

                $tpl->parseConcatDynamic('row');

                $rs_detail->movenext();
	    }
            //hanya space kosong biar ada jarak
            $tpl->assignDynamic('row',array(
                    'pos_rugi_laba' => '',
                    'ppnid' => '',
                    'SBLN_PREV' => '',
                    'STHN' => '',
                ));
            $tpl->parseConcatDynamic('row');

        }
        $rs->movenext();
     }

     if($data[0]['nominal']<>0)
     {
        if ($this->get_var('xls')=='yes')
    {

        $tpl->assignDynamic('row',array(
	    'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'ppnid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,'.',''),
            'STHN' => number_format($data[0]['nominal'],2,'.',''),
        ));
        }else {
         $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'ppnid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,'.',','),
            'STHN' => number_format($data[0]['nominal'],2,'.',','),
        ));

        }

        $tpl->parseConcatDynamic('row');
     }

     $tpl->assign(array(
  'tgl_print' => date('d-m-Y'),
  'tgl_awal' => $vtgl1,
  'tgl_akhir' => $vtgl2,
  'VBLN_PREV' => date('F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun)),
  'VBLN'      => date('F Y',strtotime('01-'.$bulan.'-'.$tahun)),
  'RYEAR'       => $tahun,
        'RMONTH' => $bulan,
'GPID'  => $gpid ,
'DISP_NOW' => 'none',
     ));
  $this->tpl = $tpl;
  }

    function sub_report_rugi_laba_baru($base){
     // if($this->S['userdata']->pid==1)$base->db->debug=true;

     loadclass('modules.accounting');
     $app = new Accounting($base,'_dummy');
     $app->sub_balance_ledger_tb($base,false,true);

     $tpl = $base->_get_tpl('rugi_laba_baru.html');

     $tahun = $this->get_var('ryear');
     $bulan = $this->get_var('rmonth');
     $gpid = $this->get_var('gpid');

         if ($this->get_var('xls')=='yes')
         {
        $tpl = $base->_get_tpl('rugi_laba_baru_excel.html');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filenamerugi_laba_baru_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
         }

         $tpl->defineDynamicBlock('row');
         $this->info_rs($base, $tpl);


     $bulan_sebelum = $bulan - 1;
     $bulan_sebelum = ($bulan_sebelum<1)?1:$bulan_sebelum;
     $awal_tahun = '01-01-'.$tahun;
     $periode_report = date('t-m-Y',strtotime('01-'.$bulan.'-'.$tahun));
     $vtgl1 = date('t F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun));
     $vtgl2 = date('t F Y',strtotime('01-'.$bulan.'-'.$tahun));

     if($bulan > 12)
     {
        $bulan_period = 12;
             $vtgl2 = '31-'.$bulan.'-'.$tahun;

             $sql_filter = " AND a.gttid = -".$bulan." " ;

        $periode_report = date('t-m-Y',strtotime('01-'.$bulan_period.'-'.$tahun));
     }
     else
        $bulan_period = $bulan;

     if($bulan_sebelum > 12)
     {
        $bulan_period_sebelum = 12;
            $vtgl1 = '31-'.$bulan_sebelum.'-'.$tahun;
        $sql_filter_sebelum = " AND a.gttid = -".$bulan_sebelum." " ;
     }
     else
        $bulan_period_sebelum = $bulan_sebelum;

     $rs_data = $base->dbQuery("SELECT COALESCE(d.pplid,0) AS pplid, d.coatid,COALESCE(c.is_pendapatan,'t') AS is_pendapatan,
                                   c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)') AS nama_pl,
                                   SUM(CASE WHEN d.coatid=4 THEN b.credit-b.debet ELSE b.debet-b.credit END) AS nominal,
                                   SUM(CASE WHEN date_part('month',a.trans_date) = $bulan_period AND d.coatid=4 {$sql_filter} THEN b.credit-b.debet
                                                 WHEN date_part('month',a.trans_date) = $bulan_period AND d.coatid=5 {$sql_filter} THEN b.debet-b.credit
                                       ELSE 0 END) AS nominal_current,
                                   SUM(CASE WHEN date_part('month',a.trans_date) = $bulan_period_sebelum AND d.coatid=4 {$sql_filter_sebelum} THEN b.credit-b.debet
                                            WHEN date_part('month',a.trans_date) = $bulan_period_sebelum AND d.coatid=5 {$sql_filter_sebelum} THEN b.debet-b.credit
                                       ELSE 0 END) AS nominal_prev, d.coacode, d.coaid
                                FROM gl_trans a
                                JOIN gl_transdetail b ON a.gltid=b.gltid
                                JOIN gl_coa d ON b.coaid=d.coaid
                                LEFT JOIN pos_pl c ON (d.pplid=c.pplid)
                                WHERE d.coatid > 3 AND a.is_posted='t'
                                    AND DATE(a.trans_date) BETWEEN '$awal_tahun' AND '$periode_report'
                                GROUP BY COALESCE(d.pplid,0), d.coatid, COALESCE(c.is_pendapatan,'t'),
                                         c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)'), d.coacode, d.coaid");

     $data = array();
     while(!$rs_data->EOF)
     {
        if($rs_data->fields['is_pendapatan']=='t')
        {
            if($rs_data->fields['coatid']==4)
            {
            $data[$rs_data->fields['pplid']]['nominal'] += $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] += $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] += $rs_data->fields['nominal_prev'];
            }
            else
            {
            $data[$rs_data->fields['pplid']]['nominal'] -= $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] -= $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] -= $rs_data->fields['nominal_prev'];
            }
        }
        else
        {
         if($rs_data->fields['coatid']==4)
            {
            $data[$rs_data->fields['pplid']]['nominal'] -= $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] -= $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] -= $rs_data->fields['nominal_prev'];
            }
            else
            {
            $data[$rs_data->fields['pplid']]['nominal'] += $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] += $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] += $rs_data->fields['nominal_prev'];
            }
        }
        $rs_data->movenext();
     }

         $rs = $base->dbQuery("SELECT a.*, b.coacode, b.coaid FROM pos_pl a LEFT JOIN gl_coa b ON b.pplid = a.pplid WHERE a.pplid>0 ORDER BY urutan");
     $subtotal = array();
     while(!$rs->EOF)
     {
        $space = '&nbsp;&nbsp;&nbsp;&nbsp;';
        $space = str_repeat($space,$rs->fields['level']);
        $nama = $rs->fields['kode_pl'].' '.$rs->fields['nama_pl'];
        $nama = ($rs->fields['is_header']=='t')?'<strong>'.$nama.'</strong>':"<a href=# onclick= \"NewWindow('print.php?mod=accounting_report_print&cmd=detail_rl&ryear=".$tahun."&rmonth=".$bulan."&gpid=".$gpid."&pplid=".$rs->fields['pplid']."','Changes CashFlow MAP',800,830,'yes');return false;\">".$nama."</a>";

        $subtotal[$rs->fields['pplid_total']]['prev_month'] += $data[$rs->fields['pplid']]['nominal_prev'];
        $subtotal[$rs->fields['pplid_total']]['current_month'] += $data[$rs->fields['pplid']]['nominal_current'];
        $subtotal[$rs->fields['pplid_total']]['until_month'] += $data[$rs->fields['pplid']]['nominal'];

        if($rs->fields['tipe_data']=='2')
        {   //replace data array, dengan subtotal, biar viewnya ga banyak kondisi
            $data[$rs->fields['pplid']]['nominal_prev'] = $subtotal[$rs->fields['pplid']]['prev_month'];
            $data[$rs->fields['pplid']]['nominal_current'] = $subtotal[$rs->fields['pplid']]['current_month'];
            $data[$rs->fields['pplid']]['nominal'] = $subtotal[$rs->fields['pplid']]['until_month'];

            //jika pplid_total dari row pplid subtotal tidak kosong, maka tambahkan ke subtotal parentnya
            if($rs->fields['pplid_total']!='')
            {
                $subtotal[$rs->fields['pplid_total']]['prev_month'] += $subtotal[$rs->fields['pplid']]['prev_month'];
                $subtotal[$rs->fields['pplid_total']]['current_month'] += $subtotal[$rs->fields['pplid']]['current_month'];
                $subtotal[$rs->fields['pplid_total']]['until_month'] += $subtotal[$rs->fields['pplid']]['until_month'];
            }
        }
        if($rs->fields['is_header']=='t' AND $rs->fields['tipe_data']=='1')
        {

            $prevmonth_amount = $untilmonth_amount = $currmonth_amount = '';
        }
        else
        {
                $code = $rs->fields['coacode'];
                $awal_angka = (int)substr($code, 0, 1); // ambil digit pertama

                $prev_value = $data[$rs->fields['pplid']]['nominal_prev'];
                $curr_value = $data[$rs->fields['pplid']]['nominal_current'];
                $until_value = $data[$rs->fields['pplid']]['nominal'];

                $not_allowed = array('801010101', '801010102', '801010201', '801010202', '801010301', '801010302', '801010303', '801010304', '801010305', '801010306', '801010399', '899010101', '899010102');

                if ($awal_angka >= 5 && !in_array($code, $not_allowed)) {
                        $prev_value = abs($prev_value);
                        $curr_value = abs($curr_value);
                        $until_value = abs($until_value);
                }

                if ($this->get_var('xls')=='yes')
                {

                        $prevmonth_amount = $prev_value;
                        $currmonth_amount = $curr_value;
                        $untilmonth_amount = $until_value;

                }else {
                        $prevmonth_amount = ($rs->fields['tipe_data'] == '2') ? '<b><u>' . number_format($prev_value, 2, '.', ',') . '</b></u>' : number_format($prev_value, 2, '.', ',');

                        $currmonth_amount = ($rs->fields['tipe_data'] == '2') ? '<b><u>' . number_format($curr_value, 2, '.', ',') . '</b></u>' : number_format($curr_value, 2, '.', ',');

                        $untilmonth_amount = ($rs->fields['tipe_data'] == '2') ? '<b><u>' . number_format($until_value, 2, '.', ',') . '</b></u>' : number_format($until_value, 2, '.', ',');
                }
        }
        $tpl->assignDynamic('row',array(
                'pos_rugi_laba' => $space.$nama,
            'VKODE' => $rs->fields['kode_pl'],
            'VNAMA' => $rs->fields['nama_pl'],
            'pplid' => $rs->fields['pplid'],
            'SBLN_PREV' => $prevmonth_amount,
            'SBLN' => $currmonth_amount,
            'STHN' => $untilmonth_amount,
        ));

        $tpl->parseConcatDynamic('row');
        $rs->movenext();
     }

     $tpl->assign(array(
        'tgl_print' => date('d-m-Y'),
        'tgl_awal' => $vtgl1,
        'tgl_akhir' => $vtgl2,
        'VBLN_PREV' => $bulan_sebelum > 12 ? $bulan_sebelum : date('F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun)),
        'VBLN'      => $bulan > 12 ? $bulan : date('F Y',strtotime('01-'.$bulan.'-'.$tahun)),
        'RYEAR' => $tahun,
        'RMONTH' => $bulan,
        'GPID' => $gpid,
     ));

     $this->tpl = $tpl;  
   }


  function sub_report_rugi_laba_rekap_baru($base){

     if ($this->S['userdata']->pid == 1) $base->db->debug = true;

     loadclass('modules.accounting');
     $app = new Accounting($base,'_dummy');
     $app->sub_balance_ledger_tb($base,false,true);
     $tpl = $base->_get_tpl('rugi_laba_baru_rekap.html');
     $tpl->defineDynamicBlock('row');
	$this->info_rs($base, $tpl);
	     $tahun = $this->get_var('ryear');
     $bulan = $this->get_var('rmonth');
     $gpid = $this->get_var('gpid');

         if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=rugi_laba_baru_rekap_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }
      
     $tpl->defineDynamicBlock('row');

     $bulan_sebelum = $bulan - 1;
     $bulan_sebelum = ($bulan_sebelum<1)?1:$bulan_sebelum;
     $awal_tahun = '01-01-'.$tahun;
     $periode_report = date('t-m-Y',strtotime('01-'.$bulan.'-'.$tahun));
     $vtgl1 = date('t F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun));
     $vtgl2 = date('t F Y',strtotime('01-'.$bulan.'-'.$tahun));

     if($bulan > 12)
     {
     	$bulan_period = 12;
	     $vtgl2 = '31-'.$bulan.'-'.$tahun;

	     $sql_filter = " AND a.gttid = -".$bulan." " ;

     	$periode_report = date('t-m-Y',strtotime('01-'.$bulan_period.'-'.$tahun));
     }
     else
     	$bulan_period = $bulan;


     if($bulan_sebelum > 12)
     {
     	$bulan_period_sebelum = 12;
	    $vtgl1 = '31-'.$bulan_sebelum.'-'.$tahun;
     	$sql_filter_sebelum = " AND a.gttid = -".$bulan_sebelum." " ;	
     }
     else
     	$bulan_period_sebelum = $bulan_sebelum;


     $rs_data = $base->dbQuery("SELECT COALESCE(d.pplid,0) AS pplid, COALESCE(c.pplrid,0) AS pplrid, d.coatid,COALESCE(c.is_pendapatan,'t') AS is_pendapatan,
                 c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)') AS nama_pl,
                 SUM(CASE WHEN d.coatid=4 THEN b.credit-b.debet ELSE b.debet-b.credit END) AS nominal,
                 SUM(CASE WHEN date_part('month',a.trans_date) = $bulan_period AND d.coatid=4 ".$sql_filter." THEN b.credit-b.debet 
                   WHEN date_part('month',a.trans_date) = $bulan_period AND d.coatid=5 ".$sql_filter." THEN b.debet-b.credit
                             ELSE 0 END) AS nominal_current,
                 SUM(CASE WHEN date_part('month',a.trans_date) = $bulan_period_sebelum AND d.coatid=4 ".$sql_filter_sebelum." THEN b.credit-b.debet 
                    WHEN date_part('month',a.trans_date) = $bulan_period_sebelum AND d.coatid=5 ".$sql_filter_sebelum." THEN b.debet-b.credit
                             ELSE 0 END) AS nominal_prev
              FROM gl_trans a
              JOIN gl_transdetail b ON a.gltid=b.gltid
              JOIN gl_coa d ON b.coaid=d.coaid
              LEFT JOIN pos_pl c ON (d.pplid=c.pplid)
              WHERE d.coatid > 3 AND a.is_posted='t'
                  AND DATE(a.trans_date) BETWEEN '$awal_tahun' AND '$periode_report'                  
              GROUP BY COALESCE(d.pplid,0), d.coatid, COALESCE(c.is_pendapatan,'t'),COALESCE(c.pplrid,0),
                 c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)')");

     $data = array();

     while(!$rs_data->EOF)
     { 
  if($rs_data->fields['is_pendapatan']=='t')
  {
      if($rs_data->fields['coatid']==4)
      {
      $data[$rs_data->fields['pplrid']]['nominal'] += $rs_data->fields['nominal'];
      $data[$rs_data->fields['pplrid']]['nominal_current'] += $rs_data->fields['nominal_current'];
      $data[$rs_data->fields['pplrid']]['nominal_prev'] += $rs_data->fields['nominal_prev'];
      }
      else
      {
      $data[$rs_data->fields['pplrid']]['nominal'] -= $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplrid']]['nominal_current'] -= $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplrid']]['nominal_prev'] -= $rs_data->fields['nominal_prev'];
      }
  }
  else
  {
      if($rs_data->fields['coatid']==4)
      {
      $data[$rs_data->fields['pplrid']]['nominal'] -= $rs_data->fields['nominal'];
      $data[$rs_data->fields['pplrid']]['nominal_current'] -= $rs_data->fields['nominal_current'];
      $data[$rs_data->fields['pplrid']]['nominal_prev'] -= $rs_data->fields['nominal_prev'];
      }
      else
      {
      $data[$rs_data->fields['pplrid']]['nominal'] += $rs_data->fields['nominal'];
      $data[$rs_data->fields['pplrid']]['nominal_current'] += $rs_data->fields['nominal_current'];
      $data[$rs_data->fields['pplrid']]['nominal_prev'] += $rs_data->fields['nominal_prev'];
      }
  }
  $rs_data->movenext();
     }
  //var_dump($data);
     $rs = $base->dbQuery("SELECT * FROM pos_pl_rekap WHERE pplrid>0 ORDER BY urutan");
     $subtotal = array();
     while(!$rs->EOF)
     {
        $space = '&nbsp;&nbsp;&nbsp;&nbsp;';
        $space = str_repeat($space,$rs->fields['level']);
        $nama = $rs->fields['kode_pl'].' '.$rs->fields['nama'];
        $nama = ($rs->fields['is_header']=='t')?'<strong>'.$nama.'</strong>':$nama;

  $subtotal[$rs->fields['pplrid_total']]['prev_month'] += $data[$rs->fields['pplrid']]['nominal_prev'];
        $subtotal[$rs->fields['pplrid_total']]['current_month'] += $data[$rs->fields['pplrid']]['nominal_current'];
  $subtotal[$rs->fields['pplrid_total']]['until_month'] += $data[$rs->fields['pplrid']]['nominal'];

  if($rs->fields['tipe_data']=='2')
  {   //replace data array, dengan subtotal, biar viewnya ga banyak kondisi
      $data[$rs->fields['pplrid']]['nominal_prev'] = $subtotal[$rs->fields['pplrid']]['prev_month'];
      $data[$rs->fields['pplrid']]['nominal_current'] = $subtotal[$rs->fields['pplrid']]['current_month'];
      $data[$rs->fields['pplrid']]['nominal'] = $subtotal[$rs->fields['pplrid']]['until_month'];
  
      //jika pplid_total dari row pplid subtotal tidak kosong, maka tambahkan ke subtotal parentnya
      if($rs->fields['pplrid_total']!='')
      {
          $subtotal[$rs->fields['pplrid_total']]['prev_month'] += $subtotal[$rs->fields['pplrid']]['prev_month'];
                $subtotal[$rs->fields['pplrid_total']]['current_month'] += $subtotal[$rs->fields['pplrid']]['current_month'];
                $subtotal[$rs->fields['pplrid_total']]['until_month'] += $subtotal[$rs->fields['pplrid']]['until_month'];
      }
  }

  if($rs->fields['is_header']=='t' AND $rs->fields['tipe_data']=='1')
  {

      $prevmonth_amount = $untilmonth_amount = $currmonth_amount = '';
  }
  else
  {

 	if ($this->get_var('xls') == 'yes') {

    $value_prev   = $data[$rs->fields['pplrid']]['nominal_prev'];
    $value_curr   = $data[$rs->fields['pplrid']]['nominal_current'];
    $value_total  = $data[$rs->fields['pplrid']]['nominal']; 

    $prevmonth_amount = ($rs->fields['tipe_data'] == '2')
        ? '<b><u>' . number_format($value_prev, 2, ',', '') . '</u></b>'
        : number_format($value_prev, 2, ',', '');

    $currmonth_amount = ($rs->fields['tipe_data'] == '2')
        ? '<b><u>' . number_format($value_curr, 2, ',', '') . '</u></b>'
        : number_format($value_curr, 2, ',', '');

    $untilmonth_amount = ($rs->fields['tipe_data'] == '2')
        ? '<b><u>' . number_format($value_total, 2, ',', '') . '</u></b>'
        : number_format($value_total, 2, ',', '');

} else {

    $value_prev   = $data[$rs->fields['pplrid']]['nominal_prev'];
    $value_curr   = $data[$rs->fields['pplrid']]['nominal_current'];
    $value_total  = $data[$rs->fields['pplrid']]['nominal'];

    $prevmonth_amount = ($rs->fields['tipe_data'] == '2')
        ? '<b><u>' . number_format($value_prev, 2, '.', ',') . '</u></b>'
        : number_format($value_prev, 2, '.', ',');

    $currmonth_amount = ($rs->fields['tipe_data'] == '2')
        ? '<b><u>' . number_format($value_curr, 2, '.', ',') . '</u></b>'
        : number_format($value_curr, 2, '.', ',');

    $untilmonth_amount = ($rs->fields['tipe_data'] == '2')
        ? '<b><u>' . number_format($value_total, 2, '.', ',') . '</u></b>'
        : number_format($value_total, 2, '.', ',');
}
	

     }	

        $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => $space.$nama,
            'pplid' => $rs->fields['pplrid'],
      	    'SBLN_PREV' => $prevmonth_amount,
            'SBLN' => $currmonth_amount,
            'STHN' => $untilmonth_amount,
        ));

        $tpl->parseConcatDynamic('row');
        $rs->movenext();
     }

     if($data[0]['nominal']<>0)
     {
	 if ($this->get_var('xls')=='yes')
    {

  $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'pplid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,',',''),
            'SBLN' => number_format($data[0]['nominal_current'],2,',',''),
            'STHN' => number_format($data[0]['nominal'],2,',',''),
        ));
	}else {
		 $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'pplid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,'.',','),
            'SBLN' => number_format($data[0]['nominal_current'],2,'.',','),
            'STHN' => number_format($data[0]['nominal'],2,'.',','),
        ));

	}

        $tpl->parseConcatDynamic('row');
     }

     $net_prev = $subtotal[15]['prev_month'] + $data[0]['nominal_prev'] - ($subtotal[20]['prev_month']);
     $net_current = $subtotal[15]['current_month'] + $data[0]['nominal_current'] - ($subtotal[20]['current_month']);
     $net_until = $subtotal[15]['until_month'] + $data[0]['nominal'] - ($subtotal[20]['until_month']);
	if ($this->get_var('xls')=='yes')
    {
     $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => '<b>Kenaikan (Penurunan) Aktiva Bersih Tidak Terikat</b>',
            'pplid' => '0',
            'SBLN_PREV' => '<b><u>'.number_format($net_prev,2,',','').'</u></b>',
            'SBLN' => '<b><u>'.number_format($net_current,2,',','').'</u></b>',
            'STHN' => '<b><u>'.number_format($net_until,2,',','').'</u></b>',
        ));
	}else {
	 $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => '<b>Kenaikan (Penurunan) Aktiva Bersih Tidak Terikat</b>',
            'pplid' => '0',
            'SBLN_PREV' => '<b><u>'.number_format($net_prev,2,'.',',').'</u></b>',
            'SBLN' => '<b><u>'.number_format($net_current,2,'.',',').'</u></b>',
            'STHN' => '<b><u>'.number_format($net_until,2,'.',',').'</u></b>',
        ));

	}

        $tpl->parseConcatDynamic('row');

     $tpl->assign(array(
  'tgl_print' => date('d-m-Y'),
  'tgl_awal' => $vtgl1,
  'tgl_akhir' => $vtgl2,
  'VBLN_PREV' => $bulan_sebelum > 12 ? $bulan_sebelum : date('F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun)),
  'VBLN'      => $bulan > 12 ? $bulan : date('F Y',strtotime('01-'.$bulan.'-'.$tahun)),
	'RYEAR' => $tahun,
	'RMONTH' => $bulan , 
	'GPID' 	=> $gpid,	
     ));
  $this->tpl = $tpl;
  }

  function sub_ar_deposit_new($base){
  	// if($_SESSION['userdata']->pid == 1) $base->db->debug=1;
    $formatMoney = true;
    $is_excel = $this->get_var('is_excel');
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    if ($is_excel == 1) 
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=report_status_deposit_pasien.xls');
      $tpl=$base->_get_tpl('ar_deposit_new_xls.html');
      $formatMoney = false;
    }
    else 
    {
      $tpl=$base->_get_tpl('ar_deposit_new.html');
    }
    $tpl->defineDynamicBlock('row');

    $header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);
    $tpl->assign(array(
    	'header_print' => ($is_excel != 1) ? $header_print : '',
	'header_excel' => ($is_excel == 1) ? $header_excel : '',
	'PERIODE' => 'Periode : sampai dengan '.date('d-m-Y',strtotime($tgl1)),
    ));

    $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'DEPOSIT_PATIENT'");

    if ( !$coaid )
    {
    	die("<script>alert('COA Deposit Patient belum di setting!'); window.location.replace('?mod=keuangan')</script>");
    }

    $sql = "(
			SELECT
				COALESCE(xb.pid, xa.pid) as mypid, COALESCE(xb.name_real, xa.name_real) as myname_real,
				SUM(CASE WHEN aa.gttid = 18 THEN aa.credit - aa.debet ELSE 0 END) as amount_deposit,
				SUM(CASE WHEN aa.gttid = 15 THEN aa.debet - aa.credit ELSE 0 END) as amount_pemakaian,
				SUM(CASE WHEN aa.gttid = 8 THEN aa.debet - aa.credit ELSE 0 END) as amount_payback,
				aa.trans_date
			FROM (
				SELECT
					b.reff_id as pid, a.gttid, b.debet, b.credit, a.trans_date
				FROM
					gl_trans a
				JOIN gl_transdetail b ON a.gltid = b.gltid
				WHERE
					a.is_posted = 't'
				AND b.coaid = $coaid
				AND a.gttid IN (8, 18)
				AND date(a.trans_date) <= DATE('$tgl1')

				UNION ALL

				SELECT
					c.pid as pid, a.gttid, b.debet, b.credit, a.trans_date
				FROM
					gl_trans a
				JOIN gl_transdetail b ON a.gltid = b.gltid
				LEFT JOIN regpatient c ON b.regpid = c.regpid
				WHERE
					a.is_posted = 't'
				AND a.gttid = 15
				AND b.coaid = $coaid
				AND date(a.trans_date) <= DATE('$tgl1')
			) as aa
		LEFT JOIN person xa ON xa.pid = aa.pid
		LEFT JOIN person xb ON xa.merge_pid = xb.pid
		--WHERE xa.pid = 121
    GROUP BY mypid, myname_real, trans_date
    ORDER BY mypid ASC
		)
		UNION ALL
		(
			SELECT
				null as mypid,
				'Other Transaction' as myname_real,
				SUM(b.credit-b.debet) as amount_deposit,
				0 as amount_pemakaian,
				0 as amount_payback,
				a.trans_date
			FROM
				gl_trans a
			JOIN gl_transdetail b ON a.gltid = b.gltid
			WHERE
				a.is_posted = 't'
			AND a.gttid NOT IN (8,15,18)
			AND b.coaid = $coaid
			AND date(a.trans_date) <= DATE('$tgl1')
			GROUP BY a.trans_date
		)";
    $rs = $base->dbquery($sql);

    if($rs->EOF) 
      $tpl->assign('row',$base->getLang('Data Tidak Ada'));

    $vno    = 1;
    $curr_pid = null;
    $saldo_per_pid = 0;
    while(!$rs->EOF)
    {   
      $tr_saldo_akhir = '';
      $amount_deposit   = $rs->fields['amount_deposit'];
      $amount_payback   = $rs->fields['amount_payback'];
      $amount_pemakaian = $rs->fields['amount_pemakaian'];
      $saldo        = $amount_deposit - $amount_payback - $amount_pemakaian;

      if($curr_pid == null) $curr_pid = $rs->fields['mypid'];

      if($curr_pid != $rs->fields['mypid']){
	$tr_saldo_akhir = '<tr><td colspan="7" align="right"><b>SALDO AKHIR</b></td><td align="right">'.($formatMoney ? $this->format_money($base, $saldo_per_pid) : $saldo_per_pid).'</td></tr>';
	$curr_pid = $curr_pid = $rs->fields['mypid'];
	$saldo_per_pid = 0;
      }

      $saldo_per_pid = $saldo_per_pid+$saldo;

      $tot_amount_deposit   += $amount_deposit;
      $tot_amount_payback   += $amount_payback;
      $tot_amount_pemakaian   += $amount_pemakaian;
      $tot_saldo        += $saldo;

      $tpl->assignDynamic('row', array(
        'VNO'     => $vno++,
        'PEGAWAI'   => $rs->fields['myname_real'],
        'VDEP'      => ($formatMoney) ? $this->format_money($base,$amount_deposit) : $amount_deposit,
	'VTGL' => date('Y-m-d',strtotime($rs->fields['trans_date'])),
        'VPENG'     => ($formatMoney) ? $this->format_money($base,$amount_payback) : $amount_payback,
        'VPEM'      => ($formatMoney) ? $this->format_money($base,$amount_pemakaian) : $amount_pemakaian,
        'VSALDO'    => ($formatMoney) ? $this->format_money($base,$saldo) : $saldo,
        'VNO_RM'    => $this->get_medical_record_id($rs->fields['mypid']),
	'VTR_SALDO_AKHIR' => $tr_saldo_akhir,
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }


    $tpl->assign(array(
      'ERRMSG'    => $this->errormsg,               
      'SID'     => MYSID,
      'PERIODA_TGL' => $base->getLang('Sampai Tanggal'),
      'LIST_OF_AR'  => $base->getLang('Report Status Deposit Patient'),
      'NO'      => $base->getLang('No'),
      'TOTAL'       => $base->getLang('Total Semua'),
      'No.RM'     => $base->getLang('No.RM'),
      'tgl1'      => $tgl1,
      'Lihat'       => $base->getLang('Lihat'),
      'DEPOSIT'   => $base->getlang('Deposit'),
      'PENGEMBALIAN'  => $base->getlang('Pengembalian'),
      'PEMAKAIAN'   => $base->getlang('Pemakaian'),
      'SALDO'     => $base->getlang('Saldo Akhir'),
      'NAMA PEGAWAI'  => $base->getLang('Nama Pasien'),
      'urlcmd'  => 'ar_deposit_new',
      'VTOTAL_DEP'  => ($formatMoney) ? $this->format_money($base,$tot_amount_deposit) : $tot_amount_deposit,
      'VTOTAL_PENG' => ($formatMoney) ? $this->format_money($base,$tot_amount_payback) : $tot_amount_payback,
      'VTOTAL_PEM'  => ($formatMoney) ? $this->format_money($base,$tot_amount_pemakaian) : $tot_amount_pemakaian,
      'VTOTAL_SALDO'  => ($formatMoney) ? $this->format_money($base,$tot_saldo) : $tot_saldo,



    ));   
    $this->tpl = $tpl;
  }

  function sub_utang_dokter_sudah_proses($base){
//    if($this->S['userdata']->pid==1)$base->db->debug=true;

    $tpl = $base->_get_tpl('utang_dokter_sudah_proses.html');

//    $tpl->defineDynamicBlock('row');
    $tpl->defineDynamicBlock(array('row','search'));
    $xls = $this->get_var('xls');
    if ($xls == 'yes')
    {
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=utang_dokter_sudah_proses.xls');
        $tpl->assign('search','');
    }

    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));

    $pid_dokter = $this->get_var('pid_dokter');

    $show = $this->get_var('show');

    $rs_dokter = $base->dbquery("SELECT name_real, pid FROM person WHERE is_doctor='t' ORDER BY name_real");

    $add_filter = ($pid_dokter!='')?" AND c.pid=$pid_dokter":"";

    if($show=='')
    $rs = $base->dbquery("SELECT 1 WHERE 1=2");
    else
    $rs = $base->dbQuery("SELECT SUM(credit-debet) AS nominal, CASE WHEN COALESCE(d.pid,0)=0 THEN 'LAIN-LAIN' ELSE d.name_real END AS nama_dokter
                          FROM gl_trans a
                          INNER JOIN gl_transdetail b ON a.gltid=b.gltid
                          LEFT JOIN bill_patient_row c ON b.bprid=c.bprid
                          --LEFT JOIN person d ON  CASE WHEN a.gttid=3 THEN c.doctor_id WHEN a.gttid=17 THEN a.coid ELSE NULL END= d.pid
        LEFT JOIN (SELECT pid, name_real FROM person WHERE pid < 3) d ON(d.pid=(CASE WHEN a.gttid=17 THEN b.reff_id ELSE c.doctor_id END))
                          WHERE b.coaid=4441 AND a.is_posted='t' AND DATE(a.trans_Date)<='$tgl1'
                          GROUP BY CASE WHEN COALESCE(d.pid,0)=0 THEN 'LAIN-LAIN' ELSE d.name_real END
                          HAVING SUM(debet-credit) <> 0
                          ORDER BY CASE WHEN COALESCE(d.pid,0)=0 THEN 'LAIN-LAIN' ELSE d.name_real END");

    if($rs->EOF) $tpl->assign('row','<tr><td colspan="3">&nbsp;</td></tr>');
    $total = 0;
    $no = 1;
    while (!$rs->EOF) {

      $tpl->assignDynamic('row',array(
        'vno' => $no++,
        'nama_dokter' => $rs->fields['nama_dokter'],
        'nominal' => ($xls=='yes')?$rs->fields['nominal']*1:number_format($rs->fields['nominal'],2,',','.')
      ));

      $total += $rs->fields['nominal'];
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }

    $tpl->assign(array(
      'VTGL1' => $tgl1,
      'cb_dokter' => $rs_dokter->getMenu2('pid_dokter',$pid_dokter,true,false,1,'id="pid_dokter"'),
      'total' => ($xls=='yes')?$total:number_format($total,2,',','.')
    ));

    $this->tpl = $tpl;
  }

  function sub_report_rugi_laba_daily($base){

     loadclass('modules.accounting');
     $app = new Accounting($base,'_dummy');
     $app->sub_balance_ledger_tb($base,false,true);
     $tpl = $base->_get_tpl('rugi_laba_daily.html');
     $tpl->defineDynamicBlock('row');
     // $base->db->debug = true;
	$this->info_rs($base, $tpl);
	     $tahun = $this->get_var('ryear');
     $bulan = $this->get_var('rmonth');
     $gpid = $this->get_var('gpid');

         if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=rugi_laba_baru_rekap_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }
      
     $tpl->defineDynamicBlock('row');


     $bulan_sebelum = $bulan - 1;
     $bulan_sebelum = ($bulan_sebelum<1)?1:$bulan_sebelum;
     $awal_tahun = '01-01-'.$tahun;
     $periode_report = date('t-m-Y',strtotime('01-'.$bulan.'-'.$tahun));
     $vtgl1 = date('t F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun));
     $vtgl2 = date('t F Y',strtotime('01-'.$bulan.'-'.$tahun));
     $orig_startdate = $this->get_var('startdate',date('d-m-Y'));
     $orig_enddate = $this->get_var('enddate',date('d-m-Y'));
     $dp = new dateparse;
     $startdate = $dp->iddate2isodate($orig_startdate);
     $enddate = $dp->iddate2isodate($orig_enddate);

     $rs_data = $base->dbQuery("SELECT COALESCE(d.pplid,0) AS pplid, COALESCE(c.pplrid,0) AS pplrid, d.coatid,COALESCE(c.is_pendapatan,'t') AS is_pendapatan,
                 c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)') AS nama_pl,
                 SUM(CASE WHEN d.coatid=4 THEN b.credit-b.debet ELSE b.debet-b.credit END) AS nominal,
                 SUM(CASE WHEN DATE(a.trans_date) BETWEEN '$startdate' AND '$enddate' AND d.coatid=4 THEN b.credit-b.debet 
                   WHEN DATE(a.trans_date) BETWEEN '$startdate' AND '$enddate' AND d.coatid=5 THEN b.debet-b.credit
                             ELSE 0 END) AS nominal_current,
                 SUM(CASE WHEN date_part('month',a.trans_date) = $bulan_sebelum AND d.coatid=4 THEN b.credit-b.debet 
                    WHEN date_part('month',a.trans_date) = $bulan_sebelum AND d.coatid=5 THEN b.debet-b.credit
                             ELSE 0 END) AS nominal_prev
              FROM gl_trans a
              JOIN gl_transdetail b ON a.gltid=b.gltid
              JOIN gl_coa d ON b.coaid=d.coaid
              LEFT JOIN pos_pl c ON (d.pplid=c.pplid)
              WHERE d.coatid > 3 AND a.is_posted='t'
                  --AND DATE(a.trans_date) BETWEEN '$awal_tahun' AND '$periode_report'
                  AND DATE(a.trans_date) <= '$enddate'
              GROUP BY COALESCE(d.pplid,0), d.coatid, COALESCE(c.is_pendapatan,'t'),COALESCE(c.pplrid,0),
                 c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)')");

     $data = array();

     while(!$rs_data->EOF)
     { 
  if($rs_data->fields['is_pendapatan']=='t')
  {
      if($rs_data->fields['coatid']==4)
      {
      $data[$rs_data->fields['pplrid']]['nominal'] += $rs_data->fields['nominal'];
      $data[$rs_data->fields['pplrid']]['nominal_current'] += $rs_data->fields['nominal_current'];
      $data[$rs_data->fields['pplrid']]['nominal_prev'] += $rs_data->fields['nominal_prev'];
      }
      else
      {
      $data[$rs_data->fields['pplrid']]['nominal'] -= $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplrid']]['nominal_current'] -= $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplrid']]['nominal_prev'] -= $rs_data->fields['nominal_prev'];
      }
  }
  else
  {
      if($rs_data->fields['coatid']==4)
      {
      $data[$rs_data->fields['pplrid']]['nominal'] -= $rs_data->fields['nominal'];
      $data[$rs_data->fields['pplrid']]['nominal_current'] -= $rs_data->fields['nominal_current'];
      $data[$rs_data->fields['pplrid']]['nominal_prev'] -= $rs_data->fields['nominal_prev'];
      }
      else
      {
      $data[$rs_data->fields['pplrid']]['nominal'] += $rs_data->fields['nominal'];
      $data[$rs_data->fields['pplrid']]['nominal_current'] += $rs_data->fields['nominal_current'];
      $data[$rs_data->fields['pplrid']]['nominal_prev'] += $rs_data->fields['nominal_prev'];
      }
  }
  $rs_data->movenext();
     }
  //var_dump($data);
     $rs = $base->dbQuery("SELECT * FROM pos_pl_rekap WHERE pplrid>0 ORDER BY urutan");
     $subtotal = array();
     while(!$rs->EOF)
     {
        $space = '&nbsp;&nbsp;&nbsp;&nbsp;';
        $space = str_repeat($space,$rs->fields['level']);
        $nama = $rs->fields['kode_pl'].' '.$rs->fields['nama'];
        $nama = ($rs->fields['is_header']=='t')?'<strong>'.$nama.'</strong>':$nama;

  $subtotal[$rs->fields['pplrid_total']]['prev_month'] += $data[$rs->fields['pplrid']]['nominal_prev'];
        $subtotal[$rs->fields['pplrid_total']]['current_month'] += $data[$rs->fields['pplrid']]['nominal_current'];
  $subtotal[$rs->fields['pplrid_total']]['until_month'] += $data[$rs->fields['pplrid']]['nominal'];

  if($rs->fields['tipe_data']=='2')
  {   //replace data array, dengan subtotal, biar viewnya ga banyak kondisi
      $data[$rs->fields['pplrid']]['nominal_prev'] = $subtotal[$rs->fields['pplrid']]['prev_month'];
      $data[$rs->fields['pplrid']]['nominal_current'] = $subtotal[$rs->fields['pplrid']]['current_month'];
      $data[$rs->fields['pplrid']]['nominal'] = $subtotal[$rs->fields['pplrid']]['until_month'];
  
      //jika pplid_total dari row pplid subtotal tidak kosong, maka tambahkan ke subtotal parentnya
      if($rs->fields['pplrid_total']!='')
      {
          $subtotal[$rs->fields['pplrid_total']]['prev_month'] += $subtotal[$rs->fields['pplrid']]['prev_month'];
                $subtotal[$rs->fields['pplrid_total']]['current_month'] += $subtotal[$rs->fields['pplrid']]['current_month'];
                $subtotal[$rs->fields['pplrid_total']]['until_month'] += $subtotal[$rs->fields['pplrid']]['until_month'];
      }
  }

  if($rs->fields['is_header']=='t' AND $rs->fields['tipe_data']=='1')
  {

      $prevmonth_amount = $untilmonth_amount = $currmonth_amount = '';
  }
  else
  {

	if ($this->get_var('xls')=='yes')
    {

      $prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplrid']]['nominal_prev'],2,',','').'</b></u>':number_format($data[$rs->fields['pplrid']]['nominal_prev'],2,',','');
      $currmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplrid']]['nominal_current'],2,',','').'</b></u>':number_format($data[$rs->fields['pplrid']]['nominal_current'],2,',','');
      $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplrid']]['nominal'],2,',','').'</b></u>':number_format($data[$rs->fields['pplrid']]['nominal'],2,',','');
	}else {
		 $prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplrid']]['nominal_prev'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplrid']]['nominal_prev'],2,'.',',');
	         $currmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplrid']]['nominal_current'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplrid']]['nominal_current'],2,'.',',');
 	         $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplrid']]['nominal'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplrid']]['nominal'],2,'.',',');
  }

	}
        $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => $space.$nama,
            'pplid' => $rs->fields['pplrid'],
      'SBLN_PREV' => $prevmonth_amount,
'SBLN' => $currmonth_amount,
		'STHN' => $untilmonth_amount,
        ));

        $tpl->parseConcatDynamic('row');
        $rs->movenext();
     }

     if($data[0]['nominal']<>0)
     {
	 if ($this->get_var('xls')=='yes')
    {

  $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'pplid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,',',''),
            'SBLN' => number_format($data[0]['nominal_current'],2,',',''),
            'STHN' => number_format($data[0]['nominal'],2,',',''),
        ));
	}else {
		 $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'pplid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,'.',','),
            'SBLN' => number_format($data[0]['nominal_current'],2,'.',','),
            'STHN' => number_format($data[0]['nominal'],2,'.',','),
        ));

	}

        $tpl->parseConcatDynamic('row');
     }

     $net_prev = $subtotal[15]['prev_month'] + $data[0]['nominal_prev'] - ($subtotal[20]['prev_month']);
     $net_current = $subtotal[15]['current_month'] + $data[0]['nominal_current'] - ($subtotal[20]['current_month']);
     $net_until = $subtotal[15]['until_month'] + $data[0]['nominal'] - ($subtotal[20]['until_month']);
	if ($this->get_var('xls')=='yes')
    {
     $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => '<b>Kenaikan (Penurunan) Aktiva Bersih Tidak Terikat</b>',
            'pplid' => '0',
            'SBLN_PREV' => '<b><u>'.number_format($net_prev,2,',','').'</u></b>',
            'SBLN' => '<b><u>'.number_format($net_current,2,',','').'</u></b>',
            'STHN' => '<b><u>'.number_format($net_until,2,',','').'</u></b>',
        ));
	}else {
	 $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => '<b>Kenaikan (Penurunan) Aktiva Bersih Tidak Terikat</b>',
            'pplid' => '0',
            'SBLN_PREV' => '<b><u>'.number_format($net_prev,2,'.',',').'</u></b>',
            'SBLN' => '<b><u>'.number_format($net_current,2,'.',',').'</u></b>',
            'STHN' => '<b><u>'.number_format($net_until,2,'.',',').'</u></b>',
        ));

	}

        $tpl->parseConcatDynamic('row');

     $tgl_mulai = date('d F Y', strtotime($this->get_var('startdate')));
	$tgl_akhir = date('d F Y', strtotime($this->get_var('enddate')));
	$d = new dateparse();

     $tpl->assign(array(
  'tgl_print' => date('d-m-Y'),
  // 'tgl_awal' => $vtgl1,
  // 'tgl_akhir' => $vtgl2,
  'tgl_awal' => $this->get_var('startdate'),
  'tgl_akhir' => $this->get_var('enddate'),
  'tgl1'     =>$tgl_mulai,
  'tgl2'     => $tgl_akhir,
  'VBLN_PREV' => date('F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun)),
  'VBLN'      => date('F Y',strtotime('01-'.$bulan.'-'.$tahun)),
	'RYEAR' => $tahun,
	'RMONTH' => $bulan , 
	'GPID' 	=> $gpid,	
     ));
  $this->tpl = $tpl;
  }

  function sub_report_rugi_laba_daily_detail($base){
// if($this->S['userdata']->pid==1)$base->db->debug=true;
     loadclass('modules.accounting');
     $app = new Accounting($base,'_dummy');
     $app->sub_balance_ledger_tb($base,false,true);

     $tpl = $base->_get_tpl('rugi_laba_daily_detail.html');
     $tpl->defineDynamicBlock('row');
	// $base->db->debug = true;
	$this->info_rs($base, $tpl);
	$tahun = $this->get_var('ryear');
     $bulan = $this->get_var('rmonth');
     $gpid = $this->get_var('gpid');

         if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filenamerugi_laba_baru_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }


     $bulan_sebelum = $bulan - 1;
     $bulan_sebelum = ($bulan_sebelum<1)?1:$bulan_sebelum;
     $awal_tahun = '01-01-'.$tahun;
     $periode_report = date('t-m-Y',strtotime('01-'.$bulan.'-'.$tahun));
     $vtgl1 = date('t F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun));
     $vtgl2 = date('t F Y',strtotime('01-'.$bulan.'-'.$tahun));
     $orig_startdate = $this->get_var('startdate',date('d-m-Y'));
     $orig_enddate = $this->get_var('enddate',date('d-m-Y'));
     $dp = new dateparse;
     $startdate = $dp->iddate2isodate($orig_startdate);
     $enddate = $dp->iddate2isodate($orig_enddate);

     $rs_data = $base->dbQuery("SELECT COALESCE(d.pplid,0) AS pplid, d.coatid,COALESCE(c.is_pendapatan,'t') AS is_pendapatan,
      				   c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)') AS nama_pl,
      				   SUM(CASE WHEN d.coatid=4 THEN b.credit-b.debet ELSE b.debet-b.credit END) AS nominal,
      				   SUM(CASE WHEN DATE(a.trans_date) BETWEEN '$startdate' AND '$enddate' AND d.coatid=4 THEN b.credit-b.debet 
                   WHEN DATE(a.trans_date) BETWEEN '$startdate' AND '$enddate' AND d.coatid=5 THEN b.debet-b.credit
                             ELSE 0 END) AS nominal_current,
       				   SUM(CASE WHEN date_part('month',a.trans_date) = $bulan_sebelum AND d.coatid=4 THEN b.credit-b.debet 
      					    WHEN date_part('month',a.trans_date) = $bulan_sebelum AND d.coatid=5 THEN b.debet-b.credit
                  		       ELSE 0 END) AS nominal_prev
      				FROM gl_trans a
      				JOIN gl_transdetail b ON a.gltid=b.gltid
      				JOIN gl_coa d ON b.coaid=d.coaid
      				LEFT JOIN pos_pl c ON (d.pplid=c.pplid)
      				WHERE d.coatid > 3 AND a.is_posted='t'
      				    --AND DATE(a.trans_date) BETWEEN '$awal_tahun' AND '$periode_report'
      				    AND DATE(a.trans_date) <= '$enddate'
      				GROUP BY COALESCE(d.pplid,0), d.coatid, COALESCE(c.is_pendapatan,'t'),
      					 c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)')");

     $data = array();

     while(!$rs_data->EOF)
     { 
	if($rs_data->fields['is_pendapatan']=='t')
	{
	    if($rs_data->fields['coatid']==4)
	    {
	    $data[$rs_data->fields['pplid']]['nominal'] += $rs_data->fields['nominal'];
	    $data[$rs_data->fields['pplid']]['nominal_current'] += $rs_data->fields['nominal_current'];
	    $data[$rs_data->fields['pplid']]['nominal_prev'] += $rs_data->fields['nominal_prev'];
	    }
	    else
	    {
	    $data[$rs_data->fields['pplid']]['nominal'] -= $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] -= $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] -= $rs_data->fields['nominal_prev'];
	    }
	}
	else
	{
	    if($rs_data->fields['coatid']==4)
            {
            $data[$rs_data->fields['pplid']]['nominal'] -= $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] -= $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] -= $rs_data->fields['nominal_prev'];
            }
            else
            {
            $data[$rs_data->fields['pplid']]['nominal'] += $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] += $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] += $rs_data->fields['nominal_prev'];
            }
	}
	$rs_data->movenext();
     }
	//var_dump($data);
     $rs = $base->dbQuery("SELECT * FROM pos_pl WHERE pplid>0 ORDER BY urutan");
     $subtotal = array();
     while(!$rs->EOF)
     {
        $space = '&nbsp;&nbsp;&nbsp;&nbsp;';
        $space = str_repeat($space,$rs->fields['level']);
        $nama = $rs->fields['kode_pl'].' '.$rs->fields['nama_pl'];
	//        $nama = ($rs->fields['is_header']=='t')?'<strong>'.$nama.'</strong>':$nama;
	$nama = ($rs->fields['is_header']=='t')?'<strong>'.$nama.'</strong>':"<a href=# onclick= \"NewWindow('print.php?mod=accounting_report_print&cmd=detail_rl&ryear=".$tahun."&rmonth=".$bulan."&gpid=".$gpid."&pplid=".$rs->fields['pplid']."&startdate=".$startdate."&enddate=".$enddate."','Changes CashFlow MAP',800,830,'yes');return false;\">".$nama."</a>";

	$subtotal[$rs->fields['pplid_total']]['prev_month'] += $data[$rs->fields['pplid']]['nominal_prev'];
        $subtotal[$rs->fields['pplid_total']]['current_month'] += $data[$rs->fields['pplid']]['nominal_current'];
	$subtotal[$rs->fields['pplid_total']]['until_month'] += $data[$rs->fields['pplid']]['nominal'];

	if($rs->fields['tipe_data']=='2')
	{   //replace data array, dengan subtotal, biar viewnya ga banyak kondisi
	    $data[$rs->fields['pplid']]['nominal_prev'] = $subtotal[$rs->fields['pplid']]['prev_month'];
	    $data[$rs->fields['pplid']]['nominal_current'] = $subtotal[$rs->fields['pplid']]['current_month'];
	    $data[$rs->fields['pplid']]['nominal'] = $subtotal[$rs->fields['pplid']]['until_month'];
	
	    //jika pplid_total dari row pplid subtotal tidak kosong, maka tambahkan ke subtotal parentnya
	    if($rs->fields['pplid_total']!='')
	    {
	        $subtotal[$rs->fields['pplid_total']]['prev_month'] += $subtotal[$rs->fields['pplid']]['prev_month'];
                $subtotal[$rs->fields['pplid_total']]['current_month'] += $subtotal[$rs->fields['pplid']]['current_month'];
                $subtotal[$rs->fields['pplid_total']]['until_month'] += $subtotal[$rs->fields['pplid']]['until_month'];
	    }
	}

	if($rs->fields['is_header']=='t' AND $rs->fields['tipe_data']=='1')
	{

	    $prevmonth_amount = $untilmonth_amount = $currmonth_amount = '';
	}
	else
	{
	 if ($this->get_var('xls')=='yes')
    {

	    $prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_prev'],2,',','').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_prev'],2,',','');
	    $currmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_current'],2,',','').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_current'],2,',','');
	    $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal'],2,',','').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal'],2,',','');

	}else {
		$prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_prev'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_prev'],2,'.',',');
            $currmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_current'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_current'],2,'.',',');
            $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal'],2,'.',',');

	}
	}
        $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => $space.$nama,
            'pplid' => $rs->fields['pplid'],
	    'SBLN_PREV' => $prevmonth_amount,
'SBLN' => $currmonth_amount,
'STHN' => $untilmonth_amount,
        ));

        $tpl->parseConcatDynamic('row');
        $rs->movenext();
     }

     if($data[0]['nominal']<>0)
     {
	if ($this->get_var('xls')=='yes')
    {

	$tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'pplid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,',',''),
            'SBLN' => number_format($data[0]['nominal_current'],2,',',''),
            'STHN' => number_format($data[0]['nominal'],2,',',''),
        ));

        $tpl->parseConcatDynamic('row');
	}else {
	 $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'pplid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,'.',','),
            'SBLN' => number_format($data[0]['nominal_current'],2,'.',','),
            'STHN' => number_format($data[0]['nominal'],2,'.',','),
        ));
	$tpl->parseConcatDynamic('row');
	}
     }

     $net_prev = $subtotal[254]['prev_month'] + $data[0]['nominal_prev'] - ($subtotal[258]['prev_month']);
     $net_current = $subtotal[254]['current_month'] + $data[0]['nominal_current'] - ($subtotal[258]['current_month']);
     $net_until = $subtotal[254]['until_month'] + $data[0]['nominal'] - ($subtotal[258]['until_month']);

	 if ($this->get_var('xls')=='yes')
    {

     $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => '<b>NET RUGI LABA</b>',
            'pplid' => '0',
            'SBLN_PREV' => '<b><u>'.number_format($net_prev,2,',','').'</u></b>',
            'SBLN' => '<b><u>'.number_format($net_current,2,',','').'</u></b>',
            'STHN' => '<b><u>'.number_format($net_until,2,',','').'</u></b>',
        ));
	}else {
		 $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => '<b>NET RUGI LABA</b>',
            'pplid' => '0',
            'SBLN_PREV' => '<b><u>'.number_format($net_prev,2,'.',',').'</u></b>',
            'SBLN' => '<b><u>'.number_format($net_current,2,'.',',').'</u></b>',
            'STHN' => '<b><u>'.number_format($net_until,2,'.',',').'</u></b>',
        ));

	}

	 $tpl->parseConcatDynamic('row');

	 $tgl_mulai = date('d F Y', strtotime($this->get_var('startdate')));
        $tgl_akhir = date('d F Y', strtotime($this->get_var('enddate')));


     $tpl->assign(array(
	'tgl_print' => date('d-m-Y'),
	// 'tgl_awal' => $vtgl1,
	// 'tgl_akhir' => $vtgl2,
	'tgl_awal' => $this->get_var('startdate'),
	'tgl_akhir' => $this->get_var('enddate'),
	'tgl1'	=> $tgl_mulai,
	'tgl2'  => $tgl_akhir,
	'VBLN_PREV' => date('F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun)),
	'VBLN'	    => date('F Y',strtotime('01-'.$bulan.'-'.$tahun)),
	'RYEAR'	=> $tahun,
	'RMONTH' => $bulan,
        'GPID' => $gpid,
     ));
	$this->tpl = $tpl;
  }

  function sub_report_rugi_laba_coa($base){
// if($this->S['userdata']->pid==1)$base->db->debug=true;
     loadclass('modules.accounting');
     $app = new Accounting($base,'_dummy');
     $app->sub_balance_ledger_tb($base,false,true);

     $tpl = $base->_get_tpl('rugi_laba_coa.html');
     $tpl->defineDynamicBlock('row');
	// $base->db->debug = true;
	$this->info_rs($base, $tpl);
	$tahun = $this->get_var('ryear');
     $bulan = $this->get_var('rmonth');
     $gpid = $this->get_var('gpid');

         if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filenamerugi_laba_coa_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }


     $bulan_sebelum = $bulan - 1;
     $bulan_sebelum = ($bulan_sebelum<1)?1:$bulan_sebelum;
     $awal_tahun = '01-01-'.$tahun;
     $periode_report = date('t-m-Y',strtotime('01-'.$bulan.'-'.$tahun));
     $vtgl1 = date('t F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun));
     $vtgl2 = date('t F Y',strtotime('01-'.$bulan.'-'.$tahun));

     $rs_data = $base->dbQuery("SELECT COALESCE(d.pplid,0) AS pplid, d.coatid,COALESCE(c.is_pendapatan,'t') AS is_pendapatan,
      				   c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)') AS nama_pl,
      				   SUM(CASE WHEN d.coatid=4 THEN b.credit-b.debet ELSE b.debet-b.credit END) AS nominal,
      				   SUM(CASE WHEN date_part('month',a.trans_date) = $bulan AND d.coatid=4 THEN b.credit-b.debet
      						 WHEN date_part('month',a.trans_date) = $bulan AND d.coatid=5 THEN b.debet-b.credit
                  		       ELSE 0 END) AS nominal_current,
       				   SUM(CASE WHEN date_part('month',a.trans_date) = $bulan_sebelum AND d.coatid=4 THEN b.credit-b.debet
      					    WHEN date_part('month',a.trans_date) = $bulan_sebelum AND d.coatid=5 THEN b.debet-b.credit
                  		       ELSE 0 END) AS nominal_prev
      				FROM gl_trans a
      				JOIN gl_transdetail b ON a.gltid=b.gltid
      				JOIN gl_coa d ON b.coaid=d.coaid
      				LEFT JOIN pos_pl c ON (d.pplid=c.pplid)
      				WHERE d.coatid > 3 AND a.is_posted='t'
      				    AND DATE(a.trans_date) BETWEEN '$awal_tahun' AND '$periode_report'
      				GROUP BY COALESCE(d.pplid,0), d.coatid, COALESCE(c.is_pendapatan,'t'),
      					 c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)')");

     $data = array();

     while(!$rs_data->EOF)
     {
	if($rs_data->fields['is_pendapatan']=='t')
	{
	    if($rs_data->fields['coatid']==4)
	    {
	    $data[$rs_data->fields['pplid']]['nominal'] += $rs_data->fields['nominal'];
	    $data[$rs_data->fields['pplid']]['nominal_current'] += $rs_data->fields['nominal_current'];
	    $data[$rs_data->fields['pplid']]['nominal_prev'] += $rs_data->fields['nominal_prev'];
	    }
	    else
	    {
	    $data[$rs_data->fields['pplid']]['nominal'] -= $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] -= $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] -= $rs_data->fields['nominal_prev'];
	    }
	}
	else
	{
	    if($rs_data->fields['coatid']==4)
            {
            $data[$rs_data->fields['pplid']]['nominal'] -= $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] -= $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] -= $rs_data->fields['nominal_prev'];
            }
            else
            {
            $data[$rs_data->fields['pplid']]['nominal'] += $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] += $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] += $rs_data->fields['nominal_prev'];
            }
	}
	$rs_data->movenext();
     }
	//var_dump($data);
     $rs = $base->dbQuery("SELECT * FROM pos_pl WHERE pplid>0 ORDER BY urutan");
     $subtotal = array();
     while(!$rs->EOF)
     {
        $space = '&nbsp;&nbsp;&nbsp;&nbsp;';
        $space = str_repeat($space,$rs->fields['level']);
        $nama = $rs->fields['kode_pl'].' '.$rs->fields['nama_pl'];
        $nama = ($rs->fields['is_header']=='t')?'<strong>'.$nama.'</strong>':$nama;

	$subtotal[$rs->fields['pplid_total']]['prev_month'] += $data[$rs->fields['pplid']]['nominal_prev'];
        $subtotal[$rs->fields['pplid_total']]['current_month'] += $data[$rs->fields['pplid']]['nominal_current'];
	$subtotal[$rs->fields['pplid_total']]['until_month'] += $data[$rs->fields['pplid']]['nominal'];

	if($rs->fields['tipe_data']=='2')
	{   //replace data array, dengan subtotal, biar viewnya ga banyak kondisi
	    $data[$rs->fields['pplid']]['nominal_prev'] = $subtotal[$rs->fields['pplid']]['prev_month'];
	    $data[$rs->fields['pplid']]['nominal_current'] = $subtotal[$rs->fields['pplid']]['current_month'];
	    $data[$rs->fields['pplid']]['nominal'] = $subtotal[$rs->fields['pplid']]['until_month'];

	    //jika pplid_total dari row pplid subtotal tidak kosong, maka tambahkan ke subtotal parentnya
	    if($rs->fields['pplid_total']!='')
	    {
	        $subtotal[$rs->fields['pplid_total']]['prev_month'] += $subtotal[$rs->fields['pplid']]['prev_month'];
                $subtotal[$rs->fields['pplid_total']]['current_month'] += $subtotal[$rs->fields['pplid']]['current_month'];
                $subtotal[$rs->fields['pplid_total']]['until_month'] += $subtotal[$rs->fields['pplid']]['until_month'];
	    }
	}

	if($rs->fields['is_header']=='t' AND $rs->fields['tipe_data']=='1')
	{

	    $prevmonth_amount = $untilmonth_amount = $currmonth_amount = '';
	}
	else
	{
	 if ($this->get_var('xls')=='yes')
    {

	    $prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_prev'],2,'.','').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_prev'],2,'.','');
	    $currmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_current'],2,'.','').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_current'],2,'.','');
	    $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal'],2,'.','').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal'],2,'.','');

	}else {
		$prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_prev'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_prev'],2,'.',',');
            $currmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_current'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_current'],2,'.',',');
            $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal'],2,'.',',');

	}
	}
        $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => $space.$nama,
            'pplid' => $rs->fields['pplid'],
	    'SBLN_PREV' => $prevmonth_amount,
	    'SBLN' => $currmonth_amount,
	    'STHN' => $untilmonth_amount,
        ));

        $tpl->parseConcatDynamic('row');

        if($rs->fields['is_header']!='t')
        {
            //tampilkan detail jurnal
            $rs_detail = $base->dbquery("SELECT coaid, coacode, coaname FROM gl_coa WHERE allow_post='t' AND pplid=".$rs->fields['pplid']." ORDER BY coacode");

            while (!$rs_detail->EOF) {

         if ($this->get_var('xls')=='yes')
    {
		$tpl->assignDynamic('row',array(
                    'pos_rugi_laba' => $space.$space.$rs_detail->fields['coacode'].' '.$rs_detail->fields['coaname'],
                    'pplid' => $rs->fields['pplid'],
                    'SBLN_PREV' => number_format($data_detail[$rs_detail->fields['coaid']]['nominal_prev'],2,'.',''),
                    'SBLN' => number_format($data_detail[$rs_detail->fields['coaid']]['nominal_current'],2,'.',''),
                    'STHN' => number_format($data_detail[$rs_detail->fields['coaid']]['nominal'],2,'.',''),
                ));
                } else {
                $tpl->assignDynamic('row',array(
                    'pos_rugi_laba' => $space.$space.$rs_detail->fields['coacode'].' '.$rs_detail->fields['coaname'],
                    'pplid' => $rs->fields['pplid'],
                    'SBLN_PREV' => number_format($data_detail[$rs_detail->fields['coaid']]['nominal_prev'],2,'.',','),
                    'SBLN' => number_format($data_detail[$rs_detail->fields['coaid']]['nominal_current'],2,'.',','),
                    'STHN' => number_format($data_detail[$rs_detail->fields['coaid']]['nominal'],2,'.',','),
                ));

        }

                $tpl->parseConcatDynamic('row');

                $rs_detail->movenext();
	    }
            //hanya space kosong biar ada jarak
            $tpl->assignDynamic('row',array(
                    'pos_rugi_laba' => '',
                    'ppnid' => '',
                    'SBLN_PREV' => '',
                    'STHN' => '',
                ));
            $tpl->parseConcatDynamic('row');

        }
        $rs->movenext();
     }

     if($data[0]['nominal']<>0)
     {
	if ($this->get_var('xls')=='yes')
    {

	$tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'pplid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,'.',''),
            'SBLN' => number_format($data[0]['nominal_current'],2,'.',''),
            'STHN' => number_format($data[0]['nominal'],2,'.',''),
        ));

        $tpl->parseConcatDynamic('row');
	}else {
	 $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'pplid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,'.',','),
            'SBLN' => number_format($data[0]['nominal_current'],2,'.',','),
            'STHN' => number_format($data[0]['nominal'],2,'.',','),
        ));
	$tpl->parseConcatDynamic('row');
	}
     }

     $net_prev = $subtotal[254]['prev_month'] + $data[0]['nominal_prev'] - ($subtotal[258]['prev_month']);
     $net_current = $subtotal[254]['current_month'] + $data[0]['nominal_current'] - ($subtotal[258]['current_month']);
     $net_until = $subtotal[254]['until_month'] + $data[0]['nominal'] - ($subtotal[258]['until_month']);

	 if ($this->get_var('xls')=='yes')
    {

     $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => '<b>NET RUGI LABA</b>',
            'pplid' => '0',
            'SBLN_PREV' => '<b><u>'.number_format($net_prev,2,'.','').'</u></b>',
            'SBLN' => '<b><u>'.number_format($net_current,2,'.','').'</u></b>',
            'STHN' => '<b><u>'.number_format($net_until,2,'.','').'</u></b>',
        ));
	}else {
		 $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => '<b>NET RUGI LABA</b>',
            'pplid' => '0',
            'SBLN_PREV' => '<b><u>'.number_format($net_prev,2,'.',',').'</u></b>',
            'SBLN' => '<b><u>'.number_format($net_current,2,'.',',').'</u></b>',
            'STHN' => '<b><u>'.number_format($net_until,2,'.',',').'</u></b>',
        ));

	}

        $tpl->parseConcatDynamic('row');

     $tpl->assign(array(
	'tgl_print' => date('d-m-Y'),
	'tgl_awal' => $vtgl1,
	'tgl_akhir' => $vtgl2,
	'VBLN_PREV' => date('F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun)),
	'VBLN'	    => date('F Y',strtotime('01-'.$bulan.'-'.$tahun)),
	'RYEAR'	=> $tahun,
	'RMONTH' => $bulan,
        'GPID' => $gpid,
     ));
	$this->tpl = $tpl;
  }

   function sub_report_rugi_laba_coa_old($base){
// if($this->S['userdata']->pid==1)$base->db->debug=true;
     loadclass('modules.accounting');
     $app = new Accounting($base,'_dummy');
     $app->sub_balance_ledger_tb($base,false,true);

     $tpl = $base->_get_tpl('rugi_laba_coa.html');
     $tpl->defineDynamicBlock('row');
	// $base->db->debug = true;
	$this->info_rs($base, $tpl);
	$tahun = $this->get_var('ryear');
     $bulan = $this->get_var('rmonth');
     $gpid = $this->get_var('gpid');

         if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filenamerugi_laba_coa_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }


     $bulan_sebelum = $bulan - 1;
     $bulan_sebelum = ($bulan_sebelum<1)?1:$bulan_sebelum;
     $awal_tahun = '01-01-'.$tahun;
     $periode_report = date('t-m-Y',strtotime('01-'.$bulan.'-'.$tahun));
     $vtgl1 = date('t F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun));
     $vtgl2 = date('t F Y',strtotime('01-'.$bulan.'-'.$tahun));

     $rs_data = $base->dbQuery("SELECT COALESCE(d.pplid,0) AS pplid, d.coatid,COALESCE(c.is_pendapatan,'t') AS is_pendapatan,
      				   c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)') AS nama_pl,
      				   SUM(CASE WHEN d.coatid=4 THEN b.credit-b.debet ELSE b.debet-b.credit END) AS nominal,
      				   SUM(CASE WHEN date_part('month',a.trans_date) = $bulan AND d.coatid=4 THEN b.credit-b.debet
      						 WHEN date_part('month',a.trans_date) = $bulan AND d.coatid=5 THEN b.debet-b.credit
                  		       ELSE 0 END) AS nominal_current,
       				   SUM(CASE WHEN date_part('month',a.trans_date) = $bulan_sebelum AND d.coatid=4 THEN b.credit-b.debet
      					    WHEN date_part('month',a.trans_date) = $bulan_sebelum AND d.coatid=5 THEN b.debet-b.credit
                  		       ELSE 0 END) AS nominal_prev
      				FROM gl_trans a
      				JOIN gl_transdetail b ON a.gltid=b.gltid
      				JOIN gl_coa d ON b.coaid=d.coaid
      				LEFT JOIN pos_pl c ON (d.pplid=c.pplid)
      				WHERE d.coatid > 3 AND a.is_posted='t'
      				    AND DATE(a.trans_date) BETWEEN '$awal_tahun' AND '$periode_report'
      				GROUP BY COALESCE(d.pplid,0), d.coatid, COALESCE(c.is_pendapatan,'t'),
      					 c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)')");

     $data = array();

     while(!$rs_data->EOF)
     {
	if($rs_data->fields['is_pendapatan']=='t')
	{
	    if($rs_data->fields['coatid']==4)
	    {
	    $data[$rs_data->fields['pplid']]['nominal'] += $rs_data->fields['nominal'];
	    $data[$rs_data->fields['pplid']]['nominal_current'] += $rs_data->fields['nominal_current'];
	    $data[$rs_data->fields['pplid']]['nominal_prev'] += $rs_data->fields['nominal_prev'];
	    }
	    else
	    {
	    $data[$rs_data->fields['pplid']]['nominal'] -= $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] -= $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] -= $rs_data->fields['nominal_prev'];
	    }
	}
	else
	{
	    if($rs_data->fields['coatid']==4)
            {
            $data[$rs_data->fields['pplid']]['nominal'] -= $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] -= $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] -= $rs_data->fields['nominal_prev'];
            }
            else
            {
            $data[$rs_data->fields['pplid']]['nominal'] += $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] += $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] += $rs_data->fields['nominal_prev'];
            }
	}
	$rs_data->movenext();
     }
	//var_dump($data);
     $rs = $base->dbQuery("SELECT * FROM pos_pl WHERE pplid>0 ORDER BY urutan");
     $subtotal = array();
     while(!$rs->EOF)
     {
        $space = '&nbsp;&nbsp;&nbsp;&nbsp;';
        $space = str_repeat($space,$rs->fields['level']);
        $nama = $rs->fields['kode_pl'].' '.$rs->fields['nama_pl'];
        $nama = ($rs->fields['is_header']=='t')?'<strong>'.$nama.'</strong>':$nama;

	$subtotal[$rs->fields['pplid_total']]['prev_month'] += $data[$rs->fields['pplid']]['nominal_prev'];
        $subtotal[$rs->fields['pplid_total']]['current_month'] += $data[$rs->fields['pplid']]['nominal_current'];
	$subtotal[$rs->fields['pplid_total']]['until_month'] += $data[$rs->fields['pplid']]['nominal'];

	if($rs->fields['tipe_data']=='2')
	{   //replace data array, dengan subtotal, biar viewnya ga banyak kondisi
	    $data[$rs->fields['pplid']]['nominal_prev'] = $subtotal[$rs->fields['pplid']]['prev_month'];
	    $data[$rs->fields['pplid']]['nominal_current'] = $subtotal[$rs->fields['pplid']]['current_month'];
	    $data[$rs->fields['pplid']]['nominal'] = $subtotal[$rs->fields['pplid']]['until_month'];

	    //jika pplid_total dari row pplid subtotal tidak kosong, maka tambahkan ke subtotal parentnya
	    if($rs->fields['pplid_total']!='')
	    {
	        $subtotal[$rs->fields['pplid_total']]['prev_month'] += $subtotal[$rs->fields['pplid']]['prev_month'];
                $subtotal[$rs->fields['pplid_total']]['current_month'] += $subtotal[$rs->fields['pplid']]['current_month'];
                $subtotal[$rs->fields['pplid_total']]['until_month'] += $subtotal[$rs->fields['pplid']]['until_month'];
	    }
	}

	if($rs->fields['is_header']=='t' AND $rs->fields['tipe_data']=='1')
	{

	    $prevmonth_amount = $untilmonth_amount = $currmonth_amount = '';
	}
	else
	{
	 if ($this->get_var('xls')=='yes')
    {

	    $prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_prev'],2,'.','').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_prev'],2,'.','');
	    $currmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_current'],2,'.','').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_current'],2,'.','');
	    $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal'],2,'.','').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal'],2,'.','');

	}else {
		$prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_prev'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_prev'],2,'.',',');
            $currmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_current'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_current'],2,'.',',');
            $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal'],2,'.',',');

	}
	}
        $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => $space.$nama,
            'pplid' => $rs->fields['pplid'],
	    'SBLN_PREV' => $prevmonth_amount,
	    'SBLN' => $currmonth_amount,
	    'STHN' => $untilmonth_amount,
        ));

        $tpl->parseConcatDynamic('row');
        $rs->movenext();
     }

     if($data[0]['nominal']<>0)
     {
	if ($this->get_var('xls')=='yes')
    {

	$tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'pplid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,'.',''),
            'SBLN' => number_format($data[0]['nominal_current'],2,'.',''),
            'STHN' => number_format($data[0]['nominal'],2,'.',''),
        ));

        $tpl->parseConcatDynamic('row');
	}else {
	 $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'pplid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,'.',','),
            'SBLN' => number_format($data[0]['nominal_current'],2,'.',','),
            'STHN' => number_format($data[0]['nominal'],2,'.',','),
        ));
	$tpl->parseConcatDynamic('row');
	}
     }

     $net_prev = $subtotal[254]['prev_month'] + $data[0]['nominal_prev'] - ($subtotal[258]['prev_month']);
     $net_current = $subtotal[254]['current_month'] + $data[0]['nominal_current'] - ($subtotal[258]['current_month']);
     $net_until = $subtotal[254]['until_month'] + $data[0]['nominal'] - ($subtotal[258]['until_month']);

	 if ($this->get_var('xls')=='yes')
    {

     $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => '<b>NET RUGI LABA</b>',
            'pplid' => '0',
            'SBLN_PREV' => '<b><u>'.number_format($net_prev,2,'.','').'</u></b>',
            'SBLN' => '<b><u>'.number_format($net_current,2,'.','').'</u></b>',
            'STHN' => '<b><u>'.number_format($net_until,2,'.','').'</u></b>',
        ));
	}else {
		 $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => '<b>NET RUGI LABA</b>',
            'pplid' => '0',
            'SBLN_PREV' => '<b><u>'.number_format($net_prev,2,'.',',').'</u></b>',
            'SBLN' => '<b><u>'.number_format($net_current,2,'.',',').'</u></b>',
            'STHN' => '<b><u>'.number_format($net_until,2,'.',',').'</u></b>',
        ));

	}

        $tpl->parseConcatDynamic('row');

     $tpl->assign(array(
	'tgl_print' => date('d-m-Y'),
	'tgl_awal' => $vtgl1,
	'tgl_akhir' => $vtgl2,
	'VBLN_PREV' => date('F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun)),
	'VBLN'	    => date('F Y',strtotime('01-'.$bulan.'-'.$tahun)),
	'RYEAR'	=> $tahun,
	'RMONTH' => $bulan,
        'GPID' => $gpid,
     ));
	$this->tpl = $tpl;
   }

  function sub_detail_rl($base){
	if($this->S['userdata']->pid==1)$base->db->debug=true;
     $tpl = $base->_get_tpl('detail_rl.html');
     $tpl->defineDynamicBlock('row');
	// $base->db->debug = true;
	$this->info_rs($base, $tpl);
	$tahun = $this->get_var('ryear');
     $bulan = $this->get_var('rmonth');
     $gpid = $this->get_var('gpid');
     $pplid = $this->get_var('pplid');

         if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filenamerugi_laba_coa_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }


     $bulan_sebelum = $bulan - 1;
     $bulan_sebelum = ($bulan_sebelum<1)?1:$bulan_sebelum;
     $awal_tahun = '01-01-'.$tahun;
     $periode_report = date('t-m-Y',strtotime('01-'.$bulan.'-'.$tahun));
     $vtgl1 = date('t F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun));
     $vtgl2 = date('t F Y',strtotime('01-'.$bulan.'-'.$tahun));
      $orig_startdate = $this->get_var('startdate',date('d-m-Y'));
     $orig_enddate = $this->get_var('enddate',date('d-m-Y'));
     $dp = new dateparse;
     $startdate = $dp->iddate2isodate($orig_startdate);
     $enddate = $dp->iddate2isodate($orig_enddate);
     
     if($this->get_var('startdate')!=''){
     	$add_field = "SUM(CASE WHEN DATE(a.trans_date) BETWEEN '$startdate' AND '$enddate' AND d.coatid=4 THEN b.credit-b.debet
                   WHEN DATE(a.trans_date) BETWEEN '$startdate' AND '$enddate' AND d.coatid=5 THEN b.debet-b.credit
			     ELSE 0 END) AS nominal_current,";
	     $add_sql = "AND DATE(a.trans_date) <= '$enddate'";

	     $tpl->assign(array(
	     	'disp_hari'	=> 'none',
	));
	     $vtgl1 = $orig_startdate;
	     $vtgl2 = $orig_enddate;
     }
     else{
     	$add_field = "SUM(CASE WHEN date_part('month',a.trans_date) = $bulan AND d.coatid=4 THEN b.credit-b.debet
                                                 WHEN date_part('month',a.trans_date) = $bulan AND d.coatid=5 THEN b.debet-b.credit
				       ELSE 0 END) AS nominal_current,";
	     $add_sql = "AND DATE(a.trans_date) BETWEEN '$awal_tahun' AND '$periode_report'";

	     $tpl->assign(array(
                'disp_hari'     => '',
	));

	     $vtgl1 = $vtgl1;
	     $vtgl2 = $vtgl2;
     }

     $rs_data = $base->dbQuery("SELECT b.coaid,d.coacode,d.coaname,COALESCE(d.pplid,0) AS pplid, d.coatid,COALESCE(c.is_pendapatan,'t') AS is_pendapatan,
      				   c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)') AS nama_pl,
      				   SUM(CASE WHEN d.coatid=4 THEN b.credit-b.debet ELSE b.debet-b.credit END) AS nominal,
      				   $add_field
       				   SUM(CASE WHEN date_part('month',a.trans_date) = $bulan_sebelum AND d.coatid=4 THEN b.credit-b.debet
      					    WHEN date_part('month',a.trans_date) = $bulan_sebelum AND d.coatid=5 THEN b.debet-b.credit
                  		       ELSE 0 END) AS nominal_prev
      				FROM gl_trans a
      				JOIN gl_transdetail b ON a.gltid=b.gltid
      				JOIN gl_coa d ON b.coaid=d.coaid
      				LEFT JOIN pos_pl c ON (d.pplid=c.pplid)
      				WHERE d.coatid > 3 AND a.is_posted='t' AND d.pplid=$pplid
--      				    AND DATE(a.trans_date) BETWEEN '$awal_tahun' AND '$periode_report'
      				GROUP BY b.coaid,d.coacode,d.coaname,COALESCE(d.pplid,0), d.coatid, COALESCE(c.is_pendapatan,'t'),
      					 c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)')");

     $data = array();

     while(!$rs_data->EOF)
     {

	$tpl->assignDynamic('row',array(
            'pos_rugi_laba' => $rs_data->fields['coacode'].' '.$rs_data->fields['coaname'],
            'pplid' => $rs->fields['pplid'],
	    'SBLN_PREV' => $this->get_var('xls')=='yes' ? $rs_data->fields['nominal_prev'] : number_format($rs_data->fields['nominal_prev'],2,'.',','),
	    'SBLN' => $this->get_var('xls')=='yes' ? $rs_data->fields['nominal_current'] : number_format($rs_data->fields['nominal_current'],2,'.',','),
	    'STHN' => $this->get_var('xls')=='yes' ? $rs_data->fields['nominal'] : number_format($rs_data->fields['nominal'],2,'.',','),
    ));
	$sbln_prev += $rs_data->fields['nominal_prev'];
	$sbln += $rs_data->fields['nominal_current'];
	$sthn += $rs_data->fields['nominal'];

        $tpl->parseConcatDynamic('row');
	$rs_data->movenext();
     }
	//var_dump($data);

     $tpl->assign(array(
	'tgl_print' => date('d-m-Y'),
	'tgl_awal' => $vtgl1,
	'tgl_akhir' => $vtgl2,
	'VBLN_PREV' => date('F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun)),
	'VBLN'	    => date('F Y',strtotime('01-'.$bulan.'-'.$tahun)),
	'RYEAR'	=> $tahun,
	'RMONTH' => $bulan,
	'GPID' => $gpid,
	'PPLID'=> $pplid,
	'TOT_SBLN_PREV' => $this->get_var('xls')=='yes' ? $sbln_prev : number_format($sbln_prev,2,'.',','),
	'TOT_SBLN' => $this->get_var('xls')=='yes' ? $sbln : number_format($sbln,2,'.',','),
	'TOT_STHN' => $this->get_var('xls')=='yes' ? $sthn : number_format($sthn,2,'.',','),
     ));
	$this->tpl = $tpl;
  }

  function sub_detail_rl_old($base){
//if($this->S['userdata']->pid==1)$base->db->debug=true;
     loadclass('modules.accounting');
     $app = new Accounting($base,'_dummy');
     $app->sub_balance_ledger_tb($base,false,true);

     $tpl = $base->_get_tpl('detail_rl.html');
     $tpl->defineDynamicBlock('row');
	// $base->db->debug = true;
	$this->info_rs($base, $tpl);
	$tahun = $this->get_var('ryear');
     $bulan = $this->get_var('rmonth');
     $gpid = $this->get_var('gpid');
     $pplid = $this->get_var('pplid');

         if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filenamerugi_laba_coa_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
    }


     $bulan_sebelum = $bulan - 1;
     $bulan_sebelum = ($bulan_sebelum<1)?1:$bulan_sebelum;
     $awal_tahun = '01-01-'.$tahun;
     $periode_report = date('t-m-Y',strtotime('01-'.$bulan.'-'.$tahun));
     $vtgl1 = date('t F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun));
     $vtgl2 = date('t F Y',strtotime('01-'.$bulan.'-'.$tahun));

     $rs_data = $base->dbQuery("SELECT COALESCE(d.pplid,0) AS pplid, d.coatid,COALESCE(c.is_pendapatan,'t') AS is_pendapatan,
      				   c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)') AS nama_pl,
      				   SUM(CASE WHEN d.coatid=4 THEN b.credit-b.debet ELSE b.debet-b.credit END) AS nominal,
      				   SUM(CASE WHEN date_part('month',a.trans_date) = $bulan AND d.coatid=4 THEN b.credit-b.debet
      						 WHEN date_part('month',a.trans_date) = $bulan AND d.coatid=5 THEN b.debet-b.credit
                  		       ELSE 0 END) AS nominal_current,
       				   SUM(CASE WHEN date_part('month',a.trans_date) = $bulan_sebelum AND d.coatid=4 THEN b.credit-b.debet
      					    WHEN date_part('month',a.trans_date) = $bulan_sebelum AND d.coatid=5 THEN b.debet-b.credit
                  		       ELSE 0 END) AS nominal_prev
      				FROM gl_trans a
      				JOIN gl_transdetail b ON a.gltid=b.gltid
      				JOIN gl_coa d ON b.coaid=d.coaid
      				LEFT JOIN pos_pl c ON (d.pplid=c.pplid)
      				WHERE d.coatid > 3 AND a.is_posted='t' AND d.pplid = $pplid
      				    AND DATE(a.trans_date) BETWEEN '$awal_tahun' AND '$periode_report'
      				GROUP BY COALESCE(d.pplid,0), d.coatid, COALESCE(c.is_pendapatan,'t'),
      					 c.kode_pl, COALESCE(c.nama_pl,'POS RUGI LABA (LAINNYA)')");

     $data = array();

     while(!$rs_data->EOF)
     {
	if($rs_data->fields['is_pendapatan']=='t')
	{
	    if($rs_data->fields['coatid']==4)
	    {
	    $data[$rs_data->fields['pplid']]['nominal'] += $rs_data->fields['nominal'];
	    $data[$rs_data->fields['pplid']]['nominal_current'] += $rs_data->fields['nominal_current'];
	    $data[$rs_data->fields['pplid']]['nominal_prev'] += $rs_data->fields['nominal_prev'];
	    }
	    else
	    {
	    $data[$rs_data->fields['pplid']]['nominal'] -= $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] -= $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] -= $rs_data->fields['nominal_prev'];
	    }
	}
	else
	{
	    if($rs_data->fields['coatid']==4)
            {
            $data[$rs_data->fields['pplid']]['nominal'] -= $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] -= $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] -= $rs_data->fields['nominal_prev'];
            }
            else
            {
            $data[$rs_data->fields['pplid']]['nominal'] += $rs_data->fields['nominal'];
            $data[$rs_data->fields['pplid']]['nominal_current'] += $rs_data->fields['nominal_current'];
            $data[$rs_data->fields['pplid']]['nominal_prev'] += $rs_data->fields['nominal_prev'];
            }
	}
	$rs_data->movenext();
     }
	//var_dump($data);
     $rs = $base->dbQuery("SELECT * FROM pos_pl WHERE pplid>0 ORDER BY urutan");
     $subtotal = array();
     while(!$rs->EOF)
     {
        $space = '&nbsp;&nbsp;&nbsp;&nbsp;';
        $space = str_repeat($space,$rs->fields['level']);
        $nama = $rs->fields['kode_pl'].' '.$rs->fields['nama_pl'];
        $nama = ($rs->fields['is_header']=='t')?'<strong>'.$nama.'</strong>':"<a href=# onclick= \"NewWindow('print.php?mod=accounting_report_print&cmd=detail_cashflow&setup_link=".$rs->fields['setup_link']."&tgl=".$orig_startdate."&tgl2=".$orig_enddate."','Changes CashFlow MAP',800,830,'yes');return false;\">".$nama."</a>";

	$subtotal[$rs->fields['pplid_total']]['prev_month'] += $data[$rs->fields['pplid']]['nominal_prev'];
        $subtotal[$rs->fields['pplid_total']]['current_month'] += $data[$rs->fields['pplid']]['nominal_current'];
	$subtotal[$rs->fields['pplid_total']]['until_month'] += $data[$rs->fields['pplid']]['nominal'];

	if($rs->fields['tipe_data']=='2')
	{   //replace data array, dengan subtotal, biar viewnya ga banyak kondisi
	    $data[$rs->fields['pplid']]['nominal_prev'] = $subtotal[$rs->fields['pplid']]['prev_month'];
	    $data[$rs->fields['pplid']]['nominal_current'] = $subtotal[$rs->fields['pplid']]['current_month'];
	    $data[$rs->fields['pplid']]['nominal'] = $subtotal[$rs->fields['pplid']]['until_month'];

	    //jika pplid_total dari row pplid subtotal tidak kosong, maka tambahkan ke subtotal parentnya
	    if($rs->fields['pplid_total']!='')
	    {
	        $subtotal[$rs->fields['pplid_total']]['prev_month'] += $subtotal[$rs->fields['pplid']]['prev_month'];
                $subtotal[$rs->fields['pplid_total']]['current_month'] += $subtotal[$rs->fields['pplid']]['current_month'];
                $subtotal[$rs->fields['pplid_total']]['until_month'] += $subtotal[$rs->fields['pplid']]['until_month'];
	    }
	}

	if($rs->fields['is_header']=='t' AND $rs->fields['tipe_data']=='1')
	{

	    $prevmonth_amount = $untilmonth_amount = $currmonth_amount = '';
	}
	else
	{
	 if ($this->get_var('xls')=='yes')
    {

	    $prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_prev'],2,'.','').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_prev'],2,'.','');
	    $currmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_current'],2,'.','').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_current'],2,'.','');
	    $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal'],2,'.','').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal'],2,'.','');

	}else {
		$prevmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_prev'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_prev'],2,'.',',');
            $currmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal_current'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal_current'],2,'.',',');
            $untilmonth_amount = ($rs->fields['tipe_data']=='2')?'<b><u>'.number_format($data[$rs->fields['pplid']]['nominal'],2,'.',',').'</b></u>':number_format($data[$rs->fields['pplid']]['nominal'],2,'.',',');

	}
	}
        $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => $space.$nama,
            'pplid' => $rs->fields['pplid'],
	    'SBLN_PREV' => $prevmonth_amount,
	    'SBLN' => $currmonth_amount,
	    'STHN' => $untilmonth_amount,
        ));

        $tpl->parseConcatDynamic('row');

     if($data[0]['nominal']<>0)
     {
	if ($this->get_var('xls')=='yes')
    {

	$tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'pplid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,'.',''),
            'SBLN' => number_format($data[0]['nominal_current'],2,'.',''),
            'STHN' => number_format($data[0]['nominal'],2,'.',''),
        ));

        $tpl->parseConcatDynamic('row');
	}else {
	 $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => 'POS RUGI LABA LAINNYA',
            'pplid' => '0',
            'SBLN_PREV' => number_format($data[0]['nominal_prev'],2,'.',','),
            'SBLN' => number_format($data[0]['nominal_current'],2,'.',','),
            'STHN' => number_format($data[0]['nominal'],2,'.',','),
        ));
	$tpl->parseConcatDynamic('row');
	}
     }

     $net_prev = $subtotal[254]['prev_month'] + $data[0]['nominal_prev'] - ($subtotal[258]['prev_month']);
     $net_current = $subtotal[254]['current_month'] + $data[0]['nominal_current'] - ($subtotal[258]['current_month']);
     $net_until = $subtotal[254]['until_month'] + $data[0]['nominal'] - ($subtotal[258]['until_month']);

	 if ($this->get_var('xls')=='yes')
    {

     $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => '<b>NET RUGI LABA</b>',
            'pplid' => '0',
            'SBLN_PREV' => '<b><u>'.number_format($net_prev,2,'.','').'</u></b>',
            'SBLN' => '<b><u>'.number_format($net_current,2,'.','').'</u></b>',
            'STHN' => '<b><u>'.number_format($net_until,2,'.','').'</u></b>',
        ));
	}else {
		 $tpl->assignDynamic('row',array(
            'pos_rugi_laba' => '<b>NET RUGI LABA</b>',
            'pplid' => '0',
            'SBLN_PREV' => '<b><u>'.number_format($net_prev,2,'.',',').'</u></b>',
            'SBLN' => '<b><u>'.number_format($net_current,2,'.',',').'</u></b>',
            'STHN' => '<b><u>'.number_format($net_until,2,'.',',').'</u></b>',
        ));

	}

        $tpl->parseConcatDynamic('row');

     $tpl->assign(array(
	'tgl_print' => date('d-m-Y'),
	'tgl_awal' => $vtgl1,
	'tgl_akhir' => $vtgl2,
	'VBLN_PREV' => date('F Y',strtotime('01-'.$bulan_sebelum.'-'.$tahun)),
	'VBLN'	    => date('F Y',strtotime('01-'.$bulan.'-'.$tahun)),
	'RYEAR'	=> $tahun,
	'RMONTH' => $bulan,
        'GPID' => $gpid,
     ));
	$this->tpl = $tpl;
     }
  }
  
  function sub_detail_cashflow_new(&$base)/*{{{*/
  {
    $dp = new dateparse;

    $is_excel = $this->get_var('is_excel');
    $from     = $this->get_var('from');

    $tpl = $base->_get_tpl("detail_cashflow_new.html");
    if($is_excel == 't') {
      $this->no_format_money =true;

      $tpl->defineDynamicBlock('print');
      $tpl->assign('print','');

      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=detail_cashflow.xls');
    }
    $tpl->defineDynamicBlock(array('row'));

    // if($this->S['userdata']->pid == 1) $base->db->debug =true;

    $startdate    = $this->get_var('tgl',date('Y-m-01'),'txt');
    $enddate      = $this->get_var('tgl2',date('Y-m-t',strtotime($startdate)),'txt');
    $setup_link   = $this->get_var('setup_link',0,'int');
    $tgl1X        = $dp->iddate2isodate($startdate);
    $tgl2X        = $dp->iddate2isodate($enddate);
    $coaid    = $this->get_var('coaid','0','int');
    $coaid2   = $this->get_var('coaid2',$coaid,'int');

    if($from == 'cash') {
      // $base->db->debug = true;
      //====SET TIMEOUT QUERY in miliseconds
      $sectimeout = 1000 * 60 * 60 * 2; //2 jam
      $timeout = intval($base->kcfg['statement_timeout']);
      $base->db->Execute("set statement_timeout=$sectimeout");
      set_time_limit(0);

      if($coaid > 0)
      {
      	//B: cari coacode
        $sql = "SELECT coacode FROM gl_coa WHERE coaid IN (".intval($coaid).",".intval($coaid2).") ORDER BY coacode";
        $rs  = $base->dbquery($sql);
        if($rs->EOF){
          $tpl = $base->_get_tpl('one_var.html');
          $tpl->Assign('ONE',"<font color=red><b>Warning: KODE COA TIDAK DITEMUKAN!</b>
          <br>\r\n[<a onClick=\"window.close()\">CLOSE</a>]</font>");
          $this->tpl = $tpl;
          return;
        }
        $coacode = $rs->fields['coacode'];
        $rs->moveNext();
        if($rs->EOF)
          $coacode2 = $coacode;
        else
          $coacode2 = $rs->fields['coacode'];
        //E: cari coacode

        //B: Begining Balance
        $sql_bbal  = "SELECT y.coaid, 
                        SUM(CASE WHEN default_debet = 't' THEN
                            debet - credit
                          ELSE
                            credit - debet
                          END
                        ) AS bal
                      FROM gl_trans a, gl_transdetail y,
                        (SELECT coaid,coacode,coaname, coatid, default_debet FROM gl_coa x WHERE x.coacode BETWEEN '$coacode' AND '$coacode2') x
                      WHERE a.gltid=y.gltid AND a.is_posted='t' AND y.coaid=x.coaid
                        AND date(a.trans_date) < date('$startdate')
                      GROUP BY y.coaid
                      ";
        $rs_bbal = $base->dbquery($sql_bbal);

        $tot_bbal = 0;
        if(!$rs_bbal->EOF) {
          while(!$rs_bbal->EOF) {
            $tpl->assignDynamic('row',array(
            	'VTRANS_DATE'   => ($is_excel == 't') ? $startdate : $dp->dbtstamp2string($startdate),
              'VCOACODE'      => $coacode,
              'VCOANAME'      => $base->dbGetOne("SELECT coaname FROM gl_coa WHERE coaid=$coaid"),
              'VDOCNUM'       => '',
              'VTRANS_TYPE'   => '',
              'VAMOUNT'       => $this->format_money($base,$rs_bbal->fields['bal'],false,2),
              'VDESCRIPTION'  => 'BEGINING BALANCE',
              'VSHORT_TXT'    => '',
              'VUSER'         => '',
            ));
            $tpl->parseConcatDynamic('row');

            $tot_bbal += $rs_bbal->fields['bal'];
            $rs_bbal->moveNext();
          }
        }
        //E: Begining Balance

        //B: query detail transaksi
        $sql = "SELECT date(a.trans_date) as trans_date, a.is_posted, a.gttid, a.gcode, y.other_id,
                  x.coatid, x.coaid, x.coaname, x.coacode, x.default_account,
                  y.gltdid, y.gltid, y.reff_code,y.debet,y.credit, y.regpid, y.dccid, y.reff_id,  a.reff_id as id_doc, -- add rezon
                  y.vol, y.kode_brg, y.kode_satuan, y.coaid, y.other_text, y.gltdid, y.bprid,
                  y.detailnote,get_name(y.create_id) as user_entry,
                  rp.no_reg, w.typename, 
                  b.dcccode||' '||b.dccname AS dccname_sum, 
                  format_glcode(a.trans_date, w.prefix_code, a.form_id, a.gltid) AS kodegl,
                  yp.name_real as pcreate
                  ,substring(x.coacode,1,1) AS coacode_substr, a.description
                  , x.default_debet, (y.debet-y.credit) as amount
                FROM (
                  SELECT a.trans_date, a.is_posted, a.gttid, a.gcode, a.form_id, a.gltid, a.reff_id ,a.regpid, a.description
                  FROM gl_trans a 
                  WHERE date(a.trans_date) BETWEEN date('$startdate') AND date('$enddate') 
                    AND a.is_posted='t'
                ) a
                  INNER JOIN gl_transdetail y ON (a.gltid = y.gltid)
                  LEFT JOIN (SELECT pid, name_real FROM person WHERE pid < 3) yp ON (y.create_id = yp.pid)
                  JOIN gl_transtype w ON (a.gttid = w.gttid)
                  LEFT JOIN gl_coa x ON (y.coaid = x.coaid)     
                  LEFT JOIN dept_cost_center b ON (y.dccid = b.dccid)
                  LEFT JOIN regpatient rp ON (y.regpid = rp.regpid)
                  LEFT JOIN (SELECT pid, name_real FROM person WHERE pid > -1) i ON (rp.pid = i.pid)
                WHERE x.coacode BETWEEN '$coacode' AND '$coacode2'
                ORDER BY x.coacode,a.trans_date,a.gltid";
        //E: query detail transaksi 
      } else {
        $sql = "select 1=2";
      }
    } else {
      $tot_bbal = 0;
      $sql = "SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='cashflow_cash_coacode'";
      $filter_cash_coa = $base->dbGetOne($sql);

      $addSql = "";
      if($setup_link > 0) {
        $addSql .= " AND bbb.cf_group_id = '$setup_link'";
      } else {
        $addSql .= " AND bbb.cf_group_id IS NULL";
      }

      $sql = "SELECT aaa.gltdid,zzz.coaname,zzz.coacode,ddd.cf_activity as setup_name, bbb.cf_group as setup_desc, 
                ttt.cf_type as setup_type, bbb.cf_group_id  as setup_link, SUM(COALESCE(aaa.credit, 0)-COALESCE(aaa.debet, 0)) AS amount
                ,date(aaa.trans_date) AS trans_date ,format_glcode(aaa.trans_date,aaa.prefix_code,aaa.form_id,aaa.gltid) AS kodegl
                ,aaa.typename, SUM(COALESCE(aaa.debet, 0)) as credit, SUM(COALESCE(aaa.credit, 0)) as debet
                , aaa.detailnote,aaa.description,get_name(aaa.create_id) as user_entry
              FROM (
                SELECT aa.form_id, aa.description, aa.prefix_code , aa.typename, bb.*
                FROM (
                  SELECT a.gltid,a.form_id,a.description,d.prefix_code, d.typename
                  FROM gl_trans a, gl_transdetail b, gl_transtype d,
                    (SELECT coaid FROM gl_coa WHERE $filter_cash_coa) c
                  WHERE a.gltid=b.gltid AND b.coaid=c.coaid AND d.gttid=a.gttid AND a.is_posted='t'
                    AND DATE(a.trans_date) BETWEEN DATE('{$startdate}') AND DATE('{$enddate}')
                  GROUP BY a.gltid,a.form_id,a.description,d.prefix_code, d.typename
                ) aa, 
                gl_transdetail bb
                WHERE aa.gltid=bb.gltid 
                  AND bb.coaid NOT IN (SELECT coaid FROM gl_coa WHERE $filter_cash_coa)
              ) aaa
                LEFT JOIN (
                  SELECT DISTINCT ON (coaid) coaid, cf_group_id 
                  FROM cashflow_coa_map 
                  GROUP BY coaid, cf_group_id
                ) ccc ON (aaa.coaid=ccc.coaid AND aaa.cf_group_id IS NULL)
                LEFT JOIN cashflow_group bbb ON (bbb.cf_group_id=COALESCE(aaa.cf_group_id,COALESCE(ccc.cf_group_id,2)))
                LEFT JOIN cashflow_activity ddd ON (ddd.cf_activity_id=bbb.cf_activity_id)
                LEFT JOIN cashflow_type ttt ON (bbb.cf_type_id=ttt.cf_type_id)
                LEFT JOIN gl_coa zzz ON (aaa.coaid=zzz.coaid)
              WHERE 1=1 $addSql
              GROUP BY ddd.cf_activity , bbb.cf_group , ttt.cf_type, bbb.cf_group_id,aaa.gltdid,zzz.coaname,zzz.coacode
                ,date(aaa.trans_date), kodegl,aaa.typename, aaa.detailnote,aaa.description,user_entry
              ORDER BY date(aaa.trans_date)";
    }
    // if($this->S['userdata']->pid == 1 && $is_excel != 't') $this->myprint_r($sql);

    $rs = $base->dbquery($sql);

    if($from == 'cash') {
      $base->db->Execute("set statement_timeout=$timeout");
    }

    if($rs->EOF) {
      $tpl->assign('row',"<tr><td align='center' colspan='9'>tidak ada data.</td></tr>");
    } else {
      $tot_amount = 0;
      while (!$rs->EOF) {
        $tpl->assignDynamic('row',array(
          'VTRANS_DATE'   => ($is_excel == 't') ? $rs->fields['trans_date'] : $dp->dbtstamp2string($rs->fields['trans_date']),
          'VCOACODE'      => $rs->fields['coacode'],
          'VCOANAME'      => $rs->fields['coaname'],
          'VDOCNUM'       => $rs->fields['kodegl'],
          'VTRANS_TYPE'   => $rs->fields['typename'],
          'VAMOUNT'       => $this->format_money($base,$rs->fields['amount'],false,2),
          'VDESCRIPTION'  => $rs->fields['detailnote'],
          'VSHORT_TXT'    => $rs->fields['description'],
          'VUSER'         => $rs->fields['user_entry'],
        ));
        $tpl->parseConcatDynamic('row');

        $tot_amount += $rs->fields['amount'];
        $rs->moveNext();
      }
    }

    $tot_amount += $tot_bbal;
    $tpl->Assign(array(
      'TITLE'       => $base->getLang("Detail Cash Flow"),
      'VTOT_AMOUNT' => $this->format_money($base,$tot_amount,false,2),
      'VTGL1'       => $tgl1X,
      'VTGL2'       => $tgl2X,
      'VURL'        => str_replace("&is_excel=t", "", $_SERVER["QUERY_STRING"])."&is_excel=t",
    ));

    $this->tpl = $tpl;
  }/*}}}*/

	function sub_report_pendapatan_new($base) /*{{{*/
	{
	  #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		//B: use_db_mirror
                $this->_check_use_db_mirror($base);
                if($this->use_db_mirror == 't') {
                        $db = $base->db; // simpan state $base->db ke variabel sementara
                        $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

                        $base->dbQuery("set statement_timeout=0"); // no timeout
                        $base->dbQuery("set work_mem to '1GB'"); // set work memory
                }
                //E: use_db_mirror

		//if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$is_excel = $this->get_var('mode') == 'is_excel';
		$is_print = $this->get_var('mode') == 'is_print';
		$dp = new DateParse;
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$norm = trim($this->get_var('norm'));
		$pid = intval(preg_replace('/\D/', '', $norm));
		$nama = trim($this->get_var('nama'));
		$noreg = trim($this->get_var('noreg'));
		$ifirm_id = $this->get_var('ifirm_id');
		$act = $this->get_var('act');
		$tipe_sales = $this->get_var('tipe_sales', null, 'txt');

		if ($is_excel)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_pendapatan.xls');
			$tpl = $base->_get_tpl('report_pendapatan_new_prn.html');

			$filename   = $base->kcfg['basedir']."/images/style.css";
			$fd         = fopen ($filename, "r");
			$css        = fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS', $css);
			$this->no_format_money = true;

			$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
			$tpl->assign('XLSHIDE', '');
			$tpl->assign('XLSHIDE_2', '');
		} elseif ($is_print) {
			$tpl = $base->_get_tpl('report_pendapatan_new_prn.html');
		} else {
			$tpl = $base->_get_tpl('report_pendapatan_new.html');
		}

		$this->info_rs($base, $tpl);

		$header_print = $this->temp_kop_surat($base);
    		$header_excel = $this->temp_kop_excel($base);
    		$tpl->assign(array(
    			'header_print' => ($is_print) ? $header_print : '',
			'header_excel' => ($is_excel) ? $header_excel : '',
			'PERIODE' => 'Periode : '.date('d-m-Y',strtotime($tgl1)).' s/d '.date('d-m-Y',strtotime($tgl2)),
    		));

		$sql = "SELECT ifirm_name, ifirm_id FROM insurance_firm UNION ALL SELECT 'UMUM' as ifirm_name , -1 as ifirm_id ORDER BY ifirm_name";
		$rspenjamin = $base->dbQuery($sql);
		$cbpenjamin = $rspenjamin->getMenu2('ifirm_id', $ifirm_id, true, 0, true, 'id="ifirm_id" class="textbox"');

		$rs_tipe_sales = $base->dbQuery("
                SELECT 'Pribadi' AS id, 'Pribadi' AS name
                UNION ALL
                SELECT 'BPJS Kesehatan' AS id, 'BPJS Kesehatan' AS name
                UNION ALL
                SELECT 'Private Insurance' AS id, 'Private Insurance' AS name
                UNION ALL
                SELECT 'Corporate Insurance' AS id, 'Corporate Insurance' AS name
                UNION ALL
		SELECT 'Corporate/Government' AS id, 'Corporate/Government' AS name
		UNION ALL
                SELECT 'Others' AS id, 'Others' AS name");
        	$cb_tipe_sales = $rs_tipe_sales->getMenu2('tipe_sales', $tipe_sales, true, false, 0, 'class="textbox"');

		$tpl->assign(array(
			'TITLE' => $base->getLang('Laporan Pendapatan'),
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'norm' => $norm,
			'nama' => $nama,
			'noreg' => $noreg,
			'CBFIRM' => $cbpenjamin,
			'CB_TIPE_SALES' => $cb_tipe_sales,
		));

		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

		$addSQL = "";

		if ($nama)
			$addSQL .= " AND (CASE WHEN e.pid = 0 THEN e.nama_bebas ELSE g.name_real END) ILIKE '%$nama%'";

		if ($pid)
			$addSQL .= " AND g.pid = $pid";

		if ($noreg)
			$addSQL .= " AND e.no_reg = '{$noreg}'";

		if ($ifirm_id){
			if($ifirm_id == -1){
        			$addSQL .= " AND e.ifirm_id IS NULL";
      			}else{
				$addSQL .= " AND e.ifirm_id = $ifirm_id";
			}
		}
		if($tipe_sales){
			$add_sql_x .= " AND x.sales_type = '$tipe_sales'";
		}

		if($act!='cari') $addSQL = " AND 1=2 ";

		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$sql = "SELECT x.* FROM (SELECT c.gltid AS journal_id, c.gcode AS document_number, to_char(c.trans_date, 'YYYY-MM-DD HH24:MI:SS') AS journal_date, x.item_id AS item_id,
				a.description AS item_name, a.numcount AS qty, y.item_group_name AS item_group_name, d.hdrname AS item_type, y.item_group_name AS service_unit_name,
				z.name_real AS dokter_dpjp, z.title AS title_dpjp, t.name_real AS main_paramedic, t.title AS title_main_paramedic, u.name_real AS dokter_pelaksana, 
				COALESCE(f.ifirm_name,'UMUM') AS guarantor_name, round(b.debet) AS debet, round(b.credit) AS credit,
				e.kode_reg||'#'||e.no_reg AS registration_no, e.kode_reg || '#' || e.no_reg AS reg_induk, p.no_reg AS reg_child, format_rm(e.pid) AS medical_no,
				COALESCE(NULLIF(e.nama_bebas, ''), g.name_real) AS patientname, c.description AS description_header,
				ba.coacode AS chart_of_account_code, ba.coaname AS chart_of_account_name, e.kode_reg AS registration_type, 
				(CASE WHEN e.ifirm_id IS NULL THEN 'Pribadi' WHEN e.ifirm_id = 1000 THEN f.ifirm_name ELSE ft.type_name END) AS guarantor_type,	
				h.name_formal AS service_unit_regis, z.title AS title_dokter, dc.dccname as cost_center, dck.kategori_name as cost_center_cat
				,CASE

				-- Berdasarkan COA
						WHEN e.no_reg IS NULL AND ba.coacode IN ('499010101', '499020101','401060201', '402060201') THEN 'Corporate/Government'
						WHEN e.no_reg IS NULL AND ba.coacode IN ('499010102', '499020102', '499010106', '499020106') THEN 'Corporate Insurance'
						WHEN e.no_reg IS NULL AND ba.coacode IN ('499010103', '499020103') THEN 'Pribadi'
						WHEN e.no_reg IS NULL AND ba.coacode IN ('499010104', '499010105', '499020104', '499020105') THEN 'BPJS Kesehatan'

                       								      -- PRIBADI
                                                                                          WHEN ft.type_name IS NULL AND e.ifirm_id IS NULL
                                                                                          THEN 'Pribadi'

                                                                                        -- BPJS
                                                                                        WHEN ft.type_name = 'BPJS' --AND e.ifirm_id = 1000
                                                                                        THEN 'BPJS Kesehatan'

                                                                                        -- PRIVATE INSURANCE
                                                                                        WHEN ft.type_name = 'Asuransi'
                                                                                                AND (ftpa_if.ifirm_name IS NOT NULL OR ftpa_mi.insurance_name IS NOT NULL)
												--AND (e.coorperate_id IS NULL OR e.coorperate_id = 0)
												AND e.coorperate_id = 2086
                                                                                        THEN 'Private Insurance'

											-- CORPORATE INSURANCE
											WHEN f.fgid IN (3,5,7) AND COALESCE(e.coorperate_id,0) != 2086 
											THEN 'Corporate Insurance'

                                                                                        -- CORPORATE INSURANCE
                                                                                        WHEN ft.type_name = 'Asuransi'
                                                                                                AND (ftpa_if.ifirm_name IS NOT NULL OR ftpa_mi.insurance_name IS NOT NULL)
                                                                                                AND (e.coorperate_id IS NOT NULL AND e.coorperate_id <> 0)
                                                                                        THEN 'Corporate Insurance'

                                                                                        -- CORPORATE / GOVERNMENT
                                                                                        WHEN ft.type_name = 'Perusahaan'
                                                                                              --  AND ftpa_if.ifirm_name IS NULL AND ftpa_mi.insurance_name IS NULL
                                                                                              --  AND (e.coorperate_id IS NOT NULL AND e.coorperate_id <> 0)
                                                                                        THEN 'Corporate/Government'

                        ELSE '-'
                      END AS sales_type
			FROM gl_transdetail b
			LEFT JOIN bill_patient_row a ON b.bprid = a.bprid
			INNER JOIN gl_coa ba ON b.coaid = ba.coaid AND ba.coatid = 4 AND ba.coacode::integer < 501000000
			INNER JOIN gl_trans c ON b.gltid = c.gltid
			LEFT JOIN bill_patient_header d ON a.bphid = d.bphid
			LEFT JOIN regpatient e ON b.regpid = e.regpid
			LEFT JOIN insurance_firm f ON e.ifirm_id = f.ifirm_id
			LEFT JOIN firm_type ft ON f.ftid = ft.ftid
			LEFT JOIN insurance_firm ftpa_if ON (f.insurance_coorporate = ftpa_if.ifirm_id AND f.insurance_coorporate_source = 'insurance_firm')
			LEFT JOIN mst_insurance ftpa_mi ON (f.insurance_coorporate = ftpa_mi.mid AND f.insurance_coorporate_source = 'master_asuransi')
			LEFT JOIN person g ON e.pid = g.pid
			LEFT JOIN department h ON e.current_dept_nr = h.did
			LEFT JOIN dept_cost_center dc ON b.dccid = dc.dccid
      LEFT JOIN dept_cost_center_kategori dck ON dc.dcckid = dck.dcckid
			LEFT JOIN LATERAL (
				SELECT (CASE 
					WHEN a.bphid = 2 THEN (
						SELECT shortname FROM equipment ab WHERE ab.eqid = a.base_id
					)
					WHEN a.bphid IN (3, 48) THEN (
						SELECT tdkcode FROM poly_tdk_list aa WHERE aa.ptiid = a.base_id
					)
					WHEN a.bphid IN (16, 40) THEN (
						SELECT kode_brg FROM mst_barang ac WHERE ac.mbid = a.base_id
					)
					ELSE a.base_id::TEXT
				END) AS item_id
			) x ON TRUE
			LEFT JOIN LATERAL (
				SELECT (CASE 
					WHEN a.bphid = 3 THEN (
						SELECT yb.name_formal FROM patient_tindakan ya, department yb WHERE ya.did = yb.did AND ya.ptid = a.bill_id AND ya.tgl_tindakan::date BETWEEN '$tgl1'::date AND '$tgl2'::date
					)
					WHEN a.bphid IN (16, 40) THEN (
						SELECT ya.kel_brg FROM mst_barang ya WHERE ya.mbid = a.base_id
					)
					ELSE d.hdrname
				END) AS item_group_name
			) y ON TRUE
			LEFT JOIN LATERAL (
				SELECT za.name_real, zb.title
				FROM person za
				LEFT JOIN tenaga_medis zb ON za.tmid = zb.tmid
				WHERE za.pid = e.doctor_id
			) z ON TRUE
			LEFT JOIN LATERAL (
				SELECT ta.name_real, tb.title
				FROM person ta
				LEFT JOIN tenaga_medis tb ON ta.tmid = tb.tmid
				WHERE ta.pid = (CASE
						WHEN a.bphid = 4 THEN (
							SELECT taa.create_id FROM laboratory_order_chem_detail taa WHERE taa.lodid = a.bill_id AND taa.create_time::date BETWEEN '$tgl1'::date AND '$tgl2'::date
						)
						WHEN a.bphid = 5 THEN (
							SELECT taa.create_id FROM radiologi_order taa WHERE taa.roid = a.bill_id AND taa.tgl_order::date BETWEEN '$tgl1'::date AND '$tgl2'::date
						)
						WHEN a.bphid = 16 THEN (
							SELECT tac.create_id FROM transaksi_d taa
							INNER JOIN transaksi tab ON tab.kode_trans = taa.kode_trans
							LEFT JOIN transaksi_daily tac ON tac.kode_trans = tab.kode_trans_daily
							WHERE taa.kode_trans_d = a.bill_id
							AND tab.tanggal::date BETWEEN '$tgl1'::date AND '$tgl2'::date
						)
						ELSE a.create_id
					END)
			) t ON TRUE
			LEFT JOIN LATERAL (
				SELECT ua.name_real, ub.ttname
				FROM person ua
				LEFT JOIN tariff_type ub ON ua.ttid = ub.ttid
				WHERE ua.pid = (CASE
						WHEN a.bphid = 4 THEN (
							SELECT uab.doctor_id FROM laboratory_order_chem_detail uaa, laboratory_order_chem uab WHERE uaa.locid = uab.locid AND uaa.lodid = a.bill_id AND uaa.create_time::date BETWEEN '$tgl1'::date AND '$tgl2'::date
						)
						WHEN a.bphid = 5 THEN (
							SELECT uaa.tester_id FROM radiologi_order uaa WHERE uaa.roid = a.bill_id AND uaa.tgl_order::date BETWEEN '$tgl1'::date AND '$tgl2'::date
						)
						ELSE a.create_id
					END)
			) u ON TRUE		
			LEFT JOIN LATERAL (
				SELECT
                    			ARRAY_TO_STRING(
                        			ARRAY_AGG(pa.kode_reg || '#' || pa.no_reg),
                        			', '
                    			) AS no_reg
                		FROM
                    			regpatient pa
                		WHERE
                    			pa.regpid IN (
                        			SELECT mc.child_regpid
                        			FROM mom_child mc
                        			WHERE mc.regpid = a.regpid

                        			UNION

                        			SELECT bpr.from_regpid
                        			FROM bill_patient_row bpr
                        			WHERE bpr.regpid = a.regpid
					)
					AND pa.reg_date::date BETWEEN '$tgl1'::date AND '$tgl2'::date	
			) p ON TRUE
			WHERE b.is_posted IS TRUE AND c.trans_date::date BETWEEN '$tgl1'::date AND '$tgl2'::date AND c.gttid NOT IN (1,5,51,62,63) $addSQL
			UNION ALL
			 SELECT a.gltid AS journal_id, a.gcode AS document_number, to_char(a.trans_date, 'YYYY-MM-DD HH24:MI:SS') AS journal_date, '' AS item_id,
                                a.description AS item_name, null AS qty, '' AS item_group_name, '' AS item_type, '' AS service_unit_name,
                                '' AS dokter_dpjp, '' AS title_dpjp, '' AS main_paramedic, '' AS title_main_paramedic, '' AS dokter_pelaksana,
                                '' AS guarantor_name, round(b.debet) AS debet, round(b.credit) AS credit,
                                '' AS registration_no, '' AS reg_induk, '' AS reg_child, '' AS medical_no,
                                '' AS patientname, '' AS description_header,
                                c.coacode AS chart_of_account_code, c.coaname AS chart_of_account_name, '' AS registration_type,
                                '' AS guarantor_type,
				'' AS service_unit_regis, '' AS title_dokter, dc.dccname as cost_center, dck.kategori_name as cost_center_cat
				,CASE 
					WHEN c.coacode IN ('499010101', '499020101','401060201', '402060201') THEN 'Corporate/Government'
                                        WHEN c.coacode IN ('499010102', '499020102', '499010106', '499020106') THEN 'Corporate Insurance'
                                        WHEN c.coacode IN ('499010103', '499020103') THEN 'Pribadi'
					WHEN c.coacode IN ('499010104', '499010105', '499020104', '499020105') THEN 'BPJS Kesehatan'
                                	ELSE 'Others' END as sales_type
                        FROM gl_trans a
                        INNER JOIN gl_transdetail b ON a.gltid = b.gltid
                        INNER JOIN gl_coa c ON b.coaid = c.coaid
                        LEFT JOIN dept_cost_center dc ON b.dccid = dc.dccid
                        LEFT JOIN dept_cost_center_kategori dck ON dc.dcckid = dck.dcckid
                        WHERE c.coatid=4 AND c.coacode < '500000000' AND a.gttid IN (1,5,51,62,63) AND a.is_posted is true
                        AND a.trans_date::date BETWEEN '$tgl1'::date AND '$tgl2'::date) as x			
			WHERE 1=1 $add_sql_x
			ORDER BY x.journal_id";	


		if ($is_excel || $is_print) {
			$rs = $base->dbQuery($sql);
		} else {
			$rss = $base->db->Execute($sql);
			$count_row = $rss->RecordCount();

			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l = "";
			$links = $p->getlinks("all","on");

			if($count_row > $base->kcfg['maxnum'])
			{
				for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
		}

		$sql_no_order = preg_replace('/ORDER BY.*$/i', '', $sql);

		$rs_all = $base->dbQuery("SELECT SUM(xxx.debet) AS debet, SUM(xxx.credit) AS credit FROM ($sql_no_order) xxx");

		//$rs_all = $base->dbQuery("SELECT SUM(xxx.debet) AS debet, SUM(xxx.credit) AS credit FROM ($sql) xxx");

		$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

		$tpl->defineDynamicBlock('row');

		if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="32">Data Tidak Ditemukan</td></tr>');

		$no = 1;
		$subtot_debet = $subtot_credit = 0;
		while(!$rs->EOF)
		{
			$subtot_debet += $rs->fields['debet'];
			$subtot_credit += $rs->fields['credit'];
			$tpl->assignDynamic('row', $rs->fields);
			$tpl->assignDynamic('row', array(
				'debet' => $this->format_money($base, $rs->fields['debet']),
				'credit' => $this->format_money($base, $rs->fields['credit']),
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$tpl->assign(array(
			'subtot_debet' => $this->format_money($base, $subtot_debet),
			'subtot_credit' => $this->format_money($base, $subtot_credit),
			'credit_debet' => $this->format_money($base, ($subtot_credit - $subtot_debet)),
			'alltot_debet' => $this->format_money($base, $rs_all->fields['debet']),
			'alltot_credit' => $this->format_money($base, $rs_all->fields['credit']),
			'alltot_credit_debet' => $this->format_money($base, ($rs_all->fields['credit'] - $rs_all->fields['debet'])),
		));

		if($this->use_db_mirror == 't') {
			$base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
			$base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
			$base->db = $db; // kembalikan variabel $base->db ke state awal
		}

		$this->tpl = $tpl;
	} /*}}}*/

  
function cariLabaTahunIni($base,$std_type,$gpend,$mymonth='')/*{{{*/
  {
    //cari gpid periode yg dicari
    $sql = "
    SELECT a.gpid
    FROM gl_period a
    WHERE
      DATE('$gpend') BETWEEN
      a.gpbegin AND a.gpend
    ORDER BY a.gpbegin DESC
      ";
    $gpid = $base->dbGetOne($sql);

    $is_excel = $this->get_var('is_excel');

    //penentuan kolom apa yang akan diambil sebagai nilai open bal dan closing balance
    $month_amount = $mymonth;
    //echo 'month_amount ='. $month_amount.'<br>';
    $col_closing = 'a.closingbal';
    $col_opening = 'a.openingbal';
    if ( $month_amount == '')
    {
      $month_amount = 12;
    }

    if ( $month_amount != '')
    {
      $col_closing = 'a.openingbal + a.amount'.$month_amount;
      $col_opening = "a.openingbal";
      for ($i = 1; $i < $month_amount; $i++){
        $col_closing .= " + a.amount".$i;
        $col_opening .= " + a.amount".$i;
      }
    }


    //special
    if ($std_type == 3)
    {
      $sqladd1 = "( (b.period_reset='t' AND c.gpend>=DATE('{$gpend}') ) OR ";
      $sqladd2 = ")";
      //exclude Income summary from calc
      $sql = "SELECT coaid FROM gl_coa
			        WHERE default_account='".$this->_sql_income_summary."'";
      $coaid_income = $base->db->GetOne($sql);
      if ($coaid_income != '')
      {
        $sqladd2 = ") AND a.coaid <> $coaid_income ";
      }
    }
    $sql = "SELECT a.*,
						  b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,
							format_coa(b.coacode,b.coaname) AS mycoa,b.default_account,
							f.coatype
						FROM gl_summary a, gl_coa b, gl_period c, gl_coatype f
						WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND b.coatid=f.coatid AND
						$sqladd1 (f.std_type=$std_type) $sqladd2 AND
						  c.gpend=(
						    SELECT MAX(d.gpend) 
						    FROM gl_summary e,gl_period d 
						    WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND 
									d.gpend<=DATE('{$gpend}')) 
						ORDER BY b.coatid,b.coacode,b.level";
						//echo "TESTAH: <br>\r\n$sql\r\n<br>";
						$rs = $base->dbQuery($sql);
						if ($rs === FALSE)
						{
						  $tpl= $base->get_message_page('accounting_report: Exception '.$base->db->errorMsg());
						  return false;
						}

						$sql = "SELECT * FROM gl_coatype WHERE std_type=$std_type";
						$rt = $base->dbQuery($sql);


						$no = 0;
						$amo = 0;
						$pl = 0;

					$debit_pl = 0;
						$$credit_plcredit_pl = 0;
						while (!$rs->EOF)
						{
						  //echo "TESTAH: {$rs->fields['mycoa']} {$rs->fields['closingbal']}<br>\r\n";
						  //if already presents
						  if ($rs->fields['default_account'] == $this->_sql_ret_earning_code)
						  {
						    if ($rs->fields['default_debet'] == 't')
						    {
						      //$pl -= $rs->fields['closingbal'];
						      //$amo -= $rs->fields['closingbal'];
						    }
						    else
						    {
						      //$pl += $rs->fields['closingbal'];
						      //$amo += $rs->fields['closingbal'];
						    }
						    $rs->moveNext();
						    continue;
						  }

						  //default, yearly
						  $closingbal = $rs->fields['closingbal'];
						  $openingbal = $rs->fields['openingbal'];
						  if (($mymonth != '') && ($rs->fields['gpid'] == $gpid))
						  {
						    $closingbal = 0;
						    $openingbal = 0;
						    for ($n=0; $n < $mymonth; $n++)
						    {
						      if ($n==0){
						      
						        $closingbal = $rs->fields['openingbal'];
						      }
						      else
						      {
						        $closingbal += $rs->fields['amount'.$n];
						      }
						    }

						    $openingbal = $closingbal;
						    $closingbal += $rs->fields['amount'.$n];

						  }

						  if ($rs->fields['gpid'] != $gpid)
						  {
						    $openingbal = $closingbal;
						  }

						  if (($std_type == 3) && ($rs->fields['period_reset']=='t'))
						  {
						    //echo " THIS {$pl} -= {$rs->fields['closingbal']}<br>\n";
						    if ($rs->fields['default_debet'] == 't')
						    {
						      $pl -= $closingbal;
						      $amo -= $closingbal;
									$debit_pl -= $closingbal;
						    }
						    else
						    {
						      $pl += $closingbal;
						      $amo += $closingbal;
									$credit_pl += $closingbal;
						    }
						    $rs->moveNext();
						    continue;
						  }
						  $no++;

						  //special untuk acc. akumulasi penyusutan, asset tapi default credet
						  $a1=$a2='';
						  if (($std_type == 1) && ($rs->fields['default_debet']=='f'))
						  {
						    $amo -= $closingbal;
						    $a1 = "-"; # $a2=")";
						  }
						  else
						  {
						    $amo += $closingbal;
						  }
						  
						  $rs->moveNext();
						}

						//$base->db->debug = true;

						if ($std_type == 3) //special
						{
						  //MENCARI LABA DITAHAN (RE):
						  //Bila di periode thn report sudah ada acc. laba ditahan, maka
						  // RE=laba ditahan thn report
						  //Bila belum ada maka
						  // cari laba ditahan terkini periode sebelum periode report +
						  // sum() dari laba berjalan  pd periode sesuai periode laba ditahan
						  // sampai periode SEBELUM periode report

						  //REVISI PAU 2009:
						  //REVISI INI BERLAKU JIKA KITA TIDAK MEMBUAT JURNAL
						  //OTOMATIC P/L KE LABA DITAHAN
						  //jumlahkan saja semua acc. laba ditahan di gl_summary plus p/l
						  //ini karena gl_summary tidak mengambil closingbal=opening bal
						  //tahun berikutnya

					

						  //echo "TESTAH: PLHERE:$pl RET: $ret<br>\r\n";
						  	
						 	return array(
										'pl' => $pl,
										'debit' => $debit_pl,
										'credit' => $credit_pl
							);
						  if ($rs === FALSE)
						  {
						    die("BAL_SHEET: " . $base->db->errorMsg());
						  }
						  $this->_total_equity = $amo;

						} //std_type == 3
						return true;
  }/*}}}*/

  function sub_report_trial_balance_new_format($base, $is_excel=false, $from_cf_report = false)/*{{{*/
  {
	  set_time_limit(0);
	  $sql = "set statement_timeout=0";
	  $base->dbquery($sql);

	  //B: use_db_mirror
	  $this->_check_use_db_mirror($base);
	  if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
	  $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

	  $base->dbQuery("set statement_timeout=0"); // no timeout
	  $base->dbQuery("set work_mem to '1GB'"); // set work memory
	  }
	  //E: use_db_mirror

	//if($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    //luki: auto balance ajalah
    loadclass('modules.accounting');
    $app = new Accounting($base,'_dummy');
    $app->sub_balance_ledger_tb($base,false,true);

    $tpl = $base->_get_tpl('accrep_trial_balance_printable_new_format.html');
		$this->_infors($base, $tpl);
    $tpl->defineDynamicBlock(array('row'));
    //$tpl = $base->_get_tpl('accrep_trial_balance.html');
    $this->_fill_static_report($base,$tpl);
    $ryear = $this->get_var('ryear',date('Y'));
    $rmonth = $this->get_var('rmonth',date('m'));
    $tbtype = $this->get_var('tbtype');
    $tbreverse = $this->get_var('tbreverse');
    $show_all_coa = $this->get_var('all_coa');
		$is_excel = $this->get_var('is_excel');

    if ($is_excel)
    {
      $this->no_format_money = true;
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename="trial_balance_'.$ryear.'-'.$rmonth.'.xls"');
    }

    //STATIC PARAM
    $num_digit_group = 3;

    $tpl->Assign(array(
		  'VTHN'   => $ryear,
			'VBLN'  => $rmonth,
			'SID'      => MYSID,
			'VCURR'      => '',
    ));

    // untuk bulan koreksi
    if($rmonth>12)
    	$rmonth_period = 12;
    else
    	$rmonth_period = $rmonth;

    $sql = "
    SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
    FROM gl_period a
    WHERE 
      --DATE('$ryear-$rmonth-1') BETWEEN       
      DATE('$ryear-$rmonth_period-1') BETWEEN 
      a.gpbegin AND a.gpend
    ORDER BY a.gpbegin DESC
      ";
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      //todo: what to do ?
      $tpl->Assign('row','');
      $this->tpl = $tpl;return;
    }

    $tpl->Assign(array(
			'VAP'		=> date('M Y', strtotime("{$ryear}-{$rmonth}")),
    	'PDF_URL'   => "?mod=accounting_report&cmd=report_trial_balance_pdf&ryear=$ryear&rmonth=$rmonth&tbtype=$tbtype&all_coa=$show_all_coa&" . MYSID,
    	'CSV_URL'   => "?mod=accounting_report&cmd=report_trial_balance_csv&ryear=$ryear&rmonth=$rmonth&tbtype=$tbtype&all_coa=$show_all_coa&" . MYSID,
    ));

    $mymonth = intval($rmonth) - intval($rs->fields['month_begin']) + 1;
    if ($mymonth < 1)
    {
      $mymonth = 12 - intval($rs->fields['month_begin']) + intval($rmonth);
    }
    $curgpid = $rs->fields['gpid'];
    //real sql

		$detail_opening_balance = $base->dbQuery("SELECT SUM(amount1_credit+amount2_credit+amount3_credit+amount4_credit+amount5_credit+amount6_credit+amount7_credit+amount8_credit+amount9_credit+amount10_credit+amount11_credit+amount12_credit+amount13_credit+amount14_credit+amount15_credit) as credit, SUM(amount1_debet+amount2_debet+amount3_debet+amount4_debet+amount5_debet+amount6_debet+amount7_debet+amount8_debet+amount9_debet+amount10_debet+amount11_debet+amount12_debet+amount13_debet+amount14_debet+amount15_debet) as debet, SUM(amount1_credit+amount2_credit+amount3_credit+amount4_credit+amount5_credit+amount6_credit+amount7_credit+amount8_credit+amount9_credit+amount10_credit+amount11_credit+amount12_credit+amount13_credit+amount14_credit+amount15_credit) as credit_closing, SUM(amount1_debet+amount2_debet+amount3_debet+amount4_debet+amount5_debet+amount6_debet+amount7_debet+amount8_debet+amount9_debet+amount10_debet+amount11_debet+amount12_debet+amount13_debet+amount14_debet+amount15_debet) as debet_closing, a.coaid
FROM gl_summary a 
WHERE a.gpid < $curgpid
GROUP BY a.coaid");
		while(!$detail_opening_balance->EOF) {
			$opening_balance[$detail_opening_balance->fields['coaid']] = array(
				'credit' => $detail_opening_balance->fields['credit'],
				'debet' => $detail_opening_balance->fields['debet']
			);

			$closing_balance[$detail_opening_balance->fields['coaid']] = array(
            			'credit' => $detail_opening_balance->fields['credit_closing'],
		            	'debet' => $detail_opening_balance->fields['debet_closing']
      			);

			$detail_opening_balance->moveNext();
		}


    if ($tbtype == '')
    {
      if ( $show_all_coa == 'yes' )
      {
				$sql = "
        SELECT a.*,
          b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
        FROM gl_summary a, gl_coa b, gl_period c
        WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
          c.gpend=(
            SELECT MAX(d.gpend) 
            FROM gl_summary e,gl_period d 
            WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) AND b.coacode <> '901010101'
      
      UNION ALL
      SELECT NULL as gsid, a.coaid as coaid, (SELECT MAX(gpid) FROM gl_summary) as gpid, NULL as openingbal, NULL as amount1, NULL as amount2, NULL as amount3, NULL as amount4, NULL as amount5, NULL as amount6, NULL as amount7, NULL as amount8, NULL as amount9, NULL as amount10, NULL as amount11, NULL as amount12, NULL as closingbal, NULL as amount1_debet, NULL as amount1_credit, NULL as amount2_debet, NULL as amount2_credit, NULL as amount3_debet, NULL as amount3_credit, NULL as amount4_debet, NULL as amount4_credit, NULL as amount5_debet, NULL as amount5_credit, NULL as amount6_debet, NULL as amount6_credit, NULL as amount7_debet, NULL as amount7_credit, NULL as amount8_debet, NULL as amount8_credit, NULL as amount9_debet,
      NULL as amount9_credit, NULL as amount10_debet, NULL as amount10_credit, NULL as amount11_debet, NULL as amount11_credit, NULL as amount12_debet, NULL as amount12_credit,
      NULL as amount13, NULL as amount14, NULL as amount15, NULL as amount13_debet, NULL as amount13_credit, NULL as amount14_debet,
      NULL as amount14_credit, NULL as amount15_debet, NULL as amount15_credit, a.coatid as coatid, a.coacode as coacode,a.coaname as coaname,a.default_debet as default_debet, a.period_reset as period_reset,a.default_account as default_account
      FROM gl_coa a
     WHERE default_account = 'RETAINEDEARNING_ACCT'

      UNION ALL      SELECT NULL as gsid, a.coaid as coaid, (SELECT MAX(gpid) FROM gl_summary) as gpid, NULL as openingbal, NULL as amount1, NULL as amount2, NULL as amount3, NULL as amount4, NULL as amount5, NULL as amount6, NULL as amount7, NULL as amount8, NULL as amount9, NULL as amount10, NULL as amount11, NULL as amount12, NULL as closingbal, NULL as amount1_debet, NULL as amount1_credit, NULL as amount2_debet, NULL as amount2_credit, NULL as amount3_debet, NULL as amount3_credit, NULL as amount4_debet, NULL as amount4_credit, NULL as amount5_debet, NULL as amount5_credit, NULL as amount6_debet, NULL as amount6_credit, NULL as amount7_debet, NULL as amount7_credit, NULL as amount8_debet, NULL as amount8_credit, NULL as amount9_debet,      NULL as amount9_credit, NULL as amount10_debet, NULL as amount10_credit, NULL as amount11_debet, NULL as amount11_credit, NULL as amount12_debet, NULL as amount12_credit,
      NULL as amount13, NULL as amount14, NULL as amount15, NULL as amount13_debet, NULL as amount13_credit, NULL as amount14_debet,      NULL as amount14_credit, NULL as amount15_debet, NULL as amount15_credit, a.coatid as coatid, a.coacode as coacode,a.coaname as coaname,a.default_debet as default_debet, a.period_reset as period_reset,a.default_account as default_account
      FROM gl_coa a
     WHERE default_account = 'INCOMESUMMARY_ACCT'

     ORDER BY coacode";
      }
      else
      {
        $sql = "
        SELECT a.*,
          b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
        FROM gl_summary a, gl_coa b, gl_period c
        WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
          c.gpend=(
            SELECT MAX(d.gpend) 
            FROM gl_summary e,gl_period d 
            WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) AND b.coacode <> '901010101'
			
			UNION ALL
			SELECT NULL as gsid, a.coaid as coaid, (SELECT MAX(gpid) FROM gl_summary) as gpid, NULL as openingbal, NULL as amount1, NULL as amount2, NULL as amount3, NULL as amount4, NULL as amount5, NULL as amount6, NULL as amount7, NULL as amount8, NULL as amount9, NULL as amount10, NULL as amount11, NULL as amount12, NULL as closingbal, NULL as amount1_debet, NULL as amount1_credit, NULL as amount2_debet, NULL as amount2_credit, NULL as amount3_debet, NULL as amount3_credit, NULL as amount4_debet, NULL as amount4_credit, NULL as amount5_debet, NULL as amount5_credit, NULL as amount6_debet, NULL as amount6_credit, NULL as amount7_debet, NULL as amount7_credit, NULL as amount8_debet, NULL as amount8_credit, NULL as amount9_debet,
			NULL as amount9_credit, NULL as amount10_debet, NULL as amount10_credit, NULL as amount11_debet, NULL as amount11_credit, NULL as amount12_debet, NULL as amount12_credit,
			NULL as amount13, NULL as amount14, NULL as amount15, NULL as amount13_debet, NULL as amount13_credit, NULL as amount14_debet,
			NULL as amount14_credit, NULL as amount15_debet, NULL as amount15_credit, a.coatid as coatid, a.coacode as coacode,a.coaname as coaname,a.default_debet as default_debet, a.period_reset as period_reset,a.default_account as default_account
			FROM gl_coa a
		 WHERE default_account = 'RETAINEDEARNING_ACCT'

			UNION ALL      SELECT NULL as gsid, a.coaid as coaid, (SELECT MAX(gpid) FROM gl_summary) as gpid, NULL as openingbal, NULL as amount1, NULL as amount2, NULL as amount3, NULL as amount4, NULL as amount5, NULL as amount6, NULL as amount7, NULL as amount8, NULL as amount9, NULL as amount10, NULL as amount11, NULL as amount12, NULL as closingbal, NULL as amount1_debet, NULL as amount1_credit, NULL as amount2_debet, NULL as amount2_credit, NULL as amount3_debet, NULL as amount3_credit, NULL as amount4_debet, NULL as amount4_credit, NULL as amount5_debet, NULL as amount5_credit, NULL as amount6_debet, NULL as amount6_credit, NULL as amount7_debet, NULL as amount7_credit, NULL as amount8_debet, NULL as amount8_credit, NULL as amount9_debet,      NULL as amount9_credit, NULL as amount10_debet, NULL as amount10_credit, NULL as amount11_debet, NULL as amount11_credit, NULL as amount12_debet, NULL as amount12_credit,
      NULL as amount13, NULL as amount14, NULL as amount15, NULL as amount13_debet, NULL as amount13_credit, NULL as amount14_debet,      NULL as amount14_credit, NULL as amount15_debet, NULL as amount15_credit, a.coatid as coatid, a.coacode as coacode,a.coaname as coaname,a.default_debet as default_debet, a.period_reset as period_reset,a.default_account as default_account
      FROM gl_coa a
     WHERE default_account = 'INCOMESUMMARY_ACCT'

		 ORDER BY coacode


			";
      }
    }
    elseif ($tbtype == 'group')
    {
      	if ( $show_all_coa == 'yes' )
      	{
      		$sql = "SELECT a.*, b.coatid, b.coacode, b.coaname, b.default_debet, b.period_reset, b.default_account
					FROM gl_coa b
					LEFT JOIN (
						SELECT a.*
						FROM gl_summary a, gl_coa b, gl_period c
						WHERE b.coaid = a.coaid AND c.gpid = a.gpid
							AND c.gpend = (SELECT MAX(d.gpend)
								FROM gl_summary e, gl_period d
								WHERE d.gpid = e.gpid AND e.coaid = a.coaid AND d.gpend <= DATE('{$rs->fields['gpend']}'))
						) a ON b.coaid = a.coaid
					WHERE (CASE WHEN b.coatid = 3 THEN b.coacode NOT IN ('33000000', '34000000') ELSE 1 = 1 END)
					ORDER BY b.coacode";
      	}
      	else
      	{
      		$sql = "
		    SELECT a.*,
		      b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
		    FROM gl_summary a, gl_coa b, gl_period c
		    WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
		      c.gpend=(
		        SELECT MAX(d.gpend) 
		        FROM gl_summary e,gl_period d 
		        WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) 
		    ORDER BY b.coacode";
      	}
    }

		$mygpend = $rs->fields['gpend'];

    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
      $tpl->assign('row','');
      $this->tpl = $tpl;return;
    }
    $i = 0;
    $totdeb = $totcre = $totdebg = $totcreg = $bbg = $ebg = $bbg_kre = $bbg_deb = 0;
    $old_coagroup = '';
		$gpend_min2_find = $base->dbQuery("SELECT gpbegin, gpend FROM gl_period WHERE gpend < DATE('{$mygpend}') ORDER BY gpend DESC LIMIT 1");
		$gpend_min2 = $gpend_min2_find->fields['gpend'];
		$gpbegin_min2 = $gpend_min2_find->fields['gpbegin'];
		$gpend_min2_first_month = date('Y-m-01', strtotime($gpend_min2));
		
		$find_laba_until_debit = $find_laba_until_credit = array();
		for($i = 1; $i <= $mymonth; $i++) {
				$find_laba_until_debit[] = "a.amount{$i}_debet";
				$find_laba_until_credit[] = "a.amount{$i}_credit";
		}

		$find_laba_until_debit = implode(" + ", $find_laba_until_debit);
		$find_laba_until_credit = implode(" + ", $find_laba_until_credit);

		//cari seluruh p/l sampai periode SEBELUM periode report
              $sql = "SELECT SUM(a.closingbal) AS tot, SUM(a.amount{$mymonth}_debet) as tot_month_debet, SUM(a.amount{$mymonth}_credit) as tot_month_credit, SUM($find_laba_until_debit) as tot_debit, SUM($find_laba_until_credit) as tot_credit, SUM(a.amount1_debet + a.amount2_debet + a.amount3_debet + a.amount4_debet + a.amount5_debet + a.amount6_debet + a.amount7_debet + a.amount8_debet + a.amount9_debet + a.amount10_debet + a.amount11_debet + a.amount12_debet + a.amount13_debet + a.amount14_debet + a.amount15_debet) as tot_debit_all, SUM(a.amount1_credit + a.amount2_credit + a.amount3_credit + a.amount4_credit + a.amount5_credit + a.amount6_credit + a.amount7_credit + a.amount8_credit + a.amount9_credit + a.amount10_credit + a.amount11_credit + a.amount12_credit + a.amount13_credit + a.amount14_credit + a.amount15_credit) as tot_credit_all, b.coatid,
											(CASE WHEN c.gpend > '$gpend_min2' AND c.gpend <= '$mygpend' THEN 'this_year' ELSE 'past_year' END) as tipe, SUM($find_laba_until_debit) as tot_debit_tothismonth, SUM($find_laba_until_credit) as tot_credit_tothismonth
                FROM gl_summary a,gl_coa b ,gl_period c
                WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND
                ((c.gpend < '$gpend_min2') OR (c.gpend > '$gpend_min2' AND c.gpend <= '$mygpend')) AND
                b.period_reset='t'
                GROUP BY b.coatid, tipe";
              $ru = $base->dbQuery($sql);
              $rets = array();
							$rets_this_year = array();
              while (!$ru->EOF)
              {
								if($ru->fields['tipe'] == 'past_year') {
                							$rets[$ru->fields['coatid']] += $ru->fields['tot'];
									$rets_this_year_debit_py[$ru->fields['coatid']] += $ru->fields['tot_debit'];
									$rets_this_year_kredit_py[$ru->fields['coatid']] += $ru->fields['tot_credit'];
									$rets_this_year_debit_all[$ru->fields['coatid']] += $ru->fields['tot_debit_all'];
									$rets_this_year_kredit_all[$ru->fields['coatid']] += $ru->fields['tot_credit_all'];
                } else {
									$rets_this_year[$ru->fields['coatid']] += $ru->fields['tot'];
									$rets_this_year_debit[$ru->fields['coatid']] += $ru->fields['tot_debit_tothismonth'];
									$rets_this_year_kredit[$ru->fields['coatid']] += $ru->fields['tot_credit_tothismonth'];
									$rets_this_month_debit[$ru->fields['coatid']] += $ru->fields['tot_month_debet'];
									$rets_this_month_kredit[$ru->fields['coatid']] += $ru->fields['tot_month_credit'];
									$rets_this_month_debit_py[$ru->fields['coatid']] += $ru->fields['tot_debit_all'];
                  $rets_this_month_kredit_py[$ru->fields['coatid']] += $ru->fields['tot_credit_all'];
								}
								$ru->moveNext();
	      }
	      $laba_tahun_lalu += $rets[4] - $rets[5] - $rets[6] + $rets[3];//bisi aya nu jurnal laba_ditahan misal akibat migration
	      $laba_tahun_lalu_debit = 0;
	      $laba_tahun_lalu_kredit = 0;
							$this_year_laba_mutation = $rets[4] - $rets[5] - $rets[6];

							$mutasi_laba_debit = $rets_this_year_debit[4] + $rets_this_year_debit[5] + $rets_this_year_debit[6];
							$mutasi_laba_kredit = $rets_this_year_kredit[4] + $rets_this_year_kredit[5] + $rets_this_year_kredit[6];

							$mutasi_month_debit = $rets_this_month_debit[4] + $rets_this_month_debit[5] + $rets_this_month_debit[6];
$mutasi_month_kredit = $rets_this_month_kredit[4] + $rets_this_month_kredit[5] + $rets_this_month_kredit[6];


$mutasi_laba_debit_py = $rets_this_year_debit_py[4] + $rets_this_year_debit_py[5] + $rets_this_year_debit_py[6];
              $mutasi_laba_kredit_py = $rets_this_year_kredit_py[4] + $rets_this_year_kredit_py[5] + $rets_this_year_kredit_py[6];

              $mutasi_month_debit_py = $rets_this_month_debit_py[4] + $rets_this_month_debit_py[5] + $rets_this_month_debit_py[6];
$mutasi_laba_kredit_py = $rets_this_month_kredit_py[4] + $rets_this_month_kredit_py[5] + $rets_this_month_kredit_py[6];

					$laba_tahun_ini_find = $this->cariLabaTahunIni($base, 3, $gpend_min2, 15);
	      $laba_tahun_ini_closing_find = $this->cariLabaTahunIni($base, 3, $mygpend, $mymonth);
					$laba_tahun_ini = $laba_tahun_ini_find['pl']; //$this->cariLabaTahunIni($base, 3, $gpend_min2, 12);
					$laba_tahun_ini_closing = $laba_tahun_ini_closing_find['pl']; //$this->cariLabaTahunIni($base, 3, $mygpend, $mymonth); 



    while (!$rs->EOF)
    {


      //print subtotal
      $coagroup = substr($rs->fields['coacode'],0,$num_digit_group);
      if (($i > 0) && ($old_coagroup <> $coagroup))
      {
        //get coadetail
        $sql = "SELECT coacode,coaname FROM gl_coa WHERE coacode='{$old_coagroup}000000'";
        $rsd = $base->dbquery($sql);
        $coacode = $rsd->fields['coacode'];
        $coaname = $rsd->fields['coaname'];
        if ($rsd->EOF)
        {
          $coacode = $old_coagroup.'000000';
          $coaname = '';
        }

        /* ebg, bbg sudah di jml sesuai default_debetnya ...*/
				if($_SESSION['userdata']->pid == 1) {
        $tpl->assignDynamic('row', array(
          'VNO'   => '',
          'VCOA'  => $coacode,
          'VDESC' => '&nbsp;&nbsp;<B>SUBTOTAL '.$coaname.'</b>',
          'SNORM' => '',
          'BBAL'  => ($is_excel) ? number_format(abs($bbg), 0, ',', '') : $this->format_money($base,abs($bbg),false,0),
          'EB'    => ($is_excel) ? number_format(abs($ebg), 0, ',', '') : $this->format_money($base,abs($ebg),false,0),
          'KRE'   => ($is_excel) ? number_format(abs($sub_cre), 0, ',', '') : $this->format_money($base,abs($sub_cre),false,0),
          'DEB'   => ($is_excel) ? number_format(abs($sub_deb), 0, ',', '') : $this->format_money($base,abs($sub_deb),false,0),
          'BBAL_DEBIT_FIRST_YEAR' => ($is_excel) ? number_format(abs($sub_bb_deb), 0, ',', '') : $this->format_money($base,abs($sub_bb_deb),false,0),
          'BBAL_KREDIT_FIRST_YEAR' => ($is_excel) ? number_format(abs($sub_bb_kre), 0, ',', '') : $this->format_money($base,abs($sub_bb_kre),false,0),
          'DEB_TO_THISMONTH' => ($is_excel) ? number_format(abs($sub_deb_to_thismonth), 0, ',', '') : $this->format_money($base,abs($sub_deb_to_thismonth),false,0),
          'KRE_TO_THISMONTH' => ($is_excel) ? number_format(abs($sub_kre_to_thismonth), 0, ',', '') : $this->format_money($base,abs($sub_kre_to_thismonth),false,0),
          'DEB_TO_END' => ($is_excel) ? number_format(abs($sub_deb_closing), 0, ',', '') : $this->format_money($base,abs($sub_deb_closing),false,0),
          'KRE_TO_END' => ($is_excel) ? number_format(abs($sub_kre_closing), 0, ',', '') : $this->format_money($base,abs($sub_kre_closing),false,0),
        ));
        $sub_bb_deb = $sub_bb_kre = $sub_deb_to_thismonth = $sub_kre_to_thismonth = $sub_deb_closing = $sub_kre_closing = $sub_deb = $sub_cre = 0;
        $tpl->parseConcatDynamic('row');
        }	
        if ($from_cf_report)
        {
          $this->arr_result[$coacode]['coaname'] = $coaname;
          $this->arr_result[$coacode]['bbg'] = $bbg;
          $this->arr_result[$coacode]['ebg'] = $ebg;
          $this->arr_result[$coacode]['totcreg'] = $totcreg;
          $this->arr_result[$coacode]['totdebg'] = $totdebg;
        }

        $old_coagroup = $coagroup;
        $totdebg = $totcreg = $bbg = $ebg = 0;
      }
      elseif ($old_coagroup=='')
      {
        $coagroup = substr($rs->fields['coacode'],0,$num_digit_group);
        $old_coagroup = $coagroup;
				//echo $old_coagroup."<br>";
      }

      //print_r($rs->fields);echo "<br>\r\n";
      $bb = $this->calc_opening_bal($base,1,$rs,$curgpid);
      if ($curgpid != $rs->fields['gpid']) //prev acc.period values ...
      {
        if ($rs->fields['period_reset'] == 'f')
        {
          $eb = $bb;
					$is_reset = 0;
        }
        else if ( $show_all_coa == 'yes' ) # munculkan semua coa walaupun blm pernah ada transaksi
        {
          $eb = 0;
          $bb = 0;
					$is_reset = 0;
        }
        else
        {
          $eb = 0; // P/L account is resetted on new period
          $bb = 0; // P/L account is resetted on new period
					$is_reset = 1;
          $rs->moveNext();continue;
        }
        $cre = 0;
        $deb = 0;
      }
      else
      {
        $eb = $bb + $rs->fields['amount'.$mymonth];
        //echo "$eb = $bb + ".$rs->fields['amount'.$mymonth]." month: $mymonth<br>\r\n";
        $cre = $rs->fields['amount'.$mymonth.'_credit'];
        $deb = $rs->fields['amount'.$mymonth.'_debet'];
        $totdeb += $deb;
        $totcre += $cre;
      }

      $totdebg += $deb;
      $totcreg += $cre;
      if (($rs->fields['coatid'] == '1') && ($rs->fields['default_debet'] == 'f') && ($rs->fields['default_account']!='RETAINEDEARNING_ACCT'))
      {
        $bbg += (-1 * $bb);
        $ebg += (-1 * $eb);
				$bbg_kre += $bb;
      }
      else//default debet
      {
				$bbg_deb += $bb;
        $bbg += $bb;
        $ebg += $eb;
      }

      $i++;
      if ($tbtype == '')
      {
        /* lihat dulu nilai normalnya ...*/
	if (($rs->fields['coatid'] == '1') && ($rs->fields['default_debet']=='f') && ($rs->fields['default_account']!='RETAINEDEARNING_ACCT'))
        {
          $bb = $bb * -1;
          $eb = $eb * -1;
        }

	$tglAkhir=$this->_tglAkhirBulan($base,$ryear,$rmonth);

        $rmonth_ledger = str_pad($rmonth, 2, "0", STR_PAD_LEFT);
        $href = "index.php?mod=accounting_noheader&cmd=overview_bs_list&subledger=&startdate=01-$rmonth_ledger-$ryear&enddate=$tglAkhir-$rmonth_ledger-$ryear&coaid={$rs->fields['coaid']}&coaid2={$rs->fields['coaid']}&rtype=undefined&rtype2=fast&is_posted=all&jurnal_tipe=normal&".MYSID;
				$bb_deb = $opening_balance[$rs->fields['coaid']]['debet']; // + $closing_balance[$rs->fields['coaid']]['debet'];
				$bb_kre = $opening_balance[$rs->fields['coaid']]['credit'] + $closing_balance[$rs->fields['coaid']]['credit'];
				$deb_closing = $kre_closing = $bb_deb = $bb_kre = $deb_to_thismonth = $kre_to_thismonth = $deb_to_end = $kre_to_end = 0;
				//Cari debit kredit sampai bulan saat ini
				if($curgpid == $rs->fields['gpid']) {
				for($bulan = 1; $bulan <= $rmonth; $bulan++) {
					$deb_to_thismonth += $rs->fields["amount{$bulan}_debet"];
					$kre_to_thismonth += $rs->fields["amount{$bulan}_credit"];
				}
			
				//Cari closing balance tahun ini
				for($bulan = 1; $bulan <= $rmonth; $bulan++) {
          				$deb_to_end += $rs->fields["amount{$bulan}_debet"];
          				$kre_to_end += $rs->fields["amount{$bulan}_credit"];
				}

				}
			
				$deb_closing = ($deb_to_thismonth - $kre_to_thismonth);
		    	      	$kre_closing = (($kre_to_thismonth + $deb_to_thismonth)) * -1;
				
				if($rs->fields['default_debet'] == 'f') {
					$kre_closing = ($deb_to_thismonth - $kre_to_thismonth);	
				} else {
 				        $kre_closing = (($kre_to_thismonth + $deb_to_thismonth)) * -1;
				}

				if(in_array($rs->fields['coatid'], array(4,5,6,7,8,9))) {
						if($rs->fields['default_debet'] == 'f') {
							$kre_closing = 0 - $deb_to_thismonth + $kre_to_thismonth;
						} else {
								$deb_closing = 0 + $deb_to_thismonth - $kre_to_thismonth;
						}
				}
				if($rs->fields['default_debet']=='f') {
					$bb_deb = 0;
					$bb_kre = ($opening_balance[$rs->fields['coaid']]['credit'] + $opening_balance[$rs->fields['coaid']]['debet']);
					if(($rs->fields['coatid'] == '1') && ($rs->fields['default_debet']=='f') && ($rs->fields['default_account']!='RETAINEDEARNING_ACCT')) {
						$bb_kre *= -1;
					}
					$deb_closing = 0;
				} else {
					$bb_kre = 0;
					$bb_deb = $opening_balance[$rs->fields['coaid']]['debet'] - $opening_balance[$rs->fields['coaid']]['credit'];
					$kre_closing = 0;
				}
				if($is_reset == 1 || $bb == 0) {
						$bb_deb = $bb_kre = 0;
				}

				if($rs->fields['default_debet']=='f') {
						$bb_deb = 0;
						$bb_kre = $bb; 
				} else {
					$bb_deb = $bb;
					$bb_kre = 0;
				}


				if(in_array($rs->fields['coatid'], array(2,3)) && $bb < 0) {
					$bb_deb = $bb;
          				$bb_kre = 0;
				}

				if(in_array($rs->fields['coatid'], array(2,3)) && $kre_closing < 0) {
			              	$deb_closing = $kre_closing;
              				$kre_closing = 0;
          			}
				
				if($rs->fields['default_account'] == 'RETAINEDEARNING_ACCT') {
					if($rs->fields['default_debet']=='f') {
							$bb_deb = 0;
							$bb_kre = $laba_tahun_lalu;
							$kre_closing = $laba_tahun_lalu + $laba_tahun_ini;	
					} else {
							$deb_closing = $laba_tahun_lalu;
							$bb_deb = $laba_tahun_lalu + $laba_tahun_ini;
					}

				}

				if($rs->fields['default_account'] == 'INCOMESUMMARY_ACCT') {
				        if($rs->fields['default_debet']=='f') {
				              	$kre_closing = $laba_tahun_ini_closing;
		   			      	$bb_kre = $laba_tahun_ini;
          				} else {
             					$deb_closing = $laba_tahun_ini_closing;
						$bb_deb = $laba_tahun_ini;
          				}

					if($laba_tahun_ini< 0) {
				            	$bb_deb = $laba_tahun_ini;
            					$bb_kre = 0;
          				}
				}


				if($gpend_min2 == '2023-12-31' && $rs->fields['default_account']=='RETAINEDEARNING_ACCT') {
				          $bb_deb = 0;
      				}

				if($deb_closing < 0 && $rs->fields['coatid'] != 1) {
                                                $kre_closing = abs($deb_closing);
						$deb_closing = 0;
                                }


				if($rs->fields['default_account'] != 'RETAINEDEARNING_ACCT' && $rs->fields['default_account'] != "INCOMESUMMARY_ACCT") {

				          $deb_closing += $bb_deb;
				          $kre_closing += $bb_kre;

					 if($rs->fields['default_debet']=='f' && $rs->fields['coacode'] != '303010103') {
						$deb_closing = 0;
					 } else {
						$kre_closing = 0;
					 }

					 if(in_array($rs->fields['coatid'], array(1)) && $deb_closing < 0) {
              						$kre_closing = $deb_closing;
							$deb_closing = 0;
          				}

					if(in_array($rs->fields['coatid'], array(1)) && $bb_deb < 0) {
						$bb_kre = $bb_deb;
						$bb_deb = 0;
					}
        			}


				if(in_array($rs->fields['coatid'], array(2)) && $curgpid == $rs->fields['gpid']) {
					if($rs->fields['default_debet'] == 't' || ($kre_closing < 0 && $rs->fields['default_debet'] == 't')) {
							$deb_closing = ($bb_deb + $bb_kre) + ($deb_closing + $kre_closing)  + $deb_to_thismonth - $kre_to_thismonth;
					} else {
							$kre_closing = ($bb_deb + $bb_kre) - $deb_to_thismonth + $kre_to_thismonth;
					}
				}

				if(in_array($rs->fields['coaid'], array(6129, 6537)) && $deb_closing < 0){
						$bb_kre = $bb_deb;	
						$kre_closing = $deb_closing;

						$bb_deb = 0;
						$deb_closing = 0;
				}

				if($rs->fields['coacode'] == "303010102") $deb_closing += ($bb_deb + $bb_kre);

				if($rs->fields['default_account'] == 'INCOMESUMMARY_ACCT') {
					//$deb_closing = 0;
				}

				$sub_bb_deb += $bb_deb;
				$sub_bb_kre += $bb_kre;
				$sub_deb_to_thismonth += $deb_to_thismonth;
				$sub_kre_to_thismonth += $kre_to_thismonth;

				$sub_deb_closing += $deb_closing;
				$sub_kre_closing += $kre_closing;
				$sub_deb += $deb;
				$sub_cre += $cre;

				if($rs->fields['default_account'] == 'INCOMESUMMARY_ACCT') {
				       	$deb_to_thismonth = $mutasi_laba_debit;
          				$kre_to_thismonth = $mutasi_laba_kredit;
					$deb = $mutasi_month_debit;
					$cre = $mutasi_month_kredit;
      				}


				if($rs->fields['default_account'] == 'RETAINEDEARNING_ACCT') {
					$deb_to_thismonth = abs($laba_tahun_ini_find['debit']); //array_sum($rets_this_month_debit_py); //abs($laba_tahun_ini_closing_find['debit']); // + abs($laba_tahun_ini_find['debit']);
				        $kre_to_thismonth = $laba_tahun_ini_find['credit']; //array_sum($rets_this_month_kredit_py); //$laba_tahun_ini_closing_find['credit']; // + $laba_tahun_ini_find['credit'];	
}

       $tpl->assignDynamic('row', array(
          'VNO'   => $i,
          'VCOA'  => $rs->fields['coacode'],
          //'VDESC' => '&nbsp;'.$rs->fields['coaname'],
    #'VDESC' => '&nbsp;<a href = "?mod=accounting_report_print&cmd=show_report&reptype=overview_ledger&is_excel=0&ryear='.$ryear.'&rmonth='.$rmonth.'&gpid=10&coaid='.$rs->fields['coaid'].'&coaid2='.$rs->fields['coaid'].'&tbtype='.$tbtype.'&startdate=01-'.$rmonth.'-'.$ryear.'&enddate='.$tglAkhir.'-'.$rmonth.'-'.$ryear.'&'.MYSID.'&cctype=&show_coa=&eyear=2014&emonth1=7&emonth2=7&is_penunjang=1" onClick="NewWindow(this.href,\'detail\',\'1050\',\'700\',\'yes\');return false;">'.$rs->fields['coaname'].'</a>',
          'VDESC' => '&nbsp;<a href = "'.$href.'" onClick="NewWindow(this.href, \'test\', \'1050\', \'700\', \'yes\'); return false;">'.$rs->fields['coaname'].'</a>',
          'SNORM' => $rs->fields['default_debet'] == 't' ? 'Dr':'Cr',
          'BBAL'  => ($is_excel) ? abs(number_format($bb, 0, ',', '')) : $this->format_money($base,abs($bb),false,0),
          'EB'    => ($is_excel) ? abs(number_format($eb, 0, ',', '')) : $this->format_money($base,abs($eb),false,0),
          'KRE'   => ($is_excel) ? abs(number_format($cre, 0, ',', '')) : $this->format_money($base,abs($cre),false,0),
          'DEB'   => ($is_excel) ? abs(number_format($deb, 0, ',', '')) : $this->format_money($base,abs($deb),false,0),
          'BBAL_DEBIT_FIRST_YEAR' => ($is_excel) ? abs(number_format($bb_deb, 0, ',', '')) : $this->format_money($base,abs($bb_deb),false,0),
          'BBAL_KREDIT_FIRST_YEAR' => ($is_excel) ? abs(number_format($bb_kre, 0, ',', '')) : $this->format_money($base,abs($bb_kre),false,0),
          'DEB_TO_THISMONTH' => ($is_excel) ? abs(number_format($deb_to_thismonth, 0, ',', '')) : $this->format_money($base,abs($deb_to_thismonth),false,0),
          'KRE_TO_THISMONTH' => ($is_excel) ? abs(number_format($kre_to_thismonth, 0, ',', '')) : $this->format_money($base,abs($kre_to_thismonth),false,0),
          'DEB_TO_END' => ($is_excel) ? abs(number_format($deb_closing, 0, ',', '')) : $this->format_money($base,abs($deb_closing),false,0),
          'KRE_TO_END' => ($is_excel) ? abs(number_format($kre_closing, 0, ',', '')) : $this->format_money($base,abs($kre_closing),false,0),
        ));

				if($rs->fields['default_account'] == 'INCOMESUMMARY_ACCT' || $rs->fields['default_account'] == 'RETAINEDEARNING_ACCT') {
					//$deb_to_thismonth = $kre_to_thismonth = 
					$deb = $kre = 0;
				}

				if($rs->fields['default_account'] == 'RETAINEDEARNING_ACCT') {
					$deb_to_thismonth = $kre_to_thismonth = 0; // = $deb_closing = $kre_closing = 0;
				}
				$totot[] = $bb_deb;
				$tot_bb_deb[$rs->fields['coatid']] += $bb_deb;
				$tot_bb_kre[$rs->fields['coatid']] += $bb_kre;
				$tot_deb_to_thismonth[$rs->fields['coatid']] += $deb_to_thismonth;
				$tot_kre_to_thismonth[$rs->fields['coatid']] += $kre_to_thismonth;
				$tot_deb_closing[$rs->fields['coatid']] += $deb_closing;
				$tot_kre_closing[$rs->fields['coatid']] += $kre_closing;
				if($rs->fields['coatid'] == 3) $tot_kre_closing_percoa[$rs->fields['coacode']] += $kre_closing;
				$tot_deb[$rs->fields['coatid']] += $deb;
				$tot_cre[$rs->fields['coatid']] += $cre;

        $tpl->parseConcatDynamic('row');
      }
      $rs->moveNext();
    }

    //last subtot
    if ($i > 0)
    {
      //print subtotal
      //get coadetail
      $sql = "SELECT coacode,coaname FROM gl_coa WHERE coacode='{$old_coagroup}000000'";
      $rsd = $base->dbquery($sql);
      $coacode = $rsd->fields['coacode'];
      $coaname = $rsd->fields['coaname'];
      if ($rsd->EOF)
      {
        $coacode = $old_coagroup.'000000';
        $coaname = '';
      }

/*	if($totcre==$totdeb)
	{
		$selisih=0;
		
	}
	else
	{
		$selisih=$totcre-$totdeb;
		if ($selisih < 0)
		   $totcre = $totcre + abs($selisih);
		else
		   $totdeb = $totdeb + abs($selisih);
	}*/

      /* ebg, bbg sudah di jml sesuai default_debetnya ...*/

			if(trim($coacode) == '901000000') {
          $deb_to_thismonth = $mutasi_laba_debit;
          $kre_to_thismonth = $mutasi_laba_kredit;
          $deb = $mutasi_laba_debit;
          $kre = $mutasi_laba_kredit;
      }
      $tpl->assignDynamic('row', array(
          'VNO'   => '',
          'VCOA'  => $coacode,
          'VDESC' => '&nbsp;&nbsp;<B>SUBTOTAL '.$coaname.'</b>',
          'SNORM' => '',
          // 'BBAL'  => $this->format_money($base,abs($bbg),false,0),
          // 'EB'    => $this->format_money($base,abs($ebg),false,0),
          // 'KRE'   => $this->format_money($base,abs($totcreg),false,0),
          // 'DEB'   => $this->format_money($base,abs($totdebg),false,0),
          'BBAL'  => ($is_excel) ? number_format(abs($bb), 0, ',', '') : $this->format_money($base,abs($bb),false,0),
          'EB'    => ($is_excel) ? number_format(abs($eb), 0, ',', '') : $this->format_money($base,abs($eb),false,0),
          'KRE'   => ($is_excel) ? number_format(abs($cre), 0, ',', '') : $this->format_money($base,abs($cre),false,0),
          'DEB'   => ($is_excel) ? number_format(abs($deb), 0, ',', '') : $this->format_money($base,abs($deb),false,0),
          'BBAL_DEBIT_FIRST_YEAR' => ($is_excel) ? number_format(abs($bb_deb), 0, ',', '') : $this->format_money($base,abs($bb_deb),false,0),
          'BBAL_KREDIT_FIRST_YEAR' => ($is_excel) ? number_format(abs($bb_kre), 0, ',', '') : $this->format_money($base,abs($bb_kre),false,0),
          'DEB_TO_THISMONTH' => ($is_excel) ? number_format(abs($deb_to_thismonth), 0, ',', '') : $this->format_money($base,abs($deb_to_thismonth),false,0),
          'KRE_TO_THISMONTH' => ($is_excel) ? number_format(abs($kre_to_thismonth), 0, ',', '') : $this->format_money($base,abs($kre_to_thismonth),false,0),
          'DEB_TO_END' => ($is_excel) ? number_format(abs($deb_closing), 0, ',', '') : $this->format_money($base,abs($deb_closing),false,0),
          'KRE_TO_END' => ($is_excel) ? number_format(abs($kre_closing), 0, ',', '') : $this->format_money($base,abs($kre_closing),false,0),
      ));
			$tpl->parseConcatDynamic('row');

    }

    //SUBTOTAL
    unset($tot_cre[4]);
    unset($tot_cre[5]);
    unset($tot_deb_to_thismonth[4]);
    unset($tot_deb_to_thismonth[5]);
    unset($tot_kre_to_thismonth[4]);
    unset($tot_kre_to_thismonth[5]);

	$tot_cre = array_sum($tot_cre); //$tot_cre[1] - ($tot_cre[2] + $tot_cre[3]);
	$tot_bb_deb = $tot_bb_deb[1] - ($tot_bb_deb[2] + $tot_bb_deb[3]);
	$tot_bb_kre = $tot_bb_kre[1] - ($tot_bb_kre[2] + $tot_bb_kre[3]);
	$tot_deb_to_thismonth = array_sum($tot_deb_to_thismonth); //$tot_deb_to_thismonth[1] - ($tot_deb_to_thismonth[2] + $tot_deb_to_thismonth[3]);
	$tot_kre_to_thismonth = array_sum($tot_kre_to_thismonth); //$tot_kre_to_thismonth[1] - ($tot_kre_to_thismonth[2] + $tot_kre_to_thismonth[3]);
	$tot_deb = array_sum($tot_deb); //$tot_deb[1] - ($tot_deb[2] + $tot_deb[3]);

	$tot_deb_closing = $tot_deb_closing[1] - ($tot_deb_closing[2] + $tot_deb_closing[3]);
	$tot_kre_closing = $tot_kre_closing[1] - ($tot_kre_closing[2] + $tot_kre_closing[3]);

$tpl->assignDynamic('row', array(
        'VNO'   => '',
        'VCOA'  => '',
        'VDESC' => '<b>GRAND TOTAL</b>',
        'SNORM' => '',
        'BBAL'  => '',
        'KRE'   => ($is_excel) ? number_format(abs($tot_cre), 0, ',', '') : $this->format_money($base,abs($tot_cre),false),
          'DEB'   => ($is_excel) ? number_format(abs($tot_deb), 0, ',', '') : $this->format_money($base,abs($tot_deb),false),
          'BBAL_DEBIT_FIRST_YEAR' => ($is_excel) ? number_format(abs($tot_bb_deb), 0, ',', '') : $this->format_money($base,abs(intval($tot_bb_deb)),false),
          'BBAL_KREDIT_FIRST_YEAR' => ($is_excel) ? number_format(abs($tot_bb_kre), 0, ',', '') : $this->format_money($base,abs(intval($tot_bb_kre)),false),
          'DEB_TO_THISMONTH' => ($is_excel) ? number_format(abs($tot_deb_to_thismonth), 0, ',', '') : $this->format_money($base,abs($tot_deb_to_thismonth),false),
          'KRE_TO_THISMONTH' => ($is_excel) ? number_format(abs($tot_kre_to_thismonth), 0, ',', '') : $this->format_money($base,abs($tot_kre_to_thismonth),false),
          'DEB_TO_END' => ($is_excel) ? number_format(abs($tot_deb_closing), 0, ',', '') : $this->format_money($base,abs($tot_deb_closing),false),
          'KRE_TO_END' => ($is_excel) ? number_format(abs($tot_kre_closing), 0, ',', '') : $this->format_money($base,abs($tot_kre_closing),false),
    ));
		$tpl->parseConcatDynamic('row');

    if ($is_excel)
    {
      $tpl->echoParsedPage();
      exit;
    }

    //echo "DEBUG:TESTTTTTTTTT $sql";

    if($this->use_db_mirror == 't') {
            $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
            $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
            $base->db = $db; // kembalikan variabel $base->db ke state awal
    }

    $this->tpl =& $tpl;


  }/*}}}*/

  function _fmt($value, $mode, $dec = 2) {
    if ($mode === 'is_excel') {
        return (int)$value == $value ? (int)$value : (float)$value;
    }

    return number_format((float)$value, $dec);
  }


  function sub_report_pendapatan_gross($base) {
    //B: use_db_mirror
		$this->_check_use_db_mirror($base);
		if($this->use_db_mirror == 't') {
			$db = $base->db; // simpan state $base->db ke variabel sementara
			$base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

			$base->dbQuery("set statement_timeout=0"); // no timeout
			$base->dbQuery("set work_mem to '1GB'"); // set work memory
		}
		//E: use_db_mirror

    		//if($this->S['userdata']->pid == 1) $base->db->debug = true;
  		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$norm = trim($this->get_var('norm'));
		$pid = intval(preg_replace('/\D/', '', $norm));
		$nama = trim($this->get_var('nama'));
		$noreg = trim($this->get_var('noreg'));
		$ifirm_id = $this->get_var('ifirm_id');
		$act = $this->get_var('act');
	    	$mode = $this->get_var('mode');

		if ($mode == 'is_excel')
		{	
			$tpl = $base->_get_tpl('report_pendapatan_gross_prn.html');

			$filename   = $base->kcfg['basedir']."/images/style.css";
			$fd         = fopen ($filename, "r");
			$css        = fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS', $css);
			$this->no_format_money = true;

			$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
			$tpl->assign('XLSHIDE', '');
			$tpl->assign('XLSHIDE_2', '');

      			$tpl->defineDynamicBlock('row');
		} elseif ($mode == 'is_print') {
			$tpl = $base->_get_tpl('report_pendapatan_gross_prn.html');

		      $tpl->defineDynamicBlock('row');
		} else if($mode == 'is_csv'){
      			$this->no_format_money = true;
			header('content-type: application/vnd.ms-excel');
      			header('Content-Disposition: attachment; filename=report_pendapatan_gross.csv');
 		     	$tpl = $base->_get_tpl('report_pendapatan_gross_csv1.html');
      			$tpl2 = $base->_get_tpl('report_pendapatan_gross_csv2.html');
	    	} else {
      			$tpl = $base->_get_tpl('report_pendapatan_gross.html'); 
      			$tpl->defineDynamicBlock('row');
		}

    $this->info_rs($base, $tpl);

		$header_print = $this->temp_kop_surat($base);
    		$header_excel = $this->temp_kop_excel($base);
    		$tpl->assign(array(
    			'header_print' => ($mode == 'is_print') ? $header_print : '',
			'header_excel' => ($mode == 'is_excel') ? $header_excel : '',
			'header_csv' => ($mode == 'is_csv') ? strip_tags($header_excel) : '',
			'PERIODE' => 'Periode : '.date('d-m-Y',strtotime($tgl1)).' s/d '.date('d-m-Y',strtotime($tgl2)),
    		));

    $sql = "SELECT ifirm_name, ifirm_id FROM insurance_firm UNION ALL SELECT 'UMUM' as ifirm_name , -1 as ifirm_id ORDER BY ifirm_name";
		$rspenjamin = $base->dbQuery($sql);
		$cbpenjamin = $rspenjamin->getMenu2('ifirm_id', $ifirm_id, true, 0, true, 'id="ifirm_id" class="textbox"');

		$tpl->assign(array(
			'TITLE' => $base->getLang('Laporan Pendapatan Gross'),
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'norm' => $norm,
			'nama' => $nama,
			'noreg' => $noreg,
			'CBFIRM' => $cbpenjamin,
		));

    $addSQL = "";

		if ($nama)
			$addSQL .= " AND (CASE WHEN r.pid = 0 THEN r.nama_bebas ELSE p.name_real END) ILIKE '%$nama%'";

		if ($pid)
			$addSQL .= " AND r.pid = $pid";

		if ($noreg)
			$addSQL .= " AND r.no_reg = '{$noreg}'";

		if ($ifirm_id){
			if($ifirm_id == -1){
        $addSQL .= " AND r.ifirm_id IS NULL";
      }else{
				$addSQL .= " AND r.ifirm_id = $ifirm_id";
			}
		}

		if($act!='cari') $addSQL = " AND 1=2 ";

    $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");

    // FT-230695-TC94585-CR_2436_-_Penambahan_Laporan_Gross_Margin[AI] START
      $sql = "SELECT a.input_date, r.reg_date, r.no_reg, (CASE WHEN r.pid = 0 THEN r.nama_bebas ELSE p.name_real END) AS nama_pasien, d.name_short AS unit,
            dp.name_real AS nama_dokter, a.real_amount, a.potongan, a.amount, a.discount, a.cost_dr, a.cost_jp, vb.sep,
            (CASE WHEN a.amount + a.potongan < 0 THEN -1 ELSE 1 END) * COALESCE(a.unit_cost,0) as unit_cost, hc.class_name, r.pid, a.description, a.numcount, bph.hdrname, r.regpid, r.ifirm_id,
	          a.cost_dr_orig,  (CASE WHEN r.ifirm_id = $ifirm_bpjs THEN COALESCE(kp.piutang, 0) ELSE 0 END) as inacbg,
	          COALESCE(kp.piutang_tambahan, 0) + COALESCE(kp.piutang_karyawan, 0) as piutang_tambahan_all,
	          COALESCE(kp.transfer,0) + COALESCE(kp.cash,0) + COALESCE(kp.dp,0) + COALESCE(kp.multipayment,0)
	      + COALESCE(kp.credit_bca,0) + COALESCE(kp.credit_bri,0) + COALESCE(kp.credit_cimb,0) + COALESCE(kp.credit_mandiri,0)
	      + COALESCE(kp.debet_bca,0) + COALESCE(kp.debet_bri,0) + COALESCE(kp.debet_cimb,0) + COALESCE(kp.debet_mandiri,0) as topup,
	    (CASE WHEN a.title='Paket Rawat' THEN a.description ELSE '' END) as nama_paket,
            (case when a.bphid in (16,30,29,40) then td.kode_brg
            when a.bphid in (3, 42) then ptl.tdkcode
            else '-' end ) as itemcode, 
	    ((a.amount + a.potongan) - (CASE WHEN a.amount + a.potongan < 0 THEN -1 ELSE 1 END) * (
	      (CASE WHEN (CASE WHEN amp.amsid is not null THEN (a.cost_dr - coalesce(a.selisih_dr, 0) - coalesce(a.selisih_dr_plus,0)) ELSE 0 END) <> 0
	            THEN (CASE WHEN amp.amsid is not null THEN (a.cost_dr - coalesce(a.selisih_dr, 0) - coalesce(a.selisih_dr_plus,0)) ELSE 0 END)
	            ELSE COALESCE(a.cost_dr,0) END)
	      + COALESCE(a.cost_jp,0) 
	    ))
	    AS gm_rp,
            (CASE WHEN r.ifirm_id IS NULL THEN 'Umum' ELSE i.ifirm_name END) as penjamin,
            (CASE WHEN ii.ifirm_name IS NULL THEN '' ELSE ii.ifirm_name END) as penjamin_tambahan,
	    ib.type_name, ii.type_name as type_name_2,
	    (CASE WHEN amp.amsid is not null THEN (a.cost_dr - coalesce(a.selisih_dr, 0) - coalesce(a.selisih_dr_plus,0)) ELSE 0 END) AS cost_dr_payment
          FROM bill_patient_row a
          LEFT JOIN regpatient r ON r.regpid = a.regpid
          LEFT JOIN person p ON p.pid = r.pid
          LEFT JOIN department d ON d.did = r.current_dept_nr
          LEFT JOIN verifikasi_bpjs vb ON r.regpid = vb.regpid
          LEFT JOIN person dp ON dp.pid = r.doctor_id
          LEFT JOIN (
            SELECT dd.ifirm_name, cc.regpid, ee.type_name, dd.ifirm_id
            FROM regpatient_insurance cc 
            JOIN insurance_firm dd ON cc.ifirm_id = dd.ifirm_id
            JOIN firm_type ee ON dd.ftid = ee.ftid
          ) ii ON ii.regpid = r.regpid and ii.ifirm_id <> r.ifirm_id
          LEFT JOIN vhotel_allbed bed ON r.current_bed_nr = bed.hbid
          LEFT JOIN bill_patient_header bph ON a.bphid = bph.bphid
          LEFT JOIN insurance_firm i ON r.ifirm_id = i.ifirm_id
          LEFT JOIN firm_type ib ON i.ftid = ib.ftid
          LEFT JOIN transaksi_d td ON a.bill_id = td.kode_trans_d
          left join poly_tdk_list ptl on ptl.ptiid = a.base_id and a.bphid in (3, 42)
	  LEFT JOIN or_order_dokter ood ON ood.oodid = a.bill_id AND a.bphid IN (10,11)
	  LEFT JOIN radiologi_order ro ON ro.roid = a.bill_id AND a.bphid IN (5)
	  LEFT JOIN laboratory_order_chem_detail lod ON lod.lodid = a.bill_id AND a.bphid IN (4)
	  LEFT JOIN laboratory_order_chem loc ON loc.locid = lod.locid
	  /* ini bikin lama */
	  LEFT JOIN or_order_tdk oot ON (CASE 
		WHEN a.bphid IN (10,11) THEN oot.ootid = ood.ootid 
		ELSE oot.ooid = a.bill_id
	  END) AND a.bphid IN (9,10,11)
          LEFT JOIN patient_tindakan pt on pt.ptid = a.bill_id and pt.regpid = a.regpid
          left join poly_tdk_tarif ptt on pt.pttid = ptt.pttid
	  LEFT JOIN hotel_class hc ON hc.hcid = (case 
		WHEN a.bphid IN (3, 42) AND ptt.hcid IS NOT NULL THEN ptt.hcid 
		WHEN a.bphid IN (9,10,11) AND oot.hcid IS NOT NULL THEN oot.hcid 
		WHEN a.bphid IN (5) AND ro.hcid IS NOT NULL THEN ro.hcid
		WHEN a.bphid IN (4) AND loc.hcid IS NOT NULL THEN loc.hcid
		ELSE a.hcid 
	  END)
          LEFT JOIN (
            SELECT bp.regpid,
              SUM(CASE WHEN bpp.pay_type = 3 AND bpp.assurance_id = r2.ifirm_id THEN COALESCE(bpp.amount,0)
                       WHEN bp.total_discount > 0 AND bpp.assurance_id = r2.ifirm_id THEN bp.total_discount END) AS piutang,
              SUM(CASE WHEN bpp.pay_type = 3 AND bpp.assurance_id <> r2.ifirm_id THEN COALESCE(bpp.amount,0) END) AS piutang_tambahan,
              SUM(CASE WHEN bpp.pay_type = 10 THEN COALESCE(bpp.amount,0) END) AS piutang_karyawan,
              SUM(CASE WHEN bpp.pay_type = 7 THEN COALESCE(bpp.amount,0) END) AS transfer,
              SUM(CASE WHEN bpp.pay_type = 1 THEN COALESCE(bpp.amount,0) END) AS cash,
              SUM(CASE WHEN bpp.pay_type = 5 THEN COALESCE(bpp.amount,0) END) AS dp,
              SUM(CASE WHEN bpp.pay_type = 2 AND bpp.cc_status_done = '3' THEN COALESCE(bpp.amount,0) END) AS multipayment,
              SUM(CASE WHEN bpp.pay_type = 2 AND bpp.cc_status_done = '1' AND bpp.assurance_id IN (2284,3329) THEN COALESCE(bpp.amount,0) END) AS credit_bca,
              SUM(CASE WHEN bpp.pay_type = 2 AND bpp.cc_status_done = '1' AND bpp.assurance_id IN (2285,3331) THEN COALESCE(bpp.amount,0) END) AS credit_bri,
              SUM(CASE WHEN bpp.pay_type = 2 AND bpp.cc_status_done = '1' AND bpp.assurance_id = 2286 THEN COALESCE(bpp.amount,0) END) AS credit_cimb,
              SUM(CASE WHEN bpp.pay_type = 2 AND bpp.cc_status_done = '1' AND bpp.assurance_id IN (2287,3330) THEN COALESCE(bpp.amount,0) END) AS credit_mandiri,
              SUM(CASE WHEN bpp.pay_type = 2 AND bpp.cc_status_done = '2' AND bpp.assurance_id IN (2284,3329) THEN COALESCE(bpp.amount,0) END) AS debet_bca,
              SUM(CASE WHEN bpp.pay_type = 2 AND bpp.cc_status_done = '2' AND bpp.assurance_id IN (2285,3331) THEN COALESCE(bpp.amount,0) END) AS debet_bri,
              SUM(CASE WHEN bpp.pay_type = 2 AND bpp.cc_status_done = '2' AND bpp.assurance_id = 2286 THEN COALESCE(bpp.amount,0) END) AS debet_cimb,
              SUM(CASE WHEN bpp.pay_type = 2 AND bpp.cc_status_done = '2' AND bpp.assurance_id IN (2287,3330) THEN COALESCE(bpp.amount,0) END) AS debet_mandiri
            FROM bill_patient bp
            JOIN regpatient r2 ON r2.regpid = bp.regpid
            LEFT JOIN bill_patient_payment bpp ON bpp.bpid = bp.bpid
            GROUP BY bp.regpid, r2.ifirm_id
	  ) kp ON kp.regpid = r.regpid
	  LEFT JOIN ap_medical_service amp ON amp.bpid = a.bpid AND amp.pid = a.doctor_id
          WHERE DATE(r.reg_date) BETWEEN '$tgl1' AND '$tgl2'
          $addSQL
          ORDER BY r.reg_date ASC, r.pid, a.bprid"; 
    // FT-230695-TC94585-CR_2436_-_Penambahan_Laporan_Gross_Margin[AI] END


    if ($mode) {
	if($mode == 'is_excel'){    
		$sql_count = "SELECT COUNT(*) as total FROM (".$sql.") as x";
        	$total = $base->dbGetOne($sql_count);

	        if ($total > 50000) {
                		echo "<script>
		                        alert('Data terlalu besar. Maksimal 50.000 baris. Silakan perkecil filter.');
                        		window.close();
                      		</script>";
                	exit;
		}else{
			header('content-type: application/vnd.ms-excel');
                        header('Content-Disposition: attachment; filename=report_pendapatan_gross.xls');
		}
	}

	$rs = $base->dbQuery($sql);
        $no = 1;
    } else {
	$rss = $base->db->Execute($sql);
	$count_row = $rss->RecordCount();
		
	$p = new TeraNavbar($base);
	$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	$l = "";
	$links = $p->getlinks("all","on");

	if($count_row > $base->kcfg['maxnum'])
	{
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] ."&nbsp;&nbsp;";
		}

		$tpl->assign('PREVNEXT',$l);
	}else{
		$tpl->assign('PREVNEXT','');
	}

      	$no = ($this->get_var('row', 0) * 20) + 1;
     }

     $base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

    if($mode == 'is_csv'){
      echo $tpl->parsedPage();
      echo "\r\n"; // Windows-style newline
    }

    if ($rs->EOF){
      if($mode != 'is_csv'){
        $tpl->assign('row', '<tr><td colspan="32">Data Tidak Ditemukan</td></tr>');
  
        $tpl->assign(array(
          'VSBTOTAL_L'		=> '',  
        ));
      }
    }else{

      // FT-230695-TC94585-CR_2436_-_Penambahan_Laporan_Gross_Margin[AI] START
      $sqlc = "SELECT x.regpid, x.no_reg, x.ifirm_id, x.penjamin_tambahan, x.inacbg, x.piutang_tambahan_all, x.topup,
            SUM(x.cost_dr) AS total_cost_dr,
            SUM(x.cost_jp) AS total_cost_jp,
            SUM(x.unit_cost) AS total_unit_cost_only,
            (SUM(CASE WHEN x.cost_dr_payment <> 0 THEN x.cost_dr_payment ELSE x.cost_dr END) + SUM(x.cost_jp) + SUM(x.unit_cost)) AS total_unit_cost,
            SUM(x.amount + x.potongan) AS total_billing,
            CASE
                WHEN x.inacbg <> 0 THEN
                  (x.inacbg + x.piutang_tambahan_all + x.topup) - (SUM(CASE WHEN x.cost_dr_payment <> 0 THEN x.cost_dr_payment ELSE x.cost_dr END) + SUM(x.cost_jp) + SUM(x.unit_cost))
                ELSE
                  (SUM(x.amount + x.potongan + x.discount) + x.piutang_tambahan_all + x.topup) - (SUM(CASE WHEN x.cost_dr_payment <> 0 THEN x.cost_dr_payment ELSE x.cost_dr END) + SUM(x.cost_jp) + SUM(x.unit_cost))
            END AS gm_rp_total,
            CASE
                WHEN x.inacbg <> 0 THEN
                  ((x.inacbg + x.piutang_tambahan_all + x.topup) - (SUM(CASE WHEN x.cost_dr_payment <> 0 THEN x.cost_dr_payment ELSE x.cost_dr END) + SUM(x.cost_jp) + SUM(x.unit_cost)))
                  / NULLIF(x.inacbg + x.piutang_tambahan_all + x.topup, 0) * 100
                ELSE
                  ((SUM(x.amount + x.potongan + x.discount) + x.piutang_tambahan_all + x.topup) - (SUM(CASE WHEN x.cost_dr_payment <> 0 THEN x.cost_dr_payment ELSE x.cost_dr END) + SUM(x.cost_jp) + SUM(x.unit_cost)))
                  / NULLIF(SUM(x.amount + x.potongan + x.discount) + x.piutang_tambahan_all + x.topup, 0) * 100
            END AS gm_pct_total
            FROM ( $sql ) x
            GROUP BY  x.regpid, x.no_reg, x.ifirm_id, x.penjamin_tambahan, x.inacbg, x.piutang_tambahan_all, x.topup";
      // FT-230695-TC94585-CR_2436_-_Penambahan_Laporan_Gross_Margin[AI] END

			$rsx = $base->dbquery($sqlc);

      $mapTotal = [];
      while(!$rsx->EOF){
          $mapTotal[$rsx->fields['regpid']] = $rsx->fields;
          $rsx->MoveNext();
      }

      $curr_regpid = null;

      while(!$rs->EOF) {
        $amount = floatval($rs->fields['amount']);
        $real_amount = floatval($rs->fields['real_amount']);
        $discount = floatval($rs->fields['discount']);
        $cost_dr = floatval($rs->fields['cost_dr']);
        $cost_jp = floatval($rs->fields['cost_jp']);
        $unit_cost = floatval($rs->fields['unit_cost']);
        $inacbg = floatval($rs->fields['inacbg']);
        $ifirm_id = intval($rs->fields['ifirm_id']);
        $potongan = floatval($rs->fields['potongan']);

        // FT-230695-TC94585-CR_2436_-_Penambahan_Laporan_Gross_Margin[AI] START
        if($ifirm_id != ''){
          $cost_dr_pct = $real_amount > 0 ? round($cost_dr / $real_amount * 100, 2) : 0;
	  $cost_jp_pct = $real_amount > 0 ? round($cost_jp / $real_amount * 100, 2) : 0;
        }else{
          $cost_dr_pct = $amount > 0 ? round($cost_dr / $amount * 100, 2) : 0;
          $cost_jp_pct = $amount > 0 ? round($cost_jp / $amount * 100, 2) : 0;
        }
	/* tid: 210538
	 * pengen perhitungan nya: Gross Margin (%) = Gross Margin (Rp) / Transaction Amount
	 * */
    	if($rs->fields['gm_rp'] < 0){
		$n_x = -1;
	}else{
		$n_x = 1;
	}
		
	$gm_pct = $amount != 0 ? $n_x * (round($rs->fields['gm_rp'] / $amount * 100, 2)) : 0;
        // FT-230695-TC94585-CR_2436_-_Penambahan_Laporan_Gross_Margin[AI] END

        $tot = $mapTotal[$rs->fields['regpid']] ? $mapTotal[$rs->fields['regpid']] : [];

        $regpid = $rs->fields['regpid'];
        if ($curr_regpid !== $regpid) {
          $curr_regpid = $regpid;
          $is_first_regpid_row = true;
        } else {
          $is_first_regpid_row = false;
        }
        $tot = $mapTotal[$rs->fields['regpid']] ? $mapTotal[$rs->fields['regpid']] : [];

        if($mode != 'is_csv'){
          $tpl->assignDynamic('row', [
            'NO' => $no++,
            'TGL' => date('d-m-Y', strtotime($rs->fields['input_date'])),
            'NORM' => $this->get_medical_record_id($rs->fields['pid']),
            'VNO_REG' => $rs->fields['no_reg'],
            'VSEP' => $rs->fields['sep'],
            'NAMAPASIEN' => $rs->fields['nama_pasien'],
            'VKELAS' => $rs->fields['class_name'],
            'UNIT' => $rs->fields['unit'],
            'DOKTER' => $rs->fields['nama_dokter'],
            'VDESC'  => $rs->fields['description'],
            'VCODE'   => $rs->fields['itemcode'],
            'VREG_DATE' => date('d-m-Y', strtotime($rs->fields['reg_date'])),
            'VQTY'   => ($mode == 'is_excel') ? (int)$rs->fields['numcount']  : $rs->fields['numcount'],
            'VITEM_TYPE' => $rs->fields['hdrname'],
            'VPENJ'       => $rs->fields['penjamin'],
            'VPENJ_TYPE'  => $rs->fields['type_name'],
            'VPENJ_2'       => $rs->fields['penjamin_tambahan'],
            'VPENJ_TYPE_2'  => $rs->fields['type_name_2'],
            'AMOUNT' => ($real_amount <> 0)  ? $this->_fmt($real_amount - $discount, $mode) :  $this->_fmt($amount + $potongan, $mode), 
            'DISCOUNT' => $this->_fmt($rs->fields['discount'], $mode),
            'COSTDR' => $this->_fmt($rs->fields['cost_dr_orig'], $mode),
            'COSTDR_PAY' => $this->_fmt($rs->fields['cost_dr_payment'], $mode),
            'VCOSTDR_PRC'=> $this->_fmt($cost_dr_pct, $mode),
            'COSTJP' => $this->_fmt($rs->fields['cost_jp'], $mode),
            'VCOSTJP_PRC'=> $this->_fmt($cost_jp_pct, $mode),
            'UNITCOST' => $this->_fmt($rs->fields['unit_cost'], $mode),
            'GM_RP' => $this->_fmt($rs->fields['gm_rp'], $mode),
            'PRICE' => ($real_amount <> 0)  ? $this->_fmt($real_amount, $mode) : $this->_fmt($amount + $potongan + $discount, $mode), 
            'VINACBGS' => $is_first_regpid_row ? $this->_fmt($rs->fields['inacbg'], $mode) : '',
            // FT-230695-TC94585-CR_2436_-_Penambahan_Laporan_Gross_Margin[AI] START
            'PIUTANG_TAMBAHAN' => $is_first_regpid_row ? $this->_fmt($rs->fields['piutang_tambahan_all'], $mode) : '',
            'TOP_UP' => $is_first_regpid_row ? $this->_fmt($rs->fields['topup'], $mode) : '',
            // FT-230695-TC94585-CR_2436_-_Penambahan_Laporan_Gross_Margin[AI] END
            'GM_PCT' => $mode == 'is_excel' ? number_format((float)$gm_pct, 2, '.', ''): $this->_fmt($gm_pct, $mode),
            'TOTAL_UNIT_COST' => $is_first_regpid_row ? $this->_fmt($tot['total_unit_cost'], $mode) : '',
            'TOTAL_BILLING'   => $is_first_regpid_row ? $this->_fmt($tot['total_billing'], $mode) : '',
            'GM_RP_TOTAL'     => $is_first_regpid_row ? $this->_fmt($tot['gm_rp_total'], $mode) : '',
            'GM_PCT_TOTAL'    => $is_first_regpid_row ? ($mode == 'is_excel' ? number_format((float)$tot['gm_pct_total'], 2, '.', '') .'%' : $this->_fmt($tot['gm_pct_total'], $mode) . '%') : '',
            'VNM_PAKET'      => $rs->fields['nama_paket'],
          ]);

          $tpl->parseConcatDynamic('row'); 
        }else{
          $tpl2->emptyParsedPage();
          $tpl2->assign(array(
            'NO' => $no++,
            'TGL' => date('d-m-Y', strtotime($rs->fields['input_date'])),
            'NORM' => $this->get_medical_record_id($rs->fields['pid']),
            'VNO_REG' => $rs->fields['no_reg'],
            'VSEP' => $rs->fields['sep'],
            'NAMAPASIEN' => $rs->fields['nama_pasien'],
            'VKELAS' => $rs->fields['class_name'],
            'UNIT' => $rs->fields['unit'],
            'DOKTER' => str_replace(',', '', $rs->fields['nama_dokter']), 
            'VDESC'  => str_replace(',', '', $rs->fields['description']),
	    'VCODE'   => $rs->fields['itemcode'],
            'VREG_DATE' => date('d-m-Y', strtotime($rs->fields['reg_date'])),
            'VQTY'   => (int)$rs->fields['numcount'],
            'VITEM_TYPE' => $rs->fields['hdrname'],
            'VPENJ'       => $rs->fields['penjamin'],
            'VPENJ_TYPE'  => $rs->fields['type_name'],
            'VPENJ_2'       => $rs->fields['penjamin_tambahan'],
            'VPENJ_TYPE_2'  => $rs->fields['type_name_2'],
            'AMOUNT' => ($real_amount <> 0) ? $this->format_money($base, $real_amount - $discount, false, 2) : $this->format_money($base, $amount + $potongan, false, 2), 
            'DISCOUNT' => $this->format_money($base, $rs->fields['discount'], false, 2),
            'COSTDR' => $this->format_money($base, $rs->fields['cost_dr'], false, 2),
            'COSTDR_PAY' =>$this->format_money($base, $rs->fields['cost_dr_payment'], false, 2),
            'VCOSTDR_PRC'=>  $this->format_money($base, $cost_dr_pct, false, 2),
            'COSTJP' => $this->format_money($base, $rs->fields['cost_jp'], false, 2),
            'VCOSTJP_PRC'=>  $this->format_money($base, $cost_jp_pct, false, 2),
            'UNITCOST' => $this->format_money($base, $rs->fields['unit_cost'], false, 2),
            'GM_RP' => $this->format_money($base, $rs->fields['gm_rp'], false, 2),
            'PRICE' => ($real_amount <> 0) ? $this->format_money($base, $real_amount, false, 2) : $this->format_money($base, $real_amount + $potongan + $discount, false, 2), 
	    'VINACBGS' => $is_first_regpid_row ? $this->format_money($base, $inacbg, false, 2) : '',
	    // FT-230695-TC94585-CR_2436_-_Penambahan_Laporan_Gross_Margin[AI] START
	    'PIUTANG_TAMBAHAN' => $is_first_regpid_row ? $this->format_money($base, $rs->fields['piutang_tambahan_all'], false, 2) : '',
	    'TOP_UP' => $is_first_regpid_row ? $this->format_money($base, $rs->fields['topup'], false, 2) : '',
	    // FT-230695-TC94585-CR_2436_-_Penambahan_Laporan_Gross_Margin[AI] END
            'GM_PCT' => $this->format_money($base, $gm_pct, false, 2),
            'TOTAL_UNIT_COST' => $is_first_regpid_row ? $this->format_money($base, $tot['total_unit_cost'], false,2) : '',
            'TOTAL_BILLING'   => $is_first_regpid_row ? $this->format_money($base, $tot['total_billing'], false,2) : '',
            'GM_RP_TOTAL'     => $is_first_regpid_row ? $this->format_money($base, $tot['gm_rp_total'], false,2) : '',
            'GM_PCT_TOTAL'    => $is_first_regpid_row ? $this->format_money($base, $tot['gm_pct_total'], false,2) . '%' : '',
            'VNM_PAKET'      => $rs->fields['nama_paket'],
          ));
          
          echo $tpl2->parsedPage();
          echo "\r\n"; // Windows-style newline
          flush();
        }

        $rs->movenext();
      }
    }

    if($this->use_db_mirror == 't') {
	    $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
	    $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
	    $base->db = $db; // kembalikan variabel $base->db ke state awal
    }

    if ($mode == 'is_csv'){
      exit;
    }else{
      $this->tpl =& $tpl;
    }
    
  }

  function sub_report_pendapatan_sales ($base) /*{{{*/
    {
        //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('report_pendapatan.html');

        $is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
				$is_inpatient = $this->get_var('is_inpatient');
				$ifirm_id = $this->get_var('ifirm_id');
				$fgid = $this->get_var('fgid');
        if ($is_excel == 'yes')
        {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=report_pendapatan_dan_tipe_sales.xls');
            $tpl = $base->_get_tpl('report_pendapatan_xls.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');

            $this->no_format_money = true;
        } elseif ($is_print == 'yes')
            $tpl = $base->_get_tpl('report_pendapatan_xls.html');

        $dp = New DateParse;
        $tpl->defineDynamicBlock('row');
        $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
	$norm = $this->get_var('norm', null, 'txt');
	$nama_pasien = $this->get_var('nama_pasien', null, 'txt');
	$noreg = $this->get_var('noreg', null, 'txt');
	$tipe_sales = $this->get_var('tipe_sales', null, 'txt');

	$header_print = $this->temp_kop_surat($base);
        $header_excel = $this->temp_kop_excel($base);
        $tpl->assign(array(
          'header_print' => ($is_print == 'yes') ?  $header_print : '',
	  'header_excel' => ($is_excel == 'yes') ? $header_excel : '',
	  'PERIODE' => 'Periode : '.date('d-m-Y',strtotime($tgl1)).' s/d '.date('d-m-Y',strtotime($tgl2)),
        ));

				$add_sql = "";
				if($is_inpatient){
          $add_sql .= " AND b.is_inpatient = '".$is_inpatient."' ";
        }

				if($ifirm_id){
					if($ifirm_id == -1){
						$add_sql .= " AND b.ifirm_id IS NULL";
					}else{
						$add_sql .= " AND b.ifirm_id = $ifirm_id";
					}
				}
				if($fgid){
					if($is_excel == 'yes' || $is_print == 'yes'){
						$fgid_jadi = $fgid;
					}else{
						$fgid_jadi = "0";
						foreach($fgid as $key => $value){
							$fgid_jadi .= ",".$value;				
						}
					}
					$add_sql .= " AND i.fgid IN (".$fgid_jadi.")";
				}

				if($norm){
					$norm2 = str_replace('-','',$norm);
					$add_sql .= " AND b.pid = $norm2";
				}
				if($nama_pasien){
					$add_sql .= " AND lower(c.name_real) LIKE lower('%$nama_pasien%')";
				}
				if($noreg){
					$add_sql .= " AND b.no_reg = '$noreg'";
				}
				if($tipe_sales){
					$add_sql_xx .= " AND xx.tipe_sales = '$tipe_sales'";
				}

       	$sql = "SELECT xx.grup,xx.grup_tambahan,xx.nama_dokter,xx.dept,SUM(xx.tot_visit) as tot_visit,xx.no_sep,COALESCE(xx.penjamin,'UMUM') as penjamin,xx.penjamin_tambahan,xx.name_real,xx.regpid,xx.kode_reg,xx.no_reg,xx.pid,xx.tgl_masuk,xx.tgl_keluar,SUM(xx.adm) as adm ,SUM(xx.alat) as alat ,SUM(xx.tdk) as tdk ,SUM(xx.lab) as lab ,SUM(xx.rad) as rad ,SUM(xx.kamar) as kamar ,SUM(xx.visit) as visit ,SUM(xx.operasi) as operasi ,SUM(xx.persalinan) as persalinan
                ,SUM(xx.obat) as obat ,SUM(xx.facility) as facility ,SUM(xx.mcu) as mcu ,SUM(xx.paket) as paket ,SUM(xx.darah) as darah ,SUM(xx.ambulance) as ambulance ,SUM(xx.hemo) as hemo ,SUM(xx.rehab) as rehab ,SUM(xx.biaya_lain) as biaya_lain ,SUM(xx.subtotal) as subtotal,SUM(xx.disc) as disc ,SUM(xx.rounding) as rounding ,SUM(xx.total) as total
                ,SUM(xx.cash) as cash,SUM(xx.credit_bca) as credit_bca,SUM(xx.credit_bri) as credit_bri,SUM(xx.credit_cimb) as credit_cimb,SUM(xx.credit_mandiri) as credit_mandiri,SUM(xx.debet_bca) as debet_bca,SUM(xx.debet_bri) as debet_bri,SUM(xx.debet_cimb) as debet_cimb,SUM(xx.debet_mandiri) as debet_mandiri,SUM(xx.multipayment) as multipayment,SUM(COALESCE(xx.piutang,xx.tot_dis)) as piutang,SUM(xx.piutang_tambahan) as piutang_tambahan,SUM(xx.piutang_karyawan) as piutang_karyawan,SUM(xx.dp) as dp,SUM(xx.diskon) as diskon,SUM(xx.transfer) as transfer
                ,xx.type_name, xx.tpa_name, xx.firm_tpa, xx.perusahaan
				,xx.tipe_rujuk, xx.nama_rujuk, xx.asal_rujuk, xx.type_cob, xx.tipe_sales
				  FROM (
                  SELECT x.*,SUM(CASE WHEN bb.pay_type = 1 THEN COALESCE(bb.amount,0) END)as cash
                  ,SUM(CASE WHEN bb.pay_type = 2 AND bb.cc_status_done = '1' AND bb.assurance_id IN (2284, 3329) THEN COALESCE(bb.amount,0) END)as credit_bca
                  ,SUM(CASE WHEN bb.pay_type = 2 AND bb.cc_status_done = '1' AND bb.assurance_id IN (2285, 3331) THEN COALESCE(bb.amount,0) END)as credit_bri
                  ,SUM(CASE WHEN bb.pay_type = 2 AND bb.cc_status_done = '1' AND bb.assurance_id = 2286 THEN COALESCE(bb.amount,0) END)as credit_cimb
                  ,SUM(CASE WHEN bb.pay_type = 2 AND bb.cc_status_done = '1' AND bb.assurance_id IN (2287,3330) THEN COALESCE(bb.amount,0) END)as credit_mandiri
                  ,SUM(CASE WHEN bb.pay_type = 2 AND bb.cc_status_done = '2' AND bb.assurance_id IN (2284, 3329) THEN COALESCE(bb.amount,0) END)as debet_bca
                  ,SUM(CASE WHEN bb.pay_type = 2 AND bb.cc_status_done = '2' AND bb.assurance_id IN (2285,3331) THEN COALESCE(bb.amount,0) END)as debet_bri
                  ,SUM(CASE WHEN bb.pay_type = 2 AND bb.cc_status_done = '2' AND bb.assurance_id = 2286 THEN COALESCE(bb.amount,0) END)as debet_cimb
                  ,SUM(CASE WHEN bb.pay_type = 2 AND bb.cc_status_done = '2' AND bb.assurance_id IN (2287,3330) THEN COALESCE(bb.amount,0) END)as debet_mandiri
									,SUM(CASE WHEN bb.pay_type = 2 AND bb.cc_status_done = '3' THEN COALESCE(bb.amount,0) END)as multipayment
                  ,SUM(CASE WHEN bb.pay_type = 3 AND bb.assurance_id = x.ifirm_id THEN COALESCE(bb.amount,0) WHEN aa.total_discount > 0 AND bb.assurance_id = x.ifirm_id  THEN aa.total_discount END)as piutang
                  ,SUM(CASE WHEN bb.pay_type = 3 AND bb.assurance_id != x.ifirm_id THEN COALESCE(bb.amount,0) END)as piutang_tambahan
									,SUM(CASE WHEN bb.pay_type = 10 THEN COALESCE(bb.amount,0) END)as piutang_karyawan
									,SUM(aa.total_discount) as tot_dis
                  ,SUM(CASE WHEN bb.pay_type = 5 THEN COALESCE(bb.amount,0) END)as dp
                  ,SUM(CASE WHEN bb.pay_type = 88 THEN COALESCE(bb.amount,0) END)as diskon
                  ,SUM(CASE WHEN bb.pay_type = 7 THEN COALESCE(bb.amount,0) END)as transfer
                    FROM(
                    SELECT a.bpid,(CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) as name_real,b.regpid,b.kode_reg,b.no_reg,b.pid,DATE(b.reg_date) as tgl_masuk,DATE(CASE WHEN b.current_dept_nr = 57 THEN b.reg_date ELSE b.discharge_date END) as tgl_keluar
                    ,SUM(CASE WHEN a.bphid IN (1,24) THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as adm
                    ,SUM(CASE WHEN a.bphid = 2 THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as alat
                    ,SUM(CASE WHEN a.bphid = 3 THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as tdk
                    ,SUM(CASE WHEN a.bphid = 4 THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as lab
                    ,SUM(CASE WHEN a.bphid = 5 THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as rad
                    ,SUM(CASE WHEN a.bphid = 7 THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as kamar
                    ,SUM(CASE WHEN a.bphid IN(6,8) THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as visit
                    ,SUM(CASE WHEN a.bphid IN(9,10,11,12) THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as operasi
                    ,SUM(CASE WHEN a.bphid IN(13,14) THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as persalinan
                    ,SUM(CASE WHEN a.bphid IN(16,40) THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as obat
                    ,SUM(CASE WHEN a.bphid = 26 THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as facility
                    ,SUM(CASE WHEN a.bphid IN(27,32) THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) ELSE 0 END) as mcu
                    ,SUM(CASE WHEN a.bphid = 31 THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as paket
                    ,SUM(CASE WHEN a.bphid = 33 THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as darah
					          ,SUM(CASE WHEN a.bphid = 41 THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0)
					          WHEN a.bphid = 3 AND lower(a.description) LIKE '%ambulance%' THEN COALESCE(a.amount, 0) + COALESCE(a.potongan, 0) + COALESCE(a.discount, 0)  ELSE 0 END) as ambulance
                    ,SUM(CASE WHEN a.bphid = 42 THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as hemo
                    ,SUM(CASE WHEN a.bphid = 48 THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as rehab
                    ,SUM(CASE WHEN (a.bphid = 17 AND a.title != 'Rounding') AND a.bphid NOT IN (1,2,3,4,5,7,6,8,9,10,11,12,13,14,16,40,24,26,27,32,31,33,41,42,48) THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as biaya_lain
										,SUM(CASE WHEN a.bphid = 17 AND a.title = 'Rounding' THEN 0 ELSE COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) END) as subtotal
                    ,SUM(COALESCE(a.discount,0)) as disc
                    ,SUM(CASE WHEN a.bphid = 17 AND a.title = 'Rounding' THEN COALESCE(a.amount,0) + COALESCE(a.potongan,0) + COALESCE(a.discount,0) ELSE 0 END) as rounding
                    ,SUM(COALESCE(a.amount,0) + COALESCE(a.potongan,0)) as total
                    ,d.ifirm_id,d.ifirm_name as penjamin, string_agg(DISTINCT f.ifirm_name,',') as penjamin_tambahan,b.no_sep
										,g.name_real as nama_dokter, h.name_formal as dept,SUM(CASE WHEN a.bphid = 8 THEN 1 ELSE 0 END) as tot_visit,i.fgname as grup,j.fgname as grup_tambahan
										, ft.type_name, tpa.tpa_name
                    , CASE 
											WHEN d.insurance_coorporate_source = 'master_asuransi' THEN ftpa_mi.insurance_name
											ELSE ftpa_if.ifirm_name
										END AS firm_tpa
										, CASE 
											WHEN icr.corporate_source = 'insurance_firm' THEN corp_f.ifirm_name
											ELSE corp_m.coorporate_name
										END AS perusahaan
										, b.referrer_dr AS tipe_rujuk, b.referrer_name AS nama_rujuk, rd.deptname AS asal_rujuk
										, (CASE WHEN d.type_cob = 1 THEN 'COB Full Cover' WHEN d.type_cob = 2 THEN 'COB Partial Cover' ELSE '' END) AS type_cob
                    , CASE
                        -- PRIBADI
											  WHEN ft.type_name IS NULL AND b.ifirm_id IS NULL
											  THEN 'Pribadi'

											-- BPJS
											WHEN ft.type_name = 'BPJS' --AND b.ifirm_id = 1000
											THEN 'BPJS Kesehatan'

											-- PRIVATE INSURANCE
											WHEN ft.type_name = 'Asuransi'
												AND (ftpa_if.ifirm_name IS NOT NULL OR ftpa_mi.insurance_name IS NOT NULL)
												AND (b.coorperate_id IS NULL OR b.coorperate_id = 0)
											THEN 'Private Insurance'

											-- CORPORATE INSURANCE
											WHEN d.fgid IN (3,5,7) AND COALESCE(b.coorperate_id,0) != 2086 
											THEN 'Corporate Insurance'

											-- CORPORATE INSURANCE
											WHEN ft.type_name = 'Asuransi'
												AND (ftpa_if.ifirm_name IS NOT NULL OR ftpa_mi.insurance_name IS NOT NULL)
												AND (b.coorperate_id IS NOT NULL AND b.coorperate_id <> 0)
											THEN 'Coorporate Insurance'

											-- CORPORATE / GOVERNMENT
											WHEN ft.type_name = 'Perusahaan'
												--AND ftpa_if.ifirm_name IS NULL AND ftpa_mi.insurance_name IS NULL
												--AND (b.coorperate_id IS NOT NULL AND b.coorperate_id <> 0)
											THEN 'Coorporate/Government'

                        ELSE '-'
                      END AS tipe_sales
                    FROM bill_patient_row a
                    JOIN regpatient b ON (a.regpid = b.regpid)
                    JOIN person c ON (b.pid = c.pid)
                    LEFT JOIN insurance_firm d ON (b.ifirm_id = d.ifirm_id)
                    LEFT JOIN regpatient_insurance e ON (b.regpid = e.regpid AND e.ifirm_id <> b.ifirm_id)
                    LEFT JOIN insurance_firm f ON (e.ifirm_id = f.ifirm_id)
                    LEFT JOIN person g ON (b.doctor_id = g.pid)
                    LEFT JOIN department h ON (b.current_dept_nr = h.did)
                    LEFT JOIN firm_group i ON (COALESCE(d.fgid,1) = i.fgid)
                    LEFT JOIN firm_group j ON (f.fgid = j.fgid)
                    LEFT JOIN firm_type ft ON (d.ftid = ft.ftid)
                    LEFT JOIN mst_tpa tpa ON (d.tpa_id = tpa.mtid)
                    LEFT JOIN referrer_dept rd ON b.rdid = rd.rdid

                    -- S : Asuransi TPA
		    LEFT JOIN insurance_firm ftpa_if ON (d.insurance_coorporate = ftpa_if.ifirm_id AND d.insurance_coorporate_source = 'insurance_firm')
		    LEFT JOIN mst_insurance ftpa_mi ON (d.insurance_coorporate = ftpa_mi.mid AND d.insurance_coorporate_source = 'master_asuransi')
                    -- E : Asuransi TPA

                    -- S : Coorporate Insurance
                    LEFT JOIN insurance_corporate_rel icr ON (icr.ifirm_id = b.ifirm_id 
                        AND icr.corporate_ifirm_id = b.coorperate_id)
                    LEFT JOIN mst_coorporate_insurance corp_m ON (b.coorperate_id = corp_m.mcid 
                        AND (icr.corporate_source = 'mst_coorporate' OR icr.corporate_source IS NULL))
                    LEFT JOIN insurance_firm corp_f ON (b.coorperate_id = corp_f.ifirm_id 
                        AND icr.corporate_source = 'insurance_firm')
                    -- E: Coorporate Insurance

                    WHERE 1=1--b.is_inpatient IS TRUE
                    AND DATE(CASE WHEN b.current_dept_nr = 57 THEN b.reg_date ELSE b.discharge_date END) BETWEEN '$tgl1' AND '$tgl2'
                    AND is_discharged IS TRUE
                    $add_sql
                    GROUP BY i.fgname,j.fgname,g.name_real,h.name_formal,b.no_sep,d.ifirm_name,d.ifirm_id,c.name_real,b.regpid,a.bpid,b.kode_reg,b.no_reg,b.pid,DATE(b.reg_date),DATE(b.discharge_date), ft.type_name, tpa.tpa_name
                    , ftpa_if.ifirm_name, ftpa_mi.insurance_name, b.firm_tpa_source, corp_m.coorporate_name, corp_f.ifirm_name, icr.corporate_source
					          , b.referrer_dr, b.referrer_name, rd.deptname, d.type_cob, b.coorperate_id
                  )x
                  JOIN bill_patient aa ON (x.bpid = aa.bpid)
                  LEFT JOIN bill_patient_payment bb ON (aa.bpid = bb.bpid)
                  GROUP BY x.grup,x.grup_tambahan,x.nama_dokter,x.dept,x.tot_visit,x.no_sep,x.ifirm_id,x.penjamin,x.penjamin_tambahan,x.bpid,x.name_real,x.regpid,x.kode_reg,x.no_reg,x.pid,x.tgl_masuk,x.tgl_keluar
                  ,x.adm,x.alat,x.tdk,x.lab,x.rad,x.kamar,x.visit,x.operasi,x.persalinan
                  ,x.obat,x.facility,x.mcu,x.paket,x.darah,x.ambulance,x.hemo,x.rehab,x.biaya_lain,
                  x.subtotal,x.disc,x.rounding,x.total,x.type_name, x.tpa_name, x.firm_tpa, x.perusahaan, x.tipe_rujuk, x.nama_rujuk, x.asal_rujuk, x.type_cob, x.tipe_sales
                  )xx
		WHERE 1=1 $add_sql_xx
                GROUP BY xx.grup,xx.grup_tambahan,xx.nama_dokter,xx.dept,xx.no_sep,xx.penjamin,xx.penjamin_tambahan,xx.name_real,xx.regpid,xx.kode_reg,xx.no_reg,xx.pid,xx.tgl_masuk,xx.tgl_keluar,xx.type_name, xx.tpa_name, xx.firm_tpa, xx.perusahaan, xx.tipe_rujuk, xx.nama_rujuk, xx.asal_rujuk, xx.type_cob, xx.tipe_sales";
 
  //if($_SESSION['userdata']->pid == 1) $this->myprint_r($sql);

        $rs = $base->dbQuery($sql);

        if ($rs->EOF)
            $tpl->assign('row', '<tr><td colspan="15" align="center">Data Tidak Ditemukan</td></tr>');

        $no = 1;

        $tot_adm = 0;
		$tot_alat = 0;
		$tot_tdk = 0;
		$tot_lab = 0;
		$tot_rad = 0;
		$tot_kamar = 0;
		$tot_visit = 0;
		$tot_operasi = 0;
		$tot_persalinan = 0;
		$tot_obat = 0;
		$tot_facility = 0;
		$tot_mcu = 0;
		$tot_paket = 0;
		$tot_darah = 0;
		$tot_ambulance = 0;
		$tot_hemo = 0;
		$tot_rehab = 0;
		$tot_biaya_lain = 0;
		$tot_subtotal = 0;
		$tot_disc = 0;
		$tot_rounding = 0;
		$tot_total = 0;
		$tot_piutang = 0;
		$tot_piutang_tambahan = 0;
		$tot_piutang_karyawan = 0;
		$tot_diskon = 0;
		$tot_transfer = 0;
		$tot_cash = 0;
		$tot_dp = 0;
		$tot_credit_bca = 0;
		$tot_credit_bri = 0;
		$tot_credit_cimb = 0;
		$tot_credit_mandiri = 0;
		$tot_debet_bca = 0;
		$tot_debet_bri = 0;
		$tot_debet_cimb = 0;
		$tot_debet_mandiri = 0;
		$tot_multipayment = 0;
        while (!$rs->EOF) {

					$tgl_keluar =  $rs->fields['tgl_keluar'];

					if($tgl_keluar){
						$tgl_keluar = $dp->dbtstamp2stringina($rs->fields['tgl_keluar']);
					}else{
						$tgl_keluar = '';
					}

            $tpl->assignDynamic('row', array(
                'VNO'                   => $no++,
                'VNO_RM'                => $this->get_medical_record_id($rs->fields['pid']),
                'VNAMA_PASIEN'          => $rs->fields['name_real'],
                'VNO_REG'               => $rs->fields['kode_reg'].'-'.$rs->fields['no_reg'],
								'VPENJAMIN'             => $rs->fields['penjamin'],
                'VPENJAMIN_TAMBAHAN'    => $rs->fields['penjamin_tambahan'],
								'VGRUP'                 => $rs->fields['grup'],
                'VGRUP_TAMBAHAN'        => $rs->fields['grup_tambahan'],
                'VNO_SEP'               => $rs->fields['no_sep'],
								'VDOKTER'               => $rs->fields['nama_dokter'],
								'VDEPT'                 => $rs->fields['dept'],
								'VTOT_VISIT'            => $rs->fields['tot_visit'],
								'VTGL_MASUK'						=>  $dp->dbtstamp2stringina($rs->fields['tgl_masuk']),
								'VTGL_KELUAR'            =>  $tgl_keluar,
                'adm'               	=> $this->format_money($base, $rs->fields['adm']),
                'alat'               	=> $this->format_money($base, $rs->fields['alat']),
                'tdk'               	=> $this->format_money($base, $rs->fields['tdk']),
                'lab'               	=> $this->format_money($base, $rs->fields['lab']),
                'rad'               	=> $this->format_money($base, $rs->fields['rad']),
                'kamar'               	=> $this->format_money($base, $rs->fields['kamar']),
                'visit'               	=> $this->format_money($base, $rs->fields['visit']),
                'operasi'               => $this->format_money($base, $rs->fields['operasi']),
                'persalinan'          	=> $this->format_money($base, $rs->fields['persalinan']),
                'obat'               	=> $this->format_money($base, $rs->fields['obat']),
                'facility'             	=> $this->format_money($base, $rs->fields['facility']),
                'mcu'               	=> $this->format_money($base, $rs->fields['mcu']),
                'paket'               	=> $this->format_money($base, $rs->fields['paket']),
                'darah'               	=> $this->format_money($base, $rs->fields['darah']),
                'ambulance'            	=> $this->format_money($base, $rs->fields['ambulance']),
                'hemo'               	=> $this->format_money($base, $rs->fields['hemo']),
                'rehab'               	=> $this->format_money($base, $rs->fields['rehab']),
                'biaya_lain'   		 	=> $this->format_money($base, $rs->fields['biaya_lain']),
                'subtotal'             	=> $this->format_money($base, $rs->fields['subtotal']),
                'disc'              	=> $this->format_money($base, $rs->fields['disc']),
                'rounding'             	=> $this->format_money($base, $rs->fields['rounding']),
                'total'               	=> $this->format_money($base, $rs->fields['total']),
                'piutang'             	=> $this->format_money($base, $rs->fields['piutang']),
								'piutang_tambahan'      => $this->format_money($base, $rs->fields['piutang_tambahan']),
								'piutang_karyawan'      => $this->format_money($base, $rs->fields['piutang_karyawan']),
                'diskon'               	=> $this->format_money($base, $rs->fields['diskon']),
                'transfer'             	=> $this->format_money($base, $rs->fields['transfer']),
                'cash'               	=> $this->format_money($base, $rs->fields['cash']),
                'dp'       	        	=> $this->format_money($base, $rs->fields['dp']),
                'credit_bca'            => $this->format_money($base, $rs->fields['credit_bca']),
                'credit_bri'            => $this->format_money($base, $rs->fields['credit_bri']),
                'credit_cimb'           => $this->format_money($base, $rs->fields['credit_cimb']),
                'credit_mandiri'        => $this->format_money($base, $rs->fields['credit_mandiri']),
                'debet_bca'        	  	=> $this->format_money($base, $rs->fields['debet_bca']),
                'debet_bri'            	=> $this->format_money($base, $rs->fields['debet_bri']),
                'debet_cimb'            => $this->format_money($base, $rs->fields['debet_cimb']),
                'debet_mandiri'         => $this->format_money($base, $rs->fields['debet_mandiri']),
				'multipayment'         => $this->format_money($base, $rs->fields['multipayment']),
				'VSALES_TYPE'                 => $rs->fields['sales_type'],
                'VSALES_TYPE_TAMBAHAN'        => $rs->fields['sales_type_tambahan'],
				'VPASIEN_TYPE'			=> $rs->fields['type_name'],
				'VTPA_NAME'			=> $rs->fields['tpa_name'],
				'VFIRM_TPA'			=> $rs->fields['firm_tpa'],
				'VPERUSAHAAN'			=> $rs->fields['perusahaan'],
				'VTIPE_RUJUK'			=> $rs->fields['tipe_rujuk'],
				'VNAMA_RUJUK'			=> $rs->fields['nama_rujuk'],
				'VASAL_RUJUK'			=> $rs->fields['asal_rujuk'],
				'VTYPE_COB'				=> $rs->fields['type_cob'],
        'VTIPE_SALES' => $rs->fields['tipe_sales'],  
            ));

            $tot_adm += $rs->fields['adm'];
			$tot_alat += $rs->fields['alat'];
			$tot_tdk += $rs->fields['tdk'];
			$tot_lab += $rs->fields['lab'];
			$tot_rad += $rs->fields['rad'];
			$tot_kamar += $rs->fields['kamar'];
			$tot_visit += $rs->fields['visit'];
			$tot_operasi += $rs->fields['operasi'];
			$tot_persalinan += $rs->fields['persalinan'];
			$tot_obat += $rs->fields['obat'];
			$tot_facility += $rs->fields['facility'];
			$tot_mcu += $rs->fields['mcu'];
			$tot_paket += $rs->fields['paket'];
			$tot_darah += $rs->fields['darah'];
			$tot_ambulance += $rs->fields['ambulance'];
			$tot_hemo += $rs->fields['hemo'];
			$tot_rehab += $rs->fields['rehab'];
			$tot_biaya_lain += $rs->fields['biaya_lain'];
			$tot_subtotal += $rs->fields['subtotal'];
			$tot_disc += $rs->fields['disc'];
			$tot_rounding += $rs->fields['rounding'];
			$tot_total += $rs->fields['total'];
			$tot_piutang += $rs->fields['piutang'];
			$tot_piutang_tambahan += $rs->fields['piutang_tambahan'];
			$tot_piutang_karyawan += $rs->fields['piutang_karyawan'];
			$tot_diskon += $rs->fields['diskon'];
			$tot_transfer += $rs->fields['transfer'];
			$tot_cash += $rs->fields['cash'];
			$tot_dp += $rs->fields['dp'];
			$tot_credit_bca += $rs->fields['credit_bca'];
			$tot_credit_bri += $rs->fields['credit_bri'];
			$tot_credit_cimb += $rs->fields['credit_cimb'];
			$tot_credit_mandiri += $rs->fields['credit_mandiri'];
			$tot_debet_bca += $rs->fields['debet_bca'];
			$tot_debet_bri += $rs->fields['debet_bri'];
			$tot_debet_cimb += $rs->fields['debet_cimb'];
			$tot_debet_mandiri += $rs->fields['debet_mandiri'];
			$tot_multipayment += $rs->fields['multipayment'];

            $tpl->parseConcatDynamic('row');
            $rs->MoveNext();
        }


        $this->_infors($base, $tpl);

				$sql_tipe = "SELECT 'Rawat Jalan' as name, 'f' as id UNION ALL SELECT 'Rawat Inap' as name, 't' as id ORDER BY name ASC";
        $rs_tipe = $base->dbQuery($sql_tipe);
        $cb_tipe = $rs_tipe->getMenu2('is_inpatient',$is_inpatient,false,false,0,"class='textboxt' id='is_inpatient'");

				$sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION
                    SELECT ifirm_name, ifirm_id FROM insurance_firm
                    ORDER BY ifirm_name";
        $rsf = $base->dbquery($sqlf);
        $cb_firm = $rsf->getMenu2('ifirm_id',$ifirm_id,true,false,0,"class='textboxt' id='ifirm_id'");

				$sqlg = " SELECT fgname, fgid FROM firm_group
                    ORDER BY fgname";
        $rsg = $base->dbquery($sqlg);
        $cb_grup = $rsg->getMenu2('fgid',$fgid,true,true,0,"class='textboxt' id='fgid'");

	$rs_tipe_sales = $base->dbQuery("
                SELECT 'Pribadi' AS id, 'Pribadi' AS name
                UNION ALL
                SELECT 'BPJS Kesehatan' AS id, 'BPJS Kesehatan' AS name
                UNION ALL
                SELECT 'Private Insurance' AS id, 'Private Insurance' AS name
                UNION ALL
                SELECT 'Corporate Insurance' AS id, 'Corporate Insurance' AS name
                UNION ALL
		SELECT 'Corporate/Government' AS id, 'Corporate/Government' AS name");
	$cb_tipe_sales = $rs_tipe_sales->getMenu2('tipe_sales', $tipe_sales, true, false, 0, 'class="textbox"');

        $tpl->assign(array(
            'TITLE'                 => ('Laporan Pendapatan dan Tipe Sales'),
						'CB_TIPE'               => $cb_tipe,
						'CB_FIRM'								=> $cb_firm,
						'CB_GRUP'								=> $cb_grup,
            'VTGL1'                 => $tgl1,
            'VTGL2'                 => $tgl2,
						'VFGID_JADI'						=> $fgid_jadi,
            'tot_adm'              	=> $this->format_money($base, $tot_adm),
            'tot_alat'              => $this->format_money($base, $tot_alat),
            'tot_tdk'              	=> $this->format_money($base, $tot_tdk),
            'tot_lab'              	=> $this->format_money($base, $tot_lab),
            'tot_rad'              	=> $this->format_money($base, $tot_rad),
            'tot_kamar'             => $this->format_money($base, $tot_kamar),
            'tot_visit'             => $this->format_money($base, $tot_visit),
            'tot_operasi'           => $this->format_money($base, $tot_operasi),
            'tot_persalinan'   		=> $this->format_money($base, $tot_persalinan),
            'tot_obat'              => $this->format_money($base, $tot_obat),
            'tot_facility'          => $this->format_money($base, $tot_facility),
            'tot_mcu'               => $this->format_money($base, $tot_mcu),
            'tot_paket'             => $this->format_money($base, $tot_paket),
            'tot_darah'             => $this->format_money($base, $tot_darah),
            'tot_ambulance'    		=> $this->format_money($base, $tot_ambulance),
            'tot_hemo'              => $this->format_money($base, $tot_hemo),
            'tot_rehab'             => $this->format_money($base, $tot_rehab),
            'tot_biaya_lain'        => $this->format_money($base, $tot_biaya_lain),
            'tot_subtotal'          => $this->format_money($base, $tot_subtotal),
            'tot_disc'              => $this->format_money($base, $tot_disc),
            'tot_rounding'          => $this->format_money($base, $tot_rounding),
            'tot_total'             => $this->format_money($base, $tot_total),
            'tot_piutang'           => $this->format_money($base, $tot_piutang),
						'tot_piutang_tambahan'  => $this->format_money($base, $tot_piutang_tambahan),
						'tot_piutang_karyawan'  => $this->format_money($base, $tot_piutang_karyawan),
            'tot_diskon'            => $this->format_money($base, $tot_diskon),
            'tot_transfer'          => $this->format_money($base, $tot_transfer),
            'tot_cash'              => $this->format_money($base, $tot_cash),
            'tot_dp'                => $this->format_money($base, $tot_dp),
            'tot_credit_bca'        => $this->format_money($base, $tot_credit_bca),
            'tot_credit_bri'        => $this->format_money($base, $tot_credit_bri),
            'tot_credit_cimb'       => $this->format_money($base, $tot_credit_cimb),
            'tot_credit_mandiri'    => $this->format_money($base, $tot_credit_mandiri),
            'tot_debet_bca'         => $this->format_money($base, $tot_debet_bca),
            'tot_debet_bri'         => $this->format_money($base, $tot_debet_bri),
            'tot_debet_cimb'        => $this->format_money($base, $tot_debet_cimb),
            'tot_debet_mandiri'     => $this->format_money($base, $tot_debet_mandiri),
						'tot_multipayment'      => $this->format_money($base, $tot_multipayment),
            'SID'                   => MYSID,
						'VTGL1'                 => $tgl1,
            'VTG1'                  => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
            'VTGL2'                 => $tgl2,
            'VTG2'                  => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),

	    'NORM' => $norm,
	    'NAMA_PASIEN' => $nama_pasien,
	    'NOREG' => $noreg,
	    'CB_TIPE_SALES' => $cb_tipe_sales,
        ));

        $this->tpl = $tpl;
    } /*}}}*/

}
?>
