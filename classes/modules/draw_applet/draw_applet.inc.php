<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki on 2003-12-28
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class draw_applet extends Modules
{
  var $tpl     = "";
  var $modname = "draw_applet";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function draw_applet(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("draw_applet: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("draw_applet: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/draw_applet_flow.png');
    $this->tpl =& $tpl;
	}/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
	 *  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
		else return $this->sub_view_flow($base);
	}/*}}}*/


  function sub_show_ops_image($base)/*{{{*/
  {
    header('Content-type: image/png');
    $odid = @intval($this->get_var('odid',-1));
    $w = $this->get_var('w',700);
    $h = $this->get_var('h',600);
    $sql = "SELECT img FROM ops_diagnosa WHERE odid='$odid'";
    $data =  $base->dbGetOne($sql);
    if ($data == '')
    {
      $im = @ImageCreate ($w, $h)
        or die ("Cannot Initialize new GD image stream");
      $background_color = ImageColorAllocate ($im, 255, 255, 255);
      //$text_color = ImageColorAllocate ($im, 233, 14, 91);
      //ImageString ($im, 1, 5, 5, $base->getLang('[no image]'), $text_color);
      ImagePng ($im);
      imagedestroy($im);
      exit;
    }
    else
    {
      echo base64_decode($data);
      exit;
    }
  }/*}}}*/

  /** @return base64encoded image uploaded by users */
  function sub_get_ops_image($base,$w=600,$h=360,$dimgid=-1,$data='')/*{{{*/
  {
    if ($data == '') return;
    //$im = @ImageCreate ($w, $h)
    $im = @imagecreatetruecolor ($w, $h)
        or die ("Cannot Initialize new GD image stream");
    //$background_color = ImageColorAllocate ($im, 255, 255, 255);
    $background_color = ImageColorAllocate ($im, 0, 0, 0);
    $rs = $base->dbquery("SELECT orig_filename,data FROM dept_image WHERE dimgid='$dimgid'");
    $oimg = $rs->fields['data'];
    if ($oimg != '')
    {
      $tmpfil1 = tempnam($base->kcfg['tmp_dir'],"drtmp");
      $fp = fopen($tmpfil1,"w");
      fwrite($fp,base64_decode($oimg));
      fclose($fp);
      if (eregi("jpg\$",$rs->fields['orig_filename']))
        $im0 = imagecreatefromjpeg($tmpfil1);
      elseif(eregi("png\$",$rs->fields['orig_filename']))
        $im0 = imagecreatefrompng($tmpfil1);
      else
        $im0 = imagecreatefromjpeg($tmpfil1);
      /*
      $im = @imagecreatefromstring(base64_decode($oimg))
        or die ("Cannot Initialize new GD image stream");
      */
    }
    else
    {
      $im0 = @ImageCreate ($w, $h)
        or die ("Cannot Initialize new GD image stream");
    	$bgcol = ImageColorAllocate ($im0, 255, 255, 255);
			imagefill($im0,0,0,$bgcol);
    }

    //imagecopymerge($im,$im0,0,0,0,0,$w,$h,100);
    imagecopy($im,$im0,0,0,0,0,imageSX($im0),imageSY($im0));

    $text_color = ImageColorAllocate ($im, 233, 14, 91);
    ImageString ($im, 1, 5, $h-10,  "teramedik - terakorp.com", $text_color);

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
          $cx = $pos[0] + $r/2;
          $cy = $pos[1] + $r/2;
          imagearc($im,$cx,$cy,$r,$r,0,360,$curcolor);
        }
        elseif ($idat[0] == "3") //draw text
        {
          $tmppos = explode("|",$idat[1]);
          $pos = explode(",",$tmppos[0]);
          ImageString ($im, 3, $pos[0], $pos[1], $tmppos[1], $curcolor);
        }
      }
    }

    $tmpfil = tempnam($base->kcfg['tmp_dir'],"drapp");
    ImagePng ($im, $tmpfil);
    imagedestroy($im);
    imagedestroy($im0);
    $data = base64_encode(implode("",file($tmpfil)));
    @unlink($tmpfil);
    @unlink($tmpfil1);
    return $data;
  }/*}}}*/

}

?>
