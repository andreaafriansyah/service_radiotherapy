<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class efwork extends Payroll {
	var $tpl = "";
	var $modname = "efwork";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function efwork(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("efwork: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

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
//==========================================================================================		
//di bwh ini adalah sql untuk menampilkan person yg 
		if($counter == 0){
			$sql_o = "select pid from person_komponen where kopid='8'";
			$sql = "select pid, name_real from person where pid IN (" . $sql_o . ") order by pid ";
		}else if($counter > 0){
			$sql_o = "select pid from person_komponen where pid IN (" . $sql_emp . ") and kopid='8'";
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
		$last_bulan= strftime("%m",mktime (0,0,0,($bulan-1), $bulan, $tahun));
		$lastmonth = strftime("%B",mktime (0,0,0,$bulan-1, $bulan, $tahun));
		$thismonth = strftime("%B",mktime(0,0,0,$bulan, $bulan, $tahun));
		$sisa_hari = $tgl_akhir_bln - 15;
		
		$tpl->defineDynamicBlock('row');
		$tpl->assign('BLN', "<td colspan=\"$tgl_akhir_bln\"><font color=\"#FFFFFF\"><strong>$thismonth</strong></font></td>");
		$now_bulan= strftime("%m",mktime (0,0,0,$bulan, $bulan, $tahun));
		
 						$sql_libur  = "select distinct(tanggal) from calendar where date_part('year', tanggal)='$tahun'";
						$sql_libur .= " and date_part('month', tanggal) ='$bulan'";
//						$sql_libur = $sql_libur . " and date_part('day', tanggal) ='$j'";
						$rs_libur  = $base->db->execute($sql_libur);
				
				$warna =array();
				$hari_libur =array();
						while(!$rs_libur->EOF){
								$x=substr($rs_libur->fields['tanggal'],8,2);
								$warna[$x] = "bgcolor=\"#CCCCCC\"";
								$hari_libur[$x]="t";
								$rs_libur->movenext();
						}
	
	if ($rs->EOF)
		{
			$tpl->assign('row','');
		}else{
				
			while(!$rs->EOF){
				$tgl = "";$checked = "";$tot=0;$vpresent="";$is_ot="";
				$pid = $rs->fields['pid'];
				$name = $rs->fields['name_real'];
// 
				for($i=1; $i<=$tgl_akhir_bln; $i++){
						$present ="";
						$j = $i;
						if(strlen($j)==1){
							$j="0".$j;
						}						
						$j = $i;
						
						
						$sql_present = "select jumlah from person_timesheet where is_overtime='f' and pid='$pid' and tanggal ='$i' and bulan='$bulan' and tahun='$tahun'";
						$rs_present  = $base->db->execute($sql_present);					
						$jumlah=$rs_present->fields['jumlah'];			
 						$rs_ot_count = $rs_present->RecordCount();
 						
						if($rs_ot_count > 0){
							$stat="E";		
							if($jumlah==1){
									$present = "Y";
									$tot++;
							}else if($is_ot==0){
									$present = "N";
							}
						}else{
							$stat="I";
							$present = "N";
						}
 						
//chek supervisor or admin ========
								   if($_SESSION['userdata']->is_admin == 's' || $_SESSION['userdata']->is_admin == 't')
									 {
										$disabled_chk = "";
									 	$color = "#F5F5F5";
									 }else{
										$disabled_chk = "disabled";
										$color = "#F5F5F5";
									 }
// =================================							
									if($hari_libur[$i]==""){
										$hari_libur[$i]="f";
									}
									$tgl .= "<td $warna[$j]>
											<a href='?mod=payroll_efwork_popup&cmd=tambah_efwork&pid=$pid&name=$name&tanggal=$i&bulan=$bulan&tahun=$tahun&hari_libur=$hari_libur[$j]&present=$present&jumlah=$jumlah&stat=$stat&checkbox={VCHECKED}' 
											onclick=\"NewWindow(this.href,'','500','250');return false;\">$j
											</a></td>\n";

							$vpresent .= "<td rowspan=\"2\" $warna[$j]><div align=\"center\">$present</div></td>";
							}				
/* 							if($hit > 0){
								$checked = "checked";
							}else{
								$checked = "";
							}
 */				 		
							$vtot = "<td rowspan=\"3\"><div align=\"center\">$tot</div></td>";							
							$cekbok = "<input name=\"checkbox\" type=\"checkbox\" value=\"checkbox\" {VCHECKED} {VDISABLED_CHK}>";	
							$vcekbok = "<td rowspan=\"3\"><div align=\"center\">$cekbok</div></td>";
/* 							if($tot > 0){
									$vchecked = "checked";
							}else{
									$vchecked = "";
							}
 */							

			$tpl->assignDynamic('row',array(
				'PID'		=> $nik,
				'VNIK'		=> $base->dbGetOne("select nik from emp where pid='$pid'"),
				'VNAMA'		=> $name,
				'TGL'		=> $tgl,
				'VIS_OT'	=> $vpresent,
				'VTOTAL'	=> $vtot,
				'VCEKBOK'	=> $vcekbok,
				'VCHECKED'	=> $vchecked,
				'VDISABLED_CHK'	=> $disabled_chk,
				'VPRESENT'	=> $present,
				'VHIDE' => "<input type=\"hidden\" name=\"checkbox\" value=\"$vchecked\">"

				
				));
			$tpl->parseConcatDynamic("row");
			$rs->moveNext();
		}}
			$tpl->assign('T', $x);
// ==============================================================================================	
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*
	*	function sub_detail_timesheet_person
	*	buat nampilin halaman yang berisi detail timesheet dari seorang person
	*/
	function sub_tambah_efwork($base){
		$tpl = $base->_get_tpl("payroll_inputefwork.html");
		
		$pid = $this->get_var("pid");
		$name = $this->get_var("name");
		$tgl = $this->get_var("tanggal");
		$bln = $this->get_var("bulan");
		$thn = $this->get_var("tahun");
		$pbln = $this->get_var("bulan");
		$pthn = $this->get_var("tahun");
		$hari_libur = $this->get_var("hari_libur");
		$stat = $this->get_var("stat");
		$checkbox = $this->get_var("checkbox");
		$present = $this->get_var("present");
		$jumlah = $this->get_var("jumlah");
		
		if($stat=="E"){
			$act="Edit";
		}else{
			$act="Input";
		}
		
		if($present=="Y"){
			$radio_checked_yes="checked";
			$radio_checked_no="";
		}else{
			$radio_checked_yes="";
			$radio_checked_no="checked";
		}
		
		if(($checkbox=="checked") && ($_SESSION['userdata']->is_admin == 'f')){
/*  				$tpl = $base->getMessagePage("<script language='JavaScript'>window.alert('Unauthorized...!');window.close();</script>");			
 */ 				
 					$vbutton = "<input type=\"button\" name=\"ins\" value=\"Close\" class=\"buttons\" onClick=\"window.close();\">";
					$msg = "Unauthorized";
					$disabled = "disabled";
		}else{
					$vbutton = "<input type=\"submit\" name=\"ins\" value=\"Save\" class=\"buttons\" onClick=\"\">";
					$msg = "";
					$disabled = "";
		}
 		$sql_location = "select lname, lid from location";
		$rs_location = $base->db->Execute($sql_location);
		$sql_tmp = "select lname from location";
		$rs_lid_tmp = $base->db->Execute($sql_tmp);

		$tpl->assign(array(
					'MESSAGE'	=> $msg,
					'VPID'	=> $pid,
					'VNAMA'	=> $name,
					'VTANGGAL'	=> $tgl,
					'VBULAN'	=> $bln,
					'VTAHUN'	=> $thn,
					'VPERIODE'	=> $pbln,
					'VPERIODETAHUN'	=> $pthn,
					'LOCATION_MENUITEM'	=> $rs_location->GetMenu('lid', $rs_lid_tmp->fields[0], true, false, 0, " class='textbox' {DISABLED}"),
					'VDUR'					=> $dur,
					'VLIBUR' => $hari_libur,
					'VSTAT' => $stat,
					'VACT'	=> $act,
					'VJUMLAH' => $jumlah,
					'TITLE'	=> "Effective Work",
					'VRADIO_CHECKED_YES' => $radio_checked_yes,
					'VRADIO_CHECKED_NO' => $radio_checked_no,
					'VBUTTON'		=> $vbutton,
					'DISABLED'	=> $disabled
					));
		
		$this->tpl = $tpl;
	}
	
	function sub_act_tambah_efwork($base){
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
		$swh = 8;
			
		$sql_loc = "select bonus from location where lid='$lid'";
		$rs_loc = $base->db->execute($sql_loc);
		$rs_loc_count = $rs_loc->RecordCount();
		if($rs_loc_count!=0){
			$persentasi = $rs_loc->fields['bonus'];
		}else{
			$persentasi = "0";
		}
		
		 		
		if($stat=="E"){
					$sql_update  = "update person_timesheet set jumlah='$pst', lid='$lid', persentase='$persentasi', jumlahwh='$wh' where pid='$pid'	and tanggal='$tgl' and bulan='$bln' and tahun='$thn' and periode='$pbln' and periodetahun='$pthn'";
					$rs_update = $base->db->execute($sql_update);
								if($rs_update){
								$tpl = $base->getMessagePage("<script language='JavaScript'>window.alert('Update Success');window.close();window.opener.location='?mod=payroll_efwork';</script>");
					  		}else{
								$tpl = $base->getMessagePage("<script language='JavaScript'>window.alert('Update Failed');window.close();window.opener.location='?mod=payroll_efwork';</script>");
					 			}
		}else if($stat=="I"){
			$sql_insert = "insert into person_timesheet (ptsid, pid, bulan, is_overtime, jumlah, lid, tahun, tanggal, periode, periodetahun, persentase, jumlahwh) values 
						(nextval('public.person_timesheet_ptsid_seq'::text), 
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
							'$wh'
							)";
		$rs_insert = $base->db->execute($sql_insert);
		/*echo $sql_insert;
		die;*/
		if($rs_insert){
			$tpl = $base->getMessagePage("<script language='JavaScript'>window.alert('Add Success');window.close();window.opener.location='?mod=payroll_efwork';</script>");
  		}else{
			$tpl = $base->getMessagePage("<script language='JavaScript'>window.alert('Add Failed');window.close();window.opener.location='?mod=payroll_efwork';</script>");
 			}}		
		$this->tpl = $tpl;	
	}
	
}
?>
