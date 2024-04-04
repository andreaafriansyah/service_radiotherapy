<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class coba extends Payroll {
	var $tpl = "";
	var $modname = "ump";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function coba(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("coba: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("coba: no submenu '$submenu' function");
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
	
	function sub_view_flow($base){
		$sql = "select jumlah,jumlahwh, bulan, tahun, tanggal from person_timesheet where is_overtime='t' and pid='324'";
		$rs = $base->db->Execute($sql);
		$arr = $rs->GetArray();

		$a = array(
				array('1 a', '1 b', '1 c'),
				array('2 a', '2 b', '2 c')
		);
		
		$b = array('1 a', '1 b', '1 c');

		echo	"index : " . array_search('1 a', $a);
		
/*		if(array_search('1 a', $b)){
			echo	"true";
		}else{
			echo	"false";
		}*/
	}	
}
?>
