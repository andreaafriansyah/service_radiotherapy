<?php

//Set the content-type header as appropriate
header("Content-Type: image/png");

//Set the content-length header
//header("Content-Length: " . filesize($filename));

require_once("config/config.inc.php");

// Define relative path from this script to mPDF
define('_PHPQRCODE_PATH', 'classes/phpqrcode/');

include(_PHPQRCODE_PATH . "phpqrcode.inc.php");

$baseDir = $kcfg['basedir'];
$tempDir = $baseDir . 'tmp/phpqrcode/';

$data = $_REQUEST['data'];
$level = $_REQUEST['level'];
$size = $_REQUEST['size'];
if (empty($data)) die();

// image quality
$errorCorrectionLevel = 'L';
if (isset($level) && in_array($level, array('L','M','Q','H'))) {
  $errorCorrectionLevel = $level;
}

// image size
$matrixPointSize = 4;
if (isset($size)) {
  $matrixPointSize = min(max((int)$size, 1), 10);
}

$filename = $tempDir . 'phpqrcode_file_'.md5($data.'|'.$errorCorrectionLevel.'|'.$matrixPointSize).'.png';

if ( !file_exists($filename) ) {
  // generating
  QRcode::png($data, $filename, $errorCorrectionLevel, $matrixPointSize, 2);
}

//Set the content-length header (dipindahkan setelah file ada)
header("Content-Length: " . filesize($filename));

// get file
$fp = fopen($filename, 'rb');

// dump the picture and stop the script
fpassthru($fp);

die();
