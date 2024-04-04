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
    $x->run_mainpage("detail_api_tes.html");
}
else //default
{
  echo "request aborted. no command specified";
}

//luki
$x->db->close();
?>
