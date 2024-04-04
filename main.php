<?php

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
$tpl = $x->_get_tpl("index.html");
$tpl->assign('SID' , MYSID);

$mainpage = 'index.php?mod=mainpage';

//if (isset($_SESSION['userdata']) && $_SESSION['userdata']->check_perm($base,'pharmacy_depot')==true)
//{
	//$mainpage = 'index.php?mod=dashboard&cmd=notifyme';
//}
//$tpl->assign('VIFRAME',$mainpage);
$tpl->echoParsedPage();

?>
