<?php
/**
 * dadan <developer7@gmail.com>
 * 
 * 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class test extends Modules
{
	var $tpl = "";
	var $modname = "test";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function test(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("test: base class not loaded");
	
		//run parent's constructor
		$this->Modules();
	
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("test: no submenu '$submenu' function");
		return $this;
	}/*}}}*/
	
	/** controller, sub command dari module ini dari param 'cmd',
	 *  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else 
			die('lieur');
	}/*}}}*/
	
	function sub_coba($base) /* {{{ */
	{
		loadclass('numbers2words');
		//print_r(get_declared_classes());
		$n2w = new numbers2words;
		//print_r(get_class_methods($n2w));
		
		$duit = 11101;
		$hasil = $n2w->toWords($duit);
		echo $duit.'<br>' . $hasil;
		
		
		
		
		
		die('<br>okeh banget nih');
		
	} /* }}} */

}

?>
