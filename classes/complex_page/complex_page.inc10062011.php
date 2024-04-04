<?php
/**
* @author Luki R (luki@karet.org)
*/

loadClass('list_pager2');

class complex_page
{
  var $Q = array();
  
	//default values for gen_complex_list()/*{{{*/
	var $complex_list = array(
		'sql' => '',
		'title' => '',
		'msg' => '',
		'html' => 'one_var.html',
		'showPageLinks' => true,
		'showNav' => true,
		'row_numbering' => true,
		'rows' => 20,
		'gridHeader' => array(),
		'gridAttributes' => 'width="98%"  cellpadding="2" cellspacing="1"',// 'id="table_list" width="95%"',
		'del_url' => '',
		'edit_url' => '',
		'add_url' => '',
		'add_title' => '',
		'row_pkey' => array(),
		'pager_attributes' => array(), //simpler: all keys is the varname in list_pager class object
    'search_fields' => array(), //nama field u/ search, bila ada maka tampil, formatnya array('nama_field'=>'Deskripsi')
    'search_prefix' => '%', //prefix untuk search
    'search_date_range' => array(), //search date range
    'filter_fields' => array(), //nama field u/ filter, bila ada maka tampil, formatnya array('nama_field'=>'Deskripsi'), yg pertama default
		'last_month' => '',
	);/*}}}*/

	//default values for gen_simple_form()/*{{{*/
	var $simple_form = array(
		'sql' => '',
		'title' => '',
		'html' => 'one_var.html',
		'gridAttributes' => '',
		'fieldTitle' => array(),
		'fieldType' => array(),
		'fieldNotNull' => array(),
		'fieldAttr' => array(),
		'msg' => '',
		'act_url' => '',
		'onClickCancel' => 'window.history.back(-1);',
		'pkey' => array(),
		'rs' => null,
		'topMsg' => array(),
		'lookup_sql' => array(),
    'table_width' => '50%',
		'read_only' => array(),
	);/*}}}*/

	function complex_page()/*{{{*/
	{
    global $QUERY_STRING, $_POST, $_SESSION, $_GET;
    //parse_str($QUERY_STRING, $this->Q);
    $this->Q = $_GET;
    //filter query string
    foreach($this->Q as $k=>$v)
    {
      if (!is_array($this->Q[$k]))
      {
        $this->Q[$k] = htmlentities($this->Q[$k]);
      }
      else
      {
        $this->Q[$k] = $this->Q[$k];
      }
    }
    $this->P = $_POST;
    $this->S =& $_SESSION;

	}/*}}}*/

  /** ambil variable dari user, pertama dari GET true POST */
  function get_var($key, $default_value = '')/*{{{*/
  {
    $ret = $this->Q[$key];
    if (($ret=='') && !is_array($ret)) $ret = $this->P[$key];
    if (($ret=='') && !is_array($ret)) $ret = $default_value;
    return $ret;
  }/*}}}*/


  /** return tpl */
	function gen_complex_list(&$base,&$db)/*{{{*/
	{
		$tpl = $base->_get_tpl($this->complex_list['html']);

		if ($this->complex_list['title'] != '')
    {
			$tpl->assign(array('ONE' => $this->complex_list['title']));		
      $tpl->parseConcat();
    }
			
		if ($this->complex_list['msg'] != '')
    {
			$tpl->assign(array('ONE' => "<br><font color=red><strong>".$this->complex_list['msg'].'</strong></font>'));
      $tpl->parseConcat();
    }
		

    $pager = new List_Pager2($db,$this->complex_list['sql'],'pager1',true);
    //$pager->showPageLinks = $this->complex_list['showPageLinks'];


    $pager->row_numbering = $this->complex_list['row_numbering'];
			$pager->rows = $this->complex_list['rows'];
			$pager->gridHeader = $this->complex_list['gridHeader'];
			$pager->gridAttributes = $this->complex_list['gridAttributes'];
			$pager->del_url = $this->complex_list['del_url'];
			$pager->edit_url = $this->complex_list['edit_url'];
			
      //serch box
      if (@count($this->complex_list['search_fields'])>0)
      {
        $this->pager_attributes['search_fields'] = $this->complex_list['search_fields'];
      }
			//simpler this way ...
			foreach ($this->complex_list['pager_attributes'] as $kk=>$vv)
			{
				$pager->$kk = $vv;
			}
			

      //regen query string to grid links
      $addlnk = '';
      foreach ($this->Q as $kk=>$vv)
      {
        if ($kk == 'mod' || $kk == 'cmd') continue;
        if (is_array($vv))
        {
          foreach($vv as $kkk=>$vvv)
          {
            if ($addlnk != '') $addlnk .= '&';
            $addlnk .= $kk.'['.$kkk."]=".rawurlencode($vvv);
          }
        }
        else
        {
          if ($addlnk != '') $addlnk .= '&';
          $addlnk .= "$kk=".rawurlencode($vv);
        }
      }


      //search box. Masukin juga ke list_pager ...
      $search_box = '';
      if ((@count($this->complex_list['search_fields'])>0) 
          || (@count($this->complex_list['filter_fields'])>0)
          || ($this->complex_list['export_xls'] == 'y'))
      {
        //search
        $tmps = '';
        foreach($this->complex_list['search_fields'] as $k=>$v)
        {
          if ($this->get_var('_search_fld')==$k) 
          {
            $search_title = "$v : ".htmlentities($this->get_var('_searchkey'));
            $sel='selected';
          }
          else $sel = '';

          $tmps .= "<option value=\"$k\" $sel>$v</option>";
        }
        $searchkey = htmlentities($this->get_var('_searchkey'));

				
        //filter
        $tmps2 = '';
        $n = 0;
        $default_filter = '';
        foreach($this->complex_list['filter_fields'] as $k=>$v)
        {
          if ($this->get_var('_filter_fld')==$k)
          {
            $sel='selected';
            $filter_title = "FILTER : $v";
          }
          else $sel = '';
          
          $tmps2 .= "<option value=\"$k\" $sel>$v</option>";
          if ($n == 0) $default_filter = $k;
          $n++;
        }
				
				/*if ($tmps3 == '')
				{
					
				}*/
				
        //url
        $mylnk = "'".$base->kcfg['url']."?mod={$this->Q['mod']}&cmd={$this->Q['cmd']}&$addlnk&".MYSID;
        //$mylnk = "'".$base->kcfg['url']."?mod={$this->Q['mod']}&cmd={$this->Q['cmd']}&$addlnk&".MYSID."&_search_fld='+_search_fld.value+'&_searchkey='+_searchkey.value";
        if ($tmps != '')
        {
          $mylnk .= "&_search_fld='+_search_fld.value+'&_searchkey='+_searchkey.value+'";
        }
        if ($tmps2 != '')
        {
          $mylnk .= "&_filter_fld='+_filter_fld.value+'";
        }
								

        $mylnk .= "'";


        if ($tmps2 != '')
        {
          $txtfilter = "
          Filter: <select name=\"_filter_fld\" class=\"textbox\" onChange=\"location.replace($mylnk);\">$tmps2</select> 
          ";
        }
				
				
        if ($tmps != '')
        {
          $txtsearch .= "
            <!--
					<table border=\"0\" cellspacing=\"1\" cellpadding=\"0\" id=\"tbl_normal\">
						<tr>
							<td class=\"subhead\">Search {$TITLE}</td>
						</tr>
					</table>
          -->
		  		<table width=\"60%\" cellpadding=\"0\" cellspacing=\"1\" id=\"tbl_normal\">
						<tr> 			
							<td width=\"40%\">
								<select name=\"_search_fld\" class=\"textbox\">$tmps</select> 
							</td>
							<td width=\"60%\" class=\"white\" nowrap>
								<input type=\"text\" name=\"_searchkey\" value=\"$searchkey\">&nbsp;
								<input type=\"button\" class=\"buttons\" value=\"Search\" onClick=\"location.replace($mylnk);\">
							</td>
						</tr>
						<tr> <td colspan=2 nowrap>
           $txtfilter
           </td>
						</tr>
					</table>
									";
        }

        //export to excell ...
        if ($this->complex_list['export_xls'] == 'y')
        {
          $xls_box = "<input type=button class=buttons value='Export XLS' onClick=\"NewWindow($mylnk+'&_export_xls=y','_xls_".rand(0,10000)."',400,400,'yes')\">";
        }

        $search_box = "
          <table><tr><td>
          <form name='frm2' id='frm2' method='GET' onSubmit=\"location.replace($mylnk);return false;\">

           $txtsearch
           $xls_box
          
          </form></td></tr></table>";
      }

      
      $wsql = '';
      if ($this->get_var('_searchkey') != '')
      {
        //general
        if ($this->complex_list['search_date_range'][$this->get_var('_search_fld')] == '')
        {
          $sprefix = '%';
          $kval = $this->get_var('_searchkey');
          //hanya berlaku untuk yg tipenya integer ...
          if (''.intval($kval)*1 == $kval)
          {
            $sprefix = $this->complex_list['search_prefix'];
          }

          //cek for date
          if (ereg ("^([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $kval, $regs)) 
          {
            $wsql = " AND DATE(".$this->get_var('_search_fld').") = DATE ('$kval')";
                //echo "$regs[3].$regs[2].$regs[1]";
          } 
          else 
          {
						$ispid = explode('.',$this->get_var('_search_fld'));
						if($ispid[1]=='pid')
						{
							$vpid = str_replace('-','',strtolower($this->get_var('_searchkey')));
            	$wsql = " AND LOWER(to_char(".$this->get_var('_search_fld').",'000000')) LIKE '{$sprefix}".$vpid."%'";
						}
						else
            	$wsql = " AND LOWER(".$this->get_var('_search_fld').") LIKE '{$sprefix}".strtolower($this->get_var('_searchkey'))."%'";
          }

        }
        else //search date range
        {
          $sep = ':';
          $searchkey = $this->get_var('_searchkey');
          if (eregi('/',$searchkey) && eregi('-',$searchkey))
          {
            $sep = '-';
          }
          $dates = explode($sep,$searchkey);
          $date1 = $dates[0];$date1 = str_replace('/','-',$date1);
          $test1 = explode('-',$date1);
          $date2 = $dates[1];$date2 = str_replace('/','-',$date2);
          $test2 = explode('-',$date2);
          if (@count($test1)==3 && count($test2)==3)
          {
            $wsql = " AND DATE(".$this->get_var('_search_fld').") BETWEEN DATE('$date1') AND DATE('$date2')";
          }
        }
      }
			
			
      //filter
      if (@count($this->complex_list['filter_fields']) > 0)
      {
        if ($this->get_var('_filter_fld') != '')
        {
          $default_filter = $this->get_var('_filter_fld');
        }
      }
      if ($default_filter != '')
      {
        $filter = explode('@',$default_filter);
        $key = array(
          'eq'=>'=',
          'ne'=>'<>',
          'gt'=>'>',
          'lt'=>'<',
        );

        if ($key[$filter[1]])
        {
          $wsql .= " AND {$filter[0]} {$key[$filter[1]]} {$filter[2]}";
        }
      }


      $this->complex_list['sql'] = str_replace('{OWHERE}',$wsql,$this->complex_list['sql']);
												
      //ORDER
      //$tmpsql = eregi_replace(' ORDER BY ',' ORDER BY ',$this->complex_list['sql']);
      $tmpsql = $this->complex_list['sql'];
      if ($this->get_var('_sortkey') != '')
      {
        if ($this->get_var('_sorttype')=='DESC')
        {
          $sortype = 'DESC';
        }
        else
        {
          $sortype = 'ASC';
        }
        if (eregi('ORDER[[:space:]]BY',$tmpsql))
        {
          $pos1 = strpos($tmpsql,' ORDER BY ');
          $this->complex_list['sql'] = substr($tmpsql,0,$pos1) . " ORDER BY " . $this->get_var('_sortkey') . " $sortype";
        }
        else
        {
          $this->complex_list['sql'] = $tmpsql . " ORDER BY " . $this->get_var('_sortkey') . " $sortype";
        }
      }
      
      //echo "TEST: {$this->complex_list['sql']} :: {$wsql}";

			$pager->row_pkey = $this->complex_list['row_pkey'];

      if ($this->get_var('_export_xls')=='y')
      {
        //no pager
        $this->complex_list['rows'] = -1;
        $pager->rows = $this->complex_list['rows'];

        $this->complex_list['sql'] = str_replace('format_money(','(',$this->complex_list['sql']);
        $this->complex_list['sql'] = str_replace('get_list_status(','get_list_status_simple(',$this->complex_list['sql']);
			  $rs = $db->Execute($this->complex_list['sql']);
      }
      else
      {
        if ($this->complex_list['showPageLinks'] == false) //PAU: mempercepat, ngga 2x query
        {
          $curr = $pager->curr_page-1;
          if ($curr < 0) $curr = 0;
          $x = $pager->rows;
          //$pager->rows = 1;
          $awal = $curr * $pager->rows;
          $limit = $pager->rows;

			    $rs = $db->Execute($this->complex_list['sql'] . " LIMIT $limit OFFSET $awal");
          //hack
          if ($rs->EOF) $rs->_atLastPage = true;
          if ($pager->curr_page <= 0) $rs->_atFirstPage = true;
          if ($rs->RecordCount() < $limit) $rs->_atLastPage = true;
          //echo "<hl>{$pager->curr_page} :: $curr <br>";
          //print_r($rs);
        }
        else
        {
			    $rs = $db->PageExecute($this->complex_list['sql'],$pager->rows,$pager->curr_page);
          //echo "<hl>{$pager->curr_page} :: $curr <br>";
          //print_r($rs);
        }
      }
			
			if ($rs === FALSE) 
      {
        return $base->getMessagePage('gen_complex_list: '.$db->errormsg());
      }

			$page_nav = '';
			$pager->rs =& $rs;
			if ((!$rs->EOF && (!$rs->AtFirstPage() || !$rs->AtLastPage())) && ($this->get_var('_export_xls') != 'y'))
			{
				$GLOBALS['PHP_SELF'] = $base->kcfg['url']."?mod={$this->Q['mod']}&cmd={$this->Q['cmd']}&$addlnk&".MYSID;
				$page_nav = "<center>".str_replace('?pager1','&pager1',$pager->RenderNav())."</center>";
			}

  		$grid = $pager->RenderGrid($app);

      //print xls
      if ($this->get_var('_export_xls')=='y')
      {
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=export_'.rand(0,10000).'.xls');
        
        $tpl = $base->_get_tpl('xls_tpl.html');

        $tpl->assign(array('TITLE' => $this->complex_list['title']));		

        $tpl->Assign('PARAM',$search_title."\r\n<br>\r\n".$filter_title);

				$tpl->assign(array('BODY'=>$grid));

        $tpl->echoParsedPage();
        exit;
      }


      if ($search_box != '')
      {
				$tpl->assign(array('ONE'=>$search_box));
        $tpl->parseConcat();
      }
				
			if ($this->complex_list['add_url'] != '')
      {
				$tpl->assign(array('ONE'=>"<div id=\"fm-submit\"><center><input type=\"button\" class=\"buttons\" value=\"{$this->complex_list['add_title']}\" onClick=\"window.location.replace('{$this->complex_list['add_url']}')\"></center><br></div>"));
        $tpl->parseConcat();
      }

			if ($this->complex_list['showNav'] === true)
      {
				$tpl->assign(array('ONE'=>$page_nav));
        $tpl->parseConcat();
      }

			
			$tpl->assign(array('ONE'=>$grid));
      $tpl->parseConcat();

			if ($this->complex_list['showNav'] === true)
      {
				$tpl->assign(array('ONE'=>$page_nav));
        $tpl->parseConcat();
      }
		
			if ($this->complex_list['add_url'] != '')
      {
				$tpl->assign(array('ONE'=>"<br /><div id=\"fm-submit\"><center><input type=\"button\" class=\"buttons\" value=\"{$this->complex_list['add_title']}\" onClick=\"window.location.replace('{$this->complex_list['add_url']}')\"></center><br></div>"));
        $tpl->parseConcat();
      }

/*			if ($this->complex_list['add_url'] != '')
      {
				$tpl->assign(array('ONE'=>"<br><center><input type=\"button\" class=\"buttons\" value=\"{$this->complex_list['add_title']}\" onClick=\"window.location.replace('{$this->complex_list['add_url']}')\"></center><br>"));
        $tpl->parseConcat();
      }*/

		return $tpl;
	}/*}}}*/

	function gen_simple_form(&$base,&$db)/*{{{*/
	{
		$tpl = $base->_get_tpl($this->simple_form['html']);
		
		if ($this->simple_form['title'] != '')
    {
			$tpl->assign(array('ONE' => $this->simple_form['title']));
      $tpl->parseConcat();
    }

		if ($this->simple_form['msg'] != '')
    {
			$tpl->assign(array('ONE' => "<br><font color=red><strong>".$this->simple_form['msg'].'</strong></font>'));		
      $tpl->parseConcat();
    }

		if (is_array($this->simple_form['topMsg']))
		foreach ($this->simple_form['topMsg'] as $k=>$v)
		{
			$tpl->assign(array('ONE' => str_replace('{SID}',MYSID,str_replace('|','&',$v))));		
      $tpl->parseConcat();
		}
			
		if ($this->simple_form['rs'] == null) //add
		{
			$rs = $base->dbQuery($this->simple_form['sql']);
		}
		else //edit
		{
			$rs = &$this->simple_form['rs'];
		}
		if ($rs===FALSE)
		{
			die("DB ERROR " . $db->errorMsg());
		}
		$ncols = $rs->FieldCount();


		//for check JS
		$js = "
		<script language=\"javascript\">
		function do_submit_form(frm)
		{
		";

		$s = "<center><FORM METHOD=POST ACTION=\"{$this->simple_form['act_url']}\" ENCTYPE=\"multipart/form-data\" name=\"auto_frm\">
		<TABLE bordercolor='#8CACBB' CELLPADDING='3' cellspacing='1' width=\"{$this->simple_form['table_width']}\" id=\"normaltext\" >\n";
		
		for ($i=0; $i < $ncols; $i++) 
		{	
			$field = $rs->FetchField($i);
			if ($this->simple_form['fieldTitle']) $fname = $this->simple_form['fieldTitle'][$i];
			else $fname = htmlspecialchars($field->name);	
			$typearr[$i] = $rs->MetaType($field->type,$field->max_length);
			
			if (strlen($fname)==0) $fname = '&nbsp;';

			$fieldname = $field->name;
			//echo "<b>YES!!!!!! {$fieldname} {$this->simple_form['fieldNotNull'][$fieldname]}</b>";
      if (is_array($this->simple_form['fieldNotNull']))
			foreach ($this->simple_form['fieldNotNull'] as $k=>$v)
			{
        if ($v == $fieldname)
				{
					if (eregi("\\s",$fieldname)) $jsname="'{$fieldname}'";
					else $jsname = "frm.$fieldname";
					
					$jsname = "frm.$fieldname";
				//	print_r($jsname);
					$js .= "if (!checkBlankText({$jsname})) return false;\n";
				}
			}
			
			if ($this->simple_form['fieldType'][$fieldname] == '')
			{
				switch ($typearr[$i])
				{
					case 'X':
						$val = $this->get_var($fieldname,$rs->fields[$fieldname]);
            if ($this->simple_form['read_only'][$fieldname] == '')
							$inp = "<textarea name='{$fieldname}' rows='4' style='width:60%' wrap='physical'>".$val."</textarea>";
            else
  						$inp = "$val";
							
						break;
					case 'I':
					case 'N':
					default:
					 if ($this->simple_form['lookup_sql'][$i] == '')
					 {
            $tlen = strlen($val)+5;
						//print_r($val);
            if ($tlen < 40) $tlen = 40;
						$val = $this->get_var($fieldname,$rs->fields[$fieldname]);
//print_r($rs->fields[$fieldname]);
            if ($this->simple_form['read_only'][$fieldname] == '')
  						$inp = "<input type='text' name='{$fieldname}' class=formfield value=\"$val\" size=\"$tlen\">";
            else
  						$inp = "$val";

					 }
					 else //lookup
					 {
						$val = $this->get_var($fieldname,$rs->fields[$fieldname]);
             //echo "DEBUG: fieldname=$fieldname ($val)";
						$lsql = $this->simple_form['lookup_sql'][$i];
						//$base->db->debug = 1;
						$lrs = $base->dbQuery($lsql);
						$inp = $lrs->getMenu2($fieldname,$val ,true,0,false,'class=formfield');
						//$inp = "<input type='text' name='{$fieldname}' class=textbox value=\"$val\">";
					 }
					 break;
					case 'D':
            //$inp = "<SCRIPT LANGUAGE=\"JavaScript\" SRC=\"images/calendar.js\"></SCRIPT> \n<SCRIPT LANGUAGE=\"JavaScript\" SRC=\"images/calendar.js\"></SCRIPT>";         
            $inp = "";
						$val = $this->get_var($fieldname,$rs->fields[$fieldname]);
            $inp .= "<input type='text' name='{$fieldname}' id='{$fieldname}' class=\"formfield\" value=\"$val\">";
            $inp .= '<img width="16" height="16" border="0" align="top" onclick="return showCalendar(\''.$fieldname.'\', \'y-mm-dd\')" src="images/date_picker.gif"/> <em>Format: yyyy-mm-dd</em>';
					  //$inp .= '<A HREF="javascript:doNothing()" onClick="setDateField(document.auto_frm.'.$fieldname.');top.newWin = window.open(\'templates/calendar.html\',\'cal\',\'dependent=yes,width=210,height=230,screenX=200,screenY=300,titlebar=yes\')"><IMG SRC="images/calendar.gif" BORDER=0></A><font size=1>YYYY-MM-DD</font>';
						break;					 
				}
			}
			else
			{
				$inp = $this->simple_form['fieldType'][$fieldname];
			}
			
      
			$s .= "<TR ".$this->simple_form['tr_attributes'][$i]."><TD align=left class=\"rowB\" width=\"1%\" nowrap=\"nowrap\">$fname</TD><TD align=left class=\"rowA\"> $inp </TD></TR>\n";
		}
		
		foreach ($this->simple_form['pkey'] as $kk=>$vv)
		{
			$s.= "<input type=hidden name='$kk' value='$vv'>\n";
		}
		
		$s .= "</TABLE><br>
						<div id=\"fm-submit\">
						<div align=\"center\">
							<input type='button' value='Save' class='buttons' onClick=\"do_submit_form(auto_frm);\" style=\"width: 80px\"> &nbsp;&nbsp;&nbsp;
							<input type='button' value='Cancel' class='buttons' onClick=\"{$this->simple_form['onClickCancel']}\" style=\"width: 80px\">
		    		</div>
						</div>  
			</form>
		</center>
		
		";
		$js .= "
		  
			if (confirm('Save Data ?')) frm.submit();
		}
		</script>
		";

		$s = $js . $s;
		
		$tpl->assign(array('ONE' => $s));		
    $tpl->parseConcat();
		

		return $tpl;
	}/*}}}*/


}
?>
