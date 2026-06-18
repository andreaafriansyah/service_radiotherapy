<?php
/**
 * @author  Megaloman <rahasia@terakorp.com>
*/
loadClass('dateparse');
class region extends masterdata
{
	var $tpl = "";
	var $modname = "region";
	var $errormsg="";
	//parameter 'base' is a caller class that extends base class
	//parameter 'base' is a caller class that extends base class
	//parameter 'base' is a caller class that extends base class
	function region(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("masterdata.region: base class not loaded");
		
		//run parent's constructor
		$this->Modules();
		
		if (method_exists($this,"sub_$submenu"))
		{
		$func = "sub_$submenu";
		$this->$func($base);
		}
		else htmldie("masterdata region: no submenu '$submenu' function");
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
		else return;
	}/*}}}*/


	function sub_daftar_kelurahan($base)/*{{{*/
	{		
		$exc = $this->get_var('exc');
		$prov_id = $this->get_var('prov_id');
		$kab_id = $this->get_var('kab_id');
		$kec_id = $this->get_var('kec_id');
		$kelurahan = $this->get_var('kelurahan');
		$is_del = $this->get_var('is_del');

		if($exc) 
		{			
			$tpl = $base->_get_tpl("daftar_kelurahan_excel.html");
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=daftar_kelurahan.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else 
			$tpl = $base->_get_tpl("daftar_kelurahan.html");
		$tpl->defineDynamicBlock('row');

		//fungsi pencarian
		$add_sql = "";
		if($prov_id) $add_sql .= " AND kelurahan.prov_id = " . $prov_id;
		if($kab_id) $add_sql .= " AND kelurahan.kab_id = " . $kab_id;
		if($kec_id) $add_sql .= " AND kelurahan.kec_id = " . $kec_id;
		if($kelurahan) $add_sql .= " AND (UPPER(kelurahan.kelurahan) LIKE UPPER('%".$kelurahan."%') OR UPPER(kelurahan.kode_pos) LIKE UPPER('%".$kelurahan."%'))";
		if($is_del) $add_sql .= " AND COALESCE(kelurahan.is_del,'f') = '{$is_del}'";
		
		$sql = "select kelurahan.kel_id, kelurahan.kode_pos, provinsi.provinsi, kabupaten.kabupaten,
						kecamatan.kecamatan, kelurahan.kelurahan, coalesce(kelurahan.is_del, 'f') as is_del,
						kelurahan.kode_wil
				from kelurahan
					left join kecamatan on kecamatan.kec_id=kelurahan.kec_id and kelurahan.kab_id=kecamatan.kab_id and kelurahan.prov_id=kecamatan.prov_id
					left join kabupaten on kabupaten.kab_id=kelurahan.kab_id and kelurahan.prov_id=kabupaten.prov_id
					left join provinsi on provinsi.prov_id=kelurahan.prov_id
				where 1=1 $add_sql
				order by provinsi.prov_id, kabupaten.kab_id, kecamatan.kec_id, kelurahan.kel_id";
		$rss= $base->db->Execute($sql);
		if ($rss) $count_row= $rss->RecordCount();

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

		if($rs->EOF)
		{	
			$tpl->assign('row','');
		}

		$no = 1;
		if($rs->EOF) $tpl->assign('row', $base->getLang('Tidak ada data'));
		else while(!$rs->EOF) {
			
			$tpl->assignDynamic('row', array(
				'vno' 				=> $no++,
				'id'					=> $rs->fields['kel_id'],
				'provinsi'		=> $rs->fields['provinsi'],
				'kabupaten'		=> $rs->fields['kabupaten'],
				'kecamatan'		=> $rs->fields['kecamatan'],
				'kelurahan'		=> $rs->fields['kelurahan'] . ' (Kode Pos: ' . $rs->fields['kode_pos'] . ')',
				'kode_wil'		=> $rs->fields['kode_wil'],
				'title_del'		=> $rs->fields['is_del']=='t' ? $base->getLang('AKTIFKAN') : $base->getLang('NON-AKTIFKAN'),
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}		

		$sql_combo = "SELECT provinsi, prov_id FROM provinsi WHERE COALESCE(is_del, 'f') <> 't' ORDER BY UPPER(provinsi)";
		$rs_propinsi = $base->dbQuery($sql_combo);

		$add_sql_kabupaten = " AND 1=2";
		if($prov_id) $add_sql_kabupaten = " AND kabupaten.prov_id = " . $prov_id;
		$sql_combo = "SELECT kabupaten, kab_id FROM kabupaten WHERE COALESCE(is_del, 'f') <> 't' {$add_sql_kabupaten} ORDER BY UPPER(kabupaten)";
		$rs_kabupaten = $base->dbQuery($sql_combo);

		$add_sql_kecamatan = " WHERE 1=2";
		if($prov_id && $kab_id) {
			$add_sql_kecamatan = " WHERE COALESCE(is_del, 'f') <> 't'";
			if($prov_id) $add_sql_kecamatan .= " AND kecamatan.prov_id = " . $prov_id;
			if($kab_id) $add_sql_kecamatan .= " AND kecamatan.kab_id = " . $kab_id;
		}
		$sql_combo = "SELECT kecamatan, kec_id FROM kecamatan {$add_sql_kecamatan} ORDER BY UPPER(kecamatan)";
		$rs_kecamatan = $base->dbQuery($sql_combo);

		$sql_status = "SELECT 'Semua', '' UNION ALL SELECT 'Aktif', 'f' UNION ALL SELECT 'Non Aktif', 't'";
		$rs_status = $base->dbQuery($sql_status);
		
		// static
		$tpl->assign(array(
			'SID'							=> MYSID,
			'combo_propinsi' => $rs_propinsi->getMenu2('prov_id', $prov_id, true, false, 0, 'id="prov_id" onchange="window.location.replace(\'?mod=region&cmd=daftar_kelurahan&prov_id=\'+this.value+\'&'.MYSID.'\');"'),
			'combo_kabupaten' => $rs_kabupaten->getMenu2('kab_id', $kab_id, true, false, 0, 'id="kab_id" onchange="window.location.replace(\'?mod=region&cmd=daftar_kelurahan&prov_id=\'+document.getElementById(\'prov_id\').value+\'&kab_id=\'+this.value+\'&'.MYSID.'\');"'),
			'combo_kecamatan' => $rs_kecamatan->getMenu2('kec_id', $kec_id, true, false, 0, 'id="kec_id"'),
			'txt_kelurahan'		=> $kelurahan,
			'combo_status'		=> $rs_status->getMenu2('is_del', $is_del, false, false, 0, 'id="is_del"'),
		));
		
		$this->tpl = $tpl;		
	}/*}}}*/
	
	function sub_form_kelurahan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("form_kelurahan.html");
		$id = $this->get_var('id',-1);

    	$sql = "SELECT * from kelurahan where kel_id = $id";
		$rs = $base->dbquery($sql);

		$prov_id = $this->get_var('prov_id', $rs->fields['prov_id']);
		$kab_id = $this->get_var('kab_id', $rs->fields['kab_id']);
		$kec_id = $this->get_var('kec_id', $rs->fields['kec_id']);
		$kelurahan = $this->get_var('kelurahan', $rs->fields['kelurahan']);
		$kode_pos = $this->get_var('kode_pos', $rs->fields['kode_pos']);
		$kode_wil = $this->get_var('kode_wil', $rs->fields['kode_wil']);
		
		// mulai di insert
		if($this->get_var('Submit'))
		{
			//if($_SESSION['userdata']->pid == 1) $base->db->debug = 1;
			//transaction
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();

			$rec = array();
			$rec['prov_id'] = $prov_id;
			$rec['kab_id'] = $kab_id;
			$rec['kec_id'] = $kec_id;
			$rec['kelurahan'] = $kelurahan;
			$rec['kode_pos'] = $kode_pos;
			$rec['kode_wil'] = $kode_wil;

			if($rs->EOF) $sqlu = $base->db->getInsertSQL($rs, $rec);
			else $sqlu = $base->db->GetUpdateSQL($rs, $rec);
     	 	$ok = $base->dbquery($sqlu); 

      		if($base->db->debug)
			{
				$base->db->RollbackTrans();
				$base->kcfg['soft_error'] = false;
				die('DEBUG');
			}

			if($rs->EOF)
				$msg = "Tambah";
			else
				$msg = "Update";
        
      if ($ok)
      {
        $base->db->commitTrans();
        $base->kcfg['soft_error'] = false;

        echo "<script language='javascript'>
                  window.alert('$msg Kelurahan Berhasil');
                  window.opener.location.replace('?mod=region&cmd=daftar_kelurahan&".MYSID."');
                  window.close();
             </script>";
      }
      else
      {
        $base->db->rollbackTrans();
        $base->kcfg['soft_error'] = false;

        echo "<script language='javascript'>
                  window.alert('Gagal $msg Kelurahan !');
                  window.opener.location.replace('?mod=region&cmd=daftar_kelurahan&".MYSID."');
                  window.close();      
              </script>";
      }
		}

		$sql_combo = "SELECT provinsi, prov_id FROM provinsi WHERE COALESCE(is_del, 'f') <> 't' ORDER BY UPPER(provinsi)";
		$rs_propinsi = $base->dbQuery($sql_combo);

		$add_sql_kabupaten = " AND 1=2";
		if($prov_id) $add_sql_kabupaten = " AND kabupaten.prov_id = " . $prov_id;
		$sql_combo = "SELECT kabupaten, kab_id FROM kabupaten WHERE COALESCE(is_del, 'f') <> 't' {$add_sql_kabupaten} ORDER BY UPPER(kabupaten)";
		$rs_kabupaten = $base->dbQuery($sql_combo);

		$add_sql_kecamatan = " WHERE 1=2";
		if($prov_id && $kab_id) {
			$add_sql_kecamatan = "  WHERE COALESCE(is_del, 'f') <> 't'";
			if($prov_id) $add_sql_kecamatan .= " AND kecamatan.prov_id = " . $prov_id;
			if($kab_id) $add_sql_kecamatan .= " AND kecamatan.kab_id = " . $kab_id;
		}
		$sql_combo = "SELECT kecamatan, kec_id FROM kecamatan {$add_sql_kecamatan} ORDER BY UPPER(kecamatan)";
		$rs_kecamatan = $base->dbQuery($sql_combo);

		// static
		$tpl->assign(array(
			'SID'							=> MYSID,
			'id'							=> $this->get_var('id'),
			'combo_propinsi' => $rs_propinsi->getMenu2('prov_id', $prov_id, true, false, 0, 'id="prov_id" onchange="window.location.replace(\'?mod=region_nh&cmd=form_kelurahan&prov_id=\'+this.value+\'&'.MYSID.'\');"' . ($id>0?'disabled=""':'')),
			'combo_kabupaten' => $rs_kabupaten->getMenu2('kab_id', $kab_id, true, false, 0, 'id="kab_id" onchange="window.location.replace(\'?mod=region_nh&cmd=form_kelurahan&prov_id=\'+document.getElementById(\'prov_id\').value+\'&kab_id=\'+this.value+\'&'.MYSID.'\');"' . ($id>0?'disabled=""':'')),
			'combo_kecamatan' => $rs_kecamatan->getMenu2('kec_id', $rs->fields['kec_id'], true, false, 0, 'id="kec_id"' . ($id>0?'disabled=""':'')),
			'kelurahan'		=> $rs->fields['kelurahan'],
			'kode_pos'		=> $rs->fields['kode_pos'],
			'kode_wil'		=> $rs->fields['kode_wil'],
		));
		
		$this->tpl = $tpl;		
			
	}/*}}}*/

	function sub_daftar_kecamatan($base)/*{{{*/
	{		
		$exc = $this->get_var('exc');
		$prov_id = $this->get_var('prov_id');
		$kab_id = $this->get_var('kab_id');
		$kecamatan = $this->get_var('kecamatan');
		$is_del = $this->get_var('is_del');

		if($exc) 
		{			
			$tpl = $base->_get_tpl("daftar_kecamatan_excel.html");
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=daftar_kecamatan.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else 
			$tpl = $base->_get_tpl("daftar_kecamatan.html");
		$tpl->defineDynamicBlock('row');

		//fungsi pencarian
		$add_sql = "";
		if($prov_id) $add_sql .= " AND kecamatan.prov_id = " . $prov_id;
		if($kab_id) $add_sql .= " AND kecamatan.kab_id = " . $kab_id;		
		if($kecamatan) $add_sql .= " AND UPPER(kecamatan.kecamatan) LIKE UPPER('%".$kecamatan."%')";
		if($is_del) $add_sql .= " AND COALESCE(kecamatan.is_del,'f') = '{$is_del}'";
		
		$sql = "select kecamatan.kec_id, kecamatan.kecamatan, kabupaten.kabupaten, provinsi.provinsi, coalesce(kecamatan.is_del, 'f') as is_del,
				kecamatan.kode_wil
				from kecamatan					
					left join kabupaten on kabupaten.kab_id=kecamatan.kab_id and kabupaten.prov_id=kecamatan.prov_id
					left join provinsi on provinsi.prov_id=kecamatan.prov_id
				where 1=1 $add_sql
				order by provinsi.prov_id, kabupaten.kab_id, kecamatan.kec_id";
		$rss= $base->db->Execute($sql);
		if ($rss) $count_row= $rss->RecordCount();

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

		if($rs->EOF)
		{	
			$tpl->assign('row','');
		}

		$no = 1;
		if($rs->EOF) $tpl->assign('row', $base->getLang('Tidak ada data'));
		else while(!$rs->EOF) {
			
			$tpl->assignDynamic('row', array(
				'vno' 				=> $no++,
				'id'					=> $rs->fields['kec_id'],
				'provinsi'		=> $rs->fields['provinsi'],
				'kabupaten'		=> $rs->fields['kabupaten'],
				'kecamatan'		=> $rs->fields['kecamatan'],
				'kode_wil'		=> $rs->fields['kode_wil'],
				'title_del'		=> $rs->fields['is_del']=='t' ? $base->getLang('AKTIFKAN') : $base->getLang('NON-AKTIFKAN'),
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}		

		$sql_combo = "SELECT provinsi, prov_id FROM provinsi WHERE COALESCE(is_del, 'f') <> 't' ORDER BY UPPER(provinsi)";
		$rs_propinsi = $base->dbQuery($sql_combo);

		$add_sql_kabupaten = "";
		if($prov_id) $add_sql_kabupaten .= " AND kabupaten.prov_id = " . $prov_id;
		$sql_combo = "SELECT kabupaten, kab_id FROM kabupaten WHERE COALESCE(is_del, 'f') <> 't' {$add_sql_kabupaten} ORDER BY UPPER(kabupaten)";
		$rs_kabupaten = $base->dbQuery($sql_combo);

		$sql_status = "SELECT 'Semua', '' UNION ALL SELECT 'Aktif', 'f' UNION ALL SELECT 'Non Aktif', 't'";
		$rs_status = $base->dbQuery($sql_status);
		
		// static
		$tpl->assign(array(
			'SID'							=> MYSID,
			'combo_propinsi' => $rs_propinsi->getMenu2('prov_id', $prov_id, true, false, 0, 'id="prov_id" onchange="window.location.replace(\'?mod=region&cmd=daftar_kecamatan&prov_id=\'+this.value+\'&'.MYSID.'\');"'),
			'combo_kabupaten' => $rs_kabupaten->getMenu2('kab_id', $kab_id, true, false, 0, 'id="kab_id"'),
			'txt_kecamatan'		=> $kecamatan,
			'combo_status'		=> $rs_status->getMenu2('is_del', $is_del, false, false, 0, 'id="is_del"'),
		));
		
		$this->tpl = $tpl;		
	}/*}}}*/
	
	function sub_form_kecamatan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("form_kecamatan.html");
		$id = $this->get_var('id',-1);

    	$sql = "SELECT * from kecamatan where kec_id = $id";
		$rs = $base->dbquery($sql);

		$prov_id = $this->get_var('prov_id', $rs->fields['prov_id']);
		$kab_id = $this->get_var('kab_id', $rs->fields['kab_id']);
		$kecamatan = $this->get_var('kecamatan', $rs->fields['kecamatan']);
		$kode_wil = $this->get_var('kode_wil', $rs->fields['kode_wil']);
		
		// mulai di insert
		if($this->get_var('Submit'))
		{
			//if($_SESSION['userdata']->pid == 1) $base->db->debug = 1;
			//transaction
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();

			$rec = array();
			$rec['prov_id'] = $prov_id;
			$rec['kab_id'] = $kab_id;
			$rec['kecamatan'] = $kecamatan;
			$rec['kode_wil'] = $kode_wil;

			if($rs->EOF) $sqlu = $base->db->getInsertSQL($rs, $rec);
			else $sqlu = $base->db->GetUpdateSQL($rs, $rec);
      		$ok = $base->dbquery($sqlu); 

      		if($base->db->debug)
			{
				$base->db->RollbackTrans();
				$base->kcfg['soft_error'] = false;
				die('DEBUG');
			}

			if($rs->EOF)
				$msg = "Tambah";
			else
				$msg = "Update";
        
      if ($ok)
      {
        $base->db->commitTrans();
        $base->kcfg['soft_error'] = false;

        echo "<script language='javascript'>
                  window.alert('$msg Kecamatan Berhasil');
                  window.opener.location.replace('?mod=region&cmd=daftar_kecamatan&".MYSID."');
                  window.close();
             </script>";
      }
      else
      {
        $base->db->rollbackTrans();
        $base->kcfg['soft_error'] = false;

        echo "<script language='javascript'>
                  window.alert('Gagal $msg Kecamatan !');
                  window.opener.location.replace('?mod=region&cmd=daftar_kecamatan&".MYSID."');
                  window.close();      
              </script>";
      }
		}

		$sql_combo = "SELECT provinsi, prov_id FROM provinsi WHERE COALESCE(is_del, 'f') <> 't' ORDER BY UPPER(provinsi)";
		$rs_propinsi = $base->dbQuery($sql_combo);

		$add_sql_kabupaten = " AND 1=2";
		if($prov_id) $add_sql_kabupaten = " AND kabupaten.prov_id = " . $prov_id;
		$sql_combo = "SELECT kabupaten, kab_id FROM kabupaten WHERE COALESCE(is_del, 'f') <> 't' {$add_sql_kabupaten} ORDER BY UPPER(kabupaten)";
		$rs_kabupaten = $base->dbQuery($sql_combo);

		// static
		$tpl->assign(array(
			'SID'							=> MYSID,
			'id'							=> $this->get_var('id'),
			'combo_propinsi' => $rs_propinsi->getMenu2('prov_id', $prov_id, true, false, 0, 'id="prov_id" onchange="window.location.replace(\'?mod=region_nh&cmd=form_kecamatan&prov_id=\'+this.value+\'&'.MYSID.'\');"' . ($id>0?'disabled=""':'')),
			'combo_kabupaten' => $rs_kabupaten->getMenu2('kab_id', $kab_id, true, false, 0, 'id="kab_id" onchange="window.location.replace(\'?mod=region_nh&cmd=form_kecamatan&prov_id=\'+document.getElementById(\'prov_id\').value+\'&kab_id=\'+this.value+\'&'.MYSID.'\');"' . ($id>0?'disabled=""':'')),
			'kecamatan'		=> $rs->fields['kecamatan'],
			'kode_wil'		=> $rs->fields['kode_wil']
		));
		
		$this->tpl = $tpl;		
			
	}/*}}}*/

	function sub_daftar_kabupaten($base)/*{{{*/
	{		
		$exc = $this->get_var('exc');
		$prov_id = $this->get_var('prov_id');
		$kabupaten = $this->get_var('kabupaten');
		$is_del = $this->get_var('is_del');

		if($exc) 
		{			
			$tpl = $base->_get_tpl("daftar_kabupaten_excel.html");
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=daftar_kabupaten.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else 
			$tpl = $base->_get_tpl("daftar_kabupaten.html");
		$tpl->defineDynamicBlock('row');

		//fungsi pencarian
		$add_sql = "";
		if($prov_id) $add_sql .= " AND kabupaten.prov_id = " . $prov_id;
		if($kabupaten) $add_sql .= " AND UPPER(kabupaten.kabupaten) LIKE UPPER('%".$kabupaten."%')";
		if($is_del) $add_sql .= " AND COALESCE(kabupaten.is_del,'f') = '{$is_del}'";
		
		$sql = "select kabupaten.kab_id, kabupaten.kabupaten, 
					provinsi.provinsi, coalesce(kabupaten.is_del, 'f') as is_del,
					kabupaten.kode_wil
				from kabupaten
					left join provinsi on provinsi.prov_id=kabupaten.prov_id
				where 1=1 $add_sql
				order by provinsi.prov_id, kabupaten.kab_id";
		$rss= $base->db->Execute($sql);
		if ($rss) $count_row= $rss->RecordCount();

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

		if($rs->EOF)
		{	
			$tpl->assign('row','');
		}

		$no = 1;
		if($rs->EOF) $tpl->assign('row', $base->getLang('Tidak ada data'));
		else while(!$rs->EOF) {
			
			$tpl->assignDynamic('row', array(
				'vno' 				=> $no++,
				'id'					=> $rs->fields['kab_id'],
				'provinsi'		=> $rs->fields['provinsi'],
				'kabupaten'		=> $rs->fields['kabupaten'],
				'kode_wil'		=> $rs->fields['kode_wil'],
				'title_del'		=> $rs->fields['is_del']=='t' ? $base->getLang('AKTIFKAN') : $base->getLang('NON-AKTIFKAN'),
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}		

		$sql_combo = "SELECT provinsi, prov_id FROM provinsi WHERE COALESCE(is_del, 'f') <> 't' ORDER BY UPPER(provinsi)";
		$rs_propinsi = $base->dbQuery($sql_combo);

		$sql_status = "SELECT 'Semua', '' UNION ALL SELECT 'Aktif', 'f' UNION ALL SELECT 'Non Aktif', 't'";
		$rs_status = $base->dbQuery($sql_status);
		
		// static
		$tpl->assign(array(
			'SID'							=> MYSID,
			'combo_propinsi' => $rs_propinsi->getMenu2('prov_id', $prov_id, true, false, 0, 'id="prov_id"'),
			'txt_kabupaten'		=> $kabupaten,
			'combo_status'		=> $rs_status->getMenu2('is_del', $is_del, false, false, 0, 'id="is_del"'),
		));
		
		$this->tpl = $tpl;		
	}/*}}}*/
	
	function sub_form_kabupaten($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("form_kabupaten.html");
		$id = $this->get_var('id',-1);

    $sql = "SELECT * from kabupaten where kab_id = $id";
		$rs = $base->dbquery($sql);

		$prov_id = $this->get_var('prov_id', $rs->fields['prov_id']);
		$kabupaten = $this->get_var('kabupaten', $rs->fields['kabupaten']);
		$kode_wil = $this->get_var('kode_wil', $rs->fields['kode_wil']);
		
		// mulai di insert
		if($this->get_var('Submit'))
		{
			//if($_SESSION['userdata']->pid == 1) $base->db->debug = 1;
			//transaction
	    $base->kcfg['soft_error'] = true;
	    $base->db->beginTrans();

			$rec = array();
			$rec['prov_id'] = $prov_id;
			$rec['kabupaten'] = $kabupaten;
			$rec['kode_wil'] = $kode_wil;

			if($rs->EOF) $sqlu = $base->db->getInsertSQL($rs, $rec);
			else $sqlu = $base->db->GetUpdateSQL($rs, $rec);
      		$ok = $base->dbquery($sqlu); 

      	if($base->db->debug)
		{
	      	$base->db->RollbackTrans();
	      	$base->kcfg['soft_error'] = false;
			die('DEBUG');
		}

		if($rs->EOF)
			$msg = " Tambah";
		else
			$msg = " Update";
        
      if ($ok)
      {
        $base->db->commitTrans();
        $base->kcfg['soft_error'] = false;

        echo "<script language='javascript'>
                  window.alert('$msg Kabupaten Berhasil');
                  window.opener.location.replace('?mod=region&cmd=daftar_kabupaten&".MYSID."');
                  window.close();
             </script>";
      }
      else
      {
        $base->db->rollbackTrans();
        $base->kcfg['soft_error'] = false;

        echo "<script language='javascript'>
                  window.alert('Gagal $msg Kabupaten !');
                  window.opener.location.replace('?mod=region&cmd=daftar_kabupaten&".MYSID."');
                  window.close();      
              </script>";
      }
		}

		$sql_combo = "SELECT provinsi, prov_id FROM provinsi WHERE COALESCE(is_del, 'f') <> 't' ORDER BY UPPER(provinsi)";
		$rs_propinsi = $base->dbQuery($sql_combo);

		// static
		$tpl->assign(array(
			'SID'							=> MYSID,
			'id'							=> $this->get_var('id'),
			'combo_propinsi' => $rs_propinsi->getMenu2('prov_id', $prov_id, true, false, 0, 'id="prov_id"' . ($id>0?'disabled=""':'')),
			'kabupaten'		=> $rs->fields['kabupaten'],
			'kode_wil'		=> $rs->fields['kode_wil'],
		));
		
		$this->tpl = $tpl;		
			
	}/*}}}*/

	function sub_daftar_propinsi($base)/*{{{*/
	{		
		$exc = $this->get_var('exc');
		$propinsi = $this->get_var('propinsi');
		$is_del = $this->get_var('is_del');

		if($exc) 
		{			
			$tpl = $base->_get_tpl("daftar_propinsi_excel.html");
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=daftar_propinsi.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else 
			$tpl = $base->_get_tpl("daftar_propinsi.html");
		$tpl->defineDynamicBlock('row');

		//fungsi pencarian
		$add_sql = "";
		if($propinsi) $add_sql .= " AND UPPER(provinsi.provinsi) LIKE UPPER('%".$propinsi."%')";
		if($is_del) $add_sql .= " AND COALESCE(provinsi.is_del,'f') = '{$is_del}'";
		
		$sql = "select provinsi.prov_id, provinsi.provinsi, coalesce(provinsi.is_del, 'f') as is_del, kode_wil
				from provinsi
				where 1=1 $add_sql
				order by provinsi.prov_id";
		$rss= $base->db->Execute($sql);
		if ($rss) $count_row= $rss->RecordCount();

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

		if($rs->EOF)
		{	
			$tpl->assign('row','');
		}

		$no = 1;
		if($rs->EOF) $tpl->assign('row', $base->getLang('Tidak ada data'));
		else while(!$rs->EOF) {
			
			$tpl->assignDynamic('row', array(
				'vno' 				=> $no++,
				'id'					=> $rs->fields['prov_id'],
				'provinsi'		=> $rs->fields['provinsi'],
				'kode_wil'		=> $rs->fields['kode_wil'],
				'title_del'		=> $rs->fields['is_del']=='t' ? $base->getLang('AKTIFKAN') : $base->getLang('NON-AKTIFKAN'),
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$sql_status = "SELECT 'Semua', '' UNION ALL SELECT 'Aktif', 'f' UNION ALL SELECT 'Non Aktif', 't'";
		$rs_status = $base->dbQuery($sql_status);
		
		// static
		$tpl->assign(array(
			'SID'							=> MYSID,
			'txt_propinsi'		=> $propinsi,
			'combo_status'		=> $rs_status->getMenu2('is_del', $is_del, false, false, 0, 'id="is_del"'),
		));
		
		$this->tpl = $tpl;		
	}/*}}}*/
	
	function sub_form_propinsi($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("form_propinsi.html");
		$id = $this->get_var('id',-1);

    	$sql = "SELECT * from provinsi where prov_id = $id";
		$rs = $base->dbquery($sql);

		$propinsi = $this->get_var('propinsi', $rs->fields['provinsi']);
		$kode_wil = $this->get_var('kode_wil', $rs->fields['kode_wil']);
		
		// mulai di insert
		if($this->get_var('Submit'))
		{
			//if($_SESSION['userdata']->pid == 1) $base->db->debug = 1;
			//transaction
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();

			$rec = array();
			$rec['provinsi'] = $propinsi;
			$rec['kode_wil'] = $kode_wil;

			if($rs->EOF) $sqlu = $base->db->getInsertSQL($rs, $rec);
			else $sqlu = $base->db->GetUpdateSQL($rs, $rec);
      		$ok = $base->dbquery($sqlu); 

      if($base->db->debug)
			{
	      $base->db->RollbackTrans();
	      $base->kcfg['soft_error'] = false;
				die('DEBUG');
			}
        
		if($rs->EOF)
			$msg = "Tambah";
		else
			$msg = "Update";

      if ($ok)
      {
        $base->db->commitTrans();
        $base->kcfg['soft_error'] = false;

		

        echo "<script language='javascript'>
                  window.alert('$msg Provinsi berhasil!');
                  window.opener.location.replace('?mod=region&cmd=daftar_propinsi&".MYSID."');
                  window.close();
             </script>";
      }
      else
      {
        $base->db->rollbackTrans();
        $base->kcfg['soft_error'] = false;

        echo "<script language='javascript'>
                  window.alert('Gagal $msg Propinsi !');
                  window.opener.location.replace('?mod=region&cmd=daftar_propinsi&".MYSID."');
                  window.close();      
              </script>";
      }
		}

		// static
		$tpl->assign(array(
			'SID'					=> MYSID,
			'id'					=> $this->get_var('id'),
			'propinsi'				=> $rs->fields['provinsi'],
			'kode_wil'				=> $rs->fields['kode_wil'],
		));
		
		$this->tpl = $tpl;		
			
	}/*}}}*/

	// kubakat mbung riweuh jadi bikin 1 fungsi hehe
	function sub_update_status($base)/*{{{*/
	{
		//if($_SESSION['userdata']->pid == 1) $base->db->debug = 1;

		$act = $this->get_var('act');
		$actwhere = $act == 'provinsi' ? substr($this->get_var('act'), 0, 4) . '_id' : substr($this->get_var('act'), 0, 3) . '_id';
		$id = $this->get_var('id');

		$sqlu = "UPDATE {$act} SET is_del = (CASE WHEN coalesce(is_del, false) is true THEN false ELSE true END) WHERE {$actwhere} = " . $id;		
		$ok = $base->dbquery($sqlu);

		//die('DEBUG');
		if($act == 'provinsi') $act = 'propinsi';
		echo "<script language='javascript'>
              window.location.replace('?mod=region&cmd=daftar_".$act."&".MYSID."');
          </script>";
	}/*}}}*/

}
?>

