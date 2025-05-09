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

        $token = $this->getToken($base);

        $addurl = '?r=h';
        if($nik){
            $addurl .= '&nik='.$nik;
        }
        if($nama){
            $addurl .= '&nama='.$nama;
        }
        if($tgl_lahir){
            $addurl .= '&tgl_lahir='.$tgl_lahir;
        }
        
        $url = $this->base_url.'/api/pasien/get-data'.$addurl;

        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );

        $response_data = $this->sendRequest($url, $arrheader);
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

        $dataPayload = [
            "title" => $data['title'],
            "sex" => $data['sex'],
            "nat_id_nr" => $data['nat_id_nr'],
            "name_real" => $data['name_real'],
            "birth_place" => $data['birth_place'],
            "mobile_nr1" => $data['mobile_nr1'],
            "email" => $data['email'],
            "addr_ktp" => $data['addr_ktp'],
            "zip_code_ktp" => $data['zip_code_ktp'],
            "kelurahan_ktp" => $data['kelurahan_ktp'],
            "kecamatan_ktp" => $data['kecamatan_ktp'],
            "kabupaten_ktp" => $data['kabupaten_ktp'],
            "province_ktp" => $data['province_ktp'],
            "blood_group" => $data['blood_group'],
            "status" => $data['status'],
            "religion" => $data['religion'],
            "kd_kerjaan" => $data['kd_kerjaan'],
            "citizenship" => $data['citizenship'],
            "kd_last_education" => $data['kd_last_education'],
            "contact_person" => $data['contact_person'],
            "contact_relation" => $data['contact_relation'],
            "contact_mobile_nr" => $data['contact_mobile_nr'],
            "ayah" => $data['ayah'],
            "kerja_ayah" => $data['kerja_ayah'],
            "ibu" => $data['ibu'],
            "kerja_ibu" => $data['kerja_ibu'],
            "sutri" => $data['sutri'],
            "kerja_sutri" => $data['kerja_sutri'],
            "sutri_nat_id_nr" => $data['sutri_nat_id_nr'],
            "contact_addr" => $data['contact_addr'],
            "contact_zip" => $data['contact_zip'],
            "contact_kelurahan" => $data['contact_kelurahan'],
            "contact_kecamatan" => $data['contact_kecamatan'],
            "contact_kabupaten" => $data['contact_kabupaten'],
            "contact_province" => $data['contact_province'],
            "date_birth" => $data['date_birth'],
            "create_id" => "1", // sementara admin
            "modify_id" => "1", // sementara admin
            "last_education" => $data['last_education'],
            "job" => $data['job'],
            "bid" => 1 // sementara
        ];

        $payload = [
            "data" => $dataPayload
        ];

        if($pid){
            $payload['pid'] = $pid;
        }

        if($pid){
            $options = [
                CURLOPT_CUSTOMREQUEST  => "PATCH",
                CURLOPT_POSTFIELDS => json_encode($payload),
            ];
        } else {
            $options = [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload),
            ];
        }


        $response_data = $this->sendRequest($url, $arrheader, $options);
        return json_encode($response_data);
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
            die('Failed to retrieve token');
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

        if (curl_errno($session)) {
            die('Curl error: ' . curl_error($session));
        }

        curl_close($session);

        return json_decode($response, true);
    }
}