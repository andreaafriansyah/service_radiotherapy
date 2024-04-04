<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2006-11-10 12:47:26
 * Showing main App grafik_vital
 *
*/

class grafik_vital extends modules
{
  var $tpl = "";
  var $modname = "grafik_vital";
  var $pesan = "";

	var $msg = '';

  //parameter 'base' is a caller class that extends base class
    function grafik_vital(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("grafik_vital: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("grafik_vital: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return;
  }/*}}}*/

  function sub_show_vital_old ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('grafik_vital_show.html');
    $regpid = $this->get_var('regpid',0);
    $sql = "SELECT DATE(reg_date) AS tgl,no_reg,b.name_real,b.pid 
      FROM regpatient a , person b
      WHERE a.regpid=$regpid AND a.pid=b.pid";
    $rs = $base->dbquery($sql);
    $tgl = explode('-',$rs->fields['tgl']);
    $regno = 'REG. &nbsp;'. $rs->fields['no_reg'];
    $nama = " &nbsp; . &nbsp; ".$rs->fields['name_real'];
    $pidno = $this->get_medical_record_id($rs->fields['pid']);

    $tage=array(
        'Su',
        'Mo',
        'Tu',
        'We',
        'Th',
        'Fr',
        'Sa');
    $monat=array('',
        'January',
        'February',
        'March',
        'April',
        'May',
        'June',
        'July',
        'august',
        'September',
        'October',
        'November',
        'December');


    //prevnext gl
    loadclass('datetimemanager');
    $dateshifter=new dateTimeManager();

    $kmonat = $this->get_var('kmonat',intval($tgl[1]));
    $tag = $this->get_var('tag',intval($tgl[2]));
    $jahr = $this->get_var('jahr',$tgl[0]);

    $dayback = $this->get_var('dayback');
    $dayfwd = $this->get_var('dayfwd');

    if($dayback)
    {
      if($tag>$dayback)
      {
        $tag-=$dayback;
      }
      else
      {
        for($i=0;$i<$dayback;$i++)
        {
          if($tag>1) $tag--;
          elseif($kmonat==1)
            {
            $jahr--;
            $kmonat=12;
            $tag=31;
            }
            else
            {
            $kmonat--;
            //$tag=31;
            //while(!checkdate($kmonat,$tag,$jahr)) $tag--;
            $tag=date("t",mktime(0,0,0,$kmonat,1,$jahr));
            }
        //if($tagname) $tagname--; else $tagname=6;
        }
      }
    } else if($dayfwd)
      {
        //if($tagname==7) $tagname=1; else $tagname++;
          $tag++;
        if(!checkdate($kmonat,$tag,$jahr))
          {
            $tag=1;
            if($kmonat==12)
            {
              $kmonat=1;
              $jahr++;
            }
            else $kmonat++;
          }
        }
    //echo $tagname." day ";
    $tagname=date("w",mktime(0,0,0,$kmonat,$tag,$jahr));
    $tagnamebuf=$tagname;

    $date_start=date('Y-m-d',mktime(0,0,0,$kmonat,$tag,$jahr));
    $date_end=$dateshifter->shift_dates($date_start,-6,'d');




    $actmonat=$kmonat;
    $actjahr=$jahr;

    $PREVNEXT_TGL = '';
    $MAPRECT = '';$xxx = 0;$yyy = 99;
    for ($i=$tag,$acttag=$tag,$d=0,$tgbuf=$tagname;$i<($tag+7);$i++,$d++,$tgbuf++,$acttag++)
    {
      $PREVNEXT_TGL .= '<td';

      $this->aligndate($acttag,$actmonat,$actjahr); // function to align the date
      $MAPRECT .= "\r\n".'<AREA SHAPE="RECT" COORDS="'.$xxx.',0,'.$yyy.',133" HREF="javascript:popgetdailybpt(\'bp_temp\',\''.$regpid.'\',\''.$actjahr.'\',\''.$actmonat.'\',\''.$acttag.'\',\''.($d+1).'\',\''.$jahr.'\',\''.$kmonat.'\',\''.$tag.'\',\'0\')" title="Click to enter Temperature/Blood pressure for this day" >';
      $xxx += 100; $yyy += 100;

      switch($tgbuf)
        {
          case 0: $PREVNEXT_TGL .= ' bgcolor="orange"';break;
          case 6: $PREVNEXT_TGL .= ' bgcolor="#ffffcc"';break;
          case 7: $PREVNEXT_TGL .= ' bgcolor="orange"'; $tgbuf=0;break;
          default: $PREVNEXT_TGL .= ' bgcolor="white"';
        }

      if(!$d) $PREVNEXT_TGL .= ' align=left width="98">';else if($d>5) $PREVNEXT_TGL .= ' align=right width="98">';else $PREVNEXT_TGL .= ' align=center width="98">';
      if(!$d) $PREVNEXT_TGL .= '<a href=#>
        <img src="gui/img/common/default/l_arrowgrnsm.gif" border=0 width="12" height="12" alt="Move back 1 day. (right click to enter any date)" onMouseDown="setStartDate(\'dayback\',\''.$regpid.'\',\''.$jahr.'\',\''.$kmonat.'\',\''.$tag.'\',\'DUMMY\',\'0\');return false;"></a>';
      $PREVNEXT_TGL .= '
      <font face="verdana,arial" size="2" color="#000000" >'.$actmonat.'/'.$acttag.' . '.$tage[$tgbuf];

      if ($d==6) $PREVNEXT_TGL .= ' <a href="#">
        <img src="gui/img/common/default/r_arrowgrnsm.gif" border=0 width="12" height="12" alt="Move forward 1 day. (right click to enter any date)" onMouseDown="setStartDate(\'dayfwd\',\''.$regpid.'\',\''.$jahr.'\',\''.$kmonat.'\',\''.$tag.'\',\'DUMMY\',\'0\');return false;"></a>';

      $PREVNEXT_TGL .= '</td>';
      //$tgbuf++;
      $PREVNEXT_TGL .= "\n";
      }
    
    
    $tpl->assign(array(
      'REGPID' => $regpid,
      'THN' => $jahr,
      'BLN' => intval($kmonat),
      'HR' => intval($tag),
      'PREVNEXT_TGL' => $PREVNEXT_TGL,
      'MAPRECT' => $MAPRECT,
      'REGNO' => $regno,
      'PIDNO' => $pidno,
      'NAMA_REAL' => $nama,
    ));

    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_show_vital ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('grafik_vital_show.html');
    $regpid = $this->get_var('regpid',0);
    $sql = "SELECT DATE(reg_date) AS tgl,no_reg,b.name_real,b.pid 
      FROM regpatient a , person b
      WHERE a.regpid=$regpid AND a.pid=b.pid";
    $rs = $base->dbquery($sql);
    $tgl = explode('-',$rs->fields['tgl']);
    $regno = 'REG. &nbsp;'. $rs->fields['no_reg'];
    $nama = " &nbsp; . &nbsp; ".$rs->fields['name_real'];
    $pidno = $this->get_medical_record_id($rs->fields['pid']);

    $tage=array(
        'Su',
        'Mo',
        'Tu',
        'We',
        'Th',
        'Fr',
        'Sa');
    $monat=array('',
        'January',
        'February',
        'March',
        'April',
        'May',
        'June',
        'July',
        'august',
        'September',
        'October',
        'November',
        'December');


    //prevnext gl
    loadclass('datetimemanager');
    $dateshifter=new dateTimeManager();

    $kmonat = $this->get_var('kmonat',intval($tgl[1]));
    $tag = $this->get_var('tag',intval($tgl[2]));
    $jahr = $this->get_var('jahr',$tgl[0]);

    $dayback = $this->get_var('dayback');
    $dayfwd = $this->get_var('dayfwd');

    if($dayback)
    {
      if($tag>$dayback)
      {
        $tag-=$dayback;
      }
      else
      {
        for($i=0;$i<$dayback;$i++)
        {
          if($tag>1) $tag--;
          elseif($kmonat==1)
            {
            $jahr--;
            $kmonat=12;
            $tag=31;
            }
            else
            {
            $kmonat--;
            //$tag=31;
            //while(!checkdate($kmonat,$tag,$jahr)) $tag--;
            $tag=date("t",mktime(0,0,0,$kmonat,1,$jahr));
            }
        //if($tagname) $tagname--; else $tagname=6;
        }
      }
    } else if($dayfwd)
      {
        //if($tagname==7) $tagname=1; else $tagname++;
          $tag++;
        if(!checkdate($kmonat,$tag,$jahr))
          {
            $tag=1;
            if($kmonat==12)
            {
              $kmonat=1;
              $jahr++;
            }
            else $kmonat++;
          }
        }
    //echo $tagname." day ";
    $tagname=date("w",mktime(0,0,0,$kmonat,$tag,$jahr));
    $tagnamebuf=$tagname;

    $date_start=date('Y-m-d',mktime(0,0,0,$kmonat,$tag,$jahr));
    $date_end=$dateshifter->shift_dates($date_start,-6,'d');




    $actmonat=$kmonat;
    $actjahr=$jahr;

    $PREVNEXT_TGL = '';
    $MAPRECT = '';$xxx = 0;$yyy = 99;
    for ($i=$tag,$acttag=$tag,$d=0,$tgbuf=$tagname;$i<($tag+7);$i++,$d++,$tgbuf++,$acttag++)
    {
      $PREVNEXT_TGL .= '<td';

      $this->aligndate($acttag,$actmonat,$actjahr); // function to align the date
      $MAPRECT .= "\r\n".'<AREA SHAPE="RECT" COORDS="'.$xxx.',0,'.$yyy.',133" HREF="javascript:popgetdailybpt(\'bp_temp\',\''.$regpid.'\',\''.$actjahr.'\',\''.$actmonat.'\',\''.$acttag.'\',\''.($d+1).'\',\''.$jahr.'\',\''.$kmonat.'\',\''.$tag.'\',\'0\')" title="Click to enter Temperature/Blood pressure for this day" >';
      $xxx += 100; $yyy += 100;

      switch($tgbuf)
        {
          case 0: $PREVNEXT_TGL .= ' bgcolor="orange"';break;
          case 6: $PREVNEXT_TGL .= ' bgcolor="#ffffcc"';break;
          case 7: $PREVNEXT_TGL .= ' bgcolor="orange"'; $tgbuf=0;break;
          default: $PREVNEXT_TGL .= ' bgcolor="white"';
        }

      if(!$d) $PREVNEXT_TGL .= ' align=left width="98">';else if($d>5) $PREVNEXT_TGL .= ' align=right width="98">';else $PREVNEXT_TGL .= ' align=center width="98">';
      if(!$d) $PREVNEXT_TGL .= '<a href=#>
        <img src="gui/img/common/default/l_arrowgrnsm.gif" border=0 width="12" height="12" alt="Move back 1 day. (right click to enter any date)" onMouseDown="setStartDate(\'dayback\',\''.$regpid.'\',\''.$jahr.'\',\''.$kmonat.'\',\''.$tag.'\',\'DUMMY\',\'0\');return false;"></a>';
      $PREVNEXT_TGL .= '
      <font face="verdana,arial" size="2" color="#000000" >'.$actmonat.'/'.$acttag.' . '.$tage[$tgbuf];
      if ($d==6) $PREVNEXT_TGL .= ' <a href="#">
        <img src="gui/img/common/default/r_arrowgrnsm.gif" border=0 width="12" height="12" alt="Move forward 1 day. (right click to enter any date)" onMouseDown="setStartDate(\'dayfwd\',\''.$regpid.'\',\''.$jahr.'\',\''.$kmonat.'\',\''.$tag.'\',\'DUMMY\',\'0\');return false;"></a>';

      $PREVNEXT_TGL .= '</td>';
      //$tgbuf++;
      $PREVNEXT_TGL .= "\n";
      }
    
    
    $tpl->assign(array(
      'REGPID' => $regpid,
      'THN' => $jahr,
      'BLN' => intval($kmonat),
      'HR' => intval($tag),
      'PREVNEXT_TGL' => $PREVNEXT_TGL,
      'MAPRECT' => $MAPRECT,
      'REGNO' => $regno,
      'PIDNO' => $pidno,
      'NAMA_REAL' => $nama,
    ));

    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_grafik_vital_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->defineDynamicBlock('lst');

    $tpl->Assign('SUBMODULE',$base->getLang($this->modname));
    $menus = array(
      //$base->getLang('Kode Transaksi') => '?mod=grafik_vital&cmd=master_transaction&' . MYSID,
    );

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_datacurve ($base)/*{{{*/
  {
    loadclass('datetimemanager');
    $dateshifter=new dateTimeManager();
    /*
    CARE2X Integrated Information System for Hospitals and Health Care Organizations and Services
    Copyright (C) 2002,2003,2004,2005  Elpidio Latorilla & Intellin.org
    GNU GPL. For details read file "copy_notice.txt".
    */

    /**
    * This routine creates graphical chart for blood pressure and temperature
    */

    /**
    * Initialize some values
    */
    $xoffs=100; // The width of a day's column in pixels
    $xunit=$xoffs/24; // Unit of 1 hour in pixels = Width of day's column divided by 24 hours
    $yunit_temp=135/5; // Unit of y coord per temperature value in pixels
    $yunit_bp=135/200; // Unit of y coord per blood pressure value in pixels
    /**
    * Validate date value
    */
    $mo = $this->get_var('mo');
    $dy = $this->get_var('dy');
    $yr = $this->get_var('yr');
    $regpid = $this->get_var('regpid',0);
    ///*
    if(!isset($mo)||empty($mo)) $mo=date('m');
    if(!isset($dy)||empty($dy)) $dy=date('d');
    if(!isset($yr)||empty($yr)) $yr=date('Y');
    if(!extension_loaded('gd')) dl('php_gd.dll');

      $start=date('Y-m-d',mktime(0,0,0,$mo,$dy,$yr));
      $end=$dateshifter->shift_dates($start,-6,'d');
      $ok=false;
     /* $sql="SELECT DATE(create_time) AS msr_date,
        to_char(create_time,'HH24:MI') AS msr_time,bp AS value 
        FROM general WHERE regpid=$regpid AND bp IS NOT NULL
        AND DATE(create_time) BETWEEN '$start' AND '$end' ORDER BY create_time";*/
		
	  $sql="SELECT DATE(create_date) AS msr_date,
        to_char(create_date,'HH24:MI') AS msr_time,nadi AS value 
        FROM ops_kontrol_istimewa WHERE regpid=$regpid  
        AND DATE(create_date) BETWEEN '$start' AND '$end' ORDER BY create_date";
      //echo $sql;

      if($bp_obj=$base->db->Execute($sql)){
        $bprows=$bp_obj->RecordCount();
        $ok=true;
      }
     /* $sql="SELECT DATE(create_time) AS msr_date,
        to_char(create_time,'HH24:MI') AS msr_time,temperatur AS value 
        FROM general WHERE regpid=$regpid AND temperatur IS NOT NULL
        AND DATE(create_time) BETWEEN '$start' AND '$end' ORDER BY create_time";*/
	
	$sql="SELECT DATE(create_date) AS msr_date,
        to_char(create_date,'HH24:MI') AS msr_time,suhu AS value 
        FROM ops_kontrol_istimewa WHERE regpid=$regpid  
        AND DATE(create_date) BETWEEN '$start' AND '$end' ORDER BY create_date";
      if($temp_obj=$base->db->Execute($sql)){
        $trows=$temp_obj->RecordCount();
        $ok=true;
      }
      //*/

    # Initialize general  dimensions
    $tabhi=135; # Height of graph chart in pixels
    $tablen=700; # Total width of graph chart in pixels
    $tabcols=$tablen/28; # Total number of vertical lines
    $tabrows=$tabhi/20; # Total number of horizontal lines

    header ('Content-type: image/PNG');

    $im=@ImageCreateFromPNG(KCFG_BASEDIR.'classes/imgcreator/datacurve.png'); // Loads the ready made image (makes this routine faster)

    /**
    * The next set of codes create the graph chart on-the-fly
    * if the ready made image is not loaded successfully
    */
    if(!$im){
      $im = @ImageCreate ($tablen, $tabhi);
      // $background_color = ImageColorAllocate ($im, 205,225,236);
      $background_color = ImageColorAllocate ($im, 255,255,255);
      $text_color = ImageColorAllocate ($im, 0, 170, 255);
      # The vertical and horizontal lines are drawn

      for($i=$tabcols;$i<$tablen;$i+=$tabcols) ImageLine($im,$i,0,$i,$tabhi-1,$text_color);
      for($i=$tabrows;$i<$tabhi;$i+=$tabrows) ImageLine($im,0,$i,$tablen-1,$i,$text_color);
      ImageLine($im,0,$tabhi-1,$tablen-1,$tabhi-1,$text_color);
    }

    $text_red = ImageColorAllocate ($im, 255, 0, 0);
    $text_blue = ImageColorAllocate ($im, 0, 0, 255);

    #**************** start drawing the graph values ***********************
    /**
    * These variables are used in the following lines of code
    *
    * $ox1 = a line's start x coord for blood pressure
    * $oy1= a line's start y coord for blood pressure
    * $tx1 = a line's start x coord for temperature
    * $ty1 = a line's start y coord for temperature
    * $ox2 = a line's end x coord for blood pressure
    * $oy2= a line's end y coord for blood pressure
    * $tx2 = a line's end x coord for temperature
    * $ty2 = a line's end y coord for temperature
    *
    * $n = Column number of the chart = corresponding to a day
    * $xof= The current start x coord
    */
    if($ok){

    $ox1=0;$oy1=0;
    $tx1=0; $ty1=0;

    for($n=0,$xof=0;$n<7;$n++,$xof+=$xoffs)
    {
      $date=$dateshifter->shift_dates($start,-($n),'d');
      #**************** begin of curve tracing  Blood Pressure***************
      if($bprows){
          for($i=0;$i<$bprows;$i++)
          {
              $bp=$bp_obj->FetchRow();
          if($bp['msr_date']!=$date) continue;
              if(empty($bp['msr_time'])||empty($bp['value'])) continue;
              $ox2=(($bp['msr_time'])*$xunit)+$xof;
            $oy2=(($bp['value'])-70)*$yunit_bp;$oy2=134-$oy2;
              ImageArc($im,$ox2,$oy2,4,4,0,360,$text_red);
              if($ox1 || $oy1) ImageLine($im,$ox1,$oy1,$ox2,$oy2,$text_red);
              $ox1=$ox2;
            $oy1=$oy2;
          }
        $bp_obj->MoveFirst();
      }
      #**************** begin of curve tracing  Temperature***************
      if($trows){
        for($i=0;$i<$trows;$i++){
              $bc=$temp_obj->FetchRow();
          if($bc['msr_date']!=$date) continue;
              if(empty($bc['msr_time'])||empty($bc['value'])) continue;
              $tx2=(($bc['msr_time'])*$xunit)+$xof;
            $ty2=(($bc['value'])-35)*$yunit_temp;$ty2=134-$ty2;
              ImageFilledRectangle($im,$tx2-2,$ty2-2,$tx2+1,$ty2+1,$text_blue);
              if($tx1 || $ty1) ImageLine($im,$tx1,$ty1,$tx2,$ty2,$text_blue);
              $tx1=$tx2;$ty1=$ty2;
          }
        $temp_obj->MoveFirst();
      }
    } // end of for $n
    }
    ImagePNG($im);
    ImageDestroy ($im);
    
  }/*}}}*/

 function sub_datacurve_old ($base)/*{{{*/
  {
    loadclass('datetimemanager');
    $dateshifter=new dateTimeManager();
    /*
    CARE2X Integrated Information System for Hospitals and Health Care Organizations and Services
    Copyright (C) 2002,2003,2004,2005  Elpidio Latorilla & Intellin.org
    GNU GPL. For details read file "copy_notice.txt".
    */

    /**
    * This routine creates graphical chart for blood pressure and temperature
    */

    /**
    * Initialize some values
    */
    $xoffs=100; // The width of a day's column in pixels
    $xunit=$xoffs/24; // Unit of 1 hour in pixels = Width of day's column divided by 24 hours
    $yunit_temp=135/5; // Unit of y coord per temperature value in pixels
    $yunit_bp=135/200; // Unit of y coord per blood pressure value in pixels
    /**
    * Validate date value
    */
    $mo = $this->get_var('mo');
    $dy = $this->get_var('dy');
    $yr = $this->get_var('yr');
    $regpid = $this->get_var('regpid',0);
    ///*
    if(!isset($mo)||empty($mo)) $mo=date('m');
    if(!isset($dy)||empty($dy)) $dy=date('d');
    if(!isset($yr)||empty($yr)) $yr=date('Y');
    if(!extension_loaded('gd')) dl('php_gd.dll');

      $start=date('Y-m-d',mktime(0,0,0,$mo,$dy,$yr));
      $end=$dateshifter->shift_dates($start,-6,'d');
      $ok=false;
      $sql="SELECT DATE(create_time) AS msr_date,
        to_char(create_time,'HH24:MI') AS msr_time,bp AS value 
        FROM general WHERE regpid=$regpid AND bp IS NOT NULL
        AND DATE(create_time) BETWEEN '$start' AND '$end' ORDER BY create_time";
      //echo $sql;

      if($bp_obj=$base->db->Execute($sql)){
        $bprows=$bp_obj->RecordCount();
        $ok=true;
      }
      $sql="SELECT DATE(create_time) AS msr_date,
        to_char(create_time,'HH24:MI') AS msr_time,temperatur AS value 
        FROM general WHERE regpid=$regpid AND temperatur IS NOT NULL
        AND DATE(create_time) BETWEEN '$start' AND '$end' ORDER BY create_time";
      if($temp_obj=$base->db->Execute($sql)){
        $trows=$temp_obj->RecordCount();
        $ok=true;
      }
      //*/

    # Initialize general  dimensions
    $tabhi=135; # Height of graph chart in pixels
    $tablen=700; # Total width of graph chart in pixels
    $tabcols=$tablen/28; # Total number of vertical lines
    $tabrows=$tabhi/20; # Total number of horizontal lines

    header ('Content-type: image/PNG');

    $im=@ImageCreateFromPNG(KCFG_BASEDIR.'classes/imgcreator/datacurve.png'); // Loads the ready made image (makes this routine faster)

    /**
    * The next set of codes create the graph chart on-the-fly
    * if the ready made image is not loaded successfully
    */
    if(!$im){
      $im = @ImageCreate ($tablen, $tabhi);
      // $background_color = ImageColorAllocate ($im, 205,225,236);
      $background_color = ImageColorAllocate ($im, 255,255,255);
      $text_color = ImageColorAllocate ($im, 0, 170, 255);
      # The vertical and horizontal lines are drawn

      for($i=$tabcols;$i<$tablen;$i+=$tabcols) ImageLine($im,$i,0,$i,$tabhi-1,$text_color);
      for($i=$tabrows;$i<$tabhi;$i+=$tabrows) ImageLine($im,0,$i,$tablen-1,$i,$text_color);
      ImageLine($im,0,$tabhi-1,$tablen-1,$tabhi-1,$text_color);
    }

    $text_red = ImageColorAllocate ($im, 255, 0, 0);
    $text_blue = ImageColorAllocate ($im, 0, 0, 255);

    #**************** start drawing the graph values ***********************
    /**
    * These variables are used in the following lines of code
    *
    * $ox1 = a line's start x coord for blood pressure
    * $oy1= a line's start y coord for blood pressure
    * $tx1 = a line's start x coord for temperature
    * $ty1 = a line's start y coord for temperature
    * $ox2 = a line's end x coord for blood pressure
    * $oy2= a line's end y coord for blood pressure
    * $tx2 = a line's end x coord for temperature
    * $ty2 = a line's end y coord for temperature
    *
    * $n = Column number of the chart = corresponding to a day
    * $xof= The current start x coord
    */
    if($ok){

    $ox1=0;$oy1=0;
    $tx1=0; $ty1=0;

    for($n=0,$xof=0;$n<7;$n++,$xof+=$xoffs)
    {
      $date=$dateshifter->shift_dates($start,-($n),'d');
      #**************** begin of curve tracing  Blood Pressure***************
      if($bprows){
          for($i=0;$i<$bprows;$i++)
          {
              $bp=$bp_obj->FetchRow();
          if($bp['msr_date']!=$date) continue;
              if(empty($bp['msr_time'])||empty($bp['value'])) continue;
              $ox2=(($bp['msr_time'])*$xunit)+$xof;
            $oy2=(($bp['value'])-70)*$yunit_bp;$oy2=134-$oy2;
              ImageArc($im,$ox2,$oy2,4,4,0,360,$text_red);
              if($ox1 || $oy1) ImageLine($im,$ox1,$oy1,$ox2,$oy2,$text_red);
              $ox1=$ox2;
            $oy1=$oy2;
          }
        $bp_obj->MoveFirst();
      }
      #**************** begin of curve tracing  Temperature***************
      if($trows){
        for($i=0;$i<$trows;$i++){
              $bc=$temp_obj->FetchRow();
          if($bc['msr_date']!=$date) continue;
              if(empty($bc['msr_time'])||empty($bc['value'])) continue;
              $tx2=(($bc['msr_time'])*$xunit)+$xof;
            $ty2=(($bc['value'])-35)*$yunit_temp;$ty2=134-$ty2;
              ImageFilledRectangle($im,$tx2-2,$ty2-2,$tx2+1,$ty2+1,$text_blue);
              if($tx1 || $ty1) ImageLine($im,$tx1,$ty1,$tx2,$ty2,$text_blue);
              $tx1=$tx2;$ty1=$ty2;
          }
        $temp_obj->MoveFirst();
      }
    } // end of for $n
    }
    ImagePNG($im);
    ImageDestroy ($im);
    
  }/*}}}*/
  /**
  * This function aligns the date to the start of the grahical chart
  */
  function aligndate(&$ad,&$am,&$ay)/*{{{*/
  {
    if(!checkdate($am,$ad,$ay)) # checks if the day is valid for example Feb.29 or Sept. 31, last day of month, or last day of year, etc.
    {
      if($am==12)
      {
        $am=1;
        $ad=1;
        $ay++;
      }
      else
      {
        $am=$am+1;
          $ad=1;
      }
    }
  }/*}}}*/

  function sub_daily_check ($base,$from_local=false)/*{{{*/
  {
    loadclass('dateparse');
    $tpl = $base->_get_tpl('grafik_vital_input.html');

    $sql = "SELECT nama,pid FROM list_perawat ORDER BY lower(nama)";
    $rs = $base->dbquery($sql);
    $nurse = $rs->getMenu2('nurse_id',$_SESSION['userdata']->pid,false,0,false,'class="textbox"');

    $mo = $this->get_var('mo');
    $dy = $this->get_var('dy');
    $yr = $this->get_var('yr');

    $regpid = $this->get_var('regpid',0);
    $rnd = rand(0,10000);
    $tpl->Assign(array(
      'Data_Dasar_Medis' => $base->getLang('Fever Chart Input'),
      'Tanggal' => $base->getLang('Tanggal'),
      'Catatan' => $base->getLang('Data'),
      'DATENOW' => '',
      'TIMENOW' => date('G:i'),
      'nurse' => $nurse,
      'Simpan' => $base->getLang('Simpan'),
      'REGPID' => $regpid,
      'REFRESH' => $from_local==true ? '<script language="javascript">window.opener.location.replace(\'?mod=grafik_vital&cmd=show_vital&regpid='.$regpid.'&rnd='.$rnd.'\');</script>':'',
      'MO' => $mo,
      'DY' => $dy,
      'YR' => $yr,
    ));

    $tpl->defineDynamicBlock(array('row'));

    $sql = "SELECT a.*,b.nama FROM general a 
      LEFT JOIN list_perawat b ON (a.create_id=b.pid)
      WHERE regpid=$regpid AND DATE(create_time)='$yr-$mo-$dy' 
      ORDER BY create_time";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }
    $dp = new dateparse;
    while (!$rs->EOF)
    {
      $tgla =  explode(' ',$rs->fields['create_time']);
      $tpl->assignDynamic('row',array(
        'DATE'  => $dp->dbtstamp2string($rs->fields['create_time']),
        'TIME'  => $tgla[1],
        'BP'  => $rs->fields['bp'],
        'TEMP'  => $rs->fields['temperatur'],
        'vnurse'  => $rs->fields['nama'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }


    $this->tpl = $tpl;
  }/*}}}*/

  function sub_add_daily_check ($base)/*{{{*/
  {
    $regpid = $this->get_var('regpid',0);
    $nurse_id = $this->get_var('nurse_id',$_SESSION['userdata']->pid);

    $jam = $this->get_var('jam');
    if ($jam=='') die('Please Input Time parameter');
    $cek = explode(':',$jam);
    if (count($cek)<2)
    {
      $jam = "$jam:0";
    }
    $mo = $this->get_var('mo');
    $dy = $this->get_var('dy');
    $yr = $this->get_var('yr');
    $tgl = "$yr-$mo-$dy $jam";

    $bp = "'".$this->get_var('bp')."'";
    if ($bp=="''") $bp = 'NULL';
    $temp = "'".$this->get_var('temp')."'";
    if ($temp=="''") $temp = 'NULL';

    $sql = "INSERT INTO general (bp,temperatur,regpid,create_id,create_time) VALUES ($bp,$temp,$regpid,$nurse_id,'$tgl')";
    $base->dbquery($sql);

    $this->sub_daily_check($base,true);
  }/*}}}*/
  
  //fungsi delete kontrl istimewa
  function _delete_daftar_kontrol_istimewa($base)/*{{{*/
  {
		$regpid = $this->get_var('regpid');
		$pid    = $this->get_var('pid');
		$kiid   = $this->get_var('kiid');
		$sqlu[] = "DELETE FROM ops_kontrol_istimewa WHERE kiid=".$kiid;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqlu as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				$alert = "alert('Hapus Gagal kode : ".$kiid."');";
				break;
			}
		}
		if($base->db->debug){ $base->db->rollBackTrans(); die('END OF DEBUG'); }
		if($ok){ $alert = "alert('Hapus berhasil');"; $base->db->commitTrans(); }
		$url = "?mod=grafik_vital&cmd=daftar_kontrol_istimewa&regpid=".$regpid."&pid=".$pid."&".MYSID;
		die('<script language="javascript">'.$alert.'window.location.replace(\''.$url.'\');</script>');
  }/*}}}*/
  
  function _edit_daftar_kontrol_istimewa($base)
  {
		$kiid  = $this->get_var('kiid');
		$regpid = $this->get_var('regpid');
		$pid    = $this->get_var('pid');
		//$rec["regpid"]			= $this ->get_var('regpid');
		$rec["tanggal"]			= $this ->get_var('tanggal');
		$rec["waktu"]			= $this ->get_var('time');
		$rec["suhu"]			= $this ->get_var('suhu');
		$rec["nadi"]			= $this ->get_var('nadi');
		$rec["tekanan_darah"]	= $this ->get_var('tekanan');
		$rec["pernapasan"]		= $this ->get_var('pernapasan');
		$rec["per_os"]			= $this ->get_var('per_os');
		$rec["intra_vena"]		= $this ->get_var('intra_vena');
		$rec["diurosis"]		= $this ->get_var('diurosis');
		$rec["muntah"]			= $this ->get_var('muntah');
		$rec["note"]			= $this ->get_var('note');
		$rec["modify_time"]		= date("d-m-Y  H:i:s");
		$rec["modify_id"]		= $_SESSION['userdata']->pid;
	
		$sql = "select * from ops_kontrol_istimewa WHERE kiid=".$kiid;
		$rs = $base->dbQuery($sql);
		$sqlu = $base->db->getUpdateSql($rs, $rec);		
		$ok = $base->dbQuery($sqlu);
		
		if($ok){ $alert = "alert('Edit berhasil');"; }
		$url = "?mod=grafik_vital&cmd=daftar_kontrol_istimewa&regpid=".$regpid."&pid=".$pid."&".MYSID;
		die('<script language="javascript">'.$alert.'window.location.replace(\''.$url.'\');</script>');
	}/*}}}*/	

  function _init_ioe_daftar_kontrol_istimewa($base, &$tpl, $status)/*{{{*/
  {
      $kiid   = $this->get_var('kiid','');
    if($status=='edit'){
      $sqlinit = "SELECT a.*,to_char(a.tanggal,'dd-mm-YYYY') as tanggalnya, to_char(a.waktu,'HH:ii') as waktunya, get_name(a.pid) as name  FROM ops_kontrol_istimewa a WHERE kiid=$kiid  ";
      $rsinit = $base->dbquery($sqlinit);
      $dp = new dateparse;
      $tgl = $rsinit->fields['tanggalnya'];
      $wkt = $rsinit->fields['waktunya'];
      $vtanggal = $tgl;
      $vtime = $wkt;
      $vsuhu = $rsinit->fields['suhu'];
      $vnadi = $rsinit->fields['nadi'];
      $vtekanandarah = $rsinit->fields['tekanan_darah'];
      $vpernapasan = $rsinit->fields['pernapasan'];
      // $vper_os = $rsinit->fields['per_os'];
      // $vintra_vena = $rsinit->fields['intra_vena'];
      // $vdiurosis = $rsinit->fields['diurosis'];
      // $vmuntah = $rsinit->fields['muntah'];

      $vtensi = $rsinit->fields['tensi'];
      $vrespirasi = $rsinit->fields['respirasi'];
      $vsaturasi= $rsinit->fields['saturasi_oksigen'];
      $vgds= $rsinit->fields['gds'];
      $vinput = $base->getLang('Edit');
    }else{
      $vtanggal = '';
      $vtime = '';
      $vsuhu = '';
      $vnadi = '';
      $vtekanandarah = '';
      $vpernapasan = '';
      // $vper_os = '';
      // $vintra_vena = '';
      // $vdiurosis = '';
      // $vmuntah = '';
      $vtensi = '';
      $vrespirasi = '';
      $vsaturasi= '';
      $vgds= '';
      $vnote = '';
      $vinput = $base->getLang('Input');
    }
    $tpl->Assign(array(
    'Input'     => $vinput,
    'vtanggal'    => $vtanggal,
    'vtime'     => $vtime,
    'vsuhu'     => $vsuhu,
    'vnadi'     => $vnadi,
    'vtekanandarah' => $vtekanandarah,
    'vpernapasan' => $vpernapasan,
    // 'vper_os'    => $vper_os,
    // 'vintra_vena'  => $vintra_vena,
    // 'vdiurosis'    => $vdiurosis,
    // 'vmuntah'    => $vmuntah,
    'vtensi'     => $vtensi,
    'vsaturasi'     => $vsaturasi,
    'vgds'     => $vgds,
    'vnote'     => $vnote,
    'VSTATUS'   => $status,
    'VKIID'     => $kiid,
    ));
  }/*}}}*/
  
  
	
  function _init_ioe_daftar_kontrol_istimewa_28Apr2016($base, &$tpl, $status)/*{{{*/
  {
  		$kiid   = $this->get_var('kiid','');
		if($status=='edit'){
			$sqlinit = "SELECT a.*,to_char(a.tanggal,'dd-mm-YYYY') as tanggalnya, to_char(a.waktu,'HH:ii') as waktunya, get_name(a.pid) as name  FROM ops_kontrol_istimewa a WHERE kiid=$kiid  ";
			$rsinit = $base->dbquery($sqlinit);
			$dp = new dateparse;
			$tgl = $rsinit->fields['tanggalnya'];
			$wkt = $rsinit->fields['waktunya'];
			$vtanggal = $tgl;
			$vtime = $wkt;
			$vsuhu = $rsinit->fields['suhu'];
			$vnadi = $rsinit->fields['nadi'];
			$vtekanandarah = $rsinit->fields['tekanan_darah'];
			$vpernapasan = $rsinit->fields['pernapasan'];
			$vper_os = $rsinit->fields['per_os'];
			$vintra_vena = $rsinit->fields['intra_vena'];
			$vdiurosis = $rsinit->fields['diurosis'];
			$vmuntah = $rsinit->fields['muntah'];
			$vnote = $rsinit->fields['note'];
			$vinput = $base->getLang('Edit');
		}else{
			$vtanggal = '';
			$vtime = '';
			$vsuhu = '';
			$vnadi = '';
			$vtekanandarah = '';
			$vpernapasan = '';
			$vper_os = '';
			$vintra_vena = '';
			$vdiurosis = '';
			$vmuntah = '';
			$vnote = '';
			$vinput = $base->getLang('Input');
		}
		$tpl->Assign(array(
		'Input'			=> $vinput,
		'vtanggal'		=> $vtanggal,
		'vtime'			=> $vtime,
		'vsuhu'			=> $vsuhu,
		'vnadi'			=> $vnadi,
		'vtekanandarah'	=> $vtekanandarah,
		'vpernapasan'	=> $vpernapasan,
		'vper_os'		=> $vper_os,
		'vintra_vena'	=> $vintra_vena,
		'vdiurosis'		=> $vdiurosis,
		'vmuntah'		=> $vmuntah,
		'vnote'			=> $vnote,
		'VSTATUS'		=> $status,
		'VKIID'			=> $kiid,
		));
  }/*}}}*/
  
  function sub_daftar_kontrol_istimewa ($base)/*{{{*/
  {
      //codingan proses hapus dan edit
    $status = $this->get_var('status','');
    $page = $this->get_var('page');
    if($status=='delete'){
      $this->_delete_daftar_kontrol_istimewa($base);
    }
    
      loadclass('dateparse');
        //last modifikasi icep 290413
        $is_print = $this->get_var('is_print');
        if($is_print!='t'){
            $tpl = $base->_get_tpl('nursing_control_input.html');
            if ($page=='ranap') 
              $tpl = $base->_get_tpl('ranap_nursing_control_input.html');
            
        }
        else{
            $tpl = $base->_get_tpl('nursing_control_input_prn.html');
        }
    $regpid = $this->get_var('regpid');
    $pid = $this->get_var('pid');
    $this->_init_ioe_daftar_kontrol_istimewa($base, $tpl, $status);
    $dp = new dateparse;
      $tpl->defineDynamicBlock(array('row'));

      $sql = "SELECT a.*,get_name(a.pid) as name  FROM ops_kontrol_istimewa a 
          WHERE regpid=$regpid  ";
        $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','<td colspan="15" align="center">'.$base->getLang('Data tidak ditemukan').'</td>');
    }else{
      $dp = new dateparse;
      while (!$rs->EOF)
      {
        if ($page=='ranap') 
          $url =  "?mod=ranap_grafik_vital&cmd=daftar_kontrol_istimewa&page=ranap&regpid=".$regpid."&pid=".$pid."&kiid=".$rs->fields['kiid']."&".MYSID;
        else
          $url =  "?mod=grafik_vital&cmd=daftar_kontrol_istimewa&regpid=".$regpid."&pid=".$pid."&kiid=".$rs->fields['kiid']."&".MYSID;  

        $del = "<img border='0' src='images/cancel_admission.gif' onclick=\"if(confirm('".$base->getLang('Yakin akan menghapus data ?')."')){ window.location.replace('".$url."&status=delete'); }\" style='cursor:pointer;'>";
        $edit = "<img border='0' src='images/icon/note.gif' onclick=\"window.location.replace('".$url."&status=edit');\" style='cursor:pointer;'>";
        $tgl =  explode(' ',$rs->fields['tanggal']);
        $wkt =  explode(':',$rs->fields['waktu']);
        $tpl->assignDynamic('row',array(
        'VDATE'     => $tgl[0],
        'VTIME'     => $wkt[0].":".$wkt[1],
        'VSUHU'     => $rs->fields['suhu'],
        'VNADI'     => $rs->fields['nadi'],
        'VTEKDARAH'   => $rs->fields['tekanan_darah'],
        'VPERNAPASAN'   => $rs->fields['pernapasan'],
        'VPEMPEROS'   => $rs->fields['per_os'],
        'VINTRAVENA'    => $rs->fields['intra_vena'],
        'VDIUROSIS'   => $rs->fields['diurosis'],
        'VMUNTAH'     => $rs->fields['muntah'],
        'VTENSI'      => $rs->fields['tensi'],
        'VSATURASI'     => $rs->fields['saturasi_oksigen'],
        'VGDS'      => $rs->fields['gds'],
        'VNOTE'     => $rs->fields['note'] ." , Nurse : " . $rs->fields['name'],
        'VDEL'      => $del,
        'VEDIT'     => $edit,
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }
     $tpl->Assign(array(
    'Daftar_Kontrol__Rekap'   => $base->getLang('Daftar Kontrol Istimewa'),
    'Tanggal'           => $base->getLang('Tanggal'),
    'Jam'             => $base->getLang('Jam'),
    'Simpan'          => $base->getLang('Simpan'),
    'VREGPID'           => $regpid,
    'Suhu'            => $base->getLang('Suhu'),
    'Nadi'            => $base->getLang('Nadi'),
    'Tekanan_Darah'       => $base->getLang('Tekanan Darah'),
    'Pernapasan'        => $base->getLang('Pernapasan'),
    'Pemberian_Per_OS'      => $base->getLang('Pemberian Per OS'),
    'Cairan_Intra_Vena'     => $base->getLang('Cairan Intra Vena'),
    'Diurosis'          => $base->getLang('Diurisis'),
    'Muntah'          => $base->getLang('Muntah'),
    'Keterangan'        => $base->getLang('Catatan'),
    'Form_Input_Kontrol__Istimewa' => $base->getLang('Daftar Kontrol Istimewa'),
    'Fungsi'          => $base->getLang('Fungsi'),
    'Diurisis'          => $base->getLang('Diurisis'),
        //icep
        'TITLE'     => $base->getLAng('Kontrol Istimewa'),
        'V_NOW'         => $dp->dbtstamp2stringlong(date("Y-m-d H:i:s")),
        'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
                                           'WHERE confname = \'city\''),
        'NOREG'         => $this->get_admit_id($regpid),        
    'NORM'          => $this->get_medical_record_id($pid),
        'PASIEN'        => $base->dbGetOne('SELECT name_real FROM person WHERE pid='.$pid),
        'VPID'          => $pid,
    //sandi
    'Tensi'             => 'Tensi',
    'Saturasi Oksigen'             => 'Saturasi Oksigen',
    'GDS'             => 'GDS',
    ));
      $this->tpl = $tpl;
  }/*}}}*/
  


  // ---------- tambahan Antio untuk daftar kontrol istimewa--------
  function sub_daftar_kontrol_istimewa_28Apr2016($base)/*{{{*/
  {
  	 	//codingan proses hapus dan edit
		$status = $this->get_var('status','');
    $page = $this->get_var('page');
		if($status=='delete'){
			$this->_delete_daftar_kontrol_istimewa($base);
		}
		
    	loadclass('dateparse');
        //last modifikasi icep 290413
        $is_print	= $this->get_var('is_print');
        if($is_print!='t'){
            $tpl = $base->_get_tpl('nursing_control_input.html');
            if ($page=='ranap') 
              $tpl = $base->_get_tpl('ranap_nursing_control_input.html');
        }
        else
            $tpl = $base->_get_tpl('nursing_control_input_prn.html');
    	
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$this->_init_ioe_daftar_kontrol_istimewa($base, $tpl, $status);
		$dp = new dateparse;
     	$tpl->defineDynamicBlock(array('row'));

   		$sql = "SELECT a.*,get_name(a.pid) as name  FROM ops_kontrol_istimewa a 
      		WHERE regpid=$regpid  ";
      	$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
		  $tpl->Assign('row','<td colspan="15" align="center">'.$base->getLang('Data tidak ditemukan').'</td>');
		}else{
			$dp = new dateparse;
			while (!$rs->EOF)
			{
				$url =  "?mod=grafik_vital&cmd=daftar_kontrol_istimewa&regpid=".$regpid."&pid=".$pid."&kiid=".$rs->fields['kiid']."&".MYSID;
				$del = "<img border='0' src='images/cancel_admission.gif' onclick=\"if(confirm('".$base->getLang('Yakin akan menghapus data ?')."')){ window.location.replace('".$url."&status=delete'); }\" style='cursor:pointer;'>";
				$edit = "<img border='0' src='images/icon/note.gif' onclick=\"window.location.replace('".$url."&status=edit');\" style='cursor:pointer;'>";
				$tgl =  explode(' ',$rs->fields['tanggal']);
				$wkt =  explode(':',$rs->fields['waktu']);
				$tpl->assignDynamic('row',array(
				'VDATE'  		=> $tgl[0],
				'VTIME'  		=> $wkt[0].":".$wkt[1],
				'VSUHU'  		=> $rs->fields['suhu'],
				'VNADI'  		=> $rs->fields['nadi'],
				'VTEKDARAH'  	=> $rs->fields['tekanan_darah'],
				'VPERNAPASAN'  	=> $rs->fields['pernapasan'],
				'VPEMPEROS'  	=> $rs->fields['per_os'],
				'VINTRAVENA'  	=> $rs->fields['intra_vena'],
				'VDIUROSIS'  	=> $rs->fields['diurosis'],
				'VMUNTAH'  		=> $rs->fields['muntah'],
				'VNOTE'  		=> $rs->fields['note'] ." , Nurse : " . $rs->fields['name'],
				'VDEL'			=> $del,
				'VEDIT'			=> $edit,
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		 $tpl->Assign(array(
		'Daftar_Kontrol__Rekap' 	=> $base->getLang('Daftar Kontrol Istimewa'),
		'Tanggal' 					=> $base->getLang('Tanggal'),
		'Jam' 						=> $base->getLang('Jam'),
		'Simpan' 					=> $base->getLang('Simpan'),
		'VREGPID' 					=> $regpid,
		'Suhu' 						=> $base->getLang('Suhu'),
		'Nadi' 						=> $base->getLang('Nadi'),
		'Tekanan_Darah' 			=> $base->getLang('Tekanan Darah'),
		'Pernapasan' 				=> $base->getLang('Pernapasan'),
		'Pemberian_Per_OS' 			=> $base->getLang('Pemberian Per OS'),
		'Cairan_Intra_Vena' 		=> $base->getLang('Cairan Intra Vena'),
		'Diurosis' 					=> $base->getLang('Diurisis'),
		'Muntah' 					=> $base->getLang('Muntah'),
		'Keterangan' 				=> $base->getLang('Catatan'),
		'Form_Input_Kontrol__Istimewa' => $base->getLang('Daftar Kontrol Istimewa'),
		'Fungsi'					=> $base->getLang('Fungsi'),
		'Diurisis'					=> $base->getLang('Diurisis'),
        //icep
        'TITLE'     => $base->getLAng('Kontrol Istimewa'),
        'V_NOW'         => $dp->dbtstamp2stringlong(date("Y-m-d H:i:s")),
        'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
                                           'WHERE confname = \'city\''),
        'NOREG'         => $this->get_admit_id($regpid),				
		'NORM'          => $this->get_medical_record_id($pid),
        'PASIEN'        => $base->dbGetOne('SELECT name_real FROM person WHERE pid='.$pid),
        'VPID'          => $pid,
		));
    	$this->tpl = $tpl;
	}/*}}}*/

  function sub_act_kontrol_istimewa($base)
  {
    $status = $this->get_var('status','');
    $page = $this->get_var('page');
    if($status=='edit'){
      $this->_edit_daftar_kontrol_istimewa($base);
    }else{
      $loginid = $_SESSION['userdata']->pid;
      $rec["regpid"]      = $this ->get_var('regpid');
      $rec["tanggal"]     = $this ->get_var('tanggal');
      $rec["waktu"]     = $this ->get_var('time');
      $rec["suhu"]      = $this ->get_var('suhu');
      $rec["nadi"]      = $this ->get_var('nadi');
      $rec["tekanan_darah"] = $this ->get_var('tekanan');
      $rec["pernapasan"]    = $this ->get_var('pernapasan');
      // $rec["per_os"]     = $this ->get_var('per_os');
      // $rec["intra_vena"]   = $this ->get_var('intra_vena');
      // $rec["diurosis"]   = $this ->get_var('diurosis');
      // $rec["muntah"]     = $this ->get_var('muntah');
      $rec["tensi"]     = $this ->get_var('tensi');
      $rec["saturasi_oksigen"]    = $this ->get_var('saturasi');
      $rec["gds"]     = $this ->get_var('gds');
      $rec["note"]      = $this ->get_var('note');
      $rec["pid"]       = $loginid;
      $rec["create_date"]   = date("d-m-Y  H:i:s");
    
      $sql = "SELECT * FROM ops_kontrol_istimewa WHERE 1 = 2";
      
      //$base->db->debug = true;
      $rs = $base->db->Execute($sql);
      $newsql = $base->db->GetInsertSQL($rs, $rec);
      //break;
      //$base->db->debug = false;
      if ($rs)
      {
        $base->db->commitTrans();
      }
      else
      {
        $emsg = $base->db->errormsg();
        $base->db->rollBackTrans();
      }
      $base->kcfg['soft_error'] = true;
      $rs = $base->dbquery($newsql);
      $base->kcfg['soft_error'] = false;
    
        //if error ...
      if ($rs == FALSE){
        break;
        die("<script language>alert('".$base->db->errormsg()."');</script>");
        return;
        
      }
      else
      {
        //die();
        //break;
  
        if ($page == 'ranap'){
      die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=ranap_grafik_vital&cmd=daftar_kontrol_istimewa&regpid=". $this ->get_var('regpid')."&pid=".$this ->get_var('pid')."&page=ranap&{MYSID}');</script>");
        }else{
            die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=grafik_vital&cmd=daftar_kontrol_istimewa&regpid=". $this ->get_var('regpid')."&pid=".$this ->get_var('pid')."&{MYSID}');</script>");
  }
    }
    }
  }/*}}}*/  
    
    

  
  	function sub_act_kontrol_istimewa_28Apr2016($base)
	{
		$status = $this->get_var('status','');
    $page = $this->get_var('page');
		if($status=='edit'){
			$this->_edit_daftar_kontrol_istimewa($base);
		}else{
			$loginid = $_SESSION['userdata']->pid;
			$rec["regpid"]			= $this ->get_var('regpid');
			$rec["tanggal"]			= $this ->get_var('tanggal');
			$rec["waktu"]			= $this ->get_var('time');
			$rec["suhu"]			= $this ->get_var('suhu');
			$rec["nadi"]			= $this ->get_var('nadi');
			$rec["tekanan_darah"]	= $this ->get_var('tekanan');
			$rec["pernapasan"]		= $this ->get_var('pernapasan');
			$rec["per_os"]			= $this ->get_var('per_os');
			$rec["intra_vena"]		= $this ->get_var('intra_vena');
			$rec["diurosis"]		= $this ->get_var('diurosis');
			$rec["muntah"]			= $this ->get_var('muntah');
			$rec["note"]			= $this ->get_var('note');
			$rec["pid"]				= $loginid;
			$rec["create_date"]		= date("d-m-Y  H:i:s");
		
			$sql = "SELECT * FROM ops_kontrol_istimewa WHERE 1 = 2";
			
			//$base->db->debug = true;
			$rs = $base->db->Execute($sql);
			$newsql = $base->db->GetInsertSQL($rs, $rec);
			//break;
			//$base->db->debug = false;
			if ($rs)
			{
				$base->db->commitTrans();
			}
			else
			{
				$emsg = $base->db->errormsg();
				$base->db->rollBackTrans();
			}
			$base->kcfg['soft_error'] = true;
			$rs = $base->dbquery($newsql);
			$base->kcfg['soft_error'] = false;
		
				//if error ...
			if ($rs == FALSE){
				break;
				die("<script language>alert('".$base->db->errormsg()."');</script>");
				return;
				
			}
			else
			{
				//die();
				//break;
				// die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=grafik_vital&cmd=daftar_kontrol_istimewa&regpid=". $this ->get_var('regpid')."&pid=".$this ->get_var('pid')."&{MYSID}');</script>");
        if ($page == 'ranap'){
          die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=ranap_grafik_vital&cmd=daftar_kontrol_istimewa&regpid=". $this ->get_var('regpid')."&pid=".$this ->get_var('pid')."&page=ranap&{MYSID}');</script>");
        }else{
          die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=grafik_vital&cmd=daftar_kontrol_istimewa&regpid=". $this ->get_var('regpid')."&pid=".$this ->get_var('pid')."&{MYSID}');</script>");
        }
			}
		}
	}/*}}}*/	
		
  function sub_xmltemperature($base){

    $regpid     = $this->get_var("regpid");
    $pid        = $this->get_var("pid");

    $is_page    = $this->get_var("is_page",1);
    if($is_page == 1){
      $tpl = $base->_get_tpl('graphic_mode_temperature.html');
    } elseif ($is_page == 2) {
      $tpl = $base->_get_tpl('graphic_mode_temperature2.html');
    } elseif ($is_page == 3) {
      $tpl = $base->_get_tpl('graphic_mode_temperature3.html');
    } elseif ($is_page == 4) {
      $tpl = $base->_get_tpl('graphic_mode_temperature4.html');
    }

    $sqlPage = "SELECT 'Blood Preasure' AS tipe, 1 AS id UNION
                SELECT 'Temperature Monitoring (in degree C)' AS tipe, 2 AS id UNION
                SELECT 'Pulse' AS tipe, 3 AS id UNION
                SELECT 'Respirations' AS tipe, 4 AS id ORDER BY id";

    $rsPage  = $base->dbQuery($sqlPage);
    $cb_page = $rsPage->getMenu2('is_page', $is_page, false,0,false, 'class="textbox" id="is_page" onchange="changePage()"');
    $tpl->assign('CBPAGE', $cb_page);

    $sql        = "SELECT a.*,get_name(a.entry_by) as name,TO_CHAR(a.entry_time,'dd/Mon/YY') as tanggalx,to_char (a.entry_time,'HH24:MI') as waktu  
                    FROM patient_vital_signs a
                    WHERE regpid='".$regpid."' --ORDER BY a.entry_time ASC, a.waktu ASC";
    $rs         = $base->dbQuery($sql);

    $nadi       = "\n";
    $tekanandarah        = "\n";
    $pernafasan          = "\n";
    $pemberian           = "\n";
    $vena                = "\n";
    $diurisis                = "\n";
    $timing                  = "";
    $nn                      = "\n";
    $sistolyc                = "[";
    $diastolyc                = "[";
    $temp                     = "[";
    $pulse                    = "[";
    $resp                     = "[";
    $time                     = "";

    while (!$rs->EOF)
    {

      $suhu                   .= '<set label="'.$rs->fields['waktu'].'('.$rs->fields['tanggalx'].')" value="'.$rs->fields['suhu'].'" />\n\ ';//"<set   value='".$rs->fields['suhu']."' />\n";
      $nadi                   .= '<set label="'.$rs->fields['waktu'].'('.$rs->fields['tanggalx'].')" value="'.$rs->fields['nadi'].'" />\n\ ';//"<set   value='".$rs->fields['suhu']."' />\n";
      $tekanandarah           .= '<set label="'.$rs->fields['waktu'].'('.$rs->fields['tanggalx'].')" value="'.$rs->fields['diastolyc'].'" />\n\ ';//"<set   value='".$rs->fields['suhu']."' />\n";
      $pernafasan             .= '<set label="'.$rs->fields['waktu'].'('.$rs->fields['tanggalx'].')" value="'.$rs->fields['pernapasan'].'" />\n\ ';//"<set   value='".$rs->fields['suhu']."' />\n";

      $sistolyc                 .= "".( $rs->fields['bp'] != '' && $rs->fields['bp'] != '-' && $rs->fields['bp'] != '0') ? str_replace(',', '.', $rs->fields['bp'])."," : "0,";
      $diastolyc                .= "".( $rs->fields['bp_diastolik'] != '' && $rs->fields['bp_diastolik'] != '-' && $rs->fields['bp_diastolik'] != '0') ? str_replace(',', '.', $rs->fields['bp_diastolik'])."," : "0,";
      $temp                     .= "".( $rs->fields['temperature'] != '' && $rs->fields['temperature'] != '-' && $rs->fields['temperature'] != '0') ? str_replace(',', '.', $rs->fields['temperature'])."," : "0,";
      $pulse                     .= "".( $rs->fields['pr'] != '' && $rs->fields['pr'] != '-' && $rs->fields['pr'] != '0') ? str_replace(',', '.', $rs->fields['pr'])."," : "0,";
      $resp                     .= "".( $rs->fields['rr'] != '' && $rs->fields['rr'] != '-' && $rs->fields['rr'] != '0') ? str_replace(',', '.', $rs->fields['rr'])."," : "0,";
      $time                     .= "'".$rs->fields['tanggalx'].", ".$rs->fields['waktu']."',";

      $rs->moveNext();
    }

    $tpl->assign(array(
      'SUHU'                => $suhu,
      'NADI'                => $nadi,
      'TEKANANDARAH'        => $tekanandarah,
      'PERNAFASAN'          => $pernafasan,
      'SYST'                => $sistolyc."]",
      'DIAS'                => $diastolyc."]",
      'TEMP'                => $temp."]",
      'PULSE'               => $pulse."]",
      'RESP'                => $resp."]",
      'TIME'                => $time,
      'VPID'                => $pid,
      'VREGPID'             => $regpid,
      'VREGPID'             => $regpid,
      'SID'                 => MYSID,
    ));

    $this->tpl = $tpl;
  }
		
}

// vim: sw=2 ts=2 foldmethod=marker cindent 
?>
