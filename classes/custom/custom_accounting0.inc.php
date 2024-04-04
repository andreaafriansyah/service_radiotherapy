<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2010-02-25 05:58:03 PM
**/

class custom_accounting extends accounting
{
  var $tpl = '';

  function custom_accounting(&$base,$submenu="")/*{{{*/
  {
    //run parent's constructor
    return $this->accounting($base,$submenu);
  }/*}}}*/
  

}
?>
