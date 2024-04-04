<?php
/* vim: set expandtab tabstop=2 shiftwidth=2 softtabstop=2 foldmethod=marker */
// +----------------------------------------------------------------------+
// | PHP version 4                                                        |
// +----------------------------------------------------------------------+
// | Copyright (c) 2004 Terakorp Indonesia                                |
// | All rights reserved.                                                 |
// +----------------------------------------------------------------------+
// | Authors: Luki R luki@terakorp.com                                    |
// +----------------------------------------------------------------------+
//

/**
 * Load DateParse class.
 */
Base::loadClass('dateparse');

/**
 * Load TeraNavbar class.
 */
Base::loadClass('navbar.teranavbar');



class calendar extends Modules
{
  var $tpl = null;
  var $modname = "calendar";
  var $errormsg = "";
  var $waktu;
  var $view;
  var $cat_event;
  var $namabulan,$month,$day,$year;
  var $namahari;
  var $currentday, $currentmonth, $currentyear;
  var $arr_jam;
                                               

	
  function calendar(&$base, $submenu = '')/*{{{*/
  {
        if (!defined('BASE_LOADED')) {
            die('Error in calendar Module: base class not loaded');
        }

        // Run parent constructor.
        parent::Modules();

        $this->init_calendar($base);

        if ($this->get_var('isDebug', 0) == 1) {
            $this->_setDebug($base);
        }
	
        $function = 'sub_' . $submenu;
        if (method_exists($this, $function)) {
            $this->$function($base);
        } else {
            htmldie('Error in calendar Module: undefined method ' . $func . '()');
        }
  }/*}}}*/

    // {{{ sub_controller()

    /**
     * Controller, sub command via HTTP GET/POST variables, for decrease xml
     * tags, on the layout file.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */

    function sub_controller(&$base) /*{{{*/
    {
        $submenu = $this->get_var('cmd');
        $function = 'sub_' . $submenu;
        if (method_exists($this, $function) &&
            (!eregi('controller', $submenu)))
        {
            $this->$function($base);
        } else {
            $this->sub_view($base);
        }
    } /*}}}*/
    // }}}

    function sub_view(&$base)/*{{{*/
    {
      	$tpl = $base->_get_tpl('one_var.html');
	$theme = $_SESSION['theme']=='default' ? '' : 'templates/grey/';			
      	$tpl->assign('ONE','');      
      	$tpl->parseConcat();
      
      	$tpl->assign('ONE',$this->header_calendar($base));
      	$tpl->parseConcat();
 
      	if ($this->view == '' || $this->view=="hari")
      	{
        	$tpl->assign('ONE',$this->hari($base,$this->waktu));
      	}
      	elseif ($this->view == 'minggu')
      	{
        	$tpl->assign('ONE',$this->minggu($base,$this->waktu));
      	}
      	elseif ($this->view == 'bulan')
      	{
	        $tpl->assign('ONE',$this->bulan($base,$this->waktu));
      	}
      	$tpl->parseConcat();

	if ($this->view != 'bulan'){
		$tpl->assign('ONE','</td><td style="padding-left: 10px;" width="300">');
		$tpl->parseConcat();
	
		$this->sub_calbox($base);
		$tpl->assign('ONE',$this->tpl->parsedPage());      
		$tpl->parseConcat();
	}
	else{
		$this->sub_calbox($base);
		$tpl->assign('ONE',$this->tpl->parsedPage());      
		$tpl->parseConcat();
	}

      	$tpl->assign('ONE','</td></tr></table>');
      	$tpl->parseConcat();
      
      	$this->tpl = $tpl;
    }/*}}}*/


  /** display kotak berisi tanggalan kelndar */
    function sub_calbox($base)/*{{{*/
    {
      $tpl = $base->_get_tpl('one_var.html');

      if ($this->get_var('view') != 'bulan')
      {
        $tpl->Assign('ONE', $this->calendar_display($base,'mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd'),$this->waktu));
      }
      else
      {
        $tpl->Assign('ONE', $this->calendar_month($base,'mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd'),$this->waktu));
      }
      $this->tpl = $tpl;
    }/*}}}*/

    function sub_add_event($base)/*{{{*/
    {
		
      $tpl = $base->_get_tpl('calendar_add_event.html');
      $inp = $this->get_var('inp');
	  $inp_calendar_title = $this->get_var('inp[calendar_title]');
	  
      $sql = "select material_name ||' ('|| trim(divisi_name) ||') ' as nama_material,divisi_id ||'='|| material_name ||' ('|| trim(divisi_name) ||') ' as kode_material,* from qry_material where category_id=".$this->get_var('cat_event');
      $rs = $base->dbquery($sql);
      if ($rs->EOF)
      {
        $vcat = "<input name=\"inp[calendar_title]\" size=25 value=\"{$inp[calendar_title]}\">";
      }
      else
      {
	  	$sql = "select material_name ||' ('|| trim(divisi_name) ||') ' as nama_material,divisi_id ||'='|| material_name ||' ('|| trim(divisi_name) ||') ' as kode_material,* from qry_material where category_id=".$this->get_var('cat_event');
		$rcat = $base->dbQuery($sql);
		
		$vcat = $rcat->getMenu2('inp[calendar_title]',$inp_calendar_title,false,false,0,'id="inp[calendar_title]" class="formfield"');
		/*
        $vcat = $this->combo($base,"select material_name ||' ('|| trim(divisi_name) ||') ' as nama_material,divisi_id ||'='|| material_name ||' ('|| trim(divisi_name) ||') ' as kode_material,* from qry_material where category_id=".$this->get_var('cat_event'),"kode_material","nama_material","inp[calendar_title]","","$r[calendar_title]","t");
		*/
      }
		
      for($i=1;$i<=24;$i++)
      {

        $vjam .= "<option value=$i><font face=\"Arial, Helvetica, sans-serif\" size=\"2\">{$this->arr_jam[$i]}</font></option>";

      }

      for($i=0;$i<60;$i++)
        $vmenit .= "<option value=$i><font face=\"Arial, Helvetica, sans-serif\" size=\"2\">$i</font></option>";
      
      $tpl->assign(array(
        'VMODE' => $this->get_var('mode'),
        'VWAKTU' => $this->get_var('waktu'),
        'VVIEW' => $this->get_var('view'),
        'SID' => MYSID,
        'VCAT' => $vcat,
        'VCE' => $this->combo_event($base,"tbl_ct_event_obj","ct_evn_obj_id","ct_evn_obj_name","calendar_type","",$this->cat_event),
        'VCT' => $this->combo_tanggal($base,'inp[hari]',date('d'),1,31)." ".$this->combo_bulan($base,'inp[bulan]',date('m'))." ".$this->combo_tanggal($base,'inp[tahun]',date('Y'),2003,date('Y')+7),
		'calendar_date' => $this->get_var('calendar_date'),
        'VJAM' => $vjam,
        'VMENIT' => $vmenit,
        'VCALOC' => $inp['calendar_location'],
        'VCDESC' => $inp['calendar_description'],
      ));

      $this->tpl = $tpl;
    }/*}}}*/

    function sub_act_add($base)/*{{{*/
    {
      $this->tpl = $this->tambah_xx($base);
    }/*}}}*/

    function sub_detail_event($base)
    {
      $tpl = $base->_get_tpl('calendar_detail_event.html');
      $kode = $this->get_var('kode');
      $sql="select calendar_date_time,
        calendar_title, calendar_id,
        date_part('hour',calendar_date_time) as jam,
        date_part('day',calendar_date_time) as hari,
        date_part('month',calendar_date_time) as bulan,
        date_part('year',calendar_date_time) as tahun,
        date_part('minute',calendar_date_time) as menit,
        date_part('hour',calendar_duration) as jam_1,
        date_part('minute',calendar_duration) as menit_1,
        * from qry_calendar where calendar_id=$kode";
      $rs = $base->dbquery($sql);
      $sql = "SELECT first_name||' '||last_name FROM tbl_user WHERE user_id={$rs->fields['user_id']}";
      $cnama = $base->dbGetOne($sql);

      if ($rs->fields['approve'] == 'false' || $rs->fields['approve'] == '')
      {
        $pesan = "<font face='Arial, Helvetica, sans-serif'><font color=red size=2><b>Event Ini akan diseleksi oleh Administrator.</b>&nbsp;&nbsp;<a href=\"?mod=calendar&waktu={$this->waktu}&view={$this->view}&cat_event={$this->cat_event}&".MYSID."\"> Kembali ke Kalendar</a></font>&nbsp;";
        
      }
      else
      {
        $pesan = "<font face='Arial, Helvetica, sans-serif'><font color=red size=2><a href=\"?mod=calendar&waktu={$this->waktu}&view={$this->view}&cat_event={$this->cat_event}&".MYSID."\"> Kembali ke Kalendar</a></font>&nbsp;";
      }

      $dp = new dateparse();
      $tanggal = $dp->dbtstamp2stringlong($$rs->fields['jam']);
      $tanggal = date("l F Y",mktime(0,0,0,$rs->fields['bulan'],$rs->fields['hari'],$rs->fields['tahun']));
      $waktu_1= date("g A",mktime($r[jam],$r[menit],0,$r[bulan],$r[hari],$inp[tahun]));
      $waktu_2= date("g A",mktime($rs->fields['jam_1'],$rs->fields['menit_1'],0,$rs->fields['bulan'],$rs->fields['hari'],$rs->fields['tahun']));


      $tpl->Assign(array(
        'CALTITLE' => $rs->fields['calendar_title'],
        'CALENAME' => $rs->fields['ct_evn_obj_name'],
        'CALTGL' => $tanggal,
        'CALSTART' => $waktu_1,
        'CALEND' => $waktu_2,
        'CALOC' => $rs->fields['calendar_location'],
        'CALDESC' => $rs->fields['calendar_description'],
        'CALNAMA' => trim($cnama),
        'VPESAN' => $pesan,
      ));
      

      $this->tpl = $tpl;
    }

    
//=====================PRIVATE FUNCTIONS============================

  function header_calendar($base)/*{{{*/
  {
		global $_SESSION;
		$link_url = "mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&".MYSID."&";
         if ($this->cat_event=="")
         {
            $this->cat_event=1;
         }

		if($_SESSION['theme'] == 'default') $themes = 'default';
		elseif($_SESSION['theme'] == 'kitsch') $themes = 'kitsch';
		elseif($_SESSION['theme'] == 'anniversary') $themes = 'anniversary';
		elseif($_SESSION['theme'] == 'merdeka') $themes = 'merdeka';
		elseif($_SESSION['theme'] == 'lebaran') $themes = 'lebaran';
		elseif($_SESSION['theme'] == 'christmas') $themes = 'christmas';
		elseif($_SESSION['theme'] == 'newyear') $themes = 'newyear';
		elseif($_SESSION['theme'] == 'def-rc1') $themes = 'def-rc1';
         $txtout="<br>
	<table width=\"100%\" border=\"0\" cellpadding=\"5\" cellspacing=\"0\">
	<tr>
    		<!-- td class=\"naviborder\"><img src=\"templates/".$themes."/images/admincal_pghdr.gif\"/></td !-->
    		<td class=\"naviborder\"><img src=\"templates/default/images/admincal_pghdr.gif\"/></td>
    		<td class=\"alt1\"></td>
         </table>
	 <br>
	<table width=\"100%\" border=\"0\" cellspacing=\"0\" cellpadding=\"0\" height=\"19\" >
	<tr valign=\"top\">
	<td>	
			
		<form onsubmit='pindah()'>
		<table width=\"100%\" border=\"0\" cellspacing=\"0\" cellpadding=\"0\" height=\"19\" >
			<tr>
			<td>
				<div align=\"left\">
					input type=\"button\" class=\"button\" value=\"Day\" onClick=\"location.replace('?$link_url&waktu={$this->waktu}&view=hari&cat_event={$this->cat_event}')\">
					<input type=\"button\" class=\"button\" value=\"Week\" onClick=\"location.replace('?$link_url&waktu={$this->waktu}&view=minggu&cat_event={$this->cat_event}')\">
					<input type=\"button\" class=\"button\" value=\"Month\" onClick=\"location.replace('?$link_url&waktu={$this->waktu}&view=bulan&cat_event={$this->cat_event}')\" >
				</div>
			</td>
			</tr>
			<tr>
				<td width=\"20\" height=\"2\"></td>
			</tr>
		</table>
	
		<table class=\"monthBox\" width=\"100%\" border=\"0\" cellspacing=\"0\" cellpadding=\"0\" >
		<tr class=\"monthHeader\">
		<td>
			<table width=\"100%\" border=\"0\" cellspacing=\"4\" cellpadding=\"0\" >
			<tr>
				<td width=\"1\"><input type=\"button\" class=\"button\" value=\"Add Event\" onClick=\"location.replace('?mod=".$this->get_var('mod')."&cmd=add_event&".MYSID."&mode=tambah&waktu={$this->waktu}&view=$view&cat_event={$this->cat_event}')\"></td>
				<td>
					<div class=\"monthHeaderH3\">{$this->namahari} {$this->namabulan} {$this->day}, {$this->year}</div>
				</td>
				<td align=right><span class=\"textBaru\"><b>Category   </span>".$this->combo_event($base,"select * from tbl_ct_event_obj","ct_evn_obj_id","ct_evn_obj_name","cat_event","",$this->cat_event,"t")."</b></td>
			</tr>
			</table>
		</td>
		</tr>
		</table>
	</form>

";
    return $txtout;
  }/*}}}*/

  function combo_event($base,$nmtable,$nilaifld,$muncul,$nama,$option="All",$nilai="",$cek_sql="")/*{{{*/
  {
    $txt = "<select name=$nama size=1 onchange=\"location.replace('?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&".MYSID."&view=".$this->get_var('view')."&waktu=".$this->get_var('waktu')."&cat_event='+this.value);\">";
    if($cek_sql == "")
    {
      $result=$base->dbquery("select * from $nmtable order by $muncul");
    }
    else
    {
      $result=$base->dbquery("$nmtable");
    }
    $jml = $result->numRows();
    if($option=="All")
    {
      $txt .="<option value=-1>$option</option>";
    }
    for ($i=0;$i<$jml;$i++){
      $r = $result->fields;
      if(trim($r[$nilaifld])==trim($nilai)){
        $txt .= "<option value='$r[$nilaifld]' selected>$r[$muncul]</option>";
      }else{
        $txt .= "<option value='$r[$nilaifld]'>$r[$muncul]</option>";
      }
      $result->moveNext();
    }
    $txt .= "</select>";
    return $txt;
  }/*}}}*/

  function init_calendar($base)/*{{{*/
  {
    $this->cat_event = $this->get_var('cat_event');
    $this->view = $this->get_var('view');
    $inp = $this->get_var('inp');
    $waktu =$this->get_var('waktu');
    if (isset($inp[tanggal]))
    {
         $arrwak = explode("/",$inp[tanggal]);
         $waktu = mktime(0,0,0,$arrwak[0],$arrwak[1],$arrwak[2]);
    }
    if ($waktu=="")
    {
           $arrwak = explode("/",date("n/j/Y"));
           $waktu = mktime(0,0,0,$arrwak[0],$arrwak[1],$arrwak[2]);
    }

    

    $this->currentday = date("j", time());
    $this->currentmonth = date("m", time());
    $this->currentyear = date("Y", time());
    $this->month= !$waktu?$this->currentmonth:date("m",$waktu);
    $this->year= !$waktu?$this->currentyear:date("Y",$waktu);
    $this->day= !$waktu?$this->currentday:date("j",$waktu);
    $this->namahari=date('l',mktime(0,0,0,$this->month,$this->day,$this->year));
    $this->namabulan=date('F',mktime(0,0,0,$this->month,$this->day,$this->year));
    $this->lastday = 1;
    $this->firstday = date( 'w', mktime(0,0,0,$this->month,1,$this->year));
        
    $this->waktu = $waktu;

    $arr_jam = array();
    for ($i=1, $j=1; $i<25;$i++, $j++)
    {
      if ($i == 13) $j = 1;

      if ($i < 13)
        $arr_jam[$i] = $j.' am';
      else
        $arr_jam[$i] = $j.' pm';
    }

    $this->arr_jam = $arr_jam;

  }/*}}}*/

  function calendar_display($base,$link_url,$waktu)/*{{{*/
  {
    	$link_url_1 = $link_url;
    	if($waktu==''){
      		$waktu=time();
    	}
		
    	$currentday = date("j", time());
    	$currentmonth = date("m", time());
    	$currentyear = date("Y", time());
    	$month= !$waktu?$currentmonth:date("m",$waktu);
    	$year= !$waktu?$currentyear:date("Y",$waktu);
    	$day= !$waktu?$currentday:date("j",$waktu);
    	$namahari=date('D',mktime(0,0,0,$month,$day,$year));
    	$namabulan=date('M',mktime(0,0,0,$month,$day,$year));
    	$lastday = 1;
    	$firstday = date( 'w', mktime(0,0,0,$month,1,$year));
		//echo $year."-".$month."-".$day."<br>".$waktu;
		
    	while (checkdate($month,$lastday,$year)) {
      		$lastday++;
    	}

    	$blnbelakang= mktime(0,0,0,$month-1,1,$year);
    	$blnini= date('F  Y',mktime(0,0,0,$month,1,$year));
    	$blndepan = mktime(0,0,0,$month+1,1,$year);
    	$txtout.="
	<table width=\"100%\">
	<tr>
		<td>
			<table width=\"100%\"><tbody>
				<tr>
					<td align=center><a href=\"?mod=calendar&".MYSID."\" style=\"text-decoration: none\"><span class=\"monthHeaderH3\">".$blnini."</span></a></td>
				</tr>
			</tbody></table>
		</td>
	</tr>";


    	$txtout.="
	<tr>
		<td>
			<!-- table id=\"daily_cal_table\" border=\"0\" cellpadding=\"0\" cellspacing=\"1\" width=\"100%\" !-->
			<div class=\"listing\">
			<table width=\"100%\">
			<thead>
				<tr>
					<th width=\"14%\">Sun</th>
					<th width=\"14%\">Mon</th>
					<th width=\"14%\">Tue</th>
					<th width=\"14%\">Wed</th>
					<th width=\"14%\">Thu</th>
					<th width=\"14%\">Fri</th>
					<th width=\"14%\">Sat</th>
				</tr>
			<thead>
			<tr>
			<tbody>";

    for ($i=0; $i<7; $i++) {
			$txtout.= "<td align=\"center\">";
      if ($i < $firstday) {
        $txtout.="</td>";
      } else {
        $thisday = ($i+1)-$firstday;
        if ($currentyear > $year) {
          //$txtout.= "<td class=monthCalBodyWeekDay>";
          $warna ="#000000";
        }
        else if ($currentmonth > $month && $currentyear == $year) {
          //$txtout.= "<td class=monthCalBodyWeekDay>";
          $warna ="#000000";
        }
        else if ($currentmonth == $month && $currentday == $thisday && $currentyear == $year) {
          //$txtout.= "<td class=monthCalBodyWeekDay>";
          $warna ="red";
        }
        else if ($currentmonth == $month && $currentday > $thisday && $currentyear == $year) {
          //$txtout.= "<td class=monthCalBodyWeekDay>";
          $warna ="#000000";
        } else {
          //$txtout.= "<td class=monthCalBodyWeekDay>";
          $warna ="#006699";
        }
        $waktu1 = mktime(0,0,0,$month,$thisday,$year);
		if($waktu1==$waktu){ $su = "<u><b>"; $eu = "</b></u>"; }else{ $su = ""; $eu = ""; } 
        $txtout.= "<a href=?$link_url_1&waktu=$waktu1&day=$thisday&month=".date("n",$waktu1)."&year=$year&view={$this->view}&cat_event={$this->cat_event}><font color=$warna>".$su." ".$thisday." ".$eu."</font></a>";
        $txtout.= "</td>";
      }
    }

    $txtout.= "</tr>\n";
    $nextday = ($i+1)-$firstday;
    $param = 1;
    for ($j = 0; $j<5; $j++) {
      $txtout.= "<tr>";
      for ($k = 0; $k<7; $k++) {
        $param++;
				$txtout.= "<td align=\"center\">";
        if ($nextday < $lastday) {
          if ($currentyear > $year) {
            //$txtout.= "<td class=monthCalBodyWeekDay>";
            $warna ="#000000";
          }
          else if ($currentmonth > $month && $currentyear == $year)
          {
            //$txtout.= "<td class=monthCalBodyWeekDay>";
            $warna ="#000000";
          }
          else if ($currentmonth == $month && $currentday > $nextday && $currentyear == $year) {
            //$txtout.= "<td class=monthCalBodyWeekDay>";
            $warna ="#000000";
          }
          else if ($currentmonth == $month && $currentday == $nextday && $currentyear == $year) {
            //$txtout.= "<td class=monthCalBodyWeekDay>";
            $warna ="red";
          }
          else    {
            if ($validcal[$nextday]=='t'){
              //$txtout.= "<td class=monthCalBodyWeekDay>";
              $warna ="#6699cc";
            }else{
              //$txtout.= "<td class=monthCalBodyWeekDay>";
              $warna ="#000000";
            }
          }
          $waktu1 = mktime(0,0,0,$month,$nextday,$year);
		  if($waktu1==$waktu){ $su = "<u><b>"; $eu = "</b></u>"; }else{ $su = ""; $eu = ""; } 
          $txtout.= "<a href=?$link_url_1&waktu=$waktu1&day=$nextday&month=".date("n",$waktu1)."&year=$year&view={$this->view}&cat_event={$this->cat_event}><font color=$warna>".$su." ".$nextday." ".$eu."</font></a>";
          $txtout.= "</td>";
          $nextday++;
        }else{
          $txtout.= "&nbsp;";
          $txtout.= "</td>";
        }
      }
      $txtout.= "</tr>\n";
      if ($nextday >= $lastday) {
        break;
      }
    }
    $txtout.= "</tr>
							</tbody>
							<tfoot>
							<tr><td colspan=\"7\">";
							
	//erik						
	//setting day mont year untuk prev next
	$bln_bef = date('m',mktime(0,0,0,$month-1,13,$year));
	$thn_bef = date('Y',mktime(0,0,0,$month-1,13,$year));
	$day_bef = $day;
	$tgl_bef = mktime(0,0,0,$month-1,$day,$year);
	$cek_bef = checkdate($bln_bef, $day_bef, $thn_bef);
	if($cek_bef==false){ 
	   $day_bef = date('d',mktime(0,0,0,$month,0,$year)); 
	   $tgl_bef = mktime(0,0,0,$month,0,$year);
	}
	
	$bln_aft = date('m',mktime(0,0,0,$month+1,13,$year));
	$thn_aft = date('Y',mktime(0,0,0,$month+1,13,$year));
	$day_aft = $day;
	$tgl_aft = mktime(0,0,0,$month+1,$day,$year);
	$cek_aft = checkdate($bln_aft, $day_aft, $thn_aft);
	if($cek_aft==false){ 
	   $day_aft = date('d',mktime(0,0,0,$month+2,0,$year)); 
	   $tgl_aft = mktime(0,0,0,$month+2,0,$year);
	}
	
	//prev next monthnya
	$txtout.= "<a href=?$link_url_1&waktu=$tgl_bef&day=$day_bef&month=$bln_bef&year=$thn_bef&view={$this->view}&cat_event={$this->cat_event}>Previous Month</a>";
	$txtout.= "&nbsp;&nbsp;";
	$txtout.= "<a href=?$link_url_1&waktu=$tgl_aft&day=$day_aft&month=$bln_aft&year=$thn_aft&view={$this->view}&cat_event={$this->cat_event}>Next Month</a>";
	//end erik
							
			$txtout.= "</td></tr>
							</tfoot>
											</table>
							</div>
							";
    return $txtout;
  }/*}}}*/

  function calendar_month($base,$link_url,$waktu)/*{{{*/
  {
    global $nama;
    global $firstday;
    global $lastday;

    $dp = new dateparse();
    $bulan = $dp->monthname;
    //$waktu = mktime(0,0,0,$month,$day,$year);
    $waktulalu = mktime(0,0,0,$this->month-1,$this->day,$this->year);
    $waktudepan = mktime(0,0,0,$this->month+1,$this->day,$this->year);
    $txt = "<table border=0 cellpadding=0 cellspacing=0 width=100% class=\"monthFooter\">";
    //$txt .= "<tr><td align=center bgcolor=#0099cc><a href=?$link_url&waktu={$waktu}&view=hari&waktu={$waktu}&cat_event={$this->cat_event}><font color=#ffffff face=arial size=1><b>Day</b></font></a></td><td align=center bgcolor=#0099cc><a href=?$link_url&waktu={$waktu}&view=minggu&waktu={$waktu}&cat_event={$this->cat_event}><font face=arial size=1 color=#ffffff><b>Week</b></font></a></td><td align=center bgcolor=#0099cc><a href=?$link_url&waktu={$waktu}&view=month&cat_event={$this->cat_event}><font face=arial color=#ffffff size=1><b>Month</b></font></a></td></tr>";
    $txt .= "<tr><td class=\"monthFooterPrev\" width=50% align=left><a class=\"NextPrevLink\" href=?$link_url&waktu=$waktulalu&view=bulan&cat_event={$this->cat_event}><img src=\"images/calendar_previous.png\" alt=\"Previous Month\" align=\"middle\" border=\"0\" height=\"8\" width=\"4\">&nbsp;&nbsp;Previous Month</a></td>
						<td class=\"monthFooterNext\" align=right width=50%><a class=\"NextPrevLink\" href=?$link_url&waktu=$waktudepan&view=bulan&cat_event={$this->cat_event}>Next Month&nbsp;<img src=\"images/calendar_next.png\" alt=\"Next Month\" align=\"middle\" border=\"0\" height=\"8\" width=\"4\"></a></td></tr>";
    /*for($i=0;$i<4;$i++){
      $txt.= "<tr>";
      for($j=1;$j<4;$j++){
        $arr = 2*$i + $j+$i;
        $waktu1 = mktime(0,0,0,$arr,$this->day,$this->year);
        $txt .= "<TD align=center bgcolor=#eeeeee width=20><a href=?$link_url&waktu=$waktu1&view=bulan&cat_event={$this->cat_event}><font face=arial color=#ff3300 size=1><b>".$bulan[$arr]."</a></TD>";
      }
      $txt.= "</tr>";
    }*/
    $txt.="</table>";
    return $txt;
  }/*}}}*/

  function hari($base,$waktu)/*{{{*/
  {
    global $szjudul;
    global $awal;
    global $nama;
    global $cusername;
    $szisi=2;
    //$txt.="<table border=0 width=100% bgcolor=#B6C7E5>";
    $txt.="
	<table width=\"100%\" border=\"0\" cellspacing=\"0\" cellpadding=\"0\" align=\"left\">
			      <tr>
      				<td height=\"100%\">
					      <table width=\"100%\" border=\"0\" cellspacing=\"0\" cellpadding=\"0\">
						      <tr>
							      <td class=\"monthCalBody\">
								      <table width=\"100%\" border=\"0\" cellspacing=\"1\" cellpadding=\"0\" >";
    $rangejam = mktime(0,0,0,date('m',$waktu),date('j',$waktu),date('Y',$waktu));
    if ($cusername <> "")
    {
      $arrjam = $this->list_calendar($base,$rangejam,$this->cat_event);
    }
    $nina = 1;
    for ($i=$awal;$i<$awal+12;$i++){
      if ($nina == 2){
        $warna ="#E6EDF7";
        $nina = 1;
      }else{
        $warna ="#ffffff";
        $nina = $nina + 1;
      }
      $jam = $i + 8;
      $buatjam = $rangejam + ($jam*3600);
      $tulisjam = date('h a',$buatjam);
      $point= date('ha',$buatjam);
      $tulis=!$arrjam[$point]?"":$arrjam[$point];
      //$txt.= "<tr><td bgcolor=$warna width=50 valign=top><font face=arial color=#000000 size=$szisi>&nbsp;&nbsp;&nbsp;$tulisjam</font></td><td bgcolor=$warna valign=top width=350><font face=arial color=#000000 size=$szisi>$tulis</font></td></tr>";
      $txt.= "
      									<tr bgcolor=#f7f7f7>
        									<td class=\"monthCalBodyTHDay\" width=\"12%\" align=\"center\">
														<b>$tulisjam</b>
        									</td>
        									<td  bgcolor=#f7f7f7><div align=\"left\">$tulis</div></td>
        								</tr>";
    }
    $awal = $awal==12?0:12;
    $txt.= "
												<tr class=\"monthBox\">
													<td colspan=2 >&nbsp;";
    $txt .= "<span class=\"more\"><a href=\"?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&awal=$awal&waktu=$waktu&cat_event={$this->cat_event}&".MYSID."\">More...
      </font></b></font></a></span>
													</td>
									      </tr>
											</table>";
    $txt.="
										</td>
						      </tr>
					      </table>
      				</td>
      			</tr>
      		</table>
			<!--
		      <table width=\"97%\" border=\"0\" cellspacing=\"0\" cellpadding=\"0\" height=\"25\">
      			<tr>
      				<td>&nbsp;</td>
      			</tr>
      		</table>
			-->";
    return $txt;
  }/*}}}*/

  function list_calendar($base,$time,$cat_event="")/*{{{*/
  {
    $cuserid = $_SESSION['cuserid'];
    if($cat_event==""){
      $kondisi = "calendar_type=1";
    }else{
      $kondisi="calendar_type=$cat_event";
    }
    $sql = "select
      calendar_date_time,
    calendar_title, calendar_id,
    date_part('hour',calendar_date_time) as jam,
    date_part('day',calendar_date_time) as hari,
    date_part('month',calendar_date_time) as bulan,
    date_part('year',calendar_date_time) as tahun,
    date_part('minute',calendar_date_time) as menit
      from tbl_calendar where
      date(calendar_date_time) = date('".date("Y-m-d H:m:s",$time)."') and approve='t' and $kondisi";
    $result=$base->dbquery($sql);
    //echo $sql;
    $rows = $result->numRows();
    for ($i=0;$i<$rows;$i++){
      $r = $result->fields;
      $point = date("ha",mktime($r[jam],$r[menit],0,$r[bulan],$r[hari],$r[tahun]));
      $pointmenit = date("g:i a",mktime($r[jam],$r[menit],0,$r[bulan],$r[hari],$r[tahun]));

      $arrjam[$point].="<li><a href=\"?mod=".$this->get_var('mod')."&cmd=detail_event&waktu=$time&mode=view&kode=$r[calendar_id]&view=$view&".MYSID."\">".$r['calendar_title']."</a> <font size=1><i><b>($pointmenit)</b></i>";
      $result->moveNext();
    }
    return $arrjam;
  }/*}}}*/

  function minggu($base,$waktu)/*{{{*/
  {
    global $blnini;
    $cuserid = $_SESSION['cuserid'];
    $year = $this->year;
    $month = $this->month;
    $arr = $this->arr_minggu();
    $selisih = $this->day - $arr[$this->namahari];
    $firstdate= mktime(0,0,0,$this->month,$selisih,$this->year);
    $lastdate= mktime(0,0,0,$this->month,$selisih+6,$this->year);
    if ($cuserid<> ""){
      $arrday = $this->list_minggu($base,$firstdate,$lastdate);
    }
    $txt.="<table width=100% border=0 cellspacing=0 cellpadding=0>
      <tr>
      <td class=\"monthCalBody\">";
    $txt.="<table width=100% border=0 cellspacing=1 cellpadding=0>";
    for($i=0;$i<7;$i++){
      $interval = $selisih + $i;
      $tulis = !$arrday[$interval]?"&nbsp;":$arrday[$interval];
      $curdate = mktime(0,0,0,$month,$interval,$year);
      $txt .= "<tr valign=\"top\"><td width=60 class=\"monthCalBodyTHDay\" align=\"center\"><a href=\"?cmd=".$this->get_var('cmd')."&mod=".$this->get_var('mod')."&".MYSID."&view=hari&waktu=$curdate&cat_event={$this->cat_event}\" style=\"text-decoration:none\"><b><span  class=\"monthCalBodyTHDay\">".date('D',$curdate)."&nbsp;".date('d',$curdate)."</span></b></a></td>
        				<td  bgcolor=#FFFFFF><font face=arial size=2 color=#000000>$tulis</font></td></tr>";
    }
    $txt .= "</table>";
    $txt .= "</td>
      </tr>
      </table>
      <table width=97% border=0 cellspacing=0 cellpadding=0 height=25>
      <tr>
      <td>&nbsp;</td>
      </tr>
      </table>";
    return $txt;

  }/*}}}*/

  function list_minggu($base,$time1,$time2)/*{{{*/
  {
    $cuserid = $_SESSION['cuserid'];
    $waktu =& $this->waktu;
    $cat_event =& $this->cat_event;
    $view =& $this->view;
    $sql = "select
      calendar_title, calendar_id,
    date_part('hour',calendar_date_time) as jam,
    date_part('minute',calendar_date_time) as menit,
    date_part('day',calendar_date_time) as hari,
    date_part('month',calendar_date_time) as bulan,
    date_part('year',calendar_date_time) as tahun
      from tbl_calendar where
      date(calendar_date_time) >=  date('".date("Y-m-d H:m:s",$time1)."') and  date(calendar_date_time) <=  date('".date("Y-m-d H:m:s",$time2)."') and calendar_type=$cat_event and approve=true";
    $result=$base->dbquery($sql);
    $rows = $result->numRows();
    for ($i=0;$i<$rows;$i++)
    {
      $r = $result->fields;
      $waktu_xx = mktime($r[jam],$r[menit],0,$r[bulan],$r[hari],$r[tahun]);
      $arrjam[$r[hari]].="<li><a href=\"?mod=".$this->get_var('mod')."&cmd=detail_event&waktu=$waktu&mode=view&kode=$r[calendar_id]&view=$view&".MYSID."\">".$r['calendar_title']."</a> <font size=1 face=arial><b>(".date("h:i a",$waktu_xx).")</b></font>";
      $result->moveNext();
    }
    return $arrjam;
  }/*}}}*/

  function arr_minggu()/*{{{*/
  {
    $arr= array("Sun"=>0,"Mon"=>1,"Tue"=>2,"Wed"=>3,"Thu"=>4,"Fri"=>5,"Sat"=>6);
    return $arr;
  }/*}}}*/

  function bulan($base,$waktu)/*{{{*/
  {
    $cuserid = $_SESSION['cuserid'];
    $cat_event =& $this->cat_event;
    $view =& $this->view;
    $lebar =60;
    $tinggi = 60;
    $currentday = date("j", time());
    $currentmonth = date("m", time());
    $currentyear = date("Y", time());
    $month= !$waktu?$currentmonth:date("m",$waktu);
    $year= !$waktu?$currentyear:date("Y",$waktu);
    $day= !$waktu?$currentday:date("j",$waktu);
    $namahari=date('D',mktime(0,0,0,$month,$day,$year));
    $lastday = 1;
    $firstday = date( 'w', mktime(0,0,0,$month,1,$year));
    $time1=mktime(0,0,0,$month,1,$year);
    $time2=mktime(0,0,0,$month + 1,$lastday,$year);
    if ($cuserid <> ""){
      $validcal= $this->cek_valid($base);
      $arrcal = $this->list_minggu($base,$time1,$time2);
    }
    while (checkdate($month,$lastday,$year)) {
      $lastday++;
    }
    $blnbelakang= mktime(0,0,0,$month-1,1,$year);
    $blnini= date('F',mktime(0,0,0,$month,1,$year));
    $blndepan = mktime(0,0,0,$month+1,1,$year);
    $txt.= "<table width=100% border=0 cellspacing=0 cellpadding=0 >
      <tr>
      <td class=\"monthCalBody\">";
    $txt.= "<table border=0 align=center width=100% celpadding=0 cellspacing=0>
    		<tr><td>
    			<table width=100% cellpadding=0 cellspacing=1 border=0 >";
//    $txt.= "<tr><td width=14% colspan=7 align=center bgcolor=#6699cc><font color=#ffffff face=arial size=2><b>$nama[1] $nama[2] Schedule's in ".date('F',$waktu)." ".date('Y',$waktu)."</b></font></a></td>
//      </tr>";
    $txt.= "<thead><tr><th width=14% class=\"monthCalBodyTHDay\" align=center>Sun</th>
								<th width=14% class=\"monthCalBodyTHDay\" align=center>Mon</th>
								<th width=14% class=\"monthCalBodyTHDay\" align=center>Tue</th>
								<th width=14% class=\"monthCalBodyTHDay\" align=center>Wed</th>
								<th width=14% class=\"monthCalBodyTHDay\" align=center>Thu</th>
								<th width=14% class=\"monthCalBodyTHDay\" align=center>Fri</th>
								<th width=14% class=\"monthCalBodyTHDay\" align=center>Sat</th>
						</tr></thead>
						<tr valign=top>";
    for ($i=0; $i<7; $i++) {
			$txt.=($i==0? "<td class=\"monthCalBodyWeekEnd\">" : "<td class=\"monthCalBodyWeekDay\" height=60>");
      if ($i < $firstday) {
        $txt.= "</td>";
      } else {
        $thisday = ($i+1)-$firstday;
        /*if ($currentyear > $year) {
          $txt.= "<td valign=top bgcolor=white width=$lebar height=$tinggi>";
        }
        else if ($currentmonth > $month && $currentyear == $year) {
          $txt.= "<td valign=top bgcolor=white width=$lebar height=$tinggi>";
        }
        else if ($currentmonth == $month && $currentday > $thisday && $currentyear == $year) {
          $txt.= "<td valign=top bgcolor=white width=$lebar height=$tinggi>";
        } else {
          $txt.= "<td valign=top bgcolor=white width=$lebar height=$tinggi>";
        }*/
        $waktu = mktime(0,0,0,$month,$nextday,$year);
        $tulis=!$arrcal[$thisday]?"":$arrcal[$thisday];
        $txt.= "<a href=\"?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&".MYSID."&waktu=$waktu&view=minggu&cat_event=$cat_event\"><font face=arial size=2 color=black>$thisday <div align=left>$tulis</div></font></a>";
        $txt.= "</td>";
      }
    }

    $txt.= "</tr>\n";
    $nextday = ($i+1)-$firstday;

    for ($j = 0; $j<5; $j++) {
      $txt.= "<tr valign=top>";
      for ($k = 0; $k<7; $k++) {
        if ($nextday < $lastday) {
					$txt.=($k==0? "<td class=\"monthCalBodyWeekEnd\">" : "<td class=\"monthCalBodyWeekDay\" height=60>");
          /*if ($currentyear > $year) {
            $txt.= "<td valign=top bgcolor=white width=$lebar height=$tinggi>";
          }
          else if ($currentmonth > $month && $currentyear == $year)
          {
            $txt.= "<td valign=top bgcolor=white width=$lebar height=$tinggi>";
          }
          else if ($currentmonth == $month && $currentday > $nextday && $currentyear == $year) {
            $txt.= "<td valign=top bgcolor=white width=$lebar height=$tinggi>";
          } else    {
            if ($validcal[$nextday]=='t'){
              $txt.= "<td valign=top bgcolor=gold width=$lebar height=$tinggi>";
            }else{
              $txt.= "<td valign=top bgcolor=white width=$lebar height=$tinggi>";
            }
          }*/
          $waktu = mktime(0,0,0,$month,$nextday,$year);
          $tulis=!$arrcal[$nextday]?"":$arrcal[$nextday];
          $txt.= "<a href=\"?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&".MYSID."&waktu=$waktu&view=minggu&cat_event=$cat_event\"><font face=arial size=2 color=black>$nextday<div align=left>$tulis</div></font></a>";
          $txt.= "</td>";
          $nextday++;
        }else{
					if ($k==0) $k=7;
					while ($k<7)
					{
            //$txt.= "<td valign=top bgcolor=white width=$lebar height=$tinggi>&nbsp;</td>";
						$txt.=($k==0? "<td class=\"monthCalBodyWeekEnd\">" : "<td class=\"monthCalBodyWeekDay\" height=60>")."</td>";
          	$k++;
					}
					$j = 5;
        }
      }
      $txt.= "</tr>\n";
    }
    $txt.= "</table></td></tr></table>";
    $txt.= "</td>
      </tr>
      </table>
	  </td>
      </tr>
      </table>
	  ";
    return $txt;
  }/*}}}*/

  function cek_valid($base)/*{{{*/
  {
    $waktu =& $this->waktu;
    $cuserid = $_SESSION['cuserid'];
    $month =& $this->month;
    $year =& $this->year;
    global $username;
    $sql = "select date_part('day', calendar_date_time) as waktu from tbl_calendar where date_part('month',calendar_date_time)=$month and date_part('year',calendar_date_time) = $year and user_id=$cuserid and approve=true";
    $result=$base->dbquery($sql);
    $rows = $result->numRows();
    for($i=0;$i<$rows;$i++)
    {
      $r=$result->fields;
      $validcal[$r[waktu]]='t';
    }
    return $validcal;
  }/*}}}*/

  function combo($base,$nmtable,$nilaifld,$muncul,$nama,$option="All",$nilai="",$cek_sql="")/*{{{*/
  {
    $txt = "<select name=$nama size=1>";
    if($cek_sql == "")
    {
      $result=$base->dbquery("select * from $nmtable order by $nilaifld");
    }
    else
    {
      $result=$base->dbquery("$nmtable");
    }
    $jml = $result->numRows();
    if($option=="All")
    {
      $txt .="<option value=-1>$option</option>";
    }
    for ($i=0;$i<$jml;$i++)
    {
      $r = $result->fields;
      if(trim($r[$nilaifld])==trim($nilai))
      {
        $txt .= "<option value='$r[$nilaifld]' selected>$r[$muncul]</option>";
      }
      else
      {
        $txt .= "<option value='$r[$nilaifld]'>$r[$muncul]</option>";
      }
    }
    $txt .= "</select>";
    return $txt;
  }/*}}}*/

  function combo_tanggal($base,$nama,$sel,$awal,$akhir)/*{{{*/
  {
    $txtout="<select name=$nama>";
    for ($i=$awal;$i<=$akhir;$i++)
    {
      if ($i==$sel)
      {
        $tulis =" selected";
      }
      $txtout .= "<option value=$i $tulis>".$i."</option>";
      $tulis = "";
    }
    $txtout .= "</select>";
    return $txtout;
  }/*}}}*/

  function combo_bulan($base,$nama,$sel)/*{{{*/
  {
    $dp = new dateparse();
    $bulan = $dp->monthname;
    $txtout="<select name=$nama>";
    for ($i=1;$i<=12;$i++){
      if ($i==$sel){
        $tulis =" selected";
      }
      $txtout .= "<option value=$i $tulis>".$bulan[$i]."</option>";
      $tulis = "";
    }
    $txtout .= "</select>";
    return $txtout;
  }/*}}}*/

  function tambah_xx($base)/*{{{*/
  {
    $view =& $this->view;
    $inp = $this->get_var('inp');
	if ($this->cat_event=="") $cat_event = 1;
	if($inp[calendar_location]=='') die('<script language="javascript">alert(\'Please fill with data first\');window.location.replace(\'?mod=calendar&cmd=add_event&'.MYSID.'&mode='.$this->get_var('mode').'&waktu='.$this->get_var('waktu').'&view='.$this->get_var('view').'&cat_event='.$cat_event.'\');</script>');
    $cat_event = $this->cat_event;
    $cuserid = $_SESSION['cuserid'];
    $calendar_type = $this->get_var('calendar_type');
	
	$calendar_date = explode('-',$this->get_var('calendar_date'));
	$inp[bulan] = $calendar_date[1];
	$inp[hari] = $calendar_date[2];
	$inp[tahun] = $calendar_date[0];	
    $waktu_start= $inp[bulan]."/".$inp[hari]."/".$inp[tahun]." ".$inp[jam_start].":".$inp[menit_start];

    $waktu_end= $inp[bulan]."/".$inp[hari]."/".$inp[tahun]." ".$inp[jam_end].":".$inp[menit_end];

    $waktu = mktime(0,0,0,$inp[bulan],$inp[hari],$inp[tahun]);
    if(strpos($inp[calendar_title],"=")<>0)
    {
      $arr_xx = split("=",$inp[calendar_title]);
      $calendar_title=substr(trim($arr_xx[1]),0,60);
      $divisi_id_new=$arr_xx[0];
    }
    else
    {
      $divisi_id_new = 0;
      $calendar_title=trim($inp[calendar_title]);
    }
    $sql = "insert into tbl_calendar (user_id,calendar_title,calendar_type,calendar_date_time,calendar_duration,calendar_location,calendar_description,divisi_id_new) values ($cuserid,'$calendar_title','$calendar_type','$waktu_start','$waktu_end','$inp[calendar_location]','$inp[calendar_description]',$divisi_id_new)";
    //print_r($this->S);
    //die($sql);
    $base->dbquery("SET DATESTYLE = 'US'");
    $base->dbquery($sql,$sql);
    $base->dbquery("SET DATESTYLE = 'ISO'");

    $sql = "select * from tbl_calendar WHERE calendar_id=currval('tbl_calendar_calendar_id_seq')";

    $result=$base->dbquery($sql);

    $rows = $result->numRows();

    $r=$result->fields;

    die("<script language='javascript'>location.replace('?mod=calendar&cmd=detail_event&kode=$r[calendar_id]&waktu=$waktu&view=$view&cat_event=$calendar_type&".MYSID."');</script>");

  }/*}}}*/
  
  function sub_admin_list($base)/*(((*/
  {
  		$tpl = $base->_get_tpl('admin_calender.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$opt 	= $this->get_var('option');
		$key 	= $this->get_var('keyword');
		$waktu1 = $this->get_var('waktu1');
		//$tahun 	= $this->get_var('tahun');
		//$bulan 	= $this->get_var('bulan');
		//$tanggal = $this->get_var('tanggal');
		$approve = $this->get_var('approve');
		#echo $approve;
		

		$tpl->assign(array(
			'WAKTU1' =>$waktu1,
			));

		
		 $link_url = "mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&".MYSID."&";
         if ($this->cat_event=="")
         {
            $this->cat_event=1;
         }

		
		$sql = "SELECT ct_evn_obj_name, ct_evn_obj_id FROM tbl_ct_event_obj ORDER BY ct_evn_obj_id";
		$rs2 = $base->dbQuery($sql);
		
		$add = "<input type=\"button\" class=\"formfield\" value=\"Add Event\" onClick=\"location.replace('?mod=".$this->get_var('mod')."&cmd=add_event&".MYSID."&mode=tambah&waktu={$this->waktu}&view=$view&cat_event={$this->cat_event}')\">";
		
		$sql3 = "SELECT 'Null', 'null' UNION 
			SELECT 'True', 't' UNION 
			SELECT 'False', 'f'";
		$rs3 = $base->dbQuery($sql3);
		
		$tpl->assign(array(
			'OPTION'	=> $rs2->getMenu2('option', $opt, true, false, 0, 'id="option" class="formfield"'),
			'KEYWORD'	=> $key,
			//'YY'		=> $dp->get_combo_option_year($tahun,date('Y')-5,date('Y')+5),
			//'MM'		=> $dp->get_combo_option_month_long($bulan),
			//'DD'		=> $dp->get_combo_option_date($tanggal),
			'ADD'		=> $add,
			'APPR'		=> $rs3->getMenu2('approve', $approve, true, false, 0, 'id="approve" class="formfield"'),
			'ACTION'	=> '?mod=calendar&cmd=admin_list&'.MYSID,
		));
				
		$sql = "SELECT 	a.calendar_id, a.calendar_type, a.calendar_title, a.calendar_duration, a.approve,  
						date_part('hour',a.calendar_duration) as jam, 
						date_part('day',a.calendar_duration) as hari, 
						date_part('month',a.calendar_duration) as bulan, 
						date_part('year',a.calendar_duration) as tahun, 
						date_part('minute',a.calendar_duration) as menit, 
						b.ct_evn_obj_id 
				FROM tbl_calendar a, tbl_ct_event_obj b 
				WHERE a.calendar_type=b.ct_evn_obj_id";
		if($opt != '')
		{
			$sql .= " AND a.calendar_type=".$opt;
		}
		if($key != '')
		{
			$sql .= " AND LOWER(a.calendar_title) LIKE '%%".strtolower($key)."%%'";
		}
		
		/*
		if($tahun != '')
		{
			$sql .= " AND date_part('year', a.calendar_duration)=".$tahun;
		}		
		if($bulan != '')
		{
			$sql .= " AND date_part('month', a.calendar_duration)=".$bulan;
		}
		if($tanggal != '')
		{
			$sql .= " AND date_part('day', a.calendar_duration)=".$tanggal;
		}
		*/

		
		if($waktu1!='')
			$sql .= " AND date(a.calendar_duration)='".$waktu1."'"; // <= '".$waktu2."'";
    
		
		if($approve != '')
		{
			switch($approve)
			{
				case 't' :
					$sql .= " AND a.approve='t'";
				break;
				case 'f' :
					$sql .= " AND a.approve='f'";
				break;
				case 'null' :
					$sql .= " AND a.approve is null";
				break;
				default :
					$sql .= "";
				break;
			}
		}
		$sql .= " ORDER BY a.calendar_id DESC";
		#print_r($sql);		
				
		$p = new TeraNavbar($base);		
		$rs = $p->Execute($sql,20,10);
		$l = "";
		$links = $p->getlinks("all", "on");
		
		for ($y = 0; $y < count($links); $y++)
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		
		if($rs->EOF)
		{
			$tpl->assign('row','No Data Found');
		}
		else
		{
			while(!$rs->EOF)
			{										
				if($rs->fields['approve'] != '') $clr = 'daftargarisgenap';
				else $clr = 'daftargarisganjil';				
				
				  $dp = new dateparse();
				  $tanggal = $dp->dbtstamp2stringlong($$rs->fields['jam']);
				  $tanggal = date("l, F Y",mktime(0,0,0,$rs->fields['bulan'],$rs->fields['hari'],$rs->fields['tahun']));
				  
				  $edit = '<input type="button" name="Button" value="Edit" class="formfield" onClick="window.location.replace(\'?mod=calendar&cmd=admin_edit&calendar_id='.$rs->fields['calendar_id'].'&'.MYSID.'\');">';
				  $delete = '<input type="button" name="Button" value="Delete" class="formfield" onClick="if(window.confirm(\'Apakah Anda Yakin Mau Hapus Data Ini ?\')){window.location.replace(\'?mod=calendar&cmd=delete&calendar_id='.$rs->fields['calendar_id'].'&'.MYSID.'\'); return true;}else{return false;}">';
			
				$tpl->assignDynamic('row',array(
					'CALENDAR_ID'	=> $rs->fields['calendar_id'],
					'CATEGORY'		=> '<a href="?mod=calendar&cmd=admin_approve&calendar_id='.$rs->fields['calendar_id'].'">'.$base->dbGetOne('SELECT ct_evn_obj_name, ct_evn_obj_id FROM tbl_ct_event_obj WHERE ct_evn_obj_id='.$rs->fields['calendar_type']).'</a>',
					'TITLE'			=> $rs->fields['calendar_title'],
					'TANGGAL'		=> $tanggal,
					'APPROVE'		=> $rs->fields['approve'],
					'EDIT'			=> $edit,
					'DELETE'		=> $delete,
					#'DELETE'		=> '<a href="?mod=calendar&cmd=delete&calendar_id="'.$rs->fields['calendar_id'].'"&"'.MYSID.'" onclick="window.confirm("Hapus ?");">Delete</a>',
					'CLR'			=> $clr,
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$this->tpl = $tpl;
  }/*}}}*/
  
  function sub_delete($base)
  {
  	$calendar_id = $this->get_var('calendar_id');
	
	$sql = "DELETE FROM tbl_calendar WHERE calendar_id=".$calendar_id;
	$ok = $base->dbQuery($sql);
	
	if(!$ok)
	{
		die('Penghapusan Gagal');
	}
	
	header('location: ?mod=calendar&cmd=admin_list');
  }
  
  function sub_admin_approve($base)
  {
  		$tpl = $base->_get_tpl('admin_approve_calendar.html');
		$calendar_id = $this->get_var('calendar_id');
		$dp = new dateparse;
		
		$sql = "SELECT 	a.calendar_id, a.calendar_title, a.calendar_location, a.calendar_description, 
						date_part('hour',calendar_date_time) as jam, 
						date_part('day',calendar_date_time) as hari, 
						date_part('month',calendar_date_time) as bulan, 
						date_part('year',calendar_date_time) as tahun, 
						date_part('minute',calendar_date_time) as menit, 
						date_part('hour',calendar_duration) as jam_1, 
						date_part('minute',calendar_duration) as menit_1, 
						b.ct_evn_obj_id, b.ct_evn_obj_name, 
						c.user_id, c.user_name, c.jabatan, c.divisi 
				FROM 	tbl_calendar a, tbl_ct_event_obj b, tbl_user c 
				WHERE 	a.calendar_type=b.ct_evn_obj_id 
						AND a.user_id=c.user_id 
						AND a.calendar_id=".$calendar_id;
		$rs = $base->dbQuery($sql);
	
      $dp = new dateparse();
      $tanggal = $dp->dbtstamp2stringlong($$rs->fields['jam']);
      $tanggal = date("l F Y",mktime(0,0,0,$rs->fields['bulan'],$rs->fields['hari'],$rs->fields['tahun']));
      $waktu_1= date("g A",mktime($r[jam],$r[menit],0,$r[bulan],$r[hari],$inp[tahun]));
      $waktu_2= date("g A",mktime($rs->fields['jam_1'],$rs->fields['menit_1'],0,$rs->fields['bulan'],$rs->fields['hari'],$rs->fields['tahun']));
		
		$tpl->assign(array(
			'SUBJEK'		=> $rs->fields['calendar_title'],
			'TYPE'			=> $rs->fields['ct_evn_obj_name'],
			'TANGGAL'		=> $tanggal,
			'START'			=> $waktu_1,
			'DURATION'		=> $waktu_2,
			'LOCATION'		=> $rs->fields['calendar_location'],
			'NOTES'			=> $rs->fields['calendar_description'],
			'USER'			=> $_SESSION['userdata']->real_name,
			'DIVISI'		=> $rs->fields['divisi'],
			'JABATAN'		=> $rs->fields['jabatan'],
			'APPROVE'		=> '<a href="?mod=calendar&cmd=admin_act_approve&calendar_id='.$calendar_id.'&id=1&'.MYSID.'">Approve</a>',
			'REJECT'		=> '<a href="?mod=calendar&cmd=admin_act_approve&calendar_id='.$calendar_id.'&id=2&'.MYSID.'">Reject</a>',
			'BACK'			=> '<a href="?mod=calendar&cmd=admin_list">Back</a>',
		));
		
		$this->tpl = $tpl;
  }
  
  function sub_admin_act_approve($base)
  {
  	$calendar_id = $this->get_var('calendar_id');
  	$id = $this->get_var('id');
	
	if($id == '1') $approve = 't';
	else $approve = 'f';
	if($id == '2') $reject = 't';
	else $reject = 'f';
	
	$record['approve'] = $approve;
	$record['reject'] = $reject;
	
	$sql = "SELECT * FROM tbl_calendar WHERE calendar_id=".$calendar_id;
	$rs  = $base->dbQuery($sql);
	
	$sqlu = $base->db->getUpdateSql($rs, $record);
	
	$base->kcfg['soft_error'] = true;
	$base->db->beginTrans();
	#$base->db->debug = true;
	$ok = $base->dbQuery($sqlu);
	if(!ok)
	{						
		$base->db->rollBackTrans();
	}
	else
	{
		$base->db->commitTrans();
	}
	
	$base->kcfg['soft_error'] = false;		
	#die();
	die("<script language='JavaScript'>window.location.replace('?mod=calendar&cmd=admin_list');</script>");
  }
  
  function sub_admin_edit($base)
  {	  	
  	$tpl = $base->_get_tpl('calendar_edit_event.html');
	$calendar_id = $this->get_var('calendar_id');
	$dp = new dateparse;
	
	$sql = "SELECT 	a.*, b.* 
			FROM 	tbl_calendar a, tbl_ct_event_obj b 
			WHERE	a.calendar_type=b.ct_evn_obj_id 
					AND a.calendar_id=".$calendar_id;
	$rs = $base->dbQuery($sql);
	
	$sql2 = "SELECT ct_evn_obj_name, ct_evn_obj_id FROM tbl_ct_event_obj";
	$rs2 = $base->dbQuery($sql2);
	
	$rs->fields['calendar_date_time'] = explode(' ',$rs->fields['calendar_date_time']);
	
	$tpl->assign(array(
		'VCAT'			=> trim($rs->fields['calendar_title']),
		'VCE'			=> $rs2->getMenu2('calendar_type',$rs->fields['calendar_type'],false,false,0,'id="calendar_type" class="formfield"'),
		'TGL_START'		=> $dp->get_combo_option_date($base->dbGetOne("SELECT date_part('day', calendar_date_time) FROM tbl_calendar WHERE calendar_id=".$calendar_id)),
		'BLN_START'		=> $dp->get_combo_option_month_long($base->dbGetOne("SELECT date_part('month', calendar_date_time) FROM tbl_calendar WHERE calendar_id=".$calendar_id)),
		'THN_START'		=> $dp->get_combo_option_year($base->dbGetOne("SELECT date_part('year', calendar_date_time) FROM tbl_calendar WHERE calendar_id=".$calendar_id),date('Y')-5,date('Y')+5),
		'JAM_START'		=> $dp->get_combo_option_hour($base->dbGetOne("SELECT date_part('hour', calendar_date_time) FROM tbl_calendar WHERE calendar_id=".$calendar_id)),
		'MENIT_START'	=> $dp->get_combo_option_minutes($base->dbGetOne("SELECT date_part('minutes', calendar_date_time) FROM tbl_calendar WHERE calendar_id=".$calendar_id)),
		'JAM_END'		=> $dp->get_combo_option_hour($base->dbGetOne("SELECT date_part('hour', calendar_duration) FROM tbl_calendar WHERE calendar_id=".$calendar_id)),
		'MENIT_END'		=> $dp->get_combo_option_minutes($base->dbGetOne("SELECT date_part('minutes', calendar_duration) FROM tbl_calendar WHERE calendar_id=".$calendar_id)),
		'calendar_date'	=> $rs->fields['calendar_date_time'][0],
		'VLOC'			=> $rs->fields['calendar_location'],
		'VDESC'			=> $rs->fields['calendar_description'],
		'cn_id'			=> $calendar_id,
		'ACTION'		=> '?mod=calendar&cmd=admin_edit_act&calendar_id='.$calendar_id.'&'.MYSID,
	));
	
	$this->tpl = $tpl;
  }
  
  function sub_admin_edit_act($base)
  {
  		#die('Under Construction');
		
		//$base->db->debug=true;
		$calendar_id = $this->get_var('calendar_id');
		$calendar_title = $this->get_var('calendar_title');
		$calendar_type = $this->get_var('calendar_type');
		$calendar_location = $this->get_var('calendar_location');
		$calendar_description = $this->get_var('calendar_description');

		$hj=$this->get_var('calendar_date');
		
		
		$tahun=substr($hj,0,4);
		$bulan=substr($hj,5,2);
		$tgl=substr($hj,8,2);

		$calendar_date_time=$tahun . "-" . $bulan . "-" . $tgl . " ".$this->P['jam_start'].":".$this->P['menit_start'];
		
		$record['calendar_title'] = $calendar_title;
		$record['calendar_type'] = $calendar_type;
		$record['calendar_location'] = $calendar_location;
		$record['calendar_description'] = $calendar_description;
		
		$record['calendar_date_time'] = $calendar_date_time;
		
		$sql2 = "SELECT date_part('year', calendar_duration) as year_end, 
						date_part('month', calendar_duration) as month_end, 
						date_part('day', calendar_duration) as day_end,
						date_part('seconds', calendar_duration) as seconds_end
				FROM 	tbl_calendar 
				WHERE calendar_id=".$calendar_id;
		$rs2 = $base->dbQuery($sql2);
						
		//$calendar_duration = $rs2->fields['year_end']."-".$rs2->fields['month_end']."-".$rs2->fields['day_end']." ".$this->P['jam_end'].":".$this->P['menit_end'];
		
		
		$calendar_duration = $tahun . "-" . $bulan . "-" . $tgl . " ".$this->P['jam_end'].":".$this->P['menit_end'];
		
		$record['calendar_duration'] = $calendar_duration;
		
		$sql = "SELECT * FROM tbl_calendar WHERE calendar_id=".$calendar_id;
		$rs = $base->dbQuery($sql);
		
		$sqlu = $base->db->getUpdateSql($rs, $record);
		$base->kcfg['soft_error'] = true;
		#$base->db->debug = true;
		$base->db->beginTrans();
		
		$ok = $base->dbQuery($sqlu);		
		if(!$ok)
		{
			$base->db->rollBackTrans();
		}
		else
		{
			$base->db->commitTrans();
		}
		
		$base->kcfg['soft_error'] = false;
		//die();
		header('location: ?mod=calendar&cmd=admin_list&'.MYSID);
  }
  
  

}

/*
 * Local variables:
 * mode: php
 * tab-width: 2
 * c-basic-offset: 2
 * c-hanging-comment-ender-p: nil
 * End:
 */
?>
