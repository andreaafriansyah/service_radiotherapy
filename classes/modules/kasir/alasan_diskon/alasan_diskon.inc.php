<?php
// FT-229176-TC91882-Mapping_Discount[AI] START
loadClass('navbar.teranavbar');
loadClass('dateparse');

class alasan_diskon extends Modules
{
  var $tpl = "";
  var $modname = "alasan_diskon";
  var $page_msg = "";

  public function alasan_diskon(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("alasan_diskon: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("alasan_diskon: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  public function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd', '', 'string');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_list_alasan_diskon($base);
  }/*}}}*/

  public function sub_list_alasan_diskon($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('list_alasan_diskon.html');
    $tpl->defineDynamicBlock('row');

    $sql = "SELECT * FROM alasan_diskon ORDER BY alasan";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF) {
      $tpl->assign('row',"<tr><td colspan='3' style='text-align:center;color:red;'>Tidak ada data ditemukan...</td></tr>");
    }

    while (!$rs->EOF) {
      $tpl->assignDynamic('row', array(
        'ADID' => $rs->fields['adid'],
        'ALASAN' => $rs->fields['alasan'],
        'IS_ACTIVE_CLASS' => $rs->fields['is_active'] == 't' ? 'status-aktif' : 'status-nonaktif',
        'STATUS_LABEL' => $rs->fields['is_active'] == 't' ? 'Aktif' : 'Non-Aktif',
      ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
    }

    $this->tpl = $tpl;
  } /*}}}*/

  public function sub_alasan_diskon_act($base) /*{{{*/
  {
    $act = $this->get_var('act', '', 'string');
    $adid = $this->get_var('adid', '', 'int');
    $alasan = $this->get_var('alasan', '', 'string');
    $base->db->BeginTrans();

    if ($act === 'delete') {
      $ok = $base->dbQuery("DELETE FROM alasan_diskon WHERE adid = $adid");
      $msg = 'Hapus data berhasil';
    } else if ($act === 'toggle_active') {
      $ok = $base->dbQuery("UPDATE alasan_diskon SET is_active = NOT is_active, modify_id = {$this->S['userdata']->pid}, modify_time = now() WHERE adid = $adid");
      $msg = 'Ubah status berhasil';
    } else {
      $record['alasan'] = $alasan;

      $rs = $base->dbQuery("SELECT * FROM alasan_diskon WHERE alasan = '$alasan'");
      if ($rs->EOF) {
        $record['adid'] = $base->dbGetOne("SELECT nextval('alasan_diskon_adid_seq')");
        $record['is_active'] = 't';
        $record['create_id'] = $this->S['userdata']->pid;
        $record['create_time'] = 'now()';
        $sql = $base->db->GetInsertSQL($rs, $record);
      } else {
        $record['adid'] = $rs->fields['adid'];
        $record['modify_id'] = $this->S['userdata']->pid;
        $record['modify_time'] = 'now()';
        $sql = $base->db->GetUpdateSQL($rs, $record);
      }

      $ok = $base->dbQuery($sql);
      $msg = 'Simpan data berhasil';
    }

    if ($base->db->debug) {
      $base->db->RollbackTrans();
      die('DEBUG');
    } else if (!$ok) {
      $base->db->RollbackTrans();
      echo json_encode(array(
        'success' => false,
        'message' => '',
      ));
    } else {
      $base->db->CommitTrans();
      echo json_encode(array(
        'success' => true,
        'adid' => $record['adid'],
        'message' => $msg,
      ));
    }

    header('Content-Type: application/json; charset=utf-8');
    die();
  } /*}}}*/
}
// FT-229176-TC91882-Mapping_Discount[AI] END
