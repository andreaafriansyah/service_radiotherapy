<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class pesangon extends Payroll {
	var $tpl = "";
	var $modname = "pesangon";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function pesangon(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("pesangon: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("pesangon: no submenu '$submenu' function");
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
		else return $this->sub_list_pesangon($base);
	}/*}}}*/
	
	/** sub_list_pesangon
	*	buat nampilin daftar pesangon yang tersedia di dalem database pesangon
	*/
	function sub_list_pesangon($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_listpesangonaccrued.html");
		
		$sql = "select * from pesangon_accrued";
		$rs = $base->db->Execute($sql);
		
		if(!$rs->EOF){
			$tpl->Assign(array(
				'BASESALARY'	=> $base->getLang('Base Salary * '),
				'VPESANGON'		=> $rs->fields['prosentase']
			));
		}else{
			$tpl->Assign(array(
				'BASESALARY'	=> $base->getLang('<i>belum di set</i>'),
				'VPESANGON'		=> $base->getLang('')
			));
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*	sub_add_pesangon
	*	buat NAMPILIN halaman tambah data person pesangon
	*/
	function sub_add_pesangon($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_inputpesangonaccrued.html");
		$sql = "select * from pesangon_accrued";
		$rs = $base->db->Execute($sql);

		$tpl->Assign(array(
			'TITLE'	=> $base->getLang('Edit Pengali Pesangon'),
			'NILAI'	=> $base->getLang('Masukkan Pengali Baru'),
			'VNILAI'=> $rs->fields['prosentase']
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*	sub_act_add_pesangon
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_pesangon($base){	
		$prosentase = $this->get_var("prosentase");
		
		$sql = "update pesangon_accrued set prosentase='$prosentase'";
		$rs = $base->db->Execute($sql);

		echo	"<script language=\"JavaScript\">window.alert('Prosentase For Pesangon Accrued Has Been Changed');window.close();window.opener.location.reload();</script>";
	}

}
?>
