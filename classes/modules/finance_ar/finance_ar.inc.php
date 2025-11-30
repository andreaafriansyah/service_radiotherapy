<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2007-02-15 13:51:10
 * Showing main App finance_ar
 *
*/

loadclass('dateparse');

class finance_ar extends modules
{
  var $tpl = "";
  var $modname = "Finance";
  var $pesan = "";

	var $msg = '';

  //parameter 'base' is a caller class that extends base class
    function finance_ar(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("finance_ar: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("finance_ar: no submenu '$submenu' function");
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

  function sub_finance_ar_menu($base)/*{{{*/
  {
    //sama dengan menu finance
    loadclass('modules.finance');
    $app = new finance($base,'finance_menu');
    $this->tpl = $app->tpl;
  }/*}}}*/
  
  function sub_list_ar($base)/*{{{*/
  {
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=finance_ar&cmd=input_ar&__submenu=4";
    //$tpl->assign('ONE','<div id="Content" style="margin-left: 1px; margin-top: 1px;">');$tpl->parseConcat();
    $key = strtolower($this->get_var('key'));
    //$sql = "SELECT DATE(dpdate) AS dpdate,wocode,jocode,format_dpcode(drid,dpdate) AS dpcode, name_real,jml,get_list_status('list_um',drstatus,'{$urladd}&drid='||drid||'&".MYSID."') FROM v_list_um ORDER BY wocode,dpcode";
    $sql = "SELECT DATE(duedate) as duedate, wocode,format_inv(ref_id,mydate) as invcode
      ,coname,'<div align=\"right\"><span style=\"float:left\">Rp. </span>'||format_money(myamount)||'</div>',mynote,get_list_status('list_ar',mystatus,'{$urladd}&gaaid='||gaaid||'&".MYSID."')
      FROM v_list_ar
      where true {OWHERE}
      ORDER BY gaaid DESC";
    //echo $sql;
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_ar','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['search_date_range'] = "f[duedate]=y";
    //filter
    $ag->modval['list']['filter_fields'] = "f[mystatus@eq@2]=Status Not Processed&f[mystatus@eq@3]=Tobe Approved By Manager&f[mystatus@eq@4]=Approved&f[mystatus@eq@1]=Status Rejected&f[mystatus@ne@-1]=ALL";

    $ag->modval['list']['export_xls'] = 'y';
    

    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by Manager&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Approved<!--Tobe Approved by VP/PresDir--> &nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_list_c_ar($base)/*{{{*/
  {
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=finance_ar&cmd=input_ar&__submenu=4";
    //$tpl->assign('ONE','<div id="Content" style="margin-left: 1px; margin-top: 1px;">');$tpl->parseConcat();
    $key = strtolower($this->get_var('key'));
    //$sql = "SELECT DATE(dpdate) AS dpdate,wocode,jocode,format_dpcode(drid,dpdate) AS dpcode, name_real,jml,get_list_status('list_um',drstatus,'{$urladd}&drid='||drid||'&".MYSID."') FROM v_list_um ORDER BY wocode,dpcode";
    $sql = "SELECT DATE(duedate) as duedate, wocode,format_inv(ref_id,mydate) as invcode
      --,coname,'<div align=\"right\"><span style=\"float:left\">Rp. </span>'||format_money(myamount)||'</div>',get_list_status('list_ar',mystatus,'{$urladd}&gaaid='||gaaid||'&".MYSID."') 
      ,coname,'<div align=\"right\"><span style=\"float:left\">Rp. </span>'||format_money(myamount)||'</div>','--',
      '<input type=button class=buttons value=\"Buat Baru\" onClick=\"location.replace(''?mod=finance_ar&cmd=input_ar&__submenu=4&arno='||ref_id||'&".MYSID."'');\">' AS mycmd
      FROM v_list_c_ar
      where true {OWHERE}
      ORDER BY wocode";
    //echo $sql;
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_ar','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['title'] = 'List Cancelled Project Invoice';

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

  function sub_input_ar($base)/*{{{*/
  {
    if ($this->get_var('real_save') == 't') return $this->sub_input_ar_act($base);
    elseif ($this->get_var('real_save') == 'delete') return $this->sub_delete_ar($base);

    $tpl = $base->_get_tpl('finance_ar_add.html');
    $tpl->defineDynamicBlock(array('row','row2','deduc','approval'));
    $d = new dateparse;
	
    $gaaid = $this->get_var('gaaid',0);	
    $joid = $this->get_var('joid',0);
    $coid = $this->get_var('coid',-1);
    $duedate = $this->get_var('duedate',date('d-m-Y'));
    $mydate = $this->get_var('mydate',date('d-m-Y'));
    $ar_ap_type = $this->get_var('ar_ap_type',2);
    //pau:bila ada maka nomor invoice menggunakan nomor ini
    $arno = intval($this->get_var('arno'));
    if ($arno > 0)
    {
      //cek nomor invoice ini available ngga
      $sql = "SELECT format_inv(ref_id,mydate) as invcode,coname,wocode 
        FROM v_list_ar a 
        WHERE ref_id=$arno";
      $rs = $base->dbquery($sql);
      if (!$rs->EOF)
      {
        return $this->tpl = $base->getMessagePage("<h3><font color=red>ERROR: INVOICE NOMOR {$rs->fields['invcode']} SUDAH ADA UNTUK PO \"{$rs->fields['wocode']}\" DAN CUSTOMER \"{$rs->fields['coname']}\"</font></h3>.<br><a href=\"?mod=finance_ar&cmd=list_c_ar&".MYSID."&__submenu=4\">BACK</a>");
      }
    }

    $sql = "SELECT 'Penagihan DP', 1 as ar_ap_type UNION
              SELECT 'Penagihan Progress', 2 as ar_ap_type UNION
              SELECT 'Penagihan Retensi', 3 as ar_ap_type";
    $mt = $base->dbQuery($sql);
          
    $poamount=0;

    if ($gaaid==0)
    {
      $mystatus = 2;
    }
    else
    {
      $sql = "select *,to_char(duedate,'DD-MM-YYYY')as duedate,to_char(mydate,'DD-MM-YYYY')as mydate, TO_CHAR(mydate,'YYYY-MM-DD') AS inv_date from gl_ap_ar where gaaid=$gaaid";
      $rs_ar = $base->dbQuery($sql);
      $mystatus = $rs_ar->fields['mystatus'];
      $woid = $this->get_var('coid',$rs_ar->fields['woid']);
      $coid = $this->get_var('coid',$rs_ar->fields['coid']);

      $duedate = $this->get_var('duedate',$rs_ar->fields['duedate']);
      $mydate = $this->get_var('mydate',$rs_ar->fields['mydate']);
      $ar_ap_type = $this->get_var('ar_ap_type',$rs_ar->fields['ar_ap_type']);
    }
    $txt_woid = $this->get_var('txt_woid');
    
    if ($txt_woid != '')
    {
      parse_str($txt_woid,$tmp);
      $woid = $tmp['woid'];
    }
    else
    {
    	$woid = $this->get_var('woid',$rs_ar->fields['woid']); //client poid actually
    }
   
    if($woid <> 0) 
    {
      /*
      $sql = " SELECT c.coname||'-'||c.cocode,c.coid 
                FROM company c, work_order w 
                WHERE c.coname<>'' AND c.coid=w.coid 
                      AND w.woid=".$woid." 
                ORDER BY c.coname"; 
      */
      $sql = "SELECT DISTINCT UPPER(c.coname||' - '||c.cocode),c.coid
              FROM company c, work_order w
              WHERE c.coname<>'' AND c.coid=w.coid
              ORDER BY UPPER(c.coname||' - '||c.cocode)";
      // MOdified BY uQ
      $sql = "SELECT DISTINCT UPPER(c.coname||' - '||c.cocode),c.coid
        FROM company c
        right join work_order w on c.coid=w.coid
        WHERE c.coname<>''
        ORDER BY UPPER(c.coname||' - '||c.cocode)";
     //$base->db->debug=true; 
      $rc = $base->dbQuery($sql);
      //$base->db->debug=false;

      //$coid = $rc->fields['coid'];
      //$client = $rc->getMenu2('coid',$coid,0,0,false,'class="box"');
      if ($gaaid > 0)
      {
        $client = $rc->getMenu2('coid',$coid,true,false,0,'class="box" disabled"');
      }
      else
      {
        $client = $rc->getMenu2('coid',$coid,true,false,0,'class="box" onChange="frm1.woid.value=\'\';frm1.wocode.value=\'\';frm1.submit();"');
      }
	  
      //Data customer's PO
      $sql = "SELECT wocode,TO_CHAR(wodate, 'Day, DD-Mon-YYYY') as wodate,
      woamount,kurs,gcid FROM v_list_po_client WHERE woid=$woid ORDER BY wocode";
      $rs_po = $base->dbquery($sql);
      //$poamount = $rs_po->fields['woamount'];
      $poamount = $base->dbGetOne("SELECT SUM(joamount_cor*joamount) FROM job_order WHERE woid=$woid AND (jotype IS NULL OR jotype=0)");

      //total sales
      $sql = "SELECT SUM(credit-debet) FROM gl_transdetail a, gl_coa b
          WHERE a.coaid=b.coaid AND b.default_account='P_REVENUE_ACCT'
          AND a.joid IN (SELECT joid FROM v_list_jo_lkp WHERE poid=$woid)";
      $totsalespo = $base->dbGetOne($sql);

      //belum ditagihkan
      $sql ="SELECT SUM(myamount-ppn_amount) AS myamount,
      SUM(myamount_curr-ppn_amount_curr) AS myamount_curr
      FROM gl_ap_ar a 
      WHERE a.mytype=101 AND a.woid=$woid AND a.gaaid<>$gaaid
        ";
      $rs_blm = $base->dbquery($sql);
      //samakan currency
      $tot_inv = $rs_blm->fields['myamount'];
      if ($rs_po->fields['gcid'] != 0) $tot_inv = $rs_blm->fields['myamount_curr'];
      $blm_ditagih = $poamount - $tot_inv;

      $blm_ditagih = $poamount - $totsalespo;
      
    } 
    else //belum milih PO
    {
      //$sql = "SELECT DISTINCT c.cocode||'-'||c.coname,c.coid
      $sql = "SELECT DISTINCT UPPER(c.coname||' - '||c.cocode),c.coid
              FROM company c, work_order w
              WHERE c.coname<>'' AND c.coid=w.coid
              ORDER BY UPPER(c.coname||' - '||c.cocode)";      
      // MOdified BY uQ
      $sql = "SELECT DISTINCT UPPER(c.coname||' - '||c.cocode),c.coid
        FROM company c
        right join work_order w on c.coid=w.coid
        WHERE c.coname<>''
        ORDER BY UPPER(c.coname||' - '||c.cocode)";

      //$base->db->debug=true;
      $rc = $base->dbQuery($sql);
      //$base->db->debug=false;

      //$client = $rc->getMenu2('coid',$coid,true,false,0,'class="box" onChange="location.replace(\'?mod=finance_ar&cmd=input_ar&__submenu=4&'.MYSID.'&coid=\'+this.value);"');      

      $client = $rc->getMenu2('coid',$coid,true,false,0,'class="box" onChange="frm1.submit();"');
  	  $jocom ="";
    }

    $coname = '';$coaddr='';
    if ($coid != '')
    {
      $sql = "SELECT coname,coaddr FROM company WHERE coid=$coid";
      $rs = $base->dbquery($sql);
      $coname = $rs->fields['coname'];$coaddr = $rs->fields['coaddr'];
    }
		
		//bank
    $bank_id = $this->get_var('bank_id');
    $sql = "SELECT b.coacode||'-'||coname,coid FROM company a,gl_coa b 
      WHERE a.reffid=b.coaid AND a.is_bank='t' ORDER BY coname";
    $rs = $base->dbquery($sql);
    $bank = $rs->getMenu2('bank_id',$bank_id,false,0);

    
    $status = "<img src='images/mark".$mystatus.".gif' width='16' height='16' align='left'>&nbsp;&nbsp;";
    if ($mystatus==2)
    {
      $status =$status."Not Processed";
      if ($gaaid==0)
      {
        $tpl->defineDynamicBlock(array('approval_form','showhide_del'));
        $tpl->assign('approval_form','');
        $tpl->assign('showhide_del','');
      }
    }
    else if ($mystatus==1)
    {
      $status =$status."Rejected";
      $tpl->defineDynamicBlock('approval_form');
      $tpl->Assign('approval_form','');
    }
    else if ($mystatus==3)
    {
      $status =$status."Tobe Approved by Manajer";
      $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      $readapp = 'readonly';
    }
    else if ($mystatus==4)
    {
      /*
      $status =$status."Tobe Approved by VP/PresDir";
      */
      $status =$status."Approved";
      $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      $tpl->defineDynamicBlock('approval_form');
      $tpl->Assign('approval_form','');
      $readapp = 'readonly';

    }		

  	$DEDUC=0;

    $editable = true;
    $sql = "
      SELECT gaj.gajid, gaj.gaaid, gaj.invoice_value,
        jod.joamount,jod.jocnt,jod.joamount_curr,jod.gcid,
        jod.joid, gaj.invoice_value_curr,gaj.coaid,
        ar_jo_desc ,c.stlcode||' - '||c.stlname as stlname,
        (SELECT SUM(invoice_value_curr) FROM gl_ar_ap_jo a,v_list_ar b
         WHERE a.gaaid=b.gaaid AND a.joid=jod.joid) AS all_invoice_value_curr,
        (SELECT SUM(invoice_value) FROM gl_ar_ap_jo a,v_list_ar b 
         WHERE a.gaaid=b.gaaid AND a.joid=jod.joid) AS all_invoice_value
        /*
        ,(CASE WHEN (COALESCE(jod.joamount_curr,0)>0) THEN 
          (jod.joamount_curr-COALESCE(
            (SELECT SUM(invoice_value_curr) FROM gl_ar_ap_jo a,v_list_ar b 
             WHERE a.gaaid=b.gaaid AND a.joid=jod.joid
            ),0)) 
        ELSE (jod.joamount-COALESCE((SELECT SUM(invoice_value) FROM gl_ar_ap_jo a,v_list_ar b WHERE a.gaaid=b.gaaid AND a.joid=jod.joid),0)) END) AS invamount_curr
        */
        FROM work_order wo JOIN job_order jod ON (wo.woid=jod.poid)
        LEFT JOIN site_location c ON jod.siteid=c.stlid
        LEFT JOIN gl_ar_ap_jo gaj ON (jod.joid=gaj.joid AND gaj.gaaid=$gaaid)
        WHERE wo.woid=".intval($woid)." AND jod.jotype=1 ORDER BY gajid,jod.joid";
    //echo $sql."<br>\r\n";
    $rs   = $base->dbQuery($sql);

    if ($ar_ap_type == 1) $coa_pendapatan = 'MY_DP'; //progress
    if ($ar_ap_type == 2) $coa_pendapatan = 'P_REVENUE_ACCT'; //progress
    if ($ar_ap_type == 3) $coa_pendapatan = 'P_REVENUE_ACCT'; //retensi ??
    
    $sql  = "
      SELECT coacode||'-'||coaname,coaid 
      FROM gl_coa WHERE default_account='$coa_pendapatan'";
    $rsc  = $base->dbQuery($sql);

    $no   = 0;
    //while(!$rs->EOF || ($no<7 && $editable))

    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }
    $n = 0;
    $my_in_joid = '0'; // utk ngecek invoice bisa dihapus ato ga...
    while(!$rs->EOF)
    {
      //pau: outstanding jo_amount
      if ($rs->fields['gcid']<>0)
      {
        $outstanding_amount = $rs->fields['joamount_curr'] - $rs->fields['all_invoice_value_curr'];
      }
      else
      {

        //total sales dari G/L
        $sql = "SELECT SUM(credit-debet) FROM gl_transdetail a, gl_coa b
          WHERE a.coaid=b.coaid AND b.default_account='P_REVENUE_ACCT'
          AND a.joid={$rs->fields['joid']}";
        $totsales = $base->dbGetOne($sql);


        $outstanding_amount = $rs->fields['joamount'] - $totsales;
        //$outstanding_amount = $rs->fields['joamount'] - $rs->fields['all_invoice_value'];
      }
      //echo "all_invoice_value_curr={$rs->fields['all_invoice_value_curr']} all_invoice_value={$rs->fields['all_invoice_value']} <br>\r\n";

      //pau: cari history penagihan untuk jo ini
      $sqlcj = "SELECT format_inv(a.ref_id,a.mydate) AS invcode,format_money(b.invoice_value) AS jml 
              FROM v_list_ar a, gl_ar_ap_jo b 
              WHERE a.gaaid=b.gaaid AND b.joid={$rs->fields['joid']}";
      $rsar = $base->dbquery($sqlcj);
      $histar = '';
      while (!$rsar->EOF)
      {
        $histar .= "<br>{$rsar->fields['invcode']} : {$rsar->fields['jml']}";
        $rsar->moveNext();
      }
      $my_in_joid .= ','.$rs->fields['joid'];
      $jocode = $base->dbGetOne("SELECT jocode FROM v_list_jo WHERE joid=".intval($rs->fields['joid']));
      $row = array(
        'no'            => ++$no,
        'ARHIST'        => $histar,
        'gajid'         => $rs->fields['gajid'],
        'coaid'         => $rs->fields['coaid'],
        'ddcoaid'       => '',
        'ar_jo_desc'    => $rs->fields['gajid']==''?$rs->fields['stlname'] : $rs->fields['ar_jo_desc'],
        'invamount_curr'=> $this->format_money($base,$outstanding_amount),
        //'invamount_curr'=> $this->format_money($base,$rs->fields['invamount_curr']),
        'invoice_value' => $rs->fields['invoice_value_curr']==0 ? $rs->fields['invoice_value'] : $rs->fields['invoice_value_curr'],
        'NJOCODE'       => $jocode,
        'joamount'      => $this->format_money($base,$rs->fields['gcid']<>0? ($rs->fields['jocnt']*$rs->fields['joamount']) : ($rs->fields['jocnt']*$rs->fields['joamount_curr'])),
        'joamount_curr'      => $this->format_money($base,$rs->fields['gcid']<>0? ($rs->fields['jocnt']*$rs->fields['joamount_curr']) : ($rs->fields['jocnt']*$rs->fields['joamount'])),
      );
      
      //print_r($row);
      if ($editable)
      {
        $row['ddcoaid'] = $rsc->getMenu2(
          "coaid[{$n}]", 
          $row['coaid'], false, 0
        );
        $rsc->moveFirst();

        $t = '<textarea name="ar_jo_desc['.$n.']" rows="1" style="width:95%">'.htmlentities($row['ar_jo_desc']).'</textarea><input type=hidden name="gajid['.$n.']" value="'.$row['gajid'].'"><input type=hidden name="detail_joid['.$n.']" value="'.$rs->fields['joid'].'">';
        $row['ar_jo_desc'] = $t;

        $t = '<input type="text" id="invoice_value" name="invoice_value['.$n.']" value="%s" style="text-align:right" onkeyup="entryFormatMoneyFloat(this);" onblur="calculate();" maxlength="17" />';
        $row['invoice_value'] = sprintf($t, $row['invoice_value']);
      }
      else
      {
      }
      //print_r($row);
      $tpl->assignDynamic('row', $row);
      $tpl->parseConcatDynamic('row');
      //if (!$rs->EOF) $rs->moveNext();
      $rs->moveNext();
      $n++;
    }

    // cek invoice bisa dihapus ato ga
    $bisa_del = $gaaid!=0;
    $pesan_ga_bisa_del = '';
    // cek kalo udah posting ga bisa delete
    // comment by UQ couse gl is outopost
    /*
    if ($bisa_del)
    {
      $mysql    = "SELECT is_posted FROM gl_trans WHERE gttid=4 AND reff_id={$gaaid}";
      $myrs     = $base->dbQuery($mysql);
      $bisa_del = $myrs->fields['is_posted']!='t';
      $pesan_ga_bisa_del = $bisa_del ? '' : 'Invoice sudah diposting.';
    }
    */
    // cek kalo udah ada pembayaran
    if ($bisa_del)
    {
      $mysql    = "SELECT cd.ref_id FROM cashbank_inout ci, cashbank_inoutdetail cd WHERE ci.cbiid=cd.cbiid AND ci.cbitype=1 AND cd.ref_id={$gaaid}";
      $myrs     = $base->dbQuery($mysql);
      $bisa_del = $myrs->EOF;
      $pesan_ga_bisa_del = $bisa_del ? '' : 'Sudah ada pembayaran invoice.';
    }
    // cek jg utk masing jo ada ga transasksi WIP to HPP terhadap jo tsb.
    if ($bisa_del)
    {
      $mysql    = "SELECT b.gltdid FROM gl_trans a, gl_transdetail b WHERE a.gltid=b.gltid AND DATE(a.trans_date)>='{$rs_ar->fields['inv_date']}' AND a.gttid=23 AND b.joid IN ({$my_in_joid})";
      
      $myrs     = $base->dbQuery($mysql);
      $bisa_del = $myrs->EOF;
      $pesan_ga_bisa_del = $bisa_del ? '' : 'Terdapat transaksi WIP to HPP untuk JO terkait setelah tanggal invoice.';
    }

    $tpl->assign(array(
      'BISA_DEL'  => $bisa_del ? 'true' : 'false',
      'PESAN_GA_BISA_DEL' => $pesan_ga_bisa_del
    ));

  $sql = "SELECT trim(date(to_char(date('{$duedate}'),'DD-MM-YYYY')) - date(to_char(date('{$mydate}'),'DD-MM-YYYY')),' days')::integer";
	$duedays = $base->dbGetOne($sql);
	$tpl->assign(array(
      'CINV'  => $cinv,
      'CRATE' => $gcr,
		  'PPN'   =>  $base->dbGetOne("select data from configs where confname='persen_ppn'"),
      'SID'   =>  MYSID,
		  'READO' =>  $readapp,          
		  'jocom' => $jocom,
		  'BANK' => $bank,
      'NOTINV' => $this->format_money($base,$blm_ditagih),
      'VCONAME' => $coname,
      'VCOADDR' => $coaddr,
		  
      'WOID'  =>  $woid,
		  'TWO'  	=>  ($woid==0)?"":$rs_po->fields['wodate'],
		  'WOCODE' =>  ($woid==0)?"":$rs_po->fields['wocode'],
		  'NPO'    =>  ($woid==0)?"":$this->format_money($base,$poamount),
		  'CUR'    =>  ($woid==0)?"":$rs_po->fields['kurs'],
		  
      'gaaid'     =>  $gaaid,          
		  'CLIENT'    =>  $client,
		  'ART'       =>  $mt->getMenu2('ar_ap_type',$this->get_var('ar_ap_type',
		  				($gaaid==0)?"2":$rs_ar->fields['ar_ap_type']),0,0,false,'class="box" onChange="frm1.submit();"'.($gaaid==0 ? '' : ' disabled')),
		  'duedate'   =>  $duedate,
		  'mydate'   =>  $mydate,
		  'duedays'   =>  $duedays,
		  'mystatus'   =>  $mystatus,
		  'myamount'   =>  $this->get_var('myamount', ($gaaid==0)?"0":$rs_ar->fields['myamount']),
		  'mynote'   =>  $this->get_var('mynote', ($gaaid==0)?"":$rs_ar->fields['mynote']),
		  'REF'   =>  $this->get_var('ref_text', ($gaaid==0)?"":$rs_ar->fields['ref_text']),
		  'VSTATUS' => $status,
		  'DEDUC' =>$DEDUC,
		  
		  'ret_desc'   =>  $this->get_var('ret_desc', ($gaaid==0)?"":$rs_ar->fields['retensi_desc']),
		  'ret_val'   =>  $this->get_var('ret_val', ($gaaid==0)?"0":$rs_ar->fields['retensi_amount']),
		  'MAXJO2'   => $joamount,
		  'MAXPO2'   => $poamount,
		  'CHK' =>  $this->get_var('ppn', ($gaaid==0)? "checked" : (($rs_ar->fields['ppn_amount'] != 0)? "checked":"")),
      'subtotal' => '0',
      'ppn_amount' => $rs_ar->fields['ppn_amount'],
      //gunakan nomor ini
      'arno' => $arno,
          ));		
	
	  // approval log
	$tpl->defineDynamicBlock('log');
	$sql  = "
		SELECT TO_CHAR(al.aldate, 'DD-Mon-YYYY') AS aldate,
		al.alnote, al.alstatus, p.name_real
		FROM approval_log al, person p
		WHERE al.alby=p.pid AND al.altype=4 AND ref_id={$gaaid}";
	$rs   = $base->dbQuery($sql);
	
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
    }
	
	$sqg = "select a.gltid, format_glcode(a.trans_date,c.prefix_code,a.form_id,a.gltid) AS glcode
			from gl_trans a, gl_ap_ar b, gl_transtype c
			where a.gttid=4 and a.gttid=c.gttid and a.reff_id=b.gaaid
				  and b.mytype=101 and b.gaaid=".$gaaid;
	$rg = $base->dbQuery($sqg);
	if(!$rg->EOF)
	{		
		$gl = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$rg->fields['gltid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$rg->fields['glcode'].'</a>';
		$tpl->assign('VGL', $gl);
	} 
		else 
	{
		$tpl->assign('VGL', '');
  }

    if ($mystatus==4)
    {
      $gl = '<a href="print.php?mod=finance_ar_prn&cmd=print_ar&__submenu=1&gaaid='.$gaaid.'&'.MYSID.
        '" onClick="NewWindow(this.href,\'print_invoice_ar\',900,600,\'yes\');return false;">
        <image src="images/print.gif" border="0" title="Detail");"> Invoice :'.
        $base->dbGetOne("SELECT format_inv(ref_id,mydate) as invcode 
        FROM v_list_ar where gaaid={$gaaid}").'</a>';
      $tpl->assign('vprint', $gl);
      
      $gl = '<a href="print.php?mod=finance_ar_prn&cmd=print_faktur_ar&__submenu=1&gaaid='.$gaaid.'&'.MYSID.
        '" onClick="NewWindow(this.href,\'print_faktur_ar\',900,600,\'yes\');return false;">
        <image src="images/faktur.gif" border="0" title="Detail");"> Faktur :'.
        $base->dbGetOne("SELECT format_fpajak(ref_id,mydate) as fpajak 
        FROM v_list_ar where gaaid={$gaaid}").'</a>';
      $tpl->assign('vfaktur', $gl);      
    } 
    else 
    {
      $tpl->assign('vprint', '');
      if ($arno >0)
      {
        $tpl->assign('vprint', "<font color=red>(REUSE A/R): INV/$arno/CTI/XX/XX </font>");
      }
      $tpl->assign('vfaktur', '');      
    }
			  		  	
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_pop_wo_item($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('pop_wo_item.html');
    $tpl->defineDynamicBlock('row');
    $d = new dateparse;
    $woid = $this->get_var('woid', 0);

    if($woid <> 0) $addsql = " and b.poid=".$woid;
    else $addsql = "";
    //$sql = "SELECT * FROM v_list_po_client $addsql ORDER BY wocode";
    $sql = "select b.poid,c.*, d.coname
            from v_list_wo a, poc_wo b, work_order c, company d
            where a.woid=b.woid and b.woid=c.woid and a.woid=c.woid and c.coid=d.coid 
                  $addsql 
            order by wocode";
    $rs = $base->dbQuery($sql);
   
    if(!$rs->EOF) {
    while(!$rs->EOF) 
    {
      $tpl->assignDynamic('row',array(
            'WOID'      => $rs->fields['woid'],
            'WOCODE'    => $rs->fields['wocode'],
            'WODESC'    => $rs->fields['wodesc'],
            'CONAME'    => $rs->fields['coname'],
            'WODATE'    => $d->dbtstamp2europedate($rs->fields['wodate']),
            ));
      
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    } // endwhile
    } else {
      $tpl->assign('row','');
    }// endif
    
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_edit_ar($base)/*{{{*/
  {
    $urladd = '?mod=finance_ar&cmd=finance_ar_act&gaaid='.$this->get_var('gaaid').'&mystatus='.$this->get_var('mystatus').'&__submenu=3&edit=y&'.MYSID;
    die('<script language="javascript">
          window.location.replace(\''.$urladd.'\');
        </script>');
  }/*}}}*/
  
  function sub_input_ar_act($base)/*{{{*/
  {
    loadclass('dateparse');
    //$base->db->debug=true;
	  $rec = $this->P;
    $rec['mydate'] = dateparse::iddate2isodate($rec['mydate']);
    $rec['duedate'] = dateparse::iddate2isodate($rec['duedate']);
	  $woid = $this->get_var('woid', 0);
	  $gaaid = $this->get_var('gaaid', 0);
	  $arno = intval($this->get_var('arno'));
	  $sqlcc = array();
	  $joInvVal = array();
   	$joInvDesc = array();
	  $ncoaid = array();
    //print_r($rec);
    
	  if ($gaaid==0) //baru
	  {

      if ($arno > 0)
      {
        //pau:cek nomor invoice ini available ngga
        $sql = "SELECT format_inv(ref_id,mydate) as invcode,coname,wocode
          FROM v_list_ar a
          WHERE ref_id=$arno";
        $rs = $base->dbquery($sql);
        if (!$rs->EOF)
        {
          return $this->tpl = $base->getMessagePage("<h3><font color=red>ERROR: INVOICE NOMOR {$rs->fields['invcode']} SUDAH ADA UNTUK PO \"{$rs->fields['wocode']}\" DAN CUSTOMER \"{$rs->fields['coname']}\"</font></h3>.<br><a href=\"?mod=finance_ar&cmd=list_c_ar&".MYSID."&__submenu=4\">BACK</a>");
        }
      }

      //fix currency
			$xrate = 1;
      if ($rec['mydate']!='') $mytgl = "'".$rec['mydate']."'";
      else $mytgl = 'NOW()';
      $sql = "SELECT a.gcid,b.xrate,wodesc,c.isocode FROM work_order a 
        LEFT JOIN gl_currency c ON (a.gcid=c.gcid)
        LEFT JOIN gl_curr_rate b ON (a.gcid=b.gcid AND DATE($mytgl) between DATE(b.from_date) AND DATE(b.until_date))
        WHERE a.woid=$woid ORDER BY until_date DESC LIMIT 1";
			$rs = $base->dbquery($sql);
      $pocode = $rs->fields['wodesc'];
			if ((floatval($rs->fields['gcid']) != 0) && (intval($rs->fields['xrate'])!= 0))
			{
				$xrate = $rs->fields['xrate'];
        $rec['gcid'] = $rs->fields['gcid'];
        $rec['curr_rate'] = $rs->fields['xrate'];
			}

      //check
      if ((floatval($rs->fields['gcid']) != 0) && (intval($rs->fields['xrate'])<= 0))
      {
        //belum ada currency rate table ...
		    $this->tpl = $base->getMessagePage("Error SETUP:BELUM ADA CURRENCY RATE YANG SESUAI TANGGAL PENAGIHAN ({$rs->fields['isocode']} :: $mytgl)!!!<br>".$base->kcfg['backh']);
		  return;
      }
      //$rec['gaaid'] = $base->dbGetOne("SELECT nextval('gl_ap_ar_gaaid_seq')");
      $sql = "select COALESCE(MAX(ref_id)+1,1) AS refid,format_inv(COALESCE(MAX(ref_id)+1,1),DATE('{$rec['mydate']}')) AS invcode 
        from gl_ap_ar where mytype=101
        AND date_part('YEAR',mydate)=date_part('YEAR',DATE('{$rec['mydate']}'))
        ";
      if ($arno > 0)
      {
        $sql = "select $arno AS refid,format_inv($arno,DATE('{$rec['mydate']}')) AS invcode from gl_ap_ar where mytype=101 AND date_part('YEAR',mydate)=date_part('YEAR',DATE('{$rec['mydate']}'))
        ";
      }
      $rs = $base->dbquery($sql);
      $invcode = $rs->fields['invcode'];
      $invnum  = $rs->fields['refid'];
      
      $rec['ref_id'] = $invnum;
      // Add by UQ couse it using different value for Faktur Pajak
      // Use this field for fill in the Faktur Pajak sequence
      //$rec['faktur_pajak'] = $base->dbGetOne("select ");

      $rec['mytype'] = 101;
      $rec['mystatus']  = 4;	  		  //todo: sementara lsg approve ...
      $rec['create_id'] = $rec['modify_id'] = $_SESSION['userdata']->pid;
      $rec['coaid']     = '';
      $rec['gaaid']     = '';
      $rec['mynote']   .= " $invcode";
	  
	  	if ($this->get_var("ppn","")!="checked" )
			  $rec['ppn_amount'] = 0;

      $rec['myamount_curr'] = 0;

      $rec['ppn_amount_curr'] = 0;
			if ($xrate != 1)
			{
				//$rec['ppn_amount_curr'] = $xrate * $rec['ppn_amount'];
        //$rec['myamount_curr'] = $xrate * $rec['myamount'];
				$rec['ppn_amount_curr'] = $rec['ppn_amount'];
				$rec['ppn_amount']      = $xrate * $rec['ppn_amount_curr'];
        $rec['myamount_curr']   = $rec['myamount'];
        $rec['myamount']        = $xrate * $rec['myamount_curr'];
			}
			
      $sql = "SELECT * FROM gl_ap_ar WHERE 1=2";
      $rs = $base->dbQuery($sql);						
	  	$sqlcc[] = $base->db->getInsertSql($rs,$rec);	
		
      //gl_trans
      $val = array();
      $val['gttid'] = 4;
      $val['trans_date'] = $rec['mydate'];
      $val['description'] = "A/R PO# {$pocode}, Invoice# {$invcode}";
      $val['modify_id'] = $val['create_id'] = $_SESSION['userdata']->pid;
      $val['reff_id'] = "CURRVAL('gl_ap_ar_gaaid_seq')";
      $val['woid'] = $woid;
      $val['gcid'] = $rec['gcid'] == '' ? '0' : $rec['gcid'];
      $val['curr_rate'] = $xrate == 1 ? '1' : $xrate;
      $sqli = "INSERT INTO gl_trans ( gttid, description, trans_date, modify_id, create_id, reff_id, woid , gcid, curr_rate) 
        VALUES ({$val['gttid']},'{$val['description']}','{$val['trans_date']}',{$val['modify_id']},{$val['create_id']},{$val['reff_id']},{$val['woid']},{$val['gcid']},{$val['curr_rate']})";
      $sqlcc[] = $sqli;

      //gl_transdetail piutang A/R
      $sql = "SELECT coaid FROM gl_coa WHERE is_valid='t' AND is_del='f' AND allow_post='t' AND default_account='C_RECEIVABLE_ACCT' LIMIT 1";
      $coaid_ar = $base->dbGetOne($sql);
      if ($coaid_ar == '')
        die("ERROR SETUP: Harap set akun A/R (default Piutang Usaha)");

      if ($rec['myamount']!=0 || $rec['myamount_curr'] != 0)
      {
        $sqlcc[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,debet_curr,curr_rate,modify_id, create_id,detailnote) 
           VALUES (CURRVAL('gl_trans_gltid_seq'),{$coaid_ar},{$rec['myamount']},{$rec['myamount_curr']},$xrate,{$val['modify_id']},{$val['create_id']},'A/R Piutang Invoice PO# $pocode, Invoice# $invcode')";
      }
      
      $joInvVal = $this->get_var('invoice_value',array());	  	  
      $joInvDesc = $this->get_var('ar_jo_desc',array());	  	  	  
      $ncoaid = $this->get_var('coaid',array());
      $njoid = $this->get_var('detail_joid',array());
      $tot = 0;
      foreach($joInvVal as $k => $v)
      {
				$varcur = 0;
				$add = $addvar = '';
				$v = floatval($v);
			  if ($xrate != 1)
        {
				  $varcur = $v;
				  $v = floatval($xrate * $varcur);
        }
        $tot += $v;

        if (($v != 0) || ($joInvDesc[$k]!='') || ($ncoaid[$k]!=''))
        {
					$vcoaid = ($ncoaid[$k] == '') ? 'NULL' : $ncoaid[$k]; 
          //pau: jml invoice ga boleh lebih dari jml jo
          $sql = "SELECT joamount,jocode FROM v_list_jo a where joid=$njoid[$k]";
          $rscek = $base->dbquery($sql);
          $joamount = $rscek->fields['joamount'];
          $myjocode = $rscek->fields['jocode'];
          if ($joamount < $v)
          {
		        $this->tpl = $base->getMessagePage('Error INPUT: Nilai Invoice ('.$v.') tidak boleh melebihi nilai JO '.$myjocode.' ('.$joamount.')<br>'.$base->kcfg['backh']);
            return;
            
          }
          $sqlcc[] = "insert into gl_ar_ap_jo
            (ar_jo_desc,coaid,gaaid,create_id,modify_id,invoice_value,invoice_value_curr,joid) values 
            ('{$joInvDesc[$k]}',{$vcoaid},CURRVAL('gl_ap_ar_gaaid_seq'),{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid},{$v},{$varcur},{$njoid[$k]})";	

          //gl_transdetail
          if (($ncoaid[$k] != '') && ($v != 0))
          {
            if ($v > 0) //normal
            {
              $adddesc = '';
              if ($rec['ar_ap_type'] == 1) $adddesc = 'DP: ';
              if ($v != 0 || $varcur != 0)
              {
                $sqlcc[] = "INSERT INTO gl_transdetail (gltid,coaid,credit,credit_curr,curr_rate,create_id,modify_id,detailnote,joid,reff_id) 
                VALUES (CURRVAL('gl_trans_gltid_seq'),{$ncoaid[$k]},{$v},{$varcur},$xrate,{$val['modify_id']},{$val['create_id']},'JO# '||(SELECT jocode FROM v_list_jo_lkp z WHERE z.joid={$njoid[$k]}) || ' ".$adddesc."A/R {$joInvDesc[$k]} PO# $pocode, Invoice# $invcode',{$njoid[$k]},CURRVAL('gl_ar_ap_jo_gajid_seq'))";
              }
              //update JO
              $sqlcc[] = "UPDATE job_order SET joamount_invoiced=COALESCE(joamount_invoiced,0)+$v, joamount_invoiced_curr=COALESCE(joamount_invoiced_curr,0)+$varcur WHERE joid={$njoid[$k]}";
              //cek bila sudah ada DP maka kurangi ...
              if ($rec['ar_ap_type'] != 1)
              {
                $sqlz = "SELECT a.gajid,a.coaid,credit,credit_curr, c.curr_rate,
                  c.detailnote,
                  b.ref_id,b.mydate,dp_reversed
                  FROM gl_ar_ap_jo a, gl_ap_ar b, gl_transdetail c, gl_trans d
                  WHERE a.gaaid=b.gaaid AND b.ar_ap_type=1 AND a.gajid=c.reff_id
                  AND c.gltid=d.gltid AND d.gttid=4 AND d.reff_id=b.gaaid
                  AND b.woid={$rec['woid']} AND a.joid={$njoid[$k]}
                  AND b.mytype=101";
                $rsz = $base->dbquery($sqlz);
                while (!$rsz->EOF)
                {
                  if (($rsz->fields['dp_reversed'] == 0) && ($rsz->fields['credit']>0)) //harus di balik
                  {

                    //update gl_ar_ap_jo yg DP
                    $sqlcc[] = "UPDATE gl_ar_ap_jo SET dp_reversed=invoice_value WHERE gajid={$rsz->fields['gajid']}";
                    //gl_transdetail untuk reverse DP
                    $sqlcc[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,debet_curr,curr_rate,create_id,modify_id,detailnote,joid) 
                    VALUES (CURRVAL('gl_trans_gltid_seq'),{$rsz->fields['coaid']},{$rsz->fields['credit']},{$rsz->fields['credit_curr']},{$rsz->fields['curr_rate']},{$val['modify_id']},{$val['create_id']},'Reverse DP: Invoice# $invcode REF: {$rsz->fields['detailnote']}',{$njoid[$k]})";

                    //gl_transdetail untuk reverse DP ke Pendapatan
                    $sqlcc[] = "INSERT INTO gl_transdetail (gltid,coaid,credit,credit_curr,curr_rate,create_id,modify_id,detailnote,joid) 
                    VALUES (CURRVAL('gl_trans_gltid_seq'),{$ncoaid[$k]},{$rsz->fields['credit']},{$rsz->fields['credit_curr']},{$rsz->fields['curr_rate']},{$val['modify_id']},{$val['create_id']},'Reverse DP: Invoice# $invcode REF: {$rsz->fields['detailnote']}',{$njoid[$k]})";
                  }
                  $rsz->moveNext();
                }
              }
            }
          }
        }
        
      }	

      if ($tot <= 0)
      {
		     $this->tpl = $base->getMessagePage('Error INPUT: Nilai Invoice Tidak boleh NOL <br>'.$base->kcfg['backh']);
          return;
      }

      //recheck ...
      $tota = round($rec['myamount'] - $rec['ppn_amount']);
      if ($tot != $tota)
      {
        htmldie("ERROR INPUT: Transaksi tidak balance. ($tot:{$tota}) [{$rec['myamount']} - {$rec['ppn_amount']}]");
      }
	  	if ($this->get_var("ppn","")=="checked" )
			{
				$coaid_ppn = $base->dbgetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_PPN_KELUAR' AND is_valid='t' AND is_del='f' AND allow_post='t'");
        
				if ($coaid_ppn == '')
          die("SETUP ERROR: Harap set akun default untuk PPN Keluaran");

        if ($rec['ppn_amount'] != 0 || $rec['ppn_amount_curr'] != 0)
        {
          $sqlcc[] = "INSERT INTO gl_transdetail (gltid,coaid,credit,credit_curr,curr_rate,create_id,modify_id,detailnote) 
              VALUES (CURRVAL('gl_trans_gltid_seq'),{$coaid_ppn},{$rec['ppn_amount']},{$rec['ppn_amount_curr']},$xrate,{$rec['modify_id']},{$rec['create_id']},'PPN A/R PO# $pocode, Invoice# $invcode')";
        }
			}
      
      // add by UQ 4 autoposted GL
      $sqqq     = "select a.setup_value from global_setup a
        where a.setup_group='accounting' and a.setup_name='auto_posting'";
      $autopost = ($base->dbGetOne($sqqq))=='t'?true:false;
      if ($autopost)
      {
        $sqqq    = "update gl_trans set is_posted=true where gttid=4 and gltid=CURRVAL('gl_trans_gltid_seq')";
        $sqlcc[] = $sqqq;
      }


    }
    else //act edit
    {
      if($rec['mystatus'] == 1) $rec['mystatus']++;
      else $rec['mystatus'] = $rec['mystatus'];
      $sql = "SELECT * FROM gl_ap_ar WHERE gaaid=".$this->get_var('gaaid');
      $rs = $base->dbQuery($sql);

      //update gl_ar_ap dulu

      
    }
	  
	/* 
  print('<pre>');
  print_r($sqlcc);
  print('</pre>');
  die();
  */
  //$base->db->debug = true;
    $ret = $base->array_trans_execute($sqlcc);
    if ($ret != '')
    {
		  $errmsg = $ret;
		  $this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);
		  return;
    }
    
		$base->kcfg['soft_error'] = false;
    if ($gaaid == 0)
    {
      $gaaid = $base->dbGetOne("SELECT CURRVAL('gl_ap_ar_gaaid_seq')");
    }

    $this->tpl = $base->getMessagePage('OPS OK. Please wait ...<script language="javascript">location.replace(\'?mod=finance_ar&cmd=input_ar&__submenu=4&gaaid='.$gaaid.'&'.MYSID.'\');</script>\')');

		/*$this->tpl = $base->getMessagePage('OPS OK. Please wait ...<script language="javascript">location.replace(\'?mod=finance_ar&cmd=list_ar&__submenu=4&'.MYSID.'\');// </script>\')');*/
	  
  }/*}}}*/

  function sub_pop_po_ar($base)/*{{{*/
  {
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $tpl->assign('ONE','<div id="ContentPop">');$tpl->parseConcat();
    if($this->get_var('_search_fld')=='')
      $addsql=" AND lower(wocode) LIKE '%".strtolower($this->get_var('key'))."%'";
    else $addsql = "";
    
    $coid = $this->get_var('coid');		
    if($coid <> '') $addsql = ($addsql=="")?" AND coid=".$coid:" AND coid=".$coid;
    //else $addsql = "";
    
    $sql = "SELECT a.wocode,a.wodesc,c.isocode,
            format_money(SUM(coalesce(b.joamount*b.joamount_cor,0))),a.woid 
            FROM work_order a LEFT JOIN job_order b ON (a.woid=b.woid)
            LEFT JOIN gl_currency c ON (a.gcid=c.gcid)
            WHERE (wotype=1) $addsql
            {OWHERE}
            GROUP BY a.wocode,a.wodesc,a.woid,c.gcid,c.isocode
                  ";
                  //AND (wotype=1 OR wotype=2) $addsql
    
		//echo $sql;
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'popup_wo_ar','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['title'] = 'Select Customer Purchase Order';
		
    $ag->do_list($base);
		
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
    $tpl->assign('ONE','</div>');$tpl->parseConcat();
    $this->tpl = $tpl;
  }/*}}}*/


  //braw ok
  function sub_aging_ar_multi ($base)/*{{{*/
  {
    //$base->db->debug = true;
  	$xls = ($this->get_var('xls','')=="")? false: true;

	//begin tambahan @author HilmanZaky
    if ($xls)
    {
      $tpl  = $base->_get_tpl('finance_aging_ar_prn.html');    
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.'filename=aging_ar.xls');
    }
    else
	//end tambahan @author HilmanZaky
    $tpl = $base->_get_tpl('finance_aging_ar.html');
    $tpl->defineDynamicBlock(array('row'));

    $coid = $this->get_var('coid');

   /* $sql  = "
      SELECT '-- All Client --' AS coname, -100 AS coid UNION
      SELECT co.cocode||'-'||co.coname, co.coid FROM company co WHERE co.is_customer='t' AND co.is_bank<>'t' 
      ORDER BY coname";*/
    $sql  = "
      SELECT '-- All Client --' AS coname, -100 AS coid UNION
      SELECT UPPER(co.ifirm_name), co.ifirm_id AS coid FROM insurance_firm co";
    $rs   = $base->dbQuery($sql);

    $tpl->assign('COID', $rs->getMenu2('coid', $coid, false, false));

    $tpl->assign(array(
      'SNAME' => session_name(),
      'SID'   => session_id()
    ));

    if ($coid=='')
    {
      $tpl->defineDynamicBlock('show');
      $tpl->assign('show', '');

      $tpl->assign('PERTGL', '...');
      $this->tpl = $tpl;
      return;
    }

    $val = array();
    $val['pertgl'] = date('d F Y');
    $val['tgl'] = date('d F Y');

    //cari berapa minggu yg hrs di tampilkan
    $sql = "SELECT
    extract(week FROM MIN(a.duedate)) AS minweek,
    extract(week FROM MAX(a.duedate)) AS maxweek,
    extract(week FROM NOW()) AS weeknow,
    extract(epoch FROM MIN(duedate)) AS minepoch,
    extract(epoch FROM NOW()) AS nowepoch,
    extract(epoch FROM MAX(duedate)) AS maxepoch
      FROM gl_ap_ar a
      WHERE (CASE WHEN a.gcid=0 THEN (a.myamount<>a.total_payment) ELSE (a.myamount_curr<>a.total_payment_curr) END)";//multi currency harus bisa
    $rs = $base->dbquery($sql);

    $current_week = $rs->fields['weeknow'];
    $current_year = date('Y');

    if (($rs->fields['minepoch'] < $rs->fields['nowepoch']) && 
        ($rs->fields['maxepoch'] < $rs->fields['nowepoch']))
    {
      $numweek = intval(($rs->fields['nowepoch']-$rs->fields['minepoch'])/(7*24*3600));
      $cur = $rs->fields['minepoch'];
      $maxcur = $rs->fields['nowepoch'];
    }
    elseif (($rs->fields['minepoch'] < $rs->fields['nowepoch']) && 
        ($rs->fields['maxepoch'] >= $rs->fields['nowepoch']))
    {
      $numweek = intval(($rs->fields['maxepoch'] - $rs->fields['minepoch'])/(7*24*3600));
      $cur = $rs->fields['minepoch'];
      $maxcur = $rs->fields['maxepoch'];
    }
    elseif ($rs->fields['maxepoch'] >= $rs->fields['nowepoch'])
    {
      $numweek = intval(($rs->fields['maxepoch'] - $rs->fields['nowepoch'])/(7*24*3600));
      $cur = $rs->fields['nowepoch'];
      $maxcur = $rs->fields['maxepoch'];
    }
    $numweek++;

    $val['colspan'] = $numweek + 2;
    $val['colspan2'] = $numweek + 9;

    /*
    */
    $mycur = $cur;
    $curweek = intval(strftime('%W',$cur));

//print(date('Y-m-d', $cur));
    loadclass('dateparse');
    $dp = new dateparse;
    $arrweek[date('Y',$cur)] = dateparse::get_array_week(date('Y',$cur));
    $arrweek[date('Y',$cur)] = dateparse::get_array_week(date('Y',$maxcur));

    //isi header week
    $aday = 7 * 24 * 3600;
    $myweeks = array();
    /*
    for ($i=1;$i<=$numweek;$i++, $cur+=$aday)
    {
      $week1 = strftime('%W - %b',$cur);
      $wdate1 = $arrweek[date('Y',$cur)][intval(strftime('%W',$cur))];
      $tgl1 = date('d',$wdate1[0]);
      $tgl2 = date('d',$wdate1[1]);
      $val['week'] .= "<td class=xl297618 width=80 style='width:85pt'>Week $week1</td>";
      $val['wdate'] .= "<td class=xl297618 width=79 style='width:59pt'>$tgl1 - $tgl2</td>";
      $val['space'] .= '<td width=113 style=\'width:85pt\'></td>';
      $myweeks[] = array(intval(strftime('%W',$cur)),date('Y',$cur));
    }
    */

    $cur = $mycur;
    $week1 = strftime('%W - %b',$cur);
    $val['week']  = "<td class=xl297618 width=80 style='width:85pt'>&lt; Week $week1</td>";
    $val['week'] .= "<td class=xl297618 width=80 style='width:85pt'>Week $week1</td>";
    $cur+=$aday;
    $week1 = strftime('%W - %b',$cur);
    $val['week'] .= "<td class=xl297618 width=80 style='width:85pt'>Week $week1</td>";
    $cur+=$aday;
    $week1 = strftime('%W - %b',$cur);
    $val['week'] .= "<td class=xl297618 width=80 style='width:85pt'>Week $week1</td>";
    $val['week'] .= "<td class=xl297618 width=80 style='width:85pt'>&gt; Week $week1</td>";

    //start outer loop
    $addsql = $coid==-100 ? "" : " AND a.coid={$coid}";
    /*$sql = "SELECT
      b.coid,b.coname,SUM(c.invoice_value) AS total_myamount
      FROM
      gl_ap_ar a, v_list_jo b, gl_ar_ap_jo c
      WHERE a.gaaid=c.gaaid AND c.joid=b.joid
      AND a.myamount <> a.total_payment
      AND a.mytype=101 {$addsql}
      GROUP BY b.coid,b.coname
      ORDER BY b.coname";*/
    $sql = "SELECT
      a.coid,c.ifirm_name AS coname,SUM(a.myamount-a.total_payment) AS total_myamount
      FROM
      gl_ap_ar a, insurance_firm c
      WHERE c.ifirm_id=a.coid
      AND a.myamount <> a.total_payment
      AND a.mytype=101 {$addsql}
      GROUP BY a.coid,c.ifirm_name
      ORDER BY c.ifirm_name";
    //$base->db->debug=true;
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }
    $oconame = '';
    $total = 0;
    $arrtotals = array();

    $sum_ttl = array(
      'prev'  => 0,
      'col1'  => 0,
      'col2'  => 0,
      'col3'  => 0,
      'col4'  => 0,
      'next'  => 0
    );
    while (!$rs->EOF)
    {
      $total += $rs->fields['total_myamount'];
      $s = '';
      $oconame = $rs->fields['coname'];
      $s = " <tr class=xl377618 height=18 style='mso-height-source:userset;height:14.1pt'>
      <td colspan=13 height=18 class=xl627618 style='height:14.1pt'>{$rs->fields['coname']}</td>
      </tr>
      ";
$sql = "SELECT
        a.myamount,a.total_payment,
        ((DATE(duedate) - DATE(NOW()))) AS duedays,
        format_inv(a.ref_id,a.mydate) as invcode,
        --format_inv(a.ref_id,a.mydate) as invcode,
        a.myamount-a.total_payment AS invoice_value,
        extract(week FROM duedate) AS weekdue,
        extract(epoch FROM duedate) AS dueepoch,
        DATE(mydate) AS invdate,DATE(duedate) AS invduedate,'' AS pocode
        FROM
        gl_ap_ar a
        WHERE a.coid={$rs->fields['coid']}
        AND a.myamount <> a.total_payment AND a.mytype=101
        ORDER BY a.mydate 
        ";

      $rs2 = $base->dbquery($sql);
      $n = 0;
      $ss = $space = '';
      $subcompany_tot = array();

      $sum_week = array(
        'prev'  => 0,
        'col1'  => 0,
        'col2'  => 0,
        'col3'  => 0,
        'col4'  => 0,
        'next'  => 0
      );
      while (!$rs2->EOF)
      {
        $ss = $space = '';
        $rowtot = '';
        $cur = $mycur;
        $dueepoch = $rs2->fields['dueepoch'];
        for ($j = 0; $j < $numweek; $j++, $cur += $aday)
        {
          $jml = '';
          if (($myweeks[$j][0] == intval(strftime('%W',$dueepoch))) && ($myweeks[$j][1] == date('Y',$dueepoch)))
          {
            //$jml = $this->format_money($base,($rs2->fields['myamount'] - $rs2->fields['total_payment']));
            $jml = $this->format_money($base,$rs2->fields['invoice_value']);
            $subcompany_tot[$j] += $rs2->fields['invoice_value'];
            $arrtotals[$j] += $rs2->fields['invoice_value'];
          }
          $ss .= "  <td class=xl507618 x:str=\"{$jml}\"><span
              style='mso-spacerun:yes'>&nbsp;</span>{$jml}<span
                style='mso-spacerun:yes'>&nbsp;</span></td>
                  ";
        }

        /*
        $new_myweek = array(
          'curr'  => array($current_week, $current_year),
          'cur1'  => array(($current_week+1)%52, $current_week+1 > 52 ? $current_year+1 : $current_year),
          'cur2'  => array(($current_week+2)%52, $current_week+2 > 52 ? $current_year+1 : $current_year)
        );
        $new_jml = array(
          'prev'  => intval(strftime('%W',$dueepoch)<$new_myweek['curr'][0] && date('Y',$dueepoch)<=$new_myweek['curr'][1] ? $rs2->fields['invoice_value'] : 0),
          'curr'  => intval(strftime('%W',$dueepoch)==$new_myweek['curr'][0] && date('Y',$dueepoch)==$new_myweek['curr'][1] ? $rs2->fields['invoice_value'] : 0),
          'cur1'  => intval(strftime('%W',$dueepoch)==$new_myweek['cur1'][0] && date('Y',$dueepoch)==$new_myweek['cur1'][1] ? $rs2->fields['invoice_value'] : 0),
          'cur2'  => intval(strftime('%W',$dueepoch)==$new_myweek['cur2'][0] && date('Y',$dueepoch)==$new_myweek['cur2'][1] ? $rs2->fields['invoice_value'] : 0),
          'next'  => intval(strftime('%W',$dueepoch)>$new_myweek['cur2'][0] && date('Y',$dueepoch)>=$new_myweek['cur2'][1] ? $rs2->fields['invoice_value'] : 0)

        );
         */
        /* modified by UQ
        $new_myweek = array(
          'col1'  => date('Y-m-d'),
          'col2'  => date('Y-m-d', mktime(0,0,0,date('m'),date('d')+7,date('Y'))),
          'col3'  => date('Y-m-d', mktime(0,0,0,date('m'),date('d')+14,date('Y'))),
          'col4'  => date('Y-m-d', mktime(0,0,0,date('m'),date('d')+44,date('Y'))),
          'col5'  => date('Y-m-d', mktime(0,0,0,date('m'),date('d')+74,date('Y')))
        );
        */

        $new_myweek = array(
          'col1'  => 1,
          'col2'  => 7,
          'col3'  => 14,
          'col4'  => 44,
          'col5'  => 74
        );
        
/*        
        print('<pre>');
        print_r($new_myweek);
        echo($rs2->fields['invduedate']);
        print('</pre>');
 */
        /* modified bby UQ
        $new_jml = array(
          'prev'  => $rs2->fields['invduedate']<$new_myweek['col1'] ? $rs2->fields['invoice_value'] : 0,
          'col1'  => $rs2->fields['invduedate']>=$new_myweek['col1'] && $rs2->fields['invduedate']<$new_myweek['col2'] ? 
                       $rs2->fields['invoice_value'] : 0,
          'col2'  => $rs2->fields['invduedate']>=$new_myweek['col2'] && $rs2->fields['invduedate']<$new_myweek['col3'] ? 
                       $rs2->fields['invoice_value'] : 0,
          'col3'  => $rs2->fields['invduedate']>=$new_myweek['col3'] && $rs2->fields['invduedate']<$new_myweek['col4'] ? 
                       $rs2->fields['invoice_value'] : 0,
          'col4'  => $rs2->fields['invduedate']>=$new_myweek['col4'] && $rs2->fields['invduedate']<$new_myweek['col5'] ? 
                       $rs2->fields['invoice_value'] : 0,
          'next'  => $rs2->fields['invduedate']>$new_myweek['col5'] ? $rs2->fields['invoice_value'] : 0,
        );
        */
$new_jml = array(
          'prev'  => $rs2->fields['duedays']<$new_myweek['col1'] ? $rs2->fields['invoice_value'] : 0,
          'col1'  => $rs2->fields['duedays']>=$new_myweek['col1'] && $rs2->fields['duedays']<$new_myweek['col2'] ? 
                       $rs2->fields['invoice_value'] : 0,
          'col2'  => $rs2->fields['duedays']>=$new_myweek['col2'] && $rs2->fields['duedays']<$new_myweek['col3'] ? 
                       $rs2->fields['invoice_value'] : 0,
          'col3'  => $rs2->fields['duedays']>=$new_myweek['col3'] && $rs2->fields['duedays']<$new_myweek['col4'] ? 
                       $rs2->fields['invoice_value'] : 0,
          'col4'  => $rs2->fields['duedays']>=$new_myweek['col4'] && $rs2->fields['duedays']<$new_myweek['col5'] ? 
                       $rs2->fields['invoice_value'] : 0,
          'next'  => $rs2->fields['duedays']>=$new_myweek['col5'] ? $rs2->fields['invoice_value'] : 0,
        );
        
        //print('<pre>');
        //print_r($new_jml);
        //print('</pre>');

        $new_ss = "<td align='right' class=xl507618 x:str=\"".$this->format_money($base, $new_jml['prev']).
          "\"><span style='mso-spacerun:yes'>&nbsp;</span>".$this->format_money($base, $new_jml['prev']).
          "<span style='mso-spacerun:yes'>&nbsp;</span></td>";
        $new_ss.= "<td align='right' class=xl507618 x:str=\"".$this->format_money($base, $new_jml['col1']).
          "\"><span style='mso-spacerun:yes'>&nbsp;</span>".$this->format_money($base, $new_jml['col1']).
          "<span style='mso-spacerun:yes'>&nbsp;</span></td>";
        $new_ss.= "<td align='right' class=xl507618 x:str=\"".$this->format_money($base, $new_jml['col2']).
          "\"><span style='mso-spacerun:yes'>&nbsp;</span>".$this->format_money($base, $new_jml['col2']).
          "<span style='mso-spacerun:yes'>&nbsp;</span></td>";
        $new_ss.= "<td align='right' class=xl507618 x:str=\"".$this->format_money($base, $new_jml['col3']).
          "\"><span style='mso-spacerun:yes'>&nbsp;</span>".$this->format_money($base, $new_jml['col3']).
          "<span style='mso-spacerun:yes'>&nbsp;</span></td>";
        $new_ss.= "<td align='right' class=xl507618 x:str=\"".$this->format_money($base, $new_jml['col4']).
          "\"><span style='mso-spacerun:yes'>&nbsp;</span>".$this->format_money($base, $new_jml['col4']).
          "<span style='mso-spacerun:yes'>&nbsp;</span></td>";
        $new_ss.= "<td align='right' class=xl507618 x:str=\"".$this->format_money($base, $new_jml['next']).
          "\"><span style='mso-spacerun:yes'>&nbsp;</span>".$this->format_money($base, $new_jml['next']).
          "<span style='mso-spacerun:yes'>&nbsp;</span></td>";

        $sum_week['prev'] += $new_jml['prev'];  $sum_ttl['prev'] += $new_jml['prev'];
        $sum_week['col1'] += $new_jml['col1'];  $sum_ttl['col1'] += $new_jml['col1'];
        $sum_week['col2'] += $new_jml['col2'];  $sum_ttl['col2'] += $new_jml['col2'];
        $sum_week['col3'] += $new_jml['col3'];  $sum_ttl['col3'] += $new_jml['col3'];
        $sum_week['col4'] += $new_jml['col4'];  $sum_ttl['col4'] += $new_jml['col4'];
        $sum_week['next'] += $new_jml['next'];  $sum_ttl['next'] += $new_jml['next'];
        
//print('<pre>');
//print_r($new_myweek);
//print_r($new_jml);
//print('</pre>');

        $n++;
        $tpl->assignDynamic('row',array(
          'ROWCONAME' => $n == 1 ? $s : '',
          'JOCODE' => $rs2->fields['jocode'],
          'NO'  => $n,
          'TGLINV'  => $dp->isodate2date($rs2->fields['invdate']),
          'INVNO'  => $rs2->fields['invcode'],
          'DUEDAYS'  => $rs2->fields['duedays'],
          'DUEDATE'  => $dp->isodate2date($rs2->fields['invduedate']),
          'POCODE'  => $rs2->fields['pocode'],
          'JODESC'  => substr($rs2->fields['jodesc'],0,48) . ((strlen($rs2->fields['jodesc']) > 48) ? '...' : ''),
          'AMOUNT'  => $this->format_money($base,$rs2->fields['invoice_value']),
          'WAMOUNT'  => $new_ss,
          'ROWTOT' => $rowtot,
        ));
        $rs2->moveNext();
        if ($rs2->EOF)
        {
          /*
          $twamount = '';
          for ($j = 0; $j < $numweek; $j++)
          {
            $twamount .= "<td class=xl527618 x:str=\"".$this->format_money($base,$subcompany_tot[$j])."\"><span
              style='mso-spacerun:yes'>&nbsp;</span>".$this->format_money($base,$subcompany_tot[$j])."<span
                style='mso-spacerun:yes'>&nbsp;</span></td>";
          }
          */
          $twamount = '';
          foreach ($sum_week as $ii => $vv)
          {
            $twamount .= "<td align='right' class=xl527618 x:str=\"".$this->format_money($base,$vv)."\"><span
              style='mso-spacerun:yes'>&nbsp;</span>".$this->format_money($base,$vv)."<span
                style='mso-spacerun:yes'>&nbsp;</span></td>";
          }
          $rowtot = "
          <tr>
            <td colspan=6 class='grayed'>TOTAL {$rs->fields['coname']}</td>
            <td align=right x:str=\"".$this->format_money($base,$rs->fields['total_myamount'])."\"><span
            style='mso-spacerun:yes'>&nbsp;</span>".$this->format_money($base,$rs->fields['total_myamount'])."</td>
            $twamount
          </tr>
            ";
          $tpl->assignDynamic('row','ROWTOT',$rowtot);
        }
        $tpl->parseConcatDynamic('row');
      }
      $rs->moveNext();
    }
    
    $val['tot'] = $this->format_money($base,$total);
    
    $cur = $mycur;
    for ($i=0;$i<$numweek;$i++, $cur+=$aday)
    {
      $totw = $this->format_money($base,$arrtotals[$i]);
      //$val['totw'] .= "
      //    <td class=xl557618 x:str=\"$totw\"><span
      //    style='mso-spacerun:yes'>&nbsp;</span>$totw<span
      //    style='mso-spacerun:yes'>&nbsp;</span></td>              
      //  ";
    }

    foreach ($sum_ttl as $ii => $vv)
    {
      $val['totw'] .= "
          <td align='right' class=xl557618 x:str=\"".$this->format_money($base, $vv)."\"><span
          style='mso-spacerun:yes'>&nbsp;</span>".$this->format_money($base, $vv)."<span
          style='mso-spacerun:yes'>&nbsp;</span></td>              
        ";
    }

    foreach($val as $k=>$v)
    {
      $tpl->Assign(strtoupper($k),$v);
    }
    
    $this->tpl = $tpl;

    /*
    $tpl = $base->_get_tpl('accounting_aging_ar.html');
    
    header('content-type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=aging_ar.mht');
    $tpl->echoparsedpage();exit;
    */
  }/*}}}*/

  function sub_aging_ar ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('finance_aging_ar.html');
    $tpl->defineDynamicBlock(array('row'));

    $val = array();
    $val['pertgl'] = date('d F Y');
    $val['tgl'] = date('d F Y');
    //cari berapa minggu yg hrs di tampilkan
    $sql = "SELECT
    extract(week FROM MIN(a.duedate)) AS minweek,
    extract(week FROM MAX(a.duedate)) AS maxweek,
    extract(week FROM NOW()) AS weeknow,
    extract(epoch FROM MIN(duedate)) AS minepoch,
    extract(epoch FROM NOW()) AS nowepoch,
    extract(epoch FROM MAX(duedate)) AS maxepoch
      FROM gl_ap_ar a
      WHERE a.myamount<>a.total_payment";
    $rs = $base->dbquery($sql);
    if (($rs->fields['minepoch'] < $rs->fields['nowepoch']) && 
        ($rs->fields['maxepoch'] < $rs->fields['nowepoch']))
    {
      $numweek = intval(($rs->fields['nowepoch']-$rs->fields['minepoch'])/(7*24*3600));
      $cur = $rs->fields['minepoch'];
      $maxcur = $rs->fields['nowepoch'];
    }
    elseif (($rs->fields['minepoch'] < $rs->fields['nowepoch']) && 
        ($rs->fields['maxepoch'] >= $rs->fields['nowepoch']))
    {
      $numweek = intval(($rs->fields['maxepoch'] - $rs->fields['minepoch'])/(7*24*3600));
      $cur = $rs->fields['minepoch'];
      $maxcur = $rs->fields['maxepoch'];
    }
    elseif ($rs->fields['maxepoch'] >= $rs->fields['nowepoch'])
    {
      $numweek = intval(($rs->fields['maxepoch'] - $rs->fields['nowepoch'])/(7*24*3600));
      $cur = $rs->fields['nowepoch'];
      $maxcur = $rs->fields['maxepoch'];
    }
    $numweek++;

    $val['colspan'] = $numweek;
    $val['colspan2'] = $numweek + 7;
    $mycur = $cur;

    $curweek = intval(strftime('%W',$cur));

    loadclass('dateparse');
    $dp = new dateparse;
    $arrweek[date('Y',$cur)] = dateparse::get_array_week(date('Y',$cur));
    $arrweek[date('Y',$cur)] = dateparse::get_array_week(date('Y',$maxcur));

    //isi header week
    $aday = 7 * 24 * 3600;
    $myweeks = array();
    for ($i=1;$i<=$numweek;$i++, $cur+=$aday)
    {
      $week1 = strftime('%W - %b',$cur);
      $wdate1 = $arrweek[date('Y',$cur)][intval(strftime('%W',$cur))];
      $tgl1 = date('d',$wdate1[0]);
      $tgl2 = date('d',$wdate1[1]);
      $val['week'] .= "<td class=xl297618 width=80 style='width:85pt'>Week $week1</td>";
      $val['wdate'] .= "<td class=xl297618 width=79 style='width:59pt'>$tgl1 - $tgl2</td>";
      $val['space'] .= '<td width=113 style=\'width:85pt\'></td>';
      $myweeks[] = array(intval(strftime('%W',$cur)),date('Y',$cur));
    }
    
    //start outer loop
    $sql = "SELECT
      b.coid,b.coname,SUM(a.myamount) AS total_myamount
      FROM
      gl_ap_ar a, v_list_jo b, gl_ar_ap_jo c
      WHERE a.gaaid=c.gaaid AND c.joid=b.joid
      AND a.myamount <> a.total_payment
      AND a.mytype=101
      GROUP BY b.coid,b.coname
      ORDER BY b.coname";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }
    $oconame = '';
    $total = 0;
    $arrtotals = array();
    while (!$rs->EOF)
    {
      $total += $rs->fields['total_myamount'];
      $s = '';
      $oconame = $rs->fields['coname'];
      $s = " <tr class=xl377618 height=18 style='mso-height-source:userset;height:14.1pt'>
      <td colspan=".($numweek + 7)." height=18 class=xl627618 style='height:14.1pt'>{$rs->fields['coname']}</td>
      </tr>
      ";
      //detail
      $sql = "SELECT DISTICT
        a.myamount,a.total_payment,((DATE(duedate)-DATE(mydate))) AS duedays,
        c.invoice_value,
        extract(week FROM duedate) AS weekdue,
        extract(epoch FROM duedate) AS dueepoch,
        DATE(mydate) AS invdate,DATE(duedate) AS invduedate,b.*
        FROM
        gl_ap_ar a, v_list_jo b, gl_ar_ap_jo c
        WHERE a.gaaid=c.gaaid AND c.joid=b.joid AND a.coid={$rs->fields['coid']}
        AND a.myamount <> a.total_payment AND a.mytype=101
        ORDER BY a.mydate
        ";
      $rs2 = $base->dbquery($sql);
      $n = 0;
      $ss = $space = '';
      $subcompany_tot = array();
      while (!$rs2->EOF)
      {
        $ss = $space = '';
        $rowtot = '';
        $cur = $mycur;
        $dueepoch = $rs2->fields['dueepoch'];
        for ($j = 0; $j < $numweek; $j++, $cur += $aday)
        {
          $jml = '';
          if (($myweeks[$j][0] == intval(strftime('%W',$dueepoch))) && ($myweeks[$j][1] == date('Y',$dueepoch)))
          {
            //$jml = $this->format_money($base,($rs2->fields['myamount'] - $rs2->fields['total_payment']));
            $jml = $this->format_money($base,$rs2->fields['invoice_value']);
            $subcompany_tot[$j] += $rs2->fields['invoice_value'];
            $arrtotals[$j] += $rs2->fields['invoice_value'];
          }
          $ss .= "  <td class=xl507618 x:str=\"{$jml}\"><span
              style='mso-spacerun:yes'>&nbsp;</span>{$jml}<!--span
                style='mso-spacerun:yes'>&nbsp;</span--></td>
                  ";
        }
        $n++;
        $tpl->assignDynamic('row',array(
          'ROWCONAME' => $n == 1 ? $s : '',
          'JOCODE' => $rs2->fields['jocode'],
          'NO'  => $n,
          'TGLINV'  => $dp->isodate2date($rs2->fields['invdate']),
          'INVNO'  => $rs2->fields['gaaid'],
          'DUEDAYS'  => $rs2->fields['duedays'],
          'DUEDATE'  => $dp->isodate2date($rs2->fields['invduedate']),
          'POCODE'  => $rs2->fields['pocode'],
          'JODESC'  => substr($rs2->fields['jodesc'],0,48) . ((strlen($rs2->fields['jodesc']) > 48) ? '...' : ''),
          'AMOUNT'  => $this->format_money($base,$rs2->fields['invoice_value']),
          'WAMOUNT'  => $ss,
          'ROWTOT' => $rowtot,
        ));
        $rs2->moveNext();
        if ($rs2->EOF)
        {
          $twamount = '';
          for ($j = 0; $j < $numweek; $j++)
          {
            $twamount .= "<td class=xl527618 x:str=\"".$this->format_money($base,$subcompany_tot[$j])."\"><span
              style='mso-spacerun:yes'>&nbsp;</span>".$this->format_money($base,$subcompany_tot[$j])."<span
                style='mso-spacerun:yes'>&nbsp;</span></td>";
          }
          $rowtot = "
          <tr>
            <td colspan=8>TOTAL {$rs->fields['coname']}</td>
            <td align=right x:str=\"".$this->format_money($base,$rs->fields['total_myamount'])."\"><span
            style='mso-spacerun:yes'>&nbsp;</span>".$this->format_money($base,$rs->fields['total_myamount'])."</td>
            $twamount
          </tr>
            ";
          $tpl->assignDynamic('row','ROWTOT',$rowtot);
        }
        $tpl->parseConcatDynamic('row');
      }
      $rs->moveNext();
    }
    
    $val['tot'] = $this->format_money($base,$total);
    
    $cur = $mycur;
    for ($i=0;$i<$numweek;$i++, $cur+=$aday)
    {
      $totw = $this->format_money($base,$arrtotals[$i]);
      $val['totw'] .= "
          <td class=xl557618 x:str=\"$totw\"><span
          style='mso-spacerun:yes'>&nbsp;</span>$totw<span
          style='mso-spacerun:yes'>&nbsp;</span></td>              
        ";
    }

    foreach($val as $k=>$v)
    {
      $tpl->Assign(strtoupper($k),$v);
    }
    
    $this->tpl = $tpl;

    /*
    $tpl = $base->_get_tpl('accounting_aging_ar.html');
    
    header('content-type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=aging_ar.mht');
    $tpl->echoparsedpage();exit;
    */
  }/*}}}*/

  function sub_delete_ar ($base)/*{{{*/
  {
    $gaaid = $this->get_var('gaaid');
    if ($gaaid == '')
    {
      $this->tpl = $base->getMessagePage($base->getLang('ID tidak ditemukan.'.$base->kcfg['backh']));
      return;
    }

    //cari data invoice
    $sql = "SELECT a.*,b.gajid,b.joid,b.invoice_value,b.dp_reversed,
      b.coaid,b.invoice_value_curr 
      FROM gl_ap_ar a 
      LEFT JOIN gl_ar_ap_jo b ON (a.gaaid=b.gaaid)
      WHERE a.gaaid=$gaaid";
    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('ID tidak ditemukan.'.$base->kcfg['backh']));
      return;
    }

    //check bila sudah ada invoice sesudahnya
    if ($rs->fields['ar_ap_type'] == 1)
    {
      $sql = "SELECT format_inv(ref_id,mydate) AS invcode FROM gl_ap_ar WHERE woid={$rs->fields['woid']} 
        AND gaaid > {$rs->fields['gaaid']} AND mytype=101";
      
      $rs2 = $base->dbquery($sql);
      if (!$rs2->EOF)
      {
        $this->tpl = $base->getMessagePage($base->getLang('Sudah Ada Invoice Yang Dibuat Setelah Invoice Ini ('.$rs2->fields['invcode'].'), <br>Harap Batalkan Invoice Tersebut Terlebih Dahulu.<br>'.$base->kcfg['backh']));
        return;
      }
    }

    $sqli = array();
    while (!$rs->EOF)
    {
      if ($rs->fields['gajid']=='')
      {
        $rs->moveNext();continue;
      }

      //kembalikan nilai DP bila tipe ini adalah progress
      //dan mereset nilai PD sebelumnya
      $sql = "SELECT a.*,b.gcid FROM gl_ar_ap_jo a,gl_ap_ar b 
        WHERE a.gaaid=b.gaaid AND b.mytype=101 AND a.joid={$rs->fields['joid']}
      AND gajid<{$rs->fields['gajid']} ORDER BY gajid";
      $rs2 = $base->dbquery($sql);
      if ($rs2->RecordCount() == 1) 
      {
        //row ini adalah invoice pertama setelah invoice DP
        //update DP
        $sqli[] = "UPDATE gl_ar_ap_jo SET dp_reversed=0 WHERE gajid={$rs2->fields['gajid']}";                
      }

      //update JO
      if ($rs->fields['gcid'] != 0) 
        $v = $rs->fields['invoice_value_curr'];
      else
        $v = $rs->fields['invoice_value'];
      
      $sql = "SELECT joamount_invoiced FROM job_order WHERE joid={$rs->fields['joid']}";
      $joamount_invoiced = $base->dbGetOne($sql);
      if ($joamount_invoiced >= $v)
      {
        $sqli[] = "UPDATE job_order SET joamount_invoiced=joamount_invoiced-{$v} WHERE joid={$rs->fields['joid']}";
      }

      $rs->moveNext();
    }

    //delete gl_trans
    //comment by UQ couse using reverse journal
    //$sqli[] = "DELETE FROM gl_trans WHERE reff_id=$gaaid AND gttid=4";
    $sql = "Select * FROM gl_trans WHERE reff_id=$gaaid AND gttid=4";
    $rsx  = $base->dbQuery($sql);
    loadclass('modules.accounting');
    $app = new accounting($base,'_dummy');
    while (!$rsx->EOF)
    {
      $gltid = $rsx->fields['gltid'];

      //pau: make function yg di acc. aja ...
      unset($sqlarr);
      $sqlarr = $app->sub_make_reverse_journal ($base,$gltid,true,'Cancel A/R ');
      foreach ($sqlarr as $kk=>$vv)
      {
        $sqli[] = $vv;
      }
      /*
      $sql = "SELECT * FROM gl_trans WHERE gltid=$gltid";
      $base->db->SetFetchMode(ADODB_FETCH_ASSOC);
      $rs = $base->dbquery($sql);
      if ($rs->EOF)
      {
        htmldie('ERROR INPUT: No DATA');
      }
      
      $sql = "SELECT * FROM gl_trans WHERE 2=1";
      $rsi = $base->dbquery($sql);
      $rs->fields['create_id'] = $_SESSION['userdata']->pid;
      $rs->fields['modify_id'] = $_SESSION['userdata']->pid;
      $rs->fields['create_time'] = date('Y-m-d H:i:s');
      $rs->fields['modify_time'] = $rs->fields['create_time'];
      $rs->fields['is_revjournal'] = 't';
      $rs->fields['description'] = $rs->fields['description'] . ". Reversed ID# ".$rs->fields['gltid'];
      $rs->fields['gltid'] = null;
      unset($rs->fields['gltid']);
      $sqli[] = $base->db->getInsertSQL($rsi,$rs->fields);

      //detail
      $sql = "SELECT * FROM gl_transdetail WHERE 2=1";
      $rsi = $base->dbquery($sql);
      $sql = "SELECT * FROM gl_transdetail WHERE gltid=$gltid ORDER BY gltdid";
      $rs = $base->dbquery($sql);
      while (!$rs->EOF)
      {
        $rs->fields['create_id'] = $_SESSION['userdata']->pid;
        $rs->fields['modify_id'] = $_SESSION['userdata']->pid;
        $rs->fields['create_time'] = date('Y-m-d H:i:s');
        $rs->fields['modify_time'] = $rs->fields['create_time'];
        $rs->fields['gltid'] = 'CURRVAL(\'gl_trans_gltid_seq\')';
        if ($rs->fields['debet'] > 0)
        {
          $rs->fields['credit'] = $rs->fields['debet'];
          $rs->fields['debet'] = 0;
          $rs->fields['credit_curr'] = $rs->fields['debet_curr'];
          $rs->fields['debet_curr'] = 0;
        }
        else
        {
          $rs->fields['debet'] = $rs->fields['credit'];
          $rs->fields['credit'] = 0;
          $rs->fields['debet_curr'] = $rs->fields['credit_curr'];
          $rs->fields['credit_curr'] = 0;
        }
        $sqli[] = "INSERT INTO gl_transdetail (gltid,create_id,modify_id,debet,credit,coaid,detailnote,debet_curr,credit_curr) 
        VALUES (CURRVAL('gl_trans_gltid_seq'),{$rs->fields['create_id']},{$rs->fields['create_id']},{$rs->fields['debet']},{$rs->fields['credit']},{$rs->fields['coaid']},'{$rs->fields['detailnote']}',{$rs->fields['debet_curr']},{$rs->fields['credit_curr']});";
        $rs->moveNext();
      }
      */
      $rsx->moveNext();
    }
  
    //delete gl_ap_ar
    $sqli[] = "UPDATE gl_ap_ar SET mytype=111 WHERE gaaid=$gaaid";
    //$sqli[] = "DELETE FROM gl_ap_ar WHERE gaaid=$gaaid";
    //print("<pre>");
    //print_r($sqli);
    //print("</pre>");
    //exit;

    $ret = $base->array_trans_execute($sqli);
    if ($ret == '')
    {
      $this->redirect('?mod=finance_ar&cmd=list_ar&__submenu=4&'.MYSID);
    }
    else
    {
      $this->tpl = $base->getMessagePage($base->getLang('ERROR DB: '.$ret.'<br>'.$base->kcfg['backh']));
    }
  }/*}}}*/
  
  function sub_list_retensi($base)/*{{{*/
  {
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=finance_ar&cmd=input_ar&__submenu=4";
    //$tpl->assign('ONE','<div id="Content" style="margin-left: 1px; margin-top: 1px;">');$tpl->parseConcat();
        
    $key = strtolower($this->get_var('key'));
    $sql = "SELECT  pocode,coname,jocode,job,siteid,
      format_money(joamount) as joamount,format_money(invoiced) as invoiced,format_money(sisa) as sisa,
      '<a href=\"{$urladd}&woid='||poid||'&".MYSID." \">
      <img border=\"0\" src=\"images/detail.gif\" title=\"View Detail\"></a>' as link,
      joid
      FROM v_list_ar_retensi
      where true {OWHERE}
      ORDER BY pocode";
    //echo $sql;
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_ar_retensi','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;

    //$base->db->debug=true;
    $ag->do_list($base);
    //$base->db->debug=false;

    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    /*
    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by Manajer&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by VP/PresDir&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();
    */
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_print_ar($base)/*{{{*/
  {
    loadclass("nominal");
    $tpl      = $base->_get_tpl('print_invoice_ar.html');
    $gaaid    = $this->get_var('gaaid');
    $sql      = "select to_char(mydate,'DD Month YYYY')as inv_date,
      format_inv(a.ref_id,mydate) as invcode,
      b.wocode, c.cotaxid , c.coname, c.coaddr,
      d.coname as bank_desc,
      case when a.ar_ap_type = 1 THEN
          'Penagihan DP'
      when a.ar_ap_type = 2 THEN
          'Progress'
      else
          'Retensi'
      end as invoice_type, a.*
      from gl_ap_ar a
      left join work_order b on a.woid=b.woid
      left join company c on c.coid=a.coid
      left join company d on d.coid=a.bank_id      
      where gaaid=$gaaid";
    $rs       = $base->dbQuery($sql);
    

    $nm = new nominal();
    //fix coname
    $coname = $rs->fields['coname'];
    if (ereg(',PT$',rtrim($rs->fields['coname'])))
    {
      $coname = 'PT. '.str_replace(',PT','',rtrim($rs->fields['coname']));
    }
    $addr = $rs->fields['coaddr'];
    $addr = wordwrap($addr, 100,"<br/>");

    $data_ar  = array(
      'ar_ap_type'          => $rs->fields['ar_ap_type'],      

      'print_date'          => $rs->fields['inv_date'],//date('d M Y'),
      'invoice_code'        => $rs->fields['invcode'],
      'po_code'             => $rs->fields['wocode'],
      'conpwp'              => ($base->dbGetOne("select setup_value from global_setup where setup_group='CTI' and setup_name='NPWP'")),
      'coname'              => $coname,
      'coaddres'            => $addr,
      'invoice_description' => $rs->fields['mynote'],
      'sub_total'           => $this->format_money($base,$rs->fields['myamount'] - $rs->fields['ppn_amount']),
      'ppn_amount'          => $this->format_money($base,$rs->fields['ppn_amount']),
      'grand_total'         => $this->format_money($base,$rs->fields['myamount']),      
      'bank_desc'           => $rs->fields['bank_desc'],      
      'money_in_words'      => ucwords($nm->money2string(round($rs->fields['myamount'])))." Rupiah",
      'vice_name'           => $base->dbGetOne("select setup_value from global_setup a 
      where a.setup_group='jabatan' and a.setup_group='jabatan'"),      
      'invoice_type'        => $rs->fields['invoice_type'],      
    );

    $max_numb_line = 40;
    $numb_line = 14;

    $numb_line += floor(strlen($addr)/100);
    $no = 0;
    $tpl->defineDynamicBlock(array('row'));
    if ($data_ar['ar_ap_type']==1)
    {      
      $sql = "select sum(a.invoice_value) as invoice_value, concat_br(a.ar_jo_desc) as ar_jo_desc
        from gl_ar_ap_jo a where a.gaaid={$gaaid}";
      $rs  = $base->dbQuery($sql);

      $tpl->assignDynamic('row', array(
          'no'            => ++$no,
					'ar_jo_desc'    => $rs->fields['ar_jo_desc'],
          'invoice_value' => $this->format_money($base,$rs->fields['invoice_value']),
        ));
      $tpl->parseConcatDynamic('row');
      $numb_line += floor(strlen($rs->fields['ar_jo_desc'])/122);
    }
    else
    {
      $sql = "select * from gl_ar_ap_jo a where a.gaaid={$gaaid}";      
      $rs  = $base->dbQuery($sql);
      while(!$rs->EOF)
      {
        if ($rs->fields['invoice_value']>0)
        {
          $tpl->assignDynamic('row', array(
            'no'            => ++$no,
            'ar_jo_desc'    => $rs->fields['ar_jo_desc'],
            'invoice_value' => $this->format_money($base,$rs->fields['invoice_value']),
          ));
          $tpl->parseConcatDynamic('row');        
        }
        $rs->moveNext();
      }
      $numb_line += floor(strlen($rs->fields['ar_jo_desc'])/122);      
    }
    
    // AKHIR 
    $numb_line += 15;
    
    //print('<pre>');
    //print_r("$numb_line = $max_numb_line");
    //print('</pre>');
    

    // Biar nge pass
    $tpl->defineDynamicBlock('fullpage');
    for($i=$numb_line;$i<=$max_numb_line;$i++)
    {
      $tpl->assignDynamic('fullpage', 
        array('kosong'=>""));      
      $tpl->parseConcatDynamic('fullpage');              
    }


    $tpl->assign($data_ar);
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_print_faktur_ar($base)/*{{{*/
  {
    loadclass("nominal");
    $tpl      = $base->_get_tpl('print_faktur_ar.html');
    $gaaid    = $this->get_var('gaaid');
    $sql      = "select to_char(mydate,'DD Month YYYY')as inv_date,
      format_inv(a.ref_id,mydate) as invcode,
      format_fpajak(a.ref_id,mydate) as npajak,
      b.wocode, c.cotaxid , c.coname, c.coaddr,
      d.coname as bank_desc,
      case when a.ar_ap_type = 1 THEN
          'Penagihan DP'
      when a.ar_ap_type = 2 THEN
          'Progress'
      else
          'Retensi'
      end as invoice_type, a.*
      from gl_ap_ar a
      left join work_order b on a.woid=b.woid
      left join company c on c.coid=a.coid
      left join company d on d.coid=a.bank_id      
      where gaaid=$gaaid";
    $rs       = $base->dbQuery($sql);

    $max_numb_line = 48;
    // awal 
    $numb_line = 19;

    $nm = new nominal();
    $data_ar  = array(
      'ar_ap_type'          => $rs->fields['ar_ap_type'],      

      'print_date'          => $rs->fields['inv_date'],//date('d M Y'),
      'invoice_code'        => $rs->fields['invcode'],
      'NPAJAK'        => $rs->fields['npajak'],
      'po_code'             => $rs->fields['wocode'],
      'conpwp'              => $rs->fields['cotaxid'],
      'coname'              => $rs->fields['coname'],
      'coaddres'            => $rs->fields['coaddr'],
      'invoice_description' => $rs->fields['mynote'],
      'harga_dasar'         => $this->format_money($base,$rs->fields['myamount'] - $rs->fields['ppn_amount']),
      'harga_jual'          => $this->format_money($base,$rs->fields['myamount'] - $rs->fields['ppn_amount']),

      'ppn_amount'          => $this->format_money($base,$rs->fields['ppn_amount']),
      //'harga_dasar'         => $this->format_money($base,$rs->fields['myamount']),      
      'bank_desc'           => $rs->fields['bank_desc'],      
      'money_in_words'      => $nm->money2string($rs->fields['myamount']),      
      'vice_name'           => $base->dbGetOne("select setup_value from global_setup a 
      where a.setup_group='jabatan' and a.setup_group='jabatan'"),      
      'invoice_type'        => $rs->fields['invoice_type'],
      'uang_muka'           => '',
    );

    $numb_line += floor(strlen($rs->fields['coaddr'])/122);

    // ISI
    $no = 0;
    $tpl->defineDynamicBlock(array('row'));
    if ($data_ar['ar_ap_type']==1)
    {      
      $sql = "select sum(a.invoice_value) as invoice_value, concat_br(a.ar_jo_desc) as ar_jo_desc
        from gl_ar_ap_jo a where a.gaaid={$gaaid}";
      $rs  = $base->dbQuery($sql);
      $tpl->assignDynamic('row', array(
          'no'            => ++$no,
					'ar_jo_desc'    => $rs->fields['ar_jo_desc'],
          'invoice_value' => $this->format_money($base,$rs->fields['invoice_value']),
        ));
      $tpl->parseConcatDynamic('row');
      //++$numb_line;      
      // buat overflow 
      $numb_line += floor(strlen($rs->fields['ar_jo_desc'])/122);
    }
    else
    {
      $sql = "select * from gl_ar_ap_jo a where a.gaaid={$gaaid}";      
      $rs  = $base->dbQuery($sql);
      while(!$rs->EOF)
      {
        if ($rs->fields['invoice_value']>0)
        {
          $tpl->assignDynamic('row', array(
            'no'            => ++$no,
            'ar_jo_desc'    => $rs->fields['ar_jo_desc'],
            'invoice_value' => $this->format_money($base,$rs->fields['invoice_value']),
          ));
          $tpl->parseConcatDynamic('row');        
        }
        $rs->moveNext();
        //++$numb_line;        
        // buat overflow 
        $numb_line += floor(strlen($rs->fields['ar_jo_desc'])/122);
      }
    }
    
    //print('<pre>');
    //print_r($numb_line);
    //print('</pre>');


    // AKHIR 
    $numb_line += 19;

    // Biar nge pass
    $tpl->defineDynamicBlock('fullpage');
    for($i=$numb_line;$i<=$max_numb_line;$i++)
    {
      $tpl->assignDynamic('fullpage', 
        array('kosong'=>""));      
      $tpl->parseConcatDynamic('fullpage');              
    }

    $tpl->assign($data_ar);
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_list_mon_invoice($base)/*{{{*/
  {       
    $ssupl  = $this->get_var('ssupl');
    $xls = $this->get_var('xls','')==""? false: true;
 
    if ($xls)
    {
      $tpl = $base->_get_tpl('print_mon_invoice_ar_xls.html');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=monitoring_invoice_ar.xls');

    }
    else
      $tpl = $base->_get_tpl('print_mon_invoice_ar.html');

    
    //$sopt   = $this->get_var('sopt',0);

    //$sql  = "SELECT 'Semua', 0 UNION SELECT 'Pembayaran', 1";
    //$rs   = $base->dbQuery($sql);

    $tpl->assign(array(
      'SSUPL'   => $ssupl,
      //'SOPT'    => $rs->getMenu2('sopt', $sopt, false, false),
      'SESNAME' => session_name(),
      'SESID'   => session_id(),
      'PESAN'   => $ssupl=='' ? 'Silahkan cari Kode/Nama Supplier' : ''
    ));
    
    $addsql.= $ssupl=='' ? "" : " AND (LOWER(a.cocode) LIKE LOWER('%%{$ssupl}%%') OR LOWER(a.coname) LIKE LOWER('%%{$ssupl}%%'))";
    //$addsql.= $sopt==0 ? "" : " AND cbi.cbiid IS NOT NULL";

    $sql = "SELECT a.coname,a.cocode,a.wocode,
      format_inv(a.ref_id,a.mydate) as invcode,DATE(a.mydate) as mydate,
      b.gltid,DATE(a.duedate) as duedate,a.myamount,
      (CASE WHEN a.ar_ap_type=1 THEN 'Down Payment' WHEN a.ar_ap_type=2 THEN 'Progress' ELSE 'Retensi' END) AS tipe,      
      format_glcode(b.trans_date,j.prefix_code,b.form_id,b.gltid) AS gltid_ar,
      format_glcode(glbyr.trans_date,k.prefix_code,glbyr.form_id,glbyr.gltid) AS gltid_byr_ar,
      coalesce(bank.incode,'-')||'/'||COALESCE(cbi.form_id||'','') ||'/'||to_char(cbi.cbidate,'MM/YY') AS paycode,
      glbyr.gltid AS gltid_byr, TO_CHAR(cbi.cbidate, 'DD-Mon-YYYY') AS cbidate, cbid.credit,
      a.coid,a.woid,a.gaaid,cbi.cbiid
      FROM v_list_ar a
      left join gl_trans b on b.reff_id=a.gaaid and b.gttid=4
      LEFT join gl_transtype j ON (b.gttid=j.gttid)
      LEFT JOIN (
        cashbank_inout cbi
        JOIN cashbank_inoutdetail cbid ON cbi.cbitype=1 AND cbi.cbiid=cbid.cbiid
        LEFT JOIN company bank ON cbi.bank_id=bank.coid
        LEFT JOIN gl_trans glbyr ON glbyr.gttid=8 AND glbyr.reff_id=cbi.cbiid
        LEFT join gl_transtype k ON (glbyr.gttid=k.gttid)
      ) ON cbid.ref_id=a.gaaid      
      WHERE true {$addsql} order by a.coid,a.woid,a.gaaid";
    
    $sql = "SELECT a.coname,a.cocode,a.wocode,
      format_inv(a.ref_id,a.mydate) as invcode,DATE(a.mydate) as mydate,
      b.gltid,DATE(a.duedate) as duedate,a.myamount,
      (CASE WHEN a.ar_ap_type=1 THEN 'Down Payment' WHEN a.ar_ap_type=2 THEN 'Progress' ELSE 'Retensi' END) AS tipe,
      format_glcode(b.trans_date,j.prefix_code,b.form_id,b.gltid) AS gltid_ar,
      xx.gltid_byr_ar,
      xx.paycode,
      xx.gltid_byr, xx.cbidate, xx.credit,
      a.coid,a.woid,a.gaaid,xx.cbiid
      FROM v_list_ar a
      left join gl_trans b on b.reff_id=a.gaaid and b.gttid=4
      LEFT join gl_transtype j ON (b.gttid=j.gttid)
      LEFT JOIN (
        (select
        format_glcode(glbyr.trans_date,k.prefix_code,glbyr.form_id,glbyr.gltid) AS gltid_byr_ar,
        coalesce(bank.incode,'-')||'/'||COALESCE(cbi.form_id||'','') ||'/'||to_char(cbi.cbidate,'MM/YY') AS paycode,
        glbyr.gltid AS gltid_byr, TO_CHAR(cbi.cbidate, 'DD-Mon-YYYY') AS cbidate, cbid.credit,
        cbid.ref_id,cbi.cbiid
        from cashbank_inout cbi
        JOIN cashbank_inoutdetail cbid ON cbi.cbitype=1 AND cbi.cbiid=cbid.cbiid
        LEFT JOIN company bank ON cbi.bank_id=bank.coid
        LEFT JOIN gl_trans glbyr ON glbyr.gttid=8 AND glbyr.reff_id=cbi.cbiid
        LEFT join gl_transtype k ON (glbyr.gttid=k.gttid))
        union
        (
        select format_glcode(glbyr.trans_date,k.prefix_code,glbyr.form_id,glbyr.gltid) AS gltid_byr_ar,
        'CN# :'||format_cn_ar(glbyr.reff_id,glbyr.trans_date) AS paycode,
        glbyr.gltid AS gltid_byr, TO_CHAR(glbyr.trans_date, 'DD-Mon-YYYY') AS cbidate, j.jml,
        glbyr.reff_id as ref_id,0 as cbiid
        from gl_trans glbyr
        LEFT join gl_transtype k ON (glbyr.gttid=k.gttid)
        LEFT join
        (select sum(j.credit) as jml,j.reff_id,j.gltid
             from gl_transdetail j
             group by j.reff_id,j.gltid ) j on j.gltid=glbyr.gltid
        where glbyr.gttid=27
        )
      ) xx ON xx.ref_id=a.gaaid
      WHERE true {$addsql} order by a.coid,a.woid,a.gaaid
      ";

    $rs  = $base->dbQuery($sql);
    $tpl->defineDynamicBlock(array('row'));
    if ($rs->EOF) $tpl->assign('row', '');
    // prepare data in array
    $data= array();
    while(!$rs->EOF)
    {
      $coid = $rs->fields['coid'];
      
      $data[$coid]['cocode'] = $rs->fields['cocode'];
      $data[$coid]['coname'] = $rs->fields['coname'];
      
      $woid = $rs->fields['woid'];
      if ($woid !='')
      {
        $data[$coid]['datawo'][$woid]['wocode'] = $rs->fields['wocode'];
        $gaaid = $rs->fields['gaaid'];
        if ($gaaid != '')
        {
          $data[$coid]['datawo'][$woid]['datainv'][$gaaid]['INVAR']  = $rs->fields['invcode'];
          $data[$coid]['datawo'][$woid]['datainv'][$gaaid]['GLAR']   = $rs->fields['gltid_ar']; 
          $data[$coid]['datawo'][$woid]['datainv'][$gaaid]['TIPE']   = $rs->fields['tipe']; 
          $data[$coid]['datawo'][$woid]['datainv'][$gaaid]['TGLINV'] = $rs->fields['mydate'];
          $data[$coid]['datawo'][$woid]['datainv'][$gaaid]['JMLINV'] = $rs->fields['myamount'];

          $cbiid = $rs->fields['cbiid'];
          if ($cbiid != '')
          {
            $data[$coid]['datawo'][$woid]['datainv'][$gaaid]['databayar'][$cbiid]['NOBYR']   = $rs->fields['paycode'];
            $data[$coid]['datawo'][$woid]['datainv'][$gaaid]['databayar'][$cbiid]['GLBYR']   = $rs->fields['gltid_byr_ar'];
            $data[$coid]['datawo'][$woid]['datainv'][$gaaid]['databayar'][$cbiid]['TGLBYR']  = $rs->fields['cbidate'];
            $data[$coid]['datawo'][$woid]['datainv'][$gaaid]['databayar'][$cbiid]['JMLBYR']  = $rs->fields['credit'];
          }
        }
      }
      $rs->moveNext();
    }
/*
    print('<pre>');
    print_r($data);
    print('</pre>');
 */  
    
    $tplvar = array(
      'SUPL'    => '',
      'wocode'  => '',
//      'INVSUPL' => '',
      'INVAR'   => '',
      'GLAR'    => '',
      'TIPE'    => '',
      'TGLINV'  => '',
      'JMLINV'  => '',
      'NOBYR'   => '',
      'GLBYR'   => '',
      'TGLBYR'  => '',
      'JMLBYR'  => '',
      'SISA'    => '',
    );
    // assign data to template
    foreach ($data as $coid => $dataco)
    {
      $row  = $tplvar;
      $row['SUPL']  = $dataco['cocode'].' - '.$dataco['coname'];
      $tpl->assignDynamic('row', $row); $tpl->parseConcatDynamic('row');
      
      
      if (is_array($dataco['datawo'])) foreach ($dataco['datawo'] as $woid => $datawo)
      {
        $row  = $tplvar;        
        $row['wocode']  = $datawo['wocode'];
        $tpl->assignDynamic('row', $row); $tpl->parseConcatDynamic('row');        

        $row  = $tplvar;
        if (is_array($datawo['datainv'])) foreach ($datawo['datainv'] as $gaaid => $datainv)
        {
          $row  = $tplvar;
          //$row['INVSUPL'] = $data_inv['invsupl'];
          $row['INVAR']   = $datainv['INVAR'];
          $row['GLAR']    = $datainv['GLAR'];
          $row['TIPE']    = $datainv['TIPE'];
          $row['TGLINV']  = $datainv['TGLINV'];
          $row['JMLINV']  = $datainv['JMLINV'];
          $tpl->assignDynamic('row', $row); $tpl->parseConcatDynamic('row');

          $sisa = $datainv['JMLINV'];
          if (is_array($datainv['databayar'])) foreach ($datainv['databayar'] as $cbiid => $databayar)
          {
            $sisa -= $databayar['JMLBYR'];
            $row  = $tplvar;
            $row['NOBYR'] = $databayar['NOBYR'];
            $row['GLBYR'] = $databayar['GLBYR'];
            $row['TGLBYR']= $databayar['TGLBYR'];
            $row['JMLBYR']= $databayar['JMLBYR'];
            $row['SISA']  = $sisa;
            $tpl->assignDynamic('row', $row); $tpl->parseConcatDynamic('row');
          }
        }
      }
    }

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_list_cn($base)/*{{{*/
  {
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');

    $urladd = '<a onclick="NewWindow(this.href,\'print_cn_ar\',900,600,\'yes\');return false;" href="print.php?mod=finance_ar_prn&cmd=print_cn_ar&__submenu=4&gltid=">
        <img border="0" );="" title="Detail CN" src="images/print.gif"/> Invoice :{}</a>';

    $key = strtolower($this->get_var('key'));
    $sql = "select format_cn_ar(a.reff_id,a.trans_date) as cn_code,
      date(a.trans_date) as cn_date,
      format_inv(a.reff_id,b.mydate) as ar_code, format_money(b.myamount) as ar_amount,
      c.coname,format_money(sum (d.debet)) as cn_value,
      '<a onclick=\"NewWindow(this.href,\'print_cn_ar\',900,600,\'yes\');return false;\" href=\"print.php?mod=finance_ar_prn&cmd=print_cn_ar&__submenu=4&gltid='||a.gltid||'&".MYSID."\"><img border=\"0\" );=\"\" title=\"Detail CN\" src=\"images/print.gif\"/> CN# :'||format_cn_ar(a.reff_id,a.trans_date)||' </a>'      
      from gl_trans a
      left join gl_ap_ar b on a.reff_id=b.gaaid
      left join company c on c.coid=b.coid
      left join gl_transdetail d on d.gltid=a.gltid
      where a.gttid=27 {OWHERE}
      group by cn_code,cn_date,ar_code,coname,ar_amount,a.gltid
      ";
    //echo $sql;
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_ar','list');
    //hack: replace sql from us
    $ag->modval['list']['sql']   = $sql;
    $ag->modval['list']['title'] = 'List Credit Note A/R';
    $ag->modval['list']['gridHeader']    = 'f[]=CN#&f[]=CN DATE&f[]=Invoice#&f[]=jumlah inv. (Local)&f[]=client&f[]=CN Amount.
      &f[]=';
    $ag->modval['list']['search_fields'] = 'f[format_cn_ar(a.reff_id,a.trans_date)]=CN#
      &f[]=Invoice#&f[]=client';
    $ag->modval['list']['orderby'] = "f[cn_code]=y&f[cn_date]=y&f[ar_code]=y&f[coname]=y";


    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
    /*
    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by Manajer&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by VP/PresDir&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();
     */

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_print_cn_ar($base)/*{{{*/
  {
    loadclass("nominal");
    $tpl      = $base->_get_tpl('print_cn_ar.html');
    $gltid    = $this->get_var('gltid');

    //MY_PPN_KELUAR
    //

    $coaid_ppnOut = $base->dbGetOne("select coaid from gl_coa where default_account='MY_PPN_KELUAR'");
    $sql      = "select xx.*,to_char(mydate,'DD Month YYYY')as inv_date,
      format_inv(a.ref_id,mydate) as invcode,
      b.wocode, c.cotaxid , c.coname, c.coaddr,
      d.coname as bank_desc,
      case when a.ar_ap_type = 1 THEN
          'Penagihan DP'
      when a.ar_ap_type = 2 THEN
          'Progress'
      else
          'Retensi'
      end as invoice_type,ar_ap_type
      from (
           select aa.gltid,aa.reff_id as gaaid,format_cn_ar(aa.reff_id,aa.trans_date) as cn_code,
           date(aa.trans_date) as cn_date,
           sum(case when (dd.coaid={$coaid_ppnOut}) then dd.debet else 0 end)::double precision as ppn_amount,
           sum(case when (dd.credit<>0) then dd.credit else 0 end )::double precision as myamount
           from gl_trans aa
           left join gl_transdetail dd on dd.gltid=aa.gltid
           where aa.gttid=27 
           group by aa.gltid,aa.reff_id,cn_code,cn_date
           ) xx
      left join gl_ap_ar a on xx.gaaid=a.gaaid
      left join work_order b on a.woid=b.woid
      left join company c on c.coid=a.coid
      left join company d on d.coid=a.bank_id
      where gltid=$gltid";
    
    $rs       = $base->dbQuery($sql);
    $gaaid    = $rs->fields['gaaid'];

    $nm = new nominal();
    $data_ar  = array(
      'ar_ap_type'          => $rs->fields['ar_ap_type'],      

      'print_date'          => date('d M Y'),
      'invoice_code'        => $rs->fields['invcode'],
      'po_code'             => $rs->fields['wocode'],
      'conpwp'              => $rs->fields['cotaxid'],
      'coname'              => $rs->fields['coname'],
      'coaddres'            => $rs->fields['coaddr'],
      'invoice_description' => $rs->fields['mynote'],
      'sub_total'           => $this->format_money($base,$rs->fields['myamount'] - $rs->fields['ppn_amount']),
      'ppn_amount'          => $this->format_money($base,$rs->fields['ppn_amount']),
      'grand_total'         => $this->format_money($base,$rs->fields['myamount']),      
      'bank_desc'           => $rs->fields['bank_desc'],      
      'money_in_words'      => $nm->money2string($rs->fields['myamount']),      
      'vice_name'           => $base->dbGetOne("select setup_value from global_setup a 
      where a.setup_group='jabatan' and a.setup_group='jabatan'"),      
      'invoice_type'        => $rs->fields['invoice_type'],      
    );
    //print('<pre>');
    //print_r($rs->fields);
    //print('</pre>');


    $no = 0;
    $tpl->defineDynamicBlock(array('row'));
    if ($data_ar['ar_ap_type']==1)
    {      
      /*$sql = "select sum(a.invoice_value) as invoice_value, concat_br(a.ar_jo_desc) as ar_jo_desc
        from gl_ar_ap_jo a where a.gaaid={$gaaid}";
       */

      //$base->db->debug = true;
      $sql = "select sum(d.debet) as invoice_value, concat_br(e.ar_jo_desc) as ar_jo_desc
        from gl_trans a
        left join gl_transdetail d on d.gltid=a.gltid
        left join gl_ar_ap_jo e on e.gaaid = a.reff_id and e.joid=d.joid
        where a.gttid=27 and d.credit=0 and d.joid is not null and a.gltid={$gltid}";

      $rs  = $base->dbQuery($sql);
      $tpl->assignDynamic('row', array(
          'no'            => ++$no,
					'ar_jo_desc'    => $rs->fields['ar_jo_desc'],
          'invoice_value' => $this->format_money($base,$rs->fields['invoice_value']),
        ));
      $tpl->parseConcatDynamic('row');        
    }
    else
    {
      //$sql = "select * from gl_ar_ap_jo a where a.gaaid={$gaaid}";      
      $sql = "select d.debet as invoice_value, e.ar_jo_desc
        from gl_trans a
        left join gl_transdetail d on d.gltid=a.gltid
        left join gl_ar_ap_jo e on e.gaaid = a.reff_id and e.joid=d.joid
        where a.gttid=27 and d.credit=0 and d.joid is not null and a.reff_id={$gaaid}
        ";
      $rs  = $base->dbQuery($sql);
      while(!$rs->EOF)
      {
        if ($rs->fields['invoice_value']>0)
        {
          $tpl->assignDynamic('row', array(
            'no'            => ++$no,
            'ar_jo_desc'    => $rs->fields['ar_jo_desc'],
            'invoice_value' => $this->format_money($base,$rs->fields['invoice_value']),
          ));
          $tpl->parseConcatDynamic('row');        
        }
        $rs->moveNext();
      }
    }

    $tpl->assign($data_ar);
    $this->tpl = $tpl;
  }/*}}}*/

  //Migrasi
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
      $sql = "select * from gl_trans where description='Migrasi A/R Agustus 2007'";
      $rs = $base->dbQuery($sql);
      if ($rs->EOF)
      {
        $gltid = $base->dbGetOne("select nextval('gl_trans_gltid_seq') ");
        $sql = "Insert into gl_trans (gltid,gttid,description,modify_id,create_id,trans_date) 
        values ({$gltid},4,'Migrasi A/R Agustus 2007',1,1,'2007-08-31')";
        $ok  = $base->dbQuery($sql);
      }
      else
      {
        $gltid = $rs->fields['gltid'];
      }
      
      $jml_debet  = 0;
      $jml_kredit = 0;
      $sql = "SELECT coaid FROM gl_coa WHERE is_valid='t' AND is_del='f' AND allow_post='t' AND default_account='C_RECEIVABLE_ACCT' LIMIT 1";
      $coaid_ar = $base->dbGetOne($sql);
      /*
       * Block cos not all JO where uploaded */

      $rs = $base->dbQuery("Select * from job_order where jocode = '0000000000000000' and jotype=1");
      if (!$rs->EOF)
      {
        $joid_misc = $rs->fields['joid'];
        $poid_misc = $rs->fields['poid'];        
      }
      else
      {
        $msg = "JO Misclenous Tidak ada";
        $ok  = false;
        $joid_misc = "NULL";
        $poid_misc = "NULL";
      }
      
      $base->db->debug = true;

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

          if ($test[0][1]=='gl_ap_ar')
          {
            // Cek JO
            //$base->db->debug=true;
            echo "Select * from job_order 
              where upper(jodesc) like upper('%{$data[$test[0][1]]['wocode']}%')<br>";

            $rs = $base->dbQuery("Select * from job_order 
              where upper(jodesc) like upper('%{$data[$test[0][1]]['wocode']}%') 
              and jotype=1");
            //$base->db->debug=false;
            if (!$rs->EOF)
            {
              $data[$test[0][1]]['joid'] = $rs->fields['joid'];              
              $data[$test[0][1]]['woid'] = $rs->fields['poid'];              
            }
            else
            {
            die("NOT FOUND {$data[$test[0][1]]['wocode']}");
              $data[$test[0][1]]['joid'] = $joid_misc;              
              $data[$test[0][1]]['woid'] = $poid_misc;                
            }            
            
            // ## Client (coid)/*{{{*/
            if (($data[$test[0][1]]['cocode']!="") || ($data[$test[0][1]]['coname']!=""))
            {
              //$cond  = ($data['cocode']!="")?" and upper(cocode)=upper('{$data['cocode']}')":"";
              //$cond .= ($data['coname']!="")?" or upper(coname)=upper('{$data['coname']}')":"";
              $cocode = $data[$test[0][1]]['cocode'];
              $coname = $data[$test[0][1]]['coname'];

              $cond  = " and upper(cocode)=upper('{$cocode}')";
              //$cond .= " or upper(coname)=upper('{$coname}'))";

              $coid  = $base->dbGetOne("select coid from company where true $cond");
              if ($coid=="")
              {
                //$msg = "Data Client Tidak ada :".$data['cocode']."-".$data['coname'];
                //$ok  = false;
                $data[$test[0][1]]['coid']="NULL";
              }
              else
              {
                $data[$test[0][1]]['coid'] = $coid;              
              }
            }/*}}}*/

            // Insialisai
            $data[$test[0][1]]['invoice_value']=0 ;
            if (($ok)&&(($data[$test[0][1]]['joid']!="NULL")||($data[$test[0][1]]['woid']!="NULL"))&&($data[$test[0][1]]['myamount']!=0))
            {
              //INSERT INTO gl_ap_ar (gaaid, mydate, duedate, coid, woid, coaid, ref_id, mytype, myamount, mynote, gcid, create_id, modify_id,ar_ap_type,ppn_amount,mystatus) VALUES (1, '2006-02-21', '2006-03-24', 12, 1, 2864, 1, 101, 37633497, 'PU/06/02/0016 00125SS206 Progress 100%, SSA-400,', 0, 1, 1,2,3421227,4);
  
              
              $mynote  = $data[$test[0][1]]['pu_no'];                
              $mynote .= " ".$data[$test[0][1]]['wocode'];                
              $mynote .= " ".$data[$test[0][1]]['desc'];                

              $rs = $base->dbQuery("select * from gl_ap_ar where mynote='{$mynote}'");
              //if ($rs->EOF)
              {
                //print('<pre>');
                //print_r($data);
                //print('</pre>');
                //die();
                // Insert gl_ap_ar/*{{{*/
                //$rec_gaa = array ();
                $temp = $data[$test[0][1]]['myamount'];
                $data[$test[0][1]]['gaaid']         = $base->dbGetOne("select nextval('gl_ap_ar_gaaid_seq') ");
                $data[$test[0][1]]['myamount_curr'] = $data[$test[0][1]]['myamount'];
                $data[$test[0][1]]['ref_id']        = $data[$test[0][1]]['gaaid'];
                $data[$test[0][1]]['mytype']    = 101;
                $data[$test[0][1]]['gcid']      = 0;
                $data[$test[0][1]]['coaid']     = $coaid_ar;
                $data[$test[0][1]]['ar_ap_type']= $data[$test[0][1]]['myamount']['ar_ap_type'];//(stristr($mynote, 'dp')=== false)?1:2;                
                $data[$test[0][1]]['ppn_amount']= (1/11)*$data[$test[0][1]]['myamount'];
                $data[$test[0][1]]['mystatus']  = 4;
                $data[$test[0][1]]['mynote']    = $mynote;
              
                //$rec_gaa['myamount_curr'] = $data[$test[0][1]]['myamount_curr'] * -1;
                /*
                $rec_gaa['gaaid']     = $base->dbGetOne("select nextval('gl_ap_ar_gaaid_seq') ");
                $rec_gaa['mydate']    = $dp->iddate2isodate($data[$test[0][1]]['mydate']);
                $rec_gaa['duedate']   = $dp->iddate2isodate($data[$test[0][1]]['duedate']);
                $rec_gaa['coid']      = $data[$test[0][1]]['coid'];
                $rec_gaa['woid']      = $data[$test[0][1]]['woid'];;
                $rec_gaa['coaid']     = $coaid_ar;
                $rec_gaa['ref_id']    = $rec_gaa['gaaid'];                
                $rec_gaa['mytype']    = 101;                
                $rec_gaa['myamount']  = $data[$test[0][1]]['myamount'];
                $rec_gaa['mynote']    = $mynote;                
                $rec_gaa['gcid']      = $data[$test[0][1]]['create_id'];                
                $rec_gaa['create_id'] = $by;                
                $rec_gaa['modify_id'] = $temp;                
                $rec_gaa['ar_ap_type']= $temp;                
                $rec_gaa['ppn_amount']= $temp;                
                $rec_gaa['mystatus']  = $temp;*/                
                
                //$sql = "select * from {$test[0][1]} where 1=2";
                //$rs  = $base->dbQuery($sql);
                $sql = $base->db->getInsertSql($rs,$data[$test[0][1]]);
                $ok  = $base->dbQuery($sql);                
                /*}}}*/
                
                // Insert gl_ar_ap_jo/*{{{*/
//INSERT INTO gl_ar_ap_jo (create_id,modify_id,gaaid,joid,invoice_value_curr,invoice_value,coaid,ar_jo_desc) VALUES (1,1,1,6000,0,34212270,2864,'PU/06/02/0016 Progress 100%, SSA-400,');UPDATE job_order SET joamount_invoiced=COALESCE(joamount_invoiced,0)+34212270 WHERE joid=6000;

                $temp = $data[$test[0][1]]['myamount'];
  
                $ardesc  = $data[$test[0][1]]['pu_no'];                
                $ardesc .= " ".$data[$test[0][1]]['desc'];                

                $data[$test[0][1]]['invoice_value_curr'] = 0;
                $data[$test[0][1]]['invoice_value']      = (10/11)*$data[$test[0][1]]['myamount'];
                $data[$test[0][1]]['ar_jo_desc']         = $ardesc;

                
                $sql = "select * from gl_ar_ap_jo where 1=2";
                $rs  = $base->dbQuery($sql);
                $sql = $base->db->getInsertSql($rs,$data[$test[0][1]]);
                $ok  = $base->dbQuery($sql);
                //echo "$sql<br>";
                //$data[$test[0][1]]['myamount_curr'] = $temp;
                //$data[$test[0][1]]['myamount']      = $temp;
                /*}}}*/
              }
              //else
              //{
                //die("HERE: select * from gl_ap_ar where mynote='{$mynote}'");
              //}
            }
            else
            {
              die ("NOT FOUND {$data[$test[0][1]]['myamount']}= {$data[$test[0][1]]['wocode']}");
            }

            

  
            if (($ok)&&($data[$test[0][1]]['joid']!="NULL")&&($data[$test[0][1]]['myamount']!=0))
            {
              $temp= $data[$test[0][1]]['myamount'];
              $sql = "UPDATE job_order SET joamount_invoiced=COALESCE(joamount_invoiced,0)+{$temp} WHERE joid=".$data[$test[0][1]]['joid'];
              $ok  = $base->dbQuery($sql);              

              // Insert gl_trans_detail
              $gl_det = array(
                'gltid'      => $gltid,
                'coaid'      => $coaid_ar,//$data[$test[0][1]]['coaid'],              
                //'joid'       => $data[$test[0][1]]['joid'], 
                'reff_id'    => $data[$test[0][1]]['gaaid'],                                 
                'debet'      => ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']),              
                'credit'     => ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0),              
                'create_id'  => $data[$test[0][1]]['create_id'],              
                'modify_id'  => $data[$test[0][1]]['modify_id'],              
                'detailnote' => 'Migrasi A/R WO : '.$data[$test[0][1]]['wocode'].", PU NO :".$data[$test[0][1]]['pu_no'],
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
      }      
      fclose($fp);                        
      // Insert gl_trans_detail Migrasi P/L
      if ($ok) 
      {
        $gl_det = array(
          'gltid'      => $gltid,
          'coaid'      => $base->dbGetOne("select setup_link from global_setup 
          where setup_group='accounting_coa_mapping' and setup_value='Migrasi Asset'"),              
          'debet'      => $jml_kredit,              
          'credit'     => $jml_debet,              
          'create_id'  => $_SESSION['userdata']->pid,              
          'modify_id'  => $_SESSION['userdata']->pid,              
          'detailnote' => 'Migrasi Data A/R',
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
      die("OK?");
      $this->tpl = $base->getMessagePage('Update OK. Please wait ...
        <script language="javascript">location.replace(\'?mod=migrasi&cmd=migrasi_add&__submenu=3&'.MYSID.'\');</script>\')');
    }
  }/*}}}*/

  function sub_do_migrate_dp($base)/*{{{*/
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
      $sql = "select * from gl_trans where description='Migrasi DP April 2007'";
      $rs = $base->dbQuery($sql);
      if ($rs->EOF)
      {
        $gltid = $base->dbGetOne("select nextval('gl_trans_gltid_seq') ");
        $sql = "Insert into gl_trans (gltid,gttid,description,modify_id,create_id,trans_date) 
        values ({$gltid},4,'Migrasi DP April 2007',1,1,'2007-04-30')";
        $ok  = $base->dbQuery($sql);
      }
      else
      {
        $gltid = $rs->fields['gltid'];
      }
      
      $jml_debet  = 0;
      $jml_kredit = 0;
      $sql = "SELECT coaid FROM gl_coa WHERE is_valid='t' AND is_del='f' AND allow_post='t' AND default_account='MY_DP' LIMIT 1";
      $coaid_ar = $base->dbGetOne($sql);
      /*
       * Block cos not all JO where uploaded */

      $rs = $base->dbQuery("Select * from job_order where jocode = 'XXXXXXX07' and jotype=1");
      if (!$rs->EOF)
      {
        $joid_misc = $rs->fields['joid'];
        $poid_misc = $rs->fields['poid'];        
      }
      else
      {
        $msg = "JO Misclenous Tidak ada";
        $ok  = false;
        $joid_misc = "NULL";
        $poid_misc = "NULL";
      }
            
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

          if ($test[0][1]=='gl_ap_ar')
          {
            // Cek JO
            //$base->db->debug=true;
            $rs = $base->dbQuery("Select * from job_order 
              where upper(jodesc) like upper('%{$data[$test[0][1]]['wocode']}%') 
              and jotype=1");
            //$base->db->debug=false;
            if (!$rs->EOF)
            {
              $data[$test[0][1]]['joid'] = $rs->fields['joid'];              
              $data[$test[0][1]]['woid'] = $rs->fields['poid'];              
            }
            else
            {
              $data[$test[0][1]]['joid'] = $joid_misc;              
              $data[$test[0][1]]['woid'] = $poid_misc;                
            }            
            
            // ## Client (coid)/*{{{*/
            if (($data[$test[0][1]]['cocode']!="") || ($data[$test[0][1]]['coname']!=""))
            {
              //$cond  = ($data['cocode']!="")?" and upper(cocode)=upper('{$data['cocode']}')":"";
              //$cond .= ($data['coname']!="")?" or upper(coname)=upper('{$data['coname']}')":"";
              $cocode = $data[$test[0][1]]['cocode'];
              $coname = $data[$test[0][1]]['coname'];

              $cond  = " and upper(cocode)=upper('{$cocode}')";
              //$cond .= " or upper(coname)=upper('{$coname}'))";

              $coid  = $base->dbGetOne("select coid from company where true $cond");
              if ($coid=="")
              {
                //$msg = "Data Client Tidak ada :".$data['cocode']."-".$data['coname'];
                //$ok  = false;
                $data[$test[0][1]]['coid']="NULL";
              }
              else
              {
                $data[$test[0][1]]['coid'] = $coid;              
              }
            }/*}}}*/

            
            // Insialisai
            $data[$test[0][1]]['invoice_value']=0 ;
            if (($ok)&&(($data[$test[0][1]]['joid']!="NULL")||($data[$test[0][1]]['woid']!="NULL"))&&($data[$test[0][1]]['myamount']!=0))
            {
/*              
              //INSERT INTO gl_ap_ar (gaaid, mydate, duedate, coid, woid, coaid, ref_id, mytype, myamount, mynote, gcid, create_id, modify_id,ar_ap_type,ppn_amount,mystatus) VALUES (1, '2006-02-21', '2006-03-24', 12, 1, 2864, 1, 101, 37633497, 'PU/06/02/0016 00125SS206 Progress 100%, SSA-400,', 0, 1, 1,2,3421227,4);
  
              
              $mynote  = $data[$test[0][1]]['pu_no'];                
              $mynote .= " ".$data[$test[0][1]]['wocode'];                
              $mynote .= " ".$data[$test[0][1]]['desc'];                

              $rs = $base->dbQuery("select * from gl_ap_ar where mynote='{$mynote}'");
              if ($rs->EOF)
              {
                //print('<pre>');
                //print_r($data);
                //print('</pre>');
                //die();
                */
                // Insert gl_ap_ar/*{{{*/
                //$rec_gaa = array ();
/*                $temp = $data[$test[0][1]]['myamount'];
                $data[$test[0][1]]['gaaid']         = $base->dbGetOne("select nextval('gl_ap_ar_gaaid_seq') ");
                $data[$test[0][1]]['myamount_curr'] = $data[$test[0][1]]['myamount'];
                $data[$test[0][1]]['ref_id']        = $data[$test[0][1]]['gaaid'];
                $data[$test[0][1]]['mytype']    = 101;
                $data[$test[0][1]]['gcid']      = 0;
                $data[$test[0][1]]['coaid']     = $coaid_ar;
                $data[$test[0][1]]['ar_ap_type']= $data[$test[0][1]]['myamount']['ar_ap_type'];//(stristr($mynote, 'dp')=== false)?1:2;                
                $data[$test[0][1]]['ppn_amount']= (1/11)*$data[$test[0][1]]['myamount'];
                $data[$test[0][1]]['mystatus']  = 4;
                $data[$test[0][1]]['mynote']    = $mynote;
 */            
                //$rec_gaa['myamount_curr'] = $data[$test[0][1]]['myamount_curr'] * -1;
                /*
                $rec_gaa['gaaid']     = $base->dbGetOne("select nextval('gl_ap_ar_gaaid_seq') ");
                $rec_gaa['mydate']    = $dp->iddate2isodate($data[$test[0][1]]['mydate']);
                $rec_gaa['duedate']   = $dp->iddate2isodate($data[$test[0][1]]['duedate']);
                $rec_gaa['coid']      = $data[$test[0][1]]['coid'];
                $rec_gaa['woid']      = $data[$test[0][1]]['woid'];;
                $rec_gaa['coaid']     = $coaid_ar;
                $rec_gaa['ref_id']    = $rec_gaa['gaaid'];                
                $rec_gaa['mytype']    = 101;                
                $rec_gaa['myamount']  = $data[$test[0][1]]['myamount'];
                $rec_gaa['mynote']    = $mynote;                
                $rec_gaa['gcid']      = $data[$test[0][1]]['create_id'];                
                $rec_gaa['create_id'] = $by;                
                $rec_gaa['modify_id'] = $temp;                
                $rec_gaa['ar_ap_type']= $temp;                
                $rec_gaa['ppn_amount']= $temp;                
                $rec_gaa['mystatus']  = $temp;*/                
                
                //$sql = "select * from {$test[0][1]} where 1=2";
                //$rs  = $base->dbQuery($sql);
/*                $sql = $base->db->getInsertSql($rs,$data[$test[0][1]]);
$ok  = $base->dbQuery($sql);                
 */
                /*}}}*/
                
                // Insert gl_ar_ap_jo/*{{{*/
//INSERT INTO gl_ar_ap_jo (create_id,modify_id,gaaid,joid,invoice_value_curr,invoice_value,coaid,ar_jo_desc) VALUES (1,1,1,6000,0,34212270,2864,'PU/06/02/0016 Progress 100%, SSA-400,');UPDATE job_order SET joamount_invoiced=COALESCE(joamount_invoiced,0)+34212270 WHERE joid=6000;
/*
                $temp = $data[$test[0][1]]['myamount'];
  
                $ardesc  = $data[$test[0][1]]['pu_no'];                
                $ardesc .= " ".$data[$test[0][1]]['desc'];                

                $data[$test[0][1]]['invoice_value_curr'] = 0;
                $data[$test[0][1]]['invoice_value']      = (10/11)*$data[$test[0][1]]['myamount'];
                $data[$test[0][1]]['ar_jo_desc']         = $ardesc;

                
                $sql = "select * from gl_ar_ap_jo where 1=2";
                $rs  = $base->dbQuery($sql);
                $sql = $base->db->getInsertSql($rs,$data[$test[0][1]]);
                $ok  = $base->dbQuery($sql);
 */
                //$data[$test[0][1]]['myamount_curr'] = $temp;
                //$data[$test[0][1]]['myamount']      = $temp;
                /*}}}*/
              //}
            }
            

  
            if (($ok)&&($data[$test[0][1]]['joid']!="NULL")&&($data[$test[0][1]]['myamount']!=0))
            {
              $temp= $data[$test[0][1]]['myamount'];
              //$sql = "UPDATE job_order SET joamount_invoiced=COALESCE(joamount_invoiced,0)+{$temp} WHERE joid=".$data[$test[0][1]]['joid'];
              //$ok  = $base->dbQuery($sql);              

              // Insert gl_trans_detail
              $gl_det = array(
                'gltid'      => $gltid,
                'coaid'      => $coaid_ar,//$data[$test[0][1]]['coaid'],              
                //'joid'       => $data[$test[0][1]]['joid'], 
                //'reff_id'    => $data[$test[0][1]]['gaaid'],                                 
                'debet'      => ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0),              
                'credit'     => ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']),              
                'create_id'  => $data[$test[0][1]]['create_id'],              
                'modify_id'  => $data[$test[0][1]]['modify_id'],              
                'detailnote' => 'Migrasi DP WO : '.$data[$test[0][1]]['wocode'].", PU NO :".$data[$test[0][1]]['pu_no'],
              );

              $sql = "select * from gl_transdetail where 1=2";
              $rs  = $base->dbQuery($sql);
              $sql = $base->db->getInsertSql($rs,$gl_det);
              $ok  = $base->dbQuery($sql);
              
              $jml_debet  += ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0);
              $jml_kredit += ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']);
            }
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
          where setup_group='accounting_coa_mapping' and setup_value='Migrasi Liabilities'"),              
          'debet'      => $jml_kredit,              
          'credit'     => $jml_debet,              
          'create_id'  => $_SESSION['userdata']->pid,              
          'modify_id'  => $_SESSION['userdata']->pid,              
          'detailnote' => 'Migrasi Data DP',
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

  function sub_bukti_pembayaran_instansi($base)
  {
//	if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $tpl = $base->_get_tpl('bukti_pembayaran_instansi.html');
    $tpl->defineDynamicBlock('row');
     $this->info_rs($base,$tpl);
     $gltid = $this->get_var('gltid');
     $ifirm_id = $this->get_var('ifirm_id');
     $tgl1 = $this->get_var('tgl1');
     $tgl2 = $this->get_var('tgl2');
     $from = $this->get_var('from');
		 if($from == 'manual_ar'){
			$gttidnya = 65;
		 }else{
			$gttidnya = 21;
		 }
		 if($from == 'manual_ar'){
			$sql = "SELECT aa.gltid, date(aa.trans_date) as tgl_bayar, sum(aa.amount) as amount, aa.glcode, aa.reff_id, f.ifirm_name,i.mydate as create_invoice,i.invoice_num,aa.si_payment,
                          get_list_status('list_ar',4,'?mod=accounting&cmd=detail_jurnal&__submenu=1&gltid='||aa.gltid||'&RSDH=uonsg4p61j5m5d0hktit1c6gb7') as mystat
													--,sum(g.diskon_amount) as diskon
													,aa.gcode,j.nama_costumer,aa.bank
            FROM (
                        SELECT g.gltid, DATE(g.trans_date) as trans_date, SUM(h.credit) as amount, g.glcode,
                          (CASE WHEN g.reff_id = 0 THEN
                              (SELECT x.other_id FROM gl_transdetail x WHERE x.gltid = g.gltid AND x.reff_id IS NOT NULL LIMIT 1)
                             ELSE g.reff_id END) as reff_id,
                             h.reff_id as reff_gajid,
                             h.create_id as si_payment,
                             (SELECT gcode from gl_trans where gltid = g.gltid) as gcode
                             ,h.other_id,j.coaname as bank
                        FROM v_gl_trans g
                        INNER JOIN gl_transdetail h ON (g.gltid = h.gltid AND h.reff_id is not null)
                        INNER JOIN gl_transdetail i ON (h.gltid = i.gltid AND i.debet > 0 AND i.reff_id is null)
                        INNER JOIN gl_coa j ON (i.coaid = j.coaid)
                        WHERE g.gttid = $gttidnya
                          --AND DATE(g.trans_date) BETWEEN '$tgl1' AND '$tgl2'
													AND g.gltid = $gltid
                        GROUP BY g.gltid, g.trans_date, g.glcode, g.reff_id ,h.reff_id,h.create_id,gcode,h.other_id,j.coaname
                        ORDER BY DATE(g.trans_date) DESC
                    ) aa
                    LEFT JOIN insurance_firm f ON aa.reff_id = f.ifirm_id
                    --LEFT JOIN gl_ar_ap_jo g on aa.reff_gajid = g.gajid
                    LEFT JOIN gl_ap_ar i on aa.reff_gajid = i.gaaid
                    LEFT JOIN mst_costumer j ON (aa.other_id = j.coid)
                    WHERE 1=1  AND (CASE WHEN '$from' = 'payment_ar' THEN 1 = 1 WHEN '$from' = 'manual_ar' THEN 1=1 ELSE aa.reff_id = $ifirm_id END)
                    AND aa.gltid = '".$gltid."'
                    GROUP BY i.invoice_num,aa.gltid,aa.trans_date,aa.glcode,aa.reff_id,f.ifirm_name,i.mydate,aa.si_payment,aa.gcode,j.nama_costumer,aa.bank
                   ORDER BY i.mydate";
		 }else{
     	$sql = "SELECT aa.gltid, date(aa.trans_date) as tgl_bayar, sum(aa.amount) as amount, aa.glcode, aa.reff_id, f.ifirm_name,i.mydate as create_invoice,i.invoice_num,aa.si_payment,
                          get_list_status('list_ar',4,'?mod=accounting&cmd=detail_jurnal&__submenu=1&gltid='||aa.gltid||'&RSDH=uonsg4p61j5m5d0hktit1c6gb7') as mystat,sum(g.diskon_amount) as diskon,aa.gcode,aa.bank
            FROM (
                        SELECT (CASE WHEN lower(h.detailnote) LIKE lower('%migrasi%') THEN 1 ELSE 0 END) as is_migrasi,g.gltid, DATE(g.trans_date) as trans_date, SUM(h.credit) as amount, g.glcode,
                          (CASE WHEN g.reff_id = 0 THEN 
                              (SELECT x.other_id FROM gl_transdetail x WHERE x.gltid = g.gltid AND x.reff_id IS NOT NULL LIMIT 1) 
                             ELSE g.reff_id END) as reff_id,
                             h.reff_id as reff_gajid,
                             h.create_id as si_payment,
                             (SELECT gcode from gl_trans where gltid = g.gltid) as gcode,j.coaname as bank
                        FROM v_gl_trans g 
                        INNER JOIN gl_transdetail h ON (g.gltid = h.gltid AND h.reff_id is not null) 
												INNER JOIN gl_transdetail i ON (h.gltid = i.gltid AND i.debet > 0 AND i.gttid_type = 3)
                        INNER JOIN gl_coa j ON (i.coaid = j.coaid)
                        WHERE g.gttid = $gttidnya
                          AND DATE(g.trans_date) BETWEEN '$tgl1' AND '$tgl2' 
                        GROUP BY (CASE WHEN lower(h.detailnote) LIKE lower('%migrasi%') THEN 1 ELSE 0 END),g.gltid, g.trans_date, g.glcode, g.reff_id ,h.reff_id,h.create_id,gcode,j.coaname
                        ORDER BY DATE(g.trans_date) DESC
                    ) aa 
                    LEFT JOIN insurance_firm f ON aa.reff_id = f.ifirm_id 
                    LEFT JOIN gl_ar_ap_jo g on aa.reff_gajid = g.gajid
										LEFT JOIN gl_ar_detail j ON (aa.reff_gajid = j.gadid)
										LEFT JOIN gl_ap_ar i on (CASE WHEN aa.is_migrasi = 1 THEN j.gaaid ELSE g.gaaid END) = i.gaaid
										LEFT JOIN gl_transdetail k ON (aa.gltid = k.gltid AND k.credit = 0 AND k.gttid_type = 2 AND k.dccid IS NULL)
                    WHERE 1=1  AND (CASE WHEN '$from' = 'payment_ar' THEN 1 = 1 WHEN '$from' = 'manual_ar' THEN 1=1 ELSE aa.reff_id = $ifirm_id END)
                    AND aa.gltid = '".$gltid."' 
                    GROUP BY i.invoice_num,aa.gltid,aa.trans_date,aa.glcode,aa.reff_id,f.ifirm_name,i.mydate,aa.si_payment,aa.gcode,aa.bank, k.gltdid
                   ORDER BY i.mydate";
				}
        $rs = $base->dbQuery($sql);
       // echo "<pre>".$sql."</pre>";

         
        $gltida = $rs->fields['gltid'];
        $ifirm_name = $rs->fields['ifirm_name'];
        $tanggal_transaksi = $rs->fields['tgl_bayar'];
        $si_payment = $rs->fields['si_payment'];
        $gcode = $rs->fields['gcode'];

        if($rs->EOF)
        {
          $tpl->assign('row','<tr><td>Tidak Ada Data</td></tr>');
        }
        else
        {
          $no = 1;
          while(!$rs->EOF)
          {
						if ($from == 'manual_ar') {
							$diskon = $base->dbGetOne("SELECT SUM(debet-credit) from gl_transdetail where gltid = '".$rs->fields['gltid']."' and dccid is not null AND COALESCE(gttid,0) <> 65");
						} else {
							$diskon = $base->dbGetOne("SELECT SUM(debet-credit) from gl_transdetail where gltid = '".$rs->fields['gltid']."' and dccid is not null");
						}

					  if ($from == 'manual_ar') {
					 	$ar_tax = $base->dbGetOne("SELECT SUM(debet-credit) from gl_transdetail where gltid = '".$rs->fields['gltid']."' and dccid is null and reff_id is not null AND debet > 0");
					 } else {
					 	 $ar_tax = $base->dbGetOne("SELECT SUM(debet) from gl_transdetail where gltid = '".$rs->fields['gltid']."' and coaid  = 4348 and debet > 0");	
					 }

				if($from == 'manual_ar') $ins = $rs->fields['nama_costumer']; else $ins = $rs->fields['ifirm_name'];
				$bank = $rs->fields['bank'];
          //  echo $diskon;
          $tpl->assignDynamic('row',array(
            'VINVOICE'=> $rs->fields['invoice_num'],
          'VTGLINVOICE'=> date('d-F-Y',strtotime($rs->fields['create_invoice'])),
          'VAMOUNTINVOICE'=> $this->format_money($base,$rs->fields['amount']),
          'VNO'=> $no,

            ));
//				  echo $rs->fields['amount'].' | '.$diskon."<br>";
          $total_invoice += $rs->fields['amount'];
					$total_discount = $diskon;
					$total_artax = $ar_tax;
          $tpl->parseConcatDynamic('row');
          $no++;
          $rs->movenext();

          

         }

        }
//echo $ins;
         $text = $total_invoice - $total_discount;
         $tpl->assign(array(
          'VINSTANSI'=> $ins,//($from == 'manual_ar') ? $rs->fields['nama_costumer'] : $rs->fields['ifirm_name'],
          'VTRANS_DATE'=> date('d-F-Y',strtotime($tanggal_transaksi)),
          'VJAM'=> date('H:i'),
          'VTOTAMOUNTINVOICE'=> $this->format_money($base,$total_invoice-$total_discount - $total_artax),
	  'VTOTDISCOUNT'=> $this->format_money($base,$total_discount),
	  'VTOTARTAX'=> $this->format_money($base,$total_artax),
          'VTOTALINVOICETEXT'=> strtoupper($base->money2string($text, $_SESSION['language']) . ' RUPIAH'),
          'VUSER'=> ($si_payment != '') ? $base->dbGetOne("SELECT name_real from person where pid = '".$si_payment."'") : '',
          'VCODE'=> $gcode,//$base->dbGetOne("SELECT gcode from gl_trans where gltid = '".$gltid."'"),
//          'VINSTANSI'=> $ifirm_name,
					'VBANK'=> $bank,
          'VFROM'=> $from,
					'DISKON'=> ($from == 'manual_ar') ? 'POTONGAN' : 'DISKON',
					'DISP_MANUAL'=> ($from == 'manual_ar') ? '' : 'none',
          ));

    $this->tpl = $tpl;
  }
  
  function sub_list_payment_ar($base){
//if($this->S['userdata']->pid==1)$base->db->debug=true;
  $startdate 		 = $this->get_var('startdate',date('d-m-Y'));
	$enddate		 = $this->get_var('enddate',date('d-m-Y'));
	$ifirm_id        = $this->get_var('ifirm_id');
	$trans			 = trim($this->get_var('trans'));
  $show			 = $this->get_var('show');
  $is_rekap		 = $this->get_var('is_rekap','f');
  $is_excel		 = $this->get_var('is_excel','f');
	$ifirm_id = $this->get_var('ifirm_id');
  $approval_filter = $this->get_var('approval_filter', '', 'txt');
  $status_doc = $this->get_var('status_doc','final');
 $from = $this->get_var('from'); 

  $dp = new dateparse();
	if ($is_excel == 't') 
	{
		if($is_rekap == 'f'){
			$this->no_format_money = true;
			header('content-type: application/vnd.ms-excel');
                        header('Content-Disposition: attachment; filename=list_payment_ar_excel.'.xls);
                        $tpl=$base->_get_tpl('list_payment_ar_detail_excel.html');	      		
		}else{
			$this->no_format_money = true;
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=list_payment_ar_excel.'.xls);
			$tpl=$base->_get_tpl('list_payment_ar_excel.html');
		}
		$filename = $base->kcfg['basedir']."/images/style.css";
		$fd 			= fopen ($filename, "r");
		$css 			= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
    	$tpl = $base->_get_tpl('list_payment_ar.html');
    
    $tpl->defineDynamicBlock(array('row'));    
	
    if($trans != ""){
      if($status_doc == 'final' || $status_doc == 'all'){
        $addtrans	= "AND (g.glcode = '$trans' OR d.invoice_num = '$trans')";
      }else{
        $addtrans	= "AND g.glcode = '$trans' ";
      }
    }

	if($ifirm_id!=''){ $addifirm = " AND aa.reff_id = $ifirm_id "; }
	$tmptgl = explode("-",$startdate);
	$tglawal = $tmptgl[2].'-'.$tmptgl[1].'-'.$tmptgl[0];
	$tmptgl = explode("-",$enddate);
	$tglakhir = $tmptgl[2].'-'.$tmptgl[1].'-'.$tmptgl[0];

  $add_approval = "";
  if (in_array($is_rekap, ['f', 'dt']) && $approval_filter != '') {
      if ($approval_filter == 'approved') {
          $add_approval = " AND al.alstatus = 1 ";
      } elseif ($approval_filter == 'onproses') {
          $add_approval = " AND al.alstatus IS NULL AND aa.is_posted = 'f' ";
      } elseif ($approval_filter == 'tidakada') {
          $add_approval = " AND al.alstatus IS NULL AND aa.is_posted = 't' ";
      }
  }

	
    if($show=='t'){
    	/*$sql	= "SELECT aa.gltid, aa.trans_date, aa.amount, aa.glcode, aa.reff_id, f.ifirm_name, 
                          get_list_status('list_ar',4,'?mod=accounting&cmd=detail_jurnal&__submenu=1&gltid='||aa.gltid||'&".MYSID."') as mystat
                          ,aa.is_posted, split_part(aa.detailnote, '|', 2) AS detailnote
                         ,al.aldate,al.alnote,al.alstatus,p.name_real, al.create_time as al_create_time
    				FROM (
                        SELECT g.gltid, DATE(g.trans_date) as trans_date, SUM(h.debet) as amount, g.glcode, 
                        	(CASE WHEN g.reff_id = 0 THEN 
                            	(SELECT x.other_id FROM gl_transdetail x WHERE x.gltid = g.gltid AND x.reff_id IS NOT NULL LIMIT 1) 
                             ELSE g.reff_id END) as reff_id, h.is_posted, h.detailnote       
                        FROM v_gl_trans g 
                        INNER JOIN gl_transdetail h ON (g.gltid = h.gltid AND h.credit = 0 AND h.gttid_type = 3) 
                        WHERE g.gttid = 21 $addtrans 
                          AND DATE(g.trans_date) BETWEEN DATE('$tglawal') AND DATE('$tglakhir') 
                        GROUP BY g.gltid, g.trans_date, g.glcode, g.reff_id, h.is_posted, h.detailnote
                        ORDER BY DATE(g.trans_date) DESC
                    ) aa 
                    INNER JOIN insurance_firm f ON aa.reff_id = f.ifirm_id 
                   LEFT  JOIN approval_log al ON al.ref_id = aa.gltid AND al.altype = 25
                    LEFT JOIN person p ON al.alby = p.pid
                    WHERE 1=1 $addifirm $add_approval"; */
        if ($status_doc == 'draft') {
		// QUERY DRAFT
		if($trans != ''){
			$sqldraft = "AND f.invoice_num = '$trans'"; 
		}
		$sql = "
SELECT 
    f.gaaid as gltid,
    DATE(f.mydate) as trans_date,
    f.myamount as amount,
    f.invoice_num as glcode,
    f.coid as reff_id,
    MAX(g.ifirm_name) as ifirm_name,
    'Draft'::text as mystat,
    false as is_posted,
    NULL as detailnote,
    NULL::date as aldate,
    NULL as alnote,
    NULL as alstatus,
    NULL as name_real,
    NULL::timestamp as al_create_time,
    MAX(hh.coaid_disc) as coaid_disc,
    MAX(hh.discount) as discount,
    MAX(f.myamount * hh.discount / 100) AS nilai_diskon,
    MAX(f.myamount - (f.myamount * hh.discount / 100)) AS harga_setelah_diskon,
    MAX(glc.coacode) as coacode,
    MAX(glc.coaname) as coaname,
    MAX(get_name(f.create_id)) AS dibekukan_oleh,
    NULL AS finalisasi_oleh,
    MAX(e.invoice_value - e.diskon_amount - COALESCE(e.dp_reversed, 0)) AS total_bill,
    'draft' AS mystat2,
    MAX(hh.keterangan_ar) as keterangan_ar,
    f.invoice_num
FROM bill_patient a
JOIN regpatient c ON a.regpid = c.regpid
JOIN person b ON b.pid = c.pid
JOIN gl_ap_ar f ON f.gaaid = f.gaaid
LEFT JOIN gl_ar_ap_jo e ON e.gaaid = f.gaaid AND e.bpid = a.bpid
JOIN insurance_firm g ON g.ifirm_id = f.coid
LEFT JOIN gl_coa glc ON f.coaid = glc.coaid
LEFT JOIN (
    SELECT DISTINCT ON (gaaid)
        gaapdid, gaaid, coaid_disc, discount, keterangan_ar
    FROM gl_ap_ar_payment_draft
    ORDER BY gaaid, gaapdid DESC
) hh ON f.gaaid = hh.gaaid 
 WHERE (DATE(f.mydate) BETWEEN DATE('$tglawal') AND DATE('$tglakhir')) $sqldraft 
           ".($ifirm_id!=''?" AND f.coid=$ifirm_id ":"")."
    AND (e.invoice_value - e.diskon_amount - COALESCE(e.dp_reversed, 0)) != 0
GROUP BY 
    f.gaaid, f.mydate, f.myamount, f.invoice_num, f.coid

		";
          $sql_backup = "
            SELECT DISTINCT f.gaaid as gltid,
                DATE(f.mydate) as trans_date,
                f.myamount as amount,
                f.invoice_num as glcode,
                f.coid as reff_id,
                g.ifirm_name,
                'Draft'::text as mystat,
                'f'::boolean as is_posted,
                NULL as detailnote,
                NULL::date as aldate,
                NULL as alnote,
                NULL as alstatus,
                NULL as name_real,
		NULL::timestamp as al_create_time,
                  hh.coaid_disc,
		  hh.discount,
                  (f.myamount * hh.discount / 100) AS nilai_diskon,
		  (f.myamount - (f.myamount * hh.discount / 100)) AS harga_setelah_diskon,
		  glc.coacode, glc.coaname,
		  get_name(f.create_id) AS dibekukan_oleh,
		  null AS finalisasi_oleh,
		 (e.invoice_value - e.diskon_amount -COALESCE(e.dp_reversed,0)) AS total_bill,
		 'draft' AS mystat2,
		 hh.keterangan_ar,
		 f.invoice_num
            FROM bill_patient a
            JOIN regpatient c ON a.regpid=c.regpid
            JOIN person b ON b.pid=c.pid
            JOIN gl_ap_ar f ON f.gaaid=f.gaaid
            LEFT JOIN gl_ar_ap_jo e ON e.gaaid=f.gaaid AND e.bpid=a.bpid
	    JOIN insurance_firm g ON g.ifirm_id=f.coid
	    LEFT JOIN gl_coa glc ON f.coaid = glc.coaid
	    LEFT JOIN (
		  SELECT DISTINCT ON (gaaid)
                      gaapdid,
                      gaaid,
                      coaid_disc,
		      discount,
			keterangan_ar
                  FROM gl_ap_ar_payment_draft
                  ORDER BY gaaid, gaapdid DESC
	      ) hh ON f.gaaid = hh.gaaid
            WHERE (DATE(f.mydate) BETWEEN DATE('$tglawal') AND DATE('$tglakhir')) $sqldraft 
           ".($ifirm_id!=''?" AND f.coid=$ifirm_id ":"")."
	     AND (e.invoice_value - e.diskon_amount -COALESCE(e.dp_reversed,0)) != 0
          ";
        } elseif ($status_doc == 'all') {
          // QUERY (FINAL + DRAFT)
          $sql = "
            SELECT * FROM (
              -- DRAFT
              SELECT f.gaaid as gltid,
                  DATE(f.mydate) as trans_date,
                  f.myamount as amount,
                  f.invoice_num as glcode,
                  f.coid as reff_id,
                  g.ifirm_name,
                  'Draft'::text as mystat,
                  'f'::boolean as is_posted,
                  NULL as detailnote,
                  NULL::date as aldate,
                  NULL as alnote,
                  NULL as alstatus,
                  NULL as name_real,
		  NULL::timestamp as al_create_time,
                  hh.coaid_disc,
		  hh.discount,
                  (f.myamount * hh.discount / 100) AS nilai_diskon,
		  (f.myamount - (f.myamount * hh.discount / 100)) AS harga_setelah_diskon,
		  glc.coacode, glc.coaname,
		  get_name(f.create_id) AS dibekukan_oleh,
		  null AS finalisasi_oleh,
cek.count_final,
		f.invoice_num,
		'draft' AS mystat2,
		hh.keterangan_ar
              FROM bill_patient a
              JOIN regpatient c ON a.regpid=c.regpid
              JOIN person b ON b.pid=c.pid
              JOIN gl_ap_ar f ON f.gaaid=f.gaaid
              JOIN gl_ar_ap_jo e ON e.gaaid=f.gaaid AND e.bpid=a.bpid
              JOIN insurance_firm g ON g.ifirm_id=f.coid
	      LEFT JOIN gl_coa glc ON f.coaid = glc.coaid
	      LEFT JOIN (
                  SELECT DISTINCT ON (gaaid)
                      gaapdid,
                      gaaid,
                      coaid_disc,
		      discount,
			keterangan_ar
                  FROM gl_ap_ar_payment_draft
                  ORDER BY gaaid, gaapdid DESC
              ) hh ON f.gaaid = hh.gaaid
          LEFT JOIN (
          	SELECT a.reff_id, COUNT(*) AS count_final FROM gl_trans a GROUP BY a.reff_id
          ) cek ON f.coid = cek.reff_id	      
	      WHERE DATE(f.mydate) BETWEEN DATE('$tglawal') AND DATE('$tglakhir') 
	      " . ($trans != '' ? " AND f.invoice_num = '$trans'" : "") . "
	      " . ($ifirm_id != '' ? " AND f.coid = $ifirm_id" : "") . "
	      AND (e.invoice_value - e.diskon_amount -COALESCE(e.dp_reversed,0)) != 0
	      GROUP BY hh.keterangan_ar, f.invoice_num, f.myamount, f.gaaid, f.coid, g.ifirm_name, hh.coaid_disc, hh.discount, glc.coacode, glc.coaname, cek.count_final

              UNION ALL

              -- FINAL
              SELECT aa.gltid, aa.trans_date, (aa.amount + COALESCE(aa.debet, 0)) AS amount, aa.glcode, aa.reff_id, f.ifirm_name,
                  'Final'::text as mystat,
                  aa.is_posted, aa.detailnote,
		  al.aldate, al.alnote, al.alstatus, p.name_real, al.create_time as al_create_time, 
                  NULL AS coaid_disc,
		  NULL AS discount,
                  aa.debet AS nilai_diskon,
		  NULL AS harga_setelah_diskon,
		  aa.coaname,
		  aa.coacode,
                  get_name(aa.dibekukan_oleh) AS dibekukan_oleh,
		  get_name(al.create_id) AS finalisasi_oleh,
		  null as count_final,
		  aa.invoice_num,
		  'final' AS mystat2,
		  NULL AS keterangan_ar
		FROM (
                SELECT g.gltid, DATE(g.trans_date) as trans_date, SUM(h.debet) as amount, g.glcode, 
                    (CASE WHEN g.reff_id = 0 THEN 
                      (SELECT x.other_id FROM gl_transdetail x WHERE x.gltid = g.gltid AND x.reff_id IS NOT NULL LIMIT 1) 
		    ELSE g.reff_id END) as reff_id, h.is_posted, h.detailnote, glc.coacode, glc.coaname, 
		    g.create_id AS dibekukan_oleh, dis.debet AS debet, d.invoice_num
                FROM v_gl_trans g 
		INNER JOIN gl_transdetail h ON (g.gltid = h.gltid AND h.credit = 0 AND h.gttid_type = 3) 
		INNER JOIN (
          		SELECT DISTINCT ON (subid)
              			gltdid,
              			subid,
              			gltid,
              			reff_id
          		FROM gl_transdetail
          		WHERE 
              			gttid_type = 1
          		ORDER BY 
              			subid,
              			gltdid DESC   -- ambil gltdid terbaru      
        	)g1 ON g1.gltid = g.gltid
		LEFT JOIN (
        		SELECT
          			DISTINCT ON (ds.gltid) ds.gltid, ds.debet
        		FROM gl_transdetail ds WHERE ds.credit = 0
          			AND ds.dccid IS NOT NULL
          			AND ds.gttid_type = 2
        		ORDER BY ds.gltid, ds.reff_id DESC
      		) dis ON dis.gltid = g.gltid
		LEFT JOIN gl_coa glc ON h.coaid = glc.coaid
        LEFT JOIN (
            SELECT DISTINCT ON (a.gaaid)
              a.gajid,
              a.gaaid,
              c.ifirm_name,
              b.coid,
              c.ftid,
              b.invoice_num
            FROM gl_ar_ap_jo a
            JOIN gl_ap_ar b ON a.gaaid = b.gaaid
            JOIN insurance_firm c ON b.coid = c.ifirm_id
            JOIN bill_patient d ON a.bpid = d.bpid
            JOIN regpatient e ON d.regpid = e.regpid
            JOIN person f ON f.pid = e.pid
            WHERE 
              b.mytype = 101
              AND a.dp_reversed <> 0
            ORDER BY 
              a.gaaid,        -- GRUP
              a.gajid DESC    -- ambil yang paling baru
        ) d ON d.gaaid = g1.subid
		WHERE g.gttid = 21 $addtrans 
                  AND DATE(g.trans_date) BETWEEN DATE('$tglawal') AND DATE('$tglakhir') 
                GROUP BY g.gltid, g.trans_date, g.glcode, g.reff_id, h.is_posted, h.detailnote, glc.coacode, glc.coaname, g.create_id, dis.debet, d.invoice_num
              ) aa 
	      INNER JOIN insurance_firm f ON aa.reff_id = f.ifirm_id
/* STEP 1 — Ambil create_time terbaru */
LEFT JOIN (
    SELECT ref_id, MAX(create_time) AS last_time
    FROM approval_log
    WHERE altype = 25
    GROUP BY ref_id
) almax ON almax.ref_id = aa.gltid

/* STEP 2 — Ambil row actual */
LEFT JOIN approval_log al
       ON al.ref_id = almax.ref_id
      AND al.create_time = almax.last_time
              LEFT JOIN person p ON al.alby = p.pid
              WHERE 1=1 AND aa.invoice_num IS NOT NULL $addifirm $add_approval
	    ) z
WHERE NOT (
    z.mystat = 'Draft'
    AND EXISTS (
        SELECT 1
        FROM (
            -- ambil semua data final yang sudah ada di subquery atas
            SELECT DISTINCT aa.reff_id
	    FROM (
                SELECT a.reff_id, COUNT(*) AS count_final
                FROM gl_trans a
                INNER JOIN gl_transdetail b ON a.gttid = b.gttid
                WHERE b.gttid_type = 1
                GROUP BY a.reff_id
            ) aa
        ) ffinal
        WHERE ffinal.reff_id = z.reff_id
    )
)
            ORDER BY z.trans_date DESC
          ";
        } else {
          // QUERY FINAL (DEFAULT)
          $sql = "
            SELECT aa.gltid, aa.trans_date,  (aa.amount + COALESCE(aa.debet, 0)) AS amount, aa.glcode, aa.reff_id, f.ifirm_name, 
                get_list_status('list_ar',4,'?mod=accounting&cmd=detail_jurnal&__submenu=1&gltid='||aa.gltid||'&".MYSID."') as mystat,
                aa.is_posted, detailnote,
		al.aldate,al.alnote,al.alstatus,p.name_real, al.create_time as al_create_time,
                NULL AS coaid_disc,
                NULL AS discount,
                aa.debet AS nilai_diskon,
                NULL AS harga_setelah_diskon,
                aa.coaname,
                aa.coacode,
                get_name(aa.dibekukan_oleh) AS dibekukan_oleh,
		get_name(al.create_id) AS finalisasi_oleh,
		aa.invoice_num,
		'final' AS mystat2,
		NULL AS keterangan_ar,
		COALESCE(al.alstatus,0) AS alstatus
            FROM (
              SELECT g.gltid, DATE(g.trans_date) as trans_date, SUM(h.debet) as amount, g.glcode, 
                  (CASE WHEN g.reff_id = 0 THEN 
                    (SELECT x.other_id FROM gl_transdetail x WHERE x.gltid = g.gltid AND x.reff_id IS NOT NULL LIMIT 1) 
                  ELSE g.reff_id END) as reff_id, h.is_posted, h.detailnote, glc.coacode, glc.coaname,
                    g.create_id AS dibekukan_oleh, dis.debet AS debet, d.invoice_num
              FROM v_gl_trans g 
	      INNER JOIN gl_transdetail h ON (g.gltid = h.gltid AND h.credit = 0 AND h.gttid_type = 3)
      INNER JOIN (
        SELECT DISTINCT ON (subid)
            gltdid,
            subid,
            gltid,
            reff_id
        FROM gl_transdetail
        WHERE 
            gttid_type = 1
        ORDER BY 
            subid,
            gltdid DESC   -- ambil gltdid terbaru      
      )g1 ON g1.gltid = g.gltid	     
		LEFT JOIN (                       
			SELECT DISTINCT ON (ds.gltid) ds.gltid, ds.debet
                        FROM gl_transdetail ds WHERE ds.credit = 0
                                AND ds.dccid IS NOT NULL
                                AND ds.gttid_type = 2
                        ORDER BY ds.gltid, ds.reff_id DESC
                ) dis ON dis.gltid = g.gltid
	      LEFT JOIN gl_coa glc ON h.coaid = glc.coaid
LEFT JOIN (
    SELECT DISTINCT ON (a.gaaid)
      a.gajid,
      a.gaaid,
      c.ifirm_name,
      b.coid,
      c.ftid,
      b.invoice_num
    FROM gl_ar_ap_jo a
    JOIN gl_ap_ar b ON a.gaaid = b.gaaid
    JOIN insurance_firm c ON b.coid = c.ifirm_id
    JOIN bill_patient d ON a.bpid = d.bpid
    JOIN regpatient e ON d.regpid = e.regpid
    JOIN person f ON f.pid = e.pid
    WHERE 
      b.mytype = 101
      AND a.dp_reversed <> 0
    ORDER BY 
      a.gaaid,        -- GRUP
      a.gajid DESC    -- ambil yang paling baru
) d ON d.gaaid = g1.subid
	      WHERE g.gttid = 21 $addtrans 
                AND DATE(g.trans_date) BETWEEN DATE('$tglawal') AND DATE('$tglakhir') 
              GROUP BY g.gltid, g.trans_date, g.glcode, g.reff_id, h.is_posted, h.detailnote, glc.coacode, glc.coaname, g.create_id, dis.debet, d.invoice_num
            ) aa 
            INNER JOIN insurance_firm f ON aa.reff_id = f.ifirm_id 
/* STEP 1 — Ambil create_time terbaru */
LEFT JOIN (
    SELECT ref_id, MAX(create_time) AS last_time
    FROM approval_log
    WHERE altype = 25 
    GROUP BY ref_id
) almax ON almax.ref_id = aa.gltid

/* STEP 2 — Ambil row actual */
LEFT JOIN approval_log al
       ON al.ref_id = almax.ref_id
      AND al.create_time = almax.last_time
  LEFT JOIN (
  	SELECT a.ref_id, count(*) AS reject  FROM approval_log a
    WHERE a.alstatus = 0
    GROUP BY a.ref_id
  )rj ON aa.gltid = rj.ref_id
	    LEFT JOIN person p ON al.alby = p.pid
            WHERE 1=1 AND aa.invoice_num IS NOT NULL $addifirm $add_approval
          ";
        }

                   #echo "<pre>".$sql."<br/><br/><br/><br/><br/><br/></pre>";
    	
        if($is_rekap=='t')
    	{
    		$sql = "SELECT ab.ifirm_name, SUM(ab.amount) as amount
    				FROM (".$sql.") ab
    				GROUP BY ab.ifirm_name";
    	}
        
    	if(!empty($this->P))  $arr=$this->P;
    	else if(!empty($this->Q)) $arr=$this->Q;
    	
    	foreach($arr as $k => $v)
    	{
    	  if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=list_settlement";
    	}
    	$link .= $add_link;
    
    	global $QUERY_STRING;
    	$QUERY_STRING = $link;  
    	  
    	$p = new TeraNavbar($base,'row');
    	$p->show_page_num = false;
    	if ($this->get_var('is_excel') == 't')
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
    	  $tpl->assign('row','<tr><td colspan="14" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
    	}
    
    	$no=1*$arr['row']*$base->kcfg['maxnum'];

	//var_dump($from);
        while (!$rs->EOF)
        {
//$reff_id = $rs->fields['reff_id'];
//$mystat  = $rs->fields['mystat'];

// Skip draft jika sudah ada data final untuk reff_id yang sama
    // ==== Tambahkan ini di awal loop ====
//    if (!isset($dataFinal[$reff_id])) {
        //$dataFinal[$reff_id] = false;
    //}
    //if ($mystat === 'Final') {
        //$dataFinal[$reff_id] = true;
    //}



          $is_posted = $rs->fields['is_posted'];
          $gaaid = $rs->fields['gltid']; 
          $mystat_check =  strtolower($rs->fields['mystat2']);
          if ($gaaid != '') {
            $approval_status = $base->dbGetOne("SELECT al.alstatus
FROM approval_log al
JOIN (
    SELECT ref_id, MAX(alid) AS last_id
    FROM approval_log
    WHERE altype = 25
    GROUP BY ref_id
) x ON x.last_id = al.alid
WHERE al.ref_id =".$gaaid);
            $approval_needed = ($approval_status === null); // true jika belum pernah di-approve
            if ($approval_status === null && $is_posted == 't'){
                $approval_text = '<span style="color:green;">Tidak Ada Selisih</span>';
                $approval_link = '';
            } else if ($approval_status === null) {

              $approval_text = $approval_needed
                  ? '<span style="color:orange;">On Progress</span>'
                  : '<span style="color:green;">Auto Approved</span>';

              // Tombol approve hanya muncul jika status final DAN on progress
              if ($mystat_check == 'final' && $approval_needed && $is_posted == 'f') {
                  $approval_link = '<a href="?mod=report_company_bill&cmd=approve_ar_payment_form&gaaid='.$gaaid.'&star=final">[Approve]</a>';
	      } else {
		      $approval_link = '<a href="?mod=report_company_bill&cmd=approve_ar_payment_form&gaaid='.$gaaid.'&star=draft">[Approve]</a>';
                  //$approval_link = '';
              }

  
            } else if ($approval_status == 1) {
                $approval_text = '<span style="color:green;">Approved</span>';
                $approval_link = ($is_posted === 't')
                    ? '<a href="?mod=report_company_bill'
                        . '&cmd=approve_ar_payment_form'
                        . '&gaaid=' . $gaaid
                        . '&star=final">[Detail]</a>'
                    : '';

	    } else if ($approval_status == 0) {
		    $approval_text = '<span style="color:orange;">On Progress</span>';
		                    $approval_link = ($is_posted === 't')
                    ? '<a href="?mod=report_company_bill'
                        . '&cmd=approve_ar_payment_form'
                        . '&gaaid=' . $gaaid
                        . '&star=final">[Detail]</a>'
                    : '';
	    } else {
                $approval_text = '<span style="color:red;">Rejected</span>';
                $approval_link = '';
            }
          }

            
            // detail
            $detail = '';
            if($is_rekap=='dt')
            {
              $sqldetail = "SELECT a.detailnote, (a.credit-a.debet) as amount, a.dccid, a.coaid
                      FROM gl_transdetail a 
                      WHERE a.reff_id IS NOT NULL AND a.gltid = ".$rs->fields['gltid']." ";
              $rsdetail = $base->dbquery($sqldetail);
              $subno = 0;
              while(!$rsdetail->EOF)
              {		
                $detail .= "<tr>
                        <td></td>
                        <td align='right'>".(++$subno).".</td>
                        <td colspan='2'>".$rsdetail->fields['detailnote']."</td>
                        <td align='right'>".(($is_excel == 't') ? $rsdetail->fields['amount'] : $this->format_money($base,$rsdetail->fields['amount']))."</td>
                        <td></td>
        
                        </td>
                      </tr>";
                $rsdetail->movenext();
              }
	    }

            $show_checkbox = '';
            if (strtolower($rs->fields['mystat2']) != 'draft' && $approval_status != 1 && $rs->fields['is_posted'] != 't') {
                $checked_disabled = ($approval_status == 1) ? 'disabled' : '';
                $show_checkbox = '<input type="checkbox" name="approval_checkbox[]" value="' . $rs->fields['gltid'] . '" ' . $checked_disabled . ' />';
	    }else if($approval_status === null && $is_posted == 't'){
		    $show_checkbox = '';
	    
	    }else if ($approval_status === null || $approval_status === '') {
		    // null atau string kosong
		    $show_checkbox = '';
	    }

            $show_checkbox_all = '<input type="checkbox" id="check_all" onclick="toggleCheckboxes(this)">';
	

            // diskon
            if ($from == 'manual_ar') {
							$diskon = $base->dbGetOne("SELECT SUM(debet-credit) from gl_transdetail where gltid = '".$rs->fields['gltid']."' and dccid is not null AND COALESCE(gttid,0) <> 65");
	    } else {
		    
							//$diskon = $base->dbGetOne("SELECT SUM(debet-credit) from gl_transdetail where gltid = '".$rs->fields['gltid']."' and dccid is not null");
						}

            if($from == 'manual_ar') $ins = $rs->fields['nama_costumer']; else $ins = $rs->fields['ifirm_name'];
				    $bank = $rs->fields['bank'];

					  $total_discount = $diskon;

	    // get nominal sebelum diskon
	    if($is_rekap != 't'){
	    
            $nominal_asli = $base->dbGetOne("SELECT SUM(credit) as nominal_asli from gl_transdetail where gltid = '".$rs->fields['gltid']."'");
	    }


	    $datetime = $rs->fields['al_create_time'];

	    
	    // Ubah dulu jadi format yang bisa dibaca strtotime (d-m-Y H:i:s)
	    
	    $datetime = str_replace('/', '-', $datetime);
 
	    // Gunakan strtotime + date untuk format baru
	    if($rs->fields['mystat2'] == 'draft'){
		    $vtrans = $rs->fields['invoice_num'];
		    $vinvoice_num = '';
		    $vketerangan = $rs->fields['keterangan_ar'];
	    }else if($rs->fields['mystat2'] == 'final'){
		    $vtrans = $rs->fields['glcode'];
		    $vinvoice_num = $rs->fields['invoice_num'];
		    $vketerangan = $rs->fields['detailnote'];
	    }else{
	    	    $vtrans = '';
		    $vinvoice_num = '';
		    $vketerangan = '';
	    }
 	   $btn_btl_approve = '';
	    if($rs->fields['alstatus'] == 1){
		$btn_btl_approve = '<input type="checkbox" name="btl_approval_checkbox[]" value="' . $rs->fields['gltid'] . '"/> Batal Approve';
	   
	   }	    
	    //date("d M Y H:i", strtotime($datetime));
            $tpl->assignDynamic('row',array(
            'VNO'       => ++$no,
            'LABEL'	    => ($is_rekap=='dt') ? 'green' : '',
            'VPENJ'     => $rs->fields['ifirm_name'],
            'VTRANS'    => $vtrans,
            'VDATE' => ($rs->fields['trans_date'] == "") ? "" : (($is_excel == 't') ? $rs->fields['trans_date'] : date('d M Y', strtotime($rs->fields['trans_date']))),
            'VSTAT'     => $rs->fields['mystat'],
            'VAMOUNT'   => ($is_excel == 't') ? $rs->fields['amount'] - $rs->fields['nilai_diskon']  : $this->format_money($base,$rs->fields['amount'] - $rs->fields['nilai_diskon']),
            'DETAIL'	=> $detail,
            'VGLTID'=> $rs->fields['gltid'],
            #'IFIRM_ID'=> $ifirm_id,
            'IFIRM_ID'=> $rs->fields['reff_id'],
            'TGL1'=> date('d-m-Y',strtotime($tglawal)),
            'TGL2'=> date('d-m-Y',strtotime($tglakhir)),
            'VAPPROVAL_NEEDED' => $approval_needed,
            'VAPPROVAL_STATUS' => $approval_text,
            'VAPPROVAL_LINK' => $approval_link,
            'VKETERANGAN' => $vketerangan,
            'VDATE_APPROVED' => ($rs->fields['aldate'] != '') ? $dp->dbtstamp2stringina($rs->fields['aldate']) : '',
            'VNAME_APPROVED' => $rs->fields['name_real'],
            'VCREATE_APPROVED' => ($rs->fields['al_create_time'] != '') ?  date("d M Y H:i", strtotime($datetime)) : '',
            'VAPPROVAL_CHECKBOX' => $show_checkbox,
            'VDISKON' => $this->format_money($base,$rs->fields['nilai_diskon']),
            'VNOMINAL_ASLI' => $this->format_money($base,$rs->fields['amount']),
	    'VDIBEKUKAN_OLEH' => $rs->fields['dibekukan_oleh'],
	    'VFINALISASI_OLEH' => $rs->fields['finalisasi_oleh'],
	   'VCOACODE' => $rs->fields['coacode'], 
	   'VAPPROVE_NOTE' => $rs->fields['alnote'],
	   'VINVOICE_NUM' => $vinvoice_num,
	   'VBTN_BTL_APPROVE' => $btn_btl_approve
	  
            ));
            
            $tpl->parseConcatDynamic('row');

	    $rs->movenext();
        }
    }else{
        $tpl->assign('row','<tr><td colspan="14" align="center">'.$base->getLang('Klik tampil !').'</td></tr>');
        $tpl->assign('PREVNEXT','');
	}//end 
    
    
    
    $sql = "(SELECT '[ALL]',NULL)
			UNION ALL
			(SELECT
				   CASE WHEN a.parent_firm IS NOT NULL
				   THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
						ELSE a.ifirm_name
						END AS ifirm_name
						,a.ifirm_id
			FROM   insurance_firm a, firm_type b
			WHERE  a.is_valid = 't'
				   AND b.is_cc = 'f'
				   AND a.ftid = b.ftid
			ORDER BY ifirm_name)";
	$res =& $base->dbQuery($sql);
	$cbpenj = $res->getMenu2('ifirm_id', $ifirm_id, false,false, 0, 'class=textbox id="combobox"');
    $show_hide_btn_petty_ar  = $this->show_hide_petty_ar($base);

    $tpl->assign('CHK_STYLE', $show_hide_btn_petty_ar  ? '<button class="btn btn-success" type="button" onclick="submitApprovalAjax()">Approve Yang dipilih</button>' : '"');

    $show_btn_btl_approve = $this->show_btn_btl_approve($base);

    $tpl->assign('CHK_STYLE_BTL', $show_btn_btl_approve ? '<button class="btn btn-update" type="button" onclick="submitBtlApprovalAjax(0)">Reject Approve Yang dipilih</button>' : '');
        	$header_print = $this->temp_kop_surat($base);
	    $header_excel = $this->temp_kop_excel($base);
      $tpl->assign(array(
        'header_print' => ($is_excel != 't') ? $header_print : '',
        'header_excel' => ($is_excel == 't') ? $header_excel : '',

      ));
    $tpl->Assign(array(
    'TITLE' 		=> $base->getLang('DAFTAR PEMBAYARAN PIUTANG'),
    'NO'	 		=> $base->getLang('NO'),
    'AMOUNT'	 	=> $base->getLang('NOMINAL'),
    'STATUS' 		=> $base->getLang('Status'),
    'DATE' 			=> $base->getLang('TANGGAL'),
    'PENJAMIN' 		=> $base->getLang('PENJAMIN'),
    'TRANS' 		=> $base->getLang('KODE AR'),
    'PERIODA'		=> $base->getLang('PERIODE'),
    'TRANSVALUE'	=> $trans,
    'Tampil'		=> $base->getLang('TAMPIL'),
    'TGLS'			=> $startdate,
    'TGLE'			=> $enddate,
    'CBPENJ'        => $cbpenj,
    'CHKREKAP'		=> ($is_rekap=='t') ? 'checked' : '',
    'CHKDETAIL'		=> ($is_rekap=='f') ? 'checked' : '',
    'CHKDETAILTRANS'=> ($is_rekap=='dt') ? 'checked' : '',
    'DISPPRINT'=> ($is_rekap=='t') ? 'display:none;' : '',
    'VMOD'          => "finance_ar",
    'VCMD'          => "list_payment_ar",
    'VMODEX'        => "finance_ar_nh",
    'VCMDEX'        => "list_payment_ar",
    'SID' 			=> MYSID,
    'SELAPPROVED' => ($approval_filter == 'approved') ? 'selected' : '',
    'SELONPROSES' => ($approval_filter == 'onproses') ? 'selected' : '',
    'SELTIDAKADA' => ($approval_filter == 'tidakada') ? 'selected' : '',
    'SELFINAL' => ($status_doc == 'final') ? 'selected' : '',
    'SELDRFT'  => ($status_doc == 'draft') ? 'selected' : '',
    'SELALL'   => ($status_doc == 'all') ? 'selected' : '',
    'VAPPROVAL_CHECKBOX_ALL' =>  $show_checkbox_all,
    ));
    $this->tpl = $tpl;   
  }
  

}

// vim: sw=2 ts=2 foldmethod=marker cindent 
?>
