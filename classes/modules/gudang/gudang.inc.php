<?php
/**
 * Farid S <farid@terakorp.com>
 * Setup Gudang
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');
class gudang extends Modules
{
 	var $tpl = "";
 	var $modname = "Gudang";

    //parameter 'base' is a caller class that extends base class
    function gudang(&$base,$submenu="")/*{{{*/
    {
		if (!defined("BASE_LOADED")) die("gudang: base class not loaded");
		//run parent's constructor
		$this->Modules();

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("gudang: no submenu '$submenu' function");
		return $this;
    }/*}}}*/

	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG','images/gudang_flow.png');
		$this->tpl =& $tpl;

	}/*}}}*/

	function sub_controller($base)/*{{{*/
  	{
    	$submenu = $this->get_var('cmd');
    	if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    	{
      		$func = "sub_$submenu";
      		$this->$func($base);
    	}
    	else return $this->sub_view_flow($base);
  	} /*}}}*/

	function sub_gudang_menu($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu.html");
        $tpl->defineDynamicBlock('lst');
        $menus = array(
			//$base->getLang('Setup Poliklinik') => '?mod=setup_poly&'.MYSID,
			//$base->getLang('Doctor On Duty') => '?mod=poly_doctor_dutty&' . SID,
            //$base->getLang('Department List')=> '?mod=poly_list&' . SID,
            //$base->getLang('Daftar Tunggu') => '?mod=poly_wait&' . MYSID
			//$base->getLang('List Tindakan Poliklinik') => '?mod=poly_tindakan&'.SID
        );

        foreach ($menus as $k=>$v)
        {
            $tpl->assignDynamic('lst',array(
				'AHREF' => $v,
				'TITLE' => $k,
            ));
            $tpl->parseConcatDynamic('lst');
        }
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_gudang_menu_setup ($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu_sub_gudang.html");
		$tpl->defineDynamicBlock('lst');
		$tpl->Assign(array('SUBMODULENAME' => 'Setup Gudang'));
		
		$menus = array(
			$base->getLang('Data Gudang')=> '?mod=gudang_list&' . MYSID,
			//$base->getLang('Data Tindakan Gudang') => '?mod=poly_tindakan&'.MYSID,
			//$base->getLang('Data Gambar')=> '?mod=poly_image&cmd=list_image&' . MYSID,
			//$base->getLang('Setup Pembagian Dokter')=> '?mod=poly_share&cmd=pembagian_dokter&' . MYSID,
			//$base->getLang('Tariff')=> '?mod=poly_ctrl&cmd=setup_tarif&' . MYSID,
	 	);

		foreach ($menus as $k=>$v)
		{
			$tpl->assignDynamic('lst',array(
				'AHREF' => $v,
				'TITLE' => $k,
			));
			$tpl->parseConcatDynamic('lst');
		}
		//$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_gudang_list($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("gudang_list.html");
		$tpl->defineDynamicBlock('row');
		
		$this->_fill_static_gudang($base,$tpl);
		
        /*
		$csql = "SELECT otoritas,kode_otoritas FROM mst_otoritas ORDER BY otoritas";
		$res = $base->dbquery($csql);

		$tpl->assign(array(
			'CJENIS'	=>	$res->getMenu2('kode_otoritas',$this->get_var('kode_otoritas'),true,false,0, 'class="textbox"')
			));
		*/
		$otoritas_d = $this->get_var('otoritas_d');
		$kode_otoritas = $this->get_var('kode_otoritas');
		$is_inpatient = $this->get_var('is_inpatient');

		$rs_is_inp = $base->dbQuery("SELECT '[ALL]', '' UNION ALL
			SELECT 'General', 'null' UNION ALL
			SELECT 'Rawat Inap', 't' UNION ALL
			SELECT 'Rawat Jalan', 'f'");
		$cb_is_inp = $rs_is_inp->getMenu2('is_inpatient', $is_inpatient, false, false, 0, 'id="is_inpatient"');
		$tpl->assign(array( 'CB_IS_INPATIENT' => $cb_is_inp ));

		$addsql = ($otoritas_d!="")?" AND lower(otoritas_d) LIKE '%".strtolower($otoritas_d)."%'":"";
		$addsql .= ($kode_otoritas!="")?" AND kode_otoritas=$kode_otoritas":"";
		if ($is_inpatient == 'null') $addsql .= " AND is_inpatient IS NULL";
		else if ($is_inpatient != '') $addsql .= " AND is_inpatient = '{$is_inpatient}'";
                
		/*$sql = "SELECT * FROM mst_otoritas_d a
				--LEFT JOIN mst_otoritas b ON (a.kode_otoritas=b.kode_otoritas)
                                WHERE TRUE AND a.kode_otoritas=2 $addsql
				ORDER BY a.otoritas_d ";*/
        $sql = "SELECT a.*,b.dccname FROM mst_otoritas_d a
					LEFT JOIN dept_cost_center b ON (a.dccid=b.dccid)
					WHERE TRUE --AND a.kode_otoritas=2 
					$addsql
					ORDER BY a.otoritas_d";
		$rs = $base->dbquery($sql);
		
		// <<< paging
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		$base->kcfg['maxnum']=200;

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row > 15)
		{
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
					$tpl->assign('PREVNEXT',$l);
		}else{
			$tpl->assign('PREVNEXT','');
		}
		//>>>
		
                

		$i = 1;
		$dp = new dateparse;
		while(!$rs->EOF)
		{
		    $delete = '<a href="?mod=gudang_delete&{SID}&kode_otoritas_d='.$rs->fields['kode_otoritas_d'].'" onclick="return confirm(\''.$base->getLang('Yakin akan hapus').'?\')">
            <img src="images/delete.gif" style="border:none;text-align:center;" alt="{deletedata}" title="{deletedata}"></a>';
			$edit = '<a href="?mod=gudang_edit&{SID}&kode_otoritas_d='.$rs->fields['kode_otoritas_d'].'"><img src="images/icons/functions/data-edit.png" alt="{editdata}" title="{editdata}"></a>';
			$jenis_gudang = 'General';
			if ($rs->fields['is_inpatient'] != '') {
				$jenis_gudang = ($rs->fields['is_inpatient'] == 't') ? 'Rawat Inap' : 'Rawat Jalan';
			}
			$tpl->assignDynamic('row',array(
           // 'vno'  =>  $i,
            'vnama_gudang'   => $rs->fields['otoritas_d'],
            'vlokasi'        => $rs->fields['lokasi'],
            'vis_apotek'     => $rs->fields['is_apotek'],
            //'vis_req_gudang' => $rs->fields['is_req_gudang'],
            //'vis_farmasi'    => $rs->fields['is-farmasi'],
			'vcost_center'     => $rs->fields['dccname'],
            'vjenis_gudang'  => $jenis_gudang,
            'aksiUrl'        => $delete.'&nbsp;',
	    'aksiUrll'       => $edit,
	    'vuser_input'    => $rs->fields['create_id'] !='' ? $this->_get_patient_name($base,$rs->fields['create_id']).'<br><p1 style="color:red"> [ '.$dp->dbtstamp2stringlong($rs->fields['create_time']).' ]</p1>' : '',
	    'vuser_edit'    => $rs->fields['modify_id'] !='' ? $this->_get_patient_name($base,$rs->fields['modify_id']).'<br><p1 style="color:red"> [ '.$dp->dbtstamp2stringlong($rs->fields['modify_time']).' ]</p1>' : '',
            ));
			
			$i++;
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_gudang_add ($base) /*{{{*/
	{
//		 if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl("gudang_form.html");

		$tpl->defineDynamicBlock('row');
		$this->_fill_static_gudang($base, $tpl);

		$csql = "SELECT dccname, a.dccid
				FROM dept_cost_center a
				LEFT JOIN cost_center_coa b ON a.dccid = b.dccid
				LEFT JOIN gl_coa c ON b.coaid = c.coaid
				WHERE 1 = 1
				GROUP BY dcccode, dccname, a.dccid
				ORDER BY dcccode";
		$res = $base->dbQuery($csql);

		$sqlg = "SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE is_show = 't' ORDER BY UPPER(otoritas_d)";
        $rsg = $base->dbQuery($sqlg);

		$tpl->assign(array(
			'vdccid' 		=> $res->GetMenu2('dccid', $this->get_var('dccid'), true, false, 0, 'class="textbox" id="dccid"'),
			'CMB_GK'		=> $rsg->GetMenu2('relasi_gk', $this->get_var('relasi_gk'), true, false, 0, 'class="textbox" id="relasi_gk"'),
        	'ACT'    		=> 'gudang_add',
			'cost_center'	=> $base->getLang('Dept. Cost Center'),
        ));

        $tpl->assign('row', '');

		if ($this->get_var('aksi') == 'ok')
		{
            $base->kcfg['soft_error'] = true;

            $base->db->BeginTrans();

            $userid = $this->S['userdata']->pid;

            $sql = "SELECT kode_otoritas_d, kode_otoritas, otoritas_d, lokasi, is_apotek, is_farmasi, dccid, relasi_gk, is_inpatient,create_id,modify_id
            		FROM mst_otoritas_d
            		WHERE 2 = 1";
			$rs = $base->dbQuery($sql);

            $q = $base->dbGetOne("SELECT MAX(kode_otoritas_d) AS kode FROM mst_otoritas_d");
            $kode = $q + 1;
			$apotek = '0';
            $farmasi = 'f';

            if ($this->get_var('is_apotek') && $this->get_var('is_apotek') == 'on') $apotek = '1';

            if ($this->get_var('is_farmasi') && $this->get_var('is_farmasi') == 'on') $farmasi = 't';

			$record = array();
            $record['kode_otoritas_d']	= $kode;
			$record['kode_otoritas']   	= 2; // Hard Code tuk Gudang Kecil
			$record['otoritas_d']      	= $this->get_var('otoritas_d');
			$record['lokasi']          	= $this->get_var('lokasi');
			$record['is_apotek']       	= $apotek;
			$record['dccid']			= $this->get_var('dccid');
			$record['relasi_gk']		= $this->get_var('relasi_gk');
			$record['is_inpatient'] = $this->get_var('is_inpatient');
			$record['modify_id']       	= $this->S['userdata']->pid;
			$record['create_id']       	= $this->S['userdata']->pid;

			$sqli[] = $base->db->GetInsertSQL($rs, $record);

			$arr_did = $this->get_var('did');
			if (is_array($arr_did))
			{
				foreach ($arr_did as $idx => $did)
				{
					 $userid = $this->S['userdata']->pid;
					$record2 = array();
		            $record2['kode_gk']		= $kode;
					$record2['did']   		= $did;
					$record2['create_id']	= $this->S['userdata']->pid;
					$record2['modify_id']	= $this->S['userdata']->pid;

					$sql = "SELECT * FROM mst_gudang_poli WHERE 2 = 1";
					$rs = $base->dbQuery($sql);
					$sqli[] = $base->db->GetInsertSQL($rs, $record2);
				}
			}

			if ($base->db->debug)
			{
				$base->db->RollBackTrans();
				$ret = $base->array_trans_execute($sqli, true);
				die("DEBUG SYSTEM");
			}

			$ret = $base->array_trans_execute($sqli);

			if ($base->db->debug)
			{
				$base->db->RollBackTrans();
				die("DEBUG SYSTEM");
			}

			if ($ret == '')
			{
                $base->db->CommitTrans();
                $tpl->assign('ONE', '<script>window.location.replace(\'index.php?mod=gudang_list&'.MYSID.'\');</script>');
			}
			else // error
			{
                $base->db->RollBackTrans();
                $tpl->Assign('ONE', $ret);
			}
		}

		$this->tpl =& $tpl;
	} /*}}}*/

	function sub_gudang_edit ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl("gudang_form.html");

		$tpl->defineDynamicBlock(array('row', 'row2'));
		$this->_fill_static_gudang($base, $tpl);
        $kode = $this->get_var('kode_otoritas_d');
        $ifirm_id_txt = $this->get_var('ifirm_id_txt');

        $sql = "SELECT * FROM mst_otoritas_d WHERE kode_otoritas_d = ".$kode;
        $rs = $base->dbQuery($sql);

        $tpl->assign(array(
        	'add gudang'	=> $base->getLang('Edit Data Gudang'),
        	'cost_center'	=> $base->getLang('Dept. Cost Center'),
        ));

        if ($rs->numRows() > 0)
        {
         	$sql2 = "SELECT did, get_department_name(did) AS deptname FROM mst_gudang_poli WHERE kode_gk = ".$kode;
         	$rs2 = $base->dbQuery($sql2);

         	if ($rs2->EOF) $tpl->assign('row', '');

         	while (!$rs2->EOF)
        	{
         		$tpl->assignDynamic('row', array(
					 'VDID' 			=> $rs2->fields['did'],
					 'VNAMA_DEPT'	=> $rs2->fields['deptname'],
	             ));

             	$tpl->parseConcatDynamic('row');
         		$rs2->MoveNext();
         	}

         	$sql2 = "SELECT room FROM mst_gudang_room WHERE kode_gk = ".$kode;
         	$rs2 = $base->dbQuery($sql2);

         	if ($rs2->EOF) $tpl->assign('row2', '');

         	while (!$rs2->EOF)
        	{
         		$tpl->assignDynamic('row2', array(
							'VROOM' 			=> $rs2->fields['room'],
						));
						$tpl->parseConcatDynamic('row2');
						$rs2->MoveNext();
         	}

            $apotek = $rs->fields['is_apotek'] == 1 ? 'checked' : '';
            $farmasi = $rs->fields['is_farmasi'] == 't' ? 'checked' : '';
			$kodeotoritas = $rs->fields['kode_otoritas'];

            $csql = "SELECT dccname, dccid FROM dept_cost_center ORDER BY dccname";
			$res = $base->dbQuery($csql);

            $rs_ifirm = $base->dbQuery("SELECT ifirm_id,ifirm_name FROM insurance_firm WHERE kode_gk = ".$this->get_var('kode_otoritas_d'));
            $ifirm_txt = '';
            $list_penjamin = '';
            while (!$rs_ifirm->EOF)
            {
            	$ifirm_txt .= $rs_ifirm->fields['ifirm_id'].",";
            	$list_penjamin .= " - ".$rs_ifirm->fields['ifirm_name']." <br>";

            	$rs_ifirm->moveNext();
            }

            $sqlg = "SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE is_show = 't' AND kode_otoritas_d != $kode ORDER BY UPPER(otoritas_d)";
        	$rsg = $base->dbQuery($sqlg);

            $tpl->assign(array(
				'enama_gudang'     	=> $rs->fields['otoritas_d'],
				'elokasi'	       	=> $rs->fields['lokasi'],
	            'eis_apotek'	   	=> $apotek,
	            'eis_farmasi'	   	=> $farmasi,
	            'Tambah'           	=> $base->getLang('Edit'),
	            'ACT'              	=> 'gudang_edit',
	            'vkode_otoritas_d'	=> $rs->fields['kode_otoritas_d'],
	            'VIFIRM_ID'			=> $ifirm_txt,
	            'VLIST_PENJAMIN'	=> $list_penjamin,
	            'vdccid'			=> $res->GetMenu2('dccid', $this->get_var('dccid', $rs->fields['dccid']), true, false, 0, 'class="textbox" id="dccid"'),
	            'CMB_GK'			=> $rsg->GetMenu2('relasi_gk', $this->get_var('relasi_gk', $rs->fields['relasi_gk']), true, false, 0, 'class="textbox" id="relasi_gk"'),
	            'VIS_INPATIENT_T'	=> $rs->fields['is_inpatient'] == 't' ? 'checked' : '',
	            'VIS_INPATIENT_F'	=> $rs->fields['is_inpatient'] == 'f' ? 'checked' : '',
	            'VIS_INPATIENT_0'	=> $rs->fields['is_inpatient'] == '' ? 'checked' : '',
            ));
        }
        else
        {
            $tpl->assign('ONE', '<script>alert(\'Maaf, Ada Kesalahan\');window.location.replace(\'index.php?mod=gudang_list&'.MYSID.'\');</script>');
            $tpl->assign('row', '');
        }

        // mulai di update
        if ($this->get_var('aksi') == 'ok')
		{
            $base->kcfg['soft_error'] = true;

            $base->db->BeginTrans();
            
            // B: Insert kode_gk ke tbl penjamin
            $base->dbQuery("UPDATE insurance_firm SET kode_gk = NULL WHERE kode_gk = ".$kode);

            if ($ifirm_id_txt)
            {
		    	$arr_ifirm_id_txt = explode(",", $ifirm_id_txt);
		    	if (is_array($arr_ifirm_id_txt))
		    	{
		    		foreach ($arr_ifirm_id_txt as $key => $value)
		    		{
		    			if ($value)
		    				$base->dbQuery("UPDATE insurance_firm SET kode_gk = $kode WHERE ifirm_id = ".$value);
		    		}
		    	}
		    }
		    // E: Insert kode_gk ke tbl penjamin

            $userid = $_SESSION['userdata']->pid;

            $sql = "SELECT kode_otoritas, otoritas_d, lokasi, is_apotek, is_farmasi, dccid, relasi_gk, modify_time, modify_id, is_inpatient
            		FROM mst_otoritas_d
            		WHERE kode_otoritas_d = ".$kode;
            $rs = $base->dbQuery($sql);

            $apotek = '0';
            $farmasi = 'f';

            if ($this->get_var('is_apotek') && $this->get_var('is_apotek') == '1') $apotek = '1';

            if ($this->get_var('is_farmasi') && $this->get_var('is_farmasi') == '1') $farmasi = 't';

            $record = array();
            $record['otoritas_d']	= $this->get_var('otoritas_d');
            $record['lokasi']		= $this->get_var('lokasi');
            $record['is_apotek']	= $apotek;
            $record['is_farmasi']	= $farmasi;
            $record['dccid']		= $this->get_var('dccid');
            $record['relasi_gk']	= $this->get_var('relasi_gk');
            $record['is_inpatient']	= $this->get_var('is_inpatient');
            $record['modify_time']	= 'NOW()';
            $record['modify_id']	= $userid;

			$sqli[] = $base->db->GetUpdateSQL($rs, $record);

			$arr_did = $this->get_var('did');
			$olddid = 0;
			if (is_array($arr_did)) {
			 	foreach ($arr_did as $idx => $did) {
			 		$olddid .= ', '.$did;

			 		$sql = "SELECT * FROM mst_gudang_poli WHERE kode_gk = $kode AND did = ".$did;
			 		$rs = $base->dbQuery($sql);

			 		$record2 = array();
		      $record2['kode_gk']	= $kode;
			 		$record2['did']		= $did;

			 		if ($rs->EOF) {
			 			$record2['create_id']	= $userid;
			 			$record2['modify_id']	= $userid;

			 			$sqli[] = $base->db->GetInsertSQL($rs, $record2);
			 		} else {
			 			$record2['modify_id']	= $userid;
			 			$record2['modify_time']	= 'NOW()';

			 			$sqli[] = $base->db->GetUpdateSQL($rs, $record2);
			 		}
			 	}

			 	$sqli[] = "DELETE FROM mst_gudang_poli WHERE did NOT IN ($olddid) AND kode_gk = ".$kode;
			}

			$arr_room = $this->get_var('room', array());
			$oldroom = "''";
			if (is_array($arr_room))
			{
			 	foreach ($arr_room as $idx => $room)
			 	{
			 		$oldroom .= ", '$room'";

			 		$sql = "SELECT * FROM mst_gudang_room WHERE kode_gk = $kode AND room = '$room'";
			 		$rs = $base->dbQuery($sql);

			 		$record2 = array();
		      $record2['kode_gk']	= $kode;
			 		$record2['room']		= $room;

			 		if ($rs->EOF)
			 		{
			 			$record2['create_id']	= $userid;
			 			$record2['modify_id']	= $userid;

			 			$sqli[] = $base->db->GetInsertSQL($rs, $record2);
			 		}
			 		else
			 		{
			 			$record2['modify_id']	= $userid;
			 			$record2['modify_time']	= 'NOW()';

			 			$sqli[] = $base->db->GetUpdateSQL($rs, $record2);
			 		}
			 	}

			 	$sqli[] = "DELETE FROM mst_gudang_room WHERE room NOT IN ($oldroom) AND kode_gk = ".$kode;
			}

			if ($base->db->debug)
			{
				$base->db->RollBackTrans();
				$ret = $base->array_trans_execute($sqli, true);
				die("DEBUG SYSTEM");
			}

			$ret = $base->array_trans_execute($sqli);

			if ($ret == '')
			{
                $base->db->CommitTrans();
                $tpl->assign('ONE', '<script>window.location.replace(\'index.php?mod=gudang_list&'.MYSID.'\');</script>');
			}
			else // error
			{
                $base->db->RollBackTrans();
                $tpl->Assign('ONE', $ret);
			}
		}

		$this->tpl =& $tpl;
	} /*}}}*/

	function sub_gudang_delete ($base) /*{{{*/
	{
            $tpl = $base->_get_tpl("one_var.html");
            $kode = $this->get_var('kode_otoritas_d');

            // check dulu apakah gudang ini di gunakan di farmasi dan apotek?
            $sql = "SELECT a.kode_gk FROM gl_trans a
                        LEFT JOIN gl_transdetail b ON (a.kode_gk=b.kode_gk)
                            where a.kode_gk=$kode LIMIT 1";
            $rs = $base->dbquery($sql);
            if($rs->numRows()>0)
            {
                $message = $base->getLang('Maaf Ada yang Memakai Gudang Ini');
                $tpl->assign('ONE','<script>alert(\''.$base->getLang('Hapus gagal! ').$message.' \');window.location.replace(\'index.php?mod=gudang_list&'.MYSID.'\');</script>');
            }
            else
            {
                $sql = "DELETE FROM mst_otoritas_d WHERE kode_otoritas_d=$kode";
                $rs = $base->dbquery($sql);
                if(!$rs){
                    $tpl->assign('ONE','<script>alert(\''.$base->getLang('Hapus gagal!').' \');window.location.replace(\'index.php?mod=gudang_list&'.MYSID.'\');</script>');
                }else{
                    $tpl->assign('ONE','<script>alert(\''.$base->getLang('Hapus Sukses! ').'\');window.location.replace(\'index.php?mod=gudang_list&'.MYSID.'\');</script>');
                }
            }
            $this->tpl =& $tpl;
        }/*}}}*/

	function _fill_static_gudang($base,&$tpl)/*{{{*/
	{		
	    $tpl->assign(array(
		'daftar gudang' => $base->getLang('Daftar Gudang'),
		'kode_gudang'	=> $base->getLang('Kode Gudang'), //
		'nama_gudang'  	=> $base->getLang('Nama Gudang'), //
		'jenis_gudang'  => $base->getLang('Jenis Gudang'), //
		'no'  		    => $base->getLang('No'), //
		'lokasi'  	    => $base->getLang('Lokasi'), //
		'is_apotek'     => $base->getLang('Apotek?'), //
		'is_req_gudang'	=> $base->getLang('Req Gudang?'),
		'is_farmasi'	=> $base->getLang('Farmasi / Logistik (Gudang Tujuan) ?'), //
		'SID'	        => MYSID,
		'aksi'          => $base->getLang('FUNGSI'),
		'editdata'      => $base->getLang('Rubah Data Ini'),
        'deletedata'    => $base->getLang('Hapus Data Ini'),
		'add gudang'    => $base->getLang('Tambah Data Gudang'),
		//'kode_gk_asli' => $base->getLang('Kode GK Asli'),
		'map_ruangan'   => $base->getLang('Gudang Rawat Inap'),
		'Tambah'        => $base->getLang('Tambah'),
		'enama_gudang'  => '',
		'elokasi'       => '',
		'eis_apotek'    => '',
		'eis_farmasi'   => '',
		'emap_ruangan'  => '',
        'ONE'           => '',
        'vkode_otoritas_d' => '',
	    'cost_center'	=> $base->getLang('Dept. Cost Center'),
        'maaf gudang terpakai' => $base->getLang('Maaf Ada yang Memakai Gudang Ini'),
        'BATAL'  => $base->getLang('Batal'),
		));
	}/*}}}*/

	function sub_searchPoli ($base) /*{{{*/
    {
		$q = $this->get_var('q');

		$sql = "SELECT a.did, a.name_formal
				FROM department a
				WHERE a.is_del = 'f' AND a.is_inactive = 'f' AND LOWER(a.name_formal || a.name_short || a.dept_code) LIKE LOWER('%$q%')";
        $rs = $base->dbQuery($sql);

		while (!$rs->EOF)
		{
			echo $rs->fields['name_formal'].'|'.$rs->fields['did']."\n";

			$rs->MoveNext();
		}

        die();
    } /*}}}*/

    function sub_getPoli ($base) /*{{{*/
	{
        $did = $this->get_var('did');

        $sql = "SELECT a.did, a.name_formal
        		FROM department a
        		WHERE a.is_del = 'f' AND a.is_inactive = 'f' AND a.did = ".$did;
        $rs = $base->dbQuery($sql);

        $dtJSON = array();
        if ($rs->EOF)
            $dtJSON[] = array('status'	=> '0');
        else
        {
            $dtJSON[] = array('status'	=> '1');
            while (!$rs->EOF)
            {
                $dtJSON[] = $rs->fields;

                $rs->MoveNext();
            }
        }

        die(json_encode($dtJSON));
    } /*}}}*/

    function sub_listPenjamin_gudang($base)/*{{{*/
    {
    	$tpl = $base->_get_tpl('listPenjamin_gudang.html');
    	$tpl->defineDynamicBlock('row');
    	$kode_otoritas_d = $this->get_var('kode_otoritas_d');
    	$act = $this->get_var('act','');

    	$sql = "SELECT a.ifirm_name, a.ifirm_id, a.kode_gk,b.otoritas_d FROM insurance_firm a
    	LEFT JOIN mst_otoritas_d b ON (a.kode_gk = b.kode_otoritas_d)
    	ORDER BY a.ifirm_name
    	";
    	$rs = $base->dbQuery($sql);

    	if($rs->EOF){
    		$tpl->assign('row','<tr><td colspan="10" align="center">Tidak Ada Data</td></tr>');
    	}else{
    		$no = 1;
    		while (!$rs->EOF) {
    			if($rs->fields['kode_gk'] == $kode_otoritas_d){
    				$chk = '<input type="checkbox" name="ifirm_id[]" id="ifirm_id[]" value="'.$rs->fields['ifirm_id'].'" checked="checked" class="chk_ifirm" />';	
    			}elseif($rs->fields['kode_gk'] != ''){
    				$chk = '';
    			}else{
    				$chk = '<input type="checkbox" name="ifirm_id[]" id="ifirm_id[]" value="'.$rs->fields['ifirm_id'].'" class="chk_ifirm" />';	
    			}

    			$tpl->assignDynamic('row',array(
    				'VNO'				=> $no,
    				'VIFIRM_ID'			=> $rs->fields['ifirm_id'],
    				'VPENJAMIN'			=> $rs->fields['ifirm_name'],
    				'VGUDANG'			=> $rs->fields['otoritas_d'],
    				'VCHK'				=> $chk,
    			));
    			$tpl->parseConcatDynamic('row');
    			$no++;
    			$rs->moveNext();
    		}
    	}

    	$tpl->assign(array(
    		'vkode_otoritas_d'				=> $kode_otoritas_d,
    	));

    	$this->tpl = $tpl;
    }/*}}}*/

    function sub_searchHRID ($base) /*{{{*/
		{
			$q = $this->get_var('q');
			$sql = "SELECT DISTINCT room_prefix FROM hotel_room WHERE room_prefix ILIKE '%{$q}%'ORDER BY room_prefix";
			$rs = $base->dbQuery($sql);

			while (!$rs->EOF)
			{
				echo $rs->fields['room_prefix'].'|'.$rs->fields['room_prefix']."\n";

				$rs->MoveNext();
			}

			die();
		} /*}}}*/
}
