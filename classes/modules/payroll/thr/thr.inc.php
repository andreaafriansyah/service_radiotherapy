<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class thr extends Payroll {
	var $tpl = "";
	var $modname = "thr";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function thr(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("thr: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("thr: no submenu '$submenu' function");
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
		else return $this->sub_list_thr($base);
	}/*}}}*/

	
	function sub_list_thr($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_thr.orig.html");
		
		//$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		
		if($tahun != ""){
			$x = $tahun;
		}else{
			$x = Date("Y");
		}
		
		$d = new DateParse();
		
		$tpl->Assign(array(
					'TITLE'					=> $base->getLang("Search"),
					'BULAN'					=> $base->getLang("Month"),
					'TAHUN'					=> $base->getLang("Year"),
					//'BULAN_MENUITEM'=> $d->get_combo_option_month($bulan),
					'TAHUN_MENUITEM'=> $d->get_combo_option_year($x, $x-10, $x+10),

					'VBULAN'				=> $bulan,
					'VTAHUN'				=> $tahun,
					
					'TITLE1'				=> $base->getLang('List Lebaran Bonus'),
					'TANGGAL'				=> $base->getLang("Period - Year"),
					'TANGGALLEBARAN'=> $base->getLang("Lebaran's Date")
					//'KETERANGAN'		=> $base->getLang("Keterangan")
		));
			
		if($tahun != ""){
			$sql = "select * from p_setup_lebaran where tahunlebaran='$tahun'";
		}else{
			$sql = "select * from p_setup_lebaran";
		}
		
		if($bulan != ""){
			if($tahun != ""){
				$sql = $sql . " and bulanlebaran = '$bulan'";
			}else{
				$sql = $sql . " where bulanlebaran = '$bulan'";
			}
		}

		$sql = $sql . " order by tahun";

		$tpl->defineDynamicBlock('row');

		$rs = $base->db->Execute($sql);

		if($rs->EOF){
			$tpl->assign('row', '');
		}else{
			while(!$rs->EOF){
				$tpl->assignDynamic('row', array(
							'VTANGGAL'	=> $d->monthname[$rs->fields['bulanlebaran']] . " " . $rs->fields['tahunlebaran'],
							//'VTANGGAL'	=> $d->monthname[$rs->fields['bulan']] . " " . $rs->fields['tahun'],
							'VTANGGALLEBARAN'	=> $rs->fields['tanggallebaran'] . " " . $d->monthname[$rs->fields['bulanlebaran']] . " " . $rs->fields['tahunlebaran'],
							'VTANGGAL2'	=> $rs->fields['thrid'],
							'VBULAN1'		=> $rs->fields['bulanlebaran'],
							'VTAHUN1'		=> $rs->fields['tahunlebaran']
							/*
								 // field bulan && tahun di tabel lebaran sudah tidak terpakai lagih,
								 // tp jangan di-drop dr db-nya, untuk kompatibilitas dengan file2 lain yang 
								 // menggunakan index di result set nya
							'VBULAN1'		=> $rs->fields['bulan'],
							'VTAHUN1'		=> $rs->fields['tahun']
							*/
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}

		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_add_thr($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_inputthr.html");
		$d = new DateParse;

		$tpl->defineDynamicBlock('row');

		$tpl->assign(array(
					'TITLE'			=> $base->getLang("Pilih Bulan Untuk Pembayaran THR Lebaran"),
					'TITLE1'		=> $base->getLang("Input Bulan Pembayaran THR Lebaran"),
					'TANGGAL'		=> $base->getLang("Periode Pembayaran"),
					'TANGGALLEBARAN'=> $base->getLang("Tanggal Hari Lebaran")
		));

		
		if($this->get_var('status') == ""){		// deklarasi session buat pertama kalinya
			$_SESSION['time_s'] = array();
			$tpl->assign('row', '');
		}else{
			if($this->get_var('status') == "add_day"){
				//$num = @intval($this->get_var('num'));
				$tanggal = array();
				$tanggal['tanggallebaran']= $this->get_var('tanggallebaran');
				$tanggal['bulanlebaran']	= $this->get_var('bulanlebaran');
				$tanggal['tahunlebaran']	= $this->get_var('tahunlebaran');
				$tanggal['bulan']					= $tanggal['bulanlebaran'] - 1;
				$tanggal['tahun']					= $tanggal['tahunlebaran'];

				if($tanggal['bulan'] <= 0){
					$tanggal['bulan'] = 12;
					$tanggal['tahun'] = $tanggal['tahunlebaran'] - 1;
				}

				$tgl = $tanggal['tanggallebaran'];
				$bln = $tanggal['bulanlebaran'];
				$thn = $tanggal['tahunlebaran'];

				// check, apakah tanggal yang diinput valid atau tidak
				if(checkdate($bln, $tgl, $thn)) {
					// check ke database, apakah untuk tahun ini lebaran sudah dimasukkan, atau belum
					$tahun_ini = $base->dbGetOne("select thrid from p_setup_lebaran where tahunlebaran='{$tanggal['tahunlebaran']}'");
					if($tahun_ini != ""){
						$exist = true;
					}

					if(!$exist){
						foreach($_SESSION['time_s'] as $k=>$v){
							if(	($tanggal['tanggallebaran'] == $v['tanggallebaran']) && 
									($tanggal['bulanlebaran'] == $v['bulanlebaran']) && 
									($tanggal['tahunlebaran'] == $v['tahunlebaran']))
							{
								$found = true;
							}
						}

						if(!$found){
							$_SESSION['time_s'][] = $tanggal;
						}
					}else{
						$message = "
							<script language=\"JavaScript\">
								window.alert(\"The THR Date For Year {$tanggal['tahunlebaran']} is Already Exist\");
							</script>";
					}
				} else {
					$message = "
						<script language=\"JavaScript\">
							window.alert(\"The Date You've Entered ($tgl " . $d->monthname[$bln] . " $thn), is Not a Valid Date\");
						</script>";
				}
			}else if($this->get_var('status') == "remove_day"){
				$num = $this->get_var('num');
				unset($_SESSION['time_s'][$num]);
			}
		}
		foreach($_SESSION['time_s'] as $k=>$v){
			$tpl->assignDynamic('row', array(
						'VTANGGAL'	=> $d->isodate2string($v['tahun']."-".$v['bulan']."-".$v['hari']),
						'VTANGGALLEBARAN'	=> $d->isodate2string($v['tahunlebaran'] . "-" . $v['bulanlebaran'] . "-" . $v['tanggallebaran']),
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
		
		/*
		$tahun = $this->get_var("tahun");
		$tahun == ""?$tahun = Date("Y"):false;
		
		$bulan = $this->get_var("bulan");
		$bulan == ""?$bulan = Date("n"):false;
		*/
		$thn = $thn==''?$thn=Date("Y"):$thn;

		$tpl->Assign(array(
				'MESSAGE'				=> $message,
				/*
				'BULAN_MENUITEM'=> $d->get_combo_option_month($bulan),
				'TAHUN_MENUITEM'=> $d->get_combo_option_year($tahun, $tahun-10, $tahun+10),
				*/
				'TANGGALLEBARAN_MENUITEM'	=> $d->get_combo_option_date($tgl),
				'BULANLEBARAN_MENUITEM'		=> $d->get_combo_option_month_long($bln),
				'TAHUNLEBARAN_MENUITEM'	=> $d->get_combo_option_year($thn, $thn-10, $thn+10)
		));
	
		$this->tpl=$tpl;
	}/*}}}*/

	function sub_act_add_thr($base){/*{{{*/
		foreach($_SESSION['time_s'] as $k=>$v){
			$tahun = $v['tahun'];
			$bulan = $v['bulan'];
			$tanggallebaran = $v['tanggallebaran'];
			$bulanlebaran = $v['bulanlebaran'];
			$tahunlebaran = $v['tahunlebaran'];

			// check apakah bulan yang sama di tahun yang sama udah pernah dimasukkin?
			$sql_check = "select * from p_setup_lebaran where bulan='$bulan' and tahun='$tahun'";
			$rs_check = $base->db->Execute($sql_check);
			if($rs_check->EOF){			// kalo engga ada data, maka masukkin, tapi kalo ada datanya, cuekin aja
				$sql = "insert into p_setup_lebaran(thrid, bulan, tahun, tanggallebaran, bulanlebaran, tahunlebaran) values(nextval('public.p_setup_lebaran_thrid_seq'::text), '$bulan', '$tahun', '$tanggallebaran', '$bulanlebaran', '$tahunlebaran')";
				$rs = $base->db->Execute($sql);
			}
		}
		
		$this->sub_list_thr($base);
	}/*}}}*/
	
	function sub_delete_thr($base){/*{{{*/
		$bulan = $this->get_var('bulan');
		$tahun = $this->get_var('tahun');

		// check dulu, apakah lebaran untuk tahun ini sudah di bayarkan atau belum,
		// juga check, apakah sesudah tahun yang hendak di delete ini sudah ada transaksi atau belum
		// jikalau sudah, maka tanggal lebaran untuk tahun ini sudah tidak bisa dihapus lagih
		$sql_check = "select count(pid) from p_person_salary where (thr::numeric > 0) and tahun>=$tahun";
		$check = $base->dbGetOne($sql_check);

		if($check > 0){
			$_GET['tahun'] = '';
			$this->tpl = $base->getMessagePage("
				<script language=\"JavaScript\">
					window.alert(\"You Cannot Delete This Date, Because The THR Payment Have Been Done\");
					document.location='?mod=payroll_thr&cmd=list_thr';
				</script>");
			//$this->sub_list_thr($base);
		}else{
			$sql = "delete from p_setup_lebaran where bulanlebaran='$bulan' and tahunlebaran='$tahun'";
			$base->db->Execute($sql);
			$this->tpl = $base->getMessagePage("
				<script language=\"JavaScript\">
					window.alert(\"The THR Date For This Year Has Been Deleted, Please Insert New Lebaran Date For This Year\");
					document.location='?mod=payroll_thr&cmd=list_thr';
				</script>");
			//$this->sub_list_thr($base);
		}
	}/*}}}*/
}
?>
