<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2010-02-25 05:58:03 PM
**/

class custom_petty_cash extends petty_cash
{
  var $tpl = '';

  function custom_petty_cash(&$base,$submenu="")/*{{{*/
  {
    //run parent's constructor
    return $this->petty_cash($base,$submenu);
  }/*}}}*/
  
  function sub_xxxlist ($base)
  {
    $this->tpl = $base->getMessagePage($base->getLang('hehehe'));
  }


}
?>
