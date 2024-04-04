<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('akun');

class report_summary_timesheet extends Payroll {
	var $tpl = "";
	var $modname = "report_section";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function report_summary_timesheet(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("report_summary_timesheet: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("report_summary_timesheet: no submenu '$submenu' function");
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
		else return $this->sub_list_report($base);
	}/*}}}*/

	function sub_list_report_dummy($base){/*{{{*/
		echo  "<script language=\"JavaScript\" src=\"images/popUp.js\"></script>";
		echo  "<script language=\"JavaScript\">";
		echo  " NewWindow(\"?mod=payroll_report_popup\", '', 1010, 600, 'yes');";
		echo  " document.location=\"\"";
		echo  "</script>";
	}/*}}}*/

	function sub_list_report($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_list_summary_timesheet.html");
		$tpl->defineDynamicBlock('row');

		$periode = $this->get_var("periode");
		$periodetahun = $this->get_var("periodetahun");

		if($periode == ""){
			$periode = Date("n");
		}
		if($periodetahun == ""){
			$periodetahun = Date("Y");
		}

		$d = new DateParse();

		$sql_location = "select lcode, lid from p_location order by lid";
		$rs_location = $base->db->Execute($sql_location);
		
		$tpl->Assign(array(
				'BULAN_MENUITEM'=> $d->get_combo_option_month_long($periode),
				'TAHUN_MENUITEM'=> $d->get_combo_option_year($periodetahun, $periodetahun-10, $periodetahun+10),

				'LID_MENUITEM'	=> $rs_location->GetMenu('lid', $rs_did_tmp->fields[0], true, false, 0, " class='textbox'"),
				'VBULAN'				=> $d->monthname[$bulan]
		));

		$this->tpl=$tpl;
	}/*}}}*/

	function sub_generate_report($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_report_summary_timesheet.html");
		$tpl->defineDynamicBlock("location");
    //$base->db->debug = true;
		$lid = $this->get_var("lid");
		$periode = $this->get_var("periode");
		$periodetahun = $this->get_var("periodetahun");

		$akun = new akun();
		$date = new DateParse();

		if(!$periode){
			$periode = Date("n");
		}

		// cari seluruh lokasi yang ada di database
		$sql_location = "select * from p_location";
		if($lid != ""){
			$sql_location .= " where lid='$lid'";
		}
		$sql_location .= " order by lid";
		$rs_location = $base->db->Execute($sql_location);

		if(!$rs_location->EOF){
			// bikin dulu headernya (nama bulannya)
			for($i=1; $i<=$periode; $i++){
				$monthName = $date->monthname[$i];
				$td_1 .= "<td colspan=\"2\" align=\"center\" bgcolor=\"#FFCC99\" class=\"TDBorder\"><b>$monthName</b></td>";
				$td_2 .= "<td width=\"50\" align=\"center\" bgcolor=\"#FFCC33\" class=\"TDBorder\"><b>Days Work</b></td><td width=\"50\" align=\"center\" bgcolor=\"#FFCC33\" class=\"TDBorder\"><b>Days Pay</b></td>";
			}
			while(!$rs_location->EOF){
				$lid = $rs_location->fields['lid'];

				/*
				$td_1 = "";
				$td_2 = "";
				*/

				// ambil data employee yang ada di lokasi ini
				$sql_emp = "select distinct(pid) from p_person_salary where bulan<='$periode' and tahun='$periodetahun' order by pid";
				$rs_emp = $base->db->Execute($sql_emp);

				if(!$rs_emp->EOF){
					// reset buffer buat employee dari lokasi sebelomnya
					$vemployee = "";
					while(!$rs_emp->EOF){
						$pid = $rs_emp->fields['pid'];

						// check dulu, person ini memiliki fungsi leavepaymentnya apa?
						$fungsi_leavepayment = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='9'");
						if($fungsi_leavepayment == ""){	// gak dapet leavepayment
							//continue;
						}else{
							//$psid = $rs_emp->fields['psid'];
							$name = ucwords($base->dbGetOne("select name_real from person where pid='$pid'"));
							$nik = $base->dbGetOne("select nik from emp where pid='$pid'");

							$td_3 = "";
							$t_work = 0;
							$t_bonus = 0;
							$t_pay = 0;
							$balance = 0;	// sisa tabungan timesheet dia

							for($i=1; $i<=$periode; $i++){
								// ambil jumlah hari dia kerja di lokasi ini untuk periode ini
								$dw = 0;
								$dw = $akun->get_hari_kerja_bln_ini_dilokasi_ini($base, $pid, $i, $periodetahun, $lid);
								$dw = $dw=="" ? "0":$dw;

								// ambil jumlah bonus yang dia dapetin untuk lokasi ini di periode ini
								$bonus = $akun->get_hari_cuti_per_location($base, $pid, $i, $periodetahun, $lid);

								// ambil jumlah hari standby yang dibayar di bulan ini
								$dp = 0;
								if($fungsi_leavepayment == 1){	// day pay nya (leave paymentnya) dibayar seluruhnya, tanpa tergantung hari cuti
									$dp = $bonus;
								}elseif($fungsi_leavepayment == 2){	// day pay nya (leave payment) nya di bayar tergantung jmlh hari cuti
									$psid = $base->dbGetOne("select psid from p_person_salary where bulan='$i' and tahun='$periodetahun' and pid='$pid'");
									if($psid != ""){
										$dp = $base->dbGetOne("select jmlh_hr from p_person_salary_byr_standby where psid='$psid' and lid='$lid'");
									}
								}
								$dp = $dp=="" ? "0":$dp;

								$t_work += ($dw + $bonus);
								$t_bonus += ($bonus);
								$t_pay += ($dw + $dp);

								$td_3 .= "<td width=\"50\" align=\"center\" class=\"TDBorder\">$dw</td><td width=\"50\" align=\"center\" class=\"TDBorder\">$dp</td>";
							}

							// filter employee, apabila total work / total paynya 0, maka ga usah ditampilin
							if($t_work == 0){
								$vemployee .= "";
							}else{
								$bg = $counter%2==1 ? "#FFCC33":"#FFFF99";
								$counter++;
								// masukkin(di gabungin) jumlah employee untuk location ini
								$vname = "<td align=\"center\" class=\"TDBorder\">$nik</td><td class=\"TDBorder\">$name</td>";
								$balance = $t_work - $t_pay;
								$vemployee .= "
									<tr bgcolor=\"$bg\"> 
									$vname
									$td_3
									<td align=\"center\" class=\"TDBorder\"><b>$t_work</b></td>
									<td align=\"center\" class=\"TDBorder\"><b>$t_bonus</b></td>
									<td align=\"center\" class=\"TDBorder\"><b>$t_pay</b></td>
									<td align=\"center\" class=\"TDBorder\"><b>$balance</b></td>
									</tr>
									";
							}
						}
						$rs_emp->moveNext();
					} 
				}

				if($vemployee == ""){
					$colspan = ($periode * 2) + 6;
					$vemployee .= "<tr bgcolor=\"#FFFFFF\"><td colspan=\"$colspan\" align=\"center\" class=\"TDBorder\">No Data For This Location</td></tr>";
				}

				$lname = ucwords($rs_location->fields['lname']);

				$tpl->assignDynamic("location", array(
							'LNAME'	=> "<h4>$lname</h4>",
							'TD_1'	=> $td_1,
							'TD_2'	=> $td_2,
							'TD_3'	=> $td_3,
							'VEMPLOYEE'	=> $vemployee
				));

				$tpl->parseConcatDynamic("location");
				$rs_location->moveNext();

				// reset counter buat background color
				$counter = 0;
			}
		}

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_payable_summary_report ($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('payable_summary_report.html');
		$tpl->defineDynamicBlock('row');
		$did = $this->get_var('did');
		
		$sql_dep = "SELECT dept_code||' '||name_short, did FROM p_department ORDER BY dept_code";
		$rs_dep = $base->dbQuery($sql_dep);
		
		$m = $this->get_var("bulan", date('n'));
		$y = $this->get_var("tahun", date('Y'));

		$d = new DateParse();
		
		$addsql = ($did != "") ? " AND split_part(a.reff_code,'#', 1) = ".$did."::text" : "";
		
		$sql = "SELECT b.dept_code, b.name_short
							, SUM(a.credit) as amount, c.coacode||' '||c.coaname as coa
						FROM gl_coa c, gl_transdetail a
						LEFT JOIN p_department b ON (b.did::text = split_part(a.reff_code,'#', 1))
						WHERE gttid=57 AND c.coaid=a.coaid AND a.reff_date = '".$y."-".$m."-1'
						{$addsql}
						GROUP BY dept_code, b.name_short, coa
						HAVING SUM(a.credit) <> 0
						ORDER BY b.dept_code, b.name_short, coa";
		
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
		
		if($rs->EOF)
			$tpl->assign('row', '<tr><td colspan=3 align=center>No data found</td></tr>');
		
		$total = 0;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VDEPARTMENT'	=> $rs->fields['dept_code'].' '.$rs->fields['name_short'],
				'VCOA'				=> $rs->fields['coa'],
				'VAMOUNT'			=> $this->format_money($base,$rs->fields['amount']),
			));	
			$total += $rs->fields['amount'];
			$tpl->parseConcatDynamic('row');
			
			$rs->moveNext();
		}
		
		$tpl->assign(array(
			'DEPARTMENT_MENUITEM'	=> $rs_dep->getMenu2('did', $did, true, false, 0, 0),
			'BULAN_MENUITEM'=> $d->get_combo_option_month_long($m),
			'TAHUN_MENUITEM'=> $d->get_combo_option_year($y, $y-10, $y+10),
		));
		
		$this->tpl = $tpl;
		
	}/*}}}*/
	
}
?>
