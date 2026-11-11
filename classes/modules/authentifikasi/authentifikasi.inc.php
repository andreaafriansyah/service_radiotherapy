<?php
/**
 * Sarkodan <developer7@gmail.com>
*/
class authentifikasi extends Modules
{
	var $tpl = "";
	var $modname = "authentifikasi";
	var $errmsg = '';
		
	//parameter 'base' is a caller class that extends base class
	function authentifikasi(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("authentifikasi: base class not loaded");
		//run parent's constructor
		$this->Modules();
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else
		{
		  htmldie("authentifikasi: no submenu '$submenu' function");
		}
		return $this;
	}/*}}}*/

	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if(method_exists($this,"sub_$submenu") && $submenu!='controller')
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else
		{
			$this->sub_authentifikasi($base);
		}
	}/*}}}*/
	
	function sub_authentifikasi($base)/*{{{*/
	{
		// if($this->S['userdata']->pid==1)$base->db->debug = 1;
		$tpl =& $base->_get_tpl('authentifikasi.html');
		$autgid = $this->get_var("autgid");
		if($autgid=='') die("this mode need autgid parameter parsing");
		$id = $this->get_var("id"); //untuk parsing ke opener jika membutuhkan value
		$mode = $this->get_var("mode","self");
		$base_id = $this->get_var("base_id"); 
		$pid  = $_SESSION["userdata"]->pid;
		if($mode=="self"){
			$autid = "'0'";
			$vuser = $_SESSION["userdata"]->real_name;
		}elseif($mode=="personincharge"){ // tambahan untuk penunjang medis
			$autid = "$('#autid').val()";

			if($autgid==3) // laboratorium
			{
				$id_penanggung_jawab = $base->dbGetOne("SELECT a.tester_id FROM laboratory_order_chem a WHERE a.locid = $id");
				//[TID: 55916] JAPAR: PENAMBAHAN KONDISI BARU UNTUK EDIT LAB HAK UNTUK DOKTER PEMERIKSA ATAU YG PUNYA OTORISASI
				$check_auth = $base->dbQuery("SELECT a.autid FROM auth a WHERE pid = '{$_SESSION['userdata']->pid}' AND a.autgid = 3");

				if($id_penanggung_jawab=='') die('Id Penanggung Jawab tidak ada!');
				if($id_penanggung_jawab==$this->S['userdata']->pid)
					$sql = "SELECT name_real, pid FROM person WHERE pid = $id_penanggung_jawab";
				else if(!$check_auth->EOF)
					$sql = "SELECT name_real, pid FROM person WHERE pid = '{$_SESSION['userdata']->pid}'";
				else
					$sql = "SELECT a.name_real, a.pid FROM person a, web_users b WHERE a.pid = b.pid AND a.pid = {$this->S['userdata']->pid} AND b.is_admin = 't'";				
			}

			if($autgid==5) // radiologi
			{

				$check_auth = $base->dbQuery("SELECT a.autid FROM auth a WHERE pid = '{$_SESSION['userdata']->pid}' AND a.autgid = 5");

				$arr_id = explode('_', $id);
				$regpid = $arr_id[0];
				$id_order = $arr_id[1]; // khusus untuk penunjang medis (lab dan rad)

				if($regpid == '') die('Id regpid tidak ada!');
				if($id_order == '') die('Id Order tidak ada!');

				$id_penanggung_jawab = $base->dbGetOne("SELECT a.tester_id FROM radiologi_order_mst a WHERE a.romid = $id_order");
				if($id_penanggung_jawab=='') die('Id Penanggung Jawab tidak ada!');
				if($id_penanggung_jawab==$this->S['userdata']->pid)
					$sql = "SELECT name_real, pid FROM person WHERE pid = $id_penanggung_jawab";
				else if(!$check_auth->EOF)
					$sql = "SELECT name_real, pid FROM person WHERE pid = '{$_SESSION['userdata']->pid}'";
				else
					$sql = "SELECT a.name_real, a.pid FROM person a, web_users b WHERE a.pid = b.pid AND a.pid = {$this->S['userdata']->pid} AND b.is_admin = 't'";				
			}

			$rs  = $base->dbQuery($sql);

			if($rs->EOF) die('<script language="javascript">alert(\'Tidak mempunyai otoritas!\'); window.close();</script>');

			$vuser = $rs->getmenu2('autid','',true,false,0,' id="autid" ');	


		//NEW 09092020 UNTUK KWITANSI ASLI
		} else if($autgid == 24) {
			$check_auth = $base->dbQuery("SELECT a.autid FROM auth a WHERE pid = '{$_SESSION['userdata']->pid}' AND a.autgid = 24");
			if(!$check_auth->EOF)
					$sqlx = "SELECT name_real, pid FROM person WHERE pid = '{$_SESSION['userdata']->pid}'";
			else $sqlx = "SELECT 1=2";		

			$rsx  = $base->dbQuery($sqlx);
			if($rsx->EOF) 
				die('<script language="javascript">alert(\'Tidak mempunyai otoritas!\'); window.close();</script>');
			
		} else {
			$autid = "$('#autid').val()";
			$login_autid = $base->dbGetOne("
    						SELECT autid
    						FROM auth
    						WHERE pid = '{$_SESSION['userdata']->pid}'
      						AND autgid = $autgid");
			$default_autid = $login_autid ? $login_autid : $autid;
			$sql = "SELECT y.name_real,x.autid FROM auth x, person y WHERE x.pid=y.pid AND x.autgid=$autgid AND x.autid != 0 ORDER BY UPPER(y.name_real)";
			$rs  = $base->dbQuery($sql);
			$vuser = $rs->getmenu2('autid',$default_autid,true,false,0,' id="autid" ');
		}

		$subtitle = $base->dbGetOne("SELECT subtitle FROM auth_group where autgid=$autgid");

		// FT-229176-TC91882-Mapping_Discount[AI] START
		// autgid 18 = otorisasi diskon (billing & payment) - alasan wajib dari master alasan_diskon
		if ($autgid == 18)
		{
			$rs_alasan_diskon = $base->dbQuery("SELECT alasan AS nama, alasan AS id FROM alasan_diskon WHERE is_active = true ORDER BY alasan");
			$keterangan_field = $rs_alasan_diskon->getMenu2('keterangan', '', true, false, 0, 'class="textbox" id="keterangan"');
		}
		else
		{
			$keterangan_field = '<textarea name="keterangan" id="keterangan" cols="45" placeholder="Isikan keterangan, untuk memudahkan saat pencarian riwayat."></textarea>';
		}
		// FT-229176-TC91882-Mapping_Discount[AI] END

		$tpl->assign(array(
		"TITLE"  	=> $base->getLang("Otorisasi Akses"),
		"SUBTITLE"  => $base->getLang($subtitle),
		"PASSWD" 	=> "Password",
		"SUBMIT" 	=> $base->getlang("Submit"),
		"CLOSE" 	=> $base->getlang("Tutup"),
		"USER"		=> $base->getlang("Nama User"),
		"VUSER"		=> $vuser,
		"pass_salah"=> $base->getlang("Password tidak sesuai"),
		"pass_isi"	=> $base->getlang("Password harus diisi"),
		"autid_isi"	=> $base->getlang("Nama user harus diisi"),
		"id"		=> $id,
		"mode"		=> $mode,
		"pid"		=> $pid,
		"autid"		=> $autid,
		"description" => $this->get_var("description"),
        'VAUTGID'   => $autgid,
		"base_id" => $base_id,
		// FT-229176-TC91882-Mapping_Discount[AI] START
		"KETERANGAN_FIELD" => $keterangan_field,
		// FT-229176-TC91882-Mapping_Discount[AI] END
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_cek_password($base)/*{{{*/
	{
		//$base->db->debug = true;
		$pass = $this->get_var('pass', '');
		$ditemukan = 0;
		$mode = $this->get_var("mode","self");
		$autid = $this->get_var("autid",0);
		if($mode=="self"){
			$pid = $this->get_var("pid",$_SESSION["userdata"]->pid);
			if ($pass == $_SESSION['userdata']->P['password']){
				$ditemukan = 1;
				
				$record['autid']  	   = $autid;
				$record['pid'] 	  	   = $pid;
				$record['autgid'] 	   = 0;
				$record['description'] = $this->get_var("description");
				$record['create_id']   = $_SESSION['userdata']->pid;
				$record['modify_id']   = $_SESSION['userdata']->pid;
				$record['base_id']   = $this->get_var("base_id");

				$sql = "select * from auth_history where 1=2";
				$rs = $base->dbquery($sql);
				$sql_ins = $base->db->getInsertSql($rs,$record);
				$insert = $base->dbquery($sql_ins);
			}
		}elseif($mode=="personincharge"){ // tambahan untuk penunjang medis
			$pass = md5($pass);
			$pid_pass = $base->dbGetOne("SELECT login_pass FROM web_users where pid=$autid");
			if ($pass == $pid_pass){
				$ditemukan = 1;
				if($this->get_var("autid") == '') die("0");

				$arr_desc = explode('_', $this->get_var('description'));
				$module = $arr_desc[0];

				if($module == 'editorderrad') $autgid_penunjang = 5; // radiologi
				elseif($module == 'editorderlab') $autgid_penunjang = 3; // laboratorium
				
				$record['autid']  	   = 0;
				$record['pid'] 	  	   = $autid;
				$record['autgid'] 	   = $autgid_penunjang;
				$record['description'] = $this->get_var("description");
				$record['create_id']	= $this->get_var("autid");
				$record['modify_id']	= $this->get_var("autid");
				$record['base_id']   = $this->get_var("base_id");

				$sql = "select * from auth_history where 1=2";
				$rs = $base->dbquery($sql);
				$sql_ins = $base->db->getInsertSql($rs,$record);
				$insert = $base->dbquery($sql_ins);
			}
		}else{
			$pid = $base->dbGetOne("SELECT pid FROM auth where autid=$autid");
			$pass = md5($pass);
			$pid_pass = $base->dbGetOne("SELECT login_pass FROM web_users where pid=$pid");

			// PF-251329-TC109974-Pembuatan_autorisasi_pada_pengiriman_WA_portal_pasien_di_cari_hasil_penunjang_(lab_dan_rad)[AI] START
			// Otorisasi Send WA hasil penunjang: terbitkan token sesi (sekali pakai) yang diverifikasi wablas::sub_send_wa_ajax.
			// autid berasal dari browser, maka wajib dipastikan benar-benar anggota grup otorisasi WA.
			$desc_otorisasi_wa = $this->get_var('description', '', 'string');
			if ($pass == $pid_pass && strpos($desc_otorisasi_wa, 'send_wa_hasil_') === 0)
			{
				$autgid_grup_wa = $base->dbGetOne("SELECT autgid FROM auth_group WHERE description = 'Otorisasi Kirim WA Hasil Penunjang'");
				$autgid_user_wa = $base->dbGetOne("SELECT autgid FROM auth WHERE autid = " . intval($autid));

				if ($autgid_grup_wa == '' || $autgid_grup_wa != $autgid_user_wa) die("0");

				$_SESSION['wa_otorisasi_penunjang'] = array('waktu' => time(), 'autid' => intval($autid));
			}
			// PF-251329-TC109974-Pembuatan_autorisasi_pada_pengiriman_WA_portal_pasien_di_cari_hasil_penunjang_(lab_dan_rad)[AI] END
			if ($pass == $pid_pass){
				$ditemukan = 1;
				
				$record['autid']  	   = $autid;
				$record['pid'] 	  	   = $pid;
				$record['autgid'] 	   = $base->dbGetOne("SELECT autgid FROM auth where autid=$autid");
				$record['description'] = $this->get_var("description");
				$record['create_id']	   = $_SESSION['userdata']->pid;
				$record['modify_id']	   = $_SESSION['userdata']->pid;
				$record['base_id']   = $this->get_var("base_id");

				$sql = "select * from auth_history where 1=2";
				$rs = $base->dbquery($sql);
				$sql_ins = $base->db->getInsertSql($rs,$record);
				$insert = $base->dbquery($sql_ins);
			}
		}
		die("$ditemukan");
	}
}
?>
