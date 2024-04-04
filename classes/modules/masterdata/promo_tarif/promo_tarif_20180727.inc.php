<?php

loadClass('navbar.teranavbar');
loadClass('dateparse');
require_once(KCFG_BASEDIR . '/templates/v5/modules/tera.php');

class promo_tarif extends masterdata
{
  var $tpl     = "";
  var $modname = "Promo Tarif";
  var $errmsg  = "";  
  var $discount_type = array(
  						'd' => 'Disc. All',
  						'f' => 'Disc. Dr.',
  						's' => 'Disc. R.S.',
  						);

  //parameter 'base' is a caller class that extends base class
  function promo_tarif(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("masterdata: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("masterdata promo: no submenu '$submenu' function");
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
    else return $this->sub_promo_tarif_list($base);
  }/*}}}*/
  
  
  function sub_promo_tarif_list($base)/*{{{*/
  {
	$tpl = $base->_get_tpl("promo_tarif.html");
	$tpl->defineDynamicBlock('row');
	
	$dp = new dateparse;
	
	$plname		= $this->get_var('plname');
	$pmcode		= $this->get_var('pmcode');
	$pgid		= $this->get_var('pgid');
	$ptid		= $this->get_var('ptid');
	
	$sql = "SELECT pgname,pgid FROM promo_group order by pgid";
	$rsc = $base->dbquery($sql);
	$cmbgroup = $rsc->getMenu2('pgid', $pgid,true,false);
	
	$sql = "SELECT ptname ,ptid FROM promo_type order by ptid";
	$rst = $base->dbquery($sql);
	$cmbtipe = $rst->getMenu2('ptid', $ptid,true,false);
	
	$tpl->assign(array(
		'TITLE'		=> $base->getlang('List Promo'),
		'CPLNAME'	=> $plname,
		'CPMCODE'	=> $pmcode,
		'CMBGROUP'	=> $cmbgroup,
		'CMBTIPE'	=> $cmbtipe,
		'No'		=> $base->getlang('No'),
		'Edit'		=> $base->getlang('Edit'),
		'Tambah'    => $base->getlang('Tambah'),
		'SID'		=> MYSID,
	));
	
	$sql_filter = "";
	
	if($plname!='')
		$sql_filter .= " AND LOWER(a.plname) LIKE '%".strtolower($plname)."%' ";
	
	if($pgid!='')
		$sql_filter .= " AND a.pgid = ".$pgid." ";
	
	if($ptid!='')
		$sql_filter .= " AND a.ptid = ".$ptid." ";
	
	$sql = "SELECT a.*,b.pgname
				,(SELECT COUNT(*) FROM promo_member c WHERE c.plid=a.plid) AS real_qty
				, c.ptname
			FROM promo_list a,
					promo_group b, 
					promo_type c
			WHERE a.pgid=b.pgid AND a.ptid = c.ptid
					".$sql_filter."
			ORDER BY is_valid DESC, a.pgid, a.plname";
							
	foreach($this->P as $k => $v)
	{
		$add_link .= "&".$k."=".$v;
	}				
	foreach($this->Q as $k => $v)
	{
		if($k!='row' && $k!='mod' && $k!='cmd')
		$add_link .= "&".$k."=".$v;
	}	
	$row = $this->get_var('row',0);
	$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
	global $QUERY_STRING;
	$QUERY_STRING = $link; 
	$p = new TeraNavbar($base);
	$p->show_page_num=true;
	$rs = $p->Execute($sql,'25','25');
	$l = "";
	$links = $p->getlinks("all", "on");
	for ($y = 0; $y < count($links); $y++)
	{
		 $l .= $links[$y] . "&nbsp;&nbsp;";
	}
	$tpl->assign('PREVNEXT',$l);
	
	if($rs->EOF)
		$tpl->assign('row','<tr><td colspan="12">'.$base->getLang('Data Kosong').'</td></tr>');
	
	$no = 1;
	
	while(!$rs->EOF)
	{
	
		$genbutton = '';
		
		if (intval($rs->fields['ptid'])==1)
		{
			$cardbutton = " <input type='button' value='Create' onClick=\"location.href='?mod=promo_tarif&cmd=promo_tarif_member&mode=create&plid=".$rs->fields['plid']."&".MYSID."';\" class=\"btn btn-small btn-default\" >";
			$cardbutton .= " <input type='button' value='Approve' onClick=\"location.href='?mod=promo_tarif&cmd=promo_tarif_member&mode=approve&plid=".$rs->fields['plid']."&".MYSID."';\" class=\"btn btn-small btn-default\" >";			
		}
		else
			$cardbutton = "";
		
		//kalau gift dan voucher bayar, tidak ada detailnya
		if($rs->fields['gift']!='' || $rs->fields['discount_amount'] > 0)
			$btndetail = '';
		else
			$btndetail = '<input type="button" name="rules" value="'.$base->getLang('Detail').'" onClick="window.location.href = \'?mod=promo_tarif&cmd=promo_tarif_detail&plid='.$rs->fields['plid'].'&'.MYSID.'\';" class="btn btn-small btn-default">';
		
		if($rs->fields['pgid']==2)
			$btnpenjamin = '<input type="button" name="rules" value="'.$base->getLang('Penjamin').'" onClick="NewWindow(\'?mod=promo_tarif_popup&cmd=promo_penjamin&plid='.$rs->fields['plid'].'&'.MYSID.'\',\'promo_penjamin\',\'500\',\'600\',\'yes\');return false;" class="btn btn-small btn-default">';		
		else
			$btnpenjamin = "";

		$tpl->assignDynamic('row',array(
			'VNO'				=> $no++,
			'PLID'				=> $rs->fields['plid'],
			'PLNAME'			=> $rs->fields['plname'],
			'VKATEGORI'			=> $rs->fields['pgname'],
			'PLTYPE'			=> $rs->fields['ptname'],
			'PERIOD_FROM'		=> $dp->isodate2string($rs->fields['period_from']),
			'PERIOD_TO'			=> $dp->isodate2string($rs->fields['period_to']),
			'DISCOUNT_AMOUNT'	=> ($rs->fields['discount_amount']=='') ? '' : $this->format_money($base,$rs->fields['discount_amount']),
			'GIFT'				=> $rs->fields['gift'],
			'QTY'				=> $rs->fields['qty'],
			'BTNCARD'			=> $cardbutton,
			'NOTES'				=> $rs->fields['notes'],
			'MODIFY_TIME'		=> $dp->dbtstamp2stringlong($rs->fields['modify_time']),
			'CLASS'				=> ($rs->fields['is_valid']=='t') ? '' : 'bg-color-redlight',
			'BTNDETAIL'			=> $btndetail,
			'BTNPENJAMIN'		=> $btnpenjamin,
		));
		
		$tpl->parseConcatDynamic('row');
		$rs->movenext();
	}
	
	$this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_promo_tarif_add($base)/*{{{*/
  {
	$list_layanan 	= array('RI', 'RJ', 'IGD', 'MCU');

      $tpl = $base->_get_tpl("promo_tarif_add.html");   
    
    $plid   = intval($this->get_var('plid'));


    $sql = "SELECT *, to_char(period_from,'dd-mm-YYYY') as period_from , to_char(period_to,'dd-mm-YYYY') as period_to 
			FROM promo_list WHERE plid=$plid";
    $rs = $base->dbquery($sql);
    if ($rs->EOF) $rs->fields = array();	

    $sql = "SELECT pgname,pgid FROM promo_group order by pgid";
    $rsc = $base->dbquery($sql);
	$cmbcat = $rsc->getMenu2('pgid', $rs->fields['pgid'],true,false,0,' id="pgid"');
	
    $sql = "SELECT ifirm_name,ifirm_id FROM insurance_firm order by ifirm_name";
    $rsc = $base->dbquery($sql);
	$cmbpenjamin = $rsc->getMenu2('ifirm_id', $rs->fields['ifirm_id'],true,false,0,' id="ifirm_id" ');
	
    $sql = "SELECT ptname ,ptid FROM promo_type order by ptid";
    $rst = $base->dbquery($sql);
	$cmbtipe = $rst->getMenu2('ptid', $rs->fields['ptid'],true,false,0,' id="ptid" onchange="disp_qty(this.value);"');
    	
	$myloadscript .= " disp_qty(".(($rs->fields['ptid']=='') ? 1 : $rs->fields['ptid'])."); ";	
	
	//edit
	if($plid > 0)
	{
		$pl_day			= ($rs->fields['pl_day']=='') ? array() : explode(",",$rs->fields['pl_day']);
		$pl_time_from	= $rs->fields['pl_time_from'];
		$pl_time_to		= $rs->fields['pl_time_to'];

		$pl_layanan 	= ($rs->fields['pl_layanan']=='') ? array() : explode(",",$rs->fields['pl_layanan']);
	}
	// add - default keisi
	else
	{
		$pl_day			= array(0,1,2,3,4,5,6);
		$pl_time_from	= '00:00:00';
		$pl_time_to		= '23:59:59';

		$pl_layanan 	= array('RI', 'RJ', 'IGD', 'MCU');
	}
	
	for($x=0;$x<=6;$x++)
	{
		$mycheck = (in_array($x,$pl_day) && $pl_day!='') ? 'checked' : '';
		$tpl->assign('CHKPLDAY'.$x, $mycheck);		
	}

	foreach($list_layanan as $myrow => $myvalue)
	{
		$mycheck = (in_array($myvalue,$pl_layanan)) ? 'checked' : '';
		$tpl->assign('CHKPLLAYANAN_'.$myvalue, $mycheck);				
	}
		
    $tpl->assign(array(           
      'TITLE'     => $base->getlang('Tambah Promo'),
      'Active'    => $base->getlang('Active'),
      'Simpan'    => $base->getlang('Simpan'),
      'Batal'     => $base->getlang('Batal'),
      'selcat' => $cmbcat,
	  'CMBPENJAMIN'	=> $cmbpenjamin,
      'seltipe' => $cmbtipe,
      
      'PLID' => $plid,
      'PERIOD_FROM'    => ($rs->fields['period_from']!='') ? $rs->fields['period_from'] : date('d-m-Y'),
      'PERIOD_TO'    => ($rs->fields['period_to']!='') ? $rs->fields['period_to'] : date('d-m-Y'),
      'PLNAME'  => $rs->fields['plname'],
	  'PLTIMEFROM'	=> $pl_time_from,
	  'PLTIMETO'	=> $pl_time_to,
      'DISCOUNT_AMOUNT' => $rs->fields['discount_amount'],
      'QTY' => $rs->fields['qty'],
      'GIFT' => $rs->fields['gift'],
	  
	  'CHKPLPAKAI1'	=> ($rs->fields['pl_pakai']=='1' || $rs->fields['pl_pakai']=='') ? 'checked' : '',
	  'CHKPLPAKAI2'	=> ($rs->fields['pl_pakai']=='2') ? 'checked' : '',
	  
      'CHKTRUE'   => ($rs->fields['is_valid']=='t') ? 'checked' : '',
      'CHKFALSE'    => ($rs->fields['is_valid']=='f') ? 'checked' : '',
	  
      'NOTES'  => $rs->fields['notes'],
      'LOADSCRIPT'	  => $myloadscript,
	  
      'SID'     => MYSID,
    ));
    
      $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_promo_tarif_act($base)/*{{{*/
  {
	//$base->db->debug = true;
    
    $base->db->beginTrans();
    
    $plid		= intval($this->get_var('plid'));
    $pgid		= intval($this->get_var('pgid'));
    $ptid		= intval($this->get_var('ptid'));
    $ifirm_id	= $this->get_var('ifirm_id');
    $pl_day		= $this->get_var('pl_day');
    $pl_layanan	= $this->get_var('pl_layanan');
	$pl_pakai	= $this->get_var('pl_pakai');
		
    $discount_amount	= intval($this->get_var('discount_amount',0));
    $qty   				= intval($this->get_var('qty',0));
	
    $rec = $this->P;
    
    $rec['discount_amount']	= ($discount_amount==0) ? NULL : $discount_amount;
    $rec['ptid']			= $ptid;
    $rec['qty']				= ($ptid==1 && $qty > 0) ? $qty : NULL;
    $rec['ifirm_id']		= ($pgid==2 && $ifirm_id > 0) ? $ifirm_id : NULL;
    $rec['pl_pakai']		= ($ptid==2) ? NULL : $pl_pakai;
	
    $rec['modify_id']       = $this->S['userdata']->pid;
    $rec['modify_time']     = 'now()';
	$rec['pl_day']			= is_array($pl_day) ? implode(",", $pl_day) : NULL;
	$rec['pl_layanan']		= is_array($pl_layanan) ? implode(",", $pl_layanan) : NULL;
    	
    if($plid=='0')// add
    {				
      $sql = "SELECT * FROM promo_list WHERE 1=2";
      $rs = $base->dbquery($sql);
      $sql = $base->db->getInsertSQL($rs, $rec);
      $ok  = $base->dbQuery($sql);  
    }
    else // edit
    {
      //todo: check terahdap data yg sidah terjadi

      $sql = "SELECT * FROM promo_list WHERE plid=$plid";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->dbquery($sql);      
      $sql = $base->db->getUpdateSQL($rs, $rec);
      $ok  = $base->dbQuery($sql);  
    }
                      
    /*-----------------DEBUG-----------------*/
    if($base->db->debug)
    {
      $base->db->rollBackTrans();
      die('DEBUG');
    }
    /*-----------------DEBUG-----------------*/
    
    if($ok)
    {
      $base->db->CommitTrans();   
      $error_msg = 'Data telah disimpan.';
    }
    else
    {
      $base->db->rollBackTrans();   
      $error_msg = 'Data GAGAL disimpan.';
    }
    
    die("<script> alert('".$error_msg."'); window.close(); window.opener.location.reload(); </script>");
  }/*}}}*/

	function sub_promo_penjamin($base)/*{{{*/
	{
		$plid			= intval($this->get_var('plid'));

		$tpl = $base->_get_tpl("promo_penjamin.html");
		$tpl->defineDynamicBlock('row');

	    $sql = "SELECT ifirm_name,ifirm_id FROM insurance_firm order by ifirm_name";
	    $rsc = $base->dbquery($sql);
		$cmbpenjamin = $rsc->getMenu2('ifirm_id', $rs->fields['ifirm_id'],true,false,0,' id="ifirm_id" ');

		$tpl->assign(array(						
			'TITLE' => $base->getlang('PROMO PENJAMIN'),
			'PLID'	=> $plid,
			'SID'	=> MYSID,

			'CMBPENJAMIN'	=> $cmbpenjamin,
		));
				
		$sql = "SELECT * 
				FROM promo_list_firm a,
					 insurance_firm b
				WHERE a.plid = ".$plid." AND a.ifirm_id = b.ifirm_id
				ORDER BY b.ifirm_name ";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="2">'.$base->getLang('Data Kosong').'</td></tr>');

		$no = 1;

		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO' 		=> $no++,
				'VFIRMNAME' => $rs->fields['ifirm_name'],	
				'PLID'		=> $plid,
				'PLFID'		=> $rs->fields['plfid'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_promo_penjamin_act($base)/*{{{*/
	{
		//$base->db->debug = true;

	    $plid		= intval($this->get_var('plid'));
	    $ifirm_id	= intval($this->get_var('ifirm_id'));

		if($ifirm_id=='')
		{
	    	die("<script> alert('Pilih Penjamin.'); window.location.replace('?mod=promo_tarif_popup&cmd=promo_penjamin&plid=".$plid."'); </script>");
		}

	    $base->db->beginTrans();	    
			
	    $rec = array();
	    
	    $rec['plid']			= $plid;
	    $rec['ifirm_id']		= $ifirm_id;
	    
	    $cek_plfid = $base->dbGetOne("SELECT plfid FROM promo_list_firm WHERE plid = ".$plid." AND ifirm_id = ".$ifirm_id);

	    if($cek_plfid=='')// add
	    {				
	      $sql = "SELECT * FROM promo_list_firm WHERE 1=2";
	      $rs = $base->dbquery($sql);
	      $sql = $base->db->getInsertSQL($rs, $rec);
	      $ok  = $base->dbQuery($sql);  
	    }
	    else // edit
	    {
	      $sql = "SELECT * FROM promo_list_firm WHERE plid = ".$plid." AND ifirm_id = ".$ifirm_id;
	      $rs = $base->dbquery($sql);      
	      $sql = $base->db->getUpdateSQL($rs, $rec);
	      $ok  = $base->dbQuery($sql);  
	    }
	                      
	    /*-----------------DEBUG-----------------*/
	    if($base->db->debug)
	    {
	      $base->db->rollBackTrans();
	      die('DEBUG');
	    }
	    /*-----------------DEBUG-----------------*/
	    
	    if($ok)
	    {
	      $base->db->CommitTrans();   
	      $error_msg = 'Data telah disimpan.';
	    }
	    else
	    {
	      $base->db->rollBackTrans();   
	      $error_msg = 'Data GAGAL disimpan.';
	    }
	    
	    die("<script> alert('".$error_msg."'); window.location.replace('?mod=promo_tarif_popup&cmd=promo_penjamin&plid=".$plid."'); </script>");
	}/*}}}*/

	function sub_promo_penjamin_del($base)/*{{{*/
	{
		//$base->db->debug = true;

	    $plid		= intval($this->get_var('plid'));
	    $plfid		= intval($this->get_var('plfid'));

	    $base->db->beginTrans();	    
		
	    $ok = $base->dbquery("DELETE FROM promo_list_firm WHERE plfid = ".$plfid);
	                      
	    /*-----------------DEBUG-----------------*/
	    if($base->db->debug)
	    {
	      $base->db->rollBackTrans();
	      die('DEBUG');
	    }
	    /*-----------------DEBUG-----------------*/
	    
	    if($ok)
	    {
	      $base->db->CommitTrans();   
	      $error_msg = 'Data telah dihapus.';
	    }
	    else
	    {
	      $base->db->rollBackTrans();   
	      $error_msg = 'Data GAGAL dihapus.';
	    }
	    
	    die("<script> alert('".$error_msg."'); window.location.replace('?mod=promo_tarif_popup&cmd=promo_penjamin&plid=".$plid."'); </script>");
	}/*}}}*/

	function sub_copy_promo_tarif_detail($base)/*{{{*/
	{
		//$base->db->debug = true;
		
		$plid			= intval($this->get_var('plid'));
		$copy_plid		= intval($this->get_var('copy_plid'));
		$rule_type		= $this->get_var('rule_type');
		$rule_status	= $this->get_var('rule_status');
		
		/*echo $plid.'<br>';
		echo $copy_plid.'<br>';
		$this->myprint_r($rule_type);*/
		
		$base->db->beginTrans();
		
		$ok = true;
		
		if($copy_plid=='')
			die("<script>alert('Pilih promo yang akan di copy.');window.location.replace('?mod=promo_tarif&cmd=promo_tarif_detail&plid=".$plid."&".MYSID."');</script>");
		
		if(empty($rule_type))
			die("<script>alert('Pilih tipe yang akan di copy.');window.location.replace('?mod=promo_tarif&cmd=promo_tarif_detail&plid=".$plid."&".MYSID."');</script>");
		else
		{
			$filter_rule = implode(",",$rule_type);
			
			$filter_sama = "";
			
			$mysqlprid = ($rule_status==1) ? "b.prid" : "a.prid" ;
			
			$sql_group_sama = "SELECT ".$mysqlprid."
								FROM promo_rules a
									 LEFT JOIN promo_rules b ON b.plid = ".$copy_plid." AND a.bphid = b.bphid AND a.rule_type = b.rule_type
								WHERE b.prid IS NOT NULL 
										AND a.plid = ".$plid."
										AND a.rule_type = 1";
										
			$sql_range_sama = "SELECT ".$mysqlprid."
								FROM promo_rules a
									 LEFT JOIN promo_rules b ON b.plid = ".$copy_plid." AND a.bphid = b.bphid AND a.rule_type = b.rule_type AND 
												COALESCE(a.price_from,0) = COALESCE(b.price_from,0) AND COALESCE(a.price_to,0) = COALESCE(b.price_to,0)
								WHERE b.prid IS NOT NULL 
										AND a.plid = ".$plid."
										AND a.rule_type = 2";
			$sql_detail_sama = "SELECT ".$mysqlprid."
								FROM promo_rules a
									 LEFT JOIN promo_rules b ON b.plid = ".$copy_plid." AND a.bphid = b.bphid AND a.rule_type = b.rule_type AND 
												COALESCE(a.did,0) = COALESCE(b.did,0) AND a.base_id = b.base_id
								WHERE b.prid IS NOT NULL 
										AND a.plid = ".$plid."
										AND a.rule_type = 3";
			
			// kecuali detail yang sama
			if($rule_status==1)
			{
				// group detail
				$filter_sama .= " AND prid NOT IN (".$sql_group_sama.")";
				
				// range harga
				$filter_sama .= " AND prid NOT IN (".$sql_range_sama.")";
				
				// detail billing
				$filter_sama .= " AND prid NOT IN (".$sql_detail_sama.")";
				
			}			
			// ubah detail yang sama (dengan cara dihapus saja, digantikan dengan yang baru)
			if($rule_status==2)
			{				
				// group detail
				$sql_del = "DELETE FROM promo_rules WHERE prid IN (".$sql_group_sama.")";
				$ok = $base->dbquery($sql_del);
				
				// range harga
				$sql_del = "DELETE FROM promo_rules WHERE prid IN (".$sql_range_sama.")";
				$ok = $base->dbquery($sql_del);
				
				// detail billing
				$sql_del = "DELETE FROM promo_rules WHERE prid IN (".$sql_detail_sama.")";
				$ok = $base->dbquery($sql_del);
			}		
			// Hapus Semua data lama
			if($rule_status==3)
			{								
				// detail billing
				$sql_del = "DELETE FROM promo_rules WHERE plid = ".$plid." ";
				$ok = $base->dbquery($sql_del);
			}
			
			$sql = "INSERT INTO promo_rules (plid,rule_type,bphid,did,base_id,price_from,price_to,discount_type,discount_percent,discount_amount,notes)
					SELECT ".$plid.",rule_type,bphid,did,base_id,price_from,price_to,discount_type,discount_percent,discount_amount,notes
					FROM promo_rules
					WHERE plid = ".$copy_plid."
							AND rule_type IN (".$filter_rule.")
							".$filter_sama."
					";
			$ok = $base->dbquery($sql);
		}
							
		/*-----------------DEBUG-----------------*/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/
		
		if($ok)
		{
			$base->db->CommitTrans();		
			$error_msg = 'Data telah disimpan.';
		}
		else
		{
			$base->db->rollBackTrans();	
			$error_msg = 'Data GAGAL disimpan.';
		}
		
		die("<script>alert('".$error_msg."');window.location.replace('?mod=promo_tarif&cmd=promo_tarif_detail&plid=".$plid."&".MYSID."');</script>");
	}/*}}}*/

	function sub_promo_tarif_detail($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("promo_tarif_detail.html");
		
		$tpl->defineDynamicBlock('row_header');
		$tpl->defineDynamicBlock('row_range');
		$tpl->defineDynamicBlock('row_kategori');
		$tpl->defineDynamicBlock('row_detail');
			
		$dp = new dateparse;
		$plid = intval($this->get_var('plid'));
	
		$sql_cb = "SELECT plname, plid FROM promo_list WHERE plid <> ".$plid." ORDER BY plname ";		
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbpromofrom = $rs_cb->getmenu2('copy_plid',$copy_plid,true,false,0,'id="copy_plid" class="textbox"');

		// header
		$sql = "SELECT * FROM promo_list WHERE plid = ".$plid;
		$rs = $base->dbquery($sql);
		
		$tpl->assign(array(           
			'TITLE'    		=> $base->getlang('Detail Promo') . ' : '. $rs->fields['plname'],
			'No'			=> $base->getlang('No'),
			'Edit'      	=> $base->getlang('Edit'),
			'Tambah'    	=> $base->getlang('Tambah'),
			'Tambah Banyak'	=> $base->getlang('Tambah Banyak'),
			'SID'     		=> MYSID,
			'PLID' 			=> $plid,
			'CMBPROMOFROM'	=> $cmbpromofrom,
		));
	
		$sql = "SELECT *
				FROM promo_rules a
						LEFT JOIN bill_patient_header b ON (a.bphid=b.bphid)			
				WHERE a.plid = ".$plid."
				ORDER BY a.rule_type, b.no_urut, a.price_from, a.price_to, a.base_id";
		$rs = $base->dbquery($sql);
		
		$no_header = 0;
		$no_range = 0;
		$no_detail = 0;
		$no_kategori = 0;
		while(!$rs->EOF)
		{
			if($rs->fields['rule_type'] == 1) // header
			{
				$no_header++;	
				$no	= $no_header;
				$row_dinamic = 'row_header';
			}
			if($rs->fields['rule_type'] == 2) // range
			{
				$no_range++;
				$no	= $no_range;
				$row_dinamic = 'row_range';
			}
			if($rs->fields['rule_type'] == 3) // detail
			{
				$no_detail++;	
				$no	= $no_detail;
				$row_dinamic = 'row_detail';
				$detailname = $this->sub_get_detail_billing($base, $rs->fields['bphid'], $rs->fields['did'], $rs->fields['base_id'], 'nameofbaseid');				
			}
			if($rs->fields['rule_type'] == 4) // kategori barang
			{
				$no_kategori++;
				$no	= $no_kategori;
				$row_dinamic = 'row_kategori';
				$detailname =  $rs->fields['kel_brg'];
			}
						
			$tpl->assignDynamic($row_dinamic,array(
				'VNO'				=> $no,
				'PRID'				=> $rs->fields['prid'],
				'hdrname'			=> $rs->fields['hdrname'], 
				'komponenbilling'	=> $detailname,
				'price_from'		=> $rs->fields['price_from']=='' ? '' : $this->format_money($base,$rs->fields['price_from']), 
				'price_to'			=> $rs->fields['price_to']=='' ? '' : $this->format_money($base,$rs->fields['price_to']), 
				'discount_type'		=> $this->discount_type[$rs->fields['discount_type']], 
				'discount_percent'	=> $rs->fields['discount_percent'], 
				'discount_amount'	=> $rs->fields['discount_amount']=='' ? '' : $this->format_money($base,$rs->fields['discount_amount']), 
				'notes'				=> $rs->fields['notes'], 
			));			
			$tpl->parseConcatDynamic($row_dinamic);
			
			$rs->movenext();
		}
		
		// hide row if empty
		if($no_header == 0)
			$tpl->assign('row_header','<tr><td colspan="5">'.$base->getLang('Data Kosong').'</td></tr>');
		if($no_range == 0)
			$tpl->assign('row_range','<tr><td colspan="7">'.$base->getLang('Data Kosong').'</td></tr>');
		if($no_detail == 0)
			$tpl->assign('row_detail','<tr><td colspan="6">'.$base->getLang('Data Kosong').'</td></tr>');
		if($no_kategori == 0)
			$tpl->assign('row_kategori','<tr><td colspan="6">'.$base->getLang('Data Kosong').'</td></tr>');
		
		$this->tpl =& $tpl;
	}/*}}}*/
  
  function sub_promo_tarif_detail_old($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl("promo_tarif_detail.html");
    $tpl->defineDynamicBlock('row');
    $tpl->defineDynamicBlock('row2');
        
    $dp = new dateparse;
    $plid = intval($this->get_var('plid'));


    $sql = "SELECT a.*,c.*,d.hdrname
        FROM promo_list a LEFT JOIN promo_rules c ON (a.plid=c.plid AND c.bphid iS NOT NULL)
        LEFT JOIN bill_patient_header d ON (c.bphid=d.bphid)
        WHERE a.plid=$plid
        ORDER BY c.bphid";
    $base->dbsetMode(ADODB_FETCH_ASSOC);
    $rs = $base->dbquery($sql);

    $tpl->assign(array(           
      'TITLE'     => $base->getlang('Detail Promo') . ' : '. $rs->fields['plname'],
      'No'      => $base->getlang('No'),
      'Edit'      => $base->getlang('Edit'),
      'Tambah'    => $base->getlang('Tambah'),
      'SID'     => MYSID,
      'PLID' => $plid,
    ));

    
    if($rs->EOF)
    {
      die('Data not found');
    }

    $no = 1;
    if ($rs->fields['bphid'] == '')
    {
      $tpl->Assign('row','<tr><td colspan="7">&nbsp;</td></tr>');
    }
    else
    {
      $rs_isi = null;
      while(!$rs->EOF)
      {
        foreach ($rs->fields as $k=>$v)
        {
          $tpl->assignDynamic('row', $k, $v);
        }
        //
        $rs_isi = $this->_get_komponen($base, $rs->fields['bphid'], $rs->fields['reff_id']);
        $isi = $rs_isi['value'];

        $genbutton = '';
        if (intval($rs->fields['qty']) > 0)
        {
          $genbutton = "<input type='button' value=' Show' onClick=\"location.replace('?mod=promo_tarif_popup&cmd=promo_tarif_member&plid={$rs->fields['plid']}&prid={$rs->fields['prid']}&".MYSID."');return false;\">";
          $tpl->assignDynamic('row','QTY', $rs->fields['qty'] . ' &nbsp; ' . $genbutton);
        }
        $tpl->assignDynamic('row',array(
          'VNO'         => $no++,
          'CLASS'       => ($rs->fields['is_valid']=='t') ? '' : 'red',
          'isi'         => $isi,
          'PRID' => $rs->fields['prid'],
        ));

        $tpl->parseConcatDynamic('row');
        $rs->movenext();
      }
    }
    
      $this->tpl =& $tpl;
  }/*}}}*/

	function sub_promo_detail_add_bphid($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("promo_detail_add_bphid.html");   
		$tpl->defineDynamicBlock('row_header');
		
		$plid = intval($this->get_var('plid'));
		
		// header
		$sql = "SELECT * FROM promo_list WHERE plid = ".$plid;
		$rs = $base->dbquery($sql);
				
		$sql_cb = "select 'Disc. All' as discount_type, 'd' as discount_type 
				   union ALL
				   select 'Disc. Dr.' as discount_type, 'f' as discount_type
				   union ALL
				   select 'Disc. R.S.' as discount_type, 's' as discount_type";
		
		$rs_cb = $base->dbquery($sql_cb);
		$cmbsetdisctype = $rs_cb->getmenu2('setdiscounttype',$setdiscounttype,false,false,0,'id="setdiscounttype" class="setdiscounttype"');
		
		$tpl->assign(array(           
			'TITLE'			=> $base->getlang('Group Billing').' : '.$rs->fields['plname'],
			'Set Checked'	=> $base->getlang('Set Checked'),
			'Simpan'		=> $base->getlang('Simpan'),
			'PLID'			=> $plid,
			'CMBSETTIPE'	=> $cmbsetdisctype,
			'SID'			=> MYSID,
		));		
		
		// 40 = pemakaian obat dalam ruangan itu pakai bphid 16 = biaya obat2an
		$sql = "SELECT b.*, a.bphid, a.hdrname, b.bphid as bphid_checked
				FROM bill_patient_header a
						LEFT JOIN promo_rules b ON b.rule_type = 1 AND a.bphid=b.bphid AND b.plid = ".$plid."	
				WHERE a.no_urut IS NOT NULL	AND a.bphid NOT IN (40)
				ORDER BY a.no_urut";
		$rs = $base->dbquery($sql);
				
		while(!$rs->EOF)
		{
			$rs_cb->movefirst();
			$cmbdisctype = $rs_cb->getmenu2('discount_type['.$rs->fields['bphid'].']',$rs->fields['discount_type'],true,false,0,'id="discount_type[]" class="discount_type"');
			
			$tpl->assignDynamic('row_header',array(
				'BPHID'				=> $rs->fields['bphid'],
				'CHKBPHID'			=> $rs->fields['bphid_checked'] == '' ? '' : 'checked="checked"',
				'hdrname'			=> $rs->fields['hdrname'],
				'CMBTIPE'			=> $cmbdisctype,
				'discount_percent'	=> $rs->fields['discount_percent'],
				'discount_amount'	=> $rs->fields['discount_amount'],
				'notes'				=> $rs->fields['notes'],
			));			
			$tpl->parseConcatDynamic('row_header');
			
			$rs->movenext();
		}
	  
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_promo_detail_add_bphid_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		
		$plid = intval($this->get_var('plid'));
		
		$rule_type = 1;  // tipe HEADER
		
		$bphid 				= $this->get_var('bphid');
		$discount_type 		= $this->get_var('discount_type');
		$discount_percent 	= $this->get_var('discount_percent');
		$discount_amount 	= $this->get_var('discount_amount');
		$notes 				= $this->get_var('notes');
		
//		$this->myprint_r($bphid);
//		$this->myprint_r($discount_type);
//		$this->myprint_r($discount_percent);
//		$this->myprint_r($discount_amount);
//		$this->myprint_r($notes);
		
		$base->db->beginTrans();
		
		$ok = true;
		
		// hapus bphid yang di checklist
		$listbphid = @implode(",", $bphid);
		if($listbphid!='')
			$ok = $base->dbquery("DELETE FROM promo_rules WHERE rule_type = 1 AND plid = ".$plid." AND bphid NOT IN (".$listbphid.")");
		
		if(!empty($bphid))
		{
			foreach($bphid as $id => $mybphid)
			{
				$rec = array();
				
				$rec['plid'] 				= $plid;
				$rec['rule_type'] 			= $rule_type;
				$rec['bphid'] 				= $mybphid;
				$rec['base_id'] 			= NULL;
				$rec['price_from'] 			= NULL;
				$rec['price_to'] 			= NULL;
				$rec['discount_type'] 		= $discount_type[$mybphid];
				$rec['discount_percent'] 	= $discount_percent[$mybphid]=='' ? NULL : $discount_percent[$mybphid];
				$rec['discount_amount'] 	= $discount_amount[$mybphid]=='' ? NULL : $discount_amount[$mybphid];
				$rec['notes'] 				= $notes[$mybphid];
				
				//$this->myprint_r($rec);
								
				$cek_prid = $base->dbgetone("SELECT * FROM promo_rules WHERE rule_type = ".$rule_type." AND plid = ".$plid." AND bphid = ".$mybphid);
								
				if($cek_prid=='')
				{
					$sql = "SELECT * FROM promo_rules WHERE 1=2";
					$rs  = $base->dbQuery($sql);
					$sqli = $base->db->getInsertSql($rs, $rec);
				}
				else
				{
					$sql = "SELECT * FROM promo_rules WHERE prid = ".$cek_prid;
					$rs  = $base->dbQuery($sql);
					$sqli = $base->db->getUpdateSql($rs, $rec);
				}
				
				if($sqli!='')
					$ok = $base->dbquery($sqli);
			}
		}
		
		/*-----------------DEBUG-----------------*/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/
		
		if($ok)
		{
			$base->db->CommitTrans();		
			$error_msg = 'Data telah disimpan.';
		}
		else
		{
			$base->db->rollBackTrans();	
			$error_msg = 'Data GAGAL disimpan.';
		}
	
		die("<script>alert('".$error_msg."'); window.opener.location.reload(); window.close();</script>");		
	}/*}}}*/

	function sub_promo_detail_add_range($base)/*{{{*/
	{
		// fungsi ini hanya untuk tambah baru
		// tidak untuk menghapus atau mengubah data lama
		
		$tpl = $base->_get_tpl("promo_detail_add_range.html");   
		$tpl->defineDynamicBlock('row_header');
		
		$plid = intval($this->get_var('plid'));
		
		// header
		$sql = "SELECT * FROM promo_list WHERE plid = ".$plid;
		$rs = $base->dbquery($sql);
				
		$sql_cb = "select 'Disc. All' as discount_type, 'd' as discount_type 
				   union ALL
				   select 'Disc. Dr.' as discount_type, 'f' as discount_type
				   union ALL
				   select 'Disc. R.S.' as discount_type, 's' as discount_type";
		
		$rs_cb = $base->dbquery($sql_cb);
		$cmbsetdisctype = $rs_cb->getmenu2('setdiscounttype',$setdiscounttype,false,false,0,'id="setdiscounttype" class="setdiscounttype"');
		
		$tpl->assign(array(           
			'TITLE'			=> $base->getlang('Range Harga').' : '.$rs->fields['plname'],
			'Set Checked'	=> $base->getlang('Set Checked'),
			'Simpan'		=> $base->getlang('Simpan'),
			'PLID'			=> $plid,
			'CMBSETTIPE'	=> $cmbsetdisctype,
			'SID'			=> MYSID,
		));		
		
		// bphid 40 sama dengan 16
		$sql = "SELECT a.bphid, a.hdrname
				FROM bill_patient_header a
				WHERE a.no_urut IS NOT NULL AND a.bphid NOT IN (40)
				ORDER BY a.no_urut";
		$rs = $base->dbquery($sql);
				
		while(!$rs->EOF)
		{
			$rs_cb->movefirst();
			$cmbdisctype = $rs_cb->getmenu2('discount_type['.$rs->fields['bphid'].']','',true,false,0,'id="discount_type[]" class="discount_type"');
			
			$tpl->assignDynamic('row_header',array(
				'BPHID'				=> $rs->fields['bphid'],
				'hdrname'			=> $rs->fields['hdrname'],
				'price_from'		=> '',
				'price_to'			=> '',
				'CMBTIPE'			=> $cmbdisctype,
				'discount_percent'	=> '',
				'discount_amount'	=> '',
				'notes'				=> '',
			));			
			$tpl->parseConcatDynamic('row_header');
			
			$rs->movenext();
		}
	  
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_promo_detail_add_range_act($base)/*{{{*/
	{
		// fungsi ini hanya untuk tambah baru
		// tidak menghapus data lama
		
		//$base->db->debug = true;
		
		$plid = intval($this->get_var('plid'));
		
		$rule_type = 2; // tipe RANGE
		
		$bphid 				= $this->get_var('bphid');
		$price_from 		= $this->get_var('price_from');
		$price_to 			= $this->get_var('price_to');
		$discount_type 		= $this->get_var('discount_type');
		$discount_percent 	= $this->get_var('discount_percent');
		$discount_amount 	= $this->get_var('discount_amount');
		$notes 				= $this->get_var('notes');
		
//		$this->myprint_r($bphid);
//		$this->myprint_r($price_from);
//		$this->myprint_r($price_to);
//		$this->myprint_r($discount_type);
//		$this->myprint_r($discount_percent);
//		$this->myprint_r($discount_amount);
//		$this->myprint_r($notes);
		
		$base->db->beginTrans();
		
		$ok = true;
				
		if(!empty($bphid))
		{
			foreach($bphid as $id => $mybphid)
			{
				$rec = array();
				
				$price_from[$mybphid] = ($price_from[$mybphid]=='') ? NULL : $price_from[$mybphid];
				
				$rec['plid'] 				= $plid;
				$rec['rule_type'] 			= $rule_type;
				$rec['bphid'] 				= $mybphid;
				$rec['base_id'] 			= NULL;
				$rec['price_from'] 			= ($price_from[$mybphid]=='') ? NULL : $price_from[$mybphid];
				$rec['price_to'] 			= ($price_to[$mybphid]=='') ? NULL : $price_to[$mybphid];
				$rec['discount_type'] 		= $discount_type[$mybphid];
				$rec['discount_percent'] 	= $discount_percent[$mybphid]=='' ? NULL : $discount_percent[$mybphid];
				$rec['discount_amount'] 	= $discount_amount[$mybphid]=='' ? NULL : $discount_amount[$mybphid];
				$rec['notes'] 				= $notes[$mybphid];
				
				//$this->myprint_r($rec);
								
				$cek_prid = $base->dbgetone("SELECT * FROM promo_rules 
											WHERE rule_type = ".$rule_type." AND 
													price_from ".(($price_from[$mybphid]=='') ? 'IS NULL' : ' = '.$price_from[$mybphid])." AND 
													price_to ".(($price_to[$mybphid]=='') ? 'IS NULL' : ' = '.$price_to[$mybphid])." AND 
													plid = ".$plid." AND 
													bphid = ".$mybphid);
								
				if($cek_prid=='')
				{
					$sql = "SELECT * FROM promo_rules WHERE 1=2";
					$rs  = $base->dbQuery($sql);
					$sqli = $base->db->getInsertSql($rs, $rec);
				}
				
				if($sqli!='')
					$ok = $base->dbquery($sqli);
			}
		}
		
		/*-----------------DEBUG-----------------*/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/
		
		if($ok)
		{
			$base->db->CommitTrans();		
			$error_msg = 'Data telah disimpan.';
		}
		else
		{
			$base->db->rollBackTrans();	
			$error_msg = 'Data GAGAL disimpan.';
		}
	
		die("<script>alert('".$error_msg."'); window.opener.location.reload(); window.close();</script>");			
	}/*}}}*/
	
	function sub_promo_detail_add($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("promo_detail_add.html");
			
		$plid   = intval($this->get_var('plid'));
		$prid   = intval($this->get_var('prid'));
		
		$rule_type   = intval($this->get_var('rule_type'));
		
		// header
		$sql = "SELECT * FROM promo_list WHERE plid = ".$plid;
		$rs = $base->dbquery($sql);
							
		if($rule_type==2)
		{
			$title = $base->getlang('Range Harga');
			$dispdetail = "none";
		}
		
		if($rule_type==3)
		{
			$title = $base->getlang('Detail Billing');
			$disprange = "none";
		}
		
		if($plid!='' && $prid!='')
		{			
			$sql = "SELECT * FROM promo_rules WHERE prid=$prid AND plid=$plid AND rule_type= $rule_type";
			$rs = $base->dbquery($sql);
			
			$bphid 				= $rs->fields['bphid'];
			$did				= $rs->fields['did'];
			$base_id			= $rs->fields['base_id'];
			$price_from 		= $rs->fields['price_from'];
			$price_to 			= $rs->fields['price_to'];
			$discount_type 		= $rs->fields['discount_type'];
			$discount_percent 	= $rs->fields['discount_percent'];
			$discount_amount 	= $rs->fields['discount_amount'];
			$notes 				= $rs->fields['notes'];
			
			if($did=='') $did = 0;
				$scriptload 		= " get_detail(".$bphid.", ".$did.", ".$base_id."); ";
			
			if($did > 0)
				$scriptload 		.= " get_list_item(".$bphid.", ".$did.", ".$base_id."); ";
		}
		
		// bphid 40 sama dengan 16
		$sql = "SELECT hdrname,bphid 
				FROM bill_patient_header 
				WHERE no_urut IS NOT NULL AND bphid NOT IN (40)
				ORDER BY no_urut";
		$rsc = $base->dbquery($sql);
		$cmbheader = $rsc->getMenu2('bphid', $bphid,true,false,null,"id='bphid' onchange='get_detail(this.value, 0, 0);'");	  
	  
		$sql_cb = "select 'Disc. All' as discount_type, 'd' as discount_type 
				   union ALL
				   select 'Disc. Dr.' as discount_type, 'f' as discount_type
				   union ALL
				   select 'Disc. R.S.' as discount_type, 's' as discount_type";
		
		$rs_cb = $base->dbquery($sql_cb);
		$cmbdisctype = $rs_cb->getmenu2('discount_type',$discount_type,false,false,0,'id="setdiscounttype" class="setdiscounttype"');
		
		$tpl->assign(array(           
			'TITLE'     		=> $title.' : '.$rs->fields['plname'],
			
			'PLID'				=> $plid,
			'PRID'				=> $prid,
			'RULETYPE'			=> $rule_type,
			
			// display
			'DISPDETAIL'		=> $dispdetail,
			'DISPRANGE'			=> $disprange,
			
			'CMBHEADER'			=> $cmbheader,
			'price_from'		=> $price_from,
			'price_to'			=> $price_to,
			'DISCTYPE'			=> $cmbdisctype,
			'discount_percent'	=> $discount_percent,
			'discount_amount'	=> $discount_amount,
			'NOTES'				=> $notes,
			
			'scriptload'		=> $scriptload,
		));
	
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_promo_detail_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		
		$plid				= intval($this->get_var('plid'));
		$prid				= intval($this->get_var('prid'));
		
		$rule_type   		= intval($this->get_var('rule_type'));
		
		$bphid 				= $this->get_var('bphid');
		$did 				= $this->get_var('did',0);
		$base_id			= $this->get_var('base_id');
		$price_from 		= $this->get_var('price_from');
		$price_to 			= $this->get_var('price_to');
		$discount_type 		= $this->get_var('discount_type');
		$discount_percent 	= $this->get_var('discount_percent');
		$discount_amount 	= $this->get_var('discount_amount');
		$notes 				= $this->get_var('notes');
				
		$base->db->beginTrans();
		
		$ok = true;
				
		$rec = array();
		
		$rec['plid'] 				= $plid;
		$rec['bphid'] 				= $bphid;
		$rec['rule_type'] 			= $rule_type;
		
		if($rule_type==2) // range harga
		{
			$rec['price_from'] 		= ($price_from=='') ? NULL : $price_from;
			$rec['price_to'] 		= ($price_to=='') ? NULL : $price_to;
		}		
		if($rule_type==3) // detail billing
		{
			$rec['did'] 			= ($did=='') ? NULL : $did;
			$rec['base_id'] 		= $base_id;
		}
		
		$rec['discount_type'] 		= $discount_type;
		$rec['discount_percent'] 	= $discount_percent=='' ? NULL : $discount_percent;
		$rec['discount_amount'] 	= $discount_amount=='' ? NULL : $discount_amount;
		$rec['notes'] 				= $notes;
		
		// tambah
		if($prid=='')
		{
			//cek untuk yang range, kalau sudah pernah ada 
			if($rule_type==2)
			{
				$cek_prid = $base->dbgetone("SELECT * FROM promo_rules 
											WHERE rule_type = 2 AND 
													price_from ".(($price_from=='') ? 'IS NULL' : ' = '.$price_from)." AND 
													price_to ".(($price_to=='') ? 'IS NULL' : ' = '.$price_to)." AND 
													plid = ".$plid." AND 
													bphid = ".$bphid);
			}
			
			//cek untuk yang detail, kalau sudah pernah ada 
			if($rule_type==3)
			{
				$cek_prid = $base->dbgetone("SELECT * FROM promo_rules 
											WHERE rule_type = 3 AND 
													plid = ".$plid." AND 
													bphid = ".$bphid." AND
													COALESCE(did,0) = ".$did." AND
													base_id = ".$base_id);
			}
			
			if($cek_prid=='')
			{
				$sql = "SELECT * FROM promo_rules WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs, $rec);
			}
		}
		else
		{
			$sql = "SELECT * FROM promo_rules WHERE prid = ".$prid;
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getUpdateSql($rs, $rec);			
		}
		
		if($sqli!='')
			$ok = $base->dbquery($sqli);
			
		/*-----------------DEBUG-----------------*/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/
		
		if($ok)
		{
			$base->db->CommitTrans();		
			$error_msg = $base->getlang('Data telah disimpan.');
		}
		else
		{
			$base->db->rollBackTrans();	
			$error_msg = $base->getlang('Data GAGAL disimpan.');
		}
	
		die("<script>alert('".$error_msg."'); window.opener.location.reload(); window.close();</script>");			
	
	}
	
	function sub_promo_detail_add_kategori($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("promo_detail_add_kategori.html");
			
		$plid   = intval($this->get_var('plid'));
		$prid   = intval($this->get_var('prid'));
		
		$rule_type   = intval($this->get_var('rule_type'));
		
		// header
		$sql = "SELECT * FROM promo_list WHERE plid = ".$plid;
		$rs = $base->dbquery($sql);
				
		$title = $base->getlang('Kategori Barang');
		
		if($plid!='' && $prid!='')
		{			
			$sql = "SELECT * FROM promo_rules WHERE prid=$prid AND plid=$plid AND rule_type= $rule_type";
			$rs = $base->dbquery($sql);
			
			$bphid 				= $rs->fields['bphid'];
			$kel_brg 			= $rs->fields['kel_brg'];
			$discount_type 		= $rs->fields['discount_type'];
			$discount_percent 	= $rs->fields['discount_percent'];
			$discount_amount 	= $rs->fields['discount_amount'];
			$notes 				= $rs->fields['notes'];			
		}
		
		$sql = "SELECT kel_brg,kel_brg 
				FROM mst_kel_brg 
				ORDER BY kel_brg";
		$rsc = $base->dbquery($sql);
		$cmbkat = $rsc->getMenu2('kel_brg', $kel_brg,true,false,null,"id='kel_brg' ");	  
	  
		$sql_cb = "select 'Disc. All' as discount_type, 'd' as discount_type 
				   union ALL
				   select 'Disc. Dr.' as discount_type, 'f' as discount_type
				   union ALL
				   select 'Disc. R.S.' as discount_type, 's' as discount_type";
		
		$rs_cb = $base->dbquery($sql_cb);
		$cmbdisctype = $rs_cb->getmenu2('discount_type',$discount_type,false,false,0,'id="setdiscounttype" class="setdiscounttype"');
		
		$tpl->assign(array(           
			'TITLE'     		=> $title.' : '.$rs->fields['plname'],
			
			'PLID'				=> $plid,
			'PRID'				=> $prid,
			'RULETYPE'			=> $rule_type,
						
			'CMBKATEGORI'		=> $cmbkat,
			'DISCTYPE'			=> $cmbdisctype,
			'discount_percent'	=> $discount_percent,
			'discount_amount'	=> $discount_amount,
			'NOTES'				=> $notes,			
		));
	
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_promo_detail_kategori_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		
		$plid				= intval($this->get_var('plid'));
		$prid				= intval($this->get_var('prid'));
		
		$rule_type   		= intval($this->get_var('rule_type'));
		
		$kel_brg			= $this->get_var('kel_brg');
		$discount_type 		= $this->get_var('discount_type');
		$discount_percent 	= $this->get_var('discount_percent');
		$discount_amount 	= $this->get_var('discount_amount');
		$notes 				= $this->get_var('notes');
				
		$base->db->beginTrans();
		
		$ok = true;
				
		$rec = array();
		
		$rec['plid'] 				= $plid;
		$rec['bphid'] 				= 16;
		$rec['rule_type'] 			= $rule_type;
		$rec['kel_brg'] 			= $kel_brg;		
		$rec['discount_type'] 		= $discount_type;
		$rec['discount_percent'] 	= $discount_percent=='' ? NULL : $discount_percent;
		$rec['discount_amount'] 	= $discount_amount=='' ? NULL : $discount_amount;
		$rec['notes'] 				= $notes;
		
		// tambah
		if($prid=='')
		{
			$cek_prid = $base->dbgetone("SELECT * FROM promo_rules 
										WHERE rule_type = 4 AND 
												plid = ".$plid." AND 
												bphid = 16 AND
												kel_brg = '".$kel_brg."'");
			
			if($cek_prid=='')
			{
				$sql = "SELECT * FROM promo_rules WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs, $rec);
			}
		}
		else
		{
			$sql = "SELECT * FROM promo_rules WHERE prid = ".$prid;
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getUpdateSql($rs, $rec);			
		}
		
		if($sqli!='')
			$ok = $base->dbquery($sqli);
			
		/*-----------------DEBUG-----------------*/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/
		
		if($ok)
		{
			$base->db->CommitTrans();		
			$error_msg = $base->getlang('Data telah disimpan.');
		}
		else
		{
			$base->db->rollBackTrans();	
			$error_msg = $base->getlang('Data GAGAL disimpan.');
		}
	
		die("<script>alert('".$error_msg."'); window.opener.location.reload(); window.close();</script>");			
	
	}

	function sub_get_department($base)/*{{{*/
	{
		$bphid		= $this->get_var('bphid');
		$did		= $this->get_var('did');		
		
		if($bphid==3) // tindakan
			$sql_did = " AND b.did NOT IN (23,29,81) AND b.ptsid <> 382 ";
		
		if($bphid==14) // persalinan, anastesi dan perinatologi
			$sql_did = " AND (b.ptsid = 382 OR b.did IN (10,66)) ";
						
		$sql_cb = "SELECT distinct c.name_short as value,  c.did as base_id
						FROM poly_tdk_sub b , department c
						WHERE b.did = c.did 
								".$sql_did."
						ORDER BY c.name_short";
		$rs_cb = $base->dbquery($sql_cb);
		$cmb = $rs_cb->getmenu2('did',$did,true,false,0,'id="did" class="textbox" onchange="get_list_item('.$bphid.', this.value, 0)"');					
		die(json_encode($cmb));		
	}
	
	function sub_get_detail_billing($base, $mybphid=0, $mydid=0, $mybase_id=0, $myreturn ='json')/*{{{*/
	{
		//$base->db->debug = true;
		
		if($myreturn == 'json')
		{
    		$bphid		= $this->get_var('bphid');
			$did		= $this->get_var('did');
		}
		if($myreturn == 'nameofbaseid')
		{
    		$bphid		= $mybphid;
			$did		= $mydid;
		}
		
		$base_id	= $this->get_var('base_id');
		
		$tdk_list = array(3,14,41,42,48);
		$or_list = array(9,10,11,12);
		$brg_list = array(16,40,43);
		
		if($bphid== '') // bphid belum di pilih
		{
			$sql_cb = "SELECT  '' as value, '' as base_id";
		}
		
		if($bphid==1) // administrasi pendaftaran
		{
			$sql_cb = "SELECT  tsname as value, tsid as base_id
						FROM tarif_statis
						ORDER BY tsname ";
		}
		
		if($bphid==7) // kamar
		{
			$sql_cb = "SELECT  class_name as value, hcid as base_id
						FROM hotel_class
						WHERE is_aktif IS TRUE AND hcid <> 0
						ORDER BY urutan ";
		}
		
		if($bphid==8) // visite
		{
			$sql_cb = "SELECT  nama as value, pid as base_id
						FROM list_dokter 
						WHERE is_dead IS FALSE AND is_discharged IS FALSE
						ORDER BY nama ";
		}
		
		if($bphid==4) // laboratorium
		{
			$sql_cb = "SELECT  b.lpgrname||' - '||a.lpname as value, a.lpid as base_id
						FROM laboratory_param a, lab_paramgroup b
						WHERE a.lpgid = b.lpgid AND a.is_active IS TRUE AND a.is_test IS TRUE
						ORDER BY b.no_urut, a.lpname ";
		}
		
		if($bphid==5) // radiologi
		{
			$sql_cb = "SELECT  a.rad_group_name||' - '||b.jenis_periksa as value, b.rsid as base_id
						FROM radiologi_group a, radiologi_setup b
						WHERE a.rgrid = b.rgrid AND b.is_active IS TRUE
						ORDER BY a.no_urut, b.jenis_periksa ";
		}
		
		if($bphid==2) // peralatan
		{
			$sql_cb = "SELECT longname as value, eqid as base_id
						FROM equipment
						ORDER BY longname";
		}
		
		if(in_array($bphid,$tdk_list))
		{
			if($bphid==3) // tindakan
				$sql_did = " AND b.did NOT IN (23,29,81) AND b.ptsid <> 382 ";
			
			if($bphid==14) // persalinan, anastesi dan perinatologi
				$sql_did = " AND (b.ptsid = 382 OR b.did IN (10,66)) ";
				
			if($did!='') // untuk tindakan dan persalinan
				$sql_did .= " AND b.did = ".$did." ";
				
			if($bphid==41) // ambulance
				$sql_did = " AND b.did = 29 ";
				
			if($bphid==42) // hemodialisa
				$sql_did = " AND b.did = 81 ";
				
			if($bphid==48) // rehab medis
				$sql_did = " AND b.did = 23 ";
							
			$sql_cb = "SELECT  c.name_short||' - '||a.tdkname as value,  a.ptiid as base_id
						FROM poly_tdk_list a, poly_tdk_list_sub aa, poly_tdk_sub b , department c
						WHERE a.ptiid = aa.ptiid AND aa.ptsid = b.ptsid AND b.did = c.did AND a.is_del IS NOT TRUE
								".$sql_did."
						ORDER BY c.name_short||' - '||a.tdkname ";
		}
		
		if($bphid==2) // peralatan
		{
			$sql_cb = "SELECT longname as value, eqid as base_id
						FROM equipment
						ORDER BY longname";
		}
		
		if(in_array($bphid,$or_list)) // operasi 
		{ 
			$sql_cb = "SELECT a.nama||' - '||b.tdkname as value, b.otdkid as base_id
						FROM or_jenis a, or_tindakan b
						WHERE a.orjid = b.orjid 
						ORDER BY a.nama||''||b.tdkname";
		}
		
		if(in_array($bphid,$brg_list)) // barang
		{
			if($bphid==43)  // barang non medis
				$sql_filter = " AND b.is_log IS TRUE ";
			else
				$sql_filter = " AND b.is_log IS FALSE ";
			
			$sql_cb = "SELECT kode_brg||' - '||nama_brg as value, mbid as base_id 
						FROM mst_barang a, mst_golongan b
						WHERE is_aktif IS TRUE AND a.kode_golbrg = b.kode_golongan 
								".$sql_filter."
						ORDER BY nama_brg";
		}
				
		if($bphid==32) // MCU
		{
			$sql_cb = "SELECT paket_name as value, mpid as base_id
						FROM mcu_paket
						WHERE is_active IS TRUE
						ORDER BY paket_name";
		}
		
		if($bphid==31) // Paket rawat
		{
			$sql_cb = "SELECT paket_nama as value, prid as base_id
						FROM paket_rawat
						ORDER BY paket_nama";
		}
		
		// return combobox
		if($myreturn == 'json')
		{
			$rs_cb = $base->dbquery($sql_cb);
			$cmb = $rs_cb->getmenu2('base_id',$base_id,true,false,0,'id="base_id" class="textbox"');					
			die(json_encode($cmb));
		}
		
		// return value atau nama item
		if($myreturn == 'nameofbaseid')
		{
			$sql_cb = "SELECT a.value
						FROM (".$sql_cb.") a
						WHERE a.base_id = ".$mybase_id;
			$myvalue = $base->dbgetone($sql_cb);
			return $myvalue;
		}
	}
	
  function sub_promo_detail_add1_old($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl("promo_detail_add1.html");   
    
    $plid   = intval($this->get_var('plid'));
    $prid   = intval($this->get_var('prid'));
	
    $rule_type   = intval($this->get_var('rule_type'));

    $sql = "SELECT a.*,b.txtfldname FROM promo_rules a 
      LEFT JOIN bill_patient_header b ON (a.bphid=b.bphid) WHERE prid=$prid AND plid=$plid";
    $base->dbsetMode(ADODB_FETCH_ASSOC);
    $rs = $base->dbquery($sql);
    if ($rs->EOF) $rs->fields = array();

    $komponen = '';
    $reff_id = $rs->fields['reff_id'];

    if ($rs->fields['reff_id'] != '')
    {
      $data = $this->_get_komponen($base, $rs->fields['bphid'],$rs->fields['reff_id']);
      $komponen = $data['value'];
      $reff_id = $data['id'];
    }

    $sql = "SELECT hdrname,bphid FROM bill_patient_header WHERE upper(txtfldname) LIKE upper('%SELECT %') OR is_include_askes=true OR  is_show=true ORDER BY no_urut";
    $rsc = $base->dbquery($sql);
    //$tera = new Tera($base);
    
    $tpl->assign(array(           
      'TITLE'     => $base->getlang('Tambah Detail Promo'),
      'Active'    => $base->getlang('Active'),
      'Simpan'    => $base->getlang('Simpan'),
      'Batal'     => $base->getlang('Batal'),
      'selcat' => $rsc->getMenu2('bphid', $rs->fields['bphid'],true,false,null,"id='bphid'"),
      'JWT' => create_token(null, 600),
      
      'KOMPONEN' => $komponen,
      'PLID' => $plid,
      'PRID' => $prid,
      'reff_id' => $reff_id,
      'PLNAME'  => $rs->fields['plname'],
      'NOTES'  => $rs->fields['notes'],
      'discount_amount' => $rs->fields['discount_amount'],
      'discount_percent' => $rs->fields['discount_percent'],
      
      'SID'     => MYSID,
    ));
    
      $this->tpl =& $tpl;
  }/*}}}*/

  function sub_promo_detail_act1_act_old($base)/*{{{*/
  {
    //print_r($this->Q);
    //print_r($this->P);exit;
    //$base->db->debug = true;
    
    $plid   = intval($this->get_var('plid'));
    $prid   = intval($this->get_var('prid'));

    $rec = $this->P;
   
    $rec['rule_type'] = 1;
    $rec['modify_id']       = $this->S['userdata']->pid;
    $rec['modify_time']     = 'now()';

    //check
    if (intval($rec['discount_amount']) != 0 && intval($rec['discount_percent'] != 0))
    {
      die("Error: Please fill one of amount or percent value !");
    }
    if ($rec['discount_amount'] == '' && $rec['discount_percent'] == '')
    {
      die("Error: Please fill amount or percent value !");
    }
	
    $base->db->beginTrans();
    
    if($prid=='0')// add
    {				
      $rec['prid'] = null;
      unset($rec['prid']);
      $sql = "SELECT * FROM promo_rules WHERE 1=2";
      $rs = $base->dbquery($sql);
      $sql = $base->db->getInsertSQL($rs, $rec);
      $ok  = $base->dbQuery($sql);  
    }
    else // edit
    {
      //todo: check terahdap data yg sidah terjadi

      $sql = "SELECT * FROM promo_rules WHERE prid=$prid AND plid=$plid";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->dbquery($sql);      
      $sql = $base->db->getUpdateSQL($rs, $rec);
      $ok  = $base->dbQuery($sql);  
    }
                      
    if($base->db->debug)
    {
      $base->db->rollBackTrans();
      die('DEBUG');
    }
    
    if($ok)
    {
      $base->db->CommitTrans();   
      $error_msg = 'Data telah disimpan.';
    }
    else
    {
      $base->db->rollBackTrans();   
      $error_msg = 'Data GAGAL disimpan.';
    }
    
    die("<script> alert('".$error_msg."'); window.opener.location.reload(); window.close(); </script>");
  }/*}}}*/

  function _get_komponen(&$base, $bphid, $reff_id)/*{{{*/
  {
    //$base->db->debug = true;
    $base->dbsetMode(ADODB_FETCH_ASSOC);
    if (($rs->fields['bphid'] == '29') || ($rs->fields['bphid'] == '16') )
    {
      $reff_id = str_replace("'","", $reff_id);
      $rs = $base->dbquery("SELECT nama_brg as value, kode_brg as id FROM mst_barang WHERE kode_brg='{$reff_id}'");
    }
    elseif (($bphid == '21') || ($bphid == '3') )//tindakan
    {
      $reff_id = intval($reff_id);
      $rs = $base->dbquery("SELECT a.ptiid as id,  a.tdkname as value FROM poly_tdk_list a WHERE a.ptiid='{$reff_id}'");
    }
    elseif (($bphid == '5'))//rad
    {
      $reff_id = intval($reff_id);
      $rs = $base->dbquery("SELECT a.rsid as id, a.jenis_periksa as value FROM radiologi_setup a WHERE a.rsid='{$reff_id}'");
    }
    elseif (($bphid == '4'))//lab
    {
      $reff_id = intval($reff_id);
      $rs = $base->dbquery("SELECT b.lpid as id, COALESCE(a.lpgrname,'Undefined') || ' - ' || b.lpname as value FROM lab_paramgroup a INNER JOIN laboratory_param b ON b.lpgid = a.lpgid WHERE a.lpid='{$reff_id}'");
    }
    elseif (($bphid == '42'))//hemod
    {
      $reff_id = intval($reff_id);
      $rs = $base->dbquery("SELECT a.ptiid as id, a.tdkname as value FROM poly_tdk_list a, poly_tdk_list_sub aa, poly_tdk_sub b WHERE a.ptiid = aa.ptiid AND aa.ptsid = b.ptsid and b.did = 81 AND a.ptiid='{$reff_id}'");
    }
    elseif (($bphid == '11') || ($bphid == '13') || ($bphid == '2'))//alat
    {
      $reff_id = intval($reff_id);
      $rs = $base->dbquery("SELECT a.eqid as id, shortname as value FROM equipment a WHERE a.eqid='{$reff_id}'");
    }

    return $rs->fields;
  }/*}}}*/


  function sub_promo_detail_del ($base)/*{{{*/
  {
    $plid   = intval($this->get_var('plid'));
    $prid   = intval($this->get_var('prid'));

    $sql = "DELETE FROM promo_rules WHERE plid=$plid AND prid=$prid";
    $base->db->beginTrans();    
    $ok = $base->dbquery($sql);
    if ($ok)
    {
      $error_msg = $base->getlang('Berhasil dihapus.');
      $base->db->commitTrans();
    }
    else
    {
      $error_msg = 'error';
      $base->db->rollbackTrans();
    }
	
	die("<script>alert('".$error_msg."'); window.opener.location.reload(); window.close();</script>");	
  }/*}}}*/

	function sub_promo_tarif_member ($base)/*{{{*/
	{
		//$base->db->debug = true;
		$mode = $this->get_var('mode');
		
		$plid = intval($this->get_var('plid'));
		$pmcode = $this->get_var('pmcode');
		$pmpid = $this->get_var('pmpid');
		$pmowner = $this->get_var('pmowner');
		$status = $this->get_var('status');
		
		$tpl = $base->_get_tpl('promo_member.html');
	
		$tpl->defineDynamicBlock('row');
			
		$dp = new dateparse;
				
		$sql = "SELECT a.*
				FROM promo_list a 
				WHERE a.plid=$plid";
		$rs = $base->dbquery($sql);
		
		$pgid = $rs->fields['pgid'];
				
		$sql_cb = "select 'ALL' as status, '' as status
				   union ALL
				   select 'Aktif' as status, '1' as status
				   union all
				   select 'Non Aktif' as status, '2' as status ";
		
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbstatus = $rs_cb->getmenu2('status',$status,false,false,0,'class="textbox"');
		
		if($mode=='approve')
			$chkall = '<input type="checkbox" name="chkall" id="chkall" value="t" onclick="checkall(this.checked);">';
		else
			$chkall = '';
		
		$tpl->assign(array(           
			'TITLE'		=> $base->getlang('List Member Card/Voucher') . ' : ' . $rs->fields['plname'],
			'No'		=> $base->getlang('No'),
			'Edit'      => $base->getlang('Edit'),
			'Tambah'    => $base->getlang('Tambah'),
			'MODE'		=> $mode,
			'SID'		=> MYSID,
			'PLID'		=> $plid,
			'CPMCODE'	=> $pmcode,
			'CMBSTATUS'	=> $cmbstatus,
			'CPMPID'	=> $pmpid,
			'CPMOWNER'	=> $pmowner,
			'CHKALL'	=> $chkall,
			'CKHDISPAKTIF'	=> ($mode=='approve') ? '' : 'style="display:none;"',
		));
						
		$pmpid		= str_replace(" ","",$pmpid);
		$pmpid		= str_replace("-","",$pmpid);
		
		if($pmcode!='') 	$sqlfilter .= " AND UPPER(b.pmcode) LIKE '%".strtoupper($pmcode)."%' ";
		if($pmpid!='') 		$sqlfilter .= " AND b.pmpid = ".strtoupper($pmpid)." ";
		if($pmowner!='') 	$sqlfilter .= " AND UPPER(b.pmowner) LIKE '%".strtoupper($pmowner)."%' ";
		if($status=='1') 	$sqlfilter .= " AND b.is_valid = 't' ";
		if($status=='2') 	$sqlfilter .= " AND b.is_valid = 'f' ";
		
		$sql = "SELECT b.*, (CASE WHEN DATE(now()) BETWEEN b.period_from AND b.period_to THEN FALSE ELSE TRUE END) as expired
				FROM promo_member b 
				WHERE b.plid=$plid
						".$sqlfilter."
				ORDER BY b.fmtcode, b.pmnum";		
		
		if($status=='2')
		{
			$rs = $base->dbquery($sql);
			$l = "";
		}
		else
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}	
					
			foreach($this->Q as $k => $v)
			{
				if($k!='row' && $k!='mod' && $k!='cmd')
				$add_link .= "&".$k."=".$v;
			}	
			$row = $this->get_var('row',0);
			$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$p = new TeraNavbar($base);
			$p->show_page_num=true;
			$rs = $p->Execute($sql,'50','50');
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				 $l .= $links[$y] . "&nbsp;&nbsp;";
			}
		}
		
		$tpl->assign('PREVNEXT',$l);
		
		if($rs->EOF || $rs->fields['pmid']=='') 
			$tpl->assign('row','<tr><td colspan="11">'.$base->getLang('Data Kosong').'</td></tr>');
		  
		$no = 1;
		
		while(!$rs->EOF)
		{
			// pemakaian terakhir
			$sql_pakai = "SELECT  c.no_reg, c.reg_date, c.pid
									,(CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE d.name_real END) name_real
							FROM regpatient c
									JOIN person d ON c.pid = d.pid
							WHERE c.pmid = ".$rs->fields['pmid']." 
							ORDER BY c.reg_date DESC
							LIMIT 1";
			$rs_pakai = $base->dbquery($sql_pakai);
			
			if($rs_pakai->fields['no_reg']=='')
				$delbtn = '<input type="button" name="rules" value="'.$base->getlang('Del').'" onClick="if(confirm(\''.$base->getlang('Hapus').' ?\')) {window.location.href = \'?mod=promo_tarif_popup&cmd=promo_member_delete&plid='.$rs->fields['plid'].'&pmid='.$rs->fields['pmid'].'&'.MYSID.'\';}" class="btn btn-small btn-default">';
			else
				$delbtn = "";
			
			// khusus untuk tap cash bisa pindah antar group tap cash
			if($mode!='create' && $pgid==1)
				$delpindah = '<input type="button" name="pindah" value="'.$base->getlang('Pindah').'" onClick="NewWindow(\'?mod=promo_tarif_popup&cmd=promo_member_edit&plid='.$rs->fields['plid'].'&pmid='.$rs->fields['pmid'].'&pindah=t&{SID}\',\'promo_tarif\',\'600\',\'300\',\'yes\');return false;" class="btn btn-small btn-default">';
			else
				$delpindah = '';
				
			$vclass = '';
							
			if($rs_pakai->fields['no_reg']!='')
				$vclass = 'bg-color-greenLight';
			
			if($rs->fields['expired']=='t')
				$vclass = 'bg-color-yellow';
			
			if($rs->fields['is_valid']=='f')
				$vclass = 'bg-color-redLight';
			
			if($mode=='approve' && $rs->fields['is_valid']=='f')
				$chk = '<input type="checkbox" name="chk['.$rs->fields['pmid'].']" id="chk['.$rs->fields['pmid'].']" class="chk" value="'.$rs->fields['pmid'].'">';
			else
				$chk = '';
						
			$tpl->assignDynamic('row',array(
				'VNO'			=> $no++,
				'CHK'			=> $chk,
				'pmid'			=> $rs->fields['pmid'],
				'CLASS'			=> $vclass,
				'pmcode'		=> $rs->fields['pmcode'],
				
				'pmpid'			=> ($rs->fields['pmpid']=='') ? '' : $this->get_medical_record_id($rs->fields['pmpid']),
				'pmowner'		=> $rs->fields['pmowner'],
				'pmdate'		=> ($rs->fields['pmdate']=='') ? '' : $dp->isodate2string($rs->fields['pmdate']),
				
				'VRM'			=> ($rs_pakai->fields['no_reg']=='') ? '' : $this->get_medical_record_id($rs_pakai->fields['pid']),
				'VNOREG'		=> ($rs_pakai->fields['no_reg']=='') ? '' : $rs_pakai->fields['no_reg'],
				'VNAME'			=> ($rs_pakai->fields['no_reg']=='') ? '' : $rs_pakai->fields['name_real'],
				'VREGDATE'		=> ($rs_pakai->fields['no_reg']=='') ? '' : $dp->dbtstamp2stringlong($rs_pakai->fields['reg_date']),
				
				'create_time'	=> ($rs->fields['create_time']=='') ? '' : $dp->dbtstamp2stringlong($rs->fields['create_time']),
				
				'VPERIODSTART'	=> ($rs->fields['period_from']=='') ? '' : $dp->isodate2string($rs->fields['period_from']),
				'VPERIODEND'	=> ($rs->fields['period_to']=='') ? '' : $dp->isodate2string($rs->fields['period_to']),
				
				'BTNPINDAH'		=> $delpindah,
				'DELBTN'		=> $delbtn,
			));
			$tpl->parseConcatDynamic('row');
					
			$rs->movenext();
		}
    
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_promo_tarif_member_activate($base)/*{{{*/
	{
		//$base->db->debug = true;
		
		$mode		= $this->get_var('mode');
		
		$plid		= intval($this->get_var('plid'));
		
		$chk		= $this->get_var('chk');
		
		$base->db->beginTrans();
		
		$ok = true;
		
		foreach($chk as $idx => $pmid)
		{
			$rec = array();		
			$rec['is_valid'] 		= 't';
									
			$sql = "SELECT * FROM promo_member WHERE pmid = ".$pmid;
			$rs  = $base->dbQuery($sql);
			$sql = $base->db->getUpdateSql($rs, $rec);
			
			$ok  = $base->dbQuery($sql);  
		}
		
		/*-----------------DEBUG-----------------*/
		if($base->db->debug)
		{
		  $base->db->rollBackTrans();
		  die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/
		
		if($ok)
		{
		  $base->db->CommitTrans();   
		  $error_msg = 'Data telah disimpan.';
		}
		else
		{
		  $base->db->rollBackTrans();   
		  $error_msg = 'Data GAGAL disimpan.';
		}
		
		die("<script> alert('".$error_msg."'); window.location.replace('?mod=promo_tarif&cmd=promo_tarif_member&plid=".$plid."&mode=".$mode."'); </script>");
	}/*}}}*/
	
	function sub_promo_member_add($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("promo_member_add.html");   
		$plid   = intval($this->get_var('plid'));
	
		$sql = "SELECT *, to_char(period_from,'dd-mm-YYYY') as period_from, to_char(period_to,'dd-mm-YYYY') as period_to 
				FROM promo_list WHERE plid=$plid";
		$rs = $base->dbquery($sql);
		
		$jml_card = $rs->fields['qty'];
	
		$rs_mem			= $base->dbquery("SELECT * FROM promo_member WHERE plid = ".$plid." ORDER BY pmnum DESC LIMIT 1");
		$last_format	= $rs_mem->fields['fmtcode'];
		$last_no 		= $rs_mem->fields['pmnum'];
		$last_no		= $last_no +1;
		
		$jml_exist_card = $base->dbgetone("SELECT COUNT(pmid) FROM promo_member WHERE is_valid = 't' AND plid = ".$plid);
	
		$sisa_card = $jml_card - $jml_exist_card;
		
		$tpl->assign(array(           
			'TITLE'		=> $base->getlang('Tambah Voucher/Card'),
			'Simpan'		=> $base->getlang('Simpan'),
			'Batal'		=> $base->getlang('Batal'),
			
			'PLID'		=> $plid,
			'VNAMAPROMO'	=> $rs->fields['plname'],
			
			'PERIOD_FROM'    => $rs->fields['period_from'],
			'PERIOD_TO'    => $rs->fields['period_to'],
			
			'qtytot'		=> $jml_card,
			'qtyada'		=> $jml_exist_card,
			'qtysisa'		=> $sisa_card,
			'VFORMAT'		=> $last_format,
			'VNOMORMULAI'	=> $last_no,
			'VFORMAT'		=> $last_format,
			'VCTHFORMAT'	=> ($last_format=='') ? '[ISIFORMAT]' : $last_format,
			
			'SID'			=> MYSID,
		));
    
		$this->tpl =& $tpl;
	}/*}}}*/
  
	function sub_promo_member_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		
		$base->db->beginTrans();
		
		$plid   	= intval($this->get_var('plid'));
		$startnum	= intval($this->get_var('startnum'));
		$fmtcode	= $this->get_var('fmtcode');
		$pmcode		= $this->get_var('pmcode');
		$penomoran	= $this->get_var('penomoran');
		
		if($penomoran==1) // format (generate card)
			$qty	= $this->get_var('qty');
		elseif($penomoran==2) // free text
			$qty	= 1;
		
		$period_from	= $this->get_var('period_from');
		$period_to		= $this->get_var('period_to');
		
		$sql = "SELECT * FROM promo_member WHERE 1=2";
		$rs = $base->dbquery($sql);
		
		$rec = array();
		
		$rec['plid']			= $plid;
		$rec['create_id']		= $this->S['userdata']->pid;
		$rec['create_time']		= 'now()';
		$rec['modify_id']		= $this->S['userdata']->pid;
		$rec['modify_time']		= 'now()';    	
		$rec['is_valid']		= 'f'; // waktu create selalu false karena akan ada proses approval agar bisa digunakan
		$rec['period_from'] 	= $period_from;
		$rec['period_to'] 		= $period_to;
		
		$ok = true;
		$lastnum = $startnum;
		
		for ($i=1; $i <= $qty; $i++)
		{
			if($penomoran==1) // format (generate card)
			{
				$rec['fmtcode'] 		= $fmtcode;
				$rec['pmnum']			= $lastnum;
				$rec['pmcode']			= $fmtcode."-".$lastnum;
			}
			elseif($penomoran==2) // free text
			{
				$rec['pmcode']			= $pmcode;
			}
				
			// kalau seudah pernah ada, batal simpan
			$cek_pmid = $base->dbgetone("SELECT pmid FROM promo_member WHERE pmcode = '".$rec['pmcode']."' ");	
			if($cek_pmid!='')
			{
				$base->db->rollBackTrans(); 
				die("<script> alert('Batal Simpan. Nomor Voucher/Card sudah ada untuk [".$rec['pmcode']."].'); window.close(); </script>");
			}
			
			$sql = $base->db->getInsertSQL($rs, $rec);
			if ($ok) $ok  = $base->dbQuery($sql);  
			
			$lastnum++;
		}
								  
		/*-----------------DEBUG-----------------*/
		if($base->db->debug)
		{
		  $base->db->rollBackTrans();
		  die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/
		
		if($ok)
		{
		  $base->db->CommitTrans();   
		  $error_msg = 'Data telah disimpan.';
		}
		else
		{
		  $base->db->rollBackTrans();   
		  $error_msg = 'Data GAGAL disimpan.';
		}
		
		die("<script> alert('".$error_msg."'); window.close(); window.opener.location.reload(); </script>");
	}/*}}}*/
  
	function sub_promo_member_edit($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("promo_member_edit.html");   
		
		$pindah	= $this->get_var('pindah');
		$mode	= $this->get_var('mode');
		
		$plid   = intval($this->get_var('plid'));
		$pmid	= intval($this->get_var('pmid'));
			
		$sql = "SELECT a.*,b.*, 
						to_char(b.pmlahir,'dd-mm-YYYY') as pmlahir,
						to_char(b.pmdate,'dd-mm-YYYY') as pmdate,
						to_char(b.period_from,'dd-mm-YYYY') as period_from,
						to_char(b.period_to,'dd-mm-YYYY') as period_to
				FROM promo_list a 
						LEFT JOIN promo_member b ON (a.plid=b.plid)
				WHERE a.plid=$plid AND b.pmid=$pmid";
		$rs = $base->dbquery($sql);
	
		$mydate =$this->get_var('mydate',date('d-m-Y'));
		
		if($pindah=='t')
		{			
			$title = $base->getlang('Pindah');
			
			$sql_cb = "SELECT plname, plid
						FROM promo_list
						WHERE is_valid IS TRUE AND pgid = 1
						ORDER BY pgid, plname ";
			
			$rs_cb = $base->dbquery($sql_cb);			
			$plname = $rs_cb->getmenu2('new_plid',$plid,false,false,0,'id="new_plid" class="textbox"');		
			
			$disp_pindah 	= "none";	
			$disp_format	= "none";
			$disp_nomor		= "none";
			$disp_aktif 	= "none";
			$pmcode_readonly= "readonly='readonly'";
		}
		else
		{
			$title = $base->getlang('Edit');
			$plname = $rs->fields['plname'];
			
			$disp_pindah	= "";	
			
			if($rs->fields['fmtcode']!='') // format
			{
				$disp_format	= "";
				$disp_nomor		= "";
				$pmcode_readonly= "readonly='readonly'";
			}
			else // free text
			{
				$disp_format	= "none";
				$disp_nomor		= "none";
				$pmcode_readonly= "";
			}
			
			if($mode=='create')
			{
				$disp_aktif 		= "none";
				$fmtcode_readonly	= "";
				$pmnum_readonly		= "";
				$pmcode_readonly	= "";
				$pid_readonly		= "";
				$nama_readonly		= "";
				$lahir_readonly		= "";
				$disp_kalender		= "";
			}
			else
			{
				$disp_aktif 		= "";
				$fmtcode_readonly	= "readonly='readonly'";
				$pmnum_readonly		= "readonly='readonly'";
				$pmcode_readonly	= "readonly='readonly'";
				$pid_readonly		= "readonly='readonly'";
				$nama_readonly		= "readonly='readonly'";
				$lahir_readonly		= "readonly='readonly'";
				$disp_kalender		= "none";
			}
		}
			
		$sql_cb = "SELECT komunitas,komid
					FROM komunitas
					ORDER BY komunitas ";
		
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbkomunitas = $rs_cb->getmenu2('pmkomid',$rs->fields['pmkomid'],true,false,0,'class="textbox"');
		
		$tpl->assign(array(           
			'TITLE'			=> $title,
			
			'pindah'		=> $pindah,
			'MODE'			=> $mode,
			
			'PLID'			=> $plid,
			'PMID'			=> $pmid,
			
			'VNAMAPROMO'	=> $plname,
			'VFORMAT'		=> $rs->fields['fmtcode'],
			'VNOMOR'		=> $rs->fields['pmnum'],
			'VPROMOCODE'	=> $rs->fields['pmcode'],
			
			'pmpid'			=> ($rs->fields['pmpid']=='') ? '' : $this->get_medical_record_id($rs->fields['pmpid']),
			'pmowner'		=> $rs->fields['pmowner'],
			'MYDATE'		=> ($rs->fields['pmdate']=='') ? '' : $rs->fields['pmdate'],
			'pmlahir'    	=> ($rs->fields['pmlahir']!='') ? $rs->fields['pmlahir'] : '',
						
			'CHKLAKI'		=> ($rs->fields['pmsex']=='m') ? 'checked' : '',
			'CHKPEREMPUAN'	=> ($rs->fields['pmsex']=='f') ? 'checked' : '',
			
			'CMBKOMUNITAS'	=> $cmbkomunitas,
			
			'PERIOD_FROM'	=> ($rs->fields['period_from']!='') ? $rs->fields['period_from'] : date('d-m-Y'),
			'PERIOD_TO'		=> ($rs->fields['period_to']!='') ? $rs->fields['period_to'] : date('d-m-Y'),
						
			'CHKTRUE'		=> ($rs->fields['is_valid']=='t') ? 'checked' : '',
			'CHKFALSE'		=> ($rs->fields['is_valid']=='f') ? 'checked' : '',
			
			'DISPPINDAH'	=> $disp_pindah,
			
			'DISPFORMAT'	=> $disp_format,
			'DISPNOMOR'		=> $disp_nomor,
			
			'FMTCODEREADONLY'	=> $fmtcode_readonly,
			'PMNUMREADONLY'		=> $pmnum_readonly,
			'PMCODEREADONLY'	=> $pmcode_readonly,
			'PIDREADONLY'		=> $pid_readonly,
			'NAMAREADONLY'		=> $nama_readonly,
			'LAHIRREADONLY'		=> $lahir_readonly,
			'DISPKALENDER'		=> $disp_kalender,
			
			'DISPAKTIF'		=> $disp_aktif,
			
			'Simpan'		=> $base->getlang('Simpan'),
			'Batal'			=> $base->getlang('Batal'),
			'SID'			=> MYSID,
		));
		
		$this->tpl =& $tpl;
	}/*}}}*/
  
	function sub_promo_member_edit_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		
		$mode		= $this->get_var('mode');
		$plid		= intval($this->get_var('plid'));
		
		$new_plid	= $this->get_var('new_plid');
				
		$pmid		= intval($this->get_var('pmid'));
		
		$fmtcode	= $this->get_var('fmtcode');
		$pmnum		= intval($this->get_var('pmnum'));
		
		$pmpid		= $this->get_var('pmpid');
		$pmpid		= str_replace(" ","",$pmpid);
		$pmpid		= str_replace("-","",$pmpid);
		
		$pmlahir	= $this->get_var('pmlahir');
		$pmsex		= $this->get_var('pmsex');
		$pmkomid	= $this->get_var('pmkomid');
		
		if($pmpid!='')
			$pmpid		= intval($pmpid);
		
		$pmowner	= $this->get_var('pmowner');
		$pmdate		= $this->get_var('pmdate');
		
		$is_valid		= $this->get_var('is_valid');
		$period_from	= $this->get_var('period_from');
		$period_to		= $this->get_var('period_to');
						
		// cek nomor card/voucher
		$cek_pmid = $base->dbgetone("SELECT pmid FROM promo_member WHERE fmtcode = '".$fmtcode."' AND pmnum = ".$pmnum);
		
		// kalau seudah pernah ada, batal simpan
		if($cek_pmid!='' && $cek_pmid!=$pmid)
			die("<script> alert('Batal Simpan. Nomor Voucher/Card sudah ada.'); window.close(); </script>");
			
		$base->db->beginTrans();
		
		$rec = array();
		
		if($new_plid!='')
			$rec['plid']			= $new_plid;
						
		$rec['modify_id']		= $this->S['userdata']->pid;
		$rec['modify_time']		= 'now()';    	
		$rec['is_valid']		= $is_valid;
		
		if($mode=="create") // untuk mode approval tidak bisa edit data ini
		{
			$rec['fmtcode'] 		= $fmtcode;
			$rec['pmnum'] 			= $pmnum;
			$rec['pmcode'] 			= $fmtcode.'-'.$pmnum;
			$rec['pmpid'] 			= $pmpid;
			$rec['pmowner'] 		= $pmowner;
			$rec['pmlahir'] 		= $pmlahir;
			$rec['pmsex'] 			= $pmsex;
			$rec['pmkomid'] 		= $pmkomid;
		}
		
		$rec['pmdate'] 			= $pmdate;
		$rec['period_from'] 	= $period_from;
		$rec['period_to'] 		= $period_to;
								
		$ok = true;
		$lastnum = $startnum;
		
		$sql = "SELECT * FROM promo_member WHERE pmid = ".$pmid;
		$rs  = $base->dbQuery($sql);
		$sql = $base->db->getUpdateSql($rs, $rec);
		
		$ok  = $base->dbQuery($sql);  
		
		/*-----------------DEBUG-----------------*/
		if($base->db->debug)
		{
		  $base->db->rollBackTrans();
		  die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/
		
		if($ok)
		{
		  $base->db->CommitTrans();   
		  $error_msg = 'Data telah disimpan.';
		}
		else
		{
		  $base->db->rollBackTrans();   
		  $error_msg = 'Data GAGAL disimpan.';
		}
		
		die("<script> alert('".$error_msg."'); window.close(); window.opener.location.reload(); </script>");
	}/*}}}*/
  
	function sub_promo_member_delete($base)/*{{{*/
	{	
		$plid   = intval($this->get_var('plid'));
		$pmid   = intval($this->get_var('pmid'));
		
		//check
		$sql = "SELECT * FROM regpatient WHERE plid=$plid AND pmid=$pmid";
		$rs = $base->dbquery($sql);
		
		if ($rs->fields['regpid'] != '')
		{
			die("<script> alert('Batal Hapus. Voucer/Card sudah dipakai pada registrasi ".$rs->fields['no_reg']." '); location.href='?mod=promo_tarif&cmd=promo_tarif_member&plid=$plid'; </script>");
		}
		
		$base->db->beginTrans();
		$base->dbquery("DELETE FROM promo_member WHERE plid=$plid AND pmid=$pmid");
		$base->db->commitTrans();
		
		die("<script> alert('done.'); location.href='?mod=promo_tarif&cmd=promo_tarif_member&plid=$plid'; </script>");
	}/*}}}*/
	
  function sub_promo_member_add_old($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("promo_member_add.html");   
    $tpl->defineDynamicBlock(array('addnew','edit'));    
    
    $plid   = intval($this->get_var('plid'));
    $pmid   = intval($this->get_var('pmid'));

    $sql = "SELECT * FROM promo_list WHERE plid=$plid";
    $base->dbsetMode(ADODB_FETCH_ASSOC);
    $rs = $base->dbquery($sql);
    if ($rs->EOF) $rs->fields = array();

    $fmtcode = '%n';
    if ($pmid == 0)
    {
      $tpl->defineDynamicBlock(array('edit'));    
      $tpl->Assign('edit','');
      //cari format sebelumnya
      $sql = "SELECT fmtcode FROM promo_member WHERE plid=$plid LIMIT 1";
      $fmtcode = $base->dbGetOne($sql);
      if ($fmtcode=='') $fmtcode = '%n';
    }
    else
    {
      $tpl->defineDynamicBlock(array('addnew'));
      $tpl->Assign('addnew','');
      $sql = "SELECT is_valid,pmowner,pid FROM promo_member WHERE pmid=$pmid AND plid=$plid";
      $rsm = $base->dbquery($sql);
      $tpl->Assign($rsm->fields);
    }

    $tpl->assign(array(           
      'TITLE'     => $base->getlang('Tambah Voucher/Card'),
      'Active'    => $base->getlang('Active'),
      'Simpan'    => $base->getlang('Simpan'),
      'Batal'     => $base->getlang('Batal'),
      
      'PLID' => $plid,
      'PMID' => $pmid,
      'fmtcode' => $fmtcode,
      'qty' => $rs->fields['qty'],
      'CHKTRUE'   => ($rs->fields['is_valid']=='t') ? 'checked' : '',
      'CHKFALSE'    => ($rs->fields['is_valid']=='f') ? 'checked' : '',
      
      'SID'     => MYSID,
    ));
    
      $this->tpl =& $tpl;
  }/*}}}*/

  function sub_promo_member_act_old($base)/*{{{*/
  {
    //$base->db->debug = true;
    
    $base->db->beginTrans();
    
    $plid   = intval($this->get_var('plid'));
    $pmid   = intval($this->get_var('pmid'));

    $rec = $this->P;
    
    $rec['modify_id']       = $this->S['userdata']->pid;
    $rec['modify_time']     = 'now()';
    	
    if($pmid=='0')// add
    {				
      $rec['create_time']     = 'now()';
      $rec['is_valid']     = true;
      $sql = "SELECT * FROM promo_member WHERE 1=2";
      $rs = $base->dbquery($sql);
      $rec['plid'] = $plid;
      if ($rec['startnum'] == '%latest%')//cari last num
      {
        $sql = "SELECT MAX(pmnum) AS pmnum, MAX(fmtcode) AS fmtcode FROM promo_member WHERE plid=$plid";
        $rsb = $base->dbquery($sql);
        $lastnum = intval($rs->fields['pmnum']) + 1;
        $fmtcode = $rs->fields['fmtcode'];
        if ($fmtcode == '') $fmtcode = $this->get_var('fmtcode');
      }
      else $lastnum = intval($rec['startnum']);
      $finalnum = $lastnum + $rec['qty'];
      //chek doble
      $sql = "SELECT * FROM promo_member WHERE plid=$plid AND pmnum BETWEEN $lastnum AND $finalnum";
      $rsc = $base->dbquery($sql);
      if (!$rsc->EOF)
      {
        die($base->getLang("Error: Nomer Card/Voucher ({$rsc->fields['pmnum']} : {$rsc->fields['pmcode']}) Sudah ada"));
      }

      $Y = date('Y');
      $m = date('m');
      $d = date('d');
      $ok = true;
      for ($i=1; $i <= $rec['qty']; $i++)
      {
        $rec['pmnum'] = $lastnum;
        $rec['pmcode'] = str_replace(array('[Y]','[m]','[d]','%n','%N'), array($Y, $m, $d, $lastnum, $lastnum), $fmtcode);
        $sql = $base->db->getInsertSQL($rs, $rec);
        if ($ok) $ok  = $base->dbQuery($sql);  
        $lastnum++;
      }
    }
    else // edit
    {
      //todo: check terahdap data yg sidah terjadi

      $sql = "SELECT * FROM promo_member WHERE plid=$plid AND pmid=$pmid";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->dbquery($sql);      
      $sql = $base->db->getUpdateSQL($rs, $rec);
      $ok  = $base->dbQuery($sql);  
    }
                      
    /*-----------------DEBUG-----------------*/
    if($base->db->debug)
    {
      $base->db->rollBackTrans();
      die('DEBUG');
    }
    /*-----------------DEBUG-----------------*/
    
    if($ok)
    {
      $base->db->CommitTrans();   
      $error_msg = 'Data telah disimpan.';
    }
    else
    {
      $base->db->rollBackTrans();   
      $error_msg = 'Data GAGAL disimpan.';
    }
    
    die("<script> alert('".$error_msg."'); window.opener.location.reload(); window.close(); </script>");
  }/*}}}*/

  function sub_promo_member_delete_old($base)/*{{{*/
  {
    
    $plid   = intval($this->get_var('plid'));
    $pmid   = intval($this->get_var('pmid'));
    //check
    $sql = "SELECT * FROM promo_member WHERE plid=$plid AND pmid=$pmid";
    $rs = $base->dbquery($sql);
    if ($rs->fields['last_used'] != '')
    {
      die("Error: You can not delete assigned card/voucher !");
    }

    $base->db->beginTrans();
    $base->dbquery("DELETE FROM promo_member WHERE plid=$plid AND pmid=$pmid");
    $base->db->commitTrans();
    die("<script> alert('done.'); location.href='?mod=promo_tarif_popup&cmd=promo_tarif_member&plid=$plid'; </script>");


  }/*}}}*/
}

?>