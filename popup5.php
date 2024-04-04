<?php
require_once("config/config.inc.php");
LoadClass("base.parsexml.mainpage");

$x = new MainPage;

$x->init($kcfg);

$mod = @basename($_REQUEST['mod']);
if (file_exists('layout/' . $mod . '.xml'))
{
	$x->getxml($mod . '.xml');
	$x->run_mainpage("detail5.html");
}
else //default
{
  $uc = new User($x,'auth');
  $tpl = $x->_get_tpl("index.html");
  $tpl->echoParsedPage();
}

//luki
$x->db->close();
?>
