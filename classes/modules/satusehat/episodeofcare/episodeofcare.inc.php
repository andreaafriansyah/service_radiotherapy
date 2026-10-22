<?php

class EpisodeOfCare extends Modules
{
  var $tpl = '';
  var $modname = "episodeofcare";

  var $CONF_FILTER = 'satusehat_wln_eoc_filter_options';

  var $STATUS_ACTIVE = 0;
  var $STATUS_INACTIVE = 1;
  var $STATUS_DONE = 2;
  var $STATUS_CANCELLED = 3;
  var $STATUS_WAITLIST = 4;
  // BG-238784-Penyesuaian_EOC_di_site_POC[AI] START
  var $STATUS_PLANNED = 5;
  // BG-238784-Penyesuaian_EOC_di_site_POC[AI] END

  public function episodeofcare(&$base, $submenu = "")
  {
    if (!defined("BASE_LOADED")) {
      die("episodeofcare: base class not loaded");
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
  }

  public function get_next_noorder($base, $pid, $jenis) {
    // cari episode yang aktif
    $eocid = $base->dbGetOne("SELECT eocid
      FROM episodeofcare eoc
      WHERE eoc.pid = $pid
        AND eoc.jenis = $jenis
        AND eoc.status NOT IN ({$this->STATUS_DONE}, {$this->STATUS_CANCELLED})
      ORDER BY eoc.eocid DESC
      LIMIT 1"
    );

    if ($eocid) {
      $rs = $base->dbGetOne("SELECT COUNT(r) as next
        FROM regpatient r
        WHERE r.eocid = $eocid"
      );
      $result = (isset($rs) ? (int) $rs : 0);
    } else {
      $eocid = $this->create_episodeofcare($base, $pid, $jenis);
      $result = 0;
    }

    return (object) ["eocid" => $eocid, "next" => $result + 1];
  }

  public function get_episodeofcare_types($base, $code = '') {
    $sql = "SELECT mteoc.* FROM mst_type_episodeofcare mteoc
      WHERE TRUE ";

    if (!empty($code))
      $sql .= "AND mteoc.code = $code";

    $result = $base->dbQuery($sql)->GetArray();

    if (!empty($result) && count($result) > 0) {
      $result = array_map(function($item) {
        return array_filter($item, function($k) {return !is_int($k);}, ARRAY_FILTER_USE_KEY);
      }, $result);
    }

    return $result;
  }

  public function get_active_episodeofcare($base, $pid, $jenis) {
    $sql = "SELECT eoc.*
      FROM episodeofcare eoc
      WHERE eoc.pid = $pid
        AND eoc.jenis = $jenis
        AND eoc.status = 0
      ORDER BY eoc.eocid DESC
      LIMIT 1";
    $rs = $base->dbQuery($sql)->GetArray(0);
    return $rs;
  }

  public function create_episodeofcare($base, $pid, $jenis) {
    $sql = "INSERT INTO episodeofcare (pid, jenis, status)
      VALUES ($pid, $jenis, 0)
      RETURNING eocid";
    $eocid = $base->dbGetOne($sql);

    $base->dbQuery("INSERT INTO episodeofcare_log (eocid, status, message)
      VALUES ($eocid, 0, 'initial')");

    return $eocid;
  }

  public function sub_get_episodeofcare_types($base) {
    $did = $this->get_var("did", 0 , "int");
    header("Content-Type: application/json");

    $confname = $this->CONF_FILTER;
    $conf = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = '$confname'");
    if (empty($conf) || $conf == 'f') {
      $mteoc = $this->resultset_remove_number_index(
        $base->dbQuery("SELECT mteoc.* FROM mst_type_episodeofcare mteoc"));

      exit(json_encode([
        "status" => "ok",
        "data" => $mteoc
      ]));
    }

    // BG-238784-Penyesuaian_EOC_di_site_POC[AI] START
    // mapping department -> jenis EOC langsung lewat department_episodeofcare
    // (dulu lewat mst_type_dept.mteocid/is_merged + mst_subtype_dept)
    $rs = $this->resultset_remove_number_index($base->dbQuery("
      SELECT mte.*
      FROM department_episodeofcare deo
        INNER JOIN mst_type_episodeofcare mte ON mte.mteocid = deo.mteocid
      WHERE deo.did = $did
    "));

    if (empty($rs)) {
      exit(json_encode([
        "status"  => "error",
        "message" => "poli tidak bisa memulai episode perawatan"
      ]));
    }

    exit(json_encode([
      "status" => "ok",
      "data" => $rs
    ]));
    // BG-238784-Penyesuaian_EOC_di_site_POC[AI] END
  }

  public function sub_get_active_episodeofcare($base) {
    $regpid = $this->get_var("regpid", 0, "int");

    $result = $base->dbQuery("
      SELECT
        rp.current_dept_nr AS did,
        rp.eocid,
        rp.eocno,
        eoc.jenis,
        mteoc.display,
        p.name_real,
        format_rm(p.pid) AS no_rm,
        DATE_PART('year', AGE(p.date_birth)) AS usia
      FROM regpatient rp
        INNER JOIN person p ON p.pid = rp.pid
        /* BG-238784-Penyesuaian_EOC_di_site_POC[AI] START */
        /* filter status eoc ditaruh di ON, bukan WHERE, biar row pasien
           tetap balik walau episode terakhir udah closed/cancelled */
        LEFT JOIN episodeofcare eoc ON eoc.eocid = rp.eocid
          AND eoc.status NOT IN ({$this->STATUS_DONE}, {$this->STATUS_CANCELLED})
        /* BG-238784-Penyesuaian_EOC_di_site_POC[AI] END */
        LEFT JOIN mst_type_episodeofcare mteoc ON mteoc.mteocid = eoc.jenis
      WHERE rp.regpid = $regpid
    ")->GetArray();
    $rs = !empty($result) ? $result[0] : [];

    $patient = [
      "name"  => $rs["name_real"] ?: "",
      "no_rm" => $rs["no_rm"] ?: "",
      "usia"  => $rs["usia"] !== null ? (int) $rs["usia"] : null,
    ];

    header("Content-Type: application/json");
    if (empty($rs["eocid"])) {
      exit(json_encode([
        "status"  => "ok",
        "did"     => $rs["did"],
        "patient" => $patient,
        "message" => "kunjungan tidak termasuk kedalam episodeofcare"
      ]));
    }
    else {
      exit(json_encode([
        "status"  => "ok",
        "did"     => $rs["did"],
        "patient" => $patient,
        "data"    => [
          "eocid"   => $rs["eocid"],
          "no"      => $rs["eocno"],
          "jenis"   => $rs["jenis"],
          "display" => $rs["display"],
        ]
      ]));
    }
  }

  public function sub_save_episodeofcare($base) {
    $regpid = $this->get_var("regpid", 0, "int");
    $jenis  = $this->get_var("jenis", 0, "int");

    header("Content-Type: application/json");

    if (!$jenis) {
      exit(json_encode(["status" => "error", "message" => "Jenis episode perawatan tidak valid"]));
    }

    $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
    if (!$pid) {
      exit(json_encode(["status" => "error", "message" => "Kunjungan tidak ditemukan"]));
    }

    $eoc = $this->get_next_noorder($base, $pid, $jenis);
    $base->dbQuery("UPDATE regpatient SET eocid = {$eoc->eocid}, eocno = {$eoc->next} WHERE regpid = $regpid");
    $base->dbQuery("INSERT INTO episodeofcare_log (eocid, regpid, message) VALUES ({$eoc->eocid}, $regpid, 'penambahan kunjungan kedalam series')");

    exit(json_encode(["status" => "ok", "success" => true]));
  }

  public function sub_get_episodeofcare_visits($base) {
    $regpid = $this->get_var("regpid", 0, "int");
    $jenis  = $this->get_var("jenis", 0, "int");
    $pid    = $this->get_var("pid", 0, "int");

    header("Content-Type: application/json");

    if ((!$regpid && !$pid) || !$jenis) {
      exit(json_encode(["status" => "ok", "data" => []]));
    }

    $pid_condition = $pid
      ? "eoc.pid = $pid"
      : "eoc.pid = (SELECT pid FROM regpatient WHERE regpid = $regpid)";

    $rs = $this->resultset_remove_number_index($base->dbQuery("
      SELECT
        rp.eocno,
        TO_CHAR(rp.reg_date, 'DD/MM/YYYY HH24:MI') AS tgl_kunjungan,
        rp.regpid,
        rp.pid,
        rp.no_reg,
        dok.name_real AS nama_dokter,
        mteoc.display AS jenis_eoc,
        rp.is_discharged
      FROM regpatient rp
        INNER JOIN episodeofcare eoc ON eoc.eocid = rp.eocid
        INNER JOIN mst_type_episodeofcare mteoc ON mteoc.mteocid = eoc.jenis
        LEFT JOIN person dok ON dok.pid = rp.doctor_id
      WHERE {$pid_condition}
        AND eoc.jenis = $jenis
        AND eoc.status NOT IN ({$this->STATUS_DONE}, {$this->STATUS_CANCELLED})
      ORDER BY rp.eocno ASC
    "));

    exit(json_encode(["status" => "ok", "data" => $rs]));
  }

  // BG-238784-Penyesuaian_EOC_di_site_POC[AI] START
  // histori sekarang tampilin semua episode pasien (semua jenis), gak dibatasi
  // ke jenis yg lagi dipilih di dropdown
  public function sub_get_episodeofcare_timeline($base) {
    $regpid = $this->get_var("regpid", 0, "int");

    header("Content-Type: application/json");

    if (!$regpid) {
      exit(json_encode(["status" => "ok", "data" => []]));
    }

    $rs = $this->resultset_remove_number_index($base->dbQuery("
      SELECT
        eoc.eocid,
        eoc.status,
        eoc.jenis,
        mteoc.display AS jenis_display,
        TO_CHAR(eoc.create_at, 'DD/MM/YYYY HH24:MI') AS create_at
      FROM episodeofcare eoc
        LEFT JOIN mst_type_episodeofcare mteoc ON mteoc.mteocid = eoc.jenis
      WHERE eoc.pid = (SELECT pid FROM regpatient WHERE regpid = $regpid)
      ORDER BY eoc.create_at DESC
    "));

    exit(json_encode(["status" => "ok", "data" => $rs]));
  }
  // BG-238784-Penyesuaian_EOC_di_site_POC[AI] END

  public function sub_get_episodeofcare_log($base) {
    $eocid = $this->get_var("eocid", 0, "int");

    header("Content-Type: application/json");

    if (!$eocid) {
      exit(json_encode(["status" => "ok", "data" => []]));
    }

    $rs = $this->resultset_remove_number_index($base->dbQuery("
      SELECT
        rp.eocno,
        rp.regpid,
        rp.pid,
        rp.no_reg,
        TO_CHAR(rp.reg_date, 'DD/MM/YYYY HH24:MI') AS tgl_kunjungan,
        dok.name_real AS nama_dokter,
        rp.is_discharged
      FROM regpatient rp
        LEFT JOIN person dok ON dok.pid = rp.doctor_id
      WHERE rp.eocid = $eocid
      ORDER BY rp.eocno ASC
    "));

    exit(json_encode(["status" => "ok", "data" => $rs]));
  }

  // FT-234448-Melakukan_penyesuaian_terhadap_EOC[AI] START
  public function sub_close_episodeofcare($base) {
    $regpid = $this->get_var("regpid", 0, "int");

    header("Content-Type: application/json");

    // PF-231616-Penyesuaian_fitur_Implementasi_EOC[AI] START
    // eocid dikirim langsung dari laporan monitoring; kalau kosong baru
    // diturunkan dari regpid (pemanggilan lama dari nurse worklist)
    $eocid = $this->get_var("eocid", 0, "int");
    if (!$eocid && $regpid) {
      $eocid = $base->dbGetOne("SELECT eocid FROM regpatient WHERE regpid = $regpid");
    }
    if (!$eocid) {
      exit(json_encode(["status" => "error", "message" => "Kunjungan tidak termasuk episode perawatan"]));
    }

    // status penutup hanya boleh done atau cancelled, default done
    $status = $this->get_var("status", $this->STATUS_DONE, "int");
    if ($status != $this->STATUS_DONE && $status != $this->STATUS_CANCELLED) {
      exit(json_encode(["status" => "error", "message" => "Status penutup episode tidak valid"]));
    }

    $alasan  = trim($this->get_var("alasan", '', "txt"));
    if (!empty($alasan)) {
      $message = $alasan;
    } else {
      $message = $status == $this->STATUS_CANCELLED ? 'episode dibatalkan' : 'episode ditutup/selesai';
    }

    $updated = $base->dbGetOne("UPDATE episodeofcare
        SET status = $status,
            is_sync = false,
            update_at = now(),
            closed_at = now()
      WHERE eocid = $eocid
        AND status IN ({$this->STATUS_ACTIVE}, {$this->STATUS_INACTIVE}, {$this->STATUS_WAITLIST}, {$this->STATUS_PLANNED})
      RETURNING eocid
    ");

    if (!$updated) {
      exit(json_encode(["status" => "error", "message" => "Episode sudah ditutup/dibatalkan sebelumnya"]));
    }

    $log_regpid = $regpid ? $regpid : "NULL";
    $base->dbQuery("INSERT INTO episodeofcare_log (eocid, regpid, status, message)
      VALUES ($eocid, $log_regpid, $status, '$message')");
    // PF-231616-Penyesuaian_fitur_Implementasi_EOC[AI] END

    exit(json_encode(["status" => "ok", "success" => true]));
  }
  // FT-234448-Melakukan_penyesuaian_terhadap_EOC[AI] END

  public function sub_remove_episodeofcare($base) {
    $regpid = $this->get_var("regpid", 0, "int");

    header("Content-Type: application/json");

    $eocid = $base->dbGetOne("SELECT eocid FROM regpatient WHERE regpid = $regpid");
    $base->dbQuery("UPDATE regpatient SET eocid = NULL, eocno = NULL WHERE regpid = $regpid");

    if ($eocid) {
      $remaining = $base->dbGetOne("SELECT COUNT(*) FROM regpatient WHERE eocid = $eocid");

      if ((int) $remaining === 0) {
        $eoc_sended = $base->dbGetOne("SELECT EXISTS (
          SELECT 1
          FROM episodeofcare
          WHERE eocid = $eocid
            AND satusehat_id IS NOT NULL
        )") == 't';

        if (!$eoc_sended) {
          $base->dbQuery("DELETE FROM episodeofcare_log WHERE eocid = $eocid");
          $base->dbQuery("DELETE FROM episodeofcare WHERE eocid = $eocid");
        }
      }
    }

    exit(json_encode(["status" => "ok", "success" => true]));
  }

  // PF-231616-Penyesuaian_fitur_Implementasi_EOC[AI] START
  /** label + warna latar per status episodeofcare */
  public function get_status_monitor() {
    return array(
      $this->STATUS_ACTIVE    => array('Active',    '#d9ead3'),
      $this->STATUS_INACTIVE  => array('On Hold',   '#fff2cc'),
      $this->STATUS_DONE      => array('Finished',  '#efefef'),
      $this->STATUS_CANCELLED => array('Cancelled', '#efefef'),
      $this->STATUS_WAITLIST  => array('Waitlist',  '#fff2cc'),
      // BG-238784-Penyesuaian_EOC_di_site_POC[AI] START
      $this->STATUS_PLANNED   => array('Planned',   '#cfe2ff'),
      // BG-238784-Penyesuaian_EOC_di_site_POC[AI] END
    );
  }

  public function sub_monitors($base) {
    $mode     = $this->get_var('mode', '', 'txt');
    $is_excel = $mode == 'is_excel';
    $is_print = $mode == 'is_print';

    if ($is_excel || $is_print) {
      $tpl = $base->_get_tpl('satusehat_episodeofcare_report_exc.html');

      // shell cetak.php tidak memuat css aplikasi, jadi di-inline ke template
      $filename = $base->kcfg['basedir'] . "/images/style.css";
      $fd       = fopen($filename, "r");
      $css      = fread($fd, filesize($filename));
      fclose($fd);
      $tpl->assign('STYLE.CSS', $css);

      if ($is_excel) {
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=laporan_monitoring_eoc.xls');

        // tombol Cetak/Tutup hanya relevan di mode cetak, dikosongkan untuk excel
        $tpl->defineDynamicBlock(array('XLSHIDE'));
        $tpl->assign('XLSHIDE', '');
      }
    } else {
      $tpl = $base->_get_tpl('satusehat_episodeofcare_report.html');
    }
    $tpl->defineDynamicBlock(array('row'));

    $tgl1   = $this->get_var('tgl1', date('01-m-Y'), 'txt');
    $tgl2   = $this->get_var('tgl2', date('d-m-Y'), 'txt');
    $jenis  = $this->get_var('jenis', 0, 'int');
    $status = $this->get_var('status', '', 'txt');
    $norm   = trim($this->get_var('norm', '', 'txt'));
    $nama   = trim($this->get_var('nama', '', 'txt'));
    $pid    = intval(preg_replace('/\D/', '', $norm));

    $doTampil    = $this->get_var('tampil_button');
    $status_map  = $this->get_status_monitor();

    $rs_jenis = $base->dbQuery("SELECT mteoc.display, mteoc.mteocid
      FROM mst_type_episodeofcare mteoc
      ORDER BY mteoc.display");
    $cb_jenis = $rs_jenis->getMenu2('jenis', $jenis, true, false, 0, 'class="textbox" id="jenis"');

    $opt_status = '<option value="">&nbsp;</option>';
    foreach ($status_map as $skey => $sval) {
      $sel = ($status !== '' && $status == $skey) ? ' selected' : '';
      $opt_status .= '<option value="' . $skey . '"' . $sel . '>' . $sval[0] . '</option>';
    }

    $tpl->assign(array(
      'TITLE'     => $base->getLang('Laporan Monitoring Episode of Care'),
      'tgl1'      => $tgl1,
      'tgl2'      => $tgl2,
      'norm'      => $norm,
      'nama'      => $nama,
      'CBJENIS'   => $cb_jenis,
      'CBSTATUS'  => '<select name="status" id="status" class="textbox">' . $opt_status . '</select>',
      'PERIODE'   => "$tgl1 s/d $tgl2",
    ));

    // halaman pertama dibuka: jangan jalankan query beneran
    // if (!$doTampil) {
    //   $addSQL = " AND 1=2";
    // } else {
    // }
    $addSQL = " AND date(eoc.create_at) BETWEEN date('$tgl1') AND date('$tgl2')";
    if ($pid)            $addSQL .= " AND eoc.pid = $pid";
    if ($nama)           $addSQL .= " AND p.name_real ILIKE '%$nama%'";
    if ($jenis)          $addSQL .= " AND eoc.jenis = $jenis";
    if ($status !== '')  $addSQL .= " AND eoc.status = " . intval($status);

    $from = "FROM episodeofcare eoc
        INNER JOIN person p ON p.pid = eoc.pid
        LEFT JOIN mst_type_episodeofcare mteoc ON mteoc.mteocid = eoc.jenis
      WHERE TRUE
        $addSQL";

    // ringkasan dihitung sekali lewat satu query agregat
    // BG-238784-Penyesuaian_EOC_di_site_POC[AI] START
    // card Waitlist (mewakili status onhold/planned/waitlist) dihilangkan dari ringkasan
    $sum = $base->dbQuery("SELECT COUNT(*) AS total,
        COUNT(*) FILTER (WHERE eoc.status = {$this->STATUS_ACTIVE})   AS n_active,
        COUNT(*) FILTER (WHERE eoc.status = {$this->STATUS_DONE})     AS n_finished,
        COUNT(*) FILTER (WHERE eoc.status NOT IN ({$this->STATUS_DONE}, {$this->STATUS_CANCELLED})
                           AND eoc.expire_at IS NOT NULL
                           AND eoc.expire_at < CURRENT_DATE)          AS n_terlambat
      $from");

    $tpl->assign(array(
      'TOTAL'     => (int) $sum->fields['total'],
      'ACTIVE'    => (int) $sum->fields['n_active'],
      'FINISHED'  => (int) $sum->fields['n_finished'],
      'TERLAMBAT' => (int) $sum->fields['n_terlambat'],
    ));
    // BG-238784-Penyesuaian_EOC_di_site_POC[AI] END

    $sql = "SELECT eoc.eocid,
        eoc.status,
        eoc.create_at::date AS tgl_mulai,
        eoc.expire_at,
        mteoc.display AS jenis,
        p.pid,
        p.name_real,
        format_rm(p.pid) AS no_rm,
        COALESCE(p.ihs_pasien, '') AS ihs,
        CASE WHEN eoc.status IN ({$this->STATUS_DONE}, {$this->STATUS_CANCELLED}) THEN NULL
             ELSE CURRENT_DATE - eoc.create_at::date END AS durasi_hari
      $from
      ORDER BY eoc.create_at DESC, eoc.eocid DESC";

    if ($is_excel || $is_print) {
      // export/cetak ambil seluruh hasil filter, bukan cuma satu halaman
      $rs = $base->dbQuery($sql);
      $no = 1;
    } else {
      $p_nav  = New TeraNavbar($base, 'row');
      $maxnum = $base->kcfg['maxnum'];
      $p_nav->show_page_num = false;
      $rs = $p_nav->Execute($sql, $maxnum, $maxnum);

      $page   = $this->get_var('row', 0, 'int');
      $no     = ($page * $maxnum) + 1;

      $l     = '';
      $links = $p_nav->getlinks("all", "on");
      if (count($links) > 0) {
        for ($y = 0; $y < count($links); $y++) $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT', $l);
    }

    $today = date('Y-m-d');

    if ($rs->EOF) {
      $tpl->assign("row", '<tr><td colspan="10">Tidak ada data</td></tr>');
    } else {
      while (!$rs->EOF) {
        $st        = (int) $rs->fields['status'];
        $is_closed = $st == $this->STATUS_DONE || $st == $this->STATUS_CANCELLED;
        $expire_at = $rs->fields['expire_at'];
        $is_lewat  = !empty($expire_at) && $expire_at < $today;
  
        if ($is_closed) {
          $kepatuhan    = 'Selesai';
          $kepatuhan_bg = '#efefef';
        } elseif ($is_lewat) {
          $kepatuhan    = 'Terlambat';
          $kepatuhan_bg = '#f4cccc';
        } else {
          $kepatuhan    = 'OK';
          $kepatuhan_bg = '#d9ead3';
        }
  
        // boleh ditutup kalau belum selesai dan sudah lewat batas / memang tanpa batas
        // $can_close = !$is_closed && (empty($expire_at) || $is_lewat);
  
        $tpl->assignDynamic('row', array(
          'no'            => $no++,
          'eocid'         => $rs->fields['eocid'],
          'jenis'         => $rs->fields['jenis'] ? $rs->fields['jenis'] : '-',
          'name_real'     => $rs->fields['name_real'],
          'no_rm'         => $rs->fields['no_rm'],
          'ihs'           => $rs->fields['ihs'] ? $rs->fields['ihs'] : '-',
          'status_label'  => $status_map[$st][0],
          'status_bg'     => $status_map[$st][1],
          'tgl_mulai'     => date('d-m-Y', strtotime($rs->fields['tgl_mulai'])),
          'durasi'        => $rs->fields['durasi_hari'] === null || $rs->fields['durasi_hari'] === '' ? '-' : $rs->fields['durasi_hari'] . ' hari',
          'expire_at'     => empty($expire_at) ? '-' : date('d-m-Y', strtotime($expire_at)),
          'kepatuhan'     => $kepatuhan,
          'kepatuhan_bg'  => $kepatuhan_bg,
          'aksi_class'    => !$is_closed ? 'eoc-close' : 'eoc-close-off',
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }

    $this->tpl = $tpl;
  }
  // PF-231616-Penyesuaian_fitur_Implementasi_EOC[AI] END

  // BG-238784-Penyesuaian_EOC_di_site_POC[AI] START
  /**
   * daftar registrasi (kunjungan) milik pasien pemilik EOC ini yang belum/berbeda EOC (`data`,
   * kandidat utk ditambahkan — dibatasi hanya kunjungan di poli yang memang bisa memulai EOC
   * dengan jenis yang sama, pakai mapping department_episodeofcare sama seperti
   * sub_get_episodeofcare_types), plus registrasi yang sudah tergabung di eocid ini (`existing`)
   */
  public function sub_get_unlinked_registrasi($base) {
    $eocid = $this->get_var("eocid", 0, "int");

    header("Content-Type: application/json");

    if (!$eocid) {
      exit(json_encode(["status" => "ok", "data" => []]));
    }

    $rs_eoc = $base->dbQuery("SELECT pid, jenis FROM episodeofcare WHERE eocid = $eocid");
    if ($rs_eoc->EOF) {
      exit(json_encode(["status" => "error", "message" => "Episode tidak ditemukan"]));
    }
    $pid   = $rs_eoc->fields['pid'];
    $jenis = $rs_eoc->fields['jenis'];

    $rs = $this->resultset_remove_number_index($base->dbQuery("
      SELECT
        rp.regpid,
        rp.no_reg,
        TO_CHAR(rp.reg_date, 'DD/MM/YYYY HH24:MI') AS tgl_kunjungan,
        d.name_short AS nama_poli,
        dok.name_real AS nama_dokter
      FROM regpatient rp
        INNER JOIN department d ON d.did = rp.current_dept_nr
        LEFT JOIN person dok ON dok.pid = rp.doctor_id
      WHERE rp.pid = $pid
        AND (rp.eocid IS NULL OR rp.eocid != $eocid)
        AND rp.current_dept_nr IN (
          SELECT deo.did FROM department_episodeofcare deo WHERE deo.mteocid = $jenis
        )
      ORDER BY rp.reg_date ASC
    "));

    // registrasi yang sudah tergabung di episode ini — ditampilkan sebagai
    // referensi (read-only) di dialog "Tambah Registrasi" biar kelihatan urutannya
    $existing = $this->resultset_remove_number_index($base->dbQuery("
      SELECT
        rp.regpid,
        rp.eocno,
        rp.no_reg,
        TO_CHAR(rp.reg_date, 'DD/MM/YYYY HH24:MI') AS tgl_kunjungan,
        d.name_short AS nama_poli,
        dok.name_real AS nama_dokter
      FROM regpatient rp
        LEFT JOIN department d ON d.did = rp.current_dept_nr
        LEFT JOIN person dok ON dok.pid = rp.doctor_id
      WHERE rp.eocid = $eocid
      ORDER BY rp.eocno ASC
    "));

    exit(json_encode(["status" => "ok", "data" => $rs, "existing" => $existing]));
  }

  /** tambahkan satu/lebih registrasi ke sebuah episode, lalu urutkan ulang eocno seluruh anggota berdasarkan tgl kunjungan */
  public function sub_add_registrasi_episodeofcare($base) {
    $eocid      = $this->get_var("eocid", 0, "int");
    $regpid_str = $this->get_var("regpid", "", "txt");

    header("Content-Type: application/json");

    $regpids = array_values(array_unique(array_filter(array_map('intval', explode(',', $regpid_str)))));

    if (!$eocid || empty($regpids)) {
      exit(json_encode(["status" => "error", "message" => "Pilih minimal satu registrasi"]));
    }

    $pid = $base->dbGetOne("SELECT pid FROM episodeofcare WHERE eocid = $eocid");
    if (!$pid) {
      exit(json_encode(["status" => "error", "message" => "Episode tidak ditemukan"]));
    }

    $regpid_list = implode(',', $regpids);
    $valid_count = (int) $base->dbGetOne("SELECT COUNT(*) FROM regpatient WHERE pid = $pid AND regpid IN ($regpid_list)");
    if ($valid_count !== count($regpids)) {
      exit(json_encode(["status" => "error", "message" => "Registrasi yang dipilih tidak sesuai dengan pasien episode ini"]));
    }

    $base->db->BeginTrans();

    // eocno lama (kalau ada, dari episode sebelumnya) ikut di-NULL-kan supaya
    // tidak bentrok "unq_eocid_eocno" dgn anggota eocid tujuan — sama seperti
    // pola sub_remove_episodeofcare() yg selalu nulkan eocid+eocno bareng
    $ret = $base->array_execute(array(
      "UPDATE regpatient SET eocid = $eocid, eocno = NULL WHERE regpid IN ($regpid_list)"
    ));

    if ($ret == '') {
      // urutkan ulang eocno seluruh anggota episode berdasarkan tanggal kunjungan,
      // supaya registrasi yang ditambah belakangan tetap masuk di posisi yang benar
      $members = $base->dbQuery("SELECT regpid
        FROM regpatient
        WHERE eocid = $eocid
        ORDER BY reg_date ASC, regpid ASC")->GetArray();

      // "unq_eocid_eocno" tidak deferrable, jadi renumber satu-satu langsung ke
      // nilai final bisa bentrok kalau urutan baru menggeser posisi (nilai yang
      // mau dipakai masih dipegang baris lain yg belum ke-update). Staging dulu
      // ke rentang negatif (dijamin tidak pernah dipakai) baru assign final.
      $reseq_sql = array();
      $no = 1;
      foreach ($members as $member) {
        $reseq_sql[] = "UPDATE regpatient SET eocno = -{$no} WHERE regpid = {$member['regpid']}";
        $no++;
      }
      $no = 1;
      foreach ($members as $member) {
        $reseq_sql[] = "UPDATE regpatient SET eocno = {$no} WHERE regpid = {$member['regpid']}";
        $no++;
      }
      $ret = $base->array_execute($reseq_sql);
    }

    if ($ret != '') {
      $base->db->rollbackTrans();
      exit(json_encode(["status" => "error", "message" => "Gagal menambahkan registrasi"]));
    }

    foreach ($regpids as $regpid) {
      $base->dbQuery("INSERT INTO episodeofcare_log (eocid, regpid, message)
        VALUES ($eocid, $regpid, 'penambahan registrasi ke episode (manual) & pengurutan ulang eocno')");
    }

    $base->db->commitTrans();
    exit(json_encode(["status" => "ok", "success" => true]));
  }
  // BG-238784-Penyesuaian_EOC_di_site_POC[AI] END
}