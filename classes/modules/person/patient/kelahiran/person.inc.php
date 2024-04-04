<?php
/**
 * @author Jaya <jaya_studiocs@yahoo.com>
 * TODO:
 * - Kelahiran utk PASIEN RAWAT INAP [Jenis Kelamin:'wanita'] 
 * - RRBBL
*/

class kelahiran extends patient
{
	var $tpl = "";
	var $modname = "Kelahiran";

	function sub_kelahiran_list($base)/*{{{*/
	{
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		$tpl = $base->_get_tpl('kelahiran_list.html');
		$d = new DateParse;
		$tpl->defineDynamicBlock('row');
		$oboid = $base->dbgetOne("SELECT oboid FROM ob_order WHERE regpid='$regpid'");

		
//		if ($oboid)
//		{
			$buttonadd = '<input type="button" class="buttons" name="addnew" value="{ADDNEW}" onClick="window.location.replace(\'?mod=aksi_kelahiran&aksi=add&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');">';
			$ket = "".$base->getLang('List masih kosong')." !";
//		}	
//		else
//		{
//		$buttonadd = '';
//		$ket = "Tidak ada data persalinan !";
//		}

		$tpl->assign('ADDBUTTON',$buttonadd);
		$this->_fill_static_list_kelahiran($base,$tpl);

		$sql = "SELECT a.*,b.date_birth,b.name_real,b.name_marga,c.reg_date
            FROM mom_child a, person b,regpatient c
            WHERE 
              a.mompid=$pid AND a.childpid=b.pid and c.pid=a.childpid and a.regpid=$regpid
            ORDER BY a.mcid";

		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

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
			$tpl->assign('row','');
			$tpl->assign('KET',$ket);
		}
		else $tpl->assign('KET','');
		
			
		$no=1;
		while (!$rs->EOF)
		{
			$cek_lab = $base->dbgetOne("select locid from lab_order_chem where regpid ='".$rs->fields['child_regpid']."' AND finish_date IS NOT NULL");
			$fungsi = ($cek_lab)? $fungsi = '<img src="images/icon/data_medis.gif" border=0 align="absmiddle" alt="Lihat data Laboratorium ">': "" ;
			
			$tpl->assignDynamic('row',array(
				'VNO'	=>	$no,
				'PIDBAYI'	=>	$rs->fields['childpid'],
				'VNM_BAYI'	=>	$rs->fields['name_real'].' '.$rs->fields['name_marga'],           
				'VTGL_LAHIR'	=>	$d->dbtstamp2string($rs->fields['date_birth']),
				'VREG_DATE'	=>	$d->dbtstamp2stringlong($rs->fields['reg_date']),
				'VNO_PENENG'	=>	$rs->fields['peneng'],
				'VSEX'	=>	$this->get_sex_image($base->dbGetOne('SELECT sex FROM person WHERE pid='.$rs->fields['childpid'])),
				'SEX'	=>	$base->getLang($this->get_sex($base->dbGetOne('SELECT sex FROM person WHERE pid='.$rs->fields['childpid']))),
				'VFUNGSI'	=>	$fungsi,
				'LOCID' =>$cek_lab,
				'VPID'=>	$rs->fields['childpid'],
				'VREGPID'=>$rs->fields['child_regpid'],
				
				));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
			$no++;
		}
		
		$to_ok = '<input type="button" name="Button" value="'.$base->getLang('ke Data Tindakan').' OK" class="buttons" onClick="document.location=\'?mod=ruang_operasi_order&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';"> ';
		$to_vk = '<input type="button" name="Button" value="'.$base->getLang('ke Data Tindakan').' VK" class="buttons" onClick="document.location=\'?mod=patient_persalinan&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';"> ';
		$tpl->assign(array(
			'TO_OK'	=> $to_ok,
			'TO_VK'	=> $to_vk,
		));
		
		// fasilitas link shorcut di patient visit list for mother
		// Jum'at, 27 Desember 2007 09:49 WIB
		$vmod = $this->get_var('mod');
		$vmod_detail = $this->get_var('person_vkpop_none');
		if($vmod == 'person_vkpop' || $vmod_detail == 'yes') {
			$tpl->assign(array(
				'VFUNGSI'				=>	'',
				'ADDBUTTON'				=>	'',
				'TO_OK'					=>	'',
				'TO_VK'					=>	'',
				'person_vkpop_none'		=>	'none',
				'vperson_vkpop_none'	=>	'yes',				
			));
		}
		
		
		$this->tpl=$tpl;
	}/*}}}*/
	
	//----------------detail bayi-------------
	function sub_detail_bayi($base)/*{{{*/
	{
		// 110681
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$tpl = $base->_get_tpl('detail_bayi.html');
		$tpl->Assign('MSG',$this->get_var('pesan'));
		$d = new DateParse;
		$this->_fill_static_detailbayi($base,$tpl);
		$this->_fill_dynamic_detailbayi($base,$tpl);		
		
		$vmod = $this->get_var('person_vkpop_none');		
		if($vmod == 'yes') {
			$tpl->assign(array(			
				'none'	=>	'none',
			));
		}

		$this->tpl=$tpl;
	}/*}}}*/

	//--------------rrbbl-----------
	function sub_rrbbl($base)/*{{{*/
	{
		$base->kcfg['debug_level']  = 2;
		$d = new DateParse;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$pidbayi = $this->get_var('pidbayi');
		if($this->get_var('printable')=='yes')$tpl = $base->_get_tpl('r2mbbl_print.html');
		else $tpl = $base->_get_tpl('r2mbbl.html');
		$sql = "SELECT a.*,b.*,AGE(cast(cast(a.date_birth as text) as timestamp)) as umur FROM person a,regpatient b WHERE a.pid=b.pid AND a.pid=$pidbayi";
		$rs = $base->dbquery($sql);

		$umur = str_replace('mon','bln',str_replace('days','hr',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur']))));


        /**
         * Gets some company informations.
         * @author Firman Wandayandi <firman@php.net>, 2004/12/06 16:24:54
         */
        $c_img = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'report_image'");
        $c_name = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $c_addr = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
        $c_phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
        $c_city = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'city'");
        $c_prov = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");
        $c_shortname = $base->dbQuery("SELECT data FROM configs WHERE confname = 'company_name_sort'");

		//sql perujuk
		$sql_doc = "SELECT a.regpid,a.doctor_id,a.referrer_diagnosis,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor,a.referrer_dr,a.rdid,a.reg_date,a.referrer_name,a.referrer_address FROM regpatient a WHERE a.pid=$pid ORDER BY regpid ASC";
		$rs_doc = $base->dbquery($sql_doc);
		if (!$rs_doc->EOF)
		{
			$regpid = $rs_doc->fields['regpid'];
			$diagnosa = $rs_doc->fields['referrer_diagnosis'];
			$dokter = ucwords($rs_doc->fields['doctor']);
			if ($rs_doc->fields['referrer_dr']=='Dokter ' . $c_shortname)
			{
				$nmpengirim=$dokter;
				$alamat_pengirim= "$c_addr $c_city - $c_prov";
				$telp_pengirim="<b>Phone/Fax : </b>$c_phone";
			}
			elseif ($rs_doc->fields['referrer_dr']=='Dari Luar')
			{
				
				$nmpengirim=ucwords($rs_doc->fields['referrer_name']);
				$alamat_pengirim= ucwords($rs_doc->fields['referrer_address']);
				$telp_pengirim='';
			}	
				else
			{
				$nmpengirim=ucwords($rs_doc->fields['referrer_dr']);
				$alamat_pengirim='';
				$telp_pengirim='';
			}
		}

		//tpl assign
		$tpl->assign(array(
                    'VCOMPANY'      => $c_name,
                    'VADDRESS'      => $c_addr,
                    'PHONEFAX'      => 'Phone/Fax',
                    'VPHONE'        => $c_phone,
                    'VCITY'         => $c_city,
                    'VPROV'         => $c_prov,
                    'VREPORT_IMG'   => $c_img,
					'NM_LENGKAP'	=>	ucwords($rs->fields['name_real']).' '.ucwords($rs->fields['name_marga']),
					'TTL'					=>	ucwords($rs->fields['birth_place']).', '.$d->dbtstamp2string($rs->fields['date_birth']),
					'SEX'					=>	ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
					'AGAMA'				=>	ucwords($rs->fields['religion']),
					'BANGSA'			=>	ucwords($rs->fields['citizenship']),
					'SUKU'				=>	ucwords($rs->fields['ethnic_orig']),
					'NOTELP'			=>	$rs->fields['ph_code'].'-'.$rs->fields['ph_nr'],
					'ALMT'				=>	ucwords($rs->fields['addr_str'].' '.$rs->fields['addr_city'].' '.$rs->fields['addr_zip']),
					'NORKM'				=>	$this->get_medical_record_id($pidbayi),
					'NOREG'				=>	$this->get_admit_id($rs->fields['regpid']),
					'NOKTP'				=>	$rs->fields['nat_id_nr'],
					'NM_KEL'			=>  ucwords($rs->fields['name_marga']),
					'TGL_REG'				=>	$d->dbtstamp2string($rs->fields['reg_date']),
					'TGLOUT'			=>	($rs->fields['discharge_date']!='')?$d->dbtstamp2string($rs->fields['discharge_date']):'........................',
					'PENGIRIM'		=>	$rs->fields['referrer_dr'],
					'DOCBMC'			=> ucwords($this->_get_doctor_name($base,$rs->fields['doctor_id'])),
					'GOL_D'				=>$rs->fields['blood_group'],
					'ALER'				=>$rs->fields['alergy'],
					'DIET'				=>'',
					'WARNA_KUL'		=>'',
					'UMUR'				=>$umur,
					'REGPID'			=>$regpid,
					'PID'					=>$pid,
					'PIDBAYI'			=>$pidbayi,
					'NM_PENGIRIM'	=>$nmpengirim,
					'ALMT_P'			=>($alamat_pengirim!='')?'Alamat :':'',
					'TELP_P'			=>($telp_pengirim!='')?'Telp : ':'',
					'ALMT_PENGIRIM'	=>	$alamat_pengirim,
					'TELP_PENGIRIM'	=>	$telp_pengirim,
					'SID'					=>MYSID
					));
	
		//tentang bayi
		$sql = "SELECT a.*,b.doctor_id FROM mom_child a,regpatient b WHERE a.childpid=$pidbayi AND a.regpid=b.regpid";
		$rs = $base->dbquery($sql);
		$tpl->assign(array(
					'BERAT'				=>	$rs->fields['berat'].' kg',
					'PANJANG'			=>	$rs->fields['panjang'].' cm',
					'DOKTER_BIDAN'=>	ucwords($this->_get_doctor_name($base,$rs->fields['doctor_id'])),
//					'DOKTER_BIDAN'=>	ucwords($this->_get_doctor_name($base,$rs->fields['handle_by'])),
					'NO_PENENG'		=>	$rs->fields['peneng']
					));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	//-----------Form Add kelahiran---------
	function sub_aksi_kelahiran($base)/*{{{*/
	{
		// 	110681
		$tpl = $base->_get_tpl('kelahiran_assign.html');
		$tpl->Assign('MSG',$this->get_var('pesan').$this->page_msg);
		$this->_fill_static_assign_kelahiran($base,$tpl);
    $this->_fill_dynamic_assign_kelahiran($base,$tpl);
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_kelahiran_act($base)/*{{{*/
	{		
	
		//die('Tes');
		#$base->db->debug=true;
		
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		//check bed
		$peneng = $this->get_var('no_p');

		$cek_peneng = $base->dbgetOne("select peneng from mom_child where peneng='$peneng'");
		
		if($cek_peneng != '')
		{
				$this->page_msg = "No. Label sudah ada ! ";
				return $this->sub_aksi_kelahiran($base);
		}

		if ($this->get_var('hbid')=='')
		{
			//bed belum di assign
			$page_msg = "Error : Data Ruangan belum di Assign !";
			die("<script language='JavaScript'>window.location.replace('?mod=aksi_kelahiran&aksi=add&pesan=$page_msg&regpid=$regpid&pid=$pid&".MYSID."');</script>");
		}	
		if ($this->get_var('aksi')!='addnew')
		{
			return;
		}	
		#$base->db->debug = true;
		$ok = TRUE;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		// INSERT TO person
		$tgl = $this->get_var('y').'-'.$this->get_var('m').'-'.$this->get_var('d');
		$tgl_masuk = explode('-',$this->get_var('tgl_masuk'));
		$jam = $this->get_var('jam');
		$reg_date = $tgl_masuk[2].'-'.$tgl_masuk[1].'-'.$tgl_masuk[0].' '.$jam[0].':'.$jam[1].':'.$jam[2];
		//echo $reg_date.'\n';
		//die(date("Y-m-d H:i:s", $reg_date));
		$sql = "SELECT * FROM person WHERE pid=$pid";
		$rs = $base->dbquery($sql);
		$pid_bayi 				= $base->dbGetOne("SELECT nextval('person_pid_seq')");
		$record['pid'] 			= $pid_bayi;		
		$record['name_real'] 	= $this->get_var('nm_bayi');		
		$record['date_birth'] 	= $tgl;
		$record['blood_group'] 	= $this->get_var('gol_darah');
		$record['addr_str'] 	= $rs->fields['addr_str'];
		$record['addr_zip'] 	= $rs->fields['addr_zip'];
		$record['addr_city'] 	= $rs->fields['addr_city'];
		$record['kecamatan'] 	= $rs->fields['kecamatan'];
		$record['kelurahan'] 	= $rs->fields['kelurahan'];
		$record['kabupaten'] 	= $rs->fields['kabupaten'];
		$record['addr_province'] = $rs->fields['addr_province'];
		$record['citizenship'] 	= $rs->fields['citizenship'];
		$record['sex'] 			= $this->get_var('sex');
		$record['birth_place'] 	= $this->get_var('ttl');
		$record['ethnic_orig'] 	= $rs->fields['ethnic_orig'];
		$record['religion'] 	= $rs->fields['religion'];
		$record['guarantor'] 	= $rs->fields['name_real'];
		$record['mother_pid'] 	= $rs->fields['pid'];
		$record['contact_person'] = $rs->fields['name_real'];
		$record['contact_pid'] 	= $rs->fields['pid'];
		$record['contact_relation'] = 'Ibu';
		$record['contact_addr'] = $rs->fields['addr_str'];
		$record['contact_zip'] 	= $rs->fields['addr_zip'];
		$record['contact_city'] = $rs->fields['addr_city'];
		$record['contact_kecamatan'] = $rs->fields['kecamatan'];
		$record['contact_kelurahan'] = $rs->fields['kelurahan'];
		$record['contact_kabupaten'] = $rs->fields['kabupaten'];
		$record['contact_province'] = $rs->fields['addr_province'];
		$record['contact_ph_code'] = $rs->fields['ph_code'];
		$record['contact_ph_nr'] = $rs->fields['ph_nr'];
		$record['contact_mobile_nr'] = $rs->fields['mobile_nr'];
		$record['modify_id'] 	= $_SESSION['userdata']->pid;
		$record['create_id'] 	= $_SESSION['userdata']->pid;
		$record['name_marga'] 	= $rs->fields['name_marga'];
		$record['is_born_here'] = 't';
		$sql 	= "SELECT * FROM person WHERE pid=-1";
		$rs 	= $base->dbquery($sql);
		#$sqli[] = $base->db->getInsertSQL($rs,$record);
		$sqli = $base->db->getInsertSQL($rs,$record);
		$ok = $base->dbQuery($sqli);
       
		// mom's data in regpatient
		$req_hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$this->get_var('hbid'));
		$sql = "SELECT * FROM regpatient WHERE regpid=$regpid";
		$rs = $base->dbquery($sql);
		//insert regpatient bayi 
		$regpid_bayi 				= $base->dbGetOne("SELECT nextval('regpatient_regpid_seq')");
		$record2['regpid']			= $regpid_bayi;
		$record2['pid'] 			= $pid_bayi;
		$record2['current_dept_nr'] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='RI'");
		$record2['current_bed_nr'] 	= $this->get_var('hbid');
		$record2['doctor_id'] 		= $this->get_var('doctor_id');
		$record2['referrer_internal_dr'] = $this->get_var('doctor_id');
		//$record2['doctor_id'] 	= $rs->fields['doctor_id'];
		//$record2['reg_date'] 		= date("Y-m-d H:i:s");
		$record2['reg_date'] 		= $reg_date;
		$record2['is_inpatient'] 	= 't';
		$record2['is_in_dept'] 		= 't';
		$record2['is_perjanjian'] 	= 'f';
		$record2['referrer_dr'] 	= $rs->fields['referrer_dr'];
		$record2['financial_class_nr'] = $rs->fields['financial_class_nr'];
		$record2['modify_id'] 		= $_SESSION['userdata']->pid;
		$record2['create_id'] 		= $_SESSION['userdata']->pid;
		$record2['req_hcid'] 		= $req_hcid;
		if ($this->get_var('keadaan')=='f')
		{
			$record2['reg_status'] = 'dead';
			$record2['is_discharged'] = 't';
			$record2['discharge_date'] = $tgl;
			$record2['discharge_by'] = $_SESSION['userdata']->pid;
		}				
		$sql = "SELECT * FROM regpatient WHERE regpid=-1";
		$rs = $base->dbquery($sql);
		$sqli = $base->db->getInsertSQL($rs,$record2);
		if($ok) $ok = $base->dbQuery($sqli);
		
		// booking kamar buat si bayi
		$sqli = "UPDATE hotel_bed SET is_booked='t',start_booked=NOW(),modify_id=".$_SESSION['userdata']->pid." WHERE hbid=".$this->get_var('hbid');
		if($ok) $ok = $base->dbQuery($sqli);
		
		// insert mom_child
		$tsid 				= $base->dbGetOne("SELECT nextval('mom_child_mcid_seq')");
		$record3['tsid']	= $tsid;
		$record3['mompid'] 	= $pid;
		$record3['childpid'] = $pid_bayi;
		$record3['oboid'] 	= $this->get_var('oboid');
		$record3['panjang'] = $this->get_var('panjang');
		$record3['berat'] 	= $this->get_var('berat');
		$record3['peneng'] 	= $peneng;
		$record3['apgar_skor']=$this->get_var('apgar_skor');
		$record3['lk_kepala'] = $this->get_var('lkpl');
		$record3['kel_fisik'] = $this->get_var('kel_fisik');
		$record3['regpid'] 	= $regpid;
		$record3['child_regpid']= $regpid_bayi;
		$record3['create_id']= $_SESSION['userdata']->pid;
		$record3['modify_id']= $_SESSION['userdata']->pid;
		$record3['child_reg_date']= 'now()';
		
		// BEGIN HAEKAL 27 November 2007 : Riwayat Kehamilan dan Persalinan
		$record3['apgar_skor_5'] = $this->get_var('apgar_skor_5');
		$record3['lk_dada'] = $this->get_var('ldada');
		$record3['gestasi'] = $this->get_var('gestasi');
		$record3['preg_g'] = $this->get_var('pregnant_g');
		$record3['preg_p'] = $this->get_var('pregnant_p');
		$record3['preg_a'] = $this->get_var('pregnant_a');
		$record3['pregnant_complication'] = $this->get_var('pregnant_complication');
		$record3['presentation'] = $this->get_var('precentace');
		$record3['partus'] = $this->get_var('partus');
		$record3['partus_complication'] = $this->get_var('partus_complication');
		$record3['placenta_weight'] = $this->get_var('placenta_weight');
		$record3['placenta_measure'] = $this->get_var('placenta_measure');
		$record3['placenta_anomaly'] = $this->get_var('placenta_anomaly');
		// END HAEKAL 27 November 2007 : Riwayat Kehamilan dan Persalinan
		
		$sql 	= "SELECT * FROM mom_child WHERE mcid=-1";
		$rs 	= $base->dbquery($sql);
		$sqli = $base->db->getInsertSQL($rs,$record3);
		if($ok) $ok = $base->dbQuery($sqli);
		
		// asalnya pakai trigger tapi karena tidak jalan jadi di coding saja biar enak ngetresna
		// start : punten ngiring ngedit by haekal 
		$sts = "SELECT * FROM tarif_statis a WHERE a.tstype <> 3 AND a.charge_to=3";
		$ts = $base->dbQuery($sts);
		$gmtid = NULL; // gmtid = sementara NULL
		$sqli = "INSERT INTO bill_patient_row (gmtid,regpid,bphid,bill_id,amount,numcount,discount,description,modify_id,create_id,input_date) VALUES (NULL,".$regpid_bayi.",1,".$tsid.",".$ts->fields['amount'].",1,0,'".$ts->fields['tsname']."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'now()')";
		if($ok) $ok = $base->dbQuery($sqli);
		// end : punten ngiring ngedit by haekal 
		
		//MULAI TRANSAKSI DISINI SAJAH
		//$base->kcfg['soft_error'] = true;
		//$base->db->beginTrans();
		/*
		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok) break;
		}
		*/
  		if (!$ok)
    	{
      		$base->kcfg['soft_error'] = false;
	      	$this->page_msg = "sql: $sql ". $msg.$base->db->errormsg();
  	    	$base->db->rollbackTrans();
			return $this->sub_aksi_kelahiran($base);
  	  	}
		else
		{
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		die("<script language='JavaScript'>window.location.replace('?mod=patient_kelahiran&regpid=$regpid&pid=$pid&".MYSID."');</script>");
	}/*}}}*/
	
	function sub_view_roombayi($base)/*{{{*/
  {
    $tpl  = $base->_get_tpl('view_roombayi.html');
		$tpl->defineDynamicBlock('row');

		$colisi[0] = "#FFE9A6";
		$colisi[1] = "#EAF6EC";
		$colisi[2] = "#9BCBE8";
		$colisi[3] = "#FFDFDF";	

    $hcid = $this->get_var('hcid',-1);
    //$hcid = $base->dbGetOne("SELECT hcid FROM hotel_class WHERE class_name='Bayi'");

		//static assign
    $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' AND status <> 1";
	$sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f'";
	
	$rs = $base->dbquery($sql);
    $sclass = $rs->getMenu2('hcid',$hcid,true,false,0,"onChange=\"window.location.replace('?mod=viewroombayi&hcid='+this.options[this.selectedIndex].value+'&".MYSID."');\"");
    $kamar = '';
    if ($hcid != -1)
    {
      $kamar = $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid='$hcid'");
    }
    $tpl->Assign(array(
        'KETERSEDIAAN_KAMAR_UNTUK_KELAS'   => $base->getLang('Ketersediaan Kamar '.$kamar),
        'RUANG_/_KAMAR'   => $base->getLang('Ruang'),
        'NO._TEMPAT_TIDUR'   => $base->getLang('No Tempat Tidur'),
        'NAMA_PASIEN'   => $base->getLang('Nama Pasien'),
        'KET'   => $base->getLang('Keterangan'),
		'Pasien_sudah_masuk_kamar'=>$base->getLang('Pasien sudah masuk kamar'),
		'Kamar_tidak_bisa_ditempati'=>$base->getLang('Kamar tidak bisa ditempati'),
		'Pasien_belum_masuk_kamar'	=>$base->getLang('Pasien belum masuk kamar'),
		'Pasien_titipan'	=>$base->getLang('Pasien titipan'),
		'Tutup'=>$base->getLang('tutup'),
        'JENIS_KELAMIN'   => $base->getLang('Jenis Kelamin'),
        'NO_PASIEN'   => $base->getLang('No. Pasien'),
        'SCLASS'      => $sclass,
        ));

		$sql = "SELECT 
							d.regpid,d.name_real,d.name_marga,d.sex,
							a.is_temp_closed AS class_closed,d.is_in_dept,a.class_name,
							b.is_temporary_closed AS room_closed,b.room_prefix,b.hrid,b.room_nr,
							c.is_temporary_closed AS bed_closed,c.hbid,c.status,c.bed_nr,c.description
						FROM hotel_class a,hotel_room b, hotel_bed c
						LEFT JOIN (
						  SELECT f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.is_in_dept 
						  FROM person f,regpatient g 
						  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
						) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
						WHERE a.hcid=$hcid AND a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f'
						ORDER BY c.hrid,c.bed_nr";
							
		$rs = $base->dbquery($sql);

		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		$roompre=''; $roomnr='';
		while (!$rs->EOF)
		{
			if ($rs->fields['regpid'] != '') //booked
			{
				if ($rs->fields['is_in_dept']=='t') 
				{
					$col = 0;
					$status = $base->getLang('Terisi');
				}
				else
				{
					$col = 2;
					$status = $base->getLang('Booked');
				}
				$img = '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">';
				$noreg = $this->get_admit_id($rs->fields['regpid']);
			}
			else
			{
				$col = 1;
				$img = '';
				$noreg='';
				$status = '<a href="#" onClick="dopilih_kamar(\''.$rs->fields['class_name'].'\',\''.$rs->fields['room_prefix'].' '.$rs->fields['room_nr'].'\',\''.$rs->fields['bed_nr'].'\','.$rs->fields['hrid'].','.$rs->fields['hbid'].',\''.$rs->fields['description'].'\');window.close();"><img src="images/icon/en_assign_here.gif" width="105" height="16" border="0"></a>';
			}
			if (($roompre==$rs->fields['room_prefix'])&&($roomnr==$rs->fields['room_nr'])) 
			{
				$room_no='';
			}
			else
			{
				$room_no="{$rs->fields['room_prefix']} {$rs->fields['room_nr']}";
				$roompre=$rs->fields['room_prefix']; $roomnr=$rs->fields['room_nr'];
			}
			// utk status lockin
			if ($rs->fields['bed_closed']=='t') // lockin
			{
				$col = 3;
				$status = $base->getLang('Lockin');
			}
			$tpl->assignDynamic('row', array(
					'ROOMNO'   => $room_no,
					'BEDNO'    => "{$rs->fields['bed_nr']} ",
					'SEXIMG'   => $img,
					'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
					'NOREG'    => $noreg,
					'NAMA'     => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
					'VKET'     => $rs->fields['description'] . "&nbsp;",
					'BGCOL'    => $colisi[$col],
					'STATUS'   => $status
					));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

    $this->tpl = $tpl;

  }/*}}}*/
	
	//=====================Private Function================
	function _fill_static_list_kelahiran($base,&$tpl)/*{{{*/
	{
		$tpl->assign(array(
					'LIST'	=>	$base->getLang('List Kelahiran'),
					'NO'	=>	$base->getLang('No.'),
					'NMBAYI'	=>	$base->getLang('Nama Bayi'),
					'TGL_LHR'	=>	$base->getLang('Tanggal Lahir'),
					'Reg.Date' =>	$base->getLang('Tgl Reg'),
					'NO_PEN'	=>	$base->getLang('No. Label'),
					'FUNGSI'	=>	$base->getLang('Fungsi'),
					'PID'	=>	$this->get_var('pid'),
					'REGPID'	=>	$this->get_var('regpid'),
					'ADDNEW'	=>	$base->getLang('Kelahiran Baru'),
					'CLOSE'	=>	$base->getLang('Tutup'),
					'SID'	=>	MYSID
					));
	}/*}}}*/

	function _fill_static_assign_kelahiran($base,&$tpl)/*{{{*/
	{
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('Assign Data Kelahiran'),
					'TITLE_P'	=>	$base->getLang('Data Kelahiran bayi'),
					'NAME_BAYI'	=>	$base->getLang('Nama Bayi'),
					'NM_DOKTER'	=>	$base->getLang('Dokter Penanggung Jawab'),
					'NM_KELUARGA'	=>	$base->getLang('Nama Keluarga'),
					'TTL'	=>	$base->getLang('Tempat, Tanggal Lahir'),
					'TGL'	=>	$base->getLang('Tanggal'),
					'JAM'	=>	$base->getLang('jam'),
					'REGISTRASI' =>	$base->getLang('registrasi'),
					'JNS_KELAMIN'	=>	$base->getLang('Jenis Kelamin'),
					'KEADAAN'	=>	$base->getLang('Bayi Terlahir Dalam Keadaan'),
					'KEL1'	=>	$base->getLang('Laki-Laki'),
					'KEL2'	=>	$base->getLang('Perempuan'),
					'KEADAAN1'	=>	$base->getLang('Hidup'),
					'KEADAAN2'	=>	$base->getLang('Meninggal'),
					'KELAS'	=>	$base->getLang('Ruangan'),
					'BAYI_DETAIL'	=>	$base->getLang('Detail Bayi'),
					'GOL_DARAH'	=>	$base->getLang('Golongan Darah'),
					'PANJANG'	=>	$base->getLang('Panjang Bayi'),
					'BERAT'	=>	$base->getLang('Berat Bayi'),
					'NO_P'	=>	$base->getLang('No. Label'),
					'LKPL'	=>	$base->getLang('Lingkar Kepala'),
					'KEL_FISIK'	=>	$base->getLang('Kelainan Fisik'),
					'APGAR_SKOR'=>$base->getLang('Apgar Skor'),
					'SUBMIT'	=>	$base->getLang('Simpan'),
					'CANCEL'	=>	$base->getLang('Batal'),
					'REGPID'	=>	$this->get_var('regpid'),
					'PID'	=>	$this->get_var('pid'),
					'jenis kelamin belum dipilih'=>$base->getLang('jenis kelamin belum dipilih'),
					'Harap memilih kamar rawat'=>$base->getLang('Harap memilih kamar rawat'),
					'OBOID'	=>	'',
//					'OBOID'	=>	$base->dbGetOne("SELECT oboid FROM ob_order WHERE regpid=".$this->get_var('regpid')." AND is_born='t'"),
					'KAMAR_RUANG'	=>	$base->getLang('Kamar / Ruang'),
					'NO_TEMPAT_TIDUR'	=>	$base->getLang('No Tempat Tidur'),
					'LIHAT_KETERSEDIAAN_KAMAR_RAWAT'	=>	$base->getLang('Pilih Kamar Rawat'),
					'AKSI'	=>	'addnew',
					'SID'	=>	MYSID
					));
	}/*}}}*/

	function _fill_dynamic_assign_kelahiran($base,&$tpl)/*{{{*/		
	{
		$pid = $this->get_var('pid');
		$d = $this->get_var('d');		
		$m = $this->get_var('m');		
		$y = $this->get_var('y');
		if (!$d)
		{
//			$maxoboid = $base->dbGetOne("SELECT oboid FROM ob_order WHERE regpid=".@intval($this->get_var('regpid'))."");
//			$tgllahir = $base->dbGetOne("SELECT tgl_bersalin FROM ob_order WHERE regpid=".$this->get_var('regpid')." AND oboid=$maxoboid");
			$tgllahir = date('Y-m-d H:i:s',time());

			$d = substr($tgllahir,8,2);
			$m = substr($tgllahir,5,2);
			$y = substr($tgllahir,0,4);
		}		
		$hrid = $this->get_var('hrid');
		$nm_bayi = $this->get_var('nm_bayi');
		if (!$nm_bayi)
		{
			$nm_bayi = $base->dbGetOne("SELECT ('Bayi Ny.'||' '||name_real) AS nmbayi FROM person WHERE pid=$pid");
		}
		$nm_kel = $this->get_var('nm_kel');
		/*if (!$nm_kel)
		{
			$nm_kel = $base->dbGetOne("SELECT (myconcats(name_real,name_marga)) AS nmkel FROM person WHERE pid=$pid");
		}*/

		$sql_dokter = "SELECT nama,pid FROM list_dokter order by lower(nama)";
		$rs_dokter = $base->dbquery($sql_dokter);
		$vdokter = $rs_dokter->getMenu2('doctor_id',$this->get_var('doctor_id'),0,false,'class="textbox"',0);
		$tpl->assign('VDOKTER',$vdokter);
		
        $company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $city = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'city'");
		$ttl = $this->get_var('ttl', "$company, $city");
		#if (!$ttl) $ttl="Bogor Medical Center";
		
		$tgls = "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<input name=\"y\" class=\"textbox\" size=\"4\" maxlength\"4\" value=\"$y\">\r\n";
    $tpl->Assign('TGLLAHIR',$tgls);

		$sql = "SELECT (b.room_prefix||' '||b.room_nr) AS room_name,b.hrid,a.hcid FROM hotel_room b,hotel_class a WHERE a.class_name='Bayi' AND a.hcid=b.hcid ORDER BY b.hrid";
		$rs = $base->dbquery($sql);
		$tpl->assign('VKELAS',$rs->getMenu2('hrid',$hrid,false,false,0,'class="textbox"'));

		$ob_dat = $base->dbquery("SELECT is_born from ob_order where regpid='".$this->get_var('regpid')."'");

		($ob_dat->fields['is_born'] !='' && $ob_dat->fields['is_born'] =='t')? $check_y = 'checked' : $check_y ='';
		($ob_dat->fields['is_born'] !='' && $ob_dat->fields['is_born'] =='f')? $check_t = 'checked' : $check_t ='';
		
		$default_no_rm_mother = $this->get_medical_record_id($pid);
		
		//assign others
		$tpl->assign(array(
					'VNAME_BAYI'	=>	$nm_bayi,
					'VNM_KELUARGA'	=>	$nm_kel,
					'VTLAHIR'	=>	$ttl,
					'KEAD_T'=>$check_y,
					'KEAD_F'=>$check_t,
					'VGOL_DARAH'	=>	$this->get_var('gol_darah'),
					'VPANJANG'	=>	$this->get_var('panjang'),
					'VBERAT'	=>	$this->get_var('berat'),
					'VNO_P'	=>	$this->get_var('no_p', $default_no_rm_mother),
					'VLKPL'	=>	$this->get_var('lkpl'),
					'VKEL_FISIK'	=>	$this->get_var('kel_fisik'),
					'VAPGAR_SKOR'	=>	$this->get_var('apgar_skor'),
					
					// BEGIN HAEKAL 27 November 2007 : Riwayat Kehamilan dan Persalinan
					'VDADA'	=>	$this->get_var('ldada'),
					'VAPGAR_SKOR_5'	=>	$this->get_var('apgar_skor_5'),
					'VGESTASI'	=>	$this->get_var('gestasi'),
					'VPREG_G'	=>	$this->get_var('pregnant_g'),
					'VPREG_P'	=>	$this->get_var('pregnant_p'),
					'VPREG_A'	=>	$this->get_var('pregnant_a'),
					'preg_complication'	=>	$this->get_var('pregnant_complication'),
					'vprecentace'	=>	$this->get_var('precentace'),
					'VPARTUS'	=>	$this->get_var('partus'),
					'VPRATUS_COMPLICATION'	=>	$this->get_var('partus_complication'),
					'VPLACENTAWEIGHT'	=>	$this->get_var('placenta_weight'),
					'VPLACENTAMEASURE'	=>	$this->get_var('placenta_measure'),
					'VPLACENTAANOMALY'	=>	$this->get_var('placenta_anomaly'),
					// END HAEKAL 27 November 2007 : Riwayat Kehamilan dan Persalinan
					));
	}/*}}}*/

	function _fill_static_detailbayi($base,&$tpl)/*{{{*/
	{
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('Detail Bayi'),
					'TITLE_P'	=>	$base->getLang('Data Kelahiran'),
					'NAME_BAYI'	=>	$base->getLang('Nama Bayi'),
					'NM_KELUARGA'	=>	$base->getLang('Nama Keluarga'),
					'TTL'	=>	$base->getLang('Tempat, Tanggal Lahir'),
					'TGL'	=>	$base->getLang('Tanggal'),
					'JNS_KELAMIN'	=>	$base->getLang('Jenis Kelamin'),
					'KEADAAN2'	=>	$base->getLang('Bayi Terlahir Dalam Keadaan'),
					'KELAS'	=>	$base->getLang('Data Kondisi Tubuh'),
					'BUTTON1'	=>	$base->getLang('Tes Laboratorium'),
					'BUTTON2'	=>	$base->getLang('RRBBL'),
					'REGPID'	=>	$this->get_var('regpid'),
					'PID'	=>	$this->get_var('pid'),
					'PIDBAYI'	=>	$this->get_var('pidbayi'),
					'OBOID'	=>	$base->dbGetOne("SELECT oboid FROM ob_order WHERE regpid=".$this->get_var('regpid')." AND is_born='t'"),
					'KAMAR_RUANG'	=>	$base->getLang('Kamar / Ruang'),
					'NO_TEMPAT_TIDUR'	=>	$base->getLang('No Tempat Tidur'),
					'SID'	=>	MYSID,
					'PANJANG'	=>	$base->getLang('Panjang Bayi'),
					'BERAT'	=>	$base->getLang('Berat Bayi'),
					'LABEL'	=>	$base->getLang('No. Label'),
					'LK_KEPALA'	=>	$base->getLang('Lingkar Kepala'),
					'KEL_FISIK'	=>	$base->getLang('Kelainan Fisik'),
					'APGAR_SKOR'=>	$base->getLang('Apgar Skor'),
					
					'NM_DOKTER'		=>	$base->getLang('Dokter'),
					'GOL_DARAH'		=>	$base->getLang('Golongan Darah'),
					'NO_P'			=>	$base->getLang('No. Label'),
					'BAYI_DETAIL'	=>	$base->getLang('Detail Bayi'),
					));
	}/*}}}*/

	function _fill_dynamic_detailbayi($base,&$tpl)/*{{{*/		
	{		
		$d = new DateParse;
		$pidbayi = $this->get_var('pidbayi');
		$sql = "SELECT a.name_real, a.name_marga, a.birth_place, a.date_birth, a.sex
						, (SELECT name_real FROM person e WHERE e.pid=d.mompid) as name_family
						, get_doctor_name(z.doctor_id) as doctor, a.blood_group, c.bed_prefix 
						, b.room_prefix AS room,z.reg_status,c.hbid,d.* 
				FROM person a,regpatient z,hotel_bed c,hotel_room b,mom_child d 
				WHERE (a.pid=$pidbayi AND a.pid=z.pid and a.pid=d.childpid 
						AND z.current_bed_nr=c.hbid AND c.hrid=b.hrid)";
		$rs = $base->dbquery($sql);
				
		//assign others
		$tpl->assign(array(
					'VNAME_BAYI'	=>	$rs->fields['name_real'].' '.$rs->fields['name_marga'],
					'VNM_KELUARGA'	=>	$rs->fields['name_family'],
					'VTLAHIR'	=>	$rs->fields['birth_place'],
					'TGLLAHIR'	=>	$d->dbtstamp2string($rs->fields['date_birth']),
					'KEL'	=>	$base->getLang($this->get_sex($rs->fields['sex'])),
					'KEADAAN'	=>	($rs->fields['reg_status']=='dead')?'Meninggal':'Hidup',
					'ROOM'	=>	$rs->fields['room'],
					'BED'	=>	$rs->fields['hbid'],
					'VREGPID'	=>	$rs->fields['child_regpid'],
					'VPANJANG'	=>	$rs->fields['panjang'],
					'VBERAT'	=>	$rs->fields['berat'],
					'VLABEL'	=>	$rs->fields['peneng'],
					'VLK_KEPALA'	=>	$rs->fields['lk_kepala'],
					'VKEL_FISIK'	=> $rs->fields['kel_fisik'],
					'VAPGAR_SKOR'	=>	$rs->fields['apgar_skor'],
					
					/* ----- terdakwa : haekal ----- */
					'VDOKTER'		=>	$rs->fields['doctor'],
					'VDESC'			=>	$rs->fields['bed_prefix'],
					'VGOL_DARAH'	=>	$rs->fields['blood_group'],
					'VNO_P'			=>	$rs->fields['peneng'],
					'VDADA'			=>	$rs->fields['lk_dada'],
					'VAPGAR_SKOR_5'	=>	$rs->fields['apgar_skor_5'],
					'VGESTASI'		=>	$rs->fields['gestasi'],
					'VPREG_G'		=>	$rs->fields['preg_g'],
					'VPREG_P'		=>	$rs->fields['preg_p'],
					'VPREG_A'		=>	$rs->fields['preg_a'],
					'preg_complication'	=>	$rs->fields['pregnant_complication'],
					'vprecentace'	=>	$rs->fields['presentation'],
					'VPARTUS'		=>	$rs->fields['partus'],
					'VPRATUS_COMPLICATION'	=>	$rs->fields['partus_complication'],
					'VPLACENTAWEIGHT'		=>	$rs->fields['placenta_weight'],
					'VPLACENTAMEASURE'		=>	$rs->fields['placenta_measure'],
					'VPLACENTAANOMALY'		=>	$rs->fields['placenta_anomaly'],
					/* ----- terdakwa : haekal ----- */
					));
	}/*}}}*/

}
?>
