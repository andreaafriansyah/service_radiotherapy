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
	function set_data_json($result, $param, $tipe='data') {
		if($passing_return == NULL) {
			header('Content-Type: application/json');
		}
		if($result->EOF) {
			$data = array(
//				'response' => 'success',
//				'count' => 0,
				$tipe => NULL
			);
		} else {
			$count = $result->recordCount();

			$data = array(
//				'response' => 'success',
//				'count' => $count,
				$tipe => NULL
			);

			if($count > 1) {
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
	function sub_get_patient_xxx($base, $passing_return = NULL) {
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
			a.reg_date as tgl_awal,a.discharge_date as tgl_akhir
			FROM regpatient a , person b
			WHERE a.pid = b.pid AND a.no_reg = '".$no_rm."'";
			$rs_person = $base->dbQuery($sql_person);


			$data = array(
				'kunjungan_id' => $rs_person->fields['kunjungan_id'] ,
				'tgl_masuk' => date('d-m-Y',strtotime($rs_person->fields['tgl_masuk'] )),
				'tgl_pulang' => date('d-m-Y',strtotime($rs_person->fields['tgl_pulang'] )),
				'no_rm' => $rs_person->fields['no_rm'] ,
				'nama' => $rs_person->fields['nama'] ,
				'gender' => $rs_person->fields['gender'] ,
				'tmp_lahir' => $rs_person->fields['tmp_lahir'] ,
				'tgl_lahir' => date('d-m-Y',strtotime($rs_person->fields['tgl_lahir'] )),
				'almt_jalan' => $rs_person->fields['almt_jalan'] ,
				'almt_kel' => $rs_person->fields['almt_kel'] ,  //INI KITA GADA MASTERING ID NYA
				'almt_kec' => $rs_person->fields['almt_kec'] ,  //INI KITA GADA MASTERING ID NYA
				'almt_kota' => $rs_person->fields['almt_kota'] ,  //INI KITA GADA MASTERING ID NYA
				'almt_prop' => $rs_person->fields['almt_prop'] ,  //INI KITA GADA MASTERING ID NYA
				'nik' => $rs_person->fields['nik'] ,
				'telf' => $rs_person->fields['telf'] ,
				'agama' => $rs_person->fields['agama'] ,
				'status_nikah' => $rs_person->fields['status_nikah'] ,
				'pekerjaan' => $rs_person->fields['pekerjaan'] ,
				'email' => $rs_person->fields['email'] ,
				'keluhan_utama' => '' ,
				'dpjp' => $rs_person->fields['dpjp'] ,
				'cara_bayar' => $rs_person->fields['cara_bayar'],
				'jns_pelayanan_id' => $rs_person->fields['jns_pelayanan_id'],
				'jns_pelayanan' => $rs_person->fields['jns_pelayanan'],
				'poli_id' => $rs_person->fields['poli_id'],
				'nama_poli' => $rs_person->fields['nama_poli'],
				'tgl_awal' => date('d-m-Y',strtotime($rs_person->fields['tgl_awal'])),
				'tgl_akhir' => date('d-m-Y',strtotime($rs_person->fields['tgl_akhir'])),
				'icd10_id' => '',
			);

			// MULAI DIAGNOSA

			$regpid = $base->dbGetone("SELECT regpid FROM regpatient WHERE no_reg = '".$no_rm."'");
			$icd = $base->dbQuery("SELECT icdid, (CASE WHEN is_utama is true THEN 'P' ELSE 'S' END) as tipe FROM patient_icd WHERE regpid = ".$regpid);
			$param = array();
			$object = new stdClass();
			$index = 0;
			while (!$icd->EOF){
				$param[] = $icd->fields['icdid'];
				$icd10_id->$index = $icd->fields['icdid'];
				$icd10_nama->$index = $base->dbGetone("SELECT nama FROM icd10 WHERE icdid = ".$icd->fields['icdid']);
				$tipe->$index = $icd->fields['tipe'];
				$index++;
				$icd->moveNext();
			}
			// $data['icd10_id'] = json_encode($param); // ini tanpa index
			$data['icd10_id'] = $icd10_id; // ini dengan index
			$data['icd10_nama'] = $icd10_nama; // ini dengan index
			$data['tipe'] = $tipe; // ini dengan index

			// AKHIR DIAGNOSA

			// MULAI DETAIL BILLING

			$bill = $base->dbQuery("SELECT a.bpid , a.total_amount , a.is_closed
									FROM bill_patient a
									WHERE a.regpid = ".$regpid);

			$data['billing_id'] = $bill->fields['bpid'];
			$data['bill_total'] = $bill->fields['total_amount'];
			$data['bill_status'] = $bill->fields['is_closed'] == 't' ? 1 : 0;

			// $det_bill = $base->dbQuery("SELECT * FROM bill_patient_row WHERE bpid = ".$bill->fields['bpid']);
			// $object2 = new stdClass();
			// while (!$det_bill->EOF){
			// 	$header_tarif->$det_bill->fields['bphid'] = $base->dbGetone("SELECT hdrname FROM bill_patient_header WHERE bphid = ".$det_bill->fields['bphid']);
			// 	$det_bill->moveNext();
			// }

			// $data['header_tarif'] = $header_tarif; 

			// AKHIR DETAIL BILLING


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
	
	function sub_get_patient($base, $passing_return = NULL) {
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
			a.reg_date as tgl_awal,a.discharge_date as tgl_akhir
			FROM regpatient a , person b
			WHERE a.pid = b.pid AND a.no_reg = '".$no_rm."'";
			$rs_person = $base->dbQuery($sql_person);


			$data = array(
				'kunjungan_id' => $rs_person->fields['kunjungan_id'] ,
				'tgl_masuk' => date('d-m-Y',strtotime($rs_person->fields['tgl_masuk'] )),
				'tgl_pulang' => date('d-m-Y',strtotime($rs_person->fields['tgl_pulang'] )),
				'no_rm' => $rs_person->fields['no_rm'] ,
				'nama' => $rs_person->fields['nama'] ,
				'gender' => $rs_person->fields['gender'] ,
				'tmp_lahir' => $rs_person->fields['tmp_lahir'] ,
				'tgl_lahir' => date('d-m-Y',strtotime($rs_person->fields['tgl_lahir'] )),
				'almt_jalan' => $rs_person->fields['almt_jalan'] ,
				'almt_kel' => $rs_person->fields['almt_kel'] ,  //INI KITA GADA MASTERING ID NYA
				'almt_kec' => $rs_person->fields['almt_kec'] ,  //INI KITA GADA MASTERING ID NYA
				'almt_kota' => $rs_person->fields['almt_kota'] ,  //INI KITA GADA MASTERING ID NYA
				'almt_prop' => $rs_person->fields['almt_prop'] ,  //INI KITA GADA MASTERING ID NYA
				'nik' => $rs_person->fields['nik'] ,
				'telf' => $rs_person->fields['telf'] ,
				'agama' => $rs_person->fields['agama'] ,
				'status_nikah' => $rs_person->fields['status_nikah'] ,
				'pekerjaan' => $rs_person->fields['pekerjaan'] ,
				'email' => $rs_person->fields['email'] ,
				'keluhan_utama' => '' ,
				'dpjp' => $rs_person->fields['dpjp'] ,
				'cara_bayar' => $rs_person->fields['cara_bayar'],
			);

			//MULAI PELAYANAN

				$sql_pelayanan = "SELECT
								(CASE WHEN a.current_dept_nr = 5 THEN 1 WHEN a.current_dept_nr = 18 THEN 3 ELSE 2 END) as jns_pelayanan_id,
								(CASE WHEN a.current_dept_nr = 5 THEN 'Rawat Inap' WHEN a.current_dept_nr = 18 THEN 'Gawat Darurat' ELSE 'Rawat Jalan' END) as jns_pelayanan,
								(CASE WHEN a.current_dept_nr = 5 THEN '0' WHEN a.current_dept_nr = 18 THEN '0'  ELSE a.current_dept_nr END) as poli_id,
								(SELECT name_short FROM department WHERE did = a.current_dept_nr) as nama_poli,
								a.reg_date as tgl_awal,a.discharge_date as tgl_akhir
								FROM regpatient a , person b
								WHERE a.pid = b.pid AND a.no_reg = '".$no_rm."'";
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
				$data['pelayanan'] = $param_parent_pel;

			//END PELAYANAN

			// MULAI DIAGNOSA

			$regpid = $base->dbGetone("SELECT regpid FROM regpatient WHERE no_reg = '".$no_rm."'");
			$icd = $base->dbQuery("SELECT icdid, (CASE WHEN is_utama is true THEN 'P' ELSE 'S' END) as tipe FROM patient_icd WHERE regpid = ".$regpid);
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
			$data['diagnosa'] = $param_parent_diag;

			// AKHIR DIAGNOSA

			// MULAI DETAIL BILLING

			$bill = $base->dbQuery("SELECT a.bpid , a.total_amount , a.is_closed
									FROM bill_patient a
									WHERE a.regpid = ".$regpid);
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
			$data['kwitansi'] = $param_bill;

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

	

	/**
	 * function untuk cek jam dokter sudah lewat atau belum
	 * 
	 * @param object $base tera template
	 * @param string $dsid doctor schedule id
	 * @param string $return_type tipe pengembalian yang diminta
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

		/*	if ($hari == 'SENIN') {
				$hari = '1';
			}elseif ($hari == 'SELASA') {
				$hari = '2';
			}elseif ($hari == 'RABU') {
				$hari = '3';
			}elseif ($hari == 'KAMIS') {
				$hari = '4';
			}elseif ($hari == 'JUMAT') {
				$hari = '5';
			}elseif ($hari == 'SABTU') {
				$hari = '6';
			}elseif ($hari == 'MINGGU'){
				$hari = '0';
			}else{
				$hari = '99';
			} */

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
			}


			$sql_schedule_doctor = "SELECT xx.kode_klinik,replace(xx.nama_klinik,'&','DAN') as nama_klinik,xx.kode_dokter,UPPER(xx.nama_dokter) as nama_dokter,xx.hari,xx.weekday,				
									(CASE WHEN string_agg(xx.jam_praktek_eksekutif, '') = '' THEN NULL ELSE string_agg(xx.jam_praktek_eksekutif, ', ' ORDER BY xx.jam_praktek_eksekutif ASC) END) as jam_praktek_eksekutif,
                                    (CASE WHEN string_agg(xx.jam_praktek_reguler, '') = '' THEN NULL ELSE string_agg(xx.jam_praktek_reguler, ', ' ORDER BY xx.jam_praktek_reguler) END) as jam_praktek_reguler,
                                    xx.aktif
                                    FROM
                                    (
									SELECT a.did as kode_klinik,LTRIM(UPPER(b.name_short),'NS - ') as nama_klinik,a.pid as kode_dokter,c.name_real as nama_dokter,a.weekday,
                                            (CASE WHEN a.weekday = 1 THEN 'SENIN' WHEN a.weekday = 2 THEN 'SELASA' WHEN a.weekday = 3 THEN 'RABU'
                                            WHEN a.weekday = 4 THEN 'KAMIS' WHEN a.weekday = 5 THEN 'JUMAT' WHEN a.weekday = 6 THEN 'SABTU' ELSE 'MINGGU' END) as hari,
                                        (CASE WHEN b.type_dept = 1 THEN (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) ELSE '' END) as jam_praktek_eksekutif,
                                            (CASE WHEN b.type_dept <> 1 THEN (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) ELSE '' END) as jam_praktek_reguler,                                            (CASE WHEN a.is_tutup is TRUE THEN 0 ELSE 1 END) as aktif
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
									WHERE 1!=2 {$w_kode_dr}{$w_kode_kl}{$w_hari}
									GROUP BY xx.kode_klinik,xx.nama_klinik,xx.kode_dokter,xx.nama_dokter,xx.hari,xx.aktif,xx.weekday
									ORDER BY xx.weekday,xx.nama_klinik,xx.nama_dokter";
			$rs_schedule_doctor = $base->dbQuery($sql_schedule_doctor);

			

			$param = array('kode_klinik','nama_klinik','kode_dokter','nama_dokter','hari','jam_praktek_eksekutif','jam_praktek_reguler','aktif');

			if($return_type == 'xml') {
				$data = $this->set_data_xml($rs_schedule_doctor, $param);
			} else {
				$data = $this->set_data_json($rs_schedule_doctor, $param, 'jadwal');
			}
		}

		if($passing_return != '') {
			return $data;
		} else {
			die($data);
		}		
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
			
			$patient = $this->sub_get_patient ( $base, 'json' );
			$patient = json_decode($patient, true);
			$data_patient = $patient['data'];

			$schedule_doctor = $this->sub_get_schedule_doctor_v2($base, 'json');
			$schedule_doctor = json_decode($schedule_doctor, true);
			$data_schedule_doctor = $schedule_doctor['data'];

			$departement = $base->dbGetone("SELECT name_short from department where did=".$data_schedule_doctor['did']."");

			$asuransi = $this->sub_get_asuransi_by_debitur ( $base, 'json' );
			$asuransi = json_decode($asuransi, true);
			$data_asuransi = $asuransi['data'];

			$debitur = $this->sub_get_debitur ( $base, 'json' );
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
	/** END API FUNCTION  */
}

?>
