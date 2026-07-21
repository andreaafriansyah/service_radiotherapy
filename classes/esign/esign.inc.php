<?
/**
Class untuk E Sign
@author luki@terakorp.com

Contoh Penggunaan: new esign('peruri', json_decode($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='esign_configs'")) );
Tidak perlu di init() lagi ...
hasil jwt dll disimpan di session 'esign'

Semua fungsi return nya array dengan minimal 1 variable: status: ok/error kecuali fungsi download()

Urutan:
1. Upload Dokumen, signer bisa multi
2. Setting kordinat dokumen, harus satu persatu dokumen sesuai signer result "user_file_map" dari upload()
3. Send OTP

**/

class esign 
{
	var $driver;
	var $cfg;

	//cfg adalah json_decode dari configs_rs confname=esign_configs
	public function esign($driver = 'peruri', $cfg) 
	{
		//load driver
		$filedriver = dirname(__FILE__) . '/' . basename($driver) .".inc.php";
		if (!file_exists($filedriver))  die('Driver not exist : ' . $filedriver);
		require_once($filedriver);
		$this->driver = new $driver;
		$this->cfg = $cfg;
		$this->init();
	}

	//untuk manual init, set session dan return 'status' ok/error dan 'data' token
	public function init()
	{
		return $this->driver->init($this->cfg);
	}


	/* ===============================================
	upload file ke provider (lokasi file sudah ada di server), bisa beberapa signer/user sekaligus
	Param:
	$files_user adalah array dari username/userid sesuai provider, misal: array('a@abc.com','z@xyz.com')

	contoh return :

	Array
	(
	    [status] => ok
	    [msg] => Success
	    [user_file_map] => Array
	        (
	            [0] => Array
	                (
	                    [user_id] => emailtest@yopmail.com
	                    [file_id] => 24304
	                )
	            [1] => Array
	                (
	                    [user_id] => emailtest@yopmail.com
	                    [file_id] => 24305
	                )
	        )
	    [data] => stdClass Object
	        (
	            [resultCode] => 0
	            [resultDesc] => Success
	            [orderIdParallel] => 496
	            [data] => Array
	                (
	                    [0] => stdClass Object
	                        (
	                            [orderId] => 24304
	                        )
	                    [1] => stdClass Object
	                        (
	                            [orderId] => 24305
	                        )
	                )
	        )
	)

	*/
	public function upload($file_name, $file_location, $files_user=array())
	{
		//check file
		if (!file_exists($file_location)) return 
		array(
			'status'=>'error',
			'msg'=> 'File not exists: ' . $file_location
		);

		//hanya bisa pdf
		if (strtolower(substr($file_name,-3)) != 'pdf') return 
		array(
			'status'=>'error',
			'msg'=> 'File type must pdf: ' . $file_name
		);

		return $this->driver->upload($file_name, $file_location, $files_user);
	}

	/**
	 * upload sekaligus setting kordinat untuk beberapa user/signer
	 * $user_data=array(
	 * 	array('user_id'=>'idusernya','data'=>array('x'=>1,'y'=>1)), 
	 *  array('user_id'=>'idusernya2','data'=>array('x'=>2,'y'=>2))
	 * )
	 * 
	*/
	// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] START
	public function upload_and_set($file_name, $file_location, $user_data=array(), $doc_process = 0, $e_meterai = null)
	{
		//check file
		if (!file_exists($file_location)) return
		array(
			'status'=>'error',
			'msg'=> 'File not exists: ' . $file_location
		);

		//hanya bisa pdf
		if (strtolower(substr($file_name,-3)) != 'pdf') return
		array(
			'status'=>'error',
			'msg'=> 'File type must pdf: ' . $file_name
		);

		return $this->driver->upload_and_set($file_name, $file_location, $user_data, $doc_process, $e_meterai);
	}
	// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] END

	//set coordinate etc
	public function setting($file_id)
	{
		return $this->driver->setting($file_id);
	}

	//untuk check file yg di sign oleh beberapa orang
	public function check_file_status($file_id)
	{
		return $this->driver->check_file_status($file_id);
	}

	public function send_otp_multi($file_ids = array())
	{
		return $this->driver->send_otp_multi($file_ids);
	}

	public function sign($file_id, $otp, $token=null)
	{
		return $this->driver->sign($file_id, $otp, $token);
	}

	public function download($file_id)
	{
		return $this->driver->download($file_id, 'view');
	}

	public function download_and_write($file_id, $filename)
	{
		$result = $this->driver->download($file_id, 'return');

        if($result['status']=='ok')
        {
            $fileContent = base64_decode($result['data']->data->base64Document);

            $dir = "esign/signed/";
						if (strpos($_SERVER['REQUEST_URI'], 'pelatihan') !== false) $dir = "pelatihan/".$dir;
            $filePath = $dir.$filename;

            if (file_put_contents($filePath, $fileContent)) {
            	$result['msg'] = "PDF file has been saved.";
            	$result['filepath'] = $filePath;
            } else {
            	$result['status'] = 'error';
            	$result['msg'] .= " Failed to save the PDF file.";
            }
        }

        return $result;
	}

	public function check_user($user_id)
	{
		return $this->driver->check_user($user_id);
	}

	/**
	{
        "name": "Rahmalia Dini Putranti", ***
        "phone": "0811194207",
        "user_id": "{{email}}", ***
        "password": "Peruri@123",
        "type": "INDIVIDUAL",
        "ktp": "1261089786980005",
        "ktpPhoto": "(base64 ktp photo)",
        "npwp": "",
        "npwpPhoto": "",
        "selfPhoto": "",
        "address": "Jalan",
        "city": "Kota",
        "province": "Prov",
        "gender": "M",
        "placeOfBirth": "Tegal",
        "dateOfBirth": "18/02/1976",
        "orgUnit": "DIVISI GOVERNMENT SERVICE",
        "workUnit": "PT ABCXYZ",
        "position": "Manager Billing Compliance Invoicing",
        "systemId": "{{systemId}}"
	}
	*/
	public function register_user($user_data)
	{
		return $this->driver->register_user($user_data);
	}

	public function generate_onboarding_link($user_id)
	{
		return $this->driver->generate_onboarding_link($user_id);
	}

	public function _generate_dynamic_headers($http_verb, $request)
	{
		return $this->driver->_generate_dynamic_headers($http_verb, $request);
	}

	//==============global static functions

}
