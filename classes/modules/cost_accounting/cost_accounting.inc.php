<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2006-11-10 12:47:26
 * Showing main App cost_accounting
 *
*/

class cost_accounting extends modules
{
  var $tpl = "";
  var $modname = "Accounting";
  var $pesan = "";

	var $msg = '';

  //parameter 'base' is a caller class that extends base class
    function cost_accounting(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("cost_accounting: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("cost_accounting: no submenu '$submenu' function");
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
    else return;
  }/*}}}*/

  function sub_view_module_name($base)/*{{{*/
  {
    $this->tpl = $base->_get_tpl('one_var.html');
    $this->tpl->assign('ONE','<h1 class="CTitle">'.$this->modname.' </h1>');
  }/*}}}*/

  function sub_cost_accounting_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->Assign('SUBMODULE',$base->getLang('A/P'));
    $tpl->defineDynamicBlock('lst');
    $menus = array(
      $base->getLang('Cost Allocation') => '?mod=accounting&cmd=cost_allocation_multi&' . MYSID,
      $base->getLang('Add Cost Allocation') => '?mod=accounting&cmd=detail_wip_allocation_multi&' . MYSID,

      );


    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;

  }/*}}}*/

  function sub_wip_to_hpp ($base)/*{{{*/
  {
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');

    //isi js
    $js1 = "
    <script language=\"javascript\">

    var myjoids = new Array();
    var joids = new Array();
    var joids_val = new Array();
    function proses(n)
    {
      var s = '?mod=cost_accounting&cmd=process_wip&__submenu=4&".MYSID."&';
      var jo;
      var isfound = false;


      if (n == 0)
      {
        if (!confirm('Proses Perhitungan WIP ke HPP?'))
        {
          return false;
        }
        for (var j=0;j<joids.length;j++)
        {
          s = s + '&joid['+joids[j]+']='+joids_val[j];
        }
        location.replace(s);
      }
      jo = MWJ_findObj('joid_'+n);
      //alert(jo.checked);
      for (var j=0;j<joids.length;j++)
      {
        if (joids[j]== n) 
        { 
          isfound = true; 
          joids_val[j] = jo.checked;
          break; 
        }
      }
      if (!isfound)
      {
        j = joids.length;
        joids[j] = n;
        joids_val[j] = jo.checked;
      }
    }

    function select_all(myval)
    {
      var jo;
      for (var j=0;j<myjoids.length;j++)
      {
        jo = MWJ_findObj('joid_'+myjoids[j]);
        jo.checked = myval;
        joids[j] = myjoids[j];
        joids_val[j] = myval;
      }
    }

    function proses_all()
    {
      var s = '?mod=cost_accounting&cmd=process_wip_fast&__submenu=4&".MYSID."&';
      if (confirm('Anda akan memproses SELURUH JO. Proses Perhitungan WIP ke HPP?'))
      {
        location.replace(s);
      }
    }

    </script>
    <center>
    <input type=button value=' Proses WIP ke HPP (Yang Diselect Saja)' onClick=\"proses(0);\">
    &nbsp;&nbsp;&nbsp;<input type=button value=' Proses WIP ke HPP (SEMUA JO)' onClick=\"proses_all();\">
    <br>
    <input type=\"checkbox\" onChange=\"select_all(this.checked);\">Pilih Semua
    </center><br>
    ";
    $tpl->Assign('ONE',$js1);$tpl->parseConcat();
    
    $key = strtolower($this->get_var('key'));

    //$sql = "SELECT a.jocode,a.unallocated_wip,a.joid 
      //FROM v_wip_jo a WHERE a.unallocated_wip > 0 {OWHERE}";
    //'<input type=\"checkbox\" id=\"joid\" name=\"joid[{ROWID}]\">',a.joid 
    /*
    $sql = "SELECT c.jocode ,c.jodesc, a.unallocated_wip,b.unallocated_accrued_cost,c.joid
      FROM v_list_jo c
      LEFT JOIN v_wip_jo a ON (a.unallocated_wip > 0 AND a.joid=c.joid)
      LEFT JOIN v_unalloc_accrued_cost b ON (c.joid=b.joid AND b.unallocated_accrued_cost>0)
      WHERE (COALESCE(a.unallocated_wip,0) + COALESCE(b.unallocated_accrued_cost,0))>0 {OWHERE}
    ORDER BY b.unallocated_accrued_cost DESC";
    */

    $sql = "SELECT c.jocode ,c.jodesc, format_money(c.unallocated_wip),
      format_money(c.unallocated_accrued_cost),c.joid 
      FROM v_list_wip_to_hpp c 
      WHERE 1=1 {OWHERE}
      ORDER BY c.unallocated_wip DESC,c.unallocated_accrued_cost DESC
    ";
    $urladd='&__submenu=4&'.MYSID;

    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'outstanding_wip_to_hpp','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    //$ag->modval['list']['rows'] = 20;
    $ag->modval['list']['export_xls'] = 'y';

    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    $js2 = "";
    $tpl->Assign('ONE',$js2);$tpl->parseConcat();

    $this->tpl = $tpl;


  }/*}}}*/

  function sub_process_wip ($base)/*{{{*/
  {
    return $this->sub_process_wip_fast ($base,$this->get_var('joid'));

    
  }/*}}}*/


  function sub_process_wip_fast ($base,$joids=array())/*{{{*/
  {
    $s = '';
    set_time_limit(0);
    $tpl = $base->_get_tpl('one_var.html');

    //cari bulan terakhir bisa run hpp
    $tgl = date('Y-m-d',strtotime(date('Y-m-1')) - (60*60*24));

    $sqls = array();
    $where_joid = '';
    if (is_array($joids) && count($joids)>0)
    {
      foreach ($joids as $k=>$v)
      {
        $v = strtolower($v);
        if ($v == 'false') continue;

        if ($where_joid != '') $where_joid .= ",";
        $where_joid .= "$k";
      }
    }
    if ($where_joid != '')
    {
      $where_joid = "AND c.joid IN ($where_joid)";
    }

    //coaid default
    $sql = "SELECT coaid FROM gl_coa WHERE allow_post='t' AND default_account='MY_ACCRUED_HPP' AND is_valid='t'";
    $coaid_accrued_hpp = $base->dbGetOne($sql);
    //default lawan dari accrued HPP
    $sql = "SELECT coaid FROM gl_coa WHERE allow_post='t' AND default_account='P_COGS_ACCT' AND is_valid='t'";
    $coaid_hpp = $base->dbGetOne($sql);
    if ($coaid_accrued_hpp == '' || $coaid_hpp == '')
    {
      $tpl->Assign('ONE','SETUP ERROR: Belum ada default akun untuk Accrued HPP / HPP. Harap set dahulu di Accounting::Setup::Mandatory COA');
      $this->tpl = $tpl;return;
    }
    //
    $sql = "SELECT coaid FROM gl_coa WHERE allow_post='t' AND default_account='MY_PEMBALIK_WIP' AND is_valid='t'";
    $coaid_wip_pembalik = $base->dbGetOne($sql);

    $sql = "SELECT a.jocode,a.joamount,a.nilai_rbo,a.target_laba,a.total_invoice,
      a.total_hpp
      ,(CASE WHEN (a.unallocated_wip < 0) THEN 0 ELSE a.unallocated_wip END) AS unallocated_wip
      ,b.unallocated_accrued_cost,a.actual_laba,a.joid
      FROM v_all_hpp a
      JOIN job_order c ON (a.joid=c.joid)
      LEFT JOIN v_unalloc_accrued_cost b ON (a.joid=b.joid AND b.unallocated_accrued_cost>0)
      WHERE c.jostatus<>5 
      {$where_joid}
      ";
    $rss = $base->dbquery($sql);


    //$joid = $this->get_var('joid',array());
    //foreach ($joid as $k=>$v)
    while (!$rss->EOF)
    {
      $k = $rss->fields['joid'];
      //cari nilai JO awal
      //$sql = "SELECT joamount,jocode FROM v_list_jo_lkp WHERE joid=$k";
      //$rs = $base->dbquery($sql);
      $jo_amount = $rss->fields['joamount'];
      $jocode = str_replace("'","\'",$rss->fields['jocode']);

      if(round($jo_amount)<=0)
      {
        $s .= "skip, jocode={$rss->fields['jocode']}, joid=$k, 6, reason:jo_amount ($jo_amount) &lt;= 0 <br>\r\n";
        $rss->moveNext();
        continue;
      }

      //cari nilai RBO
      //$sql = "SELECT SUM(subtotal) FROM rbo_jo WHERE joid=$k AND nrc=0 AND rjtype=2 AND subtotal IS NOT NULL";
      //$sql = "SELECT nilai_rbo FROM v_jo_rbo WHERE joid=$k";
      //$rbo_amount = $base->dbGetOne($sql);
      $rbo_amount = $rss->fields['nilai_rbo'];

      if (round($rbo_amount) < 0)
      {
        $s .= "skip, jocode={$rss->fields['jocode']}, joid=$k, 5, reason:rbo_amount ($rbo_amount) &lt; 0 <br>\r\n";
        $rss->moveNext();
        continue;
      }
      /*
      //cari total invoice
      $sql = "SELECT SUM(b.invoice_value) 
        FROM gl_ar_ap_jo b,gl_ap_ar a WHERE a.gaaid=b.gaaid AND 
        b.joid=$k AND a.mytype=101";
      $total_invoice = $base->dbGetOne($sql);
      */
      //total sales
      //$sql = "SELECT SUM(a.credit-a.debet) FROM gl_transdetail a,gl_coa b 
        //WHERE a.coaid=b.coaid AND b.default_account='P_REVENUE_ACCT' AND
        //a.joid=$k";
      //$total_invoice = $base->dbGetOne($sql);
      $total_invoice = $rss->fields['total_invoice'];

      if (round($total_invoice) <= 0)
      {
        $s .=  "skip, jocode={$rss->fields['jocode']}, joid=$k, 4, reason:total_invoice ($total_invoice) &lt;= 0 <br>\r\n";
        $rss->moveNext();
        continue;
      }


      if (round($total_invoice) > round($jo_amount))
      {
        $s .=  "skip, jocode={$rss->fields['jocode']}, joid=$k, 3, reason:total_invoice ($total_invoice) &gt; jo_amount ($jo_amount) <br>\r\n";
        $rss->moveNext();
        continue;
      }

      //sementara skip dulu ...
      if (round($jo_amount)<round($rbo_amount))
      {
        $s .=  "skip, jocode={$rss->fields['jocode']}, joid=$k, 2, reason:jo_amount ($jo_amount) &lt; rbo_amount ($rbo_amount) <br>\r\n";
        $rss->moveNext();
        continue;
      }



      //total_unalocated wip
      //$sql = "SELECT unallocated_wip FROM v_wip_jo WHERE joid=$k";
      //$unallocated_wip = $base->dbGetOne($sql);
      $unallocated_wip = $rss->fields['unallocated_wip'];
      //total hpp
      //$sql = "SELECT total_hpp FROM v_hpp_jo WHERE joid=$k";
      //$total_hpp = $base->dbGetOne($sql);
      $total_hpp = $rss->fields['total_hpp'];
      //bila total_wip/rbo_amount < total_invoice/jo_amount
      $accrued_hpp = 0;
      $normal_cost = round(($total_invoice/$jo_amount) * $rbo_amount);
      $actual_cost = round($total_hpp+$unallocated_wip);
      $old_actual_cost = $actual_cost;

      if ($normal_cost > $actual_cost)
      {
        $accrued_hpp = $normal_cost - $actual_cost;
      }

      //cari total accrued cost yg belum di balik
      //$sql = "SELECT unallocated_accrued_cost 
          //FROM v_unalloc_accrued_cost WHERE joid=$k";
      //$unalloc_accrued_cost = round($base->dbGetOne($sql));
      $unalloc_accrued_cost = round($rss->fields['unallocated_accrued_cost']);
      
      $new_wip_allocated = 0;
      $reversed_accrued_cost = 0;
      //pembalikkan accrued cost
      if (round($normal_cost) < round($actual_cost)) //coba balikkan previous accrued cost
      {

        $new_wip_allocated = $normal_cost - $total_hpp;
        if ($unalloc_accrued_cost > 0) //kita alokasikan sesuai kebutuhan
        {
          if ($unalloc_accrued_cost <= $new_wip_allocated)
          {
            $reversed_accrued_cost = $unalloc_accrued_cost;
            $new_wip_allocated -= $unalloc_accrued_cost;
          }
          else
          {
            $reversed_accrued_cost = $new_wip_allocated;
            $new_wip_allocated = 0;
          }
          /*
          $reversed_accrued_cost = $actual_cost - $normal_cost;
          if ($unalloc_accrued_cost < $reversed_accrued_cost)
          {
            $reversed_accrued_cost = $unalloc_accrued_cost;
          }
          */
        }
      }
      else
      {
        $new_wip_allocated = $unallocated_wip;
      }

      if (round($normal_cost) <= round($total_hpp))
      {
        $s .=  "skip, jocode={$rss->fields['jocode']}, joid=$k, 1, reason:normal_cost ($normal_cost) &lt;= total_hpp ($total_hpp) <br>\r\n";
        $rss->moveNext();
        continue;
      }

      //echo "OK, jocode={$rss->fields['jocode']}, joid=$k, jo_amount=$jo_amount rbo_amount=$rbo_amount sales={$total_invoice} normal_cost=$normal_cost actual_cost=$actual_cost unalloc_accrued_cost=$unalloc_accrued_cost accrued_hpp=$accrued_hpp new_wip_allocated=$new_wip_allocated <br>\r\n";

      /*pau: walau sales=invoice tapi harus ada closing manual
      //special case bila ini adalah invoice terakhir
      if (round($jo_amount) == round($total_invoice))
      {
        //balikkan semua ...
        $reversed_accrued_cost = $unalloc_accrued_cost;
        //tidak ada tambahan accrued cost
        $accrued_hpp = 0;
      }
      //
      */

        
      //header
      //orig
      //$sqls[] = "INSERT INTO gl_trans (gttid,trans_date,description,create_id,modify_id,joid,gcid,curr_rate) VALUES (23,NOW(),'Cost Accounting WIP to HPP JO#{$jocode}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$k,0,1)";
      $header_insert = false;    
      //bila ada accrued HPP
      if ($accrued_hpp > 0)
      {
        $sqls[] = "INSERT INTO gl_trans (gttid,trans_date,description,create_id,modify_id,joid,gcid,curr_rate) VALUES (23,'$tgl','Cost Accounting WIP to HPP JO#{$jocode}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$k,0,1)";
        $header_insert = true;    

        //ACCRUED COST
        $sqls[] = "INSERT INTO gl_transdetail (gltid,create_id,modify_id,coaid,debet,credit,detailnote,joid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_accrued_hpp,0,$accrued_hpp,'Accrued Cost JO#{$jocode}',$k)";
        //HPP
        $sqls[] = "INSERT INTO gl_transdetail (gltid,create_id,modify_id,coaid,debet,credit,detailnote,joid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_hpp,$accrued_hpp,0,'(Akibat Accrued Cost) HPP JO#{$jocode}',$k)";
      }
      //
      if ($reversed_accrued_cost > 0)
      {
        if ($header_insert==false)
        {
          $sqls[] = "INSERT INTO gl_trans (gttid,trans_date,description,create_id,modify_id,joid,gcid,curr_rate) VALUES (23,'$tgl','Cost Accounting WIP to HPP JO#{$jocode}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$k,0,1)";
          $header_insert = true;    
        }
        //accrued Debet
        $sqls[] = "INSERT INTO gl_transdetail (gltid,create_id,modify_id,coaid,debet,credit,detailnote,joid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_accrued_hpp,$reversed_accrued_cost,0,'Pembalik Accrued Cost JO#{$jocode}',$k)";
        //HPP credit
        $sqls[] = "INSERT INTO gl_transdetail (gltid,create_id,modify_id,coaid,debet,credit,detailnote,joid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_hpp,0,$reversed_accrued_cost,'Pembalik Accrued Cost HPP JO#{$jocode}',$k)";
      }

      //baru
      if ($new_wip_allocated > 0)
      {
          if ($header_insert==false)
          {
            $sqls[] = "INSERT INTO gl_trans (gttid,trans_date,description,create_id,modify_id,joid,gcid,curr_rate) VALUES (23,'$tgl','Cost Accounting WIP to HPP JO#{$jocode}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$k,0,1)";
            $header_insert = true;    
          }

          //insert ke detail untuk balk WIP ke HPP
          $sqls[] = "INSERT INTO gl_transdetail (gltid,create_id,modify_id,coaid,debet,credit,detailnote,joid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",{$coaid_wip_pembalik},0,{$new_wip_allocated},'WIP to HPP JO#{$jocode}',$k)";
          $sqls[] = "INSERT INTO gl_transdetail (gltid,create_id,modify_id,coaid,debet,credit,detailnote,joid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",{$coaid_hpp},{$new_wip_allocated},0,'HPP JO#{$jocode}',$k)";
      }
      
      /*
      //balik semua wip transaction
      $sql = "SELECT c.coaid_wip,c.coaid_hpp,
        SUM(b.debet-b.credit) AS unallocated_wip
        FROM v_list_jo_lkp a, gl_transdetail b, wip_hpp c
        WHERE a.joid=b.joid AND b.coaid=c.coaid_wip AND a.joid=$k
        GROUP BY c.coaid_wip,c.coaid_hpp";
      $rs = $base->dbquery($sql);
      while (!$rs->EOF)
      {
        if ($rs->fields['unallocated_wip'] > 0)
        {
          if ($header_insert==false)
          {
            $sqls[] = "INSERT INTO gl_trans (gttid,trans_date,description,create_id,modify_id,joid,gcid,curr_rate) VALUES (23,DATE('2007-08-31'),'Cost Accounting WIP to HPP JO#{$jocode}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$k,0,1)";
            $header_insert = true;    
          }

          //insert ke detail untuk balk WIP ke HPP
          $sqls[] = "INSERT INTO gl_transdetail (gltid,create_id,modify_id,coaid,debet,credit,detailnote,joid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",{$rs->fields['coaid_wip']},0,{$rs->fields['unallocated_wip']},'WIP to HPP JO#{$jocode}',$k)";
          $sqls[] = "INSERT INTO gl_transdetail (gltid,create_id,modify_id,coaid,debet,credit,detailnote,joid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",{$rs->fields['coaid_hpp']},{$rs->fields['unallocated_wip']},0,'HPP JO#{$jocode}',$k)";
        }
        $rs->moveNext();
      }
      */

      $rss->moveNext();
    }


    if (count($sqls) > 0)
    {

      // add by UQ 4 autoposted GL
      $sqqq     = "select a.setup_value from global_setup a
        where a.setup_group='accounting' and a.setup_name='auto_posting'";
      $autopost = ($base->dbGetOne($sqqq))=='t'?true:false;
      if ($autopost)
      {
        $sqqq   = "update gl_trans set is_posted=true where gttid=23 and is_posted=false";
        $sqls[] = $sqqq;
      }

      //@unlink("/tmp/hpp.sql");
      //$fp = fopen("/tmp/hpp.sql","w");
      //foreach ($sqls as $k=>$v)
      //{
        //fwrite($fp,$v.";\r\n");
      //}
      //fclose($fp);
      //$s .= "OK <br>\r\n";
      //$tpl->assign('ONE',$s);$this->tpl = $tpl;return;

      $ret = $base->array_trans_execute($sqls);
      if ($ret != '')
      {
        $tpl->assign('ONE',$ret);$this->tpl = $tpl;return;
      }

    }
    $s .= "OK <br>\r\n";
    $tpl->assign('ONE',$s);$this->tpl = $tpl;return;
    //$this->redirect("?mod=cost_accounting&cmd=wip_to_hpp&__submenu=4&".MYSID);
    //$tpl->assign('ONE',);$this->tpl = $tpl;return;
    
  }/*}}}*/

  function sub_list_jo_hpp ($base)/*{{{*/
  {
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');

    //isi js
    $js1 = "<div id='tableIn'>
    ";
    $tpl->Assign('ONE',$js1);$tpl->parseConcat();
    
    $key = strtolower($this->get_var('key'));

    $sql = "SELECT a.jocode,a.joamount,a.nilai_rbo,a.target_laba,a.total_invoice,
      a.total_hpp
      --,c.total_hpp AS total_hpp_month
      ,(CASE WHEN (a.unallocated_wip < 0) THEN 0 ELSE a.unallocated_wip END) AS unallocated_wip,b.unallocated_accrued_cost,a.actual_laba
      FROM v_all_hpp a
      LEFT JOIN v_unalloc_accrued_cost b ON (a.joid=b.joid AND b.unallocated_accrued_cost>0)
      /*
      LEFT JOIN
      (
        SELECT sum((b.debet - b.credit)) AS total_hpp, a.joid
        FROM v_list_jo_lkp a, gl_transdetail b, gl_trans d, (
            SELECT DISTINCT wip_hpp.coaid_hpp
            FROM wip_hpp
            ORDER BY wip_hpp.coaid_hpp
            ) c
        WHERE ((a.joid = b.joid) AND (b.coaid = c.coaid_hpp) AND (b.gltid=d.gltid) AND EXTRACT(month FROM d.trans_date)=".intval(date('m')).")
        GROUP BY a.joid
      ) c ON (a.joid=c.joid)
      */
      WHERE 1=1
      {OWHERE}
      ORDER BY a.joid DESC
      ";
    //'<input type=\"checkbox\" id=\"joid\" name=\"joid[{ROWID}]\">',a.joid 

    //cari bulan terakhir run hpp
    $thn = date('Y');
    $bln = date('m');
    $bln0 = intval(date('m'))-1;
    $thn0 = $thn;
    if ($bln0 == 0)
    {
      $bln0 = 12;$thn0 -= 1;
    }


    $sql = "SELECT a.jocode,a.joamount,a.nilai_rbo,a.target_laba,a.total_invoice,
      coalesce(g.total_invoice,0) AS total_invoice_last_month,
      coalesce(f.total_invoice,0) AS total_invoice_this_month,
      a.total_hpp
      ,coalesce(c.total_hpp,0) AS hpp_last_month
      ,coalesce(e.total_hpp,0) AS hpp_this_month
      ,(a.unallocated_wip) AS unallocated_wip
      --,(CASE WHEN (a.unallocated_wip < 0) THEN 0 ELSE a.unallocated_wip END) AS unallocated_wip
      ,b.unallocated_accrued_cost,a.actual_laba
      FROM v_all_hpp a
      LEFT JOIN v_unalloc_accrued_cost b ON (a.joid=b.joid AND b.unallocated_accrued_cost>0)
      LEFT JOIN v_hpp_jo_bymonth c ON (a.joid=c.joid AND c.bln_hpp='".str_pad($bln0,2,'0',STR_PAD_LEFT)." $thn0')
      LEFT JOIN v_hpp_jo_bymonth e ON (a.joid=e.joid AND e.bln_hpp='$bln $thn')
      LEFT JOIN v_summary_invoice_by_month g ON (a.joid=g.joid AND g.bln_sales='".str_pad($bln0,2,'0',STR_PAD_LEFT)." $thn0')
      LEFT JOIN v_summary_invoice_by_month f ON (a.joid=f.joid AND f.bln_sales='$bln $thn')

      WHERE 1=1
      {OWHERE}
      ORDER BY a.joid DESC
      ";



    $urladd='&__submenu=4&'.MYSID;

    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_jo_hpp','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['export_xls'] = 'y';

    //$base->db->debug = true;

    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
    
    $sql = "SELECT sum(joamount) as joamount,sum(nilai_rbo) as nilai_rbo,sum(target_laba) as target_laba,
      sum(total_invoice) as total_invoice,sum(total_hpp) as total_hpp,
      sum((CASE WHEN (unallocated_wip < 0) THEN 0 ELSE unallocated_wip END)) AS unallocated_wip,
      sum(actual_laba) as actual_laba
      FROM v_all_hpp";
    $rs=$base->dbQuery($sql);
    $total = 
      "<pre>- Total Nilai JO        = ".$this->format_money($base,$rs->fields['joamount'])
      ."<br>- Total Nilai RBO       = ".$this->format_money($base,$rs->fields['nilai_rbo'])
      ."<br>- Total Laba            = ".$this->format_money($base,$rs->fields['target_laba'])
      ."<br>- Total Invoiced        = ".$this->format_money($base,$rs->fields['total_invoice'])
      ."<br>- Total HPP             = ".$this->format_money($base,$rs->fields['total_hpp'])
      ."<br>- Total UNALLOCATED WIP = ".$this->format_money($base,$rs->fields['unallocated_wip'])
      ."<br>- Total LABA            = ".$this->format_money($base,$rs->fields['actual_laba'])
      ."</pre>";
    $tpl->assign('ONE',$total);$tpl->parseConcat();

    $js2 = "</div>";
    $tpl->Assign('ONE',$js2);$tpl->parseConcat();

    $this->tpl = $tpl;


  }/*}}}*/

  function sub_do_migrate($base)/*{{{*/
  {
    loadclass('Bs_CsvUtil');    
    $csv = new Bs_CsvUtil();
    
    $class = $this->get_var('gsid');
    
    $path  = $base->kcfg['basedir']."images/migrasi";

    $files = $base->get_uploaded_files('file',array('csv'), false, true);//4'th param: only return filenames

    if((count($files) > 0) )
		{
      $file_csv = $files[0]['tmp_name'];      
    }

    if ($fp = @fopen($file_csv, 'r'))
    {
      $test = array();        
      
      $field= array();      
      
      $ok = true;
      $base->db->begintrans();            
      $msg ="";

      // Insert gl_trans
      $sql = "select * from gl_trans where description='Migrasi HPP Des 2006'";
      $rs = $base->dbQuery($sql);
      if ($rs->EOF)
      {
        $gltid = $base->dbGetOne("select nextval('gl_trans_gltid_seq') ");
        $sql = "Insert into gl_trans (gltid,gttid,description,modify_id,create_id,trans_date) 
        values ({$gltid},1,'Migrasi HPP Des 2006',1,1,'2006-12-31')";
        $ok  = $base->dbQuery($sql);
      }
      else
      {
        $gltid = $rs->fields['gltid'];
      }
      
      $jml_debet  = 0;
      $jml_kredit = 0;
      $coaid_hpp  = $base->dbGetOne("Select setup_link from global_setup 
              where setup_group='accounting_coa_mapping' and setup_value='Harga Pokok Material'");
      /*
       * Block cos not all JO where uploaded
      $rs = $base->dbQuery("Select * from job_order where upper(jodesc) like upper('%XXX5TT707%') and jotype=1");
      if (!$rs->EOF)
        $joid_misc = $rs->fields['joid'];
      else
      {
        $msg = "JO Misclenous Tidak ada :";
        $ok  = false;
      }
       */
      $joid_misc = "NULL";
      while ((!feof($fp)) && ($ok) ) 
      {
        //$contents .= @fread($fp, 8192);
        $contents = @fgets($fp);
        
        $test     = $csv->csvStringToArray($contents,',','none',false,true,false);
        // Direct TO DB
        $data = array();

        if ($test[0][0]=="field")
        {
          // Field
          for ($i=2;$i<count($test[0]);$i++)
          {
            if ($test[0][$i])
              $field[$test[0][1]][] = $test[0][$i];
          }          
        }
        elseif ($test[0][0]=="data")
        {
          // Data         
          for ($i=0;$i<count($field[$test[0][1]]);$i++)
          {
            if ($test[0][$i+2])
              $data[$test[0][1]][$field[$test[0][1]][$i]] = $test[0][$i+2];
          }
          
          $data[$test[0][1]]['create_id'] = $_SESSION['userdata']->pid;
          $data[$test[0][1]]['modify_id'] = $_SESSION['userdata']->pid;

          if ($test[0][1]=='gl_transdetail')
          {
            // Cek JO
            //$base->db->debug=true;
            $rs = $base->dbQuery("Select * from job_order 
              where upper(jocode) = upper('{$data[$test[0][1]]['code']}') 
              and jotype=1");
            //$base->db->debug=false;

            if (!$rs->EOF)
              $data[$test[0][1]]['joid'] = $rs->fields['joid'];
            else
            {
              $data[$test[0][1]]['joid'] = $joid_misc;              
            }            

            // Cek COAID
            $data[$test[0][1]]['coaid'] = $coaid_hpp; 
            if ($data[$test[0][1]]['coaid']==0)
            {
              $msg .= "<br>Default Harga Pokok Material tidak ada";
              $ok  = false;
            }
         }

/*          
          if (($ok)&&($data[$test[0][1]]['myamount']<0))
          {
            // Insert gl_ap_ar
            $temp = $data[$test[0][1]]['myamount'];
            $data[$test[0][1]]['myamount_curr'] = $data[$test[0][1]]['myamount_curr'] * -1;
            $data[$test[0][1]]['myamount']      = $data[$test[0][1]]['myamount'] * -1;

            $sql = "select * from {$test[0][1]} where 1=2";
            $rs  = $base->dbQuery($sql);
            $sql = $base->db->getInsertSql($rs,$data[$test[0][1]]);
            $ok  = $base->dbQuery($sql);
            
            $data[$test[0][1]]['myamount_curr'] = $temp;
            $data[$test[0][1]]['myamount']      = $temp;
          }
 */        
          if (($ok)&&($data[$test[0][1]]['joid']!="NULL")&&($data[$test[0][1]]['myamount']!=0))
          {
            // Insert gl_trans_detail
            $gl_det = array(
              'gltid'      => $gltid,
              'coaid'      => $data[$test[0][1]]['coaid'],              
              'joid'       => $data[$test[0][1]]['joid'],              
              'debet'      => ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']),              
              'credit'     => ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0),              
              'create_id'  => $data[$test[0][1]]['create_id'],              
              'modify_id'  => $data[$test[0][1]]['modify_id'],              
              'detailnote' => 'Migrasi HPP WO : '.$data[$test[0][1]]['wocode'].", Code :".$data[$test[0][1]]['code'],
            );

            $sql = "select * from gl_transdetail where 1=2";
            $rs  = $base->dbQuery($sql);
            $sql = $base->db->getInsertSql($rs,$gl_det);
            $ok  = $base->dbQuery($sql);
            
            $jml_debet  += ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']);
            $jml_kredit += ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0);
          }
        }
      }      
      fclose($fp);                        
      // Insert gl_trans_detail Migrasi P/L
      if ($ok) 
      {
        $gl_det = array(
          'gltid'      => $gltid,
          'coaid'      => $base->dbGetOne("select setup_link from global_setup 
          where setup_group='accounting_coa_mapping' and setup_value='Migrasi P/L'"),              
          'debet'      => $jml_kredit,              
          'credit'     => $jml_debet,              
          'create_id'  => $_SESSION['userdata']->pid,              
          'modify_id'  => $_SESSION['userdata']->pid,              
          'detailnote' => 'Migrasi Data HPP',
        );
        $sql = "select * from gl_transdetail where 1=2";
        $rs  = $base->dbQuery($sql);
        $sql = $base->db->getInsertSql($rs,$gl_det);
        $ok  = $base->dbQuery($sql);
      }
    }
    else 
    {
      $ok = false;
      $msg = 'Failed while saving file.';      
    }

    if((!$ok)||($msg!=''))
    {
      $msg .= $base->db->ErrorMsg();
      $base->db->rollbacktrans();
      return $this->sub_error_migration($base,$msg);
    }
    else 
    {
      $base->db->committrans();
      $this->tpl = $base->getMessagePage('Update OK. Please wait ...
        <script language="javascript">location.replace(\'?mod=migrasi&cmd=migrasi_add&__submenu=3&'.MYSID.'\');</script>\')');
    }
  }/*}}}*/


  function sub_do_migrate_accrual($base)/*{{{*/
  {
    loadclass('Bs_CsvUtil');    
    $csv = new Bs_CsvUtil();
    
    $class = $this->get_var('gsid');
    
    $path  = $base->kcfg['basedir']."images/migrasi";

    $files = $base->get_uploaded_files('file',array('csv'), false, true);//4'th param: only return filenames

    if((count($files) > 0) )
		{
      $file_csv = $files[0]['tmp_name'];      
    }

    if ($fp = @fopen($file_csv, 'r'))
    {
      $test = array();        
      
      $field= array();      
      
      $ok = true;
      $base->db->begintrans();            
      $msg ="";

      /*
      // Insert gl_trans
      $sql = "select * from gl_trans where description='Migrasi Accrual Cost Juli 2007'";
      $rs = $base->dbQuery($sql);
      if ($rs->EOF)
      {
      */
        $gltid = $base->dbGetOne("select nextval('gl_trans_gltid_seq') ");
        $sql = "Insert into gl_trans (gltid,gttid,description,modify_id,create_id,trans_date) 
        values ({$gltid},1,'Migrasi Accrual Cost Juli 2007',1,1,'2007-07-31')";
        $ok  = $base->dbQuery($sql);
      /*  
      }
      else
      {
        $gltid = $rs->fields['gltid'];
      }
      */
      
      $jml_debet  = 0;
      $jml_kredit = 0;
      $coaid_accrual  = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_ACCRUED_HPP'");
      if ($coaid_accrual == '')
      {
        die('TIDAK ADA ACCOUNT ACCRUAL');
      }
      /*
       * Block cos not all JO where uploaded
      $rs = $base->dbQuery("Select * from job_order where upper(jodesc) like upper('%XXX5TT707%') and jotype=1");
      if (!$rs->EOF)
        $joid_misc = $rs->fields['joid'];
      else
      {
        $msg = "JO Misclenous Tidak ada :";
        $ok  = false;
      }
       */

      //$base->db->debug = true;
      $joid_misc = "NULL";
      while ((!feof($fp)) && ($ok) ) 
      {
        //$contents .= @fread($fp, 8192);
        $contents = @fgets($fp);
        
        $test     = $csv->csvStringToArray($contents,',','none',false,true,false);
        // Direct TO DB
        $data = array();

        if ($test[0][0]=="field")
        {
          // Field
          for ($i=2;$i<count($test[0]);$i++)
          {
            if ($test[0][$i])
              $field[$test[0][1]][] = $test[0][$i];
          }          
        }
        elseif ($test[0][0]=="data")
        {
          // Data         
          for ($i=0;$i<count($field[$test[0][1]]);$i++)
          {
            if ($test[0][$i+2])
              $data[$test[0][1]][$field[$test[0][1]][$i]] = $test[0][$i+2];
          }
          
          $data[$test[0][1]]['create_id'] = $_SESSION['userdata']->pid;
          $data[$test[0][1]]['modify_id'] = $_SESSION['userdata']->pid;

          if ($test[0][1]=='gl_transdetail')
          {
            // Cek JO
            //$base->db->debug=true;
            $rs = $base->dbQuery("Select * from job_order 
              where upper(jocode) = upper('{$data[$test[0][1]]['code']}') 
              and jotype=1");
            //$base->db->debug=false;

            if (!$rs->EOF)
              $data[$test[0][1]]['joid'] = $rs->fields['joid'];
            else
            {
              die("ERROR DATA: JO CODE {$data[$test[0][1]]['code']} TIDAK DITEMUKAN");
              $data[$test[0][1]]['joid'] = $joid_misc;              
            }            

            // Cek COAID
            $data[$test[0][1]]['coaid'] = $coaid_accrual; 
            if ($data[$test[0][1]]['coaid']==0)
            {
              $msg .= "<br>Default Acc. Accrual  tidak ada";
              $ok  = false;
            }
         }

/*          
          if (($ok)&&($data[$test[0][1]]['myamount']<0))
          {
            // Insert gl_ap_ar
            $temp = $data[$test[0][1]]['myamount'];
            $data[$test[0][1]]['myamount_curr'] = $data[$test[0][1]]['myamount_curr'] * -1;
            $data[$test[0][1]]['myamount']      = $data[$test[0][1]]['myamount'] * -1;

            $sql = "select * from {$test[0][1]} where 1=2";
            $rs  = $base->dbQuery($sql);
            $sql = $base->db->getInsertSql($rs,$data[$test[0][1]]);
            $ok  = $base->dbQuery($sql);
            
            $data[$test[0][1]]['myamount_curr'] = $temp;
            $data[$test[0][1]]['myamount']      = $temp;
          }
 */        
          if (($ok)&&($data[$test[0][1]]['joid']!="NULL")&&($data[$test[0][1]]['myamount']!=0))
          {
            // Insert gl_trans_detail
            $gl_det = array(
              'gltid'      => $gltid,
              'coaid'      => $data[$test[0][1]]['coaid'],              
              'joid'       => $data[$test[0][1]]['joid'],              
              'debet'      => ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']),              
              'credit'     => ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0),              
              'create_id'  => $data[$test[0][1]]['create_id'],              
              'modify_id'  => $data[$test[0][1]]['modify_id'],              
              'detailnote' => 'Migrasi Accrual Cost WO : '.$data[$test[0][1]]['wocode'].", Code :".$data[$test[0][1]]['code'],
            );

            $sql = "select * from gl_transdetail where 1=2";
            $rs  = $base->dbQuery($sql);
            $sql = $base->db->getInsertSql($rs,$gl_det);
            $ok  = $base->dbQuery($sql);
            
            $jml_debet  += ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']);
            $jml_kredit += ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0);
          }
        }
      }      
      fclose($fp);                        
      // Insert gl_trans_detail Migrasi P/L
      if ($ok) 
      {
        $gl_det = array(
          'gltid'      => $gltid,
          'coaid'      => $base->dbGetOne("select setup_link from global_setup 
          where setup_group='accounting_coa_mapping' and setup_value='Migrasi P/L'"),              
          'debet'      => $jml_kredit,              
          'credit'     => $jml_debet,              
          'create_id'  => $_SESSION['userdata']->pid,              
          'modify_id'  => $_SESSION['userdata']->pid,              
          'detailnote' => 'Migrasi Data Accrual Cost',
        );
        $sql = "select * from gl_transdetail where 1=2";
        $rs  = $base->dbQuery($sql);
        $sql = $base->db->getInsertSql($rs,$gl_det);
        $ok  = $base->dbQuery($sql);
      }
    }
    else 
    {
      $ok = false;
      $msg = 'Failed while saving file.';      
    }

    if((!$ok)||($msg!=''))
    {
      $msg .= $base->db->ErrorMsg();
      $base->db->rollbacktrans();
      return $this->sub_error_migration($base,$msg);
    }
    else 
    {
      $base->db->committrans();
      $this->tpl = $base->getMessagePage('Update OK. Please wait ...
        <script language="javascript">location.replace(\'?mod=migrasi&cmd=migrasi_add&__submenu=3&'.MYSID.'\');</script>\')');
    }
  }/*}}}*/


  function sub_do_migrate_dp_ar_migration($base)/*{{{*/
  {
    loadclass('Bs_CsvUtil');    
    $csv = new Bs_CsvUtil();
    
    $class = $this->get_var('gsid');
    
    $path  = $base->kcfg['basedir']."images/migrasi";

    $files = $base->get_uploaded_files('file',array('csv'), false, true);//4'th param: only return filenames

    if((count($files) > 0) )
		{
      $file_csv = $files[0]['tmp_name'];      
    }

    if ($fp = @fopen($file_csv, 'r'))
    {
      $test = array();        
      
      $field= array();      
      
      $ok = true;
      $base->db->begintrans();            
      $msg ="";

      /*
      // Insert gl_trans
      $sql = "select * from gl_trans where description='Migrasi Accrual Cost Juli 2007'";
      $rs = $base->dbQuery($sql);
      if ($rs->EOF)
      {
      */
        $gltid = $base->dbGetOne("select nextval('gl_trans_gltid_seq') ");
        $sql = "Insert into gl_trans (gltid,gttid,description,modify_id,create_id,trans_date) 
        values ({$gltid},1,'Migrasi Down Payment A/R Juli 2007',1,1,'2007-07-31')";
        $ok  = $base->dbQuery($sql);
      /*  
      }
      else
      {
        $gltid = $rs->fields['gltid'];
      }
      */
      
      $jml_debet  = 0;
      $jml_kredit = 0;
      $coaid_accrual  = 3294;
      if ($coaid_accrual == '')
      {
        die('TIDAK ADA ACCOUNT DP AR Migration');
      }
      /*
       * Block cos not all JO where uploaded
      $rs = $base->dbQuery("Select * from job_order where upper(jodesc) like upper('%XXX5TT707%') and jotype=1");
      if (!$rs->EOF)
        $joid_misc = $rs->fields['joid'];
      else
      {
        $msg = "JO Misclenous Tidak ada :";
        $ok  = false;
      }
       */

      //$base->db->debug = true;
      $joid_misc = "NULL";
      while ((!feof($fp)) && ($ok) ) 
      {
        //$contents .= @fread($fp, 8192);
        $contents = @fgets($fp);
        
        $test     = $csv->csvStringToArray($contents,',','none',false,true,false);
        // Direct TO DB
        $data = array();

        if ($test[0][0]=="field")
        {
          // Field
          for ($i=2;$i<count($test[0]);$i++)
          {
            if ($test[0][$i])
              $field[$test[0][1]][] = $test[0][$i];
          }          
        }
        elseif ($test[0][0]=="data")
        {
          // Data         
          for ($i=0;$i<count($field[$test[0][1]]);$i++)
          {
            if ($test[0][$i+2])
              $data[$test[0][1]][$field[$test[0][1]][$i]] = $test[0][$i+2];
          }
          
          $data[$test[0][1]]['create_id'] = $_SESSION['userdata']->pid;
          $data[$test[0][1]]['modify_id'] = $_SESSION['userdata']->pid;

          if ($test[0][1]=='gl_transdetail')
          {
            // Cek JO
            //$base->db->debug=true;
            $rs = $base->dbQuery("Select * from job_order 
              where upper(jocode) = upper('{$data[$test[0][1]]['code']}') 
              and jotype=1");
            //$base->db->debug=false;

            if (!$rs->EOF)
              $data[$test[0][1]]['joid'] = $rs->fields['joid'];
            else
            {
              die("ERROR DATA: JO CODE {$data[$test[0][1]]['code']} TIDAK DITEMUKAN");
              $data[$test[0][1]]['joid'] = $joid_misc;              
            }            

            // Cek COAID
            $data[$test[0][1]]['coaid'] = $coaid_accrual; 
            if ($data[$test[0][1]]['coaid']==0)
            {
              $msg .= "<br>Default Acc. DP Migration  tidak ada";
              $ok  = false;
            }
         }

/*          
          if (($ok)&&($data[$test[0][1]]['myamount']<0))
          {
            // Insert gl_ap_ar
            $temp = $data[$test[0][1]]['myamount'];
            $data[$test[0][1]]['myamount_curr'] = $data[$test[0][1]]['myamount_curr'] * -1;
            $data[$test[0][1]]['myamount']      = $data[$test[0][1]]['myamount'] * -1;

            $sql = "select * from {$test[0][1]} where 1=2";
            $rs  = $base->dbQuery($sql);
            $sql = $base->db->getInsertSql($rs,$data[$test[0][1]]);
            $ok  = $base->dbQuery($sql);
            
            $data[$test[0][1]]['myamount_curr'] = $temp;
            $data[$test[0][1]]['myamount']      = $temp;
          }
 */        
          if (($ok)&&($data[$test[0][1]]['joid']!="NULL")&&($data[$test[0][1]]['myamount']!=0))
          {
            // Insert gl_trans_detail
            $gl_det = array(
              'gltid'      => $gltid,
              'coaid'      => $data[$test[0][1]]['coaid'],              
              'joid'       => $data[$test[0][1]]['joid'],              
              'debet'      => ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']),              
              'credit'     => ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0),              
              'create_id'  => $data[$test[0][1]]['create_id'],              
              'modify_id'  => $data[$test[0][1]]['modify_id'],              
              'detailnote' => 'Migrasi Down Payment A/R Ket: '.$data[$test[0][1]]['wocode'].", Code :".$data[$test[0][1]]['code'],
            );

            $sql = "select * from gl_transdetail where 1=2";
            $rs  = $base->dbQuery($sql);
            $sql = $base->db->getInsertSql($rs,$gl_det);
            $ok  = $base->dbQuery($sql);
            
            $jml_debet  += ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']);
            $jml_kredit += ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0);
          }
        }
      }      
      fclose($fp);                        
      // Insert gl_trans_detail Migrasi Liabilities
      if ($ok) 
      {
        $gl_det = array(
          'gltid'      => $gltid,
          'coaid'      => 3275,
          'debet'      => $jml_kredit,              
          'credit'     => $jml_debet,              
          'create_id'  => $_SESSION['userdata']->pid,              
          'modify_id'  => $_SESSION['userdata']->pid,              
          'detailnote' => 'Migrasi Data Down Payment A/R',
        );
        $sql = "select * from gl_transdetail where 1=2";
        $rs  = $base->dbQuery($sql);
        $sql = $base->db->getInsertSql($rs,$gl_det);
        $ok  = $base->dbQuery($sql);
      }
    }
    else 
    {
      $ok = false;
      $msg = 'Failed while saving file.';      
    }

    if((!$ok)||($msg!=''))
    {
      $msg .= $base->db->ErrorMsg();
      $base->db->rollbacktrans();
      return $this->sub_error_migration($base,$msg);
    }
    else 
    {
      $base->db->committrans();
      $this->tpl = $base->getMessagePage('Update OK. Please wait ...
        <script language="javascript">location.replace(\'?mod=migrasi&cmd=migrasi_add&__submenu=3&'.MYSID.'\');</script>\')');
    }
  }/*}}}*/

  function sub_error_migration ($base,$errmsg)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $tpl->Assign('ONE',"<font color=red><h3>ERROR: $errmsg</h3><br>".$base->kcfg['backh']);
    $this->tpl = $tpl;
  }/*}}}*/

}

// vim: sw=2 ts=2 foldmethod=marker cindent 
?>
