<?php
/**
  * @author Rio Riyanto <rio@terakorp.com> 
  * last: Mon Apr 19 12:22:08 WIT 2004 //
*/
loadclass('dateparse');
class registrasi_hemo extends Patient
{
  var $modname = 'Registrasi Hemodialisa';
	
  function registrasi_hemo(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Registrasi_Hemodialisa: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("registrasi_hemodialisa: no submenu '$submenu' function");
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
    else return $this->sub_admit_hemo($base);
  }/*}}}*/

  function sub_admit_hemo($base)/*{{{*/
  {
	  //$base->db->debug = true;

		$pid = $this->get_var('pid');
    if ($pid == '')
    {
      $this->tpl = $base->getMessagePage('Harap memilih pasien.');
      return;
    }
    $pid = @intval($pid);

    // cek blackist
    if($this->_is_blackist($base, $pid) == 't') die('<script language="javascript">alert(\'Status pasien dalam daftar hitam! (blacklist) \'); window.top.location.replace(\''.$base->kcfg['url'].'index5.php#m/patient/patient_profile/?pid='.$pid.'\');</script>');

	$set_mode = $base->dbgetone("select data from configs_rs where confname = 'pendaftaran_dan_tpa'");

	if($set_mode == 't'){
		$tpl = $base->_get_tpl('patient_form_admit_hemo.html');
	}else{
		$tpl = $base->_get_tpl('patient_form_admit_hemo_ori.html');
	}
		$tpl->defineDynamicBlock('param');
		$tpl->defineDynamicBlock('row');
		$tpl->assign('TIPE',$this->get_var('tipe'));
    $tpl->assign('ERR_MSG','');


    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }
    //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$pid,'f',$this->get_var('is_perj')), 'template');
    //medis menu
    $tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');

	//modif icep 15-3-12
	if($this->get_var('rujukan') == 1){
		$tpl->assign(array(
			'VRUJUK_DALAM' =>'checked="checked"',
			'VRUJUK_LUAR' =>"",
			'VRUJUK_BPJS' =>"",
			'VRUJUK_SENDIRI' =>""
		));
	}elseif($this->get_var('rujukan') == 2){
		$tpl->assign(array(
			'VRUJUK_DALAM' =>"",
			'VRUJUK_LUAR' =>'checked="checked"',
			'VRUJUK_BPJS' =>"",
			'VRUJUK_SENDIRI' =>""
		));
    }elseif($this->get_var('rujukan') == 3){
		$tpl->assign(array(
			'VRUJUK_LUAR' =>"",
			'VRUJUK_DALAM' =>"",
			'VRUJUK_BPJS' =>"",
			'VRUJUK_SENDIRI' =>'checked="checked"',
		));
		//cek icep
    }elseif($this->get_var('rujukan') == 4){
        $tpl->assign(array(
			'VRUJUK_LUAR' =>"CHECKED",
			'VRUJUK_DALAM' =>"",
			'VRUJUK_SENDIRI' =>"",
			'VRUJUK_BPJS' =>"CHECKED"
		));
	}else{
		$tpl->assign(array(
			'VRUJUK_LUAR' =>"",
			'VRUJUK_DALAM' =>"",
			'VRUJUK_SENDIRI' =>"",
			'VRUJUK_BPJS' =>"",
		));
	}
    //cek icep

		$doc_id = $this->get_var('doc_id');
		$sql="select nama,pid from list_dokter";
		$rs  =$base->dbQuery($sql);
		$doc  = $rs->getMenu2('doc_id','$doc_id',true,false,0,'');
		$tpl->assign('DOC',$doc);

		$sql = "SELECT * FROM person WHERE pid='$pid'";
    $rs = $base->dbquery($sql);

    $d = new DateParse();

    $this->_fill_static_patient_admit($base,$tpl);
    $this->_fill_dynamic_patient_admit($base,$pid,$rs,$d,$tpl);
    $this->_fill_static_registrasi_hemo($base,$tpl);


	// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
	$ifirm_id = $this->get_var('ifirm_id');
	if (!empty($ifirm_id)) $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id = {$ifirm_id}");
	if ($fgid == 3) $addsql = " AND LOWER(c.tdkname) LIKE '%inhealth%'";
	else $addsql = " AND LOWER(c.tdkname) NOT LIKE '%inhealth%'";

	$sql_cb = "SELECT tdkname, c.ptiid
			   FROM department a, poly_tdk_sub b, poly_tdk_list c, poly_tdk_list_sub d
			   WHERE a.did = b.did
			   		 AND c.ptiid = d.ptiid
			   		 AND b.ptsid = d.ptsid
					 AND lower(a.dept_code) like '%hemodialisa%'
					 AND c.is_del <> 't' {$addsql}
			   ORDER BY c.tdkname";
	$rs_cb = $base->dbquery($sql_cb);
	$cmbaddpaket = $rs_cb->getmenu2('ptiid',$ptiid,true,false,0,'id="ptiid" onchange="getTarif(this);"');

	// START - paket yang masih aktif
	$sql =    "SELECT b.tdkname, a.paket_parent_ptid as ptid
					 , count(case when a.paket_parent_ptid = d.ptid THEN
					 			NULL
							else
								d.ptid
							end) as jml
			   FROM hemodialisa_tindakan_list a, poly_tdk_list b, regpatient c, hemodialisa_tindakan_list d
			   WHERE a.regpid = c.regpid
			   		 AND a.ptiid = b.ptiid
					 AND c.pid = ".$pid."
					 AND a.ptid = d.paket_parent_ptid
					 AND a.is_paket_closed IS NOT TRUE
			   GROUP BY b.tdkname, a.paket_parent_ptid
			   HAVING count(case when a.paket_parent_ptid = d.ptid THEN
					 			NULL
							else
								d.ptid
							end) < max(a.jml_tdk_paket)";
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
	if(!$dochemo_id){
		$dochemo_id = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_doc_hem' ");
	}
	$sql_cb = "SELECT nama, pid as dochemo_id
			   FROM list_dokter a, doctor_dept b, department c
			   WHERE a.empid = b.empid
			   		 AND b.did = c.did
					 AND c.dept_code = 'hemodialisa'
					 AND a.is_dead = 'f'
    				 AND a.is_discharged = 'f'
			   ORDER BY a.nama";
	$rs_cb = $base->dbquery($sql_cb);
	$cmbdokter = $rs_cb->getmenu2('dochemo_id',$dochemo_id,false,false,0,'class="textbox"');
	$tpl->Assign('VTGLSEP',$this->get_var('tgl_sep'));

	$last_hemo = $base->dbGetOne("SELECT MAX(hemodialisa_ke)+1 FROM hemodialisa_tindakan_list WHERE regpid IN (SELECT regpid FROM regpatient WHERE pid = $pid) ");
	if(!$last_hemo)$last_hemo = 1;
	$tpl->assign(array(
		'DOK'			=> $base->getLang('Dokter'),
		'HEMO KE'			=> $base->getLang('Hemodialisa ke'),
		'VDOK'			=> $cmbdokter,
		'ADDPAKETHEMO'	=> $base->getLang('Daftar Tindakan Hemodialisa'),
		'VADDPAKETHEMO'	=> $cmbaddpaket,
		'Jumlah'		=> $base->getLang('Jumlah'),
		'paketket'		=> $base->getLang('( * <strong>isi jumlah tindakan jika termasuk tindakan paket, JANGAN DIISI JIKA BUKAN PAKET</strong>)'),
		'DAFTARPAKET'	=> $base->getLang('Daftar Paket Yang Masih Aktif'),
		'PAKETHEMO'		=> $base->getLang('Lanjut Paket Hemodialisa'),
		'NAMAPAKET'		=> $base->getLang('Nama Paket'),
		'AKSI'			=> $base->getLang('Fungsi'),
		'VPAKETHEMO'	=> $cmbpaket,
		
		// B : coding icep 15-3-12
     'VDISPH_NR'   => ($pid==0)?'':'none',
     'VMOBILE_NR'  => $this->get_var('mobile_nr'),
     'VPH_CODE'    => $this->get_var('ph_code'),
     'VPH_NR'      => $this->get_var('ph_nr'),
		 'last_hemo' => $last_hemo,
     'VKELURAHAN'      => $this->get_var('kelurahan'),
     'VKECAMATAN'      => $this->get_var('kecamatan'),
     'VKABUPATEN'      => $this->get_var('kabupaten'),
     'VPROVINSI'       => $this->get_var('province',strtoupper($base->dbgetone("SELECT data FROM configs WHERE confname='provinsi'"))),
     'VADDR_ZIP'       => $this->get_var('addr_zip'),

     'conf_lab'		=> $auto_confirm_lab,
	'VKAB'         => $this->get_var('kabupaten'),//add icep
     'VDISPKOTA'    => ($pid==0)?'':'none',//add icep
     // E : coding icep 15-3-12
	));

    $tgls = "<select name=\"d\" disabled=\"\">\r\n" .
              dateparse::get_combo_option_date(date("d")) .
            "</select>\r\n";
    $tgls .= "<select name=\"m\" disabled=\"\">\r\n" .
              dateparse::get_combo_option_month(date("m")) .
            "</select>\r\n";
    $tgls .= "<select name=\"y\" disabled=\"\">\r\n" .
              dateparse::get_combo_option_year(date("y"),date('Y'),date('Y')+1) .
            "</select>\r\n";
    $tpl->Assign('VTGLREG',$tgls);
	$tpl->assign(array(
		'Dalam RS'=>$base->getLang('Dalam RS'),
		'Luar RS'=>$base->getLang('luar RS'),
		'No. Panggil'=>$base->getLang('No. Panggil'),
		));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_admit_hemo_17nov2020($base)/*{{{*/
  {
	  //$base->db->debug = true;
	  
		$pid = $this->get_var('pid');		
    if ($pid == '')
    {
      $this->tpl = $base->getMessagePage('Harap memilih pasien.');
      return;
    }
    $pid = @intval($pid);

    // cek blackist
    if($this->_is_blackist($base, $pid) == 't') die('<script language="javascript">alert(\'Status pasien dalam daftar hitam! (blacklist) \'); window.top.location.replace(\''.$base->kcfg['url'].'index5.php#m/patient/patient_profile/?pid='.$pid.'\');</script>');

    $tpl = $base->_get_tpl('patient_form_admit_hemo.html');
		$tpl->defineDynamicBlock('param');
		$tpl->defineDynamicBlock('row');
		$tpl->assign('TIPE',$this->get_var('tipe'));
    $tpl->assign('ERR_MSG','');
		

    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }
    //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$pid,'f',$this->get_var('is_perj')), 'template');
    //medis menu
    $tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');
		 		
	//modif icep 15-3-12
	if($this->get_var('rujukan') == 1){
		$tpl->assign(array(
			'VRUJUK_DALAM' =>'checked="checked"',
			'VRUJUK_LUAR' =>"",
			'VRUJUK_BPJS' =>"",
			'VRUJUK_SENDIRI' =>""
		));
	}elseif($this->get_var('rujukan') == 2){
		$tpl->assign(array(
			'VRUJUK_DALAM' =>"",
			'VRUJUK_LUAR' =>'checked="checked"',
			'VRUJUK_BPJS' =>"",
			'VRUJUK_SENDIRI' =>""
		));
    }elseif($this->get_var('rujukan') == 3){
		$tpl->assign(array(
			'VRUJUK_LUAR' =>"",
			'VRUJUK_DALAM' =>"",
			'VRUJUK_BPJS' =>"",
			'VRUJUK_SENDIRI' =>'checked="checked"',
		));
		//cek icep
    }elseif($this->get_var('rujukan') == 4){
        $tpl->assign(array(
			'VRUJUK_LUAR' =>"CHECKED",
			'VRUJUK_DALAM' =>"",
			'VRUJUK_SENDIRI' =>"",
			'VRUJUK_BPJS' =>"CHECKED"
		));  
	}else{
		$tpl->assign(array(
			'VRUJUK_LUAR' =>"",
			'VRUJUK_DALAM' =>"",
			'VRUJUK_SENDIRI' =>"",
			'VRUJUK_BPJS' =>"",
		));
	}
    //cek icep
		
		$doc_id = $this->get_var('doc_id');
		$sql="select nama,pid from list_dokter";
		$rs  =$base->dbQuery($sql);
		$doc  = $rs->getMenu2('doc_id','$doc_id',true,false,0,'');
		$tpl->assign('DOC',$doc);

		$sql = "SELECT * FROM person WHERE pid='$pid'";
    $rs = $base->dbquery($sql);

    $d = new DateParse();

    $this->_fill_static_patient_admit($base,$tpl);
    $this->_fill_dynamic_patient_admit($base,$pid,$rs,$d,$tpl);
    $this->_fill_static_registrasi_hemo($base,$tpl);
	
	$sql_cb = "SELECT tdkname, c.ptiid 
			   FROM department a, poly_tdk_sub b, poly_tdk_list c, poly_tdk_list_sub d
			   WHERE a.did = b.did 
			   		 AND c.ptiid = d.ptiid
			   		 AND b.ptsid = d.ptsid 
					 AND lower(a.dept_code) like '%hemodialisa%'
					 AND c.is_del <> 't'
			   ORDER BY c.tdkname";
	$rs_cb = $base->dbquery($sql_cb);				
	$cmbaddpaket = $rs_cb->getmenu2('ptiid',$ptiid,true,false,0,'id="ptiid" onchange="getTarif(this);"');		
	
	// START - paket yang masih aktif
	$sql =    "SELECT b.tdkname, a.paket_parent_ptid as ptid
					 , count(case when a.paket_parent_ptid = d.ptid THEN
					 			NULL
							else
								d.ptid
							end) as jml
			   FROM hemodialisa_tindakan_list a, poly_tdk_list b, regpatient c, hemodialisa_tindakan_list d
			   WHERE a.regpid = c.regpid
			   		 AND a.ptiid = b.ptiid 
					 AND c.pid = ".$pid."
					 AND a.ptid = d.paket_parent_ptid
					 AND a.is_paket_closed IS NOT TRUE
			   GROUP BY b.tdkname, a.paket_parent_ptid
			   HAVING count(case when a.paket_parent_ptid = d.ptid THEN
					 			NULL
							else
								d.ptid
							end) < max(a.jml_tdk_paket)";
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
					 AND c.dept_code = 'hemodialisa'
					 AND a.is_dead = 'f'
    				 AND a.is_discharged = 'f'
			   ORDER BY a.nama";
	$rs_cb = $base->dbquery($sql_cb);				
	$cmbdokter = $rs_cb->getmenu2('dochemo_id',$dochemo_id,false,false,0,'class="textbox"');	
	$tpl->Assign('VTGLSEP',$this->get_var('tgl_sep'));
	$tpl->assign(array(		
		'DOK'			=> $base->getLang('Dokter'),
		'HEMO KE'			=> $base->getLang('Hemodialisa ke'),
		'VDOK'			=> $cmbdokter,
		'ADDPAKETHEMO'	=> $base->getLang('Daftar Tindakan Hemodialisa'),
		'VADDPAKETHEMO'	=> $cmbaddpaket,
		'Jumlah'		=> $base->getLang('Jumlah'),
		'paketket'		=> $base->getLang('( * <strong>isi jumlah tindakan jika termasuk tindakan paket, JANGAN DIISI JIKA BUKAN PAKET</strong>)'),
		'DAFTARPAKET'	=> $base->getLang('Daftar Paket Yang Masih Aktif'),
		'PAKETHEMO'		=> $base->getLang('Lanjut Paket Hemodialisa'),
		'NAMAPAKET'		=> $base->getLang('Nama Paket'),
		'AKSI'			=> $base->getLang('Fungsi'),
		'VPAKETHEMO'	=> $cmbpaket,
	));	

    $tgls = "<select name=\"d\" disabled=\"\">\r\n" .
              dateparse::get_combo_option_date(date("d")) .
            "</select>\r\n";
    $tgls .= "<select name=\"m\" disabled=\"\">\r\n" .
              dateparse::get_combo_option_month(date("m")) .
            "</select>\r\n";
    $tgls .= "<select name=\"y\" disabled=\"\">\r\n" .
              dateparse::get_combo_option_year(date("y"),date('Y'),date('Y')+1) .
            "</select>\r\n";
    $tpl->Assign('VTGLREG',$tgls);
	$tpl->assign(array(
		'Dalam RS'=>$base->getLang('Dalam RS'),
		'Luar RS'=>$base->getLang('luar RS'),
		'No. Panggil'=>$base->getLang('No. Panggil'),
		));
    $this->tpl = $tpl;
  }/*}}}*/

  //add by zuly
	function sub_cek_tarif_hemo($base)
   {
		$ptiid     = $this->get_var('ptiid');
		
        $tarif_ptiid = $base->dbGetOne("SELECT A.tarif_tdk::integer FROM poly_tdk_tarif A WHERE A.hcid=0 
						  AND A.ptiid='$ptiid' 
						  AND A.ttid='1' 
						  AND A.fgid='1'");
        die(json_encode($tarif_ptiid));
   }
	
	function sub_act_admit_hemo($base)/*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$base->kcfg['soft_error'] = false;

		$base->db->beginTrans();
		
		// cek penjamin
//		$this->_check_status_penjamin($base, $this->P['ifirm_id'], $this->P['pid']);
		
		//print_r($this->P);die();
		//die('stop');
		$is_perj = $this->get_var('is_perj');
		$pid = $this->get_var('pid');
		#$base->db->debug = true;
		$format_date = mktime(0,0,0,$this->get_var('m',date('m')),$this->get_var('d',date('m')),$this->get_var('y',date('Y')));
		$date = date('Y-m-d',$format_date);
		$date_now = date('Y-m-d');
		// cek input tanggal 
		if ($date < $date_now && $this->get_var('d') !=''){ 
      $this->page_msg = ("<script language=javascript>alert(\"Tanggal tidak boleh sebelum hari ini..\");window.location.replace(\"?mod=patient_admit_hemo&pid=".$pid."&".MYSID."\");</script>");
      $this->sub_admit_hemo($base);
      return;
    }

      $cek = $this->check_is_admitted($base,$pid);
      if ($cek  != '')
      {
        $this->tpl = $cek;
        return;
      }
	  
		$dochemo_id = $this->P['dochemo_id'];
		//echo 'doc:'.$dochemo_id;
		//die('stop'.$date);

		$tpa_id = $this->get_var('tpa_id', '', 'txt');
		$firm_tpa = $this->get_var('firm_tpa', '', 'txt');
		$coorporate = $this->get_var('coorporate', '', 'txt');

		$is_config_tpa = $base->dbGetone("select data from configs_rs a where a.confname = 'pendaftaran_dan_tpa'");
		
		$rujukan = $this->get_var('rujukan');
		if($rujukan == '1')//dr dari dalam
		{
			$ref_dr = "Dokter RS";
			$ref_name = "";
			$ref_ind_per = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = $this->get_var('doc_id');
			$ref_spesialis = "";
		}elseif($rujukan == '2'){  //dr dari luar
			$ref_dr = "Dari Luar";
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
			// nama_luar_alm adalah field Nama Institusi yang sebenarnya dipakai di template (bukan nama_luar,
			// yang merupakan field lain milik section Faskes BPJS - beda konteks)
			$ref_name = $this->get_var('nama_luar_alm');
			$ref_addr = $this->get_var('alm_luar');
			// rdid yang disimpan harus leaf (Sub Asal Rujukan kalau ada), bukan Asal Rujukan mentah -
			// sesuai aturan parent (FASKES/KOMUNITAS) tidak boleh punya data perujuk langsung
			$sub_tipe_luar = $this->get_var('sub_tipe_luar', '', 'int');
			$rdid = $sub_tipe_luar ? $sub_tipe_luar : $this->get_var('id_luar', '', 'int');
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
			// FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
			// individu_perujuk diisi otomatis dari teks Nama Perujuk yang dipilih di dropdown mapping (plnprid), bukan freetext manual lagi
			$ref_ind_per = $this->get_var('individu_perujuk');
			// FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
			$ref_int_dr = "";
			$ref_spesialis = $this->get_var('specialist_id');
		}elseif($rujukan == '3'){	//keinginan sendiri
			$ref_dr = "Keinginan Sendiri";
			$ref_name = "";
			$ref_ind_per = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = "";
			$ref_spesialis = "";
        }elseif($rujukan == '4'){   //keinginan sendiri
            $ref_dr = "Faskes BPJS";
            $ref_name = "";
            $ref_ind_per = "";
            $ref_addr = "";
            $rdid = NULL;
            $ref_int_dr = "";
			$ref_spesialis = "";
        }
		//$reg_pro = $this->get_var('pros_msk');
		$doc_id = $this->get_var('doc_id');
		#$reg_date = $this->get_var('y').'-'.$this->get_var('m').'-'.$this->get_var('d').' '.date("H:i:s");
		$reg_date = 'NOW()';
		$ref_notes = $this->get_var('catatan');
		//$pay = $this->get_var('pay');
		$no_urut = $this->get_var('nomer_urut');
		$create_id = $_SESSION['userdata']->pid;
		//ambil did dari tabel departement
			$sql = "SELECT did FROM department WHERE dept_code='hemodialisa'";
			$rs = $base->dbquery($sql);
			$curr_dept = $rs->fields['did'];
		
		if(!empty($this->P['ifirm_id']))
			$fgid = $base->dbgetone("SELECT fgid FROM insurance_firm WHERE ifirm_id = ".$this->P['ifirm_id']);
		else
			$fgid = 1;

		$jmltdkpaket = $this->get_var('jmltdkpaket','');
				
		//insert into regpatient
		$record_reg = array();
		$record_reg['pid'] = $pid;
		// autosave perujuk (luar rs)
        if($this->P['ifirm_id']!=''){
		$record_reg['no_sep']= $this->get_var('no_sjp');
		$record_reg['tgl_sep']= $this->get_var('tgl_sep');
        }
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
		// autosave perujuk (luar rs) - DINONAKTIFKAN, sama seperti di act_admit_jalan/registrasi_radiologi/registrasi_laboratory/registrasi_rehab/mcu.
		// Institusi (perujuk_luar) sekarang hanya boleh dibuat lewat masterdata, tidak lagi auto-create di sini.
		/*
		if($rujukan==2 && $this->get_var('plid')=="")
		{
			$sql_cek_perujuk = "select * from perujuk_luar where telp='{$this->get_var('telp_luar')}'";
			$rs_cek_perujuk = $base->dbQuery($sql_cek_perujuk);

			if($rs_cek_perujuk->EOF)
			{
				$plid = $base->dbGetOne("select nextval('perujuk_luar_plid_seq')");
				$_POST['plid'] = $plid;

				if ($is_config_tpa == 't') {
					$sql_rujuk = "insert into perujuk_luar(plid,nama,individu_perujuk,telp,alamat,tipe_perujuk,specialist_id,create_id,modify_id)
                            values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('individu_perujuk')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$this->get_var('specialist_id')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
				} else {
					$sql_rujuk = "insert into perujuk_luar(plid,nama,individu_perujuk,telp,alamat,tipe_perujuk,create_id,modify_id)
							values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('individu_perujuk')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
				}

				$ok = $base->dbQuery($sql_rujuk);
			}
			else {
				$plid = $rs_cek_perujuk->fields['plid'];
				$ref_name = $rs_cek_perujuk->fields['nama'];
				$ref_ind_per = $rs_cek_perujuk->fields['individu_perujuk'];
				$ref_addr = $rs_cek_perujuk->fields['alamat'];
				if ($is_config_tpa == 't') {
					$ref_spesialis = $rs_cek_perujuk->fields['specialist_id'];
				}
			}
		}
		*/
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END

        if($rujukan==4){
			$kode_provider    = $this->get_var('kode_provider');
			$nama_provider    = $this->get_var('nama_provider');
			$alamat_provider  = $this->get_var('alamat_provider');
			$record_reg['kode_provider'] = $kode_provider;
			$record_reg['nama_provider'] = $nama_provider;
			$record_reg['alamat_provider'] = $alamat_provider;
        }


		$record_reg['id_perujuk_luar'] = $this->get_var('plid', ($plid ? $plid : 'null'));
		$record_reg['is_perjanjian'] = ($is_perj!='')?$is_perj:'f';
		$record_reg['current_dept_nr'] = $curr_dept;
		$record_reg['reg_date'] = $reg_date;
		$record_reg['referrer_notes'] = $ref_notes;
		$record_reg['referrer_dr'] = $ref_dr;
		$record_reg['referrer_name'] = $ref_name;
		$record_reg['referrer_individu_perujuk'] = $ref_ind_per;
		$record_reg['referrer_address'] = $ref_addr;
		$record_reg['rdid'] = $rdid;
		$record_reg['referrer_internal_dr'] = $ref_int_dr;
		$record_reg['modify_id'] = $create_id;
		$record_reg['create_id'] = $create_id;
		$record_reg['create_time'] = 'now()';
		$record_reg['modify_time'] = 'now()';
		$record_reg['ifirm_id'] 		= (!empty($this->P['ifirm_id'])) ? (int) $this->P['ifirm_id'] : 'null';
		$record_reg['fgid'] 			= $fgid ;
		$record_reg['firm_member'] 		= $this->get_var('firm_member');
		$record_reg['bagian'] 			= $this->get_var('bagian');
		$record_reg['subgroup'] 		= $this->get_var('subgroup');
		$record_reg['nopeg'] 			= $this->get_var('nopeg');
		$record_reg['nama_pegawai'] 	= $this->get_var('nama_pegawai');
		$record_reg['hub_pegawai'] 		= $this->get_var('hub_pegawai');
		$record_reg['doctor_id'] 		= $dochemo_id;
		$record_reg['kartu_pasien'] = ($this->get_var('kartu_pasien')=='t')? $this->get_var('kartu_pasien'): 'f'; // add icep 100413	
		$record_reg['package_qty'] 		= $jmltdkpaket;
		$record_reg['is_prioritas'] 		= $this->get_var('is_prioritas', 'f');
		
		// START - paket yang masih aktif
		$sqlHemo =    "SELECT count(case when a.paket_parent_ptid = d.ptid THEN NULL else d.ptid end) as jml
					 FROM hemodialisa_tindakan_list a, poly_tdk_list b, regpatient c, hemodialisa_tindakan_list d
					 WHERE a.regpid = c.regpid
							 AND a.ptiid = b.ptiid 
						 AND c.pid = ".$pid."
						 AND a.ptid = d.paket_parent_ptid
						 AND a.is_paket_closed IS NOT TRUE
					 GROUP BY b.tdkname, a.paket_parent_ptid
					 HAVING count(case when a.paket_parent_ptid = d.ptid THEN NULL else d.ptid end) < max(a.jml_tdk_paket)";
		$rsHemo = $base->dbQuery($sqlHemo);					 
		$record_reg['is_package_fisio'] 		= ($jmltdkpaket > 0 || !$rsHemo->EOF) ? 't' : 'f';
		$record_reg['no_sep']= $this->get_var('no_sjp');
		$record_reg['tgl_sep']= ($this->get_var('no_sjp') != '' ) ? $this->get_var('tgl_sep').' '.date('H:i:s') : '' ;
		$record_reg['surat_rujukan'] = $this->get_var('surat_rujuk','f');
	
		// promo
		$record_reg['plid'] = ($this->get_var('promo_plid') > 0) ? $this->get_var('promo_plid') : NULL;
		$record_reg['pmid'] = ($this->get_var('pmid') > 0) ? $this->get_var('pmid') : NULL;
		// END - PROMO
		//
		# start insert identitas pasien otc - 11 november 2020
		$record_reg['nama_bebas'] 		= $this->get_var('nama_bebas');
		$record_reg['alamat_bebas'] 	= $this->get_var('alamat_bebas');
		$record_reg['sex_bebas'] 		= $this->get_var('sex_bebas');
		if(@intval($pid)==0){
			$record_reg['lahir_bebas'] 		=  (@intval($pid)==0) ? "'".$this->get_var('lahir_bebas')."'" : "NULL";
		        $record_reg['mobile_nr_bebas'] 	= (@intval($pid)==0)? $this->get_var('mobile_nr_bebas') : 'NULL';
			$record_reg['ph_code_bebas'] 	= (@intval($pid)==0)? $this->get_var('ph_code_bebas') : 'NULL';
			$record_reg['ph_nr_bebas'] 		= (@intval($pid)==0)? $this->get_var('ph_nr_bebas') : 'NULL';
		}
		$record_reg['kelurahan_bebas'] 	= $this->get_var('kelurahan');
		$record_reg['kecamatan_bebas'] 	= $this->get_var('kecamatan');
		$record_reg['kabupaten_bebas'] 	= $this->get_var('kabupaten');
		$record_reg['provinsi_bebas'] 	= $this->get_var('province');
		$record_reg['addr_zip_bebas'] 	= $this->get_var('addr_zip');

		$record_reg['firm_txt'] 		= $this->get_var('firm_txt');

		$record_reg['tpa_id']			= $tpa_id;

		// S: Asuransi TPA
		$firm_tpa_raw = $this->get_var('firm_tpa', '', 'txt');

		if (strpos($firm_tpa_raw, 'IF_') === 0) {
			$record_reg['firm_tpa']        = intval(substr($firm_tpa_raw, 3));
			$record_reg['firm_tpa_source'] = 'insurance_firm';
		} elseif (strpos($firm_tpa_raw, 'MA_') === 0) {
			$record_reg['firm_tpa']        = intval(substr($firm_tpa_raw, 3));
			$record_reg['firm_tpa_source'] = 'master_asuransi';
		} else {
			$record_reg['firm_tpa']        = '';
			$record_reg['firm_tpa_source'] = '';
		}
		// E: Asuransi TPA

		$record_reg['coorperate_id'] =$coorporate;
		
		# end insert identitas pasien otc - 11 november 2020
		
		$sql = "select * from regpatient where regpid = -1";
		$rs = $base->dbquery($sql);
		$sql_reg = $base->db->getInsertSql($rs,$record_reg);

		$add_reg = $base->dbquery($sql_reg);
		$base->db->Query("SELECT * FROM hemodialisa_tindakan_list FOR UPDATE");
		
		//die('stop'.$sql);
		if($add_reg)
		{
			//ambil regpid yg baru diinput
			$sql = "select currval('regpatient_regpid_seq')";
			$newregpid = $base->dbGetOne($sql);

			$periode_date = $this->_get_tanggal_periode_tarif($base,$newregpid,$reg_date);
			
			$record2['regpid']		= $newregpid;
			$record2['did']				= $curr_dept;
			$record2['diagnosa']	= $ref_notes;
			$record2['modify_id'] = $create_id;
			$record2['create_id'] = $create_id;
			$record2['tgl_order'] = $reg_date;
			$record2['tester_id'] = $dochemo_id;
			$record2['status']		= 'f';

			$sql = "select * from jangmed_order where jmid = -1";
			$rs = $base->dbquery($sql);
			$sql_loc = $base->db->getInsertSql($rs,$record2);
			$rs_loc = $base->dbquery($sql_loc);
						
			// cek tindakan hemodialisa, kalo ada masukkan ke order hemodialisa
			$ptiid = $this->get_var('ptiid',''); //id dari tindakaannya (note: ptiid beda dengan ptid)
			$jmltdkpaket = $this->get_var('jmltdkpaket','');
			if($rs_loc && $ptiid != '')
			{				
				$sql = "select currval('jangmed_order_jmid_seq')";
				$newjmid = $base->dbGetOne($sql);
				
				$rec3['jmid']= $newjmid;
				$rec3['regpid']= $newregpid;
				$rec3['ptiid'] = $ptiid;								
				$rec3['doctor_id'] = $dochemo_id;
				$rec3['diagnosa'] = $this->get_var('diagnosa');
				$rec3['create_id'] = $_SESSION['userdata']->pid;
				$rec3['modify_id'] = $_SESSION['userdata']->pid;
				$rec3['is_tub'] = 'n';
				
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

				$hcid = $base->dbGetOne("SELECT get_effective_hcid(0, $newregpid)");

				$sql_cek_="SELECT A.pttid 
							FROM poly_tdk_tarif A 
							WHERE A.hcid = $hcid
								  AND A.ptiid='$ptiid' 
								  AND A.ttid='$ttid_2' 
								  AND A.fgid='$fgid'
								  AND periode_start <= '".$periode_date."' 
								  AND is_active ='t' 
								  AND tarif_tdk > 0 
							ORDER BY periode_start DESC 
							LIMIT 1";
				$pttid_new=$base->dbGetOne($sql_cek_);
				
				if($pttid_new =='') // kalo ngga ada tarif, cek group tarif umum
				{
					$sql_cek_="SELECT A.pttid 
								FROM poly_tdk_tarif A 
								WHERE A.hcid = $hcid
									  AND A.ptiid='$ptiid' 
									  AND A.ttid='$ttid_2' 
									  AND A.fgid= 1
									  AND periode_start <= '".$periode_date."' 
									  AND is_active ='t' 
									  AND tarif_tdk > 0 
								ORDER BY periode_start DESC 
								LIMIT 1";
					$pttid_new=$base->dbGetOne($sql_cek_);
				}
				
				if($pttid_new =='') // kalo ngga ada tarif
				{
					die("<script language=javascript>alert(\"Cek tarif !\");window.location.replace(\"?mod=patient_admit_hemo&pid=".$pid."&".MYSID."\");</script>");
				}
				
				$rec3['pttid'] = $pttid_new;
				$rec3['status'] = 'hemodialisa';
				$rec3['hemodialisa_ke'] = ($this->get_var('hemo_ke') == 0 || $this->get_var('hemo_ke') == '') ? 1 : $this->get_var('hemo_ke');

				$is_confirmed = $base->dbGetOne("select data from configs_rs where confname='autoconfirm_hemo'");

				$rs_hemotdk = $base->dbquery("SELECT * FROM hemodialisa_tindakan_list WHERE 1=2");
		
				$ptid = $base->dbgetone("SELECT nextval('hemodialisa_tindakan_list_ptid_seq')");
				$rec3['ptid'] = $ptid;
				
				if($jmltdkpaket > 1)
				{
					$rec3['paket_parent_ptid'] = $ptid;
					$rec3['jml_tdk_paket'] = $jmltdkpaket;
				}
				else
				{
					$rec3['paket_parent_ptid'] = NULL;
					$rec3['jml_tdk_paket'] = NULL;
				}
								
				$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
				$rs_hemo = $base->dbquery($sql);
				
				if(!$rs_hemo)
				{
					$emsg = $base->db->errormsg();
					$base->db->rollBackTrans();
	
					$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_hemo&pid=".$pid."&".MYSID."\");</script>");
				}

				$ifirm_id = $base->dbGetOne("SELECT COALESCE(ifirm_id,0) FROM regpatient WHERE regpid = $newregpid");
				// 
				if($is_confirmed == 't'){ // tidak berlaku untuk aturan config yg ada di control panel
        		//if ( $ifirm_id == 0 ){
					$curr_ptid = $base->dbGetOne("SELECT currval('hemodialisa_tindakan_list_ptid_seq')");

					// tindakan_hemodialisa, sub_medical_treatment_confirm
					LoadClass('modules.person.patient.tindakan_hemodialisa');
        			// $cf = new medical_treatment_confirm($base,$curr_ptid,$newregpid,$pid,$newjmid);
        			$konfirm = new tindakan_hemodialisa($base,'_dummy');
        			$desc_tindakan 	= $base->dbGetOne("select b.tdkname from hemodialisa_tindakan_list a LEFT JOIN poly_tdk_list b ON (a.ptiid=b.ptiid) where a.ptid=".$curr_ptid);
        			$konfirm->Q['billid'] = $curr_ptid;
					$konfirm->Q['regpid'] = $newregpid;
					$konfirm->Q['pid'] = $pid;
					$konfirm->Q['jmid'] = $newjmid;
					$konfirm->Q['is_orderable'] = 'true';
					$konfirm->Q['desc'] = $desc_tindakan;
					$konfirm->Q['from'] = 'registrasi';
					$konfirm->sub_medical_treatment_confirm($base);
				}

			}
			
			// cek kalo lanjutan tindakan hemodialisa, kalo ada masukkan ke order hemodialisa, (JANGAN MASUKKAN SEBAGAI PAKET)
			$ptid = $this->get_var('lanjutpaket','');   // id dari paket header nya (note: ptiid beda dengan ptid)
			if($rs_loc && $ptid != '')
			{
				$rs_paket = $base->dbquery("SELECT * FROM hemodialisa_tindakan_list WHERE ptid = ".$ptid);
				
				$sql = "select currval('jangmed_order_jmid_seq')";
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
				$rec3['status'] = 'hemodialisa';
				$rs_hemotdk = $base->dbquery("SELECT * FROM hemodialisa_tindakan_list WHERE 1=2");
				$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
				$rs_hemo = $base->dbquery($sql);
				
				if(!$rs_hemo)
				{
					$emsg = $base->db->errormsg();
					$base->db->rollBackTrans();
	
					$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_hemo&pid=".$pid."&".MYSID."\");</script>");
				}	
			}
		}
		
			$base->kcfg['soft_error'] = false;			

			$ifirm_bpjs     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");
			$arr_ifirm_bpjs     = explode(",",$ifirm_bpjs);
			if (in_array($this->P['ifirm_id'],$arr_ifirm_bpjs)) {
				//UPDATE VCLAIM 2.0 (03.12.2021)
				// $this-> _add_for_bpjs($base,$this->P['pid'],$newregpid,$this->P['ifirm_id']);
				loadclass('modules.webservice.vclaim');
				$ws_bpjs = new vclaim($base,'_dummy');
				$ws_bpjs->_add_for_bpjs($base,$this->P['pid'], $newregpid, $this->P['ifirm_id']);
			}
			
			if($base->db->debug == true)
			{
				$base->db->rollBackTrans();
				die('DEBUG');
			}

			if($rs)
			{
				$base->db->commitTrans();

				// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
				// catat Asal Rujukan (rdid) - dan Nama Perujuk (plnprid) kalau ada institusinya - ke perujuk_luar_registrasi_ref
				if ($rujukan == 2 && $rdid)
				{
					$plnprid = $this->get_var('plnprid', '', 'int');
					$sudah_ada = $base->dbGetOne("SELECT COUNT(plrrid) FROM perujuk_luar_registrasi_ref WHERE regpid = {$newregpid}");
					if ($sudah_ada < 1)
					{
						$rs_plrr = $base->dbQuery("SELECT * FROM perujuk_luar_registrasi_ref WHERE 1=2");
						$rec_plrr = array();
						// FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
						// field kedua disimpan sbg plid_child (DOKTER/PRIVATE_INSURANCE/FASKES) atau mnpid (tipe lain) -
						// keduanya entitas asli (perujuk_luar.plid / mst_nama_perujuk.mnpid), bukan lagi ID tabel mapping
						$plid_parent = $this->get_var('plid', '', 'int');
						$rdid_code = $this->get_effective_referrer_dept_code($base, $rdid);
						$rec_plrr['plid_parent'] = $plid_parent ? $plid_parent : null;
						if ($rdid_code == 'DOKTER' || $rdid_code == 'PRIVATE_INSURANCE' || $rdid_code == 'FASKES') $rec_plrr['plid_child'] = $plnprid ? $plnprid : null;
						else $rec_plrr['mnpid'] = $plnprid ? $plnprid : null;
						// FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
						$rec_plrr['rdid']    = $rdid;
						$rec_plrr['regpid']  = $newregpid;
						$base->dbQuery($base->db->getInsertSQL($rs_plrr, $rec_plrr));
					}
				}
				// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
				$this->Q['regpid'] = $newregpid;
				LoadClass('modules.person.patient.printpopup');
				$tpr = new PrintPopUp($base,'do_nothing');
				// $tpr->tmp_regpid = $this->Q['regpid'];
				// $tpr->sub_print_tracer($base);

				$checktracer = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'print_tracer_pemakaian'");
				if ($checktracer == 't') {
					$_REQUEST['pid'] = $pid;
					$_REQUEST['regpid'] = $this->Q['regpid'];
					$_REQUEST['send_tracer'] = 't';
					$tpr->sub_print_label_rm($base);
				}
			}	
			else	
			{
				$emsg = $base->db->errormsg();
				$base->db->rollBackTrans();

				$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_hemo&pid=".$pid."&".MYSID."\");</script>");
			}
		#die();
		/*
		die("<script language='javascript'>window.location.replace('?mod=patient_select&pid=$pid&cmd=view_detail&".MYSID."');</script>");
		*/
		/*if($this->get_var('pasien_tipe')=='perusahaan')
		{
			// die("<script language='javascript'>window.location.replace('?mod=autopay_and_auto_print&pid=".$pid."&regpid=".$newregpid."&ifirm_id=".$this->P['ifirm_id']."&".MYSID."');</script>");
			die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&page=registration&pid=".$pid."&regpid=".$newregpid."&".MYSID."');</script>");		
		}*/
		/*
			die("<script language='javascript'>window.location.replace('?mod=kasir_lihat_bill&pid=".$pid."&regpid=".$newregpid."&".MYSID."');</script>");
		*/
			
		$regnum = $base->dbgetone("SELECT no_reg FROM regpatient WHERE regpid={$newregpid}");
  	die('<script language="javascript">
				window.top.location.replace(\'index5.php#m/patient/registration_detail/?pid='.$pid.'&regpid='.$newregpid.'&regnum='.$regnum.'&'.MYSID.'\');
			</script>');
	}/*}}}*/


	function sub_act_admit_hemo_original_11jan2014($base)/*{{{*/
	{
        //$base->db->debug = true;
		//print_r($this->P);die();
		//die('stop');
		$is_perj = $this->get_var('is_perj');
		$pid = $this->get_var('pid');
		#$base->db->debug = true;
		$format_date = mktime(00,00,00,$this->get_var('m'),$this->get_var('d'),$this->get_var('y'));
		$date = date('Y-m-d',$format_date);
		$date_now = date('Y-m-d');
		// cek input tanggal 
		if ($date < $date_now && $this->get_var('d') !=''){ 
      $this->page_msg = ("<script language=javascript>alert(\"Tanggal tidak boleh sebelum hari ini..\");window.location.replace(\"?mod=patient_admit_hemo&pid=".$pid."&".MYSID."\");</script>");
      $this->sub_admit_hemo($base);
      return;
    }

      $cek = $this->check_is_admitted($base,$pid);
      if ($cek  != '')
      {
        $this->tpl = $cek;
        return;
      }
	  
		$dochemo_id = $this->P['dochemo_id'];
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
			$sql = "SELECT did FROM department WHERE dept_code='hemodialisa'";
			$rs = $base->dbquery($sql);
			$curr_dept = $rs->fields['did'];
		
		if(!empty($this->P['ifirm_id']))
			$fgid = $base->dbgetone("SELECT fgid FROM insurance_firm WHERE ifirm_id = ".$this->P['ifirm_id']);
		else
			$fgid = 1;

		$jmltdkpaket = $this->get_var('jmltdkpaket','');
				
		//insert into regpatient
		$record_reg = array();
		$record_reg['pid'] = $pid;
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
		$record_reg['ifirm_id'] 		= (!empty($this->P['ifirm_id'])) ? (int) $this->P['ifirm_id'] : 'null';
		$record_reg['fgid'] 			= $fgid ;
		$record_reg['firm_member'] 		= $this->get_var('firm_member');
		$record_reg['bagian'] 			= $this->get_var('bagian');
		$record_reg['subgroup'] 		= $this->get_var('subgroup');
		$record_reg['nopeg'] 			= $this->get_var('nopeg');
		$record_reg['nama_pegawai'] 	= $this->get_var('nama_pegawai');
		$record_reg['hub_pegawai'] 		= $this->get_var('hub_pegawai');
		$record_reg['doctor_id'] 		= $dochemo_id;
		$record_reg['kartu_pasien'] = ($this->get_var('kartu_pasien')=='t')? $this->get_var('kartu_pasien'): 'f'; // add icep 100413	
		$record_reg['package_qty'] 		= $jmltdkpaket;
		
		// START - paket yang masih aktif
		$sqlHemo =    "SELECT count(case when a.paket_parent_ptid = d.ptid THEN NULL else d.ptid end) as jml
					 FROM hemodialisa_tindakan_list a, poly_tdk_list b, regpatient c, hemodialisa_tindakan_list d
					 WHERE a.regpid = c.regpid
							 AND a.ptiid = b.ptiid 
						 AND c.pid = ".$pid."
						 AND a.ptid = d.paket_parent_ptid
						 AND a.is_paket_closed IS NOT TRUE
					 GROUP BY b.tdkname, a.paket_parent_ptid
					 HAVING count(case when a.paket_parent_ptid = d.ptid THEN NULL else d.ptid end) < max(a.jml_tdk_paket)";
		$rsHemo = $base->dbQuery($sqlHemo);					 
		$record_reg['is_package_fisio'] 		= ($jmltdkpaket > 0 || !$rsHemo->EOF) ? 't' : 'f';
	
		$sql = "select * from regpatient where regpid = -1";
		$rs = $base->dbquery($sql);
		$sql_reg = $base->db->getInsertSql($rs,$record_reg);


		$base->kcfg['soft_error'] = false;

		$base->db->beginTrans();
		$add_reg = $base->dbquery($sql_reg);
		$base->db->Query("SELECT * FROM hemodialisa_tindakan_list FOR UPDATE");
		
		//die('stop'.$sql);
		if($add_reg)
		{
			//ambil regpid yg baru diinput
			$sql = "select currval('regpatient_regpid_seq')";
			$newregpid = $base->dbGetOne($sql);

			$record2['regpid']		= $newregpid;
			$record2['did']				= $curr_dept;
			$record2['diagnosa']	= $ref_notes;
			$record2['modify_id'] = $create_id;
			$record2['create_id'] = $create_id;
			$record2['tgl_order'] = $reg_date;
			$record2['tester_id'] = $dochemo_id;
			$record2['status']		= 'f';

			$sql = "select * from jangmed_order where jmid = -1";
			$rs = $base->dbquery($sql);
			$sql_loc = $base->db->getInsertSql($rs,$record2);
			$rs_loc = $base->dbquery($sql_loc);
						
			// cek tindakan hemodialisa, kalo ada masukkan ke order hemodialisa
			$ptiid = $this->get_var('ptiid',''); //id dari tindakaannya (note: ptiid beda dengan ptid)
			$jmltdkpaket = $this->get_var('jmltdkpaket','');
			if($rs_loc && $ptiid != '')
			{				
				$sql = "select currval('jangmed_order_jmid_seq')";
				$newjmid = $base->dbGetOne($sql);
				
				$rec3['jmid']= $newjmid;
				$rec3['regpid']= $newregpid;
				$rec3['ptiid'] = $ptiid;								
				$rec3['doctor_id'] = $dochemo_id;
				$rec3['diagnosa'] = $this->get_var('diagnosa');
				$rec3['create_id'] = $_SESSION['userdata']->pid;
				$rec3['modify_id'] = $_SESSION['userdata']->pid;
				$rec3['is_tub'] = 'n';
				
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
				//Pindah Ke pengisian Form By Zuly
				/*
				if($pttid_new =='') // kalo ngga ada tarif
				{
					die("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_hemo&pid=".$pid."&".MYSID."\");</script>");
				}*/
				$rec3['pttid'] = $pttid_new;
				$rec3['status'] = 'hemodialisa';
				
				$rs_hemotdk = $base->dbquery("SELECT * FROM hemodialisa_tindakan_list WHERE 1=2");
				if($jmltdkpaket > 0){
					//$inc = 1;
					//while($inc<=$jmltdkpaket){
						$ptid = $base->dbgetone("SELECT nextval('hemodialisa_tindakan_list_ptid_seq')");
						$rec3['ptid'] = $ptid;
						//if($inc==1){
							$rec3['paket_parent_ptid'] = $ptid;
							$rec3['jml_tdk_paket'] = $jmltdkpaket;
						//}else{
						//	$rec3['paket_parent_ptid'] = NULL;
						//	$rec3['jml_tdk_paket'] = NULL;
						//}
						$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
						$rs_hemo = $base->dbquery($sql);
						//$inc++;
					//}
				}else{
					$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
					$rs_hemo = $base->dbquery($sql);
				}
				
				if(!$rs_hemo)
				{
					$emsg = $base->db->errormsg();
					$base->db->rollBackTrans();
	
					$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_hemo&pid=".$pid."&".MYSID."\");</script>");
				}	
			}
			
			// cek kalo lanjutan tindakan hemodialisa, kalo ada masukkan ke order hemodialisa, (JANGAN MASUKKAN SEBAGAI PAKET)
			$ptid = $this->get_var('lanjutpaket','');   // id dari paket header nya (note: ptiid beda dengan ptid)
			if($rs_loc && $ptid != '')
			{
				$rs_paket = $base->dbquery("SELECT * FROM hemodialisa_tindakan_list WHERE ptid = ".$ptid);
				
				$sql = "select currval('jangmed_order_jmid_seq')";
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
				$rec3['status'] = 'hemodialisa';
				$rs_hemotdk = $base->dbquery("SELECT * FROM hemodialisa_tindakan_list WHERE 1=2");
				$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
				$rs_hemo = $base->dbquery($sql);
				
				if(!$rs_hemo)
				{
					$emsg = $base->db->errormsg();
					$base->db->rollBackTrans();
	
					$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_hemo&pid=".$pid."&".MYSID."\");</script>");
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
				// $tpr->tmp_regpid = $this->Q['regpid'];
				// $tpr->sub_print_tracer($base);

				$_REQUEST['pid'] = $pid;
				$_REQUEST['regpid'] = $this->Q['regpid'];
				$_REQUEST['send_tracer'] = 't';
				$tpr->sub_print_label_rm($base);
			}	
			else	
			{
				$emsg = $base->db->errormsg();
				$base->db->rollBackTrans();

				$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_hemo&pid=".$pid."&".MYSID."\");</script>");
			}
		#die();
		/*
		die("<script language='javascript'>window.location.replace('?mod=patient_select&pid=$pid&cmd=view_detail&".MYSID."');</script>");
		*/
		if($this->get_var('pasien_tipe')=='perusahaan')
		{
			die("<script language='javascript'>window.location.replace('?mod=autopay_and_auto_print&pid=".$pid."&regpid=".$newregpid."&ifirm_id=".$this->P['ifirm_id']."&".MYSID."');</script>");
		}
		/*
			die("<script language='javascript'>window.location.replace('?mod=kasir_lihat_bill&pid=".$pid."&regpid=".$newregpid."&".MYSID."');</script>");
		*/
		die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&page=registration&pid=".$pid."&regpid=".$newregpid."&".MYSID."');</script>");		
	}/*}}}*/

	//==============================private==================

  function _fill_static_registrasi_hemo($base,&$tpl)/*{{{*/
  {
    $cury = date('Y',time());
    $sy = $cury-1;
    $ey = $cury+1;

    $jml = $this->Get_Jumlah_Antri_Hemo($base);
    $num = $jml+1;

    $sql = "SELECT * FROM department WHERE dept_code='hemo'";
    $rs = $base->dbquery($sql);

		$tpl->assign(array(
      'REGISTRASI'  => $base->getLang('REGISTRASI HEMODIALISA'),
      'PID'  => $this->get_var('pid'),
      //'SESI' => $rs->fields['start_hour'] .' - '.$rs->fields['end_hour'],
      'JUMLAH_ANTRI' => $base->getLang('Jumlah Antrian'),
      'VANTRI' => ' '.$jml,
      'NOURUT' => $num,
      'DATENOW'  => dateparse::get_combo_option_date(date('d',time())),
      'MONTHNOW'  => dateparse::get_combo_option_month(date('m',time())),
      'YEARNOW'  => dateparse::get_combo_option_year($cury,$sy,$ey),
      'TIMENOW'  => date('H:i',time()),
      'SAVE'  => $base->getLang('Tambah'),
      'TUTUP'   => $base->getLang('Tutup'),
			'SID'	=> MYSID
    ));
  }/*}}}*/

  //=======================static================
  function Get_Jumlah_Antri_Hemo($base)/*{{{*/
  {
    $sql ="SELECT COUNT(a.jmid) 
           FROM jangmed_order a,regpatient b
           WHERE 
            a.did=(SELECT c.did FROM department c WHERE c.dept_code='hemo') AND 
            a.regpid=b.regpid AND b.is_discharged='f' AND
            a.tgl_order > (date (NOW())-interval '1 days') AND
            a.tgl_order < (date(NOW())+interval '24 hours')";
    return $base->dbGetOne($sql);
  }/*}}}*/


}
?>
