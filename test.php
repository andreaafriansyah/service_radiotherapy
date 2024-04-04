<?php
$tes = 'a';
$a0 = 'c';
$b0 = 'e';
$b1 =& $b0;

$arr = 'abc';


function test_array($arr0)
{
  $arr0[0] = 'zzzz';
}

test_array(array(&$arr,$tes,$a0));

$r =& $_REQUEST;

echo "before: $tes :: $a0 :: $b1 :: {$_REQUEST['aa']} :: $arr <br>";

$b0 = 'fffff';
$r['aa'] = 'huhuy';

function huh(&$a, $b)
{
  $a = 'bbbb';
  $b = 'cccccc';
}

huh($tes,$a0);

echo "after: $tes :: $a0 :: $b1 :: {$_REQUEST['aa']} ::$arr <br>";


?>
