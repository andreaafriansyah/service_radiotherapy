<?php
/**
	* @author nur.ihsan@teramedik.com
**/
loadClass('dateparse');
class suku_bangsa extends masterdata
{
	var $tpl 				= "";
	var $modname 		= "suku_bangsa";
	var $errormsg 	="";

	//parameter 'base' is a caller class that extends base class
	function suku_bangsa(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("masterdata: base class not loaded");

		//run parent's constructor
		$this->Modules();

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("masterdata suku_bangsa: no submenu '$submenu' function");
		return $this;
	}/*}}}*/  
	  
	function sub_controller(&$base,$submenu="")/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		$func = "sub_$submenu";
		$this->$func($base);
		}
		else return $this->sub_list_suku_bangsa($base);
	}/*}}}*/

	function sub_list_suku_bangsa($base)
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$nama_suku = $this->get_var('nama_suku');
		$prov_id = $this->get_var('prov_id');

		$tpl = $base->_get_tpl('list_suku_bangsa.html');

		$rs_prov = $base->dbQuery("SELECT provinsi, prov_id FROM provinsi ORDER BY provinsi");
		$cb_prov = $rs_prov->getMenu2('prov_id', $prov_id, true, false, 0, 'id="prov_id"');

		$tpl->assign(array(
			'mod' => $this->get_var('mod'),
			'nama_suku' => $nama_suku,
			'CB_PROV' => $cb_prov,
		));

		if (!empty($nama_suku)) $addSQL .= " AND a.nama_suku ~* '{$nama_suku}'";
		if (!empty($prov_id)) $addSQL .= " AND a.prov_id = {$prov_id}";

		$sql = "SELECT a.sbid, a.nama_suku, a.prov_id, b.provinsi 
			FROM suku_bangsa a, provinsi b 
			WHERE a.prov_id=b.prov_id $addSQL
			ORDER BY a.nama_suku";
		$p = new TeraNavbar($base,'row');   
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
			$l .= $links[$y] . "&nbsp;&nbsp;";
		$tpl->assign('PREVNEXT',$l);

		$row = $this->get_var('row',0);
		$no = ($row*$base->kcfg['maxnum']) + 1;
		$tpl->defineDynamicBlock('row');
		if ($rs->EOF) {
			$tpl->assign('row', '<td align="center" colspan="4">'.$base->getLang('Tidak ada data ditemukan...').'</td>');
		}

		while (!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'no' => $no++,
				'sbid' => $rs->fields['sbid'],
				'provinsi' => $rs->fields['provinsi'],
				'nama_suku' => $rs->fields['nama_suku'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$this->tpl = $tpl;
	}

	function sub_add_suku_bangsa($base)
	{
		$sbid = @intval($this->get_var('sbid', -1));
		$tpl = $base->_get_tpl('add_suku_bangsa.html');

		$rs = $base->dbQuery("SELECT * FROM suku_bangsa WHERE sbid = $sbid");

		$rs_prov = $base->dbQuery("SELECT provinsi, prov_id FROM provinsi ORDER BY provinsi");
		$cb_prov = $rs_prov->getMenu2('prov_id', $rs->fields['prov_id'], true, false, 0, 'id="prov_id" required');

		$tpl->assign(array(
			'AKSI' => $base->getLang(($sbid == -1 ? 'Tambah' : 'Edit')),
			'sbid' => $rs->fields['sbid'],
			'provinsi' => $rs->fields['provinsi'],
			'nama_suku' => trim($rs->fields['nama_suku']),
			'CB_PROV' => $cb_prov,
		));

		$this->tpl = $tpl;
	}

	function sub_act_suku_bangsa($base)
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$sbid = @intval($this->get_var('sbid', -1));
		$act = $this->get_var('act');
		$base->db->BeginTrans();

		if ($act === 'delete') {
			$label = 'dihapus';
			$sql = "DELETE FROM suku_bangsa WHERE sbid = $sbid";
		} else {
			$rs = $base->dbQuery("SELECT * FROM suku_bangsa WHERE sbid = $sbid");

			$record = $this->P;
			$record['provinsi'] = $base->dbGetOne("SELECT provinsi FROM provinsi WHERE prov_id = {$this->P['prov_id']}");

			if ($sbid === -1) {
				$label = 'disimpan';
				$record['create_id'] = $this->S['userdata']->pid;
				$record['create_time'] = 'now()';
				$sql = $base->db->getInsertSQL($rs, $record);
			} else {
				$label = 'diperbarui';
				$record['modify_id'] = $this->S['userdata']->pid;
				$record['modify_time'] = 'now()';
				$sql = $base->db->getUpdateSQL($rs, $record);
			}
		}

		$ok = $base->dbQuery($sql);

		if ($base->db->debug) {
			$base->db->RollbackTrans();
			myprint_r($record);
			die('D.E.B.U.G');
		}

		if (!$ok) {
			$base->db->RollbackTrans();
			$alert = 'alert("Data gagal disimpan!")';
		} else {
			$base->db->CommitTrans();
			$alert = 'alert("Data berhasil disimpan!")';
		}

		die('<script>
			'.$alert.'
			window.opener.location.reload();
			window.close();
		</script>');
	}
}