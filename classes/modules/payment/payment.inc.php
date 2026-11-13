<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2006-12-14 11:35:05
 * Showing main App finance_ap
 *
*/

class payment extends modules
{
  var $tpl = "";
  var $modname = "Finance";
  var $pesan = "";

	var $msg = '';

  //parameter 'base' is a caller class that extends base class
    function payment(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("payment: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("payment: no submenu '$submenu' function");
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

  function sub_payment_menu($base)/*{{{*/
  {
    loadclass('modules.finance_ap');
    $app = new finance($base,'finance_ap_menu');
    $this->tpl = $app->tpl;
  }/*}}}*/

  //braw ok
  function sub_list_payment_orig($base,$srcmod='payment')/*{{{*/
  {
    #$base->db->debug = true;
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod={$srcmod}&cmd=input_payment&__submenu=6";
    $key = strtolower($this->get_var('key'));

    $tpl->Assign('ONE',"<form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=finance_ap&cmd=list_payment_detail&".MYSID."')\" value=\"List Detail\">&nbsp;&nbsp;&nbsp;<input type=button class=buttons onClick=\"location.replace('?mod=finance_ap&cmd=input_payment&".MYSID."')\" value=\"Add Payment A/P\"></form><br>");
    $tpl->parseConcat();


    /*
    $sql = "select c.nama_supp AS coname,
      format_paycode(d.outcode,a.form_id,cbidate) as kode,
      --coalesce(d.outcode,'-')||'/'||COALESCE(a.form_id||'','') ||'/'||to_char(cbidate,'MM/YY') as kode,
      --e.glcode AS kode,
      Date(a.cbidate) as cbidate,
      get_payment_type(a.paytype) as paytype,
      '<div align=\'right\' >' || 
      format_money((select sum(d.debet) from cashbank_inoutdetail d where d.cbiid=a.cbiid)) || '</div>',
      get_list_status('list_payment',a.cbistatus,'{$urladd}&cbiid='||a.cbiid||'&cbistatus='||a.cbistatus||'&gaaid='||coalesce(a.ref_id,0)||'&".MYSID."'),
      a.cbiid
      from cashbank_inout a	
      --left join company c on c.coid=a.coid
      --left join company d on d.coid=a.bank_id
      left join mst_supplier c on c.coid=a.coid
      left join company0 d on d.coid=a.bank_id
      left join v_gl_trans e ON (e.gttid=3 AND e.reff_id=a.cbiid)
			where a.cbitype =2 {OWHERE}";
    */
    $sql = "select c.nama_supp AS coname,
      format_paycode('O'||a.bank_id,a.form_id,cbidate) as kode,
      Date(a.cbidate) as cbidate,
      get_payment_type(a.paytype) as paytype,
      '<div align=\'right\' >' || 
      format_money(get_ap_amount(a.cbiid)) || '</div>',
      get_list_status('list_payment',a.cbistatus,'{$urladd}&cbiid='||a.cbiid||'&cbistatus='||a.cbistatus||'&gaaid='||coalesce(a.ref_id,0)||'&".MYSID."'),
      a.cbiid
      from cashbank_inout a	
      left join mst_supplier c on c.coid=a.coid
      left join company0 d on d.coid=a.bank_id
			where a.cbitype =2 {OWHERE}";


    
    //echo $sql;
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_payment','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    #$ag->modval['list']['search_fields'] = "f[c.nama_supp]=Supplier&f[cbidate]=Tanggal&f[format_paycode(d.outcode,a.form_id,cbidate)]=Payment#&";
		$ag->modval['list']['search_fields'] = "f[c.nama_supp]=Supplier&f[cbidate]=Tanggal AP(yyyy/mm/dd-yyyy/mm/dd)&f[paydate]=Tanggal Payment(yyyy/mm/dd-yyyy/mm/dd)&f[format_paycode(d.outcode,a.form_id,cbidate)]=Payment#&";
#$ag->modval['list']['search_fields'] = "&f[gaa.mydate]=AP DATE (yyyy/mm/dd-yyyy/mm/dd)";
    $ag->modval['list']['search_date_range'] = "f[cbidate]=y";
		$ag->modval['list']['search_date_range'] = "f[paydate]=y";
    //filter
    $ag->modval['list']['filter_fields'] = "f[cbistatus@eq@2]=Status Not Processed&f[cbistatus@eq@4]=Status Approved&f[cbistatus@eq@1]=Status Rejected&f[cbistatus@ne@-1]=ALL";
    //export to excell
    $ag->modval['list']['export_xls'] = 'y';
    
    $ag->modval['list']['gridHeader'] = "f[]=Supplier&f[]=PAYCODE&f[]=DATE&f[]=PAYTYPE&f[]=AMOUNT&f[]=STATUS";
    

    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Approved&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" ialign="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();

    $this->tpl = $tpl;
  }/*}}}*/


  function sub_list_payment($base,$srcmod='payment')/*{{{*/
  {
    $base->db->debug = true;
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod={$srcmod}&cmd=input_payment&__submenu=6";
    $key = strtolower($this->get_var('key'));

    $tpl->Assign('ONE',"<form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=finance_ap&cmd=list_payment_detail&".MYSID."')\" value=\"List Detail\">&nbsp;&nbsp;&nbsp;<input type=button class=buttons onClick=\"location.replace('?mod=finance_ap&cmd=input_payment&".MYSID."')\" value=\"Add Payment A/P\"></form><br>");
    $tpl->parseConcat();

    /**
    $sql = "select c.nama_supp AS coname,
      format_paycode('O'||a.bank_id,a.form_id,cbidate) as kode,
      Date(a.cbidate) as cbidate,
      get_payment_type(a.paytype) as paytype,
      '<div align=\'right\' >' || 
      format_money(get_ap_amount(a.cbiid)) || '</div>',
      get_list_status('list_payment',a.cbistatus,'{$urladd}&cbiid='||a.cbiid||'&cbistatus='||a.cbistatus||'&gaaid='||coalesce(a.ref_id,0)||'&".MYSID."'),
      a.cbiid
      from cashbank_inout a	
      left join mst_supplier c on c.coid=a.coid
      left join company0 d on d.coid=a.bank_id
			where a.cbitype =2 {OWHERE}";
    **/
    $sql = "select c.nama_supp AS coname,
      a.reff_code as kode,
      Date(a.trans_date) as cbidate,
      get_payment_type(a.other_id) as paytype,
      a.other_text,
      '<div align=right >' ||
      format_money(aa.credit) || '</div>',
      get_list_status('list_payment',a.glstatus,'{$urladd}&cbiid='||a.gltid||'&cbistatus='||a.glstatus||'&".MYSID."'),
      a.gltid
      from gl_trans a
      JOIN gl_transdetail aa ON (aa.gltid=a.gltid AND aa.gttid_type=3)
      left join mst_supplier c on c.coid=a.coid
      left join company0 d on d.coid=a.reff_id
      where a.gttid =28 {OWHERE}";


    
    //echo $sql;
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_payment','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
		//$ag->modval['list']['search_fields'] = "f[c.nama_supp]=Supplier&f[a.trans_date]=Tanggal AP(yyyy/mm/dd-yyyy/mm/dd)&f[paydate]=Tanggal Payment(yyyy/mm/dd-yyyy/mm/dd)&f[format_paycode(d.outcode,a.form_id,cbidate)]=Payment#&";
		$ag->modval['list']['search_fields'] = "f[c.nama_supp]=Supplier&f[a.other_text]=Kode Giro / Transfer&f[a.trans_date]=Tanggal Payment(yyyy/mm/dd-yyyy/mm/dd)&f[a.reff_code]=Payment#&";
    $ag->modval['list']['search_date_range'] = "f[a.trans_date]=y";
    //filter
    $ag->modval['list']['filter_fields'] = "f[glstatus@eq@2]=Status Not Processed&f[glstatus@eq@4]=Status Approved&f[glstatus@eq@1]=Status Rejected&f[glstatus@ne@-1]=ALL";
    //export to excell
    $ag->modval['list']['export_xls'] = 'y';
    
    $ag->modval['list']['gridHeader'] = "f[]=Supplier&f[]=PAYCODE&f[]=DATE&f[]=PAYTYPE&f[]=NO. GIRO/TRANSFER&f[]=AMOUNT&f[]=STATUS";
    

    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Approved&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" ialign="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_popup_sj($base)/*{{{*/
  {
  	$tpl = $base->_get_tpl('select_sj.html');
    $tpl->defineDynamicBlock(array('row'));    
    $keyw = strtoupper($this->get_var('keyw',''));
    //$base->db->debug=true;
    $sql = "select a.tid_tpo, b.sjln,
					c.myamount + c.ppn_amount as ap_amount,
					to_char(a.tdate,'DD-MM-YYYY') as tdate
			from gl_ap_ar c
			left join transfer_tpo a on a.tid_tpo = c.ap_ref_id
			left join transfer_detail_tpo b on a.tid_tpo=b.tid_tpo
			where c.is_payment_paid='f' and c.mytype=1 and c.mystatus=4 and upper(b.sjln) like '%{$keyw}%'
			group by a.tid_tpo,b.sjln,a.final_amount,tdate,c.myamount,c.ppn_amount
			order by a.tid_tpo";
			
    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if(!$rs->EOF)
    {
        for ($y = 0; $y < count($links); $y++)
        {
            $l .= $links[$y] ."&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
    }
    else
    {
        $tpl->assign('PREVNEXT','');
    }

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    while (!$rs->EOF)
    {

      $tpl->AssignDynamic('row', array(
            'VID' => $rs->fields['tid_tpo'],
            'VKODE' => $rs->fields['sjln'],
            'VTGL'  => $rs->fields['tdate'],
			'VAMOUNT'  => $this->format_money($base,$rs->fields['ap_amount']),
            ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $tpl->Assign(array(
          'sjln'=> $this->get_var('keyw'),
          'SID'     => session_id(),
          'SESSNAME' => session_name(),
          ));

    $this->tpl = $tpl;
  }/*}}}*/


  function sub_list_payment_detail_orig($base,$srcmod='payment')/*{{{*/
  {
    //$base->db->debug = true;
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod={$srcmod}&cmd=input_payment&__submenu=6";
    $key = strtolower($this->get_var('key'));
/*
    $sql = "SELECT
        DATE(gaa.mydate) as mydate,
        DATE(gaa.duedate) as duedate,
        format_apcode(gaa.ref_id,gaa.mydate,gaa.gaaid) AS apcode,
        po.kode_spbgb AS pocode, gaa.ref_text,
        co.nama_supp,
        '<div align=\'right\'>'|| format_money(gaa.myamount)||'</div>',
        gaa.mynote,
        get_list_status('list_ap',gaa.mystatus,'{$urladd}&mystatus='||gaa.mystatus||'&gaaid='||gaa.gaaid||'&".MYSID."') as mystat

        FROM gl_ap_ar gaa
        left join gl_ar_ap_others gao on gaa.gaaid=gao.gaaid
        --left join transfer_detail_tpo tpod on gao.reff_id=tpod.tdid_tpo
        left join stb_gudang_kecil_d tpod on gao.reff_id=tpod.kode_terima_d
        --left join transfer_tpo tpo on tpod.tid_tpo=tpo.tid_tpo
        left join stb_gudang_kecil tpo on tpod.kode_stbgk=tpo.kode_stbgk
        --left join transfer_po po on tpo.tid_po=po.tid_po
        left join spb_gudang_besar po on tpo.kode_po=po.kode_spbgb
        --left join company co on gaa.coid=co.coid
        left join mst_supplier co on gaa.coid=co.coid
        WHERE gaa.mytype<100 and (gaa.mytype<>2 and gaa.mytype<>3 and gaa.mytype<>4 and gaa.mytype<>5) {OWHERE}
        GROUP BY gaa.duedate, po.kode_spbgb, gaa.ref_text,
          co.nama_supp, gaa.myamount, gaa.mystatus, gaa.gaaid,gaa.ref_id,gaa.mydate,gaa.mynote
        ORDER BY gaa.gaaid DESC,gaa.duedate DESC";
*/

    $tpl->Assign('ONE',"<form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=finance_ap&cmd=list_payment&".MYSID."')\" value=\"List Payment\">&nbsp;&nbsp;&nbsp;<input type=button class=buttons onClick=\"location.replace('?mod=finance_ap&cmd=input_payment&".MYSID."')\" value=\"Add Payment A/P\"></form><br>");
    $tpl->parseConcat();


    $sql = "select c.nama_supp AS coname,
      format_paycode('O'||a.bank_id,a.form_id,cbidate) as kode,
      Date(a.cbidate) as cbidate,
      get_payment_type(a.paytype) as paytype,
      format_apcode(l.ref_id,l.mydate,l.gaaid) AS apcode,
      l.ref_text,
      '<div align=\'right\' >' || 
      format_money(k.debet-k.credit) || '</div>',
      --format_money(get_ap_amount(a.cbiid)) || '</div>',
      get_list_status('list_payment',a.cbistatus,'{$urladd}&cbiid='||a.cbiid||'&cbistatus='||a.cbistatus||'&gaaid='||coalesce(a.ref_id,0)||'&".MYSID."'),
      a.cbiid
      from cashbank_inout a	
      join cashbank_inoutdetail k ON (a.cbiid=k.cbiid)
      JOIN gl_ap_ar l ON (k.ref_id=l.gaaid AND l.mytype=1)
      left join mst_supplier c on c.coid=a.coid
      left join company0 d on d.coid=a.bank_id
			where a.cbitype =2 {OWHERE}";


    
    //echo $sql;
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_payment','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['search_fields'] = "f[c.nama_supp]=Supplier&f[cbidate]=Tanggal (yyyy/mm/dd-yyyy/mm/dd)&f[format_paycode(d.outcode,a.form_id,cbidate)]=Payment#&f[format_apcode(l.ref_id,l.mydate,l.gaaid)]=AP#&f[gaa.ref_text]=SUPPLIER INVOICE#&";
    $ag->modval['list']['search_date_range'] = "f[cbidate]=y";
    //filter
    $ag->modval['list']['filter_fields'] = "f[cbistatus@eq@2]=Status Not Processed&f[cbistatus@eq@4]=Status Approved&f[cbistatus@eq@1]=Status Rejected&f[cbistatus@ne@-1]=ALL";
    //export to excell
    $ag->modval['list']['export_xls'] = 'y';
    
    $ag->modval['list']['gridHeader'] = "f[]=Supplier&f[]=PAYCODE&f[]=DATE&f[]=PAYTYPE&f[]=A/P#&f[]=Supplier Invoice#&f[]=AMOUNT&f[]=STATUS";
    

    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Approved&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" ialign="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_list_payment_detail($base,$srcmod='payment')/*{{{*/
  {
    $base->db->debug = true;
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod={$srcmod}&cmd=input_payment&__submenu=6";
    $key = strtolower($this->get_var('key'));

    $tpl->Assign('ONE',"<form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=finance_ap&cmd=list_payment&".MYSID."')\" value=\"View Summary\">&nbsp;&nbsp;&nbsp;<input type=button class=buttons onClick=\"location.replace('?mod=finance_ap&cmd=input_payment&".MYSID."')\" value=\"Add Payment A/P\"></form><br>");
    $tpl->parseConcat();


    $sql = "select c.nama_supp AS coname,
      format_paycode('O'||a.bank_id,a.form_id,cbidate) as kode,
      Date(a.cbidate) as cbidate,
      get_payment_type(a.paytype) as paytype,
      format_apcode(l.ref_id,l.mydate,l.gaaid) AS apcode,
      l.ref_text,
      '<div align=\'right\' >' || 
      format_money(k.debet-k.credit) || '</div>',
      --format_money(get_ap_amount(a.cbiid)) || '</div>',
      get_list_status('list_payment',a.cbistatus,'{$urladd}&cbiid='||a.cbiid||'&cbistatus='||a.cbistatus||'&gaaid='||coalesce(a.ref_id,0)||'&".MYSID."'),
      a.cbiid
      from cashbank_inout a	
      join cashbank_inoutdetail k ON (a.cbiid=k.cbiid)
      JOIN gl_ap_ar l ON (k.ref_id=l.gaaid AND l.mytype=1)
      left join mst_supplier c on c.coid=a.coid
      left join company0 d on d.coid=a.bank_id
			where a.cbitype =2 {OWHERE}";

    $sql = "SELECT c.nama_supp AS coname,
    a.reff_code as kode,
        DATE(a.trans_date) AS cbidate,
        get_payment_type(ab.other_id) as paytype,
	ab.other_text,
        a.other_code AS apcode,
        a.other_text AS ref_text,
      '<div align=''right'' >' ||
      format_money(a.debet-a.credit) || '</div>',
      get_list_status('list_payment',ab.glstatus,'{$urladd}&cbiid='||a.gltid||'&cbistatus='||ab.glstatus||'&".MYSID."'),
      a.gltid        
    FROM (SELECT * FROM gl_transdetail aaa WHERE aaa.gttid=28) a
        JOIN gl_trans ab ON (a.gltid=ab.gltid)
    JOIN mst_supplier c ON (a.coid=c.coid AND c.coaid_ap=a.coaid)
    {OWHERE}";

    //echo $sql;
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->showPageLinks = false;
    $ag->sub_preprocess($base,'list_payment','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['search_fields'] = "f[c.nama_supp]=Supplier&f[a.trans_date]=Tanggal (yyyy/mm/dd-yyyy/mm/dd)&f[a.reff_code]=Payment#&f[a.other_code]=AP#&f[a.other_text]=SUPPLIER INVOICE#&";
    $ag->modval['list']['search_date_range'] = "f[a.trans_date]=y";
    //filter
    $ag->modval['list']['filter_fields'] = "f[ab.glstatus@eq@2]=Status Not Processed&f[ab.glstatus@eq@4]=Status Approved&f[ab.glstatus@eq@1]=Status Rejected&f[ab.glstatus@ne@-1]=ALL";
    //export to excell
    $ag->modval['list']['export_xls'] = 'y';
    
    $ag->modval['list']['gridHeader'] = "f[]=Supplier&f[]=PAYCODE&f[]=DATE&f[]=PAYTYPE&f[]=NO. GIRO/TRANSFER&f[]=A/P#&f[]=Supplier Invoice#&f[]=AMOUNT&f[]=STATUS";
    

    $ag->do_list($base,false); //showPageLinks - false
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Approved&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" ialign="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_input_payment_orig ($base)/*{{{*/
  {
    $base->db->debug = true;
    $tpl = $base->_get_tpl('payment_edit.html');
    $cbistatus=$this->get_var('cbistatus',2); 
    $cbiid = $this->get_var('cbiid',0);
    $msg = $this->get_var('msg','f');
    $tid_tpo = $this->get_var('tid_tpo',0);
    $gaaid=$this->get_var('gaaid',0);
    $coid = $this->get_var('coid',0);
    $sjln =''; 	
    $reado = '';
    $disabled = '';
    $MYAMOUNT = '';
    /*if ($tid_tpo!=0)
    {
      //$base->db->debug=true;
      $sql = "select c.gaaid,a.tid_tpo, b.sjln,
            c.myamount + c.ppn_amount as ap_amount,
            to_char(a.tdate,'DD-MM-YYYY') as tdate
        from gl_ap_ar c
        left join transfer_tpo a on a.tid_tpo = c.ap_ref_id
        left join transfer_detail_tpo b on a.tid_tpo=b.tid_tpo
        where c.ap_ref_id=$tid_tpo 
        group by c.gaaid,a.tid_tpo,b.sjln,a.final_amount,tdate,c.myamount,c.ppn_amount";
      $rs = $base->dbQuery($sql);
      $sjln = $rs->fields['sjln'];
      $gaaid = $rs->fields['gaaid'];
      $MYAMOUNT = $this->format_money($base,$rs->fields['ap_amount']);
    }
     */
    $sql = "select distinct a.nama_supp||'-'||a.kode_supp as coconame,a.coid
      from mst_supplier a, gl_ap_ar b WHERE a.coid = b.coid and b.mytype IN (1,3,5)
      ";
    
    if ($gaaid != '0') $sql .= " AND b.gaaid={$gaaid}";
      //echo "TESTAH: $sql<br>";

    $rs_coid = $base->dbQuery($sql);
    if ($coid==0)
      $coid = $rs_coid->fields['coid'];
    else
    {
    }
    if ($tid_tpo != 0) 
        $coid = $base->dbGetOne("select coid from transfer_tpo where tid_tpo=$tid_tpo");  
   
    
    //print($coid);
    $sql = "SELECT a.coacode||' '||a.coaname,a.coaid
      FROM gl_coa a
			left join company0 b on a.coaid=b.reffid
			WHERE b.is_bank=true";
    $r2 = $base->dbquery($sql);

    $sql = "SELECT a.coacode||' '||a.coaname,b.coid
      FROM gl_coa a
			left join company0 b on a.coaid=b.reffid
			WHERE b.is_bank=true";
    $r2b = $base->dbquery($sql);

    
    if ($cbiid==0)
    {
      $bank_id = $this->get_var('bank_id',$r2b->fields['coid']);
      $cbidate = $this->get_var('cbidate',date('Y-m-d'));
    }
    else
    {
      $bank_id = $base->dbGetOne("SELECT bank_id FROM cashbank_inout a WHERE a.cbiid=$cbiid");
      $cbidate = $base->dbGetOne("SELECT DATE(cbidate) FROM cashbank_inout a WHERE a.cbiid=$cbiid");
      $cbistatus=$base->dbGetOne("SELECT cbistatus FROM cashbank_inout a WHERE a.cbiid=$cbiid");      
    }

    if (intval($bank_id)<1)
    {
      if ($cbiid==0)
        $bank_id = $r2b->fields['coid'];
      else
        $bank_id = $base->dbGetone("select coaid from cashbank_inoutdetail a where a.debet=0 and a.cbiid={$cbiid}");
    }

    $bank_id = intval($bank_id);
    $gcid = $base->dbGetOne("SELECT b.curid 
      FROM gl_coa a 
      left join company0 b on a.coaid=b.reffid 
      WHERE b.is_bank=true and b.coid={$bank_id}");    
    
    if ($coid!=0)
    {
      if ($cbiid==0) 
      {
        $sql_old = "select *,to_char(duedate,'DD-MM-YYYY') as duedate,
          format_apcode(b.ref_id,b.mydate,b.gaaid) AS apcode ,
          b.gcid AS gcid_invoice
          from gl_ap_ar b where coid=$coid and mytype IN (1,3,5) and mystatus=4 
          AND b.myamount-coalesce(b.total_payment,0) <> 0";
        $sql = "SELECT (CASE WHEN b.other_code IS NOT NULL THEN b.other_code ELSE a.reff_code END) AS apcode,a.gcid
          ,SUM(a.debet) AS total_payment
          ,SUM(a.credit) AS myamount
          ,SUM(get_deb_cre_value(a.debet,a.credit)) AS sisa
          FROM (SELECT * FROM gl_transdetail a WHERE a.gttid=6 AND a.coid=10) a
          JOIN mst_supplier c ON (c.coid=$coid AND c.coid=$coid AND c.coaid_ap=a.coaid)
          LEFT JOIN gl_transdetail b ON (a.reff_code=b.other_code AND a.coaid=b.coaid AND a.coid=b.coid AND  a.gltdid<>b.gltdid)
          WHERE coalesce(a.is_posted,'f')='t'
          GROUP BY (CASE WHEN b.other_code IS NOT NULL THEN b.other_code ELSE a.reff_code END), a.gcid, a.reff_date
          HAVING SUM(get_deb_cre_value(a.debet,a.credit)) <> 0
          ";
      }
      else
        $sql="select a.debet,a.debet_curr, b.*,to_char(b.duedate,'DD-MM-YYYY') as duedate,
          format_apcode(b.ref_id,b.mydate,b.gaaid) AS apcode,c.gcid AS gcid_payment,b.gcid AS gcid_invoice
          from cashbank_inout c
          left join cashbank_inoutdetail a on a.cbiid=c.cbiid
          left join gl_ap_ar b on b.gaaid=a.ref_id
          where c.cbitype=2 and c.cbiid=$cbiid and a.credit=0 ";	
      $rs_inv = $base->dbQuery($sql);

      //echo "TESTAH: $sql<br>";
      
      $tpl->defineDynamicBlock('list_ap');
      if ($rs_inv->EOF)
        $tpl->assign('list_ap','');
      $totmyamount = 0;
      $totpay = 0;
      $pay = $this->get_var('pay',0);
			$pay2 = $this->get_var('pay2',0);
      
      $currency_not_found = array();
      while (!$rs_inv->EOF)
      {			
        //echo "TESTAH: {$rs_inv->fields['gcid_payment']} : {$rs_inv->fields['gcid_invoice']}<br>\r\n";
        $gcid_ori= $base->dbGetOne("select a.isocode||'-'|| a.description 
          from gl_currency a where gcid=".$rs_inv->fields['gcid']);
        
        $my_curr_rate = 1;
	      //if ($cbiid==0)//add
        {
          //check bila tanggal pembayaran blm ada currency yg sesuai ...
          $my_curr_rate = $this->get_currency_rate($base,$rs_inv->fields['gcid'],$cbidate);
          if ($my_curr_rate == '' && $rs_inv->fields['gcid']<>$gcid)
          {
            $currency_not_found[$gcid_ori]=true;
          }
          if ($rs_inv->fields['gcid']<>0 && $gcid<>1)
          {
            htmldie("Not supported yet.Perbedaan currency hanay bila salah satu adalah rupiah");
          }
        }

			
        /*
				$sqlGC="select (a.xrate/ b.xrate)  
					from gl_curr_rate a,gl_curr_rate b where a.gcid={$rs_inv->fields['gcid']} and b.gcid={$gcid}";
				$curr_rate_ori=$base->dbGetOne($sqlGC);
        */
        $curr_rate_bank = $this->get_currency_rate($base,$gcid,$cbidate);
        $curr_rate_ori = $my_curr_rate / $curr_rate_bank;
        
				$mypay2  = (is_array($pay2)?$pay2[$rs_inv->fields['gaaid']]:($cbiid==0? 0:$rs_inv->fields['debet']));
        if ($rs_inv->fields['gcid_payment']==$rs_inv->fields['gcid_invoice'] && $rs_inv->fields['gcid_invoice']<>0)
        {
          $mypay2 = (is_array($pay)?$pay[$rs_inv->fields['gaaid']]:($cbiid==0? 0:$rs_inv->fields['debet_curr']) );
        }
			// start : by kel
			$duedate_gitu = $rs_inv->fields['duedate'];
      //ngaa usah ada alert yg duedate
/*			if($rs_inv->fields['duedate'] > date('d-m-Y')) print('<script language="javascript">alert(\'Due Date pembayaran ke supplier : '.$rs_inv->fields['duedate'].'\');</script>');
*/			// end : by kel

        //A/P bisa dari A/P biasa atau SPBK...
        //Modified by UQ
        //A/P Migrasi digabung kesini
        //if ($rs_inv->fields['mytype']==3) //SPBK
        if (($rs_inv->fields['mytype']==3)||($rs_inv->fields['mytype']==5)) //SPBK
        {
          //todo: SPBK blom bisa pake currency
          $rs_inv->fields['myamount_curr'] = $rs_inv->fields['myamount'];
        }
        else
        {
        }

        //pau: supaya kalau >1 ngga terlalu banyak koma dibelanga titik
        if ($curr_rate_ori >= 1)
        {
          $myround = 2;
        }
        else
        {
          $myround = 5;
        }
        
				$tpl->assignDynamic('list_ap', array(
          'id_inv'  => $rs_inv->fields['gaaid'],
          'invcode'  => $rs_inv->fields['apcode'],
          'gcid_ori'  => $gcid_ori,
					'curr_rate_gc'  => $this->format_money($base,round($curr_rate_ori,$myround), false,$myround).'<input type="hidden" name="curr['.$rs_inv->fields['gaaid'].']" id="curr" value="'.round($curr_rate_ori,$myround).'" >' ,
          
					'supplinv'  => $rs_inv->fields['ref_text'],
					'ket'  => $rs_inv->fields['mynote'],
          'due_date'  => $rs_inv->fields['duedate'],
          'myamount'  => $this->format_money($base,$rs_inv->fields['myamount_curr'], false,$myround),
					
          'sisa'  => $this->format_money($base,($rs_inv->fields['myamount_curr']-$rs_inv->fields['total_payment_curr']) * $curr_rate_ori),
          'sisa2'  => $rs_inv->fields['myamount_curr']-$rs_inv->fields['total_payment_curr'],
          'pay'    => (is_array($pay)?$pay[$rs_inv->fields['gaaid']]:($cbiid==0? 0:$rs_inv->fields['debet_curr']) ),
					'pay2'  => $mypay2,
          ));
        $tpl->parseConcatDynamic('list_ap');

        $totmyamount += $rs_inv->fields['myamount_curr'] * $curr_rate_ori;
        $totpay += 0;
        $rs_inv->moveNext();
      }
      if (count($currency_not_found)>0)
      {
        foreach ($currency_not_found as $k=>$v) $curr .= "$k ";
        echo "<Script>alert('WARNING: Currency rate untuk $curr blm di buat')</script>";
      }
      $tpl->assign('totmyamount',$totmyamount);
      $tpl->assign('totpay',$totpay);
    }
    
    $status = "<img src='images/mark".$cbistatus.".gif' width='16' height='16' align='left'>&nbsp;&nbsp;";
    if ($cbistatus==2)
    {
      $status =$status."Not Processed";
      
      if ($cbiid!=0)
      {
        $reado ='readonly';
        $disabled = 'disabled';
        $tpl->defineDynamicBlock('showhide_save');
        $tpl->Assign('showhide_save','');
      }
      else
      {
        $tpl->defineDynamicBlock('approval_form');
        $tpl->Assign('approval_form','');
      }
    }
    else if ($cbistatus==1)
    {
      $status =$status."Rejected";
      $tpl->defineDynamicBlock('approval_form');
      $tpl->Assign('approval_form','');		
    }
    else if ($cbistatus==3)
    {
      $status =$status."Tobe Approved by Manajer";
      $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      $reado ='readonly';
      $disabled = 'disabled';		
    }
    else if ($cbistatus==4)
    {
      $status =$status."Tobe Approved by VP/PresDir";
      $tpl->defineDynamicBlock('approval_form');
      $tpl->Assign('approval_form','');
      $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      $reado ='readonly';
      $disabled = 'disabled';
    }
	
	//if ($cbiid!=0)
	//{
	/*$sql = "select *,to_char(paydate,'DD-MM-YYYY') as paydate,to_char(cbidate,'DD-MM-YYYY') as cbidate 
			from cashbank_inout a
			left join cashbank_inoutdetail c on a.cbiid=c.cbiid
			where a.cbiid=$cbiid ORDER BY cbidid ASC";
	$rscb = $base->dbQuery($sql);
	//}
	
	$rscb = $base->dbQuery($sql);
    $rx = $base->dbQuery($sql);

    $x = 0;
    if(!$rx->EOF) {
      while(!$rx->EOF) {
        $arr_coaid[$x] = $rx->fields['coaid'];
        $arr_debet[$x] = $rx->fields['debet'];
        $arr_credit[$x] = $rx->fields['credit'];
        $arr_note[$x] = $rx->fields['cbdnote'];
        $x++;
        $rx->moveNext();
      }
    }*/
  
    if ($cbiid!=0)
    {
      $sql = "select *,to_char(paydate,'DD-MM-YYYY') as paydate,to_char(cbidate,'DD-MM-YYYY') as cbidate 
        from cashbank_inout a
        where a.cbiid=$cbiid ";
      $rscb = $base->dbQuery($sql);
      $coid = $rscb->fields['coid'];
      $disabled1="disabled";           
    }

    $coid = intval($coid);
    $paytype = $this->get_var('paytype',($rscb->fields['paytype']?$rscb->fields['paytype']:2));        

    //if (($bank_id)&&($paytype==2))
    if ($bank_id)
    {
      $tot = 0;
      
      $tpl->assign('giro_form','');
      $tpl->defineDynamicBlock(array('giro_list'));      
      $addsql = '';
      if ($reado=='readonly') $addsql = " AND cbiid=$cbiid";//jgn tampilkan giro selain yg dipilih
      $sql = "select * from gl_giro a where a.bank_coid=$bank_id and (a.giro_status=2 or cbiid=$cbiid) $addsql AND supplier_coid=$coid order by glgid";
      $rs  = $base->dbQuery($sql);
      if ($rs->EOF)
        $tpl->assign('giro_list','');
      
      $giro = $this->get_var('giro',array());
      
      while(!$rs->EOF)
      {
        if ($giro[$rs->fields['glgid']]==$rs->fields['giro_value'])
          $checked = 'checked';
        else
          $checked = '';

        if(count($giro)==0)
        {
          $checked = ($rs->fields['cbiid']?'checked':'');
        }         

        if ($reado=='readonly')
          $checked .= " disabled";

        $tpl->assignDynamic('giro_list', array(
          'glgid'       => $rs->fields['glgid'],
          'giro_code'   => $rs->fields['giro_code'],
          'value'       => $rs->fields['giro_value'],        
          'giro_value'  => $this->format_money($base,$rs->fields['giro_value']),
          'check'       => $checked,
        ));
                
        $tot += ($checked=="")?0:$rs->fields['giro_value'];
        $tpl->parseConcatDynamic('giro_list');
        $rs->moveNext();
      }
      $tpl->assign('TOTAL',$this->format_money($base,$tot));      
      if ($paytype!=2)
      {
        $tpl->assign('giro_form','display:none');        
      }
    }
    else      
      $tpl->assign('giro_form','display:none');        

    //hide
    $tpl->assign('giro_form','display:none');        

    $gcid = intval($gcid);
    $sql = "select a.isocode||'-'|| a.description from gl_currency a where gcid=".$gcid;
    $gccom = $base->dbGetOne($sql);

    $sql = "--SELECT 'Cash / Tunai', 1 as payment_type UNION 
      SELECT 'Giro / Transfer', 2 as payment_type UNION
      SELECT 'Cash', 3  as payment_type
      ORDER BY payment_type";
    $rp = $base->dbQuery($sql);
    
    $sql = "SELECT coacode||' '||coaname,coaid  
      FROM gl_coa 
      WHERE default_account='V_LIABILITY_ACCT' AND is_valid='t'";
    $r1 = $base->dbquery($sql);
    //$sql = "SELECT coacode||' '||coaname,coaid  FROM gl_coa WHERE default_account='B_ASSET_ACCT' AND is_valid='t'";
    //$r2 = $base->dbquery($sql);
    $sql = "SELECT coacode||' '||coaname,coaid  
      FROM gl_coa 
      WHERE substring(coacode,1,1) IN ('4','5','6') AND is_valid='t' AND allow_post='t'
      ORDER BY coacode";
    $rpot = $base->dbquery($sql);

    
    $tpl->Assign(array(
      'MOD' => 'payment',
      'SID' => MYSID,
      'gcid' => $gccom,
		  'reado' => $reado,		  
		  'MSG' => ($this->pesan=='')?'':$this->pesan,//'<br><font color=red></font>',   
		  'coid' => $rs_coid->getMenu2('coid', $coid, false, false, 0, 'onChange="changeCompany(frm1)" '.$disabled1),
		  
		  'ref_id' => $gaaid,
		  'tid_tpo' => $tid_tpo,
		  'sjln' => $sjln,
		  'MYAMOUNT' => $MYAMOUNT,
		  //'COA_POT' => $rpot->getMenu2('coaid_pot',$this->get_var('coaid_pot',$base->dbGetOne("select coaid from gl_coa where default_account='MY_INCOME_PAYMENT'")),false),
		  'COA_POT' => '',
		  
		  'cbiid' => $cbiid,
		  'cbistatus' => $this->get_var('cbistatus',$rscb->fields['cbistatus']),
		  'cbidate' => $this->get_var('cbidate',($cbiid!=0)? $rscb->fields['cbidate']:date('d-m-Y')),
		  'paycode' => $this->get_var('paycode',$rscb->fields['paycode']),
		  'pph' => $this->get_var('pph',$rscb->fields['pph']),
		  'pot' => $this->get_var('pot',$rscb->fields['pot']),
		  'paydate' => $this->get_var('paydate',($cbiid!=0)? $rscb->fields['paydate']:date('d-m-Y')),
		  'payket' => $this->get_var('payket',$rscb->fields['payket']),
		  'cbinote' => $this->get_var('cbinote',$rscb->fields['cbinote']),
      'paytype' => $rp->getMenu2('paytype', 
        $this->get_var('paytype',$rscb->fields['paytype']), false, false, 0, ''.$disabled),
        //$this->get_var('paytype',$rscb->fields['paytype']), false, false, 0, 'class="box" onChange="if (this.value==2) {MWJ_findObj(\'paytype1\').style.display=\'none\';MWJ_findObj(\'paytype2\').style.display=\'none\';MWJ_findObj(\'paytype3\').style.display=\'none\';MWJ_findObj(\'paytype4\').style.display=\'\';}else{MWJ_findObj(\'paytype1\').style.display=\'\';MWJ_findObj(\'paytype2\').style.display=\'\';MWJ_findObj(\'paytype3\').style.display=\'\';MWJ_findObj(\'paytype4\').style.display=\'none\';}" '.$disabled),
      'showt' => '',
      //'showt' => intval($this->get_var('paytype',$rscb->fields['paytype']))<=2 ? 'none':'',
      'bank_id' => $r2b->getMenu2('bank_id', $bank_id, false, false, 0, 'onChange="changeBank(frm1)" '.$disabled),
      'payment_hutang' => $r2->getMenu2('payment_hutang', 
        $this->get_var('payment_hutang',$arr_coaid[0]), false, false, 0, ''.$disabled),
      'vpayment_hutang_amount' => $this->get_var('payment_hutang_amount',$arr_debet[0]),
      'vpayment_hutang_note' => $this->get_var('payment_hutang_note',$arr_note[0]),
      
      'payment_coaid' => $r1->getMenu2('payment_coaid', 
        $this->get_var('payment_coaid',$arr_coaid[1]), false, false, 0, ''.$disabled),
      'vpayment_coaid_amount' => $this->get_var('payment_coaid_amount',$arr_credit[1]),
      'vpayment_coaid_note' => $this->get_var('payment_coaid_note',$arr_note[1]),

    ));

    // approval log
    $tpl->defineDynamicBlock('log');
    $sql  = "
      SELECT TO_CHAR(al.aldate, 'DD-Mon-YYYY') AS aldate,
			al.alnote, al.alstatus, p.name_real
			FROM approval_log al, person p
      WHERE al.alby=p.pid AND al.altype=19 AND ref_id={$cbiid} ";
    $rs = $base->dbQuery($sql);
    
    if ($rs->EOF) $tpl->assign('log', '');
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('log', array(
      'log_date'  => $rs->fields['aldate'],
      'log_note'  => $rs->fields['alnote'],
      'log_by'    => $rs->fields['name_real'],
      'log_app'   => $rs->fields['alstatus']==1 ? 'Approved' : 'Rejected'
      ));
      $tpl->parseConcatDynamic('log');
      $rs->moveNext();
    }/**/

    $sqg = "select a.gltid,a.glcode
      from v_gl_trans a, cashbank_inout b
      where a.gttid=3 and a.reff_id=b.cbiid
          and b.cbitype=2 and b.cbiid=".$cbiid;
  $rg = $base->dbQuery($sqg);
  if(!$rg->EOF)
  {     		
    $gl = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$rg->fields['gltid'].'&drid='.$cbiid.'&duedate='.$duedate_gitu.'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$rg->fields['glcode'].'</a>';
    $tpl->assign('VGL', $gl);
  } 
    else 
  {
    $tpl->assign('VGL', '');
  }
    
    $this->tpl = $tpl;
  }/*}}}*/

	function sub_input_payment ($base)/*{{{*/
  {
     //if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
    //$this->my_print_r($this->Q);
    //$this->my_print_r($this->P);
	  //$base->db->debug = true;
    $tpl = $base->_get_tpl('payment_edit.html');
    $cbistatus=$this->get_var('cbistatus',2); 
    $cbiid = $this->get_var('cbiid',0);
    $msg = $this->get_var('msg','f');
    $tid_tpo = $this->get_var('tid_tpo',0);
    $coid = $this->get_var('coid',0);
    $sjln =''; 	
    $reado = '';
    $disabled = '';
    $MYAMOUNT = '';
    $old_sql = "select distinct a.nama_supp||'-'||a.kode_supp as coconame,a.coid
      from mst_supplier a, gl_ap_ar b WHERE a.coid = b.coid -- and b.mytype IN (1,3,5)
      ORDER BY a.nama_supp||'-'||a.kode_supp
      ";
    $sql = "select distinct a.nama_supp||'-'||a.kode_supp as coconame,a.coid
      from mst_supplier a
      ORDER BY a.nama_supp||'-'||a.kode_supp
      ";

    $rs_coid = $base->dbQuery($sql);

    if ($coid==0)
      $coid = $rs_coid->fields['coid'];

		$list_bank_ap = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'list_bank_payment_ap'");

    $sql = "SELECT b.cocode||' '||b.coname,b.coid
      FROM gl_coa a
			join company0 b on a.coaid=b.reffid AND b.coid IN($list_bank_ap)
			WHERE b.is_bank=true";
			
    $r2b = $base->dbquery($sql);

    $list_coa_pot = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'list_coa_pot' ");
    $sql_coa_pot = "SELECT a.coacode||' '||a.coaname,a.coaid
      FROM gl_coa a
      WHERE a.coaid IN (".$list_coa_pot.")";
      
    $rs_coa_pot = $base->dbquery($sql_coa_pot);
    
    $paytype = $this->get_var('paytype',3);        

    if ($cbiid==0)
    {
      $bank_id = $this->get_var('bank_id',$r2b->fields['coid']);
      $cbidate = $this->get_var('cbidate',date('d-m-Y'));
    }
    else
    {

      $coa_potongan = $base->dbGetone("SELECT coaid FROM gl_transdetail WHERE gltid = $cbiid AND gttid = 28 AND gttid_type = 4");

      $sql = "SELECT other_text as paycode,other_id as paytype,coid,
        reff_id,format_id_date(trans_date) AS tgl, glstatus AS cbistatus,
        other_value AS pot, other_data AS pph, curr_rate, gcid
        , format_id_date(other_date) AS tgl_pay, other_code AS payket
        , recurring_note AS cbinote
          FROM gl_trans WHERE gltid=$cbiid";//TODO: FINISH IT
      $rs = $base->dbquery($sql);
      $bank_id = $rs->fields['reff_id'];
      $coid = $rs->fields['coid'];
      $cbidate = $this->get_var('cbidate',$rs->fields['tgl']);
      $cbistatus = $rs->fields['cbistatus'];      
      $paytype = $this->get_var('paytype',$rs->fields['paytype']);
      $payket = $this->get_var('payket',$rs->fields['payket']);
      $cbinote = $this->get_var('cbinote',$rs->fields['cbinote']);
      $paycode = $this->get_var('paycode',$rs->fields['paycode']);
      $paydate = $this->get_var('paydate',$rs->fields['tgl_pay']);
      //semua discount,ppn dalam rupiah, TODO: harusnya gimana?
      if ($rs->fields['curr_rate'] > 0)
      {
        $pph = $rs->fields['pph'];
        $pot = $rs->fields['pot'];
      }
      else
      {
        $pph = $rs->fields['pph'];
        $pot = $rs->fields['pot'];
      }
    }

    if (intval($bank_id)<1)
    {
      if ($cbiid==0)
        $bank_id = $r2b->fields['coid'];
    }

    $bank_id = intval($bank_id);
    $gcid = $base->dbGetOne("SELECT b.curid 
      FROM gl_coa a 
      left join company0 b on a.coaid=b.reffid 
      WHERE b.is_bank=true and b.coid={$bank_id}");    
    
    if ($gcid == '') $gcid=0;

    if ($coid!=0)
    {
      $selected_retur = array();
			
      if ($cbiid==0) //NEW
      {
        $sql_old = "select *,to_char(duedate,'DD-MM-YYYY') as duedate,
          format_apcode(b.ref_id,b.mydate,b.gaaid) AS apcode ,
          b.gcid AS gcid_invoice
          from gl_ap_ar b where coid=$coid and mytype IN (1,3,5) and mystatus=4 
          AND b.myamount-coalesce(b.total_payment,0) <> 0";
		    
        //QRY update by Rahmat 08-10-2020 supaya AddLess gak muncul tambahin kondisi jika gttid_type=30 FALSE - Adopsi BWCH Antasari
        $sql = "SELECT MAX(a.reff_date) AS duedate,
										MAX(CASE WHEN a.gttid=6 THEN a.other_code ELSE a.other_text END) AS ref_text,
										(CASE WHEN a.gttid<>6 THEN a.other_code ELSE a.reff_code END) AS apcode,COALESCE(a.gcid,0)  AS gcid
										,SUM(CASE WHEN a.gttid<>6 THEN (a.debet-a.credit) ELSE 0 END) AS total_payment
										,SUM(CASE WHEN a.gttid<>6 THEN (a.debet_curr-a.credit_curr) ELSE 0 END) AS total_payment_curr
										,SUM(CASE WHEN a.gttid=6 THEN (a.credit-a.debet) ELSE 0 END) AS myamount
										,SUM(CASE WHEN a.gttid=6 THEN (a.credit_curr-a.debet_curr) ELSE 0 END) AS myamount_curr
										,SUM(a.credit-a.debet) AS sisa,
										MAX(CASE WHEN a.gttid=6 THEN a.gltid ELSE 0 END) AS gaaid,
										--MAX(CASE WHEN a.gttid=6 THEN a.no_tukar_faktur ELSE '' END) no_tukar_faktur
										MAX(CASE WHEN a.gttid=6 THEN a.no_invoice ELSE '' END) no_tukar_faktur
								FROM (
									SELECT a.other_text as no_tukar_faktur,a.*,c.*,bb.no_invoice
									FROM gl_trans aa
									JOIN gl_transdetail a ON (a.gltid=aa.gltid)
										LEFT JOIN
                        (SELECT a.gaaid, b.no_invoice, b.hiid
                        FROM gl_ap_ar a, header_invoice b
                        WHERE a.id_group = b.hiid AND a.mytype = 2) bb ON aa.other_data2 = bb.hiid
										LEFT JOIN (
												select hdr.no_invoice,gaa.gaaid
												from header_invoice hdr, gl_ap_ar gaa
												where hdr.hiid=gaa.id_group and gaa.mytype=2 and hdr.coid=$coid
										) b ON (a.subid=b.gaaid),
										mst_supplier c 
									WHERE  a.gttid IN (6,28) AND a.coid=$coid AND 
											(CASE WHEN a.gttid=6 THEN aa.is_posted='t' ELSE true END) AND c.coid=$coid AND c.coaid_ap=a.coaid
                      AND (CASE WHEN a.gttid = 28 AND a.gttid_type=30 THEN FALSE ELSE TRUE END) -- 30 for AddLess Rahmat 08-10-2020 - Adopsi BWCH Antasari        
								) a
								GROUP BY (CASE WHEN a.gttid<>6 THEN a.other_code ELSE a.reff_code END), COALESCE(a.gcid,0) --, a.reff_date
								HAVING (CASE WHEN COALESCE(a.gcid,0)>0 THEN SUM(a.credit-a.debet) ELSE SUM(a.credit-a.debet) END) <> 0
								ORDER BY duedate
								";
					
				// $this->myprint_r("SQL 1 :<br>".$sql);
				
        //cari coaid return inventory
        $sqltmp = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
        $coaid_retur = intval($base->dbGetOne($sqltmp));

        //============CHECK ADA RETUR NGGA?
        $sql_retur = "SELECT (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS jml, a.kode_brg,
          SUM(vol*c.isikecil) AS qty 
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$coid}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
        GROUP BY (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END)
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        HAVING SUM(debet-credit) <> 0
          ";
        
        $sql_retur = "SELECT a.gltdid AS retid --, gltdid, a.reff_id
						,(CASE WHEN gttid_type=20 THEN '' ELSE a.other_code END) as no_faktur
						/*,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END)*/
						,format_id_date(CASE WHEN a.gttid_type=20 THEN a.other_date ELSE a.trans_date END) AS tgl
						,b.nama_brg, b.kode_satuan
						,SUM(debet-credit) AS jml, a.kode_brg
						,SUM(vol*c.isikecil) AS qty,gttid_type,jml_retur,a.reff_code
						--(SELECT (x.debet-x.credit) from gl_transdetail x where x.reff_id=a.gltdid) as jml_retur
					FROM gl_transdetail a
						LEFT JOIN (SELECT SUM(debet-credit) as jml_retur, reff_id FROM gl_transdetail WHERE gttid_type=20 group by reff_id) x on (x.reff_id=a.gltdid)
						, mst_barang b, barang_satuan c
					WHERE reff_date IS NULL
						AND coaid=$coaid_retur AND coid={$coid}
						AND a.kode_brg=b.kode_brg 
						AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
					GROUP BY retid
						/*,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END)*/
						,format_id_date(CASE WHEN a.gttid_type=20 THEN a.other_date ELSE a.trans_date END)
						,b.nama_brg,b.kode_satuan,a.kode_brg
						,no_faktur,jml_retur --, gltdid, a.reff_id
						,gttid_type,a.reff_code
					HAVING SUM(debet-credit) <> 0 AND coalesce(gttid_type,-1)<>20";

      }
      else
      {
        $sql = "SELECT aa.*,c.* 
								FROM (SELECT DISTINCT c.reff_id,other_code as apcode FROM gl_transdetail c where c.gttid=28 and c.gltid=$cbiid and c.gttid_type=1) c ,
										(       
											select 
												SUM(CASE WHEN c.gttid=28 AND c.gltid=$cbiid THEN (debet-credit) ELSE 0 END) AS debet
												,SUM(CASE WHEN c.gttid=28 AND c.gltid=$cbiid THEN 
														((CASE WHEN debet_curr=0 THEN debet ELSE debet_curr END)-(CASE WHEN credit_curr=0 THEN credit ELSE credit_curr END)) ELSE 0 END) AS debet_curr  
												,MAX(CASE WHEN c.gttid=6 THEN c.reff_date END) AS duedate
												,MAX(CASE WHEN c.gttid=6 THEN c.other_code END) AS ref_text
												,(SUM(CASE WHEN c.gttid=28  AND c.gltid<>$cbiid THEN (debet-credit) ELSE 0 END)) AS total_payment
												,(SUM(CASE WHEN c.gttid=28  AND c.gltid<>$cbiid THEN 
														((CASE WHEN debet_curr=0 THEN debet ELSE debet_curr END)-(CASE WHEN credit_curr=0 THEN credit ELSE credit_curr END)) ELSE 0 END)) AS total_payment_curr
												,SUM(CASE WHEN c.gttid=6 THEN (credit-debet) ELSE 0 END) AS myamount
												,SUM(CASE WHEN c.gttid=6 THEN (credit_curr-debet_curr) ELSE 0 END) AS myamount_curr
												,c.coaid                          
												,c.gcid AS gcid_payment,c.gcid AS gcid_invoice,c.gcid
												,(CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END) AS gaaid
												--,MAX(CASE WHEN c.gttid=6 THEN b.no_tukar_faktur ELSE '' END) AS no_tukar_faktur
												,MAX(CASE WHEN c.gttid=6 THEN bb.no_invoice ELSE '' END) AS no_tukar_faktur
											from gl_transdetail c
											JOIN gl_trans a ON (c.gltid = a.gltid)
												LEFT JOIN
		 									  (SELECT a.gaaid, b.no_invoice, b.hiid
												FROM gl_ap_ar a, header_invoice b
												WHERE a.id_group = b.hiid AND a.mytype = 2) bb ON a.other_data2 = bb.hiid
											where c.gttid IN (6,28)
												AND (CASE WHEN c.gttid=6 THEN c.gttid_type=6 ELSE c.gttid_type=1 END)
												AND ((c.gttid=6 AND c.gltid IN (SELECT x.reff_id FROM gl_transdetail x WHERE x.gttid=28 AND x.gltid=$cbiid AND x.gttid_type=1))
													OR (c.gttid=28 AND c.reff_id IN (SELECT x.reff_id FROM gl_transdetail x WHERE x.gttid=28 AND x.gltid=$cbiid AND x.gttid_type=1)))
											GROUP BY (CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END),c.gcid,c.coaid
										) aa
										WHERE c.reff_id=aa.gaaid
										ORDER BY aa.duedate ASC";
				
				// $this->myprint_r("SQL 2 :<br>".$sql);

        //cari coaid return inventory
        $sqltmp = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
        $coaid_retur = intval($base->dbGetOne($sqltmp));

        //============CHECK ADA RETUR NGGA?
        /*
        $sql_retur = "SELECT (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          --format_id_date(a.trans_date) AS tgl,
          b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS jml, a.kode_brg,
          SUM(vol*c.isikecil) AS qty 
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$coid}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
        GROUP BY (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END)
        --,format_id_date(a.trans_date)
        ,b.nama_brg,b.kode_satuan,a.kode_brg
        HAVING SUM(debet-credit) <> 0
          ";
        */
        //cari retur yg sudah dipilih
        $sql_retur = "SELECT reff_id AS retid,
          format_id_date(other_date) AS tgl,b.nama_brg,b.kode_satuan,
                    (debet-credit) AS jml, a.kode_brg,
                              (-1 * vol*c.isikecil) AS qty 
          FROM gl_transdetail a, mst_barang b, barang_satuan c
          WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$coid}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
          AND a.gltid=$cbiid
          ";

        //cari retur yg sudah dipilih
        $sql_selected = "SELECT reff_id,ABS(debet-credit) AS jml FROM gl_transdetail 
          WHERE coaid=$coaid_retur AND coid=$coid AND gltid=$cbiid";
        $rs_ret = $base->dbquery($sql_selected);
				//var_dump($sql_selected);
        $total_retur = 0;
        while (!$rs_ret->EOF)
        {
          $total_retur += $rs_ret->fields['jml'];
          $selected_retur[$rs_ret->fields['reff_id']] = 'yes';
          $rs_ret->moveNext();
        }



      }
      $rs_inv = $base->dbQuery($sql);

      $tpl->defineDynamicBlock(array('retur'));
      $rs_ret = $base->dbquery($sql_retur);
      if ($rs_ret->EOF)
      {
        $tpl->Assign('show_retur','none');
        $tpl->Assign('retur','');
      }
      else
      {
        $tpl->Assign('show_retur','');
      }
      //list retur untuk di settle
      while (!$rs_ret->EOF)
      {
        if ($cbiid <> 0)
        {
          $reado ='disabled';
        }
        else
        {
          $reado ='';
        }
        if ($selected_retur[$rs_ret->fields['retid']] == 'yes')
        {
          $sel = 'checked';
        }
        else
        {
          $sel = '';
        }
        $tpl->assignDynamic('retur',array(
          'tgl' => $rs_ret->fields['tgl'],
          'item' => $rs_ret->fields['nama_brg'],
          'sat' => $rs_ret->fields['kode_satuan'],
          'qty'  => $rs_ret->fields['qty'],
          'amount' => $this->format_money($base, $rs_ret->fields['jml']),
          'faktur'  => $rs_ret->fields['no_faktur'],
          'STYLE'   => ($rs_ret->fields['jml_retur'] == '') ? "" : 'style="color: red; font-style: italic;"',
          'cb' => ($rs_ret->fields['jml_retur'] != '') ? "" : "<input type='checkbox' name='retid[{$rs_ret->fields['retid']}]' value='{$rs_ret->fields['jml']}' $sel $reado>",
          'VKODERETUR'  => $rs_ret->fields['reff_code']
          ));
        $tpl->parseConcatDynamic('retur');
        $rs_ret->moveNext();
      }


      //echo "TESTAH: $sql<br>";
      
      $tpl->defineDynamicBlock('list_ap');
      if ($rs_inv->EOF)
        $tpl->assign('list_ap','');
      $totmyamount = 0;
      $totpay = 0;
      $pay = $this->get_var('pay',0);
			$pay2 = $this->get_var('pay2',0);
      
      $sql = "select a.isocode||'-'|| a.description from gl_currency a where gcid=".$gcid;
      $gccom = $base->dbGetOne($sql);

      $currency_not_found = array();
      $curr_rate_bank = $this->get_currency_rate($base,$gcid,$cbidate);
      $list_curr_rate = array();
      $list_gcid_array = array();
      while (!$rs_inv->EOF)
      {			
        //$this->myprint_r($rs_inv->fields);
        //echo "TESTAH: {$rs_inv->fields['gcid_payment']} : {$rs_inv->fields['gcid_invoice']}<br>\r\n";
        if ($list_gcid_array[$rs_inv->fields['gcid']] == '')
        {
          $gcid_ori= $base->dbGetOne("select a.isocode||'-'|| a.description 
            from gl_currency a where gcid=".$rs_inv->fields['gcid']);
          $list_gcid_array[$rs_inv->fields['gcid']] = $gcid_ori;
        }
        else
        {
          $gcid_ori= $list_gcid_array[$rs_inv->fields['gcid']];
        }
        
        $my_curr_rate = 1;

        //just in case
        if (intval($gcid)==0) $gcid = 1;
        if (intval($rs_inv->fields['gcid'])==0) $rs_inv->fields['gcid'] = 1;


	      //if ($cbiid==0)//add
        {
          //check bila tanggal pembayaran blm ada currency yg sesuai ...
          if ($list_curr_rate[$rs_inv->fields['gcid']] == '')
          {
            $my_curr_rate = $this->get_currency_rate($base,$rs_inv->fields['gcid'],$cbidate);
            $list_curr_rate[$rs_inv->fields['gcid']] = $my_curr_rate;
          }
          else
          {
            $my_curr_rate = $list_curr_rate[$rs_inv->fields['gcid']];
          }
          //if ($my_curr_rate == 1 && $rs_inv->fields['gcid']<>1)
          if ($my_curr_rate == '' && $rs_inv->fields['gcid']<>$gcid)
          {
            $currency_not_found[$gcid_ori]=true;
          }
          if ($rs_inv->fields['gcid']<>1 && $gcid<>1 && $rs_inv->fields['gcid']<>$gcid)
          {
            htmldie("Not supported yet.Perbedaan currency hanya bila salah satu adalah rupiah");
          }
        }
        //$base->db->debug = false;
			
        //dipindahin ke luar loop
        //$curr_rate_bank = $this->get_currency_rate($base,$gcid,$cbidate);
        if ($curr_rate_bank == 0) $curr_rate_bank = 1;
        $curr_rate_ori = $my_curr_rate / $curr_rate_bank;
        
				$mypay2  = (is_array($pay2)?round($pay2[$rs_inv->fields['gaaid']]):($cbiid==0? 0:round($rs_inv->fields['debet'])));
				$mypays2  = (is_array($pay2)?round($pay2[$rs_inv->fields['gaaid']],2):($cbiid==0? 0:round($rs_inv->fields['debet'],2)));
        if ($rs_inv->fields['gcid_payment']==$rs_inv->fields['gcid_invoice'] && $rs_inv->fields['gcid_invoice']<>0)
        {
          $mypay2 = (is_array($pay)?round($pay[$rs_inv->fields['gaaid']]):($cbiid==0? 0:round($rs_inv->fields['debet_curr'])) );
					$mypays2  = (is_array($pay2)?round($pay2[$rs_inv->fields['gaaid']],2):($cbiid==0? 0:round($rs_inv->fields['debet'],2)));
        }
			// start : by kel
			$duedate_gitu = $rs_inv->fields['duedate'];

        //pau: supaya kalau >1 ngga terlalu banyak koma dibelanga titik
        if ($curr_rate_ori >= 1)
        {
          $myround = 2;
        }
        else
        {
          $myround = 5;
        }


        if ($curr_rate_ori == 0) $curr_rate_ori = 1;
        //bila myamount_curr=0 pake myamount
        if ($curr_rate_ori == 1 && $rs_inv->fields['myamount_curr']==0 && $rs_inv->fields['myamount']<>0)
        {
          $rs_inv->fields['myamount_curr'] = $rs_inv->fields['myamount'];
        }
        if ($curr_rate_ori == 1 && $rs_inv->fields['total_payment_curr']==0 && $rs_inv->fields['total_payment']<>0)
        {
          $rs_inv->fields['total_payment_curr']=$rs_inv->fields['total_payment'];
        }
				
				$tgl_bayar = strtotime($cbidate);
				$tgl_tempo = strtotime($rs_inv->fields['duedate']);
				if ($tgl_bayar >= $tgl_tempo) {
					$duedate_cls = "pink";
				} else {
					$duedate_cls = "";
				}
//echo  $mypays2;
        //LIST A/P
				$tpl->assignDynamic('list_ap', array(
					'id_inv'  => $rs_inv->fields['gaaid'],
					'invcode'  => $rs_inv->fields['apcode'],
					'gcid_ori'  => $gcid_ori,
					'curr_rate_gc'  => $this->format_money($base,round($curr_rate_ori,$myround), false,$myround).'<input type="hidden" name="curr['.$rs_inv->fields['gaaid'].']" id="curr" value="'.round($curr_rate_ori,$myround).'" >' ,
							
					'supplinv'  => $rs_inv->fields['ref_text'],
					'vno_tagihan'  => $rs_inv->fields['no_tukar_faktur'],
					'ket'  => $rs_inv->fields['mynote'],
					'due_date'  => $rs_inv->fields['duedate'],
					'myamount'  => $this->format_money($base,$rs_inv->fields['myamount_curr'], false, 2),
							
					'sisa'  => $this->format_money($base,($rs_inv->fields['myamount_curr']-$rs_inv->fields['total_payment_curr']) * $curr_rate_ori),
					'sisa2'  => round($rs_inv->fields['myamount_curr']-$rs_inv->fields['total_payment_curr']),
					'sisa3'  => round($rs_inv->fields['myamount_curr']-$rs_inv->fields['total_payment_curr'],2),
					'pay'    => (is_array($pay)?round($pay[$rs_inv->fields['gaaid']]):($cbiid==0? 0:round($rs_inv->fields['debet_curr'])) ),
					'pays'    => (is_array($pay)?$pay[$rs_inv->fields['gaaid']]:($cbiid==0? 0:$rs_inv->fields['debet_curr']) ),
					'pay2'  => $mypay2,
					'pays2'  => $mypays2,
					'DUEDATE_CLS'	=> $duedate_cls,
				));
        $tpl->parseConcatDynamic('list_ap');

        $totmyamount += $rs_inv->fields['myamount_curr'] * $curr_rate_ori;
        $totpay += (is_array($pay)?$pay[$rs_inv->fields['gaaid']]:($cbiid==0? 0:$rs_inv->fields['debet_curr']) );
        $rs_inv->moveNext();
      }
      if (count($currency_not_found)>0)
      {
        foreach ($currency_not_found as $k=>$v) $curr .= "$k ";
        echo "<Script>alert('WARNING: Currency rate untuk $curr blm di buat pada ($cbidate)')</script>";
      }
      $tpl->assign('totmyamount',$totmyamount);
      $tpl->assign('totpay',$totpay); // total A/P actually
      //total payment
      $total_payment = $totpay - $this->get_var('pot',$pot) - $this->get_var('pph',$pph) - $total_retur;
    }


    /********* BEGIN : ADDLESS by Rahmat 08-10-2020 - Adopsi BWCH Antasari *********/
    $head_coa_al = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='head_coaid_addless_ap_purchasing'");
		$coaid_al_harcode_config = $base->kcfg['coaid_al_ap_payment'] ?: 0;
    if($head_coa_al=='') $head_coa_al='4';
    //COA
    $sql = "SELECT  coacode||' '||coaname AS coaname,coaid
        FROM  gl_coa
        WHERE (substr(coacode,1,1)::INTEGER IN ({$head_coa_al})) AND allow_post='t' OR coaid IN ($coaid_al_harcode_config)
	AND is_valid IS TRUE AND is_del IS NOT TRUE
        ORDER BY coacode";
    $rs_coa_al = $base->dbQuery($sql); 

    // Debt - credit
    $paydb[-1] = $paydb[-2] = $paydb[-3] = $paydb[-4] = $paydb[-5] = $tot_paydb = 0;
    $paycr[-1] = $paycr[-2] = $paycr[-3] = $paycr[-4] = $paycr[-5] = $tot_paycr = 0;

    $sql = "SELECT a.gltdid,a.reff_id,a.coaid,a.other_text,a.debet,a.credit 
            FROM gl_transdetail a WHERE a.gttid=28 AND a.gttid_type=30 AND a.gltid={$cbiid}";
    $rs_al = $base->dbQuery($sql);

    while(!$rs_al->EOF){
      
      $paydb[$rs_al->fields['reff_id']]    = intval($rs_al->fields['debet']);
      $paycr[$rs_al->fields['reff_id']]    = intval($rs_al->fields['credit']);
      $alket[$rs_al->fields['reff_id']]    = $rs_al->fields['other_text'];
      $coaid_al[$rs_al->fields['reff_id']] = intval($rs_al->fields['coaid']);

      $tot_paydb += intval($rs_al->fields['debet']);
      $tot_paycr += intval($rs_al->fields['credit']);

      $rs_al->moveNext();
    }

    $cb_coa_al_1 = $rs_coa_al->getMenu2('coaid_al[-1]', $coaid_al[-1], false, false, 0, 'class="box" style="font-size:9px; width:250px;" '); $rs_coa_al->moveFirst();
    $cb_coa_al_2 = $rs_coa_al->getMenu2('coaid_al[-2]', $coaid_al[-2], false, false, 0, 'class="box" style="font-size:9px; width:250px;" '); $rs_coa_al->moveFirst();
    $cb_coa_al_3 = $rs_coa_al->getMenu2('coaid_al[-3]', $coaid_al[-3], false, false, 0, 'class="box" style="font-size:9px; width:250px;" '); $rs_coa_al->moveFirst();
    $cb_coa_al_4 = $rs_coa_al->getMenu2('coaid_al[-4]', $coaid_al[-4], false, false, 0, 'class="box" style="font-size:9px; width:250px;" '); $rs_coa_al->moveFirst();
    $cb_coa_al_5 = $rs_coa_al->getMenu2('coaid_al[-5]', $coaid_al[-5], false, false, 0, 'class="box" style="font-size:9px; width:250px;" '); $rs_coa_al->moveFirst();

    $tpl->assign(array(

      'COA-1'   => $cb_coa_al_1,
      'COA-2'   => $cb_coa_al_2,
      'COA-3'   => $cb_coa_al_3,
      'COA-4'   => $cb_coa_al_4,
      'COA-5'   => $cb_coa_al_5,


      'paydb-1' => $this->format_money($base,$paydb[-1]),
      'paydb-2' => $this->format_money($base,$paydb[-2]),
      'paydb-3' => $this->format_money($base,$paydb[-3]),
      'paydb-4' => $this->format_money($base,$paydb[-4]),
      'paydb-5' => $this->format_money($base,$paydb[-5]),
    
      'paycr-1' => $this->format_money($base,$paycr[-1]),
      'paycr-2' => $this->format_money($base,$paycr[-2]),
      'paycr-3' => $this->format_money($base,$paycr[-3]),
      'paycr-4' => $this->format_money($base,$paycr[-4]),
      'paycr-5' => $this->format_money($base,$paycr[-5]),

      'ket-1'   => $alket[-1],
      'ket-2'   => $alket[-2],
      'ket-3'   => $alket[-3],
      'ket-4'   => $alket[-4],
      'ket-5'   => $alket[-5],

      'totpaydb'      => $this->format_money($base,$tot_paydb),
      'totpaycr'      => $this->format_money($base,$tot_paycr),
    ));

    $total_payment = $total_payment + $tot_paydb - $tot_paycr;
    /********* END : ADDLESS by Rahmat 08-10-2020 - Adopsi BWCH Antasari *********/

    //echo "IN: totpay=$totpay <br>";
    $tpl->Assign('total_payment', $this->format_money($base,$total_payment));
    
    $status = "<img src='images/mark".$cbistatus.".gif' width='16' height='16' align='left'>&nbsp;&nbsp;";
    if ($cbistatus==2)
    {
      $status =$status."Not Processed";
      
      if ($cbiid!=0)
      {
        $reado ='readonly';
        $disabled = 'disabled';
        $tpl->defineDynamicBlock('showhide_save');
        $tpl->Assign('showhide_save','');
      }
      else
      {
        $tpl->defineDynamicBlock('approval_form');
        $tpl->Assign('approval_form','');
      }
    }
    else if ($cbistatus==1)
    {
      $status =$status."Rejected";
      $tpl->defineDynamicBlock('approval_form');
      $tpl->Assign('approval_form','');		
    }
    else if ($cbistatus==3)
    {
      $status =$status."Tobe Approved by Manajer";
      $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      $reado ='readonly';
      $disabled = 'disabled';		
    }
    else if ($cbistatus==4)
    {
      $status =$status."Tobe Approved by VP/PresDir";
      $tpl->defineDynamicBlock('approval_form');
      $tpl->Assign('approval_form','');
      $tpl->defineDynamicBlock('showhide_saveonly');
      $tpl->Assign('showhide_saveonly','');
      $reado ='readonly';
      $disabled = 'disabled';
    }
	
    if ($cbiid!=0)
    {
      $disabled1="disabled";           
    }

    //echo "INI: $reado :: $cbistatus :: $cbiid<br>";

    $coid = intval($coid);

    //if (($bank_id)&&($paytype==2))
    if ($bank_id)
    {
      $tot = 0;
      
      $tpl->assign('giro_form','');
      $tpl->defineDynamicBlock(array('giro_list'));      
      $addsql = '';
      if ($reado=='readonly') $addsql = " AND cbiid=$cbiid";//jgn tampilkan giro selain yg dipilih
      $sql = "select * from gl_giro a where a.bank_coid=$bank_id and (a.giro_status=2 or cbiid=$cbiid) $addsql AND supplier_coid=$coid order by glgid";
      $rs  = $base->dbQuery($sql);
      if ($rs->EOF)
        $tpl->assign('giro_list','');
      
      $giro = $this->get_var('giro',array());
      
      while(!$rs->EOF)
      {
        if ($giro[$rs->fields['glgid']]==$rs->fields['giro_value'])
          $checked = 'checked';
        else
          $checked = '';

        if(count($giro)==0)
        {
          $checked = ($rs->fields['cbiid']?'checked':'');
        }         

        if ($reado=='readonly')
          $checked .= " disabled";

        $tpl->assignDynamic('giro_list', array(
          'glgid'       => $rs->fields['glgid'],
          'giro_code'   => $rs->fields['giro_code'],
          'value'       => $rs->fields['giro_value'],        
          'giro_value'  => $this->format_money($base,$rs->fields['giro_value']),
          'check'       => $checked,
        ));
                
        $tot += ($checked=="")?0:$rs->fields['giro_value'];
        $tpl->parseConcatDynamic('giro_list');
        $rs->moveNext();
      }
      $tpl->assign('TOTAL',$this->format_money($base,$tot));      
      if ($paytype!=2)
      {
        $tpl->assign('giro_form','display:none');        
      }
    }
    else      
      $tpl->assign('giro_form','display:none');        

    //hide
    $tpl->assign('giro_form','display:none');        

    $gcid = intval($gcid);

    $sql = "SELECT 'Cash / Tunai', 1 as payment_type UNION 
            SELECT 'Transfer', 3  as payment_type UNION
            SELECT 'Cek / Giro', 2 as payment_type 
            ORDER BY payment_type ASC";
    $rp = $base->dbQuery($sql);
    
    $sql = "SELECT coacode||' '||coaname,coaid  
      FROM gl_coa 
      WHERE default_account='V_LIABILITY_ACCT' AND is_valid='t'";
    $r1 = $base->dbquery($sql);
    $sql = "SELECT coacode||' '||coaname,coaid  
      FROM gl_coa 
      WHERE substring(coacode,1,1) IN ('4','5','6') AND is_valid='t' AND allow_post='t'
      ORDER BY coacode";
    $rpot = $base->dbquery($sql);

    $tpl->Assign(array(
      'tgl_now' => date('d-m-Y'),
      'MOD' => 'payment',
      'SID' => MYSID,
      'gcid' => $gccom,
		  'reado' => $reado,		  
		  'MSG' => ($this->pesan=='')?'':$this->pesan,//'<br><font color=red></font>',   
		  'coid' => $rs_coid->getMenu2('coid', $coid, false, false, 0, 'id="coid" onChange="changeCompany(frm1)" '.$disabled1),
		  'ref_id' => $gaaid,
		  'tid_tpo' => $tid_tpo,
		  'sjln' => $sjln,
		  'MYAMOUNT' => $MYAMOUNT,
      'bank_pbf'  => ($coid != '') ? $base->dbGetone("SELECT bank_pbf from mst_supplier where coid = '".$coid."'"): '',
      'rek_pbf'  => ($coid != '') ? $base->dbGetone("SELECT rek_pbf from mst_supplier where coid = '".$coid."'"): '',
		  //'COA_POT' => $rpot->getMenu2('coaid_pot',$this->get_var('coaid_pot',$base->dbGetOne("select coaid from gl_coa where default_account='MY_INCOME_PAYMENT'")),false),
		  'COA_POT' => '',
		  
		  'cbiid' => $cbiid,
		  'cbistatus' => $this->get_var('cbistatus',$cbistatus),
		  'cbidate' => $cbidate,
		  'paycode' => $this->get_var('paycode',$paycode),
		  'pph' => $this->get_var('pph',$pph),
		  'pot' => $this->get_var('pot',$pot),
		  'paydate' => $this->get_var('paydate',($cbiid!=0)? $paydate:date('d-m-Y')),
		  'payket' => $this->get_var('payket',$payket),
		  'cbinote' => $this->get_var('cbinote',$cbinote),
      'paytype' => $rp->getMenu2('paytype', 
        $this->get_var('paytype',$paytype), false, false, 0, ''.$disabled),
      'showt' => '',
      'bank_id' => $r2b->getMenu2('bank_id', $bank_id, false, false, 0, 'onChange="changeBank(frm1)" '.$disabled),
      'CB_COAPOT' => $rs_coa_pot->getMenu2('coa_potongan', $coa_potongan, true, false, 0, ''.$disabled),
      //'payment_hutang' => $r2->getMenu2('payment_hutang', 
        //$this->get_var('payment_hutang',$arr_coaid[0]), false, false, 0, 'class="box"'.$disabled),
      'vpayment_hutang_amount' => $this->get_var('payment_hutang_amount',$arr_debet[0]),
      'vpayment_hutang_note' => $this->get_var('payment_hutang_note',$arr_note[0]),
      
      'payment_coaid' => $r1->getMenu2('payment_coaid', 
        $this->get_var('payment_coaid',$arr_coaid[1]), false, false, 0, ''.$disabled),
      'vpayment_coaid_amount' => $this->get_var('payment_coaid_amount',$arr_credit[1]),
      'vpayment_coaid_note' => $this->get_var('payment_coaid_note',$arr_note[1]),

    ));

    // approval log
    $tpl->defineDynamicBlock('log');
    $sql  = "
      SELECT TO_CHAR(al.aldate, 'DD-Mon-YYYY') AS aldate,
			al.alnote, al.alstatus, p.name_real
			FROM approval_log al, person p
      WHERE al.alby=p.pid AND al.altype=19 AND ref_id={$cbiid} ";
    $rs = $base->dbQuery($sql);
    
    if ($rs->EOF) $tpl->assign('log', '');
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('log', array(
      'log_date'  => $rs->fields['aldate'],
      'log_note'  => $rs->fields['alnote'],
      'log_by'    => $rs->fields['name_real'],
      'log_app'   => $rs->fields['alstatus']==1 ? 'Approved' : 'Rejected'
      ));
      $tpl->parseConcatDynamic('log');
      $rs->moveNext();
    }/**/

    /**
      $sqg = "select a.gltid,a.glcode
        from v_gl_trans a, cashbank_inout b
        where a.gttid=3 and a.reff_id=b.cbiid
            and b.cbitype=2 and b.cbiid=".$cbiid;
    $rg = $base->dbQuery($sqg);
    if(!$rg->EOF)
    **/
    if ($cbiid <> 0)
    { 
	  $rs_gl = $base->dbQuery("SELECT gcode, reff_code FROM gl_trans WHERE gltid={$cbiid}");
	  $gcode = $rs_gl->fields['gcode'];
	  $apcode = $rs_gl->fields['reff_code'];
      $gl = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$cbiid.'&drid='.$cbiid.'&duedate='.$duedate_gitu.'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$gcode.'</a> A/P Payment#'.$apcode;//$cbiid
      $tpl->assign('VGL', $gl);
    } 
      else 
    {
      $tpl->assign('VGL', '');
    }
    
    $this->tpl = $tpl;
  }/*}}}*/


  function sub_input_payment_OLD_6032012 ($base)/*{{{*/
  {
    #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    //$this->my_print_r($this->Q);
    //$this->my_print_r($this->P);
    $tpl = $base->_get_tpl('payment_edit.html');
    $cbistatus=$this->get_var('cbistatus',2); 
    $cbiid = $this->get_var('cbiid',0);
    $msg = $this->get_var('msg','f');
    $tid_tpo = $this->get_var('tid_tpo',0);
    $coid = $this->get_var('coid',0);
    $sjln =''; 	
    $reado = '';
    $disabled = '';
    $MYAMOUNT = '';
    $old_sql = "select distinct a.nama_supp||'-'||a.kode_supp as coconame,a.coid
      from mst_supplier a, gl_ap_ar b WHERE a.coid = b.coid -- and b.mytype IN (1,3,5)
      ORDER BY a.nama_supp||'-'||a.kode_supp
      ";
    $sql = "select distinct a.nama_supp||'-'||a.kode_supp as coconame,a.coid
      from mst_supplier a
      ORDER BY a.nama_supp||'-'||a.kode_supp
      ";

    $rs_coid = $base->dbQuery($sql);

    if ($coid==0)
      $coid = $rs_coid->fields['coid'];

    $sql = "SELECT b.cocode||' '||b.coname,b.coid
      FROM gl_coa a
			join company0 b on a.coaid=b.reffid
			WHERE b.is_bank=true";
			
    $r2b = $base->dbquery($sql);
    
    $paytype = $this->get_var('paytype',2);        

    if ($cbiid==0)
    {
      $bank_id = $this->get_var('bank_id',$r2b->fields['coid']);
      $cbidate = $this->get_var('cbidate',date('d-m-Y'));
    }
    else
    {
      $sql = "SELECT other_text as paycode,other_id as paytype,coid,
        reff_id,format_id_date(trans_date) AS tgl, glstatus AS cbistatus,
        other_value AS pot, other_data AS pph, curr_rate, gcid
        , format_id_date(other_date) AS tgl_pay, other_code AS payket
        , recurring_note AS cbinote
          FROM gl_trans WHERE gltid=$cbiid";//TODO: FINISH IT
      $rs = $base->dbquery($sql);
      $bank_id = $rs->fields['reff_id'];
      $coid = $rs->fields['coid'];
      $cbidate = $this->get_var('cbidate',$rs->fields['tgl']);
      $cbistatus = $rs->fields['cbistatus'];      
      $paytype = $this->get_var('paytype',$rs->fields['paytype']);
      $payket = $this->get_var('payket',$rs->fields['payket']);
      $cbinote = $this->get_var('cbinote',$rs->fields['cbinote']);
      $paycode = $this->get_var('paycode',$rs->fields['paycode']);
      $paydate = $this->get_var('paydate',$rs->fields['tgl_pay']);
      //semua discount,ppn dalam rupiah, TODO: harusnya gimana?
      if ($rs->fields['curr_rate'] > 0)
      {
        $pph = $rs->fields['pph'];
        $pot = $rs->fields['pot'];
      }
      else
      {
        $pph = $rs->fields['pph'];
        $pot = $rs->fields['pot'];
      }
    }

    if (intval($bank_id)<1)
    {
      if ($cbiid==0)
        $bank_id = $r2b->fields['coid'];
    }

    $bank_id = intval($bank_id);
    $gcid = $base->dbGetOne("SELECT b.curid 
      FROM gl_coa a 
      left join company0 b on a.coaid=b.reffid 
      WHERE b.is_bank=true and b.coid={$bank_id}");    
    
    if ($gcid == '') $gcid=0;

    if ($coid!=0)
    {
      $selected_retur = array();
      if ($cbiid==0) 
      {
        $sql_old = "select *,to_char(duedate,'DD-MM-YYYY') as duedate,
          format_apcode(b.ref_id,b.mydate,b.gaaid) AS apcode ,
          b.gcid AS gcid_invoice
          from gl_ap_ar b where coid=$coid and mytype IN (1,3,5) and mystatus=4 
          AND b.myamount-coalesce(b.total_payment,0) <> 0";
        $sql = "SELECT MAX(a.reff_date) AS duedate,
          MAX(CASE WHEN a.gttid=6 THEN a.other_code ELSE a.other_text END) AS ref_text,
          (CASE WHEN a.gttid<>6 THEN a.other_code ELSE a.reff_code END) AS apcode,COALESCE(a.gcid,0)  AS gcid
          ,SUM(CASE WHEN a.gttid<>6 THEN (a.debet-a.credit) ELSE 0 END) AS total_payment
          ,SUM(CASE WHEN a.gttid<>6 THEN (a.debet_curr-a.credit_curr) ELSE 0 END) AS total_payment_curr
          ,SUM(CASE WHEN a.gttid=6 THEN (a.credit-a.debet) ELSE 0 END) AS myamount
          ,SUM(CASE WHEN a.gttid=6 THEN (a.credit_curr-a.debet_curr) ELSE 0 END) AS myamount_curr
          ,SUM(a.credit-a.debet) AS sisa,
          MAX(CASE WHEN a.gttid=6 THEN a.gltid ELSE 0 END) AS gaaid
          FROM (SELECT a.*,c.* FROM gl_trans aa, gl_transdetail a ,mst_supplier c 
          WHERE a.gltid=aa.gltid AND a.gttid IN (6,28) AND a.coid=$coid AND (CASE WHEN a.gttid=6 THEN aa.is_posted='t' ELSE true END) AND c.coid=$coid AND c.coaid_ap=a.coaid          
          ) a
          GROUP BY (CASE WHEN a.gttid<>6 THEN a.other_code ELSE a.reff_code END), COALESCE(a.gcid,0) --, a.reff_date
          HAVING SUM(a.credit-a.debet) <> 0
          ";

        //cari coaid return inventory
        $sqltmp = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
        $coaid_retur = intval($base->dbGetOne($sqltmp));

        //============CHECK ADA RETUR NGGA?
        $sql_retur = "SELECT (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS jml, a.kode_brg,
          SUM(vol*c.isikecil) AS qty 
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$coid}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
        GROUP BY (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END)
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        HAVING SUM(debet-credit) <> 0
          ";

	$sql_retur = "SELECT a.gltdid AS retid --, gltdid, a.reff_id
 			,(CASE WHEN gttid_type=20 THEN '' ELSE a.other_code END) as no_faktur
			/*,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END)*/
			,format_id_date(CASE WHEN a.gttid_type=20 THEN a.other_date ELSE a.trans_date END) AS tgl
			,b.nama_brg, b.kode_satuan
			,SUM(debet-credit) AS jml, a.kode_brg
			,SUM(vol*c.isikecil) AS qty,gttid_type,jml_retur
			--(SELECT (x.debet-x.credit) from gl_transdetail x where x.reff_id=a.gltdid) as jml_retur
		      FROM gl_transdetail a
			LEFT JOIN (SELECT SUM(debet-credit) as jml_retur, reff_id FROM gl_transdetail WHERE gttid_type=20 group by reff_id) x on (x.reff_id=a.gltdid)
			, mst_barang b, barang_satuan c
		      WHERE reff_date IS NULL
			AND coaid=$coaid_retur AND coid={$coid}
			AND a.kode_brg=b.kode_brg 
			AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
		      GROUP BY retid
			/*,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END)*/
			,format_id_date(CASE WHEN a.gttid_type=20 THEN a.other_date ELSE a.trans_date END)
			,b.nama_brg,b.kode_satuan,a.kode_brg
			,no_faktur,jml_retur --, gltdid, a.reff_id
			,gttid_type
		      HAVING SUM(debet-credit) <> 0 AND coalesce(gttid_type,-1)<>20";

      }
      else
      {
        $sql = "SELECT aa.* FROM 
        (SELECT DISTINCT c.reff_id FROM gl_transdetail c where c.gttid=28 and c.gltid=$cbiid and c.gttid_type=1) c ,
        (       
        select 
        SUM(CASE WHEN c.gttid=28 AND c.gltid=$cbiid THEN (debet-credit) ELSE 0 END) AS debet
        ,SUM(CASE WHEN c.gttid=28 AND c.gltid=$cbiid THEN (
              (CASE WHEN debet_curr=0 THEN debet ELSE debet_curr END)-(CASE WHEN credit_curr=0 THEN credit ELSE credit_curr END)) ELSE 0 END) AS debet_curr  
                ,MAX(CASE WHEN c.gttid=6 THEN c.reff_date END) AS duedate
                ,MAX(CASE WHEN c.gttid=6 THEN c.other_code END) AS ref_text
        ,(SUM(CASE WHEN c.gttid=28  AND c.gltid<>$cbiid THEN (debet-credit) ELSE 0 END)) AS total_payment
        ,(SUM(CASE WHEN c.gttid=28  AND c.gltid<>$cbiid THEN (
            (CASE WHEN debet_curr=0 THEN debet ELSE debet_curr END)-(CASE WHEN credit_curr=0 THEN credit ELSE credit_curr END)) ELSE 0 END)) AS total_payment_curr
        ,SUM(CASE WHEN c.gttid=6 THEN (credit-debet) ELSE 0 END) AS myamount
        ,SUM(CASE WHEN c.gttid=6 THEN (credit_curr-debet_curr) ELSE 0 END) AS myamount_curr
                ,c.coaid                          
                ,c.gcid AS gcid_payment,c.gcid AS gcid_invoice,c.gcid
                ,(CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END) AS gaaid
                from gl_transdetail c
                where c.gttid IN (6,28)
                AND (CASE WHEN c.gttid=6 THEN c.gttid_type=6 ELSE c.gttid_type=1 END)
                GROUP BY (CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END),c.gcid,c.coaid
      ) aa
      WHERE c.reff_id=aa.gaaid";


        //cari coaid return inventory
        $sqltmp = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
        $coaid_retur = intval($base->dbGetOne($sqltmp));

        //============CHECK ADA RETUR NGGA?
        /*
        $sql_retur = "SELECT (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          --format_id_date(a.trans_date) AS tgl,
          b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS jml, a.kode_brg,
          SUM(vol*c.isikecil) AS qty 
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$coid}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
        GROUP BY (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END)
        --,format_id_date(a.trans_date)
        ,b.nama_brg,b.kode_satuan,a.kode_brg
        HAVING SUM(debet-credit) <> 0
          ";
        */
        //cari retur yg sudah dipilih
        $sql_retur = "SELECT reff_id AS retid,
          format_id_date(other_date) AS tgl,b.nama_brg,b.kode_satuan,
                    (debet-credit) AS jml, a.kode_brg,
                              (-1 * vol*c.isikecil) AS qty 
          FROM gl_transdetail a, mst_barang b, barang_satuan c
          WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$coid}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
          AND a.gltid=$cbiid
          ";

        //cari retur yg sudah dipilih
        $sql_selected = "SELECT reff_id,ABS(debet-credit) AS jml FROM gl_transdetail 
          WHERE coaid=$coaid_retur AND coid=$coid AND gltid=$cbiid";
        $rs_ret = $base->dbquery($sql_selected);
        $total_retur = 0;
        while (!$rs_ret->EOF)
        {
          $total_retur += $rs_ret->fields['jml'];
          $selected_retur[$rs_ret->fields['reff_id']] = 'yes';
          $rs_ret->moveNext();
        }



      }
      $rs_inv = $base->dbQuery($sql);

      $tpl->defineDynamicBlock(array('retur'));
      $rs_ret = $base->dbquery($sql_retur);
      if ($rs_ret->EOF)
      {
        $tpl->Assign('show_retur','none');
        $tpl->Assign('retur','');
      }
      else
      {
        $tpl->Assign('show_retur','');
      }
      //list retur untuk di settle
      while (!$rs_ret->EOF)
      {
        if ($cbiid <> 0)
        {
          $reado ='disabled';
        }
        else
        {
          $reado ='';
        }
        if ($selected_retur[$rs_ret->fields['retid']] == 'yes')
        {
          $sel = 'checked';
        }
        else
        {
          $sel = '';
        }
        $tpl->assignDynamic('retur',array(
          'tgl' => $rs_ret->fields['tgl'],
          'item' => $rs_ret->fields['nama_brg'],
          'sat' => $rs_ret->fields['kode_satuan'],
          'qty'  => $rs_ret->fields['qty'],
          'amount' => $rs_ret->fields['jml'],
          'cb' => "<input type='checkbox' name='retid[{$rs_ret->fields['retid']}]' value='{$rs_ret->fields['jml']}' $sel $reado>",
          ));
        $tpl->parseConcatDynamic('retur');
        $rs_ret->moveNext();
      }


      //echo "TESTAH: $sql<br>";
      
      $tpl->defineDynamicBlock('list_ap');
      if ($rs_inv->EOF)
        $tpl->assign('list_ap','');
      $totmyamount = 0;
      $totpay = 0;
      $pay = $this->get_var('pay',0);
			$pay2 = $this->get_var('pay2',0);
      
      $currency_not_found = array();
      while (!$rs_inv->EOF)
      {			
        //$this->myprint_r($rs_inv->fields);
        //echo "TESTAH: {$rs_inv->fields['gcid_payment']} : {$rs_inv->fields['gcid_invoice']}<br>\r\n";
        $gcid_ori= $base->dbGetOne("select a.isocode||'-'|| a.description 
          from gl_currency a where gcid=".$rs_inv->fields['gcid']);
        
        $my_curr_rate = 1;

        //just in case
        if (intval($gcid)==0) $gcid = 1;
        if (intval($rs_inv->fields['gcid'])==0) $rs_inv->fields['gcid'] = 1;


	      //if ($cbiid==0)//add
        {
          //check bila tanggal pembayaran blm ada currency yg sesuai ...
          $my_curr_rate = $this->get_currency_rate($base,$rs_inv->fields['gcid'],$cbidate);
          //if ($my_curr_rate == 1 && $rs_inv->fields['gcid']<>1)
          if ($my_curr_rate == '' && $rs_inv->fields['gcid']<>$gcid)
          {
            $currency_not_found[$gcid_ori]=true;
          }
          if ($rs_inv->fields['gcid']<>1 && $gcid<>1 && $rs_inv->fields['gcid']<>$gcid)
          {
            htmldie("Not supported yet.Perbedaan currency hanya bila salah satu adalah rupiah");
          }
        }
        //$base->db->debug = false;
			
        $curr_rate_bank = $this->get_currency_rate($base,$gcid,$cbidate);
        if ($curr_rate_bank == 0) $curr_rate_bank = 1;
        $curr_rate_ori = $my_curr_rate / $curr_rate_bank;
        
				$mypay2  = (is_array($pay2)?$pay2[$rs_inv->fields['gaaid']]:($cbiid==0? 0:$rs_inv->fields['debet']));
        if ($rs_inv->fields['gcid_payment']==$rs_inv->fields['gcid_invoice'] && $rs_inv->fields['gcid_invoice']<>0)
        {
          $mypay2 = (is_array($pay)?$pay[$rs_inv->fields['gaaid']]:($cbiid==0? 0:$rs_inv->fields['debet_curr']) );
        }
			// start : by kel
			$duedate_gitu = $rs_inv->fields['duedate'];

        //pau: supaya kalau >1 ngga terlalu banyak koma dibelanga titik
        if ($curr_rate_ori >= 1)
        {
          $myround = 2;
        }
        else
        {
          $myround = 5;
        }


        if ($curr_rate_ori == 0) $curr_rate_ori = 1;
        //bila myamount_curr=0 pake myamount
        if ($curr_rate_ori == 1 && $rs_inv->fields['myamount_curr']==0 && $rs_inv->fields['myamount']<>0)
        {
          $rs_inv->fields['myamount_curr'] = $rs_inv->fields['myamount'];
        }
        if ($curr_rate_ori == 1 && $rs_inv->fields['total_payment_curr']==0 && $rs_inv->fields['total_payment']<>0)
        {
          $rs_inv->fields['total_payment_curr']=$rs_inv->fields['total_payment'];
        }

        //LIST A/P
				$tpl->assignDynamic('list_ap', array(
          'id_inv'  => $rs_inv->fields['gaaid'],
          'invcode'  => $rs_inv->fields['apcode'],
          'gcid_ori'  => $gcid_ori,
					'curr_rate_gc'  => $this->format_money($base,round($curr_rate_ori,$myround), false,$myround).'<input type="hidden" name="curr['.$rs_inv->fields['gaaid'].']" id="curr" value="'.round($curr_rate_ori,$myround).'" >' ,
          
					'supplinv'  => $rs_inv->fields['ref_text'],
					'ket'  => $rs_inv->fields['mynote'],
          'due_date'  => $rs_inv->fields['duedate'],
          'myamount'  => $this->format_money($base,$rs_inv->fields['myamount_curr'], false,$myround),
					
          'sisa'  => $this->format_money($base,($rs_inv->fields['myamount_curr']-$rs_inv->fields['total_payment_curr']) * $curr_rate_ori,false,2),
          'sisa2'  => $rs_inv->fields['myamount_curr']-$rs_inv->fields['total_payment_curr'],
          'pay'    => (is_array($pay)?$pay[$rs_inv->fields['gaaid']]:($cbiid==0? 0:$rs_inv->fields['debet_curr']) ),
					'pay2'  => $mypay2,
          ));
        $tpl->parseConcatDynamic('list_ap');

        $totmyamount += $rs_inv->fields['myamount_curr'] * $curr_rate_ori;
        $totpay += (is_array($pay)?$pay[$rs_inv->fields['gaaid']]:($cbiid==0? 0:$rs_inv->fields['debet_curr']) );
        $rs_inv->moveNext();
      }
      if (count($currency_not_found)>0)
      {
        foreach ($currency_not_found as $k=>$v) $curr .= "$k ";
        echo "<Script>alert('WARNING: Currency rate untuk $curr blm di buat pada ($cbidate)')</script>";
      }
      $tpl->assign('totmyamount',$totmyamount);
      $tpl->assign('totpay',$totpay); // total A/P actually
      //total payment
      $total_payment = $totpay - $this->get_var('pot',$pot) - $this->get_var('pph',$pph) - $total_retur;
    }
    //echo "IN: totpay=$totpay <br>";
    $tpl->Assign('total_payment', $this->format_money($base,$total_payment));
    
    $status = "<img src='images/mark".$cbistatus.".gif' width='16' height='16' align='left'>&nbsp;&nbsp;";
    if ($cbistatus==2)
    {
      $status =$status."Not Processed";
      
      if ($cbiid!=0)
      {
        $reado ='readonly';
        $disabled = 'disabled';
        $tpl->defineDynamicBlock('showhide_save');
        $tpl->Assign('showhide_save','');
      }
      else
      {
        $tpl->defineDynamicBlock('approval_form');
        $tpl->Assign('approval_form','');
      }
    }
    else if ($cbistatus==1)
    {
      $status =$status."Rejected";
      $tpl->defineDynamicBlock('approval_form');
      $tpl->Assign('approval_form','');		
    }
    else if ($cbistatus==3)
    {
      $status =$status."Tobe Approved by Manajer";
      $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      $reado ='readonly';
      $disabled = 'disabled';		
    }
    else if ($cbistatus==4)
    {
      $status =$status."Tobe Approved by VP/PresDir";
      $tpl->defineDynamicBlock('approval_form');
      $tpl->Assign('approval_form','');
      $tpl->defineDynamicBlock('showhide_saveonly');
      $tpl->Assign('showhide_saveonly','');
      $reado ='readonly';
      $disabled = 'disabled';
    }
	
    if ($cbiid!=0)
    {
      $disabled1="disabled";           
    }

    //echo "INI: $reado :: $cbistatus :: $cbiid<br>";

    $coid = intval($coid);

    //if (($bank_id)&&($paytype==2))
    if ($bank_id)
    {
      $tot = 0;
      
      $tpl->assign('giro_form','');
      $tpl->defineDynamicBlock(array('giro_list'));      
      $addsql = '';
      if ($reado=='readonly') $addsql = " AND cbiid=$cbiid";//jgn tampilkan giro selain yg dipilih
      $sql = "select * from gl_giro a where a.bank_coid=$bank_id and (a.giro_status=2 or cbiid=$cbiid) $addsql AND supplier_coid=$coid order by glgid";
      $rs  = $base->dbQuery($sql);
      if ($rs->EOF)
        $tpl->assign('giro_list','');
      
      $giro = $this->get_var('giro',array());
      
      while(!$rs->EOF)
      {
        if ($giro[$rs->fields['glgid']]==$rs->fields['giro_value'])
          $checked = 'checked';
        else
          $checked = '';

        if(count($giro)==0)
        {
          $checked = ($rs->fields['cbiid']?'checked':'');
        }         

        if ($reado=='readonly')
          $checked .= " disabled";

        $tpl->assignDynamic('giro_list', array(
          'glgid'       => $rs->fields['glgid'],
          'giro_code'   => $rs->fields['giro_code'],
          'value'       => $rs->fields['giro_value'],        
          'giro_value'  => $this->format_money($base,$rs->fields['giro_value']),
          'check'       => $checked,
        ));
                
        $tot += ($checked=="")?0:$rs->fields['giro_value'];
        $tpl->parseConcatDynamic('giro_list');
        $rs->moveNext();
      }
      $tpl->assign('TOTAL',$this->format_money($base,$tot));      
      if ($paytype!=2)
      {
        $tpl->assign('giro_form','display:none');        
      }
    }
    else      
      $tpl->assign('giro_form','display:none');        

    //hide
    $tpl->assign('giro_form','display:none');        

    $gcid = intval($gcid);
    $sql = "select a.isocode||'-'|| a.description from gl_currency a where gcid=".$gcid;
    $gccom = $base->dbGetOne($sql);

    $sql = "--SELECT 'Cash / Tunai', 1 as payment_type UNION 
      SELECT 'Cash / Transfer', 3  as payment_type
      UNION
      SELECT 'Giro', 2 as payment_type 
      ORDER BY payment_type";
    $rp = $base->dbQuery($sql);
    
    $sql = "SELECT coacode||' '||coaname,coaid  
      FROM gl_coa 
      WHERE default_account='V_LIABILITY_ACCT' AND is_valid='t'";
    $r1 = $base->dbquery($sql);
    $sql = "SELECT coacode||' '||coaname,coaid  
      FROM gl_coa 
      WHERE substring(coacode,1,1) IN ('4','5','6') AND is_valid='t' AND allow_post='t'
      ORDER BY coacode";
    $rpot = $base->dbquery($sql);

    $tpl->Assign(array(
      'MOD' => 'payment',
      'SID' => MYSID,
      'gcid' => $gccom,
		  'reado' => $reado,		  
		  'MSG' => ($this->pesan=='')?'':$this->pesan,//'<br><font color=red></font>',   
		  'coid' => $rs_coid->getMenu2('coid', $coid, false, false, 0, 'onChange="changeCompany(frm1)" '.$disabled1),
		  
		  'ref_id' => $gaaid,
		  'tid_tpo' => $tid_tpo,
		  'sjln' => $sjln,
		  'MYAMOUNT' => $MYAMOUNT,
		  //'COA_POT' => $rpot->getMenu2('coaid_pot',$this->get_var('coaid_pot',$base->dbGetOne("select coaid from gl_coa where default_account='MY_INCOME_PAYMENT'")),false),
		  'COA_POT' => '',
		  
		  'cbiid' => $cbiid,
		  'cbistatus' => $this->get_var('cbistatus',$cbistatus),
		  'cbidate' => $cbidate,
		  'paycode' => $this->get_var('paycode',$paycode),
		  'pph' => $this->get_var('pph',$pph),
		  'pot' => $this->get_var('pot',$pot),
		  'paydate' => $this->get_var('paydate',($cbiid!=0)? $paydate:date('d-m-Y')),
		  'payket' => $this->get_var('payket',$payket),
		  'cbinote' => $this->get_var('cbinote',$cbinote),
      'paytype' => $rp->getMenu2('paytype', 
        $this->get_var('paytype',$paytype), false, false, 0, ''.$disabled),
      'showt' => '',
      'bank_id' => $r2b->getMenu2('bank_id', $bank_id, false, false, 0, 'onChange="changeBank(frm1)" '.$disabled),
      //'payment_hutang' => $r2->getMenu2('payment_hutang', 
        //$this->get_var('payment_hutang',$arr_coaid[0]), false, false, 0, 'class="box"'.$disabled),
      'vpayment_hutang_amount' => $this->get_var('payment_hutang_amount',$arr_debet[0]),
      'vpayment_hutang_note' => $this->get_var('payment_hutang_note',$arr_note[0]),
      
      'payment_coaid' => $r1->getMenu2('payment_coaid', 
        $this->get_var('payment_coaid',$arr_coaid[1]), false, false, 0, ''.$disabled),
      'vpayment_coaid_amount' => $this->get_var('payment_coaid_amount',$arr_credit[1]),
      'vpayment_coaid_note' => $this->get_var('payment_coaid_note',$arr_note[1]),

    ));

    // approval log
    $tpl->defineDynamicBlock('log');
    $sql  = "
      SELECT TO_CHAR(al.aldate, 'DD-Mon-YYYY') AS aldate,
			al.alnote, al.alstatus, p.name_real
			FROM approval_log al, person p
      WHERE al.alby=p.pid AND al.altype=19 AND ref_id={$cbiid} ";
    $rs = $base->dbQuery($sql);
    
    if ($rs->EOF) $tpl->assign('log', '');
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('log', array(
      'log_date'  => $rs->fields['aldate'],
      'log_note'  => $rs->fields['alnote'],
      'log_by'    => $rs->fields['name_real'],
      'log_app'   => $rs->fields['alstatus']==1 ? 'Approved' : 'Rejected'
      ));
      $tpl->parseConcatDynamic('log');
      $rs->moveNext();
    }/**/

    /**
      $sqg = "select a.gltid,a.glcode
        from v_gl_trans a, cashbank_inout b
        where a.gttid=3 and a.reff_id=b.cbiid
            and b.cbitype=2 and b.cbiid=".$cbiid;
    $rg = $base->dbQuery($sqg);
    if(!$rg->EOF)
    **/
    if ($cbiid <> 0)
    {     		
      $gl = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$cbiid.'&drid='.$cbiid.'&duedate='.$duedate_gitu.'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$cbiid.'</a>';
      $tpl->assign('VGL', $gl);
    } 
      else 
    {
      $tpl->assign('VGL', '');
    }
    
    $this->tpl = $tpl;
  }/*}}}*/

      
  function sub_input_payment_act_orig ($base)/*{{{*/
  {
    loadclass('dateparse');
   	$cbiid = $this->get_var('cbiid', 0);
    //$ref_id = $this->get_var('ref_id'); 
    $cbidate = dateparse::iddate2isodate($this->get_var('cbidate'));
    $cbinote = $this->get_var('cbinote');

    $payket = $this->get_var('payket');
    $paycode = $this->get_var('paycode');
    $pph = $this->get_var('pph',0);
    $pot = $this->get_var('pot',0);
    $paytype = $this->get_var('paytype');
    $paydate = dateparse::iddate2isodate($this->get_var('paydate'));
    $bank_id = $this->get_var('bank_id',0);
    $coid = $this->get_var('coid');
    $supplier_name = $base->dbGetOne("SELECT nama_supp||' . '||kode_supp FROM mst_supplier WHERE coid=".intval($coid));
	
    $gcid = intval($base->dbGetOne("SELECT b.curid 
      FROM gl_coa a 
      left join company0 b on a.coaid=b.reffid 
      WHERE b.is_bank=true and b.coid={$bank_id}"));    
    //$params = array('payment_coaid','payment_hutang');

    //if ($ref_id == '') htmldie('ID Not Found');
    /*
	$sqlc = "SELECT * FROM gl_ap_ar WHERE gaaid=$ref_id";
    $rs = $base->dbquery($sqlc);
    if ($rs->EOF)
    {
      htmldie('ERROR INPUT: ID Invoice not found.');
    }*/

    $sql = array();
    loadclass('dateparse');
   $dp = new dateparse;
 
    //update invoice
    $rec = array();
    $rec['modify_id'] = $_SESSION['userdata']->pid;
    $rec['modify_time'] = date('Y-m-d H:i:s');
    $addsql = ($this->get_var('kode') <> '')?", payment_code=".$this->get_var('kode'):"";
	
    if ($paydate=="")
    {
      $this->pesan = "<br><font color=red>Tanggal Pembayaran belum diisi</font>";
      return $this->sub_input_payment($base);
    }
    
    /*
    if ($paytype==2) 
    {
      if (($payket=="") || ($paycode==""))
      {
        $this->pesan = "<br><font color=red>Untuk Pembayaran dalam bentuk Giro, 'Nomor' dan 'Keterangan' harus diisi</font>";
        return $this->sub_input_payment($base);
      }
    }
    */
/*	
	$sqltemp = "select total_payment, myamount,ppn_amount from gl_ap_ar where gaaid=".$this->get_var('ref_id');
	$rspay = $base->dbQuery($sqltemp);
	$ra_total_payment = $rspay->fields['total_payment'];
	$ra_myamount = $rspay->fields['myamount'];
	$ra_ppn_amount	= $rspay->fields['ppn_amount'];	
 */
 /*   
    $sqd = "SELECT cbidid FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." ORDER BY cbidid ASC";   
    $rd = $base->dbQuery($sqd);
    $d = 0;
    if(!$rd->EOF) {
      while(!$rd->EOF) {
        $arr_cbidid[$d] = $rd->fields['cbidid'];
        $d++;
        $rd->moveNext();
      }
    }
  */    

          if($cbiid == 0) 
          {
          }
          else
          {
          }


    //header
    if($cbiid == 0) 
    {
      $form_id = $base->dbGetOne("SELECT coalesce(count(a.form_id),0)+1
        from cashbank_inout a
        where a.cbitype=2 and (to_char(a.cbidate,'YY')=to_char(CURRENT_DATE,'YY'))");

      $sql[] = "INSERT INTO cashbank_inout 
        (form_id,coid,payket,paycode,paydate,paytype,cbitype,cbistatus,cbinote,cbidate,is_valid,modify_id,create_id,bank_id,gcid,pph,pot) 
        VALUES ($form_id,$coid,'".$payket."','".$paycode."','".$paydate."',$paytype,2,2,'Pembayaran A/P Supplier: {$supplier_name} ".$cbinote."','".$cbidate."','t',".
        $_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",{$bank_id},$gcid,$pph,$pot)";      

      // Reset assigned GIRO
      $sql[] = "Update gl_giro set cbiid=Null,giro_status=2 
        where bank_coid=$bank_id and cbiid=CURRVAL('cashbank_inout_cbiid_seq')";

    } 
    else 
    {
      $cbistatus = $this->get_var('cbistatus');
      if($cbistatus == 1) $cbistatus = 2;
      else $cbistatus = $cbistatus;
      $sql[] = "UPDATE cashbank_inout SET payket='{$payket}',paycode='{$paycode}',
        paydate='$paydate', paytype=$paytype,cbistatus=".
        $cbistatus.", cbinote='Pembayaran A/P Supplier: {$supplier_name} ".$cbinote."',cbidate='".$cbidate.
        "',modify_id=".$_SESSION['userdata']->pid.",modify_time='".date('Y-m-d H:i:s').
        "',bank_id={$bank_id},pph=$pph,pot=$pot WHERE cbiid=".$cbiid;

      // Reset assigned GIRO
      $sql[] = "Update gl_giro set cbiid=Null,giro_status=2 where bank_coid=$bank_id and cbiid=$cbiid";
    }		
/*		    
	$total_debet = $this->get_var($params[0].'_amount');	
    $note_debet = $this->get_var($params[0].'_note');
	$coaid_debet = $this->get_var($params[0]);	
	if($cbiid == 0) {
	//journal debet
		$sql[] = "INSERT INTO cashbank_inoutdetail (modify_id,create_id,cbiid,cbdnote,debet,credit,coaid) 
		VALUES (".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq'),
		'{$note_debet}',{$total_debet},0,".$coaid_debet.")";
	} 
	else {
	//journal debet
		$sql[] = "UPDATE cashbank_inoutdetail SET coaid=".$coaid_debet.", cbdnote='".$note_debet."', debet=".$total_debet.
				 ", modify_id=".$_SESSION['userdata']->pid.",modify_time='".date('Y-m-d H:i:s')."' WHERE cbidid=".$arr_cbidid[0];
	}
		
	$total_credit = $this->get_var($params[1].'_amount');
    $note_credit = $this->get_var($params[1].'_note');	
	$coaid_credit = $this->get_var($params[1]);
	if($cbiid == 0) {
      //journal credit
	  $sql[] = "INSERT INTO cashbank_inoutdetail (modify_id,create_id,cbiid,cbdnote,debet,credit,coaid) 
	  VALUES (".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq'),'".$note_credit."',0,".$total_credit.",".$coaid_credit.")";
    } else {
      //journal credit
	  $sql[] = "UPDATE cashbank_inoutdetail SET coaid=".$coaid_credit.", cbdnote='".$note_credit.
	  "', credit=".$total_credit.", modify_id=".$_SESSION['userdata']->pid.",modify_time='".date('Y-m-d H:i:s')."' WHERE cbidid=".$arr_cbidid[1];
    }
 */
    $coaid_debet = $base->dbGetOne("SELECT coaid  FROM gl_coa 
      WHERE default_account='V_LIABILITY_ACCT' AND is_valid='t'");
    $coaid_credit = $base->dbGetOne("SELECT reffid FROM company0 WHERE is_bank='t' AND coid=".$this->get_var('bank_id',0));
    if ($coaid_credit == '')
    {
      die("COA Bank tidak ditemukan");
    }
    $coaid_pph = $base->dbGetOne("select coaid from gl_coa where default_account='MY_PIUTANG_PPH_23'");
    if ($coaid_pph == '')
    {
      die('COA PPH 23 tidak ditemukan.');
    }
    
    $pay = array();
    $pay = $this->get_var('pay');
		$pay2 = array();
		$pay2 = $this->get_var('pay2');
		if (!is_array($pay))
    {
      $this->pesan = "<br><font color=red>Tidak ada item Pembayaran</font>";
      return $this->sub_input_payment($base);
    }

    //bila currency payment sama dgn currency invoice

    
    $total_debet=0;
		$total_debet_curr=0;
		foreach($pay as $k=>$v)
    {
      if($k==0)continue;
      //cari gcid invoice
      $sqlt = "SELECT a.gcid,b.xrate,format_apcode(a.ref_id,a.mydate,a.gaaid) AS apcode, a.mynote ,a.ref_text
        FROM gl_ap_ar a
        LEFT JOIN gl_curr_rate b ON (a.gcid=b.gcid AND DATE(NOW()) between date(b.from_date) and date(b.until_date))
        WHERE a.gaaid=$k";
      $rst = $base->dbQuery($sqlt);
      $invoice_gcid = $rst->fields['gcid'];
      $apcode = $rst->fields['apcode'];
      $mynote = $rst->fields['mynote'];
      $ref_text = $rst->fields['ref_text'];

      if ($invoice_gcid<>0 && $invoice_gcid==$gcid)
      {
        $debet = $v * $rst->fields['xrate'];
      }
      else
      {
        $debet = $pay2[$k];
      }

      if($cbiid == 0) 
      {
        //journal debet
        //$sql[] = "INSERT INTO cashbank_inoutdetail 
        //  (debet_curr,credit_curr,ref_id,modify_id,create_id,cbiid,cbdnote,debet,credit,coaid) 
        //  VALUES ({$pay2[$k]},0,$k,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.
        //  ",CURRVAL('cashbank_inout_cbiid_seq'),'',{$v},0,".$coaid_debet.")";
        
        if ($debet != 0 || $v != 0) //Hutang Usaha
        {
        $sql[] = "INSERT INTO cashbank_inoutdetail 
          (debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid) 
          VALUES ({$debet},0,$k,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.
          ",CURRVAL('cashbank_inout_cbiid_seq'),'Pembayaran A/P Supplier: {$supplier_name} INV# {$apcode}, Supp. Invoice# {$ref_text}, Ket: {$mynote}',{$v},0,".$coaid_debet.")";
        }
      }
      else 
      {
        //journal debet
        $sql[] = "UPDATE cashbank_inoutdetail SET debet={$debet},coaid=".$coaid_debet.", debet_curr=".$v.
          ", modify_id=".$_SESSION['userdata']->pid.",modify_time='".date('Y-m-d H:i:s').
          "',cbdnote='Pembayaran A/P Supplier: {$supplier_name} ' WHERE cbiid=$cbiid and ref_id=$k";
      }
      $total_debet += $debet;
			$total_debet_curr += $v;
      
    }
    
    // payment type == Giro
    if ($paytype==2)
    {
      //add giro first ...
      $record = array();
      $record['giro_code'] = $this->get_var('paycode');
      $record['giro_due_date'] = $this->get_var('paydate');
      $record['giro_date'] = $this->get_var('paydate');
      $record['giro_desc'] = $this->get_var('payket');
      $record['bank_coid'] = $this->get_var('bank_id');
      $record['supplier_coid'] = $this->get_var('coid');
      $record['giro_value'] = $total_debet;
      $record['giro_status'] = 2;//unassigned
      $record['gcid'] = 0;
      $record['curr_rate'] = 1;
      $record['create_id'] = $_SESSION['userdata']->pid;
      $record['modify_id'] = $_SESSION['userdata']->pid;

      $sqli = "INSERT INTO gl_giro ( giro_code, giro_due_date, bank_coid, supplier_coid, giro_date, giro_desc, create_id, modify_id, giro_value, giro_status, gcid, curr_rate, cbiid ) 
        VALUES ( '{$record['giro_code']}', '{$record['giro_due_date']}', {$record['bank_coid']}, {$record['supplier_coid']}, '{$record['giro_date']}', '{$record['giro_desc']}', {$record['create_id']}, {$record['modify_id']}, {$record['giro_value']}, {$record['giro_status']}, {$record['gcid']}, {$record['curr_rate']},CURRVAL('cashbank_inout_cbiid_seq') )";

      $sql[] = $sqli;
      //print_r($sql);exit;


      {
        {
          if($cbiid == 0) 
          {
            // Reset assigned GIRO
            //$sql[] = "Update gl_giro set cbiid=Null,giro_status=2 
              //where bank_coid=$bank_id and cbiid=CURRVAL('cashbank_inout_cbiid_seq')";
            
          }
          else
          {
            // Reset assigned GIRO
            //$sql[] = "Update gl_giro set cbiid=Null,giro_status=2 where bank_coid=$bank_id and cbiid=$cbiid";
            
            $coid = $base->dbGetOne("select coid from cashbank_inout where cbiid=$cbiid");
            // Apply assigned GIRO
            //$sql[] = "Update gl_giro set cbiid=$cbiid,supplier_coid=$coid,giro_status=2 where glgid in ($glgids)";
          }
        }
      }
    }

    if($total_debet!=0)
    {
      if ($paytype==2)
      {
        $desc = "Pembayaran A/P Supplier: {$supplier_name} ".' via GIRO/TRANSFER # '.$paycode .' TGL: '.$dp->isodate2date($paydate).' KET: '.$payket;
      }
      else
      {
        $desc = "Pembayaran A/P Supplier: {$supplier_name} ".' via CASH# '.$paycode .' TGL: '.$dp->isodate2date($paydate).' KET: '.$payket;
      }

      if($cbiid == 0) 
      {
        //bila ada PPH maka mengurangi bank ...
        if ($pph > 0)
        {

        }
        //journal credit
        $sql[] = "INSERT INTO cashbank_inoutdetail 
          (debet_curr,credit_curr,modify_id,create_id,cbiid,cbdnote,debet,credit,coaid) 
          VALUES (0,{$total_debet_curr},".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.
          ",CURRVAL('cashbank_inout_cbiid_seq'),'$desc',0,".$total_debet.",".$coaid_credit.")";
      } 
      else
      {
        //bila ada PPH maka mengurangi bank ...
        if ($pph > 0)
        {
        }
        //journal credit
        $sql[] = "UPDATE cashbank_inoutdetail SET credit_curr={$total_debet_curr},coaid=".$coaid_credit.", cbdnote='".$desc."', 
          credit=".$total_debet.", modify_id=".$_SESSION['userdata']->pid.",modify_time='".date('Y-m-d H:i:s').
          "' WHERE cbiid=$cbiid and ref_id is Null";
      }
    }
	
/*	if ($total_credit != $total_debet)
    {
      $this->pesan = "<br><font color=red>ERROR INPUT: Total Debet != Total Credit</font>";
	  return $this->sub_input_payment($base);
    }
	
*/	
	// pengecekan jumlah yang belum dibayar
/*	if ($total_credit > (($ra_myamount + $ra_ppn_amount) - $ra_total_payment))
	{
		$this->pesan = "<br><font color=red>ERROR Sisa yang belum dibayar adalah : ".
		$this->format_money($base,(($ra_myamount + $ra_ppn_amount) - $ra_total_payment))."</font>";
		return $this->sub_input_payment($base);
	}    
*/  
    /*  
	  print('<pre>');
    print_r($sql);
    print('</pre>');
    die();    
    */
    
    
    $ret = $base->array_trans_execute($sql);
    if ($ret == '') //ok
    {
      if ($cbiid == 0)
      {
        $cbiid = $base->dbGetOne("SELECT CURRVAL('cashbank_inout_cbiid_seq')");
      }
      //$this->redirect("?mod=payment&cmd=list_payment&__submenu=6&".MYSID);
      $this->redirect("?mod=payment&cmd=input_payment&__submenu=6&cbiid={$cbiid}&__submenu=6&".MYSID);
    }
    else //error
    {
      $this->pesan = '<font color=red>'.$ret.'</font>';
      $this->sub_input_payment($base);
    }
  }/*}}}*/

  function sub_input_payment_act ($base)/*{{{*/
  {
    //$this->myprint_r($this->P);
  
    // if($_SESSION['userdata']->pid == 1)$base->db->debug = true;
    loadclass('dateparse');
   	$cbiid = $this->get_var('cbiid', 0);

    if ($this->get_var('subcmd') == 'delete') //DELETE ? langsung aja
    {
      //lock
      $base->db->soft_error = true;
      $base->db->beginTrans();
      $sql = "select * from global_setup where setup_group='lock' AND setup_name='ap_list_grn' FOR UPDATE";
      $rs_lock = $base->dbquery($sql);
      $sql = "UPDATE global_setup SET modify_id={$_SESSION['userdata']->pid}, modify_time=NOW(), setup_value='input_payment_act / DELETE'
         WHERE gsid={$rs_lock->fields['gsid']}" ; //untuk log saja
      $base->dbquery($sql);


      $sql = "SELECT * FROM gl_trans WHERE gltid=$cbiid";
      $rs = $base->dbquery($sql);
      if ($rs->EOF)
      {
        die('ID not found');
      }

      //TODO: check pencairan giro
      if ($rs->fields['other_id'] == 2)
      {
        $sql = "SELECT * FROM gl_giro WHERE cbiid=$cbiid";
        $rs = $base->dbquery($sql);
        if ($rs->fields['giro_status'] == 4)
        {
          $base->db->rollbackTrans();
          $this->tpl = $base->getMessagePage('Error User: Giro Sudah dicairkan. Cancel dulu pencairan giro tersebut, <br>
              setelah itu baru Anda dapat mengcancel payment ini!.
                                                <br>'.$base->kcfg['backh']);
          return;
        }
      }
      //check status ?
      if ($rs->fields['glstatus'] == 4)
      {
      }
      //
      $sqli = array();
      if ($rs->fields['is_posted'] == 't')
      {
      }

      //copy
      $sql = "INSERT INTO gl_trans_backup SELECT * FROM gl_trans WHERE gltid=$cbiid";
      $sqli[] = $sql;
      $sql = "INSERT INTO gl_transdetail_backup SELECT * FROM gl_transdetail WHERE gltid=$cbiid";
      $sqli[] = $sql;
      //update whois del ...
      $sqli[] = "UPDATE gl_transdetail_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$cbiid";
      $sqli[] = "UPDATE gl_trans_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$cbiid";
      //skip check
      $sqli[] = "UPDATE gl_transdetail SET is_fast_update='t' WHERE gltid=$cbiid";
      //update gl_summary
      $sqli[] = "UPDATE gl_trans SET is_fast_update='t',is_posted='f' WHERE gltid=$cbiid";
      //delete gl_giro
      $sqli[] = "DELETE FROM gl_giro WHERE cbiid=$cbiid";
      //delete
      $sql = "DELETE FROM gl_transdetail WHERE gltid=$cbiid";
      $sqli[] = $sql;
      $sql = "DELETE FROM gl_trans WHERE gltid=$cbiid";
      $sqli[] = $sql;

      //$this->myprint_r($sqli);exit;

      $ret = $base->array_execute($sqli);
      if ($ret != '')
      {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error DB:'.$ret.'
                                              <br>'.$base->kcfg['backh']);
        return;
      }
      else
      {
        $base->db->commitTrans();
        $this->tpl = $base->getMessagePage("OK. please wait..
            <script>location.replace('?mod=finance_ap&cmd=list_payment_detail&".MYSID."')</script>");
        return;
      }
    }
    //$ref_id = $this->get_var('ref_id'); 
    $cbidate = dateparse::iddate2isodate($this->get_var('cbidate'));
    $cbinote = $this->get_var('cbinote');

    $payket = $this->get_var('payket');
    $paycode = $this->get_var('paycode');
    $pph = $this->get_var('pph',0);
    $pot = $this->get_var('pot',0);
    $paytype = $this->get_var('paytype');
    $paydate = dateparse::iddate2isodate($this->get_var('paydate'));
    $bank_id = $this->get_var('bank_id',0);
    $coid = $this->get_var('coid');
    # $rs = $base->dbQuery("SELECT nama_supp||' . '||kode_supp AS suppname, coaid_ap FROM mst_supplier WHERE coid=".intval($coid));
    $rs = $base->dbQuery("SELECT nama_supp AS suppname, coaid_ap FROM mst_supplier WHERE coid=".intval($coid));
    $supplier_name = $rs->fields['suppname'];
    $coaid_debet = $rs->fields['coaid_ap'];
    $curr_rate = $this->get_var('curr', array());
	
    $gcid = intval($base->dbGetOne("SELECT b.curid 
      FROM gl_coa a 
      left join company0 b on a.coaid=b.reffid 
      WHERE b.is_bank=true and b.coid={$bank_id}"));    
    if ($gcid == 0) $gcid = 1;

    $sql = array();
    loadclass('dateparse');
    $dp = new dateparse;
    
    

    //preparation: lock data untuk update list grn di A/P !!!
    $base->db->soft_error = true;
    $base->db->beginTrans();
    $sql = "select * from global_setup where setup_group='lock' AND setup_name='ap_list_grn' FOR UPDATE";
    $rs_lock = $base->dbquery($sql);
    $sql = "UPDATE global_setup SET modify_id={$_SESSION['userdata']->pid}, modify_time=NOW(), setup_value='input_payment_act'
       WHERE gsid={$rs_lock->fields['gsid']}" ; //untuk log saja
    $base->dbquery($sql);

 
    //update invoice
    $rec = array();
    $rec['modify_id'] = $_SESSION['userdata']->pid;
    $rec['modify_time'] = date('Y-m-d H:i:s');
	
    if ($paydate=="")
    {
      $this->pesan = "<br><font color=red>Tanggal Pembayaran belum diisi</font>";
      return $this->sub_input_payment($base);
    }

    //$this->myprint_r($this->P);
    //$this->myprint_r($this->Q);

    $rec = array();
    $rec['modify_id'] = $_SESSION['userdata']->pid;
    $rec['modify_time'] = date('Y-m-d H:i:s');
    $rec['coid'] = $coid;
    $rec['trans_date'] = $cbidate;
    $rec['other_date'] = $paydate;
    $rec['other_code'] = $payket;
    $rec['recurring_note'] = $cbinote;
    $rec['log_data'] = $payket;
    $rec['glstatus'] = 2;
    $rec['is_posted'] = 'f';
    $rec['description'] = "Pembayaran A/P Supplier: {$supplier_name} ".$cbinote;
    $rec['gcid'] = $gcid;
    $rec['gttid'] = 28;
    $rec['other_id'] = $paytype;
    $rec['reff_id'] = $bank_id;


    $sqli = array();
    //header
    if($cbiid == 0) 
    {
      $new_gltid = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
      $rec['gltid'] = $new_gltid;
      if ($pot > 0)
      {
        $rec['other_value'] = $pot;
      }
      if ($pph > 0)
      {
        $rec['other_data'] = $pph;
      }
      $rec['other_text'] = $paycode;
      //gl_trans
      $sql = "SELECT * FROM gl_trans WHERE 1=2";
      $rsi = $base->dbquery($sql);
      $rec['create_id'] = $_SESSION['userdata']->pid;
      $sqli[] = $base->db->getInsertSQL($rsi,$rec);
      unset($rec['other_value']);
      unset($rec['other_data']);
      unset($rec['other_text']);

    } 
    else
    {
      $new_gltid = $cbiid;
      $cbistatus = $this->get_var('cbistatus');
      if($cbistatus == 1) $cbistatus = 2;
      else $cbistatus = $cbistatus;

      //tarik data standard
      $sql = "SELECT * FROM gl_trans WHERE gltid=$cbiid";
      $rsi = $base->dbquery($sql);

      //check: yang sudah di approve tidak bisa di update
      if ($rsi->fields['glstatus'] == 4 || $rs->fields['is_posted'] == 't')
      {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage($base->getLang('Error User: Payment yang sudah di approved tidak bisa di update...'.
              $base->kcfg['backh']));
        return;
      }

      //todo: check giro blom di cairkan ...

      $bank_id = $this->get_var('bank_id',$rsi->fields['reff_id']);
      $rec['reff_id'] = $bank_id;
      $coid = $this->get_var('coid',$rsi->fields['coid']);
      $rec['coid'] = $coid;
      $rs = $base->dbQuery("SELECT nama_supp||' . '||kode_supp AS suppname, coaid_ap FROM mst_supplier WHERE coid=".intval($coid));
      $supplier_name = $rs->fields['suppname'];
      $coaid_debet = $rs->fields['coaid_ap'];

      /**
      $sqli[] = "UPDATE cashbank_inout SET payket='{$payket}',paycode='{$paycode}',
        paydate='$paydate', paytype=$paytype,cbistatus=".
        $cbistatus.", cbinote='Pembayaran A/P Supplier: {$supplier_name} ".$cbinote."',cbidate='".$cbidate.
        "',modify_id=".$_SESSION['userdata']->pid.",modify_time='".date('Y-m-d H:i:s').
        "',bank_id={$bank_id},pph=$pph,pot=$pot WHERE cbiid=".$cbiid;
      **/
      $rec['gltid'] = $cbiid;

      //TODO: apply curr_rate to pot and pph
      if ($pot > 0)
      {
        $rec['other_value'] = $pot;
      }
      if ($pph > 0)
      {
        $rec['other_data'] = $pph;
      }
      $rec['other_text'] = $paycode;
      $sqli[] = $base->db->getUpdateSQL($rsi,$rec);
      unset($rec['other_value']);
      unset($rec['other_data']);
      unset($rec['other_text']);
      $rec['create_id'] = $_SESSION['userdata']->pid;

      //del detail
      $sqli[] = "DELETE FROM gl_transdetail WHERE gltid=$cbiid";

      // Reset assigned GIRO
      $sqli[] = "DELETE FROM gl_giro where cbiid=$cbiid";
    }		

    //COAID BANK
    $rs_coaid_credit = $base->dbquery("SELECT reffid,coterm FROM company0 WHERE is_bank='t' AND coid=".$bank_id);
    $coaid_credit = $rs_coaid_credit->fields['reffid'];
    $coaid_temp = $rs_coaid_credit->fields['coterm'];
    if ($coaid_credit == '')
    {
      die("COA Bank tidak ditemukan");
    }
    //COAID PPH
    $coaid_pph = $base->dbGetOne("select coaid from gl_coa where default_account='MY_PIUTANG_PPH_23'");
    if ($coaid_pph == '')
    {
      die('COA PPH 23 tidak ditemukan.');
    }
    //cari coaid return inventory
    $sqltmp = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
    $coaid_retur = intval($base->dbGetOne($sqltmp));

    
    $pay = array();
    $pay = $this->get_var('pay');
    //$pay = $this->P['pay'];;
	$pay2 = array();
	$pay2 = $this->get_var('pay2');
	$pays = array();
  $pays = $this->get_var('pays');
	$pays_round = array();
  $pays_round = $this->get_var('pays_round');

	$curr = array();
	$curr = $this->get_var('curr');
	if (!is_array($pay))
    {
      $this->pesan = "<br><font color=red>Tidak ada item Pembayaran</font>";
      return $this->sub_input_payment($base);
    }

    //cari outstanding per suplier ini
    $outs = array();
    $sqladd = '0';
    foreach ($pay as $k=>$v)
    {
      $sqladd .= ",$k";
    }
    $sql = "SELECT
       (CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END) AS gaaid
        ,(SUM(CASE WHEN c.gltid NOT IN ($cbiid) THEN (credit-debet) ELSE 0 END)) AS sisa
        ,(SUM(CASE WHEN c.gltid NOT IN ($cbiid) THEN (credit_curr-debet_curr) ELSE 0 END)) AS sisa_curr
                from gl_transdetail c
                where c.gttid IN (6,28)
                AND (CASE WHEN c.gttid=6 THEN c.gttid_type=6 ELSE c.gttid_type=1 END)
                AND (CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END) IN ($sqladd)
                GROUP BY (CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END),c.gcid,c.coaid";
    $rsc = $base->dbquery($sql);
    while (!$rsc->EOF)
    {
      $outs[$rsc->fields['gaaid']] = $rsc->fields['sisa'];
      $outs_curr[$rsc->fields['gaaid']] = $rsc->fields['sisa_curr'];
      $rsc->moveNext();
    }

    //TODO: bila currency payment sama dgn currency invoice

    //cari coaid curr gain/loss
    $sqlc = "SELECT coaid FROM gl_coa WHERE default_account='MY_CURRENCY_GAIN'";
    $coaid_gain = $base->dbGetOne($sqlc);

    $rsi = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");;
    $total_debet=0;
		$total_debet_curr=0;
    //$this->my_print_r($pay2);
    //$this->my_print_r($pay);
    //$this->my_print_r($curr);
		foreach($pay as $k=>$v)
    {
				
			if($v==$pays_round[$k]){
				$v = $pays[$k];
				$pay2[$k] = $pays[$k];
			}
      if($v==0)continue;
      /*
      $sqlt_old = "SELECT a.gcid,b.xrate,format_apcode(a.ref_id,a.mydate,a.gaaid) AS apcode, a.mynote ,a.ref_text
        FROM gl_ap_ar a
        LEFT JOIN gl_curr_rate b ON (a.gcid=b.gcid AND DATE(NOW()) between date(b.from_date) and date(b.until_date))
        WHERE a.gaaid=$k";
      $sqlt_old = "SELECT a.gcid, b.xrate, a.reff_code AS apcode, a.log_data AS mynote, a.other_code AS ref_text,
                a.reff_date AS duedate
               FROM gl_transdetail a
               LEFT JOIN gl_curr_rate b ON (a.gcid=b.gcid AND DATE(NOW()) between date(b.from_date) and date(b.until_date))
        WHERE a.gltid=$k LIMIT 1";
      */

      //cari gcid invoice
      $sqlt = "SELECT a.gcid, a.curr_rate as xrate, a.reff_code AS apcode, a.log_data AS mynote, a.other_code AS ref_text,
                a.reff_date AS duedate,b.log_data,b.other_reff_code
               FROM gl_transdetail a
							 LEFT JOIN gl_transdetail b ON (a.gltid = b.gltid AND b.log_data IS NOT NULL)
        WHERE a.gltid=$k LIMIT 1";
      //echo $sqlt;

      $rst = $base->dbQuery($sqlt);
      $invoice_gcid = $rst->fields['gcid'];
      $invoice_curr_rate = $rst->fields['xrate'];
      //hack
      if ($invoice_curr_rate > 1000000)
        $invoice_curr_rate = $invoice_curr_rate/1000;
      $apcode = $rst->fields['apcode'];
			$grncode= $rst->fields['log_data'];
			$pocode = $rst->fields['other_reff_code'];
      $mynote = $rst->fields['mynote'];
      $ref_text = $rst->fields['ref_text'];
      $duedate = $rst->fields['duedate'];
      
      $my_curr_rate = $this->get_currency_rate($base,$invoice_gcid,$cbidate);
      if ($my_curr_rate == '')
      {
        $curr = $base->dbGetOne('SELECT isocode FROM gl_currency WHERE gcid='.$invoice_gcid);
        die("WARNING: Currency rate untuk $curr blm di buat pada ($cbidate) ".$base->kcfg['backh'] );
      }
      //echo "KUMAHA: $invoice_gcid != 1 && $invoice_gcid==$gcid $v::{$rst->fields['xrate']}::{$pay2[$k]} invoice_curr_rate=$invoice_curr_rate <br>\n";
      /*
      if ($invoice_gcid<>1 && $invoice_gcid==$gcid)
      {
        $debet = $v * $rst->fields['xrate'];
      }
      else
      {
        $debet = $pay2[$k];
      }
      */
      //PAU: revisi bila invoice dan payment pake selain rupiah
      if ($invoice_gcid<>1 && $invoice_gcid==$gcid)
      {
        $pay2[$k] = $v * $invoice_curr_rate;
      }
			
      $debet = $pay2[$k];
      $payment_curr_rate = $curr_rate[$k];

      $debet_diff = 0;
      $credit_diff = 0;
      $rec['debet'] = 0;
      $rec['credit'] = 0;
      $rec['debet_curr'] = 0;
      $rec['credit_curr'] = 0;
      $rec['other_text'] = $ref_text;
      $rec['other_code'] = $apcode;
      $rec['reff_date'] = $duedate;
      $rec['reff_id'] = $k;

      if ($debet != 0 || $v != 0) //Hutang Usaha
      {

        //quick check: tdk boleh melebihi outstanding
        if ($invoice_gcid != 1) //invoice bkn rupiah
        {
          if ($outs_curr[$k] < $v)
          {
            $base->db->rollbackTrans();
            $sql = "SELECT coalesce(reff_code,'')||' / PO: '||coalesce(other_reff_code,'') FROM gl_transdetail WHERE gltdid=$k";
            $reff_code = $base->dbGetOne($sql);
            $this->tpl = $base->getMessagePage($base->getLang('User Error: nilai payment ('.$v.') tidak boleh melebihi outstanding ('.$outs_curr[$k].') untuk A/P: '. $reff_code . '<br>'.$base->kcfg['backh']));
            return;
          }
        }
        else //rupiah
        {
          if ($outs[$k] < $debet)
          {
            $base->db->rollbackTrans();
            $sql = "SELECT coalesce(reff_code,'')||' / PO: '||coalesce(other_reff_code,'') FROM gl_transdetail WHERE gltdid=$k";
            $reff_code = $base->dbGetOne($sql);
            $this->tpl = $base->getMessagePage($base->getLang('User Error: nilai payment ('.$debet.') tidak boleh melebihi outstanding ('.$outs[$k].') untuk gltdid:'. $k . ' AP: '. $reff_code . '<br>'.$base->kcfg['backh']));
            return;
          }
        }

          //echo "DEBET=$debet v=$v <br>\n";
        //bila perbedaan curr
        if (($invoice_gcid <> $gcid) && ($invoice_gcid != 1) && ($invoice_curr_rate <> ($debet/$v)))
        {
          $rec['gttid_type'] = 6; // curr gain/loss
          $rec['coaid'] = $coaid_gain;
          $rec['detailnote'] = $rec['description'] . " AP#{$apcode} Gain/Loss on Currency";
          $curr_diff = $debet - ($v * $invoice_curr_rate);
          //echo "TAH:  $debet - ($v * $invoice_curr_rate) = $curr_diff <br>\n";
          if ($curr_diff > 0) $debet_diff = $curr_diff; //rugi
          else $credit_diff = $curr_diff;

          $rec['debet'] = $debet_diff;
          $rec['credit'] = abs($credit_diff);
          $rec['curr_rate'] = 1;
          $sqli[] = $base->db->getInsertSql($rsi,$rec);
          //PAU: jgn lupa reset!!!
          $rec['credit'] = 0;
	  $rec['gcid'] = $invoice_gcid;
          //baru A/P settlement 
          $rec['gttid_type'] = 1; //ap harus 1
          $rec['coaid'] = $coaid_debet;
          $rec['detailnote'] = $rec['description'] . " AP#{$apcode} GRN#{$grncode} PO#{$pocode}";
          $rec['debet'] = $debet - $curr_diff;
          $rec['debet_curr'] = $v;
          $rec['curr_rate'] = $payment_curr_rate;
          $sqli[] = $base->db->getInsertSql($rsi,$rec);
          
        }
        else
        {

          //A/P settlement
          $rec['gttid_type'] = 1; //ap harus 1
          $rec['coaid'] = $coaid_debet;
          $rec['detailnote'] = $rec['description'] . " AP#{$apcode} GRN#{$grncode} PO#{$pocode}";
          $rec['debet'] = $debet;
          $rec['curr_rate'] = 1;
      	  //BILA RUPIAH JGN DIISI DEBET_CURR NYA
          if ($invoice_gcid != 1)
          {
            $rec['debet_curr'] = $v;
	    $rec['gcid'] = $invoice_gcid;
          }
          else
          {
            $rec['debet_curr'] = 0;
          }

          $sqli[] = $base->db->getInsertSql($rsi,$rec);

        }

      }
      $total_debet += $debet;
			$total_debet_curr += $v;
      
    }

    //reset
    unset($rec['reff_id']);
    

    if($total_debet!=0)
    {
      if ($paytype==2)
      {
        #$desc = "Pembayaran A/P Supplier: {$supplier_name} ".' via GIRO/TRANSFER # '.$paycode .' TGL: '.$dp->isodate2date($paydate).' KET: '.$payket;
        $desc = "Pembayaran A/P Supplier: {$supplier_name} ".' via GIRO # '.$paycode .' TGL: '.$dp->isodate2date($paydate).' KET: '.$payket;
      }
      else if ($paytype==3)
      {
        $desc = "Pembayaran A/P Supplier: {$supplier_name} ".' via TRANSFER # '.$paycode .' TGL: '.$dp->isodate2date($paydate).' KET: '.$payket;
      }
      else
      {
        $desc = "Pembayaran A/P Supplier: {$supplier_name} ".' via CASH# '.$paycode .' TGL: '.$dp->isodate2date($paydate).' KET: '.$payket;
      }

      //echo "NAH: $total_debet";

      //bila ada PPH maka mengurangi bank ...
      if ($pph > 0)
      {
          $rec['coaid'] = $coaid_pph;
          $rec['debet'] = 0;
          $rec['debet_curr'] = 0;
          $rec['credit'] = $pph;
          $rec['credit_curr'] = 0;
          $rec['gttid_type'] = 2; //pph harus 2
          $rec['detailnote'] = $desc . ' (PPH23)';

          $sqli[] = $base->db->getInsertSql($rsi,$rec);

          $total_debet -= $pph;
      }

      //bila ada Pot maka mengurangi bank ...
      if ($pot > 0)
      {
          $coaid_pot = $base->dbGetOne("select coaid from gl_coa where default_account='MY_INCOME_PAYMENT'");
          $coaid_pot = $this->get_var('coa_potongan');
          if ($coaid_pot == '')
          {
            die('COA Pendapatan akibat potongan pembayaran tidak ditemukan.');
          }
    

          $rec['coaid'] = $coaid_pot;
          $rec['debet'] = 0;
          $rec['debet_curr'] = 0;
          $rec['credit'] = $pot;
          $rec['credit_curr'] = 0;
          $rec['gttid_type'] = 4; //potongan harus 4
          $rec['detailnote'] = $desc . ' (Potongan)';

          $sqli[] = $base->db->getInsertSql($rsi,$rec);
          $total_debet -= $pot;
      }

      //bila ada retur akan mengurangi payment
      $retid = $this->get_var('retid',array());
      
      if (count($retid) > 0)
      {
        //cari data outstanding retur
        $sql_retur = "SELECT (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS jml, a.kode_brg,
          SUM(-1 * vol*c.isikecil) AS qty --lawannya
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$coid}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
        GROUP BY (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END)
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        HAVING SUM(debet-credit) <> 0
          ";
        
        $sql_retur = "SELECT a.gltdid AS retid 
		,(CASE WHEN gttid_type=20 THEN '' ELSE a.other_code END) as no_faktur,
          format_id_date(a.trans_date) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS jml, a.kode_brg,
          SUM(vol*c.isikecil) AS qty,gttid_type,jml_retur
          
            FROM gl_transdetail a
            LEFT JOIN (SELECT SUM(debet-credit) as jml_retur, reff_id from gl_transdetail where gttid_type=20 group by reff_id) x on (x.reff_id=a.gltdid)
            , mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$coid}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
        GROUP BY retid
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        ,no_faktur,jml_retur 
        ,gttid_type, a.trans_date
        HAVING SUM(debet-credit) <> 0 AND coalesce(gttid_type,-1)<>20";


        $arr_ret = array();
        $rs_ret = $base->dbquery($sql_retur);
        while (!$rs_ret->EOF)
        {
          $arr_ret[$rs_ret->fields['retid']] = array(
            'tgl' => $rs_ret->fields['tgl'],
            'qty' => $rs_ret->fields['qty'],
            'nama_brg' => $rs_ret->fields['nama_brg'],
            'jml' => $rs_ret->fields['jml'],
            'kode_brg' => $rs_ret->fields['kode_brg'],
            'kode_satuan' => $rs_ret->fields['kode_satuan'],
          );
          $rs_ret->moveNext();
        }
        //$this->myprint_r($arr_ret);

        
        foreach ($retid as $idret=>$jmlret)
        {
          $rec['coaid'] = $coaid_retur;
          $rec['debet'] = 0;
          $rec['debet_curr'] = 0;
          $rec['credit'] = $arr_ret[$idret]['jml'];
          $rec['credit_curr'] = 0;
          $rec['gttid_type'] = 20; //retur harus 7, ceuk hasan mah 20
          $rec['detailnote'] = $desc . ' (Retur)';
          $rec['reff_id'] = $idret;
          $rec['kode_brg'] = $arr_ret[$idret]['kode_brg'];
          $rec['vol'] = -1*$arr_ret[$idret]['qty'];
          $rec['kode_satuan'] = $arr_ret[$idret]['kode_satuan'];
          $rec['other_date'] = $arr_ret[$idret]['tgl'];
          unset($rec['reff_date']);

          $sqli[] = $base->db->getInsertSql($rsi,$rec);
          $total_debet -= $jmlret;
        }
          unset ($rec['reff_id']);
          unset($rec['kode_brg']);
          unset($rec['vol']);
          unset($rec['kode_satuan']);
      }

      /********* BEGIN : INSERT ADDLESS by Rahmat 08-10-2020 - Adopsi BWCH Antasari *********/
      $paydb    = $paycr = $adles_ket = $adles = array();
      $paydb    = $this->get_var('paydb');
      $paycr    = $this->get_var('paycr');
      $adles_ket= $this->get_var('adles_ket');
      $coaid_al = $this->get_var('coaid_al');

      foreach($paydb as $k => $v)
      {
        if($v > 0 || $paycr[$k] > 0){
          //echo "<br>#$k #paydb=$v #paycr=".$paycr[$k]." #coa=".$coaid_al[$k]." #ket=".$adles_ket[$k];  
          if ($paytype==2)
          {
            $desc_al = "Pembayaran A/P Supplier: {$supplier_name} ".' via GIRO/TRANSFER # '.$paycode .' TGL: '.$dp->isodate2date($paydate).' KET: '.$adles_ket[$k];
          }
          else
          {
            $desc_al = "Pembayaran A/P Supplier: {$supplier_name} ".' via CASH# '.$paycode .' TGL: '.$dp->isodate2date($paydate).' KET: '.$adles_ket[$k];
          }

          $rec['coaid']       = $coaid_al[$k];
          $rec['debet']       = $v;
          $rec['debet_curr']  = 0;
          $rec['credit']      = $paycr[$k];
          $rec['credit_curr'] = 0;
          $rec['gttid']       = 28;
          $rec['gttid_type']  = 30; //addlees harus 30
          $rec['detailnote']  = $desc_al . ' (ADD/LESS)';
          $rec['reff_id']     = $k;
          $rec['other_text']  = $adles_ket[$k];

          $sqli[] = $base->db->getInsertSql($rsi,$rec);

          $total_debet += $v;
          $total_debet -= $paycr[$k];

          //reset
          unset($rec['coaid']);
          unset($rec['reff_id']);
          unset($rec['other_text']);
        }
        
      }
      /********* END : INSERT ADDLESS by Rahmat 08-10-2020 - Adopsi BWCH Antasari *********/
 
      //bile total < 0 ... error
      if ($total_debet < 0)
      {
        $base->db->RollbackTrans();
        $this->tpl = $base->getMessagePage($base->getLang('Potongan dan PPH tidak boleh melebihi total A/P.'.$base->kcfg['backh']));
        return;
      }

      //baru bank
      if ($paytype==2) //giro
      {
        if ($coaid_temp == '')
        {
          $base->db->RollbackTrans();
          $this->tpl = $base->getMessagePage($base->getLang('COA Bank untuk giro ctrl account tidak ada!.'.$base->kcfg['backh']));
          return;
        }
        $rec['coaid'] = $coaid_temp;
      }
      else
      {
        $rec['coaid'] = $coaid_credit;
      }
      $rec['detailnote'] = $desc . ' (BANK)';
      $rec['debet'] = 0;
      $rec['debet_curr'] = 0;
      $rec['gttid_type'] = 3; //bank harus 3
      $rec['credit'] = $total_debet;
      //bila rupiah jgn input
      if ($invoice_gcid != 1)      
        $rec['credit_curr'] = $total_debet_curr;
      else
        $rec['credit_curr'] = 0;
      $sqli[] = $base->db->getInsertSql($rsi,$rec);

    // payment type == Giro
    if ($paytype==2)
    {
      //add giro first ...
      $record = array();
      $record['giro_code'] = $this->get_var('paycode');
      $record['giro_due_date'] = $this->get_var('paydate');
      $record['giro_date'] = $this->get_var('paydate');
      $record['giro_desc'] = $this->get_var('payket');
      $record['bank_coid'] = $this->get_var('bank_id');
      $record['supplier_coid'] = $coid;
      $record['giro_value'] = $total_debet;
      $record['giro_status'] = 2;//assigned
      $record['gcid'] = 1;
      $record['curr_rate'] = 1;
      $record['create_id'] = $_SESSION['userdata']->pid;
      $record['modify_id'] = $_SESSION['userdata']->pid;

      $sql = "INSERT INTO gl_giro ( giro_code, giro_due_date, bank_coid, supplier_coid, giro_date, giro_desc, create_id, modify_id, giro_value, giro_status, gcid, curr_rate, cbiid ) 
        VALUES ( '{$record['giro_code']}', '{$record['giro_due_date']}', {$record['bank_coid']}, {$record['supplier_coid']}, '{$record['giro_date']}', '{$record['giro_desc']}', {$record['create_id']}, {$record['modify_id']}, {$record['giro_value']}, {$record['giro_status']}, {$record['gcid']}, {$record['curr_rate']},{$new_gltid} )";

      $sqli[] = $sql;

      //print_r($sql);exit;


    }

    }
	
    //$this->myprint_r($sqli);$base->db->rollbackTrans();exit;
    //print_r($sqli);
    
    $ret = $base->array_execute($sqli);
   
		if($base->db->debug){
			$base->db->RollbackTrans();
			die('DEBUG');
		}

    if ($ret == '') //ok
    {
      $base->db->CommitTrans();
      if ($cbiid == 0)
      {
        $cbiid = $new_gltid;
      }

			$get_reff_code = $base->dbGetOne("SELECT reff_code FROM gl_trans WHERE gltid = $new_gltid");
			$oks = $base->dbQuery("UPDATE gl_transdetail SET detailnote = detailnote||' '||'".$get_reff_code."' WHERE gltid = $new_gltid ");
      //$this->redirect("?mod=payment&cmd=list_payment&__submenu=6&".MYSID);
//      $this->redirect("?mod=payment&cmd=input_payment&__submenu=6&cbiid={$cbiid}&__submenu=6&".MYSID);
			echo "<script language='javascript'>
                      window.alert('Data Berhasil Disimpan');
                      window.location.replace('?mod=finance_ap&cmd=list_payment&$sid');
              </script>";
    }
    else //error
    {
      $base->db->RollbackTrans();
      $this->pesan = '<font color=red>'.$ret.'</font>';
      //$this->sub_input_payment($base);
			echo "<script language='javascript'>
                      window.alert('Data Gagal Disimpan');
                      window.location.replace('?mod=finance_ap&cmd=list_payment&$sid');
              </script>";
    }
  }/*}}}*/

  function sub_input_payment_act_OLD_6032012 ($base)/*{{{*/
  {
    //$this->myprint_r($this->P);
  
    //$base->db->debug = true;
    loadclass('dateparse');
   	$cbiid = $this->get_var('cbiid', 0);

    if ($this->get_var('subcmd') == 'delete') //DELETE ? langsung aja
    {
      //lock
      $base->db->soft_error = true;
      $base->db->beginTrans();
      $sql = "select * from global_setup where setup_group='lock' AND setup_name='ap_list_grn' FOR UPDATE";
      $rs_lock = $base->dbquery($sql);
      $sql = "UPDATE global_setup SET modify_id={$_SESSION['userdata']->pid}, modify_time=NOW(), setup_value='input_payment_act / DELETE'
         WHERE gsid={$rs_lock->fields['gsid']}" ; //untuk log saja
      $base->dbquery($sql);


      $sql = "SELECT * FROM gl_trans WHERE gltid=$cbiid";
      $rs = $base->dbquery($sql);
      if ($rs->EOF)
      {
        die('ID not found');
      }

      //TODO: check pencairan giro
      if ($rs->fields['other_id'] == 2)
      {
        $sql = "SELECT * FROM gl_giro WHERE cbiid=$cbiid";
        $rs = $base->dbquery($sql);
        if ($rs->fields['giro_status'] == 4)
        {
          $base->db->rollbackTrans();
          $this->tpl = $base->getMessagePage('Error User: Giro Sudah dicairkan. Cancel dulu pencairan giro tersebut, <br>
              setelah itu baru Anda dapat mengcancel payment ini!.
                                                <br>'.$base->kcfg['backh']);
          return;
        }
      }
      //check status ?
      if ($rs->fields['glstatus'] == 4)
      {
      }
      //
      $sqli = array();
      if ($rs->fields['is_posted'] == 't')
      {
      }

      //copy
      $sql = "INSERT INTO gl_trans_backup SELECT * FROM gl_trans WHERE gltid=$cbiid";
      $sqli[] = $sql;
      $sql = "INSERT INTO gl_transdetail_backup SELECT * FROM gl_transdetail WHERE gltid=$cbiid";
      $sqli[] = $sql;
      //update whois del ...
      $sqli[] = "UPDATE gl_transdetail_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$cbiid";
      $sqli[] = "UPDATE gl_trans_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$cbiid";
      //skip check
      $sqli[] = "UPDATE gl_transdetail SET is_fast_update='t' WHERE gltid=$cbiid";
      //update gl_summary
      $sqli[] = "UPDATE gl_trans SET is_fast_update='t',is_posted='f' WHERE gltid=$cbiid";
      //delete gl_giro
      $sqli[] = "DELETE FROM gl_giro WHERE cbiid=$cbiid";
      //delete
      $sql = "DELETE FROM gl_transdetail WHERE gltid=$cbiid";
      $sqli[] = $sql;
      $sql = "DELETE FROM gl_trans WHERE gltid=$cbiid";
      $sqli[] = $sql;

      //$this->myprint_r($sqli);exit;

      $ret = $base->array_execute($sqli);
      if ($ret != '')
      {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error DB:'.$ret.'
                                              <br>'.$base->kcfg['backh']);
        return;
      }
      else
      {
        $base->db->commitTrans();
        $this->tpl = $base->getMessagePage("OK. please wait..
            <script>location.replace('?mod=finance_ap&cmd=list_payment_detail&".MYSID."')</script>");
        return;
      }
    }
    //$ref_id = $this->get_var('ref_id'); 
    $cbidate = dateparse::iddate2isodate($this->get_var('cbidate'));
    $cbinote = $this->get_var('cbinote');

    $payket = $this->get_var('payket');
    $paycode = $this->get_var('paycode');
    $pph = $this->get_var('pph',0);
    $pot = $this->get_var('pot',0);
    $paytype = $this->get_var('paytype');
    $paydate = dateparse::iddate2isodate($this->get_var('paydate'));
    $bank_id = $this->get_var('bank_id',0);
    $coid = $this->get_var('coid');
    $rs = $base->dbQuery("SELECT nama_supp||' . '||kode_supp AS suppname, coaid_ap FROM mst_supplier WHERE coid=".intval($coid));
    $supplier_name = $rs->fields['suppname'];
    $coaid_debet = $rs->fields['coaid_ap'];
    $curr_rate = $this->get_var('curr', array());
	
    $gcid = intval($base->dbGetOne("SELECT b.curid 
      FROM gl_coa a 
      left join company0 b on a.coaid=b.reffid 
      WHERE b.is_bank=true and b.coid={$bank_id}"));    
    if ($gcid == 0) $gcid = 1;

    $sql = array();
    loadclass('dateparse');
    $dp = new dateparse;
    
    

    //preparation: lock data untuk update list grn di A/P !!!
    $base->db->soft_error = true;
    $base->db->beginTrans();
    $sql = "select * from global_setup where setup_group='lock' AND setup_name='ap_list_grn' FOR UPDATE";
    $rs_lock = $base->dbquery($sql);
    $sql = "UPDATE global_setup SET modify_id={$_SESSION['userdata']->pid}, modify_time=NOW(), setup_value='input_payment_act'
       WHERE gsid={$rs_lock->fields['gsid']}" ; //untuk log saja
    $base->dbquery($sql);

 
    //update invoice
    $rec = array();
    $rec['modify_id'] = $_SESSION['userdata']->pid;
    $rec['modify_time'] = date('Y-m-d H:i:s');
	
    if ($paydate=="")
    {
      $this->pesan = "<br><font color=red>Tanggal Pembayaran belum diisi</font>";
      return $this->sub_input_payment($base);
    }

    //$this->myprint_r($this->P);
    //$this->myprint_r($this->Q);

    $rec = array();
    $rec['modify_id'] = $_SESSION['userdata']->pid;
    $rec['modify_time'] = date('Y-m-d H:i:s');
    $rec['coid'] = $coid;
    $rec['trans_date'] = $cbidate;
    $rec['other_date'] = $paydate;
    $rec['other_code'] = $payket;
    $rec['recurring_note'] = $cbinote;
    $rec['log_data'] = $payket;
    $rec['glstatus'] = 2;
    $rec['is_posted'] = 'f';
    $rec['description'] = "Pembayaran A/P Supplier: {$supplier_name} ".$cbinote;
    $rec['gcid'] = $gcid;
    $rec['gttid'] = 28;
    $rec['other_id'] = $paytype;
    $rec['reff_id'] = $bank_id;


    $sqli = array();
    //header
    if($cbiid == 0) 
    {
      $new_gltid = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
      $rec['gltid'] = $new_gltid;
      if ($pot > 0)
      {
        $rec['other_value'] = $pot;
      }
      if ($pph > 0)
      {
        $rec['other_data'] = $pph;
      }
      $rec['other_text'] = $paycode;
      //gl_trans
      $sql = "SELECT * FROM gl_trans WHERE 1=2";
      $rsi = $base->dbquery($sql);
      $rec['create_id'] = $_SESSION['userdata']->pid;
      $sqli[] = $base->db->getInsertSQL($rsi,$rec);
      unset($rec['other_value']);
      unset($rec['other_data']);
      unset($rec['other_text']);

    } 
    else
    {
      $new_gltid = $cbiid;
      $cbistatus = $this->get_var('cbistatus');
      if($cbistatus == 1) $cbistatus = 2;
      else $cbistatus = $cbistatus;

      //tarik data standard
      $sql = "SELECT * FROM gl_trans WHERE gltid=$cbiid";
      $rsi = $base->dbquery($sql);

      //check: yang sudah di approve tidak bisa di update
      if ($rsi->fields['glstatus'] == 4 || $rs->fields['is_posted'] == 't')
      {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage($base->getLang('Error User: Payment yang sudah di approved tidak bisa di update...'.
              $base->kcfg['backh']));
        return;
      }

      //todo: check giro blom di cairkan ...

      $bank_id = $this->get_var('bank_id',$rsi->fields['reff_id']);
      $rec['reff_id'] = $bank_id;
      $coid = $this->get_var('coid',$rsi->fields['coid']);
      $rec['coid'] = $coid;
      $rs = $base->dbQuery("SELECT nama_supp||' . '||kode_supp AS suppname, coaid_ap FROM mst_supplier WHERE coid=".intval($coid));
      $supplier_name = $rs->fields['suppname'];
      $coaid_debet = $rs->fields['coaid_ap'];

      /**
      $sqli[] = "UPDATE cashbank_inout SET payket='{$payket}',paycode='{$paycode}',
        paydate='$paydate', paytype=$paytype,cbistatus=".
        $cbistatus.", cbinote='Pembayaran A/P Supplier: {$supplier_name} ".$cbinote."',cbidate='".$cbidate.
        "',modify_id=".$_SESSION['userdata']->pid.",modify_time='".date('Y-m-d H:i:s').
        "',bank_id={$bank_id},pph=$pph,pot=$pot WHERE cbiid=".$cbiid;
      **/
      $rec['gltid'] = $cbiid;

      //TODO: apply curr_rate to pot and pph
      if ($pot > 0)
      {
        $rec['other_value'] = $pot;
      }
      if ($pph > 0)
      {
        $rec['other_data'] = $pph;
      }
      $rec['other_text'] = $paycode;
      $sqli[] = $base->db->getUpdateSQL($rsi,$rec);
      unset($rec['other_value']);
      unset($rec['other_data']);
      unset($rec['other_text']);
      $rec['create_id'] = $_SESSION['userdata']->pid;

      //del detail
      $sqli[] = "DELETE FROM gl_transdetail WHERE gltid=$cbiid";

      // Reset assigned GIRO
      $sqli[] = "DELETE FROM gl_giro where cbiid=$cbiid";
    }		

    //COAID BANK
    $rs_coaid_credit = $base->dbquery("SELECT reffid,coterm FROM company0 WHERE is_bank='t' AND coid=".$bank_id);
    $coaid_credit = $rs_coaid_credit->fields['reffid'];
    $coaid_temp = $rs_coaid_credit->fields['coterm'];
    if ($coaid_credit == '')
    {
      die("COA Bank tidak ditemukan");
    }
    //COAID PPH
    $coaid_pph = $base->dbGetOne("select coaid from gl_coa where default_account='MY_PIUTANG_PPH_23'");
    if ($coaid_pph == '')
    {
      die('COA PPH 23 tidak ditemukan.');
    }
    //cari coaid return inventory
    $sqltmp = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
    $coaid_retur = intval($base->dbGetOne($sqltmp));

    
    $pay = array();
    $pay = $this->get_var('pay');
    //$pay = $this->P['pay'];;
		$pay2 = array();
		$pay2 = $this->get_var('pay2');
		$curr = array();
		$curr = $this->get_var('curr');
		if (!is_array($pay))
    {
      $this->pesan = "<br><font color=red>Tidak ada item Pembayaran</font>";
      return $this->sub_input_payment($base);
    }

    //cari outstanding per suplier ini
    $outs = array();
    $sqladd = '0';
    foreach ($pay as $k=>$v)
    {
      $sqladd .= ",$k";
    }
    $sql = "SELECT
       (CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END) AS gaaid
        ,(SUM(CASE WHEN c.gltid NOT IN ($cbiid) THEN (credit-debet) ELSE 0 END)) AS sisa
        ,(SUM(CASE WHEN c.gltid NOT IN ($cbiid) THEN (credit_curr-debet_curr) ELSE 0 END)) AS sisa_curr
                from gl_transdetail c
                where c.gttid IN (6,28)
                AND (CASE WHEN c.gttid=6 THEN c.gttid_type=6 ELSE c.gttid_type=1 END)
                AND (CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END) IN ($sqladd)
                GROUP BY (CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END),c.gcid,c.coaid";
    $rsc = $base->dbquery($sql);
    while (!$rsc->EOF)
    {
      $outs[$rsc->fields['gaaid']] = $rsc->fields['sisa'];
      $outs_curr[$rsc->fields['gaaid']] = $rsc->fields['sisa_curr'];
      $rsc->moveNext();
    }

    //TODO: bila currency payment sama dgn currency invoice

    //cari coaid curr gain/loss
    $sqlc = "SELECT coaid FROM gl_coa WHERE default_account='MY_CURRENCY_GAIN'";
    $coaid_gain = $base->dbGetOne($sqlc);

    $rsi = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");;
    $total_debet=0;
		$total_debet_curr=0;
    //$this->my_print_r($pay2);
    //$this->my_print_r($pay);
    //$this->my_print_r($curr);
		foreach($pay as $k=>$v)
    {
      if($k==0)continue;
      /*
      $sqlt_old = "SELECT a.gcid,b.xrate,format_apcode(a.ref_id,a.mydate,a.gaaid) AS apcode, a.mynote ,a.ref_text
        FROM gl_ap_ar a
        LEFT JOIN gl_curr_rate b ON (a.gcid=b.gcid AND DATE(NOW()) between date(b.from_date) and date(b.until_date))
        WHERE a.gaaid=$k";
      $sqlt_old = "SELECT a.gcid, b.xrate, a.reff_code AS apcode, a.log_data AS mynote, a.other_code AS ref_text,
                a.reff_date AS duedate
               FROM gl_transdetail a
               LEFT JOIN gl_curr_rate b ON (a.gcid=b.gcid AND DATE(NOW()) between date(b.from_date) and date(b.until_date))
        WHERE a.gltid=$k LIMIT 1";
      */

      //cari gcid invoice
      $sqlt = "SELECT a.gcid, a.curr_rate as xrate, a.reff_code AS apcode, a.log_data AS mynote, a.other_code AS ref_text,
                a.reff_date AS duedate
               FROM gl_transdetail a
        WHERE a.gltid=$k LIMIT 1";
      //echo $sqlt;

      $rst = $base->dbQuery($sqlt);
      $invoice_gcid = $rst->fields['gcid'];
      $invoice_curr_rate = $rst->fields['xrate'];
      //hack
      if ($invoice_curr_rate > 1000000)
        $invoice_curr_rate = $invoice_curr_rate/1000;
      $apcode = $rst->fields['apcode'];
      $mynote = $rst->fields['mynote'];
      $ref_text = $rst->fields['ref_text'];
      $duedate = $rst->fields['duedate'];
      
      $my_curr_rate = $this->get_currency_rate($base,$invoice_gcid,$cbidate);
      if ($my_curr_rate == '')
      {
        $curr = $base->dbGetOne('SELECT isocode FROM gl_currency WHERE gcid='.$invoice_gcid);
        die("WARNING: Currency rate untuk $curr blm di buat pada ($cbidate) ".$base->kcfg['backh'] );
      }
      //echo "KUMAHA: $invoice_gcid != 1 && $invoice_gcid==$gcid $v::{$rst->fields['xrate']}::{$pay2[$k]} invoice_curr_rate=$invoice_curr_rate <br>\n";
      /*
      if ($invoice_gcid<>1 && $invoice_gcid==$gcid)
      {
        $debet = $v * $rst->fields['xrate'];
      }
      else
      {
        $debet = $pay2[$k];
      }
      */
      //PAU: revisi bila invoice dan payment pake selain rupiah
      if ($invoice_gcid<>1 && $invoice_gcid==$gcid)
      {
        $pay2[$k] = $v * $invoice_curr_rate;
      }

      $debet = $pay2[$k];

      $payment_curr_rate = $curr_rate[$k];

      $debet_diff = 0;
      $credit_diff = 0;
      $rec['debet'] = 0;
      $rec['credit'] = 0;
      $rec['debet_curr'] = 0;
      $rec['credit_curr'] = 0;
      $rec['other_text'] = $ref_text;
      $rec['other_code'] = $apcode;
      $rec['reff_date'] = $duedate;
      $rec['reff_id'] = $k;

      if ($debet != 0 || $v != 0) //Hutang Usaha
      {

        //quick check: tdk boleh melebihi outstanding
        if ($invoice_gcid != 1) //invoice bkn rupiah
        {
          if ($outs_curr[$k] < $v)
          {
            $base->db->rollbackTrans();
            $sql = "SELECT coalesce(reff_code,'')||' / PO: '||coalesce(other_reff_code,'') FROM gl_transdetail WHERE gltdid=$k";
            $reff_code = $base->dbGetOne($sql);
            $this->tpl = $base->getMessagePage($base->getLang('User Error: nilai payment ('.$v.') tidak boleh melebihi outstanding ('.$outs_curr[$k].') untuk A/P: '. $reff_code . '<br>'.$base->kcfg['backh']));
            return;
          }
        }
        else //rupiah
        {
          if ($outs[$k] < $debet)
          {
            $base->db->rollbackTrans();
            $sql = "SELECT coalesce(reff_code,'')||' / PO: '||coalesce(other_reff_code,'') FROM gl_transdetail WHERE gltdid=$k";
            $reff_code = $base->dbGetOne($sql);
            $this->tpl = $base->getMessagePage($base->getLang('User Error: nilai payment ('.$debet.') tidak boleh melebihi outstanding ('.$outs[$k].') untuk gltdid:'. $k . ' AP: '. $reff_code . '<br>'.$base->kcfg['backh']));
            return;
          }
        }

          //echo "DEBET=$debet v=$v <br>\n";
        //bila perbedaan curr
        if (($invoice_gcid <> $gcid) && ($invoice_gcid != 1) && ($invoice_curr_rate <> ($debet/$v)))
        {
          $rec['gttid_type'] = 6; // curr gain/loss
          $rec['coaid'] = $coaid_gain;
          $rec['detailnote'] = $rec['description'] . " AP#{$apcode} Gain/Loss on Currency";
          $curr_diff = $debet - ($v * $invoice_curr_rate);
          //echo "TAH:  $debet - ($v * $invoice_curr_rate) = $curr_diff <br>\n";
          if ($curr_diff > 0) $debet_diff = $curr_diff; //rugi
          else $credit_diff = $curr_diff;

          $rec['debet'] = $debet_diff;
          $rec['credit'] = abs($credit_diff);
          $rec['curr_rate'] = 1;
          $sqli[] = $base->db->getInsertSql($rsi,$rec);
          //PAU: jgn lupa reset!!!
          $rec['credit'] = 0;

          //baru A/P settlement 
          $rec['gttid_type'] = 1; //ap harus 1
          $rec['coaid'] = $coaid_debet;
          $rec['detailnote'] = $rec['description'] . " AP#{$apcode}";
          $rec['debet'] = $debet - $curr_diff;
          $rec['debet_curr'] = $v;
          $rec['curr_rate'] = $payment_curr_rate;
          $sqli[] = $base->db->getInsertSql($rsi,$rec);
          
        }
        else
        {

          //A/P settlement
          $rec['gttid_type'] = 1; //ap harus 1
          $rec['coaid'] = $coaid_debet;
          $rec['detailnote'] = $rec['description'] . " AP#{$apcode}";
          $rec['debet'] = $debet;
          $rec['curr_rate'] = 1;
      	  //BILA RUPIAH JGN DIISI DEBET_CURR NYA
          if ($invoice_gcid != 1)
          {
            $rec['debet_curr'] = $v;
          }
          else
          {
            $rec['debet_curr'] = 0;
          }

          $sqli[] = $base->db->getInsertSql($rsi,$rec);

        }

      }
      $total_debet += $debet;
			$total_debet_curr += $v;
      
    }

    //reset
    unset($rec['reff_id']);
    

    if($total_debet!=0)
    {
      if ($paytype==2)
      {
        $desc = "Pembayaran A/P Supplier: {$supplier_name} ".' via GIRO/TRANSFER # '.$paycode .' TGL: '.$dp->isodate2date($paydate).' KET: '.$payket;
      }
      else
      {
        $desc = "Pembayaran A/P Supplier: {$supplier_name} ".' via CASH# '.$paycode .' TGL: '.$dp->isodate2date($paydate).' KET: '.$payket;
      }

      //echo "NAH: $total_debet";

      //bila ada PPH maka mengurangi bank ...
      if ($pph > 0)
      {
          $rec['coaid'] = $coaid_pph;
          $rec['debet'] = 0;
          $rec['debet_curr'] = 0;
          $rec['credit'] = $pph;
          $rec['credit_curr'] = 0;
          $rec['gttid_type'] = 2; //pph harus 2
          $rec['detailnote'] = $desc . ' (PPH23)';

          $sqli[] = $base->db->getInsertSql($rsi,$rec);

          $total_debet -= $pph;
      }

      //bila ada Pot maka mengurangi bank ...
      if ($pot > 0)
      {
          $coaid_pot = $base->dbGetOne("select coaid from gl_coa where default_account='MY_INCOME_PAYMENT'");
          if ($coaid_pot == '')
          {
            die('COA Pendapatan akibat potongan pembayaran tidak ditemukan.');
          }
    

          $rec['coaid'] = $coaid_pot;
          $rec['debet'] = 0;
          $rec['debet_curr'] = 0;
          $rec['credit'] = $pot;
          $rec['credit_curr'] = 0;
          $rec['gttid_type'] = 4; //potongan harus 4
          $rec['detailnote'] = $desc . ' (Potongan)';

          $sqli[] = $base->db->getInsertSql($rsi,$rec);
          $total_debet -= $pot;
      }

      //bila ada retur akan mengurangi payment
      $retid = $this->get_var('retid',array());
      
      if (count($retid) > 0)
      {
        //cari data outstanding retur
        $sql_retur = "SELECT (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS jml, a.kode_brg,
          SUM(-1 * vol*c.isikecil) AS qty --lawannya
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$coid}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
        GROUP BY (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END)
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        HAVING SUM(debet-credit) <> 0
          ";


        $arr_ret = array();
        $rs_ret = $base->dbquery($sql_retur);
        while (!$rs_ret->EOF)
        {
          $arr_ret[$rs_ret->fields['retid']] = array(
            'tgl' => $rs_ret->fields['tgl'],
            'qty' => $rs_ret->fields['qty'],
            'nama_brg' => $rs_ret->fields['nama_brg'],
            'jml' => $rs_ret->fields['jml'],
            'kode_brg' => $rs_ret->fields['kode_brg'],
            'kode_satuan' => $rs_ret->fields['kode_satuan'],
          );
          $rs_ret->moveNext();
        }
        //$this->myprint_r($arr_ret);

        
        foreach ($retid as $idret=>$jmlret)
        {
          $rec['coaid'] = $coaid_retur;
          $rec['debet'] = 0;
          $rec['debet_curr'] = 0;
          $rec['credit'] = $arr_ret[$idret]['jml'];
          $rec['credit_curr'] = 0;
          $rec['gttid_type'] = 7; //retur harus 7
          $rec['detailnote'] = $desc . ' (Retur)';
          $rec['reff_id'] = $idret;
          $rec['kode_brg'] = $arr_ret[$idret]['kode_brg'];
          $rec['vol'] = $arr_ret[$idret]['qty'];
          $rec['kode_satuan'] = $arr_ret[$idret]['kode_satuan'];
          $rec['other_date'] = $arr_ret[$idret]['tgl'];
          unset($rec['reff_date']);

          $sqli[] = $base->db->getInsertSql($rsi,$rec);
          $total_debet -= $jmlret;
        }
          unset ($rec['reff_id']);
          unset($rec['kode_brg']);
          unset($rec['vol']);
          unset($rec['kode_satuan']);
      }
 
      //bile total < 0 ... error
      if ($total_debet < 0)
      {
        $base->db->RollbackTrans();
        $this->tpl = $base->getMessagePage($base->getLang('Potongan dan PPH tidak boleh melebihi total A/P.'.$base->kcfg['backh']));
        return;
      }

      //baru bank
      if ($paytype==2) //giro
      {
        if ($coaid_temp == '')
        {
          $base->db->RollbackTrans();
          $this->tpl = $base->getMessagePage($base->getLang('COA Bank untuk giro ctrl account tidak ada!.'.$base->kcfg['backh']));
          return;
        }
        $rec['coaid'] = $coaid_temp;
      }
      else
      {
        $rec['coaid'] = $coaid_credit;
      }
      $rec['detailnote'] = $desc . ' (BANK)';
      $rec['debet'] = 0;
      $rec['debet_curr'] = 0;
      $rec['gttid_type'] = 3; //bank harus 3
      $rec['credit'] = $total_debet;
      //bila rupiah jgn input
      if ($invoice_gcid != 1)      
        $rec['credit_curr'] = $total_debet_curr;
      else
        $rec['credit_curr'] = 0;
      $sqli[] = $base->db->getInsertSql($rsi,$rec);

    // payment type == Giro
    if ($paytype==2)
    {
      //add giro first ...
      $record = array();
      $record['giro_code'] = $this->get_var('paycode');
      $record['giro_due_date'] = $this->get_var('paydate');
      $record['giro_date'] = $this->get_var('paydate');
      $record['giro_desc'] = $this->get_var('payket');
      $record['bank_coid'] = $this->get_var('bank_id');
      $record['supplier_coid'] = $coid;
      $record['giro_value'] = $total_debet;
      $record['giro_status'] = 2;//assigned
      $record['gcid'] = 1;
      $record['curr_rate'] = 1;
      $record['create_id'] = $_SESSION['userdata']->pid;
      $record['modify_id'] = $_SESSION['userdata']->pid;

      $sql = "INSERT INTO gl_giro ( giro_code, giro_due_date, bank_coid, supplier_coid, giro_date, giro_desc, create_id, modify_id, giro_value, giro_status, gcid, curr_rate, cbiid ) 
        VALUES ( '{$record['giro_code']}', '{$record['giro_due_date']}', {$record['bank_coid']}, {$record['supplier_coid']}, '{$record['giro_date']}', '{$record['giro_desc']}', {$record['create_id']}, {$record['modify_id']}, {$record['giro_value']}, {$record['giro_status']}, {$record['gcid']}, {$record['curr_rate']},{$new_gltid} )";

      $sqli[] = $sql;

      //print_r($sql);exit;


    }

    }
	
    //$this->myprint_r($sqli);$base->db->rollbackTrans();exit;
    //print_r($sqli);
    
    $ret = $base->array_execute($sqli);
    
    if ($ret == '') //ok
    {
      $base->db->CommitTrans();
      if ($cbiid == 0)
      {
        $cbiid = $new_gltid;
      }
      //$this->redirect("?mod=payment&cmd=list_payment&__submenu=6&".MYSID);
      $this->redirect("?mod=payment&cmd=input_payment&__submenu=6&cbiid={$cbiid}&__submenu=6&".MYSID);
    }
    else //error
    {
      $base->db->RollbackTrans();
      $this->pesan = '<font color=red>'.$ret.'</font>';
      $this->sub_input_payment($base);
    }
  }/*}}}*/

  function sub_input_payment_act_rename_by_yahya ($base)/*{{{*/
  {
    //$this->myprint_r($this->P);
    //$base->db->debug = true;
    loadclass('dateparse');
   	$cbiid = $this->get_var('cbiid', 0);

    if ($this->get_var('subcmd') == 'delete') //DELETE ? langsung aja
    {
      //lock
      $base->db->soft_error = true;
      $base->db->beginTrans();
      $sql = "select * from global_setup where setup_group='lock' AND setup_name='ap_list_grn' FOR UPDATE";
      $rs_lock = $base->dbquery($sql);
      $sql = "UPDATE global_setup SET modify_id={$_SESSION['userdata']->pid}, modify_time=NOW(), setup_value='input_payment_act / DELETE'
         WHERE gsid={$rs_lock->fields['gsid']}" ; //untuk log saja
      $base->dbquery($sql);


      $sql = "SELECT * FROM gl_trans WHERE gltid=$cbiid";
      $rs = $base->dbquery($sql);
      if ($rs->EOF)
      {
        die('ID not found');
      }

      //TODO: check pencairan giro
      if ($rs->fields['other_id'] == 2)
      {
        $sql = "SELECT * FROM gl_giro WHERE cbiid=$cbiid";
        $rs = $base->dbquery($sql);
        if ($rs->fields['giro_status'] == 4)
        {
          $base->db->rollbackTrans();
          $this->tpl = $base->getMessagePage('Error User: Giro Sudah dicairkan. Cancel dulu pencairan giro tersebut, <br>
              setelah itu baru Anda dapat mengcancel payment ini!.
                                                <br>'.$base->kcfg['backh']);
          return;
        }
      }
      //check status ?
      if ($rs->fields['glstatus'] == 4)
      {
      }
      //
      $sqli = array();
      if ($rs->fields['is_posted'] == 't')
      {
      }

      //copy
      $sql = "INSERT INTO gl_trans_backup SELECT * FROM gl_trans WHERE gltid=$cbiid";
      $sqli[] = $sql;
      $sql = "INSERT INTO gl_transdetail_backup SELECT * FROM gl_transdetail WHERE gltid=$cbiid";
      $sqli[] = $sql;
      //update whois del ...
      $sqli[] = "UPDATE gl_transdetail_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$cbiid";
      $sqli[] = "UPDATE gl_trans_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$cbiid";
      //skip check
      $sqli[] = "UPDATE gl_transdetail SET is_fast_update='t' WHERE gltid=$cbiid";
      //update gl_summary
      $sqli[] = "UPDATE gl_trans SET is_fast_update='t',is_posted='f' WHERE gltid=$cbiid";
      //delete gl_giro
      $sqli[] = "DELETE FROM gl_giro WHERE cbiid=$cbiid";
      //delete
      $sql = "DELETE FROM gl_transdetail WHERE gltid=$cbiid";
      $sqli[] = $sql;
      $sql = "DELETE FROM gl_trans WHERE gltid=$cbiid";
      $sqli[] = $sql;

      //$this->myprint_r($sqli);exit;

      $ret = $base->array_execute($sqli);
      if ($ret != '')
      {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error DB:'.$ret.'
                                              <br>'.$base->kcfg['backh']);
        return;
      }
      else
      {
        $base->db->commitTrans();
        $this->tpl = $base->getMessagePage("OK. please wait..
            <script>location.replace('?mod=finance_ap&cmd=list_payment_detail&".MYSID."')</script>");
        return;
      }
    }
    //$ref_id = $this->get_var('ref_id'); 
    $cbidate = dateparse::iddate2isodate($this->get_var('cbidate'));
    $cbinote = $this->get_var('cbinote');

    $payket = $this->get_var('payket');
    $paycode = $this->get_var('paycode');
    $pph = $this->get_var('pph',0);
    $pot = $this->get_var('pot',0);
    $paytype = $this->get_var('paytype');
    $paydate = dateparse::iddate2isodate($this->get_var('paydate'));
    $bank_id = $this->get_var('bank_id',0);
    $coid = $this->get_var('coid');
    $rs = $base->dbQuery("SELECT nama_supp||' . '||kode_supp AS suppname, coaid_ap FROM mst_supplier WHERE coid=".intval($coid));
    $supplier_name = $rs->fields['suppname'];
    $coaid_debet = $rs->fields['coaid_ap'];
	
    $gcid = intval($base->dbGetOne("SELECT b.curid 
      FROM gl_coa a 
      left join company0 b on a.coaid=b.reffid 
      WHERE b.is_bank=true and b.coid={$bank_id}"));    
    if ($gcid == 0) $gcid = 1;

    $sql = array();
    loadclass('dateparse');
    $dp = new dateparse;


    //preparation: lock data untuk update list grn di A/P !!!
    $base->db->soft_error = true;
    $base->db->beginTrans();
    $sql = "select * from global_setup where setup_group='lock' AND setup_name='ap_list_grn' FOR UPDATE";
    $rs_lock = $base->dbquery($sql);
    $sql = "UPDATE global_setup SET modify_id={$_SESSION['userdata']->pid}, modify_time=NOW(), setup_value='input_payment_act'
       WHERE gsid={$rs_lock->fields['gsid']}" ; //untuk log saja
    $base->dbquery($sql);

 
    //update invoice
    $rec = array();
    $rec['modify_id'] = $_SESSION['userdata']->pid;
    $rec['modify_time'] = date('Y-m-d H:i:s');
	
    if ($paydate=="")
    {
      $this->pesan = "<br><font color=red>Tanggal Pembayaran belum diisi</font>";
      return $this->sub_input_payment($base);
    }

    //$this->myprint_r($this->P);
    //$this->myprint_r($this->Q);

    $rec = array();
    $rec['modify_id'] = $_SESSION['userdata']->pid;
    $rec['modify_time'] = date('Y-m-d H:i:s');
    $rec['coid'] = $coid;
    $rec['trans_date'] = $cbidate;
    $rec['other_date'] = $paydate;
    $rec['other_code'] = $payket;
    $rec['recurring_note'] = $cbinote;
    $rec['log_data'] = $payket;
    $rec['glstatus'] = 2;
    $rec['is_posted'] = 'f';
    $rec['description'] = "Pembayaran A/P Supplier: {$supplier_name} ".$cbinote;
    $rec['gcid'] = $gcid;
    $rec['gttid'] = 28;
    $rec['other_id'] = $paytype;
    $rec['reff_id'] = $bank_id;


    $sqli = array();
    //header
    if($cbiid == 0) 
    {
      $new_gltid = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
      $rec['gltid'] = $new_gltid;
      if ($pot > 0)
      {
        $rec['other_value'] = $pot;
      }
      if ($pph > 0)
      {
        $rec['other_data'] = $pph;
      }
      $rec['other_text'] = $paycode;
      //gl_trans
      $sql = "SELECT * FROM gl_trans WHERE 1=2";
      $rsi = $base->dbquery($sql);
      $rec['create_id'] = $_SESSION['userdata']->pid;
      $sqli[] = $base->db->getInsertSQL($rsi,$rec);
      unset($rec['other_value']);
      unset($rec['other_data']);
      unset($rec['other_text']);

    } 
    else
    {
      $new_gltid = $cbiid;
      $cbistatus = $this->get_var('cbistatus');
      if($cbistatus == 1) $cbistatus = 2;
      else $cbistatus = $cbistatus;

      //tarik data standard
      $sql = "SELECT * FROM gl_trans WHERE gltid=$cbiid";
      $rsi = $base->dbquery($sql);

      //check: yang sudah di approve tidak bisa di update
      if ($rsi->fields['glstatus'] == 4 || $rs->fields['is_posted'] == 't')
      {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage($base->getLang('Error User: Payment yang sudah di approved tidak bisa di update...'.
              $base->kcfg['backh']));
        return;
      }

      //todo: check giro blom di cairkan ...

      $bank_id = $this->get_var('bank_id',$rsi->fields['reff_id']);
      $rec['reff_id'] = $bank_id;
      $coid = $this->get_var('coid',$rsi->fields['coid']);
      $rec['coid'] = $coid;
      $rs = $base->dbQuery("SELECT nama_supp||' . '||kode_supp AS suppname, coaid_ap FROM mst_supplier WHERE coid=".intval($coid));
      $supplier_name = $rs->fields['suppname'];
      $coaid_debet = $rs->fields['coaid_ap'];

      /**
      $sqli[] = "UPDATE cashbank_inout SET payket='{$payket}',paycode='{$paycode}',
        paydate='$paydate', paytype=$paytype,cbistatus=".
        $cbistatus.", cbinote='Pembayaran A/P Supplier: {$supplier_name} ".$cbinote."',cbidate='".$cbidate.
        "',modify_id=".$_SESSION['userdata']->pid.",modify_time='".date('Y-m-d H:i:s').
        "',bank_id={$bank_id},pph=$pph,pot=$pot WHERE cbiid=".$cbiid;
      **/
      $rec['gltid'] = $cbiid;

      //TODO: apply curr_rate to pot and pph
      if ($pot > 0)
      {
        $rec['other_value'] = $pot;
      }
      if ($pph > 0)
      {
        $rec['other_data'] = $pph;
      }
      $rec['other_text'] = $paycode;
      $sqli[] = $base->db->getUpdateSQL($rsi,$rec);
      unset($rec['other_value']);
      unset($rec['other_data']);
      unset($rec['other_text']);
      $rec['create_id'] = $_SESSION['userdata']->pid;

      //del detail
      $sqli[] = "DELETE FROM gl_transdetail WHERE gltid=$cbiid";

      // Reset assigned GIRO
      $sqli[] = "DELETE FROM gl_giro where cbiid=$cbiid";
    }		

    //COAID BANK
    $rs_coaid_credit = $base->dbquery("SELECT reffid,coterm FROM company0 WHERE is_bank='t' AND coid=".$bank_id);
    $coaid_credit = $rs_coaid_credit->fields['reffid'];
    $coaid_temp = $rs_coaid_credit->fields['coterm'];
    if ($coaid_credit == '')
    {
      die("COA Bank tidak ditemukan");
    }
    //COAID PPH
    $coaid_pph = $base->dbGetOne("select coaid from gl_coa where default_account='MY_PIUTANG_PPH_23'");
    if ($coaid_pph == '')
    {
      die('COA PPH 23 tidak ditemukan.');
    }
    //cari coaid return inventory
    $sqltmp = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
    $coaid_retur = intval($base->dbGetOne($sqltmp));

    
    $pay = array();
    $pay = $this->get_var('pay');
    //$pay = $this->P['pay'];;
		$pay2 = array();
		$pay2 = $this->get_var('pay2');
		$curr = array();
		$curr = $this->get_var('curr');
		if (!is_array($pay))
    {
      $this->pesan = "<br><font color=red>Tidak ada item Pembayaran</font>";
      return $this->sub_input_payment($base);
    }

    //cari outstanding per suplier ini
    $outs = array();
    $sqladd = '0';
    foreach ($pay as $k=>$v)
    {
      $sqladd .= ",$k";
    }
    $sql = "SELECT
       (CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END) AS gaaid
        ,(SUM(CASE WHEN c.gltid NOT IN ($cbiid) THEN (credit-debet) ELSE 0 END)) AS sisa
        ,(SUM(CASE WHEN c.gltid NOT IN ($cbiid) THEN (credit_curr-debet_curr) ELSE 0 END)) AS sisa_curr
                from gl_transdetail c
                where c.gttid IN (6,28)
                AND (CASE WHEN c.gttid=6 THEN c.gttid_type=6 ELSE c.gttid_type=1 END)
                AND (CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END) IN ($sqladd)
                GROUP BY (CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END),c.gcid,c.coaid";
    $rsc = $base->dbquery($sql);
    while (!$rsc->EOF)
    {
      $outs[$rsc->fields['gaaid']] = $rsc->fields['sisa'];
      $outs_curr[$rsc->fields['gaaid']] = $rsc->fields['sisa_curr'];
      $rsc->moveNext();
    }

    //TODO: bila currency payment sama dgn currency invoice

    //cari coaid curr gain/loss
    $sqlc = "SELECT coaid FROM gl_coa WHERE default_account='MY_CURRENCY_GAIN'";
    $coaid_gain = $base->dbGetOne($sqlc);

    $rsi = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");;
    $total_debet=0;
		$total_debet_curr=0;
    //$this->my_print_r($pay2);
    //$this->my_print_r($pay);
    //$this->my_print_r($curr);
		foreach($pay as $k=>$v)
    {
      if($k==0)continue;
      /*
      $sqlt_old = "SELECT a.gcid,b.xrate,format_apcode(a.ref_id,a.mydate,a.gaaid) AS apcode, a.mynote ,a.ref_text
        FROM gl_ap_ar a
        LEFT JOIN gl_curr_rate b ON (a.gcid=b.gcid AND DATE(NOW()) between date(b.from_date) and date(b.until_date))
        WHERE a.gaaid=$k";
      $sqlt_old = "SELECT a.gcid, b.xrate, a.reff_code AS apcode, a.log_data AS mynote, a.other_code AS ref_text,
                a.reff_date AS duedate
               FROM gl_transdetail a
               LEFT JOIN gl_curr_rate b ON (a.gcid=b.gcid AND DATE(NOW()) between date(b.from_date) and date(b.until_date))
        WHERE a.gltid=$k LIMIT 1";
      */

      //cari gcid invoice
      $sqlt = "SELECT a.gcid, a.curr_rate as xrate, a.reff_code AS apcode, a.log_data AS mynote, a.other_code AS ref_text,
                a.reff_date AS duedate
               FROM gl_transdetail a
        WHERE a.gltid=$k LIMIT 1";
      //echo $sqlt;

      $rst = $base->dbQuery($sqlt);
      $invoice_gcid = $rst->fields['gcid'];
      $invoice_curr_rate = $rst->fields['xrate'];
      //hack
      if ($invoice_curr_rate > 1000000)
        $invoice_curr_rate = $invoice_curr_rate/1000;
      $apcode = $rst->fields['apcode'];
      $mynote = $rst->fields['mynote'];
      $ref_text = $rst->fields['ref_text'];
      $duedate = $rst->fields['duedate'];

      //echo "KUMAHA: $invoice_gcid != 1 && $invoice_gcid==$gcid $v::{$rst->fields['xrate']}::{$pay2[$k]} invoice_curr_rate=$invoice_curr_rate <br>\n";
      /*
      if ($invoice_gcid<>1 && $invoice_gcid==$gcid)
      {
        $debet = $v * $rst->fields['xrate'];
      }
      else
      {
        $debet = $pay2[$k];
      }
      */
      //PAU: revisi bila invoice dan payment pake selain rupiah
      if ($invoice_gcid<>1 && $invoice_gcid==$gcid)
      {
        $pay2[$k] = $v * $invoice_curr_rate;
      }

      $debet = $pay2[$k];


      $debet_diff = 0;
      $credit_diff = 0;
      $rec['debet'] = 0;
      $rec['credit'] = 0;
      $rec['debet_curr'] = 0;
      $rec['credit_curr'] = 0;
      $rec['other_text'] = $ref_text;
      $rec['other_code'] = $apcode;
      $rec['reff_date'] = $duedate;
      $rec['reff_id'] = $k;

      if ($debet != 0 || $v != 0) //Hutang Usaha
      {

        //quick check: tdk boleh melebihi outstanding
        if ($invoice_gcid != 1) //invoice bkn rupiah
        {
          if ($outs_curr[$k] < $v)
          {
            $base->db->rollbackTrans();
            $sql = "SELECT coalesce(reff_code,'')||' / PO: '||coalesce(other_reff_code,'') FROM gl_transdetail WHERE gltdid=$k";
            $reff_code = $base->dbGetOne($sql);
            $this->tpl = $base->getMessagePage($base->getLang('User Error: nilai payment ('.$v.') tidak boleh melebihi outstanding ('.$outs_curr[$k].') untuk A/P: '. $reff_code . '<br>'.$base->kcfg['backh']));
            return;
          }
        }
        else //rupiah
        {
          if ($outs[$k] < $debet)
          {
            $base->db->rollbackTrans();
            $sql = "SELECT coalesce(reff_code,'')||' / PO: '||coalesce(other_reff_code,'') FROM gl_transdetail WHERE gltdid=$k";
            $reff_code = $base->dbGetOne($sql);
            $this->tpl = $base->getMessagePage($base->getLang('User Error: nilai payment ('.$debet.') tidak boleh melebihi outstanding ('.$outs[$k].') untuk gltdid:'. $k . ' AP: '. $reff_code . '<br>'.$base->kcfg['backh']));
            return;
          }
        }

          //echo "DEBET=$debet v=$v <br>\n";
        //bila perbedaan curr
        if (($invoice_gcid <> $gcid) && ($invoice_gcid != 1) && ($invoice_curr_rate <> ($debet/$v)))
        {
          $rec['gttid_type'] = 6; // curr gain/loss
          $rec['coaid'] = $coaid_gain;
          $rec['detailnote'] = $rec['description'] . " AP#{$apcode} Gain/Loss on Currency";
          $curr_diff = $debet - ($v * $invoice_curr_rate);
          //echo "TAH:  $debet - ($v * $invoice_curr_rate) = $curr_diff <br>\n";
          if ($curr_diff > 0) $debet_diff = $curr_diff; //rugi
          else $credit_diff = $curr_diff;

          $rec['debet'] = $debet_diff;
          $rec['credit'] = $credit_diff;
          $sqli[] = $base->db->getInsertSql($rsi,$rec);
          //PAU: jgn lupa reset!!!
          $rec['credit'] = 0;

          //baru A/P settlement
          $rec['gttid_type'] = 1; //ap harus 1
          $rec['coaid'] = $coaid_debet;
          $rec['detailnote'] = $rec['description'] . " AP#{$apcode}";
          $rec['debet'] = $debet - $curr_diff;
          $rec['debet_curr'] = $v;
          $sqli[] = $base->db->getInsertSql($rsi,$rec);
          
        }
        else
        {

          //A/P settlement
          $rec['gttid_type'] = 1; //ap harus 1
          $rec['coaid'] = $coaid_debet;
          $rec['detailnote'] = $rec['description'] . " AP#{$apcode}";
          $rec['debet'] = $debet;
      	  //BILA RUPIAH JGN DIISI DEBET_CURR NYA
          if ($invoice_gcid != 1)
            $rec['debet_curr'] = $v;
          else
            $rec['debet_curr'] = 0;

          $sqli[] = $base->db->getInsertSql($rsi,$rec);

        }

      }
      $total_debet += $debet;
			$total_debet_curr += $v;
      
    }

    //reset
    unset($rec['reff_id']);
    

    if($total_debet!=0)
    {
      if ($paytype==2)
      {
        $desc = "Pembayaran A/P Supplier: {$supplier_name} ".' via GIRO/TRANSFER # '.$paycode .' TGL: '.$dp->isodate2date($paydate).' KET: '.$payket;
      }
      else
      {
        $desc = "Pembayaran A/P Supplier: {$supplier_name} ".' via CASH# '.$paycode .' TGL: '.$dp->isodate2date($paydate).' KET: '.$payket;
      }

      //echo "NAH: $total_debet";

      //bila ada PPH maka mengurangi bank ...
      if ($pph > 0)
      {
          $rec['coaid'] = $coaid_pph;
          $rec['debet'] = 0;
          $rec['debet_curr'] = 0;
          $rec['credit'] = $pph;
          $rec['credit_curr'] = 0;
          $rec['gttid_type'] = 2; //pph harus 2
          $rec['detailnote'] = $desc . ' (PPH23)';

          $sqli[] = $base->db->getInsertSql($rsi,$rec);

          $total_debet -= $pph;
      }

      //bila ada Pot maka mengurangi bank ...
      if ($pot > 0)
      {
          $coaid_pot = $base->dbGetOne("select coaid from gl_coa where default_account='MY_INCOME_PAYMENT'");
          if ($coaid_pot == '')
          {
            die('COA Pendapatan akibat potongan pembayaran tidak ditemukan.');
          }
    

          $rec['coaid'] = $coaid_pot;
          $rec['debet'] = 0;
          $rec['debet_curr'] = 0;
          $rec['credit'] = $pot;
          $rec['credit_curr'] = 0;
          $rec['gttid_type'] = 4; //potongan harus 4
          $rec['detailnote'] = $desc . ' (Potongan)';

          $sqli[] = $base->db->getInsertSql($rsi,$rec);
          $total_debet -= $pot;
      }

      //bila ada retur akan mengurangi payment
      $retid = $this->get_var('retid',array());
      if (count($retid) > 0)
      {
        //cari data outstanding retur
        $sql_retur = "SELECT (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS jml, a.kode_brg,
          SUM(-1 * vol*c.isikecil) AS qty --lawannya
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$coid}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
        GROUP BY (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END)
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        HAVING SUM(debet-credit) <> 0
          ";


        $arr_ret = array();
        $rs_ret = $base->dbquery($sql_retur);
        while (!$rs_ret->EOF)
        {
          $arr_ret[$rs_ret->fields['retid']] = array(
            'tgl' => $rs_ret->fields['tgl'],
            'qty' => $rs_ret->fields['qty'],
            'nama_brg' => $rs_ret->fields['nama_brg'],
            'jml' => $rs_ret->fields['jml'],
            'kode_brg' => $rs_ret->fields['kode_brg'],
            'kode_satuan' => $rs_ret->fields['kode_satuan'],
          );
          $rs_ret->moveNext();
        }
        //$this->myprint_r($arr_ret);


        foreach ($retid as $idret=>$jmlret)
        {
          $rec['coaid'] = $coaid_retur;
          $rec['debet'] = 0;
          $rec['debet_curr'] = 0;
          $rec['credit'] = $arr_ret[$idret]['jml'];
          $rec['credit_curr'] = 0;
          $rec['gttid_type'] = 7; //retur harus 7
          $rec['detailnote'] = $desc . ' (Retur)';
          $rec['reff_id'] = $idret;
          $rec['kode_brg'] = $arr_ret[$idret]['kode_brg'];
          $rec['vol'] = $arr_ret[$idret]['qty'];
          $rec['kode_satuan'] = $arr_ret[$idret]['kode_satuan'];
          $rec['other_date'] = $arr_ret[$idret]['tgl'];
          unset($rec['reff_date']);

          $sqli[] = $base->db->getInsertSql($rsi,$rec);
          $total_debet -= $jmlret;
        }
          unset ($rec['reff_id']);
          unset($rec['kode_brg']);
          unset($rec['vol']);
          unset($rec['kode_satuan']);
      }
      //echo "NAH: $total_debet";

      //bile total < 0 ... error
      if ($total_debet < 0)
      {
        $base->db->RollbackTrans();
        $this->tpl = $base->getMessagePage($base->getLang('Potongan dan PPH tidak boleh melebihi total A/P.'.$base->kcfg['backh']));
        return;
      }

      //baru bank
      if ($paytype==2) //giro
      {
        if ($coaid_temp == '')
        {
          $base->db->RollbackTrans();
          $this->tpl = $base->getMessagePage($base->getLang('COA Bank untuk giro ctrl account tidak ada!.'.$base->kcfg['backh']));
          return;
        }
        $rec['coaid'] = $coaid_temp;
      }
      else
      {
        $rec['coaid'] = $coaid_credit;
      }
      $rec['detailnote'] = $desc . ' (BANK)';
      $rec['debet'] = 0;
      $rec['debet_curr'] = 0;
      $rec['gttid_type'] = 3; //bank harus 3
      $rec['credit'] = $total_debet;
      //bila rupiah jgn input
      if ($invoice_gcid != 1)      
        $rec['credit_curr'] = $total_debet_curr;
      else
        $rec['credit_curr'] = 0;
      $sqli[] = $base->db->getInsertSql($rsi,$rec);

    // payment type == Giro
    if ($paytype==2)
    {
      //add giro first ...
      $record = array();
      $record['giro_code'] = $this->get_var('paycode');
      $record['giro_due_date'] = $this->get_var('paydate');
      $record['giro_date'] = $this->get_var('paydate');
      $record['giro_desc'] = $this->get_var('payket');
      $record['bank_coid'] = $this->get_var('bank_id');
      $record['supplier_coid'] = $coid;
      $record['giro_value'] = $total_debet;
      $record['giro_status'] = 2;//assigned
      $record['gcid'] = 1;
      $record['curr_rate'] = 1;
      $record['create_id'] = $_SESSION['userdata']->pid;
      $record['modify_id'] = $_SESSION['userdata']->pid;

      $sql = "INSERT INTO gl_giro ( giro_code, giro_due_date, bank_coid, supplier_coid, giro_date, giro_desc, create_id, modify_id, giro_value, giro_status, gcid, curr_rate, cbiid ) 
        VALUES ( '{$record['giro_code']}', '{$record['giro_due_date']}', {$record['bank_coid']}, {$record['supplier_coid']}, '{$record['giro_date']}', '{$record['giro_desc']}', {$record['create_id']}, {$record['modify_id']}, {$record['giro_value']}, {$record['giro_status']}, {$record['gcid']}, {$record['curr_rate']},{$new_gltid} )";

      $sqli[] = $sql;

      //print_r($sql);exit;


    }

    }
	
    //$this->myprint_r($sqli);$base->db->rollbackTrans();exit;

    $ret = $base->array_execute($sqli);
    if ($ret == '') //ok
    {
      $base->db->CommitTrans();
      if ($cbiid == 0)
      {
        $cbiid = $new_gltid;
      }
      //$this->redirect("?mod=payment&cmd=list_payment&__submenu=6&".MYSID);
      $this->redirect("?mod=payment&cmd=input_payment&__submenu=6&cbiid={$cbiid}&__submenu=6&".MYSID);
    }
    else //error
    {
      $base->db->RollbackTrans();
      $this->pesan = '<font color=red>'.$ret.'</font>';
      $this->sub_input_payment($base);
    }
  }/*}}}*/


  function sub_approve_input_payment_act ($base)/*{{{*/
  {
//    if($this->S['userdata']->pid==1)$base->db->debug = true;
    $cbiid= $this->get_var('ref_id',0);
    $alstatus = $this->get_var('alstatus');
    $alnote = $this->get_var('alnote');
    
    $aldate = $this->get_var('aldate');

    if ($cbiid == '' || $alstatus == '')
    {
      htmldie('INPUT ERROR: No ID.');
    }
    

    //preparation: lock data untuk update list grn di A/P !!!
		#$base->db->debug = true;
    $base->db->soft_error = true;
    $base->db->beginTrans();
    $sql = "select * from global_setup where setup_group='lock' AND setup_name='ap_list_grn' FOR UPDATE";
    $rs_lock = $base->dbquery($sql);
    $sql = "UPDATE global_setup SET modify_id={$_SESSION['userdata']->pid}, modify_time=NOW(), setup_value='approve_input_payment_act'
       WHERE gsid={$rs_lock->fields['gsid']}" ; //untuk log saja
    $base->dbquery($sql);

    $cbistatus = ($alstatus==0)? 1:4;

    //check blom pernah di approve yang sama
    $sqlc = "SELECT glstatus,is_posted FROM gl_trans WHERE gltid=$cbiid";
    $rsc = $base->dbquery($sqlc);
    if ($rsc->fields['glstatus'] == $cbistatus)
    {
      $base->db->RollbackTrans();
      $this->tpl = $base->getMessagePage($base->getLang('USER ERROR: Data tidak bisa di approve dengan status yang sama '). $base->kcfg['backh']);
      return;
    }
    //check bila sudah approved tidak bisa jadi reject ...
    /*if ($rsc->fields['glstatus'] > $cbistatus || $rsc->fields['is_posted']=='t')
    {
      $base->db->RollbackTrans();
      $this->tpl = $base->getMessagePage($base->getLang('USER ERROR: Data yang sudah approved tidak bisa di reject '). $base->kcfg['backh']);
      return;
    }*/

    $sql=array();
    //insert ke log
    $sql[0] = "INSERT INTO approval_log (altype,ref_id,alstatus,alnote,alby,aldate)
      VALUES (19,{$cbiid},{$alstatus},'{$alnote}',".$_SESSION['userdata']->pid.",date('$aldate'))";

    if ($alstatus!=0) //ok
    {
      $sql[] = "UPDATE gl_trans SET trans_date=date('$aldate'), glstatus = $cbistatus, is_posted = 't' WHERE gltid=$cbiid";
      $sql[] = "UPDATE gl_transdetail SET trans_date=date('$aldate'), is_posted = 't' WHERE gltid=$cbiid";	

      //update gl_giro
      $sql[] = "UPDATE gl_giro SET giro_status=3 WHERE cbiid=$cbiid";
    }
    else //reject
    {
      $sql[] = "UPDATE gl_trans SET glstatus=$cbistatus WHERE gltid=$cbiid";
    }


    //$this->myprint_r($sql);exit;

    $ret = $base->array_execute($sql);

    if ($ret == '' && $base->db->debug == false)//ok
    {
      $base->db->CommitTrans();
      $this->redirect("?mod=payment&cmd=input_payment&__submenu=6&cbiid={$cbiid}&__submenu=6&".MYSID);
    }
    else
    {
      $base->db->RollbackTrans();
      $this->tpl = $base->getMessagePage("ERROR DB: $ret ". $base->kcfg['backh']);
      return;
    }

  }/*}}}*/

  function sub_approve_input_payment_act_orig($base)/*{{{*/
  {

    $cbiid= $this->get_var('ref_id',0);
    $alstatus = $this->get_var('alstatus');
    $alnote = $this->get_var('alnote');

    if ($cbiid == '' || $alstatus == '')
    {
      htmldie('INPUT ERROR: No ID.');
    }
    
    $sql=array();
    //insert ke log
    $sql[0] = "INSERT INTO approval_log (altype,ref_id,alstatus,alnote,alby)
      VALUES (19,{$cbiid},{$alstatus},'{$alnote}',".$_SESSION['userdata']->pid.")";
	
	/*$gaaid = $base->dbGetOne("select ref_id from cashbank_inout where cbiid=$cbiid");
	$rs = $base->dbQuery("select myamount,ppn_amount from gl_ap_ar where gaaid=".$gaaid);
	$ppn_amount = $rs->fields['ppn_amount'];
	$myamount = $rs->fields['myamount'];
   */
    $cbistatus = ($alstatus==0)? 1:4;
    $sql[] = "UPDATE cashbank_inout SET cbistatus={$cbistatus},modify_id=".$_SESSION['userdata']->pid.
      ",modify_time='".date('Y-m-d H:i:s')."' WHERE cbiid=".$cbiid;
    if ($alstatus!=0)
    {
      // GL Trans
      $rec = array();
      //$rec['gltid']= $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
      //$rec['gttid']=6;
      //$rec['description']='Supplier Invoice';
      $rec['ref_id']=$cbiid;
      $rec['modify_id']=$rec['create_id']=$_SESSION['userdata']->pid;		  		  
          
      // masukin data coa ke table gl_trans
      $sqr = "SELECT b.ref_id,a.cbidate, b.coaid, b.debet, b.credit, b.cbdnote, b.debet_curr, b.credit_curr, a.gcid,a.pph,c.kode_supp AS cocode,c.nama_supp AS coname,a.pot,
        a.cbinote||' Payment#'||coalesce(d.outcode,'-')||'/'||COALESCE(a.form_id||'','') ||'/'||to_char(a.cbidate,'MM/YY') as cbinote,
        'Payment#'||coalesce(d.outcode,'-')||'/'||COALESCE(a.form_id||'','') ||'/'||to_char(a.cbidate,'MM/YY') as paycode,
        c.coaid_ap,a.bank_id,a.paytype,d.coterm
        FROM cashbank_inout a, cashbank_inoutdetail b , mst_supplier c, company0 d
        WHERE a.cbiid=b.cbiid AND a.coid=c.coid AND a.bank_id=d.coid AND a.cbiid=".$cbiid." 
        ORDER BY b.cbidid";
      $rr = $base->dbQuery($sqr);


      //update giro
      $sql[] = "Update gl_giro set giro_status=3 
              where bank_coid={$rr->fields['bank_id']} and cbiid=$cbiid";
      
      $sql[] = "INSERT INTO gl_trans(gttid,description,trans_date,modify_id,create_id,reff_id) 
        VALUES(28,'{$rr->fields['cbinote']}','{$rr->fields['cbidate']}'
        ,{$rec['create_id']},{$rec['create_id']},{$rec['ref_id']})";
      

      $coaid_pph = $base->dbGetOne("select coaid from gl_coa where default_account='MY_PIUTANG_PPH_23'");
      if ($coaid_pph == '')
      {
        die('COA PPH 23 tidak ditemukan.');
      }
      
      $coaid_pot = $base->dbGetOne("select coaid from gl_coa where default_account='MY_INCOME_PAYMENT'");
      if ($coaid_pot == '')
      {
        die('COA Pendapatan akibat potongan pembayaran tidak ditemukan.');
      }
    
      $tot=0;
      if(!$rr->EOF) 
      {
        while(!$rr->EOF) 
        {
          $mycoaid_ap = $rr->fields['coaid'];
          
          if ($rr->fields['ref_id'] <= 0) //bank
          {
            $ref_id = $base->dbGetOne("select coid from company0 where is_bank=true and reffid=".$rr->fields['coaid']);
            $my_credit_orig = $rr->fields['credit'];
            if ($rr->fields['pph'] > 0)
            {
              $pph = $rr->fields['pph'];
              $rr->fields['credit'] -= $rr->fields['pph'];
              if (($rr->fields['credit_curr'] <> $my_credit_orig) && ($rr->fields['credit_curr'] > 0))
              {
                //berkurang juga
                $my_credit_curr_orig = $rr->fields['credit_curr'];
                $rr->fields['credit_curr'] = ($rr->fields['credit']/$my_credit_orig) * $rr->fields['credit_curr'];
                $pph_curr = $my_credit_curr_orig - $rr->fields['credit_curr'];
              }
              else
              {
                $rr->fields['credit_curr'] = $rr->fields['credit'];
                $pph_curr = 0;
              }

              //insert PPH
              $sql[] = "INSERT INTO gl_transdetail
              (reff_id,gltid,coaid,debet,credit,debet_curr,credit_curr,detailnote,modify_id,create_id) 
              VALUES({$cbiid},CURRVAL('gl_trans_gltid_seq')
              ,{$coaid_pph},0,{$pph}
            ,0,
            $pph_curr,
            'PPH 23 . {$rr->fields['cbinote']}',{$rec['create_id']},{$rec['create_id']})";

            }
            //POTONGAN
            if ($rr->fields['pot'] > 0)
            {
              $pot = $rr->fields['pot'];
              $rr->fields['credit'] -= $rr->fields['pot'];
              if (($rr->fields['credit_curr'] <> $my_credit_orig) && ($rr->fields['credit_curr'] > 0))
              {
                //berkurang juga
                $my_credit_curr_orig = $rr->fields['credit_curr'];
                $rr->fields['credit_curr'] = ($rr->fields['credit']/$my_credit_orig) * $rr->fields['credit_curr'];
                $pot_curr = $my_credit_curr_orig - $rr->fields['credit_curr'];
              }
              else
              {
                $rr->fields['credit_curr'] = $rr->fields['credit'];
                $pot_curr = 0;
              }

              //insert POT
              $sql[] = "INSERT INTO gl_transdetail
              (reff_id,gltid,coaid,debet,credit,debet_curr,credit_curr,detailnote,modify_id,create_id) 
              VALUES({$cbiid},CURRVAL('gl_trans_gltid_seq')
              ,{$coaid_pot},0,{$pot}
            ,0,
            $pot_curr,
            'POTONGAN . {$rr->fields['cbinote']}',{$rec['create_id']},{$rec['create_id']})";

            }

            $tot = $rr->fields['credit'];

            //bila giro, maka dipecah

            if ( $rr->fields['paytype'] == 2)
            {
              $sqlgiro = "SELECT * FROM gl_giro WHERE cbiid={$cbiid}";
              $rg = $base->dbquery($sqlgiro);
              while (!$rg->EOF)
              {
                 if ($rr->fields['debet'] > 0)
                 {
                   $debet = $rg->fields['giro_value'];
                   $credit = 0;
                 }
                 else
                 {
                   $credit = $rg->fields['giro_value'];
                   $debet = 0;
                 }
                 $sql[] = "INSERT INTO gl_transdetail
                (reff_id,gltid,coaid,debet,credit,debet_curr,credit_curr,detailnote,modify_id,create_id) 
                VALUES({$rg->fields['glgid']},CURRVAL('gl_trans_gltid_seq')
                ,{$rr->fields['coterm']},$debet,$credit
              ,".($rr->fields['debet_curr']==$rr->fields['debet'] ? '0' : $debet).",
              ".($rr->fields['credit_curr']==$rr->fields['credit'] ? '0' : $credit).",
              '{$rr->fields['cbdnote']} {$rr->fields['paycode']} CHEQUE#{$rg->fields['giro_code']}',{$rec['create_id']},{$rec['create_id']})";
               
                $rg->moveNext();
              }

            }
            else
            {
              
              $sql[] = "INSERT INTO gl_transdetail
              (reff_id,gltid,coaid,debet,credit,debet_curr,credit_curr,detailnote,modify_id,create_id) 
              VALUES({$ref_id},CURRVAL('gl_trans_gltid_seq')
              ,{$mycoaid_ap},{$rr->fields['debet']},{$rr->fields['credit']}
            ,".($rr->fields['debet_curr']==$rr->fields['debet'] ? '0' : $rr->fields['debet_curr']).",
            ".($rr->fields['credit_curr']==$rr->fields['credit'] ? '0' : $rr->fields['credit_curr']).",
            '{$rr->fields['cbdnote']} {$rr->fields['paycode']}',{$rec['create_id']},{$rec['create_id']})";

            }

          }
          else //a/p
          {
            $ref_id = $rr->fields['ref_id'];
            $curr_rate=$base->dbGetOne("select curr_rate from gl_ap_ar WHERE gaaid=".$rr->fields['ref_id']);
            $curr_rate_payment = $rr->fields['debet'] / $rr->fields['debet_curr'];
            $debt = $rr->fields['debet'];

            $real_debt_with_curr = $rr->fields['debet_curr']*$curr_rate;
            $beda = $rr->fields['debet'] - $real_debt_with_curr;
            if ($beda > 0) //rugi
            {
              $rr->fields['debet'] = $real_debt_with_curr;
              $gdebet = round(abs($beda),2);$gcredit = 0;
            }
            elseif ($beda < 0) //untung
            {
              $rr->fields['debet'] = $real_debt_with_curr;
              $gcredit = round(abs($beda),2);$gdebet = 0;
            }


            if ($beda <> 0) //ada selisih kurs
            {
              //cari coaid
              $sqlc = "SELECT coaid FROM gl_coa WHERE default_account='MY_CURRENCY_GAIN'";
              $coaid_gain = $base->dbGetOne($sqlc);
            $sql[] = "INSERT INTO gl_transdetail
          (gltid,create_id,modify_id,coaid,debet,credit,reff_id,detailnote) VALUES
          (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_gain,$gdebet,$gcredit,{$rr->fields['ref_id']},'Gain/Loss Pembayaran A/P. {$rr->fields['cbinote']}')";

            }
            
            $sqladd="is_payment_paid='t', ";
            // update gl_ar
            $sql[] = "UPDATE gl_ap_ar SET modify_id=".$_SESSION['userdata']->pid.",modify_time='".date('Y-m-d H:i:s').
              "',is_payment_paid=case when (myamount_curr=total_payment_curr+".$debt.") then true else false end,
                total_payment=total_payment+(".$real_debt_with_curr.") ,
                total_payment_curr=total_payment_curr+".$rr->fields['debet_curr']."   

                WHERE gaaid=".$rr->fields['ref_id'];

            //cek, coaid_ap nya di set ngga
            if ($rr->fields['coaid_ap'] != '')
            {
              $mycoaid_ap = $rr->fields['coaid_ap'];
            }
            
            $sql[] = "INSERT INTO gl_transdetail
            (reff_id,gltid,coaid,debet,credit,debet_curr,credit_curr,detailnote,modify_id,create_id) 
            VALUES({$ref_id},CURRVAL('gl_trans_gltid_seq')
            ,{$mycoaid_ap},{$rr->fields['debet']},{$rr->fields['credit']}
          ,".($rr->fields['debet_curr']==$rr->fields['debet'] ? '0' : $rr->fields['debet_curr']).",
          ".($rr->fields['credit_curr']==$rr->fields['credit'] ? '0' : $rr->fields['credit_curr']).",
          '{$rr->fields['cbdnote']} {$rr->fields['paycode']}',{$rec['create_id']},{$rec['create_id']})";
         
          }//ap

          $rr->moveNext();
        }//while
      }

      // add by UQ 4 autoposted GL
      $sqqq     = "select a.setup_value from global_setup a
        where a.setup_group='accounting' and a.setup_name='auto_posting'";
      $autopost = ($base->dbGetOne($sqqq))=='t'?true:false;
      if ($autopost)
      {
        $sqqq  = "update gl_trans set is_posted=true where gltid=currval('gl_trans_gltid_seq')";
        $sql[] = $sqqq;
      }

	   /*$sqladd="is_payment_paid='t', ";
	   // update gl_ar
	   $sql[] = "UPDATE gl_ap_ar SET modify_id=".$_SESSION['userdata']->pid.",modify_time='".date('Y-m-d H:i:s').
			"',is_payment_paid=case when (myamount+ppn_amount=total_payment+".$tot.") then true else false end, total_payment=total_payment+".$tot.
			" WHERE gaaid=".$gaaid;
      */
    }				

//$base->db->debug = true;  

///*
print('<pre>');
print_r($sql);
print('</pre>');
die();    
 //*/    

    $errmsg = $base->array_trans_execute($sql);
    if ($errmsg != '')
      $this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);
    else 
    {      
      // Add by UQ couse if Reject it couse ERROR
      if ($alstatus!=0)        
      {    
        // start : by kel
        $sql = "SELECT a.gltid,a.glcode FROM v_gl_trans a WHERE gltid=currval('gl_trans_gltid_seq')";
        $rs = $base->dbQuery($sql);

        $duedate_gitu = $base->dbGetOne('select duedate from gl_ap_ar where gaaid='.$cbiid);
        //$this->tpl    = $base->getMessagePage('Update OK.<br><h3>G/L ID#<a target="_blank" href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$base->dbGetOne("SELECT currval('gl_trans_gltid_seq')").'&drid='.$cbiid.'&duedate='.$duedate_gitu.'&'.MYSID.'">'.$rs->fields['glcode'].'</a></h3>');
        return $this->redirect("?mod=payment&cmd=input_payment&__submenu=6&cbiid={$cbiid}&__submenu=6&".MYSID);
        // end : by kel	
      }
      else
      {
        $this->tpl = $base->getMessagePage('Update OK. Please wait ...<script language="javascript">location.replace(\'?mod=payment&cmd=list_payment&__submenu=6&'.MYSID.'\');</script>\')');
      }
    }
  }/*}}}*/
  
  function sub_list_outs_payment($base)/*{{{*/
  {  		
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=finance_ap&cmd=input_ap&__submenu=5";
    $urladd2 = "?mod=payment&cmd=outs_ap_add_payment&__submenu=6";

    $key = strtolower($this->get_var('key'));

    /*
    $sql = "SELECT DATE(duedate) as duedate, pocode,ref_text, 
            coname,'<div align=\'right\'>'|| format_money(myamount+ppn_amount)||'</div>',
            get_list_status('list_ap',mystatus,'{$urladd}&gaaid='||gaaid||'&mystatus='||mystatus||'&".MYSID."'),
			'<input type=\"button\" name=\"Out\" value=\"Create Payment\" class=\"button\" onClick=\'location.replace(\"$urladd2&tid_tpo='||ap_ref_id||'&payment_coaid_amount='||(myamount+ppn_amount - total_payment)||'&payment_hutang_amount='||(myamount+ppn_amount - total_payment)||'&".MYSID."\") \'>'
            FROM v_list_ap 
			where mystatus = 4 and is_payment_paid='f' ORDER BY gaaid DESC";
     

    $sql = "SELECT DATE(duedate) as duedate, pocode,ref_text, 
      coname,'<div align=\'right\'>'|| format_money(myamount)||'</div>',
      get_list_status('list_ap',mystatus,'{$urladd}&gaaid='||gaaid||'&mystatus='||mystatus||'&".MYSID."'),
      '<input type=\"button\" name=\"Out\" value=\"Create Payment\" class=\"button\" onClick=\'location.replace(\"
      $urladd2&tid_tpo='||ap_ref_id||'&payment_coaid_amount='||(myamount - total_payment)||'&payment_hutang_amount='||(myamount+ - total_payment)||'&".MYSID."\") \'>'
      FROM v_list_ap 
      where mystatus = 4 and is_payment_paid='f' ORDER BY gaaid DESC";
     */
    $sql= "SELECT DATE(gaa.duedate) as duedate,
      format_apcode(gaa.ref_id,gaa.mydate,gaa.gaaid) AS apcode,
      --COALESCE('AP/'||gaa.ref_id||to_char(gaa.mydate,'/BWCH/MM/YY'),'AP'||gaa.gaaid) AS apcode,
      -- format_pocode(po.tid_po, po.tdate) AS pocode, 
      gaa.ref_text, co.nama_supp AS coname,
      '<div align=\'right\'>'|| format_money(gaa.myamount)||'</div>',
      get_list_status('list_ap',gaa.mystatus,'{$urladd}&gaaid='||gaa.gaaid||'&mystatus='||gaa.mystatus||'&".MYSID."'),
      '<input type=\"button\" name=\"Out\" value=\"Create Payment\" class=\"button\" onClick=\'location.replace(\"$urladd2&tid_tpo='||tpo.tid_tpo||'&payment_coaid_amount='||(gaa.myamount - gaa.total_payment)||'&payment_hutang_amount='||(gaa.myamount+ - gaa.total_payment)||'&gaaid='||gaa.gaaid||'&".MYSID."\") \'>'

        FROM gl_ap_ar gaa, gl_ar_ap_others gao,
          transfer_detail_tpo tpod, transfer_tpo tpo,
          transfer_po po, mst_supplier co
        WHERE gaa.mytype<100 AND gaa.gaaid=gao.gaaid
          AND gao.reff_id=tpod.tdid_tpo AND tpod.tid_tpo=tpo.tid_tpo
          AND tpo.tid_po=po.tid_po AND gaa.coid=co.coid
        and gaa.mystatus = 4 and gaa.is_payment_paid='f' {OWHERE}

        GROUP BY gaa.duedate, po.tid_po, po.tdate, gaa.ref_text,
        co.coname, gaa.myamount, gaa.mystatus, gaa.gaaid,tpo.tid_tpo,gaa.total_payment,gaa.ref_id,gaa.mydate

        ORDER BY gaa.duedate DESC";
    //echo $sql;
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_outs_ap','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['search_fields'] = "f[co.coname]=Supplier&f[format_apcode(gaa.ref_id,gaa.mydate,gaa.gaaid)]=AP#&f[gaa.ref_text]=Supp. Invoice#";

    $ag->do_list($base,false);//ga pake countrow
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
      <td width="100%" align="left" valign="middle" style="border: none;" >
      <div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by Manajer&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by VP/PresDir&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_outs_ap_add_payment($base)/*{{{*/
  {
  	  $tid_tpo = $this->get_var('tid_tpo',0);
	  if ($tid_tpo==0)
	  {
	  	htmldie("Payment: ID not defined");
	  }
	  
	  $this->sub_input_payment($base);
  }/*}}}*/
  
  

  // @@@@@@@@@@@@@@@@@@@@@@@@@@@@@@ GIRO
  //braw ok
  function sub_list_giro_lama($base)/*{{{*/
  {
    $base->db->debug = true;
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $sub_menu = $this->get_var('__submenu');      
    $urladd = "?mod=payment&cmd=add_giro&__submenu={$sub_menu}";
    $sql = "select upper(a.giro_code) as giro_code,date(giro_date),date(giro_due_date) as due,
      b.coname as bank,c.nama_supp as supp,giro_desc,isocode as currency,format_money(giro_value),
      get_list_status('list_giro',case when a.giro_status=2 and date(giro_due_date)<date(now()) then 5 else a.giro_status end,
			--get_list_status('list_giro',a.giro_status,
      '{$urladd}&cbistatus='||a.giro_status||'&glgid='||a.glgid||'&".MYSID."') as status
      from gl_giro a 
      left join company0 b on b.coid=a.bank_coid
      left join mst_supplier c on c.coid=a.supplier_coid      
      left join gl_currency d on d.gcid=a.gcid
      where true {OWHERE}
    ";
	//echo "<pre>$sql</pre>";

    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_payment','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['gridHeader'] = "f[]=Giro # &f[]=Giro Date&f[]=Due Date&f[]=Bank&f[]=Assign to Supplier&f[]=Deskripsi&f[]=Currency
      &f[]=Amount&f[]=Status";    
    $ag->modval['list']['title']      = "List Giro";

    $ag->modval['list']['search_fields'] = "f[giro_due_date]=Range Tgl. Jatuh Tempo&f[a.giro_code]=Giro#&f[b.coname]=bank&f[c.nama_supp]=Supplier&f[date(giro_due_date)]=Due date&f[giro_value]>=Giro Amount";
    //search date range
    $ag->modval['list']['search_date_range'] = "f[giro_due_date]=y";
    //filter
    $ag->modval['list']['filter_fields'] = "f[giro_status@eq@2]=Status UnAssigned&f[giro_status@eq@3]=Status Assigned&f[giro_status@eq@4]=Status Cashed&f[giro_status@eq@1]=Status Cancelled&f[giro_status@ne@-1]=ALL";
    //export to excell
    $ag->modval['list']['export_xls'] = 'y';

    //$ag->modval['list']['add_title'] = 'Add New Cheque';
    //$ag->modval['list']['add_url'] = '?mod='.$this->get_var('mod')."&cmd=add_giro&".MYSID;
    $ag->modval['list']['orderby']      = "f[giro_code]=y&f[bank]=y&f[supp]=y&f[due]=y&f[status]=y";
  
    //$base->db->debug = true;

    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> UnAssigned&nbsp;&nbsp;
        <img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Assigned&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Cashed&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Deleted&nbsp;&nbsp;
        <img src="images/mark5.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Unassigned and Over Due Date&nbsp;&nbsp;
        </td></tr></table>');
        $tpl->parseConcat();
     

    $this->tpl = $tpl;
  }/*}}}*/
  
   function sub_list_giro($base)/*{{{*/
  {
    #$base->db->debug = true;
		$tpl    = $base->_get_tpl('list_giro_payment.html');
		//$this->tpl =& $tpl;
		$tgl1 	= $this->get_var('tgl1', date('d-m-Y'));
		$tgl2	= $this->get_var('tgl2', date('d-m-Y'));
		$type	= $this->get_var('type',2);
		$giro	= $this->get_var('giro');
		$bank	= $this->get_var('bank');
		$giros	= $this->get_var('giros');
		$banks	= $this->get_var('banks');
		$duedates	= $this->get_var('duedates');
		$suppliers	= $this->get_var('suppliers');
		$statuss	= $this->get_var('statuss');
		//echo "$type";
		$supplier = $this->get_var('supplier');
		$reff = $this->get_var('reff');
		$no_invoice = $this->get_var('no_invoice');
		$per = $this->get_var('per');
		//echo "$per";
		$c = $this->get_var('c');
		$addsupplier = $this->get_var('addsupplier');
		$dp = new dateparse;
		$tpl->defineDynamicBlock(array('row'));
		$sqlcomb = "SELECT 'Status UnAssigned' as text, '1' as type 
					UNION ALL SELECT 'Status Assigned' as text, '2' as type 
					UNION ALL SELECT 'Status Cashed' as text, '3' as type 
					UNION ALL SELECT 'Status Canceled' as text, '4' as type 
					--UNION ALL SELECT 'Status Deleted' as text, '5' as type
					--UNION ALL SELECT 'Status UnAssigned' as text, '5' as type 
					--UNION ALL SELECT 'Status UnAssigned' as text, '6' as type 
					--UNION ALL SELECT 'Status UnAssigned' as text, '7' as kode
					--UNION ALL SELECT 'Laporan Askes' as text, '8' as kode";
		$rscomb  = $base->dbquery($sqlcomb);
		$combnya = $rscomb->getmenu2('type',$type,false,false,0,' id="type" class="textbox" onchange="submit();"');
		
				if(!empty($this->P))  
					$arr=$this->P;
			else if(!empty($this->Q)) 
					$arr=$this->Q;
			
			$addSql = "";
			if ($type=='1'){
			$addSql .= " AND giro_status = 2";
			}elseif ($type=='2'){ 
			$addSql .= " AND giro_status = 3";
			}elseif ($type=='3')	{
			$addSql .= " AND giro_status = 4";
			}elseif ($type=='4'){
			$addSql .= " AND giro_status = 1";
			}else {
			$addSql .= " AND giro_status <> -1";
			}
			
			if ($giro != '')
			$addSql .= "and lower(a.giro_code) like '%".strtolower($giro)."%'";
			if ($bank != '')
			$addSql .= "and lower(b.coname) like '%".strtolower($bank)."%'";
			if ($supplier != '')
			$addSql .= "AND lower (c.nama_supp) like '%".strtolower($supplier)."%'";
			
			if ($giros == 'yes')
			$order .= "ORDER BY giro_code DESC";
			if ($duedates == 'yes')
			$order .= "ORDER BY giro_due_date ASC";
			if ($suppliers == 'yes')
			$order .= "ORDER BY supp DESC";
			if ($banks == 'yes')
			$order .= " ORDER BY bank ASC";
			
			$sql1 = "select upper(a.giro_code) as giro_code,date(giro_date),date(giro_due_date) as due,giro_status,
      b.coname as bank,c.nama_supp as supp,giro_desc,isocode as currency,format_money(giro_value),a.giro_status,a.glgid,
      get_list_status('list_giro',case when a.giro_status=2 and date(giro_due_date)<date(now()) then 5 else a.giro_status end,
			--get_list_status('list_giro',a.giro_status,
      '?mod=payment&cmd=add_giro&__submenu=&cbistatus='||a.giro_status||'&glgid='||a.glgid||'&TMV3=5daaf2c43e84adc71e90ea91d95b1f2c') as status
      from gl_giro a 
      left join company0 b on b.coid=a.bank_coid
      left join mst_supplier c on c.coid=a.supplier_coid      
      left join gl_currency d on d.gcid=a.gcid
      where true AND date (giro_due_date) >= '".$tgl1."' and date (giro_due_date) <= '".$tgl2."' {$addSql} {$order} ";
					   
			//echo "<pre>$sql1</pre>";
			$p = new TeraNavbar($base,'row');
            $p->show_page_num = true; //ngga ada nomor halaman biar querynya cepat ...
            if ($this->get_var('xls') == 'yes')
            {
              $rs = $base->dbquery($sql1); //ngga ada paging
            }
            else
            {
              $rs = $p->Execute($sql1,($base->kcfg['maxnum']),($base->kcfg['maxnum']));

            }
        
            $l= "";
            $links = $p->getlinks("all","on");
            if(count($links) > 0)
            {
              for ($y = 0; $y < count($links); $y++)
              {
                $l .= $links[$y] ."&nbsp;&nbsp;"; 
              }
              $tpl->assign('PREVNEXT',$l);
            }
            else
            {
              $tpl->assign('PREVNEXT','');
            }
			
			
			if ($rs->EOF) 
        $tpl->assign('row',"<tr><td colspan='11'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
		 $first = true;
		$no=1*$this->Q['row']*$base->kcfg['maxnum']*2;
		loadclass('dateparse');
		
		$no=1*$arr['row']*$base->kcfg['maxnum'];
		
			$dp = new dateparse;
			$i = 1;
			$first=true;
									
			$no=1*$arr['row']*$base->kcfg['maxnum'];
			while(!$rs->EOF)
    		{	
				
                            //<img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Processed&nbsp;&nbsp;
							
				if ($rs->fields['mystatus']=='4'){
				  $proses='';
				  $belum='none';
				}else {
					$proses='none';
					$belum='';
				}	  		
					
					$tpl->assignDynamic('row', array(
							'vno'	    	=> ++$no,
							'vgirodate' 	=> date('d F Y',strtotime(substr($rs->fields['date'],0,19))),
							'vduedate' 		=> date('d F Y',strtotime(substr($rs->fields['due'],0,19))),
							'vgiro' 		=> $rs->fields['giro_code'],
							'vsupplier'		=> $rs->fields['supp'],
							'vbank'			=> $rs->fields['bank'],
							'vammountinvoice'	=> $rs->fields['format_money'],
							'vcurrency' 	=> $rs->fields['currency'],
							'vdeskripsi'	=> $rs->fields['giro_desc'],
							'VMYSTATUS' 	=> $rs->fields['mystatus'],
							'VCBSTATUS' 	=> $rs->fields['giro_status'],
							'GLGID' 	=> $rs->fields['glgid'],
							'VGAAID'	 	=> $rs->fields['gaaid'],
							//'VFUNGSI'		=> $fungsi,
							'VFUNGSI2'		=> $fungsi1,
							'proses'		=> $proses,
							'belum'			=> $belum,
							
					));
					
					$duedate = date('d F Y',strtotime(substr($rs->fields['due'],0,19)));
					$tpl->parseConcatDynamic('row');
      				$rs->movenext();
		 }
		 //$datee = date('d F Y');
		 
		if (($duedate > $datee) && ($type == 1)){
		//die ('berhenti');
		$assigned = "none";
		$unassigned = "none";
		$cashed = "none";
		$canceled = "none";
		$unssignedandduedate = "";
		}elseif ($type == 1){
		$assigned = "none";
		$unassigned = "";
		$cashed = "none";
		$canceled = "none";
		$unssignedandduedate = "none";
		}elseif ($type == 2){
		$assigned = "";
		$unassigned = "none";
		$cashed = "none";
		$canceled = "none";
		$unssignedandduedate = "none";		
		}elseif ($type == 3){
		$assigned = "none";
		$unassigned = "none";
		$cashed = "";
		$canceled = "none";	
		$unssignedandduedate = "none";	
		}elseif ($type == 4){
		$assigned = "none";
		$unassigned = "none";
		$cashed = "none";
		$canceled = "";	
		$unssignedandduedate = "none";	
		}
		//$duedate = date('d F Y',strtotime(substr($rs->fields['due'],0,19)));
		
		
		echo "$datee";
		$tpl->assign(array(
					'tgl_awal'				=> $base->getLang("Periode Jatuh Tempo"),
					'tgl_akhir'				=> $base->getLang("Jatuh Tempo Akhir"),
					'jenis_transaksi'		=> $base->getLang("Jenis Transaksi"),
					'CPERSH'				=> $pabrik,
					'LEGEND'				=>  '<img src="images/mark2.gif" width="16" height="16" align="absmiddle"> UnAssigned&nbsp;&nbsp;
												<img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Assigned&nbsp;&nbsp;
												<img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Cashed&nbsp;&nbsp;
												<img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Canceled&nbsp;&nbsp;
												<img src="images/mark5.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Unassigned and Over Due Date&nbsp;&nbsp;',
					'VPERSH'				=> $base->getLang("Status Invoice"),
					'Tanggal2'				=> $base->getLang("Tanpa Tanggal"),
					'SUPPLIER'				=> $base->getLang("Supplier"),
					'NOINVOICE'				=> $base->getLang("No Invoice"),
					'GIRO'					=> $base->getLang("Giro"),
					'Print'					=> $base->getLang("Print Dengan."),
					'tanggall'				=> $base->getLang("Tanggal"),
					'tanpa_tanggal'			=> $base->getLang("Tanpa Tanggal"),
					'GIRODATE'				=> $base->getLang("Tgl. Giro"),
					'DUEDATE'				=> $base->getLang("Tgl. Jatuh Tempo"),
					'DESKRIPSI'				=> $base->getLang("Keterangan"),
					'CURRENCY'				=> $base->getLang("Currency"),
					'AMOUNT'				=> $base->getLang("Nominal"),
					'STATUS'				=> $base->getLang("Status"),
					'BANK'					=> $base->getLang("Bank"),
					'Nama Pasien'			=> $base->getLang("Nama Pasien"),
					'Transaksi Paket Rawat'	=> $base->getLang("Transaksi Paket Rawat"),
					'TITLE'     	=> $base->getLang("PEMBAYARAN CEK/GIRO"),
					'UNASSIGNED'      	=> $unassigned,
					'ASSIGNED'      	=> $assigned,
					'CASHED'      	=> $cashed,
					'CANCELED'      	=> $canceled,
					'UNASSIGNEDANDOVERDUEDATE'      	=> $unssignedandduedate,
					'tgl1'      	=> $tgl1,
					'type'      	=> $type,
					'reff'      	=> $reff,
					'tgl2'      	=> $tgl2,
					'supplier'		=> $supplier,
					'bank'			=> $bank,
					'VSTATUS' 		=> $combnya,
					'giro'			=> $giro,
					
				));
    $this->tpl = $tpl;

  }/*}}}*/

  //braw ok
  function sub_add_giro($base, $tplname='finance_add_giro.html')/*{{{*/
  {    
    $tpl    = $base->_get_tpl($tplname);  
    if ($tplname != 'finance_add_giro.html')
    {
      $rs = $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'");
      $tpl->Assign('RS',$rs);
    }
    $glgid  = $this->get_var('glgid',0);
    $rs     = $base->dbQuery("select b.*,to_char(b.giro_date,'DD-MM-YYYY') as giro_date,
      to_char(giro_due_date,'DD-MM-YYYY') as giro_due_date,
      c.coname AS mybank, d.nama_supp||' .'||d.kode_supp AS mysupp,
      b.giro_code
      from gl_giro b
      LEFT JOIN company0 c ON (c.coid=b.bank_coid AND c.is_bank='t')
      LEFT JOIN mst_supplier d ON (d.coid=b.supplier_coid)
      where glgid=$glgid");

    $sql = "SELECT a.name_real,a.pid FROM person a, emp b 
      WHERE a.pid < 0 AND a.pid=b.pid ORDER BY a.name_real";
    $rs_person = $base->dbquery($sql);


    $bank_id = $this->get_var('bank_coid',(!$rs->EOF?$rs->fields['bank_coid']:0));
    $sql = "SELECT a.coacode||' '||a.coaname, b.coid
      FROM gl_coa a
      left join company0 b on a.coaid=b.reffid
      WHERE b.is_bank=true";
    $rs_bank = $base->dbQuery($sql);  
    $gcid    = $base->dbGetOne("Select curid from company0 where coid=$bank_id and is_bank=true");
    $gcid    = ($gcid)?$gcid:0;
    $giro_status = $this->get_var('giro_status',(!$rs->EOF?$rs->fields['giro_status']:2));

    //supplier
    $supplier_id = $this->get_var('supplier_id',$rs->fields['supplier_coid']);
    $sql = "SELECT nama_supp||' . '||kode_supp,coid FROM mst_supplier a WHERE 1=1 ORDER BY lower(nama_supp)";
    $rsc = $base->dbQuery($sql);
    $supp = $rsc->getMenu2('supplier_id',$supplier_id,false,0,0,' disabled');
    
    $save   = true;
    $delete = false;
    if(($giro_status==2)&&(!$rs->EOF))
    {
      $status  = 'UnAssigned';            
      $cash_mode = 'display:none';
    }
    elseif($giro_status>=3)
    {
      if ($giro_status ==4)
      {
        $status  = 'Cashed';
        $delete  = true;
        $save    = false;
      }
      else
      {
        $status  = 'Assigned';
      }
      if ($giro_status==3)
      {
        $cash_mode = '';
      }
      else
      {
        $cash_mode = 'display:none';
      }
    }
    elseif($giro_status==1)
    {
      $status = 'Deleted';
      $save   = false;
      $cash_mode = 'display:none';
    }
    else
    {
      $cash_mode = 'display:none';
    }

    if ($glgid>0)
    {
      $myprint="<input type='button' class='btn btn-default' name='myprint' value=' P R I N T ' onClick=\"NewWindow('cetak.php?mod=payment_noheader&cmd=print_giro&glgid=$glgid&".MYSID."','print_giro_".rand(0,10000)."',640,500,'yes');\">";
    }

    $data    = array(
      'READO' => 'readonly',
      'PRINT'         => $myprint,
      'glgid'         => $glgid,
      'giro_code'     => $this->get_var('giro_code',(!$rs->EOF?$rs->fields['giro_code']:'(New)')),
      'giro_date'     => $this->get_var('giro_date',(!$rs->EOF?$rs->fields['giro_date']:date('d-m-Y'))),
      'giro_due_date' => $this->get_var('giro_due_date',(!$rs->EOF?$rs->fields['giro_due_date']:date('d-m-Y'))),      
      'giro_desc'     => $this->get_var('giro_desc',(!$rs->EOF?$rs->fields['giro_desc']:'')),
      'giro_value'    => $this->get_var('giro_value',(!$rs->EOF?$rs->fields['giro_value']:0)),
      'giro_status'   => $giro_status,
      'bank'          => $rs_bank->getMenu2('bank_coid', $bank_id, true, false, 0, 'onchange="change_bank(frm)" disabled'.''),      
      'currency'      => ($base->dbGetOne("select description ||'('||isocode||'-'||fmtcode||')' from gl_currency where gcid=$gcid")),
      'status'        => (!$rs->EOF?$base->dbGetOne("select  get_list_status('list_giro',{$giro_status},'')")." ".$status:'NEW'),

      'save'          => ($save?'':'display:none'),
      'delete'        => ($delete?'':'display:none'),

      'MSG'           => $this->pesan,
      'title'         => (!$rs->EOF?'Edit Giro':'Tambah Giro'),
      'MOD'           => 'payment',
      'sub'           => $this->get_var('__submenu'),      
      'SID'           => MYSID,            
      'SUPP'          => $supp,            
      'mysupp'        => $rs->fields['mysupp'],            
      'mybank'        => $rs->fields['mybank'],            
      'mystatus'      => $mystatus,            
      'KARYAWAN'          => $rs_person->getMenu2('emp_pid', $emp_pid, true, false, 0, 'onchange=""'.''),      
      'CASH'          => $cash_mode,
      'CASH_DATE'     => (!$rs->EOF? $rs->fields['cash_date'] : date('d-m-Y')),
      
    );
    $tpl->assign($data);
    $this->tpl = $tpl;
    return $tpl;
  }/*}}}*/

  //sekarang cuma save due date aja
  function sub_add_giro_act($base)/*{{{*/
  {        
    $act = $this->get_var('act');

    $glgid  = $this->get_var('glgid',0);
    $base->db->beginTrans();
    $rs     = $base->dbQuery("select * from gl_giro where glgid=$glgid FOR UPDATE");

    $data    = array(
      'giro_due_date' => dateparse::iddate2isodate($this->get_var('giro_due_date')),      
      'MSG'           => '',
      'MOD'           => 'payment',
      'sub'           => $this->get_var('__submenu'),      
    );


    $sql = array();
    $data['modify_id']     = $_SESSION['userdata']->pid;        
    $data['modify_time']   = date('Y-m-d H:i:s');

    if ($rs->EOF)
    {
      $base->db->rollbackTrans();
      die('Giro tidak ditemukan');
    }
    elseif (($act == 'cancel_pencairan') && ($rs->fields['giro_status'] > 3))
    {
      $data['giro_status'] = 3;
    }
    else //update due date
    {
    }

    $sql[] = $base->db->getUpdateSql($rs,$data);

    //$this->myprint_r($sql);exit;

    if($data['MSG']=="")
      $data['MSG'] = $base->array_execute($sql);

    if ($data['MSG'] == '') //ok
    {
      $base->db->commitTrans();
      $this->redirect("?mod=payment&cmd=list_giro&__submenu={$data['sub']}&".MYSID);
    }
    else //error
    {
      $base->db->rollbackTrans();
      $this->pesan = '<font color=red>'.$data['MSG'].'</font>';
      $this->sub_add_giro($base);
    }
  }/*}}}*/


  //braw ok
  function sub_add_giro_act_orig($base)/*{{{*/
  {        
    $glgid  = $this->get_var('glgid',0);
    $rs     = $base->dbQuery("select * from gl_giro where glgid=$glgid");

    $bank_id = $this->get_var('bank_coid',(!$rs->EOF?$rs->fields['bank_coid']:0));
    $rs_bank = $base->dbQuery("select coname,coid from company0 where is_bank=true");  
    $gcid    = $base->dbGetOne("Select curid from company0 where coid=$bank_id and is_bank=true");
    $gcid    = ($gcid)?$gcid:0;
    if ($gcid == 0) $gcid = 1;

    $rs_cek  = $base->dbQuery("select * from gl_giro where upper(giro_code)=upper('".$this->get_var('giro_code')."') 
      and bank_coid={$bank_id} and glgid<>$glgid");
    loadclass('dateparse');          

    if ($this->get_var('act','save')=='delete')
      $giro_status = 1;
    else
      $giro_status = $this->get_var('giro_status');

    $supplier_id = $this->get_var('supplier_id');
    
    $data    = array(
      //'glgid'         => $glgid,
      'giro_code'     => $this->get_var('giro_code'),
      'giro_date'     => dateparse::iddate2isodate($this->get_var('giro_date')),
      'giro_due_date' => dateparse::iddate2isodate($this->get_var('giro_due_date')),      
      'giro_desc'     => $this->get_var('giro_desc'),
      'giro_value'    => $this->get_var('giro_value'),
      'giro_status'   => $giro_status,
      'bank_coid'     => $bank_id,      
      'gcid'          => $gcid,      

      'MSG'           => ($rs_cek->EOF?'':'Kode giro : '.$this->get_var('giro_code').", sudah ada."),
      'MOD'           => 'payment',
      'sub'           => $this->get_var('__submenu'),      
      'supplier_coid' => $supplier_id,
    );

    $sql = array();
    if ($rs->EOF)
    {
      $data['create_id']     = $_SESSION['userdata']->pid;
      $data['modify_id']     = $_SESSION['userdata']->pid;

      $sql[] = $base->db->getInsertSql($rs,$data);
    }
    else
    {
      $data['modify_id']     = $_SESSION['userdata']->pid;        
      $data['modify_time']   = "now()";

      $sql[] = $base->db->getUpdateSql($rs,$data);
    }

    if($data['MSG']=="")
      $data['MSG'] = $base->array_trans_execute($sql);

    if ($data['MSG'] == '') //ok
    {
      $this->redirect("?mod=payment&cmd=list_giro&__submenu={$data['sub']}&".MYSID);
    }
    else //error
    {
      $this->pesan = '<font color=red>'.$data['MSG'].'</font>';
      $this->sub_add_giro($base);
    }


    //$tpl    = $base->_get_tpl('finance_add_giro.html');  
    //$tpl->assign($data);
    //$this->tpl = $tpl;
  }/*}}}*/

  function sub_print_giro ($base)/*{{{*/
  {
    $tpl = $this->sub_add_giro($base,'print_giro.html');

    $this->tpl = $tpl;
  }/*}}}*/

  //braw ok
  function sub_cashing($base)/*{{{*/
  {
    //$base->db->debug = true;
    $glgid = intval($this->get_var('glgid',0));
    loadclass('dateparse');
    $cash_date = dateparse::iddate2isodate($this->get_var('cash_date',date('d-m-Y')));
    $giro_code = $this->get_var('giro_code');
    
    if ($glgid == 0)
    {
      die('Please set ID.');
    }
    $base->db->beginTrans();
    $sql = "SELECT * FROM gl_giro WHERE glgid=$glgid FOR UPDATE";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $base->db->rollbackTrans();
      die('Data Not Found.');
    }
    if ($rs->fields['giro_status']==4)
    {
      $base->db->rollbackTrans();
      die('Cheque is already cashed');
    }
    $sql = "UPDATE gl_giro SET giro_status=4,modify_time=NOW(),
      cash_date='$cash_date', modify_id=".$_SESSION['userdata']->pid."
      WHERE glgid=$glgid";
    $ok = $base->dbquery($sql);
    if ($ok)
      $base->db->commitTrans();
    else
      $base->db->rollbackTrans();
    $this->tpl = $base->getMessagePage("Update Done.<script>location.replace('?mod=payment&cmd=add_giro&glgid=$glgid&".MYSID."');</script>");
  }/*}}}*/


}

// vim: sw=2 ts=2 foldmethod=marker cindent 
?>
