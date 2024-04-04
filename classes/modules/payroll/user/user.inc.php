<?php
/**
 * Luki R <luki@terakorp.com>
*/
loadClass('navbar.teranavbar');
loadClass("modules.calendar");

class User extends Modules
{
	var $tpl        = "";
  var $permission = array();
  var $group      = array();
  var $group_permission = array();
  var $pid        = -1;
  var $is_admin   = 'f';
  var $login_id   = -1;
  var $login_name = "";
  var $real_name = "";
	
	//parameter 'base' is a caller class that extends base class
	function User(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("User: base class not loaded");

    //run parent's constructor
    $this->Modules();
    //register blocks
    $this->register_block(array("block","detail"));

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("User: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

  function sub_auth($base)/*{{{*/
  {
    //TODO: fix this ....
    /*$this->tpl = $base->_get_tpl('top_menu.html');
		$this->tpl->assign('SID',MYSID);*/
    //return;
    if (!is_object($_SESSION['userdata'])) //not login
    {
			die("please wait ...<script language='javascript'>window.location.replace('{$base->kcfg['url']}?mod=payroll_mainlogin&".MYSID."');</script>");
    }

   /* if ($_SESSION['userdata']->is_admin == 'f')
    {
      if (!$this->check_perm($base))
      {
			  die("please wait ...<script language='javascript'>window.location.replace('?mod=payroll_noperm&".MYSID."');</script>");
      }
    }*/

  }/*}}}*/

	function sub_auth_perm($base){/*{{{*/
		$this->sub_auth($base);
    if ($_SESSION['userdata']->is_admin == 'f' || $_SESSION['userdata']->is_admin == 's')
    {
      if (!$this->check_perm($base))
      {
			  die("<script language='javascript'>window.location.replace('?mod=payroll_noperm&".MYSID."');</script>");
      }
    }
	}/*}}}*/

	function sub_menu($base){/*{{{*/
    $this->tpl = $base->_get_tpl('top_menu.html');
		$this->tpl->assign('SID',MYSID);
	}/*}}}*/

	/** user login block */
  function sub_login($base)/*{{{*/
  {
    if ($this->P['dologin'] != '')
    {
      if ($this->_do_login($base) == true)
      {
				// PERTAMA KALI USER MASUK, CHECK SETTINGAN HARI LIBUR, UNTUK MEN-CHEK APAKAH HARI LIBUR SUDAH DI-CHECK ATO BELOM
				$calendar = new Calendar($base, "controller");
				$calendar->assignSabtuMinggu($base);
			  die("<meta http-equiv='refresh' content='0; url={$base->kcfg['url']}?".MYSID."'>");
      }
      else
      {
        $msg = $base->getlang('Login Failed.');
      }
    }
    
    $this->tpl = $base->_get_tpl('login.html');
    $this->tpl->assign(array(
      'SID'    => MYSID,
      'MSG'    => $msg,
    ));
    return;
    /*
    $this->tpl->assign('PLEASE_LOGIN',$base->getlang('Please login.'));
    $this->tpl->assign('MOD',$this->Q['mod']);
    $this->tpl->assign('SUBMOD',$this->Q['submod']);
    */
  }/*}}}*/

  function sub_logout($base)/*{{{*/
  {
			$_SESSION['userdata'] = '';
			$_SESSION['language'] = '';
			unset($_SESSION['userdata']);
			unset($_SESSION['language']);
			session_destroy();
			die("please wait ...<script language='javascript'>window.location.replace('{$base->kcfg['url']}');</script>");
  }/*}}}*/

  function sub_noperm($base)/*{{{*/
  {
    $this->tpl = $base->_get_tpl('noperm.html');
  }/*}}}*/




	//get user data (array), identik dengan row di db table member
	function get_userdata($base,$user_id)/*{{{*/
	{
		$sql = "SELECT * FROM {$base->kcfg['table']['web_users']} WHERE user_id='$user_id'";
		$rs = $base->dbquery($sql);
		if ($rs->fields['user_id'] == '') return array();
		else
		{
			return $rs->fields;
		}
	}/*}}}*/


	//private, act dari login page
	function _do_login($base)/*{{{*/
	{
		if ($this->P['username'] == '' || $this->P['password'] == '')
    {
      return false;
    }
		$sql = "SELECT a.* FROM users a WHERE a.login_name='{$this->P['username']}' AND a.login_pass='".md5("{$this->P['password']}") ."'";
		$rs = $base->dbquery($sql);
		if (($rs->fields['login_id'] == ''))
		{
			return false;
		}
		else
		{
      $this->login_id = $rs->fields['login_id'];
      $this->login_name = $rs->fields['login_name'];
      $this->is_admin   = $rs->fields['is_admin'];

      $_SESSION['userdata'] = $this;
      $_SESSION['language'] = $this->P['language'];
		  return true;
		}
	}/*}}}*/


  function check_perm($base)
  {
    if ($_SESSION['userdata']->is_admin == 't') return true;
		else	return false;
    /*$modname = $this->get_var('mod');
    if (eregi('admin',$modname)) return false;
    $cmdname = $this->get_var('cmd');
    if (eregi('add',$cmdname)) return false;
    if (eregi('edit',$cmdname)) return false;
    if (eregi('del',$cmdname)) return false;
    return true;*/
		
  }

}

?>
