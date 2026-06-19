<?php
require_once __DIR__ . '/../satusehat/satusehat.inc.php';

class pacs extends Modules
{
  //parameter 'base' is a caller class that extends base class
  function pacs(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("pacs: base class not loaded");
  
    //run parent's constructor
    $this->Modules();
  
    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    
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
    else return $this->sub_view_flow($base);
  }/*}}}*/
    
  function _send_data($base, $data, $tipe)/*{{{*/
  { 
    /*echo '<pre>';
    print_r($data);
    echo '</pre>';*/
    
    if(!is_array($data)) return false;
    
    // generate data ke url
    $arr_url = array();
    foreach($data as $param => $var)
    {
      $arr_url[] = $param.'='.$var;
    }   
    $url = implode('&',$arr_url);
        
    // tambah proses
    if($tipe==1) // add worklist
      $url = 'modalityworklist?'.$url;
    elseif($tipe==2) // remove worklist
      $url = 'removeworklist?'.$url;
    elseif($tipe==3) // check status
      $url = 'spsstatus/getspsstatus?'.$url;
    elseif($tipe==4) // change status
      $url = 'spsstatus/changespsstatus?'.$url;
    elseif($tipe==5)
      $url = 'statuspatient/withparampatient?'.$url;
    else
    {
      $return['status'] = 0;
      $return['status_desc'] = 'PACS : Metode tidak ditemukan ('.$tipe.')';
      return $return;
    }
        
    // tambah akses
    $link     = $base->dbgetone("SELECT pacs_cdata FROM pacs_config WHERE pacs_cname = 'url'");
    $username   = $base->dbgetone("SELECT pacs_cdata FROM pacs_config WHERE pacs_cname = 'username'");
    $password   = $base->dbgetone("SELECT pacs_cdata FROM pacs_config WHERE pacs_cname = 'password'");
        
    $url = $link.'/'.$url.'&username='.$username.'&password='.$password;
        
    $url = str_replace(' ','%20',$url);
    
    // echo $url;
    //die('<br>DIE');
            
    $process = curl_init($url);       
    curl_setopt($process, CURLOPT_RETURNTRANSFER, true);    
    $return = curl_exec($process);        
    $status = json_decode($return,true);  
    
    //echo $return;
    //die();
    
    // save history
    $rec['pacs_hprocess'] = $tipe;
    $rec['pacs_hrequest'] = $url;
    $rec['pacs_hresponse']  = $return;
    $rec['create_id']   = $this->S['userdata']->pid;
    $rec['modify_id']   = $this->S['userdata']->pid;    
    $sql = "SELECT * FROM pacs_history WHERE 1=2";
    $rs  = $base->dbQuery($sql);
    $sql = $base->db->getInsertSql($rs, $rec);    
    $ok = $base->dbQuery($sql);
    
    curl_close($process);
    return $status;
  }/*}}}*/

    function _send_satusehat_radorder($base, $regpid)
  {
    $result = array(
      'success' => true,
      'message' => '',
      'error' => ''
    );

    $sendCheck = $this->_should_send_satusehat($base, $regpid);
    if (!$sendCheck['should_send']) {
      $result['message'] = $sendCheck['reason'];
      return $result;
    } 

    $baseUrl = $base->dbGetOne("select data from configs_rs where confname like 'satusehat_service_url'");
    if (empty($baseUrl)) {
      $result['success'] = false;
      $result['error'] = 'URL layanan Satusehat tidak dikonfigurasi';
      return $result;
    }

    $endpoint = "api/sendradorder/$regpid";

    try {
      $token = Satusehat::generateToken($base, $_SESSION['userdata']->login_id, $base->kcfg['key']);
      $apiResponse = SatuSehat::sent_request($base, $endpoint, [], 'GET', $baseUrl, false, $token);
      if (is_object($apiResponse)) {
        if (!empty($apiResponse->message)) {
          $result['message'] = $apiResponse->message;
        }
        if (isset($apiResponse->ID) && isset($apiResponse->ID->Encounter)) {
          $result['encounter_id'] = $apiResponse->ID->Encounter;
        }
      }

      // Wait a moment for the API to process and log (500ms)
      usleep(500000);

      // Check logsatusehat table for success status
      // Success criteria: status_kirim = 't' (true) AND status_code = '200'
      $logCheck = $base->dbQuery("
        SELECT status_kirim, status_code, resp_error, created_at 
        FROM logsatusehat_manual 
        WHERE regpid = '".intval($regpid)."' 
          AND tipe = 'Create Encounter'
        ORDER BY created_at DESC 
        LIMIT 1
      ");

      if (!$logCheck->EOF) {
        $status_kirim = $logCheck->fields['status_kirim'];
        $status_code = $logCheck->fields['status_code'];
        $resp_error = $logCheck->fields['resp_error'];

        // Check if successful: status_kirim = true and status_code = 200
        if ($status_kirim === true || $status_kirim === 't' || $status_kirim === '1') {	
	   if ($status_code == '200' || $status_code == 200) {
            if (empty($result['message'])) {
              $result['message'] = 'Data radiologi berhasil dikirim ke Satusehat';
            }
          } else {
            $result['success'] = false;
            $result['error'] = 'Pengiriman ke Satusehat gagal. Status Code: ' . $status_code;
            if (!empty($resp_error)) {
              $result['error'] .= '. Error: ' . $resp_error;
            }
          }
        } else {
          $result['success'] = false;
          $result['error'] = 'Pengiriman ke Satusehat belum berhasil';
          if (!empty($resp_error)) {
            $result['error'] .= '. Error: ' . $resp_error;
          }
        }
      } else {
        // No log entry found yet, might still be processing
        $result['success'] = false;
        $result['error'] = 'Status pengiriman ke Satusehat belum tersedia';
      }

    } catch (\Throwable $th) {
      $result['success'] = false;
      $result['error'] = 'Error saat mengirim ke Satusehat: ' . $th->getMessage();
    }

    return $result;
  }
  
  function sub_popup_add_worklist_by_roid($base)
  {
    $roid = $this->get_var('roid');
    
    if($roid=='') $roid = -1;
    
    // cek sudah konfirmasi atau belum
    $cekis_valid = $base->dbgetone("SELECT a.is_valid FROM radiologi_order_mst a, radiologi_order b WHERE a.romid = b.romid AND b.roid =".$roid);   
    if($cekis_valid!='t')
      die('<script>alert("Order belum dikonfirmasi.");window.close();</script>'); 
    
    // Build alert messages
    $alertMessages = array();

    $return = $this->_check_status_by_roid($base, $roid);
        
    if($return['status'] == 1) // kalau sudah ada work list tidak boleh tambah baru
      die('<script>alert("Duplikat Worklist");window.close();</script>'); 
      
    $return = $this->_add_worklist_by_roid($base, $roid);
    // echo '<pre>';
    // print_r($return);
    // echo '</pre>';
      
    if($return['status'] == 0)
    {
      $msg = 'Tambah Worklist Gagal';
      echo $return['status_desc'];

      $alertMessages[] = $msg;
    }
    else{
      $msg = $return['status_desc'];

      $alertMessages[] = $msg;
      // Check Satusehat result
      if(isset($return['satusehat'])) {
        $satusehat = $return['satusehat'];
        if($satusehat['success']) {
          $alertMessages[] = '✓ ' . $satusehat['message'];
        } else {
          if(!empty($satusehat['error'])) {
            $alertMessages[] = '⚠ Satusehat: ' . $satusehat['error'];
          } else if(!empty($satusehat['message'])) {
            $alertMessages[] = 'ℹ ' . $satusehat['message'];
          }
        }
      }
    }
     
    $finalMessage = implode('\\n', $alertMessages);
    $finalMessage = addslashes($finalMessage);
    
    die('<script>alert("'.$finalMessage.'");window.opener.location.reload();window.close();</script>');
    // die('<script>alert("'.$return['status_desc'].'");window.opener.location.reload();window.close();</script>');    
  }

  function _retry_satusehat_radencounter($base, $regpid)
  {
	$status_satusehat_raw = strtolower((string)$base->dbGetOne("select data from configs_rs where confname = 'status_pengiriman_radiologi'"));
        $is_satusehat_enabled = in_array($status_satusehat_raw, array('t','true','1'), true);
        $router_as_mwl_raw = strtolower((string)$base->dbGetOne("select data from configs_rs where confname = 'radiologi_dicom_router_as_mwl'"));
        $use_dicom_router_mwl = in_array($router_as_mwl_raw, array('t','true','1'), true);
        $should_send_satusehat = false;
        $kirim_satusehat_submitted = 't';

	if ($is_satusehat_enabled) {
                 $current_flag_raw = strtolower((string)$base->dbGetOne("SELECT satusehat FROM regpatient WHERE regpid = ".$regpid));
                 $should_send_satusehat = in_array($current_flag_raw, array('t','true','1'), true);
                 if (in_array($kirim_satusehat_submitted, array('1','t','true'), true)) {
                        $kirim_satusehat_value = strtolower((string)$this->get_var('kirim_satusehat', 't', 'txt'));
                        $new_flag = in_array($kirim_satusehat_value, array('t','true','1','on'), true) ? 't' : 'f';
                        $base->dbQuery("UPDATE regpatient SET satusehat = '".$new_flag."' WHERE regpid = ".$regpid);
                        $should_send_satusehat = ($new_flag === 't');
                 }
       }

       $result = array(
	      	'success' => true,
      		'message' => '',
      		'error' => ''
       );


       if ($is_satusehat_enabled && $should_send_satusehat) {  
            $satusehatResult = $this->_send_satusehat_radencounter($base, $regpid);
            if (!$satusehatResult['success']) {
                 if ($satusehatResult['status'] == 'error') {
                      	$result['success'] = false;
			$result['error'] = 'Pengiriman ke Satusehat belum berhasil';
                 } else {
                      	$result['success'] = false;
		        $result['error'] = 'Pengiriman ke Satusehat belum berhasil';
                 }

                 $errorMessage = addslashes($errorMessage);
                 echo "<script>alert('{$errorMessage}');</script>"; 
	    }else{
		$result['success'] = true;
                $result['message'] = 'Pengiriman ke Satusehat berhasil.';

	    }
       }

       return $result;
  }

   function sub_retry_satusehat_radorder($base)
  {
    $regpid = $this->get_var('regpid', 0, 'int');
    $roid = $this->get_var('roid', 0, 'int');

    if(empty($regpid)) {
      die(json_encode(array('success' => false, 'message' => 'regpid tidak ditemukan')));
    }

    $logCheck = $base->dbQuery("SELECT status_kirim, status_code, resp_error, created_at
        FROM logsatusehat_manual
        WHERE regpid = '".intval($regpid)."'
          AND tipe = 'Create Encounter'
        ORDER BY created_at DESC
        LIMIT 1");

    if($logCheck->EOF || $logCheck->fields['status_code'] != 200){
	    $result = $this->_retry_satusehat_radencounter($base, $regpid);
    }
    

    $logCheck = $base->dbQuery("SELECT status_kirim, status_code, resp_error, created_at
        FROM logsatusehat_manual
        WHERE regpid = '".intval($regpid)."'
          AND tipe = 'Create Radiology Service Request'
        ORDER BY created_at DESC
        LIMIT 1");

    if ($logCheck->EOF || $logCheck->fields['status_code'] != 200) {
    	$result = $this->_send_satusehat_radorder($base, $regpid);
    }  

    // Return JSON response for AJAX call
    header('Content-Type: application/json');
    die(json_encode($result));
  }

  function sub_send_dicom_router_mwl($base)
  {
    $regpid = $this->get_var('regpid', 0, 'int');
    $roid = $this->get_var('roid', 0, 'int');
    $result = $this->_send_dicom_router_mwl($base, $regpid, $roid);
    header('Content-Type: application/json');
    die(json_encode($result));
  }

  function _send_satusehat_radencounter($base, $regpid)
  {
    $result = array(
      'success' => true,
      'message' => '',
      'error' => ''
    );

    $sendCheck = $this->_should_send_satusehat($base, $regpid);
    if (!$sendCheck['should_send']) {
      $result['message'] = $sendCheck['reason'];
      return $result;
    }

    $baseUrl = $base->dbGetOne("select data from configs_rs where confname like 'satusehat_service_url'");
    if (empty($baseUrl)) {
      $result['success'] = false;
      $result['error'] = 'URL layanan Satusehat tidak dikonfigurasi';
      return $result;
    }

    $endpoint = "api/sendradencounter/$regpid";

    try {
      $token = Satusehat::generateToken($base, $_SESSION['userdata']->login_id, $base->kcfg['key']);
      $apiResponse = SatuSehat::sent_request($base, $endpoint, [], 'GET', $baseUrl, false, $token);
      
      if (is_object($apiResponse)) {
        if (!empty($apiResponse->message)) {
          $result['message'] = $apiResponse->message;
        }
        if (isset($apiResponse->ID) && isset($apiResponse->ID->Encounter)) {
          $result['encounter_id'] = $apiResponse->ID->Encounter;
        }
        if ($apiResponse->status == 'error') {
          $result['success'] = false;
          $result['error'] = $apiResponse->detail;
        }

        return $result;
      }

      // Wait a moment for the API to process and log (500ms)
      usleep(500000);

      // Check logsatusehat table for success status
      // Success criteria: status_kirim = 't' (true) AND status_code = '200'
      $logCheck = $base->dbQuery("
        SELECT status_kirim, status_code, resp_error, created_at
        FROM logsatusehat_manual
        WHERE regpid = '".intval($regpid)."'
          AND tipe = 'Create Encounter'
        ORDER BY created_at DESC
        LIMIT 1
      ");

      if (!$logCheck->EOF) {
        $status_kirim = $logCheck->fields['status_kirim'];
        $status_code = $logCheck->fields['status_code'];
        $resp_error = $logCheck->fields['resp_error'];

        // Check if successful: status_kirim = true and status_code = 200
        if ($status_kirim === true || $status_kirim === 't' || $status_kirim === '1') {
          if ($status_code == '200' || $status_code == 200) {
            if (empty($result['message'])) {
              $result['message'] = 'Data encounter radiologi berhasil dikirim ke Satusehat';
            }
          } else {
            $result['success'] = false;
            $result['error'] = 'Pengiriman encounter ke Satusehat gagal. Status Code: ' . $status_code;
            if (!empty($resp_error)) {
              $result['error'] .= '. Error: ' . $resp_error;
            }
          }
        } else {
          $result['success'] = false;
          $result['error'] = 'Pengiriman encounter ke Satusehat belum berhasil';
          if (!empty($resp_error)) {
            $result['error'] .= '. Error: ' . $resp_error;
          }
        }
      } else {
        // No log entry found yet, might still be processing
        $result['success'] = false;
        $result['error'] = 'Status pengiriman encounter ke Satusehat belum tersedia';
      }
      } catch (\Throwable $th) {
      $result['success'] = false;
      $result['error'] = 'Error saat mengirim encounter ke Satusehat: ' . $th->getMessage();
    }

    return $result;
  }



  protected function _send_dicom_router_mwl($base, $regpid, $roid)
  {
    $result = array(
      'success' => false,
      'message' => '',
      'error' => ''
    );

    if (!$this->_is_dicom_router_mode($base)) {
      $result['error'] = 'Mode Dicom Router tidak aktif.';
      return $result;
    }

    if (empty($regpid) || empty($roid)) {
      $result['error'] = 'Parameter pengiriman MWL tidak lengkap.';
      return $result;
    }

    $orderInfo = $base->dbQuery("SELECT regpid, romid FROM radiologi_order WHERE roid = ".intval($roid)." LIMIT 1");
    if ($orderInfo->EOF) {
      $result['error'] = 'Order radiologi tidak ditemukan.';
      return $result;
    }
    $regpid = intval($orderInfo->fields['regpid']);
    $romid = intval($orderInfo->fields['romid']);
    $isValidRaw = strtolower((string)$base->dbGetOne("SELECT is_valid FROM radiologi_order_mst WHERE romid = ".$romid));
    if ($isValidRaw !== 't') {
      $result['error'] = 'Order belum dikonfirmasi.';
      return $result;
    }

    $sendCheck = $this->_should_send_satusehat($base, $regpid);
    if (!$sendCheck['should_send']) {
      $result['error'] = $sendCheck['reason'];
      return $result;
    }

    $baseUrl = $base->dbGetOne("select data from configs_rs where confname like 'satusehat_service_url'");
    if (empty($baseUrl)) {
      $result['error'] = 'URL layanan Satusehat tidak dikonfigurasi';
      return $result;
    }

    $endpoint = "api/sendradmwl/$regpid";

    try {
      $token = Satusehat::generateToken($base, $_SESSION['userdata']->login_id, $base->kcfg['key']);
      SatuSehat::sent_request($base, $endpoint, [], 'GET', $baseUrl, false, $token);
      usleep(500000);

      $logCheck = $base->dbQuery("
        SELECT status_kirim, status_code, resp_error, created_at
        FROM logsatusehat_manual
        WHERE regpid = '".intval($regpid)."'
          AND tipe = 'Create Radiology Service Request'
        ORDER BY created_at DESC
        LIMIT 1
      ");

      if ($logCheck->EOF) {
        $result['error'] = 'Status pengiriman MWL belum tersedia.';
        return $result;
      }

      $status_kirim = $logCheck->fields['status_kirim'];
      $status_code = $logCheck->fields['status_code'];
      $resp_error = $logCheck->fields['resp_error'];

      if (($status_kirim === true || $status_kirim === 't' || $status_kirim === '1') && ((int)$status_code === 200)) {
        $result['success'] = true;
        $result['message'] = 'Data MWL berhasil dikirim ke Dicom Router.';
        $base->dbQuery("UPDATE radiologi_order SET pacs_status = 'SCHEDULED' WHERE roid = ".intval($roid));
        $result['pacs_status'] = 'SCHEDULED';
      } else {
        $result['error'] = 'Pengiriman MWL gagal';
        if (!empty($resp_error)) {
          $result['error'] .= '. Error: '.$resp_error;
        }
      }
    } catch (\Throwable $th) {
      $result['error'] = 'Error saat mengirim MWL: '.$th->getMessage();
    }

    return $result;
  }

  protected function _is_dicom_router_mode($base)
  {
    static $cached = null;
    if ($cached === null) {
      $raw = strtolower((string)$base->dbGetOne("select data from configs_rs where confname = 'radiologi_dicom_router_as_mwl'"));
      $cached = in_array($raw, array('t', 'true', '1'), true);
    }
    return $cached;
  }
  
  function _add_worklist_by_romid($base, $romid)
  {   
    $romid = ($romid=='') ? -1 : $romid;
    
    $sql = "SELECT *  
        FROM radiologi_order
        WHERE romid = ".$romid;
    $rs = $base->dbquery($sql);
    while(!$rs->EOF)
    {
      if($rs->fields['roid']!='')
        $return = $this->_add_worklist_by_roid($base, $rs->fields['roid']);
      
      $rs->movenext();
    }
    
    return $return;
  }
  
  function _add_worklist_by_roid($base, $roid)
  {
    $roid = ($roid=='') ? -1 : $roid;
    
    $sql = "SELECT a.*, b.*,to_char(b.tgl_order,'YYYYMMDD') as tgl_order, to_char(b.tgl_order,'HH24II') as jam_order,
            d.pid, d.name_real as pasien, to_char(d.date_birth,'YYYYMMDD') as date_birth, d.sex, 
            g.rad_group_name||' - '||e.jenis_periksa as radiologi_jenis_periksa, f.name_real as dokter,
            e.pacs_modality, e.pacs_studyiuid
        FROM radiologi_order a
            JOIN radiologi_order_mst b ON a.romid = b.romid
            JOIN regpatient c ON b.regpid = c.regpid
            JOIN person d ON c.pid = d.pid
            JOIN radiologi_setup e ON a.rsid = e.rsid
            JOIN radiologi_group g ON e.rgrid = g.rgrid
            LEFT JOIN person f ON a.tester_id = f.pid
        WHERE a.roid = ".$roid;
    $rs = $base->dbquery($sql);
    
    if($rs->EOF)  
    {
      $return['status'] = 0;
      $return['status_desc'] = 'Data radiologi tidak ditemukan ('.$roid.')';
      return $return;
    }
    
    $regpid = $rs->fields['regpid'];

    $data = array();
    
    $data['PATIENTID']        = $this->get_medical_record_id($rs->fields['pid']);
    $data['PATIENTNAME']      = $rs->fields['pasien'];
    $data['PATIENTBIRTHDATE']     = date('Y-m-d',strtotime($rs->fields['date_birth']));
    $data['PATIENTGENDER']       = $rs->fields['sex'];
    $data['PATIENTTYPE']       = '';
    $data['SPSID']          = $rs->fields['roid'];
    $data['SPSSTATUS']        = 'SCHEDULED';
    $data['REQUESTPROCEDUREID']   = $rs->fields['roid'];
    $data['ACCESSIONNO']      = $rs->fields['roid'];
    //$data['studyiuid']        = $rs->fields['pacs_studyiuid'];
    $data['STUDYUID']        = $rs->fields['roid'];
    $data['STATIONAET']       = 'DCM4CHEE';
    $data['SPSSTARTDATE']       = date('Y-m-d',strtotime($rs->fields['tgl_order']));
    $data['SPSSTARTTIME']       = date('H:i',strtotime($rs->fields['jam_order']));
    $data['MODALITY']         = $rs->fields['pacs_modality'];
    $data['SCHEDULEDPERFPHYSICIAN'] = $rs->fields['dokter'];
    // bersihkan dari karakter aneh
    $data['SPSDESCRIPTION']     = str_replace('&','and',$rs->fields['radiologi_jenis_periksa']);
    $data['SPSDESCRIPTION']     = str_replace('"','',$data['SPSDESCRIPTION']);
    $data['SPSDESCRIPTION']     = str_replace("'",'',$data['SPSDESCRIPTION']);

    // $this->myprint_r($data);
                
    $return = $this->_send_data($base, $data, 1); 
    
    if($return['status'] == 1){
      $ok = $base->dbquery("UPDATE radiologi_order SET pacs_status = '".$data['spsStatus']."' WHERE roid = ".$roid);

      $satusehatResult = $this->_send_satusehat_radorder($base, $regpid);
      $return['satusehat'] = $satusehatResult;
    }
    
    return $return; 
  }

  protected function _should_send_satusehat($base, $regpid)
  {
    $statusRaw = strtolower((string)$base->dbGetOne("select data from configs_rs where confname = 'status_pengiriman_radiologi'"));
    $isIntegrationEnabled = in_array($statusRaw, array('t', 'true', '1'), true);
    if (!$isIntegrationEnabled) {
      return array(
        'should_send' => false,
        'reason' => 'Integrasi Satusehat untuk radiologi tidak aktif'
      );
    }

    $flagRaw = strtolower((string)$base->dbGetOne("select satusehat from regpatient where regpid = ".intval($regpid)));
    $isFlagEnabled = in_array($flagRaw, array('t', 'true', '1'), true);
    if (!$isFlagEnabled) {
      return array(
        'should_send' => false,
        'reason' => 'Pengiriman Satusehat dinonaktifkan untuk kunjungan ini'
      );
    }

    return array(
      'should_send' => true,
      'reason' => ''
    );
  }
  
  function _check_status_by_romid($base, $romid)
  {   
    $romid = ($romid=='') ? -1 : $romid;
        
    $sql = "SELECT *  
        FROM radiologi_order
        WHERE romid = ".$romid;
    $rs = $base->dbquery($sql);
    while(!$rs->EOF)
    {
      if($rs->fields['roid']!='')
        $return = $this->_check_status_by_roid($base, $rs->fields['roid']);
      
      $rs->movenext();
    }
    
    return $return;
  }
  
  
  function _check_status_by_roid($base, $roid)
  {   
    $roid = ($roid=='') ? -1 : $roid;
    
    $data = array();
        
    $data['recProcId']  = $roid;
    $data['spsId']    = $roid;
                
    $return = $this->_send_data($base, $data, 3);
    
    /*echo '<pre> RETURN : ';
    print_r($return);
    echo '</pre>';*/
    
    $study_link = array();
    
    if(is_array($return))
    {
      foreach($return as $row_1 => $return_1)
      {
        if($row_1 == 'patients')
        {
          if(is_array($return_1))
          {
            foreach($return_1 as $row_2 => $return_2)
            { 
              if(is_array($return_2))
              {
                foreach($return_2 as $row_3 => $return_3)
                {         
                  if($row_3 == 'studies') 
                  { 
                    if(is_array($return_3))
                    {                     
                      foreach($return_3 as $row_4 => $return_4)
                      {
                        if(is_array($return_4))
                        {                     
                          foreach($return_4 as $row_5 => $return_5)
                          {
                            if($row_5 == 'study_link')  
                            {
                              /*echo '<pre> RETURN 5 : ';
                              print_r($return_5);
                              echo '</pre>';*/                              
                              $study_link[$return_5] = $return_5;
                            }                           
                          }
                        } 
                      }
                    } 
                  }
                }
              }
            }
          }
        }
      }
    }
    
    /*echo '<pre> STUDY LINK : ';
    print_r($study_link);
    echo '</pre>';*/
    
    $count_study_link = count($study_link);   
    if($count_study_link > 0)
    {
      if($count_study_link == 1)
        $final_study_link = '';
      else
        $final_study_link = array();
      
      foreach($study_link as $row => $data)
      {
        if($count_study_link == 1)
          $final_study_link = $data;
        else
          $final_study_link[] = $data;
      }
      
      if(is_array($final_study_link))
        $final_study_link = serialize($final_study_link);
    }
    
    $link     = $base->dbgetone("SELECT pacs_cdata FROM pacs_config WHERE pacs_cname = 'url'");
    
    $final_study_link = str_replace('localhost',$link,$final_study_link);
  
    // jadinya hardcode aja, ngga ngambil dari getstatus
    $sql = "SELECT c.pid, d.pacs_studyiuid
        FROM radiologi_order a,
            radiologi_setup d,
            radiologi_order_mst b,
            regpatient c
        WHERE a.romid = b.romid AND
            a.rsid = d.rsid AND
            b.regpid = c.regpid AND
            a.roid = ".$roid;
    $rs = $base->dbquery($sql);
    
    //$studyUID = $rs->fields['pacs_studyiuid'];
    $pid = $this->get_medical_record_id($rs->fields['pid']);
    
    $final_study_link = "http://192.168.250.58:8080/oviyam2/viewer.html?patientID=".$pid."&studyUID=".$roid."&serverName=terapacs";
        
    //echo $final_study_link;
    
    if($return['status'] == 1) 
      $ok = $base->dbquery("UPDATE radiologi_order 
                  SET pacs_status = '".$return['sps_status_desc']."', 
                    pacs_study_link = '".$final_study_link."' 
                  WHERE roid = ".$roid);
    
    return $return;
  }
  
  function sub_popup_remove_worklist_by_roid($base)
  {
    $roid = $this->get_var('roid');
    
    if($roid=='') $roid = -1;
    
    // cek sudah konfirmasi atau belum
    $cekis_valid = $base->dbgetone("SELECT a.is_valid FROM radiologi_order_mst a, radiologi_order b WHERE a.romid = b.romid AND b.roid =".$roid);
    if($cekis_valid!='t')
      die('<script>alert("Order belum dikonfirmasi.");window.close();</script>'); 
      
    $return = $this->_check_status_by_roid($base, $roid);
    
    if($return['status'] == 0) // kalau tidak ada work list tidak boleh hapus
      die('<script>alert("'.$return['status_desc'].'");window.close();</script>');  
      
    $return = $this->_remove_worklist_by_roid($base, $roid);
          
    /*echo '<pre>';
    print_r($return);
    echo '</pre>';*/
        
    die('<script>alert("'.$return['status_desc'].'");window.opener.location.reload();window.close();</script>');    
  }
  
  function _remove_worklist_by_romid($base, $romid)
  {   
    $romid = ($romid=='') ? -1 : $romid;
        
    $sql = "SELECT *  
        FROM radiologi_order
        WHERE romid = ".$romid;
    $rs = $base->dbquery($sql);
    while(!$rs->EOF)
    {
      if($rs->fields['roid']!='')
        $return = $this->_remove_worklist_by_roid($base, $rs->fields['roid']);
      
      $rs->movenext();
    }
    
    return $return;
  }
    
  function _remove_worklist_by_roid($base, $roid)
  {   
    $roid = ($roid=='') ? -1 : $roid;
    
    // tidak boleh remove worklist yang sudah bukan SCHEDULED   
    $return = $this->_check_status_by_roid($base, $roid);     
    if($return['sps_status'] > 0) // kalau sudah ada work list tidak boleh tambah baru
      die('<script>alert("Worklist tidak bisa dihapus. Worklist status : '.$return['sps_status_desc'].'");window.close();</script>'); 
    
    $data = array();
      
    $data['recProcId']  = $roid;
    $data['spsId']    = $roid;
                
    $return = $this->_send_data($base, $data, 2);

    /*echo '<pre>';
    print_r($return);
    echo '</pre>';*/
    
    if($return['status'] == 1) 
      $ok = $base->dbquery("UPDATE radiologi_order SET pacs_status = '' WHERE roid = ".$roid);
    
    return $return;
  }
      
  function sub_change_status_popup($base)
  {
    $tpl = $base->_get_tpl('pacs_change_status.html');
    
    $roid = $this->get_var('roid');
    
    if($roid=='') $roid = -1;
    
    // cek sudah konfirmasi atau belum
    $cekis_valid = $base->dbgetone("SELECT a.is_valid FROM radiologi_order_mst a, radiologi_order b WHERE a.romid = b.romid AND b.roid =".$roid);
    if($cekis_valid!='t')
      die('<script>alert("Order belum dikonfirmasi.");window.close();</script>'); 
      
    $return = $this->_check_status_by_roid($base, $roid);
    
    if($return['status'] == 0) // kalau tidak ada work list tidak boleh edit
      die('<script>alert("'.$return['status_desc'].'");window.close();</script>');  
    
    $rs = $base->dbquery("SELECT b.pacs_stcode , d.rad_group_name||' - '||c.jenis_periksa as radiologi_jenis_periksa
              FROM radiologi_order a
                  LEFT JOIN pacs_status b ON a.pacs_status = b.pacs_stname
                  LEFT JOIN radiologi_setup c ON a.rsid = c.rsid
                  LEFT JOIN radiologi_group d ON c.rgrid = d.rgrid
              WHERE a.roid = ".$roid);
                    
    $curr_status = $rs->fields['pacs_stcode'];
    
    $sql_cb = "select pacs_stname,pacs_stcode from pacs_status order by pacs_stcode";
    
    $rs_cb = $base->dbquery($sql_cb);     
    $cmb = $rs_cb->getmenu2('pacs_stcode',$curr_status,false,false,0,'class="textbox"');

    $tpl->assign(array(     
      'JENISPERIKSA'  => $rs->fields['radiologi_jenis_periksa'],
      'CMBPACSSTATUS' => $cmb,
      'ROID'      => $roid,
      'SID'     => MYSID,
    ));
    
    $this->tpl = $tpl;
  }
    
  function sub_act_change_status_by_roid($base)
  {
    $roid = $this->get_var('roid');
    $pacs_stcode = $this->get_var('pacs_stcode');
    
    $return = $this->_change_status_by_roid($base, $roid, $pacs_stcode);
    
    /*echo '<pre>';
    print_r($return);
    echo '</pre>';*/
    
    die('<script>window.opener.location.reload();window.close();</script>');  
  }
  
  function _change_status_by_roid($base, $roid, $new_status)
  {
    $roid = ($roid=='') ? -1 : $roid;
    
    $data = array();
    
    // localhost:8080/mwlservlet/spsstatus/changespsstatus?recProcId=RP-1240&spsId=SPS-1240&status=0&username=nirwan&password=nirwan

    $data['recProcId']  = $roid;
    $data['spsId']    = $roid;
    $data['status']   = $new_status;
                
    $return = $this->_send_data($base, $data, 4);

    $status_name = $base->dbgetone("SELECT pacs_stname FROM pacs_status WHERE pacs_stcode = ".$new_status);
    
    /*echo '<pre>';
    print_r($return);
    echo '</pre>';*/
    
    if($return['status'] == 1) 
      $ok = $base->dbquery("UPDATE radiologi_order SET pacs_status = '".$status_name."' WHERE roid = ".$roid);
    
    return $return;
  }
  
  function _get_list_status_patient_model_by_roid($base, $roid)
  {
    $roid = ($roid=='') ? -1 : $roid;
    
    $data = array();
    
    $sql = "SELECT a.*, b.*,to_char(b.tgl_order,'YYYYMMDD') as tgl_order, to_char(b.tgl_order,'HH24II') as jam_order,
            d.pid, d.name_real as pasien, to_char(d.date_birth,'YYYYMMDD') as date_birth, d.sex, 
            g.rad_group_name||' - '||e.jenis_periksa as radiologi_jenis_periksa, f.name_real as dokter,
            e.pacs_modality, e.pacs_studyiuid
        FROM radiologi_order a
            JOIN radiologi_order_mst b ON a.romid = b.romid
            JOIN regpatient c ON b.regpid = c.regpid
            JOIN person d ON c.pid = d.pid
            JOIN radiologi_setup e ON a.rsid = e.rsid
            JOIN radiologi_group g ON e.rgrid = g.rgrid
            LEFT JOIN person f ON a.tester_id = f.pid
        WHERE a.roid = ".$roid;
    $rs = $base->dbquery($sql);
    
    if($rs->EOF)  
    {
      $return['status'] = 0;
      $return['status_desc'] = 'Data radiologi tidak ditemukan ('.$roid.')';
      return $return;
    }
    
    $data = array();
    
    // 192.168.0.13:8080/mwlservlet/statuspatient/withparampatient?username=admin&password=admin&patientId=9000-14-14-58&patientName=ANG SIN JONG&spsId=111604&spsStatus=0&recProcId=111604&startDatetime=201602152206  
    
    $data['patientId']        = $this->get_medical_record_id($rs->fields['pid']);   
    $data['patientName']      = $rs->fields['pasien'];
    $data['spsId']          = $rs->fields['roid'];
    $data['spsStatus']        = 'SCHEDULED';
    $data['recProcId']        = $rs->fields['roid'];
    $data['startDatetime']      = $rs->fields['tgl_order'].$rs->fields['jam_order'];
                        
    $return = $this->_send_data($base, $data, 5); 
        
    return $return;     
  }
  
}

?>
