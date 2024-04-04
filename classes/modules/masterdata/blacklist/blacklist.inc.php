<?php
/**
 * @author  Megaloman <benetto@gmail.com>
*/
loadClass('dateparse');
class blacklist extends masterdata
{
	var $tpl = "";
	var $modname = "masterdata.blacklist";
	var $errormsg="";
	//parameter 'base' is a caller class that extends base class
	//parameter 'base' is a caller class that extends base class
	//parameter 'base' is a caller class that extends base class
	function blacklist(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("$modname: base class not loaded");
		
		//run parent's constructor
		$this->Modules();
		
		if (method_exists($this,"sub_$submenu"))
		{
		$func = "sub_$submenu";
		$this->$func($base);
		}
		else htmldie("$modname: no submenu '$submenu' function");
		return $this;
	}/*}}}*/  
	  
	function sub_controller(&$base,$submenu="")/*{{{*/
	{

		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		$func = "sub_$submenu";
		$this->$func($base);
		}
		else return $this->sub_list($base);
	}/*}}}*/

	function sub_list($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("blacklist.html");
		$tpl->defineDynamicBlock('row');
		
		$sql = "SELECT * FROM blacklist_status";
		$rs = $base->dbQuery($sql);
		
		$no = 1;
		if($rs->EOF) $tpl->assign('row', '<tr><td colspan="4">'.$base->getLang('Tidak ada data').'</td></tr>');
		else while(!$rs->EOF) {			
			
			$tpl->assignDynamic('row', array('no'=>$no++));
			$tpl->assignDynamic('row', $rs->fields);
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}		
		
		$tpl->assign(array(
			'SID' 				=> MYSID
						
		));
		
		$this->tpl = $tpl;		
	}/*}}}*/
	
	function sub_edit($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("blacklist_edit.html");		
		$bsid = $this->get_var('bsid');
		
		if($bsid > 0) {
			$sql = "SELECT * FROM blacklist_status WHERE bsid = $bsid";
			$rs = $base->dbQuery($sql);
		}
		
		// static
		$tpl->assign(array(
			'bsid'			=> $bsid,
			'bsname' 			=> $this->get_var('bsname', $rs->fields['bsname']),
			'bscolor' 			=> $this->get_var('bscolor', $rs->fields['bscolor']),
			'SID' 				=> MYSID
		));
		
		$this->tpl = $tpl;		
	}/*}}}*/
	
	function sub_act($base)/*{{{*/
	{
		$bsid = $this->get_var('bsid', 0);
		$create_id = $this->S['userdata']->pid;

		$sql = "SELECT * FROM blacklist_status WHERE bsid = $bsid";
		$rs = $base->dbQuery($sql);

		$rec = array();
		$rec['bsname'] = $this->get_var('bsname');
		$rec['bscolor'] = $this->get_var('bscolor');

		if($bsid > 0) // edit
			$sqlu = "UPDATE blacklist_status SET bsname = '{$this->get_var('bsname')}', bscolor = '{$this->get_var('bscolor')}', modify_id = $create_id WHERE bsid = $bsid";
		else // add
			$sqlu = "INSERT INTO blacklist_status(bsname,bscolor,create_id) VALUES('{$this->get_var('bsname')}','{$this->get_var('bscolor')}',$create_id)";
		$ok = $base->dbquery($sqlu);

		die('<script language="javascript">window.opener.location.reload(); window.close();</script>');

	}/*}}}*/
}
?>
