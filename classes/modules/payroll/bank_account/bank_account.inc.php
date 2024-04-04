<?php

loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('adodb');

class bank_account extends Payroll {
	var $tpl = "";
	var $modname = "bank_account";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function bank_account(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("bank_account: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("bank_account: no submenu '$submenu' function");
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
		else return $this->sub_list_bank_account($base);
	}/*}}}*/
	
	/** sub_list_bank_account
	*	buat nampilin daftar bank_account yang tersedia di dalem database bank_account
	*/
	function sub_list_bank_account($base)/*{{{*/
  {
//    $base->db->debug = true;
		$tpl = $base->_get_tpl("payroll_inputbankaccount.html");
		$tpl->defineDynamicBlock('row');
		$status = $this->get_var('status');
    $pid = $this->get_var('pid');
    $bankname = $this->get_var('bank_name');
		
		if($pid != '')
			$empid = intval($base->dbGetOne("SELECT empid FROM emp WHERE pid=$pid"));
   //print_r($_SESSION['bank_account']);
    global $REQUEST_URI, $REQUEST_METHOD, $_GET, $_POST;
    $cgi = $_GET;
    reset ($cgi);
    while (list($key, $value) = each($cgi)) {
      if ($key != "row")
        $query_string .= "&" . $key . "=" . $value;
    }//echo $query_string;
        
		//print_r($this->S);
		$sql_bankname = 'SELECT bank_name as value, bank_name as text FROM p_bank ORDER BY bank_name';
		$rs_bankname = $base->dbQuery($sql_bankname);

		$sql_bank = "select bank_name || ', ' || bank_cabang as bank_name, bankid from p_bank WHERE bank_name = '$bankname' ORDER BY bank_cabang";
		$rs_bank = $base->dbQuery($sql_bank);
				$tpl->assign(array(
						'BANK'          => $base->getLang('Bank Branch'),
						'BANK_MENUITEM' => $rs_bank->GetMenu('bankid', $bankid, false, false, 0, " id='bankid' class='textbox'")
				));

		$tpl->Assign(array(
		      'TITLE'        =>  $base->getLang('New Bank Account'),
					'TITLE1'       => $base->getLang('List Of Bank Account'),
					'status'				=> $status,
          'PID'           => $this->get_var('pid'),
          'BANK_NAME'     => $base->getLang('Bank'),
          //'BANK_NAMEITEM' => $rs_bankname->GetMenu2('bank_name', $bankname, true, false, 0, 'class="textbox" onChange="window.location.replace(\'?mod=payroll_bank_account&status=' . $status . '&pid='. $pid . '&bankname=\' + this.options[this.selectedIndex].value + \''.$query_string.'\');"'),
					'BANK_NAMEITEM' => $rs_bankname->GetMenu2('bank_name', $bankname, true, false, 0, 'class="textbox" id="bank_name" '),
					'ACCOUNT_NO'		=> $base->getLang('Account No'),
					'ACCOUNT_NAME'	=> $base->getLang('Account Name'),
					'BANK_LIST'			=> $base->getLang('List Bank'),
          'VGETVAR'       => $query_string
		));

		// save semua nilai dari input halaman inputemployee1.html ke dalem session
		//echo	"diatas disini";
		//echo	"hasil hitung : " . (count($_SESSION['data_emp']));
		//if(($this->get_var('ins') != 'remove') && ($this->get_var('ins') != 'Insert To List XXXX'))
		/*if($this->get_var('ins') != 'remove')
    {
			$_SESSION['data_emp'] = array();
			$_SESSION['data_emp']['pid']					= $this->get_var('pid');
			$_SESSION['data_emp']['lid']					= $this->get_var('lid');
			$_SESSION['data_emp']['etid']				= $this->get_var('etid');
			$_SESSION['data_emp']['did']					= $this->get_var('did');
			$_SESSION['data_emp']['name']				= $this->get_var('name');
			$_SESSION['data_emp']['address']			= $this->get_var('address');
			$_SESSION['data_emp']['sex']					= $this->get_var('sex');
			$_SESSION['data_emp']['bankname']		= $this->get_var('bankname');
			$_SESSION['data_emp']['bankaccount'] = $this->get_var('bankaccount');
			$_SESSION['data_emp']['mobile']			= $this->get_var('mobile');
			$_SESSION['data_emp']['telp']				= $this->get_var('telp');
			$_SESSION['data_emp']['pob']					= $this->get_var('pob');
			$_SESSION['data_emp']['ppid']				= $this->get_var('ppid');
			$_SESSION['data_emp']['npwp']				= $this->get_var('npwp');
			$_SESSION['data_emp']['sd_tgl']			= $this->get_var('sd_tgl');
			$_SESSION['data_emp']['sd_bln']			= $this->get_var('sd_bln');
			$_SESSION['data_emp']['sd_thn']			= $this->get_var('sd_thn');
			$_SESSION['data_emp']['ed_tgl']			= $this->get_var('ed_tgl');
			$_SESSION['data_emp']['ed_thn']			= $this->get_var('ed_bln');
			$_SESSION['data_emp']['ed_thn']			= $this->get_var('ed_thn');
			$_SESSION['data_emp']['dob_tgl']			= $this->get_var('dob_tgl');
			$_SESSION['data_emp']['dob_bln']			= $this->get_var('dob_bln');
			$_SESSION['data_emp']['dob_thn']			= $this->get_var('dob_thn');
			$_SESSION['data_emp']['dtid']				= $this->get_var('dtid');
			$_SESSION['data_emp']['nilai1']			= $this->get_var('nilai1');
			$_SESSION['data_emp']['nilai2']			= $this->get_var('nilai2');
			$_SESSION['data_emp']['nilai7']			= $this->get_var('nilai7');
			$_SESSION['data_emp']['nilai8']			= $this->get_var('nilai8');
			$_SESSION['data_emp']['nilai9']			= $this->get_var('nilai9');

			$_SESSION['data_emp']['baccountid']	= $this->get_var('baccountid');
			
			//print_r($_SESSION['data_emp']);
		}*/

		//echo	"pid = " . $_SESSION['data_emp']['pid'];

		/*if($this->get_var('ins') == "Insert To List"){
			$arr = array();
			$arr['bankid'] = $this->get_var('bankid');
			$arr['account_no'] = $this->get_var('account_no');
			$arr['account_name'] = $this->get_var('account_name');
			$arr['bank'] = $base->dbGetOne("Select bank_name || ' ' || bank_cabang as bankname from p_bank where bankid = '". $this->get_var('bankid') . "'");
			
			$found = false;
			
			if(count($_SESSION['bank_account']) > 0){
				foreach($_SESSION['bank_account'] as $k=>$v){
					if(($v['bankid'] == $arr['bankid']) && ($v['account_no'] == $arr['account_no'])){
						$found = true;
						$message = "<b>You Can't Entered 2 Same Value For Account Number</b>";
						break;
					} else {
						$message = "";
					}
				}
			}				

			if(!$found){
				$_SESSION['bank_account'][] = $arr;
			}
		}elseif($this->get_var('ins') == "remove"){
			$num = @intval($this->get_var('num'));
			if(is_array($_SESSION['bank_account'])){
				$_SESSION['bank_account'][$num] = '';
				unset($_SESSION['bank_account'][$num]);
			}
		}
			
		

		if(count($_SESSION['bank_account']) == 0){
			$tpl->assign('row','');
			$tpl->assign(array(
						'DISABLED_SAVE'	=> $base->getLang('')
			));
		}else{
			$tpl->assign(array(
						'DISABLED_SAVE'	=> $base->getLang('')
			));
			foreach($_SESSION['bank_account'] as $k=>$v){
				$tpl->assignDynamic('row', array(
							'VBANK'					=> $v['bank'],
							'VACCOUNT_NO'		=> $v['account_no'],
							'VACCOUNT_NAME'	=> $v['account_name'],
							'VNUM'					=> $k
				));
				$tpl->parseConcatDynamic('row');
			}
		}*/
		$tpl->assign(array(
					'MESSAGE'	=> $message,
					'EMPID'		=> $empid,
		));
		
		if($pid != '')
		{
			$sql = "SELECT bank_name || ', ' || bank_cabang as bank_name, * FROM p_bank_account a, p_bank b WHERE a.bankid=b.bankid AND a.empid='$empid'";
			$rs = $base->dbQuery($sql);
			if($rs->EOF)
				$tpl->assign('row', '');
			
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
					'VBANK'					=> $rs->fields['bank_name'],
					'BANK_ID'				=> $rs->fields['bankid'],
					'VACCOUNT_NO'		=> $rs->fields['account_no'],
					'VACCOUNT_NAME'	=> $rs->fields['account_name'],
					
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		else
		{
			if(!is_array($_SESSION['bank_account']))
				$tpl->assign('row', '');
			else
			{
				foreach($_SESSION['bank_account'] as $k => $v)
				{
					$tpl->assignDynamic('row', array(
						'VBANK'					=> $v['bank'],
						'BANK_ID'				=> $k,
						'VACCOUNT_NO'		=> $v['account_no'],
						'VACCOUNT_NAME'	=> $v['account_name'],
					));
					$tpl->parseConcatDynamic('row');
				}
			}
			
		}
		
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*	sub_add_bank_account
	*	buat NAMPILIN halaman tambah data person bank_account
	*/
	function sub_add_bank_accountOLD($base){/*{{{*/
    
    global $REQUEST_URI, $REQUEST_METHOD, $_GET, $_POST;
    $cgi = $_GET;
    reset ($cgi);
    while (list($key, $value) = each($cgi)) {
      if ($key != "row")
        $query_string .= "&" . $key . "=" . $value;
    }

		$status = $this->get_var('status');
        $pid = $this->get_var('pid');
		//die("status : " . $status);
		//echo	"<h1>nih: " . $status ." </h1>";
		$tpl = $base->getMessagePage($base->getLang('Proses sukses.').'<SCRIPT 	LANGUAGE="JavaScript">window.opener.location.replace("?mod=payroll_person&cmd=add_person&status='.$status.'&status_bank_account=edit&pid=' . $pid . '&'.$query_string.'");window.close();</script>');
		$this->tpl=$tpl;
	}/*}}}*/
	
	function sub_add_bank_account($base)/*{{{*/
	{
		$empid = $this->get_var('empid');
		$bankid = $this->get_var('bankid', array());
		$bank = $this->get_var('bank', array());
		$account_no = $this->get_var('account_no', array());
		$account_name = $this->get_var('account_name', array());
		echo $empid;
		if($empid != '')
		{
			$sqli = array();
			$sqli[] = "DELETE FROM p_bank_account WHERE empid=$empid";
			
			$rs = $base->dbQuery("SELECT * FROM p_bank_account WHERE 1=2");
			foreach($bankid as $k => $v)
			{
				$rec = array(
					'empid'	=> $empid,
					'bankid'	=> $v,
					'account_no'	=> $account_no[$k],
					'account_name'	=> $account_name[$k],
				);
				$sqli[] = $base->db->getInsertSql($rs, $rec);
			}
			
			$sqli = array_filter($sqli);
			$ret = $base->array_trans_execute($sqli);
		}
		else
		{
			foreach($bankid as $k => $v)
			{
				$_SESSION['bank_account'][$v] = array(
					'bankid'	=> $v,
					'account_no'	=> $account_no[$k],
					'account_name'	=> $account_name[$k],
					'bank'		=> $bank[$k]
				);
			}
		}
		
		
		$tpl = $base->getMessagePage($base->getLang('Proses sukses.').'<SCRIPT 	LANGUAGE="JavaScript">window.opener.location.reload(); window.close(); </SCRIPT>');
		$this->tpl=$tpl;
	}/*}}}*/
	
	/*	sub_act_add_bank_account
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_bank_account($base){/*{{{*/
		$submit = $this->get_var('Submit');
		$status = $this->get_var('status');
		$bank_account_name = $this->get_var('bank_account_name');
		$bank_account_cabang = $this->get_var('bank_account_cabang');
		
		if($submit == 'Cancel')
    {
			// do nothing
		}
		else if($submit == 'Save')
    {
			if($status == "add")
      {
				$sql = "insert into p_bank_account(bank_accountid, bank_account_name, bank_account_cabang) values(nextval('public.p_bank_account_baccountid_seq'::text), '$bank_account_name', '$bank_account_cabang')";
				$base->db->Execute($sql);
			}
      elseif($status == "edit")
      {
				$sql = "update p_bank_account set bank_account_name='$bank_account_name', bank_account_cabang='$bank_account_cabang' where bank_accountid='$bank_accountid'";
				$base->db->Execute($sql);
			}
		}
		
		echo	"<body onLoad=document.location='?mod=payroll_bank_account&cmd=list_bank_account'>";
		
	}/*}}}*/
	
	/*	sub_edit_delete_bank_account
	*	kalo $status = 'E', maka:
	*	  q	nyiapin halaman 'inputbank_account' menjadi halaman 'editbank_account'
	*	kalo $status = 'D', maka:
	*		ngedelete record yang mau didelete
	*/
	function sub_edit_delete_bank_account($base){/*{{{*/
		
		
		$status = $this->get_var("Submit");
		$bank_accountid = $this->get_var("bank_accountid");

		if($status == "E"){
			$tpl = $base->_get_tpl("payroll_inputbank_account.html");
			$tpl->Assign(array(
					'NAME'		=> $base->getLang('Nama Bank'),
					'CABANG'	=> $base->getLang('Cabang Bank'),
					'VNAME'		=> $this->get_var('bank_account_name'),
					'VCABANG'	=> $this->get_var('bank_account_cabang'),
					
					'BANKID'	=> $this->get_var('bank_accountid'),
					'VSTATUS'	=> 'edit'
			));
			$this->tpl = $tpl;
		}elseif($status == "D"){
			$base->db->Execute("delete from bank_account where bank_accountid='$bank_accountid'");

			echo "<body onLoad=document.location='?mod=payroll_bank_account&cmd=list_bank_account'>";
		}
	
	}/*}}}*/
	
	function sub_load_data($base)/*{{{*/
	{
		$parent_id = $this->get_var('parent_id');
		
		$sql = "select bank_name || ', ' || bank_cabang as bank_name, bankid from p_bank WHERE bank_name = '$parent_id' ORDER BY bank_cabang";
		$rs = $base->dbQuery($sql);
		
		if($rs)
		{
			while(!$rs->EOF)
			{
				$response['id'] = $rs->fields['bankid'];
				$response['nama'] = $rs->fields['bank_name'];
				$rs->moveNext();
			}
		}
		else
		{
			$response['error'] = "Query Error";
		}
		
		
		die(json_encode($response));
	}/*}}}*/
	
}
