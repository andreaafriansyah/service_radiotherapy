<?php

/**
 * Hz
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');

class wablas extends Modules
{
	var $tpl = "";
	var $modname = "wablas";
	var $page_msg = "";

	// parameter 'base' is a caller class that extends base class
	function wablas (&$base, $submenu = "") /*{{{*/
	{
    if (!defined("BASE_LOADED")) die("wablas: base class not loaded");

    // run parent's constructor
    $this->Modules();

    if (method_exists($this, "sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("wablas: no submenu '$submenu' function");

    return $this;
	} /*}}}*/

	function sub_view_flow ($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');

    $tpl->assign('IMG', 'WABLAS');

    $this->info_rs($base, $tpl);

    $this->tpl =& $tpl;
	} /*}}}*/

  function sub_wablas_menu ($base) /*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");

    $tpl->defineDynamicBlock('lst');

    $menus = array(
      $base->getLang('Setup') => array('transaction.png', array(
        $base->getLang('Generate QR Code')      => '?mod=wablas&cmd=generate_qr&'.MYSID,
        $base->getLang('Info Device')           => '?mod=wablas&cmd=info_device&'.MYSID,
        $base->getLang('Restart Device')        => '?mod=wablas&cmd=restart_device&act=1&'.MYSID,
        $base->getLang('Test Message WhatsApp') => '?mod=wablas&cmd=testing_send_wa&'.MYSID,
        $base->getLang('Setting Type Message')  => '?mod=wablas&cmd=setting_message&'.MYSID,
      )),

      $base->getLang('Konfigurasi') => array('report.png', array(
        $base->getLang('Control Panel') => '?mod=wablas&cmd=control_panel&cgid=25&'.MYSID,
      )),
    );

    // CARA BARU SET MENU!!!
    $this->set_topmenu($menus, $tpl);

    $this->tpl =& $tpl;
  } /*}}}*/

  function sub_controller ($base) /*{{{*/
  {
    $submenu = $this->get_var('cmd');

    if (method_exists($this, "sub_$submenu") && $submenu != 'controller')
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_view_flow($base);
  } /*}}}*/

  /* UNTUK KIRIM REQUESTAN */
  function _send_request ($url, $token) /*{{{*/
  {
    $session = curl_init();

    $arrheader =  array(
      "Authorization: ".$token,
    );

    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);
    curl_setopt($session, CURLOPT_URL, $url);
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($session);

    return $response;
  } /*}}}*/

  function sub_send_wa ($base, $nowa = '', $meswa = '') /*{{{*/
  {
    $no_wa = $this->get_var('no_wa');
    if ($no_wa == '') $no_wa = $nowa;

    $mes_wa = $this->get_var('mess_wa');
    if ($mes_wa == '') $mes_wa = $meswa;

    $file_img = $_FILES['fileimg']['tmp_name'];

    $token = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'token_wablas'");
    $url_master = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'url_wablas'");

    $curl = curl_init();

    if ($file_img != '')
    {
      $handle = fopen($file_img, "r");
      $file = fread($handle, filesize($file_img));

      $data = array(
        'phone'   => $no_wa,
        'caption' => $mes_wa,
        'file'    => base64_encode($file),
        'data'    => json_encode($_FILES['fileimg'])
      );

      $api_method = 'send-image-from-local';
    }
    else
    {
      $data = array(
        'phone'   => $no_wa,
        'message' => $mes_wa,
      );

      $api_method = 'send-message';
    }

    $arrheader =  array(
      "Authorization: ".$token,
    );

    curl_setopt($curl, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($curl, CURLOPT_URL, $url_master."api/".$api_method);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);

    $result = curl_exec($curl);
    curl_close($curl);

    $data_return = json_decode($result, true);
    if ($data_return['message'] == 'successfully sent text' || $data_return['message'] == 'successfully sent image message from local' || $data_return['status'] == 1)
      echo "<script language='javascript'>alert('Pesan Berhasil Dikirim');window.location.replace('?mod=wablas&cmd=testing_send_wa');</script>";
    else
      echo "<script language='javascript'>alert('Pesan Gagal Dikirim');window.location.replace('?mod=wablas&cmd=testing_send_wa');</script>";
  } /*}}}*/
  
  /* UNTUK KIRIM REQUESTAN */

  function sub_generate_qr ($base) /*{{{*/
  {
    $url_master = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'url_wablas'");
    $token = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'token_wablas'");
    $basecode_wablas = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'url_basecode_wablas'");

    $url = $url_master.'api/device/scan?token='.$token;

    echo "<script language='javascript'>window.open('".$url."', 'wa', 'height=800, width=700');</script>";

    return $this->sub_view_flow($base);
  } /*}}}*/

  function sub_info_device ($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('wablas/info_device.html');

    $tpl->defineDynamicBlock('row');

    $url_master = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'url_wablas'");
    $token = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'token_wablas'");

    $url = $url_master."api/device/info?token=".$token;

    $data = $this->_send_request($url, $token);

    $data_return = json_decode($data, true);



    $no = 1;
    if (!empty($data_return))
    {
      foreach ($data_return as $key => $value)
      {
        if ($key == 'data')
        {
          $tpl->assignDynamic('row', array(
            'VNO'         => $no,
            'VUSER_ID'    => $value['name'],
            'VPROJECT_ID' => $value['serial'],
            'VSENDER'     => $value['sender'],
            'VQUOTAWA'    => $value['quota'],
            'VEXPIREDWA'  => $value['expired_date'],
            'VSTATUSWA'   => $value['status']
          ));

          $tpl->parseConcatDynamic('row');

          $no++;
        }
      }
    }
    else $tpl->assign('row', "<tr><td colspan='10' align='center'>".$base->getLang('Data Kosong')."</td></tr>");

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_restart_device ($base) /*{{{*/
  {
    $act = $this->get_var('act');

    if ($act == 1)
    {
      $url_master = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'url_wablas'");
      $token = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'token_wablas'");

      $url = $url_master."api/device/reconnect?token=".$token;

      $data = $this->_send_request($url, $token);

      $data_return = json_decode($data, true);

      if ($data_return['message'] == 'successfully')
        echo "<script language='javascript'>alert('Device Berhasil Di Restart');window.location.replace('?mod=wablas&cmd=restart_device&act=2');</script>";
    }

    return $this->sub_view_flow($base);
  } /*}}}*/

  function sub_testing_send_wa($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('wablas/testing_send_wa.html');

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_setting_message ($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('wablas/setting_message.html');

    $tpl->defineDynamicBlock('row');
    $type_mess = $this->get_var('type_mess');

    $addsql = "";

    if ($type_mess != '') $addsql .= " AND type = ".$type_mess;

    $sql = "SELECT * FROM message_type_wa WHERE 1 = 1 $addsql ORDER BY create_time DESC";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
      $tpl->assign('row', '<tr><td colspan="4" align="center">'.$base->getLang('Data Kosong').'</td></tr>');
    else
    {
      while (!$rs->EOF)
      {
        switch ($rs->fields['type'])
        {
          case 1:
            $type_mess_list = 'Farmasi';
            break;

          case 2:
            $type_mess_list = 'Laboratorium';
            break;

          case 3:
            $type_mess_list = 'Radiologi';
            break;

          case 4:
            $type_mess_list = 'Pasien Pulang';
            break;

          case 5:
            $type_mess_list = 'Billing Pasien';
            break;

          case 6:
            $type_mess_list = 'Billing Sementara';
            break;

          case 7:
            $type_mess_list = 'Pasien Datang';
            break;
          case 8:
            $type_mess_list = 'Pasien Baru';
            break;
          case 9:
            $type_mess_list = 'Perjanjian Pasien';
            break;
          default:
            # code...
            break;
        }

        $tpl->assignDynamic('row', array(
            'VTYPE'   => $type_mess_list,
            'VISI'    => $rs->fields['isi'],
            'VSTATUS' => $rs->fields['status'] == 't' ? 'Selected' : '',
            'VAKTIF'  => $rs->fields['status'] == 't' ? 'Non Aktifkan' : 'Aktifkan',
            'VMTWID'  => $rs->fields['mtwid'],
        ));

        $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
      }
    }

    $sql_type = "SELECT 'Farmasi' AS name, '1' AS id UNION ALL
                SELECT 'Laboratory' AS name, '2' AS id UNION ALL
                SELECT 'Radiologi' AS name, '3' AS id UNION ALL
                SELECT 'Pasien Pulang' AS name, '4' AS id UNION ALL
                SELECT 'Billing Pasien' AS name, '5' AS id UNION ALL
                SELECT 'Billing Sementara' AS name, '6' AS id UNION ALL
                SELECT 'Pasien Datang' AS name, '7' AS id UNION ALL
                SELECT 'Pasien Baru' AS name, '8' AS id UNION ALL
                SELECT 'Perjanjian Pasien' as name, '9' as id
                ORDER BY id";
    $rt = $base->dbQuery($sql_type);
    $combo_type = $rt->GetMenu2('type_mess', $type_mess, true, false, 0, "class='textbox' id='type_mess'");

    $tpl->assign(array(
      'VCOMBOTYPE' => $combo_type,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_add_mess ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('wablas/add_mess.html');

    $type = $this->get_var('type');
    $mtwid = $this->get_var('mtwid');
    $type_mess = $this->get_var('type_mess');
    $isi_mess = $this->get_var('isi_mess');

    if ($type == 1) // ADD
    {

    }
    elseif ($type == 2) // EDIT
    {
      $sql = "SELECT * FROM message_type_wa WHERE mtwid = ".$mtwid;
      $rs = $base->dbQuery($sql);

      $type_mess = $rs->fields['type'];
      $isi_mess  = $rs->fields['isi'];
    }
    elseif ($type == 3) // HAPUS
    {
      $ok = $base->dbQuery("DELETE FROM message_type_wa WHERE mtwid = ".$mtwid);

      echo "<script language='javascript'>alert('Message Berhasil Dihapus');window.opener.location.reload();window.close();</script>";
    }
    else
    {
      $cek_status = $base->dbGetone("SELECT status FROM message_type_wa WHERE mtwid = ".$mtwid);
      $type_mess  = $base->dbGetone("SELECT type FROM message_type_wa WHERE mtwid = ".$mtwid);

      if ($cek_status == 't')
        $ok = $base->dbQuery("UPDATE message_type_wa SET status = 'f' WHERE mtwid = ".$mtwid);
      else
      {
        $ok = $base->dbQuery("UPDATE message_type_wa SET status = 't' WHERE mtwid = ".$mtwid);
        $ok = $base->dbQuery("UPDATE message_type_wa SET status = 'f' WHERE mtwid != $mtwid AND type = ".$type_mess);
      }

      echo "<script language='javascript'>alert('Message Berhasil Di Update');window.opener.location.reload();window.close();</script>";
    }

    $sql_type = "SELECT 'Farmasi' AS name, '1' AS id UNION ALL
                SELECT 'Laboratory' AS name, '2' AS id UNION ALL
                SELECT 'Radiologi' AS name, '3' AS id UNION ALL
                SELECT 'Pasien Pulang' AS name, '4' AS id UNION ALL
                SELECT 'Billing Pasien' AS name, '5' AS id UNION ALL
                SELECT 'Billing Sementara' AS name, '6' AS id UNION ALL
                SELECT 'Pasien Datang' AS name, '7' AS id UNION ALL
                SELECT 'Pasien Baru' AS name, '8' AS id UNION ALL
                SELECT 'Perjanjian Pasien' as name, '9' as id
                ORDER BY id";
    $rt = $base->dbQuery($sql_type);
    $combo_type = $rt->GetMenu2('type_mess', $type_mess, true, false, 0, "class='textbox' id='type_mess'");

    $tpl->assign(array(
      'VCOMBOTYPE'  => $combo_type,
      'VISI'        => $isi_mess,
      'VMTWID'      => $mtwid,
      'VDISP'       => $type == 2 ? 'none' : '',
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_act_add_mess ($base) /*{{{*/
  {
    $type_mess = $this->get_var('type_mess');
    $isi_mess = $this->get_var('isi_mess');
    $mtwid = $this->get_var('mtwid');

    $data = array();
    $data['type'] = $type_mess;
    $data['isi']  = $isi_mess;

    if ($mtwid == 0)
    {
      $data['create_id']    = $_SESSION['userdata']->pid;
      $data['create_time']  = 'NOW()';
      $data['status']       = 'f';

      $sql = "SELECT * FROM message_type_wa WHERE 1 = 2";
      $rs = $base->dbQuery($sql);
      $insert = $base->db->getInsertSql($rs, $data);
      $ok = $base->dbQuery($insert);

      if ($ok) echo "<script language='javascript'>alert('Message Berhasil Ditambah');window.opener.location.replace('?mod=wablas&cmd=setting_message');window.close();</script>";
    }
    else
    {
      $data['modify_id']    = $_SESSION['userdata']->pid;
      $data['modify_time']  = 'NOW()';

      $sql = "SELECT * FROM message_type_wa WHERE mtwid = ".$mtwid;
      $rs = $base->dbQuery($sql);
      $insert = $base->db->getUpdateSql($rs, $data);
      $ok = $base->dbQuery($insert);

      if ($ok) echo "<script language='javascript'>alert('Message Berhasil DiUpdate');window.opener.location.replace('?mod=wablas&cmd=setting_message');window.close();</script>";
    }
  } /*}}}*/

  function sub_control_panel ($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('wablas/control_panel.html');

    $tpl->defineDynamicBlock('row');
    $data = $this->get_var('data');
    $deskripsi = $this->get_var('deskripsi');
    $cgid = $this->get_var('cgid');

    $addsql = '';
    $addsql2 = '';

    if ($data != '')
    {
      $addsql .= " AND LOWER(a.data) LIKE '%".strtolower($data)."%'";
      $addsql2 .= " AND LOWER(a.data) LIKE '%".strtolower($data)."%'";
    }

    if ($deskripsi != '')
    {
      $addsql .= " AND LOWER(a.description) LIKE '%".strtolower($deskripsi)."%'";
      $addsql2 .= " AND LOWER(a.keterangan) LIKE '%".strtolower($deskripsi)."%'";
    }

    $sql = "SELECT *
            FROM (
              (SELECT a.confname, a.description, a.data, a.data_type, a.cgid, b.cg_name, b.cg_urutan, 1 AS conftype, a.is_editable
              FROM configs_rs a, configs_group b
              WHERE b.cgid = a.cgid AND a.is_show = 't' AND b.cgid = 25 $addsql)

              UNION ALL

              (SELECT a.confname, a.keterangan AS description, a.data, '' AS data_type, a.cgid, b.cg_name, b.cg_urutan, 2 AS conftype, a.is_editable
              FROM configs a, configs_group b
              WHERE b.cgid = a.cgid AND a.is_show = 't' AND b.cgid = 25 $addsql2)
            ) aa
            ORDER BY aa.cg_urutan, aa.cg_name, aa.description";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
      $tpl->assign('row', "<tr><td colspan='3' align='center'>Data Kosong</td></tr>");

    while (!$rs->EOF)
    {
      if ($old_group != $rs->fields['cgid']) $configsub = '<tr><td colspan="3" class="red"><b>'.strtoupper($rs->fields['cg_name']).'</b></td></tr>';
      else $configsub = '';

      if ($rs->fields['is_editable'] == 't')
        $desc = '<a href="?mod=edit_masterdata_control_panel&confname='.$rs->fields['confname'].'&type='.$rs->fields['conftype'].'&'.MYSID.'" onClick="NewWindow(this.href, \'\', 600, 260, \'auto\');return false;">'.$rs->fields['description'].'</a>';
      else $desc = $rs->fields['description'];

      $tpl->assignDynamic('row', array(
        'CONFIGSUB' => $configsub,
        'VDESC'     => $desc,
        'VDATA'     => $rs->fields['data'],
        'VTYPE'     => $rs->fields['data_type'],
      ));

      $old_group = $rs->fields['cgid'];

      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
    }

    $tpl->assign(array(
      'VDESKRIPSI'    => $deskripsi,
      'vdata'         => $data,
      'SID'           => MYSID,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function normalizePhone($phone) {
    // Hilangkan spasi, strip, titik, dsb.
    $phone = preg_replace('/[^0-9\+]/', '', $phone);

    // Jika ada prefix +62
    if (substr($phone, 0, 3) === '+62') {
        $phone = '62' . substr($phone, 3);
    }
    // Jika mulai dengan 0
    elseif (substr($phone, 0, 1) === '0') {
        $phone = '62' . substr($phone, 1);
    }
    // Jika sudah mulai dengan 62 (biarkan saja)
    elseif (substr($phone, 0, 2) === '62') {
        $phone = $phone;
    }
    // Jika tidak sesuai format apapun → fallback (opsional)
    else {
        $phone = '62' . $phone;
    }

    return $phone;
}

  // PF-251329-TC109974-Pembuatan_autorisasi_pada_pengiriman_WA_portal_pasien_di_cari_hasil_penunjang_(lab_dan_rad)[AI] START
  /**
   * Validasi sisi server untuk Send WA dari halaman Cari Hasil Penunjang (Lab & Rad).
   * Return array('error' => '', 'regpids' => array). error kosong = lolos.
   */
  private function cek_otorisasi_wa_penunjang($base, $ids) {
    $hasil = array('error' => '', 'regpids' => array());

    // 1. Otorisasi: token dari authentifikasi::sub_cek_password, berlaku maksimal 5 menit dan sekali pakai
    $token = isset($_SESSION['wa_otorisasi_penunjang']) ? $_SESSION['wa_otorisasi_penunjang'] : null;
    if (!is_array($token) || (time() - $token['waktu']) > 300) {
        unset($_SESSION['wa_otorisasi_penunjang']);
        $hasil['error'] = 'Pengiriman WA belum diotorisasi atau otorisasi sudah kedaluwarsa. Silakan ulangi proses Send WA.';
        return $hasil;
    }

    // 2. Normalisasi id: nilai "locid_regpid" (lab belum diisi) diambil regpid-nya, duplikat dibuang, wajib angka
    $regpids = array();
    foreach ($ids as $item) {
        $item = trim($item);
        $pos = strrpos($item, '_');
        if ($pos !== false) $item = substr($item, $pos + 1);
        if ($item === '' || !ctype_digit($item)) {
            $hasil['error'] = 'Data pasien yang dipilih tidak valid.';
            return $hasil;
        }
        $regpids[$item] = $item;
    }
    $regpids = array_values($regpids);
    if (count($regpids) == 0) {
        $hasil['error'] = 'Data pasien yang dipilih tidak valid.';
        return $hasil;
    }

    // 3. Pengiriman lintas penjamin (JKN dan non JKN) ditolak, penjamin dibaca dari database
    $ifirm_bpjs = array_filter(array_map('intval', explode(',', $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'"))));
    $rs_penjamin = $base->dbQuery("SELECT regpid, ifirm_id FROM regpatient WHERE regpid IN (" . implode(',', $regpids) . ")");
    $jml_ditemukan = 0;
    $jml_jkn = 0;
    $jml_non_jkn = 0;
    while (!$rs_penjamin->EOF) {
        if (in_array((int)$rs_penjamin->fields['ifirm_id'], $ifirm_bpjs)) $jml_jkn++;
        else $jml_non_jkn++;
        $jml_ditemukan++;
        $rs_penjamin->moveNext();
    }

    if ($jml_ditemukan != count($regpids)) {
        $hasil['error'] = 'Data pasien yang dipilih tidak valid.';
        return $hasil;
    }
    if ($jml_jkn > 0 && $jml_non_jkn > 0) {
        $hasil['error'] = 'Pengiriman WhatsApp tidak dapat dilakukan lintas penjamin. Pasien JKN dan Non JKN wajib dikirim pada proses yang terpisah.';
        return $hasil;
    }

    // Lolos: token dihanguskan agar satu otorisasi tidak dipakai berulang
    unset($_SESSION['wa_otorisasi_penunjang']);
    $hasil['regpids'] = $regpids;
    return $hasil;
  }
  // PF-251329-TC109974-Pembuatan_autorisasi_pada_pengiriman_WA_portal_pasien_di_cari_hasil_penunjang_(lab_dan_rad)[AI] END

  function sub_send_wa_ajax($base) {
    session_start();
    header('Content-Type: application/json');
    if (!isset($_SESSION['userdata'])) {
        die(json_encode(['status' => 'error', 'message' => 'Unauthorized']));
    }

    $id = filter_input(INPUT_POST, 'id', FILTER_SANITIZE_STRING);
    $tipe = filter_input(INPUT_POST, 'tipe', FILTER_VALIDATE_INT);

    if (empty($id) || $tipe === false) {
        die(json_encode(['status' => 'error', 'message' => 'Invalid input']));
    }

    $regpids = explode(',', $id);

    // PF-251329-TC109974-Pembuatan_autorisasi_pada_pengiriman_WA_portal_pasien_di_cari_hasil_penunjang_(lab_dan_rad)[AI] START
    // Parameter 'dari' hanya dikirim halaman Cari Hasil Lab & Rad. Halaman lain yang memakai fungsi ini tidak terpengaruh.
    $dari = filter_input(INPUT_POST, 'dari', FILTER_SANITIZE_STRING);
    if ($dari === 'cari_hasil_penunjang') {
        $cek_wa_penunjang = $this->cek_otorisasi_wa_penunjang($base, $regpids);
        if ($cek_wa_penunjang['error'] !== '') {
            die(json_encode(['status' => 'error', 'message' => $cek_wa_penunjang['error'], 'error' => $cek_wa_penunjang['error']]));
        }
        $regpids = $cek_wa_penunjang['regpids'];
    }
    // PF-251329-TC109974-Pembuatan_autorisasi_pada_pengiriman_WA_portal_pasien_di_cari_hasil_penunjang_(lab_dan_rad)[AI] END

    $results = [];

    foreach ($regpids as $regpid) {
        // Get mobile number
        $no_wa = $base->dbGetOne(
            "SELECT b.mobile_nr1 FROM regpatient a, person b
             WHERE b.pid = a.pid AND a.regpid = $regpid"
	);

	$no_wa = $this->normalizePhone($no_wa);

        // Get registration info
        $reg_info = $base->dbQuery(
            "SELECT no_reg, pid FROM regpatient WHERE regpid = $regpid"
        );

        $return = $this->sub_send_wa_from_unit($base, null, $tipe, $no_wa, $regpid);

        // Update status untuk semua order terkait registrasi ini
        if ($return['status'] === 'success') {
            // update lab
            $base->db->Execute(
                "UPDATE laboratory_order_chem 
                SET is_send_wa = 1
                WHERE regpid = ?",
                [$regpid]
            );

            // update radiologi
            $base->db->Execute(
                "UPDATE radiologi_order_mst 
                SET is_send_wa = 1
                WHERE regpid = ?",
                [$regpid]
            );
        }


        $results[] = $return;
    }

    die(json_encode(['status' => 'success', 'results' => $results]));
}

function sub_send_wa_from_unit($base, $no_order, $tipe, $no_wa, $regpid) {
    if ($_SESSION['userdata']->pid == 1) {
       //$no_wa = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'no_wablast'");
       //$no_wa = '6281266908772';
       //$no_wa = '6285156525836';
    }

    $mes_wa = $base->dbgetone("SELECT isi FROM message_type_wa WHERE status = 't' AND type = " . $tipe);

    $sql_reg = "SELECT a.no_reg, a.pid, b.notif_wa, c.name_formal, d.name_real AS nama_dokter,
                (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS nama_pasien,
                (CASE WHEN a.pid = 0 THEN a.alamat_bebas ELSE b.addr_str1 END) AS addr_pasien,
                TO_CHAR(b.date_birth::date, 'YYYYMMDD') as tgllahir
                FROM regpatient a
                INNER JOIN person b ON b.pid = a.pid
                INNER JOIN department c ON c.did = a.current_dept_nr
                LEFT JOIN person d ON d.pid = a.doctor_id
                WHERE a.regpid = $regpid";
    $rs_reg = $base->dbQuery($sql_reg);
    $pasien = $rs_reg->fields['nama_pasien'];
    
    // Dapatkan nomor registrasi,MRN,idcabang dan tanggal lahir pasien
    $noreg = $rs_reg->fields['no_reg'];
    $mrn = $rs_reg->fields['pid'];
    $idcabang = '216';
    $tgllahir = $rs_reg->fields['tgllahir'];

    $rs_name= 'Sentra Medika Hospital Cibinong';
    $no_rs = '(021) 87909999';
    $no_lab = '08119934769';
    $no_rad = '081916066451';
    
    // Dapatkan link dari API Sentra Medika
    $viewer_link_data = $this->get_viewer_link($mrn, $noreg, $idcabang, $tgllahir);

    if (!$viewer_link_data || $viewer_link_data['status'] !== 'success') {
        return ['message' => 'error', 'error' => 'Gagal mendapatkan link hasil pemeriksaan'];
    }

    $viewer_link = $viewer_link_data['url'];

    // Konfigurasi API WhatsApp
    $token = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'token_wablas'");
    $url = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'url_wablas'");
    
    // Tentukan template berdasarkan tipe
    $template = "hasil_penunjang_rad_lab_smhg_new";

    $data = [
        "messaging_product" => "whatsapp",
        "xid" => uniqid(),
        "recipient_type" => "individual",
        "to" => $no_wa,
        "type" => "template",
        "template" => [
            "name" => $template,
            "language" => ["code" => "id", "policy" => "deterministic"],
            "components" => [
                [
                    "type" => "body",
                    "parameters" => [
                        [
                          "type" => "text",
                          "text" => $pasien
                        ],
			[
                          "type" => "text",
                          "text" => $rs_name
                        ],
                        [
                            "type" => "text",
                            "text" => $viewer_link
			],
			[
                          "type" => "text",
                          "text" => $no_lab
                        ],
                        [
                          "type" => "text",
                          "text" => $no_rad
                        ],
                        [
                          "type" => "text",
                          "text" => $pasien
                        ],
                        [
                            "type" => "text",
                            "text" => $rs_name
			],
			[
                            "type" => "text",
                            "text" => $viewer_link
                        ],
                        [
                          "type" => "text",
                          "text" => $no_lab
                        ],
                        [
                          "type" => "text",
                          "text" => $no_rad
                        ]
                    ]
                ]
            ]
        ]
    ];

    //die(json_encode($data));

    error_log("=== Sending WA ===");
    error_log("URL: " . $url);
    error_log("Token: " . substr($token, 0, 10) . "...");
    error_log("Template: " . $template);
    error_log("Phone: " . $no_wa);
    error_log("Data: " . json_encode($data));

    $result = $this->send_api_request($url, $token, $data);
    $http_code  = $result['http_code'];
    $api_resp   = $result['response'];

    // Normalisasi response supaya tidak bentrok
    if ($http_code == 200) {
        return [
            'status'   => 'success',
            'note'     => 'Pesan terkirim',
            'provider' => $api_resp  // simpan response asli untuk debugging
        ];
    } else {
        return [
            'status'   => 'failed',
            'error'    => 'Gagal kirim WA. HTTP Code: ' . $http_code,
            'provider' => $api_resp
        ];
    }

    return $response;
}

public function sub_get_viewer_link() {
    $mrn = $this->get_var('mrn');
    $noreg = $this->get_var('noreg');
    $idcabang = $this->get_var('idcabang');
    $tgllahir = $this->get_var('tgllahir');

    if (!$mrn || !$noreg) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Parameter mrn dan noreg wajib diisi'
        ]);
        return;
    }

    $result = $this->get_viewer_link($mrn, $noreg, $idcabang, $tgllahir);

    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}

private function get_viewer_link($mrn, $noreg, $idcabang, $tgllahir) {
    
    //Untuk kebutuhan testing
    if ($_SESSION['userdata']->pid == 1) {
      $mrn = "359434";
      $noreg = "2508161030";
      $idcabang = "4";
      $tgllahir = "19600207";
    }

    // Langkah 1: Dapatkan token
    $token = $this->get_sentra_medika_token();
    if (!$token) {
        error_log("Gagal mendapatkan token akses");
        return [
            'status' => 'error',
            'message' => 'Gagal mendapatkan token akses',
            'details' => null
        ];
    }
    
    // Langkah 2: Dapatkan URL viewer
    $url = "https://viewer.sentramedikahospitals.com/generateurl/get";
    $data = [
        "mrn" => $mrn,
        "noreg" => $noreg,
        "idcabang" => $idcabang,
        "tgllahir" => $tgllahir,
    ];
    
    $headers = [
        "Authorization: Bearer " . $token,
        "Content-Type: application/json"
    ];
    
    // Log request data
    error_log("Request to Viewer API:");
    error_log("URL: " . $url);
    error_log("Headers: " . print_r($headers, true));
    error_log("Data: " . print_r($data, true));
    
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 30
    ]);
    
    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($curl);
    
    // Log raw response
    error_log("Raw API Response: " . $response);
    error_log("HTTP Code: " . $http_code);
    
    curl_close($curl);
    
    if ($curl_error) {
        error_log("CURL Error: " . $curl_error);
        return [
            'status' => 'error',
            'message' => 'Koneksi ke server viewer gagal',
            'details' => $curl_error
        ];
    }
    
    if ($http_code != 200) {
        error_log("API returned non-200 status");
        return [
            'status' => 'error',
            'message' => 'Server viewer merespons dengan status tidak valid',
            'details' => [
                'http_code' => $http_code,
                'response' => $response
            ]
        ];
    }
    
    $result = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("JSON decode error: " . json_last_error_msg());
        return [
            'status' => 'error',
            'message' => 'Gagal memproses respons dari server',
            'details' => json_last_error_msg()
        ];
    }
    
    if (isset($result['urlFrontend'])) {
        return [
            'status' => 'success',
            'url' => $result['urlFrontend'],
            'details' => $result
        ];
    } else {
        error_log("URL Frontend tidak ditemukan dalam respons");
        error_log("Full response: " . print_r($result, true));
        return [
            'status' => 'error',
            'message' => 'Gagal mendapatkan link hasil pemeriksaan',
            'details' => $result
        ];
    }
}


private function get_sentra_medika_token() {
    $url = "https://viewer.sentramedikahospitals.com/auth/login";
    $data = [
        "username" => "teramedik",
        "password" => "mlr0fidf",
        "validator" => "sentra-api"
    ];

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json"
        ],
        CURLOPT_SSL_VERIFYPEER => false, // Nonaktifkan SSL verify untuk testing
        CURLOPT_SSL_VERIFYHOST => false, // Nonaktifkan host verify untuk testing
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($curl);
    curl_close($curl);

    // Logging untuk debug
    error_log("=== Sentra Medika Login Debug ===");
    error_log("URL: " . $url);
    error_log("Request Data: " . json_encode($data));
    error_log("HTTP Code: " . $http_code);
    error_log("cURL Error: " . ($curl_error ?: 'Tidak ada'));
    error_log("Raw Response: " . $response);

    if ($curl_error) {
        return false; // Gagal koneksi
    }

    if ($http_code != 200) {
        return false; // Respon HTTP tidak OK
    }

    $result = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("JSON Decode Error: " . json_last_error_msg());
        return false;
    }

    if (isset($result['data']['access_token'])) {
        error_log("Token berhasil didapat");
        return $result['data']['access_token'];
    } else {
        error_log("Token tidak ditemukan dalam response");
        return false;
    }
}

private function send_api_request($url, $token, $data) {
  $curl = curl_init();
  curl_setopt_array($curl, [
      CURLOPT_URL => $url . "v1/8dbbc1541fb911eea830eb2138e54e5e/messages",
      CURLOPT_HTTPHEADER => [
          "Authorization: Bearer " . $token,
          "Content-Type: application/json"
      ],
      CURLOPT_POST => true,
      CURLOPT_POSTFIELDS => json_encode($data),
      CURLOPT_RETURNTRANSFER => true
  ]);

  // $response = curl_exec($curl);
	//  return json_decode($response, true);	
   $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($curl);
    curl_close($curl);

    // die(json_encode([
    //     'url'       => $url . "v1/8dbbc1541fb911eea830eb2138e54e5e/messages",
    //     'token'     => substr($token, 0, 10) . '...', // supaya aman
    //     'data_sent' => $data,
    //     'http_code' => $http_code,
    //     'curl_err'  => $curl_error,
    //     'raw_resp'  => $response
    // ], JSON_PRETTY_PRINT));

    error_log("WA Response HTTP Code: " . $http_code);
    if ($curl_error) {
        error_log("CURL ERROR: " . $curl_error);
    }

    error_log("WA Raw Response: " . $response);

    //$parsed = json_decode($response, true);
    //if (json_last_error() !== JSON_ERROR_NONE) {
      //  error_log("JSON Parse Error: " . json_last_error_msg());
    //}

    //return $parsed;
    return [
        'http_code' => $http_code,
        'response' => json_decode($response, true)
    ];
}

  function sub_send_wa_ajax_hide ($base) /*{{{*/
  {
    $id = $this->get_var('id');
    $tipe = $this->get_var('tipe');

    $data_list = explode(',', $id);
    $ok  = '1';

    foreach ($data_list as $key => $value)
    {
      $data_utama = explode('_', $value);
      $no_order = $data_utama[0];
      $regpid = $data_utama[1];

      $sql = "SELECT b.mobile_nr1 FROM regpatient a, person b WHERE b.pid = a.pid AND a.regpid = ?";
      $no_wa = $base->db->Getone($sql, array($regpid));

      if ($ok == '1')
      {
        $return = $this->sub_send_wa_from_unit($base, $no_order, $tipe, $no_wa);
				var_dump($return);
				die('DEBUG');

        if ($return['message'] == 'successfully sent text' || $return['message'] == 'successfully sent document message')
        {
          $ok = '1';
          if($tipe == 1)
          {
            $base->dbGetOne("UPDATE transaksi SET is_send_wa = 1 WHERE kode_trans = ".$no_order);
          }
          else if ( $tipe == 2 )
          {
            $base->dbGetOne("UPDATE laboratory_order_chem SET is_send_wa = 1 WHERE locid = ".$no_order);
          }
          else if ( $tipe == 3 )
          {
            $base->dbGetOne("UPDATE radiologi_order_mst SET is_send_wa = 1 WHERE romid = ".$no_order);
          }
        }
        else
        {
          $ok = $return['message'];
        }
       }
    }

    die($ok);
  } /*}}}*/

  function sub_send_wa_from_unit_hide ($base, $no_order, $tipe, $no_wa, $mes_wa = '') /*{{{*/
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $dp = New DateParse;
    if ($tipe != 0)
      $mes_wa = $base->dbgetone("SELECT isi FROM message_type_wa WHERE status = 't' AND type = ".$tipe);

    $url_master = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'url_wablas'");
    $token = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'token_wablas'");
    $is_send_pdf = 'f';

    /* ID TIPE 
    1 . FARMASI
    2. LAB
    3. RAD
    4. PASIEN PULANG
    */

    $tipe_doc = array(2, 3, 5);
    if (in_array($tipe, $tipe_doc))
    {
      $no_order_lama = $no_order;
      $no_order = $this->get_admit_key($no_order);
      $mes_wa = str_replace('{VORDER}', $no_order, $mes_wa);
      $mes_wa = str_replace('{VEMAIL}', 'billing@rsbrawijayasaharjo.com', $mes_wa);

      if ($tipe == 2)
        $regpid = $base->dbGetone("SELECT regpid FROM Laboratory_order_chem WHERE locid = ".$no_order_lama);
      elseif ($tipe == 3)
        $regpid = $base->dbGetone("SELECT regpid FROM radiologi_order_mst WHERE romid = ".$no_order_lama);
      elseif ($tipe == 5)
      {
        $regpid = $base->dbGetone("SELECT regpid FROM bill_patient WHERE bpid = ".$no_order_lama);

        $no_order = $this->get_patient_bill_no($base, $no_order_lama);
      }

      $sql_reg = "SELECT a.no_reg, a.pid, b.notif_wa, c.name_formal, d.name_real AS nama_dokter,
                    (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS nama_pasien,
                    (CASE WHEN a.pid = 0 THEN a.alamat_bebas ELSE b.addr_str1 END) AS addr_pasien
                  FROM regpatient a
                  INNER JOIN person b ON b.pid = a.pid
                  INNER JOIN department c ON c.did = a.current_dept_nr
                  LEFT JOIN person d ON d.pid = a.doctor_id
                  WHERE a.regpid = ".$regpid;
      $rs_reg = $base->dbQuery($sql_reg);

      $pid = $rs_reg->fields['pid'];
      $nama_pasien = $rs_reg->fields['nama_pasien'];
      $addr_pasien = $rs_reg->fields['addr_pasien'];
      $noreg = $rs_reg->fields['no_reg'];
      $poli = $rs_reg->fields['name_formal'];
      $nama_dokter = $rs_reg->fields['nama_dokter'];
      $notif_wa = $rs_reg->fields['notif_wa'];

      $data_notif_wa['is_pdf']['lab'] = '';
      $data_notif_wa['is_pdf']['rad'] = '';
      $data_notif_wa['is_pdf']['kasir_temp'] = '';

      if ($notif_wa != '')
      {
        $data_notif_wa = unserialize($notif_wa);

        if ($tipe == 2)
        {
          $is_send_pdf = $data_notif_wa['is_pdf']['lab'];

          $caption = "ISI HASIL LABORATORIUM ".$no_order." - ".$noreg." ";
          $loc_filename = $base->kcfg['url'].'sysmex/pdf/'.$no_order_lama.'.pdf';
        }
        elseif ($tipe == 3)
        {
          $is_send_pdf = $data_notif_wa['is_pdf']['rad'];

          $caption = "ISI HASIL RADIOLOGI ".$no_order." - ".$noreg." ";
          $nama_file = "ISI-HASIL_RAD_".$noreg."_".$no_order;
        }
        elseif ($tipe == 5)
        {
          $is_send_pdf = $data_notif_wa['is_pdf']['kasir_temp'];

          $rs_city = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'city'");
          $rs_phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");

          $sql_bill = "SELECT bill_date, (total_amount + total_discount) AS total_bill FROM bill_patient WHERE bpid = ".$no_order_lama;
          $rs_bill = $base->dbQuery($sql_bill);

          $bill_date = $rs_bill->fields['bill_date'];
          $total_bill = $this->format_money($base, $rs_bill->fields['total_bill'], false, 2);

          $mes_wa = str_replace('{NOBILL}', $no_order, $mes_wa);
          $mes_wa = str_replace('{RSCITY}', $rs_city, $mes_wa);
          $mes_wa = str_replace('{TGLKIRIM}', $dp->dbtstamp2stringina(date('Y-m-d')), $mes_wa);
          $mes_wa = str_replace('{NAMAPASIEN}', $nama_pasien, $mes_wa);
          $mes_wa = str_replace('{ALAMATPASIEN}', $addr_pasien, $mes_wa);
          $mes_wa = str_replace('{TGLBILL}', $dp->dbtstamp2stringina($bill_date), $mes_wa);
          $mes_wa = str_replace('{POLI}', $poli, $mes_wa);
          $mes_wa = str_replace('{DOKTER}', $nama_dokter, $mes_wa);
          $mes_wa = str_replace('{TOTALBILL}', $total_bill, $mes_wa);
          $mes_wa = str_replace('{RSPHONE}', $rs_phone, $mes_wa);

          // create pdf - di aplikasi utama teramedik ==============================
          $mainurl = $base->kcfg['url'];

          $link = $mainurl."cetak.php?mod=kasir_preview_bill_printable_new&regpid=".$regpid."&pid=".$pid."&bpid=".$no_order_lama."&printable=notyet&tipe=a&dijamin=false&is_pdf=yes";

          $encode = urlencode($link);
          $link_pdf = $mainurl."makepdf.php?url=".$encode."&name_pdf=print_bill_".$no_order."&save_file=yes&type=bill";
          $session = curl_init($link_pdf);
          $response = curl_exec($session);   
          curl_close($session);
          // END - create pdf - di aplikasi utama teramedik ===============================

          $caption = "Tagihan No. Bill : ".$no_order;
          $loc_filename = $base->kcfg['url_public'].'pdf/print_bill/print_bill_'.$no_order.'.pdf';
        }
      }
    }
    else
    {
      if ($tipe == 1)
      {
        $mes_wa = str_replace('{VNORESEP}', $no_order, $mes_wa);
        $mes_wa = str_replace('{VEMAIL}', 'mail@rsmaster.com', $mes_wa);
      }
      else if ($tipe == 9 || $tipe == 10)
      {
        $sql_data = "SELECT a.peid,b.name_real as nama_pasien,b.title,c.name_real as nama_dokter,d.name_formal as poli,DATE(a.tgl_janji) as tgl_janji, a.kode_booking, e.start_hour, e.end_hour
               FROM perjanjian a
               JOIN person b ON (a.pid = b.pid)
               JOIN person c ON (a.doctor_id = c.pid)
               JOIN department d ON (a.did = d.did)
               JOIN doctor_schedule e ON (a.dsid=e.dsid)
               WHERE a.peid = $no_order";
        $rs_data = $base->dbQuery($sql_data);

        $nama_pasien = $rs_data->fields['nama_pasien'].' '.$rs_data->fields['title'];
        $mes_wa = str_replace('{NAMAPASIEN}', $nama_pasien, $mes_wa);
        $mes_wa = str_replace('{VDOKTER}', $rs_data->fields['nama_dokter'], $mes_wa);
        $mes_wa = str_replace('{VPOLI}', $rs_data->fields['poli'], $mes_wa);
        $mes_wa = str_replace('{VBOOKING}', $rs_data->fields['kode_booking'], $mes_wa);
        $mes_wa = str_replace('{VTGL_JANJI}', $dp->dbtstamp2stringina($rs_data->fields['tgl_janji']).' Pukul '.$rs_data->fields['start_hour'].".00 - ".$rs_data->fields['end_hour'].".00", $mes_wa);

        $curl = curl_init();
        $payload = [
          'phone'         => $no_wa,
          'caption'       => $mes_wa,
          'image'         => '',
        ];

        curl_setopt($curl, CURLOPT_HTTPHEADER,
          array(
                  "Authorization: ".$token,
          )
        );

        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($payload));
        curl_setopt($curl, CURLOPT_URL, $url_master."api/send-image");
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        $result = curl_exec($curl);

        curl_close($curl);
        $data_return = json_decode($result, true);
      }
    }

    // S: Send Text Only
    $curl = curl_init();
    $data = array(
      'phone'   => $no_wa,
      'message' => $mes_wa,
    );

    curl_setopt($curl, CURLOPT_HTTPHEADER,
      array(
        "Authorization: ".$token,
      )
    );
    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($curl, CURLOPT_URL, $url_master."api/send-message");
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
    $result = curl_exec($curl);

    curl_close($curl);
    // E: Send Text Only

    // S: Send File
    if ($is_send_pdf == 't')
    {
      $curl = curl_init();
      $datas = array(
        'phone'     => $no_wa,
        'caption'   => $caption,
        'document'  => $loc_filename,
      );

      curl_setopt($curl, CURLOPT_HTTPHEADER,
        array(
          "Authorization: ".$token,
        )
      );
      curl_setopt($curl, CURLOPT_URL, $url_master."api/send-document");
      curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
      curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($datas));
      curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
      curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
      $result = curl_exec($curl);

      curl_close($curl);
    }
    // E: Send File

    $data_return = json_decode($result, true);

    return $data_return;
  } /*}}}*/

 function sub_do_nothing($base)
  {
    return;
  }
}

?>
