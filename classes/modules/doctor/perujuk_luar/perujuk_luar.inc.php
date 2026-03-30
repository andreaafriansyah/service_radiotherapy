<?php
/**
  * Last Updated: 2010/08/02 15:26:14, Raden Mas Akim <yayasunarya@gmail.com>
  * menampilkan formula resep untuk yang rawat inap
*/
class perujuk_luar extends Doctor
{

	function sub_controller($base)/*{{{*/
		  {
			$submenu = $this->get_var('cmd');
			if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
			{
			  $func = "sub_$submenu";
			  $this->$func($base);
			}
			else return $this->sub_view_flow($base);
		  }/*}}}*/
	
	function sub_daftar_perujuk_luar($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('perujuk_luar.html');
		$tpl->defineDynamicBlock('row');
		$nama_dokter = $this->get_var('nama_dokter');
		$tipe = $this->get_var('tipe_perujuk');
		
		$add="";
		if($nama_dokter!='')
			$add = " AND LOWER(a.nama) like '%".strtolower($nama_dokter)."%' ";
		if($tipe!='')
			$add .= " AND a.tipe_perujuk = {$tipe}";
		
		$sql = "SELECT a.*, b.deptname FROM perujuk_luar a, referrer_dept b WHERE a.is_del<>'t' and a.tipe_perujuk=b.rdid {$add} ORDER BY a.tipe_perujuk, lower(a.nama)";
		$p = new TeraNavbar($base);
		
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
				$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);

		
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr><td colspan="6" align="center"><em>Data tidak ada</em></td></tr>');
		}
		$num = ($this->Q['row'])*20;
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no+$num,
				'NAMA'		=> $rs->fields['nama'],
				'TELEPON'	=> $rs->fields['telp'],
				'VALMT'		=> $rs->fields['alamat'],				
				'VTIPE'		=> $rs->fields['deptname'],
				'vplid'		=> $rs->fields['plid'],
				'SID'		=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}
		
		$sqlTipe = "select deptname, rdid FROM referrer_dept";
		$rsTipe = $base->dbQuery($sqlTipe);
		$cbTipe = $rsTipe->getMenu2('tipe_perujuk', $tipe, true, false, 0, 'id="tipe_perujuk"');
		
		$tpl->assign(array(
			'LIST' => 'Daftar Perujuk Luar RS',
			'CARI_DOKTER' => $base->getlang('Cari Perujuk'),
			'VNAMA_DOKTER' => $this->get_var('nama_dokter'),
			'Tipe' => $base->getlang('Tipe'),
			'CBTIPE' => $cbTipe,
			'FIND'=>$base->getlang('Cari'),
			'Nama'=>$base->getlang('Nama'),
			'Telepon'=>$base->getlang('No. Telp'),
			'Alamat'=>$base->getlang('Alamat'),
			'Fungsi'=>$base->getlang('Fungsi'),
			'Add'=>$base->getlang('Tambah'),
			'Edit'=>$base->getlang('Edit'),
			'Hapus'=>$base->getlang('Hapus'),
			'SID'		=> MYSID,
		));
		
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_perujuk_luar_add($base)
	{

		$tpl = $base->_get_tpl('perujuk_luar_add.html');
		$plid = $this->get_var('plid');
		$Submit = $this->get_var('Submit');
		$act = $this->get_var('act');
		
		// delete
		if($act)
		{
			$sqlu = "update perujuk_luar set is_del='t' where plid={$plid}";
			$base->dbQuery($sqlu);
			
			die('<script language="javascript">
					window.location.replace(\'?mod=perujuk_luar&cmd=daftar_perujuk_luar&'.MYSID.'\');
				</script>');
		}
		
		// save transaction
		if($Submit)
		{
			$base->db->debug =true;
			$sql = $plid ? "select * from perujuk_luar where plid={$plid}" : "select * from perujuk_luar where 1=2";
			$rs = $base->dbQuery($sql);
			
			$rec['tipe_perujuk'] = $this->get_var('tipe_perujuk');
			$rec['nama'] = $this->get_var('nama');
			$rec['individu_perujuk'] = $this->get_var('individu_perujuk');
			$rec['telp'] = $this->get_var('telp');
			$rec['alamat'] = $this->get_var('alamat');
			$rec['tipe_rs'] = $this->get_var('combo_type');
			$rec['specialist_id'] = $this->get_var('specialist');
			
			$sqli = $plid ? $base->db->getUpdateSql($rs, $rec) : $base->db->getInsertSql($rs, $rec);
			$base->dbQuery($sqli);
			
			die('<script language="javascript">
					window.opener.location.reload();
					window.close();
				</script>');
		}
		
		if($plid)
		{
			$sql = "select * from perujuk_luar where plid={$plid}";
			$rs = $base->dbQuery($sql);
		}


		
		$sqlTipe = "select deptname, rdid FROM referrer_dept WHERE rdid NOT IN (3,5,8,9,7,10) ORDER BY rdid";
		$rsTipe = $base->dbQuery($sqlTipe);
		$cbTipe = $rsTipe->getMenu2('tipe_perujuk', $rs->fields['tipe_perujuk'], true, false, 0, 'id="tipe_perujuk" onchange="showHideDok();"');

		## combo type
		$sql_t = "SELECT 'A','A' UNION ALL
				SELECT 'B','B' UNION ALL
				SELECT 'C','C'";
		$rt    = $base->dbQuery($sql_t);
		$combo_t = $rt->getMenu2('combo_type',$rs->fields['tipe_rs'],true,false,0,"class='textbox' id='combo_type'");

		## end combo type

		$sql_specialist = "select specialist_name, msid FROM mst_specialist WHERE is_status IS TRUE ORDER BY specialist_name";
		$rs_specialist = $base->dbQuery($sql_specialist);
		$cb_specialist = $rs_specialist->getMenu2('specialist', $rs->fields['specialist_id'], true, false, 0, 'id="specialist"');
		
		$tpl->assign(array(
			'LIST' => $plid ? $base->getlang('Tambah') . ' ' . $base->getLang('Perujuk Luar RS') : $base->getlang('Rubah') . ' ' . $base->getLang('Perujuk Luar RS'),
			'CARI_DOKTER' => $base->getlang('Cari Perujuk'),
			'VNAMA_DOKTER' => $this->get_var('nama_dokter'),
			'COMBO_TYPE'	=> $combo_t,
			'Tipe' => $base->getlang('Tipe'),
			'CBTIPE' => $cbTipe,
			'ADD' => $plid ? $base->getlang('Rubah'):$base->getlang('Tambah'),
			'Tutup' => $base->getlang('Tutup'),
			'Nama' => $base->getlang('Nama'),
			'No. Telp' => $base->getlang('No. Telp'),
			'Alamat' => $base->getlang('Alamat'),
			
			'vplid'=> $plid,
			'vnama'=> $rs->fields['nama'],
			'VIND_PERJ'=> $rs->fields['individu_perujuk'],
			'vtelp'=> $rs->fields['telp'],
			'valm'=> $rs->fields['alamat'],
			'vspesialis' => $rs->fields['spesialis'],
			'CMB_SPECIALIST' => $cb_specialist,
			'SID'		=> MYSID,
		));
		
		$this->tpl = $tpl;
	}
	
	
	
	
}
?>