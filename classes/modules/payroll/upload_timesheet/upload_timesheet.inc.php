<?php

loadClass('navbar.teranavbar');
loadClass('dateparse');

// CLASS UPLOAD_TIMESHEET INI UNTUK NGE-UPLOAD SELURUH EMPLOYEE, BUKAN HANYA 1 EMPLOYEE
// UNTUK MELIHAT SOURCE CODE UPLOAD 1 EMPLOYEE, LIHAT DI UPLOAD_TIMESHEET DI CLASS TRANSAKSI
class upload_timesheet extends Payroll {
	var $tpl = "";
	var $modname = "upload_timesheet";
	var $page_msg = "";
	var $err_msg = array('col', 'msg');
	var $arr_del = array();
	var $arr_add = array();
	
	//parameter 'base' is a caller class that extends base class
	function upload_timesheet(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("upload_timesheet: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("upload_timesheet: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
	*  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controller($base)/*{{{*/
	{
    //$base->db->debug = true;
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
	function sub_list_upload_timesheet($base, $overtime_message="", $doew_message=""){/*{{{*/
		$tpl = $base->_get_tpl("payroll_upload_timesheet.html");
        
        $tahun = $this->get_var('tahun',date('Y'));
        $bulan = $this->get_var('bulan',date('n'));
		if(!$overtime_message){
			$overtime_message = $this->get_var("overtime_message");
		}
		if(!$doew_message){
			$doew_message = $this->get_var("doew_message");
		}

        $d = new DateParse();
        
        $sql_department = "(SELECT 'ALL' AS name_short, -1 AS did)UNION ALL(SELECT name_short, did FROM p_department ORDER BY name_short)";
		$rs_department  = $base->db->Execute($sql_department);
        $rs_department2 = $base->db->Execute($sql_department);
		$tpl->assign(array(
					'OVERTIME_MESSAGE' => $overtime_message,
					'DOEW_MESSAGE'	   => $doew_message,
                    'Periode'          => $base->getLang('Periode'),
                    'Department'       => $base->getLang('Department'),
                    'CB_BULAN'         => $d->get_combo_option_month_long($bulan),
				    'CB_TAHUN'         => $d->get_combo_option_year($tahun, $tahun-10, $tahun+10), 
                    'VDEPARTMENT'      => $rs_department->GetMenu('did', $rs_did_tmp->fields[0], false, false, 0, " class='textbox' id='did'"),
                    'VDEPARTMENT2'     => $rs_department2->GetMenu('did2', $rs_did_tmp->fields[0], false, false, 0, " class='textbox' id='did2'"),
                    'Choose File'      => $base->getLang("Choose File")
		));
		
		$this->tpl = $tpl;
	}/*}}}*/ 

	function sub_act_upload_overtime($base){/*{{{*/
	 
//	  $base->db->debug = true;
	 $base->db->beginTrans();
	 
		loadClass('bs_csvutil');
		
		$file = $_FILES["file"];
    //myprint_r($file);

		if($file['size'] <= 0)
		{
			die("<script language=\"JavaScript\">window.alert(\"You Must Enter A Valid File To Upload\");history.back();</script>");
		}
		
		$csv = new bs_csvutil();
		
		$tmp = fread(fopen($file['tmp_name'], "r"), filesize($file['tmp_name']));
		
        if(strpos($tmp, "\t")!==false){
			$delim = "\t";
		}else{
			$delim = ",";
		}
		$data = $csv->csvFileToArray($file["tmp_name"], $delim);
    //myprint_r($data);
		$ok = true;

		$length = count($data);
		$periode = $data[2][1];			// PERIODE BULAN UNTUK UPLOAD LEMBARAN INI, BAKALAN DIMASUKKIN KE TIMESHHET BULAN YANG MANA
		$periodetahun = $data[3][1];// PERIODE TAHUN UNTUK UPLOAD LEMBARAN INI

		if($periode == "" && !is_numeric($periode)){
			$this->setError(1, "You Must Enter The Month Periode For This Upload In Number ($periode)");
			$row = 3;
			$col = 2;
			$message = $this->err_msg['msg'];
			$ok = false;
		}

		if($ok && ($periodetahun == "" && !is_numeric($periodetahun))){
			$this->setError(1, "You Must Enter The Year Periode For This Upload In Number");
			$row = 4;
			$col = 2;
			$message = $this->err_msg['msg'];
			$ok = false;
		}
		
		if($ok){
			for($i=5; $i<$length; $i++){
				//echo	"<h1>baris ke " . ($i+1) . "</h1>";
				$date_col = $data[4];
				$ok = $this->upload_overtime($base, $date_col, $data[$i], $periode, $periodetahun);
				if(!$ok){
					$row = $i + 1;
					$col = $this->err_msg['col'];
					$message = $this->err_msg['msg'];
					break;
				}
			}
		}
		
//		$base->db->rollbackTrans();
//		exit;

		//$ok = false;
		if($ok){
			$total = $length - 5;
			$base->db->CommitTrans();
			//$base->db->rollbackTrans();
			$this->tpl = $base->getMessagePage("
					<script language=\"JavaScript\">
					window.alert(\"$total line Data Has Been Successfully Saved\");
                    location.replace('?mod=payroll_upload_timesheet&cmd=list_upload_timesheet');
					</script>
					");
		}else{
			$base->db->rollbackTrans();
			echo	"
				<script language=\"JavaScript\">
				window.alert(\"You've Error For The Data You've Uploaded\\n\\nRow $row, Column $col:\\n$message\\n\\nNote: No Data Has Been Changed\");
			</script>
				";
			$message .= " at Row $row, Column $col" .
				"<br>Please Correct The Mistake And Then Try To Upload Again" .
				"<br>Note: No Data Has Been Changed";
			$this->sub_list_upload_timesheet($base, $message, "");
		}
	}/*}}}*/
    
    function sub_act_upload_overtime_rev($base){/*{{{*/
	 
     //$base->db->debug = true;
	 $base->db->beginTrans();
	 
		loadClass('bs_csvutil');
		
		$file = $_FILES["file"];
    //myprint_r($file);
    $upload_type = $this->get_var('upload_type');
 
		if($file['size'] <= 0)
		{
			die("<script language=\"JavaScript\">window.alert(\"You Must Enter A Valid File To Upload\");history.back();</script>");
		}
		
		$csv = new bs_csvutil();
		
		$tmp = fread(fopen($file['tmp_name'], "r"), filesize($file['tmp_name']));
		
		$data = $csv->csvFileToArray($file["tmp_name"], ",");
    //myprint_r($data);
		$ok = true;

		$length = count($data);
		$periode = $data[1][1];			// PERIODE BULAN UNTUK UPLOAD LEMBARAN INI, BAKALAN DIMASUKKIN KE TIMESHHET BULAN YANG MANA
		$periodetahun = $data[2][1];// PERIODE TAHUN UNTUK UPLOAD LEMBARAN INI

		if($periode == "" && !is_numeric($periode)){
			$this->setError(1, "You Must Enter The Month Periode For This Upload In Number ($periode)");
			$row = 2;
			$col = 2;
			$message = $this->err_msg['msg'];
			$ok = false;
		}

		if($ok && ($periodetahun == "" && !is_numeric($periodetahun))){
			$this->setError(1, "You Must Enter The Year Periode For This Upload In Number");
			$row = 3;
			$col = 2;
			$message = $this->err_msg['msg'];
			$ok = false;
		}
		
		if($ok){
			for($i=4; $i<$length; $i++){
				//echo	"<h1>baris ke " . ($i+1) . "</h1>";
				$date_col = $data[3];
				$ok = $this->upload_overtime($base, $date_col, $data[$i], $periode, $periodetahun);
				if(!$ok){
					$row = $i + 1;
					$col = $this->err_msg['col'];
					$message = $this->err_msg['msg'];
					break;
				}
			}
		}
		
//		$base->db->rollbackTrans();
//		exit;

		//$ok = false;
    $url = ($upload_type == 'person') ? "" : "?mod=payroll_upload_timesheet&cmd=list_upload_timesheet";
    
		if($ok){
			$total = $length - 4;
			$base->db->CommitTrans();
			//$base->db->rollbackTrans();
      if($upload_type != 'person')
      {
        $this->tpl = $base->getMessagePage("
  					<script language=\"JavaScript\">
  					window.alert(\"$total line Data Has Been Successfully Saved\");
                      location.replace('?mod=payroll_upload_timesheet&cmd=list_upload_timesheet');
  					</script>
  					");  
      }
      else
      {
        echo "<script>window.alert(\"$total line Data Has Been Successfully Saved\"); window.close()</script>";
      }
			
		}else{
			$base->db->rollbackTrans();
			echo	"
				<script language=\"JavaScript\">
				window.alert(\"You've Error For The Data You've Uploaded\\n\\nRow $row, Column $col:\\n$message\\n\\nNote: No Data Has Been Changed\");
			</script>
				";
			$message .= " at Row $row, Column $col" .
				"<br>Please Correct The Mistake And Then Try To Upload Again" .
				"<br>Note: No Data Has Been Changed";
      
      if($upload_type != 'person')
			 $this->sub_list_upload_timesheet($base, $message, "");
      else
      {
         echo "<script>window.close()</script>";
         //LoadClass("modules.payroll.transaksi.upload_timesheet_transaksi");
         //$person_upload = new upload_timesheet_transaksi();
      }
		}
	}/*}}}*/
    
    function sub_act_upload_effective_work($base){/*{{{*/
	 
     //$base->db->debug = true;
	 $base->db->beginTrans();
	 
		loadClass('bs_csvutil');
		
		$file = $_FILES["file"];
    //myprint_r($file);
 
		if($file['size'] <= 0)
		{
			die("<script language=\"JavaScript\">window.alert(\"You Must Enter A Valid File To Upload\");history.back();</script>");
		}
		
		$csv = new bs_csvutil();
		
		$tmp = fread(fopen($file['tmp_name'], "r"), filesize($file['tmp_name']));
		
		$data = $csv->csvFileToArray($file["tmp_name"], ",");
  
		$ok = true;

		$length = count($data);
		$periode = $data[1][1];			// PERIODE BULAN UNTUK UPLOAD LEMBARAN INI, BAKALAN DIMASUKKIN KE TIMESHHET BULAN YANG MANA
		$periodetahun = $data[2][1];// PERIODE TAHUN UNTUK UPLOAD LEMBARAN INI

		if($periode == "" && !is_numeric($periode)){
			$this->setError(1, "You Must Enter The Month Periode For This Upload In Number ($periode)");
			$row = 2;
			$col = 2;
			$message = $this->err_msg['msg'];
			$ok = false;
		}

		if($ok && ($periodetahun == "" && !is_numeric($periodetahun))){
			$this->setError(1, "You Must Enter The Year Periode For This Upload In Number");
			$row = 3;
			$col = 2;
			$message = $this->err_msg['msg'];
			$ok = false;
		}
		
		if($ok){
			for($i=4; $i<$length; $i++){
				//echo	"<h1>baris ke " . ($i+1) . "</h1>";
				$date_col = $data[3];
				$ok = $this->upload_effective_work($base, $date_col, $data[$i], $periode, $periodetahun);
				if(!$ok){
					$row = $i + 1;
					$col = $this->err_msg['col'];
					$message = $this->err_msg['msg'];
					break;
				}
			}
		}
		
//		$base->db->rollbackTrans();
//		exit;

		//$ok = false;
		if($ok){
			$total = $length - 4;
			$base->db->CommitTrans();
			//$base->db->rollbackTrans();
			$this->tpl = $base->getMessagePage("
					<script language=\"JavaScript\">
					window.alert(\"$total line Data Has Been Successfully Saved\");
                    location.replace('?mod=payroll_upload_timesheet&cmd=list_upload_timesheet');
					</script>
					");
		}else{
			$base->db->rollbackTrans();
			echo	"
				<script language=\"JavaScript\">
				window.alert(\"You've Error For The Data You've Uploaded\\n\\nRow $row, Column $col:\\n$message\\n\\nNote: No Data Has Been Changed\");
			</script>
				";
			$message .= " at Row $row, Column $col" .
				"<br>Please Correct The Mistake And Then Try To Upload Again" .
				"<br>Note: No Data Has Been Changed";
			$this->sub_list_upload_timesheet($base, $message, "");
		}
	}/*}}}*/
    
    function sub_get_csv_template($base) /*{{{*/
    {        
        $did      = $this->get_var('did');
        $bulan    = $this->get_var('bulan');
        $tahun    = $this->get_var('tahun');
        $hari     = $base->dbGetOne("SELECT floatval FROM p_std_value WHERE keyname='tgl_start'");
        $nik = $this->get_var('nik');
        $tipe_csv = $this->get_var('tipe_csv');

        header('content-type: application/vnd.ms-excel');
        
        if($tipe_csv=='ot')
            header('Content-Disposition: attachment; filename=template_overtime.csv');
        else
            header('Content-Disposition: attachment; filename=template_effective_work.csv');
        
        $bln_tmp = ($bulan == 1) ? 12 : $bulan-1;
        $thn_tmp = ($bulan == 1) ? $tahun - 1 : $tahun;
        $tgl   = $hari."-".$bln_tmp."-".$thn_tmp;
        
        $arr_tgl   = array();
        $arr_tgl[] = "";
        $arr_tgl[] = "";
        $arr_tgl[] = "";
        
        //set default aktif semua
        $arr_aktif[] = ""; 
        for($i=0;$i<=33;$i++)
        {
            $tanggal   = strtotime($tgl) + $i * 86400;
            $arr_tgl[] = date('m/d/Y',$tanggal);
            $arr_aktif[] = 1;
        }
  
        $data = array();
          
        loadClass('bs_csvutil');
        $csv = new Bs_CsvUtil();
        
        if($did!='-1')
        {
            $addSQL  = " AND a.did={$did}";
            $dep_name = $base->dbGetOne("SELECT name_short FROM p_department WHERE did={$did}");
            $data[] = array('Department',$dep_name,"","Gunakan format tanggal : Bulan/Hari/Tahun (b/h/TTTT)");
        }
        else
        {
            $addSQL = "";
            $data[] = array('Department','ALL',"","Gunakan format tanggal : Bulan/Hari/Tahun (b/h/TTTT)");
        }
        
        $data[] = array('Bulan',$bulan);
        $data[] = array('Tahun',$tahun);
        $data[] = $arr_tgl;
        
        if($nik != '')
        {
          $addSQL .= " AND a.nik='$nik'";
        }
        
        $sql = "SELECT a.pid,a.nik,b.name_real FROM emp a 
                INNER JOIN person b ON (a.pid=b.pid)
                WHERE a.nik<>'' {$addSQL}
                ORDER BY b.name_real";  
        $rs = $base->dbQuery($sql);
        
        if($tipe_csv=='ot')
        {
            while(!$rs->EOF)
            {
                $data[] = array($rs->fields['nik'],$rs->fields['name_real'],'OVERTIME_WORKHOUR');
                $data[] = array($rs->fields['nik'],$rs->fields['name_real'],'OVERTIME_HOLIDAY');
                $data[] = array($rs->fields['nik'],$rs->fields['name_real'],'ON_CALL');
                $data[] = array($rs->fields['nik'],$rs->fields['name_real'],'ON_NIGHT_SHIFT');
                $data[] = array($rs->fields['nik'],$rs->fields['name_real'],'OTHER');
                $rs->movenext();
            }
        }
        else
        {
            while(!$rs->EOF)
            {
                $data[] = array_merge(array($rs->fields['nik'],$rs->fields['name_real']), $arr_aktif);
                $rs->movenext();
            }
        }
        
    
        echo $csv->arrayToCsvString($data,",");
        exit;
        
        $this->tpl = $tpl;
    }/*}}}*/
 
	function upload_overtime($base, $date_col, $col, $periode, $periodetahun){/*{{{*/
//	 $base->db->debug = true;
		$nik = trim($col[0]);
    if($nik != '') $nik = str_pad($nik, 5, "0", STR_PAD_LEFT);  
		$name = $col[1];
		
		if (strtoupper($col[2]) == 'OVERTIME_WORKHOUR')
		{
		  $orig_otype = 'on_work_day';
		}
        elseif (strtoupper($col[2]) == 'OVERTIME_HOLIDAY')
        {
            $orig_otype = 'on_holiday';
        }
        elseif (strtoupper($col[2]) == 'ON_CALL')
        {
            $orig_otype = 'on_call';
        }
        elseif (strtoupper($col[2]) == 'ON_NIGHT_SHIFT')
        {
            $orig_otype = 'on_night_shift';
        }
		else
		{
		  $orig_otype = 'other';
		}

		if($nik == ""){
			$this->setError(0, "The NIK For This Row Is Empty");
			return false;
		}

		if($name == ""){
			$this->setError(1, "The Name For This Row Is Empty");
			return false;
		}

		$empid = $base->dbGetOne("select empid from emp where lower(nik)=lower('$nik')");
		if($empid == ""){
			$this->setError(0, "Cannot Found Employee With This NIK");
			return false;
		}else{
			$pid = $base->dbGetOne("select pid from emp where empid='$empid'");
			$real_name = $base->dbGetOne("select name_real from person where pid='$pid'");
			if(strcasecmp(trim($real_name), trim($name)) != 0){
				$this->setError(1, "The Name You've Entered Is Not Belong To This NIK");
				return false;
			}
		}

		// check dulu, apakah timesheet untuk person ini sudah di approved ato belom, kl udah, maka ga bisa
		$check = $base->dbGetOne("select pid from p_person_timesheet where pid='$pid' and is_overtime='t' and periode='$periode' and periodetahun='$periodetahun'");
		if($check == $pid){
			$this->setError(2, "The TimeSheet Overtime For This Employee Already Approved, Please Remove Employee's Entry with NIK: $nik in the Uploaded Data, And Try To Uploading Again");
			return false;
		}

		// check juga buat p_person_salary, apabila transaksi untuk employee ini sudah di masukkan, maka tidak bisa diupload
		$check_transaksi = $base->dbGetOne("select pid from p_person_salary where pid='$pid' and bulan='$periode' and tahun='$periodetahun' AND save_status=2");
		if($check_transaksi == $pid) {
			$this->setError(2, "The Salary For Employee with NIK: $nik, for This Month is Already Paid, You Cannot Change Any Data For This Employee");
			return false;
		}


		// bersihin dulu data timesheet buat employee ini untuk bulan ini
//		$sqlDelete = "delete from p_person_timesheet_tmp where pid='$pid' and is_overtime='t' and periode='$periode' and periodetahun='$periodetahun'";
//		$base->db->Execute($sqlDelete);

		$ok_tmp = true;

		$jmlh_kolom = count($date_col);//echo $jmlh_kolom;
		
        $lid = $base->dbGetOne("SELECT MIN(lid) FROM p_location");
        
		// masukkin timesheetnya satu-satu
		for($i=3; $i<$jmlh_kolom; $i++)
		{
		  $otype = $orig_otype;
		  if ($ok_tmp === false) break;
		  if ($date_col[$i] == '') break;

			$timestamp = strtotime($date_col[$i]);
			$tanggal = strftime("%d", $timestamp);
			$bulan = strftime("%m", $timestamp);
			$tahun = strftime("%Y", $timestamp);
	      
		  // bersihin dulu data timesheet buat employee ini untuk tgl ini
		  //if (($this->arr_del[$pid.":".$timestamp] == '') || (($this->arr_add[$pid.":".$timestamp] != '') && (intval(trim($col[$i])) != 0))) 
		  //{
		    $sqlDelete = "DELETE FROM p_person_timesheet_tmp WHERE pid='$pid' AND is_overtime='t' AND periode='$periode' AND tanggal=".intval($tanggal)."  AND bulan=".intval($bulan)." AND tahun=". intval($tahun)." AND otype='{$otype}'";
    	    $base->db->Execute($sqlDelete);
    	    $this->arr_del[$pid.":".$timestamp] = 'deleted';
		  //}		  
		  
			//$jmlh_tgl_ini = strtolower(trim($col[$i]));
			$jmlh_tgl_ini = trim($col[$i]);
			if (intval($jmlh_tgl_ini)==0)
			{
//			  echo "INI: {$date_col[$i]}"; 
			  continue;
			  
			}
//			echo "INI: {$date_col[$i]} (2)";
		
			//echo	"i = $i, jmlh_tgl_ini = $jmlh_tgl_ini<br>";
			if(is_numeric($jmlh_tgl_ini)){
				if($jmlh_tgl_ini >= 0){
				}else{
					$this->setError($i, "The Value For Date {$date_col[$i]} Is Not Valid. You Must Only Fill The Column With Numeric Value Bigger Than 0");
					$ok_tmp = false;
					break;
				}
			}else{
				$this->setError($i, "The Value For Date {$date_col[$i]} Is Not Valid. You Must Only Fill The Column With Numeric Value Bigger Than 0");
				//$this->setError($i, "Pengisian Data Pada Tanggal Ini Terdapat Kesalahan\\nAnda Hanya Dapat Mengisinya Dengan Nilai: \\'Yes\\', \\'Y\\', \\'Ya\\', \\'No\\', \\'N\\', \\'Tidak\\'");
				$ok_tmp = false;
				break;
			}



//			echo strtoupper($col[2]) . ':' . $otype . "<br>\n";
			// check apakah hari ini libur ato engga
			$sql_tgl = "select tanggal from p_calendar where tanggal='$tahun-$bulan-$tanggal'";
			//echo	"$sql_tgl<br>";
			$libur = $base->dbGetOne($sql_tgl);
			if($libur != "")
			{	// ada hari libur
				$jumlahwh = 0;
				$otype = 'on_holiday';
			}
			else
			{
				$jumlahwh = $base->dbGetOne("select value from p_workhours");	// ambil nilai default untuk workhournya
			}
//			echo strtoupper($col[2]) . ':' . $otype . " (2) <br>\n";
      
			$this->arr_add[$pid.":".$timestamp] = 'added';
			
      $sqlInsert = "
				insert into p_person_timesheet_tmp(
            pid, bulan, is_overtime,jumlah, tahun, tanggal, periode, periodetahun, jumlahwh, otype, lid
            )values(
            '$pid', '$bulan', 't', '$jmlh_tgl_ini', '$tahun', '$tanggal', '$periode', '$periodetahun', '$jumlahwh', '$otype', $lid)";
      //echo $sqlInsert;
			$ok_tmp = $base->db->Execute($sqlInsert);
		}


		//return $ok_tmp;
		if($ok_tmp){
			return true;
		}else{
			$this->setError($i, "Terdapat Error Pada Koneksi Ke Database, Harap Lapor Ke Administrator Atau Coba Lagi, Tidak Ada Data Yang Diubah");
			return false;
		}
	}/*}}}*/
    
    function upload_effective_work($base, $date_col, $col, $periode, $periodetahun){/*{{{*/
//	 $base->db->debug = true;
		$nik = trim($col[0]);
    if($nik != '') $nik = str_pad($nik, 5, "0", STR_PAD_LEFT);
		$name = $col[1];
		
        $orig_otype = 'on_work_day';
		
		if($nik == ""){
			$this->setError(0, "The NIK For This Row Is Empty");
			return false;
		}

		if($name == ""){
			$this->setError(1, "The Name For This Row Is Empty");
			return false;
		}

		$empid = $base->dbGetOne("select empid from emp where lower(nik)=lower('$nik')");
		if($empid == ""){
			$this->setError(0, "Cannot Found Employee With This NIK");
			return false;
		}else{
			$pid = $base->dbGetOne("select pid from emp where empid='$empid'");
			$real_name = $base->dbGetOne("select name_real from person where pid='$pid'");
			if(strcasecmp(trim($real_name), trim($name)) != 0){
				$this->setError(1, "The Name You've Entered Is Not Belong To This NIK");
				return false;
			}
		}

		// check dulu, apakah timesheet untuk person ini sudah di approved ato belom, kl udah, maka ga bisa
		$check = $base->dbGetOne("select pid from p_person_timesheet where pid='$pid' and is_overtime='f' and periode='$periode' and periodetahun='$periodetahun'");
		if($check == $pid){
			$this->setError(2, "The TimeSheet For This Employee Already Approved, Please Remove Employee's Entry with NIK: $nik in the Uploaded Data, And Try To Uploading Again");
			return false;
		}

		// check juga buat p_person_salary, apabila transaksi untuk employee ini sudah di masukkan, maka tidak bisa diupload
		$check_transaksi = $base->dbGetOne("select pid from p_person_salary where pid='$pid' and bulan='$periode' and tahun='$periodetahun' AND save_status=2");
		if($check_transaksi == $pid) {
			$this->setError(2, "The Salary For Employee with NIK: $nik, for This Month is Already Paid, You Cannot Change Any Data For This Employee");
			return false;
		}


		// bersihin dulu data timesheet buat employee ini untuk bulan ini
//		$sqlDelete = "delete from p_person_timesheet_tmp where pid='$pid' and is_overtime='t' and periode='$periode' and periodetahun='$periodetahun'";
//		$base->db->Execute($sqlDelete);

		$ok_tmp = true;

		$jmlh_kolom = count($date_col);//echo $jmlh_kolom;
		
        $lid = $base->dbGetOne("SELECT MIN(lid) FROM p_location");
        
		// masukkin timesheetnya satu-satu
		for($i=3; $i<$jmlh_kolom; $i++)
		{
		  //$base->db->debug = true;
      $otype = $orig_otype;
		  if ($ok_tmp === false) break;
		  if ($date_col[$i] == '') break;

			$timestamp = strtotime($date_col[$i]);
			$tanggal = strftime("%d", $timestamp);
			$bulan = strftime("%m", $timestamp);
			$tahun = strftime("%Y", $timestamp);
	      
		  // bersihin dulu data timesheet buat employee ini untuk tgl ini
		  //if (($this->arr_del[$pid.":".$timestamp] == '') || (($this->arr_add[$pid.":".$timestamp] != '') && (intval(trim($col[$i])) != 0))) 
		  //{
		    $sqlDelete = "DELETE FROM p_person_timesheet_tmp WHERE pid='$pid' AND is_overtime='f' AND periode='$periode' AND tanggal=".intval($tanggal)."  AND bulan=".intval($bulan)." AND tahun=". intval($tahun)." AND otype='{$otype}'";
    	    $base->db->Execute($sqlDelete);
    	    $this->arr_del[$pid.":".$timestamp] = 'deleted';
		  //}		  
		  
			//$jmlh_tgl_ini = strtolower(trim($col[$i]));
			$jmlh_tgl_ini = trim($col[$i]);
			if (intval($jmlh_tgl_ini)==0)
			{
//			  echo "INI: {$date_col[$i]}"; 
			  continue;
			  
			}
//			echo "INI: {$date_col[$i]} (2)";
		
			//echo	"i = $i, jmlh_tgl_ini = $jmlh_tgl_ini<br>";
			if(is_numeric($jmlh_tgl_ini)){
				if($jmlh_tgl_ini >= 0){
				}else{
					$this->setError($i, "The Value For Date {$date_col[$i]} Is Not Valid. You Must Only Fill The Column With Numeric Value Bigger Than 0");
					$ok_tmp = false;
					break;
				}
			}else{
				$this->setError($i, "The Value For Date {$date_col[$i]} Is Not Valid. You Must Only Fill The Column With Numeric Value Bigger Than 0");
				//$this->setError($i, "Pengisian Data Pada Tanggal Ini Terdapat Kesalahan\\nAnda Hanya Dapat Mengisinya Dengan Nilai: \\'Yes\\', \\'Y\\', \\'Ya\\', \\'No\\', \\'N\\', \\'Tidak\\'");
				$ok_tmp = false;
				break;
			}



//			echo strtoupper($col[2]) . ':' . $otype . "<br>\n";
			// check apakah hari ini libur ato engga
			$sql_tgl = "select tanggal from p_calendar where tanggal='$tahun-$bulan-$tanggal'";
			//echo	"$sql_tgl<br>";
			$libur = $base->dbGetOne($sql_tgl);
			if($libur != "")
			{	// ada hari libur
				$jumlahwh = 0;
				$otype = 'on_holiday';
			}
			else
			{
				$jumlahwh = $base->dbGetOne("select value from p_workhours");	// ambil nilai default untuk workhournya
			}
//			echo strtoupper($col[2]) . ':' . $otype . " (2) <br>\n";
      
			$this->arr_add[$pid.":".$timestamp] = 'added';
			
      $sqlInsert = "insert into p_person_timesheet_tmp(
                    pid, bulan, is_overtime,jumlah, tahun, tanggal, periode, periodetahun, jumlahwh, otype, lid)values('$pid', '$bulan', 'f', '$jmlh_tgl_ini', '$tahun', '$tanggal', '$periode', '$periodetahun', '$jumlahwh', '$otype', $lid)";
      //echo $sqlInsert;
			$ok_tmp = $base->db->Execute($sqlInsert);
		}


		//return $ok_tmp;
		if($ok_tmp){
			return true;
		}else{
			$this->setError($i, "Terdapat Error Pada Koneksi Ke Database, Harap Lapor Ke Administrator Atau Coba Lagi, Tidak Ada Data Yang Diubah");
			return false;
		}
	}/*}}}*/
    
	function sub_act_upload_doew($base){/*{{{*/
		loadClass('bs_csvutil');
		$file = $_FILES["file"];
		$csv = new bs_csvutil();

		if($file['size'] <= 0)
		{
			die("<script language=\"JavaScript\">window.alert(\"You Must Enter A Valid File To Upload\");history.back();</script>");
		}

		$tmp = fread(fopen($file['tmp_name'], "r"), filesize($file['tmp_name']));

		$data = $csv->csvFileToArray($file["tmp_name"], ",");
		$ok = true;

		$length = count($data);//echo $length;
		$lcode = $data[2][1];	//LOCATION ID UNTUK UPLOAD LEMBARAN INI
		$periode = $data[3][1];			//PERIODE BULAN UNTUK UPLOAD LEMBARAN INI, BAKALAN DIMASUKKIN KE TIMESHHET BULAN YANG MANA
		$periodetahun = $data[4][1]; //PERIODE TAHUN UNTUK UPLOAD LEMBARAN INI

		if($lcode == ""){
			$this->setError(1, "You Must Enter The Location Code For This Upload");
			$row = 3;
			$col = 1;
			$message = $this->err_msg['msg'];
			$ok = false;
		}else{
			$lid = $base->dbGetOne("select lid from p_location where lower(lcode)=lower('$lcode')");
			if($lid == ""){
				$this->setError(1, "Cannot Found The Location Code You've Entered");
				$row = 3;
				$col = 1;
				$message = $this->err_msg['msg'];
				$ok = false;
			}else{
				$persentase = $base->dbGetOne("select bonus from p_location where lid='$lid'");
				if($persentase == ""){
					$this->setError(1, "Cannot Found The Location Code You've Entered");
					$row = 3;
					$col = 1;
					$message = $this->err_msg['msg'];
					$ok = false;
				}
			}
		}

		if($ok && ($periode == "" && !is_numeric($periode))){
			$this->setError(1, "You Must Enter The Periode For This Upload In Number");
			$row = 4;
			$col = 1;
			$message = $this->err_msg['msg'];
			$ok = false;
		}

		if($ok && ($periodetahun == "" && !is_numeric($periodetahun))){
			$this->setError(1, "You Must Enter The Year Periode For This Upload In Number");
			$row = 5;
			$col = 1;
			$message = $this->err_msg['msg'];
			$ok = false;
		}

		$base->db->BeginTrans();
		$udah_diapus = false;	// buat nandain apakah record yang lamanya udah dihapus ato belom

		if($ok){
			for($i=6; $i<$length; $i++){
				//echo	"<h1>baris ke " . ($i+1) . "</h1>";
				$date_col = $data[5];
				$ok = $this->upload_doew($base, $date_col, $data[$i], $lid, $persentase, $periode, $periodetahun);
				if(!$ok){
					$row = $i + 1;
					$col = $this->err_msg['col'];
					$message = $this->err_msg['msg'];
					break;
				}
			}
		}

		//$ok = false;
		if($ok){
			$total = $length - 6;
			$base->db->CommitTrans();
			$this->tpl = $base->getMessagePage("
					<script language=\"JavaScript\">
					window.alert(\"$total Data Has Been Successfully Saved\");
          location.replace('?mod=payroll_upload_timesheet&cmd=list_upload_timesheet');
					</script>
					");
		}else{
			$base->db->rollbackTrans();
			echo	"
				<script language=\"JavaScript\">
				window.alert(\"You've Error For The Data You've Uploaded\\n\\nRow $row, Column $col:\\n$message\\n\\nNote: No Data Has Been Changed\");
				</script>
				";
			$message .= " at Row $row, Column $col" .
				"<br>Please Correct The Mistake And Then Try To Upload Again" .
				"<br>Note: No Data Has Been Changed";
			$this->sub_list_upload_timesheet($base, "", $message);
		}
	}/*}}}*/

	function upload_doew($base, $date_col, $col, $lid, $persentase, $periode, $periodetahun){/*{{{*/
		$nik = $col[0];
		$name = $col[1];

		if($nik == ""){
			$this->setError(0, "The NIK For This Row Is Empty");
			return false;
		}

		if($name == ""){
			$this->setError(1, "The Name For This Row Is Empty");
		}

		$empid = $base->dbGetOne("select empid from emp where lower(nik)=lower('$nik')");
		if($empid == ""){
			$this->setError(0, "Cannot Found Employee With This NIK");
			return false;
		}else{
			$pid = $base->dbGetOne("select pid from emp where empid='$empid'");
			$real_name = $base->dbGetOne("select name_real from person where pid='$pid'");
			if(strcasecmp(trim($real_name), trim($name)) != 0){
				$this->setError(1, "The Name You've Entered Is Not Belong To This NIK");
				return false;
			}
		}

		// check dulu, apakah timesheet untuk person ini sudah di approved ato belom, kl udah, maka ga bisa
		//$check = $base->dbGetOne("select pid from p_person_timesheet where pid='$pid' and is_overtime='f' and periode='$periode' and periodetahun='$periodetahun'");
		$check = $base->dbGetOne("select pid from p_person_timesheet_approved where pid='$pid' and periode='$periode' and periodetahun='$periodetahun' and is_overtime='f'");
		if($check == $pid){
			$this->setError(2, "The TimeSheet Day Of Effective Work For This Employee Already Approved, Please Remove Employee with NIK: $nik, And Try To Uploading Again");
			return false;
		}

		// check juga buat p_person_salary, apabila transaksi untuk employee ini sudah di masukkan, maka tidak bisa diupload
		$check_transaksi = $base->dbGetOne("select pid from p_person_salary where pid='$pid' and bulan='$periode' and tahun='$periodetahun'");
		if($check_transaksi == $pid) {
			$this->setError(2, "The Salary For Employee with NIK: $nik, for This Month is Already Paid, You Cannot Change Any Data For This Employee");
			return false;
		}

		// bersihin dulu data timesheet buat employee ini untuk bulan ini
		//$sqlDelete = "delete from p_person_timesheet_tmp where pid='$pid' and is_overtime='f' and periode='$periode' and periodetahun='$periodetahun'";
		//$base->db->Execute($sqlDelete);

		$jmlh_kolom = count($col);
		$ok_tmp = true;
	//	echo	"jmlh kolom = $jmlh_kolom";
		// masukkin timesheetnya satu-satu
		for($i=2; $i<$jmlh_kolom; $i++){
			$jmlh_tgl_ini = strtolower(trim($col[$i]));
	//		echo "jumlah_tanggal_ini = $jmlh_tgl_ini";
			if($jmlh_tgl_ini == "y" || $jmlh_tgl_ini == "yes" || $jmlh_tgl_ini == "ya"){
				$jmlh = 1;
			}elseif($jmlh_tgl_ini == "n" || $jmlh_tgl_ini == "no" || $jmlh_tgl_ini == "tidak" || $jmlh_tgl_ini == "t"){
				$jmlh = 0;
			}else{
				$this->setError($i, "The Value For Date {$date_col[$i]} Is Not Valid. You Must Only Fill The Column With Value: 'Yes', 'Y', 'Ya', 'No', 'N', 'Tidak', 'T'");
				//$this->setError($i, "Pengisian Data Pada Tanggal Ini Terdapat Kesalahan\\nAnda Hanya Dapat Mengisinya Dengan Nilai: \\'Yes\\', \\'Y\\', \\'Ya\\', \\'No\\', \\'N\\', \\'Tidak\\'");
				//$ok_tmp = false;
        return false;
				break;
			}
			$timestamp = strtotime($date_col[$i]);
			$tanggal = strftime("%d", $timestamp);
			$bulan = strftime("%m", $timestamp);
			$tahun = strftime("%Y", $timestamp);

      // Tambahan RIO
      if($jmlh=="1"){
        $sqlCheck="SELECT jumlah FROM p_person_timesheet_tmp WHERE pid='$pid' AND is_overtime='f' AND tanggal='$tanggal' AND bulan='$bulan' AND tahun='$tahun' AND periode='$periode' AND periodetahun='$periodetahun'";
        $rsCheck=$base->dbQuery($sqlCheck);
        if($rsCheck->fields['jumlah']=="1")
        {
          //echo "ADA <br>";  // HARUSNYA ADA PESAN ERROR
          $this->setError($i, "Cannot Enter The Value For Date {$date_col[$i]}. The Data For This Date Already Exist in the Database. Please Correct the Value In The CSV File, or Erase The Data For This Date");
          //$ok_tmp = false;
          return false;
          break;
        }
        else
        {
          $sqlDelete = "DELETE FROM p_person_timesheet_tmp WHERE pid='$pid' AND is_overtime='f' AND periode='$periode' AND periodetahun='$periodetahun' AND tanggal='$tanggal' AND bulan='$bulan' AND tahun='$tahun' AND lid='$lid'";
          $base->db->Execute($sqlDelete); 
          //echo "TDK ADA <br>";
			    $sqlInsert = "
				    INSERT INTO p_person_timesheet_tmp
				    (
				    pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun, persentase, jumlahwh
				    )
				    values
				    (
				    '$pid', '$bulan', 'f', '$jmlh', '$lid', '$tahun', '$tanggal', '$periode', '$periodetahun', '$persentase', '0'
				    )
				    ";
			//echo $sqlInsert."<br>";
		    $ok_tmp = $base->db->Execute($sqlInsert);
        }
      }
		}

		//echo	"ok_tmp = $ok_tmp";
		//return $ok_tmp;
		if($ok_tmp){
			return true;
		}else{
			$this->setError($i, "Terdapat Error Pada Koneksi Ke Database, Harap Lapor Ke Administrator Atau Coba Lagi, Tidak Ada Data Yang Diubah");
			return false;
		}
	}/*}}}*/

	function setError($col, $msg){/*{{{*/
		$this->err_msg['col'] = $col + 1;
		$this->err_msg['msg'] = $msg;
	}/*}}}*/


	//	FUNCTION2 YANG UDAH GA KEPAKE
	function sub_act_upload_doew_yang_lama($base){/*{{{*/
		loadClass('bs_csvutil');

		$file = $_FILES["file"];

		if($file['size'] <= 0)
		{
			die("<script language=\"JavaScript\">window.alert(\"You Must Enter A Valid File To Upload\");history.back();</script>");
		}

		$csv = new bs_csvutil();

		$tmp = fread(fopen($file['tmp_name'], "r"), filesize($file['tmp_name']));
		if(strpos($tmp, ";")!==false){
			$delim = ";";
		}else{
			$delim = ",";
		}

		$data = $csv->csvFileToArray($file["tmp_name"], $delim);

		//print_r($data);

		$ok = true;

		$base->db->BeginTrans();

		foreach($data as $k=>$v){
			$at = $k + 1;
			if($k == 0){	// check format periode
				if(strtoupper($v[0]) != "PERIODE"){
					//echo	"PERIODE SALAH";
					$ok = false;
					break;
				}else{
					if(is_numeric(intval($v[1]))){
						$periode = trim($v[1]);
						//echo	"<br>Periode $periode";
					}else{
						//echo	"PENGISIAN BULAN SALAH";
						$err_msg = "You must enter the month values with numeric values";
						$ok = false;
						break;
					}
				}
			}elseif($k == 1){	// check format periode tahun
				if(strtoupper($v[0]) != "PERIODE TAHUN"){
					//echo	"PERIODE TAHUN SALAH";
					$ok = false;
					break;
				}else{
					if(is_numeric(intval($v[1]))){
						$periodetahun = trim($v[1]);
						//echo	"<br>Periode Tahun $periodetahun";
					}else{
						//echo	"PENGISIAN TAHUN SALAH";
						$err_msg = "You must enter the year values with numeric values";
						$ok = false;
						break;
					}
				}
			}elseif($k > 2){
				if(strtoupper($v[0]) == "NIK"){		// cari tau nik yang mau dimasukkin
					$curr_nik = trim($v[1]);
					//echo	"<br><br>Data untuk NIK $curr_nik";
				}elseif($v[0] == null){	// data sudah eof
					//echo	"EOF";
					break;
				}elseif((strtoupper($v[0] != "NIK")) && ($v[0] != "")){	// ambil data dari untuk curr_nik
					$curr_jumlah = trim($v[1]);
					$curr_lid = trim($v[0]);
					//echo	"<br>lid = $curr_lid";
					$curr_nik = trim($curr_nik);
					//echo	"<br>asdfasdfadf curr nik = '$curr_nik'";

					// ambil data dari data yang ada
					$pid = $base->dbGetOne("select pid from emp where nik='$curr_nik'");
					//echo	"<br> curr pid = $pid";
					$bulan = $periode;
					$tahun = $periodetahun;
					$is_overtime = "f";		// ini bukan overtime, tapi day of effective work, jadi is_overtime-nya == "f"
					$jumlah = $curr_jumlah;
					$lid = $base->dbGetOne("select lid from p_location where lcode='$curr_lid'");
					if($lid == ""){	// error, lid-nya ga ketemu
						$ok = false;
						//echo	"pemasukkan data terhenti di baris ke ". ($k+1) . ", kode daerah ini tidak diketemukan";
						$err_msg = "You have entered invalid Location Code at line $at";
						break;
					}
					$persentase = $base->dbGetOne("select bonus from p_location where lcode='$curr_lid'");

					// masukkin datanya ke database;
					$sql = "insert into p_person_timesheet(ptsid, pid, bulan, is_overtime, jumlah, lid, tahun, periode, periodetahun, persentase)
						values(nextval('public.p_person_timesheet_ptsid_seq'::text), '$pid', '$bulan', '$is_overtime', '$jumlah', '$lid', '$tahun', '$periode', '$periodetahun', '$persentase')
						";
					//echo	"sql= $sql";
					$base->db->Execute($sql);
				}
			}
		}
		if($ok){
			$base->db->commitTrans();
			$tpl = $base->_get_tpl("payroll_upload_timesheet_ok.html");
			$this->tpl = $tpl;
		}else{
			$base->db->rollbackTrans();
			$overtime_message = "";
			$doew_message = "There is error while reading the CSV file, error: " .
				$err_msg . " in the CSV File, Please correct the Data and try again";
			echo	'<script language=JavaScript>document.location="?mod=payroll_upload_timesheet&cmd=list_upload_timesheet&doew_message='.$doew_message.'";</script>';

		}
	}/*}}}*/

	function sub_act_upload_overtime_yang_lama($base){/*{{{*/
		loadClass('bs_csvutil');

		$file = $_FILES["file"];

		if($file['size'] <= 0)
		{
			die("<script language=\"JavaScript\">window.alert(\"You Must Enter A Valid File To Upload\");history.back();</script>");
		}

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

		foreach($data as $k=>$v){
			if($k == 3){
				$nik = trim($v[1]);
				echo	"NIK : $nik";
				$empid = $base->dbGetOne("select empid from emp where nik='$nik'");
				$pid = $base->dbGetOne("select pid from emp where empid='$empid'");
				$lid_default = $base->dbGetOne("select lid from emp where empid='$empid'");
			}elseif($k >= 7){
				if($v[0] != ""){
					echo	"tanggal : " . date("j", strtotime($v[0])) . " - " . date("n", strtotime($v[0])) . " - " . date("Y", strtotime($v[0])) . "\n";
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
					$tot = 0;
					for($i = 3; $i <= 6; $i++){
						$tot += $v[$i];
					}
					/*	echo	"nilai hari ini = " . $tot . "\n\n";
							echo	"pid = $pid\n";
							echo	"lid = $lid_default\n";
							echo	"tahun = $tahun\n";
							echo	"bulan = $bulan\n";
							echo	"tanggal = $tanggal\n";
							echo	"periode = $periode\n";
							echo	"periodetahun = $periodetahun\n";*/

					// masukkin datanya ke dalem database
					$sql = "insert into p_person_timesheet(ptsid, pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun)
						values(nextval('public.p_person_timesheet_ptsid_seq'::text), '$pid', '$bulan', 't', '$tot', '$lid_default', '$tahun', '$tanggal', '$periode', '$periodetahun')";
					$base->db->Execute($sql);
					//die($sql);
				}
			}
		}

		$tpl = $base->_get_tpl("payroll_upload_timesheet_ok.html");
		$this->tpl = $tpl;
	}/*}}}*/

}
?>
