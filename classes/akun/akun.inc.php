<?php
/*
*	akun ini berisi kelas buat ngemodifikasi 
*	logic2 akutansi di payroll allico
*	kalo ada masalah, file ini yang kudu di modif
*/

class akun{
	var $pembagi_hari_cuti = 0.33;

	function get_jumlah_hari_bulan_ini($bulan, $tahun){/*{{{*/
		$tanggalakhir = strftime("%d", mktime(0, 0, 0, ($bulan + 1), 0, $tahun));
		$jumlah_hari_periode_ini = $tanggalakhir;
		return $jumlah_hari_periode_ini;
	}/*}}}*/

	function get_doew_bulan_ini($base, $pid, $bulan, $tahun){/*{{{*/
		$sql_doew = "select * from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and is_overtime='f'";
		$rs_doew = $base->db->Execute($sql_doew);
		$jumlah_hari_cuti = 0;
		$jumlah_doew = 0;
		while(!$rs_doew->EOF){
			$jumlah_doew += $rs_doew->fields['jumlah'];	// dapetin jumlah day of effective work untuk bulan ini
			$rs_doew->MoveNext();
		}
		return $jumlah_doew;
	}/*}}}*/

	// otomatis ngereturn lama kerja emp ini di perusahaan ini dari pertama dia masuk, sampe ke $bulan_sekarang & $tahun_sekarang
	function get_total_bulan_kerja_emp($base, $pid, $bulan_sekarang, $tahun_sekarang){/*{{{*/
		$starting_date = $base->dbGetOne("select date_join from emp where pid='$pid'");
			
		$bulan_masuk = strftime("%m", strtotime($starting_date));
		$tahun_masuk = strftime("%Y", strtotime($starting_date));

		$jmlh_tahun_kerja = (strftime("%Y", strtotime($tahun_sekarang."-".$bulan_sekarang."-1")-strtotime($tahun_masuk."-".$bulan_masuk."-1"))-1970);
		$jmlh_bulan_kerja = (strftime("%m", strtotime($tahun_sekarang."-".$bulan_sekarang."-1")-strtotime($tahun_masuk."-".$bulan_masuk."-1"))-1);
		$total_bulan_kerja = $jmlh_bulan_kerja + ($jmlh_tahun_kerja * 12);
		
		$total_bulan_kerja = $total_bulan_kerja + 1;	// kenapa ditambah satu?, contoh kasus:
		// emp masuk bulan mei(5), maka pada bulan juli(7) -> 7-5 = 2 kan?, tapi sebenernya dia udah kerja 3 bulan, makanya ditambah 1.
		if($total_bulan_kerja < 0){
			$total_bulan_kerja = 0;
		}
		return $total_bulan_kerja;
	}/*}}}*/

	function get_hari_kerja_bln_ini_dilokasi_ini($base, $pid, $bulan, $tahun, $lid){/*{{{*/
		//die("select count(pid) from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and lid='$lid' and is_overtime='f'");
		$jmlh_hr_kerja = $base->dbGetOne("select count(pid) from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and lid='$lid' and is_overtime='f'");
		return $jmlh_hr_kerja;
	}/*}}}*/

	/*	KALO MAU GANTI PEMBAGI HARI CUTI, DISINI TEMPATNYA */
	function get_hari_cuti_bulan_ini($base, $pid, $bulan, $tahun){ /*{{{*/
		/*
		$doew = $this->get_doew_bulan_ini($base, $pid, $bulan, $tahun);
		//$jumlah_hari_cuti = 0.3 * $doew;
		$jumlah_hari_cuti = $this->pembagi_hari_cuti * $doew;
		*/
		//echo	"<h1>ASDF</h1>";
		$jumlah_hari_cuti = 0;
		$sql = "select distinct(lid) from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and is_overtime='f' order by lid";
		$rs = $base->db->Execute($sql);
		//echo "jmlh record = " . $rs->recordCount();
		if (! $rs->EOF)
		{
			while (! $rs->EOF)
			{
				$lid = $rs->fields['lid'];
				$tmp = $this->get_hari_cuti_per_location($base, $pid, $bulan, $tahun, $lid);
				$jumlah_hari_cuti += $tmp;
				$lokasi = $base->dbGetOne("select lname from p_location where lid='$lid'");
				//echo	"<br>jumlah hari cuti di lokasi $lokasi = $tmp";
				$rs->moveNext();
			}
		}
		//echo	"jumlah hari cuti FINAL = " . $jumlah_hari_cuti . "<BR>";
		// jumlah hari cuti juga harus dibuletin
		return round($jumlah_hari_cuti);
	} /*}}}*/

	function get_hari_cuti_per_location ($base, $pid, $bulan, $tahun, $lid)
	{ /*{{{*/
		$pembagi_hari_cuti = $base->dbGetOne("select pembagi_hari_cuti from p_location where lid='$lid'");
		// jmlh hari kerja di lokasi ini, pada bulan dan tahun ini
		//$jmlh_hr_kerja = $base->dbGetOne("select count(pid) from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and lid='$lid' and is_overtime='f'");
		$jmlh_hr_kerja = $this->get_hari_kerja_bln_ini_dilokasi_ini($base, $pid, $bulan, $tahun, $lid);
		$jmlh_hr_kerja = $jmlh_hr_kerja == "" ? "0" : $jmlh_hr_kerja;
		
		//echo	"<br>pembagi hari cuti = $pembagi_hari_cuti";
		//echo	"<br>jmlh hari kerja = $jmlh_hr_kerja";
		

		$hr_cuti = $pembagi_hari_cuti * $jmlh_hr_kerja;
		return round($hr_cuti);
	} /*}}}*/

	/* KALO NGAMBIL BASE SALARY NYA PAKE FUNGSI KE 3, OTOMATIS FUNGSI INI NGAMBIL FUNGSI LEAVE PAYMENT PERSON YANG BERSANGKUTAN
		 JADI PERHATIKAN, KALAU KOPID TIAP KOMPONEN BERUBAH, MAKA DI FUNGSI INI JUGA MENGACU PADA KOPID ITU, JADI, TOLONG GANTIIN JUGA YA...
	 */
	function get_base_salary ($base, $pid, $bulan = "m", $tahun, $basic_salary, $fungsi)
	{ /*{{{*/
		// dokumentasi fungsi lihat di "fungsi2 komponen.doc"
		if ($fungsi == 1)
		{
			$base_salary = $basic_salary;
		}
		elseif ($fungsi == 2)
		{
			/*	$doew = $this->get_doew_bulan_ini($base, $pid, $bulan, $tahun);
					$jmlh_hari_bulan_ini = $this->get_jumlah_hari_bulan_ini($bulan, $tahun);
					echo	"jumlah hari bulan ini = $jmlh_hari_bulan_ini";
					echo	"<br>jumlah doew = $doew";
					echo	"<br>basic salary = $basic_salary"; 	
					$base_salary = ($doew / $jmlh_hari_bulan_ini) * $basic_salary;
			//echo	"<br>basesalary = $base_salary";
			}elseif($fungsi == 3){*/
			$doew = $this->get_doew_bulan_ini($base, $pid, $bulan, $tahun);
			$jmlh_hari_bulan_ini = $this->get_jumlah_hari_bulan_ini($bulan, $tahun);
			$salary_based_on_doew = ($doew / $jmlh_hari_bulan_ini) * $basic_salary;
			//$salary_based_on_doew = $this->get_base_salary($base, $pid, $bulan, $tahun, $basic_salary, 2);
			// kalo fungsi ke tiga, leavepayment dapet lagih, tp ga dijumlahin di total income
			//$fungsi_leave_payment = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='9'");
			//			$leave_payment = $this->get_leave_payment($base, $pid, $bulan, $tahun, $basic_salary, 1);
			$base_salary = $salary_based_on_doew + $leave_payment;
		}else{	// fungsi engga ketemu
			//return false;
			$base_salary = 0;
		}
		$base_salary = $base_salary==""?"0":$base_salary;
		return round($base_salary);
	}/*}}}*/

	function get_hr_standby_bln_ini($base, $pid, $bulan, $tahun){/*{{{*/
		$sql = "select count(pid) from p_person_timesheet where pid='$pid' and tahun='$tahun' and bulan='$bulan' and is_overtime='f'";
		$jmlh_hr_kerja = $base->dbGetOne($sql);
		$jmlh_hr_kerja = $jmlh_hr_kerja==""?"0":$jmlh_hr_kerja;

		$jmlh_hr_bln_ini = $this->get_jumlah_hari_bulan_ini($bulan, $tahun);

		$jmlh_hr_standby = $jmlh_hr_bln_ini - $jmlh_hr_kerja;
		return $jmlh_hr_standby;
	}/*}}}*/

	// nge-return jumlah leave payment total untuk bulan & tahun ini
	function get_leave_payment($base, $pid, $bulan, $tahun, $basic_salary, $fungsi){/*{{{*/
		// dokumentasi fungsi lihat di "fungsi2 komponen.doc"
		if($fungsi == 1 || $fungsi == 2){
			/*	$leave_payment = 0;
					}elseif($fungsi == 2){*/
			//$jumlah_hari_cuti = $this->get_hari_cuti_bulan_ini($base, $pid, $bulan, $tahun);
			$jumlah_hari_bulan_ini = $this->get_jumlah_hari_bulan_ini($bulan, $tahun);
			//$leave_payment = ($jumlah_hari_cuti / $jumlah_hari_bulan_ini) * $basic_salary;
			$geographical_bonus = $this->get_geographical_bonus($base, $pid, $bulan, $tahun, $basic_salary);
			$leave_payment = ($geographical_bonus * $this->pembagi_hari_cuti / $jumlah_hari_bulan_ini);

			$sql = "select distinct(lid) from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and is_overtime='f' order by lid";
			$rs = $base->db->Execute($sql);
			$leave_payment = 0;
			if(!$rs->EOF){
				while(!$rs->EOF){
					$leave_payment += $this->get_leave_payment_per_location($base, $pid, $bulan, $tahun, $basic_salary, $rs->fields['lid']);
					$rs->moveNext();
				}
			}
		}else{
			//return false;
			$leave_payment = 0;
		}
		$leave_payment = $leave_payment==""?"0":$leave_payment;
		return round($leave_payment);
	}/*}}}*/

	/*
		 parameter bulan, tahun, hanya kepake kalo parameter jmlh_hr_cuti == kosong
		 jmlh_hr_cuti bisa dimasukkin, kalo kita mau ngitung jumlah leave payment
		 berdasarkan hari cuti yang kita passing
	*/
	function get_leave_payment_per_location($base, $pid, $bulan, $tahun, $basic_salary, $lid, $jmlh_hr_cuti=''){/*{{{*/
		if($jmlh_hr_cuti==''){
			$jmlh_hr_cuti = $this->get_hari_cuti_per_location($base, $pid, $bulan, $tahun, $lid);
		}
		$location_percentage = $base->dbGetOne("select bonus from p_location where lid='$lid'");
		$location_percentage = $location_percentage==""?"0":$location_percentage;
		$location_percentage = $location_percentage / 100;
		$jumlah_hari_periode_ini = $this->get_jumlah_hari_bulan_ini($bulan, $tahun);
		$leave_payment_location = $jmlh_hr_cuti * $location_percentage * $basic_salary / $jumlah_hari_periode_ini;
		/*
		echo	"<br>location percentage = $location_percentage";
		echo	"<br>jmlh_hari_cuti = $jmlh_hr_cuti";
		echo	"<br>jumlah_hari_periode_ini = $jumlah_hari_periode_ini";
		echo	"<br>basic salary = $basic_salary";
		*/
		return round($leave_payment_location);
	}/*}}}*/

	function get_leave_payment_tabungan($base, $pid, $bulan, $tahun, $basic_salary){/*{{{*/
		die("<h1>akun::get_leave_payment_tabungan(): kadaluarsa, tapi ada yang manggil</h1>");
		$jmlh_hari = $this->get_jmlh_hr_kerja_bln_ini($base, $pid, $bulan, $tahun);
		$leave_payment = $this->get_leave_payment($base, $pid, $bulan, $tahun, $basic_salary, $fungsi);
		return array("jmlh_hari"=>$jmlh_hari, "leave_payment"=>$leave_payment);
	}/*}}}*/

	// nge-return list tabungan yang dimiliki o/ emp ini, termasuk leave payment tabungan untuk bulan ini(kalo ada)
	// kl param blnini==false, maka tabungan untuk bulan ini ga diikut sertakan
	function get_tabungan_hari_cuti($base, $pid, $bulan, $tahun, $blnini=true){/*{{{*/
		$sql = "select * from p_leavepayment_tmp where pid='$pid' order by no_urut";
		$rs = $base->db->Execute($sql);
		$arr = array();
		$i = 0;

		// ambil tabungan leave payment di bulan2 sebelomnya, kalo ada
		if(!$rs->EOF){
			while(!$rs->EOF){
				$arr[$i] = array();
				$arr[$i]['nourut'] = $rs->fields['no_urut'];	// no urut ini kepake pada saat nge-save ke person salary, kan ada yang dikurangin
				$arr[$i]['lid'] = $rs->fields['lid'];
				$arr[$i]['sisa'] = $rs->fields['jmlh_hr_sisa'];
				$arr[$i]['total'] = $rs->fields['jmlh_hr_total'];
				$i++;
				$rs->moveNext();
			}
		}

		if($blnini){
			/*
			$bulan = date("n");
			$tahun = date("Y");
			*/
			// tambahin jumlah tabungan untuk bulan ini
			$sql_tabungan_bln_ini = "select distinct(lid) from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and is_overtime='f' order by lid";
			$rs_tabungan = $base->db->Execute($sql_tabungan_bln_ini);
			if(!$rs_tabungan->EOF){
				while(!$rs_tabungan->EOF){
					$arr[$i] = array();
					$arr[$i]['lid'] = $rs_tabungan->fields['lid'];
					$arr[$i]['total'] = $this->get_hari_cuti_per_location($base, $pid, $bulan, $tahun, $rs_tabungan->fields['lid']);
					$arr[$i]['sisa'] = $arr[$i]['total'];	// total & sisa buat bulan ini sama, soalnya belom dipake kan
					$i++;
					$rs_tabungan->moveNext();
				}
			}
		}

		return $arr;
	}/*}}}*/

	// nge-return jumlah tabungan hari cuti yang dimiliki o/ employee ini
	// kalo parameter blnini==false, maka tabungan untuk bulan ini ga diitung
	function get_jmlh_tabungan_hr_cuti($base, $pid, $bulan, $tahun, $blnini=true){/*{{{*/
		$arr = $this->get_tabungan_hari_cuti($base, $pid, $bulan, $tahun, $blnini);
		if(count($arr) > 0){
			$jmlh = 0;
			foreach($arr as $k=>$v){
				$jmlh += $v['sisa'];
			}
			return $jmlh;
		}else{
			return 0;
		}
	}/*}}}*/

	function get_jmlh_bayar_standby($base, $pid, $bulan, $tahun){/*{{{*/
		$basic_salary = $base->dbGetOne("select data from p_person_komponen where pid='$pid' and kopid='2'");

		// hari cuti --> jumlah tabungan hari cuti yang akan dibayarkan bila dia standby pada bulan tertentu
		$hari_cuti = $this->get_hari_cuti_bulan_ini($base, $pid, $bulan, $tahun);
		$hari_standby = $this->get_hr_standby_bln_ini($base, $pid, $bulan, $tahun);

		if($hari_standby > 0){
			$tmp = $hari_standby;	// buat nampung sisa hari cuti yang belom dibayar
			$total = 0;
			$totalrp = 0;
			$arr = $this->get_tabungan_hari_cuti($base, $pid, $bulan, $tahun, true);
			/*
			echo	"<h1>NIH:</h1>";
			die(print_r($arr));
			*/
			foreach($arr as $k=>$v){
				$lid = $v['lid'];
				$dibayar = 0;
				$jumlah = 0;
				// TODO: SAMPE DI SINI
				if($v['sisa'] < $tmp){
					$tmp -= $v['sisa'];
					$dibayar = $v['sisa'];
				}elseif($v['sisa'] >= $tmp){
					$dibayar = $tmp;
					$tmp = 0;
				}
				$jumlah = $this->get_leave_payment_per_location($base, $pid, 0, 0, $basic_salary, $lid, $dibayar);
				$total += $dibayar;
				$totalrp += $jumlah;
				if($tmp == 0){
					break;
				}
			}
			return array('hari'=>$total, 'rupiah'=>$totalrp);
		}else{	// kalo emp ini ga punya tabungan hari cuti & bulan ini ga standby
			return array('hari'=>0, 'rupiah'=>0);
		}
	}/*}}}*/

	function get_jmlh_hr_kerja_bln_ini($base, $pid, $bulan, $tahun){/*{{{*/
		$sql = "select * from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and is_overtime='f'";
		$rs = $base->db->Execute($sql);
		if(!$rs->EOF){
			$jmlh_hari = 0;
			while(!$rs->EOF){
				$jmlh_hari += $rs->fields[4];
				$rs->moveNext();
			}
		}
		return $jmlh_hari;
	}/*}}}*/
	
	function get_lid_kerja_bln_ini($base, $pid, $bulan, $tahun){/*{{{*/
		$sql = "select lid as \"lid\", count(lid) as \"count\" from p_person_timesheet 
			where pid='$pid' and periode='$bulan' and periodetahun='$tahun' and is_overtime='f'
			group by lid
		";
		$rs = $base->db->Execute($sql);
		if($rs->EOF){
			return false;
		}else{
			$retval = array();
			while(!$rs->EOF){
				$lid = $rs->fields['lid'];
				$count = $rs->fields['count'];
				$retval["$lid"] = $count;
				$rs->moveNext();
			}
			return $retval;
		}
	} /*}}}*/

	function get_overtime ($base, $pid, $bulan, $tahun, $base_salary, $fungsi)
	{ /*{{{*/
		if ($fungsi == 1)
		{
			//setup data overtime
			$sql = "SELECT * FROM p_std_value WHERE keyname LIKE 'ot_%'";
			$rsrule = $base->dbquery($sql);
			$rules = array();
			while (!$rsrule->EOF)
			{
				$rules[$rsrule->fields['keyname']] = $rsrule->fields['floatval'];
				$rsrule->moveNext();
			}
			
			$divider_overtime = $base->dbGetOne("select divider from p_setup_overtime"); //ambil dividernya dari database
			$upah_per_jam = ($base_salary / $divider_overtime);

			
			// ambil data JUMLAH OVERTIME dari timesheet bapaw
			$sql_timesheet = "select * from p_person_timesheet where pid='$pid' and periode='$bulan' and periodetahun='$tahun' and is_overtime='t'";
			
			$jumlah_overtime = 0;
			$rs_timesheet = $base->db->Execute($sql_timesheet);
			$jum_ovtime = 0;
			while (! $rs_timesheet->EOF)
			{
				$jam_overtime = $rs_timesheet->fields['jumlah'];
				$jam_overtime_orig = $rs_timesheet->fields['jumlah'];
							
				//$tanggal_timesheet = $rs_timesheet->fields['tanggal'] . "-" . $rs_timesheet->fields['bulan'] . "-" . $rs_timesheet->fields['tahun'];
				//$sql_libur = "select * from p_calendar where tanggal='$tanggal_timesheet'";
				//$rs_libur = $base->db->Execute($sql_libur);
				//echo $rs_libur->Recordcount();					
				
				//if ($rs_libur->RecordCount() > 0)  // berarti tanggal ini libur, maka pake rumus yang ini
				if( $rs_timesheet->fields['otype'] == 'on_holiday')
				{
					//range pertama
					if ($jam_overtime <= $rules['ot_1libur_jam_pertama'])
					{
						$jumlah_overtime = $rules['ot_1libur_pengali_pertama'] * $jam_overtime * $upah_per_jam;
						$jam_overtime = 0;
					}
					else
					{
						$jumlah_overtime = $rules['ot_1libur_pengali_pertama'] * $rules['ot_1libur_jam_pertama'] * $upah_per_jam;
						$jam_overtime -= $rules['ot_1libur_jam_pertama'];						
					}
					
					//range kedua
					if ($jam_overtime <= $rules['ot_2libur_jam_kedua'])
					{
						$jumlah_overtime += $rules['ot_2libur_pengali_kedua'] * $jam_overtime * $upah_per_jam;
						$jam_overtime = 0;
					}
					else
					{
						$jumlah_overtime += $rules['ot_2libur_pengali_kedua'] * $rules['ot_2libur_jam_kedua'] * $upah_per_jam;
						$jam_overtime -= $rules['ot_2libur_jam_kedua'];						
					}
					
					//range seterusnya
					$jumlah_overtime += $rules['ot_3libur_pengali_seterusnya'] * $jam_overtime * $upah_per_jam;
					

				}
				else // berarti tanggal ini tidak libur, maka pake rumus yang ini
				{ 
					//range pertama
					if ($jam_overtime <= $rules['ot_jam_pertama'])
					{
						$jumlah_overtime = $rules['ot_pengali_pertama'] * $jam_overtime * $upah_per_jam;
						$jam_overtime = 0;
					}
					else
					{
						$jumlah_overtime = $rules['ot_pengali_pertama'] * $rules['ot_jam_pertama'] * $upah_per_jam;
						$jam_overtime -= $rules['ot_jam_pertama'];						
					}					
					
					//range seterusnya
					$jumlah_overtime += $rules['ot_pengali_seterusnya'] * $jam_overtime * $upah_per_jam;
											
				}

				$jum_ovtime += $jumlah_overtime;
				
//				echo "jumlah_overtime=$jumlah_overtime jam_overtime=$jam_overtime_orig libur=". $rs_libur->Recordcount() ."<br>";

				$rs_timesheet->MoveNext();
			}
		}
		else
		{
			//return false;
			$jumlah_overtime = 0;
		}

		$jumlah_overtime = $jum_ovtime;
		$jumlah_overtime = $jumlah_overtime==""?"0":$jumlah_overtime;
		return round($jumlah_overtime);	// $jumlah_overtime == total overtime yang dia dapet bulan ini
	}/*}}}*/

	function get_geographical_bonus($base, $pid, $bulan, $tahun, $base_salary){/*{{{*/
		//if($fungsi == 1){
			$sql_geographical= "select * from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and is_overtime='f'";
			$rs_geographical = $base->db->Execute($sql_geographical);
				
			$jumlah_geographical_bonus = 0;

			if(!$rs_geographical->EOF){
				while(!$rs_geographical->EOF){
					$lid = $rs_geographical->fields[5];
					//$curr_jam = $rs_geographical->fields[4];
					$jmlh_hari = $rs_geographical->fields[4];

					$sql_location = "select * from p_location where lid = '$lid'";
					$rs_location = $base->db->Execute($sql_location);
					$location_name = $rs_location->fields[2];
					$location_percentage = $rs_location->fields[3] / 100;
					$jumlah_hari_periode_ini = $this->get_jumlah_hari_bulan_ini($bulan, $tahun);
					
					//$jumlah_tempat_ini = (($location_percentage * $base_salary) * ($curr_jam / $jumlah_hari_periode_ini));
					$jumlah_tempat_ini = (($location_percentage * $base_salary) * ($jmlh_hari / $jumlah_hari_periode_ini));
					/*echo	$jumlah_tempat_ini . "<br>";
					echo	$jumlah_geographical_bonus . "<br>";*/
					$jumlah_geographical_bonus += $jumlah_tempat_ini;

					$rs_geographical->MoveNext();
				}
			}	
		/*}else{
			return false;
		}*/
		//echo	"<h1>geo : " . round($jumlah_geographical_bonus) . "</h1>";
		$jumlah_geographical_bonus = $jumlah_geographical_bonus==""?"0":$jumlah_geographical_bonus;
		return round($jumlah_geographical_bonus);	// $jumlah_geographical_bonus == total geographical bonus untuk bulan ini
	}/*}}}*/
	
	// ngereturn PROSENTASE Pesangon Accrued
	function get_pesangon_accrued($base){/*{{{*/
		$pesangon_accrued = $base->dbGetOne("select prosentase from p_pesangon_accrued");
		$pesangon_accrued = $pesangon_accrued==""?"0":$pesangon_accrued;
		return $pesangon_accrued;
	}/*}}}*/

	function get_jamsostek_company($base, $base_salary){/*{{{*/
		//PREMI JAMSOSTEK == JAMSOSTEK COMPANY
		// jamsostektype => 1 == company; 2 == employee
		$sql_premijamsostek = "select * from p_jamsostek where jamsostektype='1' order by jamsostekid";
		$rs_premijamsostek = $base->db->Execute($sql_premijamsostek);
		$premijamsostek = 0;
		if($rs_premijamsostek->EOF){
		}else{				
			while(!$rs_premijamsostek->EOF){
				$is_componentpph = $rs_premijamsostek->fields['is_componentpph'];
				$tampilkan			 = $rs_premijamsostek->fields['tampilkan'];
				if($tampilkan == 't'){	// yg 't' -> diTAMPILIN di halaman
					$prosentase = $rs_premijamsostek->fields['prosentase'];
					if($is_componentpph == 't'){	// yg 't' -> diIKUTSERTAKAN untuk dihitung ke pajak
						$premijamsostek += ($prosentase * $base_salary) / 100;
						//$final_salary[$rs_premijamsostek->fields['jamsostekid']] = $prosentase;//masukkin data persentase saat ini ke dalem array
					}else{												// yg bukan 't' -> diTAMPILKAN, tapi ENGGA DIHITUNG
						//$final_salary[$rs_premijamsostek->fields['jamsostekid']] = $prosentase;
					}
				}
				$rs_premijamsostek->MoveNext();
			}
		}
		$premijamsostek = $premijamsostek==""?"0":$premijamsostek;
		return round($premijamsostek);
	}/*}}}*/

	// UNTUK MENGGANTI PROSENTASE PENGALI BIAYA JABATAN GANTI DISINI
	function get_biaya_jabatan($total_pendapatan){/*{{{*/
		$biaya_jabatan = ((5 * $total_pendapatan) / 100);
		if($biaya_jabatan > 108000){
			$biaya_jabatan = 108000;
		}
		$biaya_jabatan = $biaya_jabatan==""?"0":$biaya_jabatan;
		return round($biaya_jabatan);
	}/*}}}*/

	// UNTUK MENGGANTI PROSENTASE PENGALI JAMSOSTEK INDIVIDU GANTI DISINI
	function get_jamsostek_individu($base_salary){/*{{{*/
		$jamsostek_individu = ((2 * $base_salary) / 100);
		return round($jamsostek_individu);
	}/*}}}*/

	function get_advance($base, $pid, $bulan, $tahun){/*{{{*/
	$advance = $base->dbGetOne("select jumlah from p_bayar_advance where pid='$pid' and bulan='$bulan' and tahun='$tahun'");
    //aslinya yang diatas diedit sama dodam 07-07-2004//
/* 	$advance = $base->dbGetOne("select sum(jumlah) from p_person_advance where pid='$pid' and periode='$bulan' and
	                            periodetahun='$tahun'" ); */
	$advance = $advance==""?"0":$advance;
		// advance enggak di "round", soalnya, kl employee itu bayarnya kagok kan, jadi tetep bisa ditampilin
		return $advance;
	}/*}}}*/

	function get_ptkp($base, $pid){/*{{{*/
    $sql = "select * from person a,p_person_ptkp b where a.status_id=b.ppid AND a.pid='$pid'";
		$rs = $base->dbquery($sql);
		$ptkp = $rs->fields['jumlah'];
		$ptkp = $ptkp==""?"0":$ptkp;
		return $ptkp;
	}/*}}}*/
	
	function get_default_thr($base, $pid, $tahun){/*{{{*/
		// dapetin tanggal masuk employee ini
		$sql_masa_kerja = "select * from emp where pid='$pid'";
		$rs_masa_kerja = $base->db->Execute($sql_masa_kerja);
		$starting_date = $rs_masa_kerja->fields['date_join'];
		//	echo	"<br>starting date = $starting_date\n";

		$sql_tanggal_bayar = "select * from p_setup_lebaran where tahunlebaran='$tahun'";
		$rs_tanggal_bayar = $base->db->Execute($sql_tanggal_bayar);

		$tgl_lebaran = $rs_tanggal_bayar->fields['tahunlebaran'] . "-" . $rs_tanggal_bayar->fields['bulanlebaran'] . "-" . $rs_tanggal_bayar->fields['tanggallebaran'];

		/*	echo	"<br>tanggal lebaran = $tgl_lebaran";
				echo	"<br>starting date = $starting_date";*/
		//$tmp_lebaran = mktime(0, 0, 0, $rs_tanggal_bayar->fields['bulanlebaran'], $rs_tanggal_bayar->fields['tanggallebaran'], $rs_tanggal_bayar->fields['tahunlebaran']);
		//echo	"starting date = $starting_date";
		//echo	"<Br>lebaran = $tgl_lebaran";
		if($starting_date >= $tgl_lebaran){	// starting_date lebih gede, maka employee ini ga dapet thr
			//echo	"<br>starting date lebih gede";
			$gaji_bln_ini = "eweuh";
		}elseif($starting_date <= $tgl_lebaran){	// starting date lebih kecil, maka employee ini dapet thr, maka, itung menurut aturannya
			/*$bulan_bayar = intval($rs_tanggal_bayar->fields['bulanlebaran']);
				$tahun_bayar = intval($rs_tanggal_bayar->fields['tahunlebaran']);
				$tanggal_bayar = intval($rs_tanggal_bayar->fields['tanggallebaran']);
			 */
			$bulan_lebaran = $rs_tanggal_bayar->fields['bulanlebaran'];
			$tahun_lebaran = $rs_tanggal_bayar->fields['tahunlebaran'];
			$tanggal_lebaran = $rs_tanggal_bayar->fields['tanggallebaran'];

			$bulan_masuk = intval(strftime("%m", strtotime($starting_date)));
			//echo	"<br>bulan masuk = $bulan_masuk\n";
			$tahun_masuk = intval(strftime("%Y", strtotime($starting_date)));
			//echo	"<br>tahun masuk = $tahun_masuk\n";
			$tanggal_masuk = intval(strftime("%d", strtotime($starting_date)));
			//echo	"<br>tanggal masuk = $tanggal_masuk\n";

			$date_lebaran = $bulan_lebaran."/".$tanggal_lebaran."/".$tahun_lebaran;
			$date_join = $bulan_masuk."/".$tanggal_masuk."/".$tahun_masuk;

			$awal = strtotime($date_join);
			$akhir = strtotime($date_lebaran);
			$tenggat = $akhir - $awal;
			$arr = getdate($tenggat);
			$hari = $arr["yday"];
			$tahun = $arr["year"] - 1970;
			$beda_hari = $hari + (365 * $tahun);
			//echo	"<br>beda hari = $beda_hari\n";

			//$tahun_kerja = (strftime("%Y", strtotime($tahun_bayar."-".$bulan_bayar."-1")-strtotime($tahun_masuk."-".$bulan_masuk."-1"))-1970);
			//$bulan_kerja = (strftime("%m", strtotime($tahun_bayar."-".$bulan_bayar."-1")-strtotime($tahun_masuk."-".$bulan_masuk."-1")));

			//$total_bulan_kerja = $bulan_kerja + ($tahun_kerja * 12);

			$gaji_dia = $base->dbGetOne("select data from p_person_komponen where pid='$pid' and kopid='2'");
			//echo	"<h1>total bulan kerja = $total_bulan_kerja, tahun_kerja=$tahun_kerja, bulan_kerja=$bulan_kerja </h1>";
			//if($total_bulan_kerja >= 12){	// udah kerja 1 tahun / lebih (Fungsi A)
			if($beda_hari >= 30 * 12){	// udah kerja 1 tahun / lebih (Fungsi A)
				$gaji_bln_ini = $gaji_dia;
			}elseif($beda_hari < (30*12) && $beda_hari > 30){	// baru kerja di bawah 1 tahun (Fungsi B)
				//$gaji_bln_ini = ((12 - ($bulan_kerja - 1))/12) * $gaji_dia;
				$total_bulan_kerja = $beda_hari / 30;
				//echo	"<br>total bulan kerja = $total_bulan_kerja\n";
				$gaji_bln_ini = round(($total_bulan_kerja/12) * $gaji_dia);
			}elseif($beda_hari <= 30){	// lebaran udah terjadi, tapi dia baru masuk
				//$gaji_bln_ini = 0;
				$gaji_bln_ini = "eweuh";
			}
		}

		return $gaji_bln_ini;
		}/*}}}*/
	// parameter $base_salary digunakan, pada saat mau ngitung thr accrued, tapi
	// base salary nya beda dari base salary yg sebenernya
	// parameter ini digunakan pada saat kita mau ngitung thr accrued berdasarkan nilai thrnya
	function get_thr_accrued($base, $pid, $bulan, $tahun, $base_salary=""){/*{{{*/
		// check dulu, apakah thr udah pernah dibayarin ato belom
		$sql_thr = "select * from p_person_salary where pid='$pid' and thr!='0' and tahun='$tahun'";
		$rs_thr = $base->db->Execute($sql_thr);
		if($rs_thr->RecordCount()>0){	// thr udah dibayar
			// cari dulu pembaginya, bulan berapa mulai gajian di tahun ini
			//$bulan_mulai = $base->dbGetOne("select min(bulan) from p_person_salary where pid='$pid' and bulan<$bulan and tahun='$tahun'");
			//$pembagi = 12 - ($bulan_mulai - 1);	// pembagi berlaku sebagai jumlah bulan employee ini bekerja di tahun ini
			// kalo thr udah pernah dibayarin, maka base salary untuk thr accrued adalah jumlah thr yang dibayarkan
			//$z = $rs_thr->fields['thr'];
			// kalo thr udah pernah dibayarin, maka accrued untuk bulan2 berikutnya adalah = thr accrued pd bln thr dibayarkan
			$thr_accrued = $rs_thr->fields['thraccrued'];
		}else{	// thr belom dibayar		
			if($base_salary == ""){
				//echo	"1<br>";
			/*
				$basic_salary = $base->dbGetOne("select data from p_person_komponen where pid='$pid' and kopid='2'");
				$fungsi_base_salary = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='1'");
				$base_salary = $this->get_base_salary($base, $pid, $bulan, $tahun, $basic_salary, $fungsi_base_salary);
			*/
				$base_salary_tmp = $this->get_default_thr($base, $pid, $tahun);
				//echo	"base_salary_tmp = $base_salary_tmp<br>";
				$pph_atas_bonus = $this->get_pph_atas_bonus($base, $pid, $bulan, $tahun, $base_salary_tmp);
				//echo	"pph_atas_bonus = $pph_atas_bonus<br>";
				$base_salary = $base_salary_tmp + $pph_atas_bonus;
				//echo	"base_salary = $base_salary<br>";
				//die("base salary=$base_salary_lama, pph_atas_bonus=$pph_atas_bonus, basesalary baru = $base_salary");
				//die("pph atas bonusd = " . $this->get_pph_atas_bonus($base, $pid, $bulan, $tahun, $def_thr));
				// ambil dulu masa kerjanya sampe thr akan berapa lama
				$bulanlebaran = $base->dbGetOne("select bulanlebaran from p_setup_lebaran where tahunlebaran='$tahun'");
				$masa_kerja = $this->get_total_bulan_kerja_emp($base, $pid, $bulanlebaran, $tahun);	// masa kerja dia sampe lebaran nanti
				if($masa_kerja < 12){	// jika masa kerjanya(masuk sampe lebaran) dibawah 1 tahun, maka base salary utk thr accruednya tergantung masa kerjanya
					$base_salary = ($base_salary * ($masa_kerja / 12));
				}else{	// jikalau sudah setahun atau lebih, base salary nya = 1x base salary
					$base_salary = $base_salary;
				}
			} else {
				//echo	"2";
				$pph_atas_bonus = $this->get_pph_atas_bonus($base, $pid, $bulan, $tahun, $base_salary);
				//die("base salary=$base_salary, pph_atas_bonus=$pph_asdf, basesalary baru = $base_salary_xx");
				$base_salary = $base_salary + $pph_atas_bonus;
				//die("pph atas bonusd = " . $this->get_pph_atas_bonus($base, $pid, $bulan, $tahun, $def_thr));
				// ambil dulu masa kerjanya sampe thr akan berapa lama
				$bulanlebaran = $base->dbGetOne("select bulanlebaran from p_setup_lebaran where tahunlebaran='$tahun'");
				$masa_kerja = $this->get_total_bulan_kerja_emp($base, $pid, $bulanlebaran, $tahun);	// masa kerja dia sampe lebaran nanti
				if($masa_kerja < 12){	// jika masa kerjanya(masuk sampe lebaran) dibawah 1 tahun, maka base salary utk thr accruednya tergantung masa kerjanya
					$base_salary = ($base_salary * ($masa_kerja / 12));
				}else{	// jikalau sudah setahun atau lebih, base salary nya = 1x base salary
					$base_salary = $base_salary;
				}
			}
			
			if($bulan == 1){	// bulan satu
				$thr_accrued = round($base_salary / 12);
			}else{		// bukan bulan 1, cek dulu, apakah bulan sebelomnya udah ada salary ato belom
				$sql_check = "select * from p_person_salary where bulan < $bulan and tahun='$tahun' and pid='$pid'";
				$rs_check = $base->db->Execute($sql_check);
				if($rs_check->RecordCount() > 0){	// berarti udah pernah dibayarin di bulan sebelomnya
					// check dulu, apakah BASE SALARYnya sama ato beda pada bulan sebelumnya
						$basic_salary = $base->dbGetOne("select data from p_person_komponen where pid='$pid' and kopid='2'");
						$fungsi_base_salary = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='1'");
						$base_salary_saat_ini = $this->get_base_salary($base, $pid, $bulan, $tahun, $basic_salary, $fungsi_base_salary);

						$base_salary_sebelumnya = $base->dbGetOne("select basesalary from p_person_salary where pid='$pid' and bulan='".($bulan-1)."' and tahun='$tahun'");
					if($base_salary_sebelumnya == $base_salary_saat_ini){	// kalo sama, maka thr accruednya juga sama
						$thr_accrued = $base->dbGetOne("select thraccrued from p_person_salary where pid='$pid' and bulan='".($bulan-1)."' and tahun='$tahun'");
					}else{	// kalo beda, maka hitungnya beda
						// cari dulu pembaginya, bulan berapa mulai gajian di tahun ini
						$bulan_mulai = $base->dbGetOne("select min(bulan) from p_person_salary where pid='$pid' and bulan<$bulan and tahun='$tahun'");
						//$pembagi = 12 - ($bulan_mulai - 1);	// pembagi berlaku sebagai jumlah bulan employee ini bekerja di tahun ini
						$jumlah_thr_accrued_sebelumnya = $base->dbGetOne("select sum(cast(thraccrued as int)) from p_person_salary where pid='$pid' and bulan<$bulan and tahun='$tahun'");
						$thr_accrued = round(($base_salary - $jumlah_thr_accrued_sebelumnya) / (12 - ($bulan - 1)));
					}
				}else{														// berarti bulan ini adalah pertama kalinya thr dibayarin
					// hitung pembaginya
					$pembagi = 12 - ($bulan - 1);
					$thr_accrued = round($base_salary  / $pembagi);
				}
			}
		}
		return round($thr_accrued);
	}/*}}}*/
	
	/*	FUNGSI INI BAKAL NGEHASILIN KOMPONEN2 GAJI DAN PPH21, SERTA BERFUNGSI UNTUK MENGELIMINASI KOMPONEN2 YANG BUKAN MENJADI
	 *	HAK EMPLOYE YANG BERSANGKUTAN
	 */
	function get_salary_komponen($base, $pid, $bulan, $tahun){/*{{{*za/
		// pertama2 ambil dulu dari person komponen, employee ini mempunyai komponen apa ajah, dan fungsi apa aja
		// jika komponen tidak ada, maka berarti komponen ini tidak di masukkan untuk employee ini
		
		/***************************** FAKTOR PENAMBAH *******************************/
		$salary_total = array();
		// INGAT! BASIC_SALARY != BASE_SALARY
		// $basic_salary, kopid='2'
		$basic_salary = $base->dbGetOne("select data from p_person_komponen where pid='$pid' and kopid='2'");
		$basic_salary==""?"0":$basic_salary;
		$salary_total['basic_salary'] = $basic_salary;

		// $base_salary, kopid='1'
		// BASE SALARY => adalah basic_salary yang sudah dipengaruhin oleh faktor2 fungsi, mis: leave payment
		$fungsi_base_salary = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='1'");
		if($fungsi_base_salary == ""){// pid ini ga dapet komponennya, maka ga usah dicari
			$base_salary = 0;
		}else{
			$base_salary = $this->get_base_salary($base, $pid, $bulan, $tahun, $basic_salary, $fungsi_base_salary);
		}
		$salary_total['base_salary'] = $base_salary;
		
		// $leave_payment, kopid='9'
		$fungsi_leave_payment = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='9'");
		if($fungsi_leave_payment == ""){
			$leave_payment = 0;
			$leave_payment_yg_dibayar = 0;
		}else{
			$leave_payment = $this->get_leave_payment($base, $pid, $bulan, $tahun, $basic_salary, $fungsi_leave_payment);
			if($fungsi_leave_payment == 2){	// kalo fungsi == 2, maka leave payment yang dibayarin hanya sebesar jumlah hari dis standby saja
				$tmp_lp = $this->get_jmlh_bayar_standby($base, $pid, $bulan, $tahun);
				$leave_payment_yg_dibayar = $tmp_lp['rupiah'];
			}else{
				$leave_payment_yg_dibayar = $leave_payment;
			}
		}
		$salary_total['leave_payment_yg_dibayar'] = $leave_payment_yg_dibayar;
		$salary_total['leave_payment'] = $leave_payment;

		// $overtime, kopid = '8'
		$fungsi_overtime = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='8'");
		//echo	"fungsi = $fungsi_overtime";
		if($fungsi_overtime == ""){
			$overtime = 0;
		}else{
			$overtime = $this->get_overtime($base, $pid, $bulan, $tahun, $base_salary, $fungsi_overtime);
		}
		$salary_total['overtime'] = $overtime;
		
		// $geographical_bonus, kopid = '6'
		$fungsi_geographical = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='6'");
		if($fungsi_geographical == ""){
			$geographical_bonus = 0;
		}else{
			//$geographical_bonus = $this->get_geographical_bonus($base, $pid, $bulan, $tahun, $base_salary, $fungsi_geographical);
			//$geographical_bonus = $this->get_geographical_bonus($base, $pid, $bulan, $tahun, $base_salary);
			$geographical_bonus = $this->get_geographical_bonus($base, $pid, $bulan, $tahun, $basic_salary);
		}
		$salary_total['geographical_bonus'] = $geographical_bonus;

		// $pesangon, kopid = '5'
		// PESANGON ACCRUED BERGANTUNG PADA PESANGON, KALO PID INI DAPET PESANGON, MAKA ACCRUEDNYA JUGA ADA, 
		// $pesangon_accrued -> RETURN VALUES DLM BENTUK PERSEN
		// pesangon, di "nol"-in, soalnya engga tergantung tiap bulan, tapi ntar ada triggernya tersendiri
		$fungsi_pesangon = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='5'");
		if($fungsi_pesangon == ""){
			$pesangon_accrued = 0;
			$pesangon = 0;
		}else{
			$pesangon_accrued = $this->get_pesangon_accrued($base);
			$pesangon = 0;
		}
		$salary_total['pesangon'] = 0;
		$salary_total['pesangon_accrued'] = $pesangon_accrued;

		// $thr, kopid = '3'
		// THR ACCRUED BERGANTUNG PADA THR, KALO PERSON INI DAPET THR, MAKA ACCRUEDNYA JUGA ADA, 
		// $thr_accrued -> .... encan
		$fungsi_thr = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='3'");
		if($fungsi_thr == ""){
			$thr_accrued = 0;
			$thr = 0;
		}else{
			// FUNGSI THR ACCRUED BELOM ADA, NTAR TAMBAHIN FUNGSINYA, TERUS ASSIGN KE SINI
			//$thr_accrued = $this->get_thr_accrued();
			$thr = 0;
			$thr_accrued = $this->get_thr_accrued($base, $pid, $bulan, $tahun);
		}
		$salary_total['thr'] = 0;
		$salary_total['thr_accrued'] = $thr_accrued;

		// $jamsostek_company, kopid = '10'
		$fungsi_jamsostek_company = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='10'");
		if($fungsi_jamsostek_company == ""){
			$jamsostek_company = 0;
		}else{
			$jamsostek_company = $this->get_jamsostek_company($base, $base_salary);
		}
		$salary_total['jamsostek_company'] = $jamsostek_company;

		/***************** TOTAL PENAMBAH *********************/
		$total_penambah = $base_salary + $overtime + $geographical_bonus + /*$leave_payment +*/ $jamsostek_company;
		/*if($fungsi_base_salary != 3){	// kl base salary pake fungsi ke 3, maka leave payment tidak dijumlahkan ke salary total
			$total_penambah += $leave_payment;
		}*/
		//if($fungsi_leave_payment == '1'){	// kl pake fungsi 1, maka leave payment langsung dibayarkan pada bulan yg bersangkutan
			$total_penambah += $leave_payment_yg_dibayar;
		/* leave paymentnya udah berisi aturan tentang standby ato engga
		}else{	// kl pake fungsi yang kedua, maka check dulu, apakah bulan ini dia standby ato kerja
			if($salary_total['geographical_bonus'] > 0){	// kalo dia kerja, maka tabungan leave payment engga dibayarkan
				$tabungan_leavepayment = 0;
			}else{																				// kalo dia standby, maka tabungan leave paymentnya dibayarkan bulan ini
				$tabungan_leavepayment = round($base->dbGetOne("select leavepayment from p_leavepayment_tmp where pid='$pid'"));
			}
			// jumlahin total penambah dengan tabungan ini;
			$total_penambah += $tabungan_leavepayment;
		}
		*/
		$salary_total['tabungan_leavepayment'] = $tabungan_leavepayment;
		$salary_total['total_penambah'] = $total_penambah;

		
		/************************ FAKTOR PENGURANG *******************************/
		
		// $biaya_jabatan, kopid = '11'
		$fungsi_biaya_jabatan = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='11'");
		if($fungsi_biaya_jabatan == ""){
			$biaya_jabatan = 0;
		}else{
			$biaya_jabatan = $this->get_biaya_jabatan($total_penambah);
		}
		$salary_total['biaya_jabatan'] = $biaya_jabatan;

		// $jamsostek_individu, kopid = '4'
		$fungsi_jamsostek_individu = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='4'");
		if($fungsi_jamsostek_individu == ""){
			$jamsostek_individu = 0;
		}else{
			$jamsostek_individu = $this->get_jamsostek_individu($base_salary);
		}
		$salary_total['jamsostek_individu'] = $jamsostek_individu;

		// $advance, ga punya kopid, tapi tiap employee bisa punya, jadi langsung check ajah
		$advance = $this->get_advance($base, $pid, $bulan, $tahun);
		$salary_total['advance'] = $advance;

		/*************** total pengurang *********************/
		$total_pengurang = $biaya_jabatan + $jamsostek_individu;
		$salary_total['total_pengurang'] = $total_pengurang;

		
		/*************** komponen pajak **********************/
		$ptkp = $this->get_ptkp($base, $pid);
		$salary_total['ptkp'] = $ptkp;

		
		return $salary_total;

	}/*}}}*/

	// buat ngedapetin pph21 setahun
	function get_pph21_setahun($base, $pkp){/*{{{*/
		//PPH21 TARIF
		$sql_pph21 = "select * from p_pph21_tarif order by min_num";
		$rs_pph21 = $base->db->Execute($sql_pph21);
		$counter = 0;
		$prosentase = array();
		while(!$rs_pph21->EOF){
			$max[$counter] = $rs_pph21->fields[2];
			$min[$counter] = $rs_pph21->fields[1];
			$prosentase[$counter] = $rs_pph21->fields[3];
			if(substr($min[$counter], -1)=='1'){	// genapkan angkanya
				$min[$counter]--;
			}
			$counter++;
			$rs_pph21->MoveNext();
		}

		for($i = 0; $i <= $counter; $i++){
			if($pkp < $max[$i]){
				$pph21_1 = $pph21_1 + ((($pkp - $min[$i]) * ($prosentase[$i] / 100)));
				break;
			}else{
				//$pph21nya = $i;
				if($i < $counter-1){
					$pph21_1 += (($max[$i] - $min[$i]) * ($prosentase[$i] / 100));
					//$tmp = (($max[$i] - $min[$i]) * ($prosentase[$i] / 100));
				}
			}
		}
		$pph21_1 = $pph21_1==""?"0":$pph21_1;
		return round($pph21_1);
	}/*}}}*/

	// buat ngedapetin pph21 ditanggung, return value sudah merupakan hasil syarat pemerintah
	function get_pph21_ditanggung($base, $totalpendapatan2, $jamsostek_individu, $ptkp, $pid=''){/*{{{*/
		if($totalpendapatan2 < 1000000){
			$pph21_ditanggung = round($pph21_sebulan);
			//PPH21 ditanggung nya engak ada karena pph21nya tidak ada dalam artian 
			// tidak kena pajak kalo penghasilan kurang dari sejuta
		}elseif(($totalpendapatan2 > 1000000) && ($totalpendapatan2 < 2000000)){
			$penghasilan_ditanggung_pemerintah = $base->dbGetOne("select * from p_setup_penghasilan_ditanggung");
			$fungsi_biaya_jabatan = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='11'");
    if($fungsi_biaya_jabatan == ""){
      $biaya_jabatan_pengurang = 0;
     }else{
			$biaya_jabatan_pengurang = (5 * $penghasilan_ditanggung_pemerintah) / 100;
        }
			$tmp = $penghasilan_ditanggung_pemerintah - ($biaya_jabatan_pengurang + $jamsostek_individu);

			$ptkp_sebulan = round($ptkp / 12);
			
			$pph21_ditanggung = round(5 * ($tmp - $ptkp_sebulan) / 100);
			
		}elseif($totalpendapatan2 > 2000000){
			$pph21_ditanggung = 0;
		}
		$pph21_ditanggung = $pph21_ditanggung==""?"0":$pph21_ditanggung;
		return round($pph21_ditanggung);
	}/*}}}*/
	
	function get_salary_total($base, $pid, $bulan, $tahun, $_thrnya=""){/*{{{*/
		$arr = array();
		$arr = $this->get_salary_komponen($base, $pid, $bulan, $tahun);

		$total_sebulan1 = $arr['total_penambah'] - $arr['total_pengurang'];
		$arr['total_sebulan1'] = $total_sebulan1;

		$total_setahun1 = 12 * $total_sebulan1;
		$arr['total_setahun1'] = $total_setahun1;

		$tunjangan_pajak = 0;

		// check, apabila total sebulan dibawah 1jt, maka emp ini tidak dapat pph21
		if($total_sebulan1 < 1000000) {
			$tunjangan_pajak = 0;
			$pph21_ditanggung = 0;
			$pph21_terutang = 0;
			$pkp1 = 0;
			$total_sebulan2 = $total_sebulan1;
			$total_setahun2 = $total_setahun1;
			$total_pengurang2 = $total_pengurang1;
			$total_pendapatan2 = $arr['total_penambah'];
		} else {
			$pkp1 = $total_setahun1 - $arr['ptkp'];

			while(true){
				$total_pendapatan2 = $arr['total_penambah'] + $tunjangan_pajak;
				$fungsi_biaya_jabatan = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='11'");
				if($fungsi_biaya_jabatan == ""){
					$biaya_jabatan2 = 0;
				}else{
					$biaya_jabatan2 = $this->get_biaya_jabatan($total_pendapatan2);
				}
				$total_pengurang2 = $biaya_jabatan2 + $arr['jamsostek_individu'];

				$total_sebulan2 = $total_pendapatan2 - $total_pengurang2;
				$total_setahun2 = $total_sebulan2 * 12;

				$pkp2 = $total_setahun2 - $arr['ptkp'];

				$pph21_setahun = $this->get_pph21_setahun($base, $pkp2);
				$pph21_sebulan = round($pph21_setahun / 12);
				if($pph21_sebulan == $tunjangan_pajak){
					break;
				}else{
					$tunjangan_pajak = $pph21_sebulan;
				}
			}

			$pph21_ditanggung = $this->get_pph21_ditanggung($base, $total_pendapatan2, $arr['jamsostek_individu'], $arr['ptkp'], $pid);
			$pph21_terutang = round($pph21_sebulan - $pph21_ditanggung);
		}

		$arr['pkp1'] = $pkp1;
		$arr['pph21_terutang'] = $pph21_terutang;
		$arr['pph21_ditanggung'] = $pph21_ditanggung;

		//$total_gaji = ($arr['base_salary'] + $arr['leave_payment'] + $arr['thr'] + $arr['geographical_bonus'] + $arr['tunjangan_pajak'] + $arr['pesangon']) -  ($arr['jamsostek_individu'] + $arr['pph21_terutang']);

		// 26-07-2004, total gaji ditambahin sama overtime
		$total_gaji = 
			(
			 $arr['base_salary'] + $arr['leave_payment_yg_dibayar'] + 
			 $arr['thr'] + $arr['overtime'] + $arr['geographical_bonus'] + 
			 $arr['tunjangan_pajak'] + $arr['pesangon']
			) 
			- 
			(
			 $arr['jamsostek_individu'] + $arr['pph21_terutang']
			);

		$total_gaji = round($total_gaji);

		//die("get_salary_total, leave payment = " . $arr['leave_payment']);

		$arr['total_gaji']				= $total_gaji;
		$arr['pph21_terutang']		= $pph21_terutang;
		$arr['pph21_ditanggung']	= $pph21_ditanggung;
		$arr['tunjangan_pajak']		= $tunjangan_pajak;
		$arr['pph21_setahun']			= $pph21_setahun;
		$arr['pph21_sebulan']			= $pph21_sebulan;
		$arr['total_pendapatan2']	= $total_pendapatan2;
		$arr['biaya_jabatan2']		= $biaya_jabatan2;
		$arr['total_pengurang2']	= $total_pengurang2;
		$arr['total_sebulan2']		= $total_sebulan2;
		$arr['total_setahun2']		= $total_setahun2;
		$arr['pkp2']							= $pkp2;
		
		return $arr;
	}/*}}}*/

	// param $bulan & $tahun	==> bulan dan tahun pada saat thr dibayarkan (tombolnya dipencet)

	// param $jmlh_thr				==> jumlah thr utk tahun ini yang dibayarkan untuk employee $pid
	function get_pph_atas_bonus($base, $pid, $bulan, $tahun, $jmlh_thr){/*{{{*/
		// check dulu, apakah bulan ini sudah dibayarkan atau belom gajinya
		// pokoknya, data pph21 diambil dari data di p_person_salary yang terdekat, 
		// entah itu bulan ini, ato bulan sebelomnya
		//echo	"pid = $pid, bulan=$bulan, tahn=$tahun<br>";
		$sql = "select * from p_person_salary where pid='$pid'";
		$bulanini = $base->dbGetOne("select pid from p_person_salary where pid='$pid' and bulan='$bulan' and tahun='$tahun'");
		if(!$bulanini){	// kalo yang bulan ini ga ada, maka ambil dari bulan sebelomnya
			$tmp_bln = $bulan - 1;
			$tmp_thn = $tahun;
			if($tmp_bln < 1){
				$tmp_bln = 12;
				$tmp_thn = $tahun - 1;
			}
			$sql .= " and bulan='$tmp_bln' and tahun='$tmp_thn'";
		}else{				// kalo bulan ini udah ada, maka ambil data dari bulan ini ajah
			$sql .= " and bulan='$bulan' and tahun='$tahun'";
		}
		$rs = $base->db->Execute($sql);

		$basesalary = $rs->fields['basesalary'];
		// jika base salarynya kosong, maka ambil base salary dari basic salary
		if($basesalary == '') {
			$basic_salary = $base->dbGetOne("select data from p_person_komponen where pid='$pid' and kopid='2'");
			$fungsi_base_salary = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='1'");
			$basesalary = $this->get_base_salary($base, $pid, $bulan, $tahun, $basic_salary, $fungsi_base_salary);
			//echo "base_salary dlm if = $basesalary<br>";
		}
		$basesalary = $basesalary;
		$overtime = 0;
		//$overtime = 12 * $rs->fields['overtime'];	// ini overtime, kalo diikutsertain, maka di uncomment ajah
		$lebaranbonus = $jmlh_thr;
		$pesangon = 0;
		$geographical_bonus = 0;
		$premi_jamsostek = $rs->fields['jamsostekcompany'];

		if($premi_jamsostek == '') {
			$premi_jamsostek = $this->get_jamsostek_company($base, $basesalary);//(2.04 * $basesalary) / 100;
		}


		$leavepayment = 0;
		$tunjangan_pajak = 0;

		$jamsostek = $this->get_jamsostek_individu($basesalary);//(2 * $basesalary) / 100;
		 
		//echo	"premi jamsostek = $premi_jamsostek<br>premi jamsostek setahun = " . (12 * $premi_jamsostek) . "<br>";
		
		$totalpendapatan1_plusthr =
			(($basesalary + $leavepayment + $overtime + $pesangon + $geographical_bonus + $premi_jamsostek) * 12)
			+ $lebaranbonus;

		$totalpendapatan1_tanpathr = $basesalary + $leavepayment + $overtime + $pesangon + $geographical_bonus + $premi_jamsostek;

		$tunjanganpajak_plusthr = $this->getTunjanganPajakSetahun($base, $pid, $totalpendapatan1_plusthr, $jamsostek * 12);
		$tunjanganpajak_tanpathr = $this->getTunjanganPajakSebulan($base, $pid, $totalpendapatan1_tanpathr, $jamsostek);

		$totalpendapatan2_plusthr = 
			(($basesalary + $leavepayment + $overtime + $pesangon + $geographical_bonus + $premi_jamsostek) * 12)
			+ $lebaranbonus + $tunjanganpajak_plusthr;

		$totalpendapatan2_tanpathr = 
			($basesalary + $leavepayment + $overtime + $pesangon + $geographical_bonus + $premi_jamsostek)
			 + $tunjanganpajak_tanpathr;
		
		//echo	"totalpendapatan2_plusthr = $totalpendapatan2_plusthr<br>";
		//echo	"totalpendapatan2_tanpathr = $totalpendapatan2_tanpathr<br><Br>";

		$biayajabatan_plusthr = 12 * $this->get_biaya_jabatan($totalpendapatan2_plusthr);
		$biayajabatan_tanpathr = $this->get_biaya_jabatan($totalpendapatan2_tanpathr);

		//echo	"biayajabatan_plusthr = $biayajabatan_plusthr<br>";
		//echo	"biayajabatan_tanpathr = $biayajabatan_tanpathr<br><br>";

		$totalpengurang_plusthr = $biayajabatan_plusthr + ($jamsostek * 12);
		$totalpengurang_tanpathr = $biayajabatan_tanpathr + $jamsostek;

		//echo	"totalpengurang_plusthr = $totalpengurang_plusthr<br>";
		//echo	"totalpengurang_tanpathr = $totalpengurang_tanpathr<br><br>";

		$total_plusthr = $totalpendapatan2_plusthr - $totalpengurang_plusthr;
		$totalsebulan_tanpathr = $totalpendapatan2_tanpathr - $totalpengurang_tanpathr;
		//echo	"<b>totalsebulan_tanpathr = $totalsebulan_tanpathr<br></b>";
		$total_tanpathr = 12 * $totalsebulan_tanpathr;

		//echo	"total_plusthr = $total_plusthr<br>";
		//echo	"total_tanpathr = $total_tanpathr<br><br>";

		$ptkp = $rs->fields['ptkp'];
		if($ptkp == '') {
			$ptkp = $this->get_ptkp($base, $pid);
		}
		//echo	"ptkp = $ptkp<br><br>";
		
		$pkp_plusthr = $total_plusthr - $ptkp;
		$pkp_tanpathr = $total_tanpathr - $ptkp;

		//echo	"pkp_plusthr = $pkp_plusthr<br>";
		//echo	"pkp_tanpathr = $pkp_tanpathr<br><br>";
		
		$pph21setahun_plusthr = $this->get_pph21_setahun($base, $pkp_plusthr);
		$pph21setahun_tanpathr = $this->get_pph21_setahun($base, $pkp_tanpathr);

		//echo	"pph21setahun_plusthr = $pph21setahun_plusthr<br>";
		//echo	"pph21setahun_tanpathr = $pph21setahun_tanpathr<br><br>";

		$pph21sebulan_plusthr = round($pph21setahun_plusthr / 12);
		$pph21sebulan_tanpathr = round($pph21setahun_tanpathr / 12);

		//echo	"pph21sebulan_plusthr = $pph21sebulan_plusthr<br>";
		//echo	"pph21sebulan_tanpathr = $pph21sebulan_tanpathr<br><br>";

		$pph_atas_bonus = round($pph21sebulan_plusthr - $pph21sebulan_tanpathr);

		//die("pph_atas_bonus = $pph_atas_bonus<br>");

		return round($pph_atas_bonus);
		
	}/*}}}*/

	function getTunjanganPajakSebulan($base, $pid, $totalpendapatan1, $jamsostek){/*{{{*/
		//$fungsi_biaya_jabatan = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='11'");
		$ptkp = $this->get_ptkp($base, $pid);
		$tunjangan_pajak = 0;

		$fungsi_biaya_jabatan = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='11'");

		while(true){
			$totalpendapatan2 = $totalpendapatan1 + $tunjangan_pajak;

			if($fungsi_biaya_jabatan == ""){
				$biaya_jabatan = 0;
			}else{
				$biaya_jabatan = $this->get_biaya_jabatan($totalpendapatan2);
			}

			$total_pengurang = $biaya_jabatan + $jamsostek;

			$total_setahun = (12 * ($totalpendapatan2 - $total_pengurang));
			$pkp = $total_setahun - $ptkp;
			$pph21_setahun = $this->get_pph21_setahun($base, $pkp);
			$pph21_setahun = $pph21_setahun / 12;

			if($pph21_setahun == $tunjangan_pajak){
				break;
			}else{
				$tunjangan_pajak = $pph21_setahun;
			}
		}
		return round($tunjangan_pajak);
	}/*}}}*/
	
	function getTunjanganPajakSetahun($base, $pid, $totalpendapatan1, $jamsostek){/*{{{*/
		//$fungsi_biaya_jabatan = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='11'");
		$ptkp = $this->get_ptkp($base, $pid);
		$tunjangan_pajak = 0;

		$fungsi_biaya_jabatan = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='11'");

		while(true){
			$totalpendapatan2 = $totalpendapatan1 + $tunjangan_pajak;

			if($fungsi_biaya_jabatan == ""){
				$biaya_jabatan = 0;
			}else{
				$biaya_jabatan = 12 * $this->get_biaya_jabatan($totalpendapatan2);
			}

			$total_pengurang = $biaya_jabatan + $jamsostek;

			$total_setahun = $totalpendapatan2 - $total_pengurang;
			$pkp = $total_setahun - $ptkp;
			$pph21_setahun = $this->get_pph21_setahun($base, $pkp);
			$pph21_setahun = $pph21_setahun;

			if($pph21_setahun == $tunjangan_pajak){
				break;
			}else{
				$tunjangan_pajak = $pph21_setahun;
			}
		}
		return round($tunjangan_pajak);
	}/*}}}*/

	function uhuk($opt){/*{{{*/
		if($opt==1){
			return "disatu";
		}else{
			//echo	"didieu";
			return $this->uhuk(1);
		}
	}/*}}}*/
	

}
?>
