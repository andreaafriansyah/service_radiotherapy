<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class upload_timesheet_transaksi extends transaksi {
	var $tpl = "";
	var $modname = "upload_timesheet";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function upload_timesheet_transaksi(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("upload_timesheet_transaksi: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("upload_timesheet_transaksi: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
	*  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if(method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else return $this->sub_list_upload_timesheet($base);
	}/*}}}*/

	/** sub_list_upload_timesheet
	*	buat nampilin daftar upload_timesheet yang tersedia di dalem database upload_timesheet
	*/
	function sub_list_upload_timesheet($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_upload_timesheet_transaksi.html");
		$pid = $this->get_var("pid");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$title = $this->get_var("title");

		if($title == "Upload Overtime"){
			//$heref = "?mod=payroll_upload_timesheet_popup&cmd=act_upload";
      $heref = "?mod=payroll_upload_timesheet&cmd=act_upload_overtime_rev&upload_type=person";
			$sql_check = "select pid from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and is_overtime='t'";
      $csv = "upload_overtime_personal.csv";
		}else{
			$heref = "?mod=payroll_upload_timesheet_popup&cmd=act_upload_timesheet";
			$sql_check = "select pid from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and is_overtime='f'";
      $csv = "upload_timesheet_personal.csv";
		}

		$d = new Dateparse();

		// check dulu, apakah untuk bulan/periode ini, timesheet / overtimenya sudah diapprove / belom
		if($base->dbGetOne($sql_check)){
			$message = "Time Sheet Data For This Employee Had Been Approved, You Cannot Upload Any Data";
			$disabled = "DISABLED";
		}else{
			$disabled = "";
			if($this->get_var("status") != ""){
				$message = $this->get_var("status") . "<br>Please Enter the Right Data, or correct the Data first";
			}else{
				$message = "<br><br>";
			}
		}

		$tpl->assign(array(
					'PID'					=> $pid,
					'TITLE'				=> $title,
					'NIK'					=> "NIK",
					'NAME'				=> "Name",
					'PERIODE'			=> "Periode",
					'VNIK'				=> $base->dbGetOne("Select nik from emp where pid='$pid'"),
					'VNAME'				=> ucwords($base->dbGetOne("select name_real || ' ' || name_family from person where pid='$pid'")),
					'VPERIODE'		=> $d->namabulan[intval($bulan)] . " $tahun",
          'VBULAN'      => $bulan,
          'VTAHUN'      => $tahun,
          //'VDID'        => $
  
					'DISABLED'		=> $disabled,

					'MESSAGE'			=> $message,
					'HEREF'				=> $heref,

					'VPREVNAMA'		=> $this->get_var("nama"),
					'VPREVNIK'		=> $this->get_var("nik"),
					'VPREVBULAN'	=> $this->get_var("bulan"),
					'VPREVTAHUN'	=> $this->get_var("tahun"),
          'CSVTPL'      => $csv,
		));

		$this->tpl = $tpl;
	}/*}}}*/

	// act_upload buat overtime
	function sub_act_upload($base){/*{{{*/
		loadClass('bs_csvutil');
		$real_pid = $this->get_var("pid");
		$real_periode = $this->get_var("bulan");
		$real_periodetahun = $this->get_var("tahun");
		
		$file = $_FILES["file"];
		
		$csv = new bs_csvutil();
		
		$tmp = fread(fopen($file['tmp_name'], "r"), filesize($file['tmp_name']));
		if(strpos($tmp, ";")!==false){
			$delim = ";";
		}else{
			$delim = ",";
		}

		$data = $csv->csvFileToArray($file["tmp_name"], $delim);
		//print_r($arr);

		/*	pecahan array
		 *	$data[7->x][0]		=> tgl-bln-thn
		 *	$data[7->x][1]		=> "in"
		 *	$data[7->x][2]		=> "out"
		 *	$data[7->x][3->6]	=> jam overtime
		 */
		$same = true;
		$message = "";

		$udah_diapus = false;	// buat nandain apakah record yang lamanya udah dihapus ato belom
	
		$base->db->BeginTrans();

		if(!is_array($data))
		{
			$message = "No Data Uploaded, Please Upload The Right Data";
			$this->tpl = $base->getMessagePage($base->getLang('').'<SCRIPT 	LANGUAGE="JavaScript">window.alert("'.$message.'");	window.location.replace("?mod=payroll_upload_timesheet_popup&status='.$message.'&title=Upload Overtime&pid='.$real_pid.'&bulan='.$bulan.'&tahun='.$tahun.'&nama='.$nama.'&nik='.$nik.'");history.back();</script>');		
			return;
		}

		foreach($data as $k=>$v){
			if($k == 3){	// baris buat NIK
				$nik = str_replace('"','',$v[1]);

				$real_nik = $base->dbGetOne("select nik from emp where pid='$real_pid'");
				if(strcasecmp($nik, $real_nik) != 0){		// kalo data yang diupload itu berbeda niknya, maka ga bisa masuk
					$message = "The Data You have entered is having different ".$v[0]." for this employee";
					$same = false;
					break;
				}
				//echo	"NIK : $nik";
				
				$empid = $base->dbGetOne("select empid from emp where nik='$nik'");
				$pid = $base->dbGetOne("select pid from emp where empid='$empid'");
				$lid_default = $base->dbGetOne("select lid from emp where empid='$empid'");
        if ($lid_default=='') $lid_default = $base->dbGetOne("select lid from p_location WHERE lcode='DEF'");
				$lpercentage = $base->dbGetOne("select bonus from p_location where lid='$lid_default'");
			}elseif($k == 4){	// baris buat nama
				$name = trim($v[1]);
				
				$real_name = $base->dbGetOne("select name_real from person where pid='$real_pid'");
				if(strcasecmp(trim($real_name), trim($name)) != 0){
					$message = "The Data You have entered is having different " . $v[0] . " ($real_name != $name) for this employee";
					$same = false;
					break;
				}
			}elseif($k >= 7){
				if($v[0] != ""){
					//echo	"tanggal : " . date("j", strtotime($v[0])) . " - " . date("n", strtotime($v[0])) . " - " . date("Y", strtotime($v[0])) . "\n";
					$tanggal = date("j", strtotime($v[0]));
					$bulan = date("n", strtotime($v[0]));
					$tahun = date("Y", strtotime($v[0]));
					
					// dapetin tanggal/bulan/tahun & periode & periode tahunnya
					// pisah2in tanggal dan bulannya, terus, tentuin tanggal ini masuk ke dalem periode mana
					if($tanggal >= 16){
						$periode = $bulan + 1;
						$periodetahun = $tahun;
						if($periode > 12){
							$periode = 1;
							$periodetahun = $tahun + 1;
						}
					}elseif($tanggal <= 15){
						$periode = $bulan;
						$periodetahun = $tahun;
					}
					
					// dapetin jumlah overtime buat tanggal ini
					$otype = 'on_work_day';
					if ($v[4] != '')
					{
					 $otype = 'on_holiday';
					}
					$tot = 0;
					for($i = 3; $i <= 6; $i++){
						$tot += $v[$i];
					}

					// CEK PERIODE & PERIODETAHUNNYA, APAKAH SESUAI?
					if($periode != $real_periode){
						$message = "You have entered wrong data in Date Column for month, at line " . ($k+1) . " in your CSV file";
						$same = false;
						break;
					}
					if($periodetahun != $real_periodetahun){
						$message = "You have entered wrong data in Date Column for year, at line " . ($k+1) . " in your CSV file";
						$same = false;
						break;
					}
					
					/*echo	"nilai hari ini = " . $tot . "\n\n";
					echo	"pid = $pid\n";
					echo	"lid = $lid_default\n";
					echo	"tahun = $tahun\n";
					echo	"bulan = $bulan\n";
					echo	"tanggal = $tanggal\n";
					echo	"periode = $periode\n";
					echo	"periodetahun = $periodetahun\n";*/

					if(!$udah_diapus){
						// hapus dulu data yang ada di dlm database sebelomnya
						$sql_delete = "delete from p_person_timesheet_tmp where pid='$pid' and is_overtime='t' and bulan='$bulan' and tahun='$tahun' and periode='$periode' and periodetahun='$periodetahun'";
						$base->db->Execute($sql_delete);
						$udah_diapus = true;	// cuman bisa ngapus semua record yang lama 1x ajah
					}
					
					// masukkin datanya ke dalem database
					/*$sql = "insert into p_person_timesheet(ptsid, pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun, persentase)
									values(nextval('public.p_person_timesheet_ptsid_seq'::text), '$pid', '$bulan', 't', '$tot', '$lid_default', '$tahun', '$tanggal', '$periode', '$periodetahun', '$lpercentage')";
					*/
					$sql = "insert into p_person_timesheet_tmp(pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun, persentase, otype)
									values('$pid', '$bulan', 't', '$tot', '$lid_default', '$tahun', '$tanggal', '$periode', '$periodetahun', '$lpercentage' ,'$otype')";
					//echo	"sql = $sql";
					$base->db->Execute($sql);
					//die($sql);
				}
			}
		}

		$nik = $this->get_var("nik");
		$nama = $this->get_var("nama");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		
		if($same){
			$base->db->CommitTrans();
			$this->tpl = $base->getMessagePage($base->getLang('').'<SCRIPT 	LANGUAGE="JavaScript">window.alert("Data Successfuly Updated");window.close();</script>');
			//$this->tpl = $base->getMessagePage($base->getLang('').'<SCRIPT 	LANGUAGE="JavaScript">window.alert("Data Successfuly Updated");window.close();window.opener.location.replace("?mod=payroll_transaksi&cmd=list_employee&pid='.$pid.'&bulan='.$bulan.'&tahun='.$tahun.'&nama='.$nama.'&nik='.$nik.'");</script>');
		}else{
			$base->db->rollbackTrans();
      $message = str_replace('"',"'",$message);
			$this->tpl = $base->getMessagePage('<SCRIPT 	LANGUAGE="JavaScript">window.alert("'.$message.'");	window.location.replace("?mod=payroll_upload_timesheet_popup&status='.$message.'&title=Upload Overtime&pid='.$real_pid.'&bulan='.$bulan.'&tahun='.$tahun.'&nama='.$nama.'&nik='.$nik.'");</script>');		
		}
	}/*}}}*/

	function sub_act_upload_timesheet($base){/*{{{*/
    //$base->db->debug = true;
		loadClass('bs_csvutil');
		$real_pid = $this->get_var("pid");
		$real_periode = $this->get_var("bulan");
		$real_periodetahun = $this->get_var("tahun");
		
		$file = $_FILES["file"];
		
		$csv = new bs_csvutil();
		
		$tmp = fread(fopen($file['tmp_name'], "r"), filesize($file['tmp_name']));
		if(strpos($tmp, ";")!==false){
			$delim = ";";
		}else{
			$delim = ",";
		}

		$data = $csv->csvFileToArray($file["tmp_name"], $delim);
		//print_r($arr);

		/*	pecahan array
		 *	$data[6->x][0]		=> tgl-bln-thn
		 *	$data[6->x][1]		=> "PRESENT" ( dia masuk ato engga untuk tanggal yang bersangkutan )
		 *	$data[6->x][2]		=> "location code"
		 */
		$same = true;
		$message = "";

    $lid_default = $base->dbGetOne("select lid from p_location WHERE lcode='DEF'");
	
		$base->db->BeginTrans();

		$udah_diapus = false;	// buat nandain apakah record yang lamanya udah dihapus ato belom

		if(!is_array($data))
		{
			$message = "No Data Uploaded, Please Upload The Right Data";
			$this->tpl = $base->getMessagePage($base->getLang('').'<SCRIPT 	LANGUAGE="JavaScript">window.alert("'.$message.'");	window.location.replace("?mod=payroll_upload_timesheet_popup&status='.$message.'&title=Upload Overtime&pid='.$real_pid.'&bulan='.$bulan.'&tahun='.$tahun.'&nama='.$nama.'&nik='.$nik.'");history.back();</script>');		
			return;
		}

		foreach($data as $k=>$v){
			if($k == 3){
				$nik = str_replace('"','',$v[1]);

				$real_nik = $base->dbGetOne("select nik from emp where pid='$real_pid'");
				if(strcasecmp($nik, $real_nik) != 0){		// kalo data yang diupload itu berbeda niknya, maka ga bisa masuk
					$message = "The Data You have entered is having different ".$v[0]." for this employee";
					$same = false;
					break;
				}
				//echo	"NIK : $nik";
				
				$empid = $base->dbGetOne("select empid from emp where nik='$nik'");
				$pid = $base->dbGetOne("select pid from emp where empid='$empid'");
			}elseif($k == 4){	// baris buat nama
				$name = trim($v[1]);

				$real_name = $base->dbGetOne("select name_real from person where pid='$real_pid'");
				if(strcasecmp($real_name, $name) != 0){
					$message = "The Data You have entered is having different " . $v[0] . " for this employee";
					$same = false;
					break;
				}
			}elseif($k >= 6){
				if($v[0] != ""){
					//echo	"<h1>".$v[0]."</h1>";
					//echo	"tanggal : " . date("j", strtotime($v[0])) . " - " . date("n", strtotime($v[0])) . " - " . date("Y", strtotime($v[0])) . "\n";
					$tanggal = date("j", strtotime($v[0]));
					$bulan = date("n", strtotime($v[0]));
					$tahun = date("Y", strtotime($v[0]));

					// dapetin tanggal/bulan/tahun & periode & periode tahunnya
					$periode = $bulan;
					$periodetahun = $tahun;

					// CEK PERIODE & PERIODETAHUNNYA, APAKAH SESUAI?
					if($periode != $real_periode){
						$message = "You have entered wrong data in Date Column for month, at line " . ($k+1) . " in your CSV file";
						$same = false;
						break;
					}
					if($periodetahun != $real_periodetahun){
						$message = "You have entered wrong data in Date Column for year, at line " . ($k+1) . " in your CSV file";
						$same = false;
						break;
					}					


					// dapetin "PRESENT" untuk hari ini
					if((strtolower($v[1])) == "yes"){
						$jumlah = 1;
					}else{
						$jumlah = 0;
					}

					// dapetin "location codenya"
					$lcode = $v[2];
					if($lcode != ''){
						$lid = $base->dbGetOne("select lid from p_location where lcode='$lcode'");
						if($lid){
							$lpercentage = $base->dbGetOne("select bonus from p_location where lid='$lid'");
						}else{
							$message = "You have entered wrong data in Location Column, at line " . ($k+1) . " in your CSV file." .
												" \\nCould Not Found This Location ID";
							$same = false;
							break;
						}
					}else{
						//$message = "You have entered wrong data in Location Column, at line " . ($k+1) . " in your CSV file";
						//$same = false;
						//break;
            $lid = $lid_default;
						$lpercentage = $base->dbGetOne("select bonus from p_location where lid='$lid'");

					}

					if(!$udah_diapus){
						// hapus dulu data yang ada di dlm database sebelomnya
						$sql_delete = "delete from p_person_timesheet_tmp where pid='$pid' and is_overtime='f' and bulan='$bulan' and tahun='$tahun' and periode='$periode' and periodetahun='$periodetahun'";
						$base->db->Execute($sql_delete);
						$udah_diapus = true;	// cuman bisa ngapus semua record yang lama 1x ajah
					}
					
					// masukkin datanya ke dalem database
					/*$sql = "insert into p_person_timesheet(ptsid, pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun, persentase)
									values(nextval('public.p_person_timesheet_ptsid_seq'::text), '$pid', '$bulan', 'f', '$jumlah', '$lid', '$tahun', '$tanggal', '$periode', '$periodetahun', '$lpercentage')";
					*/
					$sql = "insert into p_person_timesheet_tmp(pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun, persentase)
									values('$pid', '$bulan', 'f', '$jumlah', '$lid', '$tahun', '$tanggal', '$periode', '$periodetahun', '$lpercentage')";
					//echo	"sql = $sql";
					$base->db->Execute($sql);
					//die($sql);
				}
			}
		}

		$nik = $this->get_var("nik");
		$nama = $this->get_var("nama");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		
		if($same){
			$base->db->CommitTrans();
      if ($base->db->debug == true) exit;
			$this->tpl = $base->getMessagePage($base->getLang('').'<SCRIPT 	LANGUAGE="JavaScript">window.alert("Data Successfuly Updated");window.close();</script>');
			//$this->tpl = $base->getMessagePage($base->getLang('').'<SCRIPT 	LANGUAGE="JavaScript">window.alert("Data Successfuly Updated");window.close();window.opener.location.replace("?mod=payroll_transaksi&cmd=list_employee&pid='.$pid.'&bulan='.$bulan.'&tahun='.$tahun.'&nama='.$nama.'&nik='.$nik.'");</script>');
		}else{
			$base->db->rollbackTrans();
			$this->tpl = $base->getMessagePage($base->getLang('').'<SCRIPT 	LANGUAGE="JavaScript">window.alert("'.$message.'");	window.location.replace("?mod=payroll_upload_timesheet_popup&title=Upload Timesheet&status='.$message.'&pid='.$real_pid.'&bulan='.$bulan.'&tahun='.$tahun.'&nama='.$nama.'&nik='.$nik.'");</script>');		
		}
	}/*}}}*/
	
}
?>
