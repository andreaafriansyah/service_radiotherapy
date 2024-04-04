<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class setupuser extends Payroll {
	var $tpl = "";
	var $modname = "setupuser";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function setupuser(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("setupuser: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("setupuser: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
	*  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if(method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else return $this->sub_list_setupuser($base);
	}/*}}}*/
	
	function sub_list_setupuser($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_listuser.html");
		
		$sql = "select * from users order by login_id";
		//$rs = $base->db->Execute($sql);
		$tpl->assign(array(
		  'TITLE'  => $base->getLang('List User'),
			'USERNAME' => $base->getLang('User Name'),
			'STATUS' => $base->getLang('Status'),
			'COMMAND' => $base->getLang('Command'),
			));

		$p = new TeraNavbar($base);
		$p->build_geturl();
		$rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
		$links = $p->getlinks("all", "on");
		$l = "";

		$rss = $base->db->Execute($sql);
		$count_row	= $rss->RecordCount();

		if($count_row > $base->kcfg['maxnum']){
			for ($y = 0; $y < count($links); $y++){
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);	
		}else{
			$tpl->assign('PREVNEXT','');
		}
		
		$tpl->defineDynamicBlock("row");
		if($rs->RecordCount() <= 0){
			$tpl->assign("row", "");
		}else{
			while(!$rs->EOF){
				$username = $rs->fields['login_name'];
				//$is_admin = $rs->fields['is_admin'];
				if($rs->fields['is_admin']=='t') $is_admin = "Administrator";
				if($rs->fields['is_admin']=='f') $is_admin = "Regular User";
				if($rs->fields['is_admin']=='s') $is_admin = "Supervisor";
				$tpl->assignDynamic("row", array(
					'VUSERNAME'	=> $username,
					//'VADMIN'		=> $is_admin=='t'?"Yes":"No",
					'VADMIN'		=> $is_admin,
				));
				$tpl->parseConcatDynamic("row");
				$rs->MoveNext();
			}
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_adduser($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_adduser.html");
		$is_admin_menuitem = "
		<option value=\"\"></option>\n
		<option value=\"t\">Administrator</option>\n
		<option value=\"f\">Regular user</option>\n
		<option value=\"s\">Supervisor</option>";
		$tpl->assign(array(
			'MESSAGE'						=> "",
			'VUSERNAME'					=> "",
			'VPASSWORD'					=> "",
			'VCONF_PASSWORD'		=> "",
			'IS_ADMIN_MENUITEM'	=> $is_admin_menuitem,
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_adduser($base){/*{{{*/
		$username = trim($this->get_var("username"));
		$password = $this->get_var("password");
		$conf_password = $this->get_var("conf_password");
		$is_admin = $this->get_var("is_admin");
		if($is_admin == "t"){
			$is_admin_select = "selected";
		}elseif($is_admin == "f"){
			$is_admin_no_select = "selected";
		}elseif($is_admin == "s"){
			$is_supervisor_select = "selected";
		}
		
		if($base->dbGetOne("select login_name from users where login_name='$username'")){	// user exist
			$tpl = $base->_get_tpl("payroll_adduser.html");
			$is_admin_menuitem = "
			<option value=\"\"></option>\n
			<option value=\"t\" $is_admin_select>Administrator</option>\n
			<option value=\"f\" $is_admin_no_select>Regular user</option>\n
			<option value=\"s\" $is_supervisor_select>Supervisor</option>";
			$tpl->assign(array(
				'MESSAGE'						=> "The User Name You've entered is already exist",
				'VUSERNAME'					=> $username,
				'VPASSWORD'					=> $password,
				'VCONF_PASSWORD'		=> $conf_password,
				'IS_ADMIN_MENUITEM'	=> $is_admin_menuitem,
			));
			$this->tpl = $tpl;
		}else{
			$password = md5($password);
			$sql = "insert into users(login_name, login_pass, is_admin) values('$username', '$password', '$is_admin')";
			$base->db->Execute($sql);
			$this->tpl = $base->getMessagePage("<script language=\"JavaScript\">window.alert(\"User has been saved\");window.close();window.opener.location=\"?mod=payroll_setupuser\"</script>");
		}
	}/*}}}*/
	
	function sub_edituser($base){/*{{{*/
		$username = $this->get_var("username");
		$is_admin = $base->dbGetOne("select is_admin from users where login_name='$username'");
		if($is_admin == "t"){
      $is_admin_select = "selected";
    }elseif($is_admin == "f"){
      $is_admin_no_select = "selected";
    }elseif($is_admin == "s"){
      $is_supervisor_select = "selected";
    }	
		$is_admin_menuitem = "
		<option value=\"\"></option>\n
      <option value=\"t\" $is_admin_select>Administrator</option>\n
      <option value=\"f\" $is_admin_no_select>Regular user</option>\n
      <option value=\"s\" $is_supervisor_select>Supervisor</option>";
		$tpl = $base->_get_tpl("payroll_edituser.html");
		$tpl->assign(array(
			'VUSERNAME'		=> $username,
			'IS_ADMIN_MENUITEM'	=> $is_admin_menuitem,
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_edituser($base){/*{{{*/
		$username = $this->get_var("username");
		$is_admin = $this->get_var("is_admin");
		$sql = "update users set is_admin='$is_admin' where login_name='$username'";
		$base->db->Execute($sql);
		$this->tpl = $base->getMessagePage("<script language=\"JavaScript\">window.alert(\"User Status has been saved\");window.opener.location=\"?mod=payroll_setupuser\"; window.close();</script>");
	}/*}}}*/
	
	function sub_changepassword($base){/*{{{*/
		$username = $this->get_var("username");
		$tpl = $base->_get_tpl("payroll_editpassword.html");
		$tpl->assign(array(
			'MESSAGE'					=> "",
			'VCURR_USERNAME'	=> $username,
			'VUSERNAME'				=> $username,
			'VCURR_PASSWORD'	=> "",
			'VPASSWORD'				=> "",
			'VCONF_PASSWORD'	=> "",
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_changepassword($base){/*{{{*/
		$curr_username = $this->get_var("curr_username");
		$curr_password = $this->get_var("curr_password");
		$username = $this->get_var("username");
		$password = $this->get_var("password");
		$conf_password = $this->get_var("confpassword");
		
		$real_password = $base->dbGetOne("select login_pass from users where login_name='$curr_username'");
		//echo	"real password = $real_password";
		if($real_password != md5($curr_password)){
			$message = "The Current Password You've Entered is Incorrect";
			echo	"<script language=\"JavaScript\">window.alert(\"$message\");</script>";
			$tpl = $base->_get_tpl("payroll_editpassword.html");
			$tpl->assign(array(
				'MESSAGE'					=> $message,
				'VCURR_USERNAME'	=> $curr_username,
				'VUSERNAME'				=> $username,
				'VCURR_PASSWORD'	=> "",
				'VPASSWORD'				=> $password,
				'VCONF_PASSWORD'	=> $conf_password,
			));
			$this->tpl = $tpl;
		}else{
			$sql = "update users set login_name='$username', login_pass='".md5($password)."' where login_name='$curr_username'";
			$base->db->Execute($sql);
			$this->tpl = $base->getMessagePage("<script language=\"JavaScript\">window.alert(\"User Has Been Change\");window.close();window.opener.location=\"?mod=payroll_setupuser\"</script>");
		}
	}/*}}}*/
}
?>
