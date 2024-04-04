<?php
/**
  * @author Jaya <jaya_studiocs@yahoo.com>
  * Edited By Jaya
  * last: Wed Jan 21 11:01:44 WIB 2004
*/
loadClass('dateparse');
class Bloodbank extends Patient
{
  var $modname = 'Blood Bank';
	
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		$func = "sub_".$submenu;
		if(method_exists($this,$func))
		{
			return $this->$func($base);
		}
		else
		{
			die("controller : no submenu '".$submenu."'");
		}
	} /*}}}*/
	
	/*--------------Blood Bank detail Inap------*/
	function sub_bloodbank_detail_inap($base)/*{{{*/
	{
    	$d = new dateparse();
		$tpl = $base->_get_tpl('bloodbank_inap.html');
		$this->tpl = $tpl;
	}/*}}}*/



}
?>
