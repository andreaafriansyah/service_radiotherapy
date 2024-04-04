<?php

/* @author: Luki R <luki@terakorp.com>
 * @last: Luki R. [Sat Mar 27 15:50:55 WIT 2004]
 */
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('adodb');
class person extends Payroll
{
	var $tpl = "";
	var $modname = "Person";
	var $page_msg = "";

	//parameter 'base' is a caller class that extends base class
	function person(&$base,$submenu="")/*{{{*/
	{
    //$base->db->debug = true;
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
		else return $this->sub_muka($base);
	}/*}}}*/

	/*	sub_emp_detail
	 *		buat nampilin halaman yang berisi detail dari pribadi person
	 */

	/*test untuk muka*/
	function sub_muka($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("payroll_muka.html");
	}/*}}}*/

	function sub_emp_detail($base)/*{{{*/
	{
        /**
         * Debug purpose don't delete!
         * Firman <firman@labs.karet.org>
         */
        //$base->kcfg['soft_error'] = 
				//$base->db->debug = true;
		$pid=$this->get_var('pid');
		$tpl = $base->_get_tpl("payroll_detailemployee.html");
		$tpl->defineDynamicBlock('row');
		$m = $this->get_var('bulan', date('n'));
		$y = $this->get_var('tahun', date('Y'));
		
		// Fill static page
		$tpl->Assign(array(
					'NAME'	=> $base->getLang('Name'),
					'NIK'		=> $base->getLang('NIK'),
					'SEX'		=> $base->getLang('Sex'),
					'ADDR'	=> $base->getLang('Address'),
					'TELP'	=> $base->getLang('Phone No'),
					'MOBILE'=> $base->getLang('Mobile'),
					'POB'		=> $base->getLang('Place Of Birth'),
					'DOB'		=> $base->getLang('Date Of Birth'),
					'STATUS'=> $base->getLang('Status'),
          'AGE'   => $base->getlang('Age'),
          'BLOOD_TYPE'  => $base->getLang('Blood Type'),
          'START_DATE'  => $base->getLang('Starting Date'),

					'TYPE'			=> $base->getLang('Type'),
					'DEPARTMENT'=> $base->getLang('Department'),
					'POSITION'	=> $base->getLang('Position'),
					'LOCATION'	=> $base->getLang('Location'),

					'BASESALARY'				=> $base->getLang('Basic'),
					'NONFIXSALARY'			=> $base->getLang('Base Salary'),
					'THR'								=> $base->getLang('THR'),
					'JAMSOSTEK'					=> $base->getLang('Premi Jamsostek (Employee)'),
					'PESANGON'					=> $base->getLang('Pesangon'),
					'GEOGRAPHICALBONUS'	=> $base->getLang('Field Allowance'),
					'FOODALLOWANCE'			=> $base->getLang('Food Allowance'),
					'OVERTIME'					=> $base->getLang('Over Time'),
					'LEAVEPAYMENT'			=> $base->getLang('Leave Payment'),
					'JAMSOSTEKCOMPANY'	=> $base->getLang('Premi Jamsostek (Company)'),
					'BIAYAJABATAN'			=> $base->getLang('Biaya Jabatan'),


					'NKP'						=> $base->getLang('NKP'),
					'BANKACCOUNT'		=> $base->getLang('Bank Account'),
					'ACCOUNTNUMBER'	=> $base->getLang('Account Number'),

					'HISTORY_TIMESHEET'	=> $base->getLang('- History Timesheet')
						));

					//$sql = "SELECT * FROM person WHERE pid=$pid";
					
					$sql = "SELECT a.name_real, a.pid, a.sex,a.addr_str, a.ph_nr, a.mobile_nr
										, a.birth_place, a.date_birth, b.ptkp_code, c.npwp, c.nomor_jamsostek, c.prev_gaji, c.prev_pph
										, CASE WHEN start_j IS NOT NULL THEN 'j_on' ELSE 'j_off' END AS j_status, a.photo, a.blood_group
                    , c.date_join, AGE(a.date_birth) as usia
									FROM person a 
									LEFT JOIN p_person_ptkp b ON (a.status_id = b.ppid)
									LEFT JOIN emp c ON (c.pid=a.pid)
									WHERE a.pid = '$pid' AND a.pid<0 ";
					//die($sql);
					$rs=$base->dbquery($sql);
					
                    /**
                     * lid removed, Firman <firman@labs.karet.org>, 2005/04/28 15:16:49
                     */
					#$sql_emp = "SELECT p_department.name_short, p_location.lname, emp.etid, emp.job_type_nr FROM p_department INNER JOIN 
					#	(location INNER JOIN emp ON p_location.lid = emp.lid) ON p_department.did = emp.did where pid = '$pid'";
					#$rs_emp=$base->dbquery($sql_emp);
					$sql_emp = "SELECT p_department.name_short, emp.etid, emp.job_type_nr FROM p_department
											LEFT JOIN emp ON p_department.did = emp.did where pid = '$pid'";
					$rs_emp=$base->dbquery($sql_emp);

					$sql_emp_type = "select typename from p_emp_type where etid='".intval($rs_emp->fields['etid'])."'";
					$rs_emp_type=$base->dbquery($sql_emp_type);

					$sql_jobtitle = "select dtname from p_departement_title where dtid='".intval($rs_emp->fields['job_type_nr'])."'";
					$rs_jobtitle = $base->dbquery($sql_jobtitle);
					
										

					$d = new DateParse();
          
          if($rs->fields['photo'] == '')
          {
            $photo = ($rs->fields['sex'] == 'm') ? 'male.jpeg' : 'female.jpg';
          }
          else
          {
            $photo = $rs->fields['pid'].'.'.$rs->fields['photo'];
          }
          
					$tpl->assign(array(
								'PID'	=> $base->getLang($pid),

								'VNAMA'		=> ucwords($rs->fields['name_real']),
								'VNIK'		=> $base->dbGetOne("select nik from emp where pid='" . $rs->fields['pid'] . "'"),
								'VSEX'		=> $rs->fields['sex']=='m'?"Male":"Female",
								'VADDR'		=> ucwords($rs->fields['addr_str']),
								'VTELP'		=> $rs->fields['ph_nr'],
								'VMOBILE'	=> $rs->fields['mobile_nr'],
								'VPOB'		=> ucwords($rs->fields['birth_place']),
								'VDOB'		=> $d->isodate2date($rs->fields['date_birth']),
								'VSTATUS'	=> $rs->fields['ptkp_code'],
                'VBLOOD_TYPE' => $rs->fields['blood_group'],
                'VSTART_DATE' => $d->isodate2date($rs->fields['date_join']),
                'VAGE'    => $rs->fields['usia'],

								'VTYPER'				=> $rs_emp_type->fields['typename'],
								'VDEPARTMENT'	=> $rs_emp->fields['name_short'],
								'VPOSITION'		=> $rs_jobtitle->fields[0],
								'VLOCATION'		=> $rs_emp->fields['lname'],
								'VPENGHASILAN_SEBELUMNYA'	=> $rs->fields['prev_gaji'],
								'VPPH_YG_TELAH_DIPOTONG'	=> $rs->fields['prev_pph'],
								'VNPWP'				=> $rs->fields['npwp'],
								'VNO_JAMSOSTEK' => $rs->fields['nomor_jamsostek'],
								'VAKTIF_JS'	=> ($rs->fields['j_status'] == 'j_on') ? 'Aktif' : 'Non Aktif',
								'VPID'	=> $pid,
								'VTYPE'	=> ($rs->fields['j_status'] == 'j_on') ? 'off' : 'on',
                'PHOTO' => 'photo/'.$photo,
                
								

								//			'VBASESALARY'				=> $rs->fields['
								//			'VOVERTIME'					=> $rs->fields['
								//			'VPESANGON'					=> $rs->fields['
								//			'VLEAVEPAYMENT'			=> $rs->fields['
								//			'VGEOGRAPHICALBONUS'=> $rs->fields['
								//			'VTHR'							=> $rs->fields['
								//			'VCALCULATETYPE'		=> $rs->fields['

								//			'VJAMSOSTEK'		=> $rs->fields['
								//			'VNKP'					=> $rs->fields['
								//			'VBANKACCOUNT'	=> $rs->fields['
								//			'VACCOUNTNUMBER'=> $rs->fields['
						));

					// masukin detail komponen ke dalem halaman detail

					$sql_kom = "select * from p_person_komponen where pid='$pid'";
					$rs_kom = $base->dbquery($sql_kom);
					$i = 0;
					$kom = array();
					for($j = 1; $j <= 11; $j++){
						$kom[$j] = "";
					}
					while(!$rs_kom->EOF){
						$tmp = $rs_kom->fields[2];
						/*if(($tmp == 1) || ($tmp == 2) || ($tmp == 7) || ($tmp == 8) || ($tmp == 9)){
							if($rs_kom->fields[4] != ''){*/
						$kom[$tmp] = $rs_kom->fields[4];
						/*	}
								else{
								$kom[$tmp] = '0';
								}
								}
								else{
								$kom[$tmp] = 'Yes';
								}*/
						$rs_kom->MoveNext();
					}

					$tpl->Assign(array(
								//'VBASESALARY'				=> "Rp. " . number_format($base->getLang($kom[1]), 2, ",", "."),
								'VBASESALARY'				=> "Rp. " . number_format($base->getLang($kom[2]), 2, ",", "."),
								//'VNONFIXSALARY'			=> "Rp. " . number_format($base->getLang($kom[2]), 2, ",", "."),
								'VNONFIXSALARY'			=> $kom[1]==""?"No":"Yes",//"Rp. " . number_format($base->getLang($kom[2]), 2, ",", "."),
								'VTHR'							=> $kom[3]==""?"No":"Yes",//"Rp. " . number_format($base->getLang($kom[3]), 2, ",", "."),
								'VJAMSOSTEK'				=> $kom[4]==""?"No":"Yes",//"Rp. " . number_format($base->getLang($kom[4]), 2, ",", "."),
								'VPESANGON'					=> $kom[5]==""?"No":"Yes",//"Rp. " . number_format($base->getLang($kom[5]), 2, ",", "."),
								'VGEOGRAPHICALBONUS'=> $kom[6]==""?"No":"Yes",//"Rp. " . number_format($base->getLang($kom[6]), 2, ",", "."),
								'VFOODALLOWANCE'		=> $kom[7]==""?"No":"Yes",//"Rp. " . number_format($base->getLang($kom[7]), 2, ",", "."),
								'VOVERTIME'					=> $kom[8]==""?"No":"Yes",//"Rp. " . number_format($base->getLang($kom[8]), 2, ",", "."),
								'VLEAVEPAYMENT'			=> $kom[9]==""?"No":"Yes",//"Rp. " . number_format($base->getLang($kom[9]), 2, ",", "."),
								'VJAMSOSTEKCOMPANY'	=> $kom[10]==""?"No":"Yes",//"Rp. " . number_format($base->getLang($kom[10]), 2, ",", "."),
								'VBIAYAJABATAN'			=> $kom[11]==""?"No":"Yes",//"Rp. " . number_format($base->getLang($kom[11]), 2, ",", ".")
								));

					// masukkin detail Bank Account Ke Dalem Halaman
					$sql_bank_account = "select * from p_bank_account where empid=(select empid from emp where pid='$pid')";
					$rs_bank_account = $base->db->Execute($sql_bank_account);
					$bank_accont = "";
									
					while(!$rs_bank_account->EOF)
					{
						$bank_account .= $base->dbGetOne("select bank_name || ' ' || bank_cabang as bankname from p_bank where bankid = '".intval($rs_bank_account->fields['bankid'])."'");
						$bank_account .= " (Acc Name :". $rs_bank_account->fields['account_name'];
						$bank_account .= " , Acc No. :". $rs_bank_account->fields['account_no'];
						$bank_account .= ")<br>";
//						$rs->moveNext();
						$rs_bank_account->moveNext();
					}

					$tpl->assign(array(
								'VBANKACCOUNT'=> $bank_account=="" ? "<i>-- No Bank Account --</i>":$bank_account,
								'VNKP'				=> $base->getLang("<i>-- No NKP --</i>"),
								'VACCOUNTNUMBER'=> $base->getLang("")
								));
		
		
		$sql = "SELECT *
						FROM p_person_transaction a, p_komponen_pp b
						WHERE a.kopid=b.kopid AND a.pid=".$pid." AND a.bulan=".$m." AND a.tahun=".$y."";
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF)
			$tpl->assign('row', '');
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VNAMA_COMPONENT'	=> $rs->fields['kom_name'],
				'VVALUE'	=> $rs->fields['numval'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_set_onoff_jamsostek($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('payroll_set_onoff_jamsostek.html');
		$pid= $this->get_var('pid');
		$type = $this->get_var('type', 'on');
		
		$tpl->assign(array(
			'VTYPE'	=> $type,
			'VPID'	=> $pid,
			'VDATE'	=> date('Y-m-d'),
			'TITLE'	=> ($type == 'on') ? 'Aktifkan Jamsostek' : 'Non Aktifkan Jamsostek',
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_set_onoff_jamsostek_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		$pid= $this->get_var('pid');
		$trans_date = $this->get_var('trans_date');
		$type = $this->get_var('type', 'on');
		
		$sql = "SELECT start_j, stop_j FROM emp WHERE pid=".$pid."";
		$rs = $base->dbQuery($sql);
		
		$rec['start_j'] = ($type == 'on') ? $trans_date : NULL;
		$rec['stop_j'] = ($type == 'off') ? $trans_date : NULL;
		
		$sqli = $base->db->getUpdateSql($rs, $rec);
		$ret = $base->array_trans_execute(array($sqli));
		
		if($ret == '')
			$msg = "OK, Update Success";
		else
			$msg = "Error, update failed";
		
		echo "<script language=javascript>alert('".$msg."'); window.opener.location.reload(); window.close();</script>";
		
	}/*}}}*/

	/*	sub_list_person
	 *	buat nampilin daftar person yang tersedia di dalem database p_department
	 */
	function sub_list_person_old($base)/*{{{*/
	{
		$base->db->debug = true;
		$tpl = $base->_get_tpl("payroll_mainemployee.html");

		$did = $this->get_var("did");
		$etid = $this->get_var("etid");
		$lid = $this->get_var("lid");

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

			$sql_tmp = "select typename from p_emp_type where etid='".intval($etid)."'";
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

		$tpl->Assign(array(
			'NIK'									=> $base->getLang('NIK'),
			'NAME'								=> $base->getLang('Name'),
			'STATUS'							=> $base->getLang('Status'),
			'STARTDATE'						=> $base->getLang('Birth Date'),
			'BASESALARY'					=> $base->getLang('Base Salary'),
			'POSITION'						=> $base->getLang('Position'),
			'WORKSTATUS'					=> $base->getLang('Working Status'),
			'COMMAND'							=> $base->getLang('Command'),
			'DEPARTMENT_MENUITEM'	=> $rs_department->GetMenu('did', $rs_did_tmp->fields[0], true, false, 0, " class='textbox'"),
			'TYPE_MENUITEM'				=> $rs_type->GetMenu('etid', $rs_etid_tmp->fields[0], true, false, 0, " class='textbox'"),
			'LOCATION_MENUITEM'		=> $rs_location->GetMenu('lid', $rs_lid_tmp->fields[0], true, false, 0, " class='textbox'")
		));

		$tpl->defineDynamicBlock('row');

		if($counter == 0){
			$sql = "SELECT person.*, p_person_ptkp.ptkp_code FROM person JOIN emp e ON (person.pid=e.pid) LEFT JOIN p_person_ptkp ON (person.status_id = p_person_ptkp.ppid) where 1=1 ";
		}else if($counter > 0){
			$sql = "SELECT person.*, p_person_ptkp.ptkp_code FROM person JOIN emp e ON (person.pid=e.pid) LEFT JOIN p_person_ptkp ON (person.status_id = p_person_ptkp.ppid) where person.pid IN (" . $sql_emp . ")";
		}

		// search person berdasarkan nama
		if($this->get_var("search_nama") != "" || $this->get_var("search_nama") != null){
			$nama = strtolower($this->get_var("search_nama"));
			$sql .= " and (LOWER(person.name_real) LIKE '%%{$nama}%%' OR LOWER(person.name_family) LIKE '%%{$nama}%%'
				OR LOWER(person.name_marga) LIKE '%%{$nama}%%' )";
			$vnamesearch = $nama;
		}

    $sql.= " AND person.pid<0";

		$tpl->assign(array('VNAMESEARCH' => $this->get_var("search_nama")));

		$sql .= " order by person.name_real";
        //echo "<pre>".$sql."</pre>";
		$rs=$base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}

		$p = new TeraNavbar($base);
		$p -> build_geturl();
		$rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
		$links = $p->getlinks("all", "on");
		$l = "";

		$rss = $base->db->Execute($sql);
		$count_row	= $rss->RecordCount();

		if($count_row > $base->kcfg['maxnum']){
			for ($y = 0; $y < count($links); $y++){
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);	
		}else{
			$tpl->assign('PREVNEXT','');
		}


		$d = new DateParse();

		while (!$rs->EOF)
		{
			$pid = $rs->fields['pid'];
			// JOB POSITION (DEPARTMENT TITLE)
			$sql_emp = "select dtname from p_departement_title where dtid = (select job_type_nr from emp where pid = '".$rs->fields['pid']."')";
			$rs_emp = $base->db->Execute($sql_emp);

			// BASE SALARY
			//$sql_salary = "select data from p_person_komponen where pid = '".$rs->fields['pid']."' and kopid='1'";
			/*$sql_salary = "select salary from p_person_salary where pid = '".$rs->fields['pid']."'";
			$rs_salary = $base->db->Execute($sql_salary);

			if($rs_salary->fields['salary'] == ""){
				$salary = $base->dbGetOne("select data from p_person_komponen where pid='" . $rs->fields['pid'] . "' and kopid='2'");
			}else{
				$salary = $rs_salary->fields['salary'];
			}*/
			
			$m = date('n');
			$y = date('Y');
			$rsmax = $base->dbQuery("SELECT bulan, tahun 
														FROM p_person_transaction 
														WHERE ('1-'||bulan::text||'-'||tahun::text)::date < '1-".$m."-".$y."'::date
															AND pid=".$rs->fields['pid']." AND kopid=2 AND COALESCE(numval,0) <> 0
														ORDER BY tahun DESC, bulan DESC LIMIT 1");
			
			$m_bef = ($rsmax->fields['bulan'] == '') ? 0 : $rsmax->fields['bulan'];
			$y_bef = ($rsmax->fields['tahun'] == '') ? 0 : $rsmax->fields['tahun'];
			
			$sq_sall = "SELECT CASE WHEN COALESCE(d.numval,0) <> 0 THEN d.numval
									WHEN COALESCE(c.numval,0) <> 0 THEN c.numval  
									ELSE a.base_sallary END AS base_sallary
								FROM p_departement_title a, emp b
								LEFT JOIN p_person_transaction c ON (c.pid=b.pid AND c.bulan='$m' AND c.tahun='".$y."' AND c.kopid=2)
								LEFT JOIN p_person_transaction d ON (d.pid=b.pid AND d.bulan='$m_bef' AND d.tahun='".$y_bef."' AND d.kopid=2)
								WHERE a.dtid=b.job_type_nr AND b.pid=".$rs->fields['pid']."";
			$salary = (float)$base->dbGetOne($sq_sall);

			// WORKING STATUS
			$leavepayment_function = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='9'");
			$end_date = $base->dbGetOne("select date_exit from emp where pid='$pid'");
			if($leavepayment_function == '2' && $end_date == ''){	// dibayar pada saat dia standby
				$disabled = "";
				$workingstatus = $base->dbGetOne("select workingstatus from emp where pid='$pid'");
				if($workingstatus=='t'){
					$active_checked = "checked";
					$standby_checked = "";
				}else{
					$active_checked = "";
					$standby_checked = "checked";
				}
			}else{
				$active_checked = "";
				$standby_checked = "";
				$disabled = "disabled";
			}

			// check apakah employee ini masih aktif ato udah berenti
			$end_date = $base->dbGetOne("select date_exit from emp where pid='$pid'");
			if($end_date){
				$vcommand = "Start Employee";
				$vpath = "startemployee";
			}else{
				$vcommand = "Resign";
				$vpath = "stopemployee";
			}

			$tpl->assignDynamic('row',array(
						'PID'					=> $pid,
						'VNIK'				=> $base->dbGetOne("select nik from emp where pid='" . $pid . "'"),
						'VNAME'				=> ucwords($rs->fields['name_real']),
						'VMARGA'			=> ucwords($rs->fields['name_marga']),
						'VSTATUS'			=> $rs->fields['ptkp_code'],
						'VSTARTDATE'	=> $d->isodate2date($rs->fields['date_birth']),
						'VBASESALARY'	=> "Rp. " . number_format($salary=="" ? "-":$salary, 2, ",", "."),
						'VPOSITION'		=> $rs_emp->fields['dtname'],
						'ACTIVE_CHECKED'	=> $active_checked,
						'STANDBY_CHECKED'	=> $standby_checked,
						'DISABLED'		=> $disabled,
						'VCOMMAND'		=> $vcommand,
						'VPATH'				=> $vpath,
						));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		//$tpl->assign('MOD','?mod=payroll_person_search&' . MYSID);
		//$tpl->assign('SEARCH',$base->getLang('Search Person '));
		//$tpl->assign('DOSEARCH',$base->getLang('Find'));
		$tpl->Assign(array(
					'NIK'		=> $base->getLang('NIK'),
					'NAME'	=> $base->getLang('Name'),
					'STATUS'=> $base->getLang('Status')
					));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_list_person ($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("payroll_mainemployee.html");
		$tpl->defineDynamicBlock('row');
		loadclass('dateparse');
		$d = new dateparse;

		$did = $this->get_var("did");
		$etid = $this->get_var("etid");
		$search_nama = $this->get_var('search_nama');
		$mode = $this->get_var('mode');
		$lid = $this->get_var("lid");

		$sql_department = "select name_short, did from p_department";
		$rs_department = $base->db->Execute($sql_department);

		$sql_type = "select typename, etid from p_emp_type";
		$rs_type = $base->db->Execute($sql_type);
		

		
		if ($did) $sqladd .= " AND b.did=$did";
		if ($etid) $sqladd .= " AND b.etid=$etid";
		if ($search_nama) $sqladd .= " AND lower(name_real) LIKE lower('%{$search_nama}%')";
		//if (!$did && !$etid && !$search_nama && ($this->get_var('dosearch')=='')) $sqladd .= " AND 1=2";
//		$base->db->debug = true;
		
		$sql_search = "SELECT a.pid,a.name_real,a.religion,a.sex,a.last_education,
		b.nik,b.date_join,b.is_discharged,
		c.name_short,d.dtname||' ('||d.dtcode||')' AS jabatan,
		e.typename||' ('||e.typecode||')' AS grade
		FROM person a JOIN emp b ON (a.pid=b.pid)
		LEFT JOIN p_department c ON (b.did=c.did)
		LEFT JOIN p_departement_title d ON (b.job_type_nr=d.dtid)
		LEFT JOIN p_emp_type e ON (b.etid=e.etid)
		WHERE 1=1 $sqladd
		ORDER BY a.name_real";
		
		if ($mode == 'xls')
		{
      $rs = $base->dbquery($sql_search);
      $this->no_format_money = true;
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename="list_emp.xls"');
      $tpl->defineDynamicBlock(array('hide1','hide2','hide3'));
      $tpl->Assign(array('hide1'=>'','hide2'=>'','hide2'=>''));
    	  
		}
    else
    {
      $p = new TeraNavbar($base);
  		$p -> build_geturl();
  		$rs = $p->Execute($sql_search, $base->kcfg['maxnum']-5, $base->kcfg['maxnum']-5);
  		$links = $p->getlinks("all", "on");
  		$l = "";
  
  		$rss = $base->db->Execute($sql_search);
  		$count_row	= $rss->RecordCount();
  
  		if($count_row > $base->kcfg['maxnum']-5)
  		{
  			for ($y = 0; $y < count($links); $y++)
  			{
  				$l .= $links[$y] ."&nbsp;&nbsp;";
  			}
  			$tpl->assign('PREVNEXT',$l);
  		}else{
  			$tpl->assign('PREVNEXT','');
  		}
    }
				
		
		
		if ($rs->EOF)
		{
		  $tpl->Assign('row','');
		}
		
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
			'PID'					=> $rs->fields['pid'],
			'VNIK'				=> $rs->fields['nik'],
			'VNAME'				=> ucwords($rs->fields['name_real']),
			'VMARGA'			=> ucwords($rs->fields['name_marga']),
			'VSTATUS'			=> $rs->fields['is_discharged']=='t' ? 'Sudah berhenti':'Masih bekerja',
			'VSTARTDATE'	=> $d->isodate2date($rs->fields['date_join']),
			'VBASESALARY'	=> $this->format_money($base,$rs->fields['gaji']),
			'VPOSITION'		=> $rs->fields['jabatan'],
			'ACTIVE_CHECKED'	=> $active_checked,
			'STANDBY_CHECKED'	=> $standby_checked,
			'DISABLED'		=> $disabled,
			'VCOMMAND'		=> $vcommand,
			'VPATH'				=> $vpath,
			'DEPT'				=> $rs->fields['name_short'],
			'JK'	=> ($rs->fields['sex']=='f') ? 'Perempuan':'Laki-laki',
			'AGAMA' => $rs->fields['religion'],
			'GRADE' => $rs->fields['grade'],
			'PENDIDIKAN' => $rs->fields['last_education'],
			));
			$tpl->parseConcatDynamic('row');			
			$rs->moveNext();
		}
		

		$tpl->Assign(array(
			'NIK'									=> $base->getLang('NIK'),
			'NAME'								=> $base->getLang('Name'),
			'STATUS'							=> $base->getLang('Status'),
			'STARTDATE'						=> $base->getLang('Birth Date'),
			'BASESALARY'					=> $base->getLang('Base Salary'),
			'POSITION'						=> $base->getLang('Position'),
			'WORKSTATUS'					=> $base->getLang('Working Status'),
			'COMMAND'							=> $base->getLang('Command'),
			'DEPARTMENT_MENUITEM'	=> $rs_department->GetMenu2('did', $did, true, false, 0, " class='textbox'"),
			'TYPE_MENUITEM'				=> $rs_type->GetMenu2('etid', $etid, true, false, 0, " class='textbox'"),
      'VNAMESEARCH' => $this->get_var("search_nama"),
		));		
//		echo "INI: $did";
		
		if ($mode == 'xls')
		{
		  $tpl->echoParsedPage();exit;
		}
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*	sub_add_person
	 *		buat NAMPILIN halaman tambah data database
	 */
	function sub_add_personOLD($base){/*{{{*/
        /**
         * Debug purpose don't delete!
         * Firman <firman@labs.karet.org>, 2005/04/28 12:30:31
         */
        #$base->kcfg['soft_error'] = true;
        #$base->db->debug = true;
//print_r($this->S);
		$tpl = $base->_get_tpl("payroll_inputemployee1.html");

		if($this->get_var('status_bank_account') != "edit")
    {
			$pid = $this->get_var('pid');
			$lid = $this->get_var('lid');
			$etid = $this->get_var('etid');
			$did = $this->get_var('did');
			$name = $this->get_var('name');
			$address = $this->get_var('address');
			$sex = $this->get_var('sex');
			$bankname = $this->get_var('bankname');
			$bankaccount = $this->get_var('bankaccount');
			$mobile = $this->get_var('mobile');
			$telp = $this->get_var('telp');
			$pob = $this->get_var('pob');
			$ppid = $this->get_var('ppid');
			$npwp = $this->get_var('npwp');
			$sd_tgl = $this->get_var('sd_tgl');
			$sd_bln = $this->get_var('sd_bln');
			$sd_thn = $this->get_var('sd_thn');
			$ed_tgl = $this->get_var('ed_tgl');
			$ed_bln = $this->get_var('ed_bln');
			$ed_thn = $this->get_var('ed_thn');
			$dob_tgl = $this->get_var('dob_tgl');
			$dob_bln = $this->get_var('dob_bln');
			$dob_thn = $this->get_var('dob_thn');
			$dtid = $this->get_var("dtid");

			$nilai1 = $this->get_var('nilai1');
			$nilai2 = $this->get_var('nilai2');
			$nilai7 = $this->get_var('nilai7');
			$nilai8 = $this->get_var('nilai8');
			$nilai9 = $this->get_var('nilai9');

			$baccountid = $this->get_var('baccountid');
		}
    else
    {
			$pid = $_SESSION['data_emp']['pid'];
			$lid = $_SESSION['data_emp']['lid'];
			$etid = $_SESSION['data_emp']['etid'];
			$did = $_SESSION['data_emp']['did'];
			$name = $_SESSION['data_emp']['name'];
			$address = $_SESSION['data_emp']['address'];
			$sex = $_SESSION['data_emp']['sex'];
			$bankname = $_SESSION['data_emp']['bankname'];
			$bankaccount = $_SESSION['data_emp']['bankaccount'];
			$mobile = $_SESSION['data_emp']['mobile'];
			$telp = $_SESSION['data_emp']['telp'];
			$pob = $_SESSION['data_emp']['pob'];
			$ppid = $_SESSION['data_emp']['ppid'];
			$npwp = $_SESSION['data_emp']['npwp'];
			$sd_tgl = $_SESSION['data_emp']['sd_tgl'];
			$sd_bln = $_SESSION['data_emp']['sd_bln'];
			$sd_thn = $_SESSION['data_emp']['sd_thn'];
			$ed_tgl = $_SESSION['data_emp']['ed_tgl'];
			$ed_bln = $_SESSION['data_emp']['ed_thn'];
			$ed_thn = $_SESSION['data_emp']['ed_thn'];
			$dob_tgl = $_SESSION['data_emp']['dob_tgl'];
			$dob_bln = $_SESSION['data_emp']['dob_bln'];
			$dob_thn = $_SESSION['data_emp']['dob_thn'];
			$dtid = $_SESSION['data_emp']['dtid'];

			$nilai1 = $_SESSION['data_emp']['nilai1'];
			$nilai2 = $_SESSION['data_emp']['nilai2'];
			$nilai7 = $_SESSION['data_emp']['nilai7'];
			$nilai8 = $_SESSION['data_emp']['nilai8'];
			$nilai9 = $_SESSION['data_emp']['nilai9'];

			$baccountid = $_SESSION['data_emp']['baccountid'];
		}

		if($nilai1 == ""){
			$nilai1 = "0";
		}
		if($nilai2 == ""){
			$nilai2 = "0";
		}
		if($nilai7 == ""){
			$nilai7 = "0";
		}
		if($nilai8 == ""){
			$nilai8 = "0";
		}		
		if($nilai9 == ""){
			$nilai9 = "0";
		}		


		$status = $this->get_var('status');
		$date = new dateparse();

		//$did = $this->get_var('did');

		// ambil nilai dari divider overtime
		$sql_divider_overtime = "select * from p_setup_overtime";
		$rs_divider_overtime = $base->db->Execute($sql_divider_overtime);

		$tpl -> Assign(array(
					'DIVIDER_OVERTIME'	=> $rs_divider_overtime->fields['divider'],

					'NAME'				=> $base->getLang('Name'),
					'ADDRESS'			=> $base->getLang('Address'),
					'SEX'					=> $base->getLang('Sex'),
					'TELP'				=> $base->getLang('Phone No'),
					'DEPARTMENT'	=> $base->getLang('Departement'),
					'JOBTITLE'		=> $base->getLang('Job Title'),
					'BANKNAME'		=> $base->getLang('Bank Name'),
					'BANKACCOUNT'	=> $base->getLang('Bank Account'),
					'EMPTYPE'			=> $base->getLang('Employee Type'),
					'MOBILE'			=> $base->getLang('Mobile No'),
					'POB'					=> $base->getLang('Place Of Birth'),
					'DOB'					=> $base->getLang('Date Of Birth'),
					'STATUS'			=> $base->getLang('Status'),
					'STARTINGDATE'=> $base->getLang('Starting Date'),
					'ENDDATE'			=> $base->getLang('End Date'),
					'LOCATION'		=> $base->getLang('Location'),
					'NPWP'				=> $base->getLang('NPWP'),

					'FIXSALARY'					=> $base->getLang('Base Salary'),
					//'NONFIXSALARY'			=> $base->getLang('Non Fix Salary'),
					'NONFIXSALARY'			=> $base->getLang('Basic'),
					'THR'								=> $base->getLang('THR'),
					'JAMSOSTEKCOM'			=> $base->getLang('Premi Jamsostek Company'),
					'JAMSOSTEKINDIVIDU'	=> $base->getLang('Premi Jamsostek Employee'),
					'TUNJANGANJABATAN'	=> $base->getLang('Tunjangan Jabatan'),
					'GEOGRAPICALBONUS'	=> $base->getLang('Field Allowance'),
					'FOODALLOWANCE'			=> $base->getLang('Food Allowance'),
					'LEAVEPAYMENT'			=> $base->getLang('Leave Payment'),
					'OVERTIME'					=> $base->getLang('Over Time'),
					'PESANGON'					=> $base->getLang('Pesangon')
						));

                    /*
					$sql_location = "select lname, lid from p_location";
					$rs_location = $base->db->Execute($sql_location);

					if($lid != ''){
						$lid_def = $base->dbGetOne("select lname from p_location where lid='$lid'");
						//echo	"<h1>YEUH1 : $lid_def</h1>";
					}
                    */

					$sql_department = "select name_short, did from p_department";
					$rs_department = $base->db->Execute($sql_department);

					if($etid != ''){
						$sql_emp_type_tmp = "select typename from p_emp_type where etid='$etid'";
						$rs_emp_type_tmp = $base->db->Execute($sql_emp_type_tmp);
					}
					$sql_emp_type = "select typename, etid from p_emp_type";
					$rs_emp_type = $base->db->Execute($sql_emp_type);


					if($ppid != ''){
						$sql_status_code_tmp = "select ptkp_code from p_person_ptkp where ppid='$ppid'";
						$rs_status_code_tmp = $base->db->Execute($sql_status_code_tmp);
					}
					$sql_status_ptkp = "select ptkp_code, ppid from p_person_ptkp order by ptkp_code";
					$rs_status_ptkp = $base->db->Execute($sql_status_ptkp);


					if($did != ''){
						$sql_jobtitle = "select dtcode, dtid from p_departement_title where did='$did'";
						$sql_did_tmp = "select name_short from p_department where did = '$did'";
						$rs_did_tmp = $base->db->Execute($sql_did_tmp);
					}
					else{
						$sql_jobtitle = "select dtcode, dtid from p_departement_title where did=".$rs_department->fields[1];
					}
					
					$rs_jobtitle = $base->db->Execute($sql_jobtitle);

					if($sex == 'm'){
						$male = "SELECTED";
						$female = "";
					}
					else if($sex == 'f'){
						$male = "";
						$female = "SELECTED";
					}

					if($etid != ''){
						$sql_kom = "select * from p_emp_type_komponen where etid='$etid'";
					}
					else{
						$sql_kom = "select * from p_emp_type_komponen where etid='".$rs_emp_type->fields[1]."'";
					}
					$rs_kom = $base->dbquery($sql_kom);
					for($j = 1; $j <= 11; $j++){
						$kom[$j] = "";
					}
					while(!$rs_kom->EOF){
						$i++;
						$kom[$i] = $rs_kom->fields['data'];
						if(($i == '1' || $i == '9') && $this->get_var('status') != 'edit'){
							$nilai = $rs_kom->fields['fungsi'];
							$tmp = "SELECTED_".$i."_".$nilai;
							$tpl->assign(array($tmp=>"selected"));
							$nilai = $rs_kom->fields['fungsi'];
							$tmp = "SELECTED_".$i."_".$nilai;
							$tpl->assign(array($tmp=>"selected"));
						}
						$rs_kom->MoveNext();
					}	
					$tpl->Assign(array(				
								'K[1]'	=> $base->getLang($kom[1]),
								'K[2]'	=> $base->getLang($kom[2]),
								'K[3]'	=> $base->getLang($kom[3]),
								'K[4]'	=> $base->getLang($kom[4]),
								'K[5]'	=> $base->getLang($kom[5]),
								'K[6]'	=> $base->getLang($kom[6]),
								'K[7]'	=> $base->getLang($kom[7]),
								'K[8]'	=> $base->getLang($kom[8]),
								'K[9]'	=> $base->getLang($kom[9]),
								'K[10]'	=> $base->getLang($kom[10]),
								'K[11]'	=> $base->getLang($kom[11])
								));

					// ambil session dari bank account, kalo udah ada, ganti tampilan.
					if($status == 'addnew')
          {
						//if($this->get_var('status_bank_account') == "edit"){
						if($this->get_var("new") != "true"){
							if(count($_SESSION['bank_account']) > 0){
								//$bankaccount_menuitem = "<select class='textbox'>";
								foreach($_SESSION['bank_account'] as $k=>$v){
									$bankaccount_menuitem .= "<option value=\"".$k."\"";
                  $bankaccount_menuitem .= ($this->get_var('baccountid')==$k)?' selected':'';
                  $bankaccount_menuitem .= ">".$v['bank']."-".$v['account_no']."-".$v['account_name']."</option>";
								}
								//$bankaccount_menuitem .= "</select><br>";
								$setup_bank_account = "Edit Bank Account";
							} else{
								$bankaccount_menuitem = "";
								$setup_bank_account = "Add New Bank Account";
							}
						} else{
							$_SESSION['bank_account'] = "";
							unset($_SESSION['bank_account']);
							$bankaccount_menuitem = "";
							$setup_bank_account = "Add New Bank Account";
						}
					} else if($status == 'edit'){
						if(strcasecmp($this->get_var('status_bank_account'), "edit") != 0){
							//$_SESSION['bank_account'] = "";
							//unset($_SESSION['bank_account']);

							$empid_tmp = $base->dbGetOne("select empid from emp where pid='$pid'");

							$sql_bank_account = "select * from p_bank_account where empid='".$empid_tmp."'";
							$rs_bank_account = $base->db->Execute($sql_bank_account);
							while(!$rs_bank_account->EOF){
								$arr = array();
								$arr['baccountid']	= $rs_bank_account->fields['baccountid'];
								$arr['bankid']			= $rs_bank_account->fields['bankid'];
								$arr['account_no']	= $rs_bank_account->fields['account_no'];
								$arr['account_name']= $rs_bank_account->fields['account_name'];
								$arr['bank']				= $base->dbGetOne("Select bank_name || ' ' || bank_cabang as bankname from bank where bankid = '". $rs_bank_account->fields['bankid'] . "'");		
								$_SESSION['bank_account'][] = $arr;

								$rs_bank_account->MoveNext();
							}
						}

						if(count($_SESSION['bank_account']) > 0){
							//$bankaccount_menuitem = "<select class='textbox'>";
							foreach($_SESSION['bank_account'] as $k=>$v){
								if($base->dbGetOne("select baccountid from emp where empid='".$base->dbGetOne("select empid from emp where pid='$pid'")."'") == $v['baccountid']){
									$sel_acc = "selected";
								}else{
									$sel_acc = "";
								}
								$bankaccount_menuitem .= "<option value=\"".$k."\" $sel_acc>".$v['bank']."-".$v['account_no']."-".$v['account_name']."</option>";
							}
							//$bankaccount_menuitem .= "</select><br>";
							$setup_bank_account = "Edit Bank Account This Employee";
						}else{
							$bankaccount_menuitem = "";
							$setup_bank_account = "Add Bank Account This Employee";
						}
					}

					if($status == 'addnew'){
						if($sd_tgl == ""){
							$sd_tgl = date("j");
						}
						if($sd_bln == ""){
							$sd_bln = date("n");
						}
						if($sd_thn == ""){
							$sd_thn = date("Y");
						}
						
						$tpl->Assign(array(
									'status'							=> $base->getLang('addnew'),
									'status_bank_account'	=> $this->get_var('status_bank_account'),

									'VNAME'					=> $base->getLang($name),
									'VMALE'					=> $base->getLang($male),
									'VFEMALE'				=> $base->getLang($female),
									'VADDRESS'			=> $base->getLang($address),
									'VTELP'					=> $base->getLang($telp),
									'VEMAIL'				=> $base->getLang(''),
									'VMOBILE'				=> $base->getLang($mobile),
									'VPOB'					=> $base->getLang($pob),
									'VBANKACCOUNT'	=> $base->getLang($bankaccount),
									'VNPWP'					=> $base->getLang($npwp),
									'VFIXSALARY'		=> $base->getLang(''),
									'VNONFIXSALARY'	=> $base->getLang(''),
									'VFOODALLOWANCE'=> $base->getLang(''),
									'VLEAVEPAYMENT'	=> $base->getLang(''),
									'VOVERTIME'			=> $base->getLang(''),
									//'VDOB'				=> $base->getLang('')
									'DOB_TANGGAL_MENUITEM'	=> $date->get_combo_option_date($dob_tgl),
									'DOB_BULAN_MENUITEM'		=> $date->get_combo_option_month($dob_bln),
									'VDOB_TAHUN'						=> $base->getLang($dob_thn),
									'SD_TANGGAL_MENUITEM'		=> $date->get_combo_option_date($sd_tgl),
									'SD_BULAN_MENUITEM'			=> $date->get_combo_option_month($sd_bln),
									'VSD_TAHUN'							=> $base->getLang($sd_thn),
									'ED_TANGGAL_MENUITEM'		=> $date->get_combo_option_date($ed_tgl),
									'ED_BULAN_MENUITEM'			=> $date->get_combo_option_month($ed_bln),
									'VED_TAHUN'							=> $base->getLang($ed_thn)
										));
									//echo	"<h1>$lid_def</h1>";
									
									$tpl->Assign(array(
												'STATUS_MENUITEM'			=> $rs_status_ptkp->GetMenu('ppid', $rs_status_code_tmp->fields[0], true, false, 0, "class='textbox'"),
												'DEPARTMENT_MENUITEM'	=> $rs_department->GetMenu('did', $rs_did_tmp->fields[0], true, false, 0, "onChange='getOption()' class='textbox'"),
												# 'LOCATION_MENUITEM'		=> $rs_location->GetMenu('lid', $lid_def, true, false, 0, "class='textbox'"),
												'EMP_TYPE_MENUITEM'		=> $rs_emp_type->GetMenu('etid', $rs_emp_type_tmp->fields[0], true, false, 0, "onChange='getOption()' class='textbox'"),
											  'JOBTITLE_MENUITEM'		=> $rs_jobtitle->GetMenu2('dtid', $dtid, true, false, 0, " class='textbox'"),
												'BANKACCOUNT_MENUITEM'=> $bankaccount_menuitem,
												'SETUP_BANK_ACCOUNT'	=> $setup_bank_account,

												'VFIXSALARY'					=> $nilai1,
												'VNONFIXSALARY'				=> $nilai2,
												'VFOODALLOWANCE'			=> $nilai7,
												'VLEAVEPAYMENT'				=> $nilai9,
												'VOVERTIME'						=> $nilai8
												));
					}
					else if($status == 'edit'){
						$sql = "select name_real, 
							addr_str, 
						sex, 
						ph_nr, 
						mobile_nr, 
						birth_place, 
						date_part('day', date_birth), 
						date_part('month', date_birth), 
						date_part('year', date_birth), 
						status_id 
							from person where pid = '$pid'";

						$rs = $base->db->Execute($sql);

						if($name == ''){
							$name = $rs->fields[0];
							$address = $rs->fields[1];
							$sex = $rs->fields[2];
							$telp = $rs->fields[3];
							$mobile = $rs->fields[4];
							$pob = $rs->fields[5];
							$dob_tgl = $rs->fields[6];
							$dob_bln = $rs->fields[7];
							$dob_thn = $rs->fields[8];
							$ppid = $rs->fields[9];
						}

						if($sex == 'm'){
							$male = "SELECTED";
							$female = "";
						}
						else if($sex == 'f'){
							$male = "";
							$female = "SELECTED";
						}

						$sql2 = "select pkid, pid, kopid, data from p_person_komponen where pid = '$pid'";
						$rs2 = $base->db->Execute($sql2);

						//$pkid

						$sql3 = "select empid, 
							pid, 
						date_part('day', date_join), 
						date_part('month', date_join), 
						date_part('year', date_join), 
						date_part('day', date_exit), 
						date_part('month', date_exit), 
						date_part('year', date_exit), 
						did, 
						lid, 
						etid
							from emp where pid = '$pid'";
						$rs3 = $base->db->Execute($sql3);

						if($etid != ''){
							$sql_kom = "select * from p_emp_type_komponen where etid='$etid'";
							$rs_kom = $base->dbquery($sql_kom);
							$i = 0;
							for($j = 1; $j <= 11; $j++){
								$kom[$j] = "";
							}
							while(!$rs_kom->EOF){
								$tmp = $rs_kom->fields[2];
								$kom[$tmp] = $rs_kom->fields['data'];
								if($tmp == '1'){
									$fixsalary = $rs_kom->fields[4];
									$nilai = $rs_kom->fields['fungsi'];
									$a = "SELECTED_".$tmp."_".$nilai;
									$tpl->assign(array($a=>"selected"));
								}
								elseif($tmp == '9'){
									$leavepayment = $rs_kom->fields[4];
									$nilai = $rs_kom->fields['fungsi'];
									$a = "SELECTED_".$tmp."_".$nilai;
									$tpl->assign(array($a=>"selected"));	
								}
								$rs_kom->MoveNext();
							}	
						}
						else{
							$etid = $rs3->fields['etid'];
							$sql_kom = "select * from p_person_komponen where pid='$pid'";
							$rs_kom = $base->dbquery($sql_kom);
							$i = 0;
							for($j = 1; $j <= 11; $j++){
								$kom[$j] = "";
							}
							while(!$rs_kom->EOF){
								$tmp = $rs_kom->fields[2];
								$kom[$tmp] = "checked";
								if($tmp == '1'){
									$fixsalary = $rs_kom->fields[4];
									$nilai = $rs_kom->fields['fungsi'];
									$a = "SELECTED_".$tmp."_".$nilai;
									$tpl->assign(array($a=>"selected"));
								}
								elseif($tmp == '2'){
									$nonfixsalary = $rs_kom->fields[4];
								}
								elseif($tmp == '7'){
									$foodallowance = $rs_kom->fields[4];
								}
								elseif($tmp == '9'){
									$leavepayment = $rs_kom->fields[4];
									$nilai = $rs_kom->fields['fungsi'];
									$a = "SELECTED_".$tmp."_".$nilai;
									$tpl->assign(array($a=>"selected"));	
								}
								elseif($tmp == '8'){
									$overtime = $rs_kom->fields[4];
								}
								$rs_kom->MoveNext();
							}
						}
						$tpl->Assign(array(				
									'K[1]'	=> $base->getLang($kom[1]),
									'K[2]'	=> $base->getLang($kom[2]),
									'K[3]'	=> $base->getLang($kom[3]),
									'K[4]'	=> $base->getLang($kom[4]),
									'K[5]'	=> $base->getLang($kom[5]),
									'K[6]'	=> $base->getLang($kom[6]),
									'K[7]'	=> $base->getLang($kom[7]),
									'K[8]'	=> $base->getLang($kom[8]),
									'K[9]'	=> $base->getLang($kom[9]),
									'K[10]'	=> $base->getLang($kom[10]),
									'K[11]'	=> $base->getLang($kom[11])
									));

						if($sd_tgl == ''){
							$sd_tgl = $rs3->fields[2];
							$sd_bln = $rs3->fields[3];
							$sd_thn = $rs3->fields[4];
							$ed_tgl = $rs3->fields[5];
							$ed_bln = $rs3->fields[6];
							$ed_thn = $rs3->fields[7];
							$did = $rs3->fields[8];
							$lid = $rs3->fields[9];
							$etid = $rs3->fields[10];
						}

						if($did != ''){
							$sql_jobtitle = "select dtcode, dtid from p_departement_title where did='$did'";
							$sql_did_tmp = "select name_short from p_department where did = '$did'";
							$rs_did_tmp = $base->db->Execute($sql_did_tmp);
						}
						else{
							$sql_jobtitle = "select dtcode, dtid from p_departement_title where did=".$rs_department->fields[1];
						}
						$rs_jobtitle = $base->db->Execute($sql_jobtitle);

						if($ppid != ''){
							$sql_status_code_tmp = "select ptkp_code from p_person_ptkp where ppid='$ppid'";
							$rs_status_code_tmp = $base->db->Execute($sql_status_code_tmp);
						}

						if($etid != ''){
							$sql_emp_type_tmp = "select typename from p_emp_type where etid='$etid'";
							$rs_emp_type_tmp = $base->db->Execute($sql_emp_type_tmp);
						}

						if($lid != ''){
							$lid_def = $base->dbGetOne("select lname from p_location where lid='$lid'");
							//echo	"<h1>YEUH2 : $lid_def</h1>";
						}

						if($dtid != ''){	// default option for p_department title
							$dtid_def = $base->dbGetOne("select dtcode from p_departement_title where dtid='$dtid'");
						}else{
							$asdf = intval($base->dbGetOne("select job_type_nr from emp where pid='$pid'"));
							$dtid_def = $base->dbGetOne("select dtcode from p_departement_title where dtid='$asdf'");
						}			

						$tpl->Assign(array(
									'status'	=> $base->getLang('edit'),
									'PID'			=> $base->getLang($pid),

									'VNAME'					=> $base->getLang($name),
									'VMALE'					=> $base->getLang($male),
									'VFEMALE'				=> $base->getLang($female),
									'VADDRESS'			=> $base->getLang($address),
									'VTELP'					=> $base->getLang($telp),
									'VEMAIL'				=> $base->getLang(''),
									'VMOBILE'				=> $base->getLang($mobile),
									'VPOB'					=> $base->getLang($pob),
									'VBANKACCOUNT'	=> $base->getLang($bankaccount),
									'VNPWP'					=> $base->getLang($npwp),
									'VFIXSALARY'		=> ($base->getLang($fixsalary)=="" ? $nilai1:$fixsalary),
									'VNONFIXSALARY'	=> ($base->getLang($nonfixsalary)=="" ? $nilai2:$nonfixsalary),
									'VFOODALLOWANCE'=> ($base->getLang($foodallowance)=="" ? $nilai7:$foodallowance),
									'VLEAVEPAYMENT'	=> ($base->getLang($leavepayment)=="" ? $nilai9:$leavepayment),
									'VOVERTIME'			=> ($base->getLang($overtime)=="" ? $nilai8:$overtime),
									//'VDOB'				=> $base->getLang('')
									'DOB_TANGGAL_MENUITEM'	=> $date->get_combo_option_date($dob_tgl),
									'DOB_BULAN_MENUITEM'		=> $date->get_combo_option_month($dob_bln),
									'VDOB_TAHUN'						=> $base->getLang($dob_thn),
									'SD_TANGGAL_MENUITEM'		=> $date->get_combo_option_date($sd_tgl),
									'SD_BULAN_MENUITEM'			=> $date->get_combo_option_month($sd_bln),
									'VSD_TAHUN'							=> $base->getLang($sd_thn),
									'ED_TANGGAL_MENUITEM'		=> $date->get_combo_option_date($ed_tgl),
									'ED_BULAN_MENUITEM'			=> $date->get_combo_option_month($ed_bln),
									'VED_TAHUN'							=> $base->getLang($ed_thn)
										));
									$tpl->Assign(array(
												'STATUS_MENUITEM'			=> $rs_status_ptkp->GetMenu('ppid', $rs_status_code_tmp->fields[0], false, false, 0, "class='textbox'"),
												'DEPARTMENT_MENUITEM'	=> $rs_department->GetMenu('did', $rs_did_tmp->fields[0], false, false, 0, "onChange='getOption()' class='textbox'"),
												# 'LOCATION_MENUITEM'		=> $rs_location->GetMenu('lid', $lid_def, false, false, 0, "class='textbox'"),
												'EMP_TYPE_MENUITEM'		=> $rs_emp_type->GetMenu('etid', $rs_emp_type_tmp->fields[0], false, false, 0, "onChange='getOption()' class='textbox'"),
												'JOBTITLE_MENUITEM'		=> $rs_jobtitle->GetMenu('dtid', $dtid_def, false, false, 0, " class='textbox'"),

												'BANKACCOUNT_MENUITEM'=> $bankaccount_menuitem,
												'SETUP_BANK_ACCOUNT'	=> $setup_bank_account,
												));
					}

					$this->tpl = $tpl;
					}/*}}}*/

					function sub_acts_add_person($base){/*{{{*/
						$checkbox = $this->get_var("checkbox");
						// ambil komponen id, buat diassign ke array nya
						$sql_tmp = "select kopid from p_komponen_pp order by kopid";
						$rs_tmp = $base->db->Execute($sql_tmp);
						while(!$rs_tmp -> EOF){
							$tmp = $rs_tmp->fields[0];
							if($checkbox[$tmp] != ''){
								echo	"$tmp = ok\n";
							}else{
								echo	"$tmp = no\n";
							}
							$rs_tmp->MoveNext();
						}
					}/*}}}*/
					/*	sub_act_add_person
					 *	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
					 *	fungsi ini berfungsi buat nge-insert + nge-update record
					 */
					function sub_act_add_personOLD($base){/*{{{*/
            $base->db->beginTrans();
                        /**
                         * Debug purpose don't delete!
                         * Firman <firman@labs.karet.org>, 2005/04/28 12:30:31
                         */
                        $base->kcfg['soft_error'] = true;
                        //$base->db->debug = true;

						$pid = $this->get_var('pid');

                        /**
                         * Removed p_location, db column 'lid' not dropped.
                         * Firman <firman@labs.karet.org>, 2005/04/28 12:20:50
                         *
                         * Coba masukkan sembarang lid dari table p_location.
                         */
						# $lid = $this->get_var('lid');
                        $lid = $base->dbGetOne('SELECT lid FROM p_location LIMIT 1');

						$did = $this->get_var('did');
						$etid = $this->get_var('etid');
						$dtid = $this->get_var('dtid');
						$name = $this->get_var('name');
						$address = $this->get_var('address');
						$sex = $this->get_var('sex');
						$bankname = $this->get_var('bankname');
						$bankaccount = $this->get_var('bankaccount');
						$mobile = $this->get_var('mobile');
						$telp = $this->get_var('telp');
						$pob = $this->get_var('pob');
						$ppid = $this->get_var('ppid');
						$npwp = $this->get_var('npwp');
						$status = $this->get_var('status');
						$dob = $this->get_var('dob_tanggal')."/".$this->get_var("dob_bulan")."/".$this->get_var("dob_tahun");
						$start_date = $this->get_var('sd_tanggal')."/".$this->get_var('sd_bulan')."/".$this->get_var('sd_tahun');
						if($this->get_var("ed_tahun")!=""){
							$end_date = $this->get_var('ed_tanggal')."/".$this->get_var('ed_bulan')."/".$this->get_var('ed_tahun');
						}

						$status_ptkp = $this->get_var("status_ptkp");
						$position = $this->get_var("position");
						$location = $this->get_var("location");
						$submit = $this->get_var("Submit");
						$status_id = $this->get_var("ppid");
						$status = $this->get_var("status");

						$baccountid = $this->get_var('baccountid');


						if($submit == "Simpan"){
							if($status == 'addnew'){
								$sql = "insert into person(pid, name_real, addr_str, sex, ph_nr, mobile_nr, birth_place, date_birth, status_id)
									values(
											nextval('public.person_pid_seq'::text), 
											'$name', 
											'$address', 
											'$sex', 
											'$telp', 
											'$mobile', 
											'$pob', 
											'$dob', 
											'$status_id'
											)";

								if($base->db->Execute($sql) === false){
									print 'error inserting : '.$base->db->ErrorMsg(	);
								}

								$rs = $base->db->Execute("select nextval('public.person_pid_seq'::text)");
								$pid=$rs->fields[0];
								$pid--;			

								// ambil & masukkin data komponen:
								$checkbox = $this->get_var('checkbox');
								$nilai = $this->get_var('Nilai');

								// ambil komponen id, buat diassign ke array nya
								$sql_tmp = "select kopid from p_komponen_pp";
								$rs_tmp = $base->db->Execute($sql_tmp);

								while(!$rs_tmp -> EOF){
									$tmp = $rs_tmp->fields[0];
									if($checkbox[$tmp] != ''){// kalo komponen ini dicheck, maka masukkin ke database, jika tidak, maka datanya tidak dimasukkan
										if($tmp == '1' || $tmp == '9'){	// ambil fungsinya
											$fungsi = $nilai[$tmp];
										}else{
											$fungsi = 1;	// fungsi default == 1;
										}
										$sql_tmp = "insert into p_person_komponen(pkid, pid, kopid, data, fungsi)
											values(nextval('public.p_person_komponen_pkid_seq'::text), '$pid', '$tmp', '". round($nilai[$tmp]) ."', '$fungsi')";
										if($base->db->Execute($sql_tmp) === false){
											print 'error inserting : '.$base->db->ErrorMsg(	);
										}
									}
									$rs_tmp->MoveNext();
								}

								// generate NIK buat emp
								//$nik = $etid=="1" ? "AP-":($etid=="2" ? "LP-":($etid=="3" ? "TP-":""));
								//$empid = $base->dbGetOne("select nextval('public.emp_empid_seq'::text)");
								$nik_code = $base->dbGetOne("select typecode from p_emp_type where etid='$etid'");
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
								$empid = $base->dbGetOne("select nextval('public.emp_empid_seq'::text)");
								// masukkin data ke tabel emp
								//$sql = "insert into emp(empid, pid, date_join, date_exit, did, lid, etid, job_type_nr, nik) 
								//		values('$empid', '$pid', '$start_date', $end_date, '$did', '$lid', '$etid', '$dtid', '$nik')";
								$sql = "insert into emp(empid, pid, date_join, did, lid, etid, job_type_nr, nik) 
									values('$empid', '$pid', '$start_date', '$did', '$lid', '$etid', '$dtid', '$nik')";

                                //print $sql;die;
								if($base->db->Execute($sql) === false){
									print 'error inserting : '.$base->db->ErrorMsg(	);
                                    die;
								}

								// masukkin data ke dalam tabel p_bank_account
								if(count($_SESSION['bank_account']) > 0){
									foreach($_SESSION['bank_account'] as $k=>$v){
										if(strcasecmp($k, $baccountid)==0){
											// update table emp, masukkin bank eccound id defaultnya
											$bacc = $base->dbGetOne("select nextval('public.bank_account_baccountid_seq'::text) from p_bank_account");
											$sql_emp = "update emp set baccountid = '$bacc' where empid='$empid'";
											$base->db->Execute($sql_emp);

											$bankid = $v['bankid'];
											$account_name = $v['account_name'];
											$account_no = $v['account_no'];
											$sql_bank_account = "insert into p_bank_account(baccountid, empid, bankid, account_name, account_no) 
												values('$bacc', '$empid', '$bankid', '$account_name', '$account_no')";
											$base->db->Execute($sql_bank_account);
										}else{
											$bankid = $v['bankid'];
											$account_name = $v['account_name'];
											$account_no = $v['account_no'];
											$sql_bank_account = "insert into p_bank_account(baccountid, empid, bankid, account_name, account_no) 
												values(nextval('public.bank_account_baccountid_seq'::text), '$empid', '$bankid', '$account_name', '$account_no')";
											$base->db->Execute($sql_bank_account);
										}
									}

									// apabila default id nya == 'cash', maka masukkin, kalo engga, ya engga usah
									if($baccountid == "cash"){
										//echo	"if kedua\n\n";
										// update table emp, masukkin bank account id defaultnya
										//$bacc = $base->dbGetOne("select nextval('public.bank_account_baccountid_seq'::text) from p_bank_account");
										$sql_emp = "update emp set baccountid = '$baccountid' where empid='$empid'";
										$base->db->Execute($sql_emp);
									}

									// ancurin sessionnya
									$_SESSION['bank_account'] = "";
									unset($_SESSION['bank_account']);
								}else{	// kalo engga ada bankaccountnya, berarti defaultnya 'cash'
									$sql_emp = "update emp set baccountid = 'cash' where empid='$empid'";
									$base->db->Execute($sql_emp);
								}
								// ancurin session data_emp
								$_SESSION['data_emp'] = "";
								unset($_SESSION['data_emp']);
							}
							else if($status == 'edit'){
								$pid = $this->get_var("pid");
								//echo	"pid = $pid";
								$sql = "update person set name_real='$name', addr_str='$address', sex='$sex', ph_nr='$telp', 
									mobile_nr='$mobile', birth_place='$pob', date_birth='$dob', status_id='$status_id' where pid = '$pid'";

								if($base->db->Execute($sql) === false){
									print 'error updating : '.$base->db->ErrorMsg(	);
								}

								// delete record komponen dulu
								$sql_del = "delete from p_person_komponen where pid = '$pid'";
								$rs_del = $base->db->Execute($sql_del);

								// ambil & update data komponen:
								$checkbox = $this->get_var('checkbox');
								$nilai = $this->get_var('Nilai');

								$sql_tmp = "select kopid from p_komponen_pp";
								$rs_tmp = $base->db->Execute($sql_tmp);

								while(!$rs_tmp -> EOF){
									$tmp = $rs_tmp->fields[0];
									if($checkbox[$tmp] != ''){// kalo komponen ini dicheck, maka masukkin ke database, jika tidak, maka datanya tidak dimasukkan
										if($tmp == '1' || $tmp == '9'){	// ambil fungsinya
											$fungsi = $nilai[$tmp];
										}else{
											$fungsi = 1;	// fungsi default == 1;
										}
										$sql_tmp = "insert into p_person_komponen(pkid, pid, kopid, data, fungsi)
											values(nextval('public.p_person_komponen_pkid_seq'::text), '$pid', '$tmp', '". round($nilai[$tmp]) ."', '$fungsi')";
										if($base->db->Execute($sql_tmp) === false){
											print 'error inserting : '.$base->db->ErrorMsg(	);
										}
									}
									$rs_tmp->MoveNext();
								}

								$nik = $base->dbGetOne("select nik from emp where pid='$pid'");
								/*echo	"nik = $nik";
									echo	"etid = $etid";*/
								// check, apakah employee tipe nya sama dgn yang sebelomnya
								$prev_etid = $base->dbGetOne("select etid from emp where pid='$pid'");
								//echo	"prev_etid = $prev_etid";
								if(($prev_etid != $etid) || ($nik == "")){	// kalo beda, generate nik yang baru, berdasarkan nomor urut tipe itu
									$nik_code = $base->dbGetOne("select typecode from p_emp_type where etid='$etid'");
									//echo	"nik_code = $nik_code";
									$cadangan = 1;
									do{
										$nik = $nik_code . "-";
										// ambil nomor urut untuk TIPE employee ini
										$empid = $base->dbGetOne("select count(empid) from emp where etid='$etid'");
										//echo	"empid = $empid<br>";
										$empid += $cadangan;
										//echo	"empid = $empid<br>";
										$nik .= $empid<10 ? "000":($empid<100 ? "00":($empid<1000 ? "0":""));
										$nik .= $empid;
										//echo	"nik baru = $nik<br>";
										$udahada = $base->dbGetOne("select empid from emp where nik='$nik'");
										//echo	"udahada = $udahada<br>";
										if($udahada!=''){
											//echo	"udah ada<br>";
											$nik = "";
											$cadangan++;
										}else{
											//echo	"break<br>";
											break;
										}
									}while(true);
								}else{										// kalo sama, pake nik yang lama ajah
									$nik = $base->dbGetOne("select nik from emp where pid='$pid'");
									$empid = $base->dbGetOne("select empid from emp where pid='$pid'");
								}

								// update data ke tabel emp
								//echo	"dtid = " . $dtid;
								//$sql = "update emp set date_join='$start_date', date_exit='$end_date', did='$did', lid='$lid', etid='$etid', job_type_nr='$dtid', nik='$nik' where pid='$pid'";
								$sql = "update emp set date_join='$start_date', did='$did', lid='$lid', etid='$etid', job_type_nr='$dtid', nik='$nik' where pid='$pid'";

								if($base->db->Execute($sql) === false){
									print 'error inserting : '.$base->db->ErrorMsg(	);
								}
							}

							//die("count = " . count($_SESSION['bank_account']));

							// masukkin data ke dalam tabel p_bank_account
							if(count($_SESSION['bank_account']) > 0){
								// hapus semua bank accoount milik emp ini
								$sql_delete_bank_account = "delete from p_bank_account where empid='$empid'";
								$base->db->Execute($sql_delete_bank_account);
								//print_r($_SESSION['bank_account']);
									//echo	"\nbaccountid = $baccountid\n\n";*/
								//die("length = " . count($_SESSION['bank_account']));

								//reset($_SESSION['bank_account']);
                                #$base->kcfg['soft_error'] = true;
                                #$base->db->debug = true;
								foreach($_SESSION['bank_account'] as $k=>$v){
									//echo	"<h1>nih, k=$k</h1><br>";
									//print_r($v);
									//echo	"\n\n";
									//echo	"k = $k, baccountid = $baccountid<br>";
									if(strcasecmp($k, $baccountid)==0){
										//echo	"if pertama\n\n";
										// update table emp, masukkin bank account id defaultnya
										//$bacc = $base->dbGetOne("select nextval('public.bank_account_baccountid_seq'::text) from p_bank_account");
										$bacc = $base->dbGetOne("select nextval('public.bank_account_baccountid_seq'::text)");
                                        $sql_emp = "update emp set baccountid = '$bacc' where empid='$empid'";
										$base->db->Execute($sql_emp);

										$bankid = $v['bankid'];
										$account_name = $v['account_name'];
										$account_no = $v['account_no'];
										$sql_bank_account = "insert into p_bank_account(baccountid, empid, bankid, account_name, account_no)
											values('$bacc', '$empid', '$bankid', '$account_name', '$account_no')";
										$base->db->Execute($sql_bank_account);
									}else{
										//echo	"if ketiga,empid=$empid\n\n";
										//$bacc = $base->dbGetOne("select nextval('public.bank_account_baccountid_seq'::text) from p_bank_account");
										$bacc = $base->dbGetOne("select nextval('public.bank_account_baccountid_seq'::text)");
                                        $bankid = $v['bankid'];
										$account_name = $v['account_name'];
										$account_no = $v['account_no'];
										$sql_bank_account = "insert into p_bank_account(baccountid, empid, bankid, account_name, account_no)
											values('$bacc', '$empid', '$bankid', '$account_name', '$account_no')";
										$base->db->Execute($sql_bank_account);
										//echo	"sql : $sql_bank_account<br>\n";
										//echo	"db: " . $base->db->Execute($sql_bank_account);
									}
									//print_r($v);
								}
								// apabila default id nya == 'cash', maka masukkin, kalo engga, ya engga usah
								if($baccountid == "cash"){
									//echo	"if kedua\n\n";
									// update table emp, masukkin bank account id defaultnya
									//$bacc = $base->dbGetOne("select nextval('public.bank_account_baccountid_seq'::text) from p_bank_account");
									$sql_emp = "update emp set baccountid = '$baccountid' where empid='$empid'";
									$base->db->Execute($sql_emp);
								}

								// ancurin sessionnya
								$_SESSION['bank_account'] = "";
								unset($_SESSION['bank_account']);
							}else{	// kalo engga ada bankaccountnya, berarti defaultnya 'cash'
								$sql_emp = "update emp set baccountid = 'cash' where empid='$empid'";
								$base->db->Execute($sql_emp);
							}

              if ($base->db->debug === true)
              {
                $base->db->rollbackTrans();
                exit;
              }

            $base->db->commitTrans();
							//die("");

							// ancurin session data_emp
							$_SESSION['data_emp'] = "";
							unset($_SESSION['data_emp']);

							echo	"<script>location.replace('?mod=payroll_person&cmd=list_person');</script>";
						}
						else if($submit == "Batal"){
							// ancurin session yg udah dibikin
							$_SESSION['data_emp'] = "";
							unset($_SESSION['data_emp']);
							$_SESSION['bank_account'] = "";
							unset($_SESSION['bank_account']);

							echo	"<script>location.replace('?mod=payroll_person&cmd=list_person');</script>";
						}
					}/*}}}*/

	function sub_add_person($base)/*{{{*/
	{
		//$base->db->debug = true;
		print_r($_SESSION['bank_account']);
		$tpl = $base->_get_tpl('payroll_inputemployee1.html');
		$pid = $this->get_var('pid');
		$status = $this->get_var('status');
		$date = new dateparse();
		
		$addsql = ($pid == '') ? "AND 1=2" : "AND a.pid =".$pid."";
		
		$sql = "select b.nik, name_real, addr_str, sex, ph_nr, mobile_nr, birth_place 
							, date_part('day', date_birth) as dob_tgl, date_part('month', date_birth) as dob_bln, date_part('year', date_birth) as dob_thn
							, status_id, b.did, b.etid, b.lid, b.empid, b.job_type_nr,b.nik
							, date_part('day', date_join) as sd_tgl, date_part('month', date_join) as sd_bln, date_part('year', date_join) as sd_thn
							, b.npwp, b.nomor_jamsostek, b.prev_gaji, b.prev_pph, b.empid, a.blood_group
						from person a, emp b
						where a.pid=b.pid ".$addsql;
						
		$rs = $base->dbQuery($sql);
		
		$lid 			= $this->get_var('lid', $rs->fields['lid']);
		$etid 		= $this->get_var('etid', $rs->fields['etid']);
		$did 			= $this->get_var('did', $rs->fields['did']);
		$name 		= $this->get_var('name', $rs->fields['name_real']);
		$address 	= $this->get_var('address', $rs->fields['addr_str']);
		$sex 			= $this->get_var('sex', $rs->fields['sex']);
		$bankname = $this->get_var('bankname');
		$bankaccount = $this->get_var('bankaccount');
		$mobile 	= $this->get_var('mobile', $rs->fields['mobile_nr']);
		$telp 		= $this->get_var('telp', $rs->fields['ph_nr']);
		$pob 			= $this->get_var('pob', $rs->fields['birth_place']);
		$ppid 		= $this->get_var('ppid', $rs->fields['status_id']);
		$npwp 		= $this->get_var('npwp', $rs->fields['npwp']);
		$nomor_jamsostek = $this->get_var('nomor_jamsostek', $rs->fields['nomor_jamsostek']);
		$prev_gaji = $this->get_var('prev_gaji', $rs->fields['prev_gaji']);
		$prev_pph = $this->get_var('prev_pph', $rs->fields['prev_pph']);
		$sd_tgl 	= $this->get_var('sd_tgl', $rs->fields['sd_tgl']);
		$sd_bln 	= $this->get_var('sd_bln', $rs->fields['sd_bln']);
		$sd_thn 	= $this->get_var('sd_thn', $rs->fields['sd_thn']);
		$ed_tgl 	= $this->get_var('ed_tgl');
		$ed_bln 	= $this->get_var('ed_bln');
		$ed_thn 	= $this->get_var('ed_thn');
		$dob_tgl 	= $this->get_var('dob_tgl', $rs->fields['dob_tgl']);
		$dob_bln 	= $this->get_var('dob_bln', $rs->fields['dob_bln']);
		$dob_thn 	= $this->get_var('dob_thn', $rs->fields['dob_thn']);
		$dtid 		= $this->get_var("dtid", $rs->fields['dtid']);
    $nik = $this->get_var('nik', $rs->fields['nik']);
    $blood_group = $this->get_var('blood_group', $rs->fields['blood_group']);
		
		$male = ($sex == 'm') ? 'selected' : '';
		$female = ($sex == 'f') ? 'selected' : '';
		
		$sql_department = "select name_short, did from p_department";
		$rs_department = $base->dbQuery($sql_department);
		if($did == '') $did = $rs_department->fields['did'];
		
		$rs_job_title = $base->dbQuery("select dtcode||' - '||dtname, dtid from p_departement_title where did='$did'");
		
		$sql_status_ptkp = "select ptkp_code, ppid from p_person_ptkp order by ptkp_code";
		$rs_status_ptkp = $base->db->Execute($sql_status_ptkp);
		
		$sql_emp_type = "select typename, etid from p_emp_type";
		$rs_emp_type = $base->db->Execute($sql_emp_type);
		
		$addsql = ($pid == '') ? "1=2" : "pid=$pid";
		$sq_emp = "SELECT baccountid,empid FROM emp WHERE $addsql";
		$rs_emp = $base->dbQuery($sq_emp);
		
		
		$baccountid = $this->get_var('baccountid', $rs_emp->fields['baccountid']);

		if($pid != '')
		{
			$addsql = ($rs_emp->fields['empid'] == '') ? " AND 1=2" : " AND a.empid='".$rs_emp->fields['empid']."'";
			$sql_baccount = " SELECT 'Cash', 'cash' UNION
												SELECT bank_name || ', ' || bank_cabang ||' (Acc. Name: '|| account_name || ', Acc. No: '||account_no||' )', a.bankid::text 
												FROM p_bank_account a, p_bank b WHERE a.bankid=b.bankid $addsql";
		}
		else
		{
			$sql_baccount = " SELECT 'Cash', 'cash' ";
			if(is_array($_SESSION['bank_account']))
			{
				foreach($_SESSION['bank_account'] as $k => $v)
				{
					$sql_baccount .= " UNION SELECT '".$v['bank']."', $k::text";
				}
			}
		}
		
		$rs_baccount = $base->dbQuery($sql_baccount);
		if($rs_baccount->EOF)
			$setup_bank_account = "Add Bank Account This Employee";
		else
			$setup_bank_account = "Edit Bank Account This Employee";
		
		$bankaccount_menuitem = $rs_baccount->getMenu2('baccountid', $baccountid, false, false);

		if($status == 'addnew'){
			if($sd_tgl == ""){
				$sd_tgl = date("j");
			}
			if($sd_bln == ""){
				$sd_bln = date("n");
			}
			if($sd_thn == ""){
				$sd_thn = date("Y");
			}
		}
    
    $sq_blood = "SELECT 'A', 'A' UNION SELECT 'B', 'B' UNION SELECT 'AB', 'AB' UNION SELECT 'O', 'O'";
    $rs_blood = $base->dbQuery($sq_blood);
    $cb_blood = $rs_blood->getMenu2('blood_group', $blood_group, false, false);

		$tpl -> Assign(array(
			'PID'					=> $pid,
			'status'			=> $status,
			'NAME'				=> $base->getLang('Name'),
			'ADDRESS'			=> $base->getLang('Address'),
			'SEX'					=> $base->getLang('Sex'),
			'TELP'				=> $base->getLang('Phone No'),
			'DEPARTMENT'	=> $base->getLang('Departement'),
			'JOBTITLE'		=> $base->getLang('Position'),
			'BANKNAME'		=> $base->getLang('Bank Name'),
			'BANKACCOUNT'	=> $base->getLang('Bank Account'),
			'EMPTYPE'			=> $base->getLang('Employee Type'),
			'MOBILE'			=> $base->getLang('Mobile No'),
			'POB'					=> $base->getLang('Place Of Birth'),
			'DOB'					=> $base->getLang('Date Of Birth'),
			'STATUS'			=> $base->getLang('Status'),
			'LOCATION'		=> $base->getLang('Location'),
			'NPWP'				=> $base->getLang('NPWP'),
			'STARTINGDATE'=> $base->getLang('Starting Date'),
      'BLOOD_TYPE'  => $base->getLang('Blood Type'),
      'VBLOOD_TYPE' => $cb_blood,
			
			'PID'			=> $base->getLang($pid),
			'VNAME'		=> $name,
      'VNIK'    => $nik,
			'vmale'		=> $male,
			'vfemale'	=> $female,
			'VADDRESS'=> $address,
			'VTELP'		=> $telp,
			'VMOBILE'	=> $mobile,
			'VPOB'		=> $pob,
			'VBANKACCOUNT'	=> $bankaccount,
			'VNPWP'		=> $npwp,
      'VEMPID'  => $rs->fields['empid'],
			'DOB_TANGGAL_MENUITEM'	=> $date->get_combo_option_date($dob_tgl),
			'DOB_BULAN_MENUITEM'		=> $date->get_combo_option_month($dob_bln),
			'VDOB_TAHUN'						=> $base->getLang($dob_thn),
			'SD_TANGGAL_MENUITEM'		=> $date->get_combo_option_date($sd_tgl),
			'SD_BULAN_MENUITEM'			=> $date->get_combo_option_month($sd_bln),
			'VSD_TAHUN'							=> $base->getLang($sd_thn),
			'ED_TANGGAL_MENUITEM'		=> $date->get_combo_option_date($ed_tgl),
			'ED_BULAN_MENUITEM'			=> $date->get_combo_option_month($ed_bln),
			'VED_TAHUN'							=> $base->getLang($ed_thn),
			'DEPARTMENT_MENUITEM'		=> $rs_department->getMenu2('did', $did, false, false, 0, "onChange='getOption()' class='textbox'"),
			'JOBTITLE_MENUITEM'			=> $rs_job_title->getMenu2('dtid', $dtid, false, false, 0, "onChange='getOption()' class='textbox'"),
			'STATUS_MENUITEM'				=> $rs_status_ptkp->GetMenu2('ppid', $ppid, false, false, 0, "class='textbox'"),
			'EMP_TYPE_MENUITEM'			=> $rs_emp_type->GetMenu2('etid', $etid, false, false, 0, "class='textbox'"),
			'BANKACCOUNT_MENUITEM'	=> $bankaccount_menuitem,
			'SETUP_BANK_ACCOUNT'		=> $setup_bank_account,
			'VNO_JAMSOSTEK'					=> $nomor_jamsostek,
			'VPENGHASILAN_SEBELUMNYA'	=> $prev_gaji,
			'VPPH_SEBELUMNYA'	=> $prev_pph,
      'HREF_BATAL'  => ($status == 'add') ? "window.location.replace('?mod=payroll_person&cmd=list_person&".SID."');" : "window.location.replace('?mod=payroll_person&cmd=emp_detail&pid=".$pid."')",
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_add_person($base)/*{{{*/
	{
		//$base->db->debug = true;
		$did 			= $this->get_var('did');
		$etid 		= $this->get_var('etid');
		$dtid 		= $this->get_var('dtid');
		$name 		= $this->get_var('name');
		$address 	= $this->get_var('address');
		$sex 			= $this->get_var('sex');
		$bankname = $this->get_var('bankname');
		$bankaccount 	= $this->get_var('bankaccount');
		$mobile = $this->get_var('mobile');
		$telp 	= $this->get_var('telp');
		$pob 		= $this->get_var('pob');
		$ppid 	= $this->get_var('ppid');
		$npwp 	= $this->get_var('npwp');
		$status = $this->get_var('status');
    $nik = $this->get_var('nik');
    $blood_group = $this->get_var('blood_group');
		$nomor_jamsostek = $this->get_var('nomor_jamsostek');
		$prev_gaji = $this->get_var('prev_gaji');
		$prev_pph = $this->get_var('prev_pph');
		$dob 		= $this->get_var('dob_tanggal')."/".$this->get_var("dob_bulan")."/".$this->get_var("dob_tahun");
		$start_date = $this->get_var('sd_tanggal')."/".$this->get_var('sd_bulan')."/".$this->get_var('sd_tahun');
		if($this->get_var("ed_tahun")!=""){
			$end_date = $this->get_var('ed_tanggal')."/".$this->get_var('ed_bulan')."/".$this->get_var('ed_tahun');
		}
		$status_id = $this->get_var("ppid");
		$baccountid = $this->get_var('baccountid');
		
		$base->dbQuery("SELECT * FROM person WHERE 1=2 FOR UPDATE");
		$base->dbQuery("SELECT * FROM emp WHERE 1=2 FOR UPDATE");
		
		$pid = $this->get_var("pid", $base->dbGetOne("SELECT MIN(pid)-1 FROM person"));
		
		$addsql = ($this->get_var('pid') == '') ? "AND 1=2" : "AND pid=$pid";
		$sql_person = "SELECT * FROM person WHERE 1=1 ".$addsql."";
		$rs_person = $base->dbQuery($sql_person);
		
		$rec = array(
			'pid'				=> $pid,
			'name_real'	=> $name, 
			'addr_str'	=> $address, 
			'sex'				=> $sex, 
			'ph_nr'			=> $telp, 
			'mobile_nr'	=> $mobile, 
			'birth_place'	=> $pob, 
			'date_birth'	=> $dob, 
			'status_id'		=> $status_id,
			'is_emp'	    => 't',
      'blood_group' => $blood_group,
		);
    
    if($_FILES['photo']['name'] != '')
    {
      $rec['photo'] = $_FILES['photo']['name'];
    }
		
		if($rs_person->EOF)
			$sqli[] = $base->db->getInsertSql($rs_person, $rec);
		else 
			$sqli[] = $base->db->getUpdateSql($rs_person, $rec);
		
		// generate NIK buat emp
		//$nik = $etid=="1" ? "AP-":($etid=="2" ? "LP-":($etid=="3" ? "TP-":""));
		//$empid = $base->dbGetOne("select nextval('public.emp_empid_seq'::text)");
		$nik_code = $base->dbGetOne("select typecode from p_emp_type where etid='$etid'");
		$cadangan = 1;
		
    /*do{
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
		*/	
		$empid = $this->get_var("empid", $base->dbGetOne("SELECT nextval('public.emp_empid_seq'::text)"));
		
		$sql_emp = "SELECT * FROM emp WHERE 1=1 ".$addsql."";
		$rs_emp = $base->dbQuery($sql_emp);
		
		$rec = array(
			'pid'		=> $pid,
			'date_join'	=>	$start_date,
			'did'		=> $did,
			'lid'		=> $lid,
			'etid'	=> $etid,
			'job_type_nr'	=> $dtid,
			'nik'		=> $nik,
			'baccountid'	=> $baccountid,
			'npwp'	=> $npwp,
			'nomor_jamsostek' => $nomor_jamsostek,
			'prev_gaji'	=> $prev_gaji,
			'prev_pph'	=> $prev_pph
		);
		
		if($rs_emp->EOF)
		{
			$rec['empid'] = $empid;
			$sqli[] = $base->db->getInsertSql($rs_emp, $rec);
		}
		else
		{
			$sqli[] = $base->db->getUpdateSql($rs_emp, $rec);
		}
		if($this->get_var('pid') == '' && is_array($_SESSION['bank_account']))
		{
			$rs_baccount = $base->dbQuery("SELECT * FROM p_bank_account WHERE 1=2");
			foreach($_SESSION['bank_account'] as $k => $v)
			{
				$rec = array(
					'empid'	=> $empid,
					'bankid'	=> $k,
					'account_name'	=> $v['account_name'],
					'account_no'		=> $v['account_no']
				);
				$sqli[] = $base->db->getInsertSql($rs_baccount, $rec);
			}
			
		}
    
    $files = $base->get_uploaded_files('photo',array("jpg","gif","png","bmp"),false);
								
    if (count($files) > 0)
    {
      $namafile = $pid.'.'.$files[0]['name'];
      $fp = fopen($base->kcfg['dir_photo'].$namafile,'w');
      fwrite($fp,$files[0]['content']);
      fclose($fp);
    }
		
		
		$sqli = array_filter($sqli);
		//print_r($sqli);
		$ret = $base->array_trans_execute($sqli);
		unset($_SESSION['bank_account']);
		echo	"<script>location.replace('?mod=payroll_person&cmd=emp_detail&pid=$pid');</script>";
			
	}/*}}}*/

					function sub_stopemployee($base){/*{{{*/
						$pid = $this->get_var("pid");
						$d = new DateParse();
						$startingdate = array();
						$startingdate = explode("-", $base->dbGetOne("select date_join from emp where pid='$pid'"));
						$startingdate = $startingdate[2] . " " . $d->monthname[intval($startingdate[1])] . " " . $startingdate[0];

						/*$startingdate = strtotime($a);
							$startingdate = strftime("%d %B %Y", $a);*/

						$emptype = $base->dbGetOne("select typename from p_emp_type where etid = (select etid from emp where pid='$pid')");

						// dapetin komponen pesangon, apakah employee ini dapet pesangon ato engga
						$pesangon = $base->dbGetOne("select data from p_person_komponen where pid='$pid' and kopid='5'");
						if($pesangon != ""){
							$tpl = $base->_get_tpl("payroll_stopemployee.html");
							// dapetin jumlah pesangon accrued selama dia bekerja, pesangon accrued (per bulan) = 2.5 x base salary / 12
							$pesangonnya = round($base->dbGetOne("select sum(cast(pesangonaccrued as float) * cast(basesalary as int))/12 from p_person_salary where pid='$pid'"));
						}else{
							$tpl = $base->_get_tpl("payroll_stopemployee_nopesangon.html");
							$pesangonnya = "";
						}
						$tpl->assign(array(
									'PID'		=> $pid,
									'VNIK'	=> $base->dbGetOne("select nik from emp where pid='$pid'"),
									'VNAME'	=> ucwords($base->dbGetOne("select name_real || ' ' || name_family from person where pid='$pid'")),
									'VEMP_TYPE'			=> $emptype,
									'VSTARTING_DATE'=> $startingdate,
									'DAY_MENUITEM'	=> $d->get_combo_option_date(date("j")),
									'MONTH_MENUITEM'=> $d->get_combo_option_month(date("m")),
									'VED_YEAR'				=> date("Y"),
									'VPESANGON'			=> $pesangonnya==""?0:$pesangonnya,
									));
						$this->tpl = $tpl;
					}/*}}}*/

					function sub_act_stopemployee($base){/*{{{*/
						$pid = $this->get_var("pid");
						$pesangon = $this->get_var("pesangon");
						$ed = $this->get_var("ed_year") . "-" . $this->get_var("ed_month") . "-" . $this->get_var("ed_day");
						$bulan = date("m");
						$tahun = date("Y");

						$base->db->BeginTrans();
						// masukkin data ke dalem tabel p_person_salary, check dulu, transaksi bulan ini udah ada ato belom
						if($base->dbGetOne("select pid from p_person_salary where pid='$pid' and bulan='$bulan' and tahun='$tahun'")){
							$ok = $base->db->Execute("update p_person_salary set pesangon='$pesangon' where pid='$pid' and bulan='$bulan' and tahun='$tahun'");
							if(!$ok)	break;
						}else{
							$ok = $base->db->Execute("insert into p_person_salary(pid, bulan, tahun, pesangon) values('$pid', '$bulan', '$tahun', '$pesangon')");
							if(!$ok)	break;
						}
						if($ok){
							$ok = $base->db->Execute("update emp set date_exit='$ed' where pid='$pid'");
						}

						if($ok){
							$base->db->CommitTrans();
							$tpl = $base->getMessagePage($base->getLang('Proses sukses.').'<SCRIPT 	LANGUAGE="JavaScript">window.alert("Employee Account Has Been Stopped");window.close();window.opener.location.reload();</script>');
							$this->tpl = $tpl;	
						}else{
							$base->db->RollbackTrans();
							//echo	"no ok";
						}

						//echo	"pid = $pid<br>";
						//echo	"pesangon = $pesangon<br>";
						//echo	"ed = $ed";
					}/*}}}*/

					function sub_act_stopemployee_nopesangon($base){/*{{{*/
						$pid = $this->get_var("pid");
						$ed = $this->get_var("ed_year") . "-" . $this->get_var("ed_month") . "-" . $this->get_var("ed_day");
						// masukkin end date ke tabel emp ini
						if($base->db->Execute("update emp set date_exit='$ed' where pid='$pid'")==true){
							//echo	"ok";
							$tpl = $base->getMessagePage($base->getLang('Proses sukses.').'<SCRIPT 	LANGUAGE="JavaScript">window.alert("Employee Account Has Been Stopped");window.close();window.opener.location.reload();</script>');
							$this->tpl = $tpl;
						}else{
							//echo	"fail";
						}
					}/*}}}*/

					function sub_startemployee($base){/*{{{*/
						$pid = $this->get_var("pid");
						$tpl = $base->_get_tpl("payroll_startemployee.html");
						$d = new DateParse();
						$emptype = $base->dbGetOne("select typename from p_emp_type where etid = (select etid from emp where pid='$pid')");
						$tpl->assign(array(
									'PID'		=> $pid,
									'VNIK'	=> $base->dbGetOne("select nik from emp where pid='$pid'"),
									'VNAME'	=> ucwords($base->dbGetOne("select name_real || ' ' || name_family from person where pid='$pid'")),
									'VEMP_TYPE'				=> $emptype,
									'DAY_MENUITEM'		=> $d->get_combo_option_date(date("j")),
									'MONTH_MENUITEM'	=> $d->get_combo_option_month(date("m")),
									'VSD_YEAR'				=> date("Y"),
									));
						$this->tpl = $tpl;
					}/*}}}*/

					function sub_act_startemployee($base){/*{{{*/
						$pid = $this->get_var("pid");
						$sd = $this->get_var("sd_year") . "-" . $this->get_var("sd_month") . "-" . $this->get_var("sd_day");
						if($base->db->Execute("update emp set date_exit=null, date_join='$sd' where pid='$pid'")){
							//echo	"ok";
							$tpl = $base->getMessagePage($base->getLang('Proses sukses.').'<SCRIPT 	LANGUAGE="JavaScript">window.alert("Employee Account Has Been Started");window.close();window.opener.location.reload();</script>');
							$this->tpl = $tpl;
						}else{
							//echo	"fail";
						}
					}/*}}}*/

					function sub_act_set_working_status($base){/*{{{*/
						$workingstatus = array();
						$workingstatus = $this->get_var("workingstatus");
						foreach($workingstatus as $k=>$v){
							$pid = $k;
							if($v){	// emp aktif
								// set emp jadi aktif di tabel emp
								$sql_working_status = "update emp set workingstatus='$v' where pid='$pid'";
							}else{	// emp stand by
								// set emp jadi stand by di tabel emp
								$sql_working_status = "update emp set workingstatus='$v' where pid='$pid'";
								// saat employee stand by, update nilai leave payment di tabel employee
								$bulan = date("m");
								$tahun = date("Y");
								if($base->dbGetOne("select pid from p_person_salary where pid='$pid' and bulan='$bulan' and tahun='$tahun'")){
									$base->db->Execute("update leavepayment from p_person_salary where pid='$pid' and bulan='$bulan' and tahun='$tahun'");
								}else{
									$base->db->Execute("insert into p_person_salary(pid, bulan, tahun, workingstatus) values ($pid, $bulan, $tahun, $workingstatus)");
								}
							}
							$base->db->Execute($sql_working_status);

							$this->sub_list_person($base);
						}
					}/*}}}*/

					//  function sub_add_person($base) ADD PERSON YANG LAMA/*{{{*/
					/*  {
							$tpl = $base->_get_tpl("payroll_addemployee.html");
							$pid = $this->get_var('pid');
							$status = $this->get_var('status');
							$date = new dateparse();
					//echo	"pid = $pid";
					//echo	"<br>status = $status";

					$tpl->Assign(array(
					'STATUS'	=> $base->getLang($status),
					'PID'		=> $base->getLang($pid),

					NAME		=> $base->getLang('Name'),
					ADDRESS		=> $base->getLang('Address'),
					SEX			=> $base->getLang('Sex'),
					TELP		=> $base->getLang('Phone No.'),
					EMAIL		=> $base->getLang('Email'),
					MOBILE		=> $base->getLang('Mobile No.'),
					POB			=> $base->getLang('Place Of Birth'),
					DOB			=> $base->getLang('Date Of Birth'),
					STATUS_PTKP	=> $base->getLang('Status PTKP')

					//POSITION	=> $base->getLang('Position'),
					//LOCATION	=> $base->getLang('Location'),
					//DEPARTMENT	=> $base->getLang('Department')

					));


					$sql_status_ptkp = "select ptkp_code, ppid from p_person_ptkp";
					$rs_status_ptkp = $base->db->Execute($sql_status_ptkp);

					$sql_location = "select lcode, lid from p_location";
					$rs_location = $base->db->Execute($sql_location);

					$sql_department = "select dept_code, did from p_department";
					$rs_department = $base->db->Execute($sql_department);

					if($status == 'addnew'){
					$tpl->Assign(array(
					'VNAME'		=> $base->getLang(''),
					'VADDRESS'	=> $base->getLang(''),
					'VTELP'		=> $base->getLang(''),
					'VEMAIL'	=> $base->getLang(''),
					'VMOBILE'	=> $base->getLang(''),
					'VPOB'		=> $base->getLang(''),
					//'VDOB'		=> $base->getLang('')
					'DOB_TANGGAL_MENUITEM'	=> $date->get_combo_option_date(),
					'DOB_BULAN_MENUITEM'	=> $date->get_combo_option_month(),
					'VDOB_TAHUN'			=> $base->getLang("")
					));
					$tpl->Assign(array(
					'STATUS_PTKP_MENUITEM'	=> $rs_status_ptkp->GetMenu('ppid', '', false, false, 0, "class='textbox'")
					));

					$tpl->defineDynamicBlock('row');
					$sql_komponen = "select * from p_komponen_pp";
					$rs_komponen = $base->dbquery($sql_komponen);
					if ($rs_komponen->EOF)
					{
					$tpl->assign('row','');
					}
					while (!$rs_komponen->EOF)
					{
					$tpl->assignDynamic('row',array(
					'KOMPONEN'	=> $rs_komponen->fields['kom_name'],
					'KOPID'		=> $rs_komponen->fields['kopid'],
					'CHECKED'	=> $base->getLang(''),
					'NILAI'		=> $base->getLang('')
					));
					$tpl->parseConcatDynamic('row');
					$rs_komponen->MoveNext();
	}
	}
					else if($status == 'edit'){
						//$sql = "select * from person where pid = '$pid'";
						$sql = "SELECT person.*, p_person_ptkp.ptkp_code FROM person INNER JOIN p_person_ptkp ON 
							person.status_id = p_person_ptkp.ppid and person.pid = '$pid'";
						$rs=$base->dbquery($sql);

						$sql = "select date_part('day', date_birth), date_part('month', date_birth), date_part('year', date_birth) from person where pid = '$pid'";
						$rs_tmp = $base->db->Execute($sql);
						$tgl = $rs_tmp->fields[0];
						$bln = $rs_tmp->fields[1];
						$thn = $rs_tmp->fields[2];

						if($rs->fields['sex'] == "m"){
							$m = "selected"; $f = "";
						}
						else{
							$m = ""; $f = "selected";
						}

						$tpl->Assign(array(
									'VNAME'		=> $rs->fields['name_real'],
									'VADDRESS'	=> $rs->fields['addr_str'],
									'VTELP'		=> $rs->fields['ph_nr'],
									'VEMAIL'	=> $rs->fields['email'],
									'VMOBILE'	=> $rs->fields['mobile_nr'],
									'VPOB'		=> $rs->fields['birth_place'],

									'M'			=> $base->getLang($m),
									'F'			=> $base->getLang($f),
									//'VDOB'		=> $rs->fields['date_birth']
									'DOB_TANGGAL_MENUITEM'	=> $date->get_combo_option_date($tgl),
									'DOB_BULAN_MENUITEM'	=> $date->get_combo_option_month($bln),
									'VDOB_TAHUN'			=> $base->getLang($thn)
									));

						$tpl->Assign(array(
									'STATUS_PTKP_MENUITEM'	=> $rs_status_ptkp->GetMenu('ppid', $rs->fields['ptkp_code'], false),
									'LOCATION_MENUITEM'		=> $rs_location->GetMenu('location', $rs->fields['lcode'], false),
									'DEPARTMENT_MENUITEM'	=> $rs_department->GetMenu('did', $rs->fields['dept_code'], false)
									));


						// init komponen yang udah dipilih
						$tpl->defineDynamicBlock('row');
						$sql_komponen = "select * from p_komponen_pp";
						$rs_komponen = $base->dbquery($sql_komponen);
						if ($rs_komponen->EOF)
						{
							$tpl->assign('row','');
						}
						while (!$rs_komponen->EOF)
						{
							$sql_tmp = "select * from p_person_komponen where pid = '$pid' and kopid = '".$rs_komponen->fields['kopid']."'";
							$rs_tmp = $base->db->Execute($sql_tmp);
							if($rs_tmp->numRows() > 0){
								$check = 'CHECKED';
								$val = $rs_tmp->fields['data'];
							}
							else{
								$check = '';
								$val = '';
							}
							$tpl->assignDynamic('row',array(
										'KOMPONEN'	=> $rs_komponen->fields['kom_name'],
										'KOPID'		=> $rs_komponen->fields['kopid'],
										'CHECKED'	=> $base->getLang($check),
										'NILAI'		=> $base->getLang($val)
										));
							$tpl->parseConcatDynamic('row');
							$rs_komponen->MoveNext();
						}
					}

					$this->tpl = $tpl;
	}/*}}}*/

	/*	sub_act_add_person
	 *	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	 *	fungsi ini berfungsi buat nge-insert + nge-update record
	 */  
	//  function sub_act_add_person($base) ACT ADD PERSON YANG LAMA JUGA{/*{{{*/
	/*	$name = $this->get_var("name");
			$address = $this->get_var("address");
			$sex = $this->get_var("sex");
			$telp_no = $this->get_var("telp_no");
			$email = $this->get_var("email");
			$mobile_no = $this->get_var("mobile_no");
			$pob = $this->get_var("place_of_birth");
	//$dob = $this->get_var("date_of_birth");
	$dob = $this->get_var("dob_tanggal")."/".$this->get_var("dob_bulan")."/".$this->get_var("dob_tahun");

	$status_ptkp = $this->get_var("status_ptkp");
	$position = $this->get_var("position");
	$location = $this->get_var("location");
	$submit = $this->get_var("Submit");
	$status_id = $this->get_var("ppid");
	$status = $this->get_var("status");

	$pid = "";

	if($submit == "Simpan"){
	if($status == 'addnew'){
	$sql = "insert into person(pid, name_real, addr_str, sex, ph_nr, email, mobile_nr, birth_place, date_birth, status_id, deposit) 
	values(nextval('public.person_pid_seq'::text), '$name', '$address', '$sex', '$telp_no', '$email', '$mobile_no', '$pob', '$dob', '$status_id', 0)";

	if($base->db->Execute($sql) === false){
	print 'error inserting : '.$base->db->ErrorMsg(	);
	}

	$rs = $base->db->Execute("select nextval('public.person_pid_seq'::text)");
	$pid=$rs->fields[0];
	$pid--;			

	// ambil & masukkin data komponen:
	$checkbox = $this->get_var('checkbox');
	$nilai = $this->get_var('Nilai');

	$sql_tmp = "select kopid from p_komponen_pp";
	$rs_tmp = $base->db->Execute($sql_tmp);

	while(!$rs_tmp -> EOF){
	$tmp = $rs_tmp->fields[0];
	if($checkbox[$tmp] != ''){
	$sql_tmp = "insert into p_person_komponen(pkid, pid, kopid, data)
	values(nextval('public.p_person_komponen_pkid_seq'::text), '$pid', '$tmp', '".$nilai[$tmp]."')";
	if($base->db->Execute($sql_tmp) === false){
	print 'error inserting : '.$base->db->ErrorMsg(	);
	}
	}
	$rs_tmp->MoveNext();
	}
	}
	else if($status == 'edit'){
	$pid = $this->get_var("pid");
	//echo	"pid = $pid";
	$sql = "update person set name_real='$name', addr_str='$address', sex='$sex', ph_nr='$telp_no', email='$email', 
	mobile_nr='$mobile_no', birth_place='$pob', date_birth='$dob', status_id='$status_id' where pid = '$pid'";

	if($base->db->Execute($sql) === false){
	print 'error updating : '.$base->db->ErrorMsg(	);
	}

	// delete record komponen dulu
	$sql_del = "delete from p_person_komponen where pid = '$pid'";
	$rs_del = $base->db->Execute($sql_del);

	// ambil & update data komponen:
	$checkbox = $this->get_var('checkbox');
	$nilai = $this->get_var('Nilai');

	$sql_tmp = "select kopid from p_komponen_pp";
	$rs_tmp = $base->db->Execute($sql_tmp);

	while(!$rs_tmp -> EOF){
		$tmp = $rs_tmp->fields[0];
		if($checkbox[$tmp] != ''){
			$sql_tmp = "insert into p_person_komponen(pkid, pid, kopid, data)
				values(nextval('public.p_person_komponen_pkid_seq'::text), '$pid', '$tmp', '".$nilai[$tmp]."')";
			if($base->db->Execute($sql_tmp) === false){
				print 'error inserting : '.$base->db->ErrorMsg(	);
			}
		}
		$rs_tmp->MoveNext();
	}

	$sql = "select empid from emp where pid = '$pid'";
	$rs = $base->db->Execute($sql);
	$empid = $rs->fields[0];
	}

	// redirect langsung ke halaman 2, yakni HALAMAN DEPARTMENT
	echo	"<body onLoad=document.location='?mod=payroll_person&cmd=add_person_to_emp&pid=$pid&status=$status&empid=$empid'>";
	}
	else if($submit == "Batal"){
		echo	"<body onLoad=document.location='?mod=payroll_person&cmd=list_person'>";
	}
	}/*}}}*/

	function sub_add_person_to_emp($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("payroll_addemployee1.html");
		$pid = $this->get_var('pid');
		$empid = $this->get_var('empid');
		$status = $this->get_var('status');
		$did = $this->get_var('did');
		$lid = $this->get_var('lid');
		$sd_tgl = $this->get_var('sd_tgl');
		$sd_bln = $this->get_var('sd_bln');
		$sd_thn = $this->get_var('sd_thn');
		$ed_tgl = $this->get_var('ed_tgl');
		$ed_bln = $this->get_var('ed_bln');
		$ed_thn = $this->get_var('ed_thn');

		$date = new dateparse($base);

		$sql_location = "select lcode, lid from p_location";
		$rs_location = $base->db->Execute($sql_location);

		$sql_department = "select dept_code, did from p_department";
		$rs_department = $base->db->Execute($sql_department);

		$sql_jobtitle = '';

		if($did != ''){
			$sql_jobtitle = "select dtcode, dtid from p_departement_title where did='$did'";
			$sql_tmp = "select dept_code from p_department where did = '$did'";
			$rs_tmp = $base->db->Execute($sql_tmp);
		}
		else{
			$sql_jobtitle = "select dtcode, dtid from p_departement_title where did=".$rs_department->fields[1];
		}

		$rs_jobtitle = $base->db->Execute($sql_jobtitle);

		$tpl->Assign(array(
					'DEPARTMENT'=> $base->getLang('Department'),
					'START_DATE'=> $base->getLang('Start Date'),
					'END_DATE'	=> $base->getLang('End Date'),
					'JOB_TITLE'	=> $base->getLang('Job Title'),
					'LOCATION'	=> $base->getLang('Location'),
					'EMP_TYPE'	=> $base->getLang('Employee Type')			
					));

		if($status == 'addnew'){
			$tpl->Assign(array(
						'LOCATION_MENUITEM'		=> $rs_location->GetMenu('lid', $lid, false, false, 0, " class='textbox'"),
						'DEPARTMENT_MENUITEM'	=> $rs_department->GetMenu('did', $rs_tmp->fields['dept_code'], false, false, 0, "onChange=getOption() class='textbox'"),
						'JOBTITLE_MENUITEM'		=> $rs_jobtitle->GetMenu('jobtitle', '', false, false, 0, " class='textbox'"),
						'STATUS'				=> $base->getLang('addnew'),
						'PID'					=> $base->getLang($pid),

						'START_DATE_TANGGAL'=> $date->get_combo_option_date($sd_tgl),
						'START_DATE_BULAN'	=> $date->get_combo_option_month($sd_bln),
						'START_DATE_TAHUN'	=> $base->getLang($sd_thn),
						'END_DATE_TANGGAL'	=> $date->get_combo_option_date($ed_tgl),
						'END_DATE_BULAN'	=> $date->get_combo_option_month($ed_bln),
						'END_DATE_TAHUN'	=> $base->getLang($ed_thn)
						));
		}
		else if($status == 'edit'){

			$sql = "select * from emp where pid = '$pid'";
			$rs = $base->db->Execute($sql);

			if($sd_tgl == ''){
				$sql_startdate = "select date_part('day', date_join), date_part('month', date_join), date_part('year', date_join) from emp where pid = '$pid'";
				$rs_startdate = $base->db->Execute($sql_startdate);
				$sd_tgl = $rs_startdate->fields[0];
				$sd_bln = $rs_startdate->fields[1];
				$sd_thn = $rs_startdate->fields[2];
			}

			if($ed_tgl == ''){
				$sql_enddate = "select date_part('day', date_exit), date_part('month', date_exit), date_part('year', date_exit) from emp where pid = '$pid'";
				$rs_enddate = $base->db->Execute($sql_enddate);
				$ed_tgl = $rs_enddate->fields[0];
				$ed_bln = $rs_enddate->fields[1];
				$ed_thn = $rs_enddate->fields[2];
			}

			if($lid == ''){
				$sql_loc = "select lcode from p_location where lid = '".$rs->fields['lid']."'";
			}
			else{
				$sql_loc = "select lcode from p_location where lid = '$lid'";
			}
			$rs_loc = $base->db->Execute($sql_loc);
			$lid = $rs_loc->fields[0];

			if($did == ''){
				$sql_dept = "select";
			}

			$tpl->Assign(array(
						'LOCATION_MENUITEM'		=> $rs_location->GetMenu('lid', $lid, false, false, 0, " class='textbox'"),
						'DEPARTMENT_MENUITEM'	=> $rs_department->GetMenu('did', $rs_tmp->fields['dept_code'], false, false, 0, "onChange=getOption() class='textbox'"),
						'JOBTITLE_MENUITEM'		=> $rs_jobtitle->GetMenu('jobtitle', '', false, false, 0, " class='textbox'"),
						'STATUS'				=> $base->getLang('edit'),
						'PID'					=> $base->getLang($pid),

						'START_DATE_TANGGAL'=> $date->get_combo_option_date($sd_tgl),
						'START_DATE_BULAN'	=> $date->get_combo_option_month($sd_bln),
						'START_DATE_TAHUN'	=> $base->getLang($sd_thn),
						'END_DATE_TANGGAL'	=> $date->get_combo_option_date($ed_tgl),
						'END_DATE_BULAN'	=> $date->get_combo_option_month($ed_bln),
						'END_DATE_TAHUN'	=> $base->getLang($ed_thn)
						));
		}

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_add_person_to_emp($base){/*{{{*/
		$did = $this->get_var('did');
		$sd_date = $this->get_var('start_date_tanggal')."/".$this->get_var('start_date_bulan')."/".$this->get_var('start_date_tahun');
		$ed_date = $this->get_var('end_date_tanggal')."/".$this->get_var('end_date_bulan')."/".$this->get_var('end_date_tahun');
		$job_type_nr = $this->get_var('jobtitle');
		$lid = $this->get_var('lid');
		$pid = $this->get_var('pid');
		$submit = $this->get_var('Submit');

		$status = $this->get_var('status');

		// check apakah person ini udah pernah masuk ke dalem tabel employee, kalo belom, sqlnya jadiin input bukan update
		$sql = "select * from emp where pid = '$pid'";
		$rs = $base->db->Execute($sql);
		if($rs->numRows() <= 0){
			$status = 'addnew';
		}

		if($submit == "Simpan"){
			if($status == 'addnew'){
				$sql = "insert into emp(empid, pid, date_join, date_exit, did, lid) 
					values(nextval('public.emp_empid_seq'::text), '$pid', '$sd_date', '$ed_date', '$did', '$lid')";

				if($rs = $base->db->Execute($sql) === false){
					print 'error inserting : '.$base->db->ErrorMsg(	);
				}
			}
			else if($status == 'edit'){

				$sql = "update emp set date_join = '$sd_date', date_exit = '$ed_date', did = '$did', lid = '$lid' where pid = '$pid'";
				if($rs = $base->db->Execute($sql) === false){
					print 'error updating : ' .$base->db->ErrorMsg();
				}
			}
		}
		else if($submit == "Batal"){

		}

		// redirect langsung ke halaman list
		echo	"<script>location.replace('?mod=payroll_person&cmd=list_person');</script>";
	}/*}}}*/

	/*	sub_delete_person
	 *		buat ngedelete record person dari dalem database
	 */
	function sub_delete_person($base){/*{{{*/
		$pid=$this->get_var("pid");
		$empid = $base->dbGetOne("select empid from emp where pid='$pid'");

		// delete semua record yang ada hubungannya sama employee ini
		$sql = 
			"delete from person where pid='$pid';" .
			"delete from emp where pid='$pid';" .
			"delete from p_person_salary where pid='$pid';" .
			"delete from p_bank_account where empid='$empid';" .
			"delete from bayar_advance where pid='$pid';" .
			"delete from leavepayment_tmp where pid='$pid';" . 
			"delete from person_advance where pid='$pid';" . 
			"delete from p_person_komponen where pid='$pid';" .
			"delete from p_person_timesheet where pid='$pid';" .
			"delete from p_person_timesheet_tmp where pid='$pid';"
			;
		$base->db->beginTrans();
		$ok = $base->db->Execute($sql);

		if($ok){
			$base->db->commitTrans();
			echo	"<script language=\"JavaScript\">window.alert(\"The Employee Data Has Been Deleted\");</script>";
		}else{
			print 'error updating : '.$base->db->ErrorMsg();
			$base->db->rollbackTrans();
		}

		$this->sub_list_person($base);
	}/*}}}*/


	//  function sub_add_person($base)/*{{{*/
	/*  {
			$d = new DateParse();
			$tpl = $base->_get_tpl("payroll_person_add.html");
	//static
	$this->_fill_tpl_static_vars($base,$d,$tpl);
	//dynamic

	$edu = array('Tidak sekolah','Belum / Tidak tamat SD','Tamat SD','Tamat SMTP','Tamat SLTA','Tamat PT');
	$last_edu = "<select name=\"last_edu\"  style=\"width:200\" class=\"textbox\">\r\n";
	$last_edu .= "<option></option>\r\n";
	foreach($edu as $id => $name)
	{
	$sel = ($name == $this->P['last_edu'])?  "SELECTED" :"";
	$last_edu .= "<option value=\"{$name}\" $sel>{$name}</option>\r\n";
	}
	$last_edu .="</select>\r\n";

	$st_name = array ('Belum Kawin ','Kawin      ','Janda           ','Duda           ');
	foreach($st_name as $name)
	{
	$check = ($name == $this->P['status'])?  "CHECKED" :"";
	$status .= "<input type=\"radio\" name=\"status\" value=\"{$name}\"  $check>$name  ";
	}

	$tpl->assign(array(
	'Person registration'  => $base->getLang('Form Identitas Pasien Baru'),
	'DATENOW' => date('d M Y',time()),
	'TIMENOW' => date('H:m',time()),					
	'VTITLE' => $this->P['title'],
	'VNAME_FAMILY' => $this->P['name_family'],
	'VNAME_REAL' => $this->P['name_real'],
	'VNAME_MARGA'  => $this->P['name_marga'],
	'VWORKPLACE' => $this->P['workplace'],
	'MALE_CHECKED' => ($this->P['sex']=='m') ? 'checked':'',
	'FEMALE_CHECKED' => ($this->P['sex']=='f') ? 'checked':'',
	'VBIRTH_PLACE' => $this->P['birth_place'],
	'VDATE_BIRTH' => $this->P['date_birth'],					
	'BYEAR'     => $this->P['byear'],
	'OPT_DATE'  => $d->get_combo_option_date($this->P['bdate']),
	'OPT_MONTH'  => $d->get_combo_option_month($this->P['bmonth']),
	'VADDR_STR' => $this->P['addr_str'],
	'VADDR_CITY' => $this->P['addr_city'],
	'VADDR_ZIP' => $this->P['addr_zip'],
	'VKELURAHAN' => $this->P['kelurahan'],
	'VKECAMATAN' => $this->P['kecamatan'],
	'VKABUPATEN' => $this->P['kabupaten'],
	'VADDR_PROV' => $this->P['addr_prov'],
	'VSTATUS' => $status,
	'VETHNIC_ORIG' => $this->P['ethnic_orig'],
	'VCITIZENSHIP' => $this->P['citizenship'],
	'VJOB'     => $this->P['job'],
	'VPH_CODE' => $this->P['ph_code'],
	'VPH_NR' => $this->P['ph_nr'],
	'VOPH_CODE' => $this->P['oph_code'],
	'VOPH_NR' => $this->P['oph_nr'],
	'VMOBILE_NR' => $this->P['mobile_nr'],
	'VOFF_ADDR' => $this->P['off_addr'],
	'VFAX_CODE' => $this->P['fax_code'],
	'VFAX_NR' => $this->P['fax_nr'],
	'VEMAIL' => $this->P['email'],
	'VLAST_EDU' => $last_edu,
	'VETHNIC' => $this->P['ethnic'],
	'VOTHER_ID' => $this->P['other_id'],
	'VOTHER_IDNR' => $this->P['other_idnr'],
	'VNAT_IDNR' => $this->P['nat_idnr'],
	'VRELIGION' => $this->P['religion'],
	'VGUARANTOR' => $this->P['guarantor'],
	'VBLOOD_GROUP' => $this->P['blood_group'],
	'VALERGY' => $this->P['alergy'],
	'VCONTACT_PERSON' => $this->P['contact_person'],
	'VCONTACT_RELATION' => $this->P['contact_relation'],
	'VCONTACT_ADDR' => $this->P['contact_addr'],
	'VCONTACT_CITY' => $this->P['contact_city'],
	'VCONTACT_ZIP' => $this->P['contact_zip'],
	'VCONTACT_KELURAHAN' => $this->P['contact_kelurahan'],
	'VCONTACT_KECAMATAN' => $this->P['contact_kecamatan'],
	'VCONTACT_KABUPATEN' => $this->P['contact_kabupaten'],
	'VCONTACT_PROV' => $this->P['contact_prov'],
	'VCONTACT_PHCODE' => $this->P['contact_phcode'],
	'VCONTACT_PHNR' => $this->P['contact_phnr'],
	'VCONTACT_MOBILENR' => $this->P['contact_mobilenr'],
	'VPID' => $this->P['pid'],
	'VWHOAMI' => $this->P['user_id']));

	if ($this->page_msg != "")
	{
		$tpl->assign('ERRORMSG', $this->page_msg);
	}
	else
	{
		$tpl->assign('ERRORMSG', '');
	}

	$this->tpl =& $tpl;
	}/*}}}*//*}}}*/

/** act insert / update person */
function sub_person_register($base)/*{{{*/
{
	//check
	if ((!$this->P['name_real']) || (!$this->P['sex']))
	{
		$this->page_msg = $base->getLang('Harap mengisi field yang diperlukan');
		$this->sub_add_person($base);
		return;
	}

	$record = $this->_fill_record_from_db();

	$pid = $this->P['pid'];
	if ($pid == '')
	{
		//insert
		$record['pid'] = '';
		unset($record['pid']);
		$record["create_id"] = $_SESSION['userdata']->pid;
		$sql = "SELECT * FROM person WHERE pid = -1";
		$rs = $base->db->Execute($sql);
		$newsql = $base->db->GetInsertSQL($rs, $record);
	}
	else
	{
		//update
		$sql = "SELECT * FROM person WHERE pid = $pid";
		$rs = $base->db->Execute($sql);
		$newsql = $base->db->GetUpdateSQL($rs, $record);
	}

	//tidk usah langsung die()
	$base->kcfg['soft_error'] = true;
	$rs = $base->dbquery($newsql);
	$base->kcfg['soft_error'] = false;

	//if error ...
	if ($rs == FALSE)
	{
		$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
		$this->sub_add_person($base);
		return;
	}
	//htmldie($insertSQL);
	//$this->tpl = $base->getMessagePage('Tambah Pasien Selesai.');

	if ($pid == '')
	{
		//lihat person pid baru
		$sql = "select currval('person_pid_seq')";
		$newpid = $base->dbGetOne($sql);
		$this->Q['pid'] = $newpid;
	}
	else
	{
		$this->Q['pid'] = $pid;
	}

	$this->sub_person_detail($base);
}/*}}}*/

/** view person data */
function sub_person_detail($base)/*{{{*/
{
	$upid = @intval($this->get_var('pid'));

	$d = new Dateparse();
	$tpl = $base->_get_tpl('patient_detail.html');

	$sql = "SELECT a.*,IS_PATIENT_ADMIT(a.pid) AS is_admitted, get_patient_regpid(a.pid) AS regpid FROM person a WHERE a.pid='$upid'";
	$rs = $base->dbquery($sql);

	if ($rs->EOF)
	{
		$this->tpl = $base->getMessagePage($base->getLang("Data #{$this->Q['pid']} tidak ditemukan"));
		return;
	}

	if ($rs->fields['is_admitted'] == 'f') //belum admit pasien rawat inap
	{
		$tpl->assign('ADMIT','');
		//menu admit
		//cek 'dead'
		$dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$upid AND reg_status='dead'");

		if (!$dead)
		{
			$tpl_admit_menu = $this->_get_admit_menu($base,$upid);
			$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
		}
		else
		{
			$tpl_dead_menu = $this->get_dead_block($base,$pid,$regpid);
			$tpl->assign('TOADMIT', $tpl_dead_menu, 'template');
		}
	}
	else  
	{			
		$is_in_dept = $base->dbGetOne("SELECT is_in_dept FROM regpatient WHERE regpid='{$rs->fields['regpid']}'");
		$type_admit = $this->get_admit_type($base,$rs->fields['regpid']);

		if (($is_in_dept=='t')&&($type_admit==0))
		{
			//pasien yg sudah admit menu
			$tpl_admitted = $this->get_admitted_menu_block($base,$upid,$rs->fields['regpid']);
			$tpl->assign('ADMIT', $tpl_admitted, 'template');
		}	elseif (($is_in_dept=='f')&&($type_admit==0)){

			//pasien yg belum masuk bed
			$tpl_bed_menu = $this->get_bed_block($base,$upid,$rs->fields['regpid']);
			$tpl->assign('ADMIT', $tpl_bed_menu, 'template');
		}else{
			// ----------- selain pasien rawat inap ----------------
			$tpl_admitted = $this->get_admitted_menu_block($base,$upid,$rs->fields['regpid']);
			$tpl->assign('ADMIT', $tpl_admitted, 'template');
		}

		$tpl->assign('TOADMIT','');      
	}

	//medis menu		
	$tpl->assign('MED_MENU',$this->_get_med_menu($base,$rs->fields['regpid']),'template');
	//ops menu
	$tpl->assign('OPS_MENU','');
	//$tpl->assign('OPS_MENU',$this->_get_ops_menu($base,$rs->fields['regpid'],$rs->fields['is_discharged']),'template');

	//static
	$tpl->Assign(array(
				'TITLE'      => $base->getLang('Identitas Pasien'),
				'KET_PASIEN'      => $base->getLang('KETERANGAN TENTANG PASIEN'),
				'NOREKMED'      => $base->getLang('No. Rekam medis'),
				'NAMA_PASIEN'      => $base->getLang('Nama Pasien'),
				'NAMA_KELUARGA'      => $base->getLang('Nama Keluarga'),
				'KTP'      => $base->getLang('Nomor KTP'),
				'TP_LAHIR'      => $base->getLang('Tempat, Tgl Lahir'),
				'JK'      => $base->getLang('Jenis Kelamin'),
				'STATUS'      => $base->getLang('Status'),
				'SUKU'      => $base->getLang('Suku'),
				'KEBANGSAAN'      => $base->getLang('Kebangsaan'),
				'AGAMA'      => $base->getLang('Agama'),
				'PENDIDIKAN'      => $base->getLang('Pendidikan'),
				'PEKERJAAN'      => $base->getLang('Pekerjaan'),
				'ALAMAT_RUMAH'      => $base->getLang('KETERANGAN RUMAH'),
				'JLN_RUMAH'      => $base->getLang('Jalan'),
				'KEL_RUMAH'      => $base->getLang('Kelurahan'),
				'KPOS_RUMAH'      => $base->getLang('KodePos'),
				'KEC_RUMAH'      => $base->getLang('Kecamatan'),
				'KAB_RUMAH'      => $base->getLang('Kabupaten'),
				'TLP_RUMAH'      => $base->getLang('No. Telepon'),
				'HP_RUMAH'      => $base->getLang('No. HP'),
				'PROP_RUMAH'      => $base->getLang('Propinsi'),
				'GUARANTOR'      => $base->getLang('Penanggung Biaya'),
				'BLOOD_GR'      => $base->getLang('Golongan Darah'),
				'ALERGI'      => $base->getLang('Alergi'),
				'KET_KANTOR'      => $base->getLang('KETERANGAN PEKERJAAN'),
				'ALAMT_KANTOR'      => $base->getLang('Alamat Kantor'),
				'DAT_MEDIS'      => $base->getLang('KETERANGAN MEDIS'),
				'KETERANGAN KELUARGA'      => $base->getLang('KETERANGAN KELUARGA'),
				'DPT_HUB'      => $base->getLang('Nama yg dapat di hubungi'),
				'HUB_KELUARGA'      => $base->getLang('Hubungan Keluarga'),
				'EDIT'      => $base->getLang('Edit Data Identitas'),
				'CETAK'      => $base->getLang('Cetak Kartu ID'),
				'BATAL'      => $base->getLang('Batal')

					));

				$tpl->assign(array(
							'VNOREKMED'     => $this->get_medical_record_id($rs->fields['pid']),
							'VNAMA_PASIEN'  => ucwords($rs->fields['name_real']),
							'VNAMA_KELUARGA'=> "{$rs->fields['name_family']}&nbsp;",
							'NAMA_MARGA'    => $rs->fields['name_marga'] ? ", {$rs->fields['name_marga']}" : "&nbsp;",
							'VKTP'          => "{$rs->fields['nat_id_nr']} &nbsp;",
							'VTP_LAHIR'     => "{$rs->fields['birth_place']} &nbsp;",
							'VTGL_LAHIR'    => $d->isodate2string($rs->fields['date_birth'])." &nbsp;",
							'VJK'           => $this->get_sex($rs->fields['sex']) . "&nbsp;",
							'VETHNIC_ORIG'   => "{$rs->fields['ethnic_orig']} &nbsp;",
							'VSTATUS'   => "{$rs->fields['status']} &nbsp;",
							'VKEBANGSAAN'   => "{$rs->fields['citizenship']} &nbsp;",
							'VAGAMA'        => "{$rs->fields['religion']} &nbsp;",
							'VPENDIDIKAN'   => "{$rs->fields['last_education']} &nbsp;",
							'VPEKERJAAN'    => "{$rs->fields['job']} &nbsp;",
							'VJLN_RUMAH'    => "{$rs->fields['addr_str']} &nbsp;",
							'VKEL_RUMAH'    => "{$rs->fields['kelurahan']} &nbsp;",
							'VKEC_RUMAH'    => "{$rs->fields['kecamatan']} &nbsp;",
							'VKAB_RUMAH'    => "{$rs->fields['kabupaten']} &nbsp;",
							'VPROP_RUMAH'   => "{$rs->fields['addr_province']} &nbsp;",
							'VKPOS_RUMAH'   => "{$rs->fields['addr_zip']} &nbsp;",
							'VTLP_RUMAH_CODE' => "{$rs->fields['ph_code']}",
							'VTLP_RUMAH_NUM'  => "{$rs->fields['ph_nr']} &nbsp;",
							'VHP_RUMAH'       => "{$rs->fields['mobile_nr']} &nbsp;",
							'VJLN_KANTOR'     => "{$rs->fields['office_addr']} &nbsp;",
							'VTLP_KANTOR_CODE' => "{$rs->fields['office_ph_code']}",
							'VTLP_KANTOR_NUM'  => "{$rs->fields['office_ph_nr']} &nbsp;",
							'VBLOOD_GROUP'    => strtoupper("{$rs->fields['blood_group']}"),
							'VGUARANTOR'    => "{$rs->fields['guarantor']} &nbsp;",
							'VALERGI'       => "{$rs->fields['alergy']} &nbsp;",
							'VDPT_HUB'      => "{$rs->fields['contact_person']} &nbsp;",
							'VHUB_KELUARGA' => "{$rs->fields['contact_relation']} &nbsp;",
							'VJLN_HUB'    => "{$rs->fields['contact_addr']} &nbsp;",
							'VKEL_HUB'    => "{$rs->fields['contact_kelurahan']} &nbsp;",
							'VKEC_HUB'    => "{$rs->fields['contact_kecamatan']} &nbsp;",
							'VKAB_HUB'    => "{$rs->fields['contact_kabupaten']} &nbsp;",
							'VPROP_HUB'   => "{$rs->fields['contact_province']} &nbsp;",
							'VPOS_HUB'    => "{$rs->fields['contact_zip']} &nbsp;",
							'VTLP_HUB_CODE' => "{$rs->fields['contact_ph_code']}",
							'VTLP_HUB_NUM'  => "{$rs->fields['contact_ph_nr']} &nbsp;",
							'VHP_HUB'       => "{$rs->fields['contact_mobile_nr']} &nbsp;",
							'SID'           => SID,
							'VPID'          => $rs->fields['pid']
								));

							$this->tpl = $tpl;
}/*}}}*/

function sub_person_edit($base)/*{{{*/
{
	//die('test');
	if ($this->P['pid'] == '')
	{
		$this->tpl = $base->getMessagePage($base->getLang('Harap pilih pasien dahulu.'));
		return;
	}

	$sql = "SELECT a.*,
	to_char(create_time,'DD Mon YYYY') AS tgl,
	to_char(create_time,'HH24:MI') AS jam,
	date_part('day',date_birth) as bday, 
	date_part('month',date_birth) as bmonth, 
	date_part('year',date_birth) as byear
		FROM person a WHERE a.pid='{$this->P['pid']}'";

	$rs = $base->dbquery($sql);

	if ($rs->EOF)
	{
		$this->tpl = $base->getMessagePage($base->getLang("Data tidak ditemukan"));
		return;
	}

	$d = new DateParse();
	$tpl = $base->_get_tpl("payroll_person_add.html");
	//static
	$this->_fill_tpl_static_vars($base,$d,$tpl);
	//dynamic
	$edu = array('Tidak sekolah','Belum / Tidak tamat SD','Tamat SD','Tamat SMTP','Tamat SLTA','Tamat PT');

	$last_edu = "<select name=\"last_edu\"  style=\"width:200\" class=\"textbox\">\r\n";
	$last_edu .= "<option></option>\r\n";

	foreach($edu as $id => $name)
	{
		$sel = ($name == $rs->fields['last_education'])?  "SELECTED" :"";
		$last_edu .= "<option value=\"{$name}\" $sel>{$name}</option>\r\n";
	}
	$last_edu .="</select>\r\n";

	$st_name = array ('Belum Kawin ','Kawin      ','Janda           ','Duda           ');
	foreach($st_name as $name)
	{
		$check = ($name == $rs->fields['status'])?  "CHECKED" :"";
		$status .= "<input type=\"radio\" name=\"status\" value=\"{$name}\"  $check>$name  ";
	}

	$tpl->assign(array(
				'Person registration'  => $base->getLang('Form Edit Identitas Pasien') . " " . $this->get_medical_record_id($rs->fields['pid']),
				'DATENOW' => $rs->fields['tgl'],
				'TIMENOW' => $rs->fields['jam'],					
				'VTITLE' => $rs->fields['title'],
				'VNAME_FAMILY' => $rs->fields['name_family'],
				'VNAME_REAL' => $rs->fields['name_real'],
				'VNAME_MARGA'  => $rs->fields['name_marga'],
				'VWORKPLACE' => $rs->fields['workplace'],
				'MALE_CHECKED' => ($rs->fields['sex']=='m') ? 'checked':'',
				'FEMALE_CHECKED' => ($rs->fields['sex']=='f') ? 'checked':'',
				'VBIRTH_PLACE' => $rs->fields['birth_place'],
				'VDATE_BIRTH' => $rs->fields['date_birth'],					
				'BYEAR'     => $rs->fields['byear'],
				'OPT_DATE'  => $d->get_combo_option_date($rs->fields['bday']),
				'OPT_MONTH'  => $d->get_combo_option_month($rs->fields['bmonth']),
				'VADDR_STR' => $rs->fields['addr_str'],
				'VADDR_CITY' => $rs->fields['addr_city'],
				'VADDR_ZIP' => $rs->fields['addr_zip'],
				'VKELURAHAN' => $rs->fields['kelurahan'],
				'VKECAMATAN' => $rs->fields['kecamatan'],
				'VKABUPATEN' => $rs->fields['kabupaten'],
				'VADDR_PROV' => $rs->fields['addr_province'],
				'VETHNIC_ORIG' => $rs->fields['ethnic_orig'],
				'VSTATUS'=>$status,
				'VCITIZENSHIP' => $rs->fields['citizenship'],
				'VPH_CODE' => $rs->fields['ph_code'],
				'VPH_NR' => $rs->fields['ph_nr'],
				'VJOB'     => $rs->fields['job'],
				'VOPH_CODE' => $rs->fields['office_ph_code'],
				'VOPH_NR' => $rs->fields['office_ph_nr'],
				'VMOBILE_NR' => $rs->fields['mobile_nr'],
				'VOFF_ADDR' => $rs->fields['office_addr'],
				'VFAX_CODE' => $rs->fields['fax_code'],
				'VFAX_NR' => $rs->fields['fax_nr'],
				'VEMAIL' => $rs->fields['email'],
				'VLAST_EDU' => $last_edu,
				'VETHNIC' => $rs->fields['ethnic'],
				'VOTHER_ID' => $rs->fields['other_id'],
				'VOTHER_IDNR' => $rs->fields['other_idnr'],
				'VNAT_IDNR' => $rs->fields['nat_id_nr'],
				'VRELIGION' => $rs->fields['religion'],
				'VBLOOD_GROUP'    => $rs->fields['blood_group'],
				'VGUARANTOR' => $rs->fields['guarantor'],
				'VALERGY' => $rs->fields['alergy'],
				'VCONTACT_PERSON' => $rs->fields['contact_person'],
				'VCONTACT_RELATION' => $rs->fields['contact_relation'],
				'VCONTACT_ADDR' => $rs->fields['contact_addr'],
				'VCONTACT_CITY' => $rs->fields['contact_city'],
				'VCONTACT_ZIP' => $rs->fields['contact_zip'],
				'VCONTACT_KELURAHAN' => $rs->fields['contact_kelurahan'],
				'VCONTACT_KECAMATAN' => $rs->fields['contact_kecamatan'],
				'VCONTACT_KABUPATEN' => $rs->fields['contact_kabupaten'],
				'VCONTACT_PROV' => $rs->fields['contact_prov'],
				'VCONTACT_PHCODE' => $rs->fields['contact_phcode'],
				'VCONTACT_PHNR' => $rs->fields['contact_phnr'],
				'VCONTACT_MOBILENR' => $rs->fields['contact_mobilenr'],
				'VWHOAMI' => $_SESSION['userdata']->login_name,
				'VPID' => $rs->fields['pid']));

				if ($this->page_msg != "")
				{
					$tpl->assign('ERRORMSG', $this->page_msg);
				}
				else
				{
					$tpl->assign('ERRORMSG', '');
				}

				$this->tpl = $tpl;
}/*}}}*/

function sub_check_available_nik($base)/*{{{*/
{
  $nik = $this->get_var('nik');
  $empid = $this->get_var('empid');
  
  $addsql = ($empid != '') ? " AND empid != {$empid}" : "";
  $sql = "SELECT nik FROM emp WHERE nik='{$nik}' {$addsql}";
  $rs = $base->dbQuery($sql);
  //echo $sql;
  if(!$rs->EOF)
    echo 'NIK is already exists';
  else
    echo '';
  
  exit;
}/*}}}*/

//=========================private functions====================

}

?>
