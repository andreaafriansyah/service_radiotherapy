<?php
/**
  * @author dadan <developer7@gmail.com>
  * 
  * 
*/
loadClass('dateparse');
loadclass('Bs_CsvUtil');
class mcu_upload extends mcu
{
  var $modname = 'mcu_upload';
  
  /**
     * Module id has a relation with doctor.
     *
     * @var array
     * @access public
     * @see $_mmidAliases
     */
		 /*var $_mmidAliases = array(
    	0  => 't_obgyn',            // OBGYN -- iwenk;
        1  => 't_fisik',          // MEDICAL OFFICER CHECK & REVIEW
        2  => 't_regis',          // REG OPD ADMINISTRATION FEES
        3  => 't_food',           // FOOD EXPENSES
        4  => 't_internist_cons', // CONSULTATION INTERNIST 
        5  => 't_internist_rev',  // INTERNIST REVIEW 
        6  => 't_obg_usg_vaginal',// TREATMENT OBG USG TRANSVAGINAL
        7  => 't_obg_periksa',    // TREATMENT OBG PEMERIKSAAN GINEKOLOGIK
        8  => 't_lab',            // Pemeriksaan Laboratorium
        9  => 't_rad',            // Pemeriksaan Radiologi
        10 => 't_obg_usg_dominal',// TREATMENT OBG USG TRANSABDOMINAL
        11 => 't_kardiologi',     // CONSULTATION CARDIOLOGIST 
        12 => 't_gigi',           // DENTAL CONSULTATION
        13 => 't_eq_treadmill',   // EQUIPT USE TREADMILL
        14 => 't_eq_spyrometer',  // EQUIPT USE SPYROMETER
        15 => 't_eq_ecg',         // EQUIPT USE ECG
        16 => 't_facility_other', // FACILITY OTHER
        17 => 't_eq_usg2d',       // EQUIPT USE USG 2D
				18 => 't_neurologi',			// NEUROLOGI
				19 => 't_bedah_pria',			// BEDAH (PRIA)
				20 => 't_bedah_wanita',	  // BEDAH (WANITA)
        21 => 't_facility_other', // FACILITY OTHER
        22 => 't_eq_usg2d',       // EQUIPT USE USG 2D
				23 => 't_makan_malam',    // MAKAN MALAM
    );*/
		
		var $_mmidAliases = array(
			0	=> 't_spesialis_kebidanan',            		// OBGYN -- iwenk;
			1	=> 't_pemeriksaan_fisik_oleh_dokter_mcu', // MEDICAL OFFICER CHECK & REVIEW
			2	=> 't_biaya_registrasi_administrasi_mcu', // REG OPD ADMINISTRATION FEES
			3	=> 't_spesialis_kulit_dan_kelamin',       // Spesialis Kulit dan Kelamin
			4	=> 't_spesialis_penyakit_dalam',          // Spesialis Penyakit Dalam
			5	=> 't_spesialis_bedah',            				// Spesialis Bedah
			6	=> 't_spesialis_jantung',            			// Spesialis Jantung
			7	=> 't_spesialis_gigi',            				// Spesialis Gigi
			8	=> 't_laboratorium',            					// LAB
			9	=> 't_radiologi',            							// RAD
			10	=> 't_treadmill',            						// 
			11	=> 't_ekg',            									// 
			12	=> 't_eeg',            									// 
			13	=> 't_endoscopy_gastroduodenoskopi',    // Endoscopy
			14	=> 't_endoscopy_rektosigmoidoskopi',    // Endoscopy
			15	=> 't_spesialis_paru',            			// Spesialis Paru
			16	=> 't_spesialis_mata',            			// Spesialis Mata
			17	=> 't_spesialis_tht',            				// Spesialis THT
			18	=> 't_spesialis_syaraf',            		// Spesialis Syaraf
			19	=> 't_status_bedah_pria',           		// 
			20	=> 't_status_bedah_wanita',         		// 
			21	=> 't_makan_pagi',            					// 
			22	=> 't_makan_siang',            					// 
			23	=> 't_makan_malam',            					// 
			24	=> 't_audiiometri',            					// 
			25	=> 't_sampling',            						// 
			26	=> 't_usg_abdomen',            					// 
			27	=> 't_ultrasonografi_abdomen',          // 
			28	=> 't_gambaran_darah_tepi',            	// 
			30	=> 't_pemeriksaan_oleh_dokter_umum',    // 
			31	=> 't_pap_smear',    // 
		);
		
    /*var $_mmidDoctor = array(
				0  => 't_obgyn',          // OBGYN
        1  => 't_fisik',          // Pemeriksaan Fisik
        2  => 't_gigi',           // Pemeriksaan Gigi
        3  => 't_mata',           // Pemeriksaan Mata
        4  => 't_tht',            // Pemeriksaan THT
        5  => 't_kardiologi',     // Pemeriksaan Kardiologi
        6  => 't_neurologi',      // Pemeriksaan Neurologi
        7  => 't_bedah',          // Pemeriksaan Bedah
        8  => 't_lab',            // Pemeriksaan Laboratorium
        9  => 't_rad',            // Pemeriksaan Radiologi
        10 => 't_ekg_tread',      // Pemeriksaan EKG dan Treadmill
        11 => 't_kardiologi',     // CONSULTATION CARDIOLOGIST 
        12 => 't_gigi',           // DENTAL CONSULTATION
        13 => 't_eq_treadmill',   // EQUIPT USE TREADMILL
        14 => 't_internist',       // Pemeriksaan Internist
				15 => 't_paru',           // PARU-PARU
				16 => 't_mata',           // MATA
				17 => 't_tht',           	// THT
				18 => 't_neurologi',			// NEUROLOGI
				19 => 't_bedah_pria',			// BEDAH (PRIA)
				20 => 't_bedah_wanita',	  // BEDAH (WANITA)
				21 => 't_makan_pagi',	  	// SARAPAN DI PAGI HARI YANG CERAH
				22 => 't_makan_siang',	  	// SARAPAN DI SIANG HARI YANG CERAH
				23 => 't_makan_malam'		  	// SARAPAN DI MALAM HARI YANG CERAH
    );*/
		
		var $_mmidDoctor = array(
    	0	=> 't_spesialis_kebidanan',            		// OBGYN -- iwenk;
			1	=> 't_pemeriksaan_fisik_oleh_dokter_mcu', // MEDICAL OFFICER CHECK & REVIEW
			2	=> 't_biaya_registrasi_administrasi_mcu', // REG OPD ADMINISTRATION FEES
			3	=> 't_spesialis_kulit_dan_kelamin',       // Spesialis Kulit dan Kelamin
			4	=> 't_spesialis_penyakit_dalam',          // Spesialis Penyakit Dalam
			5	=> 't_spesialis_bedah',            				// Spesialis Bedah
			6	=> 't_spesialis_jantung',            			// Spesialis Jantung
			7	=> 't_spesialis_gigi',            				// Spesialis Gigi
			8	=> 't_laboratorium',            					// LAB
			9	=> 't_radiologi',            							// RAD
			10	=> 't_treadmill',            						// 
			11	=> 't_ekg',            									// 
			12	=> 't_eeg',            									// 
			13	=> 't_endoscopy_gastroduodenoskopi',    // Endoscopy
			14	=> 't_endoscopy_rektosigmoidoskopi',    // Endoscopy
			15	=> 't_spesialis_paru',            			// Spesialis Paru
			16	=> 't_spesialis_mata',            			// Spesialis Mata
			17	=> 't_spesialis_tht',            				// Spesialis THT
			18	=> 't_spesialis_syaraf',            		// Spesialis Syaraf
			19	=> 't_status_bedah_pria',           		// 
			20	=> 't_status_bedah_wanita',         		// 
			21	=> 't_makan_pagi',            					// 
			22	=> 't_makan_siang',            					// 
			23	=> 't_makan_malam',            					// 
			24	=> 't_audiiometri',            					// 
			25	=> 't_sampling',            						// 
			26	=> 't_usg_abdomen',            					// 
			27	=> 't_ultrasonografi_abdomen',          // 
			28	=> 't_gambaran_darah_tepi',            	// 
			30	=> 't_pemeriksaan_oleh_dokter_umum',    // 
			31	=> 't_pap_smear',    // 
    );
	
    function mcu_upload(&$base,$submenu="")/*{{{*/
    {
		if (!defined("BASE_LOADED")) die("mcu_upload: base class not loaded");
	
		//run parent's constructor
		$this->modules();
	
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("mcu_upload: no submenu '$submenu' function");
		return $this;
    }/*}}}*/
	
	function sub_controller($base)/*{{{*/
    {
			$submenu = $this->Q['cmd'];
			if (method_exists($this,"sub_$submenu"))
			{
				$func = "sub_$submenu";
				$this->$func($base);
			}
			else htmldie("mcu_upload: no submenu '$submenu' function");
			return $this;
    }/*}}}*/
	
		function sub_form_upload($base) /*{{{*/
		{
			//$base->db->debug = true;
			$tpl = $base->_get_tpl('mcu_upload_form.html');
			$tpl->defineDynamicBlock('mcu_row_mod');
			$tpl->defineDynamicBlock('mcu_row_check');
			
			$dp = new dateparse;
			$mpid = $this->get_var('mpid');
			$mcfid = $this->get_var('mcfid');
			$koor_dok = $this->get_var('koor_dok');
			$mode = $this->get_var('mode');
			$ext = $this->get_var('ext');
			
			/*-- start download : to file csv --*/
			$hdr = array(
				"Title (Tn/Ny/Mr/Mrs/Nn)",
				"Nama Lengkap *",
				"Jenis Kelamin (m=male/f=female) *",
				"Tempat Lahir",
				"Tgl. Lahir (mm/dd/yyyy)",
				"Alamat",
				"Kode Area Telp",
				"No. Telp",
				"No. HP",
				"No. RM (Jika belum pernah terdaftar Kolom No Rekam Medis Tidak perlu di isi)",
				"Nik",
				"Divisi",
				"Departemen",
				"PIC",
			);
			if ($mode=='download' && $ext == 'csv')
			{			
				$csv = new Bs_CsvUtil;				
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename="Format Pasien MCU.csv"');
				
				$separator = ",";

				echo $csv->arrayToCsvString($hdr,$separator)."\r\n";					
				
				exit;					
			}
			/*-- end download : to file csv --*/
      /*-- start download : to file xls --*/
      elseif ($mode == 'download' && $ext == 'xls') 
      {
        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");

        $objPHPExcel = new PHPExcel;
        $objPHPExcel->setActiveSheetIndex(0);
        $index = 'A';
        foreach($hdr as $header) {
        	$objPHPExcel->getActiveSheet()->SetCellValue($index.'1', $header);
        	$index++;
        }
        $writer = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="Format Pasien MCU.xls"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');

        exit;
      }
      /*-- end download : to file xls --*/


			# Perusahaan
			$sql = "SELECT b.ifirm_name, a.mcfid
					FROM mcu_firm a, insurance_firm b
					WHERE a.ifirm_id = b.ifirm_id AND a.is_closed='f' ";
			$rs  = $base->dbQuery($sql);
			$cb_firm = $rs->GetMenu2('mcfid',$mcfid,$blank1stItem=true,$multiple=false,$size=0, $selectAttr='class="textbox" onChange="refresh_by_mcfid(MWJ_findObj(\'mpid\').value,this.value);"');
			
			# Paket MCU
			// if ($this->S['userdata']->pid==1) {
				$ifirm_id = $mcfid ? $base->dbGetOne("SELECT ifirm_id FROM mcu_firm WHERE mcfid = ".$mcfid) : '0';
				$sql = "SELECT a.paket_name, a.mpid 
							FROM mcu_paket a
							JOIN mcu_paket_list_firm b ON a.mpid = b.mpid
							WHERE a.is_active='t' AND DATE(NOW()) BETWEEN a.period_from AND a.period_to 
								AND b.ifirm_id = ".$ifirm_id."
							ORDER BY UPPER(a.paket_name)";
			// }else{
				// $sql = "SELECT paket_name, mpid FROM mcu_paket WHERE is_active='t' AND DATE(NOW()) BETWEEN period_from AND period_to ORDER BY UPPER(paket_name)";
			//}
      		$rs = $base->dbquery($sql);
			$paketMCU = $rs->getMenu2('mpid', $mpid, true, false, 0,'class="textbox" onChange="refresh_by_mpid(MWJ_findObj(\'mcfid\').value,this.value);"');
			
			# DEFAULT DOKTER KOORDINATOR MCU
			$conf_koor_dok = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='koor_dok_mcu'");
			if(!$koor_dok && $conf_koor_dok) $koor_dok = $conf_koor_dok;
			
			# koordinator dokter			
			$sql_doc = "SELECT person.name_real, person.pid 
									FROM person
												INNER JOIN (emp INNER JOIN doctor_dept ON doctor_dept.empid = emp.empid) 
												ON  emp.pid = person.pid
									WHERE  doctor_dept.did = 27 AND person.pid<0 AND person.is_doctor=TRUE
									ORDER BY UPPER(person.name_real)";
			$rs = $base->dbquery($sql_doc);
			$koor_doc = $rs->getMenu2('koor_dok', $koor_dok, true, false, 0, 'class="textbox"');

			if($mcfid != ''){
				$cek_fgid = $base->dbGetOne("SELECT b.fgid
						FROM mcu_firm a, insurance_firm b
						WHERE a.ifirm_id = b.ifirm_id AND a.is_closed='f' AND a.mcfid=".$mcfid);

				$nama_penjamin = $base->dbGetOne("SELECT b.ifirm_name
						FROM mcu_firm a, insurance_firm b
						WHERE a.ifirm_id = b.ifirm_id AND a.is_closed='f' AND a.mcfid=".$mcfid);

				if ($mpid != ''){
		  			$tarif_paket = $base->dbGetOne("SELECT tarif FROM mcu_paket_tarif WHERE fgid = $cek_fgid AND mpid = ".$mpid);
		  			$nama_paket = $base->dbGetOne("SELECT paket_name FROM mcu_paket WHERE mpid = ".$mpid);
		  		}
			}
			
			$tpl->assign(array(
						'VMCFID'			=> $cb_firm,
						'PAKETLIST'			=> $paketMCU,
						'MCU_KOOR_DOC'  	=> $koor_doc,
						'VNAMA_PAKET'  		=> $nama_paket,
						'VHARGA_PAKET'  	=> $this->format_money($base,$tarif_paket),
						'VNAMA_PENJAMIN'  	=> $nama_penjamin,
						'VFORMAT_ERROR'  	=> $this->get_var('format_error'),
						'SID'				=> MYSID
			));
			
			# Proses detail paket						
			if (!empty($mpid)) 
			{				
				$sql = "SELECT * FROM mcu_paket_d a WHERE a.mpid=$mpid ORDER BY (SELECT x.urutan FROM mcu_module x WHERE x.mmid=a.mmid)";
				$rs = $base->dbQuery($sql);
	
				if ($rs->EOF) {
					$tpl->assign('mcu_mod_row', '');
					$tpl->assign('mcu_mod_check', '');
				}
	
				$count_need_doctor = 0;
				while(!$rs->EOF) 
				{				
					$mmid = $rs->fields['mmid'];
				
					$sql = "SELECT module_name FROM mcu_module WHERE mmid=$mmid";
					$module_name = $base->dbgetOne($sql);
					
					$did = $base->dbGetOne("SELECT did FROM mcu_module WHERE mmid='{$mmid}'");
					
					$sql_doc = "SELECT DISTINCT a.nama, a.pid 
								FROM list_dokter a, doctor_dept b 
								WHERE a.empid = b.empid AND a.is_discharged = 'f' AND a.is_dead = 'f'";
					if (!empty($did))$sql_doc .=" AND b.did='{$did}'";					
					$sql_doc = "SELECT * FROM ($sql_doc) x ORDER BY UPPER(x.nama)";					
					$rs_doc = $base->dbQuery($sql_doc);
					$doclist = $rs_doc->getMenu2('doctor_id['.$mmid.']',$this->get_var('doctor_id['.$mmid.']'),true, false, 0, 'class="textbox"');
								
					$sqn = "SELECT is_need_doctor FROM mcu_module WHERE mmid=$mmid";
					$is_need_doctor = $base->dbgetOne($sqn);
					
					if($is_need_doctor!='t')
					{
						$doclist = '';	
					}
					else
					{
						$count_need_doctor++;
						$tpl->assignDynamic('mcu_row_check', array(
							'MYCHECKDOCTOR'	=> "if(!checkBlank(MWJ_findObj('"."doctor_id[".$mmid."]'))) return false;",
						));
						$tpl->parseConcatDynamic('mcu_row_check');
					}
					
					$tpl->assignDynamic('mcu_row_mod', array(
						'MCU_MODULE_NAME' 	=> $module_name,
						'MCU_MODULE_DOC'  	=> $doclist,
						'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
						'mmid'				=> $mmid,
						'tdcekcancelnone'	=> $tdcekcancelnone,
						'arrid'				=> '',
						'id'				=> 'null',
					));
					$tpl->parseConcatDynamic('mcu_row_mod');	
					
					$rs->movenext();
				}														
			} 
			else 
			{
				$tpl->assign('mcu_row_mod', '');
			}			

			if ($count_need_doctor < 1) {
				$tpl->assign('mcu_row_check', '');
			}
			
			$tpl->assign(array(
				'Registrasi_MCU_Pasien_Perusahaan_via_Upload_File'=>$base->getlang('Registrasi MCU Pasien Perusahaan')." via Upload File",
				'Penjamin/Perusahaan'=>$base->getlang('Penjamin/Perusahaan'),
				'Paket_MCU'=>$base->getlang('Paket MCU'),
				'Koordinator_Team'=>$base->getlang('Koordinator Team'),
				'Batal'=>$base->getlang('Batal'),
				));
			
			$this->tpl = $tpl;
		}/*}}}*/

		function sub_act_upload($base)
		{
			// if($this->S['userdata']->pid == 1)$base->db->debug = true; # DEBUG
			
			$mpid = $this->get_var('mpid');
			$mcfid = $this->get_var('mcfid',0);
			$koor_dok = $this->get_var('koor_dok');
			
			$doctor_id = $this->get_var('doctor_id');

      $filename = $_FILES['file']['name'];
      $ext = pathinfo($filename, PATHINFO_EXTENSION);
      $format_error = [];

			if(!$mpid) 
				die('<script language="javascript">
								alert(\'Pilih paket dulu !!!\');
								window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');
							</script>');								
			if($mcfid == '') 
				die('<script language="javascript">
								alert(\'Pilih perusahaan dulu !!!\');
								window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');
							</script>');

			$hdr = array(
				"Title",
				"Nama Lengkap",
				"Jenis Kelamin",
				"Tempat Lahir",
				"Tgl. Lahir",
				"Alamat",
				"Kode Area Telp",
				"No. Telp",
				"No. HP",
				"No. RM (Optional)",
				"Nik",
				"Divisi",
				"Departemen",
				"PIC",
			);
			if ($ext == 'csv')
			{
				$bs = new Bs_CsvUtil;
				$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
				$fp = fread(fopen($files[0]['tmp_name'],'r'), filesize($files[0]['tmp_name']));					
				if(strpos($fp, ";")!==false){ //default, tp bisa disesuaikan, lihat code dibawah
					$sep = ";";
				}else{
					$sep = ",";
				}
				
				if (!$fp) return $this->sub_error_page($base, 'Can not open ' . htmlentities($files[0]['tmp_name']));				
				$csv = $bs->csvFileToArray($files[0]['tmp_name'], $sep);
				foreach ($csv as $i => $row) {
					foreach ($row as $j => $col) {
						$csv[$i][$j] = trim($col);
						if ($j != 9 && empty($col)) {
							$format_error[] = array(
								'row' => $i,
								'col' => $i,
							);
						}
					}
				}
				$lengthcsv = count($csv);
			}
			elseif ($ext == 'xls')
			{
				loadClass('Spreadsheet_Excel_Reader');
				$xls = new Spreadsheet_Excel_Reader;

				$xls->setRowColOffset(0);

				$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
				$xls->read($files[0]['tmp_name']);

				$csv = $xls->sheets[0]['cells'];
				$lengthcsv = count($csv);
			}

			foreach (array_slice($csv, 1) as $i => $row) {
				$col_err = [];
				for ($j = 0; $j < count($hdr); $j++) {
					$csv[$i+1][$j] = trim($csv[$i+1][$j]);
					// QC-249031-Kendala_upload_mcu[AI] START
					// kolom optional sesuai template (tanpa tanda *): Tempat Lahir(3), Kode Area Telp(6), No. HP(8), No. RM(9)
					if ($j != 3 && $j != 6 && $j != 8 && $j != 9 && empty($csv[$i+1][$j])) {
					// QC-249031-Kendala_upload_mcu[AI] END
						$col_err[$j] = $hdr[$j];
					}
				}
				if (!empty($col_err)) $format_error[$i+1] = array(
					'row' => $i+1,
					'col' => $col_err,
				);
			}

			if ($base->db->debug) {
				var_dump($ext);
				myprint_r($files);
				myprint_r($csv);
				myprint_r($format_error);
			}
			
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$ok = true;
			if($lengthcsv > 1 && is_array($csv) && empty($format_error)) foreach($csv as $k => $v) {
				if($k==0) continue;
				$keyw	= $v[9];
				$rm_code = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='medical_code_id'");
				if($rm_code != '0')
				{
					$key_parse	= substr($v[9],0,4);
					if ($key_parse == $rm_code){
					$keyw	= substr($v[9],4);	
					}
				}
				$pid = preg_replace("/\D/","",$keyw);

				// if($v[1]=='' || $v[2]==''){
				// 	die('<script language="javascript">
				// 		alert(\'Harap isi terlebih dahulu nama atau jenis kelamin !!!\');
				// 		window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');
				// 	</script>');
				// }

				//B: REMOVE HIDDEN CHAR
				foreach($v as $kv => $vv) {
					$v[$kv] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $vv);
				}
				//E: REMOVE HIDDEN CHAR

				#var_dump($pid);
				$rec2['title'] = $v[0];
				$rec2['name_real'] = $v[1];
				$rec2['gender'] = $v[2];
				$rec2['birth_place'] = $v[3];
				if($v[4]) {
					if (preg_match('/^\d+(\.\d+)?$/', trim($v[4]))) {
						// Excel date cell (serial number) tidak terbaca sbg string mm/dd/yyyy oleh Spreadsheet_Excel_Reader
						$datebirth = date('Y-m-d', (intval($v[4]) - 25569) * 86400);
						$rec2['date_birth'] = $datebirth;
					} else {
						$arrDatebirth = explode('/',$v[4]);
						$datebirth = $arrDatebirth[2] . '-' . $arrDatebirth[0] . '-' . $arrDatebirth[1];
						$rec2['date_birth'] = $datebirth;
					}
				}
				$rec2['addr_str1'] = $v[5];
				$rec2['ph_code'] = $v[6];
				$rec2['ph_nr'] = $v[7];
				$rec2['mobile_nr'] = $v[8];	
				$rec2['pid'] = $pid;	
				$rec2['mpid'] = $mpid;
				$rec2['nik'] = $v[10];
				$rec2['divisi'] = $v[11];
				$rec2['departmen'] = $v[12];
				$rec2['pic'] = $v[13];
				
				$rec2['mcfid'] = $mcfid;
				$rec2['doc_id'] = $koor_dok;
				$rec2['create_id'] = $rec2['modify_id'] = $_SESSION['userdata']->pid;
				
				$sql = "SELECT * FROM mcu_pasien_perusahaan WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs, $rec2);
				#echo $sqli . '<br>';
				if($ok) $ok = $base->dbQuery($sqli);
				else break;
				
				$mpapid_curr = $base->dbGetOne("SELECT currval('mcu_pasien_perusahaan_mpapid_seq'::text)");
				$sqp = "SELECT b.mpdid, b.mmid 
								FROM mcu_paket a, mcu_paket_d b
								WHERE a.mpid = $mpid AND a.mpid = b.mpid
								ORDER BY b.mmid";
				$rp = $base->dbQuery($sqp);					
				if(!$rp->EOF) while(!$rp->EOF) {
				
						$rec3['doctor_id'] = $doctor_id[$rp->fields['mmid']];
						$rec3['mpdid'] = $rp->fields['mpdid'];
						$rec3['mpapid'] = $mpapid_curr;
						
						$sql = "SELECT * FROM mcu_pasien_perusahaan_detail WHERE 1=2";
						$rs  = $base->dbQuery($sql);
						$sqli = $base->db->getInsertSql($rs, $rec3);
						#echo $sqli . '<br>';
						if($ok) $ok = $base->dbQuery($sqli);
						else break;
						
						$rp->moveNext();
				}
			}

			$res_format_error = !empty($format_error) ? base64_encode(json_encode($format_error)) : null;
			if($base->db->debug)
			{
				$base->db->rollBackTrans();
				var_dump(!$ok || !empty($format_error));
				print_r('?mod=mcu_upload&cmd=form_upload&format_error='.$res_format_error.'&'.MYSID.'<br>');
				die('DEBUG');
			} 

			if(!$ok || !empty($format_error)) {
				$base->db->rollBackTrans();
				$alert = "alert('Gagal disimpan.');";
				if (empty($format_error)) die($alert);
			} else {
				$base->db->commitTrans();
				$alert = "alert('Berhasil disimpan.');";
			}
			$base->kcfg['soft_error'] = false;

			die('<script language="javascript">
				'.$alert.'
				window.location.replace(\'?mod=mcu_upload&cmd=form_upload&format_error='.$res_format_error.'&'.MYSID.'\');
			</script>');
		}

    		function sub_act_upload_10juli2020($base)
		{
if($_SESSION['userdata']->pid==1)$base->db->debug = true; # DEBUG
			
			$mpid = $this->get_var('mpid');
			$mcfid = $this->get_var('mcfid');
			$koor_dok = $this->get_var('koor_dok');
			
			$doctor_id = $this->get_var('doctor_id');
			
			if(!$mpid) 
				die('<script language="javascript">
								alert(\'Pilih paket dulu !!!\');
								window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');
							</script>');								
			if(!$mcfid) 
				die('<script language="javascript">
								alert(\'Pilih perusahaan dulu !!!\');
								window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');
							</script>');
							
			$bs = new Bs_CsvUtil;
			$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
			$fp = fread(fopen($files[0]['tmp_name'],'r'), filesize($files[0]['tmp_name']));					
			if(strpos($fp, "\t")!==false){ //default, tp bisa disesuaikan, lihat code dibawah
				$sep = "\t";
			}else{
				$sep = ",";
			}
			
			if (!$fp) return $this->sub_error_page($base, 'Can not open ' . htmlentities($files[0]['tmp_name']));				
			$csv = $bs->csvFileToArray($files[0]['tmp_name'], $sep);
			$lengthcsv = count($csv);

			//			echo $lengthcsv;
			if($lengthcsv <= 1){die('<script language="javascript">
                                                                alert(\'File Kosong !!!\');
                                                                window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');
                                                        </script>');}
			
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$ok = true;
			if($lengthcsv > 1 && is_array($csv)) foreach($csv as $k => $v) {					
				if($k==0) continue;
				$keyw	= $v[9];
				$rm_code = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='medical_code_id'");
				if($rm_code != '0')
				{
					$key_parse	= substr($v[9],0,4);
					if ($key_parse == $rm_code){
					$keyw	= substr($v[9],4);	
					}
				}
				$pid = preg_replace("/\D/","",$keyw);

			/*	if($v[1]=='' || $v[2]==''){
					 die('<script language="javascript">
                                                                alert(\'Harap isi terlebih dahulu nama atau jenis kelamin !!!\');
                                                                window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');
                                                        </script>');
				}*/
				#var_dump($pid);
				$rec2['title'] = str_replace('.','',$v[0]);
				$rec2['name_real'] = $v[1];
				$rec2['gender'] = $v[2];
				$rec2['birth_place'] = $v[3];
				if($v[4]) {
					$arrDatebirth = explode('/',$v[4]);
					$datebirth = $arrDatebirth[2] . '-' . $arrDatebirth[0] . '-' . $arrDatebirth[1];
          $rec2['date_birth'] = date('Y-m-d', strtotime($datebirth));
				}
				$rec2['addr_str1'] = $v[5];
				$rec2['ph_code'] = $v[6];
				$rec2['ph_nr'] = $v[7];
				$rec2['mobile_nr'] = $v[8];	
				$rec2['pid'] = $pid;	
				$rec2['mpid'] = $mpid;
				$rec2['nik'] = $v[10];
        $rec2['divisi'] = $v[11];
        $rec2['bagian'] = $v[12];
				
				$rec2['mcfid'] = $mcfid;
				$rec2['doc_id'] = $koor_dok;
				$rec2['create_id'] = $rec2['modify_id'] = $_SESSION['userdata']->pid;
				
				$sql = "SELECT * FROM mcu_pasien_perusahaan WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs, $rec2);
				#echo $sqli . '<br>';
				if($ok) $ok = $base->dbQuery($sqli);
				else break;				
				
				$mpapid_curr = $base->dbGetOne("SELECT currval('mcu_pasien_perusahaan_mpapid_seq'::text)");
				$sqp = "SELECT b.mpdid, b.mmid 
								FROM mcu_paket a, mcu_paket_d b
								WHERE a.mpid = $mpid AND a.mpid = b.mpid
								ORDER BY b.mmid";
				$rp = $base->dbQuery($sqp);					
				if(!$rp->EOF) while(!$rp->EOF) {
				
						$rec3['doctor_id'] = $doctor_id[$rp->fields['mmid']];
						$rec3['mpdid'] = $rp->fields['mpdid'];
						$rec3['mpapid'] = $mpapid_curr;
						
						$sql = "SELECT * FROM mcu_pasien_perusahaan_detail WHERE 1=2";
						$rs  = $base->dbQuery($sql);
						$sqli = $base->db->getInsertSql($rs, $rec3);
						#echo $sqli . '<br>';
						if($ok) $ok = $base->dbQuery($sqli);
						else break;
						
						$rp->moveNext();
				}
			}
			
			if($base->db->debug) 
			{
				$base->db->rollBackTrans();				
				die('DEBUG');
			} 
			
			if(!$ok) {
				$base->db->rollBackTrans();				
				$alert = "alert('Gagal disimpan.');";
				die($alert);
			} else {
				$base->db->commitTrans();				
				$alert = "alert('Berhasil disimpan.');";
			}
			$base->kcfg['soft_error'] = false;
			
			die('<script language="javascript">'.$alert.'window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');</script>');
		}

    		function sub_act_upload_3juli2020($base)
                {
                        if($_SESSION['userdata']->pid==1)$base->db->debug = true;

                        $mpid = $this->get_var('mpid');
                        $mcfid = $this->get_var('mcfid');
                        $koor_dok = $this->get_var('koor_dok');

                        $doctor_id = $this->get_var('doctor_id');

                        if(!$mpid)
                                die('<script language="javascript">
                                                                alert(\'Pilih paket dulu !!!\');
                                                                window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');
                                                        </script>');
                        if(!$mcfid)
                                die('<script language="javascript">
                                                                alert(\'Pilih perusahaan dulu !!!\');
                                                                window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');
                                                        </script>');

                        $bs = new Bs_CsvUtil;
                        $files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
                        $fp = fread(fopen($files[0]['tmp_name'],'r'), filesize($files[0]['tmp_name']));
                        if(strpos($fp, "\t")!==false){ //default, tp bisa disesuaikan, lihat code dibawah
                                $sep = "\t";
                        }else{
                                $sep = ";";
                        }

                        if (!$fp) return $this->sub_error_page($base, 'Can not open ' . htmlentities($files[0]['tmp_name']));
                        $csv = $bs->csvFileToArray($files[0]['tmp_name'], $sep);
                        $lengthcsv = count($csv);
                        $sep_revisi = "";
                        if($lengthcsv > 1 && is_array($csv)) foreach($csv as $k => $v) {
                                if(substr_count($v[0],";") > 4) $sep_revisi = ";";
                        }
                        if($sep_revisi != "")  $csv = $bs->csvFileToArray($files[0]['tmp_name'], $sep_revisi);
                        $base->kcfg['soft_error'] = true;
                        $base->db->beginTrans();
                        $ok = true;
                        if($lengthcsv > 1 && is_array($csv)) foreach($csv as $k => $v) {
                                if($k==0) continue;
                                $keyw   = $v[9];
                                $rm_code = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='medical_code_id'");
                                if($rm_code != '0')
                                {
                                        $key_parse      = substr($v[9],0,4);
                                        if ($key_parse == $rm_code){
                                        $keyw   = substr($v[9],4);
                                        }
                                }
                                $pid = preg_replace("/\D/","",$keyw);
//                                var_dump($v[0]);
                                $rec2['title'] = $v[0];
                                $rec2['name_real'] = $v[1];
                                $rec2['gender'] = $v[2];
                                $rec2['birth_place'] = $v[3];
                                if($v[4]) {
                                        $arrDatebirth = explode('/',$v[4]);
                                        $datebirth = $arrDatebirth[2] . '-' . $arrDatebirth[0] . '-' . $arrDatebirth[1];
                                        $rec2['date_birth'] = $datebirth;
                                }
                                $rec2['addr_str1'] = $v[5];
                                $rec2['ph_code'] = $v[6];
                                $rec2['ph_nr'] = $v[7];
                                $rec2['mobile_nr'] = $v[8];
                                $rec2['pid'] = $pid;
                                $rec2['mpid'] = $mpid;

                                $rec2['mcfid'] = $mcfid;
                                $rec2['doc_id'] = $koor_dok;
                                $rec2['create_id'] = $rec2['modify_id'] = $this->S['userdata']->pid;

                                $sql = "SELECT * FROM mcu_pasien_perusahaan WHERE 1=2";
                                $rs  = $base->dbQuery($sql);
                                $sqli = $base->db->getInsertSql($rs, $rec2);
                                #echo $sqli . '<br>';
                                if($ok) $ok = $base->dbQuery($sqli);
                                else break;

                                $mpapid_curr = $base->dbGetOne("SELECT currval('mcu_pasien_perusahaan_mpapid_seq'::text)");
                                $sqp = "SELECT b.mpdid, b.mmid
                                                                FROM mcu_paket a, mcu_paket_d b
                                                                WHERE a.mpid = $mpid AND a.mpid = b.mpid
                                                                ORDER BY b.mmid";
                                $rp = $base->dbQuery($sqp);
                                if(!$rp->EOF) while(!$rp->EOF) {

                                                $rec3['doctor_id'] = $doctor_id[$rp->fields['mmid']];
                                                $rec3['mpdid'] = $rp->fields['mpdid'];
                                                $rec3['mpapid'] = $mpapid_curr;

                                                $sql = "SELECT * FROM mcu_pasien_perusahaan_detail WHERE 1=2";
                                                $rs  = $base->dbQuery($sql);
                                                $sqli = $base->db->getInsertSql($rs, $rec3);
                                                #echo $sqli . '<br>';
                                                if($ok) $ok = $base->dbQuery($sqli);
                                                else break;

                                                $rp->moveNext();
                                }
                        }
                        if($base->db->debug)
                        {
                                $base->db->rollBackTrans();
                                die('DEBUG');
                        }

                        if(!$ok) {
                                $base->db->rollBackTrans();
                                $alert = "alert('Gagal disimpan.');";
                                die($alert);
                        } else {
                                $base->db->commitTrans();
                                $alert = "alert('Berhasil disimpan.');";
                        }
                        $base->kcfg['soft_error'] = false;

                        die('<script language="javascript">'.$alert.'window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');</script>');
                }


				 
		function sub_act_upload_6april2020($base)
		{
//if($_SESSION['userdata']->pid==1)$base->db->debug = true; # DEBUG
			
			$mpid = $this->get_var('mpid');
			$mcfid = $this->get_var('mcfid');
			$koor_dok = $this->get_var('koor_dok');
			
			$doctor_id = $this->get_var('doctor_id');
			
			if(!$mpid) 
				die('<script language="javascript">
								alert(\'Pilih paket dulu !!!\');
								window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');
							</script>');								
			if(!$mcfid) 
				die('<script language="javascript">
								alert(\'Pilih perusahaan dulu !!!\');
								window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');
							</script>');
							
			$bs = new Bs_CsvUtil;
			$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
			$fp = fread(fopen($files[0]['tmp_name'],'r'), filesize($files[0]['tmp_name']));					
			if(strpos($fp, "\t")!==false){ //default, tp bisa disesuaikan, lihat code dibawah
				$sep = "\t";
			}else{
				$sep = ",";
			}
			
			if (!$fp) return $this->sub_error_page($base, 'Can not open ' . htmlentities($files[0]['tmp_name']));				
			$csv = $bs->csvFileToArray($files[0]['tmp_name'], $sep);
			$lengthcsv = count($csv);
			
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$ok = true;
			if($lengthcsv > 1 && is_array($csv)) foreach($csv as $k => $v) {					
				if($k==0) continue;
				$keyw	= $v[9];
				$rm_code = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='medical_code_id'");
				if($rm_code != '0')
				{
					$key_parse	= substr($v[9],0,4);
					if ($key_parse == $rm_code){
					$keyw	= substr($v[9],4);	
					}
				}
				$pid = preg_replace("/\D/","",$keyw);
				#var_dump($pid);
				$rec2['title'] = $v[0];
				$rec2['name_real'] = $v[1];
				$rec2['gender'] = $v[2];
				$rec2['birth_place'] = $v[3];
				if($v[4]) {
					$arrDatebirth = explode('/',$v[4]);
					$datebirth = $arrDatebirth[2] . '-' . $arrDatebirth[0] . '-' . $arrDatebirth[1];
          $rec2['date_birth'] = date('Y-m-d', strtotime($datebirth));
				}
				$rec2['addr_str1'] = $v[5];
				$rec2['ph_code'] = $v[6];
				$rec2['ph_nr'] = $v[7];
				$rec2['mobile_nr'] = $v[8];	
				$rec2['pid'] = $pid;	
				$rec2['mpid'] = $mpid;
				$rec2['nik'] = $v[10];
        $rec2['divisi'] = $v[11];
        $rec2['bagian'] = $v[12];
				
				$rec2['mcfid'] = $mcfid;
				$rec2['doc_id'] = $koor_dok;
				$rec2['create_id'] = $rec2['modify_id'] = $_SESSION['userdata']->pid;
				
				$sql = "SELECT * FROM mcu_pasien_perusahaan WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs, $rec2);
				#echo $sqli . '<br>';
				if($ok) $ok = $base->dbQuery($sqli);
				else break;				
				
				$mpapid_curr = $base->dbGetOne("SELECT currval('mcu_pasien_perusahaan_mpapid_seq'::text)");
				$sqp = "SELECT b.mpdid, b.mmid 
								FROM mcu_paket a, mcu_paket_d b
								WHERE a.mpid = $mpid AND a.mpid = b.mpid
								ORDER BY b.mmid";
				$rp = $base->dbQuery($sqp);					
				if(!$rp->EOF) while(!$rp->EOF) {
				
						$rec3['doctor_id'] = $doctor_id[$rp->fields['mmid']];
						$rec3['mpdid'] = $rp->fields['mpdid'];
						$rec3['mpapid'] = $mpapid_curr;
						
						$sql = "SELECT * FROM mcu_pasien_perusahaan_detail WHERE 1=2";
						$rs  = $base->dbQuery($sql);
						$sqli = $base->db->getInsertSql($rs, $rec3);
						#echo $sqli . '<br>';
						if($ok) $ok = $base->dbQuery($sqli);
						else break;
						
						$rp->moveNext();
				}
			}
			
			if($base->db->debug) 
			{
				$base->db->rollBackTrans();				
				die('DEBUG');
			} 
			
			if(!$ok) {
				$base->db->rollBackTrans();				
				$alert = "alert('Gagal disimpan.');";
				die($alert);
			} else {
				$base->db->commitTrans();				
				$alert = "alert('Berhasil disimpan.');";
			}
			$base->kcfg['soft_error'] = false;
			
			die('<script language="javascript">'.$alert.'window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');</script>');
		}
		
		function sub_act_upload_hidden($base)
		{ 
			$bs = new Bs_CsvUtil;
		  $files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
		  $fp = fread(fopen($files[0]['tmp_name'],'r'), filesize($files[0]['tmp_name']));					
			if(strpos($fp, "\t")!==false){ //default, tp bisa disesuaikan, lihat code dibawah
				$sep = "\t";
			}else{
				$sep = ",";
			}
			
			if (!$fp) {
				return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
				//htmldie('Can not open '.htmlentities($files[0]['tmp_name']));
		  }
			
			$tstamp = date('Y-m-d H:i:s',mktime(date('G'), date('i'), date('s'), $m, $d, $y));
			$create = $_SESSION['userdata']->pid;
			if($_SESSION['userdata']->pid == 2) $base->db->debug = false; # DEBUG
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			
			$csv = $bs->csvFileToArray($files[0]['tmp_name'], $sep);
			
			if($csv[0][0] != 'IFIRM ID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'IFIRM ID'"));				
			$ifirm_id = $csv[1][0];			
			$mpid	= $csv[1][2];
				
			$length = count($csv);
			$eksekusi = false;
			$ok = true;			
			$arr_mpdid = array();
			for($i=0;$i<$length;$i++) {								
				if($csv[$i][0] == 'koor_dok') $koor_dok = $csv[$i][1];
				if($i>3) {					
					if($csv[$i][0]!='ID#' && $eksekusi == false && $csv[$i][0]!='') {						
						foreach($this->_mmidAliases as $k => $v) {							
							if(substr($csv[$i][0],10) == $v) {								
								$rs_pd = $base->dbQuery("SELECT mpdid, data FROM mcu_paket_d WHERE mpid = " . $mpid . " AND mmid = " . $k);
								$arr_mpdid[$rs_pd->fields['mpdid']] = $csv[$i][1];
																
								if($k==0) // obgyn
								{
									$obg=true;				
									$rec_obg_order['tgl_tindakan'] = $tstamp;	
									$rec_obg_order['doctor_id'] = $csv[$i][1];				
									$rec_obg_order['modify_id'] = $rec_obg_order['create_id'] = $_SESSION['userdata']->pid;
									$rec_obg_order['modify_time'] = $rec_obg_order['create_time'] = $tstamp;					
									$rec_obg_order['jumlah'] = 1;
									$rec_obg_order['is_tub'] = 'n';
									$rec_obg_order['is_mcu'] = 't';				
								}
					
							}
						}
					}
					
					if($csv[$i][0]=='ID#' && $eksekusi == false) {
						$eksekusi = true; continue;
					}
					
					if($eksekusi == true) {
						// MASUKIN ke table person dulu
						$pid = @intval($base->dbGetOne("SELECT MAX(pid) FROM person")) + 1;
						$rec_1['pid'] 		  = $pid;
						$rec_1['name_real']   = $csv[$i][1];
						
						$tgl_lahir = $csv[$i][2];
						$arr_tgl = explode('/', $csv[$i][2]);
						$tgl_lahir = $arr_tgl['2'].'-'.$arr_tgl['0'].'-'.$arr_tgl['1'];
						
						$rec_1['date_birth']  = $tgl_lahir;
						$rec_1['birth_place'] = $csv[$i][3];
						$rec_1['sex'] 		  = trim($csv[$i][4]);
						$sql = "SELECT * FROM person where 1=2";
						$rs  = $base->dbQuery($sql);
						$sqli = $base->db->getInsertSql($rs,$rec_1);
						#echo $sqli . '<br>';
						$ok = $base->dbQuery($sqli);
						if(!$ok) break;
						
						//MASUKIN ke table regpatient
						$regpid = $base->dbGetOne("SELECT NEXTVAL('regpatient_regpid_seq')");
						$rec_2['regpid'] = $regpid;
						$rec_2['pid'] = $pid; // 0 brarti pasien bebas
						$rec_2['current_dept_nr'] = '27';
						$rec_2['create_id'] = $_SESSION['userdata']->pid;
						$rec_2['modify_id'] = $_SESSION['userdata']->pid;
						$rec_2['ifirm_id'] = $ifirm_id;
						$sql = "SELECT * FROM regpatient where 1=2";
						$rs  = $base->dbQuery($sql);
						$sqli = $base->db->getInsertSql($rs,$rec_2);
						#echo $sqli . '<br>';
						$ok = $base->dbQuery($sqli);
						if(!$ok) break;
						
						//MASUKIN ke table mcu_firm_d
						$sql = "SELECT mcfid FROM mcu_firm WHERE ifirm_id=".$ifirm_id." AND is_closed='f'";
						$mcfid = $base->dbGetOne($sql);
				
						$rec_3['regpid'] = $regpid;
						$rec_3['mcfid'] = $mcfid; 
						$sql = "SELECT * FROM mcu_firm_d where 1=2";
						$rs  = $base->dbQuery($sql);
						$sqli = $base->db->getInsertSql($rs,$rec_3);
						#echo $sqli . '<br>';
						$ok = $base->dbQuery($sqli);
						if(!$ok) break;
						
						//MASUKIN ke table mcu_pasien
						$rec_4['regpid'] 	= $regpid;
						$rec_4['mpid'] 		= $mpid; 
						$rec_4['doc_id'] 	= $koor_dok; 
						$rec_4['create_id'] = $_SESSION['userdata']->pid;
						$rec_4['modify_id'] = $_SESSION['userdata']->pid;
						$sql = "SELECT * FROM mcu_pasien where 1=2";
						$rs  = $base->dbQuery($sql);
						$sqli = $base->db->getInsertSql($rs,$rec_4);
						#echo $sqli . '<br>';
						$ok = $base->dbQuery($sqli);
						if(!$ok) break;
						
						$sql = "SELECT currval('mcu_pasien_mpaid_seq'::text)";
						$newmpaid = $base->dbGetOne($sql);
									
						// ini adalah obgyn
						if($obg && $ok) 
						{
							if(!$ok) break;
							$sql_obg = "SELECT a.pttid, b.ptiid
										FROM mcu_paket_list a
											 JOIN poly_tdk_tarif b ON b.pttid=a.pttid
										WHERE a.mpdid = (
														SELECT b.mpdid
														FROM mcu_paket a
															 JOIN mcu_paket_d b ON b.mpid=a.mpid
														WHERE a.mpid=$mpid AND b.mmid=0
														)";
							$rs_obg = $base->dbQuery($sql_obg);
							
							$sql = 'SELECT * FROM patient_tindakan WHERE 1=2';
											$res =& $base->dbQuery($sql);
							
							while(!$rs_obg->EOF) {
								$rec_obg_order['pttid'] = $rs_obg->fields['pttid'];
								$rec_obg_order['ptiid'] = $rs_obg->fields['ptiid'];
								$rec_obg_order['regpid'] = $regpid;
								$rec_obg_order['mpaid'] = $newmpaid;
								$sql = $base->db->getInsertSQL($res,$rec_obg_order);
								$ok = $base->dbquery($sql);
								#echo $sql.'<br><br>';
								$rs_obg->moveNext();
							}
						}
						
						//MASUKIN ke table mcu_dokter
						if(is_array($arr_mpdid) && !empty($arr_mpdid))
						{
							foreach($arr_mpdid as $k => $v)
							{
								$rec_5['regpid'] 	= $regpid;
								$rec_5['doctor_id']	= $v; 
								$rec_5['mpdid'] 	= $k;
								$rec_5['create_id'] = $_SESSION['userdata']->pid;
								$rec_5['modify_id'] = $_SESSION['userdata']->pid;
								$rec_5['mpaid'] = $newmpaid;
								$sql = "SELECT * FROM mcu_dokter where 1=2";
								$rs  = $base->dbQuery($sql);
								$sqli = $base->db->getInsertSql($rs,$rec_5);
								#echo $sqli . '<br>';
								$ok = $base->dbQuery($sqli);
								if(!$ok) break;
							}
						}
					}
				}
			}
			
			# UNIT PENUNJANG
			if($eksekusi == true && $ok) {
				$sql="SELECT * FROM mcu_paket_d WHERE mpid='{$mpid}' ORDER BY mmid";
				$rs=$base->dbquery($sql);
						
				$lab=$rad=$obg=false;
				$i=0;
				if(!$rs->EOF) while(!$rs->EOF) {
					# LAB
					if($rs->fields['mmid']==8)
					{
						$lab=true;
						$rec_lab_order['create_id']=$rec_lab_order['modify_id']=$tstamp;
						#$rec_lab_order['is_valid']='t';
		
						$lpid=unserialize($rs->fields['data']);
												
						$j=0;
						foreach($lpid as $k => $v)
						{		
							$sql="SELECT tarif FROM mcu_paket_list WHERE lpid='{$v[0]}' AND mpdid={$rs->fields['mpdid']}";
							$rec_lab_order_d[$j]['lpid']=$v[0];
							$rec_lab_order_d[$j]['harga_rujukan']=$base->dbGetOne($sql);
							$rec_lab_order_d[$j]['is_mcu']='t';
							$rec_lab_order_d[$j]['create_id']=$rec_lab_order_d[$j]['modify_id']=$tstamp;
							$j++;
						}
					}
					
					# RAD
					if($rs->fields['mmid']==9)
					{
						$rad=true;
						$rec_rad_order['create_id']=$rec_rad_order['modify_id']=$tstamp;
						#$rec_rad_order['is_valid']='t';            
						
						$rsid=unserialize($rs->fields['data']);
						$j=0;
						foreach($rsid as $k => $v)
						{
								$sql="SELECT tarif FROM mcu_paket_list WHERE rsid='{$v[0]}' AND mpdid={$rs->fields['mpdid']}";
								// data radiologi_order
								$rec_rad_order_d[$j]['rsid']=$v[0];
								$rec_rad_order_d[$j]['tarif']=$base->dbGetOne($sql);
								$rec_rad_order_d[$j]['is_mcu']='t';
								$rec_rad_order_d[$j]['tester_id']=$this->get_var('doctor_id_'.$this->_mmidAliases[$rs->fields['mmid']]);
								$rec_rad_order_d[$j]['create_id']=$rec_rad_order_d[$j]['modify_id']=$tstamp;
								$j++;
						}				  
					}
					
					$rs->moveNext();
				}
				
				if($lab && $ok)
				{
					// {{{ insert into lab_order_chem
			 
					// Build insert SQL command for tabel lab_order_chem.
					$rec_lab_order['regpid'] = $regpid;
	
					$sql = 'SELECT * FROM laboratory_order_chem WHERE 1 = 2';
					$res =& $base->dbQuery($sql);
					$sql = $base->db->getInsertSQL($res, $rec_lab_order);
					$ok = $base->dbquery($sql);
					#echo $sql.'<br><br>';
					if($ok)
					{
						// Gets next insert id (locid) for lab_order_chem table).
						$sql = "SELECT currval('laboratory_order_chem_locid_seq'::text)";
						$newlocid = $base->dbGetOne($sql);
					}
					// }}}
							
					// {{{ insert into lab_order_chem_detail
					// Build insert SQL command for table lab_order_chem_detail.
					$sql = 'SELECT * FROM laboratory_order_chem_detail WHERE 1 = 2';
					$res =& $base->dbQuery($sql);
								
					foreach($rec_lab_order_d as $k=>$v)
					{
						if(!$ok)break;
						$rec_lab_order_d[$k]['locid'] = $newlocid;
						$rec_lab_order_d[$k]['is_bill'] = 't';
						$sql = $base->db->getInsertSQL($res,$rec_lab_order_d[$k]);                
						if($ok) $ok = $base->dbquery($sql);
						
						//ini untuk anak2 nya
						if($rec_lab_order_d[$k]['lpid'] != '')
						{
							$sql_child = "select * from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid and a.lpid_parent = ".$rec_lab_order_d[$k]['lpid'];
							$rs_child = $base->dbquery($sql_child);
							while(!$rs_child->EOF)
							{
								$sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid) 
												 VALUES($newlocid,".$rec_lab_order_d[$k]['lpid'].",".$rs_child->fields['lpid'].",
																".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",0,false,false,".$newmpaid.")";
								if($ok) $ok = $base->dbquery($sqli);
								
								$rs_child->moveNext();
							}
						}
					}
					// }}}
				}
				
				if($rad && $ok)
				{
					// {{{ insert radiologi_order_mst
												
					// Build insert SQL command for table radiologi_order_mst.
					$rec_rad_order['regpid'] = $regpid;
					$sql = 'SELECT * FROM radiologi_order_mst WHERE 1=2';
					$res =& $base->dbQuery($sql);
					$sql = $base->db->getInsertSQL($res, $rec_rad_order);              
					$ok = $base->dbquery($sql);
					#echo $sql.'<br><br>';
					if($ok)
					{
						// Gets next insert id (romid) for radiologi_order_mst.
						$sql = "SELECT currval('radiologi_order_mst_romid_seq'::text)";
						$newromid = $base->dbgetOne($sql);						
					}
 					// }}}
	
					// {{{ insert into radiologi_order              
					// Build insert SQL command for table radiologi_order.
					$sql = 'SELECT * FROM radiologi_order WHERE 1=2';
					$res =& $base->dbQuery($sql);
			
					foreach($rec_rad_order_d as $k=>$v)
					{
						if(!$ok)break;
						$rec_rad_order_d[$k]['romid'] = $newromid;
						$rec_rad_order_d[$k]['regpid'] = $regpid;
						$rec_rad_order_d[$k]['hcid']=0;
						$rec_rad_order_d[$k]['tester_id']=$this->get_var('rujuk_id');
						$rec_rad_order_d[$k]['mpaid']=$newmpaid;
						//echo "TESTER = ". $this->P['doctor_id'];
						$sql = $base->db->getInsertSQL($res,$rec_rad_order_d[$k]);
						if($ok) $ok = $base->dbquery($sql);
						#echo $sql.'<br><br>';
					}            
					// }}}	
				}
			}
			
			if(!$ok || $base->db->debug) {
				$base->db->rollBackTrans();				
				$alert = "alert('Gagal disimpan.');";
				die($alert);
			} else {
				$base->db->commitTrans();				
				$alert = "alert('Berhasil disimpan.');";
			}
			$base->kcfg['soft_error'] = false;
			
			die('<script language="javascript">
						'.$alert.'
						window.location.replace(\'?mod=mcu_upload&cmd=form_upload&'.MYSID.'\');
					</script>');
		}
		 
		function sub_act_upload_old($base)
		{
			$ifirm_id 	= $this->get_var('ifirm_id');
			$mpid 		= $this->get_var('mpid');
			$koor_dok 	= $this->get_var('koor_dok');
			$doctor_id_t_fisik 	= $this->get_var('doctor_id_t_fisik');
			
			$sql = "SELECT mcfid FROM mcu_firm WHERE ifirm_id=".$ifirm_id." AND is_closed='f'";
			$mcfid = $base->dbGetOne($sql);
			
			$sql = "SELECT mpdid FROM mcu_paket_d WHERE mpid=".$mpid;
			$arr_mpdid  = $base->GetCol($sql);
			
			loadClass('Spreadsheet_Excel_Reader');
			$xls = new Spreadsheet_Excel_Reader;			
			
			$xls->read($_FILES['file']['tmp_name']);
			
			$data = $xls->sheets[0]['cells'];
			$remove_header = true;
			$auto_exit = true;
			if($remove_header)
				unset($data[1]);
			
			print_r($data);
			die('test');
			
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			
			foreach($data as $k => $v)
			{
				// MASUKIN ke table person dulu
				$pid = $base->dbGetOne("SELECT nextval('person_pid_seq')");
				$rec_1['pid'] 		  = $pid;
				$rec_1['name_real']   = $v[2];
				$rec_1['date_birth']  = $v[3];
				$rec_1['birth_place'] = $v[4];
				$rec_1['sex'] 		  = $v[5];
				$sql = "SELECT * FROM person where 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs,$rec_1);
				$ok = $base->dbQuery($sqli);
				if(!$ok && $auto_exit) 
				{
					$err_id = '1';
					$base->db->rollBackTrans();
					break;
				}
				
				//MASUKIN ke table regpatient
				$regpid = $base->dbGetOne("SELECT NEXTVAL('regpatient_regpid_seq')");
				$rec_2['regpid'] = $regpid;
				$rec_2['pid'] = $pid; // 0 brarti pasien bebas
				$rec_2['current_dept_nr'] = '27';
				$rec_2['create_id'] = $_SESSION['userdata']->pid;
				$rec_2['modify_id'] = $_SESSION['userdata']->pid;
				$rec_2['ifirm_id'] = $ifirm_id;
				$sql = "SELECT * FROM regpatient where 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs,$rec_2);
				if(!$ok && $auto_exit) 
				{
					$err_id = '2';
					$base->db->rollBackTrans();
					break;
				}
				
				//MASUKIN ke table mcu_firm_d
				$rec_3['regpid'] = $regpid;
				$rec_3['mcfid'] = $mcfid; 
				$sql = "SELECT * FROM mcu_firm_d where 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs,$rec_3);
				if(!$ok && $auto_exit) 
				{
					$err_id = '3';
					$base->db->rollBackTrans();
					break;
				}
				
				//MASUKIN ke table mcu_pasien
				$rec_4['regpid'] 	= $regpid;
				$rec_4['mpid'] 		= $mpid; 
				$rec_4['doc_id'] 	= $koor_dok; 
				$rec_4['create_id'] = $_SESSION['userdata']->pid;
				$rec_4['modify_id'] = $_SESSION['userdata']->pid;
				$sql = "SELECT * FROM mcu_pasien where 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs,$rec_4);
				if(!$ok && $auto_exit) 
				{
					$err_id = '4';
					$base->db->rollBackTrans();
					break;
				}
				
				//MASUKIN ke table mcu_dokter
				if(is_array($arr_mpdid) && !empty($arr_mpdid))
				{
					foreach($arr_mpdid as $k => $v)
					{
						$rec_5['regpid'] 	= $regpid;
						$rec_5['doctor_id']	= $doctor_id_t_fisik; 
						$rec_5['mpdid'] 	= $v;
						$rec_5['create_id'] = $_SESSION['userdata']->pid;
						$rec_5['modify_id'] = $_SESSION['userdata']->pid;
						$sql = "SELECT * FROM mcu_dokter where 1=2";
						$rs  = $base->dbQuery($sql);
						$sqli = $base->db->getInsertSql($rs,$rec_5);
						if(!$ok && $auto_exit) 
						{
							$err_id = '5';
							$base->db->rollBackTrans();
							break 2;
						}
					}
				}
				
			}
			if($ok)
			{
				$base->db->commitTrans();
				$err_id = '0';
			}
			$base->kcfg['soft_error'] = false;
			
			die("<script language='javascript'>window.location.replace('?mod=mcu_upload&cmd=form_upload&err_id=".$err_id."&".MYSID."');</script>");
		} /*}}}*/
		

}
?>
