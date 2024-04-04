<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class ptkp extends Payroll {
	var $tpl = "";
	var $modname = "ptkp";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function ptkp(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("ptkp: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("ptkp: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
	*  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if(method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else return $this->sub_list_ptkp($base);
	}/*}}}*/
	
	/** sub_list_ptkp
	*	buat nampilin daftar person ptkp yang tersedia di dalem database p_person_ptkp
	*/
	function sub_list_ptkp($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_ptkp.html");
		
		$tpl->Assign(array(
		  'TITLE' => $base->getLang('PTKP'),
			'CODE'	=> $base->getLang('Code'),
			'DESC'	=> $base->getLang('Desc'),
			'AMOUNT'=> $base->getLang('Amount (Rp)')
		));
		
		$tpl->defineDynamicBlock('row');
		$sql = "select * from p_person_ptkp order by ptkp_code";
		//die($sql);
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while(!$rs->EOF){
			$tpl->assignDynamic('row', array(
				'PPID'		=> $rs->fields['ppid'],
				
				'VCODE'		=> $rs->fields['ptkp_code'],
				'VDESC'		=> $rs->fields['ptkp_desc'],
				'VAMOUNT'	=>number_format($rs->fields['jumlah'],2,",",".")
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*	sub_add_ptkp
	*	buat NAMPILIN halaman tambah data person ptkp
	*/
	function sub_add_ptkp($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_inputptkp.html");
		$tpl->Assign(array(
		    'TITLE'  => $base->getLang('Form Input For PTKP'),
				'CODE'	=> $base->getLang('Code'),
				'DESC'	=> $base->getLang('Description'),
				'AMOUNT'=> $base->getLang('Amount (Rp) '),
				
				'VCODE'	=> $base->getLang(''),
				'VDESC'	=> $base->getLang(''),
				'VAMOUNT'=> $base->getLang(''),
				
				'PTKP_CODE_DISABLED'	=> "",
				'PTKP_DESC_DISABLED'	=> "",
		));
		$this->tpl=$tpl;
	}/*}}}*/
	
	/*	sub_act_add_ptkp
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_ptkp($base){/*{{{*/
		$submit = $this->get_var("Submit");
		$ppid = $this->get_var("ppid");
		$ptkp_code = trim($this->get_var("ptkp_code"));
		$ptkp_desc = trim($this->get_var("ptkp_desc"));
		$jumlah = trim($this->get_var("jumlah"));
		
		//echo	"ptkp code = $ptkp_code";
		//echo	"<br>ptkp desc = $ptkp_desc";
		//echo	"<br>jumlah = $jumlah";
		
		if($submit == 'Cancel'){
			//$this->sub_list_ptkp($base);
			// do nothing
		}
		else if($submit == 'Save'){
			if($ppid != "{PPID}"){	// edit record
				$sql = "update p_person_ptkp set ptkp_code = '$ptkp_code', ptkp_desc = '$ptkp_desc', jumlah = '$jumlah' where ppid='$ppid'";
			
				if($base->db->Execute($sql) === false){
					print 'error updating : '.$base->db->ErrorMsg(	);
				}
				//$this->sub_list_ptkp($base);
			}
			else{		// add record
				$sql = "insert into p_person_ptkp(ppid, ptkp_code, ptkp_desc, jumlah) 
						values(nextval('public.p_person_ptkp_ppid_seq'::text), '$ptkp_code', '$ptkp_desc', '$jumlah')";
				
				if($base->db->Execute($sql) === false){
					print 'error inserting : '.$base->db->ErrorMsg(	);return;
				}				
			}
		}
		
		//$this->tpl = $tpl;
		//$this->sub_list_ptkp($base);

		echo	"<script language=\"JavaScript\">window.alert('The Data Has Been Saved');window.close();window.opener.location='?mod=payroll_ptkp';</script>";
		//echo	"<body onload=window.opener.location='?mod=payroll_ptkp';window.close();>";		
	//	echo "<body onload=>";
//		echo	"<body onload=document.location='?mod=payroll_ptkp&cmd=list_ptkp'>";
	}/*}}}*/
	
	/*	sub_edit_delete_ptkp
	*	kalo $status = 'E', maka:
	*		nyiapin halaman 'inputptkp' menjadi halaman 'editptkp'
	*	kalo $status = 'D', maka:
	*		ngedelete record yang mau didelete
	*/
	function sub_edit_delete_ptkp($base){/*{{{*/
		$submit = $this->get_var("Submit");
		$ppid = $this->get_var("ppid");
		$code = $this->get_var("code");
		$desc = $this->get_var("desc");
		$amount = $this->get_var("amount");
		
		if($submit == 'E'){
			$tpl = $base->_get_tpl("payroll_inputptkp.html");
			$sql = "SELECT * FROM p_person_ptkp WHERE ppid=$ppid";
			$rs = $base->dbQuery($sql);
			
			$tpl->Assign(array(
			    'TITLE' => $base->getLang('Edit PTKP'),
					'PPID'	=> $base->getLang($ppid),
					'CODE'	=> $base->getLang('Code'),
					'DESC'	=> $base->getLang('Description'),
					'AMOUNT'=> $base->getLang('Amount'),
					
					'VCODE'	=> $rs->fields['ptkp_code'],
					'VDESC'	=> $rs->fields['ptkp_desc'],
					'VAMOUNT'=> $rs->fields['jumlah'],

					'PTKP_CODE_DISABLED'	=> "readonly",
					'PTKP_DESC_DISABLED'	=> "readonly",
			));			
			$this->tpl = $tpl;
		}
		else if($submit == 'D'){
			$sql = "delete from p_person_ptkp where ppid = '$ppid'";
			if($base->db->Execute($sql) === false){
				print 'error deleting : '.$base->db->ErrorMsg(	);
			}
			$this->sub_list_ptkp($base);
		}		
	}/*}}}*/
	
}
?>
