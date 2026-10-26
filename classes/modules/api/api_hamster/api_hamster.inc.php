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
class api_hamster extends Modules
{
    var $modname = "api_hamster";

	function api_hamster ( &$base, $submenu="" ) {
		$this->sub_set_origin_api();

		if (!defined("BASE_LOADED")) {
            die("patient: base class not loaded");
        };

	    $this->modules();

        $this->base_url = $base->dbGetOne("SELECT data FROM configs_rs where confname = 'url_api_hamster'");
        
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

    function sub_create_assets($base, $gfaid){
		$url = $this->base_url;

		$sql_fa = "SELECT a.*,
    				b.fatname,
			    	to_char(a.original_startdate,'DD-MM-YYYY') as original_startdate,
    				to_char(a.startdate,'DD-MM-YYYY') as startdate,
    				gfacode_seq as facode,
    				d.id_gedung,
			    	e.id_lantai,
    				f.nama_lokasi,
            g.dcccode,
            g.dccname,
    				h.header_name,
    				h.fascname,
	    			gt.kode_satuan,
    				LPAD(a.kode_supp_asset::text, 2, '0') AS hospitalcode,
    				coalesce(i.kode_supp, a.code_supp) as code_supp	
				,a.tgl_po as tgl_po
			FROM gl_fixed_asset a
			JOIN fixed_asset_type b
			    ON a.fatid = b.fatid
			LEFT JOIN gedung_fixed_asset d
			    ON d.id_gedung = split_part(location, '-', 1)
			LEFT JOIN lantai_fixed_asset e
			    ON e.id_lantai = split_part(location, '-', 2)
			LEFT JOIN lokasi_fixed_asset f
			    ON f.id_lokasi = split_part(location, '-', 3)
			LEFT JOIN dept_cost_center g
			    ON g.dccid = a.dccid
			LEFT JOIN fixed_asset_sub_category h
			    ON a.tipe_fixed_asset::int = h.fascid
			LEFT JOIN gl_transdetail gt
			    ON a.kode_spbgb = gt.other_reff_code
			    AND gt.detailnote LIKE '%' || a.gfaname || '%'
			    AND gt.gttid = 5
			LEFT JOIN mst_perusahaan_fixed_asset c
    			    ON (CASE
	            		WHEN a.kode_supp_asset = '' THEN '0'
            			ELSE COALESCE(a.kode_supp_asset,'0')
        		    END)::integer = c.mpfaid
			LEFT JOIN spb_gudang_besar i
    			    ON REPLACE(a.kode_spbgb, 'PO#', '') = i.kode_spbgb
			WHERE a.gfaid =$gfaid";
        $rs_fa = $base->dbQuery($sql_fa);

        $arrheader =  array(
            'x-token: smhhamsterteratoken',
            'Accept: application/json',
            'Content-Type: application/json',
        );


        $deprePerMonth = $rs_fa->fields['original_amount'] / $rs_fa->fields['age_month'];

        $payload = json_encode([
            'code'    => $rs_fa->fields['facode'],
            'name' => $rs_fa->fields['gfaname'],
            'serialNumber' => $rs_fa->fields['serial_number'],
            'ownership' => 'Owned',
            'total' => 1,
            'description' => $rs_fa->fields['gfadesc'],
            'hospitalCode' => $rs_fa->fields['hospitalcode'],
            'buildingCode' => $rs_fa->fields['hospitalcode'] . '-' . $rs_fa->fields['id_gedung'],
            'floorCode' => $rs_fa->fields['hospitalcode'] . '-' . $rs_fa->fields['id_gedung'] . '-' . $rs_fa->fields['id_lantai'], 
            'location' => $rs_fa->fields['nama_lokasi'],
	    	    'costCenter' => $rs_fa->fields['dcccode'] . '-' . $rs_fa->fields['dccname'],
            'procurementDate' => $rs_fa->fields['original_startdate'],
            'purchasePrice' => $rs_fa->fields['original_amount'],
            'poNumber' => $rs_fa->fields['kode_spbgb'],
            'parentCode' => $rs_fa->fields['relasi_aset'],
            'aliasNameTeramedik' => $rs_fa->fields['nama_alias'],
            'assetCategoryTera' => $rs_fa->fields['fatname'],
            'assetSubcategoryTera' => $rs_fa->fields['header_name'],
            'assetUnitTera'     => $rs_fa->fields['kode_satuan'],
            'vendorCode'	=> $rs_fa->fields['code_supp'],
            'depreciationStartDate' => $rs_fa->fields['startdate'],
            'depreciationDurationMonth' => $rs_fa->fields['age_month'],
            'depreciationValue' => $deprePerMonth,
	    	    'procurementDate' => date('d-m-Y', strtotime($rs_fa->fields['tgl_po'])),
        ]);

        $options = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            // FT-243992-TC104127-Penyesuaian_handling_response_error_hamster[AI] START
            // create asset di hamster ikut mengirim notifikasi ke approver sehingga responsenya bisa lama,
            // timeout default 15 detik membuat asset yang sebenarnya berhasil dibuat terbaca sebagai gagal
            CURLOPT_TIMEOUT => 120,
            // FT-243992-TC104127-Penyesuaian_handling_response_error_hamster[AI] END
        ];

        $response_data = $this->sendRequest($url, $arrheader, $options);

        // FT-243992-TC104127-Penyesuaian_handling_response_error_hamster[AI] START
        // sendRequest sekarang mengembalikan amplop (http_code/curl/raw/body), body = response asli hamster
        $body = $response_data['body'];
        if (!is_array($body))
        {
          // response bukan JSON yang bisa dibaca (html error page, response kosong, koneksi putus, dsb)
          $body = array(
            'success'    => false,
            'statusCode' => $response_data['http_code'],
            'message'    => $this->buildTransportMessage($response_data),
          );
        }
        // response lama sempat membungkus body asli di dalam key 'response'
        if (isset($body['response']) && is_array($body['response'])) $body = $body['response'];

        $isSuccess = $this->isHamsterSuccess($response_data, $body);

        // FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] START
        // log_response tetap diisi body asli hamster supaya report masih bisa membaca ->>'message'
        $this->logData($base, $url, $options, $body, $gfaid, $isSuccess);
        // FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] END

        if ($isSuccess)
        {
          $ret = array(
            'status' => 'ok',
            'code'   => ($response_data['http_code'] > 0) ? $response_data['http_code'] : 200,
            'msg'    => $this->flattenMessage(isset($body['message']) ? $body['message'] : 'success'),
            'data'   => isset($body['data']) ? $body['data'] : null,
          );
        }
        else
        {
          $errCode = isset($body['statusCode']) ? (int) $body['statusCode'] : 0;
          if ($errCode <= 0) $errCode = ($response_data['http_code'] > 0) ? $response_data['http_code'] : 500;

          $ret = array(
            'status' => 'error',
            'code'   => $errCode,
            'msg'    => $this->buildErrorMessage($response_data, $body),
            'data'   => null,
          );
        }

        return json_encode($ret); // JANGAN echo
    }

    /**
     * Penentuan berhasil/gagal dibuat longgar supaya response sukses tidak lagi terbaca gagal:
     * hanya dianggap gagal kalau hamster memang memberi penanda error atau koneksinya putus.
     */
    private function isHamsterSuccess($result, $body)
    {
      // koneksi gagal/timeout: tidak ada response yang bisa dinilai
      if ($result['curl_errno']) return false;

      // flag eksplisit dari hamster paling diutamakan (true / 1 / "true" / "1")
      if (isset($body['success']))
      {
        return ($body['success'] === true || $body['success'] === 1
             || $body['success'] === 'true' || $body['success'] === '1');
      }

      // body error hamster selalu membawa statusCode dan/atau error
      $statusCode = isset($body['statusCode']) ? (int) $body['statusCode'] : 0;
      if ($statusCode >= 400) return false;
      if (isset($body['error']) && $body['error'] !== '' && $body['error'] !== false) return false;

      // tanpa penanda apa pun: asset sudah terbentuk (ada id) dianggap berhasil
      if (isset($body['data']['id']) && $body['data']['id'] != '') return true;

      return ($result['http_code'] >= 200 && $result['http_code'] < 300);
    }

    /**
     * Pesan error dibuat informatif: message hamster + rincian field yang ditolak (details.issues)
     */
    private function buildErrorMessage($result, $body)
    {
      if ($result['curl_errno']) return $this->buildTransportMessage($result);

      $msg = $this->flattenMessage(isset($body['message']) ? $body['message'] : '');
      if ($msg === '') $msg = 'Response tidak valid dari Hamster (HTTP ' . $result['http_code'] . ')';

      if (isset($body['details']['issues']) && is_array($body['details']['issues']))
      {
        $detail = array();
        foreach ($body['details']['issues'] as $issue)
        {
          if (!is_array($issue)) continue;
          $field = isset($issue['field']) ? $issue['field'] : '';
          $isi   = isset($issue['issue']) ? $issue['issue'] : '';
          $baris = trim($field . ': ' . $isi, ' :');
          if (isset($issue['received']) && $issue['received'] !== '') $baris .= ' (dikirim: ' . $issue['received'] . ')';
          if ($baris !== '') $detail[] = $baris;
        }
        if (count($detail)) $msg .= ' - ' . implode('; ', $detail);
      }

      return $msg;
    }

    /**
     * Pesan untuk kegagalan di level koneksi / response yang tidak bisa diparsing
     */
    private function buildTransportMessage($result)
    {
      if ($result['curl_errno'])
      {
        $msg = 'Koneksi ke Hamster gagal: ' . $result['curl_error'] . ' (errno ' . $result['curl_errno'] . ')';
        if ($result['curl_errno'] == 28) // CURLE_OPERATION_TIMEDOUT
        {
          $msg .= '. Data kemungkinan sudah masuk di Hamster, mohon dicek dulu sebelum kirim ulang';
        }
        return $msg;
      }

      $raw = trim((string) $result['raw']);
      if ($raw === '') return 'Response kosong dari Hamster (HTTP ' . $result['http_code'] . ')';
      if (strlen($raw) > 300) $raw = substr($raw, 0, 300) . '...';
      return 'Response tidak dapat dibaca dari Hamster (HTTP ' . $result['http_code'] . '): ' . $raw;
    }

    /**
     * message dari hamster bisa berupa string atau array of string
     */
    private function flattenMessage($message)
    {
      if (is_array($message)) return trim(implode(', ', $message));
      return trim((string) $message);
    }
    // FT-243992-TC104127-Penyesuaian_handling_response_error_hamster[AI] END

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

        // FT-243992-TC104127-Penyesuaian_handling_response_error_hamster[AI] START
        // http code + raw body ikut dikembalikan supaya pemanggil bisa membedakan
        // "hamster menolak" dengan "response tidak terbaca / koneksi putus"
        return array(
            'http_code'  => (int) $httpCode,
            'curl_errno' => (int) $curlErrno,
            'curl_error' => $curlError,
            'raw'        => $response,
            'body'       => $this->decodeJsonBody($response),
        );
    }

    /**
     * json_decode yang toleran terhadap BOM / spasi / output liar sebelum-sesudah JSON,
     * supaya response sukses tidak gagal diparsing dan ikut terbaca sebagai error
     */
    private function decodeJsonBody($response)
    {
      if (!is_string($response) || trim($response) === '') return null;

      $raw = trim($response);
      if (substr($raw, 0, 3) === "\xEF\xBB\xBF") $raw = trim(substr($raw, 3));

      $decoded = json_decode($raw, true);
      if (is_array($decoded)) return $decoded;

      $start = strpos($raw, '{');
      $end   = strrpos($raw, '}');
      if ($start !== false && $end !== false && $end > $start)
      {
        $decoded = json_decode(substr($raw, $start, $end - $start + 1), true);
        if (is_array($decoded)) return $decoded;
      }

      return null;
    }
    // FT-243992-TC104127-Penyesuaian_handling_response_error_hamster[AI] END

    // FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] START
    private function logData($base,$url, $data = [], $response = [], $gfaid = null, $isSuccess = null) {
        $dataJson  = str_replace("'", "''", $this->encodeForLog($data));
	$respJson  = str_replace("'", "''", $this->encodeForLog($response));
	$endpoint  = str_replace("'", "''", $url);
	$createdBy = (int) $_SESSION['userdata']->pid;
	$gfaidSql  = ($gfaid === null || $gfaid === '') ? 'NULL' : (int) $gfaid;

	// FT-243992-TC104127-Penyesuaian_handling_response_error_hamster[AI] START
	// status log mengikuti hasil penilaian pemanggil; fallback ke flag success bila tidak dikirim
	if ($isSuccess === null) $isSuccess = isset($response['success']) && $response['success'] === true;
	// FT-243992-TC104127-Penyesuaian_handling_response_error_hamster[AI] END
	$logStatus = $isSuccess ? 1 : 0;

	$sql_api = "INSERT INTO api_hamster_log (endpoint, data, log_response, status, created_by, created_at, gfaid)
        	    VALUES ('$endpoint', '$dataJson', '$respJson', $logStatus, $createdBy, NOW(), $gfaidSql)";
	$ok = $base->dbquery($sql_api);
        return $ok;
    }

    // FT-243992-TC104127-Penyesuaian_handling_response_error_hamster[AI] START
    /**
     * json_encode bisa gagal (mis. karakter non UTF-8 dari response), hasil false akan
     * membuat kolom log_response berisi string kosong dan gagal di-cast ke jsonb pada report
     */
    private function encodeForLog($value)
    {
      $json = json_encode($value);
      if ($json === false || $json === '' || $json === null)
      {
        $json = json_encode(array('message' => 'Data tidak dapat di-encode ke JSON'));
      }
      return $json;
    }
    // FT-243992-TC104127-Penyesuaian_handling_response_error_hamster[AI] END
    // FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] END

}
