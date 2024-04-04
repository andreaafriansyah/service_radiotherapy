<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2006-11-10 12:47:26
 * Showing main App accounting_summary
 *
*/

class accounting_summary extends modules
{
  var $tpl = "";
  var $modname = "Accounting";
  var $pesan = "";

	var $msg = '';

  //parameter 'base' is a caller class that extends base class
    function accounting_summary(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("accounting_summary: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("accounting_summary: no submenu '$submenu' function");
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

  function sub_accounting_summary_menu($base)/*{{{*/
  {
    loadclass('modules.accounting');
    $app = new accounting($base,'accounting_menu');
    $this->tpl = $app->tpl;
  }/*}}}*/

  function sub_summary_um ($base)/*{{{*/
  {

  }/*}}}*/
  
  function sub_overview_ar ($base)/*{{{*/
  {
    //mod=finance_ar&cmd=list_mon_invoice&
    
    loadclass('modules.finance_ar');
    $app = new finance_ar($base,'_dummy');
    $app->sub_list_mon_invoice($base);
    $this->tpl = $app->tpl;

    //$tpl = $base->_get_tpl('print_ap.html');
    //$this->tpl = $tpl;
  }/*}}}*/

  function sub_overview_ap ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('print_ap.html');
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_pembayaran_ap($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('print_pembayaran_ap.html');
    $tpl->defineDynamicBlock('row');

    $ssupl  = $this->get_var('ssupl');
    $sopt   = $this->get_var('sopt',0);

    $sql  = "SELECT 'Semua', 0 UNION SELECT 'Belum Lunas', 1 UNION SELECT 'Lunas', 2";
    $rs   = $base->dbQuery($sql);

    $tpl->assign(array(
      'SSUPL'   => $ssupl,
      'SOPT'    => $rs->getMenu2('sopt', $sopt, false, false),
      'SESNAME' => session_name(),
      'SESID'   => session_id(),
      'PESAN'   => $ssupl=='' ? 'Silahkan cari Kode/Nama Supplier' : '',
      'url'     => $_SERVER["REQUEST_URI"].'&xls=t',
    ));

    $addsql = $this->get_var('show')=='t' ? "" : " AND false";
    $addsql.= $ssupl=='' ? "" : " AND (LOWER(s.cocode) LIKE LOWER('%%{$ssupl}%%') OR LOWER(s.coname) LIKE LOWER('%%{$ssupl}%%'))";
    $addsql.= $sopt==2 ? " AND cbi.cbiid IS NOT NULL" :"";

    $sql  = "
      SELECT po.tid_po, s.cocode, s.coname, format_pocode(po.tid_po, po.tdate) AS pocode,

        inv.gaaid, inv.ref_text AS invsupl, format_inv(inv.gaaid, inv.mydate) AS invap,
        glap.gltid AS gltid_ap, TO_CHAR(inv.mydate, 'DD-Mon-YYYY') AS invdate, inv.myamount AS jmlinv,
        format_glcode(glap.trans_date,glapt.prefix_code,glap.form_id,glap.gltid) AS glkode_ap,

        cbi.cbiid, 
        coalesce(bank.outcode,'-')||'/'||COALESCE(cbi.form_id||'','') ||'/'||to_char(cbi.cbidate,'MM/YY') AS paycode,

        glbyr.gltid AS gltid_byr, TO_CHAR(cbi.cbidate, 'DD-Mon-YYYY') AS cbidate, cbid.debet,
      format_glcode(glbyr.trans_date,glbyrt.prefix_code,glbyr.form_id,glbyr.gltid) AS glkode_byr
        
      FROM transfer_po po JOIN company s ON po.coid=s.coid
        LEFT JOIN (
          gl_ap_ar inv 
          LEFT JOIN (
            gl_trans glap JOIN gl_transtype glapt ON glap.gttid=glapt.gttid
          ) ON glap.gttid=6 AND glap.reff_id=inv.gaaid
        ) ON inv.mytype=1 AND inv.ap_ref_id=po.tid_po
        LEFT JOIN (
          cashbank_inout cbi JOIN cashbank_inoutdetail cbid ON cbi.cbitype=2 AND cbi.cbiid=cbid.cbiid
          LEFT JOIN company bank ON cbi.bank_id=bank.coid
          LEFT JOIN (
            gl_trans glbyr JOIN gl_transtype glbyrt ON glbyr.gttid=glbyrt.gttid
          ) ON glbyr.gttid=3 AND glbyr.reff_id=cbi.cbiid
        ) ON cbid.ref_id=inv.gaaid
      
      WHERE true {$addsql}
      ORDER BY po.tid_po, inv.gaaid, cbi.cbiid";
    $rs  = $base->dbQuery($sql);

    // prepare data in array
    $data= array();
    while(!$rs->EOF)
    {
      $tid_po = $rs->fields['tid_po'];
      
      $data[$tid_po]['cocode'] = $rs->fields['cocode'];
      $data[$tid_po]['coname'] = $rs->fields['coname'];
      $data[$tid_po]['pocode'] = $rs->fields['pocode'];

      $inv_id = $rs->fields['gaaid'];
      if ($inv_id != '')
      {
        $data[$tid_po]['invoice'][$inv_id]['invsupl'] = $rs->fields['invsupl'];
        $data[$tid_po]['invoice'][$inv_id]['invap']   = $rs->fields['invap'];
        $data[$tid_po]['invoice'][$inv_id]['gltid_ap']= $rs->fields['glkode_ap'];
        $data[$tid_po]['invoice'][$inv_id]['invdate'] = $rs->fields['invdate'];
        $data[$tid_po]['invoice'][$inv_id]['jmlinv']  = $rs->fields['jmlinv'];

        $cbi_id = $rs->fields['cbiid'];
        $jmlbayar = 0;
        $jmlinv   = $rs->fields['jmlinv'];
        if ($cbi_id != '')
        {
          $data[$tid_po]['invoice'][$inv_id]['bayar'][$cbi_id]['paycode']   = $rs->fields['paycode'];
          $data[$tid_po]['invoice'][$inv_id]['bayar'][$cbi_id]['gltid_byr'] = $rs->fields['glkode_byr'];
          $data[$tid_po]['invoice'][$inv_id]['bayar'][$cbi_id]['cbidate']   = $rs->fields['cbidate'];
          $data[$tid_po]['invoice'][$inv_id]['bayar'][$cbi_id]['jmlbayar']  = $rs->fields['debet'];
          $jmlbayar += $rs->fields['debet'];
        }
        if ($sopt==1 && $jmlbayar==$jmlinv) unset($data[$tid_po]['invoice'][$inv_id]);
        elseif ($sopt==2 && $jmlbayar!=$jmlinv) unset($data[$tid_po]['invoice'][$inv_id]);

        if ($sopt==2 && count($data[$tid_po]['invoice'])==0) unset($data[$tid_po]);
      }

      $rs->moveNext();
    }
    if (count($data)==0) $tpl->assign('row', '');

/*print('<pre>');
print_r($data);
print('</pre>');
die();*/

    // tplvar
    $tplvar = array(
      'SUPL'    => '',
      'NOPO'    => '',
      'INVSUPL' => '',
      'INVAP'   => '',
      'GLAP'    => '',
      'TGLINV'  => '',
      'JMLINV'  => '',
      'NOBYR'   => '',
      'GLBYR'   => '',
      'TGLBYR'  => '',
      'JMLBYR'  => '',
      'SISA'    => '',
    );

    // assign data to template
    foreach ($data as $tid_po => $data_po)
    {
      $row  = $tplvar;
      $row['SUPL']  = $data_po['cocode'].' - '.$data_po['coname'];
      $row['NOPO']  = $data_po['pocode'];
      $tpl->assignDynamic('row', $row); $tpl->parseConcatDynamic('row');

      if (is_array($data_po['invoice'])) foreach ($data_po['invoice'] as $inv_id => $data_inv)
      {
        $row  = $tplvar;
        $row['INVSUPL'] = $data_inv['invsupl'];
        $row['INVAP']   = $data_inv['invap'];
        $row['GLAP']    = $data_inv['gltid_ap'];
        $row['TGLINV']  = $data_inv['invdate'];
        $row['JMLINV']  = $data_inv['jmlinv'];
        $tpl->assignDynamic('row', $row); $tpl->parseConcatDynamic('row');

        $sisa = $data_inv['jmlinv'];
        if (is_array($data_inv['bayar'])) foreach ($data_inv['bayar'] as $cbi_id => $data_byr)
        {
          $sisa -= $data_byr['jmlbayar'];
          $row  = $tplvar;
          $row['NOBYR'] = $data_byr['paycode'];
          $row['GLBYR'] = $data_byr['gltid_byr'];
          $row['TGLBYR']= $data_byr['cbidate'];
          $row['JMLBYR']= $data_byr['jmlbayar'];
          $row['SISA']  = $sisa;
          $tpl->assignDynamic('row', $row); $tpl->parseConcatDynamic('row');
        }
      }
    }

    if ($this->get_var('xls')=='t')
    {
      $tpl->defineDynamicBlock(array('hide1', 'hide2'));
      $tpl->assign(array('hide1'=>'', 'hide2'=>''));

      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.
             'filename=account_payable.xls');

      die($tpl->parsedPage());
    }
    $this->tpl = $tpl;
  }/*}}}*/

}

// vim: sw=2 ts=2 foldmethod=marker cindent 
?>
