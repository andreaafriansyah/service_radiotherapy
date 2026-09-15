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
		$tipe = $this->get_var('tipe_perujuk', '', 'int');
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
		$sub_tipe = $this->get_var('sub_tipe_perujuk', '', 'int');
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END

		$add="";
		if($nama_dokter!='')
			$add = " AND LOWER(a.nama) like '%".strtolower($nama_dokter)."%' ";
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
		if($sub_tipe!='')
			$add .= " AND a.tipe_perujuk = {$sub_tipe}";
		else if($tipe!='')
			// Tipe bisa berupa kategori parent (FASKES/KOMUNITAS) yang tidak pernah punya data perujuk langsung,
			// jadi ikutkan juga semua sub tipe (child) di bawahnya.
			$add .= " AND a.tipe_perujuk IN (SELECT rdid FROM referrer_dept WHERE rdid = {$tipe} OR parent_id = {$tipe})";
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END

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
		
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
		// satu query untuk combo Tipe (parent, is_del diabaikan agar histori lama tetap bisa difilter)
		// dan sekaligus membangun peta sub tipe per parent untuk filter cascading di JS
		$sqlTipe = "select deptname, rdid, parent_id FROM referrer_dept ORDER BY parent_id NULLS FIRST, urutan, deptname";
		$rsTipe = $base->dbQuery($sqlTipe);
		$subTipeMap = array();
		while (!$rsTipe->EOF)
		{
			if ($rsTipe->fields['parent_id'])
			{
				$subTipeMap[$rsTipe->fields['parent_id']][] = array(
					'id'   => $rsTipe->fields['rdid'],
					'nama' => $rsTipe->fields['deptname'],
				);
			}
			$rsTipe->movenext();
		}
		$rsTipe->movefirst();
		$cbTipe = $rsTipe->getMenu2('tipe_perujuk', $tipe, true, false, 0, 'id="tipe_perujuk"');
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END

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
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
			'SUBTIPELABEL' => $base->getlang('Sub Tipe'),
			'SUBTIPEMAP' => json_encode($subTipeMap),
			'VSUBTIPE' => $sub_tipe,
			'MstNamaPerujuk' => $base->getlang('Masterdata Nama Perujuk'),
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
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
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
			// blok hapus kalau institusi ini sudah pernah dipakai di registrasi (via mapping Nama Perujuk-nya)
			$sudah_dipakai = $base->dbGetOne("SELECT COUNT(rr.plrrid)
				FROM perujuk_luar_registrasi_ref rr
				JOIN perujuk_luar_nama_perujuk_ref ref ON ref.plnprid = rr.plnprid
				WHERE ref.plid = ".intval($plid));
			if ($sudah_dipakai > 0)
			{
				die('<script language="javascript">
						alert(\'Perujuk ini sudah digunakan di registrasi pasien, tidak bisa dihapus.\');
						window.location.replace(\'?mod=perujuk_luar&cmd=daftar_perujuk_luar&'.MYSID.'\');
					</script>');
			}
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END

			$sqlu = "update perujuk_luar set is_del='t' where plid={$plid}";
			$base->dbQuery($sqlu);

			die('<script language="javascript">
					window.location.replace(\'?mod=perujuk_luar&cmd=daftar_perujuk_luar&'.MYSID.'\');
				</script>');
		}
		
		// save transaction
		if($Submit)
		{
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
			// institusi baru: generate plid duluan supaya bisa langsung dipakai utk mapping Nama Perujuk yang di-staging di bawah
			$is_new = !$plid;
			if ($is_new)
			{
				$plid = $base->dbGetOne("select nextval('perujuk_luar_plid_seq')");
				$rec['plid'] = $plid;
			}
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
			$sql = $is_new ? "select * from perujuk_luar where 1=2" : "select * from perujuk_luar where plid={$plid}";
			$rs = $base->dbQuery($sql);

			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
			// Tipe yang berupa parent (FASKES/KOMUNITAS) tidak boleh disimpan langsung sebagai tipe_perujuk,
			// yang disimpan selalu sub tipe-nya (leaf) kalau ada, atau tipe itu sendiri kalau memang tidak punya sub tipe.
			$tipe_perujuk = $this->get_var('tipe_perujuk', '', 'int');
			$sub_tipe_perujuk = $this->get_var('sub_tipe_perujuk', '', 'int');
			$rec['tipe_perujuk'] = $sub_tipe_perujuk ? $sub_tipe_perujuk : $tipe_perujuk;
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
			$rec['nama'] = $this->get_var('nama');
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
			// individu_perujuk (freetext) tidak dipakai lagi - Nama Perujuk sekarang dimapping dari
			// masterdata mst_nama_perujuk via perujuk_luar_nama_perujuk_ref, dikelola terpisah lewat AJAX
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
			$rec['telp'] = $this->get_var('telp');
			$rec['alamat'] = $this->get_var('alamat');
			$rec['tipe_rs'] = $this->get_var('combo_type');
			$rec['specialist_id'] = $this->get_var('specialist');

			$sqli = $is_new ? $base->db->getInsertSql($rs, $rec) : $base->db->getUpdateSql($rs, $rec);
			$base->dbQuery($sqli);

			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
			// Nama Perujuk yang di-staging di form (utk institusi baru, sebelum plid ada) ikut disimpan sekarang
			if (!empty($this->P['mnpid_baru']) && is_array($this->P['mnpid_baru']))
			{
				foreach ($this->P['mnpid_baru'] as $mnpid_baru)
				{
					$mnpid_baru = intval($mnpid_baru);
					if (!$mnpid_baru) continue;

					$sudah_ada = $base->dbGetOne("SELECT COUNT(plnprid) FROM perujuk_luar_nama_perujuk_ref WHERE plid = {$plid} AND mnpid = {$mnpid_baru}");
					if ($sudah_ada > 0) continue;

					$rs_plnpr = $base->dbQuery("SELECT * FROM perujuk_luar_nama_perujuk_ref WHERE 1=2");
					$rec_plnpr = array();
					$rec_plnpr['plid'] = $plid;
					$rec_plnpr['mnpid'] = $mnpid_baru;
					$base->dbQuery($base->db->getInsertSQL($rs_plnpr, $rec_plnpr));
				}
			}
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END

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


		
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
		// Kalau tipe_perujuk yang tersimpan adalah sub tipe (punya parent), maka combo Tipe
		// harus default ke parent-nya, dan Sub Tipe default ke nilai yang tersimpan.
		$default_tipe = $rs->fields['tipe_perujuk'];
		$default_sub_tipe = '';
		if ($default_tipe)
		{
			$rd = $base->dbQuery("SELECT parent_id FROM referrer_dept WHERE rdid = ".intval($default_tipe));
			if ($rd->fields['parent_id'])
			{
				$default_sub_tipe = $default_tipe;
				$default_tipe = $rd->fields['parent_id'];
			}
		}

		$sqlTipe = "select deptname, rdid FROM referrer_dept WHERE is_active IS TRUE AND parent_id IS NULL ORDER BY urutan, rdid";
		$rsTipe = $base->dbQuery($sqlTipe);
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
		// peta rdid => deptname (DOKTER/FASKES/KOMUNITAS/dst), dipakai JS untuk aturan show/hide/label per Tipe
		$tipeLabelMap = array();
		while (!$rsTipe->EOF)
		{
			$tipeLabelMap[$rsTipe->fields['rdid']] = $rsTipe->fields['deptname'];
			$rsTipe->movenext();
		}
		$rsTipe->movefirst();
		// onchange dialihkan ke renderTipe() supaya combo Sub Tipe (jika ada) ikut dibangun ulang saat Tipe diganti
		$cbTipe = $rsTipe->getMenu2('tipe_perujuk', $default_tipe, true, false, 0, 'id="tipe_perujuk" onchange="renderTipe();"');
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END

		// peta sub tipe per parent (FASKES, KOMUNITAS, dst), dikirim ke JS untuk combo Sub Tipe cascading
		$sqlSubTipe = "SELECT rdid, deptname, parent_id FROM referrer_dept WHERE is_active IS TRUE AND parent_id IS NOT NULL ORDER BY parent_id, urutan, rdid";
		$rsSubTipe = $base->dbQuery($sqlSubTipe);
		$subTipeMap = array();
		while (!$rsSubTipe->EOF)
		{
			$subTipeMap[$rsSubTipe->fields['parent_id']][] = array(
				'id'   => $rsSubTipe->fields['rdid'],
				'nama' => $rsSubTipe->fields['deptname'],
			);
			$rsSubTipe->movenext();
		}
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END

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

		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
		// seluruh masterdata Nama Perujuk (utk dropdown Tambah, difilter di JS supaya yg sudah dimapping tidak dobel)
		$rs_all_nama_perujuk = $base->dbQuery("SELECT mnpid, nama_perujuk FROM mst_nama_perujuk ORDER BY LOWER(nama_perujuk)");
		$allNamaPerujuk = array();
		while (!$rs_all_nama_perujuk->EOF)
		{
			$allNamaPerujuk[] = array(
				'id'   => $rs_all_nama_perujuk->fields['mnpid'],
				'nama' => $rs_all_nama_perujuk->fields['nama_perujuk'],
			);
			$rs_all_nama_perujuk->movenext();
		}

		// Nama Perujuk yang sudah dimapping ke institusi ini
		$mappedNamaPerujuk = array();
		if ($plid)
		{
			$rs_mapped = $base->dbQuery("SELECT r.plnprid, r.mnpid, m.nama_perujuk
				FROM perujuk_luar_nama_perujuk_ref r
				JOIN mst_nama_perujuk m ON m.mnpid = r.mnpid
				WHERE r.plid = ".intval($plid)."
				ORDER BY LOWER(m.nama_perujuk)");
			while (!$rs_mapped->EOF)
			{
				$mappedNamaPerujuk[] = array(
					'plnprid' => $rs_mapped->fields['plnprid'],
					'mnpid'   => $rs_mapped->fields['mnpid'],
					'nama'    => $rs_mapped->fields['nama_perujuk'],
				);
				$rs_mapped->movenext();
			}
		}
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END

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

			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
			'SUBTIPELABEL' => $base->getlang('Sub Tipe'),
			'SUBTIPEMAP' => json_encode($subTipeMap),
			'VSUBTIPE' => $default_sub_tipe,
			'TIPELABELMAP' => json_encode($tipeLabelMap),
			'ALLNAMAPERUJUK' => json_encode($allNamaPerujuk),
			'MAPPEDNAMAPERUJUK' => json_encode($mappedNamaPerujuk),
			'NamaPerujukLabel' => $base->getlang('Nama Perujuk'),
			'TambahLabel' => $base->getlang('Tambah'),
			'HapusLabel' => $base->getlang('Hapus'),
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
		));

		$this->tpl = $tpl;
	}

	// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
	function sub_ajax_add_nama_perujuk($base)/*{{{*/
	{
		$plid = $this->get_var('id_perujuk_luar', '', 'int');
		$mnpid = $this->get_var('mnpid', '', 'int');

		$dtJSON = array();

		if (!$plid || !$mnpid)
		{
			$dtJSON['ok'] = false;
			$dtJSON['msg'] = 'Data tidak lengkap.';
			die(json_encode($dtJSON));
		}

		$sudah_ada = $base->dbGetOne("SELECT COUNT(plnprid) FROM perujuk_luar_nama_perujuk_ref WHERE plid = {$plid} AND mnpid = {$mnpid}");
		if ($sudah_ada > 0)
		{
			$dtJSON['ok'] = false;
			$dtJSON['msg'] = 'Nama Perujuk ini sudah dimapping ke institusi ini.';
			die(json_encode($dtJSON));
		}

		$rs = $base->dbQuery("SELECT * FROM perujuk_luar_nama_perujuk_ref WHERE 1=2");
		$record = array();
		$record['plid'] = $plid;
		$record['mnpid'] = $mnpid;
		$sqli = $base->db->getInsertSQL($rs, $record);
		$ok = $base->dbQuery($sqli);

		if (!$ok)
		{
			$dtJSON['ok'] = false;
			$dtJSON['msg'] = 'Gagal menyimpan.';
			die(json_encode($dtJSON));
		}

		$plnprid = $base->dbGetOne("SELECT plnprid FROM perujuk_luar_nama_perujuk_ref WHERE plid = {$plid} AND mnpid = {$mnpid}");
		$nama_perujuk = $base->dbGetOne("SELECT nama_perujuk FROM mst_nama_perujuk WHERE mnpid = {$mnpid}");

		$dtJSON['ok'] = true;
		$dtJSON['plnprid'] = $plnprid;
		$dtJSON['mnpid'] = $mnpid;
		$dtJSON['nama'] = $nama_perujuk;
		die(json_encode($dtJSON));
	}/*}}}*/

	function sub_ajax_del_nama_perujuk($base)/*{{{*/
	{
		$plnprid = $this->get_var('plnprid', '', 'int');
		$dtJSON = array();

		if (!$plnprid)
		{
			$dtJSON['ok'] = false;
			$dtJSON['msg'] = 'Data tidak lengkap.';
			die(json_encode($dtJSON));
		}

		$used = $base->dbGetOne("SELECT COUNT(plrrid) FROM perujuk_luar_registrasi_ref WHERE plnprid = {$plnprid}");
		if ($used > 0)
		{
			$dtJSON['ok'] = false;
			$dtJSON['msg'] = 'Nama Perujuk ini sudah dipakai di registrasi pasien, tidak bisa dihapus.';
			die(json_encode($dtJSON));
		}

		$base->dbQuery("DELETE FROM perujuk_luar_nama_perujuk_ref WHERE plnprid = {$plnprid}");

		$dtJSON['ok'] = true;
		die(json_encode($dtJSON));
	}/*}}}*/
	// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END

}
?>