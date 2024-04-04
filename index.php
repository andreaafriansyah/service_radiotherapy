<?php
//test
require_once("config/config.inc.php");
LoadClass("base.parsexml.mainpage");

$x = new MainPage;


$deftpl = $_REQUEST['mode'];
if ($deftpl == 'mobile')
{
  $_SESSION['template'] = 'mobile';
} 
else
{
  $_SESSION['template'] = '';
}

$x->init($kcfg,$_SESSION['template']);

$mod = @basename($_REQUEST['mod']);
if (file_exists('layout/' . $mod . '.xml'))
{
	$x->getxml($mod . '.xml');
	$x->run_mainpage("detail.html");
}
elseif($_REQUEST['concern_type_id']!=""){
	$x->getxml('crm_report'.'.xml');
	$x->run_mainpage("detail.html");
}
else //default
{
	//$x->getxml('default.xml');
	//$x->run_mainpage("detail.html");
  $uc = new User($x,'auth','t');
  $tpl = $x->_get_tpl("index.html");
  $tpl->echoParsedPage();
}

//luki
$x->db->close();
?>
