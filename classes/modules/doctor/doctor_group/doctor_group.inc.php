<?php
/**
  * @author Luki Rustianto [luki@terakorp.com)
  * last: Mon Jan  5 13:22:54 WIT 2004
*/
loadclass('dateparse');
loadClass('navbar.teranavbar');
class doctor_group extends Doctor
{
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
		else return $this->sub_doctor_group_tarif_list($base);
	}/*}}}*/
	
	function sub_doctor_group_tarif_list($base)
	{
		$tpl = $base->_get_tpl('doctor_group_tarif_list.html');
		$tpl->defineDynamicBlock('row');
		$sql = "select * from emp_group";
		$sql .= " order by egname";		
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
		
		if ($rs->EOF) $tpl->assign('row','');		
		$num=(@intval($this->Q['row']))*$base->kcfg['maxnum'];
		$no = 1;
		while (!$rs->EOF)
		{
			$tpl->AssignDynamic('row', array(
				'no'		=>	$no+$num,
			));
			
			$tpl->AssignDynamic('row', array(
				'egid'				=>	$rs->fields['egid'],
				'egname'			=>	$rs->fields['egname'],
				'egstdrate'			=>	($rs->fields['egstdrate']!='')?substr($rs->fields['egstdrate'],0,strlen($rs->fields['egstdrate'])-3):0,
				'egstdrate_p'		=>	($rs->fields['egstdrate_p']!='')?substr($rs->fields['egstdrate_p'],0,strlen($rs->fields['egstdrate_p'])-3):0,
				'egtarif_rs'		=>	($rs->fields['egtarif_rs']!='')?substr($rs->fields['egtarif_rs'],0,strlen($rs->fields['egtarif_rs'])-3):0,
				'egtarif_rs_p'		=>	($rs->fields['egtarif_rs_p']!='')?substr($rs->fields['egtarif_rs_p'],0,strlen($rs->fields['egtarif_rs_p'])-3):0,
				'egshare_konsul'	=>	($rs->fields['egshare_konsul']!='')?substr($rs->fields['egshare_konsul'],0,strlen($rs->fields['egshare_konsul'])-3):0,
				'egstdrate_malam'	=>	($rs->fields['egstdrate_malam']!='')?substr($rs->fields['egstdrate_malam'],0,strlen($rs->fields['egstdrate_malam'])-3):0,
				'egstdrate_p_malam'	=>	($rs->fields['egstdrate_p_malam']!='')?substr($rs->fields['egstdrate_p_malam'],0,strlen($rs->fields['egstdrate_p_malam'])-3):0,
				'egtarif_rs_malam'	=>	($rs->fields['egtarif_rs_malam']!='')?substr($rs->fields['egtarif_rs_malam'],0,strlen($rs->fields['egtarif_rs_malam'])-3):0,
				'egtarif_rs_p_malam'=>	($rs->fields['egtarif_rs_p_malam']!='')?substr($rs->fields['egtarif_rs_p_malam'],0,strlen($rs->fields['egtarif_rs_p_malam'])-3):0,
				'egshare_konsul_m'	=>	($rs->fields['egshare_konsul_m']!='')?substr($rs->fields['egshare_konsul_m'],0,strlen($rs->fields['egshare_konsul_m'])-3):0,
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
		
		$this->_fill_static_group_tarif($base, $tpl);
		
		$this->tpl = $tpl;
	}
	
	function sub_group_tarif_edit($base)
	{
		$tpl = $base->_get_tpl('doctor_group_tarif_edit.html');
		$this->_fill_static_group_tarif($base, $tpl);
		$egid = $this->get_var('egid',0);
		
		$sql = "select * from emp_group where egid=".$egid;
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
				'egid'				=>	$egid,
				'egname'			=>	$rs->fields['egname'],
				'egstdrate'			=>	($rs->fields['egstdrate']!='')?substr($rs->fields['egstdrate'],0,strlen($rs->fields['egstdrate'])-3):0,
				'egstdrate_p'		=>	($rs->fields['egstdrate_p']!='')?substr($rs->fields['egstdrate_p'],0,strlen($rs->fields['egstdrate_p'])-3):0,
				'egtarif_rs'		=>	($rs->fields['egtarif_rs']!='')?substr($rs->fields['egtarif_rs'],0,strlen($rs->fields['egtarif_rs'])-3):0,
				'egtarif_rs_p'		=>	($rs->fields['egtarif_rs_p']!='')?substr($rs->fields['egtarif_rs_p'],0,strlen($rs->fields['egtarif_rs_p'])-3):0,
				'egshare_konsul'	=>	($rs->fields['egshare_konsul']!='')?substr($rs->fields['egshare_konsul'],0,strlen($rs->fields['egshare_konsul'])-3):0,
				'egstdrate_malam'	=>	($rs->fields['egstdrate_malam']!='')?substr($rs->fields['egstdrate_malam'],0,strlen($rs->fields['egstdrate_malam'])-3):0,
				'egstdrate_p_malam'	=>	($rs->fields['egstdrate_p_malam']!='')?substr($rs->fields['egstdrate_p_malam'],0,strlen($rs->fields['egstdrate_p_malam'])-3):0,
				'egtarif_rs_malam'	=>	($rs->fields['egtarif_rs_malam']!='')?substr($rs->fields['egtarif_rs_malam'],0,strlen($rs->fields['egtarif_rs_malam'])-3):0,
				'egtarif_rs_p_malam'=>	($rs->fields['egtarif_rs_p_malam']!='')?substr($rs->fields['egtarif_rs_p_malam'],0,strlen($rs->fields['egtarif_rs_p_malam'])-3):0,
				'egshare_konsul_m'	=>	($rs->fields['egshare_konsul_m']!='')?substr($rs->fields['egshare_konsul_m'],0,strlen($rs->fields['egshare_konsul_m'])-3):0,
			));
		
		$this->tpl = $tpl;
	}
	
	function sub_group_tarif_edit_act($base)
	{
		$rec = $this->P;
		$rec['create_id'] = $rec['modify_id'] = $_SESSION['userdata']->pid;
		if($rec['egid']==0) {
			$rec['egid'] = $base->dbGetOne("SELECT nextval('emp_group_egid_seq')");
			$sql = "select * from emp_group where 1=2";
			$rs = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $rec);
		} else {
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$rec['modify_time'] = date('Y-m-d H:i:s');
			$sql = "select * from emp_group where egid=".$rec['egid'];
			$rs = $base->dbQuery($sql);
			$sqli = $base->db->getUpdateSql($rs, $rec);
		}
		$ok = $base->dbQuery($sqli);
		die('<script language="javascript">
				window.opener.location.reload();
				window.close();
			</script>');
	}
	
	function sub_group_tarif_delete($base)
	{
		$egid = $this->get_var('egid');
		$sql = "delete from emp_group where egid=".$egid;
		$base->dbQuery($sql);
		die('<script language="javascript">
				window.location.replace(\'?mod=doctor_group_tarif&'.MYSID.'\');				
			</script>');
	}
	
	function sub_doctor_group_tarif_popup($base)
	{
		$tpl = $base->_get_tpl('doctor_group_tarif_popup.html');
		$tpl->defineDynamicBlock('row');
		$sql = "select * from emp_group";
		$sql .= " order by egname";		
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
		
		if ($rs->EOF) $tpl->assign('row','');		
		$num=(@intval($this->Q['row']))*$base->kcfg['maxnum'];
		$no = 1;
		while (!$rs->EOF)
		{
			$tpl->AssignDynamic('row', array(
				'no'		=>	$no+$num,
			));
			
			$tpl->AssignDynamic('row', array(
				'egid'				=>	$rs->fields['egid'],
				'egname'			=>	$rs->fields['egname'],
				'egstdrate'			=>	($rs->fields['egstdrate']!='')?substr($rs->fields['egstdrate'],0,strlen($rs->fields['egstdrate'])-3):0,
				'egstdrate_p'		=>	($rs->fields['egstdrate_p']!='')?substr($rs->fields['egstdrate_p'],0,strlen($rs->fields['egstdrate_p'])-3):0,
				'egtarif_rs'		=>	($rs->fields['egtarif_rs']!='')?substr($rs->fields['egtarif_rs'],0,strlen($rs->fields['egtarif_rs'])-3):0,
				'egtarif_rs_p'		=>	($rs->fields['egtarif_rs_p']!='')?substr($rs->fields['egtarif_rs_p'],0,strlen($rs->fields['egtarif_rs_p'])-3):0,
				'egshare_konsul'	=>	($rs->fields['egshare_konsul']!='')?substr($rs->fields['egshare_konsul'],0,strlen($rs->fields['egshare_konsul'])-3):0,
				'egstdrate_malam'	=>	($rs->fields['egstdrate_malam']!='')?substr($rs->fields['egstdrate_malam'],0,strlen($rs->fields['egstdrate_malam'])-3):0,
				'egstdrate_p_malam'	=>	($rs->fields['egstdrate_p_malam']!='')?substr($rs->fields['egstdrate_p_malam'],0,strlen($rs->fields['egstdrate_p_malam'])-3):0,
				'egtarif_rs_malam'	=>	($rs->fields['egtarif_rs_malam']!='')?substr($rs->fields['egtarif_rs_malam'],0,strlen($rs->fields['egtarif_rs_malam'])-3):0,
				'egtarif_rs_p_malam'=>	($rs->fields['egtarif_rs_p_malam']!='')?substr($rs->fields['egtarif_rs_p_malam'],0,strlen($rs->fields['egtarif_rs_p_malam'])-3):0,
				'egshare_konsul_m'	=>	($rs->fields['egshare_konsul_m']!='')?substr($rs->fields['egshare_konsul_m'],0,strlen($rs->fields['egshare_konsul_m'])-3):0,
				'pilih'	=>	$base->getLang('Pilih'),
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
		
		$this->_fill_static_group_tarif($base, $tpl);		
		$this->tpl = $tpl;
	}
	
	function _fill_static_group_tarif($base, &$tpl)
	{
		$tpl->assign(array(
			'LIST'				=>	$base->getLang('Daftar Tarif Kelompok'),
			'Group'				=>	$base->getLang('Kelompok Tarif'),
			'Poliklinik_Pagi'	=>	$base->getLang('Poliklinik Pagi'),
			'Poliklinik_Sore'	=>	$base->getLang('Poliklinik Sore'),
			'Tarif Konsul'		=>	$base->getLang('Tarif Konsul'),
			'Jasa RM'			=>	$base->getLang('Jasa RM'),
			'PU'				=>	$base->getLang('OP'),
			'PP'				=>	$base->getLang('IP'),
			'Sharing Konsul'	=>	$base->getLang('Sharing Konsultasi'),
			'Status'			=>	$base->getLang('Status'),
			'Tambah'			=>	$base->getLang('Tambah'),
			
			'TITLE'				=>	'Add/Edit '."".$base->getLang('Kelompok Tarif')."",
			'Nama Group'		=>	$base->getLang('Nama Group'),
			'DOCTOR_TARIF'		=>	$base->getLang('Tarif Konsultasi Dokter'),
			'RS_TARIF'			=>	$base->getLang('Jasa Rumah Sakit'),
			'SHARE_KONSUL'		=>	$base->getLang('Sharing Konsultasi'),
			'Pasien_Umum'		=>	$base->getLang('Pasien Umum'),
			'Pasien_Perusahaan'	=>	$base->getLang('Pasien Perusahaan'),
			'Rp.'				=>	$base->getLang('Rp.'),
			'SUBMIT'			=>	$base->getLang('Submit'),
			'CANCEL'			=>	$base->getLang('Tutup'),
			'Tambah'			=>	$base->getLang('Tambah'),
			'delete'			=>	$base->getLang('Hapus'),
			'edit'				=>	$base->getLang('Edit'),
		));
		
		return $tpl;
	}

}
?>
