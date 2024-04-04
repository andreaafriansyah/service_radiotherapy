<html>
<head>


<?php
if ($frm)
{
}
?>
</head>

<body>
<?php
require_once(dirname(__FILE__)."/calendar_jl.inc.php");
$thisfile = $PHP_SELF;
$cj = new Calendar_JL();
$cj->mkCalendar($dnow,$mnow,$ynow);
?>
</body>
</html>
