<?php
/**
 * Japar S:
 * Bridging PPGOS
*/
loadClass('navbar.teranavbar');

class Bridging_PPGOS extends Modules
{
	//parameter 'base' is a caller class that extends base class
	function Bridging_PPGOS(&$base,$submenu="",$from_index="")
	{
        if (!defined("BASE_LOADED")) die("Bridging_PPGOS: base class not loaded");
        //run parent's constructor
        $this->Modules();
        //register blocks
        $this->register_block(array("block","detail"));
        if (method_exists($this,"sub_$submenu"))
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }
        return $this;
	}/*}}}*/

  function sub_controller($base)/*{{{*/
  { $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
      { $func = "sub_$submenu";$this->$func($base);}
    else return $this->sub_view_flow($base);
  }/*}}}*/

/**
 * Japar: Fungsi Untuk Webpage Pengiriman PO
 *
 */

  function sub_sendPurchaseOrder($base)
  {
    $tpl = $base->_get_tpl('ppgos_send_purchase_order.html');
    $this->info_rs($base, $tpl);

    $po_id = $this->get_var('po_id', '', 'txt'); // List PO, Bisa Lebih Dari Satu (Pisah Koma)

    $tpl->assign(array(
        'PO_LIST' => json_encode(explode(",", $po_id))
    ));

    $this->tpl = $tpl;
  }

/**
 * Japar: API Di Hit Dari Webpage Pengiriman PO, Untuk Melihat Detail Pengiriman Data API
 *
 */
  function sub_apiDetailPurchaseOrderToPPGOS($base)
  {
    // $base->db->debug = 1;
    $var_po_id = $this->get_var('po_id','','txt'); //Bisa Lebih Dari 1, Pake Koma.
    $list_po_id = array_map('trim', explode(",", $var_po_id)); // Pastikan tidak ada spasi di setiap elemen
    $list_po_id = "'" . implode("','", $list_po_id) . "'"; // Gabungkan dengan tanda kutip

    $find = $base->db->Execute("
      SELECT distinct on (a.related_record_id) a.related_record_id, b.kode_spbgb as kode_po, b.po_id, b.ppgos_bridging_status, a.* 
      FROM 
      api_bridging_logs a
      INNER JOIN spb_gudang_besar b ON b.po_id::TEXT = a.related_record_id::TEXT
      WHERE a.related_table_name = 'bridging_ppgos' AND a.related_record_id IN($list_po_id)
      order by a.related_record_id, a.created_at desc
      ");

    $data = array();
    while(!$find->EOF) {
      $find->fields['link_pdf'] = "converted-po/{$find->fields['po_id']}.pdf";
      $data['data'][] = $find->fields;
      $find->moveNext();
    }

    die(json_encode($data));
  }


/**
 * Japar: API Di Hit Dari Webpage Pengiriman PO, Untuk Mengirim Data Ke PPGOS
 *
 */
  function sub_apiSendPurchaseOrderToPPGOS($base)
  {
    $var_po_id = $this->get_var('po_id','','txt'); //Bisa Lebih Dari 1, Pake Koma. Tapi Kirimnya Tetep Atu-Atu:D

    $eachPO = explode(",", $var_po_id);

    foreach($eachPO as $po_id) {
        // Cek Dulu, PDFnya ada Gak? Kalau Enggak Kok Bisa Kesini, Convert Dulu. Jadi Errorin Aja
        $poInfo = $base->db->Execute("
            SELECT a.po_id, a.kode_spbgb,
                  REGEXP_REPLACE(a.kode_spbgb, '[^A-Za-z0-9]', '', 'g') || '_' ||
                  REGEXP_REPLACE(d.nama_supp, '[ .]+', '_', 'g') AS nama_po
            FROM spb_gudang_besar a
            LEFT JOIN mst_supplier d ON a.kode_supp = d.kode_supp
            WHERE a.po_id = '{$po_id}'
        ");

        if ($poInfo->EOF || !$poInfo) {
            die(json_encode(['status' => 'error', 'message' => 'PO Tidak Ditemukan']));
        }

        $dir          = $base->kcfg['basedir'];
        $esignPath    = "{$dir}/esign/signed/{$poInfo->fields['nama_po']}-{$po_id}.pdf";
        $defaultPath  = "{$dir}/converted-po/{$po_id}.pdf";

        if (!file_exists($esignPath)) {
            die(json_encode([
                'status'  => 'error',
                'message' => 'File PDF Untuk PO Ini Belum Dilakukan Esign'
            ]));
        }

        //Gas Kita Kirim
        $is_log = 'f';
        $send = $this->sendPurchaseOrderToPpgos($base, [$po_id], $is_log);

        die(json_encode($send));

    } //Close Foreach



  }

/**
 * Japar: API Di Hit Dari Webpage Pengiriman PO, Untuk Konversi Ke PDF
 *
 */
  function sub_apiGeneratePurchaseOrderPdf($base)
  {
    $po_id = $this->get_var('po_id');

		$poInfo = $base->db->Execute("
        SELECT a.po_id, a.kode_spbgb,
               REGEXP_REPLACE(a.kode_spbgb, '[^A-Za-z0-9]', '', 'g') || '_' ||
               REGEXP_REPLACE(d.nama_supp, '[ .]+', '_', 'g') AS nama_po
        FROM spb_gudang_besar a
        LEFT JOIN mst_supplier d ON a.kode_supp = d.kode_supp
        WHERE a.po_id = '{$po_id}'
    ");

    if ($poInfo->EOF || !$poInfo) {
        die(json_encode([
            'status'  => 'error',
            'message' => "PO Tidak Ditemukan"
        ]));
    }

    $dir = $base->kcfg['basedir'];

    // Cek apakah ada PDF hasil e-sign
    $esignPath     = "esign/signed/{$poInfo->fields['nama_po']}-{$po_id}.pdf";
    $esignFullPath = "{$dir}/{$esignPath}";

    if (file_exists($esignFullPath)) {
        die(json_encode([
            'status'  => 'done',
            'url'     => $esignPath,
            'source'  => 'esignFile', 
            'po_code' => $poInfo->fields['kode_spbgb']
        ]));
    }

    // Jika tidak ada esign, cek hasil konversi (non esign)
    $folderPath  = "converted-po/{$po_id}.pdf";
    $defaultPath = "{$dir}/{$folderPath}";

    if (file_exists($defaultPath)) {
        die(json_encode([
            'status'  => 'done',
            'url'     => $folderPath,
            'source'  => 'existFile',
            'po_code' => $poInfo->fields['kode_spbgb']
        ]));
    }

    // Terakhir jika memang tidak ada, generate PDF baru
    $linkPO  = "{$base->kcfg['url']}/cetak.php?mod=print_po_rev_noauth&cmd=print_po&kode_spbgb={$poInfo->fields['kode_spbgb']}&is_log=f&is_inpatient=f&is_aset=&from=convert";
    $filename = "{$poInfo->fields['po_id']}.pdf";
    $generate = $this->_generatePurchaseOrderPdf($base, $linkPO, $filename);

    die(json_encode([
        'status'  => 'done',
        'url'     => $generate,
        'source'  => 'newGeneratedFile',
        'po_code' => $poInfo->fields['kode_spbgb']
    ]));

  }






/**
 * Japar: Fungsi Untuk Mengirim Data PO Ke PPGOS
 *
 * @param array of int $po_id: Nomor PO / PO_ID yang akan dikirim, bentuknya array
 * @param bool $is_log: t/f
 * @return none
 */
   function sendPurchaseOrderToPpgos($base, $po_id, $is_log = 'f') 
   {
        $listApprovedPO = $this->_getApprovedPoOnly($base, $po_id, $is_log);
        // Jika Tidak Ada Data Yang Akan Dikirim
        if(count($listApprovedPO) == 0) {
          //Do Nothing
          return array(
            'status' => 'error',
            'message' => 'Tidak Ada PO Yang Akan Dikirim Ke PPGOS'
          );
        }

        // Lanjut Ketika Ada Data Yang Akan Dikirim Ke PPGOS
        // Cari Informasi POnya dulu
        $kode_unit = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ppgos_kode_unit_rs'");
        $nama_unit = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ppgos_nama_unit_rs'");

        $commaSeparatedPO = implode(",", $listApprovedPO);
        $poInfo = $base->db->Execute("
            SELECT a.po_id, a.kode_spbgb, a.tgl_spbgb, c.kode_spbgk as nomorpr, LPAD(ROW_NUMBER() OVER (ORDER BY a.create_time)::text, 2, '0') AS baris, b.kode_brg, d.nama_brg, b.banyak, b.kode_satuan, 
            b.harga_satuan, b.discount_rp, b.discount, b.subtot + b.ppnrp as total, b.ppnrp, b.subtot, a.ppgos_bridging_status, a.ppgos_tipe_po, d.id_konsol
            FROM
            spb_gudang_besar a 
            INNER JOIN spb_gudang_besar_d b ON b.po_id = a.po_id
            LEFT JOIN spb_gudang_kecil_d c ON c.kode_spbgk_d = b.nomorpr_d AND b.kode_brg = c.kode_brg 
            LEFT JOIN mst_barang d ON d.kode_brg = b.kode_brg
            WHERE a.po_id IN($commaSeparatedPO)
        ");

        $dataTobeSended = array();
        $alreadySended = array();

        if($poInfo->fields['ppgos_bridging_status'] == 'done') {
          return array(
            'status' => 'success',
            'message' => 'Semua PO Sudah Berhasil Terkirim Ke PPGOS'
          );
        }

        while(!$poInfo->EOF) {  

          $linkPO = "{$base->kcfg['url']}/cetak.php?mod=print_po_rev_noauth&cmd=print_po&kode_spbgb={$poInfo->fields['kode_spbgb']}&revno={VREVNO}&is_log=f&is_inpatient=f&is_aset=";
          $filename = "{$poInfo->fields['po_id']}.pdf";
          $convertToPDF = $this->_generatePurchaseOrderPdf($base, $linkPO, $filename);

          $dataTobeSended[$poInfo->fields['po_id']][] = array(
            "TipePO" => $poInfo->fields['ppgos_tipe_po'],
            "NomorPO" => trim($poInfo->fields['kode_spbgb']),
            "TanggalPO" => date('d.m.Y', strtotime($poInfo->fields['tgl_spbgb'])), //"27.12.2024",
            "NomorPR" => trim($poInfo->fields['nomorpr']),
            "KodeUnitRS" => $kode_unit,
            "NamaUnitRS" => $nama_unit,
            "NomorBaris" => $poInfo->fields['baris'],
					  "KodeProduk" => $poInfo->fields['id_konsol'],
            "DeskripsiProduk" => $poInfo->fields['nama_brg'],
            "JumlahPembelian" => $poInfo->fields['banyak'],
            "SatuanBeli" => $poInfo->fields['kode_satuan'],

            //Info: Harus Dibuat Decimal Maks 2 Angka Dibelakang Koma Karena Info Dari Vendornya Begitu
            "HargaSatuan" => number_format($poInfo->fields['harga_satuan'], 0, '.', ''),
            "DiskonRupiah" => number_format($poInfo->fields['discount_rp'], 0, '.', ''),
            "DiskonPersen" => number_format($poInfo->fields['discount'], 0, '.', ''),
            "ValueDiskonPersen" => number_format($poInfo->fields['discount'], 0, '.', ''),
            "HargaNetto" => number_format($poInfo->fields['subtot'], 0, '.', ''),
            "PPN" => number_format($poInfo->fields['ppnrp'], 0, '.', ''),
            "Total" => number_format($poInfo->fields['total'], 0, '.', ''),
          );

          $poInfo->moveNext();
        }

        if(count($dataTobeSended) <= 0) {
          return array(
            'status' => 'error',
            'message' => 'Tidak Ada PO Yang Akan Dikirim Ke PPGOS'
          );
        }

        foreach($dataTobeSended as $po_id => $detailPO) { //Dikirim Satu Persatu, Per PO
          $pdfPathLocation = $this->_getPurchaseOrderPdfPath($base, $po_id);
          $pdfData = new CURLFile(realpath($pdfPathLocation),'application/pdf',"PO_{$po_id}_teraMedik.pdf");

          $dataBody = array(
              'data_po' => json_encode($detailPO),
              'pdf_file' => $pdfData
          );
          $additional_info = array(
            'related_table' => 'bridging_ppgos',
            'related_id' => $po_id
          );
          $send = $this->_sendRequestToPPGOS($base, 'POST', '/soho_api/po_ehospital', $dataBody, $additional_info);
					error_log(json_encode($send));
          if($send['Status'] == "S") {
            $bridging['status'] = "success";

            // Update Status:
            $base->db->Execute("UPDATE spb_gudang_besar SET ppgos_bridging_status = 'done' WHERE po_id = '{$po_id}'");
          } else {
            $bridging['status'] = "error";
            $bridging['message'] = $send['Message'];
						$bridging['po_code'] = $detailPO[0]['NomorPO'];

            // Update Status:
            $base->db->Execute("UPDATE spb_gudang_besar SET ppgos_bridging_status = 'fail' WHERE po_id = '{$po_id}'");
          }
          $response[$po_id] = $bridging;
        }

        return $response;
        
   }

/**
 * Japar: Fungsi Untuk Mencari PDF PO Yang Sudah Dikonversi, Jika Belum Nanti Dikonversi Saja Disini
 *
 * @param int $po_id Nomor PO / PO_ID yang akan dicari
 * @return text Path PDF
 */
  function _getPurchaseOrderPdfPath($base, $po_id)
  {
    $dir = $base->kcfg['basedir'];

    $poInfo = $base->db->Execute("
        SELECT a.po_id, a.kode_spbgb,
               REGEXP_REPLACE(a.kode_spbgb, '[^A-Za-z0-9]', '', 'g') || '_' ||
               REGEXP_REPLACE(d.nama_supp, '[ .]+', '_', 'g') AS nama_po
        FROM spb_gudang_besar a
        LEFT JOIN mst_supplier d ON a.kode_supp = d.kode_supp
        WHERE a.po_id = '{$po_id}'
	");

    $esignPath = "{$dir}/esign/signed/{$poInfo->fields['nama_po']}-{$po_id}.pdf";
    if (file_exists($esignPath)) {
        return $esignPath;
    }
    
    $defaultPath = "{$base->kcfg['basedir']}/converted-po/{$po_id}.pdf";
    if(file_exists($defaultPath)) { //Udah Ada Berarti
      return $defaultPath;
    }

    // Jika Belum, Konversi Dulu
    $poInfo = $base->db->Execute("
            SELECT a.po_id, a.kode_spbgb
            FROM
            spb_gudang_besar a 
            WHERE a.po_id IN($commaSeparatedPO)
    ");

    $linkPO = "{$base->kcfg['url']}/cetak.php?mod=print_po_rev_noauth&cmd=print_po&kode_spbgb={$poInfo->fields['kode_spbgb']}&is_log=f&is_inpatient=f&is_aset=";
    $filename = "{$poInfo->fields['po_id']}.pdf";
    $convertToPDF = $this->_generatePurchaseOrderPdf($base, $linkPO, $filename);
    $generate = $this->_generatePurchaseOrderPdf($base, $linkPO, $filename);

    return $this->_getPurchaseOrderPdfPath($base, $po_id);
  }


/**
 * Japar: Fungsi Untuk Mengambil List PO Yang Sudah Diapprove Semua Saja
 *
 * @param array of int $po_id Nomor PO / PO_ID yang akan dicek
 * @return array of bool (dengan po_id sebagai index)
 */
  function _sendRequestToPPGOS($base, $method, $endpoint, $data, $additional_info)
  {

    $api_base_url = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ppgos_base_url'");
    $api_base_url .= $endpoint;

    $business_group = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ppgos_business_group'");
    $api_username = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ppgos_auth_username'");
    $api_password = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ppgos_auth_password'");

    // Inisialisasi CURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_base_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    if($method == 'POST') {
      curl_setopt($ch, CURLOPT_POST, 1);
      curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        "BusinessGroup: $business_group"
    ));
    curl_setopt($ch, CURLOPT_USERPWD, "$api_username:$api_password");
   

     // Eksekusi request
    $response = curl_exec($ch);
    $response_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $response_error = curl_error($ch);
    curl_close($ch);

    $this->logApiRequest($base, $api_base_url, $method, $data, $response, $response_status, $response, $additional_info['related_table'], $additional_info['related_id']);
    $responseArray = json_decode($response, true);
    return $responseArray;
  }

/**
 * Japar: Fungsi Untuk Log Pengiriman Data Keluar Melalui CURL
 *
 * @return NULL
*/

function logApiRequest($base, $api_url, $http_method, $request_payload, $response_payload, $response_status, $response_message, $related_table, $related_id) {
    $rec = array();
    $rec['request_url'] = $api_url;
    $rec['http_method'] = $http_method;
    $rec['request_payload'] = json_encode($request_payload);
    $rec['response_payload'] = $response_payload;
    $rec['response_status'] = $response_status;
    $rec['response_message'] = $response_message;
    $rec['related_table_name'] = $related_table;
    $rec['related_record_id'] = $related_id;

    $rs = $base->dbQuery("SELECT * FROM api_bridging_logs");
    $query = $base->db->getInsertSQL($rs, $rec);
    $base->dbQuery($query);
}




/**
 * Japar: Fungsi Untuk Mengambil List PO Yang Sudah Diapprove Semua Saja
 *
 * @param array of int $po_id Nomor PO / PO_ID yang akan dicek
 * @return array of bool (dengan po_id sebagai index)
 */
  function _getApprovedPoOnly($base, $po_id,  $is_log = 'f')
  {
        $listApprovedPO = array();
        $checkWhichApproved = $this->_isPurchaseOrderFullyApproved($base, $po_id, $is_log);
        foreach($checkWhichApproved as $po_id => $is_approved) {
            if($is_approved == 't') {
                $listApprovedPO[] = $po_id;
            }
        }

        return $listApprovedPO;
  }





/**
 * Japar: Fungsi Untuk Mengecek Apakah Sebuah PO Sudah Disetujui Semua
 *
 * @param array of int $po_id Nomor PO / PO_ID yang akan dicek
 * @return array of bool (dengan po_id sebagai index)
 */
  function _isPurchaseOrderFullyApproved($base, $po_id,  $is_log = 'f')
  {
    // $base->db->debug = 1;
    $mst_min_harga = array(
      'f' => array(
        1 => " AND a.totalall > 0", // maksimal 20jt
        // PF-244500-TC104581-CR_2488_-_Update_Nilai_dan_Perubahan_Level_Approval[AI] START
        2 => " AND a.totalall > 40000000", // lebih dari 40jt
        // PF-244500-TC104581-CR_2488_-_Update_Nilai_dan_Perubahan_Level_Approval[AI] END
        3 => " AND a.totalall > 0", // minimal 0
      ),
      't' => array(
        1 => " AND a.totalall > 0", // minimal 0
        2 => " AND a.totalall > 0", // minimal 0
        3 => " AND a.totalall >= 5000000", // minimal 5jt
      ),
    );

    $mst_min_harga = array(
      'f' => "3 AS max_level",
      't' => "(CASE 
          WHEN a.totalall > 0 AND a.totalall < 5000000 THEN 2
          WHEN a.totalall >= 5000000 THEN 3
        END) AS max_level",
    );
    $max_level .= $mst_min_harga[$is_log];
    $listSupplierBridging = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ppgos_supplier_code'");
    $listSupplierBridging = explode(",", $listSupplierBridging);
    if(count($listSupplierBridging) == 0) $listSupplierBridging = 'none';
    $listSupplierBridging = array_map('trim', $listSupplierBridging); // Pastikan tidak ada spasi di setiap elemen
    $listSupplierBridging = "'" . implode("','", $listSupplierBridging) . "'"; // Gabungkan dengan tanda kutip

    $commaSeparatedPO = implode(",", $po_id);
    $sql = "SELECT DISTINCT(a.po_id), a.po_id, a.is_approve, a.reject_at, a.kode_spbgb AS kode, $max_level
          FROM spb_gudang_besar a
          WHERE a.is_closed='f' AND a.po_id IN($commaSeparatedPO) AND a.kode_supp IN($listSupplierBridging)
          GROUP BY a.po_id";

    $executeSql = $base->db->Execute($sql);
    $sqlResult = $executeSql;

    $checkInformation = array();
    while(!$sqlResult->EOF) {
        $res = $sqlResult->fields;
        if(($res['is_approve'] >= $res['max_level'] && $res['reject_at'] < $res['max_level']) || strpos($res['kode'], 'XPO') !== false) {
            $checkInformation[$res['po_id']] = true;
        } else {
          $checkInformation[$res['po_id']] = false;
        } 

        $sqlResult->moveNext();
    }
    
    return $checkInformation;
  }

  /**
 * Japar: Fungsi Untuk Konversi Halaman PO Menjadi PDF
 *
 * @param array of int $po_id: Nomor PO / PO_ID yang akan dikirim, bentuknya array
 * @param bool $is_log: t/f
 * @return none
 */
   function _generatePurchaseOrderPdf($base, $url, $filename) 
   {      
        $convert_pdf_url = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ppgos_link_convertpdf'");
        $saveTo = "{$base->kcfg['basedir']}/converted-po/{$filename}";

        $data['x1'] = array(
                   "type"  => 'html',
                   "url"   => $url,
                   "urutan" => 1,
        );
        $data_pdf = array(
            'files'     => $data,
            'filename'  => $saveTo,
        );
        $data_pdf = stripcslashes(json_encode($data_pdf));

         $curls = curl_init();
        curl_setopt($curls,CURLOPT_CUSTOMREQUEST,"POST");
        curl_setopt($curls,CURLOPT_RETURNTRANSFER,true);
        curl_setopt($curls,CURLOPT_POSTFIELDS,$data_pdf);
        curl_setopt($curls,CURLOPT_HTTPHEADER,array('Content-Type:application/json'));
        curl_setopt($curls,CURLOPT_URL, $convert_pdf_url);
        $result = curl_exec($curls);
        $end = microtime(true);
        $info = curl_getinfo($curls);
        curl_close($curls);

        return str_replace("{$base->kcfg['basedir']}/", "", $saveTo);
   }
    
}
?>

