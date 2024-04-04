<?php
/**
  * @author Rio Riyanto <rio@terakorp.com>
  * @author Firman Wandayandi <firman@php.net>
  * last: Mon Apr 19 12:22:08 WIT 2004 //
  * update: Wed, Sep 29, 2004 15:54:22
*/
loadclass('dateparse');
class Registrasi_Rehab extends Patient
{
  var $modname = 'Registrasi Rehabilitasi Medik';
	
  function registrasi_rehab(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Registrasi_Rehab: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("registrasi_Rehab: no submenu '$submenu' function");
    return $this;

  }
  /*}}}*/

  /** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk terlalu banyak
  */
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_list_registrasi_lab($base);
  }/*}}}*/

  function sub_admit_rehab($base)/*{{{*/
  {
    $pid = $this->get_var('pid');		
    if ($pid == '')
    {
      $this->tpl = $base->getMessagePage('Harap memilih pasien.');
      return;
    }
    $pid = @intval($pid);

    $tpl = $base->_get_tpl('patient_form_admit_rehab.html');
		$tpl->defineDynamicBlock('param');
		$tpl->assign('TIPE',$this->get_var('tipe'));
    $tpl->assign('ERR_MSG','');
	
    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }
    //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$pid,'f',$this->get_var('is_perj')), 'template');
    //medis menu
	if($pid==0)
	{
    		$tpl->assign(array(
		'MED_MENU' =>" ",
		'VDISP'    =>"none",
		'Dalam Brawijaya'=>$base->getLang('Dalam RS'),
		'Luar Brawijaya'=>$base->getLang('Luar RS'),
		'Keinginan Sendiri'=>$base->getLang('inisiatif sendiri'),
		));
	}
	else
	{
			$tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');
	}
		 
		if($this->get_var('rujukan') == 1){
			$tpl->assign(array(
									'VRUJUK_DALAM' =>"CHECKED",
									'VRUJUK_LUAR' =>"",
									'VRUJUK_SENDIRI' =>""
									));
		}elseif($this->get_var('rujukan') == 2){
			$tpl->assign(array(
									'VRUJUK_LUAR' =>"CHECKED",
									'VRUJUK_DALAM' =>"",
									'VRUJUK_SENDIRI' =>""
									));
		//edit icep
        }elseif($this->get_var('rujukan') == 3){
			$tpl->assign(array(
									'VRUJUK_LUAR' =>"",
									'VRUJUK_DALAM' =>"",
									'VRUJUK_SENDIRI' =>"CHECKED"
									));
        }else{
			$tpl->assign(array(
									'VRUJUK_LUAR' =>"",
									'VRUJUK_DALAM' =>"",
									'VRUJUK_SENDIRI' =>""
									));
		}
		
		$doc_id = $this->get_var('doc_id');
		$sql="select nama,pid from list_dokter";
		$rs  =$base->dbQuery($sql);
		$doc  = $rs->getMenu2('doc_id','$doc_id',true,false,0,'class=textbox style="width:225"');
		$tpl->assign('DOC',$doc);

		$sql = "SELECT * FROM person WHERE pid='$pid'";
    $rs = $base->dbquery($sql);

    $d = new DateParse();

    $this->_fill_static_patient_admit($base,$tpl);
    $this->_fill_dynamic_patient_admit($base,$pid,$rs,$d,$tpl);
    $this->_fill_static_registrasi_lab($base,$tpl);
    //echo "icep";
    //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    $sql_cb = "SELECT tdkname, ptiid 
			   FROM department a, poly_tdk_sub b, poly_tdk_list c
			   WHERE a.did = b.did 
			   		 AND b.ptsid = c.ptsid 
					 AND lower(a.dept_code) like '%rehab%'
                     AND c.is_del='f'
			   ORDER BY c.tdkname";
	$rs_cb = $base->dbquery($sql_cb);				
	$cmbaddpaket = $rs_cb->getmenu2('ptiid',$ptiid,true,false,0,'class="textbox" id="ptiid" onchange="getTarif(this);"');		
	
	// START - paket yang masih aktif
	$sql =    "SELECT b.tdkname, a.paket_parent_ptid as ptid
					 , count(case when a.paket_parent_ptid = d.ptid THEN NULL else d.ptid end) as jml
			   FROM rehab_medik_tindakan_list a, poly_tdk_list b, regpatient c, rehab_medik_tindakan_list d
			   WHERE a.regpid = c.regpid
			   		 AND a.ptiid = b.ptiid 
					 AND c.pid = ".$pid."
					 AND a.ptid = d.paket_parent_ptid
					 AND a.is_paket_closed IS NOT TRUE
			   GROUP BY b.tdkname, a.paket_parent_ptid
			   HAVING count(case when a.paket_parent_ptid = d.ptid THEN NULL else d.ptid end) < max(a.jml_tdk_paket)";
	//echo $sql;
	$rs = $base->dbquery($sql);				
	
	if($rs->EOF)
	{
		$tpl->assign('DISPLANJUTPAKET','style="display:none"');
		$tpl->assign('row','');
	}
	else
	{
		$tpl->assign('DISPPAKET','style="display:none"');
		$tpl->assign('DISPLANJUTPAKET','');
	}
	
	while(!$rs->EOF)
	{
		$tpl->assignDynamic('row',array(
		'PTID' 	=> $rs->fields['ptid'],
		'VPAKETHEMO' 	=> $rs->fields['tdkname'],
		'LANJUT'		=> $base->getLang('Lanjutkan Tindakan Ke'),
		'VJML' 			=> $rs->fields['jml'] + 1,
		));
		$tpl->parseConcatDynamic('row');
		$rs->movenext();
	}
	// END - paket yang masih aktif
	
	$sql_cb = "SELECT nama, pid as dochemo_id
			   FROM list_dokter a, doctor_dept b, department c
			   WHERE a.empid = b.empid 
			   		 AND b.did = c.did
					 AND lower(c.dept_code) = 'rehab'
			   ORDER BY a.nama";
	$rs_cb = $base->dbquery($sql_cb);				
	$cmbdokter = $rs_cb->getmenu2('dochemo_id',$dochemo_id,true,false,0,'class="textbox"');		
	
	$tpl->assign(array(
	'DOK'			=> $base->getLang('Dokter'),
	'VDOK'			=> $cmbdokter,
	'ADDPAKETHEMO'	=> $base->getLang('Daftar Tindakan Rehabilitasi Medik'),
	'VADDPAKETHEMO'	=> $cmbaddpaket,
	'Jumlah'		=> $base->getLang('Jumlah'),
	'paketket'		=> $base->getLang('( * <strong>isi jumlah tindakan jika termasuk tindakan paket, JANGAN DIISI JIKA BUKAN PAKET</strong>)'),
	'DAFTARPAKET'	=> $base->getLang('Daftar Paket Yang Masih Aktif'),
	'PAKETHEMO'		=> $base->getLang('Lanjut Paket Rehabilitasi Medik'),
	'NAMAPAKET'		=> $base->getLang('Nama Paket'),
	'AKSI'			=> $base->getLang('Fungsi'),
	'VPAKETHEMO'	=> $cmbpaket,
	));	

    $tgls = "<select name=\"d\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_date(date("d")) .
            "</select>&nbsp;/&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_month(date("m")) .
            "</select>&nbsp;/&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_year(date("y"),date('Y'),date('Y')+1) .
            "</select>\r\n";
    $tpl->Assign('VTGLREG',$tgls);
/*
    $tpl->Assign('PARAM','Set Parameter Test!');
		$sqlparam = "SELECT a.*,b.lpname FROM lab_test_param a,lab_param b WHERE a.lpid=b.lpid";
		$rsparam = $base->dbquery($sqlparam);		
		$terisi = FALSE;
		$p = $_SESSION['labparam'];
		$total = 0;
		while (!$rsparam->EOF) {
			$paramid = $p[$rsparam->fields['ltpid']];
			if ($paramid)
			{
				$terisi = TRUE;
				$total+=$rsparam->fields['test_price'];
				$tpl->AssignDynamic('param',array(
												'VALUE_PARAM_ID' => $rsparam->fields['ltpid'],
												'VALUE_PARAM' => $rsparam->fields['lpname']												
									));
				$tpl->parseConcatDynamic('param');
			}
			$rsparam->moveNext();
		}
		$tpl->assign('VTOTAL',$total);
		if (is_array($p)) 
		{
			$_SESSION['labparam'] = '';
			unset($_SESSION['labparam']);
		}
		if (!$terisi)
		{
			$tpl->assign('param','');			
		}		
	*/	
	{ $tpl->assign(array(
		'Dalam Brawijaya'=>$base->getLang('dalam rs'),
		'Luar Brawijaya'	=>$base->getLang('luar rs'),
		'No. Panggil'		=>$base->getLang('No. Panggil'),
		));
		}
    $this->tpl = $tpl;
  }/*}}}*/
	
  function sub_admit_rehab_dev($base)/*{{{*/
  {
	$pid = $this->get_var('pid');		
	if ($pid == '')
	{
		$this->tpl = $base->getMessagePage('Harap memilih pasien.');
		return;
	}
    $pid = @intval($pid);
	$tpl = $base->_get_tpl('patient_form_admit_rehab_dev.html');
	$tpl->defineDynamicBlock('param');
	$tpl->defineDynamicBlock('row');
	$tpl->assign('TIPE',$this->get_var('tipe'));
    $tpl->assign('ERR_MSG','');
   // if($_SESSION['userdata']->pid=='1') $base->db->debug =true;
	if ($this->page_msg != '')
	{
		$tpl->assign('ERR_MSG', $this->page_msg);
	}
    //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$pid,'f',$this->get_var('is_perj')), 'template');
    //medis menu
    $tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');
		 
	if($this->get_var('rujukan') == 1){
		$tpl->assign(array(
		'VRUJUK_DALAM' =>"CHECKED",
		'VRUJUK_LUAR' =>"",
		'VRUJUK_SENDIRI' =>""
		));
	}elseif($this->get_var('rujukan') == 2){
		$tpl->assign(array(
		'VRUJUK_LUAR' =>"CHECKED",
		'VRUJUK_DALAM' =>"",
		'VRUJUK_SENDIRI' =>""
		));
	}elseif($this->get_var('rujukan') == 3){
		$tpl->assign(array(
		'VRUJUK_LUAR' =>"",
		'VRUJUK_DALAM' =>"",
		'VRUJUK_SENDIRI' =>"CHECKED"
		));
    }else{
		$tpl->assign(array(
		'VRUJUK_LUAR' =>"",
		'VRUJUK_DALAM' =>"",
		'VRUJUK_SENDIRI' =>""
		));
	}
	
	$doc_id = $this->get_var('doc_id');
	$sql = "select nama,pid from list_dokter";
	$rs  = $base->dbQuery($sql);
	$doc = $rs->getMenu2('doc_id','$doc_id',true,false,0,'class=textbox style="width:225"');
	$tpl->assign('DOC',$doc);

	$sql = "SELECT * FROM person WHERE pid='$pid'";
    $rs = $base->dbquery($sql);
    $d = new DateParse();

    $this->_fill_static_patient_admit($base,$tpl);
    $this->_fill_dynamic_patient_admit($base,$pid,$rs,$d,$tpl);
    $this->_fill_static_registrasi_rehab($base,$tpl);
	
	$sql_cb = "SELECT tdkname, ptiid 
			   FROM department a, poly_tdk_sub b, poly_tdk_list c
			   WHERE a.did = b.did 
			   		 AND b.ptsid = c.ptsid 
					 AND lower(a.dept_code) like '%rehab%'
					 AND c.is_del <> 't'
			   ORDER BY c.tdkname";
	$rs_cb = $base->dbquery($sql_cb);				
	$cmbaddpaket = $rs_cb->getmenu2('ptiid',$ptiid,true,false,0,'class="textbox" id="ptiid" onchange="getTarif(this);"');		
	
	// START - paket yang masih aktif
	$sql =    "SELECT b.tdkname, a.paket_parent_ptid as ptid
					 , count(case when (a.paket_parent_ptid = d.ptid) THEN 0 else d.ptid end) as jml
			   FROM rehab_medik_tindakan_list a, poly_tdk_list b, regpatient c, rehab_medik_tindakan_list d
			   WHERE a.regpid = c.regpid
			   		 AND a.ptiid = b.ptiid 
					 AND c.pid = ".$pid."
					 AND d.ptid = a.paket_parent_ptid
					 AND a.is_paket_closed IS NOT TRUE 
			   GROUP BY b.tdkname, a.paket_parent_ptid
			   HAVING  SUM(CASE WHEN (a.jml_tdk_paket IS NULL) THEN 1 ELSE 0  END) < max(a.jml_tdk_paket)";
	//if($_SESSION['userdata']->pid==1) echo "<pre>".$sql."</pre>";
	$rs = $base->dbquery($sql);				
	
	if($rs->EOF)
	{
		$tpl->assign('DISPLANJUTPAKET','style="display:none"');
		$tpl->assign('row','');
	}
	else
	{
		$tpl->assign('DISPPAKET','style="display:none"');
		$tpl->assign('DISPLANJUTPAKET','');
	}	
	
	while(!$rs->EOF)
	{
		$tpl->assignDynamic('row',array(
		'PTID' 	=> $rs->fields['ptid'],
		'VPAKETHEMO' 	=> $rs->fields['tdkname'],
		'LANJUT'		=> $base->getLang('Lanjutkan Tindakan Ke'),
		'VJML' 			=> $rs->fields['jml'],
		));
		$tpl->parseConcatDynamic('row');
		$rs->movenext();
	}
	// END - paket yang masih aktif
	
	$sql_cb = "SELECT nama, pid as dochemo_id
			   FROM list_dokter a, doctor_dept b, department c
			   WHERE a.empid = b.empid 
			   		 AND b.did = c.did
					 AND lower(c.name_formal) like '%rehab%'
			   ORDER BY a.nama";
	$rs_cb = $base->dbquery($sql_cb);				
	$cmbdokter = $rs_cb->getmenu2('dochemo_id',$dochemo_id,true,false,0,'class="textbox"');		


	$tpl->assign(array(
	'DOK'			=> $base->getLang('Dokter'),
	'VDOK'			=> $cmbdokter,
	'ADDPAKETHEMO'	=> $base->getLang('Daftar Tindakan Rehabilitasi Medik'),
	'VADDPAKETHEMO'	=> $cmbaddpaket,
	'Jumlah'		=> $base->getLang('Jumlah'),
	'paketket'		=> $base->getLang('( * <strong>isi jumlah tindakan jika termasuk tindakan paket, JANGAN DIISI JIKA BUKAN PAKET</strong>)'),
	'DAFTARPAKET'	=> $base->getLang('Daftar Paket Yang Masih Aktif'),
	'PAKETHEMO'		=> $base->getLang('Lanjut Paket Rehabilitasi Medik'),
	'NAMAPAKET'		=> $base->getLang('Nama Paket'),
	'AKSI'			=> $base->getLang('Fungsi'),
	'VPAKETHEMO'	=> $cmbpaket,
	));	

    $tgls = "<select name=\"d\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_date(date("d")) .
            "</select>&nbsp;/&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_month(date("m")) .
            "</select>&nbsp;/&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_year(date("y"),date('Y'),date('Y')+1) .
            "</select>\r\n";
    $tpl->Assign('VTGLREG',$tgls);
	$tpl->assign(array(
	'Dalam RS'		=> $base->getLang('Dalam RS'),
	'Luar RS'		=> $base->getLang('luar RS'),
	'No. Panggil'	=> $base->getLang('No. Panggil'),
	));
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_cek_tarif_rehab($base)
  {
		$ptiid     = $this->get_var('ptiid');
        $tarif_pttid = $base->dbGetOne("SELECT A.tarif_tdk::integer FROM poly_tdk_tarif A WHERE A.hcid=0 
						  AND A.ptiid='$ptiid' 
						  AND A.ttid='1' 
						  AND A.fgid='1'");
        die(json_encode($tarif_pttid));
  }

  function _fill_static_registrasi_rehab($base,&$tpl)/*{{{*/
  {
	$cury = date('Y',time());
	$sy = $cury-1;
	$ey = $cury+1;
	$jml = $this->Get_Jumlah_Antri_Rehab($base);
	$num = $jml+1;

    $sql = "SELECT * FROM department WHERE dept_code='rehab'";
    $rs = $base->dbquery($sql);
	$tpl->assign(array(
	'REGISTRASI'  => $base->getLang('REGISTRASI REHABILITASI MEDIK'),
	'PID'  => $this->get_var('pid'),
	//'SESI' => $rs->fields['start_hour'] .' - '.$rs->fields['end_hour'],
	'JUMLAH_ANTRI' 	=> $base->getLang('Jumlah Antrian'),
	'VANTRI' 	   	=> ' '.$jml,
	'NOURUT' 		=> $num,
	'DATENOW'  		=> dateparse::get_combo_option_date(date('d',time())),
	'MONTHNOW'  	=> dateparse::get_combo_option_month(date('m',time())),
	'YEARNOW'  		=> dateparse::get_combo_option_year($cury,$sy,$ey),
	'TIMENOW'  		=> date('H:i',time()),
	'SAVE'  		=> $base->getLang('Tambah'),
	'TUTUP'   		=> $base->getLang('Tutup'),
	'SID'			=> MYSID
	));
  }/*}}}*/

      	function sub_act_admit_rehab_dev($base)/*{{{*/
	{
		#if($_SESSION['userdata']->pid=='1')$base->db->debug = true;

        $doc_id     = $this->get_var('dochemo_id',0);
        $no_urut_sequence = $base->dbGetOne("SELECT COUNT(no_urut) FROM regpatient WHERE doctor_id='".$doc_id."' AND is_perjanjian='f' AND date(reg_date) =date(now())");
		$is_perj = $this->get_var('is_perj');
		$pid = $this->get_var('pid');
		$format_date = mktime(00,00,00,$this->get_var('m'),$this->get_var('d'),$this->get_var('y'));
		$date = date('Y-m-d',$format_date);
		$date_now = date('Y-m-d');
		// cek input tanggal 
		if ($date < $date_now && $this->get_var('d') !=''){ 
      		$this->page_msg = ("<script language=javascript>alert(\"Tanggal tidak boleh sebelum hari ini..\");window.location.replace(\"?mod=patient_admit_rehab&cmd=admit_rehab_dev&is_perj=".$is_perj."&pid=".$pid."&".MYSID."\");</script>");
      		$this->sub_admit_rehab_dev($base);
      		return;
    	}

		$cek = $this->check_is_admitted($base,$pid);
		if ($cek  != '')
		{
			$this->tpl = $cek;
			return;
		}
		
		$dochemo_id = $this->P['dochemo_id'];
		if($dochemo_id == '')
			die("<script language=javascript>alert(\"Harap pilih dokter !\");window.location.replace(\"?mod=patient_admit_rehab&cmd=admit_rehab_dev&is_perj=".$is_perj."&pid=".$pid."&".MYSID."\");</script>");
		//echo 'doc:'.$dochemo_id;
		//die('stop'.$date);
		
		$rujukan = $this->get_var('rujukan');
		if($rujukan == '1')//dr dari dalam
		{
			$ref_dr = "Dokter RS";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = $this->get_var('doc_id');
		}elseif($rujukan == '2'){  //dr dari luar
			$ref_dr = "Dari Luar";
			$ref_name = $this->get_var('nama_luar');
			$ref_addr = $this->get_var('alm_luar');
			$rdid = $this->get_var('id_luar');
			$ref_int_dr = "";
		}elseif($rujukan == '3'){	//keinginan sendiri
			$ref_dr = "Keinginan Sendiri";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = "";
		}
		//$reg_pro = $this->get_var('pros_msk');
		$doc_id = $this->get_var('doc_id');
		$reg_date = $this->get_var('y').'-'.$this->get_var('m').'-'.$this->get_var('d').' '.date("H:i:s");
		$ref_notes = $this->get_var('catatan');
		//$pay = $this->get_var('pay');
		$no_urut = $this->get_var('nomer_urut');
		$create_id = $_SESSION['userdata']->pid;
		//ambil did dari tabel departement
		$sql = "SELECT did FROM department WHERE dept_code='rehab'";
		$rs = $base->dbquery($sql);
		$curr_dept = $rs->fields['did'];
		
		if(!empty($this->P['ifirm_id']))
			$fgid = $base->dbgetone("SELECT fgid FROM insurance_firm WHERE ifirm_id = ".$this->P['ifirm_id']);
		else
			$fgid = 1;

		$jmltdkpaket = $this->get_var('jmltdkpaket','');
				
		//insert into regpatient
		$record_reg = array();
		$record_reg['pid'] 				= $pid;
		// autosave perujuk (luar rs)
		if($rujukan==2 && $this->get_var('plid')=="")
		{
			$sql_cek_perujuk = "select * from perujuk_luar where telp='{$this->get_var('telp_luar')}'";
			$rs_cek_perujuk = $base->dbQuery($sql_cek_perujuk);
			
			if($rs_cek_perujuk->EOF)
			{
				$plid = $base->dbGetOne("select nextval('perujuk_luar_plid_seq')");
				$_POST['plid'] = $plid;
				$sql_rujuk = "insert into perujuk_luar(plid,nama,telp,alamat,tipe_perujuk,create_id,modify_id) values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
				$ok = $base->dbQuery($sql_rujuk);
			}
			else {
				$plid = $rs_cek_perujuk->fields['plid'];
				$ref_name = $rs_cek_perujuk->fields['nama'];
				$ref_addr = $rs_cek_perujuk->fields['alamat'];
			}
		}
		$record_reg['id_perujuk_luar'] = $this->get_var('plid', ($plid ? $plid : 'null'));
		$record_reg['is_perjanjian'] 	= ($is_perj!='')?$is_perj:'f';
		$record_reg['current_dept_nr'] 	= $curr_dept;
		$record_reg['reg_date'] 		= $reg_date;
		$record_reg['referrer_notes'] 	= $ref_notes;
		$record_reg['referrer_dr'] 		= $ref_dr;
		$record_reg['referrer_name'] 	= $ref_name;
		$record_reg['referrer_address'] = $ref_addr;
		$record_reg['rdid'] 			= $rdid;
		$record_reg['referrer_internal_dr'] = $ref_int_dr;
		$record_reg['modify_id'] 		= $create_id;
		$record_reg['create_id'] 		= $create_id;
		$record_reg['create_time'] 		= 'now()';
		$record_reg['modify_time'] 		= 'now()';
		$record_reg['ifirm_id'] 		= (!empty($this->P['ifirm_id'])) ? (int) $this->P['ifirm_id'] : 'null';
		$record_reg['fgid'] 			= $fgid ;
		$record_reg['firm_member'] 		= $this->get_var('firm_member');
		$record_reg['bagian'] 			= $this->get_var('bagian');
		$record_reg['subgroup'] 		= $this->get_var('subgroup');
		$record_reg['nopeg'] 			= $this->get_var('nopeg');
		$record_reg['nama_pegawai'] 	= $this->get_var('nama_pegawai');
		$record_reg['hub_pegawai'] 		= $this->get_var('hub_pegawai');
		$record_reg['doctor_id'] 		= $dochemo_id;
		$record_reg['no_urut'] 	      	= $no_urut_sequence+1;

		$record_reg['package_qty'] 		= $jmltdkpaket;
        
        // by icep 15-3-12
        $record_reg['mobile_nr_bebas'] 	= (@intval($pid)==0)? $this->get_var('mobile_nr_bebas') : '';
		$record_reg['ph_code_bebas'] 	= (@intval($pid)==0)? $this->get_var('ph_code_bebas') : '';
		$record_reg['ph_nr_bebas'] 		= (@intval($pid)==0)? $this->get_var('ph_nr_bebas') : '';
		$record_reg['kartu_pasien'] = ($this->get_var('kartu_pasien')=='t')? $this->get_var('kartu_pasien'): 'f'; // add icep 100413
        $record_reg['masker_anak'] = ($this->get_var('masker_anak')=='')? 'f': 't'; // add icep 040613
        $record_reg['masker_dewasa'] = ($this->get_var('masker_dewasa')=='')? 'f': 't';  // add icep 040613
        $record_reg['alamat_bebas'] = $this->get_var('alamat_bebas');
		
		// START - paket yang masih aktif
		$sqlFisio =    "SELECT count(case when a.paket_parent_ptid = d.ptid THEN NULL else d.ptid end) as jml
					 FROM rehab_medik_tindakan_list a, poly_tdk_list b, regpatient c, rehab_medik_tindakan_list d
					 WHERE a.regpid = c.regpid
							 AND a.ptiid = b.ptiid 
						 AND c.pid = ".$pid."
						 AND a.ptid = d.paket_parent_ptid
						 AND a.is_paket_closed IS NOT TRUE
					 GROUP BY b.tdkname, a.paket_parent_ptid
					 HAVING count(case when a.paket_parent_ptid = d.ptid THEN NULL else d.ptid end) < max(a.jml_tdk_paket)";
		$rsFisio = $base->dbQuery($sqlFisio);					 
		$record_reg['is_package_fisio'] 		= ($jmltdkpaket > 0 || !$rsFisio->EOF) ? 't' : 'f';
	
		$sql = "select * from regpatient where regpid = -1";
		$rs = $base->dbquery($sql);
		$sql_reg = $base->db->getInsertSql($rs,$record_reg);


		$base->kcfg['soft_error'] = false;

		$base->db->beginTrans();
		$add_reg = $base->dbquery($sql_reg);
		$base->db->Query("SELECT * FROM rehab_medik_tindakan_list FOR UPDATE");
		
		//die('stop'.$sql);
		if($add_reg)
		{
			//ambil regpid yg baru diinput
			$sql = "select currval('regpatient_regpid_seq')";
			$newregpid = $base->dbGetOne($sql);

			$record2['regpid']		= $newregpid;
			$record2['did']			= $curr_dept;
			$record2['diagnosa']	= $ref_notes;
			$record2['modify_id'] 	= $create_id;
			$record2['create_id'] 	= $create_id;
			$record2['tgl_order'] 	= $reg_date;
			$record2['tester_id'] 	= $dochemo_id;
			$record2['status']		= 'f';

			$sql = "select * from rehab_jangmed_order where 1=2";
			$rs = $base->dbquery($sql);
			$sql_loc = $base->db->getInsertSql($rs,$record2);
			$rs_loc = $base->dbquery($sql_loc);
						
			// cek tindakan hemodialisa, kalo ada masukkan ke order hemodialisa
			$ptiid = $this->get_var('ptiid',''); //id dari tindakaannya (note: ptiid beda dengan ptid)
			$jmltdkpaket = $this->get_var('jmltdkpaket','');
			if($rs_loc && $ptiid != '')
			{				
				$sql = "select currval('rehab_jangmed_order_jmid_seq')";
				$newjmid = $base->dbGetOne($sql);
				
				$rec3['jmid']	   = $newjmid;
				$rec3['regpid']	   = $newregpid;
				$rec3['ptiid'] 	   = $ptiid;								
				$rec3['doctor_id'] = $dochemo_id;
				$rec3['diagnosa']  = $this->get_var('diagnosa');
				$rec3['create_id'] = $_SESSION['userdata']->pid;
				$rec3['modify_id'] = $_SESSION['userdata']->pid;
				$rec3['is_tub']    = 'n';
				
				if($dochemo_id!='')
				{
					$cek_id_doc="SELECT A.ttid FROM person A WHERE A.pid='$dochemo_id'";
					$ttid_2=$base->dbGetOne($cek_id_doc);
				}
				else
				{
					$ttid_2 = 1;
				}
				
				if($ttid_2=='') $ttid_2=1;
						
				$sql_cek_="SELECT A.pttid FROM poly_tdk_tarif A WHERE A.hcid=0 
							  AND A.ptiid='$ptiid' 
							  AND A.ttid='$ttid_2' 
							  AND A.fgid='$fgid'";
				$pttid_new=$base->dbGetOne($sql_cek_);
				
				if($pttid_new =='') // kalo ngga ada tarif
				{
					die("<script language=javascript>alert(\"Belum ada tarif untuk tindakan ini !\");window.location.replace(\"?mod=patient_admit_rehab&cmd=admit_rehab_dev&is_perj=".$is_perj."&pid=".$pid."&".MYSID."\");</script>");
				}
				
				$rec3['pttid'] = $pttid_new;
				$rec3['status'] = 'rehab';
								
				$rs_hemotdk = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE 1=2");
				$xptid = $base->dbgetone("SELECT nextval('rehab_medik_tindakan_list_ptid_seq')");
				$rec3['ptid'] = $xptid;
				
				if($jmltdkpaket > 0){
					$inc = 1;
                    
                    //Add By @cx 18 des 2012 dibuat autoconfirm, mang masalah buat LOH :p ... 
					//iya masalah buat saya master, jadi ijin copas yah hehehehe
                    LoadClass('modules.person.patient.tindakan_rehab_medik');                
			        $konfirm = new tindakan_rehab_medik($base,'_dummy');
					while($inc<=$jmltdkpaket){ //didieu
                    
						$rec3['ptid'] = $xptid;
						if($inc==1){
							$rec3['paket_parent_ptid'] = $xptid;
							$rec3['jml_tdk_paket'] = $jmltdkpaket;
							$rec3['is_paket'] = 't';
						}else{
							$rec3['paket_parent_ptid'] = NULL;
							$rec3['jml_tdk_paket'] = NULL;
							$rec3['is_paket'] = 't';
						}
						$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
						$rs_hemo = $base->dbquery($sql);
                        
						//autoconfirm jika config true
						$cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_rehab' ");
						if($cekaut=='t'){
						
							$konfirm->Q['jmid'] = $newjmid;
							$konfirm->Q['pid'] = $pid;
							$konfirm->Q['billid'] = $xptid;
							$konfirm->Q['regpid'] = $newregpid;
							$konfirm->Q['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$ptiid);
							$konfirm->Q['from'] = 'registrasi';
							 
							$konfirm->sub_medical_treatment_confirm($base);
						}
						$xptid = $base->dbgetone("SELECT nextval('rehab_medik_tindakan_list_ptid_seq')");
						$inc++;
					}
				}else{
					$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
					$rs_hemo = $base->dbquery($sql);
					
					//autoconfirm jika config true
					//Add By @cx 18 des 2012 dibuat autoconfirm, mang masalah buat LOH :p ... 
					//iya masalah buat saya master, jadi ijin copas yah hehehehe
                    LoadClass('modules.person.patient.tindakan_rehab_medik');                
			        $konfirm = new tindakan_rehab_medik($base,'_dummy');
					$cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_rehab' ");
					if($cekaut=='t'){
						
						$konfirm->Q['jmid'] = $newjmid;
						$konfirm->Q['pid'] = $pid;
						$konfirm->Q['billid'] = $xptid;
						$konfirm->Q['regpid'] = $newregpid;
						$konfirm->Q['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$ptiid);
						$konfirm->Q['from'] = 'registrasi';
						 
						$konfirm->sub_medical_treatment_confirm($base);
					}
				}
				
				



				if(!$rs_hemo)
				{
					$emsg = $base->db->errormsg();
					$base->db->rollBackTrans();
	
					$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_rehab&cmd=admit_rehab_dev&is_perj=".$is_perj."&pid=".$pid."&".MYSID."\");</script>");
				}	
			}
			
			// cek kalo lanjutan tindakan hemodialisa, kalo ada masukkan ke order hemodialisa, (JANGAN MASUKKAN SEBAGAI PAKET)
			$ptid = $this->get_var('lanjutpaket','');   // id dari paket header nya (note: ptiid beda dengan ptid)
			if($rs_loc && $ptid != '')
			{
				$rs_paket = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE ptid = ".$ptid);
				
				$sql = "select currval('rehab_jangmed_order_jmid_seq')";
				$newjmid = $base->dbGetOne($sql);
				
				$rec3['jmid']= $newjmid;
				$rec3['regpid']= $newregpid;
				$rec3['ptiid'] = $rs_paket->fields['ptiid'];								
				$rec3['doctor_id'] = $dochemo_id;
				$rec3['diagnosa'] = $this->get_var('diagnosa');
				$rec3['create_id'] = $_SESSION['userdata']->pid;
				$rec3['modify_id'] = $_SESSION['userdata']->pid;
				$rec3['is_tub'] = 'n';
				$rec3['paket_parent_ptid'] = $ptid;
				$rec3['pttid'] = $rs_paket->fields['pttid'];
				$rec3['status'] = 'rehab';
				$rs_hemotdk = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE 1=2");
				$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
				$rs_hemo = $base->dbquery($sql);
				
				if(!$rs_hemo)
				{
					$emsg = $base->db->errormsg();
					$base->db->rollBackTrans();
	
					$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_rehab&cmd=admit_rehab_dev&is_perj=".$is_perj."&pid=".$pid."&".MYSID."\");</script>");
				}	
			}
		}
		
			$base->kcfg['soft_error'] = false;
			
			if($base->db->debug == true)
			{
				$base->db->rollBackTrans();
				die('DEBUG');
			}

			if($rs)
			{
				$base->db->commitTrans();
				$this->Q['regpid'] = $newregpid;
				LoadClass('modules.person.patient.printpopup');
				$tpr = new PrintPopUp($base,'do_nothing');
				$tpr->tmp_regpid = $this->Q['regpid'];//die ($pid);
                if($pid)
                    $tpr->sub_print_tracer($base);
			}	
			else	
			{
				$emsg = $base->db->errormsg();
				$base->db->rollBackTrans();

				$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_rehab&cmd=admit_rehab_dev&is_perj=".$is_perj."&pid=".$pid."&".MYSID."\");</script>");
			}
			
		die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&page=registration&pid=".$pid."&regpid=".$newregpid."&".MYSID."');</script>");		
	}/*}}}*/
	
	function sub_act_set_param($base)/*{{{*/
	{
		$tipe=$this->get_var('tipe');
		$cmd=$this->get_var('cmd');
		$pid=$this->get_var('pid');
		$p = $this->get_var('p');
		$_SESSION['labparam'] = $p;
		$url="?mod=patient_admit_lab&tipe=$tipe&cmd=admit_lab&pid=$pid&";
		die("<script language='javascript'>window.opener.location.replace('$url".MYSID."');window.close();</script>");
	}/*}}}*/
    
    function sub_act_admit_rehab($base)/*{{{*/
	{
       //kok beda fungsi, yg otc ke sini kalo yg OP ke act_admit_rehab_dev yah
		//$base->db->debug = true;
        //echo("icep otc");die();
        $doc_id     = $this->get_var('dochemo_id',0);
        $no_urut_sequence = $base->dbGetOne("SELECT COUNT(no_urut) FROM regpatient WHERE doctor_id='".$doc_id."' AND is_perjanjian='f' AND date(reg_date) =date(now())");
		$is_perj = $this->get_var('is_perj');
		$pid = $this->get_var('pid');
		$format_date = mktime(00,00,00,$this->get_var('m'),$this->get_var('d'),$this->get_var('y'));
		$date = date('Y-m-d',$format_date);
		$date_now = date('Y-m-d');
		// cek input tanggal 
		if ($date < $date_now && $this->get_var('d') !=''){ 
      		$this->page_msg = ("<script language=javascript>alert(\"Tanggal tidak boleh sebelum hari ini..\");window.location.replace(\"?mod=patient_admit_rehab&cmd=admit_rehab&is_perj=".$is_perj."&pid=".$pid."&".MYSID."\");</script>");
      		$this->sub_admit_rehab($base);
      		return;
    	}

		$cek = $this->check_is_admitted($base,$pid);
		if ($cek  != '')
		{
			$this->tpl = $cek;
			return;
		}
		
		$dochemo_id = $this->P['dochemo_id'];
		if($dochemo_id == '')
			die("<script language=javascript>alert(\"Harap pilih dokter !\");window.location.replace(\"?mod=patient_admit_rehab&cmd=admit_rehab&is_perj=".$is_perj."&pid=".$pid."&".MYSID."\");</script>");
		//echo 'doc:'.$dochemo_id;
		//die('stop'.$date);
		
		$rujukan = $this->get_var('rujukan');
		if($rujukan == '1')//dr dari dalam
		{
			$ref_dr = "Dokter RS";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = $this->get_var('doc_id');
		}elseif($rujukan == '2'){  //dr dari luar
			$ref_dr = "Dari Luar";
			$ref_name = $this->get_var('nama_luar');
			$ref_addr = $this->get_var('alm_luar');
			$rdid = $this->get_var('id_luar');
			$ref_int_dr = "";
		}elseif($rujukan == '3'){	//keinginan sendiri
			$ref_dr = "Keinginan Sendiri";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = "";
		}
		//$reg_pro = $this->get_var('pros_msk');
		$doc_id = $this->get_var('doc_id');
		$reg_date = $this->get_var('y').'-'.$this->get_var('m').'-'.$this->get_var('d').' '.date("H:i:s");
		$ref_notes = $this->get_var('catatan');
		//$pay = $this->get_var('pay');
		$no_urut = $this->get_var('nomer_urut');
		$create_id = $_SESSION['userdata']->pid;
		//ambil did dari tabel departement
		$sql = "SELECT did FROM department WHERE dept_code='rehab'";
		$rs = $base->dbquery($sql);
		$curr_dept = $rs->fields['did'];
		
		if(!empty($this->P['ifirm_id']))
			$fgid = $base->dbgetone("SELECT fgid FROM insurance_firm WHERE ifirm_id = ".$this->P['ifirm_id']);
		else
			$fgid = 1;

		$jmltdkpaket = $this->get_var('jmltdkpaket','');
				
		//insert into regpatient
		$record_reg = array();
		$record_reg['pid'] 				= $pid;
		// autosave perujuk (luar rs)
		if($rujukan==2 && $this->get_var('plid')=="")
		{
			$sql_cek_perujuk = "select * from perujuk_luar where telp='{$this->get_var('telp_luar')}'";
			$rs_cek_perujuk = $base->dbQuery($sql_cek_perujuk);
			
			if($rs_cek_perujuk->EOF)
			{
				$plid = $base->dbGetOne("select nextval('perujuk_luar_plid_seq')");
				$_POST['plid'] = $plid;
				$sql_rujuk = "insert into perujuk_luar(plid,nama,telp,alamat,tipe_perujuk,create_id,modify_id) values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
				$ok = $base->dbQuery($sql_rujuk);
			}
			else {
				$plid = $rs_cek_perujuk->fields['plid'];
				$ref_name = $rs_cek_perujuk->fields['nama'];
				$ref_addr = $rs_cek_perujuk->fields['alamat'];
			}
		}
		$record_reg['id_perujuk_luar'] = $this->get_var('plid', ($plid ? $plid : 'null'));
		$record_reg['is_perjanjian'] 	= ($is_perj!='')?$is_perj:'f';
		$record_reg['current_dept_nr'] 	= $curr_dept;
		$record_reg['reg_date'] 		= $reg_date;
		$record_reg['referrer_notes'] 	= $ref_notes;
		$record_reg['referrer_dr'] 		= $ref_dr;
		$record_reg['referrer_name'] 	= $ref_name;
		$record_reg['referrer_address'] = $ref_addr;
		$record_reg['rdid'] 			= $rdid;
		$record_reg['referrer_internal_dr'] = $ref_int_dr;
		$record_reg['modify_id'] 		= $create_id;
		$record_reg['create_id'] 		= $create_id;
		$record_reg['create_time'] 		= 'now()';
		$record_reg['modify_time'] 		= 'now()';
		$record_reg['ifirm_id'] 		= (!empty($this->P['ifirm_id'])) ? (int) $this->P['ifirm_id'] : 'null';
		$record_reg['fgid'] 			= $fgid ;
		$record_reg['firm_member'] 		= $this->get_var('firm_member');
		$record_reg['bagian'] 			= $this->get_var('bagian');
		$record_reg['subgroup'] 		= $this->get_var('subgroup');
		$record_reg['nopeg'] 			= $this->get_var('nopeg');
		$record_reg['nama_pegawai'] 	= $this->get_var('nama_pegawai');
		$record_reg['hub_pegawai'] 		= $this->get_var('hub_pegawai');
        $record_reg['nama_bebas'] = $this->get_var('nama_bebas');
		$record_reg['doctor_id'] 		= $dochemo_id;
		$record_reg['no_urut'] 	      	= $no_urut_sequence+1;

		$record_reg['package_qty'] 		= $jmltdkpaket;
        
        // by icep 15-3-12
        $record_reg['mobile_nr_bebas'] 	= (@intval($pid)==0)? $this->get_var('mobile_nr_bebas') : '';
		$record_reg['ph_code_bebas'] 	= (@intval($pid)==0)? $this->get_var('ph_code_bebas') : '';
		$record_reg['ph_nr_bebas'] 		= (@intval($pid)==0)? $this->get_var('ph_nr_bebas') : '';
		$record_reg['kartu_pasien'] = ($this->get_var('kartu_pasien')=='t')? $this->get_var('kartu_pasien'): 'f'; // add icep 100413
        $record_reg['masker_anak'] = ($this->get_var('masker_anak')=='')? 'f': 't'; // add icep 040613
        $record_reg['masker_dewasa'] = ($this->get_var('masker_dewasa')=='')? 'f': 't';  // add icep 040613
        $record_reg['alamat_bebas'] = $this->get_var('alamat_bebas');
		
		// START - paket yang masih aktif
		$sqlFisio =    "SELECT count(case when a.paket_parent_ptid = d.ptid THEN NULL else d.ptid end) as jml
					 FROM rehab_medik_tindakan_list a, poly_tdk_list b, regpatient c, rehab_medik_tindakan_list d
					 WHERE a.regpid = c.regpid
							 AND a.ptiid = b.ptiid 
						 AND c.pid = ".$pid."
						 AND a.ptid = d.paket_parent_ptid
						 AND a.is_paket_closed IS NOT TRUE
					 GROUP BY b.tdkname, a.paket_parent_ptid
					 HAVING count(case when a.paket_parent_ptid = d.ptid THEN NULL else d.ptid end) < max(a.jml_tdk_paket)";
		$rsFisio = $base->dbQuery($sqlFisio);					 
		$record_reg['is_package_fisio'] 		= ($jmltdkpaket > 0 || !$rsFisio->EOF) ? 't' : 'f';
	
		$sql = "select * from regpatient where regpid = -1";
		$rs = $base->dbquery($sql);
		$sql_reg = $base->db->getInsertSql($rs,$record_reg);


		$base->kcfg['soft_error'] = false;

		$base->db->beginTrans();
		$add_reg = $base->dbquery($sql_reg);
		$base->db->Query("SELECT * FROM rehab_medik_tindakan_list FOR UPDATE");
		
		//die('stop'.$sql);
		if($add_reg)
		{
			//ambil regpid yg baru diinput
			$sql = "select currval('regpatient_regpid_seq')";
			$newregpid = $base->dbGetOne($sql);

			$record2['regpid']		= $newregpid;
			$record2['did']			= $curr_dept;
			$record2['diagnosa']	= $ref_notes;
			$record2['modify_id'] 	= $create_id;
			$record2['create_id'] 	= $create_id;
			$record2['tgl_order'] 	= $reg_date;
			$record2['tester_id'] 	= $dochemo_id;
			$record2['status']		= 'f';

			$sql = "select * from rehab_jangmed_order where jmid = -1";
			$rs = $base->dbquery($sql);
			$sql_loc = $base->db->getInsertSql($rs,$record2);
			$rs_loc = $base->dbquery($sql_loc);
						
			// cek tindakan hemodialisa, kalo ada masukkan ke order hemodialisa
			$ptiid = $this->get_var('ptiid',''); //id dari tindakaannya (note: ptiid beda dengan ptid)
			$jmltdkpaket = $this->get_var('jmltdkpaket','');
			if($rs_loc && $ptiid != '')
			{				
				$sql = "select currval('rehab_jangmed_order_jmid_seq')";
				$newjmid = $base->dbGetOne($sql);
				
				$rec3['jmid']	   = $newjmid;
				$rec3['regpid']	   = $newregpid;
				$rec3['ptiid'] 	   = $ptiid;								
				$rec3['doctor_id'] = $dochemo_id;
				$rec3['diagnosa']  = $this->get_var('diagnosa');
				$rec3['create_id'] = $_SESSION['userdata']->pid;
				$rec3['modify_id'] = $_SESSION['userdata']->pid;
				$rec3['is_tub']    = 'n';
				
				if($dochemo_id!='')
				{
					$cek_id_doc="SELECT A.ttid FROM person A WHERE A.pid='$dochemo_id'";
					$ttid_2=$base->dbGetOne($cek_id_doc);
				}
				else
				{
					$ttid_2 = 1;
				}
				
				if($ttid_2=='') $ttid_2=1;
						
				$sql_cek_="SELECT A.pttid FROM poly_tdk_tarif A WHERE A.hcid=0 
							  AND A.ptiid='$ptiid' 
							  AND A.ttid='$ttid_2' 
							  AND A.fgid='$fgid'";
				$pttid_new=$base->dbGetOne($sql_cek_);
				
				if($pttid_new =='') // kalo ngga ada tarif
				{
					die("<script language=javascript>alert(\"Belum ada tarif untuk tindakan ini !\");window.location.replace(\"?mod=patient_admit_rehab&cmd=admit_rehab&is_perj=".$is_perj."&pid=".$pid."&".MYSID."\");</script>");
				}
				
				$rec3['pttid'] = $pttid_new;
				$rec3['status'] = 'rehab';
								
				$rs_hemotdk = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE 1=2");

				if($jmltdkpaket > 0){
					$inc = 1;
					while($inc<=$jmltdkpaket){ //didieu
						$ptid = $base->dbgetone("SELECT nextval('rehab_medik_tindakan_list_ptid_seq')");
						$rec3['ptid'] = $ptid;
						if($inc==1){
							$rec3['paket_parent_ptid'] = $ptid;
							$rec3['jml_tdk_paket'] = $jmltdkpaket;
						}else{
							$rec3['paket_parent_ptid'] = NULL;
							$rec3['jml_tdk_paket'] = NULL;
						}
						$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
						$rs_hemo = $base->dbquery($sql);
						$inc++;
					}
				}else{
					$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
					$rs_hemo = $base->dbquery($sql);
				}



				if(!$rs_hemo)
				{
					$emsg = $base->db->errormsg();
					$base->db->rollBackTrans();
	
					$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_rehab&cmd=admit_rehab&is_perj=".$is_perj."&pid=".$pid."&".MYSID."\");</script>");
				}	
			}
			
			// cek kalo lanjutan tindakan hemodialisa, kalo ada masukkan ke order hemodialisa, (JANGAN MASUKKAN SEBAGAI PAKET)
			$ptid = $this->get_var('lanjutpaket','');   // id dari paket header nya (note: ptiid beda dengan ptid)
			if($rs_loc && $ptid != '')
			{
				$rs_paket = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE ptid = ".$ptid);
				
				$sql = "select currval('rehab_jangmed_order_jmid_seq')";
				$newjmid = $base->dbGetOne($sql);
				
				$rec3['jmid']= $newjmid;
				$rec3['regpid']= $newregpid;
				$rec3['ptiid'] = $rs_paket->fields['ptiid'];								
				$rec3['doctor_id'] = $dochemo_id;
				$rec3['diagnosa'] = $this->get_var('diagnosa');
				$rec3['create_id'] = $_SESSION['userdata']->pid;
				$rec3['modify_id'] = $_SESSION['userdata']->pid;
				$rec3['is_tub'] = 'n';
				$rec3['paket_parent_ptid'] = $ptid;
				$rec3['pttid'] = $rs_paket->fields['pttid'];
				$rec3['status'] = 'rehab';
				$rs_hemotdk = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE 1=2");
				$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
				$rs_hemo = $base->dbquery($sql);
				
				if(!$rs_hemo)
				{
					$emsg = $base->db->errormsg();
					$base->db->rollBackTrans();
	
					$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_rehab&cmd=admit_rehab&is_perj=".$is_perj."&pid=".$pid."&".MYSID."\");</script>");
				}	
			}
		}
		
			$base->kcfg['soft_error'] = false;
			
			if($base->db->debug == true)
			{
				$base->db->rollBackTrans();
				die('DEBUG');
			}

			if($rs)
			{
				$base->db->commitTrans();
				$this->Q['regpid'] = $newregpid;
				LoadClass('modules.person.patient.printpopup');
				$tpr = new PrintPopUp($base,'do_nothing');
				$tpr->tmp_regpid = $this->Q['regpid'];
                if($pid)
				    $tpr->sub_print_tracer($base);
			}	
			else	
			{
				$emsg = $base->db->errormsg();
				$base->db->rollBackTrans();

				$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_rehab&cmd=admit_rehab&is_perj=".$is_perj."&pid=".$pid."&".MYSID."\");</script>");
			}
			
		die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&page=registration&pid=".$pid."&regpid=".$newregpid."&".MYSID."');</script>");		
	}/*}}}*/

	function sub_act_admit_rehab_old($base)/*{{{*/
	{
    	//$base->db->debug = true;
		//die('stop');
		$pid = $this->get_var('pid');
		$is_perj = $this->get_var('is_perj');

		$format_date = mktime(00,00,00,$this->get_var('m'),$this->get_var('d'),$this->get_var('y'));
		$date = date('Y-m-d',$format_date);
		$date_now = date('Y-m-d');
		// cek input tanggal 
		if ($date < $date_now && $this->get_var('d') !=''){ 
			$this->page_msg = ("<script language=javascript>alert(\"Tanggal tidak boleh sebelum hari ini..\");window.location.replace(\"?mod=patient_admit_rehab&tipe=6&cmd=admit_rehab&pid=".$pid."\");</script>");
			$this->sub_admit_lab($base);
			return;
		}

		$cek = (@intval($pid)==0) ? '' : $this->check_is_admitted($base,$pid);
		if ($cek  != ''){
			$this->tpl = $cek;
			return;
		}
		//die('stop'.$date);
		
		$rujukan = $this->get_var('rujukan');
		if($rujukan == '1')//dr dari dalam
		{
			$ref_dr = "Dalam R.S.";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = $this->get_var('doc_id');
		}elseif($rujukan == '2'){  //dr dari luar
			$ref_dr = "Dari Luar";
			$ref_name = $this->get_var('nama_luar');
			$ref_addr = $this->get_var('alm_luar');
			$rdid = $this->get_var('id_luar');
			$ref_int_dr = "";
		}elseif($rujukan == '3'){	//keinginan sendiri
			$ref_dr = "Keinginan Sendiri";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = "";
		}
		//$reg_pro = $this->get_var('pros_msk');
		$doc_id = $this->get_var('doc_id');
		$reg_date = $this->get_var('y').'-'.$this->get_var('m').'-'.$this->get_var('d').' '.date("H:i:s");
		$ref_notes = $this->get_var('catatan');
		//$pay = $this->get_var('pay');
		$no_urut = $this->get_var('nomer_urut');
		$create_id = $_SESSION['userdata']->pid;
		//ambil did dari tabel departement
		$sql = "SELECT did FROM department WHERE dept_code='rehab'";
		$rs = $base->dbquery($sql);
		$curr_dept = $rs->fields['did'];
		//insert into regpatient
		$record_reg = array();
		$record_reg['pid'] = $pid;
		$record_reg['is_perjanjian'] = ($is_perj!='')?$is_perj:'f';
		$record_reg['current_dept_nr'] = $curr_dept;
		$record_reg['reg_date'] = $reg_date;
		$record_reg['referrer_notes'] = $ref_notes;
		$record_reg['referrer_dr'] = $ref_dr;
		$record_reg['referrer_name'] = $ref_name;
		$record_reg['referrer_address'] = $ref_addr;
		$record_reg['rdid'] = $rdid;
		$record_reg['referrer_internal_dr'] = $ref_int_dr;
		$record_reg['modify_id'] = $create_id;
		$record_reg['create_id'] = $create_id;
		$record_reg['create_time'] = 'now()';
		$record_reg['modify_time'] = 'now()';
		$record_reg['ifirm_id'] = (!empty($this->P['ifirm_id'])) ? (int) $this->P['ifirm_id'] : 'null';
		$record_reg['firm_member'] = $this->get_var('firm_member');
		$record_reg['bagian'] = $this->get_var('bagian');
		$record_reg['subgroup'] = $this->get_var('subgroup');
		$record_reg['nopeg'] = $this->get_var('nopeg');
		$record_reg['nama_pegawai'] = $this->get_var('nama_pegawai');
		$record_reg['hub_pegawai'] = $this->get_var('hub_pegawai');
		$record_reg['nama_bebas'] = $this->get_var('nama_bebas');
		$record_reg['alamat_bebas'] = $this->get_var('alamat_bebas');
		$record_reg['sex_bebas'] = $this->get_var('sex_bebas');
		$record_reg['lahir_bebas'] =(@intval($pid)==0)?$this->get_var('lahir_bebas_yy')."-".$this->get_var('lahir_bebas_mm')."-".$this->get_var('lahir_bebas_dd'):"";	
        // by icep 15-3-12
        $record_reg['mobile_nr_bebas'] 	= (@intval($pid)==0)? $this->get_var('mobile_nr_bebas') : '';
		$record_reg['ph_code_bebas'] 	= (@intval($pid)==0)? $this->get_var('ph_code_bebas') : '';
		$record_reg['ph_nr_bebas'] 		= (@intval($pid)==0)? $this->get_var('ph_nr_bebas') : '';
		$record_reg['kartu_pasien'] = ($this->get_var('kartu_pasien')=='t')? $this->get_var('kartu_pasien'): 'f'; // add icep 100413
        //var_dump($this->get_var('mobile_nr_bebas').' '.$this->get_var('ph_code_bebas').' '.$this->get_var('ph_nr_bebas'));
        //die('stop dulu');                

		$sql = "select * from regpatient where regpid = -1";
		$rs = $base->dbquery($sql);
		$sql_reg = $base->db->getInsertSql($rs,$record_reg);

		$base->kcfg['soft_error'] = true;

		$base->db->beginTrans();
		$add_reg = $base->dbquery($sql_reg);

		
		if($add_reg)
		{
			//ambil regpid yg baru diinput
			$sql = "select currval('regpatient_regpid_seq')";
			$newregpid = $base->dbGetOne($sql);
      		$regpid = $newregpid;
			$record2['regpid']		= $newregpid;
			$record2['did']				= $curr_dept;
			$record2['diagnosa']	= $ref_notes;
			$record2['modify_id'] = $create_id;
			$record2['create_id'] = $create_id;
			$record2['tgl_order'] = $reg_date;
			$record2['status']		= 'f';
			
		}
		$base->kcfg['soft_error'] = false;
		
		if($base->db->debug) {
			$base->db->rollBackTrans();
			die('debug');
		}

		if($rs)
		{
			$base->db->commitTrans();
			$this->Q['regpid'] = $newregpid;
			LoadClass('modules.person.patient.printpopup');
			$tpr = new PrintPopUp($base,'do_nothing');
			$tpr->tmp_regpid = $this->Q['regpid'];
			$tpr->sub_print_tracer($base);

			
		}	else	{
			$emsg = $base->db->errormsg();
			$base->db->rollBackTrans();

			$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_rehab&tipe=6&cmd=admit_rehab&pid=".$pid."\");</script>");
		}

	
	
		if($this->get_var('pasien_tipe')=='perusahaan')
		{
			die("<script language='javascript'>window.location.replace('?mod=autopay_and_auto_print&pid=".$pid."&regpid=".$newregpid."&ifirm_id=".$this->P['ifirm_id']."&".MYSID."');</script>");
		}
		/*
		die("<script language='javascript'>window.location.replace('?mod=kasir_lihat_bill&pid=".$pid."&regpid=".$newregpid."&".MYSID."');</script>");
		*/
		die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&page=registration&pid=".$pid."&regpid=".$newregpid."&".MYSID."');</script>");
	}/*}}}*/
	
  function sub_lab_select_param($base)/*{{{*/
  {
    $tpl = $base->getMessagePage($this->get_param_page($base));

    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_list_registrasi_lab($base)/*{{{*/
  {
    $d = new dateparse;
		$tpl = $base->_get_tpl('patient_registrasi_lab.html');
		$tpl->defineDynamicBlock('row');

    if ($this->errmsg != '')
    {
      $tpl->assign('ERRMSG',$this->errmsg . "<br>");
    }
    else
    {
      $tpl->assign('ERRMSG',"");
    }

    $regpid = $this->get_var('regpid');
    $regpid = @intval($regpid);

    $sql = "SELECT a.*,c.name_real,c.name_marga,d.name_formal,
            (SELECT nama FROM list_dokter e WHERE e.pid=a.doctor_id) AS nama_dokter,
            (SELECT f.class_name||', room '||g.room_prefix||' bed '||h.bed_nr FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as namabed
            FROM regpatient a,person c, department d
            WHERE a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
      return;
    }

    $sql = "SELECT b.tdkname,b.ptiid
            FROM poly_tdk_sub a,poly_tdk_list b 
            WHERE a.ptsid=b.ptsid AND a.did='{$rs->fields['current_dept_nr']}'";
    $rs2 = $base->dbquery($sql);
    $tdk = $rs2->getMenu2('ptiid','',false,false,0,'class=textbox');

    $tpl->assign(array(
      'NOREG' => $this->get_admit_id($rs->fields['regpid']),
      'VNOREG' => $this->get_medical_record_id($rs->fields['pid']),
      'NAME_UNIT' => $rs->fields['name_formal'],
      'NAME_REAL' => $rs->fields['name_real'],
      'NAME_FAMILY' => $rs->fields['name_marga'],
      'RUANG' => $rs->fields['namabed'],
      'DOCTOR_ID' => $rs->fields['doctor_id'],
      'TINDAK' => $tdk,
      'REGPID'=> $regpid,
      'PID'=> $this->get_var('pid'),
      'SID' => MYSID,
      'NAME_DOKTER' => $rs->fields['nama_dokter']));

    $sql = "SELECT a.*,b.*,c.name_real,d.name_formal,e.tdkname
						FROM regpatient a,patient_registrasi_lab b,person c,department d,poly_tdk_list e
						WHERE 
            (a.regpid={$regpid} AND a.regpid=b.regpid AND a.doctor_id=c.pid 
             AND a.current_dept_nr=d.did AND b.ptiid=e.ptiid)
            ORDER BY b.tgl_registrasi_lab";
    $rs = $base->dbquery($sql);
    $this->_fill_static_registrasi_lab($base,$tpl);
		//list registrasi_lab
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) 
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);

		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while (!$rs->EOF)
		{				
			$tpl->assignDynamic('row',array(
					'KDID'    => $rs->fields['kdid'],					
					'REGPID'  => $regpid,
					'DATE' => $d->dbtstamp2string($rs->fields['tgl_registrasi_lab']),
					'ACT'	=> '&nbsp;' . $rs->fields['tdkname'],
					'NOTE'=> '&nbsp;' . $rs->fields['diagnosa'],
					'TIME'   => $rs->userTimeStamp($rs->fields['tgl_registrasi_lab'],'H:i'),
					'SID'	=> MYSID
					));			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
    $this->tpl = $tpl;
  }/*}}}*/

	//==============================private==================
  function get_param_page($base)/*{{{*/
  {
    $tpl2 = $base->_get_tpl('patient_lab_form.html');
    $tpl2->defineDynamicBlock('row');

		$tpl2->Assign(array(
					'PID'	=>	$this->get_var('pid'),
					'TIPE'	=>	$this->get_var('tipe')
					));
		//sql header
		$pid = $this->get_var('pid');
		$sql = "SELECT name_real,name_family,addr_str FROM person WHERE pid=$pid";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF)
		{
			$tpl2->assign(array(
						'VNORM'	=>	$this->get_medical_record_id($pid),
						'VNPASIEN'	=>	ucwords($rs->fields['name_real'].' '.$rs->fields['name_family']),
						'VALAMAT'	=>	$rs->fields['addr_str']
						));
		}
    //lab test group
    $sql = "SELECT lpgid,lpgrname FROM lab_paramgroup";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
	  	
      $tpl2->Assign('row','');
      $this->tpl = $tpl2;
      return;
    }

    $i = 1;$maxelement=0;
    while (!$rs->EOF)
    {
      $tpl3 = $base->_get_tpl('patient_lab_group.html');
      $tpl3->defineDynamicBlock('row');
      $tpl3->assign('GROUP',$rs->fields['lpgrname']);
      $sql = "SELECT a.*,b.lpname FROM lab_test_param a,lab_param b WHERE a.lpgid='{$rs->fields['lpgid']}' AND a.lpid=b.lpid";
      $rs2 = $base->dbquery($sql);
      if ($rs2->EOF)
      {
        $tpl3->assign('row','');
      }
      while (!$rs2->EOF)
      {
        $tpl3->assignDynamic('row',array(
          'PARAM'=>	$rs2->fields['lpname'],
          'LTPID' => $rs2->fields['ltpid'],
					'VHRG'	=> $rs2->fields['test_price']
					));
        $tpl3->parseConcatDynamic('row');
        $rs2->moveNext();
				$maxelement++;
			}
      $tpl2->assignDynamic('row',"P".$i,$tpl3->parsedPage());
      if ($i == 4)
      {
        $i=1;
        $tpl2->parseConcatDynamic('row');
      }
      else 
      {
        $i++;
      }
      $rs->moveNext();
    }
    if ($i <= 4)
    {
      for ($j=$i;$j<=4;$j++)
      {
        $tpl2->assignDynamic('row',"P".$j,'&nbsp;');
      }
      $tpl2->parseConcatDynamic('row');
    }
		$tpl2->assign('MAXELEMENT',$maxelement);
		
    return $tpl2->parsedPage();
  }/*}}}*/

  function _fill_static_registrasi_lab($base,&$tpl)/*{{{*/
  {
    $cury = date('Y',time());
    $sy = $cury-1;
    $ey = $cury+1;

    $jml = $this->Get_Jumlah_Antri_Rehab($base);
    $num = $jml+1;

    $sql = "SELECT * FROM department WHERE dept_code='rehab'";
    $rs = $base->dbquery($sql);

		$tpl->assign(array(
      'REGISTRASI'  => $base->getLang('REGISTRASI REHABILITASI MEDIK'),
      'PID'  => $this->get_var('pid'),
      //'SESI' => $rs->fields['start_hour'] .' - '.$rs->fields['end_hour'],
      'JUMLAH_ANTRI' => $base->getLang('Jumlah Antrian'),
      'VANTRI' => ' '.$jml,
      'NOURUT' => $num,
      'DATENOW'  => dateparse::get_combo_option_date(date('d',time())),
      'MONTHNOW'  => dateparse::get_combo_option_month(date('m',time())),
      'YEARNOW'  => dateparse::get_combo_option_year($cury,$sy,$ey),
      'TIMENOW'  => date('H:i',time()),
      'SAVE'  => $base->getLang('Simpan'),
      'TUTUP'   => $base->getLang('Tutup'),
			'SID'	=> MYSID
    ));
  }/*}}}*/

  function sub_add_registrasi_lab($base)/*{{{*/
  {
    $doctor_id = $this->get_var('doctor_id');
    $regpid = $this->get_var('regpid');
    $tm = $this->get_var('tgl').'-'.$this->get_var('bln').'-'. $this->get_var('thn') .' '.$this->get_var('waktu');
    
    $sql = "SELECT * FROM patient_registrasi_lab WHERE 1=2";
    $rs = $base->dbquery($sql);
    $tm = $rs->UserTimeStamp($tm);
    if ($tm == '') $tm = date('Y-m-d H:i',time());

    $record = array();
    $record['tgl_registrasi_lab'] = $tm;
    $record['ptiid'] = $this->get_var('ptiid');
    $record['regpid'] = $this->get_var('regpid');
    $record['doctor_id'] = $this->get_var('doctor_id');
    $record['diagnosa'] = $this->get_var('diagnosa');
    $record['create_id'] = $_SESSION['userdata']->pid;
    $record['modify_id'] = $_SESSION['userdata']->pid;

    $sql = $base->db->getInsertSQL($rs,$record);

    $base->kcfg['soft_error'] = TRUE;
    $base->dbquery($sql);
    $base->kcfg['soft_error'] = FALSE;

    if ($rs == false)
    {
      $this->errmsg = $base->getLang('Kesalahan Insert.');
    }
    return $this->sub_list_registrasi_lab($base);
  }/*}}}*/

  //=======================static================
  function Get_Jumlah_Antri_Rehab($base)/*{{{*/
  {
    $sql ="SELECT COUNT(a.jmid) 
           FROM jangmed_order a,regpatient b
           WHERE 
            a.did=(SELECT c.did FROM department c WHERE c.dept_code='rehab') AND 
            a.regpid=b.regpid AND b.is_discharged='f' AND
            a.tgl_order > (date (NOW())-interval '1 days') AND
            a.tgl_order < (date(NOW())+interval '24 hours')";
    return $base->dbGetOne($sql);
  }/*}}}*/

	function sub_value_param($base) /*{{{*/
	{
		$this->sub_admit_lab($base);
	}/*}}}*/

}
?>
