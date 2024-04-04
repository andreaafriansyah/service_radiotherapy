<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class setupdata extends Payroll {
	var $tpl = "";
	var $modname = "setupdata";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function setupdata(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("setupdata: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("setupdata: no submenu '$submenu' function");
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
		else return $this->sub_list_setupdata($base);
	}/*}}}*/

  function sub_setup_coa ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('payroll_setup_coa.html');
    
    $sql = "SELECT * FROM p_std_value WHERE keyname LIKE 'coacode_%' OR keyname IN ('tgl_start', 'std_max_biaya_jabatan_bln', 'std_persen_biaya_jabatan','std_cara_perhitungan')";
    $rs = $base->dbquery($sql);
    $data = array();
    while (!$rs->EOF)
    {
    	$data[$rs->fields['keyname']]['floatval'] = $rs->fields['floatval'];
    	$data[$rs->fields['keyname']]['textval'] = $rs->fields['textval'];
    	$rs->moveNext();
    }
//    myprint_r($data);
    $sql = "SELECT a.coacode||' '||a.coaname, a.coacode FROM gl_coa a WHERE a.allow_post='t'";
    $rs = $base->dbquery($sql . " AND coacode LIKE '2%' ORDER BY coacode");
    $cb_hutang_gaji = $rs->getMenu2('cb_hutang_gaji',$data['coacode_hutang_gaji']['textval'],true,0,0);
    $rs->moveFirst();
    $cb_ap_advance = $rs->getMenu2('cb_ap_advance',$data['coacode_hutang_pinjaman_karyawan']['textval'],true,0,0);
    $rs->moveFirst();
    $cb_ap_pph = $rs->getMenu2('cb_ap_pph',$data['coacode_hutang_pph21']['textval'],true,0,0);

    $rs = $base->dbquery($sql . " AND coacode >= '500000' ORDER BY coacode");
    $cb_ap_tunjangan_pph = $rs->getMenu2('cb_ap_tunjangan_pph',$data['coacode_tunjangan_pph']['textval'],true,0,0);    
    
    $rs = $base->dbquery($sql . " AND coacode >= '500000' ORDER BY coacode");
    $cb_exp_salary = $rs->getMenu2('cb_exp_salary',$data['coacode_expense_gaji']['textval'],true,0,0);

    
    $rs = $base->dbquery($sql . " AND coacode LIKE '1%' ORDER BY coacode");
    $cb_ar_advance = $rs->getMenu2('cb_ar_advance',$data['coacode_pinjaman_karyawan']['textval'],true,0,0);
    $rs->moveFirst();
    $cb_accrual = $rs->getMenu2('cb_accrual',$data['coacode_accrual_thr']['textval'],true,0,0);     
		
		$sql = "SELECT 'Gross Up (Ditanggung perusahaan dgn tunjangan Pph21)', 'gross_up'
						UNION SELECT 'Ditanggung Pegawai', 'pegawai'";
		$rs = $base->dbQuery($sql);
		$cb_cara_perhitungan = $rs->getMenu2('cara_perhitungan', $data['std_cara_perhitungan']['textval'], false, 0,0);

    $sql = "SELECT floatval FROM p_std_value WHERE keyname='std_persen_pph21_tanpa_npwp'";
    $pph21_no_npwp = $base->dbGetOne($sql);
    
    $tpl->Assign(array(
    	'tgl_start' => $data['tgl_start']['floatval'],
    	'CB_AP_SALARY' => $cb_hutang_gaji,
    	'CB_EXP_SALARY' => $cb_exp_salary,
    	'CB_AP_ADVANCE' => $cb_ap_advance,
    	'CB_AR_ADVANCE' => $cb_ar_advance,
    	'CB_AP_PPH' => $cb_ap_pph,
    	'CB_AP_TUNJANGAN_PPH' => $cb_ap_tunjangan_pph,
    	'CB_ACCRUAL' => $cb_accrual,    
   		'PERSEN_JAB'	=> $data['std_persen_biaya_jabatan']['floatval'] * 100,
			'MAX_JAB'	=> $data['std_max_biaya_jabatan_bln']['floatval'],
			'VCARA_PERHITUNGAN'	=> $cb_cara_perhitungan,
      'VNO_NPWP' => $pph21_no_npwp * 100,
    ));


    $this->tpl = $tpl;

  }/*}}}*/
	
	function sub_act_setup_coa($base)/*{{{*/
	{
		//$base->db->debug = true;
		$rec['textval'] = array(
			'coacode_hutang_gaji' => $this->get_var('cb_hutang_gaji'),
			'coacode_hutang_pinjaman_karyawan'	=> $this->get_var('cb_ap_advance'),
			'coacode_hutang_pph21'	=> $this->get_var('cb_ap_pph'),
			'coacode_tunjangan_pph'	=> $this->get_var('cb_ap_tunjangan_pph'),
			//'coacode_expense_gaji'	=> $this->get_var('cb_exp_salary'),
			'coacode_pinjaman_karyawan'	=> $this->get_var('cb_ar_advance'),
			'coacode_accrual_thr'	=> $this->get_var('cb_accrual'),
			'std_cara_perhitungan' => $this->get_var('cara_perhitungan'),
		);
		
		$rec['floatval'] = array(
			'tgl_start'	=> $this->get_var('tgl_start'),
			'std_persen_biaya_jabatan'	=> $this->get_var('std_persen_biaya_jabatan') / 100,
			'std_max_biaya_jabatan_bln' => $this->get_var('std_max_biaya_jabatan_bln'),
      'std_persen_pph21_tanpa_npwp' => $this->get_var('pph21_no_npwp') / 100,
		);
		
		foreach($rec as $k => $v)
		{
			foreach($v as $kk => $vv)
			{
				$sqlu[] = "UPDATE p_std_value SET $k = '$vv' WHERE keyname='$kk'";
			}
		}
		
		$sqlu = array_filter($sqlu);
		$ret = $base->array_trans_execute($sqlu);
		
		if($ret != '')
			$msg = "Update Failed";
		else
			$msg = "The Setup Data Has Been Saved";
		
		$url = "?mod=payroll_setupdata&cmd=setup_coa&".MYSID;
		$this->redirect($url, $msg);
		
	}/*}}}*/
	
    function _judul_kiri_jamsostek($base,&$tpl)/*{{{*/
	{
        $sqldes = "SELECT keyname,description FROM p_std_value WHERE keyname LIKE 'jst_%'";
		$rsdes  = $base->dbQuery($sqldes);
		while(!$rsdes->EOF)
		{
			$data_des[$rsdes->fields['keyname']] = $rsdes->fields['description'];
			$rsdes->moveNext();
		}
        $tpl->assign(array(
		'Dasar upah'   => $data_des['jst_dasar_upah'],
        'Komponen JKK' => $data_des['jst_komp_jkk'],
        'JKK COA'      => $data_des['jst_komp_jkk_coa'],
        'Komponen JKM' => $data_des['jst_komp_jkm'],
        'JKM COA'      => $data_des['jst_komp_jkm_coa'],
        'Komponen JPK' => $data_des['jst_komp_jpk'],
        'JPK COA'      => $data_des['jst_komp_jpk_coa'],
        'Komponen JHT Pegawai' => $data_des['jst_komp_jht_pegawai'],
        'Komponen JHT Perusahaan' => $data_des['jst_komp_jht_perusahaan'],
        'JHT COA'      => $data_des['jst_komp_jht_coa'],
        ));
    }/*}}}*/
    
    function _judul_kanan_jamsostek($base,&$tpl)/*{{{*/
	{
        $sql = "SELECT keyname, floatval FROM p_std_value WHERE keyname LIKE 'jst_%'";
		$rs = $base->dbQuery($sql);
		while(!$rs->EOF)
		{
			$data[$rs->fields['keyname']] = $rs->fields['floatval'];
			$rs->moveNext();
		}
		
		$sqc = "SELECT kom_name, kopid FROM p_komponen_pp ORDER BY kopid";
		$rsc = $base->dbQuery($sqc);
		$cb_dasar_upah = $rsc->getMenu2('jst_dasar_upah', $data['jst_dasar_upah'], true, 0, 0, 'disabled');
		
		$rsc->moveFirst();
		$cb_komp_jkk = $rsc->getMenu2('jst_komp_jkk', $data['jst_komp_jkk'], true, 0, 0);
		
		$rsc->moveFirst();
		$cb_komp_jkm = $rsc->getMenu2('jst_komp_jkm', $data['jst_komp_jkm'], true, 0, 0);
		
		$rsc->moveFirst();
		$cb_komp_jpk = $rsc->getMenu2('jst_komp_jpk', $data['jst_komp_jpk'], true, 0, 0);
		
		$rsc->moveFirst();
		$cb_komp_jht_peg = $rsc->getMenu2('jst_komp_jht_pegawai', $data['jst_komp_jht_pegawai'], true, 0, 0);
		
		$rsc->moveFirst();
		$cb_komp_jht_per = $rsc->getMenu2('jst_komp_jht_perusahaan', $data['jst_komp_jht_perusahaan'], true, 0, 0);
		
		
		$tpl->assign(array(
		'CB_DASAR_UPAH'	=> $cb_dasar_upah,
		'CB_KOMP_JKK'	=> $cb_komp_jkk,
		'CB_KOMP_JKM'	=> $cb_komp_jkm,
		'CB_KOMP_JPK'	=> $cb_komp_jpk,
		'CB_KOMP_JHT_PEG'	=> $cb_komp_jht_peg,
		'CB_KOMP_JHT_PER'	=> $cb_komp_jht_per,
		));
    }/*}}}*/
    
    function _judul_kanan_coa_jamsostek($base,&$tpl)/*{{{*/
	{
        $sqlcoa = "SELECT keyname, textval FROM p_std_value WHERE keyname LIKE 'jst_%%_coa'";
		$rscoa  = $base->dbQuery($sqlcoa);
		while(!$rscoa->EOF)
		{
			$data_coa[$rscoa->fields['keyname']] = $rscoa->fields['textval'];
			$rscoa->moveNext();
		}
		
		$sqco = "SELECT coacode||' '||coaname as coaname, coacode 
        FROM gl_coa 
        WHERE coacode like '2%' and allow_post IS TRUE
        ORDER BY coacode";
		$rsco = $base->dbQuery($sqco);
		$cb_coa_jkk = $rsco->getMenu2('jst_komp_jkk_coa', $data_coa['jst_komp_jkk_coa'], true, 0, 0);
		
		$rsco->moveFirst();
		$cb_coa_jkm = $rsco->getMenu2('jst_komp_jkm_coa', $data_coa['jst_komp_jkm_coa'], true, 0, 0);
		
        $rsco->moveFirst();
		$cb_coa_jpk = $rsco->getMenu2('jst_komp_jpk_coa', $data_coa['jst_komp_jpk_coa'], true, 0, 0);
		
        $rsco->moveFirst();
		$cb_coa_jht = $rsco->getMenu2('jst_komp_jht_coa', $data_coa['jst_komp_jht_coa'], true, 0, 0);
		
		$tpl->assign(array(
		'CB_COA_JKK' => $cb_coa_jkk,
        'CB_COA_JKM' => $cb_coa_jkm,
        'CB_COA_JPK' => $cb_coa_jpk,
        'CB_COA_JHT' => $cb_coa_jht,
		));
    }/*}}}*/
    
	function sub_setup_jamsostek($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('payroll_setup_jamsostek.html');
		$this->_judul_kiri_jamsostek($base,$tpl);
		$this->_judul_kanan_jamsostek($base,$tpl); 
        $this->_judul_kanan_coa_jamsostek($base,$tpl); 
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_setup_jamsostek($base)/*{{{*/
	{
		//$base->db->debug = true;
		$rec = $this->P;
		//print_r($rec);
		foreach($rec as $k => $v)
		{
			if($k != 'simpan')
			{
				if($v == '') $v = 'null';
                if (eregi('coa', $k))
                {
                   $sqlu[] = "UPDATE p_std_value SET textval=$v WHERE keyname='$k'";
                }
                else
                {                                    
				    $sqlu[] = "UPDATE p_std_value SET floatval=$v WHERE keyname='$k'";
                }
			}
		}
        /*echo "<pre>";
		print_r($sqlu);
        echo "</pre>";
        die();*/
		$sqlu = array_filter($sqlu);
		$ret = $base->array_trans_execute($sqlu);
		
		if($ret != '')
			$msg = "Update Failed";
		else
			$msg = "The Has Been Saved";
		
		$url = "?mod=payroll_setupdata&cmd=setup_jamsostek&".MYSID;
		$this->redirect($url, $msg);
		
	}/*}}}*/
	
	function sub_list_setupdata($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("payroll_list_setupdata.html");
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_list_setup_component ($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('payroll_list_component.html');
		$tpl->defineDynamicBlock(array('row'));
		
		$tpl->Assign(array(
		'TITLE' => 'Setup Payroll Component'
		));
		
		$sql = "SELECT a.* 
		FROM p_komponen_pp a 
		ORDER by kom_name";
		$rs = $base->dbquery($sql);
		
		while (!$rs->EOF)
		{
		    $sql = "SELECT b.coacode||' '||b.coaname AS coa FROM p_komponen_coa_dept a, gl_coa b WHERE a.coacode=b.coacode AND a.kopid={$rs->fields['kopid']}";
		    $rss = $base->dbquery($sql);
		    $coa = '';
		    $ada = array();
		    while (!$rss->EOF)
		    {
		        if ($ada[$rss->fields['coa']] == '')
		        {
		    	  $coa .= $rss->fields['coa'] . '<br>';
		    	  $ada[$rss->fields['coa']] = 'ada';
		        }
		    	$rss->moveNext();
		    }
		     
			if ($rs->fields['is_penambahan'] == 't')
			{
				$isadd = 'Increase Salary (+)';
			}
			else
			{
				$isadd = 'Decrease Salary (-)';
			}
			$opt = "<button onCLick=\"NewWindow('?mod=payroll_setupdata&cmd=edit_component&kopid={$rs->fields['kopid']}','mysetupwin',600,600,'yes');\">Edit</button>";
			

			$tpl->assignDynamic('row',array(
				'NAME' => $rs->fields['kom_name'],
				'DESC' => $rs->fields['kom_description'],
				'ISADD' => $isadd,
				'COA' => $coa,
				'TAX' => $rs->fields['accrual'],
				'OPT' => $opt,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_edit_component ($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('payroll_edit_component.html');
		$tpl->defineDynamicBlock('rew');
		$kopid = $this->get_var('kopid',0);
		
		$sql = "SELECT * FROM p_komponen_pp WHERE kopid=$kopid";
		$rs = $base->dbquery($sql);
		
		$sql = "SELECT coacode||' '||coaname,coacode FROM gl_coa
		WHERE allow_post='t'
		ORDER BY coacode";
		$rsc = $base->dbquery($sql);
		$coa = $rsc->getMenu2('coacode',$rs->fields['coacode'],false,0,0);
		
		$sql = "SELECT 'Increase Salary (+)',true UNION ALL SELECT 'Decrease Salary (-)',false";
		$rsc = $base->dbquery($sql);
		$isadd = $rsc->getMenu2('is_penambahan',$rs->fields['is_penambahan'],false,0,0);

		$sql = "SELECT 'no',NULL UNION ALL SELECT 'benefit','benefit' UNION ALL SELECT 'bonus','bonus'";
		$rsc = $base->dbquery($sql);
		$accr = $rsc->getMenu2('accrual',$rs->fields['accrual'],false,0,0);		
		
		$sql = "SELECT * FROM (SELECT '01 - Gaji', 1 as col
						UNION SELECT '02 - Tunj. PPh 21', 2 as col
						UNION SELECT '03 - Tunj. Lain, Lembur, dsb', 3 as col
						UNION SELECT '04 - Honorarium', 4 as col
						UNION SELECT '05 - Premi Asuransi', 5 as col
						UNION SELECT '06 - Natura', 6 as col
						UNION SELECT '08 - Bonus dan THR', 8 as col
						UNION SELECT '12 - Iuran Pensiun', 12 as col
						UNION SELECT '22 - PPh DTP', 22 as col
						UNION SELECT '24 - PPh 21 Dipotong', 24 as col
						) a ORDER BY col";
		$rsc = $base->dbquery($sql);
		$tax = $rsc->getMenu2('kolom_pajak',$rs->fields['kolom_pajak'],true,0,0);
		
		$sql = "SELECT 'Yearly', 'yearly' UNION SELECT 'Monthly', 'monthly'";
		$rsc = $base->dbquery($sql);
		$sifat = $rsc->getMenu2('usage_type',$rs->fields['usage_type'],true,0,0);
		
		
		$tpl->Assign(array(
			'TITLE' => 'Edit Component',
			'CMD' => 'act_edit_component',
			'KOPID' => $rs->fields['kopid'],
			'NAME' => 'Name',
			'DESC' => 'Description',
			'VNAME' => $rs->fields['kom_name'],
			'VDESC' => $rs->fields['kom_description'],
			'VCOACODE' => $coa,
			'VTYPE' => $isadd,
			'VACC' => $accr,
			'VTAX_COLUMN'	=> $tax,
			'VSIFAT'	=> $sifat,
			'CHECK_THP'	=> ($rs->fields['is_takehomepay'] == 't') ? 'checked' : '',
		));
		
		//coa per dept
		$sql = "SELECT coacode||' '||coaname,coacode FROM gl_coa WHERE allow_post='t'
		ORDER BY coacode";
		$rsc = $base->dbquery($sql);
		
		$sql = "SELECT b.did,b.dept_code,b.name_short,a.coacode,c.coaname 
		FROM p_department b 
		LEFT JOIN p_komponen_coa_dept a ON (b.did=a.did AND a.kopid=$kopid)
		LEFT JOIN gl_coa c ON (a.coacode=c.coacode)
		ORDER BY b.dept_code";
		$rs = $base->dbquery($sql);
		while (!$rs->EOF)
		{
		    $label = 'C.O.A Dept. <BR>' . $rs->fields['dept_code'].' '.$rs->fields['name_short'].'';
		    $rsc->moveFirst();
		    $coa = $rsc->getMenu2('coaid['.$rs->fields['did'].']',$rs->fields['coacode'],true,0,0);
			$tpl->assignDynamic('rew',array(
			  'label' => $label,
			  'vacc' => $coa,
			));
			$tpl->parseConcatDynamic('rew');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	
	function sub_act_edit_component ($base)/*{{{*/
	{
		//$base->db->debug = true;
		//print_r($this->P);
		$kopid = $this->get_var('kopid');
		$is_penambahan = $this->get_var('is_penambahan');
		$kom_name = $this->get_var('kom_name');
		$kom_description = $this->get_var('kom_description');
		$coacode = $this->get_var('coacode');
		$accrual = $this->get_var('accrual');
		$kolom_pajak = $this->get_var('kolom_pajak');
		$usage_type = $this->get_var('usage_type');
		$is_takehomepay = $this->get_var('is_takehomepay','f');
		
		$addsql = ($kopid != '') ? "AND kopid=$kopid " : "AND 1=2";
		$sql = "SELECT * FROM p_komponen_pp WHERE 1=1 {$addsql}";
		$rs = $base->dbquery($sql);
		
		$rec = array();
		if($kopid == '')
		{
			$kopid_tmp = $base->dbGetOne("SELECT nextval('p_komponen_pp_kopid_seq')");
			$rec['kopid'] = $kopid_tmp;
			$kopid = $kopid_tmp;
		}
		
		$rec['is_penambahan'] = $is_penambahan;
		$rec['kom_name'] = $kom_name;
		$rec['kom_description'] = $kom_description;
		$rec['coacode'] = $coacode;
		$rec['accrual'] = $accrual;
		$rec['kolom_pajak'] = $kolom_pajak;
		$rec['usage_type'] = $usage_type;
		$rec['is_takehomepay'] = $is_takehomepay;
		
		if($rs->EOF)
			$sql = $base->db->getInsertSQL($rs,$rec);
		else
			$sql = $base->db->getUpdateSQL($rs,$rec);
		
		if ($sql != '') $sqlu[] = $sql;
		
		//coa per dept
		$sqlu[] = "DELETE FROM p_komponen_coa_dept WHERE 1=1 {$addsql}";
		$coaid = $this->get_var('coaid', array());
		foreach ($coaid as $k=>$v)
		{
		  if($v != '')
				$sqlu[] = "INSERT INTO p_komponen_coa_dept (did,coacode,kopid) VALUES ($k,'$v',$kopid)";
		}
		
		$ret = $base->array_trans_execute($sqlu);
		
		$tpl = $base->getMessagePage("$ret<br><script>alert('Updated.');window.opener.location.replace(window.opener.location);window.close();</script>");
		
		$this->tpl = $tpl;
		
		
	}/*}}}*/
	
	
	function sub_dump_db($base){/*{{{*/
		$date = strftime("%d%m%y");
		$time = strftime("%H%M");
		$download = "dump_db_payroll_" . $date . "_" . $time . ".sql";
		
		header("Content-Type: application/download");
		header("Content-Disposition: attachment; filename=$download");

		$pgpassword = $base->kcfg['dbuser'];
		$pguser = $base->kcfg['dbpass'];

		putenv("PGPASSWORD=$pgpassword");
		putenv("PGUSER=$pguser");

		passthru("bash dumpdb.sh");
		exit;
	}/*}}}*/

function sub_restore_db($base){/*{{{*/
		set_time_limit(0);

		$file = $_FILES["file"];

		if($file['size'] > 0){
			echo	"Please Wait While The Server Is Updating The Data...";

			$fileName = $file['name'];

			//$sqldump = fread(fopen($file['tmp_name'], 'r'), filesize($file['tmp_name']));
			$pgpassword = $base->kcfg['dbuser'];
			$pguser = $base->kcfg['dbpass'];
			$dbname = $base->kcfg['dbname'];
			$res = array();
			$ret = 0;
			exec("PGPASSWORD=\"$pgpassword\" PGUSER=\"$pguser\" /usr/bin/psql -q $dbname < {$file['tmp_name']} 1>/dev/null 2>/dev/null",$res,$ret);
		
			//die($sqldump);
	
			//$base->db->beginTrans();
			//$ok = $base->db->Execute($sqldump);

			if($ret == 0){
				//$base->db->commitTrans();
				echo	"<script language=\"JavaScript\">window.alert(\"The Payroll Database Has Been Restored Using SQL DUMP $fileName\");window.close();</script>";
			}else{
				//$base->db->rollbackTrans();
				echo	"<script language=\"JavaScript\">window.alert(\"The SQL DUMP File That You've Upload is Having Error, Please Check Again\");document.location.replace(\"?mod=payroll_setupdata_popup&cmd=upload_db\");</script>";
			}
		}else{
			echo	"<script language=\"JavaScript\">window.alert(\"Please Choose The SQL DUMP File You Want To Upload \");document.location.replace(\"?mod=payroll_setupdata_popup&cmd=upload_db\");</script>";
		}
	}/*}}}*/
	
	function sub_setup_ptkp($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("payroll_ptkp.html");
		$tpl->defineDynamicBlock('row');
		
		$tpl->Assign(array(
		  'TITLE' => $base->getLang('PTKP'),
			'CODE'	=> $base->getLang('Code'),
			'DESC'	=> $base->getLang('Desc'),
			'AMOUNT'=> $base->getLang('Amount (Rp)')
		));
		
		$sql = "select * from p_std_value WHERE keyname LIKE 'ptkp_%' ORDER BY keyname";
		$rs = $base->dbquery($sql);
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VDESC'	=> $rs->fields['description'],
				'VAMOUNT'	=> number_format($rs->fields['floatval'],0,'.',','),
				'KEYNAME'	=> $rs->fields['keyname'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
				
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_edit_delete_ptkp($base)/*{{{*/
	{
		$submit = $this->get_var("Submit");
		$keyname = $this->get_var("keyname");
		
		$tpl = $base->_get_tpl("payroll_inputptkp.html");
		$sql = "SELECT * FROM p_std_value WHERE keyname='$keyname'";
		$rs = $base->dbQuery($sql);
		
		$tpl->Assign(array(
				'TITLE' => $base->getLang('Edit PTKP'),
				'PPID'	=> $base->getLang($ppid),
				'CODE'	=> $base->getLang('Code'),
				'DESC'	=> $base->getLang('Description'),
				'AMOUNT'=> $base->getLang('Amount'),
				
				'VCODE'	=> $rs->fields['description'],
				'VDESC'	=> $rs->fields['description'],
				'VAMOUNT'=> number_format($rs->fields['floatval'],0,'.',''),
				'KEYNAME'	=> $keyname,

				'PTKP_CODE_DISABLED'	=> "readonly",
				'PTKP_DESC_DISABLED'	=> "readonly",
		));			
		
		$this->tpl = $tpl;
	
	}/*}}}*/
	
	function sub_act_add_ptkp($base)/*{{{*/
	{
		//$base->db->debug = true;
		$keyname = $this->get_var("keyname");
		$ptkp_desc = $this->get_var('ptkp_desc');
		$jumlah = (float)$this->get_var('jumlah');
		
		$sql = "UPDATE p_std_value SET description='$ptkp_desc', floatval=$jumlah WHERE keyname='$keyname'";
		$rs = $base->dbQuery($sql);
		
		if($rs)
			$msg = 'The Data Has Been Saved';
		else
			$msg = 'Update Failed';
		
		echo	"<script language=\"JavaScript\">window.alert('".$msg."');window.opener.location.reload();window.close(); </script>";
	}/*}}}*/
	
}
?>
