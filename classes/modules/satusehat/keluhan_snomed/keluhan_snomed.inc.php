<?php
// FT-249309-Melakukan_penambahan_master_data_keluhan_utama_snomed_CT[AI] START

/**
 * Master Data Keluhan Utama Snomed CT (SatuSehat -> Setup).
 * Data disimpan di mst_keluhan, dipakai autocomplete keluhan utama di SOAP/asesmen.
 */
class keluhan_snomed extends Modules
{
  var $tpl = '';
  var $modname = "keluhan_snomed";

  public function keluhan_snomed(&$base, $submenu = "")
  {
    if (!defined("BASE_LOADED")) {
      die("keluhan_snomed: base class not loaded");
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
    $submenu = $this->get_var("cmd", '', 'txt');

    if (method_exists($this, "sub_$submenu") && $submenu != "controller") {
      $func = "sub_$submenu";
      return $this->$func($base);
    }

    return $this->sub_index($base);
  }

  public function sub_index($base)
  {
    $is_excel = $this->get_var('mode', '', 'txt') == 'is_excel';

    if ($is_excel) {
      $tpl = $base->_get_tpl('satusehat_keluhan_snomed_exc.html');

      // shell cetak.php tidak memuat css aplikasi, jadi di-inline ke template
      $filename = $base->kcfg['basedir'] . "/images/style.css";
      $fd       = fopen($filename, "r");
      $css      = fread($fd, filesize($filename));
      fclose($fd);
      $tpl->assign('STYLE.CSS', $css);

      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=master_keluhan_snomed.xls');
    } else {
      $tpl = $base->_get_tpl('satusehat_keluhan_snomed.html');
    }

    $tpl->defineDynamicBlock('row');

    $display = $this->get_var('display', '', 'txt');
    $kode    = $this->get_var('kode', '', 'txt');

    $sql_where = "WHERE 1 = 1";
    if ($display != '') {
      $sql_where .= " AND upper(display) LIKE '%" . strtoupper($display) . "%'";
    }
    if ($kode != '') {
      $sql_where .= " AND code::text LIKE '%$kode%'";
    }

    $sql = "SELECT mkid, code, display, code_system, ket_keluhan, COALESCE(is_aktif, TRUE) AS is_aktif
            FROM mst_keluhan
            $sql_where
            ORDER BY display";

    if ($is_excel) {
      // excel mengambil seluruh hasil filter, bukan cuma satu halaman
      $rs = $base->dbQuery($sql);
      $no = 1;
    } else {
      $p_nav  = new TeraNavbar($base, 'row');
      $maxnum = $base->kcfg['maxnum'];
      $p_nav->show_page_num = false;
      $rs = $p_nav->Execute($sql, $maxnum, $maxnum);

      $page = $this->get_var('row', 0, 'int');
      $no   = ($page * $maxnum) + 1;

      $l     = '';
      $links = $p_nav->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++) {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT', $l);
    }

    if ($rs->EOF) {
      $tpl->assign('row', '<tr><td colspan="5">' . $base->getLang('Data tidak ditemukan') . '</td></tr>');
    } else {
      while (!$rs->EOF) {
        $aktif = $rs->fields['is_aktif'] == 't' || $rs->fields['is_aktif'] === true;

        $fungsi = '';
        if (!$is_excel) {
          $mkid   = $rs->fields['mkid'];
          $fungsi = '<input type="button" class="btn btn-default btn-edit" data-mkid="' . $mkid . '" value="' . $base->getLang('Edit') . '" />';
          if ($aktif) {
            $fungsi .= ' <input type="button" class="btn btn-danger btn-status" data-mkid="' . $mkid . '" data-aktif="f"'
                     . ' data-nama="' . htmlspecialchars($rs->fields['display']) . '" value="' . $base->getLang('Nonaktifkan') . '" />';
          } else {
            $fungsi .= ' <input type="button" class="btn btn-primary btn-status" data-mkid="' . $mkid . '" data-aktif="t"'
                     . ' data-nama="' . htmlspecialchars($rs->fields['display']) . '" value="' . $base->getLang('Aktifkan') . '" />';
          }
        }

        $tpl->assignDynamic('row', array(
          'VNO'      => $no++,
          'VKODE'    => $rs->fields['code'],
          'VDISPLAY' => $rs->fields['display'],
          'VKET'     => $rs->fields['ket_keluhan'],
          'VSTATUS'  => $aktif ? $base->getLang('Aktif') : $base->getLang('Non Aktif'),
          'VFUNGSI'  => $fungsi,
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }

    $tpl->assign(array(
      'VDISPLAY_CARI' => htmlspecialchars($display),
      'VKODE_CARI'    => htmlspecialchars($kode),
    ));

    $this->tpl = $tpl;
  }

  public function sub_create($base)
  {
    $tpl = $base->_get_tpl('satusehat_keluhan_snomed_form.html');

    $tpl->assign(array(
      'VJUDUL'       => $base->getLang('Tambah Keluhan Utama Snomed CT'),
      'VMKID'        => 0,
      'VKODE'        => '',
      'VCODE_SYSTEM' => 'http://snomed.info/sct',
      'VDISPLAY'     => '',
      'VKET'         => '',
      'VCHECKED'     => 'checked',
    ));

    $this->tpl = $tpl;
  }

  public function sub_edit($base)
  {
    $tpl  = $base->_get_tpl('satusehat_keluhan_snomed_form.html');
    $mkid = $this->get_var('mkid', 0, 'int');

    $rs = $base->dbQuery("SELECT mkid, code, display, code_system, ket_keluhan, COALESCE(is_aktif, TRUE) AS is_aktif
                          FROM mst_keluhan WHERE mkid = $mkid");

    if ($rs->EOF) {
      die($base->getLang('Data keluhan tidak ditemukan'));
    }

    $aktif = $rs->fields['is_aktif'] == 't' || $rs->fields['is_aktif'] === true;

    $tpl->assign(array(
      'VJUDUL'       => $base->getLang('Edit Keluhan Utama Snomed CT'),
      'VMKID'        => $rs->fields['mkid'],
      'VKODE'        => $rs->fields['code'],
      'VCODE_SYSTEM' => htmlspecialchars($rs->fields['code_system']),
      'VDISPLAY'     => htmlspecialchars($rs->fields['display']),
      'VKET'         => htmlspecialchars($rs->fields['ket_keluhan']),
      'VCHECKED'     => $aktif ? 'checked' : '',
    ));

    $this->tpl = $tpl;
  }

  public function sub_simpan($base)
  {
    header('Content-Type: application/json');

    $mkid        = $this->get_var('mkid', 0, 'int');
    $kode        = $this->get_var('kode', '', 'txt');
    $code_system = $this->get_var('code_system', '', 'txt');
    $display     = $this->get_var('display', '', 'txt');
    $ket_keluhan = $this->get_var('ket_keluhan', '', 'txt');
    $is_aktif    = $this->get_var('is_aktif', '', 'txt') == 't' ? 't' : 'f';

    // code bertipe numeric di mst_keluhan, kode snomed selalu angka
    if ($kode == '' || !is_numeric($kode)) {
      die(json_encode(array('status' => 'failed', 'message' => $base->getLang('Kode Terminologi harus diisi dengan angka'))));
    }
    if ($display == '') {
      die(json_encode(array('status' => 'failed', 'message' => $base->getLang('Display Terminologi harus diisi'))));
    }

    $kode_ada = $base->dbGetOne("SELECT mkid FROM mst_keluhan WHERE code = $kode AND mkid <> $mkid");
    if ($kode_ada) {
      die(json_encode(array('status' => 'failed', 'message' => $base->getLang('Kode Terminologi sudah terdaftar'))));
    }

    $record = array(
      'code'        => $kode,
      'display'     => $display,
      'code_system' => $code_system,
      'ket_keluhan' => $ket_keluhan,
      'is_aktif'    => $is_aktif,
    );

    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();

    if ($mkid == 0) {
      $rs   = $base->dbQuery("SELECT * FROM mst_keluhan WHERE 1 = 2");
      $sqli = $base->db->GetInsertSQL($rs, $record);
      $ok   = $base->dbQuery($sqli);
    } else {
      $rs   = $base->dbQuery("SELECT * FROM mst_keluhan WHERE mkid = $mkid");
      $sqlu = $base->db->GetUpdateSQL($rs, $record);
      $ok   = $sqlu ? $base->dbQuery($sqlu) : true;
    }

    if (!$ok) {
      $base->db->rollBackTrans();
      $base->kcfg['soft_error'] = false;
      die(json_encode(array('status' => 'failed', 'message' => $base->getLang('Data gagal disimpan'))));
    }

    $base->db->commitTrans();
    $base->kcfg['soft_error'] = false;

    die(json_encode(array('status' => 'ok', 'message' => $base->getLang('Data berhasil disimpan'))));
  }

  public function sub_set_status($base)
  {
    header('Content-Type: application/json');

    $mkid     = $this->get_var('mkid', 0, 'int');
    $is_aktif = $this->get_var('is_aktif', '', 'txt') == 't' ? 't' : 'f';

    $rs = $base->dbQuery("SELECT * FROM mst_keluhan WHERE mkid = $mkid");
    if ($rs->EOF) {
      die(json_encode(array('status' => 'failed', 'message' => $base->getLang('Data keluhan tidak ditemukan'))));
    }

    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();

    $sqlu = $base->db->GetUpdateSQL($rs, array('is_aktif' => $is_aktif));
    $ok   = $sqlu ? $base->dbQuery($sqlu) : true;

    if (!$ok) {
      $base->db->rollBackTrans();
      $base->kcfg['soft_error'] = false;
      die(json_encode(array('status' => 'failed', 'message' => $base->getLang('Status data gagal diubah'))));
    }

    $base->db->commitTrans();
    $base->kcfg['soft_error'] = false;

    die(json_encode(array('status' => 'ok', 'message' => $base->getLang('Status data berhasil diubah'))));
  }
}

// FT-249309-Melakukan_penambahan_master_data_keluhan_utama_snomed_CT[AI] END
