<?php
//test
require_once("config/config.inc.php");
require_once("config/config.ui.php");
LoadClass("base.parsexml.mainpage");

$x = new MainPage;

$x->init($kcfg,$_SESSION['template']);

$mod = @basename($_REQUEST['mod']);
if (file_exists('layout/' . $mod . '.xml'))
{
	$x->getxml($mod . '.xml');
	$x->run_mainpage("detail.html");
}
elseif($_REQUEST['concern_type_id']!="")
{
	$x->getxml('crm_report'.'.xml');
	$x->run_mainpage("detail.html");
}
else //default
{
	$x->getxml('index_v5.xml');
	$x->run_mainpage("detail.html");
  //$uc = new User($x,'auth');
  //$tpl = $x->_get_tpl("index.html");
  //$tpl->echoParsedPage();
}

//luki
$x->db->close();
?>