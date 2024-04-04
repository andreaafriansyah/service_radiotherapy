<?php

require_once("config/config.inc.php");
LoadClass("base.parsexml.mainpage");

$x = new MainPage;
$x->init($kcfg);

$mod = @basename($_REQUEST['mod']);
if (file_exists('layout/' . $mod . '.xml'))
{
	$x->getxml($mod . '.xml');
	$drf = $_GET["drf"];
    if($drf=='x'){
		//ini html buat antrian farmasi karena css plasmana beda eung
		$x->run_mainpage("vf_index.html");
	}else if($drf=='t'){
		//ini html buat antrian farmasi karena css plasmana beda eung
		$x->run_mainpage("plasma_ant_far.html");
	}else if($drf=='p'){
		//ini html buat antrian pendaftaran karena css plasmana beda eung
		$x->run_mainpage("plasma_ant_pdf.html");
		// $x->run_mainpage("plasma_ant_pdf_new.html");
	}else if($drf=='poli'){
                $x->run_mainpage("plasma_ant_poli.html");
	}else{
		$x->run_mainpage("plasma.html");
	}
}
else //default
{
	//$x->getxml('default.xml');
	//$x->run_mainpage("detail.html");
  $uc = new User($x,'auth');
  $tpl = $x->_get_tpl("index.html");
  $tpl->echoParsedPage();
}

//luki
$x->db->close();
?>
