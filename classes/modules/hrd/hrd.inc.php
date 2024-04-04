<?php
// $Id: masterdata_admin.inc.php, v 1.1 2004/09/17 11:32:18 firman Exp $

/**
 * Load TeraNavbar for paging.
 */
loadClass('navbar.teranavbar');

/**
 * Load DateParse for date parsing.
 */
loadClass('dateparse');

/**
 * Class for handling user access management.
 *
 * @author Luki R <luki@terakorp.com>
 * @package Modules
 */
class hrd extends Modules
{
    // {{{ Properties

    /**
     * An instance of TeraTemplate object.
     *
     * @var object
     * @access protected
     */
    var $tpl     = "";

    /**
     * Formal module name.
     *
     * @var string
     * @access protected
     */
    var $modname = "Admin Aplikasi";

    /**
     * Error message.
     *
     * @var string
     * @access protected
     */
    var $errmsg  = "";

    // }}}
    // {{{ Constructor

    /**
     * Constructor.
     *
     * @param object $base An instance of Base object family.
     * @param string $submenu Submenu to be call.
     *
     * @access public
     */
 function hrd(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("masterdata: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("masterdata: no submenu '$submenu' function");
    return $this;
  }
  
	function callMethod(&$base, $submenu, $modsname = '')
	{
        if ($submenu === null || empty($submenu)) {
            return;
        }

        $function = 'sub_'. $submenu;
        if (method_exists($this, $function)) {
            $this->$function($base);
        } else {
            htmldie("$modsname error: undifined '$submenu' function");
        }
    }
	
	function sub_view_flow($base)
	{
		
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG','images/extra_flow.png');
		$this->tpl =& $tpl;
	}
	
	function sub_admin_menu($base)/*{{{*/
	{
    $tpl = $base->_get_tpl("top_menu_sub.html");
    $tpl->defineDynamicBlock('lst');
    $tpl->Assign(array(
      'SUBMODULENAME' => $base->getLang($this->modname)));

    $menus = array(
	    // tambahan untuk admin
		  $base->getLang('Temp IT List') => '?mod=masterdata_admin&cmd=list_temp_it&' . MYSID,
		  $base->getLang('Complain List ') => '?mod=masterdata_admin&cmd=complain_list&' . MYSID,
		  $base->getLang('Asset IT Maintenance') => '?mod=masterdata_admin&cmd=asset_it_maintenance&' . MYSID,
		  $base->getLang('Asset Management') => '?mod=masterdata_admin&cmd=asset_management&' . MYSID,
		  $base->getLang('Asset Movement') => '?mod=masterdata_admin_movement&cmd=asset_movement&' . MYSID,
		  $base->getLang('IT Consumables') => '?mod=masterdata_admin_cs&' . MYSID,
		  $base->getLang('IT Check Up') => '?mod=masterdata_admin_cu&' . MYSID,
		  $base->getLang('Report') => '?mod=masterdata_admin&cmd=report_list&' . MYSID,
	); 
	
	foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }
  function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
	}
  
  

}
?>