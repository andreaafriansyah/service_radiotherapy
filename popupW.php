<?php

require_once("config/config.inc.php");
LoadClass("base.parsexml.mainpage");

$x = new MainPage;
$x->init($kcfg);

$mod = @basename($_REQUEST['mod']);
//$mod = $_GET['mod'];
if (file_exists('layout/' . $mod . '.xml'))
{	
	$x->getxml($mod . '.xml');	
	$x->run_mainpage("popupW.html");
	$x->db->close();
} 

?>
