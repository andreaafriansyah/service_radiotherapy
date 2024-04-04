<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2010-02-02 12:41:54 PM
 * Showing main App finance_ap
 *
*/

define('PPN_SETELAH_BIAYA', false);

loadClass('dateparse');

class finance_ap extends modules
{
  var $tpl = "";
  var $modname = "Finance";
  var $pesan = "";
  
	var $msg = '';

  //parameter 'base' is a caller class that extends base class
    function finance_ap(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("finance_ap: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("finance_ap: no submenu '$submenu' function");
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

  function sub_finance_ap_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->Assign('SUBMODULE',$base->getLang('Setup'));
    $tpl->defineDynamicBlock('lst');

    $menus = array(
      $base->getLang('Supplier\'s Invoce') => "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
      //$base->getLang('Supplier\'s Invoice') => "?mod=finance_ap&cmd=register_invoice&".MYSID,
      $base->getLang('A/P Purchasing') => "?mod=finance_ap&cmd=list_ap&".MYSID,
      $base->getLang('A/P Doctor Payment') => "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
      //$base->getLang('A/P Doctor Payment') => "?mod=doctor_ap&cmd=list_ap&".MYSID,
      //$base->getLang('Add A/P') => "?mod=finance_ap&cmd=input_ap&".MYSID,
      //$base->getLang('List SPBK') => "?mod=finance_ap&cmd=list_invoice_spbk&".MYSID,
      //$base->getLang('Add SPBK') => "?mod=finance_ap&cmd=invoice_spbk&".MYSID,
      $base->getLang('A/P Migration') => "?mod=finance_ap&cmd=list_ap_migration&".MYSID,
      $base->getLang('A/P Reporting (NEW)') => "?mod=finance_ap&cmd=ap_report_list&".MYSID,
      //$base->getLang('Aging A/P') => "?mod=finance_ap&cmd=aging_ap&".MYSID,
      //$base->getLang('Cancelled A/P') => "?mod=finance_ap&cmd=list_c_ap&".MYSID,
      $base->getLang('A/P Payment') => "?mod=finance_ap&cmd=list_payment&".MYSID,
      //$base->getLang('A/P Settlement Rep.') => "?mod=finance_ap&cmd=settlement_report&".MYSID,
      $base->getLang('Bank Statement Reconciliation.') => '?mod=payment&cmd=list_giro&' . MYSID,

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

  //v3 ok
  function sub_list_ap ($base){
  
  //start dikdik
	$tpl    = $base->_get_tpl('list_finance_ap.html');
    $tpl->defineDynamicBlock(array('row'));    
	$startdate = $this->get_var('startdate',date('d-m-Y'));
	$enddate = $this->get_var('enddate',date('d-m-Y'));
    
	$noap		= $this->get_var('noap');	
	$nopo		= $this->get_var('nopo');	
	$supinv		= $this->get_var('supinv');	
	$supp		= strtoupper($this->get_var('supp'));	
	$start		= $this->get_var('startdate');	
	$end		= $this->get_var('enddate');	
	$filt		= $this->get_var('filter');	
	
	#if($_SESSION['userdata']->pid=='1') $base->db->debug =true;

	if ($filt == 1){
		$filt		= "AND aa.glstatus ='1'";
	}elseif ($filt ==2){
		$filt		= "AND aa.glstatus ='2'";
	}elseif ($filt ==3){
		$filt		= "AND aa.glstatus ='3'";
	}elseif ($filt ==4){
		$filt		= "AND aa.glstatus ='4'";		
	}else{
		$filt		= "";
	}
	
	if ($noap !=""){ $apcode		= "AND a.reff_code = '$noap' ";	}
	if ($nopo !=""){ $pocode		= "AND a.other_reff_code = '$nopo' ";}
	if ($supinv !=""){ $supin		= "AND a.other_code = '$supinv' "; }
	if ($supp !=""){ $suppx		= "AND UPPER(c.nama_supp) like  '%$supp%' ";}
	
    $sql = " SELECT a.credit, DATE(a.trans_date) AS trans_date,DATE(a.reff_date) AS duedate, aa.gltid
				,a.reff_code AS apcode, a.other_reff_code AS pocode
				,a.other_code AS ref_text, c.nama_supp
				,'<div align=\'right\'>'|| format_money(SUM(-1 * get_deb_cre_value(a.debet,a.credit)))||'</div>'
				,aa.recurring_note AS mynote
							,zz.name_real
	,get_list_status('list_ap',aa.glstatus,'?mod=finance_ap&cmd=input_ap&__submenu=5&mystatus='||aa.glstatus||'&gaaid='||aa.gltid||'&TMV3=fb36f2e60d4288beaac43822e8f465bb') as mystat
            FROM 
					(SELECT * FROM gl_trans a WHERE a.gttid=6 AND a.other_id IS NULL) aa
					JOIN (SELECT * FROM gl_transdetail a WHERE a.gttid=6) a ON (aa.gltid=a.gltid)
					JOIN mst_supplier c ON (c.coid=a.coid AND c.coaid_ap=a.coaid)
					JOIN person zz ON (zz.pid = aa.create_id)
            WHERE 1=1 
			
			$apcode
			$pocode
			$supin
			$suppx
			$filt
			AND DATE(a.trans_date) BETWEEN date('$startdate') AND date('$enddate') 
            GROUP BY 
			a.credit
            ,DATE(a.trans_date),DATE(a.reff_date)
            ,a.reff_code, a.other_reff_code, c.nama_supp 
            ,a.other_code
            ,get_list_status('list_ap',aa.glstatus,'?mod=finance_ap&cmd=input_ap&__submenu=5&mystatus='||aa.glstatus||'&gaaid='||aa.gltid||'&TMV3=fb36f2e60d4288beaac43822e8f465bb')
            ,aa.recurring_note,zz.name_real, aa.gltid ";


	#echo "<pre>".$sql."</pre>";	
    if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=list_ap";
    }
    $link .= $add_link;

    global $QUERY_STRING;
    $QUERY_STRING = $link;  
      
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false;
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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

    if ($rs->recordCount()<1)
    {
      $tpl->assign('row','<tr><td colspan="11" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
    }
    
    $no=1*$arr['row']*$base->kcfg['maxnum'];

    
   while (!$rs->EOF)
    {
        $tpl->assignDynamic('row',array(
              'VNO'         			=> ++$no,
              'VAPDATE'         		=> date('d-m-Y',strtotime($rs->fields['trans_date'])),
              'VDUEDATE'         		=> date('d-m-Y',strtotime($rs->fields['duedate'])),
			  'VAP'						=> $rs->fields['apcode'],
			  'VPO'						=> $rs->fields['pocode'],
			  'VSUPPINVO'				=> $rs->fields['ref_text'],
			  'VSUPP'					=> $rs->fields['nama_supp'],
			  'VNOTE'					=> $rs->fields['mynote'],
			  'VUSER'					=> $rs->fields['name_real'],
			  'VSTATUS'					=> $rs->fields['mystat'],
			  'VJUMLAH'					=> $this->format_money($base,$rs->fields['credit'],false,2),
              'VGLTID'                  => $rs->fields['gltid']
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }
    	
	
	
	$tpl->assign(array(
	'AP TITLE'		=> 'List A/P Purchasing',
	'AP'			=> 'AP#',
	'APVALUE'		=> $this->get_var('noap'),
	'POVALUE'		=> $this->get_var('nopo'),
	'SINVVALUE'		=> $this->get_var('supinv'),
	'SUPVALUE'		=> $this->get_var('supp'),
	'PO'			=> 'PO#',
	'no'			=> 'NO	',
	'apdate'		=> 'A/P DATE',
	'duedate'		=> 'DUE DATE',
	'suppinvo'		=> 'SUPPLIER INVOICE',
	'supp'			=> 'SUPPLIER',
	'jumlah'		=> 'JUMLAH',
	'note'			=> 'NOTE',
	'user'			=> 'USER',
	'status'		=> 'STATUS',
	'PERIODA'		=> 'PERIODA',
	'SUPPLIER INVOICE'		=> 'SUPPLIER INVOICE',
	'SUPPLIER'		=> 'SUPPLIER',
	'Tampil'		=> $base->getLang('Tampil'),
	'TGLS'			=> $startdate,
	'TGLE'			=> $enddate,
	'ACTION'		=> '?mod=finance_ap&cmd=list_ap',
	));
	
	
    $this->tpl = $tpl;
	
	//end dikdik
  }
  
  function sub_list_ap_aslinyah ($base)/*{{{*/
  {
    //$base->db->debug = true;
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=finance_ap&cmd=input_ap&__submenu=5";
    $key = strtolower($this->get_var('key'));
    
    $tpl->Assign('ONE',"<form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=finance_ap&cmd=input_ap&".MYSID."')\" value=\"Add A/P Purchasing\"></form>");
    $tpl->parseConcat();
 
    $sql_old = "SELECT 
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
        left join stb_gudang_kecil_d tpod on gao.reff_id=tpod.kode_terima_d
        left join stb_gudang_kecil tpo on tpod.kode_stbgk=tpo.kode_stbgk
        left join spb_gudang_besar po on tpo.kode_po=po.kode_spbgb
        left join mst_supplier co on gaa.coid=co.coid
        WHERE gaa.mytype<100 and (gaa.mytype<>2 and gaa.mytype<>3 and gaa.mytype<>4 and gaa.mytype<>5) {OWHERE} 
        GROUP BY gaa.duedate, po.kode_spbgb, gaa.ref_text,
          co.nama_supp, gaa.myamount, gaa.mystatus, gaa.gaaid,gaa.ref_id,gaa.mydate,gaa.mynote
        ORDER BY gaa.gaaid DESC,gaa.duedate DESC";
    //echo $sql;
    $sql = "SELECT DATE(a.trans_date) AS trans_date,DATE(a.reff_date) AS duedate
            ,a.reff_code AS apcode, a.other_reff_code AS pocode
            ,a.other_code AS ref_text, c.nama_supp
            ,'<div align=\'right\'>'|| format_money(SUM(-1 * get_deb_cre_value(a.debet,a.credit)))||'</div>'
            ,aa.recurring_note AS mynote
						,zz.name_real
            ,get_list_status('list_ap',aa.glstatus,'{$urladd}&mystatus='||aa.glstatus||'&gaaid='||aa.gltid||'&".MYSID."') as mystat
            FROM 
            (SELECT * FROM gl_trans a WHERE a.gttid=6 AND a.other_id IS NULL) aa
            JOIN (SELECT * FROM gl_transdetail a WHERE a.gttid=6) a ON (aa.gltid=a.gltid)
            JOIN mst_supplier c ON (c.coid=a.coid AND c.coaid_ap=a.coaid)
						JOIN person zz ON (zz.pid = aa.create_id)
            WHERE 1=1 {OWHERE}
            GROUP BY 
            DATE(a.trans_date),DATE(a.reff_date)
            ,a.reff_code, a.other_reff_code, c.nama_supp 
            ,a.other_code
            ,get_list_status('list_ap',aa.glstatus,'{$urladd}&mystatus='||aa.glstatus||'&gaaid='||aa.gltid||'&".MYSID."')
            ,aa.recurring_note,zz.name_real";

    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_ap','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['orderby'] = "f[nama_supp]=y&f[duedate]=y&f[ref_text]=y&f[pocode]=y&f[apcode]=AP#&f[mystat]=y";
    $ag->modval['list']['gridHeader'] = "f[]=AP Date&f[]=Due Date&f[]=AP#&f[]=PO#&f[]=Supplier Invoice#&f[]=Supplier&f[]=Jumlah&f[]=Note&f[]=User&f[]=Status";    
    //$ag->modval['list']['filter_fields'] = "f[mystatus@eq@2]=Not Processed&f[mystatus@eq@3]=Tobe Approved by Manajer&f[mystatus@eq@1]=Rejected&f[mystatus@eq@4]=Tobe Approved by VP/PresDir&f[mystatus@neq@-1]=ALL";   
    $ag->modval['list']['filter_fields'] = "f[glstatus@eq@2]=Not Processed&f[glstatus@eq@1]=Rejected&f[glstatus@eq@3]=Tobe Approved by Manajer&f[glstatus@eq@4]=Approved&f[glstatus@neq@-1]=ALL";   

    //export to excell
    $ag->modval['list']['export_xls'] = 'y';
    
    $ag->modval['list']['search_date_range'] = "f[aa.trans_date]=y";
    $ag->modval['list']['search_fields'] = "f[a.reff_code]=AP#&f[a.other_reff_code]=PO#&f[a.other_code]=SUPPLIER INVOICE#&f[c.nama_supp]=SUPPLIER&f[aa.trans_date]=AP DATE (yyyy/mm/dd-yyyy/mm/dd)";
        


    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by Manajer&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Approved&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();
    $this->tpl = $tpl;
  }/*}}}*/
  //v3 ok
  
  function sub_list_ap_consignee ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('finance_ap_consignee_list.html');
    
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','hidexls'));
      $tpl->assign('hidexls','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=list_ap_consignee.xls');

      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd     = fopen ($filename, "r");
      $css    = fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
      $fd     = fopen ($filename, "r");
      $css    .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
      $fd     = fopen ($filename, "r");
      $css    .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $newtpl = $base->_get_tpl('one_var.html');
      $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
      $newtpl->parseConcat();
    }
    else
    {
      $tpl->defineDynamicBlock(array('row'));
    }
    
    $tipe_cari = $this->get_var('tipe_cari');
    $key       = trim($this->get_var('key'));
    $tgl1      = $this->get_var('tgl1',date('d-m-Y'));
    $tgl2      = $this->get_var('tgl2');
    $cb_status = $this->get_var('status','0');
    
    $tpl->assign(array(
          'TITLE'          => $base->getLang('List A/P Purchasing Consignee Invoice'),
          'Tipe Pencarian' => $base->getLang('Tipe Pencarian'),
          'Tanggal Awal'   => $base->getLang('Tanggal Awal'),
          'Tanggal Akhir'  => $base->getLang('Tanggal Akhir'),
          'VKEY'           => $key,
          'VTGL1'          => $tgl1,
          'VTGL2'          => $tgl2,
          'Views'          => $base->getLang('Views'),
          'New'            => $base->getLang('New'),
          'All'            => $base->getLang('All'),
          'Not Processed'  => $base->getLang('Not Processed'),
          'Rejected'       => $base->getLang('Rejected'),
          'Approved'       => $base->getLang('Approved'),
          'TIPE1'          => ($tipe_cari=='kode_ap')?"selected='selected'":"",
          'TIPE2'          => ($tipe_cari=='kode_po')?"selected='selected'":"",
          'TIPE3'          => ($tipe_cari=='supplier')?"selected='selected'":"",
          'STAT0'          => ($cb_status=='0')?"selected='selected'":"",
          'STAT1'          => ($cb_status=='1')?"selected='selected'":"",
          'STAT2'          => ($cb_status=='2')?"selected='selected'":"",
          'STAT3'          => ($cb_status=='3')?"selected='selected'":"",
          'STAT4'          => ($cb_status=='4')?"selected='selected'":"",
		  'SID'           => MYSID
    ));
    
    $addSQL = "";
    
    if(($tipe_cari=='kode_ap') && ($key!=''))
        $addSQL = " AND UPPER(a.reff_code) LIKE UPPER('%$key%')";
    
    if(($tipe_cari=='kode_po') && ($key!=''))
        $addSQL = " AND UPPER(a.reff_name) LIKE UPPER('%$key%')";
    
    if(($tipe_cari=='supplier') && ($key!=''))
        $addSQL = " AND UPPER(c.nama_supp) LIKE UPPER('%$key%')";
    
    
    if ($tgl1 != '' && $tgl2 != '')
    {
      $addSQL .= " AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
    }
    elseif ($tgl1 != '')
    {
      $addSQL .= " AND DATE(a.trans_date) = DATE('$tgl1')";
    }

    if ($addSQL == '') //baru ..
    {
      $addSQL = "AND 1=2";
    }

    if($cb_status!='0')
        $addSQL .= " AND a.glstatus={$cb_status}";
    
    
    $sql = "SELECT a.gltid, a.trans_date AS tgl_ap, a.reff_date AS tgl_due, a.reff_code AS kode_ap,
                   a.reff_name AS kode_po, c.nama_supp, a.recurring_note AS ket, a.glstatus, b.credit AS jumlah
            FROM gl_trans a
            INNER JOIN gl_transdetail b ON(a.gltid=b.gltid AND b.gttid_type=6)
            INNER JOIN mst_supplier c ON (a.coid=c.coid)
            WHERE a.gttid=6 AND a.other_id=2 {$addSQL}
            ORDER BY a.reff_code DESC";
            
    if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    }
    $link .= $add_link;

    global $QUERY_STRING;
    $QUERY_STRING = $link;  
      
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false;
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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

    if ($rs->recordCount()<1)
    {
      $tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data tidak ditemukan.').'Tanggal atau keywords harus diisi</td></tr>');
    }
    
    $no=1*$arr['row']*$base->kcfg['maxnum'];
    while (!$rs->EOF)
    {
        $gltid = $rs->fields['gltid'];
        
        if($rs->fields['glstatus']=='1')
        {
            $status   = "<img src='images/mark1.gif' border='0' title='detail' style=\"cursor: pointer;\" onclick=\"window.location.replace('?mod=finance_ap&cmd=input_ap_consignee&act=2&status=1&id={$gltid}&kode_po=".$rs->fields['kode_po']."');\"/>";
            $mystatus = "Rejected";
        }
        if($rs->fields['glstatus']=='2')
        {
            $status   = "<img src='images/documents.gif' border='0' title='detail' style=\"cursor: pointer;\" onclick=\"window.location.replace('?mod=finance_ap&cmd=input_ap_consignee&act=2&status=2&id={$gltid}&kode_po=".$rs->fields['kode_po']."');\" />";
            $mystatus = "Draft";
        }
        if($rs->fields['glstatus']=='3')
        {
            $status   = "<img src='images/processed.gif' border='0' title='detail' style=\"cursor: pointer;\" onclick=\"window.location.replace('?mod=finance_ap&cmd=input_ap_consignee&act=2&status=3&id={$gltid}&kode_po=".$rs->fields['kode_po']."');\"/>";
            $mystatus = "Processed";
        }
        if($rs->fields['glstatus']=='4')
        {
            $status   = "<img src='images/mark4.gif' border='0' title='detail' style=\"cursor: pointer;\" onclick=\"window.location.replace('?mod=finance_ap&cmd=input_ap_consignee&act=2&status=4&id={$gltid}&kode_po=".$rs->fields['kode_po']."');\"/>";
            $mystatus = "Approved";
        }
        
        $tpl->assignDynamic('row',array(
              'VNO'         => ++$no,
              'VAP_DATE'    => date('d-m-Y',strtotime($rs->fields['tgl_ap'])),
              'VDUE_DATE'   => date('d-m-Y',strtotime($rs->fields['tgl_due'])),
              'VKODE_AP'    => $rs->fields['kode_ap'],
              'VKODE_PO'    => $rs->fields['kode_po'],
              'VSUPPLIER'   => $rs->fields['nama_supp'],
              'VJUMLAH'     => number_format($rs->fields['jumlah'],0,',','.'),
              'VNOTE'       => $rs->fields['ket'],
              'VSTATUS'     => ($this->get_var('xls')=='yes')?$mystatus:$status
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }
    
    if ($this->get_var('xls') == 'yes')
    {
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_list_c_ap($base)/*{{{*/
  {
	$tpl    = $base->_get_tpl('list_cancel_ap_invoice.html');
    $tpl->defineDynamicBlock(array('row'));    
	$startdate = $this->get_var('startdate',date('d-m-Y'));
	$enddate = $this->get_var('enddate',date('d-m-Y'));
    
	$noap		= $this->get_var('noap');	
	$nopo		= $this->get_var('nopo');	
	$nogl		= $this->get_var('nogl');	
	$supp		= $this->get_var('supp');	
	$supinv		= $this->get_var('supinv');	
	$start		= $this->get_var('startdate');	
	$end		= $this->get_var('enddate');	
	$filt		= $this->get_var('filter');	


	if ($filt == 1){
		$filt		= "AND aa.glstatus ='1'"; //rejected
		$filt1		= "selected";
		$filt2		= "";
		$filt3		= "";
		$filt4		= "";
	}elseif ($filt ==2){
		$filt		= "AND aa.glstatus ='2'"; //not processed
		$filt1		= "";
		$filt2		= "selected";
		$filt3		= "";
		$filt4		= "";
	}elseif ($filt ==3){
		$filt		= "AND aa.glstatus ='3'"; //Tobe Approved by Manager
		$filt1		= "";
		$filt2		= "";
		$filt3		= "selected";
		$filt4		= "";
	}elseif ($filt ==4){
		$filt		= "AND aa.glstatus ='4'"; //Approved
		$filt1		= "";
		$filt2		= "";
		$filt3		= "";
		$filt4		= "selected";
	}else{
		$filt		= ""; //ALL
	}
	
	if ($noap !=""){ $apcode		= "AND UPPER(a.reff_code) LIKE '%".strtoupper($noap)."%' ";	}
	if ($nopo !=""){ $pocode		= "AND UPPER(a.other_reff_code) LIKE '%".strtoupper($nopo)."%' ";}
	if ($nogl !=""){ $gcode			= "AND UPPER(a.gcode LIKE) '%".strtoupper($nogl)."%' ";}
	if ($supp !=""){ $suppx			= "AND UPPER(c.nama_supp) LIKE  '%".strtoupper($supp)."%' ";}
	if ($supinv !=""){ $supin		= "AND a.other_code = '$supinv' "; }
	
	$sql = " SELECT 
				a.reff_code AS apcode,a.other_reff_code AS pocode
				, c.nama_supp AS coname
				,format_money(SUM(-1 * get_deb_cre_value(a.debet,a.credit))) as jumlah
				,pe.name_real||' , '||format_id_date(a.modify_time) AS cancelby
				,aa.gcode
				,DATE(a.trans_date) AS trans_date
				,get_list_status('list_ap',aa.glstatus,'') as mystat
			FROM 
				(SELECT * FROM gl_trans_backup a WHERE a.gttid=6) aa
				JOIN (SELECT * FROM gl_transdetail_backup a WHERE a.gttid=6) a ON (aa.gltid=a.gltid)
				JOIN mst_supplier c ON (c.coid=a.coid AND c.coaid_ap=a.coaid)
				LEFT JOIN person pe ON (a.modify_id=pe.pid)
			WHERE 1=1 {$filt} $apcode $gcode $suppx	
				AND DATE(a.trans_date) BETWEEN date('$startdate') AND date('$enddate') 
			GROUP BY 
				DATE(a.trans_date)
				,a.reff_code, a.other_reff_code, c.nama_supp 
				,aa.gcode, pe.name_real||' , '||format_id_date(a.modify_time)
				,get_list_status('list_ap',aa.glstatus,'')
				,aa.recurring_note";
	//echo "<pre>".$sql."</pre>";	
	
   if(!empty($this->P))	$arr=$this->P;
	else if(!empty($this->Q))	$arr=$this->Q;
	foreach($arr as $k => $v){
		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	}  
		
	$link .= $add_link;
	global $QUERY_STRING;
	$QUERY_STRING = $link; 
		
	$p = new TeraNavbar($base,'row');
	$maxnum = 20;
	$rs = $p->Execute($sql,$maxnum,10);
	$l = "";
	$links = $p->getlinks("all", "on");
	for ($y = 0; $y < count($links); $y++)
	{
		$l .= $links[$y] . "&nbsp;&nbsp;";
	}
	$tpl->assign('PREVNEXT',$l);
	if($rs->EOF)
	{
		$tpl->assign('row','<tr><td colspan="9">tidak ada data</td></tr>');
	}
	$no = 1+$arr['row']*$maxnum;


   while (!$rs->EOF)
    {
        $tpl->assignDynamic('row',array(
              'VNO'         			=> $no,
              'VAPDATE'         		=> date('d-m-Y',strtotime($rs->fields['trans_date'])),
              'VDUEDATE'         		=> date('d-m-Y',strtotime($rs->fields['duedate'])),
              'VDATE'         		=> date('d-m-Y',strtotime($rs->fields['duedate'])),
			  'VAP'						=> $rs->fields['apcode'],
			  'VPO'						=> $rs->fields['pocode'],
			  'VSUPPINVO'				=> $rs->fields['ref_text'],
			  'VSUPLIER'					=> $rs->fields['coname'],
			  'VCANCELBY'					=> $rs->fields['cancelby'],
			  'VGL'					=> $rs->fields['gcode'],
			  'VSTATUS'					=> $rs->fields['mystat'],
			  'VJUMLAH'					=> $rs->fields['jumlah'],
        ));
        $no++;
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }
    	
	
	
	$tpl->assign(array(
	'TITLE'		=> 'List Cancelled A/P Invoice',
	'AP'			=> 'AP#',
	'APVALUE'		=> $this->get_var('noap'),
	'POVALUE'		=> $this->get_var('nopo'),
	'SINVVALUE'		=> $this->get_var('supinv'),
	'SUPVALUE'		=> $this->get_var('supp'),
	'GLVALUE'		=> $this->get_var('nogl'),
	'PO'			=> 'PO#',
	'no'			=> 'NO	',
	'apdate'		=> 'A/P DATE',
	'duedate'		=> 'DUE DATE',
	'suppinvo'		=> 'SUPPLIER INVOICE',
	'supp'			=> 'SUPPLIER',
	'jumlah'		=> 'JUMLAH',
	'note'			=> 'NOTE',
	'user'			=> 'USER',
	'status'		=> 'STATUS',
	'PERIODA'		=> 'PERIODA',
	'SUPPLIER INVOICE'		=> 'SUPPLIER INVOICE',
	'SUPPLIER'		=> 'SUPPLIER',
	'Tampil'		=> $base->getLang('Tampil'),
	'TGLS'			=> $startdate,
	'TGLE'			=> $enddate,
	'ACTION'		=> '?mod=finance_ap&cmd=list_ap',
	'SID'			=> MYSID,
	'filt1'			=> $filt1,
	'filt2'			=> $filt2,
	'filt3'			=> $filt3,
	'filt4'			=> $filt4,
	));
	
	
    $this->tpl = $tpl;
  }/*}}}*/
  
  //braw ok
  function sub_list_c_ap_old ($base)/*{{{*/
  {
    //$base->db->debug = true;
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=finance_ap_noheader&cmd=input_ap&__submenu=5";
    $key = strtolower($this->get_var('key'));
    
   /*echo"<script language='javascript'>alert('$key');</script>";*/
    
    //$base->db->debug=true;
    
    
    $sql = "SELECT
				format_apcode(gaa.ref_id,gaa.mydate,gaa.gaaid) AS apcode,
        kode_spbgb AS pocode,
        co.nama_supp AS coname,
        '<div align=\'right\'>'|| format_money(gaa.myamount)||'</div>',
        pe.name_real AS cancelby,
        vga.glcode,vga2.glcode AS revglcode,
        get_list_status('list_ap',gaa.mystatus,'{$urladd}&gaaid='||gaa.gaaid||'&mystatus='||gaa.mystatus||'&".MYSID."')

        FROM gl_ap_ar gaa
        left join gl_ar_ap_others gao on gaa.gaaid=gao.gaaid
        left join stb_gudang_kecil_d tpod on gao.reff_id=tpod.kode_terima_d
        left join stb_gudang_kecil tpo on tpod.kode_stbgk=tpo.kode_stbgk
        left join spb_gudang_besar po on tpo.kode_po=po.kode_spbgb
        left join mst_supplier co on gaa.coid=co.coid
        left join person pe ON (gaa.modify_id=pe.pid)
        LEFT JOIN v_gl_trans vga ON ((vga.gttid=6 OR vga.gttid=22) AND vga.reff_id=gaa.gaaid)
        left join v_gl_trans vga2 on (vga2.reff_id=vga.gltid AND vga2.is_revjournal='t')
        WHERE gaa.mytype=4 {OWHERE} 
        GROUP BY gaa.duedate, po.po_id, po.kode_spbgb,po.tgl_spbgb, gaa.ref_text,
          co.nama_supp, gaa.myamount, gaa.mystatus, gaa.gaaid,gaa.ref_id,gaa.mydate,
          pe.name_real,vga.glcode,vga2.glcode
        ORDER BY gaa.gaaid DESC,gaa.duedate DESC";
    //echo $sql;
    $sql = "SELECT 
            a.reff_code AS apcode,a.other_reff_code AS pocode
            , c.nama_supp AS coname
            ,'<div align=\'right\'>'|| format_money(SUM(-1 * get_deb_cre_value(a.debet,a.credit)))||'</div>'
            ,pe.name_real||' , '||format_id_date(a.modify_time) AS cancelby
            ,aa.gcode
            ,DATE(a.trans_date) AS trans_date
            ,get_list_status('list_ap',aa.glstatus,'') as mystat
            FROM 
            (SELECT * FROM gl_trans_backup a WHERE a.gttid=6) aa
            JOIN (SELECT * FROM gl_transdetail_backup a WHERE a.gttid=6) a ON (aa.gltid=a.gltid)
            JOIN mst_supplier c ON (c.coid=a.coid AND c.coaid_ap=a.coaid)
            LEFT JOIN person pe ON (a.modify_id=pe.pid)
            WHERE 1=1 {OWHERE}
            GROUP BY 
            DATE(a.trans_date)
            ,a.reff_code, a.other_reff_code, c.nama_supp 
            ,aa.gcode, pe.name_real||' , '||format_id_date(a.modify_time)
            ,get_list_status('list_ap',aa.glstatus,'')
            ,aa.recurring_note";

    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_ap','list');
    //hack: replace sql from us
    $ag->modval['list']['title'] = 'List Cancelled A/P Invoice';
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['orderby'] = "f[coname]=y&f[duedate]=y&f[ref_text]=y&f[pocode]=y&f[apcode]=AP#";
    $ag->modval['list']['gridHeader'] = "f[]=(Original) AP#&f[]=PO#&f[]=Supplier&f[]=Jumlah&f[]=Cancel By&f[]=A/P GL#&f[]=A/P Date&f[]=Status";
    $ag->modval['list']['search_fields'] = "f[a.reff_code]=AP#&f[a.other_reff_code]=PO#&f[a.other_code]=SUPPLIER INVOICE#&f[c.nama_supp]=SUPPLIER&f[a.gcode]=GL#&f[pe.name_real]=Cancel By";

    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_pop_transfer_tpo($base)/*{{{*/
  {
  	$tpl = $base->_get_tpl('select_transfer_tpo.html');
    $tpl->defineDynamicBlock(array('row'));    
    $keyw = strtoupper($this->get_var('keyw',''));
    //$base->db->debug=true;
    $sql = "select a.tid_tpo,a.no_faktur,a.final_amount,to_char(a.tdate,'DD-MM-YYYY') as tdate
			from transfer_tpo a
			left join transfer_detail_tpo b on a.tid_tpo=b.tid_tpo
			where a.status=5 and upper(a.no_faktur) like '%{$keyw}%'
			group by a.tid_tpo,a.no_faktur,a.final_amount,tdate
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
            'VKODE' => $rs->fields['no_faktur'],
            'VTGL'  => $rs->fields['tdate'],
			'VAMOUNT'  => $this->format_money($base,$rs->fields['final_amount']),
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
    
  function sub_detail_po ($base)/*{{{*/
  {
  	loadclass('modules.purchasing');
    $app = new purchasing($base,'_dummy');
    $app->sub_detail_po($base);
    $this->tpl = $app->tpl;
  }/*}}}*/

  //tmv3 not ok (konsinyasi)
  
  
  function sub_input_ap ($base)/*{{{*/
  {
    #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    //myprint_r($this->Q);
    //myprint_r($this->P); //die();
    loadclass('dateparse');
    $dpd = new dateparse;
	$tpl = $base->_get_tpl('finance_input_ap.html');
    $tpl->defineDynamicBlock(array('row'));
    $gaaid = intval($this->get_var('gaaid',0));
    $pocode = $this->get_var('pocode');
    $po = array();	    
	$tid_tpo = $this->get_var('tid_tpo',array());
	//$tid_tpo[]
	$tpo = $this->get_var('tpo',array());
	$price_m2 = $this->get_var('price_m2', array());
	$pph_23_total = $this->get_var('pph_23_total', array());
    $coaid_pph = $this->get_var('coaid_pph', array());
    $gaa = array();
    $gaa['free_due']=$this->get_var('free_due');
	$reado = ''; 
	$jum_retur = $this->get_var('jum_retur',0); 
	$arr_retid = $this->get_var('arr_retid','');
    $pph23_persen = $this->get_var('pph23_persen');
    //data A/P orig
  
    if ($gaaid <> 0)
    { 
      $reado = 'disabled';
      //data A/P dan penerimaan barang yg di assign ke A/P ini
      $sql = "select a.reff_name,a.glstatus,a.gcode,a.reff_code as apcode
        ,format_id_date(a.trans_date) AS mydate,a.other_code
        ,format_id_date(a.reff_date) AS tgl_duedate,a.recurring_note
        ,a.other_text,a.other_value,a.other_data,a.total
        ,format_id_date(a.other_date) AS other_date,a.gcid,a.curr_rate
        ,b.*, aa.isocode, aa.description AS gcdesc
        FROM gl_trans a 
        LEFT JOIN gl_currency aa ON (a.gcid=aa.gcid)
        LEFT JOIN gl_transdetail b
        ON (
            b.gltid={$gaaid} AND b.gttid=6 AND a.gltid={$gaaid} AND a.gltid=b.gltid
           )
        WHERE a.gltid={$gaaid}";
      $rs = $base->dbquery($sql);
        
      //just to make sure
      if ($rs->fields['curr_rate'] == 0) $rs->fields['curr_rate'] = 1;
      if ($rs->fields['gcid'] == 1) $rs->fields['curr_rate'] = 1;

      $gcrid = $rs->fields['curr_rate'];

      $gcode = $rs->fields['gcode'];
      $apcode = $rs->fields['apcode'];
      $tid_po = $rs->fields['reff_name'];
      $gaa['mystatus'] = $rs->fields['glstatus'];
      $orig_mystatus = $gaa['mystatus'];
      $mystatus = $gaa['mystatus'];
      $gaa['mydate'] = $rs->fields['mydate'];
      
      $due_date = $base->dbGetOne("SELECT DATE('".$rs->fields['tgl_duedate']."')-DATE(tgl_faktur) FROM gl_ap_ar WHERE ref_text='".$rs->fields['other_code']."'");
      
      
      //Begin : Add by cx 14-10-2010
      $sqldue = "(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value) UNION ALL
                 (SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))";
      $rsdue = $base->dbquery($sqldue);
      
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $due_date, false, false,0,"id='due_day' onchange='cekDueDate();' $readapp");
      
      $cek_due_date = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_value='".$due_date."'");
      
      if($cek_due_date=='')
      {
          $gaa['HIDE'] = '';
          $gaa['free_due'] = $due_date;
      }
      else
          $gaa['HIDE'] = 'display:none;';
       //end : Script 
      
      /*
      //Closed by cx 14-10-2010
      $gaa['due_day'] = $rs->fields['reff_date'];
		  //pau: due day
      if ($mystatus >= 3) $readapp = 'disabled';
      $sqldue = "SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999')";
      $rsdue = $base->dbquery($sqldue);
      if ($gaa['due_day'] == '') $gaa['due_day']=date('d-m-Y');
      $real_due_day = $base->dbGetOne("SELECT DATE('{$gaa['due_day']}')-DATE('{$gaa['mydate']}')");
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true,0, false," $readapp");
      $gaa['due_day'] .= ' TGL: '.$dpd->dbtstamp2europedate($rs->fields['reff_date']);
      //$gaa['term_payment'] = $rspo->fields['term_payment'];
      */
      
      $gaa['mynote'] = $rs->fields['recurring_note'];
      $gaa['ref_text'] = $rs->fields['other_code'];

      $gaa['discount'] = 0;
      $gaa['discount_total'] = $rs->fields['other_data'] / $rs->fields['curr_rate'];
      //echo "INI: {$rs->fields['other_data']} :: {$rs->fields['curr_rate']}";
      $gaa['biaya_transport'] = $rs->fields['total'] / $rs->fields['curr_rate'];
      $gaa['odp'] = 0;
      $gaa['ppn'] = 0;
      $gaa['ppn_val'] = $rs->fields['other_value'] / $rs->fields['curr_rate'];
      $gaa['gcrid'] = $rs->fields['curr_rate'];
      $gaa['gcid'] = $base->dbGetOne("select a.isocode||'-'|| a.description from gl_currency a where gcid=". intval($rs->fields['gcid']));
      $gaa['curr'] = $rs->fields['isocode'];
      //$gaa['faktur_pajak'] = $rs->fields['other_text'];
      $gaa['faktur_pajak'] = ($rs->fields['other_text']=='')? '010.900-13.':$rs->fields['other_text'];
      $gaa['faktur_date'] = $rs->fields['other_date'];
      //$gaa[''] = $rs->fields[''];
      $mysubtot = 0;
      while (!$rs->EOF)
      {
        if ($rs->fields['gttid_type'] == 1)//item , unbill
        {
          $mysubtot += $rs->fields['other_subtotal'];
          if ($this->get_var('tid_tpo') == '')
          {
            $tid_tpo[$rs->fields['other_id']] = $rs->fields['other_id'];
          }
          
        }
        elseif ($rs->fields['gttid_type'] == 2)
        {
          $gaa['discount_total'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['discount_total'];
        }
        elseif ($rs->fields['gttid_type'] == 3)
        {
          $gaa['ppn_val'] = $rs->fields['debet'] - $rs->fields['credit'];
      //echo "TESTAH2: HERE: gaa['ppn_val']={$gaa['ppn_val']}<br>\n";
        }
        elseif ($rs->fields['gttid_type'] == 4)
        {
          $gaa['biaya_transport'] = $rs->fields['debet'] - $rs->fields['credit'];
        }
        elseif ($rs->fields['gttid_type'] == 5)
        {
          $gaa['odp'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['odp'];
        }
        elseif ($rs->fields['gttid_type'] == 20) //selected retur
        {
          $gaa['retur'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['retur'];
        }

        elseif ($rs->fields['gttid_type'] == 8) // DP new
        {
          $gaa['dp'] = $rs->fields['debet'] - $rs->fields['credit'];
          $mysubtot += $gaa['dp'];
        }

        $rs->moveNext();
      }

      //ubah semua nilai ke currency
      if ($gcrid > 0)
      {
        $gaa['discount_total'] = $gaa['discount_total']  / $gcrid;
        $gaa['ppn_val'] = $gaa['ppn_val'] / $gcrid;
        $gaa['biaya_transport'] = $gaa['biaya_transport'] / $gcrid;
        $gaa['odp'] = $gaa['odp'] / $gcrid;
        $gaa['dp'] = $gaa['dp'] / $gcrid;
        $mysubtot = $mysubtot / $gcrid;
      }
      //echo "TESTAH3: HERE: gaa['ppn_val']={$gaa['ppn_val']}<br>\n";

      if ($mysubtot <> 0)
        $gaa['ppn'] = ($gaa['ppn_val'] / $mysubtot ) * 100;
      else
        $gaa['ppn'] = 0;
      //$gaa['ppn_val'] = 0;
      

      //echo "TESTAH4: HERE: gaa['ppn']={$gaa['ppn']}<br>\n";
      // data-data po
      $sql = "
       select a.*, a.kode_spbgb AS pocode,b.coid,
         TO_CHAR(tgl_spbgb, 'DD-MM-YYYY') as tdate,
         TO_CHAR(NOW(), 'DD-MM-YYYY') as duedate , term,
         b.nama_supp AS supplier
       from spb_gudang_besar a, mst_supplier b where TRIM( a.kode_supp)=TRIM(b.kode_supp) AND a.kode_spbgb='{$tid_po}'";
      $rspo = $base->dbQuery($sql);
              
      $po['poid'] = $rspo->fields['po_id'];
      $po['pocode'] = $rspo->fields['pocode'];
      $po['podetail'] = $rspo->EOF ? "" :
       "<a href='#' onClick='NewWindow(\"?mod=pharmacy_depot_pengadaan&cmd=edit_pengadaan&po_id=".$po['poid']."&".MYSID."\",\"detail_po\", 800, 600, \"auto\"); return false;'>detail PO</a>";
       //"<a href='#' onClick='NewWindow(\"?mod=finance_ap_noheader&cmd=detail_po&tid_po=".$tid_po."&".MYSID."\"); return false;'>detail PO</a>";
      $po['podate'] = $rspo->fields['tdate'];
      $po['ppn'] = $rspo->fields['ppn'];
      $po['pph'] = $rspo->fields['pph'];
      $po['biaya_transport_po'] = $rspo->fields['biaya_transport'];
      $po['discount'] = intval($rspo->fields['total_discount']);
      $po['term_payment'] = $rspo->fields['term_payment'];
      $po['final_amount'] = $this->format_money($base,$rspo->fields['totalall'],false,2);
      $po['coid'] = $rspo->fields['coid'];

      $po['gcid'] = intval($rspo->fields['gcid']);
      $po['curr_rate'] = $rspo->fields['curr_rate'];
      $po['supplier'] = $rspo->fields['supplier'];
      $po['SUPP'] = $po['supplier'];
      $po['ppn_persen'] = ($rspo->fields['totalall'] != 0) ? ($rspo->fields['ppn'] / ($rspo->fields['totalall'] - $rspo->fields['ppn']))*100 : 0;
      
      //print_r($po);

    }
    else //new
    {
      $tid_po = $pocode;
	  
      // data-data po
      $sql = "
       select a.*, a.kode_spbgb AS pocode,b.coid,
         TO_CHAR(tgl_spbgb, 'DD-MM-YYYY') as tdate,
         TO_CHAR(NOW(), 'DD-MM-YYYY') as duedate , a.term,
         b.nama_supp AS supplier,
         aa.isocode, aa.description as gcdesc, (select ppn from spb_gudang_besar_d x where a.po_id=x.po_id limit 1) as ppn
       from spb_gudang_besar a LEFT JOIN gl_currency aa ON (a.gcid=aa.gcid)
        , mst_supplier b
       where a.kode_supp=b.kode_supp AND a.kode_spbgb='{$tid_po}'";
      $rspo = $base->dbQuery($sql);
              
      $po['poid'] = $rspo->fields['po_id'];
      $po['pocode'] = $rspo->fields['pocode'];
      $po['podetail'] = $rspo->EOF ? "" :
       "<a href='#' onClick='NewWindow(\"?mod=pharmacy_depot_pengadaan&cmd=edit_pengadaan&po_id=".$po['poid']."&".MYSID."\",\"detail_po\", 800, 600, \"auto\"); return false;'>detail PO</a>";
       //"<a href='#' onClick='NewWindow(\"?mod=finance_ap_noheader&cmd=detail_po&tid_po=".$tid_po."&".MYSID."\"); return false;'>detail PO</a>";
      $po['podate'] = $rspo->fields['tdate'];
      $po['ppn'] = $rspo->fields['ppn'];
      $po['pph'] = $rspo->fields['pph'];
      $po['biaya_transport_po'] = $rspo->fields['biaya_transport'];
      $po['discount'] = ($rspo->fields['total_discount']);
      $po['term_payment'] = $rspo->fields['term_payment'];
      $po['final_amount'] = $this->format_money($base,$rspo->fields['totalall'],false,2);
      $po['coid'] = $rspo->fields['coid'];

      $po['gcid'] = intval($rspo->fields['gcid']);
      $po['curr_rate'] = $rspo->fields['curr_rate'];
      $po['supplier'] = $rspo->fields['supplier'];
      $po['SUPP'] = $po['supplier'];
      //$po['ppn_persen'] = ($rspo->fields['totalall'] != 0) ? ($rspo->fields['ppn'] / ($rspo->fields['totalall'] - $rspo->fields['ppn']))*100 : 0;
      $po['ppn_persen'] = $rspo->fields['ppn'];
      $reado = 'disabled';
      //data penerimaan thd PO
      /*
      $sql = "select a.reff_name,a.glstatus,a.gcode
        ,format_id_date(a.trans_date) AS mydate,a.other_code
        ,format_id_date(a.reff_date) AS reff_date,a.recurring_note
        ,a.other_text,a.other_value,a.other_data,a.total
        ,format_id_date(a.other_date) AS other_date,a.gcid,a.curr_rate
        ,b.*
        FROM gl_trans a LEFT JOIN gl_transdetail b
        ON (
            b.gltid={$gaaid} AND b.gttid=6 AND a.gltid={$gaaid} AND a.gltid=b.gltid
           )
        WHERE a.gltid={$gaaid}";
      $rs = $base->dbquery($sql);
      */
      $rs = $base->dbquery("select 1 where 1=2");
      $gaa['mystatus'] = 2;
      $orig_mystatus = $gaa['mystatus'];
      $mystatus = $gaa['mystatus'];
	
      if ($mystatus >= 3) $readapp = 'disabled';
     
      //Begin : Add by cx 14-10-2010
      $sqldue = "(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value) UNION ALL
                 (SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))";
      $rsdue = $base->dbquery($sqldue);
      
      //Linking the term of payment with due date
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $rspo->fields['term'], false, false,0,"id='due_day' onchange='cekDueDate();' $readapp");
      
      $cek_due_date = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_value='".$rspo->fields['term']."'");
      
      if($cek_due_date=='')
          $gaa['HIDE'] = '';
      else
          $gaa['HIDE'] = 'display:none;';
       //end : Script 
       
      /* Closed by cx 14-10-2010
   	  //pau: due day
      $gaa['mydate'] = date('d-m-Y');
      $gaa['due_day'] = date('d-m-Y');
      $real_due_day = $base->dbGetOne("SELECT DATE('{$gaa['due_day']}')-DATE('{$gaa['mydate']}')");
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true, false,0," $readapp");
      $gaa['due_day'] .= ' TGL: '.$dpd->dbtstamp2europedate($rs->fields['reff_date']);
      */ 
      $gaa['mydate'] = date('d-m-Y');
      $gaa['mynote'] = $rs->fields['recurring_note'];
      $gaa['ref_text'] = $rs->fields['other_code'];
      $gaa['discount'] = 0;
      $gaa['discount_total'] = $rs->fields['other_data'];
      $gaa['biaya_transport'] = $rs->fields['total'];
      $gaa['odp'] = 0;
      $gaa['ppn'] = ($rs->fields['other_value'] == '') ? $po['ppn_persen'] : 0;
      $gaa['ppn_val'] = $rs->fields['other_value'];
      $gaa['gcrid'] = $rspo->fields['curr_rate'];
      $gaa['gcid'] = $rspo->fields['isocode'] . ' ('. $rspo->fields['gcdesc'].')';
      $gaa['curr'] = $rspo->fields['isocode'];
      //$gaa['faktur_pajak'] = $rs->fields['other_text'];
      $gaa['faktur_pajak'] = ($rs->fields['other_text']=='')? '010.900-13.':$rs->fields['other_text'];
      $gaa['faktur_date'] = $rs->fields['other_date'];
      //$gaa[''] = $rs->fields[''];
      $mysubtot = 0;
      $gaa['discount_total'] = $rs->fields['credit'] - $rs->fields['debet'];
      $gaa['ppn_val'] = $rs->fields['debet'] - $rs->fields['credit'];
      $gaa['biaya_transport'] = $rs->fields['debet'] - $rs->fields['credit'];
      $gaa['odp'] = $rs->fields['credit'] - $rs->fields['debet'];
      //$gaa['ppn'] = ($gaa['ppn_val'] / $mysubtot ) * 100;
      $gaa['dp'] = $this->get_var('dpamount',0);
      

    }

    //bila ada log, tampilkan ...
	  // approval log
	  $sql  = "
			SELECT TO_CHAR(al.aldate, 'yyyy-mm-dd') AS aldate,
			al.alnote, al.alstatus, p.name_real
			FROM approval_log al, person p
			WHERE al.alby=p.pid AND al.altype=18 AND ref_id={$gaaid}";
	  $rs   = $base->dbQuery($sql);


  	$status = "<img src='images/mark".$gaa['mystatus'].".gif' width='16' height='16' align='left'>&nbsp;&nbsp;";
	  if ($gaa['mystatus']==2)
	  {
		  $status =$status."Not Processed";
      if ($rs->EOF)
      {
  		  $tpl->defineDynamicBlock('approval');
        $tpl->Assign('approval','');
      }
      else
      {
        $tpl->defineDynamicBlock(array('approval_form'));
        $tpl->Assign('approval_form','');
      }
      if ($gaa['gaaid']==0)
      {
        //$tpl->defineDynamicBlock('showhide_batal');
        //$tpl->Assign('showhide_batal','');
      }
  	}
	  else if ($gaa['mystatus']==1)
	  {
		  $status =$status."Rejected";
  		$tpl->defineDynamicBlock('approval_form');
	  	$tpl->Assign('approval_form','');
      if ($gaa['mytype'] == 4)
      {
		    $tpl->defineDynamicBlock('showhide_save');
        $tpl->Assign('showhide_save','');
        $tpl->defineDynamicBlock('showhide_batal');
        $tpl->Assign('showhide_batal','');
        $readapp = 'readonly';
      }
  	}
	  else if ($gaa['mystatus']==3)
  	{
	  	$status =$status."Tobe Approved by Manajer";
		  $tpl->defineDynamicBlock('showhide_save');
  		$tpl->Assign('showhide_save','');
	  	$readapp = 'readonly';
	  }
	  else if ($gaa['mystatus']==4)
	  {
		  $status =$status."Tobe Approved by VP/PresDir";
		  $tpl->defineDynamicBlock('approval_form');
		  $tpl->Assign('approval_form','');
		  $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      //$tpl->defineDynamicBlock('showhide_batal');
      //$tpl->Assign('showhide_batal','');

		  $readapp = 'readonly';
    }
	  else
	  {
		  $status =$status."Tobe Approved by VP/PresDir";
		  $tpl->defineDynamicBlock('approval');
		  $tpl->Assign('approval','');
		  $tpl->defineDynamicBlock('showhide_batal');
      $tpl->Assign('showhide_batal','');

    }

    $tpl->defineDynamicBlock('log');

  	if ($rs->EOF) 
    {
      $tpl->Assign('log','');
    }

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
	  }



    //assigned SJ / Order received, gaaid di filter di coding
		//$sql = "SELECT coaid FROM gl_coa WHERE default_account='T_LIABILITY_ACCT' AND allow_post='t'";
		//$coaid_pph23 = $base->dbGetOne($sql);
    
    $coaid_pph23 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pph23'");
    $coaid_pph21 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pph21'");    
		$coaid_pasal4 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pasal4'");	
    		
    $sql = "SELECT aa.*,aaa.nama_brg,bb.*, cc.pph, cc.coaid as coaid_pph, bbb.is_service FROM
      (
       --penerimaan barang
      select gltdid AS tid_tpo,other_code AS no_faktur,reff_code AS tpocode
      ,vol as vol0, debet as debet0, kode_brg as kode_brg0, kode_satuan as kode_satuan0
      ,b.curr_rate AS curr_rate0, b.gltid as tpo, b.other_subtotal AS diskon_final
      FROM gl_transdetail b
            where b.other_reff_code='{$po['pocode']}' AND b.gttid=5 AND b.gttid_type=1 AND b.gttid_sub_type<>'bonus'
      ) aa 
      JOIN mst_barang aaa ON (aa.kode_brg0=aaa.kode_brg)
      JOIN mst_kel_brg bbb ON (bbb.kel_brg=aaa.kel_brg AND bbb.is_consignee<>'t')
      LEFT JOIN (SELECT *
        FROM gl_transdetail WHERE gttid=6 AND gttid_type=1 AND other_reff_code='{$po['pocode']}') bb
      ON (aa.tid_tpo=bb.other_id)
			--PPh23
			LEFT JOIN (SELECT credit as pph, reff_id, coaid
				FROM gl_transdetail WHERE gttid=6 AND gttid_type=7 AND other_reff_code='{$po['pocode']}'
					AND coaid={$coaid_pph23}) cc
			ON (cc.reff_id=bb.gltdid)
      -- WHERE bb.other_id IS NULL
	ORDER BY aa.tpo
      ";
	
    //$base->db->debug = true;
    if ($po['pocode'] == '') $sql = 'SELECT 1 where 1=2';
    $rstpo = $base->dbQuery($sql);
	
	$faktur= $rstpo->fields['no_faktur']; //add by teguh
    
	
    $tpl->defineDynamicBlock('tpo');    
	#if($_SESSION['userdata']->pid==2) echo '<pre>'.$sql.'</pre>'; 
    if ($rstpo->EOF) 
    {
      $tpl->assign('tpo','');
      $tpl->assign('row','');
    }

    //cari coaid return inventory
    $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
    $coaid_retur = intval($base->dbGetOne($sql));
    //cari bila edit A/P, jumlah returnya bila ada
    $sql = "SELECT SUM(a.credit-a.debet) FROM gl_transdetail a
      WHERE coaid=$coaid_retur AND gltid=".intval($gaaid);
    $total_retur_inserted = floatval($base->dbGetOne($sql));

    //samain retur dgn penerimaan yg dipilih
    $sql = "SELECT reff_id,(credit-debet) AS jml 
      FROM gl_transdetail a WHERE a.coaid=$coaid_retur AND a.gltid=".intval($gaaid);
    $rs0 = $base->dbquery($sql);
    $arr_retur_selected = array();
    while (!$rs0->EOF)
    {
      $arr_retur_selected[$rs0->fields['reff_id']] = $rs0->fields['jml'];
      $rs0->moveNext();
    }


    $assigned = false;
    $no = 0;
    $ada = false;
    $total_retur = 0;
    $idretur = '0';

    //BEGIN LUKI: HACK SEMENTARA: check aja semua penerimaan bila ini show pertama
    if ((count($tid_tpo) != 0) || (($this->get_var('mydate')=='') && (count($tid_tpo) == 0)))
    {
      //$gaa['due_day'] = 30;
      //$this->Q['due_day'] = 30;
      //tambahan diskon final berdasarkan PO & sesuai dengan penerimaan
	
      if($gaaid == 0)	
      $gaa['discount_total'] = $rstpo->fields['diskon_final']; 
      while (!$rstpo->EOF)
      {
        if ($mystatus >= 3)
        {
          if ($rstpo->fields['gltid'] != $gaaid)
          {
            $rstpo->moveNext();
            continue;
          }
          else
          {
            $vis = 'disabled';
            if($tid_tpo[$rstpo->fields['tid_tpo']] == $rstpo->fields['tid_tpo'])
            {
              $tpo[$rstpo->fields['tpo']] = $rstpo->fields['tpo'];
            }
          }
        }
        elseif (($rstpo->fields['gltid'] != '') && ($rstpo->fields['gltid'] != $gaaid)) 
        {
            //jgn tampilkan sj yg di assign ke A/P lain
            $vis0 = 'style=\'display:none\' disabled';
            $vis = 'style=\'display:none\' disabled';
        }
        else
        {
          $tid_tpo[$rstpo->fields['tid_tpo']] = $rstpo->fields['tid_tpo'];
          $tpo[$rstpo->fields['tpo']] = $rstpo->fields['tpo'];
        }

        $rstpo->moveNext();
      }
      $rstpo->moveFirst();
    }
    
    //END LUKI: HACK SEMENTARA: check aja semua penerimaan bila ini show pertama

	#$gltid_tmp = $rstpo->fields['tpo'];
    //disini ngisi checkbox order received yg sdh diterima ...


if (count($tid_tpo) == 0){
$pilih		= "checked";
}else{
$pilih		= "";
}
    #$rstpo->moveFirst();
	$vtpo = 0;
    $subtot_pph23 = 0;
    while(!$rstpo->EOF)
    {
      $vis = $vis0 = '';
      if ($mystatus >= 3)
      {
        if ($rstpo->fields['gltid'] != $gaaid)
        {
          $rstpo->moveNext();
          continue;
        }
        else
        {
          $vis = 'disabled';
        }
      }
      elseif (($rstpo->fields['gltid'] != '') && ($rstpo->fields['gltid'] != $gaaid)) 
      {
          //jgn tampilkan sj yg di assign ke A/P lain
          $vis0 = 'style=\'display:none\' disabled';
          $vis = 'style=\'display:none\' disabled';
      }
      
      if($tpo[$rstpo->fields['tpo']] == $rstpo->fields['tpo'])
      {
        $tid_tpo[$rstpo->fields['tid_tpo']] = $rstpo->fields['tid_tpo']; 
      }
			
			
      //hack ... hack ... hack ...
      if ($rstpo->fields['curr_rate'] > 1)
      {
        $rstpo->fields['debet'] = $rstpo->fields['debet'] / $rstpo->fields['curr_rate'];
        $rstpo->fields['other_subtotal'] = $rstpo->fields['other_subtotal'] / $rstpo->fields['curr_rate'];
        $rstpo->fields['pph'] = $rstpo->fields['pph'] /$rstpo->fields['curr_rate'];
      }
      if ($gaa['gcrid'] > 1)
      {
        $rstpo->fields['debet0'] = $rstpo->fields['debet0'] / $gaa['gcrid'];
      }

      //if (isset($tid_tpo[$rstpo->fields['tid_tpo']]))  $assigned = true;
      if (isset($tpo[$rstpo->fields['tpo']]))  $assigned = true;
      //myprint_r($tid_tpo);

      /*if($_SESSION['userdata']->pid==2) {
	echo '<pre>';
	print_r($this->P);
	echo '</pre><hr>';
	echo '<pre>';
        print_r($this->Q);
        echo '</pre><hr>';
	}*/

      $ada = true;
	  
      //isi list sj
      #if($_SESSION['userdata']->pid==2)echo $gltid_tmp. ' = '.$rstpo->fields['tpo'].'<br />';

      if($rstpo->fields['tpo'] != $gltid_tmp)
      {
        $gltid_tmp = $rstpo->fields['tpo'];
        $tpl->assignDynamic('tpo', array(
          'tid_tpo' => $rstpo->fields['tid_tpo'],
//          'checked' => isset($tpo[$rstpo->fields['tpo']]) ? 'checked' : '',
 		  'xxx'	=> $tid_tpo,
		  'pilih'	=> $pilih,
          'checked' => isset($tpo[$rstpo->fields['tpo']]) ? 'checked' : '',
          'tpo_code'=> $rstpo->fields['tpocode'].' , Faktur: '.$rstpo->fields['no_faktur'],//.' ('.$rstpo->fields['keterangan'].')',
		  'pocode'	=> $pocode,
          'vis'    => $vis,
          'vis0'    => $vis0,
          'tpo'   => $rstpo->fields['tpo'],
        ));
        $tpl->parseConcatDynamic('tpo');
      
	  }

      //isi detail A/P ================================================
      if (isset($tid_tpo[$rstpo->fields['tid_tpo']]))
      {
        if ($rstpo->fields['kode_brg'] == '')
        {
          //timpah sama data dari DB
          $rstpo->fields['vol'] = $rstpo->fields['vol0'];
          $rstpo->fields['kode_brg'] = $rstpo->fields['kode_brg0'];
          $rstpo->fields['debet'] = $rstpo->fields['debet0'];
          $rstpo->fields['kode_satuan'] = $rstpo->fields['kode_satuan0'];
          $rstpo->fields['other_subtotal'] = $rstpo->fields['debet0'];
          //$rstpo->fields[''] = $rstpo->fields[''];
        }

        //============CHECK ADA RETUR NGGA?
      /*
        $sql = "SELECT SUM(CASE WHEN gcid=1 THEN debet-credit ELSE debet_curr-credit_curr END) AS jml FROM gl_transdetail WHERE kode_brg='{$rstpo->fields['kode_brg']}' AND reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$po['coid']}
          AND reff_id='{$tid_tpo[$rstpo->fields['tid_tpo']]}'";
    */

        $sql_retur = "SELECT 
          SUM(CASE WHEN gcid=1 THEN debet-credit ELSE debet_curr-credit_curr END) AS jml
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$po['coid']}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
          
            HAVING SUM(debet-credit) > 0";


        //echo "$sql";
        $jmlretur = $base->dbGetOne($sql_retur);
        
        //echo "TEEST8: $sql_retur $jmlretur <br>\n";

        //============CHECK BILA EDIT A/P: ada retur ga?
        //$total_retur += $jmlretur;
       $total_retur = $jmlretur;//var_dump($total_retur);
        //old
		if ($jmlretur = 0) $idretur .= ',' . $tid_tpo[$rstpo->fields['tid_tpo']];	

		//new
		if ($jmlretur > 0) $idretur =$arr_retid;	

        //myprint_r($rstpo->fields);
        if (floatval($rstpo->fields['vol'])==0)
        {
          //echo "NOL<br>";
        }
        else
        {
          //echo "GA NOL<br>";
        }
		
        if($gaaid<>0)		
        $pph_persen = (($rstpo->fields['pph'] / $rstpo->fields['vol0']) / ($rstpo->fields['other_subtotal']/$rstpo->fields['vol'])) * 100;
        else
        $pph_persen = $pph23_persen[$rstpo->fields['tid_tpo']];
         
				#$rstpo->fields['other_subtotal'] -= $rstpo->fields['pph'];
        
        $rs_tax = $base->dbQuery("SELECT CASE WHEN a.setup_name='coa_pph21' THEN 'PPh 21'
                    		WHEN a.setup_name='coa_pph23' THEN 'PPh 23'
                            WHEN a.setup_name='coa_pasal4' THEN 'Pajak Pasal 4' END, a.setup_value
                    FROM global_setup a WHERE a.setup_group='accounting' AND a.setup_name IN ('coa_pph21', 'coa_pph23', 'coa_pasal4')");
        
        switch($rstpo->fields['coaid_pph'])
        {
          case $coaid_pph21 : $tax_type = 'PPh 21'; break;
          case $coaid_pph23 : $tax_type = 'PPh 23'; break;
          case $coaid_pasal4 : $tax_type = 'Pajak Pasal 4'; break;
          default: $tax_type = '';
        }
        
        if($price_m2[$rstpo->fields['tid_tpo']]=='' OR $price_m2[$rstpo->fields['tid_tpo']]=='0')
        {
            $harga_ap = ((floatval($rstpo->fields['vol'])==0) ? 0 : (($rstpo->fields['other_subtotal'])/$rstpo->fields['vol']));
        }
        else
        {
            $harga_ap = $price_m2[$rstpo->fields['tid_tpo']];
        }
        $coaid_pph_val = $rstpo->fields['coaid_pph'];
        //$dis_pph = ($rstpo->fields['is_service'] != 't') ? 'disabled' : '';
        $tpl->assignDynamic('row', array(
          'no'  => ++$no,
          'icode'  => $rstpo->fields['kode_brg'],
          'iname'    => $rstpo->fields['nama_brg'],
          'pcs_count'   => $rstpo->fields['vol'],
          'satuan'  => $rstpo->fields['kode_satuan'],
          // *** After  modified by UQ add currency              
          'price_m2'    => ($gaa['mystatus'] < 3) ? 
            '
            <input type="hidden" name="vols['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['vol'].'">
            <input type="hidden" name="kode_brgs['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['kode_brg'].'">
            <input type="hidden" name="kode_satuans['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['kode_satuan'].'">
            <input type="hidden" name="original_prices['.$rstpo->fields['tid_tpo'].']" value="'.((floatval($rstpo->fields['vol0'])==0) ? 0 : 
            ($rstpo->fields['debet0']/$rstpo->fields['vol0'])) .'">
            <input type="text" id="idpricem2" class="classpricem2_'.$rstpo->fields['tid_tpo'].'" name="price_m2['.$rstpo->fields['tid_tpo'].']" value="'.
              ((floatval($rstpo->fields['vol'])==0) ? 0 : (($rstpo->fields['other_subtotal'])/$rstpo->fields['vol'])) .
              '" onkeyup="entryFormatMoneyFloat(this)" onblur="onchangeprice_m2(this,'.
              ((floatval($rstpo->fields['vol0'])== 0) ? 0 : ($rstpo->fields['debet0']/$rstpo->fields['vol0'])).')" style="text-align:right">' : 
              ((floatval($rstpo->fields['vol'])==0) ?  0 : (($rstpo->fields['other_subtotal'])/$rstpo->fields['vol']))  ,

          'orig_price_m2'  => ((floatval($rstpo->fields['vol0'])== 0) ? 0 : ($rstpo->fields['debet0']/$rstpo->fields['vol0'])),
          'pph23_persen'	=> ($gaa['mystatus'] < 3) ? '<input type="text" name="pph23_persen['.$rstpo->fields['tid_tpo'].']" id="pph23_id" title="'.$rstpo->fields['tid_tpo'].'" value="'.floatval($pph_persen).'" onkeyup="entryFormatMoneyFloat(this)" onblur="onchange_pph23_persen($(this).val(),'.$rstpo->fields['tid_tpo'].' )" style="text-align:center; width:65px;" '.$dis_pph.' /> ' : floatval($pph_persen),
          'tax_type'  => ($gaa['mystatus'] < 3) ? $rs_tax->getMenu2('coaid_pph['.$rstpo->fields['tid_tpo'].']', $coaid_pph_val, false, false, 0, $dis_pph) : $tax_type,
          'sale_price'  => $rstpo->fields['other_subtotal'],
          'pph_23_total'	=> floatval($rstpo->fields['pph'] / $rstpo->fields['vol']),
          'tid_tpo'		=> $rstpo->fields['tid_tpo'],
          'disc_amount'  => $rstpo->fields['other_data'],
        ));
				
        $subtot += $rstpo->fields['other_subtotal'];
        
        $subtot_pph23 += ($gaaid<>0)?$rstpo->fields['pph']:($rstpo->fields['other_subtotal']*$pph_persen/100);
        $tpl->parseConcatDynamic('row');
        //echo "TEST6: ".floatval($rstpo->fields['vol']);
      }

      $rstpo->moveNext();
    }

    if ((!$assigned))
    {
      $tpl->Assign('row','');
    }

    if (!$ada)
    {
      $tpl->Assign('tpo','');
    }

    $intpo = implode(',',$tid_tpo);
    $intpo = trim($intpo.',0', ',');
   
      //echo "TEST0: gaa['discount_total']={$gaa['discount_total']} gaa['ppn_val']={$gaa['ppn_val']}<br>\n";
    if (intval($gaa['mystatus']) < 3)
    {
      //$gaa['mystatus'] = $this->get_var('mystatus',$gaa['mystatus']);
      $gaa['mydate'] = $this->get_var('mydate',$gaa['mydate']);
      
      /* Closed by cx 14-10-2010
		  //pau: due day
      if ($this->get_var('due_day') != '')
      {
        $gaa['due_day'] = $this->get_var('due_day');
        $sqldue = "SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999')";
        $rsdue = $base->dbquery($sqldue);
        $real_due_day = $gaa['due_day'];
        $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true, false,0," ");
        $gaa['due_day'] .= ' TGL: '.$gaa['duedate'];
      }
       */ 
      
      $gaa['mynote'] = $this->get_var('mynote',$gaa['mynote']);
      $gaa['ref_text'] = $this->get_var('ref_text',$gaa['ref_text']);

      //supplier's invoice
      $sql  = "SELECT ref_text ||' ('||to_char(mydate,'dd-mm-yyyy')||') : '||format_money(myamount), ref_text FROM gl_ap_ar WHERE coid=".
        ($po['coid']=='' ? 0 : $po['coid'])." AND (mystatus=1 OR ref_text='{$gaa['ref_text']}') AND mytype=2";
      //$this->myprint_r($sql);
      $myrs = $base->dbQuery($sql);
      $gaa['ref_text'] = $myrs->getMenu2('ref_text',$gaa['ref_text'],true,0,true,'id="ref_text" class="textbox"');


      //echo "TEST5:here <br>\n";


      $gaa['discount'] = $this->get_var('discount',$gaa['discount']);
      $gaa['discount_total'] = $this->get_var('discount_total',$gaa['discount_total']);
      if ((floatval($gaa['discount']) != 0) && $gaa['discount_total']=='')
      {
        $gaa['discount_total'] = $subtot * $gaa['discount'] / 100;
        $gaa['discount'] = '';
      }
      $gaa['biaya_transport'] = $this->get_var('biaya_transport',$gaa['biaya_transport']);
      $gaa['odp'] = $this->get_var('odpamount',$gaa['odp']);
      $gaa['ppn'] = $this->get_var('ppn',$gaa['ppn']);
      $gaa['ppn_val'] = $this->get_var('ppn_val',$gaa['ppn_val']);
      $gaa['gcrid'] = $this->get_var('gcrid',$gaa['gcrid']);
      $gaa['gcid'] = $this->get_var('gcid',$gaa['gcid']);
      //$gaa['faktur_pajak'] = $this->get_var('faktur_pajak',$gaa['faktur_pajak']);
      $gaa['faktur_pajak'] = ($this->get_var('faktur_pajak',$gaa['faktur_pajak'])=='')? '010.900-13.':$this->get_var('faktur_pajak',$gaa['faktur_pajak']);
      $gaa['faktur_date'] = $this->get_var('faktur_date',$gaa['faktur_date']);
    }
//echo $gaa['ppn'];
      //echo "TESTAH9: gaa={$gaa['dp']} gcrid=$gcrid $this->get_var('dpamount')".$this->get_var('dpamount')."<br>\n";
    //outstanding D/P
    $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
    $coaid_dp = $base->dbGetOne($sql);

		$sql = "SELECT SUM(a.debet-a.credit) AS dc FROM gl_transdetail a 
      WHERE a.is_posted='t' AND a.coaid={$coaid_dp} AND a.other_reff_code='{$po['pocode']}'
      AND a.coid=".intval($po['coid']) . " AND gltid<>".intval($gaaid);
			
    if ($gaa['gcrid'] == 0) $gaa['gcrid']= 1;
    $gaa['oodp'] = floatval($base->dbGetOne($sql))/$gaa['gcrid'];

    //po dulu, baru A/P
    $tpl->assign($po);
    $tpl->assign($gaa);

    //echo "TEST1: gaa['discount_total']={$gaa['discount_total']} total_retur_inserted=$total_retur_inserted total_retur=$total_retur <br>";

    if ($total_retur_inserted != 0)
    {
      $checked_retur = 'checked';
      if ($this->get_var('do_retur') == '')
      {
        //$total_retur = $total_retur_inserted;
      }
    }

    //check kalau ap yg ada, ngga check retur
    if ((intval($gaaid) != 0) && ($total_retur_inserted == 0) && ($this->get_var('do_retur')==''))
    {
      //$total_retur = $total_retur_inserted;
      $checked_retur = '';
    }

    //new ap baru di load
    if ((intval($total_retur) == 0) && (intval($gaaid) == 0))
    {
      $total_retur_inserted = 0;
	  $total_retur = 0;
    }


    if (($this->get_var('do_retur')!='') && ($total_retur<>0))
    {
      $total_retur_inserted = $jum_retur;
      $checked_retur = 'checked';
    }

    //echo "TEST2: gaa['discount_total']={$gaa['discount_total']} total_retur_inserted=$total_retur_inserted total_retur=$total_retur <br>";

    //memperbaharui nilai PPN bila di edit
    if ($gaa['ppn'] <> 0)
    {
      $gaa['ppn_val'] = ($subtot - $gaa['discount_total'] - $gaa['odp'] + $gaa['dp'] - $total_retur_inserted) * $gaa['ppn']/100;
    }

    //echo $subtot."-".$gaa['discount_total']."-".$gaa['odp']."-".$total_retur_inserted."*".$gaa['ppn']."/100";
    //echo $gaa['ppn'];
    //timpah
    if (floatval($this->get_var('ppn_amount')) <> 0)
    {
      $gaa['ppn_val'] = floatval($this->get_var('ppn_amount'));
    }
    
    //===== NGITUNG
    $tot = $subtot - $gaa['discount_total'] - $gaa['odp'] + $gaa['ppn_val'] + $gaa['biaya_transport'] + $gaa['dp'] - $total_retur_inserted - $subtot_pph23;



    if(intval($gaaid) != 0)
    {
      $gl = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$gaaid.'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$gcode.'</a> A/P#'.$apcode;
      $tpl->assign('VGL', $gl);

    } 
    else 
    {
      $tpl->assign('VGL', '');
    }
	

    $tpl->Assign(array(
      'status'  => $status,
      'gaaid' => $gaaid,
      'READO' => $reado,
      'SID' => MYSID,
      'readapp' => $readapp,
      'SUBTOT_mon' => $this->format_money($base,$subtot,false,2),
      'myamount' => floatval($subtot),
      'sum_disc_amount' => $this->format_money($base,$gaa['discount_total'],false,2),
      'ppn_val_mon' => $this->format_money($base,$gaa['ppn_val'],false,2),
      'ppn_val_mon_h' => $gaa['ppn_val'],
      'PPN' => floatval($gaa['ppn_val']),
      'ppn_val' => $this->format_money($base,$gaa['ppn_val'],false,2),
      //'ppn' => floatval($gaa['ppn']),
      'biaya_lain' => $this->format_money($base,$gaa['biaya_transport'],false,2),
      'oodpval' => $this->format_money($base,floatval($gaa['oodp']),false,2),
      'dp' => floatval($gaa['dp']),
      'oodp' => $gaa['oodp'], 
      'TOT' => $this->format_money($base,$tot,false,2),
      'pph_val'  => floatval($pphval),
      'pph_val_mon'  => $this->format_money($base,$pphval,false,2),
      'retur' => "<a id='myretur'>".$this->format_money($base,$total_retur_inserted,false,2) . "</a><input type='hidden' name='jum_retur' id='jum_retur' value='".$total_retur_inserted."' /><input type='hidden' name='arr_retid' id='arr_retid' value='$arr_retid'>",
      'detail_retur' => ($total_retur > 0) ? "<a onCLick=\"NewWindow(this.href,'popup_jurnal',900,600,'yes');return false;\" href=\"?mod=finance_ap_noheader&cmd=detail_return&id=$idretur&coid={$po['coid']}&coaid=$coaid_retur&gaaid=$gaaid&faktur=$faktur\" target='_new' title=\"View Detail Return Item\">[detail]</a>":"",
      'cbretur' => ($total_retur > 0) ? "<input type=checkbox name='do_retur' id='do_retur' value='$total_retur' {$checked_retur} onchange=\"MWJ_findObj('myretur').innerHTML=''; if (this.checked) {MWJ_findObj('myretur').innerHTML=this.value; document.getElementById('jum_retur').value=this.value; document.getElementById('arr_retid').value='$retid';} else {MWJ_findObj('myretur').innerHTML='0,00';document.getElementById('jum_retur').value=0,00; document.getElementById('arr_retid').value='';}\" $readapp>" : (($total_retur_inserted<>0) ? "<input type='hidden' name='do_retur' value='$total_retur_inserted'>" : ""),
    ));
    
    $this->tpl = $tpl;
  }/*}}}*/
  

  function sub_input_ap___________ ($base)/*{{{*/
  {
    //$base->db->debug = true;
    //myprint_r($this->Q);
    //myprint_r($this->P); //die();
    loadclass('dateparse');
    $dpd = new dateparse;
    $tpl = $base->_get_tpl('finance_input_ap.html');
    $tpl->defineDynamicBlock(array('row'));
    $gaaid = intval($this->get_var('gaaid',0));
    $pocode = $this->get_var('pocode');
    $po = array();
    $tid_tpo = $this->get_var('tid_tpo',array());
		$price_m2 = $this->get_var('price_m2', array());
		$pph_23_total = $this->get_var('pph_23_total', array());
    $coaid_pph = $this->get_var('coaid_pph', array());
    $gaa = array();
    $gaa['free_due']=$this->get_var('free_due');
    $reado = ''; 
    //data A/P orig
    if ($gaaid <> 0)
    { 
      $reado = 'disabled';
      //data A/P dan penerimaan barang yg di assign ke A/P ini
      $sql = "select a.reff_name,a.glstatus,a.gcode,a.reff_code as apcode
        ,format_id_date(a.trans_date) AS mydate,a.other_code
        ,format_id_date(a.reff_date) AS tgl_duedate,a.recurring_note
        ,a.other_text,a.other_value,a.other_data,a.total
        ,format_id_date(a.other_date) AS other_date,a.gcid,a.curr_rate
        ,b.*, aa.isocode, aa.description AS gcdesc
        FROM gl_trans a 
        LEFT JOIN gl_currency aa ON (a.gcid=aa.gcid)
        LEFT JOIN gl_transdetail b
        ON (
            b.gltid={$gaaid} AND b.gttid=6 AND a.gltid={$gaaid} AND a.gltid=b.gltid
           )
        WHERE a.gltid={$gaaid}";
      $rs = $base->dbquery($sql);
        
      //just to make sure
      if ($rs->fields['curr_rate'] == 0) $rs->fields['curr_rate'] = 1;
      if ($rs->fields['gcid'] == 1) $rs->fields['curr_rate'] = 1;

      $gcrid = $rs->fields['curr_rate'];

      $gcode = $rs->fields['gcode'];
      $apcode = $rs->fields['apcode'];
      $tid_po = $rs->fields['reff_name'];
      $gaa['mystatus'] = $rs->fields['glstatus'];
      $orig_mystatus = $gaa['mystatus'];
      $mystatus = $gaa['mystatus'];
      $gaa['mydate'] = $rs->fields['mydate'];
      
      $due_date = $base->dbGetOne("SELECT DATE('".$rs->fields['tgl_duedate']."')-DATE(tgl_faktur) FROM gl_ap_ar WHERE ref_text='".$rs->fields['other_code']."'");
      
      
      //Begin : Add by cx 14-10-2010
      $sqldue = "(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value) UNION ALL
                 (SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))";
      $rsdue = $base->dbquery($sqldue);
      
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $due_date, false, false,0,"id='due_day' onchange='cekDueDate();' $readapp");
      
      $cek_due_date = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_value='".$due_date."'");
      
      if($cek_due_date=='')
      {
          $gaa['HIDE'] = '';
          $gaa['free_due'] = $due_date;
      }
      else
          $gaa['HIDE'] = 'display:none;';
       //end : Script 
      
      /*
      //Closed by cx 14-10-2010
      $gaa['due_day'] = $rs->fields['reff_date'];
		  //pau: due day
      if ($mystatus >= 3) $readapp = 'disabled';
      $sqldue = "SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999')";
      $rsdue = $base->dbquery($sqldue);
      if ($gaa['due_day'] == '') $gaa['due_day']=date('d-m-Y');
      $real_due_day = $base->dbGetOne("SELECT DATE('{$gaa['due_day']}')-DATE('{$gaa['mydate']}')");
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true,0, false," $readapp");
      $gaa['due_day'] .= ' TGL: '.$dpd->dbtstamp2europedate($rs->fields['reff_date']);
      //$gaa['term_payment'] = $rspo->fields['term_payment'];
      */
      
      $gaa['mynote'] = $rs->fields['recurring_note'];
      $gaa['ref_text'] = $rs->fields['other_code'];

      $gaa['discount'] = 0;
      $gaa['discount_total'] = $rs->fields['other_data'] / $rs->fields['curr_rate'];
      //echo "INI: {$rs->fields['other_data']} :: {$rs->fields['curr_rate']}";
      $gaa['biaya_transport'] = $rs->fields['total'] / $rs->fields['curr_rate'];
      $gaa['odp'] = 0;
      $gaa['ppn'] = 0;
      $gaa['ppn_val'] = $rs->fields['other_value'] / $rs->fields['curr_rate'];
      $gaa['gcrid'] = $rs->fields['curr_rate'];
      $gaa['gcid'] = $base->dbGetOne("select a.isocode||'-'|| a.description from gl_currency a where gcid=". intval($rs->fields['gcid']));
      $gaa['curr'] = $rs->fields['isocode'];
      $gaa['faktur_pajak'] = $rs->fields['other_text'];
      $gaa['faktur_date'] = $rs->fields['other_date'];
      //$gaa[''] = $rs->fields[''];
      $mysubtot = 0;
      while (!$rs->EOF)
      {
        if ($rs->fields['gttid_type'] == 1)//item , unbill
        {
          $mysubtot += $rs->fields['other_subtotal'];
          if ($this->get_var('tid_tpo') == '')
            $tid_tpo[$rs->fields['other_id']] = $rs->fields['other_id'];
        }
        elseif ($rs->fields['gttid_type'] == 2)
        {
          $gaa['discount_total'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['discount_total'];
        }
        elseif ($rs->fields['gttid_type'] == 3)
        {
          $gaa['ppn_val'] = $rs->fields['debet'] - $rs->fields['credit'];
      //echo "TESTAH2: HERE: gaa['ppn_val']={$gaa['ppn_val']}<br>\n";
        }
        elseif ($rs->fields['gttid_type'] == 4)
        {
          $gaa['biaya_transport'] = $rs->fields['debet'] - $rs->fields['credit'];
        }
        elseif ($rs->fields['gttid_type'] == 5)
        {
          $gaa['odp'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['odp'];
        }
        elseif ($rs->fields['gttid_type'] == 20) //selected retur
        {
          $gaa['retur'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['retur'];
        }

        elseif ($rs->fields['gttid_type'] == 8) // DP new
        {
          $gaa['dp'] = $rs->fields['debet'] - $rs->fields['credit'];
          $mysubtot += $gaa['dp'];
        }

        $rs->moveNext();
      }

      //ubah semua nilai ke currency
      if ($gcrid > 0)
      {
        $gaa['discount_total'] = $gaa['discount_total']  / $gcrid;
        $gaa['ppn_val'] = $gaa['ppn_val'] / $gcrid;
        $gaa['biaya_transport'] = $gaa['biaya_transport'] / $gcrid;
        $gaa['odp'] = $gaa['odp'] / $gcrid;
        $gaa['dp'] = $gaa['dp'] / $gcrid;
        $mysubtot = $mysubtot / $gcrid;
      }
      //echo "TESTAH3: HERE: gaa['ppn_val']={$gaa['ppn_val']}<br>\n";

      if ($mysubtot <> 0)
        $gaa['ppn'] = ($gaa['ppn_val'] / $mysubtot ) * 100;
      else
        $gaa['ppn'] = 0;
      //$gaa['ppn_val'] = 0;
      

      //echo "TESTAH4: HERE: gaa['ppn']={$gaa['ppn']}<br>\n";
      // data-data po
      $sql = "
       select a.*, a.kode_spbgb AS pocode,b.coid,
         TO_CHAR(tgl_spbgb, 'DD-MM-YYYY') as tdate,
         TO_CHAR(NOW(), 'DD-MM-YYYY') as duedate , term,
         b.nama_supp AS supplier
       from spb_gudang_besar a, mst_supplier b where TRIM( a.kode_supp)=TRIM(b.kode_supp) AND a.kode_spbgb='{$tid_po}'";
      $rspo = $base->dbQuery($sql);
              
      $po['poid'] = $rspo->fields['po_id'];
      $po['pocode'] = $rspo->fields['pocode'];
      $po['podetail'] = $rspo->EOF ? "" :
       "<a href='#' onClick='NewWindow(\"?mod=pharmacy_depot_pengadaan&cmd=edit_pengadaan&po_id=".$po['poid']."&".MYSID."\",\"detail_po\", 800, 600, \"auto\"); return false;'>detail PO</a>";
       //"<a href='#' onClick='NewWindow(\"?mod=finance_ap_noheader&cmd=detail_po&tid_po=".$tid_po."&".MYSID."\"); return false;'>detail PO</a>";
      $po['podate'] = $rspo->fields['tdate'];
      $po['ppn'] = $rspo->fields['ppn'];
      $po['pph'] = $rspo->fields['pph'];
      $po['biaya_transport_po'] = $rspo->fields['biaya_transport'];
      $po['discount'] = intval($rspo->fields['total_discount']);
      $po['term_payment'] = $rspo->fields['term_payment'];
      $po['final_amount'] = $this->format_money($base,$rspo->fields['totalall'],false,2);
      $po['coid'] = $rspo->fields['coid'];

      $po['gcid'] = intval($rspo->fields['gcid']);
      $po['curr_rate'] = $rspo->fields['curr_rate'];
      $po['supplier'] = $rspo->fields['supplier'];
      $po['SUPP'] = $po['supplier'];
      $po['ppn_persen'] = ($rspo->fields['totalall'] != 0) ? ($rspo->fields['ppn'] / ($rspo->fields['totalall'] - $rspo->fields['ppn']))*100 : 0;
      
      //print_r($po);

    }
    else //new
    {
      $tid_po = $pocode;
      // data-data po
      $sql = "
       select a.*, a.kode_spbgb AS pocode,b.coid,
         TO_CHAR(tgl_spbgb, 'DD-MM-YYYY') as tdate,
         TO_CHAR(NOW(), 'DD-MM-YYYY') as duedate , a.term,
         b.nama_supp AS supplier,
         aa.isocode, aa.description as gcdesc, (select ppn from spb_gudang_besar_d x where a.po_id=x.po_id limit 1) as ppn
       from spb_gudang_besar a LEFT JOIN gl_currency aa ON (a.gcid=aa.gcid)
        , mst_supplier b
       where a.kode_supp=b.kode_supp AND a.kode_spbgb='{$tid_po}'";
      $rspo = $base->dbQuery($sql);
              
      $po['poid'] = $rspo->fields['po_id'];
      $po['pocode'] = $rspo->fields['pocode'];
      $po['podetail'] = $rspo->EOF ? "" :
       "<a href='#' onClick='NewWindow(\"?mod=pharmacy_depot_pengadaan&cmd=edit_pengadaan&po_id=".$po['poid']."&".MYSID."\",\"detail_po\", 800, 600, \"auto\"); return false;'>detail PO</a>";
       //"<a href='#' onClick='NewWindow(\"?mod=finance_ap_noheader&cmd=detail_po&tid_po=".$tid_po."&".MYSID."\"); return false;'>detail PO</a>";
      $po['podate'] = $rspo->fields['tdate'];
      $po['ppn'] = $rspo->fields['ppn'];
      $po['pph'] = $rspo->fields['pph'];
      $po['biaya_transport_po'] = $rspo->fields['biaya_transport'];
      $po['discount'] = ($rspo->fields['total_discount']);
      $po['term_payment'] = $rspo->fields['term_payment'];
      $po['final_amount'] = $this->format_money($base,$rspo->fields['totalall'],false,2);
      $po['coid'] = $rspo->fields['coid'];

      $po['gcid'] = intval($rspo->fields['gcid']);
      $po['curr_rate'] = $rspo->fields['curr_rate'];
      $po['supplier'] = $rspo->fields['supplier'];
      $po['SUPP'] = $po['supplier'];
      //$po['ppn_persen'] = ($rspo->fields['totalall'] != 0) ? ($rspo->fields['ppn'] / ($rspo->fields['totalall'] - $rspo->fields['ppn']))*100 : 0;
      $po['ppn_persen'] = $rspo->fields['ppn'];
      $reado = 'disabled';
      //data penerimaan thd PO
      /*
      $sql = "select a.reff_name,a.glstatus,a.gcode
        ,format_id_date(a.trans_date) AS mydate,a.other_code
        ,format_id_date(a.reff_date) AS reff_date,a.recurring_note
        ,a.other_text,a.other_value,a.other_data,a.total
        ,format_id_date(a.other_date) AS other_date,a.gcid,a.curr_rate
        ,b.*
        FROM gl_trans a LEFT JOIN gl_transdetail b
        ON (
            b.gltid={$gaaid} AND b.gttid=6 AND a.gltid={$gaaid} AND a.gltid=b.gltid
           )
        WHERE a.gltid={$gaaid}";
      $rs = $base->dbquery($sql);
      */
      
      $rs = $base->dbquery("select 1 where 1=2");
      $gaa['mystatus'] = 2;
      $orig_mystatus = $gaa['mystatus'];
      $mystatus = $gaa['mystatus'];
	
      if ($mystatus >= 3) $readapp = 'disabled';
     
      //Begin : Add by cx 14-10-2010
      $sqldue = "(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value) UNION ALL
                 (SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))";
      $rsdue = $base->dbquery($sqldue);
      
      //Linking the term of payment with due date
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $rspo->fields['term'], false, false,0,"id='due_day' onchange='cekDueDate();' $readapp");
      
      $cek_due_date = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_value='".$rspo->fields['term']."'");
      
      if($cek_due_date=='')
          $gaa['HIDE'] = '';
      else
          $gaa['HIDE'] = 'display:none;';
       //end : Script 
       
      /* Closed by cx 14-10-2010
   	  //pau: due day
      $gaa['mydate'] = date('d-m-Y');
      $gaa['due_day'] = date('d-m-Y');
      $real_due_day = $base->dbGetOne("SELECT DATE('{$gaa['due_day']}')-DATE('{$gaa['mydate']}')");
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true, false,0," $readapp");
      $gaa['due_day'] .= ' TGL: '.$dpd->dbtstamp2europedate($rs->fields['reff_date']);
      */ 
      $gaa['mydate'] = date('d-m-Y');
      $gaa['mynote'] = $rs->fields['recurring_note'];
      $gaa['ref_text'] = $rs->fields['other_code'];
      $gaa['discount'] = 0;
      $gaa['discount_total'] = $rs->fields['other_data'];
      $gaa['biaya_transport'] = $rs->fields['total'];
      $gaa['odp'] = 0;
      $gaa['ppn'] = ($rs->fields['other_value'] == '') ? $po['ppn_persen'] : 0;
      $gaa['ppn_val'] = $rs->fields['other_value'];
      $gaa['gcrid'] = $rspo->fields['curr_rate'];
      $gaa['gcid'] = $rspo->fields['isocode'] . ' ('. $rspo->fields['gcdesc'].')';
      $gaa['curr'] = $rspo->fields['isocode'];
      $gaa['faktur_pajak'] = $rs->fields['other_text'];
      $gaa['faktur_date'] = $rs->fields['other_date'];
      //$gaa[''] = $rs->fields[''];
      $mysubtot = 0;
      $gaa['discount_total'] = $rs->fields['credit'] - $rs->fields['debet'];
      $gaa['ppn_val'] = $rs->fields['debet'] - $rs->fields['credit'];
      $gaa['biaya_transport'] = $rs->fields['debet'] - $rs->fields['credit'];
      $gaa['odp'] = $rs->fields['credit'] - $rs->fields['debet'];
      //$gaa['ppn'] = ($gaa['ppn_val'] / $mysubtot ) * 100;
      $gaa['dp'] = $this->get_var('dpamount',0);
      

    }

    //bila ada log, tampilkan ...
	  // approval log
	  $sql  = "
			SELECT TO_CHAR(al.aldate, 'yyyy-mm-dd') AS aldate,
			al.alnote, al.alstatus, p.name_real
			FROM approval_log al, person p
			WHERE al.alby=p.pid AND al.altype=18 AND ref_id={$gaaid}";
	  $rs   = $base->dbQuery($sql);


  	$status = "<img src='images/mark".$gaa['mystatus'].".gif' width='16' height='16' align='left'>&nbsp;&nbsp;";
	  if ($gaa['mystatus']==2)
	  {
		  $status =$status."Not Processed";
      if ($rs->EOF)
      {
  		  $tpl->defineDynamicBlock('approval');
        $tpl->Assign('approval','');
      }
      else
      {
        $tpl->defineDynamicBlock(array('approval_form'));
        $tpl->Assign('approval_form','');
      }
      if ($gaa['gaaid']==0)
      {
        //$tpl->defineDynamicBlock('showhide_batal');
        //$tpl->Assign('showhide_batal','');
      }
  	}
	  else if ($gaa['mystatus']==1)
	  {
		  $status =$status."Rejected";
  		$tpl->defineDynamicBlock('approval_form');
	  	$tpl->Assign('approval_form','');
      if ($gaa['mytype'] == 4)
      {
		    $tpl->defineDynamicBlock('showhide_save');
        $tpl->Assign('showhide_save','');
        $tpl->defineDynamicBlock('showhide_batal');
        $tpl->Assign('showhide_batal','');
        $readapp = 'readonly';
      }
  	}
	  else if ($gaa['mystatus']==3)
  	{
	  	$status =$status."Tobe Approved by Manajer";
		  $tpl->defineDynamicBlock('showhide_save');
  		$tpl->Assign('showhide_save','');
	  	$readapp = 'readonly';
	  }
	  else if ($gaa['mystatus']==4)
	  {
		  $status =$status."Tobe Approved by VP/PresDir";
		  $tpl->defineDynamicBlock('approval_form');
		  $tpl->Assign('approval_form','');
		  $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      //$tpl->defineDynamicBlock('showhide_batal');
      //$tpl->Assign('showhide_batal','');

		  $readapp = 'readonly';
    }
	  else
	  {
		  $status =$status."Tobe Approved by VP/PresDir";
		  $tpl->defineDynamicBlock('approval');
		  $tpl->Assign('approval','');
		  $tpl->defineDynamicBlock('showhide_batal');
      $tpl->Assign('showhide_batal','');

    }

    $tpl->defineDynamicBlock('log');

  	if ($rs->EOF) 
    {
      $tpl->Assign('log','');
    }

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
	  }



    //assigned SJ / Order received, gaaid di filter di coding
		//$sql = "SELECT coaid FROM gl_coa WHERE default_account='T_LIABILITY_ACCT' AND allow_post='t'";
		//$coaid_pph23 = $base->dbGetOne($sql);
    
    $coaid_pph23 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pph23'");
    $coaid_pph21 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pph21'");    
		$coaid_pasal4 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pasal4'");	
    		
    $sql = "SELECT aa.*,aaa.nama_brg,bb.*, cc.pph, cc.coaid as coaid_pph, bbb.is_service FROM
      (
       --penerimaan barang
      select gltdid AS tid_tpo,other_code AS no_faktur,reff_code AS tpocode
      ,vol as vol0, debet as debet0, kode_brg as kode_brg0, kode_satuan as kode_satuan0
      ,b.curr_rate AS curr_rate0
      FROM gl_transdetail b
            where b.other_reff_code='{$po['pocode']}' AND b.gttid=5 AND kode_gk IS NOT NULL 
            AND vol IS NOT NULL AND kode_satuan IS NOT NULL AND kode_brg IS NOT NULL
            AND b.reff_date IS NOT NULL
      ) aa 
      JOIN mst_barang aaa ON (aa.kode_brg0=aaa.kode_brg)
      JOIN mst_kel_brg bbb ON (bbb.kel_brg=aaa.kel_brg)
      LEFT JOIN (SELECT *
        FROM gl_transdetail WHERE gttid=6 AND gttid_type=1 AND other_reff_code='{$po['pocode']}') bb
      ON (aa.tid_tpo=bb.other_id)
			--PPh23
			LEFT JOIN (SELECT credit as pph, reff_id, coaid
				FROM gl_transdetail WHERE gttid=6 AND gttid_type=7 AND other_reff_code='{$po['pocode']}'
					AND coaid={$coaid_pph23}) cc
			ON (cc.reff_id=bb.gltdid)
      -- WHERE bb.other_id IS NULL
      ";
    //$base->db->debug = true;
    if ($po['pocode'] == '') $sql = 'SELECT 1 where 1=2';
    $rstpo = $base->dbQuery($sql);
    $tpl->defineDynamicBlock('tpo');    

    if ($rstpo->EOF) 
    {
      $tpl->assign('tpo','');
      $tpl->assign('row','');
    }

    //cari coaid return inventory
    $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
    $coaid_retur = intval($base->dbGetOne($sql));
    //cari bila edit A/P, jumlah returnya bila ada
    $sql = "SELECT SUM(a.credit-a.debet) FROM gl_transdetail a
      WHERE coaid=$coaid_retur AND gltid=".intval($gaaid);
    $total_retur_inserted = floatval($base->dbGetOne($sql));

    //samain retur dgn penerimaan yg dipilih
    $sql = "SELECT reff_id,(credit-debet) AS jml 
      FROM gl_transdetail a WHERE a.coaid=$coaid_retur AND a.gltid=".intval($gaaid);
    $rs0 = $base->dbquery($sql);
    $arr_retur_selected = array();
    while (!$rs0->EOF)
    {
      $arr_retur_selected[$rs0->fields['reff_id']] = $rs0->fields['jml'];
      $rs0->moveNext();
    }


    $assigned = false;
    $no = 0;
    $ada = false;
    $total_retur = 0;
    $idretur = '0';

    //BEGIN LUKI: HACK SEMENTARA: check aja semua penerimaan bila ini show pertama
    if (count($tid_tpo) == 0)
    {
      //$gaa['due_day'] = 30;
      //$this->Q['due_day'] = 30;
      while (!$rstpo->EOF)
      {

        if ($mystatus >= 3)
        {
          if ($rstpo->fields['gltid'] != $gaaid)
          {
            $rstpo->moveNext();
            continue;
          }
          else
          {
            $vis = 'disabled';
          }
        }
        elseif (($rstpo->fields['gltid'] != '') && ($rstpo->fields['gltid'] != $gaaid)) 
        {
            //jgn tampilkan sj yg di assign ke A/P lain
            $vis0 = 'style=\'display:none\' disabled';
            $vis = 'style=\'display:none\' disabled';
        }
        else
        {
          $tid_tpo[$rstpo->fields['tid_tpo']] = $rstpo->fields['tid_tpo'];
        }

        $rstpo->moveNext();
      }
      $rstpo->moveFirst();
    }
    //END LUKI: HACK SEMENTARA: check aja semua penerimaan bila ini show pertama


    //disini ngisi checkbox order received yg sdh diterima ...
    while(!$rstpo->EOF)
    {
      $vis = $vis0 = '';
      if ($mystatus >= 3)
      {
        if ($rstpo->fields['gltid'] != $gaaid)
        {
          $rstpo->moveNext();
          continue;
        }
        else
        {
          $vis = 'disabled';
        }
      }
      elseif (($rstpo->fields['gltid'] != '') && ($rstpo->fields['gltid'] != $gaaid)) 
      {
          //jgn tampilkan sj yg di assign ke A/P lain
          $vis0 = 'style=\'display:none\' disabled';
          $vis = 'style=\'display:none\' disabled';
      }
			
			
      //hack ... hack ... hack ...
      if ($rstpo->fields['curr_rate'] > 1)
      {
        $rstpo->fields['debet'] = $rstpo->fields['debet'] / $rstpo->fields['curr_rate'];
        $rstpo->fields['other_subtotal'] = $rstpo->fields['other_subtotal'] / $rstpo->fields['curr_rate'];

      }
      if ($gaa['gcrid'] > 1)
      {
        $rstpo->fields['debet0'] = $rstpo->fields['debet0'] / $gaa['gcrid'];
      }

      if (isset($tid_tpo[$rstpo->fields['tid_tpo']]))  $assigned = true;
      //myprint_r($tid_tpo);

      $ada = true;
      //isi list sj
      $tpl->assignDynamic('tpo', array(
        'tid_tpo' => $rstpo->fields['tid_tpo'],
        'checked' => isset($tid_tpo[$rstpo->fields['tid_tpo']]) ? 'checked':'',
        'tpo_code'=> $rstpo->fields['tpocode'].' , Faktur: '.$rstpo->fields['no_faktur'],//.' ('.$rstpo->fields['keterangan'].')',
        'vis'    => $vis,
        'vis0'    => $vis0,
      ));
      $tpl->parseConcatDynamic('tpo');

      //isi detail A/P ================================================
      if (isset($tid_tpo[$rstpo->fields['tid_tpo']]))
      {
        if ($rstpo->fields['kode_brg'] == '')
        {
          //timpah sama data dari DB
          $rstpo->fields['vol'] = $rstpo->fields['vol0'];
          $rstpo->fields['kode_brg'] = $rstpo->fields['kode_brg0'];
          $rstpo->fields['debet'] = $rstpo->fields['debet0'];
          $rstpo->fields['kode_satuan'] = $rstpo->fields['kode_satuan0'];
          $rstpo->fields['other_subtotal'] = $rstpo->fields['debet0'];
          //$rstpo->fields[''] = $rstpo->fields[''];
        }

        //============CHECK ADA RETUR NGGA?
      /*
        $sql = "SELECT SUM(CASE WHEN gcid=1 THEN debet-credit ELSE debet_curr-credit_curr END) AS jml FROM gl_transdetail WHERE kode_brg='{$rstpo->fields['kode_brg']}' AND reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$po['coid']}
          AND reff_id='{$tid_tpo[$rstpo->fields['tid_tpo']]}'";
    */

        $sql_retur = "SELECT 
          /*
          (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS dc, 
          SUM(debet_curr-credit_curr) AS dc_cur, 
          a.kode_brg,a.gcid,
          SUM(-1 * vol*c.isikecil) AS vol
          */
          SUM(CASE WHEN gcid=1 THEN debet-credit ELSE debet_curr-credit_curr END) AS jml
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$po['coid']}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
          --
          AND (CASE WHEN vol<0 THEN a.reff_id={$tid_tpo[$rstpo->fields['tid_tpo']]} ELSE true END)
          AND gltid <> ".intval($gaaid)."
          --
          /*
          GROUP BY (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END),a.gcid
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        */
        HAVING SUM(debet-credit) > 0
          ";


        //echo "$sql";
        $jmlretur = $base->dbGetOne($sql_retur);
        //echo "TEEST8: $sql_retur $jmlretur <br>\n";

        //============CHECK BILA EDIT A/P: ada retur ga?
        $total_retur += $jmlretur;
        if ($jmlretur > 0) $idretur .= ',' . $tid_tpo[$rstpo->fields['tid_tpo']];

        //myprint_r($rstpo->fields);
        if (floatval($rstpo->fields['vol'])==0)
        {
          //echo "NOL<br>";
        }
        else
        {
          //echo "GA NOL<br>";
        }
				
				$pph_persen = (($rstpo->fields['pph'] / $rstpo->fields['vol0']) / ($rstpo->fields['other_subtotal']/$rstpo->fields['vol'])) * 100;
        if($pph_persen == '' && $gaa['mystatus'] < 3 && $rstpo->fields['is_service'] == 't')
          $pph_persen = 2;
          
				$rstpo->fields['other_subtotal'] -= $rstpo->fields['pph'];
        
        $rs_tax = $base->dbQuery("SELECT CASE WHEN a.setup_name='coa_pph21' THEN 'PPh 21'
                    		WHEN a.setup_name='coa_pph23' THEN 'PPh 23'
                            WHEN a.setup_name='coa_pasal4' THEN 'Pajak Pasal 4' END, a.setup_value
                    FROM global_setup a WHERE a.setup_group='accounting' AND a.setup_name IN ('coa_pph21', 'coa_pph23', 'coa_pasal4')");
        
        switch($rstpo->fields['coaid_pph'])
        {
          case $coaid_pph21 : $tax_type = 'PPh 21'; break;
          case $coaid_pph23 : $tax_type = 'PPh 23'; break;
          case $coaid_pasal4 : $tax_type = 'Pajak Pasal 4'; break;
          default: $tax_type = '';
        }
        
        $coaid_pph_val = $rstpo->fields['coaid_pph'];
        $dis_pph = ($rstpo->fields['is_service'] != 't') ? 'disabled' : '';
        $tpl->assignDynamic('row', array(
          'no'  => ++$no,
          'icode'  => $rstpo->fields['kode_brg'],
          'iname'    => $rstpo->fields['nama_brg'],
          'pcs_count'   => $rstpo->fields['vol'],
          'satuan'  => $rstpo->fields['kode_satuan'],
          // *** After  modified by UQ add currency              
          'price_m2'    => ($gaa['mystatus'] < 3) ? 
            '
            <input type="hidden" name="vols['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['vol'].'">
            <input type="hidden" name="kode_brgs['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['kode_brg'].'">
            <input type="hidden" name="kode_satuans['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['kode_satuan'].'">
            <input type="hidden" name="original_prices['.$rstpo->fields['tid_tpo'].']" value="'.((floatval($rstpo->fields['vol0'])==0) ? 0 : ($rstpo->fields['debet0']/$rstpo->fields['vol0'])) .'">
            <input type="text" id="idpricem2" class="classpricem2_'.$rstpo->fields['tid_tpo'].'" name="price_m2['.$rstpo->fields['tid_tpo'].']" value="'.
              ((floatval($rstpo->fields['vol'])==0) ? 0 : (($rstpo->fields['other_subtotal']+$rstpo->fields['pph23'])/$rstpo->fields['vol'])) .
              '" onkeyup="entryFormatMoneyFloat(this)" onblur="onchangeprice_m2(this,'.
              ((floatval($rstpo->fields['vol0'])== 0) ? 0 : ($rstpo->fields['debet0']/$rstpo->fields['vol0'])).')" style="text-align:right">' : 
              ((floatval($rstpo->fields['vol'])==0) ?  0 : (($rstpo->fields['other_subtotal']+$rstpo->fields['pph23'])/$rstpo->fields['vol']))  ,

          'orig_price_m2'  => ((floatval($rstpo->fields['vol0'])== 0) ? 0 : ($rstpo->fields['debet0']/$rstpo->fields['vol0'])),
					'pph23_persen'	=> ($gaa['mystatus'] < 3) ? '<input type="text" name="pph23_persen['.$rstpo->fields['tid_tpo'].']" id="pph23_id" title="'.$rstpo->fields['tid_tpo'].'" value="'.floatval($pph_persen).'" onkeyup="entryFormatMoneyFloat(this)" onblur="onchange_pph23_persen($(this).val(),'.$rstpo->fields['tid_tpo'].' )" style="text-align:center; width:65px;" '.$dis_pph.' /> ' : floatval($pph_persen),
          'tax_type'  => ($gaa['mystatus'] < 3) ? $rs_tax->getMenu2('coaid_pph['.$rstpo->fields['tid_tpo'].']', $coaid_pph_val, false, false, 0, $dis_pph) : $tax_type,
          'sale_price'  => $rstpo->fields['other_subtotal'],
					'pph_23_total'	=> floatval($rstpo->fields['pph'] / $rstpo->fields['vol']),
					'tid_tpo'		=> $rstpo->fields['tid_tpo'],
          'disc_amount'  => $rstpo->fields['other_data'],
        ));
				
        $subtot += $rstpo->fields['other_subtotal'];
        $tpl->parseConcatDynamic('row');
        //echo "TEST6: ".floatval($rstpo->fields['vol']);
      }

      $rstpo->moveNext();
    }

    if ((!$assigned))
    {
      $tpl->Assign('row','');
    }

    if (!$ada)
    {
      $tpl->Assign('tpo','');
    }

    $intpo = implode(',',$tid_tpo);
    $intpo = trim($intpo.',0', ',');
   
      //echo "TEST0: gaa['discount_total']={$gaa['discount_total']} gaa['ppn_val']={$gaa['ppn_val']}<br>\n";
    if (intval($gaa['mystatus']) < 3)
    {
      //$gaa['mystatus'] = $this->get_var('mystatus',$gaa['mystatus']);
      $gaa['mydate'] = $this->get_var('mydate',$gaa['mydate']);
      
      /* Closed by cx 14-10-2010
		  //pau: due day
      if ($this->get_var('due_day') != '')
      {
        $gaa['due_day'] = $this->get_var('due_day');
        $sqldue = "SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999')";
        $rsdue = $base->dbquery($sqldue);
        $real_due_day = $gaa['due_day'];
        $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true, false,0," ");
        $gaa['due_day'] .= ' TGL: '.$gaa['duedate'];
      }
       */ 
      
      $gaa['mynote'] = $this->get_var('mynote',$gaa['mynote']);
      $gaa['ref_text'] = $this->get_var('ref_text',$gaa['ref_text']);

      //supplier's invoice
      $sql  = "SELECT ref_text ||' ('||to_char(mydate,'dd-mm-yyyy')||') : '||format_money(myamount), ref_text FROM gl_ap_ar WHERE coid=".
        ($po['coid']=='' ? 0 : $po['coid'])." AND (mystatus=1 OR ref_text='{$gaa['ref_text']}') AND mytype=2";
      //$this->myprint_r($sql);
      $myrs = $base->dbQuery($sql);
      $gaa['ref_text'] = $myrs->getMenu2('ref_text',$gaa['ref_text'],true,0,true,'id="ref_text" class="textbox"');


      //echo "TEST5:here <br>\n";


      $gaa['discount'] = $this->get_var('discount',$gaa['discount']);
      $gaa['discount_total'] = $this->get_var('discount_total',$gaa['discount_total']);
      if ((floatval($gaa['discount']) != 0) && $gaa['discount_total']=='')
      {
        $gaa['discount_total'] = $subtot * $gaa['discount'] / 100;
        $gaa['discount'] = '';
      }
      $gaa['biaya_transport'] = $this->get_var('biaya_transport',$gaa['biaya_transport']);
      $gaa['odp'] = $this->get_var('odpamount',$gaa['odp']);
      $gaa['ppn'] = $this->get_var('ppn',$gaa['ppn']);
      $gaa['ppn_val'] = $this->get_var('ppn_val',$gaa['ppn_val']);
      $gaa['gcrid'] = $this->get_var('gcrid',$gaa['gcrid']);
      $gaa['gcid'] = $this->get_var('gcid',$gaa['gcid']);
      $gaa['faktur_pajak'] = $this->get_var('faktur_pajak',$gaa['faktur_pajak']);
      $gaa['faktur_date'] = $this->get_var('faktur_date',$gaa['faktur_date']);
    }
//echo $gaa['ppn'];
      //echo "TESTAH9: gaa={$gaa['dp']} gcrid=$gcrid $this->get_var('dpamount')".$this->get_var('dpamount')."<br>\n";
    //outstanding D/P
    $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
    $coaid_dp = $base->dbGetOne($sql);

		$sql = "SELECT SUM(a.debet-a.credit) AS dc FROM gl_transdetail a 
      WHERE a.is_posted='t' AND a.coaid={$coaid_dp} AND a.other_reff_code='{$po['pocode']}'
      AND a.coid=".intval($po['coid']) . " AND gltid<>".intval($gaaid);
			
    if ($gaa['gcrid'] == 0) $gaa['gcrid']= 1;
    $gaa['oodp'] = floatval($base->dbGetOne($sql))/$gaa['gcrid'];

    //po dulu, baru A/P
    $tpl->assign($po);
    $tpl->assign($gaa);

    //echo "TEST1: gaa['discount_total']={$gaa['discount_total']} total_retur_inserted=$total_retur_inserted total_retur=$total_retur <br>";

    if ($total_retur_inserted != 0)
    {
      $checked_retur = 'checked';
      if ($this->get_var('do_retur') == '')
      {
        //$total_retur = $total_retur_inserted;
      }
    }

    //check kalau ap yg ada, ngga check retur
    if ((intval($gaaid) != 0) && ($total_retur_inserted == 0) && ($this->get_var('do_retur')==''))
    {
      //$total_retur = $total_retur_inserted;
      $checked_retur = '';
    }

    //new ap baru di load
    if ((intval($total_retur) == 0) && (intval($gaaid) == 0))
    {
      $total_retur_inserted = 0;
    }


    if (($this->get_var('do_retur')!='') && ($total_retur<>0))
    {
      $total_retur_inserted = $this->get_var('do_retur');
      $checked_retur = 'checked';
    }

    //echo "TEST2: gaa['discount_total']={$gaa['discount_total']} total_retur_inserted=$total_retur_inserted total_retur=$total_retur <br>";

    //memperbaharui nilai PPN bila di edit
    if ($gaa['ppn'] <> 0)
    {
      $gaa['ppn_val'] = ($subtot - $gaa['discount_total'] - $gaa['odp'] - $total_retur_inserted) * $gaa['ppn']/100;
    }
    //timpah
    if (floatval($this->get_var('ppn_amount')) <> 0)
    {
      $gaa['ppn_val'] = floatval($this->get_var('ppn_amount'));
    }


    //===== NGITUNG
    $tot = $subtot - $gaa['discount_total'] - $gaa['odp'] + $gaa['ppn_val'] + $gaa['biaya_transport'] + $gaa['dp'] - $total_retur_inserted;


    if(intval($gaaid) != 0)
    {		
      $gl = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$gaaid.'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$gcode.'</a> A/P#'.$apcode;
      $tpl->assign('VGL', $gl);

    } 
    else 
    {
      $tpl->assign('VGL', '');
    }

    $tpl->Assign(array(
      'status'  => $status,
      'gaaid' => $gaaid,
      'READO' => $reado,
      'SID' => MYSID,
      'readapp' => $readapp,
      'SUBTOT_mon' => $this->format_money($base,$subtot,false,2),
      'myamount' => floatval($subtot),
      'sum_disc_amount' => $this->format_money($base,$gaa['discount_total'],false,2),
      'ppn_val_mon' => $this->format_money($base,$gaa['ppn_val'],false,2),
      'PPN' => floatval($gaa['ppn_val']),
      'ppn_val' => $this->format_money($base,$gaa['ppn_val'],false,2),
      //'ppn' => floatval($gaa['ppn']),
      'biaya_lain' => $this->format_money($base,$gaa['biaya_transport'],false,2),
      'oodpval' => $this->format_money($base,floatval($gaa['oodp']),false,2),
      'dp' => floatval($gaa['dp']),
      'oodp' => $gaa['oodp'], 
      'TOT' => $this->format_money($base,$tot,false,2),
      'pph_val'  => floatval($pphval),
      'pph_val_mon'  => $this->format_money($base,$pphval,false,2),
      'retur' => "<a id='myretur'>".$this->format_money($base,$total_retur_inserted,false,2) . "</a>",
      'detail_retur' => ($total_retur > 0) ? "<a onCLick=\"NewWindow(this.href,'popup_jurnal',900,600,'yes');return false;\" href=\"?mod=finance_ap_noheader&cmd=detail_return&id=$idretur&coid={$po['coid']}&coaid=$coaid_retur&gaaid=$gaaid\" target='_new' title=\"View Detail Return Item\">[detail]</a>":"",
      'cbretur' => ($total_retur > 0) ? "<input type=checkbox name='do_retur' value='$total_retur' {$checked_retur} onchange=\"MWJ_findObj('myretur').innerHTML=''; if (this.checked) MWJ_findObj('myretur').innerHTML=this.value;\" $readapp>" : (($total_retur_inserted<>0) ? "<input type='hidden' name='do_retur' value='$total_retur_inserted'>" : ""),
    ));
    
    $this->tpl = $tpl;
   
  }/*}}}*/
  
  function sub_input_ap__oldss ($base)/*{{{*/
  {
    //$base->db->debug = true;
    //myprint_r($this->Q);
    //myprint_r($this->P); //die();
    loadclass('dateparse');
    $dpd = new dateparse;
    $tpl = $base->_get_tpl('finance_input_ap.html');
    $tpl->defineDynamicBlock(array('row'));
    $gaaid = intval($this->get_var('gaaid',0));
    $pocode = $this->get_var('pocode');
    $po = array();
    $tid_tpo = $this->get_var('tid_tpo',array());
    $tpo = $this->get_var('tpo',array());
		$price_m2 = $this->get_var('price_m2', array());
		$pph_23_total = $this->get_var('pph_23_total', array());
    $coaid_pph = $this->get_var('coaid_pph', array());
    $gaa = array();
    $gaa['free_due']=$this->get_var('free_due');
    $reado = ''; 
	$jum_retur = $this->get_var('jum_retur'); //var_dump($jum_retur);
	$arr_retid = $this->get_var('arr_retid','');
    //data A/P orig
    if ($gaaid <> 0)
    { 
      $reado = 'disabled';
      //data A/P dan penerimaan barang yg di assign ke A/P ini
      $sql = "select a.reff_name,a.glstatus,a.gcode,a.reff_code as apcode
        ,format_id_date(a.trans_date) AS mydate,a.other_code
        ,format_id_date(a.reff_date) AS tgl_duedate,a.recurring_note
        ,a.other_text,a.other_value,a.other_data,a.total
        ,format_id_date(a.other_date) AS other_date,a.gcid,a.curr_rate
        ,b.*, aa.isocode, aa.description AS gcdesc
        FROM gl_trans a 
        LEFT JOIN gl_currency aa ON (a.gcid=aa.gcid)
        LEFT JOIN gl_transdetail b
        ON (
            b.gltid={$gaaid} AND b.gttid=6 AND a.gltid={$gaaid} AND a.gltid=b.gltid
           )
        WHERE a.gltid={$gaaid}";
      $rs = $base->dbquery($sql);
        
      //just to make sure
      if ($rs->fields['curr_rate'] == 0) $rs->fields['curr_rate'] = 1;
      if ($rs->fields['gcid'] == 1) $rs->fields['curr_rate'] = 1;

      $gcrid = $rs->fields['curr_rate'];

      $gcode = $rs->fields['gcode'];
      $apcode = $rs->fields['apcode'];
      $tid_po = $rs->fields['reff_name'];
      $gaa['mystatus'] = $rs->fields['glstatus'];
      $orig_mystatus = $gaa['mystatus'];
      $mystatus = $gaa['mystatus'];
      $gaa['mydate'] = $rs->fields['mydate'];
      
      $due_date = $base->dbGetOne("SELECT DATE('".$rs->fields['tgl_duedate']."')-DATE(tgl_faktur) FROM gl_ap_ar WHERE ref_text='".$rs->fields['other_code']."'");
      
      
      //Begin : Add by cx 14-10-2010
      $sqldue = "(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value) UNION ALL
                 (SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))";
      $rsdue = $base->dbquery($sqldue);
      
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $due_date, false, false,0,"id='due_day' onchange='cekDueDate();' $readapp");
      
      $cek_due_date = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_value='".$due_date."'");
      
      if($cek_due_date=='')
      {
          $gaa['HIDE'] = '';
          $gaa['free_due'] = $due_date;
      }
      else
          $gaa['HIDE'] = 'display:none;';
       //end : Script 
      
      /*
      //Closed by cx 14-10-2010
      $gaa['due_day'] = $rs->fields['reff_date'];
		  //pau: due day
      if ($mystatus >= 3) $readapp = 'disabled';
      $sqldue = "SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999')";
      $rsdue = $base->dbquery($sqldue);
      if ($gaa['due_day'] == '') $gaa['due_day']=date('d-m-Y');
      $real_due_day = $base->dbGetOne("SELECT DATE('{$gaa['due_day']}')-DATE('{$gaa['mydate']}')");
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true,0, false," $readapp");
      $gaa['due_day'] .= ' TGL: '.$dpd->dbtstamp2europedate($rs->fields['reff_date']);
      //$gaa['term_payment'] = $rspo->fields['term_payment'];
      */
      
      $gaa['mynote'] = $rs->fields['recurring_note'];
      $gaa['ref_text'] = $rs->fields['other_code'];

      $gaa['discount'] = 0;
      $gaa['discount_total'] = $rs->fields['other_data'] / $rs->fields['curr_rate'];
      //echo "INI: {$rs->fields['other_data']} :: {$rs->fields['curr_rate']}";
      $gaa['biaya_transport'] = $rs->fields['total'] / $rs->fields['curr_rate'];
      $gaa['odp'] = 0;
      $gaa['ppn'] = 0;
      $gaa['ppn_val'] = $rs->fields['other_value'] / $rs->fields['curr_rate'];
      $gaa['gcrid'] = $rs->fields['curr_rate'];
      $gaa['gcid'] = $base->dbGetOne("select a.isocode||'-'|| a.description from gl_currency a where gcid=". intval($rs->fields['gcid']));
      $gaa['curr'] = $rs->fields['isocode'];
      $gaa['faktur_pajak'] = $rs->fields['other_text'];
      $gaa['faktur_date'] = $rs->fields['other_date'];
      //$gaa[''] = $rs->fields[''];
      $mysubtot = 0;
      while (!$rs->EOF)
      {
        if ($rs->fields['gttid_type'] == 1)//item , unbill
        {
          $mysubtot += $rs->fields['other_subtotal'];
          if ($this->get_var('tid_tpo') == '')
          {
            $tid_tpo[$rs->fields['other_id']] = $rs->fields['other_id'];
          }
          
        }
        elseif ($rs->fields['gttid_type'] == 2)
        {
          $gaa['discount_total'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['discount_total'];
        }
        elseif ($rs->fields['gttid_type'] == 3)
        {
          $gaa['ppn_val'] = $rs->fields['debet'] - $rs->fields['credit'];
      //echo "TESTAH2: HERE: gaa['ppn_val']={$gaa['ppn_val']}<br>\n";
        }
        elseif ($rs->fields['gttid_type'] == 4)
        {
          $gaa['biaya_transport'] = $rs->fields['debet'] - $rs->fields['credit'];
        }
        elseif ($rs->fields['gttid_type'] == 5)
        {
          $gaa['odp'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['odp'];
        }
        elseif ($rs->fields['gttid_type'] == 20) //selected retur
        {
          $gaa['retur'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['retur'];
        }

        elseif ($rs->fields['gttid_type'] == 8) // DP new
        {
          $gaa['dp'] = $rs->fields['debet'] - $rs->fields['credit'];
          $mysubtot += $gaa['dp'];
        }

        $rs->moveNext();
      }

      //ubah semua nilai ke currency
      if ($gcrid > 0)
      {
        $gaa['discount_total'] = $gaa['discount_total']  / $gcrid;
        $gaa['ppn_val'] = $gaa['ppn_val'] / $gcrid;
        $gaa['biaya_transport'] = $gaa['biaya_transport'] / $gcrid;
        $gaa['odp'] = $gaa['odp'] / $gcrid;
        $gaa['dp'] = $gaa['dp'] / $gcrid;
        $mysubtot = $mysubtot / $gcrid;
      }
      //echo "TESTAH3: HERE: gaa['ppn_val']={$gaa['ppn_val']}<br>\n";

      if ($mysubtot <> 0)
        $gaa['ppn'] = ($gaa['ppn_val'] / $mysubtot ) * 100;
      else
        $gaa['ppn'] = 0;
      //$gaa['ppn_val'] = 0;
      

      //echo "TESTAH4: HERE: gaa['ppn']={$gaa['ppn']}<br>\n";
      // data-data po
      $sql = "
       select a.*, a.kode_spbgb AS pocode,b.coid,
         TO_CHAR(tgl_spbgb, 'DD-MM-YYYY') as tdate,
         TO_CHAR(NOW(), 'DD-MM-YYYY') as duedate , term,
         b.nama_supp AS supplier
       from spb_gudang_besar a, mst_supplier b where TRIM( a.kode_supp)=TRIM(b.kode_supp) AND a.kode_spbgb='{$tid_po}'";
      $rspo = $base->dbQuery($sql);
              
      $po['poid'] = $rspo->fields['po_id'];
      $po['pocode'] = $rspo->fields['pocode'];
      $po['podetail'] = $rspo->EOF ? "" :
       "<a href='#' onClick='NewWindow(\"?mod=pharmacy_depot_pengadaan&cmd=edit_pengadaan&po_id=".$po['poid']."&".MYSID."\",\"detail_po\", 800, 600, \"auto\"); return false;'>detail PO</a>";
       //"<a href='#' onClick='NewWindow(\"?mod=finance_ap_noheader&cmd=detail_po&tid_po=".$tid_po."&".MYSID."\"); return false;'>detail PO</a>";
      $po['podate'] = $rspo->fields['tdate'];
      $po['ppn'] = $rspo->fields['ppn'];
      $po['pph'] = $rspo->fields['pph'];
      $po['biaya_transport_po'] = $rspo->fields['biaya_transport'];
      $po['discount'] = intval($rspo->fields['total_discount']);
      $po['term_payment'] = $rspo->fields['term_payment'];
      $po['final_amount'] = $this->format_money($base,$rspo->fields['totalall'],false,2);
      $po['coid'] = $rspo->fields['coid'];

      $po['gcid'] = intval($rspo->fields['gcid']);
      $po['curr_rate'] = $rspo->fields['curr_rate'];
      $po['supplier'] = $rspo->fields['supplier'];
      $po['SUPP'] = $po['supplier'];
      $po['ppn_persen'] = ($rspo->fields['totalall'] != 0) ? ($rspo->fields['ppn'] / ($rspo->fields['totalall'] - $rspo->fields['ppn']))*100 : 0;
      
      //print_r($po);

    }
    else //new
    {
      $tid_po = $pocode;
      // data-data po
      $sql = "
       select a.*, a.kode_spbgb AS pocode,b.coid,
         TO_CHAR(tgl_spbgb, 'DD-MM-YYYY') as tdate,
         TO_CHAR(NOW(), 'DD-MM-YYYY') as duedate , a.term,
         b.nama_supp AS supplier,
         aa.isocode, aa.description as gcdesc, (select ppn from spb_gudang_besar_d x where a.po_id=x.po_id limit 1) as ppn
       from spb_gudang_besar a LEFT JOIN gl_currency aa ON (a.gcid=aa.gcid)
        , mst_supplier b
       where a.kode_supp=b.kode_supp AND a.kode_spbgb='{$tid_po}'";
      $rspo = $base->dbQuery($sql);
              
      $po['poid'] = $rspo->fields['po_id'];
      $po['pocode'] = $rspo->fields['pocode'];
      $po['podetail'] = $rspo->EOF ? "" :
       "<a href='#' onClick='NewWindow(\"?mod=pharmacy_depot_pengadaan&cmd=edit_pengadaan&po_id=".$po['poid']."&".MYSID."\",\"detail_po\", 800, 600, \"auto\"); return false;'>detail PO</a>";
       //"<a href='#' onClick='NewWindow(\"?mod=finance_ap_noheader&cmd=detail_po&tid_po=".$tid_po."&".MYSID."\"); return false;'>detail PO</a>";
      $po['podate'] = $rspo->fields['tdate'];
      $po['ppn'] = $rspo->fields['ppn'];
      $po['pph'] = $rspo->fields['pph'];
      $po['biaya_transport_po'] = $rspo->fields['biaya_transport'];
      $po['discount'] = ($rspo->fields['total_discount']);
      $po['term_payment'] = $rspo->fields['term_payment'];
      $po['final_amount'] = $this->format_money($base,$rspo->fields['totalall'],false,2);
      $po['coid'] = $rspo->fields['coid'];

      $po['gcid'] = intval($rspo->fields['gcid']);
      $po['curr_rate'] = $rspo->fields['curr_rate'];
      $po['supplier'] = $rspo->fields['supplier'];
      $po['SUPP'] = $po['supplier'];
      //$po['ppn_persen'] = ($rspo->fields['totalall'] != 0) ? ($rspo->fields['ppn'] / ($rspo->fields['totalall'] - $rspo->fields['ppn']))*100 : 0;
      $po['ppn_persen'] = $rspo->fields['ppn'];
      $reado = 'disabled';
      //data penerimaan thd PO
      /*
      $sql = "select a.reff_name,a.glstatus,a.gcode
        ,format_id_date(a.trans_date) AS mydate,a.other_code
        ,format_id_date(a.reff_date) AS reff_date,a.recurring_note
        ,a.other_text,a.other_value,a.other_data,a.total
        ,format_id_date(a.other_date) AS other_date,a.gcid,a.curr_rate
        ,b.*
        FROM gl_trans a LEFT JOIN gl_transdetail b
        ON (
            b.gltid={$gaaid} AND b.gttid=6 AND a.gltid={$gaaid} AND a.gltid=b.gltid
           )
        WHERE a.gltid={$gaaid}";
      $rs = $base->dbquery($sql);
      */
      
      $rs = $base->dbquery("select 1 where 1=2");
      $gaa['mystatus'] = 2;
      $orig_mystatus = $gaa['mystatus'];
      $mystatus = $gaa['mystatus'];
	
      if ($mystatus >= 3) $readapp = 'disabled';
     
      //Begin : Add by cx 14-10-2010
      $sqldue = "(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value) UNION ALL
                 (SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))";
      $rsdue = $base->dbquery($sqldue);
      
      //Linking the term of payment with due date
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $rspo->fields['term'], false, false,0,"id='due_day' onchange='cekDueDate();' $readapp");
      
      $cek_due_date = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_value='".$rspo->fields['term']."'");
      
      if($cek_due_date=='')
          $gaa['HIDE'] = '';
      else
          $gaa['HIDE'] = 'display:none;';
       //end : Script 
       
      /* Closed by cx 14-10-2010
   	  //pau: due day
      $gaa['mydate'] = date('d-m-Y');
      $gaa['due_day'] = date('d-m-Y');
      $real_due_day = $base->dbGetOne("SELECT DATE('{$gaa['due_day']}')-DATE('{$gaa['mydate']}')");
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true, false,0," $readapp");
      $gaa['due_day'] .= ' TGL: '.$dpd->dbtstamp2europedate($rs->fields['reff_date']);
      */ 
      $gaa['mydate'] = date('d-m-Y');
      $gaa['mynote'] = $rs->fields['recurring_note'];
      $gaa['ref_text'] = $rs->fields['other_code'];
      $gaa['discount'] = 0;
      $gaa['discount_total'] = $rs->fields['other_data'];
      $gaa['biaya_transport'] = $rs->fields['total'];
      $gaa['odp'] = 0;
      $gaa['ppn'] = ($rs->fields['other_value'] == '') ? $po['ppn_persen'] : 0;
      $gaa['ppn_val'] = $rs->fields['other_value'];
      $gaa['gcrid'] = $rspo->fields['curr_rate'];
      $gaa['gcid'] = $rspo->fields['isocode'] . ' ('. $rspo->fields['gcdesc'].')';
      $gaa['curr'] = $rspo->fields['isocode'];
      $gaa['faktur_pajak'] = $rs->fields['other_text'];
      $gaa['faktur_date'] = $rs->fields['other_date'];
      //$gaa[''] = $rs->fields[''];
      $mysubtot = 0;
      $gaa['discount_total'] = $rs->fields['credit'] - $rs->fields['debet'];
      $gaa['ppn_val'] = $rs->fields['debet'] - $rs->fields['credit'];
      $gaa['biaya_transport'] = $rs->fields['debet'] - $rs->fields['credit'];
      $gaa['odp'] = $rs->fields['credit'] - $rs->fields['debet'];
      //$gaa['ppn'] = ($gaa['ppn_val'] / $mysubtot ) * 100;
      $gaa['dp'] = $this->get_var('dpamount',0);
      

    }

    //bila ada log, tampilkan ...
	  // approval log
	  $sql  = "
			SELECT TO_CHAR(al.aldate, 'yyyy-mm-dd') AS aldate,
			al.alnote, al.alstatus, p.name_real
			FROM approval_log al, person p
			WHERE al.alby=p.pid AND al.altype=18 AND ref_id={$gaaid}";
	  $rs   = $base->dbQuery($sql);


  	$status = "<img src='images/mark".$gaa['mystatus'].".gif' width='16' height='16' align='left'>&nbsp;&nbsp;";
	  if ($gaa['mystatus']==2)
	  {
		  $status =$status."Not Processed";
      if ($rs->EOF)
      {
  		  $tpl->defineDynamicBlock('approval');
        $tpl->Assign('approval','');
      }
      else
      {
        $tpl->defineDynamicBlock(array('approval_form'));
        $tpl->Assign('approval_form','');
      }
      if ($gaa['gaaid']==0)
      {
        //$tpl->defineDynamicBlock('showhide_batal');
        //$tpl->Assign('showhide_batal','');
      }
  	}
	  else if ($gaa['mystatus']==1)
	  {
		  $status =$status."Rejected";
  		$tpl->defineDynamicBlock('approval_form');
	  	$tpl->Assign('approval_form','');
      if ($gaa['mytype'] == 4)
      {
		    $tpl->defineDynamicBlock('showhide_save');
        $tpl->Assign('showhide_save','');
        $tpl->defineDynamicBlock('showhide_batal');
        $tpl->Assign('showhide_batal','');
        $readapp = 'readonly';
      }
  	}
	  else if ($gaa['mystatus']==3)
  	{
	  	$status =$status."Tobe Approved by Manajer";
		  $tpl->defineDynamicBlock('showhide_save');
  		$tpl->Assign('showhide_save','');
	  	$readapp = 'readonly';
	  }
	  else if ($gaa['mystatus']==4)
	  {
		  $status =$status."Tobe Approved by VP/PresDir";
		  $tpl->defineDynamicBlock('approval_form');
		  $tpl->Assign('approval_form','');
		  $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      //$tpl->defineDynamicBlock('showhide_batal');
      //$tpl->Assign('showhide_batal','');

		  $readapp = 'readonly';
    }
	  else
	  {
		  $status =$status."Tobe Approved by VP/PresDir";
		  $tpl->defineDynamicBlock('approval');
		  $tpl->Assign('approval','');
		  $tpl->defineDynamicBlock('showhide_batal');
      $tpl->Assign('showhide_batal','');

    }

    $tpl->defineDynamicBlock('log');

  	if ($rs->EOF) 
    {
      $tpl->Assign('log','');
    }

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
	  }



    //assigned SJ / Order received, gaaid di filter di coding
		//$sql = "SELECT coaid FROM gl_coa WHERE default_account='T_LIABILITY_ACCT' AND allow_post='t'";
		//$coaid_pph23 = $base->dbGetOne($sql);
    
    $coaid_pph23 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pph23'");
    $coaid_pph21 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pph21'");    
		$coaid_pasal4 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pasal4'");	
    		
    $sql = "SELECT aa.*,aaa.nama_brg,bb.*, cc.pph, cc.coaid as coaid_pph, bbb.is_service FROM
      (
       --penerimaan barang
      select gltdid AS tid_tpo,other_code AS no_faktur,reff_code AS tpocode
      ,vol as vol0, debet as debet0, kode_brg as kode_brg0, kode_satuan as kode_satuan0
      ,b.curr_rate AS curr_rate0, b.gltid as tpo
      FROM gl_transdetail b
            where b.other_reff_code='{$po['pocode']}' AND b.gttid=5 AND kode_gk IS NOT NULL 
            AND vol IS NOT NULL AND kode_satuan IS NOT NULL AND kode_brg IS NOT NULL
            AND b.reff_date IS NOT NULL
      ) aa 
      JOIN mst_barang aaa ON (aa.kode_brg0=aaa.kode_brg)
      JOIN mst_kel_brg bbb ON (bbb.kel_brg=aaa.kel_brg)
      LEFT JOIN (SELECT *
        FROM gl_transdetail WHERE gttid=6 AND gttid_type=1 AND other_reff_code='{$po['pocode']}') bb
      ON (aa.tid_tpo=bb.other_id)
			--PPh23
			LEFT JOIN (SELECT credit as pph, reff_id, coaid
				FROM gl_transdetail WHERE gttid=6 AND gttid_type=7 AND other_reff_code='{$po['pocode']}'
					AND coaid={$coaid_pph23}) cc
			ON (cc.reff_id=bb.gltdid)
      -- WHERE bb.other_id IS NULL
	ORDER BY aa.tpo
      ";
	
    //$base->db->debug = true;
    if ($po['pocode'] == '') $sql = 'SELECT 1 where 1=2';
    $rstpo = $base->dbQuery($sql);
	
	$faktur= $rstpo->fields['no_faktur']; //add by teguh
	
    $tpl->defineDynamicBlock('tpo');    
	#if($_SESSION['userdata']->pid==2) echo '<pre>'.$sql.'</pre>'; 
    if ($rstpo->EOF) 
    {
      $tpl->assign('tpo','');
      $tpl->assign('row','');
    }

    //cari coaid return inventory
    $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
    $coaid_retur = intval($base->dbGetOne($sql));
    //cari bila edit A/P, jumlah returnya bila ada
    $sql = "SELECT SUM(a.credit-a.debet) FROM gl_transdetail a
      WHERE coaid=$coaid_retur AND gltid=".intval($gaaid);
    $total_retur_inserted = floatval($base->dbGetOne($sql));

    //samain retur dgn penerimaan yg dipilih
    $sql = "SELECT reff_id,(credit-debet) AS jml 
      FROM gl_transdetail a WHERE a.coaid=$coaid_retur AND a.gltid=".intval($gaaid);
    $rs0 = $base->dbquery($sql);
    $arr_retur_selected = array();
    while (!$rs0->EOF)
    {
      $arr_retur_selected[$rs0->fields['reff_id']] = $rs0->fields['jml'];
      $rs0->moveNext();
    }


    $assigned = false;
    $no = 0;
    $ada = false;
    $total_retur = 0;
    $idretur = '0';

    //BEGIN LUKI: HACK SEMENTARA: check aja semua penerimaan bila ini show pertama
    if (count($tpo) == 0)
    {
      //$gaa['due_day'] = 30;
      //$this->Q['due_day'] = 30;
      while (!$rstpo->EOF)
      {
        if ($mystatus >= 3)
        {
          if ($rstpo->fields['gltid'] != $gaaid)
          {
            $rstpo->moveNext();
            continue;
          }
          else
          {
            $vis = 'disabled';
            if($tid_tpo[$rstpo->fields['tid_tpo']] == $rstpo->fields['tid_tpo'])
            {
              $tpo[$rstpo->fields['tpo']] = $rstpo->fields['tpo'];
            }
          }
        }
        elseif (($rstpo->fields['gltid'] != '') && ($rstpo->fields['gltid'] != $gaaid)) 
        {
            //jgn tampilkan sj yg di assign ke A/P lain
            $vis0 = 'style=\'display:none\' disabled';
            $vis = 'style=\'display:none\' disabled';
        }
        else
        { 
          $tid_tpo[$rstpo->fields['tid_tpo']] = $rstpo->fields['tid_tpo'];
          $tpo[$rstpo->fields['tpo']] = $rstpo->fields['tpo'];
        }

        $rstpo->moveNext();
      }
      $rstpo->moveFirst();
    }
    
    //END LUKI: HACK SEMENTARA: check aja semua penerimaan bila ini show pertama

	#$gltid_tmp = $rstpo->fields['tpo'];
    //disini ngisi checkbox order received yg sdh diterima ...
	$vtpo = 0;
    while(!$rstpo->EOF)
    {
      $vis = $vis0 = '';
      if ($mystatus >= 3)
      {
        if ($rstpo->fields['gltid'] != $gaaid)
        {
          $rstpo->moveNext();
          continue;
        }
        else
        {
          $vis = 'disabled';
        }
      }
      elseif (($rstpo->fields['gltid'] != '') && ($rstpo->fields['gltid'] != $gaaid)) 
      {
          //jgn tampilkan sj yg di assign ke A/P lain
          $vis0 = 'style=\'display:none\' disabled';
          $vis = 'style=\'display:none\' disabled';
      }
      
      if($tpo[$rstpo->fields['tpo']] == $rstpo->fields['tpo'])
      {
        $tid_tpo[$rstpo->fields['tid_tpo']] = $rstpo->fields['tid_tpo']; 
      }
			
			
      //hack ... hack ... hack ...
      if ($rstpo->fields['curr_rate'] > 1)
      {
        $rstpo->fields['debet'] = $rstpo->fields['debet'] / $rstpo->fields['curr_rate'];
        $rstpo->fields['other_subtotal'] = $rstpo->fields['other_subtotal'] / $rstpo->fields['curr_rate'];

      }
      if ($gaa['gcrid'] > 1)
      {
        $rstpo->fields['debet0'] = $rstpo->fields['debet0'] / $gaa['gcrid'];
      }

      //if (isset($tid_tpo[$rstpo->fields['tid_tpo']]))  $assigned = true;
      if (isset($tpo[$rstpo->fields['tpo']]))  $assigned = true;
      //myprint_r($tid_tpo);

      /*if($_SESSION['userdata']->pid==2) {
	echo '<pre>';
	print_r($this->P);
	echo '</pre><hr>';
	echo '<pre>';
        print_r($this->Q);
        echo '</pre><hr>';
	}*/

      $ada = true;
      //isi list sj
      #if($_SESSION['userdata']->pid==2)echo $gltid_tmp. ' = '.$rstpo->fields['tpo'].'<br />';
      if($rstpo->fields['tpo'] != $gltid_tmp)
      {
        $gltid_tmp = $rstpo->fields['tpo'];
        $tpl->assignDynamic('tpo', array(
          'tid_tpo' => $rstpo->fields['tid_tpo'],
          'checked' => isset($tpo[$rstpo->fields['tpo']]) ? 'checked':'',
          'tpo_code'=> $rstpo->fields['tpocode'].' , Faktur: '.$rstpo->fields['no_faktur'],//.' ('.$rstpo->fields['keterangan'].')',
          'vis'    => $vis,
          'vis0'    => $vis0,
          'tpo'   => $rstpo->fields['tpo'],
        ));
        $tpl->parseConcatDynamic('tpo');
      }

      //isi detail A/P ================================================
      //if (isset($tid_tpo[$rstpo->fields['tid_tpo']]))
      if (isset($tpo[$rstpo->fields['tpo']]))
      {
        if ($rstpo->fields['kode_brg'] == '')
        {
          //timpah sama data dari DB
          $rstpo->fields['vol'] = $rstpo->fields['vol0'];
          $rstpo->fields['kode_brg'] = $rstpo->fields['kode_brg0'];
          $rstpo->fields['debet'] = $rstpo->fields['debet0'];
          $rstpo->fields['kode_satuan'] = $rstpo->fields['kode_satuan0'];
          $rstpo->fields['other_subtotal'] = $rstpo->fields['debet0'];
          //$rstpo->fields[''] = $rstpo->fields[''];
        }

        //============CHECK ADA RETUR NGGA?
      /*
        $sql = "SELECT SUM(CASE WHEN gcid=1 THEN debet-credit ELSE debet_curr-credit_curr END) AS jml FROM gl_transdetail WHERE kode_brg='{$rstpo->fields['kode_brg']}' AND reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$po['coid']}
          AND reff_id='{$tid_tpo[$rstpo->fields['tid_tpo']]}'";
    */

        $sql_retur = "SELECT 
          /*
          (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS dc, 
          SUM(debet_curr-credit_curr) AS dc_cur, 
          a.kode_brg,a.gcid,
          SUM(-1 * vol*c.isikecil) AS vol
          */
          SUM(CASE WHEN gcid=1 THEN debet-credit ELSE debet_curr-credit_curr END) AS jml
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$po['coid']}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
          --
          AND (CASE WHEN vol<0 THEN a.reff_id={$tid_tpo[$rstpo->fields['tid_tpo']]} ELSE true END)
          AND gltid <> ".intval($gaaid)."
          --
          /*
          GROUP BY (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END),a.gcid
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        */
        HAVING SUM(debet-credit) > 0
          ";


        //echo "$sql";
        $jmlretur = $base->dbGetOne($sql_retur);
        //echo "TEEST8: $sql_retur $jmlretur <br>\n";

        //============CHECK BILA EDIT A/P: ada retur ga?
		
        $total_retur = $jmlretur;//var_dump($total_retur);
        //old
		if ($jmlretur > 0) $idretur .= ',' . $tid_tpo[$rstpo->fields['tid_tpo']];		
		//new by teguh
		if ($jmlretur > 0) $idretur =$arr_retid;		
		
        //myprint_r($rstpo->fields);
        if (floatval($rstpo->fields['vol'])==0)
        {
          //echo "NOL<br>";
        }
        else
        {
          //echo "GA NOL<br>";
        }
				
				$pph_persen = (($rstpo->fields['pph'] / $rstpo->fields['vol0']) / ($rstpo->fields['other_subtotal']/$rstpo->fields['vol'])) * 100;
        if($pph_persen == '' && $gaa['mystatus'] < 3 && $rstpo->fields['is_service'] == 't')
          $pph_persen = 2;
          
				$rstpo->fields['other_subtotal'] -= $rstpo->fields['pph'];
        
        $rs_tax = $base->dbQuery("SELECT CASE WHEN a.setup_name='coa_pph21' THEN 'PPh 21'
                    		WHEN a.setup_name='coa_pph23' THEN 'PPh 23'
                            WHEN a.setup_name='coa_pasal4' THEN 'Pajak Pasal 4' END, a.setup_value
                    FROM global_setup a WHERE a.setup_group='accounting' AND a.setup_name IN ('coa_pph21', 'coa_pph23', 'coa_pasal4')");
        
        switch($rstpo->fields['coaid_pph'])
        {
          case $coaid_pph21 : $tax_type = 'PPh 21'; break;
          case $coaid_pph23 : $tax_type = 'PPh 23'; break;
          case $coaid_pasal4 : $tax_type = 'Pajak Pasal 4'; break;
          default: $tax_type = '';
        }
        $hrg_satuan = $this->format_money($base,($rstpo->fields['debet0']/$rstpo->fields['vol0']),false,2);
        $coaid_pph_val = $rstpo->fields['coaid_pph'];
        $dis_pph = ($rstpo->fields['is_service'] != 't') ? 'disabled' : '';
        $tpl->assignDynamic('row', array(
          'no'  => ++$no,
          'icode'  => $rstpo->fields['kode_brg'],
          'iname'    => $rstpo->fields['nama_brg'],
          'pcs_count'   => $rstpo->fields['vol'],
          'satuan'  => $rstpo->fields['kode_satuan'],
          // *** After  modified by UQ add currency              
          'price_m2'    => ($gaa['mystatus'] < 3) ? 
            '
            <input type="hidden" name="vols['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['vol'].'">
            <input type="hidden" name="kode_brgs['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['kode_brg'].'">
            <input type="hidden" name="kode_satuans['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['kode_satuan'].'">
            <input type="hidden" name="original_prices['.$rstpo->fields['tid_tpo'].']" value="'.((floatval($rstpo->fields['vol0'])==0) ? 0 : ($rstpo->fields['debet0']/$rstpo->fields['vol0'])) .'">
            <input type="text" id="idpricem2" class="classpricem2_'.$rstpo->fields['tid_tpo'].'" name="price_m2['.$rstpo->fields['tid_tpo'].']" value="'.
              ((floatval($rstpo->fields['vol'])==0) ? 0 : (($rstpo->fields['other_subtotal']+$rstpo->fields['pph23'])/$rstpo->fields['vol'])) .
              '" onkeyup="entryFormatMoneyFloat(this)" onblur="onchangeprice_m2(this,'.
              ((floatval($rstpo->fields['vol0'])== 0) ? 0 : ($rstpo->fields['debet0']/$rstpo->fields['vol0'])).')" style="text-align:right">' : 
              ((floatval($rstpo->fields['vol'])==0) ?  0 : (($rstpo->fields['other_subtotal']+$rstpo->fields['pph23'])/$rstpo->fields['vol']))  ,

          'orig_price_m2'  => ((floatval($rstpo->fields['vol0'])== 0) ? 0 : $hrg_satuan),
					'pph23_persen'	=> ($gaa['mystatus'] < 3) ? '<input type="text" name="pph23_persen['.$rstpo->fields['tid_tpo'].']" id="pph23_id" title="'.$rstpo->fields['tid_tpo'].'" value="'.floatval($pph_persen).'" onkeyup="entryFormatMoneyFloat(this)" onblur="onchange_pph23_persen($(this).val(),'.$rstpo->fields['tid_tpo'].' )" style="text-align:center; width:65px;" '.$dis_pph.' /> ' : floatval($pph_persen),
          'tax_type'  => ($gaa['mystatus'] < 3) ? $rs_tax->getMenu2('coaid_pph['.$rstpo->fields['tid_tpo'].']', $coaid_pph_val, false, false, 0, $dis_pph) : $tax_type,
          'sale_price'  => $rstpo->fields['other_subtotal'],
					'pph_23_total'	=> floatval($rstpo->fields['pph'] / $rstpo->fields['vol']),
					'tid_tpo'		=> $rstpo->fields['tid_tpo'],
          'disc_amount'  => $rstpo->fields['other_data'],
        ));
				
        $subtot += $rstpo->fields['other_subtotal'];
        $tpl->parseConcatDynamic('row');
        //echo "TEST6: ".floatval($rstpo->fields['vol']);
      }
		$vtpo++;
      $rstpo->moveNext();
    }

	$tpl->Assign('vtpo',$vtpo);
		
    if ((!$assigned))
    {
      $tpl->Assign('row','');
    }

    if (!$ada)
    {
      $tpl->Assign('tpo','');
    }

    $intpo = implode(',',$tid_tpo);
    $intpo = trim($intpo.',0', ',');
	
   
      //echo "TEST0: gaa['discount_total']={$gaa['discount_total']} gaa['ppn_val']={$gaa['ppn_val']}<br>\n";
    if (intval($gaa['mystatus']) < 3)
    {
      //$gaa['mystatus'] = $this->get_var('mystatus',$gaa['mystatus']);
      $gaa['mydate'] = $this->get_var('mydate',$gaa['mydate']);
      
      /* Closed by cx 14-10-2010
		  //pau: due day
      if ($this->get_var('due_day') != '')
      {
        $gaa['due_day'] = $this->get_var('due_day');
        $sqldue = "SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999')";
        $rsdue = $base->dbquery($sqldue);
        $real_due_day = $gaa['due_day'];
        $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true, false,0," ");
        $gaa['due_day'] .= ' TGL: '.$gaa['duedate'];
      }
       */ 
      
      $gaa['mynote'] = $this->get_var('mynote',$gaa['mynote']);
      $gaa['ref_text'] = $this->get_var('ref_text',$gaa['ref_text']);

      //supplier's invoice
      $sql  = "SELECT ref_text ||' ('||to_char(mydate,'dd-mm-yyyy')||') : '||format_money(myamount), ref_text FROM gl_ap_ar WHERE coid=".
        ($po['coid']=='' ? 0 : $po['coid'])." AND (mystatus=1 OR ref_text='{$gaa['ref_text']}') AND mytype=2";
      //$this->myprint_r($sql);
      $myrs = $base->dbQuery($sql);
      $gaa['ref_text'] = $myrs->getMenu2('ref_text',$gaa['ref_text'],true,0,true,'id="ref_text" class="textbox"');


      //echo "TEST5:here <br>\n";


      $gaa['discount'] = $this->get_var('discount',$gaa['discount']);
      $gaa['discount_total'] = $this->get_var('discount_total',$gaa['discount_total']);
      if ((floatval($gaa['discount']) != 0) && $gaa['discount_total']=='')
      {
        $gaa['discount_total'] = $subtot * $gaa['discount'] / 100;
        $gaa['discount'] = '';
      }
      $gaa['biaya_transport'] = $this->get_var('biaya_transport',$gaa['biaya_transport']);
      $gaa['odp'] = $this->get_var('odpamount',$gaa['odp']);
      $gaa['ppn'] = $this->get_var('ppn',$gaa['ppn']);
      $gaa['ppn_val'] = $this->get_var('ppn_val',$gaa['ppn_val']);
      $gaa['gcrid'] = $this->get_var('gcrid',$gaa['gcrid']);
      $gaa['gcid'] = $this->get_var('gcid',$gaa['gcid']);
      $gaa['faktur_pajak'] = $this->get_var('faktur_pajak',$gaa['faktur_pajak']);
      $gaa['faktur_date'] = $this->get_var('faktur_date',$gaa['faktur_date']);
    }
//echo $gaa['ppn'];
      //echo "TESTAH9: gaa={$gaa['dp']} gcrid=$gcrid $this->get_var('dpamount')".$this->get_var('dpamount')."<br>\n";
    //outstanding D/P
    $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
    $coaid_dp = $base->dbGetOne($sql);

		$sql = "SELECT SUM(a.debet-a.credit) AS dc FROM gl_transdetail a 
      WHERE a.is_posted='t' AND a.coaid={$coaid_dp} AND a.other_reff_code='{$po['pocode']}'
      AND a.coid=".intval($po['coid']) . " AND gltid<>".intval($gaaid);
			
    if ($gaa['gcrid'] == 0) $gaa['gcrid']= 1;
    $gaa['oodp'] = floatval($base->dbGetOne($sql))/$gaa['gcrid'];

    //po dulu, baru A/P
    $tpl->assign($po);
    $tpl->assign($gaa);

    //echo "TEST1: gaa['discount_total']={$gaa['discount_total']} total_retur_inserted=$total_retur_inserted total_retur=$total_retur <br>";

    if ($total_retur_inserted != 0)
    {
      $checked_retur = 'checked';
      if ($this->get_var('do_retur') == '')
      {
        //$total_retur = $total_retur_inserted;
      }
    }

    //check kalau ap yg ada, ngga check retur
    if ((intval($gaaid) != 0) && ($total_retur_inserted == 0) && ($this->get_var('do_retur')==''))
    {
      //$total_retur = $total_retur_inserted;
      $checked_retur = '';
    }

    //new ap baru di load
    if ((intval($total_retur) == 0) && (intval($gaaid) == 0))
    {
      $total_retur_inserted = 0;
	  $total_retur = 0;
    }

	
    if (($this->get_var('do_retur')!='') && ($total_retur<>0))
    {
      $total_retur_inserted = $jum_retur;
      $checked_retur = 'checked';
    }

    //echo "TEST2: gaa['discount_total']={$gaa['discount_total']} total_retur_inserted=$total_retur_inserted total_retur=$total_retur <br>";

    //memperbaharui nilai PPN bila di edit
    if ($gaa['ppn'] <> 0)
    {
      $gaa['ppn_val'] = ($subtot - $gaa['discount_total'] - $gaa['odp'] - $total_retur_inserted) * $gaa['ppn']/100;
    }
    //timpah
    if (floatval($this->get_var('ppn_amount')) <> 0)
    {
      $gaa['ppn_val'] = floatval($this->get_var('ppn_amount'));
    }


    //===== NGITUNG
    $tot = $subtot - $gaa['discount_total'] - $gaa['odp'] + $gaa['ppn_val'] + $gaa['biaya_transport'] + $gaa['dp'] - $total_retur_inserted;


    if(intval($gaaid) != 0)
    {		
      $gl = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$gaaid.'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$gcode.'</a> A/P#'.$apcode;
      $tpl->assign('VGL', $gl);

    } 
    else 
    {
      $tpl->assign('VGL', '');
    }
	
    $tpl->Assign(array(
      'status'  => $status,
      'gaaid' => $gaaid,
      'READO' => $reado,
      'SID' => MYSID,
      'readapp' => $readapp,
      'SUBTOT_mon' => $this->format_money($base,$subtot,false,2),
      'myamount' => floatval($subtot),
      'sum_disc_amount' => $this->format_money($base,$gaa['discount_total'],false,2),
      'ppn_val_mon' => $this->format_money($base,$gaa['ppn_val'],false,2),
      'PPN' => floatval($gaa['ppn_val']),
      'ppn_val' => $this->format_money($base,$gaa['ppn_val'],false,2),
      //'ppn' => floatval($gaa['ppn']),
      'biaya_lain' => $this->format_money($base,$gaa['biaya_transport'],false,2),
      'oodpval' => $this->format_money($base,floatval($gaa['oodp']),false,2),
      'dp' => floatval($gaa['dp']),
      'oodp' => $gaa['oodp'], 
      'TOT' => $this->format_money($base,$tot,false,2),
      'pph_val'  => floatval($pphval),
      'pph_val_mon'  => $this->format_money($base,$pphval,false,2),
      'retur' => "<a id='myretur'>".$this->format_money($base,$total_retur_inserted,false,2) . "</a><input type='hidden' name='jum_retur' id='jum_retur' value='".$this->format_money($base,$total_retur_inserted,false,2) ."' /><input type='hidden' name='arr_retid' id='arr_retid' value='$arr_retid'>",
      'detail_retur' => ($total_retur > 0) ? "<a onCLick=\"NewWindow(this.href,'popup_jurnal',900,600,'yes');return false;\" href=\"?mod=finance_ap_noheader&cmd=detail_return&id=$idretur&coid={$po['coid']}&coaid=$coaid_retur&gaaid=$gaaid&faktur=$faktur\" target='_new' title=\"View Detail Return Item\">[detail]</a>":"",
      'cbretur' => ($total_retur > 0) ? "<input type=checkbox name='do_retur' id='do_retur' value='$total_retur' {$checked_retur} onchange=\"MWJ_findObj('myretur').innerHTML=''; if (this.checked) MWJ_findObj('myretur').innerHTML=this.value;\" $readapp>" : (($total_retur_inserted<>0) ? "<input type='hidden' name='do_retur' value='$total_retur_inserted'>" : ""),
    ));
    
    $this->tpl = $tpl;
   
  }/*}}}*/
  function sub_input_ap_OLDYAHYA ($base)/*{{{*/
  {
    //$base->db->debug = true;
    //myprint_r($this->Q);
    //myprint_r($this->P); //die();
    loadclass('dateparse');
    $dpd = new dateparse;
    $tpl = $base->_get_tpl('finance_input_ap.html');
    $tpl->defineDynamicBlock(array('row'));
    $gaaid = intval($this->get_var('gaaid',0));
    $pocode = $this->get_var('pocode');
    $po = array();
    $tid_tpo = $this->get_var('tid_tpo',array());
    $tpo = $this->get_var('tpo',array());
		$price_m2 = $this->get_var('price_m2', array());
		$pph_23_total = $this->get_var('pph_23_total', array());
    $coaid_pph = $this->get_var('coaid_pph', array());
    $gaa = array();
    $gaa['free_due']=$this->get_var('free_due');
    $reado = ''; 
    //data A/P orig
    if ($gaaid <> 0)
    { 
      $reado = 'disabled';
      //data A/P dan penerimaan barang yg di assign ke A/P ini
      $sql = "select a.reff_name,a.glstatus,a.gcode,a.reff_code as apcode
        ,format_id_date(a.trans_date) AS mydate,a.other_code
        ,format_id_date(a.reff_date) AS tgl_duedate,a.recurring_note
        ,a.other_text,a.other_value,a.other_data,a.total
        ,format_id_date(a.other_date) AS other_date,a.gcid,a.curr_rate
        ,b.*, aa.isocode, aa.description AS gcdesc
        FROM gl_trans a 
        LEFT JOIN gl_currency aa ON (a.gcid=aa.gcid)
        LEFT JOIN gl_transdetail b
        ON (
            b.gltid={$gaaid} AND b.gttid=6 AND a.gltid={$gaaid} AND a.gltid=b.gltid
           )
        WHERE a.gltid={$gaaid}";
      $rs = $base->dbquery($sql);
        
      //just to make sure
      if ($rs->fields['curr_rate'] == 0) $rs->fields['curr_rate'] = 1;
      if ($rs->fields['gcid'] == 1) $rs->fields['curr_rate'] = 1;

      $gcrid = $rs->fields['curr_rate'];

      $gcode = $rs->fields['gcode'];
      $apcode = $rs->fields['apcode'];
      $tid_po = $rs->fields['reff_name'];
      $gaa['mystatus'] = $rs->fields['glstatus'];
      $orig_mystatus = $gaa['mystatus'];
      $mystatus = $gaa['mystatus'];
      $gaa['mydate'] = $rs->fields['mydate'];
      
      $due_date = $base->dbGetOne("SELECT DATE('".$rs->fields['tgl_duedate']."')-DATE(tgl_faktur) FROM gl_ap_ar WHERE ref_text='".$rs->fields['other_code']."'");
      
      
      //Begin : Add by cx 14-10-2010
      $sqldue = "(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value) UNION ALL
                 (SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))";
      $rsdue = $base->dbquery($sqldue);
      
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $due_date, false, false,0,"id='due_day' onchange='cekDueDate();' $readapp");
      
      $cek_due_date = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_value='".$due_date."'");
      
      if($cek_due_date=='')
      {
          $gaa['HIDE'] = '';
          $gaa['free_due'] = $due_date;
      }
      else
          $gaa['HIDE'] = 'display:none;';
       //end : Script 
      
      /*
      //Closed by cx 14-10-2010
      $gaa['due_day'] = $rs->fields['reff_date'];
		  //pau: due day
      if ($mystatus >= 3) $readapp = 'disabled';
      $sqldue = "SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999')";
      $rsdue = $base->dbquery($sqldue);
      if ($gaa['due_day'] == '') $gaa['due_day']=date('d-m-Y');
      $real_due_day = $base->dbGetOne("SELECT DATE('{$gaa['due_day']}')-DATE('{$gaa['mydate']}')");
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true,0, false," $readapp");
      $gaa['due_day'] .= ' TGL: '.$dpd->dbtstamp2europedate($rs->fields['reff_date']);
      //$gaa['term_payment'] = $rspo->fields['term_payment'];
      */
      
      $gaa['mynote'] = $rs->fields['recurring_note'];
      $gaa['ref_text'] = $rs->fields['other_code'];

      $gaa['discount'] = 0;
      $gaa['discount_total'] = $rs->fields['other_data'] / $rs->fields['curr_rate'];
      //echo "INI: {$rs->fields['other_data']} :: {$rs->fields['curr_rate']}";
      $gaa['biaya_transport'] = $rs->fields['total'] / $rs->fields['curr_rate'];
      $gaa['odp'] = 0;
      $gaa['ppn'] = 0;
      $gaa['ppn_val'] = $rs->fields['other_value'] / $rs->fields['curr_rate'];
      $gaa['gcrid'] = $rs->fields['curr_rate'];
      $gaa['gcid'] = $base->dbGetOne("select a.isocode||'-'|| a.description from gl_currency a where gcid=". intval($rs->fields['gcid']));
      $gaa['curr'] = $rs->fields['isocode'];
      $gaa['faktur_pajak'] = $rs->fields['other_text'];
      $gaa['faktur_date'] = $rs->fields['other_date'];
      //$gaa[''] = $rs->fields[''];
      $mysubtot = 0;
      while (!$rs->EOF)
      {
        if ($rs->fields['gttid_type'] == 1)//item , unbill
        {
          $mysubtot += $rs->fields['other_subtotal'];
          if ($this->get_var('tid_tpo') == '')
          {
            $tid_tpo[$rs->fields['other_id']] = $rs->fields['other_id'];
          }
          
        }
        elseif ($rs->fields['gttid_type'] == 2)
        {
          $gaa['discount_total'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['discount_total'];
        }
        elseif ($rs->fields['gttid_type'] == 3)
        {
          $gaa['ppn_val'] = $rs->fields['debet'] - $rs->fields['credit'];
      //echo "TESTAH2: HERE: gaa['ppn_val']={$gaa['ppn_val']}<br>\n";
        }
        elseif ($rs->fields['gttid_type'] == 4)
        {
          $gaa['biaya_transport'] = $rs->fields['debet'] - $rs->fields['credit'];
        }
        elseif ($rs->fields['gttid_type'] == 5)
        {
          $gaa['odp'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['odp'];
        }
        elseif ($rs->fields['gttid_type'] == 20) //selected retur
        {
          $gaa['retur'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['retur'];
        }

        elseif ($rs->fields['gttid_type'] == 8) // DP new
        {
          $gaa['dp'] = $rs->fields['debet'] - $rs->fields['credit'];
          $mysubtot += $gaa['dp'];
        }

        $rs->moveNext();
      }

      //ubah semua nilai ke currency
      if ($gcrid > 0)
      {
        $gaa['discount_total'] = $gaa['discount_total']  / $gcrid;
        $gaa['ppn_val'] = $gaa['ppn_val'] / $gcrid;
        $gaa['biaya_transport'] = $gaa['biaya_transport'] / $gcrid;
        $gaa['odp'] = $gaa['odp'] / $gcrid;
        $gaa['dp'] = $gaa['dp'] / $gcrid;
        $mysubtot = $mysubtot / $gcrid;
      }
      //echo "TESTAH3: HERE: gaa['ppn_val']={$gaa['ppn_val']}<br>\n";

      if ($mysubtot <> 0)
        $gaa['ppn'] = ($gaa['ppn_val'] / $mysubtot ) * 100;
      else
        $gaa['ppn'] = 0;
      //$gaa['ppn_val'] = 0;
      

      //echo "TESTAH4: HERE: gaa['ppn']={$gaa['ppn']}<br>\n";
      // data-data po
      $sql = "
       select a.*, a.kode_spbgb AS pocode,b.coid,
         TO_CHAR(tgl_spbgb, 'DD-MM-YYYY') as tdate,
         TO_CHAR(NOW(), 'DD-MM-YYYY') as duedate , term,
         b.nama_supp AS supplier
       from spb_gudang_besar a, mst_supplier b where TRIM( a.kode_supp)=TRIM(b.kode_supp) AND a.kode_spbgb='{$tid_po}'";
      $rspo = $base->dbQuery($sql);
              
      $po['poid'] = $rspo->fields['po_id'];
      $po['pocode'] = $rspo->fields['pocode'];
      $po['podetail'] = $rspo->EOF ? "" :
       "<a href='#' onClick='NewWindow(\"?mod=pharmacy_depot_pengadaan&cmd=edit_pengadaan&po_id=".$po['poid']."&".MYSID."\",\"detail_po\", 800, 600, \"auto\"); return false;'>detail PO</a>";
       //"<a href='#' onClick='NewWindow(\"?mod=finance_ap_noheader&cmd=detail_po&tid_po=".$tid_po."&".MYSID."\"); return false;'>detail PO</a>";
      $po['podate'] = $rspo->fields['tdate'];
      $po['ppn'] = $rspo->fields['ppn'];
      $po['pph'] = $rspo->fields['pph'];
      $po['biaya_transport_po'] = $rspo->fields['biaya_transport'];
      $po['discount'] = intval($rspo->fields['total_discount']);
      $po['term_payment'] = $rspo->fields['term_payment'];
      $po['final_amount'] = $this->format_money($base,$rspo->fields['totalall'],false,2);
      $po['coid'] = $rspo->fields['coid'];

      $po['gcid'] = intval($rspo->fields['gcid']);
      $po['curr_rate'] = $rspo->fields['curr_rate'];
      $po['supplier'] = $rspo->fields['supplier'];
      $po['SUPP'] = $po['supplier'];
      $po['ppn_persen'] = ($rspo->fields['totalall'] != 0) ? ($rspo->fields['ppn'] / ($rspo->fields['totalall'] - $rspo->fields['ppn']))*100 : 0;
      
      //print_r($po);

    }
    else //new
    {
      $tid_po = $pocode;
      // data-data po
      $sql = "
       select a.*, a.kode_spbgb AS pocode,b.coid,
         TO_CHAR(tgl_spbgb, 'DD-MM-YYYY') as tdate,
         TO_CHAR(NOW(), 'DD-MM-YYYY') as duedate , a.term,
         b.nama_supp AS supplier,
         aa.isocode, aa.description as gcdesc, (select ppn from spb_gudang_besar_d x where a.po_id=x.po_id limit 1) as ppn
       from spb_gudang_besar a LEFT JOIN gl_currency aa ON (a.gcid=aa.gcid)
        , mst_supplier b
       where a.kode_supp=b.kode_supp AND a.kode_spbgb='{$tid_po}'";
      $rspo = $base->dbQuery($sql);
              
      $po['poid'] = $rspo->fields['po_id'];
      $po['pocode'] = $rspo->fields['pocode'];
      $po['podetail'] = $rspo->EOF ? "" :
       "<a href='#' onClick='NewWindow(\"?mod=pharmacy_depot_pengadaan&cmd=edit_pengadaan&po_id=".$po['poid']."&".MYSID."\",\"detail_po\", 800, 600, \"auto\"); return false;'>detail PO</a>";
       //"<a href='#' onClick='NewWindow(\"?mod=finance_ap_noheader&cmd=detail_po&tid_po=".$tid_po."&".MYSID."\"); return false;'>detail PO</a>";
      $po['podate'] = $rspo->fields['tdate'];
      $po['ppn'] = $rspo->fields['ppn'];
      $po['pph'] = $rspo->fields['pph'];
      $po['biaya_transport_po'] = $rspo->fields['biaya_transport'];
      $po['discount'] = ($rspo->fields['total_discount']);
      $po['term_payment'] = $rspo->fields['term_payment'];
      $po['final_amount'] = $this->format_money($base,$rspo->fields['totalall'],false,2);
      $po['coid'] = $rspo->fields['coid'];

      $po['gcid'] = intval($rspo->fields['gcid']);
      $po['curr_rate'] = $rspo->fields['curr_rate'];
      $po['supplier'] = $rspo->fields['supplier'];
      $po['SUPP'] = $po['supplier'];
      //$po['ppn_persen'] = ($rspo->fields['totalall'] != 0) ? ($rspo->fields['ppn'] / ($rspo->fields['totalall'] - $rspo->fields['ppn']))*100 : 0;
      $po['ppn_persen'] = $rspo->fields['ppn'];
      $reado = 'disabled';
      //data penerimaan thd PO
      /*
      $sql = "select a.reff_name,a.glstatus,a.gcode
        ,format_id_date(a.trans_date) AS mydate,a.other_code
        ,format_id_date(a.reff_date) AS reff_date,a.recurring_note
        ,a.other_text,a.other_value,a.other_data,a.total
        ,format_id_date(a.other_date) AS other_date,a.gcid,a.curr_rate
        ,b.*
        FROM gl_trans a LEFT JOIN gl_transdetail b
        ON (
            b.gltid={$gaaid} AND b.gttid=6 AND a.gltid={$gaaid} AND a.gltid=b.gltid
           )
        WHERE a.gltid={$gaaid}";
      $rs = $base->dbquery($sql);
      */
      
      $rs = $base->dbquery("select 1 where 1=2");
      $gaa['mystatus'] = 2;
      $orig_mystatus = $gaa['mystatus'];
      $mystatus = $gaa['mystatus'];
	
      if ($mystatus >= 3) $readapp = 'disabled';
     
      //Begin : Add by cx 14-10-2010
      $sqldue = "(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value) UNION ALL
                 (SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))";
      $rsdue = $base->dbquery($sqldue);
      
      //Linking the term of payment with due date
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $rspo->fields['term'], false, false,0,"id='due_day' onchange='cekDueDate();' $readapp");
      
      $cek_due_date = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_value='".$rspo->fields['term']."'");
      
      if($cek_due_date=='')
          $gaa['HIDE'] = '';
      else
          $gaa['HIDE'] = 'display:none;';
       //end : Script 
       
      /* Closed by cx 14-10-2010
   	  //pau: due day
      $gaa['mydate'] = date('d-m-Y');
      $gaa['due_day'] = date('d-m-Y');
      $real_due_day = $base->dbGetOne("SELECT DATE('{$gaa['due_day']}')-DATE('{$gaa['mydate']}')");
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true, false,0," $readapp");
      $gaa['due_day'] .= ' TGL: '.$dpd->dbtstamp2europedate($rs->fields['reff_date']);
      */ 
      $gaa['mydate'] = date('d-m-Y');
      $gaa['mynote'] = $rs->fields['recurring_note'];
      $gaa['ref_text'] = $rs->fields['other_code'];
      $gaa['discount'] = 0;
      $gaa['discount_total'] = $rs->fields['other_data'];
      $gaa['biaya_transport'] = $rs->fields['total'];
      $gaa['odp'] = 0;
      $gaa['ppn'] = ($rs->fields['other_value'] == '') ? $po['ppn_persen'] : 0;
      $gaa['ppn_val'] = $rs->fields['other_value'];
      $gaa['gcrid'] = $rspo->fields['curr_rate'];
      $gaa['gcid'] = $rspo->fields['isocode'] . ' ('. $rspo->fields['gcdesc'].')';
      $gaa['curr'] = $rspo->fields['isocode'];
      $gaa['faktur_pajak'] = $rs->fields['other_text'];
      $gaa['faktur_date'] = $rs->fields['other_date'];
      //$gaa[''] = $rs->fields[''];
      $mysubtot = 0;
      $gaa['discount_total'] = $rs->fields['credit'] - $rs->fields['debet'];
      $gaa['ppn_val'] = $rs->fields['debet'] - $rs->fields['credit'];
      $gaa['biaya_transport'] = $rs->fields['debet'] - $rs->fields['credit'];
      $gaa['odp'] = $rs->fields['credit'] - $rs->fields['debet'];
      //$gaa['ppn'] = ($gaa['ppn_val'] / $mysubtot ) * 100;
      $gaa['dp'] = $this->get_var('dpamount',0);
      

    }

    //bila ada log, tampilkan ...
	  // approval log
	  $sql  = "
			SELECT TO_CHAR(al.aldate, 'yyyy-mm-dd') AS aldate,
			al.alnote, al.alstatus, p.name_real
			FROM approval_log al, person p
			WHERE al.alby=p.pid AND al.altype=18 AND ref_id={$gaaid}";
	  $rs   = $base->dbQuery($sql);


  	$status = "<img src='images/mark".$gaa['mystatus'].".gif' width='16' height='16' align='left'>&nbsp;&nbsp;";
	  if ($gaa['mystatus']==2)
	  {
		  $status =$status."Not Processed";
      if ($rs->EOF)
      {
  		  $tpl->defineDynamicBlock('approval');
        $tpl->Assign('approval','');
      }
      else
      {
        $tpl->defineDynamicBlock(array('approval_form'));
        $tpl->Assign('approval_form','');
      }
      if ($gaa['gaaid']==0)
      {
        //$tpl->defineDynamicBlock('showhide_batal');
        //$tpl->Assign('showhide_batal','');
      }
  	}
	  else if ($gaa['mystatus']==1)
	  {
		  $status =$status."Rejected";
  		$tpl->defineDynamicBlock('approval_form');
	  	$tpl->Assign('approval_form','');
      if ($gaa['mytype'] == 4)
      {
		    $tpl->defineDynamicBlock('showhide_save');
        $tpl->Assign('showhide_save','');
        $tpl->defineDynamicBlock('showhide_batal');
        $tpl->Assign('showhide_batal','');
        $readapp = 'readonly';
      }
  	}
	  else if ($gaa['mystatus']==3)
  	{
	  	$status =$status."Tobe Approved by Manajer";
		  $tpl->defineDynamicBlock('showhide_save');
  		$tpl->Assign('showhide_save','');
	  	$readapp = 'readonly';
	  }
	  else if ($gaa['mystatus']==4)
	  {
		  $status =$status."Tobe Approved by VP/PresDir";
		  $tpl->defineDynamicBlock('approval_form');
		  $tpl->Assign('approval_form','');
		  $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      //$tpl->defineDynamicBlock('showhide_batal');
      //$tpl->Assign('showhide_batal','');

		  $readapp = 'readonly';
    }
	  else
	  {
		  $status =$status."Tobe Approved by VP/PresDir";
		  $tpl->defineDynamicBlock('approval');
		  $tpl->Assign('approval','');
		  $tpl->defineDynamicBlock('showhide_batal');
      $tpl->Assign('showhide_batal','');

    }

    $tpl->defineDynamicBlock('log');

  	if ($rs->EOF) 
    {
      $tpl->Assign('log','');
    }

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
	  }



    //assigned SJ / Order received, gaaid di filter di coding
		//$sql = "SELECT coaid FROM gl_coa WHERE default_account='T_LIABILITY_ACCT' AND allow_post='t'";
		//$coaid_pph23 = $base->dbGetOne($sql);
    
    $coaid_pph23 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pph23'");
    $coaid_pph21 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pph21'");    
		$coaid_pasal4 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pasal4'");	
    		
    $sql = "SELECT aa.*,aaa.nama_brg,bb.*, cc.pph, cc.coaid as coaid_pph, bbb.is_service FROM
      (
       --penerimaan barang
      select gltdid AS tid_tpo,other_code AS no_faktur,reff_code AS tpocode
      ,vol as vol0, debet as debet0, kode_brg as kode_brg0, kode_satuan as kode_satuan0
      ,b.curr_rate AS curr_rate0, b.gltid as tpo
      FROM gl_transdetail b
            where b.other_reff_code='{$po['pocode']}' AND b.gttid=5 AND kode_gk IS NOT NULL 
            AND vol IS NOT NULL AND kode_satuan IS NOT NULL AND kode_brg IS NOT NULL
            AND b.reff_date IS NOT NULL
      ) aa 
      JOIN mst_barang aaa ON (aa.kode_brg0=aaa.kode_brg)
      JOIN mst_kel_brg bbb ON (bbb.kel_brg=aaa.kel_brg)
      LEFT JOIN (SELECT *
        FROM gl_transdetail WHERE gttid=6 AND gttid_type=1 AND other_reff_code='{$po['pocode']}') bb
      ON (aa.tid_tpo=bb.other_id)
			--PPh23
			LEFT JOIN (SELECT credit as pph, reff_id, coaid
				FROM gl_transdetail WHERE gttid=6 AND gttid_type=7 AND other_reff_code='{$po['pocode']}'
					AND coaid={$coaid_pph23}) cc
			ON (cc.reff_id=bb.gltdid)
      -- WHERE bb.other_id IS NULL
      ";
    //$base->db->debug = true;
    if ($po['pocode'] == '') $sql = 'SELECT 1 where 1=2';
    $rstpo = $base->dbQuery($sql);
    $tpl->defineDynamicBlock('tpo');    

    if ($rstpo->EOF) 
    {
      $tpl->assign('tpo','');
      $tpl->assign('row','');
    }

    //cari coaid return inventory
    $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
    $coaid_retur = intval($base->dbGetOne($sql));
    //cari bila edit A/P, jumlah returnya bila ada
    $sql = "SELECT SUM(a.credit-a.debet) FROM gl_transdetail a
      WHERE coaid=$coaid_retur AND gltid=".intval($gaaid);
    $total_retur_inserted = floatval($base->dbGetOne($sql));

    //samain retur dgn penerimaan yg dipilih
    $sql = "SELECT reff_id,(credit-debet) AS jml 
      FROM gl_transdetail a WHERE a.coaid=$coaid_retur AND a.gltid=".intval($gaaid);
    $rs0 = $base->dbquery($sql);
    $arr_retur_selected = array();
    while (!$rs0->EOF)
    {
      $arr_retur_selected[$rs0->fields['reff_id']] = $rs0->fields['jml'];
      $rs0->moveNext();
    }


    $assigned = false;
    $no = 0;
    $ada = false;
    $total_retur = 0;
    $idretur = '0';

    //BEGIN LUKI: HACK SEMENTARA: check aja semua penerimaan bila ini show pertama
    if (count($tpo) == 0)
    {
      //$gaa['due_day'] = 30;
      //$this->Q['due_day'] = 30;
      while (!$rstpo->EOF)
      {

        if ($mystatus >= 3)
        {
          if ($rstpo->fields['gltid'] != $gaaid)
          {
            $rstpo->moveNext();
            continue;
          }
          else
          {
            $vis = 'disabled';
            if($tid_tpo[$rstpo->fields['tid_tpo']] == $rstpo->fields['tid_tpo'])
            {
              $tpo[$rstpo->fields['tpo']] = $rstpo->fields['tpo'];
            }
          }
        }
        elseif (($rstpo->fields['gltid'] != '') && ($rstpo->fields['gltid'] != $gaaid)) 
        {
            //jgn tampilkan sj yg di assign ke A/P lain
            $vis0 = 'style=\'display:none\' disabled';
            $vis = 'style=\'display:none\' disabled';
        }
        else
        { 
          $tid_tpo[$rstpo->fields['tid_tpo']] = $rstpo->fields['tid_tpo'];
          $tpo[$rstpo->fields['tpo']] = $rstpo->fields['tpo'];
        }

        $rstpo->moveNext();
      }
      $rstpo->moveFirst();
    }
    //END LUKI: HACK SEMENTARA: check aja semua penerimaan bila ini show pertama


    //disini ngisi checkbox order received yg sdh diterima ...
    while(!$rstpo->EOF)
    {
      $vis = $vis0 = '';
      if ($mystatus >= 3)
      {
        if ($rstpo->fields['gltid'] != $gaaid)
        {
          $rstpo->moveNext();
          continue;
        }
        else
        {
          $vis = 'disabled';
        }
      }
      elseif (($rstpo->fields['gltid'] != '') && ($rstpo->fields['gltid'] != $gaaid)) 
      {
          //jgn tampilkan sj yg di assign ke A/P lain
          $vis0 = 'style=\'display:none\' disabled';
          $vis = 'style=\'display:none\' disabled';
      }
			
			
      //hack ... hack ... hack ...
      if ($rstpo->fields['curr_rate'] > 1)
      {
        $rstpo->fields['debet'] = $rstpo->fields['debet'] / $rstpo->fields['curr_rate'];
        $rstpo->fields['other_subtotal'] = $rstpo->fields['other_subtotal'] / $rstpo->fields['curr_rate'];

      }
      if ($gaa['gcrid'] > 1)
      {
        $rstpo->fields['debet0'] = $rstpo->fields['debet0'] / $gaa['gcrid'];
      }

      //if (isset($tid_tpo[$rstpo->fields['tid_tpo']]))  $assigned = true;
      if (isset($tpo[$rstpo->fields['tpo']]))  $assigned = true;
      //myprint_r($tid_tpo);

      $ada = true;
      //isi list sj
      //echo $gltid_tmp. ' = '.$rstpo->fields['tpo'].'<br />';
      if($rstpo->fields['tpo'] != $gltid_tmp)
      {
        $gltid_tmp = $rstpo->fields['tpo'];
        $tpl->assignDynamic('tpo', array(
          'tid_tpo' => $rstpo->fields['tid_tpo'],
          'checked' => isset($tpo[$rstpo->fields['tpo']]) ? 'checked':'',
          'tpo_code'=> $rstpo->fields['tpocode'].' , Faktur: '.$rstpo->fields['no_faktur'],//.' ('.$rstpo->fields['keterangan'].')',
          'vis'    => $vis,
          'vis0'    => $vis0,
          'tpo'   => $rstpo->fields['tpo'],
        ));
        $tpl->parseConcatDynamic('tpo');
      }

      //isi detail A/P ================================================
      //if (isset($tid_tpo[$rstpo->fields['tid_tpo']]))
      if (isset($tpo[$rstpo->fields['tpo']]))
      {
        if ($rstpo->fields['kode_brg'] == '')
        {
          //timpah sama data dari DB
          $rstpo->fields['vol'] = $rstpo->fields['vol0'];
          $rstpo->fields['kode_brg'] = $rstpo->fields['kode_brg0'];
          $rstpo->fields['debet'] = $rstpo->fields['debet0'];
          $rstpo->fields['kode_satuan'] = $rstpo->fields['kode_satuan0'];
          $rstpo->fields['other_subtotal'] = $rstpo->fields['debet0'];
          //$rstpo->fields[''] = $rstpo->fields[''];
        }

        //============CHECK ADA RETUR NGGA?
      /*
        $sql = "SELECT SUM(CASE WHEN gcid=1 THEN debet-credit ELSE debet_curr-credit_curr END) AS jml FROM gl_transdetail WHERE kode_brg='{$rstpo->fields['kode_brg']}' AND reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$po['coid']}
          AND reff_id='{$tid_tpo[$rstpo->fields['tid_tpo']]}'";
    */

        $sql_retur = "SELECT 
          /*
          (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS dc, 
          SUM(debet_curr-credit_curr) AS dc_cur, 
          a.kode_brg,a.gcid,
          SUM(-1 * vol*c.isikecil) AS vol
          */
          SUM(CASE WHEN gcid=1 THEN debet-credit ELSE debet_curr-credit_curr END) AS jml
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$po['coid']}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
          --
          AND (CASE WHEN vol<0 THEN a.reff_id={$tid_tpo[$rstpo->fields['tid_tpo']]} ELSE true END)
          AND gltid <> ".intval($gaaid)."
          --
          /*
          GROUP BY (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END),a.gcid
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        */
        HAVING SUM(debet-credit) > 0
          ";


        //echo "$sql";
        $jmlretur = $base->dbGetOne($sql_retur);
        //echo "TEEST8: $sql_retur $jmlretur <br>\n";

        //============CHECK BILA EDIT A/P: ada retur ga?
        $total_retur += $jmlretur;
        if ($jmlretur > 0) $idretur .= ',' . $tid_tpo[$rstpo->fields['tid_tpo']];

        //myprint_r($rstpo->fields);
        if (floatval($rstpo->fields['vol'])==0)
        {
          //echo "NOL<br>";
        }
        else
        {
          //echo "GA NOL<br>";
        }
				
				$pph_persen = (($rstpo->fields['pph'] / $rstpo->fields['vol0']) / ($rstpo->fields['other_subtotal']/$rstpo->fields['vol'])) * 100;
        if($pph_persen == '' && $gaa['mystatus'] < 3 && $rstpo->fields['is_service'] == 't')
          $pph_persen = 2;
          
				$rstpo->fields['other_subtotal'] -= $rstpo->fields['pph'];
        
        $rs_tax = $base->dbQuery("SELECT CASE WHEN a.setup_name='coa_pph21' THEN 'PPh 21'
                    		WHEN a.setup_name='coa_pph23' THEN 'PPh 23'
                            WHEN a.setup_name='coa_pasal4' THEN 'Pajak Pasal 4' END, a.setup_value
                    FROM global_setup a WHERE a.setup_group='accounting' AND a.setup_name IN ('coa_pph21', 'coa_pph23', 'coa_pasal4')");
        
        switch($rstpo->fields['coaid_pph'])
        {
          case $coaid_pph21 : $tax_type = 'PPh 21'; break;
          case $coaid_pph23 : $tax_type = 'PPh 23'; break;
          case $coaid_pasal4 : $tax_type = 'Pajak Pasal 4'; break;
          default: $tax_type = '';
        }
        
        $coaid_pph_val = $rstpo->fields['coaid_pph'];
        $dis_pph = ($rstpo->fields['is_service'] != 't') ? 'disabled' : '';
        $tpl->assignDynamic('row', array(
          'no'  => ++$no,
          'icode'  => $rstpo->fields['kode_brg'],
          'iname'    => $rstpo->fields['nama_brg'],
          'pcs_count'   => $rstpo->fields['vol'],
          'satuan'  => $rstpo->fields['kode_satuan'],
          // *** After  modified by UQ add currency              
          'price_m2'    => ($gaa['mystatus'] < 3) ? 
            '
            <input type="hidden" name="vols['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['vol'].'">
            <input type="hidden" name="kode_brgs['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['kode_brg'].'">
            <input type="hidden" name="kode_satuans['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['kode_satuan'].'">
            <input type="hidden" name="original_prices['.$rstpo->fields['tid_tpo'].']" value="'.((floatval($rstpo->fields['vol0'])==0) ? 0 : ($rstpo->fields['debet0']/$rstpo->fields['vol0'])) .'">
            <input type="text" id="idpricem2" class="classpricem2_'.$rstpo->fields['tid_tpo'].'" name="price_m2['.$rstpo->fields['tid_tpo'].']" value="'.
              ((floatval($rstpo->fields['vol'])==0) ? 0 : (($rstpo->fields['other_subtotal']+$rstpo->fields['pph23'])/$rstpo->fields['vol'])) .
              '" onkeyup="entryFormatMoneyFloat(this)" onblur="onchangeprice_m2(this,'.
              ((floatval($rstpo->fields['vol0'])== 0) ? 0 : ($rstpo->fields['debet0']/$rstpo->fields['vol0'])).')" style="text-align:right">' : 
              ((floatval($rstpo->fields['vol'])==0) ?  0 : (($rstpo->fields['other_subtotal']+$rstpo->fields['pph23'])/$rstpo->fields['vol']))  ,

          'orig_price_m2'  => ((floatval($rstpo->fields['vol0'])== 0) ? 0 : ($rstpo->fields['debet0']/$rstpo->fields['vol0'])),
					'pph23_persen'	=> ($gaa['mystatus'] < 3) ? '<input type="text" name="pph23_persen['.$rstpo->fields['tid_tpo'].']" id="pph23_id" title="'.$rstpo->fields['tid_tpo'].'" value="'.floatval($pph_persen).'" onkeyup="entryFormatMoneyFloat(this)" onblur="onchange_pph23_persen($(this).val(),'.$rstpo->fields['tid_tpo'].' )" style="text-align:center; width:65px;" '.$dis_pph.' /> ' : floatval($pph_persen),
          'tax_type'  => ($gaa['mystatus'] < 3) ? $rs_tax->getMenu2('coaid_pph['.$rstpo->fields['tid_tpo'].']', $coaid_pph_val, false, false, 0, $dis_pph) : $tax_type,
          'sale_price'  => $rstpo->fields['other_subtotal'],
					'pph_23_total'	=> floatval($rstpo->fields['pph'] / $rstpo->fields['vol']),
					'tid_tpo'		=> $rstpo->fields['tid_tpo'],
          'disc_amount'  => $rstpo->fields['other_data'],
        ));
				
        $subtot += $rstpo->fields['other_subtotal'];
        $tpl->parseConcatDynamic('row');
        //echo "TEST6: ".floatval($rstpo->fields['vol']);
      }

      $rstpo->moveNext();
    }

    if ((!$assigned))
    {
      $tpl->Assign('row','');
    }

    if (!$ada)
    {
      $tpl->Assign('tpo','');
    }

    $intpo = implode(',',$tid_tpo);
    $intpo = trim($intpo.',0', ',');
   
      //echo "TEST0: gaa['discount_total']={$gaa['discount_total']} gaa['ppn_val']={$gaa['ppn_val']}<br>\n";
    if (intval($gaa['mystatus']) < 3)
    {
      //$gaa['mystatus'] = $this->get_var('mystatus',$gaa['mystatus']);
      $gaa['mydate'] = $this->get_var('mydate',$gaa['mydate']);
      
      /* Closed by cx 14-10-2010
		  //pau: due day
      if ($this->get_var('due_day') != '')
      {
        $gaa['due_day'] = $this->get_var('due_day');
        $sqldue = "SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999')";
        $rsdue = $base->dbquery($sqldue);
        $real_due_day = $gaa['due_day'];
        $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true, false,0," ");
        $gaa['due_day'] .= ' TGL: '.$gaa['duedate'];
      }
       */ 
      
      $gaa['mynote'] = $this->get_var('mynote',$gaa['mynote']);
      $gaa['ref_text'] = $this->get_var('ref_text',$gaa['ref_text']);

      //supplier's invoice
      $sql  = "SELECT ref_text ||' ('||to_char(mydate,'dd-mm-yyyy')||') : '||format_money(myamount), ref_text FROM gl_ap_ar WHERE coid=".
        ($po['coid']=='' ? 0 : $po['coid'])." AND (mystatus=1 OR ref_text='{$gaa['ref_text']}') AND mytype=2";
      //$this->myprint_r($sql);
      $myrs = $base->dbQuery($sql);
      $gaa['ref_text'] = $myrs->getMenu2('ref_text',$gaa['ref_text'],true,0,true,'id="ref_text" class="textbox"');


      //echo "TEST5:here <br>\n";


      $gaa['discount'] = $this->get_var('discount',$gaa['discount']);
      $gaa['discount_total'] = $this->get_var('discount_total',$gaa['discount_total']);
      if ((floatval($gaa['discount']) != 0) && $gaa['discount_total']=='')
      {
        $gaa['discount_total'] = $subtot * $gaa['discount'] / 100;
        $gaa['discount'] = '';
      }
      $gaa['biaya_transport'] = $this->get_var('biaya_transport',$gaa['biaya_transport']);
      $gaa['odp'] = $this->get_var('odpamount',$gaa['odp']);
      $gaa['ppn'] = $this->get_var('ppn',$gaa['ppn']);
      $gaa['ppn_val'] = $this->get_var('ppn_val',$gaa['ppn_val']);
      $gaa['gcrid'] = $this->get_var('gcrid',$gaa['gcrid']);
      $gaa['gcid'] = $this->get_var('gcid',$gaa['gcid']);
      $gaa['faktur_pajak'] = $this->get_var('faktur_pajak',$gaa['faktur_pajak']);
      $gaa['faktur_date'] = $this->get_var('faktur_date',$gaa['faktur_date']);
    }
//echo $gaa['ppn'];
      //echo "TESTAH9: gaa={$gaa['dp']} gcrid=$gcrid $this->get_var('dpamount')".$this->get_var('dpamount')."<br>\n";
    //outstanding D/P
    $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
    $coaid_dp = $base->dbGetOne($sql);

		$sql = "SELECT SUM(a.debet-a.credit) AS dc FROM gl_transdetail a 
      WHERE a.is_posted='t' AND a.coaid={$coaid_dp} AND a.other_reff_code='{$po['pocode']}'
      AND a.coid=".intval($po['coid']) . " AND gltid<>".intval($gaaid);
			
    if ($gaa['gcrid'] == 0) $gaa['gcrid']= 1;
    $gaa['oodp'] = floatval($base->dbGetOne($sql))/$gaa['gcrid'];

    //po dulu, baru A/P
    $tpl->assign($po);
    $tpl->assign($gaa);

    //echo "TEST1: gaa['discount_total']={$gaa['discount_total']} total_retur_inserted=$total_retur_inserted total_retur=$total_retur <br>";

    if ($total_retur_inserted != 0)
    {
      $checked_retur = 'checked';
      if ($this->get_var('do_retur') == '')
      {
        //$total_retur = $total_retur_inserted;
      }
    }

    //check kalau ap yg ada, ngga check retur
    if ((intval($gaaid) != 0) && ($total_retur_inserted == 0) && ($this->get_var('do_retur')==''))
    {
      //$total_retur = $total_retur_inserted;
      $checked_retur = '';
    }

    //new ap baru di load
    if ((intval($total_retur) == 0) && (intval($gaaid) == 0))
    {
      $total_retur_inserted = 0;
    }


    if (($this->get_var('do_retur')!='') && ($total_retur<>0))
    {
      $total_retur_inserted = $this->get_var('do_retur');
      $checked_retur = 'checked';
    }

    //echo "TEST2: gaa['discount_total']={$gaa['discount_total']} total_retur_inserted=$total_retur_inserted total_retur=$total_retur <br>";

    //memperbaharui nilai PPN bila di edit
    if ($gaa['ppn'] <> 0)
    {
      $gaa['ppn_val'] = ($subtot - $gaa['discount_total'] - $gaa['odp'] - $total_retur_inserted) * $gaa['ppn']/100;
    }
    //timpah
    if (floatval($this->get_var('ppn_amount')) <> 0)
    {
      $gaa['ppn_val'] = floatval($this->get_var('ppn_amount'));
    }


    //===== NGITUNG
    $tot = $subtot - $gaa['discount_total'] - $gaa['odp'] + $gaa['ppn_val'] + $gaa['biaya_transport'] + $gaa['dp'] - $total_retur_inserted;


    if(intval($gaaid) != 0)
    {		
      $gl = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$gaaid.'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$gcode.'</a> A/P#'.$apcode;
      $tpl->assign('VGL', $gl);

    } 
    else 
    {
      $tpl->assign('VGL', '');
    }

    $tpl->Assign(array(
      'status'  => $status,
      'gaaid' => $gaaid,
      'READO' => $reado,
      'SID' => MYSID,
      'readapp' => $readapp,
      'SUBTOT_mon' => $this->format_money($base,$subtot,false,2),
      'myamount' => floatval($subtot),
      'sum_disc_amount' => $this->format_money($base,$gaa['discount_total'],false,2),
      'ppn_val_mon' => $this->format_money($base,$gaa['ppn_val'],false,2),
      'PPN' => floatval($gaa['ppn_val']),
      'ppn_val' => $this->format_money($base,$gaa['ppn_val'],false,2),
      //'ppn' => floatval($gaa['ppn']),
      'biaya_lain' => $this->format_money($base,$gaa['biaya_transport'],false,2),
      'oodpval' => $this->format_money($base,floatval($gaa['oodp']),false,2),
      'dp' => floatval($gaa['dp']),
      'oodp' => $gaa['oodp'], 
      'TOT' => $this->format_money($base,$tot,false,2),
      'pph_val'  => floatval($pphval),
      'pph_val_mon'  => $this->format_money($base,$pphval,false,2),
      'retur' => "<A id='myretur'>".$this->format_money($base,$total_retur_inserted,false,2) . "</a>",
      'detail_retur' => ($total_retur > 0) ? "<a onCLick=\"NewWindow(this.href,'popup_jurnal',900,600,'yes');return false;\" href=\"?mod=finance_ap_noheader&cmd=detail_return&id=$idretur&coid={$po['coid']}&coaid=$coaid_retur&gaaid=$gaaid\" target='_new' title=\"View Detail Return Item\">[detail]</a>":"",
      'cbretur' => ($total_retur > 0) ? "<input type=checkbox name='do_retur' value='$total_retur' {$checked_retur} onchange=\"MWJ_findObj('myretur').innerHTML=''; if (this.checked) MWJ_findObj('myretur').innerHTML=this.value;\" $readapp>" : (($total_retur_inserted<>0) ? "<input type='hidden' name='do_retur' value='$total_retur_inserted'>" : ""),
    ));
    
    $this->tpl = $tpl;
   
  }/*}}}*/
  function sub_input_ap_OLD ($base)/*{{{*/
  {
    //$base->db->debug = true;
    //myprint_r($this->Q);
    //myprint_r($this->P); //die();
    loadclass('dateparse');
    $dpd = new dateparse;
    $tpl = $base->_get_tpl('finance_input_ap.html');
    $tpl->defineDynamicBlock(array('row'));
    $gaaid = intval($this->get_var('gaaid',0));
    $pocode = $this->get_var('pocode');
    $po = array();
    $tid_tpo = $this->get_var('tid_tpo',array());
		$price_m2 = $this->get_var('price_m2', array());
		$pph_23_total = $this->get_var('pph_23_total', array());
    $coaid_pph = $this->get_var('coaid_pph', array());
    $gaa = array();
    $gaa['free_due']=$this->get_var('free_due');
    $reado = ''; 
    //data A/P orig
    if ($gaaid <> 0)
    { 
      $reado = 'disabled';
      //data A/P dan penerimaan barang yg di assign ke A/P ini
      $sql = "select a.reff_name,a.glstatus,a.gcode,a.reff_code as apcode
        ,format_id_date(a.trans_date) AS mydate,a.other_code
        ,format_id_date(a.reff_date) AS tgl_duedate,a.recurring_note
        ,a.other_text,a.other_value,a.other_data,a.total
        ,format_id_date(a.other_date) AS other_date,a.gcid,a.curr_rate
        ,b.*, aa.isocode, aa.description AS gcdesc
        FROM gl_trans a 
        LEFT JOIN gl_currency aa ON (a.gcid=aa.gcid)
        LEFT JOIN gl_transdetail b
        ON (
            b.gltid={$gaaid} AND b.gttid=6 AND a.gltid={$gaaid} AND a.gltid=b.gltid
           )
        WHERE a.gltid={$gaaid}";
      $rs = $base->dbquery($sql);
        
      //just to make sure
      if ($rs->fields['curr_rate'] == 0) $rs->fields['curr_rate'] = 1;
      if ($rs->fields['gcid'] == 1) $rs->fields['curr_rate'] = 1;

      $gcrid = $rs->fields['curr_rate'];

      $gcode = $rs->fields['gcode'];
      $apcode = $rs->fields['apcode'];
      $tid_po = $rs->fields['reff_name'];
      $gaa['mystatus'] = $rs->fields['glstatus'];
      $orig_mystatus = $gaa['mystatus'];
      $mystatus = $gaa['mystatus'];
      $gaa['mydate'] = $rs->fields['mydate'];
      
      $due_date = $base->dbGetOne("SELECT DATE('".$rs->fields['tgl_duedate']."')-DATE(tgl_faktur) FROM gl_ap_ar WHERE ref_text='".$rs->fields['other_code']."'");
      
      
      //Begin : Add by cx 14-10-2010
      $sqldue = "(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value) UNION ALL
                 (SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))";
      $rsdue = $base->dbquery($sqldue);
      
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $due_date, false, false,0,"id='due_day' onchange='cekDueDate();' $readapp");
      
      $cek_due_date = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_value='".$due_date."'");
      
      if($cek_due_date=='')
      {
          $gaa['HIDE'] = '';
          $gaa['free_due'] = $due_date;
      }
      else
          $gaa['HIDE'] = 'display:none;';
       //end : Script 
      
      /*
      //Closed by cx 14-10-2010
      $gaa['due_day'] = $rs->fields['reff_date'];
		  //pau: due day
      if ($mystatus >= 3) $readapp = 'disabled';
      $sqldue = "SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999')";
      $rsdue = $base->dbquery($sqldue);
      if ($gaa['due_day'] == '') $gaa['due_day']=date('d-m-Y');
      $real_due_day = $base->dbGetOne("SELECT DATE('{$gaa['due_day']}')-DATE('{$gaa['mydate']}')");
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true,0, false," $readapp");
      $gaa['due_day'] .= ' TGL: '.$dpd->dbtstamp2europedate($rs->fields['reff_date']);
      //$gaa['term_payment'] = $rspo->fields['term_payment'];
      */
      
      $gaa['mynote'] = $rs->fields['recurring_note'];
      $gaa['ref_text'] = $rs->fields['other_code'];

      $gaa['discount'] = 0;
      $gaa['discount_total'] = $rs->fields['other_data'] / $rs->fields['curr_rate'];
      //echo "INI: {$rs->fields['other_data']} :: {$rs->fields['curr_rate']}";
      $gaa['biaya_transport'] = $rs->fields['total'] / $rs->fields['curr_rate'];
      $gaa['odp'] = 0;
      $gaa['ppn'] = 0;
      $gaa['ppn_val'] = $rs->fields['other_value'] / $rs->fields['curr_rate'];
      $gaa['gcrid'] = $rs->fields['curr_rate'];
      $gaa['gcid'] = $base->dbGetOne("select a.isocode||'-'|| a.description from gl_currency a where gcid=". intval($rs->fields['gcid']));
      $gaa['curr'] = $rs->fields['isocode'];
      $gaa['faktur_pajak'] = $rs->fields['other_text'];
      $gaa['faktur_date'] = $rs->fields['other_date'];
      //$gaa[''] = $rs->fields[''];
      $mysubtot = 0;
      while (!$rs->EOF)
      {
        if ($rs->fields['gttid_type'] == 1)//item , unbill
        {
          $mysubtot += $rs->fields['other_subtotal'];
          if ($this->get_var('tid_tpo') == '')
            $tid_tpo[$rs->fields['other_id']] = $rs->fields['other_id'];
        }
        elseif ($rs->fields['gttid_type'] == 2)
        {
          $gaa['discount_total'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['discount_total'];
        }
        elseif ($rs->fields['gttid_type'] == 3)
        {
          $gaa['ppn_val'] = $rs->fields['debet'] - $rs->fields['credit'];
      //echo "TESTAH2: HERE: gaa['ppn_val']={$gaa['ppn_val']}<br>\n";
        }
        elseif ($rs->fields['gttid_type'] == 4)
        {
          $gaa['biaya_transport'] = $rs->fields['debet'] - $rs->fields['credit'];
        }
        elseif ($rs->fields['gttid_type'] == 5)
        {
          $gaa['odp'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['odp'];
        }
        elseif ($rs->fields['gttid_type'] == 20) //selected retur
        {
          $gaa['retur'] = $rs->fields['credit'] - $rs->fields['debet'];
          $mysubtot -= $gaa['retur'];
        }

        elseif ($rs->fields['gttid_type'] == 8) // DP new
        {
          $gaa['dp'] = $rs->fields['debet'] - $rs->fields['credit'];
          $mysubtot += $gaa['dp'];
        }

        $rs->moveNext();
      }

      //ubah semua nilai ke currency
      if ($gcrid > 0)
      {
        $gaa['discount_total'] = $gaa['discount_total']  / $gcrid;
        $gaa['ppn_val'] = $gaa['ppn_val'] / $gcrid;
        $gaa['biaya_transport'] = $gaa['biaya_transport'] / $gcrid;
        $gaa['odp'] = $gaa['odp'] / $gcrid;
        $gaa['dp'] = $gaa['dp'] / $gcrid;
        $mysubtot = $mysubtot / $gcrid;
      }
      //echo "TESTAH3: HERE: gaa['ppn_val']={$gaa['ppn_val']}<br>\n";

      if ($mysubtot <> 0)
        $gaa['ppn'] = ($gaa['ppn_val'] / $mysubtot ) * 100;
      else
        $gaa['ppn'] = 0;
      //$gaa['ppn_val'] = 0;
      

      //echo "TESTAH4: HERE: gaa['ppn']={$gaa['ppn']}<br>\n";
      // data-data po
      $sql = "
       select a.*, a.kode_spbgb AS pocode,b.coid,
         TO_CHAR(tgl_spbgb, 'DD-MM-YYYY') as tdate,
         TO_CHAR(NOW(), 'DD-MM-YYYY') as duedate , term,
         b.nama_supp AS supplier
       from spb_gudang_besar a, mst_supplier b where TRIM( a.kode_supp)=TRIM(b.kode_supp) AND a.kode_spbgb='{$tid_po}'";
      $rspo = $base->dbQuery($sql);
              
      $po['poid'] = $rspo->fields['po_id'];
      $po['pocode'] = $rspo->fields['pocode'];
      $po['podetail'] = $rspo->EOF ? "" :
       "<a href='#' onClick='NewWindow(\"?mod=pharmacy_depot_pengadaan&cmd=edit_pengadaan&po_id=".$po['poid']."&".MYSID."\",\"detail_po\", 800, 600, \"auto\"); return false;'>detail PO</a>";
       //"<a href='#' onClick='NewWindow(\"?mod=finance_ap_noheader&cmd=detail_po&tid_po=".$tid_po."&".MYSID."\"); return false;'>detail PO</a>";
      $po['podate'] = $rspo->fields['tdate'];
      $po['ppn'] = $rspo->fields['ppn'];
      $po['pph'] = $rspo->fields['pph'];
      $po['biaya_transport_po'] = $rspo->fields['biaya_transport'];
      $po['discount'] = intval($rspo->fields['total_discount']);
      $po['term_payment'] = $rspo->fields['term_payment'];
      $po['final_amount'] = $this->format_money($base,$rspo->fields['totalall'],false,2);
      $po['coid'] = $rspo->fields['coid'];

      $po['gcid'] = intval($rspo->fields['gcid']);
      $po['curr_rate'] = $rspo->fields['curr_rate'];
      $po['supplier'] = $rspo->fields['supplier'];
      $po['SUPP'] = $po['supplier'];
      $po['ppn_persen'] = ($rspo->fields['totalall'] != 0) ? ($rspo->fields['ppn'] / ($rspo->fields['totalall'] - $rspo->fields['ppn']))*100 : 0;
      
      //print_r($po);

    }
    else //new
    {
      $tid_po = $pocode;
      // data-data po
      $sql = "
       select a.*, a.kode_spbgb AS pocode,b.coid,
         TO_CHAR(tgl_spbgb, 'DD-MM-YYYY') as tdate,
         TO_CHAR(NOW(), 'DD-MM-YYYY') as duedate , a.term,
         b.nama_supp AS supplier,
         aa.isocode, aa.description as gcdesc, (select ppn from spb_gudang_besar_d x where a.po_id=x.po_id limit 1) as ppn
       from spb_gudang_besar a LEFT JOIN gl_currency aa ON (a.gcid=aa.gcid)
        , mst_supplier b
       where a.kode_supp=b.kode_supp AND a.kode_spbgb='{$tid_po}'";
      $rspo = $base->dbQuery($sql);
              
      $po['poid'] = $rspo->fields['po_id'];
      $po['pocode'] = $rspo->fields['pocode'];
      $po['podetail'] = $rspo->EOF ? "" :
       "<a href='#' onClick='NewWindow(\"?mod=pharmacy_depot_pengadaan&cmd=edit_pengadaan&po_id=".$po['poid']."&".MYSID."\",\"detail_po\", 800, 600, \"auto\"); return false;'>detail PO</a>";
       //"<a href='#' onClick='NewWindow(\"?mod=finance_ap_noheader&cmd=detail_po&tid_po=".$tid_po."&".MYSID."\"); return false;'>detail PO</a>";
      $po['podate'] = $rspo->fields['tdate'];
      $po['ppn'] = $rspo->fields['ppn'];
      $po['pph'] = $rspo->fields['pph'];
      $po['biaya_transport_po'] = $rspo->fields['biaya_transport'];
      $po['discount'] = ($rspo->fields['total_discount']);
      $po['term_payment'] = $rspo->fields['term_payment'];
      $po['final_amount'] = $this->format_money($base,$rspo->fields['totalall'],false,2);
      $po['coid'] = $rspo->fields['coid'];

      $po['gcid'] = intval($rspo->fields['gcid']);
      $po['curr_rate'] = $rspo->fields['curr_rate'];
      $po['supplier'] = $rspo->fields['supplier'];
      $po['SUPP'] = $po['supplier'];
      //$po['ppn_persen'] = ($rspo->fields['totalall'] != 0) ? ($rspo->fields['ppn'] / ($rspo->fields['totalall'] - $rspo->fields['ppn']))*100 : 0;
      $po['ppn_persen'] = $rspo->fields['ppn'];
      $reado = 'disabled';
      //data penerimaan thd PO
      /*
      $sql = "select a.reff_name,a.glstatus,a.gcode
        ,format_id_date(a.trans_date) AS mydate,a.other_code
        ,format_id_date(a.reff_date) AS reff_date,a.recurring_note
        ,a.other_text,a.other_value,a.other_data,a.total
        ,format_id_date(a.other_date) AS other_date,a.gcid,a.curr_rate
        ,b.*
        FROM gl_trans a LEFT JOIN gl_transdetail b
        ON (
            b.gltid={$gaaid} AND b.gttid=6 AND a.gltid={$gaaid} AND a.gltid=b.gltid
           )
        WHERE a.gltid={$gaaid}";
      $rs = $base->dbquery($sql);
      */
      
      $rs = $base->dbquery("select 1 where 1=2");
      $gaa['mystatus'] = 2;
      $orig_mystatus = $gaa['mystatus'];
      $mystatus = $gaa['mystatus'];
	
      if ($mystatus >= 3) $readapp = 'disabled';
     
      //Begin : Add by cx 14-10-2010
      $sqldue = "(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value) UNION ALL
                 (SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))";
      $rsdue = $base->dbquery($sqldue);
      
      //Linking the term of payment with due date
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $rspo->fields['term'], false, false,0,"id='due_day' onchange='cekDueDate();' $readapp");
      
      $cek_due_date = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_value='".$rspo->fields['term']."'");
      
      if($cek_due_date=='')
          $gaa['HIDE'] = '';
      else
          $gaa['HIDE'] = 'display:none;';
       //end : Script 
       
      /* Closed by cx 14-10-2010
   	  //pau: due day
      $gaa['mydate'] = date('d-m-Y');
      $gaa['due_day'] = date('d-m-Y');
      $real_due_day = $base->dbGetOne("SELECT DATE('{$gaa['due_day']}')-DATE('{$gaa['mydate']}')");
      $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true, false,0," $readapp");
      $gaa['due_day'] .= ' TGL: '.$dpd->dbtstamp2europedate($rs->fields['reff_date']);
      */ 
      $gaa['mydate'] = date('d-m-Y');
      $gaa['mynote'] = $rs->fields['recurring_note'];
      $gaa['ref_text'] = $rs->fields['other_code'];
      $gaa['discount'] = 0;
      $gaa['discount_total'] = $rs->fields['other_data'];
      $gaa['biaya_transport'] = $rs->fields['total'];
      $gaa['odp'] = 0;
      $gaa['ppn'] = ($rs->fields['other_value'] == '') ? $po['ppn_persen'] : 0;
      $gaa['ppn_val'] = $rs->fields['other_value'];
      $gaa['gcrid'] = $rspo->fields['curr_rate'];
      $gaa['gcid'] = $rspo->fields['isocode'] . ' ('. $rspo->fields['gcdesc'].')';
      $gaa['curr'] = $rspo->fields['isocode'];
      $gaa['faktur_pajak'] = $rs->fields['other_text'];
      $gaa['faktur_date'] = $rs->fields['other_date'];
      //$gaa[''] = $rs->fields[''];
      $mysubtot = 0;
      $gaa['discount_total'] = $rs->fields['credit'] - $rs->fields['debet'];
      $gaa['ppn_val'] = $rs->fields['debet'] - $rs->fields['credit'];
      $gaa['biaya_transport'] = $rs->fields['debet'] - $rs->fields['credit'];
      $gaa['odp'] = $rs->fields['credit'] - $rs->fields['debet'];
      //$gaa['ppn'] = ($gaa['ppn_val'] / $mysubtot ) * 100;
      $gaa['dp'] = $this->get_var('dpamount',0);
      

    }

    //bila ada log, tampilkan ...
	  // approval log
	  $sql  = "
			SELECT TO_CHAR(al.aldate, 'yyyy-mm-dd') AS aldate,
			al.alnote, al.alstatus, p.name_real
			FROM approval_log al, person p
			WHERE al.alby=p.pid AND al.altype=18 AND ref_id={$gaaid}";
	  $rs   = $base->dbQuery($sql);


  	$status = "<img src='images/mark".$gaa['mystatus'].".gif' width='16' height='16' align='left'>&nbsp;&nbsp;";
	  if ($gaa['mystatus']==2)
	  {
		  $status =$status."Not Processed";
      if ($rs->EOF)
      {
  		  $tpl->defineDynamicBlock('approval');
        $tpl->Assign('approval','');
      }
      else
      {
        $tpl->defineDynamicBlock(array('approval_form'));
        $tpl->Assign('approval_form','');
      }
      if ($gaa['gaaid']==0)
      {
        //$tpl->defineDynamicBlock('showhide_batal');
        //$tpl->Assign('showhide_batal','');
      }
  	}
	  else if ($gaa['mystatus']==1)
	  {
		  $status =$status."Rejected";
  		$tpl->defineDynamicBlock('approval_form');
	  	$tpl->Assign('approval_form','');
      if ($gaa['mytype'] == 4)
      {
		    $tpl->defineDynamicBlock('showhide_save');
        $tpl->Assign('showhide_save','');
        $tpl->defineDynamicBlock('showhide_batal');
        $tpl->Assign('showhide_batal','');
        $readapp = 'readonly';
      }
  	}
	  else if ($gaa['mystatus']==3)
  	{
	  	$status =$status."Tobe Approved by Manajer";
		  $tpl->defineDynamicBlock('showhide_save');
  		$tpl->Assign('showhide_save','');
	  	$readapp = 'readonly';
	  }
	  else if ($gaa['mystatus']==4)
	  {
		  $status =$status."Tobe Approved by VP/PresDir";
		  $tpl->defineDynamicBlock('approval_form');
		  $tpl->Assign('approval_form','');
		  $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      //$tpl->defineDynamicBlock('showhide_batal');
      //$tpl->Assign('showhide_batal','');

		  $readapp = 'readonly';
    }
	  else
	  {
		  $status =$status."Tobe Approved by VP/PresDir";
		  $tpl->defineDynamicBlock('approval');
		  $tpl->Assign('approval','');
		  $tpl->defineDynamicBlock('showhide_batal');
      $tpl->Assign('showhide_batal','');

    }

    $tpl->defineDynamicBlock('log');

  	if ($rs->EOF) 
    {
      $tpl->Assign('log','');
    }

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
	  }



    //assigned SJ / Order received, gaaid di filter di coding
		//$sql = "SELECT coaid FROM gl_coa WHERE default_account='T_LIABILITY_ACCT' AND allow_post='t'";
		//$coaid_pph23 = $base->dbGetOne($sql);
    
    $coaid_pph23 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pph23'");
    $coaid_pph21 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pph21'");    
		$coaid_pasal4 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pasal4'");	
    		
    $sql = "SELECT aa.*,aaa.nama_brg,bb.*, cc.pph, cc.coaid as coaid_pph, bbb.is_service FROM
      (
       --penerimaan barang
      select gltdid AS tid_tpo,other_code AS no_faktur,reff_code AS tpocode
      ,vol as vol0, debet as debet0, kode_brg as kode_brg0, kode_satuan as kode_satuan0
      ,b.curr_rate AS curr_rate0
      FROM gl_transdetail b
            where b.other_reff_code='{$po['pocode']}' AND b.gttid=5 AND kode_gk IS NOT NULL 
            AND vol IS NOT NULL AND kode_satuan IS NOT NULL AND kode_brg IS NOT NULL
            AND b.reff_date IS NOT NULL
      ) aa 
      JOIN mst_barang aaa ON (aa.kode_brg0=aaa.kode_brg)
      JOIN mst_kel_brg bbb ON (bbb.kel_brg=aaa.kel_brg)
      LEFT JOIN (SELECT *
        FROM gl_transdetail WHERE gttid=6 AND gttid_type=1 AND other_reff_code='{$po['pocode']}') bb
      ON (aa.tid_tpo=bb.other_id)
			--PPh23
			LEFT JOIN (SELECT credit as pph, reff_id, coaid
				FROM gl_transdetail WHERE gttid=6 AND gttid_type=7 AND other_reff_code='{$po['pocode']}'
					AND coaid={$coaid_pph23}) cc
			ON (cc.reff_id=bb.gltdid)
      -- WHERE bb.other_id IS NULL
      ";
    //$base->db->debug = true;
    if ($po['pocode'] == '') $sql = 'SELECT 1 where 1=2';
    $rstpo = $base->dbQuery($sql);
    $tpl->defineDynamicBlock('tpo');    

    if ($rstpo->EOF) 
    {
      $tpl->assign('tpo','');
      $tpl->assign('row','');
    }

    //cari coaid return inventory
    $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
    $coaid_retur = intval($base->dbGetOne($sql));
    //cari bila edit A/P, jumlah returnya bila ada
    $sql = "SELECT SUM(a.credit-a.debet) FROM gl_transdetail a
      WHERE coaid=$coaid_retur AND gltid=".intval($gaaid);
    $total_retur_inserted = floatval($base->dbGetOne($sql));

    //samain retur dgn penerimaan yg dipilih
    $sql = "SELECT reff_id,(credit-debet) AS jml 
      FROM gl_transdetail a WHERE a.coaid=$coaid_retur AND a.gltid=".intval($gaaid);
    $rs0 = $base->dbquery($sql);
    $arr_retur_selected = array();
    while (!$rs0->EOF)
    {
      $arr_retur_selected[$rs0->fields['reff_id']] = $rs0->fields['jml'];
      $rs0->moveNext();
    }


    $assigned = false;
    $no = 0;
    $ada = false;
    $total_retur = 0;
    $idretur = '0';

    //BEGIN LUKI: HACK SEMENTARA: check aja semua penerimaan bila ini show pertama
    if (count($tid_tpo) == 0)
    {
      //$gaa['due_day'] = 30;
      //$this->Q['due_day'] = 30;
      while (!$rstpo->EOF)
      {

        if ($mystatus >= 3)
        {
          if ($rstpo->fields['gltid'] != $gaaid)
          {
            $rstpo->moveNext();
            continue;
          }
          else
          {
            $vis = 'disabled';
          }
        }
        elseif (($rstpo->fields['gltid'] != '') && ($rstpo->fields['gltid'] != $gaaid)) 
        {
            //jgn tampilkan sj yg di assign ke A/P lain
            $vis0 = 'style=\'display:none\' disabled';
            $vis = 'style=\'display:none\' disabled';
        }
        else
        {
          $tid_tpo[$rstpo->fields['tid_tpo']] = $rstpo->fields['tid_tpo'];
        }

        $rstpo->moveNext();
      }
      $rstpo->moveFirst();
    }
    //END LUKI: HACK SEMENTARA: check aja semua penerimaan bila ini show pertama


    //disini ngisi checkbox order received yg sdh diterima ...
    while(!$rstpo->EOF)
    {
      $vis = $vis0 = '';
      if ($mystatus >= 3)
      {
        if ($rstpo->fields['gltid'] != $gaaid)
        {
          $rstpo->moveNext();
          continue;
        }
        else
        {
          $vis = 'disabled';
        }
      }
      elseif (($rstpo->fields['gltid'] != '') && ($rstpo->fields['gltid'] != $gaaid)) 
      {
          //jgn tampilkan sj yg di assign ke A/P lain
          $vis0 = 'style=\'display:none\' disabled';
          $vis = 'style=\'display:none\' disabled';
      }
			
			
      //hack ... hack ... hack ...
      if ($rstpo->fields['curr_rate'] > 1)
      {
        $rstpo->fields['debet'] = $rstpo->fields['debet'] / $rstpo->fields['curr_rate'];
        $rstpo->fields['other_subtotal'] = $rstpo->fields['other_subtotal'] / $rstpo->fields['curr_rate'];

      }
      if ($gaa['gcrid'] > 1)
      {
        $rstpo->fields['debet0'] = $rstpo->fields['debet0'] / $gaa['gcrid'];
      }

      if (isset($tid_tpo[$rstpo->fields['tid_tpo']]))  $assigned = true;
      //myprint_r($tid_tpo);

      $ada = true;
      //isi list sj
      $tpl->assignDynamic('tpo', array(
        'tid_tpo' => $rstpo->fields['tid_tpo'],
        'checked' => isset($tid_tpo[$rstpo->fields['tid_tpo']]) ? 'checked':'',
        'tpo_code'=> $rstpo->fields['tpocode'].' , Faktur: '.$rstpo->fields['no_faktur'],//.' ('.$rstpo->fields['keterangan'].')',
        'vis'    => $vis,
        'vis0'    => $vis0,
      ));
      $tpl->parseConcatDynamic('tpo');

      //isi detail A/P ================================================
      if (isset($tid_tpo[$rstpo->fields['tid_tpo']]))
      {
        if ($rstpo->fields['kode_brg'] == '')
        {
          //timpah sama data dari DB
          $rstpo->fields['vol'] = $rstpo->fields['vol0'];
          $rstpo->fields['kode_brg'] = $rstpo->fields['kode_brg0'];
          $rstpo->fields['debet'] = $rstpo->fields['debet0'];
          $rstpo->fields['kode_satuan'] = $rstpo->fields['kode_satuan0'];
          $rstpo->fields['other_subtotal'] = $rstpo->fields['debet0'];
          //$rstpo->fields[''] = $rstpo->fields[''];
        }

        //============CHECK ADA RETUR NGGA?
      /*
        $sql = "SELECT SUM(CASE WHEN gcid=1 THEN debet-credit ELSE debet_curr-credit_curr END) AS jml FROM gl_transdetail WHERE kode_brg='{$rstpo->fields['kode_brg']}' AND reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$po['coid']}
          AND reff_id='{$tid_tpo[$rstpo->fields['tid_tpo']]}'";
    */

        $sql_retur = "SELECT 
          /*
          (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS dc, 
          SUM(debet_curr-credit_curr) AS dc_cur, 
          a.kode_brg,a.gcid,
          SUM(-1 * vol*c.isikecil) AS vol
          */
          SUM(CASE WHEN gcid=1 THEN debet-credit ELSE debet_curr-credit_curr END) AS jml
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$po['coid']}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
          --
          AND (CASE WHEN vol<0 THEN a.reff_id={$tid_tpo[$rstpo->fields['tid_tpo']]} ELSE true END)
          AND gltid <> ".intval($gaaid)."
          --
          /*
          GROUP BY (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END),a.gcid
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        */
        HAVING SUM(debet-credit) > 0
          ";


        //echo "$sql";
        $jmlretur = $base->dbGetOne($sql_retur);
        //echo "TEEST8: $sql_retur $jmlretur <br>\n";

        //============CHECK BILA EDIT A/P: ada retur ga?
        $total_retur += $jmlretur;
        if ($jmlretur > 0) $idretur .= ',' . $tid_tpo[$rstpo->fields['tid_tpo']];

        //myprint_r($rstpo->fields);
        if (floatval($rstpo->fields['vol'])==0)
        {
          //echo "NOL<br>";
        }
        else
        {
          //echo "GA NOL<br>";
        }
				
				$pph_persen = (($rstpo->fields['pph'] / $rstpo->fields['vol0']) / ($rstpo->fields['other_subtotal']/$rstpo->fields['vol'])) * 100;
        if($pph_persen == '' && $gaa['mystatus'] < 3 && $rstpo->fields['is_service'] == 't')
          $pph_persen = 2;
          
				$rstpo->fields['other_subtotal'] -= $rstpo->fields['pph'];
        
        $rs_tax = $base->dbQuery("SELECT CASE WHEN a.setup_name='coa_pph21' THEN 'PPh 21'
                    		WHEN a.setup_name='coa_pph23' THEN 'PPh 23'
                            WHEN a.setup_name='coa_pasal4' THEN 'Pajak Pasal 4' END, a.setup_value
                    FROM global_setup a WHERE a.setup_group='accounting' AND a.setup_name IN ('coa_pph21', 'coa_pph23', 'coa_pasal4')");
        
        switch($rstpo->fields['coaid_pph'])
        {
          case $coaid_pph21 : $tax_type = 'PPh 21'; break;
          case $coaid_pph23 : $tax_type = 'PPh 23'; break;
          case $coaid_pasal4 : $tax_type = 'Pajak Pasal 4'; break;
          default: $tax_type = '';
        }
        
        $coaid_pph_val = $rstpo->fields['coaid_pph'];
        $dis_pph = ($rstpo->fields['is_service'] != 't') ? 'disabled' : '';
        $tpl->assignDynamic('row', array(
          'no'  => ++$no,
          'icode'  => $rstpo->fields['kode_brg'],
          'iname'    => $rstpo->fields['nama_brg'],
          'pcs_count'   => $rstpo->fields['vol'],
          'satuan'  => $rstpo->fields['kode_satuan'],
          // *** After  modified by UQ add currency              
          'price_m2'    => ($gaa['mystatus'] < 3) ? 
            '
            <input type="hidden" name="vols['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['vol'].'">
            <input type="hidden" name="kode_brgs['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['kode_brg'].'">
            <input type="hidden" name="kode_satuans['.$rstpo->fields['tid_tpo'].']" value="'.$rstpo->fields['kode_satuan'].'">
            <input type="hidden" name="original_prices['.$rstpo->fields['tid_tpo'].']" value="'.((floatval($rstpo->fields['vol0'])==0) ? 0 : ($rstpo->fields['debet0']/$rstpo->fields['vol0'])) .'">
            <input type="text" id="idpricem2" class="classpricem2_'.$rstpo->fields['tid_tpo'].'" name="price_m2['.$rstpo->fields['tid_tpo'].']" value="'.
              ((floatval($rstpo->fields['vol'])==0) ? 0 : (($rstpo->fields['other_subtotal']+$rstpo->fields['pph23'])/$rstpo->fields['vol'])) .
              '" onkeyup="entryFormatMoneyFloat(this)" onblur="onchangeprice_m2(this,'.
              ((floatval($rstpo->fields['vol0'])== 0) ? 0 : ($rstpo->fields['debet0']/$rstpo->fields['vol0'])).')" style="text-align:right">' : 
              ((floatval($rstpo->fields['vol'])==0) ?  0 : (($rstpo->fields['other_subtotal']+$rstpo->fields['pph23'])/$rstpo->fields['vol']))  ,

          'orig_price_m2'  => ((floatval($rstpo->fields['vol0'])== 0) ? 0 : ($rstpo->fields['debet0']/$rstpo->fields['vol0'])),
					'pph23_persen'	=> ($gaa['mystatus'] < 3) ? '<input type="text" name="pph23_persen['.$rstpo->fields['tid_tpo'].']" id="pph23_id" title="'.$rstpo->fields['tid_tpo'].'" value="'.floatval($pph_persen).'" onkeyup="entryFormatMoneyFloat(this)" onblur="onchange_pph23_persen($(this).val(),'.$rstpo->fields['tid_tpo'].' )" style="text-align:center; width:65px;" '.$dis_pph.' /> ' : floatval($pph_persen),
          'tax_type'  => ($gaa['mystatus'] < 3) ? $rs_tax->getMenu2('coaid_pph['.$rstpo->fields['tid_tpo'].']', $coaid_pph_val, false, false, 0, $dis_pph) : $tax_type,
          'sale_price'  => $rstpo->fields['other_subtotal'],
					'pph_23_total'	=> floatval($rstpo->fields['pph'] / $rstpo->fields['vol']),
					'tid_tpo'		=> $rstpo->fields['tid_tpo'],
          'disc_amount'  => $rstpo->fields['other_data'],
        ));
				
        $subtot += $rstpo->fields['other_subtotal'];
        $tpl->parseConcatDynamic('row');
        //echo "TEST6: ".floatval($rstpo->fields['vol']);
      }

      $rstpo->moveNext();
    }

    if ((!$assigned))
    {
      $tpl->Assign('row','');
    }

    if (!$ada)
    {
      $tpl->Assign('tpo','');
    }

    $intpo = implode(',',$tid_tpo);
    $intpo = trim($intpo.',0', ',');
   
      //echo "TEST0: gaa['discount_total']={$gaa['discount_total']} gaa['ppn_val']={$gaa['ppn_val']}<br>\n";
    if (intval($gaa['mystatus']) < 3)
    {
      //$gaa['mystatus'] = $this->get_var('mystatus',$gaa['mystatus']);
      $gaa['mydate'] = $this->get_var('mydate',$gaa['mydate']);
      
      /* Closed by cx 14-10-2010
		  //pau: due day
      if ($this->get_var('due_day') != '')
      {
        $gaa['due_day'] = $this->get_var('due_day');
        $sqldue = "SELECT setup_desc,setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999')";
        $rsdue = $base->dbquery($sqldue);
        $real_due_day = $gaa['due_day'];
        $gaa['due_day'] = $rsdue->getMenu2('due_day', $real_due_day, true, false,0," ");
        $gaa['due_day'] .= ' TGL: '.$gaa['duedate'];
      }
       */ 
      
      $gaa['mynote'] = $this->get_var('mynote',$gaa['mynote']);
      $gaa['ref_text'] = $this->get_var('ref_text',$gaa['ref_text']);

      //supplier's invoice
      $sql  = "SELECT ref_text ||' ('||to_char(mydate,'dd-mm-yyyy')||') : '||format_money(myamount), ref_text FROM gl_ap_ar WHERE coid=".
        ($po['coid']=='' ? 0 : $po['coid'])." AND (mystatus=1 OR ref_text='{$gaa['ref_text']}') AND mytype=2";
      //$this->myprint_r($sql);
      $myrs = $base->dbQuery($sql);
      $gaa['ref_text'] = $myrs->getMenu2('ref_text',$gaa['ref_text'],true,0,true,'id="ref_text" class="textbox"');


      //echo "TEST5:here <br>\n";


      $gaa['discount'] = $this->get_var('discount',$gaa['discount']);
      $gaa['discount_total'] = $this->get_var('discount_total',$gaa['discount_total']);
      if ((floatval($gaa['discount']) != 0) && $gaa['discount_total']=='')
      {
        $gaa['discount_total'] = $subtot * $gaa['discount'] / 100;
        $gaa['discount'] = '';
      }
      $gaa['biaya_transport'] = $this->get_var('biaya_transport',$gaa['biaya_transport']);
      $gaa['odp'] = $this->get_var('odpamount',$gaa['odp']);
      $gaa['ppn'] = $this->get_var('ppn',$gaa['ppn']);
      $gaa['ppn_val'] = $this->get_var('ppn_val',$gaa['ppn_val']);
      $gaa['gcrid'] = $this->get_var('gcrid',$gaa['gcrid']);
      $gaa['gcid'] = $this->get_var('gcid',$gaa['gcid']);
      $gaa['faktur_pajak'] = $this->get_var('faktur_pajak',$gaa['faktur_pajak']);
      $gaa['faktur_date'] = $this->get_var('faktur_date',$gaa['faktur_date']);
    }
//echo $gaa['ppn'];
      //echo "TESTAH9: gaa={$gaa['dp']} gcrid=$gcrid $this->get_var('dpamount')".$this->get_var('dpamount')."<br>\n";
    //outstanding D/P
    $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
    $coaid_dp = $base->dbGetOne($sql);

		$sql = "SELECT SUM(a.debet-a.credit) AS dc FROM gl_transdetail a 
      WHERE a.is_posted='t' AND a.coaid={$coaid_dp} AND a.other_reff_code='{$po['pocode']}'
      AND a.coid=".intval($po['coid']) . " AND gltid<>".intval($gaaid);
			
    if ($gaa['gcrid'] == 0) $gaa['gcrid']= 1;
    $gaa['oodp'] = floatval($base->dbGetOne($sql))/$gaa['gcrid'];

    //po dulu, baru A/P
    $tpl->assign($po);
    $tpl->assign($gaa);

    //echo "TEST1: gaa['discount_total']={$gaa['discount_total']} total_retur_inserted=$total_retur_inserted total_retur=$total_retur <br>";

    if ($total_retur_inserted != 0)
    {
      $checked_retur = 'checked';
      if ($this->get_var('do_retur') == '')
      {
        //$total_retur = $total_retur_inserted;
      }
    }

    //check kalau ap yg ada, ngga check retur
    if ((intval($gaaid) != 0) && ($total_retur_inserted == 0) && ($this->get_var('do_retur')==''))
    {
      //$total_retur = $total_retur_inserted;
      $checked_retur = '';
    }

    //new ap baru di load
    if ((intval($total_retur) == 0) && (intval($gaaid) == 0))
    {
      $total_retur_inserted = 0;
    }


    if (($this->get_var('do_retur')!='') && ($total_retur<>0))
    {
      $total_retur_inserted = $this->get_var('do_retur');
      $checked_retur = 'checked';
    }

    //echo "TEST2: gaa['discount_total']={$gaa['discount_total']} total_retur_inserted=$total_retur_inserted total_retur=$total_retur <br>";

    //memperbaharui nilai PPN bila di edit
    if ($gaa['ppn'] <> 0)
    {
      $gaa['ppn_val'] = ($subtot - $gaa['discount_total'] - $gaa['odp'] - $total_retur_inserted) * $gaa['ppn']/100;
    }
    //timpah
    if (floatval($this->get_var('ppn_amount')) <> 0)
    {
      $gaa['ppn_val'] = floatval($this->get_var('ppn_amount'));
    }


    //===== NGITUNG
    $tot = $subtot - $gaa['discount_total'] - $gaa['odp'] + $gaa['ppn_val'] + $gaa['biaya_transport'] + $gaa['dp'] - $total_retur_inserted;


    if(intval($gaaid) != 0)
    {		
      $gl = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$gaaid.'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$gcode.'</a> A/P#'.$apcode;
      $tpl->assign('VGL', $gl);

    } 
    else 
    {
      $tpl->assign('VGL', '');
    }
	
    $tpl->Assign(array(
      'status'  => $status,
      'gaaid' => $gaaid,
      'READO' => $reado,
      'SID' => MYSID,
      'readapp' => $readapp,
      'SUBTOT_mon' => $this->format_money($base,$subtot,false,2),
      'myamount' => floatval($subtot),
      'sum_disc_amount' => $this->format_money($base,$gaa['discount_total'],false,2),
      'ppn_val_mon' => $this->format_money($base,$gaa['ppn_val'],false,2),
      'PPN' => floatval($gaa['ppn_val']),
      'ppn_val' => $this->format_money($base,$gaa['ppn_val'],false,2),
      //'ppn' => floatval($gaa['ppn']),
      'biaya_lain' => $this->format_money($base,$gaa['biaya_transport'],false,2),
      'oodpval' => $this->format_money($base,floatval($gaa['oodp']),false,2),
      'dp' => floatval($gaa['dp']),
      'oodp' => $gaa['oodp'], 
      'TOT' => $this->format_money($base,$tot,false,2),
      'pph_val'  => floatval($pphval),
      'pph_val_mon'  => $this->format_money($base,$pphval,false,2),
      'retur' => "<a id='myretur'>".$this->format_money($base,$total_retur_inserted,false,2) . "</a>",
      'detail_retur' => ($total_retur > 0) ? "<a onCLick=\"NewWindow(this.href,'popup_jurnal',900,600,'yes');return false;\" href=\"?mod=finance_ap_noheader&cmd=detail_return&id=$idretur&coid={$po['coid']}&coaid=$coaid_retur&gaaid=$gaaid\" target='_new' title=\"View Detail Return Item\">[detail]</a>":"",
      'cbretur' => ($total_retur > 0) ? "<input type=checkbox name='do_retur' value='$total_retur' {$checked_retur} onchange=\"MWJ_findObj('myretur').innerHTML=''; if (this.checked) MWJ_findObj('myretur').innerHTML=this.value;\" $readapp>" : (($total_retur_inserted<>0) ? "<input type='hidden' name='do_retur' value='$total_retur_inserted'>" : ""),
    ));
    
    $this->tpl = $tpl;
   
  }/*}}}*/
  
  
  function sub_input_ap_consignee ($base)/*{{{*/
  {
    #$base->db->debug = true;
    $tpl = $base->_get_tpl('finance_input_ap_consignee.html');
    $tpl->defineDynamicBlock(array('row','approval_form','log'));
    
    $act    = $this->get_var('act');
    $gltid  = $this->get_var('id');
    $status = $this->get_var('status');
    $kode_po= $this->get_var('kode_po');
    
    if(($act=='2') && ($status!='2'))
    {
        $tpl->assign(array(
              'HIDE'  => "style='display:none;'",
              'HIDE2' => "display:none;",
              'READ'  => "readonly='readonly'",
              'OFF'   => "disabled='disabled'"
        ));
    }
    else
    {
        $tpl->assign(array(
              'HIDE'          => "",
              'HIDE2'         => "",
              'READ'          => "",
              'OFF'           => "",
              'approval_form' => "",
              'log'           => "",  
        ));
    }
 
    $tpl->assign(array(
          'Tanggal AP'    => $base->getLang('Tanggal AP'),  
          'VTGL_AP'       => date('d-m-Y'),
          'VTGL_AP2'      => "",
          'VGLTID'        => $gltid,
          'VCOID'         => "",
          'VTGL_DUE'      => "",
          'VGCID'         => "",
          'VCURR_RATE'    => "",
          'VCURR'         => "",
          'VKODE_PO'      => "",
          'VTGL_PO'       => "",
          'VFAKTUR_PAJAK' => "",
          'VTERM'         => "",
          'VTGL_FAKTUR'   => "",
          'VNAMA_SUPP'    => "",
          'VDUE_DATE'     => "",
          'VPO_AMOUNT'    => "",
          'VSUPP_INVOICE' => "",
          'VCURR_PO'      => "",
          'VCURR_RATE'    => "",
          'DUE7'          => "",
          'DUE14'         => "",
          'DUE21'         => "",
          'DUE30'         => "",
          'DUE45'         => "",
          'DUE60'         => "",
          'VKET_PO'       => "",
          'VKET_AP'       => "",
          'VPPN_RP'       => "",
          'VPPN_PERSEN'   => "",
          'VOTHER_COST'   => "",
          'VGRAND_TOTAL'  => "",
          'HIDE3'         => ($act=='2')?"display:none;":"",
          'HIDE5'         => "style='display:none;'",
          'VCMD'          => ($act=='2')?"act_update_ap_consignee":"input_ap_consignee_act",
          'VACT'          => $act,
          'VSTATUS'       => $status,
          'SID'           => MYSID
    ));
    
    if($act=='2')
    {
        $sql = "SELECT a.*,c.tgl_spbgb AS tgl_po, c.term, e.nama_supp
        ,c.totalall As total_po, f.isocode, f.fmtcode, c.keterangan AS ket_po
        , d.nama_brg, g.harga_satuan, g.banyak, ap.vol_telah_ap
        FROM
        (
        SELECT a.reff_name AS kode_po, a.coid,a.gltid,
                       a.trans_date AS tgl_ap, a.other_text AS faktur_pajak, a.other_date AS tgl_faktur,
                       a.reff_date AS tgl_due, b.other_code AS supplier_invoice, a.gcid, a.curr_rate, a.recurring_note AS ket_ap,
                       b.coaid, b.kode_brg,b.kode_satuan, b.vol, b.debet AS amount, b.gltdid
                      ,b.reff_code,a.gttid
                FROM gl_trans a
                JOIN gl_transdetail b ON(a.gltid=b.gltid AND b.gttid_type=1 AND 
                                 b.kode_brg NOTNULL AND 
                                               b.kode_satuan NOTNULL AND
                                               b.vol NOTNULL)
                WHERE a.gttid=6 AND a.other_id=2 AND a.gltid={$gltid}
        ) a                
        INNER JOIN spb_gudang_besar c ON(a.kode_po=c.kode_spbgb)
        INNER JOIN mst_barang d ON(a.kode_brg=d.kode_brg)
        INNER JOIN mst_supplier e ON(a.coid=e.coid)
        INNER JOIN gl_currency f ON(a.gcid=f.gcid)
        INNER JOIN spb_gudang_besar_d g ON (c.po_id = g.po_id AND g.kode_brg=a.kode_brg)
        INNER JOIN (SELECT kode_brg, SUM(vol) AS vol_telah_ap 
        			FROM gl_transdetail 
                    WHERE gttid=6 AND other_reff_code='$kode_po' GROUP BY kode_brg) ap ON(ap.kode_brg=a.kode_brg)";

        $rs = $base->dbQuery($sql);
				//var_dump($rs->fields['harga_satuan']);
        $hari1    = strtotime($rs->fields['tgl_ap']);
        $hari2    = strtotime($rs->fields['tgl_due']);
        $jum_hari = abs(($hari2 - $hari1) / 86400);
        
        $sql  ="SELECT TO_CHAR(al.aldate, 'yyyy-mm-dd') AS aldate,al.alnote, al.alstatus, p.name_real
    			FROM approval_log al, person p
    			WHERE al.alby=p.pid AND al.altype=18 AND ref_id={$gltid}";
        $rs_app = $base->dbQuery($sql);
      
        if ($status!=2)
        {
            $status =$status."Not Processed";
            if ($rs_app->EOF)
            {
                $tpl->defineDynamicBlock('approval');
                $tpl->Assign('approval','');
            }
            else
            {
                $tpl->defineDynamicBlock(array('approval_form'));
                $tpl->Assign('approval_form','');
            }
        }
        
        $tpl->defineDynamicBlock('log');

      	if ($rs_app->EOF) 
        {
          $tpl->Assign('log','');
        }
    
        while(!$rs_app->EOF)
        {
            $tpl->assignDynamic('log', array(
  		        'log_date'  => $rs_app->fields['aldate'],
                'log_note'  => $rs_app->fields['alnote'],
                'log_by'    => $rs_app->fields['name_real'],
                'log_app'   => $rs_app->fields['alstatus']==1 ? 'Approved' : 'Rejected'
    	    ));
      	    $tpl->parseConcatDynamic('log');
    	    $rs_app->moveNext();
	    }
        
        $tpl->assign(array(
              'VCOID'           => $rs->fields['coid'],
              'VTGL_DUE'        => $rs->fields['tgl_due'],
              'VGCID'           => $rs->fields['gcid'],
              'VCURR_RATE'      => $rs->fields['curr_rate'],
              'VCURR'           => $rs->fields['fmtcode'],
              'VKODE_PO'        => $rs->fields['kode_po'],
              'VTGL_AP'         => date('d-m-Y',strtotime($rs->fields['tgl_ap'])),
              'VTGL_AP2'        => date('Y,m,d',strtotime($rs->fields['tgl_ap'])),
              'VTGL_PO'         => date('d-m-Y',strtotime($rs->fields['tgl_po'])),
              'VFAKTUR_PAJAK'   => $rs->fields['faktur_pajak'],
              'VTERM'           => $rs->fields['term'],
              'VTGL_FAKTUR'     => $rs->fields['tgl_faktur'],
              'VNAMA_SUPP'      => $rs->fields['nama_supp'],
              'VDUE_DATE'       => date('d F Y',strtotime($rs->fields['tgl_due'])),
              'VPO_AMOUNT'      => $rs->fields['total_po'],
              'VSUPP_INVOICE'   => $rs->fields['supplier_invoice'],
              'VCURR_PO'        => $rs->fields['isocode']." (".$rs->fields['fmtcode'].")",
              'VCURR_RATE'      => $rs->fields['curr_rate'],
              'VKET_PO'         => $rs->fields['ket_po'],
              'VKET_AP'         => $rs->fields['ket_ap'],
              'DUE7'            => ($jum_hari==7)?"selected='selected'":"",
              'DUE14'           => ($jum_hari==14)?"selected='selected'":"",
              'DUE21'           => ($jum_hari==21)?"selected='selected'":"",
              'DUE30'           => ($jum_hari==30)?"selected='selected'":"",
              'DUE45'           => ($jum_hari==45)?"selected='selected'":"",
              'DUE60'           => ($jum_hari==60)?"selected='selected'":"",
        ));
        
        $subtotal = 0;
        while(!$rs->EOF)
        {
            $tpl->assignDynamic('row',array(
                  'vgltdid'      => $rs->fields['gltdid'],  
                  'vcoaid'       => $rs->fields['coaid'],
                  'vkode_brg'    => $rs->fields['kode_brg'],
                  'vnama_brg'    => $rs->fields['nama_brg'],
                  'vkode_satuan' => $rs->fields['kode_satuan'],
                  'vjumlah'      => $rs->fields['vol'],
                  'vamount'      => $rs->fields['amount'],
                  'vharga_satuan'=> $rs->fields['harga_satuan'],
                  'vjumpo'       => $rs->fields['banyak'],
                  'vjum_telah_ap'=> $rs->fields['vol_telah_ap'],
            ));
            
            $subtotal = $subtotal + $rs->fields['amount'];
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        
        $rs->moveFirst();
        $ppn_rp      = $base->dbGetOne("SELECT debet FROM gl_transdetail WHERE gltid={$gltid} AND gttid_type=3")*1;
        $other_cost  = $base->dbGetOne("SELECT debet FROM gl_transdetail WHERE gltid={$gltid} AND gttid_type=4")*1;
        $grand_total = $subtotal+$ppn_rp+$other_cost;
        $ppn_persen  = ($ppn_rp/$subtotal)*100;
        
        $tpl->assign(array(
              'VPPN_RP'      => $ppn_rp,
              'VPPN_PERSEN'  => $ppn_persen,
              'VOTHER_COST'  => $other_cost,
              'VGRAND_TOTAL' => $grand_total,
              'VGLTDID_PPN'  => $base->dbGetOne("SELECT gltdid FROM gl_transdetail WHERE gltid={$gltid} AND gttid_type=3"),
              'VGLTDID_OTHER'=> $base->dbGetOne("SELECT gltdid FROM gl_transdetail WHERE gltid={$gltid} AND gttid_type=4"),
              'VGLTDID_TOTAL'=> $base->dbGetOne("SELECT gltdid FROM gl_transdetail WHERE gltid={$gltid} AND gttid_type=6")
        ));
        
        /*
        $sql_hapus_lola = "SELECT a.gltid,b.gltid AS gltid_payment
                      FROM gl_transdetail a 
                      INNER JOIN gl_transdetail b ON (a.reff_code=b.other_code AND a.coid=b.coid AND b.coaid=a.coaid AND a.gttid<>b.gttid)
                      WHERE a.gltid={$gltid}
                      LIMIT 1";
        */
        $sql_hapus = "SELECT b.gltid AS gltid_payment
                      FROM gl_transdetail b
                      WHERE b.other_code='{$rs->fields['reff_code']}' AND b.coid={$rs->fields['coid']} AND b.coaid={$rs->fields['coaid']} AND b.gttid<>{$rs->fields['gttid']}
                      LIMIT 1";

        $rs_hapus = $base->dbquery($sql_hapus);
        
        if(!$rs_hapus->EOF)
            $tpl->assign('HIDE5',"style='display:none;'");
        else
            $tpl->assign('HIDE5',"");
    }
    else
    {
        $tpl->assign('row','');
    }
    $this->tpl = $tpl;
   
  }/*}}}*/
  
  function sub_input_ap_consignee_act($base) /*{{{*/
  {
    #$base->db->debug = true;
    $base->db->beginTrans();
    $base->kcfg['soft_error'] = true;
    #$lock_sql = "SELECT * FROM global_setup WHERE  setup_group='lock' AND setup_name='inventory_related' FOR UPDATE";
    #$base->dbQuery($lock_sql);
    
    $sid=MYSID;
        
    $kode_brg       = $this->get_var('kode_brg');
    $nama_brg       = $this->get_var('nama_brg');
    $coaid          = $this->get_var('coaid');
    $kode_satuan    = $this->get_var('kode_satuan');
    $jumlah         = $this->get_var('jumlah');
    $amount         = $this->get_var('amount');
    
    $proses         = $this->get_var('proses');
    $pid            = $_SESSION['userdata']->pid;
    $kode_po        = $this->get_var('kode_po');
    $coid           = $this->get_var('coid');
    $faktur_pajak   = $this->get_var('faktur_pajak');
    $supp_invoice   = $this->get_var('supplier_invoice');
    $gcid           = $this->get_var('gcid');
    $curr_rate      = $this->get_var('curr_rate');
    $tgl_ap         = date('Y-m-d',strtotime($this->get_var('tgl_ap')));
    $tgl_faktur     = date('Y-m-d',strtotime($this->get_var('tgl_faktur')));
    $tgl_invoice    = date('Y-m-d',strtotime($this->get_var('tgl_invoice')));
    $tgl_due        = $this->get_var('tgl_due');
    $ket_ap         = 'A/P Purchasing Consignee ['.$kode_po.'] : '.$this->get_var('ket_ap');
    $note           = $this->get_var('ket_ap');
    $ppn_rp         = $this->get_var('ppn_rp',0);
    $other_cost     = ($this->get_var('other_cost')=='')?'0':$this->get_var('other_cost');
    $grand_total    = ($this->get_var('grand_total')=='')?'0':$this->get_var('grand_total');
    
    $sql="INSERT INTO gl_trans(gttid, other_id, description, modify_id, create_id, trans_date, other_date, other_code, other_text, reff_date, 
                              gcid, curr_rate, is_posted, glstatus, reff_name, coid, other_value,total, recurring_note) 
	                          VALUES 
                              (6,2,'".$ket_ap."',".$pid.",".$pid.",'".$tgl_ap."','".$tgl_faktur."','".$supp_invoice."','".$faktur_pajak."','".$tgl_due."',".$gcid.",".$curr_rate.",FALSE,".$proses.",'".$kode_po."',".$coid.",".$ppn_rp.",".$other_cost.",'".$note."')";

	$ok=$base->dbQuery($sql);
    
    $gltid =$base->dbGetOne("SELECT currval('gl_trans_gltid_seq')");
        
    foreach($kode_brg as $id => $value)
    {
        if($coaid[$id]=='')
        {
            echo"<script>alert('COA COGS AP KONSINYASI item ".$nama_brg[$id]." belum disetting !');";
            $ok = false;
        }
        
        if(!$ok) break;
        
        $sql="INSERT INTO gl_transdetail 
					(gltid,gttid ,coaid ,vol ,kode_satuan ,debet ,debet_curr, curr_rate, gcid, detailnote ,modify_id,create_id ,trans_date ,kode_brg ,
					coid ,gttid_type ,other_date ,other_code ,other_text, other_reff_code) 
					VALUES 
					(".$gltid.",6,".$coaid[$id].",".$jumlah[$id].",'".$kode_satuan[$id]."',".$amount[$id].",".$amount[$id].",".$curr_rate.",".$gcid.",
                    'A/P Purchasing Consignee PO#".$kode_po." FAKTUR#".$faktur_pajak." BRG#".$kode_brg[$id]." ".$nama_brg[$id]." ".$jumlah[$id].$kode_satuan[$id]." ".$amount[$id]."',".$pid.",".$pid.",'".$tgl_ap."','".$kode_brg[$id]."',
					".$coid.",1,'".$tgl_faktur."','".$supp_invoice."','".$faktur_pajak."','".$kode_po."')";

        $ok=$base->dbQuery($sql);
    }  
    if($ppn_rp>0)
    {
        if($ok)
        {
            $coaid=$base->dbGetOne("SELECT coaid FROM gl_coa where default_account='MY_PPN_MASUK'");
            
            $sql="INSERT INTO gl_transdetail 
    					(gltid,gttid ,coaid ,debet ,debet_curr, curr_rate, detailnote ,modify_id,create_id ,trans_date ,gcid ,
    					coid ,gttid_type ,other_date ,other_code ,other_text, other_reff_code) 
    					VALUES 
    					(".$gltid.",6,".$coaid.",".$ppn_rp.",".$ppn_rp.",".$curr_rate.",
                        'A/P Purchasing Consignee PO#".$kode_po." FAKTUR#".$faktur_pajak." PPN',".$pid.",".$pid.",'".$tgl_ap."',".$gcid.",
    					".$coid.",3,'".$tgl_faktur."','".$supp_invoice."','".$faktur_pajak."','".$kode_po."')";
    
            $ok=$base->dbQuery($sql);
        }
    }
    
    if($other_cost>0)
    {
        if($ok)
        {
            $coaid=$base->dbGetOne("SELECT coaid FROM gl_coa where default_account='MY_PURCHASE_TRANS_EXP'");
            
            $sql="INSERT INTO gl_transdetail 
    					(gltid,gttid ,coaid ,debet ,debet_curr, curr_rate, detailnote ,modify_id,create_id ,trans_date ,gcid ,
    					coid ,gttid_type ,other_date ,other_code ,other_text, other_reff_code) 
    					VALUES 
    					(".$gltid.",6,".$coaid.",".$other_cost.",".$other_cost.",".$curr_rate.",
                        'A/P Purchasing Consignee PO#".$kode_po." FAKTUR#".$faktur_pajak." OTHER COST',".$pid.",".$pid.",'".$tgl_ap."',".$gcid.",
    					".$coid.",4,'".$tgl_faktur."','".$supp_invoice."','".$faktur_pajak."','".$kode_po."')";
    
            $ok=$base->dbQuery($sql);
        }
    }
    
    if($ok)
    {
        $coaid=$base->dbGetOne("SELECT coaid_ap FROM mst_supplier WHERE coid=$coid");
        
        $sql="INSERT INTO gl_transdetail 
					(gltid,gttid ,coaid ,credit ,credit_curr, curr_rate, detailnote ,modify_id,create_id ,trans_date ,gcid ,
					coid ,gttid_type ,other_date ,other_code ,other_text, reff_date, other_reff_code) 
					VALUES 
					(".$gltid.",6,".$coaid.",".$grand_total.",".$grand_total.",".$curr_rate.",
                    'A/P Purchasing Consignee PO#".$kode_po." FAKTUR#".$faktur_pajak."',".$pid.",".$pid.",'".$tgl_ap."',".$gcid.",
					".$coid.",6,'".$tgl_faktur."','".$supp_invoice."','".$faktur_pajak."','".$tgl_due."','".$kode_po."')";

        $ok=$base->dbQuery($sql);
    }
    
    if($base->db->debug)
    {
        $base->db->rollBackTrans();
        die("DEBUG ");
    }
    if($ok)
    {
   	    $base->db->commitTrans();
        //$base->db->rollBackTrans();
        echo "<script language='javascript'>
                      window.alert('Data Berhasil Disimpan...');
                      //if(window.confirm('Print Bukti Penerimaan ?'))
                        //  window.open('print.php?mod=print_penerimaan_rev&gltid=$gltid','Window1','menubar=no,,,toolbar=no');
                      location.replace('?mod=finance_ap&cmd=list_ap_consignee&$sid');                                  
              </script>";
    }
    else
    {
        $base->db->rollBackTrans();
        echo "<script language='javascript'>
                      window.alert('Data GAGAL Disimpan...');
                      location.replace('?mod=finance_ap&cmd=input_ap_consignee&$sid');  
              </script>";
    }  
        
  }/*}}}*/
  
  function sub_act_update_ap_consignee($base) /*{{{*/
  {
    $base->db->beginTrans();
    $base->kcfg['soft_error'] = true;
    $lock_sql = "SELECT * FROM global_setup WHERE  setup_group='lock' AND setup_name='inventory_related' FOR UPDATE";
    $base->dbQuery($lock_sql);
    //$base->db->debug = true;
    $sid=MYSID;
    
    $gltdid         = $this->get_var('gltdid');
    $gltdid_ppn     = $this->get_var('gltdid_ppn');
    $gltdid_other   = $this->get_var('gltdid_other');
    $gltdid_total   = $this->get_var('gltdid_total');
    $kode_detail    = implode(',',$gltdid);   
    $status         = $this->get_var('status');
    $kode_brg       = $this->get_var('kode_brg');
    $nama_brg       = $this->get_var('nama_brg');
    $coaid          = $this->get_var('coaid');
    $kode_satuan    = $this->get_var('kode_satuan');
    $jumlah         = $this->get_var('jumlah');
    $amount         = $this->get_var('amount');
    
    $gltid          = $this->get_var('gltid');
    $proses         = $this->get_var('proses');
    $pid            = $_SESSION['userdata']->pid;
    $kode_po        = $this->get_var('kode_po');
    $coid           = $this->get_var('coid');
    $faktur_pajak   = $this->get_var('faktur_pajak');
    $supp_invoice   = $this->get_var('supplier_invoice');
    $gcid           = $this->get_var('gcid');
    $curr_rate      = $this->get_var('curr_rate');
    $tgl_ap         = date('Y-m-d',strtotime($this->get_var('tgl_ap')));
    $tgl_faktur     = date('Y-m-d',strtotime($this->get_var('tgl_faktur')));
    $tgl_invoice    = date('Y-m-d',strtotime($this->get_var('tgl_invoice')));
    $tgl_due        = $this->get_var('tgl_due');
    $ket_ap         = 'A/P Purchasing Consignee ['.$kode_po.'] : '.$this->get_var('ket_ap');
    $note           = $this->get_var('ket_ap');
    $ppn_rp         = $this->get_var('ppn_rp');
    $other_cost     = ($this->get_var('other_cost')=='')?'0':$this->get_var('other_cost');
    $grand_total    = ($this->get_var('grand_total')=='')?'0':$this->get_var('grand_total');
    
    //var_dump("<pre>",$kode_detail,$gltdid_ppn,$gltdid_other,$gltdid_total,$status,"</pre>");
    $sql="UPDATE gl_trans 
          SET description='".$ket_ap."',
              modify_id=".$pid.",
              modify_time=now(),
              trans_date='".$tgl_ap."',
              other_date='".$tgl_faktur."',
              other_text='".$faktur_pajak."',
              reff_date='".$tgl_due."',
              glstatus=".$proses.",
              other_value=".$ppn_rp.",
              total=".$other_cost.",
              recurring_note='".$note."'
          WHERE gltid={$gltid}";

	$ok=$base->dbQuery($sql);
    
    if($ok) 
    {
        $ok = $base->dbQuery("DELETE FROM gl_transdetail WHERE gltid={$gltid} AND gttid_type=1 AND gltdid NOT IN({$kode_detail})");
    }
            
    foreach($kode_brg as $id => $value)
    {
		if(!$ok) break;
        
        $sql="UPDATE gl_transdetail 
              SET debet=".$amount[$id].",
                  debet_curr=".$amount[$id].",
                  detailnote='A/P Purchasing Consignee PO#".$kode_po." FAKTUR#".$faktur_pajak." BRG#".$kode_brg[$id]." ".$nama_brg[$id]." ".$jumlah[$id].$kode_satuan[$id]." ".$amount[$id]."',
                  modify_id=".$pid.",
                  modify_time=now(),
                  trans_date='".$tgl_ap."',
                  other_date='".$tgl_faktur."',
                  other_code='".$supp_invoice."',
                  other_text='".$faktur_pajak."',
                  reff_date='".$tgl_due."'
              WHERE gltdid=".$gltdid[$id];    
        $ok=$base->dbQuery($sql);
    }
    
    if($ppn_rp>0)
    {
        if($ok)
        {
            if($gltdid_ppn!='')
            {
                $sql="UPDATE gl_transdetail 
                      SET debet=".$ppn_rp.",
                          debet_curr=".$ppn_rp.",
                          detailnote='A/P Purchasing Consignee PO#".$kode_po." FAKTUR#".$faktur_pajak." PPN',
                          modify_id=".$pid.",
                          modify_time=now(),
                          trans_date='".$tgl_ap."',
                          other_date='".$tgl_faktur."',
                          other_code='".$supp_invoice."',
                          other_text='".$faktur_pajak."',
                          reff_date='".$tgl_due."'
                      WHERE gltdid=".$gltdid_ppn;    
            }
            else
            {
                $coaid=$base->dbGetOne("SELECT coaid FROM gl_coa where default_account='MY_PPN_MASUK'");
            
                $sql="INSERT INTO gl_transdetail 
        					(gltid,gttid ,coaid ,debet ,debet_curr, curr_rate, detailnote ,modify_id,create_id ,trans_date ,gcid ,
        					coid ,gttid_type ,other_date ,other_code ,other_text, reff_date, other_reff_code) 
        					VALUES 
        					(".$gltid.",6,".$coaid.",".$ppn_rp.",".$ppn_rp.",".$curr_rate.",
                            'A/P Purchasing Consignee PO#".$kode_po." FAKTUR#".$faktur_pajak." PPN',".$pid.",".$pid.",'".$tgl_ap."',".$gcid.",
        					".$coid.",3,'".$tgl_faktur."','".$supp_invoice."','".$faktur_pajak."','".$tgl_due."','".$kode_po."')";
            }  
            
                        
            $ok=$base->dbQuery($sql);
        }
    }
    else if($gltdid_ppn!='')
    {
        $ok = $base->dbQuery("DELETE FROM gl_transdetail WHERE gltdid={$gltdid_ppn} ");
    }
    
    if($other_cost>0)
    {
        if($ok)
        {
            if($gltdid_other!='')
            {
                $sql="UPDATE gl_transdetail 
                      SET debet=".$other_cost.",
                          debet_curr=".$other_cost.",
                          detailnote='A/P Purchasing Consignee PO#".$kode_po." FAKTUR#".$faktur_pajak." OTHER COST',
                          modify_id=".$pid.",
                          modify_time=now(),
                          trans_date='".$tgl_ap."',
                          other_date='".$tgl_faktur."',
                          other_code='".$supp_invoice."',
                          other_text='".$faktur_pajak."',
                          reff_date='".$tgl_due."'
                      WHERE gltdid=".$gltdid_other;
            }
            else
            {
                $coaid=$base->dbGetOne("SELECT coaid FROM gl_coa where default_account='MY_PURCHASE_TRANS_EXP'");
            
                $sql="INSERT INTO gl_transdetail 
        					(gltid,gttid ,coaid ,debet ,debet_curr, curr_rate, detailnote ,modify_id,create_id ,trans_date ,gcid ,
        					coid ,gttid_type ,other_date ,other_code ,other_text, reff_date, other_reff_code) 
        					VALUES 
        					(".$gltid.",6,".$coaid.",".$other_cost.",".$other_cost.",".$curr_rate.",
                            'A/P Purchasing Consignee PO#".$kode_po." FAKTUR#".$faktur_pajak." OTHER COST',".$pid.",".$pid.",'".$tgl_ap."',".$gcid.",
        					".$coid.",4,'".$tgl_faktur."','".$supp_invoice."','".$faktur_pajak."','".$tgl_due."','".$kode_po."')";
            }
            
            $ok=$base->dbQuery($sql);
        }
    }
    else if($gltdid_other!='')
    {
        $ok = $base->dbQuery("DELETE FROM gl_transdetail WHERE gltdid={$gltdid_other} ");
    }
    
    if($ok)
    {
        $sql="UPDATE gl_transdetail 
              SET credit=".$grand_total.",
                  credit_curr=".$grand_total.",
                  detailnote='A/P Purchasing Consignee PO#".$kode_po." FAKTUR#".$faktur_pajak."',
                  modify_id=".$pid.",
                  modify_time=now(),
                  trans_date='".$tgl_ap."',
                  other_date='".$tgl_faktur."',
                  other_code='".$supp_invoice."',
                  other_text='".$faktur_pajak."',
                  reff_date='".$tgl_due."'
              WHERE gltdid=".$gltdid_total;
              
        $ok=$base->dbQuery($sql);
    }
    
    if($ok)
    {
   	    $base->db->commitTrans();
        //$base->db->rollBackTrans();
        echo "<script language='javascript'>
                      window.alert('Data Berhasil Disimpan...');
                      //if(window.confirm('Print Bukti Penerimaan ?'))
                      //    window.open('print.php?mod=print_penerimaan_rev&gltid=$gltid','Window1','menubar=no,,,toolbar=no');
                      location.replace('?mod=finance_ap&cmd=list_ap_consignee&$sid');                                  
              </script>";
    }
    else
    {
        $base->db->rollBackTrans();
        echo "<script language='javascript'>
                      window.alert('Data GAGAL Disimpan...');
                      location.replace('?mod=finance_ap&cmd=input_ap_consignee&act=2&id=$gltid&status=$status&$sid');  
              </script>";
    }
  }/*}}}*/
  
  function sub_act_delete_ap_consignee($base)/*{{{*/
  {
    $gltid  = $this->get_var('gltid');
    $status = $this->get_var('status');
    
    $base->db->beginTrans();
    $base->kcfg['soft_error'] = true;
    
    $sql_hapus = "SELECT a.gltid,b.gltid AS gltid_payment
                  FROM gl_transdetail a 
                  INNER JOIN gl_transdetail b ON (a.reff_code=b.other_code AND a.coid=b.coid AND b.coaid=a.coaid AND a.gttid<>b.gttid)
                  WHERE a.gltid={$gltid}
                  LIMIT 1";
    $rs_hapus = $base->dbquery($sql_hapus);
    
    if($rs_hapus->EOF)
    {
        $ok  = $base->dbquery("SELECT reverse_journal_by_gltid($gltid)");
                
        if($ok)
        {
            $base->db->commitTrans();
            //$base->db->rollbackTrans();
            echo '<script language="javascript">
						alert(\''.$base->getLang('Data A/P consignee berhasil dihapus !!!').'\');
						window.location.replace(\'?mod=finance_ap&cmd=list_ap_consignee&'.MYSID.'\');
				  </script>';
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data A/P consignee GAGAL Dihapus...');
                          location.replace('?mod=finance_ap&cmd=input_ap_consignee&act=2&status=$status&id=$gltid');  
                  </script>";
        }
    }
    else
    {
        echo "<script language='javascript'>
                      window.alert('A/P consignee yang akan dihapus telah dibuatkan Payment. Proses hapus ditolak !');
                      location.replace('?mod=finance_ap&cmd=list_ap_consignee&".MYSID."');  
              </script>";
    }
  }/*}}}*/
  

   function sub_input_ap_act_____ ($base)/*{{{*/
   {
    // $base->db->debug = true;
     //$this->myprint_r($this->P); 
	if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
     $tid_tpo = $this->get_var('tid_tpo',array());
     $mystatus = $this->get_var('mystatus');
     if ((count($tid_tpo)<1) && ($mystatus != 0) && ($this->get_var('dpamount',0)==0))
     {
       die('Harap memilih Penerimaan Barang');
     }
     //$list_tid_tpo = implode(',',$tid_tpo);
     $gaaid = $this->get_var('gaaid',0);
     $pocode = $this->get_var('pocode');
     $coid = intval($this->get_var('coid'));
     $poid = intval($this->get_var('poid'));
     $coaid_pph = $this->get_var('coaid_pph', array());
     if ($pocode == '')
     {
       $sql = "SELECT a.kode_spbgb AS pocode,b.coid,a.gcid, a.curr_rate FROM spb_gudang_besar a, mst_supplier b 
         WHERE a.po_id=$poid AND a.kode_supp=b.kode_supp";
       $rsc = $base->dbquery($sql);
       $pocode = $rsc->fields['pocode'];
       if ($coid == '') $coid = $rsc->fields['coid'];
       $this->Q['pocode'] = $pocode;
       $this->P['pocode'] = $pocode;
       $gcid = $rsc->fields['gcid'];
       $gcrid = $rsc->fields['curr_rate'];
     }
     else
     {
       $sql = "SELECT * FROM spb_gudang_besar a WHERE a.po_id=$poid";
       $rsc = $base->dbquery($sql);
       $gcid = $rsc->fields['gcid'];
       $gcrid = $rsc->fields['curr_rate'];

     }

     /*PAU: ambil dari PO
     $gcid = intval($this->get_var('gcid',1));
     */
     if ($gcid==0) $gcid = 1;
     if ($gcrid==0) $gcrid = 1;
     $ref_text = $this->get_var('ref_text');

     /////////////////
     //$this->myprint_r($this->P);

     //preparation: lock data untuk update list grn di A/P !!!
     $base->db->soft_error = true;
     $base->db->beginTrans();
     $sql = "select * from global_setup where setup_group='lock' AND setup_name='ap_list_grn' FOR UPDATE";
     $rs_lock = $base->dbquery($sql);
     $sql = "UPDATE global_setup SET modify_id={$_SESSION['userdata']->pid}, modify_time=NOW(), setup_link=$poid
       WHERE gsid={$rs_lock->fields['gsid']}" ; //untuk log saja
     $base->dbquery($sql);

     //bila cancel, langsung aja delete
     if ($mystatus == 0)
     {
       $sql = "SELECT a.gltid,b.gltid AS gltid_payment , a.is_posted,
         b.detailnote, b.reff_code
         FROM gl_transdetail a 
         LEFT JOIN gl_transdetail b ON (a.reff_code=b.other_code AND a.coid=b.coid AND b.coaid=a.coaid AND a.gttid<>b.gttid)
         WHERE a.gltid=$gaaid AND a.gttid_type=6
         LIMIT 1";
       $rs = $base->dbquery($sql);
       //bila sudah posting, check pakah sudah di payment blom ..
       if ($rs->fields['gltid_payment'] != '')
       {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: A/P yang sudah ada Paymentnya (GL SEQ:'.$rs->fields['gltid_payment'].
                                           ' ' . $rs->fields['detailnote'] . ' , ' . $rs->fields['reff_code'] .')
                                            tidak bisa dicancel. 
                                            <br>Hapus dulu payment tersebut.'.$base->kcfg['backh']);
        return;
       }
       else
       {
         //check bila tipe a/p INI ADALAH dp, bila dp sudah dibalik tidak bisa dihapus ...
         $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
         $coaid_dp = $base->dbGetOne($sql);
          $sql = "SELECT SUM(a.debet-a.credit) AS dc, MAX(a.gltid) AS max_gltid, MIN(a.gltid) AS min_gltid
          FROM gl_transdetail a, gl_trans b 
          WHERE b.is_posted='t' AND a.gltid=b.gltid AND a.coaid={$coaid_dp} AND a.other_reff_code='{$pocode}'
          AND a.coid=".intval($coid) ." AND a.gltid<>".intval($gaaid);
					
			
         $rs = $base->dbquery($sql);
         $sisadp = $rs->fields['dc'];
         $max_gltid = $rs->fields['max_gltid'];
         if ($rs->fields['min_gltid'] != $rs->fields['max_gltid'])
         {
           $max_gltid .= " , {$rs->fields['min_gltid']}";
         }
         //cari DP
         $sql = "SELECT SUM(debet-credit) FROM gl_transdetail WHERE coaid={$coaid_dp} AND gltid=$gaaid";
         $dp = $base->dbGetOne($sql);
         if ((($sisadp + $dp) >= 0) && ($dp > 0) && ($sisadp > 0))
         {
            $base->db->rollbackTrans();
            $this->tpl = $base->getMessagePage('Error Input: A/P ini memiliki DownPayment yang sudah ada settlementnya (GL SEQ#'.
                                           $max_gltid.') dan tidak bisa dicancel
                                                <br>Hapus dulu A/P settlement DP tersebut.'.$base->kcfg['backh']);
            return;
         }

         //lock dulu
         $sql = "SELECT a.gltid,b.gltdid,a.other_code,a.coid FROM gl_trans a, gl_transdetail b
           WHERE a.gltid=$gaaid AND b.gltid=$gaaid AND a.gltid=b.gltid
           FOR UPDATE";
         $rs = $base->dbquery($sql);

         $sqli = array();
         //unassign
         $sqli[] = "UPDATE gl_ap_ar SET mystatus=1 WHERE mytype=2 AND ref_text='{$rs->fields['other_code']}' AND coid=".intval($rs->fields['coid']);
         //copy
         $sql = "INSERT INTO gl_trans_backup SELECT * FROM gl_trans WHERE gltid=$gaaid";
         $sqli[] = $sql;
         $sql = "INSERT INTO gl_transdetail_backup SELECT * FROM gl_transdetail WHERE gltid=$gaaid";
         $sqli[] = $sql;
         //update whois del ...
         $sqli[] = "UPDATE gl_transdetail_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$gaaid";
         $sqli[] = "UPDATE gl_trans_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$gaaid";
         //skip check
         $sqli[] = "UPDATE gl_transdetail SET is_fast_update='t' WHERE gltid=$gaaid";
         //update gl_summary
         $sqli[] = "UPDATE gl_trans SET is_fast_update='t',is_posted='f' WHERE gltid=$gaaid";
         //delete
         $sql = "DELETE FROM gl_transdetail WHERE gltid=$gaaid";
         $sqli[] = $sql;
         $sql = "DELETE FROM gl_trans WHERE gltid=$gaaid";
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
               <script>location.replace('?mod=finance_ap&cmd=list_ap&".MYSID."')</script>");
           return;
         }
       }

     }

     //preparation: lock data bila kita update ??
     $rec =array();
     $old_data = array();
     $sqli = array();
     if ($gaaid <> 0)
     {
       //$sql = "SELECT * FROM gl_trans a, gl_transdetail b WHERE a.gltid=$gaaid AND b.gltid=$gaaid 
         //AND a.gltid=b.gltid FOR UPDATE";
       $sql = "SELECT * FROM gl_trans WHERE gltid=$gaaid";
       $rsu = $base->dbquery($sql);
       $old_data = $rsu->fields;
       $gltid = $gaaid;
       $old_other_code = $rsu->fields['other_code'];
       $old_coid = $rsu->fields['coid'];
     }
     else
     {
       $gltid = "currval('gl_trans_gltid_seq')";
     }

     $rec['gttid'] = 6;
     $rec['coid'] = $coid;
     $rec['modify_id'] = $_SESSION['userdata']->pid;
     $rec['trans_date'] = $this->get_var('mydate',date('Y-m-d'));
     
     $due_day      = ($this->get_var('due_day')=='')?$this->get_var('free_due'):$this->get_var('due_day');
     $invoice_date = $base->dbGetOne("SELECT DATE(tgl_faktur) FROM gl_ap_ar WHERE ref_text='".$this->get_var('ref_text',$old_data['other_code'])."'");
		 //echo $this->get_var('ref_text');
     //echo 'GUN'.$invoice_date;
		 //echo "SELECT DATE(tgl_faktur) FROM gl_ap_ar WHERE ref_text='".$this->get_var('ref_text',$old_data['other_code'])."'";
     //Jika tanggal jatuh tempo pembayaran berdasarkan tanggal tukar faktur, pake sript bawah
     $rec['reff_date']  = $base->dbGetOne("SELECT to_char(DATE('{$invoice_date}')+'$due_day days'::interval,'yyyy-mm-dd')"); //due A/P
    
     //Jika tanggal jatuh tempo pembayaran berdasarkan tanggal AP dibuat, pake script bawah
     //$rec['reff_date']  = $base->dbGetOne("SELECT to_char(DATE('{$rec['trans_date']}')+'$due_day days'::interval,'yyyy-mm-dd')"); //due A/P
      
     $rec['other_date'] = $this->get_var('faktur_date',date('Y-m-d'));
     $rec['other_code'] = $this->get_var('ref_text',$old_data['other_code']);
     $rec['other_text'] = $this->get_var('faktur_pajak');
     $rec['gcid']       = $gcid;
     $rec['curr_rate'] = $gcrid;
     $rec['reff_name'] = $this->get_var('pocode',$old_data['reff_name']);
     $rec['other_reff_code'] = $this->get_var('pocode',$old_data['reff_name']);
     $rec['recurring_note'] = $this->get_var('mynote');
     $rec['description'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";
		
    
     $price_m2 = $this->get_var('price_m2',array());
	 $pph_23_total = $this->get_var('pph_23_total', array());
	 $pph_23_persen = $this->get_var('pph23_persen', array());
		 
     $vols = $this->get_var('vols');
     $kode_satuans = $this->get_var('kode_satuans');
     $kode_brgs = $this->get_var('kode_brgs');
     $original_prices = $this->get_var('original_prices',array());

     $debet = $credit = 0;
     $subtotal = 0;
     $list_gltdid = '0';
     foreach ($price_m2 as $k=>$v)
     {
       if ($list_gltdid != '') $list_gltdid .= ',';
       $list_gltdid .= $k;
       $subtotal += ($vols[$k] * $v * $gcrid);
     }
     $total = $subtotal;

     //step 1: check bahwa data penerimaan barang belum dibuat A/P nya
     $sql = "SELECT other_id FROM gl_transdetail 
       WHERE gttid=6 AND gttid_type=1 AND other_reff_code='$pocode' AND gltid<>$gaaid
       AND other_id IN ($list_gltdid)
       LIMIT 1";
     $rscek = $base->dbquery($sql);
     if (!$rscek->EOF) //sudah ada
     {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: Salah satu dari penerimaan barang 
                                            yang dipilih sudah dibuat A/P nya. 
                                            <br>Silahkan pilih penerimaan yang lain.'.$base->kcfg['backh']);
        return;
     }

     //step 2: check bahwa yg bisa diupdate adalah yang belum di posted dan status <> 4
     if (($old_data['glstatus'] >= 3) || ($old_data['is_posted']=='t'))
     {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: A/P yang sudah final / approved / posted tidak bisa di edit.
                                            <br>'.$base->kcfg['backh']);
        return;
     }

     //discount dulu
     if ($this->get_var('discount_total') != '')
     {
       $rec['other_data'] = floatval($this->get_var('discount_total')) * $gcrid;
     }
     elseif ($this->get_var('discount') != '')
     {
       $rec['other_data'] = (floatval($this->get_var('discount'))/100) * $total;
     }
     $total -= floatval($rec['other_data']);
     //echo "INI: {$rec['other_data']} :: " . $this->get_var('discount_total');

     //retur
     $return_value = floatval($this->get_var('do_retur'));
     //echo "TEST 7: $return_value<br>";
     if ($return_value > 0)
     {
       $total -= $return_value;
     }

     //baru ppn
	
     /*
     if (floatval($this->get_var('ppn_amount')) != 0)
     {
       $rec['other_value'] = floatval($this->get_var('ppn_amount')) * $gcrid;
     }
     elseif (floatval($this->get_var('ppn')) != 0)
     {
       $rec['other_value'] = (floatval($this->get_var('ppn'))/100) * $total;
     }
     $total -= floatval($rec['other_value']);
		 
		 $rec['other_value'] = ($rec['other_value'] == '' ) ? 0 : $rec['other_value'];
		*/ 
		 ($this->get_var('hppn') != 0 ) ? $rec['other_value'] = $this->get_var('hppn')  : $rec['other_value'] =0 ;

	//var_dump($this->get_var('hppn'));
     $rec['glstatus'] = $mystatus;
     $rec['is_posted'] = 'f';
     //
     if ($gaaid == 0) //insert
     {
       //gl_trans
       $sql = "SELECT * FROM gl_trans WHERE 1=2";
       $rsi = $base->dbquery($sql);
       $rec['create_id'] = $_SESSION['userdata']->pid;
       $sqli[] = $base->db->getInsertSQL($rsi,$rec);
     }
     else
     {
       //unassign
       $sqli[] = "UPDATE gl_ap_ar SET mystatus=1 WHERE mytype=2 AND ref_text='{$old_other_code}' AND coid=".intval($old_coid);
       $sqli[] = $base->db->getUpdateSQL($rsu,$rec);
       //$sqli[] = "DELETE FROM gl_transdetail WHERE gltid=$gaaid";
       //langsung ekseksusi spy updat query
       $base->dbquery("DELETE FROM gl_transdetail WHERE gltid=$gaaid");
     }
     $rec['create_id'] = $_SESSION['userdata']->pid;

     $coaid_ap = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='NOTINVOICEDRECEIPTS_ACCT'");


     //gl_transdetail

     $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
     $rsd = $base->dbquery($sql);


     $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
     $coaid_retur = intval($base->dbGetOne($sql));
	 
	 if ($return_value > 0)
       {
		//  NEW sql_retur by Teguh
		$sql_retur = "SELECT (CASE WHEN -1 * vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN -1 * vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS dc, 
          SUM(debet_curr-credit_curr) AS dc_cur, 
          a.kode_brg,
          SUM(-1 * vol*c.isikecil) AS vol
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$rec['coid']}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
          --
          AND (CASE WHEN vol<0 THEN a.reff_id=$k ELSE true END)
          -- AND a.kode_brg='{$kode_brgs[$k]}'
		  AND a.gltdid IN ($gltdid)
          --
        GROUP BY a.vol, a.gltdid, a.trans_date,a.other_date,a.reff_id,(CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END)
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        HAVING SUM(debet-credit) > 0
          ";

         $rsr = $base->dbquery($sql_retur);
		}

     //detail per item
     $total_ppv = 0;
     foreach ($price_m2 as $k=>$v)
     {
       //retur
       if ($return_value > 0)
       {
         /*
         $sql = "SELECT a.gltdid,a.trans_date,b.kode_satuan,
           SUM(a.debet-a.credit) AS dc, SUM(a.debet_curr-a.credit_curr) AS dc_cur,
           SUM(vol*c.isikecil) AS vol
         FROM gl_transdetail a, mst_barang b, barang_satuan c 
         WHERE a.kode_brg=b.kode_brg AND a.kode_satuan=c.kode_satuan AND a.kode_brg=c.kode_brg AND 
         a.reff_date IS NULL
         AND coaid=$coaid_retur AND coid={$rec['coid']} AND reff_id=$k
         GROUP BY a.gltdid,a.trans_date,b.kode_satuan";
         */
         //echo $sql . '<br>';
		  //  OLD sql_retur 
		 /*
        $sql_retur = "SELECT (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS dc, 
          SUM(debet_curr-credit_curr) AS dc_cur, 
          a.kode_brg,
          SUM(-1 * vol*c.isikecil) AS vol
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$rec['coid']}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
          --
          AND (CASE WHEN vol<0 THEN a.reff_id=$k ELSE true END)
          AND a.kode_brg='{$kode_brgs[$k]}'
          --
        GROUP BY (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END)
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        HAVING SUM(debet-credit) > 0
          ";

         $rsr = $base->dbquery($sql_retur);*/
         //$this->myprint_r($sql_retur);

         while (!$rsr->EOF)
         {


           if (floatval($rsr->fields['dc']) > 0)
           {

           $rec['coaid'] = $coaid_retur;
           $rec['credit'] = floatval($rsr->fields['dc']);
           if ($gcrid > 1)
            $rec['credit_curr'] = floatval($rsr->fields['dc_cur']);
           else
             $rec['credit_curr'] = 0;
           $credit += $rec['credit'];
           //$rec['reff_id'] = $k;
           $rec['reff_id'] = $rsr->fields['retid'];
           $rec['gttid_type'] = 20; //harus 20
           $rec['kode_brg'] = $kode_brgs[$k];
           $rec['vol'] = $rsr->fields['vol'];
           $rec['kode_satuan'] = $rsr->fields['kode_satuan'];
           //$rec['detailnote'] = "Pengurang A/P akibat retur: $k";
           $rec['detailnote'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']} RETUR";
           $rec['other_id'] = $k;
           //$rec['other_date'] = $rsr->fields['tgl'];

           $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, VOL, KODE_BRG, COID, GTTID, GTTID_TYPE, KODE_SATUAN, OTHER_DATE, OTHER_CODE, REFF_CODE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT , curr_rate, REFF_ID) VALUES 
             (  '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}',{$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['vol']}, '{$rec['kode_brg']}', {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['kode_satuan']}', '{$rsr->fields['tgl']}', '{$rec['other_code']}', '{$rec['reff_code']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}' ,{$rec['curr_rate']}, {$rec['reff_id']})
           ";
           }
           $rsr->moveNext();
         }


         $rec['credit'] = 0;
         $rec['credit_cur'] = 0;

       }

				
			 $gltdid = $base->dbGetOne("SELECT nextval('gl_transdetail_gltdid_seq')");
			 $rec['gltdid'] = $gltdid;
       $rec['gttid_type'] = 1; //harus 1
       $rec['vol'] = $vols[$k];
       $rec['kode_brg'] = $kode_brgs[$k];
       //harusnya pake nilai original, nanti bedanya masuk PPV
       $rec['debet'] = ($rec['vol'] * $original_prices[$k] * $gcrid);
			 
       if ($gcrid > 1)
         $rec['debet_curr'] =  ($rec['vol'] * $original_prices[$k]);
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       //Nilai yg diinput user
       $rec['other_subtotal'] = $rec['vol'] * $v * $gcrid;
       $rec['coaid'] = $coaid_ap;
       $rec['kode_satuan'] = $kode_satuans[$k];
       $rec['other_id'] = $k;
       $rec['detailnote_orig'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";
       $rec['detailnote'] = $rec['detailnote_orig'] . " vol:{$vols[$k]} {$kode_satuans[$k]}";

       //JANGAN ISI REF_DATE !!!
       $sqli[] = "INSERT INTO gl_transdetail ( gltdid, other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, KODE_BRG, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT , other_subtotal, curr_rate, vol, kode_satuan) VALUES 
         (  {$rec['gltdid']}, '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}',{$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, '{$rec['kode_brg']}', {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}' ,{$rec['other_subtotal']},{$rec['curr_rate']},{$vols[$k]},'{$kode_satuans[$k]}')
         ";
       $rec['detailnote'] = $rec['detailnote_orig'];

       if ($original_prices[$k] != $v)
       {
         //purchase price variance di credit, debetnya merevisi ap unbill
         if ($original_prices[$k] > $v)
         {
           $total_ppv += ($rec['vol'] * ($original_prices[$k] - $v) * $gcrid);
         }
         else //ga boleh
         {
            $base->db->rollbackTrans();
            $this->tpl = $base->getMessagePage('Error Input: Harga A/P ('.$v.') Tidak Boleh 
                lebih besar dari harga Original ('.$original_prices[$k].').
                                            <br>'.$base->kcfg['backh']);
            return;
         }
       }
			 $other_id_orig = $rec['other_id'];
			 //pph23
			//echo 'PPH23 : ' . $pph_23_persen[$k]; die();
			 if(floatval($pph_23_persen[$k]) != 0)
			 {
					//$sql = "SELECT coaid FROM gl_coa WHERE default_account='T_LIABILITY_ACCT' AND allow_post='t'";
					//$coaid_pph23 = $base->dbGetOne($sql);
					
          $rec['coaid'] = $coaid_pph[$k];
					$rec['reff_id'] = $rec['gltdid'];
					$rec['gttid_type'] = 7; //harus 7
					unset($rec['kode_brg']);
					unset($rec['kode_satuan']);
					unset($rec['kode_gk']);
					unset($rec['vol']);
					unset($rec['debet']);
					unset($rec['debet_curr']);
					$rec['credit'] = ($pph_23_persen[$k]/100) * ($vols[$k] * $v * $gcrid);
					if ($gcrid > 1)
					 $rec['credit_curr'] = ($pph_23_persen[$k]/100) * ($vols[$k] * $v);
					else
					 $rec['credit_curr'] = 0;
					$credit += $rec['credit'];
					$orig_detailnote = $rec['detailnote'].'';
					$rec['detailnote'] .= ' PPH23 NPWP: '.$npwp;
					//$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
					$sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate, reff_id ) VALUES 
					 ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']}, '{$rec['reff_id']}')
					 ";
					$rec['detailnote'] = $orig_detailnote;
					$rec['other_id'] = $other_id_orig;
			 }

     }//end foreach price_m2

     if ($rec['other_id'] == '') $rec['other_id'] = 0;
     if ($rec['detailnote'] == '') $rec['detailnote'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";

     unset($rec['other_subtotal']);
     //PPV
     if ($total_ppv > 0)
     {
       $coaid_ppv = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='PPVOFFSET_ACCT' AND allow_post='t'");
       $rec['coaid'] = $coaid_ppv;
       $rec['gttid_type'] = 7; //harus 7
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $total_ppv;
       if ($gcrid > 1)
        $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' PPV';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;

     }

     //DISCOUNT
     if ($rec['other_data'] <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INCOME_PAYMENT' AND allow_post='t'";
       $coaid_disc = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_disc;
       $rec['gttid_type'] = 2; //harus 2
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $rec['other_data'];
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' DISCOUNT';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate ) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }

     //PPN
     if ($rec['other_value'] <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_PPN_MASUK' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;
       $rec['gttid_type'] = 3; //harus 3
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       $rec['debet'] = $rec['other_value'];
       if ($gcrid > 1)
         $rec['debet_curr'] = $rec['debet'] / $gcrid;
       else
         $rec['debet_curr'] = 0;

       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' PPN';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";


       $rec['detailnote'] = $orig_detailnote;
     }

     //Other Cost
     if ($this->get_var('biaya_transport') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_PURCHASE_TRANS_EXP' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;
       $rec['gttid_type'] = 4; //harus 4
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       $rec['debet'] = $this->get_var('biaya_transport') * $gcrid; //di atas blom dikali
       if ($gcrid > 1)
         $rec['debet_curr'] = $rec['debet'] / $gcrid;
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' OTHER';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }

     //DP (+) penerbitan baru
     if ($this->get_var('dpamount') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
       $coaid_dp = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_dp;
       $rec['gttid_type'] = 8; //harus 8
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       $rec['debet'] = $this->get_var('dpamount') * $gcrid;
       if ($gcrid > 1)
         $rec['debet_curr'] = $rec['debet'] / $gcrid;
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' DP';
       $sql0 = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']} )";
       $sqli[] = $sql0;
       $rec['detailnote'] = $orig_detailnote;
     }


     //TODO: cek versi foreign currency
     //DP settlement: CHECK OUTSTANDING VALUE NYA DULU
     if ($this->get_var('odpamount') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;

       //check outstanding dp
       $sql = "SELECT SUM(COALESCE(a.debet,0)-COALESCE(a.credit,0)) AS dc FROM gl_transdetail a, gl_trans b
        WHERE b.is_posted='t' AND a.gltid=b.gltid AND a.coaid={$rec['coaid']} AND a.other_reff_code='{$rec['other_reff_code']}'
        AND a.coid=".intval($rec['coid']) ." AND a.gltid<>".intval($gaaid);
       $sisadp = $base->dbGetOne($sql);
       if (($this->get_var('odpamount') * $gcrid) > $sisadp)
       {
          $base->db->rollbackTrans();
          $this->tpl = $base->getMessagePage('Error Input: Nilai Pembalik DP ('.($this->get_var('odpamount') * $gcrid).') Tidak Boleh 
              lebih besar dari outstanding DP ('.$sisadp.').
                                          <br>'.$base->kcfg['backh']);
          return;
       }

       $rec['gttid_type'] = 5; //harus 5
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $this->get_var('odpamount') * $gcrid;
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' Settlement DP';
       $sql0 = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']} )";
       $sqli[] = $sql0;
       $rec['detailnote'] = $orig_detailnote;
     }

     //final a/p
     $beda = $debet - $credit;
     if ($beda <> 0)
     {
       $sql = "SELECT coaid_ap FROM mst_supplier a, gl_coa b WHERE a.coaid_ap=b.coaid AND a.coid={$rec['coid']} AND b.allow_post='t'";
       $coaid_ap = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ap;
       $rec['gttid_type'] = 6; //harus 6
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $beda;
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' A/P';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate ) VALUES 
         ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }
		 
		 


     if ($debet != $credit)
     {
     //echo "$debet != $credit <br>";$this->myprint_r($sqli);$base->db->rollbackTrans();exit;
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: Transaksi tidak balance . $debet != $credit .
                                            <br>'.$base->kcfg['backh']);
        return;
     }

     $sqli[] = "UPDATE gl_ap_ar SET mystatus=4 WHERE mytype=2 AND ref_text='{$rec['other_code']}' AND coid=".intval($rec['coid']);

     //$this->myprint_r($sqli);$base->db->rollbackTrans();exit;
//print_r($sqli); die();
     $ret = $base->array_execute($sqli);
     if ($ret == '')
     {
       $gltid_real = $gaaid;
       if (intval($gaaid) == 0)
       {
         $sql = "SELECT currval('gl_trans_gltid_seq')";
         $gltid_real = $base->dbGetOne($sql);
       }
        //$base->db->rollbackTrans(); 
       $base->db->commitTrans();
       $tpl = $base->getMessagePage("OK. please wait...
           <script>location.replace('?mod=finance_ap&cmd=input_ap&gaaid=$gltid_real&mystatus={$rec['glstatus']}&".MYSID."')</script>");
     }
     else
     {
        $base->db->rollbackTrans();
        $tpl = $base->getMessagePage('Error DB: '. $ret .' <br>'.$base->kcfg['backh']);
     }
     $this->tpl = $tpl;
   }/*}}}*/


   function sub_input_ap_act ($base)/*{{{*/
   {
   //if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
   $isiouttext		= floatval($this->get_var('odpamount'));
   $asliout			= floatval($this->get_var('oodp'));
   #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		if (($isiouttext) > ($asliout)){
		die( 
		"<script>
        alert('Error: Nilai Pembalik DP (".$isiouttext.") lebih besar dari Outstandingnya".$asliout."');
		window.history.back(-1);
		</script>");
		}
     //$this->myprint_r($this->P); 
     $tid_tpo = $this->get_var('tid_tpo',array());
     $tpo = $this->get_var('tpo',array());
     $mystatus = $this->get_var('mystatus');
		
     if ((count($tpo)<1) && ($mystatus != 0) && ($this->get_var('dpamount',0)==0))
     {	
		die('Harap memilih Penerimaan Barang');
     }
     //$list_tid_tpo = implode(',',$tid_tpo);
     $gaaid = $this->get_var('gaaid',0);
     $gltdid = $this->get_var('arr_retid',0);
     $pocode = $this->get_var('pocode');
     $coid = intval($this->get_var('coid'));
     $poid = intval($this->get_var('poid'));
     $coaid_pph = $this->get_var('coaid_pph', array());
	 //var_dump($gltdid);
     if ($pocode == '')
     {
       $sql = "SELECT a.kode_spbgb AS pocode,b.coid,a.gcid, a.curr_rate FROM spb_gudang_besar a, mst_supplier b 
         WHERE a.po_id=$poid AND a.kode_supp=b.kode_supp";
       $rsc = $base->dbquery($sql);
       $pocode = $rsc->fields['pocode'];
       if ($coid == '') $coid = $rsc->fields['coid'];
       $this->Q['pocode'] = $pocode;
       $this->P['pocode'] = $pocode;
       $gcid = $rsc->fields['gcid'];
       $gcrid = $rsc->fields['curr_rate'];
     }
     else
     {
       $sql = "SELECT * FROM spb_gudang_besar a WHERE a.po_id=$poid";
       $rsc = $base->dbquery($sql);
       $gcid = $rsc->fields['gcid'];
       $gcrid = $rsc->fields['curr_rate'];

     }

     /*PAU: ambil dari PO
     $gcid = intval($this->get_var('gcid',1));
     */
     if ($gcid==0) $gcid = 1;
     if ($gcrid==0) $gcrid = 1;
     $ref_text = $this->get_var('ref_text');

     /////////////////
     //$this->myprint_r($this->P);

     //preparation: lock data untuk update list grn di A/P !!!
     $base->db->soft_error = true;
     $base->db->beginTrans();
     $sql = "select * from global_setup where setup_group='lock' AND setup_name='ap_list_grn' FOR UPDATE";
     $rs_lock = $base->dbquery($sql);
     $sql = "UPDATE global_setup SET modify_id={$_SESSION['userdata']->pid}, modify_time=NOW(), setup_link=$poid
       WHERE gsid={$rs_lock->fields['gsid']}" ; //untuk log saja
     $base->dbquery($sql);

     //bila cancel, langsung aja delete
     if ($mystatus == 0)
     {
       $sql = "SELECT a.gltid,b.gltid AS gltid_payment , a.is_posted,
         b.detailnote, b.reff_code
         FROM gl_transdetail a 
         LEFT JOIN gl_transdetail b ON (a.reff_code=b.other_code AND a.coid=b.coid AND b.coaid=a.coaid AND a.gttid<>b.gttid)
         WHERE a.gltid=$gaaid AND a.gttid_type=6
         LIMIT 1";
       $rs = $base->dbquery($sql);
       //bila sudah posting, check pakah sudah di payment blom ..
       if ($rs->fields['gltid_payment'] != '')
       {
        $base->db->rollbackTrans();
		
		echo "<script>";
		echo "alert('Tidak Bisa dihapus / Cancel, A/P sudah ada di Paymentnya (GL SEQ:".$rs->fields['gltid_payment']." ". $rs->fields['detailnote'] ." , ". $rs->fields['reff_code'] .")');";
		echo "window.history.back(-1);";
		echo "</script>";
		
		/*
        $this->tpl = $base->getMessagePage('Error Input: A/P yang sudah ada Paymentnya (GL SEQ:'.$rs->fields['gltid_payment'].
                                           ' ' . $rs->fields['detailnote'] . ' , ' . $rs->fields['reff_code'] .')
                                            tidak bisa dicancel. 
                                            <br>Hapus dulu payment tersebut.'.$base->kcfg['backh']);
        */
		return;
       }
       else
       {
         //check bila tipe a/p INI ADALAH dp, bila dp sudah dibalik tidak bisa dihapus ...
         $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
         $coaid_dp = $base->dbGetOne($sql);
          $sql = "SELECT SUM(a.debet-a.credit) AS dc, MAX(a.gltid) AS max_gltid, MIN(a.gltid) AS min_gltid
          FROM gl_transdetail a, gl_trans b 
          WHERE b.is_posted='t' AND a.gltid=b.gltid AND a.coaid={$coaid_dp} AND a.other_reff_code='{$pocode}'
          AND a.coid=".intval($coid) ." AND a.gltid<>".intval($gaaid);
					
			
         $rs = $base->dbquery($sql);
         $sisadp = $rs->fields['dc'];
        /*
        $totaldpnya	= $this->get_var('oodp');
        $dpasli		= $this->get_var('dpamount');        
        
        $kepake		=  substr($sisadp, 0,1);
        $sisakepake	=  substr($sisadp, 0,1);
		if (($sisadp == 0.00) ){
		}elseif (($sisakepake  == "-" )){
		die("
			<script>
			alert('DP tidak dapat di hapus , DP sudah Digunakan');
			window.history.back(-1);
			</script>
		");
		}else{
//		die('leuwih');
		}
		*/
		 $max_gltid = $rs->fields['max_gltid'];
         if ($rs->fields['min_gltid'] != $rs->fields['max_gltid'])
         {
           $max_gltid .= " , {$rs->fields['min_gltid']}";
         }
         //cari DP
         $sql = "SELECT SUM(debet-credit) FROM gl_transdetail WHERE coaid={$coaid_dp} AND gltid=$gaaid";
         $dp = $base->dbGetOne($sql);
         
		 //if ((($sisadp + $dp) >= 0) && ($dp > 0) && ($sisadp > 0))
         if (($sisadp <= 0) && ($dp > 0) && ($sisadp < 0))
         {
            $base->db->rollbackTrans();
            $this->tpl = $base->getMessagePage('Error Input: A/P ini memiliki DownPayment yang sudah ada settlementnya (GL SEQ#'.
                                           $max_gltid.') dan tidak bisa dicancel
                                                <br>Hapus dulu A/P settlement DP tersebut.'.$base->kcfg['backh']);
            return;
         }

         //lock dulu
         $sql = "SELECT a.gltid,b.gltdid,a.other_code,a.coid FROM gl_trans a, gl_transdetail b
           WHERE a.gltid=$gaaid AND b.gltid=$gaaid AND a.gltid=b.gltid
           FOR UPDATE";
         $rs = $base->dbquery($sql);

         $sqli = array();
         //unassign
         $sqli[] = "UPDATE gl_ap_ar SET mystatus=1 WHERE mytype=2 AND ref_text='{$rs->fields['other_code']}' AND coid=".intval($rs->fields['coid']);
         //copy
         $sql = "INSERT INTO gl_trans_backup SELECT * FROM gl_trans WHERE gltid=$gaaid";
         $sqli[] = $sql;
         $sql = "INSERT INTO gl_transdetail_backup SELECT * FROM gl_transdetail WHERE gltid=$gaaid";
         $sqli[] = $sql;
         //update whois del ...
         $sqli[] = "UPDATE gl_transdetail_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$gaaid";
         $sqli[] = "UPDATE gl_trans_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$gaaid";
         //skip check
         $sqli[] = "UPDATE gl_transdetail SET is_fast_update='t' WHERE gltid=$gaaid";
         //update gl_summary
         $sqli[] = "UPDATE gl_trans SET is_fast_update='t',is_posted='f' WHERE gltid=$gaaid";
         //delete
         $sql = "DELETE FROM gl_transdetail WHERE gltid=$gaaid";
         $sqli[] = $sql;
         $sql = "DELETE FROM gl_trans WHERE gltid=$gaaid";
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
               <script>location.replace('?mod=finance_ap&cmd=list_ap&".MYSID."')</script>");
           return;
         }
       }

     }

     //preparation: lock data bila kita update ??
     $rec =array();
     $old_data = array();
     $sqli = array();
     if ($gaaid <> 0)
     {
       //$sql = "SELECT * FROM gl_trans a, gl_transdetail b WHERE a.gltid=$gaaid AND b.gltid=$gaaid 
         //AND a.gltid=b.gltid FOR UPDATE";
       $sql = "SELECT * FROM gl_trans WHERE gltid=$gaaid";
       $rsu = $base->dbquery($sql);
       $old_data = $rsu->fields;
       $gltid = $gaaid;
       $old_other_code = $rsu->fields['other_code'];
       $old_coid = $rsu->fields['coid'];
     }
     else
     {
       $gltid = "currval('gl_trans_gltid_seq')";
     }

     $rec['gttid'] = 6;
     $rec['coid'] = $coid;
     $rec['modify_id'] = $_SESSION['userdata']->pid;
     $rec['trans_date'] = $this->get_var('mydate',date('Y-m-d'));
     
     $due_day      = ($this->get_var('due_day')=='')?$this->get_var('free_due'):$this->get_var('due_day');
     $invoice_date = $base->dbGetOne("SELECT DATE(tgl_faktur) FROM gl_ap_ar WHERE trim(ref_text)='".trim($this->get_var('ref_text',$old_data['other_code']))."'");
//		 echo $this->get_var('ref_text');
     //echo 'GUN'.$invoice_date;
		 //echo "SELECT DATE(tgl_faktur) FROM gl_ap_ar WHERE ref_text='".$this->get_var('ref_text',$old_data['other_code'])."'";
     //Jika tanggal jatuh tempo pembayaran berdasarkan tanggal tukar faktur, pake sript bawah
     $rec['reff_date']  = $base->dbGetOne("SELECT to_char(DATE('{$invoice_date}')+'$due_day days'::interval,'yyyy-mm-dd')"); //due A/P
    
     //Jika tanggal jatuh tempo pembayaran berdasarkan tanggal AP dibuat, pake script bawah
     //$rec['reff_date']  = $base->dbGetOne("SELECT to_char(DATE('{$rec['trans_date']}')+'$due_day days'::interval,'yyyy-mm-dd')"); //due A/P
      
     $rec['other_date'] = $this->get_var('faktur_date',date('Y-m-d'));
     $rec['other_code'] = $this->get_var('ref_text',$old_data['other_code']);
     $rec['other_text'] = $this->get_var('faktur_pajak');
     $rec['gcid']       = $gcid;
     $rec['curr_rate'] = $gcrid;
     $rec['reff_name'] = $this->get_var('pocode',$old_data['reff_name']);
     $rec['other_reff_code'] = $this->get_var('pocode',$old_data['reff_name']);
     $rec['recurring_note'] = $this->get_var('mynote');
     $rec['description'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";
		
    
     $price_m2 = $this->get_var('price_m2',array());
	 $pph_23_total = $this->get_var('pph_23_total', array());
	 $pph_23_persen = $this->get_var('pph23_persen', array());
		 
     $vols = $this->get_var('vols');
     $kode_satuans = $this->get_var('kode_satuans');
     $kode_brgs = $this->get_var('kode_brgs');
     $original_prices = $this->get_var('original_prices',array());

     $debet = $credit = 0;
     $subtotal = 0;
     $list_gltdid = '0';
     foreach ($price_m2 as $k=>$v)
     {
       if ($list_gltdid != '') $list_gltdid .= ',';
       $list_gltdid .= $k;
       $subtotal += ($vols[$k] * $v * $gcrid);
     }
     $total = $subtotal;

     //step 1: check bahwa data penerimaan barang belum dibuat A/P nya
     $sql = "SELECT other_id FROM gl_transdetail 
       WHERE gttid=6 AND gttid_type=1 AND other_reff_code='$pocode' AND gltid<>$gaaid
       AND other_id IN ($list_gltdid)
       LIMIT 1";
     $rscek = $base->dbquery($sql);
     if (!$rscek->EOF) //sudah ada
     {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: Salah satu dari penerimaan barang 
                                            yang dipilih sudah dibuat A/P nya. 
                                            <br>Silahkan pilih penerimaan yang lain.'.$base->kcfg['backh']);
        return;
     }

     //step 2: check bahwa yg bisa diupdate adalah yang belum di posted dan status <> 4
     if (($old_data['glstatus'] >= 3) || ($old_data['is_posted']=='t'))
     {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: A/P yang sudah final / approved / posted tidak bisa di edit.
                                            <br>'.$base->kcfg['backh']);
        return;
     }

     //discount dulu
     if ($this->get_var('discount_total') != '')
     {
       $rec['other_data'] = floatval($this->get_var('discount_total')) * $gcrid;
     }
     elseif ($this->get_var('discount') != '')
     {
       $rec['other_data'] = (floatval($this->get_var('discount'))/100) * $total;
     }
     $total -= floatval($rec['other_data']);
     //echo "INI: {$rec['other_data']} :: " . $this->get_var('discount_total');

     //retur
     $return_value = floatval($this->get_var('do_retur'));
     
     //echo "TEST 7: $return_value<br>";
     if ($return_value > 0)
     {
       $total -= $return_value;
     }

     //baru ppn 
/*    	
     if (floatval($this->get_var('ppn_amount')) != 0)
     {		
       $rec['other_value'] = floatval($this->get_var('ppn_amount')) * $gcrid;
	   var_dump($gcrid);
	   var_dump($this->get_var('ppn_amount'));
	   var_dump($rec['other_value']);
     }
     elseif (floatval($this->get_var('ppn')) != 0)
     {
       $rec['other_value'] = (floatval($this->get_var('ppn'))/100) * $total;
     }
     $total -= floatval($rec['other_value']);
		 
		 $rec['other_value'] = ($rec['other_value'] == '' ) ? 0 : $rec['other_value'];
	
 
*/
	//update dikdik    
	 $rec['other_value'] = (floatval($this->get_var('hppn')) == 0 ) ? 0 : floatval($this->get_var('hppn'));		
	//var_dump($rec['other_value']);

     $rec['glstatus'] = $mystatus;
     $rec['is_posted'] = 'f';
     //
     if ($gaaid == 0) //insert
     {


       //gl_trans
       $sql = "SELECT * FROM gl_trans WHERE 1=2";
       $rsi = $base->dbquery($sql);
       $rec['create_id'] = $_SESSION['userdata']->pid;
       $sqli[] = $base->db->getInsertSQL($rsi,$rec);
     }
     else
     {
       //unassign
       $sqli[] = "UPDATE gl_ap_ar SET mystatus=1 WHERE mytype=2 AND ref_text='{$old_other_code}' AND coid=".intval($old_coid);
       $sqli[] = $base->db->getUpdateSQL($rsu,$rec);
       //$sqli[] = "DELETE FROM gl_transdetail WHERE gltid=$gaaid";
       //langsung ekseksusi spy updat query
       $base->dbquery("DELETE FROM gl_transdetail WHERE gltid=$gaaid");
     }
     $rec['create_id'] = $_SESSION['userdata']->pid;

     $coaid_ap = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='NOTINVOICEDRECEIPTS_ACCT'");


     //gl_transdetail

     $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
     $rsd = $base->dbquery($sql);


     $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
     $coaid_retur = intval($base->dbGetOne($sql));
		if ($return_value > 0)
       {
        if($gltdid!='0') $addSQL = " AND a.gltdid IN ($gltdid)";
        
        $sql_retur = "SELECT b.nama_brg,b.kode_satuan, a.kode_brg, 
                       (CASE WHEN gttid_type=20 THEN a.reff_id ELSE a.gltdid END) AS retid,
                           MAX(CASE WHEN gttid_type=20 THEN '' ELSE a.other_code END) AS no_faktur,
                           format_id_date(CASE WHEN a.gttid_type=20 THEN a.other_date ELSE a.trans_date END) AS tgl,
                           SUM(debet-credit) AS dc, SUM(debet_curr-credit_curr) AS dc_cur, 
                           SUM(CASE WHEN a.gttid_type=20 THEN 0 ELSE a.vol END) vol
                    FROM gl_transdetail a, mst_barang b
                    WHERE reff_date IS NULL
                    AND coaid=$coaid_retur AND coid={$rec['coid']}
                    AND a.kode_brg=b.kode_brg $addSQL
                    GROUP BY 
                            b.nama_brg,b.kode_satuan,a.kode_brg, retid, tgl
                    HAVING SUM(debet-credit) > 0 
                    ORDER BY a.kode_brg,b.nama_brg,b.kode_satuan";

         $rsr = $base->dbquery($sql_retur);
		}
     //detail per item
     $total_ppv = 0;
     foreach ($price_m2 as $k=>$v)
     {
       //retur
       if ($return_value > 0)
       {
         while (!$rsr->EOF)
         {
        

           if (floatval($rsr->fields['dc']) > 0)
           {

           $rec['coaid'] = $coaid_retur;
           $rec['credit'] = floatval($rsr->fields['dc']);
           if ($gcrid > 1)
            $rec['credit_curr'] = floatval($rsr->fields['dc_cur']);
           else
             $rec['credit_curr'] = 0;
           $credit += $rec['credit'];
           //$rec['reff_id'] = $k;
           $rec['reff_id'] = $rsr->fields['retid'];
           $rec['gttid_type'] = 20; //harus 20
           $rec['kode_brg'] = $rsr->fields['kode_brg'];//$kode_brgs[$k];
           $rec['vol'] = $rsr->fields['vol'];
           $rec['kode_satuan'] = $rsr->fields['kode_satuan'];
           //$rec['detailnote'] = "Pengurang A/P akibat retur: $k";
           $rec['detailnote'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']} RETUR";
           $rec['other_id'] = $k;
           //$rec['other_date'] = $rsr->fields['tgl'];

           $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, VOL, KODE_BRG, COID, GTTID, GTTID_TYPE, KODE_SATUAN, OTHER_DATE, OTHER_CODE, REFF_CODE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT , curr_rate, REFF_ID) VALUES 
             (  '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}',{$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['vol']}, '{$rec['kode_brg']}', {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['kode_satuan']}', '{$rsr->fields['tgl']}', '{$rec['other_code']}', '{$rec['reff_code']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}' ,{$rec['curr_rate']}, {$rec['reff_id']})
           ";
           }
           $rsr->moveNext();
         }


         $rec['credit'] = 0;
         $rec['credit_cur'] = 0;

       }

				
			 $gltdid = $base->dbGetOne("SELECT nextval('gl_transdetail_gltdid_seq')");
			 $rec['gltdid'] = $gltdid;
       $rec['gttid_type'] = 1; //harus 1
       $rec['vol'] = $vols[$k];
       $rec['kode_brg'] = $kode_brgs[$k];
       //harusnya pake nilai original, nanti bedanya masuk PPV
       $rec['debet'] = ($rec['vol'] * $original_prices[$k] * $gcrid);
			 
       if ($gcrid > 1)
         $rec['debet_curr'] =  ($rec['vol'] * $original_prices[$k]);
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       //Nilai yg diinput user
       $rec['other_subtotal'] = $rec['vol'] * $v * $gcrid;
       $rec['coaid'] = $coaid_ap;
       $rec['kode_satuan'] = $kode_satuans[$k];
       $rec['other_id'] = $k;
       $rec['detailnote_orig'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";
       $rec['detailnote'] = $rec['detailnote_orig'] . " vol:{$vols[$k]} {$kode_satuans[$k]}";

       //JANGAN ISI REF_DATE !!!
       $sqli[] = "INSERT INTO gl_transdetail ( gltdid, other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, KODE_BRG, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT , other_subtotal, curr_rate, vol, kode_satuan) VALUES 
         (  {$rec['gltdid']}, '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}',{$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, '{$rec['kode_brg']}', {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}' ,{$rec['other_subtotal']},{$rec['curr_rate']},{$vols[$k]},'{$kode_satuans[$k]}')
         ";
       $rec['detailnote'] = $rec['detailnote_orig'];

       if ($original_prices[$k] != $v)
       {
         //purchase price variance di credit, debetnya merevisi ap unbill
         if ($original_prices[$k] > $v)
         {
           $total_ppv += ($rec['vol'] * ($original_prices[$k] - $v) * $gcrid);
         }
         else //ga boleh
         {
            $base->db->rollbackTrans();
            $this->tpl = $base->getMessagePage('Error Input: Harga A/P ('.$v.') Tidak Boleh 
                lebih besar dari harga Original ('.$original_prices[$k].').
                                            <br>'.$base->kcfg['backh']);
            return;
         }
       }
			 $other_id_orig = $rec['other_id'];
			 //pph23
			//echo 'PPH23 : ' . $pph_23_persen[$k]; die();
			 if(floatval($pph_23_persen[$k]) != 0)
			 {
					//$sql = "SELECT coaid FROM gl_coa WHERE default_account='T_LIABILITY_ACCT' AND allow_post='t'";
					//$coaid_pph23 = $base->dbGetOne($sql);
					
          $rec['coaid'] = $coaid_pph[$k];
					$rec['reff_id'] = $rec['gltdid'];
					$rec['gttid_type'] = 7; //harus 7
					unset($rec['kode_brg']);
					unset($rec['kode_satuan']);
					unset($rec['kode_gk']);
					unset($rec['vol']);
					unset($rec['debet']);
					unset($rec['debet_curr']);
					$rec['credit'] = ($pph_23_persen[$k]/100) * ($vols[$k] * $v * $gcrid);
					if ($gcrid > 1)
					 $rec['credit_curr'] = ($pph_23_persen[$k]/100) * ($vols[$k] * $v);
					else
					 $rec['credit_curr'] = 0;
					$credit += $rec['credit'];
					$orig_detailnote = $rec['detailnote'].'';
					$rec['detailnote'] .= ' PPH23 NPWP: '.$npwp;
					//$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
                    
					$sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate, reff_id ) VALUES 
					 ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']}, '{$rec['reff_id']}')
					 ";
					$rec['detailnote'] = $orig_detailnote;
					$rec['other_id'] = $other_id_orig;
			 }

     }//end foreach price_m2

     if ($rec['other_id'] == '') $rec['other_id'] = 0;
     if ($rec['detailnote'] == '') $rec['detailnote'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";

     unset($rec['other_subtotal']);
     //PPV
     if ($total_ppv > 0)
     {
       $coaid_ppv = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='PPVOFFSET_ACCT' AND allow_post='t'");
       $rec['coaid'] = $coaid_ppv;
       $rec['gttid_type'] = 7; //harus 7
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $total_ppv;
       if ($gcrid > 1)
        $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' PPV';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;

     }

     //DISCOUNT
     if ($rec['other_data'] <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INCOME_PAYMENT' AND allow_post='t'";
       $coaid_disc = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_disc;
       $rec['gttid_type'] = 2; //harus 2
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $rec['other_data'];
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' DISCOUNT';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate ) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }

     //PPN
	 //var_dump($rec['other_value']);
     if ($rec['other_value'] <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_PPN_MASUK' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;
       $rec['gttid_type'] = 3; //harus 3
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       if ($gcrid > 1)
       {
            $rec['debet'] = $rec['other_value']*$gcrid;
       
            $rec['debet_curr'] = $rec['other_value']; // sesuai view tampilan aja 
       }
       else
       {
            $rec['debet_curr'] = 0;
            $rec['debet'] = $rec['other_value'];
       }
         
        
       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' PPN';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";


       $rec['detailnote'] = $orig_detailnote;
     }

     //Other Cost
     if ($this->get_var('biaya_transport') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_PURCHASE_TRANS_EXP' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;
       $rec['gttid_type'] = 4; //harus 4
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       $rec['debet'] = $this->get_var('biaya_transport') * $gcrid; //di atas blom dikali
       if ($gcrid > 1)
         $rec['debet_curr'] = $rec['debet'] / $gcrid;
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' OTHER';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }

     //DP (+) penerbitan baru
     if ($this->get_var('dpamount') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
       $coaid_dp = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_dp;
       $rec['gttid_type'] = 8; //harus 8
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       $rec['debet'] = $this->get_var('dpamount') * $gcrid;
       if ($gcrid > 1)
         $rec['debet_curr'] = $rec['debet'] / $gcrid;
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' DP';
       $sql0 = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']} )";
       $sqli[] = $sql0;
       $rec['detailnote'] = $orig_detailnote;
     }


     //TODO: cek versi foreign currency
     //DP settlement: CHECK OUTSTANDING VALUE NYA DULU
     if ($this->get_var('odpamount') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;

       //check outstanding dp
       $sql = "SELECT SUM(COALESCE(a.debet,0)-COALESCE(a.credit,0)) AS dc FROM gl_transdetail a, gl_trans b
        WHERE b.is_posted='t' AND a.gltid=b.gltid AND a.coaid={$rec['coaid']} AND a.other_reff_code='{$rec['other_reff_code']}'
        AND a.coid=".intval($rec['coid']) ." AND a.gltid<>".intval($gaaid);
       $sisadp = $base->dbGetOne($sql);
       $mydp   = floatval($this->get_var('odpamount') * $gcrid);
       if (round($mydp,5) > round($sisadp,5))
       {
          $base->db->rollbackTrans();
          $this->tpl = $base->getMessagePage('Error Input: Nilai Pembalik DP ('.($this->get_var('odpamount') * $gcrid).') Tidak Boleh 
              lebih besar dari outstanding DP ('.$sisadp.').
                                          <br>'.$base->kcfg['backh']);
          return;
       }

       $rec['gttid_type'] = 5; //harus 5
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $this->get_var('odpamount') * $gcrid;
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' Settlement DP';
       $sql0 = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']} )";
       $sqli[] = $sql0;
       $rec['detailnote'] = $orig_detailnote;
     }

     //final a/p
     $beda = $debet - $credit;
     if ($beda <> 0)
     {
       $sql = "SELECT coaid_ap FROM mst_supplier a, gl_coa b WHERE a.coaid_ap=b.coaid AND a.coid={$rec['coid']} AND b.allow_post='t'";
       $coaid_ap = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ap;
       $rec['gttid_type'] = 6; //harus 6
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $beda;
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' A/P';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate ) VALUES 
         ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }
		 
		 
	$balance = $debet - $credit;
     	$balance = abs($balance);
	$balance = round($balance);
//	echo $balance;
     //if ($debet != $credit)
     if ($balance >= 0.01)
     {
     //echo "$debet != $credit <br>";$this->myprint_r($sqli);$base->db->rollbackTrans();exit;
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: Transaksi tidak balance . '.$debet.' != '.$credit.' .
                                            <br>'.$base->kcfg['backh']);
        return;
     }

     $sqli[] = "UPDATE gl_ap_ar SET mystatus=4 WHERE mytype=2 AND ref_text='{$rec['other_code']}' AND coid=".intval($rec['coid']);

     //$this->myprint_r($sqli);$base->db->rollbackTrans();exit;
//print_r($sqli); die();
     $ret = $base->array_execute($sqli);
     if($base->db->debug)
     {
        $base->db->rollBackTrans();
        die("DEBUG CX");
     }
     if ($ret == '')
     {
       $gltid_real = $gaaid;
       if (intval($gaaid) == 0)
       {
         $sql = "SELECT currval('gl_trans_gltid_seq')";
         $gltid_real = $base->dbGetOne($sql);
       }
        //$base->db->rollbackTrans(); 
       $base->db->commitTrans();
       $tpl = $base->getMessagePage("OK. please wait...
           <script>location.replace('?mod=finance_ap&cmd=input_ap&gaaid=$gltid_real&mystatus={$rec['glstatus']}&".MYSID."')</script>");
     }
     else
     {
        $base->db->rollbackTrans();
        $tpl = $base->getMessagePage('Error DB: '. $ret .' <br>'.$base->kcfg['backh']);
     }
	 

     $this->tpl = $tpl;
   }/*}}}*/



  //tmv3 ok
     function sub_input_ap_act_________ ($base)/*{{{*/
   {
     //$this->myprint_r($this->P); 
     $tid_tpo = $this->get_var('tid_tpo',array());
     $tpo = $this->get_var('tpo',array());
     $mystatus = $this->get_var('mystatus');
     //$this->myprint_r($this->P); 
     if ((count($tid_tpo)<1) && ($mystatus != 0) && ($this->get_var('dpamount',0)==0))
     {
       die('Harap memilih Penerimaan Barang');
     }
     //$list_tid_tpo = implode(',',$tid_tpo);
     $gaaid = $this->get_var('gaaid',0);
     $gltdid = $this->get_var('arr_retid',0);
     $pocode = $this->get_var('pocode');
     $coid = intval($this->get_var('coid'));
     $poid = intval($this->get_var('poid'));
     $coaid_pph = $this->get_var('coaid_pph', array());
//'lopi	 die($coaid_pph);
	 //var_dump($gltdid);
     if ($pocode == '')
     {
       $sql = "SELECT a.kode_spbgb AS pocode,b.coid,a.gcid, a.curr_rate FROM spb_gudang_besar a, mst_supplier b 
         WHERE a.po_id=$poid AND a.kode_supp=b.kode_supp";
       $rsc = $base->dbquery($sql);
       $pocode = $rsc->fields['pocode'];
       if ($coid == '') $coid = $rsc->fields['coid'];
       $this->Q['pocode'] = $pocode;
       $this->P['pocode'] = $pocode;
       $gcid = $rsc->fields['gcid'];
       $gcrid = $rsc->fields['curr_rate'];
     }
     else
     {
       $sql = "SELECT * FROM spb_gudang_besar a WHERE a.po_id=$poid";
       $rsc = $base->dbquery($sql);
       $gcid = $rsc->fields['gcid'];
       $gcrid = $rsc->fields['curr_rate'];

     }

     /*PAU: ambil dari PO
     $gcid = intval($this->get_var('gcid',1));
     */
     if ($gcid==0) $gcid = 1;
     if ($gcrid==0) $gcrid = 1;
     $ref_text = $this->get_var('ref_text');

     /////////////////
     //$this->myprint_r($this->P);

     //preparation: lock data untuk update list grn di A/P !!!
     $base->db->soft_error = true;
     $base->db->beginTrans();
     $sql = "select * from global_setup where setup_group='lock' AND setup_name='ap_list_grn' FOR UPDATE";
     $rs_lock = $base->dbquery($sql);
     $sql = "UPDATE global_setup SET modify_id={$_SESSION['userdata']->pid}, modify_time=NOW(), setup_link=$poid
       WHERE gsid={$rs_lock->fields['gsid']}" ; //untuk log saja
     	// die($sql);
     {
       $sql = "SELECT a.gltid,b.gltid AS gltid_payment , a.is_posted,
         b.detailnote, b.reff_code
         FROM gl_transdetail a 
         LEFT JOIN gl_transdetail b ON (a.reff_code=b.other_code AND a.coid=b.coid AND b.coaid=a.coaid AND a.gttid<>b.gttid)
         WHERE a.gltid=$gaaid AND a.gttid_type=6
         LIMIT 1";
       
	   $rs = $base->dbquery($sql);
       //bila sudah posting, check pakah sudah di payment blom ..
       if ($rs->fields['gltid_payment'] != '')
       {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: A/P yang sudah ada Paymentnya (GL SEQ:'.$rs->fields['gltid_payment'].
                                           ' ' . $rs->fields['detailnote'] . ' , ' . $rs->fields['reff_code'] .')
                                            tidak bisa dicancel. 
                                            <br>Hapus dulu payment tersebut.'.$base->kcfg['backh']);
        return;
       }
       else
       {
         //check bila tipe a/p INI ADALAH dp, bila dp sudah dibalik tidak bisa dihapus ...
         $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
         $coaid_dp = $base->dbGetOne($sql);
          $sql = "SELECT SUM(a.debet-a.credit) AS dc, MAX(a.gltid) AS max_gltid, MIN(a.gltid) AS min_gltid
          FROM gl_transdetail a, gl_trans b 
          WHERE b.is_posted='t' AND a.gltid=b.gltid AND a.coaid={$coaid_dp} AND a.other_reff_code='{$pocode}'
          AND a.coid=".intval($coid) ." AND a.gltid<>".intval($gaaid);
					
			
         $rs = $base->dbquery($sql);
         $sisadp = $rs->fields['dc'];
         $max_gltid = $rs->fields['max_gltid'];
         if ($rs->fields['min_gltid'] != $rs->fields['max_gltid'])
         {
           $max_gltid .= " , {$rs->fields['min_gltid']}";
         }
         //cari DP
         $sql = "SELECT SUM(debet-credit) FROM gl_transdetail WHERE coaid={$coaid_dp} AND gltid=$gaaid";
         $dp = $base->dbGetOne($sql);
         if ((($sisadp + $dp) >= 0) && ($dp > 0) && ($sisadp > 0))
         {
            $base->db->rollbackTrans();
            $this->tpl = $base->getMessagePage('Error Input: A/P ini memiliki DownPayment yang sudah ada settlementnya (GL SEQ#'.
                                           $max_gltid.') dan tidak bisa dicancel
                                                <br>Hapus dulu A/P settlement DP tersebut.'.$base->kcfg['backh']);
            return;
         }

         //lock dulu
         $sql = "SELECT a.gltid,b.gltdid,a.other_code,a.coid FROM gl_trans a, gl_transdetail b
           WHERE a.gltid=$gaaid AND b.gltid=$gaaid AND a.gltid=b.gltid
           FOR UPDATE";
         $rs = $base->dbquery($sql);

         $sqli = array();
         //unassign
         $sqli[] = "UPDATE gl_ap_ar SET mystatus=1 WHERE mytype=2 AND ref_text='{$rs->fields['other_code']}' AND coid=".intval($rs->fields['coid']);
         //copy
         $sql = "INSERT INTO gl_trans_backup SELECT * FROM gl_trans WHERE gltid=$gaaid";
         $sqli[] = $sql;
         $sql = "INSERT INTO gl_transdetail_backup SELECT * FROM gl_transdetail WHERE gltid=$gaaid";
         $sqli[] = $sql;
         //update whois del ...
         $sqli[] = "UPDATE gl_transdetail_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$gaaid";
         $sqli[] = "UPDATE gl_trans_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$gaaid";
         //skip check
         $sqli[] = "UPDATE gl_transdetail SET is_fast_update='t' WHERE gltid=$gaaid";
         //update gl_summary
         $sqli[] = "UPDATE gl_trans SET is_fast_update='t',is_posted='f' WHERE gltid=$gaaid";
         //delete
         $sql = "DELETE FROM gl_transdetail WHERE gltid=$gaaid";
         $sqli[] = $sql;
         $sql = "DELETE FROM gl_trans WHERE gltid=$gaaid";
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
               <script>location.replace('?mod=finance_ap&cmd=list_ap&".MYSID."')</script>");
           return;
         }
       }

     }

     //preparation: lock data bila kita update ??
     $rec =array();
     $old_data = array();
     $sqli = array();
     if ($gaaid <> 0)
     {
       //$sql = "SELECT * FROM gl_trans a, gl_transdetail b WHERE a.gltid=$gaaid AND b.gltid=$gaaid 
         //AND a.gltid=b.gltid FOR UPDATE";
       $sql = "SELECT * FROM gl_trans WHERE gltid=$gaaid";
       $rsu = $base->dbquery($sql);
       $old_data = $rsu->fields;
       $gltid = $gaaid;
       $old_other_code = $rsu->fields['other_code'];
       $old_coid = $rsu->fields['coid'];
     }
     else
     {
       $gltid = "currval('gl_trans_gltid_seq')";
     }

     $rec['gttid'] = 6;
     $rec['coid'] = $coid;
     $rec['modify_id'] = $_SESSION['userdata']->pid;
     $rec['trans_date'] = $this->get_var('mydate',date('Y-m-d'));
     
     $due_day      = ($this->get_var('due_day')=='')?$this->get_var('free_due'):$this->get_var('due_day');
     $invoice_date = $base->dbGetOne("SELECT DATE(tgl_faktur) FROM gl_ap_ar WHERE ref_text='".$this->get_var('ref_text',$old_data['other_code'])."'");
//		 echo $this->get_var('ref_text');
     //echo 'GUN'.$invoice_date;
		 //echo "SELECT DATE(tgl_faktur) FROM gl_ap_ar WHERE ref_text='".$this->get_var('ref_text',$old_data['other_code'])."'";
     //Jika tanggal jatuh tempo pembayaran berdasarkan tanggal tukar faktur, pake sript bawah
     $rec['reff_date']  = $base->dbGetOne("SELECT to_char(DATE('{$invoice_date}')+'$due_day days'::interval,'yyyy-mm-dd')"); //due A/P
    
     //Jika tanggal jatuh tempo pembayaran berdasarkan tanggal AP dibuat, pake script bawah
     //$rec['reff_date']  = $base->dbGetOne("SELECT to_char(DATE('{$rec['trans_date']}')+'$due_day days'::interval,'yyyy-mm-dd')"); //due A/P
      
     $rec['other_date'] = $this->get_var('faktur_date',date('Y-m-d'));
     $rec['other_code'] = $this->get_var('ref_text',$old_data['other_code']);
     $rec['other_text'] = $this->get_var('faktur_pajak');
     $rec['gcid']       = $gcid;
     $rec['curr_rate'] = $gcrid;
     $rec['reff_name'] = $this->get_var('pocode',$old_data['reff_name']);
     $rec['other_reff_code'] = $this->get_var('pocode',$old_data['reff_name']);
     $rec['recurring_note'] = $this->get_var('mynote');
     $rec['description'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";
		
    
     $price_m2 = $this->get_var('price_m2',array());
	 $pph_23_total = $this->get_var('pph_23_total', array());
	 $pph_23_persen = $this->get_var('pph23_persen', array());
		 
     $vols = $this->get_var('vols');
     $kode_satuans = $this->get_var('kode_satuans');
     $kode_brgs = $this->get_var('kode_brgs');
     $original_prices = $this->get_var('original_prices',array());

     $debet = $credit = 0;
     $subtotal = 0;
     $list_gltdid = '0';
     foreach ($price_m2 as $k=>$v)
     {
       if ($list_gltdid != '') $list_gltdid .= ',';
       $list_gltdid .= $k;
       $subtotal += ($vols[$k] * $v * $gcrid);
     }
     $total = $subtotal;

     //step 1: check bahwa data penerimaan barang belum dibuat A/P nya
     $sql = "SELECT other_id FROM gl_transdetail 
       WHERE gttid=6 AND gttid_type=1 AND other_reff_code='$pocode' AND gltid<>$gaaid
       AND other_id IN ($list_gltdid)
       LIMIT 1";
     $rscek = $base->dbquery($sql);
     if (!$rscek->EOF) //sudah ada
     {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: Salah satu dari penerimaan barang 
                                            yang dipilih sudah dibuat A/P nya. 
                                            <br>Silahkan pilih penerimaan yang lain.'.$base->kcfg['backh']);
        return;
     }

     //step 2: check bahwa yg bisa diupdate adalah yang belum di posted dan status <> 4
     if (($old_data['glstatus'] >= 3) || ($old_data['is_posted']=='t'))
     {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: A/P yang sudah final / approved / posted tidak bisa di edit.
                                            <br>'.$base->kcfg['backh']);
        return;
     }

     //discount dulu
     if ($this->get_var('discount_total') != '')
     {
       $rec['other_data'] = floatval($this->get_var('discount_total')) * $gcrid;
     }
     elseif ($this->get_var('discount') != '')
     {
       $rec['other_data'] = (floatval($this->get_var('discount'))/100) * $total;
     }
     $total -= floatval($rec['other_data']);
     //echo "INI: {$rec['other_data']} :: " . $this->get_var('discount_total');

     //retur
     $return_value = floatval($this->get_var('do_retur'));
     //echo "TEST 7: $return_value<br>";
     if ($return_value > 0)
     {
       $total -= $return_value;
     }

     //baru ppn
     
     if (floatval($this->get_var('ppn_amount')) != 0)
     {
       $rec['other_value'] = floatval($this->get_var('ppn_amount')) * $gcrid;
     }
     elseif (floatval($this->get_var('ppn')) != 0)
     {
       $rec['other_value'] = (floatval($this->get_var('ppn'))/100) * $total;
     }
     $total -= floatval($rec['other_value']);
		 
		 $rec['other_value'] = ($rec['other_value'] == '' ) ? 0 : $rec['other_value'];
		 

     $rec['glstatus'] = $mystatus;
     $rec['is_posted'] = 'f';
     //
     if ($gaaid == 0) //insert
     {
       //gl_trans
       $sql = "SELECT * FROM gl_trans WHERE 1=2";
       $rsi = $base->dbquery($sql);
       $rec['create_id'] = $_SESSION['userdata']->pid;
       $sqli[] = $base->db->getInsertSQL($rsi,$rec);
     }
     else
     {
       //unassign
       $sqli[] = "UPDATE gl_ap_ar SET mystatus=1 WHERE mytype=2 AND ref_text='{$old_other_code}' AND coid=".intval($old_coid);
       $sqli[] = $base->db->getUpdateSQL($rsu,$rec);
       //$sqli[] = "DELETE FROM gl_transdetail WHERE gltid=$gaaid";
       //langsung ekseksusi spy updat query
       $base->dbquery("DELETE FROM gl_transdetail WHERE gltid=$gaaid");
     }
     $rec['create_id'] = $_SESSION['userdata']->pid;

     $coaid_ap = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='NOTINVOICEDRECEIPTS_ACCT'");


     //gl_transdetail

     $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
     $rsd = $base->dbquery($sql);


     $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
     $coaid_retur = intval($base->dbGetOne($sql));
		if ($return_value > 0)
       {
		//  NEW sql_retur by Teguh
		$sql_retur = "SELECT (CASE WHEN -1 * vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN -1 * vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS dc, 
          SUM(debet_curr-credit_curr) AS dc_cur, 
          a.kode_brg,
          SUM(-1 * vol*c.isikecil) AS vol
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$rec['coid']}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
          --
          AND (CASE WHEN vol<0 THEN a.reff_id=$k ELSE true END)
          -- AND a.kode_brg='{$kode_brgs[$k]}'
		  AND a.gltdid IN ($gltdid)
          --
        GROUP BY a.vol, a.gltdid, a.trans_date,a.other_date,a.reff_id,(CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END)
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        HAVING SUM(debet-credit) > 0
          ";

         $rsr = $base->dbquery($sql_retur);
		}
     //detail per item
     $total_ppv = 0;
     foreach ($price_m2 as $k=>$v)
     {
       //retur
       if ($return_value > 0)
       {
         /*
         $sql = "SELECT a.gltdid,a.trans_date,b.kode_satuan,
           SUM(a.debet-a.credit) AS dc, SUM(a.debet_curr-a.credit_curr) AS dc_cur,
           SUM(vol*c.isikecil) AS vol
         FROM gl_transdetail a, mst_barang b, barang_satuan c 
         WHERE a.kode_brg=b.kode_brg AND a.kode_satuan=c.kode_satuan AND a.kode_brg=c.kode_brg AND 
         a.reff_date IS NULL
         AND coaid=$coaid_retur AND coid={$rec['coid']} AND reff_id=$k
         GROUP BY a.gltdid,a.trans_date,b.kode_satuan";
         */
         //echo $sql . '<br>';
		 //  OLD sql_retur 
		 /*
        $sql_retur = "SELECT (CASE WHEN -1 * vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN -1 * vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS dc, 
          SUM(debet_curr-credit_curr) AS dc_cur, 
          a.kode_brg,
          SUM(-1 * vol*c.isikecil) AS vol
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$rec['coid']}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
          --
          AND (CASE WHEN vol<0 THEN a.reff_id=$k ELSE true END)
          -- AND a.kode_brg='{$kode_brgs[$k]}'
		  AND a.gltdid IN ($gltdid)
          --
        GROUP BY a.vol, a.gltdid, a.trans_date,a.other_date,a.reff_id,(CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END)
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        HAVING SUM(debet-credit) > 0
          ";

         $rsr = $base->dbquery($sql_retur);*/
         //$this->myprint_r($sql_retur);

         while (!$rsr->EOF)
         {


           if (floatval($rsr->fields['dc']) > 0)
           {

			   $rec['coaid'] = $coaid_retur;
			   $rec['credit'] = floatval($rsr->fields['dc']);
			   if ($gcrid > 1)
				$rec['credit_curr'] = floatval($rsr->fields['dc_cur']);
			   else
				 $rec['credit_curr'] = 0;
			   $credit += $rec['credit'];
			   //$rec['reff_id'] = $k;
			   $rec['reff_id'] = $rsr->fields['retid'];
			   $rec['gttid_type'] = 20; //harus 20
			   $rec['kode_brg'] = $rsr->fields['kode_brg'];//$kode_brgs[$k];
			   $rec['vol'] = $rsr->fields['vol'];
			   $rec['kode_satuan'] = $rsr->fields['kode_satuan'];
			   //$rec['detailnote'] = "Pengurang A/P akibat retur: $k";
			   $rec['detailnote'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']} RETUR";
			   $rec['other_id'] = $k;
			   //$rec['other_date'] = $rsr->fields['tgl'];

			   $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, VOL, KODE_BRG, COID, GTTID, GTTID_TYPE, KODE_SATUAN, OTHER_DATE, OTHER_CODE, REFF_CODE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT , curr_rate, REFF_ID) VALUES 
				 (  '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}',{$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['vol']}, '{$rec['kode_brg']}', {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['kode_satuan']}', '{$rsr->fields['tgl']}', '{$rec['other_code']}', '{$rec['reff_code']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}' ,{$rec['curr_rate']}, {$rec['reff_id']})
			   ";
           }
           $rsr->moveNext();
         }


         $rec['credit'] = 0;
         $rec['credit_cur'] = 0;

       }

				
			 $gltdid = $base->dbGetOne("SELECT nextval('gl_transdetail_gltdid_seq')");
			 $rec['gltdid'] = $gltdid;
       $rec['gttid_type'] = 1; //harus 1
       $rec['vol'] = $vols[$k];
       $rec['kode_brg'] = $kode_brgs[$k];
       //harusnya pake nilai original, nanti bedanya masuk PPV
       $rec['debet'] = ($rec['vol'] * $original_prices[$k] * $gcrid);
			 
       if ($gcrid > 1)
         $rec['debet_curr'] =  ($rec['vol'] * $original_prices[$k]);
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       //Nilai yg diinput user
       $rec['other_subtotal'] = $rec['vol'] * $v * $gcrid;
       $rec['coaid'] = $coaid_ap;
       $rec['kode_satuan'] = $kode_satuans[$k];
       $rec['other_id'] = $k;
       $rec['detailnote_orig'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";
       $rec['detailnote'] = $rec['detailnote_orig'] . " vol:{$vols[$k]} {$kode_satuans[$k]}";

       //JANGAN ISI REF_DATE !!!
       $sqli[] = "INSERT INTO gl_transdetail ( gltdid, other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, KODE_BRG, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT , other_subtotal, curr_rate, vol, kode_satuan) VALUES 
         (  {$rec['gltdid']}, '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}',{$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, '{$rec['kode_brg']}', {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}' ,{$rec['other_subtotal']},{$rec['curr_rate']},{$vols[$k]},'{$kode_satuans[$k]}')
         ";
       $rec['detailnote'] = $rec['detailnote_orig'];

       if ($original_prices[$k] != $v)
       {
         //purchase price variance di credit, debetnya merevisi ap unbill
         if ($original_prices[$k] > $v)
         {
           $total_ppv += ($rec['vol'] * ($original_prices[$k] - $v) * $gcrid);
         }
         else //ga boleh
         {
            $base->db->rollbackTrans();
            $this->tpl = $base->getMessagePage('Error Input: Harga A/P ('.$v.') Tidak Boleh 
                lebih besar dari harga Original ('.$original_prices[$k].').
                                            <br>'.$base->kcfg['backh']);
            return;
         }
       }
			 $other_id_orig = $rec['other_id'];
			 
			 //pph23
			//echo 'PPH23 : ' . $pph_23_persen[$k]; die();
			 if(floatval($pph_23_persen[$k]) != 0)
			 {
					//$sql = "SELECT coaid FROM gl_coa WHERE default_account='T_LIABILITY_ACCT' AND allow_post='t'";
					//$coaid_pph23 = $base->dbGetOne($sql);
					
					$rec['coaid'] = $coaid_pph[$k];
					$rec['reff_id'] = $rec['gltdid'];
					$rec['gttid_type'] = 7; //harus 7
					unset($rec['kode_brg']);
					unset($rec['kode_satuan']);
					unset($rec['kode_gk']);
					unset($rec['vol']);
					unset($rec['debet']);
					unset($rec['debet_curr']);
					$rec['credit'] = ($pph_23_persen[$k]/100) * ($vols[$k] * $v * $gcrid);
					if ($gcrid > 1)
					 $rec['credit_curr'] = ($pph_23_persen[$k]/100) * ($vols[$k] * $v);
					else
					 $rec['credit_curr'] = 0;
					$credit += $rec['credit'];
					$orig_detailnote = $rec['detailnote'].'';
					$rec['detailnote'] .= ' PPH23 NPWP: '.$npwp;
					//$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
					$sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate, reff_id ) VALUES 
					 ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']}, '{$rec['reff_id']}')
					 ";
					$rec['detailnote'] = $orig_detailnote;
					$rec['other_id'] = $other_id_orig;
			 }

     }//end foreach price_m2

     if ($rec['other_id'] == '') $rec['other_id'] = 0;
     if ($rec['detailnote'] == '') $rec['detailnote'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";

     unset($rec['other_subtotal']);
     //PPV
     if ($total_ppv > 0)
     {
       $coaid_ppv = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='PPVOFFSET_ACCT' AND allow_post='t'");
       $rec['coaid'] = $coaid_ppv;
       $rec['gttid_type'] = 7; //harus 7
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $total_ppv;
       if ($gcrid > 1)
        $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' PPV';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;

     }

     //DISCOUNT
     if ($rec['other_data'] <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INCOME_PAYMENT' AND allow_post='t'";
       $coaid_disc = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_disc;
       $rec['gttid_type'] = 2; //harus 2
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $rec['other_data'];
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' DISCOUNT';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate ) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }

     //PPN
     if ($rec['other_value'] <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_PPN_MASUK' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;
       $rec['gttid_type'] = 3; //harus 3
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       $rec['debet'] = $rec['other_value'];
       if ($gcrid > 1)
         $rec['debet_curr'] = $rec['debet'] / $gcrid;
       else
         $rec['debet_curr'] = 0;

       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' PPN';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";


       $rec['detailnote'] = $orig_detailnote;
     }

     //Other Cost
     if ($this->get_var('biaya_transport') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_PURCHASE_TRANS_EXP' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;
       $rec['gttid_type'] = 4; //harus 4
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       $rec['debet'] = $this->get_var('biaya_transport') * $gcrid; //di atas blom dikali
       if ($gcrid > 1)
         $rec['debet_curr'] = $rec['debet'] / $gcrid;
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' OTHER';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }

     //DP (+) penerbitan baru
     if ($this->get_var('dpamount') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
       $coaid_dp = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_dp;
       $rec['gttid_type'] = 8; //harus 8
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       $rec['debet'] = $this->get_var('dpamount') * $gcrid;
       if ($gcrid > 1)
         $rec['debet_curr'] = $rec['debet'] / $gcrid;
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' DP';
       $sql0 = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']} )";
       $sqli[] = $sql0;
       $rec['detailnote'] = $orig_detailnote;
     }


     //TODO: cek versi foreign currency
     //DP settlement: CHECK OUTSTANDING VALUE NYA DULU
     if ($this->get_var('odpamount') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;

       //check outstanding dp
       $sql = "SELECT SUM(COALESCE(a.debet,0)-COALESCE(a.credit,0)) AS dc FROM gl_transdetail a, gl_trans b
        WHERE b.is_posted='t' AND a.gltid=b.gltid AND a.coaid={$rec['coaid']} AND a.other_reff_code='{$rec['other_reff_code']}'
        AND a.coid=".intval($rec['coid']) ." AND a.gltid<>".intval($gaaid);
       $sisadp = $base->dbGetOne($sql);
       if (($this->get_var('odpamount') * $gcrid) > $sisadp)
       {
          $base->db->rollbackTrans();
          $this->tpl = $base->getMessagePage('Error Input: Nilai Pembalik DP ('.($this->get_var('odpamount') * $gcrid).') Tidak Boleh 
              lebih besar dari outstanding DP ('.$sisadp.').
                                          <br>'.$base->kcfg['backh']);
          return;
       }

       $rec['gttid_type'] = 5; //harus 5
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $this->get_var('odpamount') * $gcrid;
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' Settlement DP';
       $sql0 = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']} )";
       $sqli[] = $sql0;
       $rec['detailnote'] = $orig_detailnote;
     }

     //final a/p
     $beda = $debet - $credit;
     if ($beda <> 0)
     {
       $sql = "SELECT coaid_ap FROM mst_supplier a, gl_coa b WHERE a.coaid_ap=b.coaid AND a.coid={$rec['coid']} AND b.allow_post='t'";
       $coaid_ap = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ap;
       $rec['gttid_type'] = 6; //harus 6
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $beda;
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' A/P';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate ) VALUES 
         ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }
		 
		 
	$balance = $debet - $credit;
     	$balance = abs($balance);
	$balance = round($balance);
//	echo $balance;
     //if ($debet != $credit)
     if ($balance >= 0.01)
     {
     //echo "$debet != $credit <br>";$this->myprint_r($sqli);$base->db->rollbackTrans();exit;
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: Transaksi tidak balance . '.$debet.' != '.$credit.' .
                                            <br>'.$base->kcfg['backh']);
        return;
     }

     $sqli[] = "UPDATE gl_ap_ar SET mystatus=4 WHERE mytype=2 AND ref_text='{$rec['other_code']}' AND coid=".intval($rec['coid']);

     //$this->myprint_r($sqli);$base->db->rollbackTrans();exit;
//print_r($sqli); die();
     $ret = $base->array_execute($sqli);
     if($base->db->debug)
     {
        $base->db->rollBackTrans();
        die("DEBUG CX");
     }
     if ($ret == '')
     {
       $gltid_real = $gaaid;
       if (intval($gaaid) == 0)
       {
         $sql = "SELECT currval('gl_trans_gltid_seq')";
         $gltid_real = $base->dbGetOne($sql);
       }
        //$base->db->rollbackTrans(); 
       $base->db->commitTrans();
       $tpl = $base->getMessagePage("OK. please wait...
           <script>location.replace('?mod=finance_ap&cmd=input_ap&gaaid=$gltid_real&mystatus={$rec['glstatus']}&".MYSID."')</script>");
     }
     else
     {
        $base->db->rollbackTrans();
        $tpl = $base->getMessagePage('Error DB: '. $ret .' <br>'.$base->kcfg['backh']);
     }
	 

     $this->tpl = $tpl;
   }/*}}}*/

   function sub_input_ap_act_jadul($base)/*{{{*/
   {
     //$this->myprint_r($this->P); 
     $tid_tpo = $this->get_var('tid_tpo',array());
     $mystatus = $this->get_var('mystatus');
     if ((count($tid_tpo)<1) && ($mystatus != 0) && ($this->get_var('dpamount',0)==0))
     {
       die('Harap memilih Penerimaan Barang');
     }
     //$list_tid_tpo = implode(',',$tid_tpo);
     $gaaid = $this->get_var('gaaid',0);
     $gltdid = $this->get_var('arr_retid',0);
     $pocode = $this->get_var('pocode');
     $coid = intval($this->get_var('coid'));
     $poid = intval($this->get_var('poid'));
     $coaid_pph = $this->get_var('coaid_pph', array());
	 //var_dump($gltdid);
     if ($pocode == '')
     {
       $sql = "SELECT a.kode_spbgb AS pocode,b.coid,a.gcid, a.curr_rate FROM spb_gudang_besar a, mst_supplier b 
         WHERE a.po_id=$poid AND a.kode_supp=b.kode_supp";
       $rsc = $base->dbquery($sql);
       $pocode = $rsc->fields['pocode'];
       if ($coid == '') $coid = $rsc->fields['coid'];
       $this->Q['pocode'] = $pocode;
       $this->P['pocode'] = $pocode;
       $gcid = $rsc->fields['gcid'];
       $gcrid = $rsc->fields['curr_rate'];
     }
     else
     {
       $sql = "SELECT * FROM spb_gudang_besar a WHERE a.po_id=$poid";
       $rsc = $base->dbquery($sql);
       $gcid = $rsc->fields['gcid'];
       $gcrid = $rsc->fields['curr_rate'];

     }

     /*PAU: ambil dari PO
     $gcid = intval($this->get_var('gcid',1));
     */
     if ($gcid==0) $gcid = 1;
     if ($gcrid==0) $gcrid = 1;
     $ref_text = $this->get_var('ref_text');

     /////////////////
     //$this->myprint_r($this->P);

     //preparation: lock data untuk update list grn di A/P !!!
     $base->db->soft_error = true;
     $base->db->beginTrans();
     $sql = "select * from global_setup where setup_group='lock' AND setup_name='ap_list_grn' FOR UPDATE";
     $rs_lock = $base->dbquery($sql);
     $sql = "UPDATE global_setup SET modify_id={$_SESSION['userdata']->pid}, modify_time=NOW(), setup_link=$poid
       WHERE gsid={$rs_lock->fields['gsid']}" ; //untuk log saja
     $base->dbquery($sql);

     //bila cancel, langsung aja delete
     if ($mystatus == 0)
     {
       $sql = "SELECT a.gltid,b.gltid AS gltid_payment , a.is_posted,
         b.detailnote, b.reff_code
         FROM gl_transdetail a 
         LEFT JOIN gl_transdetail b ON (a.reff_code=b.other_code AND a.coid=b.coid AND b.coaid=a.coaid AND a.gttid<>b.gttid)
         WHERE a.gltid=$gaaid AND a.gttid_type=6
         LIMIT 1";
       $rs = $base->dbquery($sql);
       //bila sudah posting, check pakah sudah di payment blom ..
       if ($rs->fields['gltid_payment'] != '')
       {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: A/P yang sudah ada Paymentnya (GL SEQ:'.$rs->fields['gltid_payment'].
                                           ' ' . $rs->fields['detailnote'] . ' , ' . $rs->fields['reff_code'] .')
                                            tidak bisa dicancel. 
                                            <br>Hapus dulu payment tersebut.'.$base->kcfg['backh']);
        return;
       }
       else
       {
         //check bila tipe a/p INI ADALAH dp, bila dp sudah dibalik tidak bisa dihapus ...
         $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
         $coaid_dp = $base->dbGetOne($sql);
          $sql = "SELECT SUM(a.debet-a.credit) AS dc, MAX(a.gltid) AS max_gltid, MIN(a.gltid) AS min_gltid
          FROM gl_transdetail a, gl_trans b 
          WHERE b.is_posted='t' AND a.gltid=b.gltid AND a.coaid={$coaid_dp} AND a.other_reff_code='{$pocode}'
          AND a.coid=".intval($coid) ." AND a.gltid<>".intval($gaaid);
					
			
         $rs = $base->dbquery($sql);
         $sisadp = $rs->fields['dc'];
         $max_gltid = $rs->fields['max_gltid'];
         if ($rs->fields['min_gltid'] != $rs->fields['max_gltid'])
         {
           $max_gltid .= " , {$rs->fields['min_gltid']}";
         }
         //cari DP
         $sql = "SELECT SUM(debet-credit) FROM gl_transdetail WHERE coaid={$coaid_dp} AND gltid=$gaaid";
         $dp = $base->dbGetOne($sql);
         if ((($sisadp + $dp) >= 0) && ($dp > 0) && ($sisadp > 0))
         {
            $base->db->rollbackTrans();
            $this->tpl = $base->getMessagePage('Error Input: A/P ini memiliki DownPayment yang sudah ada settlementnya (GL SEQ#'.
                                           $max_gltid.') dan tidak bisa dicancel
                                                <br>Hapus dulu A/P settlement DP tersebut.'.$base->kcfg['backh']);
            return;
         }

         //lock dulu
         $sql = "SELECT a.gltid,b.gltdid,a.other_code,a.coid FROM gl_trans a, gl_transdetail b
           WHERE a.gltid=$gaaid AND b.gltid=$gaaid AND a.gltid=b.gltid
           FOR UPDATE";
         $rs = $base->dbquery($sql);

         $sqli = array();
         //unassign
         $sqli[] = "UPDATE gl_ap_ar SET mystatus=1 WHERE mytype=2 AND ref_text='{$rs->fields['other_code']}' AND coid=".intval($rs->fields['coid']);
         //copy
         $sql = "INSERT INTO gl_trans_backup SELECT * FROM gl_trans WHERE gltid=$gaaid";
         $sqli[] = $sql;
         $sql = "INSERT INTO gl_transdetail_backup SELECT * FROM gl_transdetail WHERE gltid=$gaaid";
         $sqli[] = $sql;
         //update whois del ...
         $sqli[] = "UPDATE gl_transdetail_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$gaaid";
         $sqli[] = "UPDATE gl_trans_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$gaaid";
         //skip check
         $sqli[] = "UPDATE gl_transdetail SET is_fast_update='t' WHERE gltid=$gaaid";
         //update gl_summary
         $sqli[] = "UPDATE gl_trans SET is_fast_update='t',is_posted='f' WHERE gltid=$gaaid";
         //delete
         $sql = "DELETE FROM gl_transdetail WHERE gltid=$gaaid";
         $sqli[] = $sql;
         $sql = "DELETE FROM gl_trans WHERE gltid=$gaaid";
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
               <script>location.replace('?mod=finance_ap&cmd=list_ap&".MYSID."')</script>");
           return;
         }
       }

     }

     //preparation: lock data bila kita update ??
     $rec =array();
     $old_data = array();
     $sqli = array();
     if ($gaaid <> 0)
     {
       //$sql = "SELECT * FROM gl_trans a, gl_transdetail b WHERE a.gltid=$gaaid AND b.gltid=$gaaid 
         //AND a.gltid=b.gltid FOR UPDATE";
       $sql = "SELECT * FROM gl_trans WHERE gltid=$gaaid";
       $rsu = $base->dbquery($sql);
       $old_data = $rsu->fields;
       $gltid = $gaaid;
       $old_other_code = $rsu->fields['other_code'];
       $old_coid = $rsu->fields['coid'];
     }
     else
     {
       $gltid = "currval('gl_trans_gltid_seq')";
     }

     $rec['gttid'] = 6;
     $rec['coid'] = $coid;
     $rec['modify_id'] = $_SESSION['userdata']->pid;
     $rec['trans_date'] = $this->get_var('mydate',date('Y-m-d'));
     
     $due_day      = ($this->get_var('due_day')=='')?$this->get_var('free_due'):$this->get_var('due_day');
     $invoice_date = $base->dbGetOne("SELECT DATE(tgl_faktur) FROM gl_ap_ar WHERE ref_text='".$this->get_var('ref_text',$old_data['other_code'])."'");
//		 echo $this->get_var('ref_text');
     //echo 'GUN'.$invoice_date;
		 //echo "SELECT DATE(tgl_faktur) FROM gl_ap_ar WHERE ref_text='".$this->get_var('ref_text',$old_data['other_code'])."'";
     //Jika tanggal jatuh tempo pembayaran berdasarkan tanggal tukar faktur, pake sript bawah
     $rec['reff_date']  = $base->dbGetOne("SELECT to_char(DATE('{$invoice_date}')+'$due_day days'::interval,'yyyy-mm-dd')"); //due A/P
    
     //Jika tanggal jatuh tempo pembayaran berdasarkan tanggal AP dibuat, pake script bawah
     //$rec['reff_date']  = $base->dbGetOne("SELECT to_char(DATE('{$rec['trans_date']}')+'$due_day days'::interval,'yyyy-mm-dd')"); //due A/P
      
     $rec['other_date'] = $this->get_var('faktur_date',date('Y-m-d'));
     $rec['other_code'] = $this->get_var('ref_text',$old_data['other_code']);
     $rec['other_text'] = $this->get_var('faktur_pajak');
     $rec['gcid']       = $gcid;
     $rec['curr_rate'] = $gcrid;
     $rec['reff_name'] = $this->get_var('pocode',$old_data['reff_name']);
     $rec['other_reff_code'] = $this->get_var('pocode',$old_data['reff_name']);
     $rec['recurring_note'] = $this->get_var('mynote');
     $rec['description'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";
		
    
     $price_m2 = $this->get_var('price_m2',array());
	 $pph_23_total = $this->get_var('pph_23_total', array());
	 $pph_23_persen = $this->get_var('pph23_persen', array());
		 
     $vols = $this->get_var('vols');
     $kode_satuans = $this->get_var('kode_satuans');
     $kode_brgs = $this->get_var('kode_brgs');
     $original_prices = $this->get_var('original_prices',array());

     $debet = $credit = 0;
     $subtotal = 0;
     $list_gltdid = '0';
     foreach ($price_m2 as $k=>$v)
     {
       if ($list_gltdid != '') $list_gltdid .= ',';
       $list_gltdid .= $k;
       $subtotal += ($vols[$k] * $v * $gcrid);
     }
     $total = $subtotal;

     //step 1: check bahwa data penerimaan barang belum dibuat A/P nya
     $sql = "SELECT other_id FROM gl_transdetail 
       WHERE gttid=6 AND gttid_type=1 AND other_reff_code='$pocode' AND gltid<>$gaaid
       AND other_id IN ($list_gltdid)
       LIMIT 1";
     $rscek = $base->dbquery($sql);
     if (!$rscek->EOF) //sudah ada
     {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: Salah satu dari penerimaan barang 
                                            yang dipilih sudah dibuat A/P nya. 
                                            <br>Silahkan pilih penerimaan yang lain.'.$base->kcfg['backh']);
        return;
     }

     //step 2: check bahwa yg bisa diupdate adalah yang belum di posted dan status <> 4
     if (($old_data['glstatus'] >= 3) || ($old_data['is_posted']=='t'))
     {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: A/P yang sudah final / approved / posted tidak bisa di edit.
                                            <br>'.$base->kcfg['backh']);
        return;
     }

     //discount dulu
     if ($this->get_var('discount_total') != '')
     {
       $rec['other_data'] = floatval($this->get_var('discount_total')) * $gcrid;
     }
     elseif ($this->get_var('discount') != '')
     {
       $rec['other_data'] = (floatval($this->get_var('discount'))/100) * $total;
     }
     $total -= floatval($rec['other_data']);
     //echo "INI: {$rec['other_data']} :: " . $this->get_var('discount_total');

     //retur
     $return_value = floatval($this->get_var('do_retur'));
     //echo "TEST 7: $return_value<br>";
     if ($return_value > 0)
     {
       $total -= $return_value;
     }

     //baru ppn
     
     if (floatval($this->get_var('ppn_amount')) != 0)
     {
       $rec['other_value'] = floatval($this->get_var('ppn_amount')) * $gcrid;
     }
     elseif (floatval($this->get_var('ppn')) != 0)
     {
       $rec['other_value'] = (floatval($this->get_var('ppn'))/100) * ($total);
     }
     $total -= floatval($rec['other_value']);
		 
		 $rec['other_value'] = ($rec['other_value'] == '' ) ? 0 : $rec['other_value'];
		 

     $rec['glstatus'] = $mystatus;
     $rec['is_posted'] = 'f';
     //
     if ($gaaid == 0) //insert
     {
       //gl_trans
       $sql = "SELECT * FROM gl_trans WHERE 1=2";
       $rsi = $base->dbquery($sql);
       $rec['create_id'] = $_SESSION['userdata']->pid;
       $sqli[] = $base->db->getInsertSQL($rsi,$rec);
     }
     else
     {
       //unassign
       $sqli[] = "UPDATE gl_ap_ar SET mystatus=1 WHERE mytype=2 AND ref_text='{$old_other_code}' AND coid=".intval($old_coid);
       $sqli[] = $base->db->getUpdateSQL($rsu,$rec);
       //$sqli[] = "DELETE FROM gl_transdetail WHERE gltid=$gaaid";
       //langsung ekseksusi spy updat query
       $base->dbquery("DELETE FROM gl_transdetail WHERE gltid=$gaaid");
     }
     $rec['create_id'] = $_SESSION['userdata']->pid;

     $coaid_ap = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='NOTINVOICEDRECEIPTS_ACCT'");


     //gl_transdetail

     $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
     $rsd = $base->dbquery($sql);


     $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
     $coaid_retur = intval($base->dbGetOne($sql));
		if ($return_value > 0)
       {
		//  NEW sql_retur by Teguh
		$sql_retur = "SELECT (CASE WHEN -1 * vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN -1 * vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS dc, 
          SUM(debet_curr-credit_curr) AS dc_cur, 
          a.kode_brg,
          SUM(-1 * vol*c.isikecil) AS vol
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$rec['coid']}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
          --
          AND (CASE WHEN vol<0 THEN a.reff_id=$k ELSE true END)
          -- AND a.kode_brg='{$kode_brgs[$k]}'
		  AND a.gltdid IN ($gltdid)
          --
        GROUP BY a.vol, a.gltdid, a.trans_date,a.other_date,a.reff_id,(CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END)
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        HAVING SUM(debet-credit) > 0
          ";

         $rsr = $base->dbquery($sql_retur);
		}
     //detail per item
     $total_ppv = 0;
     foreach ($price_m2 as $k=>$v)
     {
       //retur
       if ($return_value > 0)
       {
         /*
         $sql = "SELECT a.gltdid,a.trans_date,b.kode_satuan,
           SUM(a.debet-a.credit) AS dc, SUM(a.debet_curr-a.credit_curr) AS dc_cur,
           SUM(vol*c.isikecil) AS vol
         FROM gl_transdetail a, mst_barang b, barang_satuan c 
         WHERE a.kode_brg=b.kode_brg AND a.kode_satuan=c.kode_satuan AND a.kode_brg=c.kode_brg AND 
         a.reff_date IS NULL
         AND coaid=$coaid_retur AND coid={$rec['coid']} AND reff_id=$k
         GROUP BY a.gltdid,a.trans_date,b.kode_satuan";
         */
         //echo $sql . '<br>';
		 //  OLD sql_retur 
		 /*
        $sql_retur = "SELECT (CASE WHEN -1 * vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN -1 * vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS dc, 
          SUM(debet_curr-credit_curr) AS dc_cur, 
          a.kode_brg,
          SUM(-1 * vol*c.isikecil) AS vol
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$rec['coid']}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
          --
          AND (CASE WHEN vol<0 THEN a.reff_id=$k ELSE true END)
          -- AND a.kode_brg='{$kode_brgs[$k]}'
		  AND a.gltdid IN ($gltdid)
          --
        GROUP BY a.vol, a.gltdid, a.trans_date,a.other_date,a.reff_id,(CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END)
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        HAVING SUM(debet-credit) > 0
          ";

         $rsr = $base->dbquery($sql_retur);*/
         //$this->myprint_r($sql_retur);

         while (!$rsr->EOF)
         {


           if (floatval($rsr->fields['dc']) > 0)
           {

           $rec['coaid'] = $coaid_retur;
           $rec['credit'] = floatval($rsr->fields['dc']);
           if ($gcrid > 1)
            $rec['credit_curr'] = floatval($rsr->fields['dc_cur']);
           else
             $rec['credit_curr'] = 0;
           $credit += $rec['credit'];
           //$rec['reff_id'] = $k;
           $rec['reff_id'] = $rsr->fields['retid'];
           $rec['gttid_type'] = 20; //harus 20
           $rec['kode_brg'] = $rsr->fields['kode_brg'];//$kode_brgs[$k];
           $rec['vol'] = $rsr->fields['vol'];
           $rec['kode_satuan'] = $rsr->fields['kode_satuan'];
           //$rec['detailnote'] = "Pengurang A/P akibat retur: $k";
           $rec['detailnote'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']} RETUR";
           $rec['other_id'] = $k;
           //$rec['other_date'] = $rsr->fields['tgl'];

           $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, VOL, KODE_BRG, COID, GTTID, GTTID_TYPE, KODE_SATUAN, OTHER_DATE, OTHER_CODE, REFF_CODE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT , curr_rate, REFF_ID) VALUES 
             (  '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}',{$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['vol']}, '{$rec['kode_brg']}', {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['kode_satuan']}', '{$rsr->fields['tgl']}', '{$rec['other_code']}', '{$rec['reff_code']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}' ,{$rec['curr_rate']}, {$rec['reff_id']})
           ";
           }
           $rsr->moveNext();
         }


         $rec['credit'] = 0;
         $rec['credit_cur'] = 0;

       }

				
			 $gltdid = $base->dbGetOne("SELECT nextval('gl_transdetail_gltdid_seq')");
			 $rec['gltdid'] = $gltdid;
       $rec['gttid_type'] = 1; //harus 1
       $rec['vol'] = $vols[$k];
       $rec['kode_brg'] = $kode_brgs[$k];
       //harusnya pake nilai original, nanti bedanya masuk PPV
       $rec['debet'] = ($rec['vol'] * $original_prices[$k] * $gcrid);
			 
       if ($gcrid > 1)
         $rec['debet_curr'] =  ($rec['vol'] * $original_prices[$k]);
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       //Nilai yg diinput user
       $rec['other_subtotal'] = $rec['vol'] * $v * $gcrid;
       $rec['coaid'] = $coaid_ap;
       $rec['kode_satuan'] = $kode_satuans[$k];
       $rec['other_id'] = $k;
       $rec['detailnote_orig'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";
       $rec['detailnote'] = $rec['detailnote_orig'] . " vol:{$vols[$k]} {$kode_satuans[$k]}";

       //JANGAN ISI REF_DATE !!!
       $sqli[] = "INSERT INTO gl_transdetail ( gltdid, other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, KODE_BRG, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT , other_subtotal, curr_rate, vol, kode_satuan) VALUES 
         (  {$rec['gltdid']}, '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}',{$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, '{$rec['kode_brg']}', {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}' ,{$rec['other_subtotal']},{$rec['curr_rate']},{$vols[$k]},'{$kode_satuans[$k]}')
         ";
       $rec['detailnote'] = $rec['detailnote_orig'];

       if ($original_prices[$k] != $v)
       {
         //purchase price variance di credit, debetnya merevisi ap unbill
         if ($original_prices[$k] > $v)
         {
           $total_ppv += ($rec['vol'] * ($original_prices[$k] - $v) * $gcrid);
         }
         else //ga boleh
         {
            $base->db->rollbackTrans();
            $this->tpl = $base->getMessagePage('Error Input: Harga A/P ('.$v.') Tidak Boleh 
                lebih besar dari harga Original ('.$original_prices[$k].').
                                            <br>'.$base->kcfg['backh']);
            return;
         }
       }
			 $other_id_orig = $rec['other_id'];
			 //pph23
			//echo 'PPH23 : ' . $pph_23_persen[$k]; die();
			 if(floatval($pph_23_persen[$k]) != 0)
			 {
					//$sql = "SELECT coaid FROM gl_coa WHERE default_account='T_LIABILITY_ACCT' AND allow_post='t'";
					//$coaid_pph23 = $base->dbGetOne($sql);
					
          $rec['coaid'] = $coaid_pph[$k];
					$rec['reff_id'] = $rec['gltdid'];
					$rec['gttid_type'] = 7; //harus 7
					unset($rec['kode_brg']);
					unset($rec['kode_satuan']);
					unset($rec['kode_gk']);
					unset($rec['vol']);
					unset($rec['debet']);
					unset($rec['debet_curr']);
					$rec['credit'] = ($pph_23_persen[$k]/100) * ($vols[$k] * $v * $gcrid);
					if ($gcrid > 1)
					 $rec['credit_curr'] = ($pph_23_persen[$k]/100) * ($vols[$k] * $v);
					else
					 $rec['credit_curr'] = 0;
					$credit += $rec['credit'];
					$orig_detailnote = $rec['detailnote'].'';
					$rec['detailnote'] .= ' PPH23 NPWP: '.$npwp;
					//$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
					$sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate, reff_id ) VALUES 
					 ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']}, '{$rec['reff_id']}')
					 ";
					$rec['detailnote'] = $orig_detailnote;
					$rec['other_id'] = $other_id_orig;
			 }

     }//end foreach price_m2

     if ($rec['other_id'] == '') $rec['other_id'] = 0;
     if ($rec['detailnote'] == '') $rec['detailnote'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";

     unset($rec['other_subtotal']);
     //PPV
     if ($total_ppv > 0)
     {
       $coaid_ppv = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='PPVOFFSET_ACCT' AND allow_post='t'");
       $rec['coaid'] = $coaid_ppv;
       $rec['gttid_type'] = 7; //harus 7
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $total_ppv;
       if ($gcrid > 1)
        $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' PPV';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;

     }

     //DISCOUNT
     if ($rec['other_data'] <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INCOME_PAYMENT' AND allow_post='t'";
       $coaid_disc = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_disc;
       $rec['gttid_type'] = 2; //harus 2
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $rec['other_data'];
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' DISCOUNT';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate ) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }

     //PPN
     if ($rec['other_value'] <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_PPN_MASUK' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;
       $rec['gttid_type'] = 3; //harus 3
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       $rec['debet'] = $rec['other_value'];
       if ($gcrid > 1)
         $rec['debet_curr'] = $rec['debet'] / $gcrid;
       else
         $rec['debet_curr'] = 0;

       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' PPN';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";


       $rec['detailnote'] = $orig_detailnote;
     }

     //Other Cost
     if ($this->get_var('biaya_transport') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_PURCHASE_TRANS_EXP' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;
       $rec['gttid_type'] = 4; //harus 4
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       $rec['debet'] = $this->get_var('biaya_transport') * $gcrid; //di atas blom dikali
       if ($gcrid > 1)
         $rec['debet_curr'] = $rec['debet'] / $gcrid;
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' OTHER';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }

     //DP (+) penerbitan baru
     if ($this->get_var('dpamount') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
       $coaid_dp = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_dp;
       $rec['gttid_type'] = 8; //harus 8
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       $rec['debet'] = $this->get_var('dpamount') * $gcrid;
       if ($gcrid > 1)
         $rec['debet_curr'] = $rec['debet'] / $gcrid;
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' DP';
       $sql0 = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']} )";
       $sqli[] = $sql0;
       $rec['detailnote'] = $orig_detailnote;
     }


     //TODO: cek versi foreign currency
     //DP settlement: CHECK OUTSTANDING VALUE NYA DULU
     if ($this->get_var('odpamount') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;

       //check outstanding dp
       $sql = "SELECT SUM(COALESCE(a.debet,0)-COALESCE(a.credit,0)) AS dc FROM gl_transdetail a, gl_trans b
        WHERE b.is_posted='t' AND a.gltid=b.gltid AND a.coaid={$rec['coaid']} AND a.other_reff_code='{$rec['other_reff_code']}'
        AND a.coid=".intval($rec['coid']) ." AND a.gltid<>".intval($gaaid);
       $sisadp = $base->dbGetOne($sql);
       if (($this->get_var('odpamount') * $gcrid) > $sisadp)
       {
          $base->db->rollbackTrans();
          $this->tpl = $base->getMessagePage('Error Input: Nilai Pembalik DP ('.($this->get_var('odpamount') * $gcrid).') Tidak Boleh 
              lebih besar dari outstanding DP ('.$sisadp.').
                                          <br>'.$base->kcfg['backh']);
          return;
       }

       $rec['gttid_type'] = 5; //harus 5
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $this->get_var('odpamount') * $gcrid;
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' Settlement DP';
       $sql0 = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']} )";
       $sqli[] = $sql0;
       $rec['detailnote'] = $orig_detailnote;
     }

     //final a/p
     $beda = $debet - $credit;
     if ($beda <> 0)
     {
       $sql = "SELECT coaid_ap FROM mst_supplier a, gl_coa b WHERE a.coaid_ap=b.coaid AND a.coid={$rec['coid']} AND b.allow_post='t'";
       $coaid_ap = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ap;
       $rec['gttid_type'] = 6; //harus 6
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $beda;
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' A/P';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate ) VALUES 
         ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }
		 
		 
	$balance = $debet - $credit;
     	$balance = abs($balance);
	$balance = round($balance);
//	echo $balance;
     //if ($debet != $credit)
     if ($balance >= 0.01)
     {
     //echo "$debet != $credit <br>";$this->myprint_r($sqli);$base->db->rollbackTrans();exit;
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: Transaksi tidak balance . '.$debet.' != '.$credit.' .
                                            <br>'.$base->kcfg['backh']);
        return;
     }

     $sqli[] = "UPDATE gl_ap_ar SET mystatus=4 WHERE mytype=2 AND ref_text='{$rec['other_code']}' AND coid=".intval($rec['coid']);

     //$this->myprint_r($sqli);$base->db->rollbackTrans();exit;
//print_r($sqli); die();
     $ret = $base->array_execute($sqli);
     if($base->db->debug)
     {
        $base->db->rollBackTrans();
        die("DEBUG CX");
     }
     if ($ret == '')
     {
       $gltid_real = $gaaid;
       if (intval($gaaid) == 0)
       {
         $sql = "SELECT currval('gl_trans_gltid_seq')";
         $gltid_real = $base->dbGetOne($sql);
       }
        //$base->db->rollbackTrans(); 
       $base->db->commitTrans();
       $tpl = $base->getMessagePage("OK. please wait...
           <script>location.replace('?mod=finance_ap&cmd=input_ap&gaaid=$gltid_real&mystatus={$rec['glstatus']}&".MYSID."')</script>");
     }
     else
     {
        $base->db->rollbackTrans();
        $tpl = $base->getMessagePage('Error DB: '. $ret .' <br>'.$base->kcfg['backh']);
     }
	 

     $this->tpl = $tpl;
   }/*}}}*/

   function sub_input_ap_act_OLDDDD ($base)/*{{{*/
   {
     //$base->db->debug = true;
     //$this->myprint_r($this->P); 
     $tid_tpo = $this->get_var('tid_tpo',array());
     $mystatus = $this->get_var('mystatus');
     if ((count($tid_tpo)<1) && ($mystatus != 0) && ($this->get_var('dpamount',0)==0))
     {
       die('Harap memilih Penerimaan Barang');
     }
     //$list_tid_tpo = implode(',',$tid_tpo);
     $gaaid = $this->get_var('gaaid',0);
     $pocode = $this->get_var('pocode');
     $coid = intval($this->get_var('coid'));
     $poid = intval($this->get_var('poid'));
     $coaid_pph = $this->get_var('coaid_pph', array());
     if ($pocode == '')
     {
       $sql = "SELECT a.kode_spbgb AS pocode,b.coid,a.gcid, a.curr_rate FROM spb_gudang_besar a, mst_supplier b 
         WHERE a.po_id=$poid AND a.kode_supp=b.kode_supp";
       $rsc = $base->dbquery($sql);
       $pocode = $rsc->fields['pocode'];
       if ($coid == '') $coid = $rsc->fields['coid'];
       $this->Q['pocode'] = $pocode;
       $this->P['pocode'] = $pocode;
       $gcid = $rsc->fields['gcid'];
       $gcrid = $rsc->fields['curr_rate'];
     }
     else
     {
       $sql = "SELECT * FROM spb_gudang_besar a WHERE a.po_id=$poid";
       $rsc = $base->dbquery($sql);
       $gcid = $rsc->fields['gcid'];
       $gcrid = $rsc->fields['curr_rate'];

     }

     /*PAU: ambil dari PO
     $gcid = intval($this->get_var('gcid',1));
     */
     if ($gcid==0) $gcid = 1;
     if ($gcrid==0) $gcrid = 1;
     $ref_text = $this->get_var('ref_text');

     /////////////////
     //$this->myprint_r($this->P);

     //preparation: lock data untuk update list grn di A/P !!!
     $base->db->soft_error = true;
     $base->db->beginTrans();
     $sql = "select * from global_setup where setup_group='lock' AND setup_name='ap_list_grn' FOR UPDATE";
     $rs_lock = $base->dbquery($sql);
     $sql = "UPDATE global_setup SET modify_id={$_SESSION['userdata']->pid}, modify_time=NOW(), setup_link=$poid
       WHERE gsid={$rs_lock->fields['gsid']}" ; //untuk log saja
     $base->dbquery($sql);

     //bila cancel, langsung aja delete
     if ($mystatus == 0)
     {
       $sql = "SELECT a.gltid,b.gltid AS gltid_payment , a.is_posted,
         b.detailnote, b.reff_code
         FROM gl_transdetail a 
         LEFT JOIN gl_transdetail b ON (a.reff_code=b.other_code AND a.coid=b.coid AND b.coaid=a.coaid AND a.gttid<>b.gttid)
         WHERE a.gltid=$gaaid AND a.gttid_type=6
         LIMIT 1";
       $rs = $base->dbquery($sql);
       //bila sudah posting, check pakah sudah di payment blom ..
       if ($rs->fields['gltid_payment'] != '')
       {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: A/P yang sudah ada Paymentnya (GL SEQ:'.$rs->fields['gltid_payment'].
                                           ' ' . $rs->fields['detailnote'] . ' , ' . $rs->fields['reff_code'] .')
                                            tidak bisa dicancel. 
                                            <br>Hapus dulu payment tersebut.'.$base->kcfg['backh']);
        return;
       }
       else
       {
         //check bila tipe a/p INI ADALAH dp, bila dp sudah dibalik tidak bisa dihapus ...
         $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
         $coaid_dp = $base->dbGetOne($sql);
          $sql = "SELECT SUM(a.debet-a.credit) AS dc, MAX(a.gltid) AS max_gltid, MIN(a.gltid) AS min_gltid
          FROM gl_transdetail a, gl_trans b 
          WHERE b.is_posted='t' AND a.gltid=b.gltid AND a.coaid={$coaid_dp} AND a.other_reff_code='{$pocode}'
          AND a.coid=".intval($coid) ." AND a.gltid<>".intval($gaaid);
					
			
         $rs = $base->dbquery($sql);
         $sisadp = $rs->fields['dc'];
         $max_gltid = $rs->fields['max_gltid'];
         if ($rs->fields['min_gltid'] != $rs->fields['max_gltid'])
         {
           $max_gltid .= " , {$rs->fields['min_gltid']}";
         }
         //cari DP
         $sql = "SELECT SUM(debet-credit) FROM gl_transdetail WHERE coaid={$coaid_dp} AND gltid=$gaaid";
         $dp = $base->dbGetOne($sql);
         if ((($sisadp + $dp) >= 0) && ($dp > 0) && ($sisadp > 0))
         {
            $base->db->rollbackTrans();
            $this->tpl = $base->getMessagePage('Error Input: A/P ini memiliki DownPayment yang sudah ada settlementnya (GL SEQ#'.
                                           $max_gltid.') dan tidak bisa dicancel
                                                <br>Hapus dulu A/P settlement DP tersebut.'.$base->kcfg['backh']);
            return;
         }

         //lock dulu
         $sql = "SELECT a.gltid,b.gltdid,a.other_code,a.coid FROM gl_trans a, gl_transdetail b
           WHERE a.gltid=$gaaid AND b.gltid=$gaaid AND a.gltid=b.gltid
           FOR UPDATE";
         $rs = $base->dbquery($sql);

         $sqli = array();
         //unassign
         $sqli[] = "UPDATE gl_ap_ar SET mystatus=1 WHERE mytype=2 AND ref_text='{$rs->fields['other_code']}' AND coid=".intval($rs->fields['coid']);
         //copy
         $sql = "INSERT INTO gl_trans_backup SELECT * FROM gl_trans WHERE gltid=$gaaid";
         $sqli[] = $sql;
         $sql = "INSERT INTO gl_transdetail_backup SELECT * FROM gl_transdetail WHERE gltid=$gaaid";
         $sqli[] = $sql;
         //update whois del ...
         $sqli[] = "UPDATE gl_transdetail_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$gaaid";
         $sqli[] = "UPDATE gl_trans_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$gaaid";
         //skip check
         $sqli[] = "UPDATE gl_transdetail SET is_fast_update='t' WHERE gltid=$gaaid";
         //update gl_summary
         $sqli[] = "UPDATE gl_trans SET is_fast_update='t',is_posted='f' WHERE gltid=$gaaid";
         //delete
         $sql = "DELETE FROM gl_transdetail WHERE gltid=$gaaid";
         $sqli[] = $sql;
         $sql = "DELETE FROM gl_trans WHERE gltid=$gaaid";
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
               <script>location.replace('?mod=finance_ap&cmd=list_ap&".MYSID."')</script>");
           return;
         }
       }

     }

     //preparation: lock data bila kita update ??
     $rec =array();
     $old_data = array();
     $sqli = array();
     if ($gaaid <> 0)
     {
       //$sql = "SELECT * FROM gl_trans a, gl_transdetail b WHERE a.gltid=$gaaid AND b.gltid=$gaaid 
         //AND a.gltid=b.gltid FOR UPDATE";
       $sql = "SELECT * FROM gl_trans WHERE gltid=$gaaid";
       $rsu = $base->dbquery($sql);
       $old_data = $rsu->fields;
       $gltid = $gaaid;
       $old_other_code = $rsu->fields['other_code'];
       $old_coid = $rsu->fields['coid'];
     }
     else
     {
       $gltid = "currval('gl_trans_gltid_seq')";
     }

     $rec['gttid'] = 6;
     $rec['coid'] = $coid;
     $rec['modify_id'] = $_SESSION['userdata']->pid;
     $rec['trans_date'] = $this->get_var('mydate',date('Y-m-d'));
     
     $due_day      = ($this->get_var('due_day')=='')?$this->get_var('free_due'):$this->get_var('due_day');
     $invoice_date = $base->dbGetOne("SELECT DATE(tgl_faktur) FROM gl_ap_ar WHERE ref_text='".$this->get_var('ref_text',$old_data['other_code'])."'");
//		 echo $this->get_var('ref_text');
     //echo 'GUN'.$invoice_date;
		 //echo "SELECT DATE(tgl_faktur) FROM gl_ap_ar WHERE ref_text='".$this->get_var('ref_text',$old_data['other_code'])."'";
     //Jika tanggal jatuh tempo pembayaran berdasarkan tanggal tukar faktur, pake sript bawah
     $rec['reff_date']  = $base->dbGetOne("SELECT to_char(DATE('{$invoice_date}')+'$due_day days'::interval,'yyyy-mm-dd')"); //due A/P
    
     //Jika tanggal jatuh tempo pembayaran berdasarkan tanggal AP dibuat, pake script bawah
     //$rec['reff_date']  = $base->dbGetOne("SELECT to_char(DATE('{$rec['trans_date']}')+'$due_day days'::interval,'yyyy-mm-dd')"); //due A/P
      
     $rec['other_date'] = $this->get_var('faktur_date',date('Y-m-d'));
     $rec['other_code'] = $this->get_var('ref_text',$old_data['other_code']);
     $rec['other_text'] = $this->get_var('faktur_pajak');
     $rec['gcid']       = $gcid;
     $rec['curr_rate'] = $gcrid;
     $rec['reff_name'] = $this->get_var('pocode',$old_data['reff_name']);
     $rec['other_reff_code'] = $this->get_var('pocode',$old_data['reff_name']);
     $rec['recurring_note'] = $this->get_var('mynote');
     $rec['description'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";
		
    
     $price_m2 = $this->get_var('price_m2',array());
	 $pph_23_total = $this->get_var('pph_23_total', array());
	 $pph_23_persen = $this->get_var('pph23_persen', array());
		 
     $vols = $this->get_var('vols');
     $kode_satuans = $this->get_var('kode_satuans');
     $kode_brgs = $this->get_var('kode_brgs');
     $original_prices = $this->get_var('original_prices',array());

     $debet = $credit = 0;
     $subtotal = 0;
     $list_gltdid = '0';
     foreach ($price_m2 as $k=>$v)
     {
       if ($list_gltdid != '') $list_gltdid .= ',';
       $list_gltdid .= $k;
       $subtotal += ($vols[$k] * $v * $gcrid);
     }
     $total = $subtotal;

     //step 1: check bahwa data penerimaan barang belum dibuat A/P nya
     $sql = "SELECT other_id FROM gl_transdetail 
       WHERE gttid=6 AND gttid_type=1 AND other_reff_code='$pocode' AND gltid<>$gaaid
       AND other_id IN ($list_gltdid)
       LIMIT 1";
     $rscek = $base->dbquery($sql);
     if (!$rscek->EOF) //sudah ada
     {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: Salah satu dari penerimaan barang 
                                            yang dipilih sudah dibuat A/P nya. 
                                            <br>Silahkan pilih penerimaan yang lain.'.$base->kcfg['backh']);
        return;
     }

     //step 2: check bahwa yg bisa diupdate adalah yang belum di posted dan status <> 4
     if (($old_data['glstatus'] >= 3) || ($old_data['is_posted']=='t'))
     {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: A/P yang sudah final / approved / posted tidak bisa di edit.
                                            <br>'.$base->kcfg['backh']);
        return;
     }

     //discount dulu
     if ($this->get_var('discount_total') != '')
     {
       $rec['other_data'] = floatval($this->get_var('discount_total')) * $gcrid;
     }
     elseif ($this->get_var('discount') != '')
     {
       $rec['other_data'] = (floatval($this->get_var('discount'))/100) * $total;
     }
     $total -= floatval($rec['other_data']);
     //echo "INI: {$rec['other_data']} :: " . $this->get_var('discount_total');

     //retur
     $return_value = floatval($this->get_var('do_retur'));
     //echo "TEST 7: $return_value<br>";
     if ($return_value > 0)
     {
       $total -= $return_value;
     }

     //baru ppn
     
     if (floatval($this->get_var('ppn_amount')) != 0)
     {
       $rec['other_value'] = floatval($this->get_var('ppn_amount')) * $gcrid;
     }
     elseif (floatval($this->get_var('ppn')) != 0)
     {
       $rec['other_value'] = (floatval($this->get_var('ppn'))/100) * $total;
     }
     $total -= floatval($rec['other_value']);
		 
		 $rec['other_value'] = ($rec['other_value'] == '' ) ? 0 : $rec['other_value'];
		 

     $rec['glstatus'] = $mystatus;
     $rec['is_posted'] = 'f';
     //
     if ($gaaid == 0) //insert
     {
       //gl_trans
       $sql = "SELECT * FROM gl_trans WHERE 1=2";
       $rsi = $base->dbquery($sql);
       $rec['create_id'] = $_SESSION['userdata']->pid;
       $sqli[] = $base->db->getInsertSQL($rsi,$rec);
     }
     else
     {
       //unassign
       $sqli[] = "UPDATE gl_ap_ar SET mystatus=1 WHERE mytype=2 AND ref_text='{$old_other_code}' AND coid=".intval($old_coid);
       $sqli[] = $base->db->getUpdateSQL($rsu,$rec);
       //$sqli[] = "DELETE FROM gl_transdetail WHERE gltid=$gaaid";
       //langsung ekseksusi spy updat query
       $base->dbquery("DELETE FROM gl_transdetail WHERE gltid=$gaaid");
     }
     $rec['create_id'] = $_SESSION['userdata']->pid;

     $coaid_ap = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='NOTINVOICEDRECEIPTS_ACCT'");


     //gl_transdetail

     $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
     $rsd = $base->dbquery($sql);


     $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'";
     $coaid_retur = intval($base->dbGetOne($sql));

     //detail per item
     $total_ppv = 0;
     foreach ($price_m2 as $k=>$v)
     {
       //retur
       if ($return_value > 0)
       {
         /*
         $sql = "SELECT a.gltdid,a.trans_date,b.kode_satuan,
           SUM(a.debet-a.credit) AS dc, SUM(a.debet_curr-a.credit_curr) AS dc_cur,
           SUM(vol*c.isikecil) AS vol
         FROM gl_transdetail a, mst_barang b, barang_satuan c 
         WHERE a.kode_brg=b.kode_brg AND a.kode_satuan=c.kode_satuan AND a.kode_brg=c.kode_brg AND 
         a.reff_date IS NULL
         AND coaid=$coaid_retur AND coid={$rec['coid']} AND reff_id=$k
         GROUP BY a.gltdid,a.trans_date,b.kode_satuan";
         */
         //echo $sql . '<br>';
        $sql_retur = "SELECT (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
          format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
          SUM(debet-credit) AS dc, 
          SUM(debet_curr-credit_curr) AS dc_cur, 
          a.kode_brg,
          SUM(-1 * vol*c.isikecil) AS vol
            FROM gl_transdetail a, mst_barang b, barang_satuan c
            WHERE reff_date IS NULL
          AND coaid=$coaid_retur AND coid={$rec['coid']}
          AND a.kode_brg=b.kode_brg 
          AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
          --
          AND (CASE WHEN vol<0 THEN a.reff_id=$k ELSE true END)
          AND a.kode_brg='{$kode_brgs[$k]}'
          --
        GROUP BY (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END)
        ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
        HAVING SUM(debet-credit) > 0
          ";

         $rsr = $base->dbquery($sql_retur);
         //$this->myprint_r($sql_retur);

         while (!$rsr->EOF)
         {


           if (floatval($rsr->fields['dc']) > 0)
           {

           $rec['coaid'] = $coaid_retur;
           $rec['credit'] = floatval($rsr->fields['dc']);
           if ($gcrid > 1)
            $rec['credit_curr'] = floatval($rsr->fields['dc_cur']);
           else
             $rec['credit_curr'] = 0;
           $credit += $rec['credit'];
           //$rec['reff_id'] = $k;
           $rec['reff_id'] = $rsr->fields['retid'];
           $rec['gttid_type'] = 20; //harus 20
           $rec['kode_brg'] = $kode_brgs[$k];
           $rec['vol'] = $rsr->fields['vol'];
           $rec['kode_satuan'] = $rsr->fields['kode_satuan'];
           //$rec['detailnote'] = "Pengurang A/P akibat retur: $k";
           $rec['detailnote'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']} RETUR";
           $rec['other_id'] = $k;
           //$rec['other_date'] = $rsr->fields['tgl'];

           $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, VOL, KODE_BRG, COID, GTTID, GTTID_TYPE, KODE_SATUAN, OTHER_DATE, OTHER_CODE, REFF_CODE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT , curr_rate, REFF_ID) VALUES 
             (  '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}',{$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['vol']}, '{$rec['kode_brg']}', {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['kode_satuan']}', '{$rsr->fields['tgl']}', '{$rec['other_code']}', '{$rec['reff_code']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}' ,{$rec['curr_rate']}, {$rec['reff_id']})
           ";
           }
           $rsr->moveNext();
         }


         $rec['credit'] = 0;
         $rec['credit_cur'] = 0;

       }

				
			 $gltdid = $base->dbGetOne("SELECT nextval('gl_transdetail_gltdid_seq')");
			 $rec['gltdid'] = $gltdid;
       $rec['gttid_type'] = 1; //harus 1
       $rec['vol'] = $vols[$k];
       $rec['kode_brg'] = $kode_brgs[$k];
       //harusnya pake nilai original, nanti bedanya masuk PPV
       $rec['debet'] = ($rec['vol'] * $original_prices[$k] * $gcrid);
			 
       if ($gcrid > 1)
         $rec['debet_curr'] =  ($rec['vol'] * $original_prices[$k]);
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       //Nilai yg diinput user
       $rec['other_subtotal'] = $rec['vol'] * $v * $gcrid;
       $rec['coaid'] = $coaid_ap;
       $rec['kode_satuan'] = $kode_satuans[$k];
       $rec['other_id'] = $k;
       $rec['detailnote_orig'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";
       $rec['detailnote'] = $rec['detailnote_orig'] . " vol:{$vols[$k]} {$kode_satuans[$k]}";

       //JANGAN ISI REF_DATE !!!
       $sqli[] = "INSERT INTO gl_transdetail ( gltdid, other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, KODE_BRG, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT , other_subtotal, curr_rate, vol, kode_satuan) VALUES 
         (  {$rec['gltdid']}, '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}',{$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, '{$rec['kode_brg']}', {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}' ,{$rec['other_subtotal']},{$rec['curr_rate']},{$vols[$k]},'{$kode_satuans[$k]}')
         ";
       $rec['detailnote'] = $rec['detailnote_orig'];

       if ($original_prices[$k] != $v)
       {
         //purchase price variance di credit, debetnya merevisi ap unbill
         if ($original_prices[$k] > $v)
         {
           $total_ppv += ($rec['vol'] * ($original_prices[$k] - $v) * $gcrid);
         }
         else //ga boleh
         {
            $base->db->rollbackTrans();
            $this->tpl = $base->getMessagePage('Error Input: Harga A/P ('.$v.') Tidak Boleh 
                lebih besar dari harga Original ('.$original_prices[$k].').
                                            <br>'.$base->kcfg['backh']);
            return;
         }
       }
			 $other_id_orig = $rec['other_id'];
			 //pph23
			//echo 'PPH23 : ' . $pph_23_persen[$k]; die();
			 if(floatval($pph_23_persen[$k]) != 0)
			 {
					//$sql = "SELECT coaid FROM gl_coa WHERE default_account='T_LIABILITY_ACCT' AND allow_post='t'";
					//$coaid_pph23 = $base->dbGetOne($sql);
					
          $rec['coaid'] = $coaid_pph[$k];
					$rec['reff_id'] = $rec['gltdid'];
					$rec['gttid_type'] = 7; //harus 7
					unset($rec['kode_brg']);
					unset($rec['kode_satuan']);
					unset($rec['kode_gk']);
					unset($rec['vol']);
					unset($rec['debet']);
					unset($rec['debet_curr']);
					$rec['credit'] = ($pph_23_persen[$k]/100) * ($vols[$k] * $v * $gcrid);
					if ($gcrid > 1)
					 $rec['credit_curr'] = ($pph_23_persen[$k]/100) * ($vols[$k] * $v);
					else
					 $rec['credit_curr'] = 0;
					$credit += $rec['credit'];
					$orig_detailnote = $rec['detailnote'].'';
					$rec['detailnote'] .= ' PPH23 NPWP: '.$npwp;
					//$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
					$sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate, reff_id ) VALUES 
					 ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']}, '{$rec['reff_id']}')
					 ";
					$rec['detailnote'] = $orig_detailnote;
					$rec['other_id'] = $other_id_orig;
			 }

     }//end foreach price_m2

     if ($rec['other_id'] == '') $rec['other_id'] = 0;
     if ($rec['detailnote'] == '') $rec['detailnote'] = "A/P Purchasing PO#{$rec['reff_name']} SUPP.INV#{$rec['other_code']} F.PAJAK#{$rec['other_text']}";

     unset($rec['other_subtotal']);
     //PPV
     if ($total_ppv > 0)
     {
       $coaid_ppv = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='PPVOFFSET_ACCT' AND allow_post='t'");
       $rec['coaid'] = $coaid_ppv;
       $rec['gttid_type'] = 7; //harus 7
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $total_ppv;
       if ($gcrid > 1)
        $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' PPV';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;

     }

     //DISCOUNT
     if ($rec['other_data'] <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INCOME_PAYMENT' AND allow_post='t'";
       $coaid_disc = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_disc;
       $rec['gttid_type'] = 2; //harus 2
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $rec['other_data'];
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' DISCOUNT';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate ) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }

     //PPN
     if ($rec['other_value'] <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_PPN_MASUK' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;
       $rec['gttid_type'] = 3; //harus 3
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       $rec['debet'] = $rec['other_value'];
       if ($gcrid > 1)
         $rec['debet_curr'] = $rec['debet'] / $gcrid;
       else
         $rec['debet_curr'] = 0;

       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' PPN';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";


       $rec['detailnote'] = $orig_detailnote;
     }

     //Other Cost
     if ($this->get_var('biaya_transport') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_PURCHASE_TRANS_EXP' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;
       $rec['gttid_type'] = 4; //harus 4
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       $rec['debet'] = $this->get_var('biaya_transport') * $gcrid; //di atas blom dikali
       if ($gcrid > 1)
         $rec['debet_curr'] = $rec['debet'] / $gcrid;
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' OTHER';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }

     //DP (+) penerbitan baru
     if ($this->get_var('dpamount') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
       $coaid_dp = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_dp;
       $rec['gttid_type'] = 8; //harus 8
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['credit']);
       unset($rec['credit_curr']);
       $rec['debet'] = $this->get_var('dpamount') * $gcrid;
       if ($gcrid > 1)
         $rec['debet_curr'] = $rec['debet'] / $gcrid;
       else
         $rec['debet_curr'] = 0;
       $debet += $rec['debet'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' DP';
       $sql0 = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, DEBET, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, DEBET_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['debet']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['debet_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']} )";
       $sqli[] = $sql0;
       $rec['detailnote'] = $orig_detailnote;
     }


     //TODO: cek versi foreign currency
     //DP settlement: CHECK OUTSTANDING VALUE NYA DULU
     if ($this->get_var('odpamount') <> 0)
     {
       $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING' AND allow_post='t'";
       $coaid_ppn = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ppn;

       //check outstanding dp
       $sql = "SELECT SUM(COALESCE(a.debet,0)-COALESCE(a.credit,0)) AS dc FROM gl_transdetail a, gl_trans b
        WHERE b.is_posted='t' AND a.gltid=b.gltid AND a.coaid={$rec['coaid']} AND a.other_reff_code='{$rec['other_reff_code']}'
        AND a.coid=".intval($rec['coid']) ." AND a.gltid<>".intval($gaaid);
       $sisadp = $base->dbGetOne($sql);
       if (($this->get_var('odpamount') * $gcrid) > $sisadp)
       {
          $base->db->rollbackTrans();
          $this->tpl = $base->getMessagePage('Error Input: Nilai Pembalik DP ('.($this->get_var('odpamount') * $gcrid).') Tidak Boleh 
              lebih besar dari outstanding DP ('.$sisadp.').
                                          <br>'.$base->kcfg['backh']);
          return;
       }

       $rec['gttid_type'] = 5; //harus 5
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $this->get_var('odpamount') * $gcrid;
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' Settlement DP';
       $sql0 = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
         ( '{$rec['other_reff_code']}', $gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']} )";
       $sqli[] = $sql0;
       $rec['detailnote'] = $orig_detailnote;
     }

     //final a/p
     $beda = $debet - $credit;
     if ($beda <> 0)
     {
       $sql = "SELECT coaid_ap FROM mst_supplier a, gl_coa b WHERE a.coaid_ap=b.coaid AND a.coid={$rec['coid']} AND b.allow_post='t'";
       $coaid_ap = $base->dbGetOne($sql);
       $rec['coaid'] = $coaid_ap;
       $rec['gttid_type'] = 6; //harus 6
       unset($rec['kode_brg']);
       unset($rec['kode_satuan']);
       unset($rec['kode_gk']);
       unset($rec['vol']);
       unset($rec['debet']);
       unset($rec['debet_curr']);
       $rec['credit'] = $beda;
       if ($gcrid > 1)
         $rec['credit_curr'] = $rec['credit'] / $gcrid;
       else
         $rec['credit_curr'] = 0;
       $credit += $rec['credit'];
       $orig_detailnote = $rec['detailnote'].'';
       $rec['detailnote'] .= ' A/P';
       //$sqli[] = '---'.$base->db->getInsertSQL($rsd,$rec);
       $sqli[] = "INSERT INTO gl_transdetail ( other_reff_code, GLTID, COAID, CREDIT, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE, OTHER_ID, CREDIT_CURR, COID, GTTID, GTTID_TYPE, OTHER_DATE, OTHER_CODE, REFF_CODE, REFF_DATE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT,curr_rate ) VALUES 
         ( '{$rec['other_reff_code']}',$gltid, {$rec['coaid']}, {$rec['credit']}, '{$rec['detailnote']}', {$rec['modify_id']}, {$rec['create_id']}, '{$rec['trans_date']}', {$rec['other_id']}, {$rec['credit_curr']}, {$rec['coid']}, {$rec['gttid']}, {$rec['gttid_type']}, '{$rec['other_date']}', '{$rec['other_code']}', '{$rec['reff_code']}', '{$rec['reff_date']}', {$rec['other_value']}, {$rec['gcid']}, '{$rec['is_posted']}', '{$rec['other_text']}',{$rec['curr_rate']})
         ";
       $rec['detailnote'] = $orig_detailnote;
     }
		 
		 
	$balance = $debet - $credit;
     	$balance = abs($balance);
	$balance = round($balance);
//	echo $balance;
     //if ($debet != $credit)
     if ($balance >= 0.01)
     {
     //echo "$debet != $credit <br>";$this->myprint_r($sqli);$base->db->rollbackTrans();exit;
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Error Input: Transaksi tidak balance . '.$debet.' != '.$credit.' .
                                            <br>'.$base->kcfg['backh']);
        return;
     }

     $sqli[] = "UPDATE gl_ap_ar SET mystatus=4 WHERE mytype=2 AND ref_text='{$rec['other_code']}' AND coid=".intval($rec['coid']);

     //$this->myprint_r($sqli);$base->db->rollbackTrans();exit;
//print_r($sqli); die();
     $ret = $base->array_execute($sqli);
     if ($ret == '')
     {
       $gltid_real = $gaaid;
       if (intval($gaaid) == 0)
       {
         $sql = "SELECT currval('gl_trans_gltid_seq')";
         $gltid_real = $base->dbGetOne($sql);
       }
        //$base->db->rollbackTrans(); 
       $base->db->commitTrans();
       $tpl = $base->getMessagePage("OK. please wait...
           <script>location.replace('?mod=finance_ap&cmd=input_ap&gaaid=$gltid_real&mystatus={$rec['glstatus']}&".MYSID."')</script>");
     }
     else
     {
        $base->db->rollbackTrans();
        $tpl = $base->getMessagePage('Error DB: '. $ret .' <br>'.$base->kcfg['backh']);
     }
     $this->tpl = $tpl;
   }/*}}}*/

  function sub_auto_approve_input_ap_act ($base)/*{{{*/
  {
		$base->db->debug=true;
  	$alstatus = 1;
    $alnote = 'Approved By -1007 (ANGGRAINY KF (INGE))';
		$pid = -1007;

    
    
    $ret = '';
    $base->db->beginTrans();
    $sql = "SELECT * FROM gl_trans WHERE gttid=6 AND glstatus<>4 FOR UPDATE";
    $rs = $base->dbquery($sql);
		$sqli=array();
		
		while (!$rs->EOF)
    {
			$gaaid = $rs->fields['gltid'];
			
			
			$sqli[] = "INSERT INTO approval_log (altype,ref_id,alstatus,alnote,alby)
        VALUES (18,{$gaaid},{$alstatus},'{$alnote}',".$pid.")";
			
			$sqli[] = "UPDATE gl_trans SET is_posted='t', glstatus=4 WHERE gltid=$gaaid";
			
      $rs->moveNext();
    }
		
		//$this->myprint_r($sqli);exit;
    $ret = $base->array_execute($sqli);
    
    if ($ret == '')
    {
       $base->db->commitTrans();
       $tpl = $base->getMessagePage("OK. please wait..
           <script>location.replace('?mod=finance_ap&cmd=input_ap&gaaid=$gaaid&mystatus={$mystatus}&".MYSID."')</script>");
    }
    else
    {
        $base->db->rollbackTrans();
        echo('Error DB: '. $ret .' <br>'.$base->kcfg['backh']);
    }
  }/*}}}*/  

  //tmv3 ok
  function sub_approve_input_ap_act ($base)/*{{{*/
  {
    $gaaid= $this->get_var('gaaid',0);
  	$alstatus = $this->get_var('alstatus');
    $alnote = $this->get_var('alnote');
    $from = $this->get_var('from');
    #$base->db->debug =true;
    if ($gaaid == '' || $alstatus == '')
    {
      htmldie('INPUT ERROR: No ID.');
    }
    
    $ret = '';
    $base->db->beginTrans();
    $sql = "SELECT * FROM gl_trans WHERE gltid=$gaaid AND gttid=6 FOR UPDATE";
    $rs = $base->dbquery($sql);
		$currstatus = $rs->fields['glstatus'];
		if ($currstatus==3)
		{
      $sqli=array();
      //insert ke log
      $sqli[] = "INSERT INTO approval_log (altype,ref_id,alstatus,alnote,alby)
        VALUES (18,{$gaaid},{$alstatus},'{$alnote}',".$_SESSION['userdata']->pid.")";

			$mystatus = ($alstatus==0)? 1:4;
			if ($alstatus!=0)
      {
        $sqli[] = "UPDATE gl_trans SET is_posted='t', glstatus=$mystatus WHERE gltid=$gaaid";
      }
      else
      {
        $sqli[] = "UPDATE gl_trans SET is_posted='f', glstatus=$mystatus WHERE gltid=$gaaid";
      }
      $ret = $base->array_execute($sqli);
    }
    
    if($base->db->debug)
    {
        $base->db->rollbackTrans();
        die("DEBUG cx");
    }
    if ($ret == '')
    {
       $base->db->commitTrans();
       if($from=='konsinyasi')
       {
            $tpl = $base->getMessagePage("OK. please wait..
           <script>location.replace('?mod=finance_ap&cmd=list_ap_consignee&".MYSID."')</script>");
       }
       else
       {
            $tpl = $base->getMessagePage("OK. please wait..
           <script>location.replace('?mod=finance_ap&cmd=input_ap&gaaid=$gaaid&mystatus={$mystatus}&".MYSID."')</script>");
       }
       
    }
    else
    {
        $base->db->rollbackTrans();
        $tpl = $base->getMessagePage('Error DB: '. $ret .' <br>'.$base->kcfg['backh']);
    }
	  $this->tpl = $tpl;
  }/*}}}*/

  //braw ok
  function sub_approve_input_ap_act_old($base)/*{{{*/
  {
  	//$base->db->debug=true;
  	$gaaid= $this->get_var('gaaid',0);
	$alstatus = $this->get_var('alstatus');
    $alnote = $this->get_var('alnote');

    if ($gaaid == '' || $alstatus == '')
    {
      htmldie('INPUT ERROR: No ID.');
    }
	
	  $sql=array();
    //insert ke log
    $sql[0] = "INSERT INTO approval_log (altype,ref_id,alstatus,alnote,alby)
      VALUES (18,{$gaaid},{$alstatus},'{$alnote}',".$_SESSION['userdata']->pid.")";
	
    $sqlx = " select retensi_amount,pph_amount,pph_amount_curr, 
      myamount,myamount_curr, ppn_amount,
      ppn_amount_curr, a.biaya_transport,biaya_transport_curr, 
      discount_amount, mystatus,ref_text , 
      kode_spbgb AS pocode, 
      format_apcode(a.ref_id,a.mydate,a.gaaid) AS apcode,a.gcid,a.curr_rate,a.coid,
      a.faktur_pajak
				from gl_ap_ar a, spb_gudang_besar b
				where a.ap_ref_id=b.po_id AND a.gaaid=$gaaid
			";
		$rs = $base->dbQuery($sqlx);
		$currstatus = $rs->fields['mystatus'];
		$ppn_amount = $rs->fields['ppn_amount'];
		$myamount = $rs->fields['myamount'];
		$biaya_transport = $rs->fields['biaya_transport'];
		$discount_amount = $rs->fields['discount_amount'];
    //DP
		$dpamount = $rs->fields['retensi_amount'];
		$odpamount = abs($rs->fields['retensi_amount']);
		$pocode = $rs->fields['pocode'];
		$ref_text = $rs->fields['ref_text'];
		$apcode = $rs->fields['apcode'];
		$gcid = $rs->fields['gcid'];
    $curr_rate = $rs->fields['curr_rate'];
    // add by UQ PPH
    $pph_amount = $rs->fields['pph_amount'];

    $mycoid = $rs->fields['coid'];

    $note_add = " Faktur Pajak:".$rs->fields['faktur_pajak'];

		$tambahan_title  = ", AP# $apcode PO# $pocode , ref. INV# $ref_text";
		
		if ($currstatus==3)
		{
			$mystatus = ($alstatus==0)? 1:4;
			if ($alstatus!=0)
			{
				// hitung ppv
				$sqlx = "SELECT SUM(tpod.banyak*tpod.harga_beli) AS ori 
          FROM gl_ar_ap_others gao, stb_gudang_kecil_d tpod
					WHERE gao.reff_id=tpod.kode_terima_d AND gao.gaaid={$gaaid}
          ";
				$rs  = $base->dbQuery($sqlx);
        $oriamount = $rs->fields['ori'];
        // modified by UQ ADD PPH
        // $ppv = $oriamount-($myamount-$ppn_amount+$discount_amount-$biaya_transport);
        $ppv = round(($oriamount-($myamount-$pph_amount-$ppn_amount+$discount_amount-$biaya_transport) - $odpamount),2);
        //$ppv = round($oriamount)-(round($myamount)-round($pph_amount)-round($ppn_amount)+round($discount_amount)-round($biaya_transport)) - round($odpamount);
        //echo "$oriamount-($myamount-$pph_amount-$ppn_amount+$discount_amount-$biaya_transport) - $odpamount";

        // di myamount udah termasuk ppn dan biaya_transport
        //print('<pre>');
        //print ("
        

        // bikin jurnal
        // Hutang yang belum ditagih    $oriamount
        // PPN                          $ppn_amount
        // PPH                          $pph_amount
        // Biaya lain-lain              $biaya_transport
        // A/P                                          $myamount
        // PPV                                          $ppv
        // discount                                     $discount_amount
        //");
        //print('</pre>');

        // GL Trans
				$rec = array();
				$rec['gltid']= $base->dbGetOne("/**/SELECT nextval('gl_trans_gltid_seq')");
				$rec['gttid']=6;
				$rec['description']='Supplier Invoice '.$tambahan_title;
				$rec['reff_id']=$gaaid;
				$rec['modify_id']=$rec['create_id']=$_SESSION['userdata']->pid;
				$rec['gcid'] = $gcid;
				$rec['curr_rate'] = $curr_rate;
				
				$sql_gl = "SELECT * FROM gl_trans WHERE 1=2";
				$rss = $base->dbquery($sql_gl);
        $sql[] = $base->db->getInsertSQL($rss,$rec);
        
				
				//Debet
				// Hutang Yang belum ditagih
				$rec1 = array();
				$rec1['gltid']= $rec['gltid'];
        $rec1['coaid']= $base->dbGetOne("select coaid from gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");
        
        if ($rec1['coaid']=='')
          {
            $this->tpl = $base->getMessagePage('Error Setup: Please Set hutang belum ditagih COA first! <br>'.$base->kcfg['backh']);
            return;
          }
				
        
        // Begin Modified by UQ 4 GL UNbalance
        $rec1['debet']= $oriamount;//$myamount;
//        $oriamount = $oriamount - ($pph_amount-$ppn_amount+$discount_amount-$biaya_transport);
        $rec1['debet']= $oriamount ;                
        // END Modified by UQ 4 GL UNbalance
				//if ($gcid != 0) $rec1['debet_curr'] = $oriamount / $curr_rate;
        if ($curr_rate != 1)
  				$rec1['debet_curr'] = $oriamount / $curr_rate;
				$rec1['credit']= 0;
				$rec1['detailnote']='Hutang yang belum ditagih '.$tambahan_title;
				$rec1['modify_id']=$rec1['create_id']=$_SESSION['userdata']->pid;		  
        IF ($oriamount > 0)
        {
				$sql_gld="SELECT * FROM gl_transdetail WHERE 1=2";
				$rss1 = $base->dbquery($sql_gld);
				$sql[] = $base->db->getInsertSQL($rss1,$rec1);
        }
        // tes UQ
        $debet = array();
        $debet[] = $rec1;

        //DP, debet
        if ($dpamount <> 0)
        {
          $rec1['coaid']= $base->dbGetOne("select coaid from gl_coa where default_account='MY_DP_PURCHASING'");
          
          if ($rec1['coaid']=='')
          {
            $this->tpl = $base->getMessagePage('Error Setup: Please Set DP Purchasing COA first! <br>'.$base->kcfg['backh']);
            return;
          }
				
          
          $rec1['debet']= $dpamount ;                
				  $rec1['credit']= 0;
          $addt = '';
          if ($dpamount < 0) //pembalik
          {
            $addt = 'Pembalik ';
            $rec1['credit']= abs($dpamount) ;                
  				  $rec1['debet']= 0;
          }
				  $rec1['detailnote'] = $addt. 'Down Payment Purchasing '.$tambahan_title;
				  $rec1['reff_id']= $mycoid;
          if ($curr_rate != 1)
  				  $rec1['retensi_amount_curr'] = $dpmount / $curr_rate;

				  $sql_gld="SELECT * FROM gl_transdetail WHERE 1=2";
				  $rss1 = $base->dbquery($sql_gld);
				  $sql[] = $base->db->getInsertSQL($rss1,$rec1);

          $debet[] = $rec1;
        }

				// PPN
				$rec1 = array();
				$rec1['gltid']= $rec['gltid'];
				$rec1['coaid']= $base->dbGetOne("select coaid from gl_coa where default_account='MY_PPN_MASUK'");
				
				if ($rec1['coaid']=='')
          {
            $this->tpl = $base->getMessagePage('Error Setup: Please Set PPN COA first! <br>'.$base->kcfg['backh']);
            return;
          }
				
				
				$rec1['debet']= $ppn_amount;
				//if ($gcid != 0) $rec1['debet_curr'] = $ppn_amount * $curr_rate; 
        if ($curr_rate != 1)
				  $rec1['debet_curr'] = $ppn_amount / $curr_rate;
				$rec1['credit']= 0;
				$rec1['detailnote']='PPN '.$tambahan_title.", Faktur Pajak:".$rs->fields['faktur_pajak'];
				$rec1['modify_id']=$rec1['create_id']=$_SESSION['userdata']->pid;		  
				$sql_gld="SELECT * FROM gl_transdetail WHERE 1=2";
				$rss1 = $base->dbquery($sql_gld);
				if ($ppn_amount > 0)
          $sql[] = $base->db->getInsertSQL($rss1,$rec1);
        // tes UQ
        $debet[] = $rec1;

        // PPH
				$rec1 = array();
				$rec1['gltid']= $rec['gltid'];
				$rec1['coaid']= $base->dbGetOne("select coaid from gl_coa where default_account='MY_PIUTANG_PPH_23'");
				
				if ($rec1['coaid']=='')
          {
            $this->tpl = $base->getMessagePage('Error Setup: Please Set PPH COA first! <br>'.$base->kcfg['backh']);
            return;
          }
				
				
				$rec1['debet']= $pph_amount;
				//if ($gcid != 0) $rec1['debet_curr'] = $ppn_amount * $curr_rate; 
        if ($curr_rate != 1)
				  $rec1['debet_curr'] = $pph_amount * $curr_rate;
				$rec1['credit']= 0;
				$rec1['detailnote']='PPH '.$tambahan_title;
				$rec1['modify_id']=$rec1['create_id']=$_SESSION['userdata']->pid;		  
				$sql_gld="SELECT * FROM gl_transdetail WHERE 1=2";
				$rss1 = $base->dbquery($sql_gld);
				if ($pph_amount > 0)
          $sql[] = $base->db->getInsertSQL($rss1,$rec1);
        // tes UQ        
        $debet[] = $rec1;
				
				/*
				// Biaya lain-lain
				$rec1 = array();
				$rec1['gltid']= $rec['gltid'];
				$rec1['coaid']= $base->dbGetOne("select coaid from gl_coa where default_account='MY_PURCHASE_TRANS_EXP'");
				$rec1['debet']= $biaya_transport;
				//if ($gcid != 0) $rec1['debet_curr'] = $biaya_transport * $curr_rate;
        if ($curr_rate != 1)
				  $rec1['debet_curr'] = $biaya_transport * $curr_rate;
				$rec1['credit']= 0;
				$rec1['detailnote']='Biaya Lain-lain '.$tambahan_title;
				$rec1['modify_id']=$rec1['create_id']=$_SESSION['userdata']->pid;		  
				$sql_gld="SELECT * FROM gl_transdetail WHERE 1=2";
				$rss1 = $base->dbquery($sql_gld);
				if ($biaya_transport > 0)
					$sql[] = $base->db->getInsertSQL($rss1,$rec1);
        // tes UQ        
        $debet[] = $rec1;
        */

				// Credit
				// Account Payables
				$rec1 = array();
				$rec1['gltid']= $rec['gltid'];
				
				//ambil dulu default ap coaid
				$ap_coaid = $rec1['coaid']= $base->dbGetOne("select coaid from gl_coa where default_account='V_LIABILITY_ACCT'"); 
				//ambil coaid ap berdasar supplier
				$ap_supplier_based = $rec1['coaid']= $base->dbGetOne("select coaid_ap from mst_supplier where coid=$mycoid");
				
				//kalo ada settingnya untuk supplier ya udah pake aja .. :/
				if ($ap_supplier_based != '') $ap_coaid = $ap_supplier_based;			
				
				//pakailah coaid sesuai dengan settingan yg benar
				$rec1['coaid']= $ap_coaid;
				
				if ($rec1['coaid']=='')
          {
            $this->tpl = $base->getMessagePage('Error Setup: Please Set AP Supplier COA first! <br>'.$base->kcfg['backh']);
            return;
          }
				
				
				$rec1['debet']= 0;
				$rec1['credit']= $myamount;
				//if ($gcid != 0) $rec1['credit_curr'] = $myamount / $curr_rate;
        if ($curr_rate != 1)
				  $rec1['credit_curr'] = $myamount / $curr_rate;
				$rec1['detailnote']='Account Payable '.$tambahan_title.' -- '.$note_add;
				$rec1['modify_id']=$rec1['create_id']=$_SESSION['userdata']->pid;		  
				$sql_gld="SELECT * FROM gl_transdetail WHERE 1=2";
				$rss1 = $base->dbquery($sql_gld);
        $sql[] = $base->db->getInsertSQL($rss1,$rec1);
        
        // tes UQ
        $credit   = array();
        $credit[] = $rec1;

				// PPV
				$rec1 = array();
				$rec1['gltid']= $rec['gltid'];
				$rec1['coaid']= $base->dbGetOne("select coaid from gl_coa where default_account='PPVOFFSET_ACCT'");
				
				if ($rec1['coaid']=='')
          {
            $this->tpl = $base->getMessagePage('Error Setup: Please Set PPV COA first! <br>'.$base->kcfg['backh']);
            return;
          }
				
				
				$rec1['debet']= 0;
				$rec1['credit']= $ppv;
				//if ($gcid != 0) $rec1['credit_curr'] = $ppv * $curr_rate; 
        if ($curr_rate != 1)
				  $rec1['credit_curr'] = $ppv * $curr_rate;
				$rec1['detailnote']='PPV '.$tambahan_title;
				$rec1['modify_id']=$rec1['create_id']=$_SESSION['userdata']->pid;		  
				$sql_gld="SELECT * FROM gl_transdetail WHERE 1=2";
				$rss1 = $base->dbquery($sql_gld);
				
				if ($ppv > 0)
        {
          if ($rec1['coaid']=='')
          {
            $this->tpl = $base->getMessagePage('Error Setup: Please Set Purchase Price Variance COA first! <br>'.$base->kcfg['backh']);
            return;
          }

          $sql[] = $base->db->getInsertSQL($rss1,$rec1);
        }

        // tes UQ
        $credit[] = $rec1;

				// Discount
				$rec1 = array();
				$rec1['gltid']= $rec['gltid'];
				//$rec1['coaid']= $base->dbGetOne("select coaid from gl_coa where default_account='MY_PURCHASING_DISCOUNT'");
				$rec1['coaid']= $base->dbGetOne("select coaid from gl_coa where default_account='MY_INCOME_PAYMENT'");
				
				if ($rec1['coaid']=='')
          {
            $this->tpl = $base->getMessagePage('Error Setup: Please Set discount COA first! <br>'.$base->kcfg['backh']);
            return;
          }
				
				$rec1['debet']= 0;
        $rec1['credit']= $discount_amount;
        if ($curr_rate != 1)
          $rec1['credit_curr'] = $discount_amount * $curr_rate;

				$rec1['detailnote']='Discount Purchasing '.$tambahan_title;
				$rec1['modify_id']=$rec1['create_id']=$_SESSION['userdata']->pid;		  
				$sql_gld="SELECT * FROM gl_transdetail WHERE 1=2";
				$rss1 = $base->dbquery($sql_gld);
				if ($discount_amount > 0)
          $sql[] = $base->db->getInsertSQL($rss1,$rec1);

        // tes UQ
        $credit[] = $rec1;
        // add by UQ 4 autoposted GL
        $sqqq     = "select a.setup_value from global_setup a
          where a.setup_group='accounting' and a.setup_name='auto_posting'";
        $autopost = ($base->dbGetOne($sqqq))=='t'?true:false;
        if ($autopost)
        {
          $sqqq  = "update gl_trans set is_posted=true where gttid=6 and gltid={$rec['gltid']}";
          $sql[] = $sqqq;
        }

			}
		}
		else
			$mystatus = ($alstatus==0)? 1:5;
		
		$sql[] = "update gl_ap_ar set mystatus=$mystatus,
				modify_id=".$_SESSION['userdata']->pid.",modify_time='".date('Y-m-d H:i:s')."' where gaaid=".$gaaid;		

    
	 /*
	  print('<pre>');
    print_r($debet);
    print_r($credit);    
    print_r($sql);    
    print('</pre>');
    die();    
   */
	$errmsg = $base->array_trans_execute($sql);	
    if ($errmsg != '')
      $this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);
    else {
		// start : by kel
    if ($alstatus != 0)
    {
  		$this->tpl = $base->getMessagePage('Update OK.<br><h3>G/L ID#<a target="_blank" href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$base->dbGetOne("SELECT currval('gl_trans_gltid_seq')").'&drid='.$gaaid.'&'.MYSID.'">'.$base->dbGetOne("SELECT glcode FROM v_gl_trans a WHERE gltid=currval('gl_trans_gltid_seq')").'</a></h3>');
    }
    else
    {
      	$this->tpl = $base->getMessagePage('Update OK. Please wait ...<script language="javascript">location.replace(\'?mod=finance_ap&cmd=list_ap&'.MYSID.'\');</script>\')');
    }
	// end : by kel	
		/*
	  */
	 }
	 
	 if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die("DEBUG");
		}
  }/*}}}*/

 function sub_popup_select_po_orig($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('finance_select_po.html');
    $tpl->defineDynamicBlock(array('row'));
    
    $keyamt=0;
    
    $keyw   = strtoupper($this->get_var('keyw',''));
    $keyket = strtoupper($this->get_var('keyket',''));
    $keyamt = strtoupper($this->get_var('keyamt','0'));

    if (!isset($keyamt)== true) $keyamt=0; 
    if (is_null($keyamt)== true) $keyamt=0;
		if (is_nan($keyamt)== true) $keyamt=0;
    
    // menampilkan po yang surat jalannya belum mempunyai invoice
    // kita ganti aja yak ... menampilkan faktur yang belum mempunyai invoice

/* org 8 may 2009
    $sql = "
      SELECT DISTINCT po.po_id,  po.kode_spbgb || ' (Faktur : ' || tpo.no_faktur || ')' AS pocode, 
        TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as tdate,
        TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as duedate, tpo.total,
        --wh.whlocation, 
        co.nama_supp AS coname,po.keterangan AS ket
      --FROM spb_gudang_besar po, transfer_tpo tpo, warehouse wh, transfer_detail_tpo tpod, company co
      FROM spb_gudang_besar po, stb_gudang_kecil tpo, stb_gudang_kecil_d tpod, mst_supplier co
      WHERE tpo.kode_gk=1 and po.kode_spbgb=tpo.kode_po 
      --AND po.whid=wh.whid 
      AND tpo.kode_stbgk=tpod.kode_stbgk and co.kode_supp=po.kode_supp
        AND tpod.kode_terima_d NOT IN (SELECT gao.reff_id FROM gl_ap_ar gaa, gl_ar_ap_others gao WHERE gaa.mytype=1 AND gaa.gaaid=gao.gaaid)
        AND upper(COALESCE(po.kode_spbgb,'')) LIKE '%".strtoupper($keyw)."%'
        --AND upper(COALESCE(po.keterangan,'')) LIKE '%".strtoupper($keyket)."%'
        AND upper(COALESCE(co.nama_supp,'')) LIKE '%".strtoupper($keyket)."%'
        AND tpo.total_netto >= " .$keyamt."
      ORDER BY po.po_id
      "; 
 */     
      
      $sql = "
      SELECT DISTINCT po.po_id,  po.kode_spbgb || ' (Faktur : ' || tpo.no_faktur || ')' AS pocode, 
        TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as tdate,
        TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as duedate, tpo.total,
        co.nama_supp AS coname,po.keterangan AS ket
      FROM spb_gudang_besar po, stb_gudang_kecil tpo, stb_gudang_kecil_d tpod, mst_supplier co
      WHERE tpo.kode_gk=1 and po.kode_spbgb=tpo.kode_po 
      AND tpo.kode_stbgk=tpod.kode_stbgk and co.kode_supp=po.kode_supp
        AND tpod.kode_terima_d NOT IN (SELECT gao.reff_id FROM gl_ap_ar gaa, gl_ar_ap_others gao WHERE gaa.mytype=1 AND gaa.gaaid=gao.gaaid)
        AND upper(COALESCE(po.kode_spbgb,'')) LIKE '%".strtoupper($keyw)."%'
        AND upper(COALESCE(co.nama_supp,'')) LIKE '%".strtoupper($keyket)."%'
        AND tpo.total_netto >= " .$keyamt."
      ORDER BY po.po_id
      ";
      
    //echo $sql;   
      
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
			// cari total
			$sq2 = "SELECT format_money(sum(b.subtot::numeric(14,0)))
							FROM spb_gudang_besar a, spb_gudang_besar_d b
							WHERE a.po_id=b.po_id and a.po_id=".$rs->fields['po_id']."";
			$total = $base->dbGetOne($sq2);
			
      $tpl->AssignDynamic('row', array(
            'VID' => $rs->fields['po_id'],
            'VKODE' => $rs->fields['pocode'],
            'VTGL'  => $rs->fields['tdate'],
            'VWH' => $rs->fields['whlocation'],
            'VDUE' => $rs->fields['duedate'],
            'vsupplier' =>$rs->fields['coname'],
            'ket_po' => $rs->fields['ket'],
						'VTOTAL' => $this->format_money($base,$rs->fields['total']),
            ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $tpl->Assign(array(
      'VCODE'=> $this->get_var('keyw'),
      'poket'=> $this->get_var('keyket'),
      'VAMT'=> $this->get_var('keyamt'),
			'RSID'     => session_id(),
			'SESSNAME' => session_name(),
          ));


    $this->tpl = $tpl;
  }/*}}}*/

  //braw ok
  //braw ok
  function sub_popup_select_po($base)/*{{{*/
  {
    #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    $tpl = $base->_get_tpl('finance_select_po.html');
    $tpl->defineDynamicBlock(array('row'));
    
    $keyamt=0;
    
    $keyw   = strtoupper($this->get_var('keyw',''));
    $keyket = strtoupper($this->get_var('keyket',''));
    $keyamt = strtoupper($this->get_var('keyamt','0'));
    $grn = $this->get_var('grn');
    $sql = "SELECT 'All','' UNION ALL SELECT 'Received and not invoiced','recv'";
    $rs = $base->dbquery($sql);
    $mygrn = $rs->getMenu2('grn', $grn,false,0,0);



    if (!isset($keyamt)== true) $keyamt=0; 
    if (is_null($keyamt)== true) $keyamt=0;
		if (is_nan($keyamt)== true) $keyamt=0;
    
    // menampilkan po yang salah satu kedatangan barangnya belum mempunyai invoice

    //old/*{{{*/
      $sql_old = "
      SELECT DISTINCT po.po_id,  po.kode_spbgb || ' (Faktur : ' || tpo.no_faktur || ')' AS pocode, 
        TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as tdate,
        TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as duedate, tpo.total,
        co.nama_supp AS coname,po.keterangan AS ket
      FROM spb_gudang_besar po, stb_gudang_kecil tpo, stb_gudang_kecil_d tpod, mst_supplier co
      WHERE tpo.kode_gk IN(1,2) and po.kode_spbgb=tpo.kode_po 
      AND tpo.kode_stbgk=tpod.kode_stbgk and co.kode_supp=po.kode_supp
        AND tpod.kode_terima_d NOT IN (SELECT gao.reff_id FROM gl_ap_ar gaa, gl_ar_ap_others gao WHERE gaa.mytype=1 AND gaa.gaaid=gao.gaaid)
        AND upper(COALESCE(po.kode_spbgb,'')) LIKE '%".strtoupper($keyw)."%'
        AND upper(COALESCE(co.nama_supp,'')) LIKE '%".strtoupper($keyket)."%'
        AND tpo.total_netto >= " .$keyamt."
      ORDER BY po.po_id
      ";/*}}}*/

      //new test/*{{{*/
      $sql_new = "SELECT DISTINCT tpo.other_reff_code AS po_id,  
      COALESCE(tpo.other_reff_code,'-') || ' (Faktur : ' || COALESCE(tpo.other_code,'-') || ')' AS pocode,
              TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as tdate,
              TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as duedate,tpo.total_netto AS total,
              co.nama_supp AS coname,po.keterangan AS ket
            FROM 
            (SELECT DISTINCT ON (a.other_code,a.other_reff_code,a.coid,a.gltdid) 
            a.other_code,a.other_reff_code,a.coid,a.gltdid
            ,ABS(get_deb_cre_value(a.debet,a.credit)) AS total_netto
            FROM gl_transdetail a WHERE a.gttid=5 
            AND a.kode_brg IS NOT NULL AND a.kode_satuan IS NOT NULL 
            AND a.reff_date IS NOT NULL AND a.kode_gk IS NOT NULL) tpo
            LEFT JOIN (SELECT gltdid AS ref_terima,other_id FROM gl_transdetail e WHERE e.gttid=6 
            AND e.other_id IS NOT NULL AND e.gttid_type=1) aa ON (aa.other_id=tpo.gltdid)
            , mst_supplier co, spb_gudang_besar po 
            WHERE tpo.coid=co.coid AND co.kode_supp=po.kode_supp AND
            tpo.other_reff_code=po.kode_spbgb AND aa.ref_terima IS NULL
              AND upper(COALESCE(po.kode_spbgb,'')) LIKE '%".strtoupper($keyw)."%'
              AND upper(COALESCE(co.nama_supp,'')) LIKE '%".strtoupper($keyket)."%'
              AND tpo.total_netto >= $keyamt ORDER BY tpo.other_reff_code";/*}}}*/


      $sql_old = "SELECT DISTINCT ON (tpo.other_reff_code,po.tgl_spbgb) tpo.other_reff_code AS po_id,  
								COALESCE(tpo.other_reff_code,'-') || ' (Faktur : ' || COALESCE(tpo.other_code,'-') || ')' AS pocode,
							  TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as tdate,
							  TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as duedate
							  --,tpo.total_netto AS total,
							  ,po.totalall AS total,
							  co.nama_supp AS coname,po.keterangan AS ket
					FROM 
							--penerimaan
							(SELECT 
							a.other_code,a.other_reff_code,a.coid,a.gltdid
							,ABS(get_deb_cre_value(a.debet,a.credit)) AS total_netto
							FROM gl_transdetail a WHERE a.gttid=5 
							AND a.kode_brg IS NOT NULL AND a.kode_satuan IS NOT NULL 
							AND a.reff_date IS NOT NULL AND a.kode_gk IS NOT NULL
							) tpo
							LEFT JOIN (SELECT distinct other_id FROM gl_transdetail e WHERE e.gttid=6 
							AND e.other_id IS NOT NULL AND e.gttid_type=1) aa ON (aa.other_id=tpo.gltdid)
							, mst_supplier co, spb_gudang_besar po 
					WHERE tpo.coid=co.coid AND co.kode_supp=po.kode_supp AND co.is_tunai='f' AND
						tpo.other_reff_code=po.kode_spbgb AND aa.other_id IS NULL
						  AND upper(COALESCE(po.kode_spbgb,'')) LIKE '%".strtoupper($keyw)."%'
						  AND upper(COALESCE(co.nama_supp,'')) LIKE '%".strtoupper($keyket)."%'
						  AND tpo.total_netto >= $keyamt 
					--ORDER BY tpo.other_reff_code
					ORDER BY po.tgl_spbgb
			";
	$sql = "SELECT po.kode_spbgb as po_id,  
						po.kode_spbgb AS pocode,
					  TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as tdate,
					  TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as duedate
					  ,po.totalall AS total,
					  co.nama_supp AS coname,
					  po.keterangan AS ket
			FROM mst_supplier co, spb_gudang_besar po 
			WHERE co.kode_supp=po.kode_supp AND co.is_tunai='f'
			--WHERE co.kode_supp=po.kode_supp
				  AND upper(COALESCE(po.kode_spbgb,'')) LIKE '%".strtoupper($keyw)."%'
				  AND upper(COALESCE(co.nama_supp,'')) LIKE '%".strtoupper($keyket)."%'
			ORDER BY po.tgl_spbgb";
    //echo '<pre>'.$sql.'</pre>'; 

    if ($grn == 'recv')
    {
      $sql = $sql_old;
    }
      
    $p = new TeraNavbar($base);
    $p->show_page_num = false;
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
      /*
			// cari total
			$sq2 = "SELECT format_money(sum(b.subtot::numeric(14,0)))
							FROM spb_gudang_besar a, spb_gudang_besar_d b
							WHERE a.po_id=b.po_id and a.po_id=".$rs->fields['po_id']."";
			$total = $base->dbGetOne($sq2);
      */
      $total = $rs->fields['total'];
			
      $tpl->AssignDynamic('row', array(
            'VID' => $rs->fields['po_id'],
            'VKODE' => $rs->fields['pocode'],
            'VTGL'  => $rs->fields['tdate'],
            'VWH' => $rs->fields['whlocation'],
            'VDUE' => $rs->fields['duedate'],
            'vsupplier' =>$rs->fields['coname'],
            'ket_po' => $rs->fields['ket'],
						'VTOTAL' => $this->format_money($base,$rs->fields['total']),
            ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $tpl->Assign(array(
          'VCODE'    => $this->get_var('keyw'),
          'poket'    => $this->get_var('keyket'),
      'MYGRN' => $mygrn,
          'VAMT'     => $this->get_var('keyamt'),
          'RSID'     => session_id(),
          'SESSNAME' => session_name(),
          ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_popup_select_po_old_yahya($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('finance_select_po.html');
    $tpl->defineDynamicBlock(array('row'));
    
    $keyamt=0;
    
    $keyw   = strtoupper($this->get_var('keyw',''));
    $keyket = strtoupper($this->get_var('keyket',''));
    $keyamt = strtoupper($this->get_var('keyamt','0'));

    if (!isset($keyamt)== true) $keyamt=0; 
    if (is_null($keyamt)== true) $keyamt=0;
		if (is_nan($keyamt)== true) $keyamt=0;
    
    // menampilkan po yang salah satu kedatangan barangnya belum mempunyai invoice

    //old/*{{{*/
      $sql_old = "
      SELECT DISTINCT po.po_id,  po.kode_spbgb || ' (Faktur : ' || tpo.no_faktur || ')' AS pocode, 
        TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as tdate,
        TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as duedate, tpo.total,
        co.nama_supp AS coname,po.keterangan AS ket
      FROM spb_gudang_besar po, stb_gudang_kecil tpo, stb_gudang_kecil_d tpod, mst_supplier co
      WHERE tpo.kode_gk=1 and po.kode_spbgb=tpo.kode_po 
      AND tpo.kode_stbgk=tpod.kode_stbgk and co.kode_supp=po.kode_supp
        AND tpod.kode_terima_d NOT IN (SELECT gao.reff_id FROM gl_ap_ar gaa, gl_ar_ap_others gao WHERE gaa.mytype=1 AND gaa.gaaid=gao.gaaid)
        AND upper(COALESCE(po.kode_spbgb,'')) LIKE '%".strtoupper($keyw)."%'
        AND upper(COALESCE(co.nama_supp,'')) LIKE '%".strtoupper($keyket)."%'
        AND tpo.total_netto >= " .$keyamt."
      ORDER BY po.po_id
      ";/*}}}*/

      //new test/*{{{*/
      $sql_new = "SELECT DISTINCT tpo.other_reff_code AS po_id,  
      COALESCE(tpo.other_reff_code,'-') || ' (Faktur : ' || COALESCE(tpo.other_code,'-') || ')' AS pocode,
              TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as tdate,
              TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as duedate,tpo.total_netto AS total,
              co.nama_supp AS coname,po.keterangan AS ket
            FROM 
            (SELECT DISTINCT ON (a.other_code,a.other_reff_code,a.coid,a.gltdid) 
            a.other_code,a.other_reff_code,a.coid,a.gltdid
            ,ABS(get_deb_cre_value(a.debet,a.credit)) AS total_netto
            FROM gl_transdetail a WHERE a.gttid=5 
            AND a.kode_brg IS NOT NULL AND a.kode_satuan IS NOT NULL 
            AND a.reff_date IS NOT NULL AND a.kode_gk IS NOT NULL) tpo
            LEFT JOIN (SELECT gltdid AS ref_terima,other_id FROM gl_transdetail e WHERE e.gttid=6 
            AND e.other_id IS NOT NULL AND e.gttid_type=1) aa ON (aa.other_id=tpo.gltdid)
            , mst_supplier co, spb_gudang_besar po 
            WHERE tpo.coid=co.coid AND co.kode_supp=po.kode_supp AND
            tpo.other_reff_code=po.kode_spbgb AND aa.ref_terima IS NULL
              AND upper(COALESCE(po.kode_spbgb,'')) LIKE '%".strtoupper($keyw)."%'
              AND upper(COALESCE(co.nama_supp,'')) LIKE '%".strtoupper($keyket)."%'
              AND tpo.total_netto >= $keyamt ORDER BY tpo.other_reff_code";/*}}}*/


      $sql = "SELECT DISTINCT ON (tpo.other_reff_code) tpo.other_reff_code AS po_id,  
      COALESCE(tpo.other_reff_code,'-') || ' (Faktur : ' || COALESCE(tpo.other_code,'-') || ')' AS pocode,
              TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as tdate,
              TO_CHAR(po.tgl_spbgb, 'yyyy-mm-dd') as duedate
              --,tpo.total_netto AS total,
              ,po.totalall AS total,
              co.nama_supp AS coname,po.keterangan AS ket
            FROM 
            --penerimaan
            (SELECT 
            a.other_code,a.other_reff_code,a.coid,a.gltdid
            ,ABS(get_deb_cre_value(a.debet,a.credit)) AS total_netto
            FROM gl_transdetail a WHERE a.gttid=5 
            AND a.kode_brg IS NOT NULL AND a.kode_satuan IS NOT NULL 
            AND a.reff_date IS NOT NULL AND a.kode_gk IS NOT NULL
            ) tpo
            LEFT JOIN (SELECT distinct other_id FROM gl_transdetail e WHERE e.gttid=6 
            AND e.other_id IS NOT NULL AND e.gttid_type=1) aa ON (aa.other_id=tpo.gltdid)
            , mst_supplier co, spb_gudang_besar po 
            WHERE tpo.coid=co.coid AND co.kode_supp=po.kode_supp AND
            tpo.other_reff_code=po.kode_spbgb AND aa.other_id IS NULL
              AND upper(COALESCE(po.kode_spbgb,'')) LIKE '%".strtoupper($keyw)."%'
              AND upper(COALESCE(co.nama_supp,'')) LIKE '%".strtoupper($keyket)."%'
              AND tpo.total_netto >= $keyamt ORDER BY tpo.other_reff_code";

    //echo $sql;   
      
    $p = new TeraNavbar($base);
    $p->show_page_num = false;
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
      /*
			// cari total
			$sq2 = "SELECT format_money(sum(b.subtot::numeric(14,0)))
							FROM spb_gudang_besar a, spb_gudang_besar_d b
							WHERE a.po_id=b.po_id and a.po_id=".$rs->fields['po_id']."";
			$total = $base->dbGetOne($sq2);
      */
      $total = $rs->fields['total'];
			
      $tpl->AssignDynamic('row', array(
            'VID' => $rs->fields['po_id'],
            'VKODE' => $rs->fields['pocode'],
            'VTGL'  => $rs->fields['tdate'],
            'VWH' => $rs->fields['whlocation'],
            'VDUE' => $rs->fields['duedate'],
            'vsupplier' =>$rs->fields['coname'],
            'ket_po' => $rs->fields['ket'],
						'VTOTAL' => $this->format_money($base,$rs->fields['total']),
            ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $tpl->Assign(array(
          'VCODE'    => $this->get_var('keyw'),
          'poket'    => $this->get_var('keyket'),
          'VAMT'     => $this->get_var('keyamt'),
          'RSID'     => session_id(),
          'SESSNAME' => session_name(),
          ));

    $this->tpl = $tpl;
  }/*}}}*/
  //braw ok

  function sub_popup_select_po_consignee($base)/*{{{*/
  {
    #$base->db->debug = true;
    $tpl = $base->_get_tpl('finance_select_po_consignee.html');
    $tpl->defineDynamicBlock(array('row'));
    
    $kode_po   = trim(strtoupper($this->get_var('kode_po')));
    $nama_supp = $this->get_var('nama_supp');
    $nama_brg  = $this->get_var('nama_brg');
    $tampil    = $this->get_var('tampil');
    
    $tpl->assign(array(
          'Search'      => $base->getLang('Search'),
          'Close'       => $base->getLang('Tutup'),
          'Select'      => $base->getLang('Pilih'),
          'Nama Barang' => $base->getLang('Nama Barang'),
          'VNAMA_BRG'   => $nama_brg,
          'VKODE_PO'    => $kode_po,
          'VNAMA_SUPP'  => $nama_supp,
    ));

    if($tampil=='yes')
    {
        /*
		// sql by teguh 28-12-2011
		$sql_old = "SELECT a.po_reff AS kode_po, a.coid, e.nama_supp, b.tgl_spbgb AS tgl_po, 
						b.totalall, b.keterangan, b.term, a.gcid, a.curr_rate, f.isocode, f.fmtcode 
				FROM gl_transdetail a 
						INNER JOIN spb_gudang_besar b ON (a.po_reff=b.kode_spbgb) 
						INNER JOIN mst_barang c ON (c.kode_brg=a.kode_brg) 
						INNER JOIN mst_kel_brg d ON (c.kel_brg = d.kel_brg AND d.is_consignee='t') 
						LEFT JOIN mst_supplier e ON (a.coid=e.coid) 
						LEFT JOIN gl_currency f ON (f.gcid=a.gcid) 
				WHERE a.gttid=10 
						AND a.kode_brg NOTNULL 
						AND a.kode_satuan NOTNULL 
						AND a.kode_gk NOTNULL 
						AND a.reff_date NOTNULL 
						AND a.vol NOTNULL 
						AND a.po_reff NOTNULL
						AND (gttid_sub_type<>'bonus' OR gttid_sub_type IS NULL)
						AND LOWER(e.nama_supp) LIKE LOWER('%$nama_supp%') 
						AND UPPER(a.po_reff) LIKE UPPER('%$kode_po%') 
						AND LOWER(c.nama_brg) LIKE LOWER('%$nama_brg%') 
				GROUP BY a.po_reff, a.coid, e.nama_supp, b.tgl_spbgb, a.gcid, 
						a.curr_rate, b.totalall, b.keterangan, b.term, f.isocode, f.fmtcode 
				ORDER BY b.tgl_spbgb DESC";
        
        $addsql = '';
        if ($nama_supp != '') $addsql .= " AND LOWER(e.nama_supp) LIKE LOWER('%$nama_supp%')";
        if ($kode_po != '') $addsql .= " AND UPPER(a.kode_spbgb) LIKE UPPER('%$kode_po%')";
        if ($nama_brg != '') $addsql .= " AND LOWER(c.nama_brg) LIKE LOWER('%$nama_brg%')";

        $sql = "SELECT DISTINCT ON (a.kode_po) a.*,d.gcid, d.curr_rate, f.isocode, f.fmtcode, a.po_id
				FROM
				(
					select DISTINCT ON (a.po_id) a.kode_spbgb AS kode_po, e.coid, 
						e.nama_supp, a.tgl_spbgb AS tgl_po, 
						a.totalall, a.keterangan, a.term, a.po_id
						--,d.gcid, d.curr_rate , f.isocode, f.fmtcode
					from spb_gudang_besar a, mst_supplier e, spb_gudang_besar_d b,
						(
							SELECT DISTINCT ON (kode_brg,nama_brg) kode_brg,nama_brg 
							FROM mst_barang c,mst_kel_brg d 
							WHERE c.kel_brg = d.kel_brg AND d.is_consignee='t'
						) c
					where a.po_id=b.po_id AND b.kode_brg=c.kode_brg 
						AND a.kode_supp=e.kode_supp
						$addsql
					ORDER BY a.po_id,a.kode_spbgb
				) a, 
					gl_transdetail d
						LEFT JOIN gl_currency f ON (f.gcid=d.gcid) 
				WHERE a.kode_po=d.po_reff AND d.gttid=10 
             ";
        */
        $addsql ='';
        if ($nama_supp != '') $addsql1 = " AND LOWER(c.nama_supp) LIKE LOWER('%$nama_supp%')";
        if ($kode_po != '') {$addsql2 = " AND UPPER(d.other_reff_code) LIKE UPPER('%$kode_po%')"; $addsql = " AND UPPER(a.kode_spbgb) LIKE UPPER('%$kode_po%')";}
        if ($nama_brg != '') $addsql3 = " AND LOWER(e.nama_brg) LIKE LOWER('%$nama_brg%')";
        
        $addsql = $addsql.' '.$addsql1.' '.$addsql3;
        $sql = "SELECT a.po_id, a.kode_spbgb AS kode_po, c.nama_supp, a.totalall, b.gcid, 
                       b.curr_rate, g.isocode, g.fmtcode, a.tgl_spbgb AS tgl_po, c.coid, a.keterangan, a.term
                FROM spb_gudang_besar a
                INNER JOIN spb_gudang_besar_d b ON (a.po_id=b.po_id)
                INNER JOIN mst_supplier c ON (a.kode_supp=c.kode_supp {$addsql1})
                INNER JOIN gl_transdetail d ON (a.kode_spbgb=d.other_reff_code AND d.gttid=5 {$addsql2})
                INNER JOIN mst_barang e ON (e.kode_brg=b.kode_brg {$addsql3})
                INNER JOIN mst_kel_brg f ON (e.kel_brg=f.kel_brg AND f.is_consignee='t')
                LEFT JOIN gl_currency g ON (g.gcid=d.gcid)
                WHERE 1=1 {$addsql}
                GROUP BY a.po_id, a.kode_spbgb, c.nama_supp, a.totalall, b.gcid, b.curr_rate, 
                         g.isocode, g.fmtcode, a.tgl_spbgb, c.coid, a.keterangan, a.term
                ORDER BY a.tgl_spbgb DESC";
        //echo "<pre>$sql</pre>";exit;
        //var_dump($sql) ;
        if(!empty($this->P))  $arr=$this->P;
        else if(!empty($this->Q)) $arr=$this->Q;
        
        foreach($arr as $k => $v)
        {
          if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
    
        global $QUERY_STRING;
        $QUERY_STRING = $link;  
          
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false;
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
    
        if ($rs->recordCount()<1)
        {
          $tpl->assign('row','<tr><td colspan="6">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
        }
        
        $no=1*$arr['row']*$base->kcfg['maxnum'];
        while (!$rs->EOF)
        {
    
          $tpl->AssignDynamic('row', array(
                'VNO'        => ++$no,
                'VKODEPO'    => $rs->fields['kode_po'],
                'VPO_ID'     => $rs->fields['po_id'],
                'VTGL'       => date('d-m-Y',strtotime($rs->fields['tgl_po'])),
                'VCOID'      => $rs->fields['coid'],
                'VGCID'      => $rs->fields['gcid'],
                'VCURR_RATE' => $rs->fields['curr_rate'], 
                'VCURR'      => $rs->fields['isocode'],
                'VFMT_CURR'  => $rs->fields['fmtcode'], 
                'VSUPP'      => $rs->fields['nama_supp'],
                'VKET'       => $rs->fields['keterangan'],
    			'VTOTAL'     => $rs->fields['totalall'],
          ));
                
          $tpl->parseConcatDynamic('row');
          $rs->moveNext();
        }
    }
    else
    {
        $tpl->assign(array('row'=>'<tr><td colspan="6">&nbsp;</td></tr>','PREVNEXT'=>''));
    }

    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_get_items_po($base) /*{{{*/
  {
    $kodepo = $this->get_var('kodepo');
    $po_id  = $this->get_var('po_id');
    if (trim($kodepo) == '') exit;
   
    $kode_brg = $base->dbGetOne("SELECT array(SELECT b.kode_brg 
            FROM spb_gudang_besar a, spb_gudang_besar_d b, mst_barang c, mst_kel_brg d
            WHERE a.po_id=b.po_id AND b.kode_brg=c.kode_brg AND c.kel_brg=d.kel_brg AND 
            	  d.is_consignee='t' AND a.kode_spbgb='$kodepo')");
    
    $kode_brg = trim($kode_brg,'{}');
    
    $kode_brg = str_replace(",","','",$kode_brg);
    
    $sql ="SELECT a.kode_brg, c.nama_brg, a.banyak AS jumpo, COALESCE(b.sisa,0) AS jumlah_terjual, 
                  a.harga_satuan, a.kode_satuan, e.coa_cogs_ap_konsinyasi AS coaid, COALESCE(d.vol_telah_ap,0) AS vol_telah_ap,
                  (a.banyak - COALESCE(d.vol_telah_ap,0)) AS jum_belum_po,
                  (CASE WHEN COALESCE(b.sisa,0)*-1 < (a.banyak - COALESCE(d.vol_telah_ap,0)) THEN COALESCE(b.sisa,0)    
                   ELSE a.banyak - COALESCE(d.vol_telah_ap,0) END) AS vol_sisa
            FROM spb_gudang_besar_d a
            INNER JOIN
                  (      
                      SELECT a.kode_brg, a.vol_jual, b.total_ap, (COALESCE(a.vol_jual,0) + COALESCE(b.total_ap,0)) AS sisa FROM
                      (
                                SELECT a.kode_brg, SUM(a.vol) AS vol_jual
                                FROM gl_transdetail a
                                WHERE gttid IN(10,55) AND a.kode_brg IN('$kode_brg') AND a.kode_satuan NOTNULL 
                                AND a.kode_gk NOTNULL AND a.reff_date NOTNULL 
                                AND a.vol NOTNULL
                                GROUP BY a.kode_brg
                      ) a
                      LEFT JOIN (
                                SELECT kode_brg, SUM(vol) AS total_ap
                                FROM gl_transdetail 
                                WHERE gttid=6 AND kode_brg IN('$kode_brg')
                                GROUP BY kode_brg
                      ) b ON (a.kode_brg=b.kode_brg)
                  ) b ON(a.kode_brg=b.kode_brg)
            INNER JOIN mst_barang c ON(c.kode_brg=a.kode_brg)
            INNER JOIN mst_kel_brg e ON(c.kel_brg=e.kel_brg AND e.is_consignee='t')
            LEFT JOIN (
                           SELECT kode_brg, SUM(vol) AS vol_telah_ap 
         			       FROM gl_transdetail 
                           WHERE gttid=6 AND other_reff_code='$kodepo' GROUP BY kode_brg
                       ) d ON (a.kode_brg=d.kode_brg)
            WHERE a.po_id=$po_id AND COALESCE(b.sisa,0)*-1 > 0";
 
    #die("<pre>$sql</pre>");
    $rs = $base->dbQuery($sql);
    
    $dtJSON = array();
    if($rs->recordCount()<1)
    {
        $dtJSON[] = array('status'=>'0');
    }
    else
    {   
        $dtJSON[] = array('status'=>'1');
        while(!$rs->EOF)
        {
            $dtJSON[] = $rs->fields;
            $rs->movenext();
        }
    }
 
    die(json_encode($dtJSON));
  }/*}}}*/
  //tmv3
  function sub_detail_return ($base)/*{{{*/
  {
    #$base->db->debug = true;
    $tpl = $base->_get_tpl('detail_retur_popup.html');
    $tpl->defineDynamicBlock(array('row','listItem'));
    $id = $this->get_var('id');
    $coid = $this->get_var('coid');
    $coaid_retur = $this->get_var('coaid');
    $other_code = $this->get_var('faktur');
    $gaaid = intval($this->get_var('gaaid',0));
    
    $coaid_retur = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'");		
	$sql_retur	=  "SELECT b.nama_brg,b.kode_satuan, a.kode_brg, 
					   (CASE WHEN gttid_type=20 THEN a.reff_id ELSE a.gltdid END) AS retid,
						   MAX(CASE WHEN gttid_type=20 THEN '' ELSE a.other_code END) AS no_faktur,
						   format_id_date(CASE WHEN a.gttid_type=20 THEN a.other_date ELSE a.trans_date END) AS tgl,
						   SUM(debet-credit) AS dc, SUM(debet_curr-credit_curr) AS dc_cur, 
						   SUM(CASE WHEN a.gttid_type=20 THEN 0 ELSE a.vol END) vol
					FROM gl_transdetail a, mst_barang b
					WHERE reff_date IS NULL
					AND coaid={$coaid_retur} AND coid={$coid}
					AND a.kode_brg=b.kode_brg
					GROUP BY 
							b.nama_brg,b.kode_satuan,a.kode_brg, retid, tgl
					HAVING SUM(debet-credit) > 0 
					ORDER BY a.kode_brg,b.nama_brg,b.kode_satuan";
    //$this->myprint_r($sql_retur);	

    $rs = $base->dbquery($sql_retur);

	$i=0;
	
	if ($rs->EOF)
    {
      $tpl->assign('listItem','<tr><td colspan="6">tidak ada data</td></tr>');
    }
	while (!$rs->EOF)
    {
		$item = $rs->fields['kode_brg'].' :: '. $rs->fields['nama_brg'];
		
		$amount = ($rs->fields['gcid'] == 1) ? $rs->fields['dc'] : $rs->fields['dc_cur'];
		$amountx = ($rs->fields['gcid'] == 0) ? $rs->fields['dc'] : $rs->fields['dc_cur'];
		
		// if (in_array($rs->fields['retid'],$arr_id))
		  // {
		  // $checked = "checked";
		  // }
		// else
		  // {
		  // $checked = "";
		  // }
		
		$pilih = "<input type=\"checkbox\" id=\"pilih_return[{$i}]\" name=\"pilih_return[]\" $checked onclick=\"jum_amount({$i})\">";
		$nilai = "<input type=\"hidden\" name=\"nilai_amount[]\" value=\"{$amount}\">";
		/*
		$orc		= $rs->fields['other_reff_code'];
		$x			= $rs->fields['kode_brg'];
		$x2			= $rs->fields['nama_brg'];
		
		$a			= "select   a.gltdid from gl_transdetail a , mst_barang b where  a.coid =$coid and a.other_reff_code != '0' and a.kode_brg = '$x'  and b.nama_brg ='$x2' ";
  		$rs2 		= $base->dbquery($a);	*/	

  // $base->db->debug = true;
      $tpl->Assign(array(
      'no_pox'         => $rs2->fields['other_reff_code'],
    ));

		$tpl->assignDynamic('listItem', array(
			'TANGGAL'  => $rs->fields['tgl'],
			'VRETID'  => $rs->fields['retid'],
			'ITEM'     => $item,
			'KODE_SAT'     => $rs->fields['kode_satuan'],
			'VOLUME'    => $rs->fields['vol'],
			'VFAKTUR'    => $rs->fields['no_faktur'],
			'AMOUNT'    => $amount,
			//'NM_BRG'	=> $rs2->fields['gltdid'],
			//'no_pox'	=> $rs2->fields['other_reff_code'],
			'no_pox'	=> '',
			'PILIH'  => $pilih.$nilai,
			//'mana'		=>$rs2->fields['other_reff_code']." ".$rs2->fields['kode_brg']." ".$rs2->fields['nama_brg'],
			'i' => $i
		  ));
		  $tpl->parseConcatDynamic('listItem');
		  $rs->moveNext();
		  $tpl ->assign('NIL',$i);
		  $i++;
	}
	
	$tpl->assign('jml_row', --$i);
	
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_detail_return_old ($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('one_var.html');
    $txt = "
        <div class='listing'>List Inventory Return To Supplier<br>
        <table><thead><th>Tanggal</th><th>Item</th><th>Kode Satuan</th><th>Volume</th><th>Amount</th></thead>
        ";
    $id = $this->get_var('id');
    $coid = $this->get_var('coid');
    $coaid_retur = $this->get_var('coaid');
    $gaaid = intval($this->get_var('gaaid',0));

    /*
    $sql = "SELECT a.*,format_id_date(a.trans_date) as tgl, b.nama_brg
      FROM gl_transdetail a, mst_barang b WHERE a.kode_brg=b.kode_brg
      AND a.reff_date IS NULL
      AND coaid=$coaid_retur AND coid={$coid} AND reff_id IN ($id)";
    */

    $sql_retur = "SELECT (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END) AS retid,
      format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END) AS tgl,b.nama_brg,b.kode_satuan,
      SUM(debet-credit) AS dc, 
      SUM(debet_curr-credit_curr) AS dc_cur, 
      a.kode_brg,a.gcid,
      SUM(-1 * vol*c.isikecil) AS vol
        FROM gl_transdetail a, mst_barang b, barang_satuan c
        WHERE reff_date IS NULL
      AND coaid=$coaid_retur AND coid={$coid}
      AND a.kode_brg=b.kode_brg 
      AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
      --
      AND (CASE WHEN vol<0 THEN a.reff_id IN ($id) ELSE true END)
      AND gltid <> $gaaid
      --
    GROUP BY (CASE WHEN vol<0 THEN a.gltdid ELSE a.reff_id END),a.gcid
    ,format_id_date(CASE WHEN vol<0 THEN a.trans_date ELSE a.other_date END),b.nama_brg,b.kode_satuan,a.kode_brg
    HAVING SUM(debet-credit) > 0
      ";

    //$this->myprint_r($sql_retur);

    $rs = $base->dbquery($sql_retur);
    while (!$rs->EOF)
    {
      $txt .= "\r\n<tr><td>{$rs->fields['tgl']}</td><td>{$rs->fields['kode_brg']} {$rs->fields['nama_brg']}</td><td>{$rs->fields['kode_satuan']}</td><td>{$rs->fields['vol']}</td><td>";
      $txt .= ($rs->fields['gcid'] == 1) ? $rs->fields['dc'] : $rs->fields['dc_cur'];
      //$txt .= ($rs->fields['gcid'] == 1) ? $rs->fields['debet'] : $rs->fields['debet_curr'];
      $txt .= "</td></tr>";
      $rs->moveNext();
    }
    $txt .= "</table></div>";
    $tpl->Assign('ONE',$txt);
    $this->tpl = $tpl;
  }/*}}}*/

  //tmpv3 ok

function sub_aging_ap($base)/*{{{*/
  {
    //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    $xls = ($this->get_var('xls','')=="")? false: true;
		$reload = ($this->get_var('reload','')=="")? false: true;
    $gcid = $this->get_var('gcid');

    $sdate = $this->get_var('sdate', date('01-m-Y'));
    #$edate = $this->get_var('edate', date('d-m-Y'));
    
    $sd = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $sdate, $regs) ?
      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-01'));
    #$ed = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $edate, $regs) ?
    #  "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-d'));


    if ($xls)
    {
      $tpl  = $base->_get_tpl('finance_aging_ap_prn.html');    
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.'filename=aging_ap_'.$sdate.'-'.$edate.'.xls');
      $this->no_format_money = true;
    }
    else
      $tpl  = $base->_get_tpl('finance_aging_ap.html');

    $tpl->assign(array(
      'sdate' => $sdate,
      #'edate' => $edate
    ));

		//coaid_ap
		$coaid_ap = $this->get_var('coaid_ap');
		$sql = "SELECT 'NULL' AS coacodename, -1 AS coaid_ap
		          UNION ALL
				SELECT DISTINCT (b.coacode||' '||b.coaname) AS coacodename,a.coaid_ap
				FROM   mst_supplier a, gl_coa b
				WHERE  a.coaid_ap=b.coaid
                UNION ALL
                SELECT coacode||' '||coaname AS coacodename, coaid FROM gl_coa WHERE default_account='MY_DP_PURCHASING'
                ";
		$rs   = $base->dbQuery($sql);
    $tpl->assign('coaid_ap', $rs->getMenu2('coaid_ap', $coaid_ap, true, false,0,'onChange="just_reload();"'));
		
    $coid = $this->get_var('coid', 0);
  
	$sql	= "	SELECT UPPER(nama_supp||' - '||kode_supp),coid FROM mst_supplier 
						WHERE 	coid>0 
						";
	$sql .= ($coaid_ap>0)?" AND coaid_ap='".$coaid_ap."'":"";
	$sql .= "ORDER BY UPPER(nama_supp)";
    $rs   = $base->dbQuery($sql);
    $tpl->assign('coid', $rs->getMenu2('coid', $coid, true, false));
    
    $sql = "SELECT isocode||' '||description, gcid FROM gl_currency ORDER BY gcid";
    $rs = $base->dbQuery($sql);
    $tpl->assign('VCURRENCY', $rs->getMenu2('gcid', $gcid, true, false));

		
		
    $tplr =&$tpl->defineDynamicBlock('row');
    $tpla =&$tplr->defineDynamicBlock('anak');

		//$addsql = " AND DATE(gaa.mydate)<='{$sd}'";
		$addsql = "";
		$addsql2 = "";
    $addhaving = " AND MAX(DATE(a.tgl_gl))<='{$sd}'";
    
    $addsql.= $coid==0 ? "" : " AND a.coid={$coid}";
		
		if($coaid_ap!='')
    {
			$addsql.=($coaid_ap=='-1')?" AND a.coaid IS NULL":" AND a.coaid=$coaid_ap";
			$addsql2.=($coaid_ap=='-1')?"":" AND a.coaid=$coaid_ap";
    }
			

		  $addsql.= $reload?" AND 1=2":"";
  		$addsql2.= $reload?" AND 1=2":"";
    //bila nga ada coa, kosongin aja ...
    if (intval($coaid_ap) == 0)
    {
		  $addsql.= " AND 1=2";
  		$addsql2.= " AND 1=2";
    }

    $addsql .= ($gcid != '') ? " AND a.gcid={$gcid} " : "";
    
    /**
    $sql  = "
      SELECT 	co.coid, co.nama_supp||'.'||co.coid AS coname, co.limitamount,
              gaa.ref_text,
							TO_CHAR(gaa.mydate, 'yyyy-mm-dd') AS mydate,
							TO_CHAR(gaa.duedate, 'yyyy-mm-dd') AS duedate,
							
							(gaa.myamount-COALESCE(allp.paid,0)) AS myamount,
							(DATE('$sd')-DATE(gaa.mydate)) AS up
      FROM 		gl_ap_ar gaa 
							LEFT JOIN 
		      			(SELECT SUM(debet) AS paid,b.ref_id FROM cashbank_inout a, cashbank_inoutdetail b WHERE a.cbiid=b.cbiid AND a.cbitype=2 
									AND DATE(a.paydate)<='$sd'
									GROUP BY b.ref_id) allp
      				ON (gaa.gaaid=allp.ref_id),  mst_supplier co
      --WHERE 	gaa.mystatus=4 AND gaa.mytype in (1,3,5) AND gaa.coid=co.coid 
			WHERE 	gaa.mystatus=4 AND gaa.mytype in (1) AND gaa.coid=co.coid 
							--AND ((gaa.myamount-gaa.total_payment) <> 0)
							{$addsql}
							AND (gaa.myamount-COALESCE(allp.paid,0)) <> 0
      ORDER BY co.nama_supp, gaa.mydate
      ";#echo $sql;
    **/
//$base->db->debug = true;
    $sql_old = "
            SELECT    COALESCE(a.coid,0) as coid, coalesce(a.nama_supp,d.typename)||'.'||COALESCE(a.coid,0) AS coname, coalesce(a.limitamount,0) as limitamount,
                      (CASE WHEN a.gttid IN(28,62) THEN coalesce(a.other_text,'') 
                       WHEN a.gttid=6 THEN COALESCE(a.other_reff_code)
                       ELSE coalesce(a.other_code,'') END)  AS ref_text,
                      SUM(CASE WHEN c.default_debet='t' THEN a.debet_curr-a.credit_curr ELSE a.credit_curr - a.debet_curr END) as myamount_curr,
                      MAX(CASE WHEN a.gttid IN(28,62) THEN curr_rate ELSE 1 END) curr_rate,
                      MAX(CASE WHEN a.gttid IN(28,62) THEN b.isocode ELSE 'IDR' END) isocode, 
                      MAX(CASE WHEN a.gttid IN(28,62) THEN b.gcid ELSE 1 END) gcid,
                      MAX(format_id_date(a.tgl_gl)) AS mydate,
                      MIN(format_id_date(a.reff_date)) AS duedate,
                      SUM(CASE WHEN c.default_debet='t' THEN a.debet-a.credit ELSE a.credit-a.debet END) AS myamount,
                      (DATE('$sd')-DATE(MAX(a.tgl_gl))) AS up
			,(CASE WHEN a.gttid=6 AND a.gttid_type=6 THEN a.other_reff_code END) no_po
                      FROM 
                      (
                       SELECT 
                       a.*,c.nama_supp, c.limitamount , aa.trans_date AS tgl_gl, aa.gttid as gttid_gl
                       FROM gl_trans aa JOIN gl_transdetail a ON (aa.gltid=a.gltid)
                       LEFT JOIN mst_supplier c
                       ON (a.coid=c.coid AND (CASE WHEN aa.gttid<>6 AND aa.gttid<>1 THEN c.coaid_ap=a.coaid ELSE TRUE END))
                       WHERE aa.is_posted='t'  $addsql2
                       AND DATE(aa.trans_date) <= DATE('{$sd}')
                      ) a,
                      gl_currency b  ,gl_coa c, gl_transtype d
                      WHERE a.gcid=b.gcid AND a.coaid=c.coaid  AND 1=1 AND a.gttid_gl = d.gttid
                           {$addsql}
                      GROUP BY a.other_reff_code,
				a.gttid,a.gttid_type,
                      		(CASE WHEN a.gttid IN(28,62) THEN coalesce(a.other_text,'') 
                       		WHEN a.gttid=6 THEN COALESCE(a.other_reff_code)
                       		ELSE coalesce(a.other_code,'') END),
                  		COALESCE(a.coid,0), coalesce(a.nama_supp,d.typename)||'.'||COALESCE(a.coid,0) , coalesce(a.limitamount,0)
                      HAVING SUM(a.credit-a.debet) <> 0
                       {$addhaving}
                      ORDER BY coalesce(a.nama_supp,d.typename)||'.'||COALESCE(a.coid,0) , MAX(DATE(a.tgl_gl))
      ";

    $sql = "
            SELECT    COALESCE(a.coid,0) as coid, coalesce(a.nama_supp,'')||'.'||COALESCE(a.coid,0) AS coname, coalesce(a.limitamount,0) as limitamount,
                      (CASE WHEN a.gttid IN(28,62) THEN coalesce(a.other_text,'') 
                       WHEN a.gttid=6 THEN COALESCE(a.other_code,'')
                       ELSE coalesce(a.other_code,'') END)  AS ref_text,
                      SUM(CASE WHEN c.default_debet='t' THEN a.debet_curr-a.credit_curr ELSE a.credit_curr - a.debet_curr END) as myamount_curr,
                      MAX(CASE WHEN a.gttid IN(28,62) THEN curr_rate ELSE 1 END) curr_rate,
                      MAX(CASE WHEN a.gttid IN(28,62) THEN b.isocode ELSE 'IDR' END) isocode, 
                      MAX(CASE WHEN a.gttid IN(28,62) THEN b.gcid ELSE 1 END) gcid,
                      MAX(format_id_date(a.tgl_gl)) AS mydate,
                      MIN(format_id_date(a.reff_date)) AS duedate,
                      SUM(CASE WHEN c.default_debet='t' THEN a.debet-a.credit ELSE a.credit-a.debet END) AS myamount,
                      (DATE('$sd')-DATE(MAX(a.tgl_gl))) AS up,
			a.other_reff_code as no_po
                      FROM 
                      (
                       SELECT COALESCE(a.coid, aa.coid) as coid , a.coaid, a.other_text, a.other_code, a.debet, a.credit, a.debet_curr, a.credit_curr, aa.gttid, 
                        	a.curr_rate, a.gcid,
				--c.nama_supp, 
				(CASE WHEN aa.gttid = 1 AND aa.coid IS NULL THEN
					'0. Manual Journal'
				      WHEN aa.gttid = 24 THEN 
					'0. Migration' 
				      ELSE 
					c.nama_supp 
				      END) as nama_supp, 
				c.limitamount , aa.trans_date AS tgl_gl, a.reff_date,
				(CASE WHEN a.gttid = 28 THEN 
                            		dd.reff_name
				      WHEN a.gttid = 62 THEN
					NULL	
                             	      ELSE  
                                	a.other_reff_code
                            	END) as other_reff_code 
                       FROM gl_trans aa JOIN gl_transdetail a ON (aa.gltid=a.gltid)
                       		LEFT JOIN gl_trans dd ON a.reff_id = dd.gltid  AND a.gttid = 28
                       		LEFT JOIN mst_supplier c
                       			ON (COALESCE(a.coid, aa.coid) = c.coid AND (CASE WHEN aa.gttid<>6 AND aa.gttid<>1 THEN c.coaid_ap=a.coaid ELSE TRUE END))
                       WHERE aa.is_posted='t'  $addsql2
                       AND DATE(aa.trans_date) <= DATE('{$sd}')
                      ) a,
                      gl_currency b  ,gl_coa c
                      WHERE a.gcid=b.gcid AND a.coaid=c.coaid  AND 1=1
                           {$addsql}
                      GROUP BY a.other_reff_code,
                      (CASE WHEN a.gttid IN(28,62) THEN coalesce(a.other_text,'') 
                       WHEN a.gttid=6 THEN COALESCE(a.other_code,'')
                       ELSE coalesce(a.other_code,'') END),
                  COALESCE(a.coid,0), coalesce(a.nama_supp,'')||'.'||COALESCE(a.coid,0) , coalesce(a.limitamount,0)
                      HAVING SUM(a.credit-a.debet) <> 0
                       {$addhaving}
                      ORDER BY coalesce(a.nama_supp,'')||'.'||COALESCE(a.coid,0) , MAX(DATE(a.tgl_gl))
      ";

    $rs   = $base->dbQuery($sql);

    $no = 0;
    $total = array(0,0,0,0);
    // addd by UQ
    $ada = false;
    while(!$rs->EOF)
    {
      $coid = $rs->fields['coid'];
      $coname = $rs->fields['coname'];
      $limitamount = $rs->fields['limitamount'];
      $jml  = array(0,0,0,0);
      $anak_printed = false;      
      while(!$rs->EOF && $coid==$rs->fields['coid'])
      {

        if (round($rs->fields['myamount']) == 0)
        {
					//echo "{$rs->fields['coname']}...<br>";
          //echo "{$rs->fields['myamount']}...";
          $rs->moveNext();
          continue;
        }
        
        if ($rs->fields['myamount'] < 0)
        {
          //echo "TESTAH: OKOK {$rs->fields['myamount']}<br>\r\n";
        }
        $ada = true;
        $up0 = $up1 = $up2 = $up3 = $up4 = '';
        $up  = $rs->fields['up']=='00:00:00' ? 0 : 
          trim($rs->fields['up'], ' days');
        
        // UQ add 0
       // if ($up<=0) $up0 = $rs->fields['myamount'];
        if ($up<31) $up1 = $rs->fields['myamount'];
        elseif ($up<61) $up2 = $rs->fields['myamount'];
        elseif ($up<91) $up3 = $rs->fields['myamount'];
        else $up4 = $rs->fields['myamount'];

        $mycurr_rate = 1;
        if ($rs->fields['myamount_curr']<>0)
        {
          $mycurr_rate = $rs->fields['myamount'] / $rs->fields['myamount_curr'];
        }

        $tplr->assignDynamic('anak', array(
          'no'      => ++$i,
          'coname'  => $rs->fields['coname'],
	  'no_po'   => $rs->fields['no_po'],	
          'ref_text'=> $rs->fields['ref_text'],
          'mydate'  => $rs->fields['mydate'],
          'duedate' => $rs->fields['duedate'],
          'myamount'=> ($xls)?$rs->fields['myamount']:$this->format_money($base,$rs->fields['myamount']),
          'myamount_curr' => ($xls)?$rs->fields['myamount_curr']:$this->format_money($base,$rs->fields['myamount_curr']),
          //'vcurrency_rate'  => ($xls)?$rs->fields['curr_rate']:$this->format_money($base,$rs->fields['curr_rate']),
          'vcurrency_rate'  => ($xls)?$mycurr_rate:$this->format_money($base,$mycurr_rate),
          'vcurrency' => $rs->fields['isocode'],
          // UQ add 0
          'up0'     => ($xls)?$up0:$this->format_money($base,$up0),          
          'up1'     => ($xls)?$up1:$this->format_money($base,$up1),
          'up2'     => ($xls)?$up2:$this->format_money($base,$up2),
          'up3'     => ($xls)?$up3:$this->format_money($base,$up3),
          'up4'     => ($xls)?$up4:$this->format_money($base,$up4)
        ));
        $jml[0] += $rs->fields['myamount'];
        $jml[1] += $up1;
        $jml[2] += $up2;
        $jml[3] += $up3;
        $jml[4] += $up4;
        // UQ add 0
        $jml[5] += $up0;
				
        $rs->moveNext();
        $tplr->parseConcatDynamic('anak');
				$anak_printed = true;
      }
			// Dadan: anaknya ga dicetak, jadi totalnya ga usah diitung alias dilewat aza.
			if(!$anak_printed)
        continue;
			
      $total[0] += $jml[0];
      $total[1] += $jml[1];
      $total[2] += $jml[2];
      $total[3] += $jml[3];
      $total[4] += $jml[4];
      // UQ add 0
      $total[5] += $jml[5];

            
      $tpl->assignDynamic('row', array(
        'coname'      => $coname,
        'jml_myamount'=> ($xls)?$jml[0]:$this->format_money($base,$jml[0]),
        'jml_mylimit'=> ($xls)?$limitamount:$this->format_money($base,$limitamount),
        'jml_sisa'=> ($xls)?$limitamount-$jml[0]:$this->format_money($base,$limitamount-$jml[0]),
        // UQ add 0
        'jml_up0'     => ($xls)?$jml[5]:$this->format_money($base,$jml[5]),        
        'jml_up1'     => ($xls)?$jml[1]:$this->format_money($base,$jml[1]),
        'jml_up2'     => ($xls)?$jml[2]:$this->format_money($base,$jml[2]),
        'jml_up3'     => ($xls)?$jml[3]:$this->format_money($base,$jml[3]),
        'jml_up4'     => ($xls)?$jml[4]:$this->format_money($base,$jml[4])
      ));
      $tpl->parseConcatDynamic('row');
      $tpla->emptyParsedPage();
    }
        
    // add by UQ
    if (!$ada)
        $tpl->assign('row','');

    $tpl->assign(array(
      'ttl_myamount'=> ($xls)?$total[0]:$this->format_money($base,$total[0]),
      'ttl_up1'     => ($xls)?$total[1]:$this->format_money($base,$total[1]),
      'ttl_up2'     => ($xls)?$total[2]:$this->format_money($base,$total[2]),
      'ttl_up3'     => ($xls)?$total[3]:$this->format_money($base,$total[3]),
      'ttl_up4'     => ($xls)?$total[4]:$this->format_money($base,$total[4]),
      // UQ add 0
      'ttl_up0'     => ($xls)?$total[5]:$this->format_money($base,$total[5]),
      //'PERTGL'      => "'{$sdate}' - '{$edate}'",
			'PERTGL'      => "'{$sdate}'",
      'SID'         => MYSID,
    ));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_aging_ap_3Juni2014($base)/*{{{*/
  {
    #$base->db->debug = true;
    $xls = ($this->get_var('xls','')=="")? false: true;
		$reload = ($this->get_var('reload','')=="")? false: true;
    $gcid = $this->get_var('gcid');

    $sdate = $this->get_var('sdate', date('d-m-Y'));
    #$edate = $this->get_var('edate', date('d-m-Y'));
    
    $sd = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $sdate, $regs) ?
      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-01'));
    #$ed = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $edate, $regs) ?
    #  "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-d'));


    if ($xls)
    {
      $tpl  = $base->_get_tpl('finance_aging_ap_prn.html');    
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.'filename=aging_ap_'.$sdate.'-'.$edate.'.xls');
      $this->no_format_money = true;
    }
    else
      $tpl  = $base->_get_tpl('finance_aging_ap.html');

    $tpl->assign(array(
      'sdate' => $sdate,
      #'edate' => $edate
    ));

		//coaid_ap
		$coaid_ap = $this->get_var('coaid_ap');
		$sql = "SELECT 'NULL' AS coacodename, -1 AS coaid_ap
							UNION ALL
						SELECT DISTINCT (b.coacode||' '||b.coaname) AS coacodename,a.coaid_ap
						FROM   mst_supplier a, gl_coa b
						WHERE  a.coaid_ap=b.coaid";
		$rs   = $base->dbQuery($sql);
    $tpl->assign('coaid_ap', $rs->getMenu2('coaid_ap', $coaid_ap, true, false,0,'onChange="just_reload();"'));
		
    $coid = $this->get_var('coid', 0);
  
	$sql	= "	SELECT UPPER(nama_supp||' - '||kode_supp),coid FROM mst_supplier 
						WHERE 	coid>0 
						";
	$sql .= ($coaid_ap>0)?" AND coaid_ap='".$coaid_ap."'":"";
	$sql .= "ORDER BY UPPER(nama_supp)";
    $rs   = $base->dbQuery($sql);
    $tpl->assign('coid', $rs->getMenu2('coid', $coid, true, false));
    
    $sql = "SELECT isocode||' '||description, gcid FROM gl_currency ORDER BY gcid";
    $rs = $base->dbQuery($sql);
    $tpl->assign('VCURRENCY', $rs->getMenu2('gcid', $gcid, true, false));

		
		
    $tplr =&$tpl->defineDynamicBlock('row');
    $tpla =&$tplr->defineDynamicBlock('anak');

		//$addsql = " AND DATE(gaa.mydate)<='{$sd}'";
		$addsql = "";
		$addsql2 = "";
    $addhaving = " AND MAX(DATE(a.trans_date))<='{$sd}'";
    
    $addsql.= $coid==0 ? "" : " AND a.coid={$coid}";
		
		if($coaid_ap!='')
    {
			$addsql.=($coaid_ap=='-1')?" AND a.coaid IS NULL":" AND a.coaid=$coaid_ap";
			$addsql2.=($coaid_ap=='-1')?"":" AND a.coaid=$coaid_ap";
    }
			

		  $addsql.= $reload?" AND 1=2":"";
  		$addsql2.= $reload?" AND 1=2":"";
    //bila nga ada coa, kosongin aja ...
    if (intval($coaid_ap) == 0)
    {
		  $addsql.= " AND 1=2";
  		$addsql2.= " AND 1=2";
    }

    $addsql .= ($gcid != '') ? " AND a.gcid={$gcid} " : "";
    
    /**
    $sql  = "
      SELECT 	co.coid, co.nama_supp||'.'||co.coid AS coname, co.limitamount,
              gaa.ref_text,
							TO_CHAR(gaa.mydate, 'yyyy-mm-dd') AS mydate,
							TO_CHAR(gaa.duedate, 'yyyy-mm-dd') AS duedate,
							
							(gaa.myamount-COALESCE(allp.paid,0)) AS myamount,
							(DATE('$sd')-DATE(gaa.mydate)) AS up
      FROM 		gl_ap_ar gaa 
							LEFT JOIN 
		      			(SELECT SUM(debet) AS paid,b.ref_id FROM cashbank_inout a, cashbank_inoutdetail b WHERE a.cbiid=b.cbiid AND a.cbitype=2 
									AND DATE(a.paydate)<='$sd'
									GROUP BY b.ref_id) allp
      				ON (gaa.gaaid=allp.ref_id),  mst_supplier co
      --WHERE 	gaa.mystatus=4 AND gaa.mytype in (1,3,5) AND gaa.coid=co.coid 
			WHERE 	gaa.mystatus=4 AND gaa.mytype in (1) AND gaa.coid=co.coid 
							--AND ((gaa.myamount-gaa.total_payment) <> 0)
							{$addsql}
							AND (gaa.myamount-COALESCE(allp.paid,0)) <> 0
      ORDER BY co.nama_supp, gaa.mydate
      ";#echo $sql;
    **/
//$base->db->debug = true;
    $sql = "
            SELECT    COALESCE(a.coid,0) as coid, coalesce(a.nama_supp,'')||'.'||COALESCE(a.coid,0) AS coname, coalesce(a.limitamount,0) as limitamount,
                      (CASE WHEN a.gttid IN(28,62) THEN coalesce(a.other_text,'') ELSE coalesce(a.other_code,'') END)  AS ref_text,
                      SUM(a.credit_curr - a.debet_curr) as myamount_curr,
                      MAX(CASE WHEN a.gttid IN(28,62) THEN curr_rate ELSE 1 END) curr_rate,
                      MAX(CASE WHEN a.gttid IN(28,62) THEN b.isocode ELSE 'IDR' END) isocode, 
                      MAX(CASE WHEN a.gttid IN(28,62) THEN b.gcid ELSE 1 END) gcid,
                      MAX(format_id_date(a.trans_date)) AS mydate,
                      MIN(format_id_date(a.reff_date)) AS duedate,
                      SUM(a.credit-a.debet) AS myamount,
                      (DATE('$sd')-DATE(MAX(a.trans_date))) AS up
                      FROM 
                      (
                       SELECT 
                       a.*,c.nama_supp, c.limitamount 
                       FROM gl_trans aa JOIN gl_transdetail a ON (aa.gltid=a.gltid)
                       LEFT JOIN mst_supplier c
                       ON (a.coid=c.coid AND c.coaid_ap=a.coaid)
                       WHERE aa.is_posted='t'  $addsql2
                       AND DATE(a.trans_date) <= DATE('{$sd}')
                      ) a,
                      gl_currency b 
                      WHERE a.gcid=b.gcid AND 1=1
                           {$addsql}
                      GROUP BY 
                      (CASE WHEN a.gttid IN(28,62) THEN coalesce(a.other_text,'') ELSE coalesce(a.other_code,'') END),
                  COALESCE(a.coid,0), coalesce(a.nama_supp,'')||'.'||COALESCE(a.coid,0) , coalesce(a.limitamount,0)
                      HAVING SUM(a.credit-a.debet) <> 0
                       {$addhaving}
                      ORDER BY coalesce(a.nama_supp,'')||'.'||COALESCE(a.coid,0) , MAX(DATE(a.trans_date))
      ";
    $rs   = $base->dbQuery($sql);

    $no = 0;
    $total = array(0,0,0,0);
    // addd by UQ
    $ada = false;
    while(!$rs->EOF)
    {
      $coid = $rs->fields['coid'];
      $coname = $rs->fields['coname'];
      $limitamount = $rs->fields['limitamount'];
      $jml  = array(0,0,0,0);
      $anak_printed = false;      
      while(!$rs->EOF && $coid==$rs->fields['coid'])
      {

        if (round($rs->fields['myamount']) == 0)
        {
					//echo "{$rs->fields['coname']}...<br>";
          //echo "{$rs->fields['myamount']}...";
          $rs->moveNext();
          continue;
        }
        
        if ($rs->fields['myamount'] < 0)
        {
          //echo "TESTAH: OKOK {$rs->fields['myamount']}<br>\r\n";
        }
        $ada = true;
        $up0 = $up1 = $up2 = $up3 = $up4 = '';
        $up  = $rs->fields['up']=='00:00:00' ? 0 : 
          trim($rs->fields['up'], ' days');
        
        // UQ add 0
       // if ($up<=0) $up0 = $rs->fields['myamount'];
        if ($up<31) $up1 = $rs->fields['myamount'];
        elseif ($up<61) $up2 = $rs->fields['myamount'];
        elseif ($up<91) $up3 = $rs->fields['myamount'];
        else $up4 = $rs->fields['myamount'];

        $mycurr_rate = 1;
        if ($rs->fields['myamount_curr']<>0)
        {
          $mycurr_rate = $rs->fields['myamount'] / $rs->fields['myamount_curr'];
        }

        $tplr->assignDynamic('anak', array(
          'no'      => ++$i,
          'coname'  => $rs->fields['coname'],
          'ref_text'=> $rs->fields['ref_text'],
          'mydate'  => $rs->fields['mydate'],
          'duedate' => $rs->fields['duedate'],
          'myamount'=> ($xls)?$rs->fields['myamount']:$this->format_money($base,$rs->fields['myamount']),
          'myamount_curr' => ($xls)?$rs->fields['myamount_curr']:$this->format_money($base,$rs->fields['myamount_curr']),
          //'vcurrency_rate'  => ($xls)?$rs->fields['curr_rate']:$this->format_money($base,$rs->fields['curr_rate']),
          'vcurrency_rate'  => ($xls)?$mycurr_rate:$this->format_money($base,$mycurr_rate),
          'vcurrency' => $rs->fields['isocode'],
          // UQ add 0
          'up0'     => ($xls)?$up0:$this->format_money($base,$up0),          
          'up1'     => ($xls)?$up1:$this->format_money($base,$up1),
          'up2'     => ($xls)?$up2:$this->format_money($base,$up2),
          'up3'     => ($xls)?$up3:$this->format_money($base,$up3),
          'up4'     => ($xls)?$up4:$this->format_money($base,$up4)
        ));
        $jml[0] += $rs->fields['myamount'];
        $jml[1] += $up1;
        $jml[2] += $up2;
        $jml[3] += $up3;
        $jml[4] += $up4;
        // UQ add 0
        $jml[5] += $up0;
				
        $rs->moveNext();
        $tplr->parseConcatDynamic('anak');
				$anak_printed = true;
      }
			// Dadan: anaknya ga dicetak, jadi totalnya ga usah diitung alias dilewat aza.
			if(!$anak_printed)
        continue;
			
      $total[0] += $jml[0];
      $total[1] += $jml[1];
      $total[2] += $jml[2];
      $total[3] += $jml[3];
      $total[4] += $jml[4];
      // UQ add 0
      $total[5] += $jml[5];

            
      $tpl->assignDynamic('row', array(
        'coname'      => $coname,
        'jml_myamount'=> ($xls)?$jml[0]:$this->format_money($base,$jml[0]),
        'jml_mylimit'=> ($xls)?$limitamount:$this->format_money($base,$limitamount),
        'jml_sisa'=> ($xls)?$limitamount-$jml[0]:$this->format_money($base,$limitamount-$jml[0]),
        // UQ add 0
        'jml_up0'     => ($xls)?$jml[5]:$this->format_money($base,$jml[5]),        
        'jml_up1'     => ($xls)?$jml[1]:$this->format_money($base,$jml[1]),
        'jml_up2'     => ($xls)?$jml[2]:$this->format_money($base,$jml[2]),
        'jml_up3'     => ($xls)?$jml[3]:$this->format_money($base,$jml[3]),
        'jml_up4'     => ($xls)?$jml[4]:$this->format_money($base,$jml[4])
      ));
      $tpl->parseConcatDynamic('row');
      $tpla->emptyParsedPage();
    }
        
    // add by UQ
    if (!$ada)
        $tpl->assign('row','');

    $tpl->assign(array(
      'ttl_myamount'=> ($xls)?$total[0]:$this->format_money($base,$total[0]),
      'ttl_up1'     => ($xls)?$total[1]:$this->format_money($base,$total[1]),
      'ttl_up2'     => ($xls)?$total[2]:$this->format_money($base,$total[2]),
      'ttl_up3'     => ($xls)?$total[3]:$this->format_money($base,$total[3]),
      'ttl_up4'     => ($xls)?$total[4]:$this->format_money($base,$total[4]),
      // UQ add 0
      'ttl_up0'     => ($xls)?$total[5]:$this->format_money($base,$total[5]),
      //'PERTGL'      => "'{$sdate}' - '{$edate}'",
			'PERTGL'      => "'{$sdate}'",
      'SID'         => MYSID,
    ));
    $this->tpl = $tpl;
  }/*}}}*/
  //braw ok
  
   function sub_pilih_po($base)/*{{{*/
  {
    
    
  	//die('berhenti');
	
  	$tpl  = $base->_get_tpl('pilih_po.html');
	//$dp = new dateparse;
	//$p = new TeraNavbar($base,'row');
	$coid 	= $this->get_var('coid');
	//echo "$coid";
	$tgl1 	= $this->get_var('tgl1', date('d-m-Y'));
		$tgl2	= $this->get_var('tgl2', date('d-m-Y'));
		$suplieur = $this->get_var('suplieur');
		$kode_po = $this->get_var('kode_po');
		$per = $this->get_var('per');
		//echo "$per";
		$c = $this->get_var('c');
		$addsupplier = $this->get_var('addsupplier');
        $nomor_inv = $this->get_var('nomor_inv');
		//$dp = new dateparse;
		$tpl->defineDynamicBlock(array('row'));
		if($_SESSION['userdata']->pid=='1') $base->db->debug =true;
		$tpl->assign(array(
					'tgl_awal'				=> $base->getLang("Periode"),
					'tgl_akhir'				=> $base->getLang("Tgl. Akhir"),
					'jenis_transaksi'		=> $base->getLang("Jenis Transaksi"),
					'CPERSH'				=> $pabrik,
					'LEGEND'				=>  '<img src="images/mark1.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
					                            <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Processed&nbsp;&nbsp;',
					'VPERSH'				=> $base->getLang("Status Invoice"),
					'Tanggal2'				=> $base->getLang("Tanpa Tanggal"),
					'Kode_PO'				=> $base->getLang("Kode PO"),
					'Nama_SUPP'				=> $base->getLang("Nama Supplier"),
					'tanpa_dijamin'			=> $base->getLang("Tanpa Dijamin"),
					'TANGGAL'				=> $base->getLang("Tanggal"),
					'tanggall'				=> $base->getLang("Tanggal"),
					'tanpa_tanggal'			=> $base->getLang("Tanpa Tanggal"),
					'transaksi_cash'		=> $base->getLang("Transaksi Cash"),
					'transaksi_paket_rawat'	=> $base->getLang("Transaksi Paket Rawat"),
					'jenis_resep'			=> $base->getLang("Jenis Resep"),
					'Resep Operasi'			=> $base->getLang("Resep Obat Operasi"),
					'Resep Perawatan'		=> $base->getLang("Resep Perawatan"),
					'Resep Bayi'			=> $base->getLang("Resep Bayi"),
					'Transaksi Cash'		=> $base->getLang("Transaksi Cash"),
					'Nama Pasien'			=> $base->getLang("Nama Pasien"),
					'Transaksi Paket Rawat'	=> $base->getLang("Transaksi Paket Rawat"),
					'TITLE'     	=> $base->getLang("Supplier's Invoice"),
					'tgl1'      	=> $tgl1,
					'tgl2'      	=> $tgl2,
					'coid'      	=> $coid,
					'suplieur'		=> $suplieur,
					'kode_po'		=> $kode_po,
					'no_invoice'	=> $no_invoice,
					'per'			=> $per,
                    'vnomor_inv'    => $nomor_inv
					
				));
				if(!empty($this->P))  
					$arr=$this->P;
			else if(!empty($this->Q)) 
					$arr=$this->Q;
			
			$addSql = "";
			if ($coid!=''){
			$addSql1 .= " where b.coid='$coid'";
			}
			if ($kode_po!='')
			$addSql .= $kode_po ? " and lower(a.kode_spbgb) like '%".strtolower($kode_po)."%'" : "";
			if ($nomor_inv!=''){ 
			$addSql .= " and lower(c.other_code) like '%".strtolower($nomor_inv)."%'";
			}
			if ($per==1)	{
			
			$addSql1 .= '';
			} else if ($per==2){
			
			$addSql1 .= 'and gaa.mystatus=4';
			}else if ($per==3){
			$addSql1 .= 'and gaa.mystatus=1';
			}
			
			$sql1 = "SELECT c.gltid, b.nama_supp,b.coid,a.*, c.other_code AS nomor_inv, d.kode_po, d.tgl_terima_faktur, total_inv
                    FROM spb_gudang_besar a 
                    --INNER JOIN mst_supplier b ON (a.kode_supp=b.kode_supp AND b.is_tunai='f')   
                    INNER JOIN mst_supplier b ON (a.kode_supp=b.kode_supp)   
                    LEFT JOIN (SELECT b.gltid, a.reff_name, a.other_code, (b.credit+a.other_data+a.other_value - b.other_subtotal) AS total_inv
                    		   FROM gl_trans a
                               INNER JOIN gl_transdetail b ON(a.gltid=b.gltid)
                               WHERE a.gttid=5 AND b.credit>0) c ON (c.reff_name=a.kode_spbgb)
                    LEFT JOIN (SELECT mynote AS kode_po, MAX(tgl_faktur) AS tgl_terima_faktur
                               FROM gl_ap_ar 
                               WHERE mytype=2
                               GROUP BY mynote) d ON(a.kode_spbgb=d.kode_po)
                    $addSql1 $addSql 
			ORDER BY a.tgl_spbgb DESC";
					   
			//echo "$sql1";
			$p = new TeraNavbar($base,'row');
            $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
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
			//$rs = $base->dbquery($sql1);
			if ($rs->EOF) 
			$tpl->assign('row',"<tr><td colspan='10'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
		 $first = true;
		$no=1*$this->Q['row']*$base->kcfg['maxnum']*2;
		loadclass('dateparse');
		
		$no=1*$arr['row']*$base->kcfg['maxnum'];
		
			$dp = new dateparse;
			$i = 1;
			$first=true;
		      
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
		/*$fungsi='<a href="?mod=finance_ap&cmd=register_invoice&__submenu=5&no_reg='.$rs->fields['no_reg'].'&norm='.$rs->fields['norm'].'&ifrim_id='.$rs->fields['ifirm_id'].'" "> <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> </a>';
				$fungsi1 = '';*/
              
			  		
					
					$tpl->assignDynamic('row', array(
							'vno'	    	=> ++$no,
							'VTANGGAL' 		=> date('d F Y',strtotime(substr($rs->fields['tgl_spbgb'],0,19))),
							'VNAMA_SUPPP' 	=> date('d F Y',strtotime(substr($rs->fields['tgl_faktur'],0,19))),
							'VNAMA_SUPP' 	=> $rs->fields['nama_supp'],
							'VKODE_PO'		=> $rs->fields['kode_spbgb'],
							'vammountinvoice'	=> $rs->fields['format_money'],
							'vcurrency' 	=> $rs->fields['currency'],
							'VMYSTATUS' 	=> $rs->fields['mystatus'],
							'VGAAID'	 	=> $rs->fields['gaaid'],
							'VGLTID'	 	=> $rs->fields['gltid'],
							//'VFUNGSI'		=> $fungsi,
							'VFUNGSI2'		=> $fungsi1,
							'proses'		=> $proses,
							'belum'			=> $belum,
                            'VNILAI_INVOICE'=> $this->format_money($base,$rs->fields['total_inv']),
                            'VNILAI_INVOICE2'=> $rs->fields['total_inv'],
                            'VNO_INV'       => $rs->fields['nomor_inv'],
                            'VSTATUS'       => ($rs->fields['kode_po']=='')?'':'<img src="images/tick.png">',
                            'VTGL_TUKAR'    => ($rs->fields['tgl_terima_faktur']=='')?'':date('d-m-Y',strtotime($rs->fields['tgl_terima_faktur'].' 00:00:00'))
							
					));
		
					$tpl->parseConcatDynamic('row');
      				$rs->movenext();
		 }
         
    $this->tpl = $tpl;
  	
  
  	
  }/*{{{*/
  //braw ok
  function sub_register_invoice($base)/*{{{*/
  {
    $tpl  = $base->_get_tpl('finance_ap_register_invoice.html');
    
    $tpl->defineDynamicBlock('row');
    
    $hiid = $this->get_var('hiid',0);
    #$base->db->debug =true;
	$mystatus = $this->get_var('mystatus');
	
    $sql  = "SELECT d.gltid,a.*,b.*, a.faktur_pajak AS my_faktur_pajak
            FROM header_invoice a  
            	INNER JOIN gl_ap_ar  b ON(a.hiid=b.id_group AND b.mytype=2)
    		LEFT JOIN spb_gudang_besar c ON (c.kode_spbgb=b.mynote)
		LEFT JOIN gl_trans d ON (d.gttid=5 AND d.reff_name=c.kode_spbgb)
            WHERE hiid={$hiid}";
    $rs   = $base->dbQuery($sql);

    // company
    $sql  = "SELECT nama_supp||'-'||kode_supp, coid FROM mst_supplier WHERE coid>0 ORDER BY nama_supp";
    $rst  = $base->dbQuery($sql);
    
    // currency
    $sql  = "SELECT isocode||'('||fmtcode||')'||'-'|| description,gcid 
             FROM gl_currency order by isocode";
    $rsc  = $base->dbQuery($sql);
    
    $coid = $this->get_var('coid',$rs->fields['coid']);    
    
    $register_type = ($rs->fields['register_type']=='')?'1':$rs->fields['register_type'];
    $tpl->assign(array(
      'VHIID'               => $hiid,
      'mydate'              => $rs->EOF ? date('d-m-Y') : date('d-m-Y',strtotime($rs->fields['gaadate'].' 00:00:00')),
      'faktur_date'         => $rs->EOF ? date('d-m-Y') : date('d-m-Y',strtotime($rs->fields['tgl_faktur'].' 00:00:00')),
      'supplier'            => $rst->getMenu2('coid', $coid, true, false,'class="textbox" id="coid" onchange="clearList();"'),
	  'VCOID'	            => $coid,
      'DSP'                 => $rs->EOF ? 'none' : '',
      'curr'                => $rsc->getMenu2('gcid', $rs->fields['gcid'], true, false),
      'check_kwitansi'      => ($rs->fields['kwitansi'] == 't') ? 'checked' : '',
      'check_faktur_pajak'  => ($rs->fields['my_faktur_pajak'] == 't') ? 'checked' : '',
      'check_po_kontrak'    => ($rs->fields['spk'] == 't') ? 'checked' : '',
      'check_ba'            => ($rs->fields['berita_acara'] == 't') ? 'checked' : '',
      'check_lain'          => ($rs->fields['lain_lain'] == 't') ? 'checked' : '',
      'check_ttb'           => ($rs->fields['ttb'] == 't') ? 'checked' : '',
	  'SID'                 => MYSID,
      'VTOTAL'              => '0',
      'SEL1'                => ($register_type=='1')?'selected="selected"':'',
      'SEL2'                => ($register_type=='2')?'selected="selected"':'',
      'VHIDE1'              => ($register_type=='1')?'':'display:none;',
      'VHIDE2'              => ($register_type=='2')?'':'display:none;',
      'vmanual_invoice'     => $rs->fields['ref_text'],
      'vmanual_tagihan'     => $rs->fields['myamount'],
      'vmanual_gaaid'       => ($rs->fields['register_type']=='2')?$rs->fields['gaaid']:'',
      'vmanual_duedate'     => $rs->EOF ? date('d-m-Y') : date('d-m-Y',strtotime($rs->fields['duedate'])),
      
    ));
    
    if($rs->EOF) $tpl->assign('row','');
    while(!$rs->EOF)
    {
        $tpl->assignDynamic('row',array(
              'nomor_po'    => $rs->fields['mynote'],
              'nilai_inovice'   => $rs->fields['myamount'],
              'nomor_invoice'   => $rs->fields['ref_text'],
              'due_date'        => date('d-m-Y',strtotime($rs->fields['duedate'])),
              'gaaid'           => $rs->fields['gaaid'],
              'status'          => $rs->fields['mystatus'],
              'gltid'		=> $rs->fields['gltid'],
        ));
        
        $tpl->parseConcatDynamic('row');
        
        $rs->movenext();
    }
    $this->tpl = $tpl;
  }/*}}}*/
  //braw ok

  //braw ok
  function sub_print_reg_invoice ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('print_bpi.html');
    
    $tpl->defineDynamicBlock('row');
    
	$this->info_rs($base, $tpl);
    $hiid = $this->get_var('hiid',0);
    $sql = "SELECT h.*, a.*,TO_CHAR(a.mydate,'DD-MM-YYYY') AS tgl, h.faktur_pajak AS my_faktur_pajak
      ,b.isocode||' ('||b.fmtcode||')' AS curr
      ,c.nama_supp||' - '||c.kode_supp AS coname
      ,coalesce(d.other_id||' - ','')|| d.name_real AS nama
      FROM header_invoice h  
      INNER JOIN gl_ap_ar a ON(a.id_group=h.hiid)
      LEFT JOIN gl_currency b ON (a.gcid=b.gcid)
      LEFT JOIN mst_supplier c ON a.coid=c.coid
      LEFT JOIN person d ON (a.create_id=d.pid)
      WHERE h.hiid=$hiid";
      
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      die("ERROR: DATA TIDAK DITEMUKAN.");
    }
    
    $other_ref_text = unserialize($rs->fields['other_ref_text']);
    $tpl->Assign(array(
      'TGL'  => $rs->fields['tgl'],
      'SPLY' => $rs->fields['coname'],
      'BY'   => $rs->fields['nama'],
      'NO'   => $rs->fields['ref_text'],
      'VAL'   => $this->format_money($base,$rs->fields['myamount']),
      'no_po' => $rs->fields['mynote'],
      'SID'  => MYSID,
      'curr'  => $rs->fields['curr'],
      'vkwitansi' => ($rs->fields['kwitansi'] == 't') ? 'Ya' : 'Tidak',
      'vfaktur_pajak' => ($rs->fields['my_faktur_pajak'] == 't') ? 'Ya' : 'Tidak',
      'vpo_kontrak' => ($rs->fields['spk'] == 't') ? 'Ya' : 'Tidak',
      'vba' => ($rs->fields['berita_acara'] == 't') ? 'Ya' : 'Tidak',
      'vlain' => ($rs->fields['lain_lain'] == 't') ? 'Ya' : 'Tidak',
      'vttb'    => ($rs->fields['ttb'] == 't') ? 'Ya' : 'Tidak',
    ));
    
    $no = 1;
    $total = 0;
    while(!$rs->EOF)
    {
        $tpl->assignDynamic('row',array(
              'VNO'         => $no++,
              'VPO'         => $rs->fields['mynote'],
              'VINV'        => $rs->fields['ref_text'],
              'VAMOUNT'     => $this->format_money($base,$rs->fields['myamount'],false,2),
              'VDUEDATE'    => date('d-m-Y',strtotime($rs->fields['duedate']))
        ));
	    $total += $rs->fields['myamount'];
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }
    
    $tpl->assign('VTOTAL',$this->format_money($base,$total, false, 2));
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  //braw ok
  function sub_act_register_invoice($base)/*{{{*/
  {
    $gaaid= $this->get_var('gaaid', 0);
    $time = time();
    $other_ref_text = $this->get_var('other_ref_text', array());
	if ($act=='del'){
	//die ('testt');
		$sqll =  "SELECT * FROM gl_ap_ar where gaaid=".$gaaid;
		$rss = $base->dbquery($sqll);
			if (($rss->fields['mystatus']!=1) && ($rss->fields['mytype']!=2)){
				$this->redirect('?mod=finance_ap&__submenu=5&cmd=register_invoice&gaaid='.$this->get_var('gaaid').'&'.MYSID,('GAGAL : Invoice sudah di prosses'));
				return;
			}else if (($rss->fields['mystatus']==1) && ($rss->fields['mytype']==2)){ 
			//die ('debug');
				$sqldel = $base->dbQuery("delete from gl_ap_ar where gaaid=".$gaaid );
			}else {
				$this->redirect('?mod=finance_ap&__submenu=5&cmd=register_invoice&gaaid='.$this->get_var('gaaid').'&'.MYSID,('GAGAL : Invoice sudah di prosses'));
				return;
			}
			$this->redirect('?mod=finance_ap&__submenu=5&cmd=list_register_invoice&'.MYSID, ($sqldel ? 'Data berhasil dihapus':$base->db->errormsg()));
	} else {
    if ($gaaid == 0)
    {
      //cek udah ada blom ...
      $sql = "SELECT gaaid FROM gl_ap_ar a 
        WHERE a.coid=".$this->get_var('coid')." AND ref_text='".$this->get_var('ref_text')."' AND mytype=2";
      $rs = $base->dbquery($sql);
      if (!$rs->EOF)
      {
        $this->redirect('?mod=finance_ap&__submenu=5&cmd=register_invoice&'.MYSID, ('GAGAL: Sudah ada nomor invoice yg sama untuk supplier tersebut'));
        return;
      }
    }

    $sql  = "SELECT * FROM gl_ap_ar WHERE gaaid={$gaaid}";
    $rs   = $base->dbQuery($sql);
	
    $data = array(
      'mydate'  => (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", 
                      $this->get_var('mydate',date('d-m-Y')), $regs) ? 
                    "{$regs[3]}-{$regs[2]}-{$regs[1]}" : 
                    date('Y-m-d')),
      'tgl_faktur'  => (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", 
                      $this->get_var('tgl_faktur',date('d-m-Y')), $regs) ? 
                    "{$regs[3]}-{$regs[2]}-{$regs[1]}" : 
                    date('Y-m-d')),             
      'coid'    => $this->get_var('coid'),
      'ref_text'=> trim($this->get_var('ref_text')),      
      
      'myamount'=> $this->get_var('myamount'),
      'gcid'    => $this->get_var('gcid'),
      
      'mytype'  => 2,
      'mystatus'=> 1,

      'create_time' => $rs->EOF ? $time : '',
      'create_id'   => $rs->EOF ? $_SESSION['userdata']->pid : '',
      'modify_time' => $time,
      'modify_id'   => $_SESSION['userdata']->pid,
      'mynote'      => $this->get_var('no_po'),
      'other_ref_text'  => serialize($other_ref_text),
    );

    $sql  = $rs->EOF ? $base->db->getInsertSQL($rs, $data) : $base->db->getUpdateSQL($rs, $data);

    $ok   = $sql=='' ? true : $base->dbQuery($sql);
    if ($ok && $gaaid == '')
    {
      $gaaid = $base->dbGetOne("SELECT CURRVAL('gl_ap_ar_gaaid_seq')");
    }

    //$this->redirect('?mod=finance_ap&__submenu=5&cmd=register_invoice&gaaid='.$gaaid.'&'.MYSID, ($ok ? 'Data berhasil disimpan':$base->db->errormsg()));
    //$this->redirect('?mod=finance_ap&__submenu=5&cmd=list_register_invoice&'.MYSID, ($ok ? 'Data berhasil disimpan':$base->db->errormsg()));
	$this->redirect('?mod=finance_ap&__submenu=5&cmd=register_invoice&gaaid='.$gaaid.'&coid='.$this->get_var('coid').'&'.MYSID, ($ok ? 'Data berhasil disimpan':$base->db->errormsg()));	
	}
  }/*}}}*/
  
  function sub_act_register_invoice_rev($base)/*{{{*/
  {
    $gaaid          = $this->get_var('gaaid');
    $hiid           = $this->get_var('hiid',0);
    $mydate         = $this->get_var('mydate');
    $tgl_faktur     = $this->get_var('tgl_faktur');
    $coid           = $this->get_var('coid');
    $gcid           = $this->get_var('gcid',1);
    $kwitansi       = $this->get_var('kwitansi','f');
    $faktur_pajak   = $this->get_var('faktur_pajak','f');
    $spk            = $this->get_var('spk','f');
    $berita_acara   = $this->get_var('ba','f');
    $lain_lain      = $this->get_var('lain','f');
    $ttb            = $this->get_var('ttb','f');
    $pid            = $_SESSION['userdata']->pid;
    $register_type  = $this->get_var('register_type');
    $manual_invoice = $this->get_var('manual_invoice');
    $manual_tagihan = $this->get_var('manual_tagihan');
    $manual_gaaid   = $this->get_var('manual_gaaid','-1');
    $manual_duedate = $this->get_var('manual_duedate',date('d-m-Y'));
    
    $nomor_invoice  = $this->get_var('nomor_invoice');
    $nilai_invoice  = $this->get_var('nilai_invoice');
    $due_date       = $this->get_var('due_date');
    $no_po          = $this->get_var('no_po');
    
    if($gaaid!='') $list_gaaid = implode(',',$gaaid);
    #$base->db->debug = true;
    
    $base->db->beginTrans();
    
    if($hiid=='0')
    {
        $ok = $base->dbQuery("INSERT INTO header_invoice (tgl_register,tgl_terima_faktur,coid,kwitansi, faktur_pajak, spk,berita_acara, lain_lain, ttb, gcid, register_type, create_id, modify_id, create_time, modify_time) 
                              VALUES('".date('Y-m-d',strtotime($mydate.' 00:00:00'))."','".date('Y-m-d',strtotime($tgl_faktur.' 00:00:00'))."',$coid,'$kwitansi','$faktur_pajak','$spk','$berita_acara','$lain_lain', '$ttb', $gcid,'$register_type',$pid,$pid,'now()','now()')");
        
        $hiid = $base->dbGetOne("SELECT currval('header_invoice_hiid_seq')");
    }
    else
    {
        $ok = $base->dbQuery("UPDATE header_invoice SET tgl_register='".date('Y-m-d',strtotime($mydate.' 00:00:00'))."', 
                                                        tgl_terima_faktur='".date('Y-m-d',strtotime($tgl_faktur.' 00:00:00'))."', 
                                                        coid=$coid,
                                                        kwitansi='$kwitansi',
                                                        faktur_pajak='$faktur_pajak',
                                                        spk='$spk',
                                                        berita_acara='$berita_acara',
                                                        lain_lain='$lain_lain',
                                                        ttb='$ttb',
                                                        gcid=$gcid,
                                                        register_type='$register_type',
                                                        modify_id=$pid,
                                                        modify_time='now()'
                             WHERE hiid=$hiid");
                             
        if($ok) $ok = $base->dbQuery("DELETE FROM gl_ap_ar WHERE id_group=$hiid AND gaaid NOT IN($list_gaaid)");
    }
    
    if($register_type=='1')
    {
        foreach($gaaid AS $key => $value)
        {
			$nilai_invoice[$key] = str_replace(",","",$nilai_invoice[$key]);

            if(!$ok) break;
            
            $mydue_date = ($due_date[$key]!='')?date('Y-m-d',strtotime($due_date[$key].' 00:00:00')):'now()';
            
            if($value=='-1')
            {
                $ok = $base->dbQuery("INSERT INTO gl_ap_ar(mydate,tgl_faktur,coid,ref_text,myamount,gcid,mytype,mystatus,create_time,create_id,modify_time,modify_id,mynote, duedate, id_group)
                       VALUES('".date('Y-m-d',strtotime($mydate.' 00:00:00'))."','".date('Y-m-d',strtotime($tgl_faktur.' 00:00:00'))."',$coid,'".$nomor_invoice[$key]."',".$nilai_invoice[$key].",$gcid,2,1,'now()',$pid,'now()',$pid,'".$no_po[$key]."','$mydue_date',$hiid)");
            }
            else
            {
                $ok = $base->dbQuery("UPDATE gl_ap_ar SET mydate='".date('Y-m-d',strtotime($mydate.' 00:00:00'))."',
                                           tgl_faktur='".date('Y-m-d',strtotime($tgl_faktur.' 00:00:00'))."',
                                           coid=$coid,
                                           ref_text='".trim($nomor_invoice[$key])."',
                                           myamount=".$nilai_invoice[$key].",
                                           gcid=".$gcid.",
                                           modify_time='now()',
                                           modify_id=".$pid.",
                                           mynote='".$no_po[$key]."',
                                           duedate='$mydue_date'
                      WHERE gaaid=".$value);
            }
        }
    }
    else
    {
        if($manual_gaaid=='-1')
        {
            $ok = $base->dbQuery("INSERT INTO gl_ap_ar(mydate,tgl_faktur,coid,ref_text,myamount,gcid,mytype,mystatus,create_time,create_id,modify_time,modify_id,mynote, duedate, id_group)
                       VALUES('".date('Y-m-d',strtotime($mydate.' 00:00:00'))."','".date('Y-m-d',strtotime($tgl_faktur.' 00:00:00'))."',$coid,'".trim($manual_invoice)."',".$manual_tagihan.",$gcid,2,1,'now()',$pid,'now()',$pid,'','".$manual_duedate."',$hiid)");
        }
        
        else
        {
            $ok = $base->dbQuery("UPDATE gl_ap_ar SET mydate='".date('Y-m-d',strtotime($mydate.' 00:00:00'))."',
                                           tgl_faktur='".date('Y-m-d',strtotime($tgl_faktur.' 00:00:00'))."',
                                           coid=$coid,
                                           ref_text='".trim($manual_invoice)."',
                                           myamount=".$manual_tagihan.",
                                           gcid=".$gcid.",
                                           modify_time='now()',
                                           modify_id=".$pid.",
                                           duedate='".$manual_duedate."'
                      WHERE gaaid=".$manual_gaaid);
        }
    }
    
    if($base->db->debug)
    {
        $base->db->rollbackTrans();
        
        die("DEBUG CX");
    }
    
    if($ok)
    {
        $base->db->commitTrans();
        
        echo "<script>alert('Data Berhasil Disimpan !');
                    window.open('?mod=finance_ap_noheader&cmd=print_reg_invoice&hiid=$hiid','print_register_invoice','width=900, height=600, scrollbars=1');
                    window.location.replace('?mod=finance_ap&cmd=register_invoice&coid=$coid&hiid=$hiid');
              </script>";
        
    }
    else
    {
        echo "<script>alert('Data GAGAL Disimpan !');
                    window.location.replace('?mod=finance_ap&cmd=register_invoice&coid=$coid&hiid=$hiid');
              </script>";
    }
    
    
  }/*}}}*/
  
  //braw ok
  //rino jadi pake html
  function sub_list_register_invoice($base)/*{{{*/
  {
        #$base->db->debug = true;
		$tpl    = $base->_get_tpl('finance_ap.html');
		
		$tgl1 	      = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2	      = $this->get_var('tgl2', date('d-m-Y'));
		$suplieur     = $this->get_var('suplieur');
		$reff         = $this->get_var('reff');
		$no_invoice   = $this->get_var('no_invoice');
		$per          = $this->get_var('per');
		
		$c = $this->get_var('c');
		$addsupplier = $this->get_var('addsupplier');
		$dp = new dateparse;
		$tpl->defineDynamicBlock(array('row'));
		
		$tpl->assign(array(
					'LEGEND'				=>  '<img src="images/warn.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
					                             <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Processed&nbsp;&nbsp;',
					'VPERSH'				=> $base->getLang("Status Invoice"),
					'Tanggal2'				=> $base->getLang("Tanpa Tanggal"),
					'SUPLIER'				=> $base->getLang("Supplier"),
					'NOINVOICE'				=> $base->getLang("No Invoice"),
					'TITLE'     	        => $base->getLang("Supplier's Invoice"),
					'tgl1'      	        => $tgl1,
					'reff'      	        => $reff,
					'tgl2'      	        => $tgl2,
					'suplieur'		        => $suplieur,
					'no_invoice'	        => $no_invoice,
					'per'			        => $per,
					
				));
				if(!empty($this->P))  
					$arr=$this->P;
			else if(!empty($this->Q)) 
					$arr=$this->Q;
			
			$addSql = "";
			if ($no_invoice!='')
			$addSql .= " and lower(b.ref_text) like '%".strtolower($no_invoice)."%'";
			if ($suplieur!=''){ 
			$addSql .= $suplieur ? " and lower(c.nama_supp) like '%".strtolower($suplieur)."%'" : "";
			}
			if ($per!='') $addSql .= " AND b.mystatus=$per";
			
            $sql1 = "SELECT a.hiid, a.tgl_register AS gaadate, a.tgl_terima_faktur AS tgl_faktur, 
                            b.ref_text, c.nama_supp AS coname, format_money(b.myamount), a.coid,
                            gc.isocode||'('||gc.fmtcode||')'||'-'|| gc.description as currency, b.mystatus
                    FROM header_invoice a
                    INNER JOIN gl_ap_ar b ON(a.hiid=b.id_group)
                    INNER JOIN mst_supplier c ON(a.coid=c.coid)
                    LEFT JOIN gl_currency gc ON(gc.gcid=a.gcid)
                    WHERE DATE(b.mydate) >= DATE('".$tgl1."') AND DATE(b.mydate) <= DATE('".$tgl2."') AND b.ar_ap_type ISNULL AND b.mytype=2
                          {$addSql}
                    ORDER BY a.hiid DESC";
                        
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
        $tpl->assign('row',"<tr><td colspan='10'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
		 $first = true;
		$no=1*$this->Q['row']*$base->kcfg['maxnum']*2;
		loadclass('dateparse');
		
		$no=1*$arr['row']*$base->kcfg['maxnum'];
		
			$dp = new dateparse;
			$i = 1;
			$first=true;
									
			$no=1*$arr['row']*$base->kcfg['maxnum'];
            
            $hiid = '';
			while(!$rs->EOF)
    		{	
		  		$print ='';
				if($hiid!=$rs->fields['hiid']) $print ='<img src="images/print16x16_green.png" style="cursor:pointer;" onclick="window.open();">'; 
				$tpl->assignDynamic('row', array(
						'vno'	    	=> ++$no,
						'vtglreg' 		=> ($hiid!=$rs->fields['hiid'])?date('d F Y',strtotime(substr($rs->fields['gaadate'],0,19))):'',
						'vtglfaktur' 	=> ($hiid!=$rs->fields['hiid'])?date('d F Y',strtotime(substr($rs->fields['tgl_faktur'],0,19))):'',
						'vnoinvoice' 	=> $rs->fields['ref_text'],
						'vsupplier'		=> ($hiid!=$rs->fields['hiid'])?$rs->fields['coname']:'',
						'vcoid'		    => $rs->fields['coid'],
						'vammountinvoice'=> $rs->fields['format_money'],
						'vcurrency' 	=> ($hiid!=$rs->fields['hiid'])?$rs->fields['currency']:'',
						'VMYSTATUS' 	=> $rs->fields['mystatus'],
						'VGAAID'	 	=> $rs->fields['gaaid'],
						//'VFUNGSI'		=> $fungsi,
						'VFUNGSI2'		=> $fungsi1,
						'proses'		=> $proses,
						'belum'			=> $belum,
                        'VPRINT'        => $print,
                        'VHIID'         => $rs->fields['hiid'],
                        'VSTATUS'       => ($rs->fields['mystatus']=='1')?'warn.gif':'mark4.gif',
						
				));
				
                $hiid = $rs->fields['hiid'];
				$tpl->parseConcatDynamic('row');
  				$rs->movenext();
		 }
    $this->tpl = $tpl;

  }/*}}}*/
  
  function sub_list_register_invoice_OLD4maret2013($base)/*{{{*/
  {
    //$base->db->debug = true;
		$tpl    = $base->_get_tpl('finance_ap.html');
		
		$tgl1 	      = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2	      = $this->get_var('tgl2', date('d-m-Y'));
		$suplieur     = $this->get_var('suplieur');
		$reff         = $this->get_var('reff');
		$no_invoice   = $this->get_var('no_invoice');
		$per          = $this->get_var('per');
		
		$c = $this->get_var('c');
		$addsupplier = $this->get_var('addsupplier');
		$dp = new dateparse;
		$tpl->defineDynamicBlock(array('row'));
		
		$tpl->assign(array(
					'tgl_awal'				=> $base->getLang("Periode"),
					'tgl_akhir'				=> $base->getLang("Tgl. Akhir"),
					'jenis_transaksi'		=> $base->getLang("Jenis Transaksi"),
					'CPERSH'				=> $pabrik,
					'LEGEND'				=>  '<img src="images/warn.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
					                            <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Processed&nbsp;&nbsp;',
					'VPERSH'				=> $base->getLang("Status Invoice"),
					'Tanggal2'				=> $base->getLang("Tanpa Tanggal"),
					'SUPLIER'				=> $base->getLang("Supplier"),
					'NOINVOICE'				=> $base->getLang("No Invoice"),
					'tanpa_dijamin'			=> $base->getLang("Tanpa Dijamin"),
					'Print'					=> $base->getLang("Print Dengan."),
					'tanggall'				=> $base->getLang("Tanggal"),
					'tanpa_tanggal'			=> $base->getLang("Tanpa Tanggal"),
					'transaksi_cash'		=> $base->getLang("Transaksi Cash"),
					'transaksi_paket_rawat'	=> $base->getLang("Transaksi Paket Rawat"),
					'jenis_resep'			=> $base->getLang("Jenis Resep"),
					'Resep Operasi'			=> $base->getLang("Resep Obat Operasi"),
					'Resep Perawatan'		=> $base->getLang("Resep Perawatan"),
					'Resep Bayi'			=> $base->getLang("Resep Bayi"),
					'Transaksi Cash'		=> $base->getLang("Transaksi Cash"),
					'Nama Pasien'			=> $base->getLang("Nama Pasien"),
					'Transaksi Paket Rawat'	=> $base->getLang("Transaksi Paket Rawat"),
					'TITLE'     	        => $base->getLang("Supplier's Invoice"),
					'tgl1'      	        => $tgl1,
					'reff'      	        => $reff,
					'tgl2'      	        => $tgl2,
					'suplieur'		        => $suplieur,
					'no_invoice'	        => $no_invoice,
					'per'			        => $per,
					
				));
				if(!empty($this->P))  
					$arr=$this->P;
			else if(!empty($this->Q)) 
					$arr=$this->Q;
			
			$addSql = "";
			if ($no_invoice!='')
			$addSql .= $no_invoice ? " and lower(gaa.ref_text) like '%".strtolower($no_invoice)."%'" : "";
			if ($suplieur!=''){ 
			$addSql .= $suplieur ? " and lower(co.nama_supp) like '%".strtolower($suplieur)."%'" : "";
			}
			if ($per==1)	{
			
			$addSql1 .= '';
			} else if ($per==2){
			
			$addSql1 .= 'and gaa.mystatus=4';
			}else if ($per==3){
			$addSql1 .= 'and gaa.mystatus=1';
			}
			$sql1 = "SELECT co.coid,gaa.gaaid,gaa.mytype,gaa.mystatus,DATE(gaa.mydate) as gaadate, tgl_faktur, gaa.ref_text, 
					co.nama_supp||' --'||co.kode_supp AS coname,format_money(myamount),
					 gc.isocode||'('||gc.fmtcode||')'||'-'|| gc.description as currency,get_list_status('reg_invoice',gaa.mystatus,
					 '?mod=finance_ap&cmd=register_invoice&__submenu=5&mystatus='||gaa.mystatus||'&gaaid='||gaa.gaaid||'&TMV3X1=f6152bc4c727f28096bbdc3ee0eecadb')
					 as mystat FROM gl_ap_ar gaa left join mst_supplier co on gaa.coid=co.coid left join gl_currency gc on gc.gcid=gaa.gcid  WHERE 
					 date (gaa.mydate) >= '".$tgl1."' and date (gaa.mydate) <= '".$tgl2."' AND gaa.ar_ap_type is null AND co.coid is not null  AND  gaa.mytype <>1  $addSql $addSql1 ORDER BY  gaa.duedate DESC ";
					   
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
        $tpl->assign('row',"<tr><td colspan='10'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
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
		/*$fungsi='<a href="?mod=finance_ap&cmd=register_invoice&__submenu=5&no_reg='.$rs->fields['no_reg'].'&norm='.$rs->fields['norm'].'&ifrim_id='.$rs->fields['ifirm_id'].'" "> <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> </a>';
				$fungsi1 = '';*/
              
			  		
					
					$tpl->assignDynamic('row', array(
							'vno'	    	=> ++$no,
							'vtglreg' 		=> date('d F Y',strtotime(substr($rs->fields['gaadate'],0,19))),
							'vtglfaktur' 	=> date('d F Y',strtotime(substr($rs->fields['tgl_faktur'],0,19))),
							'vnoinvoice' 	=> $rs->fields['ref_text'],
							'vsupplier'		=> $rs->fields['coname'],
							'vcoid'		=> $rs->fields['coid'],
							'vammountinvoice'	=> $rs->fields['format_money'],
							'vcurrency' 	=> $rs->fields['currency'],
							'VMYSTATUS' 	=> $rs->fields['mystatus'],
							'VGAAID'	 	=> $rs->fields['gaaid'],
							//'VFUNGSI'		=> $fungsi,
							'VFUNGSI2'		=> $fungsi1,
							'proses'		=> $proses,
							'belum'			=> $belum,
							
					));
					
					$tpl->parseConcatDynamic('row');
      				$rs->movenext();
		 }
    $this->tpl = $tpl;

  }/*}}}*/
  
  //braw ok
  function sub_list_register_invoice_lama($base)/*{{{*/
  {
    //$base->db->debug = true;
    loadclass('modules.autogen');
    loadclass('list_pager');
    loadClass('complex_page');
    $tpl = $base->_get_tpl('one_var.html');
     $tpl->Assign('ONE','<form id=x name=x>
                            <input type=button class=buttons onClick="location.replace(\'?mod=finance_ap&cmd=register_invoice&r'.MYSID.'\')" value="Add Supplier\'s Invoice">
                            </form>
                        ');
      $tpl->parseConcat();
   //$tpl->Assign('ONE',"<table><tr><td><form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=finance_ap&cmd=register_invoice&".MYSID."')\" value=\"Add Supplier's Invoice\"></form></td></tr></table>");
    //$tpl->Assign('ONE',"");
    //$tpl->parseConcat();
    
    $urladd = "?mod=finance_ap&cmd=register_invoice&__submenu=5";
    $key = strtolower($this->get_var('key'));
    $sql = "
      SELECT DATE(gaa.mydate) as gaadate, tgl_faktur,
        gaa.ref_text, co.nama_supp||' --'||co.kode_supp AS coname,format_money(myamount),gc.isocode||'('||gc.fmtcode||')'||'-'|| gc.description,
        get_list_status('reg_invoice',gaa.mystatus,'{$urladd}&mystatus='||gaa.mystatus||'&gaaid='||gaa.gaaid||'&".MYSID."') as mystat

        FROM gl_ap_ar gaa
        left join mst_supplier co on gaa.coid=co.coid 
        left join gl_currency gc on gc.gcid=gaa.gcid
        WHERE gaa.mytype=2 {OWHERE}
        ORDER BY gaa.duedate DESC";
    $page = new complex_page();
    $page->complex_list['title'] = '<div class="tableTitle" style="margin:0;">List Supplier\'s Invoice</div>';
    $page->complex_list['msg'] = $this->msg;
    $page->complex_list['sql'] = $sql;
    $page->complex_list['gridHeader'] = array('Tgl Register','Tgl Faktur','No. Invoice', 'Supplier','Invoice Amount','Currency','Status');
    //$page->complex_list['row_pkey'] = array('tid_po');
    $page->complex_list['pager_attributes']['row_cmds'] = array(
    );
    $page->complex_list['pager_attributes']['orderby']['gaadate']='y';
    $page->complex_list['pager_attributes']['orderby']['tgl_faktur']='y';
    $page->complex_list['pager_attributes']['orderby']['coname']='y';
    $page->complex_list['pager_attributes']['orderby']['mystat']='y';

    
    $page->complex_list['search_fields']['gaa.ref_text'] = 'Nomor Invoice';
    $page->complex_list['search_fields']['co.nama_supp'] = 'SUPPLIER';
    $page->complex_list['search_fields']['DATE(gaa.mydate)'] = 'Tgl. Register (d-m-yyyy:d-m-yyyy)';
    $page->complex_list['search_date_range']['DATE(gaa.mydate)'] = 'y';
    
    $page->complex_list['filter_fields'] = array(
      'mystatus@eq@1' => 'Not Processed',
      'mystatus@eq@4' => 'Processed',
      'mystatus@neq@-1' => 'ALL',
    );

    $tpl2 =& $page->gen_complex_list($base,$base->db);

    //$tpl->assign('ONE','<div id="tableIn">');
    //$tpl->parseConcat();
    $tpl->assign('ONE',$tpl2,'template');
    $tpl->parseConcat();
    //$tpl->assign('ONE','</div>');
    //$tpl->parseConcat();

    $tpl->Assign('ONE','<table border="0" cellpadding="0" cellspacing="0" width="100%">
                        <tr>
                          <td align="left" valign="middle" style="border: none;" >
                            <div style="padding: 5px; border: 1px solid #ccc;">Legend :
                            <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
                            <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Processed&nbsp;&nbsp;
                          </td>
                          <td align="right" valign="middle" style="border: none;" >
                            <input type=button class=buttons onClick="location.replace(\'?mod=finance_ap&cmd=register_invoice&r'.MYSID.'\')" value="Add Supplier\'s Invoice">
                            </td> 
                          </tr>
                        </table>');
      $tpl->parseConcat();
    $this->tpl = $tpl;

  }/*}}}*/
  function sub_list_register_invoice_olllllld($base)/*{{{*/
  {
    //$base->db->debug = true;
    loadclass('modules.autogen');
    loadclass('list_pager');
    loadClass('complex_page');
    $tpl = $base->_get_tpl('one_var.html');
     $tpl->Assign('ONE','<form id=x name=x>
                            <input type=button class=buttons onClick="location.replace(\'?mod=finance_ap&cmd=register_invoice&r'.MYSID.'\')" value="Add Supplier\'s Invoice">
                            </form>
                        ');
      $tpl->parseConcat();
   //$tpl->Assign('ONE',"<table><tr><td><form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=finance_ap&cmd=register_invoice&".MYSID."')\" value=\"Add Supplier's Invoice\"></form></td></tr></table>");
    //$tpl->Assign('ONE',"");
    //$tpl->parseConcat();
    
    $urladd = "?mod=finance_ap&cmd=register_invoice&__submenu=5";
    $key = strtolower($this->get_var('key'));
    $sql = "
      SELECT DATE(gaa.mydate) as gaadate, tgl_faktur,
        gaa.ref_text, co.nama_supp||' --'||co.kode_supp AS coname,format_money(myamount),gc.isocode||'('||gc.fmtcode||')'||'-'|| gc.description,
        get_list_status('reg_invoice',gaa.mystatus,'{$urladd}&mystatus='||gaa.mystatus||'&gaaid='||gaa.gaaid||'&".MYSID."') as mystat

        FROM gl_ap_ar gaa
        left join mst_supplier co on gaa.coid=co.coid 
        left join gl_currency gc on gc.gcid=gaa.gcid
        WHERE gaa.mytype=2 {OWHERE}
        ORDER BY gaa.duedate DESC";
    $page = new complex_page();
    $page->complex_list['title'] = '<div class="tableTitle" style="margin:0;">List Supplier\'s Invoice</div>';
    $page->complex_list['msg'] = $this->msg;
    $page->complex_list['sql'] = $sql;
    $page->complex_list['gridHeader'] = array('Tgl Register','Tgl Faktur','No. Invoice', 'Supplier','Invoice Amount','Currency','Status');
    //$page->complex_list['row_pkey'] = array('tid_po');
    $page->complex_list['pager_attributes']['row_cmds'] = array(
    );
    $page->complex_list['pager_attributes']['orderby']['gaadate']='y';
    $page->complex_list['pager_attributes']['orderby']['tgl_faktur']='y';
    $page->complex_list['pager_attributes']['orderby']['coname']='y';
    $page->complex_list['pager_attributes']['orderby']['mystat']='y';

    
    $page->complex_list['search_fields']['gaa.ref_text'] = 'Nomor Invoice';
    $page->complex_list['search_fields']['co.nama_supp'] = 'SUPPLIER';
    
    $page->complex_list['filter_fields'] = array(
      'mystatus@eq@1' => 'Not Processed',
      'mystatus@eq@4' => 'Processed',
      'mystatus@neq@-1' => 'ALL',
    );

    $tpl2 =& $page->gen_complex_list($base,$base->db);

    //$tpl->assign('ONE','<div id="tableIn">');
    //$tpl->parseConcat();
    $tpl->assign('ONE',$tpl2,'template');
    $tpl->parseConcat();
    //$tpl->assign('ONE','</div>');
    //$tpl->parseConcat();

    $tpl->Assign('ONE','<table border="0" cellpadding="0" cellspacing="0" width="100%">
                        <tr>
                          <td align="left" valign="middle" style="border: none;" >
                            <div style="padding: 5px; border: 1px solid #ccc;">Legend :
                            <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
                            <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Processed&nbsp;&nbsp;
                          </td>
                          <td align="right" valign="middle" style="border: none;" >
                            <input type=button class=buttons onClick="location.replace(\'?mod=finance_ap&cmd=register_invoice&r'.MYSID.'\')" value="Add Supplier\'s Invoice">
                            </td> 
                          </tr>
                        </table>');
      $tpl->parseConcat();
    $this->tpl = $tpl;

  }/*}}}*/
  //braw ok
 


  function sub_settlement_report_orig ($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('ap_settlement_report.html');

    $org_sdate = $this->get_var('sdate',date('d-m-Y'));
    $org_edate = $this->get_var('edate',date('d-m-Y'));
    $show_all = $this->get_var('show_all','');
    
    loadclass('dateparse');  
    
    $dp = new dateparse;

    $sdate = $dp->iddate2isodate($org_sdate);
    $edate = $dp->iddate2isodate($org_edate);

		//coaid_ap
		$coaid_ap = $this->get_var('coaid_ap');
		$sql = "SELECT 'NULL' AS coacodename, -1 AS coaid_ap
							UNION ALL
						SELECT DISTINCT (b.coacode||' '||b.coaname) AS coacodename,a.coaid_ap
						FROM   mst_supplier a, gl_coa b
						WHERE  a.coaid_ap=b.coaid";
		$rs   = $base->dbQuery($sql);
		
    //company
    $coid = $this->get_var('coid', 0);
    $coid_org = $coid;
    
		$sql	= "	SELECT UPPER(nama_supp||' - '||kode_supp),coid FROM mst_supplier 
							WHERE 	coid>0 ";
		$sql .= ($coaid_ap>0)?" AND coaid_ap='".$coaid_ap."'":"";
		$sql .= "ORDER BY UPPER(nama_supp)";
    $rs2   = $base->dbQuery($sql);
    $search_company = 'ALL';
    
    if ($coid <> 0)
    {
      $search_company = $base->dbGetOne("SELECT UPPER(nama_supp||' - '||kode_supp) FROM mst_supplier WHERE   coid=$coid");
    }

		
    $tplr =&$tpl->defineDynamicBlock('row');
    $tpla =&$tplr->defineDynamicBlock('anak');

    //isi parameter, kosong bila excell
    if ($this->get_var('xls') == '')
    {
      $tpl_param = $base->_get_tpl('ap_ar_settlement_rep_param.html');
      $tpl_param->assign(array(
        'MOD' => 'finance_ap',
        'sdate' => $org_sdate,
        'edate' => $org_edate,
        'CMD' => 'settlement_report',
        'coaid_ap' => $rs->getMenu2('coaid_ap', $coaid_ap, true, false,0,'onChange="just_reload();"'),
        'coid' => $rs2->getMenu2('coid', $coid, true, false),
        'SHOW_ALL'  => $show_all,
      ));

      
      $tpl->assign('PARAM',$tpl_param,'template');
    }
    else //xls
    {
      $this->no_format_money = true;
      $tpl->assign('PARAM','');   
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.'filename=ap_settlement_report_'.$sdate.'-'.$edate.'.xls');
    }


    //bila kosong semua, berhenti aja
    if (intval($coaid_ap) == 0 && intval($coid) == 0)
    {
      $this->tpl = $tpl_param;
      return;
    }
    
    $addsql = " AND DATE(aa.trans_date) BETWEEN '{$sdate}' AND '{$edate}'";
		//$addsql_beginning = " AND DATE(gaa.create_time)<'{$sdate}'";
		$addsql_beginning = " AND DATE(aa.trans_date)<'{$sdate}'";
		$addsql_ending = " AND DATE(aa.trans_date)<='{$edate}'";
    
    $addsql .= $coid==0 ? "" : " AND a.coid={$coid}";
    $addsql_beginning .= $coid==0 ? "" : " AND a.coid={$coid}";
    $addsql_ending .= $coid==0 ? "" : " AND a.coid={$coid}";
    $addsql_pay = $coid==0 ? "" : " AND d.coid={$coid}";
		
		if($coaid_ap!='')
    {
			$addsql .=($coaid_ap=='-1')?" AND a.coaid IS NULL":" AND a.coaid=".$coaid_ap;
			$addsql_beginning .=($coaid_ap=='-1')?" AND a.coaid IS NULL":" AND a.coaid=".$coaid_ap;
			$addsql_ending .=($coaid_ap=='-1')?" AND a.coaid IS NULL":" AND a.coaid=".$coaid_ap;
			$addsql_pay .=($coaid_ap=='-1')?" AND a.coaid IS NULL":" AND a.coaid=".$coaid_ap;
    }
		
    if ($show_all=='')
    {
      $addsql .= "";
    }
    else
    {
      //$addsql .= " AND round(SUM(a.credit-a.debet)) <> 0";
      $addhaving .= " AND round(SUM(a.credit-a.debet)) <> 0";
    }

    //sekaligus cari semua

    //cari beginning balance
    $sql = "SELECT coalesce(a.coid,0) as coaid,SUM(a.credit-a.debet) AS myamount 
      FROM gl_trans aa,gl_transdetail a LEFT JOIN mst_supplier c ON (a.coid=c.coid AND c.coaid_ap=a.coaid)
          WHERE aa.is_posted='t' AND aa.gltid=a.gltid
          AND DATE(aa.trans_date) < DATE('{$sdate}')
              {$addsql_beginning}
          GROUP BY coalesce(a.coid,0)
    ";

    //masukin ke array
    $rs = $base->dbquery($sql);
    $arr_begin = array();
    $beginning_balance = 0;
    while (!$rs->EOF)
    {
      $arr_begin[$rs->fields['coid']] = $rs->fields['myamount'];
      $beginning_balance += $rs->fields['myamount'];
      $rs->moveNext();
    }

		
		$begin_manual_ap_journal='';
		
		//echo 'coaid' . $coaid_ap;
		
    /** ngga ada manual jurnal ...
		//jika coaid_ap ada dan company tidak didefinisikan hitung begining jurnal manualnya
    if ($coaid_ap!='' && $coaid_ap!='-1' && $coid_org==0 )
    {
	     // jurnal manual ap
	    $sql  = "  SELECT SUM(a.debet-a.credit) AS myamount
	      					FROM gl_transdetail a, gl_trans b  
								 WHERE 	a.gltid = b.gltid 
								     AND b.gttid=1
								     AND a.coaid=$coaid_ap
								     AND DATE(b.trans_date) < '$sdate' ";
								     
			//echo $sql;					     
								
			$begin_manual_ap_journal = $base->dbGetOne($sql);
			
			if ($begin_manual_ap_journal != '') $beginning_balance += $begin_manual_ap_journal;
    }
    */
		
		
		//print ALL TOTAL
    $tpl->assignDynamic('row', array(
        //'coname'      => $search_company,
        //'anak' => $tpla,
        'coname'      => '',
        'apcode'      => '',
        'total_coname'      => 'BEGINNING BALANCE ALL ',
        'jml_myamount'=> '',
				'no'					=>	'',
				'ref_text'		=>	'',
				'mydate'			=>	'',
				'duedate'			=>	'',
				'myamount'		=>	'',
				'saldo'				=>	'',
        'jml_up0'     => ($xls)?$beginning_balance:$this->format_money($base,$beginning_balance),        
    ));
    $tpl->parseConcatDynamic('row');
		$tpla->emptyParsedPage();
		$tpl->assign('anak','');
    
    $sql = "
          SELECT coalesce(a.coid,0) as coid, c.nama_supp AS coname,
          (CASE WHEN a.gttid=28 THEN a.other_text ELSE a.other_code END)  AS ref_text,
          format_id_date(a.trans_date) AS mydate,
          (a.credit-a.debet) AS myamount

          FROM gl_trans aa, gl_transdetail a LEFT JOIN mst_supplier c ON (a.coid=c.coid AND c.coaid_ap=a.coaid)
          WHERE aa.gltid=a.gltid AND aa.is_posted='t'
              {$addsql}
          ORDER BY c.nama_supp , aa.trans_date";


    //bila tidakada perintah jangan dulu run ..
    if ($this->get_var('submit') == '')
    {
      $sql = "select false where false";
    }
    $rs   = $base->dbQuery($sql);

    $no = 0;


    $ada = false;
    
    while(!$rs->EOF)
    {
      $coid = $rs->fields['coid'];
      $coname = $rs->fields['coname'];
			$saldo = 0;
			$ttl_myamount  = 0;
      #$jml  = array(0,0,0,0);
      $anak_printed = false;      

      //print SUB TOTAL
      $tplr->assignDynamic('anak', array(
        'no'      => '',
        'coname'  => '',
        'apcode'      => '',
        'ref_text'=> '',
        'mydate'  => '',
        'duedate' => '',
        'myamount'=> '',
        'saldo'		=>	'',
        'up0'     => ($xls)?$up0:$this->format_money($base,$up0),          
      ));
      $tplr->parseConcatDynamic('anak');

      $tpl->assignDynamic('row', array(
          'coname'      => '',
          'apcode'      => '',
          'total_coname'      => 'BEGINNING BALANCE '. $coname,
          'jml_myamount'=> '',
          'no'					=>	'',
          'ref_text'		=>	'',
          'mydate'			=>	'',
          'duedate'			=>	'',
          'myamount'		=>	'',
          'saldo'				=>	'',
          'jml_up0'     => ($xls)?$arr_begin[$coid]:$this->format_money($base,$arr_begin[$coid]),        
      ));
      $tpl->parseConcatDynamic('row');
      $tpla->emptyParsedPage();
      $mysaldo = $arr_begin[$coid];


      while(!$rs->EOF && $coid==$rs->fields['coid'])
      {

        /*if (round($rs->fields['myamount']) == 0)
        {
					//echo "{$rs->fields['coname']}...<br>";
          //echo "{$rs->fields['myamount']}...";
          $rs->moveNext();
          continue;
        }*/
        
        if ($rs->fields['myamount'] < 0)
        {
          //echo "TESTAH: OKOK {$rs->fields['myamount']}<br>\r\n";
        }
        $ada = true;
        /*$up0 = $up1 = $up2 = $up3 = $up4 = '';
        $up  = $rs->fields['up']=='00:00:00' ? 0 : 
          trim($rs->fields['up'], ' days');
        
        // UQ add 0
        if ($up<=0) 
        $up0 = $rs->fields['myamount'];
        elseif ($up<16) $up1 = $rs->fields['myamount'];
        elseif ($up<31) $up2 = $rs->fields['myamount'];
        elseif ($up<61) $up3 = $rs->fields['myamount'];
        else $up4 = $rs->fields['myamount'];*/
				$myamount = $rs->fields['myamount'];
				$saldo += $myamount;
        $mysaldo += $myamount;
				$ttl_myamount +=  $myamount;

        $tplr->assignDynamic('anak', array(
          'no'      => ++$i,
          'coname'  => $rs->fields['coname'],
          'apcode'  => $rs->fields['apcode'],
          'ref_text'=> $rs->fields['ref_text'],
          'mydate'  => $rs->fields['mydate'],
          'duedate' => $rs->fields['duedate'],
          'myamount'=> ($xls)?$myamount:$this->format_money($base,$myamount),
					'saldo'		=>	($xls)?$saldo:$this->format_money($base,$mysaldo),
          // UQ add 0
          'up0'     => ($xls)?$up0:$this->format_money($base,$up0),          
        ));
        #$jml[0] += $rs->fields['myamount'];
        #$jml[1] += $up1;
				
        $rs->moveNext();
        $tplr->parseConcatDynamic('anak');
				$anak_printed = true;
      }
			// Dadan: anaknya ga dicetak, jadi totalnya ga usah diitung alias dilewat aza.
			if(!$anak_printed)
        continue;
			
      /*$total[0] += $jml[0];
      $total[5] += $jml[5];*/

            
      $tpl->assignDynamic('row', array(
        'total_coname'      => 'ENDING BALANCE '.$coname,
        'coname'      => '',
        'apcode'      => '',
        'jml_myamount'=> ($xls)?$ttl_myamount:$this->format_money($base,$ttl_myamount),
        'jml_up0'     => ($xls)?$saldo:$this->format_money($base,$mysaldo),        
      ));
      $tpl->parseConcatDynamic('row');
      $tpla->emptyParsedPage();
    }
    
    $manual_ap_journal=0;
    
       
    /*
    //jika coaid_ap ada dan company tidak didefinisikan maka ambil jurnal manualnya
    if ($coaid_ap!='' && $coaid_ap!='-1' && $coid_org==0 )
    {
	     // jurnal manual ap
	    $sql  = "  SELECT SUM(a.debet-a.credit) AS myamount
	      					FROM gl_transdetail a, gl_trans b  
								 WHERE 	a.gltid = b.gltid 
								     AND b.gttid=1
								     AND a.coaid=$coaid_ap   
								     AND (DATE(b.trans_date) between '$sdate' AND '$edate') ";
			
			//echo $sql;
								
			$manual_ap_journal = $base->dbGetOne($sql);
			
			
    }
    */
    
    //print MANUAL JURNAL AP
	    $tpl->Assign(array(
	      'manual_journal'  => ($xls)?$manual_ap_journal:$this->format_money($base,$manual_ap_journal),        
	      
	          ));
    
    // query ending balance all

    $sql = "SELECT 
          SUM(a.credit-a.debet) AS myamount
          FROM gl_trans aa,gl_transdetail a LEFT JOIN mst_supplier c ON (a.coid=c.coid AND c.coaid_ap=a.coaid)
          WHERE aa.gltid=a.gltid AND aa.is_posted='t'
              {$addsql_ending}
          ";
							
		//echo $sql;
							
		$ending_balance = $base->dbGetOne($sql);
		
		if ($begin_manual_ap_journal != '') $ending_balance += $begin_manual_ap_journal;
		
	//	echo 'begin' . $ending_balance;
		
		//kalo manual jurnal diitung tambain ke ending balance
		$ending_balance += $manual_ap_journal;
		
	//	echo 'end' . $ending_balance;
		
		//print ENDING BALANCE
    $tpl->Assign(array(
      'ending_balance'  => ($xls)?$ending_balance:$this->format_money($base,$ending_balance),        
      
          ));

    $this->tpl = $tpl;		
    
        
    // add by UQ
    if (!$ada)
        $tpl->assign('row','');


    $tpl->assign(array(
        'TITLE' => 'A/P',
    ));
    $this->tpl = $tpl;
  }/*}}}*/


  function sub_settlement_report ($base)/*{{{*/
  {
//    $base->db->debug = true;
    $tpl = $base->_get_tpl('ap_settlement_report.html');

    $org_sdate = $this->get_var('sdate',date('d-m-Y'));
    $org_edate = $this->get_var('edate',date('d-m-Y'));
    $show_all = $this->get_var('show_all','');
    
    loadclass('dateparse');  
    
    $dp = new dateparse;

    $sdate = $dp->iddate2isodate($org_sdate);
    $edate = $dp->iddate2isodate($org_edate);

		//coaid_ap
		$coaid_ap = $this->get_var('coaid_ap');
		$sql = "SELECT 'NULL' AS coacodename, -1 AS coaid_ap
							UNION ALL
						SELECT DISTINCT (b.coacode||' '||b.coaname) AS coacodename,a.coaid_ap
						FROM   mst_supplier a, gl_coa b
						WHERE  a.coaid_ap=b.coaid";
		$rs   = $base->dbQuery($sql);
		
    //company
    $coid = $this->get_var('coid', 0);
    $coid_org = $coid;
    
		$sql	= "	SELECT UPPER(nama_supp||' - '||kode_supp),coid FROM mst_supplier 
							WHERE 	coid>0 ";
		$sql .= ($coaid_ap>0)?" AND coaid_ap='".$coaid_ap."'":"";
		$sql .= "ORDER BY UPPER(nama_supp)";
    $rs2   = $base->dbQuery($sql);
    $search_company = 'ALL';
    
    if ($coid <> 0)
    {
      $search_company = $base->dbGetOne("SELECT UPPER(nama_supp||' - '||kode_supp) FROM mst_supplier WHERE   coid=$coid");
    }

		
    $tplr =&$tpl->defineDynamicBlock('row');
    $tpla =&$tplr->defineDynamicBlock('anak');

    //isi parameter, kosong bila excell
    if ($this->get_var('xls') == '')
    {
      $tpl_param = $base->_get_tpl('ap_ar_settlement_rep_param.html');
      $tpl_param->assign(array(
        'MOD' => 'finance_ap',
        'sdate' => $org_sdate,
        'edate' => $org_edate,
        'CMD' => 'settlement_report',
        'coaid_ap' => $rs->getMenu2('coaid_ap', $coaid_ap, true, false,0,'onChange="just_reload();"'),
        'coid' => $rs2->getMenu2('coid', $coid, true, false, 1, 'id="coid"'),
        'SHOW_ALL'  => $show_all,
      ));

      
      $tpl->assign('PARAM',$tpl_param,'template');
    }
    else //xls
    {
      $this->no_format_money = true;
      $tpl->assign('PARAM','');   
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.'filename=ap_settlement_report_'.$sdate.'-'.$edate.'.xls');
    }


    //bila kosong semua, berhenti aja
    if (intval($coaid_ap) == 0 && intval($coid) == 0)
    {
      $this->tpl = $tpl_param;
      return;
    }
    
    //$addsql = " AND DATE(aa.trans_date) BETWEEN '{$sdate}' AND '{$edate}'";
    
    $addsql .= $coid==0 ? "" : " AND a.coid={$coid}";
		
		if($coaid_ap!='')
    {
			$addsql .=($coaid_ap=='-1')?" AND a.coaid IS NULL":" AND a.coaid=".$coaid_ap;
    }
		
    if ($show_all=='')
    {
      $addsql .= "";
    }
    else
    {
      //$addsql .= " AND round(SUM(a.credit-a.debet)) <> 0";
      $addhaving .= " AND round(SUM(a.credit-a.debet)) <> 0";
    }


		//print ALL TOTAL
    $tpl->assignDynamic('row', array(
        //'coname'      => $search_company,
        //'anak' => $tpla,
        'coname'      => '',
        'apcode'      => '',
        'total_coname'      => 'BEGINNING BALANCE ALL ',
        'jml_myamount'=> '',
				'no'					=>	'',
				'ref_text'		=>	'',
				'mydate'			=>	'',
				'duedate'			=>	'',
				'myamount'		=>	'',
				'saldo'				=>	'',
        'jml_up0'     => '{BBAL}',        
    ));
    $tpl->parseConcatDynamic('row');
		$tpla->emptyParsedPage();
		$tpl->assign('anak','');
    
    //sekaligus cari semua
    $sql = "
          SELECT coalesce(a.coid,0) as coid, coalesce(c.nama_supp,'( -- )') AS coname,
          (CASE WHEN DATE(aa.trans_date) < '{$sdate}' THEN '2000-01-01' ELSE DATE(aa.trans_date) END) AS trans_date,
          (CASE WHEN DATE(aa.trans_date) >= '{$sdate}' THEN
            (CASE WHEN a.gttid=28 THEN a.other_text ELSE a.other_code END)
          ELSE '-' END)  AS ref_text,          
          (CASE WHEN DATE(aa.trans_date) >= '{$sdate}' THEN format_id_date(aa.trans_date) ELSE '' END) AS mydate,
          (CASE WHEN DATE(aa.trans_date) >= '{$sdate}' THEN format_glcode(aa.trans_date,d.prefix_code,aa.form_id,a.gltid) ELSE '' END) AS mydocno,
          SUM(a.credit-a.debet) AS myamount

          FROM gl_trans aa,gl_transtype d, gl_transdetail a LEFT JOIN mst_supplier c ON (a.coid=c.coid AND c.coaid_ap=a.coaid)
          WHERE aa.gltid=a.gltid AND aa.is_posted='t' AND aa.gttid=d.gttid
               AND DATE(aa.trans_date) <= '{$edate}' 
              {$addsql}
          GROUP BY coalesce(a.coid,0), coalesce(c.nama_supp,'( -- )'),
          (CASE WHEN DATE(aa.trans_date) < '{$sdate}' THEN '2000-01-01' ELSE DATE(aa.trans_date) END),
          (CASE WHEN DATE(aa.trans_date) >= '{$sdate}' THEN format_glcode(aa.trans_date,d.prefix_code,aa.form_id,a.gltid) ELSE '' END),
          (CASE WHEN DATE(aa.trans_date) >= '{$sdate}' THEN
            (CASE WHEN a.gttid=28 THEN a.other_text ELSE a.other_code END)
          ELSE '-' END),
          (CASE WHEN DATE(aa.trans_date) >= '{$sdate}' THEN format_id_date(aa.trans_date) ELSE '' END)
          ORDER BY coalesce(c.nama_supp,'( -- )') ASC, (CASE WHEN DATE(aa.trans_date) < '{$sdate}' THEN '2000-01-01' ELSE DATE(aa.trans_date) END) ASC,(CASE WHEN DATE(aa.trans_date) >= '{$sdate}' THEN format_glcode(aa.trans_date,d.prefix_code,aa.form_id,a.gltid) ELSE '' END) DESC

    ";

    //bila tidakada perintah jangan dulu run ..
    if ($this->get_var('submit') == '')
    {
      $sql = "select false where false";
    }
    $rs   = $base->dbQuery($sql);

    $no = 0;

    $ada = false;
    $mytotal = '';
    $mybbtotal = '';
    while(!$rs->EOF)
    {
      $coid = $rs->fields['coid'];
      $coname = $rs->fields['coname'];
			$saldo = 0;
			$ttl_myamount  = 0;
      $anak_printed = false;      

      //print SUB TOTAL
      $tplr->assignDynamic('anak', array(
        'no'      => '',
        'coname'  => '',
        'apcode'      => '',
        'ref_text'=> '',
        'mydate'  => '',
        'duedate' => '',
        'myamount'=> '',
        'saldo'		=>	'',
        'up0'     => ($xls)?$up0:$this->format_money($base,$up0),          
      ));
      $tplr->parseConcatDynamic('anak');

      if ($rs->fields['mydate'] == '')
      {
      $tpl->assignDynamic('row', array(
          'coname'      => '',
          'apcode'      => '',
          'total_coname'      => 'BEGINNING BALANCE '. $coname,
          'jml_myamount'=> '',
          'no'					=>	'',
          'ref_text'		=>	'',
          'mydate'			=>	'',
          'duedate'			=>	'',
          'myamount'		=>	'',
          'saldo'				=>	'',
          'jml_up0'     => ($xls)?$rs->fields['myamount']:$this->format_money($base,$rs->fields['myamount']),        
      ));
      $tpl->parseConcatDynamic('row');
      $tpla->emptyParsedPage();
      $mysaldo = $rs->fields['myamount'];
      $mytotal += $rs->fields['myamount'];
      $mybbtotal += $rs->fields['myamount'];
      $rs->moveNext();
      }
      else
      {
      	$tpl->assignDynamic('row', array(
          'coname'      => '',
          'apcode'      => '',
          'total_coname'      => 'BEGINNING BALANCE '. $coname,
          'jml_myamount'=> '',
          'no'					=>	'',
          'ref_text'		=>	'',
          'mydate'			=>	'',
          'duedate'			=>	'',
          'myamount'		=>	'',
          'saldo'				=>	'',
          'jml_up0'     => ($xls)?0:$this->format_money($base,0),        
      	));
      	$tpl->parseConcatDynamic('row');
      	$tpla->emptyParsedPage();
      }

      while(!$rs->EOF && $coid==$rs->fields['coid'])
      {

        if ($rs->fields['myamount'] < 0)
        {
          //echo "TESTAH: OKOK {$rs->fields['myamount']}<br>\r\n";
        }
        $ada = true;
				$myamount = $rs->fields['myamount'];
				$saldo += $myamount;
        $mysaldo += $myamount;
				$ttl_myamount +=  $myamount;

        $tplr->assignDynamic('anak', array(
          'no'      => ++$i,
          'coname'  => $rs->fields['coname'],
          'apcode'  => $rs->fields['apcode'],
          'ref_text'=> $rs->fields['ref_text'],
          'mydate'  => $rs->fields['mydate'],
          'duedate' => $rs->fields['mydocno'],
          'myamount'=> ($xls)?$myamount:$this->format_money($base,$myamount),
					'saldo'		=>	($xls)?$saldo:$this->format_money($base,$mysaldo),
          // UQ add 0
          'up0'     => ($xls)?$up0:$this->format_money($base,$up0),          
        ));
				
        $mytotal += $rs->fields['myamount'];
        $rs->moveNext();
        $tplr->parseConcatDynamic('anak');
				$anak_printed = true;
      }
			
      $tpl->assignDynamic('row', array(
        'total_coname'      => 'ENDING BALANCE '.$coname,
        'coname'      => '',
        'apcode'      => '',
        //'jml_myamount'=> ($xls)?$ttl_myamount:$this->format_money($base,$ttl_myamount),
        'jml_myamount'=> '',
        'jml_up0'     => ($xls)?$saldo:$this->format_money($base,$mysaldo),        
      ));
      $tpl->parseConcatDynamic('row');
      $tpla->emptyParsedPage();
    }
    
    $manual_ap_journal=0;
    
		//print ENDING BALANCE
    $tpl->Assign(array(
      'ending_balance'  => ($xls)?$mytotal:$this->format_money($base,$mytotal),        
      
          ));

    $this->tpl = $tpl;		
    
    if (!$ada)
        $tpl->assign('row','');

    $tpl->assign(array(
        'TITLE' => 'A/P',
    ));

    $tpl->parseNew();
    $tpl->setParsedAsTemplate();
    $tpl->emptyParsedPage();
    $tpl->Assign('BBAL',($xls)?$mybbtotal:$this->format_money($base,$mybbtotal));
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_list_invoice_spbk($base)/*{{{*/
  {
    loadclass('modules.autogen');
    loadclass('list_pager');
    loadClass('complex_page');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=finance_ap&cmd=invoice_spbk&__submenu=5";
    $key = strtolower($this->get_var('key'));
/*      SELECT DATE(gaa.duedate) as duedate, 
				COALESCE('AP/'||gaa.ref_id||to_char(gaa.mydate,'/CTI/MM/YY'),'AP'||gaa.gaaid) AS apcode,
        format_pocode(po.tid_po, po.tdate) AS pocode, gaa.ref_text, 
        co.coname,
        '<div align=\'right\'>'|| format_money(gaa.myamount)||'</div>',
        get_list_status('list_ap',gaa.mystatus,'{$urladd}&gaaid='||gaa.gaaid||'&mystatus='||gaa.mystatus||'&".MYSID."')

        FROM gl_ap_ar gaa, gl_ar_ap_others gao,
          transfer_detail_tpo tpod, transfer_tpo tpo,
          transfer_po po, company co
        WHERE gaa.mytype<100 AND gaa.gaaid=gao.gaaid
          AND gao.reff_id=tpod.tdid_tpo AND tpod.tid_tpo=tpo.tid_tpo
          AND tpo.tid_po=po.tid_po AND gaa.coid=co.coid
        GROUP BY gaa.duedate, po.tid_po, po.tdate, gaa.ref_text,
          co.coname, gaa.myamount, gaa.mystatus, gaa.gaaid,gaa.ref_id,gaa.mydate
        ORDER BY gaa.duedate DESC
         */
    $sql = "
      SELECT DATE(gaa.duedate) as duedate, 
        format_apcode(gaa.ref_id,gaa.mydate,gaa.gaaid) AS apcode, dr.drnote, co.coname, 
'<div align=\'right\'>'|| format_money(gaa.myamount)||'</div>',
        get_list_status('list_ap',gaa.mystatus,'{$urladd}&mystatus='||gaa.mystatus||'&gaaid='||gaa.gaaid||'&".MYSID."') as mystat
        FROM gl_ap_ar gaa, dp_request dr, company co
        WHERE gaa.ap_ref_id=dr.drid AND gaa.coid=co.coid {OWHERE}
        ORDER BY gaa.duedate DESC
        ";
    $page = new complex_page();
    $page->complex_list['title'] = '<h2>List Invoice SPBK</h2>';
    $page->complex_list['msg'] = $this->msg;
    $page->complex_list['sql'] = $sql;
    $page->complex_list['gridHeader'] = array('Due Date','AP#','SPBK Order','Supplier','Jumlah','Status');

    $page->complex_list['pager_attributes']['row_cmds'] = array();
    $page->complex_list['pager_attributes']['orderby']['cbidate']='y';
    $page->complex_list['pager_attributes']['orderby']['coname']='y';
    $page->complex_list['pager_attributes']['orderby']['mystat']='y';


    parse_str("f[format_apcode(gaa.ref_id,gaa.mydate,gaa.gaaid)]=AP#&f[format_pocode(po.tid_po, po.tdate)]=SPBK Order#&f[co.coname]=SUPPLIER",$search_fields);
    $page->complex_list['search_fields'] = $search_fields['f'];

    
    $page->complex_list['filter_fields'] = array(
      'gaa.mystatus@eq@2'   => 'Not Processed',
      'gaa.mystatus@eq@3'   => 'Tobe Approved by Manajer',
      'gaa.mystatus@eq@1'   => 'Rejected',
      'gaa.mystatus@eq@4'   => 'Tobe Approved by VP/PresDir',
      'gaa.mystatus@neq@-1' => 'ALL',
    );


    $tpl2 =& $page->gen_complex_list($base,$base->db);

    $tpl->assign('ONE','<div id="tableIn">');
    $tpl->parseConcat();
    $tpl->assign('ONE',$tpl2,'template');
    $tpl->parseConcat();
    $tpl->assign('ONE','</div>');
    $tpl->parseConcat();
    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by Manajer&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by VP/PresDir&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();
    
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_invoice_spbk($base, $err='')/*{{{*/
  {
    $tpl  = $base->_get_tpl('finance_invoice_spbk.html');
    $tpl->defineDynamicBlock('row');
    $tpl->Assign('SID',MYSID);

    // data invoice
    $gaaid  = $this->get_var('gaaid', 0);

    $sql  = "
      SELECT TO_CHAR(mydate, 'DD-MM-YYYY') AS mydate, TO_CHAR(duedate, 'DD-MM-YYYY') AS duedate, mynote, ref_text, 
        discount_amount, ppn_amount, pph_amount, biaya_transport, faktur_pajak, myamount,
        gcid, ap_ref_id, coid, mystatus
      FROM gl_ap_ar 
      WHERE gaaid={$gaaid}";
    $rs   = $base->dbQuery($sql);

    $ttl  = $rs->fields['myamount'] + $rs->fields['discount_amount'] - $rs->fields['ppn_amount'] - $rs->fields['pph_amount'] - $rs->fields['biaya_transport'];

    $disc = $ttl==0 ? 0 : $rs->fields['discount_amount'] * 100 / $ttl;
    $pph  = $ttl==0 ? 0 : $rs->fields['pph_amount'] * 100 / ($ttl-$rs->fields['discount_amount']);
    $ppn  = $ttl==0 ? 0 : $rs->fields['ppn_amount'] * 100 / ($ttl-$rs->fields['discount_amount']);
    $ppndef = $base->dbGetOne("select data from configs where confname='persen_ppn'");

    $data = array(
      'gaaid'     => $gaaid,
      'mydate'    => $this->get_var('mydate', ($rs->fields['mydate']=='' ? date('d-m-Y') : $rs->fields['mydate'])),
      'duedate'   => $this->get_var('duedate', ($rs->fields['duedate']=='' ? date('d-m-Y') : $rs->fields['duedate'])),
      'mynote'    => $this->get_var('mynote', $rs->fields['mynote']),
      'ref_text'  => $this->get_var('ref_text', $rs->fields['ref_text']),
      'discount'  => $this->get_var('discount', $rs->fields['discount_amount']=='' ? 0 : $disc),
      'ppn'       => $this->get_var('ppn', $rs->fields['ppn_amount']=='' ? $ppndef : $ppn),
      'pph'       => $this->get_var('pph', $rs->fields['pph']=='' ? 0 : $pph),
      'transport' => $this->get_var('transport', $rs->fields['biaya_transport']=='' ? 0 : $rs->fields['biaya_transport']),
      'faktur_pajak'  => $this->get_var('faktur_pajak', $rs->fields['faktur_pajak']),
      'mystatus'  => $rs->fields['mystatus']
    );

    // data spbk
    $spbkid = $rs->fields['ap_ref_id']=='' ? $this->get_var('spbkid', 0) : $rs->fields['ap_ref_id'];
    
    $sql  = "
      SELECT TO_CHAR(dp.dpdate, 'DD-MM-YYYY') AS dpdate, co.coname, dp.parent_drid AS coid
      FROM dp_request dp, company co
      WHERE dp.parent_drid=co.coid AND dp.drtype='spbk' AND dp.drid={$spbkid}";
    $rs   = $base->dbQuery($sql);

    $spbk = array(
      'spbkid'    => $spbkid,
      'spbkdate'  => $rs->fields['dpdate'],
      'supp'      => $rs->fields['coname'],
      'coid'      => $rs->fields['coid']
    );

    // modify spbkid jadi dropdown
    // cari spbk yang belum ada invoicenya
    // comment by UQ 
    /*
    if ($gaaid==0) $addsql = " AND drstatus<4";
    else $addsql = '';
         */
    // cari spbk yang sudah Approve
    if ($gaaid==0) $addsql = " AND drstatus=4";
    else $addsql = '';
    $sql  = "SELECT 'PO.SPBK'|| drid ||'- Desc '|| drnote, drid FROM dp_request WHERE drtype='spbk' $addsql";
    $rs   = $base->dbQuery($sql);
    $spbk['spbkid'] = $rs->getMenu2('spbkid', $spbk['spbkid'], true, false, 0, 'onchange="frm1.submit()"');

    // modify ref_text
    $sql  = "SELECT ref_text, ref_text FROM gl_ap_ar WHERE coid=".
      ($spbk['coid']=='' ? 0 : $spbk['coid'])." AND (mystatus=1 OR ref_text='{$data['ref_text']}') AND mytype=2";

    $myrs = $base->dbQuery($sql);
    $data['ref_text'] = $myrs->getMenu2('ref_text', $data['ref_text'], true, false);
    //$data['ref_text'] = '<input type=text name=ref_text value="'.$this->get_var('ref_text','').'">';

    // detail sppbk
    $sql  = "SELECT note, qty, dpamount FROM dp_request_d WHERE drid={$spbkid}";
    $rs   = $base->dbQuery($sql);

    if ($rs->EOF) $tpl->assign('row', '');
    $i = 0;

    $ttl = 0;
    while(!$rs->EOF)
    {
      $sub = $rs->fields['qty'] * $rs->fields['dpamount'];
      $tpl->assignDynamic('row', array(
        'no'    => ++$i,
        'desk'  => $rs->fields['note'],
        'jml'   => $this->format_money($base, $rs->fields['qty']),
        'price' => $this->format_money($base, $rs->fields['dpamount']),
        'total' => $this->format_money($base, $sub)
      ));
      $tpl->parseConcatDynamic('row');
      $ttl += $sub;
      $rs->moveNext();
    }

    $sum_disc = $data['discount'] / 100 * $ttl;
    $sum_pph  = $data['pph'] / 100 * ($ttl - $sum_disc);
    $sum_ppn  = $data['ppn'] / 100 * ($ttl - $sum_disc);
    $total    = $ttl - $sum_disc + $sum_pph + $sum_ppn + $data['transport'];

    $summary = array(
      'ttl'             => $this->format_money($base, $ttl),
      'sum_disc_amount' => $this->format_money($base, $sum_disc),
      'pph_val_mon'     => $this->format_money($base, $sum_pph),
      'ppn_val_mon'     => $this->format_money($base, $sum_ppn),
      'biaya_lain'      => $this->format_money($base, $data['transport']),
      'TOT'             => $this->format_money($base, $total),
    );


    $tpl->assign($data);
    $tpl->assign($spbk);
    $tpl->assign($summary);

    $readapp = "";

    // tombol save
    if ($data['mystatus']==4)
    {
      $tpl->defineDynamicBlock('showhide_save');
      $tpl->assign('showhide_save', '');
      $readapp = "ReadOnly";
    }
    // approval
    if ($data['mystatus']==3)
    {
      $tpl->defineDynamicBlock('log');

      $sql  = "
        SELECT al.aldate, al.alnote, p.name_real, alstatus
        FROM approval_log al, person p
        WHERE al.alby=p.pid AND al.ref_id={$data['gaaid']}";
      $rs   = $base->dbQuery($sql);

      $alstatus = array(
        0 => 'Rejected',
        1 => 'Approved'
      );
      if ($rs->EOF) $tpl->assign('log', '');
      while(!$rs->EOF)
      {
        $tpl->assignDynamic('riw', array(
          'TGL'   => $d->dbtstamp2string($rs->fields['aldate']),
          'NOTE'  => $rs->fields['alnote'],
          'BY'    => $rs->fields['name_real'],
          'STATUS'=> $alstatus[$rs->fields['alstatus']]
        ));
        $tpl->parseConcatDynamic('log');
        $rs->moveNext();
      }
      $readapp = "ReadOnly";      
    }
    else
    {
      $tpl->defineDynamicBlock('approval');
      $tpl->assign('approval', '');
    }
    $tpl->assign('readapp',$readapp);

    $sqg = "select a.gltid,glcode  
      from v_gl_trans a, gl_ap_ar b
			where a.gttid=22 and a.reff_id=b.gaaid
      and b.mytype=3 and b.gaaid=".$gaaid;
    $rg = $base->dbQuery($sqg);
    //echo $sqg;
    //$base->db->debug=true;
    if(!$rg->EOF)
    {
      //$rs = $base->dbQuery("SELECT gltid,glcode from v_gl_trans where gltid=currval('gl_trans_gltid_seq')");      
      $gl = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$rg->fields['gltid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$rg->fields['glcode'].'</a>';
      $tpl->assign('VGL', $gl);
    } 
    else 
    {
      $tpl->assign('VGL', '');
    }

    $this->tpl  = $tpl;
  }/*}}}*/

  function sub_act_invoice_spbk($base)/*{{{*/
  {
    $gaaid= $this->get_var('gaaid', 0);
    $spbkid = $this->get_var('spbkid', 0);

    $time = time();
    $sqli = array();

    // detail sppbk
    $sql  = "SELECT note, qty, dpamount, coaid FROM dp_request_d WHERE drid={$spbkid}";
    $rs   = $base->dbQuery($sql);

    $ttl = 0;
    while(!$rs->EOF)
    {
    
      $sub = $rs->fields['qty'] * $rs->fields['dpamount'];
      $ttl += $sub;
      $rs->moveNext();
    }
    $sum_disc = $this->get_var('discount',0) / 100 * $ttl;
    $sum_pph  = $this->get_var('pph') / 100 * ($ttl - $sum_disc);
    $sum_ppn  = $this->get_var('ppn') / 100 * ($ttl - $sum_disc);
    $total    = $ttl - $sum_disc + $sum_pph + $sum_ppn + $this->get_var('transport', 0);

    $sql  = "SELECT * FROM gl_ap_ar WHERE gaaid={$gaaid}";
    $rs   = $base->dbQuery($sql);

      $coid    = $base->dbGetOne("SELECT parent_drid FROM dp_request WHERE drid={$spbkid}");
    $rec = array(
      'gaaid'   => ($gaaid==0 ? $base->dbGetOne("SELECT nextval('gl_ap_ar_gaaid_seq')") : $gaaid),
      'mydate'  => (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $this->get_var('mydate',date('d-m-Y')), $regs) ? 
                    "{$regs[3]}-{$regs[2]}-{$regs[1]}" : 
                    date('Y-m-d')),
      'duedate' => (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $this->get_var('duedate',date('d-m-Y')), $regs) ? 
                    "{$regs[3]}-{$regs[2]}-{$regs[1]}" : 
                    date('Y-m-d')),
      'coaid'   => $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='V_LIABILITY_ACCT'"),
      'coid'    => $coid,
      'mytype'  => 3,
      'myamount'=> $total,
      'mynote'  => $this->get_var('mynote'),
      'ap_ref_id'   => $spbkid,

      'create_time' => $gaaid==0 ? $time : '',
      'create_id'   => $gaaid==0 ? $_SESSION['userdata']->pid : '',
      'modify_time' => $time,
      'modify_id'   => $_SESSION['userdata']->pid,
      'mystatus'    => $this->get_var('mystatus'),
      'ref_text'    => $this->get_var('ref_text'),
      'ppn_amount'  => $sum_ppn,
      
      'discount_amount' => $sum_disc,
      'biaya_transport' => $this->get_var('transport', 0),

      'discount'  => $this->get_var('discount',0),  // dalam persen keneh
      'ppn'       => $this->get_var('ppn', 0),      // dalam persen keneh
      'transport' => $this->get_var('transport', 0),// udah nilainya (bukan dalam persen)

      // Add by UQ for Currency
      //'gcid' => $this->get_var('gcid', 0),
      //'curr_rate' => $this->get_var('gcrid', 0),
      
      // add by uq for faktur_pajak & pph
      'pph'       => $this->get_var('pph', 0),      // dalam persen keneh      
      'faktur_pajak' => $this->get_var('faktur_pajak'),      
      'pph_amount'  => $sum_pph,
    );

    $sql  = "SELECT * FROM gl_ap_ar WHERE gaaid={$gaaid}";
    $rs   = $base->dbQuery($sql);

    $sql  = $rs->EOF ? $base->db->getInsertSQL($rs, $rec) : $base->db->getUpdateSQL($rs, $rec);
    if ($sql!='') $sqli[] = $sql;

    $sqli[] = "UPDATE gl_ap_ar SET mystatus=4 WHERE mytype=2 AND ref_text='{$rec['ref_text']}' AND coid=$coid";

    //supaya ngga diobuat invoice berkali2
    $sqli[] = "UPDATE dp_request SET drstatus=4 WHERE drid=$spbkid";

    /*
    //data jo
    $sql = "SELECT joid FROM dp_request a WHERE a.parent_drid=$spbkid AND a.drtype='rbo_spbk'";
    $rsj = $base->dbQuery($sql);
    while (!$rsj->EOF)
    {
      if ($gaaid==0) $mygaaid = "currval('gl_ap_ar_gaaid_seq')";
      else $mygaaid = $gaaid;
      $sqli[] = "INSERT INTO gl_ar_ap_jo (gaaid,joid,create_id,modify_id) VALUES ($mygaaid,{$rsj->fields['joid']},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
      $rsj->moveNext();
    }
    */


    //print_r($sqli);exit;


    $base->kcfg['soft_error'] = true;
    $ok = true;        
    $base->db->beginTrans();
    foreach ($sqli as $k=>$v)
    {
      $ok = $base->db->Execute($v);
      if (!$ok) break;
    }
    if ($ok) $base->db->commitTrans();
    else
    {
      $errmsg = $base->db->ErrorMsg();
      $base->db->rollbackTrans();
      $base->kcfg['soft_error'] = false;
      return $this->sub_invoice_spbk($base, $err);
    }
    $base->kcfg['soft_error'] = false;
    
    $this->redirect('?mod=finance_ap&cmd=invoice_spbk&gaaid='.$rec['gaaid'].'&__submenu=5&'.MYSID);
  }/*}}}*/

  function sub_approve_invoice_spbk($base)/*{{{*/
  {
    $status = $this->get_var('alstatus', 0);
    $gaaid  = $this->get_var('gaaid', 0);

    $time   = time();
    $sqli   = array();

    $sql  = "SELECT *,COALESCE('AP/'||ref_id||to_char(mydate,'/CTI/MM/YY'),'AP.SPBK'||gaaid) AS apcode FROM gl_ap_ar WHERE gaaid={$gaaid}";
    $rs   = $base->dbQuery($sql);

    $note_add = " Faktur Pajak:".$rs->fields['faktur_pajak'];

    if ($status==1)
    {
      $data = array(
        'gltid'       => $base->dbGetOne("SELECT NEXTVAL('gl_trans_gltid_seq')"),
        'gttid'       => 22,
        'description' => $rs->fields['mynote'].' PO.SPBK'.$rs->fields['ap_ref_id'] . ' / ' . $rs->fields['apcode'],
        'trans_date'  => $rs->fields['mydate'],
        'reff_id'     => $rs->fields['gaaid'],
        //'gcid'        => $rs->fields['gcid'],
        //'curr_rate'   => $base->dbGetOne("SELECT format_money(credit/credit_curr) FROM cashbank_inoutdetail WHERE cbiid={$cbiid} AND credit>0"),
        'create_id'   => $_SESSION['userdata']->pid,
        'create_time' => $time,
        'modify_id'   => $_SESSION['userdata']->pid,
        'modify_time' => $time
      );
      $sql  = "SELECT * FROM gl_trans WHERE 1=2";
      $rst  = $base->dbQuery($sql);
      $sql  = $base->db->getInsertSQL($rst, $data);
      if ($sql!='') $sqli[] = $sql;
      
      
      // debet
      //cari coa
      $sql  = "SELECT coaid FROM dp_request_d WHERE drid=".$rs->fields['ap_ref_id'];
      $coaid_wip = $base->dbGetOne($sql);
      $sql  = "SELECT a.joid,b.* FROM dp_request_d b,dp_request a WHERE a.drid=b.drid AND a.parent_drid=".$rs->fields['ap_ref_id'];
      //$sql  = "SELECT * FROM dp_request_d WHERE drid=".$rs->fields['ap_ref_id'];
      $rst  = $base->dbQuery($sql);
      
      // SPBK Tanpa JO masuk sini
      if ($rst->EOF)
      {
        $sql  = "SELECT coaid,qty,dpamount,note,dccid FROM dp_request_d WHERE drid=".$rs->fields['ap_ref_id'];
        $rsx  = $base->dbQuery($sql);
        if ($rsx->EOF)
        {
          die("No DETAIL SPBK Identified..");
        }
        else
        {
          $row  = array(
            'gltid'       => $data['gltid'],
            'coaid'       => $rsx->fields['coaid'],
            'debet'       => ($rsx->fields['qty'] * $rsx->fields['dpamount']),
            'credit'      => 0,
            'detailnote'  => $rsx->fields['note'] . ' PO.SPBK'.$rs->fields['ap_ref_id'],

            'create_id'   => $_SESSION['userdata']->pid,
            'create_time' => $time,
            'modify_id'   => $_SESSION['userdata']->pid,
            'modify_time' => $time,
            'dccid'       => $rsx->fields['dccid']
          );
          $sql  = "SELECT * FROM gl_transdetail WHERE 1=2";
          $rsi  = $base->dbQuery($sql);
          $sql  = $base->db->getInsertSQL($rsi, $row);
          if ($sql!='') $sqli[] = $sql;
        }
      }

      while(!$rst->EOF)
      {
        $row  = array(
          'gltid'       => $data['gltid'],
          'coaid'       => $coaid_wip,//$rst->fields['coaid'],
          'debet'       => $rst->fields['dpamount'],
          'credit'      => 0,
          'detailnote'  => $rst->fields['note'] . ' PO.SPBK'.$rs->fields['ap_ref_id'],
          'joid'        => $rst->fields['joid'],
          'cc_rdid'     => ($base->dbGetOne("select cc_rdid from rbo_jo where rjid=".$rst->fields['rjid'])),

          //'debet_curr'  => $rs->fields['debet_curr'],
          //'credit_curr' => $rs->fields['credit_curr'],
          //'curr_rate'   => $data['curr_rate'],
          'create_id'   => $_SESSION['userdata']->pid,
          'create_time' => $time,
          'modify_id'   => $_SESSION['userdata']->pid,
          'modify_time' => $time
        );

        $sql  = "SELECT * FROM gl_transdetail WHERE 1=2";
        $rsi  = $base->dbQuery($sql);
        $sql  = $base->db->getInsertSQL($rsi, $row);
        if ($sql!='') $sqli[] = $sql;
        $rst->moveNext();
      }
  
      $tambahan_title  = ", A/P Untuk Invoice SPBK". ' PO.SPBK'.$rs->fields['ap_ref_id'] . ' / ' . $rs->fields['apcode'];

      // PPN
	  	$row = array(
			  'gltid'     => $data['gltid'],
				'coaid'     => $base->dbGetOne("select coaid from gl_coa where default_account='MY_PPN_MASUK'"),
				'debet'     => $rs->fields['ppn_amount'],
				'credit'    => 0,
				'detailnote'=> 'PPN '.$tambahan_title.", Faktur Pajak:".$rs->fields['faktur_pajak'],
				'modify_id' => $_SESSION['userdata']->pid,
        'create_id' => $_SESSION['userdata']->pid
      );

			$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
			$rst = $base->dbquery($sql);
			if ($rs->fields['ppn_amount'] > 0)
        $sqli[] = $base->db->getInsertSQL($rst,$row);
        
      // PPH
			$row = array(
				'gltid'     => $data['gltid'],
				'coaid'     => $base->dbGetOne("select coaid from gl_coa where default_account='MY_PIUTANG_PPH_23'"),
				'debet'     => $rs->fields['pph_amount'],
				'credit'    => 0,
				'detailnote'=> 'PPH '.$tambahan_title,
				'modify_id' => $_SESSION['userdata']->pid,
        'create_id' => $_SESSION['userdata']->pid
      );

			$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
			$rst = $base->dbquery($sql);
  		if ($rs->fields['pph_amount'] > 0)
				$sqli[] = $base->db->getInsertSQL($rst,$row);
				
			// Biaya lain-lain
			$row = array(
				'gltid'     => $data['gltid'],
				'coaid'     => $base->dbGetOne("select coaid from gl_coa where default_account='MY_PURCHASE_TRANS_EXP'"),
				'debet'     => $rs->fields['biaya_transport'],
				'credit'    => 0,
				'detailnote'=> 'Biaya Lain-lain '.$tambahan_title,
				'modify_id' => $_SESSION['userdata']->pid,
        'create_id' => $_SESSION['userdata']->pid
      );

			$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
			$rst = $base->dbquery($sql);
  		if ($rs->fields['biaya_transport'] > 0)
				$sqli[] = $base->db->getInsertSQL($rst,$row);

      // credit
			$row = array(
				'gltid'     => $data['gltid'],
				'coaid'     => $base->dbGetOne("select coaid from gl_coa where default_account='V_LIABILITY_ACCT'"),
				'debet'     => 0,
				'credit'    => $rs->fields['myamount'],
				'detailnote'=> 'Account Payable '.$tambahan_title.'--'.$note_add,
				'modify_id' => $_SESSION['userdata']->pid,
        'create_id' => $_SESSION['userdata']->pid
      );

			$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
			$rst = $base->dbquery($sql);
  		if ($rs->fields['myamount'] > 0)
				$sqli[] = $base->db->getInsertSQL($rst,$row);

      // discount
			$row = array(
				'gltid'     => $data['gltid'],
				//'coaid'     => $base->dbGetOne("select coaid from gl_coa where default_account='MY_PURCHASING_DISCOUNT'"),
				'coaid'     => $base->dbGetOne("select coaid from gl_coa where default_account='MY_INCOME_PAYMENT'"),
				'debet'     => 0,
				'credit'    => $rs->fields['discount_amount'],
				'detailnote'=> 'Discount Purchasing '.$tambahan_title,
				'modify_id' => $_SESSION['userdata']->pid,
        'create_id' => $_SESSION['userdata']->pid
      );

			$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
			$rst = $base->dbquery($sql);
  		if ($rs->fields['discount_amount'] > 0)
        $sqli[] = $base->db->getInsertSQL($rst,$row);
      
      // add by UQ 4 autoposted GL
      $sqqq     = "select a.setup_value from global_setup a
        where a.setup_group='accounting' and a.setup_name='auto_posting'";
      $autopost = ($base->dbGetOne($sqqq))=='t'?true:false;
      if ($autopost)
      {
        $sqqq  = "update gl_trans set is_posted=true where gttid=22 and gltid={$data['gltid']}";
        $sqli[] = $sqqq;
      }

    }

    $sqli[] = "UPDATE gl_ap_ar SET mystatus=".($status==1 ? 4 : 1)." WHERE gaaid={$gaaid}";

    $data = array(
      'alstatus'  => $status,
      'alby'      => $_SESSION['userdata']->pid,
      'alnote'    => $this->get_var('alnote'),
      'ref_id'    => $cbiid,
      'altype'    => 22
    );
    $sql  = "SELECT * FROM approval_log WHERE 1=2";
    $rs   = $base->dbQuery($sql);

    $sql  = $base->db->getInsertSQL($rs, $data);
    if ($sql!='') $sqli[] = $sql;
    //print('<pre>');
    //print_r($sqli);
    //print('</pre>');
    //exit;

    $base->db->beginTrans();
    foreach ($sqli as $i => $v)
    {
      $ok = $base->dbQuery($v);
      if (!$ok) break;
    }
    
    if ($ok) $base->db->commitTrans();
    else
    {
      $errmsg = $base->db->ErrorMsg();
      $base->db->rollbackTrans();
      return $this->sub_invoice_spbk($base, $errmsg);
    }

    $rs = $base->dbQuery("SELECT gltid,glcode from v_gl_trans where gltid=currval('gl_trans_gltid_seq')");
    $gltid = $rs->fields['gltid'];
    $this->tpl = $base->getMessagePage('<b>OK. GL#<a target="_blank" href="?mod=accounting&cmd=detail_jurnal&__submenu=1&gltid='.$gltid.'&'.MYSID.'">'.$rs->fields['glcode'].'</a></b>');
    return;
    
    //$this->redirect('?mod=finance_ap&cmd=invoice_spbk&gaaid='.$gaaid.'&__submenu=5&'.MYSID);

  }/*}}}*/

// ****************** AP Migration      
  //braw ok
  function sub_list_ap_migration ($base)/*{{{*/
  {
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=finance_ap&cmd=input_ap_migration&__submenu=5";
    
    $tpl->Assign('ONE',"<form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=finance_ap&cmd=input_ap_migration&".MYSID."')\" value=\"Add A/P Migration\"></form>");
    $tpl->parseConcat();

    $key = strtolower($this->get_var('key'));
 
    $sql = "SELECT DATE(gaa.duedate) as duedate,
				format_apcode(gaa.ref_id,gaa.mydate,gaa.gaaid) AS apcode,
         gaa.ref_text,
        co.nama_supp AS coname,
        '<div align=\'right\'>'|| format_money(gaa.myamount)||'</div>',
        get_list_status('list_ap',gaa.mystatus,'{$urladd}&gaaid='||gaa.gaaid||'&mystatus='||gaa.mystatus||'&".MYSID."') as mystat

        FROM gl_ap_ar gaa
        --left join gl_transdetail ggltd on ggltd.subid = gaa.gaaid 
        left join mst_supplier co on gaa.coid=co.coid
        WHERE gaa.mytype<100 and (gaa.mytype=5) {OWHERE} 
        
        ORDER BY gaa.gaaid DESC,gaa.duedate DESC";
    
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_ap','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['orderby'] = "f[coname]=y&f[duedate]=y&f[ref_text]=y&f[pocode]=y&f[apcode]=AP#&f[mystat]=y";
    $ag->modval['list']['gridHeader'] = "f[]=Due Date&f[]=AP#&f[]=Supplier Invoice#&f[]=Supplier&f[]=Jumlah&f[]=Status";
    $ag->modval['list']['filter_fields'] = "f[mystatus@eq@2]=Not Processed&f[mystatus@eq@3]=Tobe Approved by Manajer&f[mystatus@eq@1]=Rejected&f[mystatus@eq@4]=Tobe Approved by VP/PresDir&f[mystatus@neq@-1]=ALL";    


    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by Manajer&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by VP/PresDir&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();
    $this->tpl = $tpl;
  }/*}}}*/

  //braw ok
  function sub_input_ap_migration ($base)/*{{{*/
  {
    //$base->db->debug = true;
    //$tgl_akhir_migrasi = '2007-10-01';
    $tgl_akhir_migrasi = date('Y-m-d');
    $tpl = $base->_get_tpl('finance_invoice_ap_migration.html');

    $gaaid = $this->get_var('gaaid',0);
    $sql   = "Select *,to_char(mydate,'DD-MM-YYYY') as mydate,
      to_char(duedate,'DD-MM-YYYY') as duedate,      
      to_char(duedate - mydate,'DD')::integer as numb_due  
      from gl_ap_ar where gaaid=$gaaid";
    $rs    = $base->dbQuery($sql);

    $coid  = $this->get_var('coid',(!$rs->EOF?$rs->fields['coid']:0));
    $sql = "SELECT a.nama_supp||'.'||a.kode_supp,a.coid
      FROM mst_supplier a
      join gl_transdetail b on a.coid=b.reff_id AND b.subid IS NULL
      join gl_trans d on b.gltid=d.gltid AND d.gttid=1
      WHERE
      b.coaid=(SELECT coaid FROM gl_coa WHERE default_account='NOTINVOICEDRECEIPTS_ACCT' AND allow_post='t' LIMIT 1)
      -- AND b.create_id=1 AND DATE(b.create_time)<DATE('$tgl_akhir_migrasi')
      GROUP BY a.coid,a.kode_supp,a.nama_supp
      ORDER BY a.nama_supp";
    $rsc = $base->dbquery($sql);

    $ref_text = $this->get_var('ref_text',(!$rs->EOF?$rs->fields['ref_text']:""));
    $sql      = "SELECT ref_text ||' ('||to_char(mydate,'dd-mm-yyyy')||')', ref_text FROM gl_ap_ar WHERE coid=".
      ($coid)." AND (mystatus=1 OR ref_text='{$ref_text}') AND mytype=2";
    $rs_ref   = $base->dbQuery($sql);

    //$due_date = $this->get_var('duedate',(!$rs->EOF?$rs->fields['duedate']:0));
    $numb_due = $this->get_var('duedate',(!$rs->EOF?$rs->fields['numb_due']:0));
    //print('<pre>');
    //print_r($numb_due);
    //print('</pre>');

    $sql      = "SELECT setup_value,setup_value FROM global_setup 
      WHERE setup_group='accounting' AND setup_name='due_day' 
      ORDER BY to_number(setup_value,'9999')";
    $rsdue    = $base->dbquery($sql);
    
    //$base->db->debug=true;    

    // in current GAA
    $sql   = "select reff_id from gl_ar_ap_others where gaaid=$gaaid";
    $rs_eq = $base->dbQuery($sql);    
    $array_eq = array();
    while(!$rs_eq->EOF)
    {        
      $array_eq [] = $rs_eq->fields['reff_id'];
      $rs_eq->moveNext();
    }
    $gltdid_eq = (count($array_eq)>0)?("or b.gltdid in (".implode(',',$array_eq).")"):"";

    //$base->db->debug=true;
    // in other GAA
    $sql    = "select a.reff_id from gl_ar_ap_others a
      join(
      SELECT b.* FROM gl_transdetail b, gl_trans c
      where b.reff_id={$coid} AND b.subid IS NULL AND b.gltid=c.gltid
      AND c.gttid=1
      and b.coaid=(SELECT coaid FROM gl_coa
      WHERE default_account='NOTINVOICEDRECEIPTS_ACCT' AND allow_post='t' LIMIT 1)
      --AND b.create_id=1 AND DATE(b.create_time)<DATE('$tgl_akhir_migrasi')
      ) b on b.gltdid=a.reff_id
      where a.gaaid<>$gaaid";
    $rs_neq = $base->dbQuery($sql);    
    $array_neq = array();
    while(!$rs_neq->EOF)
    {        
      $array_neq [] = $rs_neq->fields['reff_id'];
      $rs_neq->moveNext();
    }
    $gltdid_neq = (count($array_neq)>0)?("and b.gltdid not in (".implode(',',$array_neq).")"):"";
         
    $sql = "SELECT *,credit-debet as value FROM gl_transdetail b, gl_trans a
      where b.reff_id={$coid} AND b.subid IS NULL AND a.gltid=b.gltid
      AND a.gttid=1
      and b.coaid=(SELECT coaid FROM gl_coa
      WHERE default_account='NOTINVOICEDRECEIPTS_ACCT' AND allow_post='t' LIMIT 1)
      --AND b.create_id=1 AND DATE(b.create_time)<DATE('$tgl_akhir_migrasi') 
      {$gltdid_neq} 
    --{$gltdid_eq} 
    ";
    $rsdet = $base->dbQuery($sql);
    
    $tpl->defineDynamicBlock(array('row','log','approval_form','showhide_save'));
    $no=0;
    $tot = 0;
    if ($rsdet->EOF)
      $tpl->assign('row',"");
    $unbill = $this->get_var('unbill',array());
    while (!$rsdet->EOF)
    {
      $checked = '';
      $value   = $rsdet->fields['value'];

      if ($unbill[$rsdet->fields['gltdid']]==$value)
        $checked = 'checked';
      else
        $checked = '';
      if(count($unbill)==0)
      {
        $checked = ($base->dbGetOne('select reff_id from gl_ar_ap_others where gaaid='.$gaaid.' and reff_id='.$rsdet->fields['gltdid'] )?'checked':'');
      }
      $checked = ($value>=0)?$checked:"disabled";

      $tpl->assignDynamic('row',array(
        'no'     => ++$no,
        'gltdid' => $rsdet->fields['gltdid'],
        'unbill_value' => $rsdet->fields['credit'],
        'checked'=> $checked,

            'desk' => $rsdet->fields['detailnote'],
            'jml'  => $this->format_money($base,$value),
            'total'=> $this->format_money($base,$value),
            ));
      //$tot = $rsdet->fields['credit'];
      $tot += ($checked=="")?0:$rsdet->fields['credit'];
      $tpl->parseConcatDynamic('row');
      $rsdet->moveNext(); 
    }
    
    //$myamount   = $gaa['myamount']-$gaa['ppn_amount']-$gaa['pph_amount']-(PPN_SETELAH_BIAYA ? 0 : $gaa['biaya_transport']);
    if (!$this->get_var('ppn'))
    {
      $myamount         = (!$rs->EOF)?$rs->fields['myamount']:0;
      $discount_amount  = (!$rs->EOF)?$rs->fields['discount_amount']:0;
      $ppn_amount       = (!$rs->EOF)?$rs->fields['ppn_amount']:0;
      $transport        = (!$rs->EOF)?$rs->fields['biaya_transport']:0;

      $real_amount = $myamount-$ppn_amount+$discount_amount-$transport;
      
      $ppn      = (!$rs->EOF)?($ppn_amount/$real_amount*100) : ($base->dbGetOne("select data from configs where confname='persen_ppn'"));
      $discount = (!$rs->EOF)?($discount_amount/$real_amount*100):0;
    }
    else
    {
      $discount = $this->get_var('discount',$discount);
      $discount_amount = ($tot * ($discount/100));
      
      $ppn = $this->get_var('ppn',0);
      $ppn_amount = (($tot - $discount_amount) * ($ppn/100));
      $transport  = $this->get_var('transport',0); 
      $myamount   = $tot - $discount_amount + $ppn_amount + $transport;
    }

    $real_amount = $myamount+$ppn_amount-$discount_amount+$transport;
    
    //$ppn      = ($real_amount > 0) ? ($ppn_amount*100/($real_amount)) : ($base->dbGetOne("select data from configs where confname='persen_ppn'"));
    //$discount = ($real_amount > 0) ? ($discount_amount*100/($real_amount)):0;
    $mystatus =  $this->get_var('mystatus',(!$rs->EOF?$rs->fields['mystatus']:2));
    $data = array(
      'gaaid'     => $gaaid,
      'coid'      => $rsc->getMenu2('coid',$coid,true,0,false,'onChange="reloadpage();"'),
      'mydate'    => $this->get_var('mydate',(!$rs->EOF?$rs->fields['mydate']:date('d-m-Y'))),
      'duedate'   => $base->dbGetOne("select to_char(date('".(!$rs->EOF?$rs->fields['mydate']:date('d-m-Y'))."') + {$numb_due},'DD-MM-YYYY')"),
      'mynote'    => $this->get_var('mynote',(!$rs->EOF?$rs->fields['mynote']:"")),      
      
      'discount'  => $this->get_var('discount',(!$rs->EOF?ceil($discount):0)),
      'ppn'       => ceil($ppn),
      'pph'       => "",      
      'transport' => $transport,      
      'faktur_pajak'  => $this->get_var('faktur_pajak',(!$rs->EOF?$rs->fields['faktur_pajak']:"")),      
      'ref_text'      => $rs_ref->getMenu2('ref_text',$ref_text,true,0,false,''),
      'numbdue'       => $rsdue->getMenu2('duedate',$numb_due,true,0,false,'onChange="reloadpage();"'),
      'ttl'           => $this->format_money($base,$tot),
      //'VGL'           => "",
      'sum_disc_amount'=> $this->format_money($base,$discount_amount),
      'ppn_val_mon'    => $this->format_money($base,$ppn_amount),
      'pph_val_mon'    => "",
      'biaya_lain'     => $this->format_money($base,$transport),
      'TOT'            => $this->format_money($base,$myamount),
      'mystatus'       => $mystatus,
      
      'MSG'           => $this->pesan,
      'title'         => "",//(!$rs->EOF?'Edit Giro':'Tambah Giro'),
      'MOD'           => 'finance_ap',
      'sub'           => $this->get_var('__submenu'),      
      'SID'           => MYSID,
    );    
    $tpl->Assign($data);
   //$base->db->debug=true; 
    $sqg = "select a.gltid from gl_trans a where a.gttid=25 AND a.reff_id=".$gaaid;
    $rg = $base->dbQuery($sqg);
    if((!$rg->EOF)&&($gaaid!=0))
    {		
      $gl = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$rg->fields['gltid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$rg->fields['gltid'].'</a>';
      $tpl->assign('VGL', $gl);
    } 
    else 
    {
      $tpl->assign('VGL', '');
    }

    $readapp = "";
    if ($mystatus==2)
    {
      $tpl->Assign('approval_form',"");
      //$tpl->Assign('log',"");
    }
    elseif ($mystatus==1)
    {
      $tpl->Assign('approval_form',"");
      //$tpl->Assign('log',"");
    }
    elseif ($mystatus==3)
    {
      //$tpl->Assign('approval_form',"");
      //$tpl->Assign('log',"");
      $tpl->Assign('showhide_save',"");
      $readapp = "Read Only";
    }
    elseif ($mystatus==4)
    {
      $tpl->Assign('approval_form',"");
      //$tpl->Assign('log',"");
      $tpl->Assign('showhide_save',"");
      $readapp = "Read Only";      
    }
    
    $tpl->Assign('readapp',$readapp);

    $sql = "SELECT al.aldate, al.alnote, p.name_real, alstatus 
      FROM approval_log al
      left join person p on p.pid=al.alby
      WHERE ref_id= $gaaid and altype=22";
    $alstatus = array(
      0 => 'Rejected',
      1 => 'Approved'
    );
    $rsx = $base->dbQuery($sql);
    if ($rsx->EOF) $tpl->assign('log','');
    while(!$rsx->EOF)
    {
      $tpl->assignDynamic('log', array(
          'log_date'  => $rsx->fields['aldate'],
          'log_note'  => $rsx->fields['alnote'],
          'log_by'    => $rsx->fields['name_real'],
          'log_app'   => $alstatus[$rsx->fields['alstatus']],
        ));
      $tpl->parseConcatDynamic('log');
      $rsx->moveNext();
    }

//'approval_form' => "",
//'log' => "",

    $this->tpl = $tpl;
  }/*}}}*/

  //braw ok
  function sub_input_ap_migration_act ($base)/*{{{*/
  {
    //$tgl_akhir_migrasi = '2007-10-01';
    $tgl_akhir_migrasi = date('Y-m-d');
    loadclass('dateparse');          

    $gaaid = $this->get_var('gaaid',0);
    $sql   = "Select *
      from gl_ap_ar where gaaid=$gaaid";
    $rs    = $base->dbQuery($sql);
    
    $sql = "SELECT * FROM gl_transdetail b, gl_trans a
      where b.reff_id=".$this->get_var('coid',0)." AND b.subid IS NULL
      AND a.gltid=b.gltid AND a.gttid=1
      and b.coaid=(SELECT coaid FROM gl_coa
      WHERE default_account='NOTINVOICEDRECEIPTS_ACCT' AND allow_post='t' LIMIT 1)
      --AND b.create_id=1 AND DATE(b.create_time)<DATE('$tgl_akhir_migrasi') 
      ";
    $rsdet = $base->dbQuery($sql);
    

    $unbill = $this->get_var('unbill',array());
    /*
    print('<pre>');
    print_r($unbill);
    print('</pre>');
    */

    $data_detail = array();
    while (!$rsdet->EOF)
    {
      $checked = '';
      if ($unbill[$rsdet->fields['gltdid']]==$rsdet->fields['credit'])
      {
        $checked = 'checked';
        $data_detail[$rsdet->fields['gltdid']] = $rsdet->fields['credit'];         
      }
      else
      {
        $checked = '';
      }
      
      $tot += ($checked=="")?0:$rsdet->fields['credit'];
      $rsdet->moveNext(); 
    }

    $discount = $this->get_var('discount',$discount);
    $discount_amount = ($tot * ($discount/100));
      
    $ppn = $this->get_var('ppn',0);
    $ppn_amount = (($tot - $discount_amount) * ($ppn/100));
    
    $transport  = $this->get_var('transport',0); 
    $myamount   = $tot - $discount_amount + $ppn_amount + $transport;
    $numb_due   = $this->get_var('duedate',0);
 
    $data = array(
      'gaaid'     => ($gaaid==0 ? $base->dbGetOne("SELECT nextval('gl_ap_ar_gaaid_seq')") : $gaaid),
      'coid'      => $this->get_var('coid',0),
      'mydate'    => dateparse::iddate2isodate($this->get_var('mydate',date('d-m-Y'))),
      'duedate'   => dateparse::iddate2isodate($base->dbGetOne("select to_char(date('".$this->get_var('mydate',date('d-m-Y'))."') + {$numb_due},'DD-MM-YYYY')")),
      'mynote'    => $this->get_var('mynote',""),      
      'mystatus'  => $this->get_var('mystatus',2),      
      'mytype'    => 5,      
        
      'biaya_transport' => $transport,
      'ppn_amount'      => $ppn_amount,
      'discount_amount' => $discount_amount,
      'myamount'        => $myamount,
      'faktur_pajak'  => $this->get_var('faktur_pajak',""),      
      'ref_text'      => $this->get_var('ref_text',""),     
    );
    
    $sqli = array();
    if ($rs->EOF)
    {
      $data['create_id']     = $_SESSION['userdata']->pid;
      $data['modify_id']     = $_SESSION['userdata']->pid;

      $sqli[]  = $base->db->getInsertSql($rs,$data);
      $sqli[]  = "UPDATE gl_ap_ar SET mystatus=4 WHERE mytype=2 AND ref_text='{$data['ref_text']}' AND coid=".$data['coid'];
    }
    else
    {
      $data['modify_id']     = $_SESSION['userdata']->pid;        
      $data['modify_time']   = "now()";
      if ($data['ref_text']!=$rs->fields['ref_text'])
      {
        //$sqli[]  = "UPDATE gl_ap_ar SET mystatus=4 WHERE mytype=2 AND ref_text='{$data['ref_text']}' AND coid=".$data['coid'];
        $sqli[]  = "UPDATE gl_ap_ar SET mystatus=1 WHERE mytype=2 AND ref_text='{$rs->fields['ref_text']}' AND gaaid=$gaaid AND coid=".$data['coid'];
      }
      $sqli[] = $base->db->getUpdateSql($rs,$data);
    }

    // reset
    $sqli[] = "delete from gl_ar_ap_others where gaaid={$data['gaaid']}";
    // selecting
    //$data_d = array();
    $rs = $base->dbQuery("select * from gl_ar_ap_others where 1=2");
    foreach($data_detail as $gltdid => $val)
    {
      $data_detail['gaaid']      = $data['gaaid'];         
      $data_detail['reff_id']    = $gltdid;
      $data_detail['create_id']  = $_SESSION['userdata']->pid;
      $data_detail['modify_id']  = $_SESSION['userdata']->pid;

      $sqli[]  = $base->db->getInsertSql($rs,$data_detail);
    }
    
    //print ($tot);
    if ($tot==0) 
      $data['MSG'] = "Jumlah yang akan dibuat A/P adalah 0";

    //print('<pre>');
    //print_r($sqli);
    //print('</pre>');
    //die();
    if($data['MSG']=="")
      $data['MSG'] = $base->array_trans_execute($sqli);

    if ($data['MSG'] == '') //ok
    {
      //$this->redirect("?mod=finance_ap&cmd=list_ap_migrasi&__submenu=".$this->get_var('__submenu')."&".MYSID);
      //input_ap_migration
      $this->redirect("?mod=finance_ap&cmd=input_ap_migration&gaaid=".$data['gaaid']."&__submenu=".$this->get_var('__submenu')."&".MYSID);      
    }
    else //error
    {
      $this->pesan = '<font color=red>'.$data['MSG'].'</font>';
      $this->sub_input_ap_migration($base);
    }
  }/*}}}*/

  function sub_approve_ap_migrasi_act($base)/*{{{*/
  {
    $status = $this->get_var('alstatus', 0);
    $gaaid  = $this->get_var('gaaid', 0);

    $time   = time();
    $sqli   = array();

    $sql  = "SELECT *,format_apcode(ref_id,mydate,gaaid) AS apcode FROM gl_ap_ar WHERE gaaid={$gaaid}";
    $rs   = $base->dbQuery($sql);
    $note_add = " Faktur Pajak:".$rs->fields['faktur_pajak'];    

    if ($status==1)
    { 
      $data = array(
        'gltid'       => $base->dbGetOne("SELECT NEXTVAL('gl_trans_gltid_seq')"),
        'gttid'       => 25,
        'description' => $rs->fields['mynote'].' A/P : '. $rs->fields['apcode'],
        'trans_date'  => $rs->fields['mydate'],
        'reff_id'     => $rs->fields['gaaid'],
        //'gcid'        => $rs->fields['gcid'],
        //'curr_rate'   => $base->dbGetOne("SELECT format_money(credit/credit_curr) FROM cashbank_inoutdetail WHERE cbiid={$cbiid} AND credit>0"),
        'create_id'   => $_SESSION['userdata']->pid,
        'create_time' => $time,
        'modify_id'   => $_SESSION['userdata']->pid,
        'modify_time' => $time
      );
      $sql  = "SELECT * FROM gl_trans WHERE 1=2";
      $rst  = $base->dbQuery($sql);
      $sql  = $base->db->getInsertSQL($rst, $data);
      if ($sql!='') $sqli[] = $sql;
      
      
      // debet
      //cari coa
      $sql  = "select gltdid,coaid,credit,detailnote
        from gl_ar_ap_others a
        left join gl_transdetail b on b.gltdid=a.reff_id
        where a.gaaid=$gaaid";
      $rst  = $base->dbQuery($sql);
      while(!$rst->EOF)
      {
        $row  = array(
          'gltid'       => $data['gltid'],
          'coaid'       => $rst->fields['coaid'],
          'debet'       => $rst->fields['credit'],
          'credit'      => 0,
          'detailnote'  => $rst->fields['detailnote'] . ' A/P : '.$rs->fields['apcode'],
          //'joid'        => $rst->fields['joid'],
          //'cc_rdid'     => ($base->dbGetOne("select cc_rdid from rbo_jo where rjid=".$rst->fields['rjid'])),

          //'debet_curr'  => $rs->fields['debet_curr'],
          //'credit_curr' => $rs->fields['credit_curr'],
          //'curr_rate'   => $data['curr_rate'],
          'create_id'   => $_SESSION['userdata']->pid,
          'create_time' => $time,
          'modify_id'   => $_SESSION['userdata']->pid,
          'modify_time' => $time
        );

        $sql  = "SELECT * FROM gl_transdetail WHERE 1=2";
        $rsi  = $base->dbQuery($sql);
        $sql  = $base->db->getInsertSQL($rsi, $row);
        if ($sql!='') $sqli[] = $sql;
        $rst->moveNext();
      }
  
      $tambahan_title  = ", Untuk Migrasi A/P Unbill ;". $rs->fields['apcode'];

      // PPN
	  	$row = array(
			  'gltid'     => $data['gltid'],
				'coaid'     => $base->dbGetOne("select coaid from gl_coa where default_account='MY_PPN_MASUK'"),
				'debet'     => $rs->fields['ppn_amount'],
				'credit'    => 0,
				'detailnote'=> 'PPN '.$tambahan_title,
				'modify_id' => $_SESSION['userdata']->pid,
        'create_id' => $_SESSION['userdata']->pid
      );

			$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
			$rst = $base->dbquery($sql);
			if ($rs->fields['ppn_amount'] > 0)
        $sqli[] = $base->db->getInsertSQL($rst,$row);
        
      // PPH
			$row = array(
				'gltid'     => $data['gltid'],
				'coaid'     => $base->dbGetOne("select coaid from gl_coa where default_account='MY_PIUTANG_PPH_23'"),
				'debet'     => $rs->fields['pph_amount'],
				'credit'    => 0,
				'detailnote'=> 'PPH '.$tambahan_title,
				'modify_id' => $_SESSION['userdata']->pid,
        'create_id' => $_SESSION['userdata']->pid
      );

			$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
			$rst = $base->dbquery($sql);
  		if ($rs->fields['pph_amount'] > 0)
				$sqli[] = $base->db->getInsertSQL($rst,$row);
				
			// Biaya lain-lain
			$row = array(
				'gltid'     => $data['gltid'],
				'coaid'     => $base->dbGetOne("select coaid from gl_coa where default_account='MY_PURCHASE_TRANS_EXP'"),
				'debet'     => $rs->fields['biaya_transport'],
				'credit'    => 0,
				'detailnote'=> 'Biaya Lain-lain '.$tambahan_title,
				'modify_id' => $_SESSION['userdata']->pid,
        'create_id' => $_SESSION['userdata']->pid
      );

			$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
			$rst = $base->dbquery($sql);
  		if ($rs->fields['biaya_transport'] > 0)
				$sqli[] = $base->db->getInsertSQL($rst,$row);

      // credit
			$row = array(
				'gltid'     => $data['gltid'],
				'coaid'     => $base->dbGetOne("select coaid from gl_coa where default_account='V_LIABILITY_ACCT'"),
				'debet'     => 0,
				'credit'    => $rs->fields['myamount'],
				'detailnote'=> 'Account Payable '.$tambahan_title.'--'.$note_add,
				'modify_id' => $_SESSION['userdata']->pid,
        'create_id' => $_SESSION['userdata']->pid
      );

			$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
			$rst = $base->dbquery($sql);
  		if ($rs->fields['myamount'] > 0)
				$sqli[] = $base->db->getInsertSQL($rst,$row);

      // discount
			$row = array(
				'gltid'     => $data['gltid'],
				//'coaid'     => $base->dbGetOne("select coaid from gl_coa where default_account='MY_PURCHASING_DISCOUNT'"),
				'coaid'     => $base->dbGetOne("select coaid from gl_coa where default_account='MY_INCOME_PAYMENT'"),
				'debet'     => 0,
				'credit'    => $rs->fields['discount_amount'],
				'detailnote'=> 'Discount Purchasing '.$tambahan_title,
				'modify_id' => $_SESSION['userdata']->pid,
        'create_id' => $_SESSION['userdata']->pid
      );

			$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
			$rst = $base->dbquery($sql);
  		if ($rs->fields['discount_amount'] > 0)
        $sqli[] = $base->db->getInsertSQL($rst,$row);
      
      // add by UQ 4 autoposted GL
      $sqqq     = "select a.setup_value from global_setup a
        where a.setup_group='accounting' and a.setup_name='auto_posting'";
      $autopost = ($base->dbGetOne($sqqq))=='t'?true:false;
      if ($autopost)
      {
        $sqqq  = "update gl_trans set is_posted=true where gttid=22 and gltid={$data['gltid']}";
        $sqli[] = $sqqq;
      }
      $gltid = $data['gltid'];
    }
    

    $sqli[] = "UPDATE gl_ap_ar SET mystatus=".($status==1 ? 4 : 1)." WHERE gaaid={$gaaid}";

    $data = array(
      'alstatus'  => $status,
      'alby'      => $_SESSION['userdata']->pid,
      'alnote'    => $this->get_var('alnote'),
      'ref_id'    => $gaaid,
      'altype'    => 22
    );
    $sql  = "SELECT * FROM approval_log WHERE 1=2";
    $rs   = $base->dbQuery($sql);

    $sql  = $base->db->getInsertSQL($rs, $data);
    if ($sql!='') $sqli[] = $sql;

    //print('<pre>');
    //print_r($sqli);
    //print('</pre>');
    //die();

    $base->db->beginTrans();
    foreach ($sqli as $i => $v)
    {
      $ok = $base->dbQuery($v);
      if (!$ok) break;
    }
    
    if ($ok) $base->db->commitTrans();
    else
    {
      $this->pesan = $base->db->ErrorMsg();
      $base->db->rollbackTrans();
      return $this->sub_input_ap_migration($base);
    }

    if ($status==1)
    {
      $rs = $base->dbQuery("SELECT gltid,glcode from v_gl_trans where gltid={$gltid}");
      $gltid = $rs->fields['gltid'];
      $this->tpl = $base->getMessagePage('<b>OK. GL#<a target="_blank" href="?mod=accounting&cmd=detail_jurnal&__submenu=1&gltid='.$gltid.'&'.MYSID.'">'.$rs->fields['glcode'].'</a></b>');
      return;
    }
    else
    {
      $this->redirect('?mod=finance_ap&cmd=input_ap_migration&gaaid='.$gaaid.'&__submenu=5&'.MYSID);
    }
  }/*}}}*/

#----------------------------- Migrasi DATA -------------------------------------------
  function sub_do_migrate($base)/*{{{*/
  {
    loadclass('Bs_CsvUtil');    
    $csv = new Bs_CsvUtil();
    set_time_limit(0);
    //$base->db->debug = true;
    $coaid_liab = $base->dbGetOne("Select coaid from gl_coa where default_account='V_LIABILITY_ACCT'");
    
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
      $gltid = $base->dbGetOne("select nextval('gl_trans_gltid_seq') ");
      $sql = "Insert into gl_trans (gltid,gttid,description,modify_id,create_id,trans_date) 
        values ({$gltid},6,'Migrasi A/P Movement 2007',1,1,'2007-08-30')";
      $ok  = $base->dbQuery($sql);
      $jml_debet  = 0;
      $jml_kredit = 0;
      $sep = ',';
      $xxx = 0;
      while ((!feof($fp)) && ($ok) ) 
      {
        $xxx++;
        //$contents .= @fread($fp, 8192);
        $contents = fgets($fp);
        
        $test     = $csv->csvStringToArray($contents,$sep,'none',false,true,false);
        if (count($test[0])< 7)
        {
          $sep = ';';
          $test     = $csv->csvStringToArray($contents,$sep,'none',false,true,false);
          if ((count($test[0])< 7) && ($xxx == 1))
            die ("Cvs harus dibatasi koma atau titik-koma");
        }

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

          if ($test[0][1]=='gl_ap_ar')
          {
            // Cek company
            $rs = $base->dbQuery("Select * from company where cocode='{$test[0][2]}'");
            if (!$rs->EOF)
              $data[$test[0][1]]['coid'] = $rs->fields['coid'];
            else
            {
              $msg = "Supplier Tidak ada :".$test[0][2];
              $ok  = false;
            }            

            // Cek COAID
            $data[$test[0][1]]['coaid'] = $coaid_liab;
            if ($data[$test[0][1]]['coaid']==0)
            {
              $msg .= "<br>Default V_LIABILITY_ACCT tidak ada";
              $ok  = false;
            }
            $data[$test[0][1]]['myamount_curr'] = $data[$test[0][1]]['myamount'];
            $data[$test[0][1]]['mytype']   = 1;
            $data[$test[0][1]]['mystatus'] = 4;
          }
          
          //pau: test input apa plus
          //if (($ok)&&($data[$test[0][1]]['myamount']<0))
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
          
          if ($ok)
          {
            // Insert gl_trans_detail
            $gl_det = array(
              'gltid'      => $gltid,
              'coaid'      => $data[$test[0][1]]['coaid'],              
              'debet'      => ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']),              
              'credit'     => ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0),              
              'create_id'  => $data[$test[0][1]]['create_id'],              
              'modify_id'  => $data[$test[0][1]]['modify_id'],              
              'detailnote' => 'Migrasi : '.$data[$test[0][1]]['mynote'].'Doc : '.$data[$test[0][1]]['doc'],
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
      // Insert gl_trans_detail Liabilities
      if ($ok) 
      {
        $gl_det = array(
          'gltid'      => $gltid,
          'coaid'      => $base->dbGetOne("select setup_link from global_setup 
          where setup_group='accounting_coa_mapping' and setup_value='Migrasi Liabilities'"),              
          'debet'      => $jml_kredit,              
          'credit'     => $jml_debet,              
          'create_id'  => $_SESSION['userdata']->pid,              
          'modify_id'  => $_SESSION['userdata']->pid,              
          'detailnote' => 'Migrasi Data A/P',
        );
        $sql = "select * from gl_transdetail where 1=2";
        $rs  = $base->dbQuery($sql);
        $sql = $base->db->getInsertSql($rs,$gl_det);
        $ok  = $base->dbQuery($sql);
      }
      else
      {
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

  
#========================BRAWIJAYA ONLY


  function sub_list_payment ($base) {/*{{{*/
	//start dikdik
	$tpl    = $base->_get_tpl('list_finance_ap_payment.html');
    $tpl->defineDynamicBlock(array('row'));    
	$startdate = $this->get_var('startdate',date('d-m-Y'));
	$enddate = $this->get_var('enddate',date('d-m-Y'));
	#if($_SESSION['userdata']->pid=='1') $base->db->debug =true;
	$kgiro			= strtoupper ($this->get_var('kode'));
	$sup			= $this->get_var('supplier');
	$pay			= $this->get_var('pay');
	$filt			= $this->get_var('filter');
	
	if ($filt == 1){
		$filter		= "AND a.glstatus ='1'";
	}elseif ($filt ==2){
		$filter		= "AND a.glstatus ='2'";
	}elseif ($filt ==3){
		$filter		= "AND a.glstatus ='3'";
	}elseif ($filt ==4){
		$filter		= "AND a.glstatus ='4'";		
	}else{
		$filter		= "";
	}

	if ($kgiro !=""){$a		= "AND  UPPER (get_payment_type(a.other_id)) like '%$kgiro%'";}
	if ($sup != ""){ $b		= "AND LOWER(c.nama_supp) like lower('%$sup%')"; }
	if ($pay !=""){  $c		= "AND a.reff_code  = '$pay'"; }	
	
	
		
	$sql		= "select c.nama_supp AS coname,
			  a.reff_code as kode,
			  Date(a.trans_date) as cbidate,
			  get_payment_type(a.other_id) as paytype,
			  a.other_text,
			  '<div align=right >' ||
			  format_money(aa.credit) || '</div>' as amount, 
			  get_list_status('list_payment' ,a.glstatus
,'?mod=finance_ap&cmd=input_payment&__submenu=6&cbiid='||a.gltid||'&cbistatus='||a.glstatus||'&TMV3=c85961e1a92638fe0a8602255173c481'),
			  a.gltid
			  from gl_trans a
			  JOIN gl_transdetail aa ON (aa.gltid=a.gltid AND aa.gttid_type=3)
			  left join mst_supplier c on c.coid=a.coid
			  left join company0 d on d.coid=a.reff_id
			  where 
			  a.gttid =28
			  $a
			  $b
			  $c
			  $filter
			  AND Date(a.trans_date) BETWEEN '$startdate' AND '$enddate'
			  ";
	
    if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=list_payment";
    }
    $link .= $add_link;

    global $QUERY_STRING;
    $QUERY_STRING = $link;  
      
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false;
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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

    if ($rs->recordCount()<1)
    {
      $tpl->assign('row','<tr><td colspan="11" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
    }
    
    $no=1*$arr['row']*$base->kcfg['maxnum'];


    while (!$rs->EOF)
    {
	            
      $tpl->assignDynamic('row', array(
        'VNO'        => ++$no,
        'VSUPP'      => $rs->fields['coname'],
        'VPAY'       => $rs->fields['kode'],
        'VDATE'      => $rs->fields['cbidate'],
        'VPAYT'      => $rs->fields['paytype'],
        'VKODE'      => $rs->fields['other_text'],
        'VAM'     	 => $rs->fields['amount'],
        'VSTAT'    	 => $rs->fields['get_list_status'],
        'VGLTID'     => $rs->fields['gltid'],
      ));
	$tpl->parseConcatDynamic('row');
	$rs->movenext();
    }


    $tpl->assign(array(
			'TITLE'					=> 'A/P Purchasing Payment',
			'KODE GIRO'				=> $base->getLang("Kode Giro / Transfer"),
			'PERIODA'				=> $base->getLang("Perioda"),
			'PAYMENT#'				=> 'Payment #',
			'STATUS'				=> $base->getLang("Status"),
			'SUPPLIER'				=> $base->getLang("Supplier"),
			'TGLS'					=> $startdate,
			'TGLE'					=> $enddate,
			'Tampil'				=> $base->getLang("Tampil"),
			'NO'					=> $base->getLang("NO"),
			'SUPVALUE'				=> $this->get_var('supplier'),
			'GIROVALUE'				=> $this->get_var('kode'),
			'PAYVVALUE'				=> $this->get_var('pay'),
			'PAYCODE'				=> $base->getLang("PAYCODE"),
			'DATE'					=> $base->getLang("DATE"),
			'AMOUNT'				=> $base->getLang("AMOUNT"),
			'PAYTYPE'				=> $base->getLang("PAYTYPE"),
			'ACTION'				=> "?mod=finance_ap&cmd=list_payment&".MYSID,			
		 
        ));
	
    $this->tpl = $tpl;
	//end dikdik
	}




  function sub_list_payment__ ($base)/*{{{*/
  {
    loadclass('modules.payment');
    $app = new payment($base,'_dummy');
    $app->sub_list_payment($base,'finance_ap');
    $this->tpl = $app->tpl;
  }/*}}}*/
  
  function sub_input_payment ($base)/*{{{*/
  {
    loadclass('modules.payment');
    $app = new payment($base,'_dummy');
    $app->sub_input_payment($base,'finance_ap');
    $this->tpl = $app->tpl;
  }/*}}}*/


  function sub_list_payment_detail ($base)/*{{{*/
  {

		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=register_penomoran_excel.xls');
			$tpl    = $base->_get_tpl('list_finance_ap_payment_xls.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
		$tpl    = $base->_get_tpl('list_finance_ap_payment_detail.html');
		}
	if($_SESSION['userdata']->pid=='1') $base->db->debug =true;
    $tpl->defineDynamicBlock(array('row'));    
	$startdate = $this->get_var('startdate',date('d-m-Y'));
	$enddate = $this->get_var('enddate',date('d-m-Y'));
	
	$supplier		= strtoupper ($this->get_var('supplier'));
	$kodeap			= $this->get_var('kode');
	$payment		= $this->get_var('pay');
	$suppinv		= $this->get_var('suppinv');
	
//	echo $supplier."<br>".$kodeap."<br>".$payment."<br>".$suppinv."<br>";
  
  

	if ($supplier !=""){$a		= "AND  UPPER (c.nama_supp) like '%$supplier%'";}
	if ($payment != ""){ $b		= "AND a.reff_code = '$payment'"; }
	if ($kodeap !=""){  $c		= "AND a.other_code  = '$kodeap'"; }	
	if ($suppinv !=""){  $d		= "AND a.other_text   = '$suppinv'"; }	

  
	$filt			= $this->get_var('filter');	
	if ($filt == 1){
		$filter		= "AND ab.glstatus ='1'";
	}elseif ($filt ==2){
		$filter		= "AND ab.glstatus ='2'";
	}elseif ($filt ==3){
		$filter		= "AND ab.glstatus ='3'";
	}elseif ($filt ==4){
		$filter		= "AND ab.glstatus ='4'";		
	}elseif ($filt == -1){
		$filter		= "AND ab.glstatus <> -1";		
	}else{
		$filter		= "";
	}
  
  $sql		= "SELECT c.nama_supp AS coname,
    a.reff_code as kode,
        DATE(a.trans_date) AS cbidate,
        get_payment_type(ab.other_id) as paytype,
	ab.other_text,
        a.other_code AS apcode,
        a.other_text AS ref_text,
      '<div align=''right'' >' ||
      format_money(a.debet-a.credit) || '</div>' as amount,
      get_list_status('list_payment',ab.glstatus,'?mod=finance_ap&cmd=input_payment&__submenu=6&cbiid='||a.gltid||'&cbistatus='||ab.glstatus||'&TMV3=088fbe08c8e367873a4a597cf6ce2f83'),
      a.gltid        
    FROM (SELECT * FROM gl_transdetail aaa WHERE aaa.gttid=28) a
        JOIN gl_trans ab ON (a.gltid=ab.gltid)
    JOIN mst_supplier c ON (a.coid=c.coid AND c.coaid_ap=a.coaid)
      $filter 
	  $a $b $c $d
	  AND DATE(a.trans_date) BETWEEN DATE('$startdate') AND DATE('$enddate')";
      
    if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=list_payment_detail";
    }
    $link .= $add_link;

    global $QUERY_STRING;
    $QUERY_STRING = $link;  
      
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false;
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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

    if ($rs->recordCount()<1)
    {
      $tpl->assign('row','<tr><td colspan="11" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
    }
    
    $no=1*$arr['row']*$base->kcfg['maxnum'];


    while (!$rs->EOF)
    {
	            
      $tpl->assignDynamic('row', array(
        'VNO'        => ++$no,
        'VSUPP'      => $rs->fields['coname'],
        'VPAY'       => $rs->fields['kode'],
        'VDATE'      => $rs->fields['cbidate'],
        'VPAYT'      => $rs->fields['paytype'],
        'VKODE'      => $rs->fields['other_text'],
        'VSUPPINV'   => $rs->fields['ref_text'],
        'VAPC'     	 => $rs->fields['apcode'],
        'VAM'     	 => $rs->fields['amount'],
        'VSTAT'    	 => $rs->fields['get_list_status'],
      ));
	$tpl->parseConcatDynamic('row');
	$rs->movenext();
    }

	$tpl->assign(array(
			'TITLE'					=> 'A/P Purchasing Payment Detail',
			'KODE GIRO'				=> $base->getLang("Kode Giro / Transfer"),
			'AP'					=> $base->getLang("A/P #"),
			'SUPPLIER INVOICE'		=> $base->getLang("Supplier Invoice"),
			'PERIODA'				=> $base->getLang("Perioda"),
			'PAYMENT#'				=> 'Payment #',
			'STATUS'				=> $base->getLang("Status"),
			'SUPPLIER'				=> $base->getLang("Supplier"),
			'TGLS'					=> $startdate,
			'TGLE'					=> $enddate,
			'Tampil'				=> $base->getLang("Tampil"),
			'NO'					=> $base->getLang("NO"),
			'SUPVALUE'				=> $this->get_var('supplier'),
			'PAYVVALUE'				=> $this->get_var('pay'),
			'PAYCODE'				=> $base->getLang("PAYCODE"),
			'SUPPINV'				=> $this->get_var('suppinv'),
			'APVALUE'				=> $this->get_var('kode'),
			'DATE'					=> $base->getLang("DATE"),
			'AMOUNT'				=> $base->getLang("AMOUNT"),
			'PAYTYPE'				=> $base->getLang("PAYTYPE"),
			'ACTION'				=> "?mod=finance_ap&cmd=list_payment_detail&".MYSID,			
		 
        ));

    $this->tpl = $tpl;		
  }/*}}}*/


  function sub_list_payment_detail_jadul ($base)/*{{{*/
  {
    loadclass('modules.payment');
    $app = new payment($base,'_dummy');
    $app->sub_list_payment_detail($base,'finance_ap');
    $this->tpl = $app->tpl;
  }/*}}}*/
  
  
  function sub_ap_report_list($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("ap_report_list.html");
    
    $tpl->assign(array(
			'DISPLAY'				=> '',
          'IMG'=>'images/hotel_flow.png',
          'SID' => MYSID,
		 
        ));
		
    $this->tpl =& $tpl;
  }/*}}}*/

//------------------------------------------------------

function sub_ap_doctor_settlement_report ($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('ap_doctor_settlement_report.html');

    $org_sdate = $this->get_var('sdate',date('d-m-Y'));
    $org_edate = $this->get_var('edate',date('d-m-Y'));
    $show_all = $this->get_var('show_all','');
    
    loadclass('dateparse');  
    
    $dp = new dateparse;

    $sdate = $dp->iddate2isodate($org_sdate);
    $edate = $dp->iddate2isodate($org_edate);
    
    $coaid_ap_doctor=4441;
	
				
    //daftar doctor
    $doc_id = $this->get_var('doc_id', 0);
    $doc_id_org = $doc_id;
    
		$sql	= "	SELECT UPPER(name_real),pid FROM person 
							WHERE 	is_doctor = true ";
		$sql .= "ORDER BY UPPER(name_real)";
    $rs2   = $base->dbQuery($sql);
    
    $search_doctor = 'ALL';
    
    if ($doc_id <> 0)
    {
      $search_doctor = $base->dbGetOne("SELECT UPPER(name_real) FROM person WHERE pid=$doc_id");
    }
		
    $tplr =&$tpl->defineDynamicBlock('row');
    $tpla =&$tplr->defineDynamicBlock('anak');

    //isi parameter, kosong bila excell
    if ($this->get_var('xls') == '')
    {
      $tpl_param = $base->_get_tpl('ap_doctor_settlement_rep_param.html');
      $tpl_param->assign(array(
        'MOD' => $this->get_var('mod'),
        'sdate' => $org_sdate,
        'edate' => $org_edate,
        'CMD' => 'ap_doctor_settlement_report',
        'doc_id' => $rs2->getMenu2('doc_id', $doc_id, true, false),
        'SHOW_ALL'  => $show_all,
      ));

      
      $tpl->assign('PARAM',$tpl_param,'template');
    }
    else //xls
    {
      $tpl->assign('PARAM','');   
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.'filename=ap_doctor_settlement_report_'.$sdate.'-'.$edate.'.xls');
    }
  
    $addsql = " AND DATE(a.apdate) BETWEEN '{$sdate}' AND '{$edate}'";
		$addsql_beginning = " AND DATE(a.apdate)<'{$sdate}'";
		$addsql_ending = " AND DATE(a.apdate)<='{$edate}'";
		
		$addsql2 = " AND DATE(aa.cbidate) BETWEEN '{$sdate}' AND '{$edate}'";
		$addsql_beginning2 = " AND DATE(aa.cbidate)<'{$sdate}'";
		$addsql_ending2 = " AND DATE(aa.cbidate)<='{$edate}'";
		
    
    $addsql .= $doc_id==0 ? "" : " AND a.pid={$doc_id}";
    $addsql_beginning .= $doc_id==0 ? "" : " AND a.pid={$doc_id}";
    $addsql_ending .= $doc_id==0 ? "" : " AND a.pid={$doc_id}";
    
    $addsql2 .= $doc_id==0 ? "" : " AND aa.ref_id={$doc_id}";
    $addsql_beginning2 .= $doc_id==0 ? "" : " AND aa.ref_id={$doc_id}";
    $addsql_ending2 .= $doc_id==0 ? "" : " AND aa.ref_id={$doc_id}";
			
    if ($show_all=='')
    {
      $addsql .= "";
    }
    else
    {
      $addsql .= " AND round((gaa.myamount-COALESCE(allp.paid,0))) <> 0";
    }

    
    //cari beginigng balance
    
    //$base->db->debug = true;
  
  $sql=  "select ww.pid,sum(ww.jumlah_ap - ww.jumlah_payment) as beginbal from
  (
       select b.pid,sum(a.amount) as jumlah_ap, 0 as jumlah_payment
       from ap_medical_service a, person b
       where a.pid = b.pid {$addsql_beginning} group by b.pid
       UNION ALL
       select cc.pid, 0 as jumlah_ap, sum(dd.amount) as jumlah_payment
       from cashbank_inout aa
       join cashbank_inoutdetail bb on (aa.cbiid=bb.cbiid)
       join person cc on (aa.ref_id=cc.pid)
       join ap_medical_service dd on (dd.amsid=bb.ref_id)
       where  aa.cbitype=4 {$addsql_beginning2} 
       group by cc.pid
  ) ww  group by ww.pid";
    
   
    
    //masukin ke array
    $rs = $base->dbquery($sql);
    
     //$base->db->debug = false;
    
    $arr_begin = array();
    $beginning_balance = 0;
    
    while (!$rs->EOF)
    {
      $arr_begin[$rs->fields['pid']] = $rs->fields['beginbal'];
      $beginning_balance += $rs->fields['baginbal'];
      
      $rs->moveNext();
    }

		
		$begin_manual_ap_doctor='';
		
				
		//jika 
    if ($doc_id_org==0 )
    {
	     // jurnal manual ap_doctor
	    $sql  = "  SELECT SUM(a.debet-a.credit) AS myamount
	      					FROM gl_transdetail a, gl_trans b  
								 WHERE 	a.gltid = b.gltid 
								     AND b.gttid=1
								     AND a.coaid=$coaid_ap_doctor
								     AND DATE(b.trans_date) < '$sdate' ";
								     
											
			$begin_manual_ap_journal = $base->dbGetOne($sql);
			
			if ($begin_manual_ap_journal != '') $beginning_balance += $begin_manual_ap_journal;
    }
		
		
		//print ALL TOTAL
    $tpl->assignDynamic('row', array(
        //'coname'      => $search_company,
        //'anak' => $tpla,
        'coname'      => '',
        'apcode'      => '',
        'total_coname'      => 'BEGINNING BALANCE ALL ',
        'jml_myamount'=> '',
				'no'					=>	'',
				'ref_text'		=>	'',
				'mydate'			=>	'',
				'duedate'			=>	'',
				'myamount'		=>	'',
				'saldo'				=>	'',
        'jml_up0'     => ($xls)?$beginning_balance:$this->format_money($base,$beginning_balance),        
    ));
    $tpl->parseConcatDynamic('row');
		$tpla->emptyParsedPage();
		$tpl->assign('anak','');
    
    //original       
          
      
      $sql = "select * from
  (
       select 0 as urut,'A/P CREATED' as ref_text, b.pid as doc_id,b.name_real as doc_name,
              to_char(a.apdate,'yyyy-mm') as mydate,sum(a.amount) as myamount
       from ap_medical_service a, person b
       where a.apdate between '$sdate' AND '$edate' and a.pid = b.pid 
       {$addsql}
       group by b.pid,b.name_real,to_char(a.apdate,'yyyy-mm')
       UNION ALL
       select 1 as urut,'PAYMENT A/P' as ref_text,cc.pid as doc_id,cc.name_real as doc_name,to_char(aa.cbidate,'yyyy-mm') as mydate,
       -1*sum(dd.amount) as myamount
       from cashbank_inout aa
       join cashbank_inoutdetail bb on (aa.cbiid=bb.cbiid)
       join person cc on (aa.ref_id=cc.pid)
       join ap_medical_service dd on (dd.amsid=bb.ref_id)
       where  aa.cbitype=4 and date(aa.cbidate) between '$sdate' AND '$edate'
       {$addsql2}
       group by cc.pid,cc.name_real,to_char(aa.cbidate,'yyyy-mm')
     ) ww order by doc_name,mydate,urut";



    //bila tidakada perintah jangan dulu run ..
    if ($this->get_var('submit') == '')
    {
      $sql = "select false where false";
    }
    $rs   = $base->dbQuery($sql);

    $no = 0;


    $ada = false;
    
    while(!$rs->EOF)
    {
      $doc_id = $rs->fields['doc_id'];
      $doc_name = $rs->fields['doc_name'];
			$saldo = 0;
			$ttl_myamount  = 0;
      
      #$jml  = array(0,0,0,0);
      $anak_printed = false;      

      //print SUB TOTAL
      $tplr->assignDynamic('anak', array(
        'no'      => '',
        'coname'  => '',
        'apcode'      => '',
        'ref_text'=> '',
        'mydate'  => '',
        'duedate' => '',
        'myamount'=> '',
        'saldo'		=>	'',
        'up0'     => ($xls)?$up0:$this->format_money($base,$up0),          
      ));
      $tplr->parseConcatDynamic('anak');

      $tpl->assignDynamic('row', array(
          'coname'      => '',
          'apcode'      => '',
          'total_coname'      => 'BEGINNING BALANCE '. $doc_name,
          'jml_myamount'=> '',
          'no'					=>	'',
          'ref_text'		=>	'',
          'mydate'			=>	'',
          'duedate'			=>	'',
          'myamount'		=>	'',
          'saldo'				=>	'',
          'jml_up0'     => ($xls)?$arr_begin[$coid]:$this->format_money($base,$arr_begin[$doc_id]),        
      ));
      $tpl->parseConcatDynamic('row');
      $tpla->emptyParsedPage();
      $mysaldo = $arr_begin[$doc_id];


      while(!$rs->EOF && $doc_id==$rs->fields['doc_id'])
      {
        
        if ($rs->fields['myamount'] < 0)
        {
          //echo "TESTAH: OKOK {$rs->fields['myamount']}<br>\r\n";
        }
        $ada = true;
      
				$myamount = $rs->fields['myamount'];
				$saldo += $myamount;
        $mysaldo += $myamount;
				$ttl_myamount +=  $myamount;

        $tplr->assignDynamic('anak', array(
          'no'      => ++$i,
          'coname'  => $rs->fields['doc_name'],
          'apcode'  => $rs->fields['apcode'],
          'ref_text'=> $rs->fields['ref_text'],
          'mydate'  => $rs->fields['mydate'],
          'duedate' => $rs->fields['duedate'],
          'myamount'=> ($xls)?$myamount:$this->format_money($base,$myamount),
					'saldo'		=>	($xls)?$saldo:$this->format_money($base,$mysaldo),
          // UQ add 0
          'up0'     => ($xls)?$up0:$this->format_money($base,$up0),          
        ));
        #$jml[0] += $rs->fields['myamount'];
        #$jml[1] += $up1;
				
        $rs->moveNext();
        $tplr->parseConcatDynamic('anak');
				$anak_printed = true;
      }
			// Dadan: anaknya ga dicetak, jadi totalnya ga usah diitung alias dilewat aza.
			if(!$anak_printed)
        continue;
			
      /*$total[0] += $jml[0];
      $total[5] += $jml[5];*/

            
      $tpl->assignDynamic('row', array(
        'total_coname'      => 'ENDING BALANCE '.$doc_name,
        'coname'      => '',
        'apcode'      => '',
        'jml_myamount'=> ($xls)?$ttl_myamount:$this->format_money($base,$ttl_myamount),
        'jml_up0'     => ($xls)?$saldo:$this->format_money($base,$mysaldo),        
      ));
      $tpl->parseConcatDynamic('row');
      $tpla->emptyParsedPage();
    }
    
    $manual_ap_journal=0;
    
       
    //jika coaid_ap ada dan company tidak didefinisikan maka ambil jurnal manualnya
    if ($doc_id_org==0 )
    {
	     // jurnal manual ap
	    $sql  = "  SELECT SUM(a.debet-a.credit) AS myamount
	      					FROM gl_transdetail a, gl_trans b  
								 WHERE 	a.gltid = b.gltid 
								     AND b.gttid=1
								     AND a.coaid=$coaid_ap_doctor   
								     AND (DATE(b.trans_date) between '$sdate' AND '$edate') ";
											
			$manual_ap_journal = $base->dbGetOne($sql);
			
			
    }
    
    //print MANUAL JURNAL AP
	    $tpl->Assign(array(
	      'manual_journal'  => ($xls)?$manual_ap_journal:$this->format_money($base,$manual_ap_journal),        
	      
	          ));
    
    					
		// ending balance all
		$sql=  "select sum(ww.jumlah_ap - ww.jumlah_payment) as ending from
  (
       select b.pid,sum(a.amount) as jumlah_ap, 0 as jumlah_payment
       from ap_medical_service a, person b
       where a.pid = b.pid {$addsql_ending} group by b.pid
       UNION ALL
       select cc.pid, 0 as jumlah_ap, sum(dd.amount) as jumlah_payment
       from cashbank_inout aa
       join cashbank_inoutdetail bb on (aa.cbiid=bb.cbiid)
       join person cc on (aa.ref_id=cc.pid)
       join ap_medical_service dd on (dd.amsid=bb.ref_id)
       where  aa.cbitype=4 {$addsql_ending2}
       group by cc.pid
  ) ww ";
							
		$ending_balance = $base->dbGetOne($sql);
		
		if ($begin_manual_ap_journal != '') $ending_balance += $begin_manual_ap_journal;
		
		//kalo manual jurnal diitung tambain ke ending balance
		$ending_balance += $manual_ap_journal;
		
				
		//print ENDING BALANCE
    $tpl->Assign(array(
      'ending_balance'  => ($xls)?$ending_balance:$this->format_money($base,$ending_balance),        
      
          ));

    $this->tpl = $tpl;		
    
        
    // add by UQ
    if (!$ada)
        $tpl->assign('row','');


    $tpl->assign(array(
        'TITLE' => 'A/P',
    ));
    $this->tpl = $tpl;
  }/*}}}*/
  //braw ok
  
  function sub_report_share_dokter($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('report_share_dokter.html');

    $org_sdate = $this->get_var('sdate',date('d-m-Y'));
    $org_edate = $this->get_var('edate',date('d-m-Y'));
    $show_all = $this->get_var('show_all','');
    
    $is_inpatient = $this->get_var('is_inpatient');
    
    

    if ($this->get_var('xls') == '')
    {
      //daftar doctor
      $doc_id = $this->get_var('doc_id');
      
  		$sql	= "	SELECT UPPER(name_real),pid FROM person 
  							WHERE is_doctor = true ";
  		$sql .= "ORDER BY UPPER(name_real)";
      $rs2   = $base->dbQuery($sql);
      
      //pasient type
      $sql = "SELECT 'Inpatient', 't' UNION SELECT 'Outpatient', 'f'";
      $rs3 = $base->dbQuery($sql);
      
      $tpl_param = $base->_get_tpl('report_share_dokter_param.html');
      $tpl_param->assign(array(
        'MOD' => 'finance_ap',
        'MOD_XLS' => 'finance_ap_noheader',
        'sdate' => $org_sdate,
        'edate' => $org_edate,
        'CMD' => 'report_share_dokter',
        'doc_id' => $rs2->getMenu2('doc_id', $doc_id, true, false),
        'SHOW_ALL'  => $show_all,
        'VPASIEN_TYPE'  => $rs3->getMenu2('is_inpatient', $is_inpatient, true, false),
      ));

      
      $tpl->assign('PARAM',$tpl_param,'template');
    }
    else //xls
    {  
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.'filename=ap_doctor_share_report_'.$sdate.'-'.$edate.'.xls');
      $tpl->assign('PARAM','');
      $this->no_format_money = true;
    }
    
    $tpl->defineDynamicBlock('row');
    
    loadclass('dateparse');  
    $dp = new dateparse;
    $sdate = $dp->iddate2isodate($org_sdate);
    $edate = $dp->iddate2isodate($org_edate);
    $tpl->assign(array(
      'sdate' => $org_sdate,
      'edate' => $org_edate,
    ));
    
    
    
    $addsql = " AND DATE(a.cbidate) BETWEEN '{$org_sdate}' AND '{$org_edate}'";
    $addsql .= ($doc_id != "")? " AND g.pid=".$doc_id : "";
    $addsql .= ($is_inpatient != "") ? " AND c.is_inpatient='{$is_inpatient}'" : "";
    
    $sql = "SELECT g.name_real as dokter, DATE(a.cbidate) as cbidate, c.no_reg, d.name_real as pasien, b.debet as bruto
              ,(COALESCE(a.pph,0)/(COALESCE(cc.amount_gross_total,0)+COALESCE(bb.addless_ap,0)))*b.debet as pph
              ,(CASE WHEN h.pay_type=2 THEN 0.025 * e.amount_gross ELSE 0 END) as pot_cc
            FROM cashbank_inout a
            LEFT JOIN (SELECT bb.cbiid, SUM(CASE WHEN bb.cbid_type=2 THEN bb.debet-bb.credit ELSE 0 END) AS addless_ap,
            		SUM(CASE WHEN bb.cbid_type=3 THEN bb.debet-bb.credit ELSE 0 END) AS cc_amount
            	FROM cashbank_inoutdetail bb 
                WHERE bb.ref_id < 0  AND cbid_type IN (2,3)
                GROUP BY bb.cbiid ) bb ON (bb.cbiid=a.cbiid)
            JOIN (SELECT bc.cbiid, SUM(ac.amount_gross) as amount_gross_total
            	FROM ap_medical_service ac, cashbank_inoutdetail bc
                WHERE ac.amsid=bc.ref_id GROUP BY bc.cbiid) cc ON cc.cbiid=a.cbiid, 
             cashbank_inoutdetail b, regpatient c
            , person d, ap_medical_service e, bill_patient f
            LEFT JOIN bill_patient_payment h ON (h.bpid=f.bpid AND h.pay_type=2)
            , person g
            WHERE a.cbiid=b.cbiid AND e.amsid=b.ref_id AND e.bpid=f.bpid 
            	AND f.regpid=c.regpid AND c.pid=d.pid AND b.cbid_type IS NULL
                AND a.ref_id=g.pid {$addsql}
            ORDER BY a.cbidate, g.name_real, d.name_real";
    
    if($this->get_var('xls') != '')
    {
      $rs = $base->dbQuery($sql);
      $tpl->assign('PREVNEXT','');
    }
    else
    {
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
    }
    
    
    $no = $this->get_var('row')*$base->kcfg['maxnum'];
    while(!$rs->EOF)
    {
      $potongan = $rs->fields['pph'] + $rs->fields['pot_cc'] + $rs->fields['lain'];
      $netto = $rs->fields['bruto'] - $potongan;
      $tpl->assignDynamic('row', array(
        'VNO' => ++$i,
        'VDOKTER' => $rs->fields['dokter'],
        'VTANGGAL'  => $dp->isodate2date($rs->fields['cbidate']),
        'VNOREG'  => $rs->fields['no_reg'],
        'VNAMA_PASIEN'  => $rs->fields['pasien'],
        'VBRUTO'  => $this->format_money($base, $rs->fields['bruto']),
        'VPAJAK'  => $this->format_money($base, $rs->fields['pph']),
        'VLAIN' => $this->format_money($base, $rs->fields['lain']),
        'VCC' => $this->format_money($base, $rs->fields['pot_cc']),
        'VNETTO'  => $this->format_money($base, $netto),
      ));
      $tpl->parseConcatDynamic('row');
      $tbruto += $rs->fields['bruto'];
      $tpajak += $rs->fields['pph'];
      $tcc += $rs->fields['pot_cc'];
      $tlain = $rs->fields['lain'];
      $tnetto += $netto;
      $rs->moveNext();
    }
    
    $tpl->assign(array(
        'VTBRUTO'  => $this->format_money($base, $tbruto),
        'VTPAJAK'  => $this->format_money($base, $tpajak),
        'VTLAIN' => $this->format_money($base, $tlain),
        'VTCC' => $this->format_money($base, $tcc),
        'VTNETTO'  => $this->format_money($base, $tnetto),
    ));
    
    $this->tpl = $tpl;
  }/*}}}*/
  
function sub_manual_jurnal_ap ($base)/*{{{*/
  {
    //$base->db->debug=true;
    /*echo "<pre>";
    var_dump($this->P);
    var_dump($this->Q);
    echo "</pre>";*/
    $tpl = $base->_get_tpl('accounting_manual_jurnal_ap.html');
    $tpl->defineDynamicBlock(array('row','approval'));
    $tpl->assign('approval','');
    $tpl->assign('WHO','Supplier');
    
    //automisasi ppn dan pph ================
    $cbx_ppn = $this->get_var("cbx_ppn");
    $cbx_pph = $this->get_var("cbx_pph");
    $persenpph = $this->get_var("persenpph");
    $pphnominal = $this->get_var('pphnominal');
    $cbpox = $this->get_var("cbpox","t");
    $sqlx = "SELECT 'Dengan Referensi','t' UNION ALL SELECT 'Tanpa Referensi','f' ";
    $rsx = $base->dbquery($sqlx);
    $cb_pox = $rsx->getMenu2('cbpox',$cbpox,false,false,true,' onchange="gantiref(this.value);" id="cbpox" ');
    $tpl->assign(array(
    'CBPOX' => $cb_pox,
    'REFERENCE_TEXT' => $this->get_var('reference_text'),
    'DREF_TEXT'      => ($cbpox=='t')? 'none' : '',
    'DREF'           => ($cbpox=='t')? '' : 'none',
    ));
    //=======================================
    if($cbpox=='t')
        $valref = $this->get_var('reference');
    else
        $valref = $this->get_var('reference_text');
    
    $val = array();
    $val['ERR']   = '';
    $val['gltid'] = $this->get_var('gltid');
    if ($val['gltid'] == '') //ADD
    {
      $val['trans_date'] = $this->get_var('trans_date',date('d-m-Y'));
      $val['mydate'] = $this->get_var('mydate',date('d-m-Y'));
      $val['duedate'] = $this->get_var('duedate',date('d-m-Y'));
      $val['tgl_faktur'] = $this->get_var('tgl_faktur',date('d-m-Y'));
      $val['sentdate'] = $this->get_var('sentdate',date('d-m-Y'));
      $val['EDATE']      = date('d-m-Y');
      if($cbpox=='t')
        $val['DESC']       = $this->get_var('description').' '.$this->get_var('reference');
      else
        $val['DESC']       = $this->get_var('description').' '.$this->get_var('reference_text');
	  $val['DESCC']       = $this->get_var('description');
      $val['DTYPE']      = "Manual Journal";
      $val['gcid']       = $this->get_var('gcid',1);
	  
	  //echo "1$val[gtic]";
      $val['gcrid']      = $this->get_var('gcrid',1);
      $val['joid']       = $this->get_var('joid');
      $val['dcid']       = $this->get_var('dccid');
      $val['pid']       = $this->get_var('pid');
      $val['docid']      = '(new)';
      $val['cawid']      = $this->get_var('cawid');
      $val['joid']       = $this->get_var('joid',0);
      $val['faktur_pajak'] = $this->get_var('faktur_pajak');
      $val['bhide']      = '<!-- ';
      $val['ehide']      = ' --> ';
      $val['ALERT']      = '';
      //$iwenk: 061207
       $val['reference']      = $this->get_var('reference');
       if($cbpox=='t')
	       $val['idgl'] = $this->get_var('idgl');
       else
            $val['idgl'] = 0;
    }
    else //EDIT
    {
    }

    //currency
    $sql = "SELECT isocode||' '||description,gcid FROM gl_currency ORDER BY gcid";
    $rst = $base->dbquery($sql);
    $val['CURR'] = $rst->getMenu2('gcid',$val['gcid'],false,0,true,'onChange="frm.submit();"');

    //curr rate
    $sql = "SELECT format_money(xrate::numeric,5)||' ('||to_char(from_date,'DD-MM-YYYY')||' ... '||to_char(from_date,'DD-MM-YYYY')||')',gcrid,xrate FROM gl_curr_rate WHERE gcid={$val['gcid']}";
    $rst = $base->dbquery($sql);
    $val['CRATE'] = $rst->getMenu2('gcrid',$val['gcrid'],false,0,true);
    if ($val['gcid'] == 1)
    {
      $curr_rate = 1;
    }
    else
    {
      $tmpid = intval($val['gcrid']);
      $sql = "SELECT xrate FROM gl_curr_rate WHERE gcrid={$tmpid}";
      $curr_rate = floatval($base->dbGetOne($sql));
    }
    
    
    //Supplier
	$sql  = "SELECT nama_supp||'-'||kode_supp, coid FROM mst_supplier WHERE coid>0 ORDER BY nama_supp";
    $rskar  = $base->dbQuery($sql);
    /*$sql   = "select substr(a.coname,1,20) ||'...'||cocode,a.coid from company0 a WHERE a.is_supplier='t' ORDER BY lower(coname)";
    $rskar = $base->dbquery($sql);*/
	$val['SUPPLIER'] = $rskar->getMenu2('pid', $val['pid'], true, false,'class="textbox" id="pid" onChange="window.location.replace(\'?mod=finance_ap&cmd=manual_jurnal_ap&mystatus='.$mystatus.'&gaaid='.$gaaid.'&pid=\'+this.options[this.selectedIndex].value+\'&'.MYSID.'\')"');
    //$val['SUPPLIER'] = $rskar->getMenu2('pid',$val['pid'],true,0,true,"id=pid");

    //costcenter
    $sql  = "SELECT dcccode||' '||dccname,dccid FROM dept_cost_center ORDER BY dcccode";
    $rscc = $base->dbquery($sql);
    $val['ACC'] = $rscc->getMenu2('dccid',$val['dccid'],true,0,true);
    
    //bila save
    loadclass('dateparse');
    $sqlinput   = array();
    $trans_date = dateparse::iddate2isodate($val['trans_date']);
    $mydate = dateparse::iddate2isodate($val['mydate']);
    $duedate = dateparse::iddate2isodate($val['duedate']);
    $tgl_faktur = dateparse::iddate2isodate($val['tgl_faktur']);
    $sentdate = dateparse::iddate2isodate($val['sentdate']);
    $tmpval     = $val['cawid'] == 0 ? 'NULL' : $val['cawid'];
    $faktur_pajak = $val['faktur_pajak'] == 0 ? 'NULL' : $val['faktur_pajak'];
    //cari glstatus
    $sql        = "SELECT setup_value FROM global_setup WHERE setup_name='amount_must_approved' AND setup_group='accounting'";
    $min_amount = floatval($base->dbGetOne($sql));
    $sqlinput_trans = "INSERT INTO gl_trans (gttid,create_id,modify_id,glstatus,trans_date,description,cawid,gcid,curr_rate,recurring_note,coid,faktur_pajak) 
      VALUES (62,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",4,'$trans_date','{$val['DESC']}',{$tmpval},{$val['gcid']},$curr_rate,'{$valref}', ".$val['pid'].",'{$faktur_pajak}')";
    
    $sqlinput[] = $sqlinput_trans;

    //detail trans ....
    $dccid_detail  = $this->get_var('dccid_detail',array());
    $pid_detail  = $this->get_var('pid',0);

    $debet_detail  = $this->get_var('debet',array());
    $credit_detail = $this->get_var('credit',array());
    $debet_curr_detail  = $this->get_var('debet_curr',array());
    $credit_curr_detail = $this->get_var('credit_curr',array());
    $detailnote     = $this->get_var('detailnote',array());
    $no_reg_detail  = $this->get_var('no_reg_detail',array());
    $regpid_detail    = $this->get_var('regpid_detail',array());
    $coacode_detail = $this->get_var('coacode_detail',array());
    $numline        = count($coacode_detail);
    if ($numline == 0) $numline = 3;
    if ($this->get_var('addline') != '') $numline += 1;
    $save = $this->get_var('save');
    $totdeb = $totcre = 0;
    $error_msg = ''; //untuk check error
    //$isArExist = false;
    
    //hanya untuk baris debet di gl_trans_detail,gl_ap_ar
    $xcredit = 0;
    for ($i=0, $j=1;$i < $numline; $i++, $j++)
    {
      if ($val['gcid'] == 1) //local currency ...
      {
        $xdebet_curr = $xcredit_curr = 0;
        $xdebet = 0;//floatval($credit_detail[0]);
        $xcredit += floatval($credit_detail[$i]);
      }
      else
      {
        $xdebet = 0;//floatval($credit_detail[0] * $curr_rate);
        $xcredit += floatval($credit_detail[$i] * $curr_rate);
        $xdebet_curr = 0;//floatval($credit_detail[0]);
        $xcredit_curr += floatval($credit_detail[$i]);
      }
    }
    //jika diceklist ppn or pph maka tambahin debet credit=========
    $aslixcredit = $xcredit;
    if($cbx_ppn!=''){
        $xcredit = $aslixcredit+($aslixcredit*0.1);
        if ($val['gcid'] != 1){
            $xcredit_curr = $xcredit_curr + ($xcredit_curr*0.1);
        }
    }
    if($cbx_pph!=''){
        
        //$xcredit = $xcredit - ($aslixcredit*($persenpph/100));
        $xcredit = $xcredit - $pphnominal;
        if ($val['gcid'] != 1){
            //$xcredit_curr = $xcredit_curr - ($xcredit*($persenpph/100));
            $xcredit_curr = $xcredit_curr - $pphnominal;
        }
    }
    //=============================================================
    
    $xdccid = 'NULL';
    $xjoid = 'NULL';
    if ($joid_detail[0] != '' && $joid_detail[0] != 0)
    {
      $xjoid = $joid_detail[0];
    }
    //echo $pid_detail[0];
    $xpid = 'NULL';$myname='';
    if ($pid_detail != '' && $pid_detail != 0)
    {
      $xpid = $val['pid'];
      //$myname = str_replace("'"," ",$base->dbGetOne("SELECT code||'.'||name_real FROM person WHERE pid=$xpid"));
      $myname = str_replace("'"," ",$base->dbGetOne("SELECT cocode||'.'||substr(a.coname,1,20) FROM company0 a WHERE coid=$xpid"));
	  //echo "1$myname";
	  //die ('berhenti');
    }
    
    $gaaid=$base->dbGetOne("SELECT nextval('gl_ap_ar_gaaid_seq')");
	//$gltidd       = $base->dbGetOne("SELECT CURRVAL('gl_trans_gltid_seq')");
	$sup = $val['pid'];
	//echo "$gltidd<br>";
	//die('') ;
	if ($sup !=''){
	$default_coaid = $base->dbgetone("SELECT coaid_ap FROM mst_supplier WHERE coid='$sup' ");
	//$gaaidd=$base->dbGetOne("SELECT COALESCE(MAX(ref_id)+1,1)FROM gl_ap_ar");
	//echo "$default_coaid";
	}
	//echo "$gaaidd";
	//die('');
	$date = date('Y-m-d');
	
  // edited by hardi 06/05/2009 $xdebet_curr -> $xcredit_curr - udah dibalikin lagi 28/05/2009
    $sqlinput[] = "INSERT INTO gl_ap_ar (gaaid, mydate, duedate, coid, coaid, ref_id, mytype, myamount, payment_date, create_time, create_id, modify_time, modify_id, mystatus, gcid, ref_text,  curr_rate, myamount_curr,mynote,tgl_faktur,ar_ap_type,ap_ref_id,faktur_pajak) VALUES 
	($gaaid, '$trans_date', '$duedate', ".$val['pid'].", '$default_coaid', (SELECT COALESCE(MAX(ref_id)+1,1) FROM gl_ap_ar),1, ".$xcredit.", '$sentdate', now(), ".$_SESSION['userdata']->pid.", now(),".$_SESSION['userdata']->pid.", 4, 1,'{$valref}', $curr_rate, $xcredit_curr,'{$val['DESCC']}','{$tgl_faktur}',62,'{$val['idgl']}','{$faktur_pajak}')";          
	
    $sqlinput[] = "INSERT INTO gl_transdetail 
    (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,reff_id,dccid,detailnote,gttid,coid, other_text, reff_date, trans_date) VALUES 
    (currval('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$default_coaid,$xdebet,$xcredit,$xdebet_curr,$xcredit_curr,$xpid,$xdccid,'Manual Jurnal Ap',62,".$this->get_var('pid').",'".$valref."','".$this->get_var('duedate')."','".$trans_date."')";
             
    /*print('<pre>');
    print_r($sqlinput);
    print('</pre>');*/
    
    for ($i=0, $j=1;$i < $numline; $i++, $j++)
    {
      $jsmap .= "tmp[$i] = $i;\r\n";
      $totdeb += $debet_detail[$i];
      $totcre += $credit_detail[$i];
      unset($val2);
      $val2 = array();
      $rscc->moveFirst();
      $val2['CC'] = $rscc->getMenu2("dccid_detail[$i]",$dccid_detail[$i],true,0,true);
      
      $rskar->moveFirst();
      $val2['supplier'] = $rskar->getMenu2("pid[$i]",$pid_detail[$i],true,0,true,"id=pid");
      
      //check1: coacode nya valid
      if ($coacode_detail[$i] != '')
      {
        //isi detailnote
        $sql = "SELECT coaname AS coa,coaid,
          default_account,period_reset 
          FROM gl_coa 
          WHERE is_valid='t' AND 
          coacode='".rtrim(str_replace('.','',$coacode_detail[$i]))."'";
        $rstd = $base->dbquery($sql);
        $val2['COANAME'] = $rstd->fields['coa'];
        $xcoaid = $rstd->fields['coaid'];
        if ($val2['COANAME'] == '')
        {
          $val2['COANAME'] = '(Invalid COA)';
          $error_msg .= "Baris $j: Kode COA {$coacode_detail[$i]} tidak ditemukan.\\n";
        }
        else
        {
          $val2['COANAME'] = '&nbsp;[<I>'.$val2['COANAME'].']</I>';
          //check5: bila coa WIP maka hrs ada jocode
          /*if ($rstd->fields['default_account'] == 'C_RECEIVABLE_ACCT')
          {
            $isArExist = true;            
            if ($pid_detail[$i] == '')
            {
              $error_msg .= "Baris $j: Manual Jurnal Ar harus ada kode Customernya.\\n";
            }
          }*/
          //check6: bila P/L acc. maka harus ada cost center
          if ($rstd->fields['period_reset'] == 't')
          {
            if ($dccid_detail[$i] == '')
            {
              $error_msg .= "Baris $j: P/L Account harus ada Cost Center nya.\\n";
            }
          }
        }
        
        //check3: yg diisi hrs salah satu dr debet atau credit
        /*if (floatval($debet_detail[$i]) != 0 && floatval($credit_detail[$i]) != 0)
        {
          $error_msg .= "Baris $j: Debet dan credit tidak bisa diisi keduanya sekaligus\\n";
        }*/
      }
      else //check2: bila jumlahnya ada nilainya maka coacode nya hrs ada
      {
        $val2['COANAME'] = '';
        if (floatval($debet_detail[$i]) != 0 || floatval($credit_detail[$i]) != 0)
        {
          $tval = floatval($debet_detail[$i]) + floatval($credit_detail[$i]);
          $error_msg .= "Baris $j: Kode COA untuk transaksi nilai $tval kosong\\n";
        }
      }

      //jocode dulu baru joid
      
     /* if ($regpid_detail[$i] != '') //check4:, jocode valid ga ...
      {
        $sql = "SELECT regpid FROM regpatient WHERE LOWER(no_reg)=LOWER('{$no_reg_detail[$i]}')";
        $regpid_detail[$i] = $base->dbGetOne($sql);
        if ($regpid_detail[$i] == '')
        {
          $error_msg .= "Baris $j: Kode Reg. Number {$no_reg_detail[$i]} tidak valid.\\n";
        }
      }
      else 
      {
        $regpid_detail[$i] = '';
      }
       
      /* //gamungkin ...
      elseif ($joid_detail[$i] != '')
      {
        $sql = "SELECT jocode FROM v_list_jo WHERE joid=".intval($joid_detail[$i]);
        $jocode_detail[$i] = $base->dbGetOne($sql);
      }
      */

      $tpl->assignDynamic('row', array(
        'GLTDID'  => $i,
        'DEB'     => number_format($debet_detail[$i],0,0,''),
        'CRE'     => number_format($credit_detail[$i],0,0,''),
        'DEBO'    => $debet_curr_detail[$i],
        'CREO'    => $credit_curr_detail[$i],
        'NO_REG'  => $regpid_detail[$i],
		'REGPID'  => $no_reg_detail[$i],
        'COA'     => $coacode_detail[$i],
        'JOID'    => $joid_detail[$i],
        'DESC'    => $detailnote[$i],
        'WHO'    => 'Supplier',
      ));

      if ($val['gcid'] == 1) //local currency ...
      {
        $xdebet_curr = $xcredit_curr = 0;
        $xdebet = floatval($credit_detail[$i]);
        $xcredit = 0;//floatval($credit_detail[$i]);
      }
      else
      {
        $xdebet = floatval($credit_detail[$i] * $curr_rate);
        $xcredit = 0;//floatval($credit_detail[$i] * $curr_rate);
        $xdebet_curr = floatval($credit_detail[$i]);
        $xcredit_curr = 0;//floatval($credit_detail[$i]);
      }
      
      $xdccid = 'NULL';
      if ($dccid_detail[$i] != '')
      {
        $xdccid = $dccid_detail[$i];
      }

      $xjoid = 'NULL';
      if ($joid_detail[$i] != '' && $joid_detail[$i] != 0)
      {
        $xjoid = $joid_detail[$i];
      }
      
      /*$xpid = 'NULL';$myname='';
      if ($pid_detail[$i] != '' && $pid_detail[$i] != 0)
      {
        $xpid = $val['pid'];
        //$myname = str_replace("'"," ",$base->dbGetOne("SELECT code||'.'||name_real FROM person WHERE pid=$xpid"));
        $myname = str_replace("'"," ",$base->dbGetOne("SELECT cocode||'.'||substr(a.coname,1,20) FROM company a WHERE coid=$xpid"));
      }*/
      //check8: nilai tidak ada yg minus
      if ($xdebet < 0 || $xcredit < 0 || $xdebet_curr < 0 || $xcredit_curr < 0)
      {
        $error_msg .= "Baris $j: Nilai tidak boleh minus.\\n";
      }
      
      if (($xdebet + $xcredit + $xdebet_curr + $xcredit_curr) > 0)
      {
                
        $sqlinput[] = "INSERT INTO gl_transdetail 
        (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,reff_id,dccid,detailnote, trans_date) VALUES 
        (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$xcoaid,$xdebet,$xcredit,$xdebet_curr,$xcredit_curr,$xpid,$xdccid,'Manual Jurnal AP $myname : ".str_replace("'"," ",$detailnote[$i])."','".$trans_date."')";
      }
     
      foreach ($val2 as $kk=>$vv)
      {
        $tpl->assignDynamic('row',strtoupper($kk),$vv);
      }

      $tpl->parseConcatDynamic('row');
    }
    
    //jika diceklist ppn or pph maka tambahin debet credit=========
    $coaid_aptax = $this->get_var("coaid_aptax");
   
    $ppn = $aslixcredit*0.1;
    $pph = $pphnominal;//$aslixcredit*($persenpph/100);
    
    if ($val['gcid'] == 1){
        $ppn_curr = $pph_curr = 0;
    }else{
        $ppn_curr = $ppn;
        $pph_curr = $pph;
    }
    if($cbx_ppn!=''){
        $coaid_ppn = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coaid_ppn_mjap' ");
        if($coaid_ppn=="") $coaid_ppn = 4342;
        $detailnote_ppn = "PPN";
        $sqlinput[] = "INSERT INTO gl_transdetail 
        (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,reff_id,dccid,detailnote, trans_date,coid) VALUES 
        (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_ppn,$ppn,0,$ppn_curr,0,$xpid,NULL,'Manual Jurnal AP  : ".str_replace("'"," ",$detailnote_ppn)."','".$trans_date."',$xpid)";
    }
    if($cbx_pph!=''){
        $coaid_pph = $coaid_aptax; 
        if($coaid_pph==""){
            $coaid_pph = 4342;
            $detailnote_pph = "PPH 23/26";
        }else{
            $detailnote_pph = $base->dbGetOne("SELECT coaname FROM gl_coa WHERE coaid = $coaid_aptax ");
        }
        
        $sqlinput[] = "INSERT INTO gl_transdetail 
        (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,reff_id,dccid,detailnote, trans_date,coid) VALUES 
        (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_pph,0,$pph,0,$pph_curr,$xpid,NULL,'Manual Jurnal AP  : ".str_replace("'"," ",$detailnote_pph)."','".$trans_date."',$xpid)";
    }
    //=============================================================
    
    
    /*if (!$isArExist)
    {
      $error_msg .= "Tidak ada COA AR\\n";
    }
*/
    //check error
    if ($save == 't')
    {
      if ($error_msg != '')
      {
        $val['ERR'] = '<font color="red"><h3>'.htmlentities($error_msg).'</h3></font>';
        $error_msg = str_replace("'","\'",str_replace("\n","",$error_msg));
        $val['ALERT'] = "alert('ERROR INPUT\\n $error_msg');";
      }
      else
      {
		$sqlinput[] = "UPDATE gl_ap_ar SET mystatus=4 WHERE gaaid=".$val['idgl']." AND mytype=2";
        //check apakah perlu ada approval
        if ($totdeb >= $min_amount)
        {
          $sqltmp = str_replace("VALUES (1,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",4,","VALUES (1,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",2,",$sqlinput[0]);
          $sqlinput[0] = $sqltmp;
        }
        
        // add by UQ 4 autoposted GL
        $sqqq     = "select a.setup_value from global_setup a
          where a.setup_group='accounting' and a.setup_name='auto_posting'";
        $autopost = ($base->dbGetOne($sqqq))=='t'?true:false;
        if ($autopost)
        {
          $sqqq       = "update gl_trans set is_posted=true, reff_id={$gaaid} where gltid=currval('gl_trans_gltid_seq')";
          $sqlinput[] = $sqqq;
        }

        /*print('<pre>');
        print_r($sqlinput);
        print('</pre>');
        die();*/
  
        //print_r($sqlinput);
        $ret = $base->array_trans_execute($sqlinput,false); //{cx,cx,cx,cx} true kalo mau debug sql coy 
        if ($ret == '')
        {
          return $this->redirect("?mod=finance_ap&cmd=list_manual_ap&".MYSID);
        }
        else
        {
          $val['ERR'] = '<font color="red"><h3>'.htmlentities($ret).'</h3></font>';
          $ret = str_replace("'","\'",str_replace("\n","",$ret));
          $val['ALERT'] = "alert('ERROR DB\\n $ret');";
        }
      }
    }
    $val['TDEB'] = $totdeb;
    $val['TCRE'] =  number_format($totcre,0,0,'');
    $val['UNBAL'] = $totdeb - $totcre;
    $val['BALANCE'] = $totdeb - $totcre;
    $val['NUMLINE'] = $numline;
    $tpl->Assign(array(
    'OPS'   =>  "Tambah",
    'CMD'   =>  "manual_jurnal_ap",
    'SID'   =>  MYSID,
    'MAP'   =>  $jsmap,
    ));
    
    //automisasi ppn dan pph ================
    $sql = "SELECT a.coacode||' - '||a.coaname as name, a.coaid FROM gl_coa a 
            WHERE a.is_del='f' AND a.allow_post='t' AND 
            (a.parent_coaid = 4397 OR a.parent_coaid IN (SELECT a.coaid FROM gl_coa a WHERE a.parent_coaid = 4397 ))
            ORDER BY a.coacode";
    $rst = $base->dbQuery($sql);
    $cbcap = $rst->getMenu2('coaid_aptax',$coaid_aptax,true,0,true,' id="coaid_aptax" ');

    $tpl->Assign(array(
    //cekbox
    'CPPN'  => ($cbx_ppn=='')? '' : ' checked="checked" ',
    'CPPH'  => ($cbx_pph=='')? '' : ' checked="checked" ',
    //display
    'DPPN'  => ($cbx_ppn=='')? 'none' : '',
    'DPPH'  => ($cbx_pph=='')? 'none' : '',
    'CBCAP' => $cbcap,
    //default pph
    'VPERPPH' => $persenpph,
    'PPN'     => number_format($ppn,0,0,''),
    'PPH23'   => number_format($pph,0,0,''),
    ));
    //=======================================
    
    foreach ($val as $k=>$v)
    {
      $tpl->Assign(strtoupper($k),$v);
    }

    $this->tpl = $tpl;
  }/*}}}*/  
  
  function sub_manual_jurnal_ap_lama ($base)/*{{{*/
  {
	
    #$base->db->debug=true;
    $tpl = $base->_get_tpl('accounting_manual_jurnal_ap.html');
    $tpl->defineDynamicBlock(array('row','approval'));
    $tpl->assign('approval','');
    $tpl->assign('WHO','Supplier');
    
    $val = array();
    $val['ERR']   = '';
    $val['gltid'] = $this->get_var('gltid');
    if ($val['gltid'] == '') //ADD
    {
      $val['trans_date'] = $this->get_var('trans_date',date('d-m-Y'));
      $val['mydate'] = $this->get_var('mydate',date('d-m-Y'));
      $val['duedate'] = $this->get_var('duedate',date('d-m-Y'));
      $val['sentdate'] = $this->get_var('sentdate',date('d-m-Y'));
      $val['EDATE']      = date('d-m-Y');
      $val['DESC']       = $this->get_var('description').' '.$this->get_var('reference');
	  $val['DESCC']       = $this->get_var('description');
      $val['DTYPE']      = "Manual Journal";
      $val['gcid']       = $this->get_var('gcid',1);
	  
	  //echo "1$val[gtic]";
      $val['gcrid']      = $this->get_var('gcrid',1);
      $val['joid']       = $this->get_var('joid');
      $val['dcid']       = $this->get_var('dccid');
      $val['pid']       = $this->get_var('pid');
      $val['docid']      = '(new)';
      $val['cawid']      = $this->get_var('cawid');
      $val['joid']       = $this->get_var('joid',0);
      $val['bhide']      = '<!-- ';
      $val['ehide']      = ' --> ';
      $val['ALERT']      = '';
      //$iwenk: 061207
       $val['reference']      = $this->get_var('reference');
	   $val['idgl'] = $this->get_var('idgl');
    }
    else //EDIT
    {
    }

    //currency
    $sql = "SELECT isocode||' '||description,gcid FROM gl_currency ORDER BY gcid";
    $rst = $base->dbquery($sql);
    $val['CURR'] = $rst->getMenu2('gcid',$val['gcid'],false,0,true,'onChange="frm.submit();"');

    //curr rate
    $sql = "SELECT format_money(xrate::numeric,5)||' ('||to_char(from_date,'DD-MM-YYYY')||' ... '||to_char(from_date,'DD-MM-YYYY')||')',gcrid,xrate FROM gl_curr_rate WHERE gcid={$val['gcid']}";
    $rst = $base->dbquery($sql);
    $val['CRATE'] = $rst->getMenu2('gcrid',$val['gcrid'],false,0,true);
    if ($val['gcid'] == 1)
    {
      $curr_rate = 1;
    }
    else
    {
      $tmpid = intval($val['gcrid']);
      $sql = "SELECT xrate FROM gl_curr_rate WHERE gcrid={$tmpid}";
      $curr_rate = floatval($base->dbGetOne($sql));
    }
    
    
    //Supplier
	$sql  = "SELECT nama_supp||'-'||kode_supp, coid FROM mst_supplier WHERE coid>0 ORDER BY nama_supp";
    $rskar  = $base->dbQuery($sql);
    /*$sql   = "select substr(a.coname,1,20) ||'...'||cocode,a.coid from company0 a WHERE a.is_supplier='t' ORDER BY lower(coname)";
    $rskar = $base->dbquery($sql);*/
	$val['SUPPLIER'] = $rskar->getMenu2('pid', $val['pid'], true, false,'class="textbox" id="pid" onChange="window.location.replace(\'?mod=finance_ap&cmd=manual_jurnal_ap&mystatus='.$mystatus.'&gaaid='.$gaaid.'&pid=\'+this.options[this.selectedIndex].value+\'&'.MYSID.'\')"');
    //$val['SUPPLIER'] = $rskar->getMenu2('pid',$val['pid'],true,0,true,"id=pid");

    //costcenter
    $sql  = "SELECT dcccode||' '||dccname,dccid FROM dept_cost_center ORDER BY dcccode";
    $rscc = $base->dbquery($sql);
    $val['ACC'] = $rscc->getMenu2('dccid',$val['dccid'],true,0,true);
    
    //bila save
    loadclass('dateparse');
    $sqlinput   = array();
    $trans_date = dateparse::iddate2isodate($val['trans_date']);
    $mydate = dateparse::iddate2isodate($val['mydate']);
    $duedate = dateparse::iddate2isodate($val['duedate']);
    $sentdate = dateparse::iddate2isodate($val['sentdate']);
    $tmpval     = $val['cawid'] == 0 ? 'NULL' : $val['cawid'];
    //cari glstatus
    $sql        = "SELECT setup_value FROM global_setup WHERE setup_name='amount_must_approved' AND setup_group='accounting'";
    $min_amount = floatval($base->dbGetOne($sql));
    $sqlinput_trans = "INSERT INTO gl_trans (gttid,create_id,modify_id,glstatus,trans_date,description,cawid,gcid,curr_rate,recurring_note,coid) 
      VALUES (62,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",4,'$trans_date','{$val['DESC']}',{$tmpval},{$val['gcid']},$curr_rate,'{$val['reference']}', ".$val['pid'].")";
    
    $sqlinput[] = $sqlinput_trans;

    //detail trans ....
    $dccid_detail  = $this->get_var('dccid_detail',array());
    $pid_detail  = $this->get_var('pid',0);

    $debet_detail  = $this->get_var('debet',array());
    $credit_detail = $this->get_var('credit',array());
    $debet_curr_detail  = $this->get_var('debet_curr',array());
    $credit_curr_detail = $this->get_var('credit_curr',array());
    $detailnote     = $this->get_var('detailnote',array());
    $no_reg_detail  = $this->get_var('no_reg_detail',array());
    $regpid_detail    = $this->get_var('regpid_detail',array());
    $coacode_detail = $this->get_var('coacode_detail',array());
    $numline        = count($coacode_detail);
    if ($numline == 0) $numline = 3;
    if ($this->get_var('addline') != '') $numline += 1;
    $save = $this->get_var('save');
    $totdeb = $totcre = 0;
    $error_msg = ''; //untuk check error
    //$isArExist = false;
    
    //hanya untuk baris debet di gl_trans_detail,gl_ap_ar
    $xcredit = 0;
    for ($i=0, $j=1;$i < $numline; $i++, $j++)
    {
      if ($val['gcid'] == 1) //local currency ...
      {
        $xdebet_curr = $xcredit_curr = 0;
        $xdebet = 0;//floatval($credit_detail[0]);
        $xcredit += floatval($credit_detail[$i]);
      }
      else
      {
        $xdebet = 0;//floatval($credit_detail[0] * $curr_rate);
        $xcredit += floatval($credit_detail[$i] * $curr_rate);
        $xdebet_curr = 0;//floatval($credit_detail[0]);
        $xcredit_curr += floatval($credit_detail[$i]);
      }
    }
    
    $xdccid = 'NULL';

    $xjoid = 'NULL';
    if ($joid_detail[0] != '' && $joid_detail[0] != 0)
    {
      $xjoid = $joid_detail[0];
    }
    //echo $pid_detail[0];
    $xpid = 'NULL';$myname='';
    if ($pid_detail != '' && $pid_detail != 0)
    {
      $xpid = $val['pid'];
      //$myname = str_replace("'"," ",$base->dbGetOne("SELECT code||'.'||name_real FROM person WHERE pid=$xpid"));
      $myname = str_replace("'"," ",$base->dbGetOne("SELECT cocode||'.'||substr(a.coname,1,20) FROM company0 a WHERE coid=$xpid"));
	  //echo "1$myname";
	  //die ('berhenti');
    }
    
    $gaaid=$base->dbGetOne("SELECT nextval('gl_ap_ar_gaaid_seq')");
	//$gltidd       = $base->dbGetOne("SELECT CURRVAL('gl_trans_gltid_seq')");
	$sup = $val['pid'];
	//echo "$gltidd<br>";
	//die('') ;
	if ($sup !=''){
	$default_coaid = $base->dbgetone("SELECT coaid_ap FROM mst_supplier WHERE coid='$sup' ");
	//$gaaidd=$base->dbGetOne("SELECT COALESCE(MAX(ref_id)+1,1)FROM gl_ap_ar");
	//echo "$default_coaid";
	}
	//echo "$gaaidd";
	//die('');
	$date =date('Y-m-d');
	
  // edited by hardi 06/05/2009 $xdebet_curr -> $xcredit_curr - udah dibalikin lagi 28/05/2009
    $sqlinput[] = "INSERT INTO gl_ap_ar (gaaid, mydate, duedate, coid, coaid, ref_id, mytype, myamount, payment_date, create_time, create_id, modify_time, modify_id, mystatus, gcid, ref_text,  curr_rate, myamount_curr,mynote,tgl_faktur,ar_ap_type,ap_ref_id) VALUES 
	($gaaid, '$trans_date', '$duedate', ".$val['pid'].", '$default_coaid', (SELECT COALESCE(MAX(ref_id)+1,1) FROM gl_ap_ar),1, ".$xcredit.", '$sentdate', now(), ".$_SESSION['userdata']->pid.", now(),".$_SESSION['userdata']->pid.", 4, 1,'{$val['reference']}', $curr_rate, $xcredit_curr,'{$val['DESCC']}',now(),62,'{$val['idgl']}')";          
	
    $sqlinput[] = "INSERT INTO gl_transdetail 
    (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,reff_id,dccid,detailnote,gttid,coid, other_text, reff_date) VALUES 
    (currval('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$default_coaid,$xdebet,$xcredit,$xdebet_curr,$xcredit_curr,$xpid,$xdccid,'Manual Jurnal Ap',62,".$this->get_var('pid').",'".$this->get_var('reference')."','".$this->get_var('duedate')."')";
             
    /*print('<pre>');
    print_r($sqlinput);
    print('</pre>');*/
    
    for ($i=0, $j=1;$i < $numline; $i++, $j++)
    {
      $jsmap .= "tmp[$i] = $i;\r\n";
      $totdeb += $debet_detail[$i];
      $totcre += $credit_detail[$i];
      unset($val2);
      $val2 = array();
      $rscc->moveFirst();
      $val2['CC'] = $rscc->getMenu2("dccid_detail[$i]",$dccid_detail[$i],true,0,true);
      
      $rskar->moveFirst();
      $val2['supplier'] = $rskar->getMenu2("pid[$i]",$pid_detail[$i],true,0,true,"id=pid");
      
      //check1: coacode nya valid
      if ($coacode_detail[$i] != '')
      {
        //isi detailnote
        $sql = "SELECT coaname AS coa,coaid,
          default_account,period_reset 
          FROM gl_coa 
          WHERE is_valid='t' AND 
          coacode='".rtrim(str_replace('.','',$coacode_detail[$i]))."'";
        $rstd = $base->dbquery($sql);
        $val2['COANAME'] = $rstd->fields['coa'];
        $xcoaid = $rstd->fields['coaid'];
        if ($val2['COANAME'] == '')
        {
          $val2['COANAME'] = '(Invalid COA)';
          $error_msg .= "Baris $j: Kode COA {$coacode_detail[$i]} tidak ditemukan.\\n";
        }
        else
        {
          $val2['COANAME'] = '&nbsp;[<I>'.$val2['COANAME'].']</I>';
          //check5: bila coa WIP maka hrs ada jocode
          /*if ($rstd->fields['default_account'] == 'C_RECEIVABLE_ACCT')
          {
            $isArExist = true;            
            if ($pid_detail[$i] == '')
            {
              $error_msg .= "Baris $j: Manual Jurnal Ar harus ada kode Customernya.\\n";
            }
          }*/
          //check6: bila P/L acc. maka harus ada cost center
          if ($rstd->fields['period_reset'] == 't')
          {
            if ($dccid_detail[$i] == '')
            {
              $error_msg .= "Baris $j: P/L Account harus ada Cost Center nya.\\n";
            }
          }
        }
        
        //check3: yg diisi hrs salah satu dr debet atau credit
        /*if (floatval($debet_detail[$i]) != 0 && floatval($credit_detail[$i]) != 0)
        {
          $error_msg .= "Baris $j: Debet dan credit tidak bisa diisi keduanya sekaligus\\n";
        }*/
      }
      else //check2: bila jumlahnya ada nilainya maka coacode nya hrs ada
      {
        $val2['COANAME'] = '';
        if (floatval($debet_detail[$i]) != 0 || floatval($credit_detail[$i]) != 0)
        {
          $tval = floatval($debet_detail[$i]) + floatval($credit_detail[$i]);
          $error_msg .= "Baris $j: Kode COA untuk transaksi nilai $tval kosong\\n";
        }
      }

      //jocode dulu baru joid
      
     /* if ($regpid_detail[$i] != '') //check4:, jocode valid ga ...
      {
        $sql = "SELECT regpid FROM regpatient WHERE LOWER(no_reg)=LOWER('{$no_reg_detail[$i]}')";
        $regpid_detail[$i] = $base->dbGetOne($sql);
        if ($regpid_detail[$i] == '')
        {
          $error_msg .= "Baris $j: Kode Reg. Number {$no_reg_detail[$i]} tidak valid.\\n";
        }
      }
      else 
      {
        $regpid_detail[$i] = '';
      }
       
      /* //gamungkin ...
      elseif ($joid_detail[$i] != '')
      {
        $sql = "SELECT jocode FROM v_list_jo WHERE joid=".intval($joid_detail[$i]);
        $jocode_detail[$i] = $base->dbGetOne($sql);
      }
      */

      $tpl->assignDynamic('row', array(
        'GLTDID'  => $i,
        'DEB'     => floatval($debet_detail[$i]),
        'CRE'     => floatval($credit_detail[$i]),
        'DEBO'    => $debet_curr_detail[$i],
        'CREO'    => $credit_curr_detail[$i],
        'NO_REG'  => $regpid_detail[$i],
		'REGPID'  => $no_reg_detail[$i],
        'COA'     => $coacode_detail[$i],
        'JOID'    => $joid_detail[$i],
        'DESC'    => $detailnote[$i],
        'WHO'    => 'Supplier',
      ));

      if ($val['gcid'] == 1) //local currency ...
      {
        $xdebet_curr = $xcredit_curr = 0;
        $xdebet = floatval($credit_detail[$i]);
        $xcredit = 0;//floatval($credit_detail[$i]);
      }
      else
      {
        $xdebet = floatval($credit_detail[$i] * $curr_rate);
        $xcredit = 0;//floatval($credit_detail[$i] * $curr_rate);
        $xdebet_curr = floatval($credit_detail[$i]);
        $xcredit_curr = 0;//floatval($credit_detail[$i]);
      }
      
      $xdccid = 'NULL';
      if ($dccid_detail[$i] != '')
      {
        $xdccid = $dccid_detail[$i];
      }

      $xjoid = 'NULL';
      if ($joid_detail[$i] != '' && $joid_detail[$i] != 0)
      {
        $xjoid = $joid_detail[$i];
      }
      
      /*$xpid = 'NULL';$myname='';
      if ($pid_detail[$i] != '' && $pid_detail[$i] != 0)
      {
        $xpid = $val['pid'];
        //$myname = str_replace("'"," ",$base->dbGetOne("SELECT code||'.'||name_real FROM person WHERE pid=$xpid"));
        $myname = str_replace("'"," ",$base->dbGetOne("SELECT cocode||'.'||substr(a.coname,1,20) FROM company a WHERE coid=$xpid"));
      }*/
      //check8: nilai tidak ada yg minus
      if ($xdebet < 0 || $xcredit < 0 || $xdebet_curr < 0 || $xcredit_curr < 0)
      {
        $error_msg .= "Baris $j: Nilai tidak boleh minus.\\n";
      }
      
      if (($xdebet + $xcredit + $xdebet_curr + $xcredit_curr) > 0)
      {
                
        $sqlinput[] = "INSERT INTO gl_transdetail 
        (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,reff_id,dccid,detailnote) VALUES 
        (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$xcoaid,$xdebet,$xcredit,$xdebet_curr,$xcredit_curr,$xpid,$xdccid,'Manual Jurnal AP $myname : ".str_replace("'"," ",$detailnote[$i])."')";
      }
     
      foreach ($val2 as $kk=>$vv)
      {
        $tpl->assignDynamic('row',strtoupper($kk),$vv);
      }

      $tpl->parseConcatDynamic('row');
    }
    
    /*if (!$isArExist)
    {
      $error_msg .= "Tidak ada COA AR\\n";
    }
*/
    //check error
    if ($save == 't')
    {
      if ($error_msg != '')
      {
        $val['ERR'] = '<font color="red"><h3>'.htmlentities($error_msg).'</h3></font>';
        $error_msg = str_replace("'","\'",str_replace("\n","",$error_msg));
        $val['ALERT'] = "alert('ERROR INPUT\\n $error_msg');";
      }
      else
      {
		$sqlinput[] = "UPDATE gl_ap_ar SET mystatus=4 WHERE gaaid=".$val['idgl']." AND mytype=2";
        //check apakah perlu ada approval
        if ($totdeb >= $min_amount)
        {
          $sqltmp = str_replace("VALUES (1,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",4,","VALUES (1,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",2,",$sqlinput[0]);
          $sqlinput[0] = $sqltmp;
        }
        
        // add by UQ 4 autoposted GL
        $sqqq     = "select a.setup_value from global_setup a
          where a.setup_group='accounting' and a.setup_name='auto_posting'";
        $autopost = ($base->dbGetOne($sqqq))=='t'?true:false;
        if ($autopost)
        {
          $sqqq       = "update gl_trans set is_posted=true, reff_id={$gaaid} where gltid=currval('gl_trans_gltid_seq')";
          $sqlinput[] = $sqqq;
        }

        /*print('<pre>');
        print_r($sqlinput);
        print('</pre>');
        die();*/
  
        //print_r($sqlinput);
        $ret = $base->array_trans_execute($sqlinput,false); //{cx,cx,cx,cx} true kalo mau debug sql coy 
        if ($ret == '')
        {
          return $this->redirect("?mod=finance_ap&cmd=list_manual_ap&".MYSID);
        }
        else
        {
          $val['ERR'] = '<font color="red"><h3>'.htmlentities($ret).'</h3></font>';
          $ret = str_replace("'","\'",str_replace("\n","",$ret));
          $val['ALERT'] = "alert('ERROR DB\\n $ret');";
        }
      }
    }

    $val['TDEB'] = $totdeb;
    $val['TCRE'] = $totcre;
    $val['UNBAL'] = $totdeb - $totcre;
    $val['BALANCE'] = $totdeb - $totcre;
    $val['NUMLINE'] = $numline;


    $tpl->Assign(array(
      'OPS'   =>  "Tambah",
      'CMD'   =>  "manual_jurnal_ap",
      'SID'   =>  MYSID,
      'MAP'   =>  $jsmap,
    ));
    
    foreach ($val as $k=>$v)
    {
      $tpl->Assign(strtoupper($k),$v);
    }

    $this->tpl = $tpl;
  }/*}}}*/  
  
  function sub_pop_up_inv($base)/*}}}*/
  {
	$tpl    = $base->_get_tpl('no_invoice.html');
		//$this->tpl =& $tpl;
		$tgl1 	= $this->get_var('tgl1', date('d-m-Y'));
		$tgl2	= $this->get_var('tgl2', date('d-m-Y'));
		$suplieur = $this->get_var('suplieur');
		$coid = $this->get_var('coid');
		$reff = $this->get_var('reff');
		$no_invoice = $this->get_var('no_invoice');
		$per = $this->get_var('per');
		//echo "$per";
		$c = $this->get_var('c');
		$addsupplier = $this->get_var('addsupplier');
		//$dp = new dateparse;
		$tpl->defineDynamicBlock(array('row'));
		
		$tpl->assign(array(
					'tgl_awal'				=> $base->getLang("Periode"),
					'tgl_akhir'				=> $base->getLang("Tgl. Akhir"),
					'jenis_transaksi'		=> $base->getLang("Jenis Transaksi"),
					'CPERSH'				=> $pabrik,
					'LEGEND'				=>  '<img src="images/mark1.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
					                            <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Processed&nbsp;&nbsp;',
					'VPERSH'				=> $base->getLang("Status Invoice"),
					'Tanggal2'				=> $base->getLang("Tanpa Tanggal"),
					'SUPLIER'				=> $base->getLang("Supplier"),
					'NOINVOICE'				=> $base->getLang("No Invoice"),
					'tanpa_dijamin'			=> $base->getLang("Tanpa Dijamin"),
					'Print'					=> $base->getLang("Print Dengan."),
					'tanggall'				=> $base->getLang("Tanggal"),
					'tanpa_tanggal'			=> $base->getLang("Tanpa Tanggal"),
					'transaksi_cash'		=> $base->getLang("Transaksi Cash"),
					'transaksi_paket_rawat'	=> $base->getLang("Transaksi Paket Rawat"),
					'jenis_resep'			=> $base->getLang("Jenis Resep"),
					'Resep Operasi'			=> $base->getLang("Resep Obat Operasi"),
					'Resep Perawatan'		=> $base->getLang("Resep Perawatan"),
					'Resep Bayi'			=> $base->getLang("Resep Bayi"),
					'Transaksi Cash'		=> $base->getLang("Transaksi Cash"),
					'Nama Pasien'			=> $base->getLang("Nama Pasien"),
					'Transaksi Paket Rawat'	=> $base->getLang("Transaksi Paket Rawat"),
					'TITLE'     	=> $base->getLang("Supplier's Invoice"),
					'tgl1'      	=> $tgl1,
					'tgl2'      	=> $tgl2,
					'reff'      	=> $reff,
					'coid'      	=> $coid,
					'suplieur'		=> $suplieur,
					'no_invoice'	=> $no_invoice,
					'per'			=> $per,
					
				));
				if(!empty($this->P))  
					$arr=$this->P;
			else if(!empty($this->Q)) 
					$arr=$this->Q;
			
			$addSql = "";
			if ($no_invoice!='')
			$addSql .= $no_invoice ? " and lower(gaa.ref_text) like '%".strtolower($no_invoice)."%'" : "";
			if ($suplieur!=''){ 
			$addSql .= $suplieur ? " and lower(co.nama_supp) like '%".strtolower($suplieur)."%'" : "";
			}
			if ($per==1)	{
			
			$addSql1 .= '';
			} else if ($per==2){
			
			$addSql1 .= 'and gaa.mystatus=4';
			}else if ($per==3){
			$addSql1 .= 'and gaa.mystatus=1';
			}
			if ($coid !='')  $addSql1 .= 'and co.coid='.$coid;
			$sql1 = "SELECT co.coid,gaa.gaaid,gaa.mytype,gaa.mystatus,DATE(gaa.mydate) as gaadate, tgl_faktur, gaa.ref_text, 
					co.nama_supp||' --'||co.kode_supp AS coname,format_money(myamount),
					 gc.isocode||'('||gc.fmtcode||')'||'-'|| gc.description as currency,get_list_status('reg_invoice',gaa.mystatus,
					 '?mod=finance_ap&cmd=register_invoice&__submenu=5&mystatus='||gaa.mystatus||'&gaaid='||gaa.gaaid||'&TMV3X1=f6152bc4c727f28096bbdc3ee0eecadb')
					  as mystat FROM gl_ap_ar gaa left join mst_supplier co on gaa.coid=co.coid left join gl_currency gc on gc.gcid=gaa.gcid WHERE  date (gaa.mydate) >= '".$tgl1."' AND date (gaa.mydate) <= '".$tgl2."' AND gaa.mytype <>1 AND gaa.ar_ap_type is null AND gaa.mystatus=1  $addSql $addSql1 ORDER BY  gaa.mydate ASC ";
					   
			//echo "$sql1";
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
        $tpl->assign('row',"<tr><td colspan='10'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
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
				if ($reff==1){
				  $proses='none';
				  $belum='none';
				  $buka='';
				}			
				else  {
				if ($rs->fields['mystatus']=='4'){
				  $proses='';
				  $belum='none';
				  $buka='none';
				}else {
					$proses='none';
					$belum='';
					$buka='none';
				}
				}
		/*$fungsi='<a href="?mod=finance_ap&cmd=register_invoice&__submenu=5&no_reg='.$rs->fields['no_reg'].'&norm='.$rs->fields['norm'].'&ifrim_id='.$rs->fields['ifirm_id'].'" "> <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> </a>';
				$fungsi1 = '';*/
              
			  		
					
					$tpl->assignDynamic('row', array(
							'vno'	    	=> ++$no,
							'vtglreg' 		=> date('d F Y',strtotime(substr($rs->fields['gaadate'],0,19))),
							'vtglfaktur' 	=> date('d F Y',strtotime(substr($rs->fields['tgl_faktur'],0,19))),
							'vnoinvoice' 	=> $rs->fields['ref_text'],
							'vsupplier'		=> $rs->fields['coname'],
							'vcoid'		=> $rs->fields['coid'],
							'vammountinvoice'	=> $rs->fields['format_money'],
							'vcurrency' 	=> $rs->fields['currency'],
							'VMYSTATUS' 	=> $rs->fields['mystatus'],
							'VGAAID'	 	=> $rs->fields['gaaid'],
							//'VFUNGSI'		=> $fungsi,
							'VFUNGSI2'		=> $fungsi1,
							'proses'		=> $proses,
							'buka'		=> $buka,
							'belum'			=> $belum,
							
					));
					
					$tpl->parseConcatDynamic('row');
      				$rs->movenext();
		 }
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_list_manual_ap($base) /*{{{*/
  {
      $tpl = $base->_get_tpl('list_manual_ap.html');
      
      $tpl->defineDynamicBlock('row');
      
      //if($_SESSION['userdata']->pid==1) $base->db->debug = true;

      $tgl1      = $this->get_var('tgl1',date('d-m-Y'));
      $tgl2      = $this->get_var('tgl2',date('d-m-Y'));
      $kode_supp = $this->get_var('kode_supp');
      $invoice   = $this->get_var('invoice');
      $kode_ap   = trim($this->get_var('kode_ap'));
      $is_paid   = $this->get_var('is_paid');
      
      $urladd = '#';
      $urladd2 = "?mod=finance_ap&inp=list_manual_ap&cmd=payment_manual_ap&__submenu=1";
      $urladd3 = "?mod=finance_ap&inp=list_manual_ap&cmd=cancel_payment_manual_ap&mystatus=0&__submenu=1";
      
      $sql   = "SELECT nama_supp||'-'||kode_supp, coid FROM mst_supplier WHERE coid>0 ORDER BY nama_supp";
      $rssup = $base->dbquery($sql);
      
      $tpl->assign(array(
            'TITLES'        => 'List Manual Jurnal AP',
            'tgl_awal'      => $base->GetLang('Awal Duedate'),
            'tgl_akhir'     => $base->GetLang('Akhir Duedate'),
            'Invoice'       => $base->getLang('Invoice'),
            'Has been paid' => $base->getLang('Has been paid'),
            'Outstanding'   => ($is_paid=='1')?$base->getLang('Payment'):$base->getLang('Outstanding'),
            'AP/GL'         => ($is_paid=='1')?'GL#':'AP#',
            'SV_INVOICE'    => $invoice,
            'vtgl1'         => $tgl1,
            'vtgl2'         => $tgl2,
            'VCB_SUPP'      => $rssup->getMenu2('kode_supp',$kode_supp,true,0,true,'id="kode_supp"'),
            'SV_AP'         => $kode_ap,
            'IS_CHECKED'    => ($is_paid=='1')?'checked="checked"':'',
            'SID'           => MYSID 
      ));
      
      $op_where = "";
      
      if($kode_supp!='')
        $op_where .= " AND a.coid=$kode_supp ";
    
      if($invoice!='')
        $op_where .= " AND a.ref_text='$invoice' ";
      
      if($kode_ap!='')
        $op_where .=" AND format_apcode(ref_id,mydate,a.gaaid)='$kode_ap'";
      
      if(($tgl1!='') AND ($tgl2!=''))
        $op_where .= " AND DATE(duedate) BETWEEN DATE('$tgl1') AND DATE('$tgl2') ";
       
   
      if($is_paid!='1') 
      {
          
        $sql = "SELECT DISTINCT TO_CHAR(mydate, 'DD-MM-yyyy') AS mydate, TO_CHAR(duedate, 'DD-MM-yyyy') AS duedate 
                    , format_apcode(a.ref_id, mydate, a.gaaid) AS apcode ,a.ref_text , co.nama_supp||' --'||co.kode_supp AS coname, 
                    format_money(a.myamount+a.ppn_amount) AS original, format_money((a.myamount+a.ppn_amount)-a.total_payment) AS myamount,
                    CASE WHEN a.gcid=1 AND a.total_payment<a.myamount   THEN
                      '<input type=\"button\" name=\"Out\" value=\"Create Payment\" class=\"button\" onClick=\'location.replace(\"$urladd2&gaaid='||a.gaaid||'&coid='||a.coid||'&".MYSID."\") \'>' || '&nbsp;'
					  WHEN a.gcid>1 AND a.total_payment=0  THEN
                      '<input type=\"button\" name=\"Out\" value=\"Create Payment\" class=\"button\" onClick=\'location.replace(\"$urladd2&gaaid='||a.gaaid||'&coid='||a.coid||'&read='||1||'&".MYSID."\") \'>' || '&nbsp;'
                      WHEN a.gcid>1 AND a.total_payment<a.myamount_curr   THEN
                      '<input type=\"button\" name=\"Out\" value=\"Create Payment\" class=\"button\" onClick=\'location.replace(\"$urladd2&gaaid='||a.gaaid||'&coid='||a.coid||'&".MYSID."\") \'>' || '&nbsp;'
                      ELSE '&nbsp' END ||
                    (CASE WHEN a.total_payment = 0 THEN 
                    ('<input type=\"button\" name=\"cancel\" value=\"Cancel Invoice\" class=\"button\" OnClick=\"if(confirm(\'*************** Cancel Invoice ? ***************\')) location.replace(\'$urladd3&gaaid='||a.gaaid||'&coid='||a.coid||'&".MYSID."\'); \">') 
                    ELSE ('&nbsp;') END) AS action,
					c.gltid as gltid
                    FROM mst_supplier co LEFT JOIN gl_ap_ar a ON a.coid=co.coid 
                    LEFT JOIN gl_trans c ON c.reff_id=a.gaaid 
					left join ( select b.ref_id as gaaid, sum(b.debet) as payed, sum(b.debet_curr) as payed_curr 
                               from cashbank_inoutdetail b 
                               left join cashbank_inout c on b.cbiid=c.cbiid 
                               where c.cbitype=2 and c.cbistatus=4 
                               group by b.ref_id ) d on d.gaaid=a.gaaid 
                    WHERE c.gttid=62 AND --(CASE WHEN a.gcid=1 THEN (a.myamount-coalesce(d.payed, 0)) 
                    			--WHEN a.gcid>1 THEN (a.myamount_curr-coalesce(d.payed_curr, 0)) END) > 0 
				round((a.myamount+a.ppn_amount)-a.total_payment) > 0
                    and a.mytype=1 {$op_where} ORDER BY mydate DESC --mydate,duedate,coname,apcode,a.ref_text,original,myamount,ppn_amount --DESC
					";  
      }
      else
      {
        $sql = "SELECT TO_CHAR(mydate, 'DD-MM-yyyy') AS mydate, TO_CHAR(duedate, 'DD-MM-yyyy') AS duedate 
                    , format_apcode(a.ref_id, mydate, a.gaaid) AS apcode ,a.ref_text , co.nama_supp||' --'||co.kode_supp AS coname
                    ,format_money(a.myamount+a.ppn_amount) AS original, format_money((a.myamount+a.ppn_amount)-a.total_payment) AS myamount,format_money(a.total_payment)
					 AS total_payment,format_money(d.payed) AS payed,
                   '<input type=\"button\" name=\"cancel\" value=\"Cancel Payment\" class=\"button\" onclick=\'location.replace(\"$urladd2&gaaid='||a.gaaid||'&coid='||a.coid||'&gltid='||c.gltid||'&cbiid='||d.cbiid||'&".MYSID."\") \'>' AS action,
				   c.gltid as gltid
                     FROM (select bb.ref_id as gaaid, bb.cbiid, sum(bb.debet) as payed,sum(bb.debet_curr) as payed_curr
							from cashbank_inoutdetail bb
							inner join cashbank_inout cc on bb.cbiid=cc.cbiid
							where cc.cbitype=2 and cc.cbistatus=4 group by bb.ref_id, bb.cbiid) d
					  INNER JOIN gl_ap_ar a ON(d.gaaid=a.gaaid)
					  INNER JOIN gl_trans c ON c.cbiid=d.cbiid
					  LEFT JOIN mst_supplier co ON co.coid=a.coid
					  where c.gttid=64 AND a.mytype =1 AND a.total_payment <> 0 AND c.cbiid is not null   {$op_where}
					  ORDER BY mydate DESC --mydate,duedate,coname,apcode,a.ref_text,original,myamount,ppn_amount --DESC
					"; 
					
					 /*"SELECT TO_CHAR(mydate, 'DD-MM-yyyy') AS mydate,TO_CHAR(duedate, 'DD-MM-yyyy') AS duedate,
                       b.coname,format_money(a.myamount+a.ppn_amount) AS original,co.nama_supp||' --'||co.kode_supp AS coname,
                       format_money((a.myamount+a.ppn_amount)-a.total_payment) AS myamount, 
                       format_money(d.payed) AS payed, format_glcode(c.trans_date,e.prefix_code,c.reff_id,c.gltid) AS kodegl,
                       '<input type=\"button\" name=\"cancel\" value=\"Cancel Payment\" class=\"button\" onclick=\'location.replace(\"$urladd2&gaaid='||a.gaaid||'&coid='||a.coid||'&gltid='||c.gltid||'&cbiid='||d.cbiid||'&".MYSID."\") \'>' AS action
              FROM (select bb.ref_id as gaaid, bb.cbiid, sum(bb.debet) as payed,sum(bb.debet_curr) as payed_curr
                    from cashbank_inoutdetail bb
                    inner join cashbank_inout cc on bb.cbiid=cc.cbiid
                    where cc.cbitype=2 and cc.cbistatus=4 group by bb.ref_id, bb.cbiid
                    ) d
              INNER JOIN gl_ap_ar a ON(d.gaaid=a.gaaid)
			  LEFT JOIN mst_supplier co ON a.coid=co.coid 
              INNER JOIN gl_trans c ON c.reff_id=d.cbiid
              INNER JOIN gl_transtype e ON(e.gttid=c.gttid)
              LEFT JOIN company0 b ON b.coid=a.coid
              where c.gttid=62 AND a.mytype=1 {$op_where}
              ORDER BY a.gaaid DESC";*/
      } //echo "$sql";
      if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
       
        // add---------------
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes')
        {
          $rs = $base->dbquery($sql); //ngga ada paging
        }
        else
        {
          $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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
      
      if($rs->EOF)
        $tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
      
      $no = 1;
      while(!$rs->EOF) 
      {
		//$asa=$rs->fields['gaaid'];var_dump($asa);
        $tpl->assignDynamic('row',array(
              'VINVOICE_DATE' => $rs->fields['mydate'],
              'VDUEDATE'      => $rs->fields['duedate'],
			  'VAP_CODE'      => $rs->fields['apcode'],
              'VINVOICE'      => $rs->fields['ref_text'],
              'VSUPPLIER'     => $rs->fields['coname'],
              'VAMOUNT'       => $rs->fields['original'],
              'VOUTSTANDING'  => ($is_paid=='1')?$rs->fields['payed']:$rs->fields['myamount'],
              'VACTION'       => $rs->fields['action'],
			  'VGLTID'       => $rs->fields['gltid'],
              'VCLASS'        => ($no % 2 == 0)? " class='rowB'":"class='rowA'" 
        ));
        $no++;
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
      }
          
      $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_payment_manual_ap($base)/*{{{*/
  {
    //$base->db->debug=true;
    $tpl = $base->_get_tpl('payment_manual_ap.html');
    $mynumline = $this->get_var('mynumline',0);
////$base->db->debug=true;
    $tpl->defineDynamicBlock(array('row','approval'));
    $tpl->assign('approval','');
	$read = $this->get_var('read');
	if ($read == 1){
		$tpl->assign('SAVESTYLE3', 'style="display:none"');
	} 
	

    $bank_changed = $this->get_var('bank_changed','f');
    $error_msg = ''; //untuk check error

    $val = array();
    $val['cbiid'] = $this->get_var('cbiid');
	$val['gaaid'] = $this->get_var('gaaid');
	$val['gltid'] = $this->get_var('gltid');
	//$sql_cek = $base->dbgetone("select cbiid from gl_trans where reff_id = {$val['gaaid']} and cbiid is not NULL order by gltid DESC limit 1");
	//echo "$sql_cek";
    $tpl->assign('CBIID', $val['cbiid']);
	$tpl->assign('GLTID', $val['gltid']);
	$tpl->assign('CBIIDD', $sql_cek);
	$tpl->assign('GAAIDD', $val['gaaid']);
    if ($val['cbiid'] == '') //ADD
    {	
      $readonly = '';
      $val['trans_date'] = $this->get_var('trans_date',date('d-m-Y'));
      $val['EDATE'] = date('d-m-Y');
      $val['DESC'] = $this->get_var('description');
    //begin hilmanzaky addcode20071008
    $val['GAAID'] = $this->get_var('dccid_detail');
    $val['gaaid'] = $this->get_var('gaaid');
    $val['INVOICE'] = $this->get_var('invcode');
    //end hilmanzaky addcode20071008
      $val['DTYPE'] = "Manual Journal";
      $val['gcrid'] = $this->get_var('gcrid',0);
      $val['coid'] = $this->get_var('coid',0);
      $val['cek'] = $this->get_var('cek');
      $val['docid'] = '(new)';
      $val['cawid'] = $this->get_var('cawid');
      $val['bank_id'] = $this->get_var('bank_id',0);
      //currency bank yg dipilih
      $sql = "SELECT curid FROM company0 a WHERE a.is_bank='t' AND a.coid={$val['bank_id']}";
	 // echo "$sql";
      //remove by hardi - $val['gcid'] = intval($base->dbGetOne($sql));
    //added by hardi
    $sql2 = "SELECT gcid FROM gl_ap_ar WHERE gaaid={$val['gaaid']}";
    $val['gcid'] = intval($base->dbGetOne($sql2));
    //end add by hardi

      $val['bhide'] = '<!-- ';
      $val['ehide'] = ' --> ';
      $val['ALERT'] = '';
      //$val['PPH'] = intval($this->get_var('pph',0));
      $val['TAXNOTE'] = $this->get_var('taxnote','');
      $val['OPS'] = 'Tambah';
      $tpl->assign('SAVESTYLE', '');
      $tpl->assign('cancel', '');
    //echo $val['gcid'];
    }
    else //EDIT
    {	
      //TODO: KALAU ADA EDIT maka fix this!!!!
      $readonly = 'disabled';
      $cbiid = intval($val['cbiid']);
	  //echo "23$cbiid";
      /*$sql = "SELECT *,
              incode||'/'||COALESCE(form_id||'','') ||
              '/'||to_char(cbidate,'MM/YY') as kode
              FROM v_list_receive_multi WHERE cbiid=$cbiid";*/
      
      $sql = "SELECT *
              FROM cashbank_inout WHERE cbiid=$cbiid";
      $rs = $base->dbquery($sql);
      
      $type_payment = $base->dbgetOne('SELECT gttid FROM gl_trans WHERE cbiid='.$cbiid);
      
      $val['trans_date'] = $this->get_var('trans_date',$rs->fields['cbidate']);
      //$val['EDATE'] = date('d-m-Y');
      $val['DESC'] = $this->get_var('description',$rs->fields['cbinote']);
    //begin hilmanzaky addcode20071008
    $val['GAAID'] = $this->get_var('dccid_detail');
    $val['gaaid'] = $this->get_var('gaaid');
    $val['INVOICE'] = $this->get_var('invcode');
    //end hilmanzaky addcode20071008
      $val['gcid'] = $this->get_var('gcid',$rs->fields['gcid']);
      $val['gcrid'] = $this->get_var('gcrid',$rs->fields['gcrid']);
      $val['coid'] = $this->get_var('coid',$rs->fields['coid']);
      $val['cek'] = $this->get_var('cek',$rs->fields['paycode']);
      $val['docid'] = $rs->fields['kode'];
      $val['cawid'] = $this->get_var('cawid');
      $val['bank_id'] = $this->get_var('bank_id',$rs->fields['bank_id']);
      $val['bhide'] = '<!-- ';
      $val['ehide'] = ' --> ';
      $val['ALERT'] = '';
      
      //$tpl->assign('SAVESTYLE3', 'style="display:none"');
      $tpl->assign('SAVESTYLE2', 'style="display:none"');
      if ($rs->fields['cbistatus']==4)
      {
        $tpl->assign('SAVESTYLE', 'style="display:none"');
        $tpl->assign('cancel', '');
        
        if($type_payment=='3')
            $tpl->assign('SAVESTYLE3', '');
        else
            $tpl->assign('SAVESTYLE2', '');
      }
      elseif($rs->fields['cbistatus']!=5)
      {
        $tpl->assign('SAVESTYLE', '');
        $tpl->assign('SAVESTYLE2', 'style="display:none"');
        $tpl->assign('cancel', '');        
      }
      elseif($rs->fields['cbistatus']==5)
      {
        $tpl->assign('SAVESTYLE', 'style="display:none"');
        $tpl->assign('SAVESTYLE2', 'style="display:none"');
        $tpl->assign('cancel', 'Pembayaran telah dicancel');
      }
      if ($rs->fields['gcid'] == 1)
      {
        //$val['PPH'] = floatval($this->get_var('pph',($rs->fields['pph']/$rs->fields['pay_amount'])*100));
      }
      else
      {
        //$val['PPH'] = floatval($this->get_var('pph',($rs->fields['pph_curr']/$rs->fields['pay_amount_curr'])*100));
      }
      $val['TAXNOTE'] = $this->get_var('taxnote',$rs->fields['taxnote']);
      $val['OPS'] = 'View';
    }
    $mytransdate = $val['trans_date'];
    
    $supplier_name = $base->dbGetOne("SELECT a.nama_supp || ' ' || a.kode_supp 
        from mst_supplier a
        where a.coid={$val['coid']}");
    
    //if ($val['PPH'] > 100) $val['PPH'] = 100;


    //supplier
    //$sql = "SELECT cocode||' '||coname,a.coid 
	
    $sql = "SELECT UPPER(a.nama_supp||' - '||a.kode_supp),a.coid 
      FROM mst_supplier a, gl_ap_ar b 
      WHERE a.coid=b.coid AND b.mytype=1 AND (b.myamount>b.total_payment OR b.coid={$val['coid']})
      GROUP BY a.nama_supp,a.kode_supp,a.coid ORDER BY UPPER(a.nama_supp)";
    $rst = $base->dbQuery($sql);
    
    
    $val['supp'] = $rst->getMenu2('coid',$val['coid'],true,0,true,'onChange="clearInvoice();myRestoreMoney(); frm.company_changed.value=\'t\';frm.submit();" '.$readonly);

    //bank
    $sql = "SELECT coname,coid FROM company0 a,gl_coa b WHERE a.reffid=b.coaid AND a.is_bank='t' ORDER BY coname";
    $rst = $base->dbQuery($sql);
    $val['bank'] = $rst->getMenu2('bank_id',$val['bank_id'],true,0,true,'onChange="frm.bank_changed.value=\'t\';myRestoreMoney();frm.submit();" '.$readonly);

    //selected bank currency - edited by hardi coz gcid nya ga nemu
    $sql = "SELECT curid FROM company0 a WHERE a.coid={$val['bank_id']}";
    //$gcid = $base->dbGetOne($sql);
   $sql2 = "SELECT gcid FROM gl_ap_ar WHERE gaaid={$val['gaaid']}";
   $gcid = intval($base->dbGetOne($sql2));
    $gcid = intval($gcid);

    //currency
    $sql = "SELECT isocode FROM gl_currency WHERE gcid={$gcid}";
    $val['CURR'] = $base->dbGetOne($sql);

    //curr rate
    $sql = "SELECT format_money(xrate::numeric,5)||' ('||to_char(from_date,'DD-MM-YYYY')||' ... '||to_char(from_date,'DD-MM-YYYY')||')',gcrid,xrate FROM gl_curr_rate WHERE gcid=$gcid ORDER BY gcrid DESC";
    $rst = $base->dbquery($sql);
    
    $val['CRATE'] = $rst->getMenu2('gcrid',$val['gcrid'],false,0,true," $readonly");
    if ($gcid == 1)
    {
      $curr_rate = 1;
    }
    else
    {
      if($this->get_var('cbiid')!='')
        $curr_rate  = $base->dbGetOne("SELECT curr_rate FROM cashbank_inout WHERE cbiid=".$this->get_var('cbiid'));
      else
      {
        if($this->get_var('gcrid')!='') $addSQL = " AND gcrid=".$this->get_var('gcrid');
          $sql = "SELECT xrate FROM gl_curr_rate a, gl_currency b
                  WHERE a.gcid=b.gcid AND b.gcid=$gcid $addSQL ORDER BY a.gcrid DESC";

        $curr_rate = floatval($base->dbGetOne($sql));
      } 
    }

    if ($curr_rate == 0)
    {
    echo $curr_rate."<br>";
    echo $gcid."<br>";
      die("ERROR SETUP: {$val['CURR']} Currency Rate Tidak Boleh 0!");
    }

    //coa lain-lain
    //$sql = "SELECT a.coacode||' '||a.coaname,a.coaid FROM gl_coa a WHERE a.coatid=6 AND a.allow_post='t' AND a.is_valid='t' ORDER BY a.coacode";
    $sql = "SELECT a.coacode||' '||a.coaname,a.coaid FROM gl_coa a WHERE  a.allow_post='t' AND a.is_valid='t' ORDER BY a.coacode";
    $rscoa = $base->dbquery($sql);

    //invoice
    /*$sql = "SELECT format_inv(ref_id,mydate),gaaid FROM gl_ap_ar a 
      WHERE a.mytype=101 AND a.myamount>a.total_payment AND a.coid={$val['coid']}";*/
    $sql = "SELECT format_apcode(ref_id,mydate,gaaid),gaaid FROM gl_ap_ar a 
      WHERE a.gaaid={$val['gaaid']}";
    $rscc = $base->dbquery($sql);
    
    //bila save
    loadclass('dateparse');
    $sqlinput = array();
    $sqlinput[0] = "SEMENTARA"; //nanti sisi dgn cashbank_inout
    $sqlinput[1] = "SEMENTARA"; //nanti sisi dgn gl_trans
    //detail trans ....
    if ($val['cbiid'] == '') //ADD
    {	
		//die ('berhenti');
      $dccid_detail = $this->get_var('dccid_detail',array());
      $debet_detail = $this->get_var('debet',array()); 
      $credit_detail = $this->get_var('credit',array());
      $debet_curr_detail = $this->get_var('debet_curr',array());
      $credit_curr_detail = $this->get_var('credit_curr',array());
      $detailnote = $this->get_var('detailnote',array());
      if ($this->get_var('company_changed')=='t')
      {
        //reset
        $detailnote = array();
      }
      $jocode_detail = $this->get_var('jocode_detail',array());
      $joid_detail = $this->get_var('joid_detail',array());
      $coacode_detail = $this->get_var('coacode_detail',array());
      $denda = $this->get_var('denda',array());
      $denda_curr = $this->get_var('denda_curr',array());
      $pph = $this->get_var('pph',array());
      $pph_curr = $this->get_var('pph_curr',array());
      $pph4 = $this->get_var('pph4',array());
      $lain = $this->get_var('lain',array());
      $lain_curr = $this->get_var('lain_curr',array());
      $numline = count($coacode_detail);
      if ($numline < $mynumline) $numline = $mynumline;
      $coalain = $this->get_var('coalain',array());
      $notelain = $this->get_var('notelain',array());
    }
    else //EDIT / VIEW
    { 
      /*$sql = "SELECT a.*,b.*
        FROM cashbank_inoutdetail a, gl_ap_ar b

        WHERE a.cbiid=$cbiid AND a.ref_id=b.gaaid AND b.mytype=1";*/
        
      $sql = "SELECT a.*,b.*,c.*,a.pph as pph23, a.pph_curr as pph23_curr,pph_4
        FROM cashbank_inout a, cashbank_inoutdetail b, gl_ap_ar c

        WHERE a.cbiid=$cbiid and a.cbiid=b.cbiid
        AND b.ref_id=c.gaaid AND c.mytype=1";
        
        
      $rsv = $base->dbquery($sql);
      if ($rsv->EOF)
      {
        $dccid_detail_rs=$debet_detail_rs=$debet_curr_detail_rs=$detailnote_rs=$jocode_detail_rs=$joid_detail_rs=$coacode_detail_rs=$denda_rs=$denda_curr_rs = $gcid_invoice_rs[] = $coalain_rs = $notelain_rs = array();
      }
      while (!$rsv->EOF)
      {
        $dccid_detail_rs[] = $rsv->fields['gaaid'];
        $debet_detail_rs[] = $rsv->fields['debet'];
        $debet_curr_detail_rs[] = $rsv->fields['debet_rs'];
        $detailnote_rs[] = $rsv->fields['cbdnote'];
        $jocode_detail_rs[] = $rsv->fields['jocode'];
        $joid_detail_rs[] = $rsv->fields['joid'];
        $coacode_detail_rs[] = $rsv->fields['coaid'];
        $denda_rs[] = $rsv->fields['pot'];
        $denda_curr_rs[] = $rsv->fields['pot_curr'];
        $pph_rs[] = $rsv->fields['pph23'];
        $pph_curr[] = $rsv->fields['pph23_curr'];
	$pph4_rs[] = $rsv->fields['pph_4'];
        $lain_rs[] = $rsv->fields['biaya_lain'];
        $lain_curr_rs[] = $rsv->fields['biaya_lain_curr'];
        $gcid_invoice_rs[] = $rsv->fields['gcid'];
        $numline = count($coacode_detail_rs);
        $coalain_rs[] = $rsv->fields['coaid_lain'];
        $notelain_rs[] = $rsv->fields['note_lain'];
        $rsv->moveNext();
      }
    
      $dccid_detail = $this->get_var('dccid_detail',$dccid_detail_rs);
      $debet_detail = $this->get_var('debet',$debet_detail_rs);
      $debet_curr_detail = $this->get_var('debet_curr',$debet_curr_detail_rs);
      $detailnote = $this->get_var('detailnote',$detailnote_rs);
      $jocode_detail = $this->get_var('jocode_detail',$jocode_detail_rs);
      $joid_detail = $this->get_var('joid_detail',$joid_detail_rs);
      $coacode_detail = $this->get_var('coacode_detail',$coacode_detail_rs);
      $denda = $this->get_var('denda',$denda_rs);
      $denda_curr = $this->get_var('denda_curr',$denda_curr_rs);
      $pph = $this->get_var('pph',$pph_rs);
      $pph4 = $this->get_var('pph4',$pph4_rs);
      //print_r($pph);//." yahya";
      $pph_curr = $this->get_var('pph_curr',$pph_curr_rs);
      $lain = $this->get_var('lain',$lain_rs);
      $lain_curr = $this->get_var('lain_curr',$lain_curr_rs);
      $numline = count($coacode_detail);
      $coalain = $this->get_var('coalain',$coalain_rs);
      $notelain = $this->get_var('notelain', $notelain_rs);
    }
    if ($numline == 0) $numline = 1;
    if ($this->get_var('addline') != '') $numline += 1;
    

    //bila banknya berubah maka reset
    if ($bank_changed == 't')
    {
      $debet_detail = array();
      $credit_detail = array();
      $denda = $denda_curr = array();
      $pph = $pph_curr = $lain = $lain_curr = $pph4 = array();
    }
    
    //cari coaid AP
    //$sql = "SELECT coaid FROM gl_coa WHERE default_account='V_LIABILITY_ACCT' AND is_valid='t' AND allow_post='t' AND is_del='f'";
    $sql = "SELECT coaid_ap FROM mst_supplier WHERE coid=".$this->get_var('coid');
    $coaid_ap = $base->dbGetOne($sql);
    if ($coaid_ap == '')
    {
      $error_msg = "ERROR SETUP: Belum ada Akun default untuk A/P";
    }

    //cari coaid potongan
    $sql = "SELECT coaid FROM gl_coa WHERE default_account='MY_INCOME_PAYMENT' AND is_valid='t' AND allow_post='t' AND is_del='f'";
    
    $coaid_pot = $base->dbGetOne($sql);
    if ($coaid_pot == '')
    {
      $error_msg = "ERROR SETUP: COA Pendapatan akibat potongan pembayaran tidak ditemukan.";
    }

    //cari coaid PPH
    $sql = "SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='coa_pph23'";
    $coaid_pph = $base->dbGetOne($sql);
    if ($coaid_pph == '')
    {
      $error_msg = "ERROR SETUP: COA HUTANG PPH 23 tidak ditemukan.";
    }

    //cari coaid biaya bank
   /* $sql = "SELECT coaid FROM gl_coa WHERE default_account='B_EXPENSE_ACCT' AND is_valid='t' AND allow_post='t' AND is_del='f'";
    $coaid_lain = $base->dbGetOne($sql);
    if ($coaid_lain == '')
    {
      $error_msg = "ERROR SETUP: Belum ada Akun default untuk BANK EXPENSE";
    }*/

    

    $save = $this->get_var('save');
    $totdeb = $totcre = $totdenda = $totdenda_curr = $totpph = $totpph_curr = 0;
    $total_all = $total_all_denda = $totlain = $totlain_curr = 0;
    $total_all_pph = $total_all_lain = $total_all_pph4 = 0;
    $duedate = $base->dbGetOne("SELECT TO_CHAR(duedate,'DD-MM-YYYY') FROM gl_ap_ar WHERE gaaid=".$this->get_var('gaaid'));
    
    for ($i=0, $j=1;$i < $numline; $i++, $j++)
    {
      $dccid_detail[$i]=$val['gaaid'];

      //invoice
      $sql = "SELECT format_apcode(ref_id,mydate,gaaid)||coalesce(' ('||substr(mynote,1,23)||'...)',''),gcid,gaaid FROM gl_ap_ar a 
        WHERE a.mytype=1 AND (a.myamount>a.total_payment ".($val['cbiid']=='' ? '' : "OR a.gaaid={$dccid_detail_rs[$i]}").") AND a.coid={$val['coid']}";
      $rscc = $base->dbquery($sql);


      //gcid saat invoice
      $gcid_gaaid_detail = $rscc->fields['gcid'];
      
      if ($dccid_detail[$i] != '')
      {
        //isi detail
        $sql = "SELECT ref_text AS invcode, format_apcode(ref_id,mydate,gaaid) as invcode_old, mynote,myamount,myamount_curr,total_payment,total_payment_curr,format_money(myamount-total_payment) AS jml,
    (myamount-total_payment) AS jml2,
    (myamount_curr-total_payment_curr) AS jml_curr,gcid,curr_rate ,(myamount_curr-total_payment_curr) AS jml_curr_real,
        format_money((myamount-total_payment)/ $curr_rate) AS real_jml,
        gcid, a.ref_text
          FROM gl_ap_ar a WHERE a.gaaid={$dccid_detail[$i]}";
        //echo $sql."<br>\r\n";
        $rst = $base->dbquery($sql);
        $detailnote[$i] = $rst->fields['mynote'];
        $invcode[$i] = $rst->fields['invcode'];
        $ref_text[$i] = $rst->fields['ref_text'];
        $invoice[$i] = $rst->fields['invoice'];
        $gcid_invoice_rs[$i] = $rst->fields['gcid'];
      }

      //echo " (({$gcid_invoice_rs[$i]} <> {$val['gcid']}) && ({$val['gcid']}<>0) && ({$gcid_invoice_rs[$i]}<>'')) <br>\r\n";
      if (($gcid_invoice_rs[$i] <> $val['gcid']) && ($val['gcid']<>1) && ($gcid_invoice_rs[$i]<>''))
      {
              echo "\r\n<script>alert('Tidak boleh ada konversi dari foreign currency ke foreign currency');</script>\r\n";
              //$xdebet = $xcredit = $debet_curr_detail[$i] = $credit_curr_detail[$i] = $jocode_detail[$i] = $coacode_detail[$i] = $joid_detail[$i] = $dccid_detail[$i] = $val2['INV'] = $detailnote[$i] = $xdenda = $xpph = $xlain = $val2['outs'] = "";
              continue;
      }

      
    
      $jsmap .= "tmp[$i] = $i;\r\n";
      $totdeb += $debet_detail[$i];
      $totcre += $credit_detail[$i];
      $totdenda += $denda[$i];
      $totdenda_curr += $denda_curr[$i];
      $totpph += $pph[$i];
      $totpph_curr += $pph_curr[$i];
      $totpph4 += $pph4[$i];
      $totlain += $lain[$i];
      $totlain_curr += $lain_curr[$i];
      $val2 = null;
      $val2 = array();
      //$rscc->moveFirst();
    //begin hilmanzaky closecode20071010
      //$val2['INV'] = $rscc->getMenu2("dccid_detail[$i]",$dccid_detail[$i],true,0,true,'onChange="MWJ_findObj(\'debet['.$i.']\').value=\'\';myRestoreMoney(); frm.submit();" '.$readonly);
    //end hilmanzaky closecode20071010
    //begin Luki L addcode20071008
    //$base->db->debug=true;
    $val2['INV'] = ($dccid_detail[$i]?$base->dbGetOne($sql." AND a.gaaid = ".$dccid_detail[$i]):"");
    //$base->db->debug=false;
    //end Luki L addcode20071008
    //begin hilmanzaky addcode20071010
    $tpl->assign("READO",($readonly == "" ? "" : "readonly='true'"));
    $tpl->assign("DSABLE",($readonly == "" ? "" : "disabled"));
    //end hilmanzaky addcode20071010
    $val2['outs'] = $val2['outso'] = '';
      $xcoaid = '';

      //isi yg mana yg harus readonly
      /*
      if ($val['gcid'] != 0)
      {
        //bila currency selain RP maka isi foregin, read only rp
        $val2['ro_creo'] = '';
        $val2['ro_debo'] = 'readonly';
        $total_all += floatval($credit_detail[$i]);
        $total_all_denda += floatval($denda[$i]);
      }
      else
      {
        $val2['ro_debo'] = '';
        $val2['ro_creo'] = 'readonly';
        $total_all += floatval($debet_detail[$i]);
        $total_all_denda += floatval($denda_curr[$i]);
      }
      */
        $total_all += floatval($debet_detail[$i]);
        $total_all_denda += floatval($denda[$i]);
        $total_all_pph += floatval($pph[$i]);
	$total_all_pph4 += floatval($pph4[$i]);
        $total_all_lain += floatval($lain[$i]);
      
      //check1: valid
      if ($dccid_detail[$i] != '')
      {
        
  /* added by hardi 27/05/2009 nambahin (myamount/curr_rate)-total_payment_curr as indolar karena pas dolar dia ga sesuai dengan nominal dolarnya.kalo rupiah ga masalah */
  $sql = "SELECT mynote,myamount,myamount_curr,total_payment,total_payment_curr,format_money(myamount-total_payment) AS jml,
    (myamount-total_payment) AS jml2,
    format_money(myamount_curr-total_payment_curr) AS jml_curr,gcid,curr_rate ,(myamount_curr-total_payment_curr) AS jml_curr_real,
        format_money((myamount-total_payment)/ $curr_rate) AS real_jml,
        gcid,format_money((myamount/curr_rate)-total_payment_curr) as indolar
          FROM gl_ap_ar a WHERE a.gaaid={$dccid_detail[$i]}";
        
        //echo $sql."<br>\r\n";
        $rst = $base->dbquery($sql);
        $detailnote[$i] = $rst->fields['mynote'];
        $gcid_invoice_rs[$i] = $rst->fields['gcid'];
        $curr_rate_old = $rst->fields['gcid'];
        //isi outstanding
        $val2['outs'] = $rst->fields['jml'];

        //remove by hardi 27/05/2009
    $val2['outs2'] = $rst->fields['jml2'];        
    //end remove

        /*$sql = "SELECT xrate FROM gl_curr_rate a, gl_currency b
                  WHERE a.gcid=b.gcid AND b.gcid={$rst->fields['gcid']} AND date('{$val['trans_date']}') between from_date and until_date";*/
    //add by hardi 24/06/2009 ganti dari yang di atas.
    $sql = "SELECT xrate FROM gl_curr_rate a, gl_currency b
        WHERE a.gcid=b.gcid AND b.gcid=$gcid AND a.gcrid={$val['gcrid']}";
    //end add
        $curr_rate_new = floatval($base->dbGetOne($sql));
        //echo "NOW val2['outs']={$val2['outs']} <br>\r\n";
        /*
        if($gcid==0) 
        {                   
          $val2['outs'] = $this->format_money($base,($rst->fields['jml_curr_real'] * $rst->fields['curr_rate']) * ($curr_rate_new/$rst->fields['curr_rate']));          
        }
         */

        //echo "gcid==$gcid curr_rate_old==$curr_rate_old <br>\r\n";
        
        if ($gcid==$curr_rate_old && $gcid==1)
        {
          $val2['outs'] = $rst->fields['real_jml'];
        }
        elseif($gcid==$curr_rate_old && $gcid<>1)
        {
      //remove by hardi $val2['outs'] = $rst->fields['real_jml'];
      //added by hardy
      //$val2['outs2'] = $rst->fields['indolar'];
        //  $val2['outs'] = $rst->fields['indolar'];
        }
        elseif($gcid==1)
        {
          $val2['outs'] = $this->format_money($base,$rst->fields['jml_curr_real'] * $curr_rate_new);
        } 
        else 
        {
          $sql = "SELECT xrate FROM gl_curr_rate a, gl_currency b
                  WHERE a.gcid=b.gcid AND b.gcid={$gcid} AND date('{$val['trans_date']}') between from_date and until_date";
          $curr_rate_rp = floatval($base->dbGetOne($sql));        
          if($curr_rate_rp=='') die('ERROR : Belum Ada Currency Rate untuk tanggal sekarang');
          $val2['outs'] = $this->format_money($base,($rst->fields['jml2'] * $curr_rate_new / $curr_rate_rp));
          //echo "YES: rst->fields['jml_curr_real']={$rst->fields['jml_curr_real']} curr_rate_rp=$curr_rate_rp curr_rate_new=$curr_rate_new <br>\r\n";
          
        }
        //echo "FINAL val2['outs']={$val2['outs']} <br>\r\n";

      }
      else //check2: bila jumlahnya ada nilainya maka invcode nya hrs ada
      {
        $detailnote[$i] = '';
        $val2['COANAME'] = '';
        if (floatval($debet_detail[$i]) != 0 || floatval($credit_detail[$i]) != 0)
        {
          $tval = floatval($debet_detail[$i]) + floatval($credit_detail[$i]);
          $error_msg .= "Baris $j: Kode Invoice untuk transaksi nilai $tval kosong\\n";
        }
      }

      if ($this->get_var('company_changed')=='t' && $this->get_var('cbiid',0)<1)
      {
        $detailnote = array();
      }
    

        //echo "$i: gaaid={$dccid_detail[$i]} curr_rate=$curr_rate : curr_rate_new=$curr_rate_new : debet_detail[i]={$debet_detail[$i]} val['gcrid']={$val['gcrid']} val['gcid']={$val['gcid']} gcid_invoice_rs[i] ={$gcid_invoice_rs[$i]}<br>\r\n";
      //echo "<b>INI: val['gcrid']={$val['gcrid']}:{$val['gcid']}<br><br>\r\n";
      if ($val['gcrid'] == 1) //local currency ...
      {
        $xdebet_curr = $xcredit_curr = $xdenda_curr = $xpph_curr = $xlain_curr = 0;
        $xdebet = floatval($debet_detail[$i]);
        $xcredit = floatval($credit_detail[$i]);
        $xdenda = floatval($denda[$i]);
        $xpph = floatval($pph[$i]);
	$xpph4 = floatval($pph4[$i]);
        $xlain = floatval($lain[$i]);
      }
      elseif (($gcid_invoice_rs[$i] == $val['gcid']) && ($val['cbiid'] != ''))//sama2  bukan rupiah, edit / view mode
      {
        $xdebet = floatval($debet_detail[$i] / $curr_rate);
        $xcredit = floatval($credit_detail[$i] / $curr_rate);
        $xdenda = floatval($denda[$i] / $curr_rate);
        $xpph = floatval($pph[$i] / $curr_rate);
	$xpph4 = floatval($pph4[$i] / $curr_rate);
        $xdebet_curr = floatval($debet_detail[$i]);
        $xcredit_curr = floatval($credit_detail[$i]);
        $xdenda_curr = floatval($denda[$i]);
        $xpph_curr = floatval($pph[$i]);
	$xpph4_curr = floatval($pph4[$i]);
        $xlain_curr = floatval($lain[$i]);
      }
      elseif (($gcid_invoice_rs[$i] == $val['gcid']) && ($val['cbiid'] == ''))//sama2  bukan rupiah, ADD mode
      {
        $xdebet = floatval($debet_detail[$i]);
        $xcredit = floatval($credit_detail[$i]);
	$xpph = floatval($pph[$i]);
        $xpph4 = floatval($pph4[$i]);
        //$xdenda = floatval($denda[$i]);
        $xdebet_curr = floatval($debet_detail[$i]);
        $xcredit_curr = floatval($credit_detail[$i]);
        $xdenda_curr = floatval($denda[$i]);
        $xpph_curr = floatval($pph[$i]);
	$xpph4_curr = floatval($pph4[$i]);
        $xlain_curr = floatval($lain[$i]);
      }
      elseif ($val['cbiid'] == '') // ADD MODE
      {
        $xdebet = floatval($debet_detail[$i]);
        $xcredit = floatval($credit_detail[$i]);
        //$xdenda = floatval($denda[$i]);
        $xdebet_curr = floatval($debet_detail[$i]);
        $xcredit_curr = floatval($credit_detail[$i]);
        $xdenda_curr = floatval($denda[$i]);
        $xpph_curr = floatval($pph[$i]);
        $xlain_curr = floatval($lain[$i]);
      }
      else
      {
        $xdebet = floatval($debet_detail[$i] / $curr_rate);
        $xcredit = floatval($credit_detail[$i] / $curr_rate);
        //$xdenda = floatval($denda[$i] / $curr_rate);
        $xdebet_curr = floatval($debet_detail[$i]);
        $xcredit_curr = floatval($credit_detail[$i]);
        $xdenda_curr = floatval($denda[$i]);
        $xpph_curr = floatval($pph[$i]);
        $xlain_curr = floatval($lain[$i]);
      }
    //added by hardi 26/05/2009- soalnya xdenda harus diisi euy,pas ga diisi error gitu deh 
    $xdenda=floatval($xdenda);

/*
   print('<pre>');
print_r($val);
print_r("
  $xdebet
  $xcredit
  $xdenda
  $xdebet_curr
  $xcredit_curr
  $xdenda_curr
Z  $xpph
X  $xlain
ZZ  $xpph_curr
XX $xlain_curr
  ");
print('</pre>');
exit;
 */
      $xdccid = 'NULL';
      if ($dccid_detail[$i] != '')
      {
        $xdccid = $dccid_detail[$i];
      }
      $tpl->assignDynamic('row', array(
        'GLTDID'  => $i,
        'DEB'     => $xdebet,
        'CRE'     => $xcredit,
        'DEBO'    => $debet_curr_detail[$i],
        'CREO'    => $credit_curr_detail[$i],
        'JOCODE'  => $jocode_detail[$i],
        'COA'     => $coacode_detail[$i],
        'JOID'    => $joid_detail[$i],
        //begin hilmanzaky addcode20071008
        'GAAID'   => $dccid_detail[$i],
        'INVOICE' => $val2['INV'],
        //end hilmanzaky addcode20071008
        'DESC'    => $detailnote[$i],
        'DENDA'   => $xdenda,
        'PPH'   => $xpph,
	'PPH4'   => $xpph4,
        'LAIN'   => $xlain,
        'CBCOA' => $rscoa->getMenu2('coalain[]',$coalain[$i]==''? $coaid_denda:$coalain[$i],false,0),
        'INVNOTE' => $notelain[$i],
      ));
      
      $rscoa->moveFirst();

      
      //check8: nilai tidak ada yg minus
      if ($xdebet < 0 || $xcredit < 0 || $xdebet_curr < 0 || $xcredit_curr < 0)
      {
        $error_msg .= "Baris $j: Nilai tidak boleh minus.\\n";
      }
      
      //if (($xdebet + $xcredit + $xdebet_curr + $xcredit_curr + $xdenda + $xdenda_curr) > 0)
    //begin hilmanzaky editcode20071010 at && dccid_detail[$i] != ''
    if (($xdebet + $xcredit + $xdebet_curr + $xcredit_curr + $xdenda + $xdenda_curr) > 0 && ($dccid_detail[$i] != ''))
    //end hilmanzaky editcode20071010 at && dccid_detail[$i] != ''
      {
        //MENGURANGI piutang
        //TODO: bila ada perbedaan currency?
        //tidak boleh ada foreign<-->foreign
        $sqlc = "SELECT curr_rate,gcid FROM gl_ap_ar a WHERE a.gaaid={$dccid_detail[$i]}";
        $rsc = $base->dbQuery($sqlc);

        //hack, dikali dulu ...
        $xdebet *= $curr_rate;

        if ($gcid_invoice_rs[$i] <> $val['gcid']) //currrency invoice beda dgn currency penerimaan
        {
          if ($gcid_invoice_rs[$i] <> 1) //invoice bukan rupiah
          {
            if ($val['gcid'] <> 1)//penerimaan bukan rupiah
            {
              echo "\r\n<script>alert('Tidak boleh ada konversi dari foreign currency ke foreign currency');</script>\r\n";
              $save = '';
            }
            else //invoice bukan rupiah, penerimaan rupiah
            {

              //nilai sesuai nilai saat invoice
              $myxdebet = ($xdebet / $curr_rate_new) * $rsc->fields['curr_rate'];
              $beda = $myxdebet - $xdebet;
              //echo "{$myxdebet_curr} : {$rsc->fields['curr_rate']} : $curr_rate_new : $xdebet : $myxdebet<br>";
              $myxdebet_curr = $xdebet / $rsc->fields['curr_rate'];

              //bila beda maka ada GAIN/LOSS
              if($beda <> 0)
              {
                $sqlc = "SELECT coaid FROM gl_coa WHERE default_account='MY_CURRENCY_GAIN'";
                $coaid_gain = $base->dbGetOne($sqlc);
                //JURNAL GAIN
                if ($beda > 0) //loss
                {
                  $gdebet = $beda;
                  $gcredit = 0;
                }
                else
                {
                  $gdebet = 0;
                  $gcredit = abs($beda);
                }
                /*$sqlinput[] = "INSERT INTO gl_transdetail 
              (gltid,create_id,modify_id,coaid,debet,credit,reff_id,detailnote) VALUES 
              (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_gain,$gdebet,$gcredit,{$dccid_detail[$i]},'Gain/Loss Penerimaan Invoice: {$detailnote[$i]}')";
              */

                $sql[] = "INSERT INTO gl_transdetail
              (gltid,create_id,modify_id,coaid,debet,credit,reff_id,detailnote,coid,gttid) VALUES
              (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_gain,$xdebet,$xcredit,{$dccid_detail[$i]},'Gain/Loss Pembayaran A/P. {$detailnote[$i]}',".$this->get_var('coid').",64)";
              
              }              
            }

          }
          else //invoice rupiah, penerimaan bukan
          {
            $myxdebet_curr = $xdebet / $curr_rate;
            $myxdebet = $xdebet;
          }



          if ($val['gcid'] == 1) $ar_curr = 0;
          else $ar_curr = $myxdebet_curr;
          
          //piutang
          $sqlinput[] = "INSERT INTO gl_transdetail 
        (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,reff_id,detailnote,curr_rate,coid, other_code,gttid, reff_date) VALUES 
        (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_ap,0,$myxdebet,0,$ar_curr,{$dccid_detail[$i]},'Pembayaran: {$detailnote[$i]}',{$rsc->fields['curr_rate']},".$this->get_var('coid').",'".$invcode[$i]."',64,'$duedate')";
        }
        else //currency invoice == currency penerimaan
        {
          $myxdebet = $xdebet;
          if ($val['gcid'] == 1) 
          {
            $ar_curr = 0;
            $myxdebet_curr = 0;
          }
          else 
          {
            $ar_curr = $xdebet_curr;
            $myxdebet_curr = $xdebet_curr;
          }

          //hutang
         /* $sqlinput[] = "INSERT INTO gl_transdetail 
        (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,reff_id,detailnote,curr_rate) VALUES 
        (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_ar,0,$xdebet,0,$ar_curr,{$dccid_detail[$i]},'Penerimaan: {$detailnote[$i]}',$curr_rate)";
        */
        
        $desc = "Pembayaran A/P Supplier: {$supplier_name} ".' INV#  '. $invcode[$i] .' Supp. Invoice# '.$invoice[$i].' KET: '.$val['DESC'];
        
if($gcid<>1)
{
    //add by hardi 18/06/2009 cari amount awal 
    $bayar=$val2['outs'];
    $gaaid=$val['gaaid'];
    $que="SELECT (gaa.myamount-total_payment) as myamount,gaa.myamount_curr,glt.gltid,glt.reff_id,gaa.curr_rate FROM gl_ap_ar gaa, gl_trans glt 
    WHERE gaa.gaaid=glt.reff_id AND gaa.gaaid=".$gaaid;
    $que2=$base->dbQuery($que);
    
  // variable buat ngecek nyicil atau cash 
  if($debet_detail[$i]<>$val2['outs'])
  {
  $myamount=$debet_detail[$i]*$que2->fields['curr_rate'];
  $sqlinput[] = "INSERT INTO gl_transdetail
    (reff_id,gltid,coaid,debet,credit,debet_curr,credit_curr,detailnote,modify_id,create_id,coid, other_code, gttid, reff_date) 
    VALUES({$dccid_detail[$i]},CURRVAL('gl_trans_gltid_seq')
    ,{$coaid_ap},{$myamount},0,{$debet_detail[$i]},0,     '{$desc}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$this->get_var('coid').",'".$invcode[$i]."',64,'$duedate')";
    //echo $myamount."<br>".$debet_detail[$i];
    //die('');
  }
  else
  {
    $myamount=$que2->fields['myamount'];
        
//end add
        //query yang ke tiga - signed by hardi
  $sqlinput[] = "INSERT INTO gl_transdetail
    (reff_id,gltid,coaid,debet,credit,debet_curr,credit_curr,detailnote,modify_id,create_id,coid, other_code, gttid, reff_date) 
    VALUES({$dccid_detail[$i]},CURRVAL('gl_trans_gltid_seq')
    ,{$coaid_ap},{$myamount},0,".$val2['outs2'].",0, '{$desc}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$this->get_var('coid').",'".$invcode[$i]."',64,'$duedate')";
  }
}else
  {
    $sqlinput[] = "INSERT INTO gl_transdetail
      (reff_id,gltid,coaid,debet,credit,debet_curr,credit_curr,detailnote,modify_id,create_id,coid, other_code, gttid, reff_date) 
      VALUES({$dccid_detail[$i]},CURRVAL('gl_trans_gltid_seq'),{$coaid_ap},{$myxdebet},0      ,".$myxdebet_curr.",0,'{$desc}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$this->get_var('coid').",'".$invcode[$i]."', 64, '$duedate')";
  }
}

        //cashbank_inout_detail
        $mycoalain = $coalain[$i];
        if ($coalain[$i]=='') $mycoalain = 'NULL';
        $to_bank = $xdebet - $xdenda - $xpph - xlain;
		$to_bank_curr=$xdebet-$xdenda - $xpph - xlain;
        /*$sql = "INSERT INTO cashbank_inoutdetail (modify_id,create_id,cbiid,cbdnote,credit,credit_curr,coaid,ref_id,denda,denda_curr,pph,pph_curr,biaya_lain,biaya_lain_curr, coaid_lain,note_lain) 
          VALUES (".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq'),'{$detailnote[$i]}',$xdebet,$xcredit_curr,".$coaid_ar.",{$dccid_detail[$i]},".floatval($xdenda).",".floatval($xdenda_curr).",".floatval($xpph).",".floatval($xpph_curr).",".floatval($xlain).",".floatval($xlain_curr).", $mycoalain ,'{$notelain[$i]}')";
        $sqlinput[] = $sql;*/
        
        
        
        
        
        $sql = "INSERT INTO cashbank_inoutdetail 
          (debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid) 
          VALUES ({$myxdebet},0,{$dccid_detail[$i]},".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.
          ",CURRVAL('cashbank_inout_cbiid_seq'),'Pembayaran A/P Supplier: {$supplier_name} INV# {$invcode[$i]}, Supp. Invoice# {$invoice[$i]}, Ket: ".str_replace("'"," ",$detailnote[$i])."',{$to_bank_curr},0,".$coaid_ap.")";
          
        $sqlinput[] = $sql;
          
          

        //kurangi A/R
        $sql = "UPDATE gl_ap_ar SET total_payment=total_payment+$myxdebet, total_payment_curr=total_payment_curr+$to_bank_curr WHERE gaaid={$dccid_detail[$i]}";
        $sqlinput[] = $sql;

        //denda debet
        if (($xdenda + $xdenda_curr) > 0)
        {
          if ($xdenda == '')
          {
            $xdenda = $xdenda_curr * $curr_rate;
          }
          /*$sqlinput[] = "INSERT INTO gl_transdetail 
          (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,reff_id,detailnote,curr_rate) VALUES 
          (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",{$coalain[$i]},$xdenda,0,$xdenda_curr,0,{$dccid_detail[$i]},'Lain-Lain: {$detailnote[$i]} {$notelain[$i]}',$curr_rate)";*/
          //(CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_denda,$xdenda,0,$xdenda_curr,0,{$dccid_detail[$i]},'Denda / Penalti Penerimaan: {$detailnote[$i]}',$curr_rate)";
          
          $desc = "POTONGAN. Pembayaran A/P Supplier: {$supplier_name} ".str_replace("'"," ",$detailnote[$i]);
          
          //insert POT
          $sqlinput[] = "INSERT INTO gl_transdetail
            (reff_id,gltid,coaid,debet,credit,debet_curr,credit_curr,detailnote,modify_id,create_id, gttid, reff_date,coid) 
            VALUES({$dccid_detail[$i]},CURRVAL('gl_trans_gltid_seq')
            ,{$coaid_pot},0,{$xdenda},0,$xdenda_curr,          '{$desc}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",64, '$duedate',".$this->get_var('coid').")";
        }

        //pph debet
        if (($xpph + $xpph_curr) > 0)
        {
          if ($xpph == '')
          {
            $xpph = $xpph_curr * $curr_rate;
          }
          /*$sqlinput[] = "INSERT INTO gl_transdetail 
          (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,reff_id,detailnote,curr_rate) VALUES 
          (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_pph,$xpph,0,$xpph_curr,0,{$dccid_detail[$i]},'PPH 23 Penerimaan: {$detailnote[$i]}',$curr_rate)";*/
          
          //insert PPH
          
          $desc = "PPH 23. Pembayaran A/P Supplier: {$supplier_name} ".str_replace("'"," ",$detailnote[$i]);
          
          $sqlinput[] = "INSERT INTO gl_transdetail
            (reff_id,gltid,coaid,debet,credit,debet_curr,credit_curr,detailnote,modify_id,create_id, gttid,coid) 
            VALUES({$dccid_detail[$i]},CURRVAL('gl_trans_gltid_seq')
            ,{$coaid_pph},0,{$xpph},0,$xpph_curr,            '{$desc}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.", 64,".$this->get_var('coid').")";
        }

	//pph debet
        if (($xpph4 + $xpph_curr4) > 0)
        {
          if ($xpph4 == '')
          {
            $xpph4 = $xpph_curr4 * $curr_rate;
          }
          /*$sqlinput[] = "INSERT INTO gl_transdetail 
          (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,reff_id,detailnote,curr_rate) VALUES 
          (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_pph,$xpph,0,$xpph_curr,0,{$dccid_detail[$i]},'PPH 23 Penerimaan: {$detailnote[$i]}',$curr_rate)";*/
          
          //insert PPH
          
          $desc = "PPH 4. Pembayaran A/P Supplier: {$supplier_name} ".str_replace("'"," ",$detailnote[$i]);
          $coaid_pph4 = 4968; //harcode dulu
          
          $sqlinput[] = "INSERT INTO gl_transdetail
            (reff_id,gltid,coaid,debet,credit,debet_curr,credit_curr,detailnote,modify_id,create_id, gttid,coid) 
            VALUES({$dccid_detail[$i]},CURRVAL('gl_trans_gltid_seq')
            ,{$coaid_pph4},0,{$xpph4},0,$xpph4_curr,            '{$desc}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.", 64,".$this->get_var('coid').")";
        }
        /*//biaya lain debet
        if (($xlain + $xlain_curr) > 0)
        {
          if ($xlain == '')
          {
            $xlain = $xlain_curr * $curr_rate;
          }
          $sqlinput[] = "INSERT INTO gl_transdetail 
          (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,reff_id,detailnote,curr_rate) VALUES 
          (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_lain,$xlain,0,$xlain_curr,0,{$dccid_detail[$i]},'Biaya Bank Penerimaan: {$detailnote[$i]}',$curr_rate)";
        }*/

      }
     
      foreach ($val2 as $kk=>$vv)
      {
        $tpl->assignDynamic('row',strtoupper($kk),$vv);
      }

      $tpl->parseConcatDynamic('row');
    }



//check error
if ($save == 't')

    {
        
      $trans_date = dateparse::iddate2isodate($val['trans_date']);
      /*$sqlinput_trans = "INSERT INTO gl_trans (gttid,reff_id,create_id,modify_id,glstatus,trans_date,description,gcid,curr_rate) 
        VALUES (8,CURRVAL('cashbank_inout_cbiid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",4,'$trans_date','A/R Penerimaan Dari Customer, {$val['DESC']}',$gcid,$curr_rate)";
      */
      /*$supplier_name = $base->dbGetOne("SELECT coname
        from company a
        where coid={$val['coid']}");*/
      $desc = "Pembayaran A/P Supplier: {$supplier_name} ".' via TRANSFER# '. $val['cek'] .' TGL: '.$trans_date.' KET: '.$val['DESC'];
      $gaaid = $this->get_var('gaaid');
      
      $sqlinput_trans = "INSERT INTO gl_trans(gttid,description,trans_date,modify_id,create_id,reff_id,cbiid, gcid, curr_rate,coid) 
        VALUES(64,'{$desc}','$trans_date'
        ,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$gaaid,CURRVAL('cashbank_inout_cbiid_seq'),$gcid,$curr_rate,".$this->get_var('coid').")";
      
      //gl_trans
      $sqlinput[1] = $sqlinput_trans;

      //cari coaid bank
      $sql = "SELECT reffid FROM company0 WHERE coid={$val['bank_id']}";
      $coaid_bank = $base->dbGetOne($sql);
      if ($coaid_bank == '')
      {
        $error_msg = "SETUP ERRROR: Bank belum memiliki akun COA";
      }
      if ($gcid != 1)
      {
        $total_local = $total_all * $curr_rate;
        $total_curr = $total_all;
        //$to_bank_curr = ($total_all * (1 - ($val['PPH']/100))) - $total_all_denda;
        $to_bank_curr = $total_all - $total_all_denda - $total_all_pph - $total_all_pph4 - $total_all_lain;
        $to_bank_local = $to_bank_curr * $curr_rate;
        //$to_pph_curr = $total_all * ($val['PPH']/100);
        $to_pph_curr = $total_all_pph;
	$to_pph4_curr = $total_all_pph4;
        $to_pph_local = $to_pph_curr * $curr_rate;
	$to_pph4_local = $to_pph4_curr * $curr_rate;
        $to_lain_curr = $total_all_lain;
        $to_lain_local = $total_all_lain * $curr_rate;
      }
      else
      {
        $total_curr = 0;
        $total_local = $total_all;
        //$to_bank_local = ($total_all * (1-($val['PPH']/100))) - $total_all_denda;
        $to_bank_local = $total_all - $total_all_denda - $total_all_pph - $total_all_pph4 - $total_all_lain;
        ///////$to_bank_curr = $to_bank_local * $curr_rate;
        $to_bank_curr = 0;
        //$to_pph_local = $total_all * ($val['PPH']/100);
        $to_pph_local = $total_all_pph;
	$to_pph4_local = $total_all_pph4;
        $to_lain_local = $total_all_lain;
        //$to_pph_curr = $to_pph_local * $curr_rate;
        $to_pph_curr = 0;
	$to_pph4_curr = 0;
        $to_lain_curr = 0;
      }
        
      //echo "total_all=$total_all total_all_denda=$total_all_denda to_bank_local=$to_bank_local<br>===========<br>";

      //debet ke bank
      /*$sqlinput[] = "INSERT INTO gl_transdetail 
          (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,detailnote) VALUES 
          (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_bank,$to_bank_local,0,$to_bank_curr,0,'Kas/Bank Penerimaan: {$val['DESC']} ; {$val['cek']}')";*/
      
        //add by hardi 18/06/2009 cari amount awal 
        $bayar=$val2['outs'];
        $gaaid=$val['gaaid'];
        $que="SELECT (gaa.myamount-gaa.total_payment) as myamount,glt.gltid,glt.reff_id,gaa.curr_rate FROM gl_ap_ar gaa, gl_trans glt 
        WHERE gaa.gaaid=glt.reff_id AND gaa.gaaid=".$gaaid;
        $que2=$base->dbQuery($que);

  if($to_bank_curr<>$val2['outs'])
  {
  $myamount=$to_bank_curr*$que2->fields['curr_rate'];;
  }else{
  $myamount=$que2->fields['myamount'];
  }
  //echo $myamount."<BR>".$to_bank_curr."<BR>".$curr_rate_new;
        //end add
      $desc = "Pembayaran A/P Supplier: {$supplier_name} ".' via TRANSFER# '. $val['cek'] .' TGL: '.$trans_date.' KET: '.$val['DESC'];
      
      $sqlinput[] = "INSERT INTO gl_transdetail
            (gltid,coaid,debet,credit,debet_curr,credit_curr,detailnote,modify_id,create_id, curr_rate,gttid,coid) 
            VALUES(CURRVAL('gl_trans_gltid_seq'),{$coaid_bank},0,{$to_bank_local},0,".$to_bank_curr.",
          '{$desc} ".$val['cek']."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$curr_rate,64,".$this->get_var('coid').")";
          
          
    /*add by hardi 18/06/2009 buat ngitung NILAi create AP awal apakah beda dgn AP Payment dlm foreign currency*/
    //nilai sesuai nilai saat invoice
if($val['gcid']<>1)
  {
    //if($to_bank_curr==$val2['outs'])
    //{
        $gltid=$que2->fields['gltid'];
        $reff_id=$que2->fields['reff_id'];

        $myxdebet = ($to_bank_local / $curr_rate_new) * $curr_rate_new;
        $beda = $myamount - $myxdebet;
              
        //echo $beda."<BR>".$myamount."<BR>".$myxdebet;
        //die('test');
              //echo "{$myxdebet_curr} : {$rsc->fields['curr_rate']} : $curr_rate_new : $xdebet : $myxdebet<br>";
              $myxdebet_curr = $xdebet / $rsc->fields['curr_rate'];

              //bila beda maka ada GAIN/LOSS
              if($beda <> 0)
              {
                //JURNAL GAIN
                if ($beda > 0) //loss
                {
        $sqlc = "SELECT coaid FROM gl_coa WHERE default_account='MY_CURRENCY_GAIN'";
                $coaid_gain = $base->dbGetOne($sqlc);
                  $gdebet = 0;
                  $gcredit = abs($beda);
                }
                else
                {
        $sqlc = "SELECT coaid FROM gl_coa WHERE default_account='MY_CURRENCY_LOSS'";
                $coaid_gain = $base->dbGetOne($sqlc);
                  $gdebet = ABS($beda);
                  $gcredit = 0;
                }

      //echo $que2->fields['myamount'];
      //die('hardi');
      $note= $val['cek'];
       $sqlinput[] = "INSERT INTO gl_transdetail 
      (gltid,create_id,modify_id,coaid,debet,credit,reff_id,detailnote, gttid,coid) VALUES 
      (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_gain,$gdebet,$gcredit,$reff_id,'Gain/Loss Pembayaran Invoice: $note',64,".$this->get_var('coid').")";
              
              }     
    //}else
    //{
      //echo "<script> alert ('System ini belum bisa melakukan pembayaran cicilan dengan mata Uang asing. 
	  //Amount  harus sama dengan Outstanding.');self.history.back();";

      //echo "<input type=\"button\" onclick=\"self.history.back()\" value=' BACK '>";
      //die('');
    //}
        //end add by hardi

      //debet ke PPH
      if ($to_pph_local>0)
      {
        /*
        $sqlinput[] = "INSERT INTO gl_transdetail 
          (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,detailnote) VALUES 
          (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_pph,$to_pph_local,0,$to_pph_curr,0,'PPH 23 Penerimaan: {$val['DESC']} ; {$val['cek']}')";
        */
      }

      //debet ke biaya bank
      if ($to_lain_local>0)
      {
        /*
        $sqlinput[] = "INSERT INTO gl_transdetail 
          (gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,detailnote) VALUES 
          (CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_lain,$to_lain_local,0,$to_lain_curr,0,'Biaya Bank Penerimaan: {$val['DESC']} ; {$val['cek']}')";
        */
      }
    //add by hardi - end if nya
  }
      
      
      //cashbank_inout
      $trans_date = dateparse::iddate2isodate($val['trans_date']);
      $paytype = 3;
      $supplier_name = $base->dbGetOne("SELECT coname
        from company0 a
        where coid={$val['coid']}");
      
      /*$sql = "INSERT INTO cashbank_inout (cbitype,cbistatus,create_id,modify_id,paycode,cbinote,coid,bank_id,gcid,pay_amount,pay_amount_curr,form_id,pph,pph_curr,taxnote,cbidate) VALUES 
        (1,4,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'{$val['cek']}','{$val['DESC']}',{$val['coid']},{$val['bank_id']},$gcid,$total_local,$total_curr,(SELECT COALESCE(MAX(form_id)+1,1) FROM cashbank_inout WHERE cbitype=1 AND date_part('YEAR',cbidate)=date_part('YEAR','$trans_date'::timestamp)),$to_pph_local,$to_pph_curr,'{$val['TAXNOTE']}','$trans_date')";
      $sqlinput[0] = $sql;*/
      
      
      $form_id = $base->dbGetOne("SELECT coalesce(count(a.form_id),0)+1
        from cashbank_inout a
        where a.cbitype=2 and (to_char(a.cbidate,'YY')=to_char(CURRENT_DATE,'YY'))");

      $sql = "INSERT INTO cashbank_inout 
        (form_id,coid,payket,paycode,paydate,paytype,cbitype,cbistatus,cbinote,cbidate,is_valid,modify_id,create_id,bank_id,gcid,pph,pot, curr_rate, gcrid, pph_4) 
        VALUES ($form_id,{$val['coid']},'".$val['DESC']."','".$val['cek']."','".$trans_date."',$paytype,2,4,'Pembayaran A/P Supplier: {$supplier_name} ".$val['DESC']."','".$trans_date."','t',".
        $_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",{$val['bank_id']},$gcid,$to_pph_local,$xdenda,$curr_rate,".$this->get_var('gcrid').",$to_pph4_local)";   
        
        
        
        $sqlinput[0] = $sql;

      
      
      if ($error_msg != '')
      {
        $val['ALERT'] = "alert('ERROR INPUT\\n $error_msg');";
      }
      else
      {
        
        //print_r($val);echo "<br>";print_r($val2);echo "<br>";
        //print_r($sqlinput);exit;
        //print_r($this->P);print_r($sqlinput);exit;
      //echo $val2['outs2']."<br>";
    //echo $to_bank_curr;
    //echo $val2['outs'];
   // echo "myxdebet_curr : ".$myxdebet_curr."<br>";
    //echo "myxdebet : ".$myxdebet."<br>";

      //print('<pre>');
      //print_r($sqlinput);
      //print('</pre>');
      //die();
      
        
        // add by UQ 4 autoposted GL
        $sqqq     = "select a.setup_value from global_setup a
          where a.setup_group='accounting' and a.setup_name='auto_posting'";
        $autopost = ($base->dbGetOne($sqqq))=='t'?true:false;
        if ($autopost)
        {
          $sqqq       = "update gl_trans set is_posted=true where gttid=64 and gltid=CURRVAL('gl_trans_gltid_seq')";
          $sqlinput[] = $sqqq;
        }
        
        $ret = $base->array_trans_execute($sqlinput,false); //cx : true tuk debug query
        if ($ret == '')
        {
          //return $this->redirect("?mod=cashbank_receive&__submenu=2&cmd=list_multi&".MYSID);
          $sql = "SELECT CURRVAL('cashbank_inout_cbiid_seq')";
          $new_cbiid  = $base->dbGetOne($sql);
          return $this->redirect("?mod=finance_ap&__submenu=1&cmd=payment_manual_ap&gaaid=".$val['gaaid']."&coid=".$val['coid']."&cbiid=$new_cbiid&".MYSID);
        }
        else
        {
          $ret = str_replace("\r","",str_replace("\n","",str_replace("'","",$ret)));
          $val['ALERT'] = "alert('ERROR DB\\n $ret');";
          echo "ERROR $ret <br><br>=============<br>";
      echo "<pre>";
          print_r($sqlinput);
      echo "</pre>";
        }
      }
    }

    //sesuaikan lagi
    if ($val['gcid'] <> 1)
    {
      $totdeb /= $curr_rate;
      $totdenda /= $curr_rate;
      $totlain /= $curr_rate;
      $totpph /= $curr_rate;
      $totpph4 /= $curr_rate;
      $totcre /= $curr_rate;
    }
    $val['TDEB'] = $this->format_money($base,$totdeb);
    $val['TDENDA'] = $this->format_money($base,$totdenda);
    $val['TLAIN'] = $this->format_money($base,$totlain);
    $val['TPPH'] = $this->format_money($base,$totpph);
    $val['TPPH4'] = $this->format_money($base,$totpph4);
    //$val['TALL'] = $this->format_money($base,floatval($totdeb) * floatval($val['PPH']/100));
    //$val['TALLPPH'] = $this->format_money($base,($totdeb-(floatval($totdeb) * floatval($val['PPH']/100))-$totdenda));
    $val['TALLPPH'] = $this->format_money($base,($totdeb-$totdenda-$totpph-$totpph4-$totlain));
    $val['TCRE'] = $totcre;
    $val['UNBAL'] = $totdeb - $totcre;
    $val['BALANCE'] = $totdeb - $totcre;
    $val['NUMLINE'] = $numline;


    $tpl->Assign(array(
      //'OPS'   =>  "Tambah",
      'CMD'   =>  "payment_manual_ap",
      'SID'   =>  MYSID,
      'MAP'   =>  $jsmap,
      'NUMLINE' => $numline,
    ));
    
    foreach ($val as $k=>$v)
    {
      $tpl->Assign(strtoupper($k),$v);
    }
  
    $sqg = "select a.gltid,format_glcode(a.trans_date,c.prefix_code,a.reff_id,a.gltid) AS kodegl
        from gl_trans a, cashbank_inout b, gl_transtype c
        where a.gttid=62 and a.cbiid=b.cbiid AND a.gttid=c.gttid
            and b.cbitype=2 and b.cbiid=".$this->get_var('cbiid',0);
    $rg = $base->dbQuery($sqg);
    if(!$rg->EOF)
    {   
      $gl = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$rg->fields['gltid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$rg->fields['kodegl'].'</a>';
      $tpl->assign('VGL', $gl);
    } 
      else 
    {
      $tpl->assign('VGL', '');
    }

    $this->tpl = $tpl;
  }/*}}}*/ 
  
  function sub_cancel_payment_manual_ap ($base)/*{{{*/
  {
    $base->db->debug = false;
    $gaaid = $this->get_var('gaaid', 0);
	
	
    $time  = time();
	$sql_ref_id=$base->dbgetone("select ap_ref_id from gl_ap_ar where gaaid = '$gaaid'");
	$updater = $base->dbQuery("UPDATE gl_ap_ar SET mystatus = 1      
                             WHERE gaaid='$sql_ref_id'");
							 
	
    
    $sql  = "SELECT * FROM gl_ap_ar WHERE gaaid={$gaaid}";
    $rscek = $base->dbquery($sql);
	
    $due_day = $this->get_var('due_day',7);
    $due_date = $base->dbGetOne("SELECT to_char(DATE(mydate)+'$due_day days'::interval,'yyyy-mm-dd') FROM gl_ap_ar a WHERE a.ref_text='".$this->get_var('ref_text')."' AND a.coid=".$this->get_var('coid'));
    
    $myrec = array(
      'gaaid'   => ($gaaid==0 ? $base->dbGetOne("SELECT nextval('gl_ap_ar_gaaid_seq')") : $gaaid),
      'mydate'  => (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $this->get_var('mydate',date('d-m-Y')), $regs) ? 
                    "{$regs[3]}-{$regs[2]}-{$regs[1]}" : 
                    date('Y-m-d')),
      'ardate'  => (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $this->get_var('ardate',date('d-m-Y')), $regs) ? 
                    "{$regs[3]}-{$regs[2]}-{$regs[1]}" : 
                    date('Y-m-d')),
      'duedate' => $due_date,
//      'duedate' => (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $this->get_var('duedate',date('d-m-Y')), $regs) ? 
//                    "{$regs[3]}-{$regs[2]}-{$regs[1]}" : 
//                    date('Y-m-d')),
      'coaid'   => $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='V_LIABILITY_ACCT'"),
      'coid'    => $this->get_var('coid'),
      'mytype'  => 1,
      'myamount'=> 0,
      //'retensi_amount'=> $this->get_var('dpamount',0) + (-1 * $this->get_var('odpamount',0)), //bila minus maka outstanding dp, bila plus maka dp
      'retensi_amount'=> $this->get_var('dpamount',0),
      'odpamount'=> $this->get_var('odpamount',0),
      'mynote'  => $this->get_var('mynote'),
      'ap_ref_id'   => $this->get_var('poid'),

      'create_time' => $gaaid==0 ? $time : null,
      'create_id'   => $gaaid==0 ? $_SESSION['userdata']->pid : null,
      'modify_time' => $time,
      'modify_id'   => $_SESSION['userdata']->pid,
      'mystatus'    => $this->get_var('mystatus'),
      'ref_text'    => $this->get_var('ref_text'),
      'ppn_amount'  => 0,
      
      'discount_amount' => 0,
      'biaya_transport' => $this->get_var('biaya_transport', 0),

      'discount'  => $this->get_var('discount',0),  // dalam persen keneh
      'ppn'       => $this->get_var('ppn', 0),      // dalam persen keneh
      'transport' => $this->get_var('biaya_transport', 0),// udah nilainya (bukan dalam persen)

      // Add by UQ for Currency
      'gcid' => $this->get_var('gcid', 1),
      'curr_rate' => $this->get_var('gcrid', 1),
      // add by uq for faktur_pajak & pph
      'pph'       => $this->get_var('pph', 0),      // dalam persen keneh      
      'faktur_pajak' => $this->get_var('faktur_pajak', ""),      
      'pph_amount'  => 0,
    );

    $rec = $this->P;
    //pau: masukin die_date
    $rec['due_date'] = $due_date;

    $sqlcc = array(); 

    $sqlcc[] = "";
    
  
  
    // item invoice
    $tdid_tpo   = $this->get_var('price_m2', array());
    $time       = time();
    $myamount   = 0;      // jumlah A/P supplier
    $oriamount  = 0;      // jumlah A/P pada saat tpo

    if (is_array($tdid_tpo)) foreach ($tdid_tpo as $i => $v)
    {
      // update tpo
      $sql  = "SELECT * FROM transfer_detail_tpo WHERE tdid_tpo={$i}";
      $rs   = $base->dbQuery($sql);
      $mytdid_tpo = $rs->fields['tdid_tpo'];
      $data = array(
        
        //*** After Modified by UQ for Adding Currency
        'invoice_price' => $v * $myrec['curr_rate'],
        'invoice_price_curr' => $v,//$myrec['gcid'] == 0 ? 0 : $v ,//PAU: bila gcid=0 tdk diisi
        'modify_id'     => $_SESSION['userdata']->pid,
        'modify_time'   => $time,
        'invoice_price_list'  => $rs->fields['pcs_count']*$v,  
        // ga pake diskon, diskon tidak per item cenah
      );
      $myamount   += $data['invoice_price_list'];
      $oriamount  += $rs->fields['pcs_count']*$rs->fields['price_m2'];

      $sql  = $base->db->getUpdateSQL($rs, $data);
      if ($sql!='') $sqlcc[] = $sql;

      // simpan invoice detail
      $sql  = "SELECT * FROM gl_ar_ap_others WHERE gaaid={$myrec['gaaid']} AND reff_id={$i}";
      $rs   = $base->dbQuery($sql);
      $data = array(
        'gaaid'       => $myrec['gaaid'],
        'reff_id'     => $i,
        'modify_id'   => $_SESSION['userdata']->pid,
        'modify_time' => $time,
        'create_id'   => $rs->EOF ? $_SESSION['userdata']->pid : null,
        'create_time' => $rs->EOF ? $time : null
      );
      
      if ($myrec['mystatus']!=0)
      {
        $sql  = $rs->EOF ? $base->db->getInsertSQL($rs, $data) : $base->db->getUpdateSQL($rs, $data);
      }
      else
      {
        //pau: reset jadi nol
        $sql1 = "UPDATE transfer_detail_tpo SET invoice_price=NULL, invoice_price_curr=NULL WHERE tdid_tpo=$mytdid_tpo";
        $sqlcc[] = $sql1;

        if (!$rscek->EOF && ($rscek->fields['mystatus']>=4)) //sudah ada approval
        {
          $sql = '';
        }
        else //blm di approved, hapus saja
        {
          $sql  = "DELETE FROM gl_ar_ap_others WHERE gaaid={$myrec['gaaid']} AND reff_id={$i}";
        }
      }

      if ($sql!='') $sqlcc[] = $sql;
    }//item invoice

    $myamount += $myrec['retensi_amount'];
    //echo "myamount1=$myamount<br>\r\n";
    $myamount -= $myrec['odpamount'];
    //echo "myamount2=$myamount<br>\r\n";
    // hitung-hitung amount nih
    $ppv      = $oriamount - $myamount;
    $discount = ($myrec['discount'] / 100) * $myamount;
    $biaya    = $myrec['transport'];
    $ppn      = ($myrec['ppn'] / 100) * ($myamount - $discount + (PPN_SETELAH_BIAYA ? $biaya : 0));
    // Add by UQ ADD PPH
    $pph      = ($myrec['pph'] / 100) * ($myamount - $discount + (PPN_SETELAH_BIAYA ? $biaya : 0));    
    // modified by uQ
    //$myamount = $myamount + $ppn - $discount + $biaya;
    $myamount = $myamount + $ppn + $pph - $discount + $biaya;
    //echo "myamount3=$myamount<br>\r\n";


    //*** Before Modified by UQ for Adding Currency
    /*
    $myrec['myamount']    = $myamount;
    $myrec['ppn_amount']  = $ppn;
    $myrec['biaya_transport'] = $biaya;
    $myrec['discount_amount'] = $discount;
         */
    //*** After Modified by UQ for Adding Currency
    $myrec['myamount']    = $myamount * $myrec['curr_rate'];
    $myrec['ppn_amount']  = $ppn * $myrec['curr_rate'];
    $myrec['pph_amount']  = $pph * $myrec['curr_rate'];
    $myrec['biaya_transport'] = $biaya * $myrec['curr_rate'];
    $myrec['discount_amount'] = $discount * $myrec['curr_rate'];
    $myrec['myamount_curr']    = $myamount;//$myrec['gcid'] == 0 ? 0 : $myamount;
    $myrec['ppn_amount_curr']  = $ppn;//$myrec['gcid'] == 0 ? 0 : $ppn;
    $myrec['pph_amount_curr']  = $pph;
    $myrec['biaya_transport_curr'] = $biaya;//$myrec['gcid'] == 0 ? 0 : $biaya;
    $myrec['discount_curr'] = $discount;//$myrec['gcid'] == 0 ? 0 : $discount;

    $myrec['retensi_amount_curr'] = $myrec['retensi_amount'];
    $myrec['retensi_amount'] = $myrec['retensi_amount_curr'] * $myrec['curr_rate'];
    //pau: bila ap ada pembalik outs.dp maka minus
    if (floatval($myrec['odpamount']) > 0)
    {
      //cek
      if ($myrec['retensi_amount'] > 0)
      {
      }
      $myrec['retensi_amount_curr'] = -1 * $myrec['odpamount'];
      $myrec['retensi_amount'] = -1 * $myrec['odpamount'] * $myrec['curr_rate'];
    }



    $sql  = "SELECT * FROM gl_ap_ar WHERE gaaid={$myrec['gaaid']}";
    $rs   = $base->dbQuery($sql);

    if ($myrec['mystatus']!=0)
    { 
      //pau: nilai total hrs lebih dari 0
      if ($myrec['myamount']<0)
      {
        $this->tpl = $base->getMessagePage('Error Input: Nilai A/P harus lebih besar dari 0.'.$base->kcfg['backh']);
        return;
      }

      //pau: cek salah satu pembalik atau dp harus nol
      if ((floatval($myrec['odpamount']) > 0) && ($myrec['retensi_amount'] > 0))
      {
        $this->tpl = $base->getMessagePage('Error: Nilai DP dan Pembalik DP salah satunya harus NOL. '.$base->kcfg['backh']);
        return;
      }

      $sql  = $rs->EOF ? $base->db->getInsertSQL($rs, $myrec) : $base->db->getUpdateSQL($rs, $myrec);
      //pau, update supplier invoice
      $sqlcc[] = "UPDATE gl_ap_ar SET mystatus=4 WHERE mytype=2 AND ref_text='{$myrec['ref_text']}' AND coid=".intval($rs->fields['coid']);
      //$sqlcc[] = "UPDATE gl_ap_ar SET mystatus=4 WHERE gaaid={$myrec['gaaid']}";
    }
    else //0, cancel a/p
    { 
      if (!$rscek->EOF && ($rscek->fields['mystatus']>=4)) //sudah ada approval
      {
        $sql = "UPDATE gl_ap_ar SET mytype=4,modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gaaid=$gaaid";
        loadclass('modules.accounting');
        //cari gltidnya
        $sqlc = "SELECT gltid FROM gl_trans a WHERE a.gttid=62 AND a.reff_id=$gaaid";
        $gltid = $base->dbGetOne($sqlc);
        if ($gltid != '')
        { 
          $app = new accounting($base,'_dummy');
          $jsql = $app->sub_make_reverse_journal($base,$gltid,true,'RECLASS JURNAL:A/P, ');
		 // echo "$jsql";
		  //die ('boong');
          if (is_array($jsql))
          {
            foreach ($jsql as $kk=>$vv)
            {
              $sqlcc[] = $vv;
            }
          }
        }
      }
      else //blm ada approval
      {
        $sql = "delete FROM gl_ap_ar WHERE gaaid={$myrec['gaaid']}";
      }
    }
    
    $sqlcc[0] = $sql;

  
        
    if($myrec['mystatus']==0) 
    {
      $sqlcc[] = "update gl_ap_ar set mystatus =1 where coid=".$myrec['coid']." and ref_text='".$myrec['ref_text']."'";
    }
    
    
	$sqlcc[] = "UPDATE gl_ap_ar SET mystatus=1 WHERE ref_text='".$rscek->fields['invoice']."' AND mytype=2";
	
	
	$sql_chekk = $base->dbgetone ("SELECT gltid FROM gl_trans a WHERE a.gttid=62 AND a.reff_id=$gaaid");
	$sqll = "SELECT reverse_journal_by_gltid($sql_chekk) ";
	$okk = $base->dbquery($sqll);
	
    $ok = true;        
    $base->db->beginTrans();
    foreach ($sqlcc as $k=>$v)
    {
      if (!$ok) break;
      $ok = $base->db->Execute($v);
    }
    if ($ok) $base->db->commitTrans();
    else
    {
      $errmsg = $base->db->ErrorMsg();
      $base->db->rollbackTrans();
      $this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);
      $base->kcfg['soft_error'] = false;
      return;
    }
    
    $base->kcfg['soft_error'] = false;

    if ($myrec['mystatus']==0 && !$rscek->EOF && ($rscek->fields['mystatus']>=4)) //sudah ada approval
    {
	  //die();
      $this->tpl = $base->getMessagePage('Canceling okey. Please wait ...<script language="javascript">location.replace(\'?mod=finance_ap&cmd=list_manual_ap&__submenu=1&'.MYSID.'\');</script>\')');
    }
    /*elseif ($myrec['mystatus']<>0)
    {
	  //die();
      $this->tpl = $base->getMessagePage('Insert OK. Please wait ...<script language="javascript">location.replace(\'?mod=finance_ap&cmd=input_ap&gaaid='.$myrec['gaaid'].'&__submenu=5&'.MYSID.'\');</script>\')');
    }
    else
    {
	  //die();
      $this->tpl = $base->getMessagePage('Insert OK. Please wait ...<script language="javascript">location.replace(\'?mod=finance_ap&cmd=list_ap&__submenu=5&'.MYSID.'\');</script>\')');
    }*/
        
  }/*}}}*/ 
  
  function sub_act_cancel_ap_payment($base)/*{{{*/
  { 
    $cbiid = $this->get_var('cbiid',0);
	$gaaid = $this->get_var('gaaid',0); 
	$gltidd = $this->get_var('gltid',0);    
   	//echo "$cbiid";
	//die ();
	
	$sql_cek = "select gaaid from gl_ap_ar where ap_ref_id = '$gaaid' and cbiid is not NULL order by gltid DESC limit 1";
    $base->db->debug =false;
    //die();
    if ($cbiid>0)
    {
      $base->db->beginTrans();  //update status di gl_ap_ar biar bisa di gunakan kembali
	  
		
      // - update status cashbank_inout jadi 5
      $gltid = $base->dbGetOne("SELECT max(a.gltid) as gltid FROM gl_trans a
                                INNER JOIN cashbank_inout b on a.reff_id=b.cbiid 
                                WHERE a.gttid=62 AND b.cbitype=2 and b.cbiid=".$cbiid);
      //die();
      $ok = $base->dbQuery("UPDATE cashbank_inout SET cbistatus=5,modify_id=".$_SESSION['userdata']->pid.",modify_time=now() where cbiid=".$cbiid);
      
      if($ok)
      //$ok = $base->dbQuery("SELECT reverse_journal_by_gltid(".$gltid.")");
      
      $sql = "SELECT a.ref_id,a.debet,a.debet_curr,b.ap_ref_id,COALESCE(c.curr_rate,1) AS curr_rate
              FROM cashbank_inoutdetail a
              INNER JOIN cashbank_inout c ON(c.cbiid=a.cbiid)
              INNER JOIN gl_ap_ar b ON (a.ref_id=b.gaaid)
              WHERE c.cbistatus=5 AND a.cbiid=".$cbiid;
      $rs = $base->dbquery($sql);
	  
      while(!$rs->EOF)
      {
        if(!$ok) break;
        //jaga2
        if ($rs->fields['curr_rate'] == 0) $rs->fields['curr_rate'] = 1;

        if ($rs->fields['curr_rate'] == 1)
        {
          $currval = 0;
        }
        else
        {
          $currval = $rs->fields['debet_curr'];
        }
        
        if($ok)
        $ok = $base->dbQuery("UPDATE gl_ap_ar SET total_payment=CASE WHEN (total_payment-".$rs->fields['debet'].") < 0 THEN 0 ELSE total_payment-".$rs->fields['debet'].
                             "END,total_payment_curr=CASE WHEN (total_payment_curr-".$currval.") < 0 THEN 0 ELSE total_payment_curr-".$currval. 
                             "END,modify_id=".$_SESSION['userdata']->pid.
                             ",modify_time=now(),is_payment_paid='f'      
                             WHERE gaaid=".$rs->fields['ref_id']);
       	
		
        $rs->moveNext();
      }      
      //$ok = "DELETE gl_trans where cbiid='$cbiid' and reff_id='$gaaid' ";
	  $sqll = "SELECT reverse_journal_by_gltid($gltidd) ";
	  $ok = $base->dbquery($sqll);
	  $ret = $base->array_trans_execute($sqlinput,false); //true tuk debug query
     if ($ret == '')
     {
      if($base->db->debug==true)
      {
        $base->db->rollbackTrans();
        die("DEBUG");
      }
      if ($ok) //ok
      {	//$base->db->debug =true;
	  	//die('debug');
        $base->db->commitTrans();
        $this->redirect("?mod=finance_ap&cmd=list_manual_ap&__submenu=1&".MYSID);
      }}
      else //error
      {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Cancel The Payment Fails. Please wait ...<script language="javascript">alert("Update Error. '.$ret.'");location.replace(\'?mod=finance_ap&cmd=list_manual_ap&__submenu=1&'.MYSID.'\');</script>\')');
      }
    }
    else
    {
        $this->tpl = $base->getMessagePage('Cancel Payment was rejected. ID Payment not found. Please wait ...<script language="javascript">alert("ID Payment not found.");location.replace(\'?mod=finance_ap&cmd=list_manual_ap&__submenu=1&'.MYSID.'\');</script>\')');
    }
  }/*}}}*/
    
    function sub_act_delete_all_reg_invoice($base)/*{{{*/
    {
        $hiid = $this->get_var('hiid',-1);
        
        $coid = $this->get_var('coid',-1);
        
        $rs_inv = $base->dbQuery("SELECT * FROM gl_ap_ar WHERE id_group=".$hiid); 
        
        #$base->db->debug =true;
        
        $base->db->beginTrans();
        
        $ok = true;
        $ada = false;
        while(!$rs_inv->EOF)
        {
            if(!$ok) break;
            
            $ok = $base->dbQuery("DELETE FROM gl_ap_ar WHERE gaaid=".$rs_inv->fields['gaaid']." AND mytype=2 AND mystatus=1");
            
            if($rs_inv->fields['mystatus']=='4') $ada = true;
            
            $rs_inv->movenext();
        }
        
        if(!$ada) 
        {
            if($ok) $ok = $base->dbQuery("DELETE FROM header_invoice WHERE hiid=".$hiid);    
        }
        else
        {
            $base->db->rollbackTrans();
            echo "<script>alert('Salah satu Invoice telah digunakan. Hapus semua invoice ditolak !');
                    window.location.replace('?mod=finance_ap&cmd=register_invoice&coid=$coid&hiid=$hiid');
                 </script>";
        }
        
        if($base->db->debug)
        {
            $base->db->rollbackTrans();
            
            die("DEBUG CX");
        }
        
        if($ok)
        {
            $base->db->commitTrans();
            echo "<script>alert('Data Invoice Telah dihapus')
                    window.location.replace('?mod=finance_ap&cmd=list_register_invoice');
                 </script>";
                
        }
        else
        {
            $base->db->rollbackTrans();
            echo "<script>alert('Data Invoice GAGAL dihapus')
                    window.location.replace('?mod=finance_ap&cmd=register_invoice&coid=$coid&hiid=$hiid');
                 </script>";
        }
        
    }/*}}}*/
    
    function sub_print_voucher_payment_ap($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('print_voucher_payment_ap.html');
        
        $tpl->defineDynamicBlock('row');
        
        $gltid = $this->get_var('gltid');
        #$base->db->debug =true;
        $rs =$base->dbQuery("SELECT aa.*, bb.nama_supp
                             FROM (SELECT DISTINCT c.reff_id FROM gl_transdetail c where c.gttid=28 and c.gltid=$gltid and c.gttid_type=1) c ,
                                  (       
                                  select 
                                          SUM(CASE WHEN c.gttid=28 AND c.gltid=$gltid THEN (debet-credit) ELSE 0 END) AS debet
                                          ,SUM(CASE WHEN c.gttid=28 AND c.gltid=$gltid THEN (
                                          (CASE WHEN debet_curr=0 THEN debet ELSE debet_curr END)-(CASE WHEN credit_curr=0 THEN credit ELSE credit_curr END)) ELSE 0 END) AS debet_curr
                                          ,MAX(CASE WHEN c.gttid=6 THEN c.other_code END) AS ref_text
                                          ,(CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END) AS gaaid, c.coid,
                                          max(CASE WHEN c.gttid=6 THEN a.trans_date ELSE '2000-01-01 00:00:00'::timestamp END) AS tgl_inv,
                                          max(CASE WHEN c.gttid=28 THEN a.trans_date ELSE '2000-01-01 00:00:00'::timestamp END) AS tgl_bayar,
                                          MAX(CASE WHEN c.gttid=28 THEN a.recurring_note ELSE '' END) AS keterangan,
                                          MAX(CASE WHEN c.gttid=28 THEN a.reff_code ELSE '' END) AS kode_payment,
                                          MAX(get_payment_type(a.other_id)) as cara_bayar
                                  from gl_trans a,gl_transdetail c
                                  where a.gltid=c.gltid  AND c.gttid IN (6,28)
                                          AND (CASE WHEN c.gttid=6 THEN c.gttid_type=6 ELSE c.gttid_type=1 END)
                                  group by (CASE WHEN c.gttid=6 THEN c.gltid ELSE c.reff_id END),c.coid
                               ) aa
                             LEFT JOIN mst_supplier bb ON(aa.coid=bb.coid)
                             WHERE c.reff_id=aa.gaaid ");
                                     
        $tpl->assign(array(
              'VTANGGAL'        => date('d-m-Y',strtotime($rs->fields['tgl_bayar'])),
              'VNO_VOCHER'      => $rs->fields['kode_payment'],
              'VKEPADA'         => $rs->fields['nama_supp'],
              'VCARA_BAYAR'     => $rs->fields['cara_bayar'],
        ));
        
        $company =  $base->dbGetOne("select data from configs where confname='company_name'");
		$address =  $base->dbGetOne("select data from configs where confname='company_address'");
		$phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
		$city    =  $base->dbGetOne("select data from configs where confname='city'");
		$provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
		$vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
		$vfax=  $base->dbGetOne("select data from configs where confname='company_fax'");
		
		$tpl->assign(array(
		'VCOMPANY'	=> $base->getLang($company),
		'VADDRESS'	=> $base->getLang($address),
		'PHONEFAX'	=> $base->getLang('Phone/Fax'),
		'VLOGO'		=> $vimg,
		'VFAX'		=> $vfax,
		'VPHONE'	=> $phone,
		'VCITY'	=> $city,
        'VPROV'     => $provinsi,
		));
        
        $total = 0;
        while(!$rs->EOF)
        {
            $tpl->assignDynamic('row',array(
                  'VTGL_INV'    => date('d-m-Y',strtotime($rs->fields['tgl_bayar'])),
                  'VKETERANGAN' => $rs->fields['keterangan'],
                  'VNOMINAL'    => number_format($rs->fields['debet'],2,',','.'),
                  'VNO_INV'     => $rs->fields['ref_text'],
            ));
            
            $total += $rs->fields['debet'];
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        
        $tpl->assign('VTERBILANG',"# ".$base->money2string($total,$_SESSION['language'])." RUPIAH #");
        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_print_voucher_pengajuan_ap($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('print_voucher_pengajuan_ap.html');
        
        $tpl->defineDynamicBlock('row');
        
        $gltid = $this->get_var('gltid');
		$from = $this->get_var('from');
        #$base->db->debug =true;
		if ($from == 'manual')
		{
        	/*$rs =$base->dbQuery("SELECT a.description,c.nama_supp, b.credit, b.other_code, b.reff_code, b.trans_date, a.recurring_note,format_apcode(x.ref_id, mydate, x.gaaid) AS apcode
                            FROM gl_trans a
                            INNER JOIN gl_transdetail b ON(a.gltid=b.gltid)
                            INNER JOIN mst_supplier c ON(b.coid=c.coid)
							INNER JOIN gl_ap_ar x ON(x.gaaid=a.reff_id)
                            WHERE a.gltid=$gltid");*/
		$mygttid = $base->dbGetOne("SELECT gttid FROM gl_trans WHERE gltid=$gltid");
		if($mygttid==62)
		$rs =$base->dbQuery("SELECT a.description,c.nama_supp, a.recurring_note,format_apcode(x.ref_id, mydate, x.gaaid) AS apcode,
b.amount, b.other_code, b.reff_code, b.trans_date
                            FROM gl_trans a
                            INNER JOIN (SELECT b.gltid, sum(b.credit) as amount, b.other_code, b.reff_code, DATE(b.trans_date) as trans_date, max(b.coid) as coid
                            	from gl_transdetail b WHERE b.gttid=62
                                group by b.other_code, b.reff_code, DATE(b.trans_date),b.gltid 
                                ) b ON(a.gltid=b.gltid )
                            INNER JOIN mst_supplier c ON(b.coid=c.coid)
							INNER JOIN gl_ap_ar x ON(x.gaaid=a.reff_id)
                            WHERE a.gltid=$gltid");
							
		else
		 $rs =$base->dbQuery("SELECT a.description,c.nama_supp, a.recurring_note,format_apcode(x.ref_id, mydate, x.gaaid) AS apcode,
b.amount, b.other_code, b.reff_code, b.trans_date
                            FROM gl_trans a
                            INNER JOIN (SELECT b.gltid, sum(b.credit) as amount, b.other_code, b.reff_code, DATE(b.trans_date) as trans_date, max(b.coid) as coid
                                from gl_transdetail b WHERE b.gttid=64
                                group by b.other_code, b.reff_code, DATE(b.trans_date),b.gltid
                                ) b ON(a.gltid=b.gltid )
                            INNER JOIN mst_supplier c ON(b.coid=c.coid)
                                                        INNER JOIN gl_ap_ar x ON(x.gaaid=a.reff_id)
                            WHERE a.gltid=$gltid");			
//			$format_apcode = $base->dbGetOne("SELECT format_apcode(a.ref_id, mydate, a.gaaid) AS apcode FROM gl_ap_ar WHERE gaaid".$rs->fields['reff_id']."'");

		//echo $rs->fields['credit'];
		//$text = rtrim($rs->fields['credit'],00);
		$text = round($rs->fields['amount']*1);
		//$text = rtrim($text,'.');						
			$tpl->assign(array(
              'VTANGGAL'        => date('d-m-Y',strtotime($rs->fields['tgl_bayar'])),
              'VNO_VOCHER'      => $rs->fields['apcode'],
              'VKEPADA'         => $rs->fields['nama_supp'],
              'VTGL_INV'        => date('d-m-Y',strtotime($rs->fields['trans_date'])),
              'VNO_INV'         => $rs->fields['recurring_note'],
              'VKETERANGAN'     => $rs->fields['description'],
              'VNOMINAL'        => $this->format_money($base,$rs->fields['amount']),//number_format($rs->fields['credit'],2,',','.'),
              'VTERBILANG'      => "# ".$base->money2string($text*1,$_SESSION['language'])." RUPIAH #"
	        ));
		}
		else
		{
			$rs =$base->dbQuery("SELECT c.nama_supp, b.credit, b.other_code, b.reff_code, b.trans_date, a.recurring_note
                            FROM gl_trans a
                            INNER JOIN gl_transdetail b ON(a.gltid=b.gltid AND b.gttid_type=6)
                            INNER JOIN mst_supplier c ON(b.coid=c.coid)
                            WHERE a.gltid=$gltid");

		//$text = rtrim($rs->fields['credit'],00);
		$text = substr($rs->fields['credit'],0, -2);
		$text = rtrim($text,'.');
							
			$tpl->assign(array(
              'VTANGGAL'        => date('d-m-Y',strtotime($rs->fields['tgl_bayar'])),
              'VNO_VOCHER'      => $rs->fields['reff_code'],
              'VKEPADA'         => $rs->fields['nama_supp'],
              'VTGL_INV'        => date('d-m-Y',strtotime($rs->fields['trans_date'])),
              'VNO_INV'         => $rs->fields['other_code'],
              'VKETERANGAN'     => $rs->fields['recurring_note'],
              //'VNOMINAL'        => number_format($rs->fields['credit'],2,',','.'),
              'VNOMINAL'        => $this->format_money($base,$rs->fields['credit']),//number_format(round($rs->fields['credit'],0),0,',','.'),
              //'VTERBILANG'      => "# ".$base->money2string($rs->fields['credit']*1,$_SESSION['language'])." RUPIAH #"
              'VTERBILANG'      => "# ".$base->money2string(round($text,0)*1,$_SESSION['language'])." RUPIAH #"  
	        ));
		}
                                     
        //echo $rs->fields['credit']."yahya";
        
        $company =  $base->dbGetOne("select data from configs where confname='company_name'");
		$address =  $base->dbGetOne("select data from configs where confname='company_address'");
		$phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
		$city    =  $base->dbGetOne("select data from configs where confname='city'");
		$provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
		$vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
		$vfax=  $base->dbGetOne("select data from configs where confname='company_fax'");
		
		$tpl->assign(array(
		'VCOMPANY'	=> $base->getLang($company),
		'VADDRESS'	=> $base->getLang($address),
		'PHONEFAX'	=> $base->getLang('Phone/Fax'),
		'VLOGO'		=> $vimg,
		'VFAX'		=> $vfax,
		'VPHONE'	=> $phone,
		'VCITY'	=> $city,
        'VPROV'     => $provinsi,
		));
     
        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_laporan_kso($base)/*{{{*/
    {
        //if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
		$dp = new dateparse;
		$excel = $this->get_var('excel');
		
		$bphid = $this->get_var('bphid');
		$namatdk = $this->get_var('namatdk');
		$is_paket = $this->get_var('is_paket','');//icep

        $tpl = $base->_get_tpl('laporan_kso.html');
		$tpl->defineDynamicBlock('frm');
		$tpl->defineDynamicBlock('row');
		
		//if($_SESSION['userdata']->pid=='1')$base->db->debug =true;	
        
        $is_bill = $this->get_var('is_bill');
        		
		if($excel == 'yes')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_kso.'.xls);			
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd 			= fopen ($filename, "r");
			$css 			= fread ($fd, filesize ($filename));
			fclose ($fd);			
			$tpl->assign('STYLE.CSS'	, $css);
			
			$tpl->assign('frm','');
		}
										
		$tgl1 = $this->get_var('mydate', date('d-m-Y'));
		$mydate = explode("-", $tgl1);
		$mydate = $mydate[2].'-'.$mydate[1].'-'.$mydate[0];
		
		$tgl2 = $this->get_var('mydate2', date('d-m-Y'));
		$mydate2 = explode("-", $tgl2);
		$mydate2 = $mydate2[2].'-'.$mydate2[1].'-'.$mydate2[0];
		
		$doc_id = $this->get_var('doc_id');
		$tipeid = $this->get_var('tipeid');
        $tipe_penj = $this->get_var('tipe_penj');
		
        //old
        /*if($doc_id!='')
			$sql = " AND a.doctor_id = ".$doc_id." ";
		
		if($tipeid!=''){
			
			$sql .= " AND b.is_inpatient = '".$tipeid."' ";
		
		}
		if($bphid!='')
                        $sql .= " AND a.bphid = '".$bphid."' ";

		if($namatdk!='')
                        $sql .= " AND LOWER(a.description) LIKE '%".strtolower($namatdk)."%' ";
	    
                
    	if($bphid=='4'){
    	if($tipeid=='f') $add_sql =" AND a.coaid=4569";
    	if($tipeid=='t') $add_sql =" AND a.coaid=4570";
    	if($tipeid=='') $add_sql = " AND a.coaid IN(4569,4570)";
    	}

	    if($is_bill=='1')
        {
            $add_sql .= " AND b.bpid IS NOT NULL";
        }
        elseif($is_bill=='2')
        {
            $add_sql .= " AND b.bpid IS NULL";
        }
        else
        {
            $add_sql .="";
        }

		$sql = "SELECT a.*, b.no_reg, b.pid , 
					  (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) as nama_pasien, 
					  d.name_real as nama_dokter, e.bill_date
				FROM bill_patient_row a
				INNER JOIN regpatient b ON(a.regpid = b.regpid)
				INNER JOIN person c ON(b.pid = c.pid)
				INNER JOIN person d ON(a.doctor_id = d.pid)
				LEFT JOIN bill_patient e ON(a.bpid = e.bpid)
				WHERE 1=1 $add_sql
					   AND a.kso <> 0
					   ".$sql."
					   AND DATE(a.input_date) BETWEEN '".$mydate."' AND '".$mydate2."'
				ORDER BY a.regpid";

	
		$sql ="SELECT b.*, c.no_reg, c.pid,
       				(CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE d.name_real END) as nama_pasien, e.name_real as nama_dokter, f.bill_date
			FROM gl_transdetail a
			INNER JOIN bill_patient_row b ON(a.bprid=b.bprid AND b.bphid=4 )
			INNER JOIN regpatient c ON(b.regpid=c.regpid)
			INNER JOIN person d ON(c.pid = d.pid)
			INNER JOIN person e ON(b.doctor_id = e.pid)
			LEFT JOIN bill_patient f ON(b.bpid = f.bpid)
			WHERE DATE(b.input_date) BETWEEN  '".$mydate."' AND '".$mydate2."' ".$add_sql." AND a.credit>0
			ORDER BY b.input_date";	
        */
        
		if($doc_id!='')
            $sql = " AND b.doctor_id = ".$doc_id." ";
		
		if($tipeid!=''){
			if($tipeid=='odc')
                		$sql .= " AND c.current_dept_nr=26 ";
            		else 
				$sql .= " AND c.is_inpatient = '".$tipeid."' ";
		}
		if($bphid!='')
                        $sql .= " AND b.bphid = '".$bphid."' ";

		if($namatdk!='')
                        $sql .= " AND LOWER(b.description) LIKE '%".strtolower($namatdk)."%' ";
	    
                
    	if($bphid=='4'){
        	//if($tipeid=='f') $add_sql =" AND a.coaid=4569";
        	//if($tipeid=='t') $add_sql =" AND a.coaid=4570";
        	//if($tipeid=='') $add_sql = " AND a.coaid IN(4569,4570)";
    	}

	    if($is_bill=='1')
        {
            $add_sql .= " AND b.bpid IS NOT NULL";
        }
        elseif($is_bill=='2')
        {
            $add_sql .= " AND b.bpid IS NULL";
        }
        else
        {
            $add_sql .="";
        }
        
        //tipe penjamin
        if($tipe_penj!=''){
			if($tipe_penj=='t'){
				$add_sql .= " AND c.ifirm_id = 6561";
			}else{
				$add_sql .= " AND c.ifirm_id IS NULL or c.ifirm_id <> 6561";
			}
		}
        /*
		$sqlxx = "SELECT a.*, b.no_reg, b.pid , 
					  (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) as nama_pasien, 
					  d.name_real as nama_dokter, e.bill_date
				FROM bill_patient_row a
				INNER JOIN regpatient b ON(a.regpid = b.regpid)
				INNER JOIN person c ON(b.pid = c.pid)
				INNER JOIN person d ON(a.doctor_id = d.pid)
				LEFT JOIN bill_patient e ON(a.bpid = e.bpid)
				WHERE 1=1 $add_sql
					   AND a.kso <> 0
					   ".$sql."
					   AND DATE(a.input_date) BETWEEN '".$mydate."' AND '".$mydate2."'
				ORDER BY a.regpid";
        */
	
		$sql_normal ="SELECT b.*, c.no_reg, c.pid,
       				(CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE d.name_real END) as nama_pasien, e.name_real as nama_dokter, f.bill_date
                    ,(CASE WHEN c.is_inpatient IS TRUE THEN 'Rawat Inap' ELSE 'Rawat Jalan' END) as tipe_rawat
			FROM gl_transdetail a
			--INNER JOIN bill_patient_row b ON(a.bprid=b.bprid AND b.bphid=4 )
            		INNER JOIN bill_patient_row b ON(a.bprid=b.bprid AND a.coaid = b.coaid)
			INNER JOIN regpatient c ON(b.regpid=c.regpid)
			INNER JOIN person d ON(c.pid = d.pid)
			INNER JOIN person e ON(b.doctor_id = e.pid)
			LEFT JOIN bill_patient f ON(b.bpid = f.bpid)
			WHERE DATE(b.input_date) BETWEEN  '".$mydate."' AND '".$mydate2."' ".$add_sql."  ".$sql." 
			--AND a.credit<>0 
			AND b.kso <> 0 
			AND a.detailnote not like 'Discount, %%' 
			ORDER BY b.input_date";	
		
		//icep,untuk paket QRY nya ke sini :
        $sql_paket = "SELECT h.sales_rs  as paket_rs,h.cost_dr as paket_dr, b.*, c.no_reg, c.pid,
       				(CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE d.name_real END) as nama_pasien, e.name_real as nama_dokter, f.bill_date
                    		,(CASE WHEN c.is_inpatient IS TRUE THEN 'Rawat Inap' ELSE 'Rawat Jalan' END) as tipe_rawat
				,i.sales_rs as share_rs_lab, i.tarif as tarif_lab
			FROM bill_patient_row b
			INNER JOIN regpatient c ON(b.regpid=c.regpid)
			INNER JOIN person d ON(c.pid = d.pid)
			INNER JOIN person e ON(b.doctor_id = e.pid)
			LEFT JOIN bill_patient f ON(b.bpid = f.bpid)
			JOIN mcu_pasien g ON(b.regpid = g.regpid)
            		JOIN mcu_pasien_list h ON(h.mpaid = g.mpaid)
            		JOIN mcu_paket_list i ON(i.mplid = h.mplid AND i.lpid = b.base_id)
			WHERE DATE(b.input_date) BETWEEN  '".$mydate."' AND '".$mydate2."' ".$add_sql."  ".$sql." AND b.kso <> 0 
			AND b.is_paket = 't' 
			ORDER BY b.input_date";
        
        if($is_paket =='t'){
            $rs = $base->dbquery($sql_paket); 
        }else{
            $rs = $base->dbquery($sql_normal); 
        }
		//$rs = $base->dbquery($sql);
		//if($_SESSION['userdata']->pid=='1') echo "<pre>".$sql."</pre>";
		$no = 1;
		
		if($rs->EOF)
			$tpl->assign('row','');
			
		$totgross = 0;
		$totrs = 0;
		$totkso = 0;
		$totdisc = 0;
		while(!$rs->EOF)
		{
			//$vGross = ($is_paket=='t')? $rs->fields['tarif_lab'] : $rs->fields['amount'] + $rs->fields['potongan'];//icep
            		//$vRs = ($is_paket=='t')?  $rs->fields['tarif_lab'] - $rs->fields['kso'] : ($rs->fields['amount'] + $rs->fields['potongan'] - $rs->fields['kso']);//icep

			/*update 17-09-2014
              		aturan baru, kata kang hasan, kalo paket mcu, share rs nya itu harus 0 untuk detail paket mah karena share rs itu udah dapet dari harga paket, 
              		kalo di isi juga entar ke jurnalnya bengkak
              		maka kalo paket dia rs = 0, gross = kso
             		*/
            		$vGross = ($is_paket=='t')? $rs->fields['kso'] : $rs->fields['amount'] + $rs->fields['potongan'];//icep
            		$vRs = ($is_paket=='t')?  $rs->fields['paket_rs'] : ($rs->fields['amount'] + $rs->fields['potongan'] - $rs->fields['kso']);//icep
		        if($vRs < 0) $vRs = 0; //icep
			$tpl->assignDynamic('row',array(
				'vNo' 			=> $no++,
				'vTanggal' 		=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
				'vTglBill' 		=> $dp->dbtstamp2stringlong($rs->fields['bill_date']),
				'vNoReg' 		=> $rs->fields['no_reg'],
				'vNoRM' 		=> $this->get_medical_record_id($rs->fields['pid']),
				'vNamaPasien' 	=> $rs->fields['nama_pasien'],
				'vDeskripsi' 	=> $rs->fields['description'],
				'vDokter' 		=> $rs->fields['nama_dokter'],
				//'vGross' 		=> ($excel=='yes') ? $rs->fields['amount'] + $rs->fields['potongan'] : $this->format_money($base,$rs->fields['amount'] + $rs->fields['potongan']),
				//'vRS' 			=> ($excel=='yes') ? ($rs->fields['amount'] + $rs->fields['potongan'] - $rs->fields['kso']) : $this->format_money($base,$rs->fields['amount'] + $rs->fields['potongan'] - $rs->fields['kso']),
				'vGross' 		=> ($excel=='yes') ? $vGross : $this->format_money($base,$vGross),//icep
                		'vRS' 			=> ($excel=='yes') ? $vRs :  $this->format_money($base,$vRs),//icep
				'vKSO' 			=> ($excel=='yes') ? $rs->fields['kso'] : $this->format_money($base,$rs->fields['kso']),
				'VDISC'			=> ($excel=='yes') ? $rs->fields['discount'] : $this->format_money($base,$rs->fields['discount']),
                'vTipeRawat'    => $rs->fields['tipe_rawat'],
			));
			$tpl->parseConcatDynamic('row');

                	//$totgross += $rs->fields['amount'] + $rs->fields['potongan'];
        	        //$totrs += ($rs->fields['amount'] + $rs->fields['potongan'] - $rs->fields['kso']);
			$totgross += $vGross;//icep
                    	$totrs += $vRs;//icep
	                $totkso += $rs->fields['kso'];
			$totdisc +=$rs->fields['discount'];
			$rs->movenext();
		}
		
		$sql_cb = "SELECT nama,pid as doc_id FROM list_dokter WHERE is_dead <> 't' AND is_discharged <> 't' ";
		$rs_cb = $base->dbquery($sql_cb);			
		$cbdok = $rs_cb->getmenu2('doc_id',$doc_id,true,false,0,'class="textbox"');

		
		$sql_cb = "SELECT 'ALL' as tipe, '' as tipeid
				   UNION ALL
				   SELECT 'Rawat Jalan' as tipe, 'f' as tipeid
				   UNION ALL
				   SELECT 'Rawat Inap' as tipe, 't' as tipeid
				   UNION ALL
				   SELECT 'ODC' as tipe, 'odc' as tipeid
			";
		$rs_cb = $base->dbquery($sql_cb);			
		$cbtipe_rawat = $rs_cb->getmenu2('tipeid',$tipeid,false,false,0,'class="textbox"');

                $sql_cb = "SELECT DISTINCT b.hdrname, b.bphid
			   FROM bill_patient_row a, bill_patient_header b
			   WHERE a.bphid = b.bphid AND
				 a.kso <> 0";
                $rs_cb = $base->dbquery($sql_cb);
                $cbtipebill = $rs_cb->getmenu2('bphid',$bphid,true,false,0,'class="textbox"');

		if($tipe_penj!=''){
			if($tipe_penj=='t'){
				$select1 = "";
				$select2 = "SELECTED";
				$select3 = "";
			}else{
				$select1 = "";
				$select2 = "";
				$select3 = "SELECTED";
			}
		}else{
			$select1 = "SELECTED";
			$select2 = "";
			$select3 = "";
		}

		$tpl->assign(array(	
			'TGL1' => $tgl1,
			'TGL2' => $tgl2,
			'CBTIPEBILL'	=> $cbtipebill,
			'NAMATDK'	=> $namatdk,
			'CBDOKTER'	=> $cbdok,
			'CMBTIPERAWAT'	=> $cbtipe_rawat,
            'vTOTGross'     => ($excel=='yes') ? $totgross : $this->format_money($base,$totgross),
            'vTOTRS'      	=> ($excel=='yes') ? $totrs : $this->format_money($base,$totrs),
            'vTOTKSO'  	=> ($excel=='yes') ? $totkso : $this->format_money($base,$totkso),
			'VTOTDISC'       => ($excel=='yes') ? $totdisc : $this->format_money($base,$totdisc),
			'VSEL1'		=> ($is_bill=='1')?'selected="selected"':'',
			'VSEL2'         => ($is_bill=='2')?'selected="selected"':'',
			'select1'	=> $select1,
			'select2'	=> $select2,
			'select3'	=> $select3,
			'CHKPAKET'  => ($is_paket=='t')? "checked" : "",//icep
		));
        $this->tpl = $tpl;
    }/*}}}*/
    function sub_laporan_kso_rino($base)/*{{{*/
    {

		$dp = new dateparse;
		$excel = $this->get_var('excel');
		
		$bphid = $this->get_var('bphid');
		$namatdk = $this->get_var('namatdk');

        $tpl = $base->_get_tpl('laporan_kso.html');
		$tpl->defineDynamicBlock('frm');
		$tpl->defineDynamicBlock('row');
		
		//if($_SESSION['userdata']->pid=='1')$base->db->debug =true;	
        
        $is_bill = $this->get_var('is_bill');
        		
		if($excel == 'yes')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_kso.'.xls);			
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd 			= fopen ($filename, "r");
			$css 			= fread ($fd, filesize ($filename));
			fclose ($fd);			
			$tpl->assign('STYLE.CSS'	, $css);
			
			$tpl->assign('frm','');
		}
										
		$tgl1 = $this->get_var('mydate', date('d-m-Y'));
		$mydate = explode("-", $tgl1);
		$mydate = $mydate[2].'-'.$mydate[1].'-'.$mydate[0];
		
		$tgl2 = $this->get_var('mydate2', date('d-m-Y'));
		$mydate2 = explode("-", $tgl2);
		$mydate2 = $mydate2[2].'-'.$mydate2[1].'-'.$mydate2[0];
		
		$doc_id = $this->get_var('doc_id');
		$tipeid = $this->get_var('tipeid');
		$tipe_penj = $this->get_var('tipe_penj');
		
		if($doc_id!='')
			$sql = " AND a.doctor_id = ".$doc_id." ";
		
		if($tipeid!=''){
			
			$sql .= " AND b.is_inpatient = '".$tipeid."' ";
		
		}
		if($bphid!='')
                        $sql .= " AND a.bphid = '".$bphid."' ";

		if($namatdk!='')
                        $sql .= " AND LOWER(a.description) LIKE '%".strtolower($namatdk)."%' ";
	    
                
	if($bphid=='4'){
	if($tipeid=='f') $add_sql =" AND a.coaid=4569";
	if($tipeid=='t') $add_sql =" AND a.coaid=4570";
	if($tipeid=='') $add_sql = " AND a.coaid IN(4569,4570)";
	}

	if($is_bill=='1')
        {
            $add_sql .= " AND b.bpid IS NOT NULL";
        }
        elseif($is_bill=='2')
        {
            $add_sql .= " AND b.bpid IS NULL";
        }
        else
        {
            $add_sql .="";
        }
		
		if($tipe_penj!=''){
			if($tipe_penj=='t'){
				$add_sql .= " AND c.ifirm_id = 6561";
			}else{
				$add_sql .= " AND c.ifirm_id IS NULL or c.ifirm_id <> 6561";
			}
		}

		$sql = "SELECT a.*, b.no_reg, b.pid , 
					  (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) as nama_pasien, 
					  d.name_real as nama_dokter, e.bill_date
				FROM bill_patient_row a
				INNER JOIN regpatient b ON(a.regpid = b.regpid)
				INNER JOIN person c ON(b.pid = c.pid)
				INNER JOIN person d ON(a.doctor_id = d.pid)
				LEFT JOIN bill_patient e ON(a.bpid = e.bpid)
				WHERE 1=1 $add_sql
					   AND a.kso <> 0
					   ".$sql."
					   AND DATE(a.input_date) BETWEEN '".$mydate."' AND '".$mydate2."'
				ORDER BY a.regpid";

	
		$sql ="SELECT b.*, c.no_reg, c.pid,
       				(CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE d.name_real END) as nama_pasien, e.name_real as nama_dokter, f.bill_date
			FROM gl_transdetail a
			INNER JOIN bill_patient_row b ON(a.bprid=b.bprid AND b.bphid=4 )
			INNER JOIN regpatient c ON(b.regpid=c.regpid)
			INNER JOIN person d ON(c.pid = d.pid)
			INNER JOIN person e ON(b.doctor_id = e.pid)
			LEFT JOIN bill_patient f ON(b.bpid = f.bpid)
			WHERE DATE(b.input_date) BETWEEN  '".$mydate."' AND '".$mydate2."' ".$add_sql." AND a.credit>0
			ORDER BY b.input_date";	
		$rs = $base->dbquery($sql);
		//echo "<pre>$sql</pre>";
		$no = 1;
		
		if($rs->EOF)
			$tpl->assign('row','');
			
		$totgross = 0;
		$totrs = 0;
		$totkso = 0;
		$totdisc = 0;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'vNo' 			=> $no++,
				'vTanggal' 		=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
				'vTglBill' 		=> $dp->dbtstamp2stringlong($rs->fields['bill_date']),
				'vNoReg' 		=> $rs->fields['no_reg'],
				'vNoRM' 		=> $this->get_medical_record_id($rs->fields['pid']),
				'vNamaPasien' 	=> $rs->fields['nama_pasien'],
				'vDeskripsi' 	=> $rs->fields['description'],
				'vDokter' 		=> $rs->fields['nama_dokter'],
				'vGross' 		=> ($excel=='yes') ? $rs->fields['amount'] + $rs->fields['potongan'] : $this->format_money($base,$rs->fields['amount'] + $rs->fields['potongan']),
				'vRS' 			=> ($excel=='yes') ? ($rs->fields['amount'] + $rs->fields['potongan'] - $rs->fields['kso']) : $this->format_money($base,$rs->fields['amount'] + $rs->fields['potongan'] - $rs->fields['kso']),
				'vKSO' 			=> ($excel=='yes') ? $rs->fields['kso'] : $this->format_money($base,$rs->fields['kso']),
				'VDISC'			=> ($excel=='yes') ? $rs->fields['discount'] : $this->format_money($base,$rs->fields['discount']),
			));
			$tpl->parseConcatDynamic('row');

                	$totgross += $rs->fields['amount'] + $rs->fields['potongan'];
        	        $totrs += ($rs->fields['amount'] + $rs->fields['potongan'] - $rs->fields['kso']);
	                $totkso += $rs->fields['kso'];
			$totdisc +=$rs->fields['discount'];
			$rs->movenext();
		}
		
		$sql_cb = "SELECT nama,pid as doc_id FROM list_dokter WHERE is_dead <> 't' AND is_discharged <> 't' ";
		$rs_cb = $base->dbquery($sql_cb);			
		$cbdok = $rs_cb->getmenu2('doc_id',$doc_id,true,false,0,'class="textbox"');

		
		$sql_cb = "SELECT 'ALL' as tipe, '' as tipeid
				   UNION ALL
				   SELECT 'Rawat Jalan' as tipe, 'f' as tipeid
				   UNION ALL
				   SELECT 'Rawat Inap' as tipe, 't' as tipeid";
		$rs_cb = $base->dbquery($sql_cb);			
		$cbtipe_rawat = $rs_cb->getmenu2('tipeid',$tipeid,false,false,0,'class="textbox"');

                $sql_cb = "SELECT DISTINCT b.hdrname, b.bphid
			   FROM bill_patient_row a, bill_patient_header b
			   WHERE a.bphid = b.bphid AND
				 a.kso <> 0";
                $rs_cb = $base->dbquery($sql_cb);
                $cbtipebill = $rs_cb->getmenu2('bphid',$bphid,true,false,0,'class="textbox"');
				
		if($tipe_penj!=''){
			if($tipe_penj=='t'){
				$select1 = "";
				$select2 = "SELECTED";
				$select3 = "";
			}else{
				$select1 = "";
				$select2 = "";
				$select3 = "SELECTED";
			}
		}else{
			$select1 = "SELECTED";
			$select2 = "";
			$select3 = "";
		}

		$tpl->assign(array(	
			'TGL1' => $tgl1,
			'TGL2' => $tgl2,
			'CBTIPEBILL'	=> $cbtipebill,
			'NAMATDK'	=> $namatdk,
			'CBDOKTER'	=> $cbdok,
			'CMBTIPERAWAT'	=> $cbtipe_rawat,
            'vTOTGross'     => ($excel=='yes') ? $totgross : $this->format_money($base,$totgross),
            'vTOTRS'      	=> ($excel=='yes') ? $totrs : $this->format_money($base,$totrs),
            'vTOTKSO'  	=> ($excel=='yes') ? $totkso : $this->format_money($base,$totkso),
			'VTOTDISC'       => ($excel=='yes') ? $totdisc : $this->format_money($base,$totdisc),
			'VSEL1'		=> ($is_bill=='1')?'selected="selected"':'',
			'VSEL2'         => ($is_bill=='2')?'selected="selected"':'',
			'select1'	=> $select1,
			'select2'	=> $select2,
			'select3'	=> $select3,
		));
        $this->tpl = $tpl;
    }/*}}}*/
	
}

// vim: sw=2 ts=2 foldmethod=marker cindent 
?>
