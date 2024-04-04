<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('calendar_jl');
loadClass('akun');

class calendar extends Payroll {
	var $tpl = "";
	var $modname = "calendar";
	var $page_msg = "";

	//parameter 'base' is a caller class that extends base class
	function calendar(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("location: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("location: no submenu '$submenu' function");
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
		else return $this->sub_list_calendar($base);
	}/*}}}*/

	function sub_old_list_calendar($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_calendar.html");

		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");

		if($tahun == ""){
			$tahun = Date("Y");
		}

		$d = new DateParse();

		$tpl->Assign(array(
					'TITLE'					=> $base->getLang("List Of Holiday"),
					'BULAN'					=> $base->getLang("Month"),
					'TAHUN'					=> $base->getLang("Year"),
					'BULAN_MENUITEM'=> $d->get_combo_option_month($bulan),
					'TAHUN_MENUITEM'=> $d->get_combo_option_year($tahun, $tahun-10, $tahun+10),

					'VBULAN'				=> $bulan,
					'VTAHUN'				=> $tahun,

					'TITLE1'				=> $base->getLang('List Holiday'),
					'TANGGAL'				=> $base->getLang("Date"),
					//'KETERANGAN'		=> $base->getLang("Keterangan")
					));

		$sql = "select distinct(tanggal) from p_calendar where date_part('year', tanggal)='$tahun'";

		if($bulan != ""){
			$sql = $sql . " and date_part('month', tanggal) = '$bulan'";
		}

		$sql = $sql . " order by tanggal";

		$tpl->defineDynamicBlock('row');

		$rs = $base->db->Execute($sql);

		if($rs->EOF){
			$tpl->assign('row', '');
		}else{
			while(!$rs->EOF){
				$tpl->assignDynamic('row', array(
							'VTANGGAL'	=> $d->isodate2string($rs->fields['tanggal']),
							'VTANGGAL2'	=> $rs->fields['tanggal']
							));

				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}

		$this->tpl = $tpl;
	}/*}}}*/

	/* nge-chek ke db, apakah libur untuk sabtu-minggu udah dimasukkin ato belom,
		 kalo belom, maka dimasukkin langsung ke db
	 */
	function assignSabtuMinggu($base){/*{{{*/
		$tahun = $this->get_var("tahun");
		if($tahun == ""){
			return false;
		}else{
			for($i=1; $i <= 12; $i++){
				$tmp = $this->countSabtuMinggu($i, $tahun);
				$jmlh = $tmp['jmlh_lbr'];
				$tglnya = $tmp['tglnya'];
				for($x=0; $x<$jmlh; $x++){
					$tmp2 = $tahun.'-'.$i.'-'.$tglnya[$x];
					if($base->dbGetOne("select cid from p_calendar where tanggal='$tmp2'")==''){
						$ok = $base->db->Execute("insert into p_calendar(tanggal) values('$tmp2')");
					}
				}
			}
		}
	}/*}}}*/

	//	ngitung jumlah hari sabtu & minggu dlm 1 bln
	function countSabtuMinggu($bulan, $tahun){/*{{{*/
		$akun = new akun();
		$jmlh_hr = $akun->get_jumlah_hari_bulan_ini($bulan, $tahun);
		$jmlh_lbr = 0;			// jmlh hr sabtu & minggunya
		$tglnya = array();	// tanggal hr sabtu & minggunya
		for($i=1; $i<=$jmlh_hr; $i++){
			$arr = getdate(mktime(0, 0, 0, $bulan, $i, $tahun));
			if($arr['wday'] == 0 || $arr['wday'] == 6){	// sabtu / minggu
				$tglnya[] = $i;
				$jmlh_lbr++;
			}
		}
		return array('jmlh_lbr'=>$jmlh_lbr, 'tglnya'=>$tglnya);
	}/*}}}*/

	// dlm format year-month-date (2004-07-23)
	// apabila parameter yang dipassing merupakan hari sabtu/minggtu, maka return nya "true"
	function checkSM($tgl){/*{{{*/
		$tmp = explode("-", $tgl);
		$tmp2 = getdate(mktime(0, 0, 0, $tmp[1], $tmp[2], $tmp[0]));
		if($tmp2['wday'] == 0 || $tmp2['wday'] == 6){
			return true;
		}
		else{
			return false;
		}
	}/*}}}*/

	// format $tgl = 2004-04-22
	function getDayName($tgl){/*{{{*/
		$tmp = explode("-", $tgl);
		$tmp2 = getdate(mktime(0, 0, 0, $tmp[1], $tmp[2], $tmp[0]));
		$d = new DateParse();
		return $d->namahari[$tmp2['wday']];
	}/*}}}*/
	
	function sub_list_calendar($base){/*{{{*/
		// check, apakah hari libur default (sabtu & minggu) sudah di assign ato belum;
		$this->assignSabtuMinggu($base);

		$tpl = $base->_get_tpl("payroll_new_calendar.html");

		for($i=1; $i<=12; $i++){
			$tpl->defineDynamicBlock('row'.$i);
		}

		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");

		if($tahun == ""){
			$tahun = Date("Y");
		}

		$d = new DateParse();

		$tpl->Assign(array(
					'TITLE'					=> $base->getLang("List Of Holiday"),
					'BULAN'					=> $base->getLang("Month"),
					'TAHUN'					=> $base->getLang("Year"),
					'BULAN_MENUITEM'=> $d->get_combo_option_month($bulan),
					'TAHUN_MENUITEM'=> $d->get_combo_option_year($tahun, $tahun-6, $tahun+10),

					'VBULAN'				=> $bulan,
					'VTAHUN'				=> $tahun,

					'TITLE1'				=> $base->getLang('List Holiday'),
					'TANGGAL'				=> $base->getLang("Date"),
					//'KETERANGAN'		=> $base->getLang("Keterangan")
					));


		//dibawah ini adalah u/ menentukan jumlah libur terbanyak 
		//=============================================================
		$jml_awal="0";
		for($h=1; $h<=12; $h++){
			if(strlen($h)==1){
				$h="0".$h;
			}
			$sqlj = "select distinct(tanggal) from p_calendar where date_part('year', tanggal)='$tahun'";
			$sqlj = $sqlj . " and date_part('month', tanggal) ='$h'";
			$rsj=$base->db->Execute($sqlj);
			$jml_akhir=$rsj->RecordCount();

			if($jml_akhir > $jml_awal){
				$jml_awal = $jml_akhir;	
			}
		}
		$ja	= $jml_awal;
		$tpl->assign('JA', $ja);
		//==============================================================

		for($i=1; $i<=12; $i++){
			$bln = "0" . $i;
			$sql = "select distinct(tanggal) from p_calendar where date_part('year', tanggal)='$tahun'";
			$sql = $sql . " and date_part('month', tanggal) = '$bln'";
			$sql = $sql . " order by tanggal";

			$rs = $base->db->Execute($sql);	
			$jum_libur=$rs->RecordCount(); 
			if($ja!=0){	
				if($jum_libur==0){
					for($p=1; $p<=$ja; $p++){
						$tpl->assignDynamic('row'.$i, array(
									'VTANGGAL'.$i	=> "&nbsp;",
									'TDELETE'		=> ""
									));
						$tpl->parseConcatDynamic('row'.$i);
					}
				}else{
					for($p=1; $p<=$ja; $p++){
						if(!$rs->EOF){
							$tgl_db = $rs->fields['tanggal'];
							$tgl2 = strftime("%d %B %Y",strtotime(($rs->fields['tanggal'])));
							$tgl = strftime("%e", strtotime(($rs->fields['tanggal'])));
							$tombol_delete="";
							//										<input type=\"button\" name=\"Submit\" value=\"D\" class=\"buttons\" title=\"Delete $tgl2 from Holiday\"
							//										onClick=\"if(window.confirm('Delete $tgl2 from holiday?')){document.location='?mod=payroll_calendar&cmd=delete_calendar&tanggal=$tgl2';}; return false;\">
							//									   ";
							if($this->checkSM($rs->fields['tanggal'])){
								$onClick = "window.alert('You Can\'t Delete $tgl2, Because It Is Sunday Or Saturday');return false;";
								$color = "red";
							}else{
								// check, apakah tanggal ini sudah lewat atau belum, kalo sudah lewat, maka engga bisa didelete
								$udah_lewat = $base->dbGetOne("select to_timestamp('$tgl_db', 'YYYY-MM-DD') < current_date");
								if($udah_lewat == "t") {
									$onClick = "window.alert('You Can\'t Delete $tgl2, Because It Is Already Passed');return false;";
									$color = "black";
								} else {
									$onClick = "if(window.confirm('Delete $tgl2 from Holiday?')){document.location='?mod=payroll_calendar&cmd=delete_calendar&tanggal=$tgl_db';};return false;\"";
									$color = "green";
								}
							}
							$display = $this->getDayName($rs->fields['tanggal']) . ", $tgl2";
							$tpl->assignDynamic('row'.$i, array(
										'VTANGGAL'.$i	=> "<a href=\"\" onclick=\"$onClick\" title=\"$display\"><font size=\"2\" color=\"$color\">$tgl</font></a>",
										'TDELETE'			=> $tombol_delete
										));
						}else{
							$tpl->assignDynamic('row'.$i, array(
										'VTANGGAL'.$i	=> "&nbsp;",
										'TDELETE'		=> ""
										));
						}
						$tpl->parseConcatDynamic('row'.$i);
						$rs->moveNext();
					}
				}
			}else{
				//	assignDynamic u/ libur belum diset/input pd thn yg dipilih - ddn
				$tpl->assignDynamic('row'.$i, array(
							'VTANGGAL'.$i	=> "",
							'TDELETE'		=> ""
							));
			}
		}

		$this->tpl = $tpl;

	}/*}}}*/

	function sub_add_calendar($base){/*{{{*/
		define('URL_APPEND', '?mod=payroll_calendar_popup&cmd=add_calendar&status=add_day');
		define('URL_REDIRECT_APPEND', '?mod=payroll_calendar_popup&cmd=add_calendar&status=change_month_year');

		$tpl = $base->_get_tpl("payroll_inputcalendar.html");
		$d = new DateParse;

		$tpl->defineDynamicBlock('row');

		$tpl->assign(array(
					'TITLE'			=> $base->getLang("Pilih Tanggal"),
					'TITLE1'		=> $base->getLang("Input New Hoilday"),
					'TANGGAL'		=> $base->getLang("Tanggal"),
					'KETERANGAN'=> $base->getLang("Keterangan")
					));


		if($this->get_var('status') == ""){		// deklarasi session buat pertama kalinya
			$_SESSION['time_s'] = array();
			$tpl->assign('row', '');
		}else{
			if($this->get_var('status') == "add_day"){
				//$num = @intval($this->get_var('num'));
				$tanggal = array();
				$tanggal['hari'] = $this->get_var('currDay');
				$tanggal['bulan'] = $this->get_var('currMonth');
				$tanggal['tahun'] = $this->get_var('currYear');

				foreach($_SESSION['time_s'] as $k=>$v){
					if(($tanggal['hari'] == $v['hari']) && ($tanggal['bulan'] == $v['bulan']) && ($tanggal['tahun'] == $v['tahun'])){
						$found = true;
						break;
					}
				}

				if(!$found){	//insert if not inside
					// check dulu, apakah tanggal ini sudah lewat atau belom
					$tgl_db = $tanggal['tahun'] . '-' . $tanggal['bulan'] . '-' . $tanggal['hari'];
					$sql_lewat = "select to_timestamp('$tgl_db', 'YYYY-MM-DD') < current_date";
					$lewat = $base->dbGetOne($sql_lewat);
					if($lewat == "t") {
						$message = "The Date You've Entered is Already Passed, You Can't Enter The Day That Already Passed";
					} else {
						$_SESSION['time_s'][] = $tanggal;
					}
				}

			}else if($this->get_var('status') == "remove_day"){
				$num = $this->get_var('num');
				unset($_SESSION['time_s'][$num]);
			}
		}
		foreach($_SESSION['time_s'] as $k=>$v){
			$tpl->assignDynamic('row', array(
						'VTANGGAL'	=> $d->isodate2string($v['tahun']."-".$v['bulan']."-".$v['hari']),
						'VNUM'			=> $k
						));
			$tpl->parseConcatDynamic('row');
		}

		if(count($_SESSION['time_s']) == 0){
			$tpl->assign('row', '');
			$tpl->assign(array(
						'DISABLED'	=> $base->getLang('disabled')
						));
		}

		$kalender = new calendar_jl;

		$tahun = $this->get_var("currYear");
		$key_tahun = $tahun;
		$tahun == ""?$tahun = Date("Y"):false;


		$bulan = $this->get_var("currMonth");
		$bulan == ""?$bulan = Date("n"):false;

		$hari = $this->get_var("currDay");
		$hari == ""?$hari = Date("j"):false;

		$tpl->Assign(array(
					'MESSAGE'		=> $message,
					'CALENDAR'	=> $kalender->mkCalendar($tahun, $bulan, $hari),
					'KEY_TAHUN' => $key_tahun
					//'VTANGGAL'	=> $d->isodate2string($tahun."-".$bulan."-".$hari)
					));

		$this->tpl=$tpl;
	}/*}}}*/

	function sub_act_add_calendar($base){/*{{{*/
		//$base->db->debug = true;
    $key_tahun= $this->get_var("key_tahun");
		foreach($_SESSION['time_s'] as $k=>$v){
			$tanggal = $v['tahun']."-".$v['bulan']."-".$v['hari'];


			$sql_check = "select * from p_calendar where tanggal='$tanggal'";
			$rs_check = $base->db->Execute($sql_check);
			$exist = $rs_check->RecordCount();
			if($exist!=0){
				$pesan = "Some Holiday are Exist and Has Been Update";
			}else{
				$pesan = "New Holiday Has Been Entered";
			}
			//echo	"$tanggal";
			$sql = "insert into p_calendar(cid, tanggal) values(nextval('public.p_calendar_cid_seq'::text),'$tanggal')";
			$rs = $base->db->Execute($sql);
		}
		echo "<script>window.alert('$pesan'); window.opener.location='?mod=payroll_calendar&cmd=list_calendar&tahun=$key_tahun';window.close(); </script>";	
    
		//		$this->sub_list_calendar($base);
	}/*}}}*/

	function sub_dummy($base){/*{{{*/
		$tanggal = "14 December 2004";

		$res = $base->dbGetOne("select $tanggal < current_date");
		echo	"res = $res";
	}/*}}}*/

	function sub_delete_calendar($base){/*{{{*/
		$tanggal = $this->get_var('tanggal');

		// check dulu, apakah tanggal ini sudah lewat atau belom, kalau sudah lewat, maka tanggal ini tidak bisa dihapus lagih
		$sql_res = "select to_timestamp('$tanggal', 'YYYY-MM-DD') < current_date";
		$result = $base->dbGetOne($sql_res);

		if($result == "t"){	// tanggal sudah lewat
			echo	"<script language=\"JavaScript\">\n" . 
						"window.alert('You Can\'t Delete This Date, Because It Is Already Passed');\n" . 
						"document.location='?mod=payroll_calendar';" .
						"</script>";
		} else {	// tanggal belum lewat
			// check, apakah ini merupakan hari sabtu / minggu
			if($this->checkSM($tanggal)) {
				echo	"<script language=\"JavaScript\">\n" . 
							"window.alert('You Can\'t Delete This Date, Because It Is Sunday Or Saturday');\n" . 
							"document.location='?mod=payroll_calendar';" .
							"</script>";
			} else {
				$sql = "delete from p_calendar where tanggal='$tanggal'";
				$base->db->Execute($sql);
				$this->sub_list_calendar($base);
			}
		}
	}/*}}}*/

	//End of Modul Calendar	
	//==========================================
	function hitung_hari_terbanyak(){/*{{{*/
		$jml_awal=0;
		for($h=1; $h<=12; $h++){
			if(strlen($h)==1){
				$h="0".$h;
			}
			$sqlj = "select distinct(tanggal) from p_calendar where date_part('year', tanggal)='$tahun'";
			$sqlj = $sqlj . " and date_part('month', tanggal) = '$h'";
			$rsj=$base->db->Execute($sql);
			$jml_akhir=$rsj->RecordCount();

			if($jml_akhir > $jml_awal){
				$jml_awal = $jml_akhir;	
			}
		}
		//		echo $jml_akhir;
		return $jml_akhir;

	}/*}}}*/
}
?>
