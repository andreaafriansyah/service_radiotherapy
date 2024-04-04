<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2006-11-10 12:47:26
 * Showing main App finance_custom_report
 *
*/

class finance_custom_report extends modules
{
  var $tpl = "";
  var $modname = "Finance Custom Report";
  var $pesan = "";

	var $msg = '';

  //parameter 'base' is a caller class that extends base class
    function finance_custom_report(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("finance_custom_report: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("finance_custom_report: no submenu '$submenu' function");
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
    else return $this->sub_analysis_report($base);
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


  function sub_finance_custom_report_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->defineDynamicBlock('lst');

    $tpl->Assign('SUBMODULE',$base->getLang($this->modname));
    $menus = array(
      $base->getLang('Analysis Report') => '?mod=finance_custom_report&cmd=analysis_report&' . MYSID,
      //$base->getLang('Variance Report 2') => '?mod=finance_custom_report&cmd=variance_report2&' . MYSID,
    );

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl = $tpl;

  }/*}}}*/

  function sub_analysis_report ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('analysis_report_main.html');
    $ynow = date('Y');
    $base->db->debug = false;
    $sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
            FROM gl_period ";
    $rs = $base->dbQuery($sql);
    while (!$rs->EOF)
    {
      $sel = '';
      $i = $rs->fields['thn'];
      if ($i == $ynow) $sel = 'selected';
      $ryear .= "<option value='$i' $sel>$i</option>";
      $rs->moveNext();
    }
    $mnow = date('m');
    for ($i=1; $i<=12;$i++)
    {
      $sel = '';
      if ($i == $mnow) $sel = 'selected';
      $rmonth .= "<option value='$i' $sel>$i</option>";
    }

    $kode_gk = $this->get_var('kode_gk');
    $sql = "SELECT DISTINCT b.otoritas_d,b.kode_otoritas_d 
      FROM mst_otoritas_d b 
      ORDER BY b.otoritas_d";
    $rs = $base->dbquery($sql);
    $tpl->Assign('DEPT',$rs->getMenu2('kode_gk',$kode_gk,true,false,'class=textbox'));

    $coaid = $this->get_var('coaid');
    $sql = "SELECT DISTINCT b.coacode||' '||b.coaname,b.coaid
        FROM mst_kel_brg a, gl_coa b 
        WHERE a.coa_inv=b.coaid AND a.coa_unbill IS NOT NULL
        ORDER BY b.coacode||' '||b.coaname";
    $rs = $base->dbquery($sql);
    $tpl->Assign('COA',$rs->getMenu2('coaid',$coaid,true,false,'class=textbox'));

    $tpl->Assign(array(
      'VSTGL'   => $this->get_var('stardate',date('d-m-Y')),
      'VETGL'   => $this->get_var('enddate',date('d-m-Y')),
      'SRYEAR'   => $ryear,
      'SRMONTH'  => $rmonth,
      'SPERIOD'  => $glperiods,
      'START_COA' => $start_coa,
      'END_COA' => $end_coa,
      'SID'      => MYSID,
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_report_revenue_treatment_inpatient ($base)/*{{{*/
  {
    set_time_limit(0);
    $tpl = $base->_get_tpl('analysis_report_rev_treatment_ip.html');

    $tpl->defineDynamicBlock(array('row','rew','riw','raw'));
    $this->_fill_static_report($base,$tpl);
    $ryear = intval($this->get_var('ryear',date('Y')));
    $rmonth = intval($this->get_var('rmonth',date('m')));
    $tbtype = $this->get_var('tbtype');

    if ($rmonth == 1)
    {
      $prevyear = $this->get_var('ryear')-1;
      $prevmonth = 12;
    }
    else
    {
      $prevyear = $this->get_var('ryear');
      $prevmonth = $this->get_var('rmonth')-1;
    }

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=revenue_by_treatment_ip'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
      $tpl->defineDynamicBlock(array('apus'));
      $tpl->Assign('apus','');
    }

    
    //========QUERY PREVIOUS MONTH/*{{{*/

    $sql0 = "SELECT * FROM
      (
       SELECT get_bill_group(a.bpid) AS fgroup,count(a.bpid) AS jml,
       SUM(CASE WHEN b.ifirm_id IS NULL THEN a.total_amount ELSE a.total_amount+a.total_discount END) AS total_bill,
       SUM(date_trunc('day',b.discharge_date-b.reg_date)) AS los
       FROM bill_patient a, regpatient b
       WHERE date_part('month',a.bill_date)=$prevmonth AND date_part('year',a.bill_date)=$prevyear
       AND a.regpid=b.regpid AND b.is_inpatient='t'
       GROUP BY fgroup
      ) a,
    (
     SELECT get_bill_group(a.bpid) AS fgroup,
     SUM(coalesce(c.cost_dr,0)+coalesce(c.amount_other,0)) AS cogs
     FROM bill_patient a, regpatient b, bill_patient_row c
     WHERE date_part('month',a.bill_date)=$prevmonth AND date_part('year',a.bill_date)=$prevyear
     AND a.regpid=b.regpid AND b.is_inpatient='t' AND a.bpid=c.bpid
     GROUP BY fgroup
    ) b
      WHERE a.fgroup=b.fgroup
      ORDER BY a.fgroup DESC";

    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs0 = $base->db->CacheFlush($sql0);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$prevmonth,2,$prevyear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }
    $rs0 = $base->db->CacheExecute($cache_expired,$sql0);

    $i0 = 0;
    $arr_groups = array();
    while (!$rs0->EOF)
    {
      $i0++;
      $arr_groups[$rs0->fields['fgroup']] = 1;
      //Revenue amount based on type of treatment - Inpatient             
      $total_bill0 += $rs0->fields['total_bill'];
      $cogs0 += $rs0->fields['cogs'];
      $jml0 += $rs0->fields['jml'];
      $arr0 = explode(' ',$rs0->fields['los']);
      $los0 += $arr0[0];

      //average of above
      $tot_ainp0[$rs0->fields['fgroup']] = $arr0[0]/$rs0->fields['jml'];
      $ainp0 += $tot_ainp0[$rs0->fields['fgroup']];
      $tot_abill0[$rs0->fields['fgroup']] = $rs0->fields['total_bill']/$rs0->fields['jml'];
      $abill0 += $tot_abill0[$rs0->fields['fgroup']];
      $tot_agross0[$rs0->fields['fgroup']] = $rs0->fields['cogs']/$rs0->fields['jml'];
      $agross0 += $tot_agross0[$rs0->fields['fgroup']];
      $anumpat0 += (($rs0->fields['total_bill']/$rs0->fields['jml'])-($rs0->fields['cogs']/$rs0->fields['jml']));
      $adays0 += ((($rs0->fields['total_bill']/$rs0->fields['jml'])-($rs0->fields['cogs']/$rs0->fields['jml']))/($rs0->fields['total_bill']/$rs0->fields['jml']))*100;

      $rs0->moveNext();
    }

    if ($i0 == 0)
    {
      $i0 = 1;
    }


    //========END PREVIOUS MONTH/*}}}*/


    

    $sql = "SELECT * FROM
      (
       SELECT get_bill_group(a.bpid) AS fgroup,count(a.bpid) AS jml,
       SUM(CASE WHEN b.ifirm_id IS NULL THEN a.total_amount ELSE a.total_amount+a.total_discount END) AS total_bill,
       SUM(date_trunc('day',b.discharge_date-b.reg_date)) AS los
       FROM bill_patient a, regpatient b
       WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
       AND a.regpid=b.regpid AND b.is_inpatient='t'
       GROUP BY fgroup
      ) a,
    (
     SELECT get_bill_group(a.bpid) AS fgroup,
     SUM(coalesce(c.cost_dr,0)+coalesce(c.amount_other,0)) AS cogs
     FROM bill_patient a, regpatient b, bill_patient_row c
     WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
     AND a.regpid=b.regpid AND b.is_inpatient='t' AND a.bpid=c.bpid
     GROUP BY fgroup
    ) b
      WHERE a.fgroup=b.fgroup
      ORDER BY a.fgroup DESC";

    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    $rs = $base->db->CacheExecute($cache_expired,$sql);

    $i = 0;
    while (!$rs->EOF)
    {
      $i++;
      $arr_groups[$rs->fields['fgroup']] = 2;
      
      //Revenue amount based on type of treatment - Inpatient             
      $total_bill += $rs->fields['total_bill'];
      $cogs += $rs->fields['cogs'];
      $jml += $rs->fields['jml'];
      $arr = explode(' ',$rs->fields['los']);
      $los += $arr[0];
      $tpl->assignDynamic('row',array(
        'GROUP' => $rs->fields['fgroup'],
        'BILL' => $this->format_money($base,$rs->fields['total_bill']),
        'COGS' => $this->format_money($base,$rs->fields['cogs']),
        'GROSS' => $this->format_money($base,$rs->fields['total_bill']-$rs->fields['cogs']),
        'NUMPAT' => $rs->fields['jml'],
        'DAYS' => $arr[0],
      ));
      $tpl->parseConcatDynamic('row');

      //average of above
      $tot_ainp = $arr[0]/$rs->fields['jml'];
      $ainp += $tot_ainp;
      $tot_abill = $rs->fields['total_bill']/$rs->fields['jml'];
      $abill += $tot_abill;
      $tot_agross = $rs->fields['cogs']/$rs->fields['jml'];
      $agross += $tot_agross;
      $anumpat += (($rs->fields['total_bill']/$rs->fields['jml'])-($rs->fields['cogs']/$rs->fields['jml']));
      $adays += ((($rs->fields['total_bill']/$rs->fields['jml'])-($rs->fields['cogs']/$rs->fields['jml']))/($rs->fields['total_bill']/$rs->fields['jml']))*100;

      $tpl->assignDynamic('rew',array(
        'GROUP' => $rs->fields['fgroup'],
        'BILL' => round($tot_ainp,2),
        'COGS' => $this->format_money($base,$tot_abill),
        'GROSS' => $this->format_money($base,$tot_agross),
        'NUMPAT' => $this->format_money($base,($tot_abill-$tot_agross)),
        'DAYS' => round((($tot_abill-$tot_agross)/$tot_abill)*100,2) . '%',
      ));
      $tpl->parseConcatDynamic('rew');

      //Comparison between prior month - Inpatient
      $tpl->assignDynamic('riw',array(
        'GROUP' => $rs->fields['fgroup'],
        'INPAT0' => round($tot_ainp,2),
        'INPAT1' => round($tot_ainp0[$rs->fields['fgroup']],2),
        'BILL0' => $this->format_money($base,$tot_abill),
        'BILL1' => $this->format_money($base,$tot_abill0[$rs->fields['fgroup']]),
        'GROSS0' => $this->format_money($base,$tot_agross),
        'GROSS1' => $this->format_money($base,$tot_agross0[$rs->fields['fgroup']]),
        'PGROS' => round((($tot_abill-$tot_agross)/$tot_abill)*100,2) . '%',
      ));
      $tpl->parseConcatDynamic('riw');

      
      $rs->moveNext();
    }

    //cek bila ada data di previous month yg ga ada di current month
    $old_data_exists = false;
    foreach ($arr_groups as $k=>$v)
    {
      if ($v == 2)
      {
        continue;
      }
      $old_data_exists = true;
      //Comparison between prior month - Inpatient
      $tpl->assignDynamic('riw',array(
        'GROUP' => $rs->fields['fgroup'],
        'INPAT0' => 0,
        'INPAT1' => round($tot_ainp0[$k],2),
        'BILL0' => 0,
        'BILL1' => $this->format_money($base,$tot_abill0[$k]),
        'GROSS0' => 0,
        'GROSS1' => $this->format_money($base,$tot_agross0[$k]),
        'PGROS' => 0,
      ));
      $tpl->parseConcatDynamic('riw');
    }

    
    if ($i==0)
    {
      $tpl->Assign(array(
        'row' => '',
        'rew' => '',
      ));
      
      if(!$old_data_exists)
      {
        $tpl->Assign(array(
          'riw' => '',
        ));
      }
      $i = 1;
    }

    $tpl->assign(array(
      'GROUP' => '',
      'BILL' => $this->format_money($base,$total_bill),
      'COGS' => $this->format_money($base,$cogs),
      'GROSS' => $this->format_money($base,$total_bill-$cogs),
      'NUMPAT' => $jml,
      'DAYS' => $los,
      //
      'BILL2' => round($ainp/$i,2),
      'COGS2' => $this->format_money($base,$abill/$i),
      'GROSS2'  => $this->format_money($base,$agross/$i),
      'NUMPAT2' => $this->format_money($base,$anumpat/$i),
      'DAYS2' => round($adays/$i,2).'%',
      //
      'TINPAT0' => round($ainp/$i,2),
      'TINPAT1' => round($ainp0/$i0,2),
      'TBILL0' => $this->format_money($base,$abill/$i),
      'TGROSS0'  => $this->format_money($base,$agross/$i),
      'TBILL1' => $this->format_money($base,$abill0/$i0),
      'TGROSS1'  => $this->format_money($base,$agross0/$i0),
      'TPGROS' => round($adays/$i,2).'%',

    ));

    $all_arr = array();

    //==========QUERY PREVIOUS MONTH/*{{{*/

    $sql = "SELECT get_bill_group_doctor(a.bpid) AS fgroup,count(a.bpid) AS jml
       FROM bill_patient a, regpatient b
       WHERE date_part('month',a.bill_date)=$prevmonth AND date_part('year',a.bill_date)=$prevyear
       AND a.regpid=b.regpid AND b.is_inpatient='t'
       GROUP BY fgroup ORDER BY fgroup DESC";

    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$prevmonth,2,$prevyear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;

    $rs = $base->db->CacheExecute($cache_expired,$sql);

    $arr0 = array();
    while (!$rs->EOF)
    {
      $tes0 = explode('@',$rs->fields['fgroup']);
      //standar == type A
      if ($tes0[1]==1) $tes0[1] = 2;

      $all_arr[$tes0[0]] = 1;

      $arr0[$tes0[0]][$tes0[1]] += $rs->fields['jml'];
      $rs->moveNext();
    }



    //==========END PREVIOUS MONTH/*}}}*/


    $sql = "SELECT get_bill_group_doctor(a.bpid) AS fgroup,count(a.bpid) AS jml
       FROM bill_patient a, regpatient b
       WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
       AND a.regpid=b.regpid AND b.is_inpatient='t'
       GROUP BY fgroup ORDER BY fgroup DESC";

    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;

    $rs = $base->db->CacheExecute($cache_expired,$sql);

    $arr = array();
    while (!$rs->EOF)
    {
      $tes = explode('@',$rs->fields['fgroup']);
      //standar == type A
      if ($tes[1]==1) $tes[1] = 2;
      
      $all_arr[$tes[0]] = 1;

      $arr[$tes[0]][$tes[1]] += $rs->fields['jml'];
      $rs->moveNext();
    }

    $tots = array();
    $tots['TODA0'] = 0;
    $tots['TODB0'] = 0;
    $tots['TODC0'] = 0;
    $tots['TODA1'] = 0;
    $tots['TODB1'] = 0;
    $tots['TODC1'] = 0;

    foreach ($all_arr as $k=>$v)
    {
      $tots['TODA0'] += intval($arr[$k][2]);
      $tots['TODB0'] += intval($arr[$k][3]);
      $tots['TODC0'] += intval($arr[$k][4]);
      $tots['TODA1'] += intval($arr0[$k][2]);
      $tots['TODB1'] += intval($arr0[$k][3]);
      $tots['TODC1'] += intval($arr0[$k][4]);
      $tpl->assignDynamic('raw',array(
        'FG' => $k,
        'ODA0' => intval($arr[$k][2]),
        'ODB0' => intval($arr[$k][3]),
        'ODC0' => intval($arr[$k][4]),
        'ODA1' => intval($arr0[$k][2]),
        'ODB1' => intval($arr0[$k][3]),
        'ODC1' => intval($arr0[$k][4]),
      ));
      $tpl->parseConcatDynamic('raw');
    }

    if (count($all_arr)<1)
    {
      $tpl->Assign('raw','');
    }

    $tpl->Assign($tots);






    //langsung aja
    $tpl->echoParsedPage();exit;
    //$this->tpl = $tpl;
  }/*}}}*/

  function sub_report_page2_inpatient ($base)/*{{{*/
  {
    //$base->db->debug = true;
    set_time_limit(0);
    $tpl = $base->_get_tpl('analysis_report_page2.html');

    $tpl->defineDynamicBlock(array('row','rew','riw','raw'));
    $this->_fill_static_report($base,$tpl);
    $ryear = intval($this->get_var('ryear',date('Y')));
    $rmonth = intval($this->get_var('rmonth',date('m')));
    $tbtype = $this->get_var('tbtype');

    if ($rmonth == 1)
    {
      $prevyear = $this->get_var('ryear')-1;
      $prevmonth = 12;
    }
    else
    {
      $prevyear = $this->get_var('ryear');
      $prevmonth = $this->get_var('rmonth')-1;
    }

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=analysis_report_page2_ip'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
      $tpl->defineDynamicBlock(array('apus'));
      $tpl->Assign('apus','');
    }


    //==========Top revenue generator - Inpatient/*{{{*/

    $sql = "SELECT * FROM
       (SELECT c.nama,c.pid,
       SUM(coalesce(d.cost_dr,0)+coalesce(d.amount_other,0)) AS cogs
       FROM bill_patient a, regpatient b, list_dokter c, bill_patient_row d
       WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
       AND a.regpid=b.regpid AND b.is_inpatient='t' AND b.doctor_id=c.pid
       AND a.bpid=d.bpid
       GROUP BY c.nama,c.pid
       ) m,
       (SELECT SUM(CASE WHEN y.ifirm_id IS NULL THEN z.total_amount ELSE z.total_amount+z.total_discount END) AS total_bill,count(z.bpid) AS jml, y.doctor_id FROM bill_patient z, regpatient y
       WHERE date_part('month',z.bill_date)=$rmonth AND
       date_part('year',z.bill_date)=$ryear AND y.regpid=z.regpid
       AND y.is_inpatient='t'
       GROUP BY y.doctor_id) n
          WHERE m.pid=n.doctor_id
          ORDER BY jml DESC";

    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    $rs = $base->db->CacheExecute($cache_expired,$sql);

    $tot_rev = $tot_profit = $tot_cogs = $tot_jml = 0;
    $arr = array();
    
    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }
    
    while (!$rs->EOF)
    {
      $tot_rev += $rs->fields['total_bill'];
      $profit = $rs->fields['total_bill']-$rs->fields['cogs'];
      $tot_profit += $profit;
      $tot_cogs += $rs->fields['cogs'];
      $tot_jml += $rs->fields['jml'];

      $arr[] = array(
        'DOCTOR'  => $rs->fields['nama'],
        'NUMPAT'  => $rs->fields['jml'],
        'REV'  => $rs->fields['total_bill'],
        'COS'  => $rs->fields['cogs'],
        'PROFIT'  => $profit,
        'PERSEN'  => round(($profit/$rs->fields['total_bill'])*100,2).'%',
      );
      $rs->moveNext();
    }

    $tot_prev = $tot_pgros = 0;
    foreach ($arr as $k=>$v)
    {
      $tot_prev += ($v['PROFIT']/$tot_profit)*100;
      $tot_pgros += ($v['PROFIT']/($tot_profit-$tot_cogs))*100;
      $tpl->assignDynamic('row',$v);
      $tpl->assignDynamic('row',array(
        'PROFIT'  => $this->format_money($base,$v['PROFIT']),
        'COS' => $this->format_money($base,$v['COS']),
        'REV' => $this->format_money($base,$v['REV']),
        'PREV'  => round(($v['PROFIT']/$tot_profit)*100,2)."%",
        'PGROS' => round(($v['PROFIT']/($tot_profit-$tot_cogs))*100,2)."%",
      ));
      $tpl->parseConcatDynamic('row');

    }

    $tpl->assign(array(
      'NUMPAT'  => $tot_jml,
      'COS' => $this->format_money($base,$tot_cogs),
      'REV' => $this->format_money($base,$tot_rev),
      'PROFIT'  => $this->format_money($base,$tot_profit),
      'PERSEN' => '',
      'PREV'  => round($tot_prev)."%",
      'PGROS' => round($tot_pgros)."%",
    ));

    
    //==========END Top revenue generator - Inpatient/*}}}*/

    //========Revenue amount based on specialization - Inpatient/*{{{*/
    
    //========QUERY PREVIOUS MONTH/*{{{*/

    $sql0 = "SELECT * FROM
      (
       SELECT get_bill_group(a.bpid) AS fgroup,count(a.bpid) AS jml,
       SUM(CASE WHEN b.ifirm_id IS NULL THEN a.total_amount ELSE a.total_amount+a.total_discount END) AS total_bill,
       SUM(date_trunc('day',b.discharge_date-b.reg_date)) AS los
       FROM bill_patient a, regpatient b
       WHERE date_part('month',a.bill_date)=$prevmonth AND date_part('year',a.bill_date)=$prevyear
       AND a.regpid=b.regpid AND b.is_inpatient='t'
       GROUP BY fgroup
      ) a,
    (
     SELECT get_bill_group(a.bpid) AS fgroup,
     SUM(coalesce(c.cost_dr,0)+coalesce(c.amount_other,0)) AS cogs
     FROM bill_patient a, regpatient b, bill_patient_row c
     WHERE date_part('month',a.bill_date)=$prevmonth AND date_part('year',a.bill_date)=$prevyear
     AND a.regpid=b.regpid AND b.is_inpatient='t' AND a.bpid=c.bpid
     GROUP BY fgroup
    ) b
      WHERE a.fgroup=b.fgroup
      ORDER BY a.fgroup DESC";

    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs0 = $base->db->CacheFlush($sql0);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$prevmonth,2,$prevyear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }
    $rs0 = $base->db->CacheExecute($cache_expired,$sql0);

    $i0 = 0;
    $arr_groups = $arr0 = array();
    while (!$rs0->EOF)
    {
      $i0++;
      $key = $this->_group_to_department($rs0->fields['fgroup']);
      $arr_groups[$key] = 1;
      $arr0[$key]['total_bill'] += $rs0->fields['total_bill'];
      $arr0[$key]['cogs'] += $rs0->fields['cogs'];

      $rs0->moveNext();
    }

    if ($i0 == 0)
    {
      $i0 = 1;
    }


    //========END PREVIOUS MONTH/*}}}*/

    $sql = "SELECT * FROM
      (
       SELECT get_bill_group(a.bpid) AS fgroup,count(a.bpid) AS jml,
       SUM(CASE WHEN b.ifirm_id IS NULL THEN a.total_amount ELSE a.total_amount+a.total_discount END) AS total_bill,
       SUM(date_trunc('day',b.discharge_date-b.reg_date)) AS los
       FROM bill_patient a, regpatient b
       WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
       AND a.regpid=b.regpid AND b.is_inpatient='t'
       GROUP BY fgroup
      ) a,
    (
     SELECT get_bill_group(a.bpid) AS fgroup,
     SUM(coalesce(c.cost_dr,0)+coalesce(c.amount_other,0)) AS cogs
     FROM bill_patient a, regpatient b, bill_patient_row c
     WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
     AND a.regpid=b.regpid AND b.is_inpatient='t' AND a.bpid=c.bpid
     GROUP BY fgroup
    ) b
      WHERE a.fgroup=b.fgroup
      ORDER BY a.fgroup DESC";

    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    $rs = $base->db->CacheExecute($cache_expired,$sql);
    //echo "Data created: ".$rs->timeCreated."<br>\r\n";


    $arr = $arr_total2 = array();
    
    while (!$rs->EOF)
    {
      $key = $this->_group_to_department($rs->fields['fgroup']);
      $arr_groups[$key] = 2;
      $arr[$key]['total_bill'] += $rs->fields['total_bill'];
      $arr[$key]['cogs'] += $rs->fields['cogs'];
      
      $arr_total2['BILL2'] += $rs->fields['total_bill'];
      $arr_total2['COS2'] += $rs->fields['cogs'];
      

      $rs->moveNext();
    }
    $arr_total2['GROS'] = $arr_total2['BILL2'] - $arr_total2['COS2'];
    //summary
    foreach ($arr_total2 as $k=>$v)
    {
      $tpl->Assign($k,$this->format_money($base,$v));
    }
    $tpl->Assign('PER',round(($arr_total2['GROS']/$arr_total2['BILL2'])*100,2).'%');

    //parse
    if (count($arr)<1)
    {
      $tpl->Assign('rew','');
    }
    foreach ($arr as $k=>$v)
    {
      $gros = $v['total_bill'] - $v['cogs'];
      $tpl->assignDynamic('rew',array(
        'DEPT' => $k,
        'BILL' => $this->format_money($base,$v['total_bill']),
        'COS' => $this->format_money($base,$v['cogs']),
        'GROS' => $this->format_money($base,$gros),
        'PER' => round(($gros/$v['total_bill'])*100,2).'%',
      ));
      $tpl->parseConcatDynamic('rew');
    }




    
    //========END Revenue amount based on specialization - Inpatient/*}}}*/
      
    //========Comparison on total bill amount/*{{{*/

    //data sudah ada di atas ...
    foreach ($arr_groups as $k=>$v)
    {
      $BILL3 += $arr[$k]['total_bill'];
      $BILL4 += $arr0[$k]['total_bill'];
      $tpl->assignDynamic('riw',array(
        'DEPT'  => $k,
        'BILL3'  => $this->format_money($base,$arr[$k]['total_bill']),
        'BILL4'  => $this->format_money($base,$arr0[$k]['total_bill']),
        'DIFF'  => round((($arr[$k]['total_bill']-$arr0[$k]['total_bill'])/$arr0[$k]['total_bill'])*100,2).'%',
      ));
      $tpl->parseConcatDynamic('riw');
    }
    //summary
    $tpl->Assign(array(
      'BILL5' => $this->format_money($base,$BILL3),
      'BILL6' => $this->format_money($base,$BILL4),
      'DIFF'  => '',
    ));
    
    //========end Comparison on total bill amount/*}}}*/

    //=======Revenue amount based on type of revenue/*{{{*/

    //===previous month
    $sql = "SELECT d.bphid,d.hdrname,
         SUM(c.potongan+c.amount) AS amount,
         SUM(coalesce(c.cost_dr,0)) AS cost_dr,
         SUM(coalesce(c.amount_other,0)) AS amount_other,
         SUM(coalesce(c.sales_rs,0)) AS sales_rs
         FROM bill_patient a, regpatient b, bill_patient_row c
         LEFT JOIN bill_patient_header d ON (c.bphid=d.bphid)
         WHERE date_part('month',a.bill_date)=$prevmonth 
         AND date_part('year',a.bill_date)=$prevyear
         AND a.regpid=b.regpid AND b.is_inpatient='t' AND a.bpid=c.bpid
         AND c.bphid=d.bphid
         GROUP BY d.bphid,d.hdrname
         ORDER BY amount DESC";
         
    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$prevmonth,2,$prevyear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);

    $tot_gros0 = $tot_bill0 = $tot_cogs0 = $tot_hos0 = $tot_doc0 = 0;
    while (!$rs->EOF)
    {
      $cogs = $rs->fields['cost_dr'] + $rs->fields['amount_other'];
      $hos = $rs->fields['amount'] - $rs->fields['cost_dr'];
      $gros = $rs->fields['amount'] - $cogs;
      
      $tot_gros0 += $gros;
      $tot_bill0 += $rs->fields['amount'];
      $tot_cogs0 += $cogs;
      $tot_hos0 += $hos;
      $tot_doc0 += $rs->fields['cost_dr'];
      
      $rs->moveNext();
    }
    //===end prevyear month


    $sql = "SELECT d.bphid,d.hdrname,
         SUM(coalesce(c.potongan,0)+c.amount) AS amount,
         SUM(coalesce(c.cost_dr,0)) AS cost_dr,
         SUM(coalesce(c.amount_other,0)) AS amount_other,
         SUM(coalesce(c.sales_rs,0)) AS sales_rs
         FROM bill_patient a, regpatient b, bill_patient_row c
         LEFT JOIN bill_patient_header d ON (c.bphid=d.bphid)
         WHERE date_part('month',a.bill_date)=$rmonth 
         AND date_part('year',a.bill_date)=$ryear
         AND a.regpid=b.regpid AND b.is_inpatient='t' AND a.bpid=c.bpid
         AND c.bphid=d.bphid
         GROUP BY d.bphid,d.hdrname
         ORDER BY amount DESC";
         
    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);

    $tot_gros = $tot_bill = $tot_cogs = $tot_hos = $tot_doc = 0;
    if ($rs->EOF)
    {
      $tpl->Assign('raw','');
    }
    while (!$rs->EOF)
    {
      $cogs = $rs->fields['cost_dr'] + $rs->fields['amount_other'];
      $hos = $rs->fields['amount'] - $rs->fields['cost_dr'];
      $gros = $rs->fields['amount'] - $cogs;
      
      $tot_gros += $rs->fields['amount'] - $cogs;
      $tot_bill += $rs->fields['amount'];
      $tot_cogs += $cogs;
      $tot_hos += $hos;
      $tot_doc += $rs->fields['cost_dr'];
      if ($rs->fields['amount']==0)
      {
        $prof = '';
      }
      else
      {
        $prof = round(($gros/$rs->fields['amount'])*100,2).'%';
      }
      
      $tpl->assignDynamic('raw',array(
        'TYPE'  => $rs->fields['hdrname'],
        'BILL'  => $this->format_money($base,$rs->fields['amount']),
        'COS'  => $this->format_money($base,$cogs),
        'GROS'  => $this->format_money($base,$gros),
        'PROF'  => $prof,
        'HOS'  => $this->format_money($base,$hos),
        'DOC'  => $this->format_money($base,$rs->fields['cost_dr']),
      ));
      $tpl->parseConcatDynamic('raw');
      $rs->moveNext();
    }
    
    //cek bila total bill_patient_row <> total bill_patient, 
    //hack: samain aja dgn bill_patient
    if ($tot_bill < $BILL3)
    {
      $beda = $BILL3 - $tot_bill;
      $tot_hos += $beda;
      $tot_bill = $BILL3;
      $tpl->assignDynamic('raw',array(
        'TYPE'  => 'Others',
        'BILL'  => $this->format_money($base,$beda),
        'COS'  => $this->format_money($base,0),
        'GROS'  => $this->format_money($base,$beda),
        'PROF'  => '100%',
        'HOS'  => $this->format_money($base,$beda),
        'DOC'  => $this->format_money($base,0),
      ));
      $tpl->parseConcatDynamic('raw');

    }
    
    //summary 
    $tpl->Assign(array(
      'BILL7' => $this->format_money($base,$tot_bill),
      'COS3' => $this->format_money($base,$tot_cogs),
      'GROS2' => $this->format_money($base,$tot_gros),
      'PROF' => '',
      'HOS' => $this->format_money($base,$tot_hos),
      'DOC' => $this->format_money($base,$tot_doc),
    ));
    

    //=======end Revenue amount based on type of revenue/*}}}*/

    //======Comparison between hospital's portion and doctor's portion/*{{{*/

    //cek bila total bill_patient_row <> total bill_patient, 
    //hack: samain aja dgn bill_patient
    if ($tot_hos + $tot_doc < $tot_bill)
    {
    }

    $tpl->Assign(array(
      'B0'  => $this->format_money($base,$tot_hos+$tot_doc),
      'PHOS'  => round($tot_hos*100/($tot_hos+$tot_doc),2).'%',
      'PDOC'  => round($tot_doc*100/($tot_hos+$tot_doc),2).'%',
      'P0'  => '100%',
      'BHOS'  => $this->format_money($base,$tot_hos0),
      'DHOS'  => $this->format_money($base,$tot_doc0),
      'B1'  => $this->format_money($base,$tot_hos0+$tot_doc0),
      'PBHOS'  => round($tot_hos0*100/($tot_hos0+$tot_doc0),2).'%',
      'PDHOS'  => round($tot_doc0*100/($tot_hos0+$tot_doc0),2).'%',
      'P1'  => '100%',
      'HUD'  => $this->format_money($base,$tot_hos-$tot_hos0),
      'DUD'  => $this->format_money($base,$tot_doc-$tot_doc0),
      'UD'  => $this->format_money($base,$tot_hos+$tot_doc-($tot_hos0+$tot_doc0)),
      'PHUD'  => round(($tot_hos-$tot_hos0)*100/$tot_hos0,2).'%',
      'PDUD'  => round(($tot_doc-$tot_doc0)*100/$tot_doc0,2).'%',
      'PUD'  => (round(($tot_hos-$tot_hos0)*100/$tot_hos0,2)+round(($tot_doc-$tot_doc0)*100/$tot_doc0,2)).'%',
    ));

    //======end Comparison between hospital's portion and doctor's portion/*}}}*/

    //=====Comparison between private and corporate patient/*{{{*/

    //==previous
    $sql = "SELECT * FROM
      (
       SELECT (CASE WHEN b.ifirm_id IS NULL THEN 'private' ELSE 'corporate' END) AS tipe,count(a.bpid) AS jml,
       SUM(CASE WHEN b.ifirm_id IS NULL THEN a.total_amount ELSE a.total_amount+a.total_discount END) AS total_bill
       FROM bill_patient a, regpatient b
       WHERE date_part('month',a.bill_date)=$prevmonth AND date_part('year',a.bill_date)=$prevyear
       AND a.regpid=b.regpid AND b.is_inpatient='t'
       GROUP BY tipe
      ) a,
    (
     SELECT (CASE WHEN b.ifirm_id IS NULL THEN 'private' ELSE 'corporate' END) AS tipe,
     SUM(coalesce(c.cost_dr,0)+coalesce(c.amount_other,0)) AS cogs
     FROM bill_patient a, regpatient b, bill_patient_row c
     WHERE date_part('month',a.bill_date)=$prevmonth AND date_part('year',a.bill_date)=$prevyear
     AND a.regpid=b.regpid AND b.is_inpatient='t' AND a.bpid=c.bpid
     GROUP BY tipe
    ) b
      WHERE a.tipe=b.tipe
      ";
  
    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$prevmonth,2,$prevyear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);

    $ret = array();
    while (!$rs->EOF)
    {
      $arr = array(
        'total_bill'  =>  $rs->fields['total_bill'],
        'cogs' =>  $rs->fields['cogs'],
        'jml' =>  $rs->fields['jml'],
      );
      $ret[0][$rs->fields['tipe']] = $arr;
      $rs->moveNext();
    }

    //end previous
    
    $sql = "SELECT * FROM
      (
       SELECT (CASE WHEN b.ifirm_id IS NULL THEN 'private' ELSE 'corporate' END) AS tipe,count(a.bpid) AS jml,
       SUM(CASE WHEN b.ifirm_id IS NULL THEN a.total_amount ELSE a.total_amount+a.total_discount END) AS total_bill
       FROM bill_patient a, regpatient b
       WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
       AND a.regpid=b.regpid AND b.is_inpatient='t'
       GROUP BY tipe
      ) a,
    (
     SELECT (CASE WHEN b.ifirm_id IS NULL THEN 'private' ELSE 'corporate' END) AS tipe,
     SUM(coalesce(c.cost_dr,0)+coalesce(c.amount_other,0)) AS cogs
     FROM bill_patient a, regpatient b, bill_patient_row c
     WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
     AND a.regpid=b.regpid AND b.is_inpatient='t' AND a.bpid=c.bpid
     GROUP BY tipe
    ) b
      WHERE a.tipe=b.tipe
      ";
  
    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);

    while (!$rs->EOF)
    {
      $arr = array(
        'total_bill'  =>  $rs->fields['total_bill'],
        'cogs' =>  $rs->fields['cogs'],
        'jml' =>  $rs->fields['jml'],
      );
      $ret[1][$rs->fields['tipe']] = $arr;
      $rs->moveNext();
    }

    //parse
    
    $tot_jml = $ret[1]['private']['jml'] + $ret[1]['corporate']['jml'];
    $tot_cogs = $ret[1]['private']['cogs'] + $ret[1]['corporate']['cogs'];
    $tot_bill = $ret[1]['private']['total_bill'] + $ret[1]['corporate']['total_bill'];
    $tot_prof = $tot_bill - $tot_cogs;
    
    $tpl->Assign(array(
      'PNUM'  => $ret[1]['private']['jml'],
      'PBIL'  => $this->format_money($base,$ret[1]['private']['total_bill']),
      'PCOS'  => $this->format_money($base,$ret[1]['private']['cogs']),
      'PPRO'  => $this->format_money($base,$ret[1]['private']['total_bill']-$ret[1]['private']['cogs']),
      'PPER'  => round($ret[1]['private']['jml']*100/$tot_jml,2).'%',
      'PP'  => round(($ret[1]['private']['total_bill']-$ret[1]['private']['cogs'])*100/$tot_prof,2).'%',
      'CNUM'  => $ret[1]['corporate']['jml'],
      'CBIL'  => $this->format_money($base,$ret[1]['corporate']['total_bill']),
      'CCOS'  => $this->format_money($base,$ret[1]['corporate']['cogs']),
      'CPRO'  => $this->format_money($base,$ret[1]['corporate']['total_bill']-$ret[1]['corporate']['cogs']),
      'CPER'  => round($ret[1]['corporate']['jml']*100/$tot_jml,2).'%',
      'CP'  => round(($ret[1]['corporate']['total_bill']-$ret[1]['corporate']['cogs'])*100/$tot_prof,2).'%',
      'TNUM'  => $tot_jml,
      'BIL'  => $this->format_money($base,$tot_bill),
      'COS4'  => $this->format_money($base,$tot_cogs),
      'PRO'  => $this->format_money($base,$tot_prof),
      'PER2'  => '100%',
      'P'  => '100%',
    ));

    //=====end Comparison between private and corporate patient/*}}}*/

    //======
    $tot_jml0 = $ret[0]['private']['jml'] + $ret[0]['corporate']['jml'];
    $tot_cogs0 = $ret[0]['private']['cogs'] + $ret[0]['corporate']['cogs'];
    $tot_bill0 = $ret[0]['private']['total_bill'] + $ret[0]['corporate']['total_bill'];
    $tot_prof0 = $tot_bill0 - $tot_cogs0;
    
    $tpl->Assign(array(
      'PNUM2'  => $ret[0]['private']['jml'],
      'PBIL2'  => $this->format_money($base,$ret[0]['private']['total_bill']),
      'CNUM2'  => $ret[0]['corporate']['jml'],
      'CBIL2'  => $this->format_money($base,$ret[0]['corporate']['total_bill']),
      'TBIL'  => $this->format_money($base,$tot_bill),
      'TNUM2'  => $tot_jml0,
      'TBIL2'  => $this->format_money($base,$tot_bill0),
    ));
    
    //langsung aja
    $tpl->echoParsedPage();exit;
    //$this->tpl = $tpl;
  }/*}}}*/

  function sub_report_page1_op ($base)/*{{{*/
  {
    set_time_limit(0);
    $tpl = $base->_get_tpl('analysis_report_page1_op.html');

    $tpl->defineDynamicBlock(array('row','rew','riw','raw'));
    $this->_fill_static_report($base,$tpl);
    $ryear = intval($this->get_var('ryear',date('Y')));
    $rmonth = intval($this->get_var('rmonth',date('m')));
    $tbtype = $this->get_var('tbtype');

    if ($rmonth == 1)
    {
      $prevyear = $this->get_var('ryear')-1;
      $prevmonth = 12;
    }
    else
    {
      $prevyear = $this->get_var('ryear');
      $prevmonth = $this->get_var('rmonth')-1;
    }

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=analysis_report_page1_op'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
      $tpl->defineDynamicBlock(array('apus'));
      $tpl->Assign('apus','');
    }

    //====Revenue amount based on type of clinics/*{{{*/
    
    $sql = "SELECT * FROM
      (
       SELECT c.did,c.name_short,count(a.bpid) AS jml,
       SUM(CASE WHEN b.ifirm_id IS NULL THEN a.total_amount ELSE a.total_amount+a.total_discount END) AS total_bill
       FROM bill_patient a, regpatient b, department c
       WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
       AND a.regpid=b.regpid AND b.is_inpatient='f' AND b.current_dept_nr=c.did
       GROUP BY c.did,c.name_short
      ) a,
    (
     SELECT d.did,d.name_short,
     SUM(coalesce(c.cost_dr,0)+coalesce(c.amount_other,0)) AS cogs
     FROM bill_patient a, regpatient b, bill_patient_row c, department d
     WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
     AND a.regpid=b.regpid AND b.is_inpatient='f' AND a.bpid=c.bpid AND  b.current_dept_nr=d.did
     GROUP BY d.did,d.name_short
    ) b
      WHERE a.did=b.did
      ";
  
    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }

    $i = $tot_bill = $tot_cogs = $tot_prof = $tot_jml = 0;
    while (!$rs->EOF)
    {
      $gros = $rs->fields['total_bill'] - $rs->fields['cogs'];
      $i++;
      $tot_bill += $rs->fields['total_bill'];
      $tot_cogs += $rs->fields['cogs'];
      $tot_prof += $gros;
      $tot_jml += $rs->fields['jml'];
      $tpl->assignDynamic('row',array(
        'DEPT'  => $rs->fields['name_short'],
        'BILL'  => $this->format_money($base,$rs->fields['total_bill']),
        'COGS'  => $this->format_money($base,$rs->fields['cogs']),
        'GROS'  => $this->format_money($base,$gros),
        'NUMPAT'  => $rs->fields['jml'],
        'BILLPAT'  => $this->format_money($base,$rs->fields['total_bill']/$rs->fields['jml']),
        'COGSPAT'  => $this->format_money($base,$rs->fields['cogs']/$rs->fields['jml']),
        'GROSPAT'  => $this->format_money($base, $gros/$rs->fields['jml']),
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $tpl->Assign(array(
      'TBIL'  => $this->format_money($base,$tot_bill),
      'TCOGS'  => $this->format_money($base,$tot_cogs),
      'TGROS'  => $this->format_money($base,$tot_prof),
      'TNUMPAT'  => $tot_jml,
      'TBILLPAT'  => $this->format_money($base,$tot_bill/$tot_jml),
      'TCOGSPAT'  => $this->format_money($base,$tot_cogs/$tot_jml),
      'TGROSPAT'  => $this->format_money($base,$tot_prof/$tot_jml) ,
    ));

    //====end Revenue amount based on type of clinics/*}}}*/

    //====revenue based on type of treatment/*{{{*/

    $sql = "SELECT d.bphid,d.hdrname,
         SUM(coalesce(c.potongan,0)+c.amount) AS amount,
         SUM(coalesce(c.cost_dr,0)) AS cost_dr,
         SUM(coalesce(c.amount_other,0)) AS amount_other,
         SUM(coalesce(c.sales_rs,0)) AS sales_rs
         FROM bill_patient a, regpatient b, bill_patient_row c
         LEFT JOIN bill_patient_header d ON (c.bphid=d.bphid)
         WHERE date_part('month',a.bill_date)=$rmonth 
         AND date_part('year',a.bill_date)=$ryear
         AND a.regpid=b.regpid AND b.is_inpatient='f' AND a.bpid=c.bpid
         AND c.bphid=d.bphid
         GROUP BY d.bphid,d.hdrname
         ORDER BY amount DESC";
         
    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);

    $tot_gros2 = $tot_bill2 = $tot_cogs2 = $tot_hos2 = $tot_doc2 = 0;
    if ($rs->EOF)
    {
      $tpl->Assign('rew','');
    }
    while (!$rs->EOF)
    {
      $cogs = $rs->fields['cost_dr'] + $rs->fields['amount_other'];
      $hos = $rs->fields['amount'] - $rs->fields['cost_dr'];
      $gros = $rs->fields['amount'] - $cogs;
      
      $tot_gros2 += $rs->fields['amount'] - $cogs;
      $tot_bill2 += $rs->fields['amount'];
      $tot_cogs2 += $cogs;
      $tot_hos2 += $hos;
      $tot_doc2 += $rs->fields['cost_dr'];
      if ($rs->fields['amount']==0)
      {
        $prof = '';
      }
      else
      {
        $prof = round(($gros/$rs->fields['amount'])*100,2).'%';
      }
      
      $tpl->assignDynamic('rew',array(
        'DEPT'  => $rs->fields['hdrname'],
        'BILL'  => $this->format_money($base,$rs->fields['amount']),
        'COGS'  => $this->format_money($base,$cogs),
        'GROS'  => $this->format_money($base,$gros),
        'PHOS'  => $this->format_money($base,$hos),
        'PDOC'  => $this->format_money($base,$rs->fields['cost_dr']),
      ));
      $tpl->parseConcatDynamic('rew');
      $rs->moveNext();
    }
    
    //cek bila total bill_patient_row <> total bill_patient, 
    //hack: samain aja dgn bill_patient
    if ($tot_bill2 < $tot_bill)
    {
      $beda = $tot_bill - $tot_bill2;
      $tot_hos2 += $beda;
      $tot_bill2 = $tot_bill;
      $tpl->assignDynamic('rew',array(
        'DEPT'  => 'Others',
        'BILL'  => $this->format_money($base,$beda),
        'COGS'  => $this->format_money($base,0),
        'GROS'  => $this->format_money($base,$beda),
        'PHOS'  => $this->format_money($base,$beda),
        'PDOC'  => $this->format_money($base,0),
      ));
      $tpl->parseConcatDynamic('rew');

    }
    
    //summary 
    $tpl->Assign(array(
      'TBIL2' => $this->format_money($base,$tot_bill2),
      'TCOGS2' => $this->format_money($base,$tot_cogs2),
      'TGROS2' => $this->format_money($base,$tot_gros2),
      'TPHOS' => $this->format_money($base,$tot_hos2),
      'TPDOC' => $this->format_money($base,$tot_doc2),
    ));
    
    
    //====end revenue based on type of treatment/*}}}*/

    //====Top revenue generator - Outpatient/*{{{*/

    $sql = "SELECT * FROM
       (SELECT c.nama,c.pid,f.name_short,
       SUM(coalesce(d.cost_dr,0)+coalesce(d.amount_other,0)) AS cogs
       FROM bill_patient a, regpatient b, 
       (SELECT * FROM list_dokter UNION ALL SELECT 0,0,'f','f','Pasien Bebas') c, 
       bill_patient_row d,
       (SELECT k.empid,text_sum(l.name_short) AS name_short FROM doctor_dept k, department l WHERE k.did=l.did GROUP BY k.empid UNION ALL SELECT 0,'') f
       WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
       AND a.regpid=b.regpid AND b.is_inpatient='f' AND COALESCE(b.doctor_id,0)=c.pid
       AND a.bpid=d.bpid AND c.empid=f.empid
       GROUP BY c.nama,c.pid,f.name_short
       ) m,
       (SELECT SUM(CASE WHEN y.ifirm_id IS NULL THEN z.total_amount ELSE z.total_amount+z.total_discount END) AS total_bill,count(z.bpid) AS jml, COALESCE(y.doctor_id,0) AS doctor_id FROM bill_patient z, regpatient y
       WHERE date_part('month',z.bill_date)=$rmonth AND
       date_part('year',z.bill_date)=$ryear AND y.regpid=z.regpid
       AND y.is_inpatient='f'
       GROUP BY COALESCE(y.doctor_id,0)) n
          WHERE m.pid=n.doctor_id
          ORDER BY jml DESC";

    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);

    if ($rs->EOF)
    {
      $tpl->Assign('raw','');
    }
    
    $tot_rev3 = $tot_profit3 = $tot_cogs3 = $tot_jml3 = 0;
    $arr = array();
    
    while (!$rs->EOF)
    {
      $tot_rev3 += $rs->fields['total_bill'];
      $profit = $rs->fields['total_bill']-$rs->fields['cogs'];
      $tot_profit3 += $profit;
      $tot_cogs3 += $rs->fields['cogs'];
      $tot_jml3 += $rs->fields['jml'];

      $arr[] = array(
        'DR'  => $rs->fields['nama'],
        'NUMPAT'  => $rs->fields['jml'],
        'BILL'  => $rs->fields['total_bill'],
        'COGS'  => $rs->fields['cogs'],
        'GROS'  => $profit,
        'DEPT'  => $rs->fields['name_short'],
        //'PERSEN'  => round(($profit/$rs->fields['total_bill'])*100,2).'%',
      );
      $rs->moveNext();
    }

    $i = 0;
    $tot_prev3 = $tot_pgros3 = 0;
    foreach ($arr as $k=>$v)
    {
      $i++;
      $tpl->assignDynamic('raw',array(
        'DR'  => $v['DR'],
        'NUMPAT'  => $v['NUMPAT'],
        'BILL'  => $this->format_money($base,$v['BILL']),
        'COGS'  => $this->format_money($base,$v['COGS']),
        'GROS'  => $this->format_money($base,$v['GROS']),
        'DEPT'  => $v['DEPT'],
      ));
      $tpl->parseConcatDynamic('raw');
    }

    $tpl->assign(array(
      'TNUMPAT3'  => $tot_jml3,
      'TCOGS3' => $this->format_money($base,$tot_cogs3),
      'TBIL3' => $this->format_money($base,$tot_rev3),
      'TGROS3'  => $this->format_money($base,$tot_profit3),
    ));

    //====end Top revenue generator - Outpatient/*}}}*/

    //====Top revenue generator 2 - Outpatient/*{{{*/

    $tot_abill = $tot_agros = 0;
    foreach ($arr as $k=>$v)
    {
      $abill = $v['BILL']/$v['NUMPAT'];
      $tot_abill += $abill;
      $agros = $v['GROS']/$v['NUMPAT'];
      $tot_agros += $agros;
      
      $tpl->assignDynamic('riw',array(
        'DR'  => $v['DR'],
        'ABILL'  => $this->format_money($base,$abill),
        'AGROS'  => $this->format_money($base,$agros),
        'PPAT'  => round($v['NUMPAT']*100/$tot_jml3,2).'%',
        'PBILL' => round($v['BILL']*100/$tot_rev3,2).'%',
        'PTOTAL' => round($v['GROS']*100/$tot_profit3,2).'%',
        'DEPT'  => $v['DEPT'],
      ));
      $tpl->parseConcatDynamic('riw');
    }

    $tpl->assign(array(
      'TABIL'  => $this->format_money($base,$tot_abill/$i),
      'TAGROS'  => $this->format_money($base,$tot_agros/$i),
    ));

    
    //====Top revenue generator 2 - Outpatient/*}}}*/
    
    $tpl->echoParsedPage();exit;
  }/*}}}*/

  function sub_report_page2_op ($base)/*{{{*/
  {
    set_time_limit(0);
    $tpl = $base->_get_tpl('analysis_report_page2_op.html');

    $tpl->defineDynamicBlock(array('row','rew','riw','raw'));
    $this->_fill_static_report($base,$tpl);
    $ryear = intval($this->get_var('ryear',date('Y')));
    $rmonth = intval($this->get_var('rmonth',date('m')));
    $tbtype = $this->get_var('tbtype');

    if ($rmonth == 1)
    {
      $prevyear = $this->get_var('ryear')-1;
      $prevmonth = 12;
    }
    else
    {
      $prevyear = $this->get_var('ryear');
      $prevmonth = $this->get_var('rmonth')-1;
    }

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=analysis_report_page1_op'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
      $tpl->defineDynamicBlock(array('apus'));
      $tpl->Assign('apus','');
    }

    //====Top Revenue by specialization - Outpatient/*{{{*/

    $sql = "SELECT * FROM
       (SELECT c.nama,c.pid,f.name_short,
       SUM(coalesce(d.cost_dr,0)+coalesce(d.amount_other,0)) AS cogs
       FROM bill_patient a, regpatient b, 
       (SELECT * FROM list_dokter UNION ALL SELECT 0,0,'f','f','Pasien Bebas') c, 
       bill_patient_row d,
       (SELECT k.empid,text_sum(l.name_short) AS name_short FROM doctor_dept k, department l WHERE k.did=l.did GROUP BY k.empid UNION ALL SELECT 0,'') f
       WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
       AND a.regpid=b.regpid AND b.is_inpatient='f' AND COALESCE(b.doctor_id,0)=c.pid
       AND a.bpid=d.bpid AND c.empid=f.empid
       GROUP BY c.nama,c.pid,f.name_short
       ) m,
       (SELECT SUM(CASE WHEN y.ifirm_id IS NULL THEN z.total_amount ELSE z.total_amount+z.total_discount END) AS total_bill,count(z.bpid) AS jml, COALESCE(y.doctor_id,0) AS doctor_id FROM bill_patient z, regpatient y
       WHERE date_part('month',z.bill_date)=$rmonth AND
       date_part('year',z.bill_date)=$ryear AND y.regpid=z.regpid
       AND y.is_inpatient='f'
       GROUP BY COALESCE(y.doctor_id,0)) n
          WHERE m.pid=n.doctor_id
          ORDER BY jml DESC";

    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);

    if ($rs->EOF)
    {
      $tpl->Assign('raw','');
    }
    
    $tot_rev3 = $tot_profit3 = $tot_cogs3 = $tot_jml3 = 0;
    $arr = array();
    
    while (!$rs->EOF)
    {
      $tot_rev3 += $rs->fields['total_bill'];
      $profit = $rs->fields['total_bill']-$rs->fields['cogs'];
      $tot_profit3 += $profit;
      $tot_cogs3 += $rs->fields['cogs'];
      $tot_jml3 += $rs->fields['jml'];

      $arr[] = array(
        'DR'  => $rs->fields['nama'],
        'NUMPAT'  => $rs->fields['jml'],
        'BILL'  => $rs->fields['total_bill'],
        'COGS'  => $rs->fields['cogs'],
        'GROS'  => $profit,
        'DEPT'  => $rs->fields['name_short'],
        //'PERSEN'  => round(($profit/$rs->fields['total_bill'])*100,2).'%',
      );
      $rs->moveNext();
    }

    $this-> _gen_top_by_spec ($base,$tpl,'PEDIATRIC','row','',$arr);
    $this-> _gen_top_by_spec ($base,$tpl,'OBSGYN','rew',2,$arr);
    $this-> _gen_top_by_spec ($base,$tpl,'INTERNAL MEDICINE','raw',3,$arr);

    
    //====end Top Revenue - Outpatient/*}}}*/

    //====Hospitl portion/*{{{*/
    //from above ...
    $tot_bill = $tot_rev3;


    $sql = "SELECT d.bphid,d.hdrname,
         SUM(coalesce(c.potongan,0)+c.amount) AS amount,
         SUM(coalesce(c.cost_dr,0)) AS cost_dr,
         SUM(coalesce(c.amount_other,0)) AS amount_other,
         SUM(coalesce(c.sales_rs,0)) AS sales_rs
         FROM bill_patient a, regpatient b, bill_patient_row c
         LEFT JOIN bill_patient_header d ON (c.bphid=d.bphid)
         WHERE date_part('month',a.bill_date)=$rmonth 
         AND date_part('year',a.bill_date)=$ryear
         AND a.regpid=b.regpid AND b.is_inpatient='f' AND a.bpid=c.bpid
         AND c.bphid=d.bphid
         GROUP BY d.bphid,d.hdrname
         ORDER BY amount DESC";
         
    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);

    $tot_gros2 = $tot_bill2 = $tot_cogs2 = $tot_hos2 = $tot_doc2 = 0;
    while (!$rs->EOF)
    {
      $cogs = $rs->fields['cost_dr'] + $rs->fields['amount_other'];
      $hos = $rs->fields['amount'] - $rs->fields['cost_dr'];
      $gros = $rs->fields['amount'] - $cogs;
      
      $tot_gros2 += $rs->fields['amount'] - $cogs;
      $tot_bill2 += $rs->fields['amount'];
      $tot_cogs2 += $cogs;
      $tot_hos2 += $hos;
      $tot_doc2 += $rs->fields['cost_dr'];
      if ($rs->fields['amount']==0)
      {
        $prof = '';
      }
      else
      {
        $prof = round(($gros/$rs->fields['amount'])*100,2).'%';
      }
      
      $rs->moveNext();
    }
    
    //cek bila total bill_patient_row <> total bill_patient, 
    //hack: samain aja dgn bill_patient
    if ($tot_bill2 < $tot_bill)
    {
      $beda = $tot_bill - $tot_bill2;
      $tot_hos2 += $beda;
      $tot_bill2 = $tot_bill;
    }
    
    //summary 
    $tpl->Assign(array(
      'HOS' => $this->format_money($base,$tot_hos2),
      'DOCS' => $this->format_money($base,$tot_doc2),
      'PHOS'  => round($tot_hos2*100/($tot_hos2+$tot_doc2),2).'%',
      'PDOCS' => round($tot_doc2*100/($tot_hos2+$tot_doc2),2).'%',
      'THD' => $this->format_money($base,$tot_hos2+$tot_doc2),
    ));

    
    //===========total -portion hospotal doctor inpatient


    //--cari total bill inpatient
    $sql = "SELECT * FROM
      (
       SELECT (CASE WHEN b.ifirm_id IS NULL THEN 'private' ELSE 'corporate' END) AS tipe,count(a.bpid) AS jml,
       SUM(CASE WHEN b.ifirm_id IS NULL THEN a.total_amount ELSE a.total_amount+a.total_discount END) AS total_bill
       FROM bill_patient a, regpatient b
       WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
       AND a.regpid=b.regpid AND b.is_inpatient='t'
       GROUP BY tipe
      ) a,
    (
     SELECT (CASE WHEN b.ifirm_id IS NULL THEN 'private' ELSE 'corporate' END) AS tipe,
     SUM(coalesce(c.cost_dr,0)+coalesce(c.amount_other,0)) AS cogs
     FROM bill_patient a, regpatient b, bill_patient_row c
     WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
     AND a.regpid=b.regpid AND b.is_inpatient='t' AND a.bpid=c.bpid
     GROUP BY tipe
    ) b
      WHERE a.tipe=b.tipe
      ";
  
    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);

    $total_inpatient_bill = 0;
    while (!$rs->EOF)
    {
      $total_inpatient_bill += $rs->fields['total_bill'];
      $rs->moveNext();
    }

    //--end cari total bill inpatient

    $sql = "SELECT d.bphid,d.hdrname,
         SUM(coalesce(c.potongan,0)+c.amount) AS amount,
         SUM(coalesce(c.cost_dr,0)) AS cost_dr,
         SUM(coalesce(c.amount_other,0)) AS amount_other,
         SUM(coalesce(c.sales_rs,0)) AS sales_rs
         FROM bill_patient a, regpatient b, bill_patient_row c
         LEFT JOIN bill_patient_header d ON (c.bphid=d.bphid)
         WHERE date_part('month',a.bill_date)=$rmonth 
         AND date_part('year',a.bill_date)=$ryear
         AND a.regpid=b.regpid AND b.is_inpatient='t' AND a.bpid=c.bpid
         AND c.bphid=d.bphid
         GROUP BY d.bphid,d.hdrname
         ORDER BY amount DESC";
         
    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);

    $tot_gros = $tot_bill = $tot_cogs = $tot_hos = $tot_doc = 0;
    while (!$rs->EOF)
    {
      $cogs = $rs->fields['cost_dr'] + $rs->fields['amount_other'];
      $hos = $rs->fields['amount'] - $rs->fields['cost_dr'];
      $gros = $rs->fields['amount'] - $cogs;
      
      $tot_gros += $rs->fields['amount'] - $cogs;
      $tot_bill += $rs->fields['amount'];
      $tot_cogs += $cogs;
      $tot_hos += $hos;
      $tot_doc += $rs->fields['cost_dr'];
      if ($rs->fields['amount']==0)
      {
        $prof = '';
      }
      else
      {
        $prof = round(($gros/$rs->fields['amount'])*100,2).'%';
      }
      
      $rs->moveNext();
    }
    
    //cek bila total bill_patient_row <> total bill_patient, 
    //hack: samain aja dgn bill_patient
    if ($tot_bill < $total_inpatient_bill)
    {
      $beda = $total_inpatient_bill - $tot_bill;
      $tot_hos += $beda;
      $tot_bill = $total_inpatient_bill;
    }
    
    //summary 
    $tpl->Assign(array(
      'THOS' => $this->format_money($base,$tot_hos+$tot_hos2),
      'TDOCS' => $this->format_money($base,$tot_doc+$tot_doc2),
      'PTHOS'  => round(($tot_hos+$tot_hos2)*100/($tot_hos+$tot_doc+$tot_hos2+$tot_doc2),2).'%',
      'PTDOCS' => round(($tot_doc+$tot_doc2)*100/($tot_hos+$tot_doc+$tot_hos2+$tot_doc2),2).'%',
      'TTHD' => $this->format_money($base,$tot_hos+$tot_doc+$tot_hos2+$tot_doc2),

    ));
    
    //===========end total -portion hospotal doctor inpatient

    
    //====end Hospitl portion/*}}}*/

    //=====Comparison between private and corporate patient/*{{{*/

    //==previous
    $sql = "SELECT * FROM
      (
       SELECT (CASE WHEN b.ifirm_id IS NULL THEN 'private' ELSE 'corporate' END) AS tipe,count(a.bpid) AS jml,
       SUM(CASE WHEN b.ifirm_id IS NULL THEN a.total_amount ELSE a.total_amount+a.total_discount END) AS total_bill
       FROM bill_patient a, regpatient b
       WHERE date_part('month',a.bill_date)=$prevmonth AND date_part('year',a.bill_date)=$prevyear
       AND a.regpid=b.regpid AND b.is_inpatient='f'
       GROUP BY tipe
      ) a,
    (
     SELECT (CASE WHEN b.ifirm_id IS NULL THEN 'private' ELSE 'corporate' END) AS tipe,
     SUM(coalesce(c.cost_dr,0)+coalesce(c.amount_other,0)) AS cogs
     FROM bill_patient a, regpatient b, bill_patient_row c
     WHERE date_part('month',a.bill_date)=$prevmonth AND date_part('year',a.bill_date)=$prevyear
     AND a.regpid=b.regpid AND b.is_inpatient='f' AND a.bpid=c.bpid
     GROUP BY tipe
    ) b
      WHERE a.tipe=b.tipe
      ";
  
    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$prevmonth,2,$prevyear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);

    $ret = array();
    while (!$rs->EOF)
    {
      $myarr = array(
        'total_bill'  =>  $rs->fields['total_bill'],
        'cogs' =>  $rs->fields['cogs'],
        'jml' =>  $rs->fields['jml'],
      );
      $ret[0][$rs->fields['tipe']] = $myarr;
      $rs->moveNext();
    }

    //end previous
    
    $sql = "SELECT * FROM
      (
       SELECT (CASE WHEN b.ifirm_id IS NULL THEN 'private' ELSE 'corporate' END) AS tipe,count(a.bpid) AS jml,
       SUM(CASE WHEN b.ifirm_id IS NULL THEN a.total_amount ELSE a.total_amount+a.total_discount END) AS total_bill
       FROM bill_patient a, regpatient b
       WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
       AND a.regpid=b.regpid AND b.is_inpatient='f'
       GROUP BY tipe
      ) a,
    (
     SELECT (CASE WHEN b.ifirm_id IS NULL THEN 'private' ELSE 'corporate' END) AS tipe,
     SUM(coalesce(c.cost_dr,0)+coalesce(c.amount_other,0)) AS cogs
     FROM bill_patient a, regpatient b, bill_patient_row c
     WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
     AND a.regpid=b.regpid AND b.is_inpatient='f' AND a.bpid=c.bpid
     GROUP BY tipe
    ) b
      WHERE a.tipe=b.tipe
      ";
  
    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);

    while (!$rs->EOF)
    {
      $myarr = array(
        'total_bill'  =>  $rs->fields['total_bill'],
        'cogs' =>  $rs->fields['cogs'],
        'jml' =>  $rs->fields['jml'],
      );
      $ret[1][$rs->fields['tipe']] = $myarr;
      $rs->moveNext();
    }

    //parse
    
    $tot_jml = $ret[1]['private']['jml'] + $ret[1]['corporate']['jml'];
    $tot_cogs = $ret[1]['private']['cogs'] + $ret[1]['corporate']['cogs'];
    $tot_bill = $ret[1]['private']['total_bill'] + $ret[1]['corporate']['total_bill'];
    $tot_prof = $tot_bill - $tot_cogs;
    
    $tpl->Assign(array(
      'PNUM'  => $ret[1]['private']['jml'],
      'TPBILL'  => $this->format_money($base,$ret[1]['private']['total_bill']),
      'TPCOS'  => $this->format_money($base,$ret[1]['private']['cogs']),
      'TPGROS'  => $this->format_money($base,$ret[1]['private']['total_bill']-$ret[1]['private']['cogs']),
      'PPNUM'  => round($ret[1]['private']['jml']*100/$tot_jml,2).'%',
      //'PP'  => round(($ret[1]['private']['total_bill']-$ret[1]['private']['cogs'])*100/$tot_prof,2).'%',
      'CNUM'  => $ret[1]['corporate']['jml'],
      'TCBILL'  => $this->format_money($base,$ret[1]['corporate']['total_bill']),
      'TCCOS'  => $this->format_money($base,$ret[1]['corporate']['cogs']),
      'TCGROS'  => $this->format_money($base,$ret[1]['corporate']['total_bill']-$ret[1]['corporate']['cogs']),
      'PCNUM'  => round($ret[1]['corporate']['jml']*100/$tot_jml,2).'%',
      //'CP'  => round(($ret[1]['corporate']['total_bill']-$ret[1]['corporate']['cogs'])*100/$tot_prof,2).'%',
      'TPCNUM'  => $tot_jml,
      'TPCBILL'  => $this->format_money($base,$tot_bill),
      'TTPCCOS'  => $this->format_money($base,$tot_cogs),
      'TPCGROS'  => $this->format_money($base,$tot_prof),
      //'PER2'  => '100%',
      //'P'  => '100%',
    ));


    //======
    $tot_jml0 = $ret[0]['private']['jml'] + $ret[0]['corporate']['jml'];
    $tot_cogs0 = $ret[0]['private']['cogs'] + $ret[0]['corporate']['cogs'];
    $tot_bill0 = $ret[0]['private']['total_bill'] + $ret[0]['corporate']['total_bill'];
    $tot_prof0 = $tot_bill0 - $tot_cogs0;
    
    $tpl->Assign(array(
      'PNUM2'  => $ret[0]['private']['jml'],
      'TPBILL2'  => $this->format_money($base,$ret[0]['private']['total_bill']),
      'CNUM2'  => $ret[0]['corporate']['jml'],
      'TCBILL2'  => $this->format_money($base,$ret[0]['corporate']['total_bill']),
      'TPCNUM2'  => $tot_jml0,
      'TPCBILL2'  => $this->format_money($base,$tot_bill0),
    ));


    //=====end Comparison between private and corporate patient/*}}}*/

    //========medical rehab & dental/*{{{*/

    //cari coaid rehab medik
    $sql = "SELECT text_sum(data) AS coaids FROM configs_rs WHERE confname IN ('report_analysis_coa_rehab_medik1','report_analysis_coa_rehab_medik1')";
    $coaids = $base->dbGetOne($sql);
    //cari tindakan pregnant gym
    $sql = "SELECT data FROM configs_rs WHERE confname = 'report_analysis_coa_rehab_medik5'";
    $tdks = $base->dbGetOne($sql);
    //cari jml orang
    $sql = "SELECT data FROM configs_rs WHERE confname = 'report_analysis_coa_rehab_medik3'";
    $jml_manpower = $base->dbGetOne($sql);
    //cari gaji
    $sql = "SELECT data FROM configs_rs WHERE confname = 'report_analysis_coa_rehab_medik4'";
    $gaji_manpower = $base->dbGetOne($sql);
    //cari income rental dentis
    $sql = "SELECT data FROM configs_rs WHERE confname = 'report_analysis_coa_rehab_medik6'";
    $dental_rent = $base->dbGetOne($sql);

    
    //real
    $sql = "SELECT (CASE WHEN LOWER(c.description) LIKE LOWER('%$tdks%') THEN 'gym' ELSE 'fisioterapi' END) AS tipe,
     SUM(c.potongan+c.amount) AS amount,
     SUM(coalesce(c.cost_dr,0)+coalesce(c.amount_other,0)) AS cogs
     FROM bill_patient a, regpatient b, bill_patient_row c
     WHERE date_part('month',a.bill_date)=$rmonth AND date_part('year',a.bill_date)=$ryear
     AND a.regpid=b.regpid AND b.is_inpatient='f' AND a.bpid=c.bpid
     AND c.coaid IN ($coaids)
     GROUP BY tipe";

    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);
    $tot_frgbill = $tot_frgcogs = $tot_trfggros = 0;
    //default values
    $tpl->Assign(array(
          'RGBILL'  => 0,
          'RGCOGS'  => 0,
          'RGGROS'  => 0,
          'FBILL'  => 0,
          'FCOGS'  => 0,
          'FGROS'  => 0,
    ));

    while (!$rs->EOF)
    {
      $tot_frgbill += $rs->fields['amount'];
      $tot_frgcogs += $rs->fields['cogs'];
      if($rs->fields['tipe']=='gym')
      {
        $tpl->Assign(array(
          'RGBILL'  => $this->format_money($base,$rs->fields['amount']),
          'RGCOGS'  => $this->format_money($base,$rs->fields['cogs']),
          'RGGROS'  => $this->format_money($base,$rs->fields['amount']-$rs->fields['cogs']),
        ));
      }
      else
      {
        $tpl->Assign(array(
          'FBILL'  => $this->format_money($base,$rs->fields['amount']),
          'FCOGS'  => $this->format_money($base,$rs->fields['cogs']),
          'FGROS'  => $this->format_money($base,$rs->fields['amount']-$rs->fields['cogs']),
        ));
      }
      $rs->moveNext();
    }
    $tot_trfggros = $tot_frgbill - $tot_frgcogs;
    //total
    $tpl->Assign(array(
      'FRGBILL' => $this->format_money($base,$tot_frgbill),
      'FRGCOGS' => $this->format_money($base,$tot_frgcogs),
      'TRFGGROS' => $this->format_money($base,$tot_trfggros),
    ));

    $tpl->Assign(array(
      'NUMMP' => $jml_manpower,
      'PRICEMP' => $gaji_manpower,
      'MANPOWER' => $this->format_money($base,$jml_manpower*$gaji_manpower),
      'FRGPL' => $this->format_money($base,($tot_trfggros-($jml_manpower*$gaji_manpower))),
    ));


    //===dental

    $tot_rev3 = $tot_profit3 = $tot_cogs3 = $tot_jml3 = 0;
    $tot_prev3 = $tot_pgros3 = 0;

    foreach ($arr as $k=>$v)
    {
      if (strtolower($v['DEPT']) != strtolower('DENTAL'))
      {
        continue;
      }
      $tot_jml3 += $v['NUMPAT'];
      $tot_rev3 += $v['BILL'];
      $tot_cogs3 += $v['COGS'];
    }
      
    $tpl->assign(array(
      'DNUM'  => $tot_jml3,
      'DBILL' => $this->format_money($base,$tot_rev3),
      'DCOGS' => $this->format_money($base,$tot_cogs3),
      'DGROS'  => $this->format_money($base,$tot_rev3-$tot_cogs3),
      'DREN'  => $this->format_money($base,$dental_rent),
      'TDREV' => $this->format_money($base,$tot_rev3-$tot_cogs3+$dental_rent),
    ));


    //========end medical rehab & dental/*}}}*/

    
    
    $tpl->echoParsedPage();exit;
  }/*}}}*/

  function sub_report_revenue_farm_lab_rad ($base)/*{{{*/
  {
  }/*}}}*/

  function sub_report_expense ($base)/*{{{*/
  {
  }/*}}}*/

  function sub_report_adj_stock_report ($base)/*{{{*/
  {
    //$base->db->debug = true;
    loadclass('dateparse');
    $dp = new dateparse;
    set_time_limit(0);
    $tpl = $base->_get_tpl('stock_adj_report.html');

    $tpl->defineDynamicBlock(array('row','apus'));
    $this->_fill_static_report($base,$tpl);
    $sdate = $dp->iddate2isodate($this->get_var('startdate',date('d-m-Y')));
    $edate = $dp->iddate2isodate($this->get_var('enddate',date('d-m-Y')));
    $tbtype = $this->get_var('tbtype');

    $kode_gk = intval($this->get_var('kode_gk'));

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=stock_adjusment_'.$kode_gk.'_'.$sdate.'.xls');
      $this->no_format_money = true;
      $tpl->defineDynamicBlock(array('apus'));
      $tpl->Assign('apus','');
    }

    if ($kode_gk==0)
    {
      $addsql = "";
    }
    else
    {
      $addsql = " AND a.kode_gk=$kode_gk ";
    }
    
    $dept = $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=$kode_gk");

    
    $sql = "SELECT (CASE WHEN DATE(a.tgl_adj) BETWEEN  DATE('$sdate') AND DATE('2008-04-01') THEN DATE('2008-04-01') ELSE DATE(a.tgl_adj) END) AS tgl,
        a.*,
        d.name_real, b.glcode,e.debet
      FROM adjusment_gk a 
      JOIN mst_barang c ON (a.kode_brg=c.kode_brg)
      LEFT JOIN person  d ON (a.create_id=d.pid)
      LEFT JOIN v_gl_trans b ON (a.kode_adjgk = b.reff_id AND b.gttid=20)
      LEFT JOIN gl_transdetail e ON (b.gltid=e.gltid AND e.debet<>0)
      WHERE
      a.selisih <> 0 AND
      (CASE WHEN DATE(a.tgl_adj) BETWEEN  DATE('$sdate') AND DATE('2008-04-01') THEN DATE('2008-04-01') ELSE DATE(a.tgl_adj) END) 
      BETWEEN DATE('$sdate') AND DATE('$edate')
      $addsql ORDER BY a.kode_adjgk";
    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }

    $old_kode_adjgk = '';
    $i = 0;
    while (!$rs->EOF)
    {
      if ($old_kode_adjgk == $rs->fields['kode_adjgk'])
      {
        $rs->moveNext();
      }
      $old_kode_adjgk = $rs->fields['kode_adjgk'];

      $harga = $rs->fields['debet'] / abs($rs->fields['selisih']);
      if ($rs->fields['selisih'] > 0)
      {
        $qin = $rs->fields['selisih'];
        $qout = 0;
      }
      else
      {
        $qout = $rs->fields['selisih'];
        $qin = 0;
      }

      $i++;
      $tpl->assignDynamic('row',array(
        'NO' => $i,
        'TGL' => $dp->dbtstamp2europedate($rs->fields['tgl']),
        'KODE' => $rs->fields['kode_brg'],
        'DESC' => $rs->fields['keterangan'],
        'EXP' => $dp->dbtstamp2europedate($rs->fields['exp_date']),
        'QTY0' => $rs->fields['jumlah_stok'],
        'QTY1' => $qin,
        'QTY2' => $qout,
        'QTY3' => $rs->fields['jumlah_stok']+$rs->fields['selisih'],
        'PRICE0' => $this->format_money($base,$harga),
        'TOTAL0' => $this->format_money($base,$rs->fields['jumlah_stok']*$harga),
        'TOTAL1' => $this->format_money($base,$qin*$harga),
        'TOTAL2' => $this->format_money($base,$qout*$harga),
        'TOTAL3' => $this->format_money($base,($rs->fields['jumlah_stok']+$rs->fields['selisih'])*$harga),
        'REM' => '',
        'BY' => $rs->fields['name_real'],
        'GL' => $rs->fields['glcode'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    

    $tpl->Assign(array(
      'TGL' => "From ".$this->get_var('startdate')." Until ".$this->get_var('enddate'),
      'DEPT' => $dept,
      'TGL1' => $this->get_var('startdate'),
      'TGL2' => $this->get_var('enddate'),
      'KODE_GK' => $this->get_var('kod_gk'),
      
    ));


    $tpl->echoParsedPage();exit;
    
  }/*}}}*/


  function sub_report_journal_adj_stock_report ($base)/*{{{*/
  {
    //$base->db->debug = true;
    loadclass('dateparse');
    $dp = new dateparse;
    set_time_limit(0);
    $tpl = $base->_get_tpl('journal_adj_report.html');

    $tpl->defineDynamicBlock(array('row','apus'));
    $this->_fill_static_report($base,$tpl);
    $sdate = $dp->iddate2isodate($this->get_var('startdate',date('d-m-Y')));
    $edate = $dp->iddate2isodate($this->get_var('enddate',date('d-m-Y')));
    $tbtype = $this->get_var('tbtype');

    $kode_gk = intval($this->get_var('kode_gk'));

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=journal_stock_adjusment_'.$kode_gk.'_'.$sdate.'.xls');
      $this->no_format_money = true;
      $tpl->defineDynamicBlock(array('apus'));
      $tpl->Assign('apus','');
    }

    if ($kode_gk==0)
    {
      $addsql = "";
    }
    else
    {
      $addsql = " AND a.kode_gk=$kode_gk ";
    }
    
    $dept = $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=$kode_gk");

    
    $sql = "SELECT (CASE WHEN DATE(a.tgl_adj) BETWEEN  DATE('$sdate') AND DATE('2008-04-01') THEN DATE('2008-04-01') ELSE DATE(a.tgl_adj) END) AS tgl,
        d.name_real, b.glcode,e.*,h.coacode,h.coaname
      FROM adjusment_gk a 
      JOIN mst_barang c ON (a.kode_brg=c.kode_brg)
      LEFT JOIN person  d ON (a.create_id=d.pid)
      JOIN v_gl_trans b ON (a.kode_adjgk = b.reff_id AND b.gttid=20)
      JOIN gl_transdetail e ON (b.gltid=e.gltid)
      JOIN gl_coa h ON (e.coaid=h.coaid)
      WHERE
      a.selisih <> 0 AND
      (CASE WHEN DATE(a.tgl_adj) BETWEEN  DATE('$sdate') AND DATE('2008-04-01') THEN DATE('2008-04-01') ELSE DATE(a.tgl_adj) END) 
      BETWEEN DATE('$sdate') AND DATE('$edate')
      $addsql ORDER BY a.kode_adjgk";
    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }

    $i = 0;
    while (!$rs->EOF)
    {
      $i++;
      $tpl->assignDynamic('row',array(
        'NO' => $i,
        'COA' => $rs->fields['coacode'].' '.$rs->fields['coaname'],
        'TGL' => $dp->dbtstamp2europedate($rs->fields['tgl']),
        'DESC' => $rs->fields['detailnote'],
        'DEB' => $this->format_money($base,$rs->fields['debet']),
        'CRE' => $this->format_money($base,$rs->fields['credit']),
        'BY' => $rs->fields['name_real'],
        'GL' => $rs->fields['glcode'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    

    $tpl->Assign(array(
      'TGL' => "From ".$this->get_var('startdate')." Until ".$this->get_var('enddate'),
      'DEPT' => $dept,
      'TGL1' => $this->get_var('startdate'),
      'TGL2' => $this->get_var('enddate'),
      'KODE_GK' => $this->get_var('kod_gk'),
      
    ));


    $tpl->echoParsedPage();exit;
    
  }/*}}}*/


  function sub_report_stock_movement_report_old ($base)/*{{{*/
  {
    //$base->db->debug = true;
    loadclass('dateparse');
    $dp = new dateparse;
    set_time_limit(0);
    $tpl = $base->_get_tpl('stock_movement_summary.html');

    $tpl->defineDynamicBlock(array('row','apus'));
    $this->_fill_static_report($base,$tpl);
    $sdate = $dp->iddate2isodate($this->get_var('startdate',date('d-m-Y')));
    $edate = $dp->iddate2isodate($this->get_var('enddate',date('d-m-Y')));
    $tbtype = $this->get_var('tbtype');

    $coaid = intval($this->get_var('coaid',0));

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=stm_'.str_replace('-','',$sdate).'_'.str_replace('-','',$edate).'.xls');
      $this->no_format_money = true;
      $tpl->defineDynamicBlock(array('apus'));
      $tpl->Assign('apus','');
    }
    echo "<!-- start ".date('Y-m-d')." -->\r\n";flush();

    if ($coaid==0)
    {
      $addsql = "";
    }
    else
    {
      $addsql = " AND d.coa_inv = $coaid ";
      $addsql_cn = " AND b.coaid = $coaid ";
    }

    $coa = $base->dbGetOne("SELECT coacode||' '||coaname FROM gl_coa WHERE coaid=$coaid");
    
    //sql1/*{{{*/
    $sql1 = "
    SELECT x.kode_brg_asli,x.nama_brg,SUM(x.jml) AS jml,SUM(x.total_amount) AS total_amount,x.coa
    FROM
    (
    ( --out
    SELECT b.kode_brg_asli,b.nama_brg,SUM(-1*a.banyak) AS jml,SUM(-1*a.banyak*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    (e.coacode||' '||e.coaname) AS coa
    FROM transaksi aa, transaksi_d  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- =4310 --
    AND DATE(aa.tanggal)<DATE('$sdate') 
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname
    UNION ALL
    SELECT b.kode_brg_asli,b.nama_brg,SUM(-1*a.banyak) AS jml,SUM(-1*a.banyak*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    (e.coacode||' '||e.coaname) AS coa
    FROM transaksi aa, transaksi_puyer_d  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- =4310 --
    AND DATE(aa.tanggal)<DATE('$sdate') 
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    UNION ALL --adjusment
    (
    SELECT b.kode_brg_asli,b.nama_brg,SUM(a.adjusment) AS jml,SUM(a.adjusment*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    e.coacode||' '||e.coaname as coa
    FROM adjusment_gk  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid AND a.isold='f' AND a.adjusment<>0
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311
    AND DATE(a.tgl_adj)<DATE('$sdate') 
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    UNION ALL --input
    (
    SELECT b.kode_brg_asli,b.nama_brg,SUM(a.jumlah_terima) AS jml,SUM(a.jumlah_terima*(CASE WHEN a.harga_beli>0 THEN a.harga_beli ELSE COALESCE(b.hargaratarata,0) END)) AS total_amount,
    e.coacode||' '||e.coaname AS coa
    FROM stok_gudang_kecil a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- AND a.kode_gk=1
    AND DATE(a.tgl_stok)<DATE('$sdate') 
    AND (a.asal_barang IN (1,5,6,7,12) OR (a.kode_gk=1 AND a.asal_barang=0))
    AND a.jumlah_terima<>0
    --AND a.asal_barang IN (12) AND d.coa_inv=e.coaid
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname
    )
    UNION ALL --labrad
    (
    SELECT b.kode_brg_asli,b.nama_brg,SUM(a.log_jumlah*-1) AS jml,SUM(-1*(CASE WHEN coalesce(f.amount_other,0)>0 THEN f.amount_other ELSE (a.log_jumlah*COALESCE(b.hargaratarata,0)) END)) AS total_amount,
    e.coacode||' '||e.coaname AS coa
    FROM log_lab_rad a
    LEFT JOIN bill_patient_row f ON (a.llrid=f.bill_id AND f.bphid=39), mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- AND a.kode_gk=1
    AND DATE(a.log_time)<DATE('$sdate') 
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    ) x, mst_barang y
    WHERE x.kode_brg_asli=y.kode_brg_asli
    GROUP BY x.kode_brg_asli,x.nama_brg,x.coa
    ";/*}}}*/
    //echo "<pre>".htmlentities($sql1)."</pre>";
    //exit;


    $sql0 = "SELECT b.kode_brg_asli,b.nama_brg
      FROM mst_barang b,mst_kel_brg d,gl_coa e
      WHERE b.kel_brg=d.kel_brg AND d.coa_inv=e.coaid $addsql";

    //echo $sql0;exit;

    //sql_in/*{{{*/
    $sql_in = "
  SELECT q.kode_brg_asli,q.nama_brg,SUM(q.jml) AS jml, SUM(q.total_amount) AS total_amount FROM
  (
    SELECT b.kode_brg_asli,b.nama_brg,(a.jumlah_terima) AS jml,(a.jumlah_terima*(CASE WHEN a.harga_beli>0 THEN a.harga_beli ELSE COALESCE(b.hargaratarata,0) END)) AS total_amount,
    e.coacode||' '||e.coaname AS coa
    FROM stok_gudang_kecil a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- AND a.kode_gk=1
    AND DATE(a.tgl_stok) BETWEEN DATE('$sdate') AND DATE('$edate')
    AND (a.asal_barang IN (1,5,6,7,12) OR (a.kode_gk=1 AND a.asal_barang=0))
    AND a.jumlah_terima<>0
    UNION ALL --adjusment +
    SELECT b.kode_brg_asli,b.nama_brg,(a.adjusment) AS jml_in,(a.adjusment*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    e.coacode||' '||e.coaname as coa
    FROM adjusment_gk  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid AND a.isold='f' AND a.adjusment>0
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311
    AND DATE(a.tgl_adj) BETWEEN DATE('$sdate') AND DATE('$edate')
  ) q GROUP BY q.kode_brg_asli,q.nama_brg,q.coa

      ";/*}}}*/

    //sql_out
    $sql_out = "/*{{{*/
  SELECT p.kode_brg_asli,p.nama_brg,SUM(p.jml_out) AS jml_out, SUM(p.total_amount) AS total_amount FROM
  (
     SELECT b.kode_brg_asli,b.nama_brg,(a.banyak) AS jml_out, (a.banyak*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    (e.coacode||' '||e.coaname) AS coa
    FROM transaksi aa, transaksi_d  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- =4310 --
    AND DATE(aa.tanggal) BETWEEN DATE('$sdate') AND DATE('$edate')
    UNION ALL
    SELECT b.kode_brg_asli,b.nama_brg,(a.banyak) AS jml_out,(a.banyak*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    (e.coacode||' '||e.coaname) AS coa
    FROM transaksi aa, transaksi_puyer_d  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- =4310 --
    AND DATE(aa.tanggal) BETWEEN DATE('$sdate') AND DATE('$edate')
    AND d.coa_inv=e.coaid
    UNION ALL --adjusment -
    SELECT b.kode_brg_asli,b.nama_brg,(-1*a.adjusment) AS jml_out,(-1*a.adjusment*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE COALESCE(b.hargaratarata,0) END)) AS total_amount,
    e.coacode||' '||e.coaname as coa
    FROM adjusment_gk  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311
    AND DATE(a.tgl_adj) BETWEEN DATE('$sdate') AND DATE('$edate')
    AND d.coa_inv=e.coaid AND a.isold='f' AND a.adjusment<0
    UNION ALL --labrad
    SELECT b.kode_brg_asli,b.nama_brg,(a.log_jumlah) AS jml,((CASE WHEN coalesce(f.amount_other,0)>0 THEN f.amount_other ELSE (a.log_jumlah*COALESCE(b.hargaratarata,0)) END)) AS total_amount,
    e.coacode||' '||e.coaname AS coa
    FROM log_lab_rad a
    LEFT JOIN bill_patient_row f ON (a.llrid=f.bill_id AND f.bphid=39), mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- AND a.kode_gk=1
    AND DATE(a.log_time) BETWEEN DATE('$sdate') AND DATE('$edate')
  ) p GROUP BY p.kode_brg_asli,p.nama_brg,p.coa

      ";/*}}}*/
    //echo "<pre>".htmlentities($sql_out)."</pre>";
    //exit;

    $sql2 = str_replace("<DATE('$sdate')","<= DATE('$edate')",$sql1);
    //echo "<pre>".htmlentities($sql2)."</pre>";
    //exit;

    /*{{{*/
    /*
    $sql2_old = "
    SELECT x.kode_brg_asli,x.nama_brg,SUM(x.jml) AS jml,y.hargaratarata,x.coa
    FROM
    (
    ( --out
    SELECT b.kode_brg_asli,b.nama_brg,SUM(-1*a.banyak) AS jml,b.hargaratarata,
    (e.coacode||' '||e.coaname) AS coa
    FROM transaksi aa, transaksi_d  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- =4310 --
    AND DATE(aa.tanggal)<=DATE('$edate') 
    AND d.coa_inv=e.coaid
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    UNION ALL
    SELECT b.kode_brg_asli,b.nama_brg,SUM(-1*a.banyak) AS jml,b.hargaratarata,
    (e.coacode||' '||e.coaname) AS coa
    FROM transaksi aa, transaksi_puyer_d  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- =4310 --
    AND DATE(aa.tanggal)<=DATE('$edate') 
    AND d.coa_inv=e.coaid
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    UNION ALL --adjusment
    (
    SELECT b.kode_brg_asli,b.nama_brg,SUM(a.adjusment) AS jml,b.hargaratarata,
    e.coacode||' '||e.coaname as coa
    FROM adjusment_gk  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311
    AND DATE(a.tgl_adj)<=DATE('$edate') 
    AND d.coa_inv=e.coaid AND a.isold='f'
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    UNION ALL --input
    (
    SELECT b.kode_brg_asli,b.nama_brg,SUM(a.jumlah_terima) AS jml,b.hargaratarata,
    e.coacode||' '||e.coaname AS coa
    FROM stok_gudang_kecil a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- AND a.kode_gk=1
    AND DATE(a.tgl_stok)<=DATE('$edate') 
    AND a.asal_barang IN (0,1,5,6,7,12) AND d.coa_inv=e.coaid
    --AND a.asal_barang IN (12) AND d.coa_inv=e.coaid
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    UNION ALL --labrad
    (
    SELECT b.kode_brg_asli,b.nama_brg,SUM(a.log_jumlah*-1) AS jml,b.hargaratarata,
    e.coacode||' '||e.coaname AS coa
    FROM log_lab_rad a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- AND a.kode_gk=1
    AND DATE(a.log_time)<=DATE('$edate') 
    AND d.coa_inv=e.coaid
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    ) x, mst_barang y
    WHERE x.kode_brg_asli=y.kode_brg_asli
    GROUP BY x.kode_brg_asli,x.nama_brg,y.hargaratarata,x.coa
    ";
    */
    /*}}}*/


    //old_sql /*{{{*/
    $old_sql = "SELECT a.kode_brg_asli,a.nama_brg
      ,SUM(COALESCE(b.jml,0)) AS jml
      ,SUM(COALESCE(b.total_amount,0)) AS total_amount_0
      ,SUM(COALESCE(c.jml,0)) AS jml_in
      ,SUM(COALESCE(c.total_amount,0)) AS total_amount_in
      ,SUM(COALESCE(d.jml_out,0)) AS jml_out 
      ,SUM(COALESCE(d.total_amount,0)) AS total_amount_out
      ,SUM(COALESCE(e.jml,0)) AS jml_saldo 
      ,SUM(COALESCE(e.total_amount,0)) AS total_amount_1
      FROM ($sql0) a 

      LEFT JOIN ($sql1) b ON (a.kode_brg_asli=b.kode_brg_asli)

      LEFT JOIN ($sql_in) c ON (a.kode_brg_asli=c.kode_brg_asli)

      LEFT JOIN ($sql_out) d ON (a.kode_brg_asli=d.kode_brg_asli)

      LEFT JOIN ($sql2) e ON (a.kode_brg_asli=e.kode_brg_asli)

      GROUP BY a.kode_brg_asli,a.nama_brg
      ";/*}}}*/


    //sql_fast/*{{{*/
    $sql_fast = "    SELECT x.kode_brg_asli,x.nama_brg,x.coa,
    SUM(CASE WHEN x.tanggal<DATE('$sdate') THEN x.jml ELSE 0 END) AS jml,
    SUM(CASE WHEN (x.jml <=0 AND x.tanggal BETWEEN DATE('$sdate') AND DATE('$edate')) THEN x.jml ELSE 0 END) AS jml_out,
    SUM(CASE WHEN (x.jml > 0 AND x.tanggal BETWEEN DATE('$sdate') AND DATE('$edate')) THEN x.jml ELSE 0 END) AS jml_in,
    SUM(CASE WHEN x.tanggal<=DATE('$edate') THEN x.jml ELSE 0 END) AS jml_saldo,
    SUM(CASE WHEN x.tanggal<DATE('$sdate') THEN x.total_amount ELSE 0 END) AS total_amount_0,
    SUM(CASE WHEN (x.total_amount <=0 AND x.tanggal BETWEEN DATE('$sdate') AND DATE('$edate')) THEN x.total_amount ELSE 0 END) AS total_amount_out,
    SUM(CASE WHEN (x.total_amount > 0 AND x.tanggal BETWEEN DATE('$sdate') AND DATE('$edate')) THEN x.total_amount ELSE 0 END) AS total_amount_in,
    SUM(CASE WHEN x.tanggal<=DATE('$edate') THEN x.total_amount ELSE 0 END) AS total_amount_1
    FROM
    (
    ( --out
    SELECT DATE(aa.tanggal) AS tanggal, b.kode_brg_asli,b.nama_brg,(-1*a.banyak) AS jml,(-1*a.banyak*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    (e.coacode||' '||e.coaname) AS coa
    FROM transaksi aa, transaksi_d  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg  $addsql  -- AND d.coa_inv BETWEEN 4308 AND 4311 -- =4310 --
    AND DATE(aa.tanggal)<= DATE('$edate')
    --GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname
    UNION ALL
    SELECT DATE(aa.tanggal) AS tanggal,b.kode_brg_asli,b.nama_brg,(-1*a.banyak) AS jml,(-1*a.banyak*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    (e.coacode||' '||e.coaname) AS coa
    FROM transaksi aa, transaksi_puyer_d  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg  $addsql  -- AND d.coa_inv BETWEEN 4308 AND 4311 -- =4310 --
    AND DATE(aa.tanggal)<= DATE('$edate')
    --GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    UNION ALL --adjusment
    (
    SELECT DATE(a.tgl_adj) AS tanggal,b.kode_brg_asli,b.nama_brg,(a.adjusment) AS jml,(a.adjusment*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    e.coacode||' '||e.coaname as coa
    FROM adjusment_gk  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid /* AND a.isold='f' */ AND a.adjusment<>0
    AND b.kel_brg=d.kel_brg  $addsql  -- AND d.coa_inv BETWEEN 4308 AND 4311
    AND DATE(a.tgl_adj)<= DATE('$edate')
    --GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    UNION ALL --input
    (
    SELECT DATE(a.tgl_stok) AS tanggal,b.kode_brg_asli,b.nama_brg,(a.jumlah_terima) AS jml,(a.jumlah_terima*(CASE WHEN a.harga_beli>0 THEN a.harga_beli ELSE COALESCE(b.hargaratarata,0) END)) AS total_amount,
    e.coacode||' '||e.coaname AS coa
    FROM stok_gudang_kecil a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg  $addsql  -- AND d.coa_inv BETWEEN 4308 AND 4311 -- AND a.kode_gk=1
    AND DATE(a.tgl_stok)<= DATE('$edate')
    --AND (a.asal_barang IN (1,5,6,7,12) OR (a.kode_gk=1 AND a.asal_barang=0))
    AND (a.asal_barang IN (1,2,3,4,5,6,7,8,9,12) OR (a.kode_gk=1 AND a.asal_barang=0))
    AND a.jumlah_terima<>0
    --AND a.asal_barang IN (12) AND d.coa_inv=e.coaid
    --GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname
    )
    UNION ALL --labrad
    (
    SELECT DATE(a.log_time) AS tanggal,b.kode_brg_asli,b.nama_brg,(a.log_jumlah*-1) AS jml,(-1*(CASE WHEN coalesce(f.amount_other,0)>0 THEN f.amount_other ELSE (a.log_jumlah*COALESCE(b.hargaratarata,0)) END)) AS total_amount,
    e.coacode||' '||e.coaname AS coa
    FROM log_lab_rad a
    LEFT JOIN bill_patient_row f ON (a.llrid=f.bill_id AND f.bphid=39), mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg  $addsql  -- AND d.coa_inv BETWEEN 4308 AND 4311 -- AND a.kode_gk=1
    AND DATE(a.log_time)<= DATE('$edate')
    --GROUP BY DATE(a.log_time),b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    ) x, mst_barang y
    WHERE x.kode_brg_asli=y.kode_brg_asli
    GROUP BY x.kode_brg_asli,x.nama_brg,x.coa
    ";/*}}}*/

      
    $sql = "SELECT a.kode_brg_asli,a.nama_brg,
      e.*
      FROM ($sql0) a 

      LEFT JOIN ($sql_fast) e ON (a.kode_brg_asli=e.kode_brg_asli)
      ";

    //echo "<pre>".htmlentities($sql)."</pre>";
   //exit;
    //$base->db->debug = true;

    //$this->tpl = $tpl;return;

    //sql untuk credit note/*{{{*/
    $sql_cn = "SELECT 
        SUM(CASE WHEN DATE(c.trans_date) < '$sdate' THEN a.debet-a.credit ELSE 0 END) AS cn_begin,
        SUM(CASE WHEN DATE(c.trans_date) BETWEEN '$sdate' AND '$edate' THEN a.debet-a.credit ELSE 0 END) AS cn_mov,
        SUM(CASE WHEN DATE(c.trans_date) <= '$edate' THEN a.debet-a.credit ELSE 0 END) AS cn_end
        /*
        DATE(c.trans_date) AS trans_date,d.typename, ''''||c.glcode AS glcode,c.gltid,
        b.coacode,b.coaname,debet,credit,replace(a.detailnote,'\r\n','.') AS detailnote,
        c.is_revjournal,a.reff_id AS reff_id_detail,c.reff_id AS reff_id_header
        ,(CASE WHEN c.is_revjournal='t' THEN c.reff_id ELSE c.gltid END)  AS parent_trans_id
        */
        FROM gl_transdetail a
        , gl_coa b,
        v_gl_trans c
        ,gl_transtype d
        WHERE
        a.coaid=b.coaid $addsql_cn AND a.gltid=c.gltid AND c.gttid = d.gttid AND d.gttid=22
        AND DATE(c.trans_date) <= '$edate'
        ---AND c.is_revjournal='f' AND is_reversed(a.gltid,'$sdate', '$edate',c.is_revjournal)='f'
        AND a.gltid NOT IN
        (SELECT z.reff_id
        FROM gl_trans z, gl_trans y WHERE z.is_revjournal='t' AND z.reff_id=y.gltid AND y.gttid=22
        AND DATE(z.trans_date) <= '$edate'
        AND DATE(y.trans_date) <= '$edate'
        GROUP BY z.reff_id
        HAVING COUNT(z.gltid)=1
        UNION ALL
        SELECT MAX(z.gltid)
        FROM gl_trans z, gl_trans y WHERE z.is_revjournal='t' AND z.reff_id=y.gltid AND y.gttid=22
        AND DATE(z.trans_date) <= '$edate'
        AND DATE(y.trans_date) <= '$edate'
        GROUP BY z.reff_id
        HAVING COUNT(z.gltid)=1)
      ";/*}}}*/
      
    //sql untuk misc. transaction/*{{{*/
    $sql_misc = "SELECT 
        SUM(CASE WHEN DATE(c.trans_date) < '$sdate' THEN a.debet-a.credit ELSE 0 END) AS cn_begin,
        SUM(CASE WHEN DATE(c.trans_date) BETWEEN '$sdate' AND '$edate' THEN a.debet-a.credit ELSE 0 END) AS cn_mov,
        SUM(CASE WHEN DATE(c.trans_date) <= '$edate' THEN a.debet-a.credit ELSE 0 END) AS cn_end
        FROM gl_transdetail a
        , gl_coa b,
        v_gl_trans c
        ,gl_transtype d
        WHERE
        a.coaid=b.coaid $addsql_cn AND a.gltid=c.gltid AND c.gttid = d.gttid AND d.gttid NOT IN (22,1,3,5,11,20,31,24)
        AND DATE(c.trans_date) <= '$edate'
        ---AND c.is_revjournal='f' AND is_reversed(a.gltid,'$sdate', '$edate',c.is_revjournal)='f'
        AND a.gltid NOT IN
        (SELECT z.reff_id
        FROM gl_trans z, gl_trans y WHERE z.is_revjournal='t' AND z.reff_id=y.gltid AND y.gttid NOT IN (22,1,3,5,11,20,31,24)
        AND DATE(z.trans_date) <= '$edate'
        AND DATE(y.trans_date) <= '$edate'
        GROUP BY z.reff_id
        HAVING COUNT(z.gltid)=1
        UNION ALL
        SELECT MAX(z.gltid)
        FROM gl_trans z, gl_trans y WHERE z.is_revjournal='t' AND z.reff_id=y.gltid AND y.gttid NOT IN (22,1,3,5,11,20,31,24)
        AND DATE(z.trans_date) <= '$edate'
        AND DATE(y.trans_date) <= '$edate'
        GROUP BY z.reff_id
        HAVING COUNT(z.gltid)=1)
      ";/*}}}*/
    //echo "<pre>".htmlentities($sql_cn)."</pre>";
    //exit;

    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = @$base->db->CacheFlush($sql);
      $rs_cn = @$base->db->CacheFlush($sql_cn);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    //$base->db->debug = true;
    $rs = $base->db->CacheExecute($cache_expired,$sql);
    $rs_cn = $base->db->CacheExecute($cache_expired,$sql_cn);
    $rs_misc = $base->db->CacheExecute($cache_expired,$sql_misc);

    if (($rs->EOF) && ($rs_cn->EOF))
    {
      $tpl->Assign('row','');
    }
    


    $tot0 = $tot_in = $tot_out = $tot1 = $i = 0;
    while (!$rs->EOF)
    {
      if (($rs->fields['total_amount_0']==0) && ($rs->fields['total_amount_in']==0) && ($rs->fields['total_amount_out']==0) && ($rs->fields['total_amount_1'] == 0))
      {
        $rs->moveNext();
        continue;
      }

      if ($rs->fields['jml']==0)
      {
        //$rs->fields['total_amount_0'] = 0;
      }
      if ($rs->fields['jml_saldo']==0)
      {
        //$rs->fields['total_amount_1'] = 0;
      }
      //echo "intval({$rs->fields['total_amount_0']}+{$rs->fields['total_amount_in']}+{$rs->fields['total_amount_out']}+{$rs->fields['total_amount_1']})<br>";
      $i++;
      //hack
      $rs->fields['total_amount_out'] = abs($rs->fields['total_amount_out']);
      $rs->fields['jml_out'] = abs($rs->fields['jml_out']);
      //hack
      $tot0 += $rs->fields['total_amount_0'];
      $tot_in += $rs->fields['total_amount_in'];
      $tot_out += $rs->fields['total_amount_out'];
      $tot1 += $rs->fields['total_amount_1'];
      $tpl->assignDynamic('row',array(
        'NO' => $i,
        'COA' => $coa,
        'ITEM' => $rs->fields['nama_brg'],
        'CODE' => $rs->fields['kode_brg_asli'],
        'QTY1' => $rs->fields['jml'],
        'QTY2' => $rs->fields['jml_in'],
        'QTY3' => $rs->fields['jml_out'],
        'QTY4' => $rs->fields['jml_saldo'],
        'TOT1' => $this->format_money($base,$rs->fields['total_amount_0']),
        'TOT2' => $this->format_money($base,$rs->fields['total_amount_in']),
        'TOT3' => $this->format_money($base,$rs->fields['total_amount_out']),
        'TOT4' => $this->format_money($base,$rs->fields['total_amount_1']),
        'DEB' => $this->format_money($base,$rs->fields['debet']),
        'CRE' => $this->format_money($base,$rs->fields['credit']),
        'BY' => $rs->fields['name_real'],
        'GL' => $rs->fields['glcode'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    //isi credit note/*{{{*/
    if (!$rs_cn->EOF)
    {
      $i++;
      $tot0 += $rs_cn->fields['cn_begin'];
      $tot_in += ($rs_cn->fields['cn_mov']>0) ? $rs_cn->fields['cn_mov'] : 0;
      $tot_out += ($rs_cn->fields['cn_mov']<0) ? abs($rs_cn->fields['cn_mov']) : 0;
      $tot1 += $rs_cn->fields['cn_end'];
      $tpl->assignDynamic('row',array(
        'NO' => $i,
        'COA' => '',
        'ITEM' => 'Credit Note',
        'CODE' => 'Credit Note',
        'QTY1' => '',
        'QTY2' => '',
        'QTY3' => '',
        'QTY4' => '',
        'TOT1' => $this->format_money($base,$rs_cn->fields['cn_begin']),
        'TOT2' => $this->format_money($base,(($rs_cn->fields['cn_mov']>0) ? $rs_cn->fields['cn_mov'] : 0)),
        'TOT3' => $this->format_money($base,(($rs_cn->fields['cn_mov']<0) ? abs($rs_cn->fields['cn_mov']) : 0)),
        'TOT4' => $this->format_money($base,$rs_cn->fields['cn_end']),
        'DEB' => $this->format_money($base,''),
        'CRE' => $this->format_money($base,''),
        'BY' => '',
        'GL' => '',
      ));
      $tpl->parseConcatDynamic('row');
     
    }/*}}}*/

    //isi misc. /*{{{*/
    if (!$rs_misc->EOF)
    {
      $i++;
      $tot0 += $rs_misc->fields['cn_begin'];
      $tot_in += ($rs_misc->fields['cn_mov']>0) ? $rs_misc->fields['cn_mov'] : 0;
      $tot_out += ($rs_misc->fields['cn_mov']<0) ? abs($rs_misc->fields['cn_mov']) : 0;
      $tot1 += $rs_misc->fields['cn_end'];
      $tpl->assignDynamic('row',array(
        'NO' => $i,
        'COA' => '',
        'ITEM' => 'Misc.',
        'CODE' => 'Misc.',
        'QTY1' => '',
        'QTY2' => '',
        'QTY3' => '',
        'QTY4' => '',
        'TOT1' => $this->format_money($base,$rs_misc->fields['cn_begin']),
        'TOT2' => $this->format_money($base,(($rs_misc->fields['cn_mov']>0) ? $rs_misc->fields['cn_mov'] : 0)),
        'TOT3' => $this->format_money($base,(($rs_misc->fields['cn_mov']<0) ? abs($rs_misc->fields['cn_mov']) : 0)),
        'TOT4' => $this->format_money($base,$rs_misc->fields['cn_end']),
        'DEB' => $this->format_money($base,''),
        'CRE' => $this->format_money($base,''),
        'BY' => '',
        'GL' => '',
      ));
      $tpl->parseConcatDynamic('row');
     
    }/*}}}*/

    if ($i==0)
    {
      $tpl->Assign('row','');
    }

    
    //$this->tpl = $tpl; return;

    $tpl->Assign(array(
      'TGL' => "From ".$this->get_var('startdate')." Until ".$this->get_var('enddate'),
      'DEPT' => $dept,
      'TGL1' => $this->get_var('startdate'),
      'TGL2' => $this->get_var('enddate'),
      'COA' => $coa,
      'COAID' => $coaid,
      'TOT1' => $this->format_money($base,$tot0),
      'TOT2' => $this->format_money($base,$tot_in),
      'TOT3' => $this->format_money($base,$tot_out),
      'TOT4' => $this->format_money($base,$tot1),
    ));


    $tpl->echoParsedPage();exit;
    
  }/*}}}*/
  
  function sub_report_stock_movement_report ($base)/*{{{*/
  {
    //$base->db->debug = true;
    loadclass('dateparse');
    $dp = new dateparse;
    set_time_limit(0);
    $tpl = $base->_get_tpl('stock_movement_summary.html');


    $tpl->defineDynamicBlock(array('row','apus'));
    $this->_fill_static_report($base,$tpl);
    $sdate = $dp->iddate2isodate($this->get_var('startdate',date('d-m-Y')));
    $edate = $dp->iddate2isodate($this->get_var('enddate',date('d-m-Y')));
    $tbtype = $this->get_var('tbtype');

    $coaid = intval($this->get_var('coaid',0));

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=stm_'.str_replace('-','',$sdate).'_'.str_replace('-','',$edate).'.xls');
      $this->no_format_money = true;
      $tpl->defineDynamicBlock(array('apus'));
      $tpl->Assign('apus','');
    }
    echo "<!-- start ".date('Y-m-d')." -->\r\n";flush();

    if ($coaid==0)
    {
      $addsql = "";
    }
    else
    {
      $addsql = " AND d.coa_inv = $coaid ";
      $addsql_cn = " AND b.coaid = $coaid ";
    }

    $coa = $base->dbGetOne("SELECT coacode||' '||coaname FROM gl_coa WHERE coaid=$coaid");
 

    $this->tpl = $tpl;
  }/*}}}*/
 
  
  function sub_report_stock_movement_report_req ($base)/*{{{*/
  {
    //$base->db->debug = true;
    loadclass('dateparse');
    $dp = new dateparse;
    set_time_limit(0);
    $tpl = $base->_get_tpl('stock_movement_summary.html');

    $tpl->defineDynamicBlock(array('row','apus'));
    $this->_fill_static_report($base,$tpl);
    $sdate = $dp->iddate2isodate($this->get_var('startdate',date('d-m-Y')));
    $edate = $dp->iddate2isodate($this->get_var('enddate',date('d-m-Y')));
    $tbtype = $this->get_var('tbtype');

    $coaid = intval($this->get_var('coaid',0));

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=stm_'.str_replace('-','',$sdate).'_'.str_replace('-','',$edate).'.xls');
      $this->no_format_money = true;
      $tpl->defineDynamicBlock(array('apus'));
      $tpl->Assign('apus','');
    }
    echo "<!-- start ".date('Y-m-d')." -->\r\n";flush();
    echo 'edited stock movement';

    if ($coaid==0)
    {
      $addsql = "";
    }
    else
    {
      $addsql = " AND d.coa_inv = $coaid ";
      $addsql_cn = " AND b.coaid = $coaid ";
    }

    $coa = $base->dbGetOne("SELECT coacode||' '||coaname FROM gl_coa WHERE coaid=$coaid");
    
    //sql1/*{{{*/
    $sql1 = "
    SELECT x.kode_brg_asli,x.nama_brg,SUM(x.jml) AS jml,SUM(x.total_amount) AS total_amount,x.coa
    FROM
    (
    ( --out
    SELECT b.kode_brg_asli,b.nama_brg,SUM(-1*a.banyak) AS jml,SUM(-1*a.banyak*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    (e.coacode||' '||e.coaname) AS coa
    FROM transaksi aa, transaksi_d  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- =4310 --
    AND DATE(aa.tanggal)<DATE('$sdate') 
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname
    UNION ALL
    SELECT b.kode_brg_asli,b.nama_brg,SUM(-1*a.banyak) AS jml,SUM(-1*a.banyak*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    (e.coacode||' '||e.coaname) AS coa
    FROM transaksi aa, transaksi_puyer_d  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- =4310 --
    AND DATE(aa.tanggal)<DATE('$sdate') 
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    UNION ALL --adjusment
    (
    SELECT b.kode_brg_asli,b.nama_brg,SUM(a.adjusment) AS jml,SUM(a.adjusment*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    e.coacode||' '||e.coaname as coa
    FROM adjusment_gk  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid AND a.isold='f' AND a.adjusment<>0
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311
    AND DATE(a.tgl_adj)<DATE('$sdate') 
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    UNION ALL --input
    (
    SELECT b.kode_brg_asli,b.nama_brg,SUM(a.jumlah_terima) AS jml,SUM(a.jumlah_terima*(CASE WHEN a.harga_beli>0 THEN a.harga_beli ELSE COALESCE(b.hargaratarata,0) END)) AS total_amount,
    e.coacode||' '||e.coaname AS coa
    FROM stok_gudang_kecil a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- AND a.kode_gk=1
    AND DATE(a.tgl_stok)<DATE('$sdate') 
    AND (a.asal_barang IN (1,5,6,7,12) OR (a.kode_gk=1 AND a.asal_barang=0))
    AND a.jumlah_terima<>0
    --AND a.asal_barang IN (12) AND d.coa_inv=e.coaid
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname
    )
    UNION ALL --labrad
    (
    SELECT b.kode_brg_asli,b.nama_brg,SUM(a.log_jumlah*-1) AS jml,SUM(-1*(CASE WHEN coalesce(f.amount_other,0)>0 THEN f.amount_other ELSE (a.log_jumlah*COALESCE(b.hargaratarata,0)) END)) AS total_amount,
    e.coacode||' '||e.coaname AS coa
    FROM log_lab_rad a
    LEFT JOIN bill_patient_row f ON (a.llrid=f.bill_id AND f.bphid=39), mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- AND a.kode_gk=1
    AND DATE(a.log_time)<DATE('$sdate') 
    GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    ) x, mst_barang y
    WHERE x.kode_brg_asli=y.kode_brg_asli
    GROUP BY x.kode_brg_asli,x.nama_brg,x.coa
    ";/*}}}*/
    //echo "<pre>".htmlentities($sql1)."</pre>";
    //exit;


    $sql0 = "SELECT b.kode_brg_asli,b.nama_brg
      FROM mst_barang b,mst_kel_brg d,gl_coa e
      WHERE b.kel_brg=d.kel_brg 
      AND b.kode_brg in ('OBT00456','OBT01244','OBT00281','FA000068','OBT01060','OBT01067','AKS00074','OBT00063')
      AND d.coa_inv=e.coaid $addsql";

    //echo $sql0;exit;

    //sql_in/*{{{*/
    $sql_in = "
  SELECT q.kode_brg_asli,q.nama_brg,SUM(q.jml) AS jml, SUM(q.total_amount) AS total_amount FROM
  (
    SELECT b.kode_brg_asli,b.nama_brg,(a.jumlah_terima) AS jml,(a.jumlah_terima*(CASE WHEN a.harga_beli>0 THEN a.harga_beli ELSE COALESCE(b.hargaratarata,0) END)) AS total_amount,
    e.coacode||' '||e.coaname AS coa
    FROM stok_gudang_kecil a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- AND a.kode_gk=1
    AND DATE(a.tgl_stok) BETWEEN DATE('$sdate') AND DATE('$edate')
    AND (a.asal_barang IN (1,5,6,7,12) OR (a.kode_gk=1 AND a.asal_barang=0))
    AND a.jumlah_terima<>0
    UNION ALL --adjusment +
    SELECT b.kode_brg_asli,b.nama_brg,(a.adjusment) AS jml_in,(a.adjusment*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    e.coacode||' '||e.coaname as coa
    FROM adjusment_gk  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid AND a.isold='f' AND a.adjusment>0
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311
    AND DATE(a.tgl_adj) BETWEEN DATE('$sdate') AND DATE('$edate')
  ) q GROUP BY q.kode_brg_asli,q.nama_brg,q.coa

      ";/*}}}*/

    //sql_out
    $sql_out = "/*{{{*/
  SELECT p.kode_brg_asli,p.nama_brg,SUM(p.jml_out) AS jml_out, SUM(p.total_amount) AS total_amount FROM
  (
     SELECT b.kode_brg_asli,b.nama_brg,(a.banyak) AS jml_out, (a.banyak*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    (e.coacode||' '||e.coaname) AS coa
    FROM transaksi aa, transaksi_d  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- =4310 --
    AND DATE(aa.tanggal) BETWEEN DATE('$sdate') AND DATE('$edate')
    UNION ALL
    SELECT b.kode_brg_asli,b.nama_brg,(a.banyak) AS jml_out,(a.banyak*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    (e.coacode||' '||e.coaname) AS coa
    FROM transaksi aa, transaksi_puyer_d  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- =4310 --
    AND DATE(aa.tanggal) BETWEEN DATE('$sdate') AND DATE('$edate')
    AND d.coa_inv=e.coaid
    UNION ALL --adjusment -
    SELECT b.kode_brg_asli,b.nama_brg,(-1*a.adjusment) AS jml_out,(-1*a.adjusment*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE COALESCE(b.hargaratarata,0) END)) AS total_amount,
    e.coacode||' '||e.coaname as coa
    FROM adjusment_gk  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311
    AND DATE(a.tgl_adj) BETWEEN DATE('$sdate') AND DATE('$edate')
    AND d.coa_inv=e.coaid AND a.isold='f' AND a.adjusment<0
    UNION ALL --labrad
    SELECT b.kode_brg_asli,b.nama_brg,(a.log_jumlah) AS jml,((CASE WHEN coalesce(f.amount_other,0)>0 THEN f.amount_other ELSE (a.log_jumlah*COALESCE(b.hargaratarata,0)) END)) AS total_amount,
    e.coacode||' '||e.coaname AS coa
    FROM log_lab_rad a
    LEFT JOIN bill_patient_row f ON (a.llrid=f.bill_id AND f.bphid=39), mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg $addsql -- AND d.coa_inv BETWEEN 4308 AND 4311 -- AND a.kode_gk=1
    AND DATE(a.log_time) BETWEEN DATE('$sdate') AND DATE('$edate')
  ) p GROUP BY p.kode_brg_asli,p.nama_brg,p.coa

      ";/*}}}*/
    //echo "<pre>".htmlentities($sql_out)."</pre>";
    //exit;

    $sql2 = str_replace("<DATE('$sdate')","<= DATE('$edate')",$sql1);
    //echo "<pre>".htmlentities($sql2)."</pre>";
    //exit;

   
    //old_sql /*{{{*/
    $old_sql = "SELECT a.kode_brg_asli,a.nama_brg
      ,SUM(COALESCE(b.jml,0)) AS jml
      ,SUM(COALESCE(b.total_amount,0)) AS total_amount_0
      ,SUM(COALESCE(c.jml,0)) AS jml_in
      ,SUM(COALESCE(c.total_amount,0)) AS total_amount_in
      ,SUM(COALESCE(d.jml_out,0)) AS jml_out 
      ,SUM(COALESCE(d.total_amount,0)) AS total_amount_out
      ,SUM(COALESCE(e.jml,0)) AS jml_saldo 
      ,SUM(COALESCE(e.total_amount,0)) AS total_amount_1
      FROM ($sql0) a 

      LEFT JOIN ($sql1) b ON (a.kode_brg_asli=b.kode_brg_asli)

      LEFT JOIN ($sql_in) c ON (a.kode_brg_asli=c.kode_brg_asli)

      LEFT JOIN ($sql_out) d ON (a.kode_brg_asli=d.kode_brg_asli)

      LEFT JOIN ($sql2) e ON (a.kode_brg_asli=e.kode_brg_asli)

      GROUP BY a.kode_brg_asli,a.nama_brg
      ";/*}}}*/


    //sql_fast/*{{{*/
    $sql_fast = "    SELECT x.kode_brg_asli,x.nama_brg,x.coa,
    SUM(CASE WHEN x.tanggal<DATE('$sdate') THEN x.jml ELSE 0 END) AS jml,
    SUM(CASE WHEN (x.jml <=0 AND x.tanggal BETWEEN DATE('$sdate') AND DATE('$edate')) THEN x.jml ELSE 0 END) AS jml_out,
    SUM(CASE WHEN (x.jml > 0 AND x.tanggal BETWEEN DATE('$sdate') AND DATE('$edate')) THEN x.jml ELSE 0 END) AS jml_in,
    SUM(CASE WHEN x.tanggal<=DATE('$edate') THEN x.jml ELSE 0 END) AS jml_saldo,
    SUM(CASE WHEN x.tanggal<DATE('$sdate') THEN x.total_amount ELSE 0 END) AS total_amount_0,
    SUM(CASE WHEN (x.total_amount <=0 AND x.tanggal BETWEEN DATE('$sdate') AND DATE('$edate')) THEN x.total_amount ELSE 0 END) AS total_amount_out,
    SUM(CASE WHEN (x.total_amount > 0 AND x.tanggal BETWEEN DATE('$sdate') AND DATE('$edate')) THEN x.total_amount ELSE 0 END) AS total_amount_in,
    SUM(CASE WHEN x.tanggal<=DATE('$edate') THEN x.total_amount ELSE 0 END) AS total_amount_1
    FROM
    (
    ( --out
    SELECT DATE(aa.tanggal) AS tanggal, b.kode_brg_asli,b.nama_brg,(-1*a.banyak) AS jml,(-1*a.banyak*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    (e.coacode||' '||e.coaname) AS coa
    FROM transaksi aa, transaksi_d  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND a.kode_brg in ('OBT00456','OBT01244','OBT00281','FA000068','OBT01060','OBT01067','AKS00074','OBT00063')
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg  $addsql  -- AND d.coa_inv BETWEEN 4308 AND 4311 -- =4310 --
    AND DATE(aa.tanggal)<= DATE('$edate')
    UNION ALL
    SELECT DATE(aa.tanggal) AS tanggal,b.kode_brg_asli,b.nama_brg,(-1*a.banyak) AS jml,(-1*a.banyak*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    (e.coacode||' '||e.coaname) AS coa
    FROM transaksi aa, transaksi_puyer_d  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND a.kode_brg in ('OBT00456','OBT01244','OBT00281','FA000068','OBT01060','OBT01067','AKS00074','OBT00063')
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg  $addsql  -- AND d.coa_inv BETWEEN 4308 AND 4311 -- =4310 --
    AND DATE(aa.tanggal)<= DATE('$edate')
    --GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    UNION ALL --adjusment
    (
    SELECT DATE(a.tgl_adj) AS tanggal,b.kode_brg_asli,b.nama_brg,(a.adjusment) AS jml,(a.adjusment*(CASE WHEN COALESCE(a.hargaratarata,0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    e.coacode||' '||e.coaname as coa
    FROM adjusment_gk  a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid /* AND a.isold='f' */ AND a.adjusment<>0
    AND a.kode_brg in ('OBT00456','OBT01244','OBT00281','FA000068','OBT01060','OBT01067','AKS00074','OBT00063')
    AND b.kel_brg=d.kel_brg  $addsql  -- AND d.coa_inv BETWEEN 4308 AND 4311
    AND DATE(a.tgl_adj)<= DATE('$edate')
    --GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    UNION ALL --input
    (
    SELECT DATE(a.tgl_stok) AS tanggal,b.kode_brg_asli,b.nama_brg,(a.jumlah_terima) AS jml,(a.jumlah_terima*(CASE WHEN a.harga_beli>0 THEN a.harga_beli ELSE COALESCE(b.hargaratarata,0) END)) AS total_amount,
    e.coacode||' '||e.coaname AS coa
    FROM stok_gudang_kecil a, mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg  $addsql  -- AND d.coa_inv BETWEEN 4308 AND 4311 -- AND a.kode_gk=1
    AND a.kode_brg in ('OBT00456','OBT01244','OBT00281','FA000068','OBT01060','OBT01067','AKS00074','OBT00063')
    AND DATE(a.tgl_stok)<= DATE('$edate')
    --AND (a.asal_barang IN (1,5,6,7,12) OR (a.kode_gk=1 AND a.asal_barang=0))
    AND (a.asal_barang IN (1,2,3,4,5,6,7,8,9,12) OR (a.kode_gk=1 AND a.asal_barang=0))
    AND a.jumlah_terima<>0
    --AND a.asal_barang IN (12) AND d.coa_inv=e.coaid
    --GROUP BY b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname
    )
    UNION ALL --labrad
    (
    SELECT DATE(a.log_time) AS tanggal,b.kode_brg_asli,b.nama_brg,(a.log_jumlah*-1) AS jml,(-1*(CASE WHEN coalesce(f.amount_other,0)>0 THEN f.amount_other ELSE (a.log_jumlah*COALESCE(b.hargaratarata,0)) END)) AS total_amount,
    e.coacode||' '||e.coaname AS coa
    FROM log_lab_rad a
    LEFT JOIN bill_patient_row f ON (a.llrid=f.bill_id AND f.bphid=39), mst_barang b, mst_golongan c, mst_kel_brg d,gl_coa e
    WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log,'f')='f'
    AND d.coa_inv=e.coaid
    AND a.kode_brg in ('OBT00456','OBT01244','OBT00281','FA000068','OBT01060','OBT01067','AKS00074','OBT00063')
    AND b.kel_brg=d.kel_brg  $addsql  -- AND d.coa_inv BETWEEN 4308 AND 4311 -- AND a.kode_gk=1
    AND DATE(a.log_time)<= DATE('$edate')
    --GROUP BY DATE(a.log_time),b.kode_brg_asli,b.nama_brg,e.coacode||' '||e.coaname,b.hargaratarata
    )
    ) x, mst_barang y
    WHERE x.kode_brg_asli=y.kode_brg_asli
    GROUP BY x.kode_brg_asli,x.nama_brg,x.coa
    ";/*}}}*/

      
    $sql = "SELECT a.kode_brg_asli,a.nama_brg,
      e.*
      FROM ($sql0) a 

      LEFT JOIN ($sql_fast) e ON (a.kode_brg_asli=e.kode_brg_asli)
      ";

    //echo "<pre>".htmlentities($sql)."</pre>";
   //exit;
    //$base->db->debug = true;

    //$this->tpl = $tpl;return;

    //sql untuk credit note/*{{{*/
    $sql_cn = "SELECT 
        SUM(CASE WHEN DATE(c.trans_date) < '$sdate' THEN a.debet-a.credit ELSE 0 END) AS cn_begin,
        SUM(CASE WHEN DATE(c.trans_date) BETWEEN '$sdate' AND '$edate' THEN a.debet-a.credit ELSE 0 END) AS cn_mov,
        SUM(CASE WHEN DATE(c.trans_date) <= '$edate' THEN a.debet-a.credit ELSE 0 END) AS cn_end
        /*
        DATE(c.trans_date) AS trans_date,d.typename, ''''||c.glcode AS glcode,c.gltid,
        b.coacode,b.coaname,debet,credit,replace(a.detailnote,'\r\n','.') AS detailnote,
        c.is_revjournal,a.reff_id AS reff_id_detail,c.reff_id AS reff_id_header
        ,(CASE WHEN c.is_revjournal='t' THEN c.reff_id ELSE c.gltid END)  AS parent_trans_id
        */
        FROM gl_transdetail a
        , gl_coa b,
        v_gl_trans c
        ,gl_transtype d
        WHERE
        a.coaid=b.coaid $addsql_cn AND a.gltid=c.gltid AND c.gttid = d.gttid AND d.gttid=22
        AND DATE(c.trans_date) <= '$edate'
        ---AND c.is_revjournal='f' AND is_reversed(a.gltid,'$sdate', '$edate',c.is_revjournal)='f'
        AND a.gltid NOT IN
        (SELECT z.reff_id
        FROM gl_trans z, gl_trans y WHERE z.is_revjournal='t' AND z.reff_id=y.gltid AND y.gttid=22
        AND DATE(z.trans_date) <= '$edate'
        AND DATE(y.trans_date) <= '$edate'
        GROUP BY z.reff_id
        HAVING COUNT(z.gltid)=1
        UNION ALL
        SELECT MAX(z.gltid)
        FROM gl_trans z, gl_trans y WHERE z.is_revjournal='t' AND z.reff_id=y.gltid AND y.gttid=22
        AND DATE(z.trans_date) <= '$edate'
        AND DATE(y.trans_date) <= '$edate'
        GROUP BY z.reff_id
        HAVING COUNT(z.gltid)=1)
      ";/*}}}*/
      
    //sql untuk misc. transaction/*{{{*/
    $sql_misc = "SELECT 
        SUM(CASE WHEN DATE(c.trans_date) < '$sdate' THEN a.debet-a.credit ELSE 0 END) AS cn_begin,
        SUM(CASE WHEN DATE(c.trans_date) BETWEEN '$sdate' AND '$edate' THEN a.debet-a.credit ELSE 0 END) AS cn_mov,
        SUM(CASE WHEN DATE(c.trans_date) <= '$edate' THEN a.debet-a.credit ELSE 0 END) AS cn_end
        FROM gl_transdetail a
        , gl_coa b,
        v_gl_trans c
        ,gl_transtype d
        WHERE
        a.coaid=b.coaid $addsql_cn AND a.gltid=c.gltid AND c.gttid = d.gttid AND d.gttid NOT IN (22,1,3,5,11,20,31,24)
        AND DATE(c.trans_date) <= '$edate'
        ---AND c.is_revjournal='f' AND is_reversed(a.gltid,'$sdate', '$edate',c.is_revjournal)='f'
        AND a.gltid NOT IN
        (SELECT z.reff_id
        FROM gl_trans z, gl_trans y WHERE z.is_revjournal='t' AND z.reff_id=y.gltid AND y.gttid NOT IN (22,1,3,5,11,20,31,24)
        AND DATE(z.trans_date) <= '$edate'
        AND DATE(y.trans_date) <= '$edate'
        GROUP BY z.reff_id
        HAVING COUNT(z.gltid)=1
        UNION ALL
        SELECT MAX(z.gltid)
        FROM gl_trans z, gl_trans y WHERE z.is_revjournal='t' AND z.reff_id=y.gltid AND y.gttid NOT IN (22,1,3,5,11,20,31,24)
        AND DATE(z.trans_date) <= '$edate'
        AND DATE(y.trans_date) <= '$edate'
        GROUP BY z.reff_id
        HAVING COUNT(z.gltid)=1)
      ";/*}}}*/
    //echo "<pre>".htmlentities($sql_cn)."</pre>";
    //exit;

    //refresh cache
    if ($this->get_var('tbtype') == 'yes')
    {
      $rs = @$base->db->CacheFlush($sql);
      $rs_cn = @$base->db->CacheFlush($sql_cn);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$rmonth,2,$ryear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }

    $base->db->debug = true;
    
    $rs = $base->db->CacheExecute($cache_expired,$sql);
    $rs_cn = $base->db->CacheExecute($cache_expired,$sql_cn);
    $rs_misc = $base->db->CacheExecute($cache_expired,$sql_misc);

    if (($rs->EOF) && ($rs_cn->EOF))
    {
      $tpl->Assign('row','');
    }
    


    $tot0 = $tot_in = $tot_out = $tot1 = $i = 0;
    while (!$rs->EOF)
    {
      if (($rs->fields['total_amount_0']==0) && ($rs->fields['total_amount_in']==0) && ($rs->fields['total_amount_out']==0) && ($rs->fields['total_amount_1'] == 0))
      {
        $rs->moveNext();
        continue;
      }

      if ($rs->fields['jml']==0)
      {
        //$rs->fields['total_amount_0'] = 0;
      }
      if ($rs->fields['jml_saldo']==0)
      {
        //$rs->fields['total_amount_1'] = 0;
      }
      //echo "intval({$rs->fields['total_amount_0']}+{$rs->fields['total_amount_in']}+{$rs->fields['total_amount_out']}+{$rs->fields['total_amount_1']})<br>";
      $i++;
      //hack
      $rs->fields['total_amount_out'] = abs($rs->fields['total_amount_out']);
      $rs->fields['jml_out'] = abs($rs->fields['jml_out']);
      //hack
      $tot0 += $rs->fields['total_amount_0'];
      $tot_in += $rs->fields['total_amount_in'];
      $tot_out += $rs->fields['total_amount_out'];
      $tot1 += $rs->fields['total_amount_1'];
      $tpl->assignDynamic('row',array(
        'NO' => $i,
        'COA' => $coa,
        'ITEM' => $rs->fields['nama_brg'],
        'CODE' => $rs->fields['kode_brg_asli'],
        'QTY1' => $rs->fields['jml'],
        'QTY2' => $rs->fields['jml_in'],
        'QTY3' => $rs->fields['jml_out'],
        'QTY4' => $rs->fields['jml_saldo'],
        'TOT1' => $this->format_money($base,$rs->fields['total_amount_0']),
        'TOT2' => $this->format_money($base,$rs->fields['total_amount_in']),
        'TOT3' => $this->format_money($base,$rs->fields['total_amount_out']),
        'TOT4' => $this->format_money($base,$rs->fields['total_amount_1']),
        'DEB' => $this->format_money($base,$rs->fields['debet']),
        'CRE' => $this->format_money($base,$rs->fields['credit']),
        'BY' => $rs->fields['name_real'],
        'GL' => $rs->fields['glcode'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    //isi credit note/*{{{*/
    if (!$rs_cn->EOF)
    {
      $i++;
      $tot0 += $rs_cn->fields['cn_begin'];
      $tot_in += ($rs_cn->fields['cn_mov']>0) ? $rs_cn->fields['cn_mov'] : 0;
      $tot_out += ($rs_cn->fields['cn_mov']<0) ? abs($rs_cn->fields['cn_mov']) : 0;
      $tot1 += $rs_cn->fields['cn_end'];
      $tpl->assignDynamic('row',array(
        'NO' => $i,
        'COA' => '',
        'ITEM' => 'Credit Note',
        'CODE' => 'Credit Note',
        'QTY1' => '',
        'QTY2' => '',
        'QTY3' => '',
        'QTY4' => '',
        'TOT1' => $this->format_money($base,$rs_cn->fields['cn_begin']),
        'TOT2' => $this->format_money($base,(($rs_cn->fields['cn_mov']>0) ? $rs_cn->fields['cn_mov'] : 0)),
        'TOT3' => $this->format_money($base,(($rs_cn->fields['cn_mov']<0) ? abs($rs_cn->fields['cn_mov']) : 0)),
        'TOT4' => $this->format_money($base,$rs_cn->fields['cn_end']),
        'DEB' => $this->format_money($base,''),
        'CRE' => $this->format_money($base,''),
        'BY' => '',
        'GL' => '',
      ));
      $tpl->parseConcatDynamic('row');
     
    }/*}}}*/

    //isi misc. /*{{{*/
    if (!$rs_misc->EOF)
    {
      $i++;
      $tot0 += $rs_misc->fields['cn_begin'];
      $tot_in += ($rs_misc->fields['cn_mov']>0) ? $rs_misc->fields['cn_mov'] : 0;
      $tot_out += ($rs_misc->fields['cn_mov']<0) ? abs($rs_misc->fields['cn_mov']) : 0;
      $tot1 += $rs_misc->fields['cn_end'];
      $tpl->assignDynamic('row',array(
        'NO' => $i,
        'COA' => '',
        'ITEM' => 'Misc.',
        'CODE' => 'Misc.',
        'QTY1' => '',
        'QTY2' => '',
        'QTY3' => '',
        'QTY4' => '',
        'TOT1' => $this->format_money($base,$rs_misc->fields['cn_begin']),
        'TOT2' => $this->format_money($base,(($rs_misc->fields['cn_mov']>0) ? $rs_misc->fields['cn_mov'] : 0)),
        'TOT3' => $this->format_money($base,(($rs_misc->fields['cn_mov']<0) ? abs($rs_misc->fields['cn_mov']) : 0)),
        'TOT4' => $this->format_money($base,$rs_misc->fields['cn_end']),
        'DEB' => $this->format_money($base,''),
        'CRE' => $this->format_money($base,''),
        'BY' => '',
        'GL' => '',
      ));
      $tpl->parseConcatDynamic('row');
     
    }/*}}}*/

    if ($i==0)
    {
      $tpl->Assign('row','');
    }

    
    //$this->tpl = $tpl; return;

    $tpl->Assign(array(
      'TGL' => "From ".$this->get_var('startdate')." Until ".$this->get_var('enddate'),
      'DEPT' => $dept,
      'TGL1' => $this->get_var('startdate'),
      'TGL2' => $this->get_var('enddate'),
      'COA' => $coa,
      'COAID' => $coaid,
      'TOT1' => $this->format_money($base,$tot0),
      'TOT2' => $this->format_money($base,$tot_in),
      'TOT3' => $this->format_money($base,$tot_out),
      'TOT4' => $this->format_money($base,$tot1),
    ));


    $tpl->echoParsedPage();exit;
    
  }/*}}}*/

  function sub_report_stock_racikan_report ($base)/*{{{*/
  {
    loadclass('dateparse');
    loadclass('modules.autogen');
    $dp = new dateparse;
    set_time_limit(0);
    $tpl = $base->_get_tpl('one_var.html');

    $sdate = $dp->iddate2isodate($this->get_var('startdate',date('d-m-Y')));
    $edate = $dp->iddate2isodate($this->get_var('enddate',date('d-m-Y')));
    $coaid = intval($this->get_var('coaid',0));


    $sql = "SELECT DATE(aa.tanggal) AS tanggal, b.kode_brg_asli, b.nama_brg, (a.banyak) AS jml, (a.banyak*(CASE WHEN COALESCE(a.hargaratarata, 0)>0 THEN a.hargaratarata ELSE b.hargaratarata END)) AS total_amount,
    (e.coacode||' '||e.coaname) AS coa
    --,a.kode_trans_d
    --,bpr.bpid,bpr.description,bpr.regpid
    ,regp.no_reg
    FROM transaksi aa,  transaksi_puyer_d  a,  mst_barang b,  mst_golongan c,  mst_kel_brg d, gl_coa e
    ,bill_patient_row bpr ,regpatient regp
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan AND COALESCE(c.is_log, 'f')='f'
    AND d.coa_inv=e.coaid
    AND b.kel_brg=d.kel_brg   AND d.coa_inv = $coaid
    AND DATE(aa.tanggal)<= DATE('$edate')
    --AND b.kode_brg_asli='MKTHEOBRON' 
    AND DATE(aa.tanggal) >= DATE('$sdate')
    AND bpr.bphid IN (16,29,39,40) AND bpr.bill_id=a.kode_trans_d AND bpr.regpid=regp.regpid";


    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_ap','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['title'] = 'List Stock Dalam Racikan';
    $ag->modval['list']['orderby'] = "f[nama_supp]=y&f[duedate]=y&f[ref_text]=y&f[pocode]=y&f[apcode]=AP#&f[mystat]=y";
    $ag->modval['list']['gridHeader'] = "f[]=Date&f[]=Stock Code&f[]=Stock Name&f[]=Qty&f[]=Amount&f[]=COA&f[]=Reg. No";
    //$ag->modval['list']['filter_fields'] = "f[mystatus@eq@2]=Not Processed&f[mystatus@eq@1]=Rejected&f[mystatus@eq@3]=Tobe Approved by Manajer&f[mystatus@eq@4]=Approved&f[mystatus@neq@-1]=ALL";
    $ag->modval['list']['filter_fields'] = "";

    //export to excell
    $ag->modval['list']['export_xls'] = 'y';

    //$ag->modval['list']['search_date_range'] = "f[gaa.mydate]=y";
    $ag->modval['list']['search_date_range'] = "";
    $ag->modval['list']['search_fields'] = "";
    //$ag->modval['list']['search_fields'] = "f[regp.no_reg]=Reg. No";

    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
    $this->tpl = $tpl;


  }/*}}}*/
  
  function sub_report_master_stat_report ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('master_stat_report.html');
    $ryear = intval($this->get_var('ryear',date('Y')));
    $rmonth = intval($this->get_var('rmonth',date('m')));
    $tpl->defineDynamicBlock(array('row'));

    //stat barang
    $sql = "SELECT COUNT(a.kode_brg) FROM mst_barang a
      WHERE date_trunc('month',a.create_time)<='$ryear-$rmonth-01'";
    $val = $base->dbGetOne($sql);
    $tpl->assignDynamic('row',array(
        'TITLE' => 'Master Item Count',
        'DETAIL' => $val,
    ));
    $tpl->parseConcatDynamic('row');

    //penjamin
    $sql = "SELECT COUNT(a.ifirm_id) FROM insurance_firm a
      WHERE date_trunc('month',a.create_time)<='$ryear-$rmonth-01'";
    $val = $base->dbGetOne($sql);
    $tpl->assignDynamic('row',array(
        'TITLE' => 'Master Insurance Firm',
        'DETAIL' => $val,
    ));
    $tpl->parseConcatDynamic('row');


    $tpl->Assign(array(
      'YEAR' => $ryear,
      'MONTH' => $rmonth,
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function _gen_top_by_spec ($base,&$tpl,$dept,$block,$id,$arr)/*{{{*/
  {
    $i = 0;
    $tot_rev3 = $tot_profit3 = $tot_cogs3 = $tot_jml3 = 0;
    $tot_prev3 = $tot_pgros3 = 0;

    foreach ($arr as $k=>$v)
    {
      if (strtolower($v['DEPT']) != strtolower($dept))
      {
        continue;
      }
      $tot_jml3 += $v['NUMPAT'];
    }
      
    foreach ($arr as $k=>$v)
    {
      if (strtolower($v['DEPT']) != strtolower($dept))
      {
        continue;
      }
      
      $tot_rev3 += $v['BILL'];
      $profit = $v['BILL']-$v['COGS'];
      $tot_profit3 += $profit;
      $tot_cogs3 += $v['COGS'];
      
      $i++;
      if ($total_patient==0)
      {
        $total_patient = 1;
      }
      $tpl->assignDynamic($block,array(
        'DR'  => $v['DR'],
        'NUMPAT'  => $v['NUMPAT'],
        'BILL'  => $this->format_money($base,$v['BILL']),
        'COGS'  => $this->format_money($base,$v['COGS']),
        'GROS'  => $this->format_money($base,$v['GROS']),
        'DEPT'  => $v['DEPT'],
        'PNUMPAT' => round($v['NUMPAT']*100/$tot_jml3,2).'%',
      ));
      $tpl->parseConcatDynamic($block);
    }

    $tpl->assign(array(
      'TNUMPAT'.$id  => $tot_jml3,
      'TCOGS'.$id => $this->format_money($base,$tot_cogs3),
      'TBILL'.$id => $this->format_money($base,$tot_rev3),
      'TGROS'.$id  => $this->format_money($base,$tot_profit3),
    ));


  }/*}}}*/

  function _fill_static_report ($base,&$tpl)/*{{{*/
  {
    loadclass('dateparse');
    $dp = new dateparse;
    if ($this->get_var('rmonth') == 1)
    {
      $prevyear = $this->get_var('ryear')-1;
      $prevmonth = 12;
    }
    else
    {
      $prevyear = $this->get_var('ryear');
      $prevmonth = $this->get_var('rmonth')-1;
    }
    
    $tpl->Assign(array(
      'PERIOD'  => "as of ".$dp->monthnamelong[$this->get_var('rmonth')] .', '.$this->get_var('ryear'),
      'SID' => MYSID,
      'RMONTH' => $this->get_var('rmonth'),
      'RYEAR' => $this->get_var('ryear'),
      'LBL0'  => $dp->monthnamelong[$this->get_var('rmonth')] .'-'.$this->get_var('ryear'),
      'LBL1'  => $dp->monthnamelong[$prevmonth] .'-'.$prevyear,
      'BL0' => $dp->monthname[$this->get_var('rmonth')].'-'.$this->get_var('ryear'),
      'BL1' => $dp->monthname[$prevmonth].'-'.$prevyear,
      'BLN0' => $dp->monthname[$this->get_var('rmonth')].'-'.$this->get_var('ryear'),
      'BLN1' => $dp->monthname[$prevmonth].'-'.$prevyear,
      'MONTH' => $dp->monthname[$this->get_var('rmonth')],
      'TGL1'  => $this->get_var('startdate'),
      'TGL2'  => $this->get_var('enddate'),
    ));
  }/*}}}*/

  function _group_to_department ($group)/*{{{*/
  {
    if ($group=='OTHER OPERATION - OBGYN' || $group=='PARTUS NORMAL' || $group=='KURETASE' || $group=='SECTIO')
    {
      return 'OBSGYN';
    }
    else
    {
      return substr($group,8);
    }
  }/*}}}*/

  function sub_report_revenue_by_class ($base)/*{{{*/
  {
  	//$base->db->debug = true;
		$tpl = $base->_get_tpl('analysis_report_rev_by_class.html');
		$tpl->defineDynamicBlock('row');
		$this->_fill_static_report($base,$tpl);
    $ryear = intval($this->get_var('ryear',date('Y')));
    $rmonth = intval($this->get_var('rmonth',date('m')));
    $tbtype = $this->get_var('tbtype');
		
		if ($rmonth == 1)
    {
      $prevyear = $this->get_var('ryear')-1;
      $prevmonth = 12;
    }
    else
    {
      $prevyear = $this->get_var('ryear');
      $prevmonth = $this->get_var('rmonth')-1;
    }

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=revenue_by_class'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
      //$tpl->defineDynamicBlock(array('apus'));
      //$tpl->Assign('apus','');
    }
		
		$sql = "SELECT CASE WHEN b.is_inpatient='f' THEN 'Outpatient' 
									 WHEN e.class_name IS NULL THEN 'OTHER Class'
									 ELSE e.class_name END AS class_names
							, sum(COALESCE(a.credit,0)-COALESCE(a.debet,0)) as bill
							, CASE WHEN b.is_inpatient='f' THEN 2 
										WHEN e.class_name IS NULL THEN 1 END AS ordby
						FROM gl_coa g, gl_trans f, gl_transdetail a
						LEFT JOIN regpatient b ON (a.regpid=b.regpid)
						LEFT JOIN hotel_bed c ON (c.hbid=b.current_bed_nr)
						LEFT JOIN hotel_room d ON (d.hrid=c.hrid)
						LEFT JOIN hotel_class e ON (e.hcid=d.hcid)
						WHERE f.gltid=a.gltid AND a.coaid=g.coaid AND (substr(g.coacode::text, 1, 1)::integer) > 3
							AND date_trunc('month', f.trans_date) = '".$ryear."-".$rmonth."-1'
						GROUP BY class_names, ordby
						ORDER BY ordby DESC, class_names";
		
		if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$prevmonth,2,$prevyear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }
    $rs = $base->db->CacheExecute($cache_expired,$sql);
		
		if($rs->EOF)
			$tpl->assign('row', '');
		
		$total_bill = 0;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'CLASS'	=> $rs->fields['class_names'],
				'BILL'	=> $this->format_money($base,$rs->fields['bill']),
			));
			$tpl->parseConcatDynamic('row');
			
			$total_bill += $rs->fields['bill'];
			$rs->moveNext();
		}
		
		$tpl->assign('BILL', $this->format_money($base,$total_bill));
		$this->tpl = $tpl;
  }/*}}}*/
	
	function sub_report_revenue_by_firm($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('analysis_report_rev_by_firm.html');
		$tpl->defineDynamicBlock('row');
		$this->_fill_static_report($base,$tpl);
    $ryear = intval($this->get_var('ryear',date('Y')));
    $rmonth = intval($this->get_var('rmonth',date('m')));
    $tbtype = $this->get_var('tbtype');
		
		if ($rmonth == 1)
    {
      $prevyear = $this->get_var('ryear')-1;
      $prevmonth = 12;
    }
    else
    {
      $prevyear = $this->get_var('ryear');
      $prevmonth = $this->get_var('rmonth')-1;
    }

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=revenue_by_firm'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
      //$tpl->defineDynamicBlock(array('apus'));
      //$tpl->Assign('apus','');
    }
		
		$sql = "SELECT CASE WHEN fgname IS NULL THEN 'OTHER' ELSE fg.fgname END AS fgname
							, SUM(COALESCE(a.credit,0)-COALESCE(a.debet,0)) as bill
							, CASE WHEN fgname IS NULL THEN 1 END AS ordby
						FROM gl_coa g, gl_trans f, gl_transdetail a
						LEFT JOIN regpatient b ON (a.regpid=b.regpid)
						LEFT JOIN firm_group fg ON (fg.fgid=b.fgid)
						WHERE f.gltid=a.gltid AND a.coaid=g.coaid AND (substr(g.coacode::text, 1, 1)::integer) > 3
						/* AND f.gttid=3 */ AND date_trunc('month', f.trans_date) = '".$ryear."-".$rmonth."-1'
						GROUP BY fgname
						ORDER BY ordby DESC, fgname";
		
		if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$prevmonth,2,$prevyear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }
    $rs = $base->db->CacheExecute($cache_expired,$sql);
		
		if($rs->EOF)
			$tpl->assign('row', '');
		
		$total_bill = 0;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'CLASS'	=> $rs->fields['fgname'],
				'BILL'	=> $this->format_money($base,$rs->fields['bill']),
			));
			$tpl->parseConcatDynamic('row');
			
			$total_bill += $rs->fields['bill'];
			$rs->moveNext();
		}
		
		$tpl->assign('BILL', $this->format_money($base,$total_bill));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_report_revenue_by_dept($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('analysis_report_rev_by_department.html');
		$tpl->defineDynamicBlock('row');
		$this->_fill_static_report($base,$tpl);
    $ryear = intval($this->get_var('ryear',date('Y')));
    $rmonth = intval($this->get_var('rmonth',date('m')));
    $tbtype = $this->get_var('tbtype');
		
		if ($rmonth == 1)
    {
      $prevyear = $this->get_var('ryear')-1;
      $prevmonth = 12;
    }
    else
    {
      $prevyear = $this->get_var('ryear');
      $prevmonth = $this->get_var('rmonth')-1;
    }

    if ($this->get_var('xls')=='yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
        'filename=revenue_by_firm'.$mode.'_'."{$ryear}-{$rmonth}".'.xls');
      $this->no_format_money = true;
      //$tpl->defineDynamicBlock(array('apus'));
      //$tpl->Assign('apus','');
    }
		
		$sql = "SELECT CASE WHEN b.current_dept_nr IS NULL THEN 'OTHER' ELSE c.name_short END AS dept_name
							, SUM(COALESCE(a.credit,0)-COALESCE(a.debet,0)) as bill
							, CASE WHEN b.current_dept_nr IS NULL THEN 1 END AS ordby
						FROM gl_coa g, gl_trans f, gl_transdetail a
						LEFT JOIN regpatient b ON (a.regpid=b.regpid)
						LEFT JOIN department c ON (c.did=b.current_dept_nr)
						WHERE f.gltid=a.gltid AND a.coaid=g.coaid AND (substr(g.coacode::text, 1, 1)::integer) > 3
						/* AND f.gttid=3 */ AND date_trunc('month', f.trans_date) = '".$ryear."-".$rmonth."-1'
						GROUP BY b.current_dept_nr,dept_name
						ORDER BY ordby DESC, dept_name";
		
		if ($this->get_var('tbtype') == 'yes')
    {
      $rs = $base->db->CacheFlush($sql);
    }
    //bila bulan yang di cari adalah sebelum bulan ini maka
    //buat expirednya di besarkan bertahun2...
    if (mktime(0,0,0,$prevmonth,2,$prevyear) < mktime(0,0,0,date('m'),1,date('Y')))
    {
      $cache_expired = 3600*24*360*10;
    }
    else //23 jam
    {
      $cache_expired = 3600*23;
    }
    $rs = $base->db->CacheExecute($cache_expired,$sql);
		
		if($rs->EOF)
			$tpl->assign('row', '');
		
		$total_bill = 0;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'DEPT'	=> $rs->fields['dept_name'],
				'BILL'	=> $this->format_money($base,$rs->fields['bill']),
			));
			$tpl->parseConcatDynamic('row');
			
			$total_bill += $rs->fields['bill'];
			$rs->moveNext();
		}
		
		$tpl->assign('BILL', $this->format_money($base,$total_bill));
		$this->tpl = $tpl;
	}/*}}}*/
  
}

// vim: sw=2 ts=2 foldmethod=marker cindent 
?>
