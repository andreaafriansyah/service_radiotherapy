<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class timesheet extends Payroll {
	var $tpl = "";
	var $modname = "timesheet";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function timesheet(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("timesheet: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("timesheet: no submenu '$submenu' function");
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
		else return $this->sub_list_timesheet_person($base);
	}/*}}}*/

	/*	function sub_list_timesheet_person
	*		buat nampilin list timesheet person
	*/
	function sub_list_timesheet_person($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_list_person_timesheet.html");

		$did = $this->get_var("prevdid");
		$etid = $this->get_var("prevetid");
		$lid = $this->get_var("prevlid");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");

		$sql_department = "select name_short, did from department";
		$rs_department = $base->db->Execute($sql_department);

		$sql_type = "select typename, etid from emp_type";
		$rs_type = $base->db->Execute($sql_type);

		$sql_location = "select lname, lid from location";
		$rs_location = $base->db->Execute($sql_location);

		$sql_emp = "select pid from emp where";
		$counter = 0;
		if($did != ""){
			$sql_emp = $sql_emp." did='".$did."'";
			$counter++;
			$sql_tmp = "select name_short from department where did='".$did."'";
			$rs_did_tmp = $base->db->Execute($sql_tmp);
		}
		if($etid != ""){
			if($counter > 0){
				$sql_emp = $sql_emp." and etid='".$etid."'";
			}else{
				$sql_emp = $sql_emp." etid='".$etid."'";
			}
			$counter++;

			$sql_tmp = "select typename from emp_type where etid='".$etid."'";
			$rs_etid_tmp = $base->db->Execute($sql_tmp);
		}
		if($lid != ""){
			if($counter == 0){
				$sql_emp = $sql_emp." lid='".$lid."'";
			}else{
				$sql_emp = $sql_emp." and lid='".$lid."'";
			}
			$counter++;


			$sql_tmp = "select lname from location where lid='".$lid."'";
			$rs_lid_tmp = $base->db->Execute($sql_tmp);
		}

		$d = new DateParse();

		if($bulan == ""){
			$bulan = Date("n");
		}
		if($tahun == ""){
			$tahun = Date("Y");
		}
		
		for($i = 1; $i <= 12; $i++){
			$i==$bulan?$selected="selected":$selected="";
			$bulan_menuitem .= "<option value='$i' $selected>".$d->monthname[$i]."</option>";
		}

		$tpl->Assign(array(
			'NIK'									=> $base->getLang('NIK'),
			'NAME'								=> $base->getLang('Name'),
			'STATUS'							=> $base->getLang('Status'),
			'STARTDATE'						=> $base->getLang('Birth Date'),
			'BASESALARY'					=> $base->getLang('Base Salary'),
			'POSITION'						=> $base->getLang('Position'),
			'DEPARTMENT_MENUITEM'	=> $rs_department->GetMenu('did', $rs_did_tmp->fields[0], true, false, 0, " class='textbox'"),
			'TYPE_MENUITEM'				=> $rs_type->GetMenu('etid', $rs_etid_tmp->fields[0], true, false, 0, " class='textbox'"),
			'LOCATION_MENUITEM'		=> $rs_location->GetMenu('lid', $rs_lid_tmp->fields[0], true, false, 0, " class='textbox'"),
			'BULAN_MENUITEM'			=> $bulan_menuitem,
			'TAHUN_MENUITEM'			=> $d->get_combo_option_year($tahun, $tahun-10, $tahun+10),

			'HALAMANMANA'					=> $base->getLang('empl')
		));

		$tpl->Assign(array(
			'TITLE1'	=> $base->getLang('List Timesheet Employee')
		));
		
//		$sql = "select pid, name_real, addr_str, birth_place, date_birth from person";
		if($counter == 0){
			$sql = "select pid, name_real from person order by pid";
		}else if($counter > 0){
			$sql = "select pid, name_real from person where pid IN (" . $sql_emp . ") order by pid";
		}

		$rs=$base->dbquery($sql);

		$p = new TeraNavbar($base);
		$p -> build_geturl();
		$rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
		$links = $p->getlinks("all", "on");
		$l = "";

		$rss = $base->db->Execute($sql);
		$count_row	= $rss->RecordCount();

		if($count_row > $base->kcfg['maxnum'])
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}
		
		$d = new DateParse();

		$tpl->defineDynamicBlock('row');

		if ($rs->EOF)
		{
			$tpl->assign('row','');
			/*
			$tpl->assign(array(
				'PID'				=> $base->getLang(''),
				'VNIK'			=> $base->getLang(''),
				'VNAME'			=> $base->getLang('<i>Tidak ada record</i>'),
				'WARNA'			=> $base->getLang(''),
				'DISABLED'	=> $base->getLang('DISABLED')
			));
			*/
		}else{
			while(!$rs->EOF){
				$pid = $rs->fields['pid'];
				// check person_salary
				//$sql_timesheet = "select * from person_timesheet where pid='".$rs->fields[0]."' and bulan=$bulan and tahun=$tahun";	
				$sql_salary = "select * from person_salary where pid='".$rs->fields['pid']."' and bulan='$bulan' and tahun='$tahun'";
				$rs_salary = $base->db->Execute($sql_salary);
				
				if($rs_salary->RecordCount() == 0){
					// check, person_timesheet
					$sql_timesheet ="select * from person_timesheet where pid='$pid' and periode=$bulan and periodetahun=$tahun";
					$rs_timesheet = $base->db->Execute($sql_timesheet);
				
					if($rs_timesheet->RecordCount() > 0){		// timesheet person ini udah ada
						$warna = " bgcolor='#EAF6FC'";
						if($rs_salary->RecordCount() > 0){	// kalo salary orang ini udah dicetak, maka gak bisa lagih diedit
							$disabled = " DISABLED";
							$overtime_disabled = "DISABLED";
							$edit = "bukanedit";
						}else{
							$disabled = "";
							$overtime_disabled = "";
							$edit = "edit";
						}
					}else{																	// kalo timesheet belom ada, dia bisa nambahin timesheetnya
						$warna = "";
						$disabled = "";
						$overtime_disabled = "";
						$edit = "bukanedit";
					}
				}else{
					$warna = " bgcolor='#EAF6ec'";
					$disabled = "DISABLED";
					$overtime_disabled = "DISABLED";
					$edit = "bukanedit";
				}
				// check tipe employeenya.
				/*$emp_tipe = $base->dbGetOne("select etid from emp where pid='".$rs->fields['pid']."'");
				if($emp_tipe != '1'){		// bukan agency
					$overtime_disabled = "DISABLED";
				}*/
				// check tipe employeenya, jikalau person ini mendapatkan overtime maka tombolnya jangan didisabled,
				// overtime, kopid=='8'
				if($base->dbGetOne("select pid from person_komponen where pid='$pid' and kopid='8'")){
					$overtime_disabled = $overtime_disabled;
				}else{
					$overtime_disabled = "DISABLED";
				}
				$tpl->assignDynamic("row", array(
					'PID'			=> $rs->fields['pid'],
					'VNIK'		=> $base->dbGetOne("select nik from emp where pid='$pid'"),
					'VNAME'		=> ucwords($rs->fields['name_real']),
					/*
					'VALAMAT'	=> $rs->fields[2],
					'VBPLACE'	=> $rs->fields[3],
					'VBIRTH'	=> $d->isodate2date($rs->fields[4]),
					*/
					'VBULAN'						=> $bulan,
					'VTAHUN'						=> $tahun,
					'WARNA'							=> $warna,
					'DISABLED'					=> $disabled,
					'OVERTIME_DISABLED'	=> $overtime_disabled,
					'VEDIT'							=> $edit
				));
				$tpl->parseConcatDynamic('row');
				$rs->MoveNext();
			}
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*
	*	function sub_detail_timesheet_person
	*	buat nampilin halaman yang berisi detail timesheet dari seorang person
	*/
	function sub_detail_timesheet_person($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_view_timesheet_person.html");
		
		$pid = $this->get_var("pid");
		$name = $this->get_var("name");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		
		$date = new DateParse();
		
		if($tahun == ""){
			$d = date("Y");
		}
		else{
			$d = $tahun;
		}

		for($i = 1; $i <= 12; $i++){
			$i==$bulan ? $selected="selected":$selected="";
			$bulan_menuitem .= "<option value='$i' $selected>".$date->monthname[$i]."</option>";
		}
	
		$tpl->Assign(array(
			'VNIK'	=> $base->getLang($pid),
			'VNAMA'	=> $base->getLang($name),
			
			'NIK'			=> $base->getLang("NIK"),
			'NAMA'		=> $base->getLang("Nama"),
			'BULAN'		=> $base->getLang("Periode"),
			'TAHUN'		=> $base->getLang("Tahun"),
			'LOKASI'	=> $base->getLang("Lokasi"),
			'DURASI'	=> $base->getLang("Durasi"),
			'STATUS'	=> $base->getLang("Status"),
			'TANGGAL'	=> $base->getLang('Tanggal'),
			'LIBUR'		=> $base->getLang('Libur'),
			
			'VTAHUN'				=> $base->getLang($d),
			'BULAN_MENUITEM'=> $bulan_menuitem
		));
		
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('row2');
		
		// kalo bulan sama tahunnya enggak kosong, maka ambil dari database
		if((($bulan != "") && ($tahun != ""))){
			//$sql_timesheet = "select * from person_timesheet where pid = '$pid' and tahun = '$tahun' and bulan >= '" . ($bulan - 1) . "' and bulan <= '$bulan' and tanggal > 16 and tanggal < 15";
			$sql_timesheet = "select * from person_timesheet where pid='$pid' and periode='".$this->get_var('bulan')."' and periodetahun='".$this->get_var('tahun')."'";
			$rs_timesheet = $base->dbquery($sql_timesheet);

			if($rs_timesheet->EOF){
				$tpl->defineDynamicBlock('row0');
				$tpl->defineDynamicBlock('row1');
				$tpl->assign('row0', '');
				$tpl->assign('row1', '');
				
				$tpl->Assign(array(
							'VSTATUSDATA'	=> $base->getLang("<i>Tidak Ada Record Untuk periode " . $date->monthname[$bulan] . " $tahun</i>")
				));
			}
			else{
				$overtime_counter = 0;
				$nonovertime_counter = 0;
				while(!$rs_timesheet->EOF){
					$overtime = $rs_timesheet->fields['is_overtime'];
					$durasi = $rs_timesheet->fields['jumlah'];
					$lid = $rs_timesheet->fields['lid'];
					$tanggal = $rs_timesheet->fields['tanggal'];
					$bulan = $rs_timesheet->fields['bulan'];
					$tahun = $rs_timesheet->fields['tahun'];
					
					// PISAHIN INFORMASI YANG MAU DITAMPILIN, SESUAI DENGAN TYPE EMPLOYEENYA
					$sql_emp_type = "select job_type_nr from emp where pid='$pid'";
					$rs_emp_type = $base->db->Execute($sql_emp_type);

					if(($rs_emp_type->fields['job_type_nr'] == "3") || ($rs_emp_type->fields['job_type_nr'] == "2")){			// TEMPORARY && LONG TERM
						$overtime = "REGULER";
						$satuan = " hari";
						$nonovertime_counter++;
					}else{																				//	AGENCY PERSON
						// set dulu overtime atau bukan
						if($overtime == "t"){
							$overtime = "OVERTIME";
							$satuan = " jam";
							$overtime_counter++;
						}
						else{
							$overtime = "REGULER";
							$satuan = " hari";
							$nonovertime_counter++;
						}
					}

					// ambil data tanggal, apakah libur atau bukan
					if($tanggal == ""){
						$tanggal = "Periode " . $bulan . "-" . $tahun;
						$libur = "TIDAK";
					}else{
						$tanggal = $tanggal . "-" . $bulan . "-" . $tahun;
						$sql_libur = "select * from calendar where tanggal='$tanggal'";
						$rs_libur = $base->db->Execute($sql_libur);
						$libur = $rs_libur->EOF ? "TIDAK":"YA";
					}					

					$sql_location = "select lname from location where lid = '$lid'";
					$rs_location = $base->dbquery($sql_location);
					$d = new dateparse();
					if($overtime == "REGULER"){
						$tpl->assignDynamic("row", array(
							'VLOKASI'	=> $rs_location->fields[0],
							'VDURASI'	=> $durasi . $satuan,
							'VSTATUS'	=> $overtime,
							'VTANGGAL'=> $rs_timesheet->fields['tanggal'] . " " . $d->monthname[$rs_timesheet->fields['bulan']] . " " . $rs_timesheet->fields['tahun'],//$tanggal,
							'VLIBUR'	=> $base->getLang('-')
						));
						$tpl->parseConcatDynamic('row');
					}else{
						$tpl->assignDynamic("row2", array(
							'VLOKASI'	=> $rs_location->fields[0],
							'VDURASI'	=> $durasi . $satuan,
							'VSTATUS'	=> $overtime,
							'VTANGGAL'=> $rs_timesheet->fields['tanggal'] . " " . $d->monthname[$rs_timesheet->fields['bulan']] . " " . $rs_timesheet->fields['tahun'],//$tanggal,
							'VLIBUR'	=> $libur
						));
						$tpl->parseConcatDynamic('row2');
					}
	
					$tpl->Assign(array(
							'VSTATUSDATA'	=> $base->getLang("")
					));
					$rs_timesheet->MoveNext();
				}
				if($overtime_counter == 0){
					$tpl->defineDynamicBlock('row1');
					$tpl->assign('row1', '');
				}else if($nonovertime_counter == 0){
					$tpl->defineDynamicBlock('row0');
					$tpl->assign('row0', '');
				}
			}
		}
		else{
			$tpl->assignDynamic("row", array(
				'VLOKASI'	=> $base->getLang("<i>Tidak Ada Record untuk periode $bulan-$tahun</i>"),
				'VDURASI'	=> $base->getLang("-"),
				'VSTATUS'	=> $base->getLang("-"),
				'VTANGGAL'=> $base->getLang("-"),
				'VLIBUR'	=> $base->getLang("-")
			));
			$tpl->parseConcatDynamic('row');
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_add_timesheet_overtime($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_inputtimesheet_overtime.html");
		$pid = $this->get_var("pid");
		$etid = $base->dbGetOne("select etid from emp where pid='$pid'");
		$lid_default = $base->dbGetOne("select lid from emp where pid='$pid'");

		$periode = $this->get_var("periode");
		$periodetahun = $this->get_var("periodetahun");
		$bulan = $this->get_var("bln");
		$tahun = $this->get_var("thn");

		$d = new Dateparse();

		// generate tanggal buat pilihan tanggal
		$tanggal_menuitem = "<select name=tgl class='textbox'>";
		// dapetin tanggal akhir dari bulan x-1
		$tanggalakhir = strftime("%d", mktime(0, 0, 0, $this->get_var('bln'), 0, $this->get_var('thn')));
		$bulan--;
		if($bulan==0){
			$tmp = $tahun-1;
			$bulan=12;
		}else{
			$tmp = $tahun;
		}
		for($i = 16; $i <= $tanggalakhir; $i++){
			$i == $this->get_var('tgl') ? $selected="selected":$selected="";
			$tanggal_menuitem .= "<option value='$i' $selected>$i " . $d->monthname[$bulan] . " $tmp</option>";
		}
		$bulan++;
		$bulan>12?$bulan=1:false;
		for($i = 1; $i < 16; $i++){
			$i == $this->get_var('tgl') ? $selected="selected":$selected="";
			$tanggal_menuitem .= "<option value='$i' $selected>$i " . $d->monthname[$bulan] . " $tahun</option>";
		}
		$tanggal_menuitem .= "</select>";
	//	echo $tanggal_menuitem;
		// location menu item
		$sql="SELECT lname,lid FROM location";
		$rs  = $base->dbquery($sql);
		
		if($lid == ""){
			$lid_lname = $base->dbGetOne("select lname from location where lid='$lid_default'");
		}else{
			$lid_lname = $base->dbGetOne("select lname from location where lid='$lid'");
		}		
		
		$tpl->assign(array(
		      'TITLE'   => $base->getLang('Form Input TimeSheet For Over Time'),
					'TITLE1'  => $base->getLang('List Time Sheet'),
					'NAMA'		=> $base->getLang('Name'),
					'EMPTYPE'	=> $base->getLang('Employee Type'),
					'TANGGAL'	=> $base->getLang('Date'),
					'PERIODE'	=> $base->getLang('Periode'),
					'TAHUN'		=> $base->getLang('Year Periode'),
					'LOKASI'	=> $base->getLang('Location'),
					'DURASI'	=> $base->getLang('Duration'),
					
					'PID'		=> $pid,
					'VNAMA'		=> ucwords($base->dbGetOne("select (name_real||' '||name_marga ) from person where pid='$pid'")),
					'VEMPTYPE'=> $base->dbGetOne("select typename from emp_type where etid='$etid'"),
					'VBULAN'	=> $periode,
					'VBULAN2'	=> $d->monthname[$periode],
					'VPERIODE'=> $periode,
					'VPERIODETAHUN'=> $periodetahun,
					'VTAHUN'	=> $periodetahun,
					'VSATUAN'	=> "Hours",
					
					'LOKASI_M'			=> $rs->getMenu('lid',$lid_lname,false,false,0,'class="textbox"'),
					'TANGGAL_MENUITEM'=> $tanggal_menuitem,
					
					'HALAMANMANA'				=> $this->get_var('halamanmana'),
					'DID'								=> $this->get_var('prevdid'),
					'ETID'							=> $this->get_var('prevetid'),
					'LID'								=> $this->get_var('prevlid')
			));
	
		// buat pertamakali, ambil data dari tabel person_timesheet, terus taro di dlm session
		if($this->get_var("ins") == ""){
			// ambil data overtime dari tabel timesheet
			$sql_overtime = "select * from person_timesheet where pid='$pid' and is_overtime='t' and periode='$periode' and periodetahun='$periodetahun'";
			$rs_overtime = $base->db->Execute($sql_overtime);

			$_SESSION['overtime'] = array();

			while(!$rs_overtime->EOF){
				$arr = array();
				$arr['bulan']	= $rs_overtime->fields['bulan'];
				$arr['jumlah']= intval($rs_overtime->fields['jumlah']);
				$arr['lid']		= $rs_overtime->fields['lid'];
				$arr['tahun']	= $rs_overtime->fields['tahun'];
				$arr['tanggal']= $rs_overtime->fields['tanggal'];

				$_SESSION['overtime'][] = $arr;

				$rs_overtime->moveNext();
			}
		}elseif($this->get_var("ins") == "Insert To List"){
			$arr = array();
			$tmp = $this->get_var("tgl");
			if($tmp >= 16){
				$tmp_bln = $bulan - 1;
				$tmp_thn = $tahun;
				if($tmp_bln <= 0){
					$tmp_bln = 12;
					$tmp_thn = $tahun-1;
				}
			}elseif($tmp <= 15){
				$tmp_bln = $bulan;
				$tmp_thn = $tahun;  //asalnya $bmp_thn aku betulin jadi $tmp_thn pengaruh engak TO?//
			}

			
			$arr['tanggal'] = $tmp;
			$arr['bulan'] = $tmp_bln;
			$arr['tahun'] = $tmp_thn;
			$arr['periode'] = $periode;
			$arr['periodetahun'] = $periodetahun;
			$arr['jumlah'] = intval($this->get_var("durasi"));
			$arr['lid'] = $this->get_var("lid");
      
			$found = false;
	    
		  foreach ($_SESSION['overtime'] as $k=>$v)
		  {
				if (($v['lid'] == $arr['lid']) && ($v['tanggal'] == $arr['tanggal']))
				{
					$found = true;
					$_SESSION['overtime'][$k]['jumlah'] += $arr['jumlah'];
					break;
				}
			}
				
			if (!$found)
			{
				//insert to sesion

         
				
				$_SESSION['overtime'][] = $arr;
			}
		}elseif($this->get_var("ins") == "remove"){
			$num = $this->get_var("num");
			$_SESSION['overtime'][$num] = "";
			unset($_SESSION['overtime'][$num]);
		}
		
/*		echo	"nih";
		print_r($_SESSION['overtime']);*/

		 

		if($_SESSION['overtime'] == ""){
			$tpl->defineDynamicBlock("row1");
			$tpl->assign("row1", "");
		}else{
			if(count($_SESSION['overtime']) > 0){
				$tpl->assign(array(
							'TANGGAL1'=> 'Date',
							'LOKASI1'	=> 'Location',
							'DURASI1'	=> 'Duration',
							'LIBUR'		=> 'Holiday',
				));
				$tpl->defineDynamicBlock("row2");
				
				foreach($_SESSION['overtime'] as $k=>$v){
					$tanggal = $v['tahun'] . "/" . $v['bulan'] . "/" . $v['tanggal'];
					if($base->dbGetOne("select tanggal from calendar where tanggal='$tanggal'")!=""){
						$libur = "Yes";
					}else{
						$libur = "No";
					}
					$tpl->assignDynamic("row2", array(
								'VTANGGAL'	=> $v['tanggal'] . " " . $d->monthname[$v['bulan']] . " " . $v['tahun'],
								'VLOKASI'		=> $base->dbGetOne("select lname from location where lid='" . $v['lid'] . "'"),
								'VDURASI'		=> $v['jumlah'] . " Hours",
								'VLIBUR'		=> $libur,
								'VNUM'			=> $k
					));
          echo $v['jumlah'];
					
					
					$tpl->parseConcatDynamic("row2");
				}
			}else{
				$tpl->defineDynamicBlock("row1");
				$tpl->assign("row1", "<center><i>No Data for this periode</i></center>");
			}
		}

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_add_timesheet_overtime($base){/*{{{*/
		$pid = $this->get_var("pid");
		$periode = $this->get_var("periode");
		$bulan = $periode;
		$periodetahun = $this->get_var("periodetahun");
		$tahun = $periodetahun;
		$did = $this->get_var('prevdid');
		$etid = $this->get_var('prevetid');
		$lid = $this->get_var('prevlid');
		

		if(is_array($_SESSION['overtime'])){
			// delete semua record yang lama
			$sql_delete = "delete from person_timesheet where pid='$pid' and periode='$periode' and periodetahun='$periodetahun' and is_overtime='t'";
			$base->db->Execute($sql_delete);

			foreach($_SESSION['overtime'] as $k=>$v){
				$persentase = $base->dbGetOne("select bonus from location where lid='". $v['lid'] ."'");
				$sql_insert = "insert into person_timesheet(ptsid, pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun, persentase) values 
											(nextval('public.person_timesheet_ptsid_seq'::text), '$pid', 
											 '".$v['bulan']."', 't', 
											 '".$v['jumlah']."', 
											 '".$v['lid']."', 
											 '".$v['tahun']."',
											 '".$v['tanggal']."',
											 '".$periode."',
											 '".$periodetahun."',
											 '".$persentase."'
											 )";
				$base->db->Execute($sql_insert);
			}
			
				/*if($this->get_var('halamanmana') == 'trans'){
	        $tpl = $base->getMessagePage($base->getLang('Proses sukses.').'<SCRIPT 	LANGUAGE="JavaScript">window.close();window.opener.location.replace("?mod=payroll_transaksi&cmd=view_flow&pid='.$pid.'&bulan='.$bulan.'&tahun='.$tahun.'");</script>');
				}else if($this->get_var('halamanmana') == 'empl'){*/
	        /*$tpl = $base->getMessagePage($base->getLang('Proses sukses.').'<SCRIPT 	LANGUAGE="JavaScript">window.close();window.opener.location.replace("?mod=payroll_timesheet&cmd=list_timesheet_person&pid='.$pid.'&bulan='.$bulan.'&tahun='.$tahun.'&prevdid='.$did.'&prevetid='.$etid.'&prevlid='.$lid.'");</script>');*/
					$tpl = $base->getMessagePage($base->getLang('Proses sukses.').'<SCRIPT 	LANGUAGE="JavaScript">window.close();window.opener.location.reload();</script>');
				//}
					$this->tpl = $tpl;
		}
	}/*}}}*/
}
?>
