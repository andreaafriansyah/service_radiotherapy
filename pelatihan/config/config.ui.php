<?php

//template yg digunakan
$_SESSION['template'] = 'v5';

//base URL
define('APP_URL', $kcfg['url']);

require_once(KCFG_TPLDIR . $_SESSION['template'] . '/lib/config.php');


//CONFIGURATION for SmartAdmin UI

//ribbon breadcrumbs config
//array("Display Name" => "URL");
$breadcrumbs = array(
      "Home" => APP_URL
    );


$page_nav = array(
  "blank" => array(
    "title" => "Blank",
    "icon" => "fa-home",
    "url" => "/templates/".$_SESSION['template']."/ajax/dashboard.php"
  )
);


//configuration variables
$page_title = "";
$page_css = array();
$no_main_header = false; //set true for lock.php and login.php
$kcfg['page_body_prop'] = array(); //optional properties for <body>
$kcfg['page_html_prop'] = array(); //optional properties for <html>

