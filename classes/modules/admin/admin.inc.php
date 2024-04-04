<?
LoadClass("parseconfig");
LoadClass("treelayout");
LoadClass("modules.user");

class Admin extends Modules
{
  var $tpl;

  function Admin(&$base,$submenu="")/*{{{*/
  {
		if (!defined("BASE_LOADED")) die("Admin: base class not loaded");
		if (!defined("KCFG_LOADED")) htmldie("Admin: config not loaded");

		$this->Modules();

		if (($this->sub_authenticate_user($base) == FALSE) && ($submenu != 'login'))
		{
			die("<meta http-equiv='refresh' content='0; url={$base->kcfg['adminpage']}?mod=admin_login'>");
		}

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Admin: no submenu function ".htmlentities($submenu));
    return $this;
  }/*}}}*/

	/** check authentication 
		* @return boolean
	*/
	function sub_authenticate_user($base)/*{{{*/
	{
		$user = new User($base,'_dummy');
		$tipe = $user->sub_getusertype($base);
		if ($tipe == 'anggota' || $tipe == '')
		{
			return false;
		}
		return true;
	}/*}}}*/

	//TODO: admin level
	function sub_login($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("admin_login.html");
		$tpl->echoParsedPage();
		exit;
		//$this->tpl = $tpl;
	}/*}}}*/

	/** List admin user */
	function sub_list_user_admin($base)/*{{{*/
	{
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/admin/admin.xml.php");
    $this->tpl = $x->_doview("view",FALSE,"mod=admin&submod=admin&sub=edit_admin_user",array('submod'=>'admin'));
	}/*}}}*/

	/** edit admin user */
	function sub_edit_admin_user($base)/*{{{*/
	{
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/admin/admin.xml.php");
    $this->tpl = $x->_doedit("edit",FALSE,"mod=admin&submod=admin&sub=act_edit_admin");
	}/*}}}*/

	/** act edit admin */
	function sub_act_edit_admin($base)/*{{{*/
	{
    LoadClass("base.autoweb");
    $x = new Autoweb;
		$x->xadd = array('submod'=>'admin');
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/admin/admin.xml.php");
    $this->tpl = $x->_dosave("saveedit",FALSE);
		if ($this->P['chpass'][0] == 1)
		{
			$pass = $this->P['Pwd'];
			$sql = "UPDATE {$base->kcfg['table']['member']} SET Pwd=PASSWORD('$pass') WHERE ID='{$this->P['ID']}'";
			$base->dbquery($sql);
		}
	}/*}}}*/

	/** delete user admin */
  function sub_delete_admin_user($base)/*{{{*/
  {
		if ($this->Q['no'] == $_SESSION['userid'])
		{
			$this->tpl = $base->_get_tpl("one_var.html");
			$this->tpl->assign("ONE","Can not delete current user","literal");
			return;
		}
    $tpe = $base->_get_tpl("autoweb_edit.html");
    $td = $base->_get_tpl("autoweb_td_edit.html");
    $tpe->defineDynamicBlock(array("tr1"));
    $tpe->assign(array(
          "PAGETITLE"   => "Delete User Confirmation",
          "MODN"        => "admin",
          "ACT"         => "act_del_admin_user",
          "SCMD"        => "",
          "THDR"        => "Are you sure to delete this user ?"));
    $this->_add_form_field($base,$tpe,"tr1","td","Option: <input type=hidden name=idno value={$this->Q['no']}>","<input type=checkbox name=confirm>Set this to delete");
    $this->tpl = $tpe;
  }/*}}}*/

	/** act delete admin user */
	function sub_act_del_admin_user($base)/*{{{*/
	{
    $this->tpl = $base->_get_tpl("one_var.html");
    $sql = "SELECT * FROM {$base->kcfg['table']['member']} WHERE ID='{$this->P['idno']}'";
    $rs = $base->dbquery($sql);
    if ($rs->fields['ID'] == "") $base->htmldie("No data");
    if (isset($this->P['confirm']))
    {
      $sql = "DELETE FROM {$base->kcfg['table']['member']} WHERE ID='{$rs->fields['ID']}'";
      $base->dbquery($sql);
      $this->tpl->assign("ONE","Delete succeed!","literal");
    }
    else
    {
      $this->tpl->assign("ONE","Delete canceled.","literal");
    }
	}/*}}}*/

	//view each module's admin menu
	function sub_view_modules_menu(&$base)/*{{{*/
	{
		$tpl = $base->_get_tpl("admin_menu_menu.html");
		$tpl->defineDynamicBlock(array("mods"));
		
		$cfg = new ParseConfig($base);
		$cfg->getcfg("module_config",array("modules"));
		//print_r($cfg->xattr);exit;

		$this->_get_module_menu($base,$tpl,"admin","");
		foreach ($cfg->xattr['modules']['module'] as $k=>$v)
		{
			$this->_get_module_menu($base,$tpl,$k,$v);
/*
			LoadClass("modules.{$k}");
			$cl = new $k($base,"menu_admin");
			$cl->tpl->assign("MODNAME",strtoupper($k),"literal");
			$tpl->assignDynamic("mods","MOD",$cl->tpl,"template");
			$tpl->parseConcatDynamic("mods");
*/
		}
		$this->tpl = $tpl;
	}/*}}}*/

	//main page workspace
	function sub_main(&$base)/*{{{*/
	{
		//sub module name
		$clname = $this->Q['submod'];

		$tpl = $base->_get_tpl("admin_main.html");

		//left admin menu
		$this->sub_view_modules_menu($base);
		$tpl->assign('MODULES_ADMIN_MENU',$this->tpl,'template');
		
		if ($clname != "")
		{
			if (!$this->_check_userlevel($base,$clname))
			{
				$tpl->assign('ISI','<br><br><b>'.$base->getLang('Maaf, user level Anda tidak mendapat akses ke fungsi ini.').'</b>');
			}
			else
			{
				LoadClass("modules.$clname");
				$cl = new $clname($base, $this->Q['sub']);
				$cl->tpl->assign("MODNAME",strtoupper($k),"literal");
				$tpl->assign('ISI',$cl->tpl,'template');
			}
		}
		else
		{
			$tpl->assign('ISI',"<br>Welcome.<br>Please choose menu on the left<br>");
		}
		$this->tpl = $tpl;
	}/*}}}*/

	/** add admin user */
  function sub_add_admin($base)/*{{{*/
  {
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/admin/admin.xml.php");
    $this->tpl = $x->_doplus("plus_adminuser",FALSE);
  }/*}}}*/

	/** act add admin user */
	function sub_act_add_admin_user($base)/*{{{*/
	{
		if ($this->P['Pwd'] != $this->P['Pwd2'])
		{
			$this->tpl = $base->_get_tpl("one_var.html");
			return $this->_return_error("password did not match");
		}
    LoadClass("base.autoweb");
    $x = new Autoweb;
		$x->xadd = array('submod'=>'admin');
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/admin/admin.xml.php");
		$x->Q['subcmd'] = 'list_user_admin';
    $this->tpl = $x->_doadd_("add_save_adminuser",FALSE);
		$lid = $base->db->Insert_ID();
		$sql = "UPDATE {$base->kcfg['table']['member']} SET Pwd=PASSWORD('{$this->P['Pwd']}') WHERE ID=$lid";
		$base->dbQuery($sql);
	}/*}}}*/


	/** edit current user */
	function sub_myinfo($base)/*{{{*/
	{
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/admin/admin.xml.php");
		$x->Q['ID'] = $_SESSION['userid'];
    $this->tpl = $x->_doedit("edit_current",FALSE,"mod=admin&submod=admin&sub=act_myinfo");
	}/*}}}*/

	/** act edit myinfo */
	function sub_act_myinfo($base)/*{{{*/
	{
		if ($this->P['chpass'][0] == 1)
		{
			//check old pass
			$sql = "SELECT ID FROM {$base->kcfg['table']['member']} WHERE ID={$_SESSION['userid']} AND Pwd=PASSWORD('{$this->P['oPwd']}')";
			$id = $base->dbGetOne($sql);
			if (($id=='') || ($id != $_SESSION['userid']))
			{
				$this->tpl = $base->_get_tpl("one_var.html");
				$this->_return_error('<br><br><b>Old password did not match!!');
				return;
			}
			$pass = $this->P['Pwd'];
			$sql = "UPDATE {$base->kcfg['table']['member']} SET Pwd=PASSWORD('$pass') WHERE ID='{$_SESSION['userid']}'";
			$base->dbquery($sql);
		}

    LoadClass("base.autoweb");
    $x = new Autoweb;
		$x->xadd = array('submod'=>'admin');
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/admin/admin.xml.php");
		$x->P['ID'] = $_SESSION['userid'];
		$x->Q['subcmd'] = 'myinfo';
    $this->tpl = $x->_dosave("act_myinfo",FALSE);
	}/*}}}*/


/** logout */
	function sub_logout_admin($base)/*{{{*/
	{
		$_SESSION['idno'] = "";
		$_SESSION['pass'] = "";
		session_destroy();
		die("<meta http-equiv='refresh' content='0; url={$base->kcfg['adminpage']}'>");
	}/*}}}*/

	/** register admin menu here */
  function sub_menu_admin($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("admin_menu.html");
    $tpl->defineDynamicBlock(array("db_link"));
    //list functions link at admin menu to admins this module
    $this->_register_admin_link($tpl, "admin", array(
        "message" => "Admin Messages",
        "list_user_admin" => "List Admin",
        "add_admin" => "Add Admin",
        "myinfo" => "My Info",
        "logout_admin" => "Logout"
        ));
		//$strselect = $this->_generate_layout_select($base);
		//$this->_register_admin_special_menu($tpl, "admin",$strselect);
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_del_message($base)/*{{{*/
  {
    $tpe = $base->_get_tpl("autoweb_edit.html");
    $td = $base->_get_tpl("autoweb_td_edit.html");
    $tpe->defineDynamicBlock(array("tr1"));
    $tpe->assign(array(
          "PAGETITLE"   => "Delete Admin's Message Confirmation",
          "MODN"        => "admin",
          "ACT"         => "act_del_message",
          "SCMD"        => "",
          "THDR"        => "Are you sure to delete this message ?"));
    $this->_add_form_field($base,$tpe,"tr1","td","Option: <input type=hidden name=msid value={$this->Q['no']}>","<input type=checkbox name=confirm>Set this to delete");
    $this->tpl = $tpe;
  }/*}}}*/

  function sub_act_del_message($base)/*{{{*/
  {
    $this->tpl = $base->_get_tpl("one_var.html");
    $sql = "SELECT * FROM {$base->kcfg['table']['adm_notify']} WHERE msid='{$this->P['msid']}'";
    $rs = $base->dbquery($sql);
    if ($rs->fields['msid'] == "") $base->htmldie("No data");
    if (isset($this->P['confirm']))
    {
      $sql = "DELETE FROM {$base->kcfg['table']['adm_notify']} WHERE msid='{$rs->fields['msid']}'";
      $base->dbquery($sql);
      $this->tpl->assign("ONE","Delete succeed!","literal");
    }
    else
    {
      $this->tpl->assign("ONE","Delete canceled.","literal");
    }
  }/*}}}*/

  function sub_add_message($base)/*{{{*/
  {
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/admin/admin.xml.php");
    $this->tpl = $x->_doplus("plus",FALSE);

  }/*}}}*/

  function sub_act_add($base)/*{{{*/
  {
		$this->tpl = $base->_get_tpl("one_var.html");
		$this->P['isi'] = nl2br($this->P['isi']);
		$sql = "INSERT INTO {$base->kcfg['table']['adm_notify']} (nama,email,isi,last) VALUES ('{$this->P['nama']}','{$this->P['email']}','{$this->P['isi']}',NOW())";
		$base->dbquery($sql);
		$this->tpl->assign("ONE","Message added!","literal");
  }/*}}}*/

	/** message to/from admin */
	function sub_message($base)/*{{{*/
	{
		global $PHP_SELF;
		$tpl = $base->_get_tpl("table.html");
		$sql = "SELECT * FROM {$base->kcfg['table']['adm_notify']}";
		$rs = $base->dbquery($sql);
		$rs->MoveLast();
		if ($rs->fields['nama'] != "")
		{
			$str = "<p><br>[<a href=$PHP_SELF?mod=admin&submod=admin&sub=add_message>Add New</a>] &nbsp;&nbsp; [<a href=$PHP_SELF?mod=admin&submod=admin&sub=del_message&no={$rs->fields['msid']}>Delete</a>]";
			$tpl->assign(array(
				"TANGGAL"    => $rs->fields['last'],
				"MAILTO"     => $rs->fields['email'],
				"OLEH"       => $rs->fields['nama'],
				"ISI"        => htmlentities($rs->fields['isi']) . $str));
		}
		else
		{
			$str = "<p><br>[<a href=$PHP_SELF?mod=admin&submod=admin&&sub=add_message>Add New</a>]";
			$base->_clearkey($tpl,array("TANGGAL","MAILTO","OLEH","ISI"));
			$tpl->assign(array( "ISI" => $str));
		}
		$this->tpl = $tpl;
	}/*}}}*/

	/** set layout */
	function sub_setlayout($base)/*{{{*/
	{
		global $PHP_SELF;
		$this->tpl = $base->_get_tpl("one_var.html");
		$this->tpl->assign("ONE","<b>Set Web Layout</b><form action=$PHP_SELF?mod=admin&submod=admin&sub=dotree enctype=multipart/form-data>","literal");
		$this->tpl->parseconcat("ONE");
		$lname = $this->P['lname'];
		if ($lname == "")
		{
			$lname = $this->Q['lname'];
			if ($lname == "")
				return $this->_return_error("insufficient input data");
		}
		$lname = str_replace(".","",$lname);
		$sql = "SELECT data FROM {$base->kcfg['table']['configs']} WHERE confname='layout:$lname.xml'";
		$str = $base->dbGetOne($sql);
		if ($str == "")
		{
			$str = @implode("",file(KCFG_LAYOUTDIR . "$lname.xml"));
		}
		if ($str == "") die("nodata");
		$tree = new TreeLayout($base,$str,"string","lname=$lname",$this->Q['x']);
		$tree->parse();
		$this->tpl->assign("ONE",$tree->tree . "<input type=submit name=preview value=PREVIEW><input type=submit name=save value=SAVE></form>","literal");
		$this->tpl->parseconcat("ONE");
	}/*}}}*/

/*========[PRIVATE]==========*/

	function _get_module_menu(&$base,&$tpl,$k,$v)/*{{{*/
	{
			$modname = strtoupper($k);
      LoadClass("modules.{$k}");
      $cl = new $k($base,"menu_admin");
			if ($cl->modname != "") $modname = $cl->modname;
      $cl->tpl->assign("MODNAME",$modname,"literal");
      $tpl->assignDynamic("mods","MOD",$cl->tpl,"template");
      $tpl->parseConcatDynamic("mods");
	}/*}}}*/

  function _add_form_field($base,&$tpl,$dname,$param,$value1,$value2)/*{{{*/
  {
    $tp = $base->_get_tpl("autoweb_td_edit.html");
    $tp->assign(array(
          "TBDY_Q"  => $value1,
          "TBDY_A"  => $value2));
    $tpl->assignDynamic($dname,$param,$tp,"template");
    $tpl->parseConcatDynamic($dname);
  }/*}}}*/

	//TODO: get layout list from ?
  function _generate_layout_select($base)/*{{{*/
  {
    global $PHP_SELF;
    $str = "<form menthod=post action=$PHP_SELF?mod=admin&submod=admin&sub=setlayout enctype=multipart/form-data>Select Layout:<br>
			<select name=lname>
				<option value=mainpage>Main Page</option>
				<option value=detail>Detail Page</option>
			</select>
      ";
		/*
    $sql = "SELECT cat,type FROM {$base->kcfg['table']['forum_cat']}";
    $rs = $base->dbquery($sql);
    $str .= $rs->getMenu2("ftype",$rs->fields['cat'],false);
		*/
    $str .= "
      <input type=submit value='Set Layout'>
      </form>";
    return $str;
  }/*}}}*/

	function _return_error($str="")/*{{{*/
	{
		$this->tpl->assign("ONE"," $str", "literal");
	}/*}}}*/

	/** check user level 
	 * @return true if allowed
	 * 'admin' = all
	 * 'program' = all except admin module
	 * 'operator' = only songrequest module
	*/
	function _check_userlevel($base,$submod)
	{
		//get current user level
		$user = new User($base,'_dummy');
		$tipe = $user->sub_getusertype($base);

		//select available admin modules
		$cfg = new ParseConfig($base);
		$cfg->getcfg("module_config",array("modules"));
		
		$modul = strtolower($submod);
		foreach ($cfg->xattr['modules']['module'] as $k=>$v)
		{
			if (($modul == 'admin') && 
				(($this->Q['sub'] == 'logout_admin') || 
				 ($this->Q['sub'] == 'myinfo') ||
				 ($this->Q['sub'] == 'act_myinfo'))) return true;
			if ($tipe == 'admin') return true;
			if (($tipe == 'operator') && ($modul != 'songrequest') && ($module != 'user')) return false;
			if (($tipe == 'program') && ($modul == 'admin')) return false;
		}
		return true;
	}
}
?>
