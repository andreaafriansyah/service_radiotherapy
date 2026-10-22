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

        $site_initial = $base->dbGetOne("SELECT data from configs_rs where confname = 'inisial_site'");
        $addurl .= '&initial_site='.urlencode($site_initial);
        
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
	   //if($this->S['userdata']->pid ==1 ) $base->db->debug = true;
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

    // ditambahkan penyesuaian karena lemot by man
    function sub_getCPPT($base){
        // if($this->S['userdata']->pid==1)$base->db->debug = true;
        $from = $this->get_var('from','api','txt');
        $pid_primary = $this->get_var('pid_primary','','txt');
        $pid = $this->get_var('pid','','txt');
        $regpid = $this->get_var('regpid','','txt');
	$page = $this->get_var('page','1','int');
        $limit = $this->get_var('limit','5','int');
        if ($page < 1) $page = 1;
        if ($limit < 1) $limit = 5;
        $all = $this->get_var('all','f','txt');
        $sdate = $this->get_var('sdate','','txt');
        $edate = $this->get_var('edate','','txt');
        $tipe_user = $this->get_var('tipe_user','','txt');
        // 0 = Semua tipe user
        // 1 = Dokter
        // 2 = Perawat
        // 3 = Farmasi Klinis
        // 4 = Fisioterapi
        // 5 = Speech Terapist
        // 6 = Occupation Terapist
        // 7 = Gizi

        if($all == 'f'){ //INI KODINGAN BAWAAN SENTRA MEDIKA NYA TIDAK SAYA RUBAH
            $condition = '';
            $condition2 = '';
            $wh = '1=1';
            $wh2 = '1=1';

            $regis = $base->dbQuery("SELECT is_inpatient,pid FROM regpatient WHERE regpid = $regpid");
            $is_inp = $regis->fields['is_inpatient'];
            $rm = $regis->fields['pid'];

            if ( $rm ){
                $condition .= " AND b.pid = $rm  AND b.regpid = $regpid";
		$condition2 .= " AND b.pid = $rm  AND b.regpid = $regpid";
            }
            if ( $is_inp == 't' )
            {
                if($sdate && $edate){
                    $condition .= " AND date(tgl_kunjungan) BETWEEN date('".$sdate."') AND date('".$edate."')";
                    $condition2 .= " AND date(a.create_time) BETWEEN date('".$sdate."') AND date('".$edate."')";
                }
                if($tipe_user){
                    switch ($tipe_user) {
                        case '1':
                            $wh = '1=1';
                            $wh2 = '1=2';
                            break;
                        case '2':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_farmasi = 'f' AND is_fisioterapi = 'f' AND is_gizi = 'f' AND is_speech = 'f' AND is_occupation = 'f'";
                            break;
                        case '3':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_farmasi = 't'";
                            break;
                        case '4':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_fisioterapi = 't'";
                            break;
                        case '5':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_speech = 't'";
                            break;
                        case '6':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_occupation = 't'";
                            break;
                        case '7':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_gizi = 't'";
                            break;
                        default:
                            $wh = '1=1';
                            $wh2 = '1=1';
                            break;
                    }
                }
                $q = "SELECT 
                            a.pid AS doctor_id,a.subjective,a.objective,a.assesment,a.planning,a.intruksi,
                            a.is_verif, -- readback
                            NULL AS verif_date,NULL AS verif_time,get_name(a.verif_by) AS verif_by, -- readback
                            a.tgl_kunjungan AS diagnosa_date,TO_CHAR(a.tgl_kunjungan, 'DD Month YYYY') AS diag_date,TO_CHAR(a.tgl_kunjungan, 'HH24:MI:SS') AS diag_time,
                            a.kdid AS id,get_name(a.pid) AS doctor,'Dokter' AS source,NULL AS gambar,
                            a.verif_by AS verif_id, -- readback
                            a.rev,TO_CHAR(a.modify_time, 'DD Month YYYY') AS diag_date_ori,TO_CHAR(a.modify_time, 'HH24:MI:SS') AS diag_time_ori,
                            (CASE WHEN a.modify_id <> 0 THEN get_name(a.modify_id) ELSE '' END) AS modified_by,a.regpid AS regpid_from, -- hapus_soap_dokter
                            -- FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: kolom penyeimbang UNION dengan tabel sbar
                            NULL::integer AS verifikator_id,NULL::varchar AS verifikator_name,FALSE AS tbak_baca_ulang,FALSE AS tbak_konfirmasi
                        FROM kunjungan_dokter a
                        INNER JOIN regpatient b ON b.regpid = a.regpid
			WHERE $wh AND a.status IS NULL $condition	
                        UNION ALL
                        SELECT 
                            a.create_id AS doctor_id,a.subjective,a.objective,a.assesment,a.planning,a.intruksi,a.is_verif,
                            TO_CHAR(a.verif_time, 'DD Month YYYY') AS verif_date,TO_CHAR(a.verif_time, 'HH24:MI') AS verif_time,
                            get_name(a.verif_by) AS verif_by,a.create_time AS diagnosa_date,TO_CHAR(a.create_time, 'DD Month YYYY') AS diag_date,
                            TO_CHAR(a.create_time, 'HH24:MI:SS') AS diag_time,a.catperid AS id,
                            get_name(a.create_id::integer) AS doctor,
                            (CASE 
                                WHEN a.is_farmasi = 't' THEN 'Farmasi Klinis' 
                                WHEN a.is_fisioterapi = 't' THEN 'Fisioterapi' 
                                WHEN a.is_gizi = 't' THEN 'Gizi' 
                                WHEN a.is_speech = 't' THEN 'Speech Therapist' -- task_soap_perawat
                                WHEN a.is_occupation = 't' THEN 'Occupation Therapist' -- task_soap_perawat
                                ELSE 'Perawat' 
                            END) AS source,
                            NULL AS gambar,a.verif_by AS verif_id, -- readback
                            a.rev,TO_CHAR(a.modify_time, 'DD Month YYYY') AS diag_date_ori,TO_CHAR(a.modify_time, 'HH24:MI:SS') AS diag_time_ori,
                            (CASE WHEN a.modify_id <> 0 THEN get_name(a.modify_id) ELSE '' END) AS modified_by,a.regpid AS regpid_from, -- hapus_soap_dokter
                            -- FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: kolom penyeimbang UNION dengan tabel sbar
                            NULL::integer AS verifikator_id,NULL::varchar AS verifikator_name,FALSE AS tbak_baca_ulang,FALSE AS tbak_konfirmasi
                        FROM ops_catper a
                        INNER JOIN regpatient b ON b.regpid = a.regpid
			WHERE $wh2 $condition2	
                    ";
            }
            else
            {
                if($sdate && $edate){
                    $condition .= " AND date(diag_date) BETWEEN date('".$sdate."') AND date('".$edate."')";
                }
                if($tipe_user){
                    switch ($tipe_user) {
                        case '1':
                            $wh = '1=1';
                            $wh2 = '1=2';
                            break;
                        case '2':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_farmasi = 'f' AND is_fisio = 'f' AND is_gizi = 'f' AND is_speech = 'f' AND is_occupation = 'f'";
                            break;
                        case '3':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_farmasi = 't'";
                            break;
                        case '4':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_fisio = 't'";
                            break;
                        case '5':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_speech = 't'";
                            break;
                        case '6':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_occupation = 't'";
                            break;
                        case '7':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_gizi = 't'";
                            break;
                        default:
                            $wh = '1=1';
                            $wh2 = '1=1';
                            break;
                    }
                }
                $q = "SELECT 
                            a.doctor_id,a.subjective,a.objective,a.assesment,a.planning,
                            a.intruksi,a.is_verif, -- readback
                            TO_CHAR(a.verif_time, 'DD Month YYYY') AS verif_date,TO_CHAR(a.verif_time, 'HH24:MI') AS verif_time,
                            get_name(a.verif_by) AS verif_by,a.diag_date AS diagnosa_date,
                            TO_CHAR(a.diag_date, 'DD Month YYYY') AS diag_date,TO_CHAR(a.diag_date, 'HH24:MI:SS') AS diag_time,
                            a.odid AS id,get_name(a.doctor_id) AS doctor,'Dokter' AS source,a.odid AS gambar,
                            a.verif_by AS verif_id, -- readback
                            a.rev,TO_CHAR(a.modify_time, 'DD Month YYYY') AS diag_date_ori,
                            TO_CHAR(a.modify_time, 'HH24:MI:SS') AS diag_time_ori,
                            (CASE WHEN a.modify_id <> 0 THEN get_name(a.modify_id) ELSE '' END) AS modified_by,a.regpid AS regpid_from, -- hapus_soap_dokter
                            -- FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: kolom penyeimbang UNION dengan tabel sbar
                            NULL::integer AS verifikator_id,NULL::varchar AS verifikator_name,FALSE AS tbak_baca_ulang,FALSE AS tbak_konfirmasi
                        FROM ops_diagnosa a
                        INNER JOIN regpatient b ON b.regpid = a.regpid
                        WHERE $wh $condition
                        AND a.is_perawat IS FALSE
                        UNION ALL
                        SELECT 
                            a.create_id AS doctor_id,a.subjective,a.objective,a.assesment,a.planning,a.intruksi,a.is_verif,
                            TO_CHAR(a.verif_time, 'DD Month YYYY') AS verif_date,
                            TO_CHAR(a.verif_time, 'HH24:MI') AS verif_time,
                            get_name(a.verif_by) AS verif_by,a.diag_date AS diagnosa_date,
                            TO_CHAR(a.diag_date, 'DD Month YYYY') AS diag_date,
                            TO_CHAR(a.diag_date, 'HH24:MI:SS') AS diag_time,a.odpid AS id,get_name(a.create_id) AS doctor,
                            -- myTask : soap perawat dept
                            (CASE 
                                WHEN a.is_farmasi = 't' THEN 'Farmasi Klinis' 
                                WHEN a.is_fisio = 't' THEN 'Fisioterapi' 
                                WHEN a.is_gizi = 't' THEN 'Gizi' 
                                WHEN a.is_speech = 't' THEN 'Speech Therapist'
                                WHEN a.is_occupation = 't' THEN 'Occupation Therapist'
                                ELSE 'Perawat' 
                            END) AS source,NULL AS gambar,a.verif_by AS verif_id, -- readback
                            a.rev,TO_CHAR(a.modify_time, 'DD Month YYYY') AS diag_date_ori,TO_CHAR(a.modify_time, 'HH24:MI:SS') AS diag_time_ori,
                            (CASE WHEN a.modify_id <> 0 THEN get_name(a.modify_id) ELSE '' END) AS modified_by,a.regpid AS regpid_from, -- hapus_soap_dokter
                            -- FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: kolom penyeimbang UNION dengan tabel sbar
                            NULL::integer AS verifikator_id,NULL::varchar AS verifikator_name,FALSE AS tbak_baca_ulang,FALSE AS tbak_konfirmasi
                        FROM ops_diagnosa_perawat a
                        INNER JOIN regpatient b ON b.regpid = a.regpid
                        WHERE $wh2 $condition2
                    ";
            }
            // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START
            // sertakan SBAR ke feed Catatan Terintegrasi, disamakan dengan alur use_konsol == 'f' di patient_notes.php.
            // kondisi dibuat terpisah karena tabel sbar hanya punya create_time (tidak ada tgl_kunjungan/diag_date)
            $conditionSbar = '';
            if ( $rm )
                $conditionSbar .= " AND b.pid = $rm AND b.regpid = $regpid";
            if ( $sdate && $edate )
                $conditionSbar .= " AND date(a.create_time) BETWEEN date('".$sdate."') AND date('".$edate."')";

            // SBAR bukan milik satu profesi tertentu, jadi hanya ikut tampil saat filter tipe user = Semua
            $whSbar = $tipe_user ? '1=2' : '1=1';

            $q .= " UNION ALL
                        SELECT
                            a.create_id AS doctor_id,a.situation AS subjective,a.background AS objective,a.assesment,a.recommendation AS planning,
                            NULL AS intruksi,FALSE AS is_verif,
                            NULL AS verif_date,NULL AS verif_time,NULL AS verif_by,
                            a.create_time AS diagnosa_date,TO_CHAR(a.create_time, 'DD Month YYYY') AS diag_date,
                            TO_CHAR(a.create_time, 'HH24:MI:SS') AS diag_time,
                            a.sbarid AS id,get_name(a.create_id) AS doctor,'SBAR' AS source,NULL::integer AS gambar,
                            NULL::integer AS verif_id,
                            0 AS rev,TO_CHAR(a.modify_time, 'DD Month YYYY') AS diag_date_ori,TO_CHAR(a.modify_time, 'HH24:MI:SS') AS diag_time_ori,
                            (CASE WHEN a.modify_id IS NOT NULL THEN get_name(a.modify_id) ELSE '' END) AS modified_by,a.regpid AS regpid_from,
                            a.verifikator_id,get_name(a.verifikator_id) AS verifikator_name,a.tbak_baca_ulang,a.tbak_konfirmasi
                        FROM sbar a
                        INNER JOIN regpatient b ON b.regpid = a.regpid
                        WHERE $whSbar $conditionSbar
                    ";
            // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END

            $user = $_SESSION['userdata']->pid;
            $cekConfigPmk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'limitasi_revisi_soap'");
            $cekAuthUserRev = $base->dbGetOne("SELECT autid FROM auth WHERE pid = $user AND autgid = 30");

	    $offset = ($page - 1) * $limit;
            $q = "SELECT * FROM ($q) x ORDER BY x.diagnosa_date DESC LIMIT $limit OFFSET $offset";
            $r = $base->dbQuery($q);
            $inc = 1;
            $data = array();

            // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START
            // ambil semua log verifikasi/revisi SBAR sekaligus (bukan query di dalam loop)
            $sbar_logs_by_id = array();
            $rs_sbar_log = $base->dbQuery("SELECT l.sbarid, l.tipe, l.catatan, get_name(l.create_id) as petugas
                                              , to_char(l.create_time,'DD FMMonth YYYY HH24:MI:SS') as tgl
                                            FROM sbar_log l
                                            INNER JOIN sbar s ON s.sbarid = l.sbarid
                                            WHERE s.regpid = ".intval($regpid)."
                                            ORDER BY l.create_time ASC");
            while ( !$rs_sbar_log->EOF )
            {
                $sbar_logs_by_id[$rs_sbar_log->fields['sbarid']][] = array(
                    'tipe'         => $rs_sbar_log->fields['tipe'],
                    'tipeLabel'    => $rs_sbar_log->fields['tipe'] == 'verifikasi' ? 'Verifikasi' : 'Revisi',
                    'isVerifikasi' => $rs_sbar_log->fields['tipe'] == 'verifikasi',
                    'catatan'      => $rs_sbar_log->fields['catatan'],
                    'petugas'      => $rs_sbar_log->fields['petugas'],
                    'tgl'          => $rs_sbar_log->fields['tgl'],
                );
                $rs_sbar_log->moveNext();
            }
            // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END
    
            while( !$r->EOF )
            {
                $sub = $obj = $ass = $pla = $int = array();

                // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START
                // SBAR dianggap selesai jika sudah Verifikasi ATAU Revisi (bisa pilih salah satu)
                $is_sbar             = $r->fields['source'] == 'SBAR';
                $sbar_log_row        = isset($sbar_logs_by_id[$r->fields['id']]) ? $sbar_logs_by_id[$r->fields['id']] : array();
                $sbar_ada_revisi     = false;
                $sbar_tgl_verifikasi = '';
                if ( $is_sbar )
                {
                    foreach ( $sbar_log_row as $sbar_log_item )
                    {
                        if ( $sbar_log_item['tipe'] == 'revisi' )
                            $sbar_ada_revisi = true;
                        $sbar_tgl_verifikasi = $sbar_log_item['tgl']; // log terakhir (urut ASC) = tanggal jam Verifikasi/Revisi terbaru
                    }
                }
                else
                {
                    $sbar_log_row = array();
                }
                // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END

                ### PARSING SUBJECTIVE
                if ( $r->fields['source'] != 'Dokter' )
                {
                    $r->fields['subjective'] = htmlentities($r->fields['subjective']);
                    $r->fields['objective'] = htmlentities($r->fields['objective']);
                    $r->fields['assesment'] = htmlentities($r->fields['assesment']);
                    $r->fields['planning'] = htmlentities($r->fields['planning']);
                    $r->fields['intruksi'] = htmlentities($r->fields['intruksi']);
                }
        
                $cchpi  = $this->getContents($r->fields['subjective'],'[CCHPI]','[/CCHPI]');
                // FT-246523-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
                $cchpi_ss = $this->getContents($r->fields['subjective'],'[CCHPI_SS]','[/CCHPI_SS]');
                // FT-246523-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
                $pmh    = $this->getContents($r->fields['subjective'],'[PMH]','[/PMH]');
                $psh    = $this->getContents($r->fields['subjective'],'[PSH]','[/PSH]');
                $alergi = $this->getContents($r->fields['subjective'],'[ALERGI]','[/ALERGI]');
                $s_other= $this->getContents($r->fields['subjective'],'[OTHER]','[/OTHER]');
                $exist  = false;
                
                # ADD TO ARRAY IF DATA EXIST
                if ( isset($cchpi[0]) )
                {
                    $exist = true;
                    $sub['cc_hpi'] = array('data_cc_hpi' => trim($cchpi[0]));
                }

                // FT-246523-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
                if ( isset($cchpi_ss[0]) && trim($cchpi_ss[0]) != '' )
                {
                    $exist = true;
                    $sub['cc_hpi_ss'] = array('data_cc_hpi_ss' => trim($cchpi_ss[0]));
                }
                // FT-246523-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
        
                if ( isset($pmh[0]) )
                {
                    $exist = true;
                    $sub['pmh'] = array('data_pmh' => trim($pmh[0]));
                }
                
                if ( isset($psh[0]) )
                {
                    $exist = true;
                    $sub['psh'] = array('data_psh' => trim($psh[0]));
                }
        
                if ( isset($alergi[0]) )
                {
                    $exist = true;
                    $sub['alergi'] = array('data_alergi' => trim($alergi[0]));
                }
        
                # fix_other
                if ( isset($s_other[0]) )
                {
                    $exist = true;
                    $sub['other'] = array('data_other' => trim($s_other[0]));
                }
        
                if ( !$exist ){
                    $sub['data_subjective'] = trim($r->fields['subjective']);
                }
        
                if($is_sbar){ // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]
                    $sub['sub_text'] = 'SITUATION';
                }else if($r->fields['source'] == 'Gizi'){
                    $sub['sub_text'] = 'ASSESMENT';
                }else{
                    $sub['sub_text'] = 'SUBJECTIVE';
                }
                ### END SUBJECTIVE
        
                ### PARSING OBJECTIVE
                # GET CONTENT BETWEEN CERTAIN TAGS
                $vital  = $this->getContents($r->fields['objective'],'[VITAL]','[/VITAL]');
                $pexam  = $this->getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]');
                $sexam  = $this->getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]');
                $obser  = $this->getContents($r->fields['objective'],'[OBSER]','[/OBSER]');
                $o_other= $this->getContents($r->fields['objective'],'[OTHER]','[/OTHER]');
                $refraksi = $this->getContents($r->fields['objective'],'[REFRAKSI]','[/REFRAKSI]');
                $o_lainnya= $this->getContents($r->fields['objective'],'[O_LAINNYA]','[/O_LAINNYA]');
                $imgs   = $r->fields['gambar'];
        
        
        
                $exist  = false;
                
                # ADD TO ARRAY IF DATA EXIST
        
                /* [TID: 56618]> JPR: NEW ASSESMENT */
                if ( isset($o_lainnya[0]) )
                {
                    $exist = true;
                    $obj['O_LAINNYA'] = array('o_lainnya' => trim($o_lainnya[0]));
                }
                /* [TID: 56618]< JPR: NEW ASSESMENT */
            
                if ( isset($vital[0]) )
                {
                    $exist = true;
                    $obj['vital'] = array('data_vital' => trim($vital[0]));
                }
        
                if ( isset($pexam[0]) )
                {
                    $exist = true;
                    /*if($imgs)
                    {
                    $data_img = $base->dbGetOne("SELECT image FROM ops_diagnosa WHERE odid = " . $imgs);
                    if ( $data_img != 'null' || strlen($data_img) > 4 )
                        $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"Lihat Gambar","odids"=>$r->fields['gambar']);
                    else
                        $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"","odids"=>0);
        
                    }
                    else
                    {*/
                    $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"","odids"=>0);
                    #}
                }
        
                if ( $imgs )
                {
                    $data_img = $base->dbGetOne("SELECT image FROM ops_diagnosa WHERE odid = " . $imgs);
                    if ( $data_img != 'null' || strlen($data_img) > 4 )
                    {
                    $obj['data_gambar'] = array('img' => 'Lihat Gambar', 'odids' => $r->fields['gambar']);
                    }
                }
                
                if ( isset($sexam[0]) )
                {
                    $exist = true;
                    $obj['sexam'] = array('data_sexam' => trim($sexam[0]));
                }
        
                if ( isset($obser[0]) )
                {
                    $exist = true;
                    $obj['obser'] = array('data_obser' => trim($obser[0]));
                }
        
                # fix_other
                if ( isset($o_other[0]) )
                {
                    $exist = true;
                    $obj['other'] = array('data_other' => trim($o_other[0]));
                }
        
                if ( isset($refraksi[0]) )
                {
                    $exist = true;
                    $obj['refraksi'] = array('data_refraksi' => trim($refraksi[0]));
                }
        
                if ( !$exist ){
                    $obj['data_objective'] = trim($r->fields['objective']);
                }
        
                if($is_sbar){ // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]
                        $obj['obj_text'] = 'BACKGROUND';
                    }else if($r->fields['source'] == 'Gizi'){
                        $obj['obj_text'] = 'DIAGNOSIS';
                    }else{
                        $obj['obj_text'] = 'OBJECTIVE';
                    }
                ### END OBJECTIVE
        
                ### PARSING ASSESMENT
                # GET CONTENT BETWEEN CERTAIN TAGS
                $diagnosis  = $this->getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
                $problem    = $this->getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]');
                $pnote      = $this->getContents($r->fields['assesment'],'[PNOTE]','[/PNOTE]');
                $a_other    = $this->getContents($r->fields['assesment'],'[OTHER]','[/OTHER]');
                $diagnosis_freetext  = $this->getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]'); //[TID: 56518]
                $a_lainnya = $this->getContents($r->fields['assesment'],'[A_LAINNYA]','[/A_LAINNYA]');
                $exist  = false;
                
                # ADD TO ARRAY IF DATA EXIST
                /* [TID: 56518]> JPR: NEW DIAGNOSIS FREE TEXT */
                if ( isset($diagnosis_freetext[0]) )
                {
                    $exist = true;
                    $ass['diagnosis_freetext'] = array('diagnosis_freetext' => trim($diagnosis_freetext[0]));
                }
                /* [TID: 56518]< JPR: NEW DIAGNOSIS FREE TEXT */
        
                /* [TID: 56618]> JPR: NEW ASSESMENT */
                if ( isset($a_lainnya[0]) )
                {
                    $exist = true;
                    $ass['A_LAINNYA'] = array('a_lainnya' => trim($a_lainnya[0]));
                }
                /* [TID: 56618]< JPR: NEW ASSESMENT */
            
                if ( isset($diagnosis[0]) )
                {
                    $exist = true;
                    $ass['diagnosis'] = array('data_diagnosis' => trim($diagnosis[0]));
                }
        
                if ( isset($problem[0]) )
                {
                    $exist = true;
                    $ass['problem'] = array('data_problem' => trim($problem[0]));
                }
                
                if ( isset($pnote[0]) )
                {
                    $exist = true;
                    $ass['pnote'] = array('data_pnote' => trim($pnote[0]));
                }
        
                # fix_other
                if ( isset($a_other[0]) )
                {
                    $exist = true;
                    $ass['other'] = array('data_other' => trim($a_other[0]));
                }
        
                if ( !$exist ){
                    $ass['data_assesment'] = trim($r->fields['assesment']);
                }
        
                if($r->fields['source'] == 'Gizi'){
                    $ass['ass_text'] = 'INTERVENSI';
                }else{
                    $ass['ass_text'] = 'ASSESMENT';
                }
                ### END ASSESMENT
        
                ### PARSING PLANNING
                # GET CONTENT BETWEEN CERTAIN TAGS
                $order      = $this->getContents($r->fields['planning'],'[ORDER]','[/ORDER]');
                $advice     = $this->getContents($r->fields['planning'],'[ADVICE]','[/ADVICE]');
                $konsul     = $this->getContents($r->fields['planning'],'[KONSUL]','[/KONSUL]');
                $orderokvk  = $this->getContents($r->fields['planning'],'[ORDEROKVK]','[/ORDEROKVK]');
                $prescrip   = $this->getContents($r->fields['planning'],'[PRESCRIP]','[/PRESCRIP]');
                $p_other    = $this->getContents($r->fields['planning'],'[OTHER]','[/OTHER]');
                $exist      = false;
                
                # ADD TO ARRAY IF DATA EXIST
                if ( isset($order[0]) )
                {
                    $exist = true;
                    $pla['order'] = array('data_order' => trim($order[0]));
                }
        
                if ( isset($advice[0]) )
                {
                    $exist = true;
                    $pla['advice'] = array('data_advice' => trim($advice[0]));
                }
                
                if ( isset($konsul[0]) )
                {
                    $exist = true;
                    $pla['konsul'] = array('data_konsul' => trim($konsul[0]));
                }
        
                if ( isset($orderokvk[0]) )
                {
                    $exist = true;
                    $pla['orderokvk'] = array('data_orderokvk' => trim($orderokvk[0]));
                }
        
                if ( isset($prescrip[0]) )
                {
                    $exist = true;
                    $pla['prescrip'] = array('data_prescrip' => trim($prescrip[0]));
                }
        
                # fix_other
                if ( isset($p_other[0]) )
                {
                    $exist = true;
                    $pla['other'] = array('data_other' => trim($p_other[0]));
                }
        
                if ( !$exist ){
                    $pla['data_planning'] = trim($r->fields['planning']);
                }
        
                if($is_sbar){ // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]
                    $pla['pla_text'] = 'RECOMMENDATION';
                }else if($r->fields['source'] == 'Gizi'){
                    $pla['pla_text'] = 'EVALUASI';
                }else{
                    $pla['pla_text'] = 'INSTRUKSI';
                }
                ### END ASSESMENT

                if($is_sbar){ // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: SBAR cuma 4 kolom, kolom ke-5 (Instruksi/Planning) tidak dipakai
                    // sengaja tidak set int_text, biar $int tetap kosong -> section DataIntruksi tidak tampil
                }else if($r->fields['source'] == 'Gizi'){
                    $int['int_text'] = 'MONITORING';
                }else{
                    $int['int_text'] = 'PLANNING (TARGET TERUKUR)';
                }
        
        
                $i_target    = $this->getContents($r->fields['intruksi'],'[TARGET]','[/TARGET]');
                $exist      = false;
                //myprint_r($r->fields['intruksi']);
                # ADD TO ARRAY IF DATA EXIST
                if ( isset($i_target[0]) )
                {
                    $exist = true;
                    $int['target'] = array('data_target' => trim($i_target[0]));
                }
        
                if ( !$exist ){
                    $int['data_intruksi'] = trim($r->fields['intruksi']);
                }
        
                $exist = false;
                $block_verif = '';
        
                /* s: limitasi revisi SOAP, max 2 x 24 jam sesuai peraturan PMK. 24 2022 */
                $is_granted   = ($r->fields['doctor_id'] == $_SESSION['userdata']->pid || $_SESSION['userdata']->is_admin == 't') ? TRUE : FALSE;
                $none_revisi = '';
                $diagDate     = date('Y-m-d H:i:s', strtotime($r->fields['diagnosa_date']));
                if($is_bill == 't'){
                    $maxDate      = date('Y-m-d H:i:s', strtotime('+ 1 hours', strtotime($diagDate)));
                    $maxx = '1';
                }else{
                    $maxDate      = date('Y-m-d H:i:s', strtotime('+ 2 hours', strtotime($diagDate)));
                    $maxx = '2';
                }
                $authUserRev  = false;
                $isExp        = false;
                if ( $cekConfigPmk == 't' )
                {
                    if ( date('Y-m-d H:i:s') > $maxDate ) {
                    $is_granted = FALSE;
                    $isExp = true;
        
                    if ( $cekAuthUserRev ) $authUserRev = true;
        
                    $authUserRev = false;
                    }
                }
                /* e: limitasi revisi SOAP, max 2 x 24 jam sesuai peraturan PMK. 24 2022 */
        
                // if ($data_intruksi != '')
                // {
                    
                    
        
        
                    if ( $r->fields['is_verif'] == 't' )
                    {
                    $ctn_verif = array('ctn_verif_true' => true);
                    }
                    else
                    {
                    # readback , muncul tombol verif hanaya untuk dokter dpjp saja
                    if ( $user == $r->fields['verif_id'] || $is_admin)
                        $ctn_verif = array('ctn_verif_false' => true);
                    else
                        $ctn_verif = array('ctn_verif_false' => false);
                    }
        
                    if($r->fields['revision_by'] != NULL) {
                    $revision = array(
                        'rev_date'=> $r->fields['rev_date'],
                        'rev_time'=> $r->fields['rev_time'],
                        'rev_by' => $r->fields['revision_by']
                    );
                    } else {
                    $revision = FALSE;
                    }
        
                    //	echo $r->fields['source'];
        
                    /*	  if($r->fields['source'] == 'Gizi'){
                        $sub_text = 'ASSESMEN';
                        $obj_text = 'DIAGNOSIS';
                        $ass_text = 'INTERVENSI';
                        $plan_text = 'MONITORING DAN EVALUASI';
                        }else{
                        $sub_text = 'SUBJECTIVE';
                        $obj_text = 'OBJECTIVE';
                            $ass_text = 'ASSESMENT';
                        $plan_text = 'PLANNING';	
                        }
                    */
                    ## ADD TO DATA
                    // echo $r->fields['diag_date'];
                    $data['DataSOAP'][] = array_merge(
                                            array(
                                            'id'          => $r->fields['id'],
                                            'regpid_from' => $r->fields['regpid_from'], // hapus_soap_dokter
                                            'inc'         => $inc++,
                                            'source'      => $r->fields['source'],
                                            'diag_date'   => $r->fields['diag_date'],
                                            'diag_time'   => $r->fields['diag_time'],
                                            'doctor'      => $r->fields['doctor'],
                                            'doctor_id'		=> $r->fields['doctor_id'],
                                            'is_verif'    => $r->fields['is_verif'],
                                            'verif_date'  => $r->fields['verif_date'],
                                            'verif_time'  => $r->fields['verif_time'],
                                            'verif_by'    => $r->fields['verif_by'],
                                            'is_inp'      => $is_inp,
					    'disp_hapus' => ($user == 1 && in_array(strtolower($r->fields['source']), ['perawat','farmasi klinis','fisioterapi','gizi','speech therapist','occupation therapist'])) ? true : false,
                                            'disp_hapus_dok' => $user == 1 && strtolower($r->fields['source']) == 'dokter' ? true : false,
                                            'Data_Rev'    => $revision,
                                            'is_granted'  => $is_granted,
                                            'authUserRev' => $authUserRev,
                                            'isExp'       => $isExp,
                                            'maxx'			  => $maxx,
                                            'showLogRev'  => $r->fields['rev'] > 0 ? TRUE : FALSE,
                                            'rev'         => $r->fields['rev'],
                                            'diag_date_ori'         => $r->fields['diag_date_ori'],
                                            'diag_time_ori'         => $r->fields['diag_time_ori'],
                                            'modified_by'         => $r->fields['modified_by'],
                                            //'sub_text'	  => $sub_text,
                                            //'obj_text'	  => $obj_text,
                                            //'ass_text'	  => $ass_text,
                                            //'plan_text'	  => $plan_text,
                                            #'nomor_class' => '2'
                                            'nomor_class' => '12',
                                            'konsol' => false,
                                            // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START
                                            // atribut checkbox dihitung penuh di PHP (string siap pakai) supaya template tidak perlu section sama sekali
                                            'is_sbar'               => $is_sbar,
                                            'tbak_baca_ulang_attr'  => $r->fields['tbak_baca_ulang'] == 't' ? 'checked disabled' : '',
                                            'tbak_konfirmasi_attr'  => ($r->fields['tbak_konfirmasi'] == 't' || $sbar_ada_revisi) ? 'checked disabled' : ( !($is_sbar && ($r->fields['verifikator_id'] == $user || $user == 1)) ? 'disabled' : '' ),
                                            'disp_hapus_sbar'       => $is_sbar && $user == 1,
                                            'sbar_log'              => $sbar_log_row,
                                            'sbar_verifikator_name' => $r->fields['verifikator_name'],
                                            'sbar_tgl_verifikasi'   => $sbar_tgl_verifikasi,
                                            // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END
                                            ),

                                            array('BlockVerifPerawat'  => $ctn_verif),
                                            array('DataSubjective'     => $sub),
                                            array('DataObjective'      => $obj),
                                            array('DataAssesment'      => $ass),
                                            array('DataPlanning'       => $pla),
                                            array('DataIntruksi'       => $int)
                                        );
                $r->moveNext();
            }
            $response_data['metadata']['message'] = 'Ok';
            $response_data['metadata']['code'] = 200;

        }else{ //INI JUGA SAMA BAWAAN SENTRA MEDIKA HANYA SUMBER NYA DARI API KONSOL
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
            if($page){
                $addurl .= '&page='.urlencode($page);
            }
            if($limit){
                $addurl .= '&limit='.urlencode($limit);
            }
            if($sdate){
                $addurl .= '&sdate='.urlencode($sdate);
            }
            if($edate){
                $addurl .= '&edate='.urlencode($edate);
            }
            if($tipe_user){
                $addurl .= '&tipe_user='.urlencode($tipe_user);
            }
            
            
            $url = $this->base_url.'/api/emr/get-data-cppt'.$addurl;
            $arrheader =  array(
                'x-token: '.$token,
                'Accept: application/json',
                'Content-Type: application/json',
            );
            
            $response_data = $this->sendRequest($url, $arrheader);
    
            $this->logData($base,$url,[],$response_data);
    
            // HANDLING UNTUK CPPT V5
            $meta_msg = $response_data['metadata']['message'];
            $meta_code = $response_data['metadata']['code'];
            $user = $_SESSION['userdata']->pid;
            $cekConfigPmk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'limitasi_revisi_soap'");
            $cekAuthUserRev = $base->dbGetOne("SELECT autid FROM auth WHERE pid = $user AND autgid = 30");
            $site_initial = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'inisial_site'");
            if($meta_code == 200 && $meta_msg == 'Ok'){
                $inc = 1;
                $is_perawat = $this->_is_perawat($base, $this->S['userdata']->pid) == 't' ? 1 : 0;
                $is_dokter  = $this->_is_doctor($base, $this->S['userdata']->pid) == 't' ? 1 : 0;
                $is_admin   = $this->S['userdata']->is_admin == 't' ? 1 : 0;
                foreach ($response_data['response']['data'] as $k => $val) {
                    $sub = $obj = $ass = $pla = $int = array();
                    // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: data SBAR dari site lain (kalau site tsb sudah kirim)
                    $is_sbar = isset($val['source']) && $val['source'] == 'SBAR';
                    // SOAP PERAWAT
                    if ( $val['source'] != 'Dokter' )
                    {
                    $val['subjective'] = htmlentities($val['subjective']);
                    $val['objective'] = htmlentities($val['objective']);
                    $val['assesment'] = htmlentities($val['assesment']);
                    $val['planning'] = htmlentities($val['planning']);
                    $val['intruksi'] = htmlentities($val['intruksi']);
                    }
        
        
                    // START SUBJECTIVE
                    $cchpi  = $this->getContents($val['subjective'], '[CCHPI]', '[/CCHPI]');
                    // FT-246523-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
                    $cchpi_ss = $this->getContents($val['subjective'], '[CCHPI_SS]', '[/CCHPI_SS]');
                    // FT-246523-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
                    $pmh    = $this->getContents($val['subjective'], '[PMH]', '[/PMH]');
                    $psh    = $this->getContents($val['subjective'], '[PSH]', '[/PSH]');
                    $alergi = $this->getContents($val['subjective'], '[ALERGI]', '[/ALERGI]');
                    $s_other= $this->getContents($val['subjective'], '[OTHER]', '[/OTHER]');
        
                    $exist = false;
                    $map = [
                        'cc_hpi' => ['data_cc_hpi' => $cchpi],
                        // FT-246523-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
                        'cc_hpi_ss' => ['data_cc_hpi_ss' => $cchpi_ss],
                        // FT-246523-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
                        'pmh'    => ['data_pmh'    => $pmh],
                        'psh'    => ['data_psh'    => $psh],
                        'alergi' => ['data_alergi' => $alergi],
                        'other'  => ['data_other'  => $s_other],
                    ];
        
                    foreach ($map as $key => $value) {
                        $content = reset($value);
                        if (isset($content[0])) {
                            $exist = true;
                            $sub[$key] = [key($value) => trim($content[0])];
                        }
                    }
        
                    if (!$exist) {
                        $sub['data_subjective'] = trim($val['subjective']);
                    }
        
                    $sub['sub_text'] = $is_sbar ? 'SITUATION' : (($val['source'] == 'Gizi') ? 'ASSESMENT' : 'SUBJECTIVE'); // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]
        
                    ### END SUBJECTIVE
        
                    ### PARSING OBJECTIVE
                    # GET CONTENT BETWEEN CERTAIN TAGS
                    $vital    = $this->getContents($val['objective'], '[VITAL]', '[/VITAL]');
                    $pexam    = $this->getContents($val['objective'], '[PEXAM]', '[/PEXAM]');
                    $sexam    = $this->getContents($val['objective'], '[SEXAM]', '[/SEXAM]');
                    $obser    = $this->getContents($val['objective'], '[OBSER]', '[/OBSER]');
                    $o_other  = $this->getContents($val['objective'], '[OTHER]', '[/OTHER]');
                    $refraksi = $this->getContents($val['objective'], '[REFRAKSI]', '[/REFRAKSI]');
                    $o_lainnya= $this->getContents($val['objective'], '[O_LAINNYA]', '[/O_LAINNYA]');
                    $pem_fisik= $this->getContents($val['objective'], '[OTHER_ADD]','[/OTHER_ADD]');
                    $imgs     = $val['gambar'];
        
                    $exist = false;
        
                    $map = [
                        'O_LAINNYA' => ['o_lainnya' => $o_lainnya],
                        'vital'     => ['data_vital' => $vital],
                        'pexam'     => ['data_pexam' => $pexam],
                        'sexam'     => ['data_sexam' => $sexam],
                        'obser'     => ['data_obser' => $obser],
                        'other'     => ['data_other' => $o_other],
                        'refraksi'  => ['data_refraksi' => $refraksi],
                        'other_add'  => ['data_other_add' => $pem_fisik],
                    ];
        
                    foreach ($map as $key => $value) {
                        $content = reset($value);
                        if (isset($content[0])) {
                            $exist = true;
                            if ($key === 'pexam') {
                                $obj[$key] = [
                                    'data_pexam' => trim($content[0]),
                                    'img'        => '',
                                    'odids'      => 0
                                ];
                            } elseif($key === 'other_add' && isset($pem_fisik[0])){
                                $obj['other_add'] = array('data_other_add' => trim(str_replace('|', "\n", $pem_fisik[0])));
                            } else {
                                $obj[$key] = [key($value) => trim($content[0])];
                            }
                        }
                    }
        
                    if ($imgs) {
                        $data_img = $base->dbGetOne("SELECT image FROM ops_diagnosa WHERE odid = " . $imgs);
                        if ($data_img !== 'null' && $data_img != null && $data_img) {
                            $obj['data_gambar'] = [
                                'img'   => 'Lihat Gambar',
                                'odids' => $val['gambar']
                            ];
                        }
                    }
        
                    if (!$exist) {
                        $obj['data_objective'] = trim($val['objective']);
                    }
        
                    $obj['obj_text'] = $is_sbar ? 'BACKGROUND' : (($val['source'] == 'Gizi') ? 'DIAGNOSIS' : 'OBJECTIVE'); // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]
        
                    ### END OBJECTIVE
        
                    ### PARSING ASSESMENT
                    # GET CONTENT BETWEEN CERTAIN TAGS
                    $diagnosis          = $this->getContents($val['assesment'], '[DIAGNOSIS]', '[/DIAGNOSIS]');
                    $problem            = $this->getContents($val['assesment'], '[DIAGNOSIS_FREETEXT]', '[/DIAGNOSIS_FREETEXT]');
                    $pnote              = $this->getContents($val['assesment'], '[PNOTE]', '[/PNOTE]');
                    $a_other            = $this->getContents($val['assesment'], '[OTHER]', '[/OTHER]');
                    $diagnosis_freetext = $this->getContents($val['assesment'], '[DIAGNOSIS_FREETEXT]', '[/DIAGNOSIS_FREETEXT]');
                    $a_lainnya          = $this->getContents($val['assesment'], '[A_LAINNYA]', '[/A_LAINNYA]');
        
                    $exist = false;
        
                    $map = [
                        'diagnosis_freetext' => ['diagnosis_freetext' => $diagnosis_freetext],
                        'A_LAINNYA'          => ['a_lainnya' => $a_lainnya],
                        'diagnosis'          => ['data_diagnosis' => $diagnosis],
                        'problem'            => ['data_problem' => $problem],
                        'pnote'              => ['data_pnote' => $pnote],
                        'other'              => ['data_other' => $a_other],
                    ];
        
                    foreach ($map as $key => $value) {
                        $content = reset($value);
                        if (isset($content[0])) {
                            $exist = true;
                            $ass[$key] = [key($value) => trim($content[0])];
                        }
                    }
        
                    if (!$exist) {
                        $ass['data_assesment'] = trim($val['assesment']);
                    }
        
                    $ass['ass_text'] = ($val['source'] == 'Gizi') ? 'INTERVENSI' : 'ASSESMENT';
                    ### END ASSESMENT
        
                    ### PARSING PLANNING
                    # GET CONTENT BETWEEN CERTAIN TAGS
                    $order     = $this->getContents($val['planning'], '[ORDER]', '[/ORDER]');
                    $advice    = $this->getContents($val['planning'], '[ADVICE]', '[/ADVICE]');
                    $konsul    = $this->getContents($val['planning'], '[KONSUL]', '[/KONSUL]');
                    $orderokvk = $this->getContents($val['planning'], '[ORDEROKVK]', '[/ORDEROKVK]');
                    $prescrip  = $this->getContents($val['planning'], '[PRESCRIP]', '[/PRESCRIP]');
                    $p_other   = $this->getContents($val['planning'], '[OTHER]', '[/OTHER]');
        
                    $exist = false;
        
                    $map = [
                        'order'     => ['data_order'     => $order],
                        'advice'    => ['data_advice'    => $advice],
                        'konsul'    => ['data_konsul'    => $konsul],
                        'orderokvk' => ['data_orderokvk' => $orderokvk],
                        'prescrip'  => ['data_prescrip'  => $prescrip],
                        'other'     => ['data_other'     => $p_other],
                    ];
        
                    foreach ($map as $key => $value) {
                        $content = reset($value);
                        if (isset($content[0])) {
                            $exist = true;
                            $pla[$key] = [key($value) => trim($content[0])];
                        }
                    }
        
                    if (!$exist) {
                        $pla['data_planning'] = trim($val['planning']);
                    }
        
                    $pla['pla_text'] = $is_sbar ? 'RECOMMENDATION' : (($val['source'] == 'Gizi') ? 'EVALUASI' : 'INSTRUKSI'); // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]
                    ### END PLANNING

                    // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: SBAR cuma 4 kolom, kolom ke-5 (Instruksi/Planning) tidak dipakai
                    if ( !$is_sbar )
                        $int['int_text'] = ($val['source'] == 'Gizi') ? 'MONITORING' : 'PLANNING (TARGET TERUKUR)';
        
                    $i_target = $this->getContents($val['intruksi'], '[TARGET]', '[/TARGET]');
                    $exist = false;
        
                    if (isset($i_target[0])) {
                        $exist = true;
                        $int['target'] = ['data_target' => trim($i_target[0])];
                    }
        
                    if (!$exist) {
                        $int['data_intruksi'] = trim($val['intruksi']);
                    }
        
                    $exist = false;
                    $block_verif = '';
        
                    /* s: limitasi revisi SOAP, max 2 x 24 jam sesuai peraturan PMK. 24 2022 */
                    if($val['initial'] == $site_initial){
                        $is_granted = (($val['doctor_id'] == $_SESSION['userdata']->pid || $_SESSION['userdata']->is_admin == 't') ? true : false);
                    }else{
                        $is_granted = false;
                    }
                    $none_revisi = '';
                    $diagDate = date('Y-m-d H:i:s', strtotime($val['diagnosa_date']));
        
                    $maxx = ($is_bill == 't') ? '1' : '2';
                    $maxDate = date('Y-m-d H:i:s', strtotime("+ {$maxx} hours", strtotime($diagDate)));
        
                    $authUserRev = false;
                    $isExp = false;
        
                    if ($cekConfigPmk == 't' && date('Y-m-d H:i:s') > $maxDate) {
                        $is_granted = false;
                        $isExp = true;
                        if($val['initial'] == $site_initial){
                            if ($cekAuthUserRev) $authUserRev = true;
                        }
                    }
                    /* e: limitasi revisi SOAP, max 2 x 24 jam sesuai peraturan PMK. 24 2022 */
        
                    $ctn_verif = ['ctn_verif_true' => false];
                    if($val['initial'] == $site_initial){
                        if ($val['is_verif'] == 't') {
                            $ctn_verif = ['ctn_verif_true' => true];
                        } else {
                            $ctn_verif = [
                                'ctn_verif_false' => ($user == $val['verif_id'] || $is_admin)
                            ];
                        }
                    }
        
                    $revision = ($val['revision_by'] !== NULL) ? [
                    'rev_date' => $val['rev_date'],
                    'rev_time' => $val['rev_time'],
                    'rev_by'   => $val['revision_by']
                    ] : false;

                    // $this->myprint_r($pla['prescrip']['data_prescrip']);
        
                    if (!empty($pla['order']['data_order'])) {
                        $button = '::btn_lihat_jangmed::';
                        $pla['order']['data_order'] = preg_replace(
                            '/(#\s*(Laboratorium|Lab)\s*:\s*)/i',
                            '$1' . $button,
                            $pla['order']['data_order']
                        );
                    }
                    
                    if (!empty($pla['prescrip']['data_prescrip'])) {
                        $buttonResep = '::btn_lihat_resep::';
                        $pla['prescrip']['data_prescrip'] = preg_replace(
                            '/(Input Elektronik\s*:?\s*)/i',
                            '$1' . $buttonResep . "\n",
                            $pla['prescrip']['data_prescrip']
                        );
                    }
                    
                    ## ADD TO DATA
                    $data['DataSOAP'][] = array_merge(
                    array(
                        'id'          => $val['id'],
                        'regpid_from' => $val['regpid'], // hapus_soap_dokter
                        'inc'         => $inc++,
                        'source'      => $val['source'],
                        'diag_date'   => $val['diag_date'],
                        'diag_time'   => $val['diag_time'],
                        'doctor'      => strtolower($val['source']) == 'perawat' ? $val['creator_name'] : $val['doctor'],
                        'doctor_id'		=> $val['doctor_id'],
                        'is_verif'    => $val['is_verif'] == true ? 't' : 'f',
                        'verif_date'  => $val['is_verif'] == true ? $val['verif_date'] : '',
                        'verif_time'  => $val['is_verif'] == true ? $val['verif_time'] : '',
                        'verif_by'    => $val['is_verif'] == true ? $val['verif_by'] : '',
                        'is_inp'      => $val['is_ranap'] == true ? 't' : 'f',
                        'disp_hapus'  => $val['initial'] == $site_initial ? ($is_admin && strtolower($val['source']) == 'perawat' ? true : false) : false,
                        'disp_hapus_dok' => $val['initial'] == $site_initial ? ($user == 1 && strtolower($val['source']) == 'dokter' ? true : false) : false,
                        'Data_Rev'    => $revision,
                        'is_granted'  => $is_granted,
                        'authUserRev' => $authUserRev,
                        'isExp'       => $isExp,
                        'maxx'			  => $maxx,
                        'showLogRev'  => $val['rev_no'] > 0 ? TRUE : FALSE,
                        'rev'         => $val['rev_no'],
                        'diag_date_ori'         => date('d F Y',strtotime($val['diag_date_ori'])),
                        'diag_time_ori'         => date('H:i',strtotime($val['diag_time_ori'])),
                        'modified_by'         => $val['modified_by'],
                        'nomor_class' => '12',
                        'sitename'		=> $val['site'],
                        'konsol' => true,
                        // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START
                        // data SBAR dari site lain hanya ditampilkan (read only) - verifikasi tetap dilakukan di site asalnya
                        'is_sbar'               => $is_sbar,
                        'tbak_baca_ulang_attr'  => (isset($val['tbak_baca_ulang']) && $val['tbak_baca_ulang']) ? 'checked disabled' : 'disabled',
                        'tbak_konfirmasi_attr'  => (isset($val['tbak_konfirmasi']) && $val['tbak_konfirmasi']) ? 'checked disabled' : 'disabled',
                        'disp_hapus_sbar'       => false,
                        'sbar_log'              => isset($val['sbar_log']) ? $val['sbar_log'] : array(),
                        'sbar_verifikator_name' => isset($val['sbar_verifikator_name']) ? $val['sbar_verifikator_name'] : '',
                        'sbar_tgl_verifikasi'   => isset($val['sbar_tgl_verifikasi']) ? $val['sbar_tgl_verifikasi'] : '',
                        // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END
                    ),
                    array('BlockVerifPerawat'  => $ctn_verif),
                    array('DataSubjective'     => $sub),
                    array('DataObjective'      => $obj),
                    array('DataAssesment'      => $ass),
                    array('DataPlanning'       => $pla),
                    array('DataIntruksi'       => $int)
                    );
                }
            }else{
                $data['DataSOAP'] = array();
            }
        }

        $response_data['response']['data'] = $data;

        // HANDLING UNTUK CPPT V5

        die(json_encode($response_data));
    }
    // end ditambahkan penyesuaian karena lemot by man

    function getContents($str, $startDelimiter, $endDelimiter)
    {
        $contents = array();
        $startDelimiterLength = strlen($startDelimiter);
        $endDelimiterLength = strlen($endDelimiter);
        $startFrom = $contentStart = $contentEnd = 0;

        while (false !== ($contentStart = strpos($str, $startDelimiter, $startFrom))) {
        $contentStart += $startDelimiterLength;
        $contentEnd = strpos($str, $endDelimiter, $contentStart);
        if (false === $contentEnd) {
            break;
        }
        $contents[] = substr($str, $contentStart, $contentEnd - $contentStart);
        $startFrom = $contentEnd + $endDelimiterLength;
        }
        
        return $contents;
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

    function sub_masterdataListDoctorSchedule($base)
    {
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
	$from_site = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'inisial_site'");
	$name_user_site = trim($this->S['userdata']->real_name);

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
	    "from_site" => $from_site,
	    "name_user_site" => $name_user_site,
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

    function sub_mergeRM($base, $primary_pid, $primary_pid_to){
        $token = $this->getToken($base);

        $url = $this->base_url.'/api/pasien/merge-rm';

        $arrheader =  array(
            'x-token: '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        );

        $payload = json_encode([
            'pid'    => $primary_pid,
            'to_pid' => $primary_pid_to,
        ]);

        $options = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
        ];

        $response_data = $this->sendRequest($url, $arrheader, $options);

        $this->logData($base,$url,$options,$response_data);
	
	return json_encode($response_data);	
       // exit;
    }

    function sub_updateDataRekamMedisPusat($base){
        $pid = @intval($this->get_var("pid",0,'int'));
        if($pid > 0){
            $rs = $base->dbQuery("SELECT * FROM person WHERE pid = ".$pid);
            $col = [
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
            
            foreach ($col as $val) {
                if (isset($rs->fields[$val])) {
                    $dataPayload[$val] = $rs->fields[$val];
                }
            }

            $use_single_rm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_single_rm'");

            $response = $this->sub_saveDataPatient($base,'',$dataPayload);
            $response = json_decode($response,true);
            if(isset($response['response']['pid'])){
                $new_pid = $response['response']['pid'];
                $base->db->beginTrans();
                if($use_single_rm == 't'){
                    $sql = "BEGIN;
                            UPDATE person SET pid = $new_pid, primary_pid = $new_pid, local_pid = $pid WHERE pid = $pid; 
                            UPDATE askep_data_list SET pid = $new_pid WHERE pid = $pid;
                            UPDATE askep_data_list_backup SET pid = $new_pid WHERE pid = $pid;
                            UPDATE askep_farmasi_klinis SET pid = $new_pid WHERE pid = $pid;
                            UPDATE checklist_transfusi_darah SET pid = $new_pid WHERE pid = $pid;
                            UPDATE checklist_transfusi_darah_backup SET pid = $new_pid WHERE pid = $pid;
                            UPDATE eclaim_coder SET pid = $new_pid WHERE pid = $pid;
                            UPDATE gizi_asuhan_gizi_asupan_makanan SET pid = $new_pid WHERE pid = $pid;
                            UPDATE gizi_asuhan_gizi SET pid = $new_pid WHERE pid = $pid;
                            UPDATE gizi_konseling_gizi SET pid = $new_pid WHERE pid = $pid;
                            UPDATE gizi_recall SET pid = $new_pid WHERE pid = $pid;
                            UPDATE gizi_skrinning_must SET pid = $new_pid WHERE pid = $pid;
                            UPDATE history_cbg SET pid = $new_pid WHERE pid = $pid;
                            UPDATE history_disc_abvs SET pid = $new_pid WHERE pid = $pid;
                            UPDATE history_disc_member SET pid = $new_pid WHERE pid = $pid;
                            UPDATE history_pengobatan_oam SET pid = $new_pid WHERE pid = $pid;
                            UPDATE history_plafon_karyawan SET pid = $new_pid WHERE pid = $pid;
                            UPDATE history_print_kartu_identitas SET pid = $new_pid WHERE pid = $pid;
                            UPDATE kamar_bersalin SET pid = $new_pid WHERE pid = $pid;
                            UPDATE kesembangan_cairan SET pid = $new_pid::varchar WHERE pid::integer = $pid;
                            UPDATE konsul_dokter SET pid = $new_pid WHERE pid = $pid;
                            UPDATE membership_person SET pid = $new_pid WHERE pid = $pid;
                            UPDATE membership_person_backup SET pid = $new_pid WHERE pid = $pid;
                            UPDATE monitoring_transfusi_darah SET pid = $new_pid WHERE pid = $pid;
                            UPDATE monitoring_transfusi_darah_backup SET pid = $new_pid WHERE pid = $pid;
                            UPDATE mutu_list_kmkp SET pid = $new_pid WHERE pid = $pid;
                            UPDATE observasi_transfer_pasien SET pid = $new_pid WHERE pid = $pid;
                            UPDATE ops_catper SET pid = $new_pid WHERE pid = $pid;
                            UPDATE paket_pasien_kunjungan SET pid = $new_pid WHERE pid = $pid;
                            UPDATE pasien_episode SET pid = $new_pid WHERE pid = $pid;
                            UPDATE patient_alergi SET pid = $new_pid WHERE pid = $pid;
                            UPDATE patient_ctrl_dr SET pid = $new_pid WHERE pid = $pid;
                            UPDATE patient_icd9 SET pid = $new_pid WHERE pid = $pid;
                            UPDATE patient_icd9_backup SET pid = $new_pid WHERE pid = $pid;
                            UPDATE patient_igd_humpty_dumpty SET pid = $new_pid WHERE pid = $pid;
                            UPDATE patient_vital_signs SET pid = $new_pid WHERE pid = $pid;
                            UPDATE pengawasan_kamar_bersalin SET pid = $new_pid WHERE pid = $pid;
                            UPDATE pengawasan_masa_nifas SET pid = $new_pid WHERE pid = $pid;
                            UPDATE pengawasan_piton_drip SET pid = $new_pid WHERE pid = $pid;
                            UPDATE pengkajian SET pid = $new_pid WHERE pid = $pid;
                            UPDATE pengkajian_pasien_gigi SET pid = $new_pid WHERE pid = $pid;
                            UPDATE pengkajian_pasien_rajal SET pid = $new_pid WHERE pid = $pid;
                            --ALTER TABLE bill_patient_deposit DISABLE TRIGGER ALL;
                            UPDATE bill_patient_deposit SET pid = $new_pid WHERE pid = $pid;
                            --ALTER TABLE bill_patient_deposit ENABLE TRIGGER ALL;
                            --ALTER TABLE bill_patient_payback DISABLE TRIGGER ALL;
                            UPDATE bill_patient_payback SET pid = $new_pid WHERE pid = $pid;
                            --ALTER TABLE bill_patient_payback ENABLE TRIGGER ALL;
                            ALTER TABLE emp_relation DISABLE TRIGGER ALL;
                            UPDATE emp_relation SET pid = $new_pid WHERE pid = $pid;
                            ALTER TABLE emp_relation ENABLE TRIGGER ALL;
                            --ALTER TABLE regpatient DISABLE TRIGGER ALL;
                            UPDATE regpatient SET pid = $new_pid WHERE pid = $pid;
                            --ALTER TABLE regpatient ENABLE TRIGGER ALL;
                            --ALTER TABLE regcancel DISABLE TRIGGER ALL;
                            --UPDATE regcancel SET pid = $new_pid WHERE pid = $pid;
                            --ALTER TABLE regcancel ENABLE TRIGGER ALL;
                            ALTER TABLE regmember DISABLE TRIGGER ALL;
                            UPDATE regmember SET pid = $new_pid WHERE pid = $pid;
                            ALTER TABLE regmember ENABLE TRIGGER ALL;
                            --ALTER TABLE transaksi DISABLE TRIGGER ALL;
                            UPDATE transaksi SET norm = $new_pid WHERE norm = $pid;
                            --ALTER TABLE transaksi ENABLE TRIGGER ALL;
                            UPDATE transaksi_backup SET norm = $new_pid WHERE norm = $pid;
                            UPDATE transfer_pasien_obat SET pid = $new_pid WHERE pid = $pid;
                            --ALTER TABLE histori_print_bill DISABLE TRIGGER ALL;
                            UPDATE histori_print_bill SET pid = $new_pid WHERE pid = $pid;
                            --ALTER TABLE histori_print_bill ENABLE TRIGGER ALL;
                            --ALTER TABLE histori_print_kwitansi DISABLE TRIGGER ALL;
                            UPDATE histori_print_kwitansi SET pid = $new_pid WHERE pid = $pid;
                            --ALTER TABLE histori_print_kwitansi ENABLE TRIGGER ALL;
                            --ALTER TABLE histori_rujuk DISABLE TRIGGER ALL;
                            UPDATE histori_rujuk SET pid = $new_pid WHERE pid = $pid;
                            --ALTER TABLE histori_rujuk ENABLE TRIGGER ALL;
                            ALTER TABLE hotel_antrian DISABLE TRIGGER ALL;
                            UPDATE hotel_antrian SET pid = $new_pid WHERE pid = $pid;
                            ALTER TABLE hotel_antrian ENABLE TRIGGER ALL;
                            ALTER TABLE hotel_waiting DISABLE TRIGGER ALL;
                            UPDATE hotel_waiting SET pid = $new_pid WHERE pid = $pid;
                            ALTER TABLE hotel_waiting ENABLE TRIGGER ALL;
                            ALTER TABLE mom_child DISABLE TRIGGER ALL;
                            UPDATE mom_child SET mompid = $new_pid WHERE mompid = $pid;
                            UPDATE mom_child SET childpid = $new_pid WHERE childpid = $pid;
                            ALTER TABLE mom_child ENABLE TRIGGER ALL;
                            ALTER TABLE note_patient DISABLE TRIGGER ALL;
                            UPDATE note_patient SET pid = $new_pid WHERE pid = $pid;
                            ALTER TABLE note_patient ENABLE TRIGGER ALL;
                            ALTER TABLE ops_his DISABLE TRIGGER ALL;
                            UPDATE ops_his SET pid = $new_pid WHERE pid = $pid;
                            ALTER TABLE ops_his ENABLE TRIGGER ALL;
                            ALTER TABLE ops_kontrol_istimewa DISABLE TRIGGER ALL;
                            UPDATE ops_kontrol_istimewa SET pid = $new_pid WHERE pid = $pid;
                            ALTER TABLE ops_kontrol_istimewa ENABLE TRIGGER ALL;
                            ALTER TABLE perjanjian DISABLE TRIGGER ALL;
                            UPDATE perjanjian SET pid = $new_pid WHERE pid = $pid;
                            ALTER TABLE perjanjian ENABLE TRIGGER ALL;
                            ALTER TABLE perjanjian_fisioterapi DISABLE TRIGGER ALL;
                            UPDATE perjanjian_fisioterapi SET pid = $new_pid WHERE pid = $pid;
                            ALTER TABLE perjanjian_fisioterapi ENABLE TRIGGER ALL;
                            ALTER TABLE perjanjian_for_backup DISABLE TRIGGER ALL;
                            UPDATE perjanjian_for_backup SET pid = $new_pid WHERE pid = $pid;
                            ALTER TABLE perjanjian_for_backup ENABLE TRIGGER ALL;
                            ALTER TABLE perjanjian_operasi DISABLE TRIGGER ALL;
                            UPDATE perjanjian_operasi SET pid = $new_pid WHERE pid = $pid;
                            ALTER TABLE perjanjian_operasi ENABLE TRIGGER ALL;
                            ALTER TABLE pinjam_status DISABLE TRIGGER ALL;
                            UPDATE pinjam_status SET pid = $new_pid WHERE pid = $pid;
                            ALTER TABLE pinjam_status ENABLE TRIGGER ALL;
                            --ALTER TABLE support_contact DISABLE TRIGGER ALL;
                            UPDATE support_contact SET pid = $new_pid WHERE pid = $pid;
                            --ALTER TABLE support_contact ENABLE TRIGGER ALL;
                            UPDATE piutang_dokter_list SET pid = $new_pid WHERE pid = $pid;
                            UPDATE rehab_paket_order SET pid = $new_pid WHERE pid = $pid;
                            UPDATE resume_pasien_pulang_diagnosa_sekunder SET pid = $new_pid WHERE pid = $pid;
                            UPDATE resume_pasien_pulang_obat_dipakai SET pid = $new_pid WHERE pid = $pid;
                            UPDATE resume_pasien_pulang_tindakan_dokter SET pid = $new_pid WHERE pid = $pid;
                            UPDATE resume_rawat_jalan SET pid = $new_pid WHERE pid = $pid;
                            UPDATE ringkasan_pulang_meninggal SET pid = $new_pid WHERE pid = $pid;
                            UPDATE ringkasan_pulang_meninggal_history SET pid = $new_pid WHERE pid = $pid;
                            UPDATE second_lock_abvs SET pid = $new_pid WHERE pid = $pid;
                            UPDATE send_sms SET pid = $new_pid WHERE pid = $pid;
                            UPDATE support_contact SET pid = $new_pid WHERE pid = $pid;
                            UPDATE verifikasi_bpjs SET pid = $new_pid WHERE pid = $pid;
                            UPDATE verifikasi_bpjs_backup SET pid = $new_pid WHERE pid = $pid;
                            UPDATE bill_patient_deposit_backup SET pid = $new_pid WHERE pid = $pid;
                            UPDATE bill_patient_deposit_detail SET pid = $new_pid WHERE pid = $pid;
                            UPDATE bill_patient_deposit_detail_backup SET pid = $new_pid WHERE pid = $pid;
                            UPDATE bill_patient_deposit_detail_paket SET pid = $new_pid WHERE pid = $pid;
                            UPDATE bill_patient_deposit_detail_paket_backup SET pid = $new_pid WHERE pid = $pid;
                            UPDATE bill_patient_deposit_paket SET pid = $new_pid WHERE pid = $pid;
                            UPDATE bill_patient_deposit_paket_backup SET pid = $new_pid WHERE pid = $pid;
                            UPDATE bill_patient_payback_backup SET pid = $new_pid WHERE pid = $pid;
                            UPDATE bill_patient_payment SET pid = $new_pid WHERE pid = $pid;
                            UPDATE concern SET pid = $new_pid WHERE pid = $pid;
                            UPDATE concern_header SET pid = $new_pid WHERE pid = $pid;
                            UPDATE family SET pid = $new_pid WHERE pid = $pid;
                            UPDATE general_consent SET pid = $new_pid WHERE pid = $pid;
                            UPDATE hemodialisa_mesin SET pid = $new_pid WHERE pid = $pid;
                            UPDATE history_batal_pasien_keluar SET pid = $new_pid WHERE pid = $pid;
                            UPDATE history_persetujuan_wa SET pid = $new_pid WHERE pid = $pid;
                            UPDATE history_print_kartu_identitas SET pid = $new_pid WHERE pid = $pid;
                            UPDATE hotel_reserve SET pid = $new_pid WHERE pid = $pid;
                            UPDATE hotel_reserve_backup SET pid = $new_pid WHERE pid = $pid;
                            UPDATE igd_notes SET pid = $new_pid WHERE pid = $pid;
                            UPDATE messages SET pid = $new_pid WHERE pid = $pid;
                            UPDATE mutu_ikp_list SET pid = $new_pid WHERE pid = $pid;
                            UPDATE mutu_insiden SET pid = $new_pid WHERE pid = $pid;
                            UPDATE note_patient SET pid = $new_pid WHERE pid = $pid;
                            UPDATE p_advance_total SET pid = $new_pid WHERE pid = $pid;
                            UPDATE paket_pasien_perjanjian SET pid = $new_pid WHERE pid = $pid;
                            UPDATE patient_icd9 SET pid = $new_pid WHERE pid = $pid;
                            UPDATE patient_resume_medis SET pid = $new_pid WHERE pid = $pid;
                            UPDATE perjanjian_lab SET pid = $new_pid WHERE pid = $pid;
                            UPDATE perjanjian_operasi SET pid = $new_pid WHERE pid = $pid;
                            UPDATE perjanjian_operasi_backup SET pid = $new_pid WHERE pid = $pid;
                            UPDATE perjanjian_rad SET pid = $new_pid WHERE pid = $pid;
                            UPDATE person_backup SET pid = $new_pid WHERE pid = $pid;
                            UPDATE person_edit_history SET pid = $new_pid WHERE pid = $pid;
                            UPDATE pinjam_status SET pid = $new_pid WHERE pid = $pid;
                            UPDATE piutang_dokter_list SET pid = $new_pid WHERE pid = $pid;
                            UPDATE verifikasi_frista SET pid = $new_pid WHERE pid = $pid;
                            UPDATE verifikasi_pasien SET pid = $new_pid WHERE pid = $pid;
                            END;";
                    $updateAllDataRelation = $base->dbQuery($sql);
                    if($updateAllDataRelation){
                        $base->db->commitTrans();
                        $ret = array(
                            'pid'    => $new_pid,
                            'status' => 'ok',
                            'msg'    => 'Sukses update data',
                        );
                    }else{
                        $base->db->rollbackTrans();
                        $update = $base->dbQuery("UPDATE person SET pid = $new_pid, primary_pid = $new_pid, local_pid = $pid WHERE pid = $pid");
                        $ret = array(
                            'pid'    => $new_pid,
                            'status' => 'ok',
                            'msg'    => 'RM Pusat berhasil dibuat , namun gagal update data site. Hanya berhasil update data Pasien saja.',
                        );
                    }
                }else{
                    $update = $base->dbQuery("UPDATE person SET primary_pid = $new_pid WHERE pid = $pid");
                    if($update){
                        $ret = array(
                            'pid'    => $pid,
                            'status' => 'ok',
                            'msg'    => 'Sukses update data',
                        );
                    }else{
                        $ret = array(
                            'pid'    => $pid,
                            'status' => 'error',
                            'msg'    => 'Gagal update data',
                        );
                    }
                }
                $this->logData($base,'update data rm dari konsol',[],json_encode($ret));
                echo json_encode($ret);
                exit;
            }else{
                $ret = array(
                    'pid'    => '',
                    'status' => 'error',
                    'msg'    => $response['metadata']['message'],
                );
                $this->logData($base,'update data rm dari konsol',[],json_encode($ret));
                echo json_encode($ret);
                exit;
            }
        }else{
            $ret = array(
                'pid'    => '',
                'status' => 'error',
                'msg'    => 'Gagal update data. Nomor RM tidak sesuai',
            );
            echo json_encode($ret);
            exit;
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

         $created_by = (isset($_SESSION['userdata']->pid) && $_SESSION['userdata']->pid != '') 
                        ? $_SESSION['userdata']->pid : -845;

	 $safe_data = str_replace("'", "''", json_encode($data));
        $safe_response = str_replace("'", "''", json_encode($response));

        $sql_api = "INSERT INTO api_konsol_log (endpoint, data, log_response, status, created_by, created_at) 
                        VALUES('$url', '$safe_data', '$safe_response',1, $created_by, 'NOW()')";
        $ok    = $base->dbquery($sql_api);
        return $ok;
    }
}
