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
				'count'	=> $count,
				'data' => NULL
			);
		} else {
			$count = $result->recordCount();
			$arr = array(
				'response' => 'success',
				'count'	=> $count,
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
			'response' 	=> 'failed',
			'message'	=> 'no authorization'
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
	function set_data_json($result, $param, $tipe='data', $force_index = false) {
		if($passing_return == NULL) {
			header('Content-Type: application/json');
		}
		if($result->EOF) {
			$data = array(
				// 'response' => 'success',
				// 'count' => 0,
				$tipe => NULL
			);
		} else {
			$count = $result->recordCount();

			$data = array(
				// 'response' => 'success',
				// 'count' => $count,
				$tipe => NULL
			);

			if($count > 1 || $force_index == true) {
				$index = 0;
				while(!$result->EOF) {
					foreach ($param as $key => $value) {
						$data[$tipe][$index][$value] .= htmlspecialchars(htmlentities($result->fields[$value]));
					}
					$result->moveNext();
					$index++;
				}
			} else {
				while(!$result->EOF) {
					foreach ($param as $key => $value) {
						$data[$tipe][$value] .= htmlspecialchars(htmlentities($result->fields[$value]));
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
		$req_secret_user 	= $this->get_header_server('PHP_AUTH_USER');
		$req_secret_pass 	= $this->get_header_server('PHP_AUTH_PW');
		
		if($req_secret_user == '' || $req_secret_pass == '')
		{
			$no_auth = true;
			$this->act_no_auth($return_type);
			return $no_auth;
		}
			
		$req_auth = base64_encode($req_secret_user.':'.$req_secret_pass);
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
		// 	$mail->AddCC($emailnya, $name);
		// }


		$mail->Subject = 'Tes Email';
		$mail->Body = ('a');
		
		
		if(!$mail->send())
		{
			echo 'Gagal Kirim email';
		}
	}

	/*function mailPHP() {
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
	}*/

	function validator($valid){
		$p1     = $this->Q;
		$p2     = $this->P;
		$param  = array_merge($p1, $p2);
		$status = true;
		$msg    = array();
		foreach($valid as $key => $val){
			if(empty($param[$val])){
					$msg    = $val;
					$status = false;
					break;
			}
		}
		return array("status" => $status, 'message' => 'Param '.$msg.' cannot be null.');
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

	function func_verify_rm($base, $norm, $birth_date ) {
		$sql    = "
				SELECT
					pid, name_real, date_birth, sex, religion, addr_str1, mobile_nr1,
					email, nat_id_nr as no_ktp, birth_place, AGE(date_birth) as age
				FROM person
				WHERE
					pid = $norm AND 
					DATE(date_birth) = DATE('$birth_date')";
			$rs = $base->dbQuery($sql);
			
			if($rs->EOF){
				$data = array (
					"message"	=> "not found"
				);
			} else {
				$konversi_age = str_replace('mons','bulan',$rs->fields['age']);
				$konversi_age = str_replace('years','tahun',$konversi_age);
				$konversi_age = str_replace('days','hari',$konversi_age);

				$konversi_age = str_replace('mon','bulan',$konversi_age);
				$konversi_age = str_replace('year','tahun',$konversi_age);
				$konversi_age = str_replace('day','hari',$konversi_age);

				$data = array(
					'pid'           => $rs->fields['pid'],
					'norm'          => $this->get_medical_record_id($rs->fields['pid']),
					'name'          => $rs->fields['name_real'],
					'religion'      => $rs->fields['religion'],
					'phone'         => $rs->fields['mobile_nr'],
					'email'         => $rs->fields['email'],
					'nat_id'        => $rs->fields['no_ktp'],
					'birth_date'    => date('d-m-Y', strtotime($rs->fields['date_birth'])),
					'birth_place'   => $rs->fields['birth_place'],
					'age'           => $konversi_age,
					'sex'           => $rs->fields['sex'],
					'address'       => $rs->fields['addr_str1'],
					'message'		=> 'found'
				);
			}
		return $data;
	}

	function func_getContents()
	{
			if (!empty($this->_contents)) {
					return base64_decode($this->_contents);
			}
			return false;
	}

	function sub_verify_rm($base, $passing_return = NULL) {

		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'json');
		}

		$check_auth = $this->check_authorization($base, $return_type);
		if($check_auth == false) {	
			$norm           = str_replace('-', '', $this->get_var('no_rm'));
			$birth_date     = $this->get_var('birth_date');

			if(empty($birth_date) or empty($norm)) {
				die('empty parameter');
			}
			//$valid          = array('no_rm', 'birth_date');
			//$validate       = $this->validator($valid);

			//if($validate['status']  == false){
				//print_r($_GET);
					//die();
			//}

			$data = $this->func_verify_rm($base, $norm, $birth_date);
			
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

	function sub_get_soap($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'xml');
		}

		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {

			$norm           = str_replace('-', '', $this->get_var('no_rm'));
			$birth_date     = $this->get_var('birth_date');
			$checkrm = $this->func_verify_rm($base, $norm, $birth_date);
			if($checkrm['message'] == 'not found') {
				die('MR Not Valid');
			}

			$sqltipe = "SELECT 
					a.odid as id, to_char(a.diag_date, 'DD Mon YYYY') as tgl
					,'Rawat Jalan' as tipe
				FROM ops_diagnosa a
					JOIN regpatient b ON a.regpid = b.regpid AND b.is_inpatient IS NOT TRUE
				WHERE b.pid = $norm
				UNION ALL
				SELECT a.kdid as id, to_char(a.tgl_kunjungan, 'DD Mon YYYY') as tgl
					,'Rawat Inap' as tipe
				FROM kunjungan_dokter a
				JOIN regpatient b ON a.regpid = b.regpid AND b.is_inpatient IS TRUE
				WHERE b.pid = $norm AND a.diagnosa <> 'Entry to system for billing concern'";

			$sqltipe = $base->dbquery($sqltipe);
			while (!$sqltipe->EOF) {
				if ( $sqltipe->fields['tipe'] == 'Rawat Jalan' ) {
					$id = $sqltipe->fields['id'];

					$q = "SELECT get_name(doctor_id) as doc_name, to_char(diag_date, 'DD Month YYYY HH24:MI') as tgl_diag, 
						subjective, objective, assesment, planning
								FROM ops_diagnosa
								WHERE odid = $id";
					$r = $base->dbQuery($q);

					$data = array();

					if ( count($this->func_getContents($r->fields['subjective'], '[CCHPI]', '[/CCHPI]')) == 0 ) {
						$data['subjective'] = $r->fields['subjective'];
						$data['objective']  = $r->fields['objective'];
						$data['assesment']  = $r->fields['assesment'];
						$data['planning']   = $r->fields['planning'];
					} else {
						$sub = $obj = $ass = $pla = array();

						### PARSING SUBJECTIVE
						$cchpi  = $this->func_getContents($r->fields['subjective'],'[CCHPI]','[/CCHPI]');
						$pmh    = $this->func_getContents($r->fields['subjective'],'[PMH]','[/PMH]');
						$psh    = $this->func_getContents($r->fields['subjective'],'[PSH]','[/PSH]');
						$alergi = $this->func_getContents($r->fields['subjective'],'[ALERGI]','[/ALERGI]');

						$sub['CC HPI']                = trim($cchpi[0]);
						$sub['Past Medical History']  = trim($pmh[0]);
						$sub['Past Surgical History'] = trim($psh[0]);
						$sub['Allergies']             = trim($alergi[0]);

						### PARSING OBJECTIVE
						$vital  = $this->func_getContents($r->fields['objective'],'[VITAL]','[/VITAL]');
						$pexam  = $this->func_getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]');
						$sexam  = $this->func_getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]');
						$obser  = $this->func_getContents($r->fields['objective'],'[OBSER]','[/OBSER]');

						$obj['Vitals']                = trim($vital[0]);
						$obj['Physical Examination']  = trim($pexam[0]);
						$obj['Systemic Examination']  = trim($sexam[0]);
						$obj['Observation']           = trim($obser[0]);

						### PARSING ASSESMENT
						$diagnosis  = $this->func_getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
						$problem    = $this->func_getContents($r->fields['assesment'],'[PROBLEM]','[/PROBLEM]');
						$pnote      = $this->func_getContents($r->fields['assesment'],'[PNOTE]','[/PNOTE]');
						$exist  = false;

						$ass['Diagnosis']     = trim($diagnosis[0]);
						$ass['Problem']       = trim($problem[0]);
						$ass['Progress Note'] = trim($pnote[0]);

						### PARSING PLANNING
						$order    = $this->func_getContents($r->fields['planning'],'[ORDER]','[/ORDER]');
						$advice   = $this->func_getContents($r->fields['planning'],'[ADVICE]','[/ADVICE]');
						$prescrip = $this->func_getContents($r->fields['planning'],'[PRESCRIP]','[/PRESCRIP]');
						$exist  = false;

						$pla['Order']         = trim($order[0]);
						$pla['Advice']        = trim($advice[0]);
						$pla['Prescription']  = trim($prescrip[0]);

						$data['subjective'] = $sub;
						$data['objective']  = $obj;
						$data['assesment']  = $ass;
						$data['planning']   = $pla;
					}

					//die(json_encode(array('success'=>true, 'data'=>$data, 'doc_name'=>$r->fields['doc_name'], 'tgl_diag'=>$r->fields['tgl_diag'])));
					$outdata[] = array(
						'data'			=> $data, 
						'doc_name'	=> $r->fields['doc_name'], 
						'tgl_diag'	=> $r->fields['tgl_diag']
					);
				} else {
					$q = "SELECT diagnosa, get_name(pid) as doc_name, to_char(tgl_kunjungan, 'DD Month YYYY HH24:MI') as tgl_diag
								FROM kunjungan_dokter
								WHERE kdid = $id";
					$r = $base->dbGetOne($q);
					$outdata[] = array(
						'data'			=> $r, 
						'doc_name'	=> $r->fields['doc_name'], 
						'tgl_diag'	=> $r->fields['tgl_diag']
					);
					//die(json_encode(array('success'=>true, 'data'=>$r, 'doc_name'=>$r->fields['doc_name'], 'tgl_diag'=>$r->fields['tgl_diag'])));
				}
			}
			if($return_type == 'xml') {
				header('Content-Type: text/xml');
				$data = $this->set_data_xml_array($outdata);
			} else {
				header('Content-Type: application/json');
				$data = json_encode($outdata);
			}
			
		}
	}
	

	function sub_get_pasien_transaction($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'xml');
		}

		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {		
			$no_rm = $this->get_var('no_rm');
			$no_rm = $this->unconvert_no_rm($no_rm);

			$sql_person = "SELECT
			a.no_reg as kunjungan_id, a.reg_date as tgl_masuk, a.discharge_date as tgl_pulang,a.pid as no_rm,b.name_real as nama,(CASE WHEN b.sex  = 'f' THEN 'P' ELSE 'L' END) as gender,
			b.birth_place as tmp_lahir,b.date_birth as tgl_lahir,b.addr_str1 as almt_jalan,b.kelurahan as almt_kel,b.kecamatan as almt_kec,b.kabupaten as almt_kota,
			b.addr_province as almt_prop,b.nat_id_nr as nik,b.mobile_nr as telf,b.religion as agama,b.status as status_nikah,
			(CASE WHEN b.kd_kerjaan IS NULL THEN '' ELSE (SELECT pekerjaan FROM pekerjaan WHERE id_job = b.kd_kerjaan::integer) END) as pekerjaan,b.email as email,
			(SELECT name_real FROM person WHERE pid = a.doctor_id) as dpjp,(CASE WHEN a.ifirm_id IS NULL THEN 'TUNAI' WHEN a.ifirm_id = 8037 THEN 'BPJS' ELSE 'ASURANSI' END) as cara_bayar,
			(CASE WHEN a.current_dept_nr = 5 THEN 1 WHEN a.current_dept_nr = 18 THEN 3 ELSE 2 END) as jns_pelayanan_id,
			(CASE WHEN a.current_dept_nr = 5 THEN 'Rawat Inap' WHEN a.current_dept_nr = 18 THEN 'Gawat Darurat' ELSE 'Rawat Jalan' END) as jns_pelayanan,
			(CASE WHEN a.current_dept_nr = 5 THEN '0' WHEN a.current_dept_nr = 18 THEN '0'  ELSE a.current_dept_nr END) as poli_id,
			(SELECT name_short FROM department WHERE did = a.current_dept_nr) as nama_poli,
			a.reg_date as tgl_awal,a.discharge_date as tgl_akhir,a.is_discharged,a.regpid
			FROM regpatient a , person b
			WHERE a.pid = b.pid AND b.pid = '".$no_rm."'
			ORDER BY a.reg_date";
			$rs_person = $base->dbQuery($sql_person);

			$param_parent_person = array();
			$object = new stdClass();
			$indexxx = '0';
			while (!$rs_person->EOF){
					$param7 = array();
					$param7['kunjungan_id'] = $rs_person->fields['kunjungan_id'];
					$param7['tgl_masuk'] = date('d-m-Y',strtotime($rs_person->fields['tgl_masuk'] ));
					$param7['tgl_pulang'] = date('d-m-Y',strtotime($rs_person->fields['tgl_pulang'] ));
					$param7['no_rm'] = $rs_person->fields['no_rm'];
					$param7['nama'] = $rs_person->fields['nama'];
					$param7['gender'] = $rs_person->fields['gender'];
					$param7['tmp_lahir'] = $rs_person->fields['tmp_lahir'];
					$param7['tgl_lahir'] = date('d-m-Y',strtotime($rs_person->fields['tgl_lahir'] ));
					$param7['almt_jalan'] = $rs_person->fields['almt_jalan'];
					$param7['almt_kel'] = $rs_person->fields['almt_kel'];
					$param7['almt_kec'] = $rs_person->fields['almt_kec'];
					$param7['almt_kota'] = $rs_person->fields['almt_kota'];
					$param7['almt_prop'] = $rs_person->fields['almt_prop'];
					$param7['nik'] = $rs_person->fields['nik'];
					$param7['telf'] = $rs_person->fields['telf'];
					$param7['agama'] = $rs_person->fields['agama'];
					$param7['status_nikah'] = $rs_person->fields['status_nikah'];
					$param7['pekerjaan'] = $rs_person->fields['pekerjaan'];
					$param7['email'] = $rs_person->fields['email'];
					$param7['keluhan_utama'] = '';
					$param7['dpjp'] = $rs_person->fields['dpjp'];
					$param7['cara_bayar'] = $rs_person->fields['cara_bayar'];
					$param7['status_kunjungan'] = $rs_person->fields['is_discharged']=='t'?'1':'0';
					

					//MULAI PELAYANAN

						$sql_pelayanan = "SELECT
										(CASE WHEN a.current_dept_nr = 5 THEN 1 WHEN a.current_dept_nr = 18 THEN 3 ELSE 2 END) as jns_pelayanan_id,
										(CASE WHEN a.current_dept_nr = 5 THEN 'Rawat Inap' WHEN a.current_dept_nr = 18 THEN 'Gawat Darurat' ELSE 'Rawat Jalan' END) as jns_pelayanan,
										(CASE WHEN a.current_dept_nr = 5 THEN '0' WHEN a.current_dept_nr = 18 THEN '0'  ELSE a.current_dept_nr END) as poli_id,
										(SELECT name_short FROM department WHERE did = a.current_dept_nr) as nama_poli,
										a.reg_date as tgl_awal,a.discharge_date as tgl_akhir
										FROM regpatient a , person b
										WHERE a.pid = b.pid AND a.regpid = '".$rs_person->fields['regpid']."'";
						$rs_pelayanan = $base->dbQuery($sql_pelayanan);
						
						$param_parent_pel = array();
						$object = new stdClass();
						$indexx = '0';
						while (!$rs_pelayanan->EOF){
							$param2 = array();
							$param2['jns_pelayanan_id'] = $rs_pelayanan->fields['jns_pelayanan_id'];
							$param2['jns_pelayanan'] = $rs_pelayanan->fields['jns_pelayanan'];
							$param2['poli_id'] = $rs_pelayanan->fields['poli_id'];
							$param2['nama_poli'] = $rs_pelayanan->fields['nama_poli'];
							$param2['tgl_awal'] = $rs_pelayanan->fields['tgl_awal'];
							$param2['tgl_akhir'] = $rs_pelayanan->fields['tgl_akhir'];
							$indexx++;
							array_push($param_parent_pel, $param2);
							$rs_pelayanan->moveNext();
						}
						$param7['pelayanan'] = $param_parent_pel;

					//END PELAYANAN

					// MULAI DIAGNOSA

						$icd = $base->dbQuery("SELECT icdid, (CASE WHEN is_utama is true THEN 'P' ELSE 'S' END) as tipe FROM patient_icd WHERE regpid = ".$rs_person->fields['regpid']);
						$param_parent_diag = array();
						$object = new stdClass();
						$index3 = '0';
						while (!$icd->EOF){
							$param_3 = array();
							$param_3['icd10_id'] = $icd->fields['icdid'];
							$param_3['icd10_nama'] = $base->dbGetone("SELECT nama FROM icd10 WHERE icdid = ".$icd->fields['icdid']);;
							$param_3['tipe'] = $icd->fields['tipe'];
							$index3++;
							array_push($param_parent_diag, $param_3);
							$icd->moveNext();
						}
						$param7['diagnosa'] = $param_parent_diag;

					// AKHIR DIAGNOSA

					// MULAI DETAIL BILLING

						$bill = $base->dbQuery("SELECT a.bpid , a.total_amount , a.is_closed
												FROM bill_patient a
												WHERE a.regpid = ".$rs_person->fields['regpid']);
						$param_parent_bill = array();
						$object = new stdClass();
						$index5 = '0';
						while (!$bill->EOF) {
							$param_bill = array();
							$param_bill['billing_id'] = $bill->fields['bpid'];
							$param_bill['bill_total'] = $bill->fields['total_amount'];

							$det_bill = "SELECT
										(SELECT hdrname FROM bill_patient_header WHERE bphid = a.bphid) as header_tarif,
										a.bprid as tarif_id,
										a.description as tarif_nama,
										a.amount as tarif,
										a.numcount as qty,
										a.potongan,
										0 as tarif_satuan,
										null as keterangan,
										(CASE WHEN a.is_billed is TRUE THEN 1 ELSE 0 END) as bill_status
									  FROM bill_patient_row a
									  WHERE bpid = ".$bill->fields['bpid']."
									  GROUP BY a.bphid,a.bprid,a.description,a.amount,a.numcount,a.potongan";
							$res_det = $base->dbQuery($det_bill);
							$param_parent = array();
							$object = new stdClass();
							$index2 = '0';
							while (!$res_det->EOF){
								$param = array();
								$param['header_tarif'] = $res_det->fields['header_tarif'];	
								$param['tarif_id'] = $res_det->fields['tarif_id'];	
								$param['tarif_nama'] = $res_det->fields['tarif_nama'];	
								$param['tarif'] = $res_det->fields['tarif'];	
								$param['qty'] = $res_det->fields['qty'];	
								$param['potongan'] = $res_det->fields['potongan'];	
								$param['tarif_satuan'] = $res_det->fields['tarif_satuan'];	
								$param['keterangan'] = $res_det->fields['keterangan'];	
								$param['bill_status'] = $res_det->fields['bill_status'];	
								$index2++;
								array_push($param_parent, $param);
								$res_det->moveNext();
							}
							$param_bill['detail_tarif'] = $param_parent;

							$index5++;
							array_push($param_parent_bill, $param_bill);
							$bill->moveNext();
						}
						$param7['kwitansi'] = $param_bill;

						// END DETAIL BILING

					$indexxx++;
					array_push($param_parent_person, $param7);
					$rs_person->moveNext();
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
	 * api get detail pasien by no rm
	 * 
	 * @param object $base object tera template
	 * @param string $no_rm no rekam medis pasien
	 * @param string $return_type tipe pengembalian yang diminta oleh frontend
	 * @param string $passing_return tipe pengembalian untuk kebutuhan fungsi confirm_reservation
	 * @return JSON|XML 
	 */
	function sub_get_history_patient($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'xml');
		}

		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {		
			$no_rm = $this->get_var('no_rm');
			$no_rm = $this->unconvert_no_rm($no_rm);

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
							ORDER BY r.regpid DESC";
			$rs_history = $base->dbQuery($sql_history);

			$param = array('regpid', 'no_reg', 'no_rm', 'tgl_keluar', 'tgl_registrasi', 'status_keluar', 'surat_rujukan', 'dept', 'doctor', 'create_user', 'diag_awal', 'nm_pasien', 'asuransi');

			if($return_type == 'xml') {
				$data = $this->set_data_xml($rs_history, $param);
			} else {
				if($passing_return != '') {
					$data = $this->set_data_json($rs_history, $param, $passing_return);
				} else {
					$data = $this->set_data_json($rs_history, $param);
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
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'xml');
		}
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {
			$no_rm = $this->get_var('no_rm');
			$no_rm = $this->unconvert_no_rm($no_rm);

			$sql_bayar = "SELECT
							a.bphid as header_tarif,
							a.bprid as tarif_id,
							a.description as tarif_nama,
							a.amount as tarif,
							a.numcount as qty,
							a.potongan,
							0 as tarif_satuan,
							null as keterangan,
							(CASE WHEN a.is_billed is TRUE THEN 1 ELSE 0 END) as bill_status
						  FROM bill_patient_row a
						  WHERE bpid = ".$no_rm."
						  GROUP BY a.bphid,a.bprid,a.description,a.amount,a.numcount,a.potongan";
			$rs_bayar = $base->dbQuery($sql_bayar);

			// $sql_bayar = "SELECT b.ins_pay_type, b.is_inpatient, a.is_billed, b.regpid, c.is_closed AS pay, b.ifirm_id, b.is_confirm_akunting
			// 					FROM bill_patient_row a
			// 					INNER JOIN regpatient b ON a.regpid = b.regpid
			// 					LEFT JOIN bill_patient c ON a.bpid = c.bpid
			// 				WHERE pid = {$no_rm} 
			// 				AND pid <> 1
			// 				AND a.is_billed IS TRUE 
			// 				AND c.is_closed IS FALSE
			// 				AND DATE(b.reg_date) < DATE(NOW()) 
			// 				AND a.is_paket = 'f'
			// 				GROUP BY b.ins_pay_type, b.is_inpatient, a.is_billed, b.regpid, c.is_closed, b.ifirm_id";

			$param = array('header_tarif','tarif_id','tarif_nama','tarif','qty','potongan','tarif_satuan','keterangan','bill_status');


			if($return_type == 'xml') {
				$data = $this->set_data_xml($rs_bayar, $param);
			} else {
				if($passing_return != '') {
					$data = $this->set_data_json($rs_bayar, $param, $passing_return);
				} else {
					$data = $this->set_data_json($rs_bayar, $param);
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
	 * api get debitur detail
	 * 
	 * @param object $base object tera template
	 * @param integer $debitur_id debitur id (optional atau dapat dikosongkan)
	 * @param string $passing_return tipe pengembalian untuk kebutuhan fungsi get asuransi
	 * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @return JSON|XML
	 */
	function sub_get_payment_provider($base, $passing_return = NULL) {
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
						$sql_debitur = "SELECT ifirm_id as provider_id , ifirm_name as provider_name FROM insurance_firm WHERE ftid = 7 ORDER BY ifirm_id ASC";
                        $rs_debitur = $base->dbQuery($sql_debitur);

                        $param = array('provider_id', 'provider_name');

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

			$debitur = $this->sub_get_payment_provider ( $base, 'json' );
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
	function sub_get_asuransi($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'xml');
		}
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {
			$asuransi_id = $this->get_var('asuransi_id');
			$gperid = $this->get_var('gperid');
			
			$addSql = "";
			if($gperid != '') {
				$addSql .= "WHERE gperid = {$gperid}";
			} else {
				$addSql .= "WHERE gperid IS NULL";
			}
			if($asuransi_id) {
				$addSql .= " AND ifirm_id = {$asuransi_id}";
			}

			$sql_asuransi = "SELECT ifirm_id, ifirm_name, gperid FROM insurance_firm {$addSql} ORDER BY ifirm_id ASC";
			$rs_asuransi = $base->dbQuery($sql_asuransi);

			$param = array('ifirm_id', 'ifirm_name', 'gperid');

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
	function sub_get_asuransi_lain($base) {
		$return_type = $this->get_var('return_type', 'xml');
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {
			$asuransi_id = $this->get_var('asuransi_id');
			
			$addSql = "";
			if($asuransi_id) {
				$addSql .= "AND ifirm_id = {$asuransi_id}";
			}

			$sql_asuransi_lain = "SELECT ifirm_id, ifirm_name FROM insurance_firm WHERE gperid > 0 {$addSql} ORDER BY ifirm_id ASC";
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
		// $base->db->debug=true;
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

			if ($hari == 'SENIN') {
			     $weekday = '1';
			}elseif ($hari == 'SELASA') {
			     $weekday = '2';
			}elseif ($hari == 'RABU') {
			     $weekday = '3';
			}elseif ($hari == 'KAMIS') {
			     $weekday = '4';
			}elseif ($hari == 'JUMAT') {
			     $weekday = '5';
			}elseif ($hari == 'SABTU') {
			     $weekday = '6';
			}elseif ($hari == 'MINGGU'){
			     $weekday = '0';
			}else{
			     $weekday = '99';
			}


			$tstamp = time();

			$d = date('d',$tstamp);
			$m = date('m',$tstamp);
			$y = date('Y',$tstamp);

			$tstamp2 = mktime(date('G'),0,0,$m,$d,$y);
			$dates = getdate($tstamp2);
			$numday = $dates['wday'];

			if($dsid != "") {
				$w_dsid = " AND a.dsid='".$dsid."'";
			}

			if($kode_dokter != "") {
				// $w_kode_dr = " AND a.pid='".$kode_dokter."'";
				$w_kode_dr = " AND (UPPER(nama_dokter) LIKE '%".$kode_dokter."%')";
			}

			if($kode_klinik != "") {
				// $w_kode_kl = " AND a.did='".$kode_klinik."'";
				$w_kode_kl = " AND (UPPER(nama_klinik) LIKE '%".$kode_klinik."%')";
			}

			if($hari != "") {
				$w_hari = " AND hari = '".$hari."'";
				$w_wday = " and d.weekday= ".$weekday;
			}


			$sql_schedule_doctor_oldxx = "SELECT xx.kode_klinik,replace(xx.nama_klinik,'&','DAN') as nama_klinik,xx.kode_dokter,UPPER(xx.nama_dokter) as nama_dokter,xx.hari,xx.weekday,				
									(CASE WHEN string_agg(xx.jam_praktek_eksekutif, '') = '' THEN NULL ELSE string_agg(xx.jam_praktek_eksekutif, ', ' ORDER BY xx.jam_praktek_eksekutif ASC) END) as jam_praktek_eksekutif,
                                    (CASE WHEN string_agg(xx.jam_praktek_reguler, '') = '' THEN NULL ELSE string_agg(xx.jam_praktek_reguler, ', ' ORDER BY xx.jam_praktek_reguler) END) as jam_praktek_reguler,
                                    xx.aktif
                                    FROM
                                    (
                                            SELECT a.did as kode_klinik,LTRIM(UPPER(b.name_short),'NS - ') as nama_klinik,a.pid as kode_dokter,c.name_real as nama_dokter,a.weekday,
                                            (CASE WHEN a.weekday = 1 THEN 'SENIN' WHEN a.weekday = 2 THEN 'SELASA' WHEN a.weekday = 3 THEN 'RABU'
                                            WHEN a.weekday = 4 THEN 'KAMIS' WHEN a.weekday = 5 THEN 'JUMAT' WHEN a.weekday = 6 THEN 'SABTU' ELSE 'MINGGU' END) as hari,
                                        (CASE WHEN b.type_dept = 1 THEN (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) ELSE '' END) as jam_praktek_eksekutif,
                                            (CASE WHEN b.type_dept IS NULL THEN (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) WHEN b.type_dept =3 THEN (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) WHEN b.type_dept = 2 THEN (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) WHEN b.type_dept =4 THEN (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) WHEN b.type_dept =5 THEN (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) ELSE '' END) as jam_praktek_reguler,
                                            (CASE WHEN a.is_tutup is TRUE THEN 0 ELSE 1 END) as aktif
										FROM doctor_schedule a
										INNER JOIN department b ON b.did = a.did
										INNER JOIN person c ON c.pid = a.pid
										INNER JOIN emp e ON e.pid=c.pid
										WHERE e.is_discharged='f' 
										{$w_dsid}
										AND b.did NOT IN (384,43,374,323,376,377,378,375)
										AND a.pid NOT IN (SELECT du.pid FROM doctor_unschedule du WHERE du.pid=a.pid 
										AND date(du.akhir) = date(now()) AND du.did = a.did)
										AND a.start_hour IS NOT NULL OR a.end_hour IS NOT NULL
										ORDER BY a.start_hour,a.weekday,a.did,a.pid
									)xx
									WHERE xx.kode_klinik NOT IN (384,43,374,323,376,377,378,375) AND xx.aktif = 1 {$w_kode_dr}{$w_kode_kl}{$w_hari}
									GROUP BY xx.kode_klinik,xx.nama_klinik,xx.kode_dokter,xx.nama_dokter,xx.hari,xx.aktif,xx.weekday
									ORDER BY xx.weekday,xx.nama_klinik,xx.nama_dokter";

			$sql_schedule_doctor = "SELECT  replace(xx.nama_klinik,'&','DAN') as nama_klinik,
                            xx.kode_dokter,UPPER(xx.nama_dokter) as nama_dokter,
                            xx.hari,
                            xx.weekday,
                            (CASE WHEN string_agg(xx.jam_praktek_eksekutif, '') = '' THEN NULL ELSE string_agg(xx.jam_praktek_eksekutif, ', ' ORDER BY xx.jam_praktek_eksekutif ASC) END) as jam_praktek_eksekutif,
                            (CASE WHEN string_agg(xx.jam_praktek_reguler, '') = '' THEN NULL ELSE string_agg(xx.jam_praktek_reguler, ', ' ORDER BY xx.jam_praktek_reguler) END) as jam_praktek_reguler,
                            xx.aktif
                    FROM
                    (
                            SELECT  LTRIM(UPPER(b.name_short),'NS - ') as nama_klinik,
                                    a.pid as kode_dokter,c.name_real as nama_dokter,a.weekday,
                                    (CASE WHEN a.weekday = 1 THEN 'SENIN' WHEN a.weekday = 2 THEN 'SELASA' WHEN a.weekday = 3 THEN 'RABU' WHEN a.weekday = 4 THEN 'KAMIS' WHEN a.weekday = 5 THEN 'JUMAT' WHEN a.weekday = 6 THEN 'SABTU' ELSE 'MINGGU' END) as hari,
                                    (CASE WHEN b.type_dept = 1 THEN (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) ELSE '' END) as jam_praktek_eksekutif,
                                    (CASE WHEN b.type_dept IS NULL THEN (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) WHEN b.type_dept =3 THEN (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) WHEN b.type_dept = 2 THEN (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) WHEN b.type_dept =4 THEN (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) WHEN b.type_dept =5 THEN (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) ELSE '' END) as jam_praktek_reguler,
                                    (CASE WHEN (select d.pid from doctor_schedule d where d.pid=a.pid {$w_wday}  group by d.pid) is null THEN 0 ELSE 1 END) as aktif
                            FROM doctor_schedule a
                            INNER JOIN department b ON b.did = a.did AND a.did NOT IN (384,43,374,323,376,377,378,375,251,23,389)
                            INNER JOIN person c ON c.pid = a.pid
                            INNER JOIN emp e ON e.pid=c.pid
                            WHERE e.is_discharged='f' AND a.is_tutup is FALSE
                                {$w_dsid}   
                  --              AND a.did NOT IN (384,43,374,323,376,377,378,375,251)
                                AND a.pid NOT IN (SELECT du.pid FROM doctor_unschedule du WHERE du.pid=a.pid
                                AND date(du.akhir) = date(now()) AND du.did = a.did)
                                AND a.start_hour IS NOT NULL OR a.end_hour IS NOT NULL
                                ORDER BY a.start_hour,a.weekday,a.did,a.pid
                    )xx
                    WHERE xx.aktif = 1 AND xx.jam_praktek_reguler <> '00:00 s.d 00:00' AND xx.jam_praktek_eksekutif <> '00:00 s.d 00:00'  {$w_kode_dr}{$w_kode_kl}{$w_hari}
                    GROUP BY xx.nama_klinik,xx.kode_dokter,xx.nama_dokter,xx.hari,xx.aktif,xx.weekday
                    ORDER BY xx.weekday,xx.nama_klinik,xx.nama_dokter";
			$rs_schedule_doctor = $base->dbQuery($sql_schedule_doctor);
			

			// $param = array('kode_klinik','nama_klinik','kode_dokter','nama_dokter','hari','jam_praktek_eksekutif','jam_praktek_reguler','aktif');

			$param_schedule = array();
			$object = new stdClass();
			$indexxx = '0';
			while (!$rs_schedule_doctor->EOF){
					$param7 = array();
					$param7['kode_klinik'] = $rs_schedule_doctor->fields['kode_klinik'];
					$param7['nama_klinik'] = $rs_schedule_doctor->fields['nama_klinik'];
					$param7['kode_dokter'] = $rs_schedule_doctor->fields['kode_dokter'];
					$param7['nama_dokter'] = $rs_schedule_doctor->fields['nama_dokter'];
					$param7['hari'] = $rs_schedule_doctor->fields['hari'];
					$param7['jam_praktek_eksekutif'] = $rs_schedule_doctor->fields['jam_praktek_eksekutif'];
					$param7['jam_praktek_reguler'] = $rs_schedule_doctor->fields['jam_praktek_reguler'];
					$param7['aktif'] = $rs_schedule_doctor->fields['aktif'];

					$indexxx++;
					array_push($param_schedule, $param7);
					$rs_schedule_doctor->moveNext();
				}
			$data['jadwal'] = $param_schedule;

			if($return_type == 'xml') {
				header('Content-Type: text/xml');
				$data = $this->set_data_xml_array($data);
			} else {
				header('Content-Type: application/json');
				$data = json_encode($data);
			}

			// if($return_type == 'xml') {
			// 	$data = $this->set_data_xml($rs_schedule_doctor, $param);
			// } else {
			// 	$data = $this->set_data_json($rs_schedule_doctor, $param, 'jadwal');
			// }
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
					'sisa_slot'	=> $sisa,
					'slot_terpakai'	=> $terdaftar,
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
			
			$patient = $this->sub_get_pasien_transaction ( $base, 'json' );
			$patient = json_decode($patient, true);
			$data_patient = $patient['data'];

			$debitur = $this->sub_get_payment_provider ( $base, 'json' );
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
			
			$patient = $this->sub_get_pasien_transaction ( $base, 'json' );
			$patient = json_decode($patient, true);
			$data_patient = $patient['data'];

			$debitur = $this->sub_get_payment_provider ( $base, 'json' );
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
					$urutan 	+= 1;
				} else {
					$urutan 	= 1;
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
					// 	$ifirm_id = $ifirm_id;
					// 	$fgid = 5;
					// } else {
					// 	$ifirm_id = 'NULL';
					// 	$fgid = NULL;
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
	 * function untuk get data negara
	 * 
	 * @param object $base tera template
	 * @param string $country_id negara id (opsional)
	 * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
	 * @param string $return_type tipe pengembalian yang diminta
	 * @return JSON|XML
	 */
	function sub_get_country($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'xml');
		}

		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {		
			$country_id = $this->get_var('country_id');

			$w_country = '';
			if($country_id != '') {
				$w_country = "WHERE countryid={$country_id}";
			}

			$sql_country = "SELECT countryid, trim(both ' ' from country_name) AS country_name FROM country {$w_country} ORDER BY country_name ASC";
			$rs_country = $base->dbQuery($sql_country);

			$param = array('countryid', 'country_name');

			if($return_type == 'xml') {
				$data = $this->set_data_xml($rs_country, $param);
			} else {
				if($passing_return != '') {
					$data = $this->set_data_json($rs_country, $param, $passing_return);
				} else {
					$data = $this->set_data_json($rs_country, $param);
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
	 * function untuk get data perusahaan
	 * 
	 * @param object $base tera template
	 * @param string $suku_bangsa_id order bank darah id (opsional)
	 * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
	 * @param string $return_type tipe pengembalian yang diminta
	 * @return JSON|XML
	 */
	function sub_get_perusahaan($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'json');
		}

		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {		
			$id = $this->get_var('id');

			$w_id = '';
			if($id != '') {
				$w_id = "AND ifirm_id={$id}";
			}

				$sql = "SELECT ifirm_id as id , ifirm_name as nama_perusahaan FROM insurance_firm WHERE is_del is FALSE".$w_id." ORDER BY ifirm_name";
				$rs = $base->dbQuery($sql);

				$param = array('id','nama_perusahaan');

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
	 * function untuk get data order bank darah
	 * 
	 * @param object $base tera template
	 * @param string $suku_bangsa_id order bank darah id (opsional)
	 * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
	 * @param string $return_type tipe pengembalian yang diminta
	 * @return JSON|XML
	 */
	function sub_get_order_blood_bank_rj($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'json');
		}

		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {		
			$order_id = $this->get_var('order_id');

			$w_id_order = '';
			if($order_id != '') {
				$w_id_order = "WHERE bblpid={$order_id}";
			}

			$sql = "SELECT a.bblpid as no_order,
									   a.pid as no_rm,
									   date(b.reg_date) as tgl_masuk,
									   b.no_reg as no_pendaftaran,
									   0  as kode_klinik,
									   c.name_short as nama_klinik,
									   0 as kode_dokter,
									   e.name_real as nama_dokter,
									   0 as kode_kontraktor,
									   (CASE WHEN b.ifirm_id = '0' THEN 'Umum' ELSE f.ifirm_name END) as nama_kontraktor,
									   g.name_real as nama_pasien,
									   g.addr_str1 as alamat_pasien,
									   date(g.date_birth) as tgl_lahir_pasien,
									   (CASE WHEN g.sex = 'f' THEN 'P' ELSE 'L' END) as jk_pasien,
									   (SELECT xx.kode FROM icd10 xx,patient_icd yy WHERE xx.icdid = yy.icdid AND yy.regpid = a.regpid) as icd10
								FROM bloodbank_list_patient a
								LEFT JOIN regpatient b ON a.regpid = b.regpid
								LEFT JOIN department c ON b.current_dept_nr = c.did
								LEFT JOIN hotel_bed d ON b.current_bed_nr = d.hbid
								LEFT JOIN person e ON e.pid = b.doctor_id
								LEFT JOIN insurance_firm f ON f.ifirm_id = b.ifirm_id
								LEFT JOIN person g ON g.pid = a.pid
								$w_id_order";
			$rs = $base->dbQuery($sql);

			$param = array('no_order','no_rm','tgl_masuk','no_pendaftaran','kode_klinik','nama_klinik','kode_dokter','nama_dokter','kode_kontraktor','nama_kontraktor','nama_pasien','alamat_pasien','tgl_lahir_pasien','jk_pasien','icd10');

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
	 * function untuk get data dokter
	 * 
	 * @param object $base tera template
	 * @param string $suku_bangsa_id order bank darah id (opsional)
	 * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
	 * @param string $return_type tipe pengembalian yang diminta
	 * @return JSON|XML
	 */
	function sub_get_list_doctor($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'json');
		}

		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {		
			$id = $this->get_var('id');

			$w_id_order = '';
			if($id != '') {
				$w_id = "AND pid={$id}";
			}


				$sql = "SELECT pid AS kode_dokter, name_real AS nama_dokter FROM person WHERE is_doctor is TRUE ".$w_id;
				$rs = $base->dbQuery($sql);

				$param = array('kode_dokter','nama_dokter');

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
	 * function untuk get data order bank darah
	 * 
	 * @param object $base tera template
	 * @param string $suku_bangsa_id order bank darah id (opsional)
	 * @param string $passing_return tipe pengembalian untuk kebutuhan internal fungsi api
	 * @param string $return_type tipe pengembalian yang diminta
	 * @return JSON|XML
	 */
	function sub_get_order_blood_bank($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'json');
		}

		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {		
			$order_id = $this->get_var('order_id');

			$w_id_order = '';
			if($order_id != '') {
				$w_id_order = "WHERE bblpid={$order_id}";
			}

			$regpid = $base->dbGetone("SELECT regpid FROM bloodbank_list_patient WHERE bblpid = ".$order_id);
			$inp = $base->dbGetone("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);

			if ($inp == 't') {
				$sql = "SELECT a.bblpid as no_order,
									   a.keterangan as keterangan,
									   a.pid as no_rm,
									   date(b.reg_date) as tgl_masuk,
									   b.no_reg as no_pendaftaran,
									   c.dept_code2 as kode_unit_rawat,
									   c.name_short as nama_unit_rawat,
									   zz.kode_ruang as kode_ruang_rawat,
									   zz.room_prefix as nama_ruang_rawat,
									   d.bed_prefix as no_kamar,
									   e.kode_dokter as kode_dokter,
									   e.name_real as nama_dokter,
									   f.kode_penjamin as kode_kontraktor,
									   (CASE WHEN b.ifirm_id = '0' THEN 'Umum' ELSE f.ifirm_name END) as nama_kontraktor,
									   g.name_real as nama_pasien,
									   g.addr_str1 as alamat_pasien,
									   date(g.date_birth) as tgl_lahir_pasien,
									   (CASE WHEN g.sex = 'f' THEN 'P' ELSE 'L' END) as jk_pasien,
									   h.kode_kelas as kode_kelas,
									   h.class_name as nama_kelas,
									   (SELECT xx.kode FROM icd10 xx,patient_icd yy WHERE xx.icdid = yy.icdid AND yy.regpid = a.regpid) as icd10
								FROM bloodbank_list_patient a
								LEFT JOIN regpatient b ON a.regpid = b.regpid
								LEFT JOIN department c ON b.current_dept_nr = c.did
								LEFT JOIN hotel_bed d ON b.current_bed_nr = d.hbid
								LEFT JOIN person e ON e.pid = b.doctor_id
								LEFT JOIN insurance_firm f ON f.ifirm_id = b.ifirm_id
								LEFT JOIN person g ON g.pid = a.pid
								LEFT JOIN hotel_room zz ON zz.hrid = d.hrid
								LEFT JOIN hotel_class h ON h.hcid = zz.hcid
								$w_id_order";
				$rs = $base->dbQuery($sql);

				$param = array('no_order','keterangan','no_rm','tgl_masuk','no_pendaftaran','kode_unit_rawat','nama_unit_rawat','kode_ruang_rawat','nama_ruang_rawat','no_kamar','kode_dokter','nama_dokter','kode_kontraktor','nama_kontraktor','nama_pasien','alamat_pasien','tgl_lahir_pasien','jk_pasien','kode_kelas','nama_kelas','icd10');

				if($return_type == 'xml') {
					$data = $this->set_data_xml($rs, $param);
				} else {
					if($passing_return != '') {
						$data = $this->set_data_json($rs, $param, $passing_return);
					} else {
						$data = $this->set_data_json($rs, $param);
					}
				}
			}else{
				$sql = "SELECT a.bblpid as no_order,
									   a.keterangan as keterangan,
									   a.pid as no_rm,
									   date(b.reg_date) as tgl_masuk,
									   b.no_reg as no_pendaftaran,
									   c.dept_code2  as kode_klinik,
									   c.name_short as nama_klinik,
									   e.kode_dokter as kode_dokter,
									   e.name_real as nama_dokter,
									   f.kode_penjamin as kode_kontraktor,
									   (CASE WHEN b.ifirm_id = '0' THEN 'Umum' ELSE f.ifirm_name END) as nama_kontraktor,
									   g.name_real as nama_pasien,
									   g.addr_str1 as alamat_pasien,
									   date(g.date_birth) as tgl_lahir_pasien,
									   (CASE WHEN g.sex = 'f' THEN 'P' ELSE 'L' END) as jk_pasien,
									   (SELECT xx.kode FROM icd10 xx,patient_icd yy WHERE xx.icdid = yy.icdid AND yy.regpid = a.regpid) as icd10
								FROM bloodbank_list_patient a
								LEFT JOIN regpatient b ON a.regpid = b.regpid
								LEFT JOIN department c ON b.current_dept_nr = c.did
								LEFT JOIN hotel_bed d ON b.current_bed_nr = d.hbid
								LEFT JOIN person e ON e.pid = b.doctor_id
								LEFT JOIN insurance_firm f ON f.ifirm_id = b.ifirm_id
								LEFT JOIN person g ON g.pid = a.pid
								$w_id_order";
				$rs = $base->dbQuery($sql);

				$param = array('no_order','keterangan','no_rm','tgl_masuk','no_pendaftaran','kode_klinik','nama_klinik','kode_dokter','nama_dokter','kode_kontraktor','nama_kontraktor','nama_pasien','alamat_pasien','tgl_lahir_pasien','jk_pasien','icd10');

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
			$tgl			= $this->get_var('tgl');
			$doctor_id 		= $this->get_var('doctor_id');
			$doctor_name 	= $this->get_var('doctor_name');
			if($this->get_var('jadwal_doctor_id') != '') {
				$dsid 			= $this->get_var('jadwal_doctor_id');
			} else {
				$dsid 			= $this->get_var('dsid');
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
			$data['peid']		  =$base->dbGetOne("SELECT NEXTVAL('perjanjian_peid_seq')");
			$data['pid']		  =$this->get_var('pid');

			$data_person = $base->dbQuery("SELECT name_real, addr_str1, workplace, office_ph_nr, birth_place, date_birth, mobile_nr, sex
											FROM person 
											WHERE pid = {$this->get_var('pid')}");
			$data_doctor = $base->dbQuery("SELECT did, pid
											FROM doctor_schedule 
											WHERE dsid = {$this->get_var('dsid')}");
			$data['nama']		  = $data_person->fields['name_real'];
			$data['alamat']		  = $data_person->fields['addr_str1'];
			$data['workplace']	  = $data_person->fields['workplace'];
			$data['telp_kantor']  = $data_person->fields['office_ph_nr'];
			$data['birth_place']  = $data_person->fields['birth_place'];
			$data['date_birth']   = $data_person->fields['date_birth'];
			$data['nama_kantor']  = $data_person->fields['workplace'];
			$data['did']		  = $data_doctor->fields['did'];
			$data['doctor_id']	  = $data_doctor->fields['pid'];
			$data['telp']		  = $data_person->fields['mobile_nr'];
			$data['create_id']	  = -541;
			$data['dsid']		  = $dsid;
			
			$data['sex']		  = $data_person->fields['sex'];
			$data['notes']		  = $notes;

			$data['tipe_janji']   = 0;

			$urutan = $base->dbGetOne("SELECT MAX(urutan) FROM perjanjian WHERE doctor_id = {$data_doctor->fields['pid']} AND dsid = {$dsid} AND DATE(tgl_janji) = '{$tgl}'") + 1;
			$data['urutan']       	= $data['no_urut'] = $urutan;
			$data['tgl_janji']		= $tgl;
				

			$sql = "SELECT * FROM perjanjian WHERE 1=2";
			$rs  = $base->dbquery($sql);
			$sqli = $base->db->getInsertSQL($rs,$data);
			$ok = $base->dbquery($sqli);
			
			if($base->db->debug) {
				$base->db->rollBackTrans();
				die('END OF DEBUGING');
			}	
			if($ok) {
				$base->db->commitTrans();
				$data = array(
					'response' => 'success',
					'message' => 'data berhasil disimpan',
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
	
	function sub_act_pendaftaran_v2($base) {
		// $base->db->debug = true;
		$return_type = $this->get_var('return_type', 'xml');
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {
			$no_rm = $this->get_var('no_rm');
			$dsid = $this->get_var('dsid');
			$debitur_id = $this->get_var('debitur_id');	
			$tgl = $this->get_var('tgl');
			$time = $this->get_var('time');

			$reg_date = $tgl." ".$time;
			
			$patient = $this->sub_get_pasien_transaction ( $base, 'json' );
			$patient = json_decode($patient, true);
			$data_patient = $patient['data'];

			$schedule_doctor = $this->sub_get_schedule_doctor_v2($base, 'json');
			$schedule_doctor = json_decode($schedule_doctor, true);
			$data_schedule_doctor = $schedule_doctor['data'];

			$departement = $base->dbGetone("SELECT name_short from department where did=".$data_schedule_doctor['did']."");

			$asuransi = $this->sub_get_asuransi_by_debitur ( $base, 'json' );
			$asuransi = json_decode($asuransi, true);
			$data_asuransi = $asuransi['data'];

			$debitur = $this->sub_get_payment_provider ( $base, 'json' );
			$debitur = json_decode($debitur, true);
			$data_debitur = $debitur['data'];

			$ifirm_id = ($data_asuransi['ifirm_id']) ? $data_asuransi['ifirm_id'] : NULL;
			$id_asuransi = ($data_asuransi['ifirm_id']) ? $data_asuransi['ifirm_id'] : 0;
			$id_debitur = $data_debitur['debid'];
			$fgid = ($data_asuransi['fgid']) ? $data_asuransi['fgid'] : 1;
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
					$urutan 	+= 1;
				} else {
					$urutan 	= 1;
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

					if($fgid != NULL) {
						$sql = "insert into regpatient(regpid,pid,current_dept_nr,doctor_id,reg_date,create_time,create_id,waktu_periksa,modify_id,modify_time,is_inpatient,is_icu,is_discharged,is_in_dept,dsid,ifirm_id,urutan,no_urut,status,is_perjanjian,id_debitur,id_asuransi,fgid,referrer_dr)values(".$newregpid.",".$data_patient['pid'].",".$data_schedule_doctor['did'].",".$data_schedule_doctor['pid'].",'$reg_date',now(),'".$user_create."','$reg_date',".$user_create.",now(),'f','f','f','f','".$dsid."',".$ifirm_id.",'".$urutan."','".$urutan."','".$urutan."','f','".$id_debitur."','".$id_asuransi."',".$fgid.",'Keinginan Sendiri')";
					} else {
						$sql = "insert into regpatient(regpid,pid,current_dept_nr,doctor_id,reg_date,create_time,create_id,waktu_periksa,modify_id,modify_time,is_inpatient,is_icu,is_discharged,is_in_dept,dsid,ifirm_id,urutan,no_urut,status,is_perjanjian,id_debitur,id_asuransi,referrer_dr)values(".$newregpid.",".$data_patient['pid'].",".$data_schedule_doctor['did'].",".$data_schedule_doctor['pid'].",'$reg_date',now(),'".$user_create."','$reg_date',".$user_create.",now(),'f','f','f','f','".$dsid."',".$ifirm_id.",'".$urutan."','".$urutan."','".$urutan."','f','".$id_debitur."','".$id_asuransi."','Keinginan Sendiri')"; 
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

	function sub_cancel_order_bloodbank($base){
		// $base->db->debug=true;
		$return_type = $this->get_var('return_type', 'json');
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {
			$json = file_get_contents('php://input');
			$data = json_decode($json,true);
			$request = $this->get_var('request');

			$no_order = $data['request']['no_order'];
			$kode_tarif = $data['request']['kode_tarif'];

			$bdid = $base->dbGetone("SELECT bdid FROM bank_darah_order_brid WHERE no_order = ".$no_order);

			$biaya = $base->dbGetOne("SELECT subtotal FROM bank_darah_order_brid_d WHERE bdid = ".$bdid." AND kode_tarif = ".$kode_tarif);

			$total = $base->dbGetone("SELECT total_biaya FROM bank_darah_order_brid WHERE bdid = ".$bdid);

			$update_harga = $base->dbQuery("UPDATE bank_darah_order_brid SET total_biaya = (".($total - $biaya).") WHERE bdid = ".$bdid);

			$ok = $base->dbQuery("DELETE FROM bank_darah_order_brid_d WHERE bdid = ".$bdid." AND kode_tarif = ".$kode_tarif);

			
			if($ok) {
				$data = array(
					'response' => '1',
					'message' => 'data berhasil dicancel'
				);
			}else{
				$data = array(
					'response' => '0',
					'message' => 'data gagal dicancel'
				);
			}
			
			if($return_type == 'json') {
				header('Content-Type: text/json');
				// $data = $this->set_data_xml_array($data);
				$data = json_encode($data);
			} else {
				header('Content-Type: application/json');
				$data = json_encode($data);
			}
		}

		die($data);	

	}

	function sub_insert_blood_bank_order($base) {
//		$base->db->debug=true;
		$return_type = $this->get_var('return_type', 'json');
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {
			$myid   = $this->S['userdata']->pid;
		/*	$no_order = $this->get_var('no_order');
			$no_lab = $this->get_var('no_lab');
			$tgl_periksa = $this->get_var('tgl_periksa');
			$no_rm = $this->get_var('no_rm');
			$nama_pasien = $this->get_var('nama_pasien');
			$tgl_lahir = $this->get_var('tgl_lahir');
			$detail = json_decode($this->get_var('detail'),true);
			$total_biaya = $this->get_var('total_biaya');
			$total_diskon = $this->get_var('total_diskon');
			$total_jaminan = $this->get_var('total_jaminan'); */
			$json = file_get_contents('php://input');
			$data = json_decode($json,true);
			$request = $this->get_var('request');
			$no_order = $data['request']['no_order'];
			$no_lab = $data['request']['no_lab'];
			$tgl_periksa = $data['request']['tgl_periksa'];
			$no_rm = $data['request']['no_rm'];
			$nama_pasien = $data['request']['nama_pasien'];
			$tgl_lahir = $data['request']['tgl_lahir'];
			$detail = $data['request']['detail'];
			$total_biaya = $data['request']['total_biaya'];
			$total_diskon = $data['request']['total_diskon'];
			$total_jaminan = $data['request']['total_jaminan'];
			$bdid = $base->dbGetone("SELECT nextval('bank_darah_order_brid_bdid_seq')");

			$data=array();
			$data['bdid'] = $bdid;
			$data['no_order'] = $no_order;
			$data['no_lab'] = $no_lab;
			$data['tgl_periksa'] = $tgl_periksa;
			$data['no_rm'] = $no_rm;
			$data['nama_pasien'] = $nama_pasien;
			$data['tgl_lahir'] = $tgl_lahir;
			$data['total_biaya'] = $total_biaya;
			$data['total_diskon'] = $total_diskon;
			$data['total_jaminan'] = $total_jaminan;

			$sql = "SELECT * FROM bank_darah_order_brid WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			$ok = $base->dbQuery($newsql);

			if (count($detail)>0) {
				foreach ($detail as $key => $value) {
					$rec2['bdid']=$bdid;
					$rec2['kode_tarif']=$detail[$key]['kode_tarif'];
					$rec2['biaya_pemeriksaan']=$detail[$key]['biaya_pemeriksaan'];
					$rec2['qty']=$detail[$key]['qty'];
					$rec2['subtotal']=$detail[$key]['subtotal'];
					$rec2['diskon']=$detail[$key]['diskon'];
					$rec2['jaminan']=$detail[$key]['jaminan'];
					$rec2['jasa_medis']=$detail[$key]['jasa_medis'];
					$rec2['biaya_operasional']=$detail[$key]['biaya_operasional'];
					$rec2['bhp']=$detail[$key]['bhp'];
					$rec2['petugas_pemeriksa']=$detail[$key]['petugas_pemeriksa'];
					$rec2['is_billed']='f';

					$sql = "select * from bank_darah_order_brid_d where 1=2";
                    $rs = $base->dbQuery($sql);
                    $sqli = $base->db->getInsertSql($rs, $rec2);
                    $ok = $base->dbQuery($sqli);
				}
			}
			
			if($ok) {
				$data = array(
					'response' => '1',
					'message' => 'data berhasil disimpan'
				);
			}else{
				$data = array(
					'response' => '0',
					'message' => 'data gagal disimpan'
				);
			}
			
			if($return_type == 'json') {
				header('Content-Type: text/json');
//				$data = $this->set_data_xml_array($data);
				$data = json_encode($data);
			} else {
				header('Content-Type: application/json');
				$data = json_encode($data);
			}
		}

		die($data);	
	}

	function sub_cancel_order_unbill($base){
		// $base->db->debug=true;
		$return_type = $this->get_var('return_type', 'json');
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {
			$json = file_get_contents('php://input');
			$data = json_decode($json,true);
			$request = $this->get_var('request');

			$no_order = $data['request']['no_order'];
			$kode_tarif = $data['request']['kode_tarif'];

			$bdid = $base->dbGetone("SELECT bdid FROM bank_darah_order_brid WHERE no_order = ".$no_order);

			$biaya = $base->dbGetOne("SELECT subtotal FROM bank_darah_order_brid_d WHERE bdid = ".$bdid." AND kode_tarif = ".$kode_tarif);

			$total = $base->dbGetone("SELECT total_biaya FROM bank_darah_order_brid WHERE bdid = ".$bdid);

			$update_harga = $base->dbQuery("UPDATE bank_darah_order_brid SET total_biaya = (".($total - $biaya).") WHERE bdid = ".$bdid);

			$ok = $base->dbQuery("DELETE FROM bank_darah_order_brid_d WHERE bdid = ".$bdid." AND kode_tarif = ".$kode_tarif);

			
			if($ok) {
				$data = array(
					'response' => '1',
					'message' => 'data berhasil dicancel'
				);
			}else{
				$data = array(
					'response' => '0',
					'message' => 'data gagal dicancel'
				);
			}
			
			if($return_type == 'json') {
				header('Content-Type: text/json');
				// $data = $this->set_data_xml_array($data);
				$data = json_encode($data);
			} else {
				header('Content-Type: application/json');
				$data = json_encode($data);
			}
		}

		die($data);	

	}

	/**
	 * api get department detail
	 * 
	 * @param object $base object tera template
	 * @param integer $id did
	 * @param string $return_type tipe pengembalian yang diminta oleh frontend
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
			$id = $this->get_var('id');
			if ($id) $where = " WHERE did = ".$id;
			$sql = "SELECT did, name_short FROM department $where ORDER BY name_short";
			$rs = $base->dbQuery($sql);

			$param = array('did', 'name_short');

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
	 * api get class detail
	 * 
	 * @param object $base object tera template
	 * @param integer $id hcid
	 * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @return JSON|XML
	 */
	function sub_get_class($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'json');
		}
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {
			$id = $this->get_var('id');
			if ($id) $where = " WHERE hcid = ".$id;
			$sql = "SELECT hcid, class_name FROM hotel_class $where ORDER BY hcid";
			$rs = $base->dbQuery($sql);

			$param = array('hcid', 'class_name');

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
	 * api get room detail
	 * 
	 * @param object $base object tera template
	 * @param integer $id hrid
	 * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @return JSON|XML
	 */
	function sub_get_room($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'json');
		}
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {
			$id = $this->get_var('id');
			if ($id) $where = " WHERE hrid = ".$id;
			$sql = "SELECT hrid, room_prefix FROM hotel_room $where ORDER BY hrid";
			$rs = $base->dbQuery($sql);

			$param = array('hrid', 'room_prefix');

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
	 * api get tindakan bank darah detail
	 * 
	 * @param object $base object tera template
	 * @param integer $id ptiid
	 * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @return JSON|XML
	 */
	function sub_get_tindakan_bankdarah($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'json');
		}
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {
			$id = $this->get_var('id');
			if ($id) $where = " AND a.ptiid = ".$id;
			$sql = "SELECT a.ptiid,a.tdkname,d.tarif_tdk,d.hcid,e.fgname as fgid
					FROM poly_tdk_list a
					INNER JOIN poly_tdk_list_sub b ON b.ptiid = a.ptiid
					INNER JOIN poly_tdk_sub c ON c.ptsid = b.ptsid
					INNER JOIN poly_tdk_tarif d ON d.ptiid = a.ptiid
					INNER JOIN firm_group e ON d.fgid = e.fgid
					WHERE c.did = 46 AND d.periode_id = (SELECT periode_id FROM periode_tarif WHERE is_active is  TRUE ORDER BY periode_id DESC LIMIT 1) $where
					GROUP BY a.ptiid,a.tdkname,d.tarif_tdk,d.hcid,e.fgname
					ORDER BY a.tdkname,d.hcid,e.fgname";
			$rs = $base->dbQuery($sql);

			$param = array('ptiid','tdkname','tarif_tdk','hcid','fgid');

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
	 * api get mapping siranap
	 * 
	 * @param object $base object tera template
	 * @param integer $id hcid
	 * @param string $return_type tipe pengembalian yang diminta oleh frontend
     * @return JSON|XML
	 */
	function sub_get_mapping_siranap($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'json');
		}
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {
			$id = $this->get_var('id');
			if ($id) $where = " AND b.hcid = ".$id;

			$sql = "SELECT b.kode_kelas_siranap as kode_ruang,b.kode_ruang_siranap as tipe_pasien
                  ,COUNT(1) as total_TT
                  ,COUNT(CASE WHEN d.regpid IS NOT NULL AND e.sex='m' THEN 1 ELSE NULL END) AS terpakai_male
                  ,COUNT(CASE WHEN d.regpid IS NOT NULL AND e.sex='f' THEN 1 ELSE NULL END) AS terpakai_female
                  ,(CASE WHEN b.kelamin_siranap ='p' THEN COUNT(1) - COUNT(CASE WHEN d.regpid IS NOT NULL AND e.sex='m' THEN 1 ELSE NULL END) - COUNT(CASE WHEN d.regpid IS NOT NULL AND e.sex='f' THEN 1 ELSE NULL END) ELSE 0 END) as kosong_male
  				  ,(CASE WHEN b.kelamin_siranap ='w' THEN COUNT(1) - COUNT(CASE WHEN d.regpid IS NOT NULL AND e.sex='m' THEN 1 ELSE NULL END) - COUNT(CASE WHEN d.regpid IS NOT NULL AND e.sex='f' THEN 1 ELSE NULL END) ELSE 0 END) as kosong_female
                  ,0 as waiting,to_char(now(),'YYYY-MM-DD HH24:MI:SS') as tgl_update
		            FROM hotel_class a
		                INNER JOIN hotel_room b ON b.hcid = a.hcid AND b.is_del IS NOT TRUE AND b.is_temporary_closed IS NOT TRUE AND b.is_aktif = 't'
		                INNER JOIN hotel_bed c ON c.hrid = b.hrid AND c.is_del IS NOT TRUE AND c.is_temporary_closed IS NOT TRUE AND c.is_aktif = 't'
		                LEFT JOIN regpatient d ON d.is_inpatient IS TRUE AND d.current_bed_nr = c.hbid AND d.is_discharged IS NOT TRUE
		                LEFT JOIN person e ON e.pid = d.pid
		            WHERE a.hcid <> 0 AND a.is_delete IS NOT TRUE AND a.is_temp_closed IS NOT TRUE AND a.is_aktif = 't' 
		            AND b.kode_kelas_siranap IS NOT NULL AND b.kode_ruang_siranap IS NOT NULL $where --AND b.hrid = 1352
		            GROUP BY b.kode_kelas_siranap,b.kode_ruang_siranap,b.kelamin_siranap
		--            ORDER BY a.urutan";
			$rs = $base->dbQuery($sql);

			$param = array('kode_ruang','tipe_pasien','total_TT','terpakai_male','terpakai_female','kosong_male','kosong_female','waiting','tgl_update');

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

	function sub_get_soap_by_pid($base){

		if($passing_return != '') {
			$return_type = $passing_return;
		}else{
			$return_type = $this->get_var('return_type', 'json');
		}
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {
			$pid	= $this->get_var('pid');
			$sql	= "
				SELECT
					A.pid, to_char(B.diag_date, 'YYYY-MM-DD HH24:MI:SS') as diag_date, B.subjective, B.objective, B.assesment, B.planning, get_doctor_name(B.doctor_id) as dokter
				FROM
					regpatient A
				JOIN ops_diagnosa B ON A.regpid = B.regpid
				WHERE A.is_inpatient = 'f' AND A.pid = $pid AND COALESCE(B.history,'') <> 'portalsehat'
				ORDER BY A.regpid DESC LIMIT 10
			";
			$rs		= $base->dbQuery($sql);

			$param = array('pid', 'diag_date', 'subjective', 'objective', 'assesment', 'planning', 'dokter');

			if($return_type == 'xml') {
				$data = $this->set_data_xml($rs, $param);
			} else {
				if($passing_return != '') {
					$data = $this->set_data_json($rs, $param, $passing_return);
				} else {
					$data = $this->set_data_json($rs, $param, 'data', true);
				}
			}
		}

		if($passing_return != '') {
			return $data;
		}else{
			die($data);
		}
	}

	function sub_insert_regpatient($base){
		
		//$base->db->debug=true;
        $base->kcfg['soft_error'] = true;

		$return_type = $this->get_var('return_type', '');
		$check_auth = $this->check_authorization($base, $return_type);
		//$check_auth = false; 

		$data	= $this->get_var('data');	

		$data = json_decode($data,true);	


		//$this->myprint_r($data);
		//die('insert');

		$ok = true;
		$add_msg = array();

		if($check_auth == false) {

			$base->db->beginTrans();

			// cek user
			$user_id = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'pid_user_portal_sehat'");
			if($user_id=='')
			{
				$ok = false;
				$add_msg[] = " PID User Portal Sehat Belum disetting di Control Panel. ";					
			}
			else
			{
				$user_id = $base->dbGetone("SELECT pid FROM person WHERE pid = ".$user_id);		
				if($user_id=='')
				{
					$ok = false;
					$add_msg[] = " PID User Portal Sehat tidak ditemukan di masterdata. ";					
				}	
			}

			// insert data person

			// cek data null
			foreach ($data['person'] as $key => $value) {
				if($value=='')
				{
					unset($data['person'][$key]); // error handling untuk nilai not null
				}
			}

			$new_pid = 0;
			$person = array();
			$person = $data['person'];
			// cek apakah sudah ada pid/norm atau belum
			// kalau belum ada, di insert ke person
			if($person['pid']=='' || $person['pid']==0) 
			{
				// untuk no tlp di teramedik - resep, disimpannya di ph_nr1
				$person['ph_nr1'] = $person['mobile_nr1'];

				$base->dbquery("SELECT pid FROM person FOR UPDATE");
				$person['pid'] = @intval($base->dbgetone('SELECT MAX(pid) FROM person')) + 1;
				$new_pid = $person['pid'];
				$sql = "SELECT * FROM person WHERE 1=2";
				$rs  = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rs,$person);
				if($sqli!='' && $ok) $ok = $base->dbquery($sqli);
			}
			else // kalau sudah ada update ph_nr1 aja, buat kebutuhan orang apotik konfirmasi ke pasien
			{
				$sqli = "UPDATE person SET ph_nr1 = '".$person['mobile_nr1']."', mobile_nr = '".$person['mobile_nr1']."' WHERE pid = ".$person['pid'];	
				if($sqli!='' && $ok) $ok = $base->dbquery($sqli);				
			}

			// END - insert data person

			// insert data registrasi

			// cek data kosong
			foreach ($data['registration'] as $key => $value) {
				if($value=='')
				{
					$ok = false;
					$add_msg[] = " variable ".$key." tidak boleh kosong.";					
				}
			}

			// cek dokter
			if($data['registration']['doctor_id']!='')
			{
				$cek_dr = $base->dbgetone("SELECT pid FROM person WHERE pid = ".$data['registration']['doctor_id']);
			}

			if($data['registration']['doctor_id'] !=$cek_dr)
			{
				$ok = false;
				$add_msg[] = " Id Dokter tidak ditemukan.";				
			}

			// cek apakah kode booking yang sama sudah pernah terdaftar atau belum
			$cek_kode_booking = $base->dbGetone("SELECT regpid FROM regpatient WHERE referrer_name = 'Portal Sehat' AND referrer_notes = '".$data['registration']['kode_booking']."' ");
			if($cek_kode_booking!='')
			{
				$ok = false;
				$add_msg[] = " Kode Booking sudah pernah terdaftar (regpid=".$cek_kode_booking .").";				
			}

			$reg = array();
			$newregpid = $base->dbGetOne("select nextval('regpatient_regpid_seq')");
			$reg['regpid']			= $newregpid;
			$reg['pid'] 			= $person['pid'];
			$reg['current_dept_nr']	= $data['registration']['did'];
			$reg['doctor_id'] 		= $data['registration']['doctor_id'];
			$reg['reg_date'] 		= $data['registration']['reg_date'];
			$reg['is_inpatient'] 	= 'f';
			$reg['is_icu'] 			= 'f';
			$reg['is_in_dept'] 		= 'f';
			$reg['is_perjanjian']	= 'f';
			//$reg['is_discharged']	= 't';
			$reg['referrer_dr'] 	= 'Keinginan Sendiri';
			$reg['referrer_name'] 	= 'Portal Sehat';
			$reg['referrer_notes']	= $data['registration']['kode_booking'];
			$reg['modify_id']		= $user_id;
			$reg['create_id']		= $user_id;

			$sql = "SELECT * FROM regpatient WHERE 1=2";
			$rs  = $base->dbquery($sql);
			$sqli = $base->db->getInsertSQL($rs,$reg);
			if($sqli!='' && $ok) $ok = $base->dbquery($sqli);

			// END - insert data registrasi

			// hapus tindakan auto insert dari regpatient, dan biaya 2 admin
			$sqli = "DELETE FROM patient_tindakan WHERE regpid = ".$newregpid;	
			if($sqli!='' && $ok) $ok = $base->dbquery($sqli);
			
			$sqli = "DELETE FROM bill_patient_row WHERE regpid = ".$newregpid;	
			if($sqli!='' && $ok) $ok = $base->dbquery($sqli);

			// insert data billing

			if(!empty($data['billing']))
			{
				// insert data detail
				foreach ($data['billing'] as $idx => $detail) 
				{
					if($detail['bphid']==3)
					{
						// cek data kosong
						foreach ($detail as $key => $value) {
							if($value=='' && $value!==0)
							{
								$ok = false;
								$add_msg[] = " variable ".$key." tidak boleh kosong. ";
							}
						}

						// masukkan ke patient tindakan
						$billing = array();
						$newptid = $base->dbGetOne("select nextval('patient_tindakan_ptid_seq')");
						$billing['ptid'] 			= $newptid;
						$billing['regpid']			= $newregpid;
						$billing['tgl_tindakan'] 	= $detail['tgl_tindakan'];

						// cari base_id nya 
						if($detail['kode_tindakan']!='')
						{
							$cek_matrix = $base->dbGetone("SELECT count(true) FROM pg_catalog.pg_tables WHERE schemaname != 'pg_catalog' AND tablename = 'poly_tdk_list_sub'");	

							// cek apakah tindakan tersebut terdaftar di poli klinik nya (untuk yang konsep matrix)
							if($cek_matrix > 0)
							{
								$myptiid_did = $base->dbgetone("SELECT a.ptiid
																FROM poly_tdk_list a, poly_tdk_list_sub b, poly_tdk_sub c 
																WHERE a.ptiid = b.ptiid 
																		AND b.ptsid = c.ptsid
																		AND a.tdkcode = '".$detail['kode_tindakan']."'
																		AND c.did = ".$reg['current_dept_nr']);

								if($myptiid_did=='')
								{
									$nama_dept = $base->dbGetone("SELECT name_formal FROM department WHERE did = ".$reg['did']);
									$ok = false;
									$add_msg[] = " Kode Tindakan ".$detail['kode_tindakan']." tidak ditemukan di departement (".$reg['did'].") ".$nama_dept;
								}
							}


							$myptiid = $base->dbgetone("SELECT ptiid FROM poly_tdk_list WHERE tdkcode = '".$detail['kode_tindakan']."'");

							if($myptiid=='')
							{
								$ok = false;
								$add_msg[] = " Kode Tindakan ".$detail['kode_tindakan']." tidak ditemukan.";
							}
							else
							{			
				
								$mypttid = $base->dbgetone("SELECT pttid 
															FROM poly_tdk_tarif 
															WHERE ptiid = ".$myptiid." AND
																	hcid = 0 AND
																	fgid = 1 AND
																	ttid = 1
															ORDER BY pttid DESC
															LIMIT 1");
								if($mypttid=='')
								{
									$ok = false;
									$add_msg[] = " Belum ada tarif (billing row:".$idx.", id:".$myptiid.").";
								}
							}
						}

						$billing['ptiid'] 			= $myptiid;
						$billing['doctor_id'] 		= $detail['doctor_id'];
						$billing['did'] 			= $detail['did'];
						$billing['pttid'] 			= $mypttid;
						$billing['modify_id']		= $user_id;
						$billing['create_id']		= $user_id;

						$sql = "SELECT * FROM patient_tindakan WHERE 1=2";
						$rs  = $base->dbquery($sql);
						$sqli = $base->db->getInsertSQL($rs,$billing);
						if($sqli!='' && $ok) $ok = $base->dbquery($sqli);

						// update tarif dan jasa dokter
						$bpr = array();
						$bpr['amount'] 		= $detail['tarif'];
						$bpr['sales_rs'] 	= $detail['tarif'] - $detail['jasa_dr'];
						$bpr['cost_dr']		= $detail['jasa_dr'];
						$bpr['discount'] 	= $detail['diskon'];
						$bpr['bill_type'] 	= ($detail['diskon'] == 0) ? 'n' : 'd'; // tipe diskon, d = all
						$sql = "SELECT * FROM bill_patient_row WHERE regpid = ".$newregpid." AND bphid = 3 AND bill_id = ".$newptid." ";
						$rs  = $base->dbquery($sql);
						$sqli = $base->db->getUpdateSql($rs, $bpr);
						if($sqli!='' && $ok) $ok = $base->dbquery($sqli);
					}
				}
				// END - insert data detail

				// insert data payment

				// cek data kosong
				foreach ($data['payment'] as $key => $value) {
					if($value=='')
					{
						$ok = false;
						$add_msg[] = " variable ".$key." tidak boleh kosong.";					
					}
				}

				if($data['payment']['coacode']!='')
				{
					$coaid = $base->dbGetone("SELECT coaid FROM gl_coa WHERE coacode='".$data['payment']['coacode']."'");

					if($coaid=='')
					{
						$ok = false;
						$add_msg[] = " Payment coacode ".$data['payment']['coacode']." tidak ditemukan.";
					}
				}

				// bill_patient
				$bill_patient = array();
	            $newbpid = $base->dbGetOne("SELECT NEXTVAL('bill_patient_bpid_seq')");
				$bill_patient['regpid']			= $newregpid;
				$bill_patient['bpid'] 			= $newbpid;
				$bill_patient['bill_type']		= 'OP';
				$bill_patient['total_amount']	= $data['payment']['amount'];
				//$bill_patient['is_final']		= 't';
				//$bill_patient['is_closed']		= 't';
				$bill_patient['modify_id']		= $user_id;
				$bill_patient['create_id']		= $user_id;				

	            $rs = $base->dbQuery("SELECT * FROM bill_patient WHERE 1 = 2");
	            $sqli = $base->db->getInsertSQL($rs, $bill_patient);
				if($sqli!='' && $ok) $ok = $base->dbquery($sqli);

				// save bill				
				$sqli = "UPDATE bill_patient_row SET bpid = ".$newbpid.", is_billed = 't', is_fix = 1 WHERE regpid = ".$newregpid;	
				if($sqli!='' && $ok) $ok = $base->dbquery($sqli);

				// close bill		
				$sqli = "UPDATE bill_patient SET is_final = 't', is_closed = 't' WHERE bpid = ".$newbpid;	
				if($sqli!='' && $ok) $ok = $base->dbquery($sqli);


				if($bill_patient['total_amount'] != 0)
				{
					// deposit
					$deposit = array();
	    			$bpdid = $base->dbGetOne("SELECT nextval('bill_patient_deposit_bpdid_seq')");
					$deposit['bpdid'] 			= $bpdid;
					$deposit['pid'] 			= $person['pid'];
					$deposit['amount'] 			= $data['payment']['amount'];
					$deposit['transfer_from']	= 'espay';
					$deposit['account_no']		= $data['payment']['bank'];
					$deposit['an'] 				= $data['payment']['paid_by'];
					$deposit['description']		= 'Espay '.$data['payment']['bank'].' '.$data['payment']['paid_by'];
					$deposit['is_notall']		= 't';
					$deposit['coaid'] 			= $coaid;
					$deposit['pay_type']		= 3; // transfer
					$deposit['modify_id']		= $user_id;
					$deposit['create_id']		= $user_id;	

					$sql = "SELECT * FROM bill_patient_deposit WHERE 1=2 ";
					$rs  = $base->dbquery($sql);
					$sqli = $base->db->getInsertSQL($rs,$deposit);
					if($sqli!='' && $ok) $ok = $base->dbquery($sqli);

					// payment
					$payment = array();
	      			$gmtid_deposit  = $base->dbGetOne("SELECT gmtid FROM system_gmt WHERE keyname='pp_dari_um'");
					$payment['bpid'] 		= $newbpid;
					$payment['gmtid'] 		= $gmtid_deposit;
					$payment['pay_date'] 	= $data['payment']['pay_date'];
					$payment['amount'] 		= $data['payment']['amount'];
					$payment['src']			= 'portalsehat'; 
					$payment['pay_type']	= 5; // deposit
					$payment['depo_amount']	= $data['payment']['amount'];
					$payment['paid_by']		= $data['payment']['paid_by']; 
					$payment['description']	= $data['payment']['bank'];
					$payment['catatan']		= 'Portal Sehat';
					$payment['amount_round'] = round($payment['amount'],0);
					$payment['modify_id']		= $user_id;
					$payment['create_id']		= $user_id;	


					$sql = "SELECT * FROM bill_patient_payment WHERE 1=2 ";
					$rs  = $base->dbquery($sql);
					$sqli = $base->db->getInsertSQL($rs,$payment);
					if($sqli!='' && $ok) $ok = $base->dbquery($sqli);

					// person.deposit
					$sqli = "UPDATE person SET deposit = deposit - ".$payment['amount']." WHERE pid = ".$person['pid'];
					if($sqli!='' && $ok) $ok = $base->dbquery($sqli);
				}
				// END - insert data payment
			}
			else
			{
				$ok = false;
				$add_msg[] = " Detail tagihan tidak boleh kosong.";
			}

			// END - insert data billing

			if($base->db->debug) {
				$base->db->rollBackTrans();
				$data = array(
					'response' => 'debug',
					'message' => $add_msg,
					'new_pid'	=> $new_pid,
					'new_regpid' => $newregpid,
				);
				$data = json_encode($data);
				die($data);
			}	

			$data = array();

			if($ok) {
				$base->db->commitTrans();
				$data = array(
					'response' => 'success',
					'message' => 'data berhasil disimpan.',
					'new_pid'	=> $new_pid,
					'new_regpid' => $newregpid,
				);
			} else {
				$base->db->rollBackTrans();
				$data = array(
					'response' => 'failed',
					'message' => $add_msg,
					'new_pid'	=> 0,
					'new_regpid' => 0,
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

	function sub_insert_soap($base){
		
		//$base->db->debug=true;
        $base->kcfg['soft_error'] = true;

		$return_type = $this->get_var('return_type', '');
		$check_auth = $this->check_authorization($base, $return_type);
		//$check_auth = false; 

		$data	= $this->get_var('data');	

		$data = json_decode($data,true);	

		//$this->myprint_r($data);
		//die('insert');

		$ok = true;
		$add_msg = array();

		if($check_auth == false) {

			$base->db->beginTrans();

			// cek user
			$user_id = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'pid_user_portal_sehat'");
			if($user_id=='')
			{
				$ok = false;
				$add_msg[] = " PID User Portal Sehat Belum disetting di Control Panel. ";					
			}
			else
			{
				$user_id = $base->dbGetone("SELECT pid FROM person WHERE pid = ".$user_id);		
				if($user_id=='')
				{
					$ok = false;
					$add_msg[] = " PID User Portal Sehat tidak ditemukan di masterdata. ";					
				}	
			}

			// cek data kosong
			foreach ($data as $key => $value) {
				if($value=='')
				{
					$ok = false;
					$add_msg[] = " variable ".$key." tidak boleh kosong.";					
				}
			}

			// insert/ update data SOAP
			$soap = array();

			// cek sudah pernah ada ata belum
			$cek_odid = $base->dbgetone("SELECT odid FROM ops_diagnosa WHERE history = 'portalsehat' AND regpid = ".$data['regpid']);

			if($cek_odid=='')
			{
				$new_odid = $base->dbGetOne("SELECT nextval('ops_diagnosa_odid_seq')");
				$soap['odid'] 				= $new_odid;
			}
			else
			{
				$new_odid = $cek_odid;
			}

			$soap['regpid'] 			= $data['regpid'];
			$soap['doctor_id'] 			= $data['doctor_id'];
			$soap['diag_date'] 			= $data['diag_date'];
			$soap['referrer_diag_date']	= $data['diag_date'];

			// buat soap
			// teramedik versi 3
			$mydiagnosa = "<table width=98% align=center border=0 cellspacing=1 cellpadding=3>";
			$mydiagnosa .= "<tr>";
			$mydiagnosa .= "<td valign=top width=25><b>S : </b></td>";
			$mydiagnosa .= "<td>".$data['S']."</td>";
			$mydiagnosa .= "</tr>";
			$mydiagnosa .= "<tr>";
			$mydiagnosa .= "<td valign=top width=25><b>O : </b></td>";
			$mydiagnosa .= "<td>".$data['O']."</td>";
			$mydiagnosa .= "</tr>";
			$mydiagnosa .= "<tr>";
			$mydiagnosa .= "<td valign=top width=25><b>A : </b></td>";
			$mydiagnosa .= "<td>".$data['A']."</td>";
			$mydiagnosa .= "</tr>";
			$mydiagnosa .= "<tr>";
			$mydiagnosa .= "<td valign=top width=25><b>P : </b></td>";
			$mydiagnosa .= "<td>".$data['P']."\n Input Elektronik : \n ----------------------------- \n ".$data['resep']."</td>";
			$mydiagnosa .= "</tr>";
			$mydiagnosa .= "</table>";

			$soap['diagnosa'] 		= $mydiagnosa;

			$soap['subjective'] 	= $data['S'];
			$soap['objective'] 		= $data['O'];
			$soap['assesment'] 		= $data['A'];
			$soap['planning'] 		= $data['P']."\n Input Elektronik : \n ----------------------------- \n ".$data['resep'];

			$soap['modify_id']		= $user_id;
			$soap['create_id']		= $user_id;	
			$soap['history']		= 'portalsehat';	

			//$this->myprint_r($soap);
			//die('insert');

			if($cek_odid=='')
			{
				$sql = "SELECT * FROM ops_diagnosa WHERE 1=2 ";
				$rs  = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rs,$soap);
			}
			else
			{
				$sql = "SELECT * FROM ops_diagnosa WHERE odid = ".$cek_odid;
				$rs  = $base->dbquery($sql);
				$sqli = $base->db->getUpdateSQL($rs,$soap);
			}
			
			if($sqli!='' && $ok) $ok = $base->dbquery($sqli);


			// END - insert data SOAP

			$data = array();

			if($base->db->debug) {
				$base->db->rollBackTrans();
				$data = array(
					'response' => 'debug',
					'message' => $add_msg,
					'new_odid'	=> $new_odid,
				);
				$data = json_encode($data);
				die($data);
			}	


			if($ok) {
				$base->db->commitTrans();
				$data = array(
					'response' => 'success',
					'message' => 'data berhasil disimpan.',
					'new_odid'	=> $new_odid,
				);
			} else {
				$base->db->rollBackTrans();
				$data = array(
					'response' => 'failed',
					'message' => $add_msg,
					'new_odid'	=> 0,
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

	function sub_insert_icd($base){
		
		//$base->db->debug=true;
        $base->kcfg['soft_error'] = true;

		$return_type = $this->get_var('return_type', '');
		$check_auth = $this->check_authorization($base, $return_type);
		//$check_auth = false; 

		$data	= $this->get_var('data');	

		$data = json_decode($data,true);	

		//$this->myprint_r($data);
		//die('insert');

		$ok = true;
		$add_msg = array();

		if($check_auth == false) {

			$base->db->beginTrans();

			// cek user
			$user_id = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'pid_user_portal_sehat'");
			if($user_id=='')
			{
				$ok = false;
				$add_msg[] = " PID User Portal Sehat Belum disetting di Control Panel. ";					
			}
			else
			{
				$user_id = $base->dbGetone("SELECT pid FROM person WHERE pid = ".$user_id);		
				if($user_id=='')
				{
					$ok = false;
					$add_msg[] = " PID User Portal Sehat tidak ditemukan di masterdata. ";					
				}	
			}

			$myicd = array();

			foreach ($data as $key => $detail)
			{
				$regpid = $detail['regpid'];

				// cek data kosong
				foreach ($detail as $detailkey => $detailvalue) {
					if($detailvalue=='')
					{
						$ok = false;
						$add_msg[] = " variable ".$detailkey." tidak boleh kosong.";					
					}
				}

				// cek apakah kode icd terdaftar atau ngga
				if($detail['icd_code']!='')
				{
					$myicdid = $base->dbGetone("SELECT icdid FROM icd10 WHERE kode = '".$detail['icd_code']."'");
					if($myicdid=='')
					{
						$ok = false;
						$add_msg[] = " Kode ICD 10 ".$detail['icd_code']." tidak terdaftar di ICD 10 Teramedik.";						
					}

					$myicd[$detail['icd_code']] = $myicdid;
				}
			}

			// hapus dulu icd yang sudah ngga ada lagi (sudah dihapus dari portal sehat)
			if(!empty($myicd))
			{
				$listicd = implode(",", $myicd);

				$sqli = "DELETE FROM patient_icd WHERE regpid = ".$regpid." AND icdid NOT IN (".$listicd.")";
				if($sqli!='' && $ok) $ok = $base->dbquery($sqli);
			}

			// ambil umur
			$reg_umur = $base->dbquery("select date_part('year', age(now(), b.date_birth)) as umur_tahun,
												date_part('month', age(now(), b.date_birth)) as umur_bulan,
										        date_part('day', age(now(), b.date_birth)) as umur_hari
										FROM regpatient a, person b 
										WHERE a.pid = b.pid AND a.regpid = ".$regpid);

			$mypaid = array();
			$i = 0;
			// insert / update data ICD
			foreach ($data as $key => $detail) 
			{
				$icd = array();

				$cek_paid = $base->dbGetone("SELECT paid FROM patient_icd a, icd10 b WHERE a.icdid = b.icdid AND a.regpid = ".$regpid." AND b.kode = '".$detail['icd_code']."' ");

				if($cek_paid=='')
				{
					$new_paid = $base->dbGetOne("SELECT nextval('patient_icd_paid_seq')");
					$icd['paid'] 			= $new_paid;
				}
				else
				{
					$new_paid = $cek_paid;
				}

				$mypaid[$i]['icd_code'] = $detail['icd_code'];
				$mypaid[$i]['new_paid'] = $new_paid;
				$i++;

				$icd['regpid'] 			= $regpid;
				$icd['icdid'] 			= $myicd[$detail['icd_code']];
				$icd['regpid'] 			= $detail['regpid'];
				$icd['modify_id']		= $user_id;
				$icd['create_id']		= $user_id;	
				$icd['status']			= 1;	
				$icd['kasus']			= 1;	
				$icd['umur']			= $reg_umur->fields['umur_tahun'];	
				$icd['umur_bln']		= $reg_umur->fields['umur_bulan'];	
				$icd['umur_hari']		= $reg_umur->fields['umur_hari'];	
				$icd['is_utama']		= $detail['is_utama'];	

				if($cek_paid=='')
				{
					$sql = "SELECT * FROM patient_icd WHERE 1=2 ";
					$rs  = $base->dbquery($sql);
					$sqli = $base->db->getInsertSQL($rs,$icd);
				}
				else
				{
					$sql = "SELECT * FROM patient_icd WHERE paid = ".$cek_paid;
					$rs  = $base->dbquery($sql);
					$sqli = $base->db->getUpdateSQL($rs,$icd);
				}
				
				if($sqli!='' && $ok) $ok = $base->dbquery($sqli);
			}
			// END - insert / update data ICD

			$data = array();

			if($base->db->debug) {
				$base->db->rollBackTrans();
				$data = array(
					'response' => 'debug',
					'message' => $add_msg,
					'new_paid'	=> $mypaid,
				);
				$data = json_encode($data);
				die($data);
			}	

			if($ok) {
				$base->db->commitTrans();
				$data = array(
					'response' => 'success',
					'message' => 'data berhasil disimpan.',
					'new_paid'	=> $mypaid,
				);
			} else {
				$base->db->rollBackTrans();
				$data = array(
					'response' => 'failed',
					'message' => $add_msg,
					'new_paid'	=> 0,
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

	function sub_insert_payment_resep($base){
		
		//$base->db->debug=true;
        $base->kcfg['soft_error'] = true;

		$return_type = $this->get_var('return_type', '');
		$check_auth = $this->check_authorization($base, $return_type);
		//$check_auth = false; 

		$data	= $this->get_var('data');	

		$data = json_decode($data,true);	

		//$this->myprint_r($data);
		//die('insert');

		$ok = true;
		$add_msg = array();

		if($check_auth == false) {

			$base->db->beginTrans();

			// cek user
			$user_id = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'pid_user_portal_sehat'");
			if($user_id=='')
			{
				$ok = false;
				$add_msg[] = " PID User Portal Sehat Belum disetting di Control Panel. ";					
			}
			else
			{
				$user_id = $base->dbGetone("SELECT pid FROM person WHERE pid = ".$user_id);		
				if($user_id=='')
				{
					$ok = false;
					$add_msg[] = " PID User Portal Sehat tidak ditemukan di masterdata. ";					
				}	
			}

			// cek data kosong
			foreach ($data as $key => $value) {
				if($value=='')
				{
					$ok = false;
					$add_msg[] = " variable ".$key." tidak boleh kosong.";					
				}
			}

			if($data['coacode']!='')
			{
				$coaid = $base->dbGetone("SELECT coaid FROM gl_coa WHERE coacode='".$data['coacode']."'");

				if($coaid=='')
				{
					$ok = false;
					$add_msg[] = " Payment coacode ".$data['coacode']." tidak ditemukan.";
				}
			}

			// cek apakah sudah ada resep dengan nominal yang sama?
			$cek_nominal = $base->dbgetone("SELECT SUM(amount) FROM bill_patient_row WHERE bphid IN (16) AND regpid = ".$data['regpid']);

			if($cek_nominal=='' || $cek_nominal == 0)
			{
				$ok = false;
				$add_msg[] = " Tagihan Resep tidak ditemukan.";
			}
			else
			{
				if($data['nominal_resep']!=$cek_nominal)
				{
					$ok = false;
					$add_msg[] = " Tagihan resep Portal Sehat (".$data['nominal_resep'].") tidak sama dengan Jumlah resep Teramedik (".$cek_nominal.") tidak ditemukan.";
				}
			}

			// cek apakah coacode ongkir sudah di setting
			$coacode_ongkir = $base->dbGetone("SELECT data FROM configs_rs WHERE confname='coacode_ongkir_portal_sehat'");

			if($coacode_ongkir=='')
			{
				$ok = false;
				$add_msg[] = " COACODE Ongkos Kirim Portal Sehat belum di setting di Control Panel.";
			}
			else
			{
				$coaid_ongkir = $base->dbGetone("SELECT coaid FROM gl_coa WHERE coacode='".$coacode_ongkir."'");

				if($coaid_ongkir=='')	
				{	
					$ok = false;
					$add_msg[] = " COACODE Ongkos Kirim Portal Sehat '".$coacode_ongkir."' tidak ditemukan di master data COA.";
				}
			}

			// tambah row biaya lain lain untuk ongkos kirim
			if($data['ongkir'] > 0)
			{
				$lain = array();
				$lain['input_date']		= $data['pay_date'];
	            $lain['regpid'] 		= $data['regpid'];
				$lain['bphid'] 			= 17;
				$lain['bill_id'] 		= 0;
				$lain['coaid'] 			= $coaid_ongkir;
				$lain['title'] 			= 'portalsehat';
				$lain['description'] 	= 'Biaya Ongkos Kirim';				
				$lain['numcount'] 		= 1;
				$lain['amount'] 		= $data['ongkir'];
				$lain['real_amount'] 	= $data['ongkir'];
				$lain['sales_rs'] 		= $data['ongkir'];
				$lain['sales_rs_orig']  = $data['ongkir'];										
				$lain['bill_type']		= 'n';			
				$lain['modify_id'] 		= $user_id;
				$lain['create_id'] 		= $user_id;
				$lain['note'] 			= 'portalsehat';
				
				$spt = "SELECT * FROM bill_patient_row WHERE 1=2";
				$rpt = $base->dbquery($spt);
				$sqli = $base->db->getInsertSQL($rpt,$lain);	

				if($sqli!='' && $ok) $ok = $base->dbquery($sqli);
			}

			// bill_patient
			$bill_patient = array();
            $newbpid = $base->dbGetOne("SELECT NEXTVAL('bill_patient_bpid_seq')");
			$bill_patient['regpid']			= $data['regpid'];
			$bill_patient['bpid'] 			= $newbpid;
			$bill_patient['bill_type']		= 'OP';
			$bill_patient['total_amount']	= $data['tagihan'];
			//$bill_patient['is_final']		= 't';
			//$bill_patient['is_closed']		= 't';
			$bill_patient['modify_id']		= $user_id;
			$bill_patient['create_id']		= $user_id;				

            $rs = $base->dbQuery("SELECT * FROM bill_patient WHERE 1 = 2");
            $sqli = $base->db->getInsertSQL($rs, $bill_patient);
			if($sqli!='' && $ok) $ok = $base->dbquery($sqli);

			// save bill				
			$sqli = "UPDATE bill_patient_row SET bpid = ".$newbpid.", is_billed = 't', is_fix = 1 WHERE (bphid IN (16) OR (bphid=17 AND title='portalsehat')) AND regpid = ".$data['regpid'];	
			if($sqli!='' && $ok) $ok = $base->dbquery($sqli);

			// close bill		
			$sqli = "UPDATE bill_patient SET is_final = 't', is_closed = 't' WHERE bpid = ".$newbpid;	
			if($sqli!='' && $ok) $ok = $base->dbquery($sqli);


			if($bill_patient['total_amount'] != 0)
			{
				// payment
				$payment = array();
				$payment['bpid'] 		= $newbpid;
				$payment['coaid'] 		= $coaid;
				$payment['pay_date'] 	= $data['pay_date'];
				$payment['amount'] 		= $data['tagihan'];
				$payment['src']			= 'portalsehat'; 
				$payment['pay_type']	= 7; // transfer
				$payment['depo_amount']	= 0;
				$payment['reference']		= $data['paid_by']; 
				$payment['paid_by']		= $data['paid_by']; 
				$payment['history']		= $data['bank'];
				$payment['description']	= $data['bank'];
				$payment['catatan']		= 'Portal Sehat';
				$payment['amount_round'] = round($data['tagihan'],0);
				$payment['modify_id']	= $user_id;
				$payment['create_id']	= $user_id;	

				$sql = "SELECT * FROM bill_patient_payment WHERE 1=2 ";
				$rs  = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rs,$payment);
				if($sqli!='' && $ok) $ok = $base->dbquery($sqli);
				// END - insert data payment
			}

			// END - insert data billing

			if($base->db->debug) {
				$base->db->rollBackTrans();
				$data = array(
					'response' => 'debug',
					'message' => $add_msg,
					'new_bpid'	=> $newbpid,
				);
				$data = json_encode($data);
				die($data);
			}	

			$data = array();

			if($ok) {
				$base->db->commitTrans();
				$data = array(
					'response' => 'success',
					'message' => 'data berhasil disimpan.',
					'new_bpid'	=> $newbpid,
				);
			} else {
				$base->db->rollBackTrans();
				$data = array(
					'response' => 'failed',
					'message' => $add_msg,
					'new_bpid'	=> 0,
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

	function sub_get_list_coa($base,$passing_return = NULL) {

		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'json');
		}

		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {
			$coatid = $this->get_var('coatid', '', 'int');

			if ($coatid) $where = " AND coatid = ".$coatid;

			$sql = "SELECT coaid, coacode, coaname, allow_post FROM gl_coa WHERE is_del IS NOT TRUE $where ORDER BY coacode";
			$rs = $base->dbQuery($sql);

			$param = array('coaid', 'coacode','coaname', 'allow_post');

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

	function sub_get_list_tindakan($base,$passing_return = NULL) {

		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'json');
		}

		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {
			$did = $this->get_var('did', '', 'int');
			$ptsid = $this->get_var('ptsid', '', 'int');

			if ($did) $where = " AND a.did = ".$did;
			if ($ptsid) $where .= " AND b.ptsid = ".$ptsid;

			// cek apakah menggunakan konsep matrix atau ngga
			$cek_matrix = $base->dbGetone("SELECT count(true) FROM pg_catalog.pg_tables WHERE schemaname != 'pg_catalog' AND tablename = 'poly_tdk_list_sub'");

			// ini query kalau matrix
			if($cek_matrix==1)
			{
				$sql = "SELECT a.did, a.name_short, b.ptsid, b.subname, d.ptiid, d.tdkname
						FROM department a, poly_tdk_sub b, poly_tdk_list_sub c, poly_tdk_list d 
						WHERE a.did = b.did AND b.ptsid = c.ptsid AND c.ptiid = d.ptiid AND d.is_del IS FALSE AND a.is_inactive IS FALSE
								$where 
						ORDER BY a.did, b.ptsid, d.tdkname";
			}
			else // bukan matrix
			{
				$sql = "SELECT a.did, a.name_short, b.ptsid, b.subname, d.ptiid, d.tdkname
						FROM department a, poly_tdk_sub b, poly_tdk_list d 
						WHERE a.did = b.did AND b.ptsid = d.ptsid AND d.is_del IS FALSE AND a.is_inactive IS FALSE
								$where 
						ORDER BY a.did, b.ptsid, d.tdkname";
			}

			$rs = $base->dbQuery($sql);

			$param = array('did', 'name_short','ptsid', 'subname','ptiid', 'tdkname');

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

	function sub_searchPasien($base)
	{
		if($passing_return != '')
		{
			$return_type = $passing_return;
		}
		else
		{
			$return_type = $this->get_var('return_type', 'json');
		}

		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false)
		{	
			$nama       = strtolower($this->get_var('nama'));
			$birth_date = $this->get_var('birth_date');

			if( empty($birth_date) or empty($nama) )
			{
				die('empty parameter');
			}

			$sql = "SELECT
						pid, name_real, date_birth, sex, religion, addr_str1, mobile_nr1,
						email, nat_id_nr as no_ktp, birth_place, AGE(date_birth) as age
					FROM person
					WHERE
						LOWER(name_real) LIKE '%$nama%' AND 
						DATE(date_birth) = DATE('$birth_date')";
			$rs = $base->dbQuery($sql);
			
			if( $rs->EOF )
			{
				$data = array (
					"message" => "not found"
				);
			}
			else
			{
				$data = array();
				$data['message'] = 'found';
				while ( !$rs->EOF )
				{
					$konversi_age = str_replace('mons','bulan',$rs->fields['age']);
					$konversi_age = str_replace('years','tahun',$konversi_age);
					$konversi_age = str_replace('days','hari',$konversi_age);

					$konversi_age = str_replace('mon','bulan',$konversi_age);
					$konversi_age = str_replace('year','tahun',$konversi_age);
					$konversi_age = str_replace('day','hari',$konversi_age);

					$data[] = array(
						'pid'           => $rs->fields['pid'],
						'norm'          => $this->get_medical_record_id($rs->fields['pid']),
						'name'          => $rs->fields['name_real'],
						'religion'      => $rs->fields['religion'],
						'phone'         => $rs->fields['mobile_nr'],
						'email'         => $rs->fields['email'],
						'nat_id'        => $rs->fields['no_ktp'],
						'birth_date'    => date('d-m-Y', strtotime($rs->fields['date_birth'])),
						'birth_place'   => $rs->fields['birth_place'],
						'age'           => $konversi_age,
						'sex'           => $rs->fields['sex'],
						'address'       => $rs->fields['addr_str1']
					);

					$rs->moveNext();
				}
			}
			
			if($return_type == 'xml')
			{
				header('Content-Type: text/xml');
				$data = $this->set_data_xml_array($data);
			}
			else
			{
				header('Content-Type: application/json');
				$data = json_encode($data);
			}
		}

		if( $passing_return != '' )
		{
			return $data;
		}
		else
		{
			die($data);
		}
	}

	/** END API FUNCTION  */
}

?>
