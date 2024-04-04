<?php

require_once("config/config.inc.php");
LoadClass("base.parsexml.mainpage");

$dologin = $_REQUEST['dologin'];
$mod = $_REQUEST['mod'];

if (($mod == 'mainlogin') && ($dologin != ''))
{
  //luki quick hack
  if ($_REQUEST['db'] == 'teramedv2_devel')
  {
    $_SESSION['tmv2_db'] = 'teramedv2_devel';
  }
  elseif ($_REQUEST['db'] == 'apus')
  {
    $_SESSION['tmv2_db'] = 'apus';
  }
  else
  {
    //$_SESSION['tmv2_db'] == '';
    //unset($_SESSION['tmv2_db']);
    //die("TEST");
  }

}

$deftpl = $_REQUEST['mode'];
if ($deftpl == 'mobile')
{
  $_SESSION['template'] = 'mobile';
}

//sementara
$_SESSION['template'] = 'default';

$x = new MainPage;
$x->init($kcfg,$_SESSION['template']);

$mod = @basename($mod);
if (file_exists('layout/' . $mod . '.xml'))
{
	$x->getxml($mod . '.xml');
	$x->run_mainpage("detail.html");
}
else //default
{
	// $x->getxml('patient.xml');
  $uc = new User($x,'auth','t');
	$x->run_mainpage("detail.html");
  //$tpl = $x->_get_tpl("index.html");
  //$tpl->echoParsedPage();
}

?>
