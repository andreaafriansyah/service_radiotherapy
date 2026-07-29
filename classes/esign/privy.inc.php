<?php
/**
driver untuk E Sign: PRIVY
@author nur.ihsan@teramedik.com

**/
class privy
{
	var $curl_options;
	var $reference_number; // akan digunakan jika body yang dikirim tidak punya reference_number
	var $suffix = 'SMHG'; // ubah ini jika adopsi

	public function privy()
	{
		$this->curl_options = array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => '',
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 0,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST => 'POST',
		);
		$this->reference_number = 'PRIV'.strtotime('now').$this->suffix;
	}

	public function init($cfg)
	{
		$this->cfg = $cfg;
		//check apaksh sudah di init di session ini
		if (is_array($_SESSION['esign']))
		{
			if (($_SESSION['esign']['token'] != '') && 
				(new DateTime($_SESSION['esign']['expire_date']) > new DateTime()))
			{
				//save CURL HTTP HEADERS
				$this->curl_options[CURLOPT_HTTPHEADER] = array(
					'Content-Type: application/json'
				);

				return array(
					'status'=>'ok',
					'data' => $_SESSION['esign']
				);
			}
		}

		$curl = curl_init();

		$this->curl_options[CURLOPT_URL] = $cfg->esign_api_url . '/oauth2/api/v1/token';
		$this->curl_options[CURLOPT_HTTPHEADER] = array(
			'Content-Type: application/json'
		);
		$this->curl_options[CURLOPT_POSTFIELDS] = '{
			"client_id": "'.$cfg->esign_key.'",
			"client_secret": "'.$cfg->esign_secret.'",
			"grant_type": "client_credentials"
		}';

		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		if ($response === false) return
			array(
				'status'=>'error',
				'msg'=> curl_error($response)
			);

		$ret = json_decode($response);

		if ($ret->resultCode != 0) return
			array(
				'status'=>'error',
				'msg'=> $ret->resultDesc
			);

		curl_close($curl);
		//save CURL HTTP HEADERS
		$this->curl_options[CURLOPT_HTTPHEADER] = array(
			'Authorization: Bearer ' . $ret->data->access_token,
			'Content-Type: application/json'
		);
		//save token
		$_SESSION['esign'] = array(
			'token' => $ret->data->access_token,
			'expire_date' => date('Y-m-d H:i:s', strtotime("+{$ret->data->expires_in} second")),
			'config' => $cfg,
		);

		return array(
			'status'=>'ok',
			'data' => $_SESSION['esign']
		);
	}

	static function _exclude_sensitive_params($obj) /*{{{*/
	{
		$exclude = array("ktp", "identity", "selfie", "supporting_docs", "document");
		$filtered = array();

		foreach ($obj as $key => $value) {
			if (!in_array($key, $exclude)) {
				$filtered[$key] = $value;
			}
		}

		return $filtered;
	} /*}}}*/

	public function _generate_dynamic_headers ($http_verb, $request) /*{{{*/
	{
		$headers = array();
		$request = $this::_exclude_sensitive_params($request);

		$tz = date_default_timezone_get();
		$datetime = new DateTime('now', new DateTimeZone($tz));
		$timestamp = $datetime->format(DateTime::ATOM);
		// myprint_r(compact('timestamp'));
		$headers[] = 'Timestamp: '.$timestamp;

		$api_key = $this->cfg->esign_key;
		$api_secret = $this->cfg->esign_secret;

		// myprint_r($request->reference_number);
		$body_json = json_encode($request);
		// myprint_r($body_json);
		$body_json = str_replace(' ', '', $body_json);
		$body_md5 = base64_encode(md5($body_json, true));
		// myprint_r(compact(array('api_key', 'api_secret', 'http_verb', 'body_md5')));

		$hmac_signature = $timestamp . ":" . $api_key . ":" . $http_verb . ":" . $body_md5;
		$hmac = hash_hmac('sha256', $hmac_signature, $api_secret, true);
		$hmac_base64 = base64_encode($hmac);
		// myprint_r(compact('hmac_signature', 'hmac_base64'));

		$auth_string = "{$api_key}:{$hmac_base64}";
		$signature = base64_encode($auth_string);
		// myprint_r(compact('auth_string', 'signature'));
		$headers[] = 'Signature: '.$signature;

		return $headers;
	} /*}}}*/

	public function register_user($user_data)
	{
		$str = json_encode($user_data);

		$curl = curl_init();
		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/web/api/v2/register';
		$this->curl_options[CURLOPT_HTTPHEADER] = array_merge(
			array(
				'Content-Type: application/json',
				'Authorization: Bearer ' . $_SESSION['esign']['token']
			),
			$this->_generate_dynamic_headers($this->curl_options[CURLOPT_CUSTOMREQUEST], $user_data)
		);
		$this->curl_options[CURLOPT_POSTFIELDS] = $str;
		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
		if ($response === false) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);

		if ($httpCode !== 201) return
			array(
				'status'=>'error',
				//'debug2' => print_r($this->curl_options, true),
				'debug' => $response,
				'msg'=> $ret->message
			);

		curl_close($curl);
		return array(
			'status'=>'ok',
			'msg' => $ret->message,
			//'debug' => $response,
			'data' => $ret
		);
	}

	public function check_user($user_id)
	{
		$body_arr = explode('|', $user_id);
		switch($body_arr[0]) {
			case 'reference_number':
				return $this->check_user_by_refnum($body_arr[1], $body_arr[2]);
				break;
			case 'privy_id':
				return $this->check_user_by_privy_id($body_arr[1], $body_arr[2]);
				break;
			default:
				return array(
					'status'=>'error',
					'msg'=> 'Invalid check user type'
				);
				break;
		}
	}

	public function check_user_by_refnum($reference_number, $register_token)
	{
		$curl = curl_init();

		$data = array(
			'reference_number' => $reference_number,
			'register_token' => $register_token,
			'channel_id' => $this->cfg->esign_channel_id,
		);

		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/web/api/v2/register/status';
		$this->curl_options[CURLOPT_HTTPHEADER] = array_merge(
			array(
				'Content-Type: application/json',
				'Authorization: Bearer ' . $_SESSION['esign']['token'],
				'Accept: application/json'
			),
			$this->_generate_dynamic_headers($this->curl_options[CURLOPT_CUSTOMREQUEST], $data)
		);
		$this->curl_options[CURLOPT_POSTFIELDS] = json_encode($data);

		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
		if ($response === false) return
			array(
				'status'=>'error',
				// 'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);

		if ($httpCode !== 201) return
			array(
				'status'=>'error',
				// 'debug' => print_r($this->curl_options, true),
				'msg'=> $ret
			);

		curl_close($curl);
		return array(
			'status'=>'ok',
			// 'debug' => $response,
			'data' => $ret
		);
	}

	public function check_user_by_privy_id($nik, $privy_id)
	{
		$curl = curl_init();

		$data = array(
			'nik' => $nik,
			'privy_id' => $privy_id,
		);

		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url_secondary . '/ex/v1/identity/check';
		$this->curl_options[CURLOPT_HTTPHEADER] = array(
			'Content-Type: application/json',
			'Authorization: Basic ' . base64_encode($this->cfg->esign_key_secondary.':'.$this->cfg->esign_secret_secondary),
			'Accept: application/json',
			'Merchant-Key: '.$this->cfg->esign_merchant_key,
		);
		$this->curl_options[CURLOPT_POSTFIELDS] = json_encode($data);

		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
		if ($response === false) return
			array(
				'status'=>'error',
				// 'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);

		if ($httpCode !== 200 || !$ret->data->matched) return
			array(
				'status'=>'error',
				// 'debug' => print_r($this->curl_options, true),
				'msg'=> $ret
			);

		curl_close($curl);
		return array(
			'status'=>'ok',
			// 'debug' => $response,
			'data' => $ret
		);
	}

	// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] START
	public function upload_and_set($file_name, $file_location, $user_data=array(), $doc_process = 0, $e_meterai = null)
	{
		$data = array();
		$data['reference_number'] = $this->reference_number;
		$data['channel_id'] = $this->cfg->esign_channel_id;
		$data['doc_process'] = $doc_process;
		if ($e_meterai) $data['e_meterai'] = $e_meterai;
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] END
		$data['doc_owner'] = array(
			'privyId' => $this->cfg->esign_uploader_name,
			'enterpriseToken' => $this->cfg->esign_uploader_token,
		);
		$data['document'] = array(
			'document_name' => $file_name,
			'document_file' => base64_encode(file_get_contents($file_location)),
			'notify_user' => 0,
			'sign_process' => 1,
		);

		$recipients = array();
		$custom_signature_placement = true;
		foreach ($user_data as $k => $v)
		{
			$custom_signature_placement = $custom_signature_placement && $v['data']['isVisualSign'] != 'NO';
			if (!$recipients[$v['user_id']]['data']) $recipients[$v['user_id']]['data'] = array(
				'detail' => true,
				'user_type' => 0,
				'autosign' => $v['autosign'],
				'id_user' => $v['user_id'],
				'signer_type' => 'Signer',
				'detail' => 1,
				// 'enterpriseToken' => $this->cfg->esign_uploader_token,
			);
			$v['data']['coordinateX'] = $v['data']['coordinateX'] ? ($v['data']['coordinateX'] * 90) / 72 : null;
			if (!$v['data']['coordinateY']) {
				$v['data']['coordinateY'] = null;
			} else if ($v['data']['coordinateY'] < 150) {
				$v['data']['coordinateY'] = intval($v['data']['coordinateY'] * 76 / 72);
			} else {
				$v['data']['coordinateY'] = intval($v['data']['coordinateY'] * 90 / 72);
			}
			$recipients[$v['user_id']]['data']['sign_positions'][] = array(
				'drag_n_drop' => false,
				'posX' => $v['data']['coordinateX'],
				'posY' => $v['data']['coordinateY'],
				'signPage' => $v['data']['page'],
			);
			if ($v['qr_position']) $data['document']['qr_position'] = $v['qr_position'];
		}
		$data['custom_signature_placement'] = $custom_signature_placement;
		$data['visibility'] = $custom_signature_placement;
		$data['recipients'] = array_column($recipients, 'data');

		$curl = curl_init();

		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/web/api/v2/doc-signing';
		$this->curl_options[CURLOPT_HTTPHEADER] = array_merge(
			array(
				'Content-Type: application/json',
				'Authorization: Bearer ' . $_SESSION['esign']['token'],
				'Accept: application/json'
			),
			$this->_generate_dynamic_headers($this->curl_options[CURLOPT_CUSTOMREQUEST], $data)
		);
		$this->curl_options[CURLOPT_POSTFIELDS] = json_encode($data);

		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

		if ($response === false) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);

		if ($httpCode !== 201) return
			array(
				'status'=>'error',
				// 'debug0' => print_r($this->curl_options, true),
				'debug' => $response,
				'msg'=> is_string($ret->error->errors[0]) ? $ret->error->errors[0] : $ret->error->errors[0]->param.': '.implode($ret->error->errors[0]->messages, ', '),
			);

		curl_close($curl);

		$ids = array();
		foreach ($user_data as $k => $v)
		{
			$lower_id = strtolower($v['user_id']);
			$ids[] = array(
				'user_id' => $v['user_id'],
				'file_id' => $ret->data->reference_number.'|'.$ret->data->document_token,
				'sign_url' => $ret->data->signing_url ?: $ret->data->signing_urls->$lower_id,
			);
		}

		return array(
			'status'=>'ok',
			'msg'=> $ret->message,
			'upload_id' => $ret->data->reference_number.'|'.$ret->data->document_token,
			'user_file_map'=> $ids,
			//'debug' => $response,
			'data' => $ret,
			'response' => $response,
		);
	}

	public function send_otp_multi($file_ids)
	{
		$esign_name = $file_ids['esign_name'];
		unset($file_ids['esign_name']);
		$reference_numbers = array();
		foreach ($file_ids as $k => $v)
		{
			$reference_numbers[] = explode('|', $v)[0];
		}
		$data = array();
		$data['channel_id'] = $this->cfg->esign_channel_id;
		$data['signer_user_id'] = $esign_name;
		$data['reference_numbers'] = $reference_numbers;

		$curl = curl_init();
		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/web/api/v2/doc-signing/otp/request';
		$this->curl_options[CURLOPT_HTTPHEADER] = array_merge(
			array(
				'Content-Type: application/json',
				'Authorization: Bearer ' . $_SESSION['esign']['token'],
				'Accept: application/json'
			),
			$this->_generate_dynamic_headers($this->curl_options[CURLOPT_CUSTOMREQUEST], $data)
		);
		$this->curl_options[CURLOPT_POSTFIELDS] = json_encode($data);
		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

		if ($response === false) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);

		// ! UNDONE FEATURES
		// TODO FINISH THIS FEATURES
		$httpCode = 400;
		if ($httpCode !== 201) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'debug' => $response,
				'msg'=> $ret->resultDesc
			);

		curl_close($curl);
		return array(
			'status'=>'ok',
			'token' => $ret->data->token,
			'id' =>$ret->data->orderIdBulk,
			// 'debug' => $response,
			'data' => $ret,
		);
	}

	public function check_file_status($file_id)
	{
		$file_id = explode('|', $file_id);
		$data = array();
		$data['channel_id'] = $this->cfg->esign_channel_id;
		$data['reference_number'] = $file_id[0];
		$data['document_token'] = $file_id[1];

		$str = json_encode($data);

		$curl = curl_init();
		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/web/api/v2/doc-signing/history';
		$this->curl_options[CURLOPT_HTTPHEADER] = array_merge(
			array(
				'Content-Type: application/json',
				'Authorization: Bearer ' . $_SESSION['esign']['token'],
				'Accept: application/json'
			),
			$this->_generate_dynamic_headers($this->curl_options[CURLOPT_CUSTOMREQUEST], $data)
		);
		$this->curl_options[CURLOPT_POSTFIELDS] = json_encode($data);
		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

		if ($response === false) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);

		if ($httpCode !== 201) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'debug' => $response,
				'msg'=> $ret->message
			);

		curl_close($curl);
		return array(
			'status'=>'ok',
			'id' => $ret->data->document[0]->reference_number.'|'.$ret->data->document[0]->document_token,
			'data' => $ret->data->document[0],
		);
	}

	public function download($file_id, $mode = 'view')
	{
		$file_id = explode('|', $file_id);
		$data = array();
		$data['channel_id'] = $this->cfg->esign_channel_id;
		$data['reference_number'] = $file_id[0];
		$data['document_token'] = $file_id[1];

		$str = json_encode($data);

		$curl = curl_init();
		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/web/api/v2/doc-signing/status';
		$this->curl_options[CURLOPT_HTTPHEADER] = array_merge(
			array(
				'Content-Type: application/json',
				'Authorization: Bearer ' . $_SESSION['esign']['token'],
				'Accept: application/json'
			),
			$this->_generate_dynamic_headers($this->curl_options[CURLOPT_CUSTOMREQUEST], $data)
		);
		$this->curl_options[CURLOPT_POSTFIELDS] = json_encode($data);
		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

		if ($response === false) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);
		if ($httpCode !== 201) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'debug' => $response,
				'msg'=> $ret->message
			);

		curl_close($curl);

		$ret->data->base64Document = explode(',', $ret->data->signed_document)[1];
		if($mode=='return')
		{
			return array(
				'status'=>'ok',
				'msg' => $ret->message,
				// 'debug' => $response,
				'data' => $ret
			);
		}
		else
		{
			header("Content-type:application/pdf");
			echo base64_decode($ret->data->base64Document);exit;
		}
	}

}
