<?php
/**
 * @author  Erik  : 25 jan 2011
*/
loadClass('dateparse');
class otorisasi extends MasterData
{
	var $tpl 	  = "";
	var $modname  = "otorisasi";
	var $errormsg = "";
 
	//parameter 'base' is a caller class that extends base class
	function otorisasi(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("otorisasi: base class not loaded");
		//run parent's constructor
		$this->modules();
		if (method_exists($this,"sub_$submenu")){
			$func = "sub_$submenu";
			$this->$func($base);
		}else htmldie("otorisasi: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

 	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
			$func = "sub_$submenu";
			$this->$func($base);
		}else return $this->sub_otorisasi($base);
	}/*}}}*/
	
	function sub_otorisasi($base)
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('otorisasi.html');
		$this->_var_static($base, $tpl);
		$this->_var_dynamic($base, $tpl);
		$this->_list_otorisasi($base, $tpl);
		$this->tpl=$tpl;
	}/*}}}*/
	
	function _var_static(&$base, $tpl)
	{
		$tpl->assign(array(
		'JUDUL'		=> $base->getLang('Daftar Otorisasi Akses'),
  		'GROUP'  	=> $base->getLang('Group Otorisasi'),
		'USER'  	=> $base->getLang('Nama User'),
		'OTO_GROUP' => $base->getLang('Group Otorisasi'),
		'USER'  	=> $base->getLang('Nama User'),
		'FUNGSI'  	=> $base->getLang('Fungsi'),
		'Tampil'  	=> $base->getLang('Tampil'),
		'Tambah'  	=> $base->getLang('Tambah'),
		));
	}/*}}}*/
	
	function _var_dynamic(&$base, $tpl)
	{
		//$sql_jopr  = "SELECT description,autgid FROM auth_group WHERE autgid != 0 ORDER BY autgid";
        $sql_jopr  = "SELECT description,autgid FROM auth_group WHERE true ORDER BY autgid";
		$rs_jopr   = $base->dbQuery($sql_jopr);
		$vjoperasi = $rs_jopr->getmenu2('autgid',$this->get_var('autgid'),true,false,0," class='textbox' id='autgid' ");
		
		$vtdk	  = "<input type='text' name='nama_user' id='nama_user' value='".$this->get_var('nama_user')."'>";
	
		$tpl->assign(array(
  		'IGROUP' => $vjoperasi,
		'IUSER'	 => $vtdk,
		'submit_hide'=> ($this->get_var('cari'))? '' : 'none',
		));
	}/*}}}*/
	
	function _list_otorisasi(&$base, $tpl)
	{
		//if($_SESSION['userdata']->pid == "-72") $base->db->debug = true;
		$tpl->defineDynamicBlock('row');
		$nama_user = $this->get_var('nama_user');
		$autgid  = $this->get_var('autgid');
		
		$add_ntdk = "";
		if($nama_user=="") $add_ntdk .= ""; else $add_ntdk .= " AND lower(z.name_real) like '%".strtolower($nama_user)."%'";
		if($autgid=="") $add_ntdk .= ""; else $add_ntdk .= " AND y.autgid = ".$autgid;
		
		$sql ="SELECT x.autid, y.description, z.name_real
				FROM  auth x RIGHT JOIN person z on x.pid=z.pid, auth_group y
				WHERE true --x.autgid != 0 
                $add_ntdk 
				AND x.autgid = y.autgid
				ORDER BY x.autgid";
		
		//echo "<pre>$sql</pre>";
		$p = new TeraNavbar($base);
		//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$rs = $p->Execute($sql,'50','50');
		if($rs->EOF){
			$tpl->assign(array(
			'row' 		=> '<tr align="center" bgcolor="#F5F5F5"><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
			'PREVNEXT'	=> '',
			));
		}else{
			foreach($this->P as $k => $v){
				$add_link .= "&".$k."=".$v;
			}
			$link = "&mod=otorisasi&".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link;
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++){
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
			$no = 1 + (50 * ((int)$this->get_var('row', 0)));
			while(!$rs->EOF)
			{
				$value = addslashes($rs->fields['description'].' - '.$rs->fields['name_real']);
				$vfungsi = '<input type="button" class="btn btn-danger" value="Hapus"
onclick="if(confirm(\'Yakin data '.$value.' akan dihapus?\')){ 
window.location.replace(\'?mod=otorisasi&cmd=hapus_otorisasi&autid='.$rs->fields['autid'].'&autgid='.$autgid.'&nama_user='.$nama_user.'\'); }" 
name="hapususer">';
				//$vfungsi = '<input type="button" class="btn btn-danger" value="Hapus" onclick="if(confirm(\''.$base->getLang('Yakin data ').$rs->fields['description'].' - '.$rs->fields['name_real'].' akan dihapus?\')){ window.location.replace(\'?mod=otorisasi&cmd=hapus_otorisasi&autid='.$rs->fields['autid'].'&autgid='.$autgid.'&nama_user='.$nama_user.'\'); }" name="hapususer" class="buttons">';
				$tpl->assignDynamic('row',array(
				'vno' 		=> $no,
				'vgroup' 	=> $rs->fields['description'],
				'vuser' 	=> $rs->fields['name_real'], 			
				'vfungsi'	=> $vfungsi,   
				));
				$tpl->parseConcatDynamic('row');	  				    				    	
				$rs->moveNext();
				$no++;
			}
		}
	}/*}}}*/
	
	function sub_hapus_otorisasi($base)
	{
		//$base->db->debug = true;
		$autid = $this->get_var('autid');
		if(!$autid) die("no auth id");
		$autgid = $this->get_var('autgid');
		$nama_user = $this->get_var('nama_user');
		$rs = $base->dbquery("DELETE FROM auth WHERE autid='$autid'");
		if (!$rs)
		{
			$this->errmsg = $base->db->errorMsg() . "<br>";
			die();
		}
		die('<script language="javascript">window.location.replace(\'?mod=otorisasi&autgid='.$autgid.'&nama_user='.$nama_user.'&cari=Tampil\')</script>');
	}/*}}}*/
	
	function sub_tambah_otorisasi($base)
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('otorisasi_add.html');
		$this->_var_static_add($base, $tpl);
		$this->_var_dynamic_add($base, $tpl);
		$this->tpl=$tpl;
	}/*}}}*/
	
	function _var_static_add(&$base, $tpl)
	{
		$tpl->assign(array(
		'JUDUL'		=> $base->getLang('Tambah Otorisasi Akses'),
  		'GROUP'  	=> $base->getLang('Group Otorisasi'),
		'USER'  	=> $base->getLang('Username - Nama Asli'),
		'USERNAME'  => $base->getLang('Username'),
		'NAMEREAL'  => $base->getLang('Nama Asli'),
		'Simpan'  	=> $base->getLang('Simpan'),
		'Tutup'  	=> $base->getLang('Tutup'),
		'group_kosong' => $base->getLang('Group otorisasi harus dipilih'),
		'pid_kosong' => $base->getLang('User harus dipilih'),
		));
	}/*}}}*/
	
	function _var_dynamic_add(&$base, $tpl)
	{
		$autgid = $this->get_var('autgid','');
		$sql_jopr  = "SELECT description,autgid FROM auth_group WHERE true ORDER BY autgid";
		$rs_jopr   = $base->dbQuery($sql_jopr);
		$vjoperasi = $rs_jopr->getmenu2('autgid',$autgid,true,false,0," class='textbox' id='autgid' ");
		
		$sql_user  = "SELECT x.login_name, x.pid FROM web_users x WHERE 1=2";
		if($autgid!=''){
		$sql_user  = "SELECT (x.login_name||' - '||y.name_real) as nama, y.pid
					  FROM web_users x, person y
					  WHERE x.pid = y.pid
					    AND x.pid not in (SELECT z.pid FROM auth z WHERE z.autgid=$autgid)
					  ORDER BY (x.login_name||' - '||y.name_real)";
		}
		$rs_user   = $base->dbQuery($sql_user);
		$vuser = $rs_user->getmenu2('pid',$this->get_var('pid'),true,false,0," class='textbox' id='pid' ");
		
		$tpl->assign(array(
  		'IGROUP' => $vjoperasi,
		'IUSER'  => $vuser,
		));
	}/*}}}*/
	
	function sub_tambah_otorisasi_act($base)
	{
		//$base->db->debug = true;
		$autgid = $this->get_var('autgid');
		$pid = $this->get_var('pid');
		$record['autgid']	= $autgid;
		$record['pid']		= $pid;
		$record["create_id"] = $_SESSION['userdata']->pid;
		$record["modify_id"] = $_SESSION['userdata']->pid;
		$rs = $base->dbquery("SELECT * FROM auth WHERE 1=2");
		$sql = $base->db->getInsertSQL($rs,$record);
		if($sql != '') $rs = $base->dbquery($sql);
		die('<script language="javascript">window.opener.location.reload();window.close();</script>');
		
	}/*}}}*/
	
}
?>
