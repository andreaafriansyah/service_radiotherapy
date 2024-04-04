<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class report extends Payroll {
	var $tpl = "";
	var $modname = "report";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function report(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("report: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("report: no submenu '$submenu' function");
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
		$tpl = $base->getMessagePage("
			<script language=\"JavaScript\" src=\"images/popUp.js\"></script>
			<script language=\"JavaScript\">
			NewWindow(\"?mod=payroll_report_popup\", '', 1010, 600, 'yes');
			</script>
		");
		$this->tpl = $tpl;
		/*
		echo  "";
		echo  "";
		echo  " ";
		//echo  " document.location=\"\"";
		echo  "";
		*/
	}/*}}}*/

	function sub_list_report($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_pelaporan.html");
		$tpl->defineDynamicBlock('row');

		$did = $this->get_var("did");
		$tahun = $this->get_var('tahun');
		$bulan = $this->get_var('bulan');

		if($bulan == ""){
			$bulan = Date("n");
		}
		if($tahun == ""){
			$tahun = Date("Y");
		}

		$d = new DateParse();

		$sql_emp = "select pid from emp";

		$sql_department = "select name_short, did from p_department";
		$rs_department = $base->db->Execute($sql_department);
		if($did != ""){
			$sql_emp = $sql_emp." where did='".$did."'";
			$counter++;
			$sql_tmp = "select name_short from p_department where did='".$did."'";
			$rs_did_tmp = $base->db->Execute($sql_tmp);
		}
		
		$tpl->Assign(array(
				'BULAN_MENUITEM'			=> $d->get_combo_option_month_long($bulan),
				'TAHUN_MENUITEM'			=> $d->get_combo_option_year($tahun, $tahun-10, $tahun+10),
				'DEPARTMENT_MENUITEM'	=> $rs_department->GetMenu('did', $rs_did_tmp->fields[0], true, false, 0, " class='textbox'"),

				'VDEPARTMENT'					=> $rs_did_tmp->fields[0]==""?"All":$rs_did_tmp->fields[0],
				'VBULAN'							=> $d->monthname[$bulan]
		));
/*<!--{{{-->
		$vgbasesalary = 0;
		$vgleave = 0;
		$vgovertime = 0;
		$vgthr = 0;
		$vggeo = 0;
		$vgtunjang = 0;
		$vgpesangon = 0;
		$vgfood = 0;
		$vgjamsostek = 0;
		$vgpph = 0;
		$vgtotalgajikarwayan = 0;

		$vgjht = 0;
		$vgjkm = 0;
		$vgjkk = 0;
		$vgpesangonacc = 0;
		$vgthracc = 0;
		$vgtotalbeban = 0;

		//$sql = "select pid, overtime, thr, foodallowance, geographical, leavepayment, tunjanganpajak, pesangon, jamsostekcompany, jamsostekindividu, pphsebulan from p_person_salary where tahun='$tahun' and bulan='$bulan'";
		$sql = "select * from p_person_salary where tahun='$tahun' and bulan='$bulan'";

		if($counter > 0){
			$sql = $sql." and pid in ($sql_emp) order by pid";
		}else{
			$sql = $sql." order by pid";
		}
		
		
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while(!$rs->EOF){
			/*
			for($i = 1; $i < 13; $i++){
				$subtotal += $rs->fields[$i];
			}

			$total += $subtotal;*/
/*			
			$basesalary = ($rs->fields['salary']==""?"0":$rs->fields['salary']);
			$leavepayment = ($rs->fields['leavepayment']==""?"0":$rs->fields['leavepayment']);
			$overtime = ($rs->fields['overtime']==""?"0":$rs->fields['overtime']);
			$thr = ($rs->fields['thr']==""?"0":$rs->fields['thr']);
			$geo = ($rs->fields['geographical']==""?"0":$rs->fields['geographical']);
			$tunjang = ($rs->fields['tunjanganpajak']==""?"0":$rs->fields['tunjanganpajak']);
			$pesangon = ($rs->fields['pesangon']==""?"0":$rs->fields['pesangon']);
			$food = ($rs->fields['foodallowance']==""?"0":$rs->fields['foodallowance']);
			$jamsostek = ($rs->fields['jamsostekindividu']==""?"0":$rs->fields['jamsostekindividu']);
			$pph = ($rs->fields['pphsebulan']==""?"0":$rs->fields['pphsebulan']);
			
			$totalgajikaryawan = ($basesalary + $leavepayment + $overtime + $thr + $geo + $tunjang + pesangon) - ($jamsostek + $pph);

			$jht = (($rs->fields['jhtcompany']==""?"0":$rs->fields['jhtcompany']) * ($basesalary + $leavepayment)) / 100;
			$jkm = (($rs->fields['jkcompany']==""?"0":$rs->fields['jkcompany']) * ($basesalary + $leavepayment)) / 100;

			// jkk == jumlah dari semua jaminan kecelakaan kerja dari company
			$jkk = 0;
			$jkk += ($rs->fields['jkkk1company']==""?"0":$rs->fields['jkkk1company']);
			$jkk += ($rs->fields['jkkk2company']==""?"0":$rs->fields['jkkk2company']);
			$jkk += ($rs->fields['jkkk3company']==""?"0":$rs->fields['jkkk3company']);
			$jkk += ($rs->fields['jkkk4company']==""?"0":$rs->fields['jkkk4company']);
			$jkk += ($rs->fields['jkkk5company']==""?"0":$rs->fields['jkkk5company']);
			$jkk = ($jkk * ($basesalary + $leavepayment)) / 100;
			$pesangonacc = round((($rs->fields['pesangonaccrued']==""?"0":$rs->fields['pesangonaccrued']) * ($basesalary + $leavepayment)) / 12);
			$thracc = ($rs->fields['thraccrued']==""?"0":$rs->fields['thraccrued']);
			$totalbeban = $jht + $jkm + $jkk + $pesangonacc + $thracc;

			$tpl->assignDynamic('row', array(
				'VNIK'							=> $base->dbGetOne("select nik from emp where pid='" . $rs->fields['pid'] . "'"),
				'VNAME'							=> ucwords($base->dbGetOne("SELECT name_real FROM person WHERE pid='".$rs->fields['pid']."'")),
				'VBASESALARY'				=> $basesalary,
				'VLEAVE'						=> $leavepayment,				
				'VOVERTIME' 				=> $overtime,
				'VTHR'							=> $thr,
				'VGEO'							=> $geo,
				'VTAXALLOWANCE'			=> $tunjang,
				'VPESANGON'					=> $pesangon,
				'VFOOD'							=> $food,
				'VJAMSOSTEK'				=> $jamsostek,
				'VPPH'							=> $pph,
				'VTOTALGAJIKARYAWAN'=> $totalgajikaryawan,

				'VJHT'							=> $jht,
				'VJKK'							=> $jkk,
				'VJKM'							=> $jkm,
				//'VJMSTKPRS'					=> ($rs->fields['jamsostekcompany']==""?"0":$rs->fields['jamsostekcompany']),

				'VPESANGONACC'			=> $pesangonacc,
				'VTHRACC'						=> $thracc,
				'VTOTALBEBAN'				=> $totalbeban
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();

			$vgbasesalary += $basesalary;
			$vgleave += $leave;
			$vgovertime += $overtime;
			$vgthr += $thr;
			$vggeo += $geo;
			$vgtunjang += $tunjang;
			$vgpesangon += $pesangon;
			$vgfood += $food;
			$vgjamsostek += $jamsostek;
			$vgpph += $pph;
			$vgtotalgajikarwayan += $totalgajikaryawan;

			$vgjht += $jht;
			$vgjkm += $jkm;
			$vgjkk += $jkk;
			$vgpesangonacc += $pesangonacc;
			$vgthracc += $thracc;
			$vgtotalbeban += $totalbeban;
		}
/*		
		$vgovertime = $base->dbGetOne("SELECT sum(cast(overtime as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgthr = $base->dbGetOne("SELECT sum(cast(thr as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgfood = $base->dbGetOne("SELECT sum(cast(foodallowance as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vggeo = $base->dbGetOne("SELECT sum(cast(geographical as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgleave = $base->dbGetOne("SELECT sum(cast(leavepayment as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgtunjang = $base->dbGetOne("SELECT sum(cast(tunjanganpajak as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgpesangon = $base->dbGetOne("SELECT sum(cast(pesangon as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgjmstkprs = $base->dbGetOne("SELECT sum(cast(jamsostekcompany as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgjamsostek = $base->dbGetOne("SELECT sum(cast(jamsostekindividu as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgpph = $base->dbGetOne("SELECT sum(cast(pphsebulan as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
*/
/*
		$tpl->assign(array(
				'VGBASESALARY'			=> $vgbasesalary,
				'VGLEAVE'						=> $vgleavepayment,				
				'VGOVERTIME' 				=> $vgovertime,
				'VGTHR'							=> $vgthr,
				'VGGEO'							=> $vggeo,
				'VGTAXALLOWANCE'		=> $vgtunjang,
				'VGPESANGON'				=> $vgpesangon,
				'VGFOOD'						=> $vgfood,
				'VGJAMSOSTEK'				=> $vgjamsostek,
				'VGPPH'							=> $vgpph,
				'VGTOTALGAJIKARYAWAN'=> $vgtotalgajikarwayan,

				'VGJHT'							=> $vgjht,
				'VGJKK'							=> $vgjkk,
				'VGJKM'							=> $vgjkm,
				//'VJMSTKPRS'					=> ($rs->fields['jamsostekcompany']==""?"0":$rs->fields['jamsostekcompany']),

				'VGPESANGONACC'			=> $vgpesangonacc,
				'VGTHRACC'					=> $vgthracc,
				'VGTOTALBEBAN'			=> $vgtotalbeban
		));
<!--}}}-->
*/
		$this->tpl=$tpl;
	}/*}}}*/

	function sub_generate_report($base){/*{{{*/
	  
	  $base->db->debug = true;
		if($this->get_var("print") == "yes"){
			$tpl = $base->_get_tpl("payroll_Laporan_penggajian_print.html");
		}else{
			$tpl = $base->_get_tpl("payroll_Laporan_penggajian.html");
		}

    $sql = "SELECT data from configs WHERE confname='company_name'";
    $ptname = $base->dbGetOne($sql);

    $tpl->Assign('PTNAME',$ptname);

		$did = $this->get_var("did");
		$tahun = $this->get_var('tahun');
		$bulan = $this->get_var('bulan');
		$row = $this->get_var("row");
       
		$tpl->assign(array('ROW'=> $row));

		$d = new DateParse();

		$sql_emp = "select pid from emp";

		$sql_department = "select name_short, did from p_department";
		$rs_department = $base->db->Execute($sql_department);
		if($did != ""){
			$sql_emp = $sql_emp." where did='".$did."'";
			$counter++;
		}

		$sql_emp .= " order by pid";

		$vgbasesalary = 0;
		$vgleave = 0;
		$vgovertime = 0;
		$vgthr = 0;
		$vggeo = 0;
		$vgtunjang = 0;
		$vgpesangon = 0;
		$vgfood = 0;
        $vadvance = 0;
		$vgjamsostek = 0;
		$vgpph = 0;
		$vgpph21_atas_bonus = 0;
		$vgpphditanggung = 0;
		$vgtotalgajikarwayan = 0;

		$vgjht = 0;
		$vgjkm = 0;
		$vgjkk = 0;
		$vgpesangonacc = 0;
		$vgthracc = 0;
		$vgtotalbeban = 0;

		//$sql = "select pid, overtime, thr, foodallowance, geographical, leavepayment, tunjanganpajak, pesangon, jamsostekcompany, jamsostekindividu, pphsebulan from p_person_salary where tahun='$tahun' and bulan='$bulan'";
		$sql = "select * from p_person_salary where tahun='$tahun' and bulan='$bulan'";

		if($counter > 0){
			$sql = $sql." and pid in ($sql_emp)";// order by pid";
		}else{
			//$sql = $sql." order by pid";
		}

		// check, apakah ada di table person
		$sql .= " and pid in (select pid from person) order by pid";

		$tpl->defineDynamicBlock('row');		
		
		//$rs = $base->dbquery($sql);
		
		$p = new TeraNavbar($base);
		$p -> build_geturl();
		$rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
		$links = $p->getlinks("all", "on");
		$l = "";

		$rss				= $base->db->Execute($sql);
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
	
		if ($rs->EOF)
		{
			$tpl->assign('row',"<tr><td colspan=\"21\" align=\"center\" class=\"TDBorder\"><br>No Employee Data<br>&nbsp;</td></tr>");
		}

		if($did == ""){
			$department_name = "All";
		}else{
			$department_name = $base->dbGetOne("Select name_short from p_department where did='$did'");
		}

		$tpl->assign(array(
					'DID'		=> $did,
					'BULAN'	=> $bulan,
					'TAHUN'	=> $tahun,
					
					'VDEPARTMENT'	=> $department_name,
					'VBULAN'			=> $d->monthname[$bulan],
					'VTAHUN'			=> $tahun
		));

		while(!$rs->EOF){
			/*
			for($i = 1; $i < 13; $i++){
				$subtotal += $rs->fields[$i];
			}

			$total += $subtotal;*/
			
			$basesalary =($rs->fields['basesalary']==""?"0":$rs->fields['basesalary']);
			//echo "$basesalary"; fields'basesalary' diatas asalnya adalah salary
			$leavepayment = ($rs->fields['leavepayment']==""?"0":$rs->fields['leavepayment']);
			$overtime =($rs->fields['overtime']==""?"0":$rs->fields['overtime']);
			$thr =   ($rs->fields['thr']==""?"0":$rs->fields['thr']);
			$geo =   ($rs->fields['geographical']==""?"0":$rs->fields['geographical']);
			$tunjang =($rs->fields['tunjanganpajak']==""?"0":$rs->fields['tunjanganpajak']);
			$pesangon =   ($rs->fields['pesangon']==""?"0":$rs->fields['pesangon']);
			$food =   ($rs->fields['foodallowance']==""?"0":$rs->fields['foodallowance']);
			$jamsostek =   ($rs->fields['jamsostekindividu']==""?"0":$rs->fields['jamsostekindividu']);
			//$pph = ($rs->fields['pphsebulan']==""?"0":$rs->fields['pphsebulan']);
			$pph =  ($rs->fields['pph21_terutang']==""?"0":$rs->fields['pph21_terutang']);
			$pphditanggung = ($rs->fields['pph21_ditanggung']==""?"0":$rs->fields['pph21_ditanggung']);
      $advance = ($rs->fields['advance']==""?"0":$rs->fields['advance']);
			$pph21_atas_bonus = ($rs->fields['pph21_atas_bonus']==""?"0":$rs->fields['pph21_atas_bonus']);
			
			//$totalgajikaryawan = ($basesalary + $leavepayment + $overtime + $thr + $geo + $tunjang + $pesangon) - ($jamsostek + $pph);
		//	$totalgajikaryawan = ($rs->fields['totalgaji'] - $pph21_atas_bonus);
		    //dodam rubah aturannya jadi seperti yang di bawah 
			$totalgajikaryawan = ($basesalary + $leavepayment + $overtime + $geo + $tunjang )- ($jamsostek + $pph + $pphditanggung + $advance );
			$jht = (($rs->fields['jhtcompany']==""?"0":$rs->fields['jhtcompany']) * ($rs->fields['salary'])) / 100;  
			$jkm =(($rs->fields['jkcompany']==""?"0":$rs->fields['jkcompany']) * ($rs->fields['salary'])) / 100;
			//echo	"totalgajikaryawan = $totalgajikaryawan<br>";
       
			// jkk == jumlah dari semua jaminan kecelakaan kerja dari company
			$jkk = 0;
			$jkk += ($rs->fields['jkkk1company']==""?"0":$rs->fields['jkkk1company']);
			$jkk += ($rs->fields['jkkk2company']==""?"0":$rs->fields['jkkk2company']);
			$jkk += ($rs->fields['jkkk3company']==""?"0":$rs->fields['jkkk3company']);
			$jkk += ($rs->fields['jkkk4company']==""?"0":$rs->fields['jkkk4company']);
			$jkk += ($rs->fields['jkkk5company']==""?"0":$rs->fields['jkkk5company']);
			$jkk =($jkk * ($rs->fields['salary'])) / 100;
			$pesangonacc = round((($rs->fields['pesangonaccrued']==""?"0":$rs->fields['pesangonaccrued']) * ($basesalary + $leavepayment)) / 12);
			$thracc = ($rs->fields['thraccrued']==""?"0":$rs->fields['thraccrued']  );
		//	$totalbeban = ($basesalary + $leavepayment + $overtime + $thr + $geo + $tunjang + $pesangon + $jamsostek + $pph +             $totalgajikaryawan + $jht + $jkm + $jkk + $pesangonacc + $thracc);
       $totalbeban = ($basesalary + $leavepayment + $overtime + $thr + $geo + $tunjang + $pesangon + $jamsostek + $pph + 
					 						$pph21_atas_bonus + $jht + $jkm + $jkk + $pesangonacc + $thracc + $advance );
 
			
    // echo "$basesalary";
//		 $test = ($basesalary + $tunjang + $leavepayment + $overtime + $jamsostek + $pph);
	//		echo "$test";
			
			$tpl->assignDynamic('row', array(
				'VNIK'							=> $base->dbGetOne("select nik from emp where pid='" . $rs->fields['pid'] . "'"),
				'VNAME'							=> ucwords($base->dbGetOne("SELECT name_real FROM person WHERE pid='".$rs->fields['pid']."'")),
				'VBASESALARY'				=> number_format($basesalary, 2, ",", "."),
				'VLEAVE'						=> number_format($leavepayment,2, ",", "."),				
				'VOVERTIME' 				=> number_format($overtime,2, ",", "."),
				'VTHR'							=> number_format($thr,2, ",", "."),
				'VGEO'							=> number_format($geo,2, ",", "."),
				'VTAXALLOWANCE'			=> number_format($tunjang,2, ",", "."),
				'VPESANGON'					=> number_format($pesangon,2, ",", "."),
				'VADVANCE'					=> number_format($advance,2, ",", "."),
				'VJAMSOSTEK'				=> number_format($jamsostek,2, ",", "."),
				'VPPH'							=> number_format($pph,2, ",", "."),
				'VPPH_THR'					=> number_format($pph21_atas_bonus, 2, ",", "."),
				'VPPHDITANGGUNG'		=> number_format($pphditanggung,2, ",", "."),
				'VTOTALGAJIKARYAWAN'=> number_format($totalgajikaryawan,2, ",", "."),

				'VJHT'							=> number_format($jht,2, ",", "."),
				'VJKK'							=> number_format($jkk,2, ",", "."),
				'VJKM'							=> number_format($jkm,2, ",", "."),
				//'VJMSTKPRS'					=> ($rs->fields['jamsostekcompany']==""?"0":$rs->fields['jamsostekcompany']),

				'VPESANGONACC'			=> number_format($pesangonacc,2, ",", "."),
				'VTHRACC'						=> number_format($thracc,2, ",", "."),
				'VTOTALBEBAN'				=> number_format($totalbeban,2, ",", ".")
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();

			$vgbasesalary += $basesalary;
			$vgleavepayment += $leavepayment;
			$vgovertime += $overtime;
			$vgthr += $thr;
			$vggeo += $geo;
			$vgtunjang += $tunjang;
			$vgpesangon += $pesangon;
			$vgadvance += $advance;
			$vgjamsostek += $jamsostek;
			$vgpph += $pph;
			$vgpph21_atas_bonus += $pph21_atas_bonus;
			$vgpphditanggung += $pphditanggung;
			$vgtotalgajikarwayan += $totalgajikaryawan;
			/*
			echo	"totalgajikaryawan2 = $totalgajikaryawan<br>";
			echo	"vgtotalgajikarwayan = $vgtotalgajikarwayan<br>";
			*/

			$vgjht += $jht;
			$vgjkm += $jkm;
			$vgjkk += $jkk;
			$vgpesangonacc += $pesangonacc;
			$vgthracc += $thracc;
			$vgtotalbeban += $totalbeban;
		}
/*		
		$vgovertime = $base->dbGetOne("SELECT sum(cast(overtime as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgthr = $base->dbGetOne("SELECT sum(cast(thr as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgfood = $base->dbGetOne("SELECT sum(cast(foodallowance as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vggeo = $base->dbGetOne("SELECT sum(cast(geographical as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgleave = $base->dbGetOne("SELECT sum(cast(leavepayment as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgtunjang = $base->dbGetOne("SELECT sum(cast(tunjanganpajak as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgpesangon = $base->dbGetOne("SELECT sum(cast(pesangon as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgjmstkprs = $base->dbGetOne("SELECT sum(cast(jamsostekcompany as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgjamsostek = $base->dbGetOne("SELECT sum(cast(jamsostekindividu as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
		$vgpph = $base->dbGetOne("SELECT sum(cast(pphsebulan as decimal)) FROM p_person_salary where tahun='$tahun' and bulan='$bulan' and pid in ($sql_emp)");
*/

		$tpl->assign(array(
				'VGBASESALARY'			=> number_format($vgbasesalary, 2, ",", "."),
				'VGLEAVE'						=> number_format($vgleavepayment, 2, ",", "."),
				'VGOVERTIME' 				=> number_format($vgovertime, 2, ",", "."),
				'VGTHR'							=> number_format($vgthr, 2, ",", "."),
				'VGGEO'							=> number_format($vggeo, 2, ",", "."),
				'VGTAXALLOWANCE'		=> number_format($vgtunjang, 2, ",", "."),
				'VGPESANGON'				=> number_format($vgpesangon,2, ",", "."),
				'VGADVANCE'					=> number_format($vgadvance,2, ",", "."),
				'VGJAMSOSTEK'				=> number_format($vgjamsostek,2, ",", "."),
				'VGPPH'							=> number_format($vgpph,2, ",", "."),
				'VGPPH_THR'					=> number_format($vgpph21_atas_bonus, 2, ",", "."),
				'VGPPHDITANGGUNG'		=> number_format ($vgpphditanggung,2, ",", "."),
				'VGTOTALGAJIKARYAWAN'=>number_format($vgtotalgajikarwayan,2, ",", "."),
        'VGJHT'							=> number_format ($vgjht,2, ",", "."),
				'VGJKK'							=> number_format($vgjkk,2, ",", "."),
				'VGJKM'							=> number_format($vgjkm,2, ",", "."),
				//'VJMSTKPRS'					=> ($rs->fields['jamsostekcompany']==""?"0":$rs->fields['jamsostekcompany']),

				'VGPESANGONACC'			=> number_format($vgpesangonacc,2, ",", "."),
				'VGTHRACC'					=> number_format ($vgthracc,2, ",", "."),
				'VGTOTALBEBAN'			=> number_format($vgtotalbeban,2, ",", ".")
		));

		// CARI TOTAL SELURUHNYA
		$sql_total = "select * from p_person_salary where tahun='$tahun' and bulan='$bulan'";

		if($counter > 0){
			$sql_total = $sql_total." and pid in ($sql_emp) order by pid";
		}else{
			$sql_total = $sql_total." order by pid";
		}

		$rs_total = $base->db->Execute($sql_total);

		while(!$rs_total->EOF){
			$basesalary		= ($rs_total->fields['salary']==""?"0":$rs_total->fields['salary']);
			$leavepayment	= ($rs_total->fields['leavepayment']==""?"0":$rs_total->fields['leavepayment']);
			$overtime			= ($rs_total->fields['overtime']==""?"0":$rs_total->fields['overtime']);
			$thr					= ($rs_total->fields['thr']==""?"0":$rs_total->fields['thr']);
			$geo					= ($rs_total->fields['geographical']==""?"0":$rs_total->fields['geographical']);
			$tunjang			= ($rs_total->fields['tunjanganpajak']==""?"0":$rs_total->fields['tunjanganpajak']);
			$pesangon			= ($rs_total->fields['pesangon']==""?"0":$rs_total->fields['pesangon']);
			$advance					= ($rs_total->fields['advance']==""?"0":$rs_total->fields['advance']);
			$jamsostek		= ($rs_total->fields['jamsostekindividu']==""?"0":$rs_total->fields['jamsostekindividu']);
			//$pph					= ($rs_total->fields['pphsebulan']==""?"0":$rs_total->fields['pphsebulan']);
			$pph					= ($rs_total->fields['pph21_terutang']==""?"0":$rs_total->fields['pph21_terutang']);
			$pphditanggung= ($rs_total->fields['pph21_ditanggung']==""?"0":$rs_total->fields['pph21_ditanggung']);
			$pph21_atas_bonus = ($rs_total->fields['pph21_atas_bonus']==""?"0":$rs_total->fields['pph21_atas_bonus']);

			//$totalgajikaryawan = ($basesalary + $leavepayment + $overtime + $thr + $geo + $tunjang + pesangon) - ($jamsostek + $pph);
			//$totalgajikaryawan = $rs_total->fields['totalgaji'] - $pph21_atas_bonus;
			$totalgajikaryawan = ($basesalary + $leavepayment + $overtime + $geo + $tunjang )- ($jamsostek + $pph + $pphditanggung + $advance );

			$jht = (($rs_total->fields['jhtcompany']==""?"0":$rs_total->fields['jhtcompany']) * ($basesalary + $leavepayment)) / 100;
			$jkm = (($rs_total->fields['jkcompany']==""?"0":$rs_total->fields['jkcompany']) * ($basesalary + $leavepayment)) / 100;

			// jkk == jumlah dari semua jaminan kecelakaan kerja dari company
			$jkk = 0;
			$jkk += ($rs_total->fields['jkkk1company']==""?"0":$rs_total->fields['jkkk1company']);
			$jkk += ($rs_total->fields['jkkk2company']==""?"0":$rs_total->fields['jkkk2company']);
			$jkk += ($rs_total->fields['jkkk3company']==""?"0":$rs_total->fields['jkkk3company']);
			$jkk += ($rs_total->fields['jkkk4company']==""?"0":$rs_total->fields['jkkk4company']);
			$jkk += ($rs_total->fields['jkkk5company']==""?"0":$rs_total->fields['jkkk5company']);
			$jkk = ($jkk * ($basesalary + $leavepayment)) / 100;
			$pesangonacc = round((($rs_total->fields['pesangonaccrued']==""?"0":$rs_total->fields['pesangonaccrued']) * ($basesalary + $leavepayment)) / 12);
			$thracc = ($rs_total->fields['thraccrued']==""?"0":$rs_total->fields['thraccrued']);
//			$totalbeban = $basesalary + $leavepayment + $overtime + $thr + $geo + $tunjang + $pesangon + $food + $jamsostek + $pph +      
//										$totalgajikaryawan +  $jht + $jkm + $jkk + $pesangonacc + $thracc;
			$totalbeban = $basesalary + $leavepayment + $overtime + $thr + $geo + $tunjang + $pesangon + $jamsostek + $pph + 
										$pph21_atas_bonus + $jht + $jkm + $jkk + $pesangonacc + $thracc + $advance ;
//			$totalbeban+= $food + $totalgajikaryawan;

			$vtbasesalary += $basesalary;
			$vtleavepayment += $leavepayment;
			$vtovertime += $overtime;
			$vtthr += $thr;
			$vtgeo += $geo;
			$vttunjang += $tunjang;
			$vtpesangon += $pesangon;
			$vtadvance += $advance;
			$vtjamsostek += $jamsostek;
			$vtpph += $pph;
			$vtpph21_atas_bonus += $pph21_atas_bonus;
			$vtpphditanggung += $pphditanggung;
			$vttotalgajikarwayan += $totalgajikaryawan;

			$vtjht += $jht;
			$vtjkm += $jkm;
			$vtjkk += $jkk;
			$vtpesangonacc += $pesangonacc;
			$vtthracc += $thracc;
			$vttotalbeban += $totalbeban;

			$rs_total->MoveNext();
		}
		
		$tpl->assign(array(
				'VTBASESALARY'			=>  number_format($vtbasesalary, 2, ",", "."),
				'VTLEAVE'						=>  number_format($vtleavepayment, 2, ",", "."),
				'VTOVERTIME' 				=>  number_format( $vtovertime, 2, ",","."),
				'VTTHR'							=>  number_format($vtthr,  2, ",","."),
				'VTGEO'							=>  number_format($vtgeo, 2, ",","."),
				'VTTAXALLOWANCE'		=>  number_format($vttunjang, 2, ",","."),
				'VTPESANGON'				=>  number_format($vtpesangon, 2, ",","."),
				'VTADVANCE'					=>  number_format($vtadvance, 2, ",","."),
				'VTJAMSOSTEK'				=>  number_format($vtjamsostek, 2, ",","."),
				'VTPPH'							=>  number_format($vtpph, 2, ",","."),
				'VTPPH_THR'					=>	number_format($vtpph21_atas_bonus, 2, ",", "."),
				'VTPPHDITANGGUNG'		=>  number_format($vtpphditanggung, 2, ",","."),
				'VTTOTALGAJIKARYAWAN'=> number_format($vttotalgajikarwayan, 2, ",","."),

				'VTJHT'							=> number_format($vtjht, 2, ",","."),
				'VTJKK'							=> number_format($vtjkk, 2, ",","."),
				'VTJKM'							=> number_format($vtjkm, 2, ",","."),
				//'VJMSTKPRS'					=> ($rs->fields['jamsostekcompany']==""?"0":$rs->fields['jamsostekcompany']),

				'VTPESANGONACC'			=> number_format($vtpesangonacc, 2, ",","."),
				'VTTHRACC'					=> number_format($vtthracc, 2, ",","."),
				'VTTOTALBEBAN'			=> number_format($vttotalbeban, 2, ",",".")
		));

		$this->tpl = $tpl;
	}/*}}}*/
	
    function sub_payroll_report_list_salary($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('payroll_report_list_salary.html');
        
        $d = new DateParse();
        $did   = $this->get_var('did');
        $tahun = $this->get_var('tahun',date('Y'));
		$bulan = $this->get_var('bulan',date('n'));
        
        $sql_department = "(SELECT 'ALL' AS name_short, -1 AS did) UNION ALL (SELECT name_short, did FROM p_department ORDER BY name_short)";
		$rs_department  = $base->dbQuery($sql_department);
        
        if($did != "-1"){
			$sql_emp = $sql_emp." where did='".$did."'";
			$counter++;
			$sql_tmp = "select name_short from p_department where did='".$did."'";
			$rs_did_tmp = $base->db->Execute($sql_tmp);
		}
        
        $tpl->assign(array(
              'TITLE'               => $base->getLang('Report List Salary'),
              'Periode'             => $base->getLang('Periode'),
              'Department'          => $base->getLang('Department'),
              'Jabatan'             => $base->getlang('Jabatan'),
              'Tampilkan'           => $base->getLang('Tampilkan'),
              'BULAN_MENUITEM'	    => $d->get_combo_option_month_long($bulan),
		      		'TAHUN_MENUITEM'	    => $d->get_combo_option_year($tahun, $tahun-10, $tahun+10),
              'DEPARTMENT_MENUITEM'	=> $rs_department->GetMenu('did', $rs_did_tmp->fields[0], false, false, 0, " class='textbox' id='did'"),
        ));
        
        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_popup_report_salary($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('print_report_salary.html');
        $tpl->defineDynamicBlock('list');
        $d = new DateParse();
        $base->db_debug =true;
        $did   = $this->get_var('did');
        $bulan = $this->get_var('bulan');
        $tahun = $this->get_var('tahun');
        $nama_perusahaan = $base->dbGetOne("SELECT data from configs WHERE confname='company_name'");
        
        $tpl->assign(array(
              'TITLE'   => $base->getLang('Laporan Penggajian Karyawan ').$nama_perusahaan,
              'PERIODE' => $base->getLang('Periode ').$d->monthname[$bulan].' '.$tahun,
              'VDEPT'   => ($did=='-1')?"ALL":$base->dbGetOne("Select name_short from p_department where did='$did'")
        ));
        
        $sql ="SELECT a.*, b.name_real, c.nik
               FROM p_person_salary_rep a 
               INNER JOIN person b ON(a.pid=b.pid)
               INNER JOIN emp c ON(a.pid=c.pid)
               WHERE tahun=$tahun AND bulan=$bulan";
        
        $sql_emp = "SELECT pid FROM emp";
		
        if($did != "-1") 
        {
            $sql_emp  = $sql_emp." where did='".$did."'";
		    $sql_emp .= " order by pid";
            $sql     .= " AND a.pid IN ($sql_emp)";
        }
        
        $rs = $base->dbQuery($sql);
        
        if($rs->EOF)
        {
            $tpl->assign('list',"<tr><td colspan='31'>".$base->getLang('Tidak ada data')."</td></tr>");
        }
        
        while(!$rs->EOF)
        {
            $tpl->assignDynamic('list',array(
                  'VNIK'        => $rs->fields['nik'],
                  'VNAMA'       => $rs->fields['name_real'],
                  'VSTATUS'     => ($rs->fields['ptkp_is_kawin']=='t')?"Kawin":"Belum Kawin",
                  'VTUNJ_KAWIN' => number_format($rs->fields['ptkp_is_kawin_val'],2,',','.'),
                  'V1'          => number_format($rs->fields['r01_gaji'],2,',','.'),
                  'V2'          => number_format($rs->fields['r02_tunjangan_pph'],2,',','.'),
                  'V3'          => number_format($rs->fields['r03_tunjangan_lain'],2,',','.'),
                  'V4'          => number_format($rs->fields['r04_honorarium'],2,',','.'),
                  'V5'          => number_format($rs->fields['r05_premi_asuransi'],2,',','.'),
                  'V6'          => number_format($rs->fields['r06_natura'],2,',','.'),
                  'V7'          => number_format($rs->fields['r07_jml_r01_r02'],2,',','.'),
                  'V8'          => number_format($rs->fields['r08_bonus'],2,',','.'),
                  'V9'          => number_format($rs->fields['r09_jml_r07_r08'],2,',','.'),
                  'V10'         => number_format($rs->fields['r10_biaya_jabatan_r07'],2,',','.'),
                  'V11'         => number_format($rs->fields['r11_biaya_jabatan_r08'],2,',','.'),
                  'V12'         => number_format($rs->fields['r12_iuran_pensiun'],2,',','.'),
                  'V13'         => number_format($rs->fields['r13_jml_r10_r12'],2,',','.'),
                  'V14'         => number_format($rs->fields['r14_jml_netto_r09_r13'],2,',','.'),
                  'V15'         => number_format($rs->fields['r15_penghasilan_sblm'],2,',','.'),
                  'V16'         => number_format($rs->fields['r16_penghasilan_setahun'],2,',','.'),
                  'V17'         => number_format($rs->fields['r17_ptkp'],2,',','.'),
                  'V18'         => number_format($rs->fields['r18_ptkp_setahun'],2,',','.'),
                  'V19'         => number_format($rs->fields['r19_pph_setahun'],2,',','.'),
                  'V20'         => number_format($rs->fields['r20_pph_dipotong_sblm'],2,',','.'),
                  'V21'         => number_format($rs->fields['r21_pph_nonbonus'],2,',','.'),
                  'V22'         => number_format($rs->fields['r22_pph_bonus'],2,',','.'),
                  'V23'         => number_format($rs->fields['r23_pph_dipotong'],2,',','.'),
                  'V24'         => number_format($rs->fields['r24_pph_disetor'],2,',','.'),
                  'V25'         => number_format($rs->fields['r25_ssp_dtp'],2,',','.'),
                  'V26'         => number_format($rs->fields['r26_ssp'],2,',','.'),
                  'V27'         => number_format($rs->fields['r27_pph_kurang_lebih'],2,',','.'),                   
            ));
            
            $rs->movenext();
            $tpl->parseConcatDynamic('list');
        }
        
        $this->tpl = $tpl;
    }/*}}}*/
		
		function sub_report_perhitungan_jamsostek($base)/*{{{*/
		{
			$m = $this->get_var('bulan', date('n'));
			$y = $this->get_var('tahun', date('Y'));
				
			$d = new dateparse();
			if($this->get_var('act') != 'show')
			{
				$tpl = $base->_get_tpl('payroll_report_jamsostek_search.html');
				
				$tpl->assign(array(
					'TITLE'	=> 'PERHITUNGAN IURAN (F2)',
					'VMOD'	=> 'payroll_report_popup',
					'VCMD'	=> 'report_perhitungan_jamsostek',
					'Periode'             => $base->getLang('Periode'),
					'Tampilkan'           => $base->getLang('Tampilkan'),
					'BULAN_MENUITEM'	    => $d->get_combo_option_month_long($m),
					'TAHUN_MENUITEM'	    => $d->get_combo_option_year($y, $y-10, $y+10),
				));
			}
			else
			{
				$tpl = $base->_get_tpl('payroll_report_jamsostek.html');
				
				$sq2 = "SELECT COUNT(CASE WHEN date_trunc('month', a.start_j) <= '".$y."-".$m."-1'::date - interval '1 month' THEN empid END) as tk_lalu
									, COUNT(CASE WHEN date_trunc('month', a.start_j) = '".$y."-".$m."-1'::date THEN empid END ) as tk_penambahan
									, COUNT(CASE WHEN date_trunc('month', a.stop_j) = '".$y."-".$m."-1'::date THEN empid END ) as tk_pengurangan
									, COUNT(CASE WHEN date_trunc('month', a.start_j) < '".$y."-".$m."-1'::date AND (b.upah_skr > upah_lalu) THEN empid END) AS tk_naik
									, SUM(CASE WHEN date_trunc('month', a.start_j) <= '".$y."-".$m."-1'::date - interval '1 month' THEN b.upah_lalu END) as up_lalu
									, SUM(CASE WHEN date_trunc('month', a.start_j) = '".$y."-".$m."-1'::date THEN b.upah_skr END) as up_penambahan
									, SUM(CASE WHEN date_trunc('month', a.stop_j) = '".$y."-".$m."-1'::date THEN b.upah_lalu END) as up_pengurangan
									, SUM(CASE WHEN date_trunc('month', a.start_j) < '".$y."-".$m."-1'::date AND (b.upah_skr > upah_lalu) THEN (b.upah_skr - upah_lalu) ELSE 0 END) as up_naik
							FROM emp a 
							JOIN (SELECT b.pid
									,SUM(CASE WHEN DATE(b.tahun||'-'||b.bulan||'-1') = '".$y."-".$m."-1'::date - interval '1 month' THEN b.numval ELSE 0 END) AS upah_lalu
											,SUM(CASE WHEN DATE(b.tahun||'-'||b.bulan||'-1') = '".$y."-".$m."-1'::date THEN b.numval ELSE 0 END) AS upah_skr
									FROM p_person_transaction b
										WHERE DATE(b.tahun||'-'||b.bulan||'-1') BETWEEN '".$y."-".$m."-1'::date - interval '1 month' AND '".$y."-".$m."-1'::date
											AND b.kopid=2
										GROUP BY b.pid
										) b ON (a.pid=b.pid)
							WHERE date_trunc('month', a.start_j) <= '".$y."-".$m."-1'::date OR date_trunc('month', a.stop_j) <= '".$y."-".$m."-1'::date";
				$rs2 = $base->dbQuery($sq2);

				$sq3 = "SELECT SUM(CASE WHEN a.kopid=4 THEN a.numval ELSE 0 END) AS jkk,
									SUM(CASE WHEN a.kopid IN (5,10) THEN a.numval ELSE 0 END) AS jht,
										SUM(CASE WHEN a.kopid=6 THEN a.numval ELSE 0 END) AS jkm,
										SUM(CASE WHEN a.kopid=2 THEN a.numval ELSE 0 END) AS salary
								FROM p_person_transaction a, emp b
								WHERE a.pid=b.pid AND a.kopid IN (2,4,5,6,10) AND a.bulan=".$m." AND a.tahun=".$y."
									AND date_trunc('month', b.start_j) <= '".$y."-".$m."-1'::date ";
				
				$rs3 = $base->dbQuery($sq3);
				
				$jml_2 = $rs2->fields['up_lalu'] + $rs2->fields['up_penambahan'] - $rs2->fields['up_pengurangan'] + $rs2->fields['up_naik'];
				$jml_3 = ((0.24/100)*$rs3->fields['salary'])+((5.70/100)*$rs3->fields['salary'])+((0.30/100)*$rs3->fields['salary']);
				$jml_total = $jml_3;
				
				$tpl->assign(array(
					'TITLE'	=> 'PERHITUNGAN IURAN (F2)',
					'VBLN'	=> $d->namabulan[$m],
					'VTHN'	=> $y,
					'VTGL'	=> date("d/m/Y"),
					'TK_A'	=> $rs2->fields['tk_lalu'],
					'TK_B'	=> $rs2->fields['tk_penambahan'],
					'TK_C'	=> $rs2->fields['tk_pengurangan'],
					'TK_D'	=> $rs2->fields['tk_naik'],
					'TK_E'	=> $rs2->fields['tk_lalu'] + $rs2->fields['tk_penambahan'] - $rs2->fields['tk_pengurangan'] + $rs2->fields['tk_naik'],
					'U_A'		=> $this->format_money($base, $rs2->fields['up_lalu']),
					'U_B'		=> $this->format_money($base, $rs2->fields['up_penambahan']),
					'U_C'		=> $this->format_money($base, $rs2->fields['up_pengurangan']),
					'U_D'		=> $this->format_money($base, $rs2->fields['up_naik']),
					'U_E'		=> $this->format_money($base, $jml_2),
					
					'JU_A'	=> $this->format_money($base, $rs3->fields['salary']),
					'JU_B'	=> $this->format_money($base, $rs3->fields['salary']),
					'JU_C'	=> $this->format_money($base, $rs3->fields['salary']),
					'JU_D'	=> $this->format_money($base, $rs3->fields['salary']),
					'JU_E'	=> '',
					'T_A'		=> '0.24%',
					'T_B'		=> '5.70%',
					'T_C'		=> '0.30%',
					'T_D'		=> '',
					'T_E'		=> '',
					'JI_A'	=> $this->format_money($base, (0.24/100)*$rs3->fields['salary']),
					'JI_B'	=> $this->format_money($base, (5.70/100)*$rs3->fields['salary']),
					'JI_C'	=> $this->format_money($base, (0.30/100)*$rs3->fields['salary']),
					'JI_D'	=> '',
					'JI_AV'	=> '',
					'JI_BV'	=> '',
					'JI_CV'	=> '',
					'JI_DV'	=> '',
					'JI_EV'	=> '',
					'VJML_IURAN'	=> '',
					'JI_E'	=>  $this->format_money($base, $jml_3),
					
					'VJML_SELURUHNYA'	=> $this->format_money($base, $jml_total),
				));
			}
			
			$this->tpl = $tpl;
		
		}/*}}}*/
		
		function sub_daftar_upah_tenaga_kerja($base)/*{{{*/
		{
			//$base->db->debug = true;
      $m = $this->get_var('bulan', date('n'));
			$y = $this->get_var('tahun', date('Y'));
			$d = new dateparse();
			
			if($this->get_var('act') != 'show')
			{
				$tpl = $base->_get_tpl('payroll_report_jamsostek_search.html');
				
				$tpl->assign(array(
					'TITLE'	=> 'DAFTAR UPAH TENAGA KERJA',
					'VMOD'	=> 'payroll_report_popup',
					'VCMD'	=> 'daftar_upah_tenaga_kerja',
					'Periode'             => $base->getLang('Periode'),
					'Tampilkan'           => $base->getLang('Tampilkan'),
					'BULAN_MENUITEM'	    => $d->get_combo_option_month_long($m),
					'TAHUN_MENUITEM'	    => $d->get_combo_option_year($y, $y-10, $y+10),
				));
			}
			else
			{
				$tpl = $base->_get_tpl('payroll_daftar_upah_tenaga_kerja.html');
				$tpl->defineDynamicBlock('row');
				
				$sql = "SELECT b.pid, b.nik,c.name_real, b.nomor_jamsostek,
								SUM(CASE WHEN a.kopid=4 THEN a.numval ELSE 0 END) AS jkk,
								SUM(CASE WHEN a.kopid IN (5,10) THEN a.numval ELSE 0 END) AS jht,
								SUM(CASE WHEN a.kopid=6 THEN a.numval ELSE 0 END) AS jkm,
								SUM(CASE WHEN a.kopid=2 THEN a.numval ELSE 0 END) AS salary,
								SUM(CASE WHEN a.kopid IN (4,5,6,10) THEN numval ELSE 0 END) AS iuran
								FROM p_person_transaction a, emp b, person c
								WHERE a.pid=b.pid AND b.pid=c.pid AND a.kopid IN (2,4,5,6,10) AND a.bulan=".$m." AND a.tahun=".$y."
									--AND date_trunc('month', b.start_j) <= '".$y."-".$m."-1'::date			
								GROUP BY b.pid, b.nik,c.name_real, b.nomor_jamsostek";
				$rs = $base->dbQuery($sql);
				if($rs->EOF)
					$tpl->assign('row', '<tr><td colspan=9>No Data Found</td></tr>');
				
				while(!$rs->EOF)
				{
					if($rs->fields['jht'] == 0) { $rs->moveNext(); continue;}
					$tpl->assignDynamic('row', array(
						'VNO'	=> ++$i,
						'VNIK'	=> $rs->fields['nik'],
						'VKPJ'	=> $rs->fields['nomor_jamsostek'],
						'VNAMA'	=> $rs->fields['name_real'],
						'VUPAH'	=> $this->format_money($base, $rs->fields['salary']),
						'VJHT'	=> $this->format_money($base, $rs->fields['jht']),
						'VJKK'	=> $this->format_money($base, $rs->fields['jkk']),
						'VJKM'	=> $this->format_money($base, $rs->fields['jkm']),
						'VIURAN'	=> $this->format_money($base, $rs->fields['iuran']),
					));
					$tot_upah += $rs->fields['salary'];
					$tot_jht += $rs->fields['jht'];
					$tot_jkk += $rs->fields['jkk'];
					$tot_jkm += $rs->fields['jkm'];
					$tot_iuran += $rs->fields['iuan'];
					
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
				}
				
				$tpl->assign(array(
					'VTOT_UPAH'	=> $this->format_money($base, $tot_upah),
					'VTOT_JHT'	=> $this->format_money($base, $tot_jht),
					'VTOT_JKK'	=> $this->format_money($base, $tot_jkk),
					'VTOT_JKM'	=> $this->format_money($base, $tot_jkm),
					'VTOT_IURAN'	=> $this->format_money($base, $tot_iuran),
					
					'TITLE'	=> 'DAFTAR UPAH TENAGA KERJA',
					'VBLN'	=> $d->namabulan[$m],
					'VTHN'	=> $y,
				));
			}
			
			$this->tpl = $tpl;
		}/*}}}*/
		
		function sub_pendaftaran_jamsostek($base)/*{{{*/
		{
			$m = $this->get_var('bulan', date('n'));
			$y = $this->get_var('tahun', date('Y'));
			$d = new dateparse();
			
			if($this->get_var('act') != 'show')
			{
				$tpl = $base->_get_tpl('payroll_report_jamsostek_search.html');
				
				$tpl->assign(array(
					'TITLE'	=> 'PENDAFTARAAN TENAGA KERJA ( FORM 1A) & data Upah ',
					'VMOD'	=> 'payroll_report_popup',
					'VCMD'	=> 'pendaftaran_jamsostek',
					'Periode'             => $base->getLang('Periode'),
					'Tampilkan'           => $base->getLang('Tampilkan'),
					'BULAN_MENUITEM'	    => $d->get_combo_option_month_long($m),
					'TAHUN_MENUITEM'	    => $d->get_combo_option_year($y, $y-10, $y+10),
				));
			}
			else
			{
				$tpl = $base->_get_tpl('payroll_pendaftaran_jamsostek.html');
				$tpl->defineDynamicBlock('row');
				
				$sql = "SELECT a.base_sallary, a.nik, a.nomor_jamsostek, b.*, ptkp_is_kawin, r01_gaji as salary,
									to_char(date_birth, 'dd/mm/yyyy') as tgl_lahir
								FROM emp a, person b
								LEFT JOIN p_person_salary_rep c ON (b.pid=c.pid AND c.bulan=".$m." AND c.tahun=".$y.")
								WHERE a.pid=b.pid AND DATE_TRUNC('month', start_j) = '".$y."-".$m."-1'::date
								";
				$rs = $base->dbQuery($sql);
				if($rs->EOF)
					$tpl->assign('row', '<tr><td colspan=14>No Data Found</td></tr>');
				
				while(!$rs->EOF)
				{
					$tpl->assignDynamic('row', array(
						'VNO'	=> ++$i,
						'VKPJ'	=> $rs->fields['nomor_jamsostek'],
						'VNIK'	=> $rs->fields['nik'],
						'VNAMA'	=> $rs->fields['name_real'],
						'VTMP_LAHIR'	=> $rs->fields['birth_place'],
						'VTGL_LAHIR'	=> $rs->fields['tgl_lahir'],
						'VJK'	=> ($rs->fields['sex'] == 'm') ? 'L' : 'P',
						'VSTATUS'	=> ($rs->fields['ptkp_is_kawin'] == 't') ? 'Y' : 'T',
						'VKTP'	=> $rs->fields['no_ktp'],
						'VMASA_KTP'	=> $rs->fields[''],
						'VNAMA_IBU'	=> $rs->fields['ibu'],
						'VKODE_PAKET'	=> $rs->fields['L'],
						'VALAMAT'	=> $rs->fields['addr_str'] . ' ' . $rs->fields['addr_city'],
						'VUPAH'	=> $this->format_money($base, $rs->fields['salary']),
					));
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
				}
				
				$tpl->assign(array(
					'TITLE'	=> 'PENDAFTARAAN TENAGA KERJA ( FORM 1A) & data Upah',
					'VBLN'	=> $d->namabulan[$m],
					'VTHN'	=> $y,
				));
			}
			
			$this->tpl = $tpl;
		}/*}}}*/
}
?>
