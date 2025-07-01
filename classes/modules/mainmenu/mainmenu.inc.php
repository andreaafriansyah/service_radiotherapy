<?php
/**
 * Luki R <luki@terakorp.com>
*/
loadClass('navbar.teranavbar');
class mainmenu extends Modules
{
	var $tpl = "";
	var $modname = "Main Menu";
	
	//parameter 'base' is a caller class that extends base class
	function mainmenu(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("mainmenu: base class not loaded");

    //run parent's constructor
    $this->Modules();
    //register blocks
    $this->register_block(array("menu","shortdesc"));

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("mainmenu: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

  function sub_view_menu_orig($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("left.html");
    $tpl->defineDynamicBlock(array('row'));
    $tpl->assign('SID',MYSID);
		$tpl->assign(array(
			'USER'			=> $_SESSION['userdata']->real_name . " (".$_SESSION['language'].")",
			'CHANGE_PASS'	=> '<a href="Ubah password" title="'.$base->getLang('Ubah Password').'" onclick="NewWindow(\'?mod=masterdata_userpass&login_id='.$_SESSION['userdata']->login_id.'&'.MYSID.'\',\'change_pass\',600,230,\'no\');return false;">'.$base->getLang('Rubah Password').'</a>',
		));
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
              'ALT'   => $base->getLang($v['menu']['title']),
            ));
            $tpl->parseConcatDynamic('row');
      }
      $this->tpl = $tpl;
      return;
    }

    $sql = "SELECT * FROM appmenu_ref WHERE apmid not in (18)";
    $rs = $base->dbquery($sql);
    while (!$rs->EOF)
    {
      $menus[$rs->fields['apmid']]['data'][] = $rs->fields['amid'];
      $rs->moveNext();
    }

    //check perm --> menu
    $amids = array();
    if(!is_array($_SESSION['userdata']->group_permission))$_SESSION['userdata']->group_permission=array();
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

    if(!is_array($_SESSION['userdata']->permission))$_SESSION['userdata']->permission=array();
    foreach ($_SESSION['userdata']->permission as $k=>$v)
    {
      foreach ($v as $kk=>$asmid)
      {
        if ($amids[$asmid] != '') continue;
        $sql = "SELECT amid FROM appsubmodule WHERE asmid=$asmid";
        $amid = $base->dbGetOne($sql);
        if ($amid != '') $amids[$asmid] = $amid;
      }
    }
#print('<pre>');
#print_r($menus);
#print('</pre>');
#print('<pre>');
#print_r($amids);
#print('</pre>');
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
              'ALT'   => $base->getLang($v['menu']['title']),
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


		$tpl->assign('USER',"logged : <br>" . $_SESSION['userdata']->real_name . " (".$_SESSION['language'].")");
    $tpl->assign('SID',MYSID);
    //$tpl->assign('SID',session_name()."=".session_id());
		$tpl->assign('LOGOUT','<a href="index.php?mod=logout&'.MYSID.'">Logout</a>');
    $this->tpl = $tpl;
  }/*}}}*/


  function sub_view_menu($base)/*{{{*/
  {
		//$base->db->debug = true;
		// ini untuk single login payroll dan teramedik
        if($_SESSION['userdata']->pid!='')
			$_SESSION['userdata']->is_admin = $base->dbgetone("SELECT is_admin FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
		
		$tpl = $base->_get_tpl("mainmenu_foot.html");
    $tpl->defineDynamicBlock(array('row'));
    $tpl->assign('SID',MYSID);
		$tpl->assign(array(
			//'USER'			=> ucfirst($_SESSION['userdata']->real_name) . " (".strtoupper($_SESSION['language']).")",
			'USER'			=> ucfirst($_SESSION['userdata']->real_name) . "", 
			'CHANGE_PASS'	=> '<a href="Ubah password" title="'.$base->getLang('Ubah Password').'" onclick="NewWindow(\'index.php?mod=masterdata_userpass&login_id='.$_SESSION['userdata']->login_id.'&'.MYSID.'\',\'change_pass\',600,230,\'no\');return false;"><img src="images/icons/bar/key.png" /><!--span>'.$base->getLang('Password').'</span--></a>',
		));



    //S: Rahmat For Notif Birthday Doctor 08 oct 2015
    /*
    $tpl->defineDynamicBlock('ultah');
    $tgl = date('d-m');
    $sql_ul ="SELECT aa.pid, aa.nama_dok, aa.tgl_lahir, TO_CHAR(aa.notif, 'DD-MM-YYYY') AS notif
              FROM (SELECT a.pid, a.name_real AS nama_dok, a.date_birth AS tgl_lahir, DATE(a.date_birth)-INTEGER '1' AS notif
                FROM person a, emp b
                WHERE a.pid=b.pid AND a.is_doctor IS TRUE AND a.is_dead IS FALSE AND b.is_discharged IS FALSE) aa
              WHERE TO_CHAR(aa.notif, 'DD-MM')='$tgl'
              ORDER BY aa.nama_dok";
    $rs_ul = $base->dbQuery($sql_ul);

    if ($rs_ul->EOF)
      $tpl->assign('ultah', '');
    else{
      while (!$rs_ul->EOF) {
        $tpl->assignDynamic('ultah', array(
          'VNOTIF'  => $rs_ul->fields['nama_dok']." Birthday On ".date('d M Y', strtotime($rs_ul->fields['tgl_lahir'])),
        ));

        $tpl->parseConcatDynamic('ultah');
        $rs_ul->moveNext();
      }
    }
    */
    //E: Rahmat For Notif Birthday Doctor 08 oct 2015

    //get all menu
    $menus = array();
    $sql = "SELECT * FROM appmenu WHERE is_show = 't' ORDER BY urutan";
	//$sql = "SELECT * FROM appmenu WHERE apmid not in (18) ORDER BY urutan"; # 18 => Bank Darah
    $rs = $base->dbquery($sql);
    while (!$rs->EOF)
    {
      $cek = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = ".$rs->fields['apmid']);
      if ($cek != 't') {
        //CEK MODUL AKUNTING
        if ($rs->fields['apmid'] == '13') {
          $cek_ap_ar = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 900");
          if ($cek_ap_ar=='t') {
            $menus[$rs->fields['apmid']]['menu'] = $rs->fields;
            $menus[$rs->fields['apmid']]['data'] = array();    
          }
        }
      }else{
        $menus[$rs->fields['apmid']]['menu'] = $rs->fields;
        $menus[$rs->fields['apmid']]['data'] = array();
      }
      $rs->moveNext();
    }

    if ($_SESSION['userdata']->is_admin == 't')
    {
			
      foreach ($menus as $k=>$v)
      {
        $findnewurl = strpos($v['menu']['url'], 'index5.php#m'); // 09 FEB 2018 - haekal: tambahan untuk loncat ke versi template baru

  		  if($v['menu']['apmid']==99)
  		  {	  
  			  //$myurl = str_replace("payroll/","?mod=user_jump&cmd=jump", $base->kcfg['url']);
  			  $myurl = $base->kcfg['url'].'payroll/?mod=user_jump&cmd=jump';
  			  $mytarget = "";
  		  }
        elseif($findnewurl !== false) // 09 FEB 2018 - haekal: tambahan untuk loncat ke versi template baru
        {          
          $myurl = "{MOD}";
          $mytarget = "";
        }
  		  else
  		  {          
  			  $myurl = "index.php{MOD}&{SID}";
  			  $mytarget = "content";
  		  }

        $tpl->assignDynamic('row', array(
          'IMG'   => str_replace('1.gif','.gif',$v['menu']['imgurl']),
          'IMG2'  => str_replace('1.gif','2.gif',$v['menu']['imgurl']),
          'IMG1'  => $v['menu']['imgurl'],
          'SID'   => MYSID,
          'MYURL' 		=> $myurl,
          'MYTARGET'	=> $mytarget,
          'MOD'   => $v['menu']['url'],
          'ALT'   => $base->getLang($v['menu']['title']),
        ));

        $tpl->parseConcatDynamic('row');
      }
			
			//B : NOTE MODULES PRA GO ALIVE
			// $app_latihan = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='app_latihan' ");
			// if ($_SESSION['userdata']->pid != 1 && $app_latihan!='t' && strtotime(date('Y-m-d')) < strtotime('2017-01-01')) {
				// $note_latihan = '</ul>
												 // <ul style="-moz-column-count: 1;">
													// <h1 style="text-transform:none;font-size:1.3em;">
														// Anda berhasil login pada Aplikasi teraMedik ASLI. <br>
														// Modul-modul belum tersedia sebelum Go Live (tgl : 01-01-2017 00:00). <br>
														// Untuk latihan silakan buka link ini <u>192.168.0.244/training</u> atau 
														// <b><a href="#" onClick="window.location.replace(\'http://192.168.0.244/training\')">klik disini</a></b>
													// </h1>
												 // </ul>';
				// $tpl->Assign('row',$note_latihan);
			// }
			//E : NOTE MODULES PRA GO ALIVE
      $tpl->echoParsedpage();
      exit;
      //$this->tpl = $tpl;
      //return;
    }
	//$sql = "SELECT * FROM appmenu_ref WHERE apmid not in (20)";
  $sql = "SELECT * FROM appmenu_ref";
    //$sql = "SELECT * FROM appmenu_ref WHERE apmid not in (18)"; # 18 => Bank Darah
    $rs = $base->dbquery($sql);
    while (!$rs->EOF)
    {
      $menus[$rs->fields['apmid']]['data'][] = $rs->fields['amid'];
      $rs->moveNext();
    }

    //check perm --> menu
    $amids = array();
    if(!is_array($_SESSION['userdata']->group_permission))$_SESSION['userdata']->group_permission=array();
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

    if(!is_array($_SESSION['userdata']->permission))$_SESSION['userdata']->permission=array();
    foreach ($_SESSION['userdata']->permission as $k=>$v)
    {
      foreach ($v as $kk=>$asmid)
      {
        if ($amids[$asmid] != '') continue;
        $sql = "SELECT amid FROM appsubmodule WHERE asmid=$asmid";
        $amid = $base->dbGetOne($sql);
        if ($amid != '') $amids[$asmid] = $amid;
      }
    }

//if($this->S['userdata']->pid==-1) {
  #print('<pre>');
  #print_r($menus);
  #print('</pre>');
  //print('<pre>');
  //print_r($_SESSION['userdata']->permission);
  //print('</pre>');
//}

    $found = false;
    foreach ($menus as $k=>$v)
    {
      foreach ($v['data'] as $kk=>$vv)
      {
        foreach ($amids as $kkk=>$vvv)
        {

          if($this->S['userdata']->pid==-1) {
            //echo "$vv == $vvv <br>";
          }

          if ($vv == $vvv)
          {
            $findnewurl = strpos($v['menu']['url'], 'index5.php#m'); // 09 FEB 2018 - haekal: tambahan untuk loncat ke versi template baru

    			  if($v['menu']['apmid']==99)
    			  {	  
    				  //$myurl = str_replace("payroll/","?mod=user_jump&cmd=jump", $base->kcfg['url']);
    				  $myurl = $base->kcfg['url'].'payroll/?mod=user_jump&cmd=jump';
    				  $mytarget = "";
    			  }
            elseif($findnewurl !== false) // 09 FEB 2018 - haekal: tambahan untuk loncat ke versi template baru
            {          
              $myurl = "{MOD}";
              $mytarget = "";
            }
    			  else
    			  {
    				  $myurl = "index.php{MOD}&{SID}";
    				  $mytarget = "content";
    			  }

            $tpl->assignDynamic('row', array(
              'IMG'   => str_replace('1.gif','.gif',$v['menu']['imgurl']),
              'IMG2'  => str_replace('1.gif','2.gif',$v['menu']['imgurl']),
              'IMG1'  => $v['menu']['imgurl'],
              'SID'   => MYSID,
			  'MYURL' 		=> $myurl,
			  'MYTARGET'	=> $mytarget,
              'MOD'   => $v['menu']['url'],
              'ALT'   => $base->getLang($v['menu']['title']),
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
		
		//B : NOTE MODULES PRA GO ALIVE
		// $app_latihan = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='app_latihan' ");
		// if ($_SESSION['userdata']->pid != 1 && $app_latihan!='t') {
			// $found = (strtotime(date('Y-m-d')) < strtotime('2017-01-01')) ? false : $found;
			// $note_latihan = '</ul>
											 // <ul style="-moz-column-count: 1;">
												// <h1 style="text-transform:none;font-size:1.3em;">
													// Anda berhasil login pada Aplikasi teraMedik ASLI. <br>
													// Modul-modul belum tersedia sebelum Go Live (tgl : 01-01-2017 00:00). <br>
													// Untuk latihan silakan buka link ini <u>192.168.0.244/training</u> atau 
													// <b><a href="#" onClick="window.location.replace(\'http://192.168.0.244/training\')">klik disini</a></b>
												// </h1>
											 // </ul>';
			// $tpl->Assign('row',$note_latihan);
		// }
		//E : NOTE MODULES PRA GO ALIVE

		//$tpl->assign('USER',"logged : <br>" . $_SESSION['userdata']->real_name . " (".$_SESSION['language'].")");
		$tpl->assign('USER',"" . $_SESSION['userdata']->real_name . ""); 
    $tpl->assign('SID',MYSID);
    //$tpl->assign('SID',session_name()."=".session_id());
		$tpl->assign('LOGOUT','<a href="index.php?mod=logout&'.MYSID.'">Logout</a>');
    $tpl->echoParsedpage();
    exit;
  }/*}}}*/

  function sub_barmenu($base)
  {
		$tpl = $base->_get_tpl("barmenu.html");
    $this->tpl = $tpl;
  }

  function sub_main_page($base)
  {  
    $tpl = $base->_get_tpl('main.html');
$this->tpl->assign(array(
				'Jangan_lupa'	=>$base->getLang('jangan lupa'),
				'apabila_telah_selesai_menggunakan_aplikasi_ini'=>$base->getLang('apabila telah selesai menggunakan aplikasi ini'),
				'Apabila_ada_masalah_dalam_penggunaanya,silahkan_hubungi_administrator_aplikasi_ini'=>$base->getLang('apabila ada masalah dalam penggunaanya,silahkan hub administrator aplikasi ini'),
            ));
    $this->tpl = $tpl;
  }

  function sub_appheader ($base) /*{{{*/
  {
    $is_latihan           = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'app_latihan'");
    $rsname               = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
    $running_text_header  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'running_text_header'");

    $loggedin_pid = $this->S['userdata']->pid;

    if ($is_latihan == 't')
      $tpl = $base->_get_tpl('header_latihan.html');
    else
      $tpl = $base->_get_tpl('header.html');

    // menu elarning
    $url_help = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'url_knowledge'");
    $tpl->assign('URL',$url_help);
    // menu elarning

    $use_konsol  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsol'");
    $tpl->assign('use_konsol',$use_konsol == 't' ? '' : 'none');

    $url_nodejs = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'ip_nodejs'");

		$is_use_esign_configs = (!empty($this->S['userdata']->esign_configs)) ? 't' : 'f';

    $tpl->assign(array(
      'RSNAME'              => $rsname,
      'RUNNING_TEXT_HEADER' => $running_text_header,
      'LOGGEDIN_PID'        => $loggedin_pid,
      'URL_NODEJS'          => $url_nodejs,
			'DISPLAY_ESIGN'       => $is_use_esign_configs === 't' ? '' : 'none',
    ));

    $tpl->echoParsedpage();
    exit;
  } /*}}}*/
}
?>
