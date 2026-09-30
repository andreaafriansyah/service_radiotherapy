<?php
/**
 * Luki R <luki@terakorp.com>
*/
loadClass('navbar.teranavbar');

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
    var $real_name  = "";
    var $is_doctor = 'f';
    var $is_nurse = 'f';

    var $_open_register = array(				
        "kasir_act_add_payment", // Kasir => Payment => Act Submit Bill Payment		
        "regpatient_package", // Kasir => payment => Update Combo List Paket		
    );
	
	var $_close_register = array(
		"kasir_modal_add", //  Kasir => Cash Register => Open Register => Add
		"list_transaksi", //  Kasir => Cash Register => Report 
	);
	
	//parameter 'base' is a caller class that extends base class
	function User(&$base,$submenu="",$from_index="")/*{{{*/
	{
        if (!defined("BASE_LOADED")) die("User: base class not loaded");
        //run parent's constructor
        $this->Modules();
        //register blocks
        $this->register_block(array("block","detail"));
        if (method_exists($this,"sub_$submenu"))
        {
          $func = "sub_$submenu";
          if ($submenu == 'auth') {
            $this->$func($base,$from_index);  
          }else{
            $this->$func($base);
          }
        }
//        else htmldie("User: no submenu '$submenu' function");
        return $this;
	}/*}}}*/

    function sub_auth($base,$from_index="")/*{{{*/
    {
		// ini untuk single login payroll dan teramedik
        if($_SESSION['userdata']->pid!='')
			$_SESSION['userdata']->is_admin = $base->dbgetone("SELECT is_admin FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
		
		if ($_SESSION['from_devel'] == 't')
		{
			$_SESSION['from_devel'] = 'f';
            if ( !empty($_SERVER['HTTP_X_REQUESTED_WITH']) )
            {
                die(json_encode(array('success'=>false, 'msg'=>'please_relogin')));
            }
			die("<img src='images/loading16x16.gif'><font face='verdana' size=-1 color='#ccccc'>Please wait</font>
            <script language='javascript'>window.top.location.replace('{$base->kcfg['url']}login.php?mod=mainlogin&submod={$this->Q['mod']}&".MYSID."');</script>");
		}
		if (!is_object($_SESSION['userdata'])) //not login
		{
            if($this->get_var('mod','mainlogin')=='mainlogin')
            {
                if ( !empty($_SERVER['HTTP_X_REQUESTED_WITH']) )
                {
                    die(json_encode(array('success'=>false, 'msg'=>'please_relogin')));
                }
				die("<img src='images/loading16x16.gif'><font face='verdana' size=-1 color='#ccccc'>Please wait</font>
                <script language='javascript'>window.top.location.replace('{$base->kcfg['url']}login.php?mod=mainlogin&submod={$this->Q['mod']}&".MYSID."');</script>");
            }
            else {
                if ( !empty($_SERVER['HTTP_X_REQUESTED_WITH']) )
                {
										header('location: index.php');
                    die(json_encode(array('success'=>false, 'msg'=>'please_relogin')));
                }
                $submod=$this->get_var('mod');
                $subcmd=$this->get_var('cmd');
                die("<script>var x = screen.width/2 - 450/2; var y = screen.height/2 - 500/2; window.open('{$base->kcfg['url']}login.php?mod=mainlogin&submod=".$submod."&subcmd=".$subcmd."&".MYSID."', 'blew', 'width=450, height=400,left='+x+',top='+y);</script>");
            } 
		}

		if ($_SESSION['userdata']->is_admin == 'f')
		{
		  if (!$this->check_perm($base))
		  {
                if ( !empty($_SERVER['HTTP_X_REQUESTED_WITH']) )
                {
                    die(json_encode(array('success'=>false, 'msg'=>'permission_denied')));
                }
        //die("<h1>Access denied.<button class='close' value='[close]'></button></h1>");
			  die("<img src='images/loading16x16.gif'><font face='verdana' size=-2 color='#ccccc'>Please wait</font>
              <script language='javascript'>window.location.replace('{$base->kcfg['relpath']}?mod=noperm&".MYSID."');</script>");
		  }
		  	  
		  // akses open register
		  $sor = "SELECT input_date, close_date FROM kasir_modal WHERE kasir='{$_SESSION['userdata']->pid}' AND DATE(input_date)=date(now())";
		  $ro = $base->dbQuery($sor);
		  if($ro->EOF) 
		  {
		  		// open register
			  while(list($k,$v)=each($this->_open_register))
			  {
				if($v==$this->get_var('mod')) 
				{
					die("<img src='images/loading16x16.gif'><font face='verdana' size=-1 color='#ccccc'>Please wait</font>
                    <script language='javascript'>window.location.replace('?mod=noperm_register&akses=Open&".MYSID."');</script>");
				}
			  }			  
		  }
		  else
		  {		  	
		  	return;
		  	// close register
			  while(list($k,$v)=each($this->_close_register))
			  {			  	
				if(($v==$this->get_var('cmd')) && ($ro->fields['close_date']==NULL)) 
				{
					die("<img src='images/loading16x16.gif'><font face='verdana' size=-1 color='#ccccc'>Please wait</font>
                    <script language='javascript'>window.location.replace('?mod=noperm_register&akses=Close&".MYSID."');</script>");
				}
			  }
		  }
		}

    $user_akses_migrasi_panel = array();
    $user_akses_migrasi_panel[1] = 1;
    $user_akses_migrasi_panel[-1] = -1;
    $user_akses_migrasi_panel[-2] = -2;
    if ($this->get_var('mod') == 'migrasi_panel' && !in_array($_SESSION['userdata']->pid, $user_akses_migrasi_panel))
    {
      die("<img src='images/loading16x16.gif'>
          <font face='verdana' size=-2 color='#ccccc'>Please wait</font>
          <script language='javascript'>window.location.replace('?mod=noperm&".MYSID."');</script>");
    }
        
        //update last action dan ip jika bukan
        if($_SESSION['userdata']->pid != 1){
            //$login_id = $_SESSION['userdata']->login_id;
            $login_id = $base->dbgetone("SELECT login_id FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
    	    $this->cek_paketuser($base,$login_id,"auth",$from_index);
        }
  }/*}}}*/

	/** user login block */
  function sub_login($base)/*{{{*/
  {
    $this->tpl = $base->_get_tpl('login_user.html');

    $msg = $base->getlang('Selamat Datang. Silahkan Login.');

//		echo $base->kcfg['basedir'];

    if ($this->P['dologin'] != '')
    {
        $skipLogin = false;
        $adaParam = false;

        if ( $this->P['username'] != '' || $this->P['password'] != '' )
        {

            $adaParam = true;

            $this->P['username'] = str_replace(array('"',"'"), array('',''), $this->P['username']);

            $login_name = $this->P['username'];
            $last_ip = $_SERVER['REMOTE_ADDR'];
	   
	/*    $pid = $base->dbGetOne("SELECT pid FROM web_users WHERE login_name = '".$login_name."' ");
	    if($pid){
	        $is_admin = $base->dbGetOne("SELECT is_admin FROM web_users WHERE pid = '".$pid."' ");
		    $exp = $base->dbGetOne("SELECT pid FROM emp WHERE pid = $pid AND DATE(expire_date) > DATE(NOW())");
	    }
	    
      if(!$exp && $is_admin != 't'){
		    $skipLogin = true;
        $msg = $base->getlang("Expire Date SIP anda sudah habis, harap hubungi IT ");
        $this->tpl->assign('VBGMSG','background-color:red; color:white; border-radius: 6px; font-weight: bold;');
	    }
	 */


/*				if($base->kcfg['basedir'] == "/var/www/teramedikv5/pelatihan/"){			
					$pid = $base->dbGetOne("SELECT pid FROM web_users WHERE login_name = '".$login_name."' ");		
					if($pid){
  	        $is_admin = $base->dbGetOne("SELECT is_admin FROM web_users WHERE pid = '".$pid."' ");
    		  }
		
					if($is_admin != 't'){
						$skipLogin = true;
	   	      $msg = $base->getlang("Aplikasi Pelatihan untuk sekarang hanya bisa di akses oleh Admin, Silahkan Akses Link Production . Terimakasih");
     	  	  $this->tpl->assign('VBGMSG','background-color:red; color:white; border-radius: 6px; font-weight: bold;');
					}				
				}
*/
            $cek = $base->dbQuery("SELECT try, block_time FROM web_user_log WHERE login_name = '".$login_name."'");

            if ( !$cek->EOF && $cek->fields['try'] == 5 )
            {
                $block_time = strtotime($cek->fields['block_time']);
                $now        = strtotime(date('Y-m-d H:i:s'));
                $diffMin    = floor(($block_time - $now) / 60);
                $diffSec    = ($block_time - $now) - ($diffMin * 60);

                $minLeft    = $diffMin > 0 ? $diffMin . ' menit' : '';
                $secLeft    = $diffSec > 0 ? $diffSec . ' detik' : '';

                if ( $diffMin >= 0 ) {
                    $skipLogin = true;
                    $msg = $base->getlang("Anda sudah mencapai limit percobaan login. Silakan coba kembali dalam $minLeft $secLeft");
                    $this->tpl->assign('VBGMSG','background-color:red; color:white; border-radius: 6px; font-weight: bold;');
                }
            }
        }

      if ( !$skipLogin )
      {
        if ($this->_do_login($base) == true)
        {

	    # FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik
            $asmid_monitoring = $base->dbGetOne("SELECT asmid FROM appsubmodule WHERE modname = 'penjamin' AND varname = 'cmd' AND varvalue = 'cmd=penjamin_verifikasi_list'");
            if($this->_has_akses_asmid($base, $asmid_monitoring)){
                $count = $base->dbGetOne("
                        SELECT COUNT(*) FROM (
                                SELECT a.mid AS id
                                FROM mst_insurance a
                                WHERE NOT EXISTS(SELECT 1 FROM insurance_firm f WHERE f.insurance_coorporate = a.mid)
                                UNION ALL
                                SELECT a.mcid AS id
                                FROM mst_coorporate_insurance a
                                WHERE NOT EXISTS(SELECT 1 FROM insurance_corporate_rel r WHERE r.corporate_ifirm_id = a.mcid)
                        ) x
                        ");
                if($count > 0){
                        echo "
			<script>
			var w = 480, h = 250;
			var winl = (screen.width - w) / 2;
			var wint = (screen.height - h) / 2;
			window.open('index.php?mod=popup_penjamin_unmapped_alert&cmd=notif_unmapped_penjamin&count=$count&{SID}',
                        'notif_unmapped_penjamin',
                        'height=250,width=480,top=' + wint + ',left=' + winl + ',scrollbars=no,resize=no');
                        </script>
                        ";
                }
            }
            # FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik

          /* update dulu log */
          if ( !$cek->EOF ) $updateLog = $base->dbQuery("UPDATE web_user_log SET try = 0, block_time = NULL, last_try = NOW(), last_ip = '$last_ip' WHERE login_name = '$login_name'");

          if($this->get_var('submod')!='' && $this->get_var('submod')!='logout')
          {
              die("<script>window.opener.location.reload();window.close();</script>");
          }
          else
          {
        //CEK USER PLASMA
              $id_plasma = $base->dbGetOne("SELECT plid FROM plasma_lokasi WHERE pid = ".$this->S['userdata']->pid);
              if ($id_plasma!='') {
                  die("<meta http-equiv='refresh' content='0; url={$base->kcfg['url']}plasma.php?mod=ant_awal&cmd=ant_plasma_poli&new=t&plid=".$id_plasma."&drf=poli&".MYSID."'>");         
              }
              if($_SESSION['userdata']->is_doctor == 't')
              {
                // config expired pass
                $expired_pass = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'setting_expired_pass'");
                
                $sql = "SELECT * FROM web_users WHERE pid = {$this->S['userdata']->pid}";
                $rs = $base->dbQuery($sql);
                if($this->S['userdata']->pid != 1){
                    if (!$rs->EOF) {
                        $lastUpdate = strtotime($rs->fields['change_pass_time']);
                        if (empty($lastUpdate)) {
                                // Anggap kadaluarsa jika belum pernah ganti password
                                header("Location: index.php?mod=masterdata_userpass&login_id={$pid}&from=uPssd");
                                exit;
                        }
                        // echo $lastUpdate;exit;
                        $now = time();
                        $sixMonths = $expired_pass * 30 * 24 * 60 * 60; // 6 bulan dalam detik
                        if (($now - $lastUpdate) > $sixMonths) {
                            // Tampilkan notifikasi atau redirect ke halaman ganti password
                        header("Location: index.php?mod=masterdata_userpass&login_id={$pid}&from=uPssd");
                        exit;
                        }else{
                            die("<meta http-equiv='refresh' content='0; url={$base->kcfg['url']}index5.php#m/doctor/doctor_worklist?".MYSID."'>");

                        }
                    }
                }

                  
              }
              else
              {
                // config expired pass
                $expired_pass = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'setting_expired_pass'");
                
                $sql = "SELECT * FROM web_users WHERE pid = {$this->S['userdata']->pid}";
                $rs = $base->dbQuery($sql);
                if($this->S['userdata']->pid != 1){
                    if (!$rs->EOF) {
                        $lastUpdate = strtotime($rs->fields['change_pass_time']);
    			if (empty($lastUpdate)) { 
        			// Anggap kadaluarsa jika belum pernah ganti password
        			header("Location: index.php?mod=masterdata_userpass&login_id={$pid}&from=uPssd");
        			exit;
    			}
                        // echo $lastUpdate;exit;
                        $now = time();
                        $sixMonths = $expired_pass * 30 * 24 * 60 * 60; // 6 bulan dalam detik
                        if (($now - $lastUpdate) > $sixMonths) {
                            // Tampilkan notifikasi atau redirect ke halaman ganti password
                        header("Location: index.php?mod=masterdata_userpass&login_id={$pid}&from=uPssd");
                        exit;
                        }else{
                            die("<meta http-equiv='refresh' content='0; url={$base->kcfg['url']}main.php?".MYSID."'>");

                        }
                    }
		}else{
		 die("<meta http-equiv='refresh' content='0; url={$base->kcfg['url']}main.php?".MYSID."'>");
		}
                  
              }
          }
        }
        else
        {
          /* cek untuk bruteforce */
          $msg = $base->getlang('Username / Password yang anda inputkan tidak ditemukan dalam sistem.');

          if ( $adaParam )
          {
            if ( $cek->EOF )
            {
              $insertLog = $base->dbQuery("INSERT INTO web_user_log(login_name, try, last_ip, last_try) VALUES('$login_name', 1, '$last_ip', NOW())");
            }
            else if ( $cek->fields['try'] >= 0 )
            {
              if ( $cek->fields['try'] == 5 )
              {
                  if ( !$cek->fields['block_time'] )
                  {
                      $blocked_time = date('Y-m-d H:i:s', strtotime('+3 sec'));
                      $updateLog = $base->dbQuery("UPDATE web_user_log SET block_time = '$blocked_time', last_try = NOW(), last_ip = '$last_ip' WHERE login_name = '$login_name'");
                      $msg = $base->getlang('Anda sudah mencapai limit percobaan login. Silakan coba kembali dalam 5 Menit');
                  }
                  else
                  {
                      $updateLog = $base->dbQuery("UPDATE web_user_log SET try = 0, block_time = NULL, last_try = NOW(), last_ip = '$last_ip' WHERE login_name = '$login_name'"); 
                  }
              }
              else
              {
                  $updateLog = $base->dbQuery("UPDATE web_user_log SET try = (try+1), last_try = NOW(), last_ip = '$last_ip' WHERE login_name = '$login_name'");
              }
            }
          }

          $this->tpl->assign('VBGMSG','background-color:red; color:white; border-radius: 6px; font-weight: bold;');
        }
      }
    }
    
    $this->tpl->assign('IS_TRAINING', $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'app_latihan'"));
    $this->tpl->assign('PLEASE_LOGIN',''); // $base->getlang('Please login.'));
    $this->tpl->assign('MSG',$msg);
    $this->tpl->assign('MOD',$this->Q['mod']);
    // $this->tpl->assign('SUBMOD',$this->Q['submod']);
    //pau: di echoin aja, template nya ada <html></html> nya ...
    $submod=($this->get_var('submod')!='')?$this->get_var('submod'):'';
    $subcmd=($this->get_var('cmd')!='')?$this->get_var('cmd'):'';
    $this->tpl->assign('SUBMOD',$submod);
    $this->tpl->assign('SUBCMD',$subcmd);

    $is_latihan = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'app_latihan'");
    if ($is_latihan == 't') {
        $this->tpl->assign(array(
            'DIV_INFO'  => '<span class="titlered">* APLIKASI KHUSUS UNTUK TRAINING *</span>',
	    'TITLE_LAT' => ' : Aplikasi Training',
	    'lat'	=> '',
	    'lat2'	=> 'none',
            'CLS_LAT'   => 'title_latihan',
        ));
    } else {
        $this->tpl->assign(array(
            'DIV_INFO'  => '* <span class="titlered"><a href="training/" target="_blank">Klik disini</a> untuk menggunakan aplikasi Training</span> *',
	    'TITLE_LAT' => '',
	    'lat'	=> '',
	    'lat2'	=> 'none',
            'CLS_LAT'   => 'title',
        ));
    }

    $rs_name = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
    $this->tpl->assign('RS NAME', $rs_name);

    $this->tpl->echoParsedPage();
    exit;
  }/*}}}*/

  function sub_logout($base)/*{{{*/
  {
        if($_SESSION['userdata']->pid != 1){
            $login_id = $_SESSION['userdata']->login_id;
            $this->update_user($base,$login_id,"NULL");
        }

        # hapus temporary data SOAP
//        $this->_clearTempSoapData($base);

        /* update dulu log */
        $cek = $base->dbGetOne("SELECT try FROM web_user_log WHERE login_name = '".$_SESSION['userdata']->login_name."'");
        if ( $cek !== null ) $updateLog = $base->dbQuery("UPDATE web_user_log SET try = 0, block_time = NULL WHERE login_name = '".$_SESSION['userdata']->login_name."'");
        
		$_SESSION['userdata'] = '';
		$_SESSION['language'] = '';
		$_SESSION['template'] = '';
		unset($_SESSION['userdata']);
		unset($_SESSION['language']);
		unset($_SESSION['template']);
		session_destroy();
		die("please wait ...<script language='javascript'>window.top.location.replace('{$base->kcfg['url']}login.php?mod=mainlogin&submod={$this->Q['mod']}&".SID."');</script>");
  }/*}}}*/


    function _clearTempSoapData($base)
    {
        # clear table temp_soap_data
        $q = "DELETE FROM temp_soap_data WHERE user_id = " . $_SESSION['userdata']->pid;
        $ok = $base->dbQuery($q);

        if ( $ok ) {
            # clear table transaksi_daily > is_draft TRUE
            $q = "DELETE FROM transaksi_daily WHERE is_draft IS TRUE AND create_id = " . $_SESSION['userdata']->pid;
            $ok = $base->dbQuery($q);
        }

        if ( $ok ) {
            # clear table or_order_temp
            $q = "DELETE FROM or_order_rencana_tdk_temp WHERE ootid IN (SELECT ootid FROM or_order_temp WHERE create_id = " . $_SESSION['userdata']->pid . ")";
            $ok = $base->dbQuery($q);

            if ( $ok ) {
                # clear table or_order_temp
                $q = "DELETE FROM or_order_temp WHERE create_id = " . $_SESSION['userdata']->pid;
                $ok = $base->dbQuery($q);
            }

            if ( $ok ) {
                $q = "DELETE FROM ob_order_temp WHERE create_id = " . $_SESSION['userdata']->pid;
                $ok = $base->dbQuery($q);
            }
        }

        return $ok;
    }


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
		//$base->db->debug = true;
        if ($this->P['username'] == '' || $this->P['password'] == '') return false;
        
		// $this->P['username'] = str_replace(array('"',"'"), array('',''), $this->P['username']);
        $this->P['username'] = $base->db->qstr($this->P['username']);

        $sql = "SELECT a.*,b.name_real,b.name_marga,b.is_doctor,b.is_nurse
                FROM {$base->kcfg['table']['web_users']} a,person b 
                WHERE a.pid = b.pid AND a.login_pass='".md5("{$this->P['password']}") ."' AND a.login_name={$this->P['username']}";

		$rs = $base->dbquery($sql);
		if (($rs->fields['login_id'] == '') || ($rs->fields['is_lock'] == 't') || ($rs->fields['is_del'] == 't'))
		{
			return false;
		}
		else
		{
		    //cek user heula, jika plus maka bisa login, jika minus berarti masih ada yg make
            if($_SESSION['userdata']->pid != 1){
    		    $this->cek_paketuser($base,$rs->fields['login_id']);
                $this->update_user($base,$rs->fields['login_id']);
            }
            $this->login_id = $rs->fields['login_id'];
            $this->pid = $rs->fields['pid'];
            $this->login_name = $rs->fields['login_name'];
            $this->real_name = $rs->fields['name_real'] .' '. $rs->fields['name_marga'];
            $this->is_admin   = $rs->fields['is_admin'];
            $this->is_doctor  = $rs->fields['is_doctor'];
            $this->is_nurse  = $rs->fields['is_nurse'];
            $this->permission = unserialize($rs->fields['permission']);
            $this->group      = unserialize($rs->fields['webgroups']);
						$this->notif_access = unserialize($rs->fields['notif_access']);
						$this->esign_configs = json_decode($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='esign_configs'"));

            //--------------------- web access log ----------------------------
            $wal_status = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='web_access_logs'");
            if($wal_status == 't')
            {
                if (!empty($_SERVER['HTTP_CLIENT_IP']))   //check ip from share internet
                {
                    $ip_address = $_SERVER['HTTP_CLIENT_IP'];
                }
                elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR']))   //to check ip is pass from proxy
                {
                    $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'];
                }
                else
                {
                    $ip_address = $_SERVER['REMOTE_ADDR'];
                }
                $sql_access = "INSERT INTO web_access_logs(login_id, ip_address) VALUES({$this->login_id}, '{$ip_address}')";
                $base->dbQuery($sql_access);    
            }
            
             
            //------------------- end web access log --------------------------
            
            //untuk mengakomodir tampilnya menu yang akan tampil d semua login, tanpa verifikasi(antio)
            $sqlallmenu = "select asmid  from appsubmodule where is_all='t'";
            $rsall = $base->dbQuery($sqlallmenu);
            if(!$rw->EOF)
            {
                while(!$rsall->EOF) 
                { 
                    $this->permission[][$rsall->fields['asmid']] = $rsall->fields['asmid'];
                    $rsall->moveNext();
                }
            }
            //------------------------------------------------
            
            //untuk mengakomodir penyimpanan session untuk department (antio)
            $sqldept = "select a.did from doctor_dept a,emp b where a.empid = b.empid and b.pid = " . $rs->fields['pid'];
            $rsdept = $base->dbQuery($sqldept);
            
            if(!$rsdept->EOF) {
                while(!$rsdept->EOF) 
                {
                    $this->dept[] = $rsdept->fields['did'];
                    $rsdept->moveNext();
                }
            } 
            //--------------------------------------------------------

            if(is_array($this->group))
            foreach($this->group as $k => $v)
            {
                $sqw = "select wgperm from web_group where wgid=".$v;
                $rw = $base->dbQuery($sqw);
                if(!$rw->EOF) {
                    while(!$rw->EOF) 
                    {
                        $wgperm = unserialize($rw->fields['wgperm']);
                        if(is_array($wgperm))
                        foreach($wgperm as $k2 => $v2) 
                        {
                            $arr_wgperm = explode('-',$v2);
                            if(($arr_wgperm[0]!='') && ($arr_wgperm[1]!='')) {
                                $sqa = "select varvalue from appsubmodule where amid=".$arr_wgperm[0]." and asmid=".$arr_wgperm[1];
                                $ra = $base->dbQuery($sqa);
                                
                                $arr_ra = explode('&', $ra->fields['varvalue']);
                                $arr_varvalue = explode('=', $arr_ra[1]);
                                $this->ruang = $arr_varvalue[1];
                            }
                        }
                        $rw->moveNext();
                    }
                }
            }
      
            if (!is_array($this->group)) $this->group = array();
            foreach ($this->group as $k=>$v)
            {
                $gid = @intval($k);
                $sql = "SELECT wgperm FROM web_group WHERE wgid='$gid'";
                $ug = $base->dbGetOne($sql);
                if ($ug != '')
                {
                    $gperm = @unserialize($ug);
                    if (is_array($gperm))
                    {
                        foreach ($gperm as $kk=>$vv)
                        {
                            $pg = explode('-',$vv);
                            $this->group_permission[$gid][] = $pg[1];
                        }
                    }
                }
            }

            $_SESSION['userdata'] = $this;
            //$_SESSION['language'] = $this->P['language']=='language' ? 'id' : 'en'; // 14 Feb 2018 - haekal, hardcode sementara ke indonesia
            $_SESSION['language'] = 'id'; // 14 Feb 2018 - haekal, hardcode sementara ke indonesia

            $_SESSION['prefix_rm'] = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='medical_code_id'");
            return true;
		}
		
	}/*}}}*/
    
    function check_perm($base,$modname='')
    {
        //if($_SESSION['userdata']->pid == -100) $base->db->debug = true;
      $is_strict = 'f';

        if ($_SESSION['userdata']->is_admin == 't') return true;
        if (strpos($_SERVER['SCRIPT_NAME'], $base->kcfg['relpath'] .'templates/'.$_SESSION['template']) !== false)
        {
          //echo "DEBUG: TESTAH:" . strpos($_SERVER['SCRIPT_NAME'], $base->kcfg['relpath'] .'templates/'.$_SESSION['template']) . ':' . $_SERVER['SCRIPT_NAME'] . ':' . $base->kcfg['relpath'] .'templates/'.$_SESSION['template'];
          $ori = array($base->kcfg['relpath'] .'templates/'.$_SESSION['template'], '/index.php');
          $modname = str_replace($ori,'',$_SERVER['SCRIPT_NAME']);
        }
        elseif ($modname=='') $modname = $this->get_var('mod');

        //echo "<script>console.log('DEBUG: modname == $modname ');</script>";
                
        $sql = "SELECT DISTINCT modname, varname, varvalue FROM appsubmodule WHERE modname='{$modname}' ";
				//$base->db->debug = true;
        $rs = $base->dbquery($sql);
        //echo "<script>console.log('DEBUG: {$rs->fields['modname']}');</script>";
        $found = true;
        if (!$rs->EOF)
        { 
            while (!$rs->EOF)
            {
                //is this is the correct page ?
                $varname = $rs->fields['varname'];
                if ($varname != '')
                {
                    $myvarname = $this->get_var($varname);
                    if ($myvarname == '')
                    {
                        $rs->moveNext();
                        continue;
                    }
                }else{
                    $myvarname = "";
                }
                $varvalue = $myvarname; //var from web
        		$cekvar   = $rs->fields['varvalue']; //var from db
        		$mvar     = array();
                
                //is varvalue is multi ?
                if (ereg("&",$cekvar))
                {
                	parse_str($cekvar,$mvar);
                	$cekvar = $mvar[$varname];
                }
                
                if ($varvalue != $cekvar)
                {
                    $rs->moveNext();
                    continue;
                }
                
        		//if multi then cek the correct page
        		if ((is_array($mvar)) && (count($mvar) > 1))
        		{
        			foreach ($mvar as $x=>$y)
        			{
        				$cgetvar = $this->get_var($x);
        				if ($cgetvar != $y)
        				{
                        	$rs->moveNext();
                            continue(2);
        				}
        			}
        		}
                
                #$sqlx = "SELECT * FROM appsubmodule 
                #         WHERE modname = '".$rs->fields['modname']."' 
                #           AND coalesce(varname,'') = '".$rs->fields['varname']."' 
                #           AND coalesce(varvalue,'') = '".$rs->fields['varvalue']."' ";

                # bummithere
                # fixing bugs user access
                $addCondition = '';

                if ( $rs->fields['varname'] != '' )
                    $addCondition .= " AND varname = '".$rs->fields['varname']."'";

                if ( $rs->fields['varvalue'] != '' )
                    $addCondition .= " AND varvalue = '".$rs->fields['varvalue']."'";

                $sqlx = "SELECT amid,asmid FROM appsubmodule
                         WHERE modname = '".$rs->fields['modname']."' $addCondition";

                $rsx = $base->dbquery($sqlx);
                while (!$rsx->EOF)
                {
                    $found = false;
                    //check group
                    if (!is_array($_SESSION['userdata']->group_permission)) $_SESSION['userdata']->group_permission = array();
    				foreach ($_SESSION['userdata']->group_permission as $k=>$v)
                    {
                        foreach ($v as $kk=>$vv)
                        {
                            if ($rsx->fields['asmid'] == $vv)
                            {
                                $found = true;
                                $is_strict = $rsx->fields['is_strict'];
                            }
                            if (($found) && ($rs->fields['varname'] != ''))
                            {
                                if ($this->get_var($rs->fields['varname']) != $cekvar)
                                {
                                    $found = false;
                                }
                            }
                        }
                        if ($found) break(2);
                    }
                    if($found) break(2);
                    
                    //check user akses
                    if (!is_array($_SESSION['userdata']->permission)) $_SESSION['userdata']->permission = array();
                    foreach ($_SESSION['userdata']->permission as $k=>$v)
                    {
                        foreach ($v as $kk=>$vv)
                        {
                            //cek kalo ada perm untuk semua group member ...
                            if (($kk == 0) && ($rsx->fields['amid'] == $vv) && ($vv==$k))
                            {
                                $found = true;
                                $is_strict = $rsx->fields['is_strict'];
                                break(3);
                            }
                            //detail
                            if ($vv == $rsx->fields['asmid'])
                            {
                                $found = true;
                                $is_strict = $rsx->fields['is_strict'];
                                break(3);
                            }
                        }
                    }
                    if ($found) break(2);
                    $rsx->moveNext();
                }
                $rs->moveNext();
            }//end rs while
            if($base->db->debug==true){
                var_dump($found);
                //die('debug');
            }

        //if($_SESSION['userdata']->pid == -100) return true;
            if (!$found) return false;
        }//end if rs eof

        if ($is_strict == 't') //check strict dokter / perawat
        {
          //echo "DEBUG: TEST STRICT .. <br>";
          return user::check_perm_strict($base);
        }
		
        return true;
    }/*}}}*/

    //==========strict checking permission pages berdasar pasien/dokter/perawat
    //=== HARUS DI SET variabel $regpid di param web atau set ke $this->Q['regpid']
    //=== HARUS DI SET variabel $auth_input di param web atau set ke $this->Q['auth_input'] untuk page input mode
    function check_perm_strict (&$base)/*{{{*/
    {
      $regpid = intval($this->get_var('regpid')); // please set this !!!!
      if ($regpid == 0) return true;
      /**
      if ($this->S['userdata']->pid == -127) 
      {
        echo "DEBUG++++++++++++++++++++++++++++++ NEED INPUT ?:" . $this->get_var('auth_input'). "<br>";
        $base->db->debug = true;
      }
      **/

      //if ($_SESSION['userdata']->is_doctor == 't')
      //{

        $sql = "SELECT MAX(CASE WHEN (a.doctor_id={$_SESSION['userdata']->pid} AND a.is_discharged=false) THEN 1 ELSE 0 END) AS dokter_pj ,
          MAX(CASE WHEN (a.regpid=$regpid AND a.doctor_id={$_SESSION['userdata']->pid} AND a.is_discharged=false) THEN 1 ELSE 0 END) AS current_reg_dr,
          MAX(a.pid) AS pid,
          MAX(CASE WHEN a.is_discharged=false THEN 1 ELSE 0 END) AS aktif
          FROM regpatient a, regpatient b WHERE a.pid=b.pid AND b.regpid=$regpid";
        $rs = $base->dbquery($sql);
        //1a. bila dr penanggung jawab dan registrasinya sama dan belum discharge maka full akses
        if ($rs->fields['current_reg_dr'] == 1)
        {
          return true;
        }
        //1b. bila penanggun jawab dr salahsatu registrasi yg blm disharge dan bukan input maka allow
        if (($rs->fields['dokter_pj'] == 1) && ($this->get_var('auth_input') != 't'))
        {
          return true;
        }

        //2. bila dokter konsul
        $sql = "SELECT * FROM konsul_dokter WHERE pid={$rs->fields['pid']} AND doctor_id={$_SESSION['userdata']->pid} AND coalesce(finish_by,0) = 0
          AND (regpid=$regpid OR '".$this->get_var('auth_input')."' != 't' )";
        $rsc = $base->dbquery($sql);
        if (!$rsc->EOF)
        {
          //aturan sama dgn nomer 1
          if ($rsc->fields['regpid'] == $regpid) // 2.a current reg, full akses
          {
            return true;
          }
          elseif ($this->get_var('auth_input') != 't') //2.b bukan current reg, read only
          {
            return true;
          }
        }

        //3. bila skip_strict_check='a' dan pasien blm disharged maka allow
        $sql = "SELECT skip_strict_check FROM web_users WHERE pid=" . $_SESSION['userdata']->pid;
        $skip_strict_check = $base->dbGetOne($sql);
        if (($skip_strict_check == 'a') && ($rs->fields['aktif'] == 1))
        {
          return true;
        }

        //4. bila skip_strict_check='t' maka allow
        $sql = "SELECT skip_strict_check FROM web_users WHERE pid=" . $_SESSION['userdata']->pid;
        $skip_strict_check = $base->dbGetOne($sql);
        if ($skip_strict_check == 't')
        {
          return true;
        }



      //if ($this->S['userdata']->pid == -127) die('DEBUG HERE:::'.$this->get_var('auth_input'));


      //}

      return false;
     }/*}}}*/

    
    //terkait 1 login 1 id dan force log off =========================== 
    //update last action dan last ip
	function update_user($base,$login_id, $tipe="")/*{{{*/
	{
	    if($tipe=="NULL"){
	        //$recvd["last_action"] = NULL;
		    //$recvd["last_ip"]     = NULL; 
		    $now = date('d-m-Y H:i:s');
		    $ip  = $_SERVER['REMOTE_ADDR'];
		    $recvd["last_action"] = $now;
		    $recvd["last_ip"]     = $ip;
	    }else{
            $now = date('d-m-Y H:i:s');
            $ip  = $_SERVER['REMOTE_ADDR'];
            $recvd["last_action"] = $now; 
            $recvd["last_ip"]     = $ip;
        }
        $sqlvd = "SELECT * FROM web_users WHERE login_id='$login_id'";
		$rsvd  = $base->dbquery($sqlvd);
		$sqlupdvd = $base->db->GetUpdateSql($rsvd,$recvd);
        $ok  = $base->dbquery($sqlupdvd);
        if($ok) $rok='1'; else $rok='-1';
        return $rok;
    }
    
    function cek_paketuser($base,$login_id,$auth="",$from_index="")/*{{{*/
    {
        //cek dulu kalo kosong maka force logout
        if($auth=="auth"){
           $this->cek_force_logout($base,$login_id);
        }
        //cek user
        $cekuser_action = $this->cek_user_action($base,$login_id);
        $cekuser_ip = $this->cek_user_ip($base,$login_id);
        //jika waktunya kurang dari jeda (-1) dan ipnya beda (-1), maka sudah dipakai terkait 1 PC 1 user
        $is_admin = $base->dbGetOne("SELECT is_admin FROM web_users WHERE login_id =" .$login_id);

        if($is_admin != 't'){
        if($cekuser_action=="-1" && $cekuser_ip=="-1"){
                $vlast_ip = $base->dbGetOne("SELECT last_ip FROM web_users WHERE login_id=" . $login_id);
                if($auth=="auth" && $from_index == ''){
                    if($vlast_ip != $_SERVER['REMOTE_ADDR']){
                        die("please wait ...<script language='javascript'>alert('Sesi login anda telah diakhiri karena terdeteksi multiple login dalam 1 akun yang sama.');window.top.location.replace('{$base->kcfg['url']}login.php?mod=mainlogin&submod=&');</script>");
                    }
                }
                if($_SESSION['userdata']->pid != 1){
                    $this->update_user($base,$login_id,"NULL");
                }


                
            //     $_SESSION['userdata'] = '';
            //     $_SESSION['language'] = '';
            //     $_SESSION['template'] = '';
            //     unset($_SESSION['userdata']);
            //     unset($_SESSION['language']);
            //     unset($_SESSION['template']);
            //     session_destroy();

            // die("please wait ...<script language='javascript'>alert('Sesi login anda telah diakhiri karena terdeteksi multiple login dalam 1 akun yang sama.');window.top.location.replace('{$base->kcfg['url']}/login.php?".MYSID."');</script>");

            // die("please wait ...<script language='javascript'>alert('Login Gagal!! User ".$this->P['username']." sudah login dikomputer berbeda ".$vlast_ip."');window.top.location.replace('{$base->kcfg['url']}/login.php?".MYSID."');</script>");
        }
        }
        //update action terkait untuk aksi diatas
        if($auth=="auth"){
            //ketika minus dan plus maka update ulang last action user 
            if($cekuser_action=="-1" && $cekuser_ip=="1"){
                $this->update_user($base,$login_id);
            }
        }
    }

    function cek_paketuser_20210331($base,$login_id,$auth="")/*{{{*/
	{
	    //cek dulu kalo kosong maka force logout
	    if($auth=="auth"){
	       $this->cek_force_logout($base,$login_id);
        }
        //cek user
	    $cekuser_action = $this->cek_user_action($base,$login_id);
        $cekuser_ip = $this->cek_user_ip($base,$login_id);
        //jika waktunya kurang dari jeda (-1) dan ipnya beda (-1), maka sudah dipakai terkait 1 PC 1 user
        /*
        if($cekuser_action=="-1" && $cekuser_ip=="-1"){
            die("please wait ...<script language='javascript'>alert('Login Gagal!! User ".$this->P['username']." sudah login dikomputer berbeda');window.top.location.replace('{$base->kcfg['url']}/login.php?".MYSID."');</script>");
        }*/
        //update action terkait untuk aksi diatas
        if($auth=="auth"){
            //ketika minus dan plus maka update ulang last action user 
            if($cekuser_action=="-1" && $cekuser_ip=="1"){
                $this->update_user($base,$login_id);
            }
        }
    }

    //cek last action
	function cek_user_action($base,$login_id)/*{{{*/
	{
	    //jeda block dari configs, skarang 45 menit
        $jeda = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'jeda_blok_login' ");
        if(!$jeda) $jeda = '45';
        $lastjeda = $base->dbGetOne("SELECT TO_CHAR((last_action+('$jeda minutes'::interval)),'YYYY-mm-dd HH24:ii:ss') FROM web_users WHERE login_id='$login_id' ");
        $now = date('Y-m-d H:i:s');
        //jika null maka positif, skarang > jeda maka positif
        if(($lastjeda=='')||($now>$lastjeda)) $ok='1'; else $ok='-1';
        return $ok;
    }
    //cek last IP
	function cek_user_ip($base,$login_id)/*{{{*/
	{
	    //ipnya
        $lastip = $base->dbGetOne("SELECT last_ip FROM web_users WHERE login_id='$login_id' ");
        $ip = $_SERVER['REMOTE_ADDR'];
        //jika null maka positif, skarang sama lama maka positif, 
        if(($lastip=='')||($lastip==$ip)) $ok='1'; else $ok='-1';
        return $ok;
    }
    //cek force logout
    function cek_force_logout($base,$login_id)/*{{{*/
	{
	    //ipnya
        $rs = $base->dbQuery("SELECT last_action,last_ip FROM web_users WHERE login_id='$login_id' ");
        $last_action = $rs->fields['last_action'];
        $last_ip     = $rs->fields['last_ip'];
        if(($last_action=="")&&($last_ip=="")){
            $this->sub_logout($base);
        }
    }

    function sub_cek_exp_pass($base){
        header('Content-Type: application/json');

        // config expired pass
        $expired_pass = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'setting_expired_pass'");

        $sql = "SELECT * FROM web_users WHERE pid = {$this->S['userdata']->pid}";
        $rs = $base->dbQuery($sql);
        if (!$rs->EOF) {
            $lastUpdate = strtotime($rs->fields['change_pass_time']);
            $now = time();
            $sixMonths = $expired_pass * 30 * 24 * 60 * 60; // 6 bulan dalam detik
        
            if($this->S['userdata']->pid != '1'){
                if (($now - $lastUpdate) > $sixMonths) {
                    // Tampilkan notifikasi atau redirect ke halaman ganti password
                    echo json_encode([
                        'status' => true,
                        'message' => 'change_password',
                        'url' => 'index.php?mod=masterdata_userpass&login_id=&from=uPssd'
                    ]);
                    exit;
                }else{
                    // jika tidak perlu ganti password
                    echo json_encode([
                        'status'  => false,
                        'message' => 'ok'
                    ]);
                    exit;
                }
            }else{
                // jika tidak perlu ganti password
                echo json_encode([
                    'status'  => false,
                    'message' => 'ok'
                ]);
                exit;               
            }
        }else{
            // jika tidak perlu ganti password
            echo json_encode([
                'status'  => false,
                'message' => 'ok'
            ]);
            exit;
        }
    }

    //-- Cek apakah user (langsung atau lewat group) punya akses ke asmid tertentu, dipakai buat notifikasi post-login --//
        //-- pola sama dengan yang dipakai mainmenu.inc.php buat filter menu berdasar permission user --//
        function _has_akses_asmid($base, $asmid)/*{{{*/
        {
                if(!$asmid) return false;
                if($_SESSION['userdata']->is_admin == 't') return true;

                if(is_array($_SESSION['userdata']->group_permission)){
                        foreach($_SESSION['userdata']->group_permission as $v){
                                if(is_array($v) && in_array($asmid, $v)) return true;
                        }
                }

                if(is_array($_SESSION['userdata']->permission)){
                        foreach($_SESSION['userdata']->permission as $v){
                                if(is_array($v) && in_array($asmid, $v)) return true;
                        }
                }

                return false;
        }/*}}}*/
    
}
?>
