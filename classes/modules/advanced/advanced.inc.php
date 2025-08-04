<?php

loadClass('navbar.teranavbar');
loadClass('dateparse');
class Advanced extends Modules
{
  var $tpl     = "";
  var $modname = "Finance";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function advanced(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("advanced: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("advanced: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/keuangan_flow.png');
    $this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
		else
    {
        return $this->sub_view_flow($base);
    }
	}/*}}}*/
	
	function sub_advanced_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->Assign('SUBMODULE',$base->getLang('Advanced'));
    $tpl->defineDynamicBlock('lst');
    $menus = array(
      #$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_add&' . MYSID,
			$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_list&' . MYSID,
			#$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=submission_proses&' . MYSID,
			#$base->getLang('Tobe Process')	=>	'?mod=advanced&cmd=settlement_list&' . MYSID,
			$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=pencairan&' . MYSID,
			#$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_add&' . MYSID,
			$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_report&' . MYSID,
			$base->getLang('Aging Advance')	=>	'?mod=advanced&cmd=advance_aging&' . MYSID,
			$base->getLang('Advance Rep.')	=>	'?mod=advanced&cmd=advance_report&' . MYSID,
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
	
	function sub_submission_add($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('submission_add.html');
		$pengid = $this->get_var('pengid', 0);
		$status = ($this->get_var('status')==2)? 3 : $this->get_var('status', 2);
		$sql = "SELECT pengaju, kode_pengajuan,to_char(date,'DD-MM-YYYY') as date, description, amount,did FROM adv_pengajuan WHERE pengid=$pengid";
		$rs = $base->dbQuery($sql);
		$sq_emp = "SELECT b.name_real ||' ['|| b.pid ||']' as name_real, a.pid as pengaju
								FROM emp a,person b
								WHERE a.pid=b.pid
								ORDER BY lower(name_real)";
		$rs_emp = $base->dbQuery($sq_emp);

		$sq_dept = "SELECT name_formal,did FROM department";
		$rs_dept = $base->dbQuery($sq_dept);
		

		$pxStatus = "<img src='images/mark".$status.".gif' width='16' height='16' />&nbsp;&nbsp;";
		if ($status==1)
    {
      $pxStatus = $pxStatus." Rejected";
      $tpl->defineDynamicBlock('showhide');
      $tpl->Assign('showhide','');
      $tpl->defineDynamicBlock('approval');
      $tpl->Assign('approval','');	
			$dis_date = '';
			$dis_desc = '';
			$dis_amo = '';
			$dis_peng	=	'';
			$dis_kode = '';
    }
    else if ($status==2)
    {
      $pxStatus = $pxStatus."New";
      $tpl->defineDynamicBlock('showhide');
      $tpl->Assign('showhide','');
      //$tpl->defineDynamicBlock('showhide_save');
      //$tpl->Assign('showhide_save','');
			$tpl->defineDynamicBlock('approval');
      $tpl->Assign('approval','');
			$dis_date = '';
			$dis_desc = '';
			$dis_amo = '';
			$dis_peng	=	'';	
			$dis_kode = '';
    }
    else if ($status==3)
    {		
      $pxStatus = $pxStatus."Wait For Approval";
      $tpl->defineDynamicBlock('showhide');
      $tpl->Assign('showhide','');
      $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
			$dis_date = 'readonly';
			$dis_desc = 'readonly';
			$dis_amo = 'readonly';
			$dis_peng	=	'disabled';
			$dis_kode = 'readonly';
    }
    else if ($status==4 || $status==5)
    {
      $pxStatus = ($status==4)?$pxStatus."Approved":$pxStatus."Approved Sudah Dicairkan";
      $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      $tpl->defineDynamicBlock('approval');
      $tpl->Assign('approval','');
			$dis_date = 'readonly';
			$dis_desc = 'readonly';
			$dis_amo = 'readonly';
			$dis_peng	=	'disabled';
			$dis_kode = 'readonly';
    }
		
		$tpl->defineDynamicBlock('log');
		$sq_log = "SELECT get_name(a.pic_id) as log_by, pl_note, to_char(pl_time, 'Dy DD, Mon YYYY, HH:MI:SS') as pl_time
									 , CASE WHEN plstatus=1 THEN 'Reject'
													WHEN plstatus=4 THEN 'Approve'
													--WHEN plstatus=2 THEN 'Chage'
									 END as plstatus
                FROM adv_pengajuan_log a WHERE a.pengid=$pengid ORDER BY pl_time DESC";
		$rs_log = $base->dbQuery($sq_log);
		
		if($rs_log->EOF)
			$tpl->assign('log','');
			
		while(!$rs_log->EOF)
		{
			$tpl->assignDynamic('log', array(
				'log_date'		=>	$rs_log->fields['pl_time'],
				'log_note'		=>	$rs_log->fields['pl_note'],
				'log_by'			=>	$rs_log->fields['log_by'],
				'log_app'			=>	$rs_log->fields['plstatus'],
			));
			$tpl->parseConcatDynamic('log');
			$rs_log->moveNext();
		}
		
		$tpl->assign(array(
			'TITLE'  => $base->getLang('BUAT PENGAJUAN BARU'),
			'VPENGAJU'		=>	$rs_emp->getMenu2('pengaju',$rs->fields['pengaju'],true, false, 0, 'class="textbox" id="pengaju"'.$dis_peng.''),
			'KODE'				=>	$rs->fields['kode_pengajuan'],
			'DATE'			=>	($rs->fields['date']!='')?$rs->fields['date']:date("d-m-Y"),
			'DESCRIPTION'	=>	$rs->fields['description'],
			'AMOUNT'		=>	$rs->fields['amount'],
			'MOD'	=>	$this->get_var('mod'),
			'Jumlah'		=>	$base->getLang('Jml Uang'),
			'PENGID'		=>	$pengid,
			'PXSTATUS'	=>	$pxStatus,
			'DIS_DATE'	=>	$dis_date,
			'DIS_DESC'	=>	$dis_desc,
			'DIS_AMO' 	=>	$dis_amo,
			'DIS_KODE'	=>	$dis_kode,
			'VDEPT'		=>	$rs_dept->getMenu2('did',$rs->fields['did'],true, false, 0, 'class="textbox" '.$dis_peng.''),
			'SID'	=>	MYSID,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_submission_add_act($base)/*{{{*/
	{
		$pengid = $this->get_var('pengid',0);
		$mod = $this->get_var('mod');
		#$rec = $this->P;#print_r($this->P);#die(); $base->db->debug = true;
		$sql = "SELECT * FROM adv_pengajuan WHERE pengid=$pengid";
		$rs = $base->dbQuery($sql);
		
		$rec['kode_pengajuan']	=	$base->dbGetOne("SELECT get_next_kode_pengajuan()");
		$rec['pengaju']	=	$this->get_var('pengaju');
		$rec['date']	=	$this->get_var('date');
		$rec['description']	= $this->get_var('description');
		$rec['amount']	=	$this->get_var('amount');
		$rec['create_id'] = $_SESSION['userdata']->pid;
		$rec['create_time'] = date("d-m-Y H:i:s");
		$rec['status'] = '2';
		$rec['did']	= $this->get_var('did');
		$base->db->begintrans();
		if($rs->EOF)
			$sqli = $base->db->getInsertSql($rs,$rec);
		else
		{
			$rec['status'] = '3';
			$sqli = $base->db->getUpdateSql($rs,$rec);
		}
		$ok = $base->dbquery($sqli);
		
		if($base->db->debug == true){
			$base->db->rollbacktrans();
			die('DEBUG');
		}
		
		if (!$ok)
		{ 
		  $base->db->rollbacktrans();
		  $this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);	 
		}
		  else
		{
		  $base->db->committrans();
		  die("<script language='javascript'>window.location.replace('?mod=".$mod."&cmd=submission_list&".MYSID."');</script>");
		}
		
	}/*}}}*/
	
	function sub_approval_submission($base)/*{{{*/
	{
		$pengid 	= $this->get_var('pengid',0);
		$plstatus = $this->get_var('plstatus');
    $plnote 	= $this->get_var('plnote');
    $create_id = $_SESSION['userdata']->pid;
		#print_r($this->P);
		if ($pengid == '' || $plstatus == '')
    {
      htmldie('INPUT ERROR: No ID.');
    }
		
		$sql = "SELECT * FROM adv_pengajuan_log WHERE 1=2";
		$rs = $base->dbQuery($sql);
		$rec['pengid'] 		= $pengid;
		$rec['plstatus'] 	= $plstatus;
		$rec['pl_time'] 	= date("d-m-Y H:i:s");
		$rec['pic_id'] 		=	$create_id;
		$rec['pl_note'] 	= $plnote;
		$sqli[] = $base->db->getInsertSql($rs,$rec);
		
		if ($plstatus == 4) //aprove
    {
			$sqa = "SELECT modify_id, modify_time, status FROM adv_pengajuan WHERE pengid=$pengid";
			$rsa = $base->dbQuery($sqa);
			$reca['modify_id']	=	$create_id;
			$reca['modify_time']	=	date("d-m-Y H:i:s");
			$reca['status']	=	4;
			$sqli[] = $base->db->getUpdateSql($rsa,$reca);
		}
		else //reject
		{
			$sqa = "SELECT modify_id, modify_time, status FROM adv_pengajuan WHERE pengid=$pengid";
			$rsa = $base->dbQuery($sqa);
			$reca['modify_id']	=	$create_id;
			$reca['modify_time']	=	date("d-m-Y H:i:s");
			$reca['status']	=	1;
			$sqli[] = $base->db->getUpdateSql($rsa,$reca);
		}
		
		$errmsg = $base->array_trans_execute($sqli);
    if ($errmsg != '')
      $this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);
    else
      $this->tpl = $base->getMessagePage('Update OK. Please wait ...<script language="javascript">location.replace(\'?mod=advanced&cmd=submission_list&'.MYSID.'\');</script>\')');
		
	}/*}}}*/
	
	function sub_submission_proses($base)/*{{{*/
	{
		#$base->db->debug = true;
		
		$tpl = $base->_get_tpl('pencairan_add.html');
		$tpl->defineDynamicBlock('row');
		$pencid = $this->get_var('pencid','');
		$note = $this->get_var('penc_note','');
		
		if($pencid != '')
		{
			$sql_d = "SELECT to_char(a.penc_date, 'DD-MM-YYYY') as penc_date
								, to_char(a.create_time, 'DD-MM-YYYY') as create_time
								, get_name(penc_by) as admin, a.penc_note
								, c.kode_pengajuan, b.detailnote, b.penc_amount,c.pengid
                ,a.coaid
								FROM adv_pencairan a, adv_pencairan_detail b, adv_pengajuan c
								WHERE a.pencid=b.pencid AND b.pengid=c.pengid AND a.pencid=$pencid";
			$rs_d = $base->dbQuery($sql_d);

      $coaid = $rs->fields['coaid'];
			
			while(!$rs_d->EOF)
			{
				$date 		= $rs_d->fields['penc_date'];
				$edate 		= $rs_d->fields['create_time'];
				$admin 		= $rs_d->fields['admin'];
				$note 		= $rs_d->fields['penc_note'];
				$pengid[] 	= $rs_d->fields['pengid'];
				$desc[] = $rs_d->fields['detailnote'];
				$amount[] = $rs_d->fields['penc_amount'];
				++$numline;
				$rs_d->moveNext();
			}
			$disdate = "disabled";
			$disnote = "disabled";
			$dispengid = "disabled";
			$disdesc = "disabled";
			$disamount = "disabled";
			$tpl->defineDynamicBlock('add');
			$tpl->assign('add',"");

		}
		else
		{
			$date = $this->get_var('date',date("d-m-Y"));
			$edate = date("d-m-Y");
			$note = $this->get_var('penc_note');
			$admin = $_SESSION['userdata']->real_name;
			$pengid = $this->get_var('pengid',array());
			$desc = $this->get_var('detailnote', array());
			$amount = $this->get_var('amount',array());
			$disdate = "";
			$disnote = "";
			$dispengid = "";
			$disdesc = "";
			$disamount = "";

      $coaid = $this->get_var('coaid');
		}

    $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa a WHERE a.allow_post='t' AND a.is_valid='t' AND a.default_account='B_ASSET_ACCT'";
    $rs = $base->dbquery($sql);
    $coa = $rs->getMenu2('coaid',$coaid,false);
    $tpl->Assign('COA',$coa);
		
		$tamount = 0;
		
		if ($numline == 0) $numline = 1;
    if ($this->get_var('real_addline') != '') $numline += 1;

		for($i=0; $i<$numline; $i++)
		{
			$pengid[$i] = ($pengid[$i]=='')?0:$pengid[$i];
			#$pengaju[$i] = $base->dbGetOne("select get_name(pengaju) ||' ['||pengaju||']' as pengaju from adv_pengajuan where pengid=".$pengid[$i]); 
			$sql = "SELECT a.pengid, a.description, to_char(a.date, 'Dy DD, Mon YYYY') as date
										 , get_name(a.pengaju) ||' ['||pengaju||']' as pengaju
										 , a.amount
										 , a.amount-COALESCE(sum(c.penc_amount),0) as sisa
							FROM adv_pengajuan a
									 LEFT JOIN adv_pencairan_detail c ON c.pengid=a.pengid
									 LEFT JOIN adv_pencairan b ON b.pencid=c.pencid
							WHERE (a.status=4 OR a.status=5) AND a.pengid=$pengid[$i]
							GROUP BY a.pengid,a.date,a.pengaju,a.amount,a.description
							";
			$rs = $base->dbQuery($sql);
			
			$tamount += intval($amount[$i]);
			$tpl->assignDynamic('row', array(
				'PENDID'	=>	$i,
				'VPENGAJU'	=>	$rs->fields['pengaju'],
				'VPENGID'	=>	($pengid[$i]!=0)?$pengid[$i]:'',
				'VPENGDESC'	=>	$rs->fields['description'],
				'DESC'		=>	$desc[$i],
				'AMOUNT'	=>	($amount[$i]) ? $amount[$i] : $rs->fields['sisa'],
				'SISA'		=>	$rs->fields['sisa'],
				'TGL_PENGAJUAN'	=>	($rs->fields['date']!='')?'['.$rs->fields['date'].']':'',
				'DISPENGID'	=>	$dispengid,
				'DISDESC'		=>	$disdesc,
				'DISAMOUNT'	=>	$disamount,
			));
			
			$tpl->parseConcatDynamic('row');
		}
		
		$tpl->assign(array(
			'EDATE'		=>	$date,
			'DATE'		=>	$edate,
			'ADMIN'		=>	$admin,
			'NOTE'		=>	$note,
			'NUMLINE'	=>	$numline,
			'CMD'			=>	'submission_proses',
			'TAMOUNT'	=>	$tamount,
			'DISDATE'	=>	$disdate,
			'DISNOTE'	=>	$disnote,
			'SID'			=>	MYSID,
			
			'TITLE'	 		=> $base->getLang('PENGAJUAN PENCAIRAN'),
			'Date'	 		=> $base->getLang('Tanggal'),
			'Note'	 		=> $base->getLang('Catatan'),
			'Submission'	=> $base->getLang('Pengajuan'),
			'Description'	=> $base->getLang('Keterangan'),
			'Amount'	 	=> $base->getLang('Nominal'),
		));
		
		$this->tpl = $tpl;
		
		
	}/*}}}*/
	
	function sub_submission_proses_act($base)/*{{{*/
	{
		#print_r($this->P);die();
		//$base->db->debug = true;
		
		$date 		= $this->get_var('date', date("d-m-Y"));
		$pengid 	= $this->get_var('pengid',array());
		$amount 	= $this->get_var('amount', array());
		$detailnote = $this->get_var('detailnote', array());
   	 	$coaid 		= $this->get_var('coaid',0);
		
		$sqlc = "SELECT a.pengid
				FROM adv_pengajuan a
					LEFT JOIN adv_pencairan_detail c ON c.pengid=a.pengid
					LEFT JOIN adv_pencairan b ON b.pencid=c.pencid
				WHERE (a.status=4 OR a.status=5)
				GROUP BY a.pengid, a.amount
				HAVING a.amount-COALESCE(sum(c.penc_amount),0) > 0";
		$rsc = $base->dbQuery($sqlc);
		while(!$rsc->EOF)
		{
			$list_pengid[] = $rsc->fields['pengid'];
			$rsc->moveNext();
		}
		
		foreach($pengid as $key => $val)
		{
			if($val != '')
			{
				if(!in_array($val,$list_pengid))
				{
					$baris = $key + 1;
					$err[] = "Baris " . $baris . " = ".$val;
				}
			}
		}
		
		if(count($err)>0)
		{
			$show_err = implode("\\n",$err);
			die('<script language="javascript">window.alert("Input Error: Kode Submission Tidak Ada Dalam Daftar Pengajuan\n'.$show_err.'"); 
			window.history.back(-1);</script>');
		}
		
		$sql1 = "SELECT * FROM adv_pencairan WHERE 1=2";
		$rs1 = $base->dbQuery($sql1);
		
		$pencid = $base->dbGetOne("SELECT NEXTVAL('adv_pencairan_pencid_seq')");
		$rec1['pencid']		= $pencid;
		$rec1['penc_code'] 	= $base->dbGetOne("SELECT get_next_kode_pencairan()");//$this->get_var('penc_code');
		$rec1['penc_date'] 	= $date;
		$rec1['penc_by']	= $_SESSION['userdata']->pid;
		$rec1['penc_note']	= $this->get_var('penc_note', '');
		$sqli[] = $base->db->getInsertSql($rs1,$rec1);
		
		$sql2 = "SELECT * FROM adv_pencairan_detail WHERE 1=2";
		$rs2 = $base->dbQuery($sql2);
		
		foreach($pengid as $k => $v)
		{
			if($v > 0)
			{
				$rec2[$k]['pencid']	=	$pencid;
				$rec2[$k]['pengid'] = $v;
				$rec2[$k]['penc_amount'] = $amount[$k];
				$rec2[$k]['detailnote'] = $detailnote[$k];
				$sqli[] = $base->db->getInsertSql($rs2,$rec2[$k]);
				
				//update status di pengajuan menjadi 5 (approve sudah dicairkan)
				if($base->dbGetOne("SELECT status FROM adv_pengajuan WHERE pengid=$v")!=5)
				{
					$sql3 = "SELECT status FROM adv_pengajuan WHERE pengid=$v";
					$rs3 = $base->dbQuery($sql3);
					$rec3[$k]['status'] = 5;
					$sqli[] = $base->db->getUpdateSql($rs3,$rec3[$k]);
				}
			}
		}

		//PAU: PENTING. DI UPDATE UNTUK AKTIFKAN TRIGGER
		$sqli[] = "UPDATE adv_pencairan SET coaid=$coaid WHERE pencid=$pencid";
		$base->db->begintrans();
		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if (!$ok)
			{ 
				$base->db->rollbacktrans();
				$this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);	 
				break;
			}
		}
		if($base->db->debug==true){
			$base->db->RollbackTrans();
            $this->page_msg = $base->getLang('DEBUG : ') . $sql . ' ' . $base->db->errormsg();
			die();
		}
		if($ok)
		{
			$base->db->committrans();
			die("<script language='javascript'>window.location.replace('?mod=advanced&cmd=pencairan&".MYSID."');</script>");
		}
	}/*}}}*/
	
	function sub_pengaju_list_autogen($base)/*{{{*/
	{
		loadclass('modules.autogen');
		$pendid = $this->get_var('pendid',0);
    	$tpl = $base->_get_tpl('one_var.html');
		$tpl->assign('ONE','<div id="ContentPop"><div id="tableIn">');$tpl->parseConcat();
		#$base->db->debug = true;
		$sql = "SELECT a.kode_pengajuan as kode, to_char(a.date, 'Dy DD, Mon YYYY') as date
									 , get_name(a.pengaju) ||' ['|| pengaju ||']' as pengaju
									 , format_money(a.amount) as amount
									 , format_money(a.amount-COALESCE(sum(c.penc_amount),0)) as sisa, a.pengid
						FROM adv_pengajuan a
								 LEFT JOIN adv_pencairan_detail c ON c.pengid=a.pengid
								 LEFT JOIN adv_pencairan b ON b.pencid=c.pencid
						WHERE (a.status=4 OR a.status=5) {OWHERE}
						GROUP BY a.pengid,a.date,a.pengaju,a.amount,a.kode_pengajuan
						HAVING a.amount-COALESCE(sum(c.penc_amount),0) > 0
						ORDER BY a.date";
			#echo $sql;			
		$ag = new autogen($base,'dummy');
		$ag->sub_preprocess($base,'popup_tmp','list');
		$ag->modval['list']['title'] = "List Pengaju";
		$ag->modval['list']['sql'] = $sql;
		$ag->modval['list']['gridHeader'] = "f[]=Kode&f[]=Tanggal Pengajuan&f[]=Pengaju&f[]=Jumlah&f[]=Belum Dicairkan";
		$ag->modval['list']['row_pkey'] = "f[]=pengid";
		$ag->modval['list']['row_cmds'] = "f[]=<input type='button' class='button' value='SELECT' onClick='window.opener.MWJ_findObj(\"pengid[$pendid]\").value=\"{PKID}\";test=\"mod=\";window.opener.checkMulti(\"pengid[$pendid]\");window.opener.document.frm.submit(); window.close();'>";
		//$ag->modval['list']['search_fields'] = "f[a.date]=Tanggal(yyyy-mm-dd)&f[get_name(a.pengaju)]=Pengaju&f[kode_pengajuan]=Kode";
        $ag->modval['list']['search_fields'] = "f[get_name(a.pengaju)]=Pengaju&f[kode_pengajuan]=Kode";        
		#window.opener.MWJ_findObj("coacode_detail[0]").value="111100";test="mod=";window.opener.document.frm.submit();window.close();
		$ag->do_list($base);
		$tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
		$tpl->assign('ONE','</div></div>');$tpl->parseConcat();
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_pengaju_list($base)/*{{{*/
	{
		$pendid = $this->get_var('pendid',0);
		$nama = $this->get_var('nama');
		$kode	= $this->get_var('kode');
		$row = $this->get_var('row');
		$stgl_order = $this->get_var('stanggal_order',date('d-m-Y'));
		$etgl_order = $this->get_var('etanggal_order',date('d-m-Y'));
		$tpl = $base->_get_tpl('pengaju_list.html');
		$tpl ->defineDynamicBlock('row');
		
		if($nama !='')
		{ 
			$addsql = " AND LOWER(get_name(a.pengaju)) LIKE '%$nama%' ";
		}
		
		if($kode != '')
		{
			$addsql .= " AND LOWER(kode_pengajuan) LIKE '%$kode%' ";
		}
		
		$sql = "SELECT a.kode_pengajuan as kode, to_char(a.date, 'Dy DD, Mon YYYY') as date
									 , get_name(a.pengaju) ||' ['|| pengaju ||']' as pengaju
									 , format_money(a.amount) as amount
									 , format_money(a.amount-COALESCE(sum(c.penc_amount),0)) as sisa, a.pengid
						FROM adv_pengajuan a
								 LEFT JOIN adv_pencairan_detail c ON c.pengid=a.pengid
								 LEFT JOIN adv_pencairan b ON b.pencid=c.pencid
						WHERE (a.status=4 OR a.status=5) $addsql AND DATE(a.date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  
						GROUP BY a.pengid,a.date,a.pengaju,a.amount,a.kode_pengajuan
						HAVING a.amount-COALESCE(sum(c.penc_amount),0) > 0
						ORDER BY a.date";
		
		
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
		$l = "";
		$links = $p->getlinks("all", "on");
			#print_r($links);
			for ($y = 0; $y < count($links); $y++)
			{
					$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);

		
		if($rs->EOF)
		{
			$tpl->assignDynamic('row',array(
					'VNO'				=> '',
					'VKODE'				=> '',
					'VTGL'				=> '',
					'VPENGAJU'			=> '',
					'VJUMLAH'			=> '',
					'VBELUM_DICAIRKAN'	=> '',
					'VFUNGSI'			=> '',
			));
		}
		$i=1;
		while(!$rs->EOF){
			$tpl->assignDynamic('row',array(
					'VNO'				=> ((($base->kcfg['maxnum'])*$row)+$i),
					'VKODE'				=> $rs->fields['kode'],
					'VTGL'				=> $rs->fields['date'],
					'VPENGAJU'			=> $rs->fields['pengaju'],
					'VJUMLAH'			=> $rs->fields['amount'],
					'VBELUM_DICAIRKAN'	=> $rs->fields['sisa'],
					'VFUNGSI'			=> "<input type='button' class='button btn' value='SELECT' onClick='window.opener.MWJ_findObj(\"pengid[$pendid]\").value=\"".$rs->fields['pengid']."\";test=\"mod=\";window.opener.checkMulti(\"pengid[$pendid]\");window.opener.document.frm.submit(); window.close();'>",
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$i++;
		}	
		
		$tpl->assign(array(
			'TITLE_PENJAMIN_LIST'		=> $base->getLang('List Pengaju'),
			'VMOD'						=> 'advanced_noheader',
			'VCMD'						=> 'pengaju_list',
			'VPENDID'					=> $pendid,
			'pengaju'					=> $base->getLang('Pengaju'),
			'VPENGAJU'					=> $nama,
			'kode'						=> $base->getLang('Kode'),
			'VKODE'						=> $kode,
			'tanggal'					=> $base->getLang('Tanggal'),
			'SDATE'						=> $stgl_order,
			'EDATE'						=> $etgl_order,
			'CARI'						=> $base->getLang('Cari'),
			'NO'						=> $base->getLang('No'),
			'KODE'						=> $base->getLang('Kode'),
			'TGL'						=> $base->getLang('Tanggal'),
			'PENGAJU'					=> $base->getLang('Pengaju'),
			'JUMLAH'					=> $base->getLang('Jumlah'),
			'BELUM_DICAIRKAN'			=> $base->getLang('Belum Dicairkan'),
	));
			#echo $sql;			
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_settlement_list($base)/*{{{*/
	{
		loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
		
		$urladd = "?mod=advanced&cmd=settlement_add";
    #$key = strtolower($this->get_var('key'));
		$sql = "SELECT to_char(a.date, 'Dy DD, Mon YYYY') as date
									 , get_name(a.pengaju) as pengaju
									 , format_money(a.amount) as amount
									 , format_money(a.amount-COALESCE(sum(c.penc_amount),0)) as sisa
									 , a.pengid
						FROM adv_pengajuan a
								 LEFT JOIN adv_pencairan_detail c ON c.pengid=a.pengid
								 LEFT JOIN adv_pencairan b ON b.pencid=c.pencid
						WHERE a.status=4 {OWHERE}
						GROUP BY a.pengid,a.date,a.pengaju,a.amount
						HAVING a.amount-COALESCE(sum(c.penc_amount),0) > 0
						ORDER BY a.date DESC";
   
		//hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_fa','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    #$ag->modval['list']['orderby'] = "f[date]";
		$ag->modval['list']['row_pkey'] = "f[]=pengid";
		$ag->modval['list']['add_title'] = "Add Settlement";
		$aq->modval['list']['add_url'] = "?mod=advanced&cmd=settlement_add";
		$ag->modval['list']['gridHeader'] = "f[]={Tanggal}&f[]={Pengaju}&f[]={Jumlah}&f[]={Sisa}";
    $ag->modval['list']['title'] = "{To be Process}";
		$ag->modval['list']['search_fields'] = "f[get_name(pengaju)]=Pengaju&f[date]=Tanggal(yyyy-mm-dd)";
		#$ag->modval['list']['search_date_range'] = "f[startdate]=y";
    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
    
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_advance_aging($base)/*{{{*/
	{
		//$base->db->debug = true;
		$os = ($this->P == NULL) ? 'checked' : $this->get_var('os');
		$sdate = $this->get_var('sdate', date('d-m-Y'));
		$sd = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $sdate, $regs) ?
		"{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-01'));
		
		$xls = ($this->get_var('xls','')=="")? false: true;
		if ($xls)
		{
			$tpl  = $base->_get_tpl('advance_aging_excel.html');    
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; '.'filename=aging_advance_'.$sdate.'-'.$edate.'.xls');
		}
		else
			$tpl  = $base->_get_tpl('advance_aging.html');
		
		$tplr =& $tpl->defineDynamicBlock('row');
    $tpld =& $tplr->defineDynamicBlock('row_d');
		
		$pengaju_v = $this->get_var('pengaju');
		$dept_v = $this->get_var('dept');
		
		$sq_pengaju = "SELECT DISTINCT get_name(pengaju), pengaju
							FROM adv_pengajuan"; 
		$rs_pengaju = $base->dbQuery($sq_pengaju);

		$sq_dept = "SELECT DISTINCT name_formal, did
							FROM department"; 
		$rs_dept = $base->dbQuery($sq_dept);
		
		
		/*$sql = "SELECT d.pengid,d.pengaju, get_name(d.pengaju) as name, to_char(c.penc_date, 'DD-Mon-YYYY') as penc_date
									 , c.pencid, c.penc_code,b.pendid, b.penc_amount
									 , COALESCE(SUM(a.ptjd_amount),0) as ptj_amount
									 --, COALESCE(MAX(e.ptj_date)) as ptj_date
									 , (DATE(COALESCE(MAX(e.ptj_date)))-DATE(c.penc_date)) as up
						FROM adv_pertanggungjawaban_d a, adv_pencairan_detail b,
								 adv_pencairan c, adv_pengajuan d , adv_pertanggungjawaban e
						WHERE a.pendid=b.pendid AND d.pengid=b.pengid
									AND c.pencid=b.pencid AND e.ptjid=a.ptjid
									AND c.penc_date <= '$sd' ";
		$sql .= ($pengaju_v != '')? "	AND d.pengaju='$pengaju_v'":"";
		$sql .= " GROUP BY d.pengaju,c.penc_date,c.pencid,b.pendid,b.penc_amount,c.penc_code,d.pengid";*/
		
		$sql = "SELECT c.pengid, c.pengaju, get_name(c.pengaju) as name, to_char(b.penc_date,  'DD-Mon-YYYY') as penc_date
									 , b.pencid, b.penc_code, a.pendid, a.penc_amount
									 , COALESCE(SUM(d.ptjd_amount),0) as ptj_amount
									 , (DATE(COALESCE(MAX(e.ptj_date)))-DATE(b.penc_date)) as up
									 , c.description as ketaju, f.name_formal
						FROM adv_pencairan_detail a
								 LEFT JOIN adv_pertanggungjawaban_d d ON d.pendid=a.pendid
								 LEFT JOIN adv_pertanggungjawaban e ON e.ptjid=d.ptjid
								 JOIN adv_pencairan b ON  a.pencid=b.pencid
								 JOIN adv_pengajuan c ON a.pengid=c.pengid
								 LEFT JOIN department f ON c.did=f.did
						WHERE  1=1
									AND DATE(b.penc_date) <= '".$sd."' ";
		$sql .= ($pengaju_v != '')? "	AND c.pengaju='".$pengaju_v."'":"";
		$sql .= ($dept_v != '')? "	AND c.did='".$dept_v."'":"";
		$sql .= " GROUP BY c.pengaju, b.penc_date, b.pencid, a.pendid, a.penc_amount, b.penc_code, c.pengid,c.description,f.name_formal";
		$sql .= ($os != '')? " HAVING (a.penc_amount - COALESCE(SUM(d.ptjd_amount),0)) > 0 " : "";
		$sql .= "	ORDER BY name, penc_date";
		
		$rs = $base->dbQuery($sql);
		#echo $sql;
		$no = 0;
    $total = array(0,0,0,0);
    
    $ada = false;
    while(!$rs->EOF)
    {
      $pengaju = $rs->fields['pengaju'];
      $name = $rs->fields['name'];
			$pengid = $rs->fields['pengid'];
      $jml  = array(0,0,0,0);
      $detail = false;      
      //while(!$rs->EOF && $pengaju==$rs->fields['pengaju'] && $pengid==$rs->fields['pengid'])
			while(!$rs->EOF && $pengaju==$rs->fields['pengaju'])
      {

        if (round($rs->fields['penc_amount']) == 0)
        {
          $rs->moveNext();
          continue;
        }
/*				if($os != '')
				{
					if($rs->fields['penc_amount'] - $rs->fields['ptj_amount'] == 0)
					{
						$rs->moveNext();
          	continue;
					}
				}
*/        
        $ada = true;
        $up0 = $up1 = $up2 = $up3 = $up4 = '';
        $up  = $rs->fields['up']=='00:00:00' ? 0 : 
          trim($rs->fields['up'], ' days');
        
		# jika "Show Outstanding Only ?" di checklist
				if($os)
				{
					$rs->fields['penc_amount'] = $rs->fields['penc_amount'] - $rs->fields['ptj_amount'];
				}
				else
				{
					$rs->fields['penc_amount'] = $rs->fields['penc_amount'];
				}
		
        if ($up<=0) $up0 =  $rs->fields['penc_amount'];
        elseif ($up<16) $up1 = $rs->fields['penc_amount'];
        elseif ($up<31) $up2 =  $rs->fields['penc_amount'];
        elseif ($up<61) $up3 =  $rs->fields['penc_amount'];
        else $up4 =  $rs->fields['penc_amount'];
				
				
			
        $tplr->assignDynamic('row_d', array(
          'no'      => ++$i,
          'vpengaju'  => $rs->fields['name'],
          'vdept'  	=> $rs->fields['name_formal'],
		  'vketaju'	 => $rs->fields['ketaju'],
          'penc_code'=> $rs->fields['penc_code'],
          'penc_date'  => $rs->fields['penc_date'],
          'myamount'=> ($xls)?$rs->fields['penc_amount']:$this->format_money($base,$rs->fields['penc_amount']),
          
          'up0'     => ($xls)?$up0:$this->format_money($base,$up0),          
          'up1'     => ($xls)?$up1:$this->format_money($base,$up1),
          'up2'     => ($xls)?$up2:$this->format_money($base,$up2),
          'up3'     => ($xls)?$up3:$this->format_money($base,$up3),
          'up4'     => ($xls)?$up4:$this->format_money($base,$up4)
        ));
        $jml[0] += $rs->fields['penc_amount'];
        $jml[1] += $up1;
        $jml[2] += $up2;
        $jml[3] += $up3;
        $jml[4] += $up4;
        
        $jml[5] += $up0;
				
        $rs->moveNext();
        $tplr->parseConcatDynamic('row_d');
				$detail = true;
      }
			
			if(!$detail)
        continue;
			
      $total[0] += $jml[0];
      $total[1] += $jml[1];
      $total[2] += $jml[2];
      $total[3] += $jml[3];
      $total[4] += $jml[4];
      $total[5] += $jml[5];

            
      $tpl->assignDynamic('row', array(
        'vpengaju'      => $name,
        'jml_myamount'=> ($xls)?$jml[0]:$this->format_money($base,$jml[0]),
        'jml_up0'     => ($xls)?$jml[5]:$this->format_money($base,$jml[5]),        
        'jml_up1'     => ($xls)?$jml[1]:$this->format_money($base,$jml[1]),
        'jml_up2'     => ($xls)?$jml[2]:$this->format_money($base,$jml[2]),
        'jml_up3'     => ($xls)?$jml[3]:$this->format_money($base,$jml[3]),
        'jml_up4'     => ($xls)?$jml[4]:$this->format_money($base,$jml[4])
      ));
      $tpl->parseConcatDynamic('row');
      $tpld->emptyParsedPage();
    }
		
		if (!$ada)
        $tpl->assign('row','');
			
		$tpl->assign(array(
			'pengaju'			=>	$rs_pengaju->getMenu2('pengaju',$pengaju_v,true, false, 0, 'class="textbox"'),
			'dept'			=>	$rs_dept->getMenu2('dept',$dept_v,true, false, 0, 'class="textbox"'),
			'sdate'				=>	$sdate,
			'ttl_myamount'=> ($xls)?$total[0]:$this->format_money($base,$total[0]),
      'ttl_up1'     => ($xls)?$total[1]:$this->format_money($base,$total[1]),
      'ttl_up2'     => ($xls)?$total[2]:$this->format_money($base,$total[2]),
      'ttl_up3'     => ($xls)?$total[3]:$this->format_money($base,$total[3]),
      'ttl_up4'     => ($xls)?$total[4]:$this->format_money($base,$total[4]),
      'ttl_up0'     => ($xls)?$total[5]:$this->format_money($base,$total[5]),
			'PERTGL'      => "'{$sdate}'",
			'OS'					=>	($os == '') ? '' : 'checked',
			'SID'					=>	MYSID,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_advance_report($base)/*{{{*/
	{		
		$os = $this->get_var('os');
		$sdate = $this->get_var('sdate', date('01-m-Y'));
    $sd = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $sdate, $regs) ?
      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-01'));
		
		$edate = $this->get_var('edate', date('d-m-Y'));
    $ed = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $edate, $regs) ?
      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-d'));

		$xls = ($this->get_var('xls','')=="")? false: true;
		if ($xls)
    {
      $tpl  = $base->_get_tpl('advance_settlement_report_excel.html');    
      header('content-type: application/vnd.ms-excel');
      // header('Content-Disposition: attachment; '.'filename=advance_settlement_report_'.$sdate.'-'.$edate.'.xls');
      header('Content-Disposition: attachment; '.'filename=advance_settlement_report_s/d'.$edate.'.xls');
    }
		else
			$tpl  = $base->_get_tpl('advance_settlement_report.html');
		
		$tplr =& $tpl->defineDynamicBlock('row');
    $tpld =& $tplr->defineDynamicBlock('row_d');
		
		$pengaju_v = $this->get_var('pengaju');
		
		$sq_pengaju = "SELECT DISTINCT get_name(pengaju), pengaju
							FROM adv_pengajuan 
							WHERE status=5"; 
		$rs_pengaju = $base->dbQuery($sq_pengaju);
		
		$sql = "SELECT a.* FROM(
							(SELECT a.pengid, c.pengaju, get_name(c.pengaju) as name, b.penc_code, null as ptj_code
								, b.penc_note as deskripsi
								, to_char(b.penc_date, 'DD-Mon-YYYY') as tanggal,b.penc_date as tanggal2,  a.penc_amount as amount
							FROM adv_pencairan_detail a, adv_pencairan b, adv_pengajuan c
							WHERE a.pengid=c.pengid AND b.pencid=a.pencid
								AND DATE(b.penc_date) BETWEEN '$sd' AND '$ed' ";
		$sql .= ($pengaju_v != '')? "	AND c.pengaju='$pengaju_v')":")";
		$sql .= " UNION ALL
							(SELECT b.pengid, c.pengaju, get_name(c.pengaju) as name, e.penc_code, d.ptj_code as ptj_code
								, a.ptjd_desc as deskripsi
								, to_char(d.ptj_date, 'DD-Mon-YYYY') as tanggal, d.ptj_date as tanggal2, -a.ptjd_amount as amount
							FROM adv_pertanggungjawaban_d a, adv_pencairan_detail b, adv_pengajuan c
								, adv_pertanggungjawaban d, adv_pencairan e
							WHERE a.pendid=b.pendid AND b.pengid=c.pengid AND d.ptjid=a.ptjid AND e.pencid=b.pencid 
								--AND DATE(e.penc_date) BETWEEN '$sd' AND '$ed' 
								AND DATE(e.penc_date) <= '$ed'";
		$sql .= ($pengaju_v != '')? "	AND c.pengaju='$pengaju_v')":")";
		$sql .= " ) a, v_advance b
						WHERE a.pengid=b.pengid";
		$sql .= ($os != '')? " AND b.amount > 0":"";
		$sql .= " ORDER BY a.pengid,a.penc_code,a.name,a.tanggal2";
		
		$rs = $base->dbQuery($sql);
		#echo $sql;
		$no = 0;
    
    $ada = false;
    while(!$rs->EOF)
    {
      $pengaju = $rs->fields['pengaju'];
      $name = $rs->fields['name'];
			$pengid=$rs->fields['pengid'];
      $saldo = 0;
			$ttl_amount  = 0;
      $detail = false;      
      while(!$rs->EOF && $pengaju==$rs->fields['pengaju'] && $pengid==$rs->fields['pengid'])
      {
        if (round($rs->fields['amount']) == 0)
        {
          $rs->moveNext();
          continue;
        }
        
        $ada = true;
        
        $amount = $rs->fields['amount'];
				$saldo += $amount;
				$ttl_amount +=  $amount;
				
        $tplr->assignDynamic('row_d', array(
          'no'      	=> ++$i,
					'vkode'			=>	$rs->fields['penc_code'],
          'vpengaju'  => ($rs->fields['ptj_code'] != '')?'settlement '.$rs->fields['name']:$rs->fields['name'],
					#'align_pengaju'	=>	'right':'left',
          'ref_text'	=> $rs->fields['deskripsi'],
          'mydate'  	=> $rs->fields['tanggal'],
					'saldo'			=>	($xls)?$saldo:$this->format_money($base,$saldo),
          'myamount'	=> ($xls)?$amount:$this->format_money($base,$amount),	
        ));
        
				
        $rs->moveNext();
        $tplr->parseConcatDynamic('row_d');
				$detail = true;
      }
			
			if(!$detail)
        continue;
			
            
      $tpl->assignDynamic('row', array(
        'vpengaju'      =>	$name,
				'jml_myamount'	=>	($xls)?$ttl_amount:$this->format_money($base,$ttl_amount),
        'jml_saldo'			=>	($xls)?$saldo:$this->format_money($base,$saldo),
      ));
			
      $tpl->parseConcatDynamic('row');
      $tpld->emptyParsedPage();
    }
		
		if (!$ada)
        $tpl->assign('row','');
		
		
		$tpl->assign(array(
			'pengaju'			=>	$rs_pengaju->getMenu2('pengaju',$pengaju_v,true, false, 0, 'class="textbox"'),
			'sdate'				=>	$sdate,
			'edate'				=>	$edate,
			'PERTGL'      => "'{$sdate}'",
			'OS'					=>	($os != '')? 'checked':'',
			'SID'					=>	MYSID,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_submission_list($base)/*{{{*/
	{
		//$base->db->debug = true;
		//echo "<pre>";print_r($this->P);echo "</pre>";
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Advance_pengajuan'.$row.'.xls');
			$tpl = $base->_get_tpl('advanced_pengajuan_list_excel.html');
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS', $css);
		}else{
			$tpl = $base->_get_tpl('advanced_pengajuan_list.html');
		}
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;

		$start	= $this->get_var('tgl1',date('01-m-Y'));
		$end	= $this->get_var('tgl2',date('d-m-Y'));
		$spengaju		= $this->get_var('pengaju');
		$sketerangan	= $this->get_var('keterangan');
		$stcair			= $this->get_var('tcair');
		if($stcair!='') $atcair[$stcair] = 'selected="selected"';
		$sjcair			= $this->get_var('jcair','=');
		if($sjcair!='') $ajcair[$sjcair] = 'selected="selected"';
		$sbcair			= $this->get_var('bcair');
		$sstatus		= $this->get_var('status');
		if($sstatus!='') $astatus[$sstatus] = 'selected="selected"';
		$mod = $this->get_var('mod');

		$link_excel = "print_no_style.php?mod=advanced_nh&cmd=submission_list";
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			foreach($arr as $k => $v)
			{
				$add_linkexcel .= "&".$k."=".$v;
			}
	  	}
		$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('Excel').'" class="btn btn-default"
		onClick="window.location.replace(\''.$link_excel.'&pengaju='.$spengaju.'&tgl1='.$start.'&tgl2='.$end.'&keterangan='.$sketerangan.'&tcair='.$stcair.'&jcair='.$sjcair.'&bcair='.$sbcair.'&status='.$sstatus.'&is_excel=1\');">
						 ';


	    $sql = "select a.name_real, a.pid
				from person a, emp b
				where a.is_emp='t' AND a.pid = b.pid AND b.is_discharged = 'f'
				ORDER BY lower(a.name_real)";
	    $rs_peg = $base->dbQuery($sql);
			

        $tpl->assign(array(
		'tgl1' 		=> $start,
		'tgl2' 		=> $end,
		'mod'		=> $mod,
		'spengaju'	=> $spengaju,
		'sketerangan'   => $sketerangan,
		'combo_peg'   => $rs_peg->getMenu2('pengaju',$spengaju,true,false,0,'class="textbox" id="pengaju" '),
		'SAVE_TO_EXCEL'	=> $save_to_excel,
		'sbcair'	=> $sbcair,
		'tcair_1'	=> $atcair['jumlah'],
		'tcair_2'	=> $atcair['belumcair'],
		'jcair_1'	=> $ajcair['='],
		'jcair_2'	=> $ajcair['>'],
		'jcair_3'	=> $ajcair['<'],
		'status_1'	=> $astatus['1'],
		'status_2'	=> $astatus['2'],
		'status_3'	=> $astatus['3'],
		'status_4'	=> $astatus['4'],
		'status_5'	=> $astatus['5'],
		'SID'		=> MYSID,
		'judul'		=> $base->getLang('Daftar Permintaan'),
		'no'		=> $base->getLang('No'),
		'kode'		=> $base->getLang('Kode'),
		'pengaju'	=> $base->getLang('Nama Pengaju'),
		'tanggal'	=> $base->getLang('Tanggal'),
		'jumlah'	=> $base->getLang('Jumlah Diajukan'),
		'blm_cair'	=> $base->getLang('Belum Dicairkan'),
		'keterangan'=> $base->getLang('Keterangan'),
		'status'	=> $base->getLang('Status'),
		'periode'	=> $base->getLang('Periode'),
		'tampil'	=> $base->getLang('Tampil'),
		'delete'	=> $base->getLang('Hapus'),
		));
		$urladd = "?mod=".$mod."&cmd=submission_add";


		//filterquery
		$addsql = '';
		if($this->S['userdata']->pid!=1){
			if($this->get_var('mod') == 'depo_advanced'){
		  	$cek_kadiv = $base->dbGetOne("SELECT job FROM person WHERE pid = ".$this->S['userdata']->pid);
        if($cek_kadiv == 'KADIV'){
          $empid = $base->dbGetOne("SELECT empid FROM emp WHERE pid = ".$this->S['userdata']->pid);
          $didnya = $base->dbGetOne("SELECT STRING_AGG(did::text,',') FROM doctor_dept WHERE empid = $empid");
          $addsql .= " AND a.did IN ($didnya)";
        }else{
          $addsql .= " AND (a.pengaju = ".$this->S['userdata']->pid." OR a.create_id = ".$this->S['userdata']->pid." )";
        }
			}
		}

		//if($spengaju!=''){ 	  $addsql .= " AND UPPER(p.name_real) LIKE '%".strtoupper($spengaju)."%' "; }
		if($spengaju!=''){ 	  $addsql .= " AND a.pengaju = $spengaju "; }
		if($sketerangan!=''){ $addsql .= " AND UPPER(a.description) LIKE '%".strtoupper($sketerangan)."%' "; }
		if($sstatus!=''){ 	  $addsql .= " AND a.status = $sstatus "; }
		if($sbcair!=''){
			$addsql .= " AND (COALESCE(a.amount,0) $sjcair $sbcair) ";
		}

		$sql = "SELECT  a.kode_pengajuan as kode, a.description, a.pengid, a.date,
						p.name_real||' ['||a.pengaju ||']' as nmpengaju,
						format_money(COALESCE(a.amount,0)) as totaju,
						format_money(x.totcair) as totcair,
						format_money(COALESCE(a.amount,0) - x.totcair) as totsisa,
						(CASE WHEN a.status = 4 THEN
								'<img border=\"0\" src=\"images/mark4.gif\" title=\"View Detail\" style=\"cursor:pointer;\"
								onclick=\"NewWindow(''print.php?mod=advanced_nh&cmd=pengajuan_detail&pengid='||a.pengid||'''
								,''popup_detail_pengajuan'', 800, 600, ''yes'');\" >'
							WHEN a.status = 5 THEN
								'<img border=\"0\" src=\"images/mark5.gif\" title=\"View Detail\" style=\"cursor:pointer;\"
								onclick=\"NewWindow(''print.php?mod=advanced_nh&cmd=pengajuan_detail&pengid='||a.pengid||'''
								,''popup_detail_pengajuan'', 800, 600, ''yes'');\" >'
							ELSE
							   get_list_status('list_adv',a.status,'{$urladd}&status='||a.status||'&pengid='||a.pengid||'&".MYSID."')
							END) as status,
						(CASE WHEN a.status = 1 THEN 'Rejected'
							WHEN a.status = 2 THEN 'New'
							WHEN a.status = 3 THEN 'Tobe Approved'
							WHEN a.status = 4 THEN 'Approved belum dicairkan'
							WHEN a.status = 5 THEN 'Approved sudah dicairkan'
							ELSE '' END) as status_word, a.status AS status_raw
				FROM adv_pengajuan a
				LEFT JOIN person p ON a.pengaju = p.pid
				LEFT JOIN (SELECT SUM(COALESCE(c.penc_amount,0)) as totcair,c.pengid FROM adv_pencairan_detail c GROUP BY c.pengid) x ON x.pengid=a.pengid
				WHERE date(a.date) BETWEEN date('$start') AND date('$end')
				{$addsql}
				ORDER BY a.date DESC";
		if ($is_excel == 1){
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT','');
		}else{
			if(!empty($this->P)) $arr=$this->P;
			else if(!empty($this->Q)) $arr=$this->Q;
			$p = new TeraNavbar($base,'row');
			$p->show_page_num = false;
			$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
			$l  = "";
			$links = $p->getlinks("all","on");
			if(count($links) > 0){
				for ($y = 0; $y < count($links); $y++){
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			  $tpl->assign('PREVNEXT','');
			}
		}
        if($rs->EOF){
          $tpl->assign('row',"<tr><td colspan='15'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
        }else{
			$no = ($this->get_var('row')*$base->kcfg['maxnum'])+1;
			while (!$rs->EOF)
			{
				$tpl->AssignDynamic('row', array(
				'vno'	   	=> $no++,
				'vkode' 	=> $rs->fields['kode'],
				'vpengaju' 	=> $rs->fields['nmpengaju'],
				'vtanggal'  => $dp->isodate2string($rs->fields['date']),
				'vjumlah'   => ($is_excel == 1) ? round($rs->fields['totaju']) : $rs->fields['totaju'],
				'vblm_cair' => ($is_excel == 1) ? round($rs->fields['totsisa']) : $rs->fields['totsisa'],
				'vketerangan' => $rs->fields['description'],
				'vstatus'   => $rs->fields['status'],
				'vstatus_word'   => $rs->fields['status_word'],
				'vdelete'	=>	'<a href="?mod='.$mod.'&cmd=hapus_pengajuan&pengid='.$rs->fields['pengid'].'&'.MYSID.'" title="Hapus Pencarian"><img border="0" src="images/cancel_admission.gif" alt"Hapus Pencarian"></a>',
				'vurl_print' => "print.php?mod=advanced_nh&cmd=pengajuan_detail&pengid={$rs->fields['pengid']}",
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_submission_list_30nov2020($base)/*{{{*/
	{
		//$base->db->debug = true;
		//echo "<pre>";print_r($this->P);echo "</pre>";
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Advance_pengajuan'.$row.'.xls');
			$tpl = $base->_get_tpl('advanced_pengajuan_list_excel.html');
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS', $css);
		}else{
			$tpl = $base->_get_tpl('advanced_pengajuan_list.html');
		}
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		$start	= $this->get_var('tgl1',date('01-m-Y'));
		$end	= $this->get_var('tgl2',date('d-m-Y'));
		$spengaju		= $this->get_var('pengaju');
		$sketerangan	= $this->get_var('keterangan');
		$stcair			= $this->get_var('tcair');
		if($stcair!='') $atcair[$stcair] = 'selected="selected"';
		$sjcair			= $this->get_var('jcair','=');
		if($sjcair!='') $ajcair[$sjcair] = 'selected="selected"';
		$sbcair			= $this->get_var('bcair');
		$sstatus		= $this->get_var('status');
		if($sstatus!='') $astatus[$sstatus] = 'selected="selected"';
		
		$link_excel = "print_no_style.php?mod=advanced_nh&cmd=submission_list";
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			foreach($arr as $k => $v)
			{
				$add_linkexcel .= "&".$k."=".$v;
			}
	  	}
		$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('Simpan Ke Excel').'" class="btn btn-default" 
		onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						 ';
        $tpl->assign(array(
		'tgl1' 		=> $start,
		'tgl2' 		=> $end,
		'spengaju'	=> $spengaju,
		'sketerangan'   => $sketerangan,
		'SAVE_TO_EXCEL'	=> $save_to_excel,
		'sbcair'	=> $sbcair,
		'tcair_1'	=> $atcair['jumlah'],
		'tcair_2'	=> $atcair['belumcair'],
		'jcair_1'	=> $ajcair['='],
		'jcair_2'	=> $ajcair['>'],
		'jcair_3'	=> $ajcair['<'],
		'status_1'	=> $astatus['1'],
		'status_2'	=> $astatus['2'],
		'status_3'	=> $astatus['3'],
		'status_4'	=> $astatus['4'],
		'status_5'	=> $astatus['5'],
		'SID'		=> MYSID,
		'judul'		=> $base->getLang('Daftar Permintaan'),
		'no'		=> $base->getLang('No'),
		'kode'		=> $base->getLang('Kode'),
		'pengaju'	=> $base->getLang('Nama Pengaju'),
		'tanggal'	=> $base->getLang('Tanggal'),
		'jumlah'	=> $base->getLang('Jumlah Diajukan'),
		'blm_cair'	=> $base->getLang('Belum Dicairkan'),
		'keterangan'=> $base->getLang('Keterangan'),
		'status'	=> $base->getLang('Status'),
		'periode'	=> $base->getLang('Periode'),
		'tampil'	=> $base->getLang('Tampil'),
		'delete'	=> $base->getLang('Hapus'),
		));
		$urladd = "?mod=advanced&cmd=submission_add";
		
		//filterquery
		$addsql = '';
		if($spengaju!=''){ 	  $addsql .= " AND UPPER(p.name_real) LIKE '%".strtoupper($spengaju)."%' "; }
		if($sketerangan!=''){ $addsql .= " AND UPPER(a.description) LIKE '%".strtoupper($sketerangan)."%' "; }
		if($sstatus!=''){ 	  $addsql .= " AND a.status = $sstatus "; }
		if($sbcair!=''){
			$addsql .= " AND (COALESCE(a.amount,0) $sjcair $sbcair) ";
		}
		
		$sql = "SELECT  a.kode_pengajuan as kode, a.description, a.pengid, a.date,
						p.name_real||' ['||a.pengaju ||']' as nmpengaju,
						format_money(COALESCE(a.amount,0)) as totaju,
						format_money(x.totcair) as totcair,
						format_money(COALESCE(a.amount,0) - x.totcair) as totsisa,
						(CASE WHEN a.status = 4 THEN 
								'<img border=\"0\" src=\"images/mark4.gif\" title=\"View Detail\" style=\"cursor:pointer;\"
								onclick=\"NewWindow(''print.php?mod=advanced_nh&cmd=pengajuan_detail&pengid='||a.pengid||'''
								,''popup_detail_pengajuan'', 800, 600, ''yes'');\" >' 
							WHEN a.status = 5 THEN 
								'<img border=\"0\" src=\"images/mark5.gif\" title=\"View Detail\" style=\"cursor:pointer;\"
								onclick=\"NewWindow(''print.php?mod=advanced_nh&cmd=pengajuan_detail&pengid='||a.pengid||'''
								,''popup_detail_pengajuan'', 800, 600, ''yes'');\" >' 
							ELSE 
							   get_list_status('list_adv',a.status,'{$urladd}&status='||a.status||'&pengid='||a.pengid||'&".MYSID."') 
							END) as status,
						(CASE WHEN a.status = 1 THEN 'Rejected' 
							WHEN a.status = 2 THEN 'New' 
							WHEN a.status = 3 THEN 'Tobe Approved' 
							WHEN a.status = 4 THEN 'Approved belum dicairkan' 
							WHEN a.status = 5 THEN 'Approved sudah dicairkan'
							ELSE '' END) as status_word 
				FROM adv_pengajuan a 
				LEFT JOIN person p ON a.pengaju = p.pid 
				LEFT JOIN (SELECT SUM(COALESCE(c.penc_amount,0)) as totcair,c.pengid FROM adv_pencairan_detail c GROUP BY c.pengid) x ON x.pengid=a.pengid
				WHERE date(a.date) BETWEEN date('$start') AND date('$end') 
				{$addsql}
				ORDER BY a.date DESC";
		if ($is_excel == 1){
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT','');
		}else{
			if(!empty($this->P)) $arr=$this->P;
			else if(!empty($this->Q)) $arr=$this->Q;
			$p = new TeraNavbar($base,'row');
			$p->show_page_num = false;
			$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
			$l  = "";
			$links = $p->getlinks("all","on");
			if(count($links) > 0){
				for ($y = 0; $y < count($links); $y++){
					$l .= $links[$y] ."&nbsp;&nbsp;"; 
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			  $tpl->assign('PREVNEXT','');
			}
		}
        if($rs->EOF){
          $tpl->assign('row',"<tr><td colspan='15'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
        }else{
			$no = ($this->get_var('row')*$base->kcfg['maxnum'])+1;
			while (!$rs->EOF)
			{
				$tpl->AssignDynamic('row', array(
				'vno'	   	=> $no++,
				'vkode' 	=> $rs->fields['kode'],
				'vpengaju' 	=> $rs->fields['nmpengaju'],
				'vtanggal'  => $dp->isodate2string($rs->fields['date']),
				'vjumlah'   => $rs->fields['totaju'],
				'vblm_cair' => $rs->fields['totsisa'],
				'vketerangan' => $rs->fields['description'],
				'vstatus'   => $rs->fields['status'],
				'vstatus_word'   => $rs->fields['status_word'],
				'vdelete'	=>	'<a href="?mod=advanced&cmd=hapus_pengajuan&pengid='.$rs->fields['pengid'].'&'.MYSID.'" title="Hapus Pencarian"><img border="0" src="images/cancel_admission.gif" alt"Hapus Pencarian"></a>',
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		$this->tpl = $tpl;
	}/*}}}*/

  function sub_hapus_pengajuan ($base)
  {
    $tpl = $base->_get_tpl('one_var.html');

    $pengid = $this->get_var('pengid'); 
    $mod = $this->get_var('mod');
    if ($pengid == '')
      die("<script language='javascript'>alert('Data tidak bisa di hapus!!');history.back();</script>");
    else
    {
      $pencid = $base->dbGetOne("SELECT pencid FROM adv_pencairan_detail WHERE pengid = ".$pengid);
      if ($pencid == '') {
        $sql = "DELETE FROM adv_pengajuan WHERE pengid = ".$pengid;
        $ok = $base->dbQuery($sql);

        if ($ok)
          die("<script language='javascript'>alert('Data telah dihapus');window.location.replace('?mod=".$mod."&cmd=submission_list&".MYSID."');</script>");
        else
          die("<script language='javascript'>alert('Data gagal dihapus!!');history.back();</script>");
      } else
        die("<script language='javascript'>alert('Data tidak bisa di hapus!!<br>Karens Sudah dibuat Pencairannya!!');history.back();</script>");
    }
  }

	function sub_pengajuan_detail($base)/*{{{*/
	{
		//$base->db->debug = true;
		//echo "<pre>";print_r($this->P);echo "</pre>";
		$tpl = $base->_get_tpl('advanced_pengajuan_detail.html');
		$tpl->defineDynamicBlock('row');
		$pengid = $this->get_var('pengid');
		if(!$pengid) die('Directlink is forbidden');
		$dp = new dateparse;
		//headernya
		$sql = "SELECT a.description as description, a.kode_pengajuan as kode, date(a.date) as date, pp.name_real as nmuser,
					   p.name_real||' ['||a.pengaju ||']' as nmpengaju, format_money(COALESCE(a.amount,0)) as jmlaju
				FROM adv_pengajuan a 
				INNER JOIN person p ON a.pengaju = p.pid 
				INNER JOIN person pp ON a.create_id = pp.pid 
				WHERE a.pengid = $pengid";
		$rs = $base->dbQuery($sql);
		if($rs->EOF){
        	die('No data');
        }else{
			$tpl->assign(array(
			'kodeaju' 	=> $rs->fields['kode'],
			'tglaju'	=> $dp->isodate2string($rs->fields['date']),
			'byaju'		=> $rs->fields['nmuser'],
			'ketaju'	=> $rs->fields['description'],
			'namaaju'	=> $rs->fields['nmpengaju'],
			'jmlaju'	=> $rs->fields['jmlaju'],
			));
			//detail lognya
			$sqld = "SELECT get_name(a.pic_id) as log_by, pl_note, date(pl_time) as pl_time, 
							(CASE WHEN plstatus=1 THEN 'Reject'
								  WHEN plstatus=4 THEN 'Approve' END) as plstatus
                	 FROM adv_pengajuan_log a 
					 WHERE a.pengid=$pengid 
					 ORDER BY pl_time DESC";
			$rsd = $base->dbQuery($sqld);
			$total_row = count($rsd->GetRows());
			$rsd->moveFirst();
			while (!$rsd->EOF)
			{
				$tpl->AssignDynamic('row', array(
				'vtgl'	   	=>  $dp->isodate2string($rsd->fields['pl_time']),
				'vket' 		=> $rsd->fields['pl_note'],
				'voleh' 	=> $rsd->fields['log_by'],
				'vstatus' 	=> $rsd->fields['plstatus'],
				));
				$tpl->parseConcatDynamic('row');
				$rsd->moveNext();
			}

			$tpl->assign(array(
				'DISP_LOG' => ($total_row == 0) ? 'none' : 'block',
			));
		}
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_pencairan($base)/*{{{*/
	{
		//$base->db->debug = true;
		//echo "<pre>";print_r($this->P);echo "</pre>";
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Advance_pencairan'.$row.'.xls');
			$tpl = $base->_get_tpl('advanced_pencairan_list_excel.html');
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS', $css);
		}else{
			$tpl = $base->_get_tpl('advanced_pencairan_list.html');
		}
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		$start	= $this->get_var('tgl1',date('01-m-Y'));
		$end	= $this->get_var('tgl2',date('d-m-Y'));
		$spengaju		= $this->get_var('pengaju');
		$skodecair		= $this->get_var('kodecair');
		$stcair			= $this->get_var('tcair');
		if($stcair!='') $atcair[$stcair] = 'selected="selected"';
		$sjcair			= $this->get_var('jcair','=');
		if($sjcair!='') $ajcair[$sjcair] = 'selected="selected"';
		$sbcair			= $this->get_var('bcair');
		$sstatus		= $this->get_var('status');
		if($sstatus!='') $astatus[$sstatus] = 'selected="selected"';
		
		$link_excel = "print_no_style.php?mod=advanced_nh&cmd=pencairan";
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			foreach($arr as $k => $v)
			{
				$add_linkexcel .= "&".$k."=".$v;
			}
	  	}
		$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('Simpan Ke Excel').'" class="btn btn-default" 
		onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');"> ';
		
		$tpl->assign(array(
		'tgl1' 		=> $start,
		'tgl2' 		=> $end,
		'spengaju'	=> $spengaju,
		'skodecair'	=> $skodecair,
		'sbcair'	=> $sbcair,
		'tcair_1'	=> $atcair['jumlah'],
		'tcair_2'	=> $atcair['jumlahcair'],
		'tcair_3'	=> $atcair['sisacair'],
		'jcair_1'	=> $ajcair['='],
		'jcair_2'	=> $ajcair['>'],
		'jcair_3'	=> $ajcair['<'],
		'status_1'	=> $astatus['1'],
		'status_2'	=> $astatus['2'],
		'status_3'	=> $astatus['3'],
		'SAVE_TO_EXCEL'	=> $save_to_excel,
		
		'SID'		=> MYSID,
		'judul'		=> $base->getLang('Daftar Pencairan'),
		'pengaju'	=> $base->getLang('Nama'),
		'kodecair'	=> $base->getLang('Kode Pencairan'),
		'no'		=> $base->getLang('No'),
		'kode'		=> $base->getLang('Kode'),
		'tglaju'	=> $base->getLang('Tanggal'),
		'nm_pengaju'=> $base->getLang('Nama'),
		'tanggal'	=> $base->getLang('Tanggal'),
		'jumlah_aju'=> $base->getLang('Jumlah Diajukan'),
		'jumlah'	=> $base->getLang('Jumlah Dicairkan'),
		'jumlahx'	=> $base->getLang('Jumlah'),
		'keterangan'=> $base->getLang('Keterangan'),
		'user'		=> $base->getLang('Oleh Petugas'),
		'sisa'		=> $base->getLang('Sisa'),
		'status'	=> $base->getLang('Status'),
		'periode'	=> $base->getLang('Periode Pengajuan'),
		'tampil'	=> $base->getLang('Tampil'),
		'delete'	=> $base->getLang('Hapus'),
		));
		//filterquery
		$addsql = '';
		if($spengaju!=''){ 	  $addsql .= " AND UPPER(p.name_real) LIKE '%".strtoupper($spengaju)."%' "; }
		if($skodecair!=''){   $addsql .= " AND UPPER(c.penc_code) LIKE '%".strtoupper($skodecair)."%' "; }
		if($sstatus!=''){
			switch ($sstatus) {
			   case 1: $addsql .= " AND (COALESCE(a.amount,0) - x.totcair) = 0 ";
			   break;
			
			   case 2: $addsql .= " AND (COALESCE(a.amount,0) - x.totcair) <> 0 ";
			   break;
			
			   case 3: $addsql .= " AND x.totcair IS NULL ";
			   break;
			   
			   default : $addsql .= "";
			   break;
		   }
		}
		if($sbcair!=''){
			if($stcair=='jumlah'){
				$addsql .= " AND COALESCE(a.amount,0) $sjcair $sbcair ";
			}elseif($stcair=='jumlahcair'){
				$addsql .= " AND COALESCE(cd.penc_amount,0) $sjcair $sbcair AND x.totcair IS NOT NULL ";
			}elseif($stcair=='sisacair'){
				$addsql .= " AND (COALESCE(a.amount,0) - x.totcair) $sjcair $sbcair ";
			}
		}
		
		$sql = "SELECT  c.penc_code as kode, cd.detailnote as description, a.pengid, date(c.penc_date) as date, a.date as tglaju,
						p.name_real||' ['||a.pengaju ||']' as nmpengaju,
						pc.name_real as nmuser,
						format_money(COALESCE(a.amount,0)) as totaju,
						format_money(x.totcair) as totcair,c.pencid,cd.pendid,
						format_money(COALESCE(a.amount,0) - x.totcair) as totsisa,
						format_money(COALESCE(cd.penc_amount,0)) as jmlcair,
						get_list_status('list_adv',a.status,'{$urladd}&status='||a.status||'&pengid='||a.pengid||'&".MYSID."') as status,
						(CASE WHEN (COALESCE(a.amount,0) - x.totcair) = 0 THEN '#FFFFFF' 
							WHEN (COALESCE(a.amount,0) - x.totcair) <> 0 THEN '#CCFF66' 
							WHEN  x.totcair IS NULL THEN '#ff5c98' 
							ELSE '' END) as warna,
						(CASE WHEN x.totcair IS NULL THEN '' ELSE
						   '<img border=\"0\" src=\"images/mark4.gif\" title=\"View Detail\" style=\"cursor:pointer;\"
							onclick=\"NewWindow(''print.php?mod=advanced_nh&cmd=pencairan_detail&pencid='||c.pencid||'''
							,''popup_detail_pencairan'', 800, 600, ''yes'');\" >' END) as status
							, gl.gltid
				FROM adv_pengajuan a 
				LEFT JOIN person p ON a.pengaju = p.pid 
				LEFT JOIN (SELECT SUM(COALESCE(c.penc_amount,0)) as totcair,c.pengid FROM adv_pencairan_detail c GROUP BY c.pengid) x ON x.pengid=a.pengid
				LEFT JOIN adv_pencairan_detail cd ON cd.pengid = a.pengid 
				LEFT JOIN adv_pencairan c ON c.pencid = cd.pencid
				LEFT JOIN gl_trans gl ON gl.gttid = 32 AND gl.glstatus = 4 AND gl.reff_id = c.pencid
				LEFT JOIN person pc ON c.penc_by = pc.pid 
				WHERE date(a.date) BETWEEN date('$start') AND date('$end') 
				  AND a.status IN (4,5) -- sudah di aprove pengajuannya
				{$addsql}
				ORDER BY a.pengid DESC";
		if ($is_excel == 1){
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT','');
		}else{
			if(!empty($this->P)) $arr=$this->P;
			else if(!empty($this->Q)) $arr=$this->Q;
			$p = new TeraNavbar($base,'row');
			$p->show_page_num = false;
			$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
			$l  = "";
			$links = $p->getlinks("all","on");
			if(count($links) > 0){
				for ($y = 0; $y < count($links); $y++){
					$l .= $links[$y] ."&nbsp;&nbsp;"; 
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			  $tpl->assign('PREVNEXT','');
			}
		}
        if($rs->EOF){
          $tpl->assign('row',"<tr><td colspan='15'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
        }else{
			$no = ($this->get_var('row')*$base->kcfg['maxnum'])+1;
			$pengid = '';
			while (!$rs->EOF)
			{
				$gltid = $rs->fields['gltid'];
				if($gltid==''){
					$view_journal = '';
					$btn_prn = '';
				}					
				else{
					$view_journal = '<a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$gltid.'&'.MYSID.'" title="View Journal" onclick="NewWindow(this.href,\'journal_pengajuan\',\'900\',\'600\',\'yes\');return false;"><img border="0" src="images/icons/topmenu/akuntansi.png" alt"View Journal"></a>';
					$btn_prn = '<a href="print.php?mod=advanced_noheader&__submenu=1&cmd=print_voucher_advance&print=yes&pengid='.$rs->fields['pengid'].'&gltid='.$gltid.'&'.MYSID.'" onClick="NewWindow(this.href, \'print_detail\', \'800\', \'600\', \'yes\');return false;"><img border="0" src="images/print.gif" title="Print Data"></a>';
				}
				
				$tpl->AssignDynamic('row', array(
				'vno'	   		=> $no++,
				'vnm_pengaju' 	=> ($pengid == $rs->fields['pengid'])? '' : $rs->fields['nmpengaju'],
				'vjumlah_aju' 	=> ($pengid == $rs->fields['pengid'])? '' : $rs->fields['totaju'],
				'vtglaju' 		=> ($pengid == $rs->fields['pengid'])? '' : $dp->isodate2string($rs->fields['tglaju']),
				'vkode' 		=> $rs->fields['kode'],
				'vtanggal'  	=> ($rs->fields['date']=='')? '' : $dp->isodate2string($rs->fields['date']),
				'vjumlah'   	=> ($rs->fields['jmlcair']=='0')? '' : $rs->fields['jmlcair'],
				'vblm_cair' 	=> $rs->fields['totsisa'],
				'vketerangan' 	=> $rs->fields['description'],
				'vuser'   		=> $rs->fields['nmuser'],
				'vsisa'   		=> ($pengid == $rs->fields['pengid'])? '' :$rs->fields['totsisa'],
				'vstatus'   	=> $rs->fields['status'],
				'vstatus_word'  => $rs->fields['status_word'],
				'vjournal'		=> $view_journal,
				'vwarna'		=> $rs->fields['warna'],
				'vpengid'		=> $pengid,
				'vdelete'		=> '<a href="?mod=advanced&cmd=hapus_pencarian&pendid='.$rs->fields['pendid'].'&penc_id='.$rs->fields['pencid'].'&'.MYSID.'" title="Hapus Pencairan"><img border="0" src="images/cancel_admission.gif" alt"Hapus Pencairan"></a>',
				'vprint'        => '&nbsp;'.$btn_prn,	
				));
				$pengid = $rs->fields['pengid'];
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		$this->tpl = $tpl;
	}/*}}}*/

  function sub_hapus_pencarian ($base)
  {
    #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

    $base->db->BeginTrans();

    $tpl = $base->_get_tpl('one_var.html');

    $pencid = $this->get_var('penc_id');
    $pendid = $this->get_var('pendid');
    $tgl1 = $this->get_var('tgl1');
    $tgl2 = $this->get_var('tgl2');

    // script jika pencairan tersebut sudah dibuat pertanggungjawabannya maka data tidak bisa di delete
    if ($pencid != '')
    {
      $ptjid = $base->dbGetOne("SELECT ptjid FROM adv_pencairan_detail a JOIN adv_pertanggungjawaban_d b ON b.pendid = a.pendid WHERE pencid = ".$pencid);
      if ($ptjid != '')
        die("<script language='javascript'>alert('Data tidak bisa di hapus!! Karena telah dibuat pertanggungjawabannya..');history.back();</script>");
    }
    else
      die("<script language='javascript'>alert('Data tidak bisa di hapus!!');history.back();</script>");

    $pid_pengaju = $base->dbGetOne("SELECT c.pid FROM adv_pencairan_detail a, adv_pengajuan b, person c WHERE b.pengid = a.pengid AND c.pid = b.pengaju AND a.pencid = ".$pencid);

    $sql = "SELECT a.pencid, a.penc_date, a.penc_code, a.coaid, b.pengid, b.penc_amount, b.detailnote, b.pendid
        FROM adv_pencairan a, adv_pencairan_detail b
        WHERE b.pencid = a.pencid AND a.pencid = ".$pencid;
    $rs = $base->dbQuery($sql);

    $gltid = $base->dbGetOne("SELECT gltid FROM gl_trans WHERE gttid = 32 AND reff_id = $pencid AND trans_date = '{$rs->fields['penc_date']}'");

    $sqli[] = "INSERT INTO adv_pencairan_cancel (penc_date, penc_code, coaid, pengid, penc_amount, detailnote, pendid, pid, pencid)
          VALUES ('{$rs->fields['penc_date']}', '{$rs->fields['penc_code']}', {$rs->fields['coaid']}, {$rs->fields['pengid']},
            {$rs->fields['penc_amount']}, '{$rs->fields['detailnote']}', {$pendid}, {$pid_pengaju}, {$pencid})";

    $banyak_jurnal = $base->dbGetOne("SELECT COUNT(gltdid) FROM gl_transdetail WHERE gltid = ".$gltid);
    if ($banyak_jurnal >= 3) {
      $amount = $base->dbGetOne("SELECT COALESCE(debet, 0) FROM gl_transdetail WHERE gltid = $gltid AND reff_id = ".$pendid);

      $sqli[] = " UPDATE gl_trans SET is_posted = 'f' WHERE gltid = ".$gltid;
      $sqli[] = " UPDATE gl_transdetail SET credit = credit - $amount WHERE gltid = $gltid AND credit > 0 AND reff_id = ".$pencid; # harus ditambahin credit > 0, karena memungkinkan pencid = pendid
      $sqli[] = " DELETE FROM gl_transdetail WHERE gltid = $gltid AND reff_id = ".$pendid;
      $sqli[] = " UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$gltid;
    }
    else
      $sqli[] = "SELECT reverse_journal_by_gltid($gltid)";

    $sqli[] = "DELETE FROM adv_pencairan_detail WHERE pendid = ".$pendid;

    $ret = $base->array_trans_execute($sqli);

    if ($base->db->debug)
    {
      $base->db->RollbackTrans();
      die('******************************* DEBUG ***************************************');
    }

    if ($ret != '')
        {
            $base->db->RollbackTrans();
            $this->tpl = $base->getMessagePage('Error DB:'.$ret.'<br>'.$base->kcfg['backh']);
            return;
        }
        else
        {
            $base->db->CommitTrans();
        die("<script language='javascript'>window.location.replace('?mod=advanced&cmd=pencairan&tgl1=".$tgl1."&tgl2=".$tgl2."&".MYSID."');</script>");
            return;
        }

    die("<script language='javascript'>window.location.replace('?mod=advanced&cmd=pencairan&tgl1=".$tgl1."&tgl2=".$tgl2."&".MYSID."');</script>");
  }

	function sub_hapus_pencarian_old($base)
	{
		#$base->db->debug=true;
		$base->db->beginTrans();
		
		$pencid=$this->get_var('penc_id');
		$pendid=$this->get_var('pendid');
		$tpl=$base->_get_tpl('one_var.html');
		//script jika pencairan tersebut sudah dibuat pertanggungjawabannya maka data tidak bisa di delete
		if($pencid != '') 
		{
			$ptjid=$base->dbGetOne("SELECT ptjid FROM adv_pencairan_detail a JOIN adv_pertanggungjawaban_d b ON (a.pendid = b.pendid) WHERE pencid = {$pencid}");
			if($ptjid != '')
			{
				die("<script language='javascript'>alert('Data tidak bisa di hapus!! Karena telah dibuat pertanggungjawabannya..');history.back();</script>");
			}
		}
		else
		{
			die("<script language='javascript'>alert('Data tidak bisa di hapus!!');history.back();</script>");
		}
		
		$pid_pengaju = $base->dbGetOne("SELECT c.pid FROM adv_pencairan_detail a,adv_pengajuan b,person c WHERE a.pengid=b.pengid AND b.pengaju=c.pid AND a.pencid={$pencid}");
		
		$rs = $base->dbQuery("SELECT a.pencid,a.penc_date,a.penc_code,a.coaid,b.pengid,b.penc_amount,b.detailnote,b.pendid FROM adv_pencairan a,adv_pencairan_detail b WHERE a.pencid=b.pencid");
		
		$gltid = $base->dbGetOne("SELECT gltid FROM gl_trans WHERE gttid=32 AND reff_id=$pencid AND trans_date = '{$rs->fields['penc_date']}'");
		
		$sqli = "INSERT INTO adv_pencairan_cancel (cpencid,penc_date,penc_code,coaid,pengid,penc_amount,detailnote,pendid,pid) 
					VALUES({$pencid},'{$rs->fields['penc_date']}','{$rs->fields['penc_code']}',{$rs->fields['coaid']},{$rs->fields['pengid']},
					{$rs->fields['penc_amount']},'{$rs->fields['detailnote']}',{$rs->fields['pendid']},{$pid_pengaju})";
		$ok = $base->dbquery($sqli);
		
		$sqli = "SELECT reverse_journal_by_gltid($gltid) ";
		$ok = $base->dbquery($sqli);
		
		$sqli = "DELETE FROM adv_pencairan_detail WHERE pendid=$pendid";
		$ok = $base->dbquery($sqli);
						
		if($base->db->debug==true)
		{
			$base->db->rollBacktrans();
			die('******************************* DEBUG ***************************************');
		}
		
		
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
		   die("<script language='javascript'>window.location.replace('?mod=advanced&cmd=pencairan&".MYSID."');</script>");
           return;
         }
		
		
		die("<script language='javascript'>window.location.replace('?mod=advanced&cmd=pencairan&".MYSID."');</script>");
	}
	
	function sub_pencairan_detail($base)/*{{{*/
	{
		#$base->db->debug = true;
		//echo "<pre>";print_r($this->P);echo "</pre>";
		$tpl = $base->_get_tpl('advanced_pencairan_detail.html');
		$tpl->defineDynamicBlock('row');
		$pencid = $this->get_var('pencid');
		if(!$pencid) die('Directlink is forbidden');
		$dp = new dateparse;
		//headernya
		$sql = "SELECT c.penc_note as description, c.penc_code as kode, date(c.penc_date) as date, pc.name_real as nmuser,
					   gc.coacode ||' '|| gc.coaname as cbcoa 
				FROM adv_pencairan c LEFT JOIN person pc ON c.penc_by = pc.pid 
				LEFT JOIN gl_coa gc ON c.coaid = gc.coaid 
				WHERE c.pencid = $pencid";
		$rs = $base->dbQuery($sql);
		if($rs->EOF){
        	die('No data');
        }else{
			$tpl->assign(array(
			'kodecair' 	=> $rs->fields['kode'],
			'tglcair'	=> $dp->isodate2string($rs->fields['date']),
			'bycair'	=> $rs->fields['nmuser'],
			'ketcair'	=> $rs->fields['description'],
			'cbcair'	=> $rs->fields['cbcoa'],
			));
			
			//detailnya
			$sqld = "SELECT a.kode_pengajuan as kodeaju, p.name_real||' ['||a.pengaju ||']' as nmpengaju, 
							format_money(COALESCE(a.amount,0)) as jmlaju, cd.detailnote as description,
							format_money(COALESCE(cd.penc_amount,0)) as jmlcair
					FROM (select * from adv_pencairan c where c.pencid = $pencid) c 
					INNER JOIN adv_pencairan_detail cd ON c.pencid = cd.pencid
					INNER JOIN adv_pengajuan a ON cd.pengid = a.pengid 
					INNER JOIN person p ON a.pengaju = p.pid
					ORDER BY cd.pendid ASC";
			$rsd = $base->dbQuery($sqld);
			while (!$rsd->EOF)
			{
				$tpl->AssignDynamic('row', array(
				'vkodeaju'	   	=> $rsd->fields['kodeaju'],
				'vnm_pengaju' 	=> $rsd->fields['nmpengaju'],
				'vjmlaju' 		=> $rsd->fields['jmlaju'],
				'vket' 			=> $rsd->fields['description'],
				'vjumlah'		=> $rsd->fields['jmlcair'],
				));
				$tpl->parseConcatDynamic('row');
				$rsd->moveNext();
			}
				
		}
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_settlement_report($base)/*{{{*/
	{
	//	 $base->db->debug = true;
		//echo "<pre>";print_r($this->P);echo "</pre>";
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Advance_settlement'.$row.'.xls');
			$tpl = $base->_get_tpl('advanced_settlement_list_excel.html');
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS', $css);
		}else{
			$tpl = $base->_get_tpl('advanced_settlement_list.html');
		}
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		$start	= $this->get_var('tgl1',date('01-m-Y'));
		$end	= $this->get_var('tgl2',date('d-m-Y'));
		$spengaju		= $this->get_var('pengaju');
		$skodecair		= $this->get_var('kodecair');
		$stcair			= $this->get_var('tcair');
		if($stcair!='') $atcair[$stcair] = 'selected="selected"';
		$sjcair			= $this->get_var('jcair','=');
		if($sjcair!='') $ajcair[$sjcair] = 'selected="selected"';
		$sbcair			= $this->get_var('bcair');
		$sstatus		= $this->get_var('status');
		if($sstatus!='') $astatus[$sstatus] = 'selected="selected"';
		
		$link_excel = "print_no_style.php?mod=advanced_nh&cmd=settlement_report";
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			foreach($arr as $k => $v)
			{
				$add_linkexcel .= "&".$k."=".$v;
			}
	  	}
		$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('Simpan Ke Excel').'" class="btn btn-default" 
		onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');"> ';
		
		$tpl->assign(array(
		'tgl1' 		=> $start,
		'tgl2' 		=> $end,
		'spengaju'	=> $spengaju,
		'skodecair'	=> $skodecair,
		'sbcair'	=> $sbcair,
		'tcair_1'	=> $atcair['jumlah'],
		'tcair_2'	=> $atcair['jumlahcair'],
		'tcair_3'	=> $atcair['sisacair'],
		'jcair_1'	=> $ajcair['='],
		'jcair_2'	=> $ajcair['>'],
		'jcair_3'	=> $ajcair['<'],
		'status_1'	=> $astatus['1'],
		'status_2'	=> $astatus['2'],
		'status_3'	=> $astatus['3'],
		'SAVE_TO_EXCEL'	=> $save_to_excel,
		
		'SID'		=> MYSID,
		'judul'		=> $base->getLang('List Settlement'),
		'no'		=> $base->getLang('No'),
		'nm_pengaju'=> $base->getLang('Nama Pengaju'),
		'kodecair'	=> $base->getLang('Kode'),
		'jumlahcair'=> $base->getLang('Jumlah Dicairkan'),
		'sisasettle'=> $base->getLang('Sisa Settlement'),
		'pengaju'	=> $base->getLang('Nama Pengaju'),
		'kodecair'	=> $base->getLang('Kode'),
		'kodesettle'=> $base->getLang('Kode Settlement'),
		'tglsettle'	=> $base->getLang('Tanggal'),
		'jumlah'	=> $base->getLang('Jumlah Settlement'),
		'jumlahx'	=> $base->getLang('Jumlah'),
		'keterangan'=> $base->getLang('Keterangan'),
		'user'		=> $base->getLang('Oleh Petugas'),
		'status'	=> $base->getLang('Status'),
		'periode'	=> $base->getLang('Periode Pencairan'),
		'tampil'	=> $base->getLang('Tampil'),
		'delete'	=> $base->getLang('Hapus'),
		));
		//filterquery
		$addsql = '';
		if($spengaju!=''){ 	  $addsql .= " AND UPPER(p.name_real) LIKE '%".strtoupper($spengaju)."%' "; }
		if($skodecair!=''){   $addsql .= " AND UPPER(s.ptj_code) LIKE '%".strtoupper($skodecair)."%' "; }
		if($sstatus!=''){
			switch ($sstatus) {
			   case 1: $addsql .= " AND (COALESCE(cd.penc_amount,0) - x.totsettle) = 0 ";
			   break;
			
			   case 2: $addsql .= " AND (COALESCE(cd.penc_amount,0) - x.totsettle) <> 0 ";
			   break;
			
			   case 3: $addsql .= " AND x.totsettle IS NULL ";
			   break;
			   
			   default : $addsql .= "";
			   break;
		   }
		}else{
			$addsql .= "AND x.totsettle IS NOT NULL";
		}
		if($sbcair!=''){
			if($stcair=='jumlah'){
				$addsql .= " AND COALESCE(cd.penc_amount,0) $sjcair $sbcair ";
			}elseif($stcair=='jumlahcair'){
				$addsql .= " AND COALESCE(sd.ptjd_amount,0) $sjcair $sbcair AND x.totsettle IS NOT NULL ";
			}elseif($stcair=='sisacair'){
				$addsql .= " AND (COALESCE(cd.penc_amount,0) - x.totsettle) $sjcair $sbcair ";
			}
		}
		
		$sql = "SELECT p.name_real||' ['||a.pengaju ||']' as nmpengaju, sd.ptjd_desc as description, c.pencid, a.pengid, 
					   c.penc_code as kodecair, format_money(COALESCE(cd.penc_amount,0)) as jmlcair, 
					   format_money(x.totsettle) as totsettle, ps.name_real as nmuser, date(c.penc_date) as tglcair, 
					   format_money(COALESCE(cd.penc_amount,0) - x.totsettle) as totsisa,
					   format_money(COALESCE(sd.ptjd_amount,0)) as jmlsettle,
					   s.ptj_code as kode, date(s.ptj_date) as date, 
					   (CASE WHEN (COALESCE(cd.penc_amount,0) - x.totsettle) = 0 THEN '#FFFFFF' 
							WHEN (COALESCE(cd.penc_amount,0) - x.totsettle) <> 0 THEN '#CCFF66' 
							WHEN  x.totsettle IS NULL THEN '#CC0000' 
							ELSE '' END) as warna,
					   (CASE WHEN x.totsettle IS NULL THEN '' ELSE
						   '<img border=\"0\" src=\"images/mark3.gif\" title=\"View Detail\" style=\"cursor:pointer;\"
							onclick=\"NewWindow(''print.php?mod=advanced_nh&cmd=settlement_detail&ptjid='||s.ptjid||'''
							,''popup_detail_settlement'', 800, 600, ''yes'');\" >' END) as status,
						(CASE WHEN s.is_final IS TRUE 
						THEN '<img border=\"0\" src=\"images/mark4.gif\" title=\"Final\" style=\"cursor:pointer;\">' 
						ELSE '<img border=\"0\" src=\"images/mark2.gif\" title=\"Draft\" style=\"cursor:pointer;\"
							onclick=\"window.location.replace(''?mod=advanced&cmd=settlement_add&ptjid='||s.ptjid||'''
							,''popup_detail_settlement'', 800, 600, ''yes'');\" >' END) as stat,
							sd.ptjdid,s.ptjid
							, gl.gltid
				FROM adv_pencairan c 
				INNER JOIN adv_pencairan_detail cd ON c.pencid = cd.pencid
				INNER JOIN adv_pengajuan a ON cd.pengid = a.pengid 
				INNER JOIN person p ON a.pengaju = p.pid 
				LEFT JOIN adv_pertanggungjawaban_d sd ON sd.pendid = cd.pendid 
				LEFT JOIN adv_pertanggungjawaban s ON s.ptjid = sd.ptjid
				LEFT JOIN gl_trans gl ON gl.gttid = 33 AND gl.glstatus = 4 AND gl.reff_id = s.ptjid
				LEFT JOIN person ps ON s.create_id = ps.pid 
				LEFT JOIN (SELECT SUM(COALESCE(sd.ptjd_amount,0)) as totsettle,sd.pendid FROM adv_pertanggungjawaban_d sd GROUP BY sd.pendid) x ON x.pendid=cd.pendid
				WHERE date(s.ptj_date) BETWEEN date('$start') AND date('$end') 
				 	  {$addsql}
				ORDER BY a.pengid, c.pencid DESC";
		if ($is_excel == 1){
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT','');
		}else{
			if(!empty($this->P)) $arr=$this->P;
			else if(!empty($this->Q)) $arr=$this->Q;
			$p = new TeraNavbar($base,'row');
			$p->show_page_num = false;
			$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
			$l  = "";
			$links = $p->getlinks("all","on");
			if(count($links) > 0){
				for ($y = 0; $y < count($links); $y++){
					$l .= $links[$y] ."&nbsp;&nbsp;"; 
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			  $tpl->assign('PREVNEXT','');
			}
		}
        if($rs->EOF){
          $tpl->assign('row',"<tr><td colspan='15'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
        }else{
			$no = ($this->get_var('row')*$base->kcfg['maxnum'])+1;
			$pengid = '';
			$pencid = '';
			while (!$rs->EOF)
			{
				$gltid = $rs->fields['gltid'];
				if($gltid=='')
					$view_journal = '';
				else
					$view_journal = '<a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$gltid.'&'.MYSID.'" title="View Journal" onclick="NewWindow(this.href,\'journal_pengajuan\',\'900\',\'600\',\'yes\');return false;"><img border="0" src="images/icons/topmenu/akuntansi.png" alt"View Journal"></a>';



				if ($pengid == $rs->fields['pengid']) {
					$vdel = "";
				}else {
					$vdel = '<a href="?mod=advanced&cmd=hapus_settlement&ptjid='.$rs->fields['ptjid'].'&ptjdid='.$rs->fields['ptjdid'].'&'.MYSID.'" title="Cancel Sattlement"><img border="0" src="images/cancel_admission.gif" alt"Hapus Pencarian"></a>';
				}
				
				$tpl->AssignDynamic('row', array(
				'vno'	   		=> $no++,
				'vnm_pengaju' 	=> ($pengid == $rs->fields['pengid'])? '' : $rs->fields['nmpengaju'],
				'vkodecair' 	=> (($pengid == $rs->fields['pengid'])&&($pencid == $rs->fields['pencid']))? '' : $rs->fields['kodecair'],
				'vjumlahcair' 	=> (($pengid == $rs->fields['pengid'])&&($pencid == $rs->fields['pencid']))? '' : $rs->fields['jmlcair'],
				'vtglcair'		=> (($pengid == $rs->fields['pengid'])&&($pencid == $rs->fields['pencid']))? '' :  $dp->isodate2string($rs->fields['tglcair']),
				'vsisa'   		=> (($pengid == $rs->fields['pengid'])&&($pencid == $rs->fields['pencid']))? '' : $rs->fields['totsisa'],
				
				'vkode' 		=> $rs->fields['kode'],
				'vtanggal'  	=> ($rs->fields['date']=='')? '' : $dp->isodate2string($rs->fields['date']),
				'vjumlah'   	=> ($rs->fields['jmlsettle']=='0')? '' : $rs->fields['jmlsettle'],
				'vketerangan' 	=> $rs->fields['description'],
				'vuser'   		=> $rs->fields['nmuser'],
				
				'vstatus'   	=> $rs->fields['status'], 
				'vstat'   		=> $rs->fields['stat'], 
				'vjournal'		=> $view_journal,
				'vwarna'		=> $rs->fields['warna'],
				'vdelete'		=> $vdel,
				));
				$pengid = $rs->fields['pengid'];
				$pencid = $rs->fields['pencid'];
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_hapus_settlement($base)
	{
		// if ($this->S['userdata']->pid==1) $base->db->debug = true;

		$base->db->beginTrans();
		$user_id = $this->S['userdata']->pid;
		$ptjid = $this->get_var('ptjid');

		if($ptjid == ''){
			die("<script language='javascript'>alert('Maaf tidak bisa menghapus settlement ini!!');history.back();</script>");
		}

		$cek_final = $base->dbGetOne("SELECT is_final FROM adv_pertanggungjawaban WHERE ptjid=".$ptjid);

		// kalau belum final, belum ada gl_trans - nya
		$ok = true;
		if($cek_final == 't'){
			//LIHAT id gl_trans
			$gltid = $base->dbGetOne("SELECT gltid FROM gl_trans WHERE gttid=33 AND reff_id=".$ptjid);

			//DELETE BACKUP gl_trans dan gl_transdetail
			if ($gltid!='') {
				$sql = "SELECT reverse_journal_by_gltid($gltid)";
				$ok = $base->dbQuery($sql);
			}
		}

		//insert into data adv_pertangung_jawaban_cancel untuk header nya
		if ($ok) {
			$sql = "INSERT INTO adv_pertanggungjawaban_cancel (SELECT ptjid AS cptjid, ptj_code, ptj_date, ptj_desc FROM adv_pertanggungjawaban WHERE ptjid=$ptjid)";
			$ok = $base->dbQuery($sql);
		}

		//insert into data adv_pertanggungjawaban_d_backup untuk detail nya
		if ($ok) {
			/*$sql = "INSERT INTO adv_pertanggungjawaban_d_backup (SELECT ptjdid, ptjid, ptjd_amount, ptjd_desc, coaid, pendid, dccid, $user_id AS cancel_id, 'now()' AS cancel_time 
					FROM adv_pertanggungjawaban_d WHERE ptjid=$ptjid)";*/
			$sql = "INSERT INTO adv_pertanggungjawaban_d_backup (SELECT *, $user_id AS cancel_id, 'now()' AS cancel_time FROM adv_pertanggungjawaban_d WHERE ptjid=$ptjid)";
			$ok = $base->dbQuery($sql);
		}

		if ($ok) {
			$sql = "DELETE FROM adv_pertanggungjawaban_d WHERE ptjid=".$ptjid;
			$ok = $base->dbQuery($sql);
		}

		if ($ok) {
			$sql = "DELETE FROM adv_pertanggungjawaban WHERE ptjid=".$ptjid;
			$ok = $base->dbQuery($sql);
		}

		if($base->db->debug==true){
			$base->db->rollBacktrans();
			die('******************************* DEBUG ***************************************');
		}

		if ($ok){
	        $base->db->commitTrans();
	        die("<script language='javascript'>alert('Data berhasil dihapus!!');window.location.replace('?mod=advanced&cmd=settlement_report&".MYSID."');</script>");
	    }else{
	    	$base->db->rollbackTrans();
			die("<script language='javascript'>alert('ERROR!!');window.location.replace('?mod=advanced&cmd=settlement_report&".MYSID."');</script>");
	    }
	}
	
	function sub_settlement_add($base)/*{{{*/
	{
		//$base->db->debug = true;
		//echo "<pre>";print_r($this->P);echo "</pre>";
		$ptjid = $this->get_var('ptjid');
		$tpl = $base->_get_tpl('settlement_addv2.html');
		
		if($ptj_date=='') $date=date('d-m-Y'); else $date=$ptj_date;
		//cost center euy
		$sql_cc = "SELECT dcccode||' '||dccname as name,dccid FROM dept_cost_center ORDER BY dcccode";
    	$rscc = $base->dbquery($sql_cc);
    	$cbcc = "<select id='costc[]' name='costc[]' style='width:150px' ><option></option>";
        while(!$rscc->EOF)
		{
		    $cbcc .= "<option value='".$rscc->fields['dccid']."'>".$rscc->fields['name']."</option>";
			$rscc->movenext();
        }
		$cbcc .= "</select>";
		//coa nih
		/*$sq_coa =  "SELECT a.coacode ||' '|| a.coaname as coa,a.coaid
					FROM gl_coa a
					WHERE a.is_valid='t' AND a.allow_post='t' ORDER BY coacode";*/
		$sq_coa = "SELECT x.* FROM (SELECT a.description||(CASE WHEN a.is_out=true THEN ' (cash out)' else ' (cash in)' END) as description
      ,a.coaid as pccid FROM petty_cash_charge a
      UNION ALL
      SELECT a.coname as description , b.coaid as pccid FROM company0 a JOIN gl_coa b ON (a.reffid = b.coaid)
      ) x ORDER BY x.description ASC
      ";
			$rs_coa = $base->dbQuery($sq_coa);
	    $cbcoa  = "<select id='coaid[]' name='coaid[]' style='width:150px' class='list_coa' ><option></option>";
        while(!$rs_coa->EOF)
		{
		   // $cbcoa .= "<option value='".$rs_coa->fields['coaid']."'>".$rs_coa->fields['coa']."</option>";
		    $cbcoa .= "<option value='".$rs_coa->fields['pccid']."'>".$rs_coa->fields['description']."</option>";
			$rs_coa->movenext();
        }
		$cbcoa .= "</select>";
		
		$tpl->assign(array(
		'DATE' 		=> $date,
		'VCB_CC'	=> $cbcc,
		'vptj_desc'		=> $ptj_desc,
		'VCB_COA'	=> $cbcoa,
		'vptjid' 	=> $ptjid,
		'CMD'		=>	'settlement_add_act',
		'SID'		=> MYSID,
		));


		$tpl->defineDynamicBlock(array('row'));
		if($ptjid){
			$rs = $base->dbQuery("SELECT a.ptjid, a.ptj_code, a.ptj_date, a.ptj_desc, a.is_final, b.is_child, b.ptjd_amount, b.ptjd_desc, b.coaid, b.pendid, b.dccid, d.penc_code,e.pengaju,c.penc_amount as cair,(c.penc_amount - b.ptjd_amount) as sisa,format_money(COALESCE(c.penc_amount,0)) as jmlcair ,(COALESCE(c.penc_amount,0) - x.totsettle) as totsisa, f.name_real,get_department_name(e.did) as did
						FROM adv_pertanggungjawaban a 
						JOIN adv_pertanggungjawaban_d b ON (a.ptjid = b.ptjid)
						JOIN adv_pencairan_detail c ON (b.pendid = c.pendid)
						JOIN adv_pencairan d ON (c.pencid = d.pencid)
						JOIN adv_pengajuan e ON (c.pengid = e.pengid)
						JOIN person f ON (e.pengaju = f.pid)
						LEFT JOIN (
							SELECT SUM(COALESCE(sd.ptjd_amount,0)) as totsettle,sd.pendid 
						    FROM adv_pertanggungjawaban_d sd 
							GROUP BY sd.pendid
			    		) x ON x.pendid=c.pendid 
						WHERE a.ptjid = $ptjid
					");

			$ptj_desc = $base->dbGetOne("SELECT ptj_desc FROM adv_pertanggungjawaban WHERE ptjid = $ptjid");

			$tpl->assign(array(
				'vptj_desc' => $ptj_desc,
				'vptjid' 	=> $ptjid,
				'SID'		=> MYSID,
			));

			while(!$rs->EOF){
				
				$sql_cc = "SELECT dcccode||' '||dccname as name,dccid FROM dept_cost_center ORDER BY dcccode";
		    	$rscc = $base->dbquery($sql_cc);
		    	$cbcc = "<select id=\"costc[]\" name=\"costc[]\" style=\"width:150px\" ><option></option>";
		        while(!$rscc->EOF)
				{
					if($rscc->fields['dccid'] == $rs->fields['dccid']){
						$selected = "selected=\"selected\"";
					}else{
						$selected = '';
					}
					// if($selected){
					// 	echo $selected.' || '.$rscc->fields['dccid']."<br>";
					// }
				    $cbcc .= "<option value=\"".$rscc->fields['dccid']."\" $selected>".$rscc->fields['name']."</option>";
					$rscc->movenext();
		        }
				$cbcc .= "</select>";
				//echo $cbcc;
				//coa nih
				/*$sq_coa =  "SELECT a.coacode ||' '|| a.coaname as coa,a.coaid
							FROM gl_coa a
							WHERE a.is_valid='t' AND a.allow_post='t' ORDER BY coacode";*/
			    $sq_coa = "SELECT a.description||(CASE WHEN a.is_out=true THEN ' (cash out)' else ' (cash in)' END) as description
		  		,a.coaid as pccid FROM petty_cash_charge a ORDER BY a.is_out DESC,a.pccid";
				$rs_coa = $base->dbQuery($sq_coa);
			    $cbcoa  = "<select id=\"coaid[]\" name=\"coaid[]\" style=\"width:150px\" class=\"list_coa\" ><option></option>";
		        while(!$rs_coa->EOF)
				{
					if($rs_coa->fields['pccid'] == $rs->fields['coaid']){
						$selected = "selected=\"selected\"";
					}else{
						$selected = '';
					}
				   // $cbcoa .= "<option value='".$rs_coa->fields['coaid']."'>".$rs_coa->fields['coa']."</option>";
				    $cbcoa .= "<option value=\"".$rs_coa->fields['pccid']."\" $selected >".$rs_coa->fields['description']."</option>";
					$rs_coa->movenext();
		        }
				$cbcoa .= "</select>";

				$tpl->AssignDynamic('row', array(
					'VNO'	   		=> $no++,
					'vptjid' 		=> $rs->fields['ptjid'],
					'vptj_code' 	=> $rs->fields['ptj_code'],
					'vptj_date' 	=> $rs->fields['ptj_date'],
					'vptj_desc' 	=> $rs->fields['ptj_desc'],
					'vis_final' 	=> $rs->fields['is_final'],
					'vptjd_amount' 	=> $rs->fields['ptjd_amount'],
					'vptjd_desc' 	=> $rs->fields['ptjd_desc'],
					'vcoaid' 		=> $cbcoa,
					'vdccid' 		=> $cbcc,
					'vpendid' 		=> $rs->fields['pendid'],
					'vpenc_code'	=> $rs->fields['penc_code'],
					'vpengaju'		=> $rs->fields['name_real'],
					'vsisa'			=> $rs->fields['totsisa'],
					'vcair'			=> $rs->fields['cair'],
					'vdid'			=> $rs->fields['did'],
					'vis_child'		=> ($rs->fields['is_child'] == 'f') ? '' : $rs->fields['is_child'],
					
		        ));
		        $tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}

		}else{
			$tpl->assign('row','');
		}


		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_searchSettlement($base) /*{{{*/
	{
		$q   = $this->get_var('q');
		$sql = "SELECT c.penc_code, p.name_real, a.pengaju, cd.pendid, cd.penc_amount, 
					   (COALESCE(cd.penc_amount,0) - x.totsettle) as totsisa, format_money(COALESCE(cd.penc_amount,0)) as jmlcair 
				FROM adv_pencairan c 
				INNER JOIN adv_pencairan_detail cd ON c.pencid = cd.pencid
				INNER JOIN adv_pengajuan a ON cd.pengid = a.pengid 
				INNER JOIN person p ON a.pengaju = p.pid 
				LEFT JOIN (SELECT SUM(COALESCE(sd.ptjd_amount,0)) as totsettle,sd.pendid FROM adv_pertanggungjawaban_d sd GROUP BY sd.pendid) x ON x.pendid=cd.pendid 
				WHERE ((cd.penc_amount > x.totsettle) OR (x.totsettle IS NULL)) -- yg memiliki sisa dan belum disetle
				  AND lower(p.name_real||' '||c.penc_code) LIKE lower('%$q%')";
		$rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{    
		 	echo $rs->fields['penc_code'].' - '.$rs->fields['name_real'].' - ('.$rs->fields['jmlcair'].')|'.
				 $rs->fields['pendid'].'|'.$rs->fields['penc_code'].'|'.$rs->fields['name_real'].'|'.$rs->fields['penc_amount'].'|'.$rs->fields['totsisa']."\n";				
		 	$rs->moveNext();
		}
		die();
	}/*}}}*/
	
  	
	function sub_popup_tambah_settlement($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('select_settlement.html');
        $tpl->defineDynamicBlock(array('row'));
        $keyw = strtolower($this->get_var('keyw',''));
        $tpl->assign(array(
        'SID'  => MYSID,
        'KEYW' => $keyw,
        ));
		$addsql = '';
		if($keyw!='') $addsql = "  AND lower(p.name_real||' '||c.penc_code) LIKE lower('%$keyw%') ";
        $sql = "SELECT c.penc_code, p.name_real, a.pengaju, cd.pendid, cd.penc_amount, 
					   (COALESCE(cd.penc_amount,0) - x.totsettle) as totsisa, format_money(COALESCE(cd.penc_amount,0)) as jmlcair,
					   format_money(COALESCE(cd.penc_amount,0) - x.totsettle) as jmlsisa,get_department_name(a.did) as did
				FROM adv_pencairan c 
				INNER JOIN adv_pencairan_detail cd ON c.pencid = cd.pencid
				INNER JOIN adv_pengajuan a ON cd.pengid = a.pengid 
				INNER JOIN person p ON a.pengaju = p.pid 
				LEFT JOIN (SELECT SUM(COALESCE(sd.ptjd_amount,0)) as totsettle,sd.pendid FROM adv_pertanggungjawaban_d sd GROUP BY sd.pendid) x ON x.pendid=cd.pendid 
				WHERE ((cd.penc_amount > x.totsettle) OR (x.totsettle IS NULL)) -- yg memiliki sisa dan belum disetle
				 {$addsql}";
		if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false;
        $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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
        {
          $tpl->assign('row',"<tr><td colspan='6'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
        }
		$no = ($this->get_var('row')*$base->kcfg['maxnum'])+1;
        while (!$rs->EOF)
        {
            $tpl->AssignDynamic('row', array(
			'VNO'	   	=> $no++,
			'VPENDID' 	=> $rs->fields['pendid'],
			'VKODE' 	=> $rs->fields['penc_code'],
			'VPENGAJU' 	=> $rs->fields['name_real'],
			'VJML'   	=> $rs->fields['penc_amount'],
			'VSISA'   	=> $rs->fields['totsisa'],
			'VCAIR'   	=> $rs->fields['jmlcair'],
			'VCS'   	=> $rs->fields['jmlsisa'],
			'VDEPT'	=> $rs->fields['did'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
		}
        $this->tpl = $tpl;
    }/*}}}*/
	
	function sub_settlement_add_act($base)/*{{{*/
	{
		//if($this->S['userdata']->pid==1)$base->db->debug = true;
		//echo "<pre>";print_r($this->P);echo "</pre>";die();

		$btnClick = $this->get_var('btnClick');

		$ptjid = $this->get_var('ptjid');

		if(!$ptjid){
			$ptjid = $base->dbGetOne("SELECT NEXTVAL('adv_pertanggungjawaban_ptjid_seq')");
			$ptjcode = $base->dbGetOne("SELECT get_next_kode_settlement()");
		}else{
			$ptjid = $ptjid;
			$ptjcode = $base->dbGetOne("SELECT ptj_code FROM adv_pertanggungjawaban WHERE ptjid = $ptjid");
			$rs_del = $base->dbQuery("DELETE FROM adv_pertanggungjawaban_d WHERE ptjid = $ptjid");
			$rs_del = $base->dbQuery("DELETE FROM adv_pertanggungjawaban WHERE ptjid = $ptjid");

		}

		$rec['ptjid'] 		= $ptjid;
		$rec['create_id'] 	= $_SESSION['userdata']->pid;
		$rec['create_time'] = date("d-m-Y");
		$rec['ptj_desc'] 	= $this->get_var('ptj_desc');
		$rec['ptj_date'] 	= $this->get_var('date',date("d-m-Y"));
		$rec['ptj_code'] 	= $ptjcode;
		
		$base->db->beginTrans();
		$sql  = "SELECT * FROM adv_pertanggungjawaban WHERE 1=2";
		$res  =& $base->dbQuery($sql);
		$sql  = $base->db->getInsertSQL($res,$rec);
		$ok   = $base->dbquery($sql);
		if (!$ok)
		{ 
			$base->db->rollbacktrans();
			$this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);	 
			break;
		}
		//insert detail
		//myprint_r($this->P);
		$pendid = $this->P['pendid'];
		if(!empty($pendid)){
			foreach($pendid as $k=>$v)
			{
				$recd['ptjid'] 		 = $ptjid;
				$recd['ptjd_amount'] = $this->P['jmlset'][$k];
				$recd['ptjd_desc'] 	 = $this->P['keterangan'][$k];
				$recd['coaid'] 		 = $this->P['coaid'][$k];
				$recd['pendid'] 	 = $this->P['pendid'][$k];
				$recd['dccid'] 		 = $this->P['costc'][$k];
				$recd['is_child'] 	 = ($this->P['is_child'][$k]) ? $this->P['is_child'][$k] : 'f';
				$sqlx = "SELECT * FROM adv_pertanggungjawaban_d WHERE 1=2";
				$resx =& $base->dbQuery($sqlx);
				$sqlx = $base->db->getInsertSQL($resx, $recd);
				$ok = $base->dbquery($sqlx);	
				if (!$ok)
				{ 
					$base->db->rollbacktrans();
					$this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);	 
					break;
				}
			}
		}
		
    	//PAU: PENTING UNTUK AKTIFKAN TRIGGER ke GL trans
		if($btnClick == 'final'){
			$sqli= "UPDATE adv_pertanggungjawaban SET is_final='t' WHERE ptjid=$ptjid";
			$ok = $base->dbQuery($sqli);
		}
		
		// if (!$ok)
		// { 
		// 	$base->db->rollbacktrans();
		// 	$this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);	 
		// 	break;
		// }
		
		if($base->db->debug==true){
			$base->db->RollbackTrans();
            $this->page_msg = $base->getLang('DEBUG : ') . $sql . ' ' . $base->db->errormsg();
			die('DEBUG');
		}
		
		if($ok)
        {
			$base->db->commitTrans();
			die("<script language='javascript'>alert('Settlement telah disimpan!');window.location.replace('?mod=advanced&cmd=settlement_report&".MYSID."');</script>");
		}
        else
        {
			$base->db->RollbackTrans();
			$this->page_msg = $base->getLang('DB Error : ') . $sql . ' ' . $base->db->errormsg();
        }
	}/*}}}*/
	
	function sub_settlement_detail($base)/*{{{*/
	{
		//$base->db->debug = true;
		//echo "<pre>";print_r($this->P);echo "</pre>";
		$tpl = $base->_get_tpl('advanced_settlement_detail.html');
		$tpl->defineDynamicBlock('row');
		$ptjid = $this->get_var('ptjid');
		if(!$ptjid) die('Directlink is forbidden');
		$dp = new dateparse;
		//headernya
		$sql = "SELECT s.ptj_desc as description, s.ptj_code as kode, date(s.ptj_date) as date, ps.name_real as nmuser 
				FROM adv_pertanggungjawaban s LEFT JOIN person ps ON s.create_id = ps.pid 
				WHERE s.ptjid = $ptjid";
		$rs = $base->dbQuery($sql);
		if($rs->EOF){
        	die('No data');
        }else{
			$tpl->assign(array(
			'kodesettle' 	=> $rs->fields['kode'],
			'tglsettle'		=> $dp->isodate2string($rs->fields['date']),
			'bysettle'		=> $rs->fields['nmuser'],
			'ketsettle'		=> $rs->fields['description'],
			));
			
			//detailnya
			$sqld = "SELECT c.penc_code as kodecair, p.name_real||' ['||a.pengaju ||']' as nmpengaju, 
							format_money(COALESCE(cd.penc_amount,0)) as jmlcair, sd.ptjd_desc as description,
							format_money(COALESCE(sd.ptjd_amount,0)) as jmlsettle, gc.coacode ||' '|| gc.coaname as coa, 
							dcccode||' '||dccname as costc
					FROM (select * from adv_pertanggungjawaban s where s.ptjid = $ptjid) s 
					INNER JOIN adv_pertanggungjawaban_d sd ON s.ptjid = sd.ptjid
					LEFT JOIN gl_coa gc ON sd.coaid = gc.coaid
					LEFT JOIN dept_cost_center cc ON sd.dccid = cc.dccid
					INNER JOIN adv_pencairan_detail cd ON sd.pendid = cd.pendid 
					INNER JOIN adv_pencairan c ON c.pencid = cd.pencid
					INNER JOIN adv_pengajuan a ON cd.pengid = a.pengid 
					INNER JOIN person p ON a.pengaju = p.pid
					ORDER BY sd.ptjdid ASC";
			$rsd = $base->dbQuery($sqld);
			while (!$rsd->EOF)
			{
				$tpl->AssignDynamic('row', array(
				'vkodecair'	   	=> $rsd->fields['kodecair'],
				'vnm_pengaju' 	=> $rsd->fields['nmpengaju'],
				'vjmlcair' 		=> $rsd->fields['jmlcair'],
				'vket' 			=> $rsd->fields['description'],
				'vjumlah'		=> $rsd->fields['jmlsettle'],
				'vcoa'   		=> $rsd->fields['coa'],
				'vcostc' 		=> $rsd->fields['costc'],
				));
				$tpl->parseConcatDynamic('row');
				$rsd->moveNext();
			}
				
		}
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_print_voucher_advance($base)/*{{{*/
  {
  	// $base->db->debug=true;
    $tpl = $base->_get_tpl('print_voucher_advance.html');
    
    $tpl->defineDynamicBlock('list');
	
	$this->info_rs($base,$tpl);
    
    $gltid = $this->get_var('gltid');
    $pengid = $this->get_var('pengid');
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
    
    $dept = $base->dbGetOne("SELECT reff_id FROM gl_trans WHERE gltid=$gltid");
	
    //Khusus tuk KAS FINANCE saja yang dimunculkan kas masuk nya 
    if($dept=='17' || $dept=='18')
		$add_filter = "";
    else
	$add_filter = " AND penc_amount > 0";
    	#$add_filter = " AND b.debet > 0";
		    
    $sql = "SELECT d.detailnote as detailnote, penc_amount AS nominal,
                 
                   p.name_real||' ['||ap.pengaju ||']' as pengaju, a.trans_date, d.detailnote AS petty_cash,f.coaname,e.typename
                   ,( SELECT x.coacode || ' [ ' || x.coaname || ' ] '  FROM gl_transdetail z,gl_coa x WHERE z.coaid = x.coaid AND z.gltid=a.gltid AND b.coaid <> z.coaid LIMIT 1) as coa
                   ,format_glcode(a.trans_date,e.prefix_code,a.form_id,a.gltid) AS kode
            FROM gl_trans a
            INNER JOIN gl_transdetail b ON(a.gltid=b.gltid)
            INNER JOIN adv_pencairan c ON(c.pencid=a.reff_id)
            INNER JOIN adv_pencairan_detail d ON (d.pencid=c.pencid)
            INNER JOIN gl_transtype e ON(a.gttid=e.gttid)
            INNER JOIN gl_coa f ON(b.coaid=f.coaid)
            INNER JOIN adv_pengajuan ap ON(d.pengid=ap.pengid)
            LEFT JOIN person p ON(ap.pengaju=p.pid)
            WHERE a.gltid=$gltid AND d.pengid=$pengid AND b.coaid=c.coaid
                $add_filter 
            ";
	#if($_SESSION['userdata']->pid == 1) echo "<pre>".$sql."</pre>";            
    $rs = $base->dbQuery($sql);
    
    $total = $rs->fields['nominal']*1;
    $tpl->assign(array(
          'VNO_VOCHER'  => date('y',strtotime($rs->fields['trans_date'])).'-'.str_pad($rs->fields['no_voucher'], 6, '0', STR_PAD_LEFT),
          'VTANGGAL'    => date('d F Y',strtotime($rs->fields['trans_date'])),
          'VPETTY_CASH' => $rs->fields['coaname'],
          'VNO_DOK' 	=> $rs->fields['kode'],
          'VTERBILANG'  => $rs->fields['petty_cash'],
	  //'VTOTAL'	=> number_format($total,2,',','.'),
    ));
    
    $total = 0;
    while(!$rs->EOF)
    {
		if($dept=='17')
		{
			if ($rs->fields['is_out'] == 't') {
        #$type = "PENGELUARAN";
				$type = "KELUAR";
        $judul_ttd1 = "Yg Menerima";
        $judul_ttd2 = "Yg Membayarkan";
      }
			else {
        #$type = "PEMASUKAN";
				$type = "MASUK";
        $judul_ttd1 = "Yg Membayar";
        $judul_ttd2 = "Yg Menerima";
      }
			
			$tpl->assignDynamic('list',array(
				 'VKETERANGAN'  => $rs->fields['detailnote'],
				 'VNOMINAL'     => number_format($rs->fields['nominal'],2,',','.'),
				 'VTYPE_TRANSAKSI'  => $rs->fields['typename'].' - '.$rs->fields['pengaju'].' - '.$rs->fields['coa']
			));
			
			$total += $rs->fields['nominal'];
        	$tpl->parseConcatDynamic('list');
		}
		else
		{
			if ($rs->fields['is_out'] = 't')
			{			
				#$type = "PENGELUARAN";
				
				$type = "KELUAR";
        $judul_ttd1 = "Yg Menerima";
        $judul_ttd2 = "Yg Membayarkan";

				$tpl->assignDynamic('list',array(
					 'VKETERANGAN'  => $rs->fields['detailnote'],
					 'VNOMINAL'     => number_format($rs->fields['nominal'],2,',','.'),
					 'VTYPE_TRANSAKSI'  => $rs->fields['typename'].' - '.$rs->fields['pengaju'].' - '.$rs->fields['coa']
				));
				
				$total += $rs->fields['nominal'];
				$tpl->parseConcatDynamic('list');
			}
			else
			{			
				#$type = "PENERIMAAN";
				$type = "MASUK";
        $judul_ttd1 = "Yang Membayar";
        $judul_ttd2 = "Yang Menerima";
				$tpl->assignDynamic('list',array(
					 'VKETERANGAN'  => $rs->fields['detailnote'],
					 'VNOMINAL'     => number_format($rs->fields['nominal'],2,',','.'),
					 'VTYPE_TRANSAKSI'  => $rs->fields['typename'].' - '.$rs->fields['pengaju'].' - '.$rs->fields['coa']
				));
				
				$total += $rs->fields['nominal'];
				$tpl->parseConcatDynamic('list');
			}
		}
        	$rs->movenext();        
    }    

    if($total > 100000000){
    	$disp_1 = 'none';
    	$disp_2 = '';
    }
    else{
    	$disp_1 = '';
    	$disp_2 = 'none';	
    }
	
    $tpl->assign(array(
        'VTERBILANG'  => "# ".$base->money2string($total*1,$_SESSION['language'])." RUPIAH #",
		'TYPE'  => $type,
		'VTOTAL'	=> number_format($total,2,',','.'),
		'VKA_KEUANGAN'	=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ass_staff_ketua_keuangan' "),
		// 'VKA_KEUANGAN'	=> $_SESSION['userdata']->real_name,
		'VKA_AKUNTING'	=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kepala_akunting' "),
	'VKEUANGAN2'  => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'penerima_setoran_kasir'"),
    'VJUDUL1'      => $judul_ttd1,
		'VJUDUL2'	     => $judul_ttd2,
		'disp1'		=> $disp_1,
		'disp2'		=> $disp_2,
    ));
    $this->tpl = $tpl;
  }/*}}}*/



	/* JPR: NEW BUAT VERSI REKAP */
	function sub_advance_report_rekap($base)/*{{{*/
	{		
		$os = $this->get_var('os');
		$sdate = $this->get_var('sdate', date('01-m-Y'));
    $sd = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $sdate, $regs) ?
      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-01'));
		
		$edate = $this->get_var('edate', date('d-m-Y'));
    $ed = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $edate, $regs) ?
      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-d'));

		$xls = ($this->get_var('xls','')=="")? false: true;
		if ($xls)
    {
      $tpl  = $base->_get_tpl('advance_settlement_report_rekap_excel.html');    
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.'filename=advance_settlement_report_s/d-'.$edate.'.xls');
    }
		else
			$tpl  = $base->_get_tpl('advance_settlement_report_rekap.html');
		
		$tplr =& $tpl->defineDynamicBlock('row');
    $tpld =& $tplr->defineDynamicBlock('row_d');
		
		$pengaju_v = $this->get_var('pengaju');
		
		$sq_pengaju = "SELECT DISTINCT get_name(pengaju), pengaju
							FROM adv_pengajuan 
							WHERE status=5"; 
		$rs_pengaju = $base->dbQuery($sq_pengaju);
		
		$sql = "SELECT a.* FROM(
							(SELECT a.pengid, c.pengaju, get_name(c.pengaju) as name, b.penc_code, null as ptj_code
								, b.penc_note as deskripsi
								, to_char(b.penc_date, 'DD-Mon-YYYY') as tanggal,b.penc_date as tanggal2,  a.penc_amount as amount
							FROM adv_pencairan_detail a, adv_pencairan b, adv_pengajuan c
							WHERE a.pengid=c.pengid AND b.pencid=a.pencid
								-- AND DATE(b.penc_date) BETWEEN '$sd' AND '$ed' 
								AND DATE(b.penc_date) <= '$ed' 
								";
		$sql .= ($pengaju_v != '')? "	AND c.pengaju='$pengaju_v')":")";
		$sql .= " UNION ALL
							(SELECT b.pengid, c.pengaju, get_name(c.pengaju) as name, e.penc_code, d.ptj_code as ptj_code
								, a.ptjd_desc as deskripsi
								, to_char(d.ptj_date, 'DD-Mon-YYYY') as tanggal, d.ptj_date as tanggal2, -a.ptjd_amount as amount
							FROM adv_pertanggungjawaban_d a, adv_pencairan_detail b, adv_pengajuan c
								, adv_pertanggungjawaban d, adv_pencairan e
							WHERE a.pendid=b.pendid AND b.pengid=c.pengid AND d.ptjid=a.ptjid AND e.pencid=b.pencid 
								AND DATE(e.penc_date) BETWEEN '$sd' AND '$ed' ";
		$sql .= ($pengaju_v != '')? "	AND c.pengaju='$pengaju_v')":")";
		$sql .= " ) a, v_advance b
						WHERE a.pengid=b.pengid";
		$sql .= ($os != '')? " AND b.amount > 0":"";
		$sql .= " ORDER BY a.pengid,a.penc_code,a.name,a.tanggal2";
		
		$rs = $base->dbQuery($sql);
		#echo $sql;
		$no = 0;
    
    $ada = false;
    while(!$rs->EOF)
    {
      $pengaju = $rs->fields['pengaju'];
      $name = $rs->fields['name'];
			$pengid=$rs->fields['pengid'];
      $saldo = 0;
			$ttl_amount  = 0;
      $detail = false;      
      while(!$rs->EOF && $pengaju==$rs->fields['pengaju'] && $pengid==$rs->fields['pengid'])
      {
        if (round($rs->fields['amount']) == 0)
        {
          $rs->moveNext();
          continue;
        }
        
        $ada = true;
        
        $amount = $rs->fields['amount'];
				$saldo += $amount;
				$ttl_amount +=  $amount;
		$detailRow[$rs->fields['pengaju']]['name'] = $rs->fields['name'];
		if($rs->fields['ptj_code'] != '') {
			if(!isset($detailRow[$rs->fields['pengaju']]['dipakai'])) $detailRow[$rs->fields['pengaju']]['dipakai'] = 0;
			$detailRow[$rs->fields['pengaju']]['dipakai'] +=  $amount;
		} else {
			if(!isset($detailRow[$rs->fields['pengaju']]['saldo'])) $detailRow[$rs->fields['pengaju']]['saldo'] = 0;
			$detailRow[$rs->fields['pengaju']]['saldo'] +=  $saldo;
		}


        
				
        $rs->moveNext();
       
				$detail = true;
      }
			
			if(!$detail)
        continue;
			
            
    }
		
		if (!$ada)
        $tpl->assign('row','');
    	if(!isset($detailRow)) $detailRow = array();
		foreach($detailRow as $d => $r) {
			$tpl->assignDynamic('row', array(
	          'no'      	=> ++$i,
	          'vpengaju'  => $detailRow[$d]['name'],
	          'saldoawal'	=>($xls)?$detailRow[$d]['saldo']:$this->format_money($base,$detailRow[$d]['saldo']),
			  'saldo'			=>	($xls) ? $detailRow[$d]['saldo']-($detailRow[$d]['dipakai']*-1) : $this->format_money($base,( $detailRow[$d]['saldo']-($detailRow[$d]['dipakai']*-1) )),
	          'myamount'	=> ($xls)?$detailRow[$d]['dipakai']*-1:$this->format_money($base,$detailRow[$d]['dipakai']*-1),	
	        ));

	        $tpl->parseConcatDynamic('row');
	    }
		
		$tpl->assign(array(
			'pengaju'			=>	$rs_pengaju->getMenu2('pengaju',$pengaju_v,true, false, 0, 'class="textbox"'),
			'sdate'				=>	$sdate,
			'edate'				=>	$edate,
			'PERTGL'      => "'{$sdate}'",
			'OS'					=>	($os != '')? 'checked':'',
			'SID'					=>	MYSID,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	

}
?>
