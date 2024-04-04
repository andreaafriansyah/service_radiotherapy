<?php
/**
 * antio <antio_7@yahoo.com>
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class email extends Modules
{
  var $tpl     = "";
  var $modname = "email";
  var $errmsg  = "";
  


  //parameter 'base' is a caller class that extends base class
  function email(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("extra_app: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("extra_app: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/extra_flow.png');
    $this->tpl =& $tpl;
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
		else return $this->sub_view_flow($base);
	}/*}}}*/
	
	function sub_send_email($base)/*{{{*/
	{
		  require_once "/home/terakorp/swift/Swift.php";
		  require_once "/home/terakorp/swift/Swift/Connection/SMTP.php";
		  $swift =& new Swift(new Swift_Connection_SMTP("192.168.1.4"));
		  
	 	$recipients =& new Swift_RecipientList();	
		$allto = split(';',$this ->get_var('to'));
		foreach($allto as $v => $k)
		{
			$recipients->addTo($k);
		}
		$allcc = split(';',$this ->get_var('cc'));
		foreach($allcc as $v => $k)
		{
			$recipients->addCc($k);
		}
		//$recipients->addBCc("kris@brawijaya.com");
		$messagea =& new Swift_Message("Need Approval",$this ->get_var('message'));
		
		 
		if(!$recipients->null)
		{
				if ($swift->send($messagea, $recipients, "teramedik@brawijaya.com")) 
				{
					die("<script language>alert('".$base->getLang('Email Sent')."');window.location.replace(\'?mod=masterdata_admin&cmd=list_temp_it&{MYSID}\');</script>");
				}
				else 
				{
					echo "Failed";
				}
		}// Send*/
		 
	   $this->tpl = $tpl;
	}/*}}}*/
}
?>
