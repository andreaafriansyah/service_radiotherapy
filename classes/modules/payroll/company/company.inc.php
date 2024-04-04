<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class company extends Payroll {
	var $tpl = "";
	var $modname = "company";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function company(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("company: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("company: no submenu '$submenu' function");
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
		else return $this->sub_view_flow($base);
	}/*}}}*/
	
	/** sub_list_company
	*	buat nampilin daftar company yang tersedia di dalem database company
	*/
	function sub_list_company($base){
		$tpl = $base->_get_tpl("payroll_company.html");
		
		$tpl->Assign(array(
			'NAME'						=> $base->getLang('Name Company'),
			'ADDRESS'					=> $base->getLang('Address'),
			'NPWP'						=> $base->getLang('NPWP'),
			'MULTI_CURR'				=> $base->getLang('Multi Currency'),
			'BASE_CURR'					=> $base->getLang('Base Currency'),
			'THR_CALCULATION'			=> $base->getLang('THR Calculation'),
			'ANNUAL_MEDICAL_ALLOWANCE'	=> $base->getLang('Annual Medical Allowance'),
			'LEAVE_PAYMENT'				=> $base->getLang('Leave Payment')
		));
		
		/*
		$tpl->defineDynamicBlock('row');
		$sql = "select * from person_company";
		//die($sql);
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while(!$rs->EOF){
			$tpl->assignDynamic('row', array(
				'PPID'		=> $rs->fields['ppid'],
				
				'VCODE'		=> $rs->fields['company_code'],
				'VDESC'		=> $rs->fields['company_desc'],
				'VAMOUNT'	=> $rs->fields['jumlah']
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		*/
		$this->tpl = $tpl;
	}
	
	/*	sub_add_company
	*	buat NAMPILIN halaman tambah data person company
	*/
	function sub_add_company($base){
		$tpl = $base->_get_tpl("inputpayroll_company.html");
		$tpl->Assign(array(
				'CODE'		=> $base->getLang('Code'),
				'JENIS'		=> $base->getLang('Jenis'),
				'POSITION'	=> $base->getLang('Position'),
				'CURRENCY'	=> $base->getLang('Currency'),
				'AMOUNT'	=> $base->getLang('Amount')
		));
		$this->tpl=$tpl;
	}
	
	/*	sub_act_add_company
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_company($base){
		$submit = $this->get_var('Submit');
		
		if($submit == 'Cancel'){
			// do nothing
		}
		else if($submit == 'Save'){
		
		}
		
		echo	"<body onLoad=document.company='?mod=payroll_company&cmd=list_company'>";
	}
	
	/*	sub_edit_delete_company
	*	kalo $status = 'E', maka:
	*		nyiapin halaman 'inputcompany' menjadi halaman 'editcompany'
	*	kalo $status = 'D', maka:
	*		ngedelete record yang mau didelete
	*/
	function sub_edit_delete_company($base){
	}
	
}
?>