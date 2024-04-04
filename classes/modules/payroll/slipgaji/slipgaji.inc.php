<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('akun');

class slipgaji extends Payroll {
	var $tpl = "";
	var $modname = "slipgaji";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function slipgaji(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("slipgaji: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("slipgaji: no submenu '$submenu' function");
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
		else return $this->sub_list_slipgaji($base);
	}/*}}}*/


	function sub_list_slipgaji($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_list_person_slipgaji.html");
		$tpl->defineDynamicBlock('row');

		$did = $this->get_var("did");
		$tahun = $this->get_var('tahun');
		$bulan = $this->get_var('bulan');
		// From Nik
		$from = $this->get_var('from');
		$to = $this->get_var('to');
		
		$addsql = '';
		if($from!='' && $to!='')
		{
			//$addsql .= " AND substring(c.nik from '....$') BETWEEN '$from' AND '$to'";
      $addsql .= " AND c.nik::integer BETWEEN '".$from."'::integer AND '".$to."'::integer";
		}
		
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
			
			$addsql .= " AND d.did=$did";
		}
		
		$menuitem = $d->get_combo_option_month_long($bulan);
		// cari tahu apakah tahun ini THR udah dibayarkan ato belom, kalau udah, tampilin menunya
		$thr = $base->db->Execute("select thr from p_person_salary where tahun='$tahun'");
		if($thr->RecordCount() > 0){	// thr udah dibayarkan
			if($bulan == "thr"){
				$selected = "selected";
			}else{
				$selected = "";
			}
			$menuitem .= "\n<option value=\"thr\" $selected>Slip THR</option>";
		}
		
		
		$tpl->Assign(array(
				'BULAN_MENUITEM'	=> $menuitem,
				'TAHUN_MENUITEM'	=> $d->get_combo_option_year($tahun, $tahun-10, $tahun+10),
				'DEPARTMENT_MENUITEM'	=> $rs_department->GetMenu('did', $rs_did_tmp->fields[0], true, false, 0, " class='textbox'"),
				'TITLE1'	=> $base->getLang('Monthly Salary'),
        'VFROM' => $from,
        'VTO' => $to,
		));
		
		
		if($bulan == "thr"){
			$bulanthr = $base->dbGetOne("select distinct(bulan) from p_person_salary where thr != '0' and tahun='$tahun'");
			if($bulanthr){
				// ambil hanya employee yang thr nya sudah dibayarkan
				$sql = "select pid from p_person_salary where tahun='$tahun' and bulan='$bulanthr' and thr > 0";
			}else{
				$sql = "select pid from p_person_salary where bulan='0' and tahun='0' and thr > 0";
			}

			if($counter > 0){
				$sql = $sql." and pid in ($sql_emp)";
			}else{
				//$sql = $sql." order by pid";
			}
		}else{
			$sql = "select pid from p_person_salary where tahun='$tahun' and bulan='$bulan'";
			$sql = "select a.pid,c.nik,b.name_real 
					from p_person_salary a
					JOIN person b ON (a.pid=b.pid)
					JOIN emp c ON (b.pid=c.pid)
					JOIN p_department d ON (c.did=d.did)
					where tahun='$tahun' and bulan='$bulan' $addsql";
		}

		// check, apakah pid ini masih ada di tabel person
		$sql .= " order by pid";

		$rs = $base->dbquery($sql);

		
		if ($rs->EOF)
		{
			//$tpl->assign('row','');
			$tpl->assign('row', "<tr bgcolor=\"#FFFFFF\"><td colspan=\"2\"><br>No Data For This Month<br><br></td></tr>");
		}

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
		/*
		for($y = 0; $y < count($links); $y++){
			$l .= $links[$y]."&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT', $l);
		*/
		#echo ("<pre>".$sql."</pre>");
		while(!$rs->EOF)
		{
			$nik = $rs->fields['nik']; //$base->dbGetOne("select nik from emp where pid='" . $rs->fields['pid'] . "'");
			$pid = $rs->fields['pid'];
			$nama = $rs->fields['name_real'];//ucwords($base->dbGetOne("SELECT name_real FROM person WHERE pid='".$rs->fields['pid']."'"));

			if($bulan == "thr"){
				$heref = "?mod=payroll_slipgaji_popup&cmd=detail_slipgaji_thr";
			}else{
				$heref = "?mod=payroll_slipgaji_popup&cmd=detail_slipgaji";
			}
			$heref .= "&pid=$pid&name=$nama&bulan=$bulan&tahun=$tahun";
			
			$thp = $base->dbGetOne("select coalesce(thp,0) from p_person_salary_rep where pid =".$pid." AND bulan = ".$bulan." AND tahun = ".$tahun." ");
		
			if($thp <= 0) $thp = 0;
			
			$tpl->assignDynamic('row', array(
				'VNIK'			=> $nik,//$base->dbGetOne("select nik from emp where pid='" . $rs->fields['pid'] . "'"),
				'VPID'			=> $pid,
				'VNAME'			=> $nama,//ucwords($base->dbGetOne("SELECT name_real FROM person WHERE pid='".$rs->fields['pid']."'")),
				'VBULAN'		=> $bulan,
				'VTAHUN'		=> $tahun,
				'HEREF'			=> $heref,
				'VTHP'			=> $this->format_money($base,$thp),
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}


		$this->tpl=$tpl;
	}/*}}}*/
	
	function sub_print_slipgaji($base)/*{{{*/
	{
		//$tpl = $base->_get_tpl("one_var.html");
		$tpl = $base->_get_tpl("payroll_slipgaji.html");
		$tpl1 =& $tpl->defineDynamicBlock("print");
		$tpl2 =& $tpl1->defineDynamicBlock("tambah");
		$tpl3 =& $tpl1->defineDynamicBlock("kurang");
		//$base->db->debug = true;		
		$did = $this->get_var("did");
		$tahun = $this->get_var('tahun');
		$bulan = $this->get_var('bulan');
		// From Nik
		$from = $this->get_var('from');
		$to = $this->get_var('to');
		
		$addsql = '';
		if($from!='' && $to!='')
		{
			//$addsql .= " AND substring(c.nik from '....$') BETWEEN '$from' AND '$to'";
      $addsql .= " AND c.nik::integer BETWEEN '".$from."'::integer AND '".$to."'::integer";
		}
		
		if($bulan == ""){
			$bulan = Date("n");
		}
		if($tahun == ""){
			$tahun = Date("Y");
		}

		$d = new DateParse();
		
		if($did != ""){
			$addsql .= " AND d.did=$did";
		}
		
		if($bulan == "thr"){
			$bulanthr = $base->dbGetOne("select distinct(bulan) from p_person_salary where thr != '0' and tahun='$tahun'");
			if($bulanthr){
				// ambil hanya employee yang thr nya sudah dibayarkan
				$sql = "select pid from p_person_salary where tahun='$tahun' and bulan='$bulanthr' and thr > 0";
			}else{
				$sql = "select pid from p_person_salary where bulan='0' and tahun='0' and thr > 0";
			}

			if($counter > 0){
				$sql = $sql." and pid in ($sql_emp)";
			}else{
				//$sql = $sql." order by pid";
			}
		}else{
			$sql = "select pid from p_person_salary where tahun='$tahun' and bulan='$bulan'";
			$sql = "select a.pid,c.nik,b.name_real 
					from p_person_salary a
					JOIN person b ON (a.pid=b.pid)
					JOIN emp c ON (b.pid=c.pid)
					JOIN p_department d ON (c.did=d.did)
					where tahun='$tahun' and bulan='$bulan' $addsql";
		}

		// check, apakah pid ini masih ada di tabel person
		$sql .= " order by pid";

		$rs2 = $base->dbquery($sql);
	
		while(!$rs2->EOF)
		{		
			$pid = $rs2->fields['pid'];
			
			$thp = $base->dbGetOne("select coalesce(thp,0) from p_person_salary_rep where pid =".$pid." AND bulan = ".$bulan." AND tahun = ".$tahun." ");
			
			if($thp <= 0) $thp = 0;
			
			$rsid = $base->dbquery("select a.*, b.typename , c.dtname
									from emp a LEFT JOIN p_departement_title c ON a.job_type_nr = c.dtid ,p_emp_type b
									where a.etid = b.etid AND
										  a.pid=" .$pid);
			
			// masukkin detail Bank Account Ke Dalem Halaman
			$sql_bank_account = "select * from p_bank_account where empid=(select empid from emp where pid='$pid')";
			$rs_bank_account = $base->db->Execute($sql_bank_account);
			$bank_accont = "";
							
			while(!$rs_bank_account->EOF)
			{
				$bank_account .= $base->dbGetOne("select bank_name || ' ' || bank_cabang as bankname 
												  from p_bank 
												  where bankid = '".intval($rs_bank_account->fields['bankid'])."'");
				$bank_account .= " (Acc Name :". $rs_bank_account->fields['account_name'];
				$bank_account .= " , Acc No. :". $rs_bank_account->fields['account_no'];
				$bank_account .= ")<br>";
				$rs_bank_account->moveNext();
			}
      
      $ptkp = $base->dbGetOne("
        SELECT CASE WHEN a.ptkp_is_kawin = 'f' THEN 'TK'
      	WHEN a.ptkp_is_kawin = 't' AND a.ptkp_jml_tanggungan = 0 THEN 'K/0'
          WHEN a.ptkp_is_kawin = 't' AND a.ptkp_jml_tanggungan > 0 THEN 'K/' || a.ptkp_jml_tanggungan
          END AS ptkp
        FROM p_person_salary a
        WHERE a.pid=".$pid." AND a.bulan=".$bulan." AND a.tahun=".$tahun."
      ");

			$tpl->assignDynamic("print",array(
				'VPID'		=> $rsid->fields['nik'],
				'VSTATUS'	=> $base->dbGetOne("select ptkp_code from p_person_ptkp where ppid = (select status_id from person where pid='$pid')"),
				'VDID'		=> $base->dbGetOne("select name_short from p_department where did = (select did from emp where pid='$pid')"),
				'VNAME'		=> ucwords($base->dbGetOne("select name_real from person where pid='$pid'")),
				'VBULAN'	=> $d->monthname[$bulan],
				'VTAHUN'	=> $base->getLang($tahun),
				'NIK'		=> $base->getLang('NIK'),
				'POSISI'	=> $base->getLang('Posisi'),
				'REKENING'	=> $base->getLang('No. Rek.'),
				'TYPE'		=> $base->getLang('Tipe'),
				
				'VNPWP'		=> $rsid->fields['npwp'],
				'VREK'		=> $bank_account,
				'VPOSISI'	=> $base->getLang('Posisi'),
				'VTYPE'		=> $rsid->fields['typename'],
				
				'PENAMBAH'	=> $base->getLang('PENAMBAH'),
				'PENGURANG'	=> $base->getLang('PENGURANG'),
				
				'THP'		=> $base->getLang('Take Home Pay'),
				'VTHP'		=> $this->format_money($base,$thp),
				'VNIK'		=> $rsid->fields['nik'],
				'VJABATAN'  => $rsid->fields['dtname'],
				'GRADE'   => $rsid->fields['grade'],
				'VBANK_ACC' => $rs_bank_account->fields['bank_name'],
				'VACC_NO' => $rs_bank_account->fields['account_no'],
				//'PTKP'	=> $base->dbGetOne("select ptkp_code from p_person_ptkp where ppid = (select status_id from person where pid='$pid')"),
				'PTKP'    => $ptkp,
        'VDEPARTEMEN'		=> $base->dbGetOne("select name_short from p_department where did = (select did from emp where pid='$pid')"),
				'VNAME'		=> ucwords($base->dbGetOne("select name_real from person where pid='$pid'")),
				'VBULAN'	=> $d->monthname[$bulan],
				'VTAHUN'	=> $base->getLang($tahun),
				'NIK'		=> $base->getLang('NIK'),
				'POSISI'	=> $base->getLang('Posisi'),
				'REKENING'	=> $base->getLang('No. Rek.'),
				'TYPE'		=> $base->getLang('Tipe'),
				
				'VNPWP'		=> $rsid->fields['npwp'],
				'VREK'		=> $bank_account,
				'VPOSISI'	=> $base->getLang('Posisi'),
				'VTYPE'		=> $rsid->fields['typename'],
				
				'PENAMBAH'	=> $base->getLang('PENGHASILAN'),
				'PENGURANG'	=> $base->getLang('POTONGAN'),
				
				'THP'		=> $base->getLang('Take Home Pay'),
				'TERBILANG' => $base->getLang('Terbilang'),
				'VTHP'		=> $this->format_money($base,$thp),
				'VTERBILANG'  => $base->money2string($thp, $_SESSION['language']),
			));
	
			/*$sql = "(SELECT a.kom_name,
						   coalesce(b.numval, 0) as numval,
						   a.is_penambahan
					FROM p_komponen_pp a
						 LEFT JOIN p_person_transaction b ON a.kopid = b.kopid AND b.pid = ".$pid." AND b.bulan = ".$bulan." AND b.tahun = ".$tahun."
					WHERE a.is_takehomepay IS TRUE
					ORDER BY a.sortnum)
					UNION ALL
					(SELECT 'PPH' as kom_name,
							coalesce((SELECT coalesce(r23_pph_dipotong,0)
									 FROM p_person_salary_rep 
									 WHERE pid =".$pid." AND 
										   bulan = ".$bulan." AND 
										   tahun = ".$tahun."),0),
							false as is_penambahan)";*/
      $sql = "(SELECT a.kom_name,
					   coalesce(b.numval, 0) as numval,
					   a.is_penambahan, a.is_takehomepay
				FROM p_komponen_pp a
					  JOIN p_person_transaction b ON a.kopid = b.kopid AND b.pid = ".$pid." AND b.bulan = ".$bulan." AND b.tahun = ".$tahun."
				WHERE 1=1  --AND a.is_takehomepay IS TRUE
				ORDER BY a.sortnum)
				UNION ALL
				(SELECT 'PPH21 Dipotong' as kom_name,
						coalesce((SELECT coalesce(r23_pph_dipotong,0)
								 FROM p_person_salary_rep 
								 WHERE pid =".$pid." AND 
									   bulan = ".$bulan." AND 
									   tahun = ".$tahun."),0),
						false as is_penambahan, false as is_takehomepay)";
						   
			$rs = $base->dbquery($sql);
			/*
			$tottambah = 0;
			$totkurang = 0;
			
			while(!$rs->EOF)
			{
				if($rs->fields['is_penambahan']=='t')
				{
					$tottambah += $rs->fields['numval'];
					$tpl1->assignDynamic("tambah", array(
								'VDESC'	=> $rs->fields['kom_name'],
								'VVOL'  => $this->format_money($base,$rs->fields['numval']),
					));
					$tpl1->parseConcatDynamic("tambah");
				}
				else
				{
					$totkurang += $rs->fields['numval'];
					$tpl1->assignDynamic("kurang", array(
								'VDESC2'	=> $rs->fields['kom_name'],
								'VVOL2'  => $this->format_money($base,$rs->fields['numval']),
					));
					$tpl1->parseConcatDynamic("kurang");
				}				
				$rs->movenext();
			}
      */
      
      $tottambah = 0;
  		$totkurang = 0;
  		
  		while(!$rs->EOF)
  		{
  			if($rs->fields['is_takehomepay'] == 'f')
        {
          $tottambah += $rs->fields['numval'];
          $totkurang += $rs->fields['numval'];
  
          $dt_arr = array(
            'VDESC' => $rs->fields['kom_name'],
            'VVOL'  => $this->format_money($base, $rs->fields['numval']),
            'VDESC2' => $rs->fields['kom_name'],
            'VVOL2' => $this->format_money($base, $rs->fields['numval']),
          );
          
          $tpl1->assignDynamic('tambah', $dt_arr);
          $tpl1->assignDynamic('kurang', $dt_arr);
          $tpl1->parseConcatDynamic('tambah');
          $tpl1->parseConcatDynamic('kurang');
        }
        else
        {
          if($rs->fields['is_penambahan']=='t')
    			{
    				$tottambah += $rs->fields['numval'];
    				$tpl1->assignDynamic("tambah", array(
    							'VDESC'	=> $rs->fields['kom_name'],
    							'VVOL'  => $this->format_money($base,$rs->fields['numval']),
    				));
    				$tpl1->parseConcatDynamic("tambah");
    			}
    			else
    			{
    				$totkurang += $rs->fields['numval'];
    				$tpl1->assignDynamic("kurang", array(
    							'VDESC2'	=> $rs->fields['kom_name'],
    							'VVOL2'  => $this->format_money($base,$rs->fields['numval']),
    				));
    				$tpl1->parseConcatDynamic("kurang");
    			}
        }
  			
  			$rs->movenext();
  		}
    
			
			
			/*$tpl->assign(array(
				'VTOTTAMBAH'	=> $this->format_money($base,$tottambah),
				'VTOTKURANG'	=> $this->format_money($base,$totkurang),
			));
      */
      $tpl->assignDynamic("print",array(
        'VTOTTAMBAH'	=> $this->format_money($base,$tottambah),
				'VTOTKURANG'	=> $this->format_money($base,$totkurang),
      ));
			$tpl->parseConcatDynamic("print");
      
			$rs2->moveNext();
			$tpl2->emptyparsedpage();
			$tpl3->emptyparsedpage();
		}
				
		$this->tpl = $tpl;	
	}/*}}}*/
	
	function sub_detail_slipgaji($base)/*{{{*/
	{	
		//$base->db->debug = true;
    $tpl = $base->_get_tpl("payroll_slipgaji.html");
		$tpl->defineDynamicBlock("tambah");
		$tpl->defineDynamicBlock("kurang");
	
		$pid = $this->get_var("pid");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$d = new DateParse();
    
    $empid = $base->dbGetOne("SELECT empid FROM emp WHERE pid=$pid");
		
		$thp = $base->dbGetOne("select coalesce(thp,0) from p_person_salary_rep where pid =".$pid." AND bulan = ".$bulan." AND tahun = ".$tahun." ");
		
		if($thp <= 0) $thp = 0;
		
		$rsid = $base->dbquery("select a.*, b.typename , c.dtname
								from emp a LEFT JOIN p_departement_title c ON a.job_type_nr = c.dtid ,p_emp_type b
								where a.etid = b.etid AND
									  a.pid=" .$pid);
		
		// masukkin detail Bank Account Ke Dalem Halaman
		/*
    $sql_bank_account = "select * from p_bank_account where empid=(select empid from emp where pid='$pid')";
		$rs_bank_account = $base->db->Execute($sql_bank_account);
		$bank_accont = "";
						
		while(!$rs_bank_account->EOF)
		{
			$bank_account .= $base->dbGetOne("select bank_name || ' ' || bank_cabang as bankname 
											  from p_bank 
											  where bankid = '".intval($rs_bank_account->fields['bankid'])."'");
			$bank_account .= " (Acc Name :". $rs_bank_account->fields['account_name'];
			$bank_account .= " , Acc No. :". $rs_bank_account->fields['account_no'];
			$bank_account .= ")<br>";
			$rs_bank_account->moveNext();
		}
    */
    
    $sql_bank_account = "SELECT a.empid, b.account_no, c.bank_name||' '||c.bank_cabang as bank_name
        FROM p_bank_account_bln_ini a, p_bank_account b, p_bank c
        WHERE a.baccid::text=b.baccountid::text AND b.bankid=c.bankid AND a.empid=$empid AND a.bulan=".$bulan." AND a.tahun=".$tahun."";
    $rs_bank_account = $base->dbQuery($sql_bank_account);    
    
    $ptkp = $base->dbGetOne("
        SELECT CASE WHEN a.ptkp_is_kawin = 'f' THEN 'TK'
      	WHEN a.ptkp_is_kawin = 't' AND a.ptkp_jml_tanggungan = 0 THEN 'K/0'
          WHEN a.ptkp_is_kawin = 't' AND a.ptkp_jml_tanggungan > 0 THEN 'K/' || a.ptkp_jml_tanggungan
          END AS ptkp
        FROM p_person_salary a
        WHERE a.pid=".$pid." AND a.bulan=".$bulan." AND a.tahun=".$tahun."
      ");
		
		$tpl->assign(array(
			'VNIK'		=> $rsid->fields['nik'],
			'VJABATAN'  => $rsid->fields['dtname'],
			'GRADE'   => $rsid->fields['grade'],
			'VBANK_ACC' => $rs_bank_account->fields['bank_name'],
			'VACC_NO' => $rs_bank_account->fields['account_no'],
			//'PTKP'	=> $base->dbGetOne("select ptkp_code from p_person_ptkp where ppid = (select status_id from person where pid='$pid')"),
			'PTKP' => $ptkp,
      'VDEPARTEMEN'		=> $base->dbGetOne("select name_short from p_department where did = (select did from emp where pid='$pid')"),
			'VNAME'		=> ucwords($base->dbGetOne("select name_real from person where pid='$pid'")),
			'VBULAN'	=> $d->monthname[$bulan],
			'VTAHUN'	=> $base->getLang($tahun),
			'NIK'		=> $base->getLang('NIK'),
			'POSISI'	=> $base->getLang('Posisi'),
			'REKENING'	=> $base->getLang('No. Rek.'),
			'TYPE'		=> $base->getLang('Tipe'),
			
			'VNPWP'		=> $rsid->fields['npwp'],
			'VREK'		=> $bank_account,
			'VPOSISI'	=> $base->getLang('Posisi'),
			'VTYPE'		=> $rsid->fields['typename'],
			
			'PENAMBAH'	=> $base->getLang('PENGHASILAN'),
			'PENGURANG'	=> $base->getLang('POTONGAN'),
			
			'THP'		=> $base->getLang('Take Home Pay'),
			'TERBILANG' => $base->getLang('Terbilang'),
			'VTHP'		=> $this->format_money($base,$thp),
			'VTERBILANG'  => $base->money2string($thp, $_SESSION['language'])
		));

		$sql = "(SELECT a.kom_name,
					   coalesce(b.numval, 0) as numval,
					   a.is_penambahan, a.is_takehomepay
				FROM p_komponen_pp a
					  JOIN p_person_transaction b ON a.kopid = b.kopid AND b.pid = ".$pid." AND b.bulan = ".$bulan." AND b.tahun = ".$tahun."
				WHERE 1=1  --AND a.is_takehomepay IS TRUE
				ORDER BY a.sortnum)
				UNION ALL
				(SELECT 'PPH21 Dipotong' as kom_name,
						coalesce((SELECT coalesce(r23_pph_dipotong,0)
								 FROM p_person_salary_rep 
								 WHERE pid =".$pid." AND 
									   bulan = ".$bulan." AND 
									   tahun = ".$tahun."),0),
						false as is_penambahan, false as is_takehomepay)";
					   
		$rs = $base->dbquery($sql);
		
		$tottambah = 0;
		$totkurang = 0;
		
		while(!$rs->EOF)
		{
			if($rs->fields['is_takehomepay'] == 'f')
      {
        $tottambah += $rs->fields['numval'];
        $totkurang += $rs->fields['numval'];

        $dt_arr = array(
          'VDESC' => $rs->fields['kom_name'],
          'VVOL'  => $this->format_money($base, $rs->fields['numval']),
          'VDESC2' => $rs->fields['kom_name'],
          'VVOL2' => $this->format_money($base, $rs->fields['numval']),
        );
        
        $tpl->assignDynamic('tambah', $dt_arr);
        $tpl->assignDynamic('kurang', $dt_arr);
        $tpl->parseConcatDynamic('tambah');
        $tpl->parseConcatDynamic('kurang');
      }
      else
      {
        if($rs->fields['is_penambahan']=='t')
  			{
  				$tottambah += $rs->fields['numval'];
  				$tpl->assignDynamic("tambah", array(
  							'VDESC'	=> $rs->fields['kom_name'],
  							'VVOL'  => $this->format_money($base,$rs->fields['numval']),
  				));
  				$tpl->parseConcatDynamic("tambah");
  			}
  			else
  			{
  				$totkurang += $rs->fields['numval'];
  				$tpl->assignDynamic("kurang", array(
  							'VDESC2'	=> $rs->fields['kom_name'],
  							'VVOL2'  => $this->format_money($base,$rs->fields['numval']),
  				));
  				$tpl->parseConcatDynamic("kurang");
  			}
      }
			
			$rs->movenext();
		}
		
		$tpl->assign(array(
			'VTOTTAMBAH'	=> $this->format_money($base,$tottambah),
			'VTOTKURANG'	=> $this->format_money($base,$totkurang),
		));
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_detail_slipgaji_old($base){/*{{{*/
		//if($this->get_var('print')=='yes'){
			//$tpl = $base->_get_tpl("payroll_slipgaji_print.html");
		//}else{
			$tpl = $base->_get_tpl("payroll_slipgaji.html");
		//}

		$pid = $this->get_var("pid");
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$d = new DateParse();

		$sql = "select psid, salary, overtime, thr, geographical, pesangon, leavepayment, tunjanganpajak, foodallowance, totalpendapatan2, jamsostekindividu, advance, totalpengurang2, pphsebulan, totalsebulan2, pph21_terutang, pph21_ditanggung, totalgaji, advance from p_person_salary where pid='$pid' and bulan='$bulan' and tahun='$tahun'";

		$rs = $base->db->Execute($sql);

		$psid = $rs->fields['psid'];

		/*$totalpendapatan = $rs->fields['salary'] + $rs->fields['leavepayment'] + $rs->fields['overtime'] + $rs->fields['thr'] + 
											 $rs->fields['geographical'] + $rs->fields['tunjanganpajak'] + $rs->fields['pesangon'];*/
		$totalpendapatan = $rs->fields['salary'] + $rs->fields['leavepayment'] + $rs->fields['overtime'] + 
											 $rs->fields['geographical'] + $rs->fields['tunjanganpajak'] + $rs->fields['pesangon'];

		$totalpengurang = $rs->fields['jamsostekindividu'];
		$totalgajisebelumpajak = ($totalpendapatan - $totalpengurang);
		$pph21 = $rs->fields['pph21_terutang'];
		$potongpajak = $totalgajisebelumpajak - $pph21;
		$takehome = $potongpajak - $rs->fields['advance'];
//		echo "$takehome";

		// ambil detail untuk geographical bonus dan leave paymentnya
		if($rs->fields['geographical'] > 0){
			$tpl->defineDynamicBlock("detail_geographical");
			$akun = new akun();

			$arr = $akun->get_lid_kerja_bln_ini($base, $pid, $bulan, $tahun);
			foreach($arr as $lid=>$count){
				$lname = $base->dbGetOne("select lname from p_location where lid='$lid'");

				$persentase = $base->dbGetOne("select persentase from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and is_overtime='f'");
				$persentase = $persentase / 100;
				$basic_salary = $base->dbGetOne("select data from p_person_komponen where pid='$pid' and kopid='2'");
				$jumlah_hari_periode_ini = $akun->get_jumlah_hari_bulan_ini($bulan, $tahun);
				$geographical = round(($persentase * $basic_salary) * ($count / $jumlah_hari_periode_ini));

				$dgeo = $lname;
				$tpl->assignDynamic("detail_geographical", array(
							'DGEO'	=> $dgeo,
							'DGEORP'=> "Rp. " . number_format($geographical, 2, ',', '.')
				));
				$tpl->parseConcatDynamic("detail_geographical");
			}
		}else{
			$tpl->assign(array(
						'DGEO'	=> "",
						'DGEORP'=> "",
			));
		}

		// ambil detail untuk leave payment
		$fungsi_leavepayment = $base->dbGetOne("select fungsi from p_person_komponen where pid='$pid' and kopid='9'");
		if($fungsi_leavepayment == "1" || $fungsi_leavepayment == "2"){
			if($rs->fields['leavepayment'] > 0){
				$ok = false;
				if($fungsi_leavepayment == "1"){	// untuk temporary personnel
					$sql_1 = "select distinct(lid) from p_person_timesheet where pid='$pid' and bulan='$bulan' and tahun='$tahun' and is_overtime='f' order by lid";
					$rs_1 = $base->db->Execute($sql_1);
					if(!$rs_1->EOF){
						$ok = true;
						$tpl->defineDynamicBlock("detail_leave");
						$basic_salary = $base->dbGetOne("select data from p_person_komponen where pid='$pid' and kopid='2'");
						while(!$rs_1->EOF){
							$dleaverp = $akun->get_leave_payment_per_location($base, $pid, $bulan, $tahun, $basic_salary, $rs_1->fields['lid']);
							$tpl->assignDynamic("detail_leave", array(
										'DLEAVE'	=> $base->dbGetOne("select lname from p_location where lid='{$rs_1->fields['lid']}'"),
										'DLEAVERP'=> "Rp. " . number_format($dleaverp, 2, ',', '.'),
							));
							$tpl->parseConcatDynamic("detail_leave");
							$rs_1->moveNext();
						}
					}else{
						$ok = false;
					}
				}elseif($fungsi_leavepayment == "2"){	// untuk long termm
					$sql_2 = "select * from p_person_salary_byr_standby where psid='$psid' order by lid";
					$rs_2 = $base->db->Execute($sql_2);
					if(!$rs_2->EOF){
						$ok = true;
						$tpl->defineDynamicBlock("detail_leave");
						while(!$rs_2->EOF){
							$tpl->assignDynamic("detail_leave", array(
										'DLEAVE'	=> $base->dbGetOne("select lname from p_location where lid='{$rs_2->fields['lid']}'"),
										'DLEAVERP'=> "Rp. " . number_format($rs_2->fields['jmlh_rp'], 2, ',', '.'),
							));
							$tpl->parseConcatDynamic("detail_leave");
							$rs_2->moveNext();
						}
					}else{
						$ok = false;
					}
				}
				
				if(!$ok){
					$tpl->assign(array(
								'DLEAVE'	=> "",
								'DLEAVERP'=> "",
					));
				}
			}else{
				$tpl->assign(array(
							'DLEAVE'	=> "",
							'DLEAVERP'=> "",
				));
			}
		}else{	// untuk fungsi leave payment == 1 (agency), tidak dapat leave payment
			$tpl->assign(array(
						'DLEAVE'	=> "",
						'DLEAVERP'=> "",
			));
		}

		$tpl->Assign(array(
				'PID'						=> $pid,
				'BULAN'					=> $bulan,
				'TAHUN'					=> $tahun,
				
				'VNAME'						=> ucwords($base->dbGetOne("select name_real from person where pid='$pid'")),
				'VBULAN'					=> $d->monthname[$bulan],
				'VTAHUN'					=> $base->getLang($tahun),
				'VPID'						=> $base->dbGetOne("select nik from emp where pid='" . $base->getLang($pid) . "'"),
				'VSTATUS'					=> $base->dbGetOne("select ptkp_code from p_person_ptkp where ppid = (select status_id from person where pid='$pid')"),
				'VDID'						=> $base->dbGetOne("select name_short from p_department where did = (select did from emp where pid='$pid')"),
				'VSALARY'					=> "Rp. " . number_format($rs->fields['salary']=="" ? "0":$rs->fields['salary'], 2, ",", "."),
				'VOVERTIME'				=> "Rp. " . number_format($rs->fields['overtime']=="" ? "0":$rs->fields['overtime'], 2, ",", "."),
				'VTHR'						=> "Rp. " . number_format($rs->fields['thr']=="" ? "0":$rs->fields['thr'], 2, ",", "."),
				'VGEOGRAPHICAL'		=> "Rp. " . number_format($rs->fields['geographical']=="" ? "0":$rs->fields['geographical'], 2, ",", "."),
				'VPESANGON'				=> "Rp. " . number_format($rs->fields['pesangon']=="" ? "0":$rs->fields['pesangon'], 2, ",", "."),
				'VLEAVE'					=> "Rp. " . number_format($rs->fields['leavepayment']=="" ? "0":$rs->fields['leavepayment'], 2, ",", "."),
				'VTUNJANGAN'			=> "Rp. " . number_format($rs->fields['tunjanganpajak']=="" ? "0":$rs->fields['tunjanganpajak'], 2, ",", "."),
				'VFOOD'						=> "Rp. " . number_format($rs->fields['foodallowance']=="" ? "0":$rs->fields['foodallowance'], 2, ",", "."),
				//'VTOTALPENDAPATAN'=> $rs->fields['totalpendapatan2']=="" ? "0":$rs->fields['totalpendapatan2'],

				'VTOTALPENDAPATAN'=> "Rp. " . number_format($totalpendapatan, 2, ",", "."),

				'VJAMSOSTEK'			=> "Rp. " . number_format($rs->fields['jamsostekindividu']=="" ? "0":$rs->fields['jamsostekindividu'], 2, ",", "."),
				'VADVANCE'				=> "Rp. " . number_format($rs->fields['advance']=="" ? "0":$rs->fields['advance'], 2, ",", "."),
				'VOTHER'					=> "Rp. " . number_format($base->getLang("0"), 2, ",", "."),
				'VTOTALPENGURANG'	=> "Rp. " . number_format($totalpengurang, 2, ",", "."),

				'VTOTALGAJISEBELUMPAJAK'=> "Rp. " . number_format(($totalpendapatan - $totalpengurang), 2, ",", "."),
				'VPPH'									=> "Rp. " . number_format($rs->fields['pph21_terutang']=="" ? "0":$rs->fields['pph21_terutang'], 2, ",", "."),
			
				'VPOTONGPAJAK'					=> "Rp. " . number_format($potongpajak, 2, ",", "."),
				'VGAJIBULANINI'					=> "Rp. " . number_format($takehome, 2,"," ,"."),
		));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_detail_slipgaji_thr($base){/*{{{*/
		if($this->get_var("print")){
			$tpl = $base->_get_tpl("payroll_slipthr_print.html");
		}else{
			$tpl = $base->_get_tpl("payroll_slipthr.html");
		}
		$pid = $this->get_var("pid");
		$tahun = $this->get_var("tahun");
		$sql = "select distinct(bulan) from p_person_salary where thr != '0' and tahun='$tahun'";
		$bulanthr = $base->dbGetOne($sql);
		//echo	"<br>$sql";
		$d = new DateParse();
		
		$sql_thr = "select thr from p_person_salary where pid='$pid' and tahun='$tahun' and thr!='0'";
		$thr = $base->dbGetOne($sql_thr);
		//echo	"<br>$sql_thr";

		$sql_pphatasbonus = "select pph21_atas_bonus from p_person_salary where pid='$pid' and tahun='$tahun' and thr!='0'";
		$pphatasbonus = $base->dbGetOne($sql_pphatasbonus);
		//echo	"<br>$sql_pphatasbonus";
		
		// added at 18 aug 2004
		// thr yang disiapkan oleh perusahaan adalah jumlah thr dengan pph atas bnusnya
		$thr += $pphatasbonus;

		$bayar = $thr - $pphatasbonus;
		$tpl->assign(array(
					'VNIK'	=> $base->dbGetOne("select nik from emp where pid='$pid'"),
					'VNAME'	=> ucwords($base->dbGetOne("SELECT name_real FROM person WHERE pid='$pid'")),
					'VTHR'	=> "Rp. " . number_format($thr, 2, ",", "."),
					'VPPHATASBONUS'	=> "Rp. " . number_format($pphatasbonus, 2, ",", "."),
					'VBAYAR'=> "Rp. " . number_format($bayar, 2, ",", "."),
					'VTAHUN'=> $tahun,
					'VBULAN'=> $d->monthname[$bulanthr]
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
}
?>
