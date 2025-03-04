<?php
/**
driver untuk E Sign: PERURI
@author luki@terakorp.com

**/
class peruri
{
	var $curl_options;

	public function peruri()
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
	}


	/***************
	 * Contoh reply:
		Array
		(
		    [status] => ok
		    [data] => Array
		        (
		            [token] => eyJraWQiOiJzc29zIiwiYWxnIjoiUlMyNTYifQ.eyJzdWIiOiJBZG1pbmlzdHJhdG9yIiwiYXVkIjoicGVydXJpIiwibmJmIjoxNzMyMTUxODQ0LCJpc3MiOiJwZXJ1cmkiLCJleHAiOjE3MzIyMzgyNDQsImlhdCI6MTczMjE1MTg0NH0.iu-vtE07Nh4tYdIa31-Iaz3xv_LKVFhb8nodhFdOgLO9-6i9vP-NhhMSnTz1p4d_Y_9KHj6utTAgRDDoyRtxv9vm7ENKSyvcCNjR9Ji-lomNisY6avB6ZRPeCZki2JD9sOSaW_djiDa7iNHrR_eb5HYQjnxbezr-hp-yySfvl6hGHAFGDgYcH_9vpbZYLAAV8pLlqZFSqkNtAuWzBoPhpEzCBd_THWKSzPiXACDAwKebnTWpcGBRmMGJp7mPSkhZMCi7H-EdlbO_5qYxk17JV61tTYS7WiXVZtdPKP1dNbovgMO75OcqvFUt6QWoPblsZmG_uap8KhQTo8gOsJ5Kxw
		            [expire_date] => 2024-11-22 08:17:24
		            [config] => stdClass Object
		                (
		                    [esign_reason] => on behalf of Sentra Medika Hospital Group.
		                    [esign_upload_url] => 
		                    [esign_channel_id] => RS-SENTRA-MEDIKA
		                    [esign_secret] => 2b8bfda6-ce9d-4f7a-b9e7-f7b3ddf40a08
		                    [esign_api_url] => https://apgdev.peruri.co.id:19044/gateway
		                    [esign_teratools_base_url] => http://192.168.0.11:5055
		                    [esign_uploader_email] => emailtest@yopmail.com
		                )
		        )
		)
	*/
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
				    'x-Gateway-APIKey: ' . $cfg->esign_secret,
				    'Authorization: Bearer ' . $_SESSION['esign']['token'],
				    'Content-Type: application/json'
				);

				return array(
					'status'=>'ok',
					'data' => $_SESSION['esign']
				);
			}
		}		

		$curl = curl_init();

		$this->curl_options[CURLOPT_URL] = $cfg->esign_api_url . '/jwtSandbox/1.0/getJsonWebToken/v1';
		$this->curl_options[CURLOPT_HTTPHEADER] = array(
		    'x-Gateway-APIKey: ' . $cfg->esign_secret,
		    'Content-Type: application/json'
		);
		$this->curl_options[CURLOPT_POSTFIELDS] = '{
		    "param": {
		        "systemId": "'.$cfg->esign_channel_id.'"
		    }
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
		    'x-Gateway-APIKey: ' . $cfg->esign_secret,
		    'Authorization: Bearer ' . $ret->data->jwt,
		    'Content-Type: application/json'
		);
		//save token
		$_SESSION['esign'] = array(
			'token' => $ret->data->jwt,
			'expire_date' => $ret->data->expiredDate,
			'config' => $cfg,
			//'data' => print_r($response,true),
			//'data2' => print_r($ret,true),
		);

		return array(
			'status'=>'ok',
			'data' => $_SESSION['esign']
		);
	}


	public function check_user($user_id)
	{
		$curl = curl_init();

		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/digitalSignatureFullJwtSandbox/1.0/checkCertificate/v1';
		$this->curl_options[CURLOPT_POSTFIELDS] = '{
		    "param": {
		        "systemId": "'.$this->cfg->esign_channel_id.'",
		        "email": "'.$user_id.'"
		    }
		}';
		
		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		if ($response === false) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);
		if ($ret->resultCode != '0') return 
			array(
				'status'=>'error',
				'debug' => print_r($this->curl_options, true),
				'msg'=> $ret
			);

		curl_close($curl);		
		return array(
			'status'=>'ok',
			'debug' => $response,
			'data' => $ret
		);
	}

	public function upload($file_name, $file_location, $files_user=array())
	{
		$data = array();
		$data['param']['systemId'] = $this->cfg->esign_channel_id;
		$signer = array();
		foreach ($files_user as $k => $v) 
		{
			$signer[] = array('email' => $v);
		}

		$data['param']['uploader'] = $this->cfg->esign_uploader_email;
		$data['param']['payload'] = array(
			'fileName' => $file_name,
			'base64Document' => base64_encode(file_get_contents($file_location)),
			'signer' => $signer
		);

		$str = json_encode($data);
		//echo "<pre>";echo $str;exit;

		$curl = curl_init();

		//peruri menggunakan API send doc paralel
		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/digitalSignatureFullJwtSandbox/1.0/sendDocumentParallel/v1';
		$this->curl_options[CURLOPT_POSTFIELDS] = $str;
		
		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		if ($response === false) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);
		if ($ret->resultCode != '0') return 
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'debug' => $response,
				'msg'=> $ret->resultDesc
			);

		curl_close($curl);		
		//assign tiap user ke id doc
		$file_id_map[] = array();
		foreach ($files_user as $k => $v) 
		{
			$file_id_map[$k] = array('user_id' => $v, 'file_id' => $ret->data[$k]->orderId);
		}
		return array(
			'status'=>'ok',
			'msg'=> $ret->resultDesc,
			'upload_id' => $ret->orderIdParallel,
			'user_file_map'=> $file_id_map,
			//'debug' => $response,
			'data' => $ret
		);	
	}


	public function upload_and_set($file_name, $file_location, $user_data=array())
	{
		$data = array();
		$data['param']['systemId'] = $this->cfg->esign_channel_id;

		if (count($user_data) == 1) // bisa sekaligus upload&setting
		{
			$data['param']['email'] = $user_data[0]['user_id'];
			$data['param']['orderType'] = "INDIVIDUAL";
			$data['param']['payload'] = array(
				'fileName' => $file_name,
				'base64Document' => base64_encode(file_get_contents($file_location)),
				'signer' => array($user_data[0]['data'])
			);		

			$str = json_encode($data);
			//echo "<pre>";echo $str;exit;

			$curl = curl_init();

			//peruri menggunakan API send document individual
			$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/digitalSignatureFullJwtSandbox/1.0/sendDocument/v1';
			$this->curl_options[CURLOPT_POSTFIELDS] = $str;
			
			curl_setopt_array($curl, $this->curl_options);

			$response = curl_exec($curl);
			if ($response === false) return
				array(
					'status'=>'error',
					//'debug' => print_r($this->curl_options, true),
					'msg'=> curl_error($curl)
				);

			$ret = json_decode($response);
			if ($ret->resultCode != '0') return 
				array(
					'status'=>'error',
					'debug0' => print_r($this->curl_options, true),
					'debug' => $response,
					'msg'=> $ret->resultDesc
				);

			curl_close($curl);		

			return array(
				'status'=>'ok',
				'msg'=> $ret->resultDesc,
				'upload_id' => $ret->data->orderId,
				'user_file_map'=> array(array('user_id' => $data['param']['email'], 'file_id' => $ret->data->orderId)),
				//'debug' => $response,
				'data' => $ret
			);	

		}
		else //peruri ngga bisa, harus 1 per 1
		{
			$signer = array();
			$signer_arr = array();
			foreach ($user_data as $k => $v) 
			{
				$signer[] = $v['user_id'];
				$signer_arr[] = $v['data'];
			}			
			//upload dulu
			$ret = $this->upload($file_name, $file_location, $signer);
			//baru setting 1 per satu
			if ($ret['status'] == 'ok')
			{
				foreach ($ret['user_file_map'] as $k=>$v)
				{
					$ret_set = $this->setting($v['file_id'], $signer_arr[$k]);
					$ret['status'] = $ret_set['status'];
					$ret['user_file_map'][$k]['response'] = $ret_set;
					if ($ret['status'] != 'ok') break;
				}
				//todo: kalau salah satu setting error, gimana ya?
			}
			return $ret;
		}
	}

	//pengajuan / Send OTP
	public function send_otp_multi($file_ids)
	{
		$ids = array();		
		foreach ($file_ids as $k => $v) 
		{
			$ids[] = array('orderId' => $v);
		}
		$data = array();
		$data['param']['data'] = $ids;
		$data['param']['sendEmail'] = "1";
		$data['param']['sendWhatsApp'] = "1";
		$data['param']['sendSms'] = "0";
		$data['param']['flagOTAC'] = "0";
		$str = json_encode($data);

		$curl = curl_init();
		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/digitalSignatureFullJwtSandbox/1.0/sendOtpBulk/v1';
		$this->curl_options[CURLOPT_POSTFIELDS] = $str;	
		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		if ($response === false) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);
		if ($ret->resultCode != '0') return 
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
			'debug' => $response,
			'data' => $ret
		);				
	}


	//set coordinate etc
	public function setting($file_id, $data_setting = array())
	{
		if (count($data_setting) < 1) //dummy
		{
			$data_setting = array(
			"isVisualSign" => "YES",
			"lowerLeftX" => "46",
			"lowerLeftY" => "45",
			"upperRightX" => "529",
			"upperRightY" => "116",
			"page" => "1",
			"certificateLevel" => "NOT_CERTIFIED",
			"varLocation" => "Jakarta",
			"varReason"=> "Signed"
			);
		}
		$data = array();
		$data['requestSetSignature']['orderId'] = $file_id;
		$data['requestSetSignature']['signer'] = $data_setting;

		$str = json_encode($data);		

		$curl = curl_init();
		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/digitalSignatureFullJwtSandbox/1.0/setSignature/v1';
		$this->curl_options[CURLOPT_POSTFIELDS] = $str;	
		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		if ($response === false) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);
		if ($ret->resultCode != '0') return 
			array(
				'status'=>'error',
				'debug2' => print_r($this->curl_options, true),
				'debug' => $response,
				'msg'=> $ret->resultDesc
			);

		curl_close($curl);		
		return array(
			'status'=>'ok',
			'token' => $ret->data->token,
			'id' =>$ret->data->orderIdBulk,
			'debug' => $response,
			'data' => $ret
		);		
	}

	//menggunakan metode API Bulk
	public function sign($file_id, $otp, $token)
	{
		$data = array();
		$data['requestSigning']['orderIdBulk'] = $file_id;
		$data['requestSigning']['otpCodeBulk'] = $otp;
		$data['requestSigning']['tokenBulk'] = $token;

		$str = json_encode($data);

		$curl = curl_init();
		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/digitalSignatureFullJwtSandbox/1.0/signingBulk/v2';
		$this->curl_options[CURLOPT_POSTFIELDS] = $str;	
		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		if ($response === false) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		curl_close($curl);

		$ret = json_decode($response);

		$return_status = 'ok';
		if (($ret->resultCode != '0') && ($ret->resultCode !='4051'))  $return_status = 'error'; //4051: bisa jadi sebagian saja yg error
		
		$files = array();
		if (is_array($ret->data->orderIdSuccess))
		{
			foreach ($ret->data->orderIdSuccess as $k=>$v)
			{
				$files[] = array(
					'status' => 'ok',
					'msg' => $v->resultDesc,
					'file_id' => $v->orderId,
					'user_id' => $v->email,
					'file_name' => $v->fileName
				);
			}				
		}
		//file yang error
		if (is_array($ret->data->orderIdFailed))
		{
			foreach ($ret->data->orderIdFailed as $k=>$v)
			{
				$files[] = array(
					'status' => 'error',
					'msg' => $v->resultDesc,
					'file_id' => $v->orderId,
					'user_id' => $v->email,
					'other_id' => $v->systemId
				);
			}							
		}
	
		return array(
			'status'=> $return_status,
			'files' =>$files,
			'debug' => $response,
			'data' => $ret,
			'msg'=> $ret->resultDesc
		);		
	}

	public function check_file_status($file_id)
	{
		$data = array();
		$data['param']['orderId'] = $file_id;

		$str = json_encode($data);

		$curl = curl_init();
		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/digitalSignatureFullJwtSandbox/1.0/checkDocumentStatus/v1';
		$this->curl_options[CURLOPT_POSTFIELDS] = $str;	
		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		if ($response === false) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);
		if ($ret->resultCode != '0') return 
			array(
				'status'=>'error',
				//'debug2' => print_r($this->curl_options, true),
				'debug' => $response,
				'msg'=> $ret->resultDesc
			);

		curl_close($curl);		
		return array(
			'status'=>'ok',
			'msg' => $ret->resultDesc,
			//'debug' => $response,
			'data' => $ret
		);		
	}

	public function download($file_id, $mode = 'view')
	{
		$data = array();
		$data['param']['orderId'] = $file_id;

		$str = json_encode($data);

		$curl = curl_init();
		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/digitalSignatureFullJwtSandbox/1.0/downloadDocument/v1';
		$this->curl_options[CURLOPT_POSTFIELDS] = $str;	
		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		if ($response === false) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);
		if ($ret->resultCode != '0') return 
			array(
				'status'=>'error',
				'debug2' => print_r($this->curl_options, true),
				'debug' => $response,
				'msg'=> $ret->resultDesc
			);

		curl_close($curl);

		if($mode=='return')
		{
			return array(
				'status'=>'ok',
				'msg' => $ret->resultDesc,
				'debug' => $response,
				'data' => $ret
			);
		}
		else
		{
			header("Content-type:application/pdf");
			echo base64_decode($ret->data->base64Document);exit;
		}
	}

	public function register_user($user_data)
	{
		$str = json_encode($user_data);

		$curl = curl_init();
		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/digitalSignatureFullJwtSandbox/1.0/registration/v1';
		$this->curl_options[CURLOPT_POSTFIELDS] = $str;	
		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		if ($response === false) return
			array(
				'status'=>'error',
				//'debug' => print_r($this->curl_options, true),
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);
		if ($ret->resultCode != '0') return 
			array(
				'status'=>'error',
				//'debug2' => print_r($this->curl_options, true),
				'debug' => $response,
				'msg'=> $ret->resultDesc
			);

		curl_close($curl);		
		return array(
			'status'=>'ok',
			'msg' => $ret->resultDesc,
			//'debug' => $response,
			'data' => $ret
		);		
	}

	public function generate_onboarding_link($user_id)
	{
		$curl = curl_init();

		$this->curl_options[CURLOPT_URL] = $this->cfg->esign_api_url . '/digitalSignatureOnboarding/1.0/generateOnboardingLink/v1';
		$this->curl_options[CURLOPT_POSTFIELDS] = '{
		    "param": {
		        "systemId": "'.$this->cfg->esign_channel_id.'",
		        "email": "'.$user_id.'",
				"sendEmail": 1
		    }
		}';
		
		curl_setopt_array($curl, $this->curl_options);

		$response = curl_exec($curl);
		if ($response === false) return
			array(
				'status'=>'error',
				'msg'=> curl_error($curl)
			);

		$ret = json_decode($response);
		if ($ret->resultCode != '0') return 
			array(
				'status'=>'error',
				'debug' => print_r($this->curl_options, true),
				'msg'=> $ret
			);

		curl_close($curl);		
		return array(
			'status'=>'ok',
			'debug' => $response,
			'data' => $ret
		);
	}
}