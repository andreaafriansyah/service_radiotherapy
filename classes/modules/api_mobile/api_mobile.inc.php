<?php

/**
 * function (api/webservice) untuk kebutuhan proses online registration
 */

class api_mobile extends Modules
{
	
	var $modname = "api_mobile";
	var $mst_dir = "./lab_uploaded_files/";


	function api_mobile ( &$base, $submenu="" ) {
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
		header('Access-Control-Allow-Origin: *');
		//header('Access-Control-Allow-Methods: 	$check_auth 	= $this->check_authorization($base, $return_type);
		//GET, PUT, POST, DELETE, OPTIONS');
		header('Access-Control-Max-Age: 1000');
		header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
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
			$data = '<xml version="1.0"><resultDesc>success</resultDesc><resultCode>0</resultCode><count>0</count><data>NULL</data></xml>';
		} else {
			$count = $result->recordCount();
			$data = '<xml version="1.0"><resultDesc>success</resultDesc><resultCode>0</resultCode><count>'.$count.'</count>';

			if($count > 1) {
				$index = 0;
				while(!$result->EOF) {
					$data .= '<content><data_'.$index.'>';

					foreach ($param as $key => $value) {
							$data .= '<'.$value.'>'.htmlspecialchars(htmlentities($result->fields[$value])).'</'.$value.'>';
					}

					$data .= '</data_'.$index.'></content>';

					$result->moveNext();
					$index++;
				}
			} else {
				while(!$result->EOF) {
					$data .= '<content>';
					foreach ($param as $key => $value) {
						$data .= '<'.$value.'>'.htmlspecialchars(htmlentities($result->fields[$value])).'</'.$value.'>';
					}
					$data .= '</content>';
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
	function set_data_json($result, $param, $passing_return = NULL,$del=false) {
		if($passing_return == NULL) {
			header('Content-Type: application/json');
		}
		if($result->EOF) {
			if($del == true){
				$data = array(
					'code' => 200,
					'message' => $param
				);
			}else{
				$data = array(
					'code' => 200,
					'message' => "not found"
				);
			}
		} else {
			$count = is_object($result) ? $result->recordCount() : count($result);

			$data = array(
				'code' => 200,
				'message' => NULL
			);

			if($count > 1) {
				$index = 0;
				if(is_object($result)){
					while(!$result->EOF) {
						foreach ($param as $key => $value) {
							$data['message'][$index][$value] .= htmlspecialchars(htmlentities($result->fields[$value]));
						}
						$result->moveNext();
						$index++;
					}
				}else{
					foreach ($result as $k1 => $v1) {
						if(!empty($param)){
							foreach ($param as $k2 => $v2){
								$data['message'][$index][$v2] .= htmlspecialchars(htmlentities($v1[$v2]));
							}
						}else{
							foreach ($v1 as $k2 => $v2) {
								$data['message'][$index][$k2] .= htmlspecialchars(htmlentities($v2));
							}
						}
						
						$index++;
					}
				}
			} else {
				if(is_object($result)){
					while(!$result->EOF) {
						foreach ($param as $key => $value) {
							$data['message'][$value] .= htmlspecialchars(htmlentities($result->fields[$value]));
						}
						$result->moveNext();
					}
				}else{
					foreach ($result as $k1 => $v1) {
						if(!empty($param)){
							foreach ($param as $k2 => $v2){
								$data['message'][$v2] .= htmlspecialchars(htmlentities($v1[$v2]));
							}
						}else{
							foreach ($v1 as $k2 => $v2) {
								$data['message'][$k2] .= htmlspecialchars(htmlentities($v2));
							}
						}
					}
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
    
		// $headers = getallheaders();
		// list($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) = explode(':' , base64_decode(substr($headers["Authorization"], 6)));
		list($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) = explode(':' , base64_decode(substr($_SERVER['REDIRECT_HTTP_AUTHORIZATION'], 6)));

		$req_secret_user 	= $_SERVER['PHP_AUTH_USER'];
		$req_secret_pass 	= $_SERVER['PHP_AUTH_PW'];

		// $req_secret_user 	= $this->get_header_server('PHP_AUTH_USER');
		// $req_secret_pass 	= $this->get_header_server('PHP_AUTH_PW');
		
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
		$no_rm = str_replace("9000-", "", $no_rm);
		$result = str_replace("-", "", $no_rm);
		return $result;
	}

	/** START API FUNCTION  */

	function sub_act_search_patient($base  ){
		$check_auth 	= $this->check_authorization($base, $return_type);
		$post_new 		= $this->get_var('data');

		if($post_new != '' ){
			$nor_m		= $post_new['no_rm'];
			$tgl_lahir = $post_new['tgl_lahir'];
		} else {
			$nor_m		= $this->get_var('no_rm');
			$tgl_lahir	= $this->get_var('tgl_lahir');
		}

		$nor_m = $this->unconvert_no_rm($nor_m);	
		$nor_m = str_replace('-', '', $nor_m);
		$leng = strlen($nor_m);
		if($check_auth == false){
			$addsql = '';
			if ($leng == 16) {
				if($nor_m != '' && $tgl_lahir != '') {
					$sql 	= "SELECT * , date(date_birth) as tgl_lahir FROM person WHERE nat_id_nr = '".$nor_m ."' AND date(date_birth) = '".$tgl_lahir."'" ;
					$rs		= $base->dbQuery($sql);
					
					if($rs->EOF){
						$data[0]['status'] = 'failed';
						$data[0]['isi'] = 'Data tidak ditemukan';
						$param = array('status' ,'isi');
						$data = $this->set_data_json($data, $param);
					} else {
						$x = 0;
						while(!$rs->EOF){
							$data[$x]['pid']	= $rs->fields['pid'];
							$data[$x]['norm']	= $rs->fields['pid'];
							$data[$x]['nama']	= $rs->fields['name_real'];
							$data[$x]['tgl_lahir']	= $rs->fields['tgl_lahir'];
							$data[$x]['tanggal']	= $rs->fields['tgl_lahir'];
							$data[$x]['sex']	= $rs->fields['sex'];
							$data[$x]['mobile']	= $rs->fields['mobile_nr1'];
							$data[$x]['email']	= $rs->fields['email'];
							$data[$x]['alamat']	= $rs->fields['addr_ktp'];
							$data[$x]['idcard']	= $rs->fields['nat_id_nr'];
							$data[$x]['jenis_kelamin'] = strtoupper($rs->fields['sex']);
							$x++;
							$rs->moveNext();
						}
						$param = array('pid', 'norm', 'tgl_lahir', 'nama', 'jenis_kelamin', 'tanggal', 'sex', 'mobile', 'email', 'alamat', 'idcard', 'jenis_kelamin') ;
						$data = $this->set_data_json($data, $param);
					}		
				}else {
					$data[0]['status'] = 'failed';
					$data[0]['isi'] = 'Tidak boleh ada yang tidak diisi';
					$param = array('status', 'isi');
					$data = $this->set_data_json($data, $param);
				}
			}else{
				if($nor_m != '' && $tgl_lahir != '') {
					if($nor_m 	!= '') $addsql .= " AND pid = ".$nor_m ;
					if($tgl_lahir	!= '') $addsql .= " AND date(date_birth) = '".$tgl_lahir."'" ;			
		
					$sql 	= "SELECT * , date(date_birth) as tgl_lahir FROM person WHERE pid = ".$nor_m ." AND date(date_birth) = '".$tgl_lahir."'" ;
					$rs		= $base->dbQuery($sql);
					
					if($rs->EOF){
						$data[0]['status'] = 'failed';
						$data[0]['isi'] = 'Data tidak ditemukan';
						$param = array('status' ,'isi');
						$data = $this->set_data_json($data, $param);
					} else {
						$x = 0;
						while(!$rs->EOF){
							$data[$x]['pid']	= $rs->fields['pid'];
							$data[$x]['norm']	= $rs->fields['pid'];
							$data[$x]['nama']	= $rs->fields['name_real'];
							$data[$x]['tgl_lahir']	= $rs->fields['tgl_lahir'];
							$data[$x]['tanggal']	= $rs->fields['tgl_lahir'];
							$data[$x]['sex']	= $rs->fields['sex'];
							$data[$x]['mobile']	= $rs->fields['mobile_nr1'];
							$data[$x]['email']	= $rs->fields['email'];
							$data[$x]['alamat']	= $rs->fields['addr_ktp'];
							$data[$x]['idcard']	= $rs->fields['nat_id_nr'];
							$data[$x]['jenis_kelamin'] = strtoupper($rs->fields['sex']);
							$x++;
							$rs->moveNext();
						}
						$param = array('pid', 'norm', 'tgl_lahir', 'nama', 'jenis_kelamin', 'tanggal', 'sex', 'mobile', 'email', 'alamat', 'idcard', 'jenis_kelamin') ;
						$data = $this->set_data_json($data, $param);
					}
				}  else {
					$data[0]['status'] = 'failed';
					$data[0]['isi'] = 'Tidak boleh ada yang tidak diisi';
					$param = array('status', 'isi');
					$data = $this->set_data_json($data, $param);
				}
			}
		}
		header('Content-Type: application/json');
		die($data);
	}
	
	function sub_get_poliklinik($base ) {
		$check_auth = $this->check_authorization($base, $return_type);
		if($check_auth == false) {
			$idpoli = $this->get_var('did');
			if($idpoli != "") {
				$qpoli = "and did='{$idpoli}'";
			}
			$sql_poli = "SELECT a.did, a.name_formal as nama_poli
				from department a
				join doctor_schedule b on a.did = b.did
				where is_inactive is false ".$qpoli." 
				group by a.did, a.name_formal
				order by a.did";
			$rs_sql_poli = $base->dbQuery($sql_poli);
			$param = array('did', 'nama_poli');
			$data = $this->set_data_json($rs_sql_poli, $param);
		}
		header('Content-Type: application/json');
		die($data);
	}

	public function sub_get_specialist($base) {
		$sql = "SELECT tm.tmid, 
				tm.description as specialist
			from tenaga_medis tm
			join person p on tm.tmid = p.tmid
			join emp em on p.pid = em.pid
			WHERE 
				p.pid < 0 and 
				p.is_doctor is true and 
				em.is_discharged is false
			group by tm.tmid, tm.description
			ORDER by tm.description, tm.tmid";
		
		$rs = $base->dbQuery($sql);
		$param = array('tmid', 'specialist');
		$data = $this->set_data_json($rs, $param);
		header('Content-Type: application/json');
		die($data);
	}

	public function sub_get_doctor_search($base) {
		if ($this->get_var('date') != '') {
			$date = date('w', strtotime($this->get_var('date')));
		} else {
			$date = '';
		}

		$data		= array(
			"date"		=> $date,
			"time"		=> $this->get_var('time'),
			"tmid"		=> $this->get_var('tmid'),
			"search"	=> $this->get_var('search'),
		);

		$limit = $this->get_var('limit');
		if(empty($limit)) {
			$limit = 20;
		}
		$currentpage = $this->get_var('currentpage');
		if(empty($currentpage)) {
			$currentpage = 1;
		}

		$currentpage = (int) $currentpage;
		$limit = (int) $limit; 
		$offset = ($currentpage - 1) * $limit;

		if ($data['tmid'] != -1) {
			$addsql2 = " and dm.tmid = ".$data['tmid'];
		}

		if (!empty($data['search'])) {
			//$addsql4 = " and dm.nama_dokter ilike '%".$data['search']."%' ";
			$addsql4 = " and bb.name_real ilike '%".$data['search']."%' ";
		}
		if($data['date'] != '') {
			$addsql3 = " and cc.weekday =".$data['date'];
		}

		switch($data['time']) {
			case -1:
				$addsql3 .= ''; 
				break;
			case 0:
				$addsql3 .= ' and cc.start_hour::integer > 0 
					and cc.start_hour::integer <= 12';
				break;
			case 1:
				$addsql3 .= ' and cc.start_hour::integer > 12 
					and cc.start_hour::integer <= 16';
				break;
			case 2:
				$addsql3 .= ' and cc.start_hour::integer > 16
					and cc.start_hour::integer <= 23';
				break;
		}

					/*join
				(SELECT distinct aaa.pid
					from doctor_schedule aaa 
					where 
						(aaa.status is null or aaa.status <> 'f') and 
						aaa.start_hour::int <> 0 AND 
						aaa.end_hour::int <> 0 
						$addsql3
					group by aaa.pid
				) aa on bb.pid=aa.pid*/

		$sql = "SELECT 
			bb.pid, bb.name_real as name, bb.sex, dm.description as specialist--, bb.foto_mobile
			from person bb
			join emp em on bb.pid = em.pid
			join tenaga_medis dm on bb.tmid = dm.tmid
			join doctor_schedule cc on bb.pid=cc.pid 
			where 
				cc.start_hour::int <> 0 AND 
				cc.end_hour::int <> 0 and (cc.status is null or cc.status <> 'f')
				$addsql3
				and bb.pid < 0 and 
				bb.is_doctor is true and 
				em.is_discharged is false
				$addsql2 
				$addsql4
			group by bb.pid, bb.name_real, bb.sex, dm.description--, bb.foto_mobile
			order by bb.name_real
			LIMIT $limit OFFSET $offset
			";

			//die($sql);

		$rs = $base->dbQuery($sql);

		if($rs->EOF) {
			$datas[0]['status'] = 'failed';
			$datas[0]['isi'] = 'Data tidak ditemukan';
			$param = array('status' ,'isi');
			$dataout = $this->set_data_json($datas, $param);
		} else {
			$paths = $base->kcfg['basedir'].'mobileservice/foto/';
			$path = $base->kcfg['url'].'mobileservice/foto/';
			// khusus devel
			$path = str_replace("devel_mobile/", "", $path);
			$paths = str_replace("devel_mobile/", "", $paths);
			// khusus devel
			
			$x = 0;
			while(!$rs->EOF){
				$datas[$x]['pid'] = $rs->fields['pid'];
				$datas[$x]['name'] = $rs->fields['name'];
				$datas[$x]['sex'] = $rs->fields['sex'];
				$datas[$x]['specialist']	= $rs->fields['specialist'];

				if(!empty($rs->fields['foto_mobile'])) {
					$filename = $rs->fields['foto_mobile'];
					if(file_exists($paths.$filename)) {
						$foto_file = $path.$filename;
					}
					//$file = base64_encode(file_get_contents($foto_file));
					
					//$datas[$x]['foto'] = strtoupper($file);
					$datas[$x]['foto'] = $foto_file;
					$datas[$x]['nmfoto'] = $filename;

					unset($file);
					unset($foto_file);
					unset($filename);
				} else {
					$datas[$x]['foto'] = "";
					$datas[$x]['nmfoto']	= "";
				}
				$x++;
				$rs->moveNext();
			}
			
			$param = array('pid', 'name', 'sex', 'specialist', 'foto' );
			$dataout = $this->set_data_json($datas, $param);
		}
		header('Content-Type: application/json');
		die($dataout);
	}

	function sql_generateschedulrebasedate($tanggal,$pid, $week) {
		
		return "SELECT * from (select 
				a.tmid, a.description as specialist, b.pid,
				b.name_real as doctor, c.did, c.dsid, c.weekday, 
				c.start_minute,c.end_minute, 
				c.start_hour, c.end_hour, '".$tanggal."' as tanggal,
				c.sesi,
				case 
					when c.jadwal_default = 'f' then 
						case when c.start_period <= '".$tanggal."' and c.end_period >= '".$tanggal."' then 
							case when (SELECT xx1.dsid
									from doctor_schedule xx1 
									where xx1.pid = b.pid and 
										xx1.jadwal_default is false and 
										xx1.weekday = c.weekday and 
										xx1.sesi = c.sesi and 
										xx1.start_period <= '".$tanggal."' 
										and xx1.end_period >= '".$tanggal."' order by xx1.start_period desc limit 1) <> c.dsid then 'f'
									else 't'
							end
							else 'f' 
						end
					else 
						case when (
								select count(xx.dsid) 
								from doctor_schedule xx 
								where xx.pid = b.pid and 
									xx.jadwal_default is false and 
									xx.weekday = c.weekday and 
									xx.sesi = c.sesi and 
									xx.start_period <= '".$tanggal."' 
									and xx.end_period >= '".$tanggal."') > 0 then 'f'
							else 't'
						end
				end sstatus,
				d.duid, d.mulai as start_cuti, d.akhir as end_cuti, d.pid_change
				from tenaga_medis a
				join person b on a.tmid = b.tmid 
				join emp be on b.pid = be.pid
				join doctor_schedule c on b.pid = c.pid
				left join doctor_unschedule d on b.pid = d.pid and d.akhir >= '".$tanggal."'
				where b.pid < 0 and b.is_doctor is true and c.is_del is false and be.is_discharged is false 
				and b.pid=".$pid." and c.weekday = ".$week."
				) x 
				where x.sstatus = 't' 
				order by x.tmid, x.pid, x.weekday, x.sesi";
	}

	function renderjadwal($jadwal) {
		foreach ($jadwal as $k=>$v) {
			$groups[$v['tmid']]['tmid'] = $v['tmid'];
			$groups[$v['tmid']]['specialist'] = $v['specialist'];
			$groups[$v['tmid']]['doctors'][$v['pid']]['pid'] = $v['pid'];
			$groups[$v['tmid']]['doctors'][$v['pid']]['dokter'] = $v['dokter'];
			if(!empty($v['cuti_start_date'])) {
				$groups[$v['tmid']]['doctors'][$v['pid']]['cuti'][$v['cuti']]['cuti'] = $v['cuti'];
				$groups[$v['tmid']]['doctors'][$v['pid']]['cuti'][$v['cuti']]['cuti_start_date'] = $v['cuti_start_date'];
				$groups[$v['tmid']]['doctors'][$v['pid']]['cuti'][$v['cuti']]['cuti_end_date'] = $v['cuti_end_date'];
				$groups[$v['tmid']]['doctors'][$v['pid']]['cuti'][$v['cuti']]['doc_change'] = $v['doc_change'];
			} else {
				$groups[$v['tmid']]['doctors'][$v['pid']]['cuti'][$v['cuti']] = NULL;
			}
			$groups[$v['tmid']]['doctors'][$v['pid']]['schedule'][$v['dsid']]['tanggal'] = $v['tanggal'];
			$groups[$v['tmid']]['doctors'][$v['pid']]['schedule'][$v['dsid']]['did'] = $v['did'];
			$groups[$v['tmid']]['doctors'][$v['pid']]['schedule'][$v['dsid']]['dsid'] = $v['dsid'];
			$groups[$v['tmid']]['doctors'][$v['pid']]['schedule'][$v['dsid']]['weekday'] = $v['weekday'];
			$groups[$v['tmid']]['doctors'][$v['pid']]['schedule'][$v['dsid']]['start_hour'] = $v['start_hour'];
			$groups[$v['tmid']]['doctors'][$v['pid']]['schedule'][$v['dsid']]['start_minute'] = $v['start_minute'];
			$groups[$v['tmid']]['doctors'][$v['pid']]['schedule'][$v['dsid']]['end_hour'] = $v['end_hour'];
			$groups[$v['tmid']]['doctors'][$v['pid']]['schedule'][$v['dsid']]['end_minute'] = $v['end_minute'];
			$groups[$v['tmid']]['doctors'][$v['pid']]['schedule'][$v['dsid']]['sesi'] = $v['sesi'];
			//$groups[$v['tmid']]['doctors'][$v['pid']]['schedule'][$v['dsid']]['start_period'] = $v['start_period'];
			//$groups[$v['tmid']]['doctors'][$v['pid']]['schedule'][$v['dsid']]['end_period'] = $v['end_period'];
		}
		foreach($groups as $k1=>$v1) {
			foreach($v1['doctors'] as $k2=>$v2){
				foreach($v2['cuti'] as $k2a=>$v2a){
					$cuti[] = $v2a;
				}
				foreach($v2['schedule'] as $k3=>$v3) {
					$schedule[] = $v3;
				}
				$doctors[] = array(
					'pid'	=> $v2['pid'],
					'dokter' => $v2['dokter'],
					'cuti'	=> $cuti,
					'schedules'	=> $schedule
				);
				unset($schedule);
				unset($cuti);
			}
			$return[] = array(
				'tmid'	=> $v1['tmid'],
				'specialist' => $v1['specialist'],
				'doctors'	=> $doctors
			);
			unset($doctors);
		}
		return $return;
	}

	function sub_getScheduleBaseDate($base) {
		$date = $this->get_var('date');
		$pid = $this->get_var('pid');
		
		if(empty($pid)) {
			$xdata[0]['status'] = false;
			$xdata[0]['isi'] = 'pid is required';
			$param = array('status' ,'isi');
			$jsondata = $this->set_data_json($xdata, $param);
			header('Content-Type: application/json');
			die($jsondata);
		}

		if(!empty($date)) {
			//$date = "'".$date."'";
			$xdate = $date;
			$pdate = new DateTime($xdate);
			$date = "'".$date."'";
			$weekday = $pdate->format('N');
			if($weekday == 7) {
				$weekday = 0;
			} 
		} else {
			$date = "date(now())";
			$xdate = date("Y-m-d");
			$pdate = new DateTime($xdate);
			$weekday = $pdate->format('N');
			if($weekday == 7) {
				$weekday = 0;
			} 
		}

		$x1=0;
		$x2=0;
		for ($x=0; $x<7; $x++) {
			$week = $weekday + $x1;
			$tanggal = date( "Y-m-d", strtotime($xdate ." +".$x2." day"));
			$x1++;
			$x2++;
			if($week == 7) {
				$weekday = 0;
				$week = 0 ;
				$x1 = 1;
			}
			$sqlall[] = " (".$this->sql_generateschedulrebasedate($tanggal,$pid, $week ).") ";
		}
		$sql = "";
		foreach($sqlall as $ksql=>$vsql) {
			$sql .= $vsql."UNION ALL";
		}
		$sql = rtrim($sql, 'UNION ALL');
		$sql = "select * from (".$sql.") xall order by xall.tanggal"; 
		$rs = $base->dbQuery($sql);

		unset($tanggal);
		unset($week);
		if($rs->EOF){
			//$param 	= array('No data available');
			$xdata[0]['status'] = false;
			$xdata[0]['isi'] = 'No data available';
			$param = array('status' ,'isi');
			$jsondata = $this->set_data_json($xdata, $param);
			header('Content-Type: application/json');
			die($jsondata);
		} else {
			$x = 0;
			while(!$rs->EOF){
				$jadwal[] = array(
					"tmid"	=> $rs->fields['tmid'],
					"specialist"	=> $rs->fields['specialist'],
					"dokter"	=> $rs->fields['doctor'],
					"did"	=> $rs->fields['did'],
					"dsid"	=> $rs->fields['dsid'],
					"weekday"	=> $rs->fields['weekday'],
					"start_hour"	=> $rs->fields['start_hour'],
					"start_minute"	=> $rs->fields['start_minute'],
					"end_hour"	=> $rs->fields['end_hour'],
					"end_minute"	=> $rs->fields['end_minute'],
					"sesi"	=> $rs->fields['sesi'],
					"pid"	=> $rs->fields['pid'],
					"pid"	=> $rs->fields['pid'],
					"cuti"	=> $rs->fields['duid'],
					"cuti_start_date"	=> $rs->fields['start_cuti'],
					"cuti_end_date"		=> $rs->fields['end_cuti'],
					"doc_change"		=> $rs->fields['pid_change'],
					"tanggal"		=> $rs->fields['tanggal']
				);
				$rs->moveNext();
			}

			$return = $this->renderjadwal($jadwal);
		}
		header('Content-Type: application/json');
		$data = json_encode($return);
		die($data);
	}


	function generatejadwal($base, $date="", $pid="", $tmid="") {
		$where_pid = "";
		$where_tmid = "";
		$wheredate = "";
		$xdate = $date;
		if(!empty($pid)) {
			$where_pid = " and b.pid = {$pid}";
		}

		if(!empty($date)) {
			$date = "'".$date."'";
			$pdate = new DateTime($xdate);
			$weekday = $pdate->format('N');
			if($weekday == 7) {
				$weekday = 0;
			} 
			$wheredate = " and weekday=".$weekday;
		} else {
			$date = "date(now())";
			$xdate = date("Y-m-d");
			$pdate = new DateTime($xdate);
			$weekday = $pdate->format('N');
			if($weekday == 7) {
				$weekday = 0;
			} 
			$wheredate = " and weekday=".$weekday;
		}

		if(!empty($tmid)) {
			$where_tmid = " and a.tmid = {$tmid}";
		} 
		
		$sql = "SELECT * from (select 
			a.tmid, a.description as specialist, b.pid,
			b.name_real as doctor, c.did, c.dsid, c.weekday, 
			c.start_minute,c.end_minute, 
			c.start_hour, c.end_hour, 
			c.sesi, ".$date." as tanggal,
			case 
				when c.jadwal_default = 'f' then 
					case when c.start_period <= ".$date." and c.end_period >= ".$date." then 
						case when (SELECT xx1.dsid
								from doctor_schedule xx1 
								where xx1.pid = b.pid and 
									xx1.jadwal_default is false and 
									xx1.weekday = c.weekday and 
									xx1.sesi = c.sesi and 
									xx1.start_period <= ".$date." 
									and xx1.end_period >= ".$date." order by xx1.start_period desc limit 1) <> c.dsid then 'f'
								else 't'
						end
						else 'f' 
					end
				else 
					case when (
							select count(xx.dsid) 
							from doctor_schedule xx 
							where xx.pid = b.pid and 
								xx.jadwal_default is false and 
								xx.weekday = c.weekday and 
								xx.sesi = c.sesi and 
								xx.start_period <= ".$date." 
								and xx.end_period >= ".$date.") > 0 then 'f'
						else 't'
					end
			end sstatus,
			d.duid, d.mulai as start_cuti, d.akhir as end_cuti, d.pid_change
			from tenaga_medis a
			join person b on a.tmid = b.tmid 
			join emp be on b.pid = be.pid
			join doctor_schedule c on b.pid = c.pid
			left join doctor_unschedule d on b.pid = d.pid and d.akhir >= ".$date."
			where b.pid < 0 and b.is_doctor is true and c.is_del is false and be.is_discharged is false 
			".$where_pid." ".$where_tmid." ".$wheredate."
			) x 
			where x.sstatus = 't' 
			order by x.tmid, x.pid, x.weekday, x.sesi";
		$rs = $base->dbQuery($sql);
		return $rs;
	}

	public function sub_getSchedule($base) {
		$date = $this->get_var('date');
		$pid = $this->get_var('pid');
		$tmid = $this->get_var('tmid');
		
		//if(!empty($))
		$rs = $this->generatejadwal($base, $date, $pid, $tmid);

		if($rs->EOF){
			//$param 	= array('No data available');
			$xdata[0]['status'] = false;
			$xdata[0]['isi'] = 'No data available';
			$param = array('status' ,'isi');
			$jsondata = $this->set_data_json($xdata, $param);
			header('Content-Type: application/json');
			die($jsondata);
		} else {
			$x = 0;
			while(!$rs->EOF){
				$jadwal[] = array(
					"tmid"	=> $rs->fields['tmid'],
					"specialist"	=> $rs->fields['specialist'],
					"dokter"	=> $rs->fields['doctor'],
					"did"	=> $rs->fields['did'],
					"dsid"	=> $rs->fields['dsid'],
					"weekday"	=> $rs->fields['weekday'],
					"start_hour"	=> $rs->fields['start_hour'],
					"start_minute"	=> $rs->fields['start_minute'],
					"end_hour"	=> $rs->fields['end_hour'],
					"end_minute"	=> $rs->fields['end_minute'],
					"sesi"	=> $rs->fields['sesi'],
					"pid"	=> $rs->fields['pid'],
					"pid"	=> $rs->fields['pid'],
					"cuti"	=> $rs->fields['duid'],
					"cuti_start_date"	=> $rs->fields['start_cuti'],
					"cuti_end_date"		=> $rs->fields['end_cuti'],
					"doc_change"		=> $rs->fields['pid_change'],
					"tanggal"		=> $rs->fields['tanggal']
				);
				$rs->moveNext();
			}
			$return = $this->renderjadwal($jadwal);
		}
		/*$param = array('tmid', 'specialist', 'doctors');
		$data = $this->set_data_json($return, $param);*/
		header('Content-Type: application/json');
		$data = json_encode($return);
		die($data);
	}
	
	function sub_appointment($base) {
	
		// $base->db->debug=true;
		$dsid = $this->get_var('dsid');
		$mrid = $this->get_var('mrid');
		$mrid = $this->unconvert_no_rm($mrid);

		$date = $this->get_var('date');
		$birthplace = $this->get_var('birthplace');
		$birthdate = $this->get_var('birthdate');
		$name = $this->get_var('name');
		$sex = $this->get_var('sex');
		$hp = $this->get_var('hp');
		$alamat = $this->get_var('alamat');
		$nik = $this->get_var('nik');
		$email = $this->get_var('email');
		$from = $this->get_var('from');
		$asuransi = $this->get_var('asuransi'); /* 1 = umum, 2 = asuransi, 3 = bpjs */
		$ifirm_id = $this->get_var('ifirm_id');
		$no_bpjs = $this->get_var('no_bpjs');
		$no_kunjungan_bpjs = $this->get_var('no_kunjungan_bpjs');
		$asal_booking = $this->get_var('asal_booking','mobile');
		$data_lain = $this->get_var('data_lain');

		if($asuransi == 1) {
			$asuransi = 'f';
		} else {
			$asuransi = 't';
			$ifirm_id = 2767;
		}

		/*
		// testing
		if(true) {
			$xdata[0]['status'] = "false";
			$xdata[0]['isi'] = 'Jumlah Pasien sudah melebihi kuota maksimal';
			$param = array('status' ,'isi');
			$jsondata = $this->set_data_json($xdata, $param);
			header('Content-Type: application/json');
			die($jsondata);
		}
		*/

		$check_schedule = $base->dbquery("select pid, did, weekday from doctor_schedule where dsid = {$dsid}");
		$doc_id = $check_schedule->fields['pid'];
		$did = $check_schedule->fields['did'];
		

		// check schedule exists
		if(empty($doc_id)) {
			//die ("error nor found");
			$xdata[0]['status'] = false;
			$xdata[0]['isi'] = 'Schedule is not found';
			$param = array('status' ,'isi');
			$jsondata = $this->set_data_json($xdata, $param);
			header('Content-Type: application/json');
			die($jsondata);
		}
		

		//check weekdays
		$pdate = new DateTime($date);
		$weekday = $pdate->format('N');

		if($weekday == 7) {
			$weekday = 0;
		} 
		
		if ($check_schedule->fields['weekday'] != $weekday) {
			//die ("error date and schedule id not match");
			$xdata[0]['status'] = false;
			$xdata[0]['isi'] = 'Date and Schedule ID is not match';
			$param = array('status' ,'isi');
			$jsondata = $this->set_data_json($xdata, $param);
			header('Content-Type: application/json');
			die($jsondata);
		}
		
		$check_cuti_sql = $base->dbquery("select duid, pid_change from doctor_unschedule where pid = $doc_id and 
			mulai <= '".$date."' and akhir >= '".$date."'");
			
		if(!empty($check_cuti_sql->fields['duid'])) {
			if(!empty($check_cuti_sql->fields['pid_change'])) {
				$doc_change = $check_cuti_sql->fields['pid_change'];
			} else {
				//die("dokter sedang cuti tanpa pengganti");
				$xdata[0]['status'] = false;
				$xdata[0]['isi'] = 'Dokter sedang cuti tanpa pengganti';
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);
			}
		}
		
		// informasi data pasien
		if(!empty($mrid)) {
			$sql_person = "SELECT *, age(date_birth) as usia FROM person where pid=$mrid";
			$rs_person = $base->dbquery($sql_person);

			// note: jika rs group dan lebih dari 1 rs
			// dan rmid/pid sesuai dengan rumah sakit
			if (!$rs_person->EOF){
				$usia = str_replace('years','thn', str_replace('mons', 'bln', 
					str_replace('days','hr',$rs_person->fields['usia'])));
				$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', 
				str_replace('day','hr',$usia))) . ')';

				$data['pid'] = $mrid;
				$data['nama']	= ucwords($rs_person->fields['name_real']);
				$data['alamat']	= $rs_person->fields['addr_str'];
				$data['telp_kantor']	= "";
				$data['birth_place']	= $rs_person->fields['birth_place'];
				$data['date_birth']	= $rs_person->fields['date_birth'];
				$data['nama_kantor']	= "";
				$data['telp']	= $rs_person->fields['contact_ph_nr'];
				$data['sex'] = $rs_person->fields['sex'];

				$medrec = $this->get_medical_record_id($rs_person->fields['pid']);
				$patient_name = ucwords($rs_person->fields['name_real']);
				$sex = $rs_person->fields['sex'];

			} else {
				// note: 
				// jika melakukan perjanjian di group rs, 
				// pilihan rsnya ditempat tersebut belum punya rm
				// lakukan langkagh berikut 

				$usia = $base->dbgetone(
					"SELECT age(to_date('$birthdate', 'YYYYMMDD'))");

				$usia = str_replace('years','thn', str_replace('mons', 'bln', 
					str_replace('days','hr',$usia)));
				$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', 
					str_replace('day','hr',$usia))) . ')';

				$data['pid'] = 0;
				$data['nama']	= ucwords($name);
				$data['alamat'] = $alamat;
				$data['telp_kantor'] = "";
				$data['birth_place'] = $birthplace;
				$data['date_birth']	= $birthdate;
				$data['nama_kantor'] = "";
				$data['telp'] = $hp;
				$data['sex'] = (strtoupper($sex)=='MALE')?'m':'f';
				$medrec = " - ";
				$patient_name = ucwords($name);
				$sex = (strtoupper($sex)=='MALE')?'m':'f';
			}
		} else {
			if(empty($birthdate)) {
				$xdata[0]['status'] = false;
				$xdata[0]['isi'] = 'Birthdate is required';
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);
			}

			$data['pid'] = 0;
			$data['nama']	= ucwords($name);
			$data['alamat']	= $alamat;
			$data['telp_kantor']	= "";
			$data['birth_place']	= $birthplace;
			$data['date_birth']	= $birthdate;
			$data['nama_kantor'] = "";
			$data['telp']	= $hp;
			$data['sex'] = (strtoupper($sex)=='MALE')?'m':'f';
			$medrec = " - ";
			$patient_name = ucwords($name);
			$sex = (strtoupper($sex)=='MALE')?'m':'f';
		}
	
		// #### start from teramedik
		$date_birth = $data['date_birth'];
		$pid = $data['pid'] ;

		$jam_praktek = $base->dbgetone("SELECT coalesce(start_hour, '00') || ':' || coalesce(start_minute,'00') as jam 
			FROM doctor_schedule WHERE dsid = {$dsid} ");
		$tgl_janji = date ('Y-m-d H:i', strtotime($date.' '. $jam_praktek));

		$did = $did;
		
		$data['peid'] = $base->dbgetone("SELECT NEXTVAL('perjanjian_peid_seq')");
		$lock_sql = "SELECT * FROM global_setup WHERE setup_name = 'registration_sequence' FOR UPDATE";
		$base->dbQuery($lock_sql);

		// $myque_last = $base->dbgetone("SELECT count(urutan) FROM regpatient_sequence 
		// 	WHERE dsid = {$dsid} AND DATE(reg_date) = DATE('{$tgl_janji}')");
		// if($myque_last == '') {
		// 	$myque = 1;
		// } else {
		// 	$myque = $myque_last + 1;
		// }
		
		/*$myque_last = $base->db->GetOne("SELECT MAX(urutan) FROM regpatient_sequence
	      WHERE dsid = {$dsid} AND DATE(reg_date) = DATE('{$tgl_janji}')");

	    $spare = $base->db->GetOne("SELECT spare_time FROM doctor_schedule WHERE dsid = {$dsid} ");
	    $jam_awals = $base->db->GetOne("SELECT coalesce(start_hour::varchar, '00') || ':' ||
	        coalesce(start_minute::varchar,'00') || ':00' as jam
	        FROM doctor_schedule WHERE dsid = {$dsid} ");
	    $jam_akhir = $base->db->GetOne("SELECT coalesce(end_hour::varchar, '00') || ':' ||
	                                coalesce(end_minute::varchar,'00')  || ':00' as jam
	        FROM doctor_schedule WHERE dsid = {$dsid} ");
	    $myque = $base->db->getOne("SELECT a.rs[1] FROM (
	      SELECT func_que('".$date." ".$jam_awals ."', '".$date." ".$jam_akhir ."', ".$spare.", ".$dsid.", '".$date."', 't') as rs) a
	    ");*/

	    // $que = $this->_quereg($base, $dsid, date('d', strtotime($date)), date('m', strtotime($date)), date('Y', strtotime($date)), 't', 0);
	    // $myque = $que['quereg'];
			$myque = $base->dbGetOne("SELECT COALESCE(MAX(urutan) , 0)  FROM regpatient_sequence WHERE doc_id = ".$doc_id." AND dsid = ".$dsid." AND did = ".$did." AND DATE(reg_date) = DATE(NOW())");

		// $d = date('dd',strtotime($tgl_janji));
		// $m = date('mm',strtotime($tgl_janji));
		// $y = date('yy',strtotime($tgl_janji));
		
		// $sql_app = "SELECT start_hour, start_minute, end_hour, end_minute, spare_time , max_slot
		// 			FROM doctor_schedule WHERE dsid = {$dsid}";
        // $rs_app = $base->dbQuery($sql_app);
        // $start_hour = str_pad($rs_app->fields['start_hour'], 2, "0", STR_PAD_LEFT);
      	// $start_minute = str_pad($rs_app->fields['start_minute'], 2, "0", STR_PAD_LEFT);
      	// $end_hour = str_pad($rs_app->fields['end_hour'], 2, "0", STR_PAD_LEFT);
      	// $end_minute = str_pad($rs_app->fields['end_minute'], 2, "0", STR_PAD_LEFT);	        
      	// $start_work = date('Y-m-d H:i:s', mktime($rs_app->fields['start_hour'],$rs_app->fields['start_minute'],0,$m,$d,$y));
      	// $end_work = date('Y-m-d H:i:s', mktime($rs_app->fields['end_hour'],$rs_app->fields['end_minute'],0,$m,$d,$y));
      	// $reg_date = date('Y-m-d', mktime(0,0,0,$m,$d,$y));	     
      	// $spare_time = $rs_app->fields['spare_time'] > 0  ? $rs_app->fields['spare_time'] : 10; // default dipaksa 10, untuk mengatasi jika di masterdata jadwal dokter belum diisi untuk lama periksanya
      	// $sqlque = "SELECT a.rs[1] as nourut, a.rs[2] as time_slot FROM (
		// 				SELECT func_que('{$start_work}', '{$end_work}', {$spare_time}, $dsid, '{$reg_date}', 't') as rs
		// 			) a";   						
      	// $base->dbsetMode(ADODB_FETCH_ASSOC);
    	// $rsque = $base->dbQuery($sqlque);

    	// $myque = $rsque->fields['nourut'];


		//$spare = 10;
		$spare = $base->dbgetone("SELECT coalesce(spare_time,5) as spare FROM 
			doctor_schedule WHERE dsid = {$dsid} ");
		$menit = ($myque - 1) * $spare;
		$tanggal = date ('Y-m-d H:i', strtotime($this->get_var('date').' '. $jam_praktek));
		$tglmasuk = date('Y-m-d H:i',strtotime('+'.$menit.' minutes',strtotime($tanggal)));

		if($_FILES) {
		    $param = json_decode($_POST['data']);
		    // $filename = md5($param->name);
			$target_file = $base->kcfg['basedir'].'ektpmobile/'; 
		    if(isset($_FILES["id_card"])){
			    $filename = md5($_FILES["id_card"]["name"]);
			    $extktp = pathinfo($_FILES["id_card"]["name"], PATHINFO_EXTENSION);
			    $arr_img['id_card'] = $target_file.$filename."_ektp.".$extktp;
			    if (!move_uploaded_file($_FILES["id_card"]["tmp_name"], $target_file.$filename."_ektp.".$extktp)) {
			      $result = array ( 
			        "status"  => false,
			        "tipe"    => 2,
			        "message" => 'Gagal Upload Foto Ektp',
			        "message_add" => print_r($_FILES),
			      );
			      echo json_encode($result);
			      die();
			    }
		    }

		    if(isset($_FILES["selfie_image"])){
			    $filename_foto = md5($_FILES["selfie_image"]["name"]);
			    $extselfie = pathinfo($_FILES["selfie_image"]["name"], PATHINFO_EXTENSION);
			    $arr_img['selfie_img'] = $target_file.$filename_foto."_foto.".$extselfie;
			    if (!move_uploaded_file($_FILES["selfie_image"]["tmp_name"], $target_file.$filename_foto."_foto.".$extselfie)) {
			      $result = array (
			        "status"  => false,
			        "tipe"    => 2,
			        "message" => 'Gagal Upload Foto Selfi',
			        "message_add" => print_r($_FILES),
			      );
			      echo json_encode($result);
			      die();
			    }
		    }

		    if(isset($_FILES["surat_jaminan"])){
			    $filename_surat = md5($_FILES["surat_jaminan"]["name"]);
			    $extsurat = pathinfo($_FILES["surat_jaminan"]["name"], PATHINFO_EXTENSION);
			    $arr_img['surat_img'] = $target_file.$filename_surat."_suratjamin.".$extsurat;
			    if (!move_uploaded_file($_FILES["surat_jaminan"]["tmp_name"], $target_file.$filename_surat."_suratjamin.".$extsurat)) {
			      $result = array (
			        "status"  => false,
			        "tipe"    => 2,
			        "message" => 'Gagal Upload Surat Jaminan',
			        "message_add" => print_r($_FILES),
			      );
			      echo json_encode($result);
			      die();
			    }
		    }

		    // $data_otc = json_encode($param->otc_info);
		    // $data_lain = json_decode($data_lain);
		    // $data_lain['ektp'] = $filename."_ektp.".$extktp;
		    // $data_lain['foto'] = $filename."_foto.".$extselfie;
		    // // $data['data_lain'] = json_encode($data_lain);
		    // $data_lain = json_encode($data_lain);
		}
		$user_mobile = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'kiosk_user'");
		$user_mobile = explode(',', $user_mobile);
		$user_mobile = $user_mobile[1];
		
	    $konfig_kuota = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pendaftaran_cek_kuota'");
	    if($konfig_kuota=='t'){
	    	$check_slot = $base->dbGetOne("SELECT maks_pasien_perjanjian FROM doctor_schedule WHERE dsid = ".$dsid);
	    	$check_regis = $base->dbGetOne("SELECT SUM(a.jml) 
	    									FROM (
	    											SELECT count(peid) as jml
													FROM perjanjian 
													WHERE DATE(tgl_janji) = DATE('".date('d-m-Y',strtotime($tglmasuk))."') AND dsid = ".$dsid."
													UNION ALL
													SELECT count(peid) as jml
													FROM perjanjian_for_backup
													WHERE DATE(tgl_janji) = DATE('".date('d-m-Y',strtotime($tglmasuk))."') AND dsid = ".$dsid." AND regpid IS NOT NULL ) a ");
	    	$check_slot_real = $check_slot - $check_regis;
	    } else {
	    	$check_slot = $this->check_slot($base, $dsid, $tgl_janji, $doc_id, $myque);
	    }




		if ($konfig_kuota == 't') {
			if ($check_slot_real < 1) {
				$xdata[0]['status'] = "false";
				$xdata[0]['isi'] = 'Mohon maaf kuota pendaftaran untuk jadwal ini sudah habis. Terisi : '.$check_regis.' dari Total Kuota: '.$check_slot.'. Apabila anda masih ingin mendaftar pada jadwal ini, silahkan lakukan pendaftaran langsung secara Walk In ke RS atau ke mesin KiosK yg tersedia.';
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
			}else{
				$data['doc_change']	= $doc_change;
				$data['did'] = $did;    // department id
				$data['doctor_id'] = $doc_id; // doctor id
				$data['create_id'] = $user_mobile;//-1; // user created ,disarankan menggunakan user khusus 
				$data['dsid'] = $dsid;
				$data['notes'] = "";
				$data['doc_change'] = $doc_change;      
				$data['tipe_janji'] = 0;
				//$data['from_data'] = $from;
				$data['telp'] = $hp;
				$data['referrer_dr'] = 'mobile';
				$data['asal_booking'] = $asal_booking;
				$data['urutan'] = $myque;
				$data['no_urut'] = $myque;
				$data['tgl_janji'] = $tglmasuk;
				$data['is_asuransi'] = $asuransi;
				$data['ifirm_id'] = $ifirm_id;
				$data['no_bpjs'] = $no_bpjs;
				$data['no_kunjungan_bpjs'] = $no_kunjungan_bpjs;
				$data['data_lain'] = $data_lain;
				$data['nik'] = $nik;
				$data['nat_id_nr'] = $nik;
				$data['email'] = $email;
				$data['mobile_nr'] = $hp;
				
				$base->kcfg['soft_error'] = true;

				$sql = "SELECT * FROM perjanjian WHERE 1=2";
				$rs  = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rs,$data);
				$ok = $base->dbquery($sqli);

				// VERIFIKASI BARU NEW
				// $this->myprint_r($data);
				if ($data['pid'] == 0) {
					$payload['pid'] = $data['pid'];
					$payload['peid'] = $data['peid'];
					$payload['nik'] = $data['nik'];
					$payload['data_lain'] = $data_lain;
					$payload['images'] = json_encode($arr_img);
					$payload['create_time'] = 'NOW()';
					$payload['nama'] = $data['nama'];
					$payload['alamat'] = $data['alamat'];
					$payload['telp'] = $data['telp'];
					$payload['email'] = $email;
					$payload['date_birth'] = $data['date_birth'];
					$payload['sex'] = $data['sex'];
					$payload['status'] = '1';
					$sql = "SELECT * FROM verifikasi_pasien WHERE 1=2";
					$rs  = $base->dbquery($sql);
					$sqli2 = $base->db->getInsertSQL($rs,$payload);
					$ok2 = $base->dbquery($sqli2);
				}
				// VERIFIKASI BARU NEW

				// UPDATE STATUS INTEGRASI MOBILE JIKA SUDAH ADA PID
				if ($data['pid'] > 0) {
					$base->dbQuery("UPDATE person SET mobile_sync_status = true WHERE pid = ".$data['pid']);
				}
				// UPDATE STATUS INTEGRASI MOBILE JIKA SUDAH ADA PID

				if($ok) {
					$base->db->commitTrans();
					$peid = $data['peid'];

					//$rsid = conf::RSID;
					$depan = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 1);
					$huruf = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 4);
					$tahun = date('y');
					$bulan = date('m');
					//$kode_booking = $rsid.$huruf.$peid;
					$kode_booking = $tahun.$depan.$bulan.$huruf;

					$data = $this->_get_perjanjian_data($peid, $base, $kode_booking);
					$data['rsid'] = $rsid;
					$data['kuota'] = $check_slot;
					$data['tgl_janji'] = $tgl_janji;
					$base->kcfg['soft_error'] = false;
					/*$result = array (
							"status"	=> true,
							"message" => 'OK',
							'data'	=> $data
						);*/

					$sql = "SELECT a.peid , a.pid as norm, a.kode_booking, a.no_urut, a.tgl_janji, a.doctor_id, b.name_real as doctor,
						c.name_formal as nama_poli, a.is_asuransi as asuransi
						FROM perjanjian a
						join person b on a.doctor_id = b.pid
						join department c on a.did = c.did
						WHERE a.peid= $peid ";
					$xdata = $base->dbquery($sql);

					if($xdata->fields['asuransi'] == 't') {
						$xdata->fields['asuransi'] = 2;
					} else {
						$xdata->fields['asuransi'] = 1;
					}

					$param = array('peid', 'norm', 'kode_booking', 'no_urut', 'tgl_janji', 'doctor_id', 'doctor', 'nama_poli', 'asuransi');
					$jsondata = $this->set_data_json($xdata, $param);
					
				} else {
					$base->db->rollBackTrans();

					$xdata[0]['status'] = "false";
					$xdata[0]['isi'] = 'Db Failed';
					$param = array('status' ,'isi');
					$jsondata = $this->set_data_json($xdata, $param);
				}	
			}
			//$myque = 0;
		}else{
			// if($myque < $check_slot) {
				//$myque = 0;
				$data['doc_change']	= $doc_change;
				$data['did'] = $did;    // department id
				$data['doctor_id'] = $doc_id; // doctor id
				$data['create_id'] = $user_mobile;//-1; // user created ,disarankan menggunakan user khusus 
				$data['dsid'] = $dsid;
				$data['notes'] = "";
				$data['doc_change'] = $doc_change;      
				$data['tipe_janji'] = 0;
				//$data['from_data'] = $from;
				$data['telp'] = $hp;
				$data['referrer_dr'] = 'mobile';
				$data['asal_booking'] = $asal_booking;
				$data['urutan'] = $myque;
				$data['no_urut'] = $myque;
				$data['tgl_janji'] = $tglmasuk;
				$data['is_asuransi'] = $asuransi;
				$data['ifirm_id'] = $ifirm_id;
				$data['no_bpjs'] = $no_bpjs;
				$data['no_kunjungan_bpjs'] = $no_kunjungan_bpjs;
				$data['data_lain'] = $data_lain;
				$data['nik'] = $nik;
				$data['nat_id_nr'] = $nik;
				$data['email'] = $email;
				$data['mobile_nr'] = $hp;
				
				$base->kcfg['soft_error'] = true;

				$sql = "SELECT * FROM perjanjian WHERE 1=2";
				$rs  = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rs,$data);
				$ok = $base->dbquery($sqli);

				// VERIFIKASI BARU NEW
				// $this->myprint_r($data);
				if ($data['pid'] == 0) {
					$payload['pid'] = $data['pid'];
					$payload['peid'] = $data['peid'];
					$payload['nik'] = $data['nik'];
					$payload['data_lain'] = $data_lain;
					$payload['images'] = json_encode($arr_img);
					$payload['create_time'] = 'NOW()';
					$payload['nama'] = $data['nama'];
					$payload['alamat'] = $data['alamat'];
					$payload['telp'] = $data['telp'];
					$payload['email'] = $email;
					$payload['date_birth'] = $data['date_birth'];
					$payload['sex'] = $data['sex'];
					$payload['status'] = '1';
					$sql = "SELECT * FROM verifikasi_pasien WHERE 1=2";
					$rs  = $base->dbquery($sql);
					$sqli2 = $base->db->getInsertSQL($rs,$payload);
					$ok2 = $base->dbquery($sqli2);
				}
				// VERIFIKASI BARU NEW

				if($ok) {
					$base->db->commitTrans();
					$peid = $data['peid'];

					//$rsid = conf::RSID;
					$depan = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 1);
					$huruf = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 4);
					$tahun = date('y');
					$bulan = date('m');
					//$kode_booking = $rsid.$huruf.$peid;
					$kode_booking = $tahun.$depan.$bulan.$huruf;

					$data = $this->_get_perjanjian_data($peid, $base, $kode_booking);
					$data['rsid'] = $rsid;
					$data['kuota'] = $check_slot;
					$data['tgl_janji'] = $tgl_janji;
					$base->kcfg['soft_error'] = false;
					/*$result = array (
							"status"	=> true,
							"message" => 'OK',
							'data'	=> $data
						);*/

					$sql = "SELECT a.peid , a.pid as norm, a.kode_booking, a.no_urut, a.tgl_janji, a.doctor_id, b.name_real as doctor,
						c.name_formal as nama_poli, a.is_asuransi as asuransi
						FROM perjanjian a
						join person b on a.doctor_id = b.pid
						join department c on a.did = c.did
						WHERE a.peid= $peid ";
					$xdata = $base->dbquery($sql);

					if($xdata->fields['asuransi'] == 't') {
						$xdata->fields['asuransi'] = 2;
					} else {
						$xdata->fields['asuransi'] = 1;
					}

					$param = array('peid', 'norm', 'kode_booking', 'no_urut', 'tgl_janji', 'doctor_id', 'doctor', 'nama_poli', 'asuransi');
					$jsondata = $this->set_data_json($xdata, $param);
					
				} else {
					$base->db->rollBackTrans();

					$xdata[0]['status'] = "false";
					$xdata[0]['isi'] = 'Db Failed';
					$param = array('status' ,'isi');
					$jsondata = $this->set_data_json($xdata, $param);
				}
			// } else {
			// 	$xdata[0]['status'] = "false";
			// 	$xdata[0]['isi'] = 'Mohon maaf kuota pendaftaran untuk jadwal ini sudah habis. Terisi : '.$myque.' dari Total Kuota: '.$check_slot.'. Apabila anda masih ingin mendaftar pada jadwal ini, silahkan lakukan pendaftaran langsung secara Walk In ke RS atau ke mesin KiosK yg tersedia.';
			// 	$param = array('status' ,'isi');
			// 	$jsondata = $this->set_data_json($xdata, $param);
				
			// }
		}
				
		header('Content-Type: application/json');
		die($jsondata);
	}

	function checkpatient($base, $norm, $birthdate) {
		$sql = "select count(pid) from person where pid={$norm} and date_birth='{$birthdate}'";
		return $base->dbgetone($sql);
	}

	function sub_getdetail_labrad($base) {
		$birthdate = $this->get_var('birthdate');
		$norm = $this->get_var('norm');
		$tipe = $this->get_var('tipe');
		$orderid = $this->get_var('orderid');
		if(empty($tipe) || empty($orderid)) {
			$xdata[0]['status'] = false;
			$xdata[0]['isi'] = 'No Data';
			$param = array('status' ,'isi');
			$jsondata = $this->set_data_json($xdata, $param);
			header('Content-Type: application/json');
			die($jsondata);
		}
		$check = $this->checkpatient($base, $norm, $birthdate);
		if($check > 0) {

			if($tipe == 'lab') {
				
				$sql_detail = "SELECT 
						'lab' as tipe,
						loc.locid as orderid, loc.order_date, loc.finish_date,
						a.name_real as dr_perujuk,
						b.name_real as dr_tester
					from
						regpatient r 
						join laboratory_order_chem loc on loc.regpid = r.regpid 
						join laboratory_order_chem_detail locd on loc.locid = locd.locid 
						join laboratory_param lp on locd.lpid = lp.lpid 
						join person a on loc.doctor_id = a.pid 
						join person b on loc.tester_id = b.pid  
						join bill_patient_row bpr on r.regpid = bpr.regpid 
						join bill_patient bp on bp.bpid = bpr.bpid	 
						join bill_patient_payment bpp on bpp.bpid = bp.bpid 
					where 
						r.pid = {$norm} -- $pid
						and loc.locid = {$orderid}
						and loc.is_valid is true
						and bpp.bpayid is not null
						and bp.is_closed 
					group by loc.locid, loc.order_date, loc.finish_date, a.name_real, b.name_real";
				$rs	= $base->dbquery($sql_detail);
				if(!$rs->EOF){
					$locid = $orderid;
					$path = $base->kcfg['basedir'].'sysmex/pdf/';
					// khusus devel
					$path = str_replace("devel_mobile/", "", $path);
					// khusus devel

					$str = str_pad($norm, 6, "0", STR_PAD_LEFT);
					$ret = substr($str,0,2) .'-'. substr($str,2,2) .'-'. substr($str,4,2);
					if (strlen($str) > 6) {
						$ret .= substr($str,6);
					}
					$ret = '9000-'.$ret; //khusus kedoya

					$prefix = ($norm == '0') ? '00_' : $ret .'_';

					$filename = $prefix . $locid.'.pdf';
					if(file_exists($path.$filename)) {
						$pdf_file = $path.$filename;
					}

					$file = chunk_split(base64_encode(file_get_contents($pdf_file)));
					$rs->fields['pdf'] = $file;

					$param = array('tipe', 'orderid', 'order_date', 'dr_perujuk', 'dr_tester', 'pdf' );
					$jsondata = $this->set_data_json($rs, $param);
					header('Content-Type: application/json');
					die($jsondata);
				} else {
					$xdata[0]['status'] = false;
					$xdata[0]['isi'] = 'No data available';
					$param = array('status' ,'isi');
					$jsondata = $this->set_data_json($xdata, $param);
					header('Content-Type: application/json');
					die($jsondata);
				}
				

			} else if($tipe == 'rad') {
				$sql_detail = "SELECT 'rad' as tipe,
				rom.romid as orderid, 
				rom.tgl_order as order_date, rom.tgl_selesai as finish_date,
				a.name_real as dr_perujuk,
				b.name_real as dr_tester,
				rs.jenis_periksa, ro.diagnosa 
				from
					regpatient r 
					join radiologi_order_mst rom on r.regpid= rom.regpid
					join radiologi_order ro on rom.romid = ro.romid 
					join radiologi_setup rs on ro.rsid = rs.rsid 
					join person a on rom.perujuk_id = a.pid 
					join person b on rom.tester_id = b.pid  
					join bill_patient_row bpr on r.regpid = bpr.regpid 
					join bill_patient bp on bp.bpid = bpr.bpid	 
					join bill_patient_payment bpp on bpp.bpid = bp.bpid 	
				where 
					r.pid = {$norm} and 
					ro.roid is not null and 
					ro.diagnosa is not null and
					bpp.bpayid is not null and
					bp.is_closed and
					rom.romid = {$orderid}
				group by rom.romid, rom.tgl_order, rom.tgl_selesai, a.name_real, b.name_real, 
					rs.jenis_periksa, ro.diagnosa ";

				$rs	= $base->dbquery($sql_detail);

				if(!$rs->EOF){
					$rs->fields['diagnosa'] = html_entity_decode( strip_tags ($rs->fields['diagnosa'] ));
					$param = array('tipe', 'orderid', 'order_date', 'finish_date', 'dr_perujuk', 'dr_tester', 'jenis_periksa', 'diagnosa' );
					$jsondata = $this->set_data_json($rs, $param);
					header('Content-Type: application/json');
					die($jsondata);
				} else {
					$xdata[0]['status'] = false;
					$xdata[0]['isi'] = 'No data available';
					$param = array('status' ,'isi');
					$jsondata = $this->set_data_json($xdata, $param);
					header('Content-Type: application/json');
					die($jsondata);
				}
			} else {
				$xdata[0]['status'] = false;
				$xdata[0]['isi'] = 'Tipe not found';
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);
			}
			
		} else {
			$xdata[0]['status'] = false;
			$xdata[0]['isi'] = 'Patient not found';
			$param = array('status' ,'isi');
			$jsondata = $this->set_data_json($xdata, $param);
			header('Content-Type: application/json');
			die($jsondata);
		}
	}

	function sub_getlist_labrad($base) {
		
		$birthdate = $this->get_var('birthdate');
		$norm = $this->get_var('norm');

		$check = $this->checkpatient($base, $norm, $birthdate);
		if($check > 0) {
			$page = 1;
			$pagevar = $this->get_var('page');
			if(!empty($pagevar)) {
				$page = $this->get_var('page');
				if(false === $page) {
					$page = 1;
				}
			}
			$limit = 5;
			$offset = ($page - 1) * $limit;

			$sql_list = "SELECT x.* from (
				(SELECT 
					'rad' as tipe, rom.romid as orderid, 
					rom.tgl_order as order_date, rom.tgl_selesai as finish_date,
					a.name_real as dr_perujuk,
					b.name_real as dr_tester
				from
					regpatient r 
					join radiologi_order_mst rom on r.regpid= rom.regpid
					join radiologi_order ro on rom.romid = ro.romid 
					join person a on rom.perujuk_id = a.pid 
					join person b on rom.tester_id = b.pid  
					join bill_patient_row bpr on r.regpid = bpr.regpid 
					join bill_patient bp on bp.bpid = bpr.bpid	 
					join bill_patient_payment bpp on bpp.bpid = bp.bpid 	
				where 
					r.pid = $norm and 
					ro.roid is not null and 
					ro.diagnosa is not null and
					bpp.bpayid is not null and
					bp.is_closed 
				group by rom.romid, rom.tgl_order, rom.tgl_selesai, a.name_real, b.name_real
				order by rom.tgl_order desc
				limit $limit offset $offset)
				union 
				(select 
					'lab' as tipe,
					loc.locid as orderid, loc.order_date, loc.finish_date,
					a.name_real as dr_perujuk,
					b.name_real as dr_tester
				from
					regpatient r 
					join laboratory_order_chem loc on loc.regpid = r.regpid 
					join laboratory_order_chem_detail locd on loc.locid = locd.locid 
					join laboratory_param lp on locd.lpid = lp.lpid 
					join person a on loc.doctor_id = a.pid 
					join person b on loc.tester_id = b.pid  
					join bill_patient_row bpr on r.regpid = bpr.regpid 
					join bill_patient bp on bp.bpid = bpr.bpid	 
					join bill_patient_payment bpp on bpp.bpid = bp.bpid 
				where 
					r.pid = $norm
					and loc.locid is not null
					and loc.is_valid is true
					and bpp.bpayid is not null
					and bp.is_closed 
				group by loc.locid, loc.order_date, loc.finish_date, a.name_real, b.name_real
				order by loc.order_date desc
				limit $limit offset $offset)
				) x 
				order by x.order_date desc";
			$rs	= $base->dbquery($sql_list);
			//echo $sql_list;
			//print_r($rs); die();
			
			if(!$rs->EOF){
				$param = array('tipe', 'orderid', 'order_date', 'finish_date', 'dr_perujuk', 'dr_tester');
				$jsondata = $this->set_data_json($rs, $param);
				header('Content-Type: application/json');
				die($jsondata);
			} else {
				$xdata[0]['status'] = false;
				$xdata[0]['isi'] = 'No data available';
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);
			}
		} else {
			$xdata[0]['status'] = false;
			$xdata[0]['isi'] = 'No data available';
			$param = array('status' ,'isi');
			$jsondata = $this->set_data_json($xdata, $param);
			header('Content-Type: application/json');
			die($jsondata);
		}

	}

//#### end from teramedik 

	function _get_perjanjian_data($peid, $base, $kode_booking){
		// update kode booking dulu
		$update	= "update perjanjian set kode_booking='$kode_booking' WHERE peid=$peid";
		$ok	= $base->dbquery($update);

		// ambil data booking untuk dikembalikan ke cloud
		$sql = "SELECT * FROM perjanjian p WHERE p.peid= $peid ";
		$rs = $base->dbquery($sql);
		while($v = $rs->fetchRow())
		return $v;
	}

	function get_medical_record_id($pid) {
		if ($pid === null) {
			$ret = 'Unregistered';
		}elseif ($pid == 0) {
				$ret="OTC";
		} else {
			$str = str_pad($pid, 6, "0", STR_PAD_LEFT);
			$ret = substr($str,0,2) .'-'. substr($str,2,2) .'-'. substr($str,4,2);
			if (strlen($str) > 6) {
				$ret .= substr($str,6); 
			} 
		}
		return $ret;
	}

	function check_slot($base, $dsid, $tgl, $doc_id, $myque) {
		// cek cuti
		// waktu periksa
		$sql_app = "SELECT start_hour, start_minute, end_hour, end_minute, spare_time 
			FROM doctor_schedule WHERE dsid = {$dsid}";
		$rs_app = $base->dbQuery($sql_app);
		$durasi = $rs_app->fields['spare_time'];
		if($durasi <=0) $durasi = 10;
		$awal_jam_kerja = $rs_app->fields['start_hour'];
		$akhir_jam_kerja = $rs_app->fields['end_hour'];
		$awal_menit_kerja = $rs_app->fields['start_minute'];
		$akhir_menit_kerja = $rs_app->fields['end_minute'];
		
		$sql_cuti = "SELECT 
				mulai::date as date_mulai, mulai::time as time_mulai,
				akhir::date as date_akhir, akhir::time as time_akhir
			from doctor_unschedule where pid={$doc_id} and akhir::date >= '$tgl'"; 
		$rs = $base->dbquery($sql_cuti);
		//print_r($rs); die();
		$cuti = array();
		while (!$rs->EOF){
			$cuti[] = $rs->fields;
			$rs->moveNext();
		} 

		$waktu_berikut0 = mktime($awal_jam_kerja,$menit+10,0,date('m', strtotime($date)), date('d', strtotime($date)), date('Y', strtotime($date)));
		

		if(!empty($cuti[0]['date_akhir']) ) {
			list($jam_mulai, $menit_mulai, $detik_mulai) = explode(":", $cuti[0]['time_mulai']);
			list($jam_akhir, $menit_akhir, $detik_akhir) = explode(":", $cuti[0]['time_akhir']);
				
			if(strtotime($cuti[0]['date_akhir']) == strtotime($tgl)) {
				if(($awal_jam_kerja + 0) < ($jam_akhir + 0) and ($akhir_jam_kerja + 0) > ($jam_akhir+0)) {
					$awal_jam_kerja = $jam_akhir;
					$awal_menit_kerja = $menit_akhir;
				}
			}

			if(strtotime($cuti[0]['date_mulai']) == strtotime($tgl)) {
				if(($awal_jam_kerja + 0) < ($jam_mulai + 0) and ($akhir_jam_kerja + 0) > ($jam_mulai+0)) {
					$akhir_jam_kerja = $jam_mulai;
					$akhir_menit_kerja = $menit_mulai;
				}
			}
		}

		$waktu_awal = mktime($awal_jam_kerja,$awal_menit_kerja,0,date('m', strtotime($date)), date('d', strtotime($date)), date('Y', strtotime($date))); 
		$waktu_akhir = mktime($akhir_jam_kerja,$akhir_menit_kerja,0,date('m', strtotime($date)), date('d', strtotime($date)), date('Y', strtotime($date))); 
		$waktu_berikut1 = mktime($awal_jam_kerja,$menit+10,0,date('m', strtotime($date)), date('d', strtotime($date)), date('Y', strtotime($date)));
		
		$menit = $awal_menit_kerja;
		$tambah_menit = 0;
		$menitawal = $myque * $durasi;
		$waktu_berikut = mktime($awal_jam_kerja,$menit,0,date('m', strtotime($date)), date('d', strtotime($date)), date('Y', strtotime($date)));
		
		$time_slot = 0;
		$nourut = 1;

		while($waktu_berikut < $waktu_akhir) {
			$waktu_berikut = mktime($awal_jam_kerja,$menit+$tambah_menit,0,date('m', strtotime($date)), date('d', strtotime($date)), date('Y', strtotime($date))); 
			$tambah_menit += $durasi;
			$time_slot++;
			$nourut++;
		}

		$txt = array("time_slot" => $time_slot,
		"awal_menit_kerja" => $menit + $menitawal,
		"waktu_berikut1"	=> $waktu_berikut1,
		"waktu_awal"	=> $waktu_awal,
		"waktu_akhir"	=> $waktu_akhir,
		"jam_awal_kerja"	=> $awal_jam_kerja,
		"jam_akhir"   => $cuti[0]['date_akhir']);
		//print_r($txt); die();
		return $time_slot;
	}

	function _hitung_kuota($dsid, $base, $tgl_janji) {
		// return = 1 : masih bisa; return = 0 penuh
		$sqlcek = "SELECT count(column_name) as cnt
			FROM information_schema.columns 
			WHERE table_name='doctor_schedule' and 
			 column_name='max_slot'";
		$ceks = $base->dbquery($sqlcek); 
		$cek = array();
		while (!$ceks->EOF)
		{
			$cek[] = $ceks->fields;
			$ceks->moveNext();
		}

		if($cek == 0) {
			return 1;
		} else {
			$sqlkuota = "SELECT is_slot, max_slot from doctor_schedule where dsid={$dsid}";
			$rs = $base->dbquery($sqlkuota);
			$kuota = array();
			while (!$rs->EOF)
			{
				$kuota[] = $rs->fields;
				$rs->moveNext();
			} 

			if($kuota[0]['is_slot'] == 't') {
				$sqlcekperjanjian = "SELECT count(peid) as cnt from perjanjian where dsid={$dsid} and date(tgl_janji) = '$tgl_janji'";
				$sqlperjanjian = $base->dbquery($sqlcekperjanjian);
				$cekperjanjian = array();
				while (!$sqlperjanjian->EOF)
				{
					$cekperjanjian[] = $sqlperjanjian->fields;
					$sqlperjanjian->moveNext();
				}

				if($kuota[0]['max_slot'] > $cekperjanjian[0]['cnt']) {
					return 1;
				} else {
					return 0;
				}
			} else {
				return 1;
			}
		}
	}
	

	// ############ END MOBILE API

	function sub_simpan_poli_extension($base) {

		$nama_pasien 			= $this->get_var('nama_pasien');
		$tempat_lahir 			= $this->get_var('tempat_lahir');
		$tanggal_lahir 			= $this->get_var('tanggal_lahir');
		$no_identitas 			= $this->get_var('no_identitas');
		$jenis_kelamin 			= $this->get_var('jenis_kelamin');
		$status 			= $this->get_var('status');
		$alamat                 	= $this->get_var('alamat');
		$no_telepon             	= $this->get_var('no_telepon');
		$no_hp                 		= $this->get_var('no_hp');
		$golongan_darah                 = $this->get_var('golongan_darah');
		$alergi                 	= $this->get_var('alergi');
		$emergency_contact_nama         = $this->get_var('emergency_contact_nama');
		$emergency_contact_alamat       = $this->get_var('emergency_contact_alamat');
		$emergency_contact_no_hp        = $this->get_var('emergency_contact_no_hp');
		$emergency_contact_hubungan	= $this->get_var('emergency_contact_hubungan');
		
		$data['id_data_poli_extention'] = $base->db->GetOne("SELECT COALESCE(MAX(id_data_poli_extention),0)+1 FROM data_poli_extention");
		$data['nama_pasien'] 			= $nama_pasien;
		$data['tempat_lahir'] 			= $tempat_lahir;
		$data['tanggal_lahir']	 		= $tanggal_lahir;
		$data['no_identitas'] 			= $no_identitas;
		$data['jenis_kelamin'] 			= $jenis_kelamin;
		$data['status'] 			= $status;
		$data['alamat'] 			= $alamat;
		$data['no_telepon'] 			= $no_telepon;
		$data['no_hp'] 				= $no_hp;
		$data['golongan_darah'] 		= $golongan_darah;
		$data['alergi'] 			= $alergi;
		$data['emergency_contact_nama'] 	= $emergency_contact_nama;
		$data['emergency_contact_alamat'] 	= $emergency_contact_alamat;
		$data['emergency_contact_no_hp'] 	= $emergency_contact_no_hp;
		$data['emergency_contact_hubungan'] 	= $emergency_contact_hubungan;		
		//$data['create_id'] 			= conf::USER_MOBILESERVER;
		$data['create_time'] 			= 'now()';
                $sql = "SELECT * FROM data_poli_extention WHERE 1=2";
                $rs  = $base->dbquery($sql);
                $sqli = $base->db->getInsertSQL($rs,$data);

                $ok = $base->dbquery($sqli);

		if($ok){
                	$base->db->commitTrans();
			$base->kcfg['soft_error'] = false;
                        $result = array (
                       		"status"        => true,
                                "message" 	=> 'Data Berhasil Disimpan.',
				"data"  	=> $data
                        );
		}else{

			$base->db->rollBackTrans();
                        $result = array (
                       		"status"        => false,
                                "message" 	=> 'Data Gagal Disimpan. Silahkan Coba Kembali Sesaat Lagi.'
                        );

		}

		echo json_encode($result);
                die();

	}


	function sub_get_history_patient($base, $passing_return = NULL) {
		if($passing_return != '') {
			$return_type = $passing_return;
		} else {
			$return_type = $this->get_var('return_type', 'json');
		}

		$check_auth = $this->check_authorization($base, $return_type);

		if($check_auth == false) {		
			$no_rm = $this->get_var('no_rm');
			$no_rm = $this->unconvert_no_rm($no_rm);

			$sql_history = "SELECT 
				r.regpid, r.no_reg, r.pid AS no_rm, r.discharge_date AS tgl_keluar, r.reg_date AS tgl_registrasi, r.is_discharged AS status_keluar, --r.surat_rujukan,
				(SELECT name_short FROM department WHERE did=r.current_dept_nr) AS dept,
				(SELECT COALESCE(p.name_real,'')||' '||COALESCE(e.ir_code,'') FROM person p JOIN emp e ON e.pid=p.pid WHERE p.pid=r.doctor_id ) AS doctor,
				r.create_id AS create_user, r.referrer_notes AS diag_awal,
				(CASE WHEN r.pid = 0 THEN r.nama_bebas ELSE get_name(r.pid) END) AS nm_pasien,
				(CASE WHEN r.ifirm_id IS NULL THEN 'UMUM' ELSE if.ifirm_name END) asuransi
				FROM regpatient r
				LEFT JOIN insurance_firm if ON (r.ifirm_id=if.ifirm_id)
				--LEFT JOIN pasien_episode pe ON (r.regpid=pe.regpid AND r.pid=pe.pid)
				WHERE r.pid = {$no_rm}
				AND r.parent_regpid IS NULL
				ORDER BY r.regpid DESC";
			$rs_history = $base->dbQuery($sql_history);

			$param = array('regpid', 'no_reg', 'no_rm', 'tgl_keluar', 'tgl_registrasi', 'status_keluar', 'surat_rujukan', 'dept', 'doctor', 'create_user', 'diag_awal', 'nm_pasien', 'asuransi');

			$data = $this->set_data_json($rs_history, $param);
		}
		
		die($data);
	}

	/**
	 * api get asuransi lain detail
	 * 
	 * @param object $base object tera template
	 * @param integer $asuransi_id asuransi id
	 * @param string $return_type tipe pengembalian yang diminta oleh frontend
     	 * @return JSON|XML
	 */

	function sub_act_batal_perjanjian($base) {
		$return_type = $this->get_var('return_type', 'json');
		$peid 		 = $this->get_var('peid');
		$pid             = $this->get_var('pid');
		$alasan             = $this->get_var('alasan');
		$tgl 		 = $this->get_var('tgl');
		$check_auth  = $this->check_authorization($base, $return_type);
		$del = true;
		if($check_auth == false) {

			// $sql_asuransi_lain = "UPDATE perjanjian SET tipe_janji=77, is_cancel=true WHERE peid=$peid and pid=$pid";
			$usql = $base->dbQuery("UPDATE perjanjian SET cancel_from = 'mobile', alasan='".$alasan."' WHERE peid = ".$peid);
			$ok = $base->dbquery("INSERT INTO perjanjian_for_backup SELECT {$pid},'now()','cancel from mobile',* FROM perjanjian where peid='$peid'");
			if($ok){
				$base->dbquery("delete from perjanjian where peid='$peid'");
				$param = array('Batal Berhasil');

				$url        = "/push/updateStatus";
			    $json_data  = array(
			        "status_visit"  => '0.5',
			        "keterangan"  => 'DIBATALKAN PASIEN',
			        "peid"   =>  $peid,
			    );
			    $modRequest = $this->mobileRequest($url, $json_data, false);
			}else{
				$param = array('Batal Gagal');
			}

			if($return_type == 'xml') {
				$data = $this->set_data_xml($ok, $param);
			} else {
				$data = $this->set_data_json($ok, $param,null,$del);
			}
		}

		die($data);
	}


	function sub_act_batal_perjanjian_hide($base) {
		$return_type = $this->get_var('return_type', 'json');
		$peid 		 = $this->get_var('peid');
		$pid             = $this->get_var('pid');
		$alasan             = $this->get_var('alasan');
		$tgl 		 = $this->get_var('tgl');
		$check_auth  = $this->check_authorization($base, $return_type);
		$del = true;
		if($check_auth == false) {
			
			// $sql_asuransi_lain = "UPDATE perjanjian SET tipe_janji=77, is_cancel=true WHERE peid=$peid and pid=$pid";
			$usql = $base->dbQuery("UPDATE perjanjian SET cancel_from = 'mobile', alasan='".$alasan."' WHERE peid = ".$peid);
			$ok = $base->dbquery("INSERT INTO perjanjian_for_backup SELECT {$pid},'now()',* FROM perjanjian where peid='$peid'");
			if($ok){
				$base->dbquery("delete from perjanjian where peid='$peid'");
				$param = array('Batal Berhasil');
			}else{
				$param = array('Batal Gagal');
			}

			if($return_type == 'xml') {
				$data = $this->set_data_xml($ok, $param);
			} else {
				$data = $this->set_data_json($ok, $param,null,$del);
			}
		}

		die($data);
	}


	function sub_get_mcu_history($base){
		$check_auth 	= $this->check_authorization($base, $return_type);
		$pid 			= $this->get_var('no_rm');

		if($check_auth == false){
			$sql_mcu 	= "
				SELECT
					B.mpaid, D.pid as norm, D.nat_id_nr as nik, A.no_reg, A.reg_date as tgl_mcu, get_doctor_name(B.doc_id) as dokter_pemeriksa, B.data, E.ifirm_name as company
				FROM
					regpatient A
				JOIN mcu_pasien B ON A.regpid = B.regpid
				JOIN mcu_paket C ON B.mpid = C.mpid
				JOIN person D ON A.pid = D.pid
				LEFT JOIN insurance_firm E ON A.ifirm_id = E.ifirm_id
				WHERE D.pid = $pid
				ORDER BY A.regpid DESC
			";

			$rs 	= $base->dbQuery($sql_mcu);
			$data 	= array();

			if($rs->EOF){
				$param 	= array('No data available');
			}else{
				$x = 0;
				while(!$rs->EOF){
					$kesimpulan 					= unserialize($rs->fields['data']);
					$kesimpulan  					= $kesimpulan['eksternal'];
					$data[$x]['mpaid']				= $rs->fields['mpaid'];
					$data[$x]['norm']				= $rs->fields['norm'];
					$data[$x]['nik']				= $rs->fields['nik'];
					$data[$x]['no_reg']				= $rs->fields['no_reg'];
					$data[$x]['tgl_mcu']			= $rs->fields['tgl_mcu'];
					$data[$x]['dokter_pemeriksa']	= $rs->fields['dokter_pemeriksa'];
					$data[$x]['kesimpulan']			= $kesimpulan[68];
					$data[$x]['company']			= $rs->fields['company'];
					$x++;
					$rs->moveNext();
				}

				$param = array('mpaid', 'norm', 'nik', 'no_reg', 'tgl_mcu', 'dokter_pemeriksa', 'kesimpulan', 'company');
			}


			$data = $this->set_data_json($data, $param);
		}
		
		die($data);
	}

	function sub_get_mcu_history_detail($base){
		// $base->db->debug = true;
		$check_auth 	= $this->check_authorization($base, $return_type);
		$mpaid 			= $this->get_var('mpaid');

		if($check_auth == false){
			//$ket 		= array('keluhan_utama', 'kebiasaan', 'riwayat_penyakit', 'tb', 'bb', 'td', 'rr', 'bmi', 'nadi', 'suhu', 'visus_jauh_ki', 'visus_jauh_ka', 'dng_kaca_mata_ki', 'dng_kaca_mata_ka', 'buta_warna', 'tht', 'audiometri', 'spirometri', 'ekg', 'gigi/mulut', 'leher', 'jantung', 'paru_paru', 'abdomen', 'ginjal', 'ekstremitas', 'lain_lain', 'radiologi', 'leukosit', 'eritrosit', 'hemoglobin', 'hematokrit', 'mcv', 'mch', 'mchc', 'trombosit', 'led', 'basofil', 'eosinofil', 'neut_batang', 'neut_segmen', 'lomfosit', 'monosit', 'warna', 'kejernihan', 'urobilinogen', 'bilirubin', 'nitrit', 'keton', 'glukosa', 'protein', 'ph', 'darah', 'berat_jenis', 'leukosit', 'lekosit', 'eritrosit', 'epithel', 'kristal', 'silinder', 'bakteri', 'lain_lain', 'resume_1', 'resume_2', 'resume_3', 'resume_4', 'resume_5', 'saran_1', 'saran_2', 'saran_3', 'saran_4', 'saran_5', 'kesimpulan');
			$ket 	= array('keluhan_utama','kebiasaan','riwayat_penyakit','tb','bb','td','rr','bmi','nadi','suhu','visus_jauh_ki','visus_jauh_ka','dng_kaca_mata_ki','dng_kaca_mata_ka','silinder_ki','silinder_ka','buta_warna','tht','audiometri','spirometri','treadmill','usg_abdomen','usg_mamae','ekg','gigi/mulut','leher','jantung','paru-paru','abdomen','ginjal','ekstremitas','lain-lain','radiologi','lab_darah_leukosit','lab_darah_eritrosit','lab_darah_hemoglobin','lab_darah_hematokrit','lab_darah_mcv','lab_darah_mch','lab_darah_mchc','lab_darah_trombosit','lab_darah_led','hitung_jenis_basofil','hitung_jenis_eosinofil','hitung_jenis_neut_batang','hitung_jenis_neut_segmen','hitung_jenis_lomfosit','hitung_jenis_monosit','lab_urine_warna','lab_urine_kejernihan','lab_urine_urobilinogen','lab_urine_bilirubin','lab_urine_nitrit','lab_urine_keton','lab_urine_glukosa','lab_urine_protein','lab_urine_ph','lab_urine_darah','lab_urine_berat_jenis','lab_urine_leukosit','sedimen_lekosit','sedimen_eritrosit','sedimen_epithel','sedimen_kristal','sedimen_silinder','sedimen_bakteri','sedimen_lain-lain','drug_test_morphine/opiates','drug_test_thc/marijuana','drug_test_amphetamine','drug_test_methamphetamine','drug_test_cocaine','drug_test_benzodiazepines','drug_test_barbiturates','drug_test_phencylidine_(pcp)','kimia_darah_sgot','kimia_darah_sgpt','kimia_darah_ggt','kimia_darah_alkali_phospatase','kimia_darah_albumin','kimia_darah_globulin','kimia_darah_cholinestrase','kimia_darah_ureum','kimia_darah_creatinin','kimia_darah_asam_urat','kimia_darah_trigliserida','kimia_darah_total_cholesterol','kimia_darah_hdl_cholesterol_direk','kimia_darah_ldl_cholesterol','kimia_darah_glukosa_darah_puasa','kimia_darah_gula_2_jam_pp','kimia_darah_hba1c','imunologi_hbsag','imunologi_anti_hbs_kuantitatif_','papsmear','faeces_lengkap_darah_samar_faeces','faeces_lengkap_warna_faeces','faeces_lengkap_konsistensi_faeces','faeces_lengkap_lendir_faeces','faeces_lengkap_darah_faeces','faeces_lengkap_nanah_faeces','faeces_lengkap_leukosit_faeces','faeces_lengkap_eritrosit_faeces','faeces_lengkap_amoeba_faeces','faeces_lengkap_amoeba_histolytica_faeces','faeces_lengkap_ascaris_faeces','faeces_lengkap_trichuris_faeces','faeces_lengkap_anchylostoma_faeces','faeces_lengkap_lemak_faeces','faeces_lengkap_amylum_faeces','faeces_lengkap_serat_tumbuhan_faeces','faeces_lengkap_jamur_faeces','rectal_swab_vibrio_cholera','rectal_swab_salmonella_sp','rectal_swab_shigella_sp','rectal_swab_e_coli_phatogen','resume_1','resume_2','resume_3','resume_4','resume_5','saran_1','saran_2','saran_3','saran_4','saran_5','kesimpulan');

			$sql_mcu	= "
				SELECT
					(CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END) as nama_pasien,
					g.ifirm_name,
					(CASE WHEN c.nopeg='' THEN d.nopeg ELSE c.nopeg END) as nopeg,
					c.pid, c.no_reg, to_char(a.mcf_regdate, 'DD Mon YYYY') as tgl_order, 
					(CASE WHEN c.pid=0 THEN c.sex_bebas ELSE d.sex END) as gender,
					(CASE WHEN c.pid=0 THEN date(c.lahir_bebas) ELSE date(d.date_birth) END) as tgl_lahir,
					e.data, get_doctor_name(e.doc_id) as dokter, f.paket_name
				FROM mcu_firm a
				JOIN mcu_firm_d b ON a.mcfid = b.mcfid
				JOIN regpatient c ON b.regpid = c.regpid
				JOIN person d ON c.pid = d.pid
				JOIN mcu_pasien e ON c.regpid = e.regpid
				JOIN mcu_paket f ON e.mpid = f.mpid
				LEFT JOIN insurance_firm g ON a.ifirm_id = g.ifirm_id
				WHERE e.mpaid = $mpaid
				ORDER BY b.regpid
			";
			$rs 		= $base->dbQuery($sql_mcu);
			if($rs->EOF){
                                $param  = array('No data available');
			}else{
			$mcu 		= unserialize($rs->fields['data']);
			$mcu 		= $mcu['eksternal'];
			$data 		= array();

			$data[0]['mpaid']			 	= $mpaid;
			$data[0]['norm']			 	= $rs->fields['pid'];
			$data[0]['nama']				= $rs->fields['nama_pasien'];
			$data[0]['jenis_kelamin']		= ($rs->fields['gender']=='m' || $rs->fields['gender']=='M') ? 'LAKI - LAKI' : 'PEREMPUAN';
			$data[0]['tgl_lahir']			= $rs->fields['tgl_lahir'];
			$data[0]['nik']					= $rs->fields['nopeg'];
			$data[0]['no_reg']				= $rs->fields['no_reg'];
			$data[0]['tgl_mcu']				= $rs->fields['tgl_order'];
			$data[0]['dokter_pemeriksa']	= $rs->fields['dokter'];
		
			/*foreach($mcu as $key => $value){
				$par 			= $ket[$key];
				$data[0][$par] 	= $value;
			}*/

			                        $data[0][$ket[0]] =  $mcu[0];
                        $data[0][$ket[1]] =  $mcu[1];
                        $data[0][$ket[2]] =  $mcu[2];
                        $data[0][$ket[3]] =  $mcu[3];
                        $data[0][$ket[4]] =  $mcu[4];
                        $data[0][$ket[5]] =  $mcu[5];
                        $data[0][$ket[6]] =  $mcu[6];
                        $data[0][$ket[7]] =  $mcu[7];
                        $data[0][$ket[8]] =  $mcu[8];
                        $data[0][$ket[9]] =  $mcu[9];
                        $data[0][$ket[10]] =  $mcu[10];
                        $data[0][$ket[11]] =  $mcu[11];
                        $data[0][$ket[12]] =  $mcu[12];
                        $data[0][$ket[13]] =  $mcu[13];
                        $data[0][$ket[14]] =  $mcu[14];
                        $data[0][$ket[15]] =  $mcu[15];
                        $data[0][$ket[16]] =  $mcu[16];
                        $data[0][$ket[17]] =  $mcu[17];
                        $data[0][$ket[18]] =  $mcu[18];
                        $data[0][$ket[19]] =  $mcu[19];
                        $data[0][$ket[20]] =  $mcu[20];
                        $data[0][$ket[21]] =  $mcu[21];
                        $data[0][$ket[22]] =  $mcu[22];
                        $data[0][$ket[23]] =  $mcu[23];
                        $data[0][$ket[24]] =  $mcu[24];
                        $data[0][$ket[25]] =  $mcu[25];
                        $data[0][$ket[26]] =  $mcu[26];
                        $data[0][$ket[27]] =  $mcu[27];
                        $data[0][$ket[28]] =  $mcu[28];
                        $data[0][$ket[29]] =  $mcu[29];
                        $data[0][$ket[30]] =  $mcu[30];
                        $data[0][$ket[31]] =  $mcu[31];
                        $data[0][$ket[32]] =  $mcu[32];
                        $data[0][$ket[33]] =  $mcu[33];
                        $data[0][$ket[34]] =  $mcu[34];
                        $data[0][$ket[35]] =  $mcu[35];
                        $data[0][$ket[36]] =  $mcu[36];
                        $data[0][$ket[37]] =  $mcu[37];
                        $data[0][$ket[38]] =  $mcu[38];
                        $data[0][$ket[39]] =  $mcu[39];
                        $data[0][$ket[40]] =  $mcu[40];
                        $data[0][$ket[41]] =  $mcu[41];
                        $data[0][$ket[42]] =  $mcu[42];
                        $data[0][$ket[43]] =  $mcu[43];
                        $data[0][$ket[44]] =  $mcu[44];
                        $data[0][$ket[45]] =  $mcu[45];
                        $data[0][$ket[46]] =  $mcu[46];
                        $data[0][$ket[47]] =  $mcu[47];
                        $data[0][$ket[48]] =  $mcu[48];
                        $data[0][$ket[49]] =  $mcu[49];
                        $data[0][$ket[50]] =  $mcu[50];
                        $data[0][$ket[51]] =  $mcu[51];
                        $data[0][$ket[52]] =  $mcu[52];
                        $data[0][$ket[53]] =  $mcu[53];
                        $data[0][$ket[54]] =  $mcu[54];
                        $data[0][$ket[55]] =  $mcu[55];
                        $data[0][$ket[56]] =  $mcu[56];
                        $data[0][$ket[57]] =  $mcu[57];
                        $data[0][$ket[58]] =  $mcu[58];
                        $data[0][$ket[59]] =  $mcu[59];
                        $data[0][$ket[60]] =  $mcu[60];
                        $data[0][$ket[61]] =  $mcu[61];
                        $data[0][$ket[62]] =  $mcu[62];
                        $data[0][$ket[63]] =  $mcu[63];
                        $data[0][$ket[64]] =  $mcu[64];
                        $data[0][$ket[65]] =  $mcu[65];
                        $data[0][$ket[66]] =  $mcu[66];
                        $data[0][$ket[67]] =  $mcu[67];
                        $data[0][$ket[68]] =  $mcu[68];
                        $data[0][$ket[69]] =  $mcu[69];
                        $data[0][$ket[70]] =  $mcu[70];
                        $data[0][$ket[71]] =  $mcu[71];
                        $data[0][$ket[72]] =  $mcu[72];
                        $data[0][$ket[73]] =  $mcu[73];
                        $data[0][$ket[74]] =  $mcu[74];
                        $data[0][$ket[75]] =  $mcu[75];
                        $data[0][$ket[76]] =  $mcu[76];
                        $data[0][$ket[77]] =  $mcu[77];
                        $data[0][$ket[78]] =  $mcu[78];
                        $data[0][$ket[79]] =  $mcu[79];
                        $data[0][$ket[80]] =  $mcu[80];
                        $data[0][$ket[81]] =  $mcu[81];
                        $data[0][$ket[82]] =  $mcu[82];
                        $data[0][$ket[83]] =  $mcu[83];
                        $data[0][$ket[84]] =  $mcu[84];
                        $data[0][$ket[85]] =  $mcu[85];
                        $data[0][$ket[86]] =  $mcu[86];
                        $data[0][$ket[87]] =  $mcu[87];
                        $data[0][$ket[88]] =  $mcu[88];
                        $data[0][$ket[89]] =  $mcu[89];
                        $data[0][$ket[90]] =  $mcu[90];
                        $data[0][$ket[91]] =  $mcu[91];
                        $data[0][$ket[92]] =  $mcu[92];
                        $data[0][$ket[93]] =  $mcu[93];
                        $data[0][$ket[94]] =  $mcu[94];
                        $data[0][$ket[95]] =  $mcu[95];
                        $data[0][$ket[96]] =  $mcu[96];
                        $data[0][$ket[97]] =  $mcu[97];
                        $data[0][$ket[98]] =  $mcu[98];
                        $data[0][$ket[99]] =  $mcu[99];
                        $data[0][$ket[100]] =  $mcu[100];
                        $data[0][$ket[101]] =  $mcu[101];
                        $data[0][$ket[102]] =  $mcu[102];
                        $data[0][$ket[103]] =  $mcu[103];
                        $data[0][$ket[104]] =  $mcu[104];
                        $data[0][$ket[105]] =  $mcu[105];
                        $data[0][$ket[106]] =  $mcu[106];
                        $data[0][$ket[107]] =  $mcu[107];
                        $data[0][$ket[108]] =  $mcu[108];
                        $data[0][$ket[109]] =  $mcu[109];
                        $data[0][$ket[110]] =  $mcu[110];
                        $data[0][$ket[111]] =  $mcu[111];
                        $data[0][$ket[112]] =  $mcu[112];
                        $data[0][$ket[113]] =  $mcu[113];
                        $data[0][$ket[114]] =  $mcu[114];
                        $data[0][$ket[115]] =  $mcu[115];
                        $data[0][$ket[116]] =  $mcu[116];
                        $data[0][$ket[117]] =  $mcu[117];
                        $data[0][$ket[118]] =  $mcu[118];
                        $data[0][$ket[119]] =  $mcu[119];
                        $data[0][$ket[120]] =  $mcu[120];
                        $data[0][$ket[121]] =  $mcu[121];
                        $data[0][$ket[122]] =  $mcu[122];
                        $data[0][$ket[123]] =  $mcu[123];
                        $data[0][$ket[124]] =  $mcu[124];
                        $data[0][$ket[125]] =  $mcu[125];
                        $data[0][$ket[126]] =  $mcu[126];

			$data[0]['cabang']				= '';
			$data[0]['parent']				= '';
			}
			$data 	= $this->set_data_json($data, $param);
		}
		
		die($data);
	}

	function sub_checkinPatient($base)
	{
		// $base->db->debug=true;
		$base->db->beginTrans();
		$kode_booking = $this->get_var('kode_booking');
		$data_janji = $base->dbQuery("SELECT * FROM perjanjian WHERE kode_booking = '".$kode_booking."'");
		// $this->myprint_r($data_janji->fields);

		if($data_janji->fields['is_asuransi'] == true){
			$need_validation = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kiosk_valid_firm'");
			 if(is_null($data_janji->fields['is_verif_penjamin']) && $need_validation == 't'){
				$data[0]['status'] = 'failed';
				$data[0]['message'] = 'Proses Checkin gagal, data penjamin/asuransi anda belum selesai di Verifikasi oleh petugas.';
				$param = array('status', 'message');
				$jsondata = $this->set_data_json($data, $param);
            }

            if($data_janji->fields['is_verif_penjamin'] == false && $need_validation == 't'){
				$data[0]['status'] = 'failed';
				$data[0]['message'] = 'Proses Checkin gagal, data penjamin/asuransi ditolak dalam proses verifikasi, silahkan hubungi petugas Pendaftaran.';
				$param = array('status', 'message');
				$jsondata = $this->set_data_json($data, $param);
            }
		}

		if($data_janji->fields['is_verif_penjamin'] != 't' && $data_janji->fields['pid'] == 0){
			$data[0]['status'] = 'failed';
			$data[0]['message'] = 'Pasien belum memiliki RM , silahkan hubungi pendaftaran untuk dilakukan verifikasi pasien baru.';
			$param = array('status', 'message');
			$jsondata = $this->set_data_json($data, $param);
        }

        if (!$data_janji) {
			$data[0]['status'] = 'failed';
			$data[0]['message'] = 'Data Perjanjian tidak ditemukan';
			$param = array('status', 'message');
			$jsondata = $this->set_data_json($data, $param);
        }

        $cek_ranap = $base->dbGetOne("SELECT regpid FROM regpatient WHERE is_discharged is not true and is_inpatient is true and pid = ".$data_janji->fields['pid']." LIMIT 1");
        if($cek_ranap){
			$data[0]['status'] = 'failed';
			$data[0]['message'] = 'Registrasi Pasien tidak dapat di proses! Pasien memiliki registrasi Rawat Inap Aktif. Silakan menuju ke pendaftaran untuk lebih lanjut';
			$param = array('status', 'message');
			$jsondata = $this->set_data_json($data, $param);
        }

        $tgl_janji = date('d-m-Y',strtotime($data_janji->fields['tgl_janji']));
        $tgl_hari_ini = date('d-m-Y');

        if($tgl_janji != $tgl_hari_ini){
			$data[0]['status'] = 'failed';
			$data[0]['message'] = 'Kode booking '.$kode_booking.' baru dapat digunakan pada tanggal ' . $tgl_janji;
			$param = array('status', 'message');
			$jsondata = $this->set_data_json($data, $param);
        } 

        $data_pasien = $base->dbGetOne("SELECT * from person WHERE pid = ".$data_janji->fields['pid']);
        $data_jadwal = $base->dbGetOne("SELECT * FROM doctor_schedule WHERE dsid = ".$data_janji->fields['dsid']);

        $ifirmId = ($data_janji->fields['ifirm_id'] == 0 ? null : $data_janji->fields['ifirm_id']);
        $type = 'checkin';

        $regpid = $base->dbGetOne("select nextval('regpatient_regpid_seq')");

        $update_asal_checkin = $base->dbQuery("UPDATE perjanjian set checkin_from = 'mobile' WHERE peid = ".$data_janji->fields['peid']);

        $user_mobile = $base->dbgetone("SELECT data from configs_rs WHERE confname='kiosk_user'");
        $user_mobile = explode(',', $user_mobile);
		$user_mobile = $user_mobile[1];

		$payload = [
            'pid'               => $data_janji->fields['pid'],
            'dsid'              => $data_janji->fields['dsid'],
            'peid'              => $data_janji->fields['peid'],
            'is_inpatient'      => 'f',
            'is_icu'            => 'f',
            'is_discharged'     => 'f',
            'is_in_dept'        => 'f',
            'create_time'       => 'now()',
            'create_id'         => $user_mobile,
            'is_perjanjian'     => 'f',
            'doctor_id'         => $data_janji->fields['doctor_id'],
            'current_dept_nr'   => $data_janji->fields['did'],
            'modify_id'         => $userKiosk, //pid khusus untuk kiosk
            'modify_time'       => 'now()',
            'urutan'            => $data_janji->fields['urutan'],
            'no_urut'           => $data_janji->fields['urutan'],
            'status'            => $data_janji->fields['urutan'],
            'is_waiting_list'   => $data_janji->fields['is_waiting_list'],
            'waktu_periksa'     => 'now()',
            'reg_date'          => 'now()',
            'ifirm_id'          => $ifirmId,
            'referrer_dr'       => 'Keinginan Sendiri',
            'regpid'            => $regpid,
            'source_id'         => 'MOBILE',
            'asal_booking'         => 'mobile'
        ];

        $sql = "SELECT * FROM regpatient WHERE regpid=-1";
		$rs = $base->dbquery($sql);
		$sqli = $base->db->getInsertSQL($rs,$payload);
		$ok = $base->dbquery($sqli);

		if($ok) {
			$base->db->commitTrans();
			$data[0]['status'] = 'Ok';
			$data[0]['message'] = 'Checkin Berhasil.';
			$param = array('status', 'message');
			$jsondata = $this->set_data_json($data, $param);

			$url		= "/push/updateRegPatient";
			$sql_appointment = "
				SELECT peid, pid, TRUE AS status
				FROM perjanjian_for_backup
				WHERE
					asal_booking = 'mobile'
				AND DATE(tgl_janji) = DATE(NOW())
				AND pid = ".$data_janji->fields['pid']." AND peid = ".$data_janji->fields['peid']."
				ORDER BY peid DESC LIMIT 10
			";
			$cek_appointment = $base->dbQuery($sql_appointment);
			if($cek_appointment->fields['status'] == true){
				$json_data = array(
					"peid"      => $cek_appointment->fields['peid'],
					"regpid"    => $regpid
				);
				$modRequest	= $this->mobileRequest($url, $json_data, false);
			}
		} else {
			$base->db->rollBackTrans();
			$data[0]['status'] = 'Ok';
			$data[0]['message'] = 'Checkin Gagal.';
			$param = array('status', 'message');
			$jsondata = $this->set_data_json($data, $param);
		}
		if($base->db->debug) $base->db->rollBackTrans();

		header('Content-Type: application/json');
		die($jsondata);
	}	


	function sub_cekKuota($base)
	{
		$dsid = $this->get_var('dsid');
		$tgl_janji = $this->get_var('tgl_janji');
		$rs = $base->dbQuery("SELECT SUM(a.jml) as terdaftar, b.maks_pasien_perjanjian as kuota
	    									FROM doctor_schedule b 
												  left join  (
	    											SELECT count(peid) as jml,dsid
													FROM perjanjian 
													WHERE DATE(tgl_janji) = DATE('".date('d-m-Y',strtotime($tgl_janji))."') AND dsid = ".$dsid."
													group by dsid
													UNION ALL
													SELECT count(peid) as jml,dsid
													FROM perjanjian_for_backup
													WHERE DATE(tgl_janji) = DATE('".date('d-m-Y',strtotime($tgl_janji))."') AND dsid = ".$dsid." AND regpid IS NOT NULL 
													group by dsid
												  ) a  ON b.dsid = a.dsid
												  WHERE b.dsid = ".$dsid."
												  group by b.maks_pasien_perjanjian");
		if($rs->EOF){
			$data[0]['kuota'] = '0';
			$data[0]['sisa_kuota'] = '0';
		}else{
			$data[0]['kuota'] = $rs->fields['kuota'];
			$data[0]['sisa_kuota'] = $rs->fields['kuota'] - $rs->fields['terdaftar'];
		}

		$param = array('kuota', 'sisa_kuota');
		$jsondata = $this->set_data_json($data, $param);
		header('Content-Type: application/json');
		die($jsondata);
	}

	function syncFamily($base)
	{
		$pid = $this->get_var('mrid_family');
		$head_pid = $this->get_var('mrid');
		$hubungan = $this->get_var('relationship');
		$type = $this->get_var('type');
		$user_mobile = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'kiosk_user'");
		$user_mobile = explode(',', $user_mobile);
		$user_mobile = $user_mobile[1];
		if ($type == 'add') {
			$payload['pid'] = $pid;
    		$payload['hubungan'] = $hubungan;
    		$payload['head_pid'] = $head_pid;
    		$payload['create_id'] = $user_mobile;
    		$payload['create_time'] = 'now()';
    		$sql = "SELECT * FROM family WHERE 1=2";
			$rs = $base->dbquery($sql);
			$sqli = $base->db->getInsertSQL($rs,$payload);
			$ok = $base->dbQuery($sqli);
		}elseif ($type == 'edit') {
			$payload['hubungan'] = $hubungan;
			$payload['modify_id'] = $user_mobile;
			$payload['modify_time'] = 'now()';
			$sql = "SELECT * FROM family WHERE pid = ".$pid." and head_pid = ".$head_pid."";
			$rs = $base->dbquery($sql);
			$sqli = $base->db->getUpdateSql($rs,$payload);
			$ok = $base->dbQuery($sqli);
		}elseif ($type == 'delete') {
			$ok = $base->dbQuery("DELETE FROM family WHERE pid = ".$pid." and head_pid = ".$head_pid."");
		}
		if ($ok) {
			$data[0]['status'] = 'Ok';
			$data[0]['message'] = 'Data Berhasil Disimpan';
		}else{
			$data[0]['status'] = 'Failed';
			$data[0]['message'] = 'Data Gagal Disimpan';
		}

		$param = array('status', 'message');
		$jsondata = $this->set_data_json($data, $param);
		header('Content-Type: application/json');
		die($jsondata);	
	}

	function sub_revalidate($base)
	{
		$peid = $this->get_var('peid');
		$ifirm_id = $this->get_var('ifirm_id');
		$data_lain = $this->get_var('data_lain');
		$data_janji = $base->dbQuery("SELECT * FROM perjanjian WHERE peid = ".$peid);
		if (($ifirm_id || $ifirm_id == '0') && $data_janji->fields['pid'] != '0') {
			if ($ifirm_id == '0') {
				$payload['ifirm_id'] = 0;
				$payload['data_lain'] = $data_lain;
				$payload['is_asuransi'] = 'f';
				$payload['is_verif_penjamin'] = null;
				$payload['timestamp'] = null;
				$payload['verif_penjamin_by'] = null;
				$payload['alasan_tidak_diverifikasi'] = null;

				$sql = "SELECT * FROM perjanjian WHERE peid = ".$peid;
				$rs = $base->dbquery($sql);
				$sqli = $base->db->getUpdateSql($rs,$payload);
				$ok = $base->dbQuery($sqli);
			}else{
				$payload['ifirm_id'] = $ifirm_id;
				$payload['data_lain'] = $data_lain;
				$payload['is_asuransi'] = 't';
				$payload['is_tidak_verifikasi'] = 'f';

				if($_FILES) {
					$target_file = $base->kcfg['basedir'].'ektpmobile/'; 
				    if(isset($_FILES["id_card"])){
					    $filename = md5($_FILES["id_card"]["name"]);
					    $extktp = pathinfo($_FILES["id_card"]["name"], PATHINFO_EXTENSION);
					    $arr_img['id_card'] = $target_file.$filename."_ektp.".$extktp;
					    if (!move_uploaded_file($_FILES["id_card"]["tmp_name"], $target_file.$filename."_ektp.".$extktp)) {
					      $result = array ( 
					        "status"  => false,
					        "tipe"    => 2,
					        "message" => 'Gagal Upload Foto Ektp',
					        "message_add" => print_r($_FILES),
					      );
					      echo json_encode($result);
					      die();
					    }
				    }

				    if(isset($_FILES["selfie_image"])){
					    $filename_foto = md5($_FILES["selfie_image"]["name"]);
					    $extselfie = pathinfo($_FILES["selfie_image"]["name"], PATHINFO_EXTENSION);
					    $arr_img['selfie_img'] = $target_file.$filename_foto."_foto.".$extselfie;
					    if (!move_uploaded_file($_FILES["selfie_image"]["tmp_name"], $target_file.$filename_foto."_foto.".$extselfie)) {
					      $result = array (
					        "status"  => false,
					        "tipe"    => 2,
					        "message" => 'Gagal Upload Foto Selfi',
					        "message_add" => print_r($_FILES),
					      );
					      echo json_encode($result);
					      die();
					    }
				    }

				    if(isset($_FILES["surat_jaminan"])){
					    $filename_surat = md5($_FILES["surat_jaminan"]["name"]);
					    $extsurat = pathinfo($_FILES["surat_jaminan"]["name"], PATHINFO_EXTENSION);
					    $arr_img['surat_img'] = $target_file.$filename_surat."_suratjamin.".$extsurat;
					    if (!move_uploaded_file($_FILES["surat_jaminan"]["tmp_name"], $target_file.$filename_surat."_suratjamin.".$extsurat)) {
					      $result = array (
					        "status"  => false,
					        "tipe"    => 2,
					        "message" => 'Gagal Upload Surat Jaminan',
					        "message_add" => print_r($_FILES),
					      );
					      echo json_encode($result);
					      die();
					    }
				    }
				}

				$sql = "SELECT * FROM perjanjian WHERE peid = ".$peid;
				$rs = $base->dbquery($sql);
				$sqli = $base->db->getUpdateSql($rs,$payload);
				$ok = $base->dbQuery($sqli);
			}
		}else{

			if($_FILES) {
				$target_file = $base->kcfg['basedir'].'ektpmobile/'; 
			    if(isset($_FILES["id_card"])){
				    $filename = md5($_FILES["id_card"]["name"]);
				    $extktp = pathinfo($_FILES["id_card"]["name"], PATHINFO_EXTENSION);
				    $arr_img['id_card'] = $target_file.$filename."_ektp.".$extktp;
				    if (!move_uploaded_file($_FILES["id_card"]["tmp_name"], $target_file.$filename."_ektp.".$extktp)) {
				      $result = array ( 
				        "status"  => false,
				        "tipe"    => 2,
				        "message" => 'Gagal Upload Foto Ektp',
				        "message_add" => print_r($_FILES),
				      );
				      echo json_encode($result);
				      die();
				    }
			    }

			    if(isset($_FILES["selfie_image"])){
				    $filename_foto = md5($_FILES["selfie_image"]["name"]);
				    $extselfie = pathinfo($_FILES["selfie_image"]["name"], PATHINFO_EXTENSION);
				    $arr_img['selfie_img'] = $target_file.$filename_foto."_foto.".$extselfie;
				    if (!move_uploaded_file($_FILES["selfie_image"]["tmp_name"], $target_file.$filename_foto."_foto.".$extselfie)) {
				      $result = array (
				        "status"  => false,
				        "tipe"    => 2,
				        "message" => 'Gagal Upload Foto Selfi',
				        "message_add" => print_r($_FILES),
				      );
				      echo json_encode($result);
				      die();
				    }
			    }

			    if(isset($_FILES["surat_jaminan"])){
				    $filename_surat = md5($_FILES["surat_jaminan"]["name"]);
				    $extsurat = pathinfo($_FILES["surat_jaminan"]["name"], PATHINFO_EXTENSION);
				    $arr_img['surat_img'] = $target_file.$filename_surat."_suratjamin.".$extsurat;
				    if (!move_uploaded_file($_FILES["surat_jaminan"]["tmp_name"], $target_file.$filename_surat."_suratjamin.".$extsurat)) {
				      $result = array (
				        "status"  => false,
				        "tipe"    => 2,
				        "message" => 'Gagal Upload Surat Jaminan',
				        "message_add" => print_r($_FILES),
				      );
				      echo json_encode($result);
				      die();
				    }
			    }
			}

			$ok = $base->dbquery("UPDATE verifikasi_pasien SET images = '".json_encode($arr_img)."', status='1' WHERE peid = ".$peid);				
		}

		if ($ok) {
			$data[0]['status'] = 'Ok';
			$data[0]['message'] = 'Data Berhasil Disimpan';
		}else{
			$data[0]['status'] = 'Failed';
			$data[0]['message'] = 'Data Gagal Disimpan';
		}

		$param = array('status', 'message');
		$jsondata = $this->set_data_json($data, $param);
		header('Content-Type: application/json');
		die($jsondata);	

	}

	function sub_validateBpjs($base)
	{
		$dsid = $this->get_var('dsid');
		$no_bpjs = $this->get_var('no_bpjs');
		$no_kunjungan_bpjs = $this->get_var('no_kunjungan_bpjs');
		$no_kontrol_bpjs = $this->get_var('no_kontrol_bpjs');
		$date = $this->get_var('date');

		/* cek departemen yg dipilih sudah dimapping departemennya atau belum */
		$deptBpjs = $base->dbGetOne("SELECT b.bpjs_dept_code FROM doctor_schedule a, department b WHERE b.did = a.did AND a.dsid = $dsid");
		if ( !$deptBpjs || $deptBpjs == '' ) {
			$xdata[0]['status'] = 'false';
			$xdata[0]['isi'] = 'Poli yang dituju belum memiliki kode departemen BPJS';
			$param = array('status' ,'isi');
			$jsondata = $this->set_data_json($xdata, $param);
			header('Content-Type: application/json');
			die($jsondata);
		}

		$uri    	 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_bpjs'");
		$uid    	 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'user_bpjs'");
		$timestmp    = time();

		if ($no_kunjungan_bpjs) {
			/* no kartu tidak boleh kosong */
			if ( !$no_bpjs || strtolower($no_bpjs) == 'null' || strtolower($no_bpjs) == '' ) {
				$xdata[0]['status'] = 'false';
				$xdata[0]['isi'] = 'No Kartu BPJS tidak boleh kosong';
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);
			}

			/* no kunjungan tidak boleh kosong */
			if ( !$no_kunjungan_bpjs || strtolower($no_kunjungan_bpjs) == 'null' || strtolower($no_kunjungan_bpjs) == '' ) {
				$xdata[0]['status'] = 'false';
				$xdata[0]['isi'] = 'No Kunjungan BPJS tidak boleh kosong';
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);
			}


			$completeurl = $uri . "Rujukan/" . $no_kunjungan_bpjs;
			loadClass('modules.webservice.vclaim');
			$vclaim   = new vclaim($base, '_dummy');
			$response = $vclaim->_send_request_new( $completeurl, $vclaim->HashBPJS($base), $uid, $timestmp);

			if ( $response['metaData']['code'] != 200 )
			{
				$completeurl = $uri . "Rujukan/RS/" . $no_kunjungan_bpjs;
				$response 	 = $vclaim->_send_request_new( $completeurl, $vclaim->HashBPJS($base), $uid, $timestmp);

				if ( $response['metaData']['code'] != 200 )
				{
					if( $response['metaData']['message'] == 'Signature Service Tidak Sesuai'){
						$xdata[0]['status'] = 'false';
						$xdata[0]['isi'] = 'Terjadi kesalahan dalam koneksi ke server BPJS, silahkan coba kembali lain waktu';
					}else{
						$xdata[0]['status'] = 'false';
						$xdata[0]['isi'] = $response['metaData']['message'];
					}
					
					$param = array('status' ,'isi');
					$jsondata = $this->set_data_json($xdata, $param);
					header('Content-Type: application/json');
					die($jsondata);	
				}
			}

			$statuspeserta = $response['response']['rujukan']['peserta']['statusPeserta']['keterangan'];
			$politujuan    = $response['response']['rujukan']['poliRujukan']['kode'];
			$tglkunjungan  = $response['response']['rujukan']['tglKunjungan'];

			if ( strtolower($statuspeserta) != 'aktif' ) {
				$xdata[0]['status'] = 'false';
				$xdata[0]['isi'] = $statuspeserta;
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);	
			}

			if ( strtolower($politujuan) != strtolower($deptBpjs) ) {
				$xdata[0]['status'] = 'false';
				$xdata[0]['isi'] = 'Poli yang dituju tidak sesuai rujukan';
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);	
			}

			if ( $tglkunjungan != $date ) {
				$xdata[0]['status'] = 'false';
				$xdata[0]['isi'] = 'Tanggal kunjungan tidak sesuai, Kunjungan anda pada tgl : ' . $tglkunjungan;
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);	
			}

			$xdata[0]['status'] = 'true';
			$xdata[0]['isi'] = 'Nomor Rujukan ditemukan';
			$param = array('status' ,'isi');
			$jsondata = $this->set_data_json($xdata, $param);
			header('Content-Type: application/json');
			die($jsondata);	

		}elseif ($no_kontrol_bpjs) {

			/* no kartu tidak boleh kosong */
			if ( !$no_bpjs || strtolower($no_bpjs) == 'null' || strtolower($no_bpjs) == '' ) {
				$xdata[0]['status'] = 'false';
				$xdata[0]['isi'] = 'No Kartu BPJS tidak boleh kosong';
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);
			}

			/* no kunjungan tidak boleh kosong */
			if ( !$no_kontrol_bpjs || strtolower($no_kontrol_bpjs) == 'null' || strtolower($no_kontrol_bpjs) == '' ) {
				$xdata[0]['status'] = 'false';
				$xdata[0]['isi'] = 'No Surat Kontrol BPJS tidak boleh kosong';
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);
			}


			$completeurl = $uri . "RencanaKontrol/noSuratKontrol/" . $no_kontrol_bpjs;
			loadClass('modules.webservice.vclaim');
			$vclaim   = new vclaim($base, '_dummy');
			$response = $vclaim->_send_request_new( $completeurl, $vclaim->HashBPJS($base), $uid, $timestmp);

			if ( $response['metaData']['code'] != 200 )
			{
				if( $response['metaData']['message'] == 'Signature Service Tidak Sesuai'){
					$xdata[0]['status'] = 'false';
					$xdata[0]['isi'] = 'Terjadi kesalahan dalam koneksi ke server BPJS, silahkan coba kembali lain waktu';
				}else{
					$xdata[0]['status'] = 'false';
					$xdata[0]['isi'] = $response['metaData']['message'];
				}
				
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);	
			}

			// validasi tgl_kontrol dan dokter_kontrol
			$tgl_kontrol_sesungguhnya    = $response['response']['tglRencanaKontrol'];			
			$dr_sesungguhnya    = $response['response']['kodeDokter'];		

			
			if ($tgl_kontrol_sesungguhnya != $date) {
				$xdata[0]['status'] = 'false';
				$xdata[0]['isi'] = 'Tgl Kontrol dan Kunjungan tidak sesuai dengan surat kontrol.';
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);
			}

			$dr_sekarang = $base->dbGetOne("SELECT b.kd_dpjp 
												FROM doctor_schedule a
												LEFT JOIN emp b ON b.pid = a.pid
												WHERE a.dsid = ".$dsid);
			if ($dr_sesungguhnya != $dr_sekarang) {
				$xdata[0]['status'] = 'false';
				$xdata[0]['isi'] = 'Dokter tidak sesuai dengan surat kontrol.';
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);
			}	
			// validasi tgl_kontrol dan dokter_kontrol

			$politujuan    = $response['response']['poliTujuan'];
			if ( strtolower($politujuan) != strtolower($deptBpjs) ) {
				$xdata[0]['status'] = 'false';
				$xdata[0]['isi'] = 'Poli yang dituju tidak sesuai rujukan';
				$param = array('status' ,'isi');
				$jsondata = $this->set_data_json($xdata, $param);
				header('Content-Type: application/json');
				die($jsondata);	
			}

			$xdata[0]['status'] = 'true';
			$xdata[0]['isi'] = 'Nomor Surat Kontrol ditemukan';
			$param = array('status' ,'isi');
			$jsondata = $this->set_data_json($xdata, $param);
			header('Content-Type: application/json');
			die($jsondata);	
		}
		
	}

	function sub_integratePatient($base)
	{
		$pid = $this->get_var('pid');
		$nik = $this->get_var('nik');

		$personIsExists = $base->dbGetOne("SELECT TRUE FROM person where pid = {$pid} AND nat_id_nr = '{$nik}'");

		if (!$personIsExists) {
			$response[0]['status'] = 'false';
			$response[0]['isi'] = 'nomor rekam medis tidak ditemukan';
			$param = array('status' ,'isi');
			$jsonResponse = $this->set_data_json($response, $param);
			header('Content-Type: application/json');
			die($jsonResponse);
		}

		$base->dbQuery("UPDATE person SET mobile_sync_status = TRUE WHERE pid = {$pid} AND nat_id_nr = '{$nik}'");
		$response[0]['status'] = 'true';
		$response[0]['isi'] = 'berhasil melakukan verifikasi pasien';
		$param = array('status' ,'isi');
		$jsonResponse = $this->set_data_json($response, $param);
		header('Content-Type: application/json');
		die($jsonResponse);
	}

}

?>
