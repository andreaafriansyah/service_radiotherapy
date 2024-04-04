<?
require("../../../config/config.inc.php");
$x = new Base;
$x->init($kcfg);
$sql = "select image FROM {$x->kcfg['table']['sidenews']} WHERE snid='$snid'";
$rs = $x->dbquery($sql,"error");
if ($rs->fields['image'] == "") die("no image");
header("Content-Type: image/gif");
$ee=base64_decode($rs->fields['image']);
echo $ee;
?>
