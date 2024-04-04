<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class workhours extends Payroll {
	var $tpl = "";
	var $modname = "workhours";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function workhours(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("workhours: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("workhours: no submenu '$submenu' function");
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
		else return $this->sub_list_workhours($base);
	}/*}}}*/
	
	function sub_list_workhours($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_listworkhours.html");
		
		$sql = "select * from workhours";
		$rs = $base->db->Execute($sql);
		
		if(!$rs->EOF){
			$tpl->Assign(array(
//				'BASESALARY'	=> $base->getLang('Base Salary * '),
				'VWORKHOURS'		=> $rs->fields['value']
			));
		}else{
			$tpl->Assign(array(
//				'BASESALARY'	=> $base->getLang('<i>belum di set</i>'),
				'VWORKHOURS'		=> $base->getLang('')
			));
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_add_workhours($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_inputworkhours.html");
		$sql = "select * from workhours";
		$rs = $base->db->Execute($sql);
		

		$tpl->Assign(array(
			'TITLE'	=> $base->getLang('Edit Workhours'),
			'NILAI'	=> $base->getLang('Masukkan Workhours Baru'),
			'VNILAI'=> $rs->fields['value']
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_add_workhours($base){/*{{{*/
 		$valwh = $this->get_var('valwh');

		$sql = "update workhours set value='$valwh'";
		$rs = $base->db->Execute($sql);

		echo	"<script language=\"JavaScript\">window.alert('The Value For Workhours Has Been Changed');window.close();window.opener.location.reload();</script>";
	}/*}}}*/


}
?>
