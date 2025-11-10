<?php
print("<?xml version=\"1.0\"?>");
require_once("config/config.inc.php");
LoadClass("base.parsexml.mainpage");
LoadClass("modules.sitelogo");
header("Content-type:text/xml");

$x = new MainPage;
$x->init($kcfg);

$mod = $_GET['mod'];
if ($mod == '') $mod = $_POST['mod'];

$mod = @basename($mod);
if (file_exists('layout/' . $mod . '.xml'))
{
	$x->getxml($mod . '.xml');
	$x->run_mainpage("xml_style.html");
}
else //default
{
//	$x->getxml('default.xml');
//	$x->run_mainpage("detail.html");
  $uc = new User($x,'auth');
  $tpl = $x->_get_tpl("index.html");
  $tpl->echoParsedPage();
}

$x->db->close();
?>
