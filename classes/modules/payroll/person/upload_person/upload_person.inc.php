<?php
/**
 * @author: Luki R <luki@terakorp.com>
 * @last: Luki R. [Sat Mar 27 15:50:55 WIT 2004]
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('adodb');
class upload_person extends person
{
	var $tpl = "";
	var $modname = "Person";
	var $page_msg = "";

	var $err_msg = array('row'=>'', 'msg'=>'');	// error message buat upload person;
	var $msgOffset = 0;	// offset buat array employee yg diupload
	var $msgMultiplier = 21;	// jumlah baris dlm 1 offset
	
	//parameter 'base' is a caller class that extends base class
	function person(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("person: base class not loaded");

    //run parent's constructor
    $this->Modules();
    //register blocks
    $this->register_block(array("menu","shortdesc"));

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("person: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

  /** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk terlalu banyak
  */
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_show_upload($base);
  }/*}}}*/

	function sub_show_upload($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_upload_employee.html");
		$tpl->assign('MESSAGE', '');
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_upload($base){/*{{{*/
		loadClass('bs_csvutil');
		$file = $_FILES['file'];

		if($file['size'] <= 0)
		{
			die("<script language=\"JavaScript\">window.alert(\"You Must Enter A Valid File To Upload\");history.back();</script>");
		}

		$csv = new bs_csvutil();

		$tmp = fread(fopen($file['tmp_name'], "r"), filesize($file['tmp_name']));
		if(strpos($tmp, ";")){
			$delim = ";";
		}else{
			$delim = ",";
		}

		$data = $csv->csvFileToArray($file['tmp_name'], $delim);

		foreach($data as $k=>$v) {
			$count = 0;
			foreach($v as $l=>$v2) {
				if(trim($v2) == '') {
					$count++;
				}
			}
			// if all the field is empty, then remove it from the array
			if($count >= count($v)) {
				unset($data[$k]);
			}
		}

		$olddata = array();
		$olddata = $data;
		unset($data);
		$i = 0;
		foreach($olddata as $k=>$v) {
			$data[$i] = $v;
			$i++;
		}

		/*
		print_r($data);
		die('<h1>'.count($data).'</h1>');
		*/

		$ok = true;
		$length = count($data);

		$base->db->beginTrans();
		if($length >= 3){
			for($i = 2; $i < $length; $i++){
				$this->msgOffset = $i;
				$ok = $this->saveEmpData($base, $data[$i]);	// save masing2 employee
				if(!$ok){
					break;
				}
			}
		}

		$total_emp = $length - 2;
	
		if($ok){
			$base->db->commitTrans();
			$this->tpl = $base->getMessagePage("
					<script language=JavaScript>
						window.alert('Data Telah Sukses Di Upload, \\n$total_emp Data Employee Telah Sukses Diupload');
						window.close();
						window.opener.location=\"?mod=payroll_person&cmd=list_person\";
					</script>
			");
		}else{
			$base->db->rollbackTrans();
			$row = $this->msgOffset + 1;
			$col = $this->err_msg['col'];
			$this->tpl = $base->getMessagePage("
					<script language=JavaScript>
						window.alert('Data Gagal Diupload, Harap Periksa Kembali Input CSV Anda\\nTerdapat Kesalahan Pengisian Pada Baris " . $row . ", Kolom " . $col . "\\nError Message: " . $this->err_msg['msg'] . "');
						history.back();
					</script>
			");
		}
	}/*}}}*/

	// struktur array 1 orang employee adalah sbb:
	/*	array(
				[x][0]	=> Nama
				[x][1]	=> Alamat
				[x][2]	=> Jenis Kelamin
				[x][3]	=> Tempat Lahir
				[x][4]	=> Tanggal Lahir
				[x][5]	=> Tlp
				[x][6]	=> HP

				[x][7]	=> NIK
				[x][8]	=> Tanggal Masuk
				[x][9]	=> Department
				[x][10]	=> Job Title
				[x][11]	=> Status
				[x][12]	=> Lokasi
				[x][13]	=> Tipe Pegawai

				[x][14]	=> Basic Salary
			)
	*/
	function saveEmpData($base, $arr){/*{{{*/
		// data pribadi =============
		$nama		= trim($arr[0]);
		if(!$nama){
			$this->setError(0, "Nama Untuk Baris Ini Masih Kosong");
			return false;
		}
		
		$alamat	= trim($arr[1]);
		if(!$alamat){
			$this->setError(1, "Alamat Untuk Baris Ini Masih Kosong");
			return false;
		}
		
		$sex	= trim($arr[2]);
		if(strcasecmp($sex, "l") == 0){
			$sex = "m";	// cowo
		}elseif(strcasecmp($sex, "p") == 0){
			$sex = "f";	// cewe
		}
		if(!$sex){
			$this->setError(2, "Jenis Kelamin Untuk Baris Ini Masih Kosong");
			return false;
		}
		
		$bplace	= trim($arr[3]);
		if(!$bplace){
			$this->setError(3, "Tempat Lahir Untuk Baris Ini Masih Kosong");
			return false;
		}
		
		$bdate	= trim($arr[4]);
		if(!$bdate){
			$this->setError(4, "Tanggal Lahir Untuk Baris Ini Masih Kosong");
			return false;
		}
		
		$tlp	= trim($arr[5]);
		if(!$tlp){
			$this->setError(5, "Nomor Telepon Untuk Baris Ini Masih Kosong");
			return false;
		}
		
		$hp		= trim($arr[6]);
		if(!$hp){
			$this->setError(6, "Nomor Mobile Untuk Baris Ini Masih Kosong");
			return false;
		}
		// ==========================

		// data pegawai =============
		$nik				= trim($arr[7]);

		$tglMasuk		= trim($arr[8]);
		if(!$tglMasuk){	// kalo tanggal masih kosong, maka defaultnya adalah tanggal hari ini
			$tglMasuk = date("j/n/Y");
		}
		
		// Mon Sep  6 17:36:32 WIT 2004 department diganti sama code departmentnya
		$department	= trim($arr[9]);
		if($department == ""){
			$this->setError(9, "Kode Department Untuk Baris Ini Masih Kosong");
			return false;
		}else{
			//$did = $base->dbGetOne("select did from Department where lower(name_short)=lower('$department')");
			$did = $base->dbGetOne("select did from Department where lower(dept_code)=lower('$department')");
			if(!$did){	// did-nya ga ketemu
				$this->setError(9, "Kode Department Untuk Baris Ini Tidak Dapat Ditemukan Di Database");
				return false;
			}
		}
		$jobTitle		= trim($arr[10]);
		if($jobTitle == ""){
			$this->setError(10, "Job Title Untuk Baris Ini Masih Kosong");
			return false;
		}else{
			$dtid = $base->dbGetOne("select dtid from departement_title where dtcode='$jobTitle'");
			if(!$dtid){
				$this->setError(10, "Job Title Yang Dimasukkan Untuk Baris Ini Tidak Dapat Ditemukan Di Database");
				return false;
			}else{	// check, apakah job title ini merupakan job title dari department yang besangkutan ato bukan
				$did_jobtitle = $base->dbGetOne("select did from departement_title where dtid='$dtid'");
				if($did_jobtitle != $did){
					$this->setError(10, "Job Title Yang Dimasukkan Untuk Baris Ini Tidak Sesuai Dengan Department Yang Dimasukkan");
					return false;
				}
			}
		}

		$status			= trim($arr[11]);
		if($status == ""){
			$this->setError(11, "Status Employee Untuk Baris Ini Masih Kosong");
			return false;
		}else{
			$ppid = $base->dbGetOne("select ppid from person_ptkp where ptkp_code='$status'");
			if(!$ppid){
				$this->setError(11, "Kode Status Yang Dimasukkan Untuk Baris Ini Tidak Dapat Ditemukan Di Database");
				return false;
			}
		}
		
		$lokasi			= trim($arr[12]);
		// 28-04-2005 ary/*{{{*/
    /*
    if($lokasi == "")
    {
			$this->setError(12, "Kode Lokasi Untuk Baris Ini Masih Kosong");
			return false;
		}else{
			$lid = $base->dbGetOne("select lid from location where lcode='$lokasi'");
			if(!$lid)
      {
				$this->setError(12, "Kode Lokasi Yang Dimasukkan Untuk Baris Ini Tidak Dapat Ditemukan Di Database");
				return false;
			}
		}/*}}}*/

		$tipe				= trim($arr[13]);
		if($tipe == ""){
			$this->setError(13, "Tipe Employee Untuk Baris Ini Masih Kosong");
			return false;
		}else{
			$etid = $base->dbGetOne("select etid from emp_type where lower(typename)=lower('$tipe')");
			if(!$etid){
				$etid = $base->dbGetOne("select etid from emp_type where lower(typecode)=lower('$tipe')");
				if(!$etid){
					$this->setError(13, "Tipe Employee Yang Dimasukkan Untuk Baris Ini Tidak Dapat Ditemukan Di Database");
					return false;
				}
			}
		}
		// ==========================

		// data gaji ================
		$basic	= trim($arr[14]);
		if(!is_numeric($basic) || $basic == ""){
			$this->setError(14, "Basic Salary Yang Anda Masukkan Untuk Baris Ini Tidak Valid");
			return false;
		}
		// ==========================

		$ok = true;
		// insert to database as new employee
		$pid = $base->dbGetOne("select nextval('public.person_pid_seq'::text)");
		$sql_insert_person = "insert into person(pid, name_real, addr_str, sex, ph_nr, mobile_nr, birth_place, date_birth, status_id)
													values(
															'$pid', '$nama', '$alamat', '$sex', '$tlp', '$hp', '$bplace', '$bdate', '$ppid'
													)";
		// insert to person
		/*
		if(!$base->db->Execute($sql_insert_person)){
			$ok = false;
		}*/
		$ok = $base->db->Execute($sql_insert_person);

		if($ok){	// PERSON KOMPONEN
			// ambil data2 komponen defaultnya untuk employee tipe ini
			$sql_komponen = "select * from emp_type_komponen where etid='$etid' order by kopid";
			$rs_komponen = $base->db->Execute($sql_komponen);
			while(!$rs_komponen->EOF){
				$kopid = $rs_komponen->fields['kopid'];
				$fungsi = $rs_komponen->fields['fungsi'];
				$data = $rs_komponen->fields['data'];

				if($kopid == 2){	// BASIC SALARY
					$nilai = $basic;
				}else{
					$nilai = 0;
				}
				if(strcasecmp($data, "checked") == 0){
					$sql_person_komponen = "insert into person_komponen(pkid, pid, kopid, data, fungsi)
																values(
																nextval('public.person_komponen_pkid_seq'::text), 
																'$pid', '$kopid', '$nilai', '$fungsi'
																)";
					if(!$base->db->Execute($sql_person_komponen)){
						$ok = false;
						break;
					}
				}
				$rs_komponen->moveNext();
			}
		}

		if($ok){	// PERSON EMPLOYEE
			// jikalau field NIK masih kosong, maka buat NIK yang baru
			if(!$nik){
				// generate NIK buat emp
				//$nik = $etid=="1" ? "AP-":($etid=="2" ? "LP-":($etid=="3" ? "TP-":""));
				//$empid = $base->dbGetOne("select nextval('public.emp_empid_seq'::text)");
				$nik_code = $base->dbGetOne("select typecode from emp_type where etid='$etid'");
				$cadangan = 1;
				do{
					$nik = $nik_code . "-";
					// ambil nomor urut untuk TIPE employee ini
					$empid = $base->dbGetOne("select count(empid) from emp where etid='$etid'");
					$empid += $cadangan;
					$nik .= $empid<10 ? "000":($empid<100 ? "00":($empid<1000 ? "0":""));
					$nik .= $empid;
					$udahada = $base->dbGetOne("select empid from emp where nik='$nik'");
					if($udahada){
						$nik = "";
						$cadangan ++;
					}else{
						break;
					}
				}while(true);		
			}
			$empid = $base->dbGetOne("select nextval('public.emp_empid_seq'::text)");
			// asli 28-04-2005 ary/*{{{*/
      /*
      $sql_insert_emp = "insert into emp(empid, pid, date_join, did, lid, etid, job_type_nr, nik, baccountid)
													values(
															'$empid', '$pid', '$tglMasuk', '$did', '$lid', '$etid', '$dtid', '$nik', 'cash'
													)";/*}}}*/
      $sql_insert_emp = "insert into emp(empid, pid, date_join, did, etid, job_type_nr, nik, baccountid)
													values(
															'$empid', '$pid', '$tglMasuk', '$did', '$etid', '$dtid', '$nik', 'cash'
													)";

			if(!$base->db->Execute($sql_insert_emp)){
				$ok = false;
			}
		}
		
		return $ok;
	}/*}}}*/

	// buat nge-bagi2 array yang di upload, misah2in [1 array data employee] yang berisi [x data employee] menjadi [x array data employee]
	function parseArray($arr){/*{{{*/
		if(count($arr) > 20){	// array ini berisi lebih dari 1 data employee
			$newArr = array();
			$length = ceil(count($arr) / 21);	// jumlah data emp
			for($i = 0; $i < $length; $i++){
				$newArr[$i] = array_slice($arr, ($i * 21), 21);
			}
			return $newArr;
		}else{	// array ini isinya cuman 1 data emp, return false;
			return false;
		}
	}/*}}}*/
	
	function setError($col, $msg){/*{{{*/
		// untuk col, ditambah 1, soalnya passingnya adalah index dari array
		$this->err_msg['col'] = $col + 1;
		$this->err_msg['msg'] = $msg;
	}/*}}}*/
  
}

?>
