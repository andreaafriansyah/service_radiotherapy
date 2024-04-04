<?php

loadClass('dateparse');

class discharge_status extends masterdata
{
  var $tpl = '';
  var $modname = "discharge_status";
	var $errormsg="";
  
  public function dischargeStatus(&$base,$submenu="")
  {
    if (!defined("BASE_LOADED")) die("masterdata: base class not loaded");
    
    //run parent's constructor
    $this->Modules();
    
    if (!method_exists($this,"sub_$submenu")) {
      htmldie("masterdata status pulang pasien: no submenu '$submenu' function");
    } 
    
    $func = "sub_$submenu";
    $this->$func($base);

    return $this;
  }

  public function sub_controller(&$base, $submenu="")
  {
    $submenu = $this->get_var('cmd');

    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))) {
      $func = "sub_$submenu";
      $this->$func($base);
      return;
    }
    
    return $this->sub_list_discharge_status($base);
  }

  public function sub_list_discharge_status(&$base)
  {
    $statusName = $this->get_var('status_name');
    $keterangan = $this->get_var('keterangan');
    $isActive = $this->get_var("is_active");

    $tpl = $base->_get_tpl("discharge_status/index.html");
    
    $dischargeStatus = $this->getDischargeList($base, $statusName, $keterangan, $isActive);

    $tpl->defineDynamicBlock(array('row'));
    
    if($dischargeStatus->EOF) {
      $tpl->assign('row',"
        <tr>
          <td colspan=8 align=\"center\" style=\"color: maroon;\">".$base->getLang('Data Tidak ditemukan')."</td>
        </tr>
      ");
    }

    $row = 1;
    while(!$dischargeStatus->EOF) {
      $tpl = $this->assignRowListDischargeStatus($base, $dischargeStatus, $tpl, $row);
      $tpl->parseConcatDynamic('row');
      $row += 1;
      $dischargeStatus->moveNext();
    }

    $tpl->assign([
      'STATUS_PULANG_FILTER' => $statusName,
      'KETERANGAN_FILTER' => $keterangan,
      'FILTER_IS_ACTIVE_TRUE' => $isActive === 't' ? 'selected' : '',
      'FILTER_IS_ACTIVE_FALSE' => $isActive === 'f' ? 'selected' : '',
      'MAIN_TITLE_TXT' => $base->getLang('Master Data Status Pulang Pasien'),
      'STATUS_PULANG_TXT' => $base->getLang('Nama Status Pulang'),
      'KETERANGAN_TXT' => $base->getLang('Keterangan'),
      'STATUS_TXT' => $base->getLang('Status'),
      'NO_TXT' => $base->getLang('No.'),
      'LAST_MODIFY_TXT' => $base->getLang('Terakhir Diubah'),
      'MODIFIED_BY_TXT' => $base->getLang('Diubah Oleh'),
      'AKSI_TXT' => $base->getLang('Aksi'),
      'ADD_TXT' => $base->getLang('Tambah'),
      'SEARCH_TXT' => $base->getLang('Cari'),
    ]);

    $this->tpl = $tpl;
  }

  public function sub_add_discharge_status(&$base)
  {
    $tpl = $base->_get_tpl('discharge_status/create-edit.html');

    $tpl->assign([
      'MAIN_TITLE_TXT' => $base->getLang('Tambah Status Pulang Pasien'),
      'STATUS_PULANG_TXT' => $base->getLang('Nama'),
      'KETERANGAN_TXT' => $base->getLang('Keterangan'),
      'CANCEL_TXT' => $base->getLang('Batal'),
      'SAVE_TXT' => $base->getLang('Simpan'),
      'TYPE' => 'create',
      'STATUS_PULANG' => null,
      'KETERANGAN' => null,
    ]);

    $this->tpl = $tpl;
  }

  public function sub_edit_discharge_status(&$base)
  {
    $mdsid = $this->get_var('mdsid');

    $tpl = $base->_get_tpl('discharge_status/create-edit.html');

    $dischargeStatus = $this->findDischargeStatus($base, $mdsid);
    
    $tpl->assign([
      'MAIN_TITLE_TXT' => $base->getLang('Edit Status Pulang Pasien'),
      'STATUS_PULANG_TXT' => $base->getLang('Nama'),
      'KETERANGAN_TXT' => $base->getLang('Keterangan'),
      'CANCEL_TXT' => $base->getLang('Batal'),
      'SAVE_TXT' => $base->getLang('Simpan'),
      'TYPE' => 'edit',
      'MDSID' => $mdsid,
      'STATUS_PULANG' => $dischargeStatus->fields['status_name'],
      'KETERANGAN' => $dischargeStatus->fields['keterangan'],
    ]);

    $this->tpl = $tpl;
  }

  public function sub_api_add_discharge_status(&$base)
  {
    $statusName = $this->get_var('status_name');
    $description = $this->get_var('keterangan');
    $userId = $this->S['userdata']->pid;

    $payload = [
      'status_name' => $statusName,
      'create_id' => $userId,
      'modify_id' => $userId,
      'keterangan' => $description,
    ];

    $base->db->beginTrans();
    $createDischargeStatus = $this->createDischargeStatus($base, $payload);

    if (!$createDischargeStatus) {
      $base->db->rollbackTrans();
      die(json_encode([
        'success' => false,
        'message' => $base->getLang('Gagal Menambah Status Pulang'),
      ]));
    }

    $base->db->commitTrans();
    die(json_encode([
      'success' => true,
      'message' => $base->getLang('Berhasil Menambah Status Pulang'),
    ]));
  }

  public function sub_api_edit_discharge_status(&$base)
  {
    $mdsid = $this->get_var('mdsid');
    $statusName = $this->get_var('status_name');
    $description = $this->get_var('keterangan');
    $userId = $this->S['userdata']->pid;

    $payload = [
      'status_name' => $statusName,
      'modify_time' => 'now()',
      'modify_id' => $userId,
      'keterangan' => $description,
      'mdsid' => $mdsid,
    ];

    $base->db->beginTrans();
    $editDischargeStatus = $this->editDischargeStatus($base, $payload);

    if (!$editDischargeStatus) {
      $base->db->rollbackTrans();
      die(json_encode([
        'success' => false,
        'message' => $base->getLang('Gagal Mengubah Status Pulang'),
      ]));
    }

    $base->db->commitTrans();
    die(json_encode([
      'success' => true,
      'message' => $base->getLang('Berhasil Mengubah Status Pulang'),
    ]));
  }

  public function sub_api_toggle_discharge_status(&$base)
  {
    $mdsid = $this->get_var('mdsid');
    $toggle = $this->get_var('is_active');
    $type = $this->getToggleText($base, $toggle);

    $data = [
      'is_active' => $toggle,
      'mdsid' => $mdsid,
    ];

    $base->db->beginTrans();
    $toggleDischargeStatus = $this->toggleDischargeStatus($base, $data);

    if (!$toggleDischargeStatus) {
      $base->db->rollbackTrans();
      die(json_encode([
        'success' => false,
        'message' => $base->getLang('Gagal '.$type.' Status Pulang'),
      ]));
    }

    $base->db->commitTrans();
    die(json_encode([
      'success' => true,
      'message' => $base->getLang('Berhasil '.$type.' Status Pulang'),
    ]));
  }

  private static function getDischargeList($base, $statusName, $keterangan, $isActive)
  {
    $filterQuery = [];
    $binding = [];

    if ($statusName) {
      $filterQuery[] = "lower(mds.status_name) ILIKE lower('%' || ? || '%')";
      $binding[] = $statusName;
    }

    if ($isActive) {
      $filterQuery[] = "mds.is_active = ?";
      $binding[] = $isActive;
    }

    if ($keterangan) {
      $filterQuery[] = "lower(mds.keterangan) ILIKE lower('%' || ? || '%')";
      $binding[] = $keterangan;
    }

    if ($filterQuery) {
      $filterQuery = "WHERE " . implode(' AND ', $filterQuery);
    } else {
      $filterQuery = '';
    }

    $query = "SELECT
                mds.mdsid, mds.status_name, mds.keterangan, mds.is_active, mds.modify_time,
                p.name_real as modified_by
              FROM mst_discharge_status mds
              LEFT JOIN person p ON p.pid = mds.modify_id
              $filterQuery
              ORDER BY mdsid";

    if ($filterQuery) {
      return $base->db->execute($query, $binding);
    }

    return $base->dbQuery($query);
  }

  private static function findDischargeStatus($base, $mdsid)
  {
    $query = "SELECT mds.mdsid, mds.status_name, mds.keterangan FROM mst_discharge_status mds WHERE mdsid = ?";

    return $base->db->execute($query, [$mdsid]);
  }

  private static function assignRowListDischargeStatus($base, $data, $tpl, $row)
  {
    $status = self::getActiveText($base, $data->fields['is_active']);
    $isActive = self::getActiveStyle($data->fields['is_active']);
    $actionButton = self::createActionButton($base, $data);

    $tpl->assignDynamic('row', [
      'NO' => $row,
      'STATUS_PULANG' => $data->fields['status_name'],
      'LAST_MODIFY' => self::formattedTimestamp($data->fields['modify_time']),
      'KETERANGAN' => $data->fields['keterangan'],
      'STATUS' => $status,
      'MODIFIED_BY' => $data->fields['modified_by'],
      'IS_ACTIVE' => $isActive,
      'AKSI' => $actionButton,
    ]);

    return $tpl;
  }

  private static function createDischargeStatus(&$base, $payload)
  {
    $query = "INSERT INTO mst_discharge_status(status_name, create_id, modify_id, keterangan) VALUES(?, ?, ?, ?)";
    
    return $base->db->execute($query, array_values($payload));
  }

  private static function editDischargeStatus(&$base, $payload)
  {
    $query = "UPDATE mst_discharge_status 
              SET
                status_name = ?,
                modify_time = ?,
                modify_id = ?,
                keterangan = ?
              WHERE mdsid = ?";

    return $base->db->execute($query, array_values($payload));
  }

  private static function toggleDischargeStatus(&$base, $payload)
  {
    $query = "UPDATE mst_discharge_status SET is_active = ? WHERE mdsid = ?";

    return $base->db->execute($query, array_values($payload));
  }

  protected static function createActionButton($base, $data)
  {
    $editButtonText = $base->getLang('Edit');
    $activationButtonText = self::getActiveText($base, $data->fields['is_active'], $flip=true);

    $editButton = '<button class="btn btn-primary btn-edit" data-mdsid="'.$data->fields['mdsid'].'">'.$editButtonText.'</button>';
    $activationButton = '<button class="btn btn-default btn-toggle" data-is-active="'.$data->fields['is_active'].'" data-mdsid="'.$data->fields['mdsid'].'" style="margin-left: 8px">'.$activationButtonText.'</button>';

    return $editButton . $activationButton;
  }

  protected static function getActiveText(&$base, $isActive, $flip=false)
  {
    $active = $base->getLang('Aktif');
    $inActive = $base->getLang('Non-Aktif');

    if ($flip) {
      return $isActive === 'f' ? $active : $inActive;
    }

    return $isActive === 'f' ? $inActive : $active;
  }

  protected static function formattedTimestamp($timestamp)
  {
    $unix_timestamp = strtotime($timestamp);
    return date('j F Y, H:i', $unix_timestamp);
  }

  protected static function getActiveStyle($isActive)
  {
    return $isActive === 'f' ? 'style="background-color: #f1c8c8;"' : '';
  }

  protected static function getToggleText(&$base, $toggle)
  {
    return $toggle === 't' ? $base->getLang('Mengaktifkan') : $base->getLang('Menonaktifkan');
  }
}