<?php
/** 
  * @author Adityo [a_d_i_t@yahoo.com)
  * last: Wed Jan  21 17:10:00 WIB 2004
*/
class doctor_discharged extends Doctor
{
 
 	var $errormsg = "";

	/**--------- List Dokter discharge login check -----------**/
	function sub_doctor_discharged($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('doctor_discharge_login.html');
		$empid = $this->get_var('empid');
		$discharged = ($this->get_var('active') == 't')? 't':'f';
		
		$rs_cek = $base->dbquery("select pid, is_discharged from emp where empid='$empid'");
		if($rs_cek->fields['is_discharged'] == 'f'){
			$check_t = "CHECKED";
			$check_f = "";
		}else{
			$check_t = "";
			$check_f = "CHECKED";
		}

		//if($this->P['dologin'] != '') die('stop'.$this->errormsg);

		if ($this->P['dologin'] != '') //proses
		{
			//check pass
			$upass = md5($this->P['pass']);
			$sql = "SELECT login_id FROM web_users
							WHERE login_id='{$_SESSION[userdata]->login_id}' AND login_pass='$upass'";
			$cek = $base->dbGetOne($sql);

			if ($cek != '') //okay
			{
					//die('stop'.$discharged.);
					//update db
					$sql1 = "UPDATE emp 
									 SET 
											is_discharged='$discharged', 
											modify_time = NOW(),
											modify_id = '{$_SESSION['userdata']->pid}' 
									 WHERE 
											empid='$empid'";
					
					$base->kcfg['soft_error'] = true;
					$base->db->BeginTrans();
					$rs = $base->dbquery($sql1);

					$sqlu = "UPDATE web_users SET is_del = '$discharged', is_lock='$discharged' WHERE pid = " . $rs_cek->fields['pid'];
					if($rs) $rs = $base->dbquery($sqlu);

					if ($rs) {
					$base->db->CommitTrans();

					//B: teramobilev3
                    $url		= $discharged == 't' ? "/push/deleteDoctor" : "/push/aktifDoctor";
                    $getpid		= $base->dbGetOne("SELECT pid FROM emp WHERE empid = '$empid'");
                    $cek_sync	= $base->dbGetOne("SELECT mobile_sync FROM person WHERE pid = ".$getpid);

                    if($cek_sync == true){
                        $json_data = array(
                            "active"        => $discharged == 't' ? 'f' : 't',
                            "pid"           => $getpid
                        );

                        $modRequest	= $this->mobileRequest($url, $json_data, true);
                    }
                    //E: teramobilev3
                                        
				}else {
					$this->errormsg = $base->getLang('kesalahan input : ') . $base->db->errormsg();
					$base->db->RollBackTrans();
				}
				
				$base->kcfg['soft_error'] = false;
				if ($rs)
				{	
					die("<script language='javascript'>window.close();</script>");
					//die("<script language='javascript'>window.opener.location.replace('?mod=doctor_detail&empid=".$empid."&".SID."');	window.close();</script>");
				}
		}else{

				$this->errormsg = $base->getLang('Password salah.. !');
				//die('stop'.$this->errormsg);
		}
	 }
	
	
		$tpl->assign(array(
			'VEMPID' => $empid,
			'TITLE' => $base->getLang('Aktivasi Dokter'),
			'LOGIN' => $base->getLang('Simpan'),
			'ENTER' => $base->getLang('Password Autorisasi'),
			'CLOSE' => $base->getLang('Tutup')." Window",
			'ERRMSG' => $this->errormsg,
			'VCHECK_T' => $check_t,
			'VCHECK_F' => $check_f,
			'STATUS' => $base->getLang('Status Dokter'),
			'AKTIVE' => $base->getLang('Aktif'),
			'NONAKTIVE' => $base->getLang('Non Aktif'),
			'SID'		=>SID
					));

		$this->tpl = $tpl;
	}/*}}}*/

}
?>
