<?php
// $Id: masterdata_user.inc.php, v 1.1 2004/09/17 11:32:18 firman Exp $

/**
 * User access control management module.
 *
 * Last edited: 2004/09/17 11:31:50, Firman Wandayandi <firman@php.net>
 */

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
class MasterData_User extends Modules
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
    var $modname = "Akses Aplikasi";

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
    function masterdata_user(&$base,$submenu="")
    {
        if (!defined('BASE_LOADED')) {
            die("masterdata_user: base class not loaded");
        }

        parent::Modules();
        $this->callMethod($base, $submenu, 'masterdata_user');
    }

    // }}}
    // {{{ callMethod()

    /**
     * Call this object method using $submenu, which $submenu not prefixed
     * by 'sub_' word.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu name.
     * @param string $modsname Module sort name.
     *
     * @access protected.
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/17 10:44:36
     */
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

    // }}}

    function sub_view_flow($base) {
        $tpl = $base->_get_tpl('module_flow.html');
        $tpl->assign('IMG','images/masterdata_user_flow.png');
        $this->tpl =& $tpl;
    }

  function sub_masterdata_user_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub.html");
    $tpl->defineDynamicBlock('lst');
    $tpl->Assign(array(
      'SUBMODULENAME' => $base->getLang($this->modname)));

    $menus = array(
          $base->getLang('User') => '?mod=masterdata_user&cmd=list_user&' . MYSID,
          $base->getLang('Group') => '?mod=masterdata_group&cmd=list_group&' . MYSID);

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }/*}}}*/

    /** controller, sub command dari module ini dari param 'cmd',
     *  dibuat spy file xml tdk terlalu banyak
    */
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
        //else return $this->sub_view_flow($base);
    }/*}}}*/

    // {{{ sub_list_user()

    /**
     * Display table list of users.
     *
     * @param object $base An instance of Base object family.
     *
     * @access public
     * @uses _fill_list_users()
     * @see _fill_list_users(), sub_search_user()
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/17 15:16:16
     */
    function sub_list_user($base)/*{{{*/
    {
        // $base->db->debug=true;
        $nama_login = $this->get_var('nama_login');
        $nama_asli = $this->get_var('nama_asli');
        $nama_group = $this->get_var('nama_group');
        $status = $this->get_var('status');
        $wgid = $this->get_var('wgid');
        $addsql = "";
        if($nama_login !=''){
            $addsql .= " AND LOWER(a.login_name) like LOWER('%$nama_login%')";
        }
        if($nama_asli !=''){
            $addsql .= " AND LOWER(b.name_real) like LOWER('%$nama_asli%')";
        }
        if($nama_group !=''){
            $addsql .= "AND LOWER(b.name_real) like LOWER('%$nama_asli%')";
        }
        
        if($status =='t'){
            $addsql_status = "AND is_lock ='f'";
        }
        else if($status =='f'){
            $addsql_status = "AND is_lock ='t'";
        }
        else{
            $addsql_status = "";
        }

        if($wgid!='')
            $sql_filter .= " AND a.webgroups ilike '%i:$wgid;%' ";

        $sql = 'SELECT '.
                    'a.*,b.*, get_name(a.modify_id) AS name_ubah, a.modify_time AS wkt_modify  '.
               'FROM '.
                    'web_users a,person b '.
               'WHERE '.
                    'a.pid = b.pid AND '.
                    "(b.is_emp='t' OR b.is_doctor='t' OR b.is_nurse='t') AND ".
                    "b.is_dead='f' $addsql $addsql_status $sql_filter ORDER BY a.login_id";
        //echo '<pre>'.$sql.'</pre>';
        $this->_fill_list_users($base, $sql);
    }

    function sub_list_user_22juni2020($base)/*{{{*/
    {
        $sql = 'SELECT '.
                    'a.*,b.* '.
               'FROM '.
                    'web_users a,person b '.
               'WHERE '.
                    'a.pid = b.pid AND '.		    
                    "(b.is_emp='t' OR b.is_doctor='t' OR b.is_nurse='t') AND ".
                    "b.is_dead='f' ORDER BY a.login_id";
		#echo '<pre>'.$sql.'</pre>';
        $this->_fill_list_users($base, $sql);
    }

    // }}}

    /** add user */
    function sub_assign_user($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('assign_user.html');
        $tpl->defineDynamicBlock('row');
        $tpl->assign(array(
                    'TITLE' 	=>  $base->getLang('Assign User'),
                    'SID'   	=>  SID,
					'login_id'	=>	$this->get_var('login_id'),
					'key'		=>	$this->get_var('key'),
                    'TUTUP' 	=>  $base->getLang('Tutup'),
					'Nama_Asli'	=>  $base->getLang('nama asli'),
					'Alamat'	=>  $base->getLang('alamat'),
					'Fungsi'	=>  $base->getLang('fungsi'),
                    ));
					
        $sql = "SELECT a.pid,(myconcats(a.name_real,a.name_marga)) AS namaasli
						,a.sex,(myconcats(a.addr_str,myconcats(a.addr_city,myconcats(a.addr_zip,a.addr_province)))) AS alamat
						,b.job_function_title FROM person a,emp b 
				WHERE a.pid=b.pid AND a.pid NOT IN (SELECT c.pid FROM web_users c) 
						AND a.is_dead='f' AND (a.is_doctor='t' OR a.is_nurse='t' OR a.is_emp='t') 
				";
		$key = strtolower($this->get_var('key'));
		$sql .= ($key!='')?" AND (LOWER(a.name_real) LIKE '%%".$key."%%' 
									OR LOWER(a.name_family) LIKE '%%".$key."%%' 
									OR LOWER(b.job_function_title) LIKE '%%".$key."%%' 
									OR LOWER(a.addr_city) LIKE '%%".$key."%%')":"";
		$sql .= " GROUP BY a.pid,a.name_real,a.name_marga,a.sex,a.addr_city,a.addr_zip,a.addr_province,a.addr_str,b.job_function_title 
					ORDER BY LOWER(a.name_real)";#echo '<pre>'.$sql.'</pre>';
        $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
        $rc = $base->dbquery($sql);
        if ($rc->RecordCount()>15) $tpl->assign('PREVNEXT',$l);
        else $tpl->assign('PREVNEXT','');

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
        while (!$rs->EOF)
        {
            $tpl->assignDynamic('row',array(
                        'NAMA'   => ucwords($rs->fields['namaasli']),
                		'SEX'    => $this->get_sex($rs->fields['sex']),
                		'VSEX'   => $this->get_sex_image($rs->fields['sex']),
                        'VALAMAT'   =>  ucwords($rs->fields['alamat']),
                        'VJOBTITLE' =>  ucwords($rs->fields['job_function_title']),
                        'UASSIGN'   =>  '[<a href="?mod=masterdata_useradd&cmd=assign_user_act&pid={PID}&login_id={LOGIN_ID}&{SID}">add user</a>]',
                        'LOGIN_ID'  =>  $login_id,
                        'PID'   =>  $rs->fields['pid'],
                        'SID'   =>  MYSID
                        ));
            $tpl->parseConcatDynamic('row');
            $rs->MoveNext();
        }

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_assign_user_act($base)/*{{{*/
    {
        $pid = $this->get_var('pid');
        $login_id = $this->get_var('login_id');
        die ("<script language='Javascript'>window.opener.location.replace('?mod=masterdata_user&cmd=add_user&pid=$pid&login_id=$login_id&".SID."');window.close();</script>");
    }/*}}}*/

    function sub_add_user($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('add_user.html');
        $tpl->defineDynamicBlock('row');
        $login_id = $this->get_var('login_id');
        $pid = @intval($this->get_var('pid'));
        $sql = "SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli,(myconcats(a.addr_str,myconcats(a.addr_city,myconcats(a.addr_zip,a.addr_province)))) AS alamat,b.job_function_title FROM person a,emp b WHERE a.pid=b.pid AND a.pid=$pid";
        $rs = $base->dbquery($sql);
        //asiign tpl
        $tpl->assign(array(
                    'TITLE' =>  $base->getLang('Assign User'),
                    'NAMA_ASLI' =>  $base->getLang('Nama Asli'),
                    'JOB_TITLE' =>  $base->getLang('Job Title'),
                    'ADDR'  =>  $base->getLang('Alamat'),
                    'LOGIN_NAME'    =>  $base->getLang('Login ID'),
                    'PASS'  =>  $base->getLang('Password'),
                    'CONF_PASS' =>  $base->getLang('Confirm Password'),
                    'IS_ADMIN'  =>  $base->getLang('Is Admin ?'),
                    'WEBGROUPS' =>  $base->getLang('<b>Web Group Access</b>'),
                    'BATAL' =>  $base->getLang('Batal'),
                    'SUBMIT'    =>  $base->getLang('Simpan'),
                    'YA'    =>  $base->getLang('Ya'),
                    'TIDAK' =>  $base->getLang('Tidak'),
                    'SID'   =>  SID,
                    'URLBATAL'  =>  '?mod=masterdata_user&cmd=list_user&'.SID,
                    'PID'   =>  $pid,
                    'VLOGIN_NAME'   =>  $this->get_var('login_name'),
                    'VNAMA_ASLI'    =>  $rs->fields['namaasli'],
                    'VJOB_TITLE'    =>  $rs->fields['job_function_title'],
                    'VADDR' =>  $rs->fields['alamat']
                    ));
        $sql = "SELECT * FROM web_group ORDER BY LOWER(wgname)";
        $rs = $base->dbQuery($sql);

        if($rs->EOF)
        {
            $tpl->assign('row','');
        }

        $data_grup = $base->dbquery("SELECT * FROM web_users WHERE pid = ".$pid);
        $webgroups = unserialize($data_grup->fields['webgroups']);
        $gudang = unserialize($data_grup->fields['gudang']);
        
        $label_gudang = '';
        $txt_kode_gudang = implode($gudang, ';');
        if ($gudang) {
            foreach ($gudang as $key => $kode) {
                if ($kode) {
                    $nama_gudang = $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d = ".$kode);
                    $label_gudang .= '<p id="label-'.$kode.'">'.$nama_gudang.'</p>';
                    // $txt_kode_gudang .= $kode.';';
                }
            }
        }

        $data_auth = $base->dbquery("SELECT b.autgid,b.description FROM auth a ,auth_group b WHERE a.autgid = b.autgid AND pid =  ".$pid);
        $label_auth = '';
        $txt_kode_auth = '';
        while (!$data_auth->EOF) {
            $autgid = $data_auth->fields['autgid'];
            $nama_auth = $data_auth->fields['description'];
            $label_auth .= '<p id="label-'.$autgid.'">'.$nama_auth.'</p>';
            $txt_kode_auth .= $autgid.';';
            $data_auth->moveNext();
        }
        
        $tpl->assign(array(
            'VLOGIN_NAME' => $data_grup->fields['login_name'],
            'label_gudang' => $label_gudang,
            'label_auth' => $label_auth,
            'txt_kode_gudang' => $txt_kode_gudang,
            'txt_kode_auth' => $txt_kode_auth,
            'login_id' => $login_id,
        ));


        $no=0;
        while(!$rs->EOF)
        {
            $no +=1;
            if ($login_id) {
                if (in_array($rs->fields['wgid'], $webgroups)) {
                    $check = 'checked';
                }else{
                    $check = '';
                }
            }
            $tpl->assignDynamic('row',array(
                                'VNO' => $no+1,
                                'WGNAME'    => ucwords($rs->fields['wgname']).'<br>',
                                'WGID'  => $rs->fields['wgid'],
                                'CHECK'=> $check,
                                ));

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
            $no++;
        }

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_add_user_act($base)/*{{{*/
    {
        // if ($this->S['userdata']->pid == 1) $base->db->debug=true;
				$base->db->beginTrans();
        $pid = $this->get_var('pid');
        $login_id = $this->get_var('login_id');
        $login_name = $this->get_var('login_name');
        $pass = md5($this->get_var('pass'));
        $mc_id = $_SESSION['userdata']->pid;
        $is_admin = $this->get_var('is_admin');
        $wg = $this->P['webgroups'];
        if (is_array($wg)) $webgroups=serialize($wg);
        else $webgroups='';

        $kode_gk = $this->get_var('kode_gk');
        $otorisasi = $this->get_var('otorisasi');
        $arr_gudang = explode(';', $kode_gk);
        $arr_auth = explode(';', $otorisasi);

        if (!$login_id) {
            //sql insert into web users
    //		echo $webgroups;
            $sql = "INSERT INTO web_users(pid,login_name,login_pass,is_admin,modify_id,create_id,webgroups) VALUES($pid,'{$login_name}','{$pass}','{$is_admin}',$mc_id,$mc_id,'{$webgroups}')";
    //		echo "<pre>$sql</pre>";
    		// die();
            $rs = $base->dbquery($sql);
            $gudang = $base->dbquery("UPDATE web_users SET gudang = '".serialize($arr_gudang)."' WHERE pid = ".$pid);
            foreach ($arr_auth as $key => $val) {
                if ($val!='') {
                    $auth = $base->dbquery("INSERT INTO auth (autgid,pid,create_id) VALUES ($val,$pid,".$this->S['userdata']->pid.")");
                }
            }
        }else{
            $sql = "UPDATE web_users SET pid = $pid,
                                         login_name = '{$login_name}',
                                         login_pass = '{$pass}',
                                         is_admin = '{$is_admin}',
                                         modify_id = $mc_id,
                                         gudang = '".serialize($arr_gudang)."',
                                         webgroups = '{$webgroups}'
                    WHERE login_id = ".$login_id;
            $rs = $base->dbquery($sql);
            $del_curr_data_auth = $base->dbquery("DELETE FROM auth WHERE pid = ".$pid);
            foreach ($arr_auth as $key => $val) {
                if ($val!='') {
                    $auth = $base->dbquery("INSERT INTO auth (autgid,pid,create_id) VALUES ($val,$pid,".$this->S['userdata']->pid.")");
                }
            }
        }

				if ($base->db->debug) {
					$base->db->rollbackTrans();
					die('DEBUG');
				}

				$base->db->commitTrans();

        die("<script language='JavaScript'>window.location.replace('?mod=masterdata_user&cmd=list_user&".SID."');</script>");
    }/*}}}*/


    /** data lengkap */
    function sub_data_lengkap($base)/*{{{*/
    {
        $loginid = $this->get_var('login_id');
        $tpl = $base->_get_tpl('user_datadetail.html');
        $sql = "SELECT a.*,myconcats(b.name_real,b.name_marga) AS nama_asli FROM web_users a,person b WHERE a.pid=b.pid AND a.login_id=$loginid";
        $rs = $base->dbquery($sql);
        $webgroups='';
        if ($rs->fields['webgroups'])
        {
            $wg = unserialize($rs->fields['webgroups']);
      if (!is_array($wg)) $wg = array();
            reset($wg);
            while (list($key, $val) = each($wg))
            {
            if ($webgroups) $webgroups.='<br>';
                $webgroups.='- '.$base->dbGetOne("SELECT wgname FROM web_group WHERE wgid=$key");
            }
        }
        $permission='';
        if ($rs->fields['permission'])
        {
            $per = unserialize($rs->fields['permission']);
      if (!is_array($per)) $per = array();
            reset($per);
            while (list($key, $val) = each($per))
            {
                reset($val);
                $parent_done=FALSE;
                $child_first=FALSE;
                while (list($k, $v) = each($val))
                {
                    if ($k==0)
                    {
                        if ($permission) $permission.='<br>';
                        $permission.='<b>� '.$base->dbGetOne("select modtitle from appmodule where amid=$v").' (<i>semua</i>) </b>';
                        $parent_done=TRUE;
                    }
                    elseif ((!$parent_done)&&(!$child_first))
                    {
                        if ($permission) $permission.='<br>';
                        $permission.='<b>� '.$base->dbGetOne("select modtitle from appmodule where amid=$key").'</b>';
                        $child_first=TRUE;
                        if ($permission) $permission.='<br>';
                        $permission.='- '.$base->dbGetOne("select description from appsubmodule where asmid=$k");
                    }
                    elseif ((!$parent_done)&&($child_first))
                    {
                        if ($permission) $permission.='<br>';
                        $permission.='- '.$base->dbGetOne("select description from appsubmodule where asmid=$k");
                    }
                }
            }
        }
        $tpl->assign(array(
                    'NAMA_ASLI' => $base->getlang('Nama Asli'),
                    'VNAMA_ASLI' => ucwords($rs->fields['nama_asli']),
                    'LOGIN_NAME' => $base->getlang('Nama Login'),
                    'VLOGIN_NAME' => ucwords($rs->fields['login_name']),
                    'PERMISSION' => $base->getlang('Akses')." [Access Permission]",
                    'VPERMISSION' => ucwords($permission),
                    'IS_ADMIN' => $base->getlang('Is Admin ?'),
                    'VIS_ADMIN' => ($rs->fields['is_admin']=='t')?$base->getLang('Ya'):$base->getLang('Tidak'),
                    'IS_LOCK' => $base->getlang('Disable ?'),
                    'VIS_LOCK' => ($rs->fields['is_lock']=='t')?$base->getLang('Ya'):$base->getLang('Tidak'),
                    'WEBGROUPS' => $base->getlang('WebGroups'),
                    'VWEBGROUPS' => ucwords($webgroups),
                    'TITLE' =>  $base->getLang('Data Lengkap User'),
                    'KEMBALI'   =>  $base->getlang('Kembali')
                    ));
        $this->tpl = $tpl;
    }/*}}}*/

    /** edit akses*/
    function sub_edit_akses_old($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('user_hakakses.html');
        $tpl->defineDynamicBlock(array('row'));
        $login_id = $this->get_var('login_id');
		//echo "$login_id";

        $act = ($login_id !='')? 'edit':'add';

         $tpl->assign(array(
			'TITLE'    => ucwords($act).' '.$base->getLang('Hak akses'),
            'VLOGIN_ID'=>$login_id,
            'VACT' =>$act,
            'NAMALOG'   =>  $base->getLang('Nama Login'),
            'NAMAASLI'  =>  $base->getLang('Nama Asli'),
            'VNAMALOG'  =>  $base->dbgetOne("SELECT login_name FROM web_users WHERE login_id=$login_id"),
            'VNAMAASLI' =>  ucwords($base->dbgetOne("SELECT (myconcats(b.name_real,b.name_marga)) AS namaasli FROM web_users a,person b WHERE a.login_id=$login_id AND a.pid=b.pid")),
			'Kembali'=>$base->getLang('kembali'),
            'SID'    => MYSID
            ));
        $permission = $base->dbgetOne("SELECT permission FROM web_users WHERE login_id=$login_id");
        if ($permission)
        {
            $wuperm = unserialize($permission);
        }

//      $sql = "select a.*,b.modtitle from appsubmodule a,appmodule b where a.amid=b.amid order by amid";
        $sql = "select a.*,b.modtitle,(SELECT COUNT(c.asmid) FROM appsubmodule c WHERE c.amid=b.amid) as maxnum from appsubmodule a,appmodule b where a.amid=b.amid AND asmid <> 3894 order by amid, description";
        $rs = $base->dbquery($sql);

        if($rs->EOF)
        {
            $tpl->assign('row','');
        }

        $no=-1;
        while(!$rs->EOF)
        {
//          $max=$base->dbGetOne("SELECT COUNT(asmid) FROM appsubmodule WHERE amid=".$rs->fields['amid']." GROUP BY amid");
      		$max = $rs->fields['maxnum'];
            if($amid == $rs->fields['amid'])
            { 
                if ($wuperm[$rs->fields['amid']][$rs->fields['asmid']]==$rs->fields['asmid']) $check='CHECKED';
                else $check='';
                $tpl->assignDynamic('row',array(
                                                'VNO' => $no,
                                                'VMO' => $mo,
                                                'VMAX'  =>  $max,
                                                'VMOD'=> '',
                                                'VDESC' => ucwords($rs->fields['description']),
                                                'VASMID'    => $rs->fields['asmid'],
                                                'CHECK'=> $check
                                                ));
            }else{
                $mo=0;
                $no++;
                if ($wuperm[$rs->fields['amid']][0]==$rs->fields['amid']) $check1='CHECKED';
                else $check1='';
                if ($wuperm[$rs->fields['amid']][$rs->fields['asmid']]==$rs->fields['asmid']) $check='CHECKED';
                else $check='';
                $tpl->assignDynamic('row',array(
                                          'VMOD'=>"<tr><td align=\"left\" class=\"linebuttom_grey\" bgcolor=\"#E2E2E2\"><a href=\"#\" onClick=\"showHide($no,$max,this);return false;\">[+]</a><input type=\"checkbox\" name=\"asmid[{VAMID}][0]\" id=\"t[$no][$mo]\" value=\"{VAMID}\" $check1 onclick=\"toogle_child(this,$no,$max);\" class=\"small_checkbox\"><strong>".ucwords($rs->fields['modtitle']). "</strong> </td></tr>",
                                                    'VDESC' => ucwords($rs->fields['description']),
                                                    'VNO' => $no,
                                                    'VMO' => $mo+1,
                                                    'VMAX'  =>  $max,
                                                    'VAMID' => $rs->fields['amid'],
                                                    'VASMID'    =>$rs->fields['asmid'],
                                                    'check'=>$check
                                                    ));
                $mo++;
            }
            $mo++;
            $amid = $rs->fields['amid'];
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $this->tpl = $tpl;
    }/*}}}*/
	
	function sub_edit_akses($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('user_hakakses.html');
        $tpl->defineDynamicBlock(array('row'));
        $login_id = $this->get_var('login_id');
        $askep_only = $this->get_var('askep_only');

        $act = ($login_id !='')? 'edit':'add';

        $tpl->assign(array(
      		'TITLE'    => ucwords($act).' '.$base->getLang('Hak akses'),
            'VLOGIN_ID'=>$login_id,
            'VACT' =>$act,
            'NAMALOG'   =>  $base->getLang('Nama Login'),
            'NAMAASLI'  =>  $base->getLang('Nama Asli'),
            'VNAMALOG'  =>  $base->dbgetOne("SELECT login_name FROM web_users WHERE login_id=$login_id"),
            'VNAMAASLI' =>  ucwords($base->dbgetOne("SELECT (myconcats(b.name_real,b.name_marga)) AS namaasli FROM web_users a,person b WHERE a.login_id=$login_id AND a.pid=b.pid")),
			'Kembali'=>$base->getLang('kembali'),
            'SID'    => MYSID
        ));
        $permission = $base->dbgetOne("SELECT permission FROM web_users WHERE login_id=$login_id");
        if ($permission)
        {
            $wuperm = unserialize($permission);
        }
		
	/*	echo '<pre>';
		print_r($wuperm);
	echo '</pre>';*/

//      $sql = "select a.*,b.modtitle from appsubmodule a,appmodule b where a.amid=b.amid order by amid";
        $sql = "select a.*,b.modtitle,(SELECT COUNT(c.asmid) FROM appsubmodule c WHERE c.amid=b.amid) as maxnum from appsubmodule a,appmodule b
        LEFT JOIN appmenu c ON (c.apmid = b.amid)
         where a.amid=b.amid 
	--AND c.is_show = 't'  
	order by amid ASC,description ASC";
        $rs = $base->dbquery($sql);

        if($rs->EOF)
        {
            $tpl->assign('row','');
        }

        $no=-1;
        while(!$rs->EOF)
        {
//          $max=$base->dbGetOne("SELECT COUNT(asmid) FROM appsubmodule WHERE amid=".$rs->fields['amid']." GROUP BY amid");
							
      		$max = $rs->fields['maxnum'];
            if($amid == $rs->fields['amid'])
            {
				if ($wuperm[$rs->fields['amid']][0]==$rs->fields['amid'])
				{
					 $check='CHECKED';
				}
				else
				{
					if ($wuperm[$rs->fields['amid']][$rs->fields['asmid']]==$rs->fields['asmid']) $check='CHECKED';
					else $check='';
				}
					
                $tpl->assignDynamic('row',array(
                                                'VNO' => $no,
                                                'VMO' => $mo,
                                                'VMAX'  =>  $max,
                                                'VMOD'=> '',
                                                'VDESC' => ucwords($rs->fields['description']),
                                                'VASMID'    => $rs->fields['asmid'],
                                                'CHECK'=> $check
                                                ));
            }else{
                $mo=0;
                $no++;
                
				
				if ($wuperm[$rs->fields['amid']][0]==$rs->fields['amid'])
				{
					 $check1='CHECKED';
					 $check='CHECKED';
                }
				else
				{
					 $check1='';
				
					if ($wuperm[$rs->fields['amid']][$rs->fields['asmid']]==$rs->fields['asmid']) 
						$check='CHECKED';
					else 
						$check='';
				}
				                

				$disp = ($askep_only == 't' && $rs->fields['amid'] <> 34) ? 'none' : '';
				$tpl->assignDynamic('row',array(
					'VMOD'=>"<tr style=\"display: $disp;\"><td align=\"left\" class=\"linebuttom_grey\" bgcolor=\"#E2E2E2\"><a href=\"#\" onClick=\"showHide($no,$max,this);return false;\">[+]</a><input type=\"checkbox\" name=\"asmid[{VAMID}][0]\" id=\"t[$no][$mo]\" value=\"{VAMID}\" $check1 onclick=\"toogle_child(this,$no,$max);\" class=\"small_checkbox\"><strong>".ucwords($rs->fields['modtitle']). "</strong> </td></tr>",
					'VDESC' => ucwords($rs->fields['description']),
					'VNO' => $no,
					'VMO' => $mo+1,
					'VMAX'  =>  $max,
					'VAMID' => $rs->fields['amid'],
					'VASMID'    =>$rs->fields['asmid'],
					'CHECK'=>$check
                ));
                $mo++;
            }
            $mo++;
            $amid = $rs->fields['amid'];
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_akses_user_act($base)/*{{{*/
    {
//	if($this->S['userdata']->pid==1)$base->db->debug=true;
        $login_id = $this->get_var('login_id');
        $act = $this->get_var('act');
        $wuperm = $this->P['asmid'];
		
        $modid = $_SESSION['userdata']->pid;
        if ($act=='edit')
        {
            $permission = serialize($wuperm);
			
/*	    echo '<pre>';
		print_r($wuperm);
	    echo '</pre>';			*/
            //edit
            $sql = "UPDATE web_users SET permission='$permission',modify_id=$modid,modify_time='NOW()' WHERE login_id=$login_id";
			//echo "$sql";
			//die($permission);
            $rs = $base->dbquery($sql);
        }
        die("<script language='JavaScript'>window.location.replace('?mod=masterdata_user&cmd=list_user&".SID."');</script>");
    }/*}}}*/

    /** group user*/
    function sub_edit_group($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('edit_group.html');
        $tpl->defineDynamicBlock(array('row'));
        $login_id = $this->get_var('login_id');
		$row = $this->get_var('row');
		$act = ($login_id !='')? 'edit':'add';

         $tpl->assign(array(
		 'VROW' =>$row,
      'TITLE'    => ucwords($act).$base->getLang(' User Group'),
            'VLOGIN_ID'=>$login_id,
            'VACT' =>$act,
            'NAMALOG'   =>  $base->getLang('Nama Login'),
            'NAMAASLI'  =>  $base->getLang('Nama Asli'),
            'VNAMALOG'  =>  $base->dbgetOne("SELECT login_name FROM web_users WHERE login_id=$login_id"),
            'VNAMAASLI' =>  ucwords($base->dbgetOne("SELECT (myconcats(b.name_real,b.name_marga)) AS namaasli FROM web_users a,person b WHERE a.login_id=$login_id AND a.pid=b.pid")),
			'Kembali'=>$base->getLang('kembali'),
            'SID'    => SID
            ));
        $webgroups = $base->dbgetOne("SELECT webgroups FROM web_users WHERE login_id=$login_id");
        if ($webgroups)
        {
            $wg = unserialize($webgroups);
        }


        $sql = "SELECT * FROM web_group ORDER BY wgname";
        $rs = $base->db->SelectLimit($sql,200);

        if($rs->EOF)
        {
            $tpl->assign('row','');
        }

        $no=0;
        while(!$rs->EOF)
        {			
            $no +=1;			
            if ($wg[$rs->fields['wgid']]==$rs->fields['wgid']) $check='CHECKED';
            else $check='';
            $tpl->assignDynamic('row',array(
                                                    //'VNO' => $no+1,
													'VNO' => $no,
                                                    'WGNAME'    => ucwords($rs->fields['wgname']),
                                                    'WGID'  => $rs->fields['wgid'],
                                                    'check'=> $check
                                                    ));

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
            //$no++;
        }

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_group_user_act($base)/*{{{*/
    {
        $login_id = $this->get_var('login_id');
        $act = $this->get_var('act');
		$row = $this->get_var('row');
        $wg = $this->P['webgroups'];
        $modid = $_SESSION['userdata']->pid;
        if ($act=='edit')
        {
            $webgroups = serialize($wg);
            //edit
            $sql = "UPDATE web_users SET webgroups='$webgroups',modify_id=$modid,modify_time='NOW()' WHERE login_id=$login_id";
            $rs = $base->dbquery($sql);
        }

        die("<script language='JavaScript'>window.location.replace('?mod=masterdata_user&cmd=list_user&row=".$row."&".MYSID."');</script>");
    }/*}}}*/

    /** edit userpass&is_admin*/
    function sub_edit_passuser($base)/*{{{*/
    {
        $loginid = intval($this->get_var('login_id'));
        $from = $this->get_var('from');
	if($loginid==0)
        {
            $loginid = $this->S['userdata']->login_id;
        }

        $tpl = $base->_get_tpl('user_gantipass.html');
        $rs = $base->dbquery("SELECT * FROM web_users WHERE login_id=$loginid");
        //$check = $base->dbGetOne("SELECT is_admin FROM web_users WHERE login_id=$loginid");
        $check = $rs->fields['is_admin'];
        $skip = $rs->fields['skip_strict_check'];
        $check1=$check2='';
        $check1s=$check2s='';
        if ($check=='t') $check1='CHECKED';
        else $check2='CHECKED';

        if ($skip=='t') $check1s='CHECKED';
        elseif ($skip == 'a') $check3s='CHECKED';
        else $check2s='CHECKED';

        if ($_SESSION['userdata']->is_admin=='t')
        {
			if($check=='t' && $loginid != $_SESSION['userdata']->login_id && $_SESSION['userdata']->login_id != 1)
			{
				//maka superuser hendak mengubah pass data superuser lain atau admin
				htmldie(''.$base->getLang('Tidak Dapat mengubah akses admin').'.');
			}
		
            $is_admin = '<fieldset class="hlf">
                            <div>
        					<label>'.$base->getLang('Admin ?').'</label>
          					<span>
         						 <input type="radio" name="is_admin" value="t" '.$check1.'>
        							'.$base->getLang('Ya').'
           						 <input type="radio" name="is_admin" value="f" '.$check2.'>
        							'.$base->getLang('Tidak').' </td>
                            </span>
            			</fieldset>
                  <fieldset class="hlf"><div><label>Allow View Medical Records ?</label>
                  <span>
                  <input type="radio" name="skip_strict" value="t" '.$check1s.'>All Patient
                  <input type="radio" name="skip_strict" value="a" '.$check3s.'>All Active Patient
                  <input type="radio" name="skip_strict" value="f" '.$check2s.'>by User Access
                  </span>
                  </fieldset>
                  ';
						$is_user = '';
			//if($check=='t' && $_SESSION['userdata']->login_id!=1)
			if(($check=='t' && $_SESSION['userdata']->login_id!=1) || ($loginid==1 && $_SESSION['userdata']->login_id==1))			
			{
				$is_user = '<fieldset class="hlf">
							<div>
								<label>'.$base->getLang("Pass Lama").'</label>
								<input type="password" name="old_pass" id="old_pass" size="15">
                                <i id="showPassIcon_old_pass" class="fa fa-eye field-icon" title="Tampilkan Password" onclick="show_hide_pass(\'old_pass\',\'t\')"></i>
                                <i id="hidePassIcon_old_pass" style="display:none;" class="fa fa-eye-slash field-icon" title="Sembunyikan Password" onclick="show_hide_pass(\'old_pass\',\'f\')"></i>
							</div>
							</fieldset>';
			}			
        }
        else 
		{
			$is_admin = '';
			$is_user = '<fieldset class="hlf"><div>
							<label>'.$base->getLang("Pass Lama").'</label>
							<input type="password" name="old_pass" id="old_pass" size="15">
                            <i id="showPassIcon_old_pass" class="fa fa-eye field-icon" title="Tampilkan Password" onclick="show_hide_pass(\'old_pass\',\'t\')"></i>
                            <i id="hidePassIcon_old_pass" style="display:none;" class="fa fa-eye-slash field-icon" title="Sembunyikan Password" onclick="show_hide_pass(\'old_pass\',\'f\')"></i>
							</div>
						</fieldset>';
		}
        $auto_notif = '<label class="text-danger" style="font-size: 12px; font-weight: bold; float: left;">*AUTO CEK DEMI KEAMANAN AKUN</label>';
	$alert_notif = '<div class="messages danger"> <i class="fa fa-warning"></i> Mohon perhatian, Anda belum melakukan perubahan kata sandi sejak tanggal pembaruan terakhir. Demi keamanan akun, harap segera mengganti kata sandi Anda.</div>';
	$tpl->assign(array(
		'TITLE' =>  $base->getLang('Edit/ Ganti Password'),
		   // 'VTYPEINPUT' => ($this->get_var('login_id')=='') ? 'text' : 'hidden',
		//   'VDISPINPUT' => ($this->get_var('login_id')=='') ? 'none' : '',
		    'VTYPEINPUT' => ($this->get_var('login_id')=='') ? 'text' : 'text',
                    'VDISPINPUT' => ($this->get_var('login_id')=='') ? 'none' : 'none',
                    'VTIPEAKSES' => ($this->get_var('login_id')=='') ? '1' : '2',
                    'MSG'   =>  $this->errmsg,
                    'IS_ADMIN'  =>  $is_admin,
					'IS_USER'	=> 	$is_user,
                    'NAMA_ASLI' =>  $base->getLang('Nama User'),
                    'LOG_NAME'  =>  $base->getLang('Login User'),
                    'PASS_LAMA' =>  $base->getLang('Pass Lama'),
                    'PASS'  =>  $base->getLang('Pass Baru'),
					'Tutup'=>  $base->getLang('tutup'),
                    'KONF_PASS' =>  $base->getLang('Konfirmasi Pass Baru'),
					'Password_Baru_tidak_sama'=>$base->getLang('pass baru tidak sama'),
                    'VNAMA_ASLI'    =>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a,web_users b WHERE b.login_id=$loginid AND a.pid=b.pid")),
                    'VLOGID'    =>  $loginid,
                    'SID'   =>  SID,
                    'VLOGIN_NAME'   =>  $base->dbGetOne("SELECT login_name FROM web_users WHERE login_id=$loginid"),
                    'SUBMIT'    =>  $base->getLang('Simpan'),
                    'VBTN_CLOSE' => $from != 'uPssd' ? '<input class="btn btn-default" type="button" name="cancel" value="'. $base->getLang('tutup').' Window" onclick="window.close();">' : '',
		    'VNOTIF_AUTOCEK' => $from == 'uPssd' ? $auto_notif : '',
		    'VALER' => $from == 'uPssd' ? $alert_notif : ''
                    ));

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_edit_passuser_act($base)   /*{{{*/
    {
        //$base->db->debug = true;
        $loginid = $this->get_var('login_id');
        $passbaru =md5($this->get_var('pass'));
        $is_admin = $this->get_var('is_admin');
        $skip_strict_check = $this->get_var('skip_strict');
	
	    $tipe_akses = $this->get_var('tipe_akses');
        $loginname  = $this->get_var('login_name');
        $old_pass = $this->get_var('old_pass');

        if ($is_admin == '') $is_admin = 'f';

        // === 1. Cek minimum length ===
        if (strlen($this->get_var('pass')) < 8) {
				die("<script language='javascript'>window.alert('".$base->getLang('Password minimal 8 karakter.')."\\n".$base->getLang('Silahkan ulangi lagi')."');document.location='?mod=masterdata_userpass&login_id=&from=uPssd&".MYSID."';</script>");
        }

        if(isset($old_pass) && empty($old_pass)){
                die("<script language='javascript'>window.alert('".$base->getLang('Password lama belum diisi')."\\n".$base->getLang('Silahkan ulangi lagi')."');document.location='?mod=masterdata_userpass&login_id=$loginid&".MYSID."';</script>");
        }

        //admin tdk bisa di ubah akses nya
        if (($loginid == 1) && ($_SESSION['userdata']->login_id == 1) && ($is_admin=='f'))
        {
            htmldie(''.$base->getLang('Tidak Dapat mengubah akses admin.').'');
        }

        //user hanya bisa ngubah pass nya sendiri ...
        if ($_SESSION['userdata']->is_admin == 'f')
        {
            if ($loginid != $_SESSION['userdata']->login_id)
            {
                htmldie(''.$base->getLang('Anda hanya dapat mengubah password Anda sendiri').'');
            }
        }
		
		// check dulu bila admin/user mengubah passwordnya sendiri maka periksa pass lamanya
		if($loginid == $_SESSION['userdata']->login_id)
		{
			$old_pass = md5($this->get_var('old_pass'));
			$real_old_pass = $base->dbGetOne("select login_pass from web_users where login_id='".$_SESSION['userdata']->login_id."'");
			if($old_pass != $real_old_pass)
			{
				die("<script language='javascript'>window.alert('".$base->getLang('Password lama masih salah')."\\n".$base->getLang('Silahkan ulangi lagi')."');document.location='?mod=masterdata_userpass&login_id=$loginid&".MYSID."';</script>");
			}
		}

        // === 2. Cek minimum age (1 hari) ===
        $sql_cek = $base->dbQuery("SELECT change_pass_time FROM web_users WHERE login_id = '".$_SESSION['userdata']->login_id."'");

        if (!$sql_cek->EOF) {

            $lastUpdate = strtotime($sql_cek->fields['change_pass_time']);


            $diff = (time() - $lastUpdate) / 86400; // selisih hari
            if ($diff < 1) { // Ganti ke 180 hari (6 bulan)
                die("<script language='javascript'>window.alert('".$base->getLang('Password hanya bisa diganti jika sudah lebih dari 1 hari.')."\\n".$base->getLang('Silahkan ulangi lagi')."');document.location='?mod=masterdata_userpass&login_id=&from=uPssd&".MYSID."';</script>");
            }
        }

        // cek apakah password nya sama dengan yang lama
        // if($this->get_var('pass') === $old_pass){
        //     die("<script language='javascript'>window.alert('".$base->getLang('Password tidak boleh sama dengan password yang lama.')."\\n".$base->getLang('Silahkan ulangi lagi')."');document.location='?mod=masterdata_userpass&login_id=&from=uPssd&".MYSID."';</script>");

        // }



        // cek password_history 12 terakhir
        $passmd5 = $passbaru;
        // Ambil 12 password terakhir yang berumur kurang dari 6 bulan
        $sql_ph12 = $base->dbquery("
            SELECT password, type, created_at 
            FROM password_history 
            WHERE pid = '".$this->S['userdata']->pid."' 
            AND created_at > NOW() - INTERVAL '6 months'
            ORDER BY created_at DESC
        ");

        while (!$sql_ph12->EOF) {

            $passOld = trim($sql_ph12->fields['password']);
            $type    = strtolower($sql_ph12->fields['type']);
            if (($type == 'text' && strcasecmp($this->get_var('pass'), $passOld) == 0) ||
                    ($type == 'md5' && $passmd5 == $passOld)) {
                die("<script language='javascript'>
                    window.alert('".$base->getLang('Password tidak boleh sama dengan password yang pernah digunakan dalam 6 bulan terakhir.')."\\n".$base->getLang('Silahkan ulangi lagi')."');
                    document.location='?mod=masterdata_userpass&login_id=&from=uPssd&".MYSID."';
                </script>");
            }

            $sql_ph12->MoveNext();
        }



        

	    // cek jika ada perubahan user login 
        if($loginname != $this->S['userdata']->login_name && $tipe_akses == 1) {

            // cek ada user login sudah terpakai 

            $cek = $base->dbGetOne("SELECT 1 FROM web_users WHERE lower(login_name) = lower('".$loginname."')");

            if($cek) {

                die("<script language='javascript'>window.alert('".$base->getLang('User Login sudah terpakai')."\\n".$base->getLang('Silahkan ulangi lagi')."');document.location='?mod=masterdata_userpass&login_id=$loginid&".MYSID."';</script>");
            }
        }

		
		$modid = $_SESSION['userdata']->pid;
        if ($this->get_var('pass'))
        {
            $sql="UPDATE web_users SET login_name='{$loginname}',login_pass='{$passbaru}',is_admin='{$is_admin}', skip_strict_check='{$skip_strict_check}', modify_id=$modid,modify_time='NOW()',change_pass_time='NOW()' WHERE login_id=$loginid";
          	$rs=$base->dbquery($sql);
            $new_pass = $this->get_var('pass');
            // insert history password
            $sql_history = "INSERT INTO password_history (pid,password,type) VALUES ($modid,'$passbaru','md5')";
                        $rs_history = $base->dbquery($sql_history);
            /*
            die("Password telah diganti ...<script language='JavaScript'>window.opener.location.replace('?mod=masterdata_user&cmd=list_user&".SID."');window.close();</script>");
	     */
	    die("<html><body>".$base->getLang('Password telah diganti')."
<script>
if (window.opener) {
    window.opener.location.reload();
    window.close();
} else {
    window.location.href = 'index.php';
}
</script></body></html>");

	}

        //hanya admin yg bisa ubah akes perm admin ...
        if ($_SESSION['userdata']->is_admin == 't')
        {
            $sql="UPDATE web_users SET is_admin='{$is_admin}',modify_id=$modid,modify_time='NOW()' WHERE login_id=$loginid";
          	$rs=$base->dbquery($sql);
        }
		/*
        die("<script language='JavaScript'>window.opener.location.replace('?mod=masterdata_user&cmd=list_user&".SID."');window.close();</script>");
		*/
		die("<script language='JavaScript'>window.opener.location.reload();window.close();</script>");
    }/*}}}*/

    /** hapus user*/
    function sub_hapus_user($base)/*{{{*/
    {
        $loginid = $this->get_var('login_id');
        $tpl = $base->_get_tpl('user_hapus.html');
        $tpl->assign(array(
                    'TITLE' =>  $base->getLang('Hapus')." User",
                    'MSG'   =>  ($this->errmsg=='')?''.$base->getLang('Apakah benar user berikut ini akan dihapus?').'':$this->errmsg,
                    'NAMA_ASLI' =>  $base->getLang('Nama User'),
                    'LOG_NAME'  =>  $base->getLang('Login User'),
                    'PASS_ADMIN'    =>  $base->getLang('Pass Admin'),
                    'VNAMA_ASLI'    =>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a,web_users b WHERE b.login_id=$loginid AND a.pid=b.pid")),
                    'VLOGID'    =>  $loginid,
                    'SID'   =>  SID,
                    'VLOGIN_NAME'   =>  $base->dbGetOne("SELECT login_name FROM web_users WHERE login_id=$loginid"),
                    'SUBMIT'    =>  $base->getLang('Hapus'),
					'Batal'=>$base->getLang('batal'),
                    ));

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_hapus_user_act($base)/*{{{*/
    {
        $loginid = $this->get_var('login_id');
        $login_idadmin = $_SESSION['userdata']->login_id;
        $passadmin =md5($this->get_var('pass_admin'));
        if ($passadmin==$base->dbGetOne("SELECT login_pass FROM web_users WHERE is_admin='t' AND login_id=$login_idadmin"))
        {
            $sql="DELETE FROM web_users WHERE login_id=$loginid";
          $rs=$base->dbquery($sql);
            die("User telah dihapus ...<script language='JavaScript'>window.opener.location.replace('?mod=masterdata_user&cmd=list_user&".SID."');window.close();</script>");
        }
        else
        {
            $this->errmsg = 'Password Admin Salah...';
            $this->sub_hapus_user($base);
        }
    }/*}}}*/

    /** disable user */
    function sub_disable_user($base)/*{{{*/
    {
        $loginid = $this->get_var('login_id');
        $tpl = $base->_get_tpl('user_disable.html');
        $check1=$check2='';
        if ($base->dbGetOne("SELECT is_lock FROM web_users WHERE login_id=$loginid")=='t') $check1='CHECKED';
        else $check2='CHECKED';

        $tpl->assign(array(
                    'TITLE' =>  $base->getLang('Disable User'),
                    'YA'    =>  $base->getLang('Ya'),
                    'TIDAK' =>  $base->getLang('Tidak'),
                    'CHECK1'    =>  $check1,
                    'CHECK2'    =>  $check2,
                    'IS_LOCK'   =>  $base->getLang('Disable ?'),
                    'MSG'   =>  $this->errmsg,
                    'NAMA_ASLI' =>  $base->getLang('Nama User'),
                    'LOG_NAME'  =>  $base->getLang('Login User'),
                    'PASS_ADMIN'    =>  $base->getLang('Pass Admin'),
                    'VNAMA_ASLI'    =>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a,web_users b WHERE b.login_id=$loginid AND a.pid=b.pid")),
                    'VLOGID'    =>  $loginid,
                    'SID'   =>  SID,
                    'VLOGIN_NAME'   =>  $base->dbGetOne("SELECT login_name FROM web_users WHERE login_id=$loginid"),
                    'SUBMIT'    =>  $base->getLang('Simpan'),
					'Batal'=>$base->getLang('batal'),
                    ));

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_disable_user_act($base)/*{{{*/
    {
        $loginid = $this->get_var('login_id');
        $login_idadmin = $_SESSION['userdata']->login_id;
        $passadmin =md5($this->get_var('pass_admin'));
        $is_lock = $this->get_var('is_lock');
        $modid = $_SESSION['userdata']->pid;
        if ($passadmin==$base->dbGetOne("SELECT login_pass FROM web_users WHERE is_admin='t' AND login_id=$login_idadmin"))
        {
            $sql="UPDATE web_users SET is_lock='{$is_lock}',modify_id=$modid,modify_time='NOW()' WHERE login_id=$loginid";
          $rs=$base->dbquery($sql);
            die("<script language='JavaScript'>window.opener.location.replace('?mod=masterdata_user&cmd=list_user&".SID."');window.close();</script>");
        }
        else
        {
            $this->errmsg = 'Password Admin Salah...';
            $this->sub_disable_user($base);
        }
    }/*}}}*/

    // {{{ sub_search_user()

    /**
     * Search user and display list of users.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/17 13:45:55
     */
    function sub_search_user(&$base)
    {
        
        if (($pattern = $this->get_var('pattern', '')) !== '')
        // pattern send by opened window.
        {
            $patt_login = strtolower($pattern);
            $patt_name = ucwords($pattern);
            $sql = 'SELECT '.
                        'a.*,b.* '.
                   'FROM '.
                        'web_users a,person b '.
                   'WHERE '.
                        'a.pid = b.pid AND '.
                        "(b.is_emp='t' OR b.is_doctor='t' OR b.is_nurse='t') AND ".
                        "b.is_dead='f' AND ".
                        "(a.login_name LIKE '%$patt_login%' ".
                        "OR LOWER(b.name_real) LIKE '%".strtolower($patt_name)."%') ".
                   'ORDER BY a.login_id';			
            $this->_fill_list_users($base, $sql);
            return;
        }
        else
        // pattern sent or empty.
        {
            // see if the window has opened a search window.
            if (($is_replace = $this->get_var('is_replace', 0)) == 1) {
                $this->sub_list_user($base);
                return;
            }

            $tpl = &$base->_get_tpl('user_search_form.html');
            $tpl->assign('SID', MYSID);
			$tpl->assign(array(
				'Cari'=>$base->getLang('Cari'),
				'Nama_Asli'=>$base->getLang('Nama Asli'),
				'Tutup'=>$base->getLang('tutup'),
				));
            $this->tpl = &$tpl;
        }
    }

    function sub_info_popup_password_aman($base) 
    {
        $tpl = $base->_get_tpl('info_popup_password_aman.html');
        $this->tpl = &$tpl;
    }

    // }}}
    // {{{ _fill_list_users()

    /**
     * Fill table rows list of users.
     *
     * @param object $base An instance of Base object family.
     * @param string $sql SQL for fetch users.
     *
     * @access private
     * @see sub_list_user(), sub_search_user
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/17 15:18:41
     */


function hasIdSerializedByConfig($base)
{
    // Admin langsung lolos
    if ($this->S['userdata']->is_admin == 't') {
        return true;
    }

    // Ambil PID user login
    $pid = $this->S['userdata']->pid;

    // Ambil group akses user
    $serialized = $base->dbGetOne(
        "SELECT webgroups FROM web_users WHERE pid = '$pid'"
    );

    if ($serialized == '' || $serialized === null) {
        return false;
    }

    $userGroups = @unserialize($serialized);
    if (!is_array($userGroups)) {
        return false;
    }

    // Ambil config (contoh: "89,90")
    $config = $base->dbGetOne(
        "SELECT data FROM configs_rs WHERE confname = 'appsubmodule_reset_password'"
    );

    // ambil config appsubmodule
    $appsubmodule = $base->dbGetOne(
        "SELECT data FROM configs_rs WHERE confname = 'group_reset_password'"
    );

    if ($config == '' || $config === null) {
        return false;
    }

    // Pecah "89,90" jadi array
    $configIds = explode(',', $config);

    foreach ($configIds as $id) {

        $id = trim($id);

        // user harus punya group ini
        if (!isset($userGroups[$id])) {
            return false;
        }

        // ambil permission group
        $wgperm_serialized = $base->dbGetOne(
            "SELECT wgperm FROM web_group WHERE wgid = $id"
        );

        if ($wgperm_serialized == '' || $wgperm_serialized === null) {
            return false;
        }

        $wgperm = @unserialize($wgperm_serialized);

        if (!is_array($wgperm)) {
            return false;
        }

        // cek permission 16-5558
	if (is_array($wgperm) && in_array($appsubmodule, $wgperm)) {
    		return true;
	}

    }

    return true; // semua lolos
}


    function _fill_list_users(&$base, $sql) {
        $is_print = $this->get_var('is_print');
        $is_excel = $this->get_var('is_excel');
        $wgid   = $this->get_var('wgid');

        if ($is_excel=='yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=user_list.xls');
            $tpl = $base->_get_tpl('user_list_xls.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
            $tpl->assign('STYLE.CSS', $css);

            $this->no_format_money = true;
        }
        else{
            if ($is_print) {
                if ($this->get_var('xls')) {
                    header('content-type: application/vnd.ms-excel');
                    header('Content-Disposition: attachment; filename=user_list.xls');
                    $tpl = $base->_get_tpl('user_list_print_xls.html');
                    $filename   = $base->kcfg['basedir']."/images/style.css";
                    $fd         = fopen ($filename, "r");
                    $css        = fread ($fd, filesize ($filename));
                    fclose ($fd);
                    $tpl->assign('STYLE.CSS', $css);
                }else{
                    $tpl = $base->_get_tpl('user_list_print.html');
                }
            }else{
                $tpl = $base->_get_tpl('user_list.html');
            }
        }
        $tpl->defineDynamicBlock(array('row'));
        
        // Build pages navigation.
        $p = new TeraNavbar($base);
        if ($is_excel == 'yes' || $is_print || $this->get_var('xls'))
        {
            $rs = $base->dbquery($sql); //ngga ada paging
        }
        else{
            $rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
        }
        $l = "";
        $links = $p->getlinks("all", "on");
        for ($y = 0; $y < count($links); $y++) {
            $l .= $links[$y] . "&nbsp;&nbsp;";
        }
        
        $rc = $base->dbquery($sql);
        if ($rc->RecordCount() > $base->kcfg['maxnum']) {
            $tpl->assign('PREVNEXT',$l);
        } else {
            $tpl->assign('PREVNEXT','');
        }

        if ($rs->EOF) {
            $tpl->assign('row','');
        }

        $col_adduser = '<td width="18%" align="center" bgcolor="#EFF3E0" class="linebuttom" style="border: outset #eeeeee 1px;">{ADDUSER}</td>';
        // echo $this->get_var('status');

        $rs_webgroup = $base->dbQuery("SELECT wgname,wgid FROM web_group ORDER BY wgname");
        $cb_webgroup = $rs_webgroup->getMenu2('wgid',$wgid,true,false,0,"class='textbox' id='wgid'");
        $tpl->assign(array(
            'disp_grp' => $wgid ? '' : 'none',
            'CBGROUP'   => $cb_webgroup,
            'VWGID'      => $wgid,
            'VGROUPNAME'      => $wgid ? $base->dbGetOne("SELECT wgname FROM web_group WHERE wgid = ".$wgid) : '',
            'date'          => date('d F Y H:i'),
            'TITLE'      => $base->getLang('List User'),
            //'ADD'        => ($this->S['userdata']->is_admin=='t')?$col_adduser:'',
            'ADD'=>'',
            //'ADDUSER'    => ($this->S['userdata']->is_admin=='t')?'[<a href="?mod=masterdata_useradd&cmd=assign_user&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'assignuser\',\'630\',\'470\',\'yes\');return false;">add user</a>]':'',
            'SEARCHUSER' => $base->getLang('cari user'),
            'SID'        => MYSID,
            'CMD'        => $this->get_var('cmd'),
            'PATTERN'    => $this->get_var('pattern'),
            'IS_REPLACE' => $this->get_var('is_replace'),
            'VNAMA_LOGIN' => $this->get_var('nama_login'),
            'VNAMA_ASLI' => $this->get_var('nama_asli'),
            'VNAMA_GROUP' => $this->get_var('nama_group'),
            'VSTATUS' => $this->get_var('status'),
            'CHK_STATUS1' => $this->get_var('status') =='t' ? 'checked="checked"' : '',
            'CHK_STATUS2' => $this->get_var('status') =='f' ? 'checked="checked"' : '',
            'LOGIN_ID'   => $rs->fields['login_id']
        ));

        $sql = "SELECT wgid,wgname FROM web_group";
        $rss = $base->dbquery($sql);
        $all_groups = $rss->getArray();
        $rss->close();
        $no = 1;

	// get_config_reset_password
	$config_rp = $base->dbgetone("SELECT data FROM configs_rs WHERE confname ='appsubmodule_reset_password'");
        while (!$rs->EOF) {
            $group='';
            if ($rs->fields['webgroups']) {
                $wg = unserialize($rs->fields['webgroups']);
                if (!is_array($wg)) {
                    $wg = array();
                }

                // echo "wg: " ; print_r($wg) ;echo "<br>\r\n";
                reset($wg);
                while (list($key, $val) = each($wg)) {
                    foreach ($all_groups as $kk => $vv) {
                        if ($vv['wgid'] == $key) {
                            if ($is_excel=='yes') {
                                if ($group) $group.=',';
                                    $group.=' ID : '.$vv['wgid'].' - '.$vv['wgname'];
                            }
                            else{
                                if ($is_print) {
                                    $group.=$vv['wgname'].",";
                                }else{
                                    if ($group) $group.='<br>';
                                    $group.='- '.$vv['wgname'];
                                }
                            }
                        break;
                        }
                    }

                    //if ($group) $group.='<br>';
                    //$group.='- '.$base->dbGetOne("SELECT wgname FROM web_group WHERE wgid=$key");
                }
            }

            $list_gk = unserialize($rs->fields['gudang']);
            $gudang_txt = '';
            foreach ($list_gk as $gk) {
              $gudang_txt .= '- ' . $gudang[$gk] . '<br>';
            }

            $dis_ane=($rs->fields['is_lock']=='f')?'disable':'enable';
            if($this->S['userdata']->is_admin=='t')
            {
                if($rs->fields['is_admin']=='t' && $this->S['userdata']->login_id!=$rs->fields['login_id'] && $this->S['userdata']->login_id!=1)
                {
                    $uakses = '<FONT COLOR="#C0C0C0">['.$base->getLang('akses').']</FONT>';
                    $uaskep = '<FONT COLOR="#C0C0C0">['.$base->getLang('Akses Askep').']</FONT>';
                    // $uedit  = ($this->S['userdata']->login_id==$rs->fields['login_id'])?'[<a href="?mod=masterdata_userpass&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'gantipass\',\'650\',\'420\',\'no\');return false;">edit data</a>]':'<FONT COLOR="#C0C0C0">[edit data]</FONT>';
                    $uedit  = ($this->S['userdata']->login_id==$rs->fields['login_id'])?'[<a href="?mod=masterdata_user&cmd=add_user&pid={PID}&login_id={LOGIN_ID}&{SID}">edit data</a>]':'<FONT COLOR="#C0C0C0">[edit data]</FONT>';
                    $uhapus = '<FONT COLOR="#C0C0C0">['.$base->getLang('hapus').']</FONT>';
                    $ugroup = '<FONT COLOR="#C0C0C0">[group]</FONT>';
                    $unotif = '<FONT COLOR="#C0C0C0">[notif]</FONT>';
                    //$udisable= '<FONT COLOR="#C0C0C0">['.$dis_ane.']</FONT>';
                    $udisable= ($this->S['userdata']->login_id!=$rs->fields['login_id'])?'[<a href="?mod=masterdata_userdisable&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'disableuser\',\'470\',\'230\',\'no\');return false;">'.$dis_ane.'</a>]':'<FONT COLOR="#C0C0C0">['.$dis_ane.']</FONT>';
                }
                else
                {
                    $uakses = '[<a href="?mod=masterdata_user&cmd=edit_akses&login_id={LOGIN_ID}&{SID}">'.$base->getLang('akses').'</a>]';
                    $uaskep = '[<a onclick="NewWindow(\'?mod=masterdata_user_nh&cmd=edit_akses&login_id={LOGIN_ID}&askep_only=t&{SID}\', \'akses_askep\', 800, 500);">'.$base->getLang('Akses Askep').'</a>]';
                    // $uedit  = '[<a href="?mod=masterdata_userpass&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'gantipass\',\'650\',\'420\',\'no\');return false;">edit data</a>]';
                    $uedit  = '[<a href="?mod=masterdata_user&cmd=add_user&pid={PID}&login_id={LOGIN_ID}&{SID}">edit data</a>]';
                    $uhapus = ($this->S['userdata']->login_id!=$rs->fields['login_id'])?'[<a href="?mod=masterdata_userhapus&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'hapususer\',\'470\',\'230\',\'no\');return false;">'.$base->getLang('hapus').'</a>]':'<FONT COLOR="#C0C0C0">['.$base->getLang('hapus').']</FONT>';
                    $row = $this->get_var('row');
                    $ugroup = '[<a href="?mod=masterdata_user&cmd=edit_group&login_id={LOGIN_ID}&row='.$row.'&{SID}">group</a>]';
                    $unotif = '[<a href="?mod=masterdata_user&cmd=edit_notif&login_id={LOGIN_ID}&row='.$row.'&{SID}">notif</a>]';
                    $udisable= ($this->S['userdata']->login_id!=$rs->fields['login_id'])?'[<a href="?mod=masterdata_userdisable&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'disableuser\',\'470\',\'230\',\'no\');return false;">'.$dis_ane.'</a>]':'<FONT COLOR="#C0C0C0">['.$dis_ane.']</FONT>';
                }
            }
            else
            {
//              $uakses = '<FONT COLOR="#C0C0C0">['.$base->getLang('akses').']</FONT>';
                 $uakses = '[<a href="?mod=masterdata_user&cmd=edit_akses&login_id={LOGIN_ID}&{SID}">'.$base->getLang('akses').'</a>]';
                $uaskep = '[<a href="?mod=masterdata_user_nh&cmd=edit_akses&login_id={LOGIN_ID}&askep_only=t&{SID}" onclick="NewWindow(this.href, \'akses_askep\', 800, 500);">'.$base->getLang('Akses Askep').'</a>]';
        //      $uedit  = ($this->S['userdata']->login_id==$rs->fields['login_id'])?'[<a href="?mod=masterdata_userpass&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'gantipass\',\'470\',\'230\',\'no\');return false;">edit data</a>]':'<FONT COLOR="#C0C0C0">[edit data]</FONT>';
                // $uedit  = '[<a href="?mod=masterdata_userpass&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'gantipass\',\'650\',\'420\',\'no\');return false;">edit data</a>]';
                $uedit  = '[<a href="?mod=masterdata_user&cmd=add_user&pid={PID}&login_id={LOGIN_ID}&{SID}">edit data</a>]';
                $uhapus = '<FONT COLOR="#C0C0C0">['.$base->getLang('hapus').']</FONT>';
//              $ugroup = '<FONT COLOR="#C0C0C0">[group]</FONT>';
                $ugroup = '[<a href="?mod=masterdata_user&cmd=edit_group&login_id={LOGIN_ID}&row='.$row.'&{SID}">group</a>]';
                $unotif = '<FONT COLOR="#C0C0C0">[notif]</FONT>';
                $udisable= '<FONT COLOR="#C0C0C0">['.$dis_ane.']</FONT>';
            }

/*          'UAKSES'    => ($this->S['userdata']->is_admin=='t')?'[<a href="?mod=masterdata_user&cmd=edit_akses&login_id={LOGIN_ID}&{SID}">akses</a>]':'<FONT COLOR="#C0C0C0">[akses]</FONT>',
            'UEDIT'     => (($this->S['userdata']->is_admin=='t')||($this->S['userdata']->login_id==$rs->fields['login_id']))?'[<a href="?mod=masterdata_userpass&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'gantipass\',\'470\',\'230\',\'no\');return false;">edit data</a>]':'<FONT COLOR="#C0C0C0">[edit data]</FONT>',
            'UHAPUS'    => (($this->S['userdata']->is_admin=='t')&&($this->S['userdata']->login_id!=$rs->fields['login_id']))?'[<a href="?mod=masterdata_userhapus&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'hapususer\',\'470\',\'230\',\'no\');return false;">hapus</a>]':'<FONT COLOR="#C0C0C0">[hapus]</FONT>',
            'UGROUP'    => ($this->S['userdata']->is_admin=='t')?'[<a href="?mod=masterdata_user&cmd=edit_group&login_id={LOGIN_ID}&{SID}">group</a>]':'<FONT COLOR="#C0C0C0">[group]</FONT>',
            'UDISABLE'  => (($this->S['userdata']->is_admin=='t')&&($this->S['userdata']->login_id!=$rs->fields['login_id']))?'[<a href="?mod=masterdata_userdisable&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'disableuser\',\'470\',\'230\',\'no\');return false;">'.$dis_ane.'</a>]':'<FONT COLOR="#C0C0C0">['.$dis_ane.']</FONT>',
*/          

	    $ugudang  = '[<a href="?mod=akses_gudang&cmd=setup_gudang&pid='.$rs->fields['pid'].'&{SID}" onClick="NewWindow(this.href,\'setup_gudang\',\'500\',\'600\',\'no\');return false;">Gudang</a>]';
	
	    // acuannya bisa dilihat ditabel appmenu, appsubmodule untuk reset password
	    if ($this->hasIdSerializedByConfig($base)) {
    		$rpass = '[<a href="?mod=masterdata_user_noheader&cmd=reset_password_default&pid='.$rs->fields['pid'].'&{SID}" onClick="NewWindow(this.href,\'reset_password_default\',\'500\',\'600\',\'no\');return false;">Reset Password</a>]';
	    } else {
		$rpass = '<FONT style="color:#C0C0C0;">[Reset Password]</FONT>';

	   }

            $tpl->assignDynamic('row', array(
                'VNO'       => $no++,
                'UAKSES'    => $uakses,
                'UASKEP'    => $uaskep,
                'UEDIT'     => $uedit,
                'UGUDANG'   => $ugudang,
                'UHAPUS'    => $uhapus,
                'UGROUP'    => $ugroup,
                'UNOTIF'    => $unotif,
                'UDISABLE'  => $udisable,
                'VNORM'     => $rs->fields['login_name'],
                'NAMA'      => ucwords($rs->fields['name_real']),
                'NAMA2'     => ucwords($rs->fields['name_marga']),
                'SEX'       => $this->get_sex($rs->fields['sex']),
                'VSEX'      => $this->get_sex_image($rs->fields['sex']),
                'LOGIN_ID'  => $rs->fields['login_id'],
                'PID'  => $rs->fields['pid'],
                'SID'       => MYSID,
                'HREF'      => '?mod=masterdata_user&cmd=data_lengkap&login_id='.$rs->fields['login_id'].'&'.SID,
		'VGROUP'    => ucwords($group),
		'VDATE_CHANGE_PASS' => date("d F Y H:i:s", strtotime(str_replace('/', '-', $rs->fields['change_pass_time']))),
		'VDATE_MODIFY_TIME' => date("d F Y H:i:s", strtotime(str_replace('/', '-', $rs->fields['wkt_modify']))),
		'VNAME_EDIT' => $rs->fields['name_ubah'],
                'RPASS' => $rpass

            ));

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
        
        $tpl->assign(array( 
                'Nama_Asli'=>$base->getlang('Nama Asli'),
                'Fungsi'=>$base->getlang('Fungsi'),
                'TAMBAH'=>$base->getlang('Tambah'),
                'CARI'=>$base->getlang('Cari'),

            ));

        $this->tpl = $tpl;
    }

    function sub_reset_password_default(&$base){
	$tpl = $base->_get_tpl('reset_password_default.html');
        $pid = $this->get_var('pid');
	$group = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname ='user_reset_password'");
	$sql = "SELECT login_name, pid FROM web_users a WHERE a.pid IN (" . ($group ?: "NULL") . ") ORDER BY login_name";
	$rs_akses = $base->dbQuery($sql);

	$cb = $rs_akses->getMenu2('pid_sel',$wgid,true,false,0,"class='textbox' id='pid_sel'");

        $tpl->assign(array( 
            'PERHATIAN'=>$base->getlang('Perhatian'),
            'VTGL_BATAL'=> date('Y-m-d H:i:s'),
            'INFORMASI_BATAL'=> 'OTORISASI RESET PASSWORD',
            'PETUGAS'=>$base->getlang('Petugas'),
            'PASSWORD' => $base->getlang('password'),
            'ALASAN' => 'ALASAN RESET PASSWORD',
            'VPETUGAS' => $cb,
            'DOBATAL' => 'RESET',
            'KEMBALI' => 'BATAL',
            'KONFIRMASI' => 'APAKAH ANDA YAKIN INGIN MERESET PASSWORD!',
            'PID' => $this->get_var('pid')

        ));


        $this->tpl = $tpl;


    }

    function sub_act_reset_password_default($base){
        //$base->db->debug = true;
        $autid = $this->get_var('pid_sel');
        $pass = $this->get_var('pass');
		$pass = md5($pass);
        $pid_ubah = $this->get_var('pid');
        $description = $this->get_var("alasan_reset_password");
		$pid_pass = $base->dbGetOne("SELECT login_pass FROM web_users where pid=$autid");
        if(empty($description)){
            die('<script language="javascript">alert(\'ALASAN RESET PASSWORD WAJIB DIISI.!\');window.close();</script>');
        }

		if ($pass == $pid_pass){
			$ditemukan = 1;				
			$record['autid']  	   = 0;
			$record['pid'] 	  	   = $autid;
			$record['autgid'] 	   = 98; // untuk reset password 
			$record['description'] = $description .' - PID : ' . $pid_ubah;
			$record['create_id']	   = $_SESSION['userdata']->pid;
			$record['modify_id']	   = $_SESSION['userdata']->pid;

			$sql = "select * from auth_history where 1=2";
			$rs = $base->dbquery($sql);
			$sql_ins = $base->db->getInsertSql($rs,$record);
			$insert = $base->dbquery($sql_ins);

            $modify_id = $this->S['userdata']->login_id;
            
            $pass_reset = 'CBN123';
            $pass_reset = md5($pass_reset);

            // update and reset password
            $sql = "UPDATE web_users SET 
                        login_pass = '{$pass_reset}',
                        modify_id = $modify_id,
                        modify_time = NOW(),
                        change_pass_time = null
                    WHERE pid = ". $pid_ubah;
            $rs = $base->dbquery($sql);
            die('<script language="javascript">alert(\'Berhasil direset!\'); window.close();</script>');
		}else{
            die('<script language="javascript">alert(\'Password Salah!\'); window.close();</script>');
        }
    }

    function _fill_list_users_22juni2020(&$base, $sql) {
        $tpl = $base->_get_tpl('user_list.html');
        $tpl->defineDynamicBlock(array('row'));
        
        // Build pages navigation.
        $p = new TeraNavbar($base);
        $rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
        $l = "";
        $links = $p->getlinks("all", "on");
        for ($y = 0; $y < count($links); $y++) {
            $l .= $links[$y] . "&nbsp;&nbsp;";
        }
        
        $rc = $base->dbquery($sql);
        if ($rc->RecordCount() > $base->kcfg['maxnum']) {
            $tpl->assign('PREVNEXT',$l);
        } else {
            $tpl->assign('PREVNEXT','');
        }

        if ($rs->EOF) {
            $tpl->assign('row','');
        }

        $col_adduser = '<td width="18%" align="center" bgcolor="#EFF3E0" class="linebuttom" style="border: outset #eeeeee 1px;">{ADDUSER}</td>';
        $tpl->assign(array(
            'TITLE'      => $base->getLang('List User'),
            //'ADD'        => ($_SESSION['userdata']->is_admin=='t')?$col_adduser:'',
			'ADD'=>'',
            //'ADDUSER'    => ($_SESSION['userdata']->is_admin=='t')?'[<a href="?mod=masterdata_useradd&cmd=assign_user&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'assignuser\',\'630\',\'470\',\'yes\');return false;">add user</a>]':'',
            'SEARCHUSER' => $base->getLang('cari user'),
            'SID'        => MYSID,
            'LOGIN_ID'   => $rs->fields['login_id']
        ));

        $sql = "SELECT wgid,wgname FROM web_group";
        $rss = $base->dbquery($sql);
        $all_groups = $rss->getArray();
        $rss->close();
        while (!$rs->EOF) {
            $group='';
            if ($rs->fields['webgroups']) {
                $wg = unserialize($rs->fields['webgroups']);
                if (!is_array($wg)) {
                    $wg = array();
                }

                // echo "wg: " ; print_r($wg) ;echo "<br>\r\n";
                reset($wg);
                while (list($key, $val) = each($wg)) {
                    foreach ($all_groups as $kk => $vv) {
                        if ($vv['wgid'] == $key) {
                            if ($group) $group.='<br>';
                            $group.='- '.$vv['wgname'];
                        break;
                        }
                    }

                    //if ($group) $group.='<br>';
                    //$group.='- '.$base->dbGetOne("SELECT wgname FROM web_group WHERE wgid=$key");
                }
            }
        
            $dis_ane=($rs->fields['is_lock']=='f')?'disable':'enable';
			if($_SESSION['userdata']->is_admin=='t')
			{
				if($rs->fields['is_admin']=='t' && $_SESSION['userdata']->login_id!=$rs->fields['login_id'] && $_SESSION['userdata']->login_id!=1)
				{
					$uakses = '<FONT COLOR="#C0C0C0">['.$base->getLang('akses').']</FONT>';
					$uedit  = ($_SESSION['userdata']->login_id==$rs->fields['login_id'])?'[<a href="?mod=masterdata_userpass&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'gantipass\',\'600\',\'278\',\'no\');return false;">edit data</a>]':'<FONT COLOR="#C0C0C0">[edit data]</FONT>';
					$uhapus = '<FONT COLOR="#C0C0C0">['.$base->getLang('hapus').']</FONT>';
					$ugroup = '<FONT COLOR="#C0C0C0">[group]</FONT>';
					//$udisable= '<FONT COLOR="#C0C0C0">['.$dis_ane.']</FONT>';
					$udisable= ($_SESSION['userdata']->login_id!=$rs->fields['login_id'])?'[<a href="?mod=masterdata_userdisable&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'disableuser\',\'470\',\'230\',\'no\');return false;">'.$dis_ane.'</a>]':'<FONT COLOR="#C0C0C0">['.$dis_ane.']</FONT>';
				}
				else
				{
					$uakses = '[<a href="?mod=masterdata_user&cmd=edit_akses&login_id={LOGIN_ID}&{SID}">'.$base->getLang('akses').'</a>]';
					$uedit  = '[<a href="?mod=masterdata_userpass&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'gantipass\',\'600\',\'278\',\'no\');return false;">edit data</a>]';
					$uhapus = ($_SESSION['userdata']->login_id!=$rs->fields['login_id'])?'[<a href="?mod=masterdata_userhapus&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'hapususer\',\'470\',\'293\',\'no\');return false;">'.$base->getLang('hapus').'</a>]':'<FONT COLOR="#C0C0C0">['.$base->getLang('hapus').']</FONT>';
					$row = $this->get_var('row');
					$ugroup = '[<a href="?mod=masterdata_user&cmd=edit_group&login_id={LOGIN_ID}&row='.$row.'&{SID}">group</a>]';
					$udisable= ($_SESSION['userdata']->login_id!=$rs->fields['login_id'])?'[<a href="?mod=masterdata_userdisable&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'disableuser\',\'470\',\'223\',\'no\');return false;">'.$dis_ane.'</a>]':'<FONT COLOR="#C0C0C0">['.$dis_ane.']</FONT>';
				}
			}
			else
			{
				$uakses = '<FONT COLOR="#C0C0C0">['.$base->getLang('akses').']</FONT>';
				$uedit  = ($_SESSION['userdata']->login_id==$rs->fields['login_id'])?'[<a href="?mod=masterdata_userpass&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'gantipass\',\'470\',\'230\',\'no\');return false;">edit data</a>]':'<FONT COLOR="#C0C0C0">[edit data]</FONT>';
				$uhapus = '<FONT COLOR="#C0C0C0">['.$base->getLang('hapus').']</FONT>';
				$ugroup = '<FONT COLOR="#C0C0C0">[group]</FONT>';
				$udisable= '<FONT COLOR="#C0C0C0">['.$dis_ane.']</FONT>';
			}

/*			'UAKSES'    => ($_SESSION['userdata']->is_admin=='t')?'[<a href="?mod=masterdata_user&cmd=edit_akses&login_id={LOGIN_ID}&{SID}">akses</a>]':'<FONT COLOR="#C0C0C0">[akses]</FONT>',
			'UEDIT'     => (($_SESSION['userdata']->is_admin=='t')||($_SESSION['userdata']->login_id==$rs->fields['login_id']))?'[<a href="?mod=masterdata_userpass&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'gantipass\',\'470\',\'230\',\'no\');return false;">edit data</a>]':'<FONT COLOR="#C0C0C0">[edit data]</FONT>',
			'UHAPUS'    => (($_SESSION['userdata']->is_admin=='t')&&($_SESSION['userdata']->login_id!=$rs->fields['login_id']))?'[<a href="?mod=masterdata_userhapus&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'hapususer\',\'470\',\'230\',\'no\');return false;">hapus</a>]':'<FONT COLOR="#C0C0C0">[hapus]</FONT>',
			'UGROUP'    => ($_SESSION['userdata']->is_admin=='t')?'[<a href="?mod=masterdata_user&cmd=edit_group&login_id={LOGIN_ID}&{SID}">group</a>]':'<FONT COLOR="#C0C0C0">[group]</FONT>',
			'UDISABLE'  => (($_SESSION['userdata']->is_admin=='t')&&($_SESSION['userdata']->login_id!=$rs->fields['login_id']))?'[<a href="?mod=masterdata_userdisable&login_id={LOGIN_ID}&{SID}" onClick="NewWindow(this.href,\'disableuser\',\'470\',\'230\',\'no\');return false;">'.$dis_ane.'</a>]':'<FONT COLOR="#C0C0C0">['.$dis_ane.']</FONT>',
*/			
            $tpl->assignDynamic('row', array(
                'UAKSES'    => $uakses,
                'UEDIT'     => $uedit,
                'UHAPUS'    => $uhapus,
                'UGROUP'    => $ugroup,
                'UDISABLE'  => $udisable,
                'VNORM'     => $rs->fields['login_name'],
                'NAMA'      => ucwords($rs->fields['name_real']),
                'NAMA2'     => ucwords($rs->fields['name_marga']),
                'SEX'       => $this->get_sex($rs->fields['sex']),
                'VSEX'      => $this->get_sex_image($rs->fields['sex']),
                'LOGIN_ID'  => $rs->fields['login_id'],
                'SID'       => MYSID,
                'HREF'      => '?mod=masterdata_user&cmd=data_lengkap&login_id='.$rs->fields['login_id'].'&'.SID,
                'VGROUP'    => ucwords($group)
            ));

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
		
		$tpl->assign(array(	
				'Nama_Asli'=>$base->getlang('Nama Asli'),
				'Fungsi'=>$base->getlang('Fungsi'),
				'TAMBAH'=>$base->getlang('Tambah'),
				'CARI'=>$base->getlang('Cari'),

			));

        $this->tpl = $tpl;
    }

    function sub_setup_gudang($base)
    {
        $pid = $this->get_var('pid');

        $tpl = $base->_get_tpl('setup_gudang_user.html');
        $tpl->defineDynamicBlock(array('row'));
        
        $data_login = $base->dbquery("SELECT * FROM web_users WHERE pid = ".$pid);
        $gudang = unserialize($data_login->fields['gudang']);

        $data_gudang = $base->dbquery("SELECT * FROM mst_otoritas_d a WHERE a.kode_otoritas<>-2 ORDER BY a.otoritas_d");
        if($data_gudang->EOF) $tpl->assign('row', '<tr><td colspan=3>Tidak ada data</td></tr>');
        while(!$data_gudang->EOF)
        {
            if (is_array($gudang)) {
                if (in_array($data_gudang->fields['kode_otoritas_d'], $gudang)) {
                    $check = 'checked';
                }else{
                    $check = '';
                }
            }
            $tpl->assignDynamic('row', array(
              'VNAMA_GUDANG'  => $data_gudang->fields['otoritas_d'],
              'VLOKASI'       => $data_gudang->fields['lokasi'],
              'VKODE'         => $data_gudang->fields['kode_otoritas_d'],
              'VCHECKED'         => $check,
            ));
            $tpl->parseConcatDynamic('row');
            $data_gudang->moveNext();
        }


        $tpl->assign(array( 
            'pid'=>$pid,
        ));

        $this->tpl = $tpl;   
    }

    function sub_setup_otorisasi($base)
    {
        $pid = $this->get_var('pid');

        $tpl = $base->_get_tpl('setup_otorisasi_user.html');
        $tpl->defineDynamicBlock(array('row'));

        $data_auth = $base->dbquery("SELECT b.autgid,b.description FROM auth a ,auth_group b WHERE a.autgid = b.autgid AND pid =  ".$pid);
        $no = 0;
        while (!$data_auth->EOF) {
            $arr_auth[$no] = $data_auth->fields['autgid'];
            $no++;
            $data_auth->moveNext();
        }

        $data_auth = $base->dbquery("SELECT description,autgid FROM auth_group WHERE true ORDER BY autgid");
        if($data_auth->EOF) $tpl->assign('row', '<tr><td colspan=3>Tidak ada data</td></tr>');
        while(!$data_auth->EOF)
        {
            if (in_array($data_auth->fields['autgid'],$arr_auth)) {
                $check = 'checked';
            }else{
                $check = '';
            }
            $tpl->assignDynamic('row', array(
              'VNAMA_AUTH'  => $data_auth->fields['description'],
              'VKODE'         => $data_auth->fields['autgid'],
              'check'         => $check,
            ));
            $tpl->parseConcatDynamic('row');
            $data_auth->moveNext();
        }

        $tpl->assign(array( 
            'pid'=>$pid,
        ));

        $this->tpl = $tpl;   
    }

    /** notif user*/
    function sub_edit_notif ($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('edit_notif.html');

        $tpl->defineDynamicBlock('row');
        $login_id = $this->get_var('login_id');
        $row = $this->get_var('row');
        $act = $login_id != '' ? 'edit' : 'add';

        $tpl->assign(array(
            'login_id'      => $login_id,
            'act'           => $act,
            'vrow'          => $row,
            'title'         => ucwords($act),
            'nama_login'    => $base->dbGetOne("SELECT login_name FROM web_users WHERE login_id = ".$login_id),
            'nama_asli'     => ucwords($base->dbGetOne("SELECT (myconcats(b.name_real, b.name_marga)) AS namaasli FROM web_users a, person b WHERE b.pid = a.pid AND a.login_id = ".$login_id)),
            'SID'           => SID
        ));

        $notif_access = $base->dbGetOne("SELECT notif_access FROM web_users WHERE login_id = ".$login_id);
        if ($notif_access) $na = unserialize($notif_access);

        $notif_access_list = array(
            'upj_bpjs'      => 'Notif Tagihan Pelayanan Jaminan BPJS',
            'upj_non_bpjs'  => 'Notif Tagihan Pelayanan Jaminan Non BPJS',
            'monitoring_igd'  => 'Notif Pasien IGD yang belum discharge / lanjut Rawat Inap setelah 6 Jam',
        );

        foreach ($notif_access_list as $notif_code => $notif_name)
        {
            if ($na[$notif_code] == $notif_code) $check = 'CHECKED';
            else $check = '';

            $tpl->assignDynamic('row', array(
                'notif_name'    => ucwords($notif_name),
                'notif_code'    => $notif_code,
                'check'         => $check
            ));

            $tpl->parseConcatDynamic('row');
        }

        $this->tpl = $tpl;
    } /*}}}*/

    function sub_save_notif_user ($base) /*{{{*/
    {
        $login_id = $this->get_var('login_id');
        $act = $this->get_var('act');
        $row = $this->get_var('row');
        $na = $this->P['notif_access'];
        $modid = $_SESSION['userdata']->pid;

        if ($act == 'edit')
        {
            $notif_access = serialize($na);

            // edit
            $sql = "UPDATE web_users SET notif_access = '$notif_access', modify_id = $modid, modify_time = 'NOW()' WHERE login_id = ".$login_id;
            $rs = $base->dbQuery($sql);
        }

        die("<script type='text/javascript'>window.location.replace('?mod=masterdata_user&cmd=list_user&row=".$row."&".MYSID."');</script>");
    } /*}}}*/

    function sub_info_popup_snomedct_procedure($base)
    {
        $tpl = $base->_get_tpl('info_popup_snomedct_procedure.html');
        $this->tpl = &$tpl;
    }
    // }}}
}

?>
