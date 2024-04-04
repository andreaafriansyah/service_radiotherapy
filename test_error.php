<?php
function testah($satu)
{
  echo $satu;
  $satu = "AAAA<br>";
  return $satu;
}

$sasa = "huuhy<br>";
$sese =& testah(&$sasa);
echo $sasa . '::' . $sese . "<br>";
$sese = 'bbbbb';
echo $sasa . '::' . $sese;
