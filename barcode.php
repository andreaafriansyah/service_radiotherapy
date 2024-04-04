<?php

//Set the content-type header as appropriate
header("Content-Type: image/png");

//Set the content-length header
header("Content-Length: " . filesize($filename));

require_once("config/config.inc.php");

// Define relative path from this script to mPDF
define('_MYBARCODE_PATH', 'classes/mybarcode/');

include(_MYBARCODE_PATH . "mybarcode.inc.php");

$data = $_REQUEST['data'];
$width = $_REQUEST['width'];
$height = $_REQUEST['height'];
$type = $_REQUEST['type'];
if (empty($data)) die();
if (empty($width)) $width = BCD_DEFAULT_WIDTH;
if (empty($height)) $height = BCD_DEFAULT_HEIGHT;

$style  = BCS_ALIGN_CENTER;
$style |= BCS_IMAGE_PNG;

if ($type === 'C') {
  $obj = new C128CObject($width, $height, $style, $data);
} else if ($type === 'B') {
  $obj = new C128BObject($width, $height, $style, $data);
} else {
  $obj = new C128AObject($width, $height, $style, $data);
}

if (!$obj) die();

$obj->SetFont(BCD_DEFAULT_FONT);

$obj->DrawObject(BCD_DEFAULT_XRES);
$obj->FlushObject();

die();

