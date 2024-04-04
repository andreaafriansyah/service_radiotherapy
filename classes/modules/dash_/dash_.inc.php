<?php 
/**
  * @author: luki@terakorp.com
  * @last modified: 2009-01-07 12:59:48 PM
**/  
 
class dash_ extends modules
{
  var $tpl = '';
  function dash_(&$base,$submenu="")/*{{{*/
  {
	if (!defined("BASE_LOADED")) die("dash_: base class not loaded");
	//run parent's constructor
	$this->modules();
	if (method_exists($this,"sub_$submenu"))
	{
		$func = "sub_$submenu";
		$this->$func($base);
	}
	else htmldie("dash_: no submenu '$submenu' function");
	return $this;
  }/*}}}*/

  function sub_controller($base)/*{{{*/
  {
	$submenu = $this->get_var('cmd');
	//echo( "HERE submenu=$submenu <br>\r\n");
	if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
	{
		$func = "sub_$submenu";
		$this->$func($base);
	}
	else return;
  }/*}}}*/  
 
  function sub_mainview(&$base)/*{{{*/
  {
    $tpl = &$base->_get_tpl('dash_mainview.html');
	$tpl->assign('V_LEFTMENU','?mod=dash_&cmd=leftmenu&'.MYSID);
	$tpl->assign('V_MAINFRAME','?mod=dash_&cmd=rightview&'.MYSID);
	$this->tpl=$tpl;
  }/*}}}*/
  
  function sub_leftmenu(&$base)/*{{{*/
  {
    $tpl = $base->_get_tpl('dash_leftmenu.html');
	$this->tpl=$tpl;
  }/*}}}*/
  
  function sub_rightview(&$base)/*{{{*/
  {
  	//redirect ke jkp rawat jalan sbg default awal kanan
	loadClass('modules.dash_.jkp_rawat_jalan');
	$rv = new jkp_rawat_jalan($base, '_dummy');
	$rv->sub_jkp_rawat_jalan($base);
	$this->tpl = $rv->tpl;
  }/*}}}*/
  
  function _get_config_poli (&$base, $poli = '') /*{{{*/
  	{
	    $addDID = "AND is_dept_list IN ('2','3') AND did <> 5";

	    if ($poli == -1)
	    	$addDID = "AND did IN (18)";
	    elseif ($poli == -3)
	    	$addDID = "AND is_dept_list IN ('2') AND did NOT IN (5, 18)";
	    elseif ($poli == -4)
	    	$addDID = "AND is_dept_list IN ('3') AND did NOT IN (5, 18)";

	    $sqlpoli = "SELECT did AS value FROM department WHERE is_del <> 't' $addDID ORDER BY did";
		$rspoli  = $base->dbQuery($sqlpoli);

		$data = array();
		$data['sql'] = $sqlpoli;
		$no = 1;
		while (!$rspoli->EOF)
	    {
			$data['did'][] = $rspoli->fields['value'];

			if ($no==1) $komanya = "";
			else $komanya = ",";

			$data['string_did'] .= $komanya.$rspoli->fields['value'];
			$no++;

			$rspoli->MoveNext();
		}

		return $data;
  	} /*}}}*/
  
  function _get_config_bphid_rajal(&$base)/*{{{*/
  {
  	$sqlpoli = "SELECT value FROM dash_configs WHERE confname='bphid_rajal' ";
	$rspoli  = $base->dbquery($sqlpoli);
	$data = array();
	$data['sql'] = $sqlpoli;
	$no = 1;
	while (!$rspoli->EOF)
    {
		$data['bphid'][] = $rspoli->fields['value'];
		if($no==1) $komanya = ""; else $komanya = ",";
		$data['string_bphid'] .= $komanya.$rspoli->fields['value'];
		$no++;
		$rspoli->moveNext();
	}
	return $data;
  }/*}}}*/
  
  function _getRangewaktu($base, $m1, $m2, $y)/*{{{*/
  {
	$xm1 = str_pad($m1, 2, "0", STR_PAD_LEFT);
	$xm2 = str_pad($m2, 2, "0", STR_PAD_LEFT);
	if($xm1==$xm2){
		$rangewaktu = $this->namabulan[$xm1]." ".$y;
	}else{
		$rangewaktu = $this->namabulan[$xm1]." s/d ".$this->namabulan[$xm2]." ".$y;
	}
	return $rangewaktu;
  }/*}}}*/

  function _get_config_bphid_pendapatan_biaya(&$base)/*{{{*/
  {
  	$sqlpoli = "SELECT value FROM dash_configs WHERE confname='bphid_sales_cost' ";
	$rspoli  = $base->dbquery($sqlpoli);
  if ($rspoli->EOF)
  {
    //$bphids = array();

    $sql = "SELECT setval('public.dash_configs_dcid_seq', (SELECT COALESCE(MAX(dcid),0)+1 FROM dash_configs), true)";
    $base->dbquery($sql);
    $sql = "INSERT INTO dash_configs (confname,\"value\") SELECT 'bphid_sales_cost',bphid FROM bill_patient_header WHERE bphid NOT IN (12,13,19,22,30,33,39,9,41,42,48,14,11,31,21,22,25,43)";
    $base->dbquery($sql);
	  $rspoli  = $base->dbquery($sqlpoli);
  }
	$data = array();
	$data['sql'] = $sqlpoli;
	$no = 1;
	while (!$rspoli->EOF)
    {
		$data['bphid'][] = $rspoli->fields['value'];
		if($no==1) $komanya = ""; else $komanya = ",";
		$data['string_bphid'] .= $komanya.$rspoli->fields['value'];
		$no++;
		$rspoli->moveNext();
	}
	return $data;
  }/*}}}*/

  function _get_config_bphid_gabung_pendapatan_biaya(&$base)/*{{{*/
  {
  	$sqlpoli = "SELECT value FROM dash_configs WHERE confname='bphid_sales_cost_gabungan' ";
	$rspoli  = $base->dbquery($sqlpoli);
  if ($rspoli->EOF)
  {
    //$bphids = array();

    $sql = "SELECT setval('public.dash_configs_dcid_seq', (SELECT COALESCE(MAX(dcid),0)+1 FROM dash_configs), true)";
    $base->dbquery($sql);
    $sqli = array();
    $sqli[] = "INSERT INTO dash_configs (confname,\"value\") VALUES ('bphid_sales_cost_gabungan','Obat:16,29,40')";
    $sqli[] = "INSERT INTO dash_configs (confname,\"value\") VALUES ('bphid_sales_cost_gabungan','Tindakan:23,3')";
    $base->array_execute($sqli);
	  $rspoli  = $base->dbquery($sqlpoli);
  }
	$data = array();
	$data['sql'] = $sqlpoli;
	$no = 1;
	while (!$rspoli->EOF)
    {
      $str = explode(':', $rspoli->fields['value']);
      $ids = explode(',', $str[1]);
    if (is_array($ids))
    {
      foreach ($ids as $k=>$v)
      {
        $sql = "SELECT hdrname FROM bill_patient_header WHERE bphid=".intval(rtrim($v));
        $hdrname = $base->dbGetOne($sql);
    		$data['bphid'][$hdrname] = rtrim($str[0]);
      }
    }
		if($no==1) $komanya = ""; else $komanya = ",";
		//$data['string_bphid'] .= $komanya.$rspoli->fields['value'];
		$no++;
		$rspoli->moveNext();
	}
	return $data;
  }/*}}}*/

  function _get_config_coaid_kel_brg(&$base)/*{{{*/
  {
  	/*$sqlkelbrg = "SELECT value FROM dash_configs WHERE confname='coaid_kel_brg' ";
	$rskelbrg  = $base->dbquery($sqlkelbrg);
	if ($rskelbrg->EOF)
	{
		//$bphids = array();
		
		$sql = "SELECT setval('public.dash_configs_dcid_seq', (SELECT COALESCE(MAX(dcid),0)+1 FROM dash_configs), true)";
		$base->dbquery($sql);
		$sql = "INSERT INTO dash_configs (confname,\"value\") SELECT 'coaid_kel_brg',kel_brg FROM mst_kel_brg WHERE kel_brg IN ('OBAT','ALAT KESEHATAN')";
		$base->dbquery($sql);
		$rskelbrg  = $base->dbquery($sqlkelbrg);
	}*/

	$sqlkelbrg = "SELECT kel_brg as value FROM mst_kel_brg WHERE coa_cogs > 0 ORDER BY kel_brg";
	$rskelbrg  = $base->dbquery($sqlkelbrg);	
	
	$data = array();
	$data['sql'] = $rskelbrg;
	$no = 1;
	while (!$rskelbrg->EOF)
    {
		$data['coaid'][] = $rskelbrg->fields['value'];
		if($no==1) $komanya = "'"; else $komanya = "','";
		$data['string_coaid'] .= $komanya.$rskelbrg->fields['value'];
		$no++;
		$rskelbrg->moveNext();
	}
	$data['string_coaid'] .= "'";
	return $data;
  }/*}}}*/
  
  function _get_config_top_five_item_selected(&$base)/*{{{*/
  {
  	/*$sqlitem = "SELECT value FROM dash_configs WHERE confname='top_five_item_selected' ";
	$rsitem  = $base->dbquery($sqlitem);
	if ($rsitem->EOF)
	{
		//$bphids = array();
		
		$sql = "SELECT setval('public.dash_configs_dcid_seq', (SELECT COALESCE(MAX(dcid),0)+1 FROM dash_configs), true)";
		$base->dbquery($sql);
		$sql = "INSERT INTO dash_configs (confname,\"value\") SELECT 'top_five_item_selected',kode_brg FROM mst_barang WHERE kode_brg IN ('OB100005206','14PH-R-PANTO4','OB100000024','15DX-C-ALB210','OB100004494')";
		$base->dbquery($sql);
		$rsitem  = $base->dbquery($sqlitem);
	}*/

	$sqlitem = "SELECT kode_brg as value
				FROM transaksi_d
				GROUP BY kode_brg
				ORDER BY SUM(banyak) DESC
				LIMIT 5";
	$rsitem  = $base->dbquery($sqlitem);
	
	$data = array();
	$data['sql'] = $rsitem;
	$no = 1;
	while (!$rsitem->EOF)
    {
		$data['kode_brg'][] = $rsitem->fields['value'];
		if($no==1) $komanya = "'"; else $komanya = "','";
		$data['string_kode_brg'] .= $komanya.$rsitem->fields['value'];
		$no++;
		$rsitem->moveNext();
	}
	$data['string_kode_brg'] .= "'";
	return $data;
  }/*}}}*/

  function _get_config_list_coacode_ap(&$base)/*{{{*/
  {
  	$sqlpoli = "SELECT value FROM dash_configs WHERE confname='list_coacode_ap' ";
	$rspoli  = $base->dbquery($sqlpoli);
  if ($rspoli->EOF)
  {
    //$bphids = array();

    $sql = "SELECT setval('public.dash_configs_dcid_seq', (SELECT COALESCE(MAX(dcid),0)+1 FROM dash_configs), true)";
    $base->dbquery($sql);
    $sqli = array();
    $sqli[] = "INSERT INTO dash_configs (confname,\"value\") VALUES ('list_coacode_ap','211%')";
    $base->array_execute($sqli);
	  $rspoli  = $base->dbquery($sqlpoli);
  }
	$data = array();
	$data['sql'] = $sqlpoli;
	while (!$rspoli->EOF)
  {
    $data['coacode'][] = $rspoli->fields['value'];
		$rspoli->moveNext();
	}
	return $data;
  }/*}}}*/

}
