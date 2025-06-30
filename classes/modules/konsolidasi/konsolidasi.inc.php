<?php
/**
 * @author Renaldi Hadisaputra
 */

loadClass('dateparse');
class konsolidasi extends Modules
{
    private $base_url;

    function konsolidasi(&$base, $submenu="") {
        if (!defined("BASE_LOADED")) die("webservice: base class not loaded");

        //run parent's constructor
        $this->modules();

        $this->base_url = $base->dbGetOne("SELECT data FROM configs_rs where confname = 'url_api_konsol'");

        if (method_exists($this,"sub_$submenu")) {
            $func = "sub_$submenu";
            $this->$func($base);
        } 
        return $this;
    }

    function sub_controller($base) {
        $submenu = $this->get_var('cmd');
        if(method_exists($this,"sub_$submenu") && $submenu!='controller') {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            return $this->sub_main($base);
        }
    }

    function sub_searchDataPatient($base){
        $from = $this->get_var('from','','txt');
        $nik = $this->get_var('nik','','txt');
        $nama = $this->get_var('nama','','txt');
        $tgl_lahir = $this->get_var('tgl_lahir','','txt');
        $pid_primary = $this->get_var('pid_primary','','txt');
        $pid_site = $this->get_var('pid_site','','txt');

        $token = $this->getToken($base);
        if(isset($token['error']) && $token['error']) {
            if($from){
                return json_encode($token);
            }else{
                die(json_encode($token));
            }
        }

        $addurl = '?r=h';
        if($nik){
            $addurl .= '&nik='.urlencode($nik);
        }
        if($nama){
            $addurl .= '&nama='.urlencode($nama);
        }
        if($tgl_lahir){
            $addurl .= '&tgl_lahir='.urlencode($tgl_lahir);
        }
        if($from){
            $addurl .= '&pid_primary='.urlencode($pid_primary);
            $addurl .= '&pid_site='.urlencode($pid_site);
            $addurl .= '&from='.urlencode($from);
        }
        
        $url = $this->base_url.'/api/pasien/get-data'.$addurl;

        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );
        
        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        if($from){
            return json_encode($response_data);
        }else{
            die(json_encode($response_data));
        }
    }

    function sub_saveDataPatient($base,$pid='',$data=[]){
        $token = $this->getToken($base);
        if($pid){
            $url = $this->base_url.'/api/pasien/edit-data';
        } else {
            $url = $this->base_url.'/api/pasien/save-data';
        }

        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );

        $fields = [
            "title", "sex", "nat_id_nr", "name_real", "birth_place", "mobile_nr1", "email",
            "addr_ktp", "zip_code_ktp", "kelurahan_ktp", "kecamatan_ktp", "kabupaten_ktp", "province_ktp",
            "blood_group", "status", "religion", "kd_kerjaan", "citizenship", "kd_last_education",
            "contact_person", "contact_relation", "contact_mobile_nr",
            "ayah", "kerja_ayah", "ibu", "kerja_ibu",
            "sutri", "kerja_sutri", "sutri_nat_id_nr",
            "contact_addr", "contact_zip", "contact_kelurahan", "contact_kecamatan",
            "contact_kabupaten", "contact_province", "date_birth", "last_education", "job"
        ];
        
        $dataPayload = [];
        
        foreach ($fields as $field) {
            if (isset($data[$field])) {
                $dataPayload[$field] = $data[$field];
            }
        }
        
        $dataPayload["create_id"] = "1"; // sementara admin
        $dataPayload["modify_id"] = "1"; // sementara admin
        $dataPayload["bid"] = 1; // sementara bid 1

        $payload = [
            "data" => $dataPayload
        ];

        if($pid){
            $payload['pid'] = $pid;
        }
        
        $options = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
        ];


        $response_data = $this->sendRequest($url, $arrheader, $options);

        $this->logData($base,$url,$payload,$response_data);

        return json_encode($response_data);
    }

    function sub_updateDataPatient($base){
        $pid = $this->get_var('pid','','txt');
        $pid_lokal = $this->get_var('pid_lokal','','txt');

        $token = $this->getToken($base);

        $addurl = '?pid='.$pid;
        $url = $this->base_url.'/api/pasien/get-data-single'.$addurl;

        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );

        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        $record = $response_data['response']['data'][0];

        $fields = [
            "title", "sex", "nat_id_nr", "name_real", "birth_place", "mobile_nr1", "email",
            "addr_ktp", "zip_code_ktp", "kelurahan_ktp", "kecamatan_ktp", "kabupaten_ktp", "province_ktp",
            "addr_str1", "zip_code", "kelurahan", "kecamatan", "kabupaten", "addr_province",
            "blood_group", "status", "religion", "kd_kerjaan", "citizenship", "kd_last_education",
            "contact_person", "contact_relation", "contact_mobile_nr",
            "ayah", "kerja_ayah", "ibu", "kerja_ibu",
            "sutri", "kerja_sutri", "sutri_nat_id_nr",
            "contact_addr", "contact_zip", "contact_kelurahan", "contact_kecamatan",
            "contact_kabupaten", "contact_province", "date_birth", "last_education", "job"
        ];

        $record = array_intersect_key($record, array_flip($fields));
        $sql = "SELECT * FROM person WHERE pid = $pid_lokal";
        $rs = $base->db->Execute($sql);
        $updateSql = $base->db->GetUpdateSQL($rs, $record,true);
        $ok = $base->dbQuery($updateSql);

        if($ok){
            $stat = 'ok';
            $msg = 'success';
        }else{
            $stat = 'error';
            $msg = 'failed';
        }

        $ret = array(
            'status' => $stat,
            'msg'    => $msg,
        );
        echo json_encode($ret);
        exit;
    }
    
    function sub_getListSite($base){
        $pid = $this->get_var('pid','','txt');
        $pid_lokal = $this->get_var('pid_lokal','','txt');

        $token = $this->getToken($base);

        $addurl = '?pid='.$pid;
        $url = $this->base_url.'/api/pasien/get-list-site'.$addurl;

        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );

        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        $data = $response_data['response']['data'];
        if(count($data) > 0){
            $stat = 'ok';
        }else{
            $stat = 'error';
        }

        $ret = array(
            'status' => $stat,
            'data'   => $data,
        );
        echo json_encode($ret);
        exit;
    }

    function sub_searchPastVisit($base){
        $from = $this->get_var('from','api','txt');
        $pid_primary = $this->get_var('pid_primary','','txt');
        $pid = $this->get_var('pid','','txt');
        $periode_dari = $this->get_var('periode_dari','','txt');
        $periode_sampai = $this->get_var('periode_sampai','','txt');

        $token = $this->getToken($base);
        if(isset($token['error']) && $token['error']) {
            if($from){
                return json_encode($token);
            }else{
                die(json_encode($token));
            }
        }

        $addurl = '?from='.$from;
        if($pid){
            $addurl .= '&pid='.urlencode($pid);
        }
        if($pid_primary){
            $addurl .= '&pid_primary='.urlencode($pid_primary);
        }
        if($periode_dari){
            $addurl .= '&periode_dari='.urlencode($periode_dari);
        }
        if($periode_sampai){
            $addurl .= '&periode_sampai='.urlencode($periode_sampai);
        }
        
        
        $url = $this->base_url.'/api/registrasi/history-visit'.$addurl;

        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );
        
        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        if($from){
            return json_encode($response_data);
        }else{
            die(json_encode($response_data));
        }
    }

    function sub_searchDataLab($base){
        $from = $this->get_var('from','api','txt');
        $pid_primary = $this->get_var('pid_primary','','txt');
        $pid = $this->get_var('pid','','txt');
        $site_initial = $this->get_var('site_initial','','txt');

        $token = $this->getToken($base);
        if(isset($token['error']) && $token['error']) {
            if($from){
                return json_encode($token);
            }else{
                die(json_encode($token));
            }
        }

        $addurl = '?from='.$from;
        if($pid){
            $addurl .= '&pid='.urlencode($pid);
        }
        if($pid_primary){
            $addurl .= '&pid_primary='.urlencode($pid_primary);
        }
        if($site_initial){
            $addurl .= '&site_initial='.urlencode($site_initial);
        }

        //$this->base_url = 'http://192.168.0.12:7466/workshop/dev_rohman';
        $url = $this->base_url.'/api/lab/order-lab'.$addurl;
        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );
        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        if($from){
            return json_encode($response_data);
        }else{
            die(json_encode($response_data));
        }
    }

    function sub_searchDataRad($base){
        $from = $this->get_var('from','api','txt');
        $pid_primary = $this->get_var('pid_primary','','txt');
        $pid = $this->get_var('pid','','txt');
        $site_initial = $this->get_var('site_initial','','txt');

        $token = $this->getToken($base);
        if(isset($token['error']) && $token['error']) {
            if($from){
                return json_encode($token);
            }else{
                die(json_encode($token));
            }
        }

        $addurl = '?from='.$from;
        if($pid){
            $addurl .= '&pid='.urlencode($pid);
        }
        if($pid_primary){
            $addurl .= '&pid_primary='.urlencode($pid_primary);
        }
        if($site_initial){
            $addurl .= '&site_initial='.urlencode($site_initial);
        }

        // $this->base_url = 'http://192.168.0.11:74/~fazril/v6/public';
        $url = $this->base_url.'/api/rad/order-rad'.$addurl;
        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );
        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        if($from){
            return json_encode($response_data);
        }else{
            die(json_encode($response_data));
        }
    }

    function sub_masterdataGetListSite($base){
	$from = $this->get_var('from','api','txt');
        $token = $this->getToken($base);
        if(isset($token['error']) && $token['error']) {
            if($from){
                return json_encode($token);
            }else{
                die(json_encode($token));
            }
        }

        $url = $this->base_url.'/api/masterdata/list-site';
        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );
        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        if($from){
            return json_encode($response_data);
        }else{
            die(json_encode($response_data));
        }
    }

    function sub_masterdataListDoctorSchedule($base){
	// PARAM
	$did = $this->get_var('did',null,'int');
	$doctor_id = $this->get_var('doctor_id',null,'int');
	$weekday = $this->get_var('weekday',null,'int');
    	$from = $this->get_var('from','api','txt');
	$sid = $this->get_var('sid',null,'int');

        $token = $this->getToken($base);
        if(isset($token['error']) && $token['error']) {
            if($from){
                return json_encode($token);
            }else{
                die(json_encode($token));
            }
        }

	$addurl = '?sid='.$sid;
	if($did){
            	$addurl .= '&did='.urlencode($did);
        }
	if($doctor_id){
		$addurl .= '&doctor_id='.urlencode($doctor_id);
	}
	if($weekday){
		$addurl .= '&weekday='.urlencode($weekday);
	}

        $url = $this->base_url.'/api/masterdata/list-schedule-doctor'.$addurl;
        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );
        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        if($from){
            return json_encode($response_data);
        }else{
            die(json_encode($response_data));
        }
    }

    function sub_masterdataListDepartment($base){
        // PARAM
        $sid = $this->get_var('sid',null,'int');
	    $from = $this->get_var('from','api','txt');

        $token = $this->getToken($base);
        if(isset($token['error']) && $token['error']) {
            if($from){
                return json_encode($token);
            }else{
                die(json_encode($token));
            }
        }

        $addurl = '?sid='.$sid;

        //$this->base_url = 'http://192.168.0.12:7466/workshop/dev_muiz';
        $url = $this->base_url.'/api/masterdata/list-department'.$addurl;
        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );
        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        if($from){
            return json_encode($response_data);
        }else{
            die(json_encode($response_data));
        }
    }

    function sub_getConfigsRs($base){
        // PARAM
        $sid = $this->get_var('sid',null,'int');
	    $from = $this->get_var('from','api','txt');
        $bid = $this->get_var('bid',null,'txt');
        $confname = $this->get_var('confname','api','txt');

        $token = $this->getToken($base);
        if(isset($token['error']) && $token['error']) {
            if($from){
                return json_encode($token);
            }else{
                die(json_encode($token));
            }
        }

        $addurl = '?sid='.$sid.'&bid='.$bid.'&confname='.$confname;

        $url = $this->base_url.'/api/masterdata/get-configs-rs'.$addurl;
        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );
        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        if($from){
            return json_encode($response_data);
        }else{
            die(json_encode($response_data));
        }
    }

    function sub_getRegSlotTime($base){
        // PARAM
        $sid = $this->get_var('sid',null,'int');
	    $from = $this->get_var('from','api','txt');
        $dsid = $this->get_var('dsid',null,'int');
        $tanggal = $this->get_var('tanggal',null,'txt');

        $token = $this->getToken($base);
        if(isset($token['error']) && $token['error']) {
            if($from){
                return json_encode($token);
            }else{
                die(json_encode($token));
            }
        }

        $addurl = '?sid='.$sid.'&dsid='.$dsid.'&tanggal='.$tanggal;

        $url = $this->base_url.'/api/registrasi/get-slot-time'.$addurl;
        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );
        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        if($from){
            return json_encode($response_data);
        }else{
            die(json_encode($response_data));
        }
    }

    function sub_cekSlot($base){
        // PARAM
        $sid = $this->get_var('sid',null,'int');
	    $from = $this->get_var('from','api','txt');
        $dsid = $this->get_var('dsid',null,'int');
        $doc_id = $this->get_var('doc_id',null,'int');
		$no_urut = $this->get_var('no_urut',null,'int');
		$reg_date = $this->get_var('reg_date',null,'txt');

        $token = $this->getToken($base);
        if(isset($token['error']) && $token['error']) {
            if($from){
                return json_encode($token);
            }else{
                die(json_encode($token));
            }
        }

        $addurl = '?sid='.$sid.'&dsid='.$dsid.'&doc_id='.$doc_id.'&no_urut='.$no_urut.'&reg_date='.$reg_date;

        $url = $this->base_url.'/api/registrasi/check-slot'.$addurl;
        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );
        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        if($from){
            return json_encode($response_data);
        }else{
            die(json_encode($response_data));
        }
    }

    function sub_masterdataListDoctor($base){
        // PARAM
        $sid = $this->get_var('sid',null,'int');
        $did = $this->get_var('did',null,'int');
	    $from = $this->get_var('from','api','txt');

        $token = $this->getToken($base);
        if(isset($token['error']) && $token['error']) {
            if($from){
                return json_encode($token);
            }else{
                die(json_encode($token));
            }
        }

        $addurl = '?sid='.$sid;

        if($did){
            $addurl .= '&did='.urlencode($did);
        }

        //$this->base_url = 'http://192.168.0.12:7466/workshop/dev_muiz';
        $url = $this->base_url.'/api/masterdata/list-doctor'.$addurl;
        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );
        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        if($from){
            return json_encode($response_data);
        }else{
            die(json_encode($response_data));
        }
    }

    function sub_masterdataListDoctorUnschedule($base){
        // PARAM
        $sid = $this->get_var('sid',null,'int');
        $doctor_id = $this->get_var('doctor_id',null,'int');
        $dsid = $this->get_var('dsid',null,'int');
        $tanggal = $this->get_var('tanggal',null,'txt');
	    $from = $this->get_var('from','api','txt');

        $token = $this->getToken($base);
        if(isset($token['error']) && $token['error']) {
            if($from){
                return json_encode($token);
            }else{
                die(json_encode($token));
            }
        }

        $addurl = '?sid='.$sid."&doctor_id=".$doctor_id."&dsid=".$dsid."&tanggal=".$tanggal;

        $url = $this->base_url.'/api/masterdata/list-unschedule-doctor'.$addurl;
        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );
        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        if($from){
            return json_encode($response_data);
        }else{
            die(json_encode($response_data));
        }
    }

    function sub_masterdataListPenjamin($base){
        // PARAM
        $sid = $this->get_var('sid',null,'int');
	    $from = $this->get_var('from','api','txt');

        $token = $this->getToken($base);
        if(isset($token['error']) && $token['error']) {
            if($from){
                return json_encode($token);
            }else{
                die(json_encode($token));
            }
        }

        $addurl = '?sid='.$sid;

        $url = $this->base_url.'/api/masterdata/list-penjamin'.$addurl;
        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );
        $response_data = $this->sendRequest($url, $arrheader);

        $this->logData($base,$url,[],$response_data);

        if($from){
            return json_encode($response_data);
        }else{
            die(json_encode($response_data));
        }
    }

    function sub_registrasiPerjanjian($base){
        // PARAM
        $sid = $this->get_var('sid',null,'int');
        $bid = $this->get_var('bid',null,'int');
	    $from = $this->get_var('from','api','txt');

        $dataPayload = array(
            "pid" => $this->get_var('pid', null, 'int'),
            "primary_pid" => $this->get_var('primary_pid', null, 'int'),
            "nama" => $this->get_var('nama', null, 'txt'),
            "alamat" => $this->get_var('alamat', null, 'txt'),
            "telp_kantor" => $this->get_var('telp_kantor', null, 'txt'),
            "birth_place" => $this->get_var('birth_place', null, 'txt'),
            "date_birth" => $this->get_var('date_birth', null, 'txt'),
            "nama_kantor" => $this->get_var('nama_kantor', null, 'txt'),
            "did" => $this->get_var('did', null, 'int'),
            "doctor_id" => $this->get_var('doctor_id', null, 'int'),
            "telp" => $this->get_var('telp', null, 'txt'),
            "create_id" => $this->get_var('create_id', null, 'int'),
            "dsid" => $this->get_var('dsid', null, 'int'),
            "ifirm_id" => $this->get_var('ifirm_id', null, 'int'),
            "sex" => $this->get_var('sex', null, 'txt'),
            "notes" => $this->get_var('notes', null, 'txt'),
            "asal_booking" => $this->get_var('asal_booking', null, 'txt'),
            "kode_booking" => $this->get_var('kode_booking', null, 'txt'),
            "no_urut" => $this->get_var('no_urut', null, 'int'),
            "urutan" => $this->get_var('urutan', null, 'int'),
            "doc_change" => $this->get_var('doc_change', null, 'int'),
            "tipe_janji" => $this->get_var('tipe_janji', 0, 'int'),
            "tgl_janji" => $this->get_var('tgl_janji', null, 'txt'),
        );

        $token = $this->getToken($base);
        if(isset($token['error']) && $token['error']) {
            if($from){
                return json_encode($token);
            }else{
                die(json_encode($token));
            }
        }

        $url = $this->base_url.'/api/registrasi/save-appointment';

        $payload = [
            "sid" => $sid,
            "bid" => $bid,
            "data" => $dataPayload
        ];

        $options = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
        ];

        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );

        $response_data = $this->sendRequest($url, $arrheader, $options);

        $this->logData($base,$url,[],$response_data);

        if($from){
            return json_encode($response_data);
        }else{
            die(json_encode($response_data));
        }
    }

    private function getToken($base) {
        $user = $base->dbGetone("SELECT data FROM configs_rs where confname = 'user_konsol'");
        $pass = $base->dbGetone("SELECT data FROM configs_rs where confname = 'pass_konsol'");
        $url = $this->base_url.'/api/get-token';


        $arrheader =  array(
            'x-username: '.$user,
            'x-password: '.$pass,
            'Accept: application/json',
            'Content-Type: application/json',
        );

        $response_data = $this->sendRequest($url, $arrheader);
        if (isset($response_data['response']['token'])) {
            return $response_data['response']['token'];
        } else {
            $err['success'] = false;
            $err['error'] = true;
            $err['message'] = 'Gagagl terhubung ke Konsol';
            return $err;
        }
    }

    private function sendRequest($url, $headers = [], $options = []) {
        $session = curl_init($url);

        curl_setopt($session, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($session, CURLOPT_CONNECTTIMEOUT, 15);
        curl_setopt($session, CURLOPT_TIMEOUT, 15);

        // Apply additional cURL options if provided
        foreach ($options as $key => $value) {
            curl_setopt($session, $key, $value);
        }

        $response = curl_exec($session);
        $httpCode = curl_getinfo($session, CURLINFO_HTTP_CODE);
        $curlError = curl_error($session);
        $curlErrno = curl_errno($session);

        curl_close($session);

        if ($curlErrno) {
            return array(
                'success' => false,
                'error' => true,
                'message' => $curlError,
                'code' => $curlErrno
            );
        }

        return json_decode($response, true);
    }

    private function logData($base,$url, $data = [], $response = []) {
        $sql_api = "INSERT INTO api_konsol_log (endpoint, data, log_response, status, created_by, created_at) 
                        VALUES('$url', '".json_encode($data)."', '".json_encode($response)."',1, ".$_SESSION['userdata']->pid.", 'NOW()')";
        $ok    = $base->dbquery($sql_api);
        return $ok;
    }
}
