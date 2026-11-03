<?php
/**
 * Author dadan <developer7@gmail.com>
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
ini_set("max_execution_time",0);


class patmig extends MasterData
{
	var $tpl = "";
	var $modname = "Patient Migration";
	
	//parameter 'base' is a caller class that extends base class
	function patmig(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("patmig: base class not loaded");
		
		//run parent's constructor
		$this->MasterData($base,$submenu);
		
		return $this;
	}/*}}}*/
	
	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG','images/masterdata_flow.png');
		$this->tpl = $tpl;
	}/*}}}*/
		
	function sub_form_upload($base)
	{
		$tpl = $base->_get_tpl('form_upload_patient.html');
		$tpl->assign(array(
		'SID'	=> MYSID,
		'Update_Pasien'	=>$base->getLang('update pasien'),
		'untuk'			=>$base->getLang('untuk'),
		'Simpan'		=>$base->getLang('simpan'),
		));
		$range = 3000;
		
		$jmlpas = $base->dbGetOne("SELECT count(a.pid) FROM person a WHERE pid > 1");
		$hasilbagi = ceil($jmlpas / $range);
		$selct = "<select name='offset' id='offset'>";
		for($i=1;$i<=$hasilbagi;$i++){
			$minnya = $maxnya+1;
			$maxnya = $i*$range;
			$offset = $maxnya-$range;
			if($i==$hasilbagi) $maxnya = $jmlpas;
			$selct .= "<option value='".$offset."'>".$minnya." - ".$maxnya."</option>";
		}
		$selct .= "</select>";
		$tpl->assign('VRANGE',$selct);
		$this->tpl = $tpl;
	}
	
	function sub_act_updol_pasien($base)/*{{{*/
	{
		set_time_limit(0);
		$tipe = $this->get_var('tipe');
		if($tipe=='download'){
			require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
			$objReader = PHPExcel_IOFactory::createReader('Excel5');
			$objPHPExcel = $objReader->load(dirname(__FILE__)."/updol_pasien.xls");
			$offset = $this->get_var('offset');
			$sql = "SELECT a.pid, a.old_rm, a.name_real, a.sex, a.birth_place, TO_CHAR(a.date_birth, 'yyyy|mm|dd') as tgl_lahir, 
						   a.addr_str1, a.title, a.kecamatan, a.kelurahan, a.kabupaten, a.addr_zip, a.mobile_nr1,
						   a.contact_person, a.contact_addr, a.addr_province, a.last_education, a.kd_kerjaan, a.job,a.nat_id_nr,a.ph_nr1,a.pasien_lama
					FROM person a WHERE pid > 1 ORDER BY a.pid OFFSET $offset LIMIT 3000";
			$rs = $base->dbquery($sql);
			$col = 12;
			while (!$rs->EOF)
			{
				$rs->fields['mobile_nr1'] = "'".$rs->fields['mobile_nr1'];
				$objPHPExcel->setActiveSheetIndex(0)
				->setCellValue("A{$col}", $rs->fields['pid'].' ')
				->setCellValue("B{$col}", $rs->fields['old_rm'])
				->setCellValue("C{$col}", $rs->fields['name_real'])
				->setCellValue("D{$col}", $rs->fields['nat_id_nr'])
				->setCellValue("E{$col}", $rs->fields['sex'])
				->setCellValue("F{$col}", $rs->fields['birth_place'])
				->setCellValue("G{$col}", $rs->fields['tgl_lahir'])
				->setCellValue("H{$col}", $rs->fields['addr_str1'])
				->setCellValue("I{$col}", $rs->fields['title'])
				->setCellValue("J{$col}", $rs->fields['kelurahan'])
				->setCellValue("K{$col}", $rs->fields['kecamatan'])
				->setCellValue("L{$col}", $rs->fields['kabupaten'])
				->setCellValue("M{$col}", $rs->fields['addr_province'])
				->setCellValue("N{$col}", $rs->fields['addr_zip'])
				->setCellValue("O{$col}", $rs->fields['ph_nr1'])
				->setCellValue("P{$col}", $rs->fields['mobile_nr1'])
				->setCellValue("Q{$col}", $rs->fields['last_education'])
				->setCellValue("R{$col}", $rs->fields['kd_kerjaan'])
				->setCellValue("S{$col}", $rs->fields['job'])
				->setCellValue("T{$col}", $rs->fields['contact_person'])
				->setCellValue("U{$col}", $rs->fields['contact_addr'])
				->setCellValue("V{$col}", ($rs->fields['pasien_lama'] == 't' ? 't' : 'f'));
				/*->setCellValue("I{$col}", $rs->fields['kecamatan'])
				->setCellValue("J{$col}", $rs->fields['kelurahan'])
				->setCellValue("K{$col}", $rs->fields['kabupaten'])
				->setCellValue("L{$col}", $rs->fields['addr_zip'].' ')
				->setCellValue("M{$col}", $rs->fields['ph_nr'].' ')
				->setCellValue("N{$col}", $rs->fields['contact_person'])
				->setCellValue("O{$col}", $rs->fields['contact_addr']);*/
				
				$rs->moveNext();
				$col++;
			}
			$objPHPExcel->setActiveSheetIndex(0);
			$dari = $offset+1;
			$sampai = $offset+3000;
			$xls = 'updol_pasien_'.$dari.'_sd_'.$sampai;
			header('Content-Type: application/vnd.ms-excel');
			header('Content-Disposition: attachment;filename="'.$xls.'.xls"');
			header('Cache-Control: max-age=0');
			$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
			$objWriter->save('php://output');
			exit;
			
		}else if($tipe=='upload'){
			
			loadClass('Spreadsheet_Excel_Reader');
      		$xls = new Spreadsheet_Excel_Reader;
			$xls->read($_FILES['file']['tmp_name']);
			$data = $xls->sheets[0]['cells'];
			$loggingerror = "";
			
			
			$base->db->debug = $this->get_var('debug', 'f', 'txt') == 't';
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$base->db->BeginTrans();
			foreach($data as $key=>$row)
			{
				//1-11 tuh header aja so skip
				if($key>=12){
					$pid 		= str_replace('-','',trim($row[1]));
					$old_rm 	= str_replace('-','',trim($row[2]));
					$name_real 	= str_replace("'","",trim($row[3]));
					$nat_id_nr 	= str_replace("'","",trim($row[4]));
					$sex 		= str_replace("'","",trim($row[5]));
					//kalo kosong default aja M
					//if($sex=='') $sex = 'M';
                    
                    //update icep 30102012
                    $sex = strtolower($sex);//jadikan huruf kecil ajah yah 
                    //default sex itu m (kecil)
                    if($sex=='') $sex = 'm';
					
					$birth_place = str_replace("'","",trim($row[6]));
					//kalo kosong default aja NOPLACE
					if($birth_place=='') $birth_place = 'NOPLACE';
					
					$date_birth = str_replace("'","",trim($row[7]));
					//kalo kosong default aja 200 tahun
					if($date_birth=='') $date_birth = '1800|01|01';
					
					$addr_str1 	= str_replace("'","",trim($row[8]));
					//kalo kosong default aja 200 NOADDRESS
					if($addr_str1=='') $addr_str1 = 'NOADDRESS';
					
					$title 		= str_replace("'","",trim($row[9]));
					$kelurahan 	= str_replace("'","",trim($row[10]));
					$kecamatan 	= str_replace("'","",trim($row[11]));
					$kabupaten 	= str_replace("'","",trim($row[12]));
					$provinsi 	= str_replace("'","",trim($row[13]));
					$addr_zip 	= str_replace("'","",trim($row[14]));
					$ph_nr1 		= str_replace("'","",trim($row[15]));
					$mobile_nr1 = str_replace("'","",trim($row[16]));
					$pendidikan	= str_replace("'","",trim($row[17]));
					$kd_job		= str_replace("'","",trim($row[18]));
					$job		= str_replace("'","",trim($row[19]));
					$contact_person = str_replace("'","",trim($row[20]));
					$contact_addr 	= str_replace("'","",trim($row[21]));
					$pasien_lama 	= str_replace("'","",trim($row[22]));
					$is_blacklist = str_replace("'","",trim($row[23]));
					$is_dead = str_replace("'","",trim($row[24]));
					$status = str_replace("'","",trim($row[25]));
					$religion = str_replace("'","",trim($row[26]));
					$blood_group = str_replace("'","",trim($row[27]));
					$suku = str_replace("'","",trim($row[28]));
					$email = str_replace("'","",trim($row[29]));
					$ifirm_id = str_replace("'","",trim($row[30]));
					$workplace = str_replace("'","",trim($row[31]));
					$ayah = str_replace("'","",trim($row[32]));
					$ibu = str_replace("'","",trim($row[33]));
					$bsid = str_replace("'","",trim($row[34]));
					$nopeg = str_replace("'","",trim($row[35]));
					/*$kecamatan 	= str_replace("'","",trim($row[9]));
					$kelurahan 	= str_replace("'","",trim($row[10]));
					$kabupaten 	= str_replace("'","",trim($row[11]));
					$addr_zip 	= str_replace("'","",trim($row[12]));
					$ph_nr 		= str_replace("'","",trim($row[13]));
					$contact_person = str_replace("'","",trim($row[14]));
					$contact_addr 	= str_replace("'","",trim($row[15]));*/
					
					//cek data wajib diisi
					if(($name_real != '')&&($sex != '')&&($birth_place != '')&&($date_birth != '')&&($addr_str1 != ''))
					{
						//cek sex wajib f dan m
                        // edit by icep
						//if((strtoupper($sex)!= 'M')&&(strtoupper($sex)!= 'F'))
                        if(($sex!= 'm')&&($sex!= 'f'))
						{
							$loggingerror[] = "Data Excel Line $key : tidak diproses, invalid sex $sex";
							continue;
						}
                        
						//cek format tgl wajib thn|bln|tgl
						if (ereg ("([0-9]{4})|([0-9]{1,2})|([0-9]{1,2})", $date_birth)) {
    						$tgllahir = str_replace('|', '-', $date_birth);
						}else{
							$loggingerror[] = "Data Excel Line $key : tidak diproses, invalid tanggal lahir $date_birth";
							continue;
						}

						if($pasien_lama == 't'){
							if($old_rm=='' || $old_rm=='0'){
								$loggingerror[] = "Data Excel Line $key : tidak diproses, karena pasien termasuk pasien lama namun RM LAMA kosong.";
								continue;	
							}
						}
						
						//pid kosong insert, pid ada update, kalo hapus cek registrasi
						if(($pid != '')&&(strpos(strtoupper($old_rm),'UPDATE')===FALSE  && strtoupper($old_rm) != 'HAPUS')){
							//cek ada pidnya kaga                            
							$cekpid = $base->dbGetOne("SELECT count(a.pid) FROM person a WHERE a.pid = ".$pid);
							if($cekpid==1)
							{
								$loggingerror[] = "Data Excel Line $key : tidak diproses, pid $pid sudah digunakan";
								continue;
							} else {
								$sql = "INSERT INTO person(pid,nat_id_nr,old_rm, name_real, sex, birth_place, date_birth,addr_str1, title, kecamatan, kelurahan, kabupaten,addr_zip, ph_nr1,ph_nr_ktp,mobile_nr1, contact_person, contact_addr,
											addr_province, last_education, kd_kerjaan, job,addr_ktp,kabupaten_ktp,kecamatan_ktp,kelurahan_ktp,province_ktp,zip_code_ktp,pasien_lama,is_blacklist,is_dead,status,religion,blood_group,suku,email,ifirm_id,workplace,ayah,ibu,bsid, nopeg)
										VALUES  (".$pid.",'".$nat_id_nr."','".$old_rm."','".$name_real."','".$sex."','".$birth_place."', '".$tgllahir."','".$addr_str1."','".$title."','".$kecamatan."','".$kelurahan."', '".$kabupaten."',
											'".$addr_zip."','".$ph_nr1."','".$ph_nr1."','".$mobile_nr1."','".$contact_person."', '".$contact_addr."', '".$provinsi."', '".$pendidikan."', '".$kd_job."', '".$job."','".$addr_str1."','".$kabupaten."','".$kecamatan."','".$kelurahan."','".$provinsi."','".$addr_zip."','".$pasien_lama."','".$is_blacklist."','".$is_dead."','".$status."','".$religion."','".$blood_group."','".$suku."','".$email."','".$ifirm_id."','".$workplace."','".$ayah."','".$ibu."','".$bsid."', '".$nopeg."')";
							}
						} elseif($pid == '' && (strtoupper($old_rm) == '')){
							//echo 'masuk sini pid tidak kosong dan old rm kosong:<br>';
							$genpid = $base->dbGetOne("SELECT MAX(pid)+1 FROM person");
							$sql = "INSERT INTO person(pid,nat_id_nr, name_real, sex, birth_place, date_birth,addr_str1, title, kecamatan, kelurahan, kabupaten,addr_zip, ph_nr1,ph_nr_ktp,mobile_nr1, contact_person, contact_addr,
										addr_province, last_education, kd_kerjaan, job,addr_ktp,kabupaten_ktp,kecamatan_ktp,kelurahan_ktp,province_ktp,zip_code_ktp,pasien_lama,is_blacklist,is_dead,status,religion,blood_group,suku,email,ifirm_id,workplace,ayah,ibu,bsid, nopeg)
									VALUES  (".$genpid.",'".$nat_id_nr."','".$name_real."','".$sex."','".$birth_place."', '".$tgllahir."','".$addr_str1."','".$title."','".$kecamatan."','".$kelurahan."', '".$kabupaten."',
										'".$addr_zip."','".$ph_nr1."','".$ph_nr1."','".$mobile_nr1."','".$contact_person."', '".$contact_addr."', '".$provinsi."', '".$pendidikan."', '".$kd_job."', '".$job."','".$addr_str1."','".$kabupaten."','".$kecamatan."','".$kelurahan."','".$provinsi."','".$addr_zip."','".$pasien_lama."','".$is_blacklist."','".$is_dead."','".$status."','".$religion."','".$blood_group."','".$suku."','".$email."','".$ifirm_id."','".$workplace."','".$ayah."','".$ibu."','".$bsid."', '".$nopeg."')";
						}
						elseif($pid == '' && (strtoupper($old_rm) != 'HAPUS')){
							//echo 'masuk sini pid tidak kosong:<br>';
							$genpid = $base->dbGetOne("SELECT MAX(pid)+1 FROM person");
							$sql = "INSERT INTO person(pid,nat_id_nr,old_rm, name_real, sex, birth_place, date_birth,addr_str1, title, kecamatan, kelurahan, kabupaten,addr_zip, ph_nr1,ph_nr_ktp,mobile_nr1, contact_person, contact_addr,
										addr_province, last_education, kd_kerjaan, job,addr_ktp,kabupaten_ktp,kecamatan_ktp,kelurahan_ktp,province_ktp,zip_code_ktp,pasien_lama,is_blacklist,is_dead,status,religion,blood_group,suku,email,ifirm_id,workplace,ayah,ibu,bsid, nopeg)
									VALUES  (".$genpid.",'".$nat_id_nr."','".$old_rm."','".$name_real."','".$sex."','".$birth_place."', '".$tgllahir."','".$addr_str1."','".$title."','".$kecamatan."','".$kelurahan."', '".$kabupaten."',
										'".$addr_zip."','".$ph_nr1."','".$ph_nr1."','".$mobile_nr1."','".$contact_person."', '".$contact_addr."', '".$provinsi."', '".$pendidikan."', '".$kd_job."', '".$job."','".$addr_str1."','".$kabupaten."','".$kecamatan."','".$kelurahan."','".$provinsi."','".$addr_zip."','".$pasien_lama."','".$is_blacklist."','".$is_dead."','".$status."','".$religion."','".$blood_group."','".$suku."','".$email."','".$ifirm_id."','".$workplace."','".$ayah."','".$ibu."','".$bsid."', '".$nopeg."')";
						}
						else if(($pid != '')&&(strpos(strtoupper($old_rm),'UPDATE') !== TRUE)){
							//echo 'masuk sini pid tidak kosong:<br>';
							//cek ada pidnya kaga                            
							$cekpid = $base->dbGetOne("SELECT count(a.pid) FROM person a WHERE a.pid = ".$pid);
							if($cekpid!=1)
							{
								$loggingerror[] = "Data Excel Line $key : tidak diproses, not found pid $pid";
								continue;
							}
							
							$arr_old_rm = explode("|",$old_rm);
							$old_rmnya = $arr_old_rm[1];
							$sql = "UPDATE person SET 
									old_rm 			= '".$old_rmnya."', 
									name_real 		= '".$name_real."', 
									nat_id_nr 		= '".$nat_id_nr."', 
									sex				= '".$sex."', 
									birth_place		= '".$birth_place."', 
									date_birth		= '".$tgllahir."',
									addr_str1		= '".$addr_str1."', 
									title			= '".$title."', 
									kecamatan		= '".$kecamatan."', 
									kelurahan		= '".$kelurahan."', 
									kabupaten		= '".$kabupaten."', 
									addr_zip		= '".$addr_zip."', 
									ph_nr1		= '".$ph_nr1."', 
									ph_nr_ktp		= '".$ph_nr1."', 
									mobile_nr1		= '".$mobile_nr1."', 
									contact_person	= '".$contact_person."', 
									contact_addr	= '".$contact_addr."',
									addr_province	= '".$provinsi."',
									last_education	= '".$pendidikan."',
									kd_kerjaan		= '".$kd_job."',
									job 			= '".$job."',
									addr_ktp = '".$addr_str1."', 
									kabupaten_ktp = '".$kabupaten."', 
									kecamatan_ktp = '".$kecamatan."', 
									kelurahan_ktp = '".$kelurahan."', 
									province_ktp = '".$provinsi."', 
									zip_code_ktp = '".$addr_zip."',
									pasien_lama = '".$pasien_lama."',
									is_blacklist = '".$is_blacklist."',
									is_dead = '".$is_dead."',
									status = '".$status."',
									religion = '".$religion."',
									blood_group = '".$blood_group."',
									suku = '".$suku."',
									email = '".$email."',
									ifirm_id = '".$ifirm_id."',
									workplace = '".$workplace."',
									ayah = '".$ayah."',
									ibu = '".$ibu."',
									bsid = '".$bsid."',
									nopeg = '".$nopeg."'
									WHERE pid 		= ".$pid;                            
                          //close dulu yah sementara
                          // $sql = "INSERT INTO person(pid,old_rm, name_real, sex, birth_place, date_birth, 
														   // addr_str1, title, kecamatan, kelurahan, kabupaten, 
														   // addr_zip, ph_nr, contact_person, contact_addr) VALUES 
														  // ($pid,'".$old_rm."','".$name_real."','".$sex."','".$birth_place."', '".$tgllahir."',
														   // '".$addr_str1."','".$title."','".$kecamatan."','".$kelurahan."', '".$kabupaten."',
														   // '".$addr_zip."','".$ph_nr."','".$contact_person."', '".$contact_addr."')";  
                            
						}else if(strtoupper($old_rm) == 'HAPUS'){
							//echo 'masuk sini hapus rm:<br>';
							//cekregistrasi
							$cekreg = $base->dbGetOne("SELECT count(a.regpid) FROM regpatient a WHERE a.pid = ".$pid);
							if($cekreg>0)
							{
								$loggingerror[] = "Data Excel Line $key : tidak diproses, already registered $pid";
								continue;
							}
							$sql = "DELETE FROM person WHERE pid = ".$pid;
						}
						else
						{
							echo 'Wrong way!!!<br>';
						}
					}else{
						$loggingerror[] = "Data Excel Line $key : tidak diproses, data wajib ada yang belum terisi";
						continue;
					}
					$ok = $base->dbquery($sql);
				}
			}
			
			if(!empty($loggingerror)){ 
				$alertnya = 'alert("Tapi terdapat beberapa invalid data';
				$pesan_error = 'Terdapat beberapa invalid data : ';
				foreach($loggingerror as $kl=>$kv){
					$alertnya .= '\n'.$kv;
					$pesan_error .= '<br>'.$kv;
				}
				$alertnya .= '");';
			}
			if($base->db->debug==true){
				$base->db->rollBackTrans();
				die('<script>alert("DEBUG");'.$alertnya.'</script>');
			}
			if($ok){
				$urlbalik = "?mod=upload_patient&cmd=form_upload&".MYSID;
				$base->db->commitTrans();
				die("<script>alert('Upload berhasil');$alertnya
					 window.location.replace('$urlbalik');</script>");
			}
			else
			{
				return $this->rollback_and_error_page($base,$pesan_error);
			}
		}
	}/*}}}*/
	
	function sub_act_upload_nulami($base)
	{
	//	$base->db->debug = true;

		//start dikdik mei 16 2012
		loadClass('Spreadsheet_Excel_Reader');
		$xls = new Spreadsheet_Excel_Reader;
		$xls->read($_FILES['file']['tmp_name']);
		$data = $xls->sheets[0]['cells'];
		$remove_header = true;
		$auto_exit = false;
		$proses=false;
		$msgerror='';
		$recbrg='';	
		
		$base->db->BeginTrans();
				
		foreach($data as $key=>$row)
		{
		
			if ($row[1] == "pid")
			{
			}
			else
			{
				$pidnew	=	str_replace('-', '', $row[1]);
				$oldrm	=	str_replace('-', '', $row[15]);
				$tgllhr	=	str_replace('|', '-', $row[5]);
				$sql_q		= "select pid,name_real from person where pid ='$pidnew'";
				$rsq		= $base->dbQuery($sql_q);
				$adapid		=  $rsq->fields['pid'];
                
				if ($adapid == $pidnew )
				{
//                    echo $pidnew.'=> ada <br>';
					$base->db->RollBackTrans();
					die('<script language="javascript">alert(\''.$base->getLang('Ada RM '.$pidnew.' yang sama silahkan cek kembali data anda').'\');window.location.replace(\'?mod=upload_patient&cmd=form_upload&'.MYSID.'\');</script>');				
				}else{
				$recbrg['pid']					=$pidnew; 
				$recbrg['name_real']			=$row[2];
				$recbrg['sex']					=$row[3];
				$recbrg['birth_place']			=$row[4];
				$recbrg['date_birth']			=$tgllhr;
				$recbrg['ph_nr']				=$row[6];
				$recbrg['addr_str1']			=$row[7];
				$recbrg['contact_person']		=$row[8];
				$recbrg['contact_addr']			=$row[9];
				$recbrg['last_education']		=$row[10];
				$recbrg['kecamatan']			=$row[11];	
				$recbrg['kelurahan']			=$row[12];	
				$recbrg['addr_zip']				=$row[13];	
				$recbrg['title']				=$row[14];	
				$recbrg['old_rm']				=$oldrm;	
				$recbrg['nat_id_nr']			=$row[16];	
				
                
				$sql='select * from person where 1=2';
				$rs=$base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs, $recbrg);
				$ok = $base->dbQuery($sqli);
				}				
			}
		}

		if($base->db->debug == true)
		{
			$base->db->RollBackTrans();
			die('DEBUG');
		}
		
		if(!$ok) 
		{		
			$base->db->RollBackTrans();			
			/*die('<script language="javascript">alert(\''.$base->getLang('GAGAL').'\');window.location.replace(\'?mod=upload_patient&cmd=form_upload&'.MYSID.'\');</script>');*/
		}
		else
		{
			$base->db->CommitTrans();				
			die('<script language="javascript">alert(\''.$base->getLang('Sukses').'\');window.location.replace(\'?mod=upload_patient&cmd=form_upload&'.MYSID.'\');</script>');				
		}		
		//end dikdik
	}
	
	function sub_act_upload_oldies($base)
	{
		
		loadClass('Bs_CsvUtil');
		$csv = new Bs_CsvUtil;
		
		//$arrCsv = $csv->csvFileToArray($fullPath, $separator=';', $trim='none', $removeHeader=FALSE, $removeEmptyLines=FALSE, $checkMultiline=FALSE)
		//$arrCsv = $csv->csvStringToArray($string, $separator=';', $trim='none', $removeHeader=FALSE, $removeEmptyLines=FALSE, $checkMultiline=FALSE)
		
		$data = $base->get_uploaded_files('file',array('csv','xls'),false);
		#print_r($data);
		$stringData = $data[2]['content'];
		
		#echo $stringData;
		
		$arrCsv = $csv->csvStringToArray($stringData, ';', 'none', false, true, true);
		#print_r($arrCsv);
		#die('UnderConstructionxxx');
		if(empty($arrCsv) && !is_array($arrCsv))
		{
			$info1 = 'Update '.$base->getLang('Gagal').'';
			$info2 = ''.$base->getLang('CSV bukan array atau kosong').'';
			return $this->sub_update_info($base, $info1, $info2);
		}
		
		$sqli = array();
		foreach($arrCsv as $k => $v)
		{
			$InfoArrCsv[0] = "patId";
			$InfoArrCsv[1] = "pid";
			$InfoArrCsv[2] = "name_real";
			$InfoArrCsv[3] = "sex";
			$InfoArrCsv[4] = "date_birth";
			$InfoArrCsv[5] = "ph_nr";
			$InfoArrCsv[6] = "addr_str";
			$InfoArrCsv[7] = "contact_person";
			$InfoArrCsv[8] = "contact_addr";
			$InfoArrCsv[9] = "last_education";
			$InfoArrCsv[10] = "kecamatan";
			$InfoArrCsv[11] = "kelurahan";
			$InfoArrCsv[12] = "addr_zip";
			
			$oldpid = explode("-",$v[1]);
			
			$base->db->debug = true;
			// CEK , apakah pid sudah ada/masuk.
			$newpid = $oldpid[1];
			$sql = "SELECT 't' FROM person WHERE pid=".$newpid;
			$ada = $base->dbGetOne($sql);
			
			if($ada=='t' || $v[2]=='') // SUDAH ada
			{
				#$failed = implode(";",$v);
				#$documentary .= $failed."\n";
				continue;
			}
			
			
			$ph_nr = substr($v[5],0,16);
			$addr_zip = substr($v[12],0,8);;
			$record['pid'] 			= $newpid;
			$record['name_real'] 	= ucwords(strtolower($v[2]));
			$record['sex'] 			= ($v[3]=='1')?'m':'f';
			$record['date_birth'] 	= $v[4];
			$record['ph_nr'] 		= $ph_nr;
			$record['addr_str'] 	= $v[6];
			$record['contact_person'] = $v[7];
			$record['contact_addr'] = $v[8];
			$record['last_education'] = $v[9];
			$record['kecamatan'] 	= $v[10];
			$record['kelurahan'] 	= $v[11];
			$record['addr_zip'] 	= $addr_zip;
			$sql = "SELECT * FROM person WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli[] = $base->db->getInsertSql($rs, $record);
		}
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
		
		if(empty($sqli) || !is_array($sqli))
		{
			$info1 = 'Update '.$base->getLang('Gagal').'';
			$info2 = ''.$base->getLang('SQL bukan array atau kosong').'';
			return $this->sub_update_info($base, $info1, $info2);
		}
		#die('oke here');
		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{	
				$base->db->rollBackTrans();
				$info1 = 'Update '.$base->getLang('Gagal').'';
				$info2 = $v;
				return $this->sub_update_info($base, $info1, $info2);
				break;
			}
		}
		if($ok)
		{
			$info1 = "SUKSES";
			$base->db->commitTrans();
			#$base->db->rollBackTrans();
		}
		$base->kcfg['soft_error'] = false;
		
		$this->sub_update_info($base, $info1, $documentary);
	}
	
	function sub_update_info($base, $info1='', $info2='')
	{
		$tpl = $base->_get_tpl('update_askes_message.html');
		$tpl->assign(array(
			'VMESSAGE1'	=> $info1,
			'VMESSAGE2'	=> $info2,
			'Kembali'	=>$base->getLang('kembali'),
			'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	}
	
	
	
	function sub_restore_bpid($base)
	{	
		$sq2 = "SELECT b.bprid,b.bpid
				FROM bill_patient_row a, bill_patient b
				WHERE a.regpid=b.regpid AND a.modify_time=b.create_time
						AND a.is_billed='t' AND a.bpid IS NULL";
		$r2 = $base->dbQuery($sq2);
		if(!$r2->EOF)
		{
			while(!$r2->EOF)
			{
				$squ = "UPDATE bill_patient_row SET bpid=".$r2->fields['bpid']." WHERE bprid=".$r2->fields['bprid'];	
        		$base->dbquery($squ);
				$r2->moveNext();
			}
		}
		
		die('<script language="javascript">alert(\''.$base->getLang('Sukses').'\');window.location.replace(\'?mod=masterdata&'.MYSID.'\');</script>');
	}
	
	
	function sub_form_upload_pegawai($base){

		$tpl = $base->_get_tpl('form_upload_pegawai.html');
		$tpl->defineDynamicBlock(array('dept','tipe_tarif'));
		
		//dept
		$sql = "SELECT a.did,a.name_formal
				FROM department a 
				WHERE a.is_inactive<>'t' AND a.is_del<>'t'
				ORDER BY a.name_short ASC
		";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF) $tpl->assign('dept','');
		while(!$rs->EOF)
		{	
			$tpl->assignDynamic('dept',array(
				'VDID'			=>	$rs->fields['did'],
				'VNAME_DEPT' 	=>	$rs->fields['name_formal'],
			));
			if($rs->fields['did'] != '') $tpl->parseConcatDynamic('dept');
			$rs->moveNext();
			
		}
		
		//range jml row donlod data pegawai
		$range = 3000;		
		$jmlpas = $base->dbGetOne("SELECT count(a.pid) FROM person a WHERE pid > 1");
		$hasilbagi = ceil($jmlpas / $range);
		$selct = "<select name='offset' id='offset'>";
		for($i=1;$i<=$hasilbagi;$i++){
			$minnya = $maxnya+1;
			$maxnya = $i*$range;
			$offset = $maxnya-$range;
			if($i==$hasilbagi) $maxnya = $jmlpas;
			$selct .= "<option value='".$offset."'>".$minnya." - ".$maxnya."</option>";
		}
		$selct .= "</select>";
		$tpl->assign('VRANGE',$selct);
		
		//tarif_type
		$sql = "SELECT ttid, ttname FROM tariff_type ORDER BY ttid";
		$rs = $base->dbQuery($sql);
		if($rs->EOF) $tpl->assign('tipe_tarif','');
		
		while (!$rs->EOF){
			$tpl->assignDynamic('tipe_tarif',array(
				'VTTID'		=> $rs->fields['ttid'],
				'VTTNAME'	=> $rs->fields['ttname'],
			));
			if($rs->fields['ttid'] != '') $tpl->parseConcatDynamic('tipe_tarif');
			$rs->moveNext();
		}
		$tpl->assign(array(
			'SID'	=> MYSID,
			'Update_Pegawai'	=>$base->getLang('update pegawai'),
			'untuk'			=>$base->getLang('untuk'),
			'Simpan'		=>$base->getLang('simpan'),
			
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_act_upload_pegawai_old160514($base){
	
		//start dikdik mei 16 2012
		//$base->db->debug=true;
		//modified icep 21-09-2012
		loadClass('Spreadsheet_Excel_Reader');
		$xls = new Spreadsheet_Excel_Reader;
		//$xls->setOutputEncoding('CP1251'); //menentukan encoding
		$xls->read($_FILES['file']['tmp_name']);
		$data = $xls->sheets[0]['cells'];
		$remove_header = true;
		$auto_exit = false;
		$proses=false;
		$msgerror='';
		$recbrg='';
		$ok	= true;
		$base->db->BeginTrans();

		foreach($data as $key=>$row){
		
			if (!$ok) break;
			
			if ($row[1] == "person id"){
					
					//echo "ieu header<br>";
			}else{
			
				if($row[1] == '' ) {
					//$tgllhr	=	str_replace('|', '-', $row[6]);
                    $tgllhr	=	str_replace('|', '-', $row[5]);
					$pidnya	= $base->dbGetOne("select (min(pid) -1) from person");
					$recbrg['pid']					= $pidnya;
					$recbrg['sex']					= $row[2];
                    /*
					$recbrg['title']				= $row[3];
					$recbrg['name_real']			= $row[4];
					$recbrg['birth_place']			= $row[5];
					$recbrg['date_birth']			= $tgllhr;
					$recbrg['religion']				= $row[7];
					$recbrg['is_nurse']				= $row[8];
					$recbrg['is_doctor']			= $row[9];
					$recbrg['is_emp']				= "t";
					$recbrg['addr_str1']			= $row[10];
					$recbrg['addr_zip']				= $row[14];
					$recbrg['addr_province']		= $row[15];
					$recbrg['citizenship']			= $row[16];
					$recbrg['nat_id_nr']			= $row[17];
                    */
                    
					$recbrg['name_real']			= $row[3];
					$recbrg['birth_place']			= $row[4];
					$recbrg['date_birth']			= $tgllhr;
					$recbrg['religion']				= $row[6];
					$recbrg['is_nurse']				= $row[7];
					$recbrg['is_doctor']			= $row[8];
					$recbrg['is_emp']				= "t";
					$recbrg['addr_str1']			= $row[9];
                    $recbrg['kelurahan']			= $row[10];
                    $recbrg['kecamatan']			= $row[11];
                    $recbrg['kabupaten']			= $row[12];
					$recbrg['addr_zip']				= $row[13];
					$recbrg['addr_province']		= $row[14];
					$recbrg['citizenship']			= $row[15];
					$recbrg['nat_id_nr']			= $row[16];
                    $recbrg['ttid']			        = $row[18];
                    
					$sql='select * from person where 1=2';
					
					$rs=$base->dbQuery($sql);					
					$sqli = $base->db->getInsertSql($rs, $recbrg);
					$ok = $base->dbQuery($sqli);
					
					if ($ok){					
						$recbrg2['pid']			= $pidnya ;
						$sql2='select * from emp where 1=2';
						$rs2=$base->dbQuery($sql2);					
						$sqli2 = $base->db->getInsertSql($rs2, $recbrg2);
						$ok2 = $base->dbQuery($sqli2);					
					}
					
					if ($recbrg['is_doctor'] == "t"){
						$empid = $base->dbGetOne("SELECT currval('emp_empid_seq')");
						$recbrg3['empid']			= $empid ;
						$recbrg3['did']				= $row[17];
						$sql3='select * from doctor_dept where 1=2';
						$rs3=$base->dbQuery($sql3);					
						$sqli3 = $base->db->getInsertSql($rs3, $recbrg3);
						$ok3 = $base->dbQuery($sqli3);
					}
				} else {
					$base->db->RollBackTrans();
					break;
				}
			}
		}
					
		if ($base->db->debug==true)
		{
			$msgerror .='DEBUG';
			$base->db->RollBackTrans();
		}
				
		if(!$ok) 
		{
			$base->db->RollBackTrans();
		}
		else
		{
			$base->db->CommitTrans();
			die('<script language="javascript">alert(\''.$base->getLang('Sukses').'\');window.location.replace(\'?mod=upload_patient&cmd=form_upload_pegawai&'.MYSID.'\');</script>');
		}						

	}	
		//end dikdik

	//start teguh 16-05-2014
	function sub_act_upload_pegawai($base){
		//if($this->S['userdata']->pid==1) $base->db->debug=true;
		//modified icep 21-09-2012
		loadClass('Spreadsheet_Excel_Reader');
		$xls = new Spreadsheet_Excel_Reader;
		//$xls->setOutputEncoding('CP1251'); //menentukan encoding
		$xls->read($_FILES['file']['tmp_name']);
		$data = $xls->sheets[0]['cells'];
		$remove_header = true;
		$auto_exit = false;
		$proses=false;
		$msgerror='';
		$recbrg='';
		$ok	= true;
		$base->db->BeginTrans();
		/* print_r("<pre>");
		print_r($data);
		print_r("</pre>"); */
		foreach($data as $key=>$row){			
			if (!$ok) break;
			
			if ($row[1] == "person id"){
					
					//echo "ieu header<br>";
			}else{
				
				$tgllhr	=	str_replace('|', '-', $row[5]);
				$recbrg['sex']					= $row[2];                    
				$recbrg['name_real']			= $row[3];
				$recbrg['birth_place']			= $row[4];
				$recbrg['date_birth']			= $tgllhr;
				$recbrg['religion']				= $row[6];
				$recbrg['is_nurse']				= $row[7];
				$recbrg['is_doctor']			= $row[8];
				$recbrg['is_emp']				= "t";
				$recbrg['addr_str1']			= $row[9];
				$recbrg['kelurahan']			= $row[10];
				$recbrg['kecamatan']			= $row[11];
				$recbrg['kabupaten']			= $row[12];
				$recbrg['addr_zip']				= $row[13];
				$recbrg['addr_province']		= $row[14];
				$recbrg['citizenship']			= $row[15];
				$recbrg['nat_id_nr']			= $row[16];
				$recbrg['ttid']			        = $row[22];
				
				if($row[1] == '' and $row[3] !='') {
					$pidnya	= $base->dbGetOne("select (min(pid) -1) from person");
                    
					$recbrg['pid']					= $pidnya;

					$sql='select * from person where 1=2';
					
					$rs=$base->dbQuery($sql);					
					// $sqli[] = $base->db->getInsertSql($rs, $recbrg);
					$sqli = $base->db->getInsertSql($rs, $recbrg);
					$ok = $base->dbQuery($sqli);
					
					if ($ok){		
						$empid = $base->dbGetOne("SELECT nextval('emp_empid_seq')");
						$recbrg2['empid']			= $empid ;
						$recbrg2['pid']			= $pidnya ;
						$recbrg2['nik']			= $row[16] ;
						$recbrg2['npwp']			= $row[17] ;
						$recbrg2['bank']					= $row[18];
						$recbrg2['bank_cabang']			= $row[19];
						$recbrg2['bank_norek']			= $row[20];
						$sql2='select * from emp where 1=2';
						$rs2=$base->dbQuery($sql2);					
						// $sqli[] = $base->db->getInsertSql($rs2, $recbrg2);
						$sqli2 = $base->db->getInsertSql($rs2, $recbrg2);
						$ok2 = $base->dbQuery($sqli2);					
					}
					
					// if ($recbrg['is_doctor'] == "t"){
						
					// 	$recbrg3['empid']			= $empid ;
					// 	$recbrg3['did']				= $row[18];
					// 	$sql3='select * from doctor_dept where 1=2';
					// 	$rs3=$base->dbQuery($sql3);					
					// 	// $sqli[] = $base->db->getInsertSql($rs3, $recbrg3);
					// 	$sqli3 = $base->db->getInsertSql($rs3, $recbrg3);
					// 	$ok3 = $base->dbQuery($sqli3);
					// }
					$rs = $base->dbquery("SELECT * FROM doctor_dept WHERE 1=2");
					$did = explode('|',$row[21]);
					foreach($did as $k => $v)
					{
						$ok = $base->dbQuery("INSERT INTO doctor_dept (empid,did) values ($empid,$v)");
						
					}

				} else if($row[1] != '') {
					$recbrg['modify_id'] = $_SESSION['userdata']->pid;
					$recbrg['modify_time'] = 'now()';
					$sql='select * from person where pid='.$row[1];					
					$rs=$base->dbQuery($sql);					
					//$sqli[] = $base->db->getUpdateSql($rs, $recbrg);
					$sqlu = $base->db->getUpdateSql($rs, $recbrg);
					$ok = $base->dbQuery($sqlu);
					
					/* if ($ok){					
						$sql2='select * from emp where empid='.$row[19];
						$rs2=$base->dbQuery($sql2);					
						$sqli2 = $base->db->getUpdateSql($rs2, $recbrg2);
						$ok2 = $base->dbQuery($sqli2);					
					} */
					
					if ($ok && $row[21] != ""){
						$did = explode('|',$row[21]);
						$empid = $row[22];
					  
						$sqli[] = "DELETE FROM doctor_dept WHERE empid=".$empid;
					  
						$rs = $base->dbquery("SELECT * FROM doctor_dept WHERE 1=2");
						foreach($did as $k => $v)
						{
							$rec = array(
							  'did' => $v,
							  'empid' => $empid
							);
							$sqli[] = $base->db->getInsertSql($rs, $rec);
						}
					  
						$sqli = array_filter($sqli);
						$ok3 = $base->array_trans_execute($sqli);
					}
				} else {
					$base->db->RollBackTrans();
					break;
				}
			}
		}
		
		//$sqli = array_filter($sqli);
		//$ok3 = $base->array_trans_execute($sqli);
		// $ok3 = $base->array_trans_execute($sqli,true); //untuk debugnya
					
		if ($base->db->debug==true)
		{
			$msgerror .='DEBUG';
			$base->db->RollBackTrans();
			die('debug');
		}
				
		if(!$ok) 
		{
			$base->db->RollBackTrans();
			die('<script language="javascript">alert(\''.$base->getLang('Gagal').'\');window.location.replace(\'?mod=upload_patient&cmd=form_upload_pegawai&'.MYSID.'\');</script>');
		}
		else
		{
			$base->db->CommitTrans();
			die('<script language="javascript">alert(\''.$base->getLang('Sukses').'\');window.location.replace(\'?mod=upload_patient&cmd=form_upload_pegawai&'.MYSID.'\');</script>');
		}						

	}	
		//end dikdik
		
	function sub_act_download_pegawai($base) /*{{{*/
	{
		require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
		$objReader = PHPExcel_IOFactory::createReader('Excel5');
		$objPHPExcel = $objReader->load(dirname(__FILE__)."/pegawai_template2.xls");
		// $objPHPExcel = $objReader->load("/assets/pegawai_template2.xls");
		// $offset = $this->get_var('offset');
		$sql = "SELECT a.pid, a.sex, a.name_real, a.birth_place, TO_CHAR(a.date_birth, 'yyyy|mm|dd') as tgl_lahir, 
					   a.religion, a.is_nurse, a.is_doctor, a.addr_str1, a.kelurahan, a.kecamatan, a.kabupaten,
					   a.addr_zip, a.addr_province, a.citizenship, a.nat_id_nr, a.ttid,
					   b.empid, get_doctor_did(b.pid) as dept_name, get_did_doc_dept(b.pid) as did,b.npwp,b.bank,b.bank_cabang,b.bank_norek
				FROM person a 
					LEFT JOIN emp b ON (a.pid=b.pid)
				WHERE a.pid < 0 ORDER BY a.name_real";
				// WHERE a.pid < 0 ORDER BY a.name_real OFFSET $offset LIMIT 3000";
		$rs = $base->dbquery($sql);
		$col = 2;
		$objPHPExcel->setActiveSheetIndex(0)
			->setCellValue("V1", "empid");
		while (!$rs->EOF)
		{
			$objPHPExcel->setActiveSheetIndex(0)
			->setCellValue("A{$col}", $rs->fields['pid'].' ')
			->setCellValue("B{$col}", $rs->fields['sex'])
			->setCellValue("C{$col}", $rs->fields['name_real'])
			->setCellValue("D{$col}", $rs->fields['birth_place'])
			->setCellValue("E{$col}", $rs->fields['tgl_lahir'])
			->setCellValue("F{$col}", $rs->fields['religion'])
			->setCellValue("G{$col}", $rs->fields['is_nurse'])
			->setCellValue("H{$col}", $rs->fields['is_doctor'])
			->setCellValue("I{$col}", $rs->fields['addr_str1'])
			->setCellValue("J{$col}", $rs->fields['kelurahan'])
			->setCellValue("K{$col}", $rs->fields['kecamatan'])
			->setCellValue("L{$col}", $rs->fields['kabupaten'])
			->setCellValue("M{$col}", $rs->fields['addr_zip'])
			->setCellValue("N{$col}", $rs->fields['addr_province'])
			->setCellValue("O{$col}", $rs->fields['citizenship'])
			->setCellValue("P{$col}", $rs->fields['nat_id_nr'])
			->setCellValue("Q{$col}", $rs->fields['npwp'])
			->setCellValue("R{$col}", $rs->fields['bank'])
			->setCellValue("S{$col}", $rs->fields['bank_cabang'])
			->setCellValue("T{$col}", $rs->fields['bank_norek'])
			->setCellValue("U{$col}", $rs->fields['did'])
			->setCellValue("V{$col}", $rs->fields['empid']);
			
			$rs->moveNext();
			$col++;
		}

		$objPHPExcel->setActiveSheetIndex(1);
		$sql = "SELECT a.did,a.name_formal
				FROM department a 
				WHERE a.is_inactive<>'t' AND a.is_del<>'t'
				ORDER BY a.name_short ASC
		";
		$rs = $base->dbquery($sql);
		$myidx = 2;
		while (!$rs->EOF)
		{
			$objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['did']);
			$objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['name_formal']);
			
			
			$rs->moveNext();
			$myidx++;
		}
		$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);


        $objPHPExcel->setActiveSheetIndex(2);
        $sql = "SELECT ttid, ttname FROM tariff_type ORDER BY ttid";
		$rs = $base->dbQuery($sql);
		$myidx = 2;
        while(!$rs->EOF)
        {
          //$objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['kode_golongan']);
          $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['ttid']);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['ttname']);
          $myidx++;
          $rs->movenext();
        }



		$objPHPExcel->setActiveSheetIndex(0);
		// $dari = $offset+1;
		// $sampai = $offset+3000;
		// $xls = 'updol_pegawai_'.$dari.'_sd_'.$sampai;
		$xls = 'updol_pegawai';
		header('Content-Type: application/vnd.ms-excel');
		header('Content-Disposition: attachment;filename="'.$xls.'.xls"');
		header('Cache-Control: max-age=0');
		$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
		$objWriter->save('php://output');
		exit;
	}/*}}}*/
	//end teguh 16-05-2014

	function sub_act_download_temp_pegawai($base) /*{{{*/
	{
		require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
		$objReader = PHPExcel_IOFactory::createReader('Excel5');
		$objPHPExcel = $objReader->load(dirname(__FILE__)."/pegawai_template2.xls");
		// $objPHPExcel = $objReader->load("/assets/pegawai_template2.xls");
		// $offset = $this->get_var('offset');
		$objPHPExcel->setActiveSheetIndex(0);
		$objPHPExcel->setActiveSheetIndex(1);
		$sql = "SELECT a.did,a.name_formal
				FROM department a 
				WHERE a.is_inactive<>'t' AND a.is_del<>'t'
				ORDER BY a.name_short ASC
		";
		$rs = $base->dbquery($sql);
		$myidx = 2;
		while (!$rs->EOF)
		{
			$objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['did']);
			$objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['name_formal']);
			
			
			$rs->moveNext();
			$myidx++;
		}
		$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);


        $objPHPExcel->setActiveSheetIndex(2);
        $sql = "SELECT ttid, ttname FROM tariff_type ORDER BY ttid";
		$rs = $base->dbQuery($sql);
		$myidx = 2;
        while(!$rs->EOF)
        {
          //$objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['kode_golongan']);
          $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['ttid']);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['ttname']);
          $myidx++;
          $rs->movenext();
        }

		// $dari = $offset+1;
		// $sampai = $offset+3000;
		// $xls = 'updol_pegawai_'.$dari.'_sd_'.$sampai;
		$objPHPExcel->setActiveSheetIndex(0);
		$xls = 'updol_pegawai';
		header('Content-Type: application/vnd.ms-excel');
		header('Content-Disposition: attachment;filename="'.$xls.'.xls"');
		header('Cache-Control: max-age=0');
		$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
		$objWriter->save('php://output');
		exit;
	}/*}}}*/

	function sub_migrasi_perjanjian($base) /*{{{*/
	{
		$act_mig = $this->get_var("act_mig");
		if($act_mig == "yes") {
			var_dump('do migrate!');
			
			$mySheet = $this->get_var('mySheet');
			
			loadClass('Spreadsheet_Excel_Reader');
			$xls = new Spreadsheet_Excel_Reader;
			$xls->read($_FILES['file']['tmp_name']);
			$data = $xls->sheets[$mySheet]['cells'];
			$loggingerror = "";
			
			$this->myprint_r($data);
			
			// $base->db->debug = true;
			if($base->db->debug) {
				$is_debug = true;
			} else {
				$is_debug = false;
			}
			
			$base->db->BeginTrans();
			
			$sql = "SELECT pid, nama, alamat, date_birth, birth_place
								, no_urut, urutan, notes, telp, sex, tgl_janji
								, dsid, did, doctor_id, tipe_janji
								, ifirm_id, kode_booking, kode_booking_jkn
								, no_kartu_jkn, no_referensi_jkn
							FROM perjanjian
							WHERE 1=2";
			$rs = $base->dbQuery($sql);
			
			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
			foreach($data as $key=>$row)
			{
				if($row[2] == 'pid' || $row[2] == 'No RM' || $row[2] == 'No Rekam Medis') {
					continue;
				}
				// $row['8'] = 'Perjanjian dari migrasi';
				$data=array();
				$data['pid']        	= $this->safe_sql($row['2'],'int');
				$data['nama']       	= $this->safe_sql($row['3'],'txt');
				$data['alamat']     	= $this->safe_sql($row['4'],'txt');
				$data['date_birth'] 	= $this->safe_sql($row['5'],'txt');
				$data['birth_place']	= $this->safe_sql($row['6'],'txt');
				$data['no_urut']    	= $this->safe_sql($row['7'],'int');
				$data['urutan']				= $data['no_urut'];
				$data['notes']      	= $this->safe_sql($row['8'],'txt');
				$data['telp']       	= $this->safe_sql($row['9'],'txt');
				$data['sex']        	= $this->safe_sql($row['10'],'txt');
				$data['tgl_janji']  	= $this->safe_sql($row['11'],'txt');
				$data['dsid']       	= $this->safe_sql($row['14'],'int');
				$data['did']        	= $this->safe_sql($row['16'],'int');
				$data['doctor_id']  	= $this->safe_sql($row['18'],'int');
				$data['tipe_janji']		= 0;
				$kode_booking 				= $this->safe_sql($row['20'],'txt');
				$data['ifirm_id'] 		= $this->safe_sql($row['21'],'int');

				if ($data['ifirm_id'] == $ifirm_bpjs) {
					$data['kode_booking_jkn'] = $kode_booking;
					$data['no_kartu_jkn'] = $this->safe_sql($row['22'],'txt');
					$data['no_referensi_jkn'] = $this->safe_sql($row['23'],'txt');
				} else {
					$data['kode_booking'] = $kode_booking;
				}
				
				$data['sex'] = (strtolower($data['sex']) == 'p') ? "f" : "m";				
				
				#B: cek pasien
				$cek_pasien = $base->dbQuery("SELECT pid,date_birth,birth_place,addr_str1 FROM person WHERE pid = {$data['pid']}");
				if($cek_pasien->fields['pid'] != '') {
					$skip_insert = false;
					if($data['date_birth'] == '') $data['date_birth'] = date('Y-m-d',strtotime($cek_pasien->fields['date_birth']));
					if($data['alamat'] == '') $data['alamat'] = $cek_pasien->fields['addr_str1'];
					if($data['birth_place'] == '') $data['birth_place'] = $cek_pasien->fields['birth_place'];
					$data['create_id'] = 1;
					
					$this->myprint_r($data);
					
					$sqli[] = $base->db->getInsertSql($rs, $data);
				} else {
					$skip_insert = true;
					
					$arr_rm_notfound[$data['pid']] = $data['nama'];
				}
				#E: cek pasien
				
			}
		
			//print_r($sqli);	
			if (count($sqli) > 0) {
				$rs = $base->array_trans_execute($sqli,$is_debug);
				
				if($rs == '') {
					echo("<br><br>Migrate success!<br><br>");
				} else {
					echo("<br><br>Migrate failed!<br><br>");
				}
				
				if(count($arr_rm_notfound) > 0) {
					$this->myprint_r("====================<br><font color='red'>RM belum tersedia di tera :</font>");
					$this->myprint_r($arr_rm_notfound);
					$this->myprint_r("====================");
					echo("<br><br>");
				}
				
				$this->tpl = $base->_get_tpl('one_var.html');
				$this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
			} else {
				die('no data!');
			}
			
		} else {
			$tpl = $base->_get_tpl('one_var.html');
			
			$form_upload = '<form name="frm" id="frm" method="post" action="?mod=upload_patient_nh&cmd=migrasi_perjanjian&act_mig=yes&{SID}" enctype="multipart/form-data" class="forms">
												<fieldset class="hlf">
													<div>
														<label>Select File</label>
														<input name="file" id="file" type="file" size="40" />
													</div>
												</fieldset>
												<fieldset class="hlf">
													<div>
														<label>Sheet Number (Start from "0")</label>
														<input name="mySheet" id="mySheet" type="number" size="4" value="0" />
													</div>
												</fieldset>
												<footer>
													<div class="left">
														<input class="btn btn-default" type="submit" name="btnup"  id="btnup"  value="Upload" />
													</div>
												</footer>
											</form>';
											
			$tpl->Assign('ONE',$form_upload);
			
			$this->tpl = $tpl;
		}
	}/*}}}*/

	function sub_migrasi_perjanjian_fisioterapi($base) /*{{{*/
	{
		$act_mig = $this->get_var("act_mig");
		if($act_mig == "yes") {
			var_dump('do migrate!');
			
			$mySheet = $this->get_var('mySheet');
			
			loadClass('Spreadsheet_Excel_Reader');
			$xls = new Spreadsheet_Excel_Reader;
			$xls->read($_FILES['file']['tmp_name']);
			$data = $xls->sheets[$mySheet]['cells'];
			$loggingerror = "";
			
			$this->myprint_r($data);
			
			// $base->db->debug = true;
			if($base->db->debug) {
				$is_debug = true;
			} else {
				$is_debug = false;
			}
			
			$base->db->BeginTrans();
			
			$sql = "SELECT peid, pid, nama, catatan,
				tgl_perjanjian, dochemo_id, terapis
				FROM perjanjian_fisioterapi
				WHERE 1=2";
			$rs = $base->dbQuery($sql);
			
			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
			foreach($data as $key=>$row)
			{
				if($row[2] == 'pid' || $row[2] == 'No RM' || $row[2] == 'No Rekam Medis') {
					continue;
				}
				// $row['8'] = 'Perjanjian dari migrasi';
				$data=array();
				$data['peid'] 				= $base->dbGetOne("SELECT NEXTVAL('perjanjian_peid_seq')");
				$data['pid']        	= $this->safe_sql($row['2'],'int');
				$data['nama']       	= $this->safe_sql($row['3'],'txt');
				$data['catatan']      = $this->safe_sql($row['8'],'txt');
				$data['tgl_perjanjian'] = $this->safe_sql($row['11'],'txt');
				$data['dochemo_id']  	= 0;
				$data['terapis']  		= $this->safe_sql($row['18'],'int');
				
				#B: cek pasien
				$cek_pasien = $base->dbQuery("SELECT pid,date_birth,birth_place,addr_str1 FROM person WHERE pid = {$data['pid']}");
				if($cek_pasien->fields['pid'] != '') {
					$skip_insert = false;
					$data['create_id'] = 1;
					
					$this->myprint_r($data);
					
					$sqli[] = $base->db->getInsertSql($rs, $data);
				} else {
					$skip_insert = true;
					
					$arr_rm_notfound[$data['pid']] = $data['nama'];
				}
				#E: cek pasien
				
			}
		
			//print_r($sqli);	
			if (count($sqli) > 0) {
				$rs = $base->array_trans_execute($sqli,$is_debug);
				
				if($rs == '') {
					echo("<br><br>Migrate success!<br><br>");
				} else {
					echo("<br><br>Migrate failed!<br><br>");
				}
				
				if(count($arr_rm_notfound) > 0) {
					$this->myprint_r("====================<br><font color='red'>RM belum tersedia di tera :</font>");
					$this->myprint_r($arr_rm_notfound);
					$this->myprint_r("====================");
					echo("<br><br>");
				}
				
				$this->tpl = $base->_get_tpl('one_var.html');
				$this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
			} else {
				die('no data!');
			}
			
		} else {
			$tpl = $base->_get_tpl('one_var.html');
			
			$form_upload = '<form name="frm" id="frm" method="post" action="?mod=upload_patient_nh&cmd=migrasi_perjanjian_fisioterapi&act_mig=yes&{SID}" enctype="multipart/form-data" class="forms">
												<header>Migrasi Perjanjian Fisioterapi</header>
												<fieldset class="hlf">
													<div>
														<label>Select File</label>
														<input name="file" id="file" type="file" size="40" />
													</div>
												</fieldset>
												<fieldset class="hlf">
													<div>
														<label>Sheet Number (Start from "0")</label>
														<input name="mySheet" id="mySheet" type="number" size="4" value="0" />
													</div>
												</fieldset>
												<footer>
													<div class="left">
														<input class="btn btn-default" type="submit" name="btnup"  id="btnup"  value="Upload" />
													</div>
												</footer>
											</form>';
											
			$tpl->Assign('ONE',$form_upload);
			
			$this->tpl = $tpl;
		}
	}/*}}}*/

}
?>
