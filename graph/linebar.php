<?php

$jdir = dirname(__FILE__) . "/../classes/jpgraph";
require(dirname(__FILE__) . "/../config/config.inc.php");
include ("$jdir/jpgraph.php");
include ("$jdir/jpgraph_log.php");
include ("$jdir/jpgraph_line.php");
include ("$jdir/jpgraph_bar.php");

include ("$jdir/jpgraph.inc.php");

session_start();
session_register("rawdata");

$img = new JPGraph;
$img->loadData();
//print_r($img);
//exit;


// Display the graph
$img->print_image();
//@session_destroy();
?>
