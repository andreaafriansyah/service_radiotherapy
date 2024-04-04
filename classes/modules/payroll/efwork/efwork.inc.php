<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class efwork extends Payroll {
	var $tpl = "";
	var $modname = "efwork";
	var $page_msg = "";
  var $start_tgl = 25; //akan sesuai dgn settingan di DB

	// untuk kepentingan yes/no yang ditampilkan
	var $_N = "<font color=red><b>S</b></font>";
	var $_Y = "<font color=green><b>A</b></font>";
	var $_NO = "<font color=red><b>STANDBY</b></font>";
	var $_YES = "<font color=green><b>ACTIVE</b></font>";

	//parameter 'base' is a caller class that extends base class
	function efwork(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("efwork: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));
    
    $sql = "SELECT floatval FROM p_std_value WHERE keyname='tgl_start'";
		$start_tgl = $base->dbGetOne($sql);
		if ($start_tgl != '') $this->start_tgl = $start_tgl;

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("efwork: no submenu '$submenu' function");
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
		else return $this->sub_list_efwork_person($base);
	}/*}}}*/

	/*	function sub_list_timesheet_person
	 *		buat nampilin list timesheet person
	 */
	function sub_list_efwork_person($base){/*{{{*/
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$did = $this->get_var("prevdid");
		$etid = $this->get_var("prevetid");
		//		$etid = 1;
		$lid = $this->get_var("prevlid");
		$wh = $this->get_var("wh");
		$ot = $this->get_var("ot");

		$tpl = $base->_get_tpl("payroll_list_effective_work.html");

		$sql_department = "select name_short, did from p_department";
		$rs_department = $base->db->Execute($sql_department);

		$sql_type = "select typename, etid from p_emp_type";
		$rs_type = $base->db->Execute($sql_type);

		$sql_location = "select lname, lid from p_location";
		$rs_location = $base->db->Execute($sql_location);

		$sql_emp = "select pid from emp where coalesce(nik,'') <> '' and ";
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


			$sql_tmp = "select lname from p_location where lid='".intval($lid)."'";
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
		//di bwh ini adalah sql untuk menampilkan person yg 
		if($counter == 0){
			//$sql_o = "select pid from p_person_komponen";
			$sql_o = "select pid from emp where coalesce(nik,'') <> ''";
			$sql = "select pid, name_real from person where pid IN (" . $sql_o . ") order by name_real ";
		}else if($counter > 0){
			//$sql_o = "select pid from p_person_komponen where pid IN (" . $sql_emp . ")";
			$sql_o = $sql_emp;
			$sql = "select pid, name_real from person where pid IN (" . $sql_o . ") order by name_real";
		}

		$rs=$base->dbquery($sql);

		$p = new TeraNavbar($base);
		$p -> build_geturl();
		$rs = $p->Execute($sql, $base->kcfg['maxnum']-5, $base->kcfg['maxnum']-5);
		$links = $p->getlinks("all", "on");
		$l = "";

		$rss = $base->db->Execute($sql);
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

		$d = new DateParse();
		$tpl->assign('COUNTER', $counter);
		//==========================================================================================		
		/*
    $tgl_akhir_bln = strftime("%d", mktime(0, 0, 0, ($bulan + 1), 0, $tahun));
		$last_bulan= strftime("%m",mktime (0,0,0,($bulan-1), $bulan, $tahun));
		$lastmonth = strftime("%B",mktime (0,0,0,$bulan-1, $bulan, $tahun));
		$thismonth = strftime("%B",mktime(0,0,0,$bulan, $bulan, $tahun));
    */
    $last_bulan= strftime("%m",mktime (0,0,0,($bulan-1), $bulan, $tahun));
		$tgl_akhir_bln = strftime("%d", mktime(0, 0, 0, ($last_bulan + 1), 0, $tahun));

		$lastmonth = strftime("%B",mktime (0,0,0,$bulan-1, $bulan, $tahun));
		$thismonth = strftime("%B",mktime(0,0,0,$bulan, $bulan, $tahun));
    
		//$sisa_hari = $tgl_akhir_bln - 15;
    $sisa_hari = $tgl_akhir_bln - $this->start_tgl;
    
		$tpl->defineDynamicBlock('row');
		//$tpl->assign('BLN', "<td colspan=\"$tgl_akhir_bln\" align=\"center\"><font color=\"#FFFFFF\"><strong>$thismonth</strong></font></td>");
    $tpl->assign('BLN1', "<th align=\"center\" colspan=\"".($sisa_hari + 1)."\">$lastmonth</th>");
		$tpl->assign('BLN2', "<th align=\"center\" colspan=\"".($this->start_tgl - 1)."\">$thismonth</th>");
		$now_bulan= strftime("%m",mktime (0,0,0,$bulan, $bulan, $tahun));

		/*for($i = 1; $i <= $tgl_akhir_bln; $i++){
			$tgl_1 .= "<td align=\"center\" bgcolor=\"F5F5F5\"><b>" . ($i<10?"0".$i:$i) . "</b></td>";
		}
		$tpl->assign('TGL', $tgl_1);
    */
    $counter_1 = 1;
		$counter_2 = 1;
		for($i = 1; $i <= $tgl_akhir_bln; $i++){
			if($i < $this->start_tgl){
				$tgl_2 .= "<th align=\"center\"><b>$i</b></th>";
			}else{
				$tgl_1 .= "<th align=\"center\"><b>$i</b></th>";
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
		/*$warna =array();
		$hari_libur =array();
		while(!$rs_libur->EOF){
			$x=substr($rs_libur->fields['tanggal'],8,2);
			$warna[$x] = "bgcolor=\"#CCCCCC\"";
			$hari_libur[$x]="t";
			$rs_libur->moveNext();
		}
    */
    $warna1 =array();$warna2 =array();
		$hari_libur1=array();$hari_libur2=array();
		while (!$rs_libur->EOF)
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
				$tgl = "";$vchecked = "";$tot=0;$vpresent="";$is_ot="";$rs_cek="";
				$pid = $rs->fields['pid'];
				$name = $rs->fields['name_real'];
				//$name_href = "?mod=payroll_timesheet_popup&cmd=detail_timesheet_person&pid=$pid&name=$name&bulan=$bulan&tahun=$tahun";
				$name_href = "?mod=payroll_efwork_popup&cmd=detail_doew&pid=$pid&bulan=$bulan&tahun=$tahun";

				//= cek cek apakah salary sudah diberikan
				$x = $base->dbGetOne("select totalgaji from p_person_salary where pid='$pid' and bulan='$bulan' and tahun='$tahun'");			 
				if($x!=0){	// record udah ada
					$color = "#990000";
					$salary = "udah";
				}else{
					$color = "";
					$salary = "belum";
				}				 
				//======================================
				// cek apakah timesheet sudah=1 di approve atau belum=0 =======================
				//$rs_cek = $base->dbGetOne("select * from p_person_timesheet where is_overtime='f' and pid='$pid' and bulan='$bulan' and tahun='$tahun'");
				$rs_cek = $base->dbGetOne("select * from p_person_timesheet_approved where is_overtime='f' and approved='t' and pid='$pid' and periode='$bulan' and periodetahun='$tahun'");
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
					$sql_present = "select jumlah,tanggal from p_person_timesheet where is_overtime='f' and pid='$pid' and periode='$bulan' and periodetahun='$tahun' order by tanggal";						
				}else{
					$sql_present = "select jumlah,tanggal from p_person_timesheet_tmp where is_overtime='f' and pid='$pid' and periode='$bulan' and periodetahun='$tahun' order by tanggal";
				}

				unset($arr);
				$rs_present = $base->db->Execute($sql_present);
				$rs_present_count = $rs_present->RecordCount();
				if($rs_present_count > 0){
					$arr = $rs_present->getArray();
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
						//echo $i;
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
          
					$present ="";
					//$j = $i<10 ? "0".$i:$i;
					/*
						 if(strlen($j)==1){
						 $j="0".$j;
						 }	*/					

					$jumlah = "";
					if(is_array($arr)){
						foreach($arr as $k=>$v){
							if($v['tanggal'] == $i){
								$jumlah = $v['jumlah'];
								break;
							}else{
								$jumlah = "";
							}
						}
					}else{
						$jumlah = "";
					}

					if($jumlah != ""){
						$stat="E";		
						if($jumlah==1){
							$present = "Y";
							$tot++;
						}else if($jumlah==0){
							$present = "N";
						}
					}else{
						$stat="I";
						//$present = "-";
						$present = "N"; // nilai defaultnya adalah 'N'
					}

					if($hari_libur==""){
						$hari_libur="f";
					}
					$tgl .= "<td $warna[$j]>
						<a href='?mod=payroll_efwork_popup&cmd=tambah_efwork&pid=$pid&name=$name&tanggal=$i&bulan=$b2&tahun=$vtahun&hari_libur=$hari_libur[$j]&present=$present&stat=$stat'
						onclick=\"NewWindow(this.href,'','500','250');return false;\">
						<font color=\"$color\">$j</font>
						</a></td>\n";
					//echo $present;
          if($present == "Y"){
						$present_tmp = $this->_Y;
					}else{
						$present_tmp = $this->_N;
					}
					$onMouseOver = "onMouseOver='change(this);'";
					$onMouseOut = "onMouseOut='change(this);'";
					$thisHref = "?mod=payroll_efwork_popup&cmd=tambah_efwork&pid=$pid&name=$name&tanggal=$i&bulan=$b2&tahun=$vtahun&periode=$bulan" .
						"&hari_libur=$hari_libur[$j]&present=$present&stat=$stat";
					$onClick = "onClick=\"NewWindow('$thisHref', '', 500, 250, 'yes');\"";

					$vpresent[$a] .= "<td $warna align=\"center\" $onMouseOver $onMouseOut $onClick>$present_tmp</td>";
				}				
				$vtot = "<td><div align=\"center\"><b>$tot</b></div></td>";							
				$cekbok = "<input name=\"ok[$pid]\" class=\"small_checkbox\" type=\"checkbox\" value=\"ok\" {VCHECKED} {VDISABLED_CHK}>";	
				$cekbok .= "<input type=hidden name=dummy[] value=$pid>";
				$vcekbok = "<td><div align=\"center\">$cekbok</div></td>";
				$id .= ",".$pid;
				/* 							if($tot > 0){
												$vchecked = "checked";
												}else{
												$vchecked = "";
												}
				 */							

				$tpl->assignDynamic('row',array(
							'PID'		=> $nik,
							'VNIK'	=> $base->dbGetOne("select nik from emp where pid='$pid'"),
							'VNAMA'	=> ucwords($name),
							'VHREF'	=> $name_href . "&checked=$vchecked&present=$present&stat=$stat",
							'TGL'		=> $tgl,
							//'VIS_OT'	=> $vpresent,
							'VIS_OT1'	=> $vpresent[1],
              'VIS_OT2'	=> $vpresent[2],
              'VTOTAL'	=> $vtot,
							'VCEKBOK'	=> $vcekbok,
							'VCHECKED'			=> $vchecked,
							'VDISABLED_CHK'	=> $disabled_chk,
							'VPRESENT'			=> $present,
							'VHIDE'					=> "<input type=\"hidden\" name=\"checkbox\" value=\"$vchecked\">"	
							));
				$tpl->parseConcatDynamic("row");
				$rs->moveNext();
			}}

		if($counter_checked == 0){
			$disabled_sv = "disabled";
		}
		//$rs_cek = $base->dbGetOne("select pid from p_person_timesheet where is_overtime='f' and pid='$pid' and bulan='$bulan' and tahun='$tahun'");
		$tpl->assign(array(
					'DISABLED_SV'	=> $disabled_sv,
//					'T' => $rs_cek,
//					'ID'	=> $id
					));
		// ==============================================================================================	
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_detail_doew($base){/*{{{*/
		//$base->db->debug = true;
    $tpl		= $base->_get_tpl("payroll_view_detail_doew.html");
		$pid		= $this->get_var("pid");
		$bulan	= $this->get_var("bulan");
		$tahun	= $this->get_var("tahun");
		$checked= $this->get_var("checked");
		$preet	= $this->get_var("present");
		$stat		= $this->get_var("stat");
		$name		= ucwords($base->dbGetOne("Select name_real from person where pid='$pid'"));

    if ($checked){
		    $approve = "Approved";
				}else {
				$approve = "Not Approve";}
		   // $status="approve";}else{$status="not approve";}
			//	echo $status;
	//	$tpl->assign('VSTATUS',$status);
		$tpl->defineDynamicBlock('row');
		$d = new DateParse();

		$tpl->assign(array(
					'VNAMA'		=> $name,
					'VPERIODE'=> $d->namabulan[$bulan],
					'VTAHUN'	=> $tahun,
          'VSTATUS' => $approve,
					'TANGGAL'	=> $base->getLang("Date"),
					'LOKASI'	=> $base->getLang("Location"),
					'DURASI'	=> $base->getLang("Duration"),
					'STATUS'	=> $base->getLang("Status"),
					'LIBUR'		=> $base->getLang("Holiday"),
					'PRESENT'	=> $base->getLang("Present")
		));

		if($checked == "checked"){
			$tablename = "p_person_timesheet";
		}else{
			$tablename = "p_person_timesheet_tmp";
		}
		$sql_timesheet = "select * from $tablename
			where pid='$pid' and periode='$bulan' 
			and periodetahun='$tahun' and is_overtime='f'
			order by tanggal, bulan, tahun";
		$rs_timesheet = $base->dbQuery($sql_timesheet);

		// tanggal akhir bulan ini:
		loadClass("akun");
		$akun = new akun();
		$tgl_akhir = $akun->get_jumlah_hari_bulan_ini($bulan, $tahun); 
		$arr_tgl = array();
		$lid_default = $base->dbGetOne("select lid from emp where pid='$pid'");
		for($i = 1; $i <= $tgl_akhir; $i++){
			$arr_tgl[$i] = array();
			$arr_tgl[$i]['present'] = $this->_NO;	// defaultnya adalah NO
			$arr_tgl[$i]['tanggal'] = $i . " " . $d->namabulan[$bulan] . " " . $tahun;
			//$arr_tgl[$i]['lokasi'] = $base->dbGetOne("select lname from p_location where lid='$lid_default'");
			// p_location defaultnya adalah = KOSONG
			$arr_tgl[$i]['lokasi'] = "<i>standby</i>";
		}
		//	echo	"count = " . count($arr_tgl);

		/*if($rs_timesheet->EOF){
			$tpl->assign('row', '');
			$tpl->assign('MESSAGE', "Tidak Ada Record Untuk Periode " . $d->namabulan[$bulan] . " $tahun");
			}else{*/
		$tpl->assign('MESSAGE', '');
		while(!$rs_timesheet->EOF){
			$lid = $rs_timesheet->fields['lid'];
			$durasi = $rs_timesheet->fields['jumlah'];
			$tgl = $rs_timesheet->fields['tanggal'];
			//$tgl = $tgl<10 ? "0".$tgl:$tgl;
			$bln = $rs_timesheet->fields['bulan'];
			$thn = $rs_timesheet->fields['tahun'];
      
      if($tgl > $tgl_akhir)
      {
        $rs_timesheet->moveNext();
        continue;
      }
      
			/*$rs_libur = $base->db->Execute("select * from p_calendar where tanggal='$tgl-$bln-$thn'");
				$libur = $rs_libur->EOF ? "TIDAK":"YA";*/

			$vpresent = $durasi==1 ? $this->_YES:$this->_NO;

			$arr_tgl[$tgl]['present'] = $vpresent;
			//$arr_tgl[$tgl]['tanggal'] = $tgl . " " . $d->namabulan[$bulan] . " " . $tahun;
			$arr_tgl[$tgl]['lokasi'] = $base->dbGetOne("select lname from p_location where lid='".intval($lid)."'");
			/*
				 $tpl->assignDynamic('row', array(
				 'VTANGGAL'=> $tgl . " " . $d->namabulan[$bulan] . " " . $tahun,
				 'VLOKASI'	=> $base->dbGetOne("select lname from p_location where lid='$lid'"),
			//'VDURASI'	=> $durasi . " Hari",
			//'VLIBUR'	=> $libur,	
			'VPRESENT'=> $vpresent,
			));
			$tpl->parseConcatDynamic('row');
			 */
			$rs_timesheet->moveNext();
		}
		//	}
		//	echo	"count = " . count($arr_tgl);
		// assign ke page
    
		foreach($arr_tgl as $k=>$v){
			$vpresent = $v['present'];
			$vtanggal = $v['tanggal'];
			$vlokasi = $v['lokasi'];
			$tanggal = explode(" ", $vtanggal);
			$tgl = $tanggal[0];

			// hari libur
			$hari_libur = $base->dbGetOne("select cid from p_calendar where tanggal='$tahun-$bulan-$tgl'");
			$hari_libur = $hari_libur=="" ? "f":"t";

			if($vpresent == ""){
				$vpresent = $this->_NO;
			}

			/*
			$href = "?mod=payroll_efwork_popup&cmd=tambah_efwork&pid=$pid&name=$name&tanggal=$tgl&bulan=$bulan&tahun=$tahun" . 
							"&hari_libur=$hari_libur&present=$present&stat=$stat";
			*/
			$tpl->assignDynamic('row', array(
						'VTANGGAL'=> $vtanggal,
						'VLOKASI'	=> $vlokasi,
						'VPRESENT'=> $vpresent
						/*
						'VPRESENT'=> "<a href='$href' onClick=\"NewWindow(this.href, '', 500, 250, 'yes');return false;\">$vpresent</a>",
						*/
			));
			$tpl->parseConcatDynamic('row');			
		}	

		$this->tpl = $tpl;
	}/*}}}*/

	/*
	 *	function sub_detail_timesheet_person
	 *	buat nampilin halaman yang berisi detail timesheet dari seorang person
	 */
	function sub_tambah_efwork($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_inputefwork.html");

		$pid	= $this->get_var("pid");
		$name	= ucwords($this->get_var("name"));
		$tgl	= $this->get_var("tanggal");
		$bln	= $this->get_var("bulan");
		$thn	= $this->get_var("tahun");
		$pbln	= $this->get_var("periode");
		$pthn	= $this->get_var("tahun");
		$hari_libur = $this->get_var("hari_libur");
		$stat	= $this->get_var("stat");
		//		$checkbox = $this->get_var("checkbox");
		$present = $this->get_var("present");
		$jumlah = $this->get_var("jumlah");
		//		$salary = $this->get_var("salary");
		//		$adm = $this->get_var("adm");

		$d = new dateparse();

		//chek supervisor or admin ========
		if($_SESSION['userdata']->is_admin == 's' || $_SESSION['userdata']->is_admin == 't')
		{
			$adm="t";
		}else{
			$adm="f";
		}
		// =================================
		//= cek cek apakah salary sudah diberikan
		$x = $base->dbGetOne("select totalgaji from p_person_salary where pid='$pid' and bulan='$bln' and tahun='$thn'");			 
		if($x!=0){	// record udah ada
			$salary = "udah";
		}else{
			$salary = "belum";
		}				 
		//=================================
		// cek apakah timesheet sudah=1 di approve atau belum=0 =======================
		//$rs_cek = $base->dbGetOne("select * from p_person_timesheet where is_overtime='f' and pid='$pid' and bulan='$bln' and tahun='$thn'");
		$rs_cek = $base->dbGetOne("select * from p_person_timesheet_approved where is_overtime='f' and pid='$pid' and periode='$bln' and periodetahun='$thn'");
		//						$rs_cek_count = $rs_cek->RecordCount();
		if($rs_cek!=0){
			$checkbox = "checked";
		}else if($salary=="udah" && $rs_cek==0){
			$checkbox = "checked";
		}else{
			if($adm=="t"){
				$disabled_chk = "";
			}else if($adm=="f"){
				$disabled_chk = "disabled";
			}
			$checkbox = "";
		}
		//=====

		if($present=="Y"){
			$radio_checked_yes="checked";
			$radio_checked_no="";
		}else{
			$radio_checked_yes="";
			$radio_checked_no="checked";
		}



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


		if($stat=="E"){
			if($checkbox=="checked"){
				$ptedit = "person_timesheet";
			}else{
				$ptedit = "person_timesheet_tmp";
			}
			$act = "Edit";
			$sql = "select lid from $ptedit where pid='$pid' and is_overtime='f' and tanggal='$tgl' and bulan='$bln' and tahun='$thn'";
			$rs = $base->db->execute($sql);
			$lid = $rs->fields['lid'];

		}else if($stat=="I"){	
			// lid default = kosong
			//$lid = $base->dbGetOne("select lid from emp where pid='$pid'");			
			$lid = '0';
			$act = "Add";
		}

		$sql_location = "select lname, lid from p_location";
		$rs_location = $base->db->Execute($sql_location);
		$sql_tmp = "select lname from p_location where lid='".intval($lid)."'";//die($sql_tmp);
		$rs_lid_tmp = $base->dbGetOne($sql_tmp);
    

		$tpl->assign(array(
					'MESSAGE'	=> $msg,
					'VPID'		=> $pid,
					'VNAMA'		=> $name,
					'VTANGGAL'=> $tgl,
					'VBULAN'	=> $bln,
					'VBLNSTR'	=> $d->namabulan[$bln],
					'VTAHUN'	=> $thn,
          'VSTRPERIODE' => $d->namabulan[$pbln],
					'VPERIODE'=> $pbln,
					'VPERIODETAHUN'			=> $pthn,
					'LOCATION_MENUITEM'	=> $rs_location->GetMenu('lid', $rs_lid_tmp, false, false, 0, " class='textbox' {DISABLED}"),
					'VDUR'							=> $dur,
					'VLIBUR'	=> $hari_libur,
					'VSTAT' 	=> $stat,
					'VACT'		=> $act,
					'VJUMLAH' => $jumlah,
					'TITLE'		=> "Effective Work",
					'VRADIO_CHECKED_YES'=> $radio_checked_yes,
					'VRADIO_CHECKED_NO'	=> $radio_checked_no,
					'VBUTTON'		=> $vbutton,
					'DISABLED'	=> $disabled,
					'VCHECKED'	=> $checkbox
					));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_tambah_efwork($base){/*{{{*/
    //$base->db->debug = true;
		$lid = $this->get_var("lid");	
		$pst = $this->get_var("pst");
		$libur= $this->get_var("libur");
		$pid= $this->get_var("pid");
		$tgl= $this->get_var("tgl");
		$bln= $this->get_var("bln");
		$thn= $this->get_var("thn");
		$pbln= $this->get_var("pbln");
		$pthn= $this->get_var("thn");
		$stat = $this->get_var("stat");
		$checkbox= $this->get_var("checkbox");
		$swh = $base->dbGetOne("SELECT value FROM p_workhours");

		if($lid==""){
			$lid = "0";
		}

		$sql_loc = "select bonus from p_location where lid='$lid'";
		$rs_loc = $base->db->execute($sql_loc);
		$rs_loc_count = $rs_loc->RecordCount();
		if($rs_loc_count!=0){
			$persentasi = $rs_loc->fields['bonus'];
		}else{
			$persentasi = "0";
		}

		if($stat=="E"){
			if($checkbox=="checked"){
				$tableName = "person_timesheet";
			}else{
				$tableName = "person_timesheet_tmp";
			}

			if($pst == "1"){
				$sql_update = "update $tableName set jumlah='$pst', lid='$lid', persentase='$persentasi', jumlahwh='$swh' where pid='$pid'	and is_overtime='f' and tanggal='$tgl' and bulan='$bln' and tahun='$thn' and periode='$pbln' and periodetahun='$pthn'";
			}else{
				$sql_update = "delete from $tableName where pid='$pid' and is_overtime='f' and tanggal='$tgl' and bulan='$bln' and tahun='$thn' and periode='$pbln' and periodetahun='$pthn'";
			}

			$rs_update = $base->db->execute($sql_update);

			if($rs_update){
				$tpl = $base->getMessagePage("<script language='JavaScript'>window.alert('Update Success');window.close();window.opener.location.reload();</script>");
			}else{
				$tpl = $base->getMessagePage("<script language='JavaScript'>window.alert('Update Failed');window.close();window.opener.location.reload();</script>");
			}
		}else if($stat=="I"){
			if($pst == "1"){
				if($checkbox=="checked"){
					$sql_insert = "insert into p_person_timesheet (ptsid, pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun, persentase, jumlahwh) values 
						(nextval('public.p_person_timesheet_ptsid_seq'::text),
						 '$pid',
						 '$bln',
						 'f',
						 '$pst',
						 '$lid',
						 '$thn',
						 '$tgl',
						 '$pbln',
						 '$pthn',
						 '$persentasi',
						 '$swh'
						)";
				}else{
					$sql_insert = "insert into p_person_timesheet_tmp (pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun, persentase, jumlahwh) values 
						('$pid',
						 '$bln',
						 'f',
						 '$pst',
						 '$lid',
						 '$thn',
						 '$tgl',
						 '$pbln',
						 '$pthn',
						 '$persentasi',
						 '$swh'
						)";
				}		
				$rs_insert = $base->db->execute($sql_insert);
			}else{	// kalo yang dichecklist yang 'N'/'Standby', maka jangan dimasukkin ke dalem database
				$rs_insert = true;
			}
      //die('TESTAH');

			/*echo $sql_insert;
				die;*/
			if($rs_insert){
				$tpl = $base->getMessagePage("<script language='JavaScript'>window.alert('Add Success');window.close();window.opener.location.reload();</script>");
			}else{
				$tpl = $base->getMessagePage("<script language='JavaScript'>window.alert('Add Failed');window.close();window.opener.location.reload();</script>");
			}
		}		
		$this->tpl = $tpl;	
	}/*}}}*/

	function sub_approve_present($base){/*{{{*/
		//$base->db->debug = true;
    $tpl = $base->_get_tpl("payroll_testapprove.html");
		$ok = $this->get_var("ok");		
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		if(empty($ok)) 
				die('<script language="javascript">
						alert(\'Please Checklist Status Data Employee TimeSheet !\');
						window.location.replace(\'?mod=payroll_efwork&cmd=list_efwork&bulan='.$bulan.'&tahun='.$tahun.'\');
					</script>
					');
		$key_bulan = $bulan;
		$key_tahun = $tahun;

		// tanggal akhir bulan ini:
		loadClass("akun");
		$akun = new akun();
		$tgl_akhir = $akun->get_jumlah_hari_bulan_ini($bulan, $tahun);
		$arr_tgl = array();
		for($i = 1; $i <= $tgl_akhir; $i++){
			$arr_tgl[$i] = true;
		}
    
		$base->db->beginTrans();

		//		$base->db->BeginTrans();
		foreach($ok as $k=>$v){
			$pid = $k;
			$key_pid = $pid;
			$sql = "select * from p_person_timesheet_tmp where pid='$pid' and is_overtime='f'
				and bulan='$bulan' and tahun='$tahun' and periode='$bulan' and periodetahun='$tahun'";
			$rs = $base->db->execute($sql);

			unset($tgl_tmp);
			$tgl_tmp = array();
			$tgl_tmp = $arr_tgl;

			if(!$rs->EOF){
				while(!$rs->EOF){
					$npid = $rs->fields['pid'];
					$nbulan = $rs->fields['bulan'];
					$nis_overtime = $rs->fields['is_overtime'];
					$njumlah = $rs->fields['jumlah'];
					$nlid = $rs->fields['lid'];
					$ntahun = $rs->fields['tahun'];
					$ntanggal = $rs->fields['tanggal'];
					$nperiode = $rs->fields['periode'];
					$nperiodetahun = $rs->fields['periodetahun'];
					$npersentase = $rs->fields['persentase'];
					$njumlahwh = $rs->fields['jumlahwh'];

					if($njumlah == 1){
						// tanggal ini udah ada recordnya
						$tgl_tmp[$ntanggal] = false;

						$sql_insert = "insert into p_person_timesheet(ptsid, pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun /*, persentase*/, jumlahwh) values 
							(nextval('public.p_person_timesheet_ptsid_seq'::text),
							 '$npid',
							 '$nbulan',
							 'f',
							 '$njumlah',
							 '$nlid',
							 '$ntahun',
							 '$ntanggal',
							 '$nperiode',
							 '$nperiodetahun',
							 --'$npersentase',
							 '$njumlahwh'
							)";
						$rs_insert = $base->db->execute($sql_insert);
						if(!$rs_insert){
							$ok=false;
							break;
						}else if($rs_insert){
							$ok=true;
						}
					}elseif($njumlah == 0){
						$tgl_tmp[$ntanggal] = true;
					}

					if($ok){
						$sql_delete = "delete from p_person_timesheet_tmp where pid='$key_pid' and is_overtime='f' and bulan='$key_bulan' and tahun='$key_tahun'";
						$rs_delete = $base->db->execute($sql_delete);
						if($rs_delete){
							$delete = "Success";
						}else{
							$delete = "Failed";
						}	
					}else{
						break;
					}
					
					$rs->MoveNext();
				}
			}
			if($ok){
				// update recordnya di tabel timesheet approved
				$sql_approved = "insert into p_person_timesheet_approved
					(
					 ptsa, pid, periode, periodetahun, is_overtime, approved
					)
					values
					(
					 nextval('public.p_person_timesheet_approved_ptsa_seq'::text), 
					 '$pid', '$bulan', '$tahun', 'f', 't'
					)";
				$rs_approved = $base->db->Execute($sql_approved);
				#$base->db->rollbackTrans();die('TESTER');
				if($rs_approved){
					$berhasil = "Success";
					$base->db->commitTrans();
				}else{
					$berhasil = "Failed";
					$base->db->rollbackTrans();
				}
			}else{
				$base->db->rollbackTrans();
				$berhasil = "Failed";
			}
		}

		echo "<script language=\"javascript\">window.alert('Save " . $berhasil . "'); window.location.replace('?mod=payroll_efwork&cmd=list_efwork_person&bulan=$key_bulan&tahun=$key_tahun'); </script>";	
	}/*}}}*/

	// function dibawah dipindah dulu keatas
	/* 	function sub_act_approve_present($base, $pid, $bulan, $tahun){
			$gagal=0;
			$berhasil=0;
			$key_pid = $pid;
			$key_bulan = $bulan;
			$key_tahun = $tahun;
			$sql = "select * from p_person_timesheet_tmp where pid='$pid' 
			and bulan='$bulan' and tahun='$tahun' and periode='$bulan' and periodetahun='$tahun'";
			$rs = $base->db->execute($sql);

			while(!$rs->EOF){
			$npid = $rs->fields['pid'];
			$nbulan = $rs->fields['bulan'];
			$nis_overtime = $rs->fields['is_overtime'];
			$njumlah = $rs->fields['jumlah'];
			$nlid = $rs->fields['lid'];
			$ntahun = $rs->fields['tahun'];
			$ntanggal = $rs->fields['tanggal'];
			$nperiode = $rs->fields['periode'];
			$nperiodetahun = $rs->fields['periodetahun'];
			$npersentase = $rs->fields['persentase'];
			$njumlahwh = $rs->fields['jumlahwh'];

			$sql_insert = "insert into p_person_timesheet(ptsid, pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun, persentase, jumlahwh) values 
			(nextval('public.p_person_timesheet_ptsid_seq'::text),
			'$npid',
			'$nbln',
			'f',
			'$njumlah',
			'$nlid',
			'$nthn',
			'$ntgl',
			'$npbln',
			'$npthn',
			'$npersentase',
			'$njumlahwh'
			)";
			$rs_insert = $base->db->execute($sql_insert);
			if(!$rs_insert){
			$gagal++;
			}else if($rs_insert){
			$berhasil++;
			}
			$rs->MoveNext();
			$sql_delete = "delete from p_person_timesheet_tmp where pid='$key_pid' and bulan='$key_bulan' and tahun='$key_tahun'";
			$rs_delete = $base->db->execute($sql_delete);
			if($rs_delete){
			$delete = "Okeh";
			}else{
			$delete = "Gagal";
			}

			}
			echo "<script language='JavaScript'>window.alert('Add Success = " . $berhasil . " and Add Failed = " . $gagal . "\n and Delete Temporary = " . $delete . "');window.close();window.opener.location='?mod=payroll_efwork';</script>";
	/* 		$tpl = $base->getMessagePage("<script language='JavaScript'>window.alert('Add Success = " . $berhasil . " and Add Failed = " . $gagal . "\n and Delete Temporary = " . $delete . "');window.close();window.opener.location='?mod=payroll_efwork';</script>");		
	$this->tpl = $tpl;
	}
	 */	
}
?>
