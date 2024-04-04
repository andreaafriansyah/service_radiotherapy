<?php
/**
* @author Luki R <luki@karet.org>
* @last 2005-01-15
* This is where the MAGIC works
* a swiss knife for relative simple pages / modules
* like setup page etc.
* to use it: make a class that extends this.
*/
class autogen extends modules
{
  var $tpl = "";
  var $modname = "Autogen";
  var $pesan = "";

  
	var $msg = '';
	var $mod;
	var $cmd;
	var $modval = array();
	

	function autogen($base, $submenu='')/*{{{*/
	{
		//child classes should set correct var to use here.
    if (!defined("BASE_LOADED")) die("Autogen: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Autogen: no submenu '$submenu' function");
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
    //else die('Controller: Please specify correct param');
  }/*}}}*/

  function sub_header ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $realmod = $this->get_var('realmod');
    loadClass('modules.'.$realmod);
    $x = new $realmod($base,'_dummy');
    if (method_exists($x,'sub_view_module_name'))
    {
      $func = 'sub_view_module_name';
      $x->$func($base);
      $tpl->assign('ONE',$x->tpl,'template');
      $tpl->parseConcat();
    }
    if (method_exists($x,'sub_'.$realmod.'_menu'))
    {
      $func = 'sub_'.$realmod.'_menu';
      $x->$func($base);
      $tpl->assign('ONE',$x->tpl,'template');
      $tpl->parseConcat();
    }
    $tpl->Assign('ONE','');
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_dummy ($base)/*{{{*/
  {
  }/*}}}*/

  
  function sub_preprocess ($base,$mod,$cmd)/*{{{*/
  {
		$sql = "SELECT * FROM app_subautogen WHERE modname='$mod' AND cmdname='$cmd'";
		//echo "$sql";
		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$rs = $base->dbQuery($sql);
		$base->db->SetFetchMode(ADODB_FETCH_BOTH);
		if ($rs->EOF)
		{
      $base->get_message_page('Module init data not found');
			return false;
		}
		while (!$rs->EOF)
		{
			$this->modval[$cmd][$rs->fields['modkey']] = $rs->fields['modval'];
			$rs->moveNext();
		}
		$this->mod =$mod;
		$this->cmd =$cmd;
        
    return true;
  }/*}}}*/
  
	//we add additional filter on url to allow flexible access control
	function sub_process($base)/*{{{*/
	{
		$mod = $this->get_var('tblname');
		$cmd = $this->get_var('cmd','list');
		if ($mod == '')
		{
			return $base->get_message_page('ERROR: Incomplete URL vars.');
		}

    if(!$this->sub_preprocess($base,$mod,$cmd)) return;

    if (method_exists($this,"do_$cmd"))
    {
      $func = "do_$cmd";
      $this->$func($base);
      $tpl = $base->_get_tpl('one_var.html');
      /*
      $realmod = $this->get_var('realmod');
      loadClass('modules.'.$realmod);
      $x = new $realmod($base,'_dummy');
      if (method_exists($x,'sub_view_module_name'))
      {
        $func = 'sub_view_module_name';
        $x->$func($base);
        $tpl->assign('ONE',$x->tpl,'template');
        $tpl->parseConcat();
      }
      if (method_exists($x,'sub_'.$realmod.'_menu'))
      {
        $func = 'sub_'.$realmod.'_menu';
        $x->$func($base);
        $tpl->assign('ONE',$x->tpl,'template');
        $tpl->parseConcat();
      }
      */
      //$tpl->assign('ONE',"<div id=\"main\"><div id=\"contents\">\r\n");
      //$tpl->parseConcat();
      $tpl->assign('ONE',$this->tpl,'template');
      //$tpl->parseConcat();
      //$tpl->assign('ONE',"\r\n</div></div>\r\n");
      $tpl->parseConcat();
      $this->tpl = $tpl;
    }
	}/*}}}*/

	function do_list($base,$showPageLinks=true)/*{{{*/
	{
		//$base->db->debug = true;
		loadClass('complex_page');
		$page = new complex_page();
    $page->complex_list['showPageLinks'] = $showPageLinks;
		$page->complex_list['title'] = $this->get_module_title($base,$this->modval['list']['title']);
		$page->complex_list['msg'] = $this->msg;
		$page->complex_list['sql'] = $this->modval['list']['sql'];

    //export xls
		$page->complex_list['export_xls'] = $this->modval['list']['export_xls'];

    if (isset($this->modval['list']['search_prefix']))
  		$page->complex_list['search_prefix'] = $this->modval['list']['search_prefix'];
		$tmp = array();
		parse_str($this->modval['list']['gridHeader'],$tmp);
		$page->complex_list['gridHeader'] = $tmp['f'];
    //$page->complex_list['gridAttributes'] = 'width="95%" cellpadding="3" cellspacing="1" class="normaltext"';
		if ($this->modval['list']['del_url'] != '')
      $page->complex_list['del_url'] = $this->modval['list']['del_url'].'&'.MYSID;
		if ($this->modval['list']['edit_url'] != '')
      $page->complex_list['edit_url'] = $this->modval['list']['edit_url'].'&'.MYSID;
    if ($this->modval['list']['add_url'] != '')
  		$page->complex_list['add_url'] = $this->modval['list']['add_url'].'&'.MYSID;
		$page->complex_list['add_title'] = $this->modval['list']['add_title'];
		$tmp = array();
		parse_str($this->modval['list']['row_pkey'],$tmp);
		$page->complex_list['row_pkey'] = $tmp['f'];
    
    if ($this->modval['list']['search_fields'] != '')
    {
  		$tmp = array();
	  	parse_str($this->modval['list']['search_fields'],$tmp);
  		$page->complex_list['search_fields'] = $tmp['f'];
    }

    if ($this->modval['list']['search_date_range'] != '')
    {
  		$tmp = array();
	  	parse_str($this->modval['list']['search_date_range'],$tmp);
  		$page->complex_list['search_date_range'] = $tmp['f'];
    }

    if ($this->modval['list']['filter_fields'] != '')
    {
  		$tmp = array();
	  	parse_str($this->modval['list']['filter_fields'],$tmp);
  		$page->complex_list['filter_fields'] = $tmp['f'];
    }

    if ($this->modval['list']['orderby'] != '')
    {
  		$tmp = array();
	  	parse_str($this->modval['list']['orderby'],$tmp);
  		$page->complex_list['pager_attributes']['orderby'] = $tmp['f'];
    }

    if ($this->modval['list']['row_cmds'] != '')
    {
  		$tmp = array();
      $s = str_replace('\&','`',$this->modval['list']['row_cmds']);
	  	parse_str(str_replace('\&','`',$this->modval['list']['row_cmds']),$tmp);
      foreach ($tmp['f'] as $kk=>$vv)
      {
        if (eregi('mod=',$vv)) //probably url ...
        {
          $tmp['f'][$kk] = str_replace('{SID}',MYSID,$tmp['f'][$kk]);
          $tmp['f'][$kk] = str_replace('`','&',stripslashes($tmp['f'][$kk]));
        }
      }
  		$page->complex_list['pager_attributes']['row_cmds'] = $tmp['f'];
    }
    
    if (@intval($this->modval['list']['rows']) > 0)
    {
      $page->complex_list['rows'] = @intval($this->modval['list']['rows']);
    }

    //subtotal column
    if ($this->modval['list']['subtotal_cols'] != '')
    {
  		$tmp = array();
	  	parse_str($this->modval['list']['subtotal_cols'],$tmp);
  		$page->complex_list['pager_attributes']['subtotal_cols'] = $tmp['f'];
    }

    //title subtotal
    if ($this->modval['list']['subtotal_titles'] != '')
    {
  		$tmp = array();
	  	parse_str($this->modval['list']['subtotal_titles'],$tmp);
  		$page->complex_list['pager_attributes']['subtotal_titles'] = $tmp['f'];
    }

    //format_money
    if ($this->modval['list']['format_money_cols'] != '')
    {
  		$tmp = array();
	  	parse_str($this->modval['list']['format_money_cols'],$tmp);
  		$page->complex_list['pager_attributes']['format_money_cols'] = $tmp['f'];
    }

		$this->tpl =& $page->gen_complex_list($base,$base->db);
	}/*}}}*/

	function do_add($base)/*{{{*/
	{
		//$base->db->debug = 1;
		loadClass('complex_page');
		$page = new complex_page();
		$page->simple_form['title'] = $this->get_module_title($base,$this->modval['add']['title']);
		$page->simple_form['msg'] = $this->msg;
		$page->simple_form['sql'] = $this->modval['add']['sql'];
		$page->simple_form['act_url'] = $this->modval['add']['act_url']."&" . MYSID;
		$tmp = array();
		parse_str($this->modval['add']['fieldTitle'],$tmp);
		$page->simple_form['fieldTitle'] = $tmp['f'];
		$tmp = array();
		parse_str($this->modval['add']['fieldNotNull'],$tmp);
		$page->simple_form['fieldNotNull'] = $tmp['f'];
		$tmp = array();
		parse_str($this->modval['add']['lookup_sql'],$tmp);
		if (is_array($tmp['f']))
		foreach($tmp['f'] as $k=>$v)
		{
			$tmp['f'][$k] = stripslashes($v);
		}
		$page->simple_form['lookup_sql'] = $tmp['f'];

		$this->tpl =& $page->gen_simple_form($base,$base->db);
	}/*}}}*/

	function do_act_add($base)/*{{{*/
	{
		//get required data from 'add' params
		$this->fill_keys($base,'add');
		
		//check not null field
		$tmp = array();
		parse_str($this->modval['add']['fieldNotNull'],$tmp);
		if (is_array($tmp['f']))
		{
			foreach ($tmp['f'] as $k=>$v)
			{
				$cek = $this->get_var($v);
				if ($cek == '')
				{
					$this->msg = "Please insert field ".$v;
					$this->P['cmd'] = 'add';
					return $this->do_add($base);
				}
			}
    }
    
    //check uniq field
    $tmp = array();
    parse_str($this->modval['add']['uniqueIndex'],$tmp);
    if (is_array($tmp['f']))
    {

      foreach ($tmp['f'] as $k=>$v)
      {
			
        //uniq bisa single atau gabungan
        if (stristr($v,'|')) //gabungan
        {
          $tmp2 = array();
          $tmp2 = explode('|',$v);
          if (is_array($tmp2))
          {
            $sql = "SELECT COUNT(*) AS jml FROM ".$this->modval['add']['table_name'].
                " WHERE ";
            $mymsg = '';$mymsg2 = '';
            foreach ($tmp2 as $kk=>$vv)
            {
              if ($kk != 0) 
              {
                $sql .= " AND ";
                $mymsg .= ", ";$mymsg2 .= ', ';
              }
              $sql .= "LOWER($vv)=LOWER('".$this->get_var($vv)."')";
              $mymsg .= $vv;$mymsg2 .= $this->get_var($vv);
            }
            $rs = $base->dbQuery($sql);
            if ($rs->fields['jml'] > 0)
            {
              $this->msg = "Data yang sama sudah ada. ".$mymsg." value '".$mymsg2."' already exists.";
              return $this->do_add($base);
            }
          }
        }
        else
        {
          $sql = "SELECT $k FROM ".$this->modval['add']['table_name'].
            " WHERE LOWER($k)=LOWER('".$this->get_var($k)."')";
          $rs = $base->dbQuery($sql);
          if (!$rs->EOF)
          {
            $this->msg = "Data yang sama sudah ada. ".$v." value '".$this->get_var($k)."' already exists.";
            return $this->do_add($base);
          }
        }
      }
    }
	//$base->db->debug = true;
	//die ('berhenti');
		
    $record = array();
		//fill
		$sql = $this->modval['act_add']['sql'];
		$rs = $base->dbQuery($sql);
		$ncols = $rs->FieldCount();		
		for($i=0;$i<$ncols;$i++)
		{
			$field = $rs->FetchField($i);
			$fname = $field->name;
			$gvar  = $this->get_var($fname);
			if ($gvar != '')
			{
				$record[$fname] = $gvar;
			}
		}
		
		$record['create_id'] = $_SESSION['userdata']->pid;
		$record['modify_id'] = $record['create_id'];

		$record['created_id'] = $_SESSION['userdata']->pid;

		$sql = $base->db->getInsertSQL($rs,$record);
		$base->db->beginTrans();
		$rs = $base->dbQuery($sql);
		if ($rs === FALSE)
		{
			$this->msg = "INSERT ERROR " . $base->db->errorMsg();
			$this->P['cmd'] = 'add';
			$base->db->rollbackTrans();
			return $this->do_add($base);
		}
		else
		{
			$base->db->commitTrans();
		}
		
		die("<meta http-equiv='refresh' content='0; url=".KCFG_URL.$this->modval['act_add']['refresh_url']."&".MYSID."'>");
	}/*}}}*/

	function do_del($base)/*{{{*/
	{
	//$base->db->debug= 1;
		//get required data from 'list' params to find pkey
		$this->fill_keys($base,'list');

		$tmp = array();
		parse_str($this->modval['list']['row_pkey'],$tmp);

		$addsql = '';
		if (is_array($tmp['f']))
		{
			foreach ($tmp['f'] as $k=>$v)
			{
				$val = $this->get_var($v);
				if ($val == '')
				{
					$this->msg = 'USER ERROR : Not enough data';
					return $this->do_list($base);
				}
				if ($addsql == '') $addsql = " $v='$val'";
				else $addsql .= " AND $v='$val'";
			}
		}

		$delsql = "DELETE FROM {$this->modval['del']['table_name']} WHERE $addsql";
		$sql = $delsql;
		
		//die($sql);
		$base->db->beginTrans();
		$ok = $base->dbQuery($sql);
		if ($ok == FALSE)
		{
			$base->db->rollbackTrans();
		}
		else
		{
			$base->db->commitTrans();
		}
		die("<meta http-equiv='refresh' content='0; url=".KCFG_URL.$this->modval['del']['refresh_url']."&".MYSID."'>");
	}/*}}}*/

	function do_edit($base,$apkeys='')/*{{{*/
	{
		//$base->db->debug = 1;
		loadClass('complex_page');

		//get required data from 'list' params to find pkey
		$this->fill_keys($base,'list');
		//$pkeys = array();
		$tmp = array();
		$addsql = '';


    if ($apkeys=='')
    {
  		parse_str($this->modval['list']['row_pkey'],$tmp);
    }
    else
    {
	  	parse_str($apkeys,$tmp);
    }

		if (is_array($tmp['f']))
		{
			foreach ($tmp['f'] as $k=>$v)
			{
			
				$val = $this->unhtmlentities($this->get_var($v));
			//	$val = $v;
				if ($val == '')
				{
					$this->msg = 'USER ERROR : ID not sent.';
					return $this->do_list($base);
				}
				if ($addsql == '') $addsql = " $v='$val'";
				else $addsql = " AND $v='$val'";
				
				$pkeys[$v] = $val;
			}
		}

		
		$editsql = $this->modval['edit']['sql'];
		if ($addsql != '') $editsql .= " WHERE $addsql ";
		$sql = $editsql;

		//$base->db->debug = 1;
		$rs = $base->dbQuery($sql);
		if (($rs->EOF) || ($rs == FALSE))
		{
			$this->msg = 'Data not found.';
			return $this->do_list($base);
		}

		$page = new complex_page();
		$page->simple_form['title'] = $this->get_module_title($base,$this->modval['edit']['title']);
		$page->simple_form['msg'] = $this->msg;
		$page->simple_form['sql'] = $this->modval['edit']['sql'];
		$page->simple_form['act_url'] = $this->modval['edit']['act_url']."&" . MYSID;
		$tmp = array();
		parse_str($this->modval['edit']['fieldTitle'],$tmp);
		$page->simple_form['fieldTitle'] = $tmp['f'];
		$tmp = array();
		parse_str($this->modval['edit']['fieldNotNull'],$tmp);
		$page->simple_form['fieldNotNull'] = $tmp['f'];
		$page->simple_form['sql'] = $sql;
		$page->simple_form['rs'] = $rs;
		$page->simple_form['pkey'] = $pkeys;
		$tmp = array();
		parse_str($this->modval['edit']['lookup_sql'],$tmp);
		if (is_array($tmp['f']))
		foreach($tmp['f'] as $k=>$v)
		{
			$tmp['f'][$k] = stripslashes($v);
		}		
		$page->simple_form['lookup_sql'] = $tmp['f'];

		$tmp = array();
		parse_str($this->modval['edit']['topMsg'],$tmp);
		if (is_array($tmp['f']))
		foreach($tmp['f'] as $k=>$v)
		{
			$tmp['f'][$k] = stripslashes($v);
		}		
		$page->simple_form['topMsg'] = $tmp['f'];		
		parse_str($this->modval['edit']['read_only'],$tmp);
		if (is_array($tmp['f']))
		foreach($tmp['f'] as $k=>$v)
		{
			$tmp['f'][$k] = stripslashes($v);
		}		
		$page->simple_form['read_only'] = $tmp['f'];		


	//	$this->tpl =& $page->gen_simple_form($base,$base->db);
	}/*}}}*/

	function do_act_edit($base)/*{{{*/
	{		
		//$base->db->debug = 1;
		//get required data
		$this->fill_keys($base,'edit');
		$this->fill_keys($base,'list');

		//check not null field
		$tmp = array();
		parse_str($this->modval['edit']['fieldNotNull'],$tmp);
		if (is_array($tmp['f']))
		{
			foreach ($tmp['f'] as $k=>$v)
			{
				if ($v == '') continue;
				$cek = $this->get_var($v);
				if ($cek == '')
				{
					$this->msg = "Please insert field ".$v;
					$this->P['cmd'] = 'edit';
					return $this->do_edit($base);
				}
			}
		}

		$record = array();
		//fill
		$editsql = $this->modval['act_edit']['sql'];
		//pkeys
		$tmp = array();
		parse_str($this->modval['list']['row_pkey'],$tmp);
		$addsql = '';
		if (is_array($tmp['f']))
		{
			foreach ($tmp['f'] as $k=>$v)
			{
				$val = $this->get_var($v);
				if ($val == '')
				{
					$this->msg = 'USER ERROR : ID not found.';
					return $this->do_list($base);
				}
				if ($addsql == '') $addsql = " $v='$val'";
				else $addsql = " AND $v='$val'";
			}

      //chcek field unique
      $tmp = array();
      parse_str($this->modval['edit']['uniqueIndex'],$tmp);	  
      if (is_array($tmp['f']))
      {	  	
        foreach ($tmp['f'] as $k=>$v)
        {
          //uniq bisa single atau gabungan
          if (stristr($v,'|')) //gabungan
          {
            $tmp2 = array();
            $tmp2 = explode('|',$v);
            if (is_array($tmp2))
            {
              $sql = "SELECT COUNT(*) AS jml FROM ".$this->modval['edit']['table_name'].
                  " WHERE ";
              $mymsg = '';$mymsg2 = '';
              foreach ($tmp2 as $kk=>$vv)
              {
                if ($kk != 0)
                {
                  $sql .= " AND ";
                  $mymsg .= ", ";$mymsg2 .= ', ';
                }
                $sql .= "LOWER($vv)=LOWER('".$this->get_var($vv)."')";
                $mymsg .= $vv;$mymsg2 .= $this->get_var($vv);
              }
              $sql .= " AND NOT ($addsql)";			  
              $rs = $base->dbQuery($sql);
              if ($rs->fields['jml'] > 0)
              {
                $this->msg = "Data yang sama sudah ada. ".$mymsg." value '".$mymsg2."' already exists.";
                return $this->do_edit($base);
              }
            }
          }
          else
          {


            $sql = "SELECT $k FROM ".$this->modval['edit']['table_name'].
              " WHERE LOWER($k)=LOWER('".$this->get_var($k)."') AND NOT ({$addsql})";
            $rs = $base->dbQuery($sql);
            if (!$rs->EOF)
            {
              $this->msg = $v." value '".$this->get_var($k)."' already exists.";
              return $this->do_edit($base);
            }
          }
        }
      }
    }
		else //error, need pkey
		{
					$this->msg = 'APP ERROR : PK ID required.';
					return $this->do_list($base);
		}
		
		if ($addsql != '') $sql = $editsql ." WHERE $addsql";
		else $sql = $editsql;
		
		$rs = $base->dbQuery($sql);
		if ($rs->EOF || $rs == FALSE)
		{
					$this->msg = 'USER ERROR : Data Not Found.';
					return $this->do_list($base);
		}

		$ncols = $rs->FieldCount();		
		for($i=0;$i<$ncols;$i++)
		{
			$field = $rs->FetchField($i);
			$fname = $field->name;
			$gvar  = $this->get_var($fname);
			if ($gvar != '')
			{
				$record[$fname] = $gvar;
			}
			elseif (isset($this->P[$fname]))
			{
				$record[$fname] = null;
			}
		}
		
		$record['modify_id'] = $_SESSION['userdata']->pid;
		$record['modify_time'] = date('Y-m-d H:i:s');

		$record['modified_id'] = $_SESSION['userdata']->pid;
		$record['modified_date'] = date('Y-m-d H:i:s');
		
		@define('ADODB_FORCE_NULLS',1);
		$sql = $base->db->getUpdateSQL($rs,$record);
		//die($sql);
		if ($sql != '')
		{
			$base->db->beginTrans();
			$rs = $base->dbQuery($sql);
			if ($rs === FALSE)
			{
				$this->msg = "UPDATE " . $base->db->errorMsg();
				$base->db->rollbackTrans();
				return $this->do_edit($base);
			}
			else
			{
				$base->db->commitTrans();
			}
		}
		
		die("<meta http-equiv='refresh' content='0; url=".KCFG_URL.$this->modval['act_edit']['refresh_url']."&".MYSID."'>");
	}/*}}}*/


//=====================================================================

	function fill_keys($base,$cmdname)/*{{{*/
	{
		$sql = "SELECT * FROM app_subautogen WHERE modname='{$this->mod}' AND cmdname='$cmdname'";
		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$rs = $base->dbQuery($sql);
		$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);
		while (!$rs->EOF)
		{
			$this->modval[$cmdname][$rs->fields['modkey']] = $rs->fields['modval'];
			$rs->moveNext();
		}
	}/*}}}*/

  function unhtmlentities($string) /*{{{*/
  {
      // replace numeric entities
      $string = preg_replace('~&#x([0-9a-f]+);~ei', 'chr(hexdec("\\1"))', $string);
      $string = preg_replace('~&#([0-9]+);~e', 'chr(\\1)', $string);
      // replace literal entities
      $trans_tbl = get_html_translation_table(HTML_ENTITIES);
      $trans_tbl = array_flip($trans_tbl);
      return strtr($string, $trans_tbl);
  }/*}}}*/
}
?>
