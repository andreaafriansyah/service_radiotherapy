<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class overtime extends Payroll {
	var $tpl = "";
	var $modname = "overtime";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function overtime(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("overtime: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("overtime: no submenu '$submenu' function");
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
		else return $this->sub_list_overtime($base);
	}/*}}}*/
	
	/** sub_list_overtime
	*	buat nampilin daftar overtime yang tersedia di dalem database overtime
	*/
	function sub_list_overtime($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_listovertime_listpesangonaccrued_workhour.html");
		
		$sql = "select * from p_setup_overtime";
		$rs = $base->db->Execute($sql);
		
		if(!$rs->EOF){
			$tpl->Assign(array(
				'BASESALARY'	=> $base->getLang('Base Salary'),
				'VOVERTIME'		=> ' / '. $rs->fields['divider']
			));
		}else{
			$tpl->Assign(array(
				'BASESALARY'	=> $base->getLang('<i>belum di set</i>'),
				'VOVERTIME'		=> $base->getLang('')
			));
		}
		
		
		
//		$tpl = $base->_get_tpl("payroll_listpesangonaccrued.html");
		
		$sql = "select * from p_pesangon_accrued";
		$rs = $base->db->Execute($sql);
		
		if(!$rs->EOF){
			$tpl->Assign(array(
				'BASESALARY'	=> $base->getLang('Base Salary'),
				'VPESANGON'		=> ' * '. $rs->fields['prosentase']
			));
		}else{
			$tpl->Assign(array(
				'BASESALARY'	=> $base->getLang('<i>belum di set</i>'),
				'VPESANGON'		=> $base->getLang('')
			));
		}
		
		
		
		
		$sql = "select * from p_workhours";
		$rs = $base->db->Execute($sql);
		
		if(!$rs->EOF){
			$tpl->Assign(array(
				//'BASESALARY'	=> $base->getLang('Base Salary * '),
				'VWORKHOURS'		=> $rs->fields['value']
			));
		}else{
			$tpl->Assign(array(
				//'BASESALARY'	=> $base->getLang('<i>belum di set</i>'),
				'VWORKHOURS'		=> $base->getLang('')
			));
		}

		$tpl->defineDynamicBlock(array('row'));
		//settingan overtime libur sesuai kepmen
		$sql = "SELECT * FROM p_std_value WHERE keyname LIKE 'ot_%' ORDER BY keyname";
		$rs = $base->dbquery($sql);
		$data = array();
		while (!$rs->EOF)
		{
			$data[$rs->fields['keyname']] = $rs->fields['floatval'];
			$tpl->assignDynamic('row',array(
			'DESC' => $rs->fields['description'],
			'VAL' => $rs->fields['floatval'],
			'SAT' => $rs->fields['textval'],
			'keyname' => $rs->fields['keyname'],			
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_update_setup ($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('payroll_setup_overtime_rule.html');
		
		$keyname = $this->get_var('keyname');
		$sql = "SELECT * FROM p_std_value WHERE keyname='{$keyname}'";
		$rs = $base->dbquery($sql);
		$tpl->Assign(array(
			'TITLE' => $base->getLang('Update Overtime Rules'),
			'NILAI' => $rs->fields['description'],
			'VNILAI' => $rs->fields['floatval'],
			'SAT' => $rs->fields['textval'],
			'keyname' => $rs->fields['keyname'],			
		));
		
		$this->tpl = $tpl;
		
	}/*}}}*/
	
	
	function sub_act_update_setup ($base)/*{{{*/
	{
		$keyname = $this->get_var('keyname');
		$val = $this->get_var('divider',0);
		$sql = "UPDATE p_std_value SET floatval=$val WHERE keyname='$keyname'";
		$base->dbquery($sql);
		$tpl = $base->getMessagePage("<script>alert('Rule updated.');window.opener.location.replace('?mod=payroll_overtime&cmd=list_overtime');window.close();</script>");
		
		$this->tpl = $tpl;
		
	}/*}}}*/
	
	/*	sub_add_overtime
	*	buat NAMPILIN halaman tambah data person overtime
	*/
	function sub_add_overtime($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_inputovertime.html");
		$sql = "select * from p_setup_overtime";
		$rs = $base->db->Execute($sql);

		$tpl->Assign(array(
			'TITLE'	=> $base->getLang('Edit Divider Overtime'),
			'NILAI'	=> $base->getLang('Insert New Divider'),
			'VNILAI'=> $rs->fields['divider']
		));
		$this->tpl=$tpl;
	}/*}}}*/
	
	/*	sub_act_add_overtime
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_overtime($base){/*{{{*/
		$divider = $this->get_var("divider");
		
		$sql = "update p_setup_overtime set divider = '$divider'";
		$rs = $base->db->Execute($sql);

		echo	"<script language=\"JavaScript\">window.alert('Overtime Divider Has Been Changed');window.close();window.opener.location.reload();</script>";
	}/*}}}*/

}
?>
