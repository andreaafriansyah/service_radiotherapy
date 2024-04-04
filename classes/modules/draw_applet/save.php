<?php
  $im = @ImageCreate ($w, $h)
       or die ("Cannot Initialize new GD image stream");
  $bg = imagecreatefromjpeg($img)
       or die ("Cannot read JPEG image");
  $srci = getimagesize($img);
  $ww = $w;
  $hh = $h;
  if ($srci[0] < $ww) $ww = $srci[0];
  if ($srci[1] < $hh) $hh = $srci[1];

 $background_color = ImageColorAllocate ($im, 255, 255, 255);
 
 imagecopymerge($im,$bg,0,0,0,0,$ww,$hh,100);
 
 $text_color = ImageColorAllocate ($im, 233, 14, 91);
 ImageString ($im, 1, 5, $h-10,  "teramed - terakorp.com", $text_color);

 $allcolor = array();
 $curcolor = $background_color;
 $dat = explode(";",$data);
 if (!is_array($dat)) $dat = array();
 foreach ($dat as $k=>$v)
 {
   $idat = explode(":",$v);
   if ($idat[0] == "-1")  //set color
   {
     if ($allcolor['col'.$idat[1]] == '')
     {
       $rgb = explode(",",$idat[1]);
       $allcolor['col'.$idat[1]] = ImageColorAllocate($im,$rgb[0],$rgb[1],$rgb[2]);
     }
     $curcolor = $allcolor['col'.$idat[1]];
   }
   else
   {
     $pos  = explode(",",$idat[1]);
     //drawing mode
     if (($idat[0] == "0") || ($idat[0] == "1"))// draw line or points
     {
       imageline($im,$pos[0],$pos[1],$pos[2],$pos[3],$curcolor);
     }
     elseif ($idat[0] == "2") //draw circle
     {
       $x2 = abs($pos[2]-$pos[0]);
       $y2 = abs($pos[3]-$pos[1]);
       $r = sqrt(($x2*$x2)+($y2* $y2));
       imagearc($im,$pos[0],$pos[1],$r,$r,0,360,$curcolor);
     }
     elseif ($idat[0] == "3") //draw text
     {
       $tmppos = explode("|",$idat[1]);
       $pos = explode(",",$tmppos[0]);
       ImageString ($im, 3, $pos[0], $pos[1], $tmppos[1], $curcolor);
     }
   }
 }
 header ("Content-type: image/png");
 ImagePng ($im);
?>
