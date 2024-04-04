<?php
/** @author: Luki R (luki@terakorp.com)
  */
loadclass('dateparse');

class cashbank extends Keuangan
{
  var $modname = 'Cash Bank';

  function cashbank($base,$submenu='')/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("cashbank: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("cashbank: no submenu '$submenu' function");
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
    else return $this->sub_view_flow($base);
  }/*}}}*/
	
  function sub_cashbank_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub.html");
    $tpl->defineDynamicBlock('lst');
	
		$tpl->assign('SUBMODULENAME' , 'Cash / Bank');
	
    $menus = array(
        #$base->getLang('Cash & Bank Rebursement') => '?mod=cashbank&cmd=add_giro&' . MYSID,
				$base->getLang('Kas Keluar') => '?mod=cashbank&cmd=kas_keluar_list&' . MYSID,
				$base->getLang('List Giro') => '?mod=cashbank&cmd=list_giro&' . MYSID,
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
	
	function sub_add_kas_keluar($base)/*{{{*/
	{
		
		#$base->db->debug = true;
		$tpl = $base->_get_tpl("cashbank_kas_keluar_add.html");
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('giro');
		$cbiid			=	$this->get_var('cbiid');
		$cbiid_tpl	=	$this->get_var('cbiid_tpl');
		
		if($cbiid != '')
		{
			$sql = "SELECT a.cbistatus,to_char(a.cbidate, 'DD-MM-YYYY') as cbidate,a.cbinote,a.bank_id,a.paytype,a.cbistatus
										 , CASE WHEN a.empid IS NOT NULL THEN a.empid
											 ELSE a.coid END as penerima
										 , a.empid,a.coid
										 , b.coaid, b.debet, b.cbdnote
							FROM cashbank_inout a
									 , cashbank_inoutdetail b
							WHERE a.cbiid=b.cbiid AND a.cbitype=6
									AND a.cbiid=$cbiid AND b.debet <> 0 ";
			$rs = $base->dbQuery($sql);
			
			$date 			= $rs->fields['cbidate'];
			$penerima_type = ($rs->fields['empid'] != '')? 1:2;
			$bank_id 		= $rs->fields['bank_id'];
			$coid 			= $rs->fields['coid'];
			$empid 			= $rs->fields['empid'];
			$cbinote		= $rs->fields['cbinote'];
			$paytype		= $rs->fields['paytype'];
			$status			=	$rs->fields['cbistatus'];
			$is_recurring = ($this->get_var('is_recurring')!='t')? "":"checked";
			$recurring_note = $this->get_var('recurring_note');
			
			while(!$rs->EOF)
			{
				++$numline;
				$coaid[]		= $rs->fields['coaid'];
				$cbdnote[] 	= $rs->fields['cbdnote'];
				$amount[] 	= $rs->fields['debet'];
				$rs->moveNext();
			}
			
			$sql_g = "SELECT a.giro_code, to_char(a.giro_due_date, 'DD-MM-YYYY') as giro_due_date
									, to_char(a.giro_date, 'DD-MM-YYYY') as giro_date, a.giro_value
								FROM gl_giro a
								WHERE a.cbiid=$cbiid";
			$rs_g = $base->dbQuery($sql_g);
			
			while(!$rs_g->EOF)
			{
				++$gnumline;
				$giro_code[]		= $rs_g->fields['giro_code'];
				$giro_due_date[] 	= $rs_g->fields['giro_due_date'];
				$giro_value[] 	= $rs_g->fields['giro_value'];
				$rs_g->moveNext();
			}
		}
		else
		{
			if($cbiid_tpl != '')
			{
				$sql = "SELECT a.cbinote,a.bank_id,a.paytype
											 , CASE WHEN a.empid IS NOT NULL THEN a.empid
												 ELSE a.coid END as penerima
											 , a.empid,a.coid
											 , b.coaid, b.debet, b.cbdnote
								FROM cashbank_inout a
										 , cashbank_inoutdetail b
								WHERE a.cbiid=b.cbiid AND a.cbitype=6
										AND a.cbiid=$cbiid_tpl AND b.debet <> 0 ";
				$rs = $base->dbQuery($sql);
			
				$date 			= $this->get_var('date',date("d-m-Y"));
				$penerima_type = ($rs->fields['empid'] != '')? 1:2;
				$bank_id 		= $rs->fields['bank_id'];
				$coid 			= $rs->fields['coid'];
				$empid 			= $rs->fields['empid'];
				$cbinote		= $rs->fields['cbinote'];
				$paytype		= $rs->fields['paytype'];
				$status = $this->get_var('mystatus',2);
				$is_recurring = ($this->get_var('is_recurring')!='t')? "":"checked";
				$recurring_note = $this->get_var('recurring_note');
				
				while(!$rs->EOF)
				{
					++$numline;
					$coaid[]		= $rs->fields['coaid'];
					$cbdnote[] 	= $rs->fields['cbdnote'];
					$amount[] 	= $rs->fields['debet'];
					$rs->moveNext();
				}
				
				$sql_g = "SELECT a.giro_code, to_char(a.giro_due_date, 'DD-MM-YYYY') as giro_due_date
										, to_char(a.giro_date, 'DD-MM-YYYY') as giro_date, a.giro_value
									FROM gl_giro a
									WHERE a.cbiid=$cbiid_tpl";
				$rs_g = $base->dbQuery($sql_g);
				
				while(!$rs_g->EOF)
				{
					++$gnumline;
					$giro_code[]		= $rs_g->fields['giro_code'];
					$giro_due_date[] 	= $rs_g->fields['giro_due_date'];
					$giro_value[] 	= $rs_g->fields['giro_value'];
					$rs_g->moveNext();
				}
			}
			else
			{
				$date 			= $this->get_var('date',date("d-m-Y"));
				$penerima_type = $this->get_var('penerima_type');
				$bank_id 		= $this->get_var('bank_id',1);
				$coid 			= $this->get_var('coid');
				$empid 			= $this->get_var('empid');
				$cbinote		= $this->get_var('cbinote');
				$ttl_amount = $this->get_var('ttl_amount',0);
				$paytype		= $this->get_var('paytype');
				$giro_code	=	$this->get_var('giro_code', array());
				$giro_due_date = $this->get_var('giro_due_date', array());
				$giro_value = $this->get_var('giro_value', array());
				$ttl_giro = $this->get_var('ttl_giro',0);
				$coaid		= $this->get_var('coaid', array());
				$cbdnote = $this->get_var('cbdnote', array());
				$amount = $this->get_var('amount', array());
				$status = $this->get_var('mystatus',2);
				$numline = $this->get_var('numline',0);
				$gnumline = $this->get_var('gnumline',0);
				$is_recurring = ($this->get_var('is_recurring')!='t')? "":"checked";
				$recurring_note = $this->get_var('recurring_note');
			}
		}
		
		
		
		$imgStatus 	= "<img src='images/mark".$status.".gif' width='16' height='16' />&nbsp;&nbsp;";
		
		if($status==1)
		{
			$mystatus = $imgStatus.'Cancelled';
			$tpl->defineDynamicBlock('cancel');
			$tpl->assign('cancel','');
			$reado = '';
			$disabled = '';
		}
		else if($status==2)
		{
			$mystatus = $imgStatus.'Not Processed';
			$tpl->defineDynamicBlock('cancel');
			$tpl->assign('cancel','');
			$reado = '';
			$disabled = '';
		}
		else if($status==4)
		{
			$mystatus = $imgStatus.'Processed';
			$tpl->defineDynamicBlock('save','add');
			$tpl->defineDynamicBlock('add');
			$tpl->assign('save','');
			$tpl->assign('add','');
			$reado = 'readonly';
			$disabled = 'disabled';
		}
		
		$rs_coa = $base->dbQuery("SELECT a.coacode ||' '|| a.coaname as coaname, a.coaid
															FROM gl_coa a
																	 LEFT JOIN gl_default_coa b ON b.default_account=a.default_account
															WHERE a.is_valid='t' AND a.allow_post='t' AND (a.default_account IS NULL
																		OR (b.is_mandatory <> 't' OR b.default_account='B_ASSET_ACCT'))
															ORDER BY a.coacode");
		
		#$rs_bank = $base->dbQuery("select coname,coid from company0 where is_bank=true"); 
		$sql_bank = "SELECT a.coacode||' '||a.coaname,b.coid
      FROM gl_coa a
			left join company0 b on a.coaid=b.reffid
			WHERE b.is_bank=true";
    $rs_bank = $base->dbquery($sql_bank);
		
		$bank_acc = $base->dbGetOne("SELECT c.coacode ||' '|| c.coaname
																 FROM gl_coa a, company0 b, gl_coa c
																 WHERE a.coaid=b.reffid AND a.linked_coaid=c.coaid AND b.coid=".$bank_id);
		
		$sql_supp = "select distinct a.nama_supp||'-'||a.kode_supp as coconame,a.coid
      from mst_supplier a, gl_ap_ar b WHERE a.coid = b.coid and b.mytype IN (1,3,5)
      ";
    
		$rs_supp = $base->dbQuery($sql_supp);
		
		$sql = "SELECT 'Cash / Tunai', 1 as payment_type UNION 
      SELECT 'Giro', 2 as payment_type 
      ORDER BY payment_type";
    $rp = $base->dbQuery($sql);
		
		$rs_emp = $base->dbQuery("SELECT b.name_real||' '||b.pid, a.empid
															FROM emp a, person b WHERE a.pid=b.pid
															ORDER BY UPPER(b.name_real)");
		
		/*$gcid = $base->dbGetOne("SELECT b.curid 
      FROM gl_coa a 
      left join company0 b on a.coaid=b.reffid 
      WHERE b.is_bank=true and b.coid={$bank_id}");*/
		
		if ($gnumline == 0) $gnumline = 1;
    if ($this->get_var('real_addline_g') != '') $gnumline += 1;
		
		
		$ttl_giro = 0;
		if($paytype==2)
		{
			for($g=0; $g<$gnumline; $g++)
			{
				$tpl->assignDynamic('giro',array(
					'GLGID'		=>	$g,
					'girocode'	=>	$giro_code[$g],
					'giro_due_date'	=>	$giro_due_date[$g],
					'giro_value'	=>	$giro_value[$g],
				));
				$tpl->parseConcatDynamic('giro');
				$ttl_giro += $giro_value[$g];
			}
		}
		else
			$tpl->assign('giro','');
		
		
		if ($numline == 0) $numline = 5;
    if ($this->get_var('real_addline') != '') $numline += 5;
		
		$tamount = 0;
		for($i=0; $i<$numline; $i++)
		{
			$rs_coaid[$i] = $rs_coa;
			$tpl->assignDynamic('row', array(
				'CBIDID'		=>	$i,
				'COA'				=>	$rs_coaid[$i]->getMenu2('coaid['.$i.']',$coaid[$i],true,false,0, 'class="textbox" style="width:250px;" {disabled} onchange="if(this.value != \'\' ) {MWJ_findObj(\'cbdnote['.$i.']\').disabled=false; MWJ_findObj(\'amount['.$i.']\').disabled=false;} else {MWJ_findObj(\'cbdnote['.$i.']\').disabled=true; MWJ_findObj(\'amount['.$i.']\').disabled=true;}"'),
				'CBDNOTE'		=>	$cbdnote[$i],
				'AMOUNT'		=>	$amount[$i],
			));
			$tpl->parseConcatDynamic('row');
			$tamount += $amount[$i];
		}
		
		$tpl->assign(array(
			'title'		=>	'Pengeluaran Kas & Bank',
			'SUPP'		=>	$rs_supp->getMenu2('coid',$coid,false,false,0, 'class="textbox" style="width:200px;" {disabled}'),
			'BANK'		=>	$rs_bank->getMenu2('bank_id',$bank_id,false,false,0, 'class="textbox" onchange="frm.submit();" {disabled}'),
			'paytype'	=>	$rp->getMenu2('paytype', 
        $paytype, false, false, 0, 'class="box" onChange="frm.submit();" {disabled}'),
			'EMP'			=>	$rs_emp->getMenu2('empid',$empid,false,false,0, 'class="textbox" style="width:200px;" {disabled}'),
			'BANK_ACC'	=>	($paytype=='2')?$bank_acc:'',
			'NUMLINE'	=>	$numline,
			'GNUMLINE'	=>	$gnumline,
			'DATE'		=>	$date,
			'SID'			=>	MYSID,
			'CMD'			=>	'add_kas_keluar',
			'showt'		=>	$showt,
			'DATE'		=>	$date,
			'NOTE'		=>	$cbinote,
			'ttl_giro'	=>	$ttl_giro,
			'cbiid'			=>	$cbiid,
			'status'		=>	$mystatus,
			'reado'			=>	$reado,
			'disabled'	=>	$disabled,
			'giro_status'	=>	0,
			'TAMOUNT'			=>	$tamount,
			'ttl_amount'	=>	$tamount,
			'MSG'				=>	$msg,
			'PEN1'			=>	($penerima_type==1)?'selected':'',
			'PEN2'			=>	($penerima_type==2)?'selected':'',
			'REC'				=>	$is_recurring,
			'RECNOTE'		=>	$recurring_note,
		));
		
		$this->tpl = $tpl;
	
	}/*}}}*/
	
	function sub_add_kas_keluar_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		#print_r($this->P);
		#die();
		$coaid 			= array_filter($this->get_var('coaid')); // array_filter untuk remove data yang kosong.
		$cbdnote 		= $this->get_var('cbdnote');
		$amount 		= $this->get_var('amount');
		$giro_code 	= $this->get_var('giro_code');
		$giro_due_date = $this->get_var('giro_due_date');
		$giro_value = $this->get_var('giro_value');
		$penerima_type = $this->get_var('penerima_type');
		$cbiid = $this->get_var('cbiid',0);
		$cbistatus = $this->get_var('mystatus');
		$new_cbiid = ($cbiid==0)?$base->dbGetOne("SELECT nextval('cashbank_inout_cbiid_seq'::regclass)"):$cbiid;
		
		$rec = array(
			'cbiid'				=>	$new_cbiid,
			'create_id'		=>	$_SESSION['userdata']->pid,
			'pay_date'		=>	$this->get_var('date'),
			'bank_id'			=>	$this->get_var('bank_id'),
			'pay_type'		=>	$this->get_var('paytype'),
			'empid'				=>	($penerima_type==1)?$this->get_var('empid'):NULL,
			'coid' 				=>	($penerima_type==2)?$this->get_var('coid'):NULL,
			'paytype'			=>	$this->get_var('paytype'),
			'cbinote'			=>	$this->get_var('cbinote'),
			'cbitype'			=>	-6,
			'cbistatus'		=>	$cbistatus,
			'is_recurring'=>	$this->get_var('is_recurring'),
			'recurring_note'	=>	$this->get_var('recurring_note'),
		);
		$sql 	= "SELECT * FROM cashbank_inout WHERE cbiid=$cbiid";
		$rs		= $base->dbQuery($sql);
		
		if($rs->EOF)
		{
			$sqli[] = $base->db->getInsertSql($rs,$rec);
		}
		else
		{
			$sqli[] = $base->db->getUpdateSql($rs,$rec);
		}
			
		
		$sql_d = "SELECT * FROM cashbank_inoutdetail WHERE cbiid=$cbiid";
		$rs_d  = $base->dbQuery($sql_d);
		
		//gunab: untuk update di detail, delete dulu datanya baru lakukan insert yang baru.
		if(!$rs_d->EOF)
			$sqli[] = "DELETE FROM cashbank_inoutdetail WHERE cbiid=$cbiid";
		
		//do insert detail
		foreach($coaid as $k => $v)
		{
			$rec_d[$k] = array(
				'coaid'				=>	$v,
				'cbdnote'			=>	$cbdnote[$k],
				'debet'				=>	$amount[$k],
				'cbiid'				=>	$new_cbiid,
				'create_id'		=>	$_SESSION['userdata']->pid,
			);
			$tamount += $amount[$k];
			$sqli[] = $base->db->getInsertSql($rs_d, $rec_d[$k]);
		}
		
		//insert credit untuk bank
		if($this->get_var('paytype')==1)
			$coaid_bank = $base->dbGetOne("SELECT b.coaid FROM company0 a, gl_coa b WHERE a.reffid=b.coaid AND coid=" . $this->get_var('bank_id'));
		else
			$coaid_bank = $base->dbGetOne("SELECT b.linked_coaid FROM company0 a, gl_coa b WHERE a.reffid=b.coaid AND coid=" . $this->get_var('bank_id'));
			
		$rec_cr = array(
			'coaid'				=>	$coaid_bank,
			'cbdnote'			=>	$this->get_var('cbinote'),
			'credit'			=>	$tamount,
			'cbiid'				=>	$new_cbiid,
			'create_id'		=>	$_SESSION['userdata']->pid,
		);
		$sqli[] = $base->db->getInsertSql($rs_d, $rec_cr);
		
		// reset data di gl_giro untuk update
		$sqli[] = "DELETE FROM gl_giro WHERE cbiid=$cbiid";
		
		// do insert giro jika paytype = giro.
		if($this->get_var('paytype')==2)
		{
			$sql_g = "SELECT * FROM gl_giro WHERE cbiid=$cbiid";
			$rs_g = $base->dbQuery($sql_g);
			foreach($giro_code as $k2 => $v2)
			{
				$rec_g[$k2] = array(
					'giro_code'			=>	$v2, 
					'giro_due_date'	=>	$giro_due_date[$k2],
					'giro_date'			=>	$this->get_var('date'),
					'giro_value'		=>	$giro_value[$k2],
					'cbiid'					=>	$new_cbiid,
					'create_id'			=>	$_SESSION['userdata']->pid,
					'modify_id'			=>	$_SESSION['userdata']->pid,
					'giro_status'		=>	2,
					'bank_coid'			=>	$this->get_var('bank_id'),
					'gcid'					=>	0,
					'empid'					=>	($penerima_type==1)?$this->get_var('empid'):"",
					'supplier_coid'	=>	($penerima_type==2)?$this->get_var('coid'):"",
				);
				$sqli[] = $base->db->getInsertSql($rs_g, $rec_g[$k2]);
			}
		}
		
		//gunab: update cbitype untuk mengaktifkan trigger
		$sqli[] = "UPDATE cashbank_inout SET cbitype=6 WHERE cbiid=$new_cbiid";
		
		$base->db->begintrans();
		foreach($sqli as $key => $val)
		{
			$ok = $base->dbQuery($val);
			if (!$ok)
			{ 
				$base->db->rollBackTrans();
				$this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);	 
				break;
			}
		}
		
		if($ok)
		{
			$base->db->commitTrans();
			die("<script language='javascript'>window.location.replace('?mod=cashbank&cmd=kas_keluar_list&".MYSID."');</script>");
		}
		
	}/*}}}*/
	
	function sub_cancel_kas_act($base)/*{{{*/
	{
		$cbiid = $this->get_var('cbiid',0);
		
		$rec = array(
			'modify_id'		=>	$_SESSION['userdata']->pid,
			'modify_time'	=>	date("d-m-Y H:i:s"),
			'cbistatus'		=>	1,
		);
		$rs = $base->dbQuery("SELECT * FROM cashbank_inout WHERE cbiid=$cbiid");
		$sqlu[] = $base->db->getUpdateSql($rs, $rec);
		
		$rec_g = array(
			'modify_id'		=>	$_SESSION['userdata']->pid,
			'modify_time'	=>	date("d-m-Y H:i:s"),
			'giro_status'	=>	1,
		);
		$rs_g = $base->dbQuery("SELECT * FROM gl_giro WHERE cbiid=$cbiid");
		$sqlu[] = $base->db->getUpdateSql($rs_g, $rec_g);
		
		$base->db->begintrans();
		foreach($sqlu as $key => $val)
		{
			$ok = $base->dbQuery($val);
			if (!$ok)
			{ 
				$base->db->rollBackTrans();
				$this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);	 
				break;
			}
		}
		
		if($ok)
		{
			$base->db->commitTrans();
			die("<script language='javascript'>window.location.replace('?mod=cashbank&cmd=kas_keluar_list&".MYSID."');</script>");
		}
		
	}/*}}}*/
	
	function sub_kas_keluar_list($base)/*{{{*/
	{
		loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
		#$base->db->debug = true;
		$urladd = "?mod=cashbank&cmd=add_kas_keluar";
		
		$sql = "SELECT to_char(a.cbidate, 'Dy DD, Mon YYYY') as date,
									 CASE WHEN a.empid IS NOT NULL THEN get_name(c.pid)
									 ELSE d.nama_supp END as penerima
									 , f.coaname as bank, CASE WHEN a.paytype=1 THEN 'Cash/Tunai' ELSE 'Giro ' END as paytype
									 , a.cbinote
									 , SUM(COALESCE(b.debet,0)) as jumlah
									 , get_list_status('list_cashbank',a.cbistatus,'{$urladd}&mystatus='||a.cbistatus||'&cbiid='||a.cbiid||'&".MYSID."') as status
									 , a.cbiid
						FROM cashbank_inout a
								 LEFT JOIN emp c ON a.empid=c.empid
								 LEFT JOIN mst_supplier d ON a.coid=d.coid
								 , cashbank_inoutdetail b, company0 e, gl_coa f
						WHERE a.cbiid=b.cbiid AND a.cbitype=6 AND a.bank_id=e.coid AND e.reffid=f.coaid {OWHERE}
						GROUP BY a.cbiid, a.cbidate,a.empid,c.pid,d.nama_supp,e.coname,a.paytype,a.cbinote,a.cbistatus,f.coaname
						ORDER BY a.cbidate";
   
		//hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_fa','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    #$ag->modval['list']['orderby'] = "f[date]";
		$ag->modval['list']['row_pkey'] = "f[]=cbiid";
		$ag->modval['list']['gridHeader'] = "f[]=Tanggal&f[]=Penerima&f[]=Bank&f[]=Cara Pembayaran&f[]=Keterangan&f[]=Jumlah&f[]=Status";
		$ag->modval['list']['add_url'] = "?mod=cashbank&cmd=add_kas_keluar";
		$ag->modval['list']['add_title'] = " Add Kas Keluar";
    $ag->modval['list']['title'] = " List Kas Keluar";
		$ag->modval['list']['search_fields'] = "f[coname]=Bank&f[cbidate]=Tanggal(yyyy-mm-dd)";
		#$ag->modval['list']['search_date_range'] = "f[startdate]=y";
		$ag->modval['list']['filter_fields'] = "f[cbistatus@eq@2]=Not Processed&f[cbistatus@eq@1]=Cancelled&f[cbistatus@eq@4]=Processed&f[cbistatus@neq@-1]=ALL";   
    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
				<img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed &nbsp;&nbsp;
				<img src="images/mark1.gif" width="16" height="16" align="absmiddle"> Cancelled &nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Processed&nbsp;&nbsp;
				</td></tr></table>');
    $tpl->parseConcat();
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_list_giro($base)/*{{{*/
	{
		loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
		#$base->db->debug = true;
		$urladd = "?mod=cashbank&cmd=cashing_check";
		
		$sql = "SELECT a.giro_code, to_char(a.giro_date, 'Dy DD, Mon YYYY'), to_char(a.giro_due_date, 'Dy DD, Mon YYYY')
									 , f.coaname as coname
									 , CASE WHEN b.empid IS NOT NULL THEN get_name(c.pid)
										 ELSE d.nama_supp END as penerima
									 , a.giro_value
									 , get_list_status('list_giro',CASE WHEN a.giro_status=2 AND DATE(NOW()) > DATE(a.giro_due_date) THEN 5
                                       ELSE a.giro_status END,'{$urladd}&glgid='||a.glgid||'&".MYSID."') as status, a.glgid
						FROM gl_giro a, cashbank_inout b
								 LEFT JOIN emp c ON b.empid=c.empid
								 LEFT JOIN mst_supplier d ON b.coid=d.coid
								 , company0  e, gl_coa f
						WHERE a.cbiid=b.cbiid AND (b.cbistatus=4 OR b.cbistatus=1) AND a.bank_coid=e.coid AND e.reffid=f.coaid {OWHERE}";
   
		//hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_fa','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    #$ag->modval['list']['orderby'] = "f[date]";
		$ag->modval['list']['row_pkey'] = "f[]=glgid";
		$ag->modval['list']['gridHeader'] = "f[]=Giro#&f[]=Giro Date&f[]=Giro Due Date&f[]=Bank&f[]=Assign To&f[]=Amount&f[]=Status";
		#$ag->modval['list']['add_url'] = "?mod=cashbank&cmd=add_kas_keluar";
		#$ag->modval['list']['add_title'] = " Tambah Kas Keluar";
    $ag->modval['list']['title'] = " List Giro";
		$ag->modval['list']['search_fields'] = "f[coname]=Bank&f[cbidate]=Tanggal(yyyy-mm-dd)";
		#$ag->modval['list']['search_date_range'] = "f[startdate]=y";
		$ag->modval['list']['filter_fields'] = "f[giro_status@eq@2]=UnAssigned&f[giro_status@eq@4]=Assigned&f[giro_status@eq@1]=Deleted&f[giro_status@neq@-1]=ALL";   
    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
				<img src="images/mark2.gif" width="16" height="16" align="absmiddle"> UnAssigned &nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Assigned&nbsp;&nbsp;
				<img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Deleted&nbsp;&nbsp;
				<img src="images/mark5.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Unassigned and Over Due Date&nbsp;&nbsp;
				</td></tr></table>');
    $tpl->parseConcat();
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_cashing_check($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('cashing_check.html');
		$glgid = $this->get_var('glgid',0);
		$msg = $this->get_var('msg');
		
		$sql = "SELECT a.giro_code,to_char(a.giro_date, 'DD-MM-YYYY')as giro_date
									, to_char(a.giro_due_date, 'DD-MM-YYYY')as giro_due_date,format_money(a.giro_value) as giro_value,a.giro_status
									 , f.coacode||' '||f.coaname as coname,c.coid, CASE WHEN b.empid IS NOT NULL THEN get_name(d.pid) ELSE e.nama_supp END as penerima
									 , a.giro_status
						FROM gl_giro a, cashbank_inout b
								 LEFT JOIN emp d ON b.empid=d.empid
								 LEFT JOIN mst_supplier e ON b.coid=e.coid
								 , company0 c, gl_coa f
						WHERE a.cbiid=b.cbiid AND b.bank_id=c.coid AND c.reffid=f.coaid
									AND a.glgid=$glgid ";
		$rs = $base->dbQuery($sql);
		
		$stat = $rs->fields['giro_status'];
		$status 	= "<img src='images/mark".$stat.".gif' width='16' height='16' />&nbsp;&nbsp;";
		
		switch($stat)
		{
			case 1:
				$status .= 'Deleted'; break;
			case 2:
				$status .= 'UnAssigned'; break;
			case 4:
				$status .= 'Assigned'; break;
			case 5:
				$status .= 'Unassigned and Over Due Date'; break;
			default: $status .= '';
		}
		
		if($stat==4 || $stat==1)
		{
			$tpl->defineDynamicBlock('save');
			$tpl->assign('save', '');
		}
		
		$bank_acc = $base->dbGetOne("SELECT c.coacode ||' '|| c.coaname
																 FROM gl_coa a, company0 b, gl_coa c
																 WHERE a.coaid=b.reffid AND a.linked_coaid=c.coaid AND b.coid=".$rs->fields['coid']);
		
		$tpl->assign(array(
			'DATE'		=>	$rs->fields['giro_date'],
			'DDATE'		=>	$rs->fields['giro_due_date'],
			'GIRO'		=>	$rs->fields['giro_code'],
			'AMOUNT'	=>	$rs->fields['giro_value'],
			'PENERIMA'	=>	$rs->fields['penerima'],
			'BANK'		=>	$rs->fields['coname'],
			'STATUS'	=>	$status,
			'GLGID'		=>	$glgid,
			'CMD'			=>	'list_giro',
			'mystatus' => $stat,
			'SID'			=>	MYSID,
			'MSG'			=>	$msg,
			'title'		=>	'Giro Detail',
			'BANK_ACC'	=>	$bank_acc,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_cashing_check_act($base)/*{{{*/
	{
		$glgid = $this->get_var('glgid');
		
		$rec = array(
			'giro_status'	=>	$this->get_var('mystatus'),
			'giro_due_date'	=>	$this->get_var('due_date'),
		);
		
		$rs = $base->dbQuery("SELECT giro_status,giro_due_date FROM gl_giro WHERE glgid=$glgid");
		$sqli = $base->db->getUpdateSql($rs,$rec);
		
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqli);
		if(!$ok)
		{
			$base->db->rollBackTrans();
			$this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);
			break;
		}
		else
		{
			$base->db->commitTrans();
			die("<script language='javascript'>window.location.replace('?mod=cashbank&cmd=list_giro&".MYSID."');</script>");
		}
	}/*}}}*/
	
	function sub_popup_recurring($base)/*{{{*/
	{
		loadclass('modules.autogen');
		$tpl = $base->_get_tpl('one_var.html');
		
		$tpl->assign('ONE','<div id="ContentPop"><div id="tableIn">');$tpl->parseConcat();
		
		$sql = "SELECT to_char(a.cbidate, 'Dy DD, Mon YYYY') as date
							, a.recurring_note
							, a.cbiid as cbiid_tpl
						FROM cashbank_inout a
						WHERE a.cbitype=6 AND a.is_recurring='t' {OWHERE}
						ORDER BY a.cbidate";
						
		$ag = new autogen($base,'dummy');
		$ag->sub_preprocess($base,'popup_recurring','list');
		$ag->modval['list']['title'] = "Select Recurring Trans";
		$ag->modval['list']['sql'] = $sql;
		$ag->modval['list']['gridHeader'] = "f[]=Date&f[]=Recurring Note";
		$ag->modval['list']['row_pkey'] = "f[]=cbiid_tpl"; // hack primary key
		$ag->modval['list']['search_fields'] = "f[cbidate]=Date&f[recurring_note]=Recurring Note";
		
	/*		$ag->modval['list']['row_cmds'] = "f[]=<input type='button' class='button' value='SELECT' onClick='window.location.replace(\"\?mod=accounting_noheader\&cmd=fill_recurring{ROWID}\");'>";
	*/		
		$ag->modval['list']['row_cmds'] = "f[]=<input type='button' class='button' value='SELECT' onClick='window.opener.location.replace(\"\?mod=cashbank\&cmd=add_kas_keluar\&".MYSID."{ROWID}\"); window.close();'>";
		
		$ag->do_list($base);
		$tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
		$tpl->assign('ONE','</div></div>');$tpl->parseConcat();
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_cashbank_terima($base)/*{{{*/
	{
		
	}/*}}}*/

}

?>
