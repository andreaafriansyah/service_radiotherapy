<?php

class Banner extends Modules
{
	var $tpl;

	function Banner(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Banner: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Banner: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	//view banner image
	function sub_view($base)/*{{{*/
	{
		$this->tpl = $base->_get_tpl("menu_katalog_child.htm");
	}/*}}}*/

/*----------[ADMIN]---------------*/

  function sub_menu_admin($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("menu_admin.html");
    $tpl->defineDynamicBlock(array("db_link"));
    //list functions link at admin menu to admins this module
    $this->_register_admin_link($tpl, "banner", array(
        "list_admin" => "List Banner",
        "edit_admin" => "Edit Banner"
        ));
    $this->tpl = $tpl;
    //return $tpl;
  }/*}}}*/

  //function must be registered
  function sub_list_admin($base)
  {
  }
}
?>
