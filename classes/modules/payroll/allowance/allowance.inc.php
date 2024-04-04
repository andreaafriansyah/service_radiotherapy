<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class allowance extends Payroll {
	var $tpl = "";
	var $modname = "allowance";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function allowance(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("allowance: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("allowance: no submenu '$submenu' function");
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
	
	/** sub_list_allowance
	*	buat nampilin daftar allowance yang tersedia di dalem database allowance
	*/
	function sub_list_allowance($base){
		$tpl = $base->_get_tpl("payroll_allowance.html");
		
		$tpl->Assign(array(
			'CODE'		=> $base->getLang('Code'),
			'DESC'		=> $base->getLang('Allowance Desc'),
			'CURRENCY'	=> $base->getLang('Currency'),
			'TYPE'		=> $base->getLang('Type'),
			'POSITION'	=> $base->getLang('Position'),
			'AMOUNT'	=> $base->getLang('Amount')
		));
		
		/*
		$tpl->defineDynamicBlock('row');
		$sql = "select * from person_allowance";
		//die($sql);
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while(!$rs->EOF){
			$tpl->assignDynamic('row', array(
				'PPID'		=> $rs->fields['ppid'],
				
				'VCODE'		=> $rs->fields['allowance_code'],
				'VDESC'		=> $rs->fields['allowance_desc'],
				'VAMOUNT'	=> $rs->fields['jumlah']
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		*/
		$this->tpl = $tpl;
	}
	
	/*	sub_add_allowance
	*	buat NAMPILIN halaman tambah data allowance
	*/
	function sub_add_allowance($base){
		$tpl = $base->_get_tpl("inputpayroll_allowance.html");
		$tpl->Assign(array(
				'CODE'		=> $base->getLang('Code'),
				'JENIS'		=> $base->getLang('Jenis'),
				'POSITION'	=> $base->getLang('Position'),
				'CURRENCY'	=> $base->getLang('Currency'),
				'AMOUNT'	=> $base->getLang('Amount')
		));
		$this->tpl=$tpl;
	}
	
	/*	sub_act_add_allowance
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_allowance($base){
		$submit = $this->get_var('Submit');
		
		if($submit == 'Cancel'){
			// do nothing
		}
		else if($submit == 'Save'){
		
		}
		
		echo	"<body onLoad=document.location='?mod=payroll_allowance&cmd=list_allowance'>";
	}
	
	/*	sub_edit_delete_allowance
	*	kalo $status = 'E', maka:
	*		nyiapin halaman 'inputallowance' menjadi halaman 'editallowance'
	*	kalo $status = 'D', maka:
	*		ngedelete record yang mau didelete
	*/
	function sub_edit_delete_allowance($base){
	}
	
}
?>