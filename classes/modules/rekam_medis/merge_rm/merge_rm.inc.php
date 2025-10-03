<?php
/**
 * @author Sarkodan  developer7@gmail.com
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class merge_rm extends rekam_medis
{
	var $tpl = "";
	var $modname = "Merge RM";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function merge_rm(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Merge RM: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Merge RM: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("Merge RM: no submenu '$submenu' function");
		return $this;
	} /*}}}*/

	function sub_mergeForm_rm($base)
	{
		$tpl = $base->_get_tpl('rekam_medis_mergeFormRM.html');
		
		$sql = "SELECT name_real, pid FROM person ORDER BY UPPER(n)";
						
		$tpl->assign(array(
			'TITLE'		=>	$base->getLang('Penggabungan RM'),
			'No. RM'	=>	$base->getLang('No. RM'),
			'Nama'		=>	$base->getLang('Nama'),
			'Jenis Kelamin'	=>	$base->getLang('Jenis Kelamin'),
			'Alamat'	=>	$base->getLang('Alamat'),
			'No. Telp'	=>	$base->getLang('No. Telp'),
			'Dari'		=>	$base->getLang('Dari RM'),
			'NO_KTP'	=> $base->getLang('No. KTP / Passport'),
			'Tempat.TglLahir' => $base->getLang('Tempat, Tgl. Lahir'),
			'Status' => $base->getLang('Status'),
			'Agama' => $base->getLang('Agama'),
			'Email' => $base->getLang('Email'),
			'vpid'		=>	'',
			'Ke'		=>	$base->getLang('Ke RM'),			
			'vpid_to'	=>	'',
			'sid'		=>	MYSID,
			
			'vpid'		=>	'',
			'norm'		=>	'',
			'nama'		=>	'',
			'sex'		=>	'',
			'alm'		=>	'',
			'telp'		=>	'',
			
			'vpid_to'		=>	'',
			'norm_to'		=>	'',
			'nama_to'		=>	'',
			'sex_to'		=>	'',
			'alm_to'		=>	'',
			'telp_to'		=>	'',
			
			'CONFIRM'		=>	$base->getLang('Simpan perubahan data ini ?'),
		));
		$this->tpl = $tpl;
	}

	function sub_jsonRMList($base)
	{
		$pid = strtolower($this->get_var('pid'));		
	    $key  = strtolower($this->get_var('akey'));
		
		if(eregi('-', $key)) $key = str_replace('-','', $key);
				
		$sql = "SELECT pid, name_real FROM person WHERE pid>2 AND pid = $key";
		$rs = $base->dbQuery($sql);
		
		$res['results'] = array();
		while(!$rs->EOF) {
			$res['results'][] = array(
						'value' => $this->get_medical_record_id($rs->fields['pid'])." | ".$rs->fields['name_real'],
						'info' => '',
						'id' => $rs->fields['pid']
				);
				
			$rs->moveNext();
		}
		
		header("Content-Type: application/json");
    	echo json_encode($res);exit;
	}
	
	function sub_jsonGetDetailRM($base)
	{
		$pid = str_replace("-","",$this->get_var('pid', 'null'));
		$act = $this->get_var('act', 'null');

		if($act) {
			/*die('pid: ' . $pid);
			if(eregi('|', $pid)) $_arrpid = explode(' | ', $pid);
			else $_arrpid[0] = $pid;
			
			if(eregi('-', $_arrpid[0])) $pid = str_replace('-','', $_arrpid[0]);
			else $pid = $_arrpid[0];*/
			
            //tambahan erik ganti sql 21 okt 10
			$sql = "SELECT a.pid, name_real, sex, addr_str1, COALESCE(ph_nr_ktp,'') as ph_nr_ktp, COALESCE(mobile_nr1,'') as mobile_nr1 
								, to_char(a.date_birth, 'dd Month YYYY') as tgl_lahir
								, a.birth_place, a.nat_id_nr, a.status, a.religion,a.email,a.primary_pid
							FROM person a WHERE a.pid=$pid";
			$rs = $base->dbQuery($sql);
			if(!$rs->EOF) {
				$sex = ($rs->fields['sex']=='m')?$base->getLang('Laki-laki'):$base->getLang('Perempuan');
			}
			
			if(!$rs->EOF)
			{
				$hasil = array(			
					'err'				=>	0,	
					'pid'				=> $rs->fields['pid'],
					'regpid'		=> $rs->fields['regpid'],
					'no_rm' 		=> $rs->fields['pid'],//$this->get_medical_record_id($rs->fields['pid']), // 
					'nama' 			=> $rs->fields['name_real'],
					'sex'				=> $sex,
					'alm'				=> $rs->fields['addr_str1'],
					'telp'			=> $rs->fields['ph_nr_ktp'],
					'hp'				=> $rs->fields['mobile_nr1'],
					'tg_lahir' 	=> $rs->fields['tgl_lahir'],
					'tmp_lahir'	=> $rs->fields['birth_place'],
					'ktp'		=> $rs->fields['nat_id_nr'],
					'status'		=> $rs->fields['status'],
					'agama'			=> $rs->fields['religion'],
					'email'			=> $rs->fields['email'],
					'primary_pid'			=> $rs->fields['primary_pid'],
					);			
			} else 
				$hasil = array('err' => 1, 'message' => $base->getLang('Tidak ada data'));
			
			echo json_encode($hasil);exit;
		}		
	}
    
    
  	function sub_jsonGetDetailRM_olds($base)
	{
		$pid = $this->get_var('pid', 'null');
		$act = $this->get_var('act', 'null');
		
		if($act) {
			/*die('pid: ' . $pid);
			if(eregi('|', $pid)) $_arrpid = explode(' | ', $pid);
			else $_arrpid[0] = $pid;
			
			if(eregi('-', $_arrpid[0])) $pid = str_replace('-','', $_arrpid[0]);
			else $pid = $_arrpid[0];*/
			
            //tambahan erik ganti sql 21 okt 10
			$sql = "SELECT a.pid, name_real, sex, addr_str1, COALESCE(ph_nr1,'') as ph_nr1, COALESCE(mobile_nr1,'') as mobile_nr1 
								, to_char(a.date_birth, 'dd Month YYYY') as tgl_lahir
								, a.birth_place, a.no_ktp, a.status, a.religion,a.email
							FROM person a WHERE a.pid=$pid";
			$rs = $base->dbQuery($sql);
			if(!$rs->EOF) {
				$sex = ($rs->fields['sex']=='m')?$base->getLang('Laki-laki'):$base->getLang('Perempuan');
			}
			
			if(!$rs->EOF)
			{
				$hasil = array(			
					'err'				=>	0,	
					'pid'				=> $rs->fields['pid'],
					'regpid'		=> $rs->fields['regpid'],
					'no_rm' 		=> $rs->fields['pid'],//$this->get_medical_record_id($rs->fields['pid']), 
					'nama' 			=> $rs->fields['name_real'],
					'sex'				=> $sex,
					'alm'				=> $rs->fields['addr_str1'],
					'telp'			=> $rs->fields['ph_nr1'],
					'hp'				=> $rs->fields['mobile_nr1'],
					'tg_lahir' 	=> $rs->fields['tgl_lahir'],
					'tmp_lahir'	=> $rs->fields['birth_place'],
					'ktp'		=> $rs->fields['no_ktp'],
					'status'		=> $rs->fields['status'],
					'agama'			=> $rs->fields['agama'],
					'email'			=> $rs->fields['email'],
					);			
			} else 
				$hasil = array('err' => 1, 'message' => $base->getLang('Tidak ada data'));
			
			echo json_encode($hasil);exit;
		}		
	}
	
	function sub_mergeFormConfirm($base)
	{
		$pid = $this->get_var('vpid');
		$pid_to = $this->get_var('vpid_to');
		$merge_note = $this->get_var('merge_note');
		$doAuth = $this->get_var('doAuth');
		
		if($doAuth!='') {
			$pass = $this->get_var('pass');
			
			$is_auth = $base->dbgetone("select count(pid) from web_users where pid = ".$_SESSION['userdata']->pid." and login_pass = '".md5($pass)."'");
			
			if($is_auth==0)
			{
				die('<script language="javascript">
						alert(\'Autorisasi gagal.\');
						window.close();
					</script>');
			}
			
			die('<script language="javascript">
					window.location.replace(\'?mod=merge_rm&cmd=mergeForm_rmAct&vpid='.$pid.'&vpid_to='.$pid_to.'&merge_note='.$merge_note.'&'.MYSID.'\');					
				</script>');
		} else {
		
			# Cek dahulu jika ada Uang Muka
			$cekDP = $this->_cekUangMuka($base, $pid);
			if($cekDP) {
				$alert = $base->getLang('Pasien dengan No. RM: ') . $this->get_medical_record_id($pid) . $base->getLang(' masih ada uang mukanya, terlebih dahulu lakukan pengembalian uang muka terhadap pasien yang bersangkutan.');
				die('<script language="javascript">
						alert(\''.$alert.'\');
						window.opener.location.reload();
						window.close();
					</script>');
			}
		
			$tpl = $base->_get_tpl('form_auth.html');
			
			$alert = $base->getLang('Pemindahan semua registrasi dari No. RM') . ' ' . $this->get_medical_record_id($pid) . ' ' . $base->getLang('ke No. RM') . ' ' . $this->get_medical_record_id($pid_to);
			$tpl->assign(array(
				'ACTION'	=>	'?mod=merge_rm&cmd=mergeFormConfirm&vpid='.$pid.'&vpid_to='.$pid_to.'&merge_note='.$merge_note.'&'.MYSID,
				'ALERTMSG'	=>	$alert,
				'TITLE'		=>	$base->getLang('Autorisasi'),
				'PASSWD'	=>	$base->getLang('Password'),
				'LOGIN'		=>	$base->getLang('Login'),
				'CLOSE'		=>	$base->getLang('Tutup'),
				'NOTE'		=> $base->getLang('Note'),
			));			
			$this->tpl = $tpl;
		}
	}
	
	function _cekUangMuka($base, $pid)
	{
		$sql = "SELECT deposit FROM person WHERE pid=$pid";
		$deposit = $base->dbGetOne($sql);
		if($deposit>0) return true;
		else return false;
	}
	
	function sub_mergeForm_rmAct($base)
	{
		$pid = $this->get_var('vpid');
		$pid_to = $this->get_var('vpid_to');
		$merge_note = $this->get_var('merge_note');

	 	if($this->S['userdata']->pid == 1)$base->db->debug = true; # DEBUG

		$rs_px = $base->dbQuery("SELECT merge_pid, primary_pid FROM person WHERE pid = ".$pid);
		$cek_merge1 = $rs_px->fields['merge_pid'];
		if ($cek_merge1){
			die('<script language="javascript">
				alert(\''.$base->getLang('Data Gagal tersimpan ! Karena nomor Rekam Medis yg asal telah di merge sebelumnya !').'\');
				window.opener.location.reload();
				window.close();
			</script>');
		}

		$rs_px2 = $base->dbQuery("SELECT merge_pid, primary_pid FROM person WHERE pid = ".$pid_to);
		$cek_merge2 = $rs_px2->fields['merge_pid'];
		if ($cek_merge2){
			die('<script language="javascript">
				alert(\''.$base->getLang('Data Gagal tersimpan ! Karena nomor Rekam Medis yg dituju telah di merge sebelumnya !').'\');
				window.opener.location.reload();
				window.close();
			</script>');
		}
	
		$cek_regis = $base->dbGetOne("SELECT count(regpid) FROM regpatient WHERE pid = ".$pid." AND is_discharged is FALSE");
		if ($cek_regis>0){
			die('<script language="javascript">
				alert(\''.$base->getLang('Data Gagal tersimpan ! Karena masih ada registrasi yg aktif !').'\');
				window.opener.location.reload();
				window.close();
			</script>');
		}

		$use_konsol  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsol'");

		$primary_pid_to = $rs_px2->fields['primary_pid'];
		
		$sqladd = '';
		if($primary_pid_to && $rs_px->fields['primary_pid']){
			if($use_konsol == 't'){
				LoadClass('modules.konsolidasi');
				$console = new konsolidasi($base);
				$merge_console_patient = $console->sub_mergeRM($base,$rs_px->fields['primary_pid'],$primary_pid_to);
				$returnConsole = json_decode($merge_console_patient, true);
			
				if($returnConsole['metadata']['code'] != 200) {
					die('<script language="javascript">
						alert("Data Gagal Terkirim Ke Pusat!!");
						window.opener.location.reload();
                                		window.close();	
					</script>');
				}
			}

			$sqladd = "primary_pid = $primary_pid_to," ;
		}

		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$sqlu = "UPDATE regpatient SET pid=".$pid_to." WHERE pid=$pid";
		$ok = $base->dbQuery($sqlu);
		
		$sqlu = "UPDATE person SET $sqladd merge_pid=$pid_to, merge_by=".$_SESSION['userdata']->pid.", merge_note='".$merge_note."', modify_time=now() WHERE pid=$pid";
		if($ok) $ok = $base->dbQuery($sqlu);
		
		$sqlu = "UPDATE perjanjian SET pid=".$pid_to." WHERE pid=$pid";
		if($ok) $ok = $base->dbQuery($sqlu);

		 
		if(!$ok || $base->db->debug) {
			$base->db->rollBackTrans();
			die('debug');
			die('<script language="javascritp">
				alert(\''.$base->getLang('ERROR!!!').'\');
				window.location.replace(\'?mod=merge_rm&cmd=mergeFormConfirm&'.MYSID.'\');
			</script>');
		} else $base->db->commitTrans();
		$base->kcfg['soft_error'] = false;
		
		die('<script language="javascript">
				alert(\''.$base->getLang('Data sudah tersimpan').'\');
				window.opener.location.reload();
				window.close();
			</script>');
	}
}
?>
