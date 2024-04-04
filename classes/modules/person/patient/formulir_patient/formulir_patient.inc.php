<?php
/**
  * @author: erik@terakorp.com
  * @last modified: 2012-05-14 12:59:48 PM
**/ 

loadClass('navbar.teranavbar');
loadClass('dateparse');

class formulir_patient extends Patient
{
	var $modname = 'Formulir_patient';
    
	function formulir_patient(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("formulir_patient: base class not loaded");
		//run parent's constructor
		$this->modules();
		if (method_exists($this,"sub_$submenu")){
			$func = "sub_$submenu";
			$this->$func($base);
		}else{ 
			htmldie("formulir_patient: no submenu '$submenu' function");
		}
		return $this;
	}/*}}}*/
	
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
		  $func = "sub_$submenu";
		  $this->$func($base);
		}else{ 
			return $this->sub_patient_list_ops_add_r2mk($base);
		}
	}/*}}}*/
	
	function get_rawatinap_ke($pid)/*{{{*/
    {
		global $base;
		if($pid === null) {
			$ret = 'Unregistered';
		}elseif ($pid == 0) {
			$ret="<i>OTC</i>";
		}else{
			$ret = $base->dbGetOne("SELECT count(regpid) FROM regpatient WHERE pid=$pid AND is_inpatient='t'");
		}
		return $ret;
	}
	
	function get_lamarawat($time1, $time2, $precision = 6) /*{{{*/
	{
		// If not numeric then convert texts to unix timestamps
		if (!is_int($time1)) {
		  $time1 = strtotime($time1);
		}
		if (!is_int($time2)) {
		  $time2 = strtotime($time2);
		}
	 
		// If time1 is bigger than time2
		// Then swap time1 and time2
		if ($time1 > $time2) {
		  $ttime = $time1;
		  $time1 = $time2;
		  $time2 = $ttime;
		}
	 
		// Set up intervals and diffs arrays
		$intervals = array('year','month','day','hour','minute','second');
		$diffs = array();
	 
		// Loop thru all intervals
		foreach ($intervals as $interval) {
		  // Set default diff to 0
		  $diffs[$interval] = 0;
		  // Create temp time from time1 and interval
		  $ttime = strtotime("+1 " . $interval, $time1);
		  // Loop until temp time is smaller than time2
		  while ($time2 >= $ttime) {
		$time1 = $ttime;
		$diffs[$interval]++;
		// Create new temp time from time1 and interval
		$ttime = strtotime("+1 " . $interval, $time1);
		  }
		}
	 
		$count = 0;
		$times = array();
		// Loop thru all diffs
		foreach ($diffs as $interval => $value) {
		  // Break if we have needed precission
		  if ($count >= $precision) {
		break;
		  }
		  // Add value and interval 
		  // if value is bigger than 0
		  if ($value > 0) {
		// Add s if value is not 1
		if ($value != 1) {
		  $interval .= "s";
		}
		// Add value and interval to times array
		$times[] = $value . " " . $interval;
		$count++;
		  }
		}
		//print_r($times);
		// Return string with times
		return implode(", ", $times);
	}
	
	function get_ruangan($hbid)/*{{{*/
    {
    	if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
		global $base;
		if($hbid === null) {
			$ret = '-';
		}else{
			$ret = $base->dbGetOne("SELECT 	a.nurse_station_name||'-'||c.bed_prefix, b.room_location
					FROM 	hotel_nurse_station a, hotel_room b, vhotel_bed c
					WHERE	c.hbid=".$hbid."
							AND a.hnsid=b.hnsid AND b.hrid=c.hrid");
		}
		return $ret;
	}
		
		
	
	/** LIST R2MK */
    function sub_patient_list_ops_add_r2mk($base)/*{{{*/
    {
   		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    	//$base->db->debug=true;
        $d = new dateparse;
		$tpl = $base->_get_tpl('formulir_masukkeluar.html');
		
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		
        $sql = "SELECT b.*,AGE(cast(cast(c.date_birth as text) as timestamp)) as umur,
                        (SELECT bed_nr FROM vregpatient WHERE regpid=b.regpid) as bed_nr,
                        (SELECT roomprefix||'.'||room_nr FROM vregpatient WHERE regpid=b.regpid) as room,
                        c.*,(select class_name from vregpatient where regpid=b.regpid)as class_nr,
                        AGE(b.discharge_date,(b.reg_date-interval '1 days')) as hari,
                        (SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=b.doctor_id
                        AND z.pid=y.pid) AS doctor, 
						(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) as penjamin,
						
						(SELECT z.name_real FROM person z WHERE z.pid = b.referrer_internal_dr) AS doctor_dalam,
						EXTRACT(day FROM b.reg_date) as d_msk,
						EXTRACT(month FROM b.reg_date) as m_msk,
						EXTRACT(year FROM b.reg_date) as y_msk,
						to_char(b.reg_date,'HH24:mi') as jam_msk,
						EXTRACT(day FROM b.discharge_date) as d_klr,
						EXTRACT(month FROM b.discharge_date) as m_klr,
						EXTRACT(year FROM b.discharge_date) as y_klr,
						to_char(b.discharge_date,'HH24:mi') as jam_klr,
						(SELECT z.name_real FROM person z WHERE z.pid = b.doctor_id) AS dr_periksa
						
                 FROM regpatient b 
				 INNER JOIN person c ON b.pid=c.pid
				 WHERE b.regpid='{$regpid}' ";
        $rs = $base->dbquery($sql);		
        $now = date('Y-m-d');
		
        //utk diagnosa utama&sekunder [ICD-10]
        $sql = "SELECT a.*,b.*,c.no_dtd FROM patient_icd a,icd10 b,icd_diagnosa c WHERE a.regpid=$regpid AND a.icdid=b.icdid AND b.icddid=c.icddid";
        $rs_icd = $base->dbquery($sql);
        while (!$rs_icd->EOF)
        {
        	$btl = $rs_icd->fields['no_dtd'];
            //status='Most responsible'
            if ($rs_icd->fields['is_utama']=='t')
            {
                $diagutama.='- '.$rs_icd->fields['nama'];
                $kode1.='- '.$rs_icd->fields['kode'];
            }
            else
            {
                if ($diagsek) $diagsek.='<br>';
                $diagsek.='- '.$rs_icd->fields['nama'];
                if ($kode2) $kode2.='<br>';
                $kode2.='- '.$rs_icd->fields['kode'];
            }
            $rs_icd->MoveNext();
        }
		//alamat pasien
		if($rs->fields['kelurahan']!='') $kelurahan=' kel.'.$rs->fields['kelurahan']; else $kelurahan="";
		if($rs->fields['kecamatan']!='') $kecamatan=' kec.'.$rs->fields['kecamatan']; else $kecamatan="";
		if($rs->fields['kabupaten']!='') $kabupaten=' kab.'.$rs->fields['kabupaten']; else $kabupaten="";
		if($rs->fields['kelurahan']!='') $kelurahan=' kel.'.$rs->fields['kelurahan']; else $kelurahan="";
		$alamat = ucwords(strtolower($rs->fields['addr_str1'].$kelurahan.$kecamatan.$kabupaten.
				  "<br>".$rs->fields['addr_city']." ".$rs->fields['addr_province']." ".$rs->fields['addr_zip']));
		//telp pasien
		if($rs->fields['ph_nr']!='') $telp=$rs->fields['ph_code'].'-'.$rs->fields['ph_nr']; else $telp="";
		if($rs->fields['mobile_nr']!='') $telp.= " / ".$rs->fields['mobile_nr'];
		//alamat pasien
		if($rs->fields['contact_kelurahan']!='') $contact_kelurahan=' kel.'.$rs->fields['contact_kelurahan']; else $contact_kelurahan="";
		if($rs->fields['contact_kecamatan']!='') $contact_kecamatan=' kec.'.$rs->fields['contact_kecamatan']; else $contact_kecamatan="";
		if($rs->fields['contact_kabupaten']!='') $contact_kabupaten=' kab.'.$rs->fields['contact_kabupaten']; else $contact_kabupaten="";
		if($rs->fields['contact_kelurahan']!='') $contact_kelurahan=' kel.'.$rs->fields['contact_kelurahan']; else $contact_kelurahan="";
		$alamat_tdk = ucwords(strtolower($rs->fields['contact_addr'].$contact_kelurahan.$contact_kecamatan.$contact_kabupaten.
				  "<br>".$rs->fields['contact_city']." ".$rs->fields['contact_province']." ".$rs->fields['contact_zip']));
		//telp pasien
		if($rs->fields['contact_ph_nr']!='') $contact_telp=$rs->fields['contact_ph_code'].'-'.$rs->fields['contact_ph_nr']; else $contact_telp="";
		if($rs->fields['contact_mobile_nr']!='') $contact_telp.= " / ".$rs->fields['contact_mobile_nr'];
		//rujukan
		if($rs->fields['referrer_dr']=='Dalam R.S.')
        {
			$rujuk = 'Dalam RS<br>Nama Dokter : '.$rs->fields['doctor_dalam'];
        }
        elseif ($rs->fields['referrer_dr']=='Dari Luar')
        {
        	$rdid = $rs->fields['rdid'];
        	if($rdid=='')  $rdid = 1;
            $rs->fields['referrer_dr'] = $base->dbGetOne("SELECT deptname FROM referrer_dept WHERE rdid='{$rdid}'");
            $rujuk = 'Dari Luar [ '.$rs->fields['referrer_dr'].' ]<br>
					  Nama Perujuk : '.$rs->fields['referrer_name'].'<br>
					  Alamat Perujuk : '.$rs->fields['referrer_address'];
        }
		else
        {
        	$rujuk = 'Keinginan Sendiri';
        }
		//lama rawat
		$time1 = $rs->fields['reg_date'];
		if($rs->fields['discharge_date']!='')
			$time2 = $rs->fields['discharge_date'];
		else
			$time2 = date('Y-m-d H:i:s');
		//utk ot1 dan ot2
        $sqlot = "SELECT c.tdkname 
				  FROM or_order a 
				  INNER JOIN or_order_tdk b ON a.ooid = b.ooid
				  INNER JOIN or_tindakan c ON c.otdkid = b.otdkid
				  WHERE a.regpid=$regpid LIMIT 2";
        $rsot = $base->dbquery($sqlot);
		$no=1;
        while (!$rsot->EOF)
        {
            if($no==1)
            {
                $OT_1 = ucwords(strtolower($rsot->fields['tdkname']));
            }
            else
            {
                $OT_2 = ucwords(strtolower($rsot->fields['tdkname']));
            }
			$no++;
            $rsot->MoveNext();
        }
		//keadaan keluar
		switch ($rs->fields['keadaan_keluar'])
    	{
		  case 1: $k_keluar='Sembuh';break;
		  case 2: $k_keluar='Belum Sembuh (Membaik)';break;
		  case 3: $k_keluar='Belum Sembuh (Memburuk)';break;
		  case 4: $k_keluar='Mati > 48 jam';break;
		  case 5: $k_keluar='Mati < 48 jam';break;
		  default: $k_keluar='';break;
		}
		//cara keluar
		switch ($rs->fields['cara_keluar'])
    	{
		  case 1: $c_keluar='Atas Persetujuan';break;
		  case 2: $c_keluar='Pulang Paksa';break;
		  case 3: $c_keluar='Pindah ke RS Lain';break;
		  case 4: $c_keluar='Lari';break;
		  case 5: $c_keluar='Dirujuk';break;
		  default: $c_keluar='';break;
		}
		$tgl_operasi = $base->dbGetOne("SELECT tgl_operasi from or_order where regpid=$regpid");

		$ruang = "SELECT a.room_prefix,b.hrid,a.hbid,c.current_bed_nr,c.regpid,a.room_location from vhotel_bed a
								left join hotel_room b ON b.hrid = a.hrid
								left join regpatient c ON c.current_bed_nr = a.hbid
								where c.regpid = $regpid";
		$rs_ruang = $base->dbquery($ruang);

		$sql_diag1 = "SELECT * FROM pengkajian_pasien_gigi WHERE regpid ='$regpid'";
			//$base->debug=true;
		$rs_diag1 = $base->dbQuery($sql_diag1);

		$sql_diag2 = "select * from pengkajian_pasien_rajal where regpid = '$regpid'";
		$rs_diag2 = $base->dbquery($sql_diag2);

		// $sql_diag3 = "SELECT * FROM askep_ranap_dokter_kajian_pasien WHERE regpid = '$regpid'";
		$sql_diag3 = "SELECT 1=1";
		$rs_diag3  = $base->dbQuery($sql_diag3);

		$sql_diag4 = "SELECT * from patient_igd_doctor_pengkajian where regpid = $regpid";
		$rs_diag4 = $base->dbQuery($sql_diag4);

		if($rs_diag1->fields['diagnosa_kerja']!='')
		{
			$diag_kerja = $rs_diag1->fields['diagnosa_kerja'];
		}
		elseif ($rs_diag2->fields['diagnosa_kerja']!='') {
			$diag_kerja = $rs_diag2->fields['diagnosa_kerja'];
		}
		elseif ($rs_diag3->fields['diagnosa_banding'] OR $rs_diag3->fields['diagnosa_utama'] !='') {
			$diag_kerja = $rs_diag3->fields['diagnosa_utama'] . '/' . $rs_diag3->fields['diagnosa_banding'];
		}
		elseif ($rs_diag4->fields['ket_diagnosa_sementara']!='') {
			$diag_kerja = $rs_diag4->fields['ket_diagnosa_sementara'];
		}

		$sql_poli = "SELECT a.regpid,a.current_dept_nr,b.did,b.name_formal 
					FROM regpatient a
					LEFT JOIN department b ON a.current_dept_nr =b.did 
					WHERE regpid=$regpid";
		$rs_poli = $base->dbQuery($sql_poli);

		$sql_polis = "SELECT a.regpid,a.current_dept_nr,b.did,b.name_formal,a.is_inpatient 
					FROM regpatient a
					LEFT JOIN department b ON a.current_dept_nr =b.did 
					WHERE pid=$pid";
		$rs_polis = $base->dbQuery($sql_polis);

		if($rs_polis->fields['is_inpatient']=='t')
		{
			$polis .= $rs_polis->fields['name_formal'];
		}

        $tpl->Assign(array(
		'NOREG'			=> $rs->fields['no_reg'],
		'NORM'			=> $this->get_medical_record_id($rs->fields['pid']),
		'RAWATKE'		=> $this->get_rawatinap_ke($rs->fields['pid']),
		'VNM_LENGKAP'	=> ucwords(strtolower($rs->fields['name_real']." ".$rs->fields['name_marga'])),
		'VSTATUS'		=> ucwords(strtolower($rs->fields['status'])),
		'VALMT_TETAP'	=> $alamat,
		'VTELP'			=> $telp,
		'VSEX'			=> ucwords(strtolower($this->get_sex($rs->fields['sex']))),
		'VSUKU'			=> ucwords(strtolower($rs->fields['suku'])),
		'VGOL'			=> ucwords(strtolower($rs->fields['blood_group'])),
		'VAGAMA'		=> ($rs->fields['religion']=='')? 'Lain-lain' : ucwords(strtolower($rs->fields['religion'])),
		'VPEKERJAAN'	=> ucwords(strtolower($rs->fields['job'])),
		'VKEL_TDK'		=> ucwords(strtolower($rs->fields['contact_person']))." / ".$alamat_tdk,
		'VTELP_TDK'		=> $contact_telp,
		'VTMP_TGL_LHR'	=> $rs->fields['birth_place'],
		'VTGL_LHR'		=> $d->dbtstamp2string($rs->fields['date_birth']),
		'VPENJAMIN'		=> ($rs->fields['penjamin']!='') ? $rs->fields['penjamin'] : 'UMUM',
        'VUMUR'			=> str_replace('mon','bulan',
						   str_replace('year','tahun',
						   str_replace('day','hari',
						   str_replace('mons','bulan',
						   str_replace('days','hari',
						   str_replace('years','tahun',
						   str_replace('17:00','',$rs->fields['umur']))))))),
		'VPOLI'			=> $polis,
		'VNAMA_AYAH'	=> $rs->fields['ayah'],
		'VSEBAB_MATI'	=> $rs->fields['keterangan'],
		'VKERJA_AYAH'	=> $rs->fields['kerja_ayah'],
		'VNAMA_IBU'		=> $rs->fields['ibu'],
		'VKERJA_IBU'	=> $rs->fields['kerja_ibu'],
		'VDIKIRIM_OLEH'	=> $rujuk,
		'VRUANG'		=> $rs_ruang->fields['room_location'],
		'VDIAG_KERJA'	=> $diag_kerja,
		'VTGL_OPERASI'	=> ($tgl_operasi!='') ? $tgl_operasi : '-',
        'VD_MSK'		=> $rs->fields['d_msk'],
		'VM_MSK'		=> $rs->fields['m_msk'],
		'VY_MSK'		=> $rs->fields['y_msk'],
		'VJAM_MSK'		=> $rs->fields['jam_msk'],
		'VD_KLR'		=> $rs->fields['d_klr'],
		'VM_KLR'		=> $rs->fields['m_klr'],
		'VY_KLR'		=> $rs->fields['y_klr'],
		'VJAM_KLR'		=> $rs->fields['jam_klr'],
		'VLAMA_RAWAT'	=> str_replace('mon','bulan',
						   str_replace('year','tahun',
						   str_replace('day','hari',
						   str_replace('mons','bulan',
						   str_replace('days','hari',
						   str_replace('years','tahun',
						   str_replace('hour','jam',
						   str_replace('hours','jam',
						   str_replace('minute','menit',
						   str_replace('minutes','menit',
						   str_replace('second','detik',
						   str_replace('seconds','detik',$this->get_lamarawat($time1, $time2))))))))))))),
        'VRSPR'			=> '', //what is this?
		//'VRUANG'		=> $this->get_ruangan($rs->fields['current_bed_nr']),
		//'VRUANG'		=> $this->get_ruangan($rs->fields['room']),
		'VSEBAB'		=> ucwords(strtolower($rs->fields['referrer_notes'])),
	    'DG_UTAMA'		=> $diagutama,
        'DG_PLUS'		=> $diagsek,
		'OT_1'			=> $OT_1,
		'OT_2'			=> $OT_2,
		'VDR'			=> ucwords(strtolower($rs->fields['dr_periksa'])),
		'VKELAS'		=> $rs->fields['class_nr'],
		'VPENDIDIKAN'	=> ucwords(strtolower($rs->fields['last_education'])),
		'VK_KELUAR'		=> $k_keluar,
		'VC_KELUAR'		=> $c_keluar,
		//add icep
		'KODE_DG_UTAMA'	=> $kode1,
		'KODE_DG_PLUS'	=> $kode2,
		'VBTL'	=> $btl,
        'VPETUGAS'      => $base->dbGetOne("SELECT get_name(pid) FROM person WHERE pid=".$_SESSION['userdata']->pid),
        ));
		//bagian
		$tpl->defineDynamicBlock(array('bagian1','bagian2','bagian3'));
		$tot_bagian = $base->dbGetOne("SELECT count(did) FROM department WHERE is_dept_list='2' AND is_inactive IS FALSE AND is_del IS FALSE");
		$row_perbagian = ceil($tot_bagian/3);
		$sql_bg = "SELECT * FROM department WHERE is_dept_list='2' AND is_inactive IS FALSE AND is_del IS FALSE";
		$rs = $base->dbquery($sql_bg);
		if($rs->EOF)
		{
			$tpl->Assign(array(
			'bagian1' => '',
			'bagian2' => '',
			'bagian3' => '',
			));
		}
		else
		{
			$no=1;
			while(!$rs->EOF)
			{
				//bagian1
				if($no<=$row_perbagian)
				{
					$tpl->assignDynamic('bagian1', array(
					'BAG_1'	=>	$no.'. '.$rs->fields['name_formal']."<br>",
					));
					$tpl->parseConcatDynamic('bagian1');
				}
				elseif($no<=($row_perbagian*2))
				{
					$tpl->assignDynamic('bagian2', array(
					'BAG_2'	=>	$no.'. '.$rs->fields['name_formal']."<br>",
					));
					$tpl->parseConcatDynamic('bagian2');
				}
				elseif($no<=($row_perbagian*3))
				{
					$tpl->assignDynamic('bagian3', array(
					'BAG_3'	=>	$no.'. '.$rs->fields['name_formal']."<br>",
					));
					$tpl->parseConcatDynamic('bagian3');
				}
				$no++;
				$rs->moveNext();
			}

		}
		
		
		
        $this->tpl = $tpl;
    }/*}}}*/
	
	function sub_print_surat_sehat($base) /*{{{*/
	{
		$dp = new dateparse;
		
		$regpid = $this->get_var('regpid',0);
		$act = $this->get_var('act');
		
		if($act=='update') {
			$txt_no_skk = $this->get_var('txt_no_skk');
			$ket_kesehatan = $this->get_var('ket_kesehatan');
			$pid = $_SESSION['userdata']->pid;
			$now = date('Y-m-d H:i:s');
			
			$ok = $base->dbQuery("UPDATE regpatient SET no_skk='$txt_no_skk' WHERE regpid=$regpid");		
			
			$genid = $base->dbGetOne("SELECT genid FROM general WHERE regpid=$regpid");
			if ($genid != '')
				$ok = $base->dbQuery("UPDATE general SET 
																ket_kesehatan='$ket_kesehatan',
																modify_id = $pid,
																modify_time '$now',
															WHERE regpid=$regpid");
			else
				$ok = $base->dbQuery("INSERT INTO general (regpid,ket_kesehatan,create_id,create_time) 
															VALUES ($regpid,'$ket_kesehatan',$pid,'$now') ");
			
			die();
		}
		
		$tpl = $base->_get_tpl("printout_surat_sehat.html");
		
		$this->info_rs($base,$tpl);
		
		$sql = "SELECT (CASE WHEN a.pid=0 THEN a.nama_bebas ELSE b.name_real END) nama_pasien,
							(CASE WHEN a.pid=0 THEN '' ELSE b.birth_place END) tempat_lahir,
							(CASE WHEN a.pid=0 THEN a.lahir_bebas ELSE b.date_birth END) tgl_lahir,
							(CASE WHEN a.pid=0 THEN a.sex_bebas ELSE b.sex END) sex,
							(CASE WHEN a.pid=0 THEN a.kerjaan_bebas ELSE b.job END) job,
							(CASE WHEN a.pid=0 THEN a.alamat_bebas ELSE b.addr_str1 END) alamat,
							a.no_skk, c.bp as td, c.pr as nadi, c.weight as bb, c.height as tb,
							get_name(a.doctor_id) doc_name, date(a.reg_date) reg_date, c.ket_kesehatan
						FROM regpatient a
								LEFT JOIN person b ON (a.pid = b.pid)
								LEFT JOIN general c ON (a.regpid=c.regpid)
						WHERE a.regpid=$regpid";
		
		$rs = $base->dbQuery($sql);
		
		$ttl = $rs->fields['tempat_lahir'];
		$ttl .= " " . $dp->isodate2stringina($rs->fields['tgl_lahir']);
		
		if ($rs->fields['no_skk'] != '') {
			$vno_skk = $rs->fields['no_skk'];
		} else {
			$arr_reg_date = explode("-",$rs->fields['reg_date']);
			$bln = $dp->romawiMonth[ltrim($arr_reg_date[1],'0')];
			$thn = $arr_reg_date[0];
			$vno_skk = "___ ";
			$vno_skk .= "/Ext/MCU-SKK/RSDH";
			$vno_skk .= "/".$bln."/".$thn;
		}
		
		$tpl->assign(array(
			'vno_skk'            => $vno_skk,
			'REGPID' 	           => $regpid,
			'VNAMA'              => $rs->fields['nama_pasien'],
			'VTTL'               => $ttl,
			'VJK'                => $this->get_sex($rs->fields['sex']),
			'VKERJA'             => $rs->fields['job'],
			'VALAMAT'            => $rs->fields['alamat'],
			'VDATE'              => $dp->isodate2stringina(date('Y-m-d')),
			'VDOK'               => $rs->fields['doc_name'],
			'VTD'                => $rs->fields['td'],
			'VNADI'              => $rs->fields['nadi'],
			'VBB'                => $rs->fields['bb'],
			'VTB'                => $rs->fields['tb'],
			'VKET_KESEHATAN'     => $rs->fields['ket_kesehatan'],
			'SID'			           => MYSID,
		));
		
		$this->tpl = $tpl;
	} /*}}}*/

  function sub_form_selisih_biaya($base)/*{{{*/
  {
    // if($this->S['userdata']->pid==1) $base->db->debug=true;
    $dp     = new dateparse;
    $regpid   = $this->get_var('regpid',0);
    $pid    = $this->get_var('pid',0);
    $act    = $this->get_var('act');
    $hubungan   = $this->get_var('hubungan');

    $tpl = $base->_get_tpl("formulir_selisih_biaya.html");
    $sql = "SELECT a.regpid, a.no_reg, date(a.reg_date) AS reg_date, a.is_inpatient, b.pid,
          (CASE WHEN a.pid=0 THEN a.nama_bebas ELSE b.name_real END) AS nama_pasien,
          (CASE WHEN a.pid=0 THEN a.sex_bebas ELSE b.sex END) AS jenis_kelamin,
          (CASE WHEN a.pid=0 THEN EXTRACT('YEAR' FROM age(a.lahir_bebas)) ELSE EXTRACT('YEAR' FROM age(b.date_birth)) END) AS umur,
          (CASE WHEN a.pid=0 THEN age(a.lahir_bebas) ELSE age(b.date_birth) END) AS umur_komplit,
          (CASE WHEN a.pid=0 THEN a.birth_place_bebas ELSE b.birth_place END) AS tempat_lahir,
          (CASE WHEN a.pid=0 THEN a.lahir_bebas ELSE b.date_birth END) AS tanggal_lahir,
          (CASE WHEN a.pid=0 THEN a.alamat_bebas ELSE b.addr_str END) AS alamat,
          b.nat_id_nr AS ktp, b.contact_relation AS hubungan,
          (CASE WHEN a.pid=0 THEN a.mobile_nr_bebas 
            WHEN b.mobile_nr ISNULL THEN b.contact_mobile_nr ELSE b.mobile_nr END) AS phone,
          a.nopeg AS polis,
          (SELECT xx.name_real FROM person xx WHERE xx.pid=a.doctor_id) AS dokter,
          (CASE WHEN a.is_inpatient IS TRUE THEN 'Rawat Inap' ELSE c.name_formal END) AS poli,
          (
            CASE WHEN a.is_inpatient IS TRUE THEN 
              (
                SELECT z.class_name || ' - ' || COALESCE(y.room_location,'') || ' - ' || COALESCE(x.bed_nr::VARCHAR,'')
                  FROM
                    regpatient p, hotel_bed x, hotel_room y, hotel_class z
                  WHERE p.current_bed_nr = x.hbid
                  AND x.hrid = y.hrid
                  AND y.hcid = z.hcid
                  AND p.regpid = a.regpid
              )
              ELSE
                (SELECT dp.name_formal FROM department dp WHERE dp.did=a.current_dept_nr)
              END
          )   AS unit,
          (
            CASE WHEN a.ifirm_id IS NULL THEN 'Umum'
              ELSE
                d.ifirm_name
              END
          )   AS penjamin
      FROM
        regpatient a
      LEFT JOIN person b ON b.pid = a.pid
      LEFT JOIN department c ON c.did = a.current_dept_nr
      LEFT JOIN insurance_firm d ON d.ifirm_id = a.ifirm_id
      LEFT JOIN laboratory_order_chem e ON e.locid = a.regpid
      WHERE a.regpid={$regpid} ANd b.pid={$pid}";
    $rs  = $base->dbQuery($sql);

    $sqlHub = "SELECT 'Saya Sendiri' AS txt, 1 AS id UNION ALL
          SELECT 'Istri' AS txt, 2 AS id UNION ALL
          SELECT 'Suami' AS txt, 3 AS id UNION ALL
          SELECT 'Anak' AS txt, 4 AS id UNION ALL
          SELECT 'Orang Tua' AS txt, 5 AS id UNION ALL
          SELECT 'Saudara' AS txt, 6 AS id ORDER BY id";
    $rsHub  = $base->dbQuery($sqlHub);
    $cb_hub = $rsHub->getMenu2('hubungan',$hubungan,false,false,0,'class="textbox" id="hubungan" style="font-size:11px !important; vertical-align:middle !important;"');

    $tpl->assign(array(
      'VREGPID'   => $rs->fields['regpid'],
      'VPID'      => $rs->fields['pid'],
      'VNORM'     => $this->get_medical_record_id($rs->fields['pid']),
      'VNOREG'    => $rs->fields['no_reg'],
      'VPOLIS'    => $rs->fields['polis'],
      'VPENJAMIN'   => $rs->fields['penjamin'],
      'VNAMAPASIEN'   => $rs->fields['nama_pasien'],
      'VPHONE'    => $rs->fields['phone'],
      'VKTP'      => $rs->fields['ktp'],
      'VALAMAT'     => $rs->fields['alamat'],
      'VHUBUNGAN'   => $rs->fields['hubungan'],

      //
      'CBHUBUNGAN'  => $cb_hub,
    ));
    $this->info_rs($base,$tpl);
    $this->tpl = $tpl;
  }/*}}}*/
}
?>
