<?php
//luki: tambah pattern ini utk block sql injection attack

$pattern = array(
//"/\bor\b\s*?(?:\d{1,10}|[\'\"][^=]{1,10}[\'\"])\s*?[=<>]+/i", //username=anonymous95893444'%20and%20'1'<>'2&password=audit123
//"/\band\b\s*?(?:\d{1,10}|[\'\"][^=]{1,10}[\'\"])\s*?[=<>]+/i", //username=anonymous95893444'%20and%20'1'<>'2&password=audit123
"/\bunion\b.{1,4}?\s*\bselect\b/i", // UNION ALL SELECT ...
//"/\bSELECT\b\s*\(CASE\s*\bWHEN\b/i",
"/\bCREATE\s*OR\s*REPLACE\s*FUNCTION\b/i",
//"/[\",']\s*\bORDER\s*BY\b/i",
"/\bcast\b\s*\(\s*\bchr\b/i",
"/\bcast\b\s*\(\s*\(\s*\bchr\b/i",
"/\bpg_sleep\b/i",
//"/;[\s]*?\bdrop\b[\s]*?table/i" //;drop table
);

function implode_multi($separator, $arrayvar) {
  $out = "";
  foreach ($arrayvar as $key=>$av)
  {
    $out .= $separator.$key;

    if (is_array ($av))
            $out .= implode_multi($separator, $av); // Multi Dimensional array
    else
            $out .= $separator.$av;
  }

  return $out;
}


foreach ($_POST as $k=>$v)
{

  if(is_array($v)) $v = implode_multi(' ', $v);
  //check pattern to reject
  foreach ($pattern as $idx=>$pat)
  {
    if ((preg_match($pat, $v) > 0))
    {
      header(':', true, 405);
      die('Forbidden #2 ('.$k.'), please contact admin');
    }
  }
}


foreach ($_GET as $k=>$v)
{

  if(is_array($v)) $v = implode_multi(' ', $v);
  //check pattern to reject
  foreach ($pattern as $idx=>$pat)
  {
    if ((preg_match($pat, $v) > 0))
    {
      header(':', true, 405);
      die('Forbidden #2('.$k.'), please contact admin');
    }
  }
}

?>
