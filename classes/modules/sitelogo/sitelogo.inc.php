<?php
/*
	 classs must have 'tpl' var contains template object
*/

class sitelogo extends Modules
{
	var $tpl = "";

	function SiteLogo(&$base,$submodule="")
	{
		$this->modules();

		$tpl =& $base->_get_tpl("header.html");
/*    if ($base->kcfg['dbname'] != 'teramedik')
    {
      $tpl = $base->_get_tpl('one_var.html');
      $tpl->assign('ONE','<H1>CODING: REAL<br>DB: '.$base->kcfg['dbname'].'</H2>');
    }*/
    $tpl->defineDynamicBlock(array('row'));
    $tpl->assign('SID',MYSID);

/*
    $tpl->assign('USER',"logged : <br>" . $_SESSION['userdata']->real_name . " (".$_SESSION['language'].")");
    //$tpl->assign('SID',session_name()."=".session_id());
    $tpl->assign('LOGOUT','<a href="index.php?mod=logout&'.MYSID.'">Logout</a>');
*/
/*    
    //get all menu
    $menus = array();
    $sql = "SELECT * FROM appmenu ORDER BY apmid";
    $rs = $base->dbquery($sql);
    while (!$rs->EOF)
    {
      $menus[$rs->fields['apmid']]['menu'] = $rs->fields;
      $menus[$rs->fields['apmid']]['data'] = array();
      $rs->moveNext();
    }

    if ($_SESSION['userdata']->is_admin == 't')
    {
      foreach ($menus as $k=>$v)
      {
            $tpl->assignDynamic('row', array(
              'IMG'   => str_replace('1.gif','.gif',$v['menu']['imgurl']),
              'IMG2'  => str_replace('1.gif','2.gif',$v['menu']['imgurl']),
              'IMG1'  => $v['menu']['imgurl'],
              'SID'   => MYSID,
              'MOD'   => $v['menu']['url'],
              'ALT'   => $v['menu']['title'],
            ));
            $tpl->parseConcatDynamic('row');
      }
      $this->tpl = $tpl;
      return;
    }
    
    $sql = "SELECT * FROM appmenu_ref";
    $rs = $base->dbquery($sql);
    while (!$rs->EOF)
    {
      $menus[$rs->fields['apmid']]['data'][] = $rs->fields['amid'];
      $rs->moveNext();
    }
    
    //check perm --> menu
    $amids = array();
    foreach ($_SESSION['userdata']->group_permission as $k=>$v)
    {
      foreach ($v as $kk=>$asmid)
      {
        if ($amids[$asmid] != '') continue;
        $sql = "SELECT amid FROM appsubmodule WHERE asmid=$asmid";
        $amid = $base->dbGetOne($sql);
        if ($amid != '') $amids[$asmid] = $amid;
      }
    }

    $found = false;
    foreach ($menus as $k=>$v)
    {
      foreach ($v['data'] as $kk=>$vv)
      {
        foreach ($amids as $kkk=>$vvv)
        {
          if ($vv == $vvv)
          {
            $tpl->assignDynamic('row', array(
              'IMG'   => str_replace('1.gif','.gif',$v['menu']['imgurl']),
              'IMG2'  => str_replace('1.gif','2.gif',$v['menu']['imgurl']),
              'IMG1'  => $v['menu']['imgurl'],
              'SID'   => MYSID,
              'MOD'   => $v['menu']['url'],
              'ALT'   => $v['menu']['title'],
            ));
            $tpl->parseConcatDynamic('row');
            $found = true;
            continue 3;
          }
        }
      }
    }

    if (!$found)
    {
      $tpl->Assign('row','');
    }

*/
		$this->tpl = $tpl;

		return $this;
	}

  function sub_bartop($base)
  {
		$tpl =& $base->_get_tpl("barmenu.html");


		$this->tpl = $tpl;
  }
}
?>
