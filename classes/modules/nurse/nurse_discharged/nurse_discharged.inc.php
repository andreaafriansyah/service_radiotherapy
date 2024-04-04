<?php
/**
  * @author Ary [ary@bagong.com)
  * last: 3/18/2004
*/
class nurse_discharged extends Nurse
{
 
 	var $errormsg = "";

	/**--------- List suster discharge login check -----------**/
	function sub_nurse_discharged($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('nurse_discharge_login.html');
		$empid = $this->get_var('empid');
		$discharged = ($this->get_var('active') == 't')? 't':'f';
		
		$rs_cek = $base->dbquery("select is_discharged, pid from emp where empid='$empid'");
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
				}else {
					$this->errormsg = $base->getLang('kesalahan input : ') . $base->db->errormsg();
					$base->db->RollBackTrans();
				}
				
				$base->kcfg['soft_error'] = false;
				if ($rs)
				{	
					die("<script language='javascript'>window.close();</script>");
					//die("<script language='javascript'>window.opener.location.replace('?mod=nurse_detail&empid=".$empid."&".SID."');	window.close();</script>");
				}
		}else{

				$this->errormsg = $base->getLang('Password salah');
				//die('stop'.$this->errormsg);
		}
	 }
	
	
		$tpl->assign(array(
			'VEMPID' => $empid,
			'TITLE' => $base->getLang('Aktivasi Nurse'),
			'LOGIN' => $base->getLang('Simpan'),
			'ENTER' => $base->getLang('Password Autorisasi'),
			'CLOSE' => $base->getLang('Tutup')." Window",
			'ERRMSG' => $this->errormsg,
			'VCHECK_T' => $check_t,
			'VCHECK_F' => $check_f,
			'STATUS' => $base->getLang('Status Nurse'),
			'AKTIVE' => $base->getLang('Aktif'),
			'NONAKTIVE' => $base->getLang('Non Aktif'),
			'SID'		=>SID
					));

		$this->tpl = $tpl;
	}/*}}}*/

}
?>
