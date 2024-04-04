<?php
//$im = imagecreate(500,500);
$im = imagecreatetruecolor(500,500);
//$om = imagecreatefromjpeg('./image113.jpg');
$om = imagecreatefromjpeg('./apus.jpg');
//$om = imagecreatefromjpeg('../../../images/application/background.jpg');

$bg  = ImageColorAllocate ($im, 255, 255, 255);

imagecopy($im,$om,0,0,0,0,200,200);


$tc  = ImageColorAllocate ($im, 0, 0, 0);
ImageString ($im, 10, 105, 105, "Hehehehe", $tc);
header('Content-type: image/png');
imagepng($im);
imagedestroy($im);
imagedestroy($om);
exit;
?>
