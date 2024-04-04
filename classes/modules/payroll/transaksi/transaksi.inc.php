<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('akun');

class transaksi extends Payroll {
	var $tpl = "";
	var $modname = "transaksi";
	var $page_msg = "";

	//parameter 'base' is a caller class that extends base class
	function transaksi(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("transaksi: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("transaksi: no submenu '$submenu' function");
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
		else return $this->sub_search_employee($base);
	}/*}}}*/

	function sub_search_employee($base){/* {{{ */
    //$base->db->debug = true;
		//$base->sub_list_employee($base);
		$d = new DateParse;
		$tpl = $base->_get_tpl("payroll_search_employee.html");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");

		if($bulan == ""){
			$bulan = Date("m");
		}
		if($tahun == ""){
			$tahun = Date("Y");
		}

		$sql_department = "select name_short, did from p_department";
		$rs_department = $base->db->Execute($sql_department);

		$sql_type = "select typename, etid from p_emp_type";
		$rs_type = $base->db->Execute($sql_type);

		$sql_location = "select lname, lid from p_location";
		$rs_location = $base->db->Execute($sql_location);		


		$tpl->Assign(array(
					'ERR'			=> $err,
					'NAMA'		=> $base->getLang('Name'),
					'VFINDNAMA'=> $this->get_var("nama"),
					'VFINDNIK'=> $this->get_var("nik"),
					'NIK'			=> $base->getLang('NIK'),
					'FIND'		=> 'Search',
					//			'FINDSORT'		=> $base->getLang('Submit'),
					'TITLE'		=> $base->getLang('Search'),
					//			'TITLESORT'		=> $base->getLang('Sort'),
					'TITLE1'	=> $base->getLang('List Transactions Employee'),
					'BULAN'		=> $base->getLang('Month'),
					'TAHUN'		=> $base->getLang('Year'),
					'MONTH_MENUITEM' => $d->get_combo_option_month_long($bulan),
					'YEAR_MENUITEM'	 => $d->get_combo_option_year($tahun, $tahun-10, $tahun + 10),

					'DEPARTMENT_MENUITEM'	=> $rs_department->getMenu('did', $rs_did_tmp->fields[0], true, false, 0, " class='textbox'"),
					'TYPE_MENUITEM'				=> $rs_type->GetMenu('etid', $rs_etid_tmp->fields[0], true, false, 0, " class='textbox'"),
					'LOCATION_MENUITEM'		=> $rs_location->GetMenu('lid', $rs_lid_tmp->fields[0], true, false, 0, " class='textbox'"),


					'VBULAN'	=> intval($bulan),
					'VTAHUN'	=> intval($tahun),
					));
					$this->tpl = $tpl;
	}/* }}} */

	function sub_sort_transaksi($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_list_transaksi2.html");
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_list_employee_old($base){/*{{{*/
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$did = $this->get_var("did");
		$etid = $this->get_var("etid");
		$lid = $this->get_var("lid");
		$aksi = $this->get_var("aksi");
		//		$did = "17";

		$tpl = $base->_get_tpl("payroll_list_employee.html");
		$d = new DateParse;

		$sql_department = "select name_short, did from p_department";
		$rs_department = $base->db->Execute($sql_department);

		$sql_type = "select typename, etid from p_emp_type";
		$rs_type = $base->db->Execute($sql_type);

		$sql_location = "select lname, lid from p_location";
		$rs_location = $base->db->Execute($sql_location);

		$sql_emp = "select pid from emp where";
		$counter = 0;
		if($did != ""){
			$sql_emp = $sql_emp." did='".$did."'";
			$counter++;
			$sql_tmp = "select name_short from p_department where did='".$did."'";
			$rs_did_tmp = $base->db->Execute($sql_tmp);
		}
		if($etid != ""){
			if($counter > 0){
				$sql_emp = $sql_emp." and etid='".$etid."'";
			}else{
				$sql_emp = $sql_emp." etid='".$etid."'";
			}
			$counter++;

			$sql_tmp = "select typename from p_emp_type where etid='".$etid."'";
			$rs_etid_tmp = $base->db->Execute($sql_tmp);
		}
		if($lid != ""){
			if($counter == 0){
				$sql_emp = $sql_emp." lid='".$lid."'";
			}else{
				$sql_emp = $sql_emp." and lid='".$lid."'";
			}
			$counter++;

			$sql_tmp = "select lname from p_location where lid='".$lid."'";
			$rs_lid_tmp = $base->db->Execute($sql_tmp);
		}


		$tpl->defineDynamicBlock('row');

		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");

		if($bulan == ""){
			$bulan = Date("m");
		}
		if($tahun == ""){
			$tahun = Date("Y");
		}

		$tpl->Assign(array(
					'ERR'			=> $err,
					'NAMA'		=> $base->getLang('Name'),
					'VFINDNAMA'=> $this->get_var("nama"),
					'VFINDNIK'=> $this->get_var("nik"),
					'NIK'			=> $base->getLang('NIK'),
					'FIND'		=> $base->getLang('Find'),
					'FINDSORT'		=> $base->getLang('Submit'),
					'TITLE'		=> $base->getLang('Search'),
					'TITLESORT'		=> $base->getLang('Sort'),
					'TITLE1'	=> $base->getLang('List Transactions Employee'),
					'BULAN'		=> $base->getLang('Month'),
					'TAHUN'		=> $base->getLang('Year'),
					'MONTH_MENUITEM' => $d->get_combo_option_month_long($bulan),
					'YEAR_MENUITEM'	 => $d->get_combo_option_year($tahun, $tahun-10, $tahun + 10),

					'VNIK2'					=> $this->get_var("nik"),
					'VNAMA'					=> $this->get_var("nama"),
					'VDID'					=> $did,
					'VLID'					=> $lid,
					'VETID'					=> $etid,
					'VAKSI'					=> $aksi,

					'VBULAN'	=> intval($bulan),
					'VTAHUN'	=> intval($tahun),
					));
					//@intval($this->Q['pid']); 
					$pid = strtolower($this->get_var('nik'));
					$nama=strtolower($this->get_var('nama'));
					//		$pid = strtolower($this->get_var('nik'));

					if($aksi=="a"){
						$sql="select * from person ";
						if($pid!=''){
							$sql.="WHERE pid in (select pid from emp where (LOWER(nik) LIKE '%%$pid%%'))";
						}else{
							$sql.="where (LOWER(name_real) LIKE '%%{$nama}%%' OR LOWER(name_family) LIKE '%%{$nama}%%' 
								OR LOWER(name_marga) LIKE '%%{$nama}%%')";	
						}
					}else if($aksi=="b"){
						if($counter == 0){
							//			$sql_o = "select pid from p_person_komponen";
							$sql = "select * from person";
							//			where	pid IN (" . $sql_o . ")";
						}else if($counter > 0){
							$sql_o = "select pid from p_person_komponen where pid IN (" . $sql_emp . ")";
							$sql = "select * from person where pid IN (" . $sql_o . ")";
						}
					}else{
						$sql = "select * from person";
					}

					$sql .= " order by pid";

					$rss				= $base->db->Execute($sql);
					$count_row	= $rss->RecordCount();//die($sql);

					$p = new TeraNavbar($base);
					$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
					$l= "";
					$links = $p->getlinks("all","on");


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
					$i = 0;	
					$counter = 0;
					if(!$rs->EOF){
						while (!$rs->EOF){
							$pid = $rs->fields['pid'];
							// check dulu, apakah employee udah pensiun ato belom
							if($base->dbGetOne("select date_exit from emp where pid='$pid'")!=""){
								$rs->moveNext();
								continue;
								//$rs->MoveNext();
								//$pid = $rs->fields['pid'];
							}

							// saring employee, apabila belom masuk pada bulan ini, maka ga usah ditampilkan
							$tglmasuk = $base->dbGetOne("select date_join from emp where pid='$pid'");
							$akun = new akun();
							if(!$akun->get_total_bulan_kerja_emp($base, $pid, $bulan, $tahun) > 0){	// employee ini belom masuk sebelum bulan&tahun ini
								$rs->moveNext();
								continue;
								//$rs->moveNext();
								//$pid = $rs->fields['pid'];
							}

							// check dulu employee ini, apakah tipenya temporary ato bukan
							// jika temporary, kalau timesheetnya == 0, berarti tidak usah ditampilkan di halaman ini
							$fungsi_leavepayment = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='9'");
							if($fungsi_leavepayment == '1') {
								if($akun->get_doew_bulan_ini($base, $pid, $bulan, $tahun) <= 0) {	// maka employee ini tidak kerja bulan ini, tidak usah ditampilkan
									$rs->moveNext();
									continue;
								}
							}

							// check apakah employee ini sudah punya salary di bulan ini ato bulan berikutnya, kalo udah disable ajah
							$x = $base->dbGetOne("select totalgaji from p_person_salary where pid='$pid' and bulan>='$bulan' and tahun>='$tahun'");
							if($x != ""){	// record udah ada
								$checked = "checked";
								$disabled = "DISABLED";
								$disabled_chk = "DISABLED";
								$color = "ECEFF4";								
								/*	 $color = "DDDDDD"; */
							}else{					// recordnya belom ada
								if($_SESSION['userdata']->is_admin == 's' || $_SESSION['userdata']->is_admin == 't')
								{
									$checked = "";
									$disabled = "";
									$disabled_chk = "";
									$color = "#F5F5F5";
								}
								else
								{
									$checked = "";
									$disabled = "";
									$disabled_chk = "DISABLED";
									$color = "#F5F5F5";
								}
							}

							/*$emp_type = $base->dbGetOne("select etid from emp where pid='$pid'");
								if($emp_type == "1"){
								$overtime_disabled = $disabled;
								}else{		// selain Agency Personnel, yang lainnya tidak punya overtime
								$overtime_disabled = "disabled";
								}*/
							// cari tahu, apakah employee ini dapet overtime ato engga
							$dapet_overtime = $base->dbGetOne("select pid from p_person_komponen where pid='$pid' and kopid='8'");
							if($dapet_overtime){	// dapet
								$overtime_disabled = $disabled;
							}else{	// ga dapet
								$overtime_disabled = "disabled";
							}

							// check, apakah person ini sudah diaccrued ato belom, jikalau belom, maka checkboxnya di disabled
							$approved = $base->dbGetOne("select count(pid) from p_person_timesheet_approved where pid='{$rs->fields['pid']}' and is_overtime=false and periode='$bulan' and periodetahun='$tahun' and approved='t'");
							if($approved <= 0){
								$disabled_chk = "disabled";								
							}

							// buat nge-block tipe agency, supaya kalo mau transaksi, harus 2-2nya udah di approve (overtime & doew)
							if($dapet_overtime) {
								// check, apabila dapet overtime
								$approved_overtime = $base->dbGetOne("select count(pid) from p_person_timesheet_approved where pid='{$rs->fields['pid']}' and is_overtime=true and periode='$bulan' and periodetahun='$tahun' and approved='t'");
								if($approved_overtime <= 0) {
									$disabled_chk = "disabled";
								}
							}

							$tpl->assignDynamic('row', array(
										'INDEX'			=> $i,
										'VNIK'			=> $base->dbGetOne("select nik from emp where pid='" . $rs->fields['pid'] . "'"),
										'PID'				=> $pid,
										'NAME_REAL' => ucwords($rs->fields['name_real']),
										'NAME_MARGA'=> ucwords($rs->fields['name_marga']),
										'DISABLED'	=> $disabled,
										'DISABLED_CHK'	=> $disabled_chk,
										'COLOR'			=> $color,
										'CHECKED'		=> $checked,
										'OVERTIME_DISABLED'	=> $overtime_disabled,
										'VFINDNAMA'					=> $this->get_var("nama"),
										'VFINDNIK'					=> $this->get_var("nik"),
										'VBULAN'						=> intval($bulan),  //$this->get_var("bulan"),
					'VTAHUN' => intval($tahun))//$this->get_var("tahun"),
//'ALAMAT'		=> "&nbsp;". ucwords($rs->fields['addr_str']),
				//'BPLACE'		=> "&nbsp;". ucwords($rs->fields['birth_place']).", ",
				//'BIRTH'			=> "&nbsp;". $d->isodate2date($rs->fields['date_birth'])
				//'PILIH'    => "<a href='?mod=payroll_patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".SID."'>".$base->getLang('Pilih')."</a>"
				);
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$i ++;
				$counter ++;
			}
		}
		else
		{
			$tpl->assign(array(
			'row' => "<td colspan=4 align=\"center\">No Employee Data</td>", 
				'DISABLED_SAVE' => "disabled"));
		}
		
		if ($counter <= 0)
		{
			$tpl->assign(array('row' => ""));
		}
		$this->tpl = $tpl;
	
	} /*}}}*/
	
	/*GUN, 22/06/2010*/
	function sub_list_employee($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("payroll_list_employee.html");
		$tpl->defineDynamicBlock('row');
		
		$d = new DateParse;
		
		$did = $this->get_var("did");
		$etid = $this->get_var("etid");
		$lid = $this->get_var("lid");
		$aksi = $this->get_var("aksi");
		$nik = $this->get_var('nik');
		$nama = strtolower($this->get_var('nama'));
    $bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		
		$addsql = "";
		if($aksi == 'a')
		{	
			$addsql .= ($nik != '') ? "AND LOWER(a.nik) LIKE '%%".strtolower($nik)."%%'" : "";
			$addsql .= ($nama != '') ? "AND (LOWER(b.name_real) LIKE '%%{$nama}%%' OR LOWER(b.name_family) LIKE '%%{$nama}%%' 
								OR LOWER(b.name_marga) LIKE '%%{$nama}%%')" : "";
		}
		else if($aksi == 'b')
		{

			$addsql .= ($did != '') ? "AND a.did=".$did."" : "";
			$addsql .= ($etid != '') ? "AND a.etid=".$etid."" : "";
			$addsql .= ($lid != '') ? "AND a.lid=".$lid."" : "";
		}
		else
		{
		
		}
		$sql = "SELECT a.nik,a.pid,b.name_real, b.name_marga, c.status
						FROM emp a, person b
						LEFT JOIN (SELECT DISTINCT status, pid FROM p_person_transaction 
											 WHERE tahun=".$tahun." AND bulan=".$bulan."
											 ) c ON (c.pid=b.pid)
						WHERE a.pid=b.pid AND COALESCE(a.nik,'') <> ''
						{OWHERE}
            ORDER BY b.name_real";
		$sql = str_replace('{OWHERE}',$addsql,$sql);
    
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");
    $rss				= $base->db->Execute($sql);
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
		
		if($rs->EOF)
			$tpl->assign('row', '<tr><td colspan=4 align=center>No Data Found</td></tr>');
		
		while(!$rs->EOF)
		{
			if($rs->fields['status'] == '1')
			{
				$status = "<input type=\"checkbox\" name=\"ok[".$rs->fields['pid']."]\" id=\"ok[".$rs->fields['pid']."]\" value=\"2\" />
									<img src='images/mark2.gif' title='Draft' onclick=\"changingLah('?mod=payroll_transaksi_popup&cmd=setup_salary&pid=".$rs->fields['pid']."&bulan=".$bulan."&tahun=".$tahun."', 800, 600);\"  />";
			}
			else if($rs->fields['status'] == '2')
			{
				$status = "<img src='images/mark4.gif' title='OK' onclick=\"changingLah('?mod=payroll_transaksi_popup&cmd=setup_salary&pid=".$rs->fields['pid']."&bulan=".$bulan."&tahun=".$tahun."', 800, 600);\"  />";
			}
			else
			{
				$status = "<img src='images/mark3.gif' title='Not Processed' onclick=\"changingLah('?mod=payroll_transaksi_popup&cmd=setup_salary&pid=".$rs->fields['pid']."&bulan=".$bulan."&tahun=".$tahun."', 800, 600);\" />";
			}
			
			$tpl->assignDynamic('row', array(
				'VNIK'		=> $rs->fields['nik'],
				'PID'				 => $rs->fields['pid'],
				'NAME_REAL'  => ucwords($rs->fields['name_real']),
				'NAME_MARGA' => ucwords($rs->fields['name_marga']),
				'VBULAN'	=> $bulan,
				'VTAHUN'	=> $tahun,
				'STATUS'	=> $status,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign(array(
			'TITLE1'	=> $base->getLang('List Transactions Employee') . " Periode $tahun-$bulan",
			'VBULAN'	=> $bulan,
			'VTAHUN'	=> $tahun,
			'VNAMA'		=> $this->get_var("nama"),
			'VDID'		=> $did,
			'VLID'		=> $lid,
			'VETID'		=> $etid,
			'VAKSI'		=> $aksi,
			'VNIK2'		=> $nik,
		));
		$this->tpl = $tpl;
	}/*}}}*/


	function sub_list_employeeOLD2($base){/*{{{*/
		//$base->db->debug = true;
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$did = $this->get_var("did");
		$etid = $this->get_var("etid");
		$lid = $this->get_var("lid");
		$aksi = $this->get_var("aksi");
		//		$did = "17";

		$tpl = $base->_get_tpl("payroll_list_employee.html");
		$d = new DateParse;

		$sql_department = "select name_short, did from p_department";
		$rs_department = $base->db->Execute($sql_department);

		$sql_type = "select typename, etid from p_emp_type";
		$rs_type = $base->db->Execute($sql_type);

		$sql_location = "select lname, lid from p_location";
		$rs_location = $base->db->Execute($sql_location);

		$sql_emp = "select pid from emp where";
		$counter = 0;
		if($did != ""){
			$sql_emp = $sql_emp." did='".$did."'";
			$counter++;
			$sql_tmp = "select name_short from p_department where did='".$did."'";
			$rs_did_tmp = $base->db->Execute($sql_tmp);
		}
		if($etid != ""){
			if($counter > 0){
				$sql_emp = $sql_emp." and etid='".$etid."'";
			}else{
				$sql_emp = $sql_emp." etid='".$etid."'";
			}
			$counter++;

			$sql_tmp = "select typename from p_emp_type where etid='".$etid."'";
			$rs_etid_tmp = $base->db->Execute($sql_tmp);
		}
		if($lid != ""){
			if($counter == 0){
				$sql_emp = $sql_emp." lid='".$lid."'";
			}else{
				$sql_emp = $sql_emp." and lid='".$lid."'";
			}
			$counter++;

			$sql_tmp = "select lname from p_location where lid='".$lid."'";
			$rs_lid_tmp = $base->db->Execute($sql_tmp);
		}


		$tpl->defineDynamicBlock('row');

		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");

		if($bulan == ""){
			$bulan = Date("m");
		}
		if($tahun == ""){
			$tahun = Date("Y");
		}

		$tpl->Assign(array(
					'ERR'			=> $err,
					'NAMA'		=> $base->getLang('Name'),
					'VFINDNAMA'=> $this->get_var("nama"),
					'VFINDNIK'=> $this->get_var("nik"),
					'NIK'			=> $base->getLang('NIK'),
					'FIND'		=> $base->getLang('Find'),
					'FINDSORT'		=> $base->getLang('Submit'),
					'TITLE'		=> $base->getLang('Search'),
					'TITLESORT'		=> $base->getLang('Sort'),
					'TITLE1'	=> $base->getLang('List Transactions Employee') . " Periode $tahun-$bulan",
					'BULAN'		=> $base->getLang('Month'),
					'TAHUN'		=> $base->getLang('Year'),
					'MONTH_MENUITEM' => $d->get_combo_option_month_long($bulan),
					'YEAR_MENUITEM'	 => $d->get_combo_option_year($tahun, $tahun-10, $tahun + 10),

					'VNIK2'					=> $this->get_var("nik"),
					'VNAMA'					=> $this->get_var("nama"),
					'VDID'					=> $did,
					'VLID'					=> $lid,
					'VETID'					=> $etid,
					'VAKSI'					=> $aksi,

					'VBULAN'	=> intval($bulan),
					'VTAHUN'	=> intval($tahun),
					));
					//@intval($this->Q['pid']); 
					$pid = strtolower($this->get_var('nik'));
					$nama=strtolower($this->get_var('nama'));
					//		$pid = strtolower($this->get_var('nik'));

					if($aksi=="a"){
						$sql="select * from person a, emp b ";
						if($pid!=''){
							$sql.="WHERE a.pid=b.pid AND COALESCE(b.nik,'') <> '' AND a.pid in (select pid from emp where (LOWER(nik) LIKE '%%$pid%%'))";
						}else{
							$sql.="where a.pid=b.pid AND COALESCE(b.nik,'') <> '' AND (LOWER(name_real) LIKE '%%{$nama}%%' OR LOWER(name_family) LIKE '%%{$nama}%%' 
								OR LOWER(name_marga) LIKE '%%{$nama}%%')";	
						}
					}else if($aksi=="b"){
						if($counter == 0){
							//			$sql_o = "select pid from p_person_komponen";
							$sql = "select * from person a, emp b where a.pid=b.pid AND COALESCE(b.nik,'') <> ''";
							//			where	pid IN (" . $sql_o . ")";
						}else if($counter > 0){
							$sql_o = "select pid from p_person_komponen where pid IN (" . $sql_emp . ")";
							$sql = "select * from person a, emp b where a.pid=b.pid AND COALESCE(b.nik,'') <> '' AND a.pid IN (" . $sql_o . ")";
						}
					}else{
						$sql = "select * from person a, emp b where a.pid=b.pid AND COALESCE(b.nik,'') <> '' ";
					}

					$sql .= " order by a.pid";
echo $sql;
					$rss				= $base->db->Execute($sql);
					$count_row	= $rss->RecordCount();//die($sql);

					$p = new TeraNavbar($base);
					$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
					$l= "";
					$links = $p->getlinks("all","on");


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
					$i = 0;	
					$counter = 0;
					if(!$rs->EOF){
						while (!$rs->EOF){
							$pid = $rs->fields['pid'];
							// check dulu, apakah employee udah pensiun ato belom
							if($base->dbGetOne("select date_exit from emp where pid='$pid'")!=""){
								$rs->moveNext();
								continue;
								//$rs->MoveNext();
								//$pid = $rs->fields['pid'];
							}

							// saring employee, apabila belom masuk pada bulan ini, maka ga usah ditampilkan
							$tglmasuk = $base->dbGetOne("select date_join from emp where pid='$pid'");
							$akun = new akun();
							if(!$akun->get_total_bulan_kerja_emp($base, $pid, $bulan, $tahun) > 0){	// employee ini belom masuk sebelum bulan&tahun ini
								$rs->moveNext();
								continue;
								//$rs->moveNext();
								//$pid = $rs->fields['pid'];
							}

							// check dulu employee ini, apakah tipenya temporary ato bukan
							// jika temporary, kalau timesheetnya == 0, berarti tidak usah ditampilkan di halaman ini
							$fungsi_leavepayment = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='9'");
							if($fungsi_leavepayment == '1') {
								if($akun->get_doew_bulan_ini($base, $pid, $bulan, $tahun) <= 0) {	// maka employee ini tidak kerja bulan ini, tidak usah ditampilkan
									$rs->moveNext();
									continue;
								}
							}

							// check apakah employee ini sudah punya salary di bulan ini ato bulan berikutnya, kalo udah disable ajah
							$x = $base->dbGetOne("select totalgaji from p_person_salary where pid='$pid' and bulan>='$bulan' and tahun>='$tahun'");
							if($x != ""){	// record udah ada
								$checked = "checked";
								$disabled = "DISABLED";
								$disabled_chk = "DISABLED";
								$color = "ECEFF4";								
								/*	 $color = "DDDDDD"; */
							}else{					// recordnya belom ada
								if($_SESSION['userdata']->is_admin == 's' || $_SESSION['userdata']->is_admin == 't')
								{
									$checked = "";
									$disabled = "";
									$disabled_chk = "";
									$color = "#F5F5F5";
								}
								else
								{
									$checked = "";
									$disabled = "";
									$disabled_chk = "DISABLED";
									$color = "#F5F5F5";
								}
							}

							/*$emp_type = $base->dbGetOne("select etid from emp where pid='$pid'");
								if($emp_type == "1"){
								$overtime_disabled = $disabled;
								}else{		// selain Agency Personnel, yang lainnya tidak punya overtime
								$overtime_disabled = "disabled";
								}*/
							// cari tahu, apakah employee ini dapet overtime ato engga
							$dapet_overtime = $base->dbGetOne("select pid from p_person_komponen where pid='$pid' and kopid='8'");
							if($dapet_overtime){	// dapet
								$overtime_disabled = $disabled;
							}else{	// ga dapet
								$overtime_disabled = "disabled";
							}

							// check, apakah person ini sudah diaccrued ato belom, jikalau belom, maka checkboxnya di disabled
							$approved = $base->dbGetOne("select count(pid) from p_person_timesheet_approved where pid='{$rs->fields['pid']}' and is_overtime=false and periode='$bulan' and periodetahun='$tahun' and approved='t'");
							if($approved <= 0){
								$disabled_chk = "disabled";								
							}

							// buat nge-block tipe agency, supaya kalo mau transaksi, harus 2-2nya udah di approve (overtime & doew)
							if($dapet_overtime) {
								// check, apabila dapet overtime
								$approved_overtime = $base->dbGetOne("select count(pid) from p_person_timesheet_approved where pid='{$rs->fields['pid']}' and is_overtime=true and periode='$bulan' and periodetahun='$tahun' and approved='t'");
								if($approved_overtime <= 0) {
									$disabled_chk = "disabled";
								}
							}

							$tpl->assignDynamic('row', array(
										'INDEX'			=> $i,
										'VNIK'			=> $base->dbGetOne("select nik from emp where pid='" . $rs->fields['pid'] . "'"),
										'PID'				=> $pid,
										'NAME_REAL' => ucwords($rs->fields['name_real']),
										'NAME_MARGA'=> ucwords($rs->fields['name_marga']),
										'DISABLED'	=> $disabled,
										'DISABLED_CHK'	=> $disabled_chk,
										'COLOR'			=> $color,
										'CHECKED'		=> $checked,
										'OVERTIME_DISABLED'	=> $overtime_disabled,
										'VFINDNAMA'					=> $this->get_var("nama"),
										'VFINDNIK'					=> $this->get_var("nik"),
										'VBULAN'						=> intval($bulan),  //$this->get_var("bulan"),
					'VTAHUN' => intval($tahun))//$this->get_var("tahun"),
//'ALAMAT'		=> "&nbsp;". ucwords($rs->fields['addr_str']),
				//'BPLACE'		=> "&nbsp;". ucwords($rs->fields['birth_place']).", ",
				//'BIRTH'			=> "&nbsp;". $d->isodate2date($rs->fields['date_birth'])
				//'PILIH'    => "<a href='?mod=payroll_patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".SID."'>".$base->getLang('Pilih')."</a>"
				);
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$i ++;
				$counter ++;
			}
		}
		else
		{
			$tpl->assign(array(
			'row' => "<td colspan=4 align=\"center\">No Employee Data</td>", 
				'DISABLED_SAVE' => "disabled"));
		}
		
		if ($counter <= 0)
		{
			$tpl->assign(array('row' => ""));
		}
		$this->tpl = $tpl;
	
	} /*}}}*/
	
	function sub_setup_salary($base) /*{{{*/ 
	{
	  //$base->db->debug = true;
		$tpl = $base->_get_tpl('payroll_setupsallary.html');
		$tpl->defineDynamicBlock(array('row','row1','save_frm', 'row_prev', 'row1_prev'));
		$m = $this->get_var('bulan', date('n'));
		$y = $this->get_var('tahun', date('Y'));
		$pid = $this->get_var('pid');
		$is_kawin = $this->get_var('is_kawin','f');
		
		$sql = "SELECT a.nik, b.name_real, c.typecode||' '||c.typename as emp_type, a.etid
						FROM person b, emp a
						LEFT JOIN p_emp_type c ON (a.etid=c.etid)
						WHERE a.pid=b.pid AND a.pid=".$pid."";
		$rs = $base->dbQuery($sql);
		
		$sqla = "SELECT ptkp_is_kawin, ptkp_jml_tanggungan FROM p_person_salary WHERE pid=".$pid." AND bulan=".$m." AND tahun=".$y."";
		$rsa = $base->dbQuery($sqla);
		if($rsa->fields['ptkp_is_kawin'] != '') $is_kawin = $rsa->fields['ptkp_is_kawin'];
		$jml_tanggungan = $this->get_var('jml_tanggungan', $rsa->fields['ptkp_jml_tanggungan']);
		
		$etid = $rs->fields['etid'];
		$dp = new dateparse();
		$sq_c = "SELECT kom_name||' '||(CASE WHEN is_penambahan='t' THEN '(+)' ELSE '(-)' END), kopid FROM p_komponen_pp WHERE kopid <> 9";
		$rs_c = $base->dbQuery($sq_c);
		$cb_component = $rs_c->getMenu2('kopid_add', $kopid_add, true, false, '', 'style="width: 150px;" id="kopid_add" onChange="is_takehomepay($(this).val())"');
		
		$sq_stat = "SELECT 'Kawin', 't' UNION SELECT 'Tidak Kawin', 'f'";
		$rs_stat = $base->dbQuery($sq_stat);
		$is_kawin = $rs_stat->getMenu2('is_kawin', $is_kawin, false, 0,0);
		
		$npwp = $base->dbGetOne("SELECT npwp FROM emp WHERE pid=".$pid." ");
		
		$tpl->assign(array(
			'CB_COMPONENT'	=> $cb_component,
			'MONTH'					=> $dp->namabulan[$m],
			'BULAN'					=> $m,
			'YEAR'					=> $y,	
			'PERIOD'				=> $base->getLang('Period'),
			'NIK'						=> $base->getLang('NIK'),
			'NAME'					=> $base->getLang('Name'),
			'EMPLOYEE_TYPE'	=> $base->getLang('Employee Payroll Type'),
			'VNAME'					=> $rs->fields['name_real'],
			'VNIK'					=> $rs->fields['nik'],
			'VEMP_TYPE'			=> $rs->fields['emp_type'],
			'NAMA_KOMPONEN'	=> $base->getLang('Nama Komponen'),
			'FORMULA'				=> $base->getLang('Formula'),
			'VALUE'					=> $base->getLang('Value'),
			'PID'						=> $pid,
			'STATUS'				=> $base->getLang('Status'),
			'JML_TANGGUNGAN'	=> $base->getLang('Jumlah Tanggungan'),
			'VSTATUS'				=> $is_kawin,
			'VJML_TANGGUNGAN'	=> $jml_tanggungan,
			'NPWP'					=> $npwp,
		));
		
		$rsmax = $base->dbQuery("
					SELECT bulan, tahun 
					FROM p_person_transaction 
					WHERE ('1-'||bulan::text||'-'||tahun::text)::date < '1-".$m."-".$y."'::date
						AND pid=".$pid." 
					ORDER BY tahun DESC, bulan DESC LIMIT 1");
		
		$m_bef = ($rsmax->fields['bulan'] == '') ? 0 : $rsmax->fields['bulan'];
		$y_bef = ($rsmax->fields['tahun'] == '') ? 0 : $rsmax->fields['tahun'];
		
		$sq_sall = "SELECT CASE WHEN COALESCE(d.numval,0) <> 0 THEN d.numval
									WHEN COALESCE(c.numval,0) <> 0 THEN c.numval  
									ELSE a.base_sallary END AS base_sallary
								FROM p_departement_title a, emp b
								LEFT JOIN p_person_transaction c ON (c.pid=b.pid AND c.bulan='$m' AND c.tahun='".$y."' AND c.kopid=2)
								LEFT JOIN p_person_transaction d ON (d.pid=b.pid AND d.bulan='$m_bef' AND d.tahun='".$y_bef."' AND d.kopid=2)
								WHERE a.dtid=b.job_type_nr AND b.pid=".$pid."";
		$base_sallary = $base->dbGetOne($sq_sall);
		
		$sql_trans = "SELECT *
						FROM p_person_transaction a, p_komponen_pp b
						WHERE a.kopid=b.kopid AND a.pid=".$pid." AND a.bulan=".$m." AND a.tahun=".$y." AND a.kopid <> 9 ORDER BY is_penambahan DESC, b.kopid ASC";
		$rs = $base->dbQuery($sql_trans);
			
		if($rs->EOF && $etid != '')
		{
			$sqli = array();
			
			$sql = " SELECT *
								FROM p_person_transaction a, p_komponen_pp b
								WHERE a.kopid=b.kopid AND a.pid=".$pid." AND a.bulan=".$m_bef." AND a.tahun=".$y_bef." AND a.kopid <> 9 ORDER BY is_penambahan DESC, b.kopid ASC";
			$rs = $base->dbQuery($sql);
			
			if($rs->EOF)
			{
				//get value from template
				$sql = "SELECT * FROM p_emp_type_komponen a, p_komponen_pp b WHERE a.kopid=b.kopid AND a.etid=".$etid." AND a.kopid <> 9 ORDER BY is_penambahan DESC, b.kopid ASC";	
				$rs = $base->dbQuery($sql);
			}
			
			$rs2 = $base->dbQuery("SELECT * FROM p_person_transaction WHERE 1=2");
			while(!$rs->EOF)
			{
				unset($rec);
				$rec = array(
					'kopid'	=> $rs->fields['kopid'],
					'tahun'	=> $y,
					'bulan'	=> $m,
					'pid'	=> $pid,
					'fungsi' => $rs->fields['fungsi'],
					'create_id' => $_SESSION['userdata']->pid,
					'modify_id' => $_SESSION['userdata']->pid,
					'numval'		=> ($rs->fields['kopid'] == 2) ? $base_sallary : (float)$rs->fields['numval'],
				);
				$sqli[] = $base->db->getInsertSql($rs2, $rec);
				$rs->moveNext();
			}
			$sqli = array_filter($sqli);
			$ret = $base->array_trans_execute($sqli);
			
			$rs = $base->dbQuery($sql_trans);
		}
		
		if($rs->EOF)
			$tpl->assign('row', '');
		
		$i = 0;
		while(!$rs->EOF)
		{
			$i++;
            $readonly_val = array(8,16);
            $readonly_formula = array(2,8,16);
			$tpl->assignDynamic('row', array(
					'KOPID'	=> $rs->fields['kopid'],
					'KOM_NAME'	=> $rs->fields['kom_name'],
					'VFORMULA'	=> $rs->fields['fungsi'],
					//'E_DISP'		=> ($rs->fields['is_default'] == 't') ? 'none' : '',
					'VVALUE'		=>  number_format($rs->fields['numval'], 0, '.', ''), //$rs->fields['numval'],
					'COMP_NO'		=> $i,
					'DIS_FORMULA'	=> ($rs->fields['is_default'] == 't' || in_array($rs->fields['kopid'], $readonly_formula) ) ? 'readonly' : '',
					'DIS_VALUE'	=> (in_array($rs->fields['kopid'], $readonly_val)) ? 'readonly' : '',
					'PENAMBAHAN'	=> ($rs->fields['is_penambahan'] == 't') ? '+' : '-',
					'CHK_THP'	=> ($rs->fields['is_takehomepay'] == 't') ? 'checked' : '',
				));
			$tpl->parseConcatDynamic('row');
			
      if ($rs->fields['is_takehomepay']=='t')
      {
			if($rs->fields['is_penambahan'] == 't')
				$total += $rs->fields['numval'];
			else
				$total -= $rs->fields['numval'];
      }
			$rs->moveNext();
		}
		
		$sql = "SELECT a.paid, c.coacode||' '||c.coaname as mycoa, a.note,
							a.tanggal, a.jumlah as loan, a.jumlah - SUM(COALESCE(b.jumlah,0)) as os
							, SUM(CASE WHEN b.bulan=".$m." AND b.tahun=".$y." THEN COALESCE(b.jumlah,0) ELSE 0 END) as payment
						FROM gl_coa c, p_person_advance a 
						LEFT JOIN p_bayar_advance b ON (b.paid=a.paid)
						WHERE c.coacode=a.coacode AND a.pid=".$pid." 
							AND ('1-'||a.periode::text||'-'||a.periodetahun::text)::date <= '1-".$m."-".$y."'::date
						GROUP BY a.paid, mycoa,a.tanggal, a.jumlah, a.note
						ORDER BY a.tanggal DESC";
		$rs = $base->dbQuery($sql);
		if($rs->EOF)
			$tpl->assign('row1', '<tr><td colspan=6 align=center>Employee has no loan.</td></tr>');
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row1', array(
				'VTANGGAL'	=> $rs->fields['tanggal'],
				'VCOA'			=> $rs->fields['mycoa'],
				'VNOTE'			=> $rs->fields['note'],
				'VVALUE'		=> $this->format_money($base, $rs->fields['loan']),
				'VOS'				=> $this->format_money($base, $rs->fields['os']),
				'VOS_NOFORMAT'	=> $rs->fields['os'],
				'VPAID'			=> $rs->fields['paid'],
				//'PAYMENT'		=> (float)$rs->fields['payment'],
				'PAYMENT'		=> number_format($rs->fields['payment'], 0, '.', ',')
			));
			$tpl->parseConcatDynamic('row1');
			$total -= $rs->fields['payment'];
			
			$rs->moveNext();
			
		}
		
		//TRANSACTION PREV MONTH
		$sql_trans = "SELECT *
						FROM p_person_transaction a, p_komponen_pp b
						WHERE a.kopid=b.kopid AND a.pid=".$pid." AND a.bulan=".$m_bef." AND a.tahun=".$y_bef." AND a.kopid <> 9 ORDER BY is_penambahan DESC, b.kopid ASC";
		$rs = $base->dbQuery($sql_trans);
		if($rs->EOF)
			$tpl->assign('row_prev', '<tr><td colspan=4>There are no transactions in the previous month</td></tr>');
		
		$total_prev = 0;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row_prev', array(
				'KOM_NAME'	=> $rs->fields['kom_name'],
				'VFORMULA'	=> $rs->fields['fungsi'],
				'CHK_THP'	=> ($rs->fields['is_takehomepay'] == 't') ? 'checked' : '',
				'VVALUE'		=>  number_format($rs->fields['numval'], 0, '.', ','),
				'PENAMBAHAN'	=> ($rs->fields['is_penambahan'] == 't') ? '+' : '-',
			));
			$tpl->parseConcatDynamic('row_prev');
			
			if ($rs->fields['is_takehomepay']=='t')
      {
				if($rs->fields['is_penambahan'] == 't')
					$total_prev += $rs->fields['numval'];
				else
					$total_prev -= $rs->fields['numval'];
      }
			
			$rs->moveNext();
		}
		
		if($m_bef == 0)
		{
			$tpl->assign('row1_prev', '<tr><td colspan=6 align="center">Employee has no loan.</td></tr>');
		}
		else
		{
			$sql = "SELECT a.paid, c.coacode||' '||c.coaname as mycoa, a.note,
								a.tanggal, a.jumlah as loan, a.jumlah - SUM(COALESCE(b.jumlah,0)) as os
								, SUM(CASE WHEN b.bulan=".$m_bef." AND b.tahun=".$y_bef." THEN COALESCE(b.jumlah,0) ELSE 0 END) as payment
							FROM gl_coa c, p_person_advance a 
							LEFT JOIN p_bayar_advance b ON (b.paid=a.paid)
							WHERE c.coacode=a.coacode AND a.pid=".$pid." 
								AND ('1-'||a.periode::text||'-'||a.periodetahun::text)::date <= '1-".$m_bef."-".$y_bef."'::date
							GROUP BY a.paid, mycoa,a.tanggal, a.jumlah, a.note
							ORDER BY a.tanggal DESC";
			$rs = $base->dbQuery($sql);
			if($rs->EOF)
				$tpl->assign('row1_prev', '<tr><td colspan=6 align="center">Employee has no loan.</td></tr>');
		}
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row1_prev', array(
				'VTANGGAL'	=> $rs->fields['tanggal'],
				'VCOA'			=> $rs->fields['mycoa'],
				'VNOTE'			=> $rs->fields['note'],
				'VVALUE'		=> $this->format_money($base, $rs->fields['loan']),
				'VOS'				=> $this->format_money($base, $rs->fields['os']),
				'VOS_NOFORMAT'	=> $rs->fields['os'],
				'VPAID'			=> $rs->fields['paid'],
				//'PAYMENT'		=> (float)$rs->fields['payment'],
				'PAYMENT'		=> number_format($rs->fields['payment'], 0, '.', ','),
				
			));
			$tpl->parseConcatDynamic('row1_prev');
			$total_prev -= $rs->fields['payment'];
			
			$rs->moveNext();
			
		}
		
		//-- END TRANS PREV MONTH
		
		
		//CEK STATUS 
		$sq_cek = $base->dbGetOne("SELECT DISTINCT status FROM p_person_transaction WHERE pid=".$pid." AND bulan=".$m." AND tahun=".$y."");
		//if($sq_cek == 2)
			//$tpl->assign('save_frm', '');
		
		$tpl->assign(array(
			'NUM_COMPONENT'	=> $i,
			'TOTAL_VALUE'		=> number_format($total, 0, '.', ','),
			'VTOTAL_SALLARY'	=> $total,
			'TANGGAL'	=> $base->getLang('Date'),
			'OUTSTANDING'	=> $base->getLang('Outstanding'),
			'REPAYMENT'		=> $base->getLang('Repayment'),
			'CANCEL'	=> ($sq_cek == 2) ? 'Close' : 'Cancel',
			'MONTH_PREV'	=> ($m_bef == 0) ? 'No Transaction before' : $dp->namabulan[$m_bef] . ' ' . $y_bef,
			'TOTAL_VALUE_PREV'	=> number_format($total_prev, 0, '.', ','),
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_edit_sallary($base)/*{{{*/
	{
		//$base->db->debug = true;
		$pid = $this->get_var('pid');
		$m = intval($this->get_var('bulan'));
		$y = $this->get_var('tahun');
		$kopid = $this->get_var('kopid', array());
		$formula = $this->get_var('f', array());
		$value = $this->get_var('v', array());
		$paid = $this->get_var('paid', array());
		$status = $this->get_var('status');
		$is_kawin = $this->get_var('is_kawin');
		$jml_tanggungan = $this->get_var('jml_tanggungan');
		$total_sallary = $this->get_var('total_sallary');
		$empid = $base->dbGetOne("SELECT empid FROM emp WHERE pid=".$pid);
		$npwp = $this->get_var('npwp');
		$persen_npwp = $base->dbGetOne("SELECT floatval FROM p_std_value WHERE keyname='std_persen_pph21_tanpa_npwp' ");
		
		$f_count = count($formula);
		//print_r($this->P);
		//die();
		$sqli = array();
		
		$bayar_adv = $base->dbQuery("SELECT reff_id FROM p_person_transaction WHERE kopid=9 AND pid=".$pid." AND bulan=".$m." AND tahun=".$y." ");
		$bayar_adv_arr = array();
		while(!$bayar_adv->EOF)
		{
			$bayar_adv_arr[] = $bayar_adv->fields['reff_id'];
			$bayar_adv->moveNext();
		}
		$bayar_adv = implode(",", $bayar_adv_arr);
		
		//lock table
		$sqli[] = "SELECT * FROM emp WHERE pid=".$pid." FOR UPDATE";
		
		$sql_ps = "SELECT * FROM p_person_salary WHERE pid=".$pid." AND bulan=".$m." AND tahun=".$y."";
		$rs_ps = $base->dbQuery($sql_ps);
		$rec_ps = array(
			'save_status'	=> $status,
			'ptkp_is_kawin' => $is_kawin,
			'ptkp_jml_tanggungan' => $jml_tanggungan,
			'salary'	=> $total_sallary,
			'tahun' => $y,
			'bulan' => $m,
			'pid'	=> $pid
		);
		if($rs_ps->EOF)
			$sqli[] = $base->db->getInsertSql($rs_ps, $rec_ps);
		else
			$sqli[] = $base->db->getUpdateSql($rs_ps, $rec_ps);
		
		if($bayar_adv != '')
			$sqli[] = "DELETE FROM p_bayar_advance WHERE badvid IN (".$bayar_adv.")";
		
		$sqli[] = "DELETE FROM p_person_transaction WHERE pid=".$pid." AND bulan=".$m." AND tahun=".$y."";
        $sqli[] = "DELETE FROM p_person_salary_rep_tmp WHERE pid=".$pid." AND bulan=".$m." AND tahun=".$y."";
        $sqli[] = "DELETE FROM p_person_salary_rep WHERE pid=".$pid." AND bulan=".$m." AND tahun=".$y."";
		
		$sql = "SELECT * FROM p_person_transaction WHERE 1=2";
		$rs = $base->dbQuery($sql);
		
		//loan repayment
		$rs2 = $base->dbQuery("SELECT * FROM p_bayar_advance WHERE 1=2");
		
		foreach($kopid as $k => $v)
		{
			if($v == 2)
				$sallary += (float)$value[$k];
		}
		
		//GET TAX COLUMN
		$kopid_str = implode(",", $kopid);
		$rs_tax = $base->dbQuery("SELECT kopid, kolom_pajak FROM p_komponen_pp WHERE kopid IN (".$kopid_str.")");
		
		while(!$rs_tax->EOF)
		{
			$tax_col[$rs_tax->fields['kopid']] = $rs_tax->fields['kolom_pajak'];
			$rs_tax->moveNext();
		}
		//---
		//GET JAMSOSTEK KOMP
		$jht_pegawai = $base->dbGetOne("SELECT floatval FROM p_std_value WHERE keyname='jst_komp_jht_pegawai'");
		$jht_company = $base->dbGetOne("SELECT floatval FROM p_std_value WHERE keyname='jst_komp_jht_perusahaan'");
		$jkk = $base->dbGetOne("SELECT floatval FROM p_std_value WHERE keyname='jst_komp_jkk'");
		$jkm = $base->dbGetOne("SELECT floatval FROM p_std_value WHERE keyname='jst_komp_jkm'");
		
		
		$sq_wd = "SELECT COUNT(a.tanggal)
								FROM p_person_timesheet a, p_person_timesheet_approved b
								WHERE a.periode=b.periode AND a.periodetahun=b.periodetahun
									AND a.pid=b.pid AND a.is_overtime=b.is_overtime 
										AND a.is_overtime = 'f' AND a.periode=".$m." AND a.periodetahun=".$y." 
										AND a.pid=".$pid."";
			$wd = $base->dbGetOne($sq_wd);
			
			$sq_ot_wd = "SELECT SUM(a.jumlah)
							FROM p_person_timesheet a, p_person_timesheet_approved b
							WHERE a.periode=b.periode AND a.periodetahun=b.periodetahun
								AND a.pid=b.pid AND a.is_overtime=b.is_overtime 
									AND a.is_overtime = 't' AND a.periode=".$m." AND a.periodetahun=".$y." AND a.pid=".$pid." 
									AND a.otype=b.otype AND a.otype='on_work_day'";
			$ot_wd = $base->dbGetOne($sq_ot_wd);
			
			$sq_ot_hd = "SELECT SUM(a.jumlah)
							FROM p_person_timesheet a, p_person_timesheet_approved b
							WHERE a.periode=b.periode AND a.periodetahun=b.periodetahun
								AND a.pid=b.pid AND a.is_overtime=b.is_overtime 
									AND a.is_overtime = 't' AND a.periode=".$m." AND a.periodetahun=".$y." AND a.pid=".$pid." 
									AND a.otype=b.otype AND a.otype='on_holiday'";
			$ot_hd = $base->dbGetOne($sq_ot_hd);
			
			$sq_oncall = "SELECT SUM(a.jumlah)
							FROM p_person_timesheet a, p_person_timesheet_approved b
							WHERE a.periode=b.periode AND a.periodetahun=b.periodetahun
								AND a.pid=b.pid AND a.is_overtime=b.is_overtime 
									AND a.is_overtime = 't' AND a.periode=".$m." AND a.periodetahun=".$y." AND a.pid=".$pid." 
									AND a.otype=b.otype AND a.otype='on_call'";
			$oncall = $base->dbGetOne($sq_oncall);
			
			$sq_onnightshift = "SELECT SUM(a.jumlah)
							FROM p_person_timesheet a, p_person_timesheet_approved b
							WHERE a.periode=b.periode AND a.periodetahun=b.periodetahun
								AND a.pid=b.pid AND a.is_overtime=b.is_overtime 
									AND a.is_overtime = 't' AND a.periode=".$m." AND a.periodetahun=".$y." AND a.pid=".$pid." 
									AND a.otype=b.otype AND a.otype='on_night_shift'";
			$night_shift = $base->dbGetOne($sq_onnightshift);
			
			LoadClass('akun');
			$akun = new akun();
			$ot_val = $akun->get_overtime($base, $pid, $m, $y, $sallary, 1);
		
			define("SALLARY", $sallary);
			define("WORK_DAY", $wd);
			define("OVERTIME_WORK_DAY", $ot_wd);
			define("OVERTIME_HOLIDAY", $ot_hd);
			define("ONCALL", $oncall);
			define("NIGHT_SHIFT", $night_shift);
		
		$tot_bayar = 0;
		$tunjangan_pph = false;
		foreach($kopid as $k => $v)
		{
			if($v == 16) $tunjangan_pph = true;
			$numval = $value[$k];
			if( $formula[$k] != '' )
			{
				
				$matches = preg_split('(SALLARY|WORK_DAY|OVERTIME_WORK_DAY|OVERTIME_HOLIDAY|ONCALL|NIGHT_SHIFT|[0-9]|\s|\*|\+|\-|\/|\(|\))', $formula[$k]);
				$matches = array_filter($matches);
				if(count($match) > 0)
				{
					$this->redirect('?mod=payroll_transaksi_popup&cmd=setup_salary&pid='.$pid.'&bulan='.$m.'&tahun='.$y.'', 'Error: Formula is not correct.');
				}
				
				$numval = $formula[$k];
				eval("\$numval = $numval; ");
				
			}
			
			$tax_data[$tax_col[$v]] += $numval;
			
			$jht_pegawai_val += ($v == $jht_pegawai) ? $numval : 0;
			$jht_company_val += ($v == $jht_company) ? $numval : 0;
			
			$reff_id = (($k > ($f_count - 1)) && !in_array($value[$k], array('',0)) ) ? $base->dbGetOne("SELECT nextval('p_bayar_advance_badvid_seq')") : NULL;
			
			if( ($k <= ($f_count - 1)) || ($reff_id != NULL ))
			{
				$rec = array(
				'kopid' => $v,
				'tahun' => $y,
				'bulan' => $m,
				'pid'		=> $pid,
				'numval' 	=> $numval,
				'fungsi'	=> $formula[$k],
				'create_id' => $_SESSION['userdata']->pid,
				'modify_id'	=> $_SESSION['userdata']->pid,
				'modify_time' => 'now()',
				'reff_id'		=> $reff_id,
				'status' => $status,
				);
                
                if($v == 16)//tunjangan pph
                {
                    $rec_tunj_pph = $rec;
                    $rs_tunj_pph = $rs;
                }
                else
				    $sqli[] = $base->db->getInsertSql($rs, $rec);
			}
			
			if($k > ($f_count - 1))
			{
				if(!in_array($value[$k], array('',0)))
				{
					$tot_bayar += $value[$k];
					$rec2 = array(
						'badvid'	=> $reff_id,
						'bulan'	=> $m,
						'tahun' => $y,
						'jumlah'	=> $value[$k],
						'pid'		=> $pid,
						'paid'	=> $paid[$k-$f_count],
						'status' => $status,
					);
					$sqli[] = $base->db->getInsertSql($rs2, $rec2);
				}
				
			}
			
		}
		
		$table_save = ($status == 2) ? 'p_person_salary_rep' : 'p_person_salary_rep_tmp'; //SAVE FINAL
		
			//-- SAVE BASE SALLARY KE tabel emp
			$trans_period = date('n-Y', mktime(0,0,0,$m, 1, $y));
			if(date('n-Y', mktime(0,0,0, date('n')-1,1,date('Y'))) == $trans_period) // jika tgl transaksi sama dengan bulan ini
			{
				$rec_emp = array('base_sallary' => $sallary);
				$rs_emp = $base->dbQuery("SELECT base_sallary FROM emp WHERE pid=".$pid."");
				$sqli[] = $base->db->getUpdateSql($rs_emp, $rec_emp);
			}
			
			
			/** SAVE ALL TRANS TO p_person_salary_rep **/
			$rs_ptkp = $base->dbQuery("SELECT keyname, floatval FROM p_std_value WHERE keyname LIKE 'ptkp_%'");
			while(!$rs_ptkp->EOF)
			{
				$ptkp[$rs_ptkp->fields['keyname']] = $rs_ptkp->fields['floatval'];
				$rs_ptkp->moveNext();
			}
			$ptkp_val = $ptkp['ptkp_diri_sendiri'];
			$ptkp_is_kawin_val = ($is_kawin == 't') ? $ptkp['ptkp_istri'] : 0;
			$ptkp_tunjangan_val = $jml_tanggungan * $ptkp['ptkp_tanggungan'];
			
			$rs_bank_acc = $base->dbQuery("SELECT bankid, account_name, account_no FROM p_bank_account_bln_ini a, p_bank_account b 
																		WHERE a.baccid=b.baccountid::text AND a.empid={$empid} AND bulan={$m} AND tahun={$y}");
			
			$rs3 = $base->dbQuery("SELECT * FROM ".$table_save." WHERE pid=".$pid." AND bulan=".$m." AND tahun=".$y."");
			
			$penghasilan_sebelumnya = $base->dbGetOne("SELECT SUM(COALESCE(r14_jml_netto_r09_r13,0)) FROM p_person_salary_rep WHERE pid=".$pid." AND bulan < ".$m." AND tahun=".$y."");
			
			//$sisa_bln = 13 - $m;
      $sql = "SELECT MIN (bulan) FROM p_person_salary_rep WHERE pid=$pid AND tahun=$y AND bulan<$m";
      $mybln = $base->dbGetOne($sql);
      if ($mybln == '') $mybln = 1;
      $sisa_bln = 13 - $mybln;
			
			$r02 = 0; //$tax_data[2];
			$r23 = 0;
			$iteration = 0;
			$end = false;
			do
			{
				$r02 = $r23;
				$bonus = $tax_data[8];
				$r07 = $sallary + $r02 + $tax_data[3] + $tax_data[4] + $tax_data[5] + $tax_data[6];
				$r09 = $r07 + $bonus;
                
				$persen_biaya_jabatan = $base->dbGetOne("SELECT floatval FROM p_std_value WHERE keyname='std_persen_biaya_jabatan'");
				$max_biaya_jabatan = $base->dbGetOne("SELECT floatval FROM p_std_value WHERE keyname='std_max_biaya_jabatan_bln'");
				$r10 = (($persen_biaya_jabatan * $r07) > $max_biaya_jabatan) ? $max_biaya_jabatan : ($persen_biaya_jabatan * $r07);
				$r11 = (($persen_biaya_jabatan * $tax_data[8]) > $max_biaya_jabatan) ? $max_biaya_jabatan : ($persen_biaya_jabatan * $tax_data[8]);
				//$r11 = $tax_data[11];
				$r13 = $r10 + $r11 + $tax_data[12];
				$r14 = $r09 - $r13;
				
        //$r15 = $sq_penghsln_sblm;
				//R16 = (jumlah bruto - bonus - pengurang + biaya jab atas bonus) * sisa bln + (bonus - biaya jab atas bonus)
				//$r16 = ($r14 * $sisa_bln);
				//$r16 = (($r09 - $bonus - $r13 + $r11) * $sisa_bln) + ($bonus - $r11) + $r15;
        //echo $penghasilan_sebelumnya;
        $r16 = $penghasilan_sebelumnya + ($r14*($sisa_bln - $m + 1)) + $r15;
                //$r16 = ($r14 * $sisa_bln) + $r15;
                //echo $r16; die();
				//$r16 = ($r14 - $tax_data[8] - $r11) * $sisa_bln + ($tax_data[8] - $r11);
			//die('INI: '.$r16.' ::'.$r14.':: '.$penghasilan_sebelumnya);
				$r17 = $ptkp_val;
				$r18 = $r16 - $r17;
				
				$rs_pph_tarif = $base->dbQuery("SELECT min_num, max_num, (prosentase/100) as persen FROM p_pph21_tarif 
																				WHERE ".$r18." >= min_num ORDER BY min_num DESC");
				
				$pkp = $r18;
        //PKP NON BONUS
				$pkp_non_bonus = $r18 - $bonus + $r11;
				
        $pph_non_bonus = 0;
				$pph = 0;
				//echo $r18. ' ';	
				while(!$rs_pph_tarif->EOF)
				{
					$pkp_val = $pkp - $rs_pph_tarif->fields['min_num'];
					$pph += $pkp_val * $rs_pph_tarif->fields['persen'];
					$pkp -= $pkp_val;
					
					$pkp_non_bonus_val = $pkp_non_bonus - $rs_pph_tarif->fields['min_num'];
					$pph_non_bonus += $pkp_non_bonus_val * $rs_pph_tarif->fields['persen'];
					$pkp_non_bonus -= $pkp_non_bonus_val;
					
					$rs_pph_tarif->moveNext();
				}
				$r19 = $pph;
				
				$pph_bonus = $pph - $pph_non_bonus;
				//$r21 = $r19 / $sisa_bln;
				$r21 = $pph_non_bonus / $sisa_bln;
				$r22 = (float)$pph_bonus;
				$r23 = round($r21+$r22);
				
				if($npwp == '') // jika tidak punya npwp, maka ada kenaikan pajak.
				{
					$kenaikan_pph = $persen_npwp*$r23;
					$r23 += $kenaikan_pph;
				}
				
				if(!$tunjangan_pph || $npwp == '') break; // jika tidak punya npwp, maka jangan di grossup.
				//echo 'ITER : '.$iteration. ' : '.$r02.'#'.$r23.'#bonus:'.number_format($r22, 0, '.', ',').'<br />';
				$iteration++;
			//if($iteration == 10) exit;
			}while($r02 != $r23);
			
			$rec3 = array(
				'pid'					=> $pid,
				'bulan'					=> $m,
				'tahun'					=> $y,
				'is_processed'			=> 'f',
				'r01_gaji'				=> (float)$sallary,
				'r02_tunjangan_pph'		=> (float)$r02,
				'r03_tunjangan_lain'	=> (float)$tax_data[3],
				'r04_honorarium'		=> (float)$tax_data[4],
				'r05_premi_asuransi'	=> (float)$tax_data[5],
				'r06_natura'			=> (float)$tax_data[6],
				'r07_jml_r01_r06'		=> (float)$r07,
				'r08_bonus'				=> (float)$tax_data[8],
				'r09_jml_r07_r08'		=> (float)$r09,
				'r10_biaya_jabatan_r07'	=> (float)$r10,
				'r11_biaya_jabatan_r08'	=> (float)$r11,
				'r12_iuran_pensiun'		=> (float)$tax_data[12],
				'r13_jml_r10_r12'		=> (float)$r13,
				'r14_jml_netto_r09_r13'	=> (float)$r14,
				'r15_penghasilan_sblm'	=> (float)$r15,
				'r16_penghasilan_setahun'   => (float)$r16,
				'r17_ptkp'				=> (float)$r17,
				'r18_ptkp_setahun'		=> (float)$r18,
				'r19_pph_setahun'		=> (float)$r19,
				'r20_pph_dipotong_sblm'	=> (float)$r20,
				'r21_pph_nonbonus'		=> (float)$r21,
				'r22_pph_bonus'			=> (float)$r22,
				'r23_pph_dipotong'		=> (float)$r23,
				'jhtcompany'			=> (float)$jht_company_val,
				'jhtcompany'			=> (float)$jht_company_val,
				'jhtemployee'			=> (float)$jht_pegawai_val,
				'bankid'				=> $rs_bank_acc->fields['bankid'],
				'account_name'			=> $rs_bank_acc->fields['account_name'],
				'account_no'			=> $rs_bank_acc->fields['account_no'],
				'ptkp_is_kawin'			=> $is_kawin,
				'ptkp_jml_tanggungan'	=> $jml_tanggungan,
				'ptkp_is_kawin_val'		=> $ptkp_is_kawin_val,
				'ptkp_jml_tanggungan_val'	=> $ptkp_tunjangan_val,
				'thp'					=> $total_sallary,
				'loan_payment'			=> $tot_bayar,
				'npwp'					=> $npwp,
			);
            
            if($tunjangan_pph)
            {
                $rec_tunj_pph['numval'] = $r02;
                $sqli[] = $base->db->GetInsertSql($rs_tunj_pph, $rec_tunj_pph);
            }
			
			//print_r($rec3); die();
			
			//if($rs3->EOF)
				$sqli[] = $base->db->getInsertSql($rs3, $rec3);
			//else
				//$sqli[] = $base->db->getUpdateSql($rs3, $rec3);
		
		//}/** END SAVE ALL TRANS TO p_person_salary_rep **/
		
		//print_r($rec3);
		
		$sqli = array_filter($sqli);
		$ret = $base->array_trans_execute($sqli);
		
		if($ret == '')
			$msg = "OK, Update Success";
		else
			$msg = "Error, update failed";
		
		
		die("<script language='javascript'>window.opener.location.reload(); alert('".$msg."'); window.close();</script>");
		
	
	}/*}}}*/
	
	function sub_check_formula($base)
	{
		$str = $this->get_var('formula');
		
		$matches = preg_split('(SALLARY|WORK_DAY|OVERTIME_WORK_DAY|OVERTIME_HOLIDAY|ONCALL|NIGHT_SHIFT|[0-9]|\s|\*|\+|\-|\/|\(|\))', $str);
		$matches = array_filter($matches);
		
		if(count($matches) > 0)
			echo "Error: Unknown formula\n $matches[0]";
		
		exit;

	}
	
	/** sub_list_transaksi
	 * buat nampilin daftar transaksi yang tersedia di dalem database transaksi
	 */
	function sub_time_sheet ($base)
	{ /*{{{*/
		
		$tpl = $base->_get_tpl("payroll_inputtimesheet.html");
		$tpl->defineDynamicBlock('row');		
		//	$tpl->defineDynamicBlock('row1');
		$tpl->defineDynamicBlock('row2');
		$d = new DateParse();
		$numitem = 0;

		$pid=$this->get_var('pid');	
		$sql_emp_type = "select * from emp where pid='$pid'";
		$rs_emp_type = $base->db->Execute($sql_emp_type);
		$etid = $rs_emp_type->fields['etid'];
		$lid_default = $rs_emp_type->fields['lid'];

		if (($this->get_var('ins') == 'bukanedit') && ($this->get_var('save')==''))
		{
			$_SESSION['time_s'] = array();
			$tpl->assign('row','');
		}else{

			if ($this->get_var('ins') == 'remove')
			{
				$num = @intval($this->get_var('num'));
				if (is_array($_SESSION['time_s']))
				{
					$_SESSION['time_s'][$num] = '';
					unset($_SESSION['time_s'][$num]);
				}
			}
			elseif($this->get_var('ins') == 'edit'){	// fungsi ini buat nge-edit data yang udah masuk
				$_SESSION['time_s'] = array();
				//unset($_SESSION['time_s']);

				$tmp_pid = $this->get_var('pid');
				$tmp_periode = $this->get_var('periode');
				$tmp_periodetahun = $this->get_var('periodetahun');

				$sql_edit= "select * from p_person_timesheet where pid='$tmp_pid' and is_overtime='f' and periode='$tmp_periode' and periodetahun='$tmp_periodetahun'";
				//	echo	"sql = $sql_edit";
				$rs_edit = $base->db->Execute($sql_edit);
				while(!$rs_edit->EOF){
					$data	= array();	
					$data['is_overtime']	= $rs_edit->fields['is_overtime'];
					$data['lid']					= $rs_edit->fields['lid'];
					$data['jumlah']				= $rs_edit->fields['jumlah']=="1"?"Yes":"No";
					$data['tanggal']			= $rs_edit->fields['tanggal'];
					$data['bulan']				= $rs_edit->fields['bulan'];
					$data['tahun']				= $rs_edit->fields['tahun'];
					$data['periode']			= $rs_edit->fields['periode'];
					$data['periodetahun']	= $rs_edit->fields['periodetahun'];

					// BEDAIN TANGGAL BUAT LONG TERM, AGENCY, & TEMPORARY PERSONNEL;
					/*	if(($etid == '3') || ($etid == '2')){			// LONG TERM, TEMPORARY PERSONNEL
							$data['tgl']	= "Periode ".$d->monthname[($data['periode'])]." ".$data['tahun'];
					//$data['tanggal']	= "Periode ".$this->get_var('bln')."/".$this->get_var('thn');
					$satuan = ' hari';
					$data['libur'] = "-";*/
					/*	}else{																		// AGENCY PERSON
							if($data['is_overtime'] == 't'){*/
					$data['tgl'] = $data['tanggal']." ". $d->monthname[$data['bulan']] ." ".$data['tahun'];
					$sql_libur = "select * from calendar where tanggal='".$data['tgl']."'";
					$rs_libur = $base->db->Execute($sql_libur);
					//$data['libur'] = $rs_libur->EOF ? "TIDAK":"YA";
					$data['libur'] = "-";
					/*	}else{
							$data['tgl'] = "Periode ".$d->monthname[($data['periode'])]." ".$data['tahun'];
							$satuan = ' hari';
							$data['libur'] = "-";
							}
							}*/

					$_SESSION['time_s'][] = $data;
					$rs_edit->MoveNext();
				}
			}
			elseif($this->get_var('ins') == 'Insert To List')
			{
				//init new value to session
				$data	= array();	
				//$data['is_overtime']	= $this->get_var('ot');
				$data['is_overtime']	= "f";
				$data['lid']					= $this->get_var('lid');
				$data['jumlah']				= $this->get_var('durasi');
				$data['tanggal']			= $this->get_var('tgl');
				$data['bulan']				= $this->get_var('bln');
				$data['tahun']				= $this->get_var('thn');
				$data['periode']			= $this->get_var('periode');
				$data['periodetahun']	= $this->get_var('periodetahun');

				echo	"insert to list";
				// BEDAIN TANGGAL BUAT LONG TERM, AGENCY, & TEMPORARY PERSONNEL;
				/*if(($etid == '3') || ($etid == '2')){			// LONG TERM, TEMPORARY PERSONNEL
					$data['tgl']	= "Periode ".$d->monthname[($this->get_var('periode'))]." ".$this->get_var('thn');
				//$data['tanggal']	= "Periode ".$this->get_var('bln')."/".$this->get_var('thn');
				$satuan = ' hari';
				$data['libur'] = "-";
				}else{				*/														// AGENCY PERSON
				//	if($data['is_overtime'] == 't'){
				$data['tgl'] = $this->get_var('tgl')." ".$d->monthname[$this->get_var('bln')]." ".$this->get_var('thn');
				//$sql_libur = "select * from calendar where tanggal='".$data['tgl']."'";
				//$rs_libur = $base->db->Execute($sql_libur);
				//$data['libur'] = $rs_libur->EOF ? "TIDAK":"YA";
				$data['libur'] = "-";
				/*	}else{
						$data['tgl'] = "Periode ".$d->monthname[($this->get_var('periode'))]." ".$this->get_var('thn');
						$satuan = ' hari';
						$data['libur'] = "-";
						}*/
				//	}

				//if(! $this->get_var('ins') == 'edit'){
				$found = false;
				foreach ($_SESSION['time_s'] as $k=>$v)
				{
					if (($v['is_overtime'] == $data['is_overtime']) && ($v['lid'] == $data['lid']) && ($v['tgl'] == $data['tgl']))
					{
						$found = true;
						$_SESSION['time_s'][$k]['jumlah'] = $data['jumlah'];
						break;
					}
				}

				if (!$found)
				{
					//insert to sesion
					$_SESSION['time_s'][] = $data;
				}
				//	}
			}	
		}	

		$overtime_counter = 0;
		$nonovertime_counter = 0;

		foreach ($_SESSION['time_s'] as $k=>$v)
		{
			if($v['is_overtime'] == 't'){
				$satuan = " jam";
				$overtime_counter++;
			}else{
				$satuan = " hari";
				$nonovertime_counter++;
			}			 
			//$j++;
			$numitem++;

			if($v['is_overtime'] != 't'){		// bukan overtime
				//$tpl->assign('row2','');	
				$tpl->assignDynamic('row', array(
							'VLOKASI'   => $base->dbGetOne("SELECT lname FROM p_location WHERE lid='".$v['lid']."'"),
							//'VDURASI'   => $base->getLang(intval($v['jumlah'])).$satuan,
							'VDURASI'   => $v['jumlah'],
							'VSTATUS'   => $v['is_overtime']=='t'? $base->getLang('Over Time'): $base->getLang('Biasa'),
							'VTANGGAL'	=> $v['tgl'],
							'VLIBUR'		=> $v['libur'],
							'VNUM'			=> $k));
				$tpl->parseConcatDynamic('row');
			}
			else
			{ // overtime
				//$tpl->assignDynamic('row1', array());
				//$tpl->parseConcatDynamic('row1');
				$tpl->assignDynamic('row2', array(
				'VLOKASI' => $base->dbGetOne("SELECT lname FROM p_location WHERE lid='" . $v['lid'] . "'"), 
					//'VDURASI'   => $base->getLang(intval($v['jumlah'])).$satuan,
					'VDURASI' => $v['jumlah'], 
					'VSTATUS' => $v['is_overtime'] == 't' ? $base->getLang('Over Time') : $base->getLang('Biasa'), 
					'VTANGGAL' => $v['tgl'], 
					'VLIBUR' => $v['libur'], 
					'VNUM' => $k));
				$tpl->parseConcatDynamic('row2');
			}
		}
		if (count($_SESSION['time_s']) == 0)
		{
			$tpl->assign('row', '');
			$tpl->assign('row1', '');
			$tpl->assign('row2', '');
		}
		if ($overtime_counter == 0)
		{
			$tpl->defineDynamicBlock('row1');
			$tpl->assign('row1', '');
			$tpl->assign('row2', '');
		}
		if ($nonovertime_counter == 0)
		{
			$tpl->defineDynamicBlock('row0');
			$tpl->assign('row0', '');
			$tpl->assign('row', '');
		}

		// SET HALAMAN INPUT BUAT EMPLOYEE TYPE YG BEDA2

		//	if(($etid == '3') || ($etid == '2')){	// TEMPORARY PERSONNEL && LONG TERM PERSONNEL
		//$overtime_disabled = "DISABLED";
		$overtime_disabled = "";
		$overtime_disabled2= "checked";
		//$tanggal_disabled = "DISABLED";
		$satuan = "Days";
		//$tmp = $this->get_var('bln')==1?"12":$this->get_var('bln');
		/*if($this->get_var('bln') == 1){
			$tmp['bulan'] = 12;
			$tmp['tahun'] = $this->get_var('thn')-1;
			}else{
			$tmp['bulan'] = $this->get_var('bln')-1;
			$tmp['tahun'] = $this->get_var('thn');
			}
			$tanggal_menuitem = "16 ". $d->monthname[$tmp['bulan']] . " " .$tmp['tahun'] ." - 15 " . $d->monthname[$this->get_var('bln')] . " " . $this->get_var('thn');
		 */


		/*$tmp_bln = $this->get_var("bln");
			$tmp_thn = $this->get_var("thn");
			$tanggalakhir = strftime("%d", mktime(0, 0, 0, $tmp_bln, 0, $tmp_thn));
			$tanggal_menuitem = "1 " . $d->monthname[$tmp_bln] . " $tmp_thn - " . $tanggalakhir . " " . $d->monthname[$tmp_bln] . " $tmp_thn";
		 */
		$tanggal_menuitem = "<select name=tgl class='textbox'>";
		$tanggalakhir = strftime("%d", mktime(0, 0, 0, $this->get_var('periode')+1, 0, $this->get_var('periodetahun')));
		//echo	"tanggal akhir = $tanggalakhir";
		$bulan = $this->get_var("periode");
		$tahun = $this->get_var("periodetahun");
		for($i = 1; $i <= $tanggalakhir; $i++){
			$i == $this->get_var('tgl') ? $selected="selected":$selected="";
			$tanggal_menuitem .= "<option value='$i' $selected>$i " . $d->monthname[$bulan] . " $tahun</option>";
		}
		$tanggal_menuitem .= "</select>";

		/*	}else{																		// AGENCY PERSONNEL
		//$overtime_disabled = "checked";
		//$overtime_disabled2 = "";
		$overtime_disabled = "<input type=\"radio\" name=\"ot\" value=\"t\" onClick=\"changeTransaksi('t');\" CHECKED>Overtime";
		$overtime_disabled2 = "";
		//$tanggal_disabled = "";	
		$satuan = "Hours";
		$bulan = $this->get_var('periode');
		$tahun = $this->get_var('periodetahun');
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
		}*/

		$sql="SELECT lname,lid FROM p_location";
		$rs  = $base->dbquery($sql);

		if($lid == ""){
			$lid_lname = $base->dbGetOne("select lname from p_location where lid='$lid_default'");
		}else{
			$lid_lname = $base->dbGetOne("select lname from p_location where lid='$lid'");
		}

		$tpl->Assign(array(
					'TITLE'     => $base->getLang('List Of Days Effective Works'),
					'TITLE1'    => $base->getLang('Form Input For Days Effective Works'),
					'NAMA'			=> $base->getLang('Nama'),
					'VNAMA'			=> ucwords($base->dbGetOne("SELECT (name_real||' '||name_marga ) as nama FROM person WHERE pid='{$pid}'")),

					'EMPTYPE'		=> $base->getLang('Employee Type'),
					'VEMPTYPE'	=> $base->dbGetOne("select typename from p_emp_type where etid = '".$rs_emp_type->fields['etid']."'"),

					'TANGGAL'		=> $base->getLang('Periode Date'),
					'TANGGAL1'	=> $base->getLang('Tanggal'),
					'BULAN'			=> $base->getLang('Periode'),
					//'VBULAN'  => $d->get_combo_option_month_long($this->get_var('bln')==''?date('m'):$this->get_var('bln')),
					'VBULAN'		=> $this->get_var('bln'),
					'VBULAN2'		=> $d->monthname[$this->get_var('bln')],
					'VPERIODE'	=> $this->get_var('periode'),
					'VPERIODETAHUN'=> $this->get_var('periodetahun'),
					'TAHUN'			=> $base->getLang('Tahun'),
					//'VTAHUN'  => $d->get_combo_option_year($this->get_var('thn')==''?date('Y'):$this->get_var('thn'),'2000','2008'),
					'VTAHUN'  	=> $base->getLang($this->get_var('periodetahun')),

					'OVERTIME'	=> $base->getLang('Tipe Transaksi'),
					'VSATUAN'		=> $satuan,
					'DURASI'		=> $base->getLang('Present'),
					'DURASI1'		=> $base->getLang('Present'),
					'LOKASI'		=> $base->getLang('Lokasi'),
					'LOKASI_M'	=> $rs->getMenu('lid',$lid_lname,false,false,0,'class="textbox"'),
					'LOKASI1'		=> $base->getLang('Lokasi'),
					'STATUS'		=> $base->getLang('Status'),
					'LIBUR'			=> $base->getLang('Libur'),
					'NUMVAL'		=> $numitem,
					'BLN'				=> $this->get_var('bln')==''?date('m'):$this->get_var('bln'),
					'THN'				=> $this->get_var('thn')==''?date('Y'):$this->get_var('thn'),
					'PID'				=> $pid,

					'OVERTIME_DISABLED'	=> $overtime_disabled,
					'OVERTIME_DISABLED2'=> $overtime_disabled2,
					'TANGGAL_DISABLED'	=> $tanggal_disabled,
					'HALAMANMANA'				=> $this->get_var('halamanmana'),
					'DID'								=> $this->get_var('prevdid'),
					'ETID'							=> $this->get_var('prevetid'),
					'LID'								=> $this->get_var('prevlid')
						));


					/*		$tanggalnya = mktime(0, 0, 0, $this->get_var('bln') + 1, 0, $this->get_var('thn'));
								$tanggalakhir = strftime('%d', $tanggalnya);

								for($i = 0; $i < $tanggalakhir; $i++){
								$i+1 == $this->get_var('tgl') ? $selected="selected":$selected="";			
								$str_option .= "<option value='".($i + 1)."' $selected>".($i + 1)."</option>";
								}
					 */
					$tpl->Assign(array(
								'TANGGAL_MENUITEM'	=> $tanggal_menuitem
								));

					//print_r ($_SESSION['time_s']);die();
					$this->tpl = $tpl;
	}/*}}}*/

	//=========================================================================================================
	function sub_act_time_sheet($base)/*{{{*/
	{
		if (is_array($_SESSION['time_s']))
		{
			// delete semua record yang lama di database, kalo ada, kalo ga ada, gpp
			$sql_delete = "delete from p_person_timesheet where pid='".$this->get_var('pid')."' and is_overtime='f' and periode='".$this->get_var('periode')."' and periodetahun='".$this->get_var('periodetahun')."'";
			$base->db->Execute($sql_delete);

			$pid=$this->get_var('pid');	
			$sql = "SELECT * FROM p_person_timesheet WHERE 1=2";
			$rs  = $base->dbquery($sql);
			foreach($_SESSION['time_s'] as $k=>$v)
			{
				$v['pid']			=$pid;
				$v['jumlah']	= $v['jumlah']=="Yes"?1:0;
				$persentase = $base->dbGetOne("select bonus from p_location where lid='". $v['lid'] ."'");
				$v['persentase'] = $persentase;
				$v['bulan']		=$this->get_var('bln');	
				$v['tahun']		=$this->get_var('thn');	
				$v['periode']	=$this->get_var('periode');
				$sql = $base->db->getInsertSQL($rs,$v);
				$ok  = $base->dbquery($sql);
				if (!$ok) break;
			}

			//$bulan = $this->get_var('bln');
			$bulan = $this->get_var('periode');
			//$tahun = $this->get_var('thn');
			$tahun = $this->get_var('periodetahun');
			$did = $this->get_var('prevdid');
			$etid = $this->get_var('prevetid');
			$lid = $this->get_var('prevlid');

			if ($ok)
			{
				$base->db->commitTrans();
				$tpl = $base->getMessagePage($base->getLang('Proses sukses.').'<SCRIPT 	LANGUAGE="JavaScript">window.close();window.opener.location.reload();</script>');
				/*	if($this->get_var('halamanmana') == 'trans'){
						$tpl = $base->getMessagePage($base->getLang('Proses sukses.').'<SCRIPT 	LANGUAGE="JavaScript">window.close();window.opener.location.replace("?mod=payroll_transaksi&cmd=view_flow&pid='.$pid.'&bulan='.$bulan.'&tahun='.$tahun.'");</script>');
						}elseif($this->get_var('halamanmana') == 'empl'){*/
				/*$tpl = $base->getMessagePage($base->getLang('Proses sukses.').'<SCRIPT 	LANGUAGE="JavaScript">window.close();window.opener.location.replace("?mod=payroll_timesheet&cmd=list_timesheet_person&pid='.$pid.'&bulan='.$bulan.'&tahun='.$tahun.'&prevdid='.$did.'&prevetid='.$etid.'&prevlid='.$lid.'");</script>');*/
				//}
				$_SESSION['time_s'] = '';
				unset($_SESSION['time_s']);
			}
			else
			{
				//$this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
				$base->db->rollbackTrans();
				$tpl = $base->getMessagePage($base->getLang('Proses sukses.').'<SCRIPT 	LANGUAGE="JavaScript">window.close();window.opener.location.reload();</script>');
				//return $this->sub_time_sheet($base);
			}
		}
		else
		{
			$this->page_msg = $base->getLang("Tidak ada Data");
			return $this->sub_time_sheet($base);
		}

		$this->tpl = $tpl;
	} /*}}}*/

	//==========================================================================================================
	
	function save_to_person_salary ($base, $pid, $bulan, $tahun)/*{{{*/
	{		   
    
		$empid = $base->dbGetOne("select empid from emp where pid='$pid'");
		$akun = new akun();
		$datanya = array();
		$datanya = $akun->get_salary_total($base, $pid, $bulan, $tahun);

		// ambil data dari komponen2 jamsostek company
		// save ke dlm person salary, hanya prosentasenya saja, jadi besok lusa, kalo ada kebutuhan
		// kita bisa tahu persentase saat ini, kl mau ngambil jumlah rupiahnya, tinggal kaliin ajah 
		// sama base salary
		$sql_premijamsostek = "select * from p_jamsostek where jamsostektype='1' order by jamsostekid";
		$rs_premijamsostek = $base->db->Execute($sql_premijamsostek);
		if (! $rs_premijamsostek->EOF)
		{
			while (! $rs_premijamsostek->EOF)
			{
				$is_componentpph = $rs_premijamsostek->fields['is_componentpph'];
				$tampilkan = $rs_premijamsostek->fields['tampilkan'];
				if ($tampilkan == 't')
				{ // yg 't' -> diTAMPILIN di halaman
					$prosentase = $rs_premijamsostek->fields['prosentase'];
					if ($is_componentpph == 't')
					{ // yg 't' -> diIKUTSERTAKAN untuk dihitung ke pajak
						$jcc[$rs_premijamsostek->fields['jamsostekid']] = $prosentase; //masukkin data persentase saat ini ke dalem array
					}
					else
					{ // yg bukan 't' -> diTAMPILKAN, tapi ENGGA DIHITUNG
						$jcc[$rs_premijamsostek->fields['jamsostekid']] = $prosentase;
					}
				}
				else
				{
					$jcc[$rs_premijamsostek->fields['jamsostekid']] = "0"; // kalo nilainya "0", maka ga bakal ditampilin
				}
				$rs_premijamsostek->MoveNext();
			}
		}

		// ambil data dari tabel p_bank_account_bln_ini, gaji bulan ini dibayarkan kemana, apakah cash ato ke nomor rekening
		$sql_bank_account = "select * from p_bank_account_bln_ini where empid='$empid' and bulan='$bulan' and tahun='$tahun'";
		$rs_bank_account = $base->db->Execute($sql_bank_account);

		if($rs_bank_account->EOF){	// data untuk bulan ini belom diset, maka ambil defaultnya dari tabel emp
			$baccid = $base->dbGetOne("select baccountid from emp where empid='$empid'");
		}else{											// data untuk bulan ini sudah diset, maka ambil datanya langsung
			$baccid = $rs_bank_account->fields['baccid'];
		}

		if($baccid != "cash"){
			$sql_detail = "select * from p_bank_account where baccountid='".intval($baccid)."'";
			$rs_detail = $base->db->Execute($sql_detail);
			$account_name = $rs_detail->fields['account_name'];
			$account_no = $rs_detail->fields['account_no'];
			$bankid = $rs_detail->fields['bankid'];
		}else{
			$account_name = "cash";
			$account_no = "cash";
			$bankid = "0";
		}
		/*	data2 tentang field di dlm table p_person_salary, dan relationnya dengan akun->get_salary_total($base, $pid, $bulan, $tahun)
				|		dr tabel db		|	|			dr akun()			|	|				keterangan				|
				salary						-> basic_salary				=> basic salary yg didpt emp ini pd saat dia masuk, tak berubah o/ apapun juga
				basesalary				-> base_salary				=> adalah basic_salary yang sudah dipengaruhin oleh faktor2 fungsi, mis: leave payment
				overtime					-> overtime						=> total overtime untuk bulan ini
				geographical			-> geographical_bonus	=> total geographical bonus untuk bulan ini
				totalpendapatan1	-> total_penambah			=> total jumlah faktor penambah sebelum dijumlah dgn tunjangan pajak (tax allowance)
				biayajabatan1			-> biaya_jabatan			=> biaya jabatan hasil dari total_penambah
				jamsostekindividu	-> jamsostek_individu	=> 2% x base_salary
				totalpengurang1		-> total_pengurang		=> total pengurang sebelum tax allowance
				totalsebulan1			-> total_sebulan1			=> total_penambah - total_pengurang, sudah jelas bahwa ini hasil sebelum tax allowance
				totalsetahun1			-> total_setahun1			=> total_sebulan * 12
				pkp1							-> pkp1								=> total_setahun1 - ptkp
				tunjanganpajak		-> tunjangan_pajak		=> hasil perhitungan dr pph21
				totalpendapatan2	-> total_pendapatan2	=> total jumlah faktor penambah sesudah tax allowance (total_penambah + tunjangan_pajak)
				biayajabatan2			-> biaya_jabatan2			=> biaya jabatan hasil dari total_pendapatan2
				ptkp							-> ptkp								=> ptkp employee ini
				totalpengurang2		-> total_pengurang2		=> total pengurang sesudah tax allowance
				totalsebulan2			-> total_sebulan2			=> total_pendapatan2 - total_pengurang2, berarti sudah terpengaruh o/ tax allowance
				totalsetahun2			-> total_setahun2			=> total_sebulan2 * 12
				pkp2							-> pkp2								=> total_setahun2 - ptkp
				pphsetahun				-> pph21_setahun			=> hasil dr rumus akun->get_pph21_setahun(base, pkp)
				pphsebulan				-> pph21_sebulan			=> pph21_setahun / 12
				jamsostekcompany	-> jamsostek_company	=> total dari seluruh komponen premi jamsostek (jkkk dkk)
				jkkk1company			-> N/A								=> sorry, komponen ini mah ngitung sendiri ajah ya, diatas udah ada,
				jkkk2company			-> N/A								=> cuman yang pasti jkkk-jkkk ini disimpan nya dlm bentuk persen, 
				jkkk3company			-> N/A								=> jadi, pada kebutuhan yang akan datang, kita bisa tahu jumlah persennya, 
				jkkk4company			-> N/A								=> dan tinggal dikaliin ajah sama base_salarynya, terus dibuletin, dapet dah.
				jkkk5company			-> N/A								=> ---//---
				jkcompany					-> N/A								=> ---//---
				jhtcompany				-> N/A								=> ---//---
				leavepayment			-> leave_payment			=> (jmlh hr cuti / jmlh hr bln ini) * basic_salary
				pesangonaccrued		-> pesangon_accrued		=> accrued perbulan untuk pesangon
				thraccrued				-> thr_accrued				=> accrued perbulan untuk thr
				thr								-> thr								=> thr diisi == 0, cuman, pas bulan thrnya, thr ini diupdate pd salary bln tsb
				pph21_ditanggung	-> pph21_ditanggung		=> pph yang ditanggung oleh pemerintah, berdasarkan total pendapatan setelah tunjangan pajak
				pph21_terutang		-> pph21_terutang			=> pph yang harus dibayar o/ emp, setelah dipotong o/ pph21_ditanggung pemerintah
				totalgaji					-> total_gaji					=> total gaji, detailnya liat di fungsi get_salary_total(), di class 'akun']
				advance						-> advance						=> data advance diambil dari tabel bayar_advance, yang berisi pembayaran advance utk bulan ini�
		 */

		// check dulu fungsi leave paymentnya
		$fungsi_leavepayment = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='9'");
		if($fungsi_leavepayment == '1'){	// leave payment langsung masuk person salary
			// ya udah, ga ngapa-ngapain
		}else{
			// hitung jumlah laeve paymentnya == jumlah hari standby yang dibayar
			$arr_tmp = $akun->get_jmlh_bayar_standby($base, $pid, $bulan, $tahun);
			$leavepayment = $arr_tmp['rupiah'];
			/*
			print_r($arr_tmp);
			die("asdf");
			*/
		}
		$udahada = $base->dbGetOne("select pid from p_person_salary where pid='$pid' and bulan='$bulan' and tahun='$tahun'");
		if(!$udahada){	// kalo belom ada, maka masukkin
			//die("leave payment = " . $datanya['leave_payment']);
			//echo	"insert";
			$psid = $base->dbGetOne("select nextval('public.p_person_salary_psid_seq'::text)");
			$sql = "insert into p_person_salary
				(
						psid, pid, bulan, tahun, 
						salary, basesalary, overtime,
						geographical, totalpendapatan1, pesangon, 
						biayajabatan1, jamsostekindividu, 
						totalpengurang1, totalsebulan1,
						totalsetahun1, pkp1,
						tunjanganpajak, totalpendapatan2,
						biayajabatan2, ptkp,
						totalpengurang2, totalsebulan2,
						totalsetahun2, pkp2,
						pphsetahun, pphsebulan, pph21_atas_bonus, 
						jamsostekcompany, foodallowance, 
						jkkk1company, jkkk2company, jkkk3company, jkkk4company, jkkk5company, jkcompany, jhtcompany,
						leavepayment, pesangonaccrued, thraccrued, thr,
						pph21_ditanggung, pph21_terutang, totalgaji,
						account_name, account_no, bankid, advance
				) 
				values
				(
				 		'".$psid."', '".$pid."', '".$bulan."', '".$tahun."', 
						'".$datanya['basic_salary']."', '".$datanya['base_salary']."', '".$datanya['overtime']."', 
						'".$datanya['geographical_bonus']."', '".$datanya['total_penambah']."', '".$datanya['pesangon']."', 
						'".$datanya['biaya_jabatan']."', '".$datanya['jamsostek_individu']."', 
						'".$datanya['total_pengurang']."', '".$datanya['total_sebulan1']."', 
						'".$datanya['total_setahun1']."', '".$datanya['pkp1']."', 
						'".$datanya['tunjangan_pajak']."', '".$datanya['total_pendapatan2']."', 
						'".$datanya['biaya_jabatan2']."', '".$datanya['ptkp']."',
						'".$datanya['total_pengurang2']."', '".$datanya['total_sebulan2']."', 
						'".$datanya['total_setahun2']."', '".$datanya['pkp2']."', 
						'".$datanya['pph21_setahun']."', '".$datanya['pph21_sebulan']."', '0', 
						'".$datanya['jamsostek_company']."', '0', 
						'".$jcc[11]."', '".$jcc[12]."', '".$jcc[13]."', '".$jcc[14]."', '".$jcc[15]."', '".$jcc[16]."', '".$jcc[17]."',
						'".$datanya['leave_payment_yg_dibayar']."', '".$datanya['pesangon_accrued']."', '".$datanya['thr_accrued']."', '".$datanya['thr']."',
						'".$datanya['pph21_ditanggung']."', '".$datanya['pph21_terutang']."', '".$datanya['total_gaji']."',
						'".$account_name."', '".$account_no."', '".$bankid."', '".$datanya['advance']."'
				)
				";
		}else{	// kalo udah ada, maka masukkin ke dlm tabel
			//echo	"update";
			$psid = $base->dbGetOne("select psid from p_person_salary where pid='$pid' and bulan='$bulan' and tahun='$tahun'");
			/*
			$sql = "update p_person_salary set  
				salary='".$datanya['basic_salary']."', basesalary='".$datanya['base_salary']."', overtime='".$datanya['overtime']."', 
				geographical='".$datanya['geographical_bonus']."', totalpendapatan1='".$datanya['total_penambah']."', pesangon='".$datanya['pesangon']."', 
				biayajabatan1='".$datanya['biaya_jabatan']."', jamsostekindividu='".$datanya['jamsostek_individu']."', 
				totalpengurang1='".$datanya['total_pengurang']."', totalsebulan1='".$datanya['total_sebulan1']."', 
				totalsetahun1='".$datanya['total_setahun1']."', pkp1='".$datanya['pkp1']."', 
				tunjanganpajak='".$datanya['tunjangan_pajak']."', totalpendapatan2='".$datanya['total_pendapatan2']."', 
				biayajabatan2='".$datanya['biaya_jabatan2']."', ptkp='".$datanya['ptkp']."',
				totalpengurang2='".$datanya['total_pengurang2']."', totalsebulan2='".$datanya['total_sebulan2']."', 
				totalsetahun2='".$datanya['total_setahun2']."', pkp2='".$datanya['pkp2']."', 
				pphsetahun='".$datanya['pph21_setahun']."', pphsebulan='".$datanya['pph21_sebulan']."', 
				jamsostekcompany='".$datanya['jamsostek_company']."', foodallowance='0', 
				jkkk1company='".$jcc[11]."', jkkk2company='".$jcc[12]."', jkkk3company='".$jcc[13]."', jkkk4company='".$jcc[14]."', jkkk5company='".$jcc[15]."', jkcompany='".$jcc[16]."', jhtcompany='".$jcc[17]."',
				leavepayment='".$datanya['leave_payment_yg_dibayar']."', pesangonaccrued='".$datanya['pesangon_accrued']."', thraccrued='".$datanya['thr_accrued']."', 
				pph21_ditanggung='".$datanya['pph21_ditanggung']."', pph21_terutang='".$datanya['pph21_terutang']."', totalgaji='".$datanya['total_gaji']."',
				account_name='".$account_name."', account_no='".$account_no."', bankid='".$bankid."', advance='".$datanya['advance']."' 
				where psid='$psid'";
			*/

			$sql = "update p_person_salary set  
				salary='".$datanya['basic_salary']."', basesalary='".$datanya['base_salary']."', overtime='".$datanya['overtime']."', 
				geographical='".$datanya['geographical_bonus']."', totalpendapatan1='".$datanya['total_penambah']."', pesangon='".$datanya['pesangon']."', 
				biayajabatan1='".$datanya['biaya_jabatan']."', jamsostekindividu='".$datanya['jamsostek_individu']."', 
				totalpengurang1='".$datanya['total_pengurang']."', totalsebulan1='".$datanya['total_sebulan1']."', 
				totalsetahun1='".$datanya['total_setahun1']."', pkp1='".$datanya['pkp1']."', 
				tunjanganpajak='".$datanya['tunjangan_pajak']."', totalpendapatan2='".$datanya['total_pendapatan2']."', 
				biayajabatan2='".$datanya['biaya_jabatan2']."', ptkp='".$datanya['ptkp']."',
				totalpengurang2='".$datanya['total_pengurang2']."', totalsebulan2='".$datanya['total_sebulan2']."', 
				totalsetahun2='".$datanya['total_setahun2']."', pkp2='".$datanya['pkp2']."', 
				pphsetahun='".$datanya['pph21_setahun']."', pphsebulan='".$datanya['pph21_sebulan']."', 
				jamsostekcompany='".$datanya['jamsostek_company']."', foodallowance='0', 
				jkkk1company='".$jcc[11]."', jkkk2company='".$jcc[12]."', jkkk3company='".$jcc[13]."', jkkk4company='".$jcc[14]."', jkkk5company='".$jcc[15]."', jkcompany='".$jcc[16]."', jhtcompany='".$jcc[17]."',
				leavepayment='".$datanya['leave_payment_yg_dibayar']."', pesangonaccrued='".$datanya['pesangon_accrued']."',
				pph21_ditanggung='".$datanya['pph21_ditanggung']."', pph21_terutang='".$datanya['pph21_terutang']."', totalgaji='".$datanya['total_gaji']."',
				account_name='".$account_name."', account_no='".$account_no."', bankid='".$bankid."', advance='".$datanya['advance']."' 
				where psid='$psid'";
		}
		$ok = $base->db->Execute($sql);
		if($ok){
			// masukkin leave paymentnya ke dlm tabel p_person_salary_byr_standby
			if($fungsi_leavepayment != 2){
				return true;
			}elseif($fungsi_leavepayment == 2){
				// SAVE TABUNGAN HARI CUTI
				$sql_location = "select distinct(lid) from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and is_overtime='f' order by lid";
				$rs_location = $base->db->Execute($sql_location);
				if(!$rs_location->EOF){
					$base->db->beginTrans();
					while(!$rs_location->EOF){
						$lid = $rs_location->fields['lid'];
						$tmp = $akun->get_hari_cuti_per_location($base, $pid, $bulan, $tahun, $lid);
						$sql_insert_tabungan = "insert into leavepayment_tmp
							(
							 no_urut, pid, jmlh_hr_total, lid, jmlh_hr_sisa, bulan_masuk, tahun_masuk
							)
							values
							(
							 nextval('public.p_leavepayment_tmp_no_urut_seq'::text),
							 '$pid', '$tmp', '$lid', '$tmp', '$bulan', '$tahun'
							)
						";
						$ok = $base->db->Execute($sql_insert_tabungan);
						if(!$ok){
							return false;
						}
						$rs_location->moveNext();
					}
				}
				if(!$ok){
					//$base->db->rollbackTrans();
					return false;
				}else{
					//$base->db->commitTrans();
				}
				
				$basic_salary = $base->dbGetOne("select data from p_person_komponen where pid='$pid' and kopid='2'");

				// hari cuti --> jumlah tabungan hari cuti yang akan dibayarkan bila dia standby pada bulan tertentu
				$hari_cuti = $akun->get_hari_cuti_bulan_ini($base, $pid, $bulan, $tahun);
				$hari_standby = $akun->get_hr_standby_bln_ini($base, $pid, $bulan, $tahun);

				if($hari_standby == 0){
					//echo	"if<br>";
					// jikalau bulan ini dia tidak punya standby, maka leave paymentnya = 0
					$leavepayment = 0;
					return true;
				}elseif($hari_standby > 0){
					$tmp = $hari_standby;	// buat nampung sisa hari cuti yang belom dibayar
					$total = 0;
					$totalrp = 0;
					// yang bulan ini engga diikut sertakan, soalnya tabungan yang untuk bulan ini sudah dimasukkan ke dlm database
					// kalo di ikut sertakan lagih, maka jadi dobel
					$arr = $akun->get_tabungan_hari_cuti($base, $pid, $bulan, $tahun, false);
					foreach($arr as $k=>$v){
						$lid = $v['lid'];
						$nourut = $v['nourut'];
						$dibayar = 0;
						$jumlah = 0;
						if($v['sisa'] < $tmp){	// sisa tabungan lebih kecil dari sisa yang harus dibayar maka, sisa tabungan ini habis dipake bayar kan
							$tmp -= $v['sisa'];
							$dibayar = $v['sisa'];
							$sql_update = "update leavepayment_tmp set jmlh_hr_sisa=0 where no_urut='$nourut'";
						}elseif($v['sisa'] >= $tmp){
							$dibayar = $tmp;
							$sql_update = "update leavepayment_tmp set jmlh_hr_sisa=jmlh_hr_sisa-$tmp where no_urut='$nourut'";
							$tmp = 0;
						}
						$ok = $base->db->Execute($sql_update);
						if($ok == ""){
							//die("didieu");
							return false;
						}
						$jumlah = $akun->get_leave_payment_per_location($base, $pid, 0, 0, $basic_salary, $lid, $dibayar);
						// tambahin jumlah leave paymentya
						$leavepayment += $jumlah;
						// INPUT KE DATABASE DI SINI
						$sql_byr_standby = "insert into p_person_salary_byr_standby
							(
								psbsid, psid, lid, jmlh_hr, jmlh_rp, bulan_bayar, tahun_bayar
							)
							values
							(
								nextval('public.p_person_salary_byr_standby_psbsid_seq'::text), 
								'$psid', '$lid', '$dibayar', '$jumlah', '$bulan', '$tahun'
							)
							";
						$ok = $base->db->Execute($sql_byr_standby);
						if(!$ok){
							break;
						}else{
							$ok = true;
							if($tmp == 0){
								break;
							}
						}
					}
//					echo	"elseif<br>";
					return $ok;
				}else{
//					echo	"else<br>";
					// KALO ENGGA ADA HARI CUTI & HARI STANDBY, MAKA GA NGAPA2 IN
					return true;
				}
			}
		}else{
			return false;
		}
	}/*}}}*/

	function sub_save_to_person_salary($base){/*{{{*/
		$pid = $this->get_var('pid');
		$bulan = $this->get_var('bulan');
		$tahun = $this->get_var('tahun');

		$name = ucwords($base->dbGetOne("select name_real || ' ' || name_family from person where pid='$pid'"));
		$name = trim($name);

		$base->db->beginTrans();
		$ok = $this->save_to_person_salary($base, $pid, $bulan, $tahun);
		if($ok === true){
			$base->db->commitTrans();
			//echo	"<body onload=document.location='?mod=payroll_transaksi&cmd=list_employee&bulan=$bulan&tahun=$tahun'>";
			$this->tpl = $base->getMessagePage("
					<script language=\"JavaScript\">
					window.opener.location.reload();
					window.alert(\"Salary For $name Has Been Saved\");
					window.close();
					</script>
			");
		}else{
			$base->db->rollbackTrans();
			$this->tpl = $base->getMessagePage("
					<script language=\"JavaScript\">
					history.back();
					window.alert(\"Salary For $name Has FAIL TO SAVE, Please check the connection\");
					</script>
			");
		}

	}/*}}}*/


	function sub_view_flow($base){/*{{{*/
		$akun = new akun();
		$tpl = $base->_get_tpl("payroll_transaksi.html");

		$pid =$this->get_var('pid');
		$bulan = $this->get_var('bulan');
		$tahun = $this->get_var('tahun');

		$sql			= "select * from person a, p_person_ptkp b where a.status_id=b.ppid AND a.pid='$pid'";
		$rs				= $base->dbquery($sql);
		$ptkp			= $rs->fields['jumlah'];

		$d = new dateparse();

		// assign palang judul
		$tpl->Assign(array(
					'NAME_REAL'		=> ucwords($rs->fields['name_real']),
					'NAME_MARGA'	=> ucwords($rs->fields['name_marga']),
					'NIK'					=> $base->dbGetOne("select nik from emp where pid='".$pid."'"),
					'PID'					=> $rs->fields['pid'],
					'STATUS'			=> $rs->fields['ptkp_code'],
					'VBULAN_DISP'	=> $d->namabulan[$bulan],
					'VTAHUN'			=> $tahun
					));

		// dapetin jumlah hari buat bulan yang ingin dicari
		$tanggalakhir = strftime("%d", mktime(0, 0, 0, ($bulan + 1), 0, $tahun));
		$jumlah_hari_bulan_ini = $tanggalakhir;

		/*
			 CHECK APAKAH PERSON_SALARY PERIODE BULAN DAN TAHUN INI SUDAH ADA DI TABEL, 
			 KALO UDAH :
			 AMBIL DATA LANGSUNG DARI TABEL DAN DARI TIMESHEETNYA, DISABLE TOMBOL SAVE TO PERSON TIMESHEETNYA,
			 KOMPONEN2 PREMI JAMSOSTEK JUGA NGAMBIL DARI TABEL SETUP JAMSOSTEK
			 TAPI KALO BELOM:
			 HITUNG PAKE RUMUS, ENABLE TOMBOL SAVENYA
			 KOMPONEN2 PREMI JAMSOSTEK YANG DITAMPILKAN BERUPA PREMI JAMSOSTEK YANG TERDAPAT DI DALAM TABEL PERSON_SALARY, DIMANA
			 MERUPAKAN KOMPONEN YANG SAAT ITU FIELD 'tampilkan' nya bernilai 't'
		 */

		$sql_check_person_salary = "select * from p_person_salary where pid='$pid' and bulan='$bulan' and tahun='$tahun'";
		$rs_check_person_salary = $base->db->Execute($sql_check_person_salary);

		//if($rs_check_person_salary->RecordCount() == 0){			// KALO ENGGA ADA: ITUNG PAKE RUMUS  
		if($rs_check_person_salary->fields['totalgaji'] == ""){			// KALO ENGGA ADA: ITUNG PAKE RUMUS  
			$disabled_save_to_person_salary = "";
			$disabled_person_timesheet = "";
			//$hasil_rumus = $this->get_salary_total($base, $pid, $bulan, $tahun);
			$hasil_rumus = $akun->get_salary_total($base, $pid, $bulan, $tahun);
			//print_r($hasil_rumus);

			$fixsalary 								= $hasil_rumus['basic_salary'];
			$jumlah_overtime					= $hasil_rumus['overtime'];
			$lebaran_bonus						= $hasil_rumus['thr'];
			$lebaran_bonus						= $rs_check_person_salary->fields['thr'];
			$jumlah_geographical_bonus= $hasil_rumus['geographical_bonus'];
			$pesangon									= $hasil_rumus['pesangon'];
			$leavepayment							= $hasil_rumus['leave_payment'];
			$tabungan_leavepayment		= $hasil_rumus['tabungan_leavepayment'];
			$foodallowance						= $hasil_rumus['foodallowance'];
			$premijamsostek						= $hasil_rumus['jamsostek_company'];
			$tunjangan_pajak					= $hasil_rumus['tunjangan_pajak'];
			$biayajabatan							= $hasil_rumus['biaya_jabatan'];
			$biayajabatan2						= $hasil_rumus['biaya_jabatan2'];
			$jamsostekindividu				= $hasil_rumus['jamsostek_individu'];
			$total_pengurang1					= $hasil_rumus['total_pengurang'];
			$total_pengurang2					= $hasil_rumus['total_pengurang2'];
			$total_pendapatan1				= $hasil_rumus['total_penambah'];//$hasil_rumus['totalpendapatan1'];
			$total_pendapatan2				= $hasil_rumus['total_pendapatan2'];
			$total_sebulan1						= $hasil_rumus['total_sebulan1'];
			$total_sebulan2 					= $hasil_rumus['total_sebulan2'];
			$total_setahun1						= $hasil_rumus['total_setahun1'];
			$total_setahun2						= $hasil_rumus['total_setahun2'];
			$ptkp											= $hasil_rumus['ptkp'];
			$pkp1											= $hasil_rumus['pkp1'];
			$pkp2											= $hasil_rumus['pkp2'];
			$pph21										= $hasil_rumus['pph21_setahun'];
			$pph21_sebulan						= $hasil_rumus['pph21_sebulan'];
			$pesangonaccrued					= $hasil_rumus['pesangon_accrued'];
			$thraccrued								= $hasil_rumus['thr_accrued'];
			//$thraccrued								= $rs_check_person_salary->fields['thraccrued']!="0"?$rs_check_person_salary->fields['thraccrued']:$hasil_rumus['thr_accrued'];

			$pph21_ditanggung					= $hasil_rumus['pph21_ditanggung'];
			$pph21_terutang						= $hasil_rumus['pph21_terutang'];

			$totalgaji								= $hasil_rumus['totalgaji'];
			$advance									= $hasil_rumus['advance'];

			//$jumlah_hari_bulan_ini		= $hasil_rumus['jumlahharibulan'];
			$basesalary								= $hasil_rumus['base_salary'];

			//PREMI JAMSOSTEK
			$sql_premijamsostek = "select * from p_jamsostek where jamsostektype='1' order by jamsostekid";
			$rs_premijamsostek = $base->db->Execute($sql_premijamsostek);
			if($rs_premijamsostek->EOF){
				$tpl->defineDynamicBlock('row2');
				$tpl->assign('row2', '');
			}else{
				$tpl->defineDynamicBlock('row2');
				while(!$rs_premijamsostek->EOF){
					$is_componentpph = $rs_premijamsostek->fields['is_componentpph'];
					$tampilkan			 = $rs_premijamsostek->fields['tampilkan'];
					if($tampilkan == 't'){	// yg 't' -> diTAMPILIN di halaman
						$prosentase = $rs_premijamsostek->fields['prosentase'];
						if($is_componentpph == 't'){	// yg 't' -> diIKUTSERTAKAN untuk dihitung ke pajak							
							//$premijamsostek += ($prosentase * $fixsalary) / 100;
							$nilaijamsostek = ($prosentase * $fixsalary) / 100;
							$tpl->assignDynamic('row2', array(
										'VJAMSOSTEKNAME'	=> $rs_premijamsostek->fields['jamsostekname'],
										'VPROSENTASE'			=> $prosentase . " %",
										'VNILAIJAMSOSTEK'	=> $nilaijamsostek
										));
							$tpl->parseConcatDynamic('row2');
						}else{												// yg bukan 't' -> diTAMPILKAN, tapi ENGGA DIHITUNG
							$nilaijamsostek = ($prosentase * $fixsalary) / 100;
							$tpl->assignDynamic('row2', array(
										'VJAMSOSTEKNAME'	=> $rs_premijamsostek->fields['jamsostekname'],
										'VPROSENTASE'			=> $prosentase . " %",
										'VNILAIJAMSOSTEK'	=> $nilaijamsostek
										));
							$tpl->parseConcatDynamic('row2');
						}
					}
					$rs_premijamsostek->MoveNext();
				}
			}				
		}else if($rs_check_person_salary->RecordCount() > 0){			// KALO UDAH ADA DITABEL PERSON_SALARY, MAKA AMBIL HASIL DARI PERSON SALARY AJAH
			$disabled_save_to_person_salary = "DISABLED";			
			$disabled_person_timesheet = "DISABLED";

			$fixsalary 								= $rs_check_person_salary->fields['salary'];
			$jumlah_overtime					= $rs_check_person_salary->fields['overtime'];
			$lebaran_bonus						= $rs_check_person_salary->fields['thr'];
			$jumlah_geographical_bonus= $rs_check_person_salary->fields['geographical'];
			$pesangon									= $rs_check_person_salary->fields['pesangon'];
			$leavepayment							= $rs_check_person_salary->fields['leavepayment'];
			$foodallowance						= $rs_check_person_salary->fields['foodallowance'];
			$premijamsostek						= $rs_check_person_salary->fields['jamsostekcompany'];
			$tunjangan_pajak					= $rs_check_person_salary->fields['tunjanganpajak'];
			$biayajabatan							= $rs_check_person_salary->fields['biayajabatan1'];
			$biayajabatan2						= $rs_check_person_salary->fields['biayajabatan2'];
			$jamsostekindividu				= $rs_check_person_salary->fields['jamsostekindividu'];
			$total_pengurang1					= $rs_check_person_salary->fields['totalpengurang1'];
			$total_pengurang2					= $rs_check_person_salary->fields['totalpengurang2'];
			$total_pendapatan1				= $rs_check_person_salary->fields['totalpendapatan1'];
			$total_pendapatan2				= $rs_check_person_salary->fields['totalpendapatan2'];
			$total_sebulan1						= $rs_check_person_salary->fields['totalsebulan1'];
			$total_sebulan2 					= $rs_check_person_salary->fields['totalsebulan2'];
			$total_setahun1						= $rs_check_person_salary->fields['totalsetahun1'];
			$total_setahun2						= $rs_check_person_salary->fields['totalsetahun2'];
			$ptkp											= $rs_check_person_salary->fields['ptkp'];
			$pkp1											= $rs_check_person_salary->fields['pkp1'];
			$pkp2											= $rs_check_person_salary->fields['pkp2'];
			$pph21										= $rs_check_person_salary->fields['pphsetahun'];
			$pph21_sebulan						= $rs_check_person_salary->fields['pphsebulan'];

			$pph21_ditanggung					= $rs_check_person_salary->fields['pph21_ditanggung'];
			$pph21_terutang						= $rs_check_person_salary->fields['pph21_terutang'];

			$totalgaji								= $rs_check_person_salary->fields['totalgaji'];
			$advance									= $rs_check_person_salary->fields['advance'];

			$basesalary								= $rs_check_person_salary->fields['basesalary'];


			// KOMPONENT JAMSOSTEK
			$jcc[11]									= $rs_check_person_salary->fields['jkkk1company'];
			$jcc[12]									= $rs_check_person_salary->fields['jkkk2company'];
			$jcc[13]									= $rs_check_person_salary->fields['jkkk3company'];
			$jcc[14]									= $rs_check_person_salary->fields['jkkk4company'];
			$jcc[15]									= $rs_check_person_salary->fields['jkkk5company'];
			$jcc[16]									= $rs_check_person_salary->fields['jkcompany'];
			$jcc[17]									= $rs_check_person_salary->fields['jhtcompany'];
			$leavepayment							= $rs_check_person_salary->fields['leavepayment'];
			$pesangonaccrued					= $rs_check_person_salary->fields['pesangonaccrued'];
			$thraccrued								= $rs_check_person_salary->fields['thraccrued'];

			// PREMI JAMSOSTEK
			$tpl->defineDynamicBlock('row2');
			for($i = 11; $i <= 17; $i++){
				if($jcc[$i] != "0"){
					$nilaijamsostek = ($jcc[$i] * $fixsalary) / 100;
					$tpl->assignDynamic('row2', array(
								'VJAMSOSTEKNAME'	=> $base->dbGetOne("select jamsostekname from p_jamsostek where jamsostekid='$i'"),
								'VPROSENTASE'			=> $jcc[$i] . " %",
								'VNILAIJAMSOSTEK'	=> $nilaijamsostek
								));
					$tpl->parseConcatDynamic('row2');
				}
			}
		}

		//PESANGONACCRUED
		$pesangonaccruedrupiah = ($fixsalary * $pesangonaccrued) / 12;
		/*
		//OVERTIME
		//$sql_overtime = "select * from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and is_overtime='t'";
		$sql_overtime = "select * from p_person_timesheet where pid='$pid' and periode='$bulan' and periodetahun='$tahun' and is_overtime='t'";
		$rs_overtime = $base->db->Execute($sql_overtime);
		$tpl->defineDynamicBlock('row1');
		if($rs_overtime->EOF){
		$tpl->Assign('row1', '');
		$tpl->Assign(array(
		'VTANGGAL'									=> $base->getLang(''),
		'VLOCATION_OVERTIME'				=> $base->getLang(''),
		'VNILAI_LOCATION_OVERTIME'	=> $base->getLang('')
		));
		}else{
		while(!$rs_overtime->EOF){
		$tpl->assignDynamic('row1', array(
		'VTANGGAL'								=> $rs_overtime->fields['tanggal']."/".$rs_overtime->fields['bulan']."/".$rs_overtime->fields['tahun'],
		'VLOCATION_OVERTIME'			=> $base->dbGetOne("select lname from p_location where lid='".$rs_overtime->fields['lid']."'"),
		'VNILAI_LOCATION_OVERTIME'=> $rs_overtime->fields['jumlah'] . " jam"
		));
		$tpl->parseConcatDynamic('row1');
		$rs_overtime->MoveNext();
		}
		}
		 */
		//OVERTIME
		//$href = "?mod=payroll_payroll_transaksi_popup&cmd=view_detail_overtime&pid=$pid&tahun=$tahun&bulan=$bulan";
		$checked = $base->dbGetOne("select count(pid) from p_person_timesheet where pid='".$pid."' and is_overtime='t' and periode='$bulan' and periodetahun='$tahun'");
		$checked = $checked>0 ? "checked":"";
		$href = "?mod=payroll_otime_popup&cmd=detail_overtime&pid=$pid&bulan=$bulan&tahun=$tahun&checked=$checked";
		$tpl->assign(array(
					'VTANGGAL'	=> "<a href=\"$href\" onClick=\"NewWindow(this.href, '', 600, 500, 'yes');return false;\">View Detail</a>",
					'VLOCATION_OVERTIME'			=> "",
					'VNILAI_LOCATION_OVERTIME'=> ""
					));

		// GEOGRAPHICAL BONUS
		$href = "?mod=payroll_payroll_transaksi_popup&cmd=view_detail_geographical&pid=$pid&tahun=$tahun&bulan=$bulan&basesalary=$basesalary";
		$tpl->assign(array(
					'VLOCATION'	=> "<a href=\"$href\" onClick=\"NewWindow(this.href, '', 600, 500, 'yes');return false;\">View Detail</a>",
					'VNILAI'		=> "",
					));

		/*			
		//GEOGRAPHICAL BONUS, ambil komponen2 geographical bonus, dan persentasenya untuk saat itu, untuk ditampilkan di detail;
		$sql_geographical = "select * from p_person_timesheet where pid='$pid' and periode='$bulan' and periodetahun='$tahun' and is_overtime='f'";
		$rs_geographical = $base->db->Execute($sql_geographical);
		$tpl->defineDynamicBlock('row');
		if($rs_geographical->EOF){
		$tpl->Assign('row', '');
		$tpl->Assign(array(
		'VLOCATION'	=> $base->getLang(''),
		'VNILAI'		=> $base->getLang('')
		));
		}else	if(!$rs_geographical->EOF){		
		while(!$rs_geographical->EOF){
		//$jam_geographical += $rs_geographical->fields[4];
		$lid = $rs_geographical->fields[5];
		$curr_jam = $rs_geographical->fields[4];

		$sql_location = "select * from p_location where lid = '$lid'";
		$rs_location = $base->db->Execute($sql_location);
		$location_name = $rs_location->fields[2];
		// ngambil persentasenya langsung dari p_person_timesheet ajah, soalnya setiap kali nge-save ke sana, datanya jg diikut sertakan
		$location_percentage = $rs_geographical->fields['persentase'] / 100;
		$jumlah_hari_periode_ini = $akun->get_jumlah_hari_bulan_ini($bulan, $tahun);
		$jumlah_tempat_ini = (($location_percentage * $basesalary) * ($curr_jam / $jumlah_hari_periode_ini));

		$tpl->assignDynamic('row',array(
		'VLOCATION'	=> $location_name,
		'VNILAI'		=> "Rp. " . number_format(round($jumlah_tempat_ini), 2, ",", ".")
		));
		$tpl->parseConcatDynamic('row');

		$rs_geographical->MoveNext();
		}
		}	
		 */
		$fungsi_leavepayment = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='9'");
		if($fungsi_leavepayment == 1){
			$haricuti = $akun->get_hari_cuti_bulan_ini($base, $pid, $bulan, $tahun);
			$jmlh_standby = 0;
		}elseif($fungsi_leavepayment == 2){
			if($rs_check_person_salary->RecordCount() <= 0){	// salary untuk person ini belom masuk
				$arr_tmp = $akun->get_jmlh_bayar_standby($base, $pid, $bulan, $tahun);
				$jmlh_standby_bayar = $arr_tmp['hari'];
				$leavepayment_standby = $arr_tmp['rupiah'];
				$detail_standby_byr= "<a href=\"?mod=payroll_payroll_transaksi_popup&cmd=view_detail_bayar_standby&pid=$pid&bulan=$bulan&tahun=$tahun\" onClick=\"NewWindow(this.href, '', 500, 300, 'yes');return false;\">View Detail</a>";
			}else{
				$psid = $rs_check_person_salary->fields['psid'];
				$tmp = $akun->get_salary_komponen($base, $pid, $bulan, $tahun);
				$leavepayment = $tmp['leave_payment'];
				$jmlh_standby_bayar = $base->dbGetOne("select jmlh_hr from p_person_salary_byr_standby where psid='$psid'");
				$leavepayment_standby = $base->dbGetOne("select jmlh_rp from p_person_salary_byr_standby where psid='$psid'");
				$jmlh_standby_bayar = $jmlh_standby_bayar=="" ? "0":$jmlh_standby_bayar;
				$leavepayment_standby = $leavepayment_standby=="" ? "0":$leavepayment_standby;
				$detail_standby_byr = "<i>Detail No Available</i>";
			}
			//$haricuti = $leavepayment=="0"?"0":($leavepayment==""?"0":$haricuti);
			// JUMLAH HARI STANDBY DI BULAN INI
			//==============================================================================================
			$jmlh_standby = $akun->get_hr_standby_bln_ini($base, $pid, $bulan, $tahun);
			$haricuti = $akun->get_hari_cuti_bulan_ini($base, $pid, $bulan, $tahun);
			$detail_hari_cuti = "<a href=\"?mod=payroll_payroll_transaksi_popup&cmd=view_detail_leavepayment&pid=$pid&bulan=$bulan&tahun=$tahun\" onClick=\"NewWindow(this.href, '', 500, 300, 'yes');return false;\">View Detail</a>";
			

			$jmlh_tabungan = $akun->get_jmlh_tabungan_hr_cuti($base, $pid, $bulan, $tahun, true);


		}else{
			$haricuti = 0;
			$jmlh_standby = 0;
		}
		//$totalbulankerja = $hasil_rumus['totalbulankerja'];
		$totalbulankerja = $akun->get_total_bulan_kerja_emp($base, $pid, $bulan, $tahun);
		//echo	"<h1>yeuh oge: " . $jumlah_geographical_bonus . "</h1>";

		// check, apakah person ini sudah diaccrued ato belom, jikalau belom, maka checkboxnya di disabled
		$approved = $base->dbGetOne("select count(pid) from p_person_timesheet_approved where pid='{$pid}' and periode='$bulan' and periodetahun='$tahun' and approved='t'");
		if($approved <= 0){
			$disabled_save_to_person_salary = "disabled";
		}

		// authorization
		if($_SESSION['userdata']->is_admin == 's' || $_SESSION['userdata']->is_admin == 't')
		{
			// use default from atas
		}
		else
		{
			$disabled_save_to_person_salary = "disabled";
		}

		$tpl->Assign(array(
					'VBASICSALLARY'				=> "Rp. " . number_format($fixsalary == "" ? "0":$fixsalary, 2, ",", "."),
					'VSALLARY'						=> "Rp. " . number_format($basesalary == "" ? "0":$basesalary, 2, ",", "."),
					'VOVERTIME'						=> "Rp. " . number_format($jumlah_overtime == "" ? "0":$jumlah_overtime, 2, ",", "."),
					'VTHR'								=> "Rp. " . number_format($lebaran_bonus == "" ? "0":$lebaran_bonus, 2, ",", "."),
					'VLAMAKERJA'					=> $base->getLang("Lama Kerja : ") . $totalbulankerja . " bulan<br>",
					'VTHRACCRUED'					=> "Rp. " . number_format($thraccrued, 2, ",", "."),
					'VGEOGRAPHICALBONUS'	=> "Rp. " . number_format($jumlah_geographical_bonus == "" ? "0":$jumlah_geographical_bonus, 2, ",", "."),
					'VPESANGON'						=> "Rp. " . number_format($pesangon == "" ? "0":$pesangon, 2, ",", "."),
					'VPESANGONACCRUED'		=> "Rp. " . number_format($pesangonaccruedrupiah == "" ? "0":$pesangonaccruedrupiah, 2, ",", "."),
					'VPENGALIPESANGON'		=> "(".($pesangonaccrued == "" ? "0":$pesangonaccrued)." x Base Salary / 12)",
					'VLEAVEPAYMENT'				=> "Rp. " . number_format($leavepayment == "" ? "0":$leavepayment, 2, ",", "."),
					'VLEAVEPAYMENT_STANDBY'	=> "Rp. " . number_format($leavepayment_standby == "" ? "0":$leavepayment_standby, 2, ",", "."),
					'STANDBY_DAY'					=> $jmlh_standby=="" ? "0":$jmlh_standby,
					'STANDBY_BYR'					=> $jmlh_standby_bayar=="" ? "0":$jmlh_standby_bayar,
					'DETAIL_STANDBY_BYR'	=> $detail_standby_byr,
					'VHARICUTI'						=> ($haricuti == "" ? "0":$haricuti) . " hari",
					'DETAIL_HARI_CUTI'		=> $detail_hari_cuti,
					'VFOODALLOWANCE'			=> "Rp. " . number_format($foodallowance == "" ? "0":$foodallowance, 2, ",", "."),
					'VPREMIJAMSOSTEK'			=> "Rp. " . number_format($premijamsostek == "" ? "0":$premijamsostek, 2, ",", "."),
					'VTUNJANGANPAJAK'			=> "Rp. " . number_format($tunjangan_pajak == "" ? "0":$tunjangan_pajak, 2, ",", "."),
					'VTOTPENDAPATAN1'			=> "Rp. " . number_format($total_pendapatan1 == "" ? "0":$total_pendapatan1, 2, ",", "."),
					'VTOTPENDAPATAN2'			=> "Rp. " . number_format($total_pendapatan2 == "" ? "0":$total_pendapatan2, 2, ",", "."),

					'VBIAYAJABATAN'			=> "Rp. " . number_format($biayajabatan == "" ? "0":$biayajabatan, 2, ",", "."),
					'VBIAYAJABATAN2'		=> "Rp. " . number_format($biayajabatan2 == "" ? "0":$biayajabatan2, 2, ",", "."),
					'VJAMSOSTEKINDIVIDU'=> "Rp. " . number_format($jamsostekindividu == "" ? "0":$jamsostekindividu, 2, ",", "."),
					'VADVANCE'					=> "Rp. " . number_format($advance == "" ? "0":$advance, 2, ",", "."),
					'VTOTPENGURANG1'		=> "Rp. " . number_format($total_pengurang1 == "" ? "0":$total_pengurang1, 2, ",", "."),
					'VTOTPENGURANG2'		=> "Rp. " . number_format($total_pengurang2 == "" ? "0":$total_pengurang2, 2, ",", "."),


					'VTOTALSEBULAN'	=> "Rp. " . number_format($total_sebulan1 == "" ? "0":$total_sebulan1, 2, ",", "."),
					'VTOTALSEBULAN2'=> "Rp. " . number_format($total_sebulan2 == "" ? "0":$total_sebulan2, 2, ",", "."),
					'VTOTALSETAHUN'	=> "Rp. " . number_format($total_setahun1 == "" ? "0":$total_setahun1, 2, ",", "."),
					'VTOTALSETAHUN2'=> "Rp. " . number_format($total_setahun2 == "" ? "0":$total_setahun2, 2, ",", "."),

					'VPTKP'					=> "Rp. " . number_format($ptkp == "" ? "0":$ptkp, 2, ",", "."),
					'VPKP'					=> "Rp. " . number_format($pkp1 == "" ? "0":$pkp1, 2, ",", "."),
					'VPKP2'					=> "Rp. " . number_format($pkp2 == "" ? "0":$pkp2, 2, ",", "."),
					'VPPH21SETAHUN'	=> "Rp. " . number_format($pph21 == "" ? "0":$pph21, 2, ",", "."),
					'VPPH21SEBULAN'	=> "Rp. " . number_format($pph21_sebulan == "" ? "0":$pph21_sebulan, 2, ",", "."),

					'VPPH21DITANGGUNG'	=> "Rp. " . number_format($pph21_ditanggung == "" ? "0":$pph21_ditanggung, 2, ",", "."),
					'VPPH21TERUTANG'		=> "Rp. " . number_format($pph21_terutang == "" ? "0":$pph21_terutang, 2, ",", "."),

					'HALAMANMANA'		=> $this->get_var('halamanmana'),

					'DISABLED_SAVE_TO_PERSON_SALARY'	=> $disabled_save_to_person_salary,
					'DISABLED_PERSON_TIMESHEET'				=> $disabled_person_timesheet
		));
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_view_detail_overtime($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_transaksi_detail_overtime.html");
		$pid = $this->get_var("pid");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");

		$d = new DateParse();

		$tpl->assign(array(
					'NAME'	=> $base->dbGetOne("select name_real from person where pid='$pid'"),
					'MONTH'	=> $d->monthname[$bulan],
					'YEAR'	=> $tahun,
					));

		//OVERTIME
		//$sql_overtime = "select * from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and is_overtime='t'";
		$sql_overtime = "select * from p_person_timesheet where pid='$pid' and periode='$bulan' and periodetahun='$tahun' and is_overtime='t'";
		$rs_overtime = $base->db->Execute($sql_overtime);
		$tpl->defineDynamicBlock('row1');
		if($rs_overtime->EOF){
			$tpl->Assign('row1', '<td align=center bgcolor=\"#F5F5F5\">No Record For This Periode</td>');
			$tpl->Assign(array(
						'VTANGGAL'									=> $base->getLang(''),
						'VLOCATION_OVERTIME'				=> $base->getLang('No Overtime Data For This Employee'),
						'VNILAI_LOCATION_OVERTIME'	=> $base->getLang('')
						));
		}else{
			while(!$rs_overtime->EOF){
				$tpl->assignDynamic('row1', array(
							'VTANGGAL'								=> $rs_overtime->fields['tanggal']." ".$d->namabulan[$rs_overtime->fields['bulan']]." ".$rs_overtime->fields['tahun'],
							'VLOCATION_OVERTIME'			=> $base->dbGetOne("select lname from p_location where lid='".$rs_overtime->fields['lid']."'"),
							'VNILAI_LOCATION_OVERTIME'=> $rs_overtime->fields['jumlah'] . " jam"
							));
				$tpl->parseConcatDynamic('row1');
				$rs_overtime->MoveNext();
			}
		}		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_view_detail_geographical($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_transaksi_detail_geographical.html");
		$akun = new akun();
		$d = new DateParse();

		$pid = $this->get_var("pid");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$basesalary= $this->get_var("basesalary");

		$tpl->assign(array(
					'NAME'	=> $base->dbGetOne("select name_real from person where pid='$pid'"),
					'MONTH'	=> $d->monthname[$bulan],
					'YEAR'	=> $tahun,
					));		


		//GEOGRAPHICAL BONUS, ambil komponen2 geographical bonus, dan persentasenya untuk saat itu, untuk ditampilkan di detail;
		$sql_geographical = "
			select * from p_person_timesheet where pid='$pid' and periode='$bulan' and periodetahun='$tahun' and is_overtime='f' order by lid
			";
		$rs_geographical = $base->db->Execute($sql_geographical);
		$tpl->defineDynamicBlock('row1');
		if($rs_geographical->EOF){
			$tpl->Assign('row1', '<td align=center bgcolor="#F5F5F5">No Record For This Periode</td>');
			$tpl->Assign(array(
						'VLOCATION'	=> $base->getLang(''),
						'VNILAI'		=> $base->getLang('')
						));
		}else	if(!$rs_geographical->EOF){		
			while(!$rs_geographical->EOF){
				$counter++;
				$bgcolor = $counter%2==1 ? "#CCCCCC":"#F5F5F5";
				//$jam_geographical += $rs_geographical->fields[4];
				$lid = $rs_geographical->fields[5];
				$curr_jam = $rs_geographical->fields[4];

				$sql_location = "select * from p_location where lid = '$lid'";
				$rs_location = $base->db->Execute($sql_location);

				$location_name = $rs_location->fields[2];
				// ngambil persentasenya langsung dari p_person_timesheet ajah, soalnya setiap kali nge-save ke sana, datanya jg diikut sertakan
				$location_percentage = $rs_geographical->fields['persentase'] / 100;

				$jumlah_hari_periode_ini = $akun->get_jumlah_hari_bulan_ini($bulan, $tahun);
				$jumlah_tempat_ini = (($location_percentage * $basesalary) * ($curr_jam / $jumlah_hari_periode_ini));
				$tpl->assignDynamic('row1',array(
							'VBGCOLOR'		=> $bgcolor,
							'VLOCATION'	=> $location_name,
							'VNILAI'		=> "Rp. " . number_format(round($jumlah_tempat_ini), 2, ",", ".")
							));
				$tpl->parseConcatDynamic('row1');

				$rs_geographical->MoveNext();
			}
		}	
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_view_detail_leavepayment($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_transaksi_detail_leavepayment.html");
		$tpl->defineDynamicBlock('row');

		$pid = $this->get_var("pid");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");

		$akun = new akun();
		
		$tpl->assign(array(
					'LOCATION'	=> "Location",
					'HARICUTI'	=> "Day Off For This Location",
		));

		$sql = "select distinct(lid) from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and is_overtime='f' order by lid";
		$rs = $base->db->Execute($sql);
		if($rs->EOF){
			$tpl->assign(array(
						"row"		=> "<tr bgcolor=\"dddddd\"><td align=\"center\" colspan=\"3\"><i>No Data Available</i></td></tr>",
						"TOTAL"	=> "",
						"VTOTAL"=> "",
						'ROUND'	=> "",
						'VROUND'=> ""
			));
		}else{
			$total_hr_cuti = 0;
			while(!$rs->EOF){
				$lid = $rs->fields['lid'];
				$tmp = $akun->get_hari_cuti_per_location($base, $pid, $bulan, $tahun, $lid);
				$tpl->assignDynamic("row", array(
							'VLOCATION'	=> $base->dbGetOne("select lname from p_location where lid='$lid'"),
							'VHARICUTI'	=> $tmp,
				));
				$total_hr_cuti += $tmp;
				$tpl->parseConcatDynamic("row");
				$rs->moveNext();
			}
			$tpl->assign(array(
						'TOTAL'	=> "Total Day Off Collected From This Month:",
						'VTOTAL'=> $total_hr_cuti . " Day(s)",
						'ROUND'	=> "Rounded Up:",
						'VROUND'=> round($total_hr_cuti) . " Day(s)",
			));
		}
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_view_detail_bayar_standby($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_transaksi_detail_bayarstandby.html");
		$tpl->defineDynamicBlock("row");

		$akun = new akun();
		$pid = $this->get_var("pid");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$basic_salary = $base->dbGetOne("select data from p_person_komponen where pid='$pid' and kopid='2'");

		// hari cuti --> jumlah tabungan hari cuti yang akan dibayarkan bila dia standby pada bulan tertentu
		$hari_cuti = $akun->get_hari_cuti_bulan_ini($base, $pid, $bulan, $tahun);
		$hari_standby = $akun->get_hr_standby_bln_ini($base, $pid, $bulan, $tahun);
		$tpl->assign(array(
				'VSTANDBY'	=> $hari_standby . " Day(s)",
				'LOCATION'	=> "Location",
				'JMLHHARI'	=> "Days",
				'JMLH'			=> "Rupiahs",
		));

		if($hari_standby > 0){
			$tmp = $hari_standby;	// buat nampung sisa hari cuti yang belom dibayar
			$total = 0;
			$totalrp = 0;
			$arr = $akun->get_tabungan_hari_cuti($base, $pid, $bulan, $tahun, true);
			if(count($arr) > 0){
				foreach($arr as $k=>$v){
					$lid = $v['lid'];
					$dibayar = 0;
					$jumlah = 0;

					if($v['sisa'] < $tmp){
						$tmp -= $v['sisa'];
						$dibayar = $v['sisa'];
					}elseif($v['sisa'] >= $tmp){
						$dibayar = $tmp;
						$tmp = 0;
					}
					$jumlah = $akun->get_leave_payment_per_location($base, $pid, 0, 0, $basic_salary, $lid, $dibayar);
					$total += $dibayar;
					$totalrp += $jumlah;
					$tpl->assignDynamic("row", array(
								'VLOCATION'	=> $base->dbGetOne("select lname from p_location where lid='$lid'"),
								'VJMLHHARI'	=> $dibayar,
								'VJMLH'			=> "Rp. " . number_format($jumlah, 2, ',', '.'),
								));
					$tpl->parseConcatDynamic("row");
					if($tmp == 0){
						break;
					}
				}
				$tpl->assign(array(
							'TOTAL'		=> "Total Standby Paid",
							'VTOTAL'	=> $total . " Day(s)",
							'VTOTALRP'=> "Rp. " . number_format($totalrp, 2, ',', '.'),
				));
			}else{
				$tpl->assign(array(
							'row'			=> "<tr bgcolor=\"dddddd\"><td colspan=\"3\" align=\"center\"><i>No Data Available</i></td></tr>",
							'TOTAL'		=> "Total Standby Paid",
							'VTOTAL'	=> "0 Day(s)",
							'VTOTALRP'=> "Rp. 0, 00"
				));
			}
		}else{
			if($hari_cuti <= 0){
				$message = "No Day Off For This Employee";
			}elseif($hari_standby <= 0){
				$message = "No Standby For This Employee";
			}
			$tpl->assign(array(
						'row'			=> "<tr bgcolor=\"dddddd\"><td colspan=\"3\" align=\"center\"><i>$message</i></td></tr>",
						'TOTAL'		=> "",
						'VTOTAL'	=> "",
						'VTOTALRP'=> "",
			));
		}
		$this->tpl = $tpl;
	}/*}}}*/
	/*	sub_add_transaksi
	 *	buat NAMPILIN halaman tambah data person transaksi
	 */
	function sub_add_transaksi($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_inputpayroll_transaksi.html");
		$pphtid = $this->get_var('pphtid');
		$min_num = $this->get_var('min_num');
		$max_num = $this->get_var('max_num');
		$prosentase = $this->get_var('prosentase');
		$status = $this->get_var('status');

		$tpl->Assign(array(
					'PPHTID'		=> $base->getLang($pphtid),

					'MIN_VAL'		=> $base->getLang('Minimum Value'),
					'MAX_VAL'		=> $base->getLang('Maximum Value'),
					'PROSENTASE'=> $base->getLang('Prosentase')
					));

		if($status == 'addnew'){
			$tpl->Assign(array(
						'STATUS'			=> $base->getLang('addnew'),
						'PPHTID'			=> $base->getLang(''),
						'VMIN_VAL'		=> $base->getLang(''),
						'VMAX_VAL'		=> $base->getLang(''),
						'VPROSENTASE'	=>$base->getLang('')
						));
		}
		else if($status == 'edit'){
			$sql = "select * from p_transaksi_tarif where pphtid = '$pphtid'";
			$rs = $base->db->Execute($sql);

			$tpl->Assign(array(
						'STATUS'			=> $base->getLang('edit'),

						'PPHTID'			=> $rs->fields('pphtid'),
						'VMIN_VAL'		=> $rs->fields('min_num'),
						'VMAX_VAL'		=> $rs->fields('max_num'),
						'VPROSENTASE'	=>$rs->fields('prosentase')
						));
		}

		$this->tpl=$tpl;
	}/*}}}*/

	/*	sub_act_add_transaksi
	 *	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	 *	fungsi ini berfungsi buat nge-insert + nge-update record
	 */
	function sub_act_add_transaksi($base){/*{{{*/
		$pphtid = $this->get_var('pphtid');
		$status = $this->get_var('status');
		$min_val = $this->get_var('min_val');
		$max_val = $this->get_var('max_val');
		$prosentase = $this->get_var('prosentase');
		$submit = $this->get_var('Submit');

		if($submit == 'Cancel'){
			// do nothing
		}
		else if($submit == 'Save'){
			if($status == 'addnew'){
				$sql = "insert into p_transaksi_tarif values(nextval('public.p_transaksi_tarif_pphtid_seq'::text), '$min_val', '$max_val', '$prosentase')";
				if($base->db->Execute($sql) === false){
					print 'error inserting : '.$base->db->ErrorMsg(	);
				}
			}
			else if($status == 'edit'){
				$sql = "update p_transaksi_tarif set min_num = '$min_val', max_num='$max_val', prosentase = '$prosentase' where pphtid = '$pphtid'";
				if($base->db->Execute($sql) === false){
					print 'error updating : '.$base->db->ErrorMsg(	);
				}
			}
		}

		echo	"<body onLoad=document.location='?mod=payroll_transaksi&cmd=list_transaksi'>";
	}

	/*	sub_edit_delete_transaksi
	 *	kalo $status = 'E', maka:
	 *		nyiapin halaman 'inputtransaksi' menjadi halaman 'edittransaksi'
	 *	kalo $status = 'D', maka:
	 *		ngedelete record yang mau didelete
	 */
	function sub_delete_transaksi($base){
		$pphtid = $this->get_var('pphtid');
		$sql = "delete from p_transaksi_tarif where pphtid = '$pphtid'";
		$base->db->Execute($sql);

		echo	"<body onload=document.location='?mod=payroll_transaksi&cmd=list_transaksi'>";
	}/*}}}*/

	function sub_change_base_salary($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_changebasesalary.html");
		$pid = $this->get_var("pid");

		// base salary == kopid='1'

		$tpl->assign(array(
					'NIK'			=> "NIK",
					'NAME'		=> "Name",
					'PREVSAL'	=> "Current Basic Salary",
					'NEWSAL'	=> "Enter New Salay",

					'PID'			=> $pid,
					'VNIK'		=> $base->dbGetOne("select nik from emp where pid='$pid'"),
					'VNAME'		=> ucwords($base->dbGetOne("Select name_real ||' '|| name_family from person where pid='$pid'")),
					//'VPREVSAL'=> "Rp. " . number_format($base->dbGetOne("Select data from p_person_komponen where pid='$pid' and kopid='1'"), 2, ",", "."),
					'VPREVSAL'=> "Rp. " . number_format($base->dbGetOne("Select data from p_person_komponen where pid='$pid' and kopid='2'"), 2, ",", "."),
					'VNEWSAL'	=> $base->dbGetOne("Select data from p_person_komponen where pid='$pid' and kopid='2'"),

					'VPREVNAMA'		=> $this->get_var("nama"),
					'VPREVNIK'		=> $this->get_var("nik"),
					'VPREVBULAN'	=> $this->get_var("bulan"),
					'VPREVTAHUN'	=> $this->get_var("tahun")
					));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_change_base_salary($base){/*{{{*/
		$pid = $this->get_var("pid");
		$salary = intval($this->get_var("salary"));
		$nik = $this->get_var("nik");
		$nama = $this->get_var("nama");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");

		//$sql = "update p_person_komponen set data='$salary' where pid='$pid' and kopid='1'";
		$sql = "update p_person_komponen set data='$salary' where pid='$pid' and kopid='2'";
		$base->db->Execute($sql);
		/*$this->tpl = $base->getMessagePage($base->getLang('').'<SCRIPT 	LANGUAGE="JavaScript">window.alert("Data Successfuly Updated");window.close();window.opener.location.replace("?mod=payroll_transaksi&cmd=list_employee&pid='.$pid.'&bulan='.$bulan.'&tahun='.$tahun.'&nama='.$nama.'&nik='.$nik.'");</script>');*/
		$this->tpl = $base->getMessagePage('<SCRIPT LANGUAGE="JavaScript">window.alert("Data Successfuly Updated");window.close();window.opener.location.reload();</script>');
	}/*}}}*/

	function sub_set_advance($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_changeadvance.html");
		$pid = $this->get_var("pid");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");

		$jumlah = $base->dbGetOne("select jumlah from p_bayar_advance where pid='$pid' and tahun='$tahun' and bulan='$bulan'");

		$udahdibayar = $base->dbGetOne("select sum(cast(advance as decimal)) from p_person_salary where pid='$pid'");
		$udahdibayar = $udahdibayar==""?"0":$udahdibayar;

		$total = $base->dbGetOne("select sum(jumlah) from p_person_advance where pid='$pid'");
		$total = $total==""?"0":$total;
		if($total == 0){	// jika person ini tidak punya advance, maka disabled inputnya
			$disable_input = "disabled";
		}else{
			$disable_input = "";
		}
		//$total = $total - $udahdibayar;

		$tpl->assign(array(
					'NIK'	=> "NIK",
					'NAME'=> "Name", 
					'SUBTOTAL'=> "Total Advance For This Month",
					'TOTAL'		=> "Total All Advance For This Employee",
					//'ADV'			=> "Pembayaran Advance Bulan Ini",
					'ADV'			=> "Payment Advance For This Month",
					'ADVANCE'	=> "Set Advance Payment For This Month",

					'DISABLED_INPUT'=> $disable_input,

					'PID'			=> $pid,
					'VNIK'		=> $base->dbGetOne("select nik from emp where pid='$pid'"),
					'VNAME'		=> ucwords($base->dbGetOne("Select name_real ||' '|| name_family from person where pid='$pid'")),
					'VSUBTOTAL'=> "Rp. " . number_format($base->dbGetOne("Select sum(jumlah) from p_person_advance where pid='$pid' and periode='$bulan'"), 2, ",", "."),
					'VTOTAL'	=> "Rp. " . number_format($total, 2, ",", "."),
					'VADV'		=> "Rp. " . number_format($jumlah, 2, ",", "."),
					'VADVANCE'=> $jumlah==""?"0":$jumlah,

					'VPREVNAMA'		=> $this->get_var("nama"),
					'VPREVNIK'		=> $this->get_var("nik"),
					'VPREVBULAN'	=> $this->get_var("bulan"),
					'VPREVTAHUN'	=> $this->get_var("tahun")
						));

					$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_set_advance($base){/*{{{*/
		$pid = $this->get_var("pid");
		$advance = intval($this->get_var("advance"));
		$nik = $this->get_var("nik");
		$nama = $this->get_var("nama");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");


		$sql_delete = "delete from p_bayar_advance where pid='$pid' and bulan='$bulan' and tahun='$tahun'";
		$base->db->Execute($sql_delete);

		$sql = "insert into p_bayar_advance(badvid, bulan, tahun, jumlah, pid) values(
			nextval('public.p_bayar_advance_badvid_seq'::text), '$bulan', '$tahun', '$advance', '$pid'
			)";
		$base->db->Execute($sql);

		$this->tpl = $base->getMessagePage($base->getLang('').'<SCRIPT 	LANGUAGE="JavaScript">window.alert("Data Successfuly Updated");window.close();window.opener.location.replace("?mod=payroll_transaksi&cmd=list_employee&pid='.$pid.'&bulan='.$bulan.'&tahun='.$tahun.'&nama='.$nama.'&nik='.$nik.'");</script>');
	}/*}}}*/

	function sub_change_payment($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_changepayment.html");
		$pid = $this->get_var("pid");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");

		$empid = $base->dbGetOne("select empid from emp where pid='$pid'");

		// check, apakah bulan ini sudah diset ato belom 
		$baccid_blnini = $base->dbGetOne("select baccid from p_bank_account_bln_ini where empid='$empid' and bulan='$bulan' and tahun='$tahun'");

		if($baccid_blnini == ""){	// kalo belom, ambil nilai defaultnya di tabel emp
			$baccid_blnini = $base->dbGetOne("select baccountid from emp where empid='$empid'");
		}

		if($baccid_blnini != "cash"){
			$bankid = $base->dbGetOne("select bankid from p_bank_account where baccountid='$baccid_blnini'");
			$bank = $base->dbGetOne("select bank_name || ' ' || bank_cabang from p_bank where bankid = '$bankid'");
			$accno = ", " . $base->dbGetOne("select account_no from p_bank_account where baccountid='$baccid_blnini'");
		}else{
			$bank = "Cash Payment";
			$accno = "";
		}

		$bank_menuitem = "<option value=\"cash\" selected>Cash</option>";

		$sql = "select * from p_bank_account where empid='$empid'";
		$rs = $base->db->Execute($sql);
		while(!$rs->EOF){
			$baccid = $rs->fields['baccountid'];
			if($baccid == $baccid_blnini){
				$selected = "selected";
			}else{
				$selected = "";
			}
			$bid = $rs->fields['bankid'];
			$tmp = $base->dbGetOne("select bank_name || ' ' || bank_cabang from p_bank where bankid='$bid'");
			$tmp .= ", " /*. $rs->fields['account_name'] . ", "*/ . $rs->fields['account_no'];
			$bank_menuitem .= "\n<option value=\"$baccid\" $selected>$tmp</option>";
			$rs->MoveNext();
		}

		$tpl->assign(array(
					'NIK'							=> "NIK",
					'NAME'						=> "Name",
					'BAYARBLNINI'			=> "Payment Method For This Month",
					'BAYARBLNINIBARU'	=> "Enter New Payment Target For This Month",

					'PID'					=> $pid,
					'VNIK'				=> $base->dbGetOne("select nik from emp where pid='$pid'"),
					'VNAME'				=> ucwords($base->dbGetOne("Select name_real ||' '|| name_family from person where pid='$pid'")),
					'VBAYARBLNINI'=> $bank . $accno,
					'BANKACC_MENUITEM'=> $bank_menuitem,

					'VPREVNAMA'		=> $this->get_var("nama"),
					'VPREVNIK'		=> $this->get_var("nik"),
					'VPREVBULAN'	=> $this->get_var("bulan"),
					'VPREVTAHUN'	=> $this->get_var("tahun")
					));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_change_payment($base){/*{{{*/
		$pid = $this->get_var("pid");
		$baccid = $this->get_var("payment");
		$nik = $this->get_var("nik");
		$nama = $this->get_var("nama");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");

		$empid = $base->dbGetOne("select empid from emp where pid='$pid'");

		$sql_delete = "delete from p_bank_account_bln_ini where empid='$empid' and bulan='$bulan' and tahun='$tahun'";
		$base->db->Execute($sql_delete);

		$sql = "insert into p_bank_account_bln_ini(empid, bulan, tahun, baccid) values(
			'$empid', '$bulan', '$tahun', '$baccid'
			)";
		$base->db->Execute($sql);

		$this->tpl = $base->getMessagePage($base->getLang('').'<SCRIPT 	LANGUAGE="JavaScript">window.alert("Data Successfuly Updated");window.close();window.opener.location.replace("?mod=payroll_transaksi&cmd=list_employee&pid='.$pid.'&bulan='.$bulan.'&tahun='.$tahun.'&nama='.$nama.'&nik='.$nik.'");</script>');
	} /*}}}*/

	function sub_save_to_person_salary_all ($base)
	{ /*{{{*/
		
		//$base->db->debug = true;
		//		print_r($this->P);
		$ok = $this->get_var("ok", array());
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$nik = $this->get_var('nik');
		$nama = $this->get_var('nama');
		$did = $this->get_var('did');
		$lid = $this->get_var('lid');
		$etid = $this->get_var('etid');
		$aksi = $this->get_var('aksi');
		
		//print_r($ok);
		//echo	"bulan = " .$this->get_Var("bulan") . " tahun = " . $this->get_var("tahun");
		/*$base->db->BeginTrans();
		foreach ($ok as $k => $v)
		{
			$pid = $k;
			$ok = $this->save_to_person_salary($base, $pid, $bulan, $tahun);
			if (! $ok)
			{
				break;
			}
		}
		
		if ($base->db->debug == true)
		{
			$base->db->rollbackTrans();
			exit();
		}
		
		if ($ok)
		{
			$base->db->commitTrans();
		}
		else
		{
			$base->db->rollbackTrans();
		}*/
		$sqli = array();
		foreach ($ok as $k => $v)
		{
			$rs = $base->dbQuery("SELECT status, reff_id FROM p_person_transaction WHERE pid=".$k." AND bulan=".$bulan." AND tahun=".$tahun."");
			$rec['status'] = 2;
			$sqli[] = $base->db->getUpdateSql($rs, $rec);
			if($rs->fields['reff_id'] != '')
			{
				$rs2 = $base->dbQuery("SELECT status FROM p_bayar_advance WHERE badvid=".$rs->fields['reff_id']."");
				$sqli[] = $base->db->getUpdateSql($rs2, $rec);
			}
      
      $sqli[] = "INSERT INTO p_person_salary_rep SELECT * FROM p_person_salary_rep_tmp WHERE pid=".$k." AND bulan=".$bulan." AND tahun=".$tahun." ";
			$sqli[] = "DELETE FROM p_person_salary_rep_tmp WHERE pid=".$k." AND bulan=".$bulan." AND tahun=".$tahun."  ";
		}
		
		$sqli = array_filter($sqli);
		$ret = $base->array_trans_execute($sqli);
		
		
		//		echo	"<body onload=document.location='?mod=payroll_transaksi&cmd=list_transaksi&bulan=$bulan&tahun=$tahun'>";
		echo "<script>location.replace('?mod=payroll_transaksi&cmd=list_employee&bulan=$bulan&tahun=$tahun&nik=$nik&nama=$nama&did=$did&lid=$lid&etid=$etid&aksi=$aksi');</script>";
	}/*}}}*/


		function sub_list_thr($base){/*{{{*/
      //$base->db->debug = true;
			$tpl = $base->_get_tpl("payroll_list_employee_thr.html");
			$d = new DateParse();
			$bulan = $this->get_var("bulan");
			$tahun = $this->get_var("tahun");
			$nik = strtolower($this->get_var("nik"));
			$nama = $this->get_var("nama");		
			
			$akun = new akun();

			if($bulan == ""){
				$bulan = Date("m");
			}

			if($tahun == ""){
				$tahun = Date("Y");
			}

			$tpl->assign(array(
						'TITLE'	=> "Search",
						'NIK'		=> "NIK",
						'NAMA'	=> "Name",
						'BULAN'	=> "Month",
						'TAHUN'	=> "Year",
						'FIND'	=> "Find",

						'TITLE1'=> "List THR Employee",

						'VFINDNIK'		=> $nik,
						'VFINDNAMA'		=> $nama,
						'VBULAN'			=> intval($bulan),
						'VTAHUN'			=> $tahun,
						'MONTH_MENUITEM'	=> $d->get_combo_option_month_long($bulan),
						'YEAR_MENUITEM'		=> $d->get_combo_option_year($tahun, $tahun-10, $tahun+10),
						));

			$tpl->defineDynamicBlock("row");
			$tpl->defineDynamicBlock("row1");

			$tanggal_thr_bln_ini = $base->dbGetOne("select * from p_setup_lebaran where tahunlebaran='$tahun'");
			if($tanggal_thr_bln_ini){	// tanggal lebaran untuk tahun ini sudah diset
				$message = "Lebaran Payment will be inserted in " . Date("F") . ", $tahun";

				$pid = @intval($this->get_var('nik'));	
				$nama = strtolower($this->get_var('nama'));	
				$sql = "select * from person ";
				if($nik != ''){
					$sql .= "WHERE pid in (select pid from emp where (LOWER(nik) LIKE '%%$nik%%'))";
				}else{
					$sql .= "where (LOWER(name_real) LIKE '%%{$nama}%%' OR LOWER(name_family) LIKE '%%{$nama}%%' 
						OR LOWER(name_marga) LIKE '%%{$nama}%%')";	
				}
				$sql .= " order by pid";
				$rs = $base->db->Execute($sql);

				$rss				= $base->db->Execute($sql);
				$count_row	= $rss->RecordCount();

				if($count_row < 1){
					$tpl->assign("row", "");
					$tpl->assign("row1", "");
					$tpl->assign("PREVNEXT", "");
					$tpl->assign("DISABLE_SETUP", "DISABLED");
				}else{
					if($count_row == 1){
						$tpl->assign("row1", "");
					}
					$p = new TeraNavbar($base);
					$rs = $p->Execute($sql,$base->kcfg['maxnum']*2,$base->kcfg['maxnum']);
					$l= "";
					$links = $p->getlinks("all","on");

					if($count_row > $base->kcfg['maxnum']*2){
						for ($y = 0; $y < count($links); $y++){
							$l .= $links[$y] ."&nbsp;&nbsp;";
						}
						$tpl->assign('PREVNEXT',$l);
					}else{
						$tpl->assign('PREVNEXT','');
					}
					$c = 0;
					while(!$rs->EOF){
						//echo	"$count_row<br>";
						$c = ($c>1?"0":$c);	// reset counter
						$pid = $rs->fields["pid"];
						// check, apakah person ini dapet thr ato tidak
						$dapet_thr = $base->dbGetOne("Select pid from p_person_komponen where kopid='3' and pid='$pid'");
						if($dapet_thr){
							$dyn = "row" . ($c=="0"?"":"1");
							// ambil data untuk tahun ini, apakah thr udah dibayar ato belom, kalo udah, disable, dan tampilin thr yang dibayarkannya
							$bulan_thr = $base->dbGetOne("select bulanlebaran from p_setup_lebaran where tahun='$tahun'");
							$thrnya = $base->dbGetOne("select thr from p_person_salary where pid='$pid' and cast(thr as int) >= 0 and tahun='$tahun'");
							//echo	"<h1>fasfasdf $thrnya</h1>";
							if(!$thrnya){	// kalo belom, maka itung thrnya
								$def_thr = $akun->get_default_thr($base, $pid, $tahun);
								//$def_thr = $this->get_default_thr($base, $pid, $tahun);
								if($def_thr == "eweuh"){	// "eweuh" terjadi jika: employee ini masuk pada saat THR sudah dibagikan
									$def_thr = "No THR";
									$color = "white";
									$disabled = "DISABLED";
									$checked = "";
								}else{
									$def_thr = $def_thr;// + $akun->get_pph_atas_bonus($base, $pid, $bulan, $tahun, $def_thr);
									$color = "white";
									$disabled = "";
									//$message = "";
									$checked = "checked";
								}
							}else{		// kalo udah dibayarkan, tampilkan nilainya, tapi ga bisa diedit
								$def_thr = "Rp. " . number_format($thrnya, 2, ",", ".");
								$color = "EAF6FC";
								$disabled = "DISABLED";
								$checked = "checked";
							}
							$tpl->assignDynamic($dyn, array(
										'VNIK'			=> $base->dbGetOne("select nik from emp where pid='$pid'"),
										'NAME_REAL'	=> ucwords($base->dbGetOne("select name_real from person where pid='$pid'")),
										'NAME_MARGA'=> ucwords($base->dbGetOne("select name_family from person where pid='$pid'")),
										'PID'			=> $pid,
										'DEF_THR'	=> $def_thr,
										'COLOR'		=> $color,
										'DISABLED'=> $disabled,
										'CHECKED'	=> $checked
										));
							$tpl->parseConcatDynamic($dyn);
						}
						$rs->MoveNext();
						$c++;
					}				
				}
			}else{	// thr belom diset
				$tpl->assign("row", "");
				$tpl->assign("row1", "");
				$tpl->assign("PREVNEXT", "");
				$tpl->assign(array(
							'row'						=> '',
							'row1'					=> '',
							'PREVNEXT'			=> '',
							'DISABLE_SETUP'	=> 'DISABLED'
							));
				$message = "<b>Date of Lebaran has not been set for this year, please <a href=\"?mod=payroll_thr\">set the date first</a></b>";
			}
			/*if($rs->RecordCount() < 1){
				$tpl->assign("row1", "");
				}*/
			$tpl->assign("MESSAGE", $message);
			$this->tpl = $tpl;
		}/*}}}*/

		function sub_act_list_thr($base){/*{{{*/
			$akun = new akun();
			$bulan = $this->get_var("bulan");
			$tahun = $this->get_var("tahun");
			$thr = $this->get_var("thr");
			$ok = $this->get_var("ok");

			//echo	"bulan = $bulan<br>";
			//echo	"tahun = $tahun<br>";

			$base->db->beginTrans();
			foreach($ok as $k=>$v){
/*
				echo	"ok= " . $k;
				echo	" thrnya = " . intval($thr[$k]) . "<br>";
*/
				$pid = $k;
				$thrnya = intval($thr[$k]);
				$pph_atas_bonus = $akun->get_pph_atas_bonus($base, $pid, $bulan, $tahun, $thrnya);
				$thraccrued = $akun->get_thr_accrued($base, $pid, $bulan, $tahun, $thrnya);

				// masukkin data ini ke person salary untuk bulan saat tombol ini dipencet
				// check dulu, apakah data person salary untuk bulan ini udah ada ato belom
				$udahada = $base->dbGetOne("select pid from p_person_salary where pid='$pid' and bulan='$bulan' and tahun='$tahun'");
				if($udahada){		// kalo udah ada, update nilai thrnya
					$sql = "update p_person_salary set thr='$thrnya', pph21_atas_bonus='$pph_atas_bonus', thraccrued='$thraccrued' where pid='$pid' and bulan='$bulan' and tahun='$tahun'";
				}else{					// kalo belom ada, masukkin nilain thrnya
					$sql = "insert into p_person_salary(psid, pid, bulan, tahun, thr, pph21_atas_bonus, thraccrued) values(nextval('public.p_person_salary_psid_seq'::text), '$pid', '$bulan', '$tahun', '$thrnya', '$pph_atas_bonus', '$thraccrued')";
				}
				$ok = $base->db->Execute($sql);
				if(!$ok){
					break;
				}
			}

			if($ok){
				$base->db->commitTrans();
				$this->sub_list_thr($base);
			}else{
				$base->db->rollbackTrans();
				$this->tpl = $base->getMessagePage("<script language=\"JavaScript\">window.alert('Fail Save To Database, Please Try Again');</script>");
				$this->sub_list_thr($base);
			}
		}/*}}}*/
		
		function sub_calculate_transaction($base)/*{{{*/
		{ 
			//print_r($this->P);
			$pid = $this->get_var('pid');
			$m = $this->get_var('bulan');
			$y = $this->get_var('tahun');
			$kopid = $this->get_var('kopid', array());
			$formula = $this->get_var('f', array());
			$value = $this->get_var('v', array());
			
			$data = $this->P;
			
			foreach($kopid as $k => $v)
			{
				if($v == 2)
					$sallary += (float)$value[$k];
			}
			
			$kopid_im = implode(',', $kopid);
			$sql = "SELECT kopid, is_penambahan, is_takehomepay FROM p_komponen_pp WHERE kopid IN(".$kopid_im.")";
			$rs = $base->dbQuery($sql);
			while(!$rs->EOF)
			{
				$is_penambahan[$rs->fields['kopid']] = $rs->fields['is_penambahan'];
				$is_takehomepay[$rs->fields['kopid']] = $rs->fields['is_takehomepay'];
				$rs->moveNext();
			}
			
			$sq_wd = "SELECT COUNT(a.tanggal)
								FROM p_person_timesheet a, p_person_timesheet_approved b
								WHERE a.periode=b.periode AND a.periodetahun=b.periodetahun
									AND a.pid=b.pid AND a.is_overtime=b.is_overtime 
										AND a.is_overtime = 'f' AND a.periode=".$m." AND a.periodetahun=".$y." 
										AND a.pid=".$pid."";
			$wd = $base->dbGetOne($sq_wd);
			
			$sq_ot_wd = "SELECT SUM(a.jumlah)
							FROM p_person_timesheet a, p_person_timesheet_approved b
							WHERE a.periode=b.periode AND a.periodetahun=b.periodetahun
								AND a.pid=b.pid AND a.is_overtime=b.is_overtime 
									AND a.is_overtime = 't' AND a.periode=".$m." AND a.periodetahun=".$y." AND a.pid=".$pid." 
									AND a.otype=b.otype AND a.otype='on_work_day'";
			$ot_wd = $base->dbGetOne($sq_ot_wd);
			
			$sq_ot_hd = "SELECT SUM(a.jumlah)
							FROM p_person_timesheet a, p_person_timesheet_approved b
							WHERE a.periode=b.periode AND a.periodetahun=b.periodetahun
								AND a.pid=b.pid AND a.is_overtime=b.is_overtime 
									AND a.is_overtime = 't' AND a.periode=".$m." AND a.periodetahun=".$y." AND a.pid=".$pid." 
									AND a.otype=b.otype AND a.otype='on_holiday'";
			$ot_hd = $base->dbGetOne($sq_ot_hd);
			
			$sq_oncall = "SELECT SUM(a.jumlah)
							FROM p_person_timesheet a, p_person_timesheet_approved b
							WHERE a.periode=b.periode AND a.periodetahun=b.periodetahun
								AND a.pid=b.pid AND a.is_overtime=b.is_overtime 
									AND a.is_overtime = 't' AND a.periode=".$m." AND a.periodetahun=".$y." AND a.pid=".$pid." 
									AND a.otype=b.otype AND a.otype='on_call'";
			$oncall = $base->dbGetOne($sq_oncall);
			
			$sq_onnightshift = "SELECT SUM(a.jumlah)
							FROM p_person_timesheet a, p_person_timesheet_approved b
							WHERE a.periode=b.periode AND a.periodetahun=b.periodetahun
								AND a.pid=b.pid AND a.is_overtime=b.is_overtime 
									AND a.is_overtime = 't' AND a.periode=".$m." AND a.periodetahun=".$y." AND a.pid=".$pid." 
									AND a.otype=b.otype AND a.otype='on_night_shift'";
			$night_shift = $base->dbGetOne($sq_onnightshift);
			
			LoadClass('akun');
			$akun = new akun();
			$ot_val = $akun->get_overtime($base, $pid, $m, $y, $sallary, 1);
		
			define("SALLARY", $sallary);
			define("WORK_DAY", $wd);
			define("OVERTIME_WORK_DAY", $ot_wd);
			define("OVERTIME_HOLIDAY", $ot_hd);
			define("ONCALL", $oncall);
			define("NIGHT_SHIFT", $night_shift);
			
			foreach($kopid as $k => $v)
			{
				//$numval = $value[$k];
				if( $formula[$k] != '' )
				{
					$matches = preg_split('(SALLARY|WORK_DAY|OVERTIME_WORK_DAY|OVERTIME_HOLIDAY|ONCALL|NIGHT_SHIFT|[0-9]|\s|\*|\+|\-|\/|\(|\))', $formula[$k]);
					$matches = array_filter($matches);
					if(count($match) > 0)
					{
						echo 'Formula Error';
						exit;
					}
					
					$numval = $formula[$k];
					eval("\$numval = $numval; ");
					$data['v'][$k] = $numval;
					
				}
				
				if($v == 8)//overtime
				{
					$data['v'][$k] = $ot_val;
				}
				
				if($is_takehomepay[$v] == 't')
				{
					if($is_penambahan[$v] == 't')
						$total += $data['v'][$k];
					else
						$total -= $data['v'][$k];
				}
				
			}
			
			$data['total'] = $total;
			
			echo json_encode($data);
			exit;
			
			
		}/*}}}*/
		
		function sub_get_basic_sallary($base)/*{{{*/
		{
			$pid = $this->get_var('pid');
			$m = $this->get_var('bulan');
			$y = $this->get_var('tahun');
			
			$rsmax = $base->dbQuery("
					SELECT bulan, tahun 
					FROM p_person_transaction 
					WHERE ('1-'||bulan::text||'-'||tahun::text)::date < '1-".$m."-".$y."'::date
						AND pid=".$pid." AND kopid=2 AND COALESCE(numval,0) <> 0
					ORDER BY tahun DESC, bulan DESC LIMIT 1");
			
			$m_bef = ($rsmax->fields['bulan'] == '') ? 0 : $rsmax->fields['bulan'];
			$y_bef = ($rsmax->fields['tahun'] == '') ? 0 : $rsmax->fields['tahun'];
			
			$sq_sall = "SELECT CASE WHEN COALESCE(d.numval,0) <> 0 THEN d.numval
									WHEN COALESCE(c.numval,0) <> 0 THEN c.numval  
									ELSE a.base_sallary END AS base_sallary
								FROM p_departement_title a, emp b
								LEFT JOIN p_person_transaction c ON (c.pid=b.pid AND c.bulan='$m' AND c.tahun='".$y."' AND c.kopid=2)
								LEFT JOIN p_person_transaction d ON (d.pid=b.pid AND d.bulan='$m_bef' AND d.tahun='".$y_bef."' AND d.kopid=2)
								WHERE a.dtid=b.job_type_nr AND b.pid=".$pid."";
			$base_sallary = (float)$base->dbGetOne($sq_sall);
			
			echo $base_sallary;
			exit;
			
		}/*}}}*/
		
		function sub_list_loan($base)/*{{{*/
		{
			//$base->db->debug = true;
			$tpl = $base->_get_tpl('payroll_list_loan_transaksi.html');
			$tpl->defineDynamicBlock('row');
			$pid = $this->get_var('pid');
			$m = $this->get_var('bulan');
			$y = $this->get_var('tahun');
			
			$sql = "select aaa.*, date_part('day', aaa.tanggal) as tanggalnya,
							(e.coacode||' '||e.coaname) AS mycoa
							from p_person_advance aaa LEFT JOIN gl_coa e ON (aaa.coacode=e.coacode)
							where aaa.pid='$pid' and aaa.periode='$m' and aaa.periodetahun='$y'
							order by aaa.tanggal";
			$rs = $base->dbQuery($sql);
			if($rs->EOF)
				$tpl->assign('row', 'no data found');
			
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
					'VTANGGAL'	=> $rs->fields['tanggalnya'],
					'MYCOA'			=> $rs->fields['mycoa'],
					'VJUMLAH'		=> $rs->fields['jumlah'],
				));
				$tpl->parseConcatDynamic('row');
				
				$rs->moveNext();
			}
			
			
			$tpl->assign(array(
				'TITLE1'	=> $base->getLang('Loan List'),
				'TANGGAL'	=> $base->getLang('Date'),
				'JUMLAH'	=> $base->getLang('Value'),
			));
			
			$this->tpl = $tpl;
		}/*}}}*/
		
		function sub_search_period($base)/*{{{*/
		{
			$tpl = $base->_get_tpl('payroll_search_period.html');
			$d = new DateParse;
			$bulan = $this->get_var("bulan", date('m'));
			$tahun = $this->get_var("tahun", date('Y'));
				
			$tpl->assign(array(
				'TITLE'		=> 'Create Transaction Journal',
				'BULAN'		=> $base->getLang('Month'),
				'TAHUN'		=> $base->getLang('Year'),
				'MONTH_MENUITEM' => $d->get_combo_option_month_long($bulan),
				'YEAR_MENUITEM'	 => $d->get_combo_option_year($tahun, $tahun-10, $tahun + 10),
				'FIND' 	=> $base->getLang('Next'),
				'HREF'	=> '?mod=payroll_transaksi&cmd=jurnal',
			));
			
			$this->tpl = $tpl;
		}/*}}}*/
		

		function sub_jurnal($base)/*{{{*/
		{
			//$base->db->debug = true;
      $tpl = $base->_get_tpl('payroll_journal.html');
			$tpl->defineDynamicBlock('row');
			$trans_date = $this->get_var('trans_date', date('d-m-Y'));
			$m = (int)$this->get_var("bulan", date('m'));
			$y = (int)$this->get_var("tahun", date('Y'));
			
			$cek_journal = $base->dbGetOne("SELECT DISTINCT gltid FROM gl_trans WHERE DATE_TRUNC('month',reff_date) = '".$y."-".$m."-1' AND gttid=57");
			$sql_coa = "SELECT coacode||' '||coaname, coaid FROM gl_coa WHERE (coacode LIKE '1%' OR coacode LIKE '2%') AND allow_post='t'";
			$rs_coa = $base->dbQuery($sql_coa);
			
			if(!$cek_journal == '')
				$msg = "<b><font color=\"red\"><i>Transaction in this period already exists, this transaction will replace it.</i></font></b>";
				
			//jamsostek
			$sql = "SELECT * FROM p_std_value WHERE keyname LIKE 'jst_komp%'";
			$rs = $base->dbquery($sql);
			while (!$rs->EOF)
			{
			  if ($rs->fields['textval'] != '')
			  {
				$jamscoa[$rs->fields['keyname']] = $rs->fields['textval'];
				$jamscoaname[$rs->fields['keyname']] = $base->dbGetOne("SELECT coacode||' '||coaname FROM gl_coa WHERE coacode='" . $rs->fields['textval']."'");
				$jamscoaid[$rs->fields['keyname']] = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE coacode='" . $rs->fields['textval']."'");
			  }
			  else
			  {
			    $jams[$rs->fields['keyname']] = $rs->fields['floatval'];
			  }
			    
			  $rs->moveNext();
			}
			
			$sql = "SELECT e.dept_code||' '||e.name_short as dep, d.coacode||' '||g.coaname as coa, g.coaid,  f.dcccode||' '||f.dccname as dcost_center
								, sum(COALESCE(a.numval,0)) as amount, h.kom_name, h.is_penambahan, a.kopid
								,g.coacode, e.did
							FROM p_person_transaction a, p_komponen_pp b, emp c, p_komponen_coa_dept d
								, p_department e, dept_cost_center f, gl_coa g, p_komponen_pp h
							WHERE a.kopid=b.kopid AND a.pid=c.pid
							AND a.kopid=d.kopid AND c.did=d.did AND c.did=e.did AND e.dccid=f.dccid
							AND a.bulan=".$m." AND tahun=".$y." AND a.status='2'
							AND d.coacode=g.coacode AND a.kopid=h.kopid
							GROUP BY dep, coa, dcost_center,  h.kom_name, h.is_penambahan, d.coacode, a.kopid, g.coaid, g.coacode, e.did
							ORDER BY is_penambahan DESC, dep, coa, dcost_center";
			$rs = $base->dbQuery($sql);
			
			$total = 0;
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
					'VDEPARTMENT'	=> $rs->fields['dep'],
					'VCOA'	=> $rs->fields['coa'],
					'COAID'	=> $rs->fields['coaid'],
					'VCOMPONENT'	=> $rs->fields['kom_name'],
					'VCOST_CENTER'	=> $rs->fields['dcost_center'],
					'VAMOUNT'	=> $this->format_money($base, $rs->fields['amount']),
				    'VAMOUNTC'	=> 0,
					'VAMMOUNT_NOFORMAT' => $rs->fields['amount'],
				    'VAMMOUNT_NOFORMATC' => 0,
					'KOPID'	=> $rs->fields['kopid'],
					'VDID'	=> $rs->fields['did'],
				));
				$tpl->parseConcatDynamic('row');
				
				$debet += $rs->fields['amount'];
				
				foreach ($jams as $k=>$v)
				{
				  if ($v == $rs->fields['kopid']) //jamsostek
				  {
      				$tpl->assignDynamic('row', array(
      					'VDEPARTMENT'	=> $rs->fields['dep'],
      					'VCOA'	=> $jamscoaname[$k.'_coa'],
      					'COAID'	=> $jamscoaid[$k.'_coa'],
      					'VCOMPONENT'	=> $rs->fields['kom_name'],
      					'VCOST_CENTER'	=> $rs->fields['dcost_center'],
      					'VAMOUNT'	=> 0,
      					'VAMOUNTC'	=> $this->format_money($base, $rs->fields['amount']),
      					'VAMMOUNT_NOFORMAT' => 0,
      				    'VAMMOUNT_NOFORMATC' => $rs->fields['amount'],
      					'KOPID'	=> $rs->fields['kopid'],
								'VDID'	=> $rs->fields['did'],
      				));
      				$tpl->parseConcatDynamic('row');	
      				$credit += $rs->fields['amount'];			    
				  }
				}
				
				/*
				if($rs->fields['is_penambahan'] == 't')
					$total += $rs->fields['amount'];
				else
					$total -= $rs->fields['amount'];
				*/
					
				$rs->moveNext();
			}
			
			//hutang gaji
			$sisa = $debet - $credit;
			$credit += $sisa;
			$sql = "SELECT coacode||' '||coaname AS coa,coaid FROM p_std_value a, gl_coa b WHERE keyname='coacode_hutang_gaji' AND a.textval=b.coacode";
			$rs1 = $base->dbquery($sql);
      
      if($rs->EOF && $rs1->EOF)
				$tpl->assign(array(
					'row' => '<tr><td colspan=5 align=center><i>No transaction for this period</i></td></tr>',
					'DIS_JOURNAL'	=> 'disabled',	
				));
			
      $tpl->assignDynamic('row', array(
					'VDEPARTMENT'	=> '',
					'VCOA'	=> $rs1->fields['coa'],
					'COAID'	=> $rs1->fields['coaid'],
					'VCOMPONENT'	=> 'HUTANG GAJI',
					'VCOST_CENTER'	=> '',
					'VAMOUNTC'	=> $this->format_money($base, $sisa),
				    'VAMOUNT'	=> 0,
					'VAMMOUNT_NOFORMATC' => $sisa,
				    'VAMMOUNT_NOFORMAT' => 0,
					'KOPID'	=> -1,
					'VDID'	=> '',
			));
			$tpl->parseConcatDynamic('row');
				
			$tpl->assign(array(
				'TITLE'		=> $base->getLang('Create Transaction Journal'),
				'TRANS_DATE'	=> $base->getLang('Transaction Date'),
				'PERIOD'	=> $base->getLang('Period'),
				'DEPARTMENT'	=> $base->getLang('Department'),
				'AMOUNT'	=> $base->getLang('Amount'),
				'VPERIOD'	=> date('F Y', mktime(0,0,0, $m, 1, $y)),
				'MSG'			=> $msg,
				'VTRANS_DATE'	=> $trans_date,
				'VPAY_ACCOUNT'	=> $rs_coa->getMenu2('payment_coa', $payment_coa, false, false, 0, 'stle="width:250px;"'),
				'VTOTAL'	=> $this->format_money($base, $debet),
				'VTOTAL_NOFORMAT'	=> $debet,
				'VTOTALC'	=> $this->format_money($base, $credit),
				'VTOTAL_NOFORMATC'	=> $credit,			
				'BULAN'	=> $m,
				'TAHUN'	=> $y,
				'CONFIRM' => ($msg != '') ? strip_tags($msg) . ' Continue ?' : 'Create journal for this period?',
			));
			
			$this->tpl = $tpl;
		}/*}}}*/
		
		
		function sub_jurnal_act($base)/*{{{*/
		{
			//print_r($this->P); die();
			//$base->db->debug = true;
			$trans_date = $this->get_var('trans_date', date('d-m-Y'));
			$payment_coa = $this->get_var('payment_coa');
			$m = (int)$this->get_var("bulan", date('m'));
			$y = (int)$this->get_var("tahun", date('Y'));
			$comp = $this->get_var('comp', array());
			$coa = $this->get_var('coa', array());
			$amount = $this->get_var('amount', array());
			$amountc = $this->get_var('amountc', array());
			$total = $this->get_var('total');
			$did = $this->get_var('did', array());
			$kopid = $this->get_var('kopid', array());
			
			//cek apakah sdh dijurnal? jika sudah delete terlebih dahulu.
			$gltid_del = $base->dbGetOne("SELECT DISTINCT gltid FROM gl_trans WHERE gttid=57 AND reff_date='".$y."-".$m."-1'");
			if($gltid_del != '')
			{
				$sqli[] = "DELETE FROM gl_transdetail WHERE gltid=".$gltid_del."";
				$sqli[] = "DELETE FROM gl_trans WHERE gltid=".$gltid_del."";
			}
			
			$sql = "SELECT * FROM gl_trans WHERE 1=2";
			$rs = $base->dbQuery($sql);
			
			$gltid = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
			
			$rec = array(
				'gltid'	=> $gltid,
				'trans_date'	=> $trans_date,
				'description' => 'Payroll Journal '.$m.'-'.$y.'',
				'modify_id'	=> $_SESSION['userdata']->pid,
				'create_id'	=> $_SESSION['userdata']->pid,
				'gttid'	=> 57,
				'total'	=> $total,
				'reff_date'	=> $y.'-'.$m.'-1'
			);
			
			$sqli[] = $base->db->getInsertSql($rs, $rec);
			
			$sql2 = "SELECT * FROM gl_transdetail WHERE 1=2";
			$rs2 = $base->dbQuery($sql2);

			
			foreach($coa as $k => $v)
			{
				$rec2 = array(
					'trans_date'	=> $trans_date,
					'reff_date'	=> $y.'-'.$m.'-1',
					'gltid'	=> $gltid,
					'coaid'	=> $v,
					'debet'	=> $amount[$k],
					'credit'	=> $amountc[$k],
					'detailnote' => 'Payroll Journal '.$m.'-'.$y.' ('.$comp[$k].')',
					'reff_code'	=> $did[$k].'#'.$kopid[$k],
					'modify_id'	=> $_SESSION['userdata']->pid,
					'create_id'	=> $_SESSION['userdata']->pid,
					'gttid'	=> 57,
				);	
				echo $kopid[$k];
				$sqli[] = $base->db->getInsertSql($rs2, $rec2);
				//lawannya
//				$rec3 = $rec2;
//				$rec3['coaid'] = $payment_coa;
//				$rec3['debet'] = 0;
//				$rec3['credit'] =  $amount[$k];
//				$sqli[] = $base->db->getInsertSql($rs2, $rec3);
			}
//			$this->myprint_r($sqli);exit;
			
			$sqli = array_filter($sqli);
			$ret = $base->array_trans_execute($sqli);
			
			if($ret == '')
				$msg = "Create Journal Success";
			else
				$msg = "Create Journal Failed";
			
			$url = '?mod=payroll_transaksi&cmd=search_period';
			
			$this->redirect($url, $msg);
			
			
		}/*}}}*/		
		
		function sub_process_transaction($base)/*{{{*/
		{
			$tpl = $base->_get_tpl('payroll_process_transaction.html');
			$d = new DateParse;
			$bulan = $this->get_var("bulan", date('m'));
			$tahun = $this->get_var("tahun", date('Y'));
				
			if(count($this->P) == 0)
			{
				//$msg = "Please Select Transaction Periode";
			}
			else
			{
				
			}
			$tpl->assign(array(
				'TITLE'		=> 'Create Transaction for all Employee',
				'BULAN'		=> $base->getLang('Month'),
				'TAHUN'		=> $base->getLang('Year'),
				'MONTH_MENUITEM' => $d->get_combo_option_month_long($bulan),
				'YEAR_MENUITEM'	 => $d->get_combo_option_year($tahun, $tahun-10, $tahun + 10),
				'FIND' 	=> $base->getLang('Create Transaction'),
				'HREF'	=> '',
				'MSG'		=> $msg
			));
			
			$this->tpl = $tpl;
		}/*}}}*/
		
		function sub_get_takehomepay($base)/*{{{*/
		{
			$kopid = $this->get_var('kopid');
			
			$res = $base->dbGetOne("SELECT COALESCE(is_takehomepay,'f') FROM p_komponen_pp WHERE kopid=".$kopid."");
			
			echo $res;
			exit();
		}/*}}}*/

}
?>
