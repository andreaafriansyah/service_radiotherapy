<?php
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4 foldmethod=marker */
// +----------------------------------------------------------------------+
// | PHP version 4                                                        |
// +----------------------------------------------------------------------+
// | Copyright (c) 2004 Terakorp Indonesia                                |
// | All rights reserved.                                                 |
// +----------------------------------------------------------------------+
// | Authors: dadan <developer7@gmail.com>		                          |
// +----------------------------------------------------------------------+
//

/**
 * Load DateParse class.
 */
Base::loadClass('dateparse');

/**
 * Load TeraNavbar class.
 */
Base::loadClass('navbar.teranavbar');
/*
loadClass('image_thumbnail'); 
*/
class free_sms extends Modules
{
    var $tpl = null;
    var $modname = "free_sms";
    var $errormsg = "";
	
    function free_sms(&$base, $submenu = '')
    {
        if (!defined('BASE_LOADED')) 
		{
            die('Error in free_sms Module: base class not loaded');
        }

        // Run parent constructor.
        parent::Modules();

        if ($this->get_var('isDebug', 0) == 1) 
		{
            $this->_setDebug($base);
        }
	
        $function = 'sub_' . $submenu;
        if (method_exists($this, $function)) 
		{
            $this->$function($base);
        } 
		else 
		{
            htmldie('Error in free_sms Module: undefined method ' . $func . '()');
        }
    }

    // }}}
    // {{{ sub_controller()

    /**
     * Controller, sub command via HTTP GET/POST variables, for decrease xml
     * tags, on the layout file.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_controller(&$base) /*{{{*/
    {
        $submenu = $this->get_var('cmd');
        $function = 'sub_' . $submenu;
        
		if (method_exists($this, $function) &&
            (!eregi('controller', $submenu)))
        {
            $this->$function($base);
        } 
		else 
		{
            $this->sub_add_sms($base);
        }
    } /*}}}*/
    // }}}
		
	function _sms_box($base, $msg="")/*{{{*/
	{
    // sms box, same like sms box on main page
		$tpl = $base->_get_tpl("add_sms.html");
		
		if($_SESSION['userdata']->is_admin=='t') $dis = '';
		else $dis = 'readonly';
		
		$tpl->assign(array(
			'MSG'		=> $msg,
			'NOHP'		=> '<input name="nomor" size="30" type="text" '.$dis.' class="textbox">',
			'VCURUSER'	=> $_SESSION['cusername'],
			'AHREF'		=> 'index.php?mod=free_sms&cmd=add_act_sms'		
			
		));
		
		return $tpl;
	}/*}}}*/
  //dummy function to show menu in admin page
  function sub_add_sms(&$base, $msg="")/*{{{*/
  {
		$tpl = $base->_get_tpl('sms.html');
		
		$tpl->assign('VSMSFORM', $this->_sms_box($base, $msg), 'template');
		
		global $hp_gagal, $hp_berhasil;
		
		$sts = (isset($hp_berhasil) ? '<font color=blue><b>Berhasil Terkirim : '.$hp_berhasil.'</b></font><br>' : '');
		$sts .= (isset($hp_gagal) ? '<font color=red><b>Gagal Terkirim : '.$hp_gagal.'</b></font>' : '');
		
		$tpl->assign('VSMSSTATUS', $sts);
		$this->tpl = $tpl;
		return $tpl;
  }/*}}}*/
  
  function sub_add_act_sms($base)
  {
  	$rsw = $base->dbQuery("SELECT login_name FROM web_users WHERE pid=".$_SESSION['cuserid']);
  	$sql = "SELECT nama FROM tbl_pegawai WHERE LOWER(nip) = LOWER('".$rsw->fields['login_name']."')";
	$rsn = $base->dbQuery($sql);
	
	$nomor = str_replace(" ","",$this->get_var('nomor'));
	$pesan = $this->get_var('pesan');
	//$pesan = $pesan.' <Pengirim: '.$_SESSION['cusername'].'>';
	$pesan = $pesan.' <Pengirim: '.trim($rsn->fields['nama']).'>';
	
	$no_arr = explode(",", $nomor);
	foreach($no_arr as $k => $v)
	{
		$vnom = substr($v, 0, 1);
		$vnome = substr($v, 1);
		if($vnom == 0) $vnomor = '62'.$vnome;
		else $vnomor = $v;
		
		$vno_arr[$k] = $v; 
		$qry = str_replace('{NOHP}', $vnomor, $base->kcfg["sms_url"]);
		$qry = str_replace('{MSG}', urlencode($pesan), $qry);
	
		//print('<!--'.$qry.'-->'."\n");
		//die();
		$f = fopen($qry, "r");
    //$f = false;
    if(!$f) {
			$msg = 'Gagal Terkirim';
			return $this->sub_add_sms($base, $msg);
		}
		
		while($f!=false && !feof($f)) $hsl .= fread($f, 1024);
		if ($f) fclose($f);
		
		$msg = 'Pesan Terkirim';	
	}
	
	return $this->sub_add_sms($base, $msg);
	//below is old script
		if(($pesan <> "") and ($nomor <> ""))
		{
			$this->_parsing_hp($base,$pesan,$nomor);
		}
		return $this->sub_add_sms($base);
  }
  
  function _parsing_hp($base,$pesan,$nomor)
  {
		global $cnama;
		global $cuserid;
		global $clevel;
		global $hp_gagal;
		global $hp_berhasil;
		
		//$check_hp = $this->_check_hp($base,$arr_hp);

		$arr_hp=split(",",$nomor);	
		$kirim_pesan = "From ".trim($cnama)." $pesan Delivered From Wika SMS Server";
		print_r($arr_hp);
		while (list ($key, $val) = each ($arr_hp)) 
		{
			//if(($clevel=="1") or ($clevel=="4")) // I don't know what for is this? <dedi_h>
			//{
			//	$this->kirim_sms($kirim_pesan,$var);
			//	$hp_berhasil = $hp_berhasil + 1;
			//}
			//else
			//{
				if($this->_check_hp($val)==true){
					$this->kirim_sms($kirim_pesan,$val);
					$hp_berhasil = $hp_berhasil + 1;
				}
				else
				{
					$hp_gagal= $hp_gagal + 1;
				}
			//}
		}
  }

function kirim_sms($pesan,$nomor)
{
	passthru('/usr/bin/scmxx -d /dev/ttyS0 --send --sms --direct -n '.$nomor.' -t "'.$pesan.'"');
}

function _check_hp($nomor){
	$sql = "select nama as \"nama_depan\",nomor_hp as \"nomor_hp\" from tbl_pegawai where nomor_hp='$nomor'";
	$conn= pg_connect("dbname=wika user=test password=test");
	$result = pg_exec($conn,$sql);
	$nums = pg_numrows($result);
	
	$hasil = ($nums>0);

	print($sql.'<br>');
	return $hasil;
}
  
  function sub_frame_hp($base)
  {
  	$tpl = $base->_get_tpl("frame_hp.html");	
	$this->tpl = $tpl;
  }
  
  function sub_folder($base)
  {
	$tpl = $base->_get_tpl("folder.html");	
	$this->tpl = $tpl;
  }
	
	function sub_contact($base)
	{
		print("&nbsp;");
    if($this->get_var('km')=="2")
    {
		  // pelaksana sharing
		  $tpl = $base->_get_tpl("km_contact.html");
    }
	elseif($this->get_var('km')=="5")
	{
		  // peserta sharing
		  $tpl = $base->_get_tpl("km_contact_5.html");
	}
    elseif($this->get_var('km')=="1")
    {
		  $tpl = $base->_get_tpl("km_contact_1.html");
    }
    else
    {
		  $tpl = $base->_get_tpl("sms_contact.html");
    }
		$tpl->defineDynamicBlock('row');
		
		$snama = strtolower($this->get_var('nama'));
		$tpl->assign('VSRCNAMA', $snama);
		
		$addsql = $snama == '' ? "" : " AND (LOWER(nama) LIKE '%%{$snama}%%' OR LOWER(nomor_hp) LIKE '%%{$snama}%%')";
		$addsql2 = $snama == '' ? "" : " AND (LOWER(first_name) LIKE '%%{$snama}%%' OR LOWER(nip) LIKE '%%{$snama}%%')";
    if($this->get_var('km')=="1" || $this->get_var('km')=="2" || $this->get_var('km')=="5")
    {
      $sql = "SELECT  first_name AS nama, nip AS nomor_hp,user_id AS pid
        FROM  tbl_user
        WHERE   nip IS NOT NULL AND nip <>'' {$addsql2}
        ORDER BY nama";
    }
    else
    {
		  $sql = "SELECT 	name_real,
	    			      mobile_nr,
                  pid
				FROM 	person 
				WHERE 	mobile_nr IS NOT NULL AND mobile_nr <>'' {$addsql} 
				ORDER BY name_real";
    }
		$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,10,10);
    $l= "";
    $links = $p->getlinks("all","on");
    if(!$rs->EOF)
		{
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}
    else
    {
			$tpl->assign('PREVNEXT','No data found.');
			$tpl->assign('row', '');
    }
		$i = 0;
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VCLASS'	=> ($i++&1)==1 ? 'daftarGarisGenap' : 'daftarGarisGanjil',
				'VNOMOR'	=> trim(str_replace(" ","",$rs->fields['mobile_nr'])),
				'VNAMA'		=> $rs->fields['name_real'],
				'VPID'		=> trim(str_replace(" ","",$rs->fields['pid'])),
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$this->tpl = $tpl;
	}
	
	function sub_contact_group($base)
	{
		$tpl = $base->_get_tpl("sms_contact_group.html");
		$tpl->defineDynamicBlock('row');
		
		$snama = strtolower($this->get_var('nama'));
		$tpl->assign('VSRCNAMA', $snama);
		
		$addsql = $snama == '' ? "" : " WHERE (LOWER(name_group) LIKE '%%{$snama}%%')";
		$sql = "SELECT 	* 
				FROM 	sms_group 
				{$addsql} 
				ORDER BY name_group";

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,10,10);
		$l= "";
		$links = $p->getlinks("all","on");
		if(!$rs->EOF)
		{
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}
		else
		{
				$tpl->assign('PREVNEXT','No data found.');
				$tpl->assign('row', '');
		}
				
		$i = 0;
		while (!$rs->EOF)
		{
			$sql = "SELECT nomor_hp FROM sms_group_pegawai WHERE sms_id=".$rs->fields['sms_id'];
			$rsp = $base->dbQuery($sql);
			
			$nomor = "";
			while(!$rsp->EOF)
			{							
				$nomor .= $rsp->fields['nomor_hp'].',';
				$rsp->moveNext();				
			}
			
			$tpl->assignDynamic('row', array(
				'VCLASS'	=> ($i++&1)==1 ? 'daftarGarisGenap' : 'daftarGarisGanjil',
				'VGROUP'	=> $rs->fields['name_group'],
				'VNOMOR'	=> str_replace(" ","",(substr($nomor, 0, -1))),
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$this->tpl = $tpl;
	}
	
	function sub_list_sms_group($base)
	{
		$tpl = $base->_get_tpl("list_sms_group.html");
		$tpl->defineDynamicBlock('row');
		
		$sql = "SELECT * FROM sms_group ORDER BY name_group";
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF)	$tpl->assign('row','');
		$i = 0;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VTDCLASS'		=> ($i&1)==1 ? 'daftarGarisGanjil' : 'daftarGarisGenap',
				'VAPPNAME'	=> $rs->fields['name_group'],
				'VSMSID'	=> $rs->fields['sms_id']
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$i++;
		}
		
		$tpl->assign('SID',MYSID);
		$tpl->assign('VDETIL', $this->sub_sms_group_pegawai($base), "template");
		$this->tpl = $tpl;
	}
	
	function sub_sms_group_pegawai($base)
	{
		$sms_id = $this->get_var('sms_id', 0);
		if ($sms_id == 0) return;
		
		$tpl = $base->_get_tpl('list_sms_group_pegawai.html');
		$tpl->defineDynamicBlock('row');
		
		$pattern = strtolower($this->get_var('pattern'));
		
		if($pattern != '') 
			$sql_add .= " AND (LOWER(p.nomor_hp) LIKE '%%$pattern%%' OR 
								LOWER(p.nama) LIKE '%%$pattern%%' OR 
								LOWER(p.jabatan) LIKE '%%$pattern%%')";
						
		$sql = "SELECT 	sg.*, p.nama, p.jabatan, p.nomor_hp, p.peg_id 
				FROM 	sms_group_pegawai sg, tbl_pegawai p 
				WHERE 	sg.peg_id=p.peg_id ".$sql_add." AND sms_id=".$sms_id;
		$p = new teraNavbar($base);
		$rs = $p->Execute($sql, 20, 10);
		$l = '';
		$links = $p->getlinks("all","on");

		for($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y]."&nbsp;&nbsp;";
		}
		$rc = $base->dbquery($sql);
        if ($rc->RecordCount() > 15) $tpl->assign('PREVNEXT',$l);
        else $tpl->assign('PREVNEXT','');
						
		if ($rs->EOF) $tpl->assign('row', '');
		$i=1;
		$koma = ",";		
		while (!$rs->EOF)
		{
			$vpegid .= $rs->fields['peg_id'].',';
						
			$tpl->assignDynamic('row', array(
				'VHP'		=>	$rs->fields['nomor_hp'],
				'VNAMA'		=>	$rs->fields['nama'],
				'VJBT'		=>	$rs->fields['jabatan'],
				'VSMSGID'	=>	$rs->fields['sms_gid'],
				'VTRCLASS'	=>	($i++&1)==1 ? 'daftargarisgenap' : 'daftargarisganjil',
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();			
		}
		
		$tpl->assign(array(
			'VSMSID'	=>	$sms_id,
			'VGROUP'	=>	$base->dbGetOne("SELECT name_group FROM sms_group WHERE sms_id={$sms_id}"),
			'VSHOW'		=>	substr($vpegid, 0, -1),
		));
		
		return $tpl;
	}
	
	function sub_sms_group_add($base)
	{		
		$tpl = $base->_get_tpl('sms_group_add.html');
		$tpl->assign(array(
			'VNAMA'	=>	'',
			'URL'	=> 	'?mod=free_sms&cmd=sms_group_add_act',			
		));
		$this->tpl = $tpl;
	}
	
	function sub_sms_group_add_act($base)
	{
		$record['name_group'] = $this->get_var('name_group');
		$record['sms_id'] = $base->dbGetOne("SELECT nextval('sms_group_sms_id_seq')");
		
		$sql = "SELECT * FROM sms_group WHERE 1=2";
		$rs = $base->dbQuery($sql);
		
		$sqli = $base->db->getInsertSql($rs, $record);
		
    	$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqli);
		
		if(!$ok) $base->db->rollBackTrans();
		else $base->db->commitTrans();
		
		$base->kcfg['soft_error'] = false;
		die('<script language="JavaScript">window.opener.location.reload();
			window.close();</script>');
	}
	
	function sub_sms_group_delete($base)
	{		
		$sms_id = $this->get_var('smsdel');
		if (is_array($sms_id))
			for ($i=0; $i<count($sms_id); $i++)
			{
				$base->dbQuery("DELETE FROM sms_group WHERE sms_id=".$sms_id[$i]);
				$base->dbQuery("DELETE FROM sms_group_pegawai WHERE sms_id=".$sms_id[$i]);				
			}			
		return $this->sub_list_sms_group($base);
	}
	
	function sub_sms_group_edit($base)
	{
		$tpl = $base->_get_tpl('sms_group_add.html');
				
		$sql = "SELECT * FROM sms_group WHERE sms_id=".$this->get_var('sms_id');
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VNAMA'	=>	$rs->fields['name_group'],
			'URL'	=> 	'?mod=free_sms&cmd=sms_group_edit_act&sms_id='.$this->get_var('sms_id'),			
		));
		$this->tpl = $tpl;
	}
	
	function sub_sms_group_edit_act($base)
	{
		$record['name_group'] = $this->get_var('name_group');
				
		$sql = "SELECT * FROM sms_group WHERE sms_id=".$this->get_var('sms_id');
		$rs = $base->dbQuery($sql);
		
		$sqlu = $base->db->getUpdateSql($rs, $record);
		
    	$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqlu);
		
		if(!$ok) $base->db->rollBackTrans();
		else $base->db->commitTrans();
		
		$base->kcfg['soft_error'] = false;
		die('<script language="JavaScript">window.opener.location.reload();
			window.close();</script>');
	}
	
	function sub_search_pegawai($base)
	{
		$sms_id = $this->get_var('sms_id');
		
		$tpl = &$base->_get_tpl('sms_group_search.html');
		$tpl->assign('SID', MYSID);
		$tpl->assign('VSMSID', $sms_id);
		$this->tpl = &$tpl;
	}
	
	function sub_sms_pegawai_add($base)
	{
		$tpl 	= $base->_get_tpl('sms_group_pegawai_add.html');
		$tpl->defineDynamicBlock('row');
		$sms_id = $this->get_var('sms_id');
		$snama 	= strtolower($this->get_var('nama'));
		$vopt 	= $this->get_var('opt', 0);
		$no_show = $this->get_var('no_show');
		
		$sql = "SELECT 'All', 0 UNION SELECT 'No HP', 1 UNION SELECT 'Nama', 2 UNION SELECT 'Jabatan', 3";
		$rop = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'SID'   	=>  MYSID,
			'VSMSID'	=>	$sms_id,
			'VSRCNAMA'	=> 	$snama,
			'VOPT'		=>	$rop->getMenu2('opt', $vopt, false, false, 0, 'id="opt" class="formfield"'),
			'VSHOW'		=>	$no_show,
        ));
		
		$sql = "SELECT * FROM tbl_pegawai WHERE nomor_hp IS NOT NULL AND nomor_hp <> '' ";
		if($no_show <> '') $sql .= " AND peg_id NOT IN({$no_show})";
		if($vopt <> 0) {
			if($vopt == 1) $sql .= " AND LOWER(nomor_hp) LIKE '%%$snama%%'";
			if($vopt == 2) $sql .= " AND LOWER(nama) LIKE '%%$snama%%'";
			if($vopt == 3) $sql .= " AND LOWER(jabatan) LIKE '%%$snama%%'";
		} else {
			$sql .= " AND (LOWER(nomor_hp) LIKE '%%$snama%%' OR 
								LOWER(nama) LIKE '%%$snama%%' OR 
								LOWER(jabatan) LIKE '%%$snama%%')";
		}
		$sql .= " ORDER BY nama";
		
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

		if ($rs->EOF) $tpl->assign('row','');
		
		$i = 0;
        while (!$rs->EOF)
        {
			$tpl->assignDynamic('row',array(
				'VTDCLASS'	=>	($i++&1)==1 ? 'daftargarisgenap' : 'daftargarisganjil',
				'VHP'		=> 	$rs->fields['nomor_hp'],
				'VPEG_ID'	=>	$rs->fields['peg_id'],
				'VNAMA'		=>	$rs->fields['nama'],
				'VJBT'		=> 	$rs->fields['jabatan'],
				'SID'		=>	MYSID
				//'USMS'		=>	'[<a href="?mod=sms&cmd=sms_pegawai_add_act&sms_id='.$sms_id.'&peg_id='.$rs->fields['peg_id'].'&'.MYSID.'">add Group</a>]',
			));
			
			$tpl->parseConcatDynamic('row');
            $rs->MoveNext();
		}
		
		$this->tpl = $tpl;			
	}
	
	function sub_sms_pegawai_add_act($base)
	{				
		$record['sms_id'] = $this->get_var('sms_id');		
		$peg_id = $this->get_var('peg_id');
		foreach($peg_id as $k => $v)
		{
			$record['peg_id'] = $v;
			$record['nomor_hp'] = $base->dbGetOne("SELECT nomor_hp FROM tbl_pegawai WHERE peg_id=".$v);
			$record['sms_gid'] = $base->dbGetOne("SELECT nextval('sms_group_pegawai_sms_gid_seq')");
		
			$sql = "SELECT * FROM sms_group_pegawai WHERE 1=2";
			$rs = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $record);
			
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$ok = $base->dbQuery($sqli);		
			if(!$ok) $base->db->rollBackTrans();
			else $base->db->commitTrans();
			
			$base->kcfg['soft_error'] = false;
		}
		
		print('
		<script language="JavaScript">
			window.opener.location.reload();
			window.close();
		</script>
		');
	}
	
	function sub_sms_pegawai_delete($base)
	{
		$sms_gid = $this->get_var('smsgroup');
		if (is_array($sms_gid))
			for ($i=0; $i<count($sms_gid); $i++)
			{
				$base->dbQuery("DELETE FROM sms_group_pegawai WHERE sms_gid=".$sms_gid[$i]);
			}
		return $this->sub_list_sms_group($base);
	}
}
// }}}

/*
 * Local variables:
 * mode: php
 * tab-width: 4
 * c-basic-offset: 4
 * c-hanging-comment-ender-p: nil
 * End:
 */
?>
