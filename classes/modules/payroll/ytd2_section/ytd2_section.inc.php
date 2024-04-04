<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('akun');

class ytd2_section extends Payroll {
	var $tpl = "";
	var $modname = "ytd2_section";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function ytd2_section(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("ytd2_section: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("ytd2_section: no submenu '$submenu' function");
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
		$tpl = $base->_get_tpl("payroll_list_ytd2_section.html");
		$d = new DateParse();

		$sql_location = "select lcode, lid from p_location order by lid";
		$rs_location = $base->db->Execute($sql_location);

		$tpl->assign(array(
					"LID_MENUITEM"	=> $rs_location->getMenu('lid', '', true, false, 0, " class=\"textbox\""),
					"BULAN_MENUITEM"=> $d->get_combo_option_month_long(date("n")),
					"TAHUN_MENUITEM"=> $d->get_combo_option_year(date("Y"), date("Y")-10, date("Y"))
		));

		$this->tpl=$tpl;

	}/*}}}*/

	function sub_generate_report($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_report_ytd2_section.html");
		$tpl->defineDynamicBlock("location");
		$akun = new akun();
		$d = new dateparse();

		$periode = $this->get_var("periode");
		$periodetahun = $this->get_var("periodetahun");
		$lid = $this->get_var("lid");

		//die("periode = $periode, periodetahun = $periodetahun, lid=$lid");

		$tpl->assign(array(
					"VMONTH"	=> strtoupper($d->namabulan[$periode]) . ", $periodetahun"
		));

		$sql_location = "select * from p_location";
		if($lid != ''){
			$sql_location .= " where lid='$lid'";
		}
		$sql_location .= " order by lid";

		$rs_location = $base->db->Execute($sql_location);
		if(!$rs_location->EOF){

			//$arr_emp_balance = array();	// array buat nampung employee yang udah ada salarynya, 
			// variable ini nantinya dipake buat nyeimbangin salarynya

			while(!$rs_location->EOF){
				$lid = $rs_location->fields['lid'];
				$lname = ucwords($rs_location->fields['lname']);
				// reset buffer buat nampilin baris employee
				$vbulan = "";


				for($i=1; $i<=$periode;$i++) {
					//echo	"here<br>";
					// ambil data employee yang salary bulan ini sudah dibayar dari table salary
					$sql_salary = "select * from p_person_salary where bulan='$i' and tahun='$periodetahun' order by pid";
					$rs_salary = $base->db->Execute($sql_salary);
					//echo	"sql_salary = $sql_salary<br>";


					//echo	"here, $i, t_bincome=$t_bincome<br>";

					/*{{{ reset variable penambah */
					$emp_counter	= 0;
					$t_bincome		= 0;
					$t_fleave			= 0;
					$t_fallowance	= 0;
					$t_overtime		= 0;
					$t_tpajak			= 0;
					$t_total_receive	= 0;
					$t_pph21			= 0;
					$t_pph21ditanggung = 0;
					$t_advance		= 0;
					$t_astek2			= 0;
					$t_net				= 0;
					$t_thracc			= 0;
					$t_pesangonacc	= 0;
					$t_astek57		= 0;
					$t_gross			= 0;
					/*}}}*/

					if(!$rs_salary->EOF) {
						//echo	"here<br>";
						while(!$rs_salary->EOF){/*{{{ ambil jumlah seluruh komponen dari employee yang bekerja di bulan ini pada lokasi ini*/
							/*
							echo	"inside while<br>";
							echo	"location: " . $base->dbGetOne("select lname || '<br>' from p_location where lid='$lid'");
							*/
							$pid = $rs_salary->fields['pid'];
							$psid = $rs_salary->fields['psid'];
							// ambil data timesheet untuk masing2 person;
							$dw = $akun->get_hari_kerja_bln_ini_dilokasi_ini($base, $pid, $i, $periodetahun, $lid);
							$dw = $dw=="" ? "0":$dw;

							// masukkin employee yang ditampilin di halaman ini
							//$arr_emp_balance["$pid"] = true;
							//echo	"arr_emp_balance = " . print_r($arr_emp_balance) . "<br>";

							//$nik			= $base->dbGetOne("select nik from emp where pid='$pid'");
							//$name			= ucwords($base->dbGetOne("select name_real from person where pid='$pid'"));
							$jmlh_hr	= $akun->get_jumlah_hari_bulan_ini($i, $periodetahun);
							$basic		= $rs_salary->fields['salary'];	// dr tabel salary, salary merupakan basic salarynya
							$divider	= $dw / $jmlh_hr;

							$bincome		= round($basic * $divider);
							$t_bincome	+= $bincome;
							//echo	"bincome = $bincome<br>";

							// untuk field allowance, pembaginya itu bukan jumlah hari bulan ini, tapi jumlah hari dia kerja di bulan itu
							$jmlh_hr_kerja = $akun->get_jmlh_hr_kerja_bln_ini($base, $pid, $i, $periodetahun);

							$fungsi_leavepayment = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='9'");
							if($fungsi_leavepayment == 2){/*{{{ filter long term */	// khusus long term
								$hr_leave = $base->dbGetOne("select jmlh_hr from p_person_salary_byr_standby where psid='$psid' and lid='$lid'");
								$hr_leave = $hr_leave=="" ? "0":$hr_leave;

								// divider leave paymentnya adalah jumlah hari leave payment yang dibayar
								$total_hr_leave = $base->dbGetOne("select sum(jmlh_hr) from p_person_salary_byr_standby where psid='$psid'");
								$total_hr_leave = $total_hr_leave=="" ? "0":$total_hr_leave;

								//$dividerleave = $hr_leave / $total_hr_leave;
								//echo	"divider leave = $dividerleave, hr leave = $hr_leave, total hr leave = $total_hr_leave, leave payment = {$rs_salary->fields['leavepayment']}<br>";
								//$fleave			= round($rs_salary->fields['leavepayment'] * $dividerleave);
								$fleave		= $base->dbGetOne("select jmlh_rp from p_person_salary_byr_standby where psid='$psid' and lid='$lid'");
								$t_fleave	+= $fleave;
							}else{
								$hr_leave = 0; $fleave = 0;
							}/*}}}*/

							if($hr_leave <= 0 && $dw <= 0){	// untuk lokasi ini, jikalau employee ini tidak kerja, dan tidak ada bonus yang dibayarkan
								// jadi, ga usah ditampilkan
							}else{
								$emp_counter++;
								// POKOKNYA: KALO DI SINI PEMBAGINYA ADALAH JUMLAH HARI BULAN INI, MAKA DI BALANCER, PARAMETER ITU HARUS 0
								/*{{{ init variable */
								$fallowance	= round($rs_salary->fields['geographical'] * ($dw / $jmlh_hr_kerja));
								$t_fallowance	+= $fallowance;

								$overtime		= round($rs_salary->fields['overtime'] * $divider);
								$t_overtime	+= $overtime;

								// untuk tunjangan pajak, jika lau fungsi leave paymentnya == 1 (TEMPORARY PERSONNEL) 
								// maka dividernya adalah jmlh_hari_kerjanya, bukan jmlh_hari_bln_itu
								if($fungsi_leavepayment == 1){	// temporary personnel
									$tpajak	= round($rs_salary->fields['tunjanganpajak'] * ($dw / $jmlh_hr_kerja));
								}else{
									$tpajak	= round($rs_salary->fields['tunjanganpajak'] * $divider);
								}
								$t_tpajak		+= $tpajak;

								$total_receive		= $bincome + $fallowance + $overtime + $tpajak + $fleave;
								$t_total_receive	+= $total_receive;

								$pph21			= round($rs_salary->fields['pph21_terutang'] * $divider);
								$t_pph21		+= $pph21;

								$pph21ditanggung = round($rs_salary->fields['pph21_ditanggung'] *$divider);
								$t_pph21ditanggung   +=$pph21ditanggung;

								$advance		= $base->dbGetOne("select jumlah from bayar_advance where pid='$pid' and bulan='$i' and tahun='$periodetahun'");
								$advance		= round($advance * $divider);
								$t_advance	+= $advance;

								$astek2			= round($bincome * (2 / 100));
								$t_astek2		+= $astek2;

								$net				= $total_receive - ($pph21 + $advance + $astek2);
								$t_net			+= $net;

								$thracc			= round($rs_salary->fields['thraccrued'] * $divider);
								$t_thracc		+= $thracc;

								$pesangonacc= $rs_salary->fields['pesangonaccrued'];
								$pesangonacc= round($pesangonacc * $bincome / 12);
								$t_pesangonacc += $pesangonacc;

								$astek57		= round($bincome * (5.74 / 100));
								$t_astek57	+= $astek57;

								$gross			= $bincome + $thracc + $pesangonacc + $astek57;
								$t_gross		+= $gross;
								/*}}}*/
							}
							
							$rs_salary->moveNext();
						}/*}}}*/
					}/* else {
						//echo	"here 2<br>";
						$basic = 0;
						$dw = 0;
						$hr_leave = 0;
					}*/

					$name = $d->namabulan[$i];

//echo	"bulan $i,total_receive=$total_receive<br>";
					/*{{{ generate halaman buat bulan ini berdasarkan data total yang udah diambil*/
					$bgcolor = $i%2=="0" ? "#FFCC33":"#FFFF99";
					$vbulan .= "
						<tr bgcolor=\"$bgcolor\"> 
						<!--td align=\"center\">$nik</td-->
						<td class=\"TDBorder\">$name</td>
						<!--td align=\"center\">Rp. " . number_format($basic, 2, ',', '.') . "</td>
						<td align=\"center\" class=\"TDBorder\">" . $dw . "</td>
						<td align=\"center\" class=\"TDBorder\">" . $hr_leave . "</td-->
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_bincome , 2, ',', '.'). "</td>
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_fallowance , 2, ',', '.'). "</td>
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_fleave , 2, ',', '.'). "</td>
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_overtime , 2, ',', '.'). "</td>
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_tpajak , 2, ',', '.'). "</td>
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_total_receive , 2, ',', '.'). "</td>
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_pph21 , 2, ',', '.'). "</td>
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_pph21ditanggung , 2, ',', '.'). "</td>
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_advance , 2, ',', '.'). "</td>
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_astek2 , 2, ',', '.'). "</td>
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_net , 2, ',', '.'). "</td>
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_thracc, 2, ',', '.') . "</td>
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_pesangonacc, 2, ',', '.') . "</td>
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_astek57 , 2, ',', '.'). "</td>
						<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_gross, 2, ',', '.'). "</td>
						</tr>
						";
					/*}}}*/


					$tt_bincome					+= $t_bincome;
					$tt_fleave					+= $t_fleave;
					$tt_fallowance			+= $t_fallowance;
					$tt_overtime				+= $t_overtime;
					$tt_tpajak					+= $t_tpajak;
					$tt_total_receive		+= $t_total_receive;
					$tt_pph21						+= $t_pph21;
					$tt_pph21ditanggung += $t_pph21ditanggung;
					$tt_advance					+= $t_advance;
					$tt_astek2					+= $t_astek2;
					$tt_net							+= $t_net;
					$tt_thracc					+= $t_thracc;
					$tt_pesangonacc			+= $t_pesangonacc;
					$tt_astek57					+= $t_astek57;
					$tt_gross						+= $t_gross;
				}

				/* assign total page {{{*/
				$vbulan .= "
					<tr bgcolor=\"#FFCC99\"> 
					<td align=\"right\" colspan=\"1\" class=\"TDBorder\"><b>TOTAL $lname</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_bincome , 2, ',', '.'). "</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_fallowance , 2, ',', '.'). "</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_fleave , 2, ',', '.'). "</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_overtime , 2, ',', '.'). "</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_tpajak , 2, ',', '.'). "</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_total_receive , 2, ',', '.'). "</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_pph21 , 2, ',', '.'). "</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_pph21ditanggung , 2, ',', '.'). "</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_advance , 2, ',', '.'). "</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_astek2 , 2, ',', '.'). "</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_net , 2, ',', '.'). "</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_thracc, 2, ',', '.') . "</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_pesangonacc, 2, ',', '.') . "</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_astek57 , 2, ',', '.'). "</b></td>
					<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_gross, 2, ',', '.'). "</b></td>
					</tr>
					";
				/*}}}*/


				// reset variable total page
				$tt_bincome         = 0;
				$tt_fleave          = 0;
				$tt_fallowance      = 0;
				$tt_overtime        = 0;
				$tt_tpajak          = 0;
				$tt_total_receive   = 0;
				$tt_pph21           = 0;
				$tt_pph21ditanggung = 0;
				$tt_advance         = 0;
				$tt_astek2          = 0;
				$tt_net             = 0;
				$tt_thracc          = 0;
				$tt_pesangonacc     = 0;
				$tt_astek57         = 0;
				$tt_gross           = 0;

				//if($emp_counter > 0){
					$lname = "<h5>$lname</h5>";
					$tpl->assignDynamic("location", array(
								'VEMPLOYEE'	=> $vbulan,
								'VLOCATION'	=> $lname,
								));
					$tpl->parseConcatDynamic("location");
				/*
				}else{
					$tpl->assign(array(
								'VEMPLOYEE'	=> "", 
								'VLOCATION'	=> ""
					));
				}
				*/
				// reset pointer result set nya
				$vemployee = "";
				//$rs_salary->moveFirst();
				$rs_location->moveNext();
			}


			//===============================================================================
			// LOCATION PUSAT (BALANCER)
			//print_r($arr_emp_balance);
			// assign tabel balance untuk semua sisa employee nya
			$vbulan = "";
			for($i=1; $i<=$periode; $i++) {
				$sql_salary = "select * from p_person_salary where bulan='$i' and tahun='$periodetahun' order by pid";
				$rs_salary = $base->db->Execute($sql_salary);

				/*{{{ reset variable penambah */
				$emp_counter	= 0;
				$t_bincome		= 0;
				$t_fleave			= 0;
				$t_fallowance	= 0;
				$t_overtime		= 0;
				$t_tpajak			= 0;
				$t_total_receive	= 0;
				$t_pph21			= 0;
				$t_pph21ditanggung = 0;
				$t_advance		= 0;
				$t_astek2			= 0;
				$t_net				= 0;
				$t_thracc			= 0;
				$t_pesangonacc	= 0;
				$t_astek57		= 0;
				$t_gross			= 0;
				/*}}}*/

				if(!$rs_salary->EOF){
					//echo	"<h1>inside balancer, array count = " . count($arr_emp_balance) . "</h1>";
					$jmlh_hr	= $akun->get_jumlah_hari_bulan_ini($i, $periodetahun);

					$emp_counter = 0;
					while(!$rs_salary->EOF){/*{{{*/
						$pid = $rs_salary->fields['pid'];
						// ambil rumus leave payment untuk emp ini
						$fungsi_leavepayment = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='9'");
						if($fungsi_leavepayment == "1"){
							// kalo emp ini tipenya == "TEMPORARY", maka ga pake balancer
							// tipe employee "AGENCY" masuk ke dlm balancer
							//continue;
						}else{
							//$nik = $base->dbGetOne("select nik from emp where pid='$pid'");
							//$name = ucwords($base->dbGetOne("select name_real from person where pid='$pid'"));
							$jmlh_hr_kerja = $akun->get_jmlh_hr_kerja_bln_ini($base, $pid, $i, $periodetahun);
							$sisa_hr = $jmlh_hr - $jmlh_hr_kerja;
							$divider = $sisa_hr / $jmlh_hr;

							if($sisa_hr > 0){
								/*{{{*/
								$basic			= $rs_salary->fields['salary'];

								$bincome		= round($basic * $divider);
								$t_bincome	+= $bincome;

								$fallowance	= 0;	// untuk balancer, field allowance nya 0, soalnya balancer berarti "pada saat si employee nganggur"
								$t_fallowance += $fallowance;

								$fleave			= 0;	// untuk balancer, leave paymentnya 0, soalnya, balancer berarti "pada saat si employee nganggur"
								$t_fleave		+= $fleave;

								$hr_leave		= 0;
								$overtime		= round($rs_salary->fields['overtime'] * $divider);
								$t_overtime	+= $overtime;

								$tpajak			= round($rs_salary->fields['tunjanganpajak'] * $divider);
								$t_tpajak		+= $tpajak;

								$total_receive		= $bincome + $fallowance + $overtime + $tpajak + $fleave;
								$t_total_receive	+= $total_receive;

								$pph21			= round($rs_salary->fields['pph21_terutang'] * $divider);
								$t_pph21		+= $pph21;

								$pph21ditanggung = round ($rs_salary->fields['pph21_ditanggung'] * $divider);
								$t_pph21ditanggung += $pph21ditanggung;

								$advance		= $base->dbGetOne("select jumlah from bayar_advance where pid='$pid' and bulan='$i' and tahun='$periodetahun'");
								$advance		= round($advance * $divider);
								$t_advance	+= $advance;

								$astek2			= round($bincome * (2 / 100));
								$t_astek2		+= $astek2;

								$net				= $total_receive - ($pph21 + $advance + $astek2);
								$t_net			+= $net;

								$thracc			= round($rs_salary->fields['thraccrued'] * $divider);
								$t_thracc		+= $thracc;

								$pesangonacc= $rs_salary->fields['pesangonaccrued'];
								$pesangonacc= round($pesangonacc * $bincome / 12);
								$t_pesangonacc += $pesangonacc;

								$astek57		= round($bincome * (5.74 / 100));
								$t_astek57	+= $astek57;

								$gross			= $bincome + $thracc + $pesangonacc + $astek57;
								$t_gross		+= $gross;
								/*}}}*/

								
								$emp_counter++;
							}
						}

						$rs_salary->moveNext();
					}/*}}}*/
				}
				$bgcolor = $i%2=="1" ? "#FFCC33":"#FFFF99";
				$name = $d->namabulan[$i];
				$vbulan .= "
					<tr bgcolor=\"$bgcolor\"> 
					<!--td align=\"center\">$nik</td-->
					<td class=\"TDBorder\">$name</td>
					<!--td align=\"center\">Rp. " . number_format($basic, 2, ',', '.') . "</td>
					<td align=\"center\" class=\"TDBorder\">" . $dw . "</td>
					<td align=\"center\" class=\"TDBorder\">" . $hr_leave . "</td-->
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_bincome , 2, ',', '.'). "</td>
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_fallowance , 2, ',', '.'). "</td>
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_fleave , 2, ',', '.'). "</td>
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_overtime , 2, ',', '.'). "</td>
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_tpajak , 2, ',', '.'). "</td>
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_total_receive , 2, ',', '.'). "</td>
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_pph21 , 2, ',', '.'). "</td>
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_pph21ditanggung , 2, ',', '.'). "</td>
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_advance , 2, ',', '.'). "</td>
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_astek2 , 2, ',', '.'). "</td>
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_net , 2, ',', '.'). "</td>
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_thracc, 2, ',', '.') . "</td>
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_pesangonacc, 2, ',', '.') . "</td>
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_astek57 , 2, ',', '.'). "</td>
					<td align=\"center\" class=\"TDBorder\">Rp. " . number_format($t_gross, 2, ',', '.'). "</td>
					</tr>
					";				

					$tt_bincome					+= $t_bincome;
					$tt_fleave					+= $t_fleave;
					$tt_fallowance			+= $t_fallowance;
					$tt_overtime				+= $t_overtime;
					$tt_tpajak					+= $t_tpajak;
					$tt_total_receive		+= $t_total_receive;
					$tt_pph21						+= $t_pph21;
					$tt_pph21ditanggung += $t_pph21ditanggung;
					$tt_advance					+= $t_advance;
					$tt_astek2					+= $t_astek2;
					$tt_net							+= $t_net;
					$tt_thracc					+= $t_thracc;
					$tt_pesangonacc			+= $t_pesangonacc;
					$tt_astek57					+= $t_astek57;
					$tt_gross						+= $t_gross;
			}
			/* assign total page {{{*/
			$vbulan .= "
				<tr bgcolor=\"#FFCC99\"> 
				<td align=\"right\" colspan=\"1\" class=\"TDBorder\"><b>TOTAL PUSAT</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_bincome , 2, ',', '.'). "</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_fallowance , 2, ',', '.'). "</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_fleave , 2, ',', '.'). "</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_overtime , 2, ',', '.'). "</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_tpajak , 2, ',', '.'). "</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_total_receive , 2, ',', '.'). "</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_pph21 , 2, ',', '.'). "</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_pph21ditanggung , 2, ',', '.'). "</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_advance , 2, ',', '.'). "</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_astek2 , 2, ',', '.'). "</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_net , 2, ',', '.'). "</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_thracc, 2, ',', '.') . "</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_pesangonacc, 2, ',', '.') . "</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_astek57 , 2, ',', '.'). "</b></td>
				<td align=\"center\" class=\"TDBorder\"><b>Rp. " . number_format($tt_gross, 2, ',', '.'). "</b></td>
				</tr>
				";
			/*}}}*/

			// reset variable total page
			$tt_bincome         = 0;
			$tt_fleave          = 0;
			$tt_fallowance      = 0;
			$tt_overtime        = 0;
			$tt_tpajak          = 0;
			$tt_total_receive   = 0;
			$tt_pph21           = 0;
			$tt_pph21ditanggung = 0;
			$tt_advance         = 0;
			$tt_astek2          = 0;
			$tt_net             = 0;
			$tt_thracc          = 0;
			$tt_pesangonacc     = 0;
			$tt_astek57         = 0;
			$tt_gross           = 0;


			$lname = "<h5>PUSAT</h5>";
			$tpl->assignDynamic("location", array(
						'VEMPLOYEE' => $vbulan,
						'VLOCATION' => $lname
						));
			$tpl->parseConcatDynamic("location");
		}

		$this->tpl = $tpl;
	}/*}}}*/

}
?>
