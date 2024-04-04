<?php
/**
  * @author nur.ihsan@teramedik.com
  * @2023
  * @taskid 112386: SRS0327 | Penambahan masterdata keterangan untuk biaya lain-lain kasir
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');

class keterangan_biaya_lainlain extends Modules
{
  var $tpl = "";
  var $modname = "keterangan_biaya_lainlain";
  var $page_msg = "";

  function keterangan_biaya_lainlain(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("keterangan_biaya_lainlain: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("keterangan_biaya_lainlain: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_list_keterangan_biaya_lainlain($base);
  }/*}}}*/

  function sub_list_keterangan_biaya_lainlain($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('list_keterangan_biaya_lainlain.html');
    $tpl->defineDynamicBlock('row');

    $sql = "SELECT * FROM keterangan_biaya_lainlain ORDER BY keterangan";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF) {
      $tpl->assign('row',"<tr><td colspan='2' style='text-align:center;color:red;'>Tidak ada data ditemukan...</td></tr>");
    }

    $no = 1;
    while (!$rs->EOF) {
      $tpl->assignDynamic('row', array(
        'KBLID' => $rs->fields['kblid'],
        'KETERANGAN' => $rs->fields['keterangan'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
    }

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_keterangan_biaya_lainlain_act($base) /*{{{*/
  {
    // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $act = $this->get_var('act');
    $kblid = $this->get_var('kblid');
    $keterangan = $this->get_var('keterangan');
    $base->db->BeginTrans();

    if ($act === 'delete') {
      $ok = $base->dbQuery("DELETE FROM keterangan_biaya_lainlain WHERE kblid = $kblid");
      $msg = 'Hapus data berhasil';
    } else {
      $record['keterangan'] = $keterangan;

      $rs = $base->dbQuery("SELECT * FROM keterangan_biaya_lainlain WHERE keterangan = '$keterangan'");
      if ($rs->EOF) {
        $record['kblid'] = $base->dbGetOne("SELECT nextval('keterangan_biaya_lainlain_kblid_seq')");
        $record['create_id'] = $this->S['userdata']->pid;
        $record['create_time'] = 'now()';
        $sql = $base->db->GetInsertSQL($rs, $record);
      } else {
        $record['kblid'] = $rs->fields['kblid'];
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
        'kblid' => $record['kblid'],
        'message' => $msg,
      ));
    }

    header('Content-Type: application/json; charset=utf-8');
    die();
  } /*}}}*/
}