<?php

/***************************************************************************
  _____                                 _ _ _         _    ____ ___ 
 |_   _|__ _ __ __ _ _ __ ___   ___  __| (_) | __    / \  |  _ \_ _|
   | |/ _ \ '__/ _` | '_ ` _ \ / _ \/ _` | | |/ /   / _ \ | |_) | | 
   | |  __/ | | (_| | | | | | |  __/ (_| | |   <   / ___ \|  __/| | 
   |_|\___|_|  \__,_|_| |_| |_|\___|\__,_|_|_|\_\ /_/   \_\_|  |___|
                                                                    
 ***************************************************************************
 * function (api/webservice) untuk kebutuhan proses online registration
 */
loadClass('dateparse');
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

	function authorization_mapping($base){
		if(!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])){
			list($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) = explode(':' , base64_decode(substr($_SERVER['REDIRECT_HTTP_AUTHORIZATION'], 6)));
		}
		else if(!empty($_SERVER['HTTP_AUTHORIZATION'])){
			list($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) = explode(':' , base64_decode(substr($_SERVER['HTTP_AUTHORIZATION'], 6)));
		}
		else if(function_exists(getallheaders)){
			$headers = getallheaders();
			list($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) = explode(':' , base64_decode(substr($headers["Authorization"], 6)));
		}
		else{
			$_SERVER['PHP_AUTH_USER'] 	= '';
			$_SERVER['PHP_AUTH_PW'] 	= '';
		}

		return array(
			'user' 	=> $_SERVER['PHP_AUTH_USER'],
			'pass'	=> $_SERVER['PHP_AUTH_PW']
		);
	}

	/**
	 * function untuk cek authorization api
	 *
	 * @param object $base template tera
	 * @param string $return_type tipe pengembalian yang diinginkan
	 * @return boolean $no_auth callback data hasil pengecekan authorization
	 */
	function check_authorization($base, $return_type) {
        $auth = $this->authorization_mapping($base);

		$req_secret_user 	= $auth['user'];
		$req_secret_pass 	= $auth['pass'];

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
	 * function untuk cek authorization api
	 * 
	 * @param object $base template tera
	 * @param string $return_type tipe pengembalian yang diinginkan
	 * @return boolean $no_auth callback data hasil pengecekan authorization
	 */
	function check_authorization_hide($base, $return_type) {

		// list($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) = explode(':' , base64_decode(substr($_SERVER['REDIRECT_HTTP_AUTHORIZATION'], 6)));
		$headers = getallheaders();
		list($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) = explode(':' , base64_decode(substr($headers["Authorization"], 6)));

		$req_secret_user 	= $_SERVER['PHP_AUTH_USER'];
		$req_secret_pass 	= $_SERVER['PHP_AUTH_PW'];

		#$req_secret_user 	= $this->get_header_server('HTTP_PHP_AUTH_USER');
		#$req_secret_pass 	= $this->get_header_server('HTTP_PHP_AUTH_PW');
		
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
		// $base->db->deubg = true;
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'json');
		}
		// dibuat false karena ada condisi khusus
		//$check_auth = false;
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
				$base->db->debug = true;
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
	// add man
	function func_get_romid_by_reg($base, $no_reg, $jenis) {
		// $base->db->debug = true;
		$romid_list = [];
		$file_list = [];

		if ($jenis == 'rad') {
			$sql = "SELECT rom.romid, rs.jenis_periksa, rom.tgl_konfirm AS tgl_pemeriksaan
					FROM radiologi_order_mst rom
					JOIN regpatient r ON rom.regpid = r.regpid
					JOIN radiologi_order ro ON ro.romid = rom.romid
					INNER JOIN radiologi_setup rs ON ro.rsid = rs.rsid
					WHERE r.no_reg = '$no_reg'";
		} else if ($jenis == 'resume') {
			$sql = "select a.create_time,  b.no_reg, a.adlid, a.alid, b.no_reg || '_' || a.adlid || '.pdf' AS nama_file
				from askep_data_list a 
				JOIN regpatient b ON a.regpid = b.regpid
				where b.no_reg = '$no_reg' and a.alid IN (880, 883, 903, 904)";
		// FT-247508-TC105034-Ticket_IT_Corp_-_Endoscopy[AI] START
		// cathlab & endoskopi: sumber data sama dgn tab Cathlab/Endoskopi di patient/ot_labor_record (or_order per or_sub_jenis)
		} else if ($jenis == 'cathlab') {
			// romid = radiologi_order_mst (source cathlab) yg di-bridge dari or_order
			$sql = "SELECT ro.romid, a.ooid, a.tgl_operasi, string_agg(DISTINCT ot.tdkname, ', ') AS nama_tindakan
				FROM or_order a
				JOIN or_sub_jenis osj ON osj.osjid = a.osjid AND osj.code = 'CL'
				JOIN regpatient r ON r.regpid = a.regpid
				JOIN radiologi_order_mst ro ON ro.no_photo = a.ooid AND ro.source = 'cathlab'
				LEFT JOIN or_order_rencana_tdk ort ON ort.ooid = a.ooid
				LEFT JOIN or_tindakan ot ON ot.otdkid = ort.otdkid
				WHERE r.no_reg = '$no_reg'
				GROUP BY ro.romid, a.ooid, a.tgl_operasi
				ORDER BY a.ooid";
		} else if ($jenis == 'endoskopi' or $jenis == 'endoscopy') {
			// endoskopi tdk di-bridge ke radiologi_order_mst; romid = 'E' + ooid (6 digit), hanya order yg punya tindakan PACS/ekspertise
			$sql = "SELECT a.ooid, a.tgl_operasi, string_agg(DISTINCT ot.tdkname, ', ') AS nama_tindakan
				FROM or_order a
				JOIN or_sub_jenis osj ON osj.osjid = a.osjid AND osj.code = 'Endoscopy'
				JOIN regpatient r ON r.regpid = a.regpid
				JOIN or_order_rencana_tdk ort ON ort.ooid = a.ooid
				JOIN or_tindakan ot ON ot.otdkid = ort.otdkid
				WHERE r.no_reg = '$no_reg'
				GROUP BY a.ooid, a.tgl_operasi
				HAVING bool_or(ot.is_pacs = 't') OR bool_or(ot.is_ekspertise = 't')
				ORDER BY a.ooid";
		// FT-247508-TC105034-Ticket_IT_Corp_-_Endoscopy[AI] END
		} else {
			
			// updatq query lab
			$sql = "SELECT 
  					loc.locid AS romid,
  					to_char(
    					MAX(loc.order_date),
    					'YYYY-MM-DD HH24:MI:SS'
 	 			) AS tgl_pemeriksaan
				FROM laboratory_order_chem loc
				JOIN laboratory_order_chem_detail locd ON loc.locid = locd.locid
				JOIN regpatient r ON loc.regpid = r.regpid 
				WHERE r.no_reg = '$no_reg'
  				AND loc.is_pa = true
				GROUP BY loc.locid

				UNION ALL

				SELECT 
  					loc.locid AS romid, 
  					to_char(
    					MAX(to_timestamp(b.specimen_dt, 'YYYYMMDDHH24MISS')), 
    					'YYYY-MM-DD HH24:MI:SS'
  				) AS tgl_pemeriksaan 
				FROM laboratory_order_chem loc 
				JOIN laboratory_bridging_order_chem a 
  				ON a.ono ~ '^[0-9]+$' 
  				AND loc.locid = a.ono::int 
				JOIN laboratory_bridging_order_chem_detail b 
  				ON a.ono = b.ono 
				JOIN regpatient r 
  				ON loc.regpid = r.regpid 
				WHERE r.no_reg = '$no_reg' 
  				AND (loc.is_pa IS DISTINCT FROM TRUE)
				GROUP BY loc.locid;";
			// update query lab

		}

		$dp = new dateparse;
		$rs = $base->dbQuery($sql);

		if ($jenis == 'rad') {
			while (!$rs->EOF) {
				$romid = $rs->fields['romid'];

				$path = $base->kcfg['basedir'].'hasil_penunjang/';
				$filename = $path . "RAD_" . $no_reg . "_" . $romid . ".pdf";
				$file_list[] = $filename;

				if (file_exists($filename)) {
					
					$romid_list[] = [
						'romid' => $this->get_admit_key($rs->fields['romid']),
						'nama_pemeriksaan' => $rs->fields['jenis_periksa'],
						'tgl_pemeriksaan' => $rs->fields['tgl_pemeriksaan']
												? date('Y-m-d', strtotime($rs->fields['tgl_pemeriksaan']))
												: ' '
						];

				}
				$rs->MoveNext();
			}
		} else if ($jenis == 'resume') {
                        while (!$rs->EOF) {
                                $path = $base->kcfg['basedir'].'hasil_penunjang/resume/';
                                $filename = $path . $rs->fields['nama_file'];
                                $file_list[] = $filename;

                                if (file_exists($filename)) {

                                        $romid_list[] = [
                                                'romid' => $rs->fields['nama_file'],
                                                'nama_pemeriksaan' => 'resume_medis',
                                                'tgl_pemeriksaan' => $rs->fields['create_time']
                                                                                                ? date('Y-m-d', strtotime($rs->fields['create_time']))
                                                                                                : ' '
                                                ];

                                }
                                $rs->MoveNext();
                        }
		// FT-247508-TC105034-Ticket_IT_Corp_-_Endoscopy[AI] START
		} else if ($jenis == 'cathlab' or $jenis == 'endoskopi' or $jenis == 'endoscopy') {
			while (!$rs->EOF) {
				if ($jenis == 'cathlab') {
					$romid = $this->get_admit_key($rs->fields['romid']);
				} else {
					$romid = 'E' . $this->get_admit_key($rs->fields['ooid']);
				}

				$romid_list[] = [
					'romid' => $romid,
					'nama_pemeriksaan' => $rs->fields['nama_tindakan'],
					'tgl_pemeriksaan' => $rs->fields['tgl_operasi']
											? date('Y-m-d', strtotime($rs->fields['tgl_operasi']))
											: ' '
				];
				$rs->MoveNext();
			}
		// FT-247508-TC105034-Ticket_IT_Corp_-_Endoscopy[AI] END
		} else {
			while (!$rs->EOF) {
				$romid = $rs->fields['romid'];
				//$path = $base->kcfg['basedir'].'hasil_penunjang/';
				$path_baru = $base->kcfg['basedir'].'hasil_penunjang/lab/';
				//$filename = $path . "LAB_" . $no_reg . "_" . $romid . ".pdf";
				$filename_baru = $path_baru . $romid . ".pdf";
				$file_list[] = $filename_baru;

				//echo $filename_baru;

				if (file_exists($filename_baru)) {
					$romid_list[] = [
						'romid' => $romid,
						'tgl_pemeriksaan' => $rs->fields['tgl_pemeriksaan']
					];
				}
				$rs->MoveNext();
			}
		}

		// echo "<pre>";
		// print_r($file_list);
		// echo "</pre>";

		if (count($romid_list) > 0) {
			$data = [
				'rsid' => 216,
				'success' => true,
				'message' => 'Data ditemukan',
				'data' => $romid_list
			];
		} else {
			$data = [
				'rsid' => 216,
				'success' => false,
				'message' => 'Data tidak ditemukan',
				'data' => []
			];
		}

		return $data;
	}

	// end man


	function sub_get_romid_by_reg($base, $passing_return = NULL){
		//$base->db->debug = true; 
	  	
	   if($passing_return != '') {
	      $return_type = $passing_return;
	   } else {
	      $return_type = $this->get_var('return_type', 'json');
	   }

		$check_auth = $this->check_authorization($base, $return_type);
		//$check_auth = false;
	   if($check_auth == false) {
	     $no_reg = $this->get_var('no_reg');
	     $jenis  = strtolower($this->get_var('jenis'));
	
	     if(empty($no_reg) or empty($jenis)) {
	    	die('empty parameter');
	     }
	     
	     $data = $this->func_get_romid_by_reg($base, $no_reg, $jenis);

	     if($return_type == 'xml') {
	       header('Content-Type: text/xml');
	       $data = $this->set_data_xml_array($data);
	     }else{
	     	header('Content-Type: application/json');
		$data = json_encode($data);
	     } 
	   }
	   if($passing_return != '') {
	     return $data;
	   }else{
	     die($data);
	   }
	}

	function sub_get_soap($base, $passing_return = NULL) {
		$base->db->deubg = true;
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'xml');
		}
		$check_auth = false;
		//$check_auth = $this->check_authorization($base, $return_type);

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
			die($data);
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
		$base->db->debug = true;
                if($passing_return != '') {
                        $return_type = $passing_return;
                } else {
                        $return_type = $this->get_var('return_type', 'xml');
                }
                $check_auth = $this->check_authorization($base, $return_type);

                if($check_auth == false) {
                        $dsid = $this->get_var('dsid');
                        $kode_dokter = $this->get_var('kode_dokter');
                        $nama_dokter = $this->get_var('dokter');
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

                        if($nama_dokter != "") {
                                // $w_kode_dr = " AND a.pid='".$kode_dokter."'";
                                $w_kode_dr = " AND (UPPER(p.name_real) LIKE '%".$nama_dokter."%')";
                        }

                        if($kode_dokter != "") {
                        	$w_pid = " AND p.pid = '{$kode_dokter}'";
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
                                                                        WHERE e.is_discharged='f' {$w_dsid}{$w_kode_dr}{$w_kode_kl}{$w_hari}{$w_pid}
                                                                        AND ds.pid NOT IN (SELECT du.pid FROM doctor_unschedule du WHERE du.pid=ds.pid
                                                                        AND date(du.akhir) = date(now()))
                                                                        AND d.did NOT IN (384,374,323,376,377,378,375,29,66,67,18,304,311,303,308,309,340,310,307,306,302,54)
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
				$w_id = "AND a.pid={$id}";
			}


				$sql = "SELECT 
 a.date_birth, a.pid AS kode_dokter, a.name_real as doctor_name, a.contact_mobile_nr as phone_number, b.npwp, (CASE WHEN b.is_discharged IS TRUE THEN 0 ELSE 1 END) as is_active, b.sip, d.name_short as department
FROM person a
LEFT JOIN emp b ON (b.pid = a.pid) 
LEFT JOIN doctor_dept c ON (c.empid = b.empid)
LEFT JOIN department d ON (d.did = c.did)
WHERE is_doctor is TRUE {$w_id}";
				$rs = $base->dbQuery($sql);

				$param = array('kode_dokter','doctor_name', 'phone_number', 'npwp', 'is_active', 'sip', 'department');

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
		--            ORDER BY a.urutan
			";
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

	function sub_get_department_data($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'json');
		}

		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {	

		}
	}

	/** END API FUNCTION  */

	function sub_getKunjunganByPid($base)
	{
		$check_auth = $this->check_authorization($base, $return_type);

		if( $check_auth == false )
		{
			$return_type 	= $this->get_var('return_type', 'json');
			$pid 					= intval($this->get_var('pid'));
			$page 				= intval($this->get_var('page', 1));
			$limit 				= intval($this->get_var('limit', 10));
			$start 				= ($page-1) * $limit;

			if ( !$pid ) die('parameter pid kosong');

			$sql = "SELECT * from 
							(
								(SELECT a.peid, a.regpid, b.no_reg, a.did, c.name_short as dept, d.name_real as dokter, e.weekday,
												(COALESCE(LPAD(e.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(e.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(e.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(e.end_minute::VARCHAR,2,'0'))) as jadwal,
												b.reg_date ,b.discharge_date ,a.ifirm_id,a.tgl_janji,'t' as aktif,a.asal_booking,a.is_tidak_verifikasi,a.alasan_tidak_diverifikasi,a.cancel_from,'f' as is_paid,a.checkin_from,a.is_verif_penjamin,f.rcid,a.alasan
								from perjanjian a
								left join regpatient b on b.peid = a.peid
								left join department c on c.did = a.did
								left join person d on d.pid = a.doctor_id
								left join doctor_schedule e on e.dsid  = a.dsid
								LEFT JOIN regcancel f ON f.regpid = a.regpid
								where a.pid = $pid )
								union all
								(SELECT a.peid, a.regpid, b.no_reg, a.did, c.name_short as dept, d.name_real as dokter, e.weekday,
												(COALESCE(LPAD(e.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(e.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(e.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(e.end_minute::VARCHAR,2,'0'))) as jadwal,
												b.reg_date ,b.discharge_date ,a.ifirm_id,a.tgl_janji,(case when a.regpid is not null then 't' when b.is_discharged is true then 'f' else 'f' end) as aktif,a.asal_booking,a.is_tidak_verifikasi,a.alasan_tidak_diverifikasi,a.cancel_from,
												(CASE WHEN count(f.bpid) > 0 THEN 't' else 'f' end) as is_paid,a.checkin_from,a.is_verif_penjamin,g.rcid,a.alasan
								from perjanjian_for_backup a
								left join regpatient b on b.peid = a.peid
								left join department c on c.did = a.did
								left join person d on d.pid = a.doctor_id
								left join doctor_schedule e on e.dsid  = a.dsid
								left join bill_patient f on (a.regpid = f.regpid and f.is_closed is true)
								left join regcancel g ON g.regpid = a.regpid
								where a.pid = $pid
								group by a.peid, a.regpid, b.no_reg, a.did, c.name_short, d.name_real,e.weekday,b.reg_date ,b.discharge_date ,a.ifirm_id,a.tgl_janji,e.start_hour,e.start_minute
								,e.end_hour,e.end_minute,b.asal_booking,a.checkin_from,b.is_discharged,g.rcid)
							) x
							ORDER BY x.tgl_janji DESC
							OFFSET $start
							LIMIT $limit";
			$rs = $base->dbQuery($sql);
			
			if( $rs->EOF )
			{
				$data = array (
					"success" => 0,
					"message" => "Tidak ada data kunjungan",
				);
			}
			else
			{
				$data = array();
				$data['success'] = 1;
				$datas = array();

				$ifirmBpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

				while ( !$rs->EOF )
				{
					$jenisPasien = 'Umum';

					if ( $rs->fields['ifirm_id'] )
					{
						if ( in_array($rs->fields['ifirm_id'], explode(',', $ifirmBpjs)) ) $jenisPasien = 'BPJS';
						else $jenisPasien = 'Asuransi';
					}

					if($rs->fields['weekday'] == 0) {
						$hari = "Minggu";
					}elseif ($rs->fields['weekday'] == 1) {
						$hari = "Senin";
					}elseif ($rs->fields['weekday'] == 2) {
						$hari = "Selasa";
					}elseif ($rs->fields['weekday'] == 3) {
						$hari = "Rabu";
					}elseif ($rs->fields['weekday'] == 4) {
						$hari = "Kamis";
					}elseif ($rs->fields['weekday'] == 5) {
						$hari = "Jumat";
					}elseif ($rs->fields['weekday'] == 6) {
						$hari = "Sabtu";
					}

					$status = 'Aktif';
					if ((date('Y-m-d') > date('Y-m-d',strtotime($rs->fields['tgl_janji']))) && ($rs->fields['regpid'] == '' || $rs->fields['regpid'] == null)) {
						$status = 'Non Aktif';
					}

					if ($rs->fields['aktif'] == 'f' && ($rs->fields['regpid'] == '' || $rs->fields['regpid'] == null) ) {
						$status = 'Non Aktif';
					}
					
					if($rs->fields['aktif'] == 't' && ($rs->fields['regpid'] == '' || $rs->fields['regpid'] == null)){
						$kode = '0';
						$ket = 'MENUNGGU KONFIRMASI KEDATANGAN/CHECKIN';
					}

					if ($rs->fields['aktif'] == 't' && ($rs->fields['regpid'] == '' || $rs->fields['regpid'] == null) && $rs->fields['ifirm_id']) {
						if ($rs->fields['is_verif_penjamin'] == 't') {
							$kode = '0';
							$ket = 'MENUNGGU KONFIRMASI KEDATANGAN/CHECKIN';		
						}else{
							$kode = '0.1';
							$ket = 'MENUNGGU VERIFIKASI DATA ASURANSI';
						}
					}

					if($rs->fields['aktif'] == 't' && $rs->fields['regpid']){
						$kode = '1';
						$ket = 'MENUNGGU ANTRIAN PANGGIL';
					}
					// elseif($rs->fields['aktif'] == 't' && $rs->fields['asal_booking'] == 'kiosk'){
					// 	$kode = '1.1';
					// 	$ket = 'checkin kiosk';
					// }elseif($rs->fields['aktif'] == 't' && ($rs->fields['asal_booking'] == '' || $rs->fields['asal_booking'] == null)){
					// 	$kode = '1.2';
					// 	$ket = 'checkin teramedik';
					// }elseif($rs->fields['aktif'] == 't' && ($rs->fields['asal_booking'] == 'mobile' && $rs->fields['checkin_from'] == 'mobile')){
					// 	$kode = '1.3';
					// 	$ket = 'online checkin';
					// }else{
					// 	$kode = '1.2';
					// 	$ket = 'checkin teramedik';
					// }

					if ($rs->fields['rcid']) {
						if ($rs->fields['cancel_from'] == 'mobile') {
							$kode = '2';
							$ket = 'DIBATALKAN PASIEN : '.$rs->fields['alasan'];	
						}elseif ($rs->fields['cancel_from'] == 'teramedik') {
							$kode = '2.1';
							$ket = 'DIBATALKAN PETUGAS';	
						}else{
							$kode = '2.1';
							$ket = 'DIBATALKAN PETUGAS';	
						}
					}else{
						if ($rs->fields['cancel_from'] == 'mobile') {
							$kode = '2';
							$ket = 'DIBATALKAN PASIEN : '.$rs->fields['alasan'];	
						}elseif ($rs->fields['cancel_from'] == 'teramedik') {
							$kode = '2.1';
							$ket = 'DIBATALKAN PETUGAS';	
						}
					}


					// if($rs->fields['is_tidak_verifikasi'] == true && $rs->fields['pid'] != 0 && $rs->fields['ifirm_id'] == 0) {
					// 	$kode = '3.1';
					// 	$ket = $rs->fields['alasan_tidak_diverifikasi'];
					// }elseif($rs->fields['is_tidak_verifikasi'] == true && $rs->fields['pid'] == 0 && $rs->fields['ifirm_id'] == 0) {
					// 	$kode = '3.2';
					// 	$ket = $rs->fields['alasan_tidak_diverifikasi'];
					// }else
					if($rs->fields['is_tidak_verifikasi'] == true && $rs->fields['pid'] == 0) {
						$kode = '3';
						$ket = 'VERIFIKASI PASIEN DITOLAK : '.$rs->fields['alasan_tidak_diverifikasi'];
					}

					if($rs->fields['is_tidak_verifikasi'] == true && $rs->fields['ifirm_id'] != 0) {
						$kode = '3.1';
						$ket = 'VERIFIKASI ASURANSI DITOLAK : '.$rs->fields['alasan_tidak_diverifikasi'];
					}

					if ($rs->fields['discharge_date'] != null && $rs->fields['discharge_date'] != '') {
						$kode = '4';
						$ket = 'SELESAI';		
						// if ($rs->fields['is_paid'] == 'f') {
						// 	$kode = '4';
						// 	$ket = 'Menunggu bayar';		
						// }else{
						// 	$kode = '4.1';
						// 	$ket = 'Sudah bayar';		
						// }
					}


					$datas[] = array(
						'peid'          	=> $rs->fields['peid'],
						'regpid'          => $rs->fields['regpid'],
						'no_reg'          => $rs->fields['no_reg'],
						'poli_id'         => $rs->fields['did'],
						'poliklinik'      => $rs->fields['dept'],
						'dokter'          => $rs->fields['dokter'],
						'jadwal_dokter'   => $hari.", ".date('Y-m-d',strtotime($rs->fields['tgl_janji'])),
						'jam_praktek'     => $rs->fields['jadwal'],
						'tgl_janji'  			=> $rs->fields['tgl_janji'],
						'tgl_registrasi'  => $rs->fields['reg_date'] == '' ? '' : date('Y-m-d H:i',strtotime($rs->fields['reg_date'])),
						'tgl_pulang'      => $rs->fields['discharge_date'] == '' ? '' : date('Y-m-d H:i',strtotime($rs->fields['discharge_date'])),
						'asal_pendaftaran' => $rs->fields['asal_booking'],
						'jenis_pasien'    => $jenisPasien,
						'status'    			=> $status,
						'status_ket'    	=> $kode,
						'ket'    					=> ucwords($ket),
					);

					$rs->moveNext();
				}
				$data['data'] = $datas;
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

			if( $passing_return != '' )
			{
				return $data;
			}
			else
			{
				die($data);
			}
		}
		else
		{
			die('unauthorized');
		}
	}

	function sub_getRekamMedisByRegpid($base)
	{
		$check_auth = $this->check_authorization($base, $return_type);

		if( $check_auth == false )
		{
			$return_type 	= $this->get_var('return_type', 'json');
			$regpid 			= intval($this->get_var('regpid'));
			$page 				= intval($this->get_var('page', 1));
			$limit 				= intval($this->get_var('limit', 10));
			$start 				= ($page-1) * $limit;

			if ( !$regpid ) die('parameter id kosong');

			$ret = array();

			/* start ICD */
			$sqlIcd = "SELECT a.icdid as id, b.kode, b.nama, a.is_utama, a.create_time
							FROM patient_icd a, icd10 b
							WHERE b.icdid = a.icdid AND a.regpid = $regpid
							ORDER BY b.kode
							OFFSET $start
							LIMIT $limit";
			$rsIcd = $base->dbQuery($sqlIcd);
			
			if( $rsIcd->EOF )
			{
				$data = array (
					"success" => 0,
					"data" 		=> [],
				);
			}
			else
			{
				$data = array();
				$data['success'] = 1;
				$datas = array();
				while ( !$rsIcd->EOF )
				{
					$datas[] = array(
						'id'     		  => $rsIcd->fields['id'],
						'icd'     		=> $rsIcd->fields['kode'] .' - '.$rsIcd->fields['nama'],
						'status'      => $rsIcd->fields['is_utama'] == 't' ? 'Utama' : 'Tambahan',
						'tgl_input'   => date('d F Y H:i', strtotime($rsIcd->fields['create_time'])),
					);

					$rsIcd->moveNext();
				}
				$data['data'] = $datas;
			}

			$ret['icd'] = $data;
			/* end ICD */

			/* start RESEP */
			$sqlResep = "SELECT a.no_resep, a.tgl_resep, a.nama_user as dokter_input, a.kode_trans as id_resep
									 FROM transaksi_daily a
									 WHERE noreg = $regpid
									 ORDER BY a.tgl_resep DESC
									 OFFSET $start
									 LIMIT $limit";
			$rsResep = $base->dbQuery($sqlResep);
			
			if( $rsResep->EOF )
			{
				$data = array (
					"success" => 0,
					"data" 		=> [],
				);
			}
			else
			{
				$data = array();
				$data['success'] = 1;
				$datas = array();
				while ( !$rsResep->EOF )
				{
					$datas[] = array(
						'id_resep' 	=> $rsResep->fields['id_resep'],
						'no_resep' 	=> $rsResep->fields['no_resep'],
						'tgl_resep' => date('d F Y H:i', strtotime($rsResep->fields['tgl_resep'])),
						'dokter'   	=> $rsResep->fields['dokter_input'],
					);

					$rsResep->moveNext();
				}
				$data['data'] = $datas;
			}

			$ret['resep'] = $data;
			/* end RESEP */

			/* start LAB */
			$sqlLab = "SELECT a.create_time as tgl_order, a.locid as id_order, lh.no_lab, a.is_finished, 'LAB #' || a.locid as nama_order
									 FROM laboratory_order_chem a
									 	LEFT JOIN lab_hasil lh ON lh.no_kunjungan::integer = a.locid
									 WHERE a.regpid = $regpid AND a.is_valid IS TRUE
									 ORDER BY a.order_date DESC
									 OFFSET $start
									 LIMIT $limit";
			$rsLab = $base->dbQuery($sqlLab);
			
			if( $rsLab->EOF )
			{
				$data = array (
					"success" => 0,
					"data" 		=> [],
				);
			}
			else
			{
				$data = array();
				$data['success'] = 1;
				$datas = array();

				$modeBridging = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'sysmex_mode'");
				$printHasilBridging = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'print_hasil_lis'");

				while ( !$rsLab->EOF )
				{
					$status = 'Menunggu Hasil';

					if ( $modeBridging == 't' && $printHasilBridging == 't' )
					{
						if ( $rsLab->fields['no_lab'] ) $status = 'Sudah ada hasil';
					}
					else if ( $rsLab->fields['is_finished'] == 't' )
					{
						$status = 'Sudah ada hasil';
					}

					$datas[] = array(
						'id_order' 		=> $rsLab->fields['id_order'],
						'nama_order' 	=> $rsLab->fields['nama_order'],
						'tgl_order' 	=> date('d F Y H:i', strtotime($rsLab->fields['tgl_order'])),
						'status' 			=> $status,
					);

					$rsLab->moveNext();
				}
				$data['data'] = $datas;
			}

			$ret['lab'] = $data;
			/* end LAB */

			/* start RAD */
			$sqlRad = "SELECT a.tgl_order, a.romid as id_order, a.tgl_selesai, 'RAD #' || a.romid as nama_order
									 FROM radiologi_order_mst a
									 WHERE a.regpid = $regpid AND a.is_valid IS TRUE
									 ORDER BY a.tgl_order DESC
									 OFFSET $start
									 LIMIT $limit";
			$rsRad = $base->dbQuery($sqlRad);
			
			if( $rsRad->EOF )
			{
				$data = array (
					"success" => 0,
					"data" 		=> [],
				);
			}
			else
			{
				$data = array();
				$data['success'] = 1;
				$datas = array();

				while ( !$rsRad->EOF )
				{
					$datas[] = array(
						'id_order' 		=> $rsRad->fields['id_order'],
						'nama_order' 	=> $rsRad->fields['nama_order'],
						'tgl_order' 	=> date('d F Y H:i', strtotime($rsRad->fields['tgl_order'])),
						'status' 			=> $rsRad->fields['tgl_selesai'] ? 'Sudah ada hasil' : 'Menunggu Hasil',
					);

					$rsRad->moveNext();
				}
				$data['data'] = $datas;
			}

			$ret['rad'] = $data;
			/* end RAD */

			/* start BILLING */
			$cekIfirm = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");

			if ( $cekIfirm)
			{
				$sqlBill = " SELECT (a.total_amount - COALESCE(b.amount, 0)) AS tagihan_pasien
											FROM bill_patient a
											LEFT JOIN (SELECT bpid, SUM(amount) AS amount
												FROM bill_patient_payment
											    WHERE pay_type IN (3, 4)
											    GROUP BY bpid) b ON a.bpid = b.bpid
											WHERE a.regpid = $regpid";
				$sqlBill = "SELECT SUM(sb.tagihan_pasien) as total_bill FROM ($sqlBill) sb";
			}
			else
			{
				$sqlBill = " SELECT b.amount AS tagihan_pasien
											FROM bill_patient a
											JOIN (SELECT bpid, SUM(amount) AS amount
												FROM bill_patient_payment
											    WHERE pay_type NOT IN (3, 4)
											    GROUP BY bpid) b ON a.bpid = b.bpid
											WHERE a.regpid = $regpid";
				$sqlBill = "SELECT SUM(sb.tagihan_pasien) as total_bill FROM ($sqlBill) sb";
			}

			$rsBill = $base->dbQuery($sqlBill);
			
			if( $rsBill->EOF )
			{
				$data = array (
					"success" => 0,
					"data" 		=> [],
				);
			}
			else
			{
				$data = array();
				$data['success'] = 1;
				$data['data']['total'] = $this->format_money($base,$rsBill->fields['total_bill']);
			}

			$ret['bill'] = $data;
			/* end BILLING */

			if($return_type == 'xml')
			{
				header('Content-Type: text/xml');
				$ret = $this->set_data_xml_array($ret);
			}
			else
			{
				header('Content-Type: application/json');
				$ret = json_encode($ret);
			}

			if( $passing_return != '' )
			{
				return $ret;
			}
			else
			{
				die($ret);
			}
		}
		else
		{
			die('unauthorized');
		}
	}

	function sub_getIcdByRegpid($base)
	{
		$check_auth = $this->check_authorization($base, $return_type);

		if( $check_auth == false )
		{
			$return_type 	= $this->get_var('return_type', 'json');
			$regpid 			= intval($this->get_var('regpid'));
			$page 				= intval($this->get_var('page', 1));
			$limit 				= intval($this->get_var('limit', 10));
			$start 				= ($page-1) * $limit;

			if ( !$regpid ) die('parameter regpid kosong');

			$sql = "SELECT a.icdid as id, b.kode, b.nama, a.is_utama, TO_CHAR(a.create_time, 'DD Month YYYY HH24:MI') as tgl_input
							FROM patient_icd a, icd10 b
							WHERE b.icdid = a.icdid AND a.regpid = $regpid
							ORDER BY b.kode
							OFFSET $start
							LIMIT $limit";
			$rs = $base->dbQuery($sql);
			
			if( $rs->EOF )
			{
				$data = array (
					"success" => 0,
					"message" => "Tidak ada data ICD",
				);
			}
			else
			{
				$data = array();
				$data['success'] = 1;
				$datas = array();
				while ( !$rs->EOF )
				{
					$datas[] = array(
						'id'     		  => $rs->fields['id'],
						'icd'     		=> $rs->fields['kode'] .' - '.$rs->fields['nama'],
						'status'      => $rs->fields['is_utama'] == 't' ? 'Utama' : 'Tambahan',
						'tgl_input'   => $rs->fields['tgl_input'],
					);

					$rs->moveNext();
				}
				$data['data'] = $datas;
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

			if( $passing_return != '' )
			{
				return $data;
			}
			else
			{
				die($data);
			}
		}
		else
		{
			die('unauthorized');
		}
	}

	function sub_getResepById($base)
	{
		$check_auth = $this->check_authorization($base, $return_type);

		if( $check_auth == false )
		{

			$data = array();
			$kodeTrans = intval($this->get_var('id_resep'));

			if ( !$kodeTrans ) die('parameter id kosong');

			/* start resep dokter */
			$sql = "SELECT
								a.no_resep, a.tgl_resep
								, b.nama_barang as obat
								, (CASE WHEN c.sdesc IS NOT NULL THEN UPPER(c.sdesc) ELSE b.signa END) ||' '|| UPPER(b.satuan_dosis) as signa
								, b.banyak, UPPER(b.kode_satuan) as kode_satuan
								, a.resep_manual, a.nama_user as dokter_input, a.kode_trans as id_resep
							FROM transaksi_daily a
								LEFT JOIN transaksi_daily_d b ON b.kode_trans = a.kode_trans
								LEFT JOIN signa c ON c.scode = b.signa AND c.type = 1
							WHERE a.kode_trans = $kodeTrans";
			$rs = $base->dbQuery($sql);
			
			if( $rs->EOF )
			{
				$data = array (
					"success" => 0,
					"data" 		=> [],
				);
			}
			else
			{
				$data['success'] = 1;
				$datas = array();
				while ( !$rs->EOF )
				{
					$datas[] = array(
						'tgl_resep'     => date('d F Y H:i', strtotime($rs->fields['tgl_resep'])),
						'obat'          => $rs->fields['obat'],
						// 'signa'         => $rs->fields['signa'],
						'signa'         => '',
						'jumlah_obat'   => intval($rs->fields['banyak']) .' '. $rs->fields['kode_satuan'],
						'resep_manual'  => $rs->fields['resep_manual'],
						'dokter_input'  => $rs->fields['dokter_input'],
					);

					$rs->moveNext();
				}
				$data['data']['resep_dokter'] = $datas;
			}
			/* end resep dokter */

			/* start resep farmasi */
			$sql = "SELECT
								a.no_resep, a.tanggal as tgl_resep
								, b.nama_barang as obat
								, (CASE WHEN c.sdesc IS NOT NULL THEN UPPER(c.sdesc) ELSE b.signa END) ||' '|| UPPER(b.satuan_pakai) as signa
								, b.banyak, UPPER(b.kode_satuan) as kode_satuan
								, a.kode_trans as id_resep
							FROM transaksi a
								LEFT JOIN transaksi_d b ON b.kode_trans = a.kode_trans
								LEFT JOIN signa c ON c.scode = b.signa AND c.type = 1
							WHERE a.kode_trans_daily = $kodeTrans";
			$rs = $base->dbQuery($sql);
			
			if( $rs->EOF )
			{
				$data = array (
					"success" => 0,
					"data" 		=> [],
				);
			}
			else
			{
				$data['success'] = 1;
				$datas = array();
				while ( !$rs->EOF )
				{

					$obat = explode('-',$rs->fields['obat']);

					$datas[] = array(
						'tgl_resep'     => date('d F Y H:i', strtotime($rs->fields['tgl_resep'])),
						'obat'          => count($obat) > 1 ? $obat[1] : $obat[0],
						'signa'         => $rs->fields['signa'],
						'jumlah_obat'   => intval($rs->fields['banyak']) .' '. $rs->fields['kode_satuan'],
						'resep_manual'  => '',
						'dokter_input'  => '',
					);

					$rs->moveNext();
				}
				$data['data']['resep_farmasi'] = $datas;
			}
			/* end resep farmasi */

			header('Content-Type: application/json');
			$data = json_encode($data);
			die($data);

		}
		else
		{
			die("unauthorized");
		}
	}

	function sub_getResepByRegpid($base)
	{
		$check_auth = $this->check_authorization($base, $return_type);

		if( $check_auth == false )
		{
			$return_type 	= $this->get_var('return_type', 'json');
			$regpid 			= intval($this->get_var('regpid'));
			$page 				= intval($this->get_var('page', 1));
			$limit 				= intval($this->get_var('limit', 10));
			$start 				= ($page-1) * $limit;

			if ( !$regpid ) die('parameter regpid kosong');

			$sql = "SELECT
								a.no_resep, TO_CHAR(a.tgl_resep, 'DD Month YYYY HH24:MI') as tgl_resep
								, b.nama_barang as obat
								, UPPER(c.sdesc) ||' '|| UPPER(b.satuan_dosis) as signa
								, b.banyak, UPPER(b.kode_satuan) as kode_satuan
								, a.resep_manual, a.nama_user as dokter_input, a.kode_trans as id_resep
							FROM transaksi_daily a
								LEFT JOIN transaksi_daily_d b ON b.kode_trans = a.kode_trans
								LEFT JOIN signa c ON c.scode = b.signa AND c.type = 1
							WHERE a.noreg = $regpid
							ORDER BY a.tgl_resep
							OFFSET $start
							LIMIT $limit";
			$rs = $base->dbQuery($sql);
			
			if( $rs->EOF )
			{
				$data = array (
					"success" => 0,
					"data"		=> []
				);
			}
			else
			{
				$data = array();
				$data['success'] = 1;
				$datas = array();
				while ( !$rs->EOF )
				{
					$datas[$rs->fields['no_resep']][] = array(
						'tgl_resep'     => $rs->fields['tgl_resep'],
						'obat'          => $rs->fields['obat'],
						'signa'         => $rs->fields['signa'],
						'jumlah_obat'   => intval($rs->fields['banyak']) .' '. $rs->fields['kode_satuan'],
						'resep_manual'  => $rs->fields['resep_manual'],
						'dokter_input'  => $rs->fields['dokter_input'],
					);

					$rs->moveNext();
				}
				$data['data'] = $datas;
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

			if( $passing_return != '' )
			{
				return $data;
			}
			else
			{
				die($data);
			}
		}
		else
		{
			die('unauthorized');
		}
	}

	function sub_convertPdf($base)
	{
		$check_auth = $this->check_authorization($base, $return_type);

		if( $check_auth == false )
		{
			$id 	= $this->get_var('id');
			$from = $this->get_var('from', 'mobile');
			$tipe = $this->get_var('tipe');
			$norm = $this->get_var('no_rm');
			$tgl 	= $this->get_var('tgl_lahir'); /* birth date */

			if ( !$tipe ) die(json_encode(array('success'=>0, 'message'=>'parameter tipe (lab / rad) tidak boleh kosong')));
			if ( !$id ) die(json_encode(array('success'=>0, 'message'=>'parameter id (id order) tidak boleh kosong')));

			if( $tipe == 'lab' )
			{
				$url = $base->kcfg['url']."print.php?mod=lis_noauth&from=".$from."&locid=".$id;
				$dir = $base->kcfg['basedir']."file_pdf/lab/";
				$data_pasien = $base->dbQuery("SELECT c.pid,c.date_birth
								FROM laboratory_order_chem a
								LEFT JOIN regpatient b ON b.regpid = a.regpid
								LEFT JOIN person c ON c.pid = b.pid
								WHERE a.locid = ".$id);
			}
			else if ( $tipe == 'rad' )
			{
				$url = $base->kcfg['url']."print.php?mod=ris_noauth&from=".$from."&romid=".$id;
				$dir = $base->kcfg['basedir']."file_pdf/rad/";
				$data_pasien = $base->dbQuery("SELECT c.pid,c.date_birth
								FROM radiologi_order_mst a
								LEFT JOIN regpatient b ON b.regpid = a.regpid
								LEFT JOIN person c ON c.pid = b.pid
								WHERE a.romid = ".$id);
			}

			$url = urldecode($url);

			$namafile = $id.".pdf";
			$filename = $dir.$namafile;
			$medrec 	= $data_pasien->fields['pid'];
			$dob 			= date('d-m-Y',strtotime($data_pasien->fields['date_birth']));
			$req_tgl 	= date('d-m-Y',strtotime($tgl));

			if( $norm != $medrec )
			{
				$dtJSON = array('success'=>0,'message'=>'Data Medis Pasien Tidak Ditemukan! Pastikan Nomor Rekam Medis Sudah Benar');
				die(json_encode($dtJSON));
			}

			if( $req_tgl != $dob )
			{
				$dtJSON = array('success'=>0,'message'=>'Data Medis Pasien Tidak Ditemukan! Pastikan Tanggal Lahir Sudah Benar');
				die(json_encode($dtJSON));
			}

			if ( file_exists($filename) )
			{
				@unlink($filename);
			}

			$curls = curl_init();
			$pass = date('dmY',strtotime($data_pasien->fields['date_birth']));
			$datas = array(
				'url' => $url,
				'filename' => $dir.$namafile,
				'password'=>$pass
			);

			$datas = stripslashes(json_encode($datas));
			curl_setopt($curls, CURLOPT_CUSTOMREQUEST, "POST");
			curl_setopt($curls, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($curls, CURLOPT_POSTFIELDS, $datas);
			curl_setopt($curls, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
			curl_setopt($curls, CURLOPT_URL, "http://localhost:9999");
			$results = curl_exec($curls);
			curl_close($curls);

			if ( file_exists($filename) )
			{
				$b64 = chunk_split(base64_encode(file_get_contents($filename)));
				$dtJSON = array('success'=>1,'filename'=>$namafile,'pdf_base64'=>$b64);
			}
			else
			{
				$dtJSON = array('success'=>0, 'message'=>'File pdf tidak ditemukan');
			}

			header('Content-Type: application/json');
			die(json_encode($dtJSON));
		}
	}

	function sub_getListRad($base)
  {
  	$check_auth = $this->check_authorization($base, $return_type);

		if( $check_auth == false )
		{
	    $rm     	= intval($this->get_var('no_rm'));
	    $tgl_lahir= $this->get_var('tgl_lahir');
	    $page     = $this->get_var('page', 1);
	    $offset   = (intval($page) - 1) * 10;

	    /* cek dulu data pasiennya berdasarkan no RM dan tgl lahir */
	    $cekPasien = $base->dbGetOne("SELECT name_real FROM person WHERE pid = $rm AND DATE(date_birth) = DATE('$tgl_lahir')");

	    if ( !$cekPasien )
	    {
	      die(json_encode(array('success' => 0, 'message' => 'Data pasien tidak ditemukan / validasi No RM & Tgl Lahir tidak berhasil')));
	    }

	    $q = "SELECT b.romid as id_order
		        , b.tgl_order
		       -- , b.tgl_selesai
		        , b.diag_klinik as catatan_order
		        , d.name_formal as dept
		        , (CASE WHEN b.tgl_selesai IS NOT NULL AND b.is_valid IS TRUE AND b.status is true
		                THEN 'Sudah ada hasil'
		            WHEN b.is_valid IS NOT TRUE
		                THEN 'Menunggu Konfirmasi'
		            ELSE
		                'Menunggu Hasil'
		            END) as status
		        , string_agg(rs.jenis_periksa,', ') as pemeriksaan
		        , 'rad' as jenis
		        , (CASE WHEN b.tgl_selesai IS NOT NULL AND b.is_valid IS TRUE
		                THEN b.tgl_selesai
		            ELSE
		                null
		            END) as tgl_selesai,
		        a.no_reg
		    FROM regpatient a, radiologi_order_mst b
		        JOIN radiologi_order rd ON rd.romid = b.romid
		        JOIN radiologi_setup rs ON rd.rsid = rs.rsid, department d
		    WHERE a.pid = $rm AND a.regpid = b.regpid AND d.did = a.current_dept_nr and b.is_valid = 't'
		    GROUP BY b.romid, b.tgl_order, b.tgl_selesai, b.diag_klinik, d.name_formal,a.no_reg
		    ORDER by b.tgl_order DESC 
		    LIMIT 10 
		    OFFSET $offset";
		  $base->dbsetMode(ADODB_FETCH_ASSOC);
		  $list = $base->dbQuery($q);

		  header('Content-Type: application/json');

		  if ( $list->EOF )
		  {
		    die(json_encode(array('success' => 0, 'message' => 'Tidak ada data order radiologi')));
		  }
		  else
		  {
		    $ret = array();
		    while( !$list->EOF )
		    {
		    	$list->fields['tgl_order'] = $list->fields['tgl_order'] ? date('d F Y H:i', strtotime($list->fields['tgl_order'])) : null;
		    	$list->fields['tgl_selesai'] = $list->fields['tgl_selesai'] ? date('d F Y H:i', strtotime($list->fields['tgl_selesai'])) : null;
		      $ret[] = $list->fields;
		      $list->moveNext();
		    }

		    die(json_encode(array('success' => 1, 'data' => $ret)));
		  }
		}
  }

	function sub_getListLab($base)
  {
  	$check_auth = $this->check_authorization($base, $return_type);

		if( $check_auth == false )
		{
	    $rm     	= intval($this->get_var('no_rm'));
	    $tgl_lahir= $this->get_var('tgl_lahir');
	    $page     = $this->get_var('page', 1);
	    $offset   = (intval($page) - 1) * 10;

	    /* cek dulu data pasiennya berdasarkan no RM dan tgl lahir */
	    $cekPasien = $base->dbGetOne("SELECT name_real FROM person WHERE pid = $rm AND DATE(date_birth) = DATE('$tgl_lahir')");

	    if ( !$cekPasien )
	    {
	      die(json_encode(array('success' => 0, 'message' => 'Data pasien tidak ditemukan / validasi No RM & Tgl Lahir tidak berhasil')));
	    }

	    $q = "SELECT a.locid as id_order
	        , a.create_time as tgl_order
	        --, lh.tgl_hasil as tgl_selesai
	        , a.order_note as catatan_order
	        , d.name_formal as dept
	        , lh.no_lab, a.is_finished, a.is_valid, lh.tgl_hasil, a.finish_date
	        , (CASE WHEN lh.no_lab IS NOT NULL AND a.is_valid IS TRUE
	                THEN 'Sudah ada hasil'
	            WHEN a.is_valid IS NOT TRUE
	                THEN 'Menunggu Konfirmasi'
	            ELSE
	                'Menunggu Hasil'
	            END) as status
	        , string_agg(DISTINCT(lp.lpname),', ') as pemeriksaan
	        , 'lab' as jenis
	        , (CASE WHEN lh.tgl_hasil IS NOT NULL  AND a.is_valid IS TRUE
	                THEN lh.tgl_hasil
	            ELSE
	                null
	            END) as tgl_selesai,
	        b.no_reg
		    FROM laboratory_order_chem a
		      LEFT JOIN lab_hasil lh ON lh.no_kunjungan::integer = a.locid
		      JOIN laboratory_order_chem_detail locd ON locd.locid = a.locid
		      JOIN laboratory_param lp ON lp.lpid = locd.lpid
		      , regpatient b, person c, department d
		    WHERE a.regpid = b.regpid AND b.pid = c.pid AND d.did = b.current_dept_nr AND c.pid = $rm and a.is_valid = 't'
		    GROUP BY a.locid, a.order_date, a.order_note, d.name_formal, lh.tgl_hasil, lh.no_lab,b.no_reg
		    ORDER BY a.order_date DESC 
		    LIMIT 10 
		    OFFSET $offset";
		  $base->dbsetMode(ADODB_FETCH_ASSOC);
		  $list = $base->dbQuery($q);

		  header('Content-Type: application/json');

		  if ( $list->EOF )
		  {
		    die(json_encode(array('success' => 0, 'message' => 'Tidak ada data order laboratorium')));
		  }
		  else
		  {
		    $ret = array();

		    $modeBridging = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'sysmex_mode'");
				$printHasilBridging = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'print_hasil_lis'");

		    while( !$list->EOF )
		    {

		    	$status = 'Menunggu Hasil';
		    	$tglSelesai = null;

					if ( $modeBridging == 't' && $printHasilBridging == 't' )
					{
						if ( $list->fields['no_lab'] ) $status = 'Sudah ada hasil';
						if ( $list->fields['tgl_hasil'] ) $tglSelesai = $list->fields['tgl_hasil'];
					}
					else if ( $list->fields['is_finished'] == 't' )
					{
						$status = 'Sudah ada hasil';
						$tglSelesai = $list->fields['finish_date'];
					}
					else if ( $list->fields['is_valid'] == 'f' )
					{
						$status = 'Menunggu Konfirmasi';
					}

					$list->fields['tgl_order'] = $list->fields['tgl_order'] ? date('d F Y H:i', strtotime($list->fields['tgl_order'])) : null;
					$list->fields['status'] = $status;
					$list->fields['pemeriksaan'] = trim($list->fields['pemeriksaan']);
					$list->fields['tgl_selesai'] = $tglSelesai ? date('d F Y H:i', strtotime($tglSelesai)) : null;

		      $ret[] = $list->fields;
		      $list->moveNext();
		    }

		    die(json_encode(array('success' => 1, 'data' => $ret)));
		  }
		}
  }

  function sub_get_data_pasien($base)
  {

		$check_auth = $this->check_authorization($base, $return_type);

		if( $check_auth == false )
		{
			$return_type 	= $this->get_var('return_type', 'json');
			$pid 					= intval($this->get_var('pid'));

			if ( !$pid ) die('parameter pid kosong');

			$sql = "SELECT * FROM person WHERE pid = ".$pid;
			$rs = $base->dbQuery($sql);
			
			if( $rs->EOF )
			{
				$data = array (
					"success" => 0,
					"message" => "Data Pasien Tidak Ditemukan",
				);
			}
			else
			{
				$data = array();
				$data['success'] = 1;
				$datas = array();

				while ( !$rs->EOF )
				{
					$datas[] = array(
						'nama'      => $rs->fields['name_real'],
						'tgl_lahir' => $rs->fields['date_birth'],
						'sex'       => $rs->fields['sex'],
						'nik'       => $rs->fields['nat_id_nr'],
						'nomor_hp'  => $rs->fields['mobile_nr1'],
						'email'     => $rs->fields['email'],
						'alamat'  	=> $rs->fields['addr_ktp'],
					);

					$rs->moveNext();
				}
				$data['data'] = $datas;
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

			if( $passing_return != '' )
			{
				return $data;
			}
			else
			{
				die($data);
			}
		}
		else
		{
			die('unauthorized');
		}
  }

	var $query_get_data_patient = "SELECT row_to_json(x) AS data
	FROM (
		SELECT
			-- informasi utama
			format_rm(a.pid) AS medical_record, a.title, a.name_real AS nama_lengkap, a.sex AS jenis_kelamin,
			a.birth_place AS tempat_lahir, a.date_birth AS tanggal_lahir, a.nat_id_nr AS nik, a.email,
			a.mobile_nr1 AS nomor_hp, a.vip_position AS catatan,
			e AS informasi_alamat,
			f AS informasi_penunjang,
			g AS kontak_darurat
		FROM person a
		LEFT JOIN pendidikan b ON a.kd_last_education = b.id_pendidikan
		LEFT JOIN blacklist_status c ON COALESCE(NULLIF(a.bsid, 0), 2) = c.bsid
		LEFT JOIN insurance_firm d ON a.ifirm_id = d.ifirm_id
		-- informasi alamat
		LEFT JOIN LATERAL (
			SELECT a.addr_str1 AS alamat_lengkap, a.kelurahan_ktp AS kelurahan, a.kecamatan_ktp AS kecamatan,
			a.kabupaten_ktp AS kabupaten, a.province_ktp AS provinsi
		) e ON TRUE
		-- informasi penunjang
		LEFT JOIN LATERAL (
			SELECT a.name_family AS nama_marga, a.status, a.religion AS agama, a.blood_group AS golongan_darah,
			a.alergy AS alergi, b.pendidikan AS pendidikan_terakhir, a.citizenship AS kewarganegaraan, a.suku,
			a.name_nick AS nama_kartu, c.bsname AS status_pasien, a.is_blacklist, a.ket_blacklist AS keterangan_blacklist,
			a.job AS pekerjaan, COALESCE(a.ph_nr_ktp, '') as nomor_telepon_rumah, a.workplace AS nama_kantor,
			a.office_addr AS alamat_kantor, COALESCE(a.office_ph_nr, '') AS nomor_telepon_kantor,
			(CASE WHEN a.ifirm_id IS NULL THEN 'Umum' ELSE 'Perusahaan' END) AS tipe_pasien, d.ifirm_name AS penjamin
		) f ON TRUE
		-- kontak darurat
		LEFT JOIN LATERAL (
			SELECT a.contact_person AS nama, a.contact_relation AS hubungan,
			(a.karyawan_rumah_sakit IS NOT NULL) AS karyawan_rumah_sakit, a.contact_ph_nr AS nomor_telepon_rumah,
			a.contact_mobile_nr AS nomor_hp, a.contact_email AS email, a.contact_addr AS alamat,
			a.contact_kelurahan AS kelurahan, a.contact_kecamatan AS kecamatan, a.contact_kabupaten AS kabupaten,
			a.contact_province AS provinsi, a.contact_zip AS kode_pos, a.ayah AS nama_ayah, a.kerja_ayah AS pekerjaan_ayah,
			a.ibu AS nama_ibu, a.kerja_ibu AS pekerjaan_ibu, a.sutri AS nama_sutri, a.kerja_sutri AS pekerjaan_sutri,
			a.sutri_nat_id_nr AS nik_sutri
		) g ON TRUE
		WHERE 1=1 {addSQL}
	) x";

	function sub_get_data_patient_by_nik($base) /*{{{*/
	{
		// $this->check_authorization($base, $return_type);

		$nik = $this->get_var('nik');

		$data = $this->validator(array('nik'));
		if (!$data['status']) {
			$this->send_response(null, $data['message'], false, 400);
		}

		$base->db->setFetchMode(ADODB_FETCH_ASSOC);
		$sql = str_replace('{addSQL}', " AND a.nat_id_nr = ? ORDER BY pid LIMIT 1", $this->query_get_data_patient);
		$rs = $base->db->Execute($sql, array($nik));
		$base->db->setFetchMode(ADODB_FETCH_DEFAULT);

		if($rs->EOF){
			http_response_code(404);
			$data = json_encode(array(
				'status' => false,
				'message' => 'Not Found',
				'data' => null,
			));
			die($data);
		}

		$data = json_decode($rs->fields['data']);
		$this->send_response($data);
	} /*}}}*/

	function sub_get_data_patient_by_mobile_number($base) /*{{{*/
	{
		// $this->check_authorization($base, $return_type);

		$mobile_number = $this->get_var('mobile_number');

		$data = $this->validator(array('mobile_number'));
		if (!$data['status']) {
			$this->send_response(null, $data['message'], false, 400);
		}

		$base->db->setFetchMode(ADODB_FETCH_ASSOC);
		$sql = str_replace('{addSQL}', " AND a.mobile_nr1 = ? ORDER BY pid", $this->query_get_data_patient);
		$rs = $base->db->Execute($sql, array($mobile_number));
		$base->db->setFetchMode(ADODB_FETCH_DEFAULT);

		if($rs->EOF){
			http_response_code(404);
			$data = json_encode(array(
				'status' => false,
				'message' => 'Not Found',
				'data' => null,
			));
			die($data);
		}

		$data = [];
		while (!$rs->EOF) {
			$data[] = json_decode($rs->fields['data']);
			$rs->moveNext();
		}

		$this->send_response($data);
	} /*}}}*/

	function sub_get_data_patient_by_email($base) /*{{{*/
	{
		// $this->check_authorization($base, $return_type);

		$email = $this->get_var('email');

		$data = $this->validator(array('email'));
		if (!$data['status']) {
			$this->send_response(null, $data['message'], false, 400);
		}

		$base->db->setFetchMode(ADODB_FETCH_ASSOC);
		$sql = str_replace('{addSQL}', " AND a.email = ? ORDER BY pid", $this->query_get_data_patient);
		$rs = $base->db->Execute($sql, array($email));
		$base->db->setFetchMode(ADODB_FETCH_DEFAULT);

		if($rs->EOF){
			http_response_code(404);
			$data = json_encode(array(
				'status' => false,
				'message' => 'Not Found',
				'data' => null,
			));
			die($data);
		}

		$data = [];
		while (!$rs->EOF) {
			$data[] = json_decode($rs->fields['data']);
			$rs->moveNext();
		}

		$this->send_response($data);
	} /*}}}*/

	function sub_get_data_registration($base) /*{{{*/
	{
		// $this->check_authorization($base, $return_type);

		$medical_record = $this->get_var('medical_record');

		$data = $this->validator(array('medical_record'));
		if (!$data['status']) {
			$this->send_response(null, $data['message'], false, 400);
		}

		$medical_record = intval(preg_replace('/\D/', '', $medical_record));

		$base->db->setFetchMode(ADODB_FETCH_ASSOC);
		$sql = "SELECT row_to_json(x) AS data
			FROM (SELECT a.no_reg AS registration_no, b.name_formal AS unit, d.name_real AS doctor_name,
					a.reg_date::timestamp(0) AS admission_date, a.discharge_date::timestamp(0),
					aa AS informasi_registrasi,
					array_remove(array_agg(f.kode||' - '||f.nama), NULL) AS icd,
					array_remove(array_agg(j.ifirm_name), NULL) AS penjamin_tambahan
				FROM regpatient a
				INNER JOIN department b ON a.current_dept_nr = b.did
				LEFT JOIN hotel_class c ON a.req_hcid = c.hcid 
				LEFT JOIN person d ON a.doctor_id = d.pid
				INNER JOIN patient_icd e ON a.regpid = e.regpid
				INNER JOIN icd10 f ON e.icdid = f.icdid
				LEFT JOIN insurance_firm g ON a.ifirm_id = g.ifirm_id
				LEFT JOIN person h ON a.pid = h.pid
				LEFT JOIN regpatient_insurance i ON a.regpid = i.regpid
				LEFT JOIN insurance_firm j ON i.ifirm_id = j.ifirm_id
				LEFT JOIN promo_list k ON a.plid = k.plid
				LEFT JOIN LATERAL (
					SELECT -- informasi registrasi
						a.discharge_date::timestamp(0) AS tanggal_pulang, b.name_formal AS unit_layanan,
						c.class_name AS kelas_diminta, d.name_real AS dokter_pemeriksa,
						(CASE WHEN a.ifirm_id IS NULL THEN 'Umum' ELSE 'Perusahaan' END) AS tipe_penjamin,
						g.ifirm_name AS nama_penjamin, h.nopeg AS nomor_kartu, h.nama_pegawai,
						h.hub_pegawai AS hubungan_pegawai,
						a.referrer_name AS perujuk, a.referrer_notes AS diagnosa_awal,
						get_name(a.create_id) AS registrasi_oleh, k.plname AS promo
				) aa ON TRUE
				WHERE 1=1 AND a.pid = ?
				GROUP BY a.no_reg, a.reg_date, a.discharge_date, b.name_formal, c.class_name,
					d.name_real, (CASE WHEN a.ifirm_id IS NULL THEN 'Umum' ELSE 'Perusahaan' END),
					g.ifirm_name, h.nopeg, h.nama_pegawai, h.hub_pegawai, a.referrer_name,
					a.referrer_notes, a.create_id, k.plname, aa
				ORDER BY a.reg_date DESC
			) x";
		$rs = $base->db->Execute($sql, array($medical_record));
		$base->db->setFetchMode(ADODB_FETCH_DEFAULT);

		if($rs->EOF){
			http_response_code(404);
			$data = json_encode(array(
				'status' => false,
				'message' => 'Not Found',
				'data' => null,
			));
			die($data);
		}

		$data = [];
		$i = 0;
		while (!$rs->EOF) {
			$data[$i] = json_decode($rs->fields['data'], true);
			$data[$i]['informasi_registrasi']['icd'] = $data[$i]['icd'];
			$data[$i]['informasi_registrasi']['penjamin_tambahan'] = $data[$i]['penjamin_tambahan'];
			unset($data[$i]['icd']);
			unset($data[$i]['penjamin_tambahan']);
			$i++;
			$rs->moveNext();
		}

		$this->send_response($data);
	} /*}}}*/

	function sub_get_data_diagnose($base) /*{{{*/
	{
		// $this->check_authorization($base, $return_type);

		$medical_record = $this->get_var('medical_record');

		$data = $this->validator(array('medical_record'));
		if (!$data['status']) {
			$this->send_response(null, $data['message'], false, 400);
		}

		$medical_record = intval(preg_replace('/\D/', '', $medical_record));

		$base->db->setFetchMode(ADODB_FETCH_ASSOC);
		$sql = "SELECT row_to_json(x) AS data
			FROM (
				SELECT a.no_reg AS registration_number, array_agg(aa) AS diagnosa
				FROM regpatient a
				INNER JOIN patient_icd b ON a.regpid = b.regpid
				INNER JOIN icd10 c ON b.icdid = c.icdid
				INNER JOIN person d ON b.create_id = d.pid
				INNER JOIN LATERAL (
					SELECT b.create_time AS input_timestamp, d.name_real AS input_user, c.kode||' - '||c.nama AS icd, b.is_utama
				) aa ON TRUE
				WHERE 1=1 AND a.pid = ?
				GROUP BY a.no_reg, a.regpid
				ORDER BY a.regpid
			) x";
		$rs = $base->db->Execute($sql, array($medical_record));
		$base->db->setFetchMode(ADODB_FETCH_DEFAULT);

		if($rs->EOF){
			http_response_code(404);
			$data = json_encode(array(
				'status' => false,
				'message' => 'Not Found',
				'data' => null,
			));
			die($data);
		}

		$data = [];
		while (!$rs->EOF) {
			$data[] = json_decode($rs->fields['data']);
			$rs->moveNext();
		}

		$this->send_response($data);
	} /*}}}*/

	function sub_get_data_prescription($base) /*{{{*/
	{
		// $this->check_authorization($base, $return_type);

		$medical_record = $this->get_var('medical_record');

		$data = $this->validator(array('medical_record'));
		if (!$data['status']) {
			$this->send_response(null, $data['message'], false, 400);
		}

		$medical_record = intval(preg_replace('/\D/', '', $medical_record));

		$base->db->setFetchMode(ADODB_FETCH_ASSOC);
		$sql = "SELECT row_to_json(xxx) AS data
			FROM (
				SELECT xx.no_reg AS registration_number, xx.name_formal AS unit, TO_CHAR(xx.reg_date, 'YYYY-MM-DD HH24:MI:SS') AS admission_date,
					array_agg(xxa) AS resep
				FROM (
					SELECT c.no_reg, c.reg_date, e.name_formal, TO_CHAR(b.tanggal, 'YYYY-MM-DD HH24:MI:SS') AS tanggal, b.no_resep,
						i.name_real AS nama_dokter, (CASE
								WHEN b.type_data = '1' THEN 'Resep Harian Dokter'
							WHEN b.type_data = '2' THEN 'Resep Rawat Jalan'
							WHEN b.type_data = '3' THEN 'Resep Pulang Rawat Inap'
						END) AS type_data,
						array_agg(h) AS detail_resep
					FROM transaksi a
					INNER JOIN transaksi_daily b ON a.kode_trans_daily = b.kode_trans 
					INNER JOIN regpatient c ON a.noreg = c.regpid
					INNER JOIN department e ON c.current_dept_nr = e.did
					LEFT JOIN transaksi_daily_d d ON b.kode_trans = d.kode_trans
					LEFT JOIN mst_satuan f ON d.kode_satuan = f.kode_satuan
					LEFT JOIN mst_barang g ON d.kode_brg_ganti = g.kode_brg
					LEFT JOIN person i ON b.kode_dr = i.pid
					INNER JOIN LATERAL (
						SELECT d.nama_barang, d.signa, d.duration, ROUND(d.banyak) AS banyak, f.satuan, g.nama_brg AS nama_barang_ganti
					) h ON TRUE
					WHERE a.kode_trans IN (SELECT x.kode_trans 
						FROM transaksi x 
						INNER JOIN transaksi_daily y ON x.kode_trans_daily = y.kode_trans 
						INNER JOIN regpatient z ON x.noreg = z.regpid 
						WHERE y.is_nurse IS NOT TRUE AND z.pid = ?
						ORDER BY x.kode_trans LIMIT 10)
					GROUP BY c.no_reg, c.reg_date, e.name_formal, b.tanggal, b.no_resep,
						i.name_real, (CASE
								WHEN b.type_data = '1' THEN 'Resep Harian Dokter'
							WHEN b.type_data = '2' THEN 'Resep Rawat Jalan'
							WHEN b.type_data = '3' THEN 'Resep Pulang Rawat Inap'
						END), a.kode_trans
					ORDER BY c.reg_date DESC, a.kode_trans DESC
				) xx
				INNER JOIN LATERAL (
					SELECT xx.tanggal, xx.no_resep, xx.detail_resep
				) xxa ON TRUE
				GROUP BY xx.no_reg, xx.reg_date, xx.name_formal
				ORDER BY xx.reg_date DESC
			) xxx";
		$rs = $base->db->Execute($sql, array($medical_record));
		$base->db->setFetchMode(ADODB_FETCH_DEFAULT);

		if($rs->EOF){
			http_response_code(404);
			$data = json_encode(array(
				'status' => false,
				'message' => 'Not Found',
				'data' => null,
			));
			die($data);
		}

		$data = [];
		while (!$rs->EOF) {
			$data[] = json_decode($rs->fields['data']);
			$rs->moveNext();
		}

		$this->send_response($data);
	} /*}}}*/

	function sub_get_data_latest_registration_by_doctor_name($base) /*{{{*/
	{
		// $this->check_authorization($base, $return_type);

		$doctor_name = $this->get_var('doctor_name');

		$data = $this->validator(array('doctor_name'));
		if (!$data['status']) {
			$this->send_response(null, $data['message'], false, 400);
		}


		$base->db->setFetchMode(ADODB_FETCH_ASSOC);
		$sql = "SELECT row_to_json(xx) AS data
			FROM (
				SELECT format_rm(a.pid) AS medical_record, a.no_reg, b.name_formal AS unit, c.name_real AS doctor_name,
					to_char(a.reg_date, 'YYYY-MM-DD HH24:MI:SS') AS admission_date
				FROM regpatient a
				INNER JOIN department b ON a.current_dept_nr = b.did
				INNER JOIN person c ON a.doctor_id = c.pid
				WHERE c.name_real ILIKE ?
				ORDER BY a.regpid DESC
				LIMIT 1
			) xx";
		$rs = $base->db->Execute($sql, array('%'.$doctor_name.'%'));
		$base->db->setFetchMode(ADODB_FETCH_DEFAULT);

		if($rs->EOF){
			http_response_code(404);
			$data = json_encode(array(
				'status' => false,
				'message' => 'Not Found',
				'data' => null,
			));
			die($data);
		}

		$data = json_decode($rs->fields['data']);

		$this->send_response($data);
	} /*}}}*/

	function sub_get_data_latest_registration_by_medical_record($base) /*{{{*/
	{
		// $this->check_authorization($base, $return_type);

		$medical_record = $this->get_var('medical_record');

		$data = $this->validator(array('medical_record'));
		if (!$data['status']) {
			$this->send_response(null, $data['message'], false, 400);
		}

		$medical_record = intval(preg_replace('/\D/', '', $medical_record));

		$base->db->setFetchMode(ADODB_FETCH_ASSOC);
		$sql = "SELECT row_to_json(xx) AS data
			FROM (
				SELECT format_rm(a.pid) AS medical_record, a.no_reg, b.name_formal AS unit, c.name_real AS doctor_name,
					to_char(a.reg_date, 'YYYY-MM-DD HH24:MI:SS') AS admission_date,
					d.ifirm_name AS penjamin
				FROM regpatient a
				INNER JOIN department b ON a.current_dept_nr = b.did
				LEFT JOIN person c ON a.doctor_id = c.pid
				LEFT JOIN insurance_firm d ON a.ifirm_id = d.ifirm_id
				WHERE a.pid = ?
				ORDER BY a.regpid DESC
				LIMIT 1
			) xx";
		$rs = $base->db->Execute($sql, array($medical_record));
		$base->db->setFetchMode(ADODB_FETCH_DEFAULT);

		if($rs->EOF){
			http_response_code(404);
			$data = json_encode(array(
				'status' => false,
				'message' => 'Not Found',
				'data' => null,
			));
			die($data);
		}

		$data = json_decode($rs->fields['data']);

		$this->send_response($data);
	} /*}}}*/

	function sub_get_data_registration_by_regnumber($base) /*{{{*/
  {
    // $this->check_authorization($base, $return_type);

//		myprint_r($this->Q);die();
    $start_date = $this->get_var('start_date');
		$end_date = $this->get_var('end_date');

    $data = $this->validator(array('start_date','end_date'));
    if (!$data['status']) {
      $this->send_response(null, $data['message'], false, 400);
    }
		
    $base->db->setFetchMode(ADODB_FETCH_ASSOC);
    $sql = "SELECT row_to_json(xx) AS data
      FROM (
			SELECT x.* FROM (
        SELECT (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE c.name_real END) as nama_lengkap,
        DATE(CASE WHEN a.pid = 0 THEN  a.lahir_bebas ELSE c.date_birth END) as tanggal_lahir, 
        (CASE WHEN (CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE c.sex END) = 'm' THEN 'Laki-laki' ELSE 'Perempuan' END) as jenis_kelamin, 
        (CASE WHEN a.pid = 0 THEN a.nopeg ELSE c.nat_id_nr END) as no_identitas, format_rm(a.pid) AS no_rm,a.kode_reg||'-'||a.no_reg as no_reg,
        (CASE WHEN a.pid = 0 THEN a.mobile_nr_bebas ELSE COALESCE(c.mobile_nr,c.mobile_nr1) END) as no_ponsel, (CASE WHEN a.pid = 0 THEN '' ELSE c.email END) as email, COALESCE(d.ifirm_name,'Pribadi') as pekerjaan, 
        COALESCE(c.office_ph_code,'')||' '||COALESCE(c.office_ph_nr,'') as divisi, (CASE WHEN a.pid = 0 THEN a.alamat_bebas ELSE COALESCE(c.addr_str,c.addr_str1) END) as alamat, 
        DATE(a.reg_date) as tanggal_registrasi,i.locid as id_order, 4 as id_cabang,'f'::boolean as is_perjanjian, f.paket_name as nama_paket
        ,STRING_AGG(' - '||h.module_name,',') as detail_paket
        FROM regpatient a
        INNER JOIN department b ON a.current_dept_nr = b.did
        JOIN person c ON a.pid = c.pid
        LEFT JOIN insurance_firm d ON a.ifirm_id = d.ifirm_id
        JOIN mcu_pasien e ON (a.regpid = e.regpid)
        JOIN mcu_paket f ON (e.mpid = f.mpid)
        JOIN mcu_paket_d g ON (f.mpid = g.mpid)
        JOIN mcu_module h ON (g.mmid = h.mmid)
        LEFT JOIN laboratory_order_chem i ON (a.regpid = i.regpid)
        WHERE DATE(a.reg_date) BETWEEN ? AND ?
        GROUP BY (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE c.name_real END),
        DATE(CASE WHEN a.pid = 0 THEN  a.lahir_bebas ELSE c.date_birth END), (CASE WHEN (CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE c.sex END) = 'm' THEN 'Laki-laki' ELSE 'Perempuan' END),
				(CASE WHEN a.pid = 0 THEN a.nopeg ELSE c.nat_id_nr END),format_rm(a.pid),a.kode_reg||'-'||a.no_reg,(CASE WHEN a.pid = 0 THEN a.mobile_nr_bebas ELSE COALESCE(c.mobile_nr,c.mobile_nr1) END),
				(CASE WHEN a.pid = 0 THEN '' ELSE c.email END),COALESCE(d.ifirm_name,'Pribadi'), COALESCE(c.office_ph_code,'')||' '||COALESCE(c.office_ph_nr,''), (CASE WHEN a.pid = 0 THEN a.alamat_bebas ELSE COALESCE(c.addr_str,c.addr_str1) END),
				DATE(a.reg_date),i.locid,f.paket_name
			)x
        UNION ALL

      SELECT x.* FROM (
        SELECT a.name_real as nama_lengkap,a.date_birth as tanggal_lahir,
        (CASE WHEN a.gender = 'm' THEN 'Laki-laki' ELSE 'Perempuan' END) as jenis_kelamin,
        a.nik as no_identitas, format_rm(a.pid) as no_rm,'MCU-'||a.mpapid::text as no_reg,
        a.mobile_nr as no_ponsel, ''::varchar as email, COALESCE(c.ifirm_name,'Pribadi') as pekerjaan,
        COALESCE(a.ph_code,'')||' '||COALESCE(a.ph_nr,'') as divisi, a.addr_str1 as alamat,
        '01-01-1970'::DATE as tanggal_registrasi,0 as id_order, 4 as id_cabang,'t'::boolean as is_perjanjian,
        f.paket_name as nama_paket
        ,STRING_AGG(' - '||h.module_name,',') as detail_paket
        FROM mcu_pasien_perusahaan a
        JOIN mcu_firm b ON (a.mcfid = b.mcfid)
        JOIN insurance_firm c ON (b.ifirm_id = c.ifirm_id)
        JOIN mcu_paket f ON (a.mpid = f.mpid)
        JOIN mcu_paket_d g ON (f.mpid = g.mpid)
        JOIN mcu_module h ON (g.mmid = h.mmid)
        GROUP BY a.name_real, a.date_birth, (CASE WHEN a.gender = 'm' THEN 'Laki-laki' ELSE 'Perempuan' END),
        a.nik,format_rm(a.pid),'MCU-'||a.mpapid::text ,a.mobile_nr,COALESCE(c.ifirm_name,'Pribadi'),
        COALESCE(a.ph_code,'')||' '||COALESCE(a.ph_nr,''),a.addr_str1,f.paket_name
      )x
      ) xx";
//			myprint_r($sql);die();
    $rs = $base->db->Execute($sql, array($start_date,$end_date));
    $base->db->setFetchMode(ADODB_FETCH_DEFAULT);

    if($rs->EOF){
      http_response_code(404);
      $data = json_encode(array(
        'status' => false,
        'message' => 'Not Found',
        'data' => null,
      ));
      die($data);
    }else{
			$data['status'] = 'success';
			$data['message'] = 'OK';
			while(!$rs->EOF){
   	 		$data['data'][] = json_decode($rs->fields['data']);
				$rs->moveNext();
			}
		}
		die(json_encode($data));
    $this->send_response($data);
  } /*}}}*/

	function sub_post_mcu_to_registration($base){

  // $base->db->debug=true;

    $tstamp = date('Y-m-d H:i:s',mktime(date('G'), date('i'), date('s'), $m, $d, $y));
    $now = date('Y-m-d H:i:s');
    $create= $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_autocharge_upj'");
    $did = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 'mcu'");
 
    $data = $this->validator(array('mpid'));
    if (!$data['status']) {
      $this->send_response(null, $data['message'], false, 400);
    }


    $cek = $this->get_var('mpid');
//    $cek = array();
//    $cek[0] = 6035;
//    $cek[1] = 2022;
//myprint_r($cek);die();

    $base->db->beginTrans();
    $ok = true;

    if($cek && is_array($cek)) foreach($cek as $k => $v) {

      $ada = $base->dbGetOne("SELECT mpapid FROM mcu_pasien_perusahaan WHERE mpapid = ".$v);
      if ($ada) {
        $sq1 = "SELECT c.ifirm_id,a.mcfid,a.mpapid, a.title, a.name_real, a.gender as sex, a.birth_place, a.date_birth, a.addr_str1, a.ph_code, a.ph_nr, a.mobile_nr,
                      a.mpid, a.doc_id, b.coaid, b.tarif, a.mcfid, b.paket_name ,a.nik, a.divisi, a.bagian,a.pic,a.divisi,a.departmen
                                              ,a.pid --,a.pic
              FROM mcu_pasien_perusahaan a, mcu_paket b, mcu_firm c
              WHERE a.mpid = b.mpid AND a.mcfid = c.mcfid AND a.mpapid = $v";
      $r1 = $base->dbQuery($sq1);
      $mcfid =  $r1->fields['mcfid'];
      $ifirm_id =  $r1->fields['ifirm_id'];

            // MASUKKAN DATA REGISTRASI
             #$rec2['pid'] = 0;
             $rec2['pid'] = $r1->fields['pid'];
             $rec2['doctor_id'] = $r1->fields['doc_id'];
             $rec2['is_inpatient'] = 'f';
             $rec2['is_icu'] = 'f';
             $rec2['is_discharged'] = 'f';
             $rec2['is_in_dept'] = 'f';
             $rec2['reg_date'] =  $now;
             $rec2['create_time'] = $rec2['modify_time'] = $now;
             $rec2['create_id'] = $rec2['modify_id'] = $create;
             $rec2['is_perjanjian'] = 'f';
             $rec2['current_dept_nr'] = $did;
             $rec2['ifirm_id'] = $ifirm_id;
             $rec2['nama_bebas'] = $r1->fields['name_real'];
             $rec2['alamat_bebas'] = $r1->fields['addr_str1'];
             $rec2['nopeg']=$r1->fields['nik'];
             $rec2['subgroup']=$r1->fields['divisi'];
             $rec2['bagian']=$r1->fields['bagian'];
             $rec2['sex_bebas'] = $r1->fields['sex'];
             $rec2['lahir_bebas'] = $r1->fields['date_birth'];
             $rec2['birth_place_bebas'] = $r1->fields['birth_place'];
             $rec2['ph_code_bebas'] = $r1->fields['ph_code'];
             $rec2['ph_nr_bebas']= $r1->fields['ph_nr'];
             $rec2['mobile_nr_bebas'] = $r1->fields['mobile_nr'];
             $rec2['divisi'] = $r1->fields['divisi'];
             $rec2['pic'] = $r1->fields['pic'];
             $rec2['departmen'] = $r1->fields['departmen'];
             $rec2['title_bebas'] = $r1->fields['title'];
             //$rec2['pic'] = $r1->fields['pic'];


      $sql = "SELECT * FROM regpatient where 1=2";
      $rs  = $base->dbQuery($sql);
      $sqli = $base->db->getInsertSql($rs, $rec2);

      if($ok) $ok = $base->dbQuery($sqli);
      else break;

      // MASUKKAN DATA MCU PASIEN
      $sqlcurr = "SELECT currval('regpatient_regpid_seq'::text)";
      $regpidcurr = $base->dbGetOne($sqlcurr);

      $rec3['regpid'] = $regpidcurr;
      $rec3['mpid']   = $r1->fields['mpid'];
      $rec3['doc_id'] = $r1->fields['doc_id'];
      $rec3['create_id'] = $rec3 ['modify_id'] = $create;

      $sql = "SELECT * FROM mcu_pasien where 1=2";
      $rs  = $base->dbQuery($sql);
      $sqli = $base->db->getInsertSql($rs, $rec3);

      if($ok) $ok = $base->dbQuery($sqli);
      else break;

      $fgid = $base->dbgetone("SELECT fgid FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
      $tarif_mcu = $base->dbgetone("SELECT tarif FROM mcu_paket_tarif WHERE mpid = ".$r1->fields['mpid']." AND fgid = ".$fgid);
      $tarif_mcu_pengurang = 0;

      // MASUKKAN DETAIL MCU
      $sqlcurr = "SELECT currval('mcu_pasien_mpaid_seq'::text)";
      $newmpaid = $base->dbGetOne($sqlcurr);

      $sqd = "SELECT a.doctor_id, b.*
          FROM mcu_pasien_perusahaan_detail a,
              mcu_paket_d b
          WHERE a.mpdid = b.mpdid AND a.mpapid = $v";
      $rpd = $base->dbQuery($sqd);
      if(!$rpd->EOF) while(!$rpd->EOF) {
        if($rpd->fields['mmid']==-1) { # Laboratorium
          $lab = true;
          $rec_lab_order['create_id']=$rec_lab_order['modify_id']=$create;
          $rec_lab_order['doctor_id']= $r1->fields['doc_id'];
          $rec_lab_order['tester_id']= $rpd->fields['doctor_id'];
          $rec_lab_order['regpid'] = $regpidcurr;
          $rec_lab_order['hcid'] = 0; # outpatient
          $rec_lab_order['mpaid'] = $newmpaid;

          $sql = "SELECT * FROM laboratory_order_chem WHERE 1=2";
          $res =& $base->dbQuery($sql);

          $sqli = $base->db->getInsertSQL($res, $rec_lab_order);
          if($ok) $ok = $base->dbquery($sqli);
          else break;

          if($ok)
          {
            // Gets next insert id (locid) for laboratory_order_chem table).
            $sql = "SELECT currval('laboratory_order_chem_locid_seq'::text)";
            $newlocid = $base->dbGetOne($sql);
          }

          // {{{ insert into lab_order_chem_detail
          // Build insert SQL command for table lab_order_chem_detail.
          $sql = 'SELECT * FROM laboratory_order_chem_detail WHERE 1 = 2';
          $res =& $base->dbQuery($sql);

          $sqd = "select a.lpid, a.tarif from mcu_paket_list a where a.mpdid=".$rpd->fields['mpdid'];
          $rd = $base->dbquery($sqd);

          $j=0;
          $no_urut_lab=1;//add icep 19-08-2014
          while(!$rd->EOF) {
            $rec_lab_order_d[$j]['lpid']=$rd->fields['lpid'];
            $rec_lab_order_d[$j]['harga_rujukan']=$rd->fields['tarif'];
            $rec_lab_order_d[$j]['is_mcu']='t';
            $rec_lab_order_d[$j]['create_id']=$rec_lab_order_d[$j]['modify_id']=$create;
            $rec_lab_order_d[$j]['locid'] = $newlocid;
            $rec_lab_order_d[$j]['is_bill'] = 't';
            $rec_lab_order_d[$j]['mpaid'] = $newmpaid;
            $rec_lab_order_d[$j]['id_parent'] = 1;

            //add icep 20-08-2014, ada no_urut
            $rec_lab_order_d[$j]['no_urut'] = $no_urut_lab;

            if(is_array($is_cancel) && $is_cancel[$rpd->fields['mmid']][$rd->fields['lpid']]=='t')
            {
              $rec_lab_order_d[$j]['persentase_pengurang_tarif']=$persentase_potongan[$rpd->fields['mmid']][$rd->fields['lpid']];
              $tarif_mcu_pengurang += (($persentase_potongan[$rpd->fields['mmid']][$rd->fields['lpid']]/100) * $rec_lab_order_d[$j]['harga_rujukan']);
            } else {
              $tarif_mcu_pengurang += 0;
            }

            $sqli = $base->db->getInsertSQL($res,$rec_lab_order_d[$j]);
            if($ok) $ok = $base->dbquery($sqli);
            else break;

            //ini untuk anak2 nya
            if($rec_lab_order_d[$j]['lpid'] != '')
            {
              $sql_child = "select * from laboratory_param_detail a, laboratory_param b
                      where a.lpid = b.lpid and a.lpid_parent = ".$rec_lab_order_d[$j]['lpid'];
              $rs_child = $base->dbquery($sql_child);
              while(!$rs_child->EOF)
              {
                //add icep 20-08-2014, ada no_urut
                $sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,no_urut,id_parent)
                         VALUES($newlocid,".$rec_lab_order_d[$j]['lpid'].",".$rs_child->fields['lpid'].",
                                ".$create.",".$create.",0,false,false,".$newmpaid.",".$no_urut_lab.",2)";
                if($ok) $ok = $base->dbquery($sqli);
                else break;

                $sql_sub = "select b.lpid, '' AS hasil, a.lpid_urut from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid AND a.lpid_parent =".$rs_child->fields['lpid']." ORDER BY a.lpid_urut";
                $rs_sub = $base->dbquery($sql_sub);

                while(!$rs_sub->EOF)
                {
                  $sql_sub_sub = "select b.lpid, '' AS hasil from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid AND a.lpid_parent =".$rs_sub->fields['lpid']." ORDER BY a.lpid_urut";
                  $rs_sub_sub = $base->dbquery($sql_sub_sub);

                  $nreff_sub = explode('::',$this->_get_nilai_normal2($base,$regpidcurr,$rs_sub->fields['lpid'],$rs_sub->fields['tipe_hasil'],''));
                  $nilai_normal_sub = $nreff_sub[2];

                  $sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,is_mcu,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,nnormal,no_urut,id_parent)
                       VALUES($newlocid,".$rs_child->fields['lpid'].",".$rs_sub->fields['lpid'].",'t',".$create.",".$create.",0,'false',false,".$newmpaid.",'".$nilai_normal_sub."',".($j+1).",3)";
                  if($ok) $ok = $base->dbquery($sqli);
                  else break;

                  while(!$rs_sub_sub->EOF)
                  {
                    $nreff_sub_sub = explode('::',$this->_get_nilai_normal2($base,$regpidcurr,$rs_sub_sub->fields['lpid'],$rs_sub_sub->fields['tipe_hasil'],''));
                    $nilai_normal_sub_sub = $nreff_sub_sub[2];

                    $sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,is_mcu,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,nnormal,no_urut,id_parent)
                        VALUES($newlocid,".$rs_sub->fields['lpid'].",".$rs_sub_sub->fields['lpid'].",'t',".$create.",".$create.",0,'false',false,".$newmpaid.",'".$nilai_normal_sub_sub."',".($j+1).",4)";
                    if($ok) $ok = $base->dbquery($sqli);
                    else break;
                    $rs_sub_sub->movenext();
                  }
                  $rs_sub->movenext();
                }

                $rs_child->moveNext();
              }
            }

            $j++;
            $rd->moveNext();
            $no_urut_lab++;//add icep 19-08-2014
          }

          //insert into note_patient
          $note['locid'] = $newlocid;
          $note['regpid'] = $regpidcurr;
          $note['pid'] = 0;
          $note['src'] = 'laboratorium';
          $note['description'] = 'Order Laboratorium';
          $note['create_id'] = $note['modify_id'] = $create;

          $cek_ada_konfirmasi = 't' ;//$base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'lab_confirm_rajal_firm'");
          if($cek_ada_konfirmasi == 't') { # AUTO CONFIRM
            $recConfirm['is_valid'] = 't';
            $recConfirm['tgl_konfirm'] = 'NOW()';
            $recConfirm['konfirm_id'] = $create;
            $sql = "select * from laboratory_order_chem where locid = $newlocid";
            $rslab = $base->dbquery($sql);
            $sqli = $base->db->getUpdateSql($rslab,$recConfirm);
            if($ok) $ok = $base->dbquery($sqli);

            //KALAU ADA CASE GAGAL INPUT DAN DOUBLE ORDER LAB SYSMEX PAKAI KODINGAN INI YA
            if($ok){
              $ok = $base->dbquery($sqli);
              $sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname like '%sysmex_mode%'");
              if($sysmex_mode == 't')
              {
                $wsf = $this->_write_sysmax_file($base, $newlocid, 'NW');
              }
            }
            //KALAU ADA CASE GAGAL INPUT DAN DOUBLE ORDER LAB SYSMEX PAKAI KODINGAN INI YA

            $note['is_closed'] = 't';
          } else {
            $note['is_closed'] = 'f';
          }

          $sql = "select * from note_patient where 1=2";
          $rslab  = $base->dbQuery($sql);
          $sqli = $base->db->getInsertSql($rslab,$note);
          if($ok) $ok = $base->dbquery($sqli);

        } elseif($rpd->fields['mmid']==-2) { # Radiologi
          $rad=true;
          $rec_rad_order['create_id']=$rec_rad_order['modify_id']=$create;
          $rec_rad_order['perujuk_id']=$r1->fields['doc_id'];
          $rec_rad_order['regpid'] = $regpidcurr;
          $rec_rad_order['mpaid'] = $newmpaid;
          $rec_rad_order['tester_id']= $rpd->fields['doctor_id'];

          $sql = 'SELECT * FROM radiologi_order_mst WHERE 1=2';
          $res =& $base->dbQuery($sql);
          $sqli = $base->db->getInsertSQL($res, $rec_rad_order);
          if($ok) $ok = $base->dbquery($sqli);

          if($ok)
          {
            // Gets next insert id (romid) for radiologi_order_mst.
            $sql = "SELECT currval('radiologi_order_mst_romid_seq'::text)";
            $newromid = $base->dbgetOne($sql);
          }

          $sql = 'SELECT * FROM radiologi_order WHERE 1=2';
          $res =& $base->dbQuery($sql);

          $sqd = "select a.rsid, a.tarif from mcu_paket_list a where a.mpdid=".$rpd->fields['mpdid'];
          $rd = $base->dbquery($sqd);

          //B:konsep_nomor_rad
          $sql_jml = "SELECT a.rgrid,COALESCE(b.jml,0) as jml_order, COALESCE(b.nopem,0) as no_periksa
                FROM radiologi_setup a
                          LEFT JOIN (
                            SELECT b.rgrid,COUNT(b.rgrid) as jml, /*MAX(a.no_pemeriksaan)*/ 0 as nopem FROM radiologi_order a
            JOIN radiologi_setup b ON (a.rsid = b.rsid)
            WHERE DATE_PART('year', a.tgl_order) = DATE_PART('year', NOW())
                              GROUP BY b.rgrid
                          ) b ON (a.rgrid = b.rgrid)
                          GROUP BY a.rgrid,COALESCE(b.jml,0), COALESCE(b.nopem,0)
                          ORDER BY a.rgrid";
                $rs_jml = $base->dbQuery($sql_jml);

                $urutan = array();
                while (!$rs_jml->EOF)
                {
                    $urutan[$rs_jml->fields['rgrid']] = $rs_jml->fields['no_periksa'];
                    $rs_jml->MoveNext();
                }
          //E:konsep_nomor_rad

          $j=0;
          while(!$rd->EOF) {
            $cek_group = $base->dbGetOne("SELECT y.rgrid FROM radiologi_setup y WHERE y.rsid=".$rd->fields['rsid']);
                  $urutan[$cek_group] = ($urutan[$cek_group]==0) ? 1 : $urutan[$cek_group]+1;

            $rec_rad_order_d[$j]['rsid']=$rd->fields['rsid'];
            $rec_rad_order_d[$j]['tarif']=$rd->fields['tarif'];
            $rec_rad_order_d[$j]['is_mcu']='t';
            $rec_rad_order_d[$j]['tester_id']= $rpd->fields['doctor_id'];
            $rec_rad_order_d[$j]['create_id']=$rec_rad_order_d[$j]['modify_id']=$create;
            $rec_rad_order_d[$j]['romid'] = $newromid;
            $rec_rad_order_d[$j]['regpid'] = $regpidcurr;
            $rec_rad_order_d[$j]['hcid']=0;
            $rec_rad_order_d[$j]['mpaid']=$newmpaid;
            $rec_rad_order_d[$j]['no_pemeriksaan'] = $urutan[$cek_group]; //konsep_nomor_rad

            if(is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rd->fields['rsid']]=='t') {
              $rec_rad_order_d[$j]['persentase_pengurang_tarif']=$persentase_potongan[$rpd->fields['mmid']][$rd->fields['rsid']];
              $tarif_mcu_pengurang += (($persentase_potongan[$rpd->fields['mmid']][$rd->fields['rsid']]/100) * $rec_rad_order_d[$j]['tarif']);
            } else {
              $tarif_mcu_pengurang += 0;
            }

            $sqli = $base->db->getInsertSQL($res,$rec_rad_order_d[$j]);
            if($ok) $ok = $base->dbquery($sqli);
            else break;

            $j++;
            $rd->moveNext();
          }

          # Di pakai jika tidak ada konfirmasi di bagian radiologi
          $cek_ada_konfirmasi = 't';//$base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_rajal_firm'");
          if($cek_ada_konfirmasi == 't') {
            $recConfirm['is_valid'] = 't';
            $sql = "select * from radiologi_order_mst where romid = $newromid";
            $rsrad = $base->dbquery($sql);
            $sqli = $base->db->getUpdateSql($rsrad,$recConfirm);
            if ($ok) $ok = $base->dbQuery($sqli);
            $data['is_closed'] = 't';
          }else{
            $data['is_closed'] = 'f';
          }

          //insert into note_patient
          $data['pid'] = 0;
          $data['create_id'] = $data['modify_id'] = $create;
          $data['src'] = 'Radiologi';
          $data['description'] = 'Radiologi Test Order';
          $data['regpid'] = $regpidcurr;
          $data['romid'] = $newromid;

          $sql = 'SELECT * FROM note_patient WHERE 1=2';
          $rsrad  = $base->dbQuery($sql);
          $sqli = $base->db->getInsertSql($rsrad, $data);
          if($ok) $ok = $base->dbQuery($sqli);

        } else { # equipment & treatment
          if($is_cancel[$rpd->fields['mmid']]=='t') {
            $rec_mcu_dok[$i]['persentase_pengurang_tarif'] = $persentase_potongan[$rpd->fields['mmid']];
            $tarif_mcu_pengurang += (($persentase_potongan[$rpd->fields['mmid']]/100) * $rpd->fields['tarif']);
          } else {
            $tarif_mcu_pengurang += 0;
          }

          $rec_mcu_dok[$i]['mpdid']=$rpd->fields['mpdid'];
          $rec_mcu_dok[$i]['doctor_id'] = $rpd->fields['doctor_id'] == '0' || $rpd->fields['doctor_id'] == '' ? 1 : $rpd->fields['doctor_id'];
          $rec_mcu_dok[$i]['create_id'] = $rec_mcu_dok[$i]['modify_id'] = $create;
          $rec_mcu_dok[$i]['regpid']=$regpidcurr;
          $rec_mcu_dok[$i]['mpaid']=$newmpaid;

          //{{{ insert into mcu_dokter
          $sql="SELECT * FROM mcu_dokter WHERE 1=2";
          $rsdet=$base->dbquery($sql);

          $sql = $base->db->getInsertSQL($rsdet, $rec_mcu_dok[$i]);
          if($ok) $ok = $base->dbquery($sql);
        }

        $rpd->moveNext();

      }

      // MASUKKAN KE BILL
      $rec_bpr['regpid']      = $regpidcurr;
      $rec_bpr['bphid']       = 32;
      $rec_bpr['bill_id']     = $newmpaid;
      $rec_bpr['base_id']     = $r1->fields['mpid'];
      $rec_bpr['amount']      = $tarif_mcu - $tarif_mcu_pengurang;
      $rec_bpr['real_amount']   = $tarif_mcu - $tarif_mcu_pengurang;
      $rec_bpr['sales_rs']    = $tarif_mcu - $tarif_mcu_pengurang;
      $rec_bpr['sales_rs_orig']   = $tarif_mcu - $tarif_mcu_pengurang;
      $rec_bpr['numcount']    = 1;
      $rec_bpr['description']   = $r1->fields['paket_name']."(MCU)";
      $rec_bpr['modify_id']     = $create;
      $rec_bpr['create_id']     = $create;
      $rec_bpr['paket_id']    = $r1->fields['mpid'];

      # Account
      $coaid_header = $r1->fields['coaid'];
      $rec_bpr['coaid'] = $coaid_header;

      $sql = "SELECT * FROM bill_patient_row WHERE 1=2";
      $rs_bpr = $base->dbQuery($sql);
      $sqli = $base->db->getInsertSql($rs_bpr,$rec_bpr);
      #echo $sqli . '<br>';
      if($ok) $ok = $base->dbQuery($sqli);
      else break;

      $rec_mcf['mcfid'] = $r1->fields['mcfid'];
      $rec_mcf['regpid'] = $regpidcurr;
      $sql = "SELECT * FROM mcu_firm_d WHERE 1=2";
      $rs  = $base->dbquery($sql);
      $sqli = $base->db->getInsertSQL($rs, $rec_mcf);
      if($ok) $ok = $base->dbQuery($sqli);
      else break;

      # HAPUS MCU PASIEN PERUSAHAAN
      $sqli = "DELETE FROM mcu_pasien_perusahaan WHERE mpapid = $v";
      if($ok) $ok = $base->dbQuery($sqli);
      else break;
      }else{

      }
    }
    if (!$ok || $base->db->debug){
        $errmsg = $base->db->errorMsg();
        $base->db->rollbackTrans();

        $datas['status'] = 'failed';
        $datas['message'] = 'ERROR';
        die(json_encode($datas));
        $this->send_response($datas);

    } else {
				$base->db->commitTrans();
        $datas['status'] = 'success';
        $datas['message'] = 'OK';
				if($regpidcurr != ''){
					$no_regs = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = $regpidcurr ");
				}else{
					$no_regs = '';
				}
				$datas['no_registrasi'] = $no_regs;
				$datas['id_orde_lab'] = $newlocid;
				$datas['id_cabang'] = 4;
				die(json_encode($datas));
        $this->send_response($datas);

    }
    #$base->kcfg['soft_error'] = false;
	}

	function send_response($data = null, $message = 'OK', $status = true, $status_code = 200) /*{{{*/
	{
		$response = array();
		$response['status'] = $status ? 'success' : 'failed';
		$response['message'] = $message;
		$response['data'] = $data;

		die(json_encode($response));
	} /*}}}*/

	function _generateKodeBookingChatBot()
	{
		$tanggal = date("dmY"); // Format TanggalBulanTahun
		$randomStr = strtoupper(substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789"), 0, 4)); // 4 karakter acak
		return "CB{$tanggal}{$randomStr}";
	}

	// Function untuk Registrasi pasien perjanjian, jika pasien baru maka daftar dulu untuk mendapatkan RM
	function sub_act_pendaftaran_chatbot($base)
	{
		//$base->db->debug = true;
		$return_type = $this->get_var('return_type', 'json');
                $check_auth = $this->check_authorization($base, $return_type);

		//$check_auth = false;
		if ($check_auth == false) {

			// Ambil parameter umum
			//$jenis_pasien  = $this->get_var('jenis_pasien', '', 'txt'); // new_patient / old_patient
			$dsid          = $this->get_var('id_jadwal', '', 'txt');
			$tgl           = $this->get_var('tanggal', '', 'txt');
			$jam_janji     = $this->get_var('jam_janji', '', 'txt');
			$tgl_janji     = $tgl . ' ' . $jam_janji . ':00';
			$urutan        = $this->get_var('urutan', '', 'txt');

			$notes         = $this->get_var('notes', '', 'txt');
			$did           = $this->get_var('id_departemen', '', 'txt');

			$nik           = $this->get_var('no_ktp', '', 'txt');
			$tgl_lahir     = $this->get_var('tanggal_lahir', '', 'txt');

			$penjamin      = $this->get_var('penjamin', '', 'txt');

			$name        = $this->get_var('nama', '', 'txt');
   			$addr      = $this->get_var('alamat', '', 'txt');
			$birth_place_raw   = $this->get_var('tempat_lahir', '', 'txt');
			$sex_raw           = $this->get_var('jenis_kelamin', '', 'txt');
			$telp_raw          = $this->get_var('no_hp', '', 'txt');
			$email         = $this->get_var('email', '', 'txt');

			$unit = 'Chatbot';

			// Validasi dasar
			if (empty($dsid) || empty($did)) {
				throw new Exception("Departement dan Jadwal dokter harus dipilih");
			}

			if (empty($tgl) || empty($jam_janji) || empty($urutan)) {
                                throw new Exception("Tanggal, Jam, Dan urutan harus dipilih");
                        }

			if($penjamin == 1) {
				$penjamin = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_chatbot'");
			}


			// ============================
			// CEK PID DI TABEL PERSON
			// ============================
			$pid = $base->dbGetOne("SELECT pid FROM person WHERE nat_id_nr = '$nik' AND date_birth::date = '$tgl_lahir' AND pid > 0 ");

			// ============================
			// JIKA DATA PERSON DITEMUKAN
			// ============================
			if (!empty($pid)) {

				$data_person = $base->dbQuery("SELECT name_real,addr_str1,mobile_nr,birth_place,date_birth,sex FROM person WHERE pid = $pid");

				$nama        = $data_person->fields['name_real'];
				$alamat      = $data_person->fields['addr_str1'];
				$telp        = ($telp_raw != '') ? $telp_raw : $data_person->fields['mobile_nr'];
				$birth_place = $data_person->fields['birth_place'];
				$date_birth  = $data_person->fields['date_birth'];
				$sex         = $data_person->fields['sex'];

			}
			// ============================
			// JIKA DATA TIDAK DITEMUKAN
			// ============================
			else {

				$pid         = 0;
				$nama        = $name;
				$alamat      = $addr;
				$birth_place = $birth_place_raw;
				$date_birth  = $tgl_lahir;
				$sex         = $sex_raw;
				$telp        = $telp_raw;
			}


			// ============================
			//  Ambil Data Dokter
			// ============================
			$data_doctor = $base->dbQuery("
				SELECT did, pid 
				FROM doctor_schedule 
				WHERE dsid = {$dsid}
			");


			// ============================
			//  Insert ke perjanjian
			// ============================

			$data = [];
			$data['peid']       = $base->dbGetOne("SELECT NEXTVAL('perjanjian_peid_seq')");
			$data['pid']        = $pid;
			$data['nama']       = $nama;
			$data['alamat']     = $alamat;
			$data['telp']       = $telp;
			$data['birth_place']= $birth_place;
			$data['date_birth'] = $date_birth;
			$data['sex']        = $sex;

			$data['did']        = $data_doctor->fields['did'];
			$data['doctor_id']  = $data_doctor->fields['pid'];
			$data['create_id']  = $base->dbGetOne("SELECT pid FROM web_users w WHERE w.login_name = 'by.chatbot'");
			$data['dsid']       = $dsid;
			$data['notes']      = $notes;
			$data['asal_booking'] = $unit;
			$data['tipe_janji'] = 0;
			$data['ifirm_id'] = $penjamin;

			// Kode booking
			$data['kode_booking'] = $this->_generateKodeBookingChatBot();

			// Urutan
			/*$urutan = $base->dbGetOne("
				SELECT MAX(urutan) 
				FROM perjanjian 
				WHERE doctor_id = {$data_doctor->fields['pid']}
				AND dsid = {$dsid}
				AND DATE(tgl_janji) = '{$tgl}'
				") + 1;*/

			$data['urutan']   = $urutan;
			$data['no_urut']  = $urutan;
			$data['tgl_janji']= $tgl_janji;
			$data['mobile_nr']= $telp;
			$data['email']	  = $email;
			$data['nat_id_nr']= $nik;

			// Insert data
			$sql = "SELECT * FROM perjanjian WHERE 1=2";
			$rs = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSQL($rs, $data);
			$ok = $base->dbQuery($sqli);


			// ============================
			//  Response
			// ============================

			if ($ok) {

				$base->db->commitTrans();

				$logData = [
					'peid' => $data['peid'],
					'pid' => $pid,
					'kode_booking' => $data['kode_booking'],
					'response_json' => json_encode($data)
				];
				$sqlLog = "SELECT * FROM perjanjian_log WHERE 1=2";
				$rsLog = $base->dbQuery($sqlLog);
				$insertLog = $base->db->getInsertSQL($rsLog, $logData);
				$base->dbQuery($insertLog);

				$response = [
					'response' => 'success',
					'message' => 'data berhasil disimpan',
					'kode_booking' => $data['kode_booking'],
					'no_rm' => $pid,
				];

			} else {

				$base->db->rollBackTrans();

				$response = [
					'response' => 'failed',
					'message' => 'data gagal disimpan',
				];
			}

			// Output format
			if ($return_type == 'xml') {
				header('Content-Type: text/xml');
				die($this->set_data_xml_array($response));
			} else {
				header('Content-Type: application/json');
				die(json_encode($response));
			}
		}
	}

	function sub_get_qr_booking($base)
	{
		$return_type = $this->get_var('return_type', 'json');
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {	
			$kode = $this->get_var('kode_booking');

			if (empty($kode)) {
				header('Content-Type: application/json');
				die(json_encode(['response' => 'failed', 'message' => 'kode booking kosong']));
			}

			// Validasi kode booking
			$cek = $base->dbGetOne(
				"SELECT COUNT(*) FROM perjanjian WHERE kode_booking = '$kode'"
			);

			if ($cek == 0) {
				header('Content-Type: application/json');
				die(json_encode(['response' => 'failed', 'message' => 'kode booking tidak ditemukan']));
			}

			// ===========================================
			// 1. GENERATE QR CODE MENJADI FILE PNG
			// ===========================================
			require_once("classes/phpqrcode/phpqrcode.inc.php");

			$tempDir = $base->kcfg['basedir'] . "tmp/phpqrcode/";
			if (!is_dir($tempDir)) mkdir($tempDir, 0777, true);

			$qrFile = $tempDir . "qr_" . md5($kode) . ".png";

			// generate langsung ke file
			QRcode::png($kode, $qrFile, 'L', 4, 2);

			// pastikan file ada
			if (!file_exists($qrFile)) {
				header('Content-Type: application/json');
				die(json_encode([
					'response' => 'failed',
					'message' => 'gagal membuat QR code'
				]));
			}

			// ===========================================
			// 2. UPLOAD QR CODE KE SERVICE PUBLIK
			// ===========================================
			$curl = curl_init();

			curl_setopt_array($curl, array(
				CURLOPT_USERPWD => "terakorp:srvAn4nya@1KarIagnu5778",
				CURLOPT_URL => 'https://websrvp.teramedik.com/post_whatsapp',
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_POSTFIELDS => array(
					'file' => new CURLFILE($qrFile),
					'rsid' => 'sentramedika'
				),
			));

			$upload_resp = curl_exec($curl);
			curl_close($curl);

			$upload = json_decode($upload_resp, true);

			if (!isset($upload['url'])) {
				header('Content-Type: application/json');
				die(json_encode([
					'response' => 'failed',
					'message' => 'upload ke public storage gagal'
				]));
			}

			// URL publik
			$qr_public_url = $upload['url'];

			// ===========================================
			// 3. RETURN JSON KE CLIENT
			// ===========================================
			header('Content-Type: application/json');
			die(json_encode([
				'response' => 'success',
				'kode_booking' => $kode,
				'qr_url' => $qr_public_url
			]));
		}
	}

	//http://192.168.115.6/devel/index.php?mod=api&cmd=getProfileKonsol&doc_id=22&did=22&dsid=6379&date=2025-11-28
	/*
		Paramater
		from, nik, nama, tgl_lahir, pid_primary, pid_site
	*/
	function sub_getProfileKonsol($base) {
		$return_type = $this->get_var('return_type', 'json');
                $check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {

			LoadClass('modules.konsolidasi');
			$console = new konsolidasi($base);

			$dataPatient = $console->sub_searchDataPatient($base);

			return json_decode($dataPatient, true);
		}
	}

	function sub_getDepartment($base) /*{{{*/
	{
		//$base->db->debug = true;
		$return_type = $this->get_var('return_type', 'json');
		$from = $this->get_var('from');

	if ($from == 'tera') {
		$check_auth = false;
	} else {
		$check_auth = $this->check_authorization($base, $return_type);
	}

		$name_dept = strtolower($this->get_var('departemen','','txt'));

        $filter = "";
        if ($name_dept != '') {
        	$filter .= " AND lower(d.name_formal) LIKE '%$name_dept%' ";
        }

		if($check_auth == false) {
			$sql = "SELECT 
				d.did AS department_id,
				d.name_formal AS department
				FROM department d
				WHERE d.dept_type = '0' $filter
				AND d.is_del IS FALSE AND admit_outpatient = 't' AND is_mobile ='t'
				ORDER BY d.name_formal";

			$rs = $base->dbQuery($sql);

			$data = [];
            while (!$rs->EOF) {
                    $data[] = [
                            'department_id' => intval($rs->fields['department_id']),
                            'department'    => $rs->fields['department']
                    ];
                    $rs->MoveNext();
	    }

            if (empty($data)) {
                    $response = [
                            'success' => true,
                            'total'   => count($data),
                            'data'    => $data,
                            "message"  => "Data tidak ditemukan"
                    ];
            } else {
                    $response = [
                                'success' => true,
                                'total'   => count($data),
                                'data'    => $data
                    ];
            }

            // Output format XML / JSON
            if ($return_type == 'xml') {
                    header("Content-Type: text/xml");
                    die($this->set_data_xml_array($response));
            } else {
                    header("Content-Type: application/json");
                    die(json_encode($response));
            }
		}
	} /*}}}*/


	function sub_getDoctorByDepartment($base) /*{{{*/
	{
		//$base->db->debug = true;
		$return_type = $this->get_var('return_type', 'json');
        $check_auth = $this->check_authorization($base, $return_type);
		$name_dept = strtolower($this->get_var('departemen','','txt'));
        $name_doc = strtolower($this->get_var('dokter','','txt'));

		if($check_auth == false) {

			// Optional filter by department (jika dikirim)
			$did = $this->get_var('id_departemen','','txt');

			$filter = "";
			if ($did != '') {
				$filter = " AND c.did = {$did} ";
			}

			if ($name_dept != '') {
                $filter .= " AND lower(d.name_formal) LIKE '%$name_dept%' ";
            }

            if ($name_doc != '') {
                $filter .= " AND lower(a.name_real) LIKE '%$name_doc%' ";
            }

			$sql = "SELECT 
				a.is_doctor,
				a.name_real,
				a.pid AS doctor_id,
				b.is_discharged,
				b.empid,
				c.did AS department_id,
				d.name_formal AS department
				FROM person a
				INNER JOIN emp b ON a.pid = b.pid
				INNER JOIN doctor_dept c ON b.empid = c.empid
				LEFT JOIN department d ON c.did = d.did
				WHERE b.is_discharged = 'f'
				AND a.is_doctor = 't'
				AND b.is_doc_mobile = 't'
			{$filter}
			ORDER BY a.name_real
";

			$rs = $base->dbQuery($sql);

			$data = [];
			while (!$rs->EOF) {
				$data[] = [
					'doctor_id'     => intval($rs->fields['doctor_id']),
					'name'          => $rs->fields['name_real'],
					'department_id' => intval($rs->fields['department_id']),
					'department'    => $rs->fields['department']
				];
				$rs->MoveNext();
			}

			if (empty($data)) {
                    $response = [
                            'success' => true,
                            'total'   => count($data),
                            'data'    => $data,
                            "message"  => "Data tidak ditemukan"
                    ];
            } else {
                    $response = [
                            'success' => true,
                            'total'   => count($data),
                            'data'    => $data
                    ];
            }

            // Output format XML / JSON
            if ($return_type == 'xml') {
                    header("Content-Type: text/xml");
                    die($this->set_data_xml_array($response));
            } else {
                    header("Content-Type: application/json");
                    die(json_encode($response));
            }
		}
	} /*}}}*/

	function sub_getScheduleByDoctor($base)
	{ /*{{{*/
		//$base->db->debug = true;

		$return_type = $this->get_var('return_type', 'json');
		$from = $this->get_var('from', '', 'txt');

		if ($from == 'tera') {
			$check_auth = false;
		} else {
			$check_auth = $this->check_authorization($base, $return_type);
		}

		if($check_auth == false) {
			// Parameter input (opsional)
			$doctor_id   = $this->get_var('id_dokter');  // c.pid
			$departemen_id = $this->get_var('id_departemen'); // a.did
			$start_date = $this->get_var('start_date', date('Y-m-d'));
			$end_date   = $this->get_var('end_date', date('Y-m-d', strtotime('+14 days')));

			$today = date('Y-m-d');
			if ($start_date < $today) {
				$start_date = $today;
			}

			if ($end_date < $start_date) {
				$end_date = date('Y-m-d', strtotime($start_date . ' +14 days'));
			}

			$where = "WHERE 1=1 AND a.is_vip IS TRUE AND a.is_active IS TRUE";

			$where .= " AND NOT EXISTS (
				SELECT 1
				FROM doctor_unschedule du
				WHERE du.pid = a.pid
				AND g.tgl BETWEEN DATE(du.mulai) AND DATE(du.akhir)
				AND du.dsid_change IS NOT NULL
				AND (
					a.start_hour BETWEEN DATE_PART('hour', du.mulai)::int
					AND DATE_PART('hour', du.akhir)::int
				    )
			)";

			$where .= "
			AND NOT EXISTS (
				SELECT 1
				FROM perjanjian_tanggal_merah tm
				WHERE tm.tanggal = g.tgl
			)";

			$addJoin = "";
			$addSelect = "";

			if (!empty($doctor_id)) {
				$where .= " AND c.pid = {$doctor_id} ";
			}

			if (!empty($departemen_id)) {
				$where .= " AND a.did = {$departemen_id} ";
			}

			// Jika tanggal tidak kosong, Untuk kebutuhan cek jadwal 2 Minggu kedepan
			if (!empty($start_date) ) {
				$addSelect = ",TO_CHAR(g.tgl, 'DD Mon YYYY') AS tgl, g.tgl as tgl_raw
					, CASE WHEN g.weekday = 1 THEN 'Senin'
					WHEN g.weekday = 2 THEN 'Selasa'
					WHEN g.weekday = 3 THEN 'Rabu'
					WHEN g.weekday = 4 THEN 'Kamis'
					WHEN g.weekday = 5 THEN 'Jumat'
					WHEN g.weekday = 6 THEN 'Sabtu'
					WHEN g.weekday = 0 THEN 'Minggu'
					END AS nama_hari";
				$addJoin = "INNER JOIN (
					SELECT 
					d::date AS tgl,
					EXTRACT(DOW FROM d)::int AS weekday
					FROM generate_series('{$start_date}'::date, '{$end_date}'::date, INTERVAL '1 day') d
			) g ON g.weekday = a.weekday";
			}

			$sql = "SELECT a.dsid as id_jadwal,
				a.did AS id_departemen,
				b.name_formal AS departemen,
				c.pid AS doctor_id,
				c.name_real AS doc_name,
				a.is_vip,
				g.weekday,
				(LPAD(a.start_hour::VARCHAR,2,'0') || ':' || LPAD(a.start_minute::VARCHAR,2,'0')
				|| ' - ' ||
				LPAD(a.end_hour::VARCHAR,2,'0') || ':' || LPAD(a.end_minute::VARCHAR,2,'0')) AS jadwal
				$addSelect
				FROM doctor_schedule a
				INNER JOIN department b ON b.did = a.did
				INNER JOIN person c ON c.pid = a.pid AND c.is_del IS NOT TRUE
				$addJoin
			{$where}
			ORDER BY g.tgl, a.start_hour, a.start_minute";

			$rs = $base->dbQuery($sql);

			$data = [];

			$tanggal_raw = $rs->fields['tgl_raw'];
			$id_random = $rs->fields['id_jadwal'] . '_' . $tanggal_raw . '_' . $rs->fields['id_departemen'];

			while (!$rs->EOF) {
				$data[] = [
					"id"           =>  $rs->fields['id_jadwal'] . '_' .  $rs->fields['tgl_raw'] . '_' . $rs->fields['id_departemen'],
					"tanggal"       => $rs->fields['nama_hari'] . ', ' . $rs->fields['tgl'],
					"weekday"       => $rs->fields['weekday'],
					"id_jadwal"     => $rs->fields['id_jadwal'],
					"id_departemen" => $rs->fields['id_departemen'],
					"departemen"    => $rs->fields['departemen'],
					"jadwal"        => $rs->fields['jadwal'],
					"doctor_id"     => $rs->fields['doctor_id'],
					"doctor_name"   => $rs->fields['doc_name'],
					"is_vip"        => $rs->fields['is_vip'],
				];
				$rs->MoveNext();
			}

			// Jika tidak ada data
			if (empty($data)) {
				$response = [
					"response" => "failed",
					"message"  => "Data jadwal tidak ditemukan"
				];
			} else {
				$response = [
					"response" => "success",
					"message"  => "Data jadwal ditemukan",
					"data"     => $data
				];
			}

			// Output format XML / JSON
			if ($return_type == 'xml') {
				header("Content-Type: text/xml");
				die($this->set_data_xml_array($response));
			} else {
				header("Content-Type: application/json");
				die(json_encode($response));
			}
		}
	} /*}}}*/


	//http://192.168.115.6/devel/index.php?mod=api&cmd=apiKuotaPerjanjian&doc_id=22&did=22&dsid=6379&date=2025-11-28

	function sub_apiKuotaPerjanjian($base)
	{
		$return_type = $this->get_var('return_type', 'json');
		$from = $this->get_var('from', '', 'txt');

		if ($from == 'tera') {
			$check_auth = false;
		} else {
			$check_auth = $this->check_authorization($base, $return_type);
		}

		if ($check_auth == false) {

			// 1. Ambil parameter
			$doc_id = @intval($this->get_var('id_dokter'));
			$did    = @intval($this->get_var('id_departemen'));
			$dsid   = @intval($this->get_var('id_jadwal'));
			$date   = $this->get_var('tanggal');

			if ($date == '') {
				$date = date('Y-m-d');
			}

			// Clamp: tidak boleh pilih tanggal masa lalu
			$today = date('Y-m-d');
			if ($date < $today) {
				$date = $today;
			}

			list($year, $month, $day) = explode('-', $date);
			$tstamp  = mktime(0, 0, 0, $month, $day, $year);
			$numday  = date('w', $tstamp);

			// 2. Ambil data jadwal dokter
			$sql = "SELECT a.name_real, b.*
				FROM person a, doctor_schedule b
				WHERE a.pid  = b.pid
				AND b.pid    = {$doc_id}
				AND b.did    = {$did}
				AND b.weekday = {$numday}
				AND b.dsid   = {$dsid}";
			$rs = $base->dbQuery($sql);

			if ($rs->EOF) {
				header('Content-Type: application/json');
				echo json_encode(array(
					'success' => false,
					'message' => 'Jadwal tidak ditemukan'
				));
				exit;
			}

			// 3. Hitung kuota
			$sqm = "SELECT COUNT(p.peid) AS total_appointment, b.maks_pasien_perjanjian
				FROM doctor_schedule b
				LEFT JOIN regpatient a
				ON a.dsid = b.dsid
				AND a.doctor_id = b.pid
				AND DATE(a.reg_date) = '{$date}'
				LEFT JOIN perjanjian p
				ON p.dsid = b.dsid
				AND p.doctor_id = b.pid
				AND DATE(p.tgl_janji) = '{$date}'
				WHERE b.dsid = {$dsid}
				AND b.pid    = {$doc_id}
				GROUP BY b.maks_pasien_perjanjian";
			$r_quota = $base->dbQuery($sqm);

			$total_appointment      = 0;
			$maks_pasien_perjanjian = 0;
			if (!$r_quota->EOF) {
				$total_appointment      = intval($r_quota->fields['total_appointment']);
				$maks_pasien_perjanjian = intval($r_quota->fields['maks_pasien_perjanjian']);
			}
			$sisa_kuota = max($maks_pasien_perjanjian - $total_appointment, 0);

			// 4. Ambil data slot jadwal dokter
			$per_duration = $rs->fields['spare_time'];
			$shour        = $rs->fields['start_hour'];
			$ehour        = $rs->fields['end_hour'];
			$sminu        = $rs->fields['start_minute'];
			$eminu        = $rs->fields['end_minute'];

			if ($per_duration == '' || $per_duration < 1) {
				$per_duration = 10;
			}

			$start_time  = mktime($shour, $sminu, 0, $month, $day, $year);
			$finish_time = mktime($ehour, $eminu, 0, $month, $day, $year);

			$maks_pasien_perjanjian = 8; // hardcode contoh
			$walkin_quota           = 2;

			// =========================================================
			// BATCH QUERY: ambil semua slot yang sudah terisi sekaligus
			// berdasarkan urutan & dsid & tanggal — 1x query, bukan N kali
			// =========================================================
			$sql_booked = "
	    SELECT
		x.urutan,
		x.nama,
		x.is_janji
	    FROM (
		-- Dari regpatient (walk-in / registrasi langsung)
		SELECT
		    b.urutan,
		    (CASE WHEN d.pid = 0 THEN a.nama_bebas ELSE d.name_real END)
			|| ' '
			|| (CASE WHEN a.is_discharged = 't'
				 THEN '<font>[PASIEN PULANG]</font>'
				 ELSE ' ' END) AS nama,
		    'f' AS is_janji
		FROM regpatient a
		LEFT JOIN regpatient_sequence b
		    ON b.regpid = a.regpid
		    AND b.is_perjanjian = 'f'
		    AND a.is_inpatient  = 'f'
		INNER JOIN doctor_schedule c ON c.dsid = b.dsid
		LEFT JOIN person d ON d.pid = a.pid
		WHERE b.dsid         = {$dsid}
		AND DATE(b.reg_date) = '{$date}'

		UNION ALL

		-- Dari perjanjian (appointment)
		SELECT
		    a.urutan,
		    CASE WHEN d.pid = 0 THEN a.nama ELSE d.name_real END AS nama,
		    't' AS is_janji
		FROM perjanjian a
		INNER JOIN doctor_schedule c ON c.dsid = a.dsid
		LEFT JOIN person d ON d.pid = a.pid
		WHERE a.dsid          = {$dsid}
		AND DATE(a.tgl_janji) = '{$date}'
	    ) x
	    WHERE x.urutan IS NOT NULL
	";

			$rs_booked = $base->dbQuery($sql_booked);

			// Bangun lookup: [urutan => nama_pasien]
			$booked_map = array();
			while (!$rs_booked->EOF) {
				$urutan = intval($rs_booked->fields['urutan']);
				$nama   = $rs_booked->fields['nama'];
				// Terapkan style font merah seperti di fungsi lama
				$nama   = str_replace(
					'<font>',
					'<font color="red" style="font-weight:bold;margin-left:20px">',
					$nama
				);
				$booked_map[$urutan] = $nama;
				$rs_booked->MoveNext();
			}

			// =========================================================
			// LOOP SLOT — tanpa query DB, semua lookup dari $booked_map
			// =========================================================
			$now        = time();
			$slots      = array();
			$no         = 1;
			$add_minute = 0;

			while (true) {
				$next_time = mktime($shour, $sminu + $add_minute, 0, $month, $day, $year);
				$slot_end  = mktime($shour, $sminu + $add_minute + $per_duration, 0, $month, $day, $year);

				// Stop jika slot melewati jam praktik
				if ($slot_end > $finish_time) {
					break;
				}

				$jamToPrint = date('H:i', $next_time);

				// Cek apakah slot sudah lewat (hanya relevan untuk hari ini)
				$is_past_slot = ($date === $today) && ($next_time < $now);

				// Cek apakah slot sudah terisi (lookup array O(1))
				$nama_pasien = isset($booked_map[$no]) ? $booked_map[$no] : '';
				$is_terisi   = ($nama_pasien !== '');

				// Hitung posisi & jenis slot
				$posisi = (($no - 1) % ($maks_pasien_perjanjian + $walkin_quota)) + 1;

				if ($posisi <= $maks_pasien_perjanjian) {
					$jenis_slot = 'APPOINTMENT';
					$selectable = true;
				} elseif ($posisi <= ($maks_pasien_perjanjian + $walkin_quota)) {
					$jenis_slot = 'WALK-IN';
					$selectable = false;
				} else {
					$jenis_slot      = 'WAITING-LIST';
					$selectable      = false;
				}

				// Hanya masukkan slot yang: kosong + APPOINTMENT + tidak lewat waktu
				if (!$is_terisi && $jenis_slot === 'APPOINTMENT' && !$is_past_slot) {
					$slots[] = array(
						'no'           => $no,
						'jam'          => $jamToPrint,
						'status'       => 'kosong',
						'nama_pasien'  => '',
						'jenis'        => $jenis_slot,
						'selectable'   => $selectable,
						'waiting_list' => ($next_time > $finish_time) ? 't' : 'f',
					);
				}

				$add_minute += $per_duration;
				$no++;
			}

			// 5. Response
			$response = array(
				'success'                => true,
				'doctor_id'              => $doc_id,
				'did'                    => $did,
				'dsid'                   => $dsid,
				'tanggal'                => $date,
				'maks_pasien_perjanjian' => $maks_pasien_perjanjian,
				'total_appointment'      => $total_appointment,
				'sisa_kuota'             => $sisa_kuota,
				'slots'                  => $slots,
			);

			header('Content-Type: application/json');
			echo json_encode($response);
			exit;
		}
	}

	function sub_apiKuotaPerjanjian_hide($base) /*{{{*/
	{
		//$base->db->debug=true;
		$return_type = $this->get_var('return_type', 'json');
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {

			// 1. Ambil parameter
			$doc_id = @intval($this->get_var('id_dokter')); // pid dokter
			$did = @intval($this->get_var('id_departemen'));    // department id
			$dsid = @intval($this->get_var('id_jadwal'));   // doctor_schedule id
			$date = $this->get_var('tanggal');            // format: YYYY-MM-DD

			if ($date == '') {
				$date = date('Y-m-d');
			}

			list($year, $month, $day) = explode('-', $date);
			$tstamp = mktime(0, 0, 0, $month, $day, $year);
			$numday = date('w', $tstamp); // 0=Sunday, dst

			// 2. Ambil data jadwal dokternya
			$sql = "SELECT a.name_real, b.*
				FROM person a, doctor_schedule b
				WHERE a.pid = b.pid
				AND b.pid = {$doc_id}
				AND b.did = {$did}
				AND b.weekday = {$numday}
				AND b.dsid = {$dsid}";
			$rs = $base->dbQuery($sql);

			if ($rs->EOF) {
				header('Content-Type: application/json');
				echo json_encode([
					'success' => false,
					'message' => 'Jadwal tidak ditemukan'
				]);
				exit;
			}

			// 3. Hitung kuota per hari (bukan per slot)
			$sqm = "SELECT COUNT(p.peid) AS total_appointment,b.maks_pasien_perjanjian
				FROM doctor_schedule b
				LEFT JOIN regpatient a ON a.dsid = b.dsid AND a.doctor_id = b.pid AND DATE(a.reg_date) = '{$date}'
				LEFT JOIN perjanjian p ON p.dsid = b.dsid AND p.doctor_id = b.pid AND DATE(p.tgl_janji) = '{$date}'
				WHERE b.dsid = {$dsid} 
	  			AND b.pid  = {$doc_id}
				GROUP BY b.maks_pasien_perjanjian";
			$r_quota = $base->dbQuery($sqm);
			$total_appointment = 0;
			$maks_pasien_perjanjian = 0;
			if (!$r_quota->EOF) {
				$total_appointment = intval($r_quota->fields['total_appointment']);
				$maks_pasien_perjanjian = intval($r_quota->fields['maks_pasien_perjanjian']);
			}
			$sisa_kuota = max($maks_pasien_perjanjian - $total_appointment, 0);

			// 4. Generate slot-slot waktu seperti di function lama
			$per_duration = $rs->fields['spare_time'];
			$shour = $rs->fields['start_hour'];
			$ehour = $rs->fields['end_hour'];
			$sminu = $rs->fields['start_minute'];
			$eminu = $rs->fields['end_minute'];

			if ($per_duration == '' || $per_duration < 1) {
				$per_duration = 10;
			}

			$start_time = mktime($shour, $sminu, 0, $month, $day, $year);
			$finish_time = mktime($ehour, $eminu, 0, $month, $day, $year);
			$end_day = mktime(23, 50, 0, $month, $day, $year);

			$minute = $sminu;
			$add_minute = 0;
			$next_time = 0;
			$no = 1;

			$maks_pasien_perjanjian = 8; // contoh: 8
			$walkin_quota = 2;                                                            // contoh: 2
			$total_quota = $maks_pasien_perjanjian + $walkin_quota;

			$slots = [];
			$no = 1;

			while (true) {
				//$next_time = mktime($shour, $minute + $add_minute, 0, $month, $day, $year);
				//$until_time = mktime($shour, $minute + $add_minute + $per_duration, 0 - 1, $month, $day, $year);

				// hitung waktu mulai slot
				$next_time = mktime($shour, $minute + $add_minute,0,$month,$day,$year);

				// hitung waktu selesai slot
				$slot_end = mktime($shour,$minute + $add_minute + $per_duration, 0, $month,$day, $year);

				// STOP jika slot melewati jam praktik
				if ($slot_end > $finish_time) {
					break;
				}

				$jamToPrint = date('H:i', $next_time);
				$startToPrint = date('H:i', $start_time);
				$finishToPrint = date('H:i', $finish_time);

				$add_minute += $per_duration;

				// fungsi lama untuk cek apakah slot ada pasien
				loadclass('modules.person.patient.jadwal_dokter');
				$ds = new jadwal_dokter($base);
				$pasien = $ds->check_slot_time_boo(
					$base,
					$doc_id,
					$did,
					$next_time,
					$until_time,
					$rs->fields['dsid'],
					$no
				);

				// HITUNG POSISI SLOT DALAM BATCH 10 SLOT
				$posisi = (($no - 1) % ($maks_pasien_perjanjian + $walkin_quota)) + 1;

				if ($posisi <= $maks_pasien_perjanjian) {
					$jenis_slot = 'APPOINTMENT';
					$selectable = true;
				} elseif ($posisi <= ($maks_pasien_perjanjian + $walkin_quota)) {
					$jenis_slot = 'WALK-IN';
					$selectable = false;
				} else {
					$jenis_slot = 'WAITING-LIST';
					$selectable = false;
				}


				// flag waiting list
				$waiting_list = ($next_time > $finish_time) ? 't' : 'f';

				$slots[] = [
					'no' => $no,
					'jam' => $jamToPrint,
					'status' => ($pasien['name'] != '' ? 'terisi' : 'kosong'),
					'nama_pasien' => $pasien['name'],
					'jenis' => $jenis_slot,   // APPOINTMENT / WALK-IN / WAITING-LIST
					'selectable' => $selectable, 
					'waiting_list' => $waiting_list
				];

				$no++;
			}

			// FILTER: hanya tampil slot kosong & jenis APPOINTMENT
			$slots = array_filter($slots, function($s) {
				return $s['status'] === 'kosong' && $s['jenis'] === 'APPOINTMENT';
			});

			$slots = array_values($slots);

			// 5. Kembalikan response JSON
			$response = [
				'success' => true,
				'doctor_id' => $doc_id,
				'did' => $did,
				'dsid' => $dsid,
				'tanggal' => $date,
				'maks_pasien_perjanjian' => $maks_pasien_perjanjian,
				'total_appointment' => $total_appointment,
				'sisa_kuota' => $sisa_kuota,
				'slots' => $slots
			];

			header('Content-Type: application/json');
			echo json_encode($response);
			exit;
		}
	} /*}}}*/

	function cleanRow($row) {
		$clean = [];
		foreach ($row as $key => $value) {
			if (!is_int($key)) {   // hapus index numerik
				$clean[$key] = $value;
			}
		}
		return $clean;
	}

	function sub_appoinment($base)
	{
		//$base->db->debug = true;

		$return_type = $this->get_var('return_type', 'json');
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {

			$action      = $this->get_var('action', '', 'txt'); // list_appoinment | cancel_appoinment | conf_appoinment

			if (empty($action)) {
				die(json_encode(['response' => 'failed', 'message' => 'Parameter action wajib diisi']));
			}

			switch ($action) {

				// ======================================================
				// 1. LIST APPOINTMENT
				// ======================================================
			case 'list_appoinment':

				$dsid        = $this->get_var('id_jadwal', '', 'txt');
				$tgl1        = $this->get_var('tanggal_janji', '', 'txt');
				$tgl_dari    = $this->get_var('start_date', '', 'txt');
				$tgl_sampai  = $this->get_var('end_date', '', 'txt');

				$sql = "
					SELECT p.peid as id_perjanjian, p.nama as nama_pasien,
						TO_CHAR(p.tgl_janji, 'DD-MM-YYYY') AS tanggal_janji,
						d.name_formal AS nama_departemen,
						doc.name_real AS nama_dokter,
						p.dsid AS id_jadwal,
						p.kode_booking
					FROM perjanjian p
					LEFT JOIN department d ON p.did = d.did
					LEFT JOIN person doc ON p.doctor_id = doc.pid
					WHERE 1=1 AND p.kode_booking LIKE 'CB%'
				";

				// Filter dsid
				if (!empty($dsid)) {
					$sql .= " AND p.dsid = '{$dsid}'";
				}

				// Filter tanggal tunggal
				if (!empty($tgl1)) {
					$sql .= " AND p.tgl_janji::date = '{$tgl1}'";
				}

				// Filter range tanggal
				if (!empty($tgl_dari) && !empty($tgl_sampai)) {
					$sql .= " AND p.tgl_janji::date BETWEEN '{$tgl_dari}' AND '{$tgl_sampai}' ";
				}

				// Eksekusi
				$rs = $base->dbQuery($sql);
				$data = [];

				while (!$rs->EOF) {
					$row = $rs->fields;
					$clean = $this->cleanRow($row);
					$data[] = $clean;
					$rs->MoveNext();
				}

				$response = [
					'response' => 'success',
					'jumlah'   => count($data),
					'data'     => $data
				];

				break;


				// ======================================================
				// 2. CANCEL APPOINTMENT
				// ======================================================
			case 'cancel_appoinment':

				$kode_booking = $this->get_var('kode_booking', '', 'txt');
				$alasan       = $this->get_var('alasan', '', 'txt');
				$alasan 	  = "Cancel By WhatsApp";

				if (empty($kode_booking)) {
					die(json_encode(['response' => 'failed', 'message' => 'kode_booking wajib diisi']));
				}

				// Ambil peid & pid
				$row = $base->dbQuery("
					SELECT peid, pid 
					FROM perjanjian 
					WHERE kode_booking = '$kode_booking'
				");

				if ($row->EOF) {
					die(json_encode(['response' => 'failed', 'message' => 'Kode booking tidak ditemukan']));
				}

				$peid = $row->fields['peid'];
				$pid  = $row->fields['pid'];

				// Update cancel flag
				$base->dbQuery("UPDATE perjanjian SET cancel_from = 'whatsapp' WHERE peid = {$peid}");

				$user_delete = $base->dbGetOne("SELECT pid FROM web_users w WHERE w.login_name = 'by.chatbot'");

				// Backup perjanjian
				$sql_backup = "
					INSERT INTO perjanjian_for_backup
					SELECT {$user_delete}, NOW(), '{$alasan}', *
					FROM perjanjian 
					WHERE peid = '{$peid}'
				";
				$base->dbQuery($sql_backup);

				// Hapus perjanjian
				$base->dbQuery("DELETE FROM perjanjian WHERE peid = {$peid}");

				$response = [
					'response' => 'success',
					'message'  => "Appointment berhasil dibatalkan"
				];

				break;


				// ======================================================
				// 3. KONFIRMASI KEHADIRAN
				// ======================================================
			case 'conf_appoinment':

				$kode_booking = $this->get_var('kode_booking', '', 'txt');

				if (empty($kode_booking)) {
					die(json_encode(['response' => 'failed', 'message' => 'kode_booking wajib diisi']));
				}

				// Ambil PEID
				$peid = $base->dbGetOne("
					SELECT peid 
					FROM perjanjian 
					WHERE kode_booking = '$kode_booking'
				");

				if (empty($peid)) {
					die(json_encode(['response' => 'failed', 'message' => 'Kode booking tidak ditemukan']));
				}

				// Insert ke histori
				$sql_hist = "
					INSERT INTO histori_konf_call(peid, pid_call, create_time)
					VALUES ($peid, 'WA Chatbot', NOW())
				";
				$base->dbQuery($sql_hist);

				$response = [
					'response' => 'success',
					'message'  => "Konfirmasi kehadiran berhasil dicatat"
				];

				break;


				// ======================================================
				// Action tidak dikenal
				// ======================================================
			default:
				$response = ['response' => 'failed', 'message' => 'Action tidak dikenali'];
			}

			// ================================
			// OUTPUT RESPONSE
			// ================================
			if ($return_type == 'xml') {
				header('Content-Type: text/xml');
				die($this->set_data_xml_array($response));
			} else {
				header('Content-Type: application/json');
				die(json_encode($response));
			}
		}
	}
	
	// Untuk get data jadwal yang dokternya cuti dan jadwal dengan tanggal merah
	function sub_getDoctorUnavailableSchedule($base)
	{
		//$base->db->debug=true;
		$return_type = $this->get_var('return_type', 'json');

		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {

			// tanggal otomatis
			$start_date = date('Y-m-d');
			$end_date   = date('Y-m-d', strtotime('+2 months'));

			$doctor_id     = $this->get_var('id_dokter');
			$departemen_id = $this->get_var('id_departemen');

			$where = "WHERE a.is_vip IS TRUE";

			$where .= "
			AND (
				EXISTS (
					SELECT 1 FROM doctor_unschedule du
					WHERE du.pid = a.pid
					AND g.tgl BETWEEN DATE(du.mulai) AND DATE(du.akhir)
				)
				OR
				EXISTS (
					SELECT 1 FROM perjanjian_tanggal_merah tm
					WHERE tm.tanggal = g.tgl
				)
			)
		";

			if (!empty($doctor_id)) {
				$where .= " AND c.pid = {$doctor_id} ";
			}

			if (!empty($departemen_id)) {
				$where .= " AND a.did = {$departemen_id} ";
			}

			$addJoin = "
			INNER JOIN (
				SELECT
					d::date AS tgl,
					CASE
						WHEN EXTRACT(DOW FROM d)::int = 0 THEN 7
						ELSE EXTRACT(DOW FROM d)::int
					END AS weekday
				FROM generate_series(
					'{$start_date}'::date,
					'{$end_date}'::date,
					INTERVAL '1 day'
				) d
			) g ON g.weekday = a.weekday
		";

			$sql = "
			SELECT
				a.dsid,
				a.did,
				b.name_formal AS departemen,
				c.pid AS doctor_id,
				c.name_real AS doctor_name,
				g.tgl,
				a.weekday,
				CASE  WHEN g.weekday = 0 THEN 'Minggu'
							WHEN g.weekday = 1 THEN 'Senin'
							WHEN g.weekday = 2 THEN 'Selasa'
							WHEN g.weekday = 3 THEN 'Rabu'
							WHEN g.weekday = 4 THEN 'Kamis'
							WHEN g.weekday = 5 THEN 'Jumat'
							WHEN g.weekday = 6 THEN 'Sabtu'
						END AS nama_hari,
				CASE
					WHEN EXISTS (
						SELECT 1 FROM doctor_unschedule du
						WHERE du.pid = a.pid
						AND g.tgl BETWEEN DATE(du.mulai) AND DATE(du.akhir)
					) THEN 'CUTI'
					WHEN EXISTS (
						SELECT 1 FROM perjanjian_tanggal_merah tm
						WHERE tm.tanggal = g.tgl
					) THEN 'TANGGAL_MERAH'
				END AS unavailable_reason
			FROM doctor_schedule a
			JOIN department b ON b.did = a.did
			JOIN person c ON c.pid = a.pid AND c.is_del IS NOT TRUE
			{$addJoin}
			{$where}
			ORDER BY g.tgl, c.name_real
		";

			$rs = $base->dbQuery($sql);
			$data = [];

			while (!$rs->EOF) {
				$data[] = [
					"tanggal"       => $rs->fields['tgl'],
					"dsid"     	=> $rs->fields['dsid'],
					"did" 		=> $rs->fields['did'],
					"weekday"       => $rs->fields['nama_hari'],
					"departemen"    => $rs->fields['departemen'],
					"doctor_name"   => $rs->fields['doctor_name'],
					"alasan"        => $rs->fields['unavailable_reason'],
				];
				$rs->MoveNext();
			}

			header("Content-Type: application/json");
			echo json_encode([
				'status'  => empty($data) ? 'failed' : 'success',
				'message' => empty($data) ? 'Data tidak ditemukan' : 'Data berhasil diambil',
				'range'   => [
					'start' => $start_date,
					'end'   => $end_date
				],
				'data'    => $data
			]);
			exit;
		}
	}

	function sub_sf_add_referrer_and_firm($base){
		# $base->db->debug = 1;

		// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] START
		// Log setiap request masuk dari Salesforce (sukses maupun gagal) ke salesforce_api_log.
		// Dipasang lewat ob_start() + register_shutdown_function() supaya kepasang di SATU titik saja,
		// otomatis kena di titik keluar manapun (die() di baris manapun di bawah), tanpa perlu ubah tiap titik satu-satu.
		$raw_request_body = file_get_contents("php://input");
		$this_ref = $this;
		ob_start();
		register_shutdown_function(function() use ($base, $this_ref, $raw_request_body){
			$response_body = ob_get_clean();
			$decoded = json_decode($response_body, true);
			$is_success = is_array($decoded) && isset($decoded['response']) && $decoded['response'] == 'success';
			$message = is_array($decoded) && isset($decoded['message']) ? $decoded['message'] : null;
			$this_ref->log_salesforce_api($base, 'inbound', 'add_referrer_and_firm', 'sf_add_referrer_and_firm', $raw_request_body, null, $is_success, $response_body, $message);
			echo $response_body;
		});
		// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END

		$data_json = json_decode($raw_request_body, true);
		if (!is_array($data_json) || empty($data_json)) {
			$data_json = $_POST;
		}
		foreach($data_json as $key => $data){
			$this->Q[$key] = $data;
		}

		$return_type = $this->get_var('return_type', 'json');
		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth != false) {
			return;die();
		}

		# payload wajib array: institutions[] dan/atau contact[], masing-masing item divalidasi & diproses dengan aturan yang sama seperti sebelumnya
		# contact diproses lebih dulu supaya plid-nya sudah tersedia saat institutions bersegment DOKTER butuh parent_id
		# NB: ambil dari $this->Q (bukan $data_json) karena di production payload sudah otomatis masuk ke $this->Q duluan,
		# sedangkan $data_json hasil parse php://input bisa kosong di production (baru kepakai di local)
		$items = array();
		if(isset($this->Q['contact']) && is_array($this->Q['contact'])){
			foreach($this->Q['contact'] as $idx => $item){
				$items[] = array('source' => 'contact', 'index' => $idx, 'data' => $item);
			}
		}
		if(isset($this->Q['institutions']) && is_array($this->Q['institutions'])){
			foreach($this->Q['institutions'] as $idx => $item){
				$items[] = array('source' => 'institutions', 'index' => $idx, 'data' => $item);
			}
		}

		if(empty($items)){
			header('Content-Type: application/json');
			die(json_encode(['response'=>'failed', 'message'=>"Harap mengisi minimal salah satu dari 'institutions' atau 'contact'."]));
		}

		# data perujuk tertentu yang bisa memiliki child
		$referral_has_child = $base->dbGetOne("SELECT string_agg(rdid::varchar, ',') FROM referrer_dept WHERE code IN ('DOKTER','AGENT')");
		if($referral_has_child) $referral_has_child = explode(',', $referral_has_child);
		else $referral_has_child = array();

		$institutions_has_parent = false;
		# check apakah data contact merupakan DOKTER / AGENT
		# jika iya maka data instructions merupakan ada dari data contact
		foreach($items as $item){
			$item_segment = isset($item['data']['segment']) ? $item['data']['segment'] : null;
			if($item['source'] == 'contact' && $item_segment !== null && in_array($item_segment, $referral_has_child)){
				$institutions_has_parent = true;
			}
		}

		if($institutions_has_parent){
			$contact_count = 0;
			$contact_item = null;
			foreach($items as $item){
				if($item['source'] == 'contact'){
					$contact_count++;
					$contact_item = $item;
				}
			}
			if($contact_count != 1){
				header('Content-Type: application/json');
				die(json_encode(['response'=>'failed', 'message'=>"Data 'contact' tidak boleh lebih atau kurang dari 1."]));
			}
			$contact_referral = isset($contact_item['data']['referral']) ? $contact_item['data']['referral'] : null;
			if($contact_referral != true){
				header('Content-Type: application/json');
				die(json_encode(['response'=>'failed', 'message'=>"Item 'contact' harus memiliki referral=true agar bisa dijadikan parent untuk institutions bersegment DOKTER."]));
			}
		}

		# akun sistem yang dipakai sebagai create_id untuk insert baru (perujuk_luar, mst_insurance, mst_coorporate_insurance)
		$api_salesforce_pid = $base->dbGetOne("SELECT pid FROM web_users WHERE login_name = 'user_api_salesforce'");

		$base->db->beginTrans();
		$all_success = true;
		$results = array();
		$contact_dokter_plid = null;

		$segment_contact = null;
		foreach($items as $item){
			$item_label = "[{$item['source']}:{$item['index']}]";
			$this->Q = is_array($item['data']) ? $item['data'] : array();

			# parameter yang memang required antara keduanya (firm dan referrer)
			$validate = $this->_validasi_mandatory_request(array(
				'name' => 'required|string',
				'segment' => 'required|number',
				'phone_number' => 'required|string',
				'address' => 'required|string',

				'referral' => 'boolean',
				'guarantor' => 'boolean',

				# required if referral true
				'specialist_id' => 'required_if:referral,true|number',
			));

			if($validate['error'] == true){
				$base->db->rollbackTrans();
				header('Content-Type: application/json');
				die(json_encode(['response'=>'failed', 'message'=>"$item_label ".$validate['message']]));
			}

			# di kita ini adalah rdid
			$referral = $this->get_var('referral', false, 'txt');
			$guarantor = $this->get_var('guarantor', false, 'txt');

			# ini wajib karena yang menentukan bakal insert kemana
			if($referral != true && $guarantor != true){
				$base->db->rollbackTrans();
				header('Content-Type: application/json');
				die(json_encode(['response'=>'failed', 'message'=>"$item_label Harap mengisi salah satu antara Referral / Guarantor."]));
			}

			$segment = $this->get_var('segment', null, 'int');
			$segment_has_sub = false;
			if($referral == true){
				$get_faskes_komunitas = $base->dbGetOne("SELECT STRING_AGG(rdid::varchar, ',') FROM referrer_dept WHERE code IN ('FASKES', 'KOMUNITAS')");
				$arr_faskes_komunitas = explode(',', $get_faskes_komunitas);
				$segment_has_sub = in_array($segment, $arr_faskes_komunitas);
				$valid = array(
	                                'tipe_perujuk' => 'required_if:segment,'.$get_faskes_komunitas.'|number',
	                        );
				$validate = $this->_validasi_mandatory_request($valid);

				if($validate['error'] == true){
					$base->db->rollbackTrans();
	                                header('Content-Type: application/json');
	                                die(json_encode(['response'=>'failed', 'message'=>"$item_label ".$validate['message']]));
	                        }
			}

			if($item['source'] == 'contact' && $segment_contact == null) $segment_contact = $this->get_var('segment', null, 'int');
			$name = $this->get_var('name', null, 'txt');
	                $phone_number = $this->get_var('phone_number', null, 'txt');
			$address = $this->get_var('address', null, 'txt');
			$tipe_perujuk = $this->get_var('tipe_perujuk', null, 'int');
			$specialist_id = $this->get_var('specialist_id', null, 'int');
			$referral_id = $this->get_var('referral_id', null, 'int');
			$guarantor_id = $this->get_var('guarantor_id', null, 'int');

			if($segment_has_sub){
				$rdid = $tipe_perujuk;
				$err_message = "Tipe Perujuk";
				$addSqlSegment = "AND parent_id = $segment";
			} else {
				$rdid = $segment;
				$err_message = "Segment";
				$addSqlSegment = "AND parent_id IS NULL";
			}

			# check yang dimasukan tersedia di tera
			$check_segment = $base->dbQuery("SELECT * FROM referrer_dept WHERE rdid = $rdid AND is_active IS TRUE $addSqlSegment");
			if($check_segment->EOF){
				$base->db->rollbackTrans();
				header('Content-Type: application/json');
	                        die(json_encode(['response'=>'failed', 'message'=>"$item_label $err_message '$rdid' tidak tersedia di masterda Teramedik."]));
			}

			/* VALIDASI specialist_id
			 * mengambil dari database, setiap site beda beda.
			 * */
			if($specialist_id){
				$rs_specialist = $base->dbQuery("SELECT msid FROM mst_specialist WHERE msid = $specialist_id");
				if($rs_specialist->EOF){
					$base->db->rollbackTrans();
					header('Content-Type: application/json');
	                        	die(json_encode(['response'=>'failed', 'message'=>"$item_label Specialist ID '$specialist_id' tidak tersedia di masterda Teramedik."]));
				}
			}

			$referral_res = null;
			$guarantor_res = null;

			if($guarantor == true){
				// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] START
				# tabel tujuan guarantor: FASKES/PERUSAHAAN/CORPORATE_INSURANCE/PRIVATE_INSURANCE -> mst_coorporate_insurance
				// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] END
				$segment_code = $base->dbGetOne("SELECT code FROM referrer_dept WHERE rdid = $segment");

				if(in_array($segment_code, array('FASKES','PERUSAHAAN','CORPORATE_INSURANCE','PRIVATE_INSURANCE'))){
					$guarantor_table = 'mst_coorporate_insurance';
					$guarantor_pk = 'mcid';
					$guarantor_name_col = 'coorporate_name';
				} else {
					$base->db->rollbackTrans();
					header('Content-Type: application/json');
					die(json_encode(['response'=>'failed', 'message'=>"$item_label Segment harus salah satu dari FASKES/PERUSAHAAN/CORPORATE_INSURANCE/PRIVATE_INSURANCE untuk bisa diproses sebagai guarantor."]));
				}

				$rec = array();
				$rec[$guarantor_name_col] = $name;
				$rec['phone_number'] = $phone_number;
				$rec['address'] = $address;

				if($guarantor_id){
					// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] START
					# guarantor_id = mcid (mst_coorporate_insurance)
					// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] END
					$rs_guarantor = $base->dbQuery("SELECT * FROM {$guarantor_table} WHERE {$guarantor_pk} = {$guarantor_id}");
					if($rs_guarantor->EOF){
						$base->db->rollbackTrans();
						header('Content-Type: application/json');
						die(json_encode(['response'=>'failed', 'message'=>"$item_label Guarantor ID '$guarantor_id' tidak ditemukan."]));
					}

					$rec[$guarantor_pk] = $guarantor_id;
					$sqli = $base->db->getUpdateSQL($rs_guarantor, $rec);
				} else {
					# tabel ini tidak pakai sequence, ikuti konvensi yang sudah ada (MAX+1) di modul penjamin
					$rec[$guarantor_pk] = $base->dbGetOne("SELECT COALESCE(MAX({$guarantor_pk}), 0) + 1 FROM {$guarantor_table}");
					$rec['create_id'] = $api_salesforce_pid;

					$rs = $base->dbQuery("SELECT * FROM {$guarantor_table} WHERE 1=2");
					$sqli = $base->db->getInsertSQL($rs, $rec);
				}

				# supaya dbQuery tidak perlu running string kosong
				if($sqli) $ok = $base->dbQuery($sqli);
				else $ok = true;

				$segment_name = $base->dbGetOne("SELECT deptname FROM referrer_dept WHERE rdid = $segment");

				# nama field di response disamakan dengan nama field request, bukan nama kolom DB internal
				$guarantor_res['record'] = array(
					'guarantor_id' => $rec[$guarantor_pk],
					'name' => $rec[$guarantor_name_col],
					'phone_number' => $rec['phone_number'],
					'address' => $rec['address'],
					'segment' => $segment,
					'segment_name' => $segment_name,
				);
				if($ok){
					$guarantor_res['status'] = 'Success';
				} else {
					$guarantor_res['status'] = 'Failed';
					$all_success = false;
				}
			}

			# insert referral independen dari hasil insert guarantor di atas
			if($referral == true){
				$rec = array();
				$rec['nama'] = $name;
				$rec['telp'] = $phone_number;
				$rec['specialist_id'] = $specialist_id;
				$rec['tipe_perujuk'] = $rdid;

				if($referral_id){
					# referral_id = plid. pastikan datanya memang ada sebelum diupdate
					$rs_referral = $base->dbQuery("SELECT * FROM perujuk_luar WHERE plid = $referral_id");
					if($rs_referral->EOF){
						$base->db->rollbackTrans();
						header('Content-Type: application/json');
						die(json_encode(['response'=>'failed', 'message'=>"$item_label Referral ID '$referral_id' tidak ditemukan."]));
					}

					$rec['plid'] = $referral_id;
					$sqli = $base->db->getUpdateSQL($rs_referral, $rec);
				} else {
					$rec['plid'] = $base->dbGetOne("select nextval('perujuk_luar_plid_seq')");
					$rec['create_id'] = $api_salesforce_pid;

					$rs = $base->dbQuery("SELECT * FROM perujuk_luar WHERE 1=2");
					$sqli = $base->db->getInsertSQL($rs,$rec);
				}

				# supaya dbQuery tidak perlu running string kosong
                                if($sqli) $ok = $base->dbQuery($sqli);
                                else $ok = true;

				$rdid_name = $base->dbGetOne("SELECT deptname FROM referrer_dept WHERE rdid = ".$rec['tipe_perujuk']);

				# nama field di response disamakan dengan nama field request, bukan nama kolom DB internal
				$referral_res['record'] = array(
					'referral_id' => $rec['plid'],
					'name' => $rec['nama'],
					'phone_number' => $rec['telp'],
					'specialist_id' => $rec['specialist_id'],
					'segment' => $rec['tipe_perujuk'],
					'segment_name' => $rdid_name,
				);
				if($ok){
					$referral_res['status'] = 'Success';
					if($item['source'] == 'contact'){
						$contact_dokter_plid = $rec['plid'];
					}

					# kalo segment pada contact merupakan DOKTER/PRIVATE_INSURANCE, institutions yang merupakan referral di-mapping many-to-many ke contact lewat perujuk_luar_relasi
					if($item['source'] == 'institutions' && in_array($segment_contact, $referral_has_child) && $contact_dokter_plid){
						$plid_parent = $contact_dokter_plid;
						$plid_child = $rec['plid'];

						if($plid_parent == $plid_child){
							$base->db->rollbackTrans();
							header('Content-Type: application/json');
							die(json_encode(['response'=>'failed', 'message'=>"$item_label Data institutions dan contact tidak boleh merujuk ke perujuk_luar yang sama."]));
						}

						$check_pair = $base->dbQuery("SELECT plrid FROM perujuk_luar_relasi WHERE plid_parent = $plid_parent AND plid_child = $plid_child");
						if($check_pair->EOF){
							# child tidak boleh sudah jadi parent di tempat lain, parent tidak boleh sudah jadi child di tempat lain (jaga relasi tetap 2 level)
							$check_child_as_parent = $base->dbQuery("SELECT plrid FROM perujuk_luar_relasi WHERE plid_parent = $plid_child AND is_del IS NOT TRUE");
							if(!$check_child_as_parent->EOF){
								$base->db->rollbackTrans();
								header('Content-Type: application/json');
								die(json_encode(['response'=>'failed', 'message'=>"$item_label Data institutions ini sudah menjadi parent di mapping lain, tidak bisa dijadikan child."]));
							}

							$check_parent_as_child = $base->dbQuery("SELECT plrid FROM perujuk_luar_relasi WHERE plid_child = $plid_parent AND is_del IS NOT TRUE");
							if(!$check_parent_as_child->EOF){
								$base->db->rollbackTrans();
								header('Content-Type: application/json');
								die(json_encode(['response'=>'failed', 'message'=>"$item_label Data contact ini sudah menjadi child di mapping lain, tidak bisa dijadikan parent."]));
							}

							$rec_relasi = array();
							$rec_relasi['plrid'] = $base->dbGetOne("select nextval('perujuk_luar_relasi_plrid_seq')");
							$rec_relasi['plid_parent'] = $plid_parent;
							$rec_relasi['plid_child'] = $plid_child;

							$rs_relasi = $base->dbQuery("SELECT * FROM perujuk_luar_relasi WHERE 1=2");
							$sqli_relasi = $base->db->getInsertSQL($rs_relasi, $rec_relasi);
							$ok_relasi = $base->dbQuery($sqli_relasi);
							if(!$ok_relasi){
								$all_success = false;
							}
						}
					}
				} else {
					$referral_res['status'] = 'Failed';
					$all_success = false;
				}
			}

			// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] START
			# segment PERUSAHAAN / CORPORATE_INSURANCE + referral = true: guarantor (mcid) & referral (plid) dari item yang
			# sama di-mapping 1 ke 1 lewat perujuk_luar_perusahaan_relasi (upsert, aturan sama dengan Master Corporate Insurance):
			# - guarantor = true  -> mcid hasil insert/update guarantor di atas
			# - guarantor = false -> pakai guarantor_id (jika diisi), wajib ada di mst_coorporate_insurance
			# - guarantor_id / referral_id yang diisi tapi tidak ada di DB sudah menggagalkan seluruh proses di atas (rollback)
			$mapping_res = null;
			$segment_code_mapping = $segment_has_sub ? null : $check_segment->fields['code'];
			if($referral == true && in_array($segment_code_mapping, array('PERUSAHAAN','CORPORATE_INSURANCE')) && $referral_res['status'] == 'Success'){
				$mapping_mcid = null;
				if($guarantor == true){
					if($guarantor_res['status'] == 'Success') $mapping_mcid = $guarantor_res['record']['guarantor_id'];
				} else if($guarantor_id){
					$check_guarantor = $base->dbGetOne("SELECT mcid FROM mst_coorporate_insurance WHERE mcid = {$guarantor_id}");
					if(!$check_guarantor){
						$base->db->rollbackTrans();
						header('Content-Type: application/json');
						die(json_encode(['response'=>'failed', 'message'=>"$item_label Guarantor ID '$guarantor_id' tidak ditemukan."]));
					}
					$mapping_mcid = $guarantor_id;
				}
				$mapping_plid = $referral_res['record']['referral_id'];

				if($mapping_mcid){
					$hasil_mapping = $this->simpan_mapping_perujuk_corporate($base, $mapping_mcid, $mapping_plid, $api_salesforce_pid);
					if(!$hasil_mapping['ok']){
						$base->db->rollbackTrans();
						header('Content-Type: application/json');
						die(json_encode(['response'=>'failed', 'message'=>"$item_label Mapping Guarantor ID '$mapping_mcid' dengan Referral ID '$mapping_plid' gagal: ".$hasil_mapping['message']]));
					}

					$mapping_res = array(
						'record' => array(
							'guarantor_id' => $mapping_mcid,
							'referral_id' => $mapping_plid,
						),
						'status' => 'Success',
					);
				}
			}
			// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] END

			$results[] = array(
				'source' => $item['source'],
				'name' => $name,
				'referral' => $referral_res,
				'guarantor' => $guarantor_res,
				// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] START
				'mapping' => $mapping_res,
				// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] END
			);
		}

		if($base->db->debug == true || $all_success == false){
			$base->db->rollbackTrans();
			$response = array('response' => 'failed', 'message' => 'Proccess Failed.');
		} else {
			$base->db->commitTrans();
			$response = array(
				'response' => 'success',
				'message' => 'Referral atau guarantor berhasil di buat.',
				'data' => $results,
			);
		}

		//header('Content-Type: application/json');
                die(json_encode($response));
	}

	function _validasi_mandatory_request($fields, $messages = array(), $custom_array = null){
        	foreach($fields as $key => $field){
                	$return_message = "The '$key' field is required.";

                	if($messages[$key]) $return_message = $messages[$key];

			$rules = explode('|',$field);
			if($custom_array && is_array($custom_array)){
				$value = $custom_array[$key];
			} else {
                		$value = $this->get_var($key);
			}
                	if(in_array('required',$rules)){
                        	if($value == null || $value == ''){
                                	return array('error'=>true, 'message'=>$return_message);
                        	}
                	}

                	if(in_array('number',$rules)){
                        	if($value && !is_numeric($value)){
                                	return array('error'=>true, 'message'=>"The '$key' must be a number.");
                        	}
			}

			if(in_array('string',$rules)){
				if($value !== null && $value !== '' && !is_string($value)){
					return array('error'=>true, 'message'=>"The '$key' must be a string.");
				}
			}

			if(in_array('array',$rules)){
				if($value && !is_array($value)){
					return array('error'=>true, 'message'=>"The '$key' must be an array.");
				}
			}

			if(in_array('date',$rules)){
				if($value && strtotime($value) === false){
					return array('error'=>true, 'message'=>"The '$key' is not a valid date.");
				}
                        }

			// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] START
			if(in_array('boolean',$rules)){
				if($value == 1) $value = true;
                                else if($value == 0) $value = false;
				if($value !== null && $value !== '' && !is_bool($value)){
					return array('error'=>true, 'message'=>"The '$key' must be a boolean.");
				}
			}
			// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END

			/*if(in_array('in',$rules)){
				$allowed = explode(',', $param);
				if($value && !in_array($value, $allowed)){
					return array('error'=>true, 'message'=>"Field $key harus salah satu dari: ".implode(', ', $allowed));
				}
			}*/

			foreach($rules as $r){
				if(strpos($r, 'in:') === 0){
					$param = substr($r, 3);
					$allowed = explode(',', $param);
					if($value && !in_array($value, $allowed)){
						return array('error'=>true, 'message'=>"Field $key harus salah satu dari: ".implode(', ', $allowed));
					}
				}

				// MIN
				if(strpos($r, 'min:') === 0){
					$param = (int) substr($r, 4);

					if($value){
						if(is_numeric($value)){
							if($value < $param){
								return array('error'=>true, 'message'=>"The '$key' must be at least $param.");
							}
						} else {
							if(strlen($value) < $param){
								return array('error'=>true, 'message'=>"The '$key' must be at least $param characters.");
							}
						}
					}
				}

				// MAX
				if(strpos($r, 'max:') === 0){
					$param = (int) substr($r, 4);

					if($value){
						if(is_numeric($value)){
							if($value > $param){
								return array('error'=>true, 'message'=>"The '$key' must not be greater than $param.");
							}
						} else {
							if(strlen($value) > $param){
								return array('error'=>true, 'message'=>"The '$key' must not exceed $param characters.");
							}
						}
					}
				}

				// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] START
				// REQUIRED_IF, format: required_if:other_field,value1,value2,...
				if(strpos($r, 'required_if:') === 0){
					$param = substr($r, strlen('required_if:'));
					$other_params = explode(',', $param);
					$other_field = $other_params[0];
					$other_values = array_slice($other_params, 1);

					if($custom_array && is_array($custom_array)){
						$other_value = isset($custom_array[$other_field]) ? $custom_array[$other_field] : null;
					} else {
						$other_value = $this->get_var($other_field);
					}

					if($other_value === true) $other_value = 'true';
					elseif($other_value === false) $other_value = 'false';
					elseif($other_value !== null && !is_array($other_value)) $other_value = (string) $other_value;

					if(in_array($other_value, $other_values, true)){
						if($value === null || $value === ''){
							$req_if_message = isset($messages[$key]) ? $messages[$key] : "The '$key' field is required when '$other_field' is '$other_value'.";
							return array('error'=>true, 'message'=>$req_if_message);
						}
					}
				}
				// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END
			}
        	}
        	return array('status'=>false,'message'=>null);
	}




	// Bridging_Homecare[AI] START

	/* ==========================================================================
	 * API HOMECARE — helper umum: config, authorization opsional, log, error
	 * Config dibaca dari tabel configs_rs dengan prefix confname "hc_api_".
	 * Kalau barisnya belum ada, dipakai nilai default = nilai yang dulu di-hardcode,
	 * jadi perilaku API tidak berubah sampai config sengaja diubah.
	 * ========================================================================== */

	public $homecare_cfg = null;

	/**
	 * Ambil satu nilai config homecare. Seluruh config hc_api_% dibaca SEKALI per request.
	 *
	 * @param object $base
	 * @param string $name    confname (contoh: hc_api_user_id)
	 * @param mixed  $default nilai bila config belum ada / kosong
	 */
	public function homecare_config($base, $name, $default)
	{
		if ($this->homecare_cfg === null)
		{
			$this->homecare_cfg = array();

			$old_soft_error = $base->kcfg['soft_error'];
			$base->kcfg['soft_error'] = true;
			$rs = $base->dbquery("SELECT confname, data FROM configs_rs WHERE confname LIKE 'hc_api_%'");
			$base->kcfg['soft_error'] = $old_soft_error;

			if ($rs)
			{
				while (!$rs->EOF)
				{
					$this->homecare_cfg[$rs->fields['confname']] = trim($rs->fields['data']);
					$rs->moveNext();
				}
			}
		}

		if (isset($this->homecare_cfg[$name]) && $this->homecare_cfg[$name] !== '')
		{
			return $this->homecare_cfg[$name];
		}
		return $default;
	}

	/**
	 * Authorization API homecare. Default MATI (hc_api_auth = 'f') supaya sama dengan perilaku lama
	 * ($check_auth = false). Set hc_api_auth = 't' untuk mewajibkan Basic Auth (secret_user/secret_pass
	 * di configs_rs, sama seperti API lain di class ini).
	 *
	 * @return boolean false = lolos (jika gagal, check_authorization() langsung die)
	 */
	public function homecare_check_auth($base, $return_type)
	{
		if ($this->homecare_config($base, 'hc_api_auth', 'f') == 't')
		{
			return $this->check_authorization($base, $return_type);
		}
		return false;
	}

	/**
	 * Samarkan field sensitif (password/token) sebelum disimpan ke log.
	 */
	private function homecare_log_mask($data)
	{
		$sensitive_keys = array('pass', 'password', 'login_pass', 'token', 'secret', 'authorization');
		if (is_array($data))
		{
			foreach ($data as $key => $value)
			{
				if (in_array(strtolower((string) $key), $sensitive_keys, true))
				{
					$data[$key] = '***';
				}
				else
				{
					$data[$key] = $this->homecare_log_mask($value);
				}
			}
		}
		return $data;
	}

	/**
	 * Mulai pencatatan log untuk satu request API homecare. Dipanggil SATU BARIS di awal tiap endpoint.
	 *
	 * Cara kerja: output endpoint ditampung dengan ob_start(), lalu dicatat + dikirim ulang apa adanya di
	 * register_shutdown_function(). Jadi catat semua titik keluar (die/return/fatal) tanpa mengubah isi response.
	 * Kegagalan menulis log tidak pernah mengubah response (hanya masuk error_log PHP).
	 *
	 * @param object $base
	 * @param string $api_name nama endpoint (nilai parameter cmd, tanpa prefix sub_)
	 */
	public function homecare_api_log_start($base, $api_name)
	{
		if ($this->homecare_config($base, 'hc_api_log', 't') != 't')
		{
			return;
		}

		$raw_body = file_get_contents("php://input");
		$decoded_body = json_decode($raw_body, true);
		if (is_array($decoded_body))
		{
			$masked_body = json_encode($this->homecare_log_mask($decoded_body));
			if ($masked_body === false)
			{
				$masked_body = $raw_body;
			}
		}
		elseif ($raw_body != '')
		{
			$masked_body = $raw_body;
		}
		else
		{
			$masked_body = json_encode($this->homecare_log_mask(array_merge($_GET, $_POST)));
			if ($masked_body === false)
			{
				$masked_body = '';
			}
		}

		$request_id   = substr(md5(uniqid('hc', true)), 0, 16);
		$time_start   = microtime(true);
		$buffer_level = ob_get_level();
		$self         = $this;

		ob_start();
		register_shutdown_function(function() use ($base, $self, $api_name, $request_id, $time_start, $masked_body, $buffer_level) {
			// kumpulkan semua buffer di atas level awal (endpoint bisa membuka ob_start sendiri)
			$response_body = '';
			while (ob_get_level() > $buffer_level)
			{
				$response_body = ob_get_clean() . $response_body;
			}

			try
			{
				$self->homecare_api_log_write($base, $api_name, $request_id, $time_start, $masked_body, $response_body);
			}
			catch (Exception $e)
			{
				error_log('homecare_api_log gagal: ' . $e->getMessage());
			}

			echo $response_body;
		});
	}

	/**
	 * Tulis satu baris log ke tabel homecare_api_log. Public hanya karena dipanggil dari shutdown function.
	 */
	public function homecare_api_log_write($base, $api_name, $request_id, $time_start, $request_body, $response_body)
	{
		// transaksi yang menggantung (die di tengah transaksi) akan di-rollback koneksi; rollback dulu supaya log bisa tersimpan
		$guard = 0;
		while (isset($base->db->transCnt) && $base->db->transCnt > 0 && $guard < 5)
		{
			$base->db->rollBackTrans();
			$guard++;
		}

		$http_code = function_exists('http_response_code') ? http_response_code() : 200;
		if (!$http_code)
		{
			$http_code = 200;
		}

		$is_success = false;
		$message    = null;

		$last_error  = error_get_last();
		$fatal_types = array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR);
		if ($last_error && in_array($last_error['type'], $fatal_types))
		{
			$http_code = 500;
			$message   = 'PHP fatal error: ' . $last_error['message'];
		}
		else
		{
			$decoded = json_decode($response_body, true);
			if (is_array($decoded))
			{
				if (isset($decoded['response']))
				{
					$is_success = ($decoded['response'] == 'success');
				}
				elseif (isset($decoded['status']))
				{
					$is_success = ($decoded['status'] == 'success');
				}
				elseif (isset($decoded['error']))
				{
					$is_success = false;
				}
				else
				{
					$is_success = true;
				}

				if (isset($decoded['message']) && is_string($decoded['message']))
				{
					$message = $decoded['message'];
				}
				elseif (isset($decoded['error']['message']))
				{
					$message = $decoded['error']['message'];
				}
			}
			elseif (strpos(ltrim($response_body), '<') === 0)
			{
				$is_success = !preg_match('/<response>\s*(failed|error)\s*<\/response>/i', $response_body);
			}
			else
			{
				$message = trim(strip_tags($response_body));
			}
		}

		$max_length = intval($this->homecare_config($base, 'hc_api_log_maxlen', 20000));
		if ($max_length < 1000)
		{
			$max_length = 20000;
		}

		$endpoint = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
		$endpoint = preg_replace('/((pass|password|token|secret)=)[^&]*/i', '$1***', $endpoint);

		$record = array();
		$record['request_id']    = $request_id;
		$record['api_name']      = $api_name;
		$record['http_method']   = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : null;
		$record['endpoint']      = $endpoint;
		$record['client_ip']     = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null;
		$record['request_body']  = substr($request_body, 0, $max_length);
		$record['http_code']     = intval($http_code);
		$record['is_success']    = $is_success ? 't' : 'f';
		$record['response_body'] = substr($response_body, 0, $max_length);
		$record['message']       = ($message === null) ? null : substr($message, 0, 500);
		$record['duration_ms']   = intval((microtime(true) - $time_start) * 1000);
		$record['create_id']     = intval($this->homecare_config($base, 'hc_api_user_id', -845));

		$old_soft_error = $base->kcfg['soft_error'];
		$base->kcfg['soft_error'] = true;
		$saved = false;
		$rs = $base->dbquery("SELECT * FROM homecare_api_log WHERE 1=2");
		if ($rs)
		{
			$saved = $base->dbquery($base->db->GetInsertSQL($rs, $record));
		}
		$base->kcfg['soft_error'] = $old_soft_error;

		if (!$saved)
		{
			error_log('homecare_api_log tidak tersimpan: ' . $api_name . ' request_id=' . $request_id);
		}
	}

	// Fungsi untuk throw error API (format error API V1: HTTP 400 + {"error":{"message","code"}})
	public function _throwError($base, $msg, $error_code)
	{
		http_response_code(400);
		die(json_encode(
			array(
				"error"	=> array(
					"message"	=> $msg,
					"code"	=> $error_code,
				)
			)
		));
	}

	// Validasi field wajib diisi. Return pesan error, atau '' jika semua terisi.
	public function _validate_required($fields)
	{
		foreach ($fields as $field => $label)
		{
			if (!$this->get_var($field, '', 'string'))
			{
				return "Field '$label' wajib diisi";
			}
		}
		return '';
	}

	// Fungsi untuk generate kode booking unik: <prefix><ddmmYYYY><4 karakter acak>
	private function _generateKodeBooking($base)
	{
		$prefix    = $this->homecare_config($base, 'hc_api_booking_prefix', 'HC');
		$tanggal   = date("dmY");
		$randomStr = strtoupper(substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789"), 0, 4));
		return "{$prefix}{$tanggal}{$randomStr}";
	}

	/* ========================= END helper API HOMECARE ========================= */

	// ===== Endpoint API Homecare (akses: api.php?mod=api&cmd=<nama endpoint>) =====
    // Function untuk Registrasi pasien perjanjian, jika pasien baru maka daftar dulu untuk mendapatkan RM
    public function sub_act_pendaftaran_homecare($base) {
		$this->homecare_api_log_start($base, 'act_pendaftaran_homecare');
		$hc_user_id = intval($this->homecare_config($base, 'hc_api_user_id', -845));
        $return_type = $this->get_var('return_type', 'xml', 'txt');
        $check_auth = $this->homecare_check_auth($base, $return_type);
        if($check_auth == false) {
            $pid = $this->get_var('pid', '', 'int');
            $dsid = $this->get_var('dsid', '', 'int');
            $tgl = $this->get_var('tgl', '', 'txt');
            $notes = $this->get_var('notes', '', 'string');
            $unit = $this->get_var('unit', '', 'string');

            $data=array();

            if (empty($pid)) {
    // Proses pembuatan pasien baru
    $new_pid = $base->dbGetOne("SELECT MAX(pid) FROM person") + 1;
    // Insert data pasien baru ke tabel person
    $person_data = [
        'pid' => $new_pid,
                'title' => $this->get_var('title', '', 'string'), // Tn. Ny. Nn. An. By.
        'name_real' => $this->get_var('nama', '', 'string'),
        'birth_place' => $this->get_var('tempat_lahir', '', 'string'),
        'date_birth' => $this->get_var('tanggal_lahir', '', 'string'),
        'sex' => $this->get_var('sex', '', 'string'),
        'addr_str1' => $this->get_var('alamat', '', 'string'),
        'addr_zip' => $this->get_var('kode_pos', '', 'string'),
        'kelurahan' => $this->get_var('keluran', '', 'string'),
        'kecamatan' => $this->get_var('kecamatan', '', 'string'),
        'kabupaten' => $this->get_var('kabupaten', '', 'string'),
        'addr_province' => $this->get_var('addr_province', '', 'string'),
        'nat_id_nr' => $this->get_var('nik', '', 'string'),

                'status' => $this->get_var('status', '', 'string'), //Tidak Menikah, Belum Menikah, Menikah, Janda, Duda
        'religion' => $this->get_var('religion', '', 'string'), // islam, kristen, katholik
        'kd_last_education' => $this->get_var('kd_last_edu', '', 'string'), // 8 S1
        'citizenship' => $this->get_var('citizenship', '', 'string'), // Indonesia
        'suku' => $this->get_var('suku', '', 'string'),
        'kd_kerjaan' => $this->get_var('kd_kerjaan', '', 'string'), // 4 Swasta
        'mobile_nr1' => $this->get_var('mobile_nr1', '', 'string'),

        'contact_person' => $this->get_var('contact_person', '', 'string'),
        'contact_relation' => $this->get_var('contact_relation', '', 'string'), //Ibu, Ayah, Suami, Istri
        'contact_addr' => $this->get_var('contact_addr', '', 'string'),
        'contact_mobile_nr' => $this->get_var('contact_mobile_nr', '', 'string'),
        'ifirm_id' => $this->get_var('ifirm_id', '', 'string'),
    ];

    // Gunakan metode yang sama seperti insert perjanjian
    $sql = "SELECT * FROM person WHERE 1=2";
    $rs  = $base->dbquery($sql);
    $sqli = $base->db->getInsertSQL($rs, $person_data);
    $ok = $base->dbquery($sqli);

    if (!$ok) {
        $base->db->rollBackTrans();
        die(json_encode(['response' => 'failed', 'message' => 'Insert person gagal']));
    }

    $base->db->commitTrans();
    $data['pid'] = $new_pid;
} else {
    $data['pid'] = $pid;
}

$pid = $this->get_var('pid', '', 'int');
$pid = !empty($pid) ? $pid : $new_pid;


            $data['peid']         =$base->dbGetOne("SELECT NEXTVAL('perjanjian_peid_seq')");
            $data['pid']          =$pid;

            $data_person = $base->dbQuery("SELECT name_real, addr_str1, workplace, office_ph_nr, birth_place, date_birth, mobile_nr, sex
                                            FROM person
                                            WHERE  pid = {$pid}");
            $data_doctor = $base->dbQuery("SELECT did, pid
                                            FROM doctor_schedule
                                            WHERE dsid = {$dsid}");
            $data['nama']         = $data_person->fields['name_real'];
            $data['alamat']       = $data_person->fields['addr_str1'];
            $data['workplace']    = $data_person->fields['workplace'];
            $data['telp_kantor']  = $data_person->fields['office_ph_nr'];
            $data['birth_place']  = $data_person->fields['birth_place'];
            $data['date_birth']   = $data_person->fields['date_birth'];
            $data['nama_kantor']  = $data_person->fields['workplace'];
            $data['did']          = $data_doctor->fields['did'];
            $data['doctor_id']    = $data_doctor->fields['pid'];
            $data['telp']         = $data_person->fields['mobile_nr'];
            $data['create_id']    = $hc_user_id;
            $data['dsid']         = $dsid;

            $data['sex']          = $data_person->fields['sex'];
            $data['notes']        = $notes;
            $data['asal_booking'] = $unit;



            $data['tipe_janji']   = 0;

            $data['kode_booking'] =  $this->_generateKodeBooking($base);

            $urutan = $base->db->GetOne("SELECT MAX(urutan) FROM perjanjian WHERE doctor_id = {$data_doctor->fields['pid']} AND dsid = {$dsid} AND DATE(tgl_janji) = '{$tgl}'") + 1;
            $data['urutan']         = $data['no_urut'] = $urutan;
            $data['tgl_janji']      = $tgl;


            $sql = "SELECT * FROM perjanjian WHERE 1=2";
            $rs  = $base->dbquery($sql);
            $sqli = $base->db->getInsertSQL($rs,$data);
            $ok = $base->dbquery($sqli);

        /*  if($base->db->debug) {
                $base->db->rollBackTrans();
                die('END OF DEBUGING');
            }*/
            if($ok) {
                $base->db->commitTrans();
                $data = array(
                    'response' => 'success',
                    'message' => 'data berhasil disimpan',
                    'kode_booking' => $data['kode_booking'],
                    'no_rm' => $pid,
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

    // Function untuk Registrasi, menghapus pasien perjanjian dan mengubahnya ke pasien terdaftar,
    public function sub_act_regpatient_homecare($base) {
		$this->homecare_api_log_start($base, 'act_regpatient_homecare');
		$hc_user_id = intval($this->homecare_config($base, 'hc_api_user_id', -845));
		$hc_delete_id = intval($this->homecare_config($base, 'hc_api_delete_id', -81));
		$hc_bphid_tindakan = intval($this->homecare_config($base, 'hc_api_bphid_tindakan', 20));
		$hc_bphid_paket = intval($this->homecare_config($base, 'hc_api_bphid_paket', 31));
		$this->homecare_check_auth($base, 'json');
        $base->db->beginTrans();

        try {
            // 1. Ambil parameter
            $kode_booking = $this->get_var('kode_booking', '', 'txt');
            $deposit_amount = $this->get_var('amount', '', 'string'); // Jumlah deposit manual
      $tindakan = array_filter(explode(',', $this->get_var('pttid', '', 'string')));
     $paket = explode(',', $this->get_var('prid', '', 'string'));



// 2. Validasi parameter
        if (empty($tindakan) && empty($paket)) {
            throw new Exception("Minimal pilih 1 tindakan atau paket");
        }



            // 2. Cari data perjanjian berdasarkan kode booking
            $appointment = $base->db->GetRow("
                SELECT p.*, ds.did, ds.pid as doctor_id
                FROM perjanjian p
                JOIN doctor_schedule ds ON p.dsid = ds.dsid
                WHERE p.kode_booking = '{$kode_booking}'"
            );

            if (!$appointment) {
                throw new Exception("Tidak ditemukan perjanjian dengan kode booking: {$kode_booking}");
            }

            // 3. Insert ke regpatient
            $newregpid = $base->db->GetOne("SELECT nextval('regpatient_regpid_seq')");
            $reg = [
                'regpid' => $newregpid,
                'pid' => $appointment['pid'],
                'current_dept_nr' => $appointment['did'],
                'doctor_id' => $appointment['doctor_id'],
                'dsid' => $appointment['dsid'],
                'reg_date' => date('Y-m-d H:i:s'),
                'is_inpatient' => 'f',
                'is_icu' => 'f',
                'is_in_dept' => 'f',
                'is_perjanjian' => 'f',
                'referrer_notes' => $kode_booking,
                'modify_id' => $hc_user_id, // Sesuaikan dengan user ID yang sesuai
                'create_id' => $hc_user_id,
                'urutan' => $appointment['urutan']
            ];

            // Insert ke tabel regpatient
            $rs = $base->db->Execute("SELECT * FROM regpatient WHERE 1=2");
            $insertSQL = $base->db->GetInsertSQL($rs, $reg);
            $base->db->Execute($insertSQL);

    /*      $seq_data = [
    'doc_id' => $appointment['doctor_id'],
    'dsid' => $appointment['dsid'],
    'did' => $appointment['did'],
    'regpid' => $newregpid,
    'reg_date' => date('Y-m-d H:i:s'),
    'urutan' => $appointment['urutan'],
        'urutan_orig' => $appointment['urutan'],
        'peid' => $appointment['peid'],
    'is_perjanjian' => 't' // atau 'f' sesuai kebutuhan
];*/

// CATATAN HANDOVER: $seq_data tidak terdefinisi (blok pembuatannya dikomentari di atas). Dipertahankan apa adanya karena perilaku ini sudah teruji di develop.
$rs_seq = $base->db->Execute("SELECT * FROM regpatient_sequence WHERE 1=2");
$insertSeqSQL = $base->db->GetInsertSQL($rs_seq, $seq_data);
$base->db->Execute($insertSeqSQL);

            // 4. Insert deposit manual
            $bpdid = $base->db->GetOne("SELECT nextval('bill_patient_deposit_bpdid_seq')");
            $deposit = [
                'bpdid' => $bpdid,
                'pid' => $appointment['pid'],
                'amount' => $deposit_amount,
                'transfer_from' => 'manual',
                'description' => 'Deposit manual untuk kode booking: ' . $kode_booking,
                'modify_id' => $hc_user_id,
                'create_id' => $hc_user_id
            ];

            $rs = $base->db->Execute("SELECT * FROM bill_patient_deposit WHERE 1=2");
            $insertSQL = $base->db->GetInsertSQL($rs, $deposit);
            $base->db->Execute($insertSQL);

            // 3. Proses Tindakan
        if (!empty($tindakan)) {
            foreach ($tindakan as $ptiid) {
                $ptiid = intval($ptiid);
                // Validasi tindakan
                $valid = $base->dbGetOne("SELECT ptiid FROM poly_tdk_list WHERE ptiid IN ($ptiid)");
                if (!$valid) throw new Exception("Tindakan tidak valid: $ptiid");

                // Insert ke patient_tindakan
                $ptid = $base->db->GetOne("SELECT nextval('patient_tindakan_ptid_seq')");
                $tindakan_data = [
                    'ptid' => $ptid,
                    'regpid' => $newregpid,
                    'ptiid' => $ptiid,
                    'doctor_id' => $appointment['doctor_id'],
                                        'pttid'=> $base->dbGetOne("SELECT pttid FROM poly_tdk_tarif WHERE ptiid IN ($ptiid)"),
                    'tgl_tindakan' => date('Y-m-d H:i:s'),
                    'create_id' => $hc_user_id
                ];

                $rs = $base->db->Execute("SELECT * FROM patient_tindakan WHERE 1=2");
                $insertSQL = $base->db->GetInsertSQL($rs, $tindakan_data);
                $base->db->Execute($insertSQL);

                // Insert billing
                $tarif = $base->db->GetOne("
                    SELECT tarif_tdk
                    FROM poly_tdk_tarif
                    WHERE ptiid = ?
                    ORDER BY periode_start DESC
                    LIMIT 1", [$ptiid]);

                $bpr_data = [
                    'regpid' => $newregpid,
                    'bphid' => $hc_bphid_tindakan, // ID header billing tindakan
                    'description' => $base->dbGetOne("SELECT b.tdkname FROM patient_tindakan a, poly_tdk_list b WHERE a.ptiid=b.ptiid AND a.ptid=?", [$ptiid]),
                    'amount' => $tarif,
                    'sales_rs' => $tarif,
                    'create_id' => $hc_user_id
                ];

                $rs = $base->db->Execute("SELECT * FROM bill_patient_row WHERE 1=2");
                $insertSQL = $base->db->GetInsertSQL($rs, $bpr_data);
                $base->db->Execute($insertSQL);
            }
        }

    // 4. Proses Paket
if (!empty($paket)) {
    foreach ($paket as $prid) {
        $prid_sql = intval($prid);
        // Validasi paket
        $paket_info = $base->db->GetRow("
            SELECT pr.*, COALESCE(paket_nama_bill, paket_nama) as nama_paket
            FROM paket_rawat pr
            WHERE prid IN ($prid_sql)
        ");

        if (!$paket_info) {
            throw new Exception("Paket tidak valid: $prid");
        }

        // Ambil tarif berdasarkan fgid (asumsi fgid didapat dari data lain, contoh: $fgid = 1)
        $fgid = intval($this->homecare_config($base, 'hc_api_paket_fgid', 1)); // config hc_api_paket_fgid
        $tarif = $base->db->GetOne("
            SELECT tarif
            FROM paket_tarif
            WHERE prid = ?
            AND hcid = 0
            AND fgid = ?
            LIMIT 1
        ", [$prid, $fgid]);

        // Insert ke paket_pasien
        $ppid = $base->db->GetOne("SELECT nextval('paket_pasien_ppid_seq')");
        $paket_data = [
            'ppid' => $ppid,
            'regpid' => $newregpid,
            'prid' => $prid,
            'create_id' => $hc_user_id,
            'text_for_bill' => $paket_info['nama_paket'],
            'qty' => 1,
            'amount' => $tarif
        ];

        $rs = $base->db->Execute("SELECT * FROM paket_pasien WHERE 1=2");
        $insertSQL = $base->db->GetInsertSQL($rs, $paket_data);
        $base->db->Execute($insertSQL);

        // Insert billing paket
        $bpr_data = [
            'regpid' => $newregpid,
            'bphid' => $hc_bphid_paket,
            'bill_id' => $ppid, // Link ke ppid
            'coaid' => ($appointment['is_inpatient'] == 't') ? $paket_info['coaid_in'] : $paket_info['coaid_out'],
            'coaid_doctor_paket' => ($appointment['is_inpatient'] == 't') ? $paket_info['coaid_doctor_in'] : $paket_info['coaid_doctor_out'],
            'amount' => $tarif,
            'sales_rs' => $tarif,
            'sales_rs_orig' => $tarif,
            'real_amount' => $tarif,
            'numcount' => 1,
            'title' => 'Paket Rawat',
            'description' => $paket_info['nama_paket'],
            'modify_id' => $hc_user_id,
            'create_id' => $hc_user_id,
            'fgid' => $fgid, // Pastikan fgid sesuai
            'paket_id' => $prid,
            'base_id' => $prid
        ];

        $rs = $base->db->Execute("SELECT * FROM bill_patient_row WHERE 1=2");
        $insertSQL = $base->db->GetInsertSQL($rs, $bpr_data);
        $base->db->Execute($insertSQL);
    }
}


                // 5. Backup data perjanjian ke perjanjian_for_backup dengan tambahan kolom
        $backupSQL = "
            INSERT INTO perjanjian_for_backup
            (delete_id, delete_time, delete_note, peid, pid, nama, alamat, telp_kantor, birth_place, date_birth, nama_kantor, did, doctor_id, telp, create_id, dsid, sex, notes, tipe_janji, kode_booking, urutan, no_urut, tgl_janji)
            SELECT
            '{$hc_delete_id}' AS delete_id, NOW() AS delete_time, 'registered' AS delete_note, peid, pid, nama, alamat, telp_kantor, birth_place, date_birth, nama_kantor, did, doctor_id, telp, create_id, dsid, sex, notes, tipe_janji, kode_booking, urutan, no_urut, tgl_janji
            FROM perjanjian
            WHERE kode_booking = '{$kode_booking}'
        ";
        $base->db->Execute($backupSQL);

        // 6. Hapus data perjanjian setelah backup
        $deleteSQL = "DELETE FROM perjanjian WHERE kode_booking = '{$kode_booking}'";
        $base->db->Execute($deleteSQL);

            // 5. Commit transaksi
            $base->db->commitTrans();
            $response = [
                'response' => 'success',
                'message' => 'Registrasi dan deposit berhasil',
                'regpid' => $newregpid,
                'deposit_id' => $bpdid
            ];

        } catch (Exception $e) {
            $base->db->rollBackTrans();
            $response = [
                'response' => 'error',
                'message' => $e->getMessage()
            ];
        }

        // 6. Return response
        header('Content-Type: application/json');
        die(json_encode($response));
    }


    // Function untuk mendapatkan data daftar tindakan,
    public function sub_get_list_tindakan_homecare($base,$passing_return = NULL) {
		$this->homecare_api_log_start($base, 'get_list_tindakan_homecare');

        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'json', 'txt');
        }

        $check_auth = $this->homecare_check_auth($base, $return_type);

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



    public function sub_verify_rm_homecare($base, $passing_return = NULL) {
		$this->homecare_api_log_start($base, 'verify_rm_homecare');

        if($passing_return != '') {
            $return_type = $passing_return;
        } else {
            $return_type = $this->get_var('return_type', 'json', 'txt');
        }
         $check_auth = $this->homecare_check_auth($base, $return_type);


        if($check_auth == false) {

            $json_input = json_decode(file_get_contents('php://input'), true);
    if (!empty($json_input)) {
        $_REQUEST = array_merge($_REQUEST, $json_input);
    }


            $norm           = preg_replace('/[^0-9]/', '', $this->get_var('no_rm', '', 'txt'));
            $birth_date     = $this->get_var('birth_date', '', 'txt');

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


    public function sub_get_ttv_homecare($base, $passing_return = NULL) {
		$this->homecare_api_log_start($base, 'get_ttv_homecare');
    // Setup return type dan authorization
    if($passing_return != '') {
        $return_type = $passing_return;
    } else {
        $return_type = $this->get_var('return_type', 'json', 'txt');
    }

    $check_auth = $this->homecare_check_auth($base, $return_type);

    if($check_auth == false) {
        // Ambil parameter dengan method yang konsisten
        $pid = $this->get_var('pid', 0, 'int');
        $regpid = $this->get_var('regpid', 0, 'int');
        $pvsid = $this->get_var('pvsid', 0, 'int');
        $limit = $this->get_var('limit', 18, 'int');
        $is_gabung = $this->get_var('is_gabung', 'f', 'string');

        // Validasi parameter wajib
        if(!$pid && !$regpid) {
            $this->_throwError($base, "Parameter pid atau regpid wajib diisi", "MISSING_REQUIRED_PARAM");
        }

        // Build query secara dinamis
        $where = "1=1";
        $queryParams = array();

        // Handle parameter pid/regpid
        if($pid) {
            $where .= " AND patient_vital_signs.pid = $pid";
        }

        if($regpid) {
            // Handle gabung dengan data rujukan
            if($is_gabung == 't') {
                $rujukan_regpid = $base->dbGetOne(
                    "SELECT referral_registration FROM regpatient WHERE regpid = ?",
                    [$regpid]
                );

                if($rujukan_regpid) {
                    $where .= " AND regpid IN (?, ?)";
                    $queryParams[] = $regpid;
                    $queryParams[] = $rujukan_regpid;
                } else {
                    $where .= " AND regpid = ?";
                    $queryParams[] = $regpid;
                }
            } else {
                $where .= " AND regpid = $regpid";
            }
        }

        if($pvsid) {
            $where .= " AND pvsid =  $pvsid";
        }

        // Build final query
        $q = "SELECT
                bp, bp_diastolik, rr, pr, temperature, weight, height, bmi,
                TO_CHAR(entry_time, 'DD Mon YYYY HH24:MI') as tgl,
                TO_CHAR(entry_time, 'DD-MM-YYYY') as entry_time,
                pvsid as id,
                person.name_real as entry_user
              FROM patient_vital_signs
              LEFT JOIN person ON person.pid = patient_vital_signs.entry_by
              WHERE $where
              ORDER BY entry_time DESC
              ";

        $queryParams[] = $limit;

        // Eksekusi query
        $rs = $base->dbQuery($q, $queryParams);

        // Daftar field yang akan diambil
        $param = array(
            'bp', 'bp_diastolik', 'rr', 'pr', 'temperature',
            'weight', 'height', 'bmi', 'tgl', 'entry_time',
            'id', 'entry_user'
        );

        // Format output sesuai tipe
        if($return_type == 'xml') {
            header('Content-Type: text/xml');
            $data = $this->set_data_xml($rs, $param);
        } else {
            if($passing_return != '') {
                $data = $this->set_data_json($rs, $param, $passing_return);
            } else {
                header('Content-Type: application/json');
                $data = $this->set_data_json($rs, $param);
            }
        }
    }

    // Handle return type
    if($passing_return != '') {
        return $data;
    } else {
        die($data);
    }
}

public function sub_act_ttv_homecare($base)
{
		$this->homecare_api_log_start($base, 'act_ttv_homecare');
    // Setup return type dan authorization
    $return_type = $this->get_var('return_type', 'json', 'txt');
    $check_auth = $this->homecare_check_auth($base, $return_type);

    if ($check_auth == false) {
        // Ambil parameter dengan method yang konsisten
        $regpid = $this->get_var('regpid', 0, 'int');
        if (!$regpid) {
            $this->_throwError($base, "Parameter regpid wajib diisi", "MISSING_REQUIRED_PARAM");
        }

        $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = {$regpid}");
        if (!$pid) {
            $this->_throwError($base, "Data pasien tidak ditemukan", "INVALID_PATIENT");
        }

        // Ambil nilai vital signs dari request
        $data = [
            'pid' => $pid,
            'regpid' => $regpid,
            'bp' => $this->get_var('bp', '', 'txt'),
            'bp_diastolik' => $this->get_var('bp_diastolik', '', 'txt'),
            'rr' => $this->get_var('rr', '', 'txt'),
            'pr' => $this->get_var('pr', '', 'txt'),
            'temperature' => $this->get_var('temperature', '', 'txt'),
            'weight' => $this->get_var('weight', '', 'txt'),
            'height' => $this->get_var('height', '', 'txt'),
            'bmi' => $this->get_var('bmi', '', 'txt'),
            'oxygen_saturation' => $this->get_var('oxygen_saturation', '', 'txt'),
            'keluhan_utama' => $this->get_var('keluhan_utama', '', 'txt'),
            'entry_by' => $this->get_var('entry_by', '', 'txt'),
            'entry_time' => 'NOW()',
        ];

        $base->db->beginTrans();

        $sql = "SELECT pid, regpid, bp, bp_diastolik, rr, pr, temperature, weight, height, bmi,
              oxygen_saturation, keluhan_utama, entry_by, entry_time FROM patient_vital_signs WHERE 1=2";
        $rs  = $base->dbquery($sql);
        $sqli = $base->db->getInsertSQL($rs, $data);
        $ok = $base->dbquery($sqli);

        if($ok) {
            $base->db->commitTrans();
            $data = array(
                'response' => 'success',
                'message' => 'data berhasil disimpan'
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

public function sub_insert_schedule_doctor($base, $passing_return = null) {
		$this->homecare_api_log_start($base, 'insert_schedule_doctor');
    $return_type = $passing_return ?: $this->get_var('return_type', 'json', 'txt');
    $check_auth = $this->homecare_check_auth($base, $return_type);

    if ($check_auth == false) {
        $schedule_data = [];
        $required = ['pid','did', 'weekday', 'start_hour', 'end_hour', 'start_minute', 'end_minute'];

        foreach ($required as $field) {
            $schedule_data[$field] = $this->get_var($field, '', 'string');
            if (empty($schedule_data[$field])) {
                die(json_encode(['response' => 'failed', 'message' => "Field $field is required"]));
            }
        }

        $schedule_data['daily_room'] = $this->get_var('daily_room', '', 'string');
        $schedule_data['kuota_jkn'] = $this->get_var('kuota_jkn', 0, 'string');
        $schedule_data['kuota_non_jkn'] = $this->get_var('kuota_non_jkn', 0, 'string');
        $schedule_data['is_vip'] = $this->get_var('is_vip', 'f', 'string');
        $schedule_data['create_id'] = $this->get_var('create_id', 1, 'string');
        $schedule_data['modify_id'] = $this->get_var('modify_id', 1, 'string');

        // nilai numerik untuk query cek bentrok (dipaksa integer)
        $sched_int = array();
        foreach ($required as $field) {
            $sched_int[$field] = intval($schedule_data[$field]);
        }

        $conflict_check = $base->dbGetOne("SELECT COUNT(dsid) FROM doctor_schedule
            WHERE pid = {$sched_int['pid']}
            AND did = {$sched_int['did']}
            AND weekday = {$sched_int['weekday']}
            AND ((start_hour * 60 + start_minute < {$sched_int['end_hour']} * 60 + {$sched_int['end_minute']})
            AND (end_hour * 60 + end_minute > {$sched_int['start_hour']} * 60 + {$sched_int['start_minute']}))");

        if ($conflict_check > 0) {
            die(json_encode(['response' => 'failed', 'message' => 'Jadwal bertabrakan dengan jadwal yang sudah ada']));
        }

        $schedule_data['dsid'] = $base->dbGetOne("SELECT nextval('doctor_schedule_dsid_seq')");

        $sql = "SELECT * FROM doctor_schedule WHERE 1=2";
        $rs = $base->dbquery($sql);
        $sqli = $base->db->getInsertSQL($rs, $schedule_data);
        $ok = $base->dbquery($sqli);

        if ($ok) {
            $base->db->commitTrans();
            $response = [
                'response' => 'success',
                'message' => 'Jadwal berhasil ditambahkan',
                'dsid' => $schedule_data['dsid'],
            ];
        } else {
            $base->db->rollBackTrans();
            $response = [
                'response' => 'failed',
                'message' => 'Gagal menyimpan ke database',
            ];
        }
    }

    if ($return_type == 'xml') {
        header('Content-Type: text/xml');
        die($this->set_data_xml_array($response));
    } else {
        header('Content-Type: application/json');
        die(json_encode($response));
    }
}

public function sub_get_schedule_doctor_homecare($base, $passing_return = NULL) {
		$this->homecare_api_log_start($base, 'get_schedule_doctor_homecare');

    ob_start();
    ob_clean();
        $return_type = $passing_return ?: $this->get_var('return_type', 'json', 'txt');

    $check_auth = $this->homecare_check_auth($base, $return_type);
    if ($check_auth == false) {
        $dsid = $this->get_var('dsid', '', 'txt');
        $kode_dokter = $this->get_var('kode_dokter', '', 'txt');
        $nama_dokter = $this->get_var('dokter', '', 'txt');
        $kode_klinik = $this->get_var('klinik', '', 'txt');
        $hari = $this->get_var('hari', '', 'txt');

        // Filter Query
        $w_dsid = $dsid ? " AND ds.dsid='{$dsid}'" : "";
        $w_kode_dr = $nama_dokter ? " AND UPPER(p.name_real) LIKE UPPER('%{$nama_dokter}%')" : "";
        $w_pid = $kode_dokter ? " AND p.pid = '{$kode_dokter}'" : "";
        $w_kode_kl = $kode_klinik ? " AND UPPER(d.name_short) LIKE '%{$kode_klinik}%'" : "";
        $w_hari = $hari ? " AND ds.weekday = '{$hari}'" : "";

        // daftar departemen yang tidak ditampilkan (config hc_api_excl_did, pisahkan koma)
        $excluded_did = preg_replace('/[^0-9,\-]/', '', $this->homecare_config($base, 'hc_api_excl_did', '384,374,323,376,377,378,375,29,66,67,18,304,311,303,308,309,340,310,307,306,302,54'));

        // Query jadwal dokter
        $sql_schedule_doctor = "
            SELECT ds.dsid,
                   (COALESCE(LPAD(ds.start_hour::VARCHAR,2,'0')) || ':' ||
                    COALESCE(LPAD(ds.start_minute::VARCHAR,2,'0')) || ' s.d ' ||
                    COALESCE(LPAD(ds.end_hour::VARCHAR,2,'0')) || ':' ||
                    COALESCE(LPAD(ds.end_minute::VARCHAR,2,'0'))) as jadwal,
                   d.did,
                   d.name_short,
                   p.pid,
                   p.name_real,
                   CASE ds.weekday
                       WHEN 1 THEN 'Senin'
                       WHEN 2 THEN 'Selasa'
                       WHEN 3 THEN 'Rabu'
                       WHEN 4 THEN 'Kamis'
                       WHEN 5 THEN 'Jumat'
                       WHEN 6 THEN 'Sabtu'
                       ELSE 'Minggu'
                   END as hari,
                   ds.weekday
            FROM person p
            INNER JOIN emp e ON e.pid = p.pid
            INNER JOIN doctor_schedule ds ON ds.pid = p.pid
            INNER JOIN department d ON d.did = ds.did
            WHERE e.is_discharged = 'f'
                  {$w_dsid} {$w_kode_dr} {$w_kode_kl} {$w_hari} {$w_pid}
                  AND ds.pid NOT IN (
                      SELECT du.pid FROM doctor_unschedule du
                      WHERE du.pid = ds.pid AND date(du.akhir) = date(now())
                  )
                  AND d.did NOT IN ({$excluded_did})
            ORDER BY ds.weekday, d.name_short
        ";

        $rs_schedule_doctor = $base->dbQuery($sql_schedule_doctor);

        $param = array('dsid', 'jadwal', 'did', 'name_short', 'pid', 'name_real', 'hari', 'weekday');

        if ($return_type == 'xml') {
            $data = $this->set_data_xml($rs_schedule_doctor, $param);
        } else {
            $data = $this->set_data_json($rs_schedule_doctor, $param, $passing_return);
        }
    }

    if ($passing_return != '') {
        return $data;
    } else {
        die($data);
    }
}

public function sub_update_schedule_doctor($base, $passing_return = null) {
		$this->homecare_api_log_start($base, 'update_schedule_doctor');
    $return_type = $passing_return ? $passing_return : $this->get_var('return_type', 'json', 'txt');
    $check_auth = $this->homecare_check_auth($base, $return_type);

    if ($check_auth == false) {
        // Pastikan dsid diberikan untuk update
        $dsid = $this->get_var('dsid', 0, 'int');
        if (empty($dsid)) {
            die(json_encode(['response' => 'failed', 'message' => "Field dsid is required"]));
        }

        // Cek apakah jadwal dengan dsid ini ada di database
        $existing = $base->dbGetOne("SELECT * FROM doctor_schedule WHERE dsid = {$dsid}");
        if (!$existing) {
            die(json_encode(['response' => 'failed', 'message' => "Jadwal tidak ditemukan"]));
        }

        // Ambil data dari request
        $update_data = [];
        $fields = [
            'pid', 'did', 'weekday', 'start_hour', 'end_hour',
            'start_minute', 'end_minute', 'daily_room',
            'kuota_jkn', 'kuota_non_jkn', 'is_vip', 'modify_id'
        ];

        foreach ($fields as $field) {
            if (isset($_REQUEST[$field])) {
                $update_data[$field] = $this->get_var($field, '', 'string');
            }
        }

        if (empty($update_data)) {
            die(json_encode(['response' => 'failed', 'message' => "Tidak ada data yang diupdate"]));
        }

        // Validasi waktu jika jam atau menit diupdate
        if (isset($update_data['start_hour']) || isset($update_data['end_hour'])) {
            $required_time = ['start_hour', 'end_hour', 'start_minute', 'end_minute'];
            foreach ($required_time as $field) {
                if (!isset($update_data[$field]) && !isset($existing[$field])) {
                    die(json_encode(['response' => 'failed', 'message' => "Field waktu lengkap diperlukan jika diupdate"]));
                }
            }
        }

        // Cek konflik jadwal
        $pid = isset($update_data['pid']) ? intval($update_data['pid']) : $existing['pid'];
        $did = isset($update_data['did']) ? intval($update_data['did']) : $existing['did'];
        $weekday = isset($update_data['weekday']) ? intval($update_data['weekday']) : $existing['weekday'];

        $start_hour = isset($update_data['start_hour']) ? $update_data['start_hour'] : $existing['start_hour'];
        $start_minute = isset($update_data['start_minute']) ? $update_data['start_minute'] : $existing['start_minute'];
        $end_hour = isset($update_data['end_hour']) ? $update_data['end_hour'] : $existing['end_hour'];
        $end_minute = isset($update_data['end_minute']) ? $update_data['end_minute'] : $existing['end_minute'];

        $start = ($start_hour * 60) + $start_minute;
        $end = ($end_hour * 60) + $end_minute;

        $conflict_check = $base->dbGetOne("SELECT COUNT(dsid) FROM doctor_schedule
            WHERE pid = $pid
            AND did = $did
            AND weekday = $weekday
            AND dsid != $dsid
            AND (($start < (end_hour * 60 + end_minute))
            AND ($end > (start_hour * 60 + start_minute)))");

        if ($conflict_check > 0) {
            die(json_encode(['response' => 'failed', 'message' => 'Jadwal bertabrakan dengan jadwal lain']));
        }

        // Update data ke database
        $sql = "SELECT * FROM doctor_schedule WHERE dsid = {$dsid}";
        $rs = $base->dbquery($sql);
        $sqli = $base->db->getUpdateSQL($rs, $update_data);
        $ok = $base->dbquery($sqli);

        if ($ok) {
            $base->db->commitTrans();
            $response = [
                'response' => 'success',
                'message' => 'Jadwal berhasil diperbarui',
                'dsid' => $dsid,
            ];
        } else {
            $base->db->rollBackTrans();
            $response = [
                'response' => 'failed',
                'message' => 'Gagal memperbarui jadwal',
            ];
        }
    }

    if ($return_type == 'xml') {
        header('Content-Type: text/xml');
        die($this->set_data_xml_array($response));
    } else {
        header('Content-Type: application/json');
        die(json_encode($response));
    }
}


public function sub_get_list_paket_homecare($base, $passing_return = NULL) {
		$this->homecare_api_log_start($base, 'get_list_paket_homecare');
    if($passing_return != '') {
        $return_type = $passing_return;
    } else {
        $return_type = $this->get_var('return_type', 'json', 'txt');
    }

    $check_auth = $this->homecare_check_auth($base, $return_type);

    if($check_auth == false) {
        // paket yang ditampilkan (config hc_api_prid_list, pisahkan koma)
        $prid_list = preg_replace('/[^0-9,]/', '', $this->homecare_config($base, 'hc_api_prid_list', '180,181,183'));
        // Query untuk mendapatkan paket dengan total harga
        $sql = "SELECT
                    p.prid,
                    p.paket_nama,
                    COALESCE(SUM(d.sales_rs + d.cost_dr + d.cost_jp), 0) AS total_harga
                FROM paket_rawat p
                LEFT JOIN paket_rawat_detail d ON p.prid = d.prid
                                WHERE p.prid IN ({$prid_list})
                GROUP BY p.prid, p.paket_nama
                ORDER BY p.paket_nama";

        $rs = $base->dbQuery($sql);

        $param = array('prid', 'paket_nama', 'total_harga');

        if($return_type == 'xml') {
            $data = $this->set_data_xml($rs, $param);
        } else {
            $data = $this->set_data_json($rs, $param);
        }
    }

    if($passing_return != '') {
        return $data;
    } else {
        die($data);
    }
}


public function sub_get_detail_paket_homecare($base, $passing_return = NULL) {
		$this->homecare_api_log_start($base, 'get_detail_paket_homecare');
    if($passing_return != '') {
        $return_type = $passing_return;
    } else {
        $return_type = $this->get_var('return_type', 'json', 'txt');
    }

    $check_auth = $this->homecare_check_auth($base, $return_type);

    if($check_auth == false) {
        $prid = $this->get_var('prid', 0, 'int');

        // Query detail paket dengan breakdown harga
        $sql = "SELECT
                    p.prid,
                    p.paket_nama,
                    d.item_text
                FROM paket_rawat p
                LEFT JOIN paket_rawat_detail d ON p.prid = d.prid
                WHERE p.prid = ".$prid."
                ORDER BY d.item_text";

        $rs = $base->dbQuery($sql);

        // Hitung total
        $total_sql = "SELECT
                        COALESCE(SUM(sales_rs + cost_dr + cost_jp), 0) AS total_harga
                      FROM paket_rawat_detail
                      WHERE prid = ".$prid;
        $total = $base->dbGetOne($total_sql);

        // Format output
        $output = array();
        while(!$rs->EOF) {
            $output[] = $rs->fields;
            $rs->MoveNext();
        }

        $data = array(
            'paket' => $output,
            'total_harga' => $total
        );

        if($return_type == 'xml') {
            header('Content-Type: text/xml');
            $data = $this->array_to_xml($data, new SimpleXMLElement('<root/>'));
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

    // add by man
    public function sub_homecare_nurse_register($base)
    {
		$this->homecare_api_log_start($base, 'homecare_nurse_register');
		$hc_user_id = intval($this->homecare_config($base, 'hc_api_user_id', -845));
		$hc_nurse_did = intval($this->homecare_config($base, 'hc_api_nurse_did', 161));
		$this->homecare_check_auth($base, 'json');
        header('Content-Type: application/json');

        $act = $this->get_var('act', '', 'txt');
        $pid = $this->get_var('pid', 0, 'int');


        if ($act === 'insert') {
                            $msg = $this->_validate_required(['sex' => 'Jenis Kelamin', 'name_real' => 'Nama Lengkap', 'birth_place' => 'Tempat Lahir', 'expire_date' => 'Tanggal Kadaluarsa SIP', 'str' => 'STR', 'expire_date_str' => 'Tanggal Kadaluarsa STR', 'nurse_id' => 'NO ID Keterangan Pekerjaan', 'join_bdate' => 'tgl masuk', 'join_bmonth' => 'bulan masuk', 'join_byear' => 'tahun masuk']);
                if ($msg != '') {
                        echo json_encode(["status" => "error", "message" => $msg]);
                        return;
                }
        // INSERT
//  echo 'here';
//  exit;
            loadclass('modules.doctor');
            $newpid = doctor::get_next_doctor_id($base);
                $record = [
                    'pid' => $newpid,
                    'name_family'     => $this->get_var('name_family','','txt'),
                    'name_marga'      => ($this->get_var('name_marga', '', 'string') == '') ? 'null' : $this->get_var('name_marga', '', 'string'),
                    'name_real'       => $this->get_var('name_real','','txt'),
                    'birth_place'     => $this->get_var('birth_place','','txt'),
                    'date_birth'      => "{$this->get_var('byear', '', 'string')}-{$this->get_var('bmonth', '', 'string')}-{$this->get_var('bdate', '', 'string')}",
                    'sex'             => $this->get_var('sex', '', 'string'),
                    'addr_str'        => $this->get_var('addr_str','','txt'),
                    'job'             => $this->get_var('job','','txt'),
                    'addr_zip'        => $this->get_var('addr_zip', '', 'string'),
                    'kelurahan'       => $this->get_var('kelurahan', '', 'string'),
                    'kecamatan'       => $this->get_var('kecamatan', '', 'string'),
                    'kabupaten'       => $this->get_var('kabupaten', '', 'string'),
                    'addr_province'   => $this->get_var('addr_prov', '', 'string'),
                    'citizenship'     => $this->get_var('citizenship', '', 'string'),
                    'ph_code'         => $this->get_var('ph_code', '', 'string'),
                    'ph_nr'           => $this->get_var('ph_nr', '', 'string'),
                    'office_ph_code'  => $this->get_var('oph_code', '', 'string'),
                    'office_ph_nr'    => $this->get_var('oph_nr', '', 'string'),
                    'mobile_nr'       => $this->get_var('mobile_nr', '', 'string'),
                    'office_addr'     => $this->get_var('off_addr', '', 'string'),
                    'last_education'  => $this->get_var('last_edu', '', 'string'),
                    'nat_id_nr'       => $this->get_var('nat_idnr', '', 'string'),
                    'religion'        => $this->get_var('religion', '', 'string'),
                    'is_nurse'        => $this->get_var('is_nurse', '', 'string'),
                    'is_apoteker'     => $this->get_var('is_apoteker', 'f', 'txt'),
                    'user_name'       => $this->get_var('user_name', '', 'string'),
                    'pass'            => $this->get_var('pass', '', 'string'),
                    'nurse_dept'      => $this->get_var('nurse_dept', '', 'string'),
                    'sip'             => $this->get_var('sip', '', 'string'),
                    'str'             => $this->get_var('str', '', 'string'),
                    'expire_date'     => $this->get_var('expire_date', '', 'string'),
                    'modify_id'       => $_SESSION['userdata']->login_id,
                    'is_emp'          => 't' // default
                ];

                $record2 = [
                    'pid' => $newpid,
                    'short_id'           => $this->get_var('short_id', '', 'string'),
                    'job_function_title' => $this->get_var('job_function_title', '', 'string'),
                    'sip'                => $this->get_var('sip', '', 'string'),
                    'str'                => $this->get_var('str', '', 'string'),
                    'expire_date'        => $this->get_var('expire_date', '', 'string'),
                    'expire_date_str'    => $this->get_var('expire_date_str', '', 'string'),
                    'contract_class'     => $this->get_var('contract_class', '', 'string'),
                    'nik'                => $this->get_var('nik', '', 'string'),
                    'nomor_dokter'       => $this->get_var('nurse_id', '', 'string')
                ];

                // Join Date
                if ($this->get_var('join_byear', '', 'string') != '') {
                    $record2['date_join'] = "{$this->get_var('join_byear', '', 'string')}-{$this->get_var('join_bmonth', '', 'string')}-{$this->get_var('join_bdate', '', 'string')}";
                } else {
                    $record2['date_join'] = '';
                }

                // Exit Date
                if ($this->get_var('exit_byear', '', 'string') != '') {
                    $record2['date_exit'] = "{$this->get_var('exit_byear', '', 'string')}-{$this->get_var('exit_bmonth', '', 'string')}-{$this->get_var('exit_bdate', '', 'string')}";
                } else {
                    $record2['date_exit'] = '';
                }

                // Contract Start
                if ($this->get_var('con_start_byear', '', 'string') != '') {
                    $record2['contract_start'] = "{$this->get_var('con_start_byear', '', 'string')}-{$this->get_var('con_start_bmonth', '', 'string')}-{$this->get_var('con_start_bdate', '', 'string')}";
                } else {
                    $record2['contract_start'] = '';
                }

                // Contract End
                if ($this->get_var('con_end_byear', '', 'string') != '') {
                    $record2['contract_end'] = "{$this->get_var('con_end_byear', '', 'string')}-{$this->get_var('con_end_bmonth', '', 'string')}-{$this->get_var('con_end_bdate', '', 'string')}";
                } else {
                    $record2['contract_end'] = '';
                }





            $base->db->beginTrans();
        // Mulai transaksi
    try {
            // INSERT ke person
            $sql = "SELECT * FROM person WHERE pid= -1";
        $rs = $base->dbquery($sql);
        $sql = $base->db->GetInsertSQL($rs, $record);
        $insert_person = $base->dbquery($sql);

            if (!$insert_person) {
                throw new Exception("Gagal insert person");
            }

            // INSERT ke emp
            $rs2 = $base->db->Execute("SELECT * FROM emp WHERE empid = -1");
            $sql2 = $base->db->GetInsertSQL($rs2, $record2);
            $insert_emp = $base->dbquery($sql2);

            if (!$insert_emp) {
                throw new Exception("Gagal insert emp");
            }

            $empid = $base->dbGetOne("SELECT currval('emp_empid_seq')");

            // INSERT ke doctor_dept (did dari config hc_api_nurse_did, default 161)
            $rec_dept = [
                'empid' => $empid,
                'did' => $hc_nurse_did
            ];
            $rs3 = $base->db->Execute("SELECT * FROM doctor_dept WHERE 1=2");
            $sql3 = $base->db->GetInsertSQL($rs3, $rec_dept);
            $insert_dept = $base->dbquery($sql3);

            if (!$insert_dept) {
                throw new Exception("Gagal insert doctor_dept");
            }


    // Jika semua sukses, commit transaksi
    $base->db->commitTrans();
    echo json_encode([
        "status" => "success",
        "message" => "Data Berhasil Disimpan",
        "pid" => $newpid
    ]);
    exit;
    return;

} catch (Exception $e) {
    // Jika error, rollback transaksi
    $base->db->rollBackTrans();
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
    exit;
    return;
}




        } elseif ($act === 'update') {
            if (!$pid) {
                echo json_encode(["status" => "error", "message" => "PID diperlukan untuk update"]);
                return;
            }
                $record = [
                    //'pid' => $newpid,
                    'name_family'     => $this->get_var('name_family','','txt'),
                    'name_marga'      => ($this->get_var('name_marga', '', 'string') == '') ? 'null' : $this->get_var('name_marga', '', 'string'),
                    'name_real'       => $this->get_var('name_real','','txt'),
                    'birth_place'     => $this->get_var('birth_place','','txt'),
                    'date_birth'      => "{$this->get_var('byear', '', 'string')}-{$this->get_var('bmonth', '', 'string')}-{$this->get_var('bdate', '', 'string')}",
                    'sex'             => $this->get_var('sex', '', 'string'),
                    'addr_str'        => $this->get_var('addr_str','','txt'),
                    'job'             => $this->get_var('job','','txt'),
                    'addr_zip'        => $this->get_var('addr_zip', '', 'string'),
                    'kelurahan'       => $this->get_var('kelurahan', '', 'string'),
                    'kecamatan'       => $this->get_var('kecamatan', '', 'string'),
                    'kabupaten'       => $this->get_var('kabupaten', '', 'string'),
                    'addr_province'   => $this->get_var('addr_prov', '', 'string'),
                    'citizenship'     => $this->get_var('citizenship', '', 'string'),
                    'ph_code'         => $this->get_var('ph_code', '', 'string'),
                    'ph_nr'           => $this->get_var('ph_nr', '', 'string'),
                    'office_ph_code'  => $this->get_var('oph_code', '', 'string'),
                    'office_ph_nr'    => $this->get_var('oph_nr', '', 'string'),
                    'mobile_nr'       => $this->get_var('mobile_nr', '', 'string'),
                    'office_addr'     => $this->get_var('off_addr', '', 'string'),
                    'last_education'  => $this->get_var('last_edu', '', 'string'),
                    'nat_id_nr'       => $this->get_var('nat_idnr', '', 'string'),
                    'religion'        => $this->get_var('religion', '', 'string'),
                    'is_nurse'        => $this->get_var('is_nurse', '', 'string'),
                    'is_apoteker'     => $this->get_var('is_apoteker', 'f', 'txt'),
                    'user_name'       => $this->get_var('user_name', '', 'string'),
                    'pass'            => $this->get_var('pass', '', 'string'),
                    'nurse_dept'      => $this->get_var('nurse_dept', '', 'string'),
                    'sip'             => $this->get_var('sip', '', 'string'),
                    'str'             => $this->get_var('str', '', 'string'),
                    'expire_date'     => $this->get_var('expire_date', '', 'string'),
                    'modify_id'       => $_SESSION['userdata']->login_id,
                    'is_emp'          => 't' // default
                ];

            $record2 = [
                'modify_id' => $hc_user_id
            ];

            $base->db->beginTrans();

            $rs = $base->db->Execute("SELECT * FROM person WHERE pid = '$pid'");
            $sql = $base->db->GetUpdateSQL($rs, $record);
            $base->dbquery($sql);

            $rs2 = $base->db->Execute("SELECT * FROM emp WHERE pid = '$pid'");
            $sql2 = $base->db->GetUpdateSQL($rs2, $record2);
            $base->dbquery($sql2);

            $empid = $base->dbGetOne("SELECT empid FROM emp WHERE pid = '$pid'");

            $base->dbquery("DELETE FROM doctor_dept WHERE empid='$empid'");
            $rec_dept = ['empid' => $empid, 'did' => $hc_nurse_did]; // config hc_api_nurse_did
            $rs3 = $base->db->Execute("SELECT * FROM doctor_dept WHERE 1=2");
            $sql3 = $base->db->GetInsertSQL($rs3, $rec_dept);
            $base->dbquery($sql3);

            $base->db->commitTrans();
            echo json_encode(["status" => "success", "message" => "Data berhasil diperbarui"]);

        } elseif ($act === 'delete') {
            if (!$pid) {
                echo json_encode(["status" => "error", "message" => "PID diperlukan untuk delete"]);
                return;
            }

            $sql = "DELETE FROM person WHERE pid = '$pid'";
            $delete = $base->dbquery($sql);

            if ($delete) {
                echo json_encode(["status" => "success", "message" => "Data berhasil dihapus"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Gagal menghapus data"]);
            }
    } elseif ($act == 'show') {
        $sql = " SELECT
              a.name_real,a.name_marga,a.pid,b.short_id,a.ph_code,a.ph_nr,a.mobile_nr,
              a.sex,b.job_function_title,b.ir_code,b.date_join,b.is_discharged,a.is_nurse, b.empid, a.esign_certified
            FROM person a,emp b
        WHERE a.pid=b.pid AND (a.is_nurse='t' OR a.is_emp='t') AND a.is_doctor is not true  AND b.is_discharged='f'";

        $rs = $base->dbquery($sql);
        $list = [];
        while (!$rs->EOF) {
                $row = [];

             foreach ($rs->fields as $key => $value) {
                    //$row[$key] = $value;
                if (!is_int($key)) { // hanya ambil key berbentuk nama kolom, bukan angka
                        $row[$key] = $value;
                    }
            }

                $list[] = $row;
                $rs->MoveNext();
        }

        // Contoh output JSON (untuk debug)
        echo json_encode($list, JSON_PRETTY_PRINT);
    } else {
            return json_encode(["status" => "error", "message" => "Aksi tidak dikenali"]);
        }
        exit;
    }

    public function sub_detail_item_pr($base){
		$this->homecare_api_log_start($base, 'detail_item_pr');
        $data_json = json_decode(file_get_contents("php://input"), true);
        if (!is_array($data_json) || empty($data_json)) {
            $data_json = $_POST;
        }
        foreach($data_json as $key => $data){
            $this->Q[$key] = $data;
        }

        $return_type = $this->get_var('return_type', 'json', 'txt');
        $check_auth = $this->homecare_check_auth($base, $return_type);

        if($check_auth == false) {
            try{
                $validate = $this->_validasi_mandatory_request(array(
                    'nomorpr' => 'required|array',
                ));

                if($validate['error'] == true){
                    header('Content-Type: application/json');
                    die(json_encode(['response' => 'failed', 'message' => $validate['message']]));
                }

                $nomorpr_req = $this->get_var('nomorpr', array(), 'string');

                $clean_nomorpr = array();
                foreach($nomorpr_req as $pr){
                    $clean_nomorpr[] = str_replace("'", "''", trim($pr));
                }
                $imp_nomorpr = "'" . implode("','", $clean_nomorpr) . "'";

                $sql = "SELECT aa.nomorpr, g.is_fixed_asset, a.status_item, d.is_oot, d.is_askes, a.kode_supp_app, a.nomorpr_d,
                            a.apidd, a.apid, a.jumlah_app, sum(COALESCE(b.banyak,0)) AS jumlah_po,
                            (a.jumlah_app - sum(COALESCE(b.banyak,0))) AS jum_belum, a.satuan_app AS kode_satuan,
                            a.harga_app AS harga, a.discount_app AS diskon, a.disc_persen_app, a.kode_brg,
                            (CASE WHEN d.nama_brg IS NULL THEN h.nama_barang ELSE d.nama_brg END) AS nama_brg,
                            c.approval_date, g.is_consignee AS konsinyasi,
                            COALESCE(su.nama_supp,'') AS nama_supp, su.duedate
                        FROM approval_proses_d a
                            INNER JOIN approval_proses aa ON a.apid = aa.apid
                            INNER JOIN spb_gudang_kecil ab ON aa.nomorpr = ab.kode_spbgk
                            LEFT JOIN (SELECT bb.nomorpr_d, SUM(bb.banyak) AS banyak
                                FROM spb_gudang_besar_d bb
                                INNER JOIN spb_gudang_besar bc ON bb.po_id = bc.po_id AND bc.is_reject IS NOT TRUE
                                GROUP BY bb.nomorpr_d) b ON a.nomorpr_d = b.nomorpr_d
                            LEFT JOIN mst_supplier su ON (a.kode_supp_app = su.kode_supp)
                            INNER JOIN approval_proses c ON (a.apid = c.apid AND c.is_proccesed_all = TRUE)
                            LEFT JOIN mst_barang d ON d.kode_brg = a.kode_brg
                            LEFT JOIN mst_kel_brg g ON (d.kel_brg = g.kel_brg)
                            INNER JOIN spb_gudang_kecil_d h ON h.kode_spbgk_d = a.nomorpr_d
                            INNER JOIN spb_gudang_kecil i ON i.kode_po = h.kode_po
                        WHERE 1=1 AND NOT(h.is_approve AND COALESCE(h.stop_id, 0) <> 0)
                            AND aa.nomorpr IN ($imp_nomorpr) AND a.apidd_app_type='-1a'
                        GROUP BY aa.nomorpr, a.nomorpr_d, a.apidd, a.apid, a.apidd_app_type, a.jumlah_app,
                            d.is_oot, d.is_askes, a.satuan_app, a.harga_app, a.discount_app,
                            a.disc_persen_app, a.kode_brg, d.kode_brg,
                            (CASE WHEN d.nama_brg IS NULL THEN h.nama_barang ELSE d.nama_brg END),
                            a.kode_supp_app, c.approval_date, g.is_consignee, d.kode_golbrg, d.kel_brg,
                            COALESCE(su.nama_supp,''), su.duedate, c.total_app, g.is_fixed_asset, a.status_item
                        ORDER BY aa.nomorpr, c.approval_date DESC";

                $rs = $base->dbQuery($sql);

                $result = array();
                while(!$rs->EOF){
                    $nomorpr   = $rs->fields['nomorpr'];
                    $jum_app   = $rs->fields['jumlah_app'];
                    $jum_telah = $rs->fields['jumlah_po'];
                    $jum_belum = $jum_app - $jum_telah;
                    $disc      = ($rs->fields['harga'] != 0) ? (floatval($rs->fields['diskon']) / floatval($rs->fields['harga'])) * 100 : 0;

                    if($rs->fields['status_item'] == '1'){
                        $status_item = 'CITO';
                    } elseif($rs->fields['status_item'] == '2'){
                        $status_item = 'Reguler';
                    } else {
                        $status_item = '';
                    }

                    $result[$nomorpr][] = array(
                        'supp'            => $rs->fields['nama_supp'],
                        'kdsupp'          => $rs->fields['kode_supp_app'],
                        'apidd'           => $rs->fields['apidd'],
                        'nomorpr_d'       => $rs->fields['nomorpr_d'],
                        'konsinyasi'      => $rs->fields['konsinyasi'],
                        'kode_brg'        => $rs->fields['kode_brg'],
                        'item'            => $rs->fields['nama_brg'] . ($status_item != '' ? ' (' . $status_item . ')' : ''),
                        'kode_sat'        => $rs->fields['kode_satuan'],
                        'jml_belum_order' => $jum_belum,
                        'harga'           => $rs->fields['harga'],
                        'harga_curr'      => floatval($rs->fields['harga']),
                        'disc'            => (($rs->fields['diskon'] != 0) && ($rs->fields['disc_persen_app'] == 0)) ? number_format($disc, 2, '.', '') : $rs->fields['disc_persen_app'],
                        'diskon_curr'     => floatval($rs->fields['diskon']),
                        'diskon_rp'       => $rs->fields['diskon'],
                        'duedate'         => $rs->fields['duedate'],
                        'tgl'             => ($rs->fields['approval_date'] == '') ? '' : date('d-m-Y', strtotime($rs->fields['approval_date'])),
                        'jml_app'         => ($jum_app == '') ? 0 : $jum_app,
                        'jml_telah_order' => ($jum_telah == '') ? 0 : $jum_telah,
                    );

                    $rs->moveNext();
                }

                header('Content-Type: application/json');
                die(json_encode(['response' => 'success', 'data' => $result]));

            } catch (Exception $e){
                header('Content-Type: application/json');
                die(json_encode(['response' => 'failed', 'message' => 'Server internal error.']));
            }
        }
    }
	// Bridging_Homecare[AI] END

}

?>
