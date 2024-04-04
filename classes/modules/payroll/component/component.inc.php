<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class component extends Payroll {
	var $tpl = "";
	var $modname = "component";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function component(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("component: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("component: no submenu '$submenu' function");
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
		else return $this->sub_list_component($base);
	}/*}}}*/

	function sub_list_component($base){/*{{{*/
			$tpl = $base->_get_tpl("payroll_component1.html");
			$tpl->defineDynamicBlock('row');

		$tpl->Assign(array(
			'CODE'			=> $base->getLang('Code'),
			'DESC'			=> $base->getLang('Description'),
			'FUNGSI'		=> $base->getLang('Function'),
			'COMPONENT'	=> $base->getLang('Component')
		));
		
		$sql = "select * from komponen_pp order by kopid";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while(!$rs->EOF){

			$tam=$rs->fields['is_penambahan']?'Penambahan':'Pengurangan';
			$tpl->assignDynamic('row', array(
				'VCODE'			=> $rs->fields['kopid'],
				'VCOMPONENT'=> $rs->fields['kom_name'],
				'VFUNGSI'   => $tam,
				'VDESC'			=> $rs->fields['kom_description']
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

			$this->tpl=$tpl;
	}/*}}}*/
	
	
	
}
?>
