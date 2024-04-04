<?php 

	# load class tera
	include(dirname(__FILE__)."/../tera.php");

	class lib extends tera
	{
		function __construct(&$base)
		{
      $this->tera($base);
		}

		function run(&$base)
    {
      $submenu = $this->get_var('cmd');
      if (method_exists($this,"sub_$submenu") && (!eregi('run',$submenu)))
      {
        $func = "sub_$submenu";
        $this->$func($base);
      }
      else 
        $this->index($base);
    }

		function sub_cToken(&$base)
		{
			check_login($base);
			$xToken = _decrypt($_REQUEST['XJWT']);
			if ( is_array($xToken) && isset($xToken['timestamp']) && isset($xToken['expire']) && ($xToken['timestamp'] + $xToken['expire'] < time()) )
				die(json_encode(array('status'=>'Valid Request','JWT'=>create_token())));
			else
				die(json_encode(array('status'=>'Invalid Request')));
		}
	}

	auto_exec(__FILE__);