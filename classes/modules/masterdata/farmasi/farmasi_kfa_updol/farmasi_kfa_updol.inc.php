<?php
/**
 * M Fazril <fazril.destiandi@terakorp.com>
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

  function sub_updol_kfa($base, $locid = "")  /*{{{*/ 
  {
    //$base->db->debug = true;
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
      $data_group = $xls->sheets[1]['cells'];
      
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
                  $record = array();
                  $record['kode_brg'] = $myrow[1];
                  $record['nama_brg'] = $myrow[2];
                  $record['komposisi'] = $myrow[3];
                  $record['satuan'] = $myrow[4];
                  $record['kfa_bza'] = $myrow[5];
                  $record['kfa_pov'] = $myrow[6];
                  $record['kfa_poa'] = $myrow[7];
                  $record['kfa_poak'] = $myrow[8];

                  // Validasi mandatory
                  if ($myrow[1] == "") {
                    $error_msg.= "Kolom Kode Barang masih kosong (CELL: A" . $myidx . ") <br>";
                  } elseif ($myrow[2] == "") {
                    $error_msg.= "Kolom Nama Barang masih kosong (CELL: B" . $myidx . ") <br>";
                  } elseif ($myrow[3] == "") {
                    $error_msg.= "Kolom Zat Aktif masih kosong (CELL: C" . $myidx . ") <br>";
                  } elseif ($myrow[4] == "") {
                    $error_msg.= "Kolom Satuan masih kosong (CELL: D" . $myidx . ") <br>";
                  }

                  if ($record['kode_brg'] == '') { // insert
                      $record['kode_brg'] = $base->dbGetOne("SELECT nextval('laboratory_param_lpid_seq')");
                      $sql = "SELECT * FROM mst_barang WHERE 1=2";
                      $rsi = $base->dbQuery($sql);
                      $sqli = $base->db->getInsertSql($rsi, $record);
                  } else { // update
                      $sql = "SELECT * FROM mst_barang WHERE kode_brg = " . $record['kode_brg'];
                      $rsi = $base->dbQuery($sql);
                      $sqli = $base->db->getUpdateSql($rsi, $record);
                  }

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
            window.location.replace('?mod=" . $mod . "&cmd=updol_lab&" . MYSID . "');
          </script>");
      } else {
          $base->db->rollBackTrans();
          die("Data gagal disimpan. <br>" . $error_msg . " <input type='button' name='Button' value='Kembali' onclick=\"window.location.replace('?mod=" . $mod . "&cmd=updol_lab&" . MYSID . "');\" >");
      }
    } elseif ($myact == 'download') {
      require_once (KCFG_CLASSDIR . "phpexcel/phpexcel.php");

      $objReader = PHPExcel_IOFactory::createReader('Excel5');
      ob_end_clean();
      $objPHPExcel = $objReader->load("classes/modules/migrasi_import/excel/updol_laboratorium.xls");

      // MASTER DATA LAB
      $objPHPExcel->setActiveSheetIndex(0);
      if ($with_data == 'false') $sql_filter = " AND 1=2 ";
      else $sql_filter = " AND 1=1 ";
      $sql = "SELECT a.* , b.lpgrname
          FROM laboratory_param a
                  JOIN lab_paramgroup b ON a.lpgid = b.lpgid
          WHERE 1=1
                " . $sql_filter . "
          ORDER BY a.lpgid, a.lpname";
      $rs = $base->dbquery($sql);
      $myidx = 5;
      while (!$rs->EOF) {
          $objPHPExcel->getActiveSheet()->setCellValue("A" . $myidx, $rs->fields['lpid']);
          $objPHPExcel->getActiveSheet()->setCellValue("B" . $myidx, $rs->fields['lpgrname']);
          $objPHPExcel->getActiveSheet()->setCellValue("C" . $myidx, $rs->fields['lpname']);
          $objPHPExcel->getActiveSheet()->setCellValue("D" . $myidx, $rs->fields['lpsatuan']);
          $objPHPExcel->getActiveSheet()->setCellValue("E" . $myidx, $rs->fields['tipe_hasil']);
          $objPHPExcel->getActiveSheet()->setCellValue("F" . $myidx, $rs->fields['is_gross_net']);
          $objPHPExcel->getActiveSheet()->setCellValue("G" . $myidx, $rs->fields['is_test']);
          $objPHPExcel->getActiveSheet()->setCellValue("H" . $myidx, $rs->fields['is_active']);
          $objPHPExcel->getActiveSheet()->setCellValue("I" . $myidx, $rs->fields['kode_lab_loinc']);
          $objPHPExcel->getActiveSheet()->setCellValue("J" . $myidx, $rs->fields['display_lab_loinc']);
          $objPHPExcel->getActiveSheet()->setCellValue("K" . $myidx, $rs->fields['nama_lab_loinc']);
          $objPHPExcel->getActiveSheet()->setCellValue("L" . $myidx, $rs->fields['kel_lab_loinc']);
          // $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $rs->fields['kode_lis']);
          // $objPHPExcel->getActiveSheet()->setCellValue("E".$myidx, $rs->fields['kode_rujukan']);
          $myidx++;
          $rs->movenext();
      }

      if ($with_data == 'true') {
          $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
      }
      //END - MASTER DATA LAB

      // set sheet aktif yang pertama kali terbuka adalah sheet pertama
      $objPHPExcel->setActiveSheetIndex(0);
      // tutup 3 header dibawah jika tidak otomatis save as (download)
      header('Content-Type: application/vnd.ms-excel');
      header('Content-Disposition: attachment;filename="updol_laboratorium.xls"');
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
}
?>
