<?php

class Terminologi extends Modules
{
  public $tpl = "";

  public function terminologi(&$base, $submenu = "")
  {
    if (!defined("BASE_LOADED")) {
      die("patient: base class not loaded");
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
      return $this->$func($base);
    }

    return $this->sub_index($base);
  }

  public function sub_index($base)
  {
    $base->dbsetMode(ADODB_FETCH_ASSOC);
    $offset = $this->get_var('start', 0, 'int');
    $limit = $this->get_var('length', 10, 'int');

    $type = $this->get_var('type', '', 'txt');
    $module = $this->get_var('module', '', 'txt');
    $code = $this->get_var('code', '', 'txt');
    $code_system = $this->get_var('code_system', '', 'txt');
    $display = $this->get_var('display', '', 'txt');
    $desc = $this->get_var('desc', '', 'txt');
    $is_aktif = $this->get_var('is_aktif', '', 'txt'); // 'true', 'false', or ''

    $sql_where = "WHERE 1=1";

    if ($type)
      $sql_where .= " AND msh_type ILIKE '%$type%'";
    if ($module)
      $sql_where .= " AND msh_module ILIKE '%$module%'";
    if ($code)
      $sql_where .= " AND msh_code ILIKE '%$code%'";
    if ($code_system)
      $sql_where .= " AND msh_code_system ILIKE '%$code_system%'";
    if ($display)
      $sql_where .= " AND msh_display ILIKE '%$display%'";
    if ($desc)
      $sql_where .= " AND msh_desc ILIKE '%$desc%'";

    if ($is_aktif === 'true')
      $sql_where .= " AND is_aktif IS TRUE";
    else if ($is_aktif === 'false')
      $sql_where .= " AND is_aktif IS FALSE";

    $sql = "SELECT 
                mshid, msh_type, msh_module, msh_code, msh_code_system, 
                msh_display, msh_desc, is_aktif, create_id, modify_id
            FROM mst_snomed_hl7_global
            $sql_where
            ORDER BY msh_display ASC";

    $rs = $base->db->selectLimit($sql, $limit, $offset);
    $rc = $base->db->execute("SELECT COUNT(*) FROM ($sql) AS sub");

    die(json_encode([
      "draw" => $this->get_var('draw', 0, 'int'),
      "recordsTotal" => $rc->fields['count'],
      "recordsFiltered" => $rc->fields['count'],
      "data" => $rs->getAll()
    ]));
  }

  public function sub_edit($base)
  {
    $tpl = $base->_get_tpl('satusehat_terminologi_edit.html');
    $mshid = $this->get_var('mshid', 0, 'int');

    $terminologi = $base->dbQuery("SELECT * FROM mst_snomed_hl7_global WHERE mshid = {$mshid}");

    if ($terminologi->EOF) {
      die($this->response_error("Terminologi tidak ditemukan"));
    }

    $tpl->assign(array(
      'msh_type' => $base->dbquery("SELECT val, val FROM unnest(ARRAY['HL7', 'SNOMED-CT']) AS val;")->getMenu2('tipe', $terminologi->fields['msh_type'], true, false, 0, 'required'),
      'msh_module' => $terminologi->fields['msh_module'],
      'msh_code' => $terminologi->fields['msh_code'],
      'msh_code_system' => $terminologi->fields['msh_code_system'],
      'msh_display' => $terminologi->fields['msh_display'],
      'msh_desc' => $terminologi->fields['msh_desc'],
      'is_aktif' => $terminologi->fields['is_aktif'] == 't' ? 'checked' : '',
      'mshid' => $mshid,
    ));

    $this->tpl = &$tpl;
  }

  public function sub_create($base)
  {
    $tpl = $base->_get_tpl('satusehat_terminologi_create.html');

    $this->tpl = &$tpl;
  }

  public function sub_update($base)
  {
    $mshid = $this->get_var('mshid', 0, 'int');
    $msh_type = $this->get_var('tipe', '', 'txt');
    $msh_module = $this->get_var('modul', '', 'txt');
    $msh_code = $this->get_var('kode', '', 'txt');
    $msh_code_system = $this->get_var('kode_sistem', '', 'txt');
    $msh_display = $this->get_var('display', '', 'txt');
    $msh_desc = $this->get_var('deskripsi', '', 'txt');
    $is_aktif = $this->get_var('status_aktif', false, 'bool');

    $terminologi = $base->dbQuery("SELECT * FROM mst_snomed_hl7_global WHERE mshid = {$mshid}");
    if ($terminologi->EOF) {
      die($this->response_error("Terminologi tidak ditemukan"));
    }

    $updateData = array(
      'msh_type' => $msh_type,
      'msh_module' => $msh_module,
      'msh_code' => $msh_code,
      'msh_code_system' => $msh_code_system,
      'msh_display' => $msh_display,
      'msh_desc' => $msh_desc,
      'is_aktif' => $is_aktif ? 't' : 'f',
    );

    try {
      $updateQuery = $base->db->getUpdateSQL($terminologi, $updateData);
      if ($updateQuery) {
        $base->dbQuery($updateQuery);
        die($this->response_success("Terminologi berhasil diperbarui"));
      } else {
        die($this->response_error("Gagal memperbarui terminologi"));
      }
    } catch (Exception $e) {
      die($this->response_error("Error: " . $e->getMessage()));
    }
  }

  public function sub_store($base)
  {
    $msh_type = $this->get_var('tipe', '', 'txt');
    $msh_module = $this->get_var('modul', '', 'txt');
    $msh_code = $this->get_var('kode', '', 'txt');
    $msh_code_system = $this->get_var('kode_sistem', '', 'txt');
    $msh_display = $this->get_var('display', '', 'txt');
    $msh_desc = $this->get_var('deskripsi', '', 'txt');
    $is_aktif = $this->get_var('status_aktif', false, 'bool');

    try {
      $base->dbQuery("INSERT INTO mst_snomed_hl7_global (msh_type, msh_module, msh_code, msh_code_system, msh_display, msh_desc, is_aktif) 
                      VALUES ('$msh_type', '$msh_module', '$msh_code', '$msh_code_system', '$msh_display', '$msh_desc', " . ($is_aktif ? 'TRUE' : 'FALSE') . ")");
      die($this->response_success("Terminologi berhasil disimpan"));
    } catch (Exception $e) {
      die($this->response_error("Error: " . $e->getMessage()));
    }
  }

  public function sub_destroy($base)
  {
    $mshid = $this->get_var('mshid', 0, 'int');

    try {
      $base->dbQuery("DELETE FROM mst_snomed_hl7_global WHERE mshid = {$mshid}");
      die($this->response_success("Terminologi berhasil dihapus"));
    } catch (Exception $e) {
      die($this->response_error("Error: " . $e->getMessage()));
    }
  }
}