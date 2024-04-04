<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
class custom_accounting extends dash_
{
	var $tpl      = "";
	var $modname  = "custom_accounting";
  var $chartdir = "assets/dash/FusionCharts_Evaluation/Charts";
  var $chartjs = "FusionCharts.js";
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
  //default, realtime ngambil dari table dash_configs
  var $conf = array(
      'accounting_coacode_sales_by_class' => '420',
      'accounting_coacode_sales_op' => '410',
      /*
      'accounting_coacode_sales_lab_op' => '410180',
      'accounting_coacode_sales_rad_op' => '410185',
      'accounting_coacode_sales_lab_ip' => '420180',
      'accounting_coacode_sales_rad_ip' => '420185',
      */
  );
	
	function custom_accounting(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("custom_accounting: base class not loaded");
		//run parent's constructor
		$this->Modules();
    //setup config
    $this->setup_config($base);

		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("custom_accounting: no submenu '$submenu' function");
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
        else return $this->sub_mainpage($base);
    }/*}}}*/

  function setup_config ($base)/*{{{*/
  {
    foreach ($this->conf as $k=>$v)
    {
      $sql = "SELECT value FROM dash_configs WHERE confname='{$k}'";
      $val = $base->dbGetOne($sql);
      if ($val == '')
      {
        $sql = "INSERT INTO dash_configs (confname,value) VALUES ('{$k}','{$v}')";
        $base->dbquery($sql);
        $val = $v;
      }
      $this->conf[$k] = $val;
    }
  }/*}}}*/

  function sub_mainpage ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('dash_custom_acc.html');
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
    
    $dccid = $this->get_var('dccid');
    $sql = "SELECT * FROM (SELECT DISTINCT ON (dccid) class_name, coalesce(dccid,-1),hcid FROM hotel_class) d
      ORDER BY hcid";
    $rs = $base->dbquery($sql);
    $tpl->Assign('CLASS',$rs->getMenu2('dccid',$dccid,true,true,17,'class="textbox"'));

    $dccid = $this->get_var('did');
    $sql = "SELECT * FROM (SELECT DISTINCT ON (did) UPPER(name_short) AS name_short, did, dccid FROM department WHERE dept_type IN ('0','1')) d
      ORDER BY name_short";
    $rs = $base->dbquery($sql);
    $tpl->Assign('DEPT',$rs->getMenu2('did',$did,true,true,20,'class="textbox"'));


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
      'SESSNAME' => session_name(),
      'RSID' => session_id(),
      'MYFRM' => 'frm' . rand(0,10000),
    ));

    $this->tpl = $tpl;
  }/*}}}*/


  function sub_show_chart ($base)/*{{{*/
  {
    $reptype = $this->get_var('reptype');
    if (method_exists($this,"sub_chart_$reptype") && (!eregi('controller',$reptype)))
    { 
        $func = "sub_chart_$reptype";
        $this->$func($base);
    }
    else return $this->sub_mainpage($base);

  }/*}}}*/


  function sub_chart_dashboard_yearly($base, $return_string=false)/*{{{*/
  {
    $ryear = $this->get_var('ryear',date('Y'));
    $dp = new dateparse;

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',500);
      $h = $this->get_var('h',400);
      $this->Q['w'] = $w;
      $this->Q['h'] = $h;
      $this->Q['rmonth'] = -1;

      //$chart1 = $this->sub_chart_total_sales_summary_by_coa($base,true);
      //link

      $mylink2 = array(
        $this->conf['accounting_coacode_sales_by_class'].'_any' => array(
          'obj' => 'myChart_sales_by_any', 
          'url' => '?mod=dash_custom_accounting&cmd=show_chart&reptype=sales_by_any&getdata=yes&ryear='.$ryear.'&'.MYSID,
          'id'  => "chartContainer_sales_by_any"
          ),
        $this->conf['accounting_coacode_sales_by_class'].'_type' => array(
          'obj' => 'myChart_sales_by_type', 
          'url' => '?mod=dash_custom_accounting&cmd=show_chart&reptype=sales_by_type&tipe=income_class&getdata=yes&ryear='.$ryear.'&'.MYSID,
          'id'  => "chartContainer_sales_by_type"
          ),
        $this->conf['accounting_coacode_sales_op'].'_any' => array(
          'obj' => 'myChart_sales_by_any', 
          'url' => '?mod=dash_custom_accounting&cmd=show_chart&reptype=sales_by_any&tipe=income_outpatient&getdata=yes&ryear='.$ryear.'&'.MYSID,
          'id'  => "chartContainer_sales_by_any"
          ),
        $this->conf['accounting_coacode_sales_op'].'_type' => array(
          'obj' => 'myChart_sales_by_type', 
          'url' => '?mod=dash_custom_accounting&cmd=show_chart&reptype=sales_by_type&tipe=income_outpatient&getdata=yes&ryear='.$ryear.'&'.MYSID,
          'id'  => "chartContainer_sales_by_type"
          ),

      );
      $chart2 = $this->sub_chart_total_income_cost_by_coa($base,true,$mylink2);
      $urldec = base64_encode(serialize($mylink2));

      $mylink = array(
        array(
          'obj' => 'myChart_total_income_cost_by_coa', 
          'url' => '?mod=dash_custom_accounting&cmd=show_chart&reptype=total_income_cost_by_coa&getdata=yes&ryear='.$ryear.'&mylink='.$urldec.'&'.MYSID,
          'id'  => "chartContainer_total_income_cost_by_coa"
          ),
        array(
          'obj' => 'myChart_total_gross_margin', 
          'url' => '?mod=dash_custom_accounting&cmd=show_chart&reptype=total_gross_margin&getdata=yes&ryear='.$ryear.'&'.MYSID,
          'id'  => "chartContainer_total_gross_margin"
          )
      );
      $chart1 = $this->sub_chart_sales_summary_by_coa($base,true,$mylink);


      $chart3 = $this->sub_chart_total_gross_margin($base,true);
      $chart4 = $this->sub_chart_sales_by_type($base,true);
      $chart5 = $this->sub_chart_sales_by_any($base,true);
      $this->Q['rmonth'] = -1;
      //$chart3 = $this->sub_chart_total_income_by_coa($base,true);
      $txt = '
        <script>
        function drill_down(theobj,theurl,thechart)
        {
          var mytheobj = MWJ_findObj(theobj);
          mytheobj.setXMLUrl(theurl);
          mytheobj.render(thechart);
        }
        </script>
        <table oorder="0" align="center" cellpadding="0" cellspacing="0" bgcolor="#FFFFFF">
        <tr><td>'.$chart1.'</td><td>'.$chart2.'</td><td>'.$chart3.'</td></tr>
        <tr><td>'.$chart4.'</td><td>'.$chart5.'</td><td>'.$chart6.'</td></tr>
        </table>
        ';
      $tpl->Assign('ONE',$txt);
      //$tpl->parseConcat();

      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
	}/*}}}*/

  //===========================================================================

  function sub_chart_total_sales_summary_by_coa($base, $return_string=false)/*{{{*/
  {
    $dp = new dateparse;
    $ryear = $this->get_var('ryear',date('Y'));
    $ryear0 = $ryear - 1;

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',500);
      $h = $this->get_var('h',300);
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="total_sales_summary_by_coa">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChart_total_sales_summary_by_coa = new FusionCharts( "'.$this->chartdir.'/MSLine.swf", 
      "mytotal_sales_summary_by_coa", "'.$w.'", "'.$h.'", "0", "1" );
      myChart_total_sales_summary_by_coa.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=total_sales_summary_by_coa&getdata=yes&rmonth='.$rmonth.'&ryear='.$ryear.'&'.MYSID.'");
      //FusionCharts.setCurrentRenderer("javascript");
      myChart_total_sales_summary_by_coa.render("total_sales_summary_by_coa");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
    else
    {
      /*
      LoadClass('modules.accounting');
      $acc = new Accounting($base,'_dummy');
      $acc->Q = $this->Q;
      $acc->P = $this->P;
      $acc->Q['rmonth'] = '';
      $acc->Q['real'] = 'y';
      $acc->sub_balance_ledger_tb($base,false,true);
      $acc->Q['ryear'] = $ryear0;
      $acc->sub_balance_ledger_tb($base,false,true);
      */
      $data  = $data0 = array();
    //print_r($this->Q);exit;
      $xml = "<chart showBorder='0' bgColor='FFFFFF' caption='Total Revenue Summary' yAxisName='Amount' showValues='0'> \n";
      $xml .= "<categories>\n";
      for ($i = 1; $i<=12; $i++)
      {
        $xml .= "<category Label=\"{$dp->monthname[$i]}\"/>\n";
      }
      $xml .= "</categories>\n";

      $sql = "SELECT g.gpbegin AS bln,
          SUM(a.amount1) AS amount1, 
          SUM(a.amount2) AS amount2, 
          SUM(a.amount3) AS amount3, 
          SUM(a.amount4) AS amount4, 
          SUM(a.amount5) AS amount5, 
          SUM(a.amount6) AS amount6, 
          SUM(a.amount7) AS amount7, 
          SUM(a.amount8) AS amount8, 
          SUM(a.amount9) AS amount9, 
          SUM(a.amount10) AS amount10, 
          SUM(a.amount11) AS amount11, 
          SUM(a.amount12) AS amount12
          FROM gl_summary a
          JOIN (SELECT * FROM gl_period WHERE (DATE('$ryear0-01-01') BETWEEN gpbegin AND gpend) 
          OR (DATE('$ryear-01-01') BETWEEN gpbegin AND gpend) LIMIT 2) g ON (g.gpid=a.gpid)
          JOIN (SELECT coaid,coaname,coacode,coatid FROM gl_coa WHERE coatid = 4) e ON (a.coaid=e.coaid )
          GROUP BY g.gpbegin";

      $rs = $base->dbquery($sql);
      $tot = 0;
      while (!$rs->EOF)
      {
        $blns = explode('-',$rs->fields['bln']);
        for($i=1; $i<=12; $i++)
        {
          if ($rs->fields['amount'.$i] != 0)
            $data[$blns[0]][$i] = $rs->fields['amount'.$i];
        }
        //$data[$blns[0]][intval($blns[1])] = $rs->fields['amo'];
        $rs->moveNext();
      }
      //print_r($data);
      //
      foreach ($data as $k=>$v)
      {
        $xml .= "<dataset seriesName=\"$k\">\n";

        for ($i = 1; $i<=12; $i++)
        {
          $xml .= "<set  value='{$v[$i]}' />\n";
        }
        $xml .= "</dataset>\n";
      }

      $xml .= "</chart>";
      echo $xml;exit;
    }
	}/*}}}*/

  //data langsung dari gl_trans
  function sub_chart_total_sales_summary_by_coa_realtime($base, $return_string=false)/*{{{*/
  {
    $dp = new dateparse;
    $ryear = $this->get_var('ryear',date('Y'));
    $ryear0 = $ryear - 1;

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',500);
      $h = $this->get_var('h',300);
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="total_sales_summary_by_coa">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChart_total_sales_summary_by_coa = new FusionCharts( "'.$this->chartdir.'/MSLine.swf", 
      "mytotal_sales_summary_by_coa", "'.$w.'", "'.$h.'", "0", "1" );
      myChart_total_sales_summary_by_coa.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=total_sales_summary_by_coa&getdata=yes&rmonth='.$rmonth.'&ryear='.$ryear.'&'.MYSID.'");
      //FusionCharts.setCurrentRenderer("javascript");
      myChart_total_sales_summary_by_coa.render("total_sales_summary_by_coa");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
    else
    {
      LoadClass('module.accounting');
      $acc = new Accounting($base,'_dummy');
      $acc->Q = $this->Q;
      $acc->P = $this->P;
      $acc->Q['rmonth'] = '';
      $acc->Q['real'] = 'y';
      //$acc->sub_balance_ledger_tb($base,false,true);
      $acc->Q['ryear'] = $ryear0;
      //$acc->sub_balance_ledger_tb($base,false,true);
      $data  = $data0 = array();
    //print_r($this->Q);exit;
      //$xml = "<chart caption='Sales Summary by Account $ryear' yAxisName='Amount' showValues='0' useRoundEdges='1' numberScaleValue='1000,1000,1000' numberScaleUnit='K,M,B' formatNumber='1' formatNumberScale='1' defaultNumberScale='M'> \n";
      $xml = "<chart showBorder='0' bgColor='FFFFFF' caption='Total Sales Summary' yAxisName='Amount' showValues='0'> \n";
      $xml .= "<categories>\n";
      for ($i = 1; $i<=12; $i++)
      {
        $xml .= "<category Label=\"{$dp->monthname[$i]}\"/>\n";
      }
      $xml .= "</categories>\n";

      $sql = "SELECT SUM(CASE WHEN DATE_TRUNC('year',a.trans_date)='$ryear-01-01' THEN b.credit-b.debet ELSE 0 END) AS amo
       , SUM(CASE WHEN DATE_TRUNC('year',a.trans_date)='$ryear0-01-01' THEN b.credit-b.debet ELSE 0 END) AS amo0
       , date_trunc('month',a.trans_date) AS bln
          FROM gl_trans a, gl_transdetail b
          JOIN (SELECT coaid,coaname,coacode,coatid FROM gl_coa WHERE coatid = 4) e ON (b.coaid=e.coaid )
          WHERE a.gltid=b.gltid AND a.is_posted='t'
          AND DATE(a.trans_date) BETWEEN '$ryear0-01-01' AND '$ryear-12-31'
          GROUP BY date_trunc('month',a.trans_date)";

      $rs = $base->dbquery($sql);
      $tot = 0;
      while (!$rs->EOF)
      {
        $blns = explode('-',$rs->fields['bln']);
        $data[$blns[0]][intval($blns[1])] = $rs->fields['amo0'] + $rs->fields['amo'];
        //$data[$blns[0]][intval($blns[1])] = $rs->fields['amo'];
        $rs->moveNext();
      }
      //print_r($data);
      //
      foreach ($data as $k=>$v)
      {
        $xml .= "<dataset seriesName=\"$k\">\n";

        for ($i = 1; $i<=12; $i++)
        {
          $xml .= "<set  value='{$v[$i]}' />\n";
        }
        $xml .= "</dataset>\n";
      }

      $xml .= "</chart>";
      echo $xml;exit;
    }
	}/*}}}*/

  //===========================================================================

  function sub_chart_sales_summary_by_coa($base, $return_string=false,$mylink='')/*{{{*/
  {
    $dp = new dateparse;
    $ryear = $this->get_var('ryear',date('Y'));
    $ryear0 = $ryear - 1;

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',500);
      $h = $this->get_var('h',300);
      if (is_array($mylink))
      {

        $url_link = '&mylink='.base64_encode(serialize($mylink));
      }
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="sales_summary_by_coa">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChart_sales_summary_by_coa = new FusionCharts( "'.$this->chartdir.'/StackedColumn2DLine.swf", 
      "mysales_summary_by_coa", "'.$w.'", "'.$h.'", "0", "1" );
      myChart_sales_summary_by_coa.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=sales_summary_by_coa&getdata=yes&rmonth='.$rmonth.'&ryear='.$ryear.'&'.MYSID.$url_link.'");
      //FusionCharts.setCurrentRenderer("javascript");
      myChart_sales_summary_by_coa.render("sales_summary_by_coa");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
    else
    {
      $mylink = $this->get_var('mylink');
      if ($mylink != '')
      {
        $subcap = "subcaption='(click Revenue $ryear for detail)'";
        $mylink = unserialize(base64_decode($mylink));
      }
      //print_r($mylink);exit;
      $data  = $data0 = $data1 = array();
    //print_r($this->Q);exit;
      //$xml = "<chart caption='Sales Summary by Account $ryear' yAxisName='Amount' showValues='0' useRoundEdges='1' numberScaleValue='1000,1000,1000' numberScaleUnit='K,M,B' formatNumber='1' formatNumberScale='1' defaultNumberScale='M'> \n";
      $xml = "<chart showBorder='0' bgColor='FFFFFF' $subcap caption='Sales Breakdown , $ryear' yAxisName='Amount' showValues='0' useRoundEdges='1'>
        <styles>
        <definition><style name='MyFirstFontStyle' type='font' font='Verdana' size='10' bold='0'/></definition>
        <application><apply toObject='subcaption' styles='MyFirstFontStyle' /></application>
        </styles>
        ";
      $xml .= "<categories>\n";
      for ($i = 1; $i<=12; $i++)
      {
        $xml .= "<category Label='{$dp->monthname[$i]}'/>\n";
      }
      $xml .= "</categories>\n";

      $sql = "SELECT f.coaname,f.coacode,g.gpbegin AS bln,
          SUM(a.amount1) AS amount1, 
          SUM(a.amount2) AS amount2, 
          SUM(a.amount3) AS amount3, 
          SUM(a.amount4) AS amount4, 
          SUM(a.amount5) AS amount5, 
          SUM(a.amount6) AS amount6, 
          SUM(a.amount7) AS amount7, 
          SUM(a.amount8) AS amount8, 
          SUM(a.amount9) AS amount9, 
          SUM(a.amount10) AS amount10, 
          SUM(a.amount11) AS amount11, 
          SUM(a.amount12) AS amount12
          FROM gl_summary a
          JOIN (SELECT * FROM gl_period WHERE (DATE('$ryear0-01-01') BETWEEN gpbegin AND gpend) 
          OR (DATE('$ryear-01-01') BETWEEN gpbegin AND gpend) LIMIT 2) g ON (g.gpid=a.gpid)
          JOIN (SELECT coaid,coaname,coacode,coatid FROM gl_coa WHERE coatid = 4) e ON (a.coaid=e.coaid )
          JOIN (SELECT coaname,coacode FROM gl_coa WHERE coatid = 4) f ON (SUBSTRING(e.coacode,1,3)||'000'=f.coacode )
          GROUP BY f.coaname,f.coacode,g.gpbegin
          ";

      $rs = $base->dbquery($sql);
      $tot = 0;
      $ryear_arr = explode('-', $ryear);
      $prev_year = 'Previous';
      while (!$rs->EOF)
      {
        $blns = explode('-',$rs->fields['bln']);
        $tipe = $rs->fields['coaname'];
        if ($blns[0] == $ryear_arr[0])
        {
          for ($i=1; $i<=12; $i++)
          {
            if ($rs->fields['amount'.$i] != 0)
            {
              $data[$tipe][$i] = $rs->fields['amount'.$i];
              $data1[$i] += $rs->fields['amount'.$i];
            }
          }
        }
        else
        {
          for ($i=1; $i<=12; $i++)
          {
            if ($rs->fields['amount'.$i] != 0)
            {
              $prev_year = $blns[0];
              $data0[$i] += $rs->fields['amount'.$i];
            }
          }
        }
        //$data[$tipe][intval($blns[1])] = $rs->fields['amo'];
        //$data0[intval($blns[1])] += $rs->fields['amo0'];
        $tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      //print_r($data);
      //
      foreach ($data as $k=>$v)
      {
        $kk = ucfirst($k);
        $xml .= "<dataset seriesName=\"$kk\">\n";

        for ($i = 1; $i<=12; $i++)
        {
          $xml .= "<set  value='{$v[$i]}' />\n";
        }
        $xml .= "</dataset>\n";
      }

      //summary
      $xml .= "<dataset seriesName='Revenue $ryear' renderAs='Line'>\n";

      for ($i = 1; $i<=12; $i++)
      {
        //echo $namai[$i] . "<br>\n";
        //print_r($v);
        if (is_array($mylink))
        {
          if ($mylink['obj'] != '')
          {
            if ($mylink['idx'] == '')
            {
              $link = "link='JavaScript:drill_down(\"{$mylink['obj']}\", \"{$mylink['url']}&rmonth=$i\", \"{$mylink['id']}\");'";
            }
            else
            {
              $link = "link='JavaScript:drill_down_new({$mylink['idx']},$i, $ryear);'";
            }
          }
          else
          {
            $link = "link='JavaScript:";
            foreach ($mylink as $k=>$v)
            {
              if ($v['idx'] == '')
              {
                $link .= "drill_down(\"{$v['obj']}\", \"{$v['url']}&rmonth=$i\", \"{$v['id']}\");";
              }
              else
              {
                $link .= "drill_down_new({$v['idx']},$i, $ryear);";
              }


            }
            $link .= "'";
          }
        }
        $xml .= "<set  value='{$data1[$i]}' $link />\n";
      }
      $xml .= "</dataset>\n";


      if (count($data0)>0)
      {
        $xml .= "<dataset seriesName='Revenue {$prev_year}' renderAs='Line'>\n";

        for ($i = 1; $i<=12; $i++)
        {
          //echo $namai[$i] . "<br>\n";
          //print_r($v);
          $xml .= "<set  value='{$data0[$i]}' />\n";
        }
        $xml .= "</dataset>\n";
      }

      $xml .= "</chart>";
      $xml = str_replace('{TOTAL}',$this->format_money($base,$tot),$xml);

      if ($return_string)
      {
        return $xml;
      }
      else
      {
        echo $xml;exit;
      }
    }
	}/*}}}*/

  //data langsung dari gl_trans
  function sub_chart_sales_summary_by_coa_realtime($base, $return_string=false)/*{{{*/
  {
    $dp = new dateparse;
    $ryear = $this->get_var('ryear',date('Y'));
    $ryear0 = $ryear - 1;

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',500);
      $h = $this->get_var('h',300);
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="sales_summary_by_coa">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      //var myChart = new FusionCharts( "'.$this->chartdir.'/StackedColumn2DLine.swf", 
      var myChart = new FusionCharts( "'.$this->chartdir.'/StackedColumn3D.swf", 
      "mysales_summary_by_coa", "'.$w.'", "'.$h.'", "0", "1" );
      myChart.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=sales_summary_by_coa&getdata=yes&rmonth='.$rmonth.'&ryear='.$ryear.'&'.MYSID.'");
      FusionCharts.setCurrentRenderer("javascript");
      myChart.render("sales_summary_by_coa");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
    else
    {
      $data  = $data0 = array();
    //print_r($this->Q);exit;
      //$xml = "<chart caption='Sales Summary by Account $ryear' yAxisName='Amount' showValues='0' useRoundEdges='1' numberScaleValue='1000,1000,1000' numberScaleUnit='K,M,B' formatNumber='1' formatNumberScale='1' defaultNumberScale='M'> \n";
      $xml = "<chart caption='Sales Breakdown , $ryear' yAxisName='Amount' showValues='0' useRoundEdges='1'> \n";
      $xml .= "<categories>\n";
      for ($i = 1; $i<=12; $i++)
      {
        $xml .= "<category Label=\"{$dp->monthname[$i]}\"/>\n";
      }
      $xml .= "</categories>\n";

      $sql = " SELECT f.coaname,f.coacode 
       , SUM(CASE WHEN DATE_TRUNC('year',a.trans_date)='$ryear-01-01' THEN b.credit-b.debet ELSE 0 END) AS amo
       ---, SUM(CASE WHEN DATE_TRUNC('year',a.trans_date)='$ryear0-01-01' THEN b.credit-b.debet ELSE 0 END) AS amo0
       , date_trunc('month',a.trans_date) AS bln
          FROM gl_trans a, gl_transdetail b
          JOIN (SELECT coaid,coaname,coacode,coatid FROM gl_coa WHERE coatid = 4) e ON (b.coaid=e.coaid )
          JOIN (SELECT coaname,coacode FROM gl_coa WHERE coatid = 4) f ON (SUBSTRING(e.coacode,1,3)||'000'=f.coacode )
          WHERE a.gltid=b.gltid AND a.is_posted='t'
          ---AND DATE(a.trans_date) BETWEEN '$ryear0-01-01' AND '$ryear-12-31'
          AND DATE(a.trans_date) BETWEEN '$ryear-01-01' AND '$ryear-12-31'
          GROUP BY f.coaname,f.coacode,date_trunc('month',a.trans_date)
          ORDER BY f.coacode";

      $rs = $base->dbquery($sql);
      $tot = 0;
      while (!$rs->EOF)
      {
        $blns = explode('-',$rs->fields['bln']);
        $tipe = $rs->fields['coaname'];
        $data[$tipe][intval($blns[1])] = $rs->fields['amo'];
        //$data0[intval($blns[1])] += $rs->fields['amo0'];
        $tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      //print_r($data);
      //
      foreach ($data as $k=>$v)
      {
        $kk = ucfirst($k);
        $xml .= "<dataset seriesName=\"$kk\">\n";

        for ($i = 1; $i<=12; $i++)
        {
          //echo $namai[$i] . "<br>\n";
          //print_r($v);
          $xml .= "<set  value='{$v[$i]}' />\n";
        }
        $xml .= "</dataset>\n";
      }

      if (count($data0)>0)
      {
        $xml .= "<dataset seriesName=\"Sales $ryear0\" renderAs=\"Line\">\n";

        for ($i = 1; $i<=12; $i++)
        {
          //echo $namai[$i] . "<br>\n";
          //print_r($v);
          $xml .= "<set  value='{$data0[$i]}' />\n";
        }
        $xml .= "</dataset>\n";
      }

      $xml .= "</chart>";
      $xml = str_replace('{TOTAL}',$this->format_money($base,$tot),$xml);
      echo $xml;exit;
    }
	}/*}}}*/

  //===========================================================================

  function sub_chart_income_cost_by_coa_6m($base, $return_string=false)/*{{{*/
  {
    $sql = "SELECT DATE(DATE_TRUNC('month',NOW())) AS skr, DATE(date_trunc('month',now())-'5 month'::interval) AS dulu
      ,DATE(DATE_TRUNC('month',NOW()) + '1 month'::interval - '1 day'::interval) AS skr_akhir
      ,to_char(now()-'5 month'::interval,'Mon-YYYY') AS bln1
      ,to_char(now()-'4 month'::interval,'Mon-YYYY') AS bln2
      ,to_char(now()-'3 month'::interval,'Mon-YYYY') AS bln3
      ,to_char(now()-'2 month'::interval,'Mon-YYYY') AS bln4
      ,to_char(now()-'1 month'::interval,'Mon-YYYY') AS bln5
      ,to_char(now(),'Mon-YYYY') AS bln6";
    $rs = $base->dbquery($sql);
    $bln1 = explode('-',$rs->fields['dulu']);
    $bln2 = explode('-',$rs->fields['skr']);
    $namas = array();$namai = array();
    for ($i=1; $i<=6; $i++)
    {
      $namas[$i] = $rs->fields['bln'.$i];
      $namai[$rs->fields['bln'.$i]] = $i;
    }

    $dp = new dateparse;
    $bln1_name = $dp->monthname[intval($bln1[1])];
    $bln2_name = $dp->monthname[intval($bln2[1])];

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',500);
      $h = $this->get_var('h',350);
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="income_cost_by_coa_6m">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChart = new FusionCharts( "'.$this->chartdir.'/MSLine.swf", 
      "myincome_cost_by_coa_6m", "'.$w.'", "'.$h.'", "0", "1" );
      myChart.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=income_cost_by_coa_6m&getdata=yes&rmonth='.$rmonth.'&ryear='.$ryear.'&'.MYSID.'");
      FusionCharts.setCurrentRenderer("javascript");
      myChart.render("income_cost_by_coa_6m");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
    else
    {
    //print_r($this->Q);exit;
      $xml = "<chart bgColor='FFFFFF' caption='Total Income & Cost Summary' subcaption='$bln1_name {$bln1[0]} - $bln2_name {$bln2[0]}' yAxisName='Amount'> \n";
      $xml .= "<categories>\n";
      for ($i = 1; $i<=6; $i++)
      {
        $xml .= "<category Label=\"{$namas[$i]}\"/>\n";
      }
      $xml .= "</categories>\n";

      $dp = new DateParse();
      $sql = "SELECT (CASE WHEN e.coatid=4 THEN 4 ELSE 5 END) AS tipe , to_char(a.trans_date,'Mon-YYYY') AS bln,SUM(b.credit-b.debet) AS amo
          FROM gl_trans a, gl_transdetail b
          JOIN (SELECT coaid,coaname,coacode,coatid FROM gl_coa WHERE coatid >= 4) e ON (b.coaid=e.coaid )
          WHERE a.gltid=b.gltid AND a.is_posted='t'
          AND DATE(a.trans_date) BETWEEN '{$rs->fields['dulu']}' AND '{$rs->fields['skr_akhir']}' 
          ---AND DATE_TRUNC('month',a.trans_date) BETWEEN '{$rs->fields['dulu']}' AND '{$rs->fields['skr']}' 
          GROUP BY (CASE WHEN e.coatid=4 THEN 4 ELSE 5 END),to_char(a.trans_date,'Mon-YYYY'),DATE_TRUNC('month',a.trans_date)
          ORDER BY DATE_TRUNC('month',a.trans_date),tipe";
      $rs = $base->dbquery($sql);
      $tot = 0;
      while (!$rs->EOF)
      {
        if ($rs->fields['tipe']==4) 
        {
          $tipe = 'Income';
        }
        else
        {
          $tipe = 'Cost';
          $rs->fields['amo'] *= -1;
        }
        $data[$tipe][$rs->fields['bln']] = $rs->fields['amo'];
        $tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      //print_r($data);
      //
      foreach ($data as $k=>$v)
      {
        $xml .= "<dataset seriesName=\"$k\">\n";

        for ($i = 1; $i<=6; $i++)
        {
          //echo $namai[$i] . "<br>\n";
          //print_r($v);
          $xml .= "<set  value='{$v[$namas[$i]]}' />\n";
        }
        $xml .= "</dataset>\n";
      }
      $xml .= "</chart>";
      $xml = str_replace('{TOTAL}',$this->format_money($base,$tot),$xml);
      echo $xml;exit;
    }
	}/*}}}*/

  //===========================================================================

  function sub_chart_total_income_cost_by_coa($base, $return_string=false, $mylink='')/*{{{*/
  {
    $rmonth = $this->get_var('rmonth');
    if ($rmonth == -1) $rmonth = '';
    //$smonth = $this->get_var('smonth',$rmonth);
    //$emonth = $this->get_var('emonth',$rmonth);
    $smonth = $emonth = $rmonth;
    $ryear = $this->get_var('ryear');
    $dccid = $this->get_var('did',array());
    $dp = new dateparse;
    $mname1 = $dp->monthname[intval($smonth)];
    $mname2 = $dp->monthname[intval($emonth)];
    if ($rmonth == '') $mname1 = '';

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',500);
      $h = $this->get_var('h',400);
      if (is_array($mylink))
      {

        $url_link = '&mylink='.base64_encode(serialize($mylink));
      }


      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="chartContainer_total_income_cost_by_coa">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChart_total_income_cost_by_coa = new FusionCharts( "'.$this->chartdir.'/StackedColumn3D.swf", 
      "total_income_cost_by_coa", "'.$w.'", "'.$h.'", "0", "1" );
      myChart_total_income_cost_by_coa.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=total_income_cost_by_coa&getdata=yes&rmonth='.$rmonth.'&emonth='.$emonth.'&smonth='.$smonth.'&ryear='.$ryear.'&'.$url_link.'&'.MYSID.'");
      myChart_total_income_cost_by_coa.render("chartContainer_total_income_cost_by_coa");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      { 
        $this->tpl = $tpl;
      }

    }
    else
    {
    //print_r($this->Q);exit;
      $mylink = $this->get_var('mylink');
      if ($mylink != '')
      {
        $subcap = "subcaption='(click Income for detail)'";
        $mylink = unserialize(base64_decode($mylink));
      }


      $xml = "<chart $subcap caption='Total Income & Cost , $mname1 $ryear' formatNumberScale='0' xAxisName='' yAxisName='' showSum='1' showValues='0' legendPosition='RIGHT'>
        <styles>
        <definition><style name='MyFirstFontStyle' type='font' font='Verdana' size='10' bold='0'/></definition>
        <application><apply toObject='subcaption' styles='MyFirstFontStyle' /></application>
        </styles>
        ";
      $xml .= "<categories>\n";
      $xml .= "<category Label=\"Income\"/>\n";
      $xml .= "<category Label=\"Cost\"/>\n";
      $xml .= "</categories>\n";
      $dp = new DateParse();
      /*
      $sql = "SELECT f.coaname,f.coacode , SUM(b.credit-b.debet) AS amo
          FROM gl_trans a, gl_transdetail b
          JOIN (SELECT coaid,coaname,coacode,coatid FROM gl_coa WHERE coatid >= 4) e ON (b.coaid=e.coaid )
          JOIN (SELECT coaname,coacode FROM gl_coa WHERE coatid >= 4) f ON (SUBSTRING(e.coacode,1,3)||'000'=f.coacode )
          WHERE a.gltid=b.gltid AND a.is_posted='t'
          AND DATE_TRUNC('month',a.trans_date) = '$ryear-$rmonth-01' 
          GROUP BY f.coaname,f.coacode
          ORDER BY f.coacode";
      */
      $sql = "          SELECT f.coaname,f.coacode,g.gpbegin AS bln,
          SUM(a.amount1) AS amount1, 
          SUM(a.amount2) AS amount2, 
          SUM(a.amount3) AS amount3, 
          SUM(a.amount4) AS amount4, 
          SUM(a.amount5) AS amount5, 
          SUM(a.amount6) AS amount6, 
          SUM(a.amount7) AS amount7, 
          SUM(a.amount8) AS amount8, 
          SUM(a.amount9) AS amount9, 
          SUM(a.amount10) AS amount10, 
          SUM(a.amount11) AS amount11, 
          SUM(a.amount12) AS amount12
          FROM gl_summary a
          JOIN (SELECT * FROM gl_period WHERE (DATE('$ryear-01-01') BETWEEN gpbegin AND gpend) LIMIT 1) g ON (g.gpid=a.gpid)
          JOIN (SELECT coaid,coaname,coacode,coatid FROM gl_coa WHERE coatid >= 4) e ON (a.coaid=e.coaid )
          JOIN (SELECT coaname,coacode FROM gl_coa WHERE coatid >= 4) f ON (SUBSTRING(e.coacode,1,3)||'000'=f.coacode )
          GROUP BY f.coaname,f.coacode,g.gpbegin
          ORDER BY f.coacode";
      //die($sql);
      $rs = $base->dbquery($sql);
      $tot = 0;
      $data = array();
      while (!$rs->EOF)
      {
        if ($rmonth != '') //monthly
        {
          $rs->fields['amo'] = $rs->fields['amount'.intval($rmonth)];
        }
        else
        {
          for ($i=1; $i<=12; $i++)
            $rs->fields['amo'] += $rs->fields['amount'.$i];
        }
        if (substr($rs->fields['coacode'],0,1)=='4')
        {
          $data[$rs->fields['coacode']]['val'] = $rs->fields['amo'];
          $data[$rs->fields['coacode']]['name'] = $rs->fields['coaname'];
          $data[$rs->fields['coacode']]['tipe'] = 'income';
        }
        else //cost
        {
          $data[$rs->fields['coacode']]['val'] = $rs->fields['amo'];
          $data[$rs->fields['coacode']]['name'] = $rs->fields['coaname'];
          $data[$rs->fields['coacode']]['tipe'] = 'cost';
          /*
          //kadang cost bis jadi income ie. stock adj, tp nanti jd ga sama dengan
          //chart sales breakdown ...
          if ($data[$rs->fields['coacode']]['val'] > 0)
          {
            $data[$rs->fields['coacode']]['tipe'] = 'cost';
          }
          else
          {
            $data[$rs->fields['coacode']]['val'] *= -1;
            $data[$rs->fields['coacode']]['tipe'] = 'income';
          }
          */
        }
        //$tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      //
      $n = 0;
      //print_r($data);exit;

      foreach ($data as $k=>$v)
      {
        //print_r($v);
        $n++;
        $link = '';
        if (is_array($mylink))
        {
          if (count($mylink) > 0)
          {
            foreach ($mylink as $kk=>$vv)
            {
              $kode = substr($kk,0,3);
              if ($kode == substr($k,0,3))
              {
                if ($link == '') $link = "link=\"JavaScript:";
                $link .= "drill_down('{$vv['obj']}', '{$vv['url']}&rmonth=$rmonth', '{$vv['id']}');";
              }
            }
            if ($link != '') $link .= "\"";
          }
        }

        $xml .= "<dataset seriesName=\"{$v['name']}\" >\n";
        if ($v['tipe'] == 'income')
        {
          $real_link = '';
          if (($link != '') && (substr($kode,0,1) == 4))
          {
            $real_link = $link;
          }
          $xml .= "<set  value='{$v['val']}' $real_link />\n";
          $xml .= "<set  value='' />\n";
        }
        else
        {
          $xml .= "<set  value='' />\n";
          $xml .= "<set  value='{$v['val']}' />\n";
        }

        $xml .= "</dataset>\n";
      }
      $xml .= "</chart>";
      if ($return_string)
      {
        return $xml;
      }
      else
      {
        echo $xml;exit;
      }


    }
	}/*}}}*/

  //data langsung dari gl_trans
  function sub_chart_total_income_cost_by_coa_realtime($base, $return_string=false)/*{{{*/
  {
    $rmonth = $this->get_var('rmonth');
    //$smonth = $this->get_var('smonth',$rmonth);
    //$emonth = $this->get_var('emonth',$rmonth);
    $smonth = $emonth = $rmonth;
    $ryear = $this->get_var('ryear');
    $dccid = $this->get_var('did',array());
    $dccid_arr = array();
    foreach ($dccid as $k=>$v)
    {
      $dccid_arr['did'][$k] = $v;
    }
    $dccid_qry = http_build_query($dccid_arr);
    $dp = new dateparse;
    $mname1 = $dp->monthname[intval($smonth)];
    $mname2 = $dp->monthname[intval($emonth)];

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',500);
      $h = $this->get_var('h',400);
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="chartContainer_total_income_cost_by_coa">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChart_total_income_cost_by_coa = new FusionCharts( "'.$this->chartdir.'/StackedColumn3D.swf", 
      "total_income_cost_by_coa", "'.$w.'", "'.$h.'", "0", "1" );
      myChart_total_income_cost_by_coa.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=total_income_cost_by_coa&getdata=yes&rmonth='.$rmonth.'&emonth='.$emonth.'&smonth='.$smonth.'&ryear='.$ryear.'&'.$dccid_qry.'&'.MYSID.'");
      myChart_total_income_cost_by_coa.render("chartContainer_total_income_cost_by_coa");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      { 
        $this->tpl = $tpl;
      }

    }
    else
    {
    //print_r($this->Q);exit;
      $xml = "<chart caption='Total Income & Cost , $mname1 $ryear' xAxisName='' yAxisName='' showSum='1' showValues='0' legendPosition='RIGHT'> \n";
      $xml .= "<categories>\n";
      $xml .= "<category Label=\"Income\"/>\n";
      $xml .= "<category Label=\"Cost\"/>\n";
      $xml .= "</categories>\n";
      $dp = new DateParse();
      $sql = "SELECT f.coaname,f.coacode , SUM(b.credit-b.debet) AS amo
          FROM gl_trans a, gl_transdetail b
          JOIN (SELECT coaid,coaname,coacode,coatid FROM gl_coa WHERE coatid >= 4) e ON (b.coaid=e.coaid )
          JOIN (SELECT coaname,coacode FROM gl_coa WHERE coatid >= 4) f ON (SUBSTRING(e.coacode,1,3)||'000'=f.coacode )
          WHERE a.gltid=b.gltid AND a.is_posted='t'
          AND DATE_TRUNC('month',a.trans_date) = '$ryear-$rmonth-01' 
          GROUP BY f.coaname,f.coacode
          ORDER BY f.coacode";
      //die($sql);
      $rs = $base->dbquery($sql);
      $tot = 0;
      $data = array();
      while (!$rs->EOF)
      {
        if (substr($rs->fields['coacode'],0,1)=='4')
        {
          $data[$rs->fields['coacode']]['val'] = $rs->fields['amo'];
          $data[$rs->fields['coacode']]['name'] = $rs->fields['coaname'];
          $data[$rs->fields['coacode']]['tipe'] = 'income';
        }
        else //cost
        {
          $data[$rs->fields['coacode']]['val'] = -1 * $rs->fields['amo'];
          $data[$rs->fields['coacode']]['name'] = $rs->fields['coaname'];
          $data[$rs->fields['coacode']]['tipe'] = 'cost';
        }
        //$tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      //
      $n = 0;
      foreach ($data as $k=>$v)
      {
        $n++;

        $xml .= "<dataset seriesName=\"{$v['name']}\" >\n";
        if ($v['tipe'] == 'income')
        {
          $xml .= "<set  value='{$v['val']}' />\n";
          $xml .= "<set  value='' />\n";
        }
        else
        {
          $xml .= "<set  value='' />\n";
          $xml .= "<set  value='{$v['val']}' />\n";
        }

        $xml .= "</dataset>\n";
      }
      $xml .= "</chart>";
      echo $xml;exit;
    }
	}/*}}}*/

  //===========================================================================

  function sub_chart_total_gross_margin($base, $return_string=false)/*{{{*/
  {
    $rmonth = $this->get_var('rmonth');
    $ryear = $this->get_var('ryear',date('Y'));
    $dp = new dateparse;
    if ($rmonth == '') $mname = '';
    else $mname = $dp->monthname[intval($rmonth)] . ' ';

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = 100;
      $h = 370;
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="chartContainer_total_gross_margin">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChart_total_gross_margin = new FusionCharts( "'.$this->chartdir.'/VLED.swf", 
      "total_gross_margin", "'.$w.'", "'.$h.'", "0", "1" );
      myChart_total_gross_margin.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=total_gross_margin&getdata=yes&rmonth='.$rmonth.'&ryear='.$ryear.'&'.MYSID.'");
      myChart_total_gross_margin.render("chartContainer_total_gross_margin");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
    else
    {
    //print_r($this->Q);exit;
      $xml = "<chart caption='Profit Margin&lt;br&gt;{$mname}$ryear' upperLimit='100' lowerLimit='0' numberSuffix='%' decimalPrecision='0' ledGap='0' ledBorderThickness='4' palette='1' showShadow='1' chartTopMargin='30' ledSize='10' > 
        
        <styles>
        <definition><style name='MyFirstFontStyle' type='font' font='Verdana' size='10' bold='0'/></definition>
        <application><apply toObject='subcaption' styles='MyFirstFontStyle' /></application>
        <application><apply toObject='caption' styles='MyFirstFontStyle' /></application>
        </styles>

        
        \n";
      $dp = new DateParse();
      $sql = "          SELECT (CASE WHEN SUBSTRING(e.coacode,1,1)='4' THEN 'income' ELSE 'cost' END) AS tipe,
          SUM(a.amount1) AS amount1, 
          SUM(a.amount2) AS amount2, 
          SUM(a.amount3) AS amount3, 
          SUM(a.amount4) AS amount4, 
          SUM(a.amount5) AS amount5, 
          SUM(a.amount6) AS amount6, 
          SUM(a.amount7) AS amount7, 
          SUM(a.amount8) AS amount8, 
          SUM(a.amount9) AS amount9, 
          SUM(a.amount10) AS amount10, 
          SUM(a.amount11) AS amount11, 
          SUM(a.amount12) AS amount12
          FROM gl_summary a
          JOIN (SELECT * FROM gl_period WHERE (DATE('$ryear-01-01') BETWEEN gpbegin AND gpend) LIMIT 1) g ON (g.gpid=a.gpid)
          JOIN (SELECT coaid,coaname,coacode,coatid FROM gl_coa WHERE coatid >= 4) e ON (a.coaid=e.coaid )
          GROUP BY (CASE WHEN SUBSTRING(e.coacode,1,1)='4' THEN 'income' ELSE 'cost' END)";
      $rs = $base->dbquery($sql);
      $tot = array();
      while (!$rs->EOF)
      {
        for ($i=0; $i<=12; $i++)
        {
          if ($rmonth > 0)
          {
            if ($i == $rmonth) $tot[$rs->fields['tipe']] = $rs->fields['amount'.$i];
          }
          else
          {
            $tot[$rs->fields['tipe']] += $rs->fields['amount'.$i];
          }
        }
        $rs->moveNext();
      }
      //print_r($tot);exit;
      $margin = (($tot['income'] - $tot['cost']) / $tot['income']) * 100;
      if ($margin < 0) $margin = 0;
      $xml .= "<value>$margin</value>\n";
      $xml .= "</chart>";
      $xml = str_replace('{TOTAL}',$this->format_money($base,($tot['income'] - $tot['cost'])),$xml);

      if ($return_string)
      {
        return $xml;
      }
      else
      {
        echo $xml;exit;
      }


    }
	}/*}}}*/

  function sub_chart_sales_by_any($base, $return_string=false)/*{{{*/
  {
    $rmonth = $this->get_var('rmonth');
    $ryear = $this->get_var('ryear',date('Y'));
    $dp = new dateparse;
    $mname = $dp->monthname[intval($rmonth)];
    if ($rmonth == '') $mname = '';
    $tipe = $this->get_var('tipe','income_class');

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',450);
      $h = $this->get_var('h',300);

      if ($return_string) $txt = '';
      else $txt = 'myChart_sales_by_any.render("chartContainer_sales_by_any");';

      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="chartContainer_sales_by_any"></div>
    <script type="text/javascript"><!--         

      var myChart_sales_by_any = new FusionCharts( "'.$this->chartdir.'/Doughnut2D.swf", 
      "sales_by_any", "'.$w.'", "'.$h.'", "0", "1" );
      myChart_sales_by_any.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=sales_by_any&getdata=yes&rmonth='.$rmonth.'&ryear='.$ryear.'&tipe='.$tipe.'&'.MYSID.'");
      //FusionCharts.setCurrentRenderer("javascript");
      '.$txt.'
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
    else
    {
    //print_r($this->Q);exit;
      if (($rmonth == '') || ($rmonth < 1))
      {
        $addsql = " AND DATE(a.trans_date) BETWEEN '$ryear-1-1' AND '$ryear-12-31'";
      }
      else
      {
        $addsql = "AND DATE_TRUNC('month',a.trans_date) = '$ryear-$rmonth-01'";
      }
      $dp = new DateParse();

      if ($tipe == 'income_class')
      {
        $what = 'Class';
        $sql = "SELECT COALESCE(d.class_name,'OTHER') AS kelas,SUM(b.credit-b.debet) AS amo
          FROM gl_trans a, gl_transdetail b
          LEFT JOIN (SELECT DISTINCT ON (dccid) class_name, hcid, dccid FROM hotel_class) d ON (b.dccid=d.dccid),
          (SELECT * FROM gl_coa WHERE coatid = 4 AND coacode LIKE '{$this->conf['accounting_coacode_sales_by_class']}%') e
          WHERE a.gltid=b.gltid AND b.coaid=e.coaid AND a.is_posted='t'
          $addsql
          GROUP BY COALESCE(d.class_name,'OTHER'), d.hcid
          ORDER BY hcid";
      }
      elseif ($tipe == 'income_outpatient')
      {
        $what = 'Clinic';
      $sql = "SELECT COALESCE(d.class_name,'OTHER') AS kelas,SUM(b.credit-b.debet) AS amo
          FROM gl_trans a, gl_transdetail b
          LEFT JOIN (SELECT DISTINCT ON (dccid) name_short AS class_name, did AS hcid, dccid FROM department WHERE dept_type IN ('0','1')) d ON (b.dccid=d.dccid)
          JOIN (SELECT * FROM gl_coa WHERE coatid = 4 AND coacode LIKE '{$this->conf['accounting_coacode_sales_op']}%') e ON (b.coaid=e.coaid )
          WHERE a.gltid=b.gltid AND a.is_posted='t'
          $addsql
          GROUP BY COALESCE(d.class_name,'OTHER'), d.hcid
          ORDER BY hcid";
      }

      $xml = "<chart showBorder='0' bgColor='FFFFFF' caption='Sales By $what , {$mname} $ryear' subcaption='Total Rp. {TOTAL}' showPercentageValues='1' showPercentInToolTip='0' chartBottomMargin='1'> \n";

      $rs = $base->dbquery($sql);
      $tot = 0;
      while (!$rs->EOF)
      {
        $xml .= "<set label='{$rs->fields['kelas']}' value='{$rs->fields['amo']}' />\n";
        $tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      $xml .= "</chart>";
      $xml = str_replace('{TOTAL}',$this->format_money($base,$tot),$xml);
      echo $xml;exit;
    }
	}/*}}}*/

  //farmasi, lab, rad, ot&tdk&consult
  function sub_chart_sales_by_type($base, $return_string=false)/*{{{*/
  {
    //$base->db->debug = true;
    $rmonth = $this->get_var('rmonth');
    $ryear = $this->get_var('ryear',date('Y'));
    $dp = new dateparse;
    $mname = $dp->monthname[intval($rmonth)];
    if ($rmonth == '') $mname = '';
    $tipe = $this->get_var('tipe');

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',450);
      $h = $this->get_var('h',300);

      //if ($return_string) $txt = '';
      //else $txt = 'myChart_sales_by_type.render("chartContainer_sales_by_type");';

      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="chartContainer_sales_by_type"></div>
    <script type="text/javascript"><!--         

      var myChart_sales_by_type = new FusionCharts( "'.$this->chartdir.'/Doughnut2D.swf", 
      "sales_by_type", "'.$w.'", "'.$h.'", "0", "1" );
      myChart_sales_by_type.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=sales_by_type&getdata=yes&rmonth='.$rmonth.'&ryear='.$ryear.'&tipe='.$tipe.'&'.MYSID.'");
      //FusionCharts.setCurrentRenderer("javascript");
      myChart_sales_by_type.render("chartContainer_sales_by_type");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
    else
    {
    //print_r($this->Q);exit;
      $dp = new DateParse();

      if ($tipe == 'income_class')
      {
        $what = 'Inpatient ';
        $sql = "    SELECT COALESCE(d.tipe,'OTHER') AS tipe,g.gpbegin AS bln,
          SUM(a.amount1) AS amount1, 
          SUM(a.amount2) AS amount2, 
          SUM(a.amount3) AS amount3, 
          SUM(a.amount4) AS amount4, 
          SUM(a.amount5) AS amount5, 
          SUM(a.amount6) AS amount6, 
          SUM(a.amount7) AS amount7, 
          SUM(a.amount8) AS amount8, 
          SUM(a.amount9) AS amount9, 
          SUM(a.amount10) AS amount10, 
          SUM(a.amount11) AS amount11, 
          SUM(a.amount12) AS amount12
          FROM gl_summary a
          JOIN (SELECT * FROM gl_period WHERE (DATE('{$ryear}-01-01') BETWEEN gpbegin AND gpend) LIMIT 1) g ON (g.gpid=a.gpid)
          JOIN (SELECT coaid,coaname,coacode,coatid FROM gl_coa WHERE coatid = 4) e ON (a.coaid=e.coaid AND coacode LIKE '{$this->conf['accounting_coacode_sales_by_class']}%')
          LEFT JOIN
          (
           SELECT MAX(tipe) AS tipe,coaid FROM
           (
           SELECT 'A. PHARMACY' AS tipe,coaid FROM gl_coa WHERE coaid IN (SELECT coa_sales_inpatient FROM mst_kel_brg WHERE coa_sales_inpatient IS NOT NULL  AND is_service='f' AND is_log='f' AND COALESCE(is_fixed_asset,'f')='f') AND coatid=4
           UNION ALL
           SELECT DISTINCT ON (coaid_inpatient) 'D. LAB' AS tipe,coaid_inpatient AS coaid FROM laboratory_param
           UNION ALL
           SELECT DISTINCT ON (coaid_inpatient) 'C. RADIOLOGY' AS tipe, coaid_inpatient AS coaid FROM radiologi_setup WHERE coaid_inpatient IS NOT NULL
           UNION ALL
            SELECT DISTINCT 'B. MEDICAL\nTREATMENT' AS tipe,  coaid FROM department_coa WHERE mytype='consult_in'
            UNION ALL
            SELECT DISTINCT 'B. MEDICAL\nTREATMENT' AS tipe, coaid FROM department_coa WHERE mytype='ot_in'
            UNION ALL
            SELECT DISTINCT 'B. MEDICAL\nTREATMENT' AS tipe, coaid FROM department_coa WHERE mytype='treatment_in'

           ) a GROUP BY a.coaid          
          ) d ON (a.coaid=d.coaid)
          GROUP BY COALESCE(d.tipe,'OTHER'),g.gpbegin";
      }
      elseif ($tipe == 'income_outpatient')
      {
        $what = 'Outpatient ';
        $sql = "    SELECT COALESCE(d.tipe,'OTHER') AS tipe,g.gpbegin AS bln,
          SUM(a.amount1) AS amount1, 
          SUM(a.amount2) AS amount2, 
          SUM(a.amount3) AS amount3, 
          SUM(a.amount4) AS amount4, 
          SUM(a.amount5) AS amount5, 
          SUM(a.amount6) AS amount6, 
          SUM(a.amount7) AS amount7, 
          SUM(a.amount8) AS amount8, 
          SUM(a.amount9) AS amount9, 
          SUM(a.amount10) AS amount10, 
          SUM(a.amount11) AS amount11, 
          SUM(a.amount12) AS amount12
          FROM gl_summary a
          JOIN (SELECT * FROM gl_period WHERE (DATE('{$ryear}-01-01') BETWEEN gpbegin AND gpend) LIMIT 1) g ON (g.gpid=a.gpid)
          JOIN (SELECT coaid,coaname,coacode,coatid FROM gl_coa WHERE coatid = 4) e ON (a.coaid=e.coaid AND coacode LIKE '{$this->conf['accounting_coacode_sales_op']}%')
          LEFT JOIN
          (
           SELECT MAX(tipe) AS tipe,coaid FROM
           (
           SELECT 'A. PHARMACY' AS tipe,coaid FROM gl_coa WHERE coaid IN (SELECT coa_sales_outpatient FROM mst_kel_brg WHERE coa_sales_outpatient IS NOT NULL  AND is_service='f' AND is_log='f' AND COALESCE(is_fixed_asset,'f')='f') AND coatid=4
           UNION ALL
           SELECT DISTINCT ON (coaid) 'D. LAB' AS tipe,coaid FROM laboratory_param
           UNION ALL
           SELECT DISTINCT ON (coaid) 'C. RADIOLOGY' AS tipe, coaid FROM radiologi_setup WHERE coaid IS NOT NULL
           UNION ALL
            SELECT DISTINCT 'B. MEDICAL\nTREATMENT' AS tipe,  coaid FROM department_coa WHERE mytype='consult_out'
            UNION ALL
            SELECT DISTINCT 'B. MEDICAL\nTREATMENT' AS tipe, coaid FROM department_coa WHERE mytype='ot_out'
            UNION ALL
            SELECT DISTINCT 'B. MEDICAL\nTREATMENT' AS tipe, coaid FROM department_coa WHERE mytype='treatment_out'

           ) a GROUP BY a.coaid          
          ) d ON (a.coaid=d.coaid)
          GROUP BY COALESCE(d.tipe,'OTHER'),g.gpbegin";
      }

      else //all
      {
        $what = '';
        $sql = "    SELECT COALESCE(d.tipe,'OTHER') AS tipe,g.gpbegin AS bln,
          SUM(a.amount1) AS amount1, 
          SUM(a.amount2) AS amount2, 
          SUM(a.amount3) AS amount3, 
          SUM(a.amount4) AS amount4, 
          SUM(a.amount5) AS amount5, 
          SUM(a.amount6) AS amount6, 
          SUM(a.amount7) AS amount7, 
          SUM(a.amount8) AS amount8, 
          SUM(a.amount9) AS amount9, 
          SUM(a.amount10) AS amount10, 
          SUM(a.amount11) AS amount11, 
          SUM(a.amount12) AS amount12
          FROM gl_summary a
          JOIN (SELECT * FROM gl_period WHERE (DATE('{$ryear}-01-01') BETWEEN gpbegin AND gpend) LIMIT 1) g ON (g.gpid=a.gpid)
          JOIN (SELECT coaid,coaname,coacode,coatid FROM gl_coa WHERE coatid = 4) e ON (a.coaid=e.coaid)
          LEFT JOIN
          (
           SELECT MAX(tipe) AS tipe,coaid FROM
           (
           SELECT 'A. PHARMACY' AS tipe,coaid FROM gl_coa WHERE coaid IN (SELECT coa_sales_inpatient FROM mst_kel_brg WHERE coa_sales_inpatient IS NOT NULL  AND is_service='f' AND is_log='f' AND COALESCE(is_fixed_asset,'f')='f') AND coatid=4
           UNION ALL
           SELECT 'A. PHARMACY' AS tipe,coaid FROM gl_coa WHERE coaid IN (SELECT coa_sales_outpatient FROM mst_kel_brg WHERE coa_sales_outpatient IS NOT NULL  AND is_service='f' AND is_log='f' AND COALESCE(is_fixed_asset,'f')='f') AND coatid=4
           UNION ALL
           SELECT DISTINCT ON (coaid_inpatient) 'D. LAB' AS tipe,coaid_inpatient AS coaid FROM laboratory_param
           UNION ALL
           SELECT DISTINCT ON (coaid) 'D. LAB' AS tipe,coaid AS coaid FROM laboratory_param
           UNION ALL
           SELECT DISTINCT ON (coaid_inpatient) 'C. RADIOLOGY' AS tipe, coaid_inpatient AS coaid FROM radiologi_setup WHERE coaid_inpatient IS NOT NULL
           UNION ALL
           SELECT DISTINCT ON (coaid) 'C. RADIOLOGY' AS tipe, coaid AS coaid FROM radiologi_setup WHERE coaid_inpatient IS NOT NULL
           UNION ALL
            SELECT DISTINCT 'B. TREATMENT' AS tipe,  coaid FROM department_coa
           ) a GROUP BY a.coaid          
          ) d ON (a.coaid=d.coaid)
          GROUP BY COALESCE(d.tipe,'OTHER'),g.gpbegin";

      }

      $xml = "<chart showBorder='0' bgColor='FFFFFF' caption='{$what}Sales By Type , $mname $ryear' subcaption='Total Rp. {TOTAL}' showPercentageValues='1' showPercentInToolTip='0' chartBottomMargin='1'> \n";

      $rs = $base->dbquery($sql);
      $tot = 0;
      while (!$rs->EOF)
      {
        $amo = 0;
        if ($rmonth < 1) //year
        {
          for ($i=1; $i<=12;$i++)
          {
            $amo += $rs->fields['amount'.$i];
          }
        }
        else
        {
          $amo = $rs->fields['amount'.$rmonth];
        }

        $xml .= "<set label='{$rs->fields['tipe']}' value='{$amo}' />\n";
        $tot += $amo;
        $rs->moveNext();
      }
      $xml .= "</chart>";
      $xml = str_replace('{TOTAL}',$this->format_money($base,$tot),$xml);

      if ($return_string)
      {
        return $xml;
      }
      else
      {
        echo $xml;exit;
      }


    }
	}/*}}}*/

  function sub_chart_sales_by_class($base, $return_string=false)/*{{{*/
  {
    $rmonth = $this->get_var('rmonth');
    $ryear = $this->get_var('ryear',date('Y'));
    $dp = new dateparse;
    $mname = $dp->monthname[intval($rmonth)];
    if ($rmonth == '') $mname = '';

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',450);
      $h = $this->get_var('h',300);
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="chartContainer_sales_by_class">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChart_sales_by_class = new FusionCharts( "'.$this->chartdir.'/Doughnut2D.swf", 
      "sales_by_class", "'.$w.'", "'.$h.'", "0", "1" );
      myChart_sales_by_class.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=sales_by_class&getdata=yes&rmonth='.$rmonth.'&ryear='.$ryear.'&'.MYSID.'");
      //FusionCharts.setCurrentRenderer("javascript");
      myChart_sales_by_class.render("chartContainer_sales_by_class");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
    else
    {
    //print_r($this->Q);exit;
      if ($rmonth == '')
      {
        $ryear0 = $ryear - 1;
        $addsql = " AND DATE(a.trans_date) BETWEEN '$ryear0-1-31' AND '$ryear-12-31'";
      }
      else
      {
        $addsql = "AND DATE_TRUNC('month',a.trans_date) = '$ryear-$rmonth-01'";
      }
      $xml = "<chart bgColor='FFFFFF' caption='Sales By Class , $mname $ryear' subcaption='Total Rp. {TOTAL}' showPercentageValues='1' showPercentInToolTip='0' chartBottomMargin='1'> \n";
      $dp = new DateParse();
      $sql = "SELECT COALESCE(d.class_name,'OTHER') AS kelas,SUM(b.credit-b.debet) AS amo
          FROM gl_trans a, gl_transdetail b
          LEFT JOIN (SELECT DISTINCT ON (dccid) class_name, hcid, dccid FROM hotel_class) d ON (b.dccid=d.dccid),
          (SELECT * FROM gl_coa WHERE coatid = 4) e
          WHERE a.gltid=b.gltid AND b.coaid=e.coaid AND a.is_posted='t'
          $addsql
          GROUP BY COALESCE(d.class_name,'OTHER'), d.hcid
          ORDER BY hcid";
      $rs = $base->dbquery($sql);
      $tot = 0;
      while (!$rs->EOF)
      {
        $xml .= "<set label='{$rs->fields['kelas']}' value='{$rs->fields['amo']}' />\n";
        $tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      $xml .= "</chart>";
      $xml = str_replace('{TOTAL}',$this->format_money($base,$tot),$xml);

      if ($return_string)
      {
        return $xml;
      }
      else
      {
        echo $xml;exit;
      }


    }
	}/*}}}*/

  function sub_chart_sales_by_dept($base, $return_string=false)/*{{{*/
  {
    $rmonth = $this->get_var('rmonth');
    $ryear = $this->get_var('ryear',date('Y'));
    $dp = new dateparse;
    $mname = $dp->monthname[intval($rmonth)];
    if ($rmonth == '') $mname = '';

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',800);
      $h = $this->get_var('h',400);
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="chartContainer">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChart = new FusionCharts( "'.$this->chartdir.'/Pie3D.swf", 
      "revenue_by_dept", "'.$w.'", "'.$h.'", "0", "1" );
      myChart.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=revenue_by_dept&getdata=yes&rmonth='.$rmonth.'&ryear='.$ryear.'&'.MYSID.'");
      FusionCharts.setCurrentRenderer("javascript");
      myChart.render("chartContainer");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
    else
    {
    //print_r($this->Q);exit;
      if (($rmonth == '') || ($rmonth < 1))
      {
        $addsql = " AND DATE(a.trans_date) BETWEEN '$ryear-1-1' AND '$ryear-12-31'";
      }
      else
      {
        $addsql = "AND DATE_TRUNC('month',a.trans_date) = '$ryear-$rmonth-01'";
      }

      $xml = "<chart caption='Cost By $tipe , $mname $ryear' xAxisName='$tipe' yAxisName='Amount'> \n";
      $dp = new DateParse();
      $sql = "SELECT COALESCE(d.class_name,'OTHER') AS kelas,SUM(b.debet-b.credit) AS amo
          FROM gl_trans a, gl_transdetail b
          JOIN (SELECT DISTINCT ON (dccid) name_short AS class_name, did AS hcid, dccid FROM department WHERE dept_type IN ('0','1')) d ON (b.dccid=d.dccid)
          JOIN (SELECT * FROM gl_coa WHERE coatid > 4) e ON (b.coaid=e.coaid )
          WHERE a.gltid=b.gltid AND a.is_posted='t'
          $addsql
          GROUP BY COALESCE(d.class_name,'OTHER'), d.hcid
          ORDER BY hcid";
      $rs = $base->dbquery($sql);
      $tot = 0;
      while (!$rs->EOF)
      {
        $xml .= "<set label='{$rs->fields['kelas']}' value='{$rs->fields['amo']}' />\n";
        $tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      $xml .= "</chart>";
      $xml = str_replace('{TOTAL}',$this->format_money($base,$tot),$xml);
      if ($return_string)
      {
        return $xml;
      }
      else
      {
        echo $xml;exit;
      }



    }
	}/*}}}*/


  //===========================================================================

  //===========================================================================

  //===========================================================================
  //===========================================================================


  //=-=-=-=-=-=-=-=-=-=-=-=-= ABOVE INCLUDED IN DASHBOARD =-=-=--=-=-=-=-=-=

  function sub_chart_total_income_by_coa($base, $return_string=false)/*{{{*/
  {
    $rmonth = $this->get_var('rmonth',date('m'));
    $ryear = $this->get_var('ryear',date('Y'));
    $dp = new dateparse;
    $mname = $dp->monthname[intval($rmonth)];

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',600);
      $h = $this->get_var('h',400);
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <span id="chartContainera">FusionCharts will load here!</span>
    <script type="text/javascript"><!--         

      //FusionCharts.setCurrentRenderer("javascript");
      var myChart1 = new FusionCharts( "'.$this->chartdir.'/Doughnut2D.swf", 
      "income_by_coa", "'.$w.'", "'.$h.'", "0", "1" );
      myChart1.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=total_income_by_coa&getdata=yes&rmonth='.$rmonth.'&ryear='.$ryear.'&'.MYSID.'");
      myChart1.render("chartContainera");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
    else
    {
      if ($rmonth < 1)
      {
        $sqladd = "AND DATE_TRUNC('year',a.trans_date) = '{$ryear}-01-01'";
      }
      else
      {
        $sqladd = "AND DATE_TRUNC('month',a.trans_date) = '{$ryear}-{$rmonth}-01'";
      }
    //print_r($this->Q);exit;
      $xml = "<chart caption='Total Income , $mname $ryear' subcaption='Rp. {TOTAL}' xAxisName='Account' yAxisName='Amount'> \n";
      $dp = new DateParse();
      $sql = "SELECT f.coaname,f.coacode , SUM(b.credit-b.debet) AS amo
          FROM gl_trans a, gl_transdetail b
          JOIN (SELECT coaid,coaname,coacode,coatid FROM gl_coa WHERE coatid = 4) e ON (b.coaid=e.coaid )
          JOIN (SELECT coaname,coacode FROM gl_coa WHERE coatid = 4) f ON (SUBSTRING(e.coacode,1,3)||'000'=f.coacode )
          WHERE a.gltid=b.gltid AND a.is_posted='t'
          $sqladd
          GROUP BY f.coaname,f.coacode
          ORDER BY f.coacode";
      $rs = $base->dbquery($sql);
      $tot = 0;
      while (!$rs->EOF)
      {
        $xml .= "<set label='{$rs->fields['coaname']}' value='{$rs->fields['amo']}' />\n";
        $tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      $xml .= "</chart>";
      $xml = str_replace('{TOTAL}',$this->format_money($base,$tot),$xml);
      echo $xml;exit;
    }
	}/*}}}*/

  function sub_chart_total_cost_by_coa($base, $return_string=false)/*{{{*/
  {
    $rmonth = $this->get_var('rmonth',date('m'));
    $ryear = $this->get_var('ryear',date('Y'));
    $dp = new dateparse;
    $mname = $dp->monthname[intval($rmonth)];

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',800);
      $h = $this->get_var('h',400);
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="chartContainerxx">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChartxx = new FusionCharts( "'.$this->chartdir.'/Pie3D.swf", 
      "cost_by_coa", "'.$w.'", "'.$h.'", "0", "1" );
      myChartxx.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=total_cost_by_coa&getdata=yes&rmonth='.$rmonth.'&ryear='.$ryear.'&'.MYSID.'");
      FusionCharts.setCurrentRenderer("javascript");
      myChartxx.render("chartContainerxx");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
    else
    {
    //print_r($this->Q);exit;
      $xml = "<chart caption='Total Cost , $mname $ryear' subcaption='Total Amount {TOTAL}' xAxisName='Account' yAxisName='Amount'> \n";
      $dp = new DateParse();
      $sql = "SELECT f.coaname,f.coacode , SUM(b.debet-b.credit) AS amo
          FROM gl_trans a, gl_transdetail b
          JOIN (SELECT coaid,coaname,coacode,coatid FROM gl_coa WHERE coatid > 4) e ON (b.coaid=e.coaid )
          JOIN (SELECT coaname,coacode FROM gl_coa WHERE coatid > 4) f ON (SUBSTRING(e.coacode,1,3)||'000'=f.coacode )
          WHERE a.gltid=b.gltid AND a.is_posted='t'
          AND DATE_TRUNC('month',a.trans_date) = '{$ryear}-{$rmonth}-01' 
          GROUP BY f.coaname,f.coacode
          ORDER BY f.coacode";
      $rs = $base->dbquery($sql);
      $tot = 0;
      while (!$rs->EOF)
      {
        $xml .= "<set label='{$rs->fields['coaname']}' value='{$rs->fields['amo']}' />\n";
        $tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      $xml .= "</chart>";
      $xml = str_replace('{TOTAL}',$this->format_money($base,$tot),$xml);
      echo $xml;exit;
    }
	}/*}}}*/

  function sub_chart_revenue_by_class($base, $return_string=false)/*{{{*/
  {
    $rmonth = $this->get_var('rmonth',date('m'));
    $ryear = $this->get_var('ryear',date('Y'));
    $dp = new dateparse;
    $mname = $dp->monthname[intval($rmonth)];

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',450);
      $h = $this->get_var('h',300);
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="chartContainer_revenue_by_class">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChart = new FusionCharts( "'.$this->chartdir.'/Doughnut2D.swf", 
      "revenue_by_class", "'.$w.'", "'.$h.'", "0", "1" );
      myChart.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=revenue_by_class&getdata=yes&rmonth='.$rmonth.'&ryear='.$ryear.'&'.MYSID.'");
      //FusionCharts.setCurrentRenderer("javascript");
      myChart.render("chartContainer_revenue_by_class");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
    else
    {
    //print_r($this->Q);exit;
      $xml = "<chart bgColor='FFFFFF' caption='Gross Profit By Class , $mname $ryear' subcaption='Total Rp. {TOTAL}' showPercentageValues='1' showPercentInToolTip='0' chartBottomMargin='1'> \n";
      $dp = new DateParse();
      $sql = "SELECT COALESCE(d.class_name,'OTHER') AS kelas,SUM(b.credit-b.debet) AS amo
          FROM gl_trans a, gl_transdetail b
          --LEFT JOIN dept_cost_center c ON (b.dccid=c.dccid)
          LEFT JOIN (SELECT DISTINCT ON (dccid) class_name, hcid, dccid FROM hotel_class) d ON (b.dccid=d.dccid),
          (SELECT * FROM gl_coa WHERE coatid>= 4) e
          WHERE a.gltid=b.gltid AND b.coaid=e.coaid AND a.is_posted='t'
          AND DATE_TRUNC('month',a.trans_date) = '$ryear-$rmonth-01' 
          GROUP BY COALESCE(d.class_name,'OTHER'), d.hcid
          ORDER BY hcid";
      $rs = $base->dbquery($sql);
      $tot = 0;
      while (!$rs->EOF)
      {
        $xml .= "<set label='{$rs->fields['kelas']}' value='{$rs->fields['amo']}' />\n";
        $tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      $xml .= "</chart>";
      $xml = str_replace('{TOTAL}',$this->format_money($base,$tot),$xml);
      echo $xml;exit;
    }
	}/*}}}*/
	
  function sub_chart_revenue_by_class_bar($base, $return_string=false)/*{{{*/
  {
    $smonth = $this->get_var('smonth',date('m'));
    $emonth = $this->get_var('emonth',date('m'));
    $ryear = $this->get_var('ryear',date('Y'));
    $dccid = $this->get_var('dccid',array());
    $dccid_arr = array();
    foreach ($dccid as $k=>$v)
    {
      $dccid_arr['dccid'][$k] = $v;
    }
    $dccid_qry = http_build_query($dccid_arr);
    $dp = new dateparse;
    $mname1 = $dp->monthname[intval($smonth)];
    $mname2 = $dp->monthname[intval($emonth)];

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',800);
      $h = $this->get_var('h',400);
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="chartContainer">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChart = new FusionCharts( "'.$this->chartdir.'/MSColumn3D.swf", 
      "revenue_by_class_bar", "'.$w.'", "'.$h.'", "0", "1" );
      myChart.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=revenue_by_class_bar&getdata=yes&emonth='.$emonth.'&smonth='.$smonth.'&ryear='.$ryear.'&'.$dccid_qry.'&'.MYSID.'");
      FusionCharts.setCurrentRenderer("javascript");
      myChart.render("chartContainer");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      { 
        $this->tpl = $tpl;
      }

    }
    else
    {
    //print_r($this->Q);exit;
      $xml = "<chart caption='Gross Profit By Class , $mname1 - $mname2 $ryear' xAxisName='Month' yAxisName='Amount'> \n";
      $xml .= "<categories>\n";
      for ($i = $smonth; $i<=$emonth; $i++)
      {
        $xml .= "<category Label=\"{$dp->monthname[$i]}\"/>\n";
      }
      $xml .= "</categories>\n";
      $dp = new DateParse();
      $sqladd = '-100';
      $sqladd2 = '';
      foreach ($dccid as $k=>$v)
      {
        //if ($k != 0) $sqladd .= ",";
        $sqladd .= ",$v";
      }
      //
      if ($sqladd != '-100') //jgn tampil OTHERS
      {
        $sqladd2 = " AND d.hcid IS NOT NULL";
      }

      $sql = "SELECT COALESCE(d.class_name,'OTHER') AS kelas,SUM(b.credit-b.debet) AS amo,DATE_PART('month',a.trans_date) AS bln
          FROM gl_trans a, gl_transdetail b
          LEFT JOIN (SELECT DISTINCT ON (dccid) class_name, hcid, dccid FROM hotel_class WHERE dccid IN ($sqladd)) d ON (b.dccid=d.dccid),
          (SELECT * FROM gl_coa WHERE coatid>= 4) e
          WHERE a.gltid=b.gltid AND b.coaid=e.coaid AND a.is_posted='t'
          AND DATE_TRUNC('month',a.trans_date) BETWEEN '$ryear-$smonth-01' AND '$ryear-$emonth-01'
          $sqladd2
          GROUP BY COALESCE(d.class_name,'OTHER'), d.hcid, DATE_PART('month',a.trans_date)
          ORDER BY DATE_PART('month',a.trans_date),hcid";
      //die($sql);
      $rs = $base->dbquery($sql);
      $tot = 0;
      $data = array();
      while (!$rs->EOF)
      {
        $n = intval($rs->fields['bln']);
        $data[$rs->fields['kelas']][$n] = $rs->fields['amo'];
        $tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      //
      foreach ($data as $k=>$v)
      {
        $xml .= "<dataset seriesName=\"$k\">\n";

        for ($i = $smonth; $i<=$emonth; $i++)
        {
          $xml .= "<set  value='{$v[$i]}' />\n";
        }
        $xml .= "</dataset>\n";
      }
      $xml .= "</chart>";
      echo $xml;exit;
    }
	}/*}}}*/

  function sub_chart_revenue_by_dept($base, $return_string=false)/*{{{*/
  {
    $rmonth = $this->get_var('rmonth',date('m'));
    $ryear = $this->get_var('ryear',date('Y'));
    $dp = new dateparse;
    $mname = $dp->monthname[intval($rmonth)];

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',800);
      $h = $this->get_var('h',400);
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="chartContainer">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChart = new FusionCharts( "'.$this->chartdir.'/Pie3D.swf", 
      "revenue_by_dept", "'.$w.'", "'.$h.'", "0", "1" );
      myChart.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=revenue_by_dept&getdata=yes&rmonth='.$rmonth.'&ryear='.$ryear.'&'.MYSID.'");
      FusionCharts.setCurrentRenderer("javascript");
      myChart.render("chartContainer");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      {
  		  $this->tpl = $tpl;
      }
    }
    else
    {
    //print_r($this->Q);exit;
      $xml = "<chart caption='Gross Profit By Clinic , $mname $ryear' xAxisName='Department' yAxisName='Amount'> \n";
      $dp = new DateParse();
      $sql = "SELECT COALESCE(d.class_name,'OTHER') AS kelas,SUM(b.credit-b.debet) AS amo
          FROM gl_trans a, gl_transdetail b
          JOIN (SELECT DISTINCT ON (dccid) name_short AS class_name, did AS hcid, dccid FROM department WHERE dept_type IN ('0','1')) d ON (b.dccid=d.dccid)
          JOIN (SELECT * FROM gl_coa WHERE coatid>= 4) e ON (b.coaid=e.coaid )
          WHERE a.gltid=b.gltid AND a.is_posted='t'
          AND DATE_TRUNC('month',a.trans_date) = '$ryear-$rmonth-01' 
          GROUP BY COALESCE(d.class_name,'OTHER'), d.hcid
          ORDER BY hcid";
      $rs = $base->dbquery($sql);
      $tot = 0;
      while (!$rs->EOF)
      {
        $xml .= "<set label='{$rs->fields['kelas']}' value='{$rs->fields['amo']}' />\n";
        $tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      $xml .= "</chart>";
      $xml = str_replace('{TOTAL}',$this->format_money($base,$tot),$xml);
      echo $xml;exit;
    }
	}/*}}}*/

  function sub_chart_revenue_by_dept_bar($base, $return_string=false)/*{{{*/
  {
    $smonth = $this->get_var('smonth',date('m'));
    $emonth = $this->get_var('emonth',date('m'));
    $ryear = $this->get_var('ryear',date('Y'));
    $dccid = $this->get_var('did',array());
    $dccid_arr = array();
    foreach ($dccid as $k=>$v)
    {
      $dccid_arr['did'][$k] = $v;
    }
    $dccid_qry = http_build_query($dccid_arr);
    $dp = new dateparse;
    $mname1 = $dp->monthname[intval($smonth)];
    $mname2 = $dp->monthname[intval($emonth)];

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',800);
      $h = $this->get_var('h',400);
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="chartContainer">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChart = new FusionCharts( "'.$this->chartdir.'/MSColumn3D.swf", 
      "revenue_by_dept_bar", "'.$w.'", "'.$h.'", "0", "1" );
      myChart.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=revenue_by_dept_bar&getdata=yes&emonth='.$emonth.'&smonth='.$smonth.'&ryear='.$ryear.'&'.$dccid_qry.'&'.MYSID.'");
      FusionCharts.setCurrentRenderer("javascript");
      myChart.render("chartContainer");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      { 
        $this->tpl = $tpl;
      }

    }
    else
    {
    //print_r($this->Q);exit;
      $xml = "<chart caption='Gross Profit By Clinic , $mname1 - $mname2 $ryear' xAxisName='Month' yAxisName='Amount'> \n";
      $xml .= "<categories>\n";
      for ($i = $smonth; $i<=$emonth; $i++)
      {
        $xml .= "<category Label=\"{$dp->monthname[$i]}\"/>\n";
      }
      $xml .= "</categories>\n";
      $dp = new DateParse();
      $sqladd = '-100';
      $sqladd2='';
      foreach ($dccid as $k=>$v)
      {
        //if ($k != 0) $sqladd .= ",";
        $sqladd .= ",$v";
      }
      //
      if ($sqladd != '-100') //jgn tampil OTHERS
      {
        $sqladd2 = " AND d.hcid IS NOT NULL";
      }
      $sql = "SELECT COALESCE(d.class_name,'OTHER') AS kelas,SUM(b.credit-b.debet) AS amo,DATE_PART('month',a.trans_date) AS bln
          FROM gl_trans a, gl_transdetail b
          JOIN (SELECT DISTINCT ON (dccid) name_short AS class_name, did AS hcid, dccid FROM department WHERE dept_type IN ('0','1') AND did IN ($sqladd)) d ON (b.dccid=d.dccid),
          (SELECT * FROM gl_coa WHERE coatid>= 4) e
          WHERE a.gltid=b.gltid AND b.coaid=e.coaid AND a.is_posted='t'
          AND DATE_TRUNC('month',a.trans_date) BETWEEN '$ryear-$smonth-01' AND '$ryear-$emonth-01'
          $sqladd2
          GROUP BY COALESCE(d.class_name,'OTHER'), d.hcid, DATE_PART('month',a.trans_date)
          ORDER BY DATE_PART('month',a.trans_date),hcid";
      //die($sql);
      $rs = $base->dbquery($sql);
      $tot = 0;
      $data = array();
      while (!$rs->EOF)
      {
        $n = intval($rs->fields['bln']);
        $data[$rs->fields['kelas']][$n] = $rs->fields['amo'];
        $tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      //
      foreach ($data as $k=>$v)
      {
        $xml .= "<dataset seriesName=\"$k\">\n";

        for ($i = $smonth; $i<=$emonth; $i++)
        {
          $xml .= "<set  value='{$v[$i]}' />\n";
        }
        $xml .= "</dataset>\n";
      }
      $xml .= "</chart>";

      if ($return_string)
      {
        return $xml;
      }
      else
      {
        echo $xml;exit;
      }


    }
	}/*}}}*/


  function sub_chart_revenue_cost_by_dept($base, $return_string=false)/*{{{*/
  {
    $rmonth = $this->get_var('rmonth');
    //$smonth = $this->get_var('smonth',$rmonth);
    //$emonth = $this->get_var('emonth',$rmonth);
    $smonth = $emonth = $rmonth;
    $ryear = $this->get_var('ryear');
    $dccid = $this->get_var('did',array());
    $dccid_arr = array();
    foreach ($dccid as $k=>$v)
    {
      $dccid_arr['did'][$k] = $v;
    }
    $dccid_qry = http_build_query($dccid_arr);
    $dp = new dateparse;
    $mname1 = $dp->monthname[intval($smonth)];
    $mname2 = $dp->monthname[intval($emonth)];

    if ($this->get_var('getdata') == '')
    {
		  $tpl = $base->_get_tpl('one_var.html');
      $w = $this->get_var('w',800);
      $h = $this->get_var('h',400);
      $tpl->Assign('ONE','
        <script type="text/javascript" src="'.$this->chartdir.'/'.$this->chartjs.'">
        </script>
    <div id="chartContainer">FusionCharts will load here!</div>
    <script type="text/javascript"><!--         

      var myChart = new FusionCharts( "'.$this->chartdir.'/MSColumn3DLineDY.swf", 
      "revenue_coast_by_dept_bar", "'.$w.'", "'.$h.'", "0", "1" );
      myChart.setXMLUrl("?mod=dash_custom_accounting&cmd=show_chart&reptype=revenue_cost_by_dept&getdata=yes&rmonth='.$rmonth.'&emonth='.$emonth.'&smonth='.$smonth.'&ryear='.$ryear.'&'.$dccid_qry.'&'.MYSID.'");
      FusionCharts.setCurrentRenderer("javascript");
      myChart.render("chartContainer");
      
    // -->     
    </script>      
        ');
      $tpl->parseConcat();
      if ($return_string)
      {
        return $tpl->parsedPage();
      }
      else
      { 
        $this->tpl = $tpl;
      }

    }
    else
    {
    //print_r($this->Q);exit;
      $xml = "<chart caption='Revenue & Cost By Department , $mname1 - $mname2 $ryear' xAxisName='Month' yAxisName='Amount'> \n";
      $xml .= "<categories>\n";
      for ($i = $smonth; $i<=$emonth; $i++)
      {
        $xml .= "<category Label=\"{$dp->monthname[$i]}\"/>\n";
      }
      $xml .= "</categories>\n";
      $dp = new DateParse();
      $sqladd = '-100';
      $sqladd2='';
      foreach ($dccid as $k=>$v)
      {
        //if ($k != 0) $sqladd .= ",";
        $sqladd .= ",$v";
      }
      //
      if ($sqladd != '-100') //jgn tampil OTHERS
      {
        $sqladd2 = " AND d.hcid IS NOT NULL";
      }
      $sql = "SELECT COALESCE(d.class_name,'OTHER') AS kelas
      ,SUM(CASE WHEN coatid=4 THEN b.credit-b.debet ELSE 0 END) AS myincome
      ,SUM(CASE WHEN coatid>4 THEN b.debet-b.credit ELSE 0 END) AS mycost
      ,DATE_PART('month',a.trans_date) AS bln
          FROM gl_trans a, gl_transdetail b
          LEFT JOIN (SELECT DISTINCT ON (dccid) name_short AS class_name, did AS hcid, dccid FROM department WHERE dept_type IN ('0','1') /* AND did IN ($sqladd) */ AND dccid IN (65,29)) d ON (b.dccid=d.dccid),
          (SELECT * FROM gl_coa WHERE coatid>= 4) e
          WHERE a.gltid=b.gltid AND b.coaid=e.coaid AND a.is_posted='t'
          /* $sqladd2 */  AND d.hcid IS NOT NULL
          AND DATE_TRUNC('month',a.trans_date) = '$ryear-$rmonth-01'
          GROUP BY COALESCE(d.class_name,'OTHER'), d.hcid, DATE_PART('month',a.trans_date)
          ORDER BY DATE_PART('month',a.trans_date),hcid";
      //die($sql);
      $rs = $base->dbquery($sql);
      $tot = 0;
      $data = array();
      while (!$rs->EOF)
      {
        $n = intval($rs->fields['bln']);
        $data[$rs->fields['kelas'].'_income'][$n] = $rs->fields['myincome'];
        $data[$rs->fields['kelas'].'_cost'][$n] = $rs->fields['mycost'];
        //$tot += $rs->fields['amo'];
        $rs->moveNext();
      }
      //
      $n = 0;
      foreach ($data as $k=>$v)
      {
        if (($n % 2)==0) $tipe='';
        else $tipe = "ParentYAxis='s' showValues='0'";
        //else $tipe = "renderAs='Area'";
        $n++;

        $xml .= "<dataset seriesName=\"$k\" $tipe>\n";

        for ($i = $smonth; $i<=$emonth; $i++)
        {
          $xml .= "<set  value='{$v[$i]}' />\n";
        }
        $xml .= "</dataset>\n";
      }
      $xml .= "</chart>";
      echo $xml;exit;
    }
	}/*}}}*/

  function _get_query_by_cost_center ($base, $bulan, $bulan2, $tahun, $dccgid, $is_penunjang = 1, $dccid = '') /*{{{*/
  {
    $addSQL = "";

    if ($dccgid)
      $addSQL .= " AND COALESCE(c.dccgid, 7) = ".$dccgid;

    if ($dccid)
      $addSQL .= " AND c.dccid = ".$dccid;

    if ($is_penunjang == 0)
      $addSQL .= " AND d.is_akun_penunjang = 'f'";

    $sql = "SELECT COALESCE(b.dccid, 25) AS dccid, b.coaid, COALESCE(c.dcccode, '1000000') AS dcccode,
              c.dccname, d.coacode, REPLACE(d.coaname, '&', '&amp;') AS coaname, SUM(b.debet) AS debet,
              SUM(b.credit) AS credit, COALESCE(c.dccgid, 7) AS dccgid, d.default_debet
            FROM gl_trans a, gl_transdetail b
            LEFT JOIN dept_cost_center c ON b.dccid = c.dccid, gl_coa d
            WHERE a.gltid = b.gltid AND b.coaid = d.coaid
              AND d.coacode >= '400000' 
              AND a.is_posted = 't'
              AND DATE_PART('MONTH', a.trans_date) >= $bulan and DATE_PART('MONTH',a.trans_date) <= $bulan2
              AND DATE_PART('YEAR', a.trans_date) = $tahun
              $addSQL
            GROUP BY COALESCE(b.dccid, 25), b.coaid, d.default_debet, COALESCE(c.dcccode, '1000000'),
              c.dccname, d.coacode, REPLACE(d.coaname, '&', '&amp;'), COALESCE(c.dccgid, 7)
            ORDER BY COALESCE(c.dccgid, 7), COALESCE(c.dcccode, '1000000'), d.coacode";
    $rs = $base->dbQuery($sql);

    $arr = array();
    while (!$rs->EOF)
    {
      $rs->fields['dccid'] = $rs->fields['dccid'] == 0 || $rs->fields['dccid'] == '' ? 25 : $rs->fields['dccid'];

      if (substr($rs->fields['coacode'], 0, 1) == '4') // income
      {
        $arr[$rs->fields['dccgid']]['income'] += $rs->fields['credit'] - $rs->fields['debet'];
        $arr2[$rs->fields['dccid']]['income'] += $rs->fields['credit'] - $rs->fields['debet'];
        $arr3[$rs->fields['coaid']] += $rs->fields['credit'] - $rs->fields['debet'];
      }
      else // cost
      {
        $arr[$rs->fields['dccgid']]['cost'] += $rs->fields['debet'] - $rs->fields['credit'];
        $arr2[$rs->fields['dccid']]['cost'] += $rs->fields['debet'] - $rs->fields['credit'];
        $arr3[$rs->fields['coaid']] += $rs->fields['debet'] - $rs->fields['credit'];
      }

      $rs->MoveNext();
    }

    $by_cost_center = array();
    $by_cost_center['detail_group'] = $arr;
    $by_cost_center['detail_cost_center'] = $arr2;
    $by_cost_center['detail_coa'] = $arr3;

    return $by_cost_center;
  } /*}}}*/

  function sub_chart_group_by_cost_center ($base, $return_string = false) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $dp = new dateparse;
    $rmonth = $this->get_var('rmonth');
    $rmonth2 = $this->get_var('rmonth2');
    $ryear = $this->get_var('ryear');
    $dccgid = $this->get_var('dccgid');
    $is_penunjang = $this->get_var('is_penunjang');

    $smonth = $emonth = $rmonth;
    $mname1 = $dp->monthname[intval($smonth)];
    $mname2 = $dp->monthname[intval($rmonth2)];

    $xmlHEAD = "<chart caption='Total Income & Cost Per Group, $mname1 - $mname2 $ryear' formatNumberScale='0' xAxisName='Group Cost Center' yAxisName='Jml Income & Cost (Rp)' showSum='1' showValues='0' exportEnabled='1'>
            <styles>
              <definition><style name='MyFirstFontStyle' type='font' font='Verdana' size='10' bold='0'/></definition>
              <application><apply toObject='subcaption' styles='MyFirstFontStyle' /></application>
            </styles>";
    $xmlCAT = "<categories>";
    $xmlINCOME = "<dataset seriesName='Income'>";
    $xmlCOST = "<dataset seriesName='Cost'>";

    $data = $this->_get_query_by_cost_center($base, $rmonth, $rmonth2,$ryear, $dccgid, $is_penunjang);
    $arr = $data['detail_group'];

    foreach ($arr as $dccgid => $val) {
      $group_name = $base->dbGetOne("SELECT REPLACE(group_name, '&', '&amp;') AS group_name FROM dept_cost_center_group WHERE dccgid = ".$dccgid);

      $xmlCAT .= "<category label='".$group_name."' />";

      $val['income'] = $val['income'] ? $val['income'] : 0;
      $val['cost'] = $val['cost'] ? $val['cost'] : 0;

      $xmlINCOME .= "<set value='".$val['income']."' link=\"JavaScript:view_detail('".$rmonth."','".$rmonth2."', '".$ryear."', '".$dccgid."', '".$is_penunjang."', '');\" />";
      $xmlCOST .= "<set value='".$val['cost']."' link=\"JavaScript:view_detail('".$rmonth."','".$rmonth2."', '".$ryear."', '".$dccgid."', '".$is_penunjang."', '');\" />";
    }

    $xmlCAT .= "</categories>";
    $xmlINCOME .= "</dataset>";
    $xmlCOST .= "</dataset>";
    $xmlFOOT = "</chart>";

    $strXML = $xmlHEAD.$xmlCAT.$xmlINCOME.$xmlCOST.$xmlFOOT;

    if ($return_string)
      return $strXML;
    else
    {
      echo $strXML;
      exit;
    }
  } /*}}}*/

  function sub_chart_detail_group_by_cost_center ($base, $return_string = false) /*{{{*/
  {
    //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $dp = new dateparse;
    $rmonth = $this->get_var('rmonth');
    $rmonth2 = $this->get_var('rmonth2');
    $ryear = $this->get_var('ryear');
    $dccgid = $this->get_var('dccgid',0);
    $is_penunjang = $this->get_var('is_penunjang');

    $smonth = $emonth = $rmonth;
    $mname1 = $dp->monthname[intval($smonth)];
    $mname2 = $dp->monthname[intval($emonth)];

    $group_name = $base->dbGetOne("SELECT REPLACE(group_name, '&', '&amp;') AS group_name FROM dept_cost_center_group WHERE dccgid = ".$dccgid);

    $caption = strtoupper('Cost Center Group '.$group_name.', '.$mname1.' '.$ryear);

    $xmlHEAD = "<chart caption='".$caption."' formatNumberScale='0' xAxisName='Cost Center' yAxisName='Jml Income & Cost (Rp)' showSum='1' showValues='0' exportEnabled='1'>
            <styles>
              <definition><style name='MyFirstFontStyle' type='font' font='Verdana' size='10' bold='0'/></definition>
              <application><apply toObject='subcaption' styles='MyFirstFontStyle' /></application>
            </styles>";
    $xmlCAT = "<categories>";
    $xmlINCOME = "<dataset seriesName='Income'>";
    $xmlCOST = "<dataset seriesName='Cost'>";

    $data = $this->_get_query_by_cost_center($base, $rmonth, $rmonth2, $ryear, $dccgid, $is_penunjang);
    $arr = $data['detail_cost_center'];

    if(!empty($arr))
      foreach ($arr as $dccid => $val) {
        $dccname = $base->dbGetOne("SELECT dcccode || ' ' || dccname FROM dept_cost_center WHERE dccid = ".$dccid);

        $xmlCAT .= "<category label='".$dccname."' />";

        $val['income'] = $val['income'] ? $val['income'] : 0;
        $val['cost'] = $val['cost'] ? $val['cost'] : 0;

        $xmlINCOME .= "<set value='".$val['income']."' link=\"JavaScript:view_detail('".$rmonth."','".$rmonth2."', '".$ryear."', '".$dccgid."', '".$is_penunjang."', ".$dccid.");\" />";
        $xmlCOST .= "<set value='".$val['cost']."' link=\"JavaScript:view_detail('".$rmonth."','".$rmonth2."', '".$ryear."', '".$dccgid."', '".$is_penunjang."', ".$dccid.");\" />";
      }

    $xmlCAT .= "</categories>";
    $xmlINCOME .= "</dataset>";
    $xmlCOST .= "</dataset>";
    $xmlFOOT = "</chart>";

    $strXML = $xmlHEAD.$xmlCAT.$xmlINCOME.$xmlCOST.$xmlFOOT;

    if ($return_string)
      return $strXML;
    else
    {
      echo $strXML;
      exit;
    }
  } /*}}}*/

  function sub_chart_detail_cost_by_cost_center ($base, $return_string = false) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $dp = new dateparse;
    $rmonth = $this->get_var('rmonth');
    $rmonth2 = $this->get_var('rmonth2');
    $ryear = $this->get_var('ryear');
    $dccgid = $this->get_var('dccgid');
    $is_penunjang = $this->get_var('is_penunjang');
    $dccid = $this->get_var('dccid');

    $smonth = $emonth = $rmonth;
    $mname1 = $dp->monthname[intval($smonth)];
    $mname2 = $dp->monthname[intval($emonth)];

    $dccname = $base->dbGetOne("SELECT dcccode || ' ' || dccname FROM dept_cost_center WHERE dccid = ".$dccid);
    $caption = strtoupper('COA Cost Center Group '.$dccname.', '.$mname1.' '.$ryear);

    $xmlHEAD = "<chart caption='$caption' bgColor='FFFFFF' showBorder='0' showValues='0' decimals='0' formatNumberScale='0' exportEnabled='1'>";

    $data = $this->_get_query_by_cost_center($base, $rmonth, $rmonth2, $ryear, $dccgid, $is_penunjang, $dccid);
    $arr = $data['detail_coa'];

    foreach ($arr as $coaid => $nilai) {
      $coaname = $base->dbGetOne("SELECT coacode || ' ' || REPLACE(coaname, '&', '&amp;') AS coaname FROM gl_coa WHERE coaid = ".$coaid);

      $xmlSet .= "<set label='".$coaname."' value='".$nilai."' />";
    }

    $xmlFOOT = "</chart>";
    $strXML = $xmlHEAD.$xmlSet.$xmlFOOT;

    if ($return_string)
      return $strXML;
    else
    {
      echo $strXML;
      exit;
    }
  } /*}}}*/

  function _get_query_by_medical_support ($base, $rmonth, $ryear, $unit) /*{{{*/
  {
    $unit_penunjang = array();
    #$unit_penunjang['1'] = 'LAIN - LAIN';
    $unit_penunjang['2'] = 'FARMASI';
    $unit_penunjang['3'] = 'RADIOLOGI';
    $unit_penunjang['4'] = 'LABORATORIUM';
    $unit_penunjang['5'] = 'REHAB MEDIK';
    $unit_penunjang['6'] = 'VK';
    $unit_penunjang['7'] = 'OK UMUM';
    $unit_penunjang['8'] = 'OK MATA';

    $units = "";
    foreach ($unit_penunjang as $k => $val) {
      if ($mulai) $koma = ', ';

      $units .= $koma."'".$k."'";
      $mulai = true;
    }

    $sql = "SELECT a.coacode, REPLACE(a.coaname, '&', '&amp;') AS coaname, a.unit, a.default_debet, b.*
            FROM gl_coa a
            LEFT JOIN (SELECT SUM(b.debet) AS debet, SUM(b.credit) AS credit, b.coaid
              FROM gl_trans a, gl_transdetail b, gl_coa d
              WHERE a.gltid = b.gltid AND b.coaid = d.coaid AND d.is_akun_penunjang = 't'
                AND a.is_posted = 't'
                AND DATE_PART('MONTH', a.trans_date) = $rmonth
                AND DATE_PART('YEAR', a.trans_date) = $ryear
              GROUP BY b.coaid) b ON b.coaid = a.coaid
            WHERE a.is_akun_penunjang = 't' AND a.unit IN ($units)
              AND (COALESCE(b.debet, 0) <> 0 OR COALESCE(b.credit, 0) <> 0)
            ORDER BY a.unit, a.coacode";
    $rs = $base->dbQuery($sql);

    $arr = array();
    while (!$rs->EOF)
    {
      if (substr($rs->fields['coacode'], 0, 1) == '4') // income
      {
        $arr[$rs->fields['unit']]['income'] += $rs->fields['credit'] - $rs->fields['debet'];
        $arr2[$rs->fields['unit']][$rs->fields['coaid']] += $rs->fields['credit'] - $rs->fields['debet'];
      }
      else // cost
      {
        $arr[$rs->fields['unit']]['cost'] += $rs->fields['debet'] - $rs->fields['credit'];
        $arr2[$rs->fields['unit']][$rs->fields['coaid']] += $rs->fields['debet'] - $rs->fields['credit'];
      }

      $rs->MoveNext();
    }

    $by_medical_support = array();
    $by_medical_support['list_unit'] = $unit_penunjang;
    $by_medical_support['detail_medical_support'] = $arr;
    $by_medical_support['detail_coa_medical_support'] = $arr2;

    return $by_medical_support;
  } /*}}}*/

  function sub_chart_unit_by_medical_support ($base, $return_string = false) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $dp = new dateparse;
    $rmonth = $this->get_var('rmonth');
    $ryear = $this->get_var('ryear');
    $unit = $this->get_var('unit');

    $smonth = $emonth = $rmonth;
    $mname1 = $dp->monthname[intval($smonth)];
    $mname2 = $dp->monthname[intval($emonth)];

    $xmlHEAD = "<chart caption='Total Income & Cost Per Unit, $mname1 $ryear' formatNumberScale='0' xAxisName='Unit' yAxisName='Jml Income & Cost (Rp)' showSum='1' showValues='0'>
            <styles>
              <definition><style name='MyFirstFontStyle' type='font' font='Verdana' size='10' bold='0'/></definition>
              <application><apply toObject='subcaption' styles='MyFirstFontStyle' /></application>
            </styles>";
    $xmlCAT = "<categories>";
    $xmlINCOME = "<dataset seriesName='Income'>";
    $xmlCOST = "<dataset seriesName='Cost'>";

    $data = $this->_get_query_by_medical_support($base, $rmonth, $ryear, $unit);
    $arr = $data['detail_medical_support'];
    $unit_penunjang = $data['list_unit'];

    foreach ($arr as $k => $val) {
      $xmlCAT .= "<category label='".$unit_penunjang[$k]."' />";

      $val_income = $val['income'] ? $val['income'] : 0;
      $val_cost = $val['cost'] ? $val['cost'] : 0;

      $xmlINCOME .= "<set value='".$val_income."' link=\"JavaScript:view_detail('".$rmonth."', '".$ryear."', '".$k."');\" />";
      $xmlCOST .= "<set value='".$val_cost."' link=\"JavaScript:view_detail('".$rmonth."', '".$ryear."', '".$k."');\" />";
    }

    $xmlCAT .= "</categories>";
    $xmlINCOME .= "</dataset>";
    $xmlCOST .= "</dataset>";
    $xmlFOOT = "</chart>";

    $strXML = $xmlHEAD.$xmlCAT.$xmlINCOME.$xmlCOST.$xmlFOOT;

    if ($return_string)
      return $strXML;
    else
    {
      echo $strXML;
      exit;
    }
  } /*}}}*/

  function sub_chart_coa_by_medical_support ($base, $return_string = false) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $dp = new dateparse;
    $rmonth = $this->get_var('rmonth');
    $ryear = $this->get_var('ryear');
    $unit = $this->get_var('unit');

    $smonth = $emonth = $rmonth;
    $mname1 = $dp->monthname[intval($smonth)];
    $mname2 = $dp->monthname[intval($emonth)];

    $data = $this->_get_query_by_medical_support($base, $rmonth, $ryear, $unit);
    $arr = $data['detail_coa_medical_support'][$unit];
    $unit_penunjang = $data['list_unit'];

    $caption .= 'Detail COA Unit '.$unit_penunjang[$unit].', '.$mname1.' '.$ryear;

    $xmlHEAD = "<chart caption='".strtoupper($caption)."' bgColor='FFFFFF' showBorder='0' showValues='0' decimals='0' formatNumberScale='0' exportEnabled='1'>";

    foreach ($arr as $coaid => $nilai) {
      $coaname = $base->dbGetOne("SELECT coacode || ' ' ||coaname FROM gl_coa WHERE coaid = ".$coaid);

      $xmlSet .= "<set label='".$coaname."' value='".$nilai."' />";
    }

    $xmlFOOT = "</chart>";
    $strXML = $xmlHEAD.$xmlSet.$xmlFOOT;

    if ($return_string)
      return $strXML;
    else
    {
      echo $strXML;
      exit;
    }
  }
}
?>
