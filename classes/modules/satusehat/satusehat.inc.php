<?php

class SatuSehat extends Modules
{
  var $tpl = '';
  var $modname = "satusehat";

  public function satusehat(&$base, $submenu = "")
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
      $this->$func($base);
    }
  }

  public function sub_view_flow($base)
  {
    $tpl = $base->_get_tpl("module_flow.html");
    $tpl->assign('IMG', 'Satusehat Kementrian Kesehatan');
    $this->info_rs($base, $tpl);
    $this->tpl = &$tpl;
  }

  public function sub_topmenu($base)
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');

    $menus = [
      'Setup' => [
        'key',
        [
          'Konfigurasi' => '?mod=satusehat_subindex&cmd=config&' . MYSID,
          'Departemen Satusehat' => '?mod=satusehat_poly&cmd=poly_dept_list&' . MYSID,
          'Cek IHS Nakes & Pasien' => '?mod=satusehat_subindex&cmd=content_ihs&' . MYSID,
          'Terminologi' => '?mod=satusehat_subindex&cmd=terminologi&' . MYSID,
          'Query Pengiriman' => '?mod=satusehat_subindex&cmd=query_pengiriman&' . MYSID,
        ]
      ],
      'Mapping Data' => [
        'key',
        [
          'Loinc Laboratorium' => '?mod=satusehat_updol_lab&cmd=updol_lab&' . MYSID,
          'Loinc Radiologi' => '?mod=satusehat_updol_rad&' . MYSID,
          'Data KFA' => [
            'key',
            [
              // 'Master Data Barang' => '?mod=farmasi_list_obat_barang&is_log=f&'.MYSID,
              'Master Data Barang KFA' => '?mod=satusehat_farmasi_list_obat_barang_kfa&cmd=farmasi_list_obat_barang_kfa&is_log=f&' . MYSID,
              'Upload Data KFA' => '?mod=satusehat_updol_kfa&cmd=updol_kfa&' . MYSID,
              'Master Data Satuan' => '?mod=farmasi_satuan_obat&cmd=farmasi_satuan_obat&' . MYSID,
              'Upload Satuan HL7' => '?mod=satusehat_updol_kfa&cmd=updol_satuan_kfa_hl7&' . MYSID,
            ]
          ],
        ]
      ],
      'Pengiriman Data' => [
        'key', '?mod=satusehat_subindex&cmd=pengiriman_data&' . MYSID
      ],
      'Log Pengiriman' => [
        'key',
        [
          'Laporan Log Satusehat' => '?mod=satusehat_report&cmd=log_satu_sehat&' . MYSID,
          'Grafik Log Satusehat' => '?mod=satusehat_report&cmd=dashboard_log_satu_sehat&' . MYSID,
          'Laporan Log RME Nasional' => '?mod=satusehat_report&cmd=log_rme_nasional&' . MYSID,
        ]
      ],
      'Monitoring Dashboard Implementasi Satusehat' => [
        'img',
        '?mod=satusehat_subindex&cmd=monitoring_dashboard_impl_satusehat&' . MYSID,
      ],
    ];

    $this->set_topmenu($menus, $tpl);

    $this->tpl = &$tpl;
  }

  function sub_config($base)
  {
    $tpl = $base->_get_tpl('config_satusehat.html');
    $tpl->defineDynamicBlock('row');
    $rs = $base->dbQuery("SELECT data, confname, description AS ket, data_type 
                          FROM configs_rs
                          WHERE tipe_config = 'satusehat'
                          UNION
                          SELECT data, confname, keterangan AS ket, NULL AS data_type 
                          FROM configs
                          WHERE  confname IN ('pid_apoteker')
                          ORDER BY ket");
    $versi = ['', ''];

    if ($rs->EOF) {
      $tpl->assign('row', '<tr><td colspan="3" style="text-align:center;">Tidak Ada Data</td></tr>');
    } else {
      while (!$rs->EOF) {
        if ($rs->fields['confname'] === 'satusehat_versi') {
          $versi = [$rs->fields['confname'], $rs->fields['data']];
        } else {
          $tpl->assignDynamic('row', [
            'vdescription' => $rs->fields['ket'],
            'vdata' => htmlspecialchars($rs->fields['data']),
            'vdata_type' => $rs->fields['data_type'],
            'vconfname' => $rs->fields['confname'],
          ]);

          $tpl->parseConcatDynamic('row');
        }
        $rs->moveNext();
      }
    }

    $tpl->assign([
      'versi_confname_value' => $versi[0],
      'versi_data_value' => $versi[1],
    ]);

    $this->tpl = &$tpl;
  }

  function sub_act_config($base)
  {
    $payload = $this->P;

    $sql = [];
    foreach ($payload as $confname => $value) {
      $sql[] = "UPDATE configs SET data='{$value}' WHERE confname = '{$confname}'";
      $sql[] = "UPDATE configs_rs SET data='{$value}' WHERE confname = '{$confname}'";
    }

    $base->db->BeginTrans();
    $ret = $base->array_execute($sql);
    if ($ret == '') {
      $base->db->commitTrans();
      die(json_encode([
        'success' => true,
        'message' => 'Perubahan Konfigurasi Berhasil',
      ]));
    } else {
      $base->db->rollbackTrans();
      die(json_encode([
        'success' => false,
        'message' => $ret,
      ]));
    }
  }

  public function sub_content_ihs($base)
  {
    $tpl = $base->_get_tpl('cek_ihs.html');

    $this->tpl = &$tpl;
  }

  public function sub_datatable_nakes_pasien($base)
  {
    // $base->db->debug = true;

    $base->dbsetMode(ADODB_FETCH_ASSOC);
    $offset = $this->get_var('start', 0, 'int');
    $limit = $this->get_var('length', 0, 'int');
    $nama = strtolower($this->get_var('nama', '', 'txt'));
    $nik = $this->get_var('nik', 0, 'txt');
    $have_ihs = $this->get_var('have_ihs', 'true', 'txt');
    $tipe_ihs = $this->get_var('tipe_ihs', 1, 'int');
    $tipe_nakes_ihs = $this->get_var('tipe_nakes_ihs', 0, 'int');

    $sql_where = '';
    if ($nama) $sql_where .= " AND LOWER(TRIM(name_real)) LIKE '%$nama%' ";
    if ($nik) $sql_where .= " AND nat_id_nr = '$nik' ";

    if ($tipe_ihs === 1) {
      $sql_where .= " AND pid < 0 ";

      if ($tipe_nakes_ihs === 0) $sql_where .= " AND (is_doctor IS TRUE OR is_nurse IS TRUE OR is_apoteker IS TRUE) ";
      else if ($tipe_nakes_ihs === 1) $sql_where .= " AND is_doctor IS TRUE ";
      else if ($tipe_nakes_ihs === 2) $sql_where .= " AND is_nurse IS TRUE ";
      else if ($tipe_nakes_ihs === 3) $sql_where .= " AND is_apoteker IS TRUE ";
    } else if ($tipe_ihs === 2) $sql_where .= " AND pid > 1 ";

    if ($tipe_ihs === 1 && $have_ihs === 'false') $sql_where .= " AND ihs_nakes IS NULL OR ihs_nakes = '' ";
    else if ($tipe_ihs === 1 && $have_ihs === 'true') $sql_where .= " AND ihs_nakes IS NOT NULL AND ihs_nakes != '' ";
    else if ($tipe_ihs === 2 && $have_ihs === 'false') $sql_where .= " AND ihs_pasien IS NULL OR ihs_pasien = '' ";
    else if ($tipe_ihs === 2 && $have_ihs === 'true') $sql_where .= " AND ihs_pasien IS NOT NULL AND ihs_pasien != '' ";

    $sql = "SELECT 
              pid, format_rm(pid) AS no_reg, name_real, nat_id_nr, create_time, modify_time,
              is_doctor, is_nurse, is_apoteker, ihs_nakes,
              ihs_pasien 
            FROM person 
            WHERE 1 = 1 $sql_where
            ORDER BY name_real";

    $rs = $base->db->selectLimit($sql, $limit, $offset);
    $rc = $base->db->execute("SELECT COUNT(*) FROM ($sql) AS alias");

    die(json_encode([
      "draw"            => $this->get_var('draw', 0, 'int'),
      "recordsTotal"    => $rc->fields['count'],
      "recordsFiltered" => $rc->fields['count'],
      "data"            => $rs->getAll()
    ]));
  }

  public function sub_terminologi($base)
  {
    $tpl = $base->_get_tpl('satusehat_terminologi.html');

    $this->tpl = &$tpl;
  }

  public function sub_pengiriman_data($base)
  {
    $tpl = $base->_get_tpl('satusehat_pengiriman_data.html');

    $this->tpl = &$tpl;
    // Ambil dropdown dokter
    $rsDoctors = $base->dbQuery("SELECT nama, pid FROM list_dokter ORDER BY nama");
    $doctor_id = $this->get_var('doctor_id', 0, 'int');
    $doctors = $rsDoctors->GetMenu2('doctor_id', $doctor_id, true, 0, false, 'class="select2" id="doctor_id"');

    // Ambil daftar departemen
    $rsDepts = $base->dbQuery("SELECT name_short, did FROM department ORDER BY name_short");
    $dept_id = $this->get_var('dept_id', 0, 'int');
    $departments = $rsDepts->GetMenu2('dept_id', $dept_id, true, 0, false, 'class="select2" id="dept_id"');

    $tpl->assign([
      'doctors' => $doctors,
      'departments' => $departments,
    ]);
  }


  /**
   * @throws Exception
   */
  public static function sent_request($base, $endpoint, $params, $method = "GET", $url = "", $auth = false, $token = "")
  {
    $result = $base->dbQuery("select data from configs_rs where confname like 'satusehat_host'");
    $baseUrl = $result->fields["data"] . $endpoint;

    if ($url !== "") {
      if (substr($url, -1) !== '/' && strpos($url, 'accesstoken') === false) {
        $url .= '/';
      }
      $baseUrl = $url . $endpoint;
    } 

    $client = curl_init();
    curl_setopt($client, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($client, CURLOPT_CUSTOMREQUEST, $method);

    if ($auth) {
      curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query($params));
      curl_setopt($client, CURLOPT_HTTPHEADER, array(
        "Content-Type: application/x-www-form-urlencoded",
        "Accept: application/json"
      ));
    } else {
      $token = $token ? $token : self::get_token($base);
      $baseUrl .= "?" . http_build_query($params);
      curl_setopt($client, CURLOPT_HTTPHEADER, array(
        "Accept: application/json",
        "Authorization: Bearer $token"  
      ));
    }

    curl_setopt($client, CURLOPT_URL, $baseUrl);

    $batas_akses = 10; //detik
    curl_setopt($client,CURLOPT_CONNECTTIMEOUT,$batas_akses);
    curl_setopt($client,CURLOPT_TIMEOUT,$batas_akses);

    try {
      $response = curl_exec($client);

      if ($response === false) {
        throw new Exception(curl_error($client), curl_errno($client));
      }

      $decodedResponse = json_decode($response);

      if ($decodedResponse === null) {
        throw new Exception('Error decoding JSON Response');
      }

      curl_close($client);

      return $decodedResponse;
    } catch (Exception $error) {
      if (curl_errno($client) == 28) { // timeout
        $result = [
            'metadata' => [
                'message' => 'Waktu akses URL lebih dari waktu yang ditentukan !! (' . $batas_akses . ' detik)',
                'status'  => 666
            ]
        ];
        curl_close($client);
        return json_encode($result);
      }else{
        curl_close($client);

        $result = [
          'metadata' => [
              'message' => 'Error saat mengirim ke Satusehat: ' . $error->getMessage(),
              'status'  => 666
          ]
        ];
        return json_encode($result);
      } 
    }
  }

  /**
   * Panggil layanan RME Nasional (SSRME) di service satusehat.
   *
   * Token dibuat lebih dulu lewat generateToken(), lalu dipakai sebagai Bearer
   * token saat request ke endpoint. Hasilnya dinormalisasi jadi bentuk seragam
   * (success, url, message) supaya sisi browser tidak perlu tahu bentuk asli
   * response service.
   *
   * @param object $base
   * @param string $endpoint
   * @param int $pid
   * @param int $doctor_id
   * @param int $regpid
   * @return array
   */
  public static function rme_nasional_request($base, $endpoint, $pid, $doctor_id, $regpid = 0)
  {
    try {
      $baseUrl = trim((string) $base->dbGetOne(
        "select data from configs_rs where confname = 'satusehat_service_url'"
      ));

      if ($baseUrl === '') {
        throw new Exception('URL layanan Satusehat (satusehat_service_url) belum dikonfigurasi.');
      }

      $token = self::generateToken($base, $_SESSION['userdata']->login_id, $base->kcfg['key']);

      if ($token === '') {
        throw new Exception('Gagal membuat token akses layanan RME Nasional.');
      }

      $params = array(
        'pid'       => $pid,
        'doctor_id' => $doctor_id,
        'regpid'    => $regpid,
      );

      $response = self::sent_request($base, $endpoint, $params, 'POST', $baseUrl, false, $token);
    } catch (Exception $error) {
      return array('success' => false, 'url' => '', 'message' => $error->getMessage());
    }

    # saat gagal, sent_request mengembalikan JSON dalam bentuk string
    if (is_string($response)) {
      $decoded = json_decode($response);

      if ($decoded !== null) {
        $response = $decoded;
      }
    }

    $url     = self::rme_nasional_pick($response, array('url', 'link', 'consent_url', 'consent_link', 'redirect_url','verificationUrl','shlinkUrl'));
    $message = self::rme_nasional_pick($response, array('message', 'msg', 'error'));

    if ($url === '') {
      return array(
        'success' => false,
        'url'     => '',
        'message' => $message !== '' ? $message : 'Layanan RME Nasional tidak mengembalikan tautan.',
      );
    }

    return array('success' => true, 'url' => $url, 'message' => $message);
  }

  /**
   * Ambil nilai string pertama yang terisi dari response service, termasuk bila
   * nilainya dibungkus di dalam key "data" atau "metadata".
   *
   * @param mixed $response
   * @param array $keys
   * @return string
   */
  private static function rme_nasional_pick($response, $keys)
  {
    if (is_object($response)) {
      $source = get_object_vars($response);
    } elseif (is_array($response)) {
      $source = $response;
    } else {
      return '';
    }

    foreach ($keys as $key) {
      if (isset($source[$key]) && is_string($source[$key]) && trim($source[$key]) !== '') {
        return trim($source[$key]);
      }
    }

    foreach (array('data', 'metadata') as $wrapper) {
      if (isset($source[$wrapper])) {
        $nested = self::rme_nasional_pick($source[$wrapper], $keys);

        if ($nested !== '') {
          return $nested;
        }
      }
    }

    return '';
  }

  /**
   * @throws Exception
   */
  protected function get_token($base)
  {
    $result = $base->dbQuery("select data from configs_rs where confname like 'satusehat_auth_token'");
    $token = $result->fields["data"];

    if (!$token) {
      try {
        $token = self::request_new_token($base);
      } catch (Exception $e) {
        throw new Exception($e->getMessage() || "Gagal mengambil token");
      }

      return $token['token'];
    }

    $token = (array) json_decode($token);
    $tokenTime = $token['expiry_time'];
    if (!$tokenTime instanceof DateTime) {
      $tokenTime = new DateTime($tokenTime->date);
    }

    $currentTime = new DateTime();
    if ($tokenTime < $currentTime) {
      try {
        $token = self::request_new_token($base);
      } catch (Exception $e) {
        throw new Exception($e->getMessage() || "Gagal mengambil token");
      }
    }

    return $token['token'];
  }

  /**
   * Generate token for satusehat console
   *
   * @param [string] $base
   * @param [string] $login_id
   * @param [string] $base64Key
   * @return string
   */
  public static function generateToken($base, $login_id, $base64Key)
  {
    $result = $base->dbQuery("select login_name, login_pass from web_users where login_id = $login_id");
    $username = $result->fields["login_name"];
    $password = $result->fields["login_pass"];

    if (empty($username) || empty($password)) {
      return "";
    }

    if (strpos($base64Key, 'base64:') === 0) {
      $base64Key = substr($base64Key, 7);
    }

    $key = base64_decode($base64Key);

    // Generate IV using the available function
    if (function_exists('random_bytes')) {
      $iv = random_bytes(16);
    } elseif (function_exists('openssl_random_pseudo_bytes')) {
      $iv = openssl_random_pseudo_bytes(16);
    } elseif (function_exists('mcrypt_create_iv')) {
      $iv = mcrypt_create_iv(16, MCRYPT_DEV_URANDOM);
    } else {
      throw new Exception("No secure random function available");
    }

    $plaintext = $username . ':' . $password;

    // Encrypt using the available method
    if (function_exists('openssl_encrypt')) {
      $encrypted = openssl_encrypt($plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    } elseif (function_exists('mcrypt_encrypt')) {
      $encrypted = mcrypt_encrypt(MCRYPT_RIJNDAEL_128, $key, $plaintext, MCRYPT_MODE_CBC, $iv);
    } else {
      throw new Exception("No encryption function available");
    }

    $token = $iv . $encrypted;

    return base64_encode($token);
  }

  /**
   * @throws Exception
   */
  protected function request_new_token($base)
  {
    $result = $base->dbQuery("select confname, data from configs_rs where confname in ('satusehat_client_id', 'satusehat_client_key', 'satusehat_host_auth')");

    $config = array();
    while (!$result->EOF) {
      $config[$result->fields['confname']] = $result->fields['data'];
      $result->moveNext();
    }

    $params = array(
      'client_id' => $config["satusehat_client_id"],
      'client_secret' => $config["satusehat_client_key"]
    );

    try {
      $result = self::sent_request($base, '', $params, 'POST', $config["satusehat_host_auth"], true);
    } catch (Exception $error) {
      throw new Exception($error->getMessage());
    }

    $expiryDate = new DateTime();
    $expiresInSeconds = (int)$result->expires_in;
    $expiryDate->modify("+$expiresInSeconds seconds");

    $tokenData = array(
      'token' => $result->access_token,
      'expiry_time' => $expiryDate,
    );

    $encodedTokenData = json_encode($tokenData);
    try {
      $base->dbQuery("UPDATE configs_rs SET data = '$encodedTokenData' WHERE confname = 'satusehat_auth_token'");
    } catch (Exception $error) {
      throw new Exception($error->getMessage() || "Gagal menyimpan token");
    }

    return $tokenData;
  }

  protected static function is_exception($var)
  {
    return is_object($var) && get_class($var) === 'Exception';
  }

  protected static function response_error($message)
  {
    return json_encode(array(
      'success' => false,
      'message' => $message,
    ));
  }

  protected static function response_data($message, $data)
  {
    header("HTTP/1.1 200 OK");
    return json_encode(array(
      'success' => true,
      'message' => $message,
      'data' => $data,
    ));
  }

  protected static function response_success($message)
  {
    header("HTTP/1.1 200 OK");
    return json_encode(array(
      'success' => true,
      'message' => $message,
    ));
  }

  /**
   * @throws Exception
   */
  public function sub_get_products_by_type($base)
  {
    $endpoint = 'kfa/products/all';
    $params = array(
      "page" => $this->get_var("page"),
      "size" => $this->get_var("size"),
      "product_type" => $this->get_var("product_type"),
    );

    $response = static::sent_request($base, $endpoint, $params);
    if ($this->is_exception($response)) {
      die($this->response_error($response->getMessage()));
    }

    die($this->response_data("Berhasil mengambil data", $response));
  }

  /**
   * @throws Exception
   */
  public function sub_search_products($base)
  {
    $endpoint = 'kfa/products/search';
    $params = array(
      "keyword" => $this->get_var("keyword"),
    );

    $response = static::sent_request($base, $endpoint, $params);
    if ($this->is_exception($response)) {
      die($this->response_error($response->getMessage()));
    }

    die($this->response_data("Berhasil mengambil data", $response));
  }

  /**
   * @throws Exception
   */
  public function sub_get_product_detail($base)
  {
    $endpoint = 'kfa/products';
    $params = array(
      'identifier' => $this->get_var('identifier'),
      'code' => $this->get_var('code'),
    );

    $response = static::sent_request($base, $endpoint, $params);
    if ($this->is_exception($response)) {
      die($this->response_error($response->getMessage()));
    }

    die($this->response_data("Berhasil mengambil data", $response));
  }

  public function sub_edit_satusehat_laboratory_loinc($base)
  {
    $tpl = $base->_get_tpl('satusehat_laboratory_loinc_edit.html');
    $lpid = $this->get_var('lpid', 0, 'int');

    $laboratoryParam = $base->dbQuery("SELECT kode_lab_loinc, display_lab_loinc, nama_lab_loinc, kel_lab_loinc FROM laboratory_param WHERE lpid = {$lpid}");

    $tpl->assign(array(
      'Kode Satusehat' => $base->getLang('Kode Satusehat'),
      'Display Satusehat' => $base->getLang('Display Satusehat'),
      'Nama Satusehat' => $base->getLang('Nama Satusehat'),
      'Kategori Satusehat' => $base->getLang('Kategori Satusehat'),
      'Simpan' => $base->getLang('Simpan'),

      'lpid' => $lpid,
      'kode_lab_loinc' => $laboratoryParam->fields['kode_lab_loinc'],
      'display_lab_loinc' => $laboratoryParam->fields['display_lab_loinc'],
      'nama_lab_loinc' => $laboratoryParam->fields['nama_lab_loinc'],
      'kel_lab_loinc' => $laboratoryParam->fields['kel_lab_loinc'],
    ));

    $this->tpl = &$tpl;
  }

  public function sub_update_satusehat_laboratory_loinc($base)
  {
    // $base->db->debug = true;

    $lpid = $this->get_var('lpid');
    $kode_lab_loinc = $this->get_var('kode_lab_loinc');
    $display_lab_loinc = $this->get_var('display_lab_loinc');
    $nama_lab_loinc = $this->get_var('nama_lab_loinc');
    $kel_lab_loinc = $this->get_var('kel_lab_loinc');

    $laboratoryParam = $base->dbQuery("SELECT kode_lab_loinc, display_lab_loinc, nama_lab_loinc, kel_lab_loinc FROM laboratory_param WHERE lpid = {$lpid}");
    $loincUpdateQuery = $base->db->getUpdateSQL($laboratoryParam, array(
      'kode_lab_loinc' => $kode_lab_loinc,
      'display_lab_loinc' => $display_lab_loinc,
      'nama_lab_loinc' => $nama_lab_loinc,
      'kel_lab_loinc' => $kel_lab_loinc,
    ));

    try {
      $base->dbQuery($loincUpdateQuery);
      die($this->response_success('Berhasil mengubah kode satusehat'));
    } catch (Exception $e) {
      die($this->response_error('Gagal mengubah kode satusehat'));
    }
  }

  public function sub_edit_satusehat_radiologi_loinc($base)
  {
    $tpl = $base->_get_tpl('satusehat_radiologi_loinc_edit.html');
    $rsid = $this->get_var('rsid', 0, 'int');
    $from = $this->get_var('from', '', 'txt');

		if ($from == 'tindakan') {
       $radiologiSetup = $base->dbQuery("SELECT kode_rad_loinc, nama_rad_loinc, group_rad_loinc, display_rad_loinc FROM poly_tdk_list WHERE ptiid = {$rsid}");
    } else {
      $radiologiSetup = $base->dbQuery("SELECT kode_rad_loinc, nama_rad_loinc, group_rad_loinc, display_rad_loinc FROM radiologi_setup WHERE rsid = {$rsid}");
    }

    $tpl->assign(array(
      'Kode Satusehat' => $base->getLang('Kode Satusehat'),
      'Nama Satusehat' => $base->getLang('Nama Satusehat'),
      'Group Satusehat' => $base->getLang('Group Satusehat'),
      'Display Satusehat' => $base->getLang('Display Satusehat'),
      'Simpan' => $base->getLang('Simpan'),

      'rsid' => $rsid,
      'kode_rad_loinc' => $radiologiSetup->fields['kode_rad_loinc'],
      'nama_rad_loinc' => $radiologiSetup->fields['nama_rad_loinc'],
      'group_rad_loinc' => $radiologiSetup->fields['group_rad_loinc'],
      'display_rad_loinc' => $radiologiSetup->fields['display_rad_loinc'],
      'from' => $from,
    ));

    $this->tpl = &$tpl;
  }

  public function sub_update_satusehat_radiologi_loinc($base)
  {
    //$base->db->debug = true;

    $rsid = $this->get_var('rsid');
    $kode_rad_loinc = $this->get_var('kode_rad_loinc');
    $nama_rad_loinc = $this->get_var('nama_rad_loinc');
    $group_rad_loinc = $this->get_var('group_rad_loinc');
    $display_rad_loinc = $this->get_var('display_rad_loinc');
    $from = $this->get_var('from', '', 'txt');

		if ($from == 'tindakan') {
       $radiologiSetup = $base->dbQuery("SELECT kode_rad_loinc, nama_rad_loinc, group_rad_loinc, display_rad_loinc FROM poly_tdk_list WHERE ptiid = {$rsid}");
    } else {
      $radiologiSetup = $base->dbQuery("SELECT kode_rad_loinc, nama_rad_loinc, group_rad_loinc, display_rad_loinc FROM radiologi_setup WHERE rsid = {$rsid}");
    }

    $loincUpdateQuery = $base->db->getUpdateSQL($radiologiSetup, array(
      'kode_rad_loinc' => $kode_rad_loinc,
      'nama_rad_loinc' => $nama_rad_loinc,
      'group_rad_loinc' => $group_rad_loinc,
      'display_rad_loinc' => $display_rad_loinc,
    ));

    try {
      $base->dbQuery($loincUpdateQuery);
      die($this->response_success('Berhasil mengubah kode satusehat'));
    } catch (Exception $e) {
      die($this->response_error('Gagal mengubah kode satusehat'));
    }
  }

  public function sub_check_ihs_patient($base)
  {
    $params = array('identifier' => $this->get_var('identifier'));
    die($this->get_ihs($base, 'Patient', $params));
  }

  public function sub_check_ihs_practitioner($base)
  {
    $params = array('identifier' => $this->get_var('identifier'));
    die($this->get_ihs($base, 'Practitioner', $params));
  }

  public static function get_ihs($base, $type, $params)
  {
    $endpoint = "fhir-r4/v1/$type";
    $response = static::sent_request($base, $endpoint, $params);

    return self::is_exception($response) ? self::response_error($response->getMessage()) : self::response_data("Berhasil mengambil data", $response);
  }

  public function sub_monitoring_dashboard_impl_satusehat($base)
  {
    $tpl = $base->_get_tpl("satu_sehat_dashboard_impl.html");
    $this->tpl = &$tpl;
  }

  public function sub_imunisasi_detail_form($base)
  {
     //$base->db->debug = true;

    function as_option_element($rs) {
      $arr = collect_resultset($rs);

      $narr = [];

      for ($i=0; $i < count($arr); $i++) {
        $item = $arr[$i];
        $value = $item["value"];
        $label = $item["label"];
        array_push($narr, "<option value=\"".$value."\">$label</option>");
      }
      return implode('', $narr);
    };

    $var_namespace = $this->get_var('namespace', '', 'txt');
    $var_regpid = $this->get_var('regpid', '', 'int');

    // simpan static kode kfa-poa, nama barang, & exp-date langsung
    // dari sisi satusehat console tinggal mapping ulang
    $kode_vaksin = $base->dbQuery("
                        SELECT DISTINCT ON (aa.kode_brg) cc.kfa_poa   AS value,
                                cc.nama_brg     AS label,
                                aa.reff_date    AS expire
                        FROM inventory_daily aa
                                INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                                INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
                         WHERE cc.kode_benbrg = 'M017'
                                AND NULLIF(cc.kfa_poa, '') IS NOT NULL
                                AND date(aa.trans_date) <= date('now()')
                                AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  -- AND aa.vol != 0
                                AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                                AND aa.gttid IS NOT NULL
                        GROUP BY aa.kode_brg, cc.kfa_poa, cc.nama_brg, aa.reff_date
                        --HAVING SUM(COALESCE(aa.vol,0)*COALESCE(bb.isikecil,0)) > 0
                        ORDER BY aa.kode_brg, aa.reff_date DESC"); 

    $kode_dosis = $base->dbQuery("SELECT
        msu.msuid AS value,
        msu.code  AS label,
        msu.description AS description
    FROM mst_satuan_ucum msu
    WHERE msu.description like 'per%liter%'");

    $kode_program = $base->dbQuery("SELECT
      hl7g.mshid        as value,
      hl7g.msh_display  as label
    FROM mst_snomed_hl7_global hl7g
    WHERE hl7g.msh_module = 'Immunization.reasonCode'");

    $kode_kipi = $base->dbQuery("SELECT
        hl7g.mshid        as value,
        COALESCE(hl7g.msh_desc, hl7g.msh_display)  as label
    FROM mst_snomed_hl7_global hl7g
    WHERE hl7g.msh_module = 'Observation.valueCodeableConcept'
        AND LOWER(hl7g.scope) = 'imunisasi.kipi'");

    $perawat = $base->dbQuery("SELECT
      pid       as value,
      name_real as label
    FROM person
    WHERE is_nurse IS TRUE");

    $icd_10_arr = collect_resultset($base->dbQuery("SELECT
      b.kode as icd10_kode,
      b.nama as icd10_nama
    FROM patient_icd a
      INNER JOIN icd10 b ON b.icdid = a.icdid
      -- INNER JOIN icd_diagnosa c ON c.icddid = b.icddid
    WHERE a.regpid = $var_regpid"));

    $icd_10 = [];
    foreach ($icd_10_arr as $index => $entry) {
      $name = $entry['icd10_nama'];
      $code = $entry['icd10_kode'];
      array_push($icd_10, "$name / $code");
    }
    $icd_10 = implode($icd_10, "||");


    $options = [
      "vaksin" => $kode_vaksin,
      "dosis" => $kode_dosis,
      "program" => $kode_program,
      "kipi" => $kode_kipi,
      "perawat" => $perawat
    ];

    foreach($options as $key => $value) {
      $items = collect_resultset($options[$key]);
      $options[$key] = $items;
    }

    $tpl = $base->_get_tpl("satusehat_imunisasi_form.html");

    $tpl->assign([
      "FIELD_NAMESPACE" => $var_namespace,
      "OPTIONS" => json_encode($options),
      "ICD10" => $icd_10,
      "REGPID" => $var_regpid,
      "HISTORY_URL" => $base->kcfg["url"]."?mod=satusehat_form&cmd=imunisasi_history&regpid=".$var_regpid."&".MYSID,
    ]);

    $this->tpl = &$tpl;
  }

  public function sub_imunisasi_history($base)
  {
    $regpid = $this->get_var('regpid', '', 'int');

    $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
    $rs = $base->dbQuery("SELECT
        adl.create_time as create_time,
        adl.data_json   as data
      FROM askep_data_list adl
          INNER JOIN askep_list al ON al.alid = adl.alid AND al.listcode = '9808-958747'
         	INNER JOIN regpatient rp ON adl.regpid = rp.regpid
          INNER JOIN person p ON rp.pid = p.pid
      WHERE p.pid = $pid
        AND adl.create_time between (now() - '1 years'::interval) AND now()
      ORDER BY adl.create_time DESC")->GetArray();

    $result = [];
    for ($i = 0; $i < count($rs); $i++) {
      $rec = $rs[$i];

      foreach($rec as $k => $v) {
        if (is_numeric($k)){
          unset($rec[$k]);
          continue;
        }
      }

      $suffix = "_filled";
      $data = json_decode($rec["data"], true);
      foreach($data as $key => $value) {
        if ($value === "" || (substr($key, -strlen($suffix)) === $suffix && $value === "f")) {
          unset($data[$key]);
          continue;
        }
      }

      $data["create_time"] = $rec["create_time"];
      $rs[$i] = $data;
    }

    header("Content-Type: application/json");
    exit(json_encode([
      "data" => $rs
    ]));
  }

  public function sub_imunisasi_detail_form_hide($base) 
  {
    // $base->db->debug = true;

    function as_option_element_hide($rs) {
      $arr = collect_resultset($rs);

      $narr = [];

      for ($i=0; $i < count($arr); $i++) {
        $item = $arr[$i];
        $value = $item["value"];
        $label = $item["label"];
        array_push($narr, "<option value=\"".$value."\">$label</option>");
      }
      return implode('', $narr);
    };

    $var_namespace = $this->get_var('namespace', '', 'txt');
    $var_regpid = $this->get_var('regpid', '', 'int');
    $var_filled = (bool) $this->get_var('filled', '', 'int');

    $filter_poa_vaksin = [
      '93003730', '93005477', '93005208', '93004566', '93003837', '93001282', '93001283',
      '93001284', '93004972', '93004968', '93004891', '93004996', '93005778', '93004980',
      '93004983', '93004736', '93004947', '93005779', '93005781', '93005780', '93001619',
      '93001620', '93001652', '93001653', '93001639', '93001642', '93001640', '93001641',
      '93006988', '93006989', '93014731', '93001623', '93001278', '93001279', '93001560',
      '93001589', '93003763', '93002539', '93004691'
    ];
    $filter_poa_vaksin = implode(', ', array_map(function($val) {
      return "'$val'";
    }, $filter_poa_vaksin));

    $kode_vaksin = $base->dbQuery("SELECT 
      mb.kode_brg  as value, 
      mb.kfa_poa      as label 
    FROM mst_barang mb 
    WHERE mb.kfa_poa IN ($filter_poa_vaksin)");

    $kode_dosis = $base->dbQuery("SELECT
      msh.mshl7id     as value,
      msh.display_hl7 as label
    FROM mst_satuan_hl7 msh
    WHERE msh.not_selectable IS false OR
      msh.not_selectable IS NULL");

    $kode_program = $base->dbQuery("SELECT
      hl7g.mshid        as value,
      hl7g.msh_display  as label
    FROM mst_snomed_hl7_global hl7g
    WHERE hl7g.msh_module ='Imunisasi.kipi'");

    $kode_kipi = $base->dbQuery("SELECT
      hl7g.mshid        as \"value\",
      hl7g.msh_display  as label
    FROM mst_snomed_hl7_global hl7g
    WHERE hl7g.msh_module = 'imunisasi.reason'");

    $perawat = $base->dbQuery("SELECT
      pid       as value,
      name_real as label
    FROM person 
    WHERE is_nurse IS TRUE");

    $icd_10_arr = collect_resultset($base->dbQuery("SELECT
      b.kode as icd10_kode,
      b.nama as icd10_nama
    FROM patient_icd a
      INNER JOIN icd10 b ON b.icdid = a.icdid
      -- INNER JOIN icd_diagnosa c ON c.icddid = b.icddid
    WHERE a.regpid = $var_regpid"));

    $icd_10 = [];
    foreach ($icd_10_arr as $index => $entry) {
      $name = $entry['icd10_nama'];
      $code = $entry['icd10_kode'];
      array_push($icd_10, "$name / $code");
    }
    $icd_10 = implode($icd_10, "||");


    $options = [
      "vaksin" => $kode_vaksin, 
      "dosis" => $kode_dosis, 
      "program" => $kode_program, 
      "kipi" => $kode_kipi, 
      "perawat" => $perawat
    ];

    foreach($options as $key => $value) {
      $items = collect_resultset($options[$key]);
      $options[$key] = $items;
    }

    $tpl = $base->_get_tpl("satusehat_imunisasi_form.html");
    $tpl->assign([
      "FIELD_NAMESPACE" => $var_namespace,
      "DESKRIPSI" => $var_deskripsi,

      "OPTIONS" => json_encode($options),
      "ICD10" => $icd_10,
      // "KODE_VAKSIN" => as_option_element($kode_vaksin),
      // "KODE_DOSIS" => as_option_element($kode_dosis),
      // "KODE_PROGRAM" => as_option_element($kode_program),
      // "KODE_PERAWAT" => as_option_element($perawat),
      // "KODE_KIPI" => as_option_element($kode_kipi),
    ]);

    $this->tpl = &$tpl;
  }

  // FT-221882-TC90184-Penyesuaian_create_IHS[AI] START
  public function sub_get_data_create_ihs($base)
  {
    $pid = $this->get_var('pid', '', 'int');

    if (!$pid) {
      die(self::response_error('PID tidak valid'));
    }

    $sql = "SELECT
                p.pid,
                p.nat_id_nr,
                p.name_real,
                p.sex,
                TO_CHAR(p.date_birth, 'YYYY-MM-DD') AS date_birth,
                COALESCE(p.is_dead, false) AS is_dead,
                COALESCE(p.mobile_nr1, '') AS mobile_nr1,
                COALESCE(p.email, '') AS email,
                COALESCE(p.addr_ktp, '') AS addr_ktp,
                COALESCE(p.kabupaten_ktp, '') AS kabupaten_ktp,
                COALESCE(p.zip_code_ktp, '') AS zip_code_ktp,
                COALESCE(p.province_ktp, '') AS province_ktp,
                COALESCE(p.kecamatan_ktp, '') AS kecamatan_ktp,
                COALESCE(p.kelurahan_ktp, '') AS kelurahan_ktp,
                COALESCE(p.rt, 0) AS rt,
                COALESCE(p.rw, 0) AS rw,
                COALESCE(p.civil_status, '') AS civil_status,
                COALESCE(p.contact_person, '') AS contact_person,
                COALESCE(p.contact_mobile_nr, '') AS contact_mobile_nr,
                COALESCE(p.contact_relation, '') AS contact_relation,
                mc.mompid,
                mc.labor_que,
                mc.jml_kembar
            FROM person p
            LEFT JOIN mom_child mc ON mc.childpid = p.pid
            WHERE p.pid = '$pid'";

    $rs = $base->dbquery($sql);

    if ($rs->EOF) {
      die(self::response_error('Data pasien tidak ditemukan'));
    }

    $d = $rs->fields;

    $jenis     = 'nik';
    $nik_value = $d['nat_id_nr'];

    if (!empty($d['mompid'])) {
      $jenis   = 'ibu';
      $rs_ibu  = $base->dbquery("SELECT nat_id_nr FROM person WHERE pid = '{$d['mompid']}'");
      if (!$rs_ibu->EOF) {
        $nik_value = $rs_ibu->fields['nat_id_nr'];
      }
    }

    $multiple_birth = 0;
    if (!empty($d['jml_kembar']) && (int)$d['jml_kembar'] > 1 && !empty($d['labor_que'])) {
      $multiple_birth = (int)$d['labor_que'];
    }

    $kode_provinsi  = '';
    $kode_kabkota   = '';
    $kode_kecamatan = '';
    $kode_desa      = '';
    $nama_kabkota   = $d['kabupaten_ktp'];

    if (!empty($d['kelurahan_ktp']) && !empty($d['kecamatan_ktp'])) {
      $kel = str_replace("'", '', $d['kelurahan_ktp']);
      $kec = str_replace("'", '', $d['kecamatan_ktp']);
      $kab = str_replace("'", '', $d['kabupaten_ktp']);

      $sql_wil = "SELECT
                      prov.prov_id   AS kode_provinsi,
                      kab.kab_id     AS kode_kabkota,
                      kec.kec_id     AS kode_kecamatan,
                      kel.kel_id     AS kode_desa,
                      kab.kabupaten  AS nama_kabkota
                  FROM kelurahan kel
                      LEFT JOIN kecamatan kec ON kec.kec_id = kel.kec_id AND kec.kab_id = kel.kab_id AND kec.prov_id = kel.prov_id AND COALESCE(kec.is_del, false) = false
                      LEFT JOIN kabupaten kab ON kab.kab_id = kel.kab_id AND kab.prov_id = kel.prov_id AND COALESCE(kab.is_del, false) = false
                      LEFT JOIN provinsi prov ON prov.prov_id = kel.prov_id AND COALESCE(prov.is_del, false) = false
                  WHERE LOWER(kel.kelurahan) = LOWER('$kel')
                      AND LOWER(kec.kecamatan) = LOWER('$kec')
                      AND LOWER(kab.kabupaten) = LOWER('$kab')
                      AND COALESCE(kel.is_del, false) = false";

      $rs_wil = $base->dbquery($sql_wil);
      if (!$rs_wil->EOF) {
        $kode_provinsi  = $rs_wil->fields['kode_provinsi'];
        $kode_kabkota   = $rs_wil->fields['kode_kabkota'];
        $kode_kecamatan = $rs_wil->fields['kode_kecamatan'];
        $kode_desa      = $rs_wil->fields['kode_desa'];
        $nama_kabkota   = $rs_wil->fields['nama_kabkota'];
      }
    }

    $civil = strtolower(trim($d['civil_status']));
    if (strpos($civil, 'janda') !== false || strpos($civil, 'duda') !== false) {
      $marital_code    = 'W';
      $marital_display = 'Widowed';
    } elseif (strpos($civil, 'belum') !== false || strpos($civil, 'tidak') !== false) {
      $marital_code    = 'S';
      $marital_display = 'Never Married';
    } elseif (strpos($civil, 'menikah') !== false) {
      $marital_code    = 'M';
      $marital_display = 'Married';
    } else {
      $marital_code    = '';
      $marital_display = '';
    }
    $gender          = ($d['sex'] === 'm') ? 'male' : 'female';
    $is_dead         = ($d['is_dead'] === 't' || $d['is_dead'] === 'true' || $d['is_dead'] === true);

    $result = [
      'pid'                   => (int)$d['pid'],
      'jenis'                 => $jenis,
      'value'                 => $nik_value,
      'name'                  => $d['name_real'],
      'gender'                => $gender,
      'birthDate'             => $d['date_birth'],
      'deceasedBoolean'       => $is_dead,
      'multipleBirthInteger'  => $multiple_birth,
      'phone_mobile'          => $d['mobile_nr1'],
      'email'                 => $d['email'],
      'address'               => $d['addr_ktp'],
      'address_city'          => $nama_kabkota,
      'address_postal_code'   => $d['zip_code_ktp'],
      'address_province'      => (string)$kode_provinsi,
      'address_city_code'     => (string)$kode_kabkota,
      'address_district'      => (string)$kode_kecamatan,
      'address_village'       => (string)$kode_desa,
      'address_rw'            => (string)$d['rw'],
      'address_rt'            => (string)$d['rt'],
      'maritalStatus'         => $marital_code,
      'maritalStatus_display' => $marital_display,
      'contact_name'          => $d['contact_person'],
      'contact_phone'         => $d['contact_mobile_nr'],
      'contact_relationship'  => $d['contact_relation'],
    ];

    die(self::response_data('Data berhasil diambil', $result));
  }
  // FT-221882-TC90184-Penyesuaian_create_IHS[AI] END

}

function collect_resultset($rs) {
	$arr = [];
	each_resultset($rs, function($index, $record) use (&$arr) {
    $item = array();
    foreach ($record as $key => $value) {
      if (is_int($key)) continue;
      $value = mb_convert_encoding($value, "UTF-8", "UTF-8");
      $item[$key] = $value;
    }
    array_push($arr, $item);
  });

	return $arr;
}


function each_resultset($rs, closure $callback) {
  if ($rs->EOF) return;

  $index = 0;
  while(!$rs->EOF) {
    $callback($index, $rs->fields);
		$rs->moveNext();
    $n++;
  }
}
