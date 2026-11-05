<?php
class audit_trail extends modules
{
  var $tpl     = "";
  var $modname = "Audit Trail";

  function audit_trail(&$base, $submenu = "")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("audit_trail: base class not loaded");
    $this->modules();
    if (method_exists($this, "sub_$submenu")) {
      $func = "sub_$submenu";
      $this->$func($base);
    } else htmldie("audit_trail: no submenu '$submenu'");
    return $this;
  }/*}}}*/

  function sub_controller($base)/*{{{*/
  {
    if ($_SESSION['userdata']->pid != 1) {
      die('<script language="javascript">window.location.replace(\'?mod=noperm_new&' . MYSID . '\');</script>');
    }
    $cmd = $this->get_var('cmd');
    if ($cmd !== 'controller' && method_exists($this, "sub_$cmd")) {
      $func = "sub_$cmd";
      $this->$func($base);
    } else {
      $this->sub_list($base);
    }
  }/*}}}*/

  function _connect_readonly()/*{{{*/
  {
    if (!class_exists('Audit_Trail_Writer')) {
      $classFile = defined('KCFG_BASEDIR')
        ? rtrim(KCFG_BASEDIR, '/\\') . '/classes/audit/audit_trail.inc.php'
        : dirname(dirname(dirname(__DIR__))) . '/audit/audit_trail.inc.php';
      if (file_exists($classFile)) @require_once($classFile);
    }
    if (!class_exists('Audit_Trail_Writer')) return null;
    $dir = rtrim(KCFG_BASEDIR, '/\\') . '/audit_trail';
    if (!is_dir($dir)) return null;
    return Audit_Trail_Writer::_connect($dir);
  }/*}}}*/

  // Listing utama: filter tanggal/user/mod/cmd/search + pagination
  function sub_list($base)/*{{{*/
  {
    LoadClass("dateparse");

    $tpl = $base->_get_tpl('audit_trail_list.html');
    $tpl->defineDynamicBlock('row');

    $tgl1     = $this->get_var('tgl1', date('01-m-Y'), 'txt');
    $tgl2     = $this->get_var('tgl2', date('d-m-Y'), 'txt');
    $username = trim($this->get_var('username_filter'));
    $userPid  = trim($this->get_var('user_pid'));
    $mod      = trim($this->get_var('mod_filter'));
    $cmd      = trim($this->get_var('cmd_filter'));
    $search   = trim($this->get_var('search'));
    $page     = max(1, intval($this->get_var('page')));
    $perPage  = 50;

    $dateFrom = dateparse::iddate2isodate($tgl1);
    $dateTo   = dateparse::iddate2isodate($tgl2);

    $pdo = $this->_connect_readonly();

    $rows  = array();
    $total = 0;

    if ($pdo) {
      $where  = array();
      $params = array();

      if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $where[] = "ts >= :date_from";
        $params['date_from'] = $dateFrom . ' 00:00:00';
      }
      if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $where[] = "ts <= :date_to";
        $params['date_to'] = $dateTo . ' 23:59:59';
      }
      if ($username !== '') {
        $where[] = "(username LIKE :username OR real_name LIKE :real_name)";
        $params['username']  = '%' . $username . '%';
        $params['real_name'] = '%' . $username . '%';
      }
      if ($userPid !== '') {
        $where[] = "pid = :user_pid";
        $params['user_pid'] = intval($userPid);
      }
      if ($mod !== '') {
        $where[] = "mod LIKE :mod";
        $params['mod'] = '%' . $mod . '%';
      }
      if ($cmd !== '') {
        $where[] = "cmd LIKE :cmd";
        $params['cmd'] = '%' . $cmd . '%';
      }
      if ($search !== '') {
        $where[] = "(url LIKE :search1 OR payload LIKE :search2)";
        $params['search1'] = '%' . $search . '%';
        $params['search2'] = '%' . $search . '%';
      }

      $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

      $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM audit_trail $whereSql");
      $stmtCount->execute($params);
      $total = intval($stmtCount->fetchColumn());

      $offset = ($page - 1) * $perPage;
      $stmt = $pdo->prepare("SELECT * FROM audit_trail $whereSql ORDER BY ts DESC, id DESC LIMIT $perPage OFFSET $offset");
      $stmt->execute($params);
      $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($rows) {
      foreach ($rows as $r) {
        $payloadShort = mb_strimwidth((string)$r['payload'], 0, 80, '...');
        $displayName  = !empty($r['real_name']) ? $r['real_name'] : $r['username'];
        $status       = isset($r['status']) && $r['status'] !== '' ? $r['status'] : 'ok';
        $tpl->assignDynamic('row', array(
          'id'       => intval($r['id']),
          'ts'       => htmlspecialchars($r['ts'], ENT_QUOTES),
          'username' => $displayName !== '' ? htmlspecialchars($displayName, ENT_QUOTES) : '-',
          'ip'       => htmlspecialchars($r['ip'], ENT_QUOTES),
          'method'   => htmlspecialchars($r['method'], ENT_QUOTES),
          'mod'      => htmlspecialchars($r['mod'], ENT_QUOTES),
          'cmd'      => $r['cmd'] !== '' ? htmlspecialchars($r['cmd'], ENT_QUOTES) : '-',
          'status_class' => ($status === 'error') ? 'status-error' : 'status-ok',
          'status_label' => ($status === 'error') ? 'Error' : 'OK',
          'payload_short' => htmlspecialchars($payloadShort, ENT_QUOTES),
          'SID'      => MYSID,
        ));
        $tpl->parseConcatDynamic('row');
      }
    } else {
      $tpl->assign('row', '<tr><td colspan="9" class="empty-row">Tidak ada data audit trail yang sesuai filter.</td></tr>');
    }

    $qBase = '?mod=audit_trail&cmd=list'
      . '&tgl1=' . urlencode($tgl1)
      . '&tgl2=' . urlencode($tgl2)
      . '&username_filter=' . urlencode($username)
      . '&user_pid=' . urlencode($userPid)
      . '&mod_filter=' . urlencode($mod)
      . '&cmd_filter=' . urlencode($cmd)
      . '&search=' . urlencode($search)
      . '&' . MYSID;

    $prevPage = ($page > 1) ? '<a href="' . $qBase . '&page=' . ($page - 1) . '">&larr; Sebelumnya</a>' : '';
    $nextPage = (($page * $perPage) < $total) ? '<a href="' . $qBase . '&page=' . ($page + 1) . '">Selanjutnya &rarr;</a>' : '';
    $fromNum  = $total > 0 ? (($page - 1) * $perPage + 1) : 0;
    $toNum    = min($page * $perPage, $total);

    $tpl->assign(array(
      'vtgl1'         => htmlspecialchars($tgl1, ENT_QUOTES),
      'vtgl2'         => htmlspecialchars($tgl2, ENT_QUOTES),
      'username_filter' => htmlspecialchars($username, ENT_QUOTES),
      'user_pid'      => htmlspecialchars($userPid, ENT_QUOTES),
      'mod_filter'=> htmlspecialchars($mod, ENT_QUOTES),
      'cmd_filter'=> htmlspecialchars($cmd, ENT_QUOTES),
      'search'    => htmlspecialchars($search, ENT_QUOTES),
      'total'     => $total,
      'from_num'  => $fromNum,
      'to_num'    => $toNum,
      'page'      => $page,
      'prev_page' => $prevPage,
      'next_page' => $nextPage,
      'SID'       => MYSID,
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  // Detail 1 baris, termasuk payload penuh
  function sub_view($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('audit_trail_view.html');

    $id  = intval($this->get_var('id'));
    $row = null;
    $pdo = $this->_connect_readonly();

    if ($pdo && $id > 0) {
      $stmt = $pdo->prepare("SELECT * FROM audit_trail WHERE id = :id");
      $stmt->execute(array('id' => $id));
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$row) {
      $tpl->assign(array(
        'ts' => '-', 'login_id' => '-', 'username' => '-', 'real_name' => '-', 'pid' => '-', 'ip' => '-',
        'method' => '-', 'mod' => '-', 'cmd' => '-', 'url' => '-',
        'status_class' => 'status-ok', 'status_label' => '-',
        'payload_pretty' => 'Data tidak ditemukan.',
        'result_pretty'  => '-',
        'SID' => MYSID,
      ));
      $this->tpl = $tpl;
      return;
    }

    $payloadDecoded = json_decode((string)$row['payload'], true);
    $payloadPretty  = $payloadDecoded !== null
      ? json_encode($payloadDecoded, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
      : (string)$row['payload'];

    $resultRaw     = isset($row['result']) ? $row['result'] : null;
    $resultDecoded = $resultRaw !== null ? json_decode((string)$resultRaw, true) : null;
    $resultPretty  = $resultDecoded !== null
      ? json_encode($resultDecoded, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
      : '(tidak disimpan — response bukan JSON)';

    $status = isset($row['status']) && $row['status'] !== '' ? $row['status'] : 'ok';

    $tpl->assign(array(
      'ts'             => htmlspecialchars($row['ts'], ENT_QUOTES),
      'login_id'       => htmlspecialchars($row['login_id'], ENT_QUOTES),
      'username'       => $row['username'] !== '' ? htmlspecialchars($row['username'], ENT_QUOTES) : '-',
      'real_name'      => !empty($row['real_name']) ? htmlspecialchars($row['real_name'], ENT_QUOTES) : '-',
      'pid'            => intval($row['pid']),
      'ip'             => htmlspecialchars($row['ip'], ENT_QUOTES),
      'method'         => htmlspecialchars($row['method'], ENT_QUOTES),
      'mod'            => htmlspecialchars($row['mod'], ENT_QUOTES),
      'cmd'            => $row['cmd'] !== '' ? htmlspecialchars($row['cmd'], ENT_QUOTES) : '-',
      'url'            => htmlspecialchars($row['url'], ENT_QUOTES),
      'status_class'   => ($status === 'error') ? 'status-error' : 'status-ok',
      'status_label'   => ($status === 'error') ? 'Error' : 'OK',
      'payload_pretty' => htmlspecialchars($payloadPretty, ENT_QUOTES),
      'result_pretty'  => htmlspecialchars($resultPretty, ENT_QUOTES),
      'duration_ms'    => isset($row['duration_ms']) ? intval($row['duration_ms']) : 0,
      'SID'            => MYSID,
    ));

    $this->tpl = $tpl;
  }/*}}}*/
}
?>
