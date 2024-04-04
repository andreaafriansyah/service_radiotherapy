<?php

require_once("config/config.inc.php");
LoadClass("base.parsexml.mainpage");

$x = new MainPage;
$x->init($kcfg);

    $_SESSION['template'] = '';


$mod = @basename($_REQUEST['mod']);
if (file_exists('layout/' . $mod . '.xml'))
{
	$x->getxml($mod . '.xml');
  if ($print_plain=='y')
  {
  	$x->run_mainpage("tpl_print_plain.html");
  }
  else
  {
  	$x->run_mainpage("tpl_print.html");
  }
}
else //default
{
	$x->getxml('default.xml');
	$x->run_mainpage("detail.html");
}


?>
