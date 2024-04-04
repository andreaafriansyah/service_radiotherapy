<?php
/**
  * Mobile access for teramedik
  * Rio [rio@terakorp.com]
  * Create Date : Thu Jul 29 11:25:10 WIT 2010
  * TODO :
*/

loadclass('mybarcode');
loadClass('dateparse');
loadClass("calendar_jl");
loadClass("modules.person.patient");
//loadClass("printpopup");
class mobile extends modules
{
    
  function mobile($base,$submenu='')/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("mobile: base class not loaded");
    
    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("mobile: no submenu '$submenu' function");
    return $this;

  }/*}}}*/
    
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    //echo( "HERE submenu=$submenu <br>\r\n");
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("frontoffice: no submenu '$submenu' function");;
  }/*}}}*/  
    
function sub_m_reportList($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("reports.html");
    $this->tpl = $tpl;
  }/*}}}*/

function sub_search($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("search.html");
    $this->tpl = $tpl;
  }/*}}}*/
  
}

?>
