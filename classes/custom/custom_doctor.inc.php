<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2017-12-04 09:53:49 AM
**/

class custom_doctor extends doctor
{
  var $tpl = '';

	function sub_dashboard($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var_blank.html');
    $tpl->Assign('ONE','test');
    $tpl->echoParsedPage();exit;

    //$this->tpl = $tpl;
    //die("<script language=\"javascript\">window.opener.location.reload();window.close();</script>");
  }/*}}}*/


}
?>
