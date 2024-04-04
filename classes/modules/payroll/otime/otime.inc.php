<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class otime extends Payroll {
	var $tpl = "";
	var $modname = "otime";
	var $page_msg = "";
  var $wh;
  var $start_tgl = 25; //akan sesuai dgn settingan di DB

	
	//parameter 'base' is a caller class that extends base class
	function otime (&$base, $submenu = "")/*{{{*/
	{
		if (! defined("BASE_LOADED"))
			die("otime: base class not loaded");
			
		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu", "shortdesc"));
		//$base->db->debug = true;
		
		//set default values
		$sql = "SELECT floatval FROM p_std_value WHERE keyname='tgl_start'";
		$start_tgl = $base->dbGetOne($sql);
		if ($start_tgl != '') $this->start_tgl = $start_tgl;
		

		if (method_exists($this, "sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else
			htmldie("otime: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
	 *  dibuat spy file xml tdk terlalu banyak
	 */
	function sub_controller ($base)/*{{{*/
	{
		$this->wh = $base->dbGetOne("select value from p_workhours");
		$submenu = $this->get_var('cmd');
		if (method_exists($this, "sub_$submenu") && (! eregi('controller', $submenu)))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else
			return $this->sub_list_otime_person($base);
	} /*}}}*/

	/*	function sub_list_timesheet_person
	 *		buat nampilin list timesheet person
	 */
	function sub_list_otime_person ($base)
	{ /*{{{*/
		//$base->db->debug = true;
    $bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$did = $this->get_var("prevdid");
		$etid = $this->get_var("prevetid");
		//		$etid = 1;
		$lid = $this->get_var("prevlid");
		$wh = $this->get_var("wh");
		$ot = $this->get_var("ot");
		
		
		$tpl = $base->_get_tpl("payroll_otime.html");
		
		$sql_department = "select name_short, did from p_department";
		$rs_department = $base->db->Execute($sql_department);
		
		$sql_type = "select typename, etid from p_emp_type";
		$rs_type = $base->db->Execute($sql_type);
		
		/* Location removed. Firman, 2005/04/28 15:33:26
		$sql_location = "select lname, lid from p_location";
		$rs_location = $base->db->Execute($sql_location);
        */
		
		$sql_emp = "select a.pid from emp a, p_emp_type_komponen b where a.etid = b.etid ";
		$counter = 0;
		if ($did != "")
		{
			$sql_emp = $sql_emp . " and a.did='" . $did . "'";
			$counter ++;
			$sql_tmp = "select name_short from p_department where did='".$did."'";
			$rs_did_tmp = $base->db->Execute($sql_tmp);
		}
		if ($etid != "")
		{
			if ($counter > 0)
			{
				$sql_emp = $sql_emp . " and a.etid='" . $etid . "'";
			}
			else
			{
				$sql_emp = $sql_emp . " and a.etid='" . $etid . "'";
			}
			$counter ++;
			
			$sql_tmp = "select typename from p_emp_type where etid='" . $etid . "'";
			$rs_etid_tmp = $base->db->Execute($sql_tmp);
		}
			
		/* Location removed. Firman, 2005/04/28 15:33:26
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
        */
		
		$d = new DateParse();
		
		if ($bulan == "")
		{
			$bulan = Date("n");
		}
		if ($tahun == "")
		{
			$tahun = Date("Y");
		}
		
		for ($i = 1; $i <= 12; $i ++)
		{
			$i == $bulan ? $selected = "selected" : $selected = "";
			$bulan_menuitem .= "<option value='$i' $selected>" . $d->monthname[$i] . "</option>";
		}
		
		$tes = array(1, 2, 3, 4, 5, 55, 5, 5, 5, 5, 5, 5, 5, 5, 55, 5);
		
		$tpl->Assign(array(
		'NIK' => $base->getLang('NIK'), 
			'NAME' => $base->getLang('Name'), 
			'STATUS' => $base->getLang('Status'), 
			'STARTDATE' => $base->getLang('Birth Date'), 
			'BASESALARY' => $base->getLang('Base Salary'), 
			'POSITION' => $base->getLang('Position'), 
			'DEPARTMENT_MENUITEM' => $rs_department->GetMenu('did', $rs_did_tmp->fields[0], true, false, 0, " class='textbox'"), 
			'TYPE_MENUITEM' => $rs_type->GetMenu('etid', $rs_etid_tmp->fields[0], true, false, 0, " class='textbox'"), 
			# 'LOCATION_MENUITEM'		=> $rs_location->GetMenu('lid', $rs_lid_tmp->fields[0], true, false, 0, " class='textbox'"),
			'BULAN_MENUITEM' => $bulan_menuitem, 
			'TAHUN_MENUITEM' => $d->get_combo_option_year($tahun, $tahun - 10, $tahun + 10), 
			
			'VBULAN' => $bulan, 
			'VTAHUN' => $tahun, 
			
			'HALAMANMANA' => $base->getLang('empl')));
			//==========================================================================================		
		//di bwh ini adalah sql untuk menampilkan person yg overtem 
		if ($counter == 0)
		{
			//$sql_o = "select pid from p_person_komponen where kopid='8'";
			$sql_o = "select a.pid from emp a, p_emp_type_komponen b where a.etid = b.etid /*and b.kopid='8'*/";
			$sql = "select pid, name_real from person where 1=1 AND pid IN (" . $sql_o . ") order by name_real ";
			/*	$sql="select person.pid,person.name_real,person_komponen.pid from person
					inner join p_person_komponen on person.pid=person_komponen.pid where p_person_komponen.kopid='8'"; */
		
		//			$sql = "select pid, name_real from person order by pid ";
		}
		else if ($counter > 0)
		{
			$sql_o = "select pid from p_person_komponen where pid IN (" . $sql_emp . ") /*and kopid='8'*/";
			//$sql_o = $sql_emp." AND a.etid IS NOT NULL and b.kopid='8' ";
      $sql_o = $sql_emp;
			$sql = "select pid, name_real from person where 1=1 AND pid IN (" . $sql_o . ") order by name_real";
			/*	$sql="select person.pid,person.name_real,person_komponen.pid from person
					inner join p_person_komponen on person.pid=person_komponen.pid IN (" . $sql_emp . ") where p_person_komponen.kopid='8'";*/
		}
		//echo '<pre>'.$sql.'</pre>';
		$rs = $base->dbquery($sql);
		
		$p = new TeraNavbar($base);
		$p->build_geturl();
		$rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
		$links = $p->getlinks("all", "on");
		$l = "";
		
		$rss = $base->db->Execute($sql);
		$count_row = $rss->RecordCount();
		
		if ($count_row > $base->kcfg['maxnum'])
		{
			for ($y = 0; $y < count($links); $y ++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT', $l);
		}
		else
		{
			$tpl->assign('PREVNEXT', '');
		}

		$d = new DateParse();
		$tpl->assign('COUNTER', $counter);
		//==========================================================================================		

		$last_bulan= strftime("%m",mktime (0,0,0,($bulan-1), $bulan, $tahun));
		$tgl_akhir_bln = strftime("%d", mktime(0, 0, 0, ($last_bulan + 1), 0, $tahun));

		$lastmonth = strftime("%B",mktime (0,0,0,$bulan-1, $bulan, $tahun));
		$thismonth = strftime("%B",mktime(0,0,0,$bulan, $bulan, $tahun));
		$sisa_hari = $tgl_akhir_bln - $this->start_tgl;

		$tpl->defineDynamicBlock('row');
		//$tpl->assign('BLN1', "<th colspan=\"$sisa_hari\">$lastmonth</th>");
		//$tpl->assign('BLN2', "<th colspan=\"{$this->start_tgl}\">$thismonth</th>");
    $tpl->assign('BLN1', "<th align=\"center\" colspan=\"".($sisa_hari + 1)."\">$lastmonth</th>");
		$tpl->assign('BLN2', "<th align=\"center\" colspan=\"".($this->start_tgl - 1)."\">$thismonth</th>");
		$now_bulan= strftime("%m",mktime (0,0,0,$bulan, $bulan, $tahun));

		// generate header buat tanggal
		$counter_1 = 1;
		$counter_2 = 1;
		for($i = 1; $i <= $tgl_akhir_bln; $i++){
			if($i < $this->start_tgl){
				$tgl_2 .= "<th><b>$i</b></th>";
			}else{
				$tgl_1 .= "<th><b>$i</b></th>";
			}
		}

		$tpl->assign('TGL1', $tgl_1);
		$tpl->assign('TGL2', $tgl_2);

		$sql_libur  = "select tanggal from p_calendar where date_part('year', tanggal)='$tahun'";
		$sql_libur .= " and (date_part('month', tanggal) ='$now_bulan'";
		$sql_libur .= " or date_part('month', tanggal) ='$last_bulan')";
		$sql_libur .= " order by tanggal";
		$rs_libur  = $base->db->execute($sql_libur);
		$x = substr($rs_libur->fields['tanggal'],8,2);
		// set warna libur = abu-abu or "" ==============				
		$warna1 =array();$warna2 =array();
		$hari_libur1=array();$hari_libur2=array();
		while (! $rs_libur->EOF)
		{
			$x = substr($rs_libur->fields['tanggal'], 8, 2);
			if (substr($rs_libur->fields['tanggal'], 5, 2) == $now_bulan)
			{
				$warna1[$x] = "bgcolor=\"#CCCCCC\"";
				$hari_libur1[$x] = "t";
			}
			else if (substr($rs_libur->fields['tanggal'], 5, 2) == $last_bulan)
			{
				$warna2[$x - 1] = "bgcolor=\"#CCCCCC\"";
				$hari_libur2[$x - 1] = "t";
			}
			$rs_libur->movenext();
		}
		// ===============================================						
		//chek supervisor or admin ========
		if($_SESSION['userdata']->is_admin == 's' || $_SESSION['userdata']->is_admin == 't')
		{
			$adm="t";
			$disabled_sv = "";
			$color = "#F5F5F5";
		}else{
			$adm="f";
			$disabled_sv = "disabled";
			$color = "#F5F5F5";
		}
		// =================================									

		$counter_checked = 0;
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}else{
			while(!$rs->EOF){
				$tgl[1] = "";$tgl[2] = "";$whour[1] = "";$overtime[1] = "";$whour[2] = "";$overtime[2] = "";$checked = "";$tot="";$vchecked = "";
				$pid = $rs->fields['pid'];
				$name = $rs->fields['name_real'];
				//$name_href = "?mod=payroll_timesheet_popup&cmd=detail_timesheet_person&pid=$pid&name=$name&bulan=$bulan&tahun=$tahun";
				$name_href = "?mod=payroll_otime_popup&cmd=detail_overtime&pid=$pid&bulan=$bulan&tahun=$tahun";

				//= cek cek apakah salary sudah diberikan

				$sal = $base->dbGetOne("select totalgaji from p_person_salary where pid='$pid' and bulan='$bulan' and tahun='$tahun'");			 
				if($sal!=0){	// record udah ada
					$color = "#990000";
					$salary = "udah";
				}else{
					$color = "";
					$salary = "belum";
				}				 
				//======================================
				// cek apakah timesheet sudah=1 di approve atau belum=0 =======================
				//$rs_cek = $base->dbGetOne("select * from p_person_timesheet where is_overtime='t' and pid='$pid' and periode='$bulan' and periodetahun='$tahun'");
				$rs_cek = $base->dbGetOne("select * from p_person_timesheet_approved where is_overtime='t' and approved='t' and pid='$pid' and periode='$bulan' and periodetahun='$tahun'");
				//echo	"rs cek = $rs_cek<br>";
				//						$rs_cek_count = $rs_cek->RecordCount();
				if($rs_cek!=0){
					$vchecked = "checked";
					$disabled_chk = "disabled";
				}else if($salary=="udah" && $rs_cek==0){
					$vchecked = "checked";
					$disabled_chk = "disabled";
				}else{
					if($adm=="t"){
						$disabled_chk = "";
					}else if($adm=="f"){
						$disabled_chk = "disabled";
					}
					$vchecked = "";
					$counter_checked++;
				}

				if($vchecked=="checked"){
					$sql_ot = "select jumlah, jumlahwh, tanggal, bulan, tahun, otype from p_person_timesheet where pid='$pid' and is_overtime='t' order by tanggal";
				}else{
					$sql_ot = "select jumlah, jumlahwh, tanggal, bulan, tahun, otype from p_person_timesheet_tmp where pid='$pid' and is_overtime='t' order by tanggal";
				}

				unset($arr);
				$rs_ot  = $base->db->execute($sql_ot);
				$rs_ot_count = $rs_ot->RecordCount();
				if($rs_ot_count > 0){
					$arr = $rs_ot->getArray();
				}

				// ============================================================================  
				for($i=1; $i<=$tgl_akhir_bln; $i++){
					if($i < $this->start_tgl){
						$a = 2;
						$j = $i<10 ? "0".$i:$i;

						$warna=$warna1[$j];
						$hari_libur = $hari_libur1[$j]=='t'?$hari_libur1[$j]:'f';						
						$b2= $bulan;
						$b = $now_bulan;
						$vtahun=$tahun;
					}else{
						$a = 1;
						if($bulan==1){
							$b2=12;
							$vtahun=$tahun-1;
						}else{
							$b2= $bulan-1;
						}

						$b = $last_bulan;
						$warna = $warna2[$j];
						$hari_libur = $hari_libur2[$j]=='t'?$hari_libur2[$j]:'f';
						$j = $i;
					}

					$ot = "";
					$wh = "";
					$dapet = false;
					if(is_array($arr)){
						foreach($arr as $k=>$v){
							if($v['tanggal'] == $i && $v['bulan'] == $b2 && $v['tahun'] == $vtahun){
								$ot = $v['jumlah'];
								$wh = $v['jumlahwh'];
								$dapet = true;
								break;
							}else{
								$dapet = false;
								$ot = "0";
								if($hari_libur=='f'){
									$wh = $this->wh;
								}else{
									$wh = "0";
								}
							}
						}
						$tot += $ot;
					}else{
						$dapet = false;
						$ot = "0";
						if($hari_libur=='f'){
							$wh = $this->wh;	// default workhours	
						}else{
							$wh = 0;
						}
						$tot = 0;
					}

					//if($ot != 0){
					if($dapet){
						$stat="E";	
					}else{
						$stat="I";
					}

					if($hari_libur==""){
						$hari_libur="f";
					}
					/*$tgl[$a] .= "<td $warna><a href='?mod=payroll_otime_popup&cmd=tambah_otime&pid=$pid&name=$name&tanggal=$i&bulan=$b2&tahun=$vtahun&hari_libur=$hari_libur&periode=$bulan&periodetahun=$tahun
						&stat=$stat&checkbox=$vchecked&salary=$salary&adm=$adm'
						onclick=\"NewWindow(this.href,'','500','250');return false;\">
						<font color=\"$color\">$j</td></a>\n";
					 */
					$onMouseOver = "onMouseOver=\"change(this);\"";
					$onMouseOut = "onMouseOut=\"change(this);\"";
					$thisHref = "?mod=payroll_otime_popup&cmd=tambah_otime&pid=$pid&name=$name&tanggal=$i&bulan=$b2&tahun=$vtahun"
						. "&hari_libur=$hari_libur&periode=$bulan&periodetahun=$tahun&stat=$stat&checkbox=$vchecked"
						. "&salary=$salary&adm=$adm";
					$onClick = "onClick=\"NewWindow('$thisHref', '', '500', '250', 'yes');\"";
					$tgl[$a] .= "<td>&nbsp</td>";
//					$whour[$a] .= "<td $warna align=\"center\" width=15 $onMouseOver $onMouseOut $onClick><font color=\"$color\">$wh</font></td>";


					if (($ot == 0) || ($v['otype'] != 'on_holiday')) 
					{
						$mycolor = $color;
					}
					else
					{
						$mycolor = 'red';
					}
					$overtime[$a] .= "<td $warna align=\"center\" $onMouseOver $onMouseOut $onClick><font color=\"$mycolor\">$ot</font></td>";
					$vtot = "<td><div align=\"center\">$tot</div></td>";
				}
				$cekbok = "<input name=\"ok[$pid]\" type=\"checkbox\" value=\"ok\" {VCHECKED} {VDISABLED_CHK}>";	
				$cekbok .= "<input type=hidden name=dummy[] id=dummy[] value=$pid>";
				$vcekbok = "<td><div align=\"center\">$cekbok</div></td>";

				$name_href .= "&checked=$vchecked";

				$tpl->assignDynamic('row',array(
							'PID'			=> $nik,
							'VNIK'		=> $base->dbGetOne("select nik from emp where pid='$pid'"),
							'VNAMA'		=> ucwords($name),
							'VHREF'		=> $name_href,
							'TGL1'		=> '',//$tgl[1],
							'TGL2'		=> '',//$tgl[2],
							'VWHOUR1'	=> $whour[1],
							'VWHOUR2'	=> $whour[2],
							'VOTIME1'	=> $overtime[1],
							'VOTIME2'	=> $overtime[2],
							'VTOTAL'	=> $vtot,
							'VCEKBOK'	=> $vcekbok,
							'VCHECKED'	=> $vchecked,
							'VDISABLED_CHK'	=> $disabled_chk,
							'VHIDE' => "<input type=\"hidden\" name=\"checkbox\" value=\"$vchecked\">"
							));
				$tpl->parseConcatDynamic("row");
				$rs->moveNext();
				}
			}

			// check, apabila sudah tidak ada record yang bisa disave lagi, maka disable tombol savenya
			if($counter_checked == 0){
				$disabled_sv = "disabled";
			}
			$tpl->assign(array(
						'T' => $bulan,
						'DISABLED_SV'	=> $disabled_sv
						));
			// ==============================================================================================	
			$this->tpl = $tpl;
		} /*}}}*/

	function sub_detail_overtime ($base)
	{ /*{{{*/
		
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("payroll_view_detail_overtime.html");
		$pid = $this->get_var("pid");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$checked = $this->get_var("checked");
		
		$tpl->defineDynamicBlock('row');
		$d = new DateParse();
		if ($checked)
		{
			$approve = " Approved";
		}
		else
		{
			$approve = "Not  Approve";
		}
			
		$tpl->assign(array(
						'VNAMA'		=> ucwords($base->dbGetOne("Select name_real || ' ' || coalesce(name_family,'') from person where pid='$pid'")),
						'VPERIODE'=> $d->namabulan[$bulan],
						//'VPERIODE'=> $bulan,
						'VTAHUN'	=> $tahun,
						'VAPPROVE'=> $approve,

						'TANGGAL'	=> $base->getLang("Date"),
						'LOKASI'	=> $base->getLang("Location"),
						'DURASI'	=> $base->getLang("Duration"),
						'STATUS'	=> $base->getLang("Status"),
						'LIBUR'		=> $base->getLang("Holiday"),
		));
		
		if ($checked)
		{
			$tableName = "p_person_timesheet";
		}
		else
		{
			$tableName = "p_person_timesheet_tmp";
		}
		$sql_timesheet = "select * from $tableName
				where pid='$pid' and periode='$bulan' 
				and periodetahun='$tahun' and is_overtime='t'
				order by tanggal, bulan, tahun";
		$rs_timesheet = $base->db->Execute($sql_timesheet);
		
		$lid_default = $base->dbGetOne("select lid from emp where pid='$pid'");
		if ($lid_default == '')
			$lid_default = $base->dbGetOne("select lid from p_location where lcode='DEF'");
		$lokasi_default = ($lid_default != '') ? $base->dbGetOne("select lname from p_location where lid='$lid_default'") : '';
		
		loadClass('akun');
		$akun = new akun();
		$tgl_akhir = $akun->get_jumlah_hari_bulan_ini($bulan - 1, $tahun);
		$arr = array();
			for($i = 1; $i <= $tgl_akhir; $i++){
				$vlokasi = $lokasi_default;
				if($i <= $this->start_tgl){
					$vtanggal = ($i<10?"0".$i:$i) . " " . $d->namabulan[$bulan] . " " . $tahun;
					$bln_tmp = $bulan;
					$thn_tmp = $tahun;
				}else{
					$bln_tmp = $bulan - 1;
					if($bln_tmp < 1){
						$bln_tmp = 12;
						$thn_tmp = $tahun - 1;
					}else{
						$tahun_tmp = $tahun;
					}
					$vtanggal = ($i<10?"0".$i:$i) . " " . $d->namabulan[$bln_tmp] . " " . $thn_tmp;
				}
				
//				if ($rs_timesheet->fields['otype'] == 'on_holiday')
//				{
//				  $libur = 'YES';
//				}
//
//				
//				if ($libur != 'YES')
//				{
//				  $rs_libur = $base->db->Execute("select * from p_calendar where tanggal='$i-$bln_tmp-$thn_tmp'");
//				  $libur = $rs_libur->EOF ? "NO":"YES";
//				}

				$rs_libur = $base->db->Execute("select * from p_calendar where tanggal='$i-$bln_tmp-$thn_tmp'");
                $libur = $rs_libur->EOF ? "NO":"YES";

				$vdurasi = "0 Hour";
				$vlibur = $libur;
				$vlokasi = $lokasi_default;

				$arr[$i] = array();
				$arr[$i]['vtanggal'] = $vtanggal;
				$arr[$i]['vlokasi'] = $lokasi_default;
				$arr[$i]['vlibur'] = $vlibur;
				$arr[$i]['vdurasi'] = $vdurasi;
			}

			if($rs_timesheet->EOF){
			}else{
				$tpl->assign('MESSAGE', '');
				while(!$rs_timesheet->EOF){
					$lid = $rs_timesheet->fields['lid'];

                    if ($lid == '') $lid = $lid_default;
					$durasi = $rs_timesheet->fields['jumlah'];
					$tgl = $rs_timesheet->fields['tanggal'];
					//gl = $tgl<10 ? "0".$tgl:$tgl;
					$bln = $rs_timesheet->fields['bulan'];
					$thn = $rs_timesheet->fields['tahun'];
					
					
					if ($rs_timesheet->fields['otype'] == 'on_holiday')
				    {
				      $libur = 'YES';
				    }
				    else
				    {
				      $libur = 'NO';
				    }


				    $arr[$tgl]['vlibur'] = $libur;



					//$arr[$tgl]['vtanggal'] = ($tgl<10?"0".$tgl:$tgl) . " " . $d->namabulan[$bulan] . " " . $tahun;
					$arr[$tgl]['vlokasi'] = $base->dbGetOne("select lname from p_location where lid='$lid'");
					$arr[$tgl]['vdurasi'] = $durasi . " Hour(s)";
					//$arr[$tgl]['vlibur'] = $libur;

					$rs_timesheet->moveNext();
				}
			}

			$arr_buff = array();
			$arr_buff[1] = array_slice($arr, 0, $this->start_tgl);
			$arr_buff[2] = array_slice($arr, $this->start_tgl, $tgl_akhir- $this->start_tgl);

			for($i=2; $i>0; $i--){
				foreach($arr_buff[$i] as $k=>$v){
					if($v['vdurasi'] > 0){
						$bgcolor = "#FFFFCC";
					}else{
						$bgcolor = "#F5F5F5";
					}
					$tpl->assignDynamic('row', array(
								'VBGCOLOR'=> $bgcolor,
								'VTANGGAL'=> $v['vtanggal'],
								'VLOKASI'	=> $v['vlokasi'],
								'VDURASI'	=> $v['vdurasi'],
								'VLIBUR'	=> $v['vlibur'],
								));
					$tpl->parseConcatDynamic('row');
				}
			}

			$this->tpl = $tpl;
		}/*}}}*/

		/*
		 *	function sub_detail_timesheet_person
		 *	buat nampilin halaman yang berisi detail timesheet dari seorang person
		 */
		function sub_tambah_otime($base){/*{{{*/
			$tpl = $base->_get_tpl("payroll_inputotime.html");

			$pid = $this->get_var("pid");
			$name = $this->get_var("name");
			$tgl = $this->get_var("tanggal");
			$bln = $this->get_var("bulan");
			$thn = $this->get_var("tahun");
			$pbln = $this->get_var("periode");
			$pthn = $this->get_var("periodetahun");
			$hari_libur = $this->get_var("hari_libur");
			$stat = $this->get_var("stat");
			$salary = $this->get_var("salary");
			$checkbox = $this->get_var("checkbox");
			$adm = $this->get_var("adm");

			$d = new dateparse();

			//		echo	"stat = $stat<br>checkbox=$checkbox";

			// cek aksesnya sebagai apa dan sebatas mana	=========		
			if($salary=="udah"){
				$vbutton = "<input type=\"button\" name=\"ins\" value=\"Close\" class=\"buttons\" onClick=\"window.close();\">";
				$msg = "Unauthorized";
				$disabled = "disabled";
			}else{
				if($adm=="f" && $checkbox=="checked"){
					$vbutton = "<input type=\"button\" name=\"ins\" value=\"Close\" class=\"buttons\" onClick=\"window.close();\">";
					$msg = "Unauthorized";
					$disabled = "disabled";
				}else{
					$vbutton = "<input type=\"submit\" name=\"ins\" value=\"Save\" class=\"buttons\" onClick=\"return checkit(this.form);\">";
					$vbutton .= "&nbsp;<input type=\"button\" name=\"ins\" value=\"Close\" class=\"buttons\" onClick=\"window.close();\">";
					$msg = "";
					$disabled = "";
				}
			}
			// ------------------------------------------------------		
			// cek weather edit or insert	---------------------------
			if($stat=="E"){
				if($checkbox=="checked"){
					$ptedit = 'p_person_timesheet';
				}else{
					$ptedit = 'p_person_timesheet_tmp';
				}
				$title = "Edit";
				$sql = "select jumlah,jumlahwh,lid,otype from $ptedit where pid='$pid' and is_overtime='t' and tanggal='$tgl' and bulan='$bln' and tahun='$thn' and periode='$pbln' and periodetahun='$pthn'";
				$rs = $base->db->execute($sql);
				$lid = $rs->fields['lid'];
				$dur  = $rs->fields['jumlah'];
				$otype = $rs->fields['otype'];
				//$dur += $rs->fields['jumlahwh'];
				//				$this->sub_edit_otime($base, $pid);
			}else if($stat=="I"){				
				//$dur = "0";
				// assign default work hour dr db
				if($hari_libur == 'f'){
					//$dur = $this->wh;
					$dur = 0;
				}else{
					$dur = 0;
				}
				$title = "Add Overtime";
				$lid = $base->dbGetOne("select lid from emp where pid='$pid'");	// assign default p_location for this employee
			}
			// -------------------------------------------------------		
			$sql_location = "select lname, lid from p_location";
			$rs_location = $base->db->Execute($sql_location);
			$sql_tmp = "select lname from p_location where lid='$lid'";
			$rs_lid_tmp = $base->db->Execute($sql_tmp);
			
			$sql = "SELECT 'On Work Day','on_work_day' UNION ALL SELECT 'On Holiday','on_holiday'";
			$rst = $base->dbquery($sql);
			$otype = $rst->getMenu2('otype',$otype,false,0,0);

			$tpl->assign(array(
						'MESSAGE'	=> $msg,
						'VPID'		=> $pid,
						'VNAMA'		=> $name,
						'VTANGGAL'=> $tgl,
						'VBULAN'	=> $bln,
						'VBLNSTR'	=> $d->namabulan[$bln],
						'VTAHUN'	=> $thn,
						'VPERIODE'=> $pbln,
						'VPRDSTR'	=> $d->namabulan[$pbln],
						'VPERIODETAHUN'			=> $pthn,
						'LOCATION_MENUITEM'	=> $rs_location->GetMenu('lid', $rs_lid_tmp->fields[0], false, false, 0, " class='textbox' {DISABLED}"),
						'VDUR'							=> $dur,
						'VLIBUR'	=> $hari_libur,
						'VSTAT'		=> $stat,
						'TITLE'		=> $title,
						'VBUTTON'	=> $vbutton,
						'DISABLED'=> $disabled,
						'VCHECKED'=> $checkbox,
						'OTYPE' => $otype,
						));

			$this->tpl = $tpl;
		} /*}}}*/

	function sub_act_tambah_otime ($base)
	{ /*{{{*/
		$lid = $this->get_var("lid");
		$dur = $this->get_var("durasi");
		$libur = $this->get_var("libur");
		$pid = $this->get_var("pid");
		$tgl = $this->get_var("tgl");
		$bln = $this->get_var("bln");
		$thn = $this->get_var("thn");
		$pbln = $this->get_var("pbln");
		$pthn = $this->get_var("pthn");
		$stat = $this->get_var("stat");
		$checkbox = $this->get_var("checkbox");
		$otype = $this->get_var('otype');
		$swh = $base->dbGetOne("select value from p_workhours");
		/*	echo "$dur,$tggl,$pid,$pbln";
					die;*/
		/*
			if($libur=="f")
			{

				if($dur > $swh){
					//$wh = $swh;
					//$ot = $dur-$swh;
					$ot = $dur;
				}else{
					$wh = $dur;
					$ot = "0";
				}				
			}else{
				$wh=0;
				$ot=$dur;
			}
			*/
		
		//luki: langsung masukin jam overtime
		$ot = $dur;
		$wh=0;
		
		/*	echo "$wh,$ot";
					die;*/
		if ($lid == "")
		{
			$lid = "0";
		}
		
		$sql_loc = "select bonus from p_location where lid='$lid'";
		$rs_loc = $base->db->execute($sql_loc);
		$rs_loc_count = $rs_loc->RecordCount();
		if ($rs_loc_count != 0)
		{
			$persentasi = $rs_loc->fields['bonus'];
		}
		else
		{
			$persentasi = "0";
		}
		if ($stat == "E")
		{
			
			if ($checkbox == "checked")
			{
				$sql_update = "update p_person_timesheet set jumlah='$ot', lid='$lid', persentase='$persentasi', jumlahwh='$wh', otype='$otype' where pid='$pid'	and is_overtime='t' and tanggal='$tgl' and bulan='$bln' and tahun='$thn' and periode='$pbln' and periodetahun='$pthn'";
			}
			else
			{
				$sql_update = "update p_person_timesheet_tmp set jumlah='$ot', lid='$lid', persentase='$persentasi', jumlahwh='$wh', otype='$otype' where pid='$pid'	and is_overtime='t' and tanggal='$tgl' and bulan='$bln' and tahun='$thn' and periode='$pbln' and periodetahun='$pthn'";
			}
			
			$rs_update = $base->db->execute($sql_update);
			if ($rs_update)
			{
				$tpl = $base->getMessagePage("<script language='JavaScript'>window.alert('Update Success');window.close();window.opener.location.reload();</script>");
			}
			else
			{
				echo "$sql_update";
				$tpl = $base->getMessagePage("<script language='JavaScript'>window.alert('Update Failed');window.close();window.opener.location.reload();</script>");
			}
		}
		else if ($stat == "I")
		{
			if ($checkbox == "checked")
			{
					$sql_insert = "insert into p_person_timesheet (ptsid, pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun, persentase, jumlahwh, otype) values 
						(nextval('public.p_person_timesheet_ptsid_seq'::text), 
						 '$pid',
						 '$bln',
						 't',
						 '$ot',
						 '$lid',
						 '$thn',
						 '$tgl',
						 '$pbln',
						 '$pthn',
						 '$persentasi',
						 '$wh',
						 '$otype'
						)";
			}
			else
			{
					$sql_insert = "insert into p_person_timesheet_tmp (pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun, persentase, jumlahwh, otype) values 
						( '$pid',
							'$bln',
							't',
							'$ot',
							'$lid',
							'$thn',
							'$tgl',
							'$pbln',
							'$pthn',
							'$persentasi',
							'$wh',
							'$otype'
						)";
			}
			$rs_insert = $base->db->execute($sql_insert);
			//	echo $sql_insert;
			//	die;
			if ($rs_insert)
			{
				$tpl = $base->getMessagePage("<script language='JavaScript'>window.alert('Overtime Succesfully Entered');window.close();window.opener.location.reload();</script>");
			}
			else
			{
				$tpl = $base->getMessagePage("<script language='JavaScript'>window.alert('Overtime Failed Entered');window.close();window.opener.location.reload();</script>");
			}
		}
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_approve_otime ($base)
	{ /*{{{*/
		$tpl = $base->_get_tpl("payroll_testapprove.html");
		$base->db->debug = false;
		$ok = $this->get_var("ok");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$key_bulan = $bulan;
		$key_tahun = $tahun;
		if (empty($ok))
			die('<script language="javascript">
						alert(\'Please Checklist Status Data Person OverTime Sheet !\');
						window.location.replace(\'?mod=payroll_otime&cmd=list_otime_person&bulan=' . $bulan . '&tahun=' . $tahun . '\');
					</script>
					');
			//$base->db->debug = false;
		$base->db->beginTrans();
		
		//		$base->db->BeginTrans();			
		foreach ($ok as $k => $v)
		{
			$pid = $k;
			$key_pid = $pid;
			//			$ok = $this->sub_act_approve_present($base, $pid, $bulan, $tahun);
			$sql = "select * from p_person_timesheet_tmp where pid='$pid' and is_overtime='t'
					and periode='$bulan' and periodetahun='$tahun'";
			$rs = $base->db->execute($sql);
			
			if (! $rs->EOF)
			{
				while (! $rs->EOF)
				{
					$npid = $rs->fields['pid'];
					$nbulan = $rs->fields['bulan'];
					$nis_overtime = $rs->fields['is_overtime'];
					$njumlah = $rs->fields['jumlah'];
					$nlid = $rs->fields['lid'];
					$ntahun = $rs->fields['tahun'];
					$ntanggal = $rs->fields['tanggal'];
					$nperiode = $rs->fields['periode'];
					$nperiodetahun = $rs->fields['periodetahun'];
					//$npersentase = $rs->fields['persentase'];
					$njumlahwh = $rs->fields['jumlahwh'];
					$notype = $rs->fields['otype'];
					
					$sql_insert = "insert into p_person_timesheet(ptsid, pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun /*, persentase*/, jumlahwh,otype) values 
							(nextval('public.p_person_timesheet_ptsid_seq'::text),
							 '$npid',
							 '$nbulan',
							 't',
							 '$njumlah',
							 '$nlid',
							 '$ntahun',
							 '$ntanggal',
							 '$nperiode',
							 '$nperiodetahun',
							 --'$npersentase',
							 '$njumlahwh',
							 '$notype'
							)";
					$rs_insert = $base->db->execute($sql_insert);
					if (! $rs_insert)
					{
						$ok = false;
						break;
					}
					else if ($rs_insert)
					{
						$ok = true;
					}
					
					if ($ok)
					{
						$sql_delete = "delete from p_person_timesheet_tmp where pid='$key_pid' and is_overtime='t' and periode='$key_bulan' and periodetahun='$key_tahun'";
						$rs_delete = $base->db->execute($sql_delete);
						if ($rs_delete)
						{
							$ok = true;
							//$delete = "Success";
						}
						else
						{
							$ok = false;
							//$delete = "Failed";
						}
					}
					else
					{
						break;
					}
					
					$rs->MoveNext();
				}
			}
			
			if ($ok)
			{
				// update recordnya di tabel timesheet approved
				$sql_approved = "insert into p_person_timesheet_approved
						(
						 ptsa, pid, periode, periodetahun, is_overtime, approved
						)
						values
						(
						 nextval('public.p_person_timesheet_approved_ptsa_seq'::text), 
						 '$pid', '$bulan', '$tahun', 't', 't'
						)";
				$rs_approved = $base->db->Execute($sql_approved);
				
				#$base->db->rollbackTrans();die('TESTER');
				if ($rs_approved)
				{
					$berhasil = "Success";
					$base->db->commitTrans();
				}
				else
				{
					$berhasil = "Failed";
					$base->db->rollbackTrans();
				}
			}
			else
			{
				$base->db->rollbackTrans();
				$berhasil = "Failed";
			}
		}
		if(!$base->db->debug)
    {
      echo "<script>location.replace('?mod=payroll_otime&cmd=list_otime_person&bulan=$key_bulan&tahun=$key_tahun');</script>";
		  echo "<script language=\"javascript\">window.alert('Save " . $berhasil . "')</script>";
    }
		
	} /*}}}*/
}

?>
