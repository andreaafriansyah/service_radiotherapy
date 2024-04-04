<?php 

	include(dirname(__FILE__)."/../tera.php");
	
	class doctor extends tera
	{
		
		function __construct(&$base)
		{
      $this->tera($base);
		}

    function sub_index (&$base)/*{{{*/
    {
    	$tpl = $base->_get_tpl('modules/doctor/doctor.html');
    	$tpl->echoParsedPage();
    }/*}}}*/

    function run(&$base)
  	{
  		$submenu = $this->get_var('cmd');
      if (method_exists($this,"$submenu") && (!eregi('controller',$submenu)))
      {
          $func = "$submenu";
          $this->$func($base);
      }
      else 
          $this->sub_index($base);
  	}

	}

	auto_exec(__FILE__);