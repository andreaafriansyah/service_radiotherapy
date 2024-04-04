<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class advance extends Payroll {
	var $tpl = "";
	var $modname = "advance";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function advance(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("advance: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("advance: no submenu '$submenu' function");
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
		else return $this->sub_list_advance($base);
	}/*}}}*/
	
	/** sub_list_advance
	*	buat nampilin daftar advance yang tersedia di dalem database
	*/
	function sub_list_advance($base){/*{{{*/
		
    $tpl = $base->_get_tpl("payroll_list_advance.html");

		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
    $ename = $this->get_var('ename');
    $nik = $this->get_var('nik');

		if($bulan==""){
			$bulan = Date("m");
		}
		if($tahun==""){
			$tahun = Date("Y");
		}

		$d = new DateParse();
    $bln = $d->get_combo_option_month_long($bulan);
    $thn = $d->get_combo_option_year($tahun, $tahun-10, $tahun+10);

		$tpl->assign(array(
					'BULAN_MENUITEM'	=> $bln,
					'TAHUN_MENUITEM'	=> $thn,
          'ENAME'           => $ename,
          'NIK'           => $nik,
		));

    if ($nik != '') $addsql = " AND lower(nik) LIKE lower('%$nik%')";
    if ($ename != '') $addsql .= " AND lower(name_real) LIKE lower('%$ename%')";

		$sql = "select a.* from person a, emp b WHERE a.pid=b.pid AND b.nik <> '' {$addsql} order by name_real";
		
		$p = new TeraNavbar($base);
		$p -> build_geturl();
		$rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
		$links = $p->getlinks("all", "on");
		$l = "";

		$rss = $base->db->Execute($sql);
		$count_row	= $rss->RecordCount();
	
		if($count_row > $base->kcfg['maxnum']){
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}else{
			$tpl->assign('PREVNEXT','');
		}

		$tpl->defineDynamicBlock('row');

		if($rs->EOF){
			$tpl->assign('row', '');
		}else{
			while(!$rs->EOF){
				$pid = $rs->fields['pid'];
				$empid = $base->dbGetOne("select empid from emp where pid='$pid'");
				// check, apakah person ini udah pernah advance, di bulan ini, kalo udah ada, bedain warnanya
				$sql_advance = "select * from p_person_advance where pid='$pid' and periode='$bulan' and periodetahun='$tahun' order by tanggal";
				$rs_advance = $base->db->Execute($sql_advance);
				if(!$rs_advance->EOF){
					$warna = "bgcolor=\"#ECEFF4\"";
				}else{
					$warna = "bgcolor=\"#F5F5F5\"";
				}

        /*
				// check, apakah salary buat person ini udah ada ato belom, kalo udah, tombolnya di disable
				$sql_advance_salary = "select * from p_person_salary where pid='$pid' and bulan='$bulan' and tahun='$tahun'";
				$rs_advance_salary = $base->db->Execute($sql_advance_salary);
				if($rs_advance_salary->RecordCount() > 0){
					$warna = "bgcolor=\"#E8E2CE\"";
					$disabled = "disabled";
				}else{
					$disabled = "";
				}

         */

        $disabled = "";

				$tpl->assignDynamic("row", array(
							'VNIK'		=> $base->dbGetOne("select nik from emp where pid='$pid'"),
							'VNAME'		=> ucwords($rs->fields['name_real']),

							'WARNA'		=> $warna,
							'DISABLED'=> $disabled,
							
							'PID'		=> $pid,
							'VBULAN'=> $bulan,
							'VTAHUN'=> $tahun
				));
				$tpl->parseConcatDynamic('row');
				$rs->MoveNext();
			}
		}

    $tpl->Assign(array(
      'TITLE' => $base->getLang('Employee Loan'),
    ));
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_view_detail_advance($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_view_advance_person.html");
		
		$pid = $this->get_var("pid");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		
		$d = new DateParse();
		
		if($bulan == ""){
			$bulan = Date("m");
		}
		
		if($tahun == ""){
			$tahun = Date("Y");
		}
//=====================		
		$totad = floatval($base->dbGetOne("select total from p_advance_total where pid='$pid'"));

//=====================		
		$tpl->assign(array(
					'PID'			=> $pid,
					'NIK'			=> $base->getLang("NIK"),
					'NAMA'			=> $base->getLang("Name"),
					'BULAN'			=> $base->getLang("Month"),
					'TAHUN'			=> $base->getLang("Year"),
					'TANGGAL'		=> $base->getLang("Date"),
					'JUMLAH'		=> $base->getLang("Value"),
					
					'VTOTAD'	=> number_format($totad, 2, ",","."),
					'VSUBTOT'=> "Rp. " . number_format($base->dbGetOne("Select sum(jumlah) from p_person_advance where pid='$pid' and periode='$bulan'"), 2, ",", "."),

					'VNIK'			=> $base->dbGetOne("Select nik from emp where pid='$pid'"),
					'VNAMA'			=> ucwords($base->dbGetOne("Select name_real from person where pid='$pid'")),
					
					'BULAN_MENUITEM'=> $d->get_combo_option_month_long($bulan),
					'TAHUN_MENUITEM'=> $d->get_combo_option_year($tahun, $tahun-10, $tahun+10)
		));
		
		$sql = "select * from p_person_advance where pid='$pid' and periode='$bulan' and periodetahun='$tahun' order by tanggal";
		$rs = $base->db->Execute($sql);
		if($rs->EOF){
			$tpl->defineDynamicBlock('row1');
			$tpl->defineDynamicBlock('row');
			$tpl->assign('row1', '');
			$tpl->assign('row', '');
			$tpl->assign(array(
					'VSTATUSDATA'	=> $base->getLang("<i>No Data for this period</i>")
			));
		}else{
			$tpl->assign(array('VSTATUSDATA'	=> $base->getLang("")));
			$tpl->defineDynamicBlock('row1');
			while(!$rs->EOF){
				$tmp = explode("-", $rs->fields['tanggal']);
				$_tgl = intval($tmp[2]);
				$_bln = intval($tmp[1]);
				$_thn = intval($tmp[0]);
				$tpl->assignDynamic('row1', array(
							//'VTANGGAL'	=> $rs->fields['tanggal'],
							'VTANGGAL'	=> $_tgl . " " . $d->namabulan[$_bln] . " " . $_thn,
							'VJUMLAH'		=> "Rp. " . number_format($rs->fields['jumlah'], 2, ",", ".")
				));
				$tpl->parseConcatDynamic('row1');
				$rs->MoveNext();
			}
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*	sub_add_advance
	*	buat NAMPILIN halaman tambah data advance
	*/
	function sub_add_advance($base){/*{{{*/
    //$base->db->debug = true;
		$tpl = $base->_get_tpl("payroll_input_advance.html");
		$pid = $this->get_var("pid");
		$bulan = $this->get_var("periode");
		$tahun = $this->get_var("periodetahun");
		$ins = $this->get_var("ins");
    $coaid = $this->get_var('coaid');
    $note = $this->get_var('note');
		
		$sql_cek = "select pid from p_person_salary where pid='$pid' and bulan='$bulan' and tahun='$tahun'";
		$rs_cek = $base->dbGetOne($sql_cek);//die($sql_cek);
		if($rs_cek!=""){
			$disabled = "disabled";
		}else{
			$disabled = "";
		}

    $sql = "SELECT coacode||' '||coaname, coacode FROM gl_coa
      WHERE allow_post='t' AND coacode LIKE '111%' ORDER BY coacode";
    $rscoa = $base->dbquery($sql);
    $coa = $rscoa->getMenu2('coaid',$coaid,false,0,0);

		$d = new DateParse();
	
//=====================		
    
    $totalv = $base->dbGetOne("SELECT (SUM(COALESCE(a.jumlah,0)) - b.bayar) as total
                FROM p_person_advance a
                LEFT JOIN (SELECT sum(COALESCE(b.jumlah,0)) as bayar
                		FROM p_bayar_advance b 
                        WHERE b.pid='$pid' AND (b.tahun||'-'||b.bulan||'-1')::date < '".$tahun."-".$bulan."-1' AND b.status=2) b
                 ON ( 1=1 ) 
                WHERE a.pid='$pid' AND (a.periodetahun||'-'||a.periode||'-1')::date < '".$tahun."-".$bulan."-1' GROUP BY b.bayar");
                
		//$totad = $base->dbGetOne("select total from p_advance_total where pid='$pid'");
		//$totad = $totad=="" ? "0":$totad;
    $totad = $base->dbGetOne("SELECT (SUM(COALESCE(a.jumlah,0)) - b.bayar) as total
                FROM p_person_advance a
                LEFT JOIN (SELECT sum(COALESCE(b.jumlah,0)) as bayar
                		FROM p_bayar_advance b 
                        WHERE b.pid='$pid' AND (b.tahun||'-'||b.bulan||'-1')::date <= '".$tahun."-".$bulan."-1' AND b.status=2) b
                 ON ( 1=1 ) 
                WHERE a.pid='$pid' AND (a.periodetahun||'-'||a.periode||'-1')::date <= '".$tahun."-".$bulan."-1' GROUP BY b.bayar ");
//=====================		
						
		$tpl->Assign(array(
		    'TITLE' => $base->getLang('Loan Input Form'),
				'TITLE1' => $base->getLang('List Loans'),
				'NIK'		=> $base->getLang('NIK'),
				'NAMA'		=> $base->getLang("Name"),
				'EMPTYPE'	=> $base->getLang("Employee Type"),
				'TANGGAL'	=> $base->getLang("Date"),
				'BULAN'		=> $base->getLang("Periode"),
				'TAHUN'		=> $base->getLang("Periode Tahun"),
				'JUMLAH'	=> $base->getLang("Value"),

				'VTOTAD'	=> number_format($totad, 2, ",","."),
        'TOTALV'  => number_format($totalv, 2, ",","."),
				'TOTAL'		=> $base->getLang("Total Loan This Month : "),
				'VBULAN2'	=> $d->namabulan[$bulan],
				'VTAHUN'	=> $tahun,
				'DISABLED'	=> $disabled,
				
				'VPERIODE'			=> $bulan,
				'VPERIODETAHUN'	=> $tahun,
				'PID'						=> $pid,
				'VNIK'					=> $base->dbGetOne("select nik from emp where pid='$pid'"),
				'VNAMA'					=> ucwords($base->dbGetOne("Select name_real from person where pid='$pid'")),
        'COA' => $coa,
		));

		$tpl->defineDynamicBlock('row');
		
		if($ins == ''){
			//echo	"deklarasi";
			$_SESSION['advance'] = array();
			// ambil data dari database, kalo2 ada yang udah masuk
			$sql = "select aaa.*, date_part('day', aaa.tanggal) as tanggalnya,
      (e.coacode||' '||e.coaname) AS mycoa
      from p_person_advance aaa LEFT JOIN gl_coa e ON (aaa.coacode=e.coacode)
      where aaa.pid='$pid' and aaa.periode='$bulan' and aaa.periodetahun='$tahun'
      order by aaa.tanggal";
			$rs = $base->db->Execute($sql);
			if($rs->EOF){
				$tpl->assign('row', '');
			}else{
				while(!$rs->EOF){
					$arr = array();
					$arr['tanggal'] = $rs->fields['tanggalnya'];
					$arr['jumlah'] = $rs->fields['jumlah'];
          $arr['coaid'] = $rs->fields['coacode'];
          $arr['note'] = $rs->fields['note'];
					// kalo udah pernah disave ke tabel p_person_advance, maka udah ga bisa di delete
					$arr['status'] = "DISABLED";
					$_SESSION['advance'][] = $arr;

					$rs->moveNext();
				}
			}
		}else{
			if($ins == 'remove'){
				$num = $this->get_var('num');
				if(is_array($_SESSION['advance'])){
					$_SESSION['advance'][$num] = '';
					unset($_SESSION['advance'][$num]);
				}
			}elseif($ins == 'Insert To List'){
				$arr = array();
				$arr['tanggal'] = $this->get_var('tgl');
				$arr['jumlah'] = intval($this->get_var('jumlah'));
        $arr['coaid'] = $coaid;
        $arr['note'] = $note;
				// status == kalo belom pernah disave ke tabel p_person_advance, maka masih bisa di delete
				$arr['status'] = "";
				//echo	"arr['tanggal'] = " . $arr['tanggal'];
				//echo	"\narr['jumlah']= " . $arr['jumlah'];
				
				$found = false;
				foreach($_SESSION['advance'] as $k=>$v){
					//echo	"v['tanggal'] = " . $v['tanggal'] . "\n";
					if(($v['tanggal'] == $arr['tanggal']) && ($v['status'] != 'DISABLED')){
						$found = true;
						$_SESSION['advance'][$k]['jumlah'] += $arr['jumlah'];
						break;
					}
				}

				if(!$found){
					$_SESSION['advance'][] = $arr;
				}
			}
		}
		$total = 0;
		if(count($_SESSION['advance'])>0){
			foreach($_SESSION['advance'] as $k=>$v){
				$tmp_bln = $bulan;
				$tmp_thn = $tahun;
				/*if($v['tanggal'] > 15){
					$tmp_bln = $bulan - 1;
					$tmp_thn = $tahun;
					if($tmp_bln == 0){
						$tmp_thn = $tahun-1;
					}
				}elseif($v['tanggal'] < 16){
					$tmp_bln = $bulan;
					$tmp_thn = $tahun;
				}*/
        
        $mycoa = $base->dbGetOne("SELECT coacode||' '||coaname FROM gl_coa WHERE coacode='{$v['coaid']}'");
				$total += $v['jumlah'];
        
        if ($v['note'] != '') $mynote = " ({$v['note']})";
        else $mynote = '';
				$tpl->assignDynamic('row', array(
					'VTANGGAL'=> ($v['tanggal'] . " " . $d->namabulan[$tmp_bln] . " " . $tmp_thn) . $mynote,
					'VJUMLAH'	=> "Rp. " . number_format($v['jumlah'], 2, ",", "."),
					'VNUM'		=> $k,
					'STATUS'	=> $v['status'],
          'MYCOA' => $mycoa,
				));
				$tpl->parseConcatDynamic('row');
			}
		}else{
			$tpl->assign('row', '');
		}

		$tpl->assign(array(
					"VTOTAL" => "Rp. " . number_format($total, 2, ",", ".")
		));
		
		$tanggal_menuitem = "<select name=tgl class='textbox'>";
		// dapetin tanggal akhir dari bulan x-1
		$tanggalakhir = strftime("%d", mktime(0, 0, 0, $bulan+1, 0, $tahun));
		/*$bulan--;
		if($bulan==0){
			$tmp = $tahun-1;
			$bulan=12;
		}else{
			$tmp = $tahun;
		}
		for($i = 16; $i <= $tanggalakhir; $i++){
			$i == $this->get_var('tgl') ? $selected="selected":$selected="";
			$tanggal_menuitem .= "<option value='$i' $selected>$i " . $d->monthname[$bulan] . " $tmp</option>";
		}
		$bulan++;
		$bulan>12?$bulan=1:false;
		for($i = 1; $i < 16; $i++){
			$i == $this->get_var('tgl') ? $selected="selected":$selected="";
			$tanggal_menuitem .= "<option value='$i' $selected>$i " . $d->monthname[$bulan] . " $tahun</option>";
		}*/
		for($i = 1; $i <= $tanggalakhir; $i++){
			$i == $this->get_var("tgl")?$selected="selected":$selected="";
			$tanggal_menuitem .= "<option value='$i' $selected>$i " . $d->namabulan[$bulan] . " $tahun</option>";
		}
		$tanggal_menuitem .= "</select>";
		
		$tpl->assign(array(
					'TANGGAL_MENUITEM'	=> $tanggal_menuitem
		));
		
		$this->tpl=$tpl;
	}/*}}}*/
	
	/*	sub_act_add_advance
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_advance($base){/*{{{*/
		//$base->db->debug = true;
		$pid = $this->get_var("pid");		
		$periode = $this->get_var("periode");
		$periodetahun= $this->get_var("periodetahun");
		$bulan = $periode;
		$tahun = $periodetahun;
    $base->db->beginTrans();
    //lock
    $sql = "SELECT * FROM person WHERE pid=$pid FOR UPDATE";
    $rs = $base->dbquery($sql);

    //cek
    $sql_cek = "select pid from p_person_salary where pid='$pid' and bulan='$bulan' and tahun='$tahun' AND save_status=2";
    $rs = $base->dbquery($sql_cek);
    if (!$rs->EOF)
    {
      die('Cancelled. Reason: salary has been paid for this periode for this employee.');
    }
			
		if(is_array($_SESSION['advance'])){
			// bersihin dulu record yang lamanya
			$sql_delete = "delete from p_person_advance where pid='$pid' and periode='$periode' and periodetahun='$periodetahun'";
			$ok = $base->db->Execute($sql_delete);

			// masukkin data yang baru nya
			foreach($_SESSION['advance'] as $k=>$v){
			/*	if($v['tanggal'] > 15){
					$tmp_bln = $bulan - 1;
					$tmp_thn = $tahun;
					if($tmp_bln == 0){
						$tmp_thn = $tahun-1;
					}
				}elseif($v['tanggal'] < 16){
					$tmp_bln = $bulan;
					$tmp_thn = $tahun;
				}*/
				$tmp_bln = $bulan;
				$tmp_thn = $tahun;
				$tanggal = $tmp_thn . "-" . $tmp_bln . "-" . $v['tanggal'];
				//echo	"tanggal = " . $tanggal;
				$jumlah = $v['jumlah'];
				if($base->dbGetOne("Select jumlah from p_person_advance where tanggal='$tanggal' and pid='$pid' AND coacode='{$v['coaid']}'")!=""){
					$sql = "update p_person_advance set jumlah = jumlah + '$jumlah' where tanggal='$tanggal' and pid='$pid' AND coacode='{$v['coaid']}'";
				}else{
					$sql = "insert into p_person_advance(paid, pid, tanggal, jumlah, periode, periodetahun, coacode, create_id, modify_id, note)
							values(nextval('public.p_person_advance_paid_seq'::text), '$pid', '$tanggal', '$jumlah', '$periode', '$periodetahun','{$v['coaid']}',
								{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid}, '{$v['note']}')";
				}
				if ($ok) $ok = $base->db->Execute($sql);
			}

//==========Untk nge update total advance person=========
				$ad_tot = $base->dbGetOne("select sum(jumlah) from p_person_advance where pid='$pid'");
				$ad_tot = number_format($ad_tot, 0,"","");
				$rs_cek_at = $base->dbGetOne("select pid from p_advance_total where pid ='$pid'");
/*  
  				echo "<script language='javascript'>window.alert('$ad_tot');</script>";
*/
				if($rs_cek_at!=""){
						$sql_update = "update p_advance_total set total='$ad_tot' where pid='$pid'";
				}else{
						$sql_update = "insert into p_advance_total (pid,total) values('$pid','$ad_tot')";				
				}
				if ($ok) $ok = $base->db->Execute($sql_update);

        if ($ok) $base->db->commitTrans();
        else $base->db->rollbackTrans();
//==============================				
			
			unset($_SESSION['advance']);
			//$this->sub_list_advance($base);
			echo	"<script language='javascript'>\n";
			echo	"window.close();\n";
			echo	"window.opener.location.replace(\"?mod=payroll_advance&cmd=list_advance&bulan=$periode&tahun=$periodetahun\")\n";
			echo	"</script>";
		}else{
		    $this->page_msg = $base->getLang("Tidak ada Data");
			return $this->sub_list_advance($base);
		}
		
		//echo	"<body onLoad=document.location='?mod=payroll_advance&cmd=list_advance'>";
	}/*}}}*/
	
	/*	sub_edit_delete_advance
	*	kalo $status = 'E', maka:
	*		nyiapin halaman 'inputadvance' menjadi halaman 'editadvance'
	*	kalo $status = 'D', maka:
	*		ngedelete record yang mau didelete
	*/
	function sub_edit_delete_advance($base){/*{{{*/
	}/*}}}*/
	
}
?>
