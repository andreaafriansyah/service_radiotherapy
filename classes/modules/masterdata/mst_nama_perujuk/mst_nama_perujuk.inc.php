<?php
// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
loadClass('navbar.teranavbar');

class mst_nama_perujuk extends masterdata
{
	var $tpl     = "";
	var $modname = "mst_nama_perujuk";
	var $errmsg  = "";

	function mst_nama_perujuk(&$base, $submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("mst_nama_perujuk : base class not loaded");

		$this->Modules();

		if (method_exists($this, "sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("mst_nama_perujuk: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd', '', 'string');
		if (method_exists($this, "sub_$submenu") && (!eregi('controller', $submenu)))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else return $this->sub_list_nama_perujuk($base);
	}/*}}}*/

	function sub_list_nama_perujuk($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('mst_nama_perujuk_list.html');
		$tpl->defineDynamicBlock('row');
		$nama_perujuk = $this->get_var('nama_perujuk', '', 'string');

		$add = "";
		if ($nama_perujuk != '')
			$add = " AND LOWER(nama_perujuk) LIKE LOWER('%".strtolower($nama_perujuk)."%')";

		$sql = "SELECT mnpid, nama_perujuk FROM mst_nama_perujuk WHERE 1=1 {$add} ORDER BY LOWER(nama_perujuk)";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="3" align="center"><em>Data tidak ada</em></td></tr>');

		$no = 1;
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VNO'           => $no,
				'VNAMA_PERUJUK' => $rs->fields['nama_perujuk'],
				'vmnpid'        => $rs->fields['mnpid'],
				'SID'           => MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}

		$tpl->assign(array(
			'LIST'          => $base->getLang('Masterdata PIC Komunitas'),
			'CARI'          => $base->getLang('Cari'),
			'VNAMA_PERUJUK_KEY' => $nama_perujuk,
			'Nama_Perujuk'  => $base->getLang('Nama Perujuk'),
			'Fungsi'        => $base->getLang('Fungsi'),
			'Add'           => $base->getLang('Tambah'),
			'Edit'          => $base->getLang('Edit'),
			'Hapus'         => $base->getLang('Hapus'),
			'SID'           => MYSID,
		));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_nama_perujuk_add($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('mst_nama_perujuk_add.html');
		$mnpid = $this->get_var('mnpid', '', 'int');
		$Submit = $this->get_var('Submit', '', 'string');
		$act = $this->get_var('act', '', 'string');

		// delete - hanya boleh jika belum dimapping ke perujuk manapun
		if ($act == 'del')
		{
			$used = $base->dbGetOne("SELECT COUNT(plnprid) FROM perujuk_luar_nama_perujuk_ref WHERE mnpid = ".intval($mnpid));
			if ($used > 0)
			{
				die('<script language="javascript">
						alert(\'Nama Perujuk ini sudah digunakan, tidak bisa dihapus.\');
						window.location.replace(\'?mod=mst_nama_perujuk&cmd=list_nama_perujuk&'.MYSID.'\');
					</script>');
			}

			$base->dbQuery("DELETE FROM mst_nama_perujuk WHERE mnpid = ".intval($mnpid));

			die('<script language="javascript">
					window.location.replace(\'?mod=mst_nama_perujuk&cmd=list_nama_perujuk&'.MYSID.'\');
				</script>');
		}

		// save
		if ($Submit)
		{
			$nama_perujuk = $this->get_var('nama_perujuk', '', 'string');

			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();

			$record = array();
			$record['nama_perujuk'] = $nama_perujuk;
			$record['modify_id']    = $_SESSION['userdata']->pid;
			$record['modify_time']  = date('Y-m-d H:i:s');

			if ($mnpid)
			{
				$rs = $base->dbQuery("SELECT * FROM mst_nama_perujuk WHERE mnpid = ".intval($mnpid));
				$sqli = $base->db->getUpdateSQL($rs, $record);
			}
			else
			{
				$record['create_id']   = $_SESSION['userdata']->pid;
				$record['create_time'] = date('Y-m-d H:i:s');
				$rs = $base->dbQuery("SELECT * FROM mst_nama_perujuk WHERE 1=2");
				$sqli = $base->db->getInsertSQL($rs, $record);
			}

			$ok = $base->dbQuery($sqli);

			if (!$ok) $base->db->rollBackTrans();
			else $base->db->commitTrans();
			$base->kcfg['soft_error'] = false;

			die('<script language="javascript">
					window.opener.location.reload();
					window.close();
				</script>');
		}

		if ($mnpid)
		{
			$rs = $base->dbQuery("SELECT * FROM mst_nama_perujuk WHERE mnpid = ".intval($mnpid));
		}

		$tpl->assign(array(
			'LIST'          => $mnpid ? $base->getLang('Edit') . ' ' . $base->getLang('Nama Perujuk') : $base->getLang('Tambah') . ' ' . $base->getLang('Nama Perujuk'),
			'vmnpid'        => $mnpid,
			'vnama_perujuk' => $rs->fields['nama_perujuk'],
			'Nama_Perujuk'  => $base->getLang('Nama Perujuk'),
			'Tutup'         => $base->getLang('Tutup'),
			'ADD'           => $mnpid ? $base->getLang('Rubah') : $base->getLang('Tambah'),
			'SID'           => MYSID,
		));

		$this->tpl = $tpl;
	}/*}}}*/
}
// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
?>
