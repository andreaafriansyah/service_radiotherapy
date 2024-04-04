<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('adodb');

class bank extends Payroll {
	var $tpl = "";
	var $modname = "bank";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function bank(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("bank: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("bank: no submenu '$submenu' function");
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
		else return $this->sub_list_bank($base);
	}/*}}}*/
	
	/** sub_list_bank
	*	buat nampilin daftar bank yang tersedia di dalem database bank
	*/
	function sub_list_bank($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_listbank.html");

		$bankid = $this->get_var("bankid");

		//$sql_bank = "select distinct on (bank_name) bank_name, bankid from p_bank order by bank_name";
		$sql_bank = "select bank_name, bank_name from p_bank_name order by bank_name";
		$rs_bank = $base->db->Execute($sql_bank);
		
		if($rs_bank->RecordCount() == 0){
			$tpl->Assign(array('BANK_MENUITEM'	=> "No Banks Found"));
		}else{
			$tpl->Assign(array(
				'BANK_MENUITEM'	=> $rs_bank->GetMenu("bankid", $bankid, true, false, 0, " class='textbox'")
			));
		}
		
		$tpl->Assign(array(
		  'TITLE'      => $base->getLang('Select Bank'),
			'TITLE1'   => $base->getLang('List Of Bank'),
			'NAME_OF_BANK'	=> $base->getLang('Name'),
		));
			
		$tpl->defineDynamicBlock('row');
		$sql = "select * from p_bank";

		if($bankid != ""){
			//$sql .= " where bank_name = (select bank_name from p_bank where bankid='$bankid')";
			$sql .= " where bank_name='$bankid'";
		}

		$sql .= " order by bank_name";

		//die($sql);
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while(!$rs->EOF){
			$tpl->assignDynamic('row', array(
				'BANKID'	=> $rs->fields['bankid'],
				'VNAME'		=> $rs->fields['bank_name'],
				'VCABANG'	=> $rs->fields['bank_cabang']
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*	sub_add_bank
	*	buat NAMPILIN halaman tambah data bank
	*/
	function sub_add_bank($base, $msg="", $bankid="", $vcabang=""){/*{{{*/
		$tpl = $base->_get_tpl("payroll_inputbank.html");
		$rs = $base->db->Execute("select bank_name, bank_name from p_bank_name order by bank_name");
		
		$tpl->Assign(array(
		    'TITLE'   => $base->getLang('Form For Input Bank'),
				'MESSAGE'	=> $msg,
				'NAME'		=> $base->getLang('Bank\'s Name'),
				'CABANG'	=> $base->getLang('Bank\'s Branch'),
				'VNAME'		=> $base->getLang(''),
				'VCABANG'	=> $vcabang,
				'BANK_NAME_MENUITEM'	=> $rs->GetMenu("bank_name", $bankid, true, false, 0, " class=\"textbox\""),

				'VSTATUS'	=> $base->getLang('add')
		));
		$this->tpl=$tpl;
	}/*}}}*/

	/*	sub_act_add_bank
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_bank($base){/*{{{*/
		//$base->db->debug = true;
    $submit = $this->get_var('Submit');
		$status = $this->get_var('status');
		$bank_name = strtoupper($this->get_var('bank_name'));
		$bank_cabang = $this->get_var('bank_cabang');

		if($status == "add"){
			// check, apabila bank cabang ini sudah ada / blm
			$check = $base->dbGetOne("
					select count(bankid) from p_bank where 
					lower(bank_cabang)=lower('$bank_cabang') and 
					lower(bank_name)=lower('$bank_name')");
			if($check > 0) {
				$this->sub_add_bank($base, "This Branch is Already Exist, Please Enter Another Branch", $bank_name, $bank_cabang);
			} else {
				$sql = "insert into p_bank(bankid, bank_name, bank_cabang) values(nextval('public.p_bank_bankid_seq'::text), '$bank_name', '$bank_cabang')";
				$base->db->Execute($sql);
				$this->tpl = $base->getMessagePage("<body onLoad=\"window.close();window.opener.location.reload();\">");
			}
		}else if($status == "edit"){
			$bankid = $this->get_var("bankid");
			// ambil nilai sebelumnya
			// check, apabila bank cabang yang baru ini sudah ada / blm
			$check = $base->dbGetOne("
					select count(bankid) from p_bank where
					lower(bank_cabang)=lower('$bank_cabang') and
					lower(bank_name)=lower('$bank_name') and 
					bankid != $bankid");
			if($check > 0) {
				$msg = "This Branch is Already Exist, Please Enter Another Branch";
				$this->sub_edit_delete_bank($base, $msg, "E", $bankid, $bank_name);
			} else {
				$sql = "update p_bank set bank_name='$bank_name', bank_cabang='$bank_cabang' where bankid='$bankid'";
				$base->db->Execute($sql);
				$this->tpl = $base->getMessagePage("<body onLoad=\"window.close();window.opener.location.reload();\">");
			}
		}

	}/*}}}*/
	
	function sub_add_bank_name($base){
		$tpl = $base->_get_tpl("payroll_inputbankname.html");
		$tpl->assign(array(
					"MESSAGE"		=> "",
					"TITLE"			=> $base->getLang('New Bank'),
					"VBANKNAME"	=> ""
		));
		$this->tpl = $tpl;
	}

	function sub_act_add_bank_name($base){
		$bankname = $this->get_var("bankname");
		$bankname = strtoupper($bankname);
        if (substr($bankname, 0, 4) == 'BANK')
        {
            $ebank = preg_replace('@^BANK\s+@', '', $bankname);
            if ($base->dbGetOne("select bank_name from p_bank_name where bank_name='$ebank'"))
            {
                $tpl = $base->_get_tpl("payroll_inputbankname.html");
			    $tpl->assign(array(
						"MESSAGE"		=> "The Bank You've entered is already exist",
						"TITLE"			=> "New Bank",
						"VBANKNAME"	=> $bankname
			    ));
			    $this->tpl = $tpl;
                return;
            }
        }

		if($base->dbGetOne("select bank_name from p_bank_name where bank_name='$bankname'")){
			$tpl = $base->_get_tpl("payroll_inputbankname.html");
			$tpl->assign(array(
						"MESSAGE"		=> "The Bank You've entered is already exist",
						"TITLE"			=> "New Bank",
						"VBANKNAME"	=> $bankname
			));
			$this->tpl = $tpl;
		}else{
			$bankname = strtoupper($bankname);
			$base->db->Execute("insert into p_bank_name values('$bankname')");
//			echo	"<body onLoad=document.location='?mod=payroll_bank&cmd=list_bank'>";
			echo	"<script>window.opener.location.reload(); window.close()</script>";
		}
	}
	
	/*	sub_edit_delete_bank
	*	kalo $status = 'E', maka:
	*		nyiapin halaman 'inputbank' menjadi halaman 'editbank'
	*	kalo $status = 'D', maka:
	*		ngedelete record yang mau didelete
	*/
	function sub_edit_delete_bank($base, $msg="", $status="", $bankid="", $bank_name=""){/*{{{*/
		if($status == "") {
			$status = $this->get_var("Submit");
		}
		if($bankid=="") {
			$bankid = $this->get_var("bankid");
		}
		if($bank_name == "") {
			$bank_name = $this->get_var("bank_name");
		}
		
		if($status == "E"){
			$tpl = $base->_get_tpl("payroll_inputbank.html");
			$bank_menuitem = $base->db->Execute("select bank_name, bank_name from p_bank_name order by bank_name");
			$tpl->Assign(array(
					'MESSAGE'	=> $msg,
					'TITLE'		=> $base->getlang('Form Edit for Bank'),
					'NAME'		=> $base->getLang('Nama Bank'),
					'CABANG'	=> $base->getLang('Cabang Bank'),
					'VNAME'		=> $this->get_var('bank_name'),
					'VCABANG'	=> $this->get_var('bank_cabang'),
					'BANK_NAME_MENUITEM'=> $bank_menuitem->GetMenu("bank_name", $bank_name, false, false, 0, " class=\"textbox\" DISABLED"), 
					
					'BANKID'	=> $this->get_var('bankid'),
					'VSTATUS'	=> $base->getLang('edit') . "&bank_name=" . $this->get_var('bank_name'),
			));
			$this->tpl = $tpl;
		}elseif($status == "D"){
			$base->db->Execute("delete from p_bank where bankid='$bankid'");

			die("<script>window.location.replace('?mod=payroll_bank&cmd=list_bank');</script>");
		}
	
	}/*}}}*/
	
	
}
?>


