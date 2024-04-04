<?php
/**
  * @author erik <erik@terakorp.com>  source from class rekonsiliasi
  * last: 07 17 2012
*/
loadClass('dateparse');
class user_login extends Modules
{
	var $modname = 'user_login';
	function user_login(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("user_login: base class not loaded");
		#run parent's constructor
		$this->Modules();
		if(method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else
		{
		  htmldie("user_login: no submenu '$submenu' function");
		}
		return $this;
	}/*}}}*/
	
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		$func = "sub_".$submenu;
		if(method_exists($this,$func))
		{
			return $this->$func($base);
		}
		else
		{
			die("controller : no submenu '".$submenu."'");
		}
	}/*}}}*/
	
    function something_wrong($base)/*{{{*/
	{
		echo $message = '<h1>404</h1><br>Something goes wrong, please contact admin';
		$tpl = $base->_get_tpl('one_var.html');
		$tpl->Assign('ONE', $message);
		return $tpl;
	}
    
    function sub_list_login($base)/*{{{*/
	{
        $tpl = $base->_get_tpl('list_login.html');
        $key = $this->get_var('key');
        $tpl->assign(array(
		'key' 		=> $key,
		'SID' 		=> MYSID,
		));
        if($this->get_var('is_show') == 't'){
			$this->_list_login_grid($base);
			$tpl->assign('GRID', $this->tpl ? $this->tpl->parsedPage() : '');
		}else{
			$tpl->assign('GRID', '');
		}
        $this->tpl = $tpl;
    }
    
    function _list_login_grid($base, $prn='_grid')/*{{{*/
  	{
  	    $tpl = $base->_get_tpl('list_login'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
    	$dp = new dateparse;
        //get post variable
		$key = $this->get_var('key');
        $addsql = "";
        if($key!='') $addsql .= " AND UPPER(p.name_real||w.login_name) LIKE '%".strtoupper($key)."%' ";
        //query utama
   		$sql = "SELECT * 
				FROM web_users w 
                INNER JOIN person p ON p.pid = w.pid   
				WHERE (w.last_action IS NOT NULL)  {$addsql} 
				ORDER BY p.name_real";
		//echo '<pre>'.$sql.'</pre>';die();
		if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT', '');
			$no = 0;
		}else{
			$rss= $base->db->Execute($sql);
    		$count_row= $rss->RecordCount();
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");
		
			if($count_row > $base->kcfg['maxnum'])
			{
			  for ($y = 0; $y < count($links); $y++)
				{
				  $l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			  $tpl->assign('PREVNEXT','');
			}
			$no = ($this->get_var('row', 0) * 20);
		}
		
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=6>Data Tidak Ditemukan</td></tr>');
		}else{
			while(!$rs->EOF)
			{
			    $DELurl = "?mod=user_login&cmd=force_off&login_id=".$rs->fields('login_id')."&act=3&".MYSID;
				$DELfungsi = '<input type="button" value="FORCE OFF" onclick="confirm_fungtion(\''.$DELurl.'\',3);" />';
                if($rs->fields['pid']==1) $DELfungsi = "";
                $tpl->assignDynamic('row', array(
				'VNO' 		=> ++$no,
                'VNAMA'   	=> $rs->fields['name_real'],
				'VID'  	    => $rs->fields['login_name'],
				'VLASTLOG'  => ($rs->fields['last_action']=="")? "" : $dp->dbtstamp2stringlong($rs->fields['last_action']),
				'VLASTIP' 	=> $rs->fields['last_ip'],
				'VFUNGSI'   => (($rs->fields['last_action']=="")&&($rs->fields['last_ip']==""))? "" : $DELfungsi,
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		$print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
		$tpl->assign('PLINK', str_replace("mod=user_login","mod=user_login_nh", str_replace("cmd=list_login","cmd=list_login_prn",$_SERVER['REQUEST_URI'])));
		$tpl->assign(array(
		'VONLOAD'	=>  $onload,
		'SID' => MYSID
		));
    	$this->tpl = $tpl;
    }
    
	function sub_list_login_prn($base)/*{{{*/
	{
		$this->_list_login_grid($base, '_prn');
		if ($this->get_var('xls')=='t')
		{
			$this->tpl->defineDynamicBlock(array('header', 'footer'));
			$this->tpl->assign(array(
			'header'  => '',
			'footer'  => ''
			));
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; '.'filename=list_login.xls');
		}
		$this->tpl->assign('XLSLINK', $_SERVER['REQUEST_URI'].'&xls=t');
		$this->tpl->assign('PRNLINK', $_SERVER['REQUEST_URI'].'&prn=t');
	}
    
    function sub_force_off($base)/*{{{*/
	{
	    $login_id = $this->get_var('login_id');
        if($login_id==""){
			$tpl = $this->something_wrong($base);
            $this->tpl = $tpl;
            exit();
		}
		//$base->db->debug=true;
        $base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
        $urlback    = "?mod=user_login&cmd=list_login&is_show=t";
		$ketact = $base->getLang('Force Log OFF');
        //kalo ada file unlink dulu
		$sql = "UPDATE web_users SET 
                last_ip = NULL,
                last_action = NULL 
                WHERE login_id=".$login_id;
		$ok = $base->dbQuery($sql);
		if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die("DEBUG");
		}
		if($ok)
		{
			$base->db->commitTrans();
			die("<script src=\"images/adm.js\" type=\"text/javascript\"></script>
                 <script type=\"text/javascript\">window.alert('".$base->getLang('Proses')." $ketact ".$base->getLang('Sukses')."');window.location.replace('$urlback');".$printlap."</script>");
		}
		else 
		{
			$base->db->rollbackTrans();
			echo"<script language='javascript'>window.alert('".$base->getLang('Proses')." $ketact ".$base->getLang('Failed')."');window.location.replace('$urlback');</script>";
		}
    }

    function sub_jump($base)/*{{{*/
	{
		//$base->db->debug = true;		
		//$myurl = str_replace("payroll/","", $base->kcfg['url']);
		$myurl = $base->kcfg['url'].'payroll/';
		
		if($_SESSION['userdata']->pid=='')
			die("<script>alert('No Access'); window.location.replace('".$myurl."');</script>");
		
		//echo $_SESSION['userdata']->pid;

		// ini untuk single login payroll dan teramedik
    if($_SESSION['userdata']->pid!='')
       $_SESSION['userdata']->is_admin = $base->dbgetone("SELECT is_admin FROM web_users WHERE pid = ".$_SESSION['userdata']->pid); 
		

		if($_SESSION['userdata']->pid != 1 || $_SESSION['userdata']->is_admin != 't')
		{					
			$sql = "SELECT a.*,b.name_real,b.name_marga, b.pid 
					FROM web_users a,person b 
					WHERE a.pid=b.pid AND a.pid = ".$_SESSION['userdata']->pid;
			$rs = $base->dbquery($sql);
			
			$_SESSION['userdata']->is_admin = $rs->fields['is_admin'];		
			//$this->myprint_r($_SESSION['userdata']);			
			//die('test');
		
			$permission = unserialize($rs->fields['permission']);
			$group = unserialize($rs->fields['webgroups']);
			
			// batalkan kalau ngga ada akses sama sekali
			if(!is_array($permission) && !is_array($group))
			{
				//echo is_array($permission).is_array($group);		
				die("<script>alert('No Access'); window.location.replace('".$myurl."');</script>");
			}
			
			// arraynya di tambah aja biar keynya ngga berubah
			if(is_array($permission)) 	$_SESSION['userdata']->permission = $_SESSION['userdata']->permission +  $permission;
			if(is_array($group)) 		$_SESSION['userdata']->group      = $_SESSION['userdata']->group + $group;
			
			loadclass('modules.user');
			$user = new user($base);			
            $user->update_user($base,$rs->fields['login_id']);
			
            $sqlallmenu = "select asmid  from appsubmodule where is_all='t'";
            $rsall = $base->dbQuery($sqlallmenu);
            if(!$rsall->EOF)
            {
                while(!$rsall->EOF) 
                { 
                    $_SESSION['userdata']->permission[][$rsall->fields['asmid']] = $rsall->fields['asmid'];
                    $rsall->moveNext();
                }
            }
			 
            //untuk mengakomodir penyimpanan session untuk department (antio)
            $sqldept = "select a.did from doctor_dept a,emp b where a.empid = b.empid and b.pid = " . $rs->fields['pid'];
            $rsdept = $base->dbQuery($sqldept);
            
            if(!$rsdept->EOF) {
                while(!$rsdept->EOF) 
                {
                    $_SESSION['userdata']->dept[] = $rsdept->fields['did'];
                    $rsdept->moveNext();
                }
            } 
            //--------------------------------------------------------
			
            if(is_array($_SESSION['userdata']->group))
            foreach($_SESSION['userdata']->group as $k => $v)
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
                                $_SESSION['userdata']->ruang = $arr_varvalue[1];
                            }
                        }
                        $rw->moveNext();
                    }
                }
            }
      
            if (!is_array($_SESSION['userdata']->group)) $_SESSION['userdata']->group = array();
            foreach ($_SESSION['userdata']->group as $k=>$v)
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
                            $_SESSION['userdata']->group_permission[$gid][] = $pg[1];
                        }
                    }
                }
            }
		}
				
		//$this->myprint_r($_SESSION['userdata']);		
		//die('TEST');
		
		die("<script>window.location.replace('main.php');</script>");
    }/*}}}*/

}
?>
