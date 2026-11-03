<?php

class Master_rl_63 extends Modules
{
  var $tpl = '';
  var $modname = "";

  public function master_rl_63(&$base, $submenu="")
  {
    if (!defined("BASE_LOADED")) {
      die("Master_rl_63: base class not loaded");
    }

    $this->modules();

    if (method_exists($this, "sub_$submenu")) {
      $func = "sub_$submenu";
      $this->$func($base);
    }

    return $this;
  }

  public function sub_controller($base)
  {
    $submenu = $this->get_var("cmd");

    if (method_exists($this, "sub_$submenu") && $submenu != "controller") {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_index($base);
  }

  function sub_index($base)
  {
    $tpl = $base->_get_tpl("one_var.html");

    $tpl->assign(['ONE' => '']);
    $this->tpl = &$tpl;
  }

  function sub_left_menu($base)
  {
    $tpl = $base->_get_tpl("master_rl_63_side.html");

    $menus = [
      'RL 3 - Data Rekapitulasi Kegiatan Pelayanan' => [
        ['fas fa-file', 'RL 3.2 Rekapitulasi Kegiatan Pelayanan Rawat Inap (Kelas)', "?mod=master_rl_63_rekam_medis&cmd=ranap_kelas&".MYSID],
        ['fas fa-file', 'RL 3.2 Rekapitulasi Kegiatan Pelayanan Rawat Inap (Pelayanan)', "?mod=master_rl_63_rekam_medis&cmd=ranap_pelayanan&".MYSID],
        ['fas fa-file', 'RL 3.5 Rekapitulasi Kunjungan', "?mod=master_rl_63_rekam_medis&cmd=tindakan_poly&type=KUNJUNGAN&".MYSID],
        ['fas fa-file', 'RL 3.6 Rekapitulasi Kegiatan Pelayanan Kebidanan', "?mod=master_rl_63_rekam_medis&cmd=tindakan_poly&type=KEBIDANAN&".MYSID],
        ['fas fa-file', 'RL 3.7 Rekapitulasi Kegiatan Pelayanan Neonatal, Bayi, dan Balita', "?mod=master_rl_63_rekam_medis&cmd=tindakan_poly&type=KIA&".MYSID],
        ['fas fa-file', 'RL 3.8 Rekapitulasi Kegiatan Pelayanan Laboratorium', "?mod=master_rl_63_rekam_medis&cmd=lab&".MYSID],
        ['fas fa-file', 'RL 3.9 Rekapitulasi Kegiatan Pelayanan Radiologi', "?mod=master_rl_63_rekam_medis&cmd=rad&".MYSID],
        ['fas fa-file', 'RL 3.10 Rekapitulasi Kegiatan Pelayanan Rujukan', "?mod=master_rl_63_rekam_medis&cmd=rujukan&".MYSID],
        ['fas fa-file', 'RL 3.11 Rekapitulasi Kegiatan Pelayanan Gigi dan Mulut', "?mod=master_rl_63_rekam_medis&cmd=tindakan_poly&type=GIGI&".MYSID],
        ['fas fa-file', 'RL 3.12 Rekapitulasi Kegiatan Pelayanan Pembedahan', "?mod=master_rl_63_rekam_medis&cmd=bedah&".MYSID],
        ['fas fa-file', 'RL 3.12 Rekapitulasi Kegiatan Pelayanan Pembedahan (Tipe Operasi)', "?mod=master_rl_63_rekam_medis&cmd=tipe_operasi&".MYSID],
        ['fas fa-file', 'RL 3.13 Rekapitulasi Kegiatan Pelayanan Rehabilitasi Medik', "?mod=master_rl_63_rekam_medis&cmd=tindakan_poly&type=REHABMEDIK&".MYSID],
        ['fas fa-file', 'RL 3.14 Rekapitulasi Kegiatan Pelayanan Khusus', "?mod=master_rl_63_rekam_medis&cmd=tindakan_poly&type=KHUSUS&".MYSID],
        ['fas fa-file', 'RL 3.15 Rekapitulasi Kegiatan Pelayanan Kesehatan Jiwa', "?mod=master_rl_63_rekam_medis&cmd=tindakan_poly&type=JIWA&".MYSID],
        ['fas fa-file', 'RL 3.16 Rekapitulasi Kegiatan Pelayanan Keluarga Berencana', "?mod=master_rl_63_rekam_medis&cmd=tindakan_poly&type=KB&".MYSID],
        ['fas fa-file', 'RL 3.16 Rekapitulasi Kegiatan Pelayanan Keluarga Berencana (Status Persalinan)', "?mod=master_rl_63_rekam_medis&cmd=tindakan_poly&type=STATUS_PERSALINAN&".MYSID],
        ['fas fa-file', 'RL 3.17 Rekapitulasi Kegiatan Pelayanan Farmasi RS - Pengadaan Obat (Fornas)', "?mod=master_rl_63_rekam_medis&cmd=fornas&".MYSID],
      ],
    ];

    $tpl = $this->set_left_menu($tpl, $menus);    

    $this->tpl = &$tpl;
  }

  private function get_type_id($base, $type_key)
  {
    $type = $base->db->cacheGetAssoc(600, "SELECT type_name, rtmid FROM rl_type_mapping");

    $id = $type[$type_key];
    if ($id) {
      return $id;
    } else {
      die("'$type_key' key is not exist !!!"); 
    }
  }

  private function set_left_menu($tpl, $menus)
  {
    $curr_url = $_SERVER['QUERY_STRING'];

    $headerTpl = $tpl->defineDynamicBlock('header');
    $childTpl = $headerTpl->defineDynamicBlock('child');

    foreach ($menus as $header => $menu) {
      $tpl->assignDynamic('header', [
        'HEADER' => $header,
      ]);

      foreach ($menu as $child) {
        $headerTpl->assignDynamic('child', [
          'ICON' => $child[0],
          'HREF' => $child[2],
          'CHILD' => $child[1],
          'ACTIVE' => $curr_url == parse_url($child[2])['query'] ? 'active' : '',
        ]);

        $headerTpl->parseConcatDynamic('child');
      }

      $tpl->parseConcatDynamic('header');
      $childTpl->emptyparsedpage();
    }

    return $tpl;
  }

  function sub_mapping_act($base)
  {
    // $base->db->debug = true;
    $mapping = $this->get_var('mapping', [], 'int');
    $type_mapping = $this->get_var('type', '', 'int');

    $base->db->beginTrans();
		
    $sql = [];
    foreach ($mapping as $base_id => $mapping_id) {
      $sql[] = "DELETE FROM rl_mapping_assign
                WHERE rtmid = {$type_mapping} 
                AND base_id = {$base_id}";

      if ($mapping_id) {
        $sql[] = "INSERT INTO rl_mapping_assign (rtmid, base_id, rdmid)
                  VALUES ({$type_mapping}, {$base_id}, {$mapping_id})";
      }
    }

		$ret = $base->array_execute($sql);

    if($base->db->debug == true) {
			$base->db->rollbackTrans();
      die('DEBUG');
    } else if ($ret == '') {
			$base->db->commitTrans();
      $msg = "Data Berhasil Disimpan...";
		} else {
			$base->db->rollbackTrans();
      $msg = "Data GAGAL Disimpan...";
		}

    $url = '?' . parse_url($_SERVER['HTTP_REFERER'], PHP_URL_QUERY);
    die("<script>
            alert('{$msg}');
            location.replace('{$url}');
        </script>");
  }

  function sub_lab($base)
  {
    $tpl = $base->_get_tpl("mapping_rl_63_kegiatan_pelayanan.html");
    $lpgid = $this->get_var('lpgid', -1, 'int');
    $type_mapping = $this->get_type_id($base, 'LAB');

    $sql_group = "SELECT lpgrname, lpgid FROM lab_paramgroup ORDER BY lab_paramgroup";
    $cb_param_group = $base->dbQuery($sql_group)
                          ->getMenu2('lpgid', $lpgid);

    $sql_param = "SELECT 
                    a.lpid AS id, b.lpgid, a.lpname AS display, b.lpgrname, c.rdmid AS map_id
                  FROM laboratory_param a 
                  JOIN lab_paramgroup b ON (a.lpgid = b.lpgid)
                  LEFT JOIN rl_mapping_assign c ON (c.base_id = a.lpid AND c.rtmid = {$type_mapping})
                  WHERE a.lpgid = {$lpgid}
                  ORDER BY a.lpname";
    $params = $base->dbquery($sql_param); 

    $sql_mapping = "SELECT 
                      a.data_name, a.rdmid, b.data_name AS header 
                    FROM rl_data_mapping a
                    LEFT JOIN rl_data_mapping b ON (a.parent_id = b.rdmid AND b.parent_id IS NOT NULL)
                    WHERE a.rtmid = 1 AND a.is_header IS FALSE
                    ORDER BY b.data_order ASC NULLS FIRST, a.data_order ASC";

    $mapping = $base->dbquery($sql_mapping); 

    $this->render_table_mapping($tpl, $params, $mapping, 3);
    
    $tpl->assign([
      'HEADER_NAME' => $this->header_name($type_mapping),
      'LABEL_FILTER' => 'Group Parameter',
      'CB_FILTER' => $cb_param_group,
      'URL_ACT' => "?mod=master_rl_63_nh&cmd=mapping_act&type={$type_mapping}&".MYSID,
      'TH' => 'Parameter',
      'SID' => MYSID,
    ]);
            
    $this->tpl = &$tpl;
  }

  function sub_rad($base)
  {
    $tpl = $base->_get_tpl("mapping_rl_63_kegiatan_pelayanan.html");
    $rgrid = $this->get_var('rgrid', -1, 'int');
    $type_mapping = $this->get_type_id($base, 'RAD');

    $sql_group = "SELECT rad_group_name, rgrid FROM radiologi_group ORDER BY rad_group_name";
    $cb_param_group = $base->dbQuery($sql_group)
                          ->getMenu2('rgrid', $rgrid);

    $sql_param = "SELECT
                    a.rsid AS id, b.rgrid, a.jenis_periksa AS display, b.rad_group_name, c.rdmid As map_id
                  FROM radiologi_setup a
                  JOIN radiologi_group b ON (a.rgrid = b.rgrid)
                  LEFT JOIN rl_mapping_assign c ON (c.base_id = a.rsid AND c.rtmid = {$type_mapping})
                  WHERE b.rgrid = {$rgrid}
                  ORDER BY a.jenis_periksa";
    $params = $base->dbquery($sql_param); 

    $mapping = $this->get_data_mapping($base, $type_mapping, true); 

    $this->render_table_mapping($tpl, $params, $mapping, 3);
    
    $tpl->assign([
      'HEADER_NAME' => $this->header_name($type_mapping),
      'LABEL_FILTER' => 'Group Parameter',
      'CB_FILTER' => $cb_param_group,
      'URL_ACT' => "?mod=master_rl_63_nh&cmd=mapping_act&type={$type_mapping}&".MYSID,
      'TH' => 'Parameter',
      'SID' => MYSID,
    ]);
            
    $this->tpl = &$tpl;
  }
  
  function sub_bedah($base)
  {
    $tpl = $base->_get_tpl("mapping_rl_63_kegiatan_pelayanan.html");
    $orjid = $this->get_var('orjid', -1, 'int');
    $type_mapping = $this->get_type_id($base, 'BEDAH');

    $sql_bedah = "SELECT nama, orjid FROM or_jenis WHERE is_active IS TRUE ORDER BY nama";
    $cb_bedah = $base->dbQuery($sql_bedah)
                    ->getMenu2('orjid', $orjid);

    $sql_tindakan = "SELECT 
                        a.otdkid AS id, a.tdkname AS display, c.rdmid AS map_id
                      FROM or_tindakan a 
                      JOIN or_jenis b ON (a.orjid = b.orjid)
                      LEFT JOIN rl_mapping_assign c ON (c.base_id = a.otdkid AND c.rtmid = {$type_mapping})
                      WHERE b.orjid = {$orjid}";
    $tindakan = $base->dbquery($sql_tindakan); 

    $mapping = $this->get_data_mapping($base, $type_mapping); 

    $this->render_table_mapping($tpl, $tindakan, $mapping, 2);
    
    $tpl->assign([
      'HEADER_NAME' => $this->header_name($type_mapping),
      'LABEL_FILTER' => 'Jenis Operasi',
      'CB_FILTER' => $cb_bedah,
      'URL_ACT' => "?mod=master_rl_63_nh&cmd=mapping_act&type={$type_mapping}&".MYSID,
      'TH' => 'Tindakan',
      'SID' => MYSID,
    ]);
            
    $this->tpl = &$tpl;
  }

  function sub_tipe_operasi($base)
  {
    $tpl = $base->_get_tpl("mapping_rl_63_spesialisasi.html");
    $type_mapping = $this->get_type_id($base, 'TIPE_OPERASI');

    $sql_kelas = "SELECT a.otid AS id, a.ortype_name AS display, b.rdmid AS map_id
                  FROM or_type a
                  LEFT JOIN rl_mapping_assign b ON (b.base_id = a.otid AND b.rtmid = {$type_mapping})
                  ORDER BY a.urutan";
    $kelas = $base->dbquery($sql_kelas); 

    $mapping = $this->get_data_mapping($base, $type_mapping); 

    $this->render_table_mapping($tpl, $kelas, $mapping, 2);
    
    $tpl->assign([
      'HEADER_NAME' => $this->header_name($type_mapping),
      'URL_ACT' => "?mod=master_rl_63_nh&cmd=mapping_act&type={$type_mapping}&".MYSID,
      'TH' => 'Tipe Operasi',
      'TH_2' => 'Mapping Tipe Operasi',
      'SID' => MYSID,
    ]);
            
    $this->tpl = &$tpl;
  }

  function sub_ranap_pelayanan($base)
  {
    $tpl = $base->_get_tpl("mapping_rl_63_kegiatan_pelayanan.html");
    $hcid = $this->get_var('hcid', -1, 'int');
    $type_mapping = $this->get_type_id($base, 'RANAP_PELAYANAN');

    $sql_kelas = "SELECT class_name, hcid 
                  FROM hotel_class
                  WHERE is_aktif IS TRUE AND is_delete IS NOT TRUE AND hcid != 0
                  ORDER BY urutan, class_name";
    $cb_kelas = $base->dbQuery($sql_kelas)
                    ->getMenu2('hcid', $hcid);

    $sql_room = "SELECT a.hrid AS id, a.room_prefix || ' ' || a.room_nr AS display, b.rdmid AS map_id
                      FROM hotel_room a
                      LEFT JOIN rl_mapping_assign b ON (b.base_id = a.hrid AND b.rtmid = {$type_mapping})
                      WHERE is_aktif IS TRUE AND is_del IS NOT TRUE AND a.hcid = {$hcid}
                      ORDER BY display";
    $room = $base->dbquery($sql_room); 

    $mapping = $this->get_data_mapping($base, $type_mapping); 

    $this->render_table_mapping($tpl, $room, $mapping, 2);
    
    $tpl->assign([
      'HEADER_NAME' => $this->header_name($type_mapping),
      'LABEL_FILTER' => 'Kelas',
      'CB_FILTER' => $cb_kelas,
      'URL_ACT' => "?mod=master_rl_63_nh&cmd=mapping_act&type={$type_mapping}&".MYSID,
      'TH' => 'Ruangan',
      'SID' => MYSID,
    ]);
            
    $this->tpl = &$tpl;
  }

  function sub_ranap_kelas($base)
  {
    $tpl = $base->_get_tpl("mapping_rl_63_spesialisasi.html");
    $type_mapping = $this->get_type_id($base, 'KELAS');

    $sql_kelas = "SELECT a.hcid AS id, a.class_name AS display, b.rdmid AS map_id
                    FROM hotel_class a
                    LEFT JOIN rl_mapping_assign b ON (b.base_id = a.hcid AND b.rtmid = {$type_mapping})
                    WHERE is_aktif IS TRUE AND is_delete IS NOT TRUE AND hcid != 0
                    ORDER BY a.urutan, a.class_name";
    $kelas = $base->dbquery($sql_kelas); 

    $mapping = $this->get_data_mapping($base, $type_mapping); 

    $this->render_table_mapping($tpl, $kelas, $mapping, 2);
    
    $tpl->assign([
      'HEADER_NAME' => $this->header_name($type_mapping),
      'URL_ACT' => "?mod=master_rl_63_nh&cmd=mapping_act&type={$type_mapping}&".MYSID,
      'TH' => 'Kelas',
      'TH_2' => 'Mapping Kelas',
      'SID' => MYSID,
    ]);
            
    $this->tpl = &$tpl;
  }

  function sub_rujukan($base)
  {
    $tpl = $base->_get_tpl("mapping_rl_63_spesialisasi.html");
    $type_mapping = $this->get_type_id($base, 'SPESIALISASI');

    $sql_poly = "SELECT a.did AS id, a.name_short AS display, b.rdmid AS map_id
                    FROM poly_list a
                    LEFT JOIN rl_mapping_assign b ON (b.base_id = a.did AND b.rtmid = {$type_mapping})
                    WHERE dept_type IN ('0', '1') AND is_del IS NOT TRUE 
                    AND is_inactive IS NOT TRUE AND dept_code <> 'Finance'
                    ORDER BY name_short";
    $poly = $base->dbquery($sql_poly); 

    $mapping = $this->get_data_mapping($base, $type_mapping); 

    $this->render_table_mapping($tpl, $poly, $mapping, 2);
    
    $tpl->assign([
      'HEADER_NAME' => $this->header_name($type_mapping),
      'URL_ACT' => "?mod=master_rl_63_nh&cmd=mapping_act&type={$type_mapping}&".MYSID,
      'TH' => 'Poliklinik',
      'TH_2' => 'Spesialisasi',
      'SID' => MYSID,
    ]);
            
    $this->tpl = &$tpl;
  }

  function sub_tindakan_poly($base)
  {
    $tpl = $base->_get_tpl("mapping_rl_63_kegiatan_pelayanan.html");
    $type = $this->get_var('type', '', 'txt');
    if($type == 'KIA'){
      $did = 3;
    } elseif ($type = 'KEBIDANAN') {
      $did = 8;
    } else{
      $did = $this->get_var('did', -1, 'int');
    }
    $type_mapping = $this->get_type_id($base, $type);

    $poly = $this->get_data_poly($base);
    $cb_poly = $poly->getMenu2('did', $did, $poly->recordCount() === 1 ? false : true);

    $tindakan = $this->get_data_tindakan($base, $type_mapping, $did);

    $mapping = $this->get_data_mapping($base, $type_mapping, true); 

    $menu_type = 2;
    if (in_array($type, ['KEBIDANAN', 'KHUSUS', 'REHABMEDIK', 'KIA'])) {
      $menu_type = 3;
    }
    $this->render_table_mapping($tpl, $tindakan, $mapping, $menu_type);
    
    $tpl->assign([
      'HEADER_NAME' => $this->header_name($type_mapping),
      'LABEL_FILTER' => 'Poliklinik',
      'CB_FILTER' => $cb_poly,
      'URL_ACT' => "?mod=master_rl_63_nh&cmd=mapping_act&type={$type_mapping}&".MYSID,
      'TH' => 'Tindakan',
      'SID' => MYSID,
    ]);
            
    $this->tpl = &$tpl;
  }

  private function render_table_mapping(&$tpl, $list_data, $mapping, $menu_type)
  {
    $tpl->defineDynamicBlock('row');

    if ($list_data->EOF){
      $tpl->assign('row', '<tr><td colspan=3 align=center>Data Tidak Ditemukan</td></tr>');
    }

    $no = 0;
    while($data = $list_data->fetchRow()){
      $mapping->moveFirst();
      $id = $data['id'];

      if ($menu_type === 3) $cb_mapping = $mapping->getMenu3("mapping[$id]", $data['map_id']);
      else $cb_mapping = $mapping->getMenu2("mapping[$id]", $data['map_id']);

      $tpl->assignDynamic('row', [
        'VNO' => ++$no,
        'VNAME' => $data['display'],
        'CB_MAPPING' => $cb_mapping,
      ]);

      $tpl->parseConcatDynamic('row');
    }
  }

  private function get_data_tindakan($base, $type_mapping, $did)
  {
    $sql = "SELECT b.tdkname AS display, a.ptlsid AS id, d.rdmid AS map_id
            FROM poly_tdk_list_sub a
            JOIN poly_tdk_list b ON (a.ptiid = b.ptiid)
            JOIN poly_tdk_sub c ON (a.ptsid = c.ptsid)
            LEFT JOIN rl_mapping_assign d ON (d.base_id = a.ptlsid AND d.rtmid = {$type_mapping})
            WHERE c.did = {$did}";

    $rs = $base->dbquery($sql);
    return $rs;
  }

  private function get_data_poly($base, $did = null)
  {
    $addSql = '';
    if (is_array($did)) {
      $s_did = implode(',', $did);
      $addSql = " AND did IN ($s_did) ";
    } else if ($did) {
      $addSql = " AND did = 23 ";
    }
    $sql = "SELECT name_short, did FROM poly_list
            WHERE dept_type='0' AND is_del IS NOT TRUE 
            AND is_inactive IS NOT TRUE AND dept_code <> 'Finance'
            {$addSql}
            ORDER BY name_short";

    $rs = $base->dbquery($sql);
    return $rs;
  }

  private function get_data_mapping($base, $type_mapping, $with_header = false)
  {
    if ($with_header) {
      $sql = "SELECT 
                a.data_name, a.rdmid, b.data_name AS header 
              FROM rl_data_mapping a
              LEFT JOIN rl_data_mapping b ON (a.parent_id = b.rdmid)
              WHERE a.rtmid = {$type_mapping} AND a.is_header IS FALSE
              ORDER BY b.data_order ASC NULLS FIRST, a.data_order ASC";
    } else {
      $sql = "SELECT 
                a.data_name, a.rdmid
              FROM rl_data_mapping a
              WHERE a.rtmid = {$type_mapping}
              ORDER BY a.data_order ASC";
    }

    $rs = $base->dbquery($sql);
    return $rs;
  }

  private function header_name($type) 
  {
    switch ($type) {
      case 1: return 'Kegiatan Laboratorium Rumah Sakit';
      case 2: return 'Kegiatan Radiologi Rumah Sakit';
      case 3: return 'Kegiatan Rehabilitasi Medik Rumah Sakit';
      case 4: return 'Kegiatan Gigi dan Mulut Rumah Sakit';
      case 5: return 'Kegiatan Khusus Rumah Sakit';
      case 6: return 'Kegiatan Kesehatan Jiwa Rumah Sakit';
      case 7: return 'Kegiatan Pembedahan Rumah Sakit';
      case 8: return 'Kunjungan Rumah Sakit';
      case 9: return 'Kegiatan Kebidanan Rumah Sakit';
      case 10: return 'Kegiatan Rujukan Rumah Sakit';
      case 11: return 'Kegiatan Rawat Inap Rumah Sakit (Pelayanan)';
      case 12: return 'Kegiatan Rawat Inap Rumah Sakit (Kelas)';
      case 13: return 'Kegiatan Pembedahan Rumah Sakit (Tipe Operasi)';
      case 14: return 'Kegiatan Neonatal, Bayi, dan Balita Rumah Sakit';
      case 15: return 'Kegiatan Pelayanan Farmasi RS - Pengadaan Obat (Fornas)';
      case 16: return 'Kegiatan Pelayanan Keluarga Berencana';
      case 17: return 'Kegiatan Pelayanan Keluarga Berencana (Status Persalinan)';
      default: return 'Mapping Layanan Rumah Sakit';
    }
  }

}
