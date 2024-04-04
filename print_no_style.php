<?php

require_once("config/config.inc.php");
LoadClass("base.parsexml.mainpage");

$x = new MainPage;
$x->init($kcfg);

$mod = @basename($_REQUEST['mod']);
if (file_exists('layout/' . $mod . '.xml'))
{
	$x->getxml($mod . '.xml');
	$x->run_mainpage("tpl_prints.html");
}
else //default
{
	$x->getxml('default.xml');
	$x->run_mainpage("detail_no_style.html");
}


?>
