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
    				d.nama_gedung,
			    	e.nama_lantai,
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

        $location = explode('-',$rs_fa->fields['location']);

        $deprePerMonth = $rs_fa->fields['original_amount'] / $rs_fa->fields['age_month'];

        $payload = json_encode([
            'code'    => $rs_fa->fields['facode'],
            'name' => $rs_fa->fields['gfaname'],
            'serialNumber' => $rs_fa->fields['serial_number'],
            'ownership' => 'Owned',
            'total' => 1,
            'description' => $rs_fa->fields['gfadesc'],
            'hospitalCode' => $rs_fa->fields['hospitalcode'],
            'buildingCode' => $rs_fa->fields['hospitalcode'] . '-' .$location[0],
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
        ];

        $response_data = $this->sendRequest($url, $arrheader, $options);
		// FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] START
		$this->logData($base, $url, $options, $response_data, $gfaid);
		// FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] END

    // Sesuaikan baris ini dengan bentuk return sendRequest() Anda.
    	$body = $response_data;
    	if (isset($response_data['response']) && is_array($response_data['response'])) {
        	$body = $response_data['response'];
    	}

    	$isSuccess = isset($body['success']) && $body['success'] === true;

    	if ($isSuccess) {
        	$ret = array(
            		'status' => 'ok',
            		'code'   => 200,
            		'msg'    => isset($body['message']) ? $body['message'] : 'success',
            		'data'   => isset($body['data']) ? $body['data'] : null,
        	);
    	} else {
        	$ret = array(
            		'status' => 'error',
            		'code'   => isset($body['statusCode']) ? (int)$body['statusCode'] : 500,
            		'msg'    => isset($body['message']) ? $body['message'] : 'failed',
            		'data'   => null,
        	);
    	}

    	return json_encode($ret); // JANGAN echo 
    }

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

        if ($curlErrno) {
            return array(
                'success' => false,
                'error' => true,
                'message' => $curlError,
                'code' => $curlErrno
            );
        }

        return json_decode($response, true);
    }

    // FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] START
    private function logData($base,$url, $data = [], $response = [], $gfaid = null) {
        $dataJson  = str_replace("'", "''", json_encode($data));
	$respJson  = str_replace("'", "''", json_encode($response));
	$endpoint  = str_replace("'", "''", $url);
	$createdBy = (int) $_SESSION['userdata']->pid;
	$gfaidSql  = ($gfaid === null || $gfaid === '') ? 'NULL' : (int) $gfaid;

	$isSuccess = isset($response['success']) && $response['success'] === true;
	$logStatus = $isSuccess ? 1 : 0;

	$sql_api = "INSERT INTO api_hamster_log (endpoint, data, log_response, status, created_by, created_at, gfaid)
        	    VALUES ('$endpoint', '$dataJson', '$respJson', $logStatus, $createdBy, NOW(), $gfaidSql)";
	$ok = $base->dbquery($sql_api);
        return $ok;
    }
    // FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] END

}
