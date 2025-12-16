<?php

class SatuSehat extends Modules
{
  var $tpl = '';
  var $modname = "satusehat";

  public function satusehat(&$base, $submenu="")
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
    $this->info_rs($base,$tpl);
    $this->tpl = &$tpl;
  }

  public function sub_topmenu($base)
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');

    $menus = [
      'Setup' => [
        'key', [
          'Konfigurasi' => '?mod=satusehat_subindex&cmd=config&'.MYSID,
          'Departemen Satusehat' => '?mod=satusehat_poly&cmd=poly_dept_list&'.MYSID,
          'Cek IHS Nakes & Pasien' => '?mod=satusehat_subindex&cmd=content_ihs&'.MYSID,
        ] 
      ],
      'Mapping Data' => [
        'key', [
          'Loinc Laboratorium' => '?mod=satusehat_updol_lab&cmd=updol_lab&'.MYSID,
          'Loinc Radiologi' => '?mod=satusehat_updol_rad&'.MYSID,
          'Data KFA' => [
            'key', [
              // 'Master Data Barang' => '?mod=farmasi_list_obat_barang&is_log=f&'.MYSID,
              'Master Data Barang KFA' => '?mod=satusehat_farmasi_list_obat_barang_kfa&cmd=farmasi_list_obat_barang_kfa&is_log=f&'.MYSID,
              'Upload Data KFA' => '?mod=satusehat_updol_kfa&cmd=updol_kfa&'.MYSID,
              'Master Data Satuan' => '?mod=farmasi_satuan_obat&cmd=farmasi_satuan_obat&'.MYSID,
              'Upload Satuan HL7' => '?mod=satusehat_updol_kfa&cmd=updol_satuan_kfa_hl7&'.MYSID,
            ]
          ],
        ]
      ],
      'Pengiriman Data' => [
        'key', '?mod=satusehat_subindex&cmd=pengiriman_data&' . MYSID
      ],
      'Log Pengiriman' => [
        'key', [
          'Laporan Log Satusehat' => '?mod=satusehat_report&cmd=log_satu_sehat&'.MYSID,
          'Grafik Log Satusehat' => '?mod=satusehat_report&cmd=dashboard_log_satu_sehat&'.MYSID,
        ]
      ],
      'Monitoring Dashboard Implementasi Satusehat' => [
        'img', '?mod=satusehat_subindex&cmd=monitoring_dashboard_impl_satusehat&'.MYSID,
      ],
    ];
		
    $this->set_topmenu($menus,$tpl);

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
    $versi = ['',''];

    if ($rs->EOF){
      $tpl->assign('row', '<tr><td colspan="3" style="text-align:center;">Tidak Ada Data</td></tr>');
    } else {
      while (!$rs->EOF) {
        if ($rs->fields['confname'] === 'satusehat_versi') {
          $versi = [ $rs->fields['confname'], $rs->fields['data'] ];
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
		}else {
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
    $nama = $this->get_var('nama', '', 'txt');
    $nik = $this->get_var('nik', 0, 'txt');
    $have_ihs = $this->get_var('have_ihs', 'true', 'txt');
    $tipe_ihs = $this->get_var('tipe_ihs', 1, 'int');
    $tipe_nakes_ihs = $this->get_var('tipe_nakes_ihs', 0, 'int');

    $sql_where = '';
    if ($nama) $sql_where .= " AND name_real ILIKE '%$nama%' ";
    if ($nik) $sql_where .= " AND nat_id_nr = '$nik' ";

    if ($tipe_ihs === 1) {
      $sql_where .= " AND pid < 0 ";

      if ($tipe_nakes_ihs === 0) $sql_where .= " AND (is_doctor IS TRUE OR is_nurse IS TRUE OR is_apoteker IS TRUE) ";
      else if ($tipe_nakes_ihs === 1) $sql_where .= " AND is_doctor IS TRUE ";
      else if ($tipe_nakes_ihs === 2) $sql_where .= " AND is_nurse IS TRUE ";
      else if ($tipe_nakes_ihs === 3) $sql_where .= " AND is_apoteker IS TRUE ";
    }
    else if ($tipe_ihs === 2) $sql_where .= " AND pid > 1 ";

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
  protected function sent_request($base, $endpoint, $params, $method="GET", $url="", $auth=false)
  {
    $result = $base->dbQuery("select data from configs_rs where confname like 'satusehat_host'");
    $baseUrl = $result->fields["data"] . $endpoint;

    if ($url !== "") {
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
      $token = $this->get_token($base);
      $baseUrl .= "?" . http_build_query($params);
      curl_setopt($client, CURLOPT_HTTPHEADER, array(
        "Accept: application/json",
        "Authorization: Bearer $token"
      ));
    }

    curl_setopt($client, CURLOPT_URL, $baseUrl);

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
      curl_close($client);

      throw new Exception($error->getMessage(), $error->getCode());
    }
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
        $token = $this->request_new_token($base);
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
        $token = $this->request_new_token($base);
      } catch (Exception $e) {
        throw new Exception($e->getMessage() || "Gagal mengambil token");
      }
    }

    return $token['token'];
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
      $result = $this->sent_request($base, '', $params, 'POST', $config["satusehat_host_auth"], true);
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

  protected function is_exception($var)
  {
    return is_object($var) && get_class($var) === 'Exception';
  }

  protected function response_error($message)
  {
    return json_encode(array(
      'success' => false,
      'message' => $message,
    ));
  }

  protected function response_data($message, $data)
  {
    header("HTTP/1.1 200 OK");
    return json_encode(array(
      'success' => true,
      'message' => $message,
      'data' => $data,
    ));
  }

  protected function response_success($message)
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

    $response = $this->sent_request($base, $endpoint, $params);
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

    $response = $this->sent_request($base, $endpoint, $params);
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

    $response = $this->sent_request($base, $endpoint, $params);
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

    $this->tpl =& $tpl;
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

    $radiologiSetup = $base->dbQuery("SELECT kode_rad_loinc, nama_rad_loinc, group_rad_loinc, display_rad_loinc FROM radiologi_setup WHERE rsid = {$rsid}");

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
    ));

    $this->tpl =& $tpl;
  }

  public function sub_update_satusehat_radiologi_loinc($base)
  {
    // $base->db->debug = true;

    $rsid = $this->get_var('rsid');
    $kode_rad_loinc = $this->get_var('kode_rad_loinc');
    $nama_rad_loinc = $this->get_var('nama_rad_loinc');
    $group_rad_loinc = $this->get_var('group_rad_loinc');
    $display_rad_loinc = $this->get_var('display_rad_loinc');

    $radiologiSetup = $base->dbQuery("SELECT kode_rad_loinc, nama_rad_loinc, group_rad_loinc, display_rad_loinc FROM radiologi_setup WHERE rsid = {$rsid}");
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
    $endpoint = 'fhir-r4/v1/Patient';
    $params = array(
      'identifier' => $this->get_var('identifier'),
    );

    $response = $this->sent_request($base, $endpoint, $params);
    if ($this->is_exception($response)) {
      die($this->response_error($response->getMessage()));
    }

    die($this->response_data("Berhasil mengambil data", $response));
  }

  public function sub_check_ihs_practitioner($base)
  {
    $endpoint = 'fhir-r4/v1/Practitioner';
    $params = array(
      'identifier' => $this->get_var('identifier'),
    );

    $response = $this->sent_request($base, $endpoint, $params);
    if ($this->is_exception($response)) {
      die($this->response_error($response->getMessage()));
    }

    die($this->response_data("Berhasil mengambil data", $response));
  }

  public function sub_monitoring_dashboard_impl_satusehat($base){
    $tpl = $base->_get_tpl("satu_sehat_dashboard_impl.html");
    $this->tpl = &$tpl;
  }
  
}