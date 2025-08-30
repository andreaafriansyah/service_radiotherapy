<?php
/**
 * @author teguh
 * @modul Vclaim 2.0
 * @copyright 2021
 */
 
loadClass('dateparse');
class vclaim extends webservice
{
	var $uid      = ''; 
  var $url      = ''; 
  var $secret   = '';
  var $user_key = '';
  
	//parameter 'base' is a caller class that extends base class
	function vclaim(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("vclaim: base class not loaded");

    //run parent's constructor
    $this->modules();
    
    $this->sub_set_config($base);

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    //else htmldie("vclaim: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

  /** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk terlalu banyak
  */
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $this->sub_set_config($base);
      
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_main($base);
  }/*}}}*/
  
  function sub_set_config($base) {
  	//B: new_config_file (tambah kondisi ke $conf di setiap pengambilan data nya)
  	/*
  	$this->uid    = ($this->uid == '') ? $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='user_bpjs'") : $this->uid;
    $this->url    = ($this->url == '') ? $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'") : $this->url;
    $this->secret = ($this->secret == '') ? $base->dbgetOne("SELECT data FROM configs_rs WHERE confname='pass_bpjs'") : $this->secret;
    $this->user_key = ($this->user_key == '') ? $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='user_key_bpjs'") : $this->user_key;
    */

  	$get_config_file = $this->get_config_file($base); // function di modules
  	$conf = $get_config_file['data'];

    $this->uid    = ($this->uid == '') ? ($conf['user_bpjs'] != '' ? $conf['user_bpjs'] : $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='user_bpjs'")) : $this->uid;
    $this->url    = ($this->url == '') ? ($conf['link_bpjs'] != '' ? $conf['link_bpjs'] : $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'")) : $this->url;
    $this->secret = ($this->secret == '') ? ($conf['pass_bpjs'] != '' ? $conf['pass_bpjs'] : $base->dbgetOne("SELECT data FROM configs_rs WHERE confname='pass_bpjs'")) : $this->secret;
    $this->user_key = ($this->user_key == '') ? ($conf['user_key_bpjs'] != '' ? $conf['user_key_bpjs'] : $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='user_key_bpjs'")) : $this->user_key;

    //E: new_config_file

  }
  
  function _decripsi_respon_bpjs($uid, $pas, $data, $times)
  {
    $session = curl_init('http://localhost:8301');
    $key = $uid . $pas . $times;
    $datakirim = array(
      'key' => $key,
      'text' => $data,
    );
    $arrheader = array(
      'Accept: application/xml'
    );
    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($session, CURLOPT_POST, 1);
    curl_setopt($session, CURLOPT_POSTFIELDS, json_encode($datakirim));
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($session);
    // myprint_r(json_decode($response,true));
    return json_decode($response, true);
  }

  function _send_request_post($url, $hashsignature, $uid, $timestmp, $data)
  {
    // Genarate SEP
    $session = curl_init($url);
    $arrheader = array(
        'X-cons-id: ' . $uid,
        'X-timestamp: ' . $timestmp,
        'X-signature: ' . $hashsignature,
        'user_key: ' . $this->user_key,
        'Accept: application/xml',
        'Content-Type: Application/x-www-form-urlencoded',
        'Content-length: ' . strlen($data)
    );
    // myprint_r($arrheader);
    // myprint_r($data);
    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($session, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($session, CURLOPT_POST, 1);
    curl_setopt($session, CURLOPT_POSTFIELDS, $data);
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($session);
    $response = json_decode($response, true);
    // myprint_r($response);
    if ($response['metaData']['code'] == '200')
    {
      if($response['response'] != '') {
        $response['response'] = $this->_decripsi_respon_bpjs($uid, $this->secret, $response['response'], $timestmp);
        if ($response['response'] == '')
        {
          die('encryp gagal');
        }
      }
    }

    // myprint_r($response);
    //die();
    return $response;
  }

  function _send_request_put($url, $hashsignature, $uid, $timestmp, $data)
  {
    $session = curl_init($url);
    $arrheader = array(
      'X-cons-id: ' . $uid,
      'X-timestamp: ' . $timestmp,
      'X-signature: ' . $hashsignature,
      'user_key: ' . $this->user_key,
      'Accept: application/xml',
      'Content-Type: Application/x-www-form-urlencoded',
      'Content-length: ' . strlen($data)
    );
    
    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($session, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($session, CURLOPT_POST, 1);
    curl_setopt($session, CURLOPT_POSTFIELDS, $data);
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($session);
    
    $response = json_decode($response, true);

    return $response;
  }
  
	function _send_request_get($url, $hashsignature, $uid, $timestmp){
		$session = curl_init($url);
		$arrheader =  array(
			'X-cons-id: '.$uid,
			'X-timestamp: '.$timestmp,
			'X-signature: '.$hashsignature,
      'user_key: ' . $this->user_key,
			'Accept: application/xml'
		);
		
		curl_setopt($session, CURLOPT_VERBOSE, 0);
		curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
		curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
		curl_setopt($session , CURLOPT_CUSTOMREQUEST, "GET");
		curl_setopt($session , CURLOPT_POSTFIELDS,$data);
		curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
		$response = curl_exec($session);
    $response = json_decode($response, true);
    // myprint_r($response);
    if ($response['metaData']['code'] == '200')
    {
      if($response['response'] != '') {
        $response['response'] = $this->_decripsi_respon_bpjs($uid, $this->secret, $response['response'], $timestmp);
        if ($response['response'] == '')
        {
          die('encryp gagal');
        }
      }
    }
    
		return $response;
	}
  
  function _send_request_delete($url, $hashsignature, $uid, $timestmp, $data){
    $session = curl_init($url);
    $arrheader =   array(
      'X-cons-id: '.$uid,
      'X-timestamp: '.$timestmp,
      'X-signature: '.$hashsignature,
      'Content-Type: Application/x-www-form-urlencoded',
      'user_key: '.$this->user_key,
    );

    curl_setopt($session, CURLOPT_VERBOSE, 0);
    curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
    curl_setopt($session , CURLOPT_CUSTOMREQUEST, "DELETE");
    curl_setopt($session , CURLOPT_POSTFIELDS,$data);
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($session);
    $response = json_decode($response,true);

    return $response;
  }
  
  function _send_request_new($url, $hashsignature, $uid, $timestmp, $from_auto = 'f') // autosep_vclaim_new (tambah from_auto)
  {
    $session = curl_init($url);
    $arrheader = array(
      'X-cons-id: ' . $uid,
      'X-timestamp: ' . $timestmp,
      'X-signature: ' . $hashsignature,
      'user_key: ' . $this->user_key,
    );
    
    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($session);
    /*	
    if($this->S['userdata']->pid == 1){
                $this->myprint_r($url);
                $this->myprint_r($arrheader);
                $this->myprint_r($response);
                var_dump($response);
    }
    */
    $response = json_decode($response, true);
    // myprint_r($response);
    if ($response['metaData']['code'] == '200')
    {
      if($response['response'] != '') {
        $response['response'] = $this->_decripsi_respon_bpjs($uid, $this->secret, $response['response'], $timestmp);
        if ($response['response'] == '')
        {
          //B: autosep_vclaim_new
          //die('encryp gagal');
					if($from_auto == 't')
					{
						$response['metaData']['code'] = '-996';
						$response['metaData']['message'] = 'Gagal Decrypt Response';
					}
					else
					{
						die('encryp gagal');
					}
					//E: autosep_vclaim_new
        }
      }
    }
    
    return $response;
  }

  /* untuk cari data kepesertaan bpjs, ketika create pasien baru */
	function sub_get_data_kepesertan($base) {
		$no_kartu = $this->get_var('no_kartu');
		
		$timestmp   = time();
		$uid        = $this->uid;
		$uri        = $this->url;
		
		$completeurl = "$uri/peserta/nokartu/".$no_kartu.'/tglSEP/'.date('Y-m-d');
		$response = $this->_send_request_new($completeurl, $this->HashBPJS($base), $uid, $timestmp);
		
		if (strlen(strstr(json_encode($response),'Server Error'))>0) {
			echo $completeurl;
			echo $response;
		}

		if(!$response){
			die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
		}

		// $response_decode	= json_decode($response, true);
		$response_decode	= $response;
		$codestatus				= $response_decode['metaData']['code'];
		$message        	= $response_decode['metaData']['message'];
		
		if ($codestatus!=200){
			$res['code'] = $codestatus;
			$res['message'] = $message;
			$res['response'] = '';
		} else {
			$data_peserta = $response_decode['response']['peserta'];
			
			$res['code'] = $codestatus;
			$res['message'] = $message;
			
			$res['response']['noKartu']	        = $data_peserta['noKartu'];
			$res['response']['namaPeserta']	    = $data_peserta['nama'];
			$res['response']['nmJenisPeserta']	= $data_peserta['jenisPeserta']['keterangan'];
			$res['response']['nmKelas']	        = $data_peserta['hakKelas']['keterangan'];
			$res['response']['kdKelas']	        = $data_peserta['hakKelas']['kode'];
			$res['response']['nik']	            = $data_peserta['nik'];
			$res['response']['sex']	            = ($data_peserta['sex'] == 'L') ? 'm' : 'f';
			$res['response']['tglcetak']	      = $data_peserta['tglCetakKartu'];
			$res['response']['tglLahir']	      = date('d-m-Y',strtotime(str_replace('00:00:00','',$data_peserta['tglLahir'])));
			$res['response']['tgl_lahir']	      = date('d',strtotime(str_replace('00:00:00','',$data_peserta['tglLahir'])));
			$res['response']['bln_lahir']	      = date('m',strtotime(str_replace('00:00:00','',$data_peserta['tglLahir'])));
			$res['response']['thn_lahir']	      = date('Y',strtotime(str_replace('00:00:00','',$data_peserta['tglLahir'])));
			$res['response']['kdProvider']	    = $data_peserta['provUmum']['kdProvider'];
			$res['response']['nmProvider']	    = $data_peserta['provUmum']['nmProvider'];
			$res['response']['umur_sekarang']	  = $data_peserta['umur']['umurSekarang'];
			$res['response']['statuspeserta']	  = $data_peserta['statusPeserta']['keterangan'];
			$res['response']['tglTAT']	        = $data_peserta['tglTAT'];
			$res['response']['tglTMT']	        = $data_peserta['tglTMT'];
			$res['response']['dinsos']	        = $data_peserta['informasi']['dinsos'];
			$res['response']['noSKTM']	        = $data_peserta['informasi']['noSKTM'];
			$res['response']['prolanisPRB']	    = $data_peserta['informasi']['prolanisPRB'];
			$res['response']['pisa']	          = $data_peserta['pisa'];
		}
		
		$result = json_encode($res);
		
		die($result);
	}
  
	//B : referensi diagnosa bpjs 
	function _cari_diagnosa_bpjs($base,$cari){
		if ($cari !=''){
			$cari = trim($cari);
			$uid          = $this->uid;
			$pass         = $this->secret;
			$timestmp     = time();
			$uri          = $this->url;
			$completeurl	= "$uri"."referensi/diagnosa/".rawurlencode($cari);
			
			$response = $this->_send_request_get($completeurl, $this->HashBPJS($base,$uid,$pass), $uid, $timestmp);
			
			// $decode = json_decode($response, true);
			$decode = $response;
			$icd_data  =  $decode['response'];
			
			return $icd_data;
		}
	}
	
	function sub_bpjs_diagnosa_auto($base){
		$cari = trim($this->get_var('q'));
		if ($cari !=''){
			$icd_data  =  $this->_cari_diagnosa_bpjs($base,$cari);
			
			if (is_array($icd_data)){
				foreach ($icd_data['diagnosa'] as $i => $dataicd ){
					$icd_code = $dataicd['kode'];
					$icd_name = str_replace("'","`",$dataicd['nama']);
					
					echo ($icd_name.'|'.$icd_code."\n");
				}
			}
		}
		
		die();
	}

	function sub_bpjs_diagnosa_search($base){
		$tpl        = $base->_get_tpl("bpjs/bpjs_diagnosa_search.html");
		$cari       = $this->get_var('cari');
		$data       = '';

		if ($cari !=''){
			$icd_data  =  $this->_cari_diagnosa_bpjs($base,$cari);

			if (is_array($icd_data)){
				foreach ($icd_data['diagnosa'] as $i => $dataicd ){
					$icd_name = str_replace("'","`",$dataicd['nama']);
					$pilih    = '<input type="button" class="btn btn-default" name="button" value="Pilih" onclick= "pilih(\''.$dataicd['kode'].'\',\''.$icd_name.'\')"; />';
					$data     .="<tr>
												<td>".$dataicd['kode']."</td>
												<td>".$icd_name."</td>
												<td>".$pilih."</td>
											 </tr>";

				}
			}
		}
		/*
		echo '<pre>';
		print_r($faskes_data);
		echo '</pre>';
		*/

		$tpl->Assign(array(
			'CARI'              => $cari,
			'DATA'              => $data,
		));
		
		$this->tpl =& $tpl;
	}
	//E : referensi diagnosa bpjs
	
	//B : referensi procedure/tindakan bpjs 
	function _cari_procedure_bpjs($base,$cari){
		if ($cari !=''){
			$cari = trim($cari);
			$uid          = $this->uid;
			$pass         = $this->secret;
			$timestmp     = time();
			$uri          = $this->url;
			$completeurl	= "$uri"."referensi/procedure/".rawurlencode($cari);
			
			$response = $this->_send_request_get($completeurl, $this->HashBPJS($base,$uid,$pass), $uid, $timestmp);
			
			// $decode = json_decode($response, true);
			$decode = $response;
			$icd9_data  =  $decode['response'];
			
			return $icd9_data;
		}
	}
  
  function sub_bpjs_procedure_auto($base) /*{{{*/
  {
		$cari = trim($this->get_var('q'));
		if ($cari !=''){
			$icd9_data  =  $this->_cari_procedure_bpjs($base,$cari);
			
			if (is_array($icd9_data)){
				foreach ($icd9_data['procedure'] as $i => $dataicd9 ){
					$icd9_code = $dataicd9['kode'];
					$icd9_name = str_replace("'","`",$dataicd9['nama']);
					
					echo ($icd9_name.'|'.$icd9_code."\n");
				}
			}
		}
		
		die();
  } /*}}}*/
	//E : referensi procedure/tindakan bpjs 
	
	//B : referensi poli bpjs
	function _cari_poli_bpjs($base,$cari) {
		if($cari!='') {
			$cari = trim($cari);
			$uid        = $this->uid;
			$pass       = $this->secret;
			$timestmp   = time();
			$str        = $uid."&".$timestmp;
			$uri        = $this->url;
			$completeurl = "$uri"."referensi/poli/".rawurlencode($cari);

			$response = $this->_send_request_get($completeurl, $this->HashBPJS($base,$uid,$pass), $uid, $timestmp);

			// $decode = json_decode($response, true);
			$decode = $response;
			$poly_data  =  $decode['response'];
			
			return $poly_data;
		}
	}
	
	function sub_bpjs_poli_auto($base) {
		$cari = trim($this->get_var('q'));
		if ($cari !=''){
			$poly_data  =  $this->_cari_poli_bpjs($base,$cari);
			
			if (is_array($poly_data)){
				foreach ($poly_data['poli'] as $i => $datapoly ){
					$kode_poli = $datapoly['kode'];
					$nama_poli = $datapoly['nama'];
					
					echo ($nama_poli.'|'.$kode_poli."\n");
				}
			}
		}
		
		die();
	}

	function sub_bpjs_poly_search($base) {
		$tpl        = $base->_get_tpl("bpjs/bpjs_poly_search.html");
		$cari       = $this->get_var('cari');
		$data       = '';

		if ($cari !=''){
			$poly_data  =  $this->_cari_poli_bpjs($base,$cari);
			
			if (is_array($poly_data)){
				foreach ($poly_data['poli'] as $i => $datapoly ){
					$pilih    = '<input type="button" class="btn btn-default" name="button" value="Pilih" onclick= "pilih(\''.$datapoly['kode'].'\',\''.$datapoly['nama'].'\')"; />';
					$data     .="<tr>
												<td>".$datapoly['kode']."</td>
												<td>".$datapoly['nama']."</td>
												<td>".$pilih."</td>
											 </tr>";
				}
			}
		}

		$tpl->Assign(array(
			'CARI'              => $cari,
			'DATA'              => $data,
		));
		
		$this->tpl =& $tpl;
	}
	//E : referensi poli bpjs
	
	//B : referensi poli faskes
	function _cari_faskes($base,$kode_faskes,$asal_faskes = 1, $bycode = true) {
		$res = array();
		if($kode_faskes != '') {
			if($bycode) { //cari by kode faskes [defaul]
				$kode_faskes = str_pad($kode_faskes,8,0,STR_PAD_LEFT);
			} else { //cari by nama lengkap faskes 
				$kode_faskes = trim($kode_faskes);
			}
			
			// var_dump($kode_faskes);
			$uid        = $this->uid;
			$timestmp   = time();
			$str        = $uid."&".$timestmp;
			$uri        = $this->url;
			$completeurl = "$uri"."referensi/faskes/".rawurlencode($kode_faskes).'/'.$asal_faskes;
			
			$response = $this->_send_request_get($completeurl, $this->HashBPJS($base), $uid, $timestmp);
			// $decode = json_decode($response, true);
      
			$decode = $response;
			
			if($asal_faskes <= 2) {
				if($decode['metaData']['code'] != '200') {
					$asal_faskes ++;
					$res = $this->_cari_faskes($base,$kode_faskes,$asal_faskes,$bycode);
				} else if($decode['metaData']['code'] == '200'){
					// $this->myprint_r($decode);
					$res['asal_faskes'] = $asal_faskes;
					$res['kode_faskes'] = $decode['response']['faskes'][0]['kode'];
					$res['nama_faskes'] = $decode['response']['faskes'][0]['nama'];
					// $this->myprint_r($res);
				}
			}
		}
		return $res;
	}

	function sub_get_faskes_bpjs($base){
		$kode_faskes = $this->get_var('kode_faskes');
		$bycode = ($this->get_var('bycode') == 'f') ? false : true;
		
		if($kode_faskes != '') {
			$data_faskes = $this->_cari_faskes($base,$kode_faskes,1, $bycode);
			
			$res_data_faskes = json_encode($data_faskes);
			
			die ($res_data_faskes);
		}
	}
	
	function sub_faskes_bpjs($base){
		$tpl        = $base->_get_tpl("bpjs/faskes_bpjs.html");
		$cari       = $this->get_var('cari');
		$asalrujukan       = $this->get_var('asalrujukan');
		$data       = '';

		if ($cari !=''){
			$uid        = $this->uid;
			$timestmp   = time();
			$str        = $uid."&".$timestmp;
			$method     = $this->get_var('method');
			$cari       = $this->get_var('cari');
			$uri        = $this->url;


			$completeurl = "$uri"."referensi/faskes/".rawurlencode($cari).'/'.$asalrujukan;

			//echo $completeurl;

			$response = $this->_send_request_get($completeurl, $this->HashBPJS($base), $uid, $timestmp);

			//echo $response;

			// $decode = json_decode($response, true);
			$decode = $response;
			$bpjs_ref  =  $decode['response']['faskes'];

			if (is_array($bpjs_ref))
			{
				foreach ($bpjs_ref as $i => $data_ref )
				{
					$data_ref['nama'] = str_replace("'", "\'", $data_ref['nama']);

					$pilih    = '<input class="btn btn-default" type="button" name="button" value="Pilih" onclick= "pilih(\''.$data_ref['kode'].'\',\''.$data_ref['nama'].'\')"; />';
					$data     .="<tr>
												<td>".$data_ref['kode']."</td>
												<td>".$data_ref['nama']."</td>
												<td>".$pilih."</td>
											 </tr>";
				}
			}
		}

		/*
			echo '<pre>';
			print_r($decode);
			echo '</pre>';
		*/

		$tpl->Assign(array(
			'CARI'              => $cari,
			'DATA'              => $data,
		));

		$this->tpl =& $tpl;
	}
  
	function sub_bpjs_faskes_auto($base) {
		$cari           = trim($this->get_var('q'));
		$asalrujukan    = $this->get_var('asalrujukan');

		if ($cari !='') {
			$uid            = $this->uid;
			$timestmp       = time();
			$str            = $uid."&".$timestmp;
			$uri            = $this->url;
			$completeurl    = "$uri"."referensi/faskes/".rawurlencode($cari).'/'.$asalrujukan;

			$response = $this->_send_request_get($completeurl, $this->HashBPJS($base), $uid, $timestmp);
			
			// $decode     = json_decode($response, true);
			$decode     = $response;
			$bpjs_ref   =  $decode['response']['faskes'];

			if (is_array($bpjs_ref)) {
				foreach ($bpjs_ref as $i => $data_ref ) {
					$faskes_nama = str_replace("'", "`", $data_ref['nama']);
					$faskes_kode = $data_ref['kode'];
					
					echo ($faskes_nama.'|'.$faskes_kode."\n");
				}
			}
		}
		die();
	}
	//E : referensi poli faskes
  
	//B : referensi dokter dpjp
  function get_dokter_dpjp($base, $url, $uid) {
    $timestamp = time();
    $pass = $this->secret;
		$response = $this->_send_request_new($url, $this->HashBPJS($base,$uid,$pass), $uid, $timestamp);
		// $data = json_decode($response, true);
		$data = $response;
 
		$hasil = array();
		if($data['metaData']['code'] == '200') {
			foreach ($data['response']['list'] as $key => $value) {
        array_push($hasil, $value);
      }
		}
		return $hasil;
  }
  
	function sub_bpjs_dpjp_auto($base) {
		$cari = trim($this->get_var('q'));
		if ($cari !=''){
			// start search dokter dpjp
			if(!isset($this->S['bpjs_dpjp']['sql']) || ($this->S['bpjs_dpjp']['jumlah']) <=1 ) {
				$tipe_pelayanan = 1; // 1. Rawat Inap, 2. Rawat Jalan
				$tgl_pelayanan = date('Y-m-d');
				$kode_spesialis = 'ALL';
				
				$uid        = $this->uid;
				$uri        = $this->url;
				$url_get_dokter_dpjp = $uri."referensi/dokter/pelayanan/{$tipe_pelayanan}/tglPelayanan/{$tgl_pelayanan}/Spesialis/{$kode_spesialis}";
				
				$dokter_dpjp = $this->get_dokter_dpjp($base, $url_get_dokter_dpjp, $uid);

				//create SQL dokternya
				$sql_dpjp = "SELECT ''::TEXT AS dok_name, 0  AS dok_id";
				$jml_dpjp = 1;
				if(count($dokter_dpjp) > 0) {
					foreach ($dokter_dpjp as $key => $value) {
						$sql_dpjp .= " UNION SELECT '{$value['nama']}' AS dok_name , {$value['kode']} AS dok_id";
						$jml_dpjp++;
					}
				}
				
				$this->S['bpjs_dpjp']['sql'] = $sql_dpjp;
				$this->S['bpjs_dpjp']['jumlah'] = $jml_dpjp;
			} else {
				$sql_dpjp = $this->S['bpjs_dpjp']['sql'];
			}
			
			$sql = "select * from (
								$sql_dpjp
							) x 
							where 1=1 and x.dok_name ilike '%$cari%'
							order by x.dok_name";
			// $this->myprint_r($sql);
			$rs = $base->dbQuery($sql);
			
			while(!$rs->EOF) {
				echo ($rs->fields['dok_name'].'|'.$rs->fields['dok_id']."\n");
				$rs->moveNext();
			}
			
			// end search dokter dpjp
		}
		die();
	}
	//E : referensi dokter dpjp
  
  //B : referensi diagnosa program PRB
  function _cari_program_prb($base) {
    $uid    = $this->uid;
    $url    = $this->url;
    $secret = $this->secret;
    $timestamp = time();
    $completeurl = $url."referensi/diagnosaprb";
    
    $response = $this->_send_request_get($completeurl, $this->HashBPJS($base, $uid,$secret), $uid, $timestamp);
    
    $hasil = array();
		if($response['metaData']['code'] == '200') {
			foreach ($response['response']['list'] as $key => $value) {
        array_push($hasil, $value);
      }
		}
		return $hasil;
  }
  
	function sub_bpjs_program_prb_auto($base) {
		$cari = trim($this->get_var('q'));
    
		if ($cari !=''){
			// start search dokter dpjp
			if(!isset($this->S['bpjs_program_prb']['sql']) || ($this->S['bpjs_program_prb']['jumlah']) <=1 ) {
				
				$program_prb = $this->_cari_program_prb($base);
        
				//create SQL dokternya
				$sql_program_prb = "SELECT ''::TEXT AS prog_name, '0'::TEXT  AS prog_id";
				$jml_dpjp = 1;
				if(count($program_prb) > 0) {
					foreach ($program_prb as $key => $value) {
						$sql_program_prb .= " UNION SELECT '{$value['nama']}' AS prog_name , '{$value['kode']}'::TEXT AS prog_id";
						$jml_dpjp++;
					}
				}
        
				$this->S['bpjs_program_prb']['sql'] = $sql_program_prb;
				$this->S['bpjs_program_prb']['jumlah'] = $jml_dpjp;
			} else {
				$sql_program_prb = $this->S['bpjs_program_prb']['sql'];
			}
			
			$sql = "select * from (
								$sql_program_prb
							) x 
							where 1=1 and x.prog_name ilike '%$cari%'
							order by x.prog_name";
			// $this->myprint_r($sql);
			$rs = $base->dbQuery($sql);
			
			while(!$rs->EOF) {
				echo ($rs->fields['prog_name'].'|'.$rs->fields['prog_id']."\n");
				$rs->moveNext();
			}
			
			// end search dokter dpjp
		}
		die();
	}
  //E : referensi diagnosa program PRB
  
  //B : referensi obat generik program PRB
  function _cari_obat_prb($base) /*{{{*/
  {
    $cari           = trim($this->get_var('q'));
    $timestmp       = time();
    $uid            = $this->uid;
    $uri            = $this->url;
    $completeurl    = $uri."referensi/obatprb/".rawurlencode($cari);

    $response = $this->_send_request_get($completeurl, $this->HashBPJS($base), $uid, $timestmp);
    
    return $response;
  } /*}}}*/
  
  function sub_bpjs_obat_auto($base) /*{{{*/
  {
		$cari = trim($this->get_var('q'));

		if ($cari !='') {
			
			$decode = $this->_cari_obat_prb($base);
      
			$obat_prb   =  $decode['response']['list'];

			if (is_array($obat_prb)) {
				foreach ($obat_prb as $i => $data_obat ) {
					$obat_nama = str_replace("'", "`", $data_obat['nama']);
					$obat_kode = $data_obat['kode'];
					
					echo ($obat_nama.'|'.$obat_kode."\n");
				}
			}
		}
		die();
  } /*}}}*/
  //E : referensi obat generik program PRB
  
  //B: Modul Pengajuan & Approval Pengajuan SEP
  function sub_pengajuan_sep($base){
    $tpl = $base->_get_tpl("bpjs/pengajuan_sep.html");

    $from = $this->get_var('from');
    $noka = $this->get_var('noka');
    $namapeserta = $this->get_var('namapeserta');
    $nama = ($noka!='' && $namapeserta!='') ? " : $namapeserta [ $noka ] ": '';
    
    $tpl->assign(array(
      'FROM'	      => $from,
      'NOKA'	      => $noka,
      'NAMAPESERTA' => $namapeserta,
      'NAMA'	      => $nama,
      'SEL1'	      => ($this->get_var('jp')==1) ? "selected='selected'" : "",
      'SEL2'	      => ($this->get_var('jp')==2) ? "selected='selected'" : "",
      'PENGAJUAN1'  => ($this->get_var('pengajuan') =='1') ? "selected='selected'" : "",
      'PENGAJUAN2'  => ($this->get_var('pengajuan') =='2') ? "selected='selected'" : "",
      
    ));
    
    $this->tpl =& $tpl;
  }

  function sub_pengajuan_sep_act($base){
    // $base->db->debug =true;
    $nokartu      = $this->get_var('nokartu');

    $from         = $this->get_var('from');
    $tglsep       = $this->get_var('tglsep');
    $jp           = $this->get_var('jp');
    $pengajuan    = $this->get_var('pengajuan');
    $keterangan   = $this->get_var('keterangan');
    $namapeserta  = $this->get_var('namapeserta');

    $uid          = $this->uid;
    $timestmp     = time();
    $user         = trim($this->S['userdata']->real_name);
    
    $data = array (
      'request' => array(
        't_sep'  => array(
          'noKartu'       => $nokartu,
          'tglSep'        => $tglsep,
          'jnsPelayanan'  => $jp,
          'jnsPengajuan'  => $pengajuan,
          'keterangan'    => $keterangan,
          'user'          => $user,
        )
      )
    );
    
    $data     = json_encode($data);
    $uri      = $this->url;
    $url      = $uri."Sep/pengajuanSEP";
    $data     = str_replace('\n','',$data);
    $data     = str_replace('\"','',$data);
  
    $response = $this->_send_request_post($url, $this->HashBPJS($base), $uid, $timestmp, $data);
    // var_dump($response);
    // $pengajuanSEP   = json_decode($response, true);
    $pengajuanSEP   = $response;
    $codestatus     = $pengajuanSEP['metaData']['code'];
    $message        = $pengajuanSEP['metaData']['message'];

    if($codestatus==200){
      $ok = $base->dbQuery("insert into pengajuan_sep 	
                              (nokartu,tgl_sep,jns_pelayanan,jns_pengajuan,keterangan,user_send,create_id)
                            values 
                              ('".$nokartu."','".$tglsep."','".$jp."','$pengajuan','".$keterangan."','".$user."',".$this->S['userdata']->pid.")");

      if($ok){
        $msg = "[$codestatus] $message" ;
        if($from=='sep') {
          die("<script language='javascript'>alert('$msg'); window.opener.close();window.close();</script>");
        } else {
          die("<script language='javascript'>alert('$msg'); window.location.replace('?mod=vclaim&cmd=approval_sep&".MYSID."')</script>");
        }
      }
    }else{
      $msg = "BPJS Response :   \\n [$codestatus] $message";
      if($from=='sep') {
        die("<script language='javascript'>alert('$msg'); window.location.replace('?mod=vclaim_nm&cmd=pengajuan_sep&from=$from&noka=$nokartu&namapeserta=$namapeserta&jp=$jp&".MYSID."')</script>");
      } else {
        die("<script language='javascript'>alert('$msg'); window.location.replace('?mod=vclaim&cmd=pengajuan_sep&".MYSID."')</script>");
      }
    }
  }

  function sub_approval_sep($base){
    // $base->db->debug =true;
    $tpl  = $base->_get_tpl("bpjs/approval_sep.html");
    $tpl->defineDynamicBlock('row');
  
    $start  = $this->get_var('tgl1',date('d-m-Y'));   
    $end  = $this->get_var('tgl2',date('d-m-Y')); 
  
    $rs = $base->dbQuery("SELECT * FROM pengajuan_sep where DATE(tgl_sep) between date('".$start."') AND date('".$end."')");
  
    if($rs->EOF){
      $tpl->Assign(array(
        'row' => '<tr><td colspan=5 align=center>Tidak Ada Data</td></tr>',
      ));        
    }
    $no=1;
    while (!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
        'no'              => $no++,
        'nokartu'         => $rs->fields['nokartu'],
        'tgl_sep'         => date('d M Y',strtotime($rs->fields['tgl_sep'])),
        'jenis_pelayanan' => ($rs->fields['jns_pelayanan']==1)?'Rawat Inap':'Rawat Jalan',
        'jenis_pengajuan' => ($rs->fields['jns_pengajuan']=='1')?'Pengajuan Backdate':'Pengajuan Finger Print',
        'status'          => ($rs->fields['status_approve']=='t')?'<img src="images/mark4.gif">':'<img src="images/mark2.gif" style="cursor:pointer" onclick= popFullScreen("?mod=vclaim_nm&cmd=approval_sep_act&'.MYSID.'&psid='.$rs->fields['psid'].'")>',
        'keterangan'      => $rs->fields['keterangan'],
        ));

      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    
    $tpl->Assign(array(
      'tgl1'  => $start,
      'tgl2'  => $end,
      'SID'   => MYSID,
    ));        

    $this->tpl =& $tpl;
  }

  function sub_approval_sep_act($base){
    $psid    = $this->get_var('psid');
    
    $rs = $base->dbQuery("select * from pengajuan_sep where psid=".$psid); 

    $uid      = $this->uid;
    $timestmp = time();
    $user     = trim($this->S['userdata']->real_name);

    $data = array (
      'request' => array(
        't_sep'  => array(
          'noKartu'       => $rs->fields['nokartu'],
          'tglSep'        => date('Y-m-d',strtotime($rs->fields['tgl_sep'])),
          'jnsPelayanan'  => $rs->fields['jns_pelayanan'],
          'keterangan'    => $rs->fields['keterangan'],
          'user'          => $user,
        )
      )
    );
    
    if($rs->fields['jns_pengajuan'] !='') {
      $data['request']['t_sep']['jnsPengajuan'] = $rs->fields['jns_pengajuan'];
    }

    $data = json_encode($data);
    $uri  = $this->url;
    $url  = "$uri"."Sep/aprovalSEP";
    $data = str_replace('\n','',$data);
    $data = str_replace('\"','',$data);

    $response       = $this->_send_request_post($url, $this->HashBPJS($base), $uid, $timestmp, $data);
    // $approval_sep   = json_decode($response, true);
    $approval_sep   = $response;
    $codestatus     = $approval_sep['metaData']['code'];
    $message        = $approval_sep['metaData']['message'];

    if($codestatus==200){
      $ok = $base->dbQuery("update pengajuan_sep set status_approve='t',approval_date=date(now()), approved_by='".$this->S['userdata']->pid."',user_approved='".$user."' where psid=".$psid);
      die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." '); window.close();window.opener.location.reload();</script>");

    }else{
      die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." '); window.close();</script>");
    }
  }
  //E: Modul Pengajuan & Approval Pengajuan SEP
  
  function sub_cari_pasien($base)
  {
    $tpl = $base->_get_tpl("bpjs/cari_pasien_bpjs_new.html");
    $cari = $this->get_var('cari');
    $pid = $this->get_var('pid');
    $sqlpasien = "SELECT name_real,nat_id_nr FROM person WHERE pid='" . $pid . "'";
    $rs_pasien = $base->dbQuery($sqlpasien);
    $did = $this->get_var('did'); //add cv
    UNSET($this->S['session_bpjs']);
    UNSET($this->S['bpjs_sep_sess']);
    UNSET($this->S['verifikasi_bpjs_sess']);

    if ($this->get_var('tipe') == 1)
    {
      $dranap = '';
      $drajal = 'none';
    }
    else
    {
      $dranap = 'none';
      $drajal = '';
    }

    $host = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs_test_connection'");
    $fp = @fsockopen($host, $i, $errno, $errstr, 10);
    if ($fp)
    {
      $status_server = "BPJS SERVER Connected To " . $host . "\n";
      $colorr = "#093";
      fclose($fp);
      $connected = true;
    }
    else
    {
      $status_server = "BPJS SERVER Disconnected " . $host . "\n";
      $colorr = "#F60";
    }
    flush();

		$tpl->Assign(array(
			'disp_demo'         => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_demo'") == 't' ? '' : 'none',
			'disp_xdemo'         => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_demo'") == 't' ? 'none' : '',
      'DISP_CONNECTED'  => ($connected) ? '' : 'txt-danger',
      'ALLOW_EDIT'      => ($connected) ? '' : 'disabled',
      'CHKMETHOD1'      => ($method == 'Peserta/nokartu') ? 'selected' : '',
			'CHKMETHOD2'      => ($method == 'Peserta/nik') ? 'selected' : '',
			'CHKMETHOD3'      => ($method == 'Rujukan') ? 'selected' : '',
			'CHKMETHOD4'      => ($method == 'Rujukan/RS') ? 'selected' : '',
			'COLORR'          => $colorr,
			'VSTATUSSERVER'   => $status_server,
			'CARI'            => $cari,
			'REGPID'          => $this->get_var('regpid'),
			'PID'             => $this->get_var('pid'),
			'FROM_PRINT'      => $this->get_var('from_print'),
			'VRM'             => $this->get_medical_record_id($this->get_var('pid')),
			'VPASIEN'         => $rs_pasien->fields['name_real'],
			'VKTP'            => $rs_pasien->fields['nat_id_nr'],
			'KDPROV'          => $kdProvider,
			'NMPROV'          => $nmProvider, 
			'VTGLLAHIR'       => $tglLahir,
			'NAMAPESERTA'     => '-',
			'NOKARTU'         => '-',
			'NMJNSPESERTA'    => '-',
			'NMKELAS'         => '-',
			'KDKELAS'         => '-',
			'NIK'             => '',
			'SEX'             => '-',
			'SEX2'            => '-',
			'TLAHIR'          => '-',
			'SEP'             => '-',
			'DISPLAY'         => 'none',
			'DISPLAY2'        => 'none',
			'VDISMAN'         => 'none',
			'VTGLSEP'         => $this->get_var('tgl_sep',date('Y-m-d')),
			'TIPE'            => $this->get_var('tipe'),
			'DRANAP'          => $dranap,
			'DRAJAL'          => $drajal,
			'NORUJUK'         => $nokunjungan,
			'TGLRUJUK'        => $tglrujuk,
			'VDIAG'           => $diagnosa,
			'CATATAN'         => $catatan,
			'VREADRUJ'        => $readonlyruj,
			'VPOLY'           => $cmb,
			'VDIS'            => 'none',
			'DID'             => $did,
			'SID'             => MYSID,

      //B: jknvalidate
      'VDSID'           => $this->get_var('dsid'),
      'VPEID'           => $this->get_var('peid'),
      //E: jknvalidate

    ));

    $this->tpl = & $tpl;
  }

	function cari_rujukan_by_no_kartu($base, $url, $uid, $faskes, $is_direct='f') {
		$timestamp_rujukan = time();
		$data_rujukan = $this->_send_request_new($url, $this->HashBPJS($base), $uid, $timestamp_rujukan);
 		if($is_direct == 't') return $data_rujukan; // Langsung return
		$hasil_rujukan = array();
		if($data_rujukan['metaData']['code'] == '200') {
			$rujukan = $data_rujukan['response']['rujukan'];
			foreach($rujukan as $key => $value) {
				$data = array();
				$data['no_rujukan'] = $rujukan[$key]['noKunjungan'];
        $data['faskes'] = $faskes;
				$data['data'] = $value;
				array_push($hasil_rujukan, $data);
			}
		}
		return $hasil_rujukan;
	}
  
  function sub_lokasi_laka_search($base){
    $tipe   = $this->get_var('tipe');
    $val    = $this->get_var('val');

    $timestmp   = time();

    $uid    = $this->uid;
    $uri    = $this->url;
    $secret = $this->secret;

    if($tipe=='provinsi')
        $completeurl = "$uri"."referensi/propinsi";
    if($tipe=='kabupaten')
        $completeurl = "$uri"."referensi/kabupaten/propinsi/".$val;
    if($tipe=='kecamatan')
        $completeurl = "$uri"."referensi/kecamatan/kabupaten/".$val;

    $response = $this->_send_request_get($completeurl, $this->HashBPJS($base,$uid,$secret), $uid, $timestmp);
    // var_dump($completeurl);
    // $decode = json_decode($response, true);
    $decode = $response;

    $mydata = $decode['response']['list'];

    //$this->myprint_r($decode);

    die(json_encode($mydata));
  }
  
	function sub_data_bpjs($base){
    //$base->db->debug =true;
		$cari       = trim($this->get_var('cari'));
		$tipe       = $this->get_var('tipe');
		$pid        = $this->get_var('pid');
		$did        = $this->get_var('did');
		$regpid     = $this->get_var('regpid');
		$from_print = $this->get_var('from_print');
		
		// $this->myprint_r($this->P);
		
		if($cari=='') {
			die("<script language='javascript'>alert('ERROR!!! Pencarian Tidak Boleh Kosong');window.history.back();</script>");
		}
    
    $tpl        = $base->_get_tpl("bpjs/cari_pasien_bpjs_new.html");
    $sqlpasien  = "SELECT name_real,nat_id_nr,mobile_nr1 FROM person WHERE pid='".$pid."'";
    $rs_pasien  = $base->dbQuery($sqlpasien);
		
		$tpl->defineDynamicBlock('last_row');
		
		if($regpid != '') {
			$tipe = $base->dbGetOne("SELECT (CASE WHEN (is_inpatient='t') THEN 1 ELSE 2 END) FROM regpatient WHERE regpid=$regpid");
			$did = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid=$regpid");
		}
    
		$uid            = $this->uid;
		$timestmp       = time();
		$str            = $uid."&".$timestmp;
		$method         = $this->get_var('method');
		$uri            = $this->url;
		$completeurl    = "$uri".$method."/".$cari;

		if ($method=='Peserta/nokartu' || $method=='Peserta/nik') {
      $completeurl = "$uri".$method."/".$cari.'/tglSEP/'.date('Y-m-d');
    }

		$response = $this->_send_request_new($completeurl, $this->HashBPJS($base), $uid, $timestmp);
    $response = json_encode($response);

		if (strlen(strstr($response,'Server Error'))>0) {
			echo $completeurl;
			echo $response;
		}
		
		// $this->myprint_r($completeurl);
    // $this->myprint_r($response);
    // die();
  
		if(!$response) {
			die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
		}

		$data_peserta   = json_decode($response, true);
		$codestatus     = $data_peserta['metaData']['code'];
    $message        = $data_peserta['metaData']['message'];
    
    // start hendri 06-05-2019 #hak kelas bpjs
    $hak_kelas = $data_peserta['response']['peserta']['hakKelas']['kode'];
    // end hendri 06-05-2019 #hak kelas bpjs

    // var_dump($codestatus);
    // var_dump($message);
		if ($codestatus!=200) {
      echo("<div style='background: #fee1e1 url(\"img/system/icons/danger-symbol.png\") 10px 16px no-repeat; background-size: 24px; border: 1px solid #FB7E7F; color:#FD3C3D; padding: 20px; padding-left: 45px;'>
              BPJS Response Error : [".$codestatus."] $message (<a href='?mod=vclaim_nm&cmd=cari_pasien&pid=$pid&tipe=$tipe'>Back</a>)
            </div>");
			$parent_mod = $this->get_var('parent_mod');
			//B: jknvalidate
			$dsid = $this->get_var('dsid');
			$peid = $this->get_var('peid');
			//E: jknvalidate
			die("<script language='javascript'>alert('BPJS Response Error : \\n[".$codestatus."] $message'); window.location.replace('?mod=vclaim_nm&cmd=cari_pasien&pid=$pid&tipe=$tipe&parent_mod=$parent_mod&did=$did&dsid=$dsid&peid=$peid');</script>"); // jknvalidate (tambah dsid dan peid)
		}

    $tampil_rujukan = 'tidak';
    $hasil_rujukan = array();
		if($method == 'Peserta/nokartu') {
			$tampil_rujukan = 'ya';
      $url_cari_rujukan_pcare = $uri."Rujukan/List/Peserta/{$cari}";
      $url_cari_rujukan_rs = $uri."Rujukan/RS/List/Peserta/{$cari}";
	 
      $hasil_rujukan_pcare = $this->cari_rujukan_by_no_kartu($base, $url_cari_rujukan_pcare, $uid, 1);
      $hasil_rujukan_rs = $this->cari_rujukan_by_no_kartu($base, $url_cari_rujukan_rs, $uid, 2);
      if(count($hasil_rujukan_pcare) > 0) {
        foreach ($hasil_rujukan_pcare as $data) {
          array_push($hasil_rujukan, $data);
        }
      }
      if(count($hasil_rujukan_rs) > 0) {
        foreach ($hasil_rujukan_rs as $data) {
          array_push($hasil_rujukan, $data);
        }
      }
		} else if ($method == 'Peserta/nik') {
			$tampil_rujukan = 'ya';
			$noKa = $data_peserta['response']['peserta']['noKartu'];
      $url_cari_rujukan_pcare = $uri."Rujukan/List/Peserta/{$noKa}";
      $url_cari_rujukan_rs = $uri."Rujukan/RS/List/Peserta/{$noKa}";
	 
      $hasil_rujukan_pcare = $this->cari_rujukan_by_no_kartu($base, $url_cari_rujukan_pcare, $uid, 1);
      $hasil_rujukan_rs = $this->cari_rujukan_by_no_kartu($base, $url_cari_rujukan_rs, $uid, 2);
      if(count($hasil_rujukan_pcare) > 0) {
        foreach ($hasil_rujukan_pcare as $data) {
          array_push($hasil_rujukan, $data);
        }
      }
      if(count($hasil_rujukan_rs) > 0) {
        foreach ($hasil_rujukan_rs as $data) {
          array_push($hasil_rujukan, $data);
        }
      }
    }
    
    // start search dokter dpjp
    if(!isset($_SESSION['dokter_dpjp']) && count($_SESSION['dokter_dpjp']) <= 0) {
      $tipe_pelayanan = 1; // 1. Rawat Inap, 2. Rawat Jalan
      $tgl_pelayanan = date('Y-m-d');
      $kode_spesialis = 'ALL';
      
      $url_get_dokter_dpjp = $uri."referensi/dokter/pelayanan/{$tipe_pelayanan}/tglPelayanan/{$tgl_pelayanan}/Spesialis/{$kode_spesialis}";
      
      $dokter_dpjp = $this->get_dokter_dpjp($base, $url_get_dokter_dpjp, $uid);
      $_SESSION['dokter_dpjp'] = $dokter_dpjp;
    } else {
      $dokter_dpjp = $_SESSION['dokter_dpjp'];
    }

    $select_dpjp = "<select id='combobox' class='textbox' name='dokter_dpjp'><option></option>";
    if(count($dokter_dpjp) > 0) {
      foreach ($dokter_dpjp as $key => $value) {
        $select_dpjp .= "<option value='".$value['kode']."'>{$value['nama']}</option>";
      }
    }
    $select_dpjp .= "</select>";
    // end search dokter dpjp

		$noKartu           = $data_peserta['response']['peserta']['noKartu'];
		$namaPeserta       = $data_peserta['response']['peserta']['nama'];
		$nmJenisPeserta    = $data_peserta['response']['peserta']['jenisPeserta']['keterangan'];
		$nmKelas           = $data_peserta['response']['peserta']['hakKelas']['keterangan'];
		$kdKelas           = $data_peserta['response']['peserta']['hakKelas']['kode'];
		$nik               = $data_peserta['response']['peserta']['nik'];
		$sex               = $data_peserta['response']['peserta']['sex'];
		$tglcetak          = $data_peserta['response']['peserta']['tglCetakKartu'];
		$tglLahir          = date('d-m-Y',strtotime(str_replace('00:00:00','',$data_peserta['response']['peserta']['tglLahir'])));
		$kdProvider        = $data_peserta['response']['peserta']['provUmum']['kdProvider'];
		$nmProvider        = $data_peserta['response']['peserta']['provUmum']['nmProvider'];
		$umur_sekarang     = $data_peserta['response']['peserta']['umur']['umurSekarang'];
		$statuspeserta     = $data_peserta['response']['peserta']['statusPeserta']['keterangan'];
		$tglTAT            = $data_peserta['response']['peserta']['tglTAT'];
		$tglTMT            = $data_peserta['response']['peserta']['tglTMT'];
		$dinsos            = $data_peserta['response']['peserta']['informasi']['dinsos'];
		$iuran             = $data_peserta['response']['peserta']['informasi']['iuran'];
		$noSKTM            = $data_peserta['response']['peserta']['informasi']['noSKTM'];
		$prolanisPRB       = $data_peserta['response']['peserta']['informasi']['prolanisPRB'];
		$pisa              = $data_peserta['response']['peserta']['pisa'];

		// $this->myprint_r($data_peserta['response']);
		
		if($method=='Rujukan' || $method=='Rujukan/RS' || $method=='Rujukan/RS/Peserta' || $method=='Rujukan/Peserta'){
			$noKartu          = $data_peserta['response']['rujukan']['peserta']['noKartu'];
			$namaPeserta      = $data_peserta['response']['rujukan']['peserta']['nama'];
			$nmJenisPeserta   = $data_peserta['response']['rujukan']['peserta']['jenisPeserta']['keterangan'];
			$nmKelas          = $data_peserta['response']['rujukan']['peserta']['hakKelas']['keterangan'];
			$kdKelas          = $data_peserta['response']['rujukan']['peserta']['hakKelas']['kode'];
			$nik              = $data_peserta['response']['rujukan']['peserta']['nik'];
			$sex              = $data_peserta['response']['rujukan']['peserta']['sex'];
			$tglcetak         = $data_peserta['response']['rujukan']['peserta']['tglCetakKartu'];
			$tglLahir         = date('d-m-Y',strtotime(str_replace('00:00:00','',$data_peserta['response']['rujukan']['peserta']['tglLahir'])));
			$kdProvider       = $data_peserta['response']['rujukan']['peserta']['provUmum']['kdProvider'];
			$nmProvider       = $data_peserta['response']['rujukan']['peserta']['provUmum']['nmProvider'];
			$umur_sekarang    = $data_peserta['response']['rujukan']['peserta']['umur']['umurSekarang'];
			$statuspeserta    = $data_peserta['response']['rujukan']['peserta']['statusPeserta']['keterangan'];
			$tglTAT           = $data_peserta['response']['rujukan']['peserta']['tglTAT'];
			$tglTMT           = $data_peserta['response']['rujukan']['peserta']['tglTMT'];
			$dinsos           = $data_peserta['response']['rujukan']['peserta']['informasi']['dinsos'];
			$iuran            = $data_peserta['response']['rujukan']['peserta']['informasi']['iuran'];
			$noSKTM           = $data_peserta['response']['rujukan']['peserta']['informasi']['noSKTM'];
			$prolanisPRB      = $data_peserta['response']['rujukan']['peserta']['informasi']['prolanisPRB'];
			$pisa             = $data_peserta['response']['rujukan']['peserta']['pisa'];

			$kdProvider       = $data_peserta['response']['rujukan']['provPerujuk']['kode'];
			$nmProvider       = $data_peserta['response']['rujukan']['provPerujuk']['nama'];
			$tglrujuk         = str_replace('00:00:00','',$mylist['rujukLanjut']['tglKunjungan']);
			$nokunjungan      = $data_peserta['response']['rujukan']['noKunjungan'];

			$diagnosa         = $data_peserta['response']['rujukan']['diagnosa']['kode'];
			$diagnosa_nm      = $data_peserta['response']['rujukan']['diagnosa']['nama'];
			$politujuan       = $data_peserta['response']['rujukan']['poliRujukan']['kode'];
			$politujuan_name  = $data_peserta['response']['rujukan']['poliRujukan']['nama'];
			$tglrujuk         = $data_peserta['response']['rujukan']['tglKunjungan'];
			
			//$tipe = $data_peserta['response']['rujukan']['pelayanan']['kode'];
		}
		
		if($this->S['userdata']->pid == 1) {
			// $this->myprint_r($data_peserta['response']['rujukan']);
		}
		
		//B: Cari History No Sep
		$timestmp       = time();
		$datde          = date("d-m-Y");
		$datde          = strtotime("{$datde} - 89 days");
		$datde          = date("Y-m-d",$datde);
		$noka_histori   = ($method=='Peserta/nokartu' || $method=='Peserta/nik') ? $cari : $noKartu;
		$completeurl2   = $uri."monitoring/HistoriPelayanan/NoKartu/".$noka_histori."/tglMulai/".$datde."/tglAkhir/".date("Y-m-d")."";
		$response2      = $this->_send_request_new($completeurl2, $this->HashBPJS($base), $uid, $timestmp);
		
		// $data_peserta2  = json_decode($response2, true);
		$data_peserta2  = $response2;
		$codestatus2    = $data_peserta2['metaData']['code'];
		$message2       = $data_peserta2['metaData']['message'];

		$datapesres = $data_peserta2['response']['histori'];
		$nosepdd=0;
		if (is_array($datapesres)){
			foreach ($datapesres as $i => $res )
			{ 
				if($nosepdd==5) {
					break;
				}
				if($res['jnsPelayanan']==1) { 
					$tplayan="RANAP"; 
					$noSepA = "<span href='#' onClick='use_sep(\"".$res['noSep']."\",\"".$res['ppkPelayanan']."\");' style='color: #1d4389;font-weight: bold; cursor:pointer;font-size: 11px;display:inline;'>".$res['noSep']."</span>";
				} else { 
					$tplayan="RAJAL"; 
					$noSepA = $res['noSep'];
				}
				$datasep  .= "<tr>
                        <td>$noSepA<br>({$res['ppkPelayanan']})</td>
												<td>".$res['noRujukan']."</td>
                        <td>".$res['tglSep']."</td>
                        <td style='text-align:left;'>".$res['poli']."</td>
                        <td>".$tplayan."</td>
                      </tr>";
					
				$nosepdd++;
			}
		} else {
      $datasep  .= "<tr>
                      <td colspan='4' align='center'>tidak ada data</td>
                    </tr>";
    }
		//B: Cari History No Sep

		if ($pisa=='1')
			$pisa_desc  = "PESERTA";
		if ($pisa=='2')
			$pisa_desc  = "SUAMI";
		if ($pisa=='3')
			$pisa_desc  = "ISTRI";
		if ($pisa=='4')
			$pisa_desc  = "ANAK";
		if ($pisa=='5')
			$pisa_desc  = "TAMBAHAN";
		if ($pisa=='A')
			$pisa_desc  = "ANAK";
		if ($pisa=='A1')
			$pisa_desc  = "ANAK PERTAMA";
		if ($pisa=='A2')
			$pisa_desc  = "ANAK KEDUA";
		if ($pisa=='A3')
			$pisa_desc  = "ANAK KETIGA";
		if ($pisa=='A4')
			$pisa_desc  = "ANAK KEEMPAT";
		if ($pisa=='A5')
			$pisa_desc  = "ANAK KELIMA";
		if ($pisa=='I')
			$pisa_desc  = "ISTRI";
		if ($pisa=='P')
			$pisa_desc  = "PESERTA";
		if ($pisa=='S')
			$pisa_desc  = "SUAMI";
		if ($pisa=='T')
			$pisa_desc  = "TAMBAHAN";
		if ($pisa=='T1')
			$pisa_desc  = "TANGGUNGAN PERTAMA";
		if ($pisa=='T2')
			$pisa_desc  = "TANGGUNGAN KEDUA";
		if ($pisa=='T3')
			$pisa_desc  = "TANGGUNGAN KETIGA";
		if ($pisa=='T4')
			$pisa_desc  = "TANGGUNGAN KEEMPAT";
		if ($pisa=='T5')
			$pisa_desc  = "TANGGUNGAN KELIMA";

		// ADDING SESSION KEPESERTAAN BPJS
		UNSET($this->S['verifikasi_bpjs_sess'][$pid]);
		$data[$pid] = $response;
		$this->S['verifikasi_bpjs_sess'] = $data;
		// END SESSION KEPESERTAAN BPJS

		$varsml =  print_r($sml,true);
		if($noKartu!=''){
			$display  = '';
			$display2 = '';
			$vdisman  = 'none';
		}else{
			$display  = 'none';
			$display2 = 'none';
			$vdisman  = '';
		}
		
		if($rs_pasien->fields['nat_id_nr'] == trim($nik) ){
			$onclick  = "";
		}else if($nik==''){
			$onclick  = "";
		}else{
			$onclick  = "alert('Nomor KTP Tidak Sesuai');return false;";
		}
		$didranap =  $kodepoli;
		if($tipe=='1'){
			$didranap = 'RAWAT INAP';
		}
		
		$dfaskes	= '';
		if($tipe==1){
			$dranap = '';
			$drajal = 'disabled';
			$ppk_pelayanan			= $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ppk_pelayanan_bpjs'");
		}else if ($tipe==10){
			$dranap = '';
			$drajal = '';
		}else{
			$ppk_pelayanan  = $kdProvider;
			$dranap         = 'disabled';
			$drajal         = '';
		}
		
		if ($method=='Peserta/nokartu' || $method=='Peserta/nik') {
			$ppk_pelayanan = trim($ppk_pelayanan);
			$data_faskes = $this->_cari_faskes($base,$ppk_pelayanan);
			// $this->myprint_r($data_faskes);
			if (count($data_faskes) > 0) {
				$asal_faskes	= $data_faskes['asal_faskes'];
				$kdProvider		= $data_faskes['kode_faskes'];
				$nmProvider		= $data_faskes['nama_faskes'];
				if($tipe==1){
					//lock faskes ke rs langsung ketika pilih ranap & cari by noka/nik
					$dfaskes			= 'disabled';
					$tglrujuk			= date('Y-m-d');
				}
			}
		}
    
		$host = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs_test_connection'");
		$fp      = @fsockopen($host,$i,$errno,$errstr,10);
		//echo $host.'::'.$i.'::'.$errno.'::'.$errstr.'<br>';
		//var_dump($fp);
		if($fp)
		{
			$status_server  =  "BPJS SERVER Connected To " . $host . "\n";
			$colorr         = "#093";
			fclose($fp);
			$connected      = true;
		}
		else
		{
			$status_server  =  "BPJS SERVER Disconnected " . $host . "\n";
			$colorr         = "#F60";
		}
		flush();

		$respenjaminlakalantas = $base->dbQuery("SELECT nama_penjamin, kode_penjamin FROM penjamin_lakalantas  ORDER BY kode_penjamin asc ");
		$penjaminlakalantas    = $respenjaminlakalantas->getMenu2('penjamin', '',true, true, 0, 'id="penjamin"');
		
    //B: Display Form
		if(in_array($did,array(18))) {
			$disp_skdp_dpjp     = "display:none;";
			$disp_cob_katarak   = "display:none;";
			$disp_search_poli   = "display:none;";
			
			$politujuan         = "IGD";
			$politujuan_name	  = "INSTALASI GAWAT DARURAT";
		} else {
			$disp_skdp_dpjp     = "";
			$disp_cob_katarak   = "";
			$disp_search_poli   = "";
    }
    
    $arr_not_poly = array(5,18);
    if(in_array($did,$arr_not_poly) || $tipe == 1) {
      $disp_not_poly      = "hidden";
      $disabled_not_poly  = "disabled";
		} else {
      $disp_not_poly      = "";
      $disabled_not_poly  = "";
    }
		
		$tpl->Assign(array(
			'DISP_SKDP_DPJP'    => $disp_skdp_dpjp,
			'DISP_COB_KATARAK'  => $disp_cob_katarak,
      'DISP_SEARCH_POLI'  => $disp_search_poli,
      'DISP_NOT_POLY'     => $disp_not_poly,
      'DISABLED_NOT_POLY' => $disabled_not_poly,
			'DFASKES'           => $dfaskes,
		));
    //E: Display Form
    
    if($method=='Rujukan' || $method=='Rujukan/Peserta' || $asal_faskes=='1'){
      $faskes_txt=1;
    }else if($method=='Rujukan/RS' || $method=='Rujukan/RS/Peserta' || $asal_faskes=='2'){
      $faskes_txt=2;
    }

    if($method =='Rujukan' || $method == 'Rujukan/Peserta'){
      $noEvent="pointer-events: none;";
      $is_read="readonly";
      $tglEvent= '';
    }else{
      $is_read='';
      $noEvent="";
      $tglEvent="return showCalendar('tgl_rujukan', 'y-mm-dd')";
    }
    
    if($tipe == '1') { //ranap
      $disp_kelas = "";
    } else { //rajal
      $disp_kelas = "display:none;";
    }
    
    $sql_pembiayaan  = "SELECT  'Pribadi' as nama,'1' as id
                        UNION ALL
                        SELECT  'Pemberi Kerja' as nama,'2' as id
                        UNION ALL
                        SELECT  'Asuransi Kesehatan Tambahan' as nama,'3' as id";
    $rs_pembiayaan = $base->dbquery($sql_pembiayaan);
    $cmb_pembiayaan = $rs_pembiayaan->getmenu2('pembiayaan', $poli, true, false, 0, 'class="textbox" style="'.$disp_kelas.'width:50%;" id="pembiayaan" '); // rev_naik_kelas (hilangkan disabled)

    $sql_tunj  = "SELECT 'Normal' as nama,'0' as id
                  UNION ALL
                  SELECT 'Prosedur' as nama,'1' as id
                  UNION ALL
                  SELECT 'Konsul Dokter' as nama,'2' as id";
    $rs_tunj = $base->dbquery($sql_tunj);
    $cmb_tunj = $rs_tunj->getmenu2('tujuanKunj', $poli, false, false, 0, 'class="textbox" id="tujuanKunj" onchange="tujuankunjunganak(this.value)"');
    
    $sql_pp  = "SELECT 'Prosedur Tidak Berkelanjutan' as nama,'0' as id
                UNION ALL
                SELECT 'Prosedur dan Terapi Berkelanjutan' as nama,'1' as id";
    $rs_pp = $base->dbquery($sql_pp);
    //$cmb_pp = $rs_pp->getmenu2('flagProcedure', $poli, true, false, 0, 'class="textbox" id="flagProcedure" disabled onchange="pilihprocedure(this.value);" style="width:auto;"');
    $cmb_pp = $rs_pp->getmenu2('flagProcedure', $poli, true, false, 0, 'class="textbox" id="flagProcedure" onchange="pilihprocedure(this.value);" style="width:auto;"');

    $sql_kdp = "SELECT '-- Pilih Kode Penunjang --' as nama,'' as id
                UNION ALL
                SELECT 'Radioterapi' as nama,'1' as id
                UNION ALL
                SELECT 'Kemoterapi' as nama,'2' as id
                UNION ALL
                SELECT 'Rehabilitasi Medik' as nama,'3' as kode
                UNION ALL
                SELECT 'Rehabilitasi Psikososial' as nama,'4' as kode
                UNION ALL
                SELECT 'Transfusi Darah' as nama,'5' as kode
                UNION ALL
                SELECT 'Pelayanan Gigi' as nama,'6' as kode
                UNION ALL
                SELECT 'HEMODIALISA' as nama,'12' as kode";
    $rs_kdp = $base->dbquery($sql_kdp);
    $sql_kdp2 = "SELECT '-- Pilih Kode Penunjang --' as nama,'' as id
                UNION ALL
                SELECT 'Laboratorium' as nama,'7' as kode
                UNION ALL
                SELECT 'USG' as nama,'8' as kode
                UNION ALL
                SELECT 'Farmasi' as nama,'9' as kode
                UNION ALL
                SELECT 'Lain-Lain' as nama,'10' as kode
                UNION ALL
                SELECT 'MRI' as nama,'11' as kode";
    $rs_kdp2 = $base->dbquery($sql_kdp2);

    $cmb_kdp = $rs_kdp->getmenu2('kdPenunjang', $poli, false, false, 0, 'class="textbox" id="kdPenunjang" disabled style="display:none; width:auto;"');
    $cmb_kdp2 = $rs_kdp2->getmenu2('kdPenunjang', $poli, false, false, 0, 'class="textbox" id="kdPenunjang2" disabled style="display:none; width:auto;"');
    
    $sql_aspel = "SELECT 'Poli spesialis tidak tersedia pada hari sebelumnya' as nama,'1' as id
        UNION ALL
        SELECT 'Jam Poli telah berakhir pada hari sebelumnya' as nama,'2' as id
        UNION ALL
        SELECT 'Dokter Spesialis yang dimaksud tidak praktek pada hari sebelumnya' as nama,'3' as id
        UNION ALL
				SELECT 'Atas Instruksi RS' as nama,'4' as id
				UNION ALL
				SELECT 'Tujuan Kontrol' as nama, '5' as id";
    $rs_aspel = $base->dbquery($sql_aspel);
    //$cmb_aspel = $rs_aspel->getmenu2('assesmentPel', $poli, true, false, 0, 'class="textbox" id="assesmentPel" disabled');
    $cmb_aspel = $rs_aspel->getmenu2('assesmentPel', $poli, true, false, 0, 'class="textbox" id="assesmentPel" ');

    $add_rk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'metode_cari_rk_bpjs'");
    if($add_rk == '' || @intval($add_rk) == 0) $add_rk = 1;

    //B: jknvalidate
    $dsid = $this->get_var('dsid');
    $peid = $this->get_var('peid');
    if($dsid != '' && @intval($dsid) > 0){
      $rs_dsid = $base->dbQuery("SELECT a.*, get_doctor_name(a.pid) as nama_dokter, b.name_formal, c.kd_dpjp, b.bpjs_dept_code FROM doctor_schedule a, department b, emp c WHERE a.did = b.did AND a.dsid = ".$dsid." AND a.pid = c.pid");
      $start_hour = str_pad($rs_dsid->fields['start_hour'],2,"0",STR_PAD_LEFT).":".str_pad($rs_dsid->fields['start_minute'],2,"0",STR_PAD_LEFT);
      $end_hour = str_pad($rs_dsid->fields['end_hour'],2,"0",STR_PAD_LEFT).":".str_pad($rs_dsid->fields['end_minute'],2,"0",STR_PAD_LEFT);
      $txt_dsid = "Jadwal Dokter : ".$rs_dsid->fields['nama_dokter'].' | '.$rs_dsid->fields['name_formal']." [".$start_hour." - ".$end_hour."] ";
      $is_use_jkn_validate = trim(strtolower($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_jkn_validate' ")));
    }
    //E: jknvalidate

    $tpl->Assign(array(
      'VDISRK2'           => ($add_rk == 2) ? '' : 'none',
      'VDISRK1'           => ($add_rk == 2) ? 'none' : '',
      'VNOEVENT'          => $noEvent,
      'ISREAD'            => $is_read,
      'TGLCLICK'          => $tglEvent,
			'TIPE_PASIEN'       => $tipe,
			'REGPID'            => $regpid,
			'FROM_PRINT'       	=> $from_print,
			'DID'               => $did,
      'FASKESTXT'         => $faskes_txt,
			'CHKMETHOD1'        => ($method=='Peserta/nokartu') ? 'selected' : '',
			'CHKMETHOD2'        => ($method=='Peserta/nik') ? 'selected' : '',
			'CHKMETHOD3'        => ($method=='Rujukan') ? 'selected' : '',
			'CHKMETHOD4'        => ($method=='Rujukan/RS') ? 'selected' : '',
			'CHKMETHOD5'        => ($method=='Rujukan/Peserta') ? 'selected' : '',
			'CHKMETHOD6'        => ($method=='Rujukan/RS/Peserta') ? 'selected' : '',

			'CHKFASKES1'        => ($method=='Rujukan' || $method=='Rujukan/Peserta' || $asal_faskes=='1') ? 'selected' : '',
			'CHKFASKES2'        => ($method=='Rujukan/RS' || $method=='Rujukan/RS/Peserta' || $asal_faskes=='2') ? 'selected' : '',
			'VDATASEP'          => $datasep,
			'UMURSEKARANG'      => $umur_sekarang,   
			'STATUSPESERTA'     => $statuspeserta,   
			'TAT'               => date('d M Y',strtotime($tglTAT)),
			'TMT'               => date('d M Y',strtotime($tglTMT)),
			'DINSOS'            => $dinsos,
			'IURAN'             => $iuran,
			'SKTM'              => $noSKTM,
			'PRB'               => $prolanisPRB,
			'PISA'              => $pisa.' '.$pisa_desc,
			'VSTATUSSERVER'     => $status_server,
			'DISP_CONNECTED'    => ($connected) ? '' : 'txt-danger',
			'COLORR'            => $colorr,
			'VPASIEN'           => $rs_pasien->fields['name_real'],
			'VKTP'              => trim($rs_pasien->fields['nat_id_nr']),
			'CARI'              => $cari,
			'PID'               => $this->get_var('pid'),
			'VRM'               => $this->get_medical_record_id($this->get_var('pid')),
			'NAMAPESERTA'       => $namaPeserta,
			'NOKARTU'           => $noKartu,
			'NMJNSPESERTA'      => $nmJenisPeserta,
			'NMKELAS'           => $nmKelas,
			'KDKELAS'           => $kdKelas,
			'KDPROV'            => $kdProvider,
			'NMPROV'            => $nmProvider,
			'VTGLCETAK'         => str_replace('00:00:00','',$tglcetak), 
			'VALAMATPROV'       => '',
			'ALMPROVIDER'       => '',
			'VTGLLAHIR'         => $tglLahir,
			'NIK'               => trim($nik),
			'SEX'               => $sex,
			'SEX2'              => ($sex=='P')?'Perempuan':'Laki Laki',
			'TLAHIR'            => $tglLahir,
			'DISPLAY'           => $display,
			'DISPLAY2'          => $display2,
			'ONCLICK'           => $onclick,
			'VPENJAMIN'         => $cbo_firm,
			'VDISMAN'           => $vdisman,
			'TIPE'              => $this->get_var('tipe'),
			'DRANAP'            => $dranap,
			'DRAJAL'            => $drajal,
			'NORUJUK'           => $nokunjungan,
			'TGLRUJUK'          => $tglrujuk,
			'VDIAG'             => $diagnosa,
			'VDIAG2'            => $diagnosa_nm,
			'CATATAN'           => $catatan,
			'VREADRUJ'          => $readonlyruj,
			'IFIMBPJS'          => $base->dbGetOne("select data FROM configs_rs WHERE confname='ifirm_bpjs'"),
			'SID'               => MYSID,
			'NOSKDP'            => $noskdp,
			'KODEDPJP'          => $kodedpjp,
			'VTGLSEP'           => date('Y-m-d'),
			'VTGLKECELAKAAN'    => '', //date('Y-m-d'),
			'VKETERANGAN'       => $keterangan,
			'VDIS'              => '',
			'poly'              => $politujuan,
			'polyx'             => '',
			'poly2'             => $politujuan_name,
			'PENJAMINLAKALANTAS'  => $penjaminlakalantas,
			'telppasien'          => $rs_pasien->fields['mobile_nr1'],

			//B: rev_naik_kelas
			/*
			'CHKLS1'              => ($kdKelas=='1')?'selected':'',
			'CHKLS2'              => ($kdKelas=='2')?'selected':'',
			'CHKLS3'              => ($tipe !=1)?'selected':($kdKelas=='3')?'selected':'',
			*/
			'CHKLS3'              => ($kdKelas=='1')?'selected':'',
			'CHKLS4'              => ($kdKelas=='2')?'selected':'',
			'CHKLS5'              => ($tipe !=1)?'selected':($kdKelas=='3')?'selected':'',
			//E: rev_naik_kelas

			'HASIL_RUJUKAN'       => json_encode($hasil_rujukan),
			'DOKTER_DPJP'     	  => json_encode($dokter_dpjp),
			'CB_DOKTER_DPJP'  	  => $select_dpjp,
      'TAMPIL_RUJUKAN'		  => ($tampil_rujukan == 'ya') ? '' : 'display:none',
      
      // start hendri 06-05-2019 #hak kelas bpjs
      'HAK_KELAS'           => $hak_kelas,
      // end hendri 06-05-2019 #hak kelas bpjs
      
      'VCBPEMBIAYAAN'       => $cmb_pembiayaan,
      'DISP_KELAS'          => $disp_kelas,
      'CBTUJUANKUNJUNGAN'   => $cmb_tunj,
      'CBFLAGPROCEDURE'     => $cmb_pp,
      'CBKDPENUNJANG'       => $cmb_kdp,
      'CBKDPENUNJANG2'      => $cmb_kdp2,
      'CBASPEL'             => $cmb_aspel,
      'DPJP_LAYAN'          => $dpjp_layan,
      'DPJP_LAYAN_NAME'     => $dpjp_layan_name,
      'PARENT_MOD'        => $this->get_var('parent_mod'),
      'disp_demo'         => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_demo'") == 't' ? '' : 'none',
      'disp_xdemo'         => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_demo'") == 't' ? 'none' : '',
      'CHKPOLIEXE2'         => 'selected', // default dibuat "Tidak"

      //B: jknvalidate
      'VDSID'               => $dsid,
      'VPEID'               => $peid,
      'VTXT_DSID'           => $txt_dsid,
      'VKD_DPJP'            => $rs_dsid->fields['kd_dpjp'],
      'VBPJS_DEPT_CODE'     => $rs_dsid->fields['bpjs_dept_code'],
      'USE_JKN_VALIDATE'    => $is_use_jkn_validate,
      'VPOLY_RUJUKAN'       => $politujuan,
      //E: jknvalidate

		));

		$timestmp   = time();
		$completeurl_last = "$uri"."sep/peserta/".$noKartu;
		$response_last = $this->_send_request_last($completeurl_last, $this->HashBPJS2($base), $uid, $timestmp);
		$data_peserta_last  = json_decode($response_last, true);
		$no     = 1;
		$code   =  $data_peserta_last['metadata']['code'];
		if ($code == 200){
			foreach ($data_peserta_last['response']['list'] as $i => $data ){
				if(strval(intval($i)) == strval($i)){
					$tgl_pulang     = $data['tglPulang'];
					$tgl_pulang     = date('Y',strtotime($tgl_pulang));
					$tgl_pulang     = ($tgl_pulang=='1900')?'Aktif': str_replace('00:00:00','',$data['tglPulang']);

					$tpl->assignDynamic('last_row',array(
						'VNO'                  => $no++,
						'VJNSPELAYANAN'        => 'Rawat '. $data['jnsPelayanan'],
						'VTAG'                 => $data['biayaTagihan'],
						'VSEP'                 => $data['noSEP'],
						'KDPOLY'               => isset($data['poliTujuan']['kdPoli'])?($data['jnsPelayanan']=='Rawat Inap')?'RI':$data['poliTujuan']['kdPoli']:'',
						'NMPOLY'               => isset($data['poliTujuan']['nmPoli'])?($data['jnsPelayanan']=='Rawat Inap')?'Rawat Inap':$data['poliTujuan']['nmPoli']:'',
						'TGLPLG'               => $tgl_pulang,
						'TGLSEP'               => str_replace('00:00:00','',$data['tglSEP']),
						'VDIAG'                => $data['diagnosa']['kodeDiagnosa'].' :: '.$data['diagnosa']['namaDiagnosa'],
					));
					$tpl->parseConcatDynamic('last_row');
					continue;
				}else{
					$tgl_pulang     = $data['tglPulang'];
					$tgl_pulang     = date('Y',strtotime($tgl_pulang));
					$tgl_pulang     = ($tgl_pulang=='1900')?'Aktif': str_replace('00:00:00','',$data['tglPulang']);

					$tpl->assignDynamic('last_row',array(
						'VNO'                  => $no++,
						'VJNSPELAYANAN'        => 'Rawat '.$data['jnsPelayanan'],
						'VTAG'                 => $data['biayaTagihan'],
						'VSEP'                 => $data['noSEP'],
						'KDPOLY'               => isset($data['poliTujuan']['kdPoli'])?($data['jnsPelayanan']=='Rawat Inap')?'RI':$data['poliTujuan']['kdPoli']:'',
						'NMPOLY'               => isset($data['poliTujuan']['nmPoli'])?($data['jnsPelayanan']=='Rawat Inap')?'Rawat Inap':$data['poliTujuan']['nmPoli']:'',
						'TGLPLG'               => $tgl_pulang,
						'TGLSEP'               => str_replace('00:00:00','',$data['tglSEP']),
						'VDIAG'                => $data['diagnosa']['kodeDiagnosa'].' :: '.$data['diagnosa']['namaDiagnosa'],
					));
					$tpl->parseConcatDynamic('last_row');
					break;
				}
			}
		}else{
			$tpl->Assign('last_row','<tr><td align=center colspan=8>'.$base->getLang('Tidak Ada Data').'</td></tr>');
		}
		$this->tpl =& $tpl;
	}
 
  function sub_get_sep($base){
    //if($this->S['userdata']->pid == 1) $base->db->debug = true;
    $uid = $this->uid;
    $timestmp = time();
    $str = $uid."&".$timestmp;
    $secret = $this->secret;
    $hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;

    $jp = $this->get_var('jp','','txt');
    $nmkelas = $this->get_var('nmkelas','','txt');
    $tglrujuk = $this->get_var('tgl_rujukan','','txt');
    $ppk_pelayanan = $this->get_var('perujuk_rs','','txt');

    //B: jknvalidate
    $peid = $this->get_var('peid',0,'int');
    $dsid = $this->get_var('dsid',0,'int');
    //E: jknvalidate

    if($jp==1){
      if($nmkelas == '1')
      {
        $kelasnya   = 1;
      }
      else if($nmkelas == '2'){
        $kelasnya   = 2;
      }
      else{
        $kelasnya   = 3;
      }
    }
    else
    {
      $kelasnya   = 3;
    }
    
    if(trim($this->get_var('no_rujukan')) == '' && $tglrujuk != '' && $ppk_pelayanan != '') {
      $rujukan_auto = true;
      
      $urutan_rujukan = $base->dbGetOne("SELECT coalesce((max(a.urutan)::INTEGER+1),1) 
                                         FROM bpjs_no_rujukan a 
                                         WHERE a.faskes_perujuk='$ppk_pelayanan'
                                            AND to_char(a.tanggal_rujukan, 'YYYYMM')=to_char(date('$tglrujuk'), 'YYYYMM')
                                       ");
      $arr_tglrujuk = explode('-',$tglrujuk);
      $no_rujukan = $ppk_pelayanan; //ppk pelayanan
      $no_rujukan .= $arr_tglrujuk[1]; //bln rujukan
      $no_rujukan .= substr($arr_tglrujuk[0],2); //tahun rujukan
      $no_rujukan .= 'X'.str_pad($urutan_rujukan,6,0,STR_PAD_LEFT); //urutan rujukan
    } else {
      $rujukan_auto = false;
      
      $no_rujukan = $this->get_var('no_rujukan','','txt');
    }

    $new_rujukan  = array(
      'asalRujukan' => '"'.$this->get_var('asalrujukan').'"',
      'tglRujukan'  => $tglrujuk,
      'noRujukan'   => '"'.$no_rujukan.'"',
      'ppkRujukan'  => $ppk_pelayanan,
    );

    $new_poli = array(
      'tujuan'    => $this->get_var('poly'),
      'eksekutif' => $this->get_var('eksekutif'),
    );

    $new_cob  = array(
      'cob' => $this->get_var('cob'),
    );

    $new_katarak  = array(
      'katarak' => $this->get_var('katarak'),
    );

    $new_jaminan  = array(
      'lakaLantas' => $this->get_var('lakalantas'),
      'penjamin'  => array(
        'penjamin'    => str_replace('0,','',$this->get_var('penjamin')),
        'tglKejadian' => ($this->get_var('lakalantas')==0) ? '' : $this->get_var('tgl_kejadian'),
        'keterangan'  => $this->get_var('keterangan'),
        'suplesi'     => array(
          'suplesi'      => $this->get_var('suplesi'),
          'noSepSuplesi' => $this->get_var('no_suplesi'),
          'lokasiLaka'   => array(
            'kdPropinsi'  => $this->get_var('provinsi'),
            'kdKabupaten' => $this->get_var('kabupaten'),
            'kdKecamatan' => $this->get_var('kecamatan'),                                                        
          )
        ),
      ),
    );

    //no surat kontrol auto generate ketika create SEP
    //reset ke 1 per bulannya
    $noskdp = trim($this->get_var('noskdp'));
    $tgl_nomor = date('Y-m-d');
    $get_no_kontrol = $base->dbGetOne("SELECT coalesce((max(no_kontrol)::INTEGER+1),1) FROM surat_kontrol_patient WHERE to_char(tanggal_nomor, 'YYYYMM')=to_char(date('$tgl_nomor'), 'YYYYMM') ");
    $no_skdp = str_pad($get_no_kontrol, 6, 0, STR_PAD_LEFT);
    $no_skdp = ( $noskdp == '' ) ? $no_skdp : $noskdp;
    
    $new_skdp      = array(
      // 'noSurat'   => $no_skdp,
      'noSurat'   => $this->get_var('noskdp'),
      'kodeDPJP'  => $this->get_var('kodeDPJP'),
    );
    
    $haknya  = $this->get_var('haknya');

    //B: rev_naik_kelas
    /*
    if(intval($this->get_var('haknya')) > intval($this->get_var('nmkelas'))){
      //naik kelas
      // echo 'masuk';
      $naiknya = $this->get_var('nmkelas');
    }else{
      $naiknya = '';
    }
    */

    if($this->get_var('is_naik_kelas','f') == 't'){
			$naiknya = $this->get_var('nmkelas');
    }else{
			$naiknya = '';
    }
    //E: rev_naik_kelas

    
    if($jp == 1){
      $new_klsraw = array(
        'klsRawatHak' => $haknya,
        'klsRawatNaik' => $naiknya,
        'pembiayaan' => $this->get_var('pembiayaan','','txt'),
        'penanggungJawab' => $this->get_var('penanggungJawab','','txt'),
      );
    }else{
      $new_klsraw = array(
        'klsRawatHak' => $haknya,
        'klsRawatNaik' => '',
        'pembiayaan' => '',
        'penanggungJawab' => '',
      );
    }
    
    $data = array (
      'request' => array(
        't_sep' => array(
          'noKartu'       => $this->get_var('nokartu'),
          'tglSep'        => $this->get_var('tgl_sep',date('Y-m-d')),//$this->get_var('tgl_sep',date('Y-m-d'))." 00:00:00",
          'ppkPelayanan'  => $base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'"),
          'jnsPelayanan'  => $jp,
          'klsRawat'      => $new_klsraw, //'"'.$kelasnya.'"',
          'noMR'          => $this->get_medical_record_id($this->get_var('pid')),
          'rujukan'       => $new_rujukan,
          'catatan'       => $this->get_var('catatan'),
          'diagAwal'      => $this->get_var('diagnosa'),
          'poli'          => $new_poli,
          'cob'           => $new_cob,
          'katarak'       => $new_katarak,
          'jaminan'       => $new_jaminan,
          'tujuanKunj'    => $this->get_var('tujuanKunj') ,
          'flagProcedure' => $this->get_var('flagProcedure') ,
          'kdPenunjang'   => $this->get_var('kdPenunjang') ,
          'assesmentPel'  => $this->get_var('assesmentPel') ,
          'skdp'          => $new_skdp ,
          'dpjpLayan'     => ($jp == 1 )?'': trim($this->get_var('dpjpLayan')),
          'noTelp'        => $this->get_var('notelp'),
          'user'          => $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid),
          'prolprb'       => $this->get_var('prolprb'),
        )
      )
    );
    // var_dump($this->get_var('dpjpLayan') );
    // $this->myprint_r($data);
    // die('DEBUG');

    //B: jknvalidate
    $kode_booking_jkn = '';
    $is_use_jkn_validate = trim(strtolower($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_jkn_validate' ")));
    if($is_use_jkn_validate == '1' || $is_use_jkn_validate == '2') // jknvalidate_new
    {
      $cek_janji_jkn = $base->dbGetOne("SELECT kode_booking_jkn FROM perjanjian WHERE peid = ".@intval($peid)); // jika janji JKN maka tidak perlu add antrean lagi
      if($dsid != '' && $dsid > 0 && $cek_janji_jkn == ''){
        LoadClass('modules.webservice_jknv2');
        $jkn = new webservice_jknv2($base);
        $ok_jkn = $jkn->_add_antrean_sep($base, $this->Q);
        if($ok_jkn[0] != '200'){
          if($is_use_jkn_validate == '1'){ // jknvalidate_new (dimasukin kondisi die() hanya jika di set 1)
            $data = json_encode($ok_jkn);
            die($data);
          }
        }
        else{
          $kode_booking_jkn = $ok_jkn[1];
        }
      }
      //Panggil ulang karna ada waktu selisih dari proses pembuatan data JKN Mobile
      $timestmp = time();
      $str = $uid."&".$timestmp;
      $hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;
    }
    //E: jknvalidate

    $data_req = $data;
    $data_save  = $data;
    $data_save['request']['t_sep']['dpjpLayan_nma'] = $this->get_var('dpjpLayan_name');
    $data_save['request']['t_sep']['diagnosa_nma'] = $this->get_var('diagnosa_name');
    $data_save['request']['t_sep']['faskes_nma'] = $this->get_var('perujuk_name');
    $datasimpan = json_encode($data_save);
    $data = json_encode($data);
    $data = str_replace('\n','',$data);
    $data = str_replace('\"','',$data);
    
    // $this->myprint_r($data);
    
    $url          = $this->url;
    $completeurl  = $url."SEP/2.0/insert";

    if($this->S['userdata']->pid == 1 && $base->db->debug == true){
      $this->myprint_r($completeurl);
      $this->myprint_r($data); 
    }

    $response       = $this->_send_request_post($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);

    if($this->S['userdata']->pid == 1 && $base->db->debug == true){
      $this->myprint_r($response);
      //$this->myprint_r($data);
    }
    
    if($response==''){
      //B: jknvalidate
      if($kode_booking_jkn != '' && ($is_use_jkn_validate == '1' || $is_use_jkn_validate == '2')) // jknvalidate_new
      { 
        // gagalin proses JKN jika SEP gagal kebentuk
        $ok_batal_jkn = $jkn->_batal_antrean_sep($base, $this->Q, $kode_booking_jkn, $codestatus, $message);
      }
      //E: jknvalidate

      die($response);
    }

    // $data_peserta   = json_decode($response, true);
    $data_peserta   = $response;
    $codestatus     = $data_peserta['metaData']['code'];
    $message        = $data_peserta['metaData']['message'];
    $sep            = $data_peserta['response']['sep']['noSep'];
    if($codestatus!=200)
    {
      $data2        = array();
      $data2[]      = $codestatus;
      $data2[]      = $message;
      $data2[]      = $sep;

      $arr  = array(
        'hasil'                 => '0',
        'codestatus'            => $codestatus,
        'message'               => $message,
        'sep'                   => $sep,
      );

      //B: jknvalidate
      if($kode_booking_jkn != '' && ($is_use_jkn_validate == '1' || $is_use_jkn_validate == '2')) // jknvalidate_new
      { 
        // gagalin proses JKN jika SEP gagal kebentuk
        $ok_batal_jkn = $jkn->_batal_antrean_sep($base, $this->Q, $kode_booking_jkn, $codestatus, $message);
      }
      //E: jknvalidate
    }else
    {
      $data2        = array();
      $data2[]      = $codestatus;
      $data2[]      = $message;
      $data2[]      = $sep;
      $arr  = array(
        'hasil'                 => '1',
        'codestatus'            => $codestatus,
        'message'               => $message,
        'sep'                   => $sep,
      );
      //print_r($response); 
  
      //insert history surat kontrol yg auto generate
      if($no_skdp !='' && $noskdp == '') {
        $rec_sk = array();
        $rec_sk['no_kontrol'] = $no_skdp;
        $rec_sk['tanggal_nomor'] = $tgl_nomor;
        $rec_sk['no_sep'] = $sep;
        $rec_sk['no_kartu'] = $data_peserta['response']['sep']['peserta']['noKartu'];
        $rec_sk['nama_pasien'] = $data_peserta['response']['sep']['peserta']['nama'];
        $rec_sk['create_id'] = $this->S['userdata']->pid;
        
        $rs_skdp = $base->dbQuery("SELECT * FROM surat_kontrol_patient WHERE 1 = 2");
        $sqli_skdp = $base->db->GetInsertSQL($rs_skdp, $rec_sk);
        $ok_bpjs = $base->dbQuery($sqli_skdp);
      }
      
      if($rujukan_auto) {
        $rec_no_rujuk = array();
        if ($jp == '2') {
          $pelayanan = ($this->get_var('poly') == 'IGD') ? 3 : 2;
        } else {
          $pelayanan = 1;
        }
        
        $rec_no_rujuk['no_rujukan'] = $no_rujukan;
        $rec_no_rujuk['faskes_perujuk'] = $ppk_pelayanan;
        $rec_no_rujuk['tanggal_rujukan'] = $tglrujuk;
        $rec_no_rujuk['urutan'] = $urutan_rujukan;
        $rec_no_rujuk['no_kartu'] = $data_peserta['response']['sep']['peserta']['noKartu'];
        $rec_no_rujuk['nama_pasien'] = $data_peserta['response']['sep']['peserta']['nama'];
        $rec_no_rujuk['no_sep'] = $sep;
        $rec_no_rujuk['pelayanan'] = $pelayanan;
        $rec_no_rujuk['create_id'] = $this->S['userdata']->pid;
        
        $rs_no_rujuk = $base->dbQuery("SELECT * FROM bpjs_no_rujukan WHERE 1 = 2");
        $sqli_no_rujuk = $base->db->GetInsertSQL($rs_no_rujuk, $rec_no_rujuk);
        $ok_bpjs = $base->dbQuery($sqli_no_rujuk);
      }

      //B: jknvalidate
      if($kode_booking_jkn != '' && ($is_use_jkn_validate == '1' || $is_use_jkn_validate == '2')) // jknvalidate_new
      {
        $ok_jkn = $base->dbQuery("UPDATE log_waktu_jkn SET no_sep = '".$sep."' 
                                      WHERE is_from_verif = 't' 
                                        AND kode_booking = '".$kode_booking_jkn."' 
                                        AND norm = ".@intval($this->get_var('norm'))." 
                                        AND status = '-1'");
      }
      //E: jknvalidate
    }

    $data = json_encode($data2, JSON_UNESCAPED_UNICODE);

    UNSET($this->S['session_bpjs_new'][$pid]);
    $datax[$this->get_var('pid')] = $datasimpan;
    $this->S['session_bpjs_new'] = $datax;
    
    //bikin session request
    if($this->S['session_bpjs_request'][$pid] != NULL)UNSET($this->S['session_bpjs_request'][$pid]);
    $data_req['sep_vclaim_2.0'] = $data_req;
    $data_req[$this->get_var('pid')] = json_encode($data_req);
    $this->S['session_bpjs_request'] = $data_req;
    
    //bikin session response
    if($this->S['session_bpjs_response'][$pid] != NULL)UNSET($this->S['session_bpjs_response'][$pid]);
    if(!empty($data_peserta['response'])) {
      foreach($data_peserta['response'] as $key => $val) {
        $data_peserta2['sep_vclaim_2.0'] = $val;
      }
      $datax2[$this->get_var('pid')] = json_encode($data_peserta2);
    } else {
      $datax2 = array();
    }
    $this->S['session_bpjs_response'] = $datax2;	

    die($data);

    // die(json_encode($arr));

  }
  
  function sub_cek_finger_print($base) /*{{{*/
  {
    $did = $this->get_var('did','','txt');
    $nokartu = $this->get_var('noka');
    $tglpelayanan = date('Y-m-d');
    
    $cek_finger = $base->dbGetOne("SELECT tipe_validasi_tf FROM master_validasi_tf WHERE kode_poli='$did'");
    
    if($cek_finger == 't') {
      $timestmp = time();
      $uid    = $this->uid;
      $secret = $this->secret;
      $uri    = $this->url;
      $user   = $this->S['userdata']->real_name;
      
      $completeurl=$uri."SEP/FingerPrint/Peserta/".$nokartu."/TglPelayanan/".$tglpelayanan;
      
      $response = $this->_send_request_get($completeurl, $this->HashBPJS($base, $uid, $secret) , $uid, $timestmp);
      
      $data['code'] = $response['metaData']['code'];
      if($data['code'] == 200) {
        $data['kode_valid'] = $response['response']['kode'];
        $data['stat_valid'] = $response['response']['status'];
      } else {
        $data['kode_valid'] = -1;
        $data['stat_valid'] = $response['metaData']['message'];
      }
    } else {
      $data['kode_valid'] = -2;
      $data['stat_valid'] = 'Tidak perlu validasi';
    }
    
    $validasi = json_encode($data);
    die($validasi);
  } /*}}}*/
  
  function sub_master_validasi_finger_print($base){
    $tpl  = $base->_get_tpl("bpjs/master_finger_print.html");
    $cari = $this->get_var('cari');
    
    $tpl->defineDynamicBlock('row');
    
    if ($cari !=''){
      $arr_fp = $base->dbQuery("SELECT kode_poli,tipe_validasi_tf FROM master_validasi_tf");
      while (!$arr_fp->EOF) {
        $validasifinger[$arr_fp->fields['kode_poli']] = $arr_fp->fields['tipe_validasi_tf'];
        $arr_fp->movenext();
      }
    
			$poly_data  =  $this->_cari_poli_bpjs($base,$cari);
			
			if (is_array($poly_data)){
        $no=1;
				foreach ($poly_data['poli'] as $i => $datapoly ){
          $tpl->assignDynamic('row', array(
            'VNO'       => $no++,
            'VKODEPOLI' => $datapoly['kode'],
            'VNAMAPOLI' => $datapoly['nama'],
            'VSELECTF'  => ($validasifinger[$datapoly['kode']]=='f')?'SELECTED':'',
            'VSELECTT'  => ($validasifinger[$datapoly['kode']]=='t')?'SELECTED':'',
          ));

          $tpl->parseConcatDynamic('row');
				}
			}
		} else {
      $tpl->assign('row',"");
    }
    
    $tpl->assign(array(
      'VCARI'       => $cari,
    ));

    $this->tpl =& $tpl;
  }
  
  function sub_ubah_validasi_tf($base){
    $kode_poli  = $this->get_var('kode_poli','','txt');
    $nama_poli  = $this->get_var('nama_poli','','txt');
    $validasitf = $this->get_var('validasitf','','txt');
    
    $cek = $base->dbgetone("SELECT count(kode_poli) as jml FROM master_validasi_tf WHERE kode_poli='".$kode_poli."'");
    if ($cek>0)
    {
      $rs=$base->dbQuery("SELECT * FROM master_validasi_tf WHERE kode_poli='".$kode_poli."'");
      $record['tipe_validasi_tf'] =$validasitf;
      $sql = $base->db->getUpdateSQL($rs, $record);
    }
    else
    {
      $rs=$base->dbQuery("SELECT * FROM master_validasi_tf WHERE 1=2");
      $record['kode_poli']        =$kode_poli;
      $record['nama_poli']        =$nama_poli;
      $record['tipe_validasi_tf'] =$validasitf;
      $sql = $base->db->getInsertSQL($rs, $record);
    }

    $ok = $base->dbQuery($sql);

    if ($ok)
    {
      $data2 = array();
      $data2[] = 'Berhasil';
    }else{
      $data2 = array();
      $data2[] = 'Gagal';    
    }
    die(json_encode($data2));
  }
  
  // update ktp waktu verifikasi bpjs
  function sub_update_ktp_act_rest($base){
    $pid  = $this->get_var('pid',0,'int');
    $ktp  = $this->get_var('ktp','','txt');
    
    $sql  = "UPDATE person SET nat_id_nr='".$ktp."' WHERE pid=".$pid;
    $ok   = $base->dbquery($sql);
      
    if($ok){
      $result = "success";
    } else {
      $result = "failed";
    }

    die($result);
  }
  
  function sub_reg_session_bpjs(){
    $pid    = $this->get_var('pid');;
    UNSET($this->S['session_bpjs'][$pid]);
    $data[$this->get_var('pid')] = $this->Q;
    $this->S['session_bpjs'] = $data;
    die('registered');
  }

  function sub_cari_detail_sep($base){
    $tpl        = $base->_get_tpl("bpjs/detail_sep.html");
    $cari       = trim($this->get_var('cari'));
    $disp       = ($cari != '') ? '' : 'none';
    $nosepfound = '';
  
    if ($cari !='') {
      $uid            = $this->uid;
      $timestmp       = time();
      $str            = $uid."&".$timestmp;
      $method         = $this->get_var('method');
      $cari           = trim($this->get_var('cari'));
      $uri            = $this->url;
      $completeurl    = $uri."SEP/".$cari;
      $response       = $this->_send_request_new($completeurl, $this->HashBPJS($base), $uid, $timestmp);
      
      if(!$response) {
        die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
      }

      if($this->S['userdata']->pid == 1){
        $this->myprint_r($response);
      }
  
      // $detail_sep     = json_decode($response, true);
      $detail_sep     = $response;
      $codestatus     = $detail_sep['metaData']['code'];
      $message        = $detail_sep['metaData']['message'];
  
      //DATA SEP -> PESERTA
      $noKartu        = $detail_sep['response']['peserta']['noKartu'];
      $namaPeserta    = $detail_sep['response']['peserta']['nama'];
      $nmJenisPeserta = $detail_sep['response']['peserta']['jenisPeserta']['nmJenisPeserta'];
      $nmKelas        = $detail_sep['response']['peserta']['kelasTanggungan']['nmKelas'];
      $kdKelas        = $detail_sep['response']['peserta']['kelasTanggungan']['kdKelas'];
      $nik            = $detail_sep['response']['peserta']['nik'];
      $sex            = $detail_sep['response']['peserta']['kelamin'];
      $tglcetak       = $detail_sep['response']['peserta']['tglCetakKartu'];
      $tglLahir       = date('d-m-Y', strtotime(str_replace('00:00:00', '', $detail_sep['response']['peserta']['tglLahir'])));
      $kdProvider     = $detail_sep['response']['peserta']['provUmum']['kdProvider'];
      $nmProvider     = $detail_sep['response']['peserta']['provUmum']['nmProvider'];
      $umur_sekarang	= $detail_sep['response']['peserta']['umur']['umurSekarang'];
      $statuspeserta 	= $detail_sep['response']['peserta']['statusPeserta']['keterangan'];
      $tglTAT         = $detail_sep['response']['peserta']['tglTAT'];
      $tglTMT         = $detail_sep['response']['peserta']['tglTMT'];
      $dinsos         = $detail_sep['response']['peserta']['dinsos'];
      $iuran          = $detail_sep['response']['peserta']['informasi']['iuran'];
      $noSKTM         = $detail_sep['response']['peserta']['informasi']['noSKTM'];
      $prolanisPRB    = $detail_sep['response']['peserta']['informasi']['prolanisPRB'];
      $pisa           = $detail_sep['response']['peserta']['pisa'];
      $asuransi       = $detail_sep['response']['peserta']['asuransi'];
      $noMr           = $detail_sep['response']['peserta']['noMr'];
      $hakKelas       = $detail_sep['response']['peserta']['hakKelas'];
      $jnsPeserta     = $detail_sep['response']['peserta']['jnsPeserta'];
  
      if ($pisa=='1')
          $pisa_desc  = "PESERTA";
      if ($pisa=='2')
          $pisa_desc  = "SUAMI";
      if ($pisa=='3')
          $pisa_desc  = "ISTRI";
      if ($pisa=='4')
          $pisa_desc  = "ANAK";
      if ($pisa=='5')
          $pisa_desc  = "TAMBAHAN";
      if ($pisa=='A')
          $pisa_desc  = "ANAK";
      if ($pisa=='A1')
          $pisa_desc  = "ANAK PERTAMA";
      if ($pisa=='A2')
          $pisa_desc  = "ANAK KEDUA";
      if ($pisa=='A3')
          $pisa_desc  = "ANAK KETIGA";
      if ($pisa=='A4')
          $pisa_desc  = "ANAK KEEMPAT";
      if ($pisa=='A5')
          $pisa_desc  = "ANAK KELIMA";
      if ($pisa=='I')
          $pisa_desc  = "ISTRI";
      if ($pisa=='P')
          $pisa_desc  = "PESERTA";
      if ($pisa=='S')
          $pisa_desc  = "SUAMI";
      if ($pisa=='T')
          $pisa_desc  = "TAMBAHAN";
      if ($pisa=='T1')
          $pisa_desc  = "TANGGUNGAN PERTAMA";
      if ($pisa=='T2')
          $pisa_desc  = "TANGGUNGAN KEDUA";
      if ($pisa=='T3')
          $pisa_desc  = "TANGGUNGAN KETIGA";
      if ($pisa=='T4')
          $pisa_desc  = "TANGGUNGAN KEEMPAT";
      if ($pisa=='T5')
          $pisa_desc  = "TANGGUNGAN KELIMA";

      // DATA SEP
      $noSEP          = $detail_sep['response']['noSep'];
      $tglSep         = $detail_sep['response']['tglSep'];
      $jnsPelayanan   = $detail_sep['response']['jnsPelayanan'];
      $kdDiag         = $detail_sep['response']['diagAwal']['kdDiag'];
      $nmDiag         = $detail_sep['response']['diagAwal']['nmDiag'];
      $diagnosa       = $detail_sep['response']['diagnosa'];
      $kelasrawat     = $detail_sep['response']['kelasRawat'];
      $penjamin       = $detail_sep['response']['penjamin'];
      $poliEksekutif	= $detail_sep['response']['poliEksekutif'];
      $lakalantas     = $detail_sep['response']['lakaLantas']['status'].' '.$detail_sep['response']['lakaLantas']['keterangan'];
      $poliTujuan     = $detail_sep['response']['poliTujuan']['kdPoli'].' '.$detail_sep['response']['poliTujuan']['nmPoli'];
      $poli           = $detail_sep['response']['poli'];
      $noRujukan      = $detail_sep['response']['noRujukan'];
      $kdperujuk      = $detail_sep['response']['provRujukan']['kdProvider'];
      $nmperujuk      = $detail_sep['response']['provRujukan']['nmProvider'];
      $tglpulang      = $detail_sep['response']['tglPulang'];
      $tglRujukan     = $detail_sep['response']['tglRujukan'];
      $tagihan        = $detail_sep['response']['byTagihan'];
      $catatan        = $detail_sep['response']['catatan'];
      $statSep        = $detail_sep['response']['statSep']['kdStatSep'].' '.$detail_sep['response']['statSep']['ketStatSep'].' '.$detail_sep['response']['statSep']['nmStatSep'];
      $statusCOB      = $detail_sep['response']['statusCOB']['kodeCOB'].' '.$detail_sep['response']['statusCOB']['namaCOB'];

      // echo '<pre>';
      // print_r($detail_sep);
      // echo '</pre>';				

      if ($codestatus !='200'){
        $disp       = "none";
        $nosepfound = $codestatus.' '.$message;
      }
    }

    // START CARI REG RS
    $cek_reg        =  $base->dbGetOne("select count(*) from regpatient where upper(no_sep) like upper('%".$noSEP."%')");
    $status_mapping = "<H1 style=color:red>NO SEP BELUM DI REGISTRASIKAN DI RUMAH SAKIT</H1>";
    $dispr           = 'none';
    if ($cek_reg > 0) {
      if ($noSEP!='') {
        // $base->db->debug =true;
        $sql_cari  = "SELECT a.regpid, a.pid, a.no_reg, a.reg_date, a.discharge_date,
                        b.name_real, c.name_formal
                      FROM regpatient a 
                        LEFT JOIN person b ON (a.pid=b.pid) 
                        INNER JOIN department c ON (a.current_dept_nr=c.did) 
                      WHERE upper(no_sep) like upper('%".$noSEP."%')";
        $rscari = $base->dbQuery($sql_cari);
        
        $pasien         = $rscari->fields['name_real'];
        $noreg          = $rscari->fields['no_reg'];
        $pid            = $rscari->fields['pid'];
        $reg_date       = $rscari->fields['reg_date'];
        $discharge_date = ($rscari->fields['discharge_date'] != '') ? date('d M Y', strtotime($rscari->fields['discharge_date'])):'-';
        $politujuan     = $rscari->fields['name_formal'];
        $regpid         = $rscari->fields['regpid'];
        // $map            = $base->dbGetOne("select is_mapping from verifikasi_bpjs where sep='".$noSEP."' AND regpid=".$rscari->fields['regpid']);
        // $status_mapping = ($map=='t') ? 'TELAH DI MAPPING' : 'BELUM DI MAPPING';
        // $bg             = ($map=='t') ? '#0C0' : 'red';
        $status_mapping = ($cek_reg > 0) ? 'TELAH DI MAPPING' : 'BELUM DI MAPPING';
        $bg             = ($cek_reg > 0) ? '#0C0' : 'red';
      }

      $dispr	= '';
    }
  
    // END CARI REG RS
    $tpl->Assign(array(
      'VPASIEN'           => $pasien,
      'DISPR'             => $dispr,
      'BG'                => $bg,
      'REGPID'            => $regpid,
      'VRM'               => $this->get_medical_record_id($pid),
      'REGDATE'           => date('d M Y',strtotime($reg_date)),
      'VNOREG'            => $noreg,
      'DISDATE'           => $discharge_date,
      'POLITUJUAN'        => $politujuan,
      'STATUS_MAP'        => $status_mapping,
      'NOFOUNDSEP'        => $nosepfound,
      'DISP'              => $disp,
      'METHOD'            => $method,
      'UMURSEKARANG'      => $umur_sekarang,   
      'STATUSPESERTA'     => $statuspeserta,   
      'VSTATUSSERVER'     => $status_server,
      'TAT'               => date('d M Y',strtotime($tglTAT)),
      'TMT'               => date('d M Y',strtotime($tglTMT)),
      'DINSOS'            => $dinsos,
      'IURAN'             => $iuran,
      'SKTM'              => $noSKTM,
      'PRB'               => $prolanisPRB,
      'PISA'              => $pisa.' '.$pisa_desc,
      'NAMAPESERTA'       => $namaPeserta,
      'NOKARTU'           => $noKartu,
      'NMJNSPESERTA'      => $nmJenisPeserta,
      'NMKELAS'           => $nmKelas,
      'KDKELAS'           => $kdKelas,
      'KDPROV'            => $kdProvider,
      'NMPROV'            => $nmProvider,
      'VTGLCETAK'         => str_replace('00:00:00','',$tglcetak), 
      'VALAMATPROV'       => '',
      'ALMPROVIDER'       => '',
      'VTGLLAHIR'         => date('d M Y',strtotime($tglLahir)),
      'NIK'               => $nik,
      'SEX'               => $sex,
      'SEX2'              => ($sex=='P')?'Perempuan':'Laki Laki',
      'TLAHIR'            => date('d M Y',strtotime($tglLahir)),
      'TGLRUJUK'          => date('d M Y',strtotime($tglrujuk)),
      'VREADRUJ'          => $readonlyruj,
      'CARI'              => $cari,

      // DATA SEP
      'VNOSEP'            => $noSEP,
      'TGLSEP'            => date('d M Y',strtotime($tglSep)),
      'VDIAG'             => $diagnosa,
      'JENISP'            => $jnsPelayanan,
      'KELASRAWAT'        => (in_array($kelasrawat,array(1,2,3))) ? "Kelas $kelasrawat" : "-",
      'LAKALANTAS'        => $lakalantas,
      'VPOLY'             => $poli,
      'PENJAMIN'          => $penjamin,
      'poliEksekutif'     => ($poliEksekutif == '0') ? 'Tidak' : 'Ya',
      'NORUJUK'           => $noRujukan,
      'PERUJUK'           => $kdperujuk.' '.$nmperujuk,
      'VPULANG'           => date('d M Y',strtotime($tglpulang)),
      'VRUJUK'            => date('d M Y',strtotime($tglRujukan)),
      'TAGIHAN'           => $tagihan,
      'CATATAN'           => $catatan,
      
      'STATSEP'           => $statSep,
      'STATCOB'           => $statusCOB,
      
      'ASURANSI'          => $asuransi,
      'NORM'              => $noMr,
      'HAKKELAS'          => $hakKelas,
      'JNSPESERTA'        => $jnsPeserta,
      'TGLLAHIR'          => $tglLahir
    ));

    $this->tpl =& $tpl;
  }

  function sub_update_data_sep($base){
    $tpl          = $base->_get_tpl("bpjs/form_update_sep.html");
    $nosepfound   = '';
    $uid          = $this->uid;
    $timestmp     = time();
    $str          = $uid."&".$timestmp;
    $method       = $this->get_var('method');
    $sep          = trim($this->get_var('sep'));
    $uri          = $this->url;
    $completeurl  = $uri."SEP/".$sep;
    $response     = $this->_send_request_new($completeurl, $this->HashBPJS($base), $uid, $timestmp);
    
    // $this->myprint_r($response);

    if(!$response) {
      die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
    }

    $sql = "SELECT * , to_char(tgl_kejadian,'YYYY-mm-dd') AS tgl_kejadian, 
              to_char(tgl_rujukan,'YYYY-mm-dd') AS tgl_rujukan2
            FROM verifikasi_bpjs a 
              INNER JOIN regpatient b ON (a.regpid=b.regpid) 
              INNER JOIN person c ON (b.pid=c.pid) 
            WHERE a.sep='".$sep."'";
    $rs = $base->dbQuery($sql);
    
    $detail_req = json_decode($rs->fields['request_bpjs'], true);
    $detail_req = $detail_req['sep_vclaim_2.0']['request']['t_sep'];
    $asl_perujuk = intval(trim($detail_req['rujukan']['asalRujukan']));
    $ppkRujukan = $detail_req['rujukan']['ppkRujukan'];
    
    $arr_nm_perujuk  = $this->_cari_faskes($base,$ppkRujukan ,$asl_perujuk, true);
    $kd_perujuk = $arr_nm_perujuk['kode_faskes'];
    $nm_perujuk = $arr_nm_perujuk['nama_faskes'];

    // $detail_sep     = json_decode($response, true);
    $detail_sep     = $response;
    $codestatus     = $detail_sep['metaData']['code'];
    $message        = $detail_sep['metaData']['message'];
    $noKartu        = $detail_sep['response']['peserta']['noKartu'];
    $namaPeserta    = $detail_sep['response']['peserta']['nama'];
    $nmJenisPeserta = $detail_sep['response']['peserta']['jenisPeserta']['nmJenisPeserta'];
    $nmKelas        = $detail_sep['response']['peserta']['kelasTanggungan']['nmKelas'];
    $kdKelas        = $detail_sep['response']['peserta']['kelasTanggungan']['kdKelas'];
    $nik            = $detail_sep['response']['peserta']['nik'];
    $sex            = $detail_sep['response']['peserta']['sex'];
    $tglcetak       = $detail_sep['response']['peserta']['tglCetakKartu'];
    $tglLahir       = date('d-m-Y',strtotime(str_replace('00:00:00','',$detail_sep['response']['peserta']['tglLahir'])));
    $kdProvider     = $rs->fields['kdprovider'];//$detail_sep['response']['peserta']['provUmum']['kdProvider'];
    $nmProvider     = $detail_sep['response']['peserta']['provUmum']['nmProvider'];
    $umur_sekarang  = $detail_sep['response']['peserta']['umur']['umurSekarang'];
    $statuspeserta  = $detail_sep['response']['peserta']['statusPeserta']['keterangan'];
    $tglTAT         = $detail_sep['response']['peserta']['tglTAT'];
    $tglTMT         = $detail_sep['response']['peserta']['tglTMT'];
    $dinsos         = $detail_sep['response']['peserta']['dinsos'];
    $iuran          = $detail_sep['response']['peserta']['informasi']['iuran'];
    $noSKTM         = $detail_sep['response']['peserta']['informasi']['noSKTM'];
    $prolanisPRB    = $detail_sep['response']['peserta']['informasi']['prolanisPRB'];
    $pisa           = $detail_sep['response']['peserta']['pisa'];
    $kdDPJP         = $detail_sep['response']['dpjp']['kdDPJP'];
    $nmDPJP         = $detail_sep['response']['dpjp']['nmDPJP'];
    $hak_kelas      = trim(($detail_sep['response']['peserta']['hakKelas']),"Kelas ");
    $pembiayaan     = trim($detail_sep['response']['klsRawat']['pembiayaan']);
    
    if ($pisa=='1')
        $pisa_desc  = "PESERTA";
    if ($pisa=='2')
        $pisa_desc  = "SUAMI";
    if ($pisa=='3')
        $pisa_desc  = "ISTRI";
    if ($pisa=='4')
        $pisa_desc  = "ANAK";
    if ($pisa=='5')
        $pisa_desc  = "TAMBAHAN";
    if ($pisa=='A')
        $pisa_desc  = "ANAK";
    if ($pisa=='A1')
        $pisa_desc  = "ANAK PERTAMA";
    if ($pisa=='A2')
        $pisa_desc  = "ANAK KEDUA";
    if ($pisa=='A3')
        $pisa_desc  = "ANAK KETIGA";
    if ($pisa=='A4')
        $pisa_desc  = "ANAK KEEMPAT";
    if ($pisa=='A5')
        $pisa_desc  = "ANAK KELIMA";
    if ($pisa=='I')
        $pisa_desc  = "ISTRI";
    if ($pisa=='P')
        $pisa_desc  = "PESERTA";
    if ($pisa=='S')
        $pisa_desc  = "SUAMI";
    if ($pisa=='T')
        $pisa_desc  = "TAMBAHAN";
    if ($pisa=='T1')
        $pisa_desc  = "TANGGUNGAN PERTAMA";
    if ($pisa=='T2')
        $pisa_desc  = "TANGGUNGAN KEDUA";
    if ($pisa=='T3')
        $pisa_desc  = "TANGGUNGAN KETIGA";
    if ($pisa=='T4')
        $pisa_desc  = "TANGGUNGAN KEEMPAT";
    if ($pisa=='T5')
        $pisa_desc  = "TANGGUNGAN KELIMA";

    // DATA SEP
    $noSEP              = $detail_sep['response']['noSep'];
    $noMr               = $detail_sep['response']['peserta']['noMr'];
    $tglSep             = $detail_sep['response']['tglSep'];
    $jnsPelayanan       = $detail_sep['response']['jnsPelayanan'];
    $kdDiag             = $rs->fields['diagnosa_awal'];//$detail_sep['response']['diagAwal']['kdDiag'];
    $nmDiag             = $detail_sep['response']['diagnosa'];
    $lakalantas         = $detail_sep['response']['lakaLantas']['status'].' '.$detail_sep['response']['lakaLantas']['keterangan'];
    $lakalantas2        = $detail_sep['response']['lakaLantas']['status'];
    $lakalantas_a       = $detail_sep['response']['lakaLantas']['status'];
    $lakalantas_b       = $detail_sep['response']['lakaLantas']['keterangan'];
    $kelasrawat         = $detail_sep['response']['klsRawat']['kdKelas'].' '.$detail_sep['response']['klsRawat']['nmKelas'];
    $poliTujuan         = $rs->fields['poli_tujuan'];
    $poliTujuan_name    = $detail_sep['response']['poli'];
    $poliEksekutif      = $detail_sep['response']['poliEksekutif'];
    $asalRujukan        = $rs->fields['asal_rujukan'];
    $noRujukan          = $rs->fields['no_rujukan'];//$detail_sep['response']['noRujukan'];
    $kdperujuk          = $rs->fields['kdprovider'];
    $nmperujuk          = $rs->fields['nmprovider'];
    $tglpulang          = $detail_sep['response']['tglPulang'];
    $tglRujukan         = $rs->fields['tgl_rujukan2'];
    $tagihan            = $detail_sep['response']['byTagihan'];
    $catatan            = $detail_sep['response']['catatan'];
    $statSep            = $detail_sep['response']['statSep']['kdStatSep'].' '.$detail_sep['response']['statSep']['ketStatSep'].' '.$detail_sep['response']['statSep']['nmStatSep'];
    $statusCOB          = $detail_sep['response']['statusCOB']['kodeCOB'].' '.$detail_sep['response']['statusCOB']['namaCOB'];
    $katarak            = $detail_sep['response']['katarak'];
    
    $noskpd                 = $rs->fields['nosurat'];
    $tgl_kejadian           = $rs->fields['tgl_kejadian'];
    $keterangan_lakalantas  = $rs->fields['keterangan_lakalantas'];
    $suplesi                = $rs->fields['suplesi'];
    $nosepsuplesi           = $rs->fields['nosepsuplesi'];

    $penjaminid     = explode(",", $rs->fields['penjamin']);
    $chjaminan1     = $chjaminan2 = $chjaminan3 = $chjaminan4 = '';
    $array_jamin    = array();
    foreach($penjaminid as $key => $val) {
      $array_jamin[]  = $val;
    }

    $respenjaminlakalantas  = $base->dbQuery("SELECT nama_penjamin, kode_penjamin FROM penjamin_lakalantas  ORDER BY kode_penjamin asc ");
    //$penjaminlakalantas    = $respenjaminlakalantas->getMenu2('penjamin',$array_jamin,true, true, 0, 'id="penjamin"');
    $penjaminlakalantas     = $respenjaminlakalantas->getMenu2('penjamin',$penjaminid[0],true,true,0, 'class="textbox" id="penjamin"');
    $kdPropinsi   = $rs->fields['kdpropinsi'];
    $kdKabupaten  = $rs->fields['kdkabupaten'];
    $kdKecamatan  = $rs->fields['kdkecamatan'];

    // echo '<pre>';
    // print_r($detail_sep);
    // echo '</pre>';
    if($jnsPelayanan == 'Rawat Jalan') {
      $dranap     = 'disabled';
      $drajal     = 'selected';
      $disp_kelas = "display:none;";
    } else {
      $dranap     = 'selected';
      $drajal     = 'disabled';
      $disp_kelas = "";
    }

    if ($codestatus !='200') {
      $disp       = "none";
      $nosepfound = $codestatus.' '.$message;
    }
    
    $sql_pembiayaan  = "SELECT  'Pribadi' as nama,'1' as id
                        UNION ALL
                        SELECT  'Pemberi Kerja' as nama,'2' as id
                        UNION ALL
                        SELECT  'Asuransi Kesehatan Tambahan' as nama,'3' as id";
    $rs_pembiayaan = $base->dbquery($sql_pembiayaan);
    $cmb_pembiayaan = $rs_pembiayaan->getmenu2('pembiayaan', $pembiayaan, true, false, 0, 'class="textbox" style="'.$disp_kelas.'width:50%;" id="pembiayaan" disabled');
    
    //B: Display Form
    $did = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid={$rs->fields['regpid']}");
    $arr_not_poly = array(5,18);
    if(in_array($did,$arr_not_poly)) {
      $disp_not_poly      = "hidden";
      $disabled_not_poly  = "disabled";
		} else {
      $disp_not_poly      = "";
      $disabled_not_poly  = "";
    }

    $allow_edit = false;
    //E: Display Form
    
    $tpl->Assign(array(
      'SID'                 => MYSID,
      'DISP_NOT_POLY'       => $disp_not_poly,
      'DISABLED_NOT_POLY'   => $disabled_not_poly,
      'ALLOW_EDIT'          => $allow_edit ? '' : 'disabled',
      'CHKPOLIEXE1'         => ($poliEksekutif == '1') ? 'selected' : '',
      'CHKPOLIEXE2'         => ($poliEksekutif == '0') ? 'selected' : '',
      'chjaminan1'          => $chjaminan1,
      'chjaminan2'          => $chjaminan2,
      'chjaminan3'          => $chjaminan3,
      'chjaminan4'          => $chjaminan4,
  
      'LOKASI'              => $rs->fields['lokasilaka'],
      'chri'                => ($rs->fields['jenis_pelayanan']=='t') ? 'selected' : '',
      'chrj'                => ($rs->fields['jenis_pelayanan']=='f') ? 'selected' : '',
      'cheks1'              => ($rs->fields['eksekutif']=='1') ? 'selected' : '',
      'cheks2'              => ($rs->fields['eksekutif']=='0') ? 'selected' : '',
      'lakalantas1'         => ($rs->fields['lakalantas']=='1') ? 'checked' : '',
      'lakalantas2'         => ($rs->fields['lakalantas']=='0') ? 'checked' : '',
      'kdPropinsi'          => $kdPropinsi,
      'kdKabupaten'         => $kdKabupaten,
      'kdKecamatan'         => $kdKecamatan,
  
      'kl1'                 => ($rs->fields['nama_kelas_jaminan']=='1' || $rs->fields['nama_kelas_jaminan']=='KELAS I') ? 'selected' : '',
      'kl2'                 => ($rs->fields['nama_kelas_jaminan']=='2' || $rs->fields['nama_kelas_jaminan']=='KELAS II') ? 'selected' : '',
      'kl3'                 => ($rs->fields['nama_kelas_jaminan']=='3' || $rs->fields['nama_kelas_jaminan']=='KELAS III') ? 'selected' : '',
  
      'PENJAMINLAKALANTAS'  => $penjaminlakalantas,
      'poly'                => $poliTujuan,
      'poly2'               => $poliTujuan_name,
      'telppasien'          => $rs->fields['mobile_nr'],
      'TAT'                 => date('d M Y',strtotime($tglTAT)),
      'TMT'                 => date('d M Y',strtotime($tglTMT)),
      'DINSOS'              => $dinsos,
      'MR'                  => $noMr,
      'IURAN'               => $iuran,
      'SKTM'                => $noSKTM,
      'PRB'                 => $prolanisPRB,
      'PISA'                => $pisa.' '.$pisa_desc,
      'NAMAPESERTA'         => $namaPeserta,
      'NOKARTU'             => $noKartu,
      'NMJNSPESERTA'        => $nmJenisPeserta,
      'NMKELAS'             => $nmKelas,
      'KDKELAS'             => $kdKelas,
      'KDPROV'              => $kdperujuk,
      'NMPROV'              => $nmperujuk,
      'KD_PERUJUK'          => $kd_perujuk,
      'NM_PERUJUK'          => $nm_perujuk,
      'VTGLCETAK'           => str_replace('00:00:00','',$tglcetak), 
      'VALAMATPROV'         => '',
      'ALMPROVIDER'         => '',
      'VTGLLAHIR'           => $tglLahir,
      'NIK'                 => $nik,
      'SEX'                 => $sex,
      'SEX2'                => ($sex=='P') ? 'Perempuan' : 'Laki Laki',
      'TLAHIR'              => $tglLahir,
      'CHKFASKES1'          => ($asalRujukan == 1) ? 'selected' : '',
      'CHKFASKES2'          => ($asalRujukan == 2) ? 'selected' : '',
      'FASKESTXT'           => $asalRujukan,
      'TGLRUJUK'            => $tglRujukan,
      'CATATAN'             => $catatan,
      'VREADRUJ'            => $readonlyruj,
      'CARI'                => $cari,

      // DATA SEP
      'VNOSEP'            => $rs->fields['no_sep'],
      'SEP'               => $rs->fields['no_sep'],
      'TGLSEP'            => $tglSep,
      'VDIAG'             => $kdDiag,
      'VDIAG2'            => $kdDiag.' '.$nmDiag.'</b>',
      'JENISP'            => $jnsPelayanan,
      'KELASRAWAT'        => $kelasrawat,
      'LAKALANTAS'        => $lakalantas,
      'VPOLY'             => $dataP,
      'NORUJUK'           => $noRujukan,
      'PERUJUK'           => $kdperujuk.' '.$nmperujuk,
      'VPULANG'           => $tglpulang,
      'VRUJUK'            => $tglRujukan,
      'TAGIHAN'           => $tagihan,
      'CATATAN'           => $catatan,
      'STATSEP'           => $statSep,
      'STATCOB'           => $statusCOB,
      'DRANAP'            => $dranap,
      'DRAJAL'            => $drajal,
      'DISP_KELAS'        => $disp_kelas,
      'VTGLSEP'           => $tglSep,
      'LAKAA'             => ($lakalantas_a==0) ? 'checked' : '',
      'LAKAA2'            => ($lakalantas_a==1) ? 'checked' : '',
      'LAKAB'             => $lakalantas_b,
      'LAKALANTAS2'       => $lakalantas2,
      'CHKK1'             => ($kdKelas==1) ? 'selected' : 'disabled',
      'CHKK2'             => ($kdKelas==2) ? 'selected' : 'disabled',
      'CHKK3'             => ($kdKelas==3) ? 'selected' : 'disabled',

      'CHKKATARAK1'       => $katarak == 1 ? 'selected' : '',
      'CHKKATARAK0'       => $katarak == 0 ? 'selected' : '',
      'NOSKDP'            => $noskpd,
      'KODEDPJP'          => '',
      'VTGLKECELAKAAN'    => $tgl_kejadian,
      'VKETERANGAN'       => $keterangan_lakalantas,
      'VSUPLESI'          => $suplesi,
      'CHKSUPLESI1'       => $suplesi == 1 ? 'selected' : '',
      'CHKSUPLESI0'       => $suplesi == 0 ? 'selected' : '',
      'NOSEPSUPLESI'      => $nosepsuplesi,
      
      'KD_DPJP'           => $kdDPJP,
      'NM_DPJP'           => $nmDPJP,
      'HAK_KELAS'         => $hak_kelas,
      'VCBPEMBIAYAAN'     => $cmb_pembiayaan,
    ));

    $this->tpl =& $tpl;
  }

  function sub_act_update_data_sep($base){
    $no_sep = $this->get_var('sep','','txt');

    if($this->get_var('jp')==1){
      if($this->get_var('nmkelas') == '1'){
        $kelasnya   = 1;
      }else if($this->get_var('nmkelas') == '2'){
        $kelasnya   = 2;
      }else{
        $kelasnya   = 3;
      }
    }else{
      $kelasnya    = 3;
    }

    // $new_rujukan  = array(
      // 'asalRujukan' => '"'.$this->get_var('asalrujukan').'"',
      // 'tglRujukan'  => date('Y-m-d',strtotime($this->get_var('tgl_rujukan'))),
      // 'noRujukan'   => '"'.$this->get_var('no_rujukan').'"',
      // 'ppkRujukan'  => $this->get_var('perujuk_rs'),
    // );

    $new_poli = array(
      'tujuan'    => $this->get_var('poly'),
      'eksekutif' => $this->get_var('eksekutif') ,
    );

    $new_cob  = array(
      'cob' => $this->get_var('cob'),
    );

    $new_katarak  = array(
      'katarak' => $this->get_var('katarak'),
    );

    // $new_skdp = array(
      // 'noSurat'   => $this->get_var('noskdp'),
      // 'kodeDPJP'  => $this->get_var('kodeDPJP'),
    // );

    $new_jaminan   = array(
      'lakaLantas' => $this->get_var('lakalantas'),
      'penjamin'   => array(
        'tglKejadian' => ($this->get_var('lakalantas')==0) ? '' : $this->get_var('tgl_kejadian'),
        'keterangan'  => $this->get_var('keterangan'),
        'suplesi'     => array(
          'suplesi'      => $this->get_var('suplesi'),
          'noSepSuplesi' => $this->get_var('no_suplesi'),
          'lokasiLaka'   => array(
            'kdPropinsi'  => $this->get_var('provinsi'),
            'kdKabupaten' => $this->get_var('kabupaten'),
            'kdKecamatan' => $this->get_var('kecamatan'),                                                        
          )
        ),
      ),
    );
    
    $haknya  = $this->get_var('haknya');
    if(intval($this->get_var('haknya')) > intval($this->get_var('nmkelas'))){
      //naik kelas
      // echo 'masuk';
      $naiknya = $this->get_var('nmkelas');
    }else{
      $naiknya = '';
    }
    if($this->get_var('jp') == 1){
      $new_klsraw = array(
        'klsRawatHak' => $haknya,
        'klsRawatNaik' => $naiknya,
        'pembiayaan' => $this->get_var('pembiayaan'),
        'penanggungJawab' => $this->get_var('penanggungJawab'),
      );
    }else{
      $new_klsraw = array(
        'klsRawatHak' => $haknya,
        'klsRawatNaik' => '',
        'pembiayaan' => '',
        'penanggungJawab' => '',
      );
    }
    
    $data = array(
      'request' => array(
        't_sep' => array(
          'noSep'     => $no_sep ,
          'klsRawat'  => $new_klsraw,
          'noMR'      => '"' . $this->get_var('pid') . '"',
          'catatan'   => $this->get_var('catatan') ,
          'diagAwal'  => $this->get_var('diagnosa') ,
          'poli'      => $new_poli,
          'cob'       => $new_cob,
          'katarak'   => $new_katarak,
          'jaminan'   => $new_jaminan,
          'dpjpLayan' => $this->get_var('dpjpLayan') ,
          'noTelp'    => $this->get_var('notelp') ,
          'user'      => trim($this->S['userdata']->real_name),
        )
      )
    );

    // $this->myprint_r($data);
    // die();

    $data = json_encode($data);
    $data = str_replace('\n','',$data);
    $data = str_replace('\"','',$data);    // echo "<pre>";

    $uid = $this->uid;
    $timestmp = time();
    $str = $uid."&".$timestmp;
    $url  = $this->url;
    $completeurl = $url."SEP/2.0/update";

    $response    = $this->_send_request_put($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
    // $this->myprint_r($response);

    if($response==''){
      die($response);
    }

    // $data_peserta   = json_decode($response, true);
    $data_peserta   = $response;
    $codestatus     = $data_peserta['metaData']['code'];
    $message        = $data_peserta['metaData']['message'];
    $sep            = $data_peserta['response'];
    if($codestatus!=200){

      $data2        = array();
      $data2[]      = $codestatus;
      $data2[]      = $message;
      $data2[]      = $sep;

      $arr  = array(
        'hasil'                 => '0',
        'codestatus'            => $codestatus,
        'message'               => $message,
        'sep'                   => $sep,
      );
    }
    else
    {
      $data2        = array();
      $data2[]      = $codestatus;
      $data2[]      = $message;
      $data2[]      = $sep;
      $arr  = array(
        'hasil'                 => '1',
        'codestatus'            => $codestatus,
        'message'               => $message,
        'sep'                   => $sep,
      );
      //$base->db->debug =true;

      $sql = "SELECT * FROM verifikasi_bpjs WHERE sep='".$no_sep."'";
      $rs = $base->dbquery($sql);

      // $record['tgl_rujukan']  = date('Y-m-d',strtotime($this->get_var('tgl_rujukan')));
      // $record['no_rujukan']   = $this->get_var('no_rujukan');
      // $record['kdprovider']   = $this->get_var('perujuk_rs');

      // $record['nmProvider']   = $this->get_var('nmProvider');
      // $record['nmProvider']   = str_replace("\\", "", $record['nmProvider']);
      // $record['nmProvider']   = str_replace("'", "\'", $record['nmProvider']);

      $record['poli_tujuan']  = $this->get_var('poly');
      $record['eksekutif']    = $this->get_var('eksekutif');
      $record['cob']          = $cob;
      $record['lakalantas']   = $this->get_var('lakalantas');
      // $record['penjamin']     = str_replace('0,','',$this->get_var('penjamin'));
      $record['lokasilaka']   = $this->get_var('lokasilaka');

      if($kelasnya == '1'){
        $kelasnya   = 'KELAS I';
      }else if($kelasnya == '2'){
        $kelasnya   = 'KELAS II';
      }else{
        $kelasnya   = 'KELAS III';
      }

      $record['nama_kelas_jaminan']     = $kelasnya;
      $record['catatan']                = $this->get_var('catatan');
      $record['diagnosa_awal']          = $this->get_var('diagnosa');

      $record['katarak']                = $this->get_var('katarak');
      $record['tgl_kejadian']           = $this->get_var('tgl_kejadian');
      $record['keterangan_lakalantas']  = $this->get_var('keterangan');
      $record['suplesi']                = $this->get_var('suplesi');
      $record['nosepsuplesi']           = $this->get_var('nosepsuplesi');
      $record['kdpropinsi']             = $this->get_var('provinsi');
      $record['kdkabupaten']            = $this->get_var('kabupaten');
      $record['kdkecamatan']            = $this->get_var('kecamatan');
      // $record['nosurat']                = $this->get_var('noskdp');
      // $record['kodedpjp']               = $this->get_var('kodedpjp');
      $record['no_telp']                = $this->get_var('notelp');
      // $record['asal_rujukan']	          = $this->get_var('asalrujukan');

      $sql = $base->db->getUpdateSQL($rs,$record);

      //die($sql);

      $rss = $base->dbquery($sql);
    }
    $data = json_encode($data2);
    die($data);
  }
  
  /*B: Update tanggal pulang*/
  function _manual_update_tglplg($base,$sep,$statuspulang,$nosuratmeninggal,$tglMeninggal,$tglplg,$noLPManual){
      $timestmp     = time();
      $uid          = $this->uid;
      $uri          = $this->url;
      $completeurl	= $uri."/SEP/2.0/updtglplg";
      
      $sep2 = $this->get_var('sep',$sep,'txt');
      $statuspulang2 = $this->get_var('statuspulang',$statuspulang,'txt');
      $nosuratmeninggal2 = $this->get_var('nosuratmeninggal',$nosuratmeninggal,'txt');
      $tglMeninggal2 = $this->get_var('tglMeninggal',$tglMeninggal,'txt');
      $tglplg2 = $this->get_var('tglplg',$tglplg,'txt');
      $noLPManual2 = $this->get_var('noLPManual',$noLPManual,'txt');
      
      $data = array (
        'request' => array(
          't_sep' => array(
            'noSep'             => $sep2,
            'statusPulang'      => $statuspulang2,
            'noSuratMeninggal'  => $nosuratmeninggal2,
            'tglMeninggal'      => ($tglMeninggal2) ? date('Y-m-d',strtotime($tglMeninggal2)) : '',
            'tglPulang'         => date('Y-m-d',strtotime($tglplg2)),
            'noLPManual'        => $noLPManual2,
            'user'              => trim($this->S['userdata']->real_name),
          )
        )
      );

      $data = json_encode($data);

      $response   = $this->_send_request_put($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
      /*
      $this->myprint_r($completeurl);
      $this->myprint_r($data);
      $this->myprint_r($response);
      die();
       */
      // $decode     = json_decode($response, true);
      
      return ($response['metaData']);
  }

  function sub_update_tgl_pulang($base) {
    $sep = $this->get_var('sep','','txt');
    $act = $this->get_var('act');

    $tpl = $base->_get_tpl("bpjs/update_tgl_pulang.html");

    $sql_statuspulang  = "SELECT 'Atas Persetujuan Dokter' as nama,'1' as kode
                          UNION ALL
                          SELECT 'Atas Permintaan Sendiri' as nama,'3' as kode
                          UNION ALL
                          SELECT 'Meninggal' as nama,'4' as kode
                          UNION ALL
                          SELECT 'Lain-lain' as nama,'5' as kode";
    $rs_statuspulang = $base->dbquery($sql_statuspulang);
    $cb_statuspulang = $rs_statuspulang->getmenu2('statuspulang',$status,true,false,0,'class="textbox" id="statuspulang" style="width:auto;"');
    
    $tpl->assign(array(
      'SID'           => MYSID,
      'SEP'           => $sep,
      'VSTATUSPULANG' => $cb_statuspulang,
    ));
    
    if ($act == '2') {
      $statuspulang = $this->get_var('statuspulang','','txt');
      $nosuratmeninggal = $this->get_var('nosuratmeninggal','','txt');
      $tglMeninggal = $this->get_var('tglMeninggal','','txt');
      $tglplg = $this->get_var('tglplg','','txt');
      $noLPManual = $this->get_var('noLPManual','','txt');
      $response = $this->_manual_update_tglplg($base,$sep,$statuspulang,$nosuratmeninggal,$tglMeninggal,$tglplg,$noLPManual);
      
      // $this->myprint_r($response);
      die ("<script type='text/javascript'>alert('Response BPJS : [{$response['code']}] {$response['message']}');window.close();</script>");
    }
    
    $this->tpl = $tpl;
  }
  /*E: Update tanggal pulang*/
  
  function sub_hapus_sep($base,$sep,$regpid){
    // $base->db->debug = true;
    $timestmp   = time();
    $uid        = $this->uid;
		$ppk_pelayanan  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ppk_pelayanan_bpjs'");
		$sep_manual			= str_pad($ppk_pelayanan,19,'X',STR_PAD_RIGHT);
  
    $user_id      = $this->S['userdata']->pid;
    $str          = $uid."&".$timestmp;
    $uri          = $this->url;
    $completeurl  = $uri.'SEP/2.0/delete';
		
		$addRegpid = ($regpid != '') ? " and regpid=$regpid" : '' ;
    $delete_sep_backup = $base->dbQuery("delete from verifikasi_bpjs where sep='".$sep."' $addRegpid");
    $update_sep_backup = $base->dbQuery("update verifikasi_bpjs_backup set cancel_id=".$user_id ." where sep='".$sep."'");

		if($sep == $sep_manual) { //hapus sep_manual
			$response['metaData']['code'] = 200;
			$response = json_encode($response);
		} else {
			$data = array (
								'request' =>  array(
                  't_sep'  => array(
                    'noSep'        => $sep,
                    'user'         => $base->dbGetOne('select name_real from person where pid='.$user_id),
                  )
								)
							);
			
			$data = json_encode($data);
			
			$response    = $this->_send_request_delete($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
		}
		
    return $response;
  }
  
  function sub_hapus_sep_bpjs($base){
//	  $base->db->debug = 1;
    $sep        = $this->get_var('sep','','txt');

    // cek registrasi 
    $cek_reg    = $base->dbGetOne("select count(*) from regpatient where no_sep='".$sep."'");

    if ($cek_reg > 0){
      die("<script language='javascript'>alert('SEP TIDAK BISA DI HAPUS, SEP INI MASIH TERPAKAI DI REGISTRASI'); window.close();</script>");
    }
    
    $response   = $this->sub_hapus_sep($base,$sep,$regpid);
    // $decode     = json_decode($response, true);
    $decode     = $response;
    $xresponse  = $decode['response'];
    $xresponse  = $decode['response'];
    $xresponse  = $decode['metaData']['message'];

    print_r($response);
    die ("<script type='text/javascript'>alert('{$xresponse}');window.opener.location.reload();window.close();</script>");

    return $xresponse;
  }
  
  /*B : SEP Sususlan , Update dan Syncronize*/
  function _get_data_from_sep($base) /*{{{*/
  {
    $sep = trim($this->get_var('sepnya',$this->get_var('sep'),'txt'));
    $regpid = $this->get_var('regpid', 0, 'int');
    $pid = $this->get_var('pid',0,'int');
    $ppk_pelayanan = $base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'");

    $uid  = $this->uid;
    $uri  = $this->url;
    $pass = $this->secret;
    
    $completeurl  = $uri."SEP/".$sep;
    $timestmp     = time();
    $response     = $this->_send_request_new($completeurl, $this->HashBPJS($base, $uid,$pass), $uid, $timestmp);
    
    // $decode     = json_decode($response, true);
    $decode     = $response;
    $sep        = $decode['response']['noSep'];
    $codestatus = $decode['metaData']['code'];
    $message    = $decode['metaData']['message'];
    
    if ($codestatus != 200) {
      if(!is_numeric($codestatus)) $decode['metaData']['message'] = $codestatus;
      
      $data = $decode;
    } else {
      $data_sep = $decode['response'];    
    
      $mylist['poli_tujuan']          = ''; 
      $mylist['tgl_sep']              = $data_sep['tglSep'];
      $mylist['nama_peserta']         = $data_sep['peserta']['nama'];
      $mylist['nopeg']                = $data_sep['peserta']['noKartu'];
      $mylist['nik']              	  = '';
      $mylist['jenis_pelayanan']      = (strtoupper($data_sep['jnsPelayanan'])=='RAWAT INAP')?'1':'2';
      $mylist['no_rujukan']           = $data_sep['noRujukan'];
      $mylist['tlahir']               = $data_sep['peserta']['tglLahir'];
      $mylist['nmjnspeserta']         = $data_sep['peserta']['jnsPeserta'];
      $mylist['kdkelasTanggungan']	  = '';
      $mylist['nmkelasTanggungan']    = '';
      $mylist['kdProvider']           = '';
      $mylist['nmProvider']           = '';
      $mylist['tgl_rujukan']          = '';
      $mylist['diagnosa']             = $data_sep['diagnosa'];
      $mylist['nmDiag']               = '';
      $mylist['catatan']              = $data_sep['catatan'];
      $mylist['kelasRawat']           = strtoupper($data_sep['kelasRawat']);
      $mylist['poli']      			      = $data_sep['poli'];
      $mylist['poliEksekutif']        = $data_sep['poliEksekutif'];
      $mylist['penjamin']             = $data_sep['penjamin'];            
      $mylist['rm_peserta']           = $data_sep['peserta']['noMr'];
      $mylist['kelamin']              = $data_sep['peserta']['kelamin'];
      $mylist['haknya']               = strtoupper($data_sep['peserta']['hakKelas']);
      $mylist['asuransi']             = $data_sep['peserta']['asuransi'];
      $mylist['klsRawat_Hak']         = $data_sep['klsRawat']['klsRawatHak'];
      $mylist['klsRawat_Naik']        = $data_sep['klsRawat']['klsRawatNaik'];
      $mylist['klsRawat_pembiayaan']  = $data_sep['klsRawat']['pembiayaan'];
      $mylist['klsRawat_pj']          = $data_sep['klsRawat']['penanggungJawab'];
      $mylist['informasi']            = $data_sep['informasi'];
      $mylist['kdStatusKecelakaan']   = $data_sep['kdStatusKecelakaan'];
      $mylist['nmstatusKecelakaan']   = $data_sep['nmstatusKecelakaan'];
      $mylist['kdDPJP_layan']         = $data_sep['dpjp']['kdDPJP'];
      $mylist['nmDPJP_layan']         = $data_sep['dpjp']['nmDPJP'];
      $mylist['ktrl_noSurat']         = $data_sep['kontrol']['noSurat'];
      $mylist['ktrl_kdDokter']        = $data_sep['kontrol']['kdDokter'];
      $mylist['ktrl_nmDokter']        = $data_sep['kontrol']['nmDokter'];
      $mylist['laka_tglKejadian']     = $data_sep['lokasiKejadian']['tglKejadian'];
      $mylist['laka_kdProp']          = $data_sep['lokasiKejadian']['kdProp'];
      $mylist['laka_kdKab']           = $data_sep['lokasiKejadian']['kdKab'];
      $mylist['laka_kdKec']           = $data_sep['lokasiKejadian']['kdKec'];
      $mylist['laka_ketKejadian']     = $data_sep['lokasiKejadian']['ketKejadian'];
      $mylist['laka_lokasi']          = $data_sep['lokasiKejadian']['lokasi'];
      $mylist['cob']                  = $data_sep['cob'];
      $mylist['katarak']              = $data_sep['katarak'];
		
			/*B: Cari Diagnosa*/
			$arr_bpjs_diag = $this->_cari_diagnosa_bpjs($base,$mylist['diagnosa']);
			if (is_array($arr_bpjs_diag)){
				if($arr_bpjs_diag['diagnosa'][0]['kode'])
					$mylist['nmDiagnosa'] = $mylist['diagnosa'];
					$mylist['diagnosa'] = $arr_bpjs_diag['diagnosa'][0]['kode'];
			}
			/*E: Cari Diagnosa*/
			
			//B: Cari Poli
			$arr_bpjs_poli = $this->_cari_poli_bpjs($base,$mylist['poli']);
			if (is_array($arr_bpjs_poli)){
				if($arr_bpjs_poli['poli'][0]['kode']) {
					$mylist['poli_tujuan'] = $arr_bpjs_poli['poli'][0]['kode'];
				}
			}
			//E: Cari Poli
      
      //B: Cari rujukan
      /* 
        Info Faskes : 
        kata Fristian (org BPJS RS Masmitra)
        [08:53, 10/19/2020] +62 811-1221-190: 
        Igd : faskes perujuk kosong
        Rajal : faskes perujuk dari perujuk
        Ranap : faskes perujuknya rs masmitra
      */
      if($mylist['jenis_pelayanan'] == '1' || substr($mylist['no_rujukan'],0,8) == $ppk_pelayanan) { //Ranap or Rajal kontrol ke 1 pasca Ranap
        $data_faskes = $this->_cari_faskes($base,$ppk_pelayanan);
        if (count($data_faskes) > 0) {
          $aslProvider  = $data_faskes['asal_faskes'];
          $kdProvider   = $data_faskes['kode_faskes'];
          $nmProvider   = $data_faskes['nama_faskes'];
          $mylist['poli'] = '-';
        }
      } else if ($mylist['poli_tujuan'] == 'IGD') { //IGD
        $kdProvider = '';
        $nmProvider = '';
      } else if($data_sep['noRujukan'] != '') {
        $timestmp       = time();
        $completepeserta = $uri."Rujukan/RS/".$data_sep['noRujukan'];
        
        $response2 = $this->_send_request_new($completepeserta, $this->HashBPJS($base,$uid,$pass), $uid, $timestmp);

        // $detail_sep2  = json_decode($response2, true);
        $detail_sep2  = $response2;
        $codestatus2  = $detail_sep2['metaData']['code'];
        $message2     = $detail_sep2['metaData']['message'];
        
        $aslProvider  = $detail_sep2['response']['rujukan']['pelayanan']['kode'];
        $kdProvider   = $detail_sep2['response']['rujukan']['provPerujuk']['kode'];
        $nmProvider   = $detail_sep2['response']['rujukan']['provPerujuk']['nama'];
        $tglRujukan   = $detail_sep2['response']['rujukan']['tglKunjungan'];
        $noTelp			  = $detail_sep2['response']['rujukan']['peserta']['mr']['noTelepon'];
        
        if($codestatus2!=200){
          // echo 'Masuk 1';
          $ada_rujukan = false;
          $timestmp       = time();
          $completepeserta = $uri."Rujukan/".$data_sep['noRujukan'];
          $response2 = $this->_send_request_new($completepeserta, $this->HashBPJS($base,$uid,$pass), $uid, $timestmp);

          // $detail_sep2  = json_decode($response2, true);
          $detail_sep2  = $response2;
          $codestatus2  = $detail_sep2['metaData']['code'];
          $message2     = $detail_sep2['metaData']['message'];
      
          $aslProvider  = $detail_sep2['response']['rujukan']['pelayanan']['kode'];
          $kdProvider   = $detail_sep2['response']['rujukan']['provPerujuk']['kode'];
          $nmProvider   = $detail_sep2['response']['rujukan']['provPerujuk']['nama'];
          $tglRujukan   = $detail_sep2['response']['rujukan']['tglKunjungan'];
          $noTelp			  = $detail_sep2['response']['rujukan']['peserta']['mr']['noTelepon'];
          // $this->myprint_r($detail_sep2);
        } else {
          $ada_rujukan = true;
        }
      }
      $mylist['kdProvider'] = $kdProvider;
      $mylist['nmProvider'] = $nmProvider;
      
      $mylist['aslFaskesPerujuk']  = $aslProvider;
      $mylist['kdFaskesPerujuk']   = $kdProvider;
      $mylist['nmFaskesPerujuk']   = $nmProvider;
      $mylist['tglRujukan']        = $tglRujukan;
      //E: Cari rujukan
      
      //B: DPJP Layan
      if($mylist['nmDPJP_layan'] == '') {
        // $tipe_pelayanan = (strtoupper($data_sep['jnsPelayanan']) == 'RAWAT JALAN') ? 2 : 1; // 1. Rawat Inap, 2. Rawat Jalan
        $tipe_pelayanan = 1; // 1. Rawat Inap, 2. Rawat Jalan
        $tgl_pelayanan = $mylist['tgl_sep'];
        $kode_spesialis = $mylist['kdDPJP_layan'];
        
        $url_get_dokter_dpjp = $uri."referensi/dokter/pelayanan/{$tipe_pelayanan}/tglPelayanan/{$tgl_pelayanan}/Spesialis/{$kode_spesialis}";
        
        $dokter_dpjp = $this->get_dokter_dpjp($base, $url_get_dokter_dpjp, $uid);
        if(is_array($dokter_dpjp)) {
          foreach($dokter_dpjp as $key => $arr_dokter) {
            if($arr_dokter['kode'] == $kode_spesialis) {
              $mylist['nmDPJP_layan'] = $arr_dokter['nama'];
              break;
            }
          } 
        }
      }
      //E: DPJP Layan
      
      //B: Data lengkap peserta
      $timestmp       = time();
			$completepeserta = $uri."Peserta/nokartu/".$mylist['nopeg'] ."/tglSEP/".date('Y-m-d');
			$responsepeserta = $this->_send_request_new($completepeserta, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp);
      
			$detail_peserta  = $responsepeserta;
      $mylist['kdProvider']	= $detail_peserta['response']['peserta']['provUmum']['kdProvider'];
      $mylist['nmProvider']	= $detail_peserta['response']['peserta']['provUmum']['nmProvider'];
      $mylist['nik']				= $detail_peserta['response']['peserta']['nik'];
      $mylist['prolanisPRB']= $detail_peserta['response']['peserta']['informasi']['prolanisPRB'];
      $mylist['noTelp']     = $detail_peserta['response']['peserta']['mr']['noTelepon'];
      //E: Data lengkap peserta
      $mylist['prolanisPRB']= $detail_peserta['response']['peserta']['informasi']['prolanisPRB'];
      $mylist['data_sep'] = $decode;
      $mylist['data_sep2'] = $detail_sep2;
      
      $data['metaData']['code'] = 200;
      $data['response'] = $mylist;
    }
    
    return $data;
  } /*}}}*/
  
  function sub_get_data_from_sep2 ($base) /*{{{*/
  {
    $sepnya = trim($this->get_var('sepnya',$this->get_var('sep'),'txt'));
    $regpid = $this->get_var('regpid', 0, 'int');
    $pid = $this->get_var('pid',0,'int');
    $ppk_pelayanan = $base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'");

    $cek_double_reg = $base->dbGetOne("SELECT COUNT(regpid) FROM regpatient WHERE no_sep = '$sepnya' AND DATE(reg_date) = DATE(NOW())");
    if ($cek_double_reg > 0) {
      //sementara skip dulu
      // $result = json_encode($data);
      // $mylist['ada']         = 1;
      // $result = implode("|", $mylist);     
      // die($result);
    }
    
    $decode = $this->_get_data_from_sep($base);
    $sep        = $sepnya;
    $codestatus = $decode['metaData']['code'];
    $message    = $decode['metaData']['message'];
    
    if ($codestatus != 200) {
      $result = '201|'.$message;
    } else {
      // $this->myprint_r($decode);
      
      $mylist = $decode['response'];
      
      $result = implode("|", $mylist);
    
      /*B: Set Session untuk simpan ke table verifikasi_bpjs*/
      $new_klsraw = array(
        'klsRawatHak'     => $mylist['klsRawat_Hak'],
        'klsRawatNaik'    => $mylist['klsRawat_Naik'],
        'pembiayaan'      => $mylist['klsRawat_pembiayaan'],
        'penanggungJawab' => $mylist['klsRawat_pj'],
      );
      
      $new_rujukan  = array(
        'asalRujukan' => $mylist['aslFaskesPerujuk'],
        'tglRujukan'  => $mylist['tglRujukan'],
        'noRujukan'   => $mylist['no_rujukan'],
        'ppkRujukan'  => $mylist['kdFaskesPerujuk'],
      );
      
      $new_poli = array(
        'tujuan'    => $mylist['poli_tujuan'],
        'eksekutif' => $mylist['poliEksekutif'],
      );
      
      $new_cob  = array(
        'cob' => $mylist['cob'],
      );
      
      $new_katarak  = array(
        'katarak' => ($mylist['katarak'] != '1') ? 0 : 1,
      );
      
      $new_jaminan  = array(
        'lakaLantas' => $mylist['kdStatusKecelakaan'],
        'penjamin'  => array(
          'penjamin'    => $mylist['penjamin'],
          'tglKejadian' => $mylist['laka_tglKejadian'],
          'keterangan'  => $mylist['laka_ketKejadian'],
          'suplesi'     => array(
            'suplesi'      => '',
            'noSepSuplesi' => '',
            'lokasiLaka'   => array(
              'kdPropinsi'  => $mylist['laka_kdProp'],
              'kdKabupaten' => $mylist['laka_kdKab'],
              'kdKecamatan' => $mylist['laka_kdKec'],                                                        
            )
          ),
        ),
      );
      
      $new_skdp      = array(
        'noSurat'   => $mylist['ktrl_noSurat'],
        'kodeDPJP'  => $mylist['ktrl_kdDokter'],
      );
      
      $data = array (
        'request' => array(
          't_sep' => array(
            'noKartu'       => $mylist['nopeg'],
            'tglSep'        => $mylist['tgl_sep'],
            'ppkPelayanan'  => $ppk_pelayanan,
            'jnsPelayanan'  => $mylist['jenis_pelayanan'],
            'klsRawat'      => $new_klsraw,
            'noMR'          => $mylist['rm_peserta'],
            'rujukan'       => $new_rujukan,
            'catatan'       => $mylist['catatan'],
            'diagAwal'      => $mylist['diagnosa'],
            'poli'          => $new_poli,
            'cob'           => $new_cob,
            'katarak'       => $new_katarak,
            'jaminan'       => $new_jaminan,
            'tujuanKunj'    => '' ,
            'flagProcedure' => '',
            'kdPenunjang'   => '',
            'assesmentPel'  => '',
            'skdp'          => $new_skdp ,
            'dpjpLayan'     => $mylist['kdDPJP_layan'],
            'noTelp'        => $mylist['noTelp'],
            'user'          => trim($this->S['userdata']->real_name),
            'prolprb'       => $mylist['prolanisPRB'],
            'dpjpLayan_nma' => $mylist['nmDPJP_layan'],
            'diagnosa_nma'  => $mylist['nmDiagnosa'],
            'faskes_nma'    => $mylist['nmFaskesPerujuk'],
          )
        )
      );
      
      $data_sep = $mylist['data_sep'];
      $detail_sep2 = $mylist['data_sep2'];
      
      // var_dump($data_sep);      
      $data_informasi['data_tambahan']['prolanisPRB']	= $mylist['prolanisPRB'];
      $data_informasi['data_tambahan']['detail']	= $detail_sep2['response'];
      $data_informasi['verifikasi_bpjs'] = 'sep_susulan' ;
      
      $arr_request = $data;
      $arr_response['response'] = array_merge($data_sep,$data_informasi);
      
      UNSET($this->S['session_bpjs_new'][$pid]);
      $datax[$pid] = json_encode($arr_request);
      $this->S['session_bpjs_new'] = $datax;
      
      //bikin session response
      if($this->S['session_bpjs_response'][$pid] != NULL)UNSET($this->S['session_bpjs_response'][$pid]);
      if(!empty($arr_response['response'])) {
        $data_peserta2['sep_vclaim_2.0'] = $arr_response['response'];
        $datax2[$pid] = json_encode($data_peserta2);
      } else {
        $datax2 = array();
      }
      $this->S['session_bpjs_response'] = $datax2;
      /*E: Set Session untuk simpan ke table verifikasi_bpjs*/
    }
    
    die($result);
  } /*}}}*/
    
	function sub_detail_sep($base){
		// if($this->S['userdata']->pid == 1) $base->db->debug =true;

		$tpl            = $base->_get_tpl('bpjs/print_bpjs.html');
		$pid            = $this->get_var('pid');
		$regpid         = $this->get_var('regpid');
		$uid            = $this->uid;
		$pass           = $this->secret;
		$uri            = $this->url;
		$timestmp       = time();
		$method         = $this->get_var('method');
		$cari           = $this->get_var('cari');
		$status_backup  = $this->get_var('status_backup',2);
		$sep_old        = $this->get_var('sep_old');
		$sep            = $this->get_var('sep','','txt');
    $ppk_pelayanan  = $base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'");
    
    $cek_sep = $base->dbGetOne("SELECT r.no_reg FROM verifikasi_bpjs v, regpatient r WHERE v.regpid=r.regpid AND sep='$sep'");
    if($cek_sep != '') {
      /* $base->db->rollBackTrans();      
			$dtJSON = array(
				'ok' => 'failed',
        'msg' => 'SEP sudah digunakan pada registrasi '.$cek_sep.'!',
			);
        
      $data = json_encode($dtJSON);
      $data = str_replace('\n','',$data);
      $data = str_replace('\"','',$data);
      die($data); */
    }
    
		$completeurl    = "$uri"."SEP/".$sep;
		$response       = $this->_send_request_new($completeurl, $this->HashBPJS($base), $uid, $timestmp);
		
		if(!$response){
			die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
		} else {
      // $this->myprint_r($response);
      if($response['metaData']['code'] != 200) {
        $base->db->rollBackTrans();
        $dtJSON = array(
          'ok' => 'failed',
          'msg' => $response['metaData']['code'].' - '.$response['metaData']['message'],
        );
        
        $data = json_encode($dtJSON);
        $data = str_replace('\n','',$data);
        $data = str_replace('\"','',$data);
        die($data);
      }
    }

		// $detail_sep  = json_decode($response, true);
		$detail_sep = $response;
		$codestatus = $detail_sep['metadata']['code'];
		$message    = $detail_sep['metadata']['message'];
    $data_sep   = $detail_sep['response'];

		// $this->myprint_r($detail_sep);
		// die();

		// $base->db->debug = true;      
		$base->db->beginTrans();
		$catatan                  = $data_sep['catatan'];
		// $kdDiag                   = $data_sep['diagAwal']['kdDiag'];
		$nmDiag                   = $data_sep['diagnosa'];
		$dirujukRs                = $data_sep['dirujukRs'];
		$jnsPelayanan             = $data_sep['jnsPelayanan'];
		$kdKelas                  = $data_sep['klsRawat']['kdKelas'];
		$nmKelas                  = $data_sep['peserta']['hakKelas'];
		$noRujukan                = $data_sep['noRujukan'];
		$kdJenisPeserta           = $data_sep['peserta']['jenisPeserta']['kdJenisPeserta'];
		$nmJenisPeserta           = $data_sep['peserta']['jnsPeserta'];
		$kdkelasTanggungan        = $data_sep['peserta']['kelasTanggungan']['kdKelas'];
		//$nmkelasTanggungan        = $data_sep['peserta']['kelasRawat'];
		$nmkelasTanggungan        = $data_sep['kelasRawat'];
		$nama                     = $data_sep['peserta']['nama'];
		$nik                      = $data_sep['peserta']['nik'];
		$noKartu                  = $data_sep['peserta']['noKartu'];
		$pisa                     = $data_sep['peserta']['pisa'];
		$kdProvider               = $data_sep['peserta']['kdProvider'];
		$nmProvider               = $data_sep['peserta']['nmProvider'];
		$sex                      = $data_sep['peserta']['sex'];
		$tglCetakKartu            = $data_sep['peserta']['tglCetakKartu'];
		$tglLahir                 = $data_sep['peserta']['tglLahir'];
		$noMr										  = $data_sep['peserta']['noMr'];
		// $kdPoli                   = $data_sep['poliTujuan']['kdPoli'];
		// $nmPoli                   = $data_sep['poliTujuan']['nmPoli'];
		$nama_poli                = $data_sep['poli'];
		$provPelayanankdProvider  = $data_sep['provPelayanan']['kdProvider'];
		$provPelayanannmProvider  = $data_sep['provPelayanan']['nmProvider'];
		$provRujukankdProvider    = $data_sep['provRujukan']['kdProvider'];
		$provRujukannmProvider    = $data_sep['provRujukan']['nmProvider'];
		$statSepkdStatSep         = $data_sep['statSep']['kdStatSep'];
		$statSepnmStatSep         = $data_sep['statSep']['nmStatSep'];
		$tglPulang                = $data_sep['tglPulang'];
		$tglRujukan               = $data_sep['tglRujukan'];
		$tglSep                   = $data_sep['tglSep'];
		$katarak                  = $data_sep['katarak'];
		
		$noMr = intval(trim(str_replace("-","",$noMr)));
    
    //B: Cari rujukan
    if($data_sep['noRujukan'] != '') {
      $timestmp       = time();
      $completepeserta = $uri."Rujukan/RS/".$data_sep['noRujukan'];
      
      $response2 = $this->_send_request_new($completepeserta, $this->HashBPJS($base,$uid,$pass), $uid, $timestmp);

      // $detail_sep2  = json_decode($response2, true);
      $detail_sep2  = $response2;
      $codestatus2  = $detail_sep2['metaData']['code'];
      $message2     = $detail_sep2['metaData']['message'];
      
      $kdProvider   = $detail_sep2['response']['rujukan']['provPerujuk']['kode'];
      $nmProvider   = $detail_sep2['response']['rujukan']['provPerujuk']['nama'];
      $tglRujukan   = $detail_sep2['response']['rujukan']['tglKunjungan'];
      $noTelp			  = $detail_sep2['response']['rujukan']['peserta']['mr']['noTelepon'];
      
      if($codestatus2!=200){
        // echo 'Masuk 1';
        $timestmp       = time();
        $completepeserta = $uri."Rujukan/".$data_sep['noRujukan'];
        $response2 = $this->_send_request_new($completepeserta, $this->HashBPJS($base,$uid,$pass), $uid, $timestmp);

        // $detail_sep2  = json_decode($response2, true);
        $detail_sep2  = $response2;
        $codestatus2  = $detail_sep2['metaData']['code'];
        $message2     = $detail_sep2['metaData']['message'];
    
        $kdProvider   = $detail_sep2['response']['rujukan']['provPerujuk']['kode'];
        $nmProvider   = $detail_sep2['response']['rujukan']['provPerujuk']['nama'];
        $tglRujukan   = $detail_sep2['response']['rujukan']['tglKunjungan'];
        $noTelp			  = $detail_sep2['response']['rujukan']['peserta']['mr']['noTelepon'];
        // $this->myprint_r($detail_sep2);
      }
      
      if($codestatus2!=200){
        // echo 'Masuk 2';
        $timestmp       = time();
        $completepeserta = $uri."Rujukan/RS/Peserta/".$data_sep['peserta']['noKartu'];
        $response2 = $this->_send_request_new($completepeserta, $this->HashBPJS($base,$uid,$pass), $uid, $timestmp);

        // $detail_sep2  = json_decode($response2, true);
        $detail_sep2  = $response2;
        $codestatus2  = $detail_sep2['metaData']['code'];
        $message2     = $detail_sep2['metaData']['message'];
    
        $kdProvider   = $detail_sep2['response']['rujukan']['provPerujuk']['kode'];
        $nmProvider   = $detail_sep2['response']['rujukan']['provPerujuk']['nama'];
        $tglRujukan   = $detail_sep2['response']['rujukan']['tglKunjungan'];
        $noTelp			  = $detail_sep2['response']['rujukan']['peserta']['mr']['noTelepon'];
      }

      if($codestatus2!=200){
        // echo 'Masuk 3';
        $timestmp       = time();
        $completepeserta = $uri."Rujukan/Peserta/".$data_sep['peserta']['noKartu'];
        $response2 = $this->_send_request_new($completepeserta, $this->HashBPJS($base,$uid,$pass), $uid, $timestmp);

        // $detail_sep2  = json_decode($response2, true);
        $detail_sep2  = $response2;
        $codestatus2  = $detail_sep2['metaData']['code'];
        $message2     = $detail_sep2['metaData']['message'];
    
        $kdProvider   = $detail_sep2['response']['rujukan']['provPerujuk']['kode'];
        $nmProvider   = $detail_sep2['response']['rujukan']['provPerujuk']['nama'];
        $tglRujukan   = $detail_sep2['response']['rujukan']['tglKunjungan'];
        $noTelp			  = $detail_sep2['response']['rujukan']['peserta']['mr']['noTelepon'];
      }
    }
    //E: Cari rujukan
		
		$timestmp       = time();
		$completepeserta = $uri."Peserta/nokartu/".$data_sep['peserta']['noKartu']."/tglSEP/".date('Y-m-d');
		$responsepeserta = $this->_send_request_new($completepeserta, $this->HashBPJS($base,$uid,$pass), $uid, $timestmp);
		// $detail_peserta  = json_decode($responsepeserta, true);
		$detail_peserta  = $responsepeserta;
		
		$from_kartu = false;
		if($detail_peserta['metaData']['code']==200){
			// echo 'Masuk 4';
			$from_kartu = true;
			
			$detail_sep2		 = $detail_peserta;
			$codestatus2     = $detail_sep2['metaData']['code'];
			$message2        = $detail_sep2['metaData']['message'];
			$kdProviderPst   = $detail_sep2['response']['peserta']['provUmum']['kdProvider'];
			$nmProviderPst   = $detail_sep2['response']['peserta']['provUmum']['nmProvider'];
      $tglRujukan      = '';
			$noTelp					 = $base->dbGetOne("SELECT mobile_nr1 FROM person WHERE pid=$noMr");;
		}
		
		// $this->myprint_r($detail_sep);
		// $this->myprint_r($detail_sep2);
		
		/*B : Update prolanis*/
		$prolanisPRB = $detail_peserta['response']['peserta']['informasi']['prolanisPRB'];
		if(!$from_kartu) {
			$detail_sep2['response']['rujukan']['peserta']['informasi']['prolanisPRB'] = $prolanisPRB;
		}
		/*E : Update prolanis*/
		
		// $this->myprint_r($detail_sep);
		// $this->myprint_r($detail_sep2);
		
		$arr_bpjs_diag = $this->_cari_diagnosa_bpjs($base,$nmDiag);
		if (is_array($arr_bpjs_diag)){
			if($arr_bpjs_diag['diagnosa'][0]['kode'])
				$kdDiag = $arr_bpjs_diag['diagnosa'][0]['kode'];
				// $nmDiag = $kdDiag."-".$nmDiag;
		}
		
		$arr_bpjs_poli = $this->_cari_poli_bpjs($base,$nama_poli);
		if (is_array($arr_bpjs_poli)){
			if($arr_bpjs_poli['poli'][0]['kode'])
				$nama_poli = $arr_bpjs_poli['poli'][0]['kode'];
		}

		$sql = "SELECT nama_peserta,jenis_peserta,no_kartu,nama_kelas_jaminan,nik,kdprovider,nmprovider,
								tgl_lahir,no_rujukan,tgl_rujukan,jenis_pelayanan,diagnosa_awal,catatan,prolanis_prb,
								poli_tujuan,modify_id, modify_time,tgl_sep,sep,pid,response_bpjs, no_telp,
                kd_dpjp_layan,nm_dpjp_layan,diagnosa_name,katarak
						FROM verifikasi_bpjs WHERE regpid='".$regpid."'";
		$rs = $base->dbquery($sql);
		$jenspesertadb      = $base->dbGetOne("select jenis_peserta from verifikasi_bpjs where regpid='".$regpid."' AND sep='".$sep."'");
		$sql_reg = "select is_inpatient,pid from regpatient where regpid=".$regpid;
    $rs_reg = $base->dbquery($sql_reg); 
    $is_inpatient   = $rs_reg->fields['is_inpatient'];
    $pid            = $rs_reg->fields['pid'];
    
    if($kdProvider == '' && $nmProvider =='') {
		  if($rs->fields['kdprovider']!="" || $rs->fields['nmprovider']!=""){
			  //$kdProvider                     = $rs->fields['kdprovider'];
			  //$nmProvider                     = $rs->fields['nmprovider'];
		  }
    }
		
		$user_id = ($this->get_var('crontab') != 't') ? $this->S['userdata']->pid : 1;
		$sql_bu = "INSERT INTO verifikasi_bpjs_backup 
							 SELECT *,$status_backup,{$user_id},now() FROM verifikasi_bpjs WHERE regpid='$regpid'";
		$rs_bu = $base->dbQuery($sql_bu);
		
		if($nmkelasTanggungan == '1'){
			$nmkelasTanggungan   = 'KELAS I';
		}else if($nmkelasTanggungan == '2'){
			$nmkelasTanggungan   = 'KELAS II';
		}else if($nmkelasTanggungan == '3'){
			$nmkelasTanggungan   = 'KELAS III';
		}
		
		/*B :Info Faskes
			kata Fristian (org BPJS RS Masmitra)
			[08:53, 10/19/2020] +62 811-1221-190: 
			Igd : faskes perujuk kosong
			Rajal : faskes perujuk dari perujuk
			Ranap : faskes perujuknya rs masmitra
		*/
		if(strtoupper($jnsPelayanan)=='RAWAT INAP' || substr($noRujukan,0,8) == $ppk_pelayanan) { //Ranap
			$data_faskes = $this->_cari_faskes($base,$ppk_pelayanan);
			if (count($data_faskes) > 0) {
				$kdProvider = $data_faskes['kode_faskes'];
				$nmProvider = $data_faskes['nama_faskes'];
				$nama_poli = '-';
			}
		} else if ($nama_poli == 'IGD') { //IGD
			$kdProvider = '';
			$nmProvider = '';
		}
		//Rajal : ambil dari atas
		/*E :Info Faskes*/

		// $this->myprint_r($detail_sep);
		
		$data_informasi['data_tambahan']['from']	= ($from_kartu) ? 'kartu_peserta' : 'rujukan';
		$data_informasi['data_tambahan']['detail']	= $detail_sep2['response'];
		$data_informasi['verifikasi_bpjs'] = ($status_backup == '3') ? 'update_sep_manual' : 'syncronize_sep';
		$arr_response['response'] = array_merge($data_sep,$data_informasi);
		if(!empty($arr_response['response'])) {
			$data_peserta2['sep_vclaim_2.0'] = $arr_response['response'];
		} else {
			$data_peserta2 = array();
		}
		
    $dpjp_layan    = $data_sep['dpjp']['kdDPJP'];
    if($data_sep['dpjp']['nmDPJP'] != '') {
      $dpjp_layan_name = $data_sep['dpjp']['nmDPJP'];
    } else {
      // $tipe_pelayanan = (strtoupper($data_sep['jnsPelayanan']) == 'RAWAT JALAN') ? 2 : 1; // 1. Rawat Inap, 2. Rawat Jalan
      $tipe_pelayanan = 1; // 1. Rawat Inap, 2. Rawat Jalan
      $tgl_pelayanan = $data_sep['tglSep'];
      $kode_spesialis = $data_sep['dpjp']['kdDPJP'];
      
      $uid        = $this->uid;
      $uri        = $this->url;
      $url_get_dokter_dpjp = $uri."referensi/dokter/pelayanan/{$tipe_pelayanan}/tglPelayanan/{$tgl_pelayanan}/Spesialis/{$kode_spesialis}";
      
      $dokter_dpjp = $this->get_dokter_dpjp($base, $url_get_dokter_dpjp, $uid);
      if(is_array($dokter_dpjp)) {
        foreach($dokter_dpjp as $key => $arr_dokter) {
          if($arr_dokter['kode'] == $kode_spesialis) {
            $dpjp_layan_name = $arr_dokter['nama'];
            break;
          }
        } 
      }
    }    
		// $this->myprint_r($data_peserta2);
		
		// tutup update field yang ngga ada di response-nya 
		$record = array(
			'nama_peserta'	      => $nama,
			'jenis_peserta'	      => ($jenspesertadb)?$jenspesertadb:$kdJenisPeserta.' '.$nmJenisPeserta,
			'no_kartu'	          => $noKartu,
			'nama_kelas_jaminan'	=> strtoupper($nmkelasTanggungan),
			//'nik'	              => $nik,
			'kdprovider'	        => $kdProviderPst,
			'nmprovider'	        => $nmProviderPst,
			'tgl_lahir'	          => $tglLahir,
			//'tgl_rujukan'	      => $tglRujukan,
			// 'jenis_pelayanan'	    => ($is_inpatient=='f')?'f':'t',
			'jenis_pelayanan'	    => (strtoupper($jnsPelayanan)=='RAWAT INAP') ? 't' : 'f',
			'diagnosa_awal'	      => $kdDiag, // field diagnosa_awal itu isinya kode diagnosa, bukan nama diagnosa
      'diagnosa_name'       => $nmDiag,
			'catatan'	            => $catatan,
			//'poli_tujuan'	      => $kdPoli.' '.$nmPoli,
			'poli_tujuan'	        => $nama_poli,
			'sep'	        				=> $sep,                    
			'modify_id'	          => $this->S['userdata']->pid, 
			'tgl_sep'	            => date('Y-m-d',strtotime($tglSep)),
			'modify_time'	        => 'now()',
      'pid'                 => $noMr,
			'no_telp'							=> $noTelp,
			'prolanis_prb'				=> $prolanisPRB,
      'response_bpjs'       => json_encode($data_peserta2),
      'kd_dpjp_layan'       => $dpjp_layan,
      'nm_dpjp_layan'       => trim($dpjp_layan_name),
      'faskes_perujuk'      => $kdProvider,
      'faskes_perujuk_name' => trim($nmProvider),
      // 'katarak'             => ($katarak == '') ? 0 : 1,
			'katarak'             => @intval($katarak),
		);

    if($noRujukan != '') {
      $record['no_rujukan'] = $noRujukan;
    }

    if($tglRujukan != '') {
      $record['tgl_rujukan'] = $tglRujukan;
    }
		
		// $this->myprint_r($record);

    if($rs->EOF) {
      $record['regpid']     = $regpid;
      // $record['pid']        = $pid;
      $record['is_manual']  = 't';
      $record['create_id']  = $this->S['userdata']->pid;

      $sql = "SELECT * FROM verifikasi_bpjs WHERE 1=2";
      $rs = $base->dbQuery($sql);
      $sql_insert_sep     = $base->db->getInsertSQL($rs,$record);
      $ok                 = $base->dbquery($sql_insert_sep);
    } else {
		  $sql_update_sep     = $base->db->getUpdateSQL($rs,$record);  
		  $ok                 = $base->dbquery($sql_update_sep);
    }

		if($ok)
			$ok2  = $base->dbGetOne("update regpatient set no_sep='$sep', tgl_sep='".$tglSep."' where regpid=".$regpid);

		if($base->db->debug)
		{
				$base->db->rollBackTrans();
				die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/
	
		if($ok)
		{   
			$base->db->CommitTrans();      
			$dtJSON = array(
				'ok' => 'ok',
				'msg' => 'proses berhasil!',
			);
      
      $data = json_encode($dtJSON);
      $data = str_replace('\n','',$data);
      $data = str_replace('\"','',$data);
      die($data);

			die("<script language='javascript'>window.location.replace('index.php?mod=vclaim_nm&cmd=print_bpjs&regpid=".$regpid."')</script>");
			$error_msg = 'UPDATE SEP BERHASIL';
		}
		else
		{
			$base->db->rollBackTrans();     
			$error_msg = 'GAGAL UPDATE SEP';
		}	
	
		$sql = "SELECT b.*,to_char(b.tgl_lahir,'dd/mm/YYYY') as tgl_lahir_bpjs,
								(CASE WHEN c.sex='m' THEN  'L' ELSE 'P' END) AS sex,b.*,
								(CASE WHEN b.jenis_pelayanan='t' THEN  'Rawat Inap' ELSE 'Rawat Jalan' END) AS jenis_rawat,
								(CASE WHEN b.no_kartu='-' THEN a.nopeg ELSE b.no_kartu END) as no_kartu,
								(CASE WHEN b.nama_peserta='-'  THEN c.name_real WHEN  b.nama_peserta='' THEN c.name_real ELSE b.nama_peserta END) as nama_peserta,
								to_char(a.tgl_sep,'dd MON YYYY / HH24:MI:SS') as tgl_sep,a.current_dept_nr,d.name_formal, AGE(b.tgl_lahir) as umur,
								a.current_bed_nr,a.is_inpatient,a.referrer_dr, c.old_rm, a.no_reg,e.nama as nama_icd
						FROM regpatient a 
								LEFT JOIN verifikasi_bpjs b ON (a.regpid=b.regpid) 
								LEFT JOIN person c ON (a.pid=c.pid)
								LEFT JOIN department d ON (b.poli_tujuan=d.bpjs_dept_code)
								LEFT JOIN icd10 e ON (replace(e.kode,'.','')=b.diagnosa_awal)
						WHERE a.regpid='".$regpid."'"; 
		$rs = $base->dbQuery($sql);
		$umur = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs->fields['umur'])));

		$tpl->assign(array(
			'VRS'	          => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VNOSEP'	      => $sep,
			'VTGLSEP'	      => $tglSep,
			'VNOKARTU'	    => $noKartu,
			'VNOREG'	      => $rs->fields['no_reg'],
			'NMPESERTA'	    => $nama,
			'VLAHIR'	      => date('d-m-Y',strtotime(str_replace('00:00:00','',$tglLahir))),
			'VKELAMIN'	    => ($sex)?'Perempuan':'Laki Laki',
			'VPESERTA'	    => $rs->fields['jenis_peserta'],
			'VJNSRAWAT'	    => $rs->fields['jenis_rawat'],
			'VKRAWAT'	      => $rs->fields['nama_kelas_jaminan'],
			'VDIAG'	        => $rs->fields['diagnosa_awal'].' '.$rs->fields['nama_icd'],
			'VASAL'	        => ($rs->fields['nmprovider']=='')?$rs->fields['referrer_dr']:$rs->fields['nmprovider'],   
			'VCATATAN'	    => $rs->fields['catatan'],
			'VTUJUAN'	      => ($rs->fields['is_inpatient']=='f')?'Poli Tujuan':'Ruangan Tujuan',
			'VPOLY'	        => ($rs->fields['is_inpatient']=='f')?$base->dbgetOne("select a.name_formal from department a where a.did=".$rs->fields['current_dept_nr'])/*$rs->fields['name_formal']*/:$base->dbgetOne("select class_name ||' - '|| room_location from vhotel_allbed where hbid=".$rs->fields['current_bed_nr']),
			'VNOPID'	      => $this->get_medical_record_id($rs->fields['pid']),
			'VOLDRM'	      => ($rs->fields['old_rm']=='' || $rs->fields['old_rm']==0) ? "-" : $rs->fields['old_rm'],
			'UMUR'	        => $umur,
			'VREGPID'	      => $regpid,
			'COUNTER_PRINT'	=> $hasil_counter,
			'VNOW'	        => date_format(date_create($base->dbGetOne("SELECT now();")), 'd/m/Y H:i:s A'),   
			'VLOGIN'	      => $base->dbgetOne("SELECT name_real FROM person WHERE pid='".$this->S['userdata']->pid."'"),
			'SID'	          => MYSID,
		));

		$this->tpl = $tpl;
	}

  function sub_edit_sep($base)
  {
		// $base->db->debug = true;
    $sepnya = trim($this->get_var('sepnya'));
    $regpid = $this->get_var('regpid', 0);
    $pid  = $base->dbGetOne("select pid from regpatient where regpid=" . $regpid);
    $sql_regis    = "select a.* from v_regpatien_simple a where a.regpid=$regpid";
    $rs_regis = $base->dbQuery($sql_regis);

    $mylist['regpid'] = $regpid;
    $mylist['sepnya'] = $sepnya;

		/*
    $result = implode("|", $mylist);
    die($result);
		*/

    //$base->db->debug =true;
    # $cek     = $base->dbgetOne("select count(*) from verifikasi_bpjs where  sep='" . $sepnya . "' AND regpid=" . $regpid);
    $cek     = $base->dbgetOne("select count(*) from verifikasi_bpjs where regpid=" . $regpid);
    if ($cek == 0) {
      $ok1  = $base->dbQuery("update regpatient set no_sep='" . $sepnya . "' where regpid=" . $regpid);
      // $ok2  = $base->dbQuery("insert into verifikasi_bpjs (sep,pid,regpid,create_id,create_time) values ('" . $sepnya . "','" . $pid . "','" . $regpid . "','" . $this->S['userdata']->pid . "',now())");
    } else {
      $ok1  = $base->dbQuery("update regpatient set no_sep='" . $sepnya . "' where regpid=" . $regpid);
      $ok2  = $base->dbQuery("update verifikasi_bpjs set sep='" . $sepnya . "',pid='" . $pid . "', modify_id = ".$_SESSION['userdata']->pid.", modify_time = 'NOW()' where regpid=" . $regpid);
    }
    $mylist['regpid'] = $regpid;
    $mylist['sepnya'] = $sepnya;

    $result = implode("|", $mylist);
    die($result);
  }
  /*E : SEP Sususlan , Update dan Syncronize*/
	
  /*B : modul Print SEP*/
	function sub_print_bpjs_count($base)/*{{{*/
	{
		$array['create_id']     = $this->S['userdata']->pid;
		$array['regpid']        = $this->get_var('regpid');
		$sql                    = "SELECT * FROM history_print_sep WHERE 1=2";
		$rs                     = $base->dbquery($sql);
		$rs                     = $base->dbquery($base->db->getInsertSql($rs,$array));
	}/*}}}*/

  function sub_print_bpjs($base)/*{{{*/
  {
    $regpid         	= $this->get_var('regpid');
    $ifirmx         	= $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
    $pid            	= $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = ".$regpid);
    $print          	= $this->get_var('print','no');
    $ppk_pelayanan		= $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ppk_pelayanan_bpjs'");
		$sep_manual				= str_pad($ppk_pelayanan,19,'X',STR_PAD_RIGHT);
    $verifikasi_bpjs  = $this->get_var('verifikasi_bpjs');
    $makepdf          = $this->get_var('makepdf', 'no');
    $pid_login        = $this->get_var('pid_login', $this->S['userdata']->pid);
    
    $counter          = "SELECT count(A.regpid) FROM history_print_sep A WHERE A.regpid='$regpid'"; 
    $hasil_counter    = $base->dbGetOne($counter);
    
    /* if($print == 'yes'){
			$tpl            = $base->_get_tpl('bpjs/print_bpjs_2.html');
			$array['create_id']     = $this->S['userdata']->pid;
			$array['regpid']        = $regpid;
			$sql                    = "SELECT * FROM history_print_sep WHERE 1=2";
			$rs                     = $base->dbquery($sql);
			$rs                     = $base->dbquery($base->db->getInsertSql($rs,$array));
			$hasil_counter  = $hasil_counter + 1;
    }else{ */
      if($makepdf == 'ya'){
        $tpl = $base->_get_tpl('bpjs/print_bpjs_pdf.html');
      } else{
        $tpl = $base->_get_tpl('bpjs/print_bpjs.html');
      }        
			$hasil_counter+=1;
    // }
    
		// $base->db->debug = true;
		$sql = "SELECT b.*,to_char(b.tgl_lahir,'dd/mm/YYYY') as tgl_lahir_bpjs,
								(CASE WHEN c.sex='m' THEN  'Laki-laki' ELSE 'Perempuan' END) AS sex,b.*,
								(CASE WHEN b.jenis_pelayanan='t' THEN  'Rawat Inap' ELSE 'Rawat Jalan' END) AS jenis_rawat,
								(CASE WHEN b.no_kartu='-' THEN a.nopeg ELSE b.no_kartu END) as no_kartu,
								(CASE WHEN b.nama_peserta='-'  THEN c.name_real WHEN  b.nama_peserta='' THEN c.name_real ELSE b.nama_peserta END) as nama_peserta,
								to_char(a.tgl_sep,'dd MON YYYY / HH24:MI:SS') as tgl_sep,a.current_dept_nr,d.name_formal, AGE(b.tgl_lahir) as umur,
								a.current_bed_nr,a.is_inpatient,a.referrer_dr, c.old_rm, a.no_reg,e.nama as nama_icd,e.kode, get_name(a.doctor_id) AS doctor_name,b.nama_kelas_jaminan,(CASE WHEN a.is_inpatient is true THEN f.class_name ELSE d.name_formal END) as kelas_rawat
						FROM regpatient a 
								LEFT JOIN verifikasi_bpjs b ON (a.regpid=b.regpid) 
								LEFT JOIN person c ON (a.pid=c.pid)
								LEFT JOIN department d ON (b.poli_tujuan=d.bpjs_dept_code)
								--LEFT JOIN icd10 e ON (replace(e.kode,'.','')=b.diagnosa_awal)
								LEFT JOIN icd10 e ON (lower(e.nama)=lower(b.diagnosa_awal) OR (e.kode=b.diagnosa_awal))
								LEFT JOIN v_reg_bed_class f ON (a.regpid=f.regpid)
						WHERE a.regpid='".$regpid."'"; 
    $rs = $base->dbQuery($sql);

		// if($this->S['userdata']->pid==1) echo "<pre>$sql</pre>";
		
		$response_bpjs = $rs->fields['response_bpjs'];

		$umur = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs->fields['umur'])));
		
		if($rs->fields['poli_tujuan'] == 'IGD') {
			$faskes = '';
		} else {
			//$faskes = ($rs->fields['nmprovider']=='')?$rs->fields['referrer_dr']:$rs->fields['nmprovider'];
			$faskes = ($rs->fields['faskes_perujuk_name'] !='')?$rs->fields['faskes_perujuk_name']:$rs->fields['nmprovider'];
		}
    
    //B: cari data SEP dari WS VCLAIM 2.0
    $uid          = $this->uid;
    $uri          = $this->url;
    $timestmp     = time();
    $completeurl  = $uri."SEP/".$rs->fields['sep'];
    $response     = $this->_send_request_new($completeurl, $this->HashBPJS($base), $uid, $timestmp);
    
    $data_sep = $response['response'];
    // $this->myprint_r($data_sep);
    
    if(strtoupper($data_sep['jnsPelayanan']) == 'RAWAT JALAN') {
      if($data_sep['poli'] !='') {
        $poly = $data_sep['poli'];
      } else {
        $poly = $base->dbgetOne("select a.name_formal from department a where a.did=".$rs->fields['current_dept_nr']);
      }

			$kls_hak = $data_sep['peserta']['hakKelas'];
 
    } else {
      $poly = '-';
    }

    $kls_hak = $data_sep['peserta']['hakKelas'];

    if($rs->fields['nm_dpjp_layan'] != '') {
      $doctor_name = $rs->fields['nm_dpjp_layan'];
    } else if ($data_sep['dpjp']['nmDPJP'] != '') {
      $doctor_name = $data_sep['dpjp']['nmDPJP'];
    } else if ($data_sep['dpjp']['nmDPJP'] == '' && $data_sep['dpjp']['kdDPJP'] != '') {
      // $tipe_pelayanan = (strtoupper($data_sep['jnsPelayanan']) == 'RAWAT JALAN') ? 2 : 1; // 1. Rawat Inap, 2. Rawat Jalan
      $tipe_pelayanan = 1; // 1. Rawat Inap, 2. Rawat Jalan
      $tgl_pelayanan = $data_sep['tglSep'];
      $kode_spesialis = $data_sep['dpjp']['kdDPJP'];
      
      $uid        = $this->uid;
      $uri        = $this->url;
      $url_get_dokter_dpjp = $uri."referensi/dokter/pelayanan/{$tipe_pelayanan}/tglPelayanan/{$tgl_pelayanan}/Spesialis/{$kode_spesialis}";
      
      $dokter_dpjp = $this->get_dokter_dpjp($base, $url_get_dokter_dpjp, $uid);
      if(!empty($dokter_dpjp)) {
        $doctor_name = $rs->fields['doctor_name'];
        foreach($dokter_dpjp as $key => $arr_dokter) {
          if($arr_dokter['kode'] == $kode_spesialis) {
            $doctor_name = $arr_dokter['nama'];
            break;
          }
        } 
      } else {
        $doctor_name = $rs->fields['doctor_name'];
      }
    } else {
      $doctor_name = $rs->fields['doctor_name'];
    }
    
		$diagnosa = '';
    if($rs->fields['diagnosa_name'] != '' || $rs->fields['diagnosa_awal'] != '') {
			if ($rs->fields['diagnosa_awal']) $diagnosa .= $rs->fields['diagnosa_awal'] . ' - ';
      $diagnosa .= $rs->fields['diagnosa_name'];
    } else {
      $icd_data  =  $this->_cari_diagnosa_bpjs($base,$data_sep['diagnosa']);
      if (is_array($icd_data)){
        foreach ($icd_data['diagnosa'] as $i => $dataicd ){
          if($data_sep['diagnosa'] == str_replace(($dataicd['kode'].' - '),"",$dataicd['nama'])) {
            $diagnosa = $dataicd['nama'];
            break;
          }
        }
      }      
    }
    //E: cari data SEP dari WS VCLAIM 2.0
    
    $is_use_e_sep = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_e_sep'");
    $qr_data = $is_use_e_sep == 't' ? $rs->fields['no_kartu'] : '';
    $tpl->assign(array(
			'VRS'	          => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VNOSEP'	      => $rs->fields['sep'],
			'KET_PRB'	      => ($rs->fields['prolanis_prb'] != '' && strtoupper($rs->fields['prolanis_prb']) != 'NULL' ) ? "* PASIEN POTENSI PRB<br>" : "",
			'KET_KATARAK'	  => ($rs->fields['katarak'] == '1' ) ? "* PASIEN OPERASI KATARAK<br>" : "",
      'CHK_KATARAK'   => ($rs->fields['katarak'] == '1' ) ? "checked='checked'" : "",
      'VKATARAK'      => $rs->fields['katarak'],
      'BPJSID'        => $rs->fields['bpjsid'],
			'KET_SEP_MANUAL'=> ($rs->fields['sep'] == $sep_manual ) ? "* SEP MANUAL" : "",
			'DISP_CR_SEP'		=> ($rs->fields['sep'] == $sep_manual ) ? "" : "display:none;", 'DISP_SYNC_SEP'	=> ($rs->fields['sep'] == $sep_manual ) ? "display:none;" : "",
			'VTGLSEP'	      => str_replace("/ 00:00:00","",$rs->fields['tgl_sep']),
			'VNOKARTU'	    => $rs->fields['no_kartu'],
			'VNOREG'	      => $rs->fields['no_reg'],
			'VNOTELP'	      => $rs->fields['no_telp'],
			'NMPESERTA'	    => $rs->fields['nama_peserta'],
			'VLAHIR'	      => $rs->fields['tgl_lahir_bpjs'],
			'VPENJAMIN'	    => $penjamin,
			'VKELAMIN'	    => $rs->fields['sex'],
			'VPESERTA'	    => $rs->fields['jenis_peserta'],
      'VDOCTOR_NM'    => $doctor_name,
			'VJNSRAWAT'	    => $rs->fields['jenis_rawat'],
			'VKHAK'         => $kls_hak,
			'VKRAWAT'	      => $rs->fields['kelas_rawat'],
			'VKRAWAT'	      => ($rs->fields['jenis_pelayanan']=='t') ? $rs->fields['nama_kelas_jaminan'] : '-',
			'VDIAG'	        => $diagnosa,
			'VASAL'	        => $faskes,
			'VCATATAN'	    => $rs->fields['catatan'],
			'IS_MANUAL'	    => $rs->fields['is_manual'],
			// 'VTUJUAN'	      => ($rs->fields['is_inpatient']=='f')?'Sub/Spesialis':'Ruangan Tujuan',
			'VTUJUAN'	      => 'Sub/Spesialis',
			'VPOLY'	        => ($rs->fields['is_inpatient']=='f')?$poly : '-',
			'VNOPID'	      => $this->get_medical_record_id($rs->fields['pid']),
			'VOLDRM'	      => ($rs->fields['old_rm']=='' || $rs->fields['old_rm']==0) ? "-" : $rs->fields['old_rm'],
			'UMUR'	        => $umur,
			'VREGPID'	      => $regpid,
			'VPID'	      	=> $pid,
			'COUNTER_PRINT'	=> $hasil_counter,
			'VNOW'	        => date_format(date_create($base->dbGetOne("SELECT now();")), 'd/m/Y H:i:s A'),   
			///'VLOGIN'	      => $base->dbgetOne("SELECT name_real FROM person WHERE pid='".$pid_login."'"),
      'VPID_LOG'      => $pid_login,
			'SID'	          => MYSID,
			'DISP_MERGE'    => $this->get_var('is_merge')=='t' ? 'none' : '',
			// 'DISP_ESEP'			=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_e_sep'") != 't' ? 'none' : '',
			// 'HIDE_ESEP'			=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_e_sep'") == 't' ? 'none' : '',
      'QR_DATA'       => $qr_data,
     ));
     $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_update_katarak($base) /*{{{*/
  {
    $bpjsid = $this->get_var('bpjsid',0,'int');
    $katarak = $this->get_var('katarak',-1,'int');
    
    $ok = false;
    if($bpjsid > 0 and (in_array($katarak,array(0,1)))) {
      $ok = $base->dbQuery("UPDATE verifikasi_bpjs SET katarak=$katarak WHERE bpjsid=$bpjsid");
    }
    
    if($ok) {
      $msg = 'berhasil';
    } else {
      $msg = 'gagal';
    }
    
    die($msg);
  } /*}}}*/ 
  /*E : modul Print SEP*/
  
  /*B : Monitoring*/
  function sub_riwayat_pelayanan($base)
  {
    $dp = new dateparse;
    $tpl = $base->_get_tpl("bpjs/riwayat_pelayanan.html");
    $tpl->defineDynamicBlock('last_row');

    $cari       = trim($this->get_var('cari'));
    $tglMulai   = $this->get_var('tglMulai', date('01-m-Y'));
    $tglAkhir   = $this->get_var('tglAkhir', date('d-m-Y'));
    $tgl_mulai  = $dp->iddate2isodate($tglMulai);
    $tgl_akhir  = $dp->iddate2isodate($tglAkhir);
    $tpl->Assign(array(
      'CARI'        => $cari,
      'VTGL_MULAI'  => $tglMulai,
      'VTGL_AKHIR'  => $tglAkhir,
    ));
    
    if ($cari != '') {
      $uid                = $this->uid;
      $uri                = $this->url;
      $timestmp           = time();
      $completeurl_last   = $uri."monitoring/HistoriPelayanan/NoKartu/" . rawurlencode($cari) . "/tglMulai/$tgl_mulai/tglAkhir/$tgl_akhir";
      $response_last      = $this->_send_request_new($completeurl_last, $this->HashBPJS2($base), $uid, $timestmp);
      // $data_peserta_last  = json_decode($response_last, true);
      // var_dump($response_last);
      // $this->myprint_r($response_last);
      $data_peserta_last  = $response_last;

      $no = 1;
      $code =  $data_peserta_last['metaData']['code'];
      $list_histori = $data_peserta_last['response']['histori'];
      if ($code == 200 && is_array($list_histori)) {
        foreach ($list_histori as $i => $data) {
          $tgl_pulang = $data['tglPlgSep'];
          $tgl_pulang = date('Y', strtotime($tgl_pulang));
          $tgl_pulang = ($tgl_pulang == '1900') ? 'Aktif' : str_replace('00:00:00', '', $data['tglPlgSep']);
          $pelayanan  = ($data['jnsPelayanan'] == '1') ? 'Inap' : 'Jalan';
          $tpl->assignDynamic('last_row', array(
            'VNO'             => $no++,
            'VSEP'            => $data['noSep'],
            'VPPK_PELAYANAN'  => $data['ppkPelayanan'],
            'VJNSPELAYANAN'   => 'Rawat ' . $pelayanan,
            'NMPOLY'          => ($data['jnsPelayanan'] == '2') ? $data['poli'] : '-',
            'KELAS_RAWAT'     => ($data['jnsPelayanan'] == '1') ? $data['kelasRawat'] : '-',
            'VDIAG2'          => $data['diagnosa'],
            'VNO_RUJUKAN'     => $data['noRujukan'],
            'TGLPLG'          => ($data['tglPlgSep'] != '') ? dateparse::iddate2isodate($data['tglPlgSep']) : '',
            'TGLSEP'          => dateparse::iddate2isodate($data['tglSep']),
          ));
          $tpl->parseConcatDynamic('last_row');
        }

        $data_noka = $list_histori[0]['namaPeserta'];
        $data_noka .= " [ " . $list_histori[0]['noKartu'] . " ]";
      } else {
        $tpl->Assign('last_row', '<tr><td align=center colspan=10>' . $base->getLang('Tidak Ada Data') . '</td></tr>');
      }
    } else {
      $tpl->Assign('last_row', '<tr><td align=center colspan=10>' . $base->getLang('Tidak Ada Data') . '</td></tr>');
    }

    $tpl->assign(array(
      'DATA_NOKA'        => $data_noka,
    ));

    $this->tpl = &$tpl;
  }
  /*E : Monitoring*/
  
  function sub_sep_internal($base){
    // $base->db->debug =true;
    $tpl      = $base->_get_tpl("bpjs/sep_internal.html");
    $tpl->defineDynamicBlock('row');
    
    $login_button = $this->get_var('login_button');
    $no_sep   = $this->get_var('no_sep','','txt');
    $uid      = $this->uid;
    $timestmp = time();
    $secret   = $this->secret;
    $uri      = $this->url;
    
    if($login_button == '') {
      $tpl->assign('row', "<tr><td colspan='8' align='center'>" . $base->getLang('Silakan klik button "CARI" untuk menampilkan data.') . "</td></tr>");
    } else {
      $completeurl = $uri."SEP/Internal/".$no_sep;
      $response = $this->_send_request_get($completeurl, $this->HashBPJS($base, $uid,$secret) , $uid, $timestmp, $secret);
      
      if($response['response']['count']>0){
        $no=1;
        foreach ($response['response']['list'] as $key => $value) {
          $tpl->assignDynamic('row', array(
            'VNO'                   => $no++,
            'VNOSEP'                => $value['nosep'],
            'VNORUJUKANINTERNAL'    => $value['nosurat'],
            'VTANGGAL'              => $value['tglrujukinternal'],
            'VTUJUAN'               => $value['nmtujuanrujuk'],
            'VNAMADPJP'             => $value['nmdokter'],
            'VDIAGNOSA'             => $value['diagppk'],
            'VKODERUJUKANINTERNAL'  => $value['kdpolituj'],
          ));

          $tpl->parseConcatDynamic('row');
        }
      }else{
        $tpl->assign('row', "<tr><td colspan='8'>" . $base->getLang('Data tidak ditemukan') . "</td></tr>");
      }
    }
    
    $tpl->assign(array(
      'VNO_SEP'       => $no_sep,
    ));
    
    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_hapus_sep_internal($base){
    $no_sep   = $this->get_var('no_sep','','txt');
    $no_surat = $this->get_var('no_surat','','txt');
    $politujuan = $this->get_var('politujuan','','txt');
    $tglrujukaninternal = $this->get_var('tglrujukaninternal','','txt');
    
    $uid      = $this->uid;
    $timestmp = time();
    $secret   = $this->secret;
    $uri      = $this->url;
    $completeurl  = $uri."SEP/Internal/delete";
    $data = str_replace('\n', '', $data);
    $data = str_replace('\"', '', $data);
    
    $user = trim($this->S['userdata']->real_name);
    
    $data = array (
      'request' =>  array(
        't_sep'  => array(
          'noSep'              => $no_sep,
          'noSurat'            => $no_surat,
          'tglRujukanInternal' => $tglrujukaninternal,
          'kdPoliTuj'          => $politujuan,
          'user'               => $user,
        )
      )
    );
    
    $data = json_encode($data);
    $response = $this->_send_request_delete($completeurl, $this->HashBPJS($base) , $uid, $timestmp,$data, $secret);
    // myprint_r($response);
    
    if($response['metaData']['code']=='200'){
      echo "<script>alert('".$response['metaData']['code']."-".$response['metaData']['message']."');window.opener.location.reload();window.close();</script>";
    }else{
      echo "<script>alert('".$response['metaData']['code']."-".$response['metaData']['message']."');window.opener.location.reload();window.close();</script>";
    }
  }
  
  function sub_lembar_pengajuan_klaim($base)
  {
    //$base->db->debug =true;
    $tpl    = $base->_get_tpl("bpjs/lpk.html");
    $tpl->defineDynamicBlock('row');
    
    $cari   = $this->get_var('cari');
    $start  = $this->get_var('tgl1',date('d-m-Y'));   
    $end    = $this->get_var('tgl2',date('d-m-Y')); 
    $tipe   = $this->get_var('tipe'); 
    $sudah  = $this->get_var('sudah');

    $filter = '';
    if($tipe!='') $filter .= " AND a.is_inpatient='".$tipe."'";
    if($sudah!=''){
      if($sudah=='t'){
        $filter .= " AND d.lpkid NOTNULL";
      }else{
        $filter .= "AND d.lpkid IS NULL";
      }
    }
    
    $sql = "SELECT a.regpid,c.name_real,
              b.no_kartu,
              b.sep,
              date (a.reg_date) as reg_date,
              date (a.discharge_date) as discharge_date,
              d.lpkid
            FROM regpatient a
              INNER JOIN verifikasi_bpjs b ON (a.regpid = b.regpid)
              INNER JOIN person c ON (a.pid = c.pid)
              LEFT JOIN lpk d ON (a.regpid=d.regpid)
            WHERE DATE (a.reg_date) BETWEEN DATE ('$start') AND DATE ('$end')
              AND a.is_discharged ='t'
              $filter";

    $rs = $base->dbQuery($sql);
    $no = 1;

    if($rs->EOF){
      $tpl->Assign(array(
        'row' => '<tr><td colspan=5 align=center>Tidak Ada Data</td></tr>',
      ));        
    }

    while (!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
        'VNO'       => $no++,
        'VRM'       => $this->get_medical_record_id($rs->fields['pid']),
        'VNAMA'     => $rs->fields['name_real'],
        'VNOKA'     => $rs->fields['no_kartu'],
        'VSEP'      => $rs->fields['sep'],
        'TGLMASUK'  => $rs->fields['reg_date'],
        'TGLKELUAR' => $rs->fields['discharge_date'],
        'REGPID'    => $rs->fields['regpid'],
        'STATUS'    => $alamat,
        'LPK'		    => ($rs->fields['lpkid']!='')?'<b>Sudah Dibuat LPK</b>':'<p style="color:red">Belum Dibuat LPK</p>'
      ));

      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $tpl->assign(array(
      'tgl1'  => $start,
      'tgl2'  => $end,
      'SEP'   => $this->get_var('sep'),
      'CHTRI' => ($tipe=='t')?'selected="selected"':'',
      'CHTRJ' => ($tipe=='f')?'selected="selected"':'',
      'CHS'   => ($sudah=='t')?'selected="selected"':'',
      'CHB'   => ($sudah=='f')?'selected="selected"':'',
    ));
    
    $this->tpl =& $tpl;
  }

  function sub_detail_lpk($base){
    // $base->db->debug =true;
    $tpl  = $base->_get_tpl("bpjs/detail_lpk.html");
    $cari = $this->get_var('cari');
    $regpid = $this->get_var('regpid');   

    $sql = "SELECT a.pid,a.regpid,c.name_real,d.*,
              b.no_kartu,
              b.sep,
              date (a.reg_date) as reg_date,
              date (a.discharge_date) as discharge_date
            FROM regpatient a
              INNER JOIN verifikasi_bpjs b ON (a.regpid = b.regpid)
              INNER JOIN person c ON (a.pid = c.pid)
              LEFT JOIN lpk d ON (a.regpid = d.regpid)
            WHERE 1=1 --AND a.is_discharged ='t'
              AND a.regpid=".$regpid."";

    $rs = $base->dbQuery($sql);

    $rs_tindakLanjut  = $base->dbQuery("SELECT 'Diperbolehkan Pulang' as tindaklanjutname,1 as tindaklanjutkode
                                        UNION ALL
                                        SELECT 'Pemeriksaan Penunjang' as tindaklanjutname,2 as tindaklanjutkode
                                        UNION ALL
                                        SELECT 'Dirujuk Ke' as tindaklanjutname,3 as tindaklanjutkode
                                        UNION ALL
                                        SELECT 'Kontrol Kembali' as tindaklanjutname,4 as tindaklanjutkode
                                        ");

    $cb_tindakLanjut = $rs_tindakLanjut->getMenu2('tindaklanjut', $rs->fields['tindak_lanjut'], true, false, 0, 'class="textbox"  id="tindaklanjut"');

    $rs_icd10     = $base->dbQuery("SELECT b.icdid,b.kode,b.nama,a.is_utama from patient_icd a inner join icd10 b ON (a.icdid=b.icdid) where regpid=".$regpid." order by urut asc,is_utama desc");
    $icdview      = '';
    $icdsend      = '';
      
    while (!$rs_icd10->EOF)
    {  
      if ($rs_icd10->fields['is_utama'] =='t'){
        $icdx     = 'Utama';
      }else{
        $icdx     = 'Sekunder';
      }
      $icdview  .= '<div style="padding:10px; width:97%; margin-left:2%; border-bottom:#666 solid 1px;">'.$rs_icd10->fields['nama'].'  <b>'.$rs_icd10->fields['kode'].'</b><i style=" color:#999; margin-left:1%">'.$icdx.'</i></div>
                 ';
      $icdsend  .= $rs_icd10->fields['kode']."-";

      $rs_icd10->moveNext();
    }
    $icdview      .= '';
    $icdsend      .= '-';
    $icdsend  = str_replace('--','',$icdsend);
    $sql_diag9  = "SELECT b.code , b.str
                            FROM patient_icd9 a
                            LEFT JOIN icd9_rel b ON (a.aui=b.aui) WHERE a.regpid=".$regpid."";
    $rsx9                = $base->dbQuery($sql_diag9);
    $icd9view     = '';
    $icd9send     = '';
    while (!$rsx9->EOF)
    {
      $icd9view  .= '<div style="padding:10px; width:97%; margin-left:2%; border-bottom:#666 solid 1px;">'.$rsx9->fields['str'].'  <b>'.$rsx9->fields['code'].'</b></div>';
      $icd9send  .= $rsx9->fields['code']."-";
      $rsx9->moveNext();
    }

    $icd9send      .= '-';
    $icd9send      = str_replace('--','',$icd9send);

    $tpl->assign(array(
      'PID'                   => $rs->fields['pid'],
      'VNAMA'                 => $rs->fields['name_real'],
      'VNOKA'                 => $rs->fields['no_kartu'],
      'SEP'                   => $rs->fields['sep'],
      'TGLMASUK'              => $rs->fields['reg_date'],
      'TGLKELUAR'             => $rs->fields['discharge_date'],
      'REGPID'                => $rs->fields['regpid'],
      'POLI'                  => $rs->fields['poli'],
      'POLITEXT'              => $rs->fields['politext'],
      'TINDAKLANJUT'          => $cb_tindakLanjut,
      'RUANGRAWAT'            => $rs->fields['ruangrawat'],
      'RUANGRAWATTEXT'        => $rs->fields['ruangrawattext'],
      'KELASRAWAT'            => $rs->fields['kelasrawat'],
      'KELASRAWATTEXT'        => $rs->fields['kelasrawattext'],
      'SPESIALISTIK'          => $rs->fields['spesialistik'],
      'SPESIALISTIKTEXT'      => $rs->fields['spesialistiktext'],
      'CARAKELUAR'            => $rs->fields['cara_keluar'],
      'CARAKELUARTEXT'        => $rs->fields['carakeluartext'],
      'KONDISIPULANG'         => $rs->fields['kondisi_pulang'],
      'KONDISIPULANGTEXT'     => $rs->fields['pascapulangtext'],
      'REGPID'                => $regpid,
      'LPKID'                 => $rs->fields['lpkid'],
      'KDPROV'                => $rs->fields['dirujuk_ke'],
      'NMPROV'                => $rs->fields['nmprovider'],
      'DIAGNOSA'              => $rs->fields[''],
      'DIAGNOSATEXT'          => $rs->fields[''],
      'PROCEDURE'             => $rs->fields[''],
      'PROCEDURETEXT'         => $rs->fields[''],
      'DIAGNOSA'              => $icdview,
      'DIAGNOSASEND'          => $icdsend,
      'PROCEDURE'             => $icd9view,
      'PROCEDURESEND'         => $icd9send,

      'TGLKONTROL'            => date('Y-m-d',strtotime($rs->fields['tgl_kontrol'])),
      'POLIKONTROL'           => $rs->fields['polikontrol'],
      'POLIKONTROLTEXT'       => $rs->fields['polikontroltext'],
      'DOKTER'                => $rs->fields['dpjp'],
      'DOKTERTEXT'            => $rs->fields['doktertext'],
    ));

    $this->tpl =& $tpl;
  }
  
  /*B : Insert - Update DB verifikasi_bpjs*/
  function _add_for_bpjs($base,$pid,$regpid,$ifirm) {
		// if($this->S['userdata']->pid == 1) $base->db->debug =true; 
		// MULAI : ==> DIKDIK NAMBAHIN BUAT VERIFIKASI BPJS / GENERATE SEP 3 FEBRUARI 2014

		$session_bpjs_new     = $this->S['session_bpjs_new'][$pid];
		$session_bpjs_new     = json_decode($session_bpjs_new,true);
		$session_bpjs_new     = $session_bpjs_new['request']['t_sep'];
		
		$session_bpjs_request	  = $this->S['session_bpjs_request'][$pid];
		$session_bpjs_response	= $this->S['session_bpjs_response'][$pid];
		$bpjs_response_dec   		= json_decode($session_bpjs_response,true);
		$bpjs_response_dec     	= $bpjs_response_dec['sep_vclaim_2.0'];
		
		// $this->myprint_r($session_bpjs_new);
		// $this->myprint_r($session_bpjs_response);
		$verifikasi_bpjs	= ($bpjs_response_dec['verifikasi_bpjs'] == 'sep_susulan' ) ? $bpjs_response_dec['verifikasi_bpjs'] : $this->get_var('verifikasi_bpjs');
		
		$edit_penjamin = 'verifikasi';
		
		$ppk_pelayanan  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ppk_pelayanan_bpjs'");
		$sep_manual			= str_pad($ppk_pelayanan,19,'X',STR_PAD_RIGHT);
		
		$login_id = $this->S['userdata']->pid;
    
    $prolanisPRB = $bpjs_response_dec['informasi']['prolanisPRB']; //dari create sep normal
    
    if($prolanisPRB == '') {
      $prolanisPRB = $$prolanisPRB = ['data_tambahan']['prolanisPRB'];
    }
    
    if($prolanisPRB == '') {
      $prolanisPRB = $bpjs_response_dec['data_tambahan']['detail']['rujukan']['peserta']['informasi']['prolanisPRB']; //dari sep susulan data rujukan
    }
    if($prolanisPRB == '') {
      $prolanisPRB = $bpjs_response_dec['data_tambahan']['detail']['peserta']['informasi']['prolanisPRB']; //dari sep susulan kartu pasien
    }
    
    $klsRawatHak      = $session_bpjs_new['klsRawat']['klsRawatHak'];
    $pembiayaan		    = $session_bpjs_new['klsRawat']['pembiayaan'];
    $pembiayaan		    = ($pembiayaan == '') ? "NULL" : $pembiayaan;
    $penanggungJawab  = $session_bpjs_new['klsRawat']['penanggungJawab'];
    $tujuanKunj		    = $session_bpjs_new['tujuanKunj'];
    $flagProcedure	  = $session_bpjs_new['flagProcedure'];
    $kdPenunjang	    = $session_bpjs_new['kdPenunjang'];
    $assesmentPel	    = $session_bpjs_new['assesmentPel'];
    
    $kd_dpjp_layan = trim($session_bpjs_new['dpjpLayan']);
    $nm_dpjp_layan = str_replace("'","`",trim($session_bpjs_new['dpjpLayan_nma']));
    
    $nm_diagnosa = str_replace("'","`",trim($session_bpjs_new['diagnosa_nma']));
    
    $faskes     = $session_bpjs_new['rujukan']['ppkRujukan'];
    $faskes_nma = str_replace("'","`",trim($session_bpjs_new['faskes_nma']));
		
		if($verifikasi_bpjs=='ok'){
			$cek_double = $base->dbGetOne("select count(*) from verifikasi_bpjs where regpid=".$regpid);
			if ($cek_double > 0){
				$del = $base->dbQuery("delete from verifikasi_bpjs where regpid=".$regpid);
			}
			
			$telp 		    = $base->dbgetOne("update person set mobile_nr1='".$session_bpjs_new['noTelp']."' WHERE pid=".$pid);
			$namapeserta	= pg_escape_string($this->get_var('namapeserta'));
			$nmjnspeserta	= $this->get_var('nmjnspeserta');
			$lakalantas	  = ($session_bpjs_new['jaminan']['lakaLantas'])?$session_bpjs_new['jaminan']['lakaLantas']:0;
			$lokasiLaka	  = $session_bpjs_new['jaminan']['lokasiLaka'];
			$penjamin     = $session_bpjs_new['jaminan']['penjamin']['penjamin'];
			$polieks      = ($session_bpjs_new['poli']['eksekutif'])?$session_bpjs_new['poli']['eksekutif']:0;
			$tglSep       = ($session_bpjs_new['tglSep'])?"'".$session_bpjs_new['tglSep']."'":'null';
			$nokartu	    = $this->get_var('nokartu');
			
			$nmkelas	= $this->get_var('nmkelas');
			//$session_bpjs_new['klsRawat'];
			//$nmkelas    = str_replace('"','',$session_bpjs_new['klsRawat']);
			if($nmkelas=='1')
				$nmkelas = 'KELAS I';
			if($nmkelas=='2')
				$nmkelas = 'KELAS II';
			if($nmkelas=='3')
				$nmkelas = 'KELAS III';

			$nik               = $this->get_var('nik');
			$sep               = ($this->get_var('no_sjp'))?$this->get_var('no_sjp'):$this->get_var('no_sep');
			$kdProvider        = $this->get_var('kdProvider');
			$nmProvider        = $this->get_var('nmProvider');
			$nmProvider        = str_replace("\\","",$nmProvider);
			$nmProvider        = str_replace("'"," ",$nmProvider);
			$bypass            = ($this->get_var('bypass')=='')?'f':$this->get_var('bypass');
			$tgl_lahirbpjs     = ($this->get_var('tgl_lahirbpjs')!='')?$this->get_var('tgl_lahirbpjs'):$base->dbgetOne("SELECT date_birth FROM person where pid='".$pid."'");
			$is_manual         = ($this->get_var('is_manual')!='t')?'f':$this->get_var('is_manual');
			// $no_rujukan        = $this->get_var('no_rujukan');
			$no_rujukan        = str_replace('"','',$session_bpjs_new['rujukan']['noRujukan']);
			$tgl_rujukan       = ($this->get_var('tgl_rujukan'))?"'".$this->get_var('tgl_rujukan')."'":'null';
			$jenis_pelayanan	 = ($this->get_var('jenis_pelayanan')=='1')?'t':'f' ;
			$diagnosa_awal     = str_replace("'","''",$this->get_var('diagnosa_awal'));
			$catatan_bpjs      = $this->get_var('catatan_bpjs');
			$catatan_bpjs      = str_replace("'","''",$catatan_bpjs);
			$catatan_bpjs      = str_replace("\'","",$catatan_bpjs);
			$poli_tujuan       = $this->get_var('poli_tujuan');
			$bpjsid            = $base->dbGetOne("select nextval('verifikasi_bpjs_bpjsid_seq')");
			$noreg             = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='".$regpid."'");
			$update_nosjp      = $base->dbQuery("UPDATE regpatient SET no_sep='".$sep."',tgl_sep=$tglSep WHERE regpid='".$regpid."'");

			$katarak	= $session_bpjs_new['katarak']['katarak'];
			if($katarak=='') $katarak = 0;
			$tgl_kejadian			= $session_bpjs_new['jaminan']['penjamin']['tglKejadian'];
			if($tgl_kejadian =='') $tgl_kejadian = 'null';
			else $tgl_kejadian= "'".$tgl_kejadian."'";
			$keterangan_lakalantas 	= $session_bpjs_new['jaminan']['penjamin']['keterangan'];
			$suplesi 				= $session_bpjs_new['jaminan']['penjamin']['suplesi']['suplesi'];
			if($suplesi=='') $suplesi = 0;
			$nosepsuplesi	= $session_bpjs_new['jaminan']['penjamin']['suplesi']['noSepSuplesi'];
			$kdpropinsi	  = $session_bpjs_new['jaminan']['penjamin']['suplesi']['lokasiLaka']['kdPropinsi'];
			$kdkabupaten	= $session_bpjs_new['jaminan']['penjamin']['suplesi']['lokasiLaka']['kdKabupaten'];
			$kdkecamatan	= $session_bpjs_new['jaminan']['penjamin']['suplesi']['lokasiLaka']['kdKecamatan'];
			$nosurat	    = $session_bpjs_new['skdp']['noSurat'];
			$kodedpjp	    = $session_bpjs_new['skdp']['kodeDPJP'];
			$no_telp	    = $session_bpjs_new['noTelp'];
			$asal_rujukan	= $session_bpjs_new['rujukan']['asalRujukan'];
			$asal_rujukan	= str_replace('"','',$asal_rujukan);
			$asal_rujukan	= ($asal_rujukan == '') ? "NULL" : $asal_rujukan;
			$prolanisPRB	= ($prolanisPRB == '') ? 'NULL' : "'$prolanisPRB'";
			$response_bpjs	= ($session_bpjs_response == '') ? "NULL" : "'".str_replace("'","''",$session_bpjs_response)."'";
			$request_bpjs	= ($session_bpjs_request == '') ? "NULL" : "'".str_replace("'","''",$session_bpjs_request)."'";

			//echo $noreg;
			$sql_bpjs = "
			insert into verifikasi_bpjs(
					bpjsid,regpid,pid,nama_peserta,jenis_peserta,no_kartu,nama_kelas_jaminan,nik,sep,is_manual,
					kdprovider,nmprovider,tgl_lahir,no_rujukan,tgl_rujukan,jenis_pelayanan,diagnosa_awal,
					catatan,poli_tujuan,bypass,edit_penjamin,keterangan,lakalantas,lokasilaka,penjamin,
					eksekutif,tgl_sep,katarak,tgl_kejadian,keterangan_lakalantas,suplesi,nosepsuplesi,
					kdpropinsi,kdkabupaten,kdkecamatan,nosurat,kodedpjp,no_telp, asal_rujukan,
					prolanis_prb,response_bpjs,request_bpjs,kd_dpjp_layan,nm_dpjp_layan,diagnosa_name,
          faskes_perujuk,faskes_perujuk_name,pembiayaan,penanggungJawab,tujuanKunj,flagProcedure,
          kdPenunjang,kls_rawat_hak,assesmentPel,create_id) 
			values
					({$bpjsid},'{$regpid}','".$pid."','{$namapeserta}','{$nmjnspeserta}','{$nokartu}','{$nmkelas}','{$nik}','{$sep}','$is_manual',
					'{$kdProvider}','{$nmProvider}','{$tgl_lahirbpjs}','{$no_rujukan}',{$tgl_rujukan},'{$jenis_pelayanan}','{$diagnosa_awal}',
					'{$catatan_bpjs}','{$poli_tujuan}','{$bypass}','$edit_penjamin','verifikasi','{$lakalantas}','{$lokasiLaka}','{$penjamin}',
					'".$polieks."',".$tglSep.",".$katarak.",".$tgl_kejadian.",'".$keterangan_lakalantas."',".$suplesi.",'".$nosepsuplesi."',
					'".$kdpropinsi."','".$kdkabupaten."','".$kdkecamatan."','".$nosurat."','".$kodedpjp."','".$no_telp."',".$asal_rujukan.",
					$prolanisPRB,$response_bpjs,$request_bpjs,'$kd_dpjp_layan','$nm_dpjp_layan','$nm_diagnosa',
          '$faskes','$faskes_nma',$pembiayaan,'".$penanggungJawab."','".$tujuanKunj."','".$flagProcedure."',
          '".$kdPenunjang."','$klsRawatHak','".$assesmentPel."',$login_id)";

			$ok_bpjs = $base->dbQuery($sql_bpjs);

			if($base->db->debug ==true) {
				$base->db->rollBackTrans();
				die('DEBUG 1 CUY');
			}

			$record['bpjsid']	= $bpjsid;

			if($this->get_var('from_print') != 'y') {
				echo "<script language='JavaScript' src='images/popUp.js'></script>
							<script language='javascript'>
								popFullScreen('cetak.php?mod=print_sep&cmd=print_bpjs&regpid=".$regpid."&pid=".$pid."&".MYSID."');
							</script>";
			}
            
		} else if ($verifikasi_bpjs=='sep_susulan') {
			$telp 		    = $base->dbgetOne("update person set mobile_nr='".$session_bpjs_new['noTelp']."' where pid=".$pid);
			$namapeserta	= pg_escape_string($this->get_var('namapeserta'));
			$lakalantas	  = ($session_bpjs_new['jaminan']['lakaLantas'])?$session_bpjs_new['jaminan']['lakaLantas']:0;
			$lokasiLaka	  = $session_bpjs_new['jaminan']['lokasiLaka'];
			$penjamin	    = $session_bpjs_new['jaminan']['penjamin']['penjamin'];
			$polieks	    = ($session_bpjs_new['poli']['eksekutif'])?$session_bpjs_new['poli']['eksekutif']:0;
			$tglSep       = ($session_bpjs_new['tglSep'])?"'".$session_bpjs_new['tglSep']."'":'null';
			$nmjnspeserta	= $this->get_var('nmjnspeserta');
			$nokartu	    = $this->get_var('nokartu');

			//$nmkelas       = $this->get_var('nmkelas');
			$nmkelas	= str_replace('"','',trim($session_bpjs_new['klsRawat']['klsRawatHak'],'KELAS '));
			if($nmkelas=='1')
				$nmkelas = 'KELAS I';
			if($nmkelas=='2')
				$nmkelas = 'KELAS II';
			if($nmkelas=='3' || $nmkelas=='-')
				$nmkelas = 'KELAS III';

			$nik           = $this->get_var('nik');
			$sep           = ($this->get_var('no_sjp'))?$this->get_var('no_sjp'):$this->get_var('no_sep');
			$kdProvider    = $this->get_var('kdProvider');
			$nmProvider    = $this->get_var('nmProvider');
			$nmProvider    = str_replace("\\","",$nmProvider);
			$nmProvider    = str_replace("'"," ",$nmProvider);
			$bypass        = ($this->get_var('bypass')=='')?'f':$this->get_var('bypass');
			$tgl_lahirbpjs = ($this->get_var('tgl_lahirbpjs')!='')?$this->get_var('tgl_lahirbpjs'):$base->dbgetOne("SELECT date_birth FROM person where pid='".$pid."'");
			$is_manual     = ($this->get_var('is_manual')!='t')?'f':$this->get_var('is_manual');
			
			// $no_rujukan       = $this->get_var('no_rujukan');
			$no_rujukan       = str_replace('"','',$session_bpjs_new['rujukan']['noRujukan']);
			$tgl_rujukan      = ($this->get_var('tgl_rujukan'))?"'".$this->get_var('tgl_rujukan')."'":'null';
			$jenis_pelayanan	= ($this->get_var('jenis_pelayanan')=='1')?'t':'f' ;
			$diagnosa_awal    = str_replace("'","''",$this->get_var('diagnosa_awal'));
      $diagnosa_awal    = str_replace("\'","'",$diagnosa_awal);
			$catatan_bpjs     = $bpjs_response_dec['catatan'];
			$catatan_bpjs     = str_replace("'","''",$catatan_bpjs);
			$catatan_bpjs     = str_replace("\'","",$catatan_bpjs);
			$poli_tujuan      = $session_bpjs_new['poli']['tujuan'];
			$bpjsid           = $base->dbGetOne("select nextval('verifikasi_bpjs_bpjsid_seq')");
			$noreg            = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='".$regpid."'");
			$reg_date	        = $base->dbGetOne("SELECT reg_date FROM regpatient WHERE regpid='".$regpid."'");
			$update_nosjp      = $base->dbQuery("UPDATE regpatient SET no_sep='".$sep."',tgl_sep=$tglSep WHERE regpid='".$regpid."'");
			$reg_date	        = ($reg_date =='') ? "now()" : $reg_date ;
			$bpjsidnya 	      = $this->get_var('bpjsid');
			$tglSep           = ($session_bpjs_new['tglSep'])?"'".$session_bpjs_new['tglSep']."'":'null';
			// if ($bpjsidnya =='') {

			$cek_double	= $base->dbGetOne("select count(*) from verifikasi_bpjs where regpid=".$regpid);
			if ($cek_double > 0){
				$del	= $base->dbQuery("delete from verifikasi_bpjs where regpid=".$regpid);
			}

			$katarak	= $session_bpjs_new['katarak']['katarak'];
			if($katarak=='') $katarak = 0;
			$tgl_kejadian	= $session_bpjs_new['jaminan']['penjamin']['tglKejadian'];
			if($tgl_kejadian =='') $tgl_kejadian = 'null';
			else $tgl_kejadian= "'".$tgl_kejadian."'";
			$keterangan_lakalantas 	= $session_bpjs_new['jaminan']['penjamin']['keterangan'];
			$suplesi	= $session_bpjs_new['jaminan']['penjamin']['suplesi']['suplesi'];
			if($suplesi=='') $suplesi = 0;
			$nosepsuplesi	= $session_bpjs_new['jaminan']['penjamin']['suplesi']['noSepSuplesi'];
			$kdpropinsi	  = $session_bpjs_new['jaminan']['penjamin']['suplesi']['lokasiLaka']['kdPropinsi'];
			$kdkabupaten	= $session_bpjs_new['jaminan']['penjamin']['suplesi']['lokasiLaka']['kdKabupaten'];
			$kdkecamatan	= $session_bpjs_new['jaminan']['penjamin']['suplesi']['lokasiLaka']['kdKecamatan'];
			$nosurat	    = $session_bpjs_new['skdp']['noSurat'];
			$kodedpjp	    = $session_bpjs_new['skdp']['kodeDPJP'];
			$no_telp	    = $session_bpjs_new['noTelp'];
			$asal_rujukan	= $session_bpjs_new['rujukan']['asalRujukan'];
			$asal_rujukan	= str_replace('"','',$asal_rujukan);
			$asal_rujukan	= ($asal_rujukan == '') ? "NULL" : $asal_rujukan;
			$prolanisPRB	= ($prolanisPRB == '') ? 'NULL' : "'$prolanisPRB'";
			$response_bpjs	= ($session_bpjs_response == '') ? "NULL" : "'".str_replace("'","''",$session_bpjs_response)."'";
      $request_bpjs	= ($session_bpjs_request == '') ? "NULL" : "'".str_replace("'","''",$session_bpjs_request)."'";

			$sql_bpjs  = "insert into verifikasi_bpjs(
												bpjsid,regpid,pid,nama_peserta,jenis_peserta,no_kartu,nama_kelas_jaminan,nik,sep,
												is_manual,kdprovider,nmprovider,tgl_lahir,no_rujukan,tgl_rujukan,jenis_pelayanan,
												diagnosa_awal,catatan,poli_tujuan,bypass,edit_penjamin,keterangan,lakalantas,
												lokasilaka,penjamin,eksekutif,tgl_sep,katarak,tgl_kejadian,keterangan_lakalantas,
												suplesi,nosepsuplesi,kdpropinsi,kdkabupaten,kdkecamatan,nosurat,kodedpjp, no_telp,
                        asal_rujukan,prolanis_prb,kd_dpjp_layan,nm_dpjp_layan,diagnosa_name,faskes_perujuk,
                        faskes_perujuk_name,pembiayaan,penanggungJawab,tujuanKunj,flagProcedure,kdPenunjang,
                        assesmentPel,kls_rawat_hak,response_bpjs,request_bpjs,create_id
										) values (
												{$bpjsid},'{$regpid}','".$pid."','{$namapeserta}','{$nmjnspeserta}','{$nokartu}','{$nmkelas}','{$nik}','{$sep}',
												'$is_manual','{$kdProvider}','{$nmProvider}','{$tgl_lahirbpjs}','{$no_rujukan}',$tgl_rujukan,'{$jenis_pelayanan}',
												'{$diagnosa_awal}','{$catatan_bpjs}','{$poli_tujuan}','{$bypass}','$edit_penjamin','sep susulan','{$lakalantas}',
												'{$lokasiLaka}','{$penjamin}','".$polieks."',".$tglSep.",".$katarak.",".$tgl_kejadian.",'".$keterangan_lakalantas."',
												".$suplesi.",'".$nosepsuplesi."','".$kdpropinsi."','".$kdkabupaten."','".$kdkecamatan."','".$nosurat."','".$kodedpjp."','".$no_telp."',
                        ".$asal_rujukan.",$prolanisPRB,'$kd_dpjp_layan','$nm_dpjp_layan','$nm_diagnosa','$faskes',
                        '$faskes_nma',$pembiayaan,'".$penanggungJawab."','".$tujuanKunj."','".$flagProcedure."','".$kdPenunjang."',
                        '".$assesmentPel."','$klsRawatHak',$response_bpjs,$request_bpjs	,$login_id
										)";
				$ok_bpjs = $base->dbQuery($sql_bpjs);
			// }

			if($base->db->debug ==true) {
				$base->db->rollBackTrans();
				die('DEBUG 2 CUY');
			}
		} else if ($sep_manual == trim($this->get_var('no_sjp'))) {
			//SEP Manual
			$cek_double = $base->dbGetOne("select count(*) from verifikasi_bpjs where regpid=".$regpid);
			if ($cek_double > 0){
				$del = $base->dbQuery("delete from verifikasi_bpjs where regpid=".$regpid);
			}
			
			$pid2 = str_replace('-','',(trim($pid)));
			
			$no_telp	        = $base->dbgetOne("SELECT mobile_nr FROM person WHERE pid=$pid");
			$namapeserta	    = (trim($this->get_var('nama_pegawai'))!='') ? pg_escape_string($this->get_var('nama_pegawai')) : $base->dbGetOne("select get_name($pid2)");
			$nokartu	        = $this->get_var('nopeg');
			$nik	            = $base->dbgetOne("SELECT nat_id_nr FROM person WHERE pid=$pid");
			$sep	            = ($this->get_var('no_sjp'))?$this->get_var('no_sjp'):$this->get_var('no_sep');
			$tglSep						= $this->get_var('tgl_sep');
			$bypass	          = 't';
			$tgl_lahirbpjs	  = $base->dbgetOne("SELECT date_birth FROM person where pid=$pid");
			$jenis_pelayanan	= $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid='".$regpid."'");;
			$bpjsid	          = $base->dbGetOne("select nextval('verifikasi_bpjs_bpjsid_seq')");
			$noreg	          = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='".$regpid."'");
			$update_nosjp	    = $base->dbQuery("UPDATE regpatient SET no_sep='".$sep."',tgl_sep='$tglSep' WHERE regpid='".$regpid."'");
			$kdProvider				= $this->get_var('kode_provider');
			$nmProvider				= $this->get_var('nama_provider');

			//echo $noreg;
			$sql_bpjs = "
			insert into verifikasi_bpjs(
					bpjsid,regpid,pid,nama_peserta,jenis_peserta,no_kartu,nama_kelas_jaminan,nik,sep,is_manual,
					kdprovider,nmprovider,tgl_lahir,no_rujukan,tgl_rujukan,jenis_pelayanan,diagnosa_awal,
					catatan,poli_tujuan,bypass,edit_penjamin,keterangan,lakalantas,lokasilaka,penjamin,
					eksekutif,tgl_sep,katarak,tgl_kejadian,keterangan_lakalantas,suplesi,nosepsuplesi,
					kdpropinsi,kdkabupaten,kdkecamatan,nosurat,kodedpjp,no_telp, asal_rujukan,
					prolanis_prb,response_bpjs,create_id) 
			values
					($bpjsid,'$regpid','".$pid."','$namapeserta',NULL,'$nokartu',NULL,'$nik','$sep','t',
					'$kdProvider','$nmProvider','$tgl_lahirbpjs',NULL,NULL,'$jenis_pelayanan',NULL,
					NULL,NULL,'t','$edit_penjamin','sep manual',NULL,NULL,NULL,
					NULL,'".$tglSep."',NULL,NULL,NULL,NULL,NULL,
					NULL,NULL,NULL,NULL,NULL,'".$no_telp."',NULL,
					NULL,NULL,$login_id)";

			$ok_bpjs = $base->dbQuery($sql_bpjs);

			if($base->db->debug ==true) {
				$base->db->rollBackTrans();
				die('DEBUG 3 CUY');
			}
			
			echo "<script language='JavaScript' src='images/popUp.js'></script>
						<script language='javascript'>
							popFullScreen('cetak.php?mod=print_sep&cmd=print_bpjs&regpid=".$regpid."&pid=".$pid."&".MYSID."');
						</script>";
		}
		
		UNSET($this->S['session_bpjs']);
		UNSET($this->S['bpjs_sep_sess']);
		UNSET($this->S['verifikasi_bpjs_sess']);
		UNSET($this->S['session_bpjs_new']);
		UNSET($this->S['session_bpjs_response']);
		UNSET($this->S['session_bpjs_request']);
    
		// <== SAMPAI KADIEU DIKDIK
	}
  /*E : Insert - Update DB verifikasi_bpjs*/

  function _ws_list_sarana($base) /*{{{*/
  {
    $param1 = $this->get_var('dirujuk');

    $timestmp = time();
    $url      = $this->url."Rujukan/ListSarana/PPKRujukan/$param1";

    //$this->myprint_r($url);

    $response = $this->_send_request_get($url, $this->HashBPJS($base), $this->uid, $timestmp);
    //return json_decode($response,true);
    return $response;
  } /*}}}*/

  function sub_list_sarana($base)/*{{{*/
  {
    $dirujuk = $this->get_var('dirujuk');
    $dirujuk_nama = $this->get_var('dirujuk_nama');
    $data = '';

    $tpl = $base->_get_tpl("bpjs/list_sarana.html");
    $tpl->defineDynamicBlock("row");

    $data_rk = $this->_ws_list_sarana($base);
    //$this->myprint_r($data_rk);
    if($data_rk['metaData']['code'] != '200') {
      $tpl->assign('row',"<tr><td colspan='6' style='text-align:center;color:red;'>Response WS Vclaim BPJS : [".$data_rk['metaData']['code']."] ".$data_rk['metaData']['message']."</td></tr>");
    } else {
      $decode = $data_rk;
      $bpjs_ref = $decode['response']['list'];
      if (is_array($bpjs_ref))
      {
        foreach ($bpjs_ref as $i => $data_ref)
        {
          $data .= "<tr>
                      <td>" . $data_ref['kodeSarana'] . "</td>
                      <td>" . $data_ref['namaSarana'] . "</td>
                    </tr>";
        }
      }

    }

    $tpl->assign(array(
      'TITLE'         => $base->getLang("List Sarana [Data From WS Vclaim 2.0]"),
      'VDIRUJUK'      => $dirujuk,
      'VDIRUJUK_NM'   => $dirujuk_nama,
      'DATA'          => $data,
      'SID'           => MYSID,
    ));

    $this->tpl =& $tpl;
  }/*}}}*/

  function _ws_list_spesialistik($base) /*{{{*/
  {
    $param1 = $this->get_var('dirujuk');
    $tgl1 = explode('-', $this->get_var('tgl1'));
    $param2 = $tgl1[2].'-'.$tgl1[1].'-'.$tgl1[0];
    //echo $param2;

    $timestmp = time();
    $url      = $this->url."Rujukan/ListSpesialistik/PPKRujukan/$param1/TglRujukan/$param2";

    //$this->myprint_r($url);

    $response = $this->_send_request_get($url, $this->HashBPJS($base), $this->uid, $timestmp);
    return $response;
    //return json_decode($response,true);
  } /*}}}*/

  function sub_list_spesialistik($base)/*{{{*/
  {
    $dirujuk = $this->get_var('dirujuk');
    $dirujuk_nama = $this->get_var('dirujuk_nama');
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $data = '';

    $tpl = $base->_get_tpl("bpjs/list_spesialistik.html");
    $tpl->defineDynamicBlock("row");

    $data_rk = $this->_ws_list_spesialistik($base);
    //$this->myprint_r($data_rk);
    if($data_rk['metaData']['code'] != '200') {
      $tpl->assign('row',"<tr><td colspan='6' style='text-align:center;color:red;'>Response WS Vclaim BPJS : [".$data_rk['metaData']['code']."] ".$data_rk['metaData']['message']."</td></tr>");
    } else {
      $decode = $data_rk;
      $bpjs_ref = $decode['response']['list'];
      if (is_array($bpjs_ref))
      {
        foreach ($bpjs_ref as $i => $data_ref)
        {
          $data .= "<tr>
                      <td>" . $data_ref['kodeSpesialis'] . "</td>
                      <td>" . $data_ref['namaSpesialis'] . "</td>
                      <td>" . $data_ref['kapasitas'] . "</td>
                      <td>" . $data_ref['jumlahRujukan'] . "</td>
                      <td>" . $data_ref['persentase'] . "</td>
                    </tr>";
        }
      }

    }

    $tpl->assign(array(
      'TITLE'         => $base->getLang("List Spesialistik Rujukan [Data From WS Vclaim 2.0]"),
      'tgl1'          => $tgl1,
      'VDIRUJUK'      => $dirujuk,
      'VDIRUJUK_NM'   => $dirujuk_nama,
      'DATA'          => $data,
      'SID'           => MYSID,
    ));

    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_faskes_bpjs_new($base)
  {
		$tpl = $base->_get_tpl("bpjs/faskes_bpjs_new.html");
		$cari = $this->get_var('cari');
		$asalrujukan = $this->get_var('asalrujukan', 1);
		$data = '';

		$tpl->assign('VSEL' . $asalrujukan, 'selected="selected"');

		if ($cari != '')
		{
			$str = $uid . "&" . $timestmp;
			$method = $this->get_var('method');
			$cari = $this->get_var('cari');

			$timestmp   = time();
			$uid        = $this->uid;
			$uri        = $this->url;
			$completeurl = "$uri" . "referensi/faskes/" . rawurlencode($cari) . '/' . $asalrujukan;
			//echo $completeurl;
			$response = $this->_send_request_get($completeurl, $this->HashBPJS($base) , $uid, $timestmp);
			//var_dump($response);
			//echo $response;
			$decode = $response;//json_decode($response, true);
			//myprint_r($response);
			// $decode = $response;
			$bpjs_ref = $decode['response']['faskes'];
			if (is_array($bpjs_ref))
			{
					foreach ($bpjs_ref as $i => $data_ref)
					{
							$data_ref['nama'] = str_replace("'", "\'", $data_ref['nama']);

							$pilih = '<input type="button" name="button" class="btn btn-default" value="Pilih" onclick= "pilih(\'' . $data_ref['kode'] . '\',\'' . $data_ref['nama'] . '\')"; />';
							$data .= "<tr>
												<td>" . $data_ref['kode'] . "</td>
												<td>" . $data_ref['nama'] . "</td>
												<td>" . $pilih . "</td>
											 </tr>";
					}

			}
		}

		/*
				echo '<pre>';
				print_r($decode);
				echo '</pre>';
		*/

		$tpl->Assign(array(
				'CARI' => $cari,
				'DATA' => $data,
		));

		$this->tpl = & $tpl;

  }

  //B: jknvalidate
  function _send_request_new_validate($url, $hashsignature, $uid, $timestmp)
  {
    $session = curl_init($url);
    $arrheader = array(
      'X-cons-id: ' . $uid,
      'X-timestamp: ' . $timestmp,
      'X-signature: ' . $hashsignature,
      'user_key: ' . $this->user_key,
    );

    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($session);

    return $response;
  }
  //E: jknvalidate

  function sub_jumlah_sep_rujukan($base)
  {
    $nomer_rujukan = $this->get_var('nomer_rujukan');
    $jenis_rujukan = $this->get_var('jenis_rujukan');

    $uid            = $this->uid;
      $timestmp       = time();
      $str            = $uid."&".$timestmp;
      $uri            = $this->url;
      $completeurl  = "$uri"."Rujukan/JumlahSEP/".$jenis_rujukan."/".$nomer_rujukan;
      $response       = $this->_send_request_new($completeurl, $this->HashBPJS($base), $uid, $timestmp);
  
    $this->myprint_r($response);
    var_dump($response);
   
    die();

  }

	//B: new_ui_vclaim
	function sub_vclaim_index($base) {
		$tpl = $base->_get_tpl('bpjs/vclaim_index.html');
		$pid = intval($this->get_var('pid'));
		$did = $this->get_var('did'); // new_ui_vclaim_update
		$dsid = intval($this->get_var('dsid'));
		$peid = intval($this->get_var('peid'));

		if (empty($peid) && !empty($dsid)) {
			//B: cek kuota JKN / Non JKN
			$is_use_kuota_jkn = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_kuota_jkn'");
			if ($is_use_kuota_jkn == 't') {
				$date_now = date('Y-m-d');
				$is_bpjs = 't';
				if ($is_bpjs == 't') $sisa_kuota = $base->dbGetOne("SELECT get_sisa_kuota_jadwal_dokter($dsid, '$is_bpjs', '$date_now'::date)");
				else $sisa_kuota = 1; // khusus non JKN untuk saat ini unlimited
				if (@intval($sisa_kuota) < 1) {
					$d = new dateparse;
					$jkn_text = $is_bpjs == 't' ? 'JKN' : 'Non JKN';
					die("<script language=javascript>
						alert(\"".$base->getLang('Kuota pasien '.$jkn_text.' untuk jadwal dokter ini di tanggal '.$d->isodate2stringina($date_now).' sudah habis!')."\");
						window.close();
					</script>");
				}
			}
			//E: cek kuota JKN / Non JKN
		}

		$sql = "SELECT pid, name_real, format_rm(pid) AS norm, nat_id_nr, nopeg FROM person WHERE pid = '{$pid}' LIMIT 1";
		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$rs = $base->dbQuery($sql);
		$data_pasien = $rs->fields;
		$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

		$rs_prov = $base->dbQuery("SELECT provinsi, prov_id FROM provinsi ORDER BY provinsi");
		$cb_prov = $rs_prov->getMenu2('provinsi', null, true, false, 0, 'class="form-control" data-submit="provinsi" id="provinsi"');

		$rs_firm = $base->dbQuery("SELECT nama_penjamin, kode_penjamin FROM penjamin_lakalantas ORDER BY kode_penjamin");
		$cb_firm = $rs_firm->getMenu2('penjamin', null, true, true, 0, 'class="form-control" data-submit="penjamin" id="penjamin"');

		//B: jknvalidate
		$dsid = $this->get_var('dsid');
		$peid = $this->get_var('peid');
		if($dsid != '' && @intval($dsid) > 0){
		$rs_dsid = $base->dbQuery("SELECT a.*, get_doctor_name(a.pid) as nama_dokter, b.name_formal, c.kd_dpjp, b.bpjs_dept_code FROM doctor_schedule a, department b, emp c WHERE a.did = b.did AND a.dsid = ".$dsid." AND a.pid = c.pid");
		$start_hour = str_pad($rs_dsid->fields['start_hour'],2,"0",STR_PAD_LEFT).":".str_pad($rs_dsid->fields['start_minute'],2,"0",STR_PAD_LEFT);
		$end_hour = str_pad($rs_dsid->fields['end_hour'],2,"0",STR_PAD_LEFT).":".str_pad($rs_dsid->fields['end_minute'],2,"0",STR_PAD_LEFT);
		$txt_dsid = "Jadwal Dokter : ".$rs_dsid->fields['nama_dokter'].' | '.$rs_dsid->fields['name_formal']." [".$start_hour." - ".$end_hour."] ";
		$is_use_jkn_validate = trim(strtolower($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_jkn_validate' ")));
		}
		//E: jknvalidate

		//B: new_ui_vclaim_update
		$bpjs_dept_code = $rs_dsid->fields['bpjs_dept_code'];
		$dept_name = $rs_dsid->fields['name_formal'];
		if (empty($bpjs_dept_code) && !empty($did)) {
			$rs_did = $base->dbQuery("SELECT bpjs_dept_code, name_formal FROM department WHERE did = {$did}");
			$bpjs_dept_code = $rs_did->fields['bpjs_dept_code'];
			$dept_name = $rs_did->fields['name_formal'];
		}
		//E: new_ui_vclaim_update

		$ppk_pelayanan 	= $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ppk_pelayanan_bpjs'");
		$data_faskes  	= $this->_cari_faskes($base, $ppk_pelayanan);
		$asal_faskes	= $data_faskes['asal_faskes'];
		$kdProvider		= $data_faskes['kode_faskes'];
		$nmProvider		= $data_faskes['nama_faskes'];

		$tpl->assign(array(
			'DATE_NOW' => date('Y-m-d'),
			'NIK' => $rs->fields['nat_id_nr'],
			'NOKARTU' => $rs->fields['nopeg'],
			'NAMA_PASIEN' => $rs->fields['name_real'],

			'CB_PROV' => $cb_prov,
			'CB_FIRM' => $cb_firm,

			'PID' 					=> $pid,
			'TIPE' 					=> $this->get_var('tipe'),
			'IFIMBPJS' 			=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'"),
			'ASAL_FASKES' 	=> $asal_faskes,
			'KDPROVIDER' 		=> $kdProvider,
			'NMPROVIDER' 		=> $nmProvider,

			//B: jknvalidate
			'VDSID' 						=> $dsid,
			'VPEID' 						=> $peid,
			'VTXT_DSID' 				=> $txt_dsid,
			'VKD_DPJP' 					=> $rs_dsid->fields['kd_dpjp'],
			// 'VBPJS_DEPT_CODE' 	=> $rs_dsid->fields['bpjs_dept_code'], // new_ui_vclaim_update
			'VBPJS_DEPT_CODE' 	=> $bpjs_dept_code, // new_ui_vclaim_update
			'USE_JKN_VALIDATE' 	=> $is_use_jkn_validate,
			//E: jknvalidate

			'VDEPT_NAME' 		=> $dept_name, // new_ui_vclaim_update
		));

		$this->tpl = $tpl;
	}

	function sub_search_verif_vclaim_index($base) {
		// $base->db->debug = true;
		$q = $this->get_var('verifikasi_query');
		$type = $this->get_var('verifikasi_type');

		if (strlen($q) == 13 || strlen($q) == 16) {
			$param = (strlen($q) == 13) ? 'nokartu' : 'nik';
			$url = $this->url . 'Peserta/' . $param . '/' . $q . '/tglSEP/' . date('Y-m-d');
			$time = time();
			$peserta = $this->_send_request_new($url, $this->HashBPJS($base), $this->uid, $time);

			if ($peserta['metaData']['code'] == '200') {
				$nik = $peserta['response']['peserta']['nik'];
				$peserta = $peserta['response']['peserta'];
			} else {
				$message = '[BPJS] ' . $peserta['metaData']['message'];
			}
		} else if (strlen($q) == 19 && $type == 'pasien_baru') {
			$url = $this->url . 'Rujukan/' . $q;
			$time = time();
			$rujukan = $this->_send_request_new($url, $this->HashBPJS($base), $this->uid, $time);

			if ($rujukan['metaData']['code'] != '200') {
				$url = $this->url . 'Rujukan/RS/' . $q;
				$time = time();
				$rujukan = $this->_send_request_new($url, $this->HashBPJS($base), $this->uid, $time);
			}

			if ($rujukan['metaData']['code'] == '200') {
				$nik = $rujukan['response']['rujukan']['peserta']['nik'];
				// peserta pindah jadi key sendiri bukan ikut rujukan
				$peserta = $rujukan['response']['rujukan']['peserta'];
				$rujukan = $rujukan['response']['rujukan'];
				unset($rujukan['peserta']);
			} else {
				$message = '[BPJS] ' . $rujukan['metaData']['message'];
			}
		} else if (strlen($q) == 19 && $type == 'pasien_kontrol') {
			$url = $this->url . 'RencanaKontrol/noSuratKontrol/' . $q;
			$time = time();
			$kontrol = $this->_send_request_new($url, $this->HashBPJS($base), $this->uid, $time);

			if ($kontrol['metaData']['code'] == '200') {
				$kontrol['response'];
			} else {
				$message = '[BPJS] ' . $kontrol['metaData']['message'];
			}
		} else {
			$message = 'Invalid search data';
		}

		if (!empty($message)) {
	    header('Content-Type: application/json; charset=utf-8');
	    http_response_code(404);
			echo json_encode(array(
				'error' => true,
				'message' => $message,
			));
			die();
		}

		// $sql = "SELECT pid, format_rm(pid) AS norm, nat_id_nr, mobile_nr FROM person WHERE nat_id_nr = '{$nik}' LIMIT 1"; // new_ui_vclaim_update
		$sql = "SELECT pid, format_rm(pid) AS norm, nat_id_nr, mobile_nr1 FROM person WHERE nat_id_nr = '{$nik}' LIMIT 1"; // new_ui_vclaim_update
		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$rs = $base->dbQuery($sql);
		$data_pasien = $rs->fields;

    header('Content-Type: application/json; charset=utf-8');
		echo json_encode(array(
			'pasien' => $data_pasien,
			'rujukan' => $rujukan,
			'peserta' => $peserta,
			'kontrol' => $kontrol,
			'message' => 'OK',
		));
		die();
	}

	private function _sort_rujukan($a, $b)
	{
		$time1 = strtotime($a['tglKunjungan']);
		$time2 = strtotime($b['tglKunjungan']);
		if ($time1 == $time2) {
			return 0;
		}
		return ($time1 > $time2) ? -1 : 1;
	}

	function sub_update_data_identitas_pasien($base) {
		$nik = $this->get_var('nik');
		$no_hp = $this->get_var('no_hp');
		$pid = $this->get_var('pid');
    header('Content-Type: application/json; charset=utf-8');

		if (empty($pid)) $message = 'tidak ada pid yang diberikan!';
		if (empty($nik) || empty($no_hp) || strlen($nik) != 16 || strlen($no_hp) < 8 || strlen($no_hp) > 13) {
			$message = 'pastikan nik dan no telepon terisi dengan benar!';
		}
		if (!empty($message)) {
	    http_response_code(400);
			echo json_encode(array(
				'code' => 400,
				'message' => $message,
			));
			die();
		}

		// $ok = $base->dbQuery("UPDATE person SET nat_id_nr = '{$nik}', mobile_nr = '{$no_hp}' WHERE pid = {$pid}"); // new_ui_vclaim_update
		$ok = $base->dbQuery("UPDATE person SET nat_id_nr = '{$nik}', mobile_nr1 = '{$no_hp}' WHERE pid = {$pid}"); // new_ui_vclaim_update
    http_response_code((!$ok ? 400 : 200));
		echo json_encode(array(
			'code' => !$ok ? 400 : 200,
			'message' => !$ok ? 'Unknown error!' : 'OK',
		));
		die();
	}

	function sub_get_rujukan_by_no_kartu($base) {
		$no_kartu = $this->get_var('no_kartu');
		$url = $this->url;
		$url_cari_rujukan_pcare = $url."Rujukan/List/Peserta/{$no_kartu}";
		$url_cari_rujukan_rs = $url."Rujukan/RS/List/Peserta/{$no_kartu}";
		$uid = $this->uid;
		$hasil_rujukan_pcare = $this->cari_rujukan_by_no_kartu($base, $url_cari_rujukan_pcare, $uid, 1);
		$hasil_rujukan_rs = $this->cari_rujukan_by_no_kartu($base, $url_cari_rujukan_rs, $uid, 2);
		$list_rujukan = array_merge($hasil_rujukan_pcare, $hasil_rujukan_rs);
    usort($list_rujukan, array($this, '_sort_rujukan'));

    header('Content-Type: application/json; charset=utf-8');
    http_response_code((!empty($list_rujukan) ? 200 : 201));
		echo json_encode(array(
			'data' => $list_rujukan,
			'code' => !empty($list_rujukan) ? 200 : 201,
			'message' => !empty($list_rujukan) ? 'OK' : 'Tidak ada data rujukan ditemukan',
		));
		die();
	}

	function sub_get_history_pelayanan_pasien($base) {
		$no_kartu 			= $this->get_var('no_kartu');
		$time 					= time();
		$datde 					= date("Y-m-d", strtotime("- 89 days", time()));
		$url 						= $this->url;
		$url 						= $url."monitoring/HistoriPelayanan/NoKartu/".$no_kartu."/tglMulai/".$datde."/tglAkhir/".date("Y-m-d")."";
		$list_sep 			= $this->_send_request_new($url, $this->HashBPJS($base), $this->uid, $time);

		header('Content-Type: application/json; charset=utf-8');
		http_response_code($list_sep['metaData']['code']);
		echo json_encode(array(
			'data' => $list_sep['response'],
			'code' => intval($list_sep['metaData']['code']),
			'message' => $list_sep['metaData']['message'],
		));
		die();
	}

	function sub_cari_skdp_pasien($base) {
		$no_kartu = $this->get_var('no_kartu');

		//B: new_ui_vclaim_update
		$dp = new dateparse;
		$tipe = $this->get_var('tipe');
		//Parameter 1: Tanggal awal format : yyyy-MM-dd
		$param1 = $this->get_var('tgl1',date('d-m-Y'));
		$param1 = $dp->iddate2isodate($param1);

		// Parameter 2: Tanggal akhir format : yyyy-MM-dd
		$param2 = $this->get_var('tgl2',date('d-m-Y'));
		$param2 = $dp->iddate2isodate($param2);

		//Parameter 3: Format filter --> 1: tanggal entri, 2: tanggal rencana kontrol
		$param3 = $this->get_var('filter_tgl',2);
		$param3 = ($param3 != 1) ? 2 : 1;

		$url = $this->url."RencanaKontrol/ListRencanaKontrol/tglAwal/$param1/tglAkhir/$param2/filter/$param3";
		// $url = $this->url . 'RencanaKontrol/ListRencanaKontrol/Bulan/' . date('m') .
		// 	'/Tahun/' . date('Y') .
		// 	'/Nokartu/' . $no_kartu .
		// 	'/filter/2';
		//E: new_ui_vclaim_update

		$time = time();
		$list = $this->_send_request_new($url, $this->HashBPJS($base), $this->uid, $time);

		header('Content-Type: application/json; charset=utf-8');
		if ($list['metaData']['code'] != '200') {
			$message = '[BPJS] ' . $list['metaData']['message'];
		} else {
			//B: new_ui_vclaim_update
			/* foreach($list['response']['list'] as $kontrol) {
				if ($kontrol['tglRencanaKontrol'] == date('Y-m-d')) {
					$kontrol_res = $kontrol;
				}
			} */
			foreach($list['response']['list'] as $k => $kontrol) {
				//if ($kontrol['tglRencanaKontrol'] == date('Y-m-d'))
				if($kontrol['noKartu'] == $no_kartu)
				{
					if($tipe == 'inap' && $kontrol['jnsKontrol'] == '1'){
						$kontrol_res = $kontrol['noSuratKontrol'];
						$ret_kontrol = $kontrol;
					}elseif($tipe != 'inap' && $kontrol['jnsKontrol'] == '2'){
						$kontrol_res = $kontrol['noSuratKontrol'];
						$ret_kontrol = $kontrol;
					}
					//$kontrol_res = $kontrol;
				}
			}
			//E: new_ui_vclaim_update
			if (empty($kontrol_res)) {
				$list['metaData']['code'] = 201;
				$message = 'Tidak ada SKDP/SPRI untuk hari ini';
			}
		}

		if (!empty($message)) {
			http_response_code($list['metaData']['code']);
			echo json_encode(array(
				'error' => true,
				'message' => $message,
			));
			die();
		}

		echo json_encode(array(
			// 'kontrol' => $kontrol, // new_ui_vclaim_update
			'kontrol' => $ret_kontrol, // new_ui_vclaim_update
			'message' => 'OK',
		));
		die();
	}

	function sub_get_referensi_dokter($base) {
		$jns_kunjungan = $this->get_var('jns_kunjungan');

		if (!empty($jns_kunjungan)) {
			$url = $this->url . 'referensi/dokter/pelayanan/'.$jns_kunjungan.'/tglPelayanan/'.date('Y-m-d').'/Spesialis/ALL';
			$time = time();
			$dokter = $this->_send_request_new($url, $this->HashBPJS($base), $this->uid, $time);

	    header('Content-Type: application/json; charset=utf-8');
			if ($dokter['metaData']['code'] != '200') {
				$message = '[BPJS] ' . $dokter['metaData']['message'];
			}
		} else {
			$message = 'Jenis Kunjungan belum dipilih';
		}

		if (!empty($message)) {
			$code = !empty($dokter['metaData']['code']) ? $dokter['metaData']['code'] : 400;
			http_response_code($code);
			echo json_encode(array(
				'error' => true,
				'message' => $message,
			));
			die();
		}

		echo json_encode(array(
			'dokter' => $dokter,
			'message' => 'OK',
		));
		die();
	}

	function sub_get_data_poli($base) {
		$q = $this->get_var('q');

		if (!empty($q)) {
			$url = $this->url . 'referensi/poli/'.rawurlencode($q);
			$time = time();
			$poli = $this->_send_request_new($url, $this->HashBPJS($base), $this->uid, $time);

	    	header('Content-Type: application/json; charset=utf-8');
			if ($poli['metaData']['code'] != '200') {
				$message = '[BPJS] ' . $poli['metaData']['message'];
			} else {
				$poli = $poli['response']['poli'];
			}
		} else {
			$message = 'Kolom Pencarian tidak boleh kosong';
		}

		if (!empty($message)) {
			$code = !empty($poli['metaData']['code']) ? $poli['metaData']['code'] : 400;
			http_response_code($code);
			echo json_encode(array(
				'error' => true,
				'message' => $message,
			));
			die();
		}

		echo json_encode(array(
			'poli' => $poli,
			'message' => 'OK',
		));
		die();
	}

	function sub_get_data_diagnosa($base) {
		$q = $this->get_var('q');

		if (!empty($q)) {
			$url = $this->url . 'referensi/diagnosa/'.rawurlencode($q);
			$time = time();
			$diagnosa = $this->_send_request_new($url, $this->HashBPJS($base), $this->uid, $time);

			header('Content-Type: application/json; charset=utf-8');
			if ($diagnosa['metaData']['code'] != '200') {
				$message = '[BPJS] ' . $diagnosa['metaData']['message'];
			} else {
				$diagnosa = $diagnosa['response']['diagnosa'];
			}
		} else {
			$message = 'Kolom Pencarian tidak boleh kosong';
		}

		if (!empty($message)) {
			$code = !empty($diagnosa['metaData']['code']) ? $diagnosa['metaData']['code'] : 400;
			http_response_code($code);
			echo json_encode(array(
				'error' => true,
				'message' => $message,
			));
			die();
		}

		echo json_encode(array(
			'diagnosa' => $diagnosa,
			'message' => 'OK',
		));
		die();
	}

	function sub_get_data_faskes($base) {
		$jns_faskes = $this->get_var('jns_faskes', 1);
		$q = $this->get_var('q');

		for ($i = $jns_faskes; $i <= $this->get_var('jns_faskes', 2); $i++) {
			if (!empty($q)) {
				$url = $this->url . 'referensi/faskes/'.rawurlencode($q).'/'.$i;
				$time = time();
				$faskes = $this->_send_request_new($url, $this->HashBPJS($base), $this->uid, $time);

				header('Content-Type: application/json; charset=utf-8');
				if ($faskes['metaData']['code'] != '200') {
					$message = '[BPJS] ' . $faskes['metaData']['message'];
				} else {
					$faskes = $faskes['response']['faskes'];
					$message = '';
					break;
				}
			} else {
				$message = 'Kolom Pencarian tidak boleh kosong';
			}
		}

		if (!empty($message)) {
			$code = !empty($faskes['metaData']['code']) ? $faskes['metaData']['code'] : 400;
			http_response_code($code);
			echo json_encode(array(
				'error' => true,
				'message' => $message,
			));
			die();
		}

		echo json_encode(array(
			'faskes' => $faskes,
			'jns_faskes' => $i,
			'message' => 'OK',
		));
		die();
	}

	function sub_get_jumlah_sep_rujukan($base) {
		$noKunjungan = $this->get_var('noKunjungan');
		$faskes = $this->get_var('faskes');

		if (!empty($noKunjungan) && !empty($faskes)) {
			$url = $this->url . 'Rujukan/JumlahSEP/'.$faskes.'/'.$noKunjungan;
			$time = time();
			$jumlahSEP = $this->_send_request_new($url, $this->HashBPJS($base), $this->uid, $time);

    	header('Content-Type: application/json; charset=utf-8');
			if ($jumlahSEP['metaData']['code'] != '200') {
				$message = '[BPJS] ' . $jumlahSEP['metaData']['message'];
			} else {
				$jumlahSEP = $jumlahSEP['response']['jumlahSEP'];
			}
		} else {
			$message = 'Kolom Pencarian tidak boleh kosong';
		}

		if (!empty($message)) {
			$code = !empty($jumlahSEP['metaData']['code']) ? $jumlahSEP['metaData']['code'] : 400;
			http_response_code($code);
			echo json_encode(array(
				'error' => true,
				'message' => $message,
			));
			die();
		}

		echo json_encode(array(
			'jumlahSEP' => $jumlahSEP,
			'message' => 'OK',
		));
		die();
	}

	function sub_get_kabupaten_by_prov_id($base) {
		$prov_id = $this->get_var('id');

		$sql = "SELECT kab_id AS id, kabupaten AS nama FROM kabupaten WHERE prov_id = $prov_id ORDER BY kabupaten";
		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$rs = $base->dbQuery($sql);
		$data = $rs->GetArray();

		header('Content-Type: application/json; charset=utf-8');
		echo json_encode(array(
			'data' => $data,
			'message' => 'OK',
		));
		die();
	}

	function sub_get_kecamatan_by_kab_id($base) {
		$kab_id = $this->get_var('id');

		$sql = "SELECT kab_id AS id, kecamatan AS nama FROM kecamatan WHERE kab_id = $kab_id ORDER BY kecamatan";
		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$rs = $base->dbQuery($sql);
		$data = $rs->GetArray();

		header('Content-Type: application/json; charset=utf-8');
		echo json_encode(array(
			'data' => $data,
			'message' => 'OK',
		));
		die();
	}
	//E: new_ui_vclaim

  //B: autosep_vclaim
  function sub_auto_sep_patient($base)
  {
	
	$tpl = $base->_get_tpl('bpjs/auto_sep_patient.html');

	$pid = $this->get_var('pid',0,'int');

	$rs_person = $base->dbQuery("SELECT nat_id_nr, nopeg, mobile_nr1, name_real FROM person WHERE pid = ".$pid);
	$nik = trim($rs_person->fields['nat_id_nr']);
	$nopeg = trim($rs_person->fields['nopeg']);
	$mobile_nr1 = trim($rs_person->fields['mobile_nr1']);
	$name_real = trim($rs_person->fields['name_real']);

	if($rs_person->EOF){
		die('<script type="text/javascript">alert("Data Pasien Tidak DItemukan untuk RM '.$pid.'");window.close();</script>');
	}

	if($nik == '' || $nik == '-'){
		die('<script type="text/javascript">alert("NIK Pasien untuk Pasien '.$name_real.' (RM : '.$pid.') belum terisi / tidak sesuai, Silahkan lengkapi terlebih dahulu data NIK Pasien");window.close();</script>');
	}

	if($mobile_nr1 == '' || $mobile_nr1 == '-'){
		die('<script type="text/javascript">alert("No. HP Pasien untuk pasien '.$name_real.' (RM : '.$pid.') belum terisi / tidak sesuai, Silahkan lengkapi terlebih dahulu data NIK Pasien");window.close();</script>');
	}


	$dsid = $this->get_var('dsid');
    $peid = $this->get_var('peid');
    if($dsid != '' && @intval($dsid) > 0){
      $rs_dsid = $base->dbQuery("SELECT a.*, get_doctor_name(a.pid) as nama_dokter, b.name_formal, c.kd_dpjp, b.bpjs_dept_code FROM doctor_schedule a, department b, emp c WHERE a.did = b.did AND a.dsid = ".$dsid." AND a.pid = c.pid");
      $start_hour = str_pad($rs_dsid->fields['start_hour'],2,"0",STR_PAD_LEFT).":".str_pad($rs_dsid->fields['start_minute'],2,"0",STR_PAD_LEFT);
      $end_hour = str_pad($rs_dsid->fields['end_hour'],2,"0",STR_PAD_LEFT).":".str_pad($rs_dsid->fields['end_minute'],2,"0",STR_PAD_LEFT);
      $txt_dsid = "Jadwal Dokter : ".$rs_dsid->fields['nama_dokter'].' | '.$rs_dsid->fields['name_formal']." [".$start_hour." - ".$end_hour."] ";
      $is_use_jkn_validate = trim(strtolower($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_jkn_validate' ")));

      if(@intval($peid) > 0) // jika dari janji, maka cek apakah janji JKN
      {
      	$rs_janji = $base->dbQuery("SELECT a.* FROM perjanjian a WHERE peid = ".@intval($peid)." AND a.kode_booking_jkn IS NOT NULL AND a.kode_booking_jkn <> ''");
      	if(!$rs_janji->EOF) // jika ternyata janji JKN
      	{
      		if($rs_janji->fields['is_checkin_jkn'] != 't' && $rs_janji->fields['is_checkin_jkn_manual'] != 't') // jika belum check-in JKN
      		{
      			die('<script type="text/javascript">alert("Pasien belum melakukan checkin Mobile JKN !");window.close();</script>');
      		}

      		$no_referensi_jkn = $rs_janji->fields['no_referensi_jkn'];

      		//Cek No. Referensi
			$is_from_skdp = $is_from_rujuk = 'f';
			$check_reff = strpos($no_referensi_jkn, "K");
			if(@intval($check_reff) > 1) $is_from_skdp = 't';
			$check_reff = strpos($no_referensi_jkn, "B");
			if(@intval($check_reff) > 1) $is_from_rujuk = 't';
			$check_reff = strpos($no_referensi_jkn, "P");
			if(@intval($check_reff) > 1) $is_from_rujuk = 't';

			if($is_from_rujuk == 't') {
				$txt_reff = 'Dari Nomor Rujukan';
				$func_ref = 'autoRujukan("'.$no_referensi_jkn.'");';
			}
			elseif($is_from_skdp == 't') {
				$txt_reff = 'Dari Nomor Surkon';
				$func_ref = 'getDetailSKDP("'.$no_referensi_jkn.'");';
			}

			$txt_resp_jkn = "Ditemukan Kode Booking JKN Pasien (".$rs_janji->fields['kode_booking_jkn'].") dengan detail  \\r\\n\\r\\n- No. Kartu : ".$rs_janji->fields['no_kartu_jkn']." \\r\\n- No. Referensi : ".$no_referensi_jkn." (".$txt_reff.") \\r\\n \\r\\nLanjutkan pembuatan SEP  \\r\\n".$txt_reff." ".$no_referensi_jkn." ?";

			$block_jkn = 'if(confirm("'.$txt_resp_jkn.'")){'.$func_ref.'}else{window.close();}';

			$auto_jkn = 't';

      	}
      }
    }
    else{
    	die('<script type="text/javascript">alert("Silahkan pilih jadwal dokter terlebih dahulu");window.close();</script>');
    }

    if(($rs_dsid->fields['kd_dpjp'] == '' || $rs_dsid->fields['kd_dpjp'] == 0) && $is_use_jkn_validate == '1'){
    	die('<script type="text/javascript">alert("Dokter '.$rs_dsid->fields['nama_dokter'].' belum di setting untuk JKN, Silahkan lengkapi terlebih dahulu data mapping dokter");window.close();</script>');
    }

    if((trim($rs_dsid->fields['bpjs_dept_code']) == '' || trim($rs_dsid->fields['bpjs_dept_code']) == '-') && $is_use_jkn_validate == '1'){
    	die('<script type="text/javascript">alert("Department  '.$rs_dsid->fields['name_formal'].' belum di setting untuk JKN, Silahkan lengkapi terlebih dahulu data mapping department");window.close();</script>');
    }

	$host = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs_test_connection'");
    $fp = @fsockopen($host, $i, $errno, $errstr, 10);
    if ($fp)
    {
      $status_server = "BPJS SERVER Connected To " . $host . "\n";
      $colorr = "#093";
      fclose($fp);
      $connected = true;
    }
    else
    {
      $status_server = "BPJS SERVER Disconnected " . $host . "\n";
      $colorr = "#F60";
    }
    flush();
    // $this->myprint_r($this->S['session_auto_sep_jkn'][$pid]);
    // die();
    if(isset($this->S['session_auto_sep_jkn'][$pid]) && $this->S['session_auto_sep_jkn'][$pid] != ''){
    	$data_sess_jkn = json_decode($this->S['session_auto_sep_jkn'][$pid], true);
    	// jika sudah ada kode_booking_jkn, tapi ternyata ganti jadwal maka unset data, supaya generate kode booking again
    	if(trim($data_sess_jkn['bpjs_dept_code']) != trim($rs_dsid->fields['bpjs_dept_code'])) 
    	{
    		UNSET($this->S['session_auto_sep_jkn'][$pid]);
    	}
    }

    $is_use_auto_skdp = strtolower(trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_auto_skdp' "))); // Auto SKDP

	$tpl->assign(array(
		'VNIK'				=> $nik,
		'VNORM'				=> $pid,
		'VDSID'				=> $dsid,
		'VPEID'				=> $peid,
		'VTXT_DSID'			=> $txt_dsid,
		'VISUSERJKNVALIDATE'=> $is_use_jkn_validate,
		'VMOBILE_NR1'		=> $mobile_nr1,
		'VJSON_SESS_JKN'	=> $this->S['session_auto_sep_jkn'][$pid],
		'VJSON_SESS_VCLAIM'	=> (isset($this->S['session_bpjs'][$pid])) ? json_encode($this->S['session_bpjs'][$pid]) : '',
		'VKD_DPJP'			=> $rs_dsid->fields['kd_dpjp'],
		'VNAMA_DOKTER'		=> $rs_dsid->fields['nama_dokter'],
		'VBPJS_DEPT_CODE'	=> trim($rs_dsid->fields['bpjs_dept_code']),
		'VDEPT_NAME'		=> trim($rs_dsid->fields['name_formal']),
		'COLORR'			=> $colorr,
		'VSTATUSSERVER'		=> $status_server,
		'VIS_AUTO_SKDP'		=> $is_use_auto_skdp,
		'VDATE_NOW'			=> date('Y-m-d'),
		'VBLOCK_JKN'		=> $block_jkn,
		'VAUTO_JKN'			=> $auto_jkn,
		'VIS_USE_AUTO_SEP'	=> trim(strtolower($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_auto_sep' "))),
		'SID'				=> MYSID,
	));

	$this->tpl = $tpl;
  }

  function sub_get_auto_sep($base)
  {
		$uid            = $this->uid;
		$secret         = $this->secret;
		$timestmp       = time();
		$str            = $uid."&".$timestmp;
		$uri            = $this->url;
		$type 					= $this->get_var('type');
  	$nik 						= $this->get_var('nik');
  	$noka 					= $this->get_var('noka');

  	if($type == 'data_patient'){
  		$method 		='Peserta/nik';
		$completeurl 	= "$uri".$method."/".$nik.'/tglSEP/'.date('Y-m-d');

		$response = $this->_send_request_new($completeurl, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp, 't'); //autosep_vclaim_new (tambah 't' di ke-5)
  	}
  	elseif($type == 'history_rujukan'){
  		$hasil_rujukan = array();

		$url_cari_rujukan_pcare = $uri."Rujukan/List/Peserta/{$noka}";
		$url_cari_rujukan_rs = $uri."Rujukan/RS/List/Peserta/{$noka}";
		$hasil_rujukan_pcare = $this->cari_rujukan_by_no_kartu($base, $url_cari_rujukan_pcare, $uid, 1);
		$hasil_rujukan_rs = $this->cari_rujukan_by_no_kartu($base, $url_cari_rujukan_rs, $uid, 2);

		if(count($hasil_rujukan_pcare) > 0) {
			foreach ($hasil_rujukan_pcare as $data) {
				array_push($hasil_rujukan, $data);
			}
		}

		if(count($hasil_rujukan_rs) > 0) {
			foreach ($hasil_rujukan_rs as $data) {
				array_push($hasil_rujukan, $data);
			}
		}

		// myprint_r(count($hasil_rujukan));
		if(count($hasil_rujukan) > 0){
			$response['metaData']['code'] = '200';
			$response['response'] = $hasil_rujukan;
			// myprint_r($response);
		}else{
			$response['metaData']['code'] = '';
			$response['metaData']['message'] = 'Tidak Ada Data Rujukan';
		}
  	}
  	elseif($type == 'history_sep'){
		$datde          = date("d-m-Y");
		$datde          = strtotime("{$datde} - 89 days");
		$datde          = date("Y-m-d",$datde);
		$noka_histori   = $noka;
		$completeurl2   = $uri."monitoring/HistoriPelayanan/NoKartu/".$noka_histori."/tglMulai/".$datde."/tglAkhir/".date("Y-m-d")."";
		$response      	= $this->_send_request_new($completeurl2, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp);
  	}
  	elseif($type == 'jml_sep_by_rujukan'){
  		// Cek faskes rujukan berdasarkan kode prov
  		$kodeprovPerujuk = $this->get_var('kodeprovPerujuk');
  		$no_rujukan = $this->get_var('no_rujukan');
  		$data_faskes = $this->_cari_faskes($base,$kodeprovPerujuk,1, true);
  		// $this->myprint_r($data_faskes);
  		if(!(isset($data_faskes['asal_faskes']))){
  			$response['metaData']['code'] = '';
  		}else{
  			// Lanjut cari jumlah SEP
  			$uid            = $this->uid;
			$timestmp       = time();
			$str            = $uid."&".$timestmp;
			$completeurl  	= $uri."Rujukan/JumlahSEP/".$data_faskes['asal_faskes']."/".$no_rujukan;
			$response       = $this->_send_request_new($completeurl, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp);

			//Set session buat insert ke log_waktu_jkn saat aksi _add_antrean_sep pada type 'send_mjkn'
			UNSET($this->S['session_jml_sep'][$this->get_var('pid')]);
			$data_sess_jml['completeurl'] = $completeurl;
			$data_sess_jml['response'] = $response;
			$data_sess_jml['code'] = $response['metaData']['code'];
			$this->S['session_jml_sep'][$this->get_var('pid')] = $data_sess_jml;

			// custom data
			$response['custom']['asal_faskes'] = $data_faskes['asal_faskes']; 
			foreach ($this->Q as $key_get => $val_get) {
				$response['custom'][$key_get] = $val_get;
			}
			
  		}
  	}
  	elseif($type == 'get_surkon')
  	{
  		$noka 			= $this->get_var('noka');
  		$timestmp       = time();
			$str            = $uid."&".$timestmp;
			$completeurl 	= $uri."RencanaKontrol/ListRencanaKontrol/Bulan/".date('m')."/Tahun/".date('Y')."/Nokartu/".$noka."/filter/2";
			$response_list 		= $this->_send_request_new($completeurl, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp);

		if(isset($response_list['metaData']['code'])){
			$timenow = strtotime(date('d-m-Y'));
			if(isset($response_list['response']['list']) && $response_list['metaData']['code'] == '200'){
				$ada_surkon = 'f';
				foreach($response_list['response']['list'] as $k => $v){
					$timekontrol = strtotime(date('d-m-Y',strtotime($v['tglRencanaKontrol'])));

					/*
					Jika Terdapat Rencana Kontrol dengan kriteria:
					- tanggal sama dgn skrg
					- poliTujuan sama dengan poli yg dipilih diawal buat regis (ini bloking di html nya)
					Maka dibuat auto kepilih
					*/
					if($v['jnsKontrol'] == '2' && $timekontrol == $timenow && $no_surkon == '')
					{
						$no_surkon = $v['noSuratKontrol'];
						$ada_surkon = 't';
					}
				}
				// myprint_r($no_surkon);
				if($ada_surkon == 't') { // Cari spesifik data per surkon
					$completeurl  	= $uri."RencanaKontrol/noSuratKontrol/".$no_surkon;
					$timestmp 		= time();
					$str            = $uid."&".$timestmp;
					$response   	= $this->_send_request_new($completeurl, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp);

					if($response['metaData']['code'] != '200'){
						if($response['metaData']['code'] != '201') 
							$response['metaData']['message'] = 'Gagal akses data surkon '.$no_surkon.', Silahkan coba beberapa saat lagi ';

						$response['metaData']['code'] = '-998';
					}
				}
				else {
					$response['metaData']['code'] = '-999';
					$response['metaData']['message'] = 'Tidak Ditemukan Surkon';
				}
			}
			else{
				$response = $response_list;
			}
		}

		if($response['metaData']['code'] != '-998' && $this->Q['from'] == 'sep') // Dari pasca ranap
		{
			//Cek faskes (apabila pasca ranap, dipastikan SEP ranap nya dibentuk dari RS yg sama, maka PPK ambil ke config)
			$kodeprovPerujuk = trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ppk_pelayanan_bpjs'"));
			$data_faskes = $this->_cari_faskes($base,$kodeprovPerujuk,2, true);
			$response['response']['custom'] = $data_faskes;
		}

		// $this->myprint_r($response);
  	}
  	elseif($type == 'get_surkon_detail')
  	{
  		$no_surkon 		= $this->Q['no_surkon'];
  		$completeurl  	= $uri."RencanaKontrol/noSuratKontrol/".$no_surkon;
		$timestmp 		= time();
		$str            = $uid."&".$timestmp;
		$response   	= $this->_send_request_new($completeurl, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp);
  	}
  	elseif($type == 'create_surkon')
  	{
		$user = $this->S['userdata']->real_name;

		$data["request"]["noSEP"] 				= $this->Q['noSEP']; // no SEP
		$data["request"]["kodeDokter"]        	= $this->Q['kodeDokter']; //kode dokter,
		$data["request"]["poliKontrol"]       	= $this->Q['poliKontrol']; //kode poli,
		$data["request"]["tglRencanaKontrol"] 	= date('Y-m-d'); //tanggal rencana kontrol, format =>  yyyy-MM-dd,
		$data["request"]["user"]              	= $user; //user pembuat rencana kontrol,

  		$timestmp       = time();
		$str            = $uid."&".$timestmp;
		$url      		= $uri."RencanaKontrol/insert";
		$data_req 		= $data;
		$data 			= json_encode($data);

		$response = $this->_send_request_post($url, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp, $data);

		if($response['metaData']['code'] == '200') // jika berhasil auto SKDP, insert juga ke DB tera
		{
			$rec = array();
			$rec['sep']                   = $data_req["request"]["noSEP"];
			$rec['noka']                  = $this->get_var('noka','','txt');
			$rec['nama_peserta']          = $this->get_var('namapeserta','','txt');
			$rec['tgl_kontrol']           = $data_req["request"]["tglRencanaKontrol"];
			$rec['kode_poli']             = $data_req["request"]["poliKontrol"];
			$rec['nama_poli']             = $this->get_var('namaPoli','','txt');
			$rec['kode_dpjp']             = $data_req["request"]["kodeDokter"];
			$rec['nama_dpjp']             = $this->get_var('namaDokter','','txt');
			$rec['data_request_kontrol']  = $data;
			$rec['diagnosa']              = $diagnosa;
			$rec['data_respon_kontrol']   = json_encode($response);
			$rec['modify_id']             = $this->S['userdata']->pid;
			$rec['modify_time']           = 'now()';
			$rec['no_surat']        	  = $response['response']['noSuratKontrol'];
			$rec['jns_kontrol']     	  = '2';
			$rec['data_respon_sep'] 	  = ''; // karna dari auto SKDP dan SEP dipastikan dari histori
			$rec['create_id']       	  = $this->S['userdata']->pid;
			
			$sql = "SELECT * FROM vclaim_rencana_kontrol_inap WHERE 1=2";
			$rs = $base->dbQuery($sql);
			$sql = $base->db->getInsertSQL($rs,$rec);

			$ok = $base->dbQuery($sql);

			if($this->Q['from'] == 'sep') // Create surkon dari Pasca Ranap, cari lagi detail surkon untuk bahan create SEP
			{
				$completeurl  	= $uri."RencanaKontrol/noSuratKontrol/".$response['response']['noSuratKontrol'];
				$timestmp 		= time();
				$str            = $uid."&".$timestmp;
				$response_d   	= $this->_send_request_new($completeurl, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp);

				if($response_d['metaData']['code'] != '200'){
					if($response_d['metaData']['code'] != '201')
						$response_d['metaData']['message'] = 'Gagal akses data surkon '.$response['response']['noSuratKontrol'].', Silahkan coba beberapa saat lagi !';

					$response_d['metaData']['code'] = '-998';
				}

				$response['detail_surkon'] = $response_d;
			}
		}
  	}
  	elseif($type == 'send_mjkn')
  	{
  		// $this->myprint_r($this->Q);
		LoadClass('modules.webservice_jknv2');
		$jkn = new webservice_jknv2($base);
		$ok_jkn = $jkn->_add_antrean_sep($base, $this->Q, 't');
		// $this->myprint_r($ok_jkn);
		$response['metaData']['code'] = $ok_jkn[0];
		$response['metaData']['message'] = $ok_jkn[1];

		// custom data
		foreach ($this->Q as $key_get => $val_get) {
			$response['custom'][$key_get] = $val_get;
		}
  	}
  	elseif($type == 'create_sep')
  	{
  		$pid = $this->Q['norm'];
  		//B: Save session create_sep
  		UNSET($this->S['session_auto_sep_jkn'][$pid]);
  		$this->S['session_auto_sep_jkn'][$pid] = json_encode($this->Q);
  		//E: Save session create_sep

  		$is_use_sep = trim(strtolower($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_auto_sep' ")));
  		if($is_use_sep == '2') // Config hanya sampe mobile JKN
  		{
  			$response['metaData']['code'] = '-999';
  			$response['metaData']['message'] = 'Konfigurasi AUTO Pembuatan SEP tidak diaktifkan';
  			$ret['resp'] = $response;	
				die(json_encode($ret));
  		}

		if($this->Q['no_kontrol'] != ''){
			if($this->Q['tipe_pasien'] != 'pasca_ranap'){
				$noSurat = trim($this->Q['no_kontrol']);
				$kodeDPJP = (trim($this->Q['kodeDokterPembuat']) == '') ? $this->Q['kd_dpjp'] : trim($this->Q['kodeDokterPembuat']);
			}else{
				$noSurat = trim($this->Q['no_kontrol']);
				$kodeDPJP = $this->Q['kd_dpjp'];
			}
		}else{
			$noSurat = '';
			$kodeDPJP = '';
		}

		$data_send = array(
			'request' => array(
				't_sep' => array(
					'noKartu' => $this->Q['noka'],
					'tglSep' => date('Y-m-d'),
					'ppkPelayanan' => trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ppk_pelayanan_bpjs'")),
					'jnsPelayanan' => 2, // {jenis pelayanan = 1. r.inap 2. r.jalan}
					'klsRawat' => array(
						'klsRawatHak' => $this->Q['klsRawatHak'],
						'klsRawatNaik' => '',
						'pembiayaan' => '',
						'penanggungJawab' => '',
					),
					'noMR' => $this->Q['norm'],
					'rujukan' => array(
						'asalRujukan' => $this->Q['asal_faskes'],
						'tglRujukan' => ($this->Q['tgl_rujukan']) ? date('Y-m-d', strtotime($this->Q['tgl_rujukan'])) : date('Y-m-d'),
						'noRujukan' => $this->Q['no_rujukan'],
						'ppkRujukan' => $this->Q['kodeprovPerujuk'],
					),
					'catatan' => '',
					'diagAwal' => $this->Q['diagnosa'],
					'poli' => array(
						'tujuan' => $this->Q['bpjs_dept_code'],//$this->Q['poliTujuan'],
						'eksekutif' => 0, // {poli eksekutif -> 0. Tidak 1.Ya}
					),
					'cob' => array(
						'cob' => 0, // {cob -> 0.Tidak 1. Ya}
					),
					'katarak' => array(
						'katarak' => 0, // {katarak --> 0.Tidak 1.Ya}
					),
					'jaminan' => array(
						'lakaLantas' => 0, // 0 : Bukan Kecelakaan lalu lintas [BKLL], 1 : KLL dan bukan kecelakaan Kerja [BKK], 2 : KLL dan KK, 3 : KK
						'noLP' => '',
						'penjamin' => array(
							'tglKejadian' => '',
							'keterangan' => '',
							'suplesi' => array(
								'suplesi' => 0, // {Suplesi --> 0.Tidak 1. Ya}
								'noSepSuplesi' => '',
								'lokasiLaka' => array(
									'kdPropinsi' => '',
									'kdKabupaten' => '',
									'kdKecamatan' => '',
								),
							),
						),
					),
					'tujuanKunj' => $tujuanKunj,
					'flagProcedure' => $flagProcedure,
					'kdPenunjang' => $kdPenunjang,
					'assesmentPel' => $assesmentPel,
					'skdp' => array(
						'noSurat' => $noSurat,
						'kodeDPJP' => $kodeDPJP,
					),
					'dpjpLayan' => $this->Q['kd_dpjp'],
					'noTelp' => $base->dbGetOne("SELECT mobile_nr1 FROM person WHERE pid = ".$pid.""), //$this->Q['mobile_nr1'], // mobilejkn_aspel
					'user' => $base->dbGetOne("SELECT name_real FROM person WHERE pid = ". @intval($this->S['userdata']->pid)),
				)
			)
		);

		//B: Proses Hardcode tujuanKunj, flagProcedure, kdPenunjang dan assesmentPel berdasarkan jenis kunjungan
		$jeniskunjungan = $this->Q['jeniskunjungan'];
		if($this->Q['tipe_pasien'] != 'pasca_ranap'){
			if($jeniskunjungan == '1' || $jeniskunjungan == '4') // SEP Kunjungan Pertama (Rujukan FKTP), Rujuk antar RS
			{
				$tujuanKunj = 0; // Normal
				$flagProcedure = '';
				$kdPenunjang = '';
				$assesmentPel = '';
			}
			elseif($jeniskunjungan == '2') // Rujuk internal
			{
				$tujuanKunj = 0; // Normal
				$flagProcedure = '';
				$kdPenunjang = '';
				$assesmentPel = $this->Q['assPelNew']; //$this->Q['customAPel']; // dari variabel (karna stlah simulasi, beda perlakuan jika FKTP di hari yg sama atau beda tgl) // mobilejkn_aspel (diganti ke variabel hasil pilihan user assPelNew)
			}
			elseif($jeniskunjungan == '3') // Kontrol
			{
				$tujuanKunj = 2; // Konsul
				$flagProcedure = '';
				$kdPenunjang = '';
				$aspel_surkon = $base->dbGetOne("SELECT kode_aspel FROM vclaim_rencana_kontrol_inap WHERE no_surat='".$noSurat."'"); // mobilejkn_aspel
				$assesmentPel = $aspel_surkon !='' ? $aspel_surkon : '5'; // Tujuan Kontrol // mobilejkn_aspel
			}
		}
		else{ // jika pasca ranap
			$tujuanKunj = 0; // Normal
			$flagProcedure = '';
			$kdPenunjang = '';
			$assesmentPel = '';
		}

		//Replace ulang
		$data_send['request']['t_sep']['tujuanKunj'] = $tujuanKunj;
		$data_send['request']['t_sep']['flagProcedure'] = $flagProcedure;
		$data_send['request']['t_sep']['kdPenunjang'] = $kdPenunjang;
		$data_send['request']['t_sep']['assesmentPel'] = $assesmentPel;
		//E: Proses Hardcode tujuanKunj, flagProcedure, kdPenunjang dan assesmentPel berdasarkan jenis kunjungan

		// $this->myprint_r($data_send);
		// $this->myprint_r($this->Q);

		$uid            = $this->uid;
		$timestmp       = time();
		$str            = $uid."&".$timestmp;
		$completeurl  	= $uri."SEP/2.0/insert";
		$data 			= json_encode($data_send);
		$data 			= str_replace('\n','',$data);
		$data 			= str_replace('\"','',$data);
		$response       = $this->_send_request_post($completeurl, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp, $data);
		$data_peserta 	= $response;
		// $this->myprint_r($response);

		$data_req 		= $data_send;
    	$data_save		= $data_send;
    	$datasimpan 	= json_encode($data_save);
		$codestatus     = $data_peserta['metaData']['code'];
		$message        = $data_peserta['metaData']['message'];
		$sep            = $data_peserta['response']['sep']['noSep'];

		if($codestatus == '200'){
	    	// B: Disamakan dgn function get_sep
			UNSET($this->S['session_bpjs_new'][$pid]);
		    $datax[$this->get_var('pid')] = $datasimpan;
		    $this->S['session_bpjs_new'] = $datax;
		    
		    //bikin session request
		    if($this->S['session_bpjs_request'][$pid] != NULL)UNSET($this->S['session_bpjs_request'][$pid]);
		    $data_req['sep_vclaim_2.0'] = $data_req;
		    $data_req[$this->get_var('pid')] = json_encode($data_req);
		    $this->S['session_bpjs_request'] = $data_req;
		    
		    //bikin session response
		    if($this->S['session_bpjs_response'][$pid] != NULL)UNSET($this->S['session_bpjs_response'][$pid]);
		    if(!empty($data_peserta['response'])) {
		      foreach($data_peserta['response'] as $key => $val) {
		        $data_peserta2['sep_vclaim_2.0'] = $val;
		      }
		      $datax2[$pid] = json_encode($data_peserta2);
		    } else {
		      $datax2 = array();
		    }

		    $this->S['session_bpjs_response'] = $datax2;
		    // E: Disamakan dgn function get_sep

		    // B: Disamakan dgn function sub_reg_session_bpjs
	    	$this->Q['no_sjp'] = $sep;
	    	$this->Q['tgl_sep'] = $data_send['request']['t_sep']['tglSep'];
		    

		    UNSET($this->S['session_bpjs'][$pid]);
		    $data_sess[$this->get_var('pid')] = $this->Q;
		    $this->S['session_bpjs'] = $data_sess;
		    // E : Disamakan dgn function sub_reg_session_bpjs
	    }

	    if($this->Q['kode_booking_jkn'] != ''){
	    	LoadClass('modules.webservice_jknv2');
			$jkn = new webservice_jknv2($base);
	    	$payload_sep['data_request'] = $data_send;
	    	$payload_sep['data_response'] = $response;
	    	$payload_s = serialize($jkn->_replace_karakter($payload_sep, "'", "`"));

	    	$ok = $base->dbQuery("UPDATE log_waktu_jkn 
	    								SET no_sep = '".$sep."' , 
	    									data_payload_autosep = '".$payload_s."' ,
	    									modify_time = 'now()' ,
	    									modify_id = ".$this->S['userdata']->pid."
	    							WHERE kode_booking = '".$this->Q['kode_booking_jkn']."' AND is_from_autosep IS TRUE 
	    							AND norm = ".$this->Q['norm']." AND regpid IS NULL ");
	    }

	    // custom data
		foreach ($this->Q as $key_get => $val_get) {
			$response['custom'][$key_get] = $val_get;
		}
  	}
	
	
	if(!(isset($response['metaData']['code']))){
		$response['metaData']['code'] = '';
		$response['metaData']['message'] = 'Gagal Akses Data ('.$type.')';
	}

	$ret['resp'] = $response;	

  	die(json_encode($ret));
  }
  //E: autosep_vclaim

	# B: mobilejkn_aspel
	function sub_select_asspel($base){
		$tpl = $base->_get_tpl('bpjs/select_asspel.html');
		$kode_aspel = $base->dbGetOne("SELECT kode_aspel from vclaim_rencana_kontrol_inap where no_surat='".$this->get_var('no_surkon')."' ");
		$jeniskunjungan = $this->get_var('jeniskunjungan'); // tambahan_kondisi_internal
		$tpl->assign(array(
			'CHK1'  => $kode_aspel=='1' ? 'selected'  : '',
			'CHK2'  => $kode_aspel=='2' ? 'selected'  : '',
			'CHK3'  => $kode_aspel=='3' ? 'selected'  : '',
			'CHK4'  => $kode_aspel=='4' ? 'selected'  : '',
			'CHK5'  => $kode_aspel=='5' ? 'selected'  : '',
			'OPT_TUJUAN_KONTROL' => ($jeniskunjungan == '2') ? '' : '<option value="5" '.($kode_aspel=='5' ? 'selected'  : '').'>Tujuan Kontrol</option>', //tambahan_kondisi_internal
			'response_jkn'  => $this->get_var('response_jkn'),
			'data_custom'   => $this->get_var('data_custom'),
			'is_from_session'       => $this->get_var('is_from_session'),
		));

		$this->tpl = $tpl;
	}
	# E: mobilejkn_aspel

} //end of class
