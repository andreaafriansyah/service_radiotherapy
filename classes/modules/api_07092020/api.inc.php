<?php

/**
 * function (api/webservice) untuk kebutuhan proses online registration
 */

class api extends Modules
{
    
    var $modname = "api";

    function api ( &$base, $submenu="" ) {
        $this->sub_set_origin_api();

        if (!defined("BASE_LOADED")) {
            die("patient: base class not loaded");
        };
        
        $this->modules();

        if (method_exists($this,"sub_$submenu")) {
            $func = "sub_$submenu";
            $this->$func($base);
        }

        return $this;
    }

    function sub_controller ($base) {
        $submenu = $this->get_var('cmd');

        if(method_exists($this,"sub_$submenu") && $submenu!='controller') {
            $func = "sub_$submenu";
            $this->$func($base);
        }
    }

    function sub_set_origin_api() {
        header("Access-Control-Allow-Origin: *");
    }

    /**
     * @param array $array array yang akan di convert
     * @param string? $rootElement jika diisi akan menjadi root element, kalau tidak default <root>
     * @param SimpleXMLElement? if specified content will be appended, used for recursion
     * @return string XML version of $array
     */
    function array_to_xml($array, $rootElement = NULL, $xml = NULL) {
        $_xml = $xml;

        if ($_xml === NULL) {
            $_xml = new SimpleXMLElement($rootElement !== NULL ? $rootElement : '<root/>');
        }

        foreach ($array as $k => $v) {
            if (is_array($v)) {
                $this->array_to_xml($v, $k, $_xml->addChild($k));
            } else {
                $_xml->addChild($k, $v);
            }
        }
        
        return $_xml->asXML();
    }

    /**
     * Set data api format xml
     * 
     * @param object $result dari query
     * @param array $param yang akan ditampilkan pada frontend
     * @return XML
     */
    function set_data_xml_simple($result, $param) {
        header('Content-Type: text/xml');
        if($result->EOF) {
            $arr = array(
                'response' => 'success',
                'count' => $count,
                'data' => NULL
            );
        } else {
            $count = $result->recordCount();
            $arr = array(
                'response' => 'success',
                'count' => $count,
                'data' => NULL
            );

            if($count > 1) {
                $index = 0;
                while(!$result->EOF) {
                    foreach ($param as $key => $value) {
                        $arr['data']['data'.$index][$value] = htmlspecialchars($result->fields[$value]);
                    }
                    $result->moveNext();
                    $index++;
                }
            } else {
                while(!$result->EOF) {
                    foreach ($param as $key => $value) {
                        $arr['data'][$value] = htmlspecialchars($result->fields[$value]);
                    }
                    $result->moveNext();
                }
            }           
        }

        $return = $this->array_to_xml($arr);
        return $return;
    }

    /**
     * Set callback data api dengan format xml dengan data dari database
     * 
     * @param object $result result dari query database
     * @param array $param parameter/key yang akan ditampilkan pada frontend
     * @return XML $data callback data
     */
    function set_data_xml($result, $param) {
        header('Content-Type: text/xml');
        if($result->EOF) {
            $data = '<xml version="1.0"><response>success</response><count>0</count><data>NULL</data></xml>';
        } else {
            $count = $result->recordCount();
            $data = '<xml version="1.0"><response>success</response><count>'.$count.'</count>';

            if($count > 1) {
                $index = 0;
                while(!$result->EOF) {
                    $data .= '<data><data_'.$index.'>';

                    foreach ($param as $key => $value) {
                            $data .= '<'.$value.'>'.htmlspecialchars(htmlentities($result->fields[$value])).'</'.$value.'>';
                    }

                    $data .= '</data_'.$index.'></data>';

                    $result->moveNext();
                    $index++;
                }
            } else {
                while(!$result->EOF) {
                    $data .= '<data>';
                    foreach ($param as $key => $value) {
                        $data .= '<'.$value.'>'.htmlspecialchars(htmlentities($result->fields[$value])).'</'.$value.'>';
                    }
                    $data .= '</data>';
                    $result->moveNext();
                }
            }

            $data .= '</xml>';
        }

        return $data;
    }

    /**
     * Set callback data api dengan format xml dari bentuk array
     * 
     * @param object $result input array yang akan diformat
     * @param boolean $with_count menampilkan jumlah data
     * @param boolean $child untuk nested array
     * @return XML $data callback data
     */
    function set_data_xml_array($result, $with_count = false, $child = false) {
        if($child) {
            $data_child = '';
            $index = 0;
            foreach ($result as $key => $value) {
                if (is_array($value)) { 
                    $data_child .= '<'.$key.'>';
                    $data_child .= $this->set_data_xml_array($value, false, true);
                    $data_child .= '</'.$key.'>';
                } else {
                    $data_child .= '<'.$key.'>'.htmlspecialchars(htmlentities($value)).'</'.$key.'>';
                }
                $index++;
            }
            return $data_child;
        }

        // header('Content-Type: text/xml');
        $data = '<xml version="1.0">';

        foreach ($result as $key => $value) {
            $data .= '<'.$key.'>'.htmlspecialchars(htmlentities($value)).'</'.$key.'>';
        }

        if($with_count) {
            $count = count($result['data']);
            $data .= '<count>'.$count.'</count>';
        }

        if($result['data'] != '') {
            $data .= '<data>';
            if($count > 1) {
                $index = 0;
                foreach ($result['data'] as $key => $value) {
                    $data .= '<data_'.$index.'>';
                    if (is_array($value)) { 
                        $data .= $this->set_data_xml_array($value, false, true);
                    } else {
                        $data .= htmlspecialchars(htmlentities($value));
                    }
                    $data .= '</data_'.$index.'>';
                    $index++;
                }
            } else {
                foreach ($result['data'] as $key => $value) {
                    $data .= '<'.$key.'>'.htmlspecialchars(htmlentities($value)).'</'.$key.'>';
                }
            }
            $data .= '</data>'; 
        }   

        $data .= '</xml>';

        return $data;
    }

    /**
     * Set callback data jika tidak ada authorization api dengan format xml
     * 
     * @return XML $return callback data
     */
    function set_data_xml_no_auth() {
        header('Content-Type: text/xml');
        $data = array(
            'response'  => 'failed',
            'message'   => 'no authorization'
        );
        $return = $this->set_data_xml_array($data);
        return $return;
    }

    /**
     * Set callback data api dengan format json
     * 
     * @param object $result result dari query database
     * @param array $param parameter/key yang akan ditampilkan pada frontend
     * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
     * @return JSON $return callback data
     */
    function set_data_json($result, $param, $passing_return = NULL) {
        if($passing_return == NULL) {
            header('Content-Type: application/json');
        }
        if($result->EOF) {
            $data = array(
                'response' => 'success',
                'count' => 0,
                'data' => NULL
            );
        } else {
            $count = $result->recordCount();

            $data = array(
                'response' => 'success',
                'count' => $count,
                'data' => NULL
            );

            if($count > 1) {
                $index = 0;
                while(!$result->EOF) {
                    foreach ($param as $key => $value) {
                        $data['data'][$index][$value] .= htmlspecialchars(htmlentities($result->fields[$value]));
                    }
                    $result->moveNext();
                    $index++;
                }
            } else {
                while(!$result->EOF) {
                    foreach ($param as $key => $value) {
                        $data['data'][$value] .= htmlspecialchars(htmlentities($result->fields[$value]));
                    }
                    $result->moveNext();
                }
            }
        }

        $return = json_encode($data);
        return $return;
    }

    /**
     * Set callback data jika tidak ada authorization api dengan format json
     * 
     * @return JSON $return callback data
     */
    function set_data_json_no_auth() {
        header('Content-Type: application/json');
        $data = array(
            'response' => 'failed',
            'message' => 'no authorization'
        );

        $return = json_encode($data);
        return $return;
    }

    /**
     * get config authorization api
     * 
     * @param object $base template tera
     * @return string $auth callback data berupa string yang diencode menggunakan base64_encode
     */
    function get_auth($base) {
        $secret_user = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'secret_user'");
        $secret_pass = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'secret_pass'");
        $auth = base64_encode($secret_user.':'.$secret_pass);

        return $auth;
    }

    /**
     * aksi untuk redirect jika tidak ada authorization
     * 
     * @param string $return_type tipe pengembalian yang diminta
     * @return XML|JSON $data callback data dan langsung eksekusi die() agar memblock proses selanjutnya
     */
    function act_no_auth($return_type) {
        if($return_type == 'xml') {
            $data = $this->set_data_xml_no_auth();
        } else {
            $data = $this->set_data_json_no_auth();
        }
        die($data);
    }

    /**
     * function untuk cek authorization api
     * 
     * @param object $base template tera
     * @param string $return_type tipe pengembalian yang diinginkan
     * @return boolean $no_auth callback data hasil pengecekan authorization
     */
    function check_authorization($base, $return_type) {
        $req_secret_user    = $this->get_header_server('PHP_AUTH_USER');
        $req_secret_pass    = $this->get_header_server('PHP_AUTH_PW');
        
        $req_auth = base64_encode($req_secret_user.':'.$req_secret_pass);
        // $headers = apache_request_headers();

        // echo $_SERVER['PHP_AUTH_USER']."X";
        // foreach ($headers as $header => $value) {
        //     echo "$header: $value <br />\n";
        // }
        // echo "<br>";
        // echo $req_auth."<br>".$req_secret_user."-".$req_secret_pass;
        // echo $_REQUEST[$params];
        // $this->myprint_r(phpinfo());

        // print $_SERVER["HTTP_AUTHORIZATION"];
        // print apache_request_headers()["Authorization"];
        // print $app->request->headers("Authorization");
        // die();
        $auth = $this->get_auth($base);
        if($req_auth != $auth) {
            $no_auth = true;
            $this->act_no_auth($return_type);
        } else {
            $no_auth = false;
        }

        return $no_auth;
    }

    /**
     * get header dari server
     * 
     * @param string $params parameter yang diminta
     * @return string $result callback data
     */
    function get_header_server($params) {
        $result = $_SERVER[$params];
        return $result;
    }

    /**
     * get header dari client
     * 
     * @param string $params parameter yang diminta
     * @return string $result callback data
     */
    function get_header_client($params) {
        $request = apache_request_headers();
        $result = $request[$params];
        return $result;
    }

    /**
     * function untuk unconvert no rekam medis pasien
     * 
     * @param string $no_rm no rekam medis pasien yang akan di convert
     * @return string $result hasil unconvert no rekam medis pasien
     */
    function unconvert_no_rm($no_rm) {
        $result = str_replace("-", "", $no_rm);
        return $result;
    }

    function smtp() {
        LoadClass('phpmailer');

        $mail = new PHPMailer;
        $mail->SMTPDebug = 3;
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'hendri.faisal@terakorp.com';
        $mail->Password = '';
        $mail->SMTPSecure = 'ssl';
        $mail->Port = "465";

        $mail->setFrom('hendri.faisal@terakorp.com', 'Hendri');
        $mail->addAddress('hendri.faisal@terakorp.com', '');
        // foreach($email_cc as $emailnya => $name)
        // {
        //  $mail->AddCC($emailnya, $name);
        // }


        $mail->Subject = 'Tes Email';
        $mail->Body = ('a');
        
        
        if(!$mail->send())
        {
            echo 'Gagal Kirim email';
        }
    }

    function mailPHP() {
        $to = "hendri.faisal@terakorp.com";
        $subject = "Verifikasi Pendaftaran Online";

        $message = "
        <html>
        <head>
            <title>Verifikasi Pendaftaran Online</title>
            </head>
            <body>
                <h1>RSI AYANI SURABAYA</h1>
                <table>
                    <tr>
                        <th>Firstname</th>
                        <th>Lastname</th>
                    </tr>
                    <tr>
                        <td>John</td>
                        <td>Doe</td>
                    </tr>
                </table>
                <br>
                <a href='https://www.google.com/'>Verifikasi Pendaftaran Online</a>
            </body>
        </html>
        ";

        // Always set content-type when sending HTML email
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";

        // More headers
        $headers .= 'From: Hendri <hendri.faisal@terakorp.com>' . "\r\n";
        // $headers .= 'Cc: hendri.faisal@terakorp.com' . "\r\n";

        mail($to,$subject,$message,$headers);
    }

    /** START API FUNCTION  */

    /**
     * api get detail pasien by no rm
     * 
     * @param object $base object tera template
     * @param string $no_rm no rekam medis pasien
     * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @param string $passing_return tipe pengembalian untuk kebutuhan fungsi confirm_reservation
     * @return JSON|XML 
     */
    function sub_get_patient($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'json');
        }

        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {      
            $no_rm = $this->get_var('no_rm');
            $no_rm = $this->unconvert_no_rm($no_rm);

            $sql_person = "SELECT 
                                pid, name_real, to_char(date_birth, 'dd-Mon-YYYY') AS tgl_lahir, sex, religion, addr_str1, mobile_nr1, email, no_ktp, 
                                age(date_birth) AS umur 
                            FROM person 
                            WHERE pid = {$no_rm} 
                            AND pid <> 1";
            $rs_person = $base->dbQuery($sql_person);

            $param = array('pid', 'name_real', 'tgl_lahir', 'sex', 'religion', 'addr_str1', 'mobile_nr1', 'email', 'no_ktp', 'umur');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_person, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_person, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_person, $param);
                }
            }
        }
        
        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * api get detail penjamin by no rm
     * 
     * @param object $base object tera template
     * @param string $did id penjamin
     * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @param string $passing_return tipe pengembalian untuk kebutuhan fungsi confirm_reservation
     * @return JSON|XML 
     */
    function sub_get_department($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'json');
        }

        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {      
            $did = $this->get_var('did');
            
            if ($did != '') {
                $where = "WHERE did  = ".$did;
            }else{
                $where = "";
            }

            $sql_dept = "SELECT did,name_short as poli
                            FROM department 
                            $where";
            $rs_dept = $base->dbQuery($sql_dept);

            $param = array('did', 'poli');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_dept, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_dept, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_dept, $param);
                }
            }
        }
        
        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * api get detail pasien by no rm
     * 
     * @param object $base object tera template
     * @param string $no_rm no rekam medis pasien
     * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @param string $passing_return tipe pengembalian untuk kebutuhan fungsi confirm_reservation
     * @return JSON|XML 
     */
    function sub_get_history_patient($base, $passing_return = NULL) {
        // $base->db->debug=true;
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }

        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {      
            $no_rm = $this->get_var('no_rm');
            $no_rm = $this->unconvert_no_rm($no_rm);
            $tgl = $this->get_var('tgl');
            $nama = $this->get_var('nama');

            // echo $tgl;
            $addSql = "";
            if($tgl!='') {
                $addSql .= "AND date(r.reg_date) = '".$tgl."'";
            }

            if ($nama!='') {
                $addSql .= "AND LOWER((SELECT COALESCE(p.name_real,'')||' '||COALESCE(e.ir_code,'') FROM person p JOIN emp e ON e.pid=p.pid WHERE p.pid=r.doctor_id )) LIKE '%".$nama."%' ";   
            }

            $sql_history = "SELECT 
                            r.regpid, r.no_reg, r.pid AS no_rm, r.discharge_date AS tgl_keluar, r.reg_date AS tgl_registrasi, r.is_discharged AS status_keluar, r.surat_rujukan,
                            (SELECT name_short FROM department WHERE did=r.current_dept_nr) AS dept,
                            (SELECT COALESCE(p.name_real,'')||' '||COALESCE(e.ir_code,'') FROM person p JOIN emp e ON e.pid=p.pid WHERE p.pid=r.doctor_id ) AS doctor,
                            r.create_id AS create_user, r.referrer_notes AS diag_awal,
                            (CASE WHEN r.pid = 0 THEN r.nama_bebas ELSE get_name(r.pid) END) AS nm_pasien,
                            (CASE WHEN r.ifirm_id IS NULL THEN 'UMUM' ELSE if.ifirm_name END) asuransi
                            FROM regpatient r
                            LEFT JOIN insurance_firm if ON (r.ifirm_id=if.ifirm_id)
                            LEFT JOIN pasien_episode pe ON (r.regpid=pe.regpid AND r.pid=pe.pid)
                            WHERE r.pid = {$no_rm}
                            AND r.parent_regpid IS NULL
                            ".$addSql."
                            ORDER BY r.regpid DESC";
            $rs_history = $base->dbQuery($sql_history);

            // die();

            // $param = array('regpid', 'no_reg', 'no_rm', 'tgl_keluar', 'tgl_registrasi', 'status_keluar', 'surat_rujukan', 'dept', 'doctor', 'create_user', 'diag_awal', 'nm_pasien', 'asuransi');
            // $param = array('no_rm','nm_pasien','tgl_registrasi','kode_diag','nama_diag','jaminan');

            $param_parent_person = array();
            $object = new stdClass();
            $indexxx = '0';
            while (!$rs_history->EOF){
                $param7 = array();
                $param7['no_rm'] = $rs_history->fields['no_rm'];
                $param7['nm_pasien'] = $rs_history->fields['nm_pasien'];
                $param7['tgl_registrasi'] = $rs_history->fields['tgl_registrasi'];
                $param7['kunjungan'] = $rs_history->fields['dept'];
                $param7['dokter'] = $rs_history->fields['doctor'];

                $icd = $base->dbQuery("SELECT icdid, (CASE WHEN is_utama is true THEN 'P' ELSE 'S' END) as tipe FROM patient_icd WHERE regpid = ".$rs_history->fields['regpid']);
                        $param_parent_diag = array();
                        $object = new stdClass();
                        $index3 = '0';
                        while (!$icd->EOF){
                            $param_3 = array();
                            $param_3['icd10_id'] = $icd->fields['icdid'];
                            $param_3['icd10_nama'] = $base->dbGetone("SELECT nama FROM icd10 WHERE icdid = ".$icd->fields['icdid']);;
                            $index3++;
                            array_push($param_parent_diag, $param_3);
                            $icd->moveNext();
                        }
                $param7['diagnosa'] = $param_parent_diag;
                $param7['penjamin'] = $rs_history->fields['asuransi'];

                $indexxx++;
                array_push($param_parent_person, $param7);
                $rs_history->moveNext();
            }
            $data['data'] = $param_parent_person;

            if($return_type == 'xml') {
                    header('Content-Type: text/xml');
                    $data = $this->set_data_xml_array($data);
                } else {
                    header('Content-Type: application/json');
                    $data = json_encode($data);
                }
        }
        
        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * api get jam mulai pm (kiosk)
     * 
     * @param object $base object tera template
     * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @return JSON|XML
     */
    function sub_get_start_pm($base) {
        $return_type = $this->get_var('return_type', 'xml');
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $jam = $base->dbGetone("SELECT data from configs_rs where confname='jam_mulai_pm'");
            $jam_mulai = strtotime($base->dbGetone("SELECT data from configs_rs where confname='jam_mulai_pm'"));
            $now = strtotime(date('H:i'));

            $param = array('jam_mulai');

            if($now < $jam_mulai) {
                $data = array(
                    'response' => 'success',
                    'jam_mulai' => 'false',
                    'message' => 'Waktu Pendaftaran Mandiri Belum Dimulai. Pendaftaran Mandiri Dimulai Pukul '.$jam
                );

                if($return_type == 'xml') {
                    header('Content-Type: text/xml');
                    $data = $this->set_data_xml_array($data);
                } else {
                    header('Content-Type: application/json');
                    $data = json_encode($data);
                }
                die($data);
            } else {
                $sql_jam = "SELECT data AS jam_mulai from configs_rs where confname='jam_mulai_pm'";
                $rs_jam = $base->dbQuery($sql_jam);

                $param = array('jam_mulai');

                if($return_type == 'xml') {
                    $data = $this->set_data_xml($rs_jam, $param);
                } else {
                    $data = $this->set_data_json($rs_jam, $param);
                }
            }
        }

        die($data);
    }

    /**
     * api cek bill pasien apakah masih punya tagihan atau belum
     * 
     * @param object $base object tera template
     * @param string $no_rm no rekam medis pasien
     * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @return JSON|XML
     */
    function sub_check_bill_patient($base) {
        $return_type = $this->get_var('return_type', 'xml');
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $no_rm = $this->get_var('no_rm');
            $no_rm = $this->unconvert_no_rm($no_rm);

            $sql_bayar = "SELECT b.ins_pay_type, b.is_inpatient, a.is_billed, b.regpid, c.is_closed AS pay, b.ifirm_id, b.is_confirm_akunting
                                FROM bill_patient_row a
                                INNER JOIN regpatient b ON a.regpid = b.regpid
                                LEFT JOIN bill_patient c ON a.bpid = c.bpid
                            WHERE pid = {$no_rm} 
                            AND pid <> 1
                            AND a.is_billed IS TRUE 
                            AND c.is_closed IS FALSE
                            AND DATE(b.reg_date) < DATE(NOW()) 
                            AND a.is_paket = 'f'
                            GROUP BY b.ins_pay_type, b.is_inpatient, a.is_billed, b.regpid, c.is_closed, b.ifirm_id";
            $rs_bayar = $base->dbQuery($sql_bayar);

            if($rs_bayar->fields['pay'] =='f' && $rs_bayar->fields['is_confirm_akunting'] !='t' && $rs_bayar->fields['ifirm_id'] == ''){
                $cek_bayar = 'false';
                $message = 'Tidak dapat melakukan pendaftaran, Silahkan hubungi bagian pendaftaran RSI Ayani Surabaya';
            }
            else{
                $cek_bayar = 'true';
                $message = '';
            }

            $data = array(
                'response' => 'success',
                'cek_bayar' => $cek_bayar,
                'message' => $message,
            );

            if($return_type == 'xml') {
                header('Content-Type: text/xml');
                $data = $this->set_data_xml_array($data);
            } else {
                header('Content-Type: application/json');
                $data = json_encode($data);
            }
        }
        
        die($data);
    }

    /**
     * api get debitur detail
     * 
     * @param object $base object tera template
     * @param integer $debitur_id debitur id (optional atau dapat dikosongkan)
     * @param string $passing_return tipe pengembalian untuk kebutuhan fungsi get asuransi
     * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @return JSON|XML
     */
    function sub_get_debitur($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $debitur_id = $this->get_var('debitur_id');

            $addSql = "";
            if($debitur_id) {
                $addSql .= "WHERE debid = {$debitur_id}";
            }

            $sql_debitur = "SELECT * FROM debitur {$addSql} ORDER BY debid ASC";
            $rs_debitur = $base->dbQuery($sql_debitur);

            $param = array('debid', 'debitur_name', 'debitur_urutan', 'debitur_alias');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_debitur, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_debitur, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_debitur, $param);
                }
            }
        }

        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * api get asuransi detail by debitur id
     * 
     * @param object $base obejct tera template
     * @param integer $debitur_id debitur id
     * @param integer $asuransi_id ketika debitur id=6 (asuransi lain)
     * @param string $passing_return tipe pengembalian untuk kebutuhan fungsi get asuransi
     * @param string $return_type tipe pengembalian yang diminta olwh frontend
     * @return JSON|XML
     */
    function sub_get_asuransi_by_debitur($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $debitur_id = $this->get_var('debitur_id');
            $asuransi_id = $this->get_var('asuransi_id', 0);

            $debitur = $this->sub_get_debitur ( $base, 'json' );
            $debitur = json_decode($debitur, true);
            $data_debitur = $debitur['data'];

            if($asuransi_id == 0) {
                $sql_asuransi = "SELECT ifirm_id, fgid FROM insurance_firm WHERE ifirm_name = '{$data_debitur['debitur_alias']}'";
                $rs_asuransi = $base->dbQuery($sql_asuransi);
                $param = array('ifirm_id', 'fgid');
            } else {
                $addSql = "AND ifirm_id = {$asuransi_id}";
                $sql_asuransi = "SELECT ifirm_id FROM insurance_firm WHERE gperid > 0 {$addSql} ORDER BY ifirm_id ASC";
                $rs_asuransi = $base->dbQuery($sql_asuransi);
                $param = array('ifirm_id');
            }

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_asuransi, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_asuransi, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_asuransi, $param);
                }
            }
        }

        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * api get asuransi utama detail
     * 
     * @param object $base object tera template
     * @param integer $asuransi_id asuransi id
     * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @return JSON|XML
     */
    function sub_get_dokter($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $id_dokter = $this->get_var('id_dokter');
            $nama = strtolower($this->get_var('nama'));
            
            $addSql = "";
            if($id_dokter != '') {
                $addSql .= "AND a.pid = {$id_dokter}";
            }

            if($nama) {
                $addSql .= "AND LOWER(a.name_real) LIKE '%".$nama."%' ";
            }

            $sql_asuransi = "SELECT a.pid, a.name_real, (SELECT name_short FROM department WHERE did = b.did)  as spesialis
                            FROM person a,doctor_dept b, emp c 
                            WHERE a.pid = c.pid AND b.empid = c.empid AND b.did IN (SELECT did FROM department WHERE is_dept_list = '2') AND a.is_doctor is TRUE AND b.did NOT IN (18) AND c.is_discharged is FALSE
                            {$addSql} 
                            ORDER BY name_real ASC";
            $rs_asuransi = $base->dbQuery($sql_asuransi);

            $param = array('pid', 'name_real', 'spesialis');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_asuransi, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_asuransi, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_asuransi, $param);
                }
            }
        }

        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * api get asuransi lain detail
     * 
     * @param object $base object tera template
     * @param integer $asuransi_id asuransi id
     * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @return JSON|XML
     */
    function sub_get_asuransi($base) {
        $return_type = $this->get_var('return_type', 'xml');
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $asuransi_id = $this->get_var('asuransi_id');
            $nama = strtolower($this->get_var('nama'));
            
            $addSql = "";
            if($asuransi_id) {
                $addSql .= "AND ifirm_id = {$asuransi_id}";
            }
            if($nama) {
                $addSql .= "AND lower(ifirm_name) LIKE '%{$nama}%'";
            }


//          $base->db->debug=true;  

            $sql_asuransi_lain = "SELECT ifirm_id, ifirm_name FROM insurance_firm WHERE 1=1 {$addSql} ORDER BY ifirm_id ASC";
            $rs_asuransi_lain = $base->dbQuery($sql_asuransi_lain);

            $param = array('ifirm_id', 'ifirm_name');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_asuransi_lain, $param);
            } else {
                $data = $this->set_data_json($rs_asuransi_lain, $param);
            }
        }

        die($data);
    }

    /**
     * api cek pasien pendaftaran pasien bpjs
     * 
     * @param object $base object tera template
     * @param integer $debitur_id pengecekan dengan debitur id BPJS (3 atau 4)
     * @param string $no_rm no rekam medis pasien
     * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @return JSON|XML
     */
    function sub_check_patient_bpjs_registration($base) {
        $return_type = $this->get_var('return_type', 'xml');
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $debitur_id = $this->get_var('debitur_id');
            $no_rm = $this->get_var('no_rm');
            $no_rm = $this->unconvert_no_rm($no_rm);

            if($debitur_id == 3 || $debitur_id == 4) {
                $regpid = $base->dbGetone("SELECT regpid FROM regpatient
                        WHERE pid = {$no_rm}
                        AND to_char(reg_date, 'DD Mon YYYY') = to_char(now(), 'DD Mon YYYY')
                        AND id_debitur = {$debitur_id}");

                $data = array(
                    'response' => 'success',
                    'regpid' => $regpid,
                    'message' => NULL
                );

                if($regpid) {
                    $data['message'] = 'Pasien BPJS hanya dapat daftar 1 kali';
                }

                if($return_type == 'xml') {
                    header('Content-Type: text/xml');
                    $data = $this->set_data_xml_array($data);
                } else {
                    header('Content-Type: application/json');
                    $data = json_encode($data);
                }
            } else {
                $data = array(
                    'response' => 'success',
                    'regpid' => '',
                    'message' => 'debitur id bukan debitur BPJS'
                );

                if($return_type == 'xml') {
                    header('Content-Type: text/xml');
                    $data = $this->set_data_xml_array($data);
                } else {
                    header('Content-Type: application/json');
                    $data = json_encode($data);
                }
            }           
        }

        die($data);
    }

    /**
     * api cek pasien pendaftaran pasien bpjs
     * 
     * @param object $base object tera template
     * @param integer $debitur_id pengecekan dengan debitur id BPJS (3 atau 4)
     * @param string $no_rm no rekam medis pasien
     * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @return JSON|XML
     */
    function sub_check_patient_bpjs_registration_v2($base) {
        $return_type = $this->get_var('return_type', 'xml');
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $ifirm_id_arr = array(7930, 8274, 8376, 8381);
            $asuransi_id = $this->get_var('asuransi_id');
            $no_rm = $this->get_var('no_rm');
            $no_rm = $this->unconvert_no_rm($no_rm);
            
            if(in_array($asuransi_id, $ifirm_id_arr) != 0) {
                $data_person = $base->dbQuery("SELECT regpid, to_char(reg_date, 'DD Mon YYYY') AS reg_date, to_char((reg_date + interval '3 days'), 'DD Mon YYYY') AS next_date FROM regpatient
                        WHERE pid = {$no_rm}
                        AND (to_char(now(), 'DD Mon YYYY') >= to_char(reg_date, 'DD Mon YYYY'))
                        AND ifirm_id = {$asuransi_id}");

                $data = array(
                    'response' => 'success',
                    'regpid' => $data_person->fields['regpid'],
                    'message' => NULL
                );

                if($data_person->fields['regpid'] != '') {
                    $data_person_2 = $base->dbQuery("SELECT regpid, to_char(reg_date, 'DD Mon YYYY') AS reg_date, to_char((reg_date + interval '3 days'), 'DD Mon YYYY') AS next_date FROM regpatient
                        WHERE pid = {$no_rm}
                        AND (to_char(now(), 'DD Mon YYYY') <= to_char(reg_date + interval '3 days', 'DD Mon YYYY'))
                        AND ifirm_id = {$asuransi_id}");

                    if($data_person_2->fields['regpid'] != '') {
                        $data['regpid'] = $data_person_2->fields['regpid']; 
                        $data['message'] = "Pasien BPJS sudah terdaftar pada tanggal {$data_person_2->fields['reg_date']}, pasien dapat daftar kembali pada tanggal {$data_person_2->fields['next_date']}";
                    } else {
                        $data['regpid'] = NULL; 
                    }
                }

                if($return_type == 'xml') {
                    header('Content-Type: text/xml');
                    $data = $this->set_data_xml_array($data);
                } else {
                    header('Content-Type: application/json');
                    $data = json_encode($data);
                }
            } else {
                $data = array(
                    'response' => 'success',
                    'regpid' => '',
                    'message' => 'asuransi id bukan asuransi BPJS'
                );

                if($return_type == 'xml') {
                    header('Content-Type: text/xml');
                    $data = $this->set_data_xml_array($data);
                } else {
                    header('Content-Type: application/json');
                    $data = json_encode($data);
                }
            }           
        }

        die($data);
    }

    /**
     * api get jadwal dokter
     * 
     * @param object $base object tera template
     * @param string $no_rm no rekam medis pasien
     * @param integer $dsid jadwal dokter id
     * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @param string $passing_return tipe pengembalian untuk kebutuhan fungsi check lewat dan slot jadwal, confirm_reservasi
     * @return JSON|XML
     */
    function sub_get_schedule_doctor($base , $passing_return = NULL) {
                if($passing_return != '') {
                        $return_type = $passing_return;
                } else {
                        $return_type = $this->get_var('return_type', 'xml');
                }
                $check_auth = $this->check_authorization($base, $return_type);

                if($check_auth == false) {
                        $dsid = $this->get_var('dsid');
                        $kode_dokter = $this->get_var('dokter');
                        $kode_klinik = $this->get_var('klinik');
                        $hari = $this->get_var('hari');

                        $tstamp = time();

                        $d = date('d',$tstamp);
                        $m = date('m',$tstamp);
                        $y = date('Y',$tstamp);

                        $tstamp2 = mktime(date('G'),0,0,$m,$d,$y);
                        $dates = getdate($tstamp2);
                        $numday = $dates['wday'];

                        if($dsid != "") {
                                $w_dsid = " AND ds.dsid='{$dsid}'";
                        }

                        if($kode_dokter != "") {
                                // $w_kode_dr = " AND a.pid='".$kode_dokter."'";
                                $w_kode_dr = " AND (UPPER(p.name_real) LIKE '%".$kode_dokter."%')";
                        }

                        if($kode_klinik != "") {
                                // $w_kode_kl = " AND a.did='".$kode_klinik."'";
                                $w_kode_kl = " AND (UPPER(d.name_short) LIKE '%".$kode_klinik."%')";
                        }
                        if($hari != "") {
                                $w_hari = " AND ds.weekday = '".$hari."'";
                        }

                        $sql_schedule_doctor = "SELECT (COALESCE(LPAD(ds.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(ds.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(ds.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(ds.end_minute::VARCHAR,2,'0'))) as jadwal, d.did, p.pid, ds.dsid, d.name_short, p.name_real,(CASE WHEN ds.weekday = 1 THEN 'Senin'
                                            WHEN ds.weekday = 2 THEN 'Selasa'
                                            WHEN ds.weekday = 3 THEN 'Rabu'
                                            WHEN ds.weekday = 4 THEN 'Kamis'
                                            WHEN ds.weekday = 5 THEN 'Jumat'
                                            WHEN ds.weekday = 6 THEN 'Sabtu'
                                            ELSE 'Minggu' END) as hari,ds.weekday
                                                                        FROM person p
                                                                        INNER JOIN emp e ON e.pid=p.pid
                                                                        INNER JOIN doctor_schedule ds ON ds.pid=p.pid
                                                                        INNER JOIN department d ON d.did=ds.did
                                                                        WHERE e.is_discharged='f' {$w_dsid}{$w_kode_dr}{$w_kode_kl}{$w_hari}
                                                                        AND ds.pid NOT IN (SELECT du.pid FROM doctor_unschedule du WHERE du.pid=ds.pid
                                                                        AND date(du.akhir) = date(now()))
                                                                        AND d.did NOT IN (384,374,323,376,377,378,375,29,66,67,18,304,311,303,308,309,340,310,307,306,302,8,54)
                                                                        ORDER BY ds.weekday,d.name_short";
                        $rs_schedule_doctor = $base->dbQuery($sql_schedule_doctor);

                        $param_parent_person = array();
                        $object = new stdClass();
                        $indexxx = '0';
                        while (!$rs_schedule_doctor->EOF){
                            $param7 = array();
                            $param7['dsid'] = $rs_schedule_doctor->fields['dsid'];
                            $param7['jadwal'] = $rs_schedule_doctor->fields['jadwal'];
                            $param7['did'] = $rs_schedule_doctor->fields['did'];
                            $param7['name_short'] = $rs_schedule_doctor->fields['name_short'];
                            $param7['pid'] = $rs_schedule_doctor->fields['pid'];
                            $param7['name_real'] = $rs_schedule_doctor->fields['name_real'];
                            $param7['hari'] = $rs_schedule_doctor->fields['hari'];

                            // $sql = "SELECT  a.name_real,b.* 
                            //         FROM    person a, doctor_schedule b 
                            //         WHERE   a.pid=b.pid 
                            //                 AND b.pid=".$rs_schedule_doctor->fields['pid']." AND b.did=".$rs_schedule_doctor->fields['did']." AND b.weekday=".$rs_schedule_doctor->fields['weekday']."
                            //                 AND b.dsid=".$rs_schedule_doctor->fields['dsid'];
                            // $rs  = $base->dbQuery($sql);
                            // while (!$rs->EOF){
                            //     $per_duration = $rs->fields['spare_time'];
                            //     $shour = $rs->fields['start_hour'];
                            //     $ehour = $rs->fields['end_hour'];
                            //     $sminu = $rs->fields['start_minute'];
                            //     $eminu = $rs->fields['end_minute'];
                            //     $start_time = mktime($shour,$sminu,0,$month,$day,$year);
                            //     $finish_time = mktime($ehour,$eminu,0,$month,$day,$year);

                            //     if($per_duration == '' || $per_duration < 1) $per_duration = 10;
                
                            //     $minute = $sminu;
                            //     $add_minute = 0;
                            //     $next_time = 0;
                            //     $no = 1;
                            //     while($next_time < $finish_time)
                            //     {                                       
                            //         $next_time = mktime($shour,$minute+$add_minute,0,$month,$day,$year);
                            //         $until_time = mktime($shour,$minute+$add_minute+$per_duration,0-1,$month,$day,$year);
                            //         $timeToAssign = getdate($next_time);
                            //         $jamToPrint = date('H:i',$next_time);
                                    
                            //         $add_minute += $per_duration;
                            //         $pasien = $this->check_slot_time_boo($base,$doc_id,$did,$next_time,$until_time,$rs->fields['dsid'],$no);
                                            
                            //         $urutan = $pasien;
                            //     }
                            // }
                            $param7['kuota'] = 0;
                            $param7['jml_regis'] = 0;

                            $indexxx++;
                            array_push($param_parent_person, $param7);
                            $rs_schedule_doctor->moveNext();
                        }
                        $data['data'] = $param_parent_person;


                        if($return_type == 'xml') {
                            header('Content-Type: text/xml');
                            $data = $this->set_data_xml_array($data);
                        } else {
                            header('Content-Type: application/json');
                            $data = json_encode($data);
                        }
                }
                
                if($passing_return != '') {
                    return $data;
                } else {
                    die($data);
                }                
        }


    /**
     * function untuk cek jam dokter sudah lewat atau belum
     * 
     * @param object $base tera template
     * @param string $dsid doctor schedule id
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_check_jam_schedule_doctor ( $base ) {
        $return_type = $this->get_var('return_type', 'xml');
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $dsid = $this->get_var('dsid');

            $schedule_doctor = $this->sub_get_schedule_doctor($base, 'json');
            $schedule_doctor = json_decode($schedule_doctor, true);
            $data_schedule_doctor = $schedule_doctor['data'];

            if($data_schedule_doctor != '') {
                $jam_akhir = strtotime($data_schedule_doctor['end_hour'].':'.$data_schedule_doctor['end_minute']);
                $jam_now = strtotime(date("H:i"));

                if($jam_now > $jam_akhir) {
                    $lewat_jadwal = 'true';
                    $message = 'Jadwal dokter '.$data_schedule_doctor['name_real'].' telah lewat';
                } else {
                    $lewat_jadwal = 'false';
                    $message = 'Jadwal dokter '.$data_schedule_doctor['name_real'].' belum lewat';
                }

                $data = array(
                    'response' => 'success',
                    'lewat_jadwal' => $lewat_jadwal,
                    'message' => $message
                );
            } else {
                $data = array(
                    'response' => 'failed',
                    'message' => 'doctor schedule tidak ditemukan'
                );
            }

            if($return_type == 'xml') {
                header('Content-Type: text/xml');
                $data = $this->set_data_xml_array($data);
            } else {
                header('Content-Type: application/json');
                $data = json_encode($data);
            }
        }

        die($data);
    }

    /**
     * function untuk cek slot jadwal dokter
     * 
     * @param object $base tera template
     * @param string $dsid doctor schedule id
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_check_slot_schedule_doctor ( $base ) {
        $return_type = $this->get_var('return_type', 'xml');
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $dsid = $this->get_var('dsid');

            $schedule_doctor = $this->sub_get_schedule_doctor($base, 'json');
            $schedule_doctor = json_decode($schedule_doctor, true);
            $data_schedule_doctor = $schedule_doctor['data'];
            
            if($data_schedule_doctor != '') {
                $cek_slot_jadwal = $base->dbGetone("SELECT count(z.pid) from regpatient z where z.dsid = '".$data_schedule_doctor['dsid']."' AND date(z.reg_date) = date(now())");

                if($cek_slot_jadwal >= $data_schedule_doctor['slot_jadwal']){
                    $slot_jadwal = true;
                    $message = 'Slot jadwal dokter '.$data_schedule_doctor['name_real'].' telah habis';
                } else {
                    $slot_jadwal = false;
                    $message = 'Slot jadwal dokter '.$data_schedule_doctor['name_real'].' belum habis';
                }

                $data = array(
                    'response' => 'success',
                    'slot_jadwal' => $slot_jadwal,
                    'message' => $message
                );
            } else {
                $data = array(
                    'response' => 'failed',
                    'message' => 'doctor schedule tidak ditemukan'
                );
            }

            if($return_type == 'xml') {
                header('Content-Type: text/xml');
                $data = $this->set_data_xml_array($data);
            } else {
                header('Content-Type: application/json');
                $data = json_encode($data);
            }
        }

        die($data);     
    }

    /**
     * function untuk cek slot jadwal dokter
     * 
     * @param object $base tera template
     * @param string $dsid doctor schedule id
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_check_slot_schedule_doctor_v2 ( $base ) {
        $return_type = $this->get_var('return_type', 'xml');
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $dsid = $this->get_var('dsid');
            $tgl = $this->get_var('tgl');

            $schedule_doctor = $this->sub_get_schedule_doctor_v2($base, 'json');
            $schedule_doctor = json_decode($schedule_doctor, true);
            $data_schedule_doctor = $schedule_doctor['data'];
            
            if($data_schedule_doctor != '') {
                $cek_slot_jadwal = $base->dbGetone("SELECT count(z.pid) from regpatient z where z.dsid = '".$data_schedule_doctor['dsid']."' AND date(z.reg_date) = '{$tgl}'");
                $sisa = $data_schedule_doctor['slot_jadwal'] - $cek_slot_jadwal;
                $terdaftar = $cek_slot_jadwal;

                if($cek_slot_jadwal >= $data_schedule_doctor['slot_jadwal']){
                    $slot_jadwal = true;
                    $message = 'Slot jadwal dokter '.$data_schedule_doctor['name_real'].' telah habis';
                } else {
                    $slot_jadwal = false;
                    $message = 'Slot jadwal dokter '.$data_schedule_doctor['name_real'].' belum habis';
                }

                $data = array(
                    'response' => 'success',
                    'slot_jadwal' => $slot_jadwal,
                    'sisa_slot' => $sisa,
                    'slot_terpakai' => $terdaftar,
                    'message' => $message
                );
            } else {
                $data = array(
                    'response' => 'failed',
                    'message' => 'doctor schedule tidak ditemukan'
                );
            }

            if($return_type == 'xml') {
                header('Content-Type: text/xml');
                $data = $this->set_data_xml_array($data);
            } else {
                header('Content-Type: application/json');
                $data = json_encode($data);
            }
        }

        die($data);     
    }

    /**
     * function untuk cek data sebelum konfirmasi pendafataran mandiri online
     * 
     * @param object $base tera template
     * @param string $no_rm no rm pasien
     * @param string $dsid doctor schedule id
     * @param integer $debitur debitur id untuk get asuransi
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_confirm_reservation( $base ) {
        $return_type = $this->get_var('return_type', 'xml');
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $no_rm = $this->get_var('no_rm');
            $dsid = $this->get_var('dsid');
            $debitur = $this->get_var('debitur');       
            
            $patient = $this->sub_get_patient ( $base, 'json' );
            $patient = json_decode($patient, true);
            $data_patient = $patient['data'];

            $debitur = $this->sub_get_debitur ( $base, 'json' );
            $debitur = json_decode($debitur, true);
            $data_debitur = $debitur['data'];

            $schedule_doctor = $this->sub_get_schedule_doctor($base, 'json');
            $schedule_doctor = json_decode($schedule_doctor, true);
            $data_schedule_doctor = $schedule_doctor['data'];

            $departement = $base->dbGetone("SELECT name_short from department where did=".$data_schedule_doctor['did']."");

            $asuransi = $this->sub_get_asuransi_by_debitur ( $base, 'json' );
            $asuransi = json_decode($asuransi, true);
            $data_asuransi = $asuransi['data'];

            $data = array(
                'tanggal_reservasi' => date('d-m-Y'),
                'no_pid' => $this->get_medical_record_id($data_patient['pid']),
                'nama_pasien' => $data_patient['name_real'],
                'debitur' => $data_debitur['debitur_name'],
                'poli' => $departement,
                'dokter' => $data_schedule_doctor['name_real'],
                'debitur_id' => $data_debitur['debid'],
                'asuransi_id' => $data_asuransi['ifirm_id'],
                'fgid' => $data_asuransi['fgid'],
            );
            
            if($return_type == 'xml') {
                header('Content-Type: text/xml');
                $data = $this->set_data_xml_array($data);
            } else {
                header('Content-Type: application/json');
                $data = json_encode($data);
            }
        }

        die($data); 
    }

    /**
     * function untuk aksi konfirmasi pendaftaran mandiri online
     * 
     * @param object $base tera template
     * @param string $no_rm no rm pasien
     * @param string $dsid doctor schedule id
     * @param integer $debitur debitur id untuk get asuransi
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_act_confirm_reservation( $base ) {
        $return_type = $this->get_var('return_type', 'xml');
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $no_rm = $this->get_var('no_rm');
            $dsid = $this->get_var('dsid');
            $debitur = $this->get_var('debitur');       
            
            $patient = $this->sub_get_patient ( $base, 'json' );
            $patient = json_decode($patient, true);
            $data_patient = $patient['data'];

            $debitur = $this->sub_get_debitur ( $base, 'json' );
            $debitur = json_decode($debitur, true);
            $data_debitur = $debitur['data'];

            $schedule_doctor = $this->sub_get_schedule_doctor($base, 'json');
            $schedule_doctor = json_decode($schedule_doctor, true);
            $data_schedule_doctor = $schedule_doctor['data'];

            $departement = $base->dbGetone("SELECT name_short from department where did=".$data_schedule_doctor['did']."");

            $asuransi = $this->sub_get_asuransi_by_debitur ( $base, 'json' );
            $asuransi = json_decode($asuransi, true);
            $data_asuransi = $asuransi['data'];

            $ifirm_id = ($data_asuransi['ifirm_id']) ? $data_asuransi['ifirm_id'] : NULL;
            $id_asuransi = ($data_asuransi['ifirm_id']) ? $data_asuransi['ifirm_id'] : 0;
            $id_debitur = $data_debitur['debid'];
            $fgid = ($data_asuransi['fgid']) ? $data_asuransi['fgid'] : 1;
            $user_create = -541;

            $newregpid = $base->dbGetOne("select nextval('regpatient_regpid_seq')");

            $lock_sql = "SELECT * FROM regpatient_sequence WHERE doc_id = {$data_schedule_doctor['pid']} AND dsid = {$dsid} AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = DATE(NOW()) FOR UPDATE";
            $base->dbQuery($lock_sql);
            $urutan = $base->dbGetOne("SELECT COUNT(urutan) FROM regpatient_sequence WHERE doc_id = {$data_schedule_doctor['pid']} AND dsid = {$dsid} AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = DATE(NOW()) AND urutan <= 100");

            if($id_debitur == '3' || $id_debitur == '4'){
                $urutan = $base->dbGetOne("SELECT MAX(urutan) FROM regpatient_sequence WHERE doc_id = {$data_schedule_doctor['pid']} AND dsid = {$dsid} AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = DATE(NOW()) AND urutan > 100");
                if($urutan != NULL) {
                    $urutan += 1;
                } else {
                    $urutan = 101;
                }
            }  else {
                $urutan = $base->dbGetOne("SELECT COUNT(urutan) FROM regpatient_sequence WHERE doc_id = {$data_schedule_doctor['pid']} AND dsid = {$dsid} AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = DATE(NOW()) AND urutan <= 100");
                if($urutan != NULL) {
                    $urutan     += 1;
                } else {
                    $urutan     = 1;
                }
            }

            $cek_double = $base->dbGetone("SELECT count(r.pid)
            FROM regpatient r 
            WHERE r.pid = ".$data_patient['pid']." AND DATE(r.reg_date) = date(now())
            AND r.is_inpatient = 'f' AND r.dsid = ".$dsid."
            AND r.current_dept_nr = ".$data_schedule_doctor['did']."");

            $cek_ranap = $base->dbGetone("SELECT count(r.regpid)
            FROM regpatient r 
            WHERE r.pid = ".$data_patient['pid']." AND r.is_inpatient = 't' AND r.is_discharged='f'");

            if($cek_ranap < 1) {
                if($cek_double < 1) { 
                    // if($ifirm_id !='') {
                    //  $ifirm_id = $ifirm_id;
                    //  $fgid = 5;
                    // } else {
                    //  $ifirm_id = 'NULL';
                    //  $fgid = NULL;
                    // }

                    if($fgid != NULL) {
                        $sql = "insert into regpatient(regpid,pid,current_dept_nr,doctor_id,reg_date,create_time,create_id,waktu_periksa,modify_id,modify_time,is_inpatient,is_icu,is_discharged,is_in_dept,dsid,ifirm_id,urutan,no_urut,status,is_perjanjian,is_kiosk,id_debitur,id_asuransi,fgid)values(".$newregpid.",".$data_patient['pid'].",".$data_schedule_doctor['did'].",".$data_schedule_doctor['pid'].",now(),now(),'".$user_create."',now(),".$user_create.",now(),'f','f','f','f','".$dsid."',".$ifirm_id.",'".$urutan."','".$urutan."','".$urutan."','f','t','".$id_debitur."','".$id_asuransi."',".$fgid.")";
                    } else {
                        $sql = "insert into regpatient(regpid,pid,current_dept_nr,doctor_id,reg_date,create_time,create_id,waktu_periksa,modify_id,modify_time,is_inpatient,is_icu,is_discharged,is_in_dept,dsid,ifirm_id,urutan,no_urut,status,is_perjanjian,is_kiosk,id_debitur,id_asuransi)values(".$newregpid.",".$data_patient['pid'].",".$data_schedule_doctor['did'].",".$data_schedule_doctor['pid'].",now(),now(),'".$user_create."',now(),".$user_create.",now(),'f','f','f','f','".$dsid."',".$ifirm_id.",'".$urutan."','".$urutan."','".$urutan."','f','t','".$id_debitur."','".$id_asuransi."')"; 
                    }
    
    
                    $ok = $base->dbQuery($sql);
                    $sql = "SELECT * FROM regpatient where regpid=-1";
                    $rs  = $base->dbQuery($sql);
                    $sql = $base->db->getInsertSql($rs,$sql);
                } else {
                    $data = array(
                        'response' => 'failed',
                        'message' => 'pasien '.$data_patient['name_real'].' sudah ada jadwal ke dokter '.$data_schedule_doctor['name_real']
                    );
                }
            } else {
                $data = array(
                    'response' => 'failed',
                    'message' => 'pasien '.$data_patient['name_real'].' masih memiliki registrasi rawat inap yang aktif, silahkan hubungi humas'
                );
            }

            if($ok) {
                $data = array(
                    'response' => 'success',
                    'message' => 'data berhasil disimpan',
                    'kode_print' => $newregpid
                );
            }
            
            if($return_type == 'xml') {
                header('Content-Type: text/xml');
                $data = $this->set_data_xml_array($data);
            } else {
                header('Content-Type: application/json');
                $data = json_encode($data);
            }
        }

        die($data); 
    }

    /**
     * function untuk data print tiket
     * 
     * @param object $base tera template
     * @param string $regpid kode print
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_print_confirm_reservation ( $base ) {
        $return_type = $this->get_var('return_type', 'xml');
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $regpid = $this->get_var('regpid');

            $sql = "SELECT 
                    r.regpid,
                    p.pid,
                    to_char(r.reg_date, 'dd-mm-YYYY HH24:MI') AS tanggal_kunjungan,
                    to_char(r.reg_date, 'dd/mm/YYYY - HH24:MI:SS') AS tanggal_cetak,
                    d.name_formal AS poliklinik,
                    rs.urutan AS urutan,
                    (SELECT debitur_name FROM debitur WHERE debid=r.id_debitur) AS debitur,
                    (CASE WHEN r.ifirm_id IS NOT NULL
                        THEN (SELECT ifirm_name FROM insurance_firm WHERE ifirm_id=r.ifirm_id)
                        ELSE 'UMUM'
                    END) AS penjamin,
                    CASE
                        WHEN p.pid = 0 THEN r.nama_bebas
                        ELSE p.name_real
                    END AS nama_pasien,
                    CASE
                        WHEN p.pid = 0 
                            THEN 
                                CASE
                                    WHEN r.sex_bebas = 'f' THEN 'P'
                                    ELSE 'L'
                                END
                        WHEN p.pid != 0 
                            THEN 
                                CASE
                                    WHEN p.sex= 'f' THEN 'P'
                                    ELSE 'L'
                                END
                    END AS gender_pasien,
                    CASE
                        WHEN p.pid = 0 THEN r.lahir_bebas
                        ELSE p.date_birth
                    END AS lahir_pasien,
                    CASE
                        WHEN p.pid = 0 THEN r.alamat_bebas
                        ELSE p.addr_str1
                    END AS alamat_pasien,
                    (SELECT name_real FROM person WHERE pid = r.doctor_id) AS dokter,
                    (SELECT name_real FROM person WHERE pid = r.create_id) AS user,
                    p.ph_code,p.ph_nr,p.mobile_nr,r.id_debitur, ds.jenis_poli,
                    CASE 
                        WHEN (SELECT COUNT(regpid) FROM regpatient WHERE pid = p.pid) >= '2'
                            THEN 'lama'
                        ELSE 
                            'baru'
                    END AS kunjungan
                    FROM regpatient r
                    JOIN person p ON r.pid = p.pid
                    JOIN regpatient_sequence rs ON r.regpid = rs.regpid
                    JOIN department d ON r.current_dept_nr = d.did
                    LEFT JOIN doctor_schedule ds ON r.dsid = ds.dsid
                WHERE r.regpid={$regpid}";

            $rs  = $base->dbQuery($sql);

            $param = array('regpid', 'pid', 'tanggal_kunjungan', 'tanggal_cetak', 'poliklinik', 'urutan', 'debitur', 'penjamin', 'nama_pasien', 'gender_pasien', 'lahir_pasien', 'alamat_pasien', 'dokter', 'user', 'ph_code', 'ph_nr', 'mobile_nr', 'id_debitur', 'jenis_poli', 'kunjungan');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs, $param);
            } else {
                $data = $this->set_data_json($rs, $param);
            }
        }

        die($data); 
    }

    /**
     * function untuk get data penjamin
     * 
     * @param object $base tera template
     * @param string $ifirm_id penjamin id (opsional)
     * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_get_penjamin($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }

        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $penjamin_id = $this->get_var('penjamin_id');

            $w_penjamin = '';
            if($penjamin_id != '') {
                $w_penjamin = "AND if.ifirm_id={$penjamin_id}";
            }

            $sql = "SELECT if.ifirm_name, if.ifirm_id 
                    FROM insurance_firm if
                    JOIN firm_type ft ON if.ftid=ft.ftid 
                    WHERE if.is_valid = 't' AND ft.is_cc='f' AND if.is_penjamin='t' {$w_penjamin}
                    AND if.end_date >= now() 
                    ORDER BY LOWER(if.ifirm_name) ";
            $rs  = $base->dbQuery($sql);

            $param = array('ifirm_id', 'ifirm_name');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs, $param);
            } else {
                $data = $this->set_data_json($rs, $param);
            }
        }

        die($data);
    }

    /**
     * function untuk get data kamar
     * 
     * @param object $base tera template
     * @param string $country_id negara id (opsional)
     * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_get_bed($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }

        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {      
            $kelas = $this->get_var('kelas');

            // $w_country = '';
            // if($country_id != '') {
            //     $w_country = "WHERE countryid={$country_id}";
            // }

            if ($kelas!='') {
                $addSql = "AND a.hcid = ".$kelas;
            }

            $sql = "SELECT room_prefix,class_name,count(hbid) as jml_bed,((count(hbid))-(count(pid))) as jml_tersedia
                    FROM
                    (
                    SELECT  d.req_hcid,d.pid,d.regpid,d.name_real,d.name_marga,d.sex, d.doctor_id, d.referrer_notes, 
                                            a.is_temp_closed AS class_closed,d.is_in_dept,d.is_differ,
                                            b.is_temporary_closed AS room_closed,b.room_prefix,b.hrid,b.room_nr, b.room_location,b.urutan,
                                            c.is_temporary_closed AS bed_closed,c.hbid,c.status,c.bed_nr,c.description,d.reg_date,c.start_booked,d.bill_status,a.hcid,
                                             a.class_name
                                            ,(SELECT x.nurse_station_name FROM hotel_nurse_station x WHERE x.hnsid=b.hnsid) AS paviliun
                                            , c.is_booked, c.bed_prefix , c.status, c.patient_in
                                    FROM    hotel_class a,hotel_room b, hotel_bed c
                                    LEFT JOIN (
                                                SELECT  f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                                        g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid 
                                                FROM    person f,regpatient g 
                                                WHERE   f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                                            ) d ON d.current_bed_nr=c.hbid 
                                    WHERE   a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f' and b.is_aktif = 't' ".$addSql."
                                            ORDER BY c.hrid,c.bed_nr 
                    ) x
                    GROUP BY room_prefix,class_name";
            $rs = $base->dbQuery($sql);

            $param = array('room_prefix', 'class_name','jml_bed','jml_tersedia');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs, $param);
                }
            }
        }
        
        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * function untuk get data provinsi
     * 
     * @param object $base tera template
     * @param string $province_id provinsi id (opsional)
     * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_get_province($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }

        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {      
            $province_id = $this->get_var('province_id');

            $w_province = '';
            if($province_id != '') {
                $w_province = "WHERE prov_id={$province_id}";
            }

            $sql_province = "SELECT prov_id, provinsi, countryid FROM provinsi {$w_province} ORDER BY provinsi ASC";
            $rs_province = $base->dbQuery($sql_province);

            $param = array('prov_id', 'provinsi', 'countryid');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_province, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_province, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_province, $param);
                }
            }
        }
        
        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * function untuk get data kota/kabupaten
     * 
     * @param object $base tera template
     * @param string $city_id kota/kabupaten id (opsional)
     * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_get_city($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }

        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {      
            $city_id = $this->get_var('city_id');
            $province_id = $this->get_var('province_id');

            $where = '';
            $w_city = '';
            if($city_id != '') {
                $where = "WHERE";
                $w_city = $where." kab_id={$city_id}";
            }

            $w_province = '';
            if($province_id != '') {
                $where = ($where != '') ? "AND" : "WHERE";
                $w_province = $where." prov_id={$province_id}";
            }

            $sql_city = "SELECT kab_id, kabupaten, prov_id FROM kabupaten {$w_city} {$w_province} ORDER BY kabupaten ASC";
            $rs_city = $base->dbQuery($sql_city);

            $param = array('kab_id', 'kabupaten', 'prov_id');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_city, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_city, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_city, $param);
                }
            }
        }
        
        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * function untuk get data kecamatan
     * 
     * @param object $base tera template
     * @param string $kecamatan_id kecamatan id (opsional)
     * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_get_kecamatan($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }

        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {      
            $kecamatan_id = $this->get_var('kecamatan_id');
            $city_id = $this->get_var('city_id');
            $province_id = $this->get_var('province_id');

            $where = '';
            $w_kecamatan = '';
            if($kecamatan_id != '') {
                $where = "WHERE";
                $w_kecamatan = "WHERE kec_id={$kecamatan_id}";
            }

            $w_city = '';
            if($city_id != '') {
                $where = ($where != '') ? "AND" : "WHERE";
                $w_city = $where." kab_id={$city_id}";
            }

            $w_province = '';
            if($province_id != '') {
                $where = ($where != '') ? "AND" : "WHERE";
                $w_province = $where." prov_id={$province_id}";
            }

            $sql_kecamatan = "SELECT kec_id, kecamatan, kab_id, prov_id FROM kecamatan {$w_kecamatan} {$w_city} {$w_province} ORDER BY kecamatan ASC";
            $rs_kecamatan = $base->dbQuery($sql_kecamatan);

            $param = array('kec_id', 'kecamatan', 'kab_id', 'prov_id');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_kecamatan, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_kecamatan, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_kecamatan, $param);
                }
            }
        }
        
        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * function untuk get data kelurahan
     * 
     * @param object $base tera template
     * @param string $kelurahan_id kelurahan id (opsional)
     * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_get_kelurahan($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }

        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {      
            $kelurahan_id = $this->get_var('kelurahan_id');
            $kecamatan_id = $this->get_var('kecamatan_id');
            $city_id = $this->get_var('city_id');
            $province_id = $this->get_var('province_id');

            $where = '';
            $w_kelurahan = '';
            if($kelurahan_id != '') {
                $where = "WHERE";
                $w_kelurahan = "WHERE kel_id={$kelurahan_id}";
            }

            $w_kecamatan = '';
            if($kecamatan_id != '') {
                $where = ($where != '') ? "AND" : "WHERE";
                $w_kecamatan = $where." kec_id={$kecamatan_id}";
            }

            $w_city = '';
            if($city_id != '') {
                $where = ($where != '') ? "AND" : "WHERE";
                $w_city = $where." kab_id={$city_id}";
            }

            $w_province = '';
            if($province_id != '') {
                $where = ($where != '') ? "AND" : "WHERE";
                $w_province = $where." prov_id={$province_id}";
            }

            $sql_kelurahan = "SELECT kel_id, kelurahan, kode_pos, kec_id, kab_id, prov_id FROM kelurahan {$w_kelurahan} {$w_kecamatan} {$w_city} {$w_province} ORDER BY kelurahan ASC";
            $rs_kelurahan = $base->dbQuery($sql_kelurahan);

            $param = array('kel_id', 'kelurahan', 'kode_pos', 'kec_id', 'kab_id', 'prov_id');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_kelurahan, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_kelurahan, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_kelurahan, $param);
                }
            }
        }
        
        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * function untuk get data suku bangsa
     * 
     * @param object $base tera template
     * @param string $suku_bangsa_id suku bangsa id (opsional)
     * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_get_suku_bangsa($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }

        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {      
            $suku_bangsa_id = $this->get_var('suku_bangsa_id');

            $w_suku_bangsa = '';
            if($suku_bangsa_id != '') {
                $w_suku_bangsa = "WHERE sbid={$suku_bangsa_id}";
            }

            $sql_suku_bangsa = "SELECT sbid, prov_id, provinsi, nama_suku FROM suku_bangsa {$w_suku_bangsa} ORDER BY provinsi ASC, nama_suku ASC";
            $rs_suku_bangsa = $base->dbQuery($sql_suku_bangsa);

            $param = array('sbid', 'prov_id', 'provinsi', 'nama_suku');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_suku_bangsa, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_suku_bangsa, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_suku_bangsa, $param);
                }
            }
        }
        
        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * function untuk get data pekerjaan
     * 
     * @param object $base tera template
     * @param string $pekerjaan_id pekerjaan id (opsional)
     * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_get_pekerjaan($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }

        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {      
            $pekerjaan_id = $this->get_var('pekerjaan_id');

            $w_pekerjaan = '';
            if($pekerjaan_id != '') {
                $w_pekerjaan = "AND id_job={$pekerjaan_id}";
            }

            $sql_pekerjaan = "SELECT id_job, pekerjaan, is_status FROM pekerjaan WHERE is_status = 't' {$w_pekerjaan} ORDER BY pekerjaan ASC";
            $rs_pekerjaan = $base->dbQuery($sql_pekerjaan);

            $param = array('id_job', 'pekerjaan', 'is_status');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_pekerjaan, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_pekerjaan, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_pekerjaan, $param);
                }
            }
        }
        
        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * function untuk get data pendidikan
     * 
     * @param object $base tera template
     * @param string $pendidikan_id pendidikan id (opsional)
     * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
     * @param string $return_type tipe pengembalian yang diminta
     * @return JSON|XML
     */
    function sub_get_pendidikan($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }

        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {      
            $pendidikan_id = $this->get_var('pendid$pendidikan_id');

            $w_pekerjaan = '';
            if($pendidikan_id != '') {
                $w_pendidikan = "AND id_pendidikan={$pendidikan_id}";
            }

            $sql_pendidikan = "SELECT id_pendidikan, pendidikan, is_status FROM pendidikan WHERE is_status = 't' {$w_pendidikan} ORDER BY pendidikan ASC";
            $rs_pendidikan = $base->dbQuery($sql_pendidikan);

            $param = array('id_pendidikan', 'pendidikan', 'is_status');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_pendidikan, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_pendidikan, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_pendidikan, $param);
                }
            }
        }
        
        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * api get jadwal dokter
     * 
     * @param object $base object tera template
     * @param string $no_rm no rekam medis pasien
     * @param integer $dsid jadwal dokter id
     * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @param string $passing_return tipe pengembalian untuk kebutuhan fungsi check lewat dan slot jadwal, confirm_reservasi
     * @return JSON|XML
     */
    function sub_get_schedule_doctor_v2($base , $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $tgl            = $this->get_var('tgl');
            $doctor_id      = $this->get_var('doctor_id');
            $doctor_name    = $this->get_var('doctor_name');
            if($this->get_var('jadwal_doctor_id') != '') {
                $dsid           = $this->get_var('jadwal_doctor_id');
            } else {
                $dsid           = $this->get_var('dsid');
            }
            

            if($tgl != '') {
                $exp = explode('-', $tgl);

                $d = $exp[2];
                $m = $exp[1];
                $y = $exp[0];
            } else {
                $tstamp = time();

                $d = date('d',$tstamp);
                $m = date('m',$tstamp);
                $y = date('Y',$tstamp);
            }

            $tstamp2 = mktime(date('G'),0,0,$m,$d,$y);
            $dates = getdate($tstamp2);
            $numday = $dates['wday'];

            if($dsid != "") {
                $w_dsid = " AND ds.dsid='{$dsid}'";
            }   

            $sql_schedule_doctor = "SELECT ds.jenis_poli, ds.end_hour, ds.end_minute, ds.slot_jadwal, d.did, p.pid, ds.dsid, d.name_short, p.name_real
                                    FROM person p
                                    INNER JOIN emp e ON e.pid=p.pid
                                    INNER JOIN doctor_schedule ds ON ds.pid=p.pid
                                    INNER JOIN department d ON d.did=ds.did
                                    WHERE e.is_discharged='f' AND ds.weekday='{$numday}' {$w_dsid}
                                    AND ds.pid NOT IN (SELECT du.pid FROM doctor_unschedule du WHERE du.pid=ds.pid 
                                    AND date(du.akhir) = date(now()) AND du.jenis_poli = ds.jenis_poli)
                                    ORDER BY d.name_short";
            // echo $sql_schedule_doctor;
            $rs_schedule_doctor = $base->dbQuery($sql_schedule_doctor);

            $param = array('jenis_poli', 'end_hour', 'end_minute', 'slot_jadwal', 'did', 'pid', 'dsid', 'name_short', 'name_real');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_schedule_doctor, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_schedule_doctor, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_schedule_doctor, $param);
                }
            }
        }

        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }       
    }

    /**
     * function pendaftaran online
     * 
     * @return JSON|XML
     */
     function sub_act_pendaftaran($base) {
                // $base->db->debug=true;
                $return_type = $this->get_var('return_type', 'xml');
                $check_auth = $this->check_authorization($base, $return_type);

                if($check_auth == false) {
                        $pid = $this->get_var('pid');
                        $dsid = $this->get_var('dsid');
                        $tgl = $this->get_var('tgl');
                        $notes = $this->get_var('notes');

                        $data=array();
                        $data['peid']             =$base->dbGetOne("SELECT NEXTVAL('perjanjian_peid_seq')");
                        $data['pid']              =$this->get_var('pid');

                        $data_person = $base->dbQuery("SELECT name_real, addr_str1, workplace, office_ph_nr, birth_place, date_birth, mobile_nr, sex
                                                                                        FROM person
                                                                                        WHERE pid = {$this->get_var('pid')}");
                        $data_doctor = $base->dbQuery("SELECT did, pid
                                                                                        FROM doctor_schedule
                                                                                        WHERE dsid = {$this->get_var('dsid')}");
                        $data['nama']             = $data_person->fields['name_real'];
                        $data['alamat']           = $data_person->fields['addr_str1'];
                        $data['workplace']        = $data_person->fields['workplace'];
                        $data['telp_kantor']      = $data_person->fields['office_ph_nr'];
                        $data['birth_place']  = $data_person->fields['birth_place'];
                        $data['date_birth']   = $data_person->fields['date_birth'];
                        $data['nama_kantor']  = $data_person->fields['workplace'];
                        $data['did']              = $data_doctor->fields['did'];
                        $data['doctor_id']        = $data_doctor->fields['pid'];
                        $data['telp']             = $data_person->fields['mobile_nr'];
                        $data['create_id']        = -541;
                        $data['dsid']             = $dsid;

                        $data['sex']              = $data_person->fields['sex'];
                        $data['notes']            = $notes;
                        $data['tipe_janji']   = 0;

                        $urutan = $base->dbGetOne("SELECT MAX(urutan) FROM perjanjian WHERE doctor_id = {$data_doctor->fields['pid']} AND dsid = {$dsid} AND DATE(tgl_janji) = '{$tgl}'") + 1;
                        $data['urutan']         = $data['no_urut'] = $urutan;
                        $data['tgl_janji']              = $tgl;


                        $sql = "SELECT * FROM perjanjian WHERE 1=2";
                        $rs  = $base->dbquery($sql);
                        $sqli = $base->db->getInsertSQL($rs,$data);
                        $ok = $base->dbquery($sqli);

                        $klinik = $base->dbQuery("SELECT (COALESCE(LPAD(ds.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(ds.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(ds.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(ds.end_minute::VARCHAR,2,'0'))) as jadwal, d.name_short, p.name_real
                                                    FROM person p
                                                    INNER JOIN emp e ON e.pid=p.pid
                                                    INNER JOIN doctor_schedule ds ON ds.pid=p.pid
                                                    INNER JOIN department d ON d.did=ds.did
                                                    WHERE ds.dsid = ".$dsid);
                        $no_urut = $urutan;
                        $poli = $klinik->fields['name_short'];
                        $jadwal = $klinik->fields['jadwal'];
                        $dr = $klinik->fields['name_real'];

                        if($base->db->debug) {
                                $base->db->rollBackTrans();
                                die('END OF DEBUGING');
                        }
                        if($ok) {
                                $base->db->commitTrans();
                                $data = array(
                                        'response' => 'success',
                                        'message' => 'data berhasil disimpan',
                                        'antrian' => $no_urut,
                                        'poli' => $poli.' ( '.$jadwal.' ) ',
                                        'dokter' => $dr,
                                );
                        } else {
                                $base->db->rollBackTrans();
                                $data = array(
                                        'response' => 'failed',
                                        'message' => 'data gagal disimpan',
                                );
                        }

                        if($return_type == 'xml') {
                                header('Content-Type: text/xml');
                                $data = $this->set_data_xml_array($data);
                        } else {
                                header('Content-Type: application/json');
                                $data = json_encode($data);
                        }
                }

                die($data);
        }

    function sub_act_pendaftaran_umum($base){
    return $this->sub_act_pendaftaran_v2($base,'true');
    }
    
    function sub_act_pendaftaran_v2($base, $is_umum = 'false') {
        //$base->db->debug = true;
        $return_type = $this->get_var('return_type', 'xml');
        $check_auth = $this->check_authorization($base, $return_type);
        if($check_auth == false) {
            $no_rm = $this->get_var('no_rm');
            $dsid = $this->get_var('dsid');
            $tgl = $this->get_var('tgl');
            $time = $this->get_var('time');
        $ifirm_id = $this->get_var('ifirm_id',7638);
        $ifirm_id = ($is_umum == 'false') ? $ifirm_id : '';
            $reg_date = $tgl." ".$time;

    $nama_peserta       = $this->get_var('nama_peserta');
    $jenis_peserta      = $this->get_var('jenis_peserta');
    $no_kartu       = $this->get_var('no_kartu');
    $nama_kelas_jaminan = $this->get_var('nama_kelas_jaminan');
    $nik            = $this->get_var('nik');
    $sep            = $this->get_var('sep');
    $kdprovider     = $this->get_var('kdprovider');
    $nmprovider     = $this->get_var('nmprovider');
    $tgl_lahir      = $this->get_var('tgl_lahir');
    $no_rujukan     = $this->get_var('no_rujukan');
    $tgl_rujukan        = $this->get_var('tgl_rujukan');
    $diagnosa_awal      = $this->get_var('diagnosa_awal');
    $catatan        = $this->get_var('catatan');
    $poli_tujuan        = $this->get_var('poli_tujuan');
    $tgl_sep        = $this->get_var('tgl_sep');
    $no_telp        = $this->get_var('no_telp');
            
            $patient = $this->sub_get_patient ( $base, 'json' );
            $patient = json_decode($patient, true);
            $data_patient = $patient['data'];

            $schedule_doctor = $this->sub_get_schedule_doctor($base, 'json');
            $schedule_doctor = json_decode($schedule_doctor, true);
            $data_schedule_doctor = $schedule_doctor['data'][0];
            $departement = $base->dbGetone("SELECT name_short from department where did=".$data_schedule_doctor['did']."");

            //$asuransi = $this->sub_get_asuransi_by_debitur ( $base, 'json' );
            //$asuransi = json_decode($asuransi, true);
            //$data_asuransi = $asuransi['data'];

            //$debitur = $this->sub_get_debitur ( $base, 'json' );
            //$debitur = json_decode($debitur, true);
            //$data_debitur = $debitur['data'];

            //$ifirm_id = ($data_asuransi['ifirm_id']) ? $data_asuransi['ifirm_id'] : NULL;
            //$id_asuransi = ($data_asuransi['ifirm_id']) ? $data_asuransi['ifirm_id'] : 0;
            //$id_debitur = $data_debitur['debid'];
            //$fgid = ($data_asuransi['fgid']) ? $data_asuransi['fgid'] : 1;
            $user_create = -541;

            $newregpid = $base->dbGetOne("select nextval('regpatient_regpid_seq')");

            $lock_sql = "SELECT * FROM regpatient_sequence WHERE doc_id = {$data_schedule_doctor['pid']} AND dsid = {$dsid} AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = '{$reg_date}' FOR UPDATE";
            $base->dbQuery($lock_sql);
            $urutan = $base->dbGetOne("SELECT COUNT(urutan) FROM regpatient_sequence WHERE doc_id = {$data_schedule_doctor['pid']} AND dsid = {$dsid} AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = '{$reg_date}' AND urutan <= 100");

            if($asuransi_id == '7930' || $asuransi_id == '8274'){
                $urutan = $base->dbGetOne("SELECT MAX(urutan) FROM regpatient_sequence WHERE doc_id = {$data_schedule_doctor['pid']} AND dsid = {$dsid} AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = '{$reg_date}' AND urutan > 100");
                if($urutan != NULL) {
                    $urutan += 1;
                } else {
                    $urutan = 101;
                }
            }  else {
                $urutan = $base->dbGetOne("SELECT MAX(urutan) FROM regpatient_sequence WHERE doc_id = {$data_schedule_doctor['pid']} AND dsid = {$dsid} AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = '{$reg_date}' AND urutan <= 100");
                if($urutan != NULL) {
                    $urutan     += 1;
                } else {
                    $urutan     = 1;
                }
            }

            $cek_double = $base->dbGetone("SELECT count(r.pid)
            FROM regpatient r 
            WHERE r.pid = ".$data_patient['pid']." AND DATE(r.reg_date) = '{$reg_date}'
            AND r.is_inpatient = 'f' AND r.dsid = ".$dsid."
            AND r.current_dept_nr = ".$data_schedule_doctor['did']."");

            $cek_ranap = $base->dbGetone("SELECT count(r.regpid)
            FROM regpatient r 
            WHERE r.pid = ".$data_patient['pid']." AND r.is_inpatient = 't' AND r.is_discharged='f'");

            if($cek_ranap < 1) {
                if($cek_double < 1) { 
                    if($ifirm_id ==''){
                        $ifirm_id = 'null';
                        $fgid = null;
                    }

        if($is_umum == 'false'){
                    if($fgid != NULL) {
                        $sql = "insert into regpatient(regpid,pid,current_dept_nr,doctor_id,reg_date,create_time,create_id,waktu_periksa,modify_id,modify_time,is_inpatient,is_icu,is_discharged,is_in_dept,dsid,ifirm_id,urutan,no_urut,status,is_perjanjian,id_asuransi,fgid,referrer_dr,no_sep,tgl_sep)values(".$newregpid.",".$data_patient['pid'].",".$data_schedule_doctor['did'].",".$data_schedule_doctor['pid'].",'$reg_date',now(),'".$user_create."','$reg_date',".$user_create.",now(),'f','f','f','f','".$dsid."',".$ifirm_id.",'".$urutan."','".$urutan."','f',".$fgid.",'Keinginan Sendiri','".$sep."','".$tgl_sep."')";
                    } else {
                        $sql = "insert into regpatient(regpid,pid,current_dept_nr,doctor_id,reg_date,create_time,create_id,waktu_periksa,modify_id,modify_time,is_inpatient,is_icu,is_discharged,is_in_dept,dsid,ifirm_id,urutan,no_urut,status,is_perjanjian,referrer_dr,no_sep,tgl_sep)values(".$newregpid.",".$data_patient['pid'].",".$data_schedule_doctor['did'].",".$data_schedule_doctor['pid'].",'$reg_date',now(),'".$user_create."','$reg_date',".$user_create.",now(),'f','f','f','f','".$dsid."',".$ifirm_id.",'".$urutan."','".$urutan."','".$urutan."','f','Keinginan Sendiri','".$sep."','".$tgl_sep."')"; 
                    }
   
            $verifikasi_bpjs = "INSERT INTO verifikasi_bpjs (regpid,pid,nama_peserta,jenis_peserta,no_kartu,nama_kelas_jaminan,nik,sep,create_id,create_time,kdprovider,nmprovider,tgl_lahir,no_rujukan,tgl_rujukan,diagnosa_awal,catatan,poli_tujuan,tgl_sep,no_telp) VALUES ($newregpid,".$data_patient['pid'].",'$nama_peserta','$jenis_peserta','$no_kartu','$nama_kelas_jaminan','$nik','$sep','$user_create','".date('d-m-Y H:i:s')."','$kdprovider','$nmprovider','$tgl_lahir','$no_rujukan','$tgl_rujukan','$diagnosa_awal','$catatan','$poli_tujuan','$tgl_sep','$no_telp')";
            $verifikasi_bpjs = $base->dbQuery($verifikasi_bpjs);
        }else{
            if($fgid != NULL) {
                        $sql = "insert into regpatient(regpid,pid,current_dept_nr,doctor_id,reg_date,create_time,create_id,waktu_periksa,modify_id,modify_time,is_inpatient,is_icu,is_discharged,is_in_dept,dsid,ifirm_id,urutan,no_urut,status,is_perjanjian,id_asuransi,fgid,referrer_dr)values(".$newregpid.",".$data_patient['pid'].",".$data_schedule_doctor['did'].",".$data_schedule_doctor['pid'].",'$reg_date',now(),'".$user_create."','$reg_date',".$user_create.",now(),'f','f','f','f','".$dsid."',".$ifirm_id.",'".$urutan."','".$urutan."','f',".$fgid.",'Keinginan Sendiri')";
                    } else {
                        $sql = "insert into regpatient(regpid,pid,current_dept_nr,doctor_id,reg_date,create_time,create_id,waktu_periksa,modify_id,modify_time,is_inpatient,is_icu,is_discharged,is_in_dept,dsid,ifirm_id,urutan,no_urut,status,is_perjanjian,referrer_dr)values(".$newregpid.",".$data_patient['pid'].",".$data_schedule_doctor['did'].",".$data_schedule_doctor['pid'].",'$reg_date',now(),'".$user_create."','$reg_date',".$user_create.",now(),'f','f','f','f','".$dsid."',".$ifirm_id.",'".$urutan."','".$urutan."','".$urutan."','f','Keinginan Sendiri')";
                    }
        }
     
                    $ok = $base->dbQuery($sql);
                    $sql = "SELECT * FROM regpatient where regpid=-1";
                    $rs  = $base->dbQuery($sql);
                    $sql = $base->db->getInsertSql($rs,$sql);
                } else {
                    $data = array(
                        'response' => 'failed',
                        'message' => 'pasien '.$data_patient['name_real'].' sudah ada jadwal ke dokter '.$data_schedule_doctor['name_real']
                    );
                }
            } else {
                $data = array(
                    'response' => 'failed',
                    'message' => 'pasien '.$data_patient['name_real'].' masih memiliki registrasi rawat inap yang aktif, silahkan hubungi humas'
                );
            }

            if($ok) {
                $data = array(
                    'response' => 'success',
                    'message' => 'data berhasil disimpan',
                    'kode_print' => $newregpid
                );
            }
            
            if($return_type == 'xml') {
                header('Content-Type: text/xml');
                $data = $this->set_data_xml_array($data);
            } else {
                header('Content-Type: application/json');
                $data = json_encode($data);
            }
        }

        die($data); 
    }

    /**
     * api get registrasi default hari ini
     * 
     * @param object $base object tera template
     * @param integer $rm rekam medis
     * @param integer $did departemen id
     * @param integer $doc_id dokter id
     * @param integer $dsid id jadwal
     * @param date $tgl tgl registrasi (default now)
     * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @return JSON|XML
     */
    function sub_get_regis_now($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $no_rm = $this->get_var('no_rm');
            $doc_id = $this->get_var('doc_id');
            $did = $this->get_var('did');
            $dsid = $this->get_var('dsid');
            $tgl = $this->get_var('tgl',date('d-m-Y'));
            
            $addSql = "";

            if(@intval($no_rm)){
                $addSql .= " AND x.no_rm = ".@intval($no_rm);
            }
            if($doc_id!=''){
                $addSql .= " AND x.doc_id = ".$doc_id;
            }
            if(@intval($did)){
                $addSql .= " AND x.did = ".@intval($did);
            }
            if(@intval($dsid)){
                $addSql .= " AND x.dsid = ".@intval($dsid);
            }

        //  $base->db->debug=true;

            $sql_utama = "SELECT * FROM (
                        SELECT c.pid as no_rm,(c.name_real) as nama_pasien, b.no_reg, xx.name_real as nama_dokter
                               , d.ifirm_name as penjamin, e.name_formal as department ,b.is_perjanjian
                               , c.sex as jenis_kelamin, a.urutan, b.reg_date as tgl_regis, a.dsid, a.doc_id, e.did,
                        (COALESCE(LPAD(ds.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(ds.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(ds.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(ds.end_minute::VARCHAR,2,'0'))) as jadwal
                        FROM regpatient_sequence a
                             RIGHT JOIN regpatient b ON b.regpid=a.regpid AND a.is_perjanjian='f' AND b.is_discharged='f' 
                             LEFT JOIN person c ON c.pid=b.pid
                             LEFT JOIN person xx ON (xx.pid = a.doc_id)
                             LEFT JOIN insurance_firm d ON d.ifirm_id=b.ifirm_id
                             LEFT JOIN department e ON e.did=b.current_dept_nr
                             LEFT JOIN doctor_schedule ds ON ds.dsid = a.dsid
                        UNION ALL
                        SELECT c.pid as no_rm,(CASE WHEN b.pid IS NULL THEN b.nama ELSE (c.name_real) END) as nama_pasien, NULL as no_reg, xx.name_real as nama_dokter
                               , '' as penjamin, 'Appointment' as department,'t' as is_perjanjian
                               , b.sex as jenis_kelamin, a.urutan, a.reg_date as tgl_regis, a.dsid, a.doc_id, e.did,
                        (COALESCE(LPAD(ds.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(ds.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(ds.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(ds.end_minute::VARCHAR,2,'0'))) as jadwal
                        FROM regpatient_sequence a
                             RIGHT JOIN perjanjian b ON b.peid=a.regpid AND a.is_perjanjian='t'
                             LEFT JOIN person c ON c.pid=b.pid
                             LEFT JOIN person xx ON (xx.pid = a.doc_id)
                             LEFT JOIN department e ON e.did=b.did
                            LEFT JOIN doctor_schedule ds ON ds.dsid = a.dsid
                        ) x
                WHERE DATE(x.tgl_regis) = '".date('d-m-Y',strtotime($tgl))."' {$addSql}
                ORDER BY x.urutan
                ";
            $rs_utama = $base->dbQuery($sql_utama);

            $param = array('no_rm', 'nama_pasien', 'no_reg', 'nama_dokter', 'penjamin', 'department', 'is_perjanjian', 'jenis_kelamin', 'urutan', 'tgl_regis', 'dsid', 'doc_id', 'did','jadwal');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_utama, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_utama, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_utama, $param);
                }
            }
        }

        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    /**
     * api get registrasi_perjanjian default hari ini
     * 
     * @param object $base object tera template
     * @param integer $rm rekam medis
     * @param integer $did departemen id
     * @param integer $doc_id dokter id
     * @param integer $dsid id jadwal
     * @param date $tgl tgl registrasi (default now)
     * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @return JSON|XML
     */
    function sub_get_regis_perjanjian($base, $passing_return = NULL) {
        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'xml');
        }
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $no_rm = $this->get_var('no_rm');
            $doc_id = $this->get_var('doc_id');
            $did = $this->get_var('did');
            $dsid = $this->get_var('dsid');
            $tgl = $this->get_var('tgl',date('d-m-Y'));
            
            $addSql = "";

            if(@intval($no_rm)){
                $addSql .= " AND x.no_rm = ".@intval($no_rm);
            }
            if($doc_id!=''){
                $addSql .= " AND x.doc_id = ".$doc_id;
            }
            if(@intval($did)){
                $addSql .= " AND x.did = ".@intval($did);
            }
            if(@intval($dsid)){
                $addSql .= " AND x.dsid = ".@intval($dsid);
            }

        //  $base->db->debug=true;

            $sql_utama = "SELECT * FROM (
                        SELECT c.pid as no_rm,(CASE WHEN b.pid IS NULL THEN b.nama ELSE (c.name_real) END) as nama_pasien, NULL as no_reg, xx.name_real as nama_dokter
                               , '' as penjamin, 'Appointment' as department,'t' as is_perjanjian
                               , b.sex as jenis_kelamin, a.urutan, a.reg_date as tgl_regis, a.dsid, a.doc_id, e.did,
                        (COALESCE(LPAD(ds.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(ds.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(ds.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(ds.end_minute::VARCHAR,2,'0'))) as jadwal
                        FROM regpatient_sequence a
                             RIGHT JOIN perjanjian b ON b.peid=a.regpid AND a.is_perjanjian='t'
                             LEFT JOIN person c ON c.pid=b.pid
                             LEFT JOIN person xx ON (xx.pid = a.doc_id)
                             LEFT JOIN department e ON e.did=b.did
                            LEFT JOIN doctor_schedule ds ON ds.dsid = a.dsid
                        ) x
                WHERE DATE(x.tgl_regis) = '".date('d-m-Y',strtotime($tgl))."' {$addSql}
                ORDER BY x.urutan
                ";
            $rs_utama = $base->dbQuery($sql_utama);

            $param = array('no_rm', 'nama_pasien', 'no_reg', 'nama_dokter', 'penjamin', 'department', 'is_perjanjian', 'jenis_kelamin', 'urutan', 'tgl_regis', 'dsid', 'doc_id', 'did','jadwal');

            if($return_type == 'xml') {
                $data = $this->set_data_xml($rs_utama, $param);
            } else {
                if($passing_return != '') {
                    $data = $this->set_data_json($rs_utama, $param, $passing_return);
                } else {
                    $data = $this->set_data_json($rs_utama, $param);
                }
            }
        }

        if($passing_return != '') {
            return $data;
        } else {
            die($data);
        }
    }

    function check_slot_time_boo($base,$doc_id,$did,$next_time,$until_time,$dsid,$no)
    {
        $from = $this->get_var('from');
        $timeToCheck['next_time'] = date("Y-m-d H:i:s",$next_time);
        $timeToCheck['until_time'] = date("Y-m-d H:i:s",$until_time);
        $date_dimaksud = date("Y-m-d",$next_time);
        //$max_no_urut = $this->get_max_no_urut($base,$dsid);
        $max_no_urut = 0; // ga kepakai
        
        //$base->db->debug = false;
        /*
        $sql = "SELECT * FROM (
                    SELECT a.regpid, a.pid
                           ,a.doctor_id
                           ,a.waktu_periksa
                           ,c.name_real AS nama
                           ,'f' AS is_janji
                           ,a.no_urut
                    FROM   regpatient a, doctor_schedule b, person c
                    WHERE  a.is_discharged='f'
                           AND a.is_inpatient='f'
                           AND a.dsid=b.dsid
                           AND a.pid=c.pid
                           AND a.dsid=".$dsid."
                           AND a.waktu_periksa IS NOT NULL
                           AND a.waktu_periksa BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
                    UNION ALL
                    SELECT NULL AS regpid,a.pid, a.doctor_id, a.tgl_janji
                           ,(CASE WHEN b.pid IS NOT NULL THEN b.name_real
                           ELSE a.nama
                           END) AS nama
                           ,'t' AS is_janji
                           ,a.no_urut
                    FROM   perjanjian a
                    LEFT JOIN person b
                    ON     a.pid=b.pid
                    WHERE  a.dsid=".$dsid."
                           AND a.tgl_janji IS NOT NULL
                           AND a.tgl_janji BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
                ) x";
        */
            $sql = "
                    SELECT * FROM (
                    SELECT a.regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
                    --         , myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')'))) as nama
                    , CASE WHEN d.pid=0 THEN a.nama_bebas ELSE d.name_real END as nama
                           , 'f' as is_janji, b.urutan, b.dsid
                    FROM regpatient a
                         LEFT JOIN regpatient_sequence b ON b.regpid=a.regpid
                                                       AND b.is_perjanjian='f'
                                                       AND a.is_discharged='f'
                                                       AND a.is_inpatient='f'
                         INNER JOIN doctor_schedule c ON c.dsid=b.dsid
                         LEFT JOIN person d ON d.pid=a.pid
                    WHERE b.urutan=".$no." AND b.dsid = ".$dsid." AND DATE(b.reg_date) = '".$date_dimaksud."'
                    UNION ALL
                    SELECT NULL as regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
--                 ,(CASE WHEN a.pid IS NOT NULL THEN myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')'))  ELSE a.nama END) AS nama
                    ,CASE WHEN d.pid=0 THEN a.nama ELSE d.name_real END as nama
                    , 't' AS is_janji, b.urutan, b.dsid
                    FROM perjanjian a
                         LEFT JOIN regpatient_sequence b ON b.regpid=a.peid
                         INNER JOIN doctor_schedule c ON c.dsid=b.dsid
                         LEFT JOIN person d ON d.pid=a.pid
                    WHERE b.urutan=".$no." AND b.dsid = ".$dsid." AND DATE(b.reg_date) = '".$date_dimaksud."'
                    ) x
                    WHERE x.waktu_periksa IS NOT NULL
                            AND x.urutan=".$no." AND x.dsid=".$dsid." AND DATE(x.waktu_periksa) = '".$date_dimaksud."' 
                            --AND x.waktu_periksa BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
                    ";          
                #echo $sql."<br><br>\n\n";
        $rs  = $base->dbQuery($sql);
        
        //$base->db->debug = false;
        
        $pasien['pid'] = $rs->fields['pid'];
        $pasien['nama_janji'] = $rs->fields['nama'];
        $pasien['peid'] = $rs->fields['peid'];
        $pasien['color'] = '#FFFFFF';
        
        if(!$rs->EOF) // ada pasien
        {
            $pasien['name'] = $rs->fields['nama'];
            $pasien['color'] = '#FFDDDD';
            $pasien['no_urut'] = $rs->fields['no_urut'];
        }
        else
        {
            $nd = getdate();
            $now = mktime($nd['hours'],$nd['minutes'],$nd['seconds'],$nd['mon'],$nd['mday'],$nd['year']);
            #echo $next_time." - ".$now."<br>";
            if($next_time < $now) // waktunya sudah lewat
            {               
                $pasien['func'] = '';
                $pasien['color'] = '#E4E4E4';
            }
            else
            {               
                $pasien['func'] = '<input type="button" value="'.$base->getLang('Pilih waktu ini').'" class="buttons" onclick="{CLICK}">';
                $pasien['no_urut'] = $max_no_urut + 1;
            }
        }
        #$base->db->debug = true;
        return $pasien;
    }

    function sub_auth($base) {
        $return_type = $this->get_var('return_type', 'xml');
        $check_auth = $this->check_authorization($base, $return_type);

        if($check_auth == false) {
            $myid   = $this->S['userdata']->pid;
            $username = $this->get_var('username');
            $password = $this->get_var('password');
            

            $sql = "SELECT login_id FROM web_users WHERE login_name = '".$username."' AND login_pass = '".md5($password)."'";
            $rs  = $base->dbQuery($sql);
            
            if($rs->fields['login_id']) {
                $data = array(
                    'response' => '1',
                    'message' => 'Login Berhasil !'
                );
            }else{
                $data = array(
                    'response' => '0',
                    'message' => 'Login Gagal Periksa Kembali Username dan Password anda !'
                );
            }
            
            if($return_type == 'xml') {
                header('Content-Type: text/xml');
                $data = $this->set_data_xml_array($data);
            } else {
                header('Content-Type: application/json');
                $data = json_encode($data);
            }
        }

        die($data); 
    }

    /** END API FUNCTION  */
}

?>
