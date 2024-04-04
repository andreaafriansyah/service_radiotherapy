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

$x->init($kcfg,$_SESSION['template']);
$mod = @basename($_REQUEST['mod']);
if (file_exists('layout/' . $mod . '.xml'))
{
	$x->getxml($mod . '.xml');
	$leftmenu = $_GET['drleft'];
	if($leftmenu=='t'){
		$x->run_mainpage("dash2.html");
	}else{
		$x->run_mainpage("dash_.html");
	}
}
else //default
{
	$uc = new User($x,'auth');
	$tpl = $x->_get_tpl("dash_index.html");
	$tpl->echoParsedPage();
}

//luki
$x->db->close();
?>
