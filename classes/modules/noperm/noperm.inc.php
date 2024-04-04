<?php
class noperm extends modules
{
  var $tpl = "";
  var $modname = "Noperm";
  var $errmsg = "";

  //parameter 'base' is a caller class that extends base class
  function noperm(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("noperm: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("noperm: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_not_allow($base)
  {
    $this->tpl = $base->_get_tpl('access_deny.html');
	$this->tpl->assign(array(
		'Akses_Anda_ditolak'=>$base->getLang('akses ditolak'),
		'Anda_Tidak_Memiliki_Otoritas_Untuk_Memasuki_Area_Ini'=>$base->getLang('Anda tidak memiliki otoritas utk memasuki area ini'),
		'Silahkan_Menghubungi'=>$base->getLang('silahkan menghubungi'),
		));
		
  }
  
  function sub_not_allow_register($base)
  {
    $this->tpl = $base->_get_tpl('access_deny_register.html');
	$akses = $this->get_var('akses');
	$status = ($akses=='Close')?'Closed':'Opened';
	$this->tpl->assign(array(
		'Akses_Anda_ditolak'=>$base->getLang('Access Denied'),
		'Anda_Tidak_Memiliki_Otoritas_Untuk_Memasuki_Area_Ini'=>$base->getLang('You Have Not '.$status.' The Register'),
		'Silahkan_Menghubungi'=>$base->getLang('Please '.$akses.' Register'),
		'Open Register'	=> ($akses=='Close')?'Close Register':'Open Register',
		'SID'			=> MYSID,
		));
		
  }

}
?>
