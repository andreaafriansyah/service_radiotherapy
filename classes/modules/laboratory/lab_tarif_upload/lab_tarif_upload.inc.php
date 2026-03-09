<?php
/**
 * Luki R <luki@terakorp.com>
	Update by ary 3/23/2004
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class lab_tarif_upload extends laboratory
{
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
			else return $this->sub_lab_tarif_upload($base);
	}/*}}}*/
		
	function sub_updol_lab($base,$locid="")/*{{{*/
	{
      //$base->db->debug = true;

      $tpl = $base->_get_tpl('updol_laboratorium.html');

      $myact = $this->get_var('act','','txt');
      $with_data = $this->get_var('with_data','','txt');
      $mod = $this->get_var('mod','','txt');

      $tpl->assign(array(
      	'VMOD' => $mod,
        'SID' => MYSID
      ));

      if($myact=='upload')
      {
        //$base->db->debug = true;

        loadClass('Spreadsheet_Excel_Reader');
        $xls = new Spreadsheet_Excel_Reader;
            
        $xls->read($_FILES['file']['tmp_name']);
        $data = $xls->sheets[0]['cells'];

        foreach ($data as $k => $v) {
          foreach ($v as $kk => $vv) {
            $data[$k][$kk] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $vv);
          }
        }

        //$this->myprint_r($data);

        // cek apakah judul data yang diinput adalah benar
        $title = $data[2][1];

        if($title != "UPLOAD DOWNLOAD MASTER DATA LABORATORIUM")
        {
          die("<script>
                  alert('Wrong File');
                  window.location.replace('?mod=".$mod."&cmd=updol_lab&".MYSID."');
                </script>");
        }

  	    $sqlgr = "SELECT * FROM lab_paramgroup WHERE 1=2";
  	    $rsgr  = $base->dbQuery($sqlgr);

        $base->db->beginTrans();
        $ok = true;
        $error_msg = "";

        // data dimulai dari row ke 5      
        if(!empty($data))
        {
          foreach($data as $myidx => $myrow)
          {
            if($myidx >= 5)
            {
              //this->myprint_r($myrow);

              $record = array();

              $record['lpid']			= $myrow[1];

              if($myrow[2]=="") $error_msg .= "Kolom Lab Group masih kosong (CELL: B".$myidx.") <br>";
              $lpgrname					= $myrow[2];

              $lpgid					= $base->dbGetOne("SELECT lpgid FROM lab_paramgroup WHERE lpgrname = '".$lpgrname."'");              
              if($lpgid=='')
              {
        				$lpgid = $base->dbGetOne("SELECT nextval('lab_paramgroup_lpgid_seq')");

        				$recordgr = array();
        				$recordgr['lpgid'] = $lpgid;
        				$recordgr['lpgrname'] = $lpgrname;

        				$sqlgr = $base->db->getInsertSql($rsgr, $recordgr);

        				if($ok && $error_msg=='' && $sqlgr!='') // jika ok dan tidak ada pesan error
        				{
        					$ok = $base->dbquery($sqlgr);
        				}
              }

              $record['lpgid']			= $lpgid;

              $record['lpname']					= $myrow[3];
              $record['lpsatuan']       = ($myrow[4]=='') ? '' : $myrow[4] ;

              if($myrow[5]=="") $error_msg .= "Kolom Tipe Hasil masih kosong (CELL: E".$myidx.") <br>";
              $record['tipe_hasil']				= $myrow[5];

              $record['is_gross_net']			= $myrow[6]=='t' ? 't' : 'f';
              $record['is_test']				= $myrow[7]=='f' ? 'f' : 't';
              //$record['is_header']				= $myrow[8]=='f' ? 'f' : 't';
              $record['is_active']				= $myrow[8]=='f' ? 'f' : 't';

              $record['kode_lis']				= $myrow[9];

              $record['kode_rujukan']			= $myrow[10];

							$record['id_konsol']      = $myrow[11];

              // cek apakah kode rujukan terdaftar
              if($record['kode_rujukan']!='')
              {
              	$cek_rujukan = $base->dbGetOne("SELECT kode_supp FROM mst_supplier WHERE kode_supp = '".$record['kode_rujukan']."' AND is_lab IS TRUE");

              	if($cek_rujukan == "") $error_msg .= "Kode Rujukan tidak ditemukan di master data rujukan (CELL: K".$myidx.") <br>";              	
              }

              //$this->myprint_r($record);

              if($record['lpid']=='')  // insert
              {
                $record['lpid'] = $base->dbGetOne("SELECT nextval('laboratory_param_lpid_seq')");

                $sql = "SELECT * FROM laboratory_param WHERE 1=2";
                $rsi  = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSql($rsi, $record);
              }
              else  // update
              {
                $sql = "SELECT * FROM laboratory_param WHERE lpid = ".$record['lpid'];
                $rsi  = $base->dbQuery($sql);
                $sqli = $base->db->getUpdateSql($rsi, $record);
              }

              if($ok && $error_msg=='' && $sqli!='') // jika ok dan tidak ada pesan error
              {
                $ok = $base->dbquery($sqli);
              }
            }
          }
        }

        if($error_msg!='')
          $ok = false;

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
          $base->db->rollBackTrans();
          die('DEBUG : <br>'.$error_msg);
        }
        /*-----------------DEBUG-----------------*/
        
        if($ok)
        {
          $base->db->CommitTrans();   
          die("<script>
                  alert('Data telah disimpan.');
                  window.location.replace('?mod=".$mod."&cmd=updol_lab&".MYSID."');
                </script>");
        }
        else
        {
          $base->db->rollBackTrans(); 
          die("Data gagal disimpan. <br>"
              .$error_msg.
              " <input type='button' name='Button' value='Kembali' onclick=\"window.location.replace('?mod=".$mod."&cmd=updol_lab&".MYSID."');\" >");
        }
      
      }
      elseif($myact=='download')
      {

        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        $objReader = PHPExcel_IOFactory::createReader('Excel5');
        ob_end_clean();
        $objPHPExcel = $objReader->load("classes/modules/migrasi_import/excel/updol_laboratorium.xls");
        
        // MASTER DATA LAB
        $objPHPExcel->setActiveSheetIndex(0);

        if($with_data=='false')
          $sql_filter = " AND 1=2 ";
        else
          $sql_filter = " AND 1=1 ";

        $sql = "SELECT a.* , b.lpgrname
                FROM laboratory_param a
                		JOIN lab_paramgroup b ON a.lpgid = b.lpgid
                WHERE 1=1
                      ".$sql_filter."
                ORDER BY a.lpgid, a.lpname";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['lpid']);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['lpgrname']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['lpname']);
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $rs->fields['lpsatuan']);
          $objPHPExcel->getActiveSheet()->setCellValue("E".$myidx, $rs->fields['tipe_hasil']);
          $objPHPExcel->getActiveSheet()->setCellValue("F".$myidx, $rs->fields['is_gross_net']);
          $objPHPExcel->getActiveSheet()->setCellValue("G".$myidx, $rs->fields['is_test']);
          $objPHPExcel->getActiveSheet()->setCellValue("H".$myidx, $rs->fields['is_active']);
          $objPHPExcel->getActiveSheet()->setCellValue("I".$myidx, $rs->fields['kode_lis']);
          $objPHPExcel->getActiveSheet()->setCellValue("J".$myidx, $rs->fields['kode_rujukan']);
					$objPHPExcel->getActiveSheet()->setCellValue("K".$myidx, $rs->fields['id_konsol']);

          $myidx++;
          $rs->movenext();
        }

        if($with_data=='true')
        {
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
        }
        //END - MASTER DATA LAB

        //GROUP LAB
        $objPHPExcel->setActiveSheetIndex(1);
        
        $sql = "SELECT * FROM lab_paramgroup ORDER BY lpgrname";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['lpgrname']);
          $myidx++;
          $rs->movenext();
        }
        //END - GROUP LAB        

        //RUJUKAN
        $objPHPExcel->setActiveSheetIndex(3);
        
        $sql = "SELECT * FROM mst_supplier WHERE is_lab IS TRUE ORDER BY nama_supp";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['kode_supp']);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['nama_supp']);
          $myidx++;
          $rs->movenext();
        }
        //END - RUJUKAN 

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
		
	function sub_updol_parent_child($base,$locid="")/*{{{*/
	{
      //$base->db->debug = true;

      $tpl = $base->_get_tpl('updol_laboratorium_parent_child.html');

      $myact = $this->get_var('act','','txt');
      $with_data = $this->get_var('with_data','','txt');
      $mod = $this->get_var('mod','','txt');

      $tpl->assign(array(
      	'VMOD' => $mod,
        'SID' => MYSID
      ));

      if($myact=='upload')
      {
        //$base->db->debug = true;

        loadClass('Spreadsheet_Excel_Reader');
        $xls = new Spreadsheet_Excel_Reader;
            
        $xls->read($_FILES['file']['tmp_name']);
        $data = $xls->sheets[0]['cells'];

        //$this->myprint_r($data);

        // cek apakah judul data yang diinput adalah benar
        $title = $data[2][1];

        if($title != "UPLOAD DOWNLOAD PARENT CHILD LABORATORIUM")
        {
          die("<script>
                  alert('Wrong File');
                  window.location.replace('?mod=".$mod."&cmd=updol_parent_child&".MYSID."');
                </script>");
        }

        $sql = "SELECT * FROM laboratory_param_detail WHERE 1=2";
        $rsi  = $base->dbQuery($sql);

        $base->db->beginTrans();
        $ok = true;
        $error_msg = "";

        $parent_child = array();

        // data dimulai dari row ke 5 , kumpukan dulu datanya     
        if(!empty($data))
        {
          foreach($data as $myidx => $myrow)
          {
            if($myidx >= 5)
            {

				if($myrow[1]=="") $error_msg .= "Kolom Id Parent masih kosong (CELL: A".$myidx.") <br>";
				$lpid_parent	= $myrow[1];

				if($myrow[3]=="") $error_msg .= "Kolom Id Child masih kosong (CELL: C".$myidx.") <br>";
				$lpid_child		= $myrow[3];

				// parent dan child tidak boleh sama
				if($lpid_parent == $lpid_child) $error_msg .= "Kolom Id Parent dan ID Child tidak boleh sama (CELL: A".$myidx." = C".$myidx.") <br>";

				if($lpid_parent != '' && $lpid_child != '')
            		$parent_child[$lpid_parent][$lpid_child] = $lpid_child;
            }
          }
        }

    		//$this->myprint_r($parent_child);

    		// insert data
    		if(!empty($parent_child))
    		{
    			foreach($parent_child as $lpid_parent => $child_detail)
    			{
    				$urutan = 1;

    				// cek apakah id sudah tersimpan
    				$cek_parent = $base->dbGetOne("SELECT lpid FROM laboratory_param WHERE lpid = ".$lpid_parent);
    				if($cek_parent == "") $error_msg .= "Id Parent : ".$lpid_parent." tidak ditemukan <br>";

            // update is_header mastering
            $sqlu = "UPDATE laboratory_param SET is_header = 't' WHERE lpid = ".$lpid_parent;
            if($ok && $error_msg=='') // jika ok dan tidak ada pesan error
            {
              $ok = $base->dbquery($sqlu);
            }

    				// hapus data lama
    				if($ok && $error_msg=='') // jika ok dan tidak ada pesan error
    				{
    					$sqldel = "DELETE FROM laboratory_param_detail WHERE lpid_parent = ".$lpid_parent;
    					$ok = $base->dbquery($sqldel);
    				}

    				if(!empty($child_detail))
    				{
    					foreach($child_detail as $lpid_child => $lpid_child_val)
    					{
    						// cek apakah id sudah tersimpan
    						$cek_child = $base->dbGetOne("SELECT lpid FROM laboratory_param WHERE lpid = ".$lpid_child);
    						if($cek_child == "") $error_msg .= "Id Child : ".$lpid_child." tidak ditemukan <br>";

    						$record = array();
    						$record['lpid_parent']	= $lpid_parent;
    						$record['lpid']			= $lpid_child;
    						$record['lpid_urut']	= $urutan;

    						//$this->myprint_r($record);

    						$sqli = $base->db->getInsertSql($rsi, $record);

    						if($ok && $error_msg=='') // jika ok dan tidak ada pesan error
    						{
    							$ok = $base->dbquery($sqli);
    						}

    						$urutan++;
    					}
    				}
    			}
    		}

        if($error_msg!='')
          $ok = false;

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
          $base->db->rollBackTrans();
          die('DEBUG : <br>'.$error_msg);
        }
        /*-----------------DEBUG-----------------*/
        
        if($ok)
        {
          $base->db->CommitTrans();   
          die("<script>
                  alert('Data telah disimpan.');
                  window.location.replace('?mod=".$mod."&cmd=updol_parent_child&".MYSID."');
                </script>");
        }
        else
        {
          $base->db->rollBackTrans(); 
          die("Data gagal disimpan. <br>"
              .$error_msg.
              " <input type='button' name='Button' value='Kembali' onclick=\"window.location.replace('?mod=".$mod."&cmd=updol_parent_child&".MYSID."');\" >");
        }
      
      }
      elseif($myact=='download')
      {

        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        $objReader = PHPExcel_IOFactory::createReader('Excel5');
        ob_end_clean();
        $objPHPExcel = $objReader->load("classes/modules/migrasi_import/excel/updol_laboratorium_parent_child.xls");
        
        // MASTER DATA LAB
        $objPHPExcel->setActiveSheetIndex(0);

        if($with_data=='false')
          $sql_filter = " AND 1=2 ";
        else
          $sql_filter = " AND 1=1 ";

        $sql = "SELECT a.* , b.lpname as parent_name, c.lpname as child_name
                FROM laboratory_param_detail a
                		JOIN laboratory_param b ON a.lpid_parent = b.lpid
                		JOIN laboratory_param c ON a.lpid = c.lpid
                		JOIN lab_paramgroup d ON b.lpgid = d.lpgid
                WHERE 1=1
                      ".$sql_filter."
                ORDER BY b.lpgid, b.lpname, a.lpid_urut";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['lpid_parent']);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['parent_name']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['lpid']);
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $rs->fields['child_name']);

          $myidx++;
          $rs->movenext();
        }

        if($with_data=='true')
        {
          $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
        }
        //END - MASTER DATA LAB

        // TINDAKAN LAB
        $objPHPExcel->setActiveSheetIndex(1);
        
        $sql = "SELECT a.* , b.lpgrname
                FROM laboratory_param a
                		JOIN lab_paramgroup b ON a.lpgid = b.lpgid
                WHERE 1=1
                ORDER BY a.lpgid, lpname";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['lpgrname']);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['lpid']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['lpname']);
          $myidx++;
          $rs->movenext();
        }
        //END -  TINDAKAN LAB        

        // set sheet aktif yang pertama kali terbuka adalah sheet pertama
        $objPHPExcel->setActiveSheetIndex(0);
        
        // tutup 3 header dibawah jika tidak otomatis save as (download)
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="updol_laboratorium_parent_child.xls"');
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

	function sub_updol_nilai_normal($base,$locid="")/*{{{*/
	{
      //$base->db->debug = true;

      $tpl = $base->_get_tpl('updol_laboratorium_nilai_normal.html');

      $myact = $this->get_var('act','','txt');
      $with_data = $this->get_var('with_data','','txt');
      $mod = $this->get_var('mod','','txt');

      $tpl->assign(array(
      	'VMOD' => $mod,
        'SID' => MYSID
      ));

      //1 = angka, 2 = text, 3 = negatif/positif, 4 = reaktif/nonreaktif
      $tipe_hasil_text = array();
      $tipe_hasil_text[1] = 'Angka';
      $tipe_hasil_text[2] = 'Text';
      $tipe_hasil_text[3] = 'Negatif Positif';
      $tipe_hasil_text[4] = 'Reaktif Non Reaktif';

      $hasil_negpos_arr = array();
      $hasil_negpos_arr[0] = 'Normal';
      $hasil_negpos_arr[1] = 'Negatif';
      $hasil_negpos_arr[2] = 'Positif';

      $hasil_reaktif_arr = array();
      $hasil_reaktif_arr[3] = 'Reaktif';
      $hasil_reaktif_arr[4] = 'Non Reaktif';
      $hasil_reaktif_arr[5] = 'Normal';

      if($myact=='upload')
      {
        //$base->db->debug = true;

        loadClass('Spreadsheet_Excel_Reader');
        $xls = new Spreadsheet_Excel_Reader;
            
        $xls->read($_FILES['file']['tmp_name']);
        $data = $xls->sheets[0]['cells'];

        //$this->myprint_r($data);

        // cek apakah judul data yang diinput adalah benar
        $title = $data[2][1];

        if($title != "UPLOAD DOWNLOAD NILAI NORMAL LABORATORIUM")
        {
          die("<script>
                  alert('Wrong File');
                  window.location.replace('?mod=".$mod."&cmd=updol_nilai_normal&".MYSID."');
                </script>");
        }

        $base->db->beginTrans();
        $ok = true;
        $error_msg = "";

        $nreff = array();

        $nreffidx = 1;

        // data dimulai dari row ke 6 , kumpukan dulu datanya     
        if(!empty($data))
        {
          foreach($data as $myidx => $myrow)
          {
            if($myidx >= 6)
            {

      				// if($myrow[1]=="") $error_msg .= "Kolom Id Parent masih kosong (CELL: A".$myidx.") <br>";
      				// $lpid_parent	= $myrow[1];

              $nreff[$nreffidx]['lpnid']    = $myrow[1];

              if($myrow[2]=="") $error_msg .= "Kolom Id Tindakan masih kosong (CELL: B".$myidx.") <br>";
              $nreff[$nreffidx]['lpid']  = $myrow[2];

              // kalau lpid kosong, lanjur ke data berikutnya (skip row)
              if($nreff[$nreffidx]['lpid']=='') continue;

              $id_tipe_hasil = $base->dbGetOne("SELECT tipe_hasil FROM laboratory_param WHERE lpid = ".$nreff[$nreffidx]['lpid']);

              if(!in_array($myrow[5],array('','f','m'))) $error_msg .= "Kolom Jenis Kelamin : ".$myrow[5]." tidak ditemukan (kosong / m / f) (CELL: E".$myidx.") <br>";
              $nreff[$nreffidx]['jkel']  = $myrow[5];

              // umur dari
              if($myrow[6]=='') $error_msg .= "Kolom Umur Dari Hari masih kosong (CELL: F".$myidx.") <br>";
              if($myrow[7]=='') $error_msg .= "Kolom Umur Dari Bulan masih kosong (CELL: F".$myidx.") <br>";
              if($myrow[8]=='') $error_msg .= "Kolom Umur Dari Tahun masih kosong (CELL: F".$myidx.") <br>";
              $nreff[$nreffidx]['var1']  = $myrow[6] + ($myrow[7] * 31) + ($myrow[8] * 365);

              // umur Sampai
              if($myrow[9]=='') $error_msg .= "Kolom Umur Sampai Hari masih kosong (CELL: F".$myidx.") <br>";
              if($myrow[10]=='') $error_msg .= "Kolom Umur Sampai Bulan masih kosong (CELL: F".$myidx.") <br>";
              if($myrow[11]=='') $error_msg .= "Kolom Umur Sampai Tahun masih kosong (CELL: F".$myidx.") <br>";
              $nreff[$nreffidx]['var2']  = $myrow[9] + ($myrow[10] * 31) + ($myrow[11] * 365);

              // kalau nilainya sama gagal
              if($nreff[$nreffidx]['var1']==$nreff[$nreffidx]['var2'])
                $error_msg .= "Kolom Umur Dari dan Sampai tidak boleh sama (CELL ROW: ".$myidx.") <br>";

              // kalau umur dari lebih besar dari umur sampai
              if($nreff[$nreffidx]['var1'] > $nreff[$nreffidx]['var2'])
                $error_msg .= "Kolom Umur Dari tidak boleh lebih besar dari Umur Sampai (CELL ROW: ".$myidx.") <br>";

              // cek apakah ada data yang overlap dengan data sebelumnya, untuk tindakan dan jenis kelamin yang sama
              $cek_overlap = '';
              if(!empty($nreff))
              {
                foreach ($nreff as $nreffcek_idx => $nreffcek_detail) 
                {
                  // kecuali data yang sama
                  if($nreffidx != $nreffcek_idx)
                  {
                    // tindakan dan jenis kelamin yang sama
                    if($nreff[$nreffidx]['lpid'] == $nreffcek_detail['lpid'] && $nreff[$nreffidx]['jkel'] == $nreffcek_detail['jkel'])
                    {
                      if($cek_overlap == '')
                      {
                        if(($nreff[$nreffidx]['var1'] >= $nreffcek_detail['var1'] && $nreff[$nreffidx]['var1'] <= $nreffcek_detail['var2'])
                          || ($nreff[$nreffidx]['var2'] >= $nreffcek_detail['var1'] && $nreff[$nreffidx]['var2'] <= $nreffcek_detail['var2'])
                          || ($nreffcek_detail['var1'] >= $nreff[$nreffidx]['var1'] && $nreffcek_detail['var1'] <= $nreff[$nreffidx]['var2'])
                          || ($nreffcek_detail['var2'] >= $nreff[$nreffidx]['var1'] && $nreffcek_detail['var2'] <= $nreff[$nreffidx]['var2']))
                          $cek_overlap = $nreffcek_idx;
                      }

                      if($cek_overlap != '')
                        $error_msg .= "Kolom Umur Dari dan Sampai (CELL ROW: ".($nreffidx + 5)."), overlap dengan data sebelumnya (CELL ROW: ".($nreffcek_idx + 5).") <br>";
                    }
                  }
                }
              }

              // cek apakah ada data yang overlap dengan data sudah tersimpan, untuk tindakan dan jenis kelamin yang sama
              // kalau sudah overlap sebelunya, ngga usah di cek
              // kalau edit, kecuali lpnid sendiri
              if($nreff[$nreffidx]['lpnid']!='') $sql_nreff_cek_filter = " AND lpnid <> ".$nreff[$nreffidx]['lpnid']." ";
              else $sql_nreff_cek_filter = "";

              if($cek_overlap == '')
              {                
                $cek_overlap = $base->dbGetone("SELECT lpnid FROM lab_param_nreff 
                                                WHERE lpid = ".$nreff[$nreffidx]['lpid']." AND jkel = '".$nreff[$nreffidx]['jkel']."'  
                                                    ".$sql_nreff_cek_filter."
                                                    AND
                                                    (
                                                      (".$nreff[$nreffidx]['var1']." BETWEEN var1 AND var2) 
                                                      OR
                                                      (".$nreff[$nreffidx]['var2']." BETWEEN var1 AND var2) 
                                                      OR
                                                      (var1 BETWEEN ".$nreff[$nreffidx]['var1']." AND ".$nreff[$nreffidx]['var2'].") 
                                                      OR
                                                      (var2 BETWEEN ".$nreff[$nreffidx]['var1']." AND ".$nreff[$nreffidx]['var2'].") 
                                                    )");
              }

              if($cek_overlap != '')
                $error_msg .= "Kolom Umur Dari dan Sampai (CELL ROW: ".($nreffidx + 5)."), overlap dengan data yang sudah tersimpan di DB. (lpnid: ".$cek_overlap.") <br>";

              // hasil angka minimal, kalau terisi cek tipe hasil
              if($id_tipe_hasil!=1 && $myrow[12]!='') $error_msg .= "Kolom Hasil Angka Minimal tidak boleh diisi jika Tipe Hasil bukan Angka (CELL: L".$myidx.") (Cek master data) <br>";
              $nreff[$nreffidx]['min']  = $myrow[12];

              // hasil angka maximal, kalau terisi cek tipe hasil
              if($id_tipe_hasil!=1 && $myrow[13]!='') $error_msg .= "Kolom Hasil Angka Maximal tidak boleh diisi jika Tipe Hasil bukan Angka (CELL: M".$myidx.") (Cek master data) <br>";
              $nreff[$nreffidx]['max']  = $myrow[13];

              // hasil text, kalau terisi cek tipe hasil
              if($id_tipe_hasil!=2 && $myrow[14]!='') $error_msg .= "Kolom Hasil Text tidak boleh diisi jika Tipe Hasil bukan Text (CELL: N".$myidx.") (Cek master data) <br>";
              $nreff[$nreffidx]['nreff_text']  = $myrow[14];

              // hasil negatif positif
              // cek kalau terisi cek tipe hasil
              if($id_tipe_hasil!=3 && $myrow[15]!='') 
                $error_msg .= "Kolom Hasil Negatif Positif tidak boleh diisi jika Tipe Hasil bukan Negatif Positif (CELL: O".$myidx.") (Cek master data) <br>";
              // cek apakah isinya sesuai
              if($id_tipe_hasil==3 && !in_array(ucfirst(strtolower($myrow[15])), $hasil_negpos_arr)) 
                $error_msg .= "Kolom Hasil Negatif Positif : ".ucfirst(strtolower($myrow[15]))." tidak ditemukan (Normal / Negatif / Positif) (CELL: O".$myidx.") <br>";
              // kalau tipe hasil negatif positif
              if($id_tipe_hasil==3)
              $nreff[$nreffidx]['nref_choise']  = array_search($myrow[15], $hasil_negpos_arr);

              // hasil Reaktif Non Reaktif
              if($id_tipe_hasil!=4 && $myrow[16]!='') 
                $error_msg .= "Kolom Hasil Reaktif Non Reaktif tidak boleh diisi jika Tipe Hasil bukan Reaktif Non Reaktif (CELL: P".$myidx.") (Cek master data) <br>";
              // cek apakah isinya sesuai
              if($id_tipe_hasil==4 && !in_array(ucwords(strtolower($myrow[16])), $hasil_reaktif_arr)) 
                $error_msg .= "Kolom Hasil Reaktif Non Reaktif : ".ucwords(strtolower($myrow[16]))." tidak ditemukan (Normal / Reaktif / Non Reaktif) (CELL: P".$myidx.") <br>";
              // kalau tipe hasil reaktif non reaktif
              if($id_tipe_hasil==4)
                $nreff[$nreffidx]['nref_choise']  = array_search($myrow[16], $hasil_reaktif_arr);

              $nreff[$nreffidx]['ref']  = $myrow[17];
              $nreff[$nreffidx]['note']  = $myrow[18];

              $nreff[$nreffidx]['is_del']  = ($myrow[19] == 't') ? 't' : 'f';

              $nreffidx++;
            }
          }
        }

    		//$this->myprint_r($nreff);

    		// insert data
    		if(!empty($nreff))
    		{
          $sql = "SELECT * FROM lab_param_nreff WHERE 1=2";
          $rsi  = $base->dbQuery($sql);

    			foreach($nreff as $myidx => $mydetail)
    			{
            $record = array();

            $record = $mydetail;

            // kalau kosong insert
            if($mydetail['lpnid']=='')
            {
              $record['lpnid'] = $base->dbGetOne("SELECT nextval('lab_param_nreff_lpnid_seq')");

              $sqli = $base->db->getInsertSql($rsi, $record);
            }
            else  // edit
            {
              $sql = "SELECT * FROM lab_param_nreff WHERE lpnid = '".$record['lpnid']."'";
              $rsu  = $base->dbQuery($sql);
              $sqli = $base->db->getUpdateSql($rsu, $record);
            }

            if($ok && $error_msg=='' && $sqli!='') // jika ok dan tidak ada pesan error
            {
              $ok = $base->dbquery($sqli);
            }
          }
    		}

        if($error_msg!='')
          $ok = false;

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
          $base->db->rollBackTrans();
          die('DEBUG : <br>'.$error_msg);
        }
        /*-----------------DEBUG-----------------*/
        
        if($ok)
        {
          $base->db->CommitTrans();   
          die("<script>
                  alert('Data telah disimpan.');
                  window.location.replace('?mod=".$mod."&cmd=updol_nilai_normal&".MYSID."');
                </script>");
        }
        else
        {
          $base->db->rollBackTrans(); 
          die("Data gagal disimpan. <br>"
              .$error_msg.
              " <input type='button' name='Button' value='Kembali' onclick=\"window.location.replace('?mod=".$mod."&cmd=updol_nilai_normal&".MYSID."');\" >");
        }
      
      }
      elseif($myact=='download')
      {
        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        $objReader = PHPExcel_IOFactory::createReader('Excel5');
        ob_end_clean();
        $objPHPExcel = $objReader->load("classes/modules/migrasi_import/excel/updol_laboratorium_nilai_normal.xls");
        
        // MASTER DATA LAB
        $objPHPExcel->setActiveSheetIndex(0);

        if($with_data=='false')
          $sql_filter = " AND 1=2 ";
        else
          $sql_filter = " AND 1=1 ";

        $sql = "SELECT a.*, 
                    format_age(a.var1) as umur_dari,
                    format_age(a.var2) as umur_sampai,
                    b.lpname , c.lpgrname, b.tipe_hasil
                FROM lab_param_nreff a
                		JOIN laboratory_param b ON a.lpid = b.lpid
                		JOIN lab_paramgroup c ON b.lpgid = c.lpgid
                WHERE 1=1
                ORDER BY c.lpgid, b.lpname";
        $rs = $base->dbquery($sql);

        $myidx = 6;
        while(!$rs->EOF)
        {

          $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['lpnid']);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['lpid']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['lpname']);

          $tipe_hasil = $tipe_hasil_text[$rs->fields['tipe_hasil']];
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $tipe_hasil);
          $objPHPExcel->getActiveSheet()->setCellValue("E".$myidx, $rs->fields['jkel']);

          // umur dari
          $umur_dari = split(';',$rs->fields['umur_dari']);
          $objPHPExcel->getActiveSheet()->setCellValue("F".$myidx, $umur_dari[2]);
          $objPHPExcel->getActiveSheet()->setCellValue("G".$myidx, $umur_dari[1]);
          $objPHPExcel->getActiveSheet()->setCellValue("H".$myidx, $umur_dari[0]);

          // umur sampai
          $umur_sampai = split(';',$rs->fields['umur_sampai']);
          $objPHPExcel->getActiveSheet()->setCellValue("I".$myidx, $umur_sampai[2]);
          $objPHPExcel->getActiveSheet()->setCellValue("J".$myidx, $umur_sampai[1]);
          $objPHPExcel->getActiveSheet()->setCellValue("K".$myidx, $umur_sampai[0]);

          // hasil angka
          $objPHPExcel->getActiveSheet()->setCellValue("L".$myidx, $rs->fields['min']);
          $objPHPExcel->getActiveSheet()->setCellValue("M".$myidx, $rs->fields['max']);

          // hasil text
          $objPHPExcel->getActiveSheet()->setCellValue("N".$myidx, $rs->fields['nref_text']);

          // hasil positif
          $objPHPExcel->getActiveSheet()->setCellValue("O".$myidx, $hasil_negpos_arr[$rs->fields['nref_choise']]);

          // hasil reaktif
          $objPHPExcel->getActiveSheet()->setCellValue("P".$myidx, $hasil_reaktif_arr[$rs->fields['nref_choise']]);

          $objPHPExcel->getActiveSheet()->setCellValue("Q".$myidx, $rs->fields['ref']);
          $objPHPExcel->getActiveSheet()->setCellValue("R".$myidx, $rs->fields['note']);
          $objPHPExcel->getActiveSheet()->setCellValue("S".$myidx, $rs->fields['is_del']);

          $myidx++;
          $rs->movenext();
        }

        if($with_data=='true')
        {
          $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
        }
        //END - MASTER DATA LAB

        // TINDAKAN LAB
        $objPHPExcel->setActiveSheetIndex(1);
        
        $sql = "SELECT a.* , b.lpgrname
                FROM laboratory_param a
                		JOIN lab_paramgroup b ON a.lpgid = b.lpgid
                WHERE 1=1
                ORDER BY a.lpgid, lpname";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['lpgrname']);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['lpid']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['lpname']);

          //1 = angka, 2 = text, 3 = negatif/positif, 4 = reaktif/nonreaktif
          $tipe_hasil = $tipe_hasil_text[$rs->fields['tipe_hasil']];
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $tipe_hasil);

          $myidx++;
          $rs->movenext();
        }
        //END -  TINDAKAN LAB        

        // set sheet aktif yang pertama kali terbuka adalah sheet pertama
        $objPHPExcel->setActiveSheetIndex(0);
        
        // tutup 3 header dibawah jika tidak otomatis save as (download)
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="updol_laboratorium_nilai_normal.xls"');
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

  function sub_updol_tarif_lab($base,$locid="")/*{{{*/
  {
      //$base->db->debug = true;

      $tpl = $base->_get_tpl('updol_laboratorium_tarif.html');

      $myact = $this->get_var('act','','txt');
      $with_data = $this->get_var('with_data','','txt');
      $mod = $this->get_var('mod','','txt');

      $periode_id_download = $this->get_var('periode_id_download','','int');
      $periode_id_upload = $this->get_var('periode_id_upload','','int');

      $fgid = $this->get_var('fgid','','int');

      $tpl->assign(array(
        'VMOD' => $mod,
        'SID' => MYSID
      ));

      //periode tarif 
      $curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()"); 
      $periode_id = $this->get_var('periode_id',$curr_periode_id);  
      $sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id FROM periode_tarif ORDER BY periode_start DESC";

      $rs4  = $base->dbQuery($sql4);
      $cmb_periode =  $rs4->getMenu2('periode_id_download',$periode_id_download,false,false,0, 'id="periode_id_download" class="textbox"');

      $rs4  = $base->dbQuery($sql4);
      $cmb_periode2 =  $rs4->getMenu2('periode_id_upload',$periode_id_upload,false,false,0, 'id="periode_id_upload" class="textbox"');
      
      //company
      $sql = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
      $rs = $base->dbQuery($sql);
      $ctipe = $rs->getMenu2('fgid',$fgid,false,0);
        
      $tpl->assign(array(
        'CMBPERIODE1'   => $cmb_periode,
        'CMBPERIODE2'   => $cmb_periode2,
        'CMBFGID'       => $ctipe,
      ));

      if($myact=='upload')
      {
        $base->db->debug = true;

        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");

        // cek apakah judul data yang diinput adalah benar
        $objReader = PHPExcel_IOFactory::createReader('Excel2007');
        $objPHPExcel = $objReader->load($_FILES['file']['tmp_name']);
        $sheet = $objPHPExcel->getSheet(0);
        $data = $sheet->toArray(null, true, true, false); 
        // false = index numerik (0,1,2...)

        $periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id_upload);
        $is_active     = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id_upload);

        $title = $data[1][0] ? $data[1][0] : '';

        if($title != "UPLOAD DOWNLOAD TARIF LABORATORIUM")
        {
            die("<script>alert('Wrong File');</script>");
        }
        /*
        |--------------------------------------------------------------------------
        | CEK FIRM GROUP (B4)
        |--------------------------------------------------------------------------
        */
        $firm_group_text = $data[3][1] ? $data[3][1] : '';
        $firm_group = explode(":", $firm_group_text);
        $fgid = $firm_group[0] ? $firm_group[0] : '';

        if($fgid=='')
        {
          die("<script>
                  alert('GROUP PERUSAHAAN TIDAK DITEMUKAN.');
                  window.location.replace('?mod=".$mod."&cmd=updol_tarif_lab&".MYSID."');
                </script>");
        }
        else
        {
          $cek_fgid = $base->dbGetone("SELECT fgid FROM firm_group WHERE fgid = ".$fgid);

          if($cek_fgid=='')
          {
            die("<script>
                    alert('GROUP PERUSAHAAN ".$firm_group_text." TIDAK DITEMUKAN DI DATABASE.');
                    window.location.replace('?mod=".$mod."&cmd=updol_tarif_lab&".MYSID."');
                  </script>");            
          }
        }

        $sqlgr = "SELECT * FROM lab_paramgroup WHERE 1=2";
        $rsgr  = $base->dbQuery($sqlgr);

        $base->db->beginTrans();
        $ok = true;
        $error_msg = "";

        $list_kelas = array();

        // colom tarif dimulai dari 
        $col_start = 7;
        $col_wide = 8;

        // data dimulai dari row ke 5      
        if(!empty($data))
        {
          foreach($data as $row_index => $myrow)
          {
              $excel_row = $row_index + 1;

              if($excel_row == 6)
              {
                  foreach($myrow as $col_index => $class_detail)
                  {
                      if($col_index >= $col_start && $class_detail != "")
                      {
                          $class_array = explode(":", $class_detail);
                          $hcid = $class_array[1] != '' ? $class_array[1] : '';
                          
                          if($hcid!='')
                              $cek_class = $base->dbGetone("SELECT hcid FROM hotel_class WHERE hcid = ".$hcid);
                          else
                              $cek_class = '';

                          if($cek_class == '')
                              $error_msg .= "Kelas ".$class_detail." tidak ditemukan (ROW 6).<br>";

                          $list_kelas[] = $class_detail;
                      }
                  }

                  if(empty($list_kelas))
                      $error_msg .= "Tidak ditemukan daftar kelas (ROW 6).<br>";
              }

              if($excel_row >= 8 && !empty($myrow[2]))
              {
                  $record = array();

                  // mapping sesuai export
                  $record['lpid']       = $myrow[0];
                  $lpgrname             = $myrow[1];
                  $record['lpname']     = $myrow[2];
                  $record['lpsatuan']   = $myrow[3];
                  $record['tipe_hasil'] = $myrow[4];
                  $record['is_test']    = ($myrow[5]=='f') ? 'f' : 't';
                  $record['is_active']  = ($myrow[6]=='f') ? 'f' : 't';

                  if($lpgrname=="")
                      $error_msg .= "Lab Group kosong (ROW ".$excel_row.")<br>";

                  if($record['tipe_hasil']=="")
                      $error_msg .= "Tipe Hasil kosong (ROW ".$excel_row.")<br>";


                  /*
                  |--------------------------------------------------------------------------
                  | CEK / INSERT GROUP
                  |--------------------------------------------------------------------------
                  */
                  $lpgid = $base->dbGetOne("SELECT lpgid FROM lab_paramgroup WHERE lpgrname = '".$lpgrname."'");

                  if($lpgid=='')
                  {
                      $lpgid = $base->dbGetOne("SELECT nextval('lab_paramgroup_lpgid_seq')");
                      $sql = "INSERT INTO lab_paramgroup(lpgid, lpgrname) VALUES ($lpgid, '".$lpgrname."')";
                      if($ok && $error_msg=='') $ok = $base->dbquery($sql);
                  }

                  $record['lpgid'] = $lpgid;


                  /*
                  |--------------------------------------------------------------------------
                  | INSERT / UPDATE laboratory_param
                  |--------------------------------------------------------------------------
                  */
                  if($record['lpid']=='')
                  {
                      $record['lpid'] = $base->dbGetOne("SELECT nextval('laboratory удов_param_lpid_seq')");
                      $sql = "SELECT * FROM laboratory_param WHERE 1=2";
                      $rsi = $base->dbQuery($sql);
                      $sqli = $base->db->getInsertSql($rsi, $record);
                  }
                  else
                  {
                      $sql = "SELECT * FROM laboratory_param WHERE lpid=".$record['lpid'];
                      $rsi = $base->dbQuery($sql);
                      $sqli = $base->db->getUpdateSql($rsi, $record);
                  }

                  if($ok && $error_msg=='' && $sqli!='')
                      $ok = $base->dbquery($sqli);


                  /*
                  |--------------------------------------------------------------------------
                  | TARIF PER KELAS
                  |--------------------------------------------------------------------------
                  */
                  $class_idx = 0;

                  foreach ($list_kelas as $class_detail)
                  {
                      $class_array = explode(":", $class_detail);
                      $hcid = $class_array[1];

                      $class_col = ($class_idx * $col_wide) + $col_start;

                      $cost_dr    = $myrow[$class_col] ? $myrow[$class_col] : 0;
                      $sales_rs   = $myrow[$class_col+1] ? $myrow[$class_col+1] : 0;
                      $cost_jp    = $myrow[$class_col+2] ? $myrow[$class_col+2] : 0;
                      $sales_bahp = $myrow[$class_col+3] ? $myrow[$class_col+3] : 0;
                      $cost_other = $myrow[$class_col+4] ? $myrow[$class_col+4] : 0;
                      $tarif      = $myrow[$class_col+5] ? $myrow[$class_col+5] : 0;
                      $kso        = $myrow[$class_col+6] ? $myrow[$class_col+6] : 0;
                      $unit_cost  = $myrow[$class_col+7] ? $myrow[$class_col+7] : 0;

                      $sales_rs = $sales_rs + $cost_jp + $sales_bahp + $cost_other;
                      $tarif    = $cost_dr + $sales_rs;

                      $cek_ltid = $base->dbGetOne("SELECT ltid FROM laboratory_tarif
                          WHERE fgid=$fgid
                          AND lpid=".$record['lpid']."
                          AND hcid=$hcid
                          AND periode_id=$periode_id_upload");

                      echo 'ltid ' . $cek_ltid . '<br>';

                      if($cek_ltid=='')
                      {
                          $sql = "INSERT INTO laboratory_tarif
                          (lpid, fgid, hcid, periode_id, periode_start, is_active,
                          cost_dr, sales_rs, cost_jp, sales_bahp, cost_other,
                          tarif, kso, unit_cost)
                          VALUES
                          (".$record['lpid'].",$fgid,$hcid,$periode_id_upload,
                          '$periode_start','$is_active',
                          $cost_dr,$sales_rs,$cost_jp,$sales_bahp,$cost_other,
                          $tarif,$kso,$unit_cost)";
                      }
                      else
                      {
                          $sql = "UPDATE laboratory_tarif SET
                          cost_dr=$cost_dr,
                          sales_rs=$sales_rs,
                          cost_jp=$cost_jp,
                          sales_bahp=$sales_bahp,
                          cost_other=$cost_other,
                          tarif=$tarif,
                          kso=$kso,
                          unit_cost=$unit_cost
                          WHERE ltid=$cek_ltid";
                      }
                      
                      $ok = $base->dbquery($sql);

                      $class_idx++;
                  }
              }
          }

        }

        if($error_msg!='')
          $ok = false;

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
          $base->db->rollBackTrans();
          die('DEBUG : <br>'.$error_msg);
        }
        /*-----------------DEBUG-----------------*/
        
        if($ok)
        {
          $base->db->CommitTrans();   
          die("<script>
                  alert('Data telah disimpan.');
                  window.location.replace('?mod=".$mod."&cmd=updol_tarif_lab&".MYSID."');
                </script>");
        }
        else
        {
          $base->db->rollBackTrans(); 
          die("Data gagal disimpan. <br>"
              .$error_msg.
              " <input type='button' name='Button' value='Kembali' onclick=\"window.location.replace('?mod=".$mod."&cmd=updol_tarif_lab&".MYSID."');\" >");
        }
      
      }
      elseif($myact=='download')
      {
        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        $objReader = PHPExcel_IOFactory::createReader('Excel2007');
        ob_end_clean();
        $objPHPExcel = $objReader->load("classes/modules/migrasi_import/excel/updol_laboratorium_tarif_new.xlsx");
        
        // MASTER DATA tarif LAB
        $objPHPExcel->setActiveSheetIndex(0);

        // set group penjamin
        $fgtext = $base->dbGetone("SELECT fgid||':'||fgname FROM firm_group WHERE fgid = ".$fgid);
        $objPHPExcel->getActiveSheet()->setCellValue("B4", $fgtext);

        // ambil kelas
        $sql = "SELECT a.* FROM hotel_class a ORDER BY a.hcid";
        $rsclass = $base->dbquery($sql);

        // kolom tarif dimulai dari
        $col_start = 7;
        $col_wide  = 8;
        $class_idx = 0;

        while (!$rsclass->EOF)
        {
            $class_col = ($class_idx * $col_wide) + $col_start;
            $col_char_start = PHPExcel_Cell::stringFromColumnIndex($class_col);

            // nama kelas
            $kelastext = $rsclass->fields['class_name'].':'.$rsclass->fields['hcid'];
            $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow($class_col, 6, $kelastext);

            // sub header
            $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow($class_col,   7, 'DR');
            $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(++$class_col,7, 'RS');
            $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(++$class_col,7, 'JP');
            $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(++$class_col,7, 'BAHP');
            $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(++$class_col,7, 'OTHER');
            $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(++$class_col,7, 'TOTAL');
            $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(++$class_col,7, 'KSO');
            $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(++$class_col,7, 'UNIT COST');

            $col_char_end = PHPExcel_Cell::stringFromColumnIndex($class_col);

            // warna selang-seling per kelas
            if($class_idx % 2 == 1)
            {
                $objPHPExcel->getActiveSheet()
                    ->getStyle($col_char_start."6:".$col_char_end."7")
                    ->getFill()
                    ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB('e3e3e3');
            }

            $class_idx++;
            $rsclass->movenext();
        }

        $col_char_end = PHPExcel_Cell::stringFromColumnIndex($class_col);
        $objPHPExcel->getActiveSheet()->getStyle('F6:'.$col_char_end.'7')->getFont()->setBold(true);

        // tampilkan data
        $sql_filter = ($with_data=='false') ? " AND 1=2 " : " AND 1=1 ";  

        $sql = "SELECT a.*, b.lpgrname
          FROM laboratory_param a
          JOIN lab_paramgroup b ON a.lpgid = b.lpgid
          WHERE 1=1 ".$sql_filter."
          ORDER BY a.lpgid, a.lpname";
        $rs = $base->dbquery($sql);

        $myidx = 8;
        while(!$rs->EOF)
        {
          $sheet = $objPHPExcel->getActiveSheet();

          $sheet->setCellValue("A".$myidx, $rs->fields['lpid']);
          $sheet->setCellValue("B".$myidx, $rs->fields['lpgrname']);
          $sheet->setCellValue("C".$myidx, $rs->fields['lpname']);
          $sheet->setCellValue("D".$myidx, $rs->fields['lpsatuan']);
          $sheet->setCellValue("E".$myidx, $rs->fields['tipe_hasil']);
          $sheet->setCellValue("F".$myidx, $rs->fields['is_test']);
          $sheet->setCellValue("G".$myidx, $rs->fields['is_active']);

          // ambil tarif per kelas
          $sql2 = "SELECT b.tarif,b.cost_dr,b.cost_jp,b.sales_bahp,
                          b.cost_other,b.sales_rs,b.kso,
                          COALESCE(b.unit_cost,0) as unit_cost
                  FROM hotel_class a
                  LEFT JOIN laboratory_tarif b
                    ON (b.hcid=a.hcid 
                    AND b.lpid={$rs->fields['lpid']}
                    AND b.fgid={$fgid}
                    AND b.periode_id={$periode_id_download})
                  ORDER BY a.hcid";

          $rs2 = $base->dbquery($sql2);

          $class_idx = 0;

          while (!$rs2->EOF)
          {
              $class_col = ($class_idx * $col_wide) + $col_start;

              $unit_cost = $rs2->fields['unit_cost'] ? $rs2->fields['unit_cost'] : 0;

              $sales_rs = $rs2->fields['sales_rs']
                          - $rs2->fields['cost_jp']
                          - $rs2->fields['sales_bahp']
                          - $rs2->fields['cost_other'];

              $sheet->setCellValueByColumnAndRow($class_col,   $myidx, $rs2->fields['cost_dr']);
              $sheet->setCellValueByColumnAndRow(++$class_col, $myidx, $sales_rs);
              $sheet->setCellValueByColumnAndRow(++$class_col, $myidx, $rs2->fields['cost_jp']);
              $sheet->setCellValueByColumnAndRow(++$class_col, $myidx, $rs2->fields['sales_bahp']);
              $sheet->setCellValueByColumnAndRow(++$class_col, $myidx, $rs2->fields['cost_other']);
              $sheet->setCellValueByColumnAndRow(++$class_col, $myidx, $rs2->fields['tarif']);
              $sheet->setCellValueByColumnAndRow(++$class_col, $myidx, $rs2->fields['kso']);
              $sheet->setCellValueByColumnAndRow(++$class_col, $myidx, $unit_cost);

              $class_idx++;
              $rs2->movenext();
          }

          $myidx++;
          $rs->movenext();
        }

        if($with_data=='true')
        {
          $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
        }

        //END - MASTER DATA LAB

        //GROUP LAB
        $objPHPExcel->setActiveSheetIndex(1);

        $sql = "SELECT * FROM lab_paramgroup ORDER BY lpgrname";
        $rs = $base->dbquery($sql);

        $myidx = 5;

        while(!$rs->EOF)
        {
            $objPHPExcel->getActiveSheet()
                ->setCellValue("A".$myidx, $rs->fields['lpgrname']);
            $myidx++;
            $rs->movenext();
        }
        //END - GROUP LAB         

        // set sheet aktif yang pertama kali terbuka adalah sheet pertama
        $objPHPExcel->setActiveSheetIndex(0);
        
        // tutup 3 header dibawah jika tidak otomatis save as (download)
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="updol_laboratorium_tarif.xlsx"');
        header('Cache-Control: max-age=0');

        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        $objWriter->save('php://output');
        exit;     
      }

      $this->tpl = $tpl;
  }/*}}}*/
  
	function sub_lab_tarif_upload($base,$locid="")/*{{{*/
	{
		loadclass('Bs_CsvUtil');
		$tpl = $base->_get_tpl('setup_tarif_lab.html');
		$tpl->defineDynamicBlock('row');
		$mode = $this->get_var('mode');
		
		//$ttid = $this->get_var('ttid',0);
		$fgid = intval($this->get_var('fgid',0));
		//$fgname = ereg_replace('[[:space:]]','_',$base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid=$fgid"));
		$did = 15;
		
		/*-- download : to file csv --*/
		if ($mode=='download')
		{
	  		$periode_id = $this->get_var('periode_id');
			$csv = new Bs_CsvUtil;
			$deptname = $base->dbGetOne("SELECT name_short FROM department WHERE did=".intval($did));
			$fgname = $base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid=".intval($fgid));
			//$ttname = $base->dbGetOne("SELECT ttname,ttid FROM tariff_type WHERE ttid=".intval($ttid));
			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename="Tariff '.$deptname.'_TYPE_'.$fgname.'.csv"');
			
			$separator = "\t";
			//line1=header
			$hdr = array("FGID","FIRM GROUP","DID","RUANGAN");
			echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
			$hdr = array($fgid,$fgname,$did,$deptname);
			echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";
			
			//kelas
			$hdr = $hdr2 = array();
			$hdr[] = "ID#";
			$hdr[] = "LAB GROUP";//add icep
			$hdr[] = "Satuan";
			$hdr[] = "NAME";
			$hdr[] = "TEST (t/f)";//add icep 220213
			$hdr2 = array("","","","","");//edit icep 220213
			$sql = "SELECT hcid,class_name FROM hotel_class WHERE is_delete IS NOT TRUE ORDER BY hcid";
			$rs = $base->dbquery($sql);
			$kelas = array();
			while (!$rs->EOF)
			{
				$hdr[] = $rs->fields['class_name'].':'.$rs->fields['hcid'];
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				
				$hdr2[] = 'DR';
				$hdr2[] = 'RS';
				$hdr2[] = 'JP';
				$hdr2[] = 'BAHP';
				$hdr2[] = 'OTHER';
				$hdr2[] = 'TOTAL';
				$hdr2[] = 'KSO';
				$rs->moveNext();
			}
			echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
			echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";
		  
			$sql = "SELECT a.lpid,a.lpsatuan,a.lpname,b.lpgid,b.lpgrname, a.is_test
				  FROM laboratory_param a ,lab_paramgroup b 
				  WHERE a.lpgid=b.lpgid
				  order by b.lpgrname, a.lpname";
			$rs = $base->dbQuery($sql);
			$arr = array();
			while (!$rs->EOF)
			{
				$arr = array($rs->fields['lpid'],str_replace(",","-",$rs->fields['lpgrname']),str_replace(",","-",$rs->fields['lpsatuan']),str_replace(",","-",$rs->fields['lpname']),str_replace(",","-",$rs->fields['is_test'])); 
				
				//cari detail harga yg sdh ada per kalas
				$sql = "SELECT b.tarif,b.cost_dr,b.cost_jp, b.sales_bahp,b.cost_other,b.sales_rs,b.kso
						FROM hotel_class a
							 LEFT JOIN laboratory_tarif b
								  ON (b.hcid=a.hcid AND b.lpid={$rs->fields['lpid']}
									 AND b.fgid={$fgid} AND b.periode_id={$periode_id})
						ORDER BY a.hcid";
				$rs2 = $base->dbquery($sql);
				while (!$rs2->EOF)
				{
					$sales_rs = $rs2->fields['sales_rs'] - $rs2->fields['cost_jp'] - $rs2->fields['sales_bahp'] - $rs2->fields['cost_other'];
					
					$arr[] = floatval($rs2->fields['cost_dr']);
					$arr[] = floatval($sales_rs);
					$arr[] = floatval($rs2->fields['cost_jp']);
					$arr[] = floatval($rs2->fields['sales_bahp']);
					$arr[] = floatval($rs2->fields['cost_other']);
					$arr[] = floatval($rs2->fields['tarif']);
					$arr[] = floatval($rs2->fields['kso']);
					$rs2->moveNext();
				}
				echo $csv->arrayToCsvString($arr,$separator)."\r\n";
				$rs->moveNext();
			}
			exit;
		}
		/*-- download : to file csv --*/
		/*-- upload : to database --*/
		elseif ($mode == 'upload')
		{
			//$base->db->debug = true;
						
			$periode_id = $this->get_var('periode_id_upload');
			$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
			$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
			
			$bs = new Bs_CsvUtil;
			$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
			$fp = @fopen($files[0]['tmp_name'],'r');
			if (!$fp){
				return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
			}
			$base->kcfg['soft_error'] = true;
			$base->db->BeginTrans();
			$sep = "\t";//default, tp bisa disesuaikan, lihat code dibawah
			$i = 0;
			$kelas = array();
			$ok = true;
			$loggingerror = "";
			
			while (!feof($fp))
			{
				$str = rtrim(fgets($fp,16384));
				$csv = $bs->csvArrayToArray(array($str),$sep);
				
				if ($i == 0) //check for separator first and other requirement
				{
					if (count($csv[0]) < 4)//separatornya salah
					{
						$old_csv = $csv;
						$sep = ';';
						$csv = $bs->csvArrayToArray(array($str),$sep);
						//check again
						if (count($csv[0]) < 4)
						{
							$old_csv = $csv;
							$sep = ',';
							$csv = $bs->csvArrayToArray(array($str),$sep);
							//check again
							if (count($csv[0]) < 4){
								return $this->sub_error_page($base,$base->getLang('CSV File ERROR.'));
							}
						}
					}
					//valid?
					if (strtoupper(rtrim($csv[0][0]))!='FGID') return $this->sub_error_page($base,$base->getLang("1st column must 'FGID'"));
					$i++;continue;//skip header
				}
				elseif ($i==1) //header content
				{
					//$ttid = $csv[0][0];
					$fgid = $csv[0][0];
					$did = $csv[0][2];
					$i++;continue;//skip header
				}
				elseif ($i==2)//blank
				{
					$i++;continue;//skip header
				}
				elseif ($i==3)//detail header 
				{
					//cari ID hcid
					//$n=4 --> hcid dimulai dari kolom ke 4, hitungan kolom dimulai dari 0, selanjutnya +6 (ada tambahan kso)
					//nambah is_test jadi hcid dimulai dari kolom ke 5, selanjutnya +6
					for ($n=5;;$n+=7)//edit icep 220213
					{			  		
						if ($csv[0][$n]=='') break;
						$_kelas = explode(':',$csv[0][$n]);				  
						$kelas[$n] = $_kelas[1];
					}
					$i++;continue;//skip header
				}
				elseif ($i==4)//detail header2
				{
					$i++;continue;//skip header
				}
				
				/* note icep :
				$csv[0][0] = ID (lpid)
				$csv[0][1] = Lab group (lpgid)
				$csv[0][2] = satuan (lpsatuan)
				$csv[0][3] = nama parameternya (lpname)
				$csv[0][4] = TEST (t/f) //add 220213
				*/
				//echo "<pre>".$csv[0][0].":".$csv[0][1].":".$csv[0][2].":".$csv[0][3]."</pre>"; //die();
				//cek dulu Lab groupnya (lpgid)
				if($csv[0][3]!=''){
					if($csv[0][1]!=''){
						// cek dulu lpgid na, aya euweuh? mun aya di skip, mun euweuh insert baru.
						$cek_lpgid = $base->dbGetOne("SELECT count(lpgid) FROM lab_paramgroup WHERE upper(lpgrname)=upper('".trim($csv[0][1])."')");
						if($cek_lpgid == 0){//lpgid na euweuh cuy
							$sqlgp = "INSERT INTO lab_paramgroup (lpgrname) VALUES ('".$csv[0][1]."')";  
							$ok = $base->dbquery($sqlgp);
							if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sqlgp");  
						}
					}else{// mun kolom lab group di file csv kosong, stop !! rollback cuy
						return $this->rollback_and_error_page($base,"LAB GROUP TIDAK BOLEH KOSONG !");
					}
				}
				//cek ID di csv
				//cek jika lpid kosong dan lpname tidak kosong
				if(($csv[0][0]=='')&&($csv[0][3]!='')) 
				{
					$lpgid = $base->dbGetOne("SELECT lpgid FROM lab_paramgroup WHERE upper(lpgrname)=upper('".trim($csv[0][1])."')");
					$sqltdk = "INSERT INTO laboratory_param (lpgid,lpsatuan,lpname,is_test) VALUES ('".$lpgid."','".$csv[0][2]."','".$csv[0][3]."','".$csv[0][4]."')";//icep 220213
					$ok = $base->dbquery($sqltdk);
					if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sqltdk");
					$csv[0][0] = $base->dbGetOne("SELECT CURRVAL('laboratory_param_lpid_seq')");
				}
				elseif($csv[0][0]!='')
				{
					//cek tdknamena hapus bukan
					if(trim(strtolower($csv[0][3]))=='hapus'){ 
						$sqltdk = "UPDATE laboratory_param SET is_active = 'f' WHERE lpid = ".$csv[0][0];
						$ok = $base->dbquery($sqltdk);
						if(!$ok) return $this->rollback_and_error_page($base,"HAPUS ERROR $sqltdk");
						$i++;continue;
					}
				}
				else
				{
					$i++;continue;
				}
				
				//cek id lpid na aya teu
				$cek_lpid = $base->dbGetOne("SELECT count(lpid) FROM laboratory_param WHERE lpid = ".@intval($csv[0][0]));
				if($cek_lpid==0){
					$loggingerror[] = "Data > ".$csv[0][0]. " : ".$csv[0][1]." : ".$csv[0][2]." : ".$csv[0][3]." : ".$csv[0][4]." > tidak ada ditabase";
					$i++;continue;
				}
				
				//tataripanna didieu
				if((!empty($kelas)) && $cek_lpid>0 )
				{
					foreach($kelas as $n=>$hcid)
					{
						$cost_dr 	= floatval($csv[0][$n]);
						$sales_rs 	= floatval($csv[0][$n+1]);
						$cost_jp 	= floatval($csv[0][$n+2]);
						$sales_bahp = floatval($csv[0][$n+3]);
						$cost_other = floatval($csv[0][$n+4]);
						
						$kso 		= floatval($csv[0][$n+6]);
						
						$sales_rs	= $sales_rs + $cost_jp + $sales_bahp + $cost_other;
						$total		= $cost_dr + $sales_rs;
						
						$cek_ltid = $base->dbGetOne("SELECT count(ltid) 
													  FROM laboratory_tarif a 
													  WHERE a.fgid=$fgid AND a.lpid = ".$csv[0][0]." AND hcid=$hcid AND periode_id = ".$periode_id);
						//cek id pttid na aya teu
						if($cek_ltid==0)
						{
							$sql = "INSERT INTO laboratory_tarif 
									(lpid, hcid, fgid, 
									 create_id, modify_id, tarif,
									 cost_dr, cost_jp, sales_bahp, cost_other, sales_rs,kso,
									 periode_id, periode_start, is_active) 
									 VALUES 
									(".$csv[0][0].", $hcid, $fgid,".
									 $_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.", $total,
									 ".$cost_dr.", ".$cost_jp.", ".$sales_bahp.", ".$cost_other.", ".$sales_rs.", ".$kso.",
									 ".$periode_id.", '".$periode_start."', '".$is_active."')";
						}
						elseif($cek_ltid==1)
						{
							$sql = "UPDATE laboratory_tarif 
									SET modify_id		= ".$_SESSION['userdata']->pid.", 
										modify_time		= NOW(), 
										tarif			= ".$total.", 
										cost_dr			=".$cost_dr.", 
										cost_jp			=".$cost_jp.", 
										sales_bahp		=".$sales_bahp.",
										cost_other		=".$cost_other.",
										sales_rs		=".$sales_rs.",
										kso				=".$kso." 
									WHERE fgid=$fgid AND lpid = ".$csv[0][0]." AND hcid=".$hcid." AND periode_id = ".$periode_id;
						}elseif($cek_ltid>1){
							$loggingerror[] = "Data sub > ".$csv[0][0]. " : ".$csv[0][1]." : ".$csv[0][2]." : ".$csv[0][3]." : ".$csv[0][4].
											  " : fgid(".$fgid.") hcid(".$hcid.") > duplicate count tarif";
							continue;
						}else{
							$loggingerror[] = "Data sub > ".$csv[0][0]. " : ".$csv[0][1]." : ".$csv[0][2]." : ".$csv[0][3]." : ".$csv[0][4].
											  " : fgid(".$fgid.") hcid(".$hcid.") > minus count tarif";
							continue;
						}
						$ok = $base->dbquery($sql);
						if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
						
					}//end looping kelas
				}//*/
			}//end while
			//die();
			if(!empty($loggingerror)){ 
				$alertnya = 'alert("Tapi terdapat beberapa invalid data';
				foreach($loggingerror as $kl=>$kv){
					$alertnya .= '\n'.$kv;
				}
				$alertnya .= '");';
			}
			
			if($base->db->debug==true){
				$base->db->rollBackTrans();
				die('DEBUG');
			}
			
			if($ok){
				$urlbalik = "?mod=upload_tarif_lab&".MYSID;
				$base->db->commitTrans();
				die("<script>alert('Upload berhasil');$loggingerror
					 window.location.replace('$urlbalik');</script>");
			}
			else
			{
				return $this->rollback_and_error_page($base,"UPDATE ERROR");
			}
		}
		/*-- upload : to database --*/
		
		//periode tarif 
		$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()"); 
		$periode_id = $this->get_var('periode_id',$curr_periode_id);  
		$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id FROM periode_tarif ORDER BY periode_start DESC";
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox"');
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode2 =  $rs4->getMenu2('periode_id_upload',$periode_id,false,false,0, 'id="periode_id" class="textbox"');
		
		//company
		$sql = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
		$rs = $base->dbQuery($sql);
		$ctipe = $rs->getMenu2('fgid',$fgid,false,0);
			
		$tpl->assign(array(
			'Periode'   => $base->getLang('Periode tarif'),
			'CMBPERIODE'  => $cmb_periode,
			'CMBPERIODEUPLOAD'  => $cmb_periode2,
			'CTIPE'   		=> $ctipe,
			'Company Type' 	=> $base->getLang('Tarif Group Perusahaan'),
			'Tariff' 		=> $base->getLang('Download Tarif Laboratorium'),
		));
		
		//list lab group
		$sql_list = "SELECT lpgid,lpgrname FROM lab_paramgroup ORDER BY lpgrname";
		$rs_list = $base->dbQuery($sql_list);
		if($rs_list->EOF) {
			$tpl->assign('row' , '<tr align="center"><td colspan="3">tidak ada data</td></tr>');
		}
		$no = 1;
		while (!$rs_list->EOF){
			$tpl->assignDynamic('row',array(
				'no'    => $no++,
				'lpgid' => $rs_list->fields['lpgid'],
				'lpgrname'=> $rs_list->fields['lpgrname'],
			));
			$tpl->parseConcatDynamic('row');
			$rs_list->moveNext();
		}
		$this->tpl = $tpl;
	}/*}}}*/


}

?>
