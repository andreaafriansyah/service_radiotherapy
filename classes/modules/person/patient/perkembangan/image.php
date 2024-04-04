<?
require("../../../../../config/config.inc.php");
$x = new Base;
$x->init($kcfg);
$sql = "select img as image FROM ops_diagnosa WHERE odid='$odid'";
$rs = $x->dbquery($sql,"error");
if ($rs->fields['image'] == "") die("no image");
header("Content-Type: image/gif");
$ee=base64_decode($rs->fields['image']);
echo $ee;
?>
