<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class ump extends Payroll {
	var $tpl = "";
	var $modname = "ump";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function ump(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("ump: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("ump: no submenu '$submenu' function");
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
	
	/** sub_list_ump
	*	buat nampilin daftar ump yang tersedia di dalem database ump
	*/
	function sub_list_ump($base){
		$tpl = $base->_get_tpl("payroll_ump.html");
		
		$tpl->Assign(array(
			'CODE'	=> $base->getLang('Code'),
			'DESC'	=> $base->getLang('Desc'),
			'AMOUNT'=> $base->getLang('Amount')
		));
		
		/*
		$tpl->defineDynamicBlock('row');
		$sql = "select * from person_ump";
		//die($sql);
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while(!$rs->EOF){
			$tpl->assignDynamic('row', array(
				'PPID'		=> $rs->fields['ppid'],
				
				'VCODE'		=> $rs->fields['ump_code'],
				'VDESC'		=> $rs->fields['ump_desc'],
				'VAMOUNT'	=> $rs->fields['jumpah']
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		*/
		$this->tpl = $tpl;
	}
	
	/*	sub_add_ump
	*	buat NAMPILIN halaman tambah data person ump
	*/
	function sub_add_ump($base){
		$tpl = $base->_get_tpl("payroll_inputpayroll_ump.html");
		$tpl->Assign(array(
				'CODE'		=> $base->getLang('Code'),
				'JENIS'		=> $base->getLang('Jenis'),
				'POSITION'	=> $base->getLang('Position'),
				'CURRENCY'	=> $base->getLang('Currency'),
				'AMOUNT'	=> $base->getLang('Amount')
		));
		$this->tpl=$tpl;
	}
	
	/*	sub_act_add_ump
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_ump($base){
		$submit = $this->get_var('Submit');
		
		if($submit == 'Cancel'){
			// do nothing
		}
		else if($submit == 'Save'){
		
		}
		
		echo	"<body onLoad=document.ump='?mod=payroll_ump&cmd=list_ump'>";
	}
	
	/*	sub_edit_delete_ump
	*	kalo $status = 'E', maka:
	*		nyiapin halaman 'inputump' menjadi halaman 'editump'
	*	kalo $status = 'D', maka:
	*		ngedelete record yang mau didelete
	*/
	function sub_edit_delete_ump($base){
	}
	
}
?>