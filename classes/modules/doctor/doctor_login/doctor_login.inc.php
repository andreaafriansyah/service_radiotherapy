<?php
/**
  * @author Adityo [a_d_i_t@yahoo.com)
  * last: Wed Jan  21 17:10:00 WIB 2004
*/
class doctor_login extends Doctor
{
	var $pid ='';
 
	/**--------- List Dokter add login check -----------**/
	function sub_doctor_login($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('doctor_login.html');
		$pid= $this->get_var('pid');
		$rs = $base->dbquery("select * from web_users where pid='$pid'");

		if($rs->EOF)
		{		
				$this->pid = $pid;
				return $this->sub_doctor_login_new($base);
		}
		$tpl->assign(array(
							'NAMA_DOKTER' => $base->getlang('Nama Dokter'),
							'TITLE'				=>  $base->getlang('Informasi Login Dokter'),
							'SUBMIT'				=>  $base->getlang('Edit Login'),
							'IS_LOGIN'				=>  $base->getlang('Informasi login sudah pernah diisi'),
							'SID'=> SID,
							'VPID' =>$pid,
							'VNAMA_DOKTER' => $this-> _get_doctor_name($base,@intval($pid))
							));
		$this->tpl = $tpl;
	}/*}}}*/
	
	/**--------- List Dokter add login form -----------**/

	function sub_doctor_login_new($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('doctor_login_new.html');
		$pid= ($this->get_var('pid')!= '')? $this->get_var('pid') : $this->pid;
		$rs = $base->dbquery("select * from web_users where pid='$pid'");

		$tpl->assign(array(
							'NAMA_DOKTER' => $base->getlang('Nama Dokter'),
							'TITLE'				=>  $base->getlang('Informasi Login Dokter'),
							'SUBMIT'				=>  $base->getlang('Submit'),
							'LOG_NAME'				=>  $base->getlang('Nama Login'),
							'PASS'				=>  $base->getlang('Password'),
							'KONF_PASS'				=>  $base->getlang('Konfirmasi password'),
							'VLOGIN_NAME' =>$rs->fields['login_name'],
							'SID'  => SID,
							'VPID' =>$pid,
							'VNAMA_DOKTER' => $this-> _get_doctor_name($base,@intval($pid))
							));
		($this->get_var('mod') == 'doctor_login_new')? $tpl->assign('VACT','edit'):$tpl->assign('VACT','add');
		$this->tpl = $tpl;
	}/*}}}*/

	/*------------------ Doctor login db action	-------------- */

	function sub_doctor_login_act($base)/*{{{*/
	{
		$pid = $this->get_var('pid');
		$act = $this->get_var('act');
		$record['pid'] = $pid;
		$record['login_name'] = $this->get_var('login_name');
		$record['modify_id'] = $_SESSION['userdata']->pid ;
		$record['modify_time'] = time() ;
		$record['login_pass'] = md5($this->get_var('login_pass'));

		if($act == 'add')  // new login
		{	
			$record['create_id'] = $_SESSION['userdata']->pid;
			$sql = "select * from web_users where pid = -1";
			$rs = $base->dbquery($sql);
			$newsql = $base->db->getInsertSQL($rs,$record);
			$rs = $base->dbquery($newsql);
		}
		if($act == 'edit')  // new login
		{
			$sql = "select * from web_users where pid ='$pid'";
			$rs = $base->dbquery($sql);
			$editsql = $base->db->getUpdateSQL($rs,$record);
			$rs = $base->dbquery($editsql);
		}
		
		if($rs) return $this->sub_doctor_login($base);
	}/*}}}*/

}
?>
