
<?php
/*
		 ___  ___  ____  __  ____  _ ___ __
		/ _ \/ _ \/ __/ / / / / /_(_) (_) /___ __
	 / ___/ // / _/  / /_/ / __/ / / / __/ // /
	/_/  /____/_/    \____/\__/_/_/_/\__/\_, /
																			/___/

  Version 1.0.0
  Author: nur.ihsan@teramedik.com
	Rule: sw=2 ts=2

  --------------------------------------------

 */

loadClass('navbar.teranavbar');
loadClass('dateparse');

class pdf_utility
{
	function default_url($server_addr) /*{{{*/
	{
		return "http://".$server_addr.":5055";
	} /*}}}*/

	function convertToPDF ($base, $data) /*{{{*/
	{
		$url = $base->dbGetOne("SELECT data::jsonb->>'esign_teratools_base_url' FROM configs_rs WHERE confname = 'esign_configs'");
		if (empty($url)) $url = $this->default_url($_SERVER['SERVER_ADDR']);
		$url .= "/convert/url-to-pdf";
		$request = self::request($url, $data);

		return $request;
	} /*}}}*/

	function mergeToPDF ($base, $data) /*{{{*/
	{
		$url = $base->dbGetOne("SELECT data::jsonb->>'esign_teratools_base_url' FROM configs_rs WHERE confname = 'esign_configs'");
		if (empty($url)) $url = $this->default_url($_SERVER['SERVER_ADDR']);
		$url .= "/pdf/convert";
		$request = self::request($url, $data);

		return $request;
	} /*}}}*/

	function findCoordinate ($base, $pdf_location, $string, $driver, $tag = 'TTD') /*{{{*/
	{
    // FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] START
    $data = array(
      'file_path' => $pdf_location,
      'string' => "[[$tag:$string]]",
      'driver' => $driver,
    );
    // FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] END

		$url = $base->dbGetOne("SELECT data::jsonb->>'esign_teratools_base_url' FROM configs_rs WHERE confname = 'esign_configs'");
		if (empty($url)) $url = $this->default_url($_SERVER['SERVER_ADDR']);
		$url .= "/pdf/find-coordinates";
		$request = self::request($url, $data);

		return $request;
	} /*}}}*/

	function request ($url, $data) /*{{{*/
	{
		$data = json_encode($data);

		$curl = curl_init();
		curl_setopt_array($curl, array(
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => '',
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 10, // limit
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST => 'POST',
			CURLOPT_POSTFIELDS => $data,
			CURLOPT_HTTPHEADER => array(
				'Content-Type: application/json'
			),
		));

		$response = curl_exec($curl);
		$http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
		$err = curl_error($curl);
		$errno = curl_errno($curl);
		curl_close($curl);

		$response = json_decode($response, true);

		/*
		myprint_r($url);
		myprint_r(json_encode(json_decode($data, true), JSON_PRETTY_PRINT));
		var_dump('response', $response);
		var_dump('err', $err);
		var_dump('errno', $errno);
		var_dump('http_code', $http_code);
		*/

		return compact(array('http_code', 'response'));
	} /*}}}*/

	static function GenerateUUID() {
		return sprintf( '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
			// 32 bits for "time_low"
			mt_rand( 0, 0xffff ), mt_rand( 0, 0xffff ),

			// 16 bits for "time_mid"
			mt_rand( 0, 0xffff ),

			// 16 bits for "time_hi_and_version",
			// four most significant bits holds version number 4
			mt_rand( 0, 0x0fff ) | 0x4000,

			// 16 bits, 8 bits for "clk_seq_hi_res",
			// 8 bits for "clk_seq_low",
			// two most significant bits holds zero and one for variant DCE1.1
			mt_rand( 0, 0x3fff ) | 0x8000,

			// 48 bits for "node"
			mt_rand( 0, 0xffff ), mt_rand( 0, 0xffff ), mt_rand( 0, 0xffff )
		);
	}

	static function pretty_print ($arr) {
		myprint_r(json_encode($arr, JSON_PRETTY_PRINT));
		return;
	}

	static function getPDFPageCount($pdfPath) {
		$command = "strings " . escapeshellarg($pdfPath) . " | sed -n 's|.*Count -\{0,1\}\([0-9]\{1,\}\).*|\\1|p' | sort -rn | head -n 1";
		$output = shell_exec($command);

		return @intval(trim($output));
	}
}

