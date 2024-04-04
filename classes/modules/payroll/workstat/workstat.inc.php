<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class workstat extends Payroll {
	var $tpl = "";
	var $modname = "workstat";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function workstat(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("workstat: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("workstat: no submenu '$submenu' function");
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
		else return $this->sub_list_workstat_person($base);
	}/*}}}*/

	/*	function sub_list_timesheet_person
	*		buat nampilin list timesheet person
	*/
	function sub_list_workstat_person($base){/*{{{*/
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$did = $this->get_var("prevdid");
		$etid = $this->get_var("prevetid");
//		$etid = 1;
		$lid = $this->get_var("prevlid");
		$wh = $this->get_var("wh");
		$ot = $this->get_var("ot");
		
		$tpl = $base->_get_tpl("payroll_workstat.html");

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
			
			'VBULAN'	=> $bulan,
			'VTAHUN'	=> $tahun,				
			
			'HALAMANMANA'					=> $base->getLang('empl')
		));
//==========================================================================================		
//di bwh ini adalah sql untuk menampilkan person yg kopidnya 9(leavepayment)
		if($counter == 0){
			$sql_o = "select pid from person_komponen where kopid='9'";
			$sql = "select pid, name_real from person where pid IN (" . $sql_o . ") order by pid ";
		}else if($counter > 0){
			$sql_o = "select pid from person_komponen where pid IN (" . $sql_emp . ") and kopid='9'";
			$sql = "select pid, name_real from person where pid IN (" . $sql_o . ") order by pid";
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
$tpl->assign('COUNTER', $counter);
//==========================================================================================		
		$tgl_akhir_bln = strftime("%d", mktime(0, 0, 0, ($bulan + 1), 0, $tahun));
				$thismonth = strftime("%B",mktime(0,0,0,$bulan, $bulan, $tahun));

/*  		$last_bulan= strftime("%m",mktime (0,0,0,($bulan-1), $bulan, $tahun));
		$lastmonth = strftime("%B",mktime (0,0,0,$bulan-1, $bulan, $tahun));
		$sisa_hari = $tgl_akhir_bln - 15;
 */ 		
		$tpl->defineDynamicBlock('row');
		$tpl->assign('BLN', "<td colspan=\"$tgl_akhir_bln\"><font color=\"#FFFFFF\"><strong><center>$thismonth</center></strong></font></td>");
		$now_bulan= strftime("%m",mktime (0,0,0,$bulan, $bulan, $tahun));
		
/*  						$sql_libur  = "select distinct(tanggal) from calendar where date_part('year', tanggal)='$tahun'";
						$sql_libur .= " and date_part('month', tanggal) ='$bulan'";
//						$sql_libur = $sql_libur . " and date_part('day', tanggal) ='$j'";
						$rs_libur  = $base->db->execute($sql_libur);
 *//* //chek supervisor or admin ========
								   if($_SESSION['userdata']->is_admin == 's' || $_SESSION['userdata']->is_admin == 't')
									 {
									 	$adm="t";
										$disabled_sv = "";
									 	$color = "#F5F5F5";
									 }else{
									 	$adm="f";
										$disabled_sv = "disabled";
										$color = "#B4FB73";
									 }
// =================================									
 */	if ($rs->EOF)
		{
			$tpl->assign('row','');
		}else{
				
			while(!$rs->EOF){
				$tgl="";$warna ="#FFFFFF";$active ="Not Set";$set="Set Status";$wstat="";$tot=0;

				$pid = $rs->fields['pid'];
				$name = $rs->fields['name_real'];
//=============================================================
						// cari tau status terakhir sebelum bln yg dipilih
						$t=$tahun;    
						// cek taun yg dipilih dulu 
						$wstat = $base->dbGetOne("select workingstatus from workingstatus where pid='$pid' and bulan<'$bulan' and tahun='$t' order by wsid desc limit 1"); 			
 						if($wstat==""){ // jika tak ktmu cek taun lalu
							$t--;
							$wstat = $base->dbGetOne("select workingstatus from workingstatus where pid='$pid' and tahun='$t' order by wsid desc limit 1"); 			
						}
						if($wstat!=""){
							if($wstat=="t"){
								$warna ="#D3FFC1";
							}else if($wstat=="f"){
								$warna ="#CCCCCC";
							}
						}else{
 								$warna ="#FFFFFF";
 						}

//================================================================				
					// cari tau status dia skr
					$workingstatus = $base->dbGetOne("select workingstatus from workingstatus where pid='$pid' order by wsid desc limit 1");
					if($workingstatus!=""){
							if($workingstatus=='f'){
								$active ="StandBy";
							}else if($workingstatus=='t'){
								$active ="Active";
							}
							$set ="Change Status";
					}else{
					}
//================================================================
				// cetak tanggal & warna bln ini
				for($i=1; $i<=$tgl_akhir_bln; $i++){
				if($tahun<=date("Y") && $bulan<=date("n")){
					$sql_wstat = "select workingstatus from workingstatus where pid='$pid' and tanggal='$i' and bulan='$bulan' and tahun='$tahun'";
					$rs_wstat = $base->db->execute($sql_wstat);
					$wstat = $rs_wstat->fields['workingstatus'];
					$rs_wstat_count = $rs_wstat->RecordCount();
//					if($rs_wstat_count!=0){
								if($wstat=='f'){ // jika statusnya pd tgl itu stanby maka warna 
									$warna ="#CCCCCC";
								}else if($wstat=='t'){
									$warna ="#D3FFC1"; // jika statusnya pd tgl itu aktip maka warna 
								}
//					}
				}else{
					$warna ="#FFFFFF";
				}
				
				if($tahun==date("Y") && $bulan==date("n") && $i>date("j")){
					$warna = "#FFFFFF";
				}
				if($warna=="#D3FFC1"){
					$tot++;
				}
					$tgl .= "<td bgcolor=$warna>$i</td>";
				}
//===========				
				
				$vcurstat = "<td><strong>$active</strong></td>";
				$vsetworkstat = "
													<td><div align=\"center\"><input type=\"button\" name=\"button\" class=\"buttons\" value=\"$set\" 
													onclick=\"NewWindow('?mod=payroll_workstat_popup&cmd=set_workstat&pid=$pid&active=$active','','400','200');\"></div></td>
												";
				$detail = "<td><input type=\"button\" name=\"button\" class=\"buttons\" value=\"Detail\" onclick=\"NewWindow('?mod=payroll_workstat_popup&cmd=detail_workstat_person&pid=$pid','','600','400','yes');\"></td>";
				$tpl->assignDynamic('row',array(
						'PID'		=> $nik,
						'VNAMA'	=> $name,
						'VNIK'	=> $base->dbGetOne("select nik from emp where pid='$pid'"),
						'VTOT'	=> $tot,
						'TGL'		=> $tgl,
						'VCURSTAT'	=> $vcurstat,
						'VSETWORKSTAT'	=> $vsetworkstat,
						'DETAIL'		=> $detail
						
						));
			$tpl->parseConcatDynamic("row");
			$rs->movenext();
			}
		}
		
// list code(aaa) dibwh adalah sample untuk mendapatkan jumlah total aktip pegawai
		$totaktip=0;
		$totstandby=0;
		$sql = "select * from workingstatus where pid='308' order by tanggal";
		$rs_ = $base->db->execute($sql);
		
//====================== end of aaa ==================
							$tpl->assign(array(
							'DISABLED_SV'	=> $disabled_sv,
							'T' => $t,
							'AKT' => $as,
							'STB' => $totstandby,
							'ID'	=> $id
							));

// ==============================================================================================	
		$this->tpl = $tpl;
	}/*}}}*/
	


	
	function sub_list_active($base){
		$tpl = $base->_get_tpl("payroll_list_active.html");
		$tpl->defineDynamicBlock('row');


		$sql_o = "select pid from person_komponen where kopid='9'";
		$sql = "select pid, name_real from person where pid IN (" . $sql_o . ") order by pid ";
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
		
		
		if ($rs->EOF){
			$tpl->assign('row','');
		}else{
			while(!$rs->EOF){
			$pid = $rs->fields['pid'];
			$name= $rs->fields['name_real'];

 
					$totaktip = 0;$totstandby=0;$hit=0;$date_awal="";$date_akhir="";$tgl="";$bln="";$bln="";$statawal="";$status="";
					$sql_pid = "select * from workingstatus where pid='$pid' order by wsid";
					$rs_pid = $base->db->execute($sql_pid);

					// mulai hitung total_aktip dan total_standby
					while(!$rs_pid->EOF){
					$status= $rs_pid->fields['workingstatus'];
					$tgl = $rs_pid->fields['tanggal'];
					$bln = $rs_pid->fields['bulan'];
				  $thn = $rs_pid->fields['tahun'];
						if($hit==0){
							$statawal = $status;
							$date_awal = strftime("%Y-%m-%d",mktime (0,0,0, $bln, $tgl, $thn));
//							$da = strftime("%Y-%m-%d",mktime (0,0,0, $bln, $tgl, $thn));
							$hit ++;
						}else if($hit == 1){
								$date_akhir = strftime("%Y-%m-%d",mktime(0,0,0, $bln, $tgl, $thn));
										if($statawal=="f"){
												$totstandby += (strftime("%j", strtotime($date_akhir)-strtotime($date_awal))-1) ;
										}else if($statawal=="t"){
												$totaktip += (strftime("%j", strtotime($date_akhir)-strtotime($date_awal))-1) ;										
										}
							$date_awal = $date_akhir;
							$statawal = $status;		
						}			
						$rs_pid->movenext();
					} // end of while rs_pid
					
									// sisa yg blm terhitung
 									$date_akhir = strftime("%Y-%m-%d",mktime (0,0,0, $bln, $tgl, $thn));
										if($statawal=="f"){
												$totstandby += (strftime("%j", strtotime($date_akhir)-strtotime($date_awal))) ;
										}else if($statawal=="t"){
												$totaktip += (strftime("%j", strtotime($date_akhir)-strtotime($date_awal))) ;										
										}	
  
						$tpl->assignDynamic('row',array(
						'PID'		=> $nik,
						'VNAMA'	=> $name,
						'VNIK'	=> $base->dbGetOne("select nik from emp where pid='$pid'"),
						'AW'		=> $da, 
						'AK'		=> $date_akhir, 
						'VTOTACTIVE'	=> $totaktip,
						'VTOTSTANDBY'	=> $totstandby,						
						));
				$tpl->parseConcatDynamic("row");
				$rs->movenext();

			}
		}						
		
//		$tot = (strftime("%d", strtotime("2004-06-28")-strtotime("2004-06-25"))) ;
		$tpl->assign(array(
				'TOT'		=> $tot
				));

		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_detail_workstat_person($base){ /* {{{ */
		$tpl = $base->_get_tpl("payroll_detail_workstat_person.html");
				$tpl->defineDynamicBlock('row1');
		
		
		$pid = $this->get_var("pid");		
		
						$tpl->assign(array(
						'VNIK'		=> $base->dbGetOne("select nik from emp where pid='$pid'"),
						'VNAMA'	=> $base->dbGetOne("select name_real from person where pid='$pid'")
						));
		
//					$totaktip = 0;$totstandby=0;$hit=0;$date_awal="";$date_akhir="";$tgl="";$bln="";$bln="";$statawal="";$status="";
			$ses=array();
			$stat=array();
			$dur=array();$hit=0;
			$warna=array();
					$sql_pid = "select * from workingstatus where pid='$pid' order by wsid";
					$rs_pid = $base->db->execute($sql_pid);
					$rs_pid_count = $rs_pid->Recordcount();

			if($rs_pid->EOF){
				$tpl->assign(array(
						'VSES'	=> "",
						'VSTAT'	=> "",
						'VDUR'	=> ""
						));//$tpl->parseConcatDynamic("row");
			}else{
					$tpl->defineDynamicBlock('row');
					// mulai hitung total_aktip dan total_standby
					while(!$rs_pid->EOF){
					$workingstatus= $rs_pid->fields['workingstatus'];
					$tgl = $rs_pid->fields['tanggal'];
					$bln = $rs_pid->fields['bulan'];
				  $thn = $rs_pid->fields['tahun'];
						if($hit==0){
							$statawal = $workingstatus;
							$date_awal = strftime("%Y-%m-%d",mktime (0,0,0, $bln, $tgl, $thn));
							$da = strftime("%Y-%m-%d",mktime (0,0,0, $bln, $tgl, $thn));
						}else if($hit >= 1){
								$date_akhir = strftime("%Y-%m-%d",mktime(0,0,0, $bln, $tgl, $thn));
										if($statawal=="f"){
												$stat[$hit] = "Stanby";
												$warna[$hit]="#F3F3F3";
										}else if($statawal=="t"){
												$stat[$hit] = "Active";
												$warna[$hit]="#EFFAEF";
										}
								$dur[$hit] = (strftime("%j", strtotime($date_akhir)-strtotime($date_awal))-1) ;								
							$ses[$hit]=$hit;
							$date_awal = $date_akhir;
							$statawal = $workingstatus;										
							
/* 						$tpl->assignDynamic('row',array(
								'VSES'	=> $ses,
								'VSTAT'	=> $stat,
								'VDUR'	=> $dur
								));
						
						$tpl->parseConcatDynamic("row");
 */						}	
						$hit++;	
						$rs_pid->movenext();
					} // end of while rs_pid
			}
			if($hit==$rs_pid_count){
					// sisa yg blm terhitung
					$ses[$hit]=$hit;
	//				
 					$date_akhir = strftime("%Y-%m-%d",mktime (0,0,0, date("m"), date("d"), date("Y")));
						if($statawal=="f"){
							$stat[$hit] = "Stanby";
							$warna[$hit]="#F2F1F8";
						}else if($statawal=="t"){
							$stat[$hit] = "Active";
							$warna[$hit] ="#EFFAEF";
							}
						$dur[$hit] = (strftime("%j", strtotime($date_akhir)-strtotime($date_awal))-1+1) ;								
			
					for($i=1; $i<=$hit; $i++){
						$tpl->assignDynamic('row',array(
								'VSES'	=> $ses[$i],
								'VSTAT'	=> $stat[$i],
								'VDUR'	=> $dur[$i],
								'WARNA'	=> $warna[$i]
								));
						
						$tpl->parseConcatDynamic("row");
					}
 				}else{
				
				}
//			$tot = date("z") ;	
			$tot = (strftime("%j", strtotime("2004/12/31")-strtotime("2004/06/15"))) ;

		$tpl->assign(array(
				'S'	=> $da,
				'T'	=> $tot
				));
		
			
		$this->tpl = $tpl;
	}	/* }}} */
	
	function sub_set_workstat($base){
		$tpl = $base->_get_tpl("payroll_inputpayroll_workstat.html");
		$today = date("j F Y");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$pid = $this->get_var("pid");
		$active = $this->get_var("active");

		if($active=="Not Set"){
			$setstat = "&nbsp;<input type=\"button\" name=\"button\" class=\"buttons\" value=\"StandBy\"	onclick=\"if(window.confirm('Set to StandBy ?')){document.location='?mod=payroll_workstat_popup&cmd=act_set_workstat&pid=$pid&set=f';window.opener.location.reload();} return false;\">";
			$value="Active";
			$new_value="f";
		}else if($active=="StandBy"){
			$value="Active";
			$new_value="t";
		}else if($active=="Active"){
			$value="StandBy";
			$new_value="f";
		}

 		$newstat = "<input type=\"button\" name=\"button\" class=\"buttons\" value=\"$value\"	onclick=\"if(window.confirm('Set to $value ?')){document.location='?mod=payroll_workstat_popup&cmd=act_set_workstat&pid=$pid&set=$new_value';window.opener.location.reload();} return false;\">".$setstat;
				
		
		$tpl->assign(array(
				'VNIK'			=> $pid,
				'VNAME'			=> $base->dbGetOne("select name_real from person where pid='$pid'"),
				'VCURDATE'	=> $today,
				'VNEWSTAT'	=> $newstat
				
				));

		$this->tpl = $tpl;
	}/*}}}*/
	
	
	
	function sub_act_set_workstat($base){/*{{{*/
		$pid=$this->get_var("pid");
		$set=$this->get_var("set");
		$hari = date("j");
		$bulan = date("n");
		$tahun = date("Y");

/* 		$hari_kmaren = strftime("%d", mktime(0,0,0, $bulan, $hari-1, $tahun));
		$bulan_kmaren = strftime("%m", mktime(0,0,0, $bulan, $hari-1, $tahun));
		$tahun_kmaren = strftime("%Y", mktime(0,0,0, $bulan, $hari-1, $tahun));
		if(substr($hari_kmaren,0,1)=="0"){
			$hari_kmaren = substr($hari_kmaren,1,1);
		}
		if(substr($bulan_kmaren,0,1)=="0"){
			$bulan_kmaren = substr($bulan_kmaren,1,1);
		}
 						
		
			if($set=="t"){ 	//jika skr diset aktip maka set hari kmaren adalah end of standby dia, dan else adalah kebalikannya
				$newset="f";
			}else{
				$newset="t";
			}		
	*/	
/* 		// cek apakah kemarin sudah ada workstatnya
		$rs_cek = $base->db->execute("
															select pid from workingstatus 
															where pid='$pid' and tanggal='$hari_kmaren' and bulan='$bulan_kmaren' and tahun='$tahun_kmaren' 
															");
// 															and periodebulan='$bulan' and periodetahun='$tahun'
 															
		$rs_cek_count = $rs_cek->RecordCount(); 
		if($rs_cek_count==0){    //jika belum ada insert untk kmaren
				$sql_prev = "insert into workingstatus (wsid, pid, tanggal, bulan, tahun, periodebulan, periodetahun, workingstatus)
					 values(nextval('public.workingstatus_wsid_seq'::text)
						,'$pid'
						,'$hari_kmaren'
						,'$bulan_kmaren'
						,'$tahun_kmaren'
						,'$bulan_kmaren'
						,'$tahun_kmaren'
						,'$newset'
						)";
						
		}else{
				$sql_prev = "update workingstatus set
						workingstatus='$newset' where
						pid='$pid' and
						tanggal='$hari_kmaren' and
						bulan='$bulan_kmaren' and
						tahun='$tahun_kmaren' and
						periodebulan='$bulan_kmaren' and
						periodetahun='$tahun_kmaren'
						";
		}
		
				$rs_prev = $base->db->execute($sql_prev);
					if(!$rs_prev){
						$berhasil="Failed";
					}else if($rs_prev){
						$berhasil="Success";
					}	
 */

		$rs_cek_now = $base->db->execute("
															select pid from workingstatus 
															where pid='$pid' and tanggal='$hari'
															");
		$rs_cek_now_count = $rs_cek_now->RecordCount(); 
		if($rs_cek_now_count==0){    //jika belum ada maka insert
				$sql_insert = "insert into workingstatus (wsid, pid, tanggal, bulan, tahun, periodebulan, periodetahun, workingstatus) values
					(nextval('public.workingstatus_wsid_seq'::text),
						'$pid',
						'$hari',
						'$bulan',
						'$tahun',
						'$bulan',
						'$tahun',
						'$set'
						)";
						
		}else{ // jika sudah ada maka update
				$sql_insert = "update workingstatus set	workingstatus='$set' where pid='$pid' and	tanggal='$hari'";

		}
		$rs_insert = $base->db->execute($sql_insert);
			if(!$rs_insert){
				$berhasil="Failed ";
			}else if($rs_insert){
				$berhasil="Success ";
			}
		
		echo	"<body onload=\"window.close();\">";
  	echo "<script language=\"javascript\">window.alert('Save " . $berhasil . "');</script>";	

	
	}/*}}}*/


	function get_selisih_hari($tanggal_awal, $tanggal_akhir){
	$jmlh_hari = (strftime("%j", strtotime($tanggal_akhir)-strtotime($tanggal_awal)));
	return $jmlh_hari;
	}





}
?>
