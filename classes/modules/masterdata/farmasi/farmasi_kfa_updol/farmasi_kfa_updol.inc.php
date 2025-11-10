<?php
/**
 * Fazril <fazril.destiandi@terakorp.com>
 */
loadClass('navbar.teranavbar');
loadClass('dateparse');
class farmasi_kfa_updol extends Farmasi {
  var $tpl = '';
  var $modname = "farmasi";

  public function farmasi(&$base, $submenu = "") 
  {
      if (!defined("BASE_LOADED")) {
          die("farmasi: base class not loaded");
      }
      $this->modules();
      if (method_exists($this, "sub_$submenu")) {
          $func = "sub_$submenu";
          $this->$func($base);
      } else htmldie("farmasi: no submenu '$submenu' function");
      return $this;
  }

  public function sub_controller($base) 
  {
      $submenu = $this->get_var("cmd");
      if (method_exists($this, "sub_$submenu") && $submenu != "controller") {
          $func = "sub_$submenu";
          $this->$func($base);
      }
  }

  function sub_updol_kfa($base)  /*{{{*/ 
  {
    // $base->db->debug = true;
    $tpl = $base->_get_tpl('updol_farmasi_kfa.html');
    $myact = $this->get_var('act', '', 'txt');
    $with_data = $this->get_var('with_data', '', 'txt');
    $mod = $this->get_var('mod', '', 'txt');
    $tpl->assign(array('VMOD' => $mod, 'SID' => MYSID));

    if ($myact == 'upload') {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      
      // $this->myprint_r($data);
      
      // cek apakah judul data yang diinput adalah benar
      $title = $data[2][1];
      if ($title != "UPLOAD DOWNLOAD MASTER DATA KFA OBAT ALKES") {
          die("<script>
            alert('Wrong File');
            window.location.replace('?mod=" . $mod . "&cmd=updol_kfa&" . MYSID . "');
          </script>");
      }

      $base->db->beginTrans();
      $ok = true;
      $error_msg = "";
      
      // data dimulai dari row ke 5
      if (!empty($data)) {
          foreach ($data as $myidx => $myrow) {
              if ($myidx >= 5) {

                  // B: UPLOAD DETAIL ZAT AKTIF -> TO ARRAY
                  $arr_detail_zat_aktif = explode('|', $myrow[4]);
                  $arr = [];

                  foreach ($arr_detail_zat_aktif as $value) {
                    $temp = explode(';', $value);
                    $temp_arr = array(
                      'kode_bza' => $temp[0],
                      'nama' => $temp[1],
                      'value' => $temp[2],
                      'kode' => $temp[3]
                    );
                    array_push($arr, $temp_arr);
                  }
                  // E: UPLOAD DETAIL ZAT AKTIF -> TO ARRAY

                  $record = array();
                  $record['kode_brg'] = $myrow[1];
                  // $record['nama_brg'] = $myrow[2]; 
                  $record['komposisi'] = $myrow[3];
                  $record['komposisi_d'] = json_encode($arr);
                  // $record['kode_satuan'] = $myrow[5];
                  $record['kfa_bza'] = $myrow[6];
                  $record['kfa_pov'] = $myrow[7];
                  $record['kfa_poa'] = $myrow[8];
                  $record['kfa_poak'] = $myrow[9];
                  $record['kfa_form_code'] = $myrow[10];
                  $record['kfa_form_display'] = $myrow[11];
                  $record['route'] = $myrow[12];

                  // Validasi mandatory
                  if($myrow[1] == "") {
                    $error_msg.= "Kolom Kode Barang masih kosong (CELL: A" . $myidx . ") <br>";
                  } 
                  // elseif ($myrow[2] == "") {
                  //   $error_msg.= "Kolom Nama Barang masih kosong (CELL: B" . $myidx . ") <br>";
                  // } elseif ($myrow[5] == "") {
                  //   $error_msg.= "Kolom Satuan masih kosong (CELL: E" . $myidx . ") <br>";
                  // }

                  // if ($record['kode_brg'] == '') { // insert
                  //     $sql = "SELECT * FROM mst_barang WHERE 1=2";
                  //     $rsi = $base->dbQuery($sql);
                  //     $sqli = $base->db->getInsertSql($rsi, $record);
                  // } else { // update
                  //     $sql = "SELECT * FROM mst_barang WHERE kode_brg = " . strtoupper("'".$record['kode_brg']."'");
                  //     $rsi = $base->dbQuery($sql);
                  //     $sqli = $base->db->getUpdateSql($rsi, $record);
                  // }

                  // karena case tertentu jadinya hanya untuk update saja
                  $sql = "SELECT * FROM mst_barang WHERE kode_brg = " . strtoupper("'".$record['kode_brg']."'");
                  $rsi = $base->dbQuery($sql);
                  $sqli = $base->db->getUpdateSql($rsi, $record);

                  if ($ok && $error_msg == '' && $sqli != '') // jika ok dan tidak ada pesan error
                  {
                      $ok = $base->dbquery($sqli);
                  }
              }
          }
      }

      if ($error_msg != '') $ok = false;
      
      /*-----------------DEBUG-----------------*/
      if ($base->db->debug) {
          $base->db->rollBackTrans();
          die('DEBUG : <br>' . $error_msg);
      }
      /*-----------------DEBUG-----------------*/

      if ($ok) {
          $base->db->CommitTrans();
          die("<script>
            alert('Data telah disimpan.');
            window.location.replace('?mod=" . $mod . "&cmd=updol_kfa&" . MYSID . "');
          </script>");
      } else {
          $base->db->rollBackTrans();
          die("Data gagal disimpan. <br>" . $error_msg . " <input type='button' name='Button' value='Kembali' onclick=\"window.location.replace('?mod=" . $mod . "&cmd=updol_kfa&" . MYSID . "');\" >");
      }
    } elseif ($myact == 'download') {
      require_once (KCFG_CLASSDIR . "phpexcel/phpexcel.php");

      $objReader = PHPExcel_IOFactory::createReader('Excel5');
      ob_end_clean();
      $objPHPExcel = $objReader->load("classes/modules/migrasi_import/excel/updol_farmasi_kfa.xls");

      // MASTER DATA BARANG
      $objPHPExcel->setActiveSheetIndex(0);
      if ($with_data == 'false') $sql_filter = " AND 1=2 ";
      else $sql_filter = " AND 1=1 ";
      $sql = "SELECT *
          FROM mst_barang
          WHERE 1=1
                " . $sql_filter . "
          ORDER BY kode_brg";
      $rs = $base->dbquery($sql);
      $myidx = 5;

      // B: DOWNLOAD DETAIL ZAT AKTIF -> TO ARRAY
      /*$arr = json_decode($rs->fields['komposisi_d'], true);
      if ($with_data == 'true') {
        $arr_komposisi_d = '';
        foreach ($arr as $item) {
            $arr_komposisi_d .= $item['kode_bza'] .';'. $item['nama'] .';'. $item['value'] .';'. $item['kode'].'|';
        }
      }*/
        $arr = json_decode($rs->fields['komposisi_d'], true);
                        $arr_komposisi_d = '';

                        if ($with_data == 'true' && is_array($arr)) {
                                foreach ($arr as $item) {
                                        if (is_array($item)) {
                                                $arr_komposisi_d .= $item['kode_bza'] . ';' . $item['nama'] . ';' . $item['value'] . ';' . $item['kode'] . '|';
                                        }
                                }
                                $arr_komposisi_d = rtrim($arr_komposisi_d, '|'); // hapus karakter '|' terakhir jika ada
                        }
      $arr_komposisi_d = rtrim($arr_komposisi_d, '|'); //DELETE LAST CHARACTER '|'
      // E: DOWNLOAD DETAIL ZAT AKTIF -> TO ARRAY

      while (!$rs->EOF) {
          $objPHPExcel->getActiveSheet()->setCellValue("A" . $myidx, $rs->fields['kode_brg']);
          $objPHPExcel->getActiveSheet()->setCellValue("B" . $myidx, $rs->fields['nama_brg']);
          $objPHPExcel->getActiveSheet()->setCellValue("C" . $myidx, $rs->fields['komposisi']);
          $objPHPExcel->getActiveSheet()->setCellValue("D" . $myidx, $arr_komposisi_d);
          $objPHPExcel->getActiveSheet()->setCellValue("E" . $myidx, $rs->fields['kode_satuan']);
          $objPHPExcel->getActiveSheet()->setCellValue("F" . $myidx, $rs->fields['kfa_bza']);
          $objPHPExcel->getActiveSheet()->setCellValue("G" . $myidx, $rs->fields['kfa_pov']);
          $objPHPExcel->getActiveSheet()->setCellValue("H" . $myidx, $rs->fields['kfa_poa']);
          $objPHPExcel->getActiveSheet()->setCellValue("I" . $myidx, $rs->fields['kfa_poak']);
          $objPHPExcel->getActiveSheet()->setCellValue("J" . $myidx, $rs->fields['kfa_form_code']);
          $objPHPExcel->getActiveSheet()->setCellValue("K" . $myidx, $rs->fields['kfa_form_display']);
          $objPHPExcel->getActiveSheet()->setCellValue("L" . $myidx, $rs->fields['route']);
          $myidx++;
          $rs->movenext();
      }

      if ($with_data == 'true') {
          $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
      }
      //END - MASTER DATA BARANG

      // set sheet aktif yang pertama kali terbuka adalah sheet pertama
      $objPHPExcel->setActiveSheetIndex(0);
      // tutup 3 header dibawah jika tidak otomatis save as (download)
      header('Content-Type: application/vnd.ms-excel');
      header('Content-Disposition: attachment;filename="updol_farmasi_kfa.xls"');
      header('Cache-Control: max-age=0');
      $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
      // simpan di server
      // $objWriter->save('upload_file/payment_ar/upload_payment_ar_result.xls');
      // langsung download di browser
      $objWriter->save('php://output');
      exit;
    }
    $this->tpl = $tpl;
  }/*}}}*/

  
  function sub_updol_satuan_kfa_hl7($base)  /*{{{*/ 
  {
    // $base->db->debug = true;
    $tpl = $base->_get_tpl('updol_satuan_kfa_hl7.html');
    $myact = $this->get_var('act', '', 'txt');
    $mod = $this->get_var('mod', '', 'txt');
    $tpl->assign(array('VMOD' => $mod, 'SID' => MYSID));

    if ($myact == 'upload') {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];

      // $this->myprint_r($data);

      // cek apakah judul data yang diinput adalah benar
      $title = $data[2][1];
      if ($title != "UPLOAD DOWNLOAD SATUAN KFA HL7") {
          die("<script>
            alert('Wrong File');
            window.location.replace('?mod=" . $mod . "&cmd=updol_satuan_kfa_hl7&" . MYSID . "');
          </script>");
      }

      $base->db->beginTrans();
      $ok = true;
      $error_msg = "";

      // data dimulai dari row ke 5
      if (!empty($data)) {
          foreach ($data as $myidx => $myrow) {
              if ($myidx >= 5) {

                  $kode_satuan = $myrow[1];
                  $record['kode_hl7'] = $myrow[3];
                  $record['display_hl7'] = $myrow[4];

                  // Validasi mandatory
                  if ($myrow[1] == "") {
                    $error_msg.= "Kolom Kode Satuan masih kosong (CELL: A" . $myidx . ") <br>";
                  } elseif ($myrow[2] == "") {
                    $error_msg.= "Kolom Satuan masih kosong (CELL: B" . $myidx . ") <br>";
                  }

                  $sql = "SELECT * FROM mst_satuan WHERE kode_satuan = '{$kode_satuan}'";
                  $rsi = $base->dbQuery($sql);
                  $sqli = $base->db->getUpdateSql($rsi, $record);

                  if ($ok && $error_msg == '' && $sqli != '') // jika ok dan tidak ada pesan error
                  {
                      $ok = $base->dbquery($sqli);
                  }
              }
          }
      }

      if ($error_msg != '') $ok = false;

      /*-----------------DEBUG-----------------*/
      if ($base->db->debug) {
          $base->db->rollBackTrans();
          die('DEBUG : <br>' . $error_msg);
      }
      /*-----------------DEBUG-----------------*/

      if ($ok) {
          $base->db->CommitTrans();
          die("<script>
            alert('Data telah disimpan.');
            window.location.replace('?mod=" . $mod . "&cmd=updol_satuan_kfa_hl7&" . MYSID . "');
          </script>");
      } else {
          $base->db->rollBackTrans();
          die("Data gagal disimpan. <br>" . $error_msg . " <input type='button' name='Button' value='Kembali' onclick=\"window.location.replace('?mod=" . $mod . "&cmd=updol_satuan_kfa_hl7&" . MYSID . "');\" >");
      }
    } elseif ($myact == 'download') {
      require_once (KCFG_CLASSDIR . "phpexcel/phpexcel.php");

      $objReader = PHPExcel_IOFactory::createReader('Excel5');
      ob_end_clean();
      $objPHPExcel = $objReader->load("classes/modules/migrasi_import/excel/updol_satuan_kfa_hl7.xls");

      $objPHPExcel->setActiveSheetIndex(0);
      $sql = "SELECT * FROM mst_satuan ORDER BY kode_satuan";
      $rs = $base->dbquery($sql);
      $startRowA = 5;

      while (!$rs->EOF) {
          $objPHPExcel->getActiveSheet()->setCellValue("A" . $startRowA, $rs->fields['kode_satuan']);
          $objPHPExcel->getActiveSheet()->setCellValue("B" . $startRowA, $rs->fields['satuan']);
          $objPHPExcel->getActiveSheet()->setCellValue("C" . $startRowA, $rs->fields['kode_hl7']);
          $objPHPExcel->getActiveSheet()->setCellValue("D" . $startRowA, $rs->fields['display_hl7']);
          $startRowA++;
          $rs->movenext();
      }

      $objPHPExcel->setActiveSheetIndex(1);
      $sql = "SELECT kode_hl7, display_hl7 FROM mst_satuan_hl7 ORDER BY mshl7id";
      $rs = $base->dbquery($sql);
      $startRowB = 5;

      while (!$rs->EOF) {
          $objPHPExcel->getActiveSheet()->setCellValue("A" . $startRowB, $rs->fields['kode_hl7']);
          $objPHPExcel->getActiveSheet()->setCellValue("B" . $startRowB, $rs->fields['display_hl7']);
          $startRowB++;
          $rs->movenext();
      }

      $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);

      // set sheet aktif yang pertama kali terbuka adalah sheet pertama
      $objPHPExcel->setActiveSheetIndex(0);

      // tutup 3 header dibawah jika tidak otomatis save as (download)
      header('Content-Type: application/vnd.ms-excel');
      header('Content-Disposition: attachment;filename="updol_satuan_kfa_hl7.xls"');
      header('Cache-Control: max-age=0');
      $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');

      // langsung download di browser
      $objWriter->save('php://output');
      exit;
    }
    $this->tpl = $tpl;
  }/*}}}*/
}
?>
