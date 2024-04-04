<?php

loadClass('dateparse');
class data_dasar extends Patient
{
  var $modname = 'new note';
	
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		$func = "sub_".$submenu;
		if(method_exists($this,$func))
		{
			return $this->$func($base);
		}
		else
		{
			//die("controller : no submenu '".$submenu."'");
			$this->sub_data_dasar($base);
			
		}
	} /*}}}*/
	
	function sub_data_dasar($base)
	{
		
		$tpl=$base->_get_tpl('dok_keperawatan_data_dasar_pengkajian.html');
  		$regpid = @intval($this->get_var('regpid'));
	  	$pid=intval($this->get_var('pid'));
	 	$d = new dateparse;
  
         $sql = "SELECT
            b.current_bed_nr,b.referrer_address,b.referrer_internal_dr,b.rdid,
            b.referrer_name,b.referrer_dr,b.reg_date,b.discharge_date,
            get_doctor_name(b.doctor_id) AS doctor,b.pid,
            c.sex,c.addr_str,c.kabupaten,c.ethnic_orig,c.religion,
            c.name_real,c.name_marga,AGE(cast(cast(c.date_birth as text) as timestamp)) as umurp,
            (SELECT d.room_prefix||' '||d.room_nr
             FROM hotel_room d,hotel_bed e
             WHERE d.hrid=e.hrid AND e.hbid=b.current_bed_nr) as room
            FROM regpatient b,person c
            WHERE
             b.regpid='{$regpid}' AND b.pid=c.pid";
        $rs = $base->dbquery($sql);


		
		$sql2 = "SELECT *
            FROM ops_data_dasar 
            WHERE
              regpid='{$regpid}'";
		//$base->db->debug = true; 
        $rs2 = $base->dbquery($sql2);
	  	//$base->db->debug = false; 
		if (!$rs2->EOF)
		{
			$tpl->Assign(array(
				'vmode'					=> 'edit',
				'voddid'				=> $rs2->fields['oddid'],
				'vsuhu'					=> $rs2->fields['suhu'],
				'vpernapasan'			=> $rs2->fields['pernapasan'],
				'vdenyutnadi'			=> $rs2->fields['denyutnadi'],
				'vtensi'				=> $rs2->fields['tensi'],
				'vreasonrs'				=> $rs2->fields['reasonrs'],
				'vpertumbuhan'			=> $rs2->fields['pertumbuhan'],
				'vlahirdi'				=> $rs2->fields['lahirdi'],
				'vlahir'				=> $rs2->fields['lahir'],
				'vanakke'				=> $rs2->fields['anakke'],
				'vlahirditolong'		=> $rs2->fields['lahirditolong'],
				'vkelainan'				=> $rs2->fields['kelainan'],
				'vimunisasidasar'		=> $rs2->fields['imunisasidasar'],
				'vimunisasiulang'		=> $rs2->fields['imunisasiulang'],
				'vperkembangan'			=> $rs2->fields['perkembangan'],
				'vbalikbadan'			=> $rs2->fields['balikbadan'],
				'vduduk'				=> $rs2->fields['duduk'],
				'vberjalan'				=> $rs2->fields['berjalan'],
				'vberdiri'				=> $rs2->fields['berdiri'],
				'vmengoceh'				=> $rs2->fields['mengoceh'],
				'vberbicara'			=> $rs2->fields['berbicara'],
				'vmerangkak'			=> $rs2->fields['merangkak'],
				'vsiklusmens'			=> $rs2->fields['siklusmens'],
				'vlamamens'				=> $rs2->fields['lamamens'],
				'vmasalahmens'			=> $rs2->fields['masalahmens'],
				'vmensakhir'			=> $rs2->fields['mensakhir'],
				'vauskultasi'			=> $rs2->fields['auskultasi'],
				'vpalpasi'				=> $rs2->fields['palpasi'],
				'vpresentasi'			=> $rs2->fields['resentasi'],
				'vmasukpap'				=> $rs2->fields['masukpap'],
				'vpergerakan'			=> $rs2->fields['pergerakan'],
				'vposisi'				=> $rs2->fields['posisi'],
				'vumurhamil'			=> $rs2->fields['umurhamil'],
				'vmasalahhamil'			=> $rs2->fields['masalahhamil'],
				'vprilakunonverbal'		=> $rs2->fields['prilakunonverbal'],
				'vprilakuverbal'		=> $rs2->fields['prilakuverbal'],
				'vkeadaanemosi'			=> $rs2->fields['keadaanemosi'],
				'vmasalahemosi'			=> $rs2->fields['masalahemosi'],
				'vkomunikasisosial'		=> $rs2->fields['komunikasisosial'],
				'vhuboranglain'			=> $rs2->fields['huboranglain'],
				'vlingkungankeluarga'	=> $rs2->fields['lingkungankeluarga'],
				'voranglainberarti'		=> $rs2->fields['oranglainberarti'],
				'voranglainpelindung'	=> $rs2->fields['oranglainpelindung'],
				'vlingkungantinggal'	=> $rs2->fields['lingkungantinggal'],
				'vlingkungankerja'		=> $rs2->fields['lingkungankerja'],
				'vmasalahsosial'		=> $rs2->fields['masalahsosial'],
				'vagama'				=> $rs2->fields['agama'],
				'vibadah'				=> $rs2->fields['ibadah'],
				'vkeyakinanpenyembuhan'	=> $rs2->fields['keyakinanpenyembuhan'],
				'vdiagnosismedik'		=> $rs2->fields['diagnosismedik'],
				'vpemeriksaandiagnostik'=> $rs2->fields['pemeriksaandiagnostik'],
				'vlaboratorium'			=> $rs2->fields['laboratorium'],
				'vrontgen'				=> $rs2->fields['rontgen'],
				'vekg'					=> $rs2->fields['ekg'],
				'vterapimedik'			=> $rs2->fields['terapimedik'],
				'votherremark'			=> $rs2->fields['otherremark'],
				'vpernapasanmelalui' 	=> $rs2->fields['pernapasanmelalui'],
				'vmasalahpernapasan' 	=> $rs2->fields['masalahpernapasan'],
				'vjenismakan' 			=> $rs2->fields['jenismakan'],
				'vmakan' 				=> $rs2->fields['makan'],
				'vmasalahmakan' 		=> $rs2->fields['masalahmakan'],
				'vjenisminum' 			=> $rs2->fields['jenisminum'],
				'vbanyakminum' 			=> $rs2->fields['banyakminum'],
				'vmasalahminum' 		=> $rs2->fields['masalahminum'],
				'vwarnakulit' 			=> $rs2->fields['warnakulit'],
				'vturgorkulit' 			=> $rs2->fields['turgorkulit'],
				'vtexturekulit' 		=> $rs2->fields['texturekulit'],
				'vmasalahkulit' 		=> $rs2->fields['masalahkulit'],
				'vmasalahkebersihankulit' => $rs2->fields['masalahkebersihankulit'],
				'vkebersihankulit' 		=> $rs2->fields['kebersihankulit'],
				'vmulutgigi' 			=> $rs2->fields['mulutgigi'],
				'vmasalahmulutgigi' 	=> $rs2->fields['masalahmulutgigi'],
				'vrambutkuku' 			=> $rs2->fields['rambutkuku'],
				'vmasalahrambutkuku' 	=> $rs2->fields['masalahrambutkuku'],
				'vindra' 				=> $rs2->fields['indra'],
				'vmasalahindra' 		=> $rs2->fields['masalahindra'],
				'vcarajalan' 			=> $rs2->fields['carajalan'],
				'vreflekgerak' 			=> $rs2->fields['reflekgerak'],
				'vmasalahrekreasi' 		=> $rs2->fields['masalahrekreasi'],
				'vrekreasi' 			=> $rs2->fields['rekreasi'],
				'anakdapat1'			=> ($rs2->fields['anakdapat']=='1') ? 'checked' : '',
				'anakdapat2'			=> ($rs2->fields['anakdapat']=='2') ? 'checked' : '',
				'anakdapat3'			=> ($rs2->fields['anakdapat']=='3') ? 'checked' : '',
				'jawaban_imunisasidasarcheck'  => ($rs2->fields['is_imunisasidasar']=='t') ? 'checked' : '',
				'jawaban_imunisasiulangcheck'  => ($rs2->fields['is_imunisasiulang'] =='t') ? 'checked' : '',
				'is_finishyes'  => ($rs2->fields['is_finish']=='t') ? 'checked' : '',
				'is_finishno'   => ($rs2->fields['is_finish'] =='f') ? 'checked' : '',
				'shift'			=> $rs2->fields['shift'],
				
			));
			
			
			$sql3 = "SELECT *
				FROM regpatient 
				WHERE
				  regpid='{$regpid}' and is_discharged = 'false'";
			//$base->db->debug = true; 
			$rs3 = $base->dbquery($sql3);
			
	    	if ($rs2->fields['is_finish']=='t' or $rs3->EOF)
			{
				$disable = 'disabled';
			}
			else
			{
				$disable = '';
			}
		
		}
		else
		{
				$tpl->Assign(array(
				'vmode'			=> 'add',
				'vsuhu'			=> '',
				'vpernapasan'	=> '',
				'vdenyutnadi'	=> '',
				'vtensi'		=> '',
				'vreasonrs'		=> '',
				'vpertumbuhan'	=> '',
				'vlahirdi'		=> '',
				'vlahir'		=> '',
				'vanakke'		=> '',
				'vlahirditolong'=> '',
				'vkelainan'		=> '',
				'vimunisasidasar'=> '',
				'vimunisasiulang'=> '',
				'vperkembangan'	=> '',
				'vbalikbadan'	=> '',
				'vduduk'		=> '',
				'vberjalan'		=> '',
				'vberdiri'		=> '',
				'vmengoceh'		=> '',
				'vberbicara'		=> '',
				'vmerangkak'		=> '',
				'vsiklusmens'		=> '',
				'vlamamens'		=> '',
				'vmasalahmens'		=> '',
				'vmensakhir'		=> '',
				'vauskultasi'		=> '',
				'vpalpasi'		=> '',
				'vpresentasi'		=> '',
				'vmasukpap'		=> '',
				'vpergerakan'		=> '',
				'vposisi'		=> '',
				'vumurhamil'		=> '',
				'vmasalahhamil'		=> '',
				'vprilakunonverbal'		=> '',
				'vprilakuverbal'		=> '',
				'vkeadaanemosi'		=> '',
				'vmasalahemosi'		=> '',
				'vkomunikasisosial'		=> '',
				'vhuboranglain'		=> '',
				'vlingkungankeluarga'		=> '',
				'voranglainberarti'		=> '',
				'voranglainpelindung'		=> '',
				'vlingkungantinggal'		=> '',
				'vlingkungankerja'		=> '',
				'vmasalahsosial'		=> '',
				'vagama'		=> '',
				'vibadah'		=> '',
				'vkeyakinanpenyembuhan'		=> '',
				'vdiagnosismedik'		=> '',
				'vpemeriksaandiagnostik'		=> '',
				'vlaboratorium'		=> '',
				'vrontgen'		=> '',
				'vekg'		=> '',
				'vterapimedik'		=> '',
				'votherremark'		=> '',
				'vpernapasanmelalui' => '',
				'vmasalahpernapasan' => '',
				'vjenismakan' => '',
				'vmakan' => '',
				'vmasalahmakan' => '',
				'vjenisminum' => '',
				'vbanyakminum' => '',
				'vmasalahminum' => '',
				'vwarnakulit' => '',
				'vturgorkulit' => '',
				'vtexturekulit' => '',
				'vmasalahkulit' => '',
				'vmasalahkebersihankulit' => '',
				'vkebersihankulit' => '',
				'vmulutgigi' => '',
				'vmasalahmulutgigi' => '',
				'vrambutkuku' => '',
				'vmasalahrambutkuku' => '',
				'vindra' => '',
				'vmasalahindra' => '',
				'vcarajalan' => '',
				'vreflekgerak' => '',
				'vmasalahrekreasi' => '',
				'vrekreasi' => '',
			));
		}
		
		$tpl->Assign(array(
				'VNAMA'   => ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'],
				'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
				'VUMUR'   => str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp'])))),
				'VLANTAI' => $rs->fields['room'],
				'VJK'     => $this->get_sex($rs->fields['sex']),
				'VTGLIN'  => $d->dbtstamp2string($rs->fields['reg_date']),
				'VTGLOUT' => $d->dbtstamp2string($rs->fields['discharge_date']),
				'VSK'     => $rs->fields['ethnic_orig'],
				'VAGAMA'  => $rs->fields['religion'],
				'ICON'   => 'patient_report.gif',
				'JUDUL'  => $base->getLang('Form Data Dasar / Ringkasan Pengkajian'),
				'ERRMSG' => $this->errormsg,
				'REGPID' => $regpid,
				'RRPID'  => $rrppid,
				'PID'    => $pid,
				'VDOCTOR'=> $rs->fields['doctor'],
				'vmrn'	 => $rs->fields['pid'],
				'vregpid' => $regpid,
				'Data_dasar'=>$base->getLang('Data Dasar / Ringkasan Pengkajian'),
				'Nama_Lengkap'=>$base->getLang('Nama lengkap'),
				'Umur'			=>$base->getLang('Umur'),
				'Jenis_Kelamin'	=>$base->getLang('Jenis Kelamin'),
				'Suku_Bangsa'	=>$base->getLang('Suku'),
				'Agama'			=>$base->getLang('Agama'),
				'Alamat'		=>$base->getLang('Alamat'),
				'No.Rekam_Medis'=>$base->getLang('No. rekam medis'),
				'Ruang/Lantai'	=>$base->getLang('Ruang/Lantai'),
				'Tgl.Masuk'		=>$base->getLang('Tanggal Masuk'),
				'Tgl.Keluar'	=>$base->getLang('Tanggal Keluar'),
				'Dokter'		=>$base->getLang('Dokter'),
				'v_button'		=>$base->getLang('simpan'),
				'CANCEL'		=>$base->getLang('batal'),
				'VDISABLE'		=> $disable,
				'VADDR'			=> $rs->fields['addr_str'],
		));
		
		$this->tpl=$tpl;
	  
	  }/*}}}*/
	
	function sub_add_datadasar($base)
	{
		$mrn = $this->P['mrn'];
		$created_id =  $_SESSION['userdata']->pid;
		$regpid=  $this->P['regpid'];
		$tgl = Date('Y-m-d H:i:s');	
		$mode = $this->P['mode'];
		
		$rec["regpid"]			= $regpid;	
  		$rec["suhu"]			= $this->P['suhu'];	
  		$rec["denyutnadi"]		= $this->P['denyutnadi'];	
  		$rec["pernapasan"]		= $this->P['pernapasan'];	
  		$rec["tensi"]			= $this->P['tensi'];	
  		$rec["reasonrs"]		= $this->P['reasonrs'];		
  		$rec["pertumbuhan"]		= $this->P['pertumbuhan'];	
  		$rec["lahirdi"]			= $this->P['lahirdi'];		
 		$rec["lahir"]			= $this->P['lahir'];		
  		$rec["anakke"]			= $this->P['anakke'];	
  		$rec["lahirditolong"]	= $this->P['lahirditolong'];	
  		$rec["kelainan"]		= $this->P['kelainan'];		
  		$rec["anakdapat"]		= $this->P['anakdapat'];	
 		$rec["imunisasidasar"]	= $this->P['imunisasidasar'];	
  		$rec["is_imunisasidasar"]	= $this->P['datemovement'];	
 		$rec["imunisasiulang"]	= $this->P['imunisasiulang'];
  		$rec["is_imunisasiulang "]	= $this->P['datemovement'];	
  		$rec["perkembangan"]	= $this->P['perkembangan'];	
	  	$rec["balikbadan"]		= $this->P['balikbadan'];	
  		$rec["duduk"]			= $this->P['duduk'];	
  		$rec["berjalan"]		= $this->P['berjalan'];		
  		$rec["berdiri"]		= $this->P['berdiri'];	
  		$rec["mengoceh"]	= $this->P['mengoceh'];		
  		$rec["berbicara"]	= $this->P['berbicara'];		
  		$rec["merangkak"]	= $this->P['merangkak'];		
  		$rec["siklusmens"]	= $this->P['siklusmens'];		
  		$rec["lamamens"]	= $this->P['lamamens'];		
  		$rec["masalahmens"]	= $this->P['masalahmens'];	
  		$rec["mensakhir"]	= $this->P['mensakhir'];			
  		$rec["auskultasi"]	= $this->P['auskultasi'];			
  		$rec["palpasi"]		= $this->P['palpasi'];		
  		$rec["presentasi"]	= $this->P['presentasi'];			
  		$rec["masukpap"]	= $this->P['masukpap'];			
  		$rec["pergerakan"]	= $this->P['pergerakan'];			
  		$rec["posisi"]	= $this->P['posisi'];		
  		$rec["umurhamil"]	= $this->P['umurhamil'];		
  		$rec["masalahhamil"]	= $this->P['masalahhamil'];		
  		$rec["prilakunonverbal"]= $this->P['prilakunonverbal'];			
  		$rec["prilakuverbal"]	= $this->P['prilakuverbal'];		 	
  		$rec["keadaanemosi"]	= $this->P['keadaanemosi'];			
  		$rec["masalahemosi"]	= $this->P['masalahemosi'];			
  		$rec["komunikasisosial"]= $this->P['komunikasisosial'];			
  		$rec["huboranglain"]	= $this->P['huboranglain'];			
  		$rec["lingkungankeluarga"]	= $this->P['lingkungankeluarga'];		
  		$rec["oranglainberarti"]	= $this->P['oranglainberarti'];		
  		$rec["oranglainpelindung"]	= $this->P['oranglainpelindung'];		
  		$rec["lingkungantinggal"]	= $this->P['lingkungantinggal'];	
  		$rec["lingkungankerja"]	= $this->P['lingkungankerja'];	
  		$rec["masalahsosial"]	= $this->P['masalahsosial'];		
  		$rec["agama"]			= $this->P['agama'];		
  		$rec["ibadah"]			= $this->P['ibadah'];	
  		$rec["keyakinanpenyembuhan"]	= $this->P['keyakinanpenyembuhan'];		
  		$rec["diagnosismedik"]	= $this->P['diagnosismedik'];	
  		$rec["pemeriksaandiagnostik"]	= $this->P['pemeriksaandiagnostik'];	
  		$rec["laboratorium"]	= $this->P['laboratorium'];		
  		$rec["rontgen"]			= $this->P['rontgen'];	
  		$rec["ekg"]				= $this->P['ekg'];	
  		$rec["terapimedik"]		= $this->P['terapimedik'];		
  		$rec["otherremark"]		= $this->P['otherremark'];	
  		$rec["pernapasanmelalui"]	= $this->P['pernapasanmelalui'];	
  		$rec["masalahpernapasan"]	= $this->P['masalahpernapasan'];	
  		$rec["jenismakan"]		= $this->P['jenismakan'];	
  		$rec["makan"]			= $this->P['makan'];	
  		$rec["masalahmakan"]	= $this->P['masalahmakan'];	
  		$rec["jenisminum"]		= $this->P['jenisminum'];	
  		$rec["banyakminum"]		= $this->P['banyakminum'];	
  		$rec["masalahminum"]	= $this->P['masalahminum'];	
  		$rec["warnakulit"]		= $this->P['warnakulit'];	
  		$rec["turgorkulit"]		= $this->P['turgorkulit'];	
  		$rec["texturekulit"]	= $this->P['texturekulit'];	
  		$rec["masalahkulit"]	= $this->P['masalahkulit'];
  		$rec["masalahkebersihankulit"]	= $this->P['masalahkebersihankulit'];
  		$rec["kebersihankulit"]	= $this->P['kebersihankulit'];	
  		$rec["mulutgigi"]		= $this->P['mulutgigi'];	
  		$rec["masalahmulutgigi"]	= $this->P['masalahmulutgigi'];
  		$rec["rambutkuku"]		= $this->P['rambutkuku'];	
  		$rec["masalahrambutkuku"]	= $this->P['masalahrambutkuku'];
  		$rec["indra"]			= $this->P['indra'];	
  		$rec["masalahindra"]	= $this->P['masalahindra'];
  		$rec["carajalan"]		= $this->P['carajalan'];	
  		$rec["reflekgerak"]		= $this->P['reflekgerak'];	
  		$rec["masalahrekreasi"]  = $this->P['masalahrekreasi'];
  		$rec["rekreasi"]  		= $this->P['rekreasi'];
  		$rec["is_imunisasidasar"]  = ($this->P['imunisasidasarcheck']=='t') ? 't' : 'f';
		$rec["is_imunisasiulang"]  = ($this->P['imunisasiulangcheck']=='t') ? 't' : 'f';
		$rec["is_finish"]  = ($this->P['is_finish']=='true') ? 't' : 'f';
		$rec["shift"]  			= $this->P['shift'];
  		
			
		
		if($mode == 'edit')
		{
			
			$rec["update_id"]		= $created_id;
  			$rec["update_date"] 	= $tgl;
			$sql = "SELECT * FROM ops_data_dasar WHERE oddid =". $this->P['oddid'];
			
			$base->debug=true;
			$rs = $base->db->Execute($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $rec);
			
		}
		else
		{
			$rec["create_id"]		= $created_id;
  			$rec["create_date"] 	= $tgl;
			$rec["update_id"]		= $created_id;
  			$rec["update_date"] 	= $tgl;
			$sql = "SELECT * FROM ops_data_dasar WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $rec);
			$base->debug=false;
		}
		if ($rs)
		{
			$base->db->commitTrans();
		}
		else
		{
			$emsg = $base->db->errormsg();
			$base->db->rollBackTrans();
		}
		$base->kcfg['soft_error'] = true;
		$rs = $base->dbquery($newsql);
		$base->kcfg['soft_error'] = false;
	
			//if error ...
			if ($rs == FALSE){
				//$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
				die("<script language>alert('".$base->db->errormsg()."');</script>");
			 	return;
			}
		  else
		  {
			//die();
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=patient_data_dasar&page=pengkajian&regpid=".$regpid."&pid=".$mrn."&".MYSID."');</script>");
		  }
    $this->tpl = $tpl;
	}
	
	function sub_data_dasar_kajian_dewasa($base)
	{
		
		$tpl=$base->_get_tpl('dok_keperawatan_kajian_pasien_dewasa.html');
  		$regpid = @intval($this->get_var('regpid'));
	  	$pid=intval($this->get_var('pid'));
	 	$d = new dateparse;
  
         $sql = "SELECT
            b.current_bed_nr,b.referrer_address,b.referrer_internal_dr,b.rdid,
            b.referrer_name,b.referrer_dr,b.reg_date,b.discharge_date,
            get_doctor_name(b.doctor_id) AS doctor,b.pid,
            c.sex,c.addr_str,c.kabupaten,c.ethnic_orig,c.religion,
            c.name_real,c.name_marga,AGE(cast(cast(c.date_birth as text) as timestamp)) as umurp,
            (SELECT d.room_prefix||' '||d.room_nr
             FROM hotel_room d,hotel_bed e
             WHERE d.hrid=e.hrid AND e.hbid=b.current_bed_nr) as room
            FROM regpatient b,person c
            WHERE
             b.regpid='{$regpid}' AND b.pid=c.pid";
        $rs = $base->dbquery($sql);


		
		$sql2 = "SELECT *
            FROM ops_data_dasar 
            WHERE
              regpid='{$regpid}'";
		//$base->db->debug = true; 
        $rs2 = $base->dbquery($sql2);
	  	//$base->db->debug = false; 
		if (!$rs2->EOF)
		{
			$tpl->Assign(array(
				'vmode'					=> 'edit',
				'voddid'				=> $rs2->fields['oddid'],
				'vsuhu'					=> $rs2->fields['suhu'],
				'vpernapasan'			=> $rs2->fields['pernapasan'],
				'vdenyutnadi'			=> $rs2->fields['denyutnadi'],
				'vtensi'				=> $rs2->fields['tensi'],
				'vreasonrs'				=> $rs2->fields['reasonrs'],
				'vpertumbuhan'			=> $rs2->fields['pertumbuhan'],
				'vlahirdi'				=> $rs2->fields['lahirdi'],
				'vlahir'				=> $rs2->fields['lahir'],
				'vanakke'				=> $rs2->fields['anakke'],
				'vlahirditolong'		=> $rs2->fields['lahirditolong'],
				'vkelainan'				=> $rs2->fields['kelainan'],
				'vimunisasidasar'		=> $rs2->fields['imunisasidasar'],
				'vimunisasiulang'		=> $rs2->fields['imunisasiulang'],
				'vperkembangan'			=> $rs2->fields['perkembangan'],
				'vbalikbadan'			=> $rs2->fields['balikbadan'],
				'vduduk'				=> $rs2->fields['duduk'],
				'vberjalan'				=> $rs2->fields['berjalan'],
				'vberdiri'				=> $rs2->fields['berdiri'],
				'vmengoceh'				=> $rs2->fields['mengoceh'],
				'vberbicara'			=> $rs2->fields['berbicara'],
				'vmerangkak'			=> $rs2->fields['merangkak'],
				'vsiklusmens'			=> $rs2->fields['siklusmens'],
				'vlamamens'				=> $rs2->fields['lamamens'],
				'vmasalahmens'			=> $rs2->fields['masalahmens'],
				'vmensakhir'			=> $rs2->fields['mensakhir'],
				'vauskultasi'			=> $rs2->fields['auskultasi'],
				'vpalpasi'				=> $rs2->fields['palpasi'],
				'vpresentasi'			=> $rs2->fields['resentasi'],
				'vmasukpap'				=> $rs2->fields['masukpap'],
				'vpergerakan'			=> $rs2->fields['pergerakan'],
				'vposisi'				=> $rs2->fields['posisi'],
				'vumurhamil'			=> $rs2->fields['umurhamil'],
				'vmasalahhamil'			=> $rs2->fields['masalahhamil'],
				'vprilakunonverbal'		=> $rs2->fields['prilakunonverbal'],
				'vprilakuverbal'		=> $rs2->fields['prilakuverbal'],
				'vkeadaanemosi'			=> $rs2->fields['keadaanemosi'],
				'vmasalahemosi'			=> $rs2->fields['masalahemosi'],
				'vkomunikasisosial'		=> $rs2->fields['komunikasisosial'],
				'vhuboranglain'			=> $rs2->fields['huboranglain'],
				'vlingkungankeluarga'	=> $rs2->fields['lingkungankeluarga'],
				'voranglainberarti'		=> $rs2->fields['oranglainberarti'],
				'voranglainpelindung'	=> $rs2->fields['oranglainpelindung'],
				'vlingkungantinggal'	=> $rs2->fields['lingkungantinggal'],
				'vlingkungankerja'		=> $rs2->fields['lingkungankerja'],
				'vmasalahsosial'		=> $rs2->fields['masalahsosial'],
				'vagama'				=> $rs2->fields['agama'],
				'vibadah'				=> $rs2->fields['ibadah'],
				'vkeyakinanpenyembuhan'	=> $rs2->fields['keyakinanpenyembuhan'],
				'vdiagnosismedik'		=> $rs2->fields['diagnosismedik'],
				'vpemeriksaandiagnostik'=> $rs2->fields['pemeriksaandiagnostik'],
				'vlaboratorium'			=> $rs2->fields['laboratorium'],
				'vrontgen'				=> $rs2->fields['rontgen'],
				'vekg'					=> $rs2->fields['ekg'],
				'vterapimedik'			=> $rs2->fields['terapimedik'],
				'votherremark'			=> $rs2->fields['otherremark'],
				'vpernapasanmelalui' 	=> $rs2->fields['pernapasanmelalui'],
				'vmasalahpernapasan' 	=> $rs2->fields['masalahpernapasan'],
				'vjenismakan' 			=> $rs2->fields['jenismakan'],
				'vmakan' 				=> $rs2->fields['makan'],
				'vmasalahmakan' 		=> $rs2->fields['masalahmakan'],
				'vjenisminum' 			=> $rs2->fields['jenisminum'],
				'vbanyakminum' 			=> $rs2->fields['banyakminum'],
				'vmasalahminum' 		=> $rs2->fields['masalahminum'],
				'vwarnakulit' 			=> $rs2->fields['warnakulit'],
				'vturgorkulit' 			=> $rs2->fields['turgorkulit'],
				'vtexturekulit' 		=> $rs2->fields['texturekulit'],
				'vmasalahkulit' 		=> $rs2->fields['masalahkulit'],
				'vmasalahkebersihankulit' => $rs2->fields['masalahkebersihankulit'],
				'vkebersihankulit' 		=> $rs2->fields['kebersihankulit'],
				'vmulutgigi' 			=> $rs2->fields['mulutgigi'],
				'vmasalahmulutgigi' 	=> $rs2->fields['masalahmulutgigi'],
				'vrambutkuku' 			=> $rs2->fields['rambutkuku'],
				'vmasalahrambutkuku' 	=> $rs2->fields['masalahrambutkuku'],
				'vindra' 				=> $rs2->fields['indra'],
				'vmasalahindra' 		=> $rs2->fields['masalahindra'],
				'vcarajalan' 			=> $rs2->fields['carajalan'],
				'vreflekgerak' 			=> $rs2->fields['reflekgerak'],
				'vmasalahrekreasi' 		=> $rs2->fields['masalahrekreasi'],
				'vrekreasi' 			=> $rs2->fields['rekreasi'],
				'anakdapat1'			=> ($rs2->fields['anakdapat']=='1') ? 'checked' : '',
				'anakdapat2'			=> ($rs2->fields['anakdapat']=='2') ? 'checked' : '',
				'anakdapat3'			=> ($rs2->fields['anakdapat']=='3') ? 'checked' : '',
				'jawaban_imunisasidasarcheck'  => ($rs2->fields['is_imunisasidasar']=='t') ? 'checked' : '',
				'jawaban_imunisasiulangcheck'  => ($rs2->fields['is_imunisasiulang'] =='t') ? 'checked' : '',
				'is_finishyes'  => ($rs2->fields['is_finish']=='t') ? 'checked' : '',
				'is_finishno'   => ($rs2->fields['is_finish'] =='f') ? 'checked' : '',
				'shift'			=> $rs2->fields['shift'],
				
			));
			
			
			$sql3 = "SELECT *
				FROM regpatient 
				WHERE
				  regpid='{$regpid}' and is_discharged = 'false'";
			//$base->db->debug = true; 
			$rs3 = $base->dbquery($sql3);
			
	    	if ($rs2->fields['is_finish']=='t' or $rs3->EOF)
			{
				$disable = 'disabled';
			}
			else
			{
				$disable = '';
			}
		
		}
		else
		{
				$tpl->Assign(array(
				'vmode'			=> 'add',
				'vsuhu'			=> '',
				'vpernapasan'	=> '',
				'vdenyutnadi'	=> '',
				'vtensi'		=> '',
				'vreasonrs'		=> '',
				'vpertumbuhan'	=> '',
				'vlahirdi'		=> '',
				'vlahir'		=> '',
				'vanakke'		=> '',
				'vlahirditolong'=> '',
				'vkelainan'		=> '',
				'vimunisasidasar'=> '',
				'vimunisasiulang'=> '',
				'vperkembangan'	=> '',
				'vbalikbadan'	=> '',
				'vduduk'		=> '',
				'vberjalan'		=> '',
				'vberdiri'		=> '',
				'vmengoceh'		=> '',
				'vberbicara'		=> '',
				'vmerangkak'		=> '',
				'vsiklusmens'		=> '',
				'vlamamens'		=> '',
				'vmasalahmens'		=> '',
				'vmensakhir'		=> '',
				'vauskultasi'		=> '',
				'vpalpasi'		=> '',
				'vpresentasi'		=> '',
				'vmasukpap'		=> '',
				'vpergerakan'		=> '',
				'vposisi'		=> '',
				'vumurhamil'		=> '',
				'vmasalahhamil'		=> '',
				'vprilakunonverbal'		=> '',
				'vprilakuverbal'		=> '',
				'vkeadaanemosi'		=> '',
				'vmasalahemosi'		=> '',
				'vkomunikasisosial'		=> '',
				'vhuboranglain'		=> '',
				'vlingkungankeluarga'		=> '',
				'voranglainberarti'		=> '',
				'voranglainpelindung'		=> '',
				'vlingkungantinggal'		=> '',
				'vlingkungankerja'		=> '',
				'vmasalahsosial'		=> '',
				'vagama'		=> '',
				'vibadah'		=> '',
				'vkeyakinanpenyembuhan'		=> '',
				'vdiagnosismedik'		=> '',
				'vpemeriksaandiagnostik'		=> '',
				'vlaboratorium'		=> '',
				'vrontgen'		=> '',
				'vekg'		=> '',
				'vterapimedik'		=> '',
				'votherremark'		=> '',
				'vpernapasanmelalui' => '',
				'vmasalahpernapasan' => '',
				'vjenismakan' => '',
				'vmakan' => '',
				'vmasalahmakan' => '',
				'vjenisminum' => '',
				'vbanyakminum' => '',
				'vmasalahminum' => '',
				'vwarnakulit' => '',
				'vturgorkulit' => '',
				'vtexturekulit' => '',
				'vmasalahkulit' => '',
				'vmasalahkebersihankulit' => '',
				'vkebersihankulit' => '',
				'vmulutgigi' => '',
				'vmasalahmulutgigi' => '',
				'vrambutkuku' => '',
				'vmasalahrambutkuku' => '',
				'vindra' => '',
				'vmasalahindra' => '',
				'vcarajalan' => '',
				'vreflekgerak' => '',
				'vmasalahrekreasi' => '',
				'vrekreasi' => '',
			));
		}
		
		$tpl->Assign(array(
				'VNAMA'   => ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'],
				'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
				'VUMUR'   => str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp'])))),
				'VLANTAI' => $rs->fields['room'],
				'VJK'     => $this->get_sex($rs->fields['sex']),
				'VTGLIN'  => $d->dbtstamp2string($rs->fields['reg_date']),
				'VTGLOUT' => $d->dbtstamp2string($rs->fields['discharge_date']),
				'VSK'     => $rs->fields['ethnic_orig'],
				'VAGAMA'  => $rs->fields['religion'],
				'ICON'   => 'patient_report.gif',
				'JUDUL'  => $base->getLang('Form Data Dasar / Ringkasan Pengkajian'),
				'ERRMSG' => $this->errormsg,
				'REGPID' => $regpid,
				'RRPID'  => $rrppid,
				'PID'    => $pid,
				'VDOCTOR'=> $rs->fields['doctor'],
				'vmrn'	 => $rs->fields['pid'],
				'vregpid' => $regpid,
				'Data_dasar'=>$base->getLang('Data Dasar / Ringkasan Pengkajian'),
				'Nama_Lengkap'=>$base->getLang('Nama lengkap'),
				'Umur'			=>$base->getLang('Umur'),
				'Jenis_Kelamin'	=>$base->getLang('Jenis Kelamin'),
				'Suku_Bangsa'	=>$base->getLang('Suku'),
				'Agama'			=>$base->getLang('Agama'),
				'Alamat'		=>$base->getLang('Alamat'),
				'No.Rekam_Medis'=>$base->getLang('No. rekam medis'),
				'Ruang/Lantai'	=>$base->getLang('Ruang/Lantai'),
				'Tgl.Masuk'		=>$base->getLang('Tanggal Masuk'),
				'Tgl.Keluar'	=>$base->getLang('Tanggal Keluar'),
				'Dokter'		=>$base->getLang('Dokter'),
				'v_button'		=>$base->getLang('simpan'),
				'CANCEL'		=>$base->getLang('batal'),
				'VDISABLE'		=> $disable,
				'VADDR'			=> $rs->fields['addr_str'],
		));
		
		$this->tpl=$tpl;
	  
	  }/*}}}*/
	  
	function sub_data_dasar_kajian_anak($base)
	{
		
		$tpl=$base->_get_tpl('dok_keperawatan_kajian_pasien_anak.html');
  		$regpid = @intval($this->get_var('regpid'));
	  	$pid=intval($this->get_var('pid'));
	 	$d = new dateparse;
  
         $sql = "SELECT
            b.current_bed_nr,b.referrer_address,b.referrer_internal_dr,b.rdid,
            b.referrer_name,b.referrer_dr,b.reg_date,b.discharge_date,
            get_doctor_name(b.doctor_id) AS doctor,b.pid,
            c.sex,c.addr_str,c.kabupaten,c.ethnic_orig,c.religion,
            c.name_real,c.name_marga,AGE(cast(cast(c.date_birth as text) as timestamp)) as umurp,
            (SELECT d.room_prefix||' '||d.room_nr
             FROM hotel_room d,hotel_bed e
             WHERE d.hrid=e.hrid AND e.hbid=b.current_bed_nr) as room
            FROM regpatient b,person c
            WHERE
             b.regpid='{$regpid}' AND b.pid=c.pid";
        $rs = $base->dbquery($sql);


		
		$sql2 = "SELECT *
            FROM ops_data_dasar 
            WHERE
              regpid='{$regpid}'";
		//$base->db->debug = true; 
        $rs2 = $base->dbquery($sql2);
	  	//$base->db->debug = false; 
		if (!$rs2->EOF)
		{
			$tpl->Assign(array(
				'vmode'					=> 'edit',
				'voddid'				=> $rs2->fields['oddid'],
				'vsuhu'					=> $rs2->fields['suhu'],
				'vpernapasan'			=> $rs2->fields['pernapasan'],
				'vdenyutnadi'			=> $rs2->fields['denyutnadi'],
				'vtensi'				=> $rs2->fields['tensi'],
				'vreasonrs'				=> $rs2->fields['reasonrs'],
				'vpertumbuhan'			=> $rs2->fields['pertumbuhan'],
				'vlahirdi'				=> $rs2->fields['lahirdi'],
				'vlahir'				=> $rs2->fields['lahir'],
				'vanakke'				=> $rs2->fields['anakke'],
				'vlahirditolong'		=> $rs2->fields['lahirditolong'],
				'vkelainan'				=> $rs2->fields['kelainan'],
				'vimunisasidasar'		=> $rs2->fields['imunisasidasar'],
				'vimunisasiulang'		=> $rs2->fields['imunisasiulang'],
				'vperkembangan'			=> $rs2->fields['perkembangan'],
				'vbalikbadan'			=> $rs2->fields['balikbadan'],
				'vduduk'				=> $rs2->fields['duduk'],
				'vberjalan'				=> $rs2->fields['berjalan'],
				'vberdiri'				=> $rs2->fields['berdiri'],
				'vmengoceh'				=> $rs2->fields['mengoceh'],
				'vberbicara'			=> $rs2->fields['berbicara'],
				'vmerangkak'			=> $rs2->fields['merangkak'],
				'vsiklusmens'			=> $rs2->fields['siklusmens'],
				'vlamamens'				=> $rs2->fields['lamamens'],
				'vmasalahmens'			=> $rs2->fields['masalahmens'],
				'vmensakhir'			=> $rs2->fields['mensakhir'],
				'vauskultasi'			=> $rs2->fields['auskultasi'],
				'vpalpasi'				=> $rs2->fields['palpasi'],
				'vpresentasi'			=> $rs2->fields['resentasi'],
				'vmasukpap'				=> $rs2->fields['masukpap'],
				'vpergerakan'			=> $rs2->fields['pergerakan'],
				'vposisi'				=> $rs2->fields['posisi'],
				'vumurhamil'			=> $rs2->fields['umurhamil'],
				'vmasalahhamil'			=> $rs2->fields['masalahhamil'],
				'vprilakunonverbal'		=> $rs2->fields['prilakunonverbal'],
				'vprilakuverbal'		=> $rs2->fields['prilakuverbal'],
				'vkeadaanemosi'			=> $rs2->fields['keadaanemosi'],
				'vmasalahemosi'			=> $rs2->fields['masalahemosi'],
				'vkomunikasisosial'		=> $rs2->fields['komunikasisosial'],
				'vhuboranglain'			=> $rs2->fields['huboranglain'],
				'vlingkungankeluarga'	=> $rs2->fields['lingkungankeluarga'],
				'voranglainberarti'		=> $rs2->fields['oranglainberarti'],
				'voranglainpelindung'	=> $rs2->fields['oranglainpelindung'],
				'vlingkungantinggal'	=> $rs2->fields['lingkungantinggal'],
				'vlingkungankerja'		=> $rs2->fields['lingkungankerja'],
				'vmasalahsosial'		=> $rs2->fields['masalahsosial'],
				'vagama'				=> $rs2->fields['agama'],
				'vibadah'				=> $rs2->fields['ibadah'],
				'vkeyakinanpenyembuhan'	=> $rs2->fields['keyakinanpenyembuhan'],
				'vdiagnosismedik'		=> $rs2->fields['diagnosismedik'],
				'vpemeriksaandiagnostik'=> $rs2->fields['pemeriksaandiagnostik'],
				'vlaboratorium'			=> $rs2->fields['laboratorium'],
				'vrontgen'				=> $rs2->fields['rontgen'],
				'vekg'					=> $rs2->fields['ekg'],
				'vterapimedik'			=> $rs2->fields['terapimedik'],
				'votherremark'			=> $rs2->fields['otherremark'],
				'vpernapasanmelalui' 	=> $rs2->fields['pernapasanmelalui'],
				'vmasalahpernapasan' 	=> $rs2->fields['masalahpernapasan'],
				'vjenismakan' 			=> $rs2->fields['jenismakan'],
				'vmakan' 				=> $rs2->fields['makan'],
				'vmasalahmakan' 		=> $rs2->fields['masalahmakan'],
				'vjenisminum' 			=> $rs2->fields['jenisminum'],
				'vbanyakminum' 			=> $rs2->fields['banyakminum'],
				'vmasalahminum' 		=> $rs2->fields['masalahminum'],
				'vwarnakulit' 			=> $rs2->fields['warnakulit'],
				'vturgorkulit' 			=> $rs2->fields['turgorkulit'],
				'vtexturekulit' 		=> $rs2->fields['texturekulit'],
				'vmasalahkulit' 		=> $rs2->fields['masalahkulit'],
				'vmasalahkebersihankulit' => $rs2->fields['masalahkebersihankulit'],
				'vkebersihankulit' 		=> $rs2->fields['kebersihankulit'],
				'vmulutgigi' 			=> $rs2->fields['mulutgigi'],
				'vmasalahmulutgigi' 	=> $rs2->fields['masalahmulutgigi'],
				'vrambutkuku' 			=> $rs2->fields['rambutkuku'],
				'vmasalahrambutkuku' 	=> $rs2->fields['masalahrambutkuku'],
				'vindra' 				=> $rs2->fields['indra'],
				'vmasalahindra' 		=> $rs2->fields['masalahindra'],
				'vcarajalan' 			=> $rs2->fields['carajalan'],
				'vreflekgerak' 			=> $rs2->fields['reflekgerak'],
				'vmasalahrekreasi' 		=> $rs2->fields['masalahrekreasi'],
				'vrekreasi' 			=> $rs2->fields['rekreasi'],
				'anakdapat1'			=> ($rs2->fields['anakdapat']=='1') ? 'checked' : '',
				'anakdapat2'			=> ($rs2->fields['anakdapat']=='2') ? 'checked' : '',
				'anakdapat3'			=> ($rs2->fields['anakdapat']=='3') ? 'checked' : '',
				'jawaban_imunisasidasarcheck'  => ($rs2->fields['is_imunisasidasar']=='t') ? 'checked' : '',
				'jawaban_imunisasiulangcheck'  => ($rs2->fields['is_imunisasiulang'] =='t') ? 'checked' : '',
				'is_finishyes'  => ($rs2->fields['is_finish']=='t') ? 'checked' : '',
				'is_finishno'   => ($rs2->fields['is_finish'] =='f') ? 'checked' : '',
				'shift'			=> $rs2->fields['shift'],
				
			));
			
			
			$sql3 = "SELECT *
				FROM regpatient 
				WHERE
				  regpid='{$regpid}' and is_discharged = 'false'";
			//$base->db->debug = true; 
			$rs3 = $base->dbquery($sql3);
			
	    	if ($rs2->fields['is_finish']=='t' or $rs3->EOF)
			{
				$disable = 'disabled';
			}
			else
			{
				$disable = '';
			}
		
		}
		else
		{
				$tpl->Assign(array(
				'vmode'			=> 'add',
				'vsuhu'			=> '',
				'vpernapasan'	=> '',
				'vdenyutnadi'	=> '',
				'vtensi'		=> '',
				'vreasonrs'		=> '',
				'vpertumbuhan'	=> '',
				'vlahirdi'		=> '',
				'vlahir'		=> '',
				'vanakke'		=> '',
				'vlahirditolong'=> '',
				'vkelainan'		=> '',
				'vimunisasidasar'=> '',
				'vimunisasiulang'=> '',
				'vperkembangan'	=> '',
				'vbalikbadan'	=> '',
				'vduduk'		=> '',
				'vberjalan'		=> '',
				'vberdiri'		=> '',
				'vmengoceh'		=> '',
				'vberbicara'		=> '',
				'vmerangkak'		=> '',
				'vsiklusmens'		=> '',
				'vlamamens'		=> '',
				'vmasalahmens'		=> '',
				'vmensakhir'		=> '',
				'vauskultasi'		=> '',
				'vpalpasi'		=> '',
				'vpresentasi'		=> '',
				'vmasukpap'		=> '',
				'vpergerakan'		=> '',
				'vposisi'		=> '',
				'vumurhamil'		=> '',
				'vmasalahhamil'		=> '',
				'vprilakunonverbal'		=> '',
				'vprilakuverbal'		=> '',
				'vkeadaanemosi'		=> '',
				'vmasalahemosi'		=> '',
				'vkomunikasisosial'		=> '',
				'vhuboranglain'		=> '',
				'vlingkungankeluarga'		=> '',
				'voranglainberarti'		=> '',
				'voranglainpelindung'		=> '',
				'vlingkungantinggal'		=> '',
				'vlingkungankerja'		=> '',
				'vmasalahsosial'		=> '',
				'vagama'		=> '',
				'vibadah'		=> '',
				'vkeyakinanpenyembuhan'		=> '',
				'vdiagnosismedik'		=> '',
				'vpemeriksaandiagnostik'		=> '',
				'vlaboratorium'		=> '',
				'vrontgen'		=> '',
				'vekg'		=> '',
				'vterapimedik'		=> '',
				'votherremark'		=> '',
				'vpernapasanmelalui' => '',
				'vmasalahpernapasan' => '',
				'vjenismakan' => '',
				'vmakan' => '',
				'vmasalahmakan' => '',
				'vjenisminum' => '',
				'vbanyakminum' => '',
				'vmasalahminum' => '',
				'vwarnakulit' => '',
				'vturgorkulit' => '',
				'vtexturekulit' => '',
				'vmasalahkulit' => '',
				'vmasalahkebersihankulit' => '',
				'vkebersihankulit' => '',
				'vmulutgigi' => '',
				'vmasalahmulutgigi' => '',
				'vrambutkuku' => '',
				'vmasalahrambutkuku' => '',
				'vindra' => '',
				'vmasalahindra' => '',
				'vcarajalan' => '',
				'vreflekgerak' => '',
				'vmasalahrekreasi' => '',
				'vrekreasi' => '',
			));
		}
		
		$tpl->Assign(array(
				'VNAMA'   => ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'],
				'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
				'VUMUR'   => str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp'])))),
				'VLANTAI' => $rs->fields['room'],
				'VJK'     => $this->get_sex($rs->fields['sex']),
				'VTGLIN'  => $d->dbtstamp2string($rs->fields['reg_date']),
				'VTGLOUT' => $d->dbtstamp2string($rs->fields['discharge_date']),
				'VSK'     => $rs->fields['ethnic_orig'],
				'VAGAMA'  => $rs->fields['religion'],
				'ICON'   => 'patient_report.gif',
				'JUDUL'  => $base->getLang('Form Data Dasar / Ringkasan Pengkajian'),
				'ERRMSG' => $this->errormsg,
				'REGPID' => $regpid,
				'RRPID'  => $rrppid,
				'PID'    => $pid,
				'VDOCTOR'=> $rs->fields['doctor'],
				'vmrn'	 => $rs->fields['pid'],
				'vregpid' => $regpid,
				'Data_dasar'=>$base->getLang('Data Dasar / Ringkasan Pengkajian'),
				'Nama_Lengkap'=>$base->getLang('Nama lengkap'),
				'Umur'			=>$base->getLang('Umur'),
				'Jenis_Kelamin'	=>$base->getLang('Jenis Kelamin'),
				'Suku_Bangsa'	=>$base->getLang('Suku'),
				'Agama'			=>$base->getLang('Agama'),
				'Alamat'		=>$base->getLang('Alamat'),
				'No.Rekam_Medis'=>$base->getLang('No. rekam medis'),
				'Ruang/Lantai'	=>$base->getLang('Ruang/Lantai'),
				'Tgl.Masuk'		=>$base->getLang('Tanggal Masuk'),
				'Tgl.Keluar'	=>$base->getLang('Tanggal Keluar'),
				'Dokter'		=>$base->getLang('Dokter'),
				'v_button'		=>$base->getLang('simpan'),
				'CANCEL'		=>$base->getLang('batal'),
				'VDISABLE'		=> $disable,
				'VADDR'			=> $rs->fields['addr_str'],
		));
		
		$this->tpl=$tpl;
	  
	  }/*}}}*/

    function sub_data_dasar_bayi($base)
    {
//		$base->db->debug = true;
		$tpl=$base->_get_tpl('dok_keperawatan_kajian_pasien_bayi.html');
  		$regpid = @intval($this->get_var('regpid'));
	  	$pid=intval($this->get_var('pid'));
	 	$d = new dateparse;
  
         $sql = "SELECT
            b.current_bed_nr,b.referrer_address,b.referrer_internal_dr,b.rdid,
            b.referrer_name,b.referrer_dr,b.reg_date,b.discharge_date,
            get_doctor_name(b.doctor_id) AS doctor,b.pid,
            c.sex,c.addr_str,c.kabupaten,c.ethnic_orig,c.religion,
            c.name_real,c.name_marga,AGE(cast(cast(c.date_birth as text) as timestamp)) as umurp,
            (SELECT d.room_prefix||' '||d.room_nr
             FROM hotel_room d,hotel_bed e
             WHERE d.hrid=e.hrid AND e.hbid=b.current_bed_nr) as room
            FROM regpatient b,person c
            WHERE
             b.regpid='{$regpid}' AND b.pid=c.pid";
        $rs = $base->dbquery($sql);

		$sql2 = "SELECT *
            FROM ops_data_dasar 
            WHERE
              regpid='{$regpid}'";
		//$base->db->debug = true; 
        $rs2 = $base->dbquery($sql2);
	  	//$base->db->debug = false; 
        
        $sql_ce = "SELECT *,
                    to_char(baby_birth,'dd-mm-yyyy') as baby_birth,
                    to_char(birthayah,'dd-mm-yyyy') as birthayah
                     FROM pengkajian_bayi WHERE regpid='".$regpid."' AND mompid='".$pid."'";
        $rs_ce  = $base->dbquery($sql_ce);        

		$sql_ce2 = "SELECT * FROM pengkajian_pemeriksaan_bayi  WHERE regpid='".$regpid."' and mompid='".$pid."'";
        $rs_ce2 = $base->dbquery($sql_ce2);

        $databayi   ="SELECT a.name_real, a.name_marga, a.birth_place, to_char(a.date_birth,'dd-mm-yyyy') as birth_date, a.sex
						, (SELECT name_real FROM person e WHERE e.pid=d.mompid) as name_family
						, get_doctor_name(z.doctor_id) as doctor, a.blood_group, c.bed_prefix 
						,b.hcid,b.hrid,b.room_prefix AS room,z.reg_status,c.hbid,
                        d.*, z.discharge_notes, z.discharge_date    
        				FROM person a,regpatient z,hotel_bed c,hotel_room b,mom_child d 
        				WHERE (d.mompid={$pid} AND a.pid=z.pid and a.pid=d.childpid 
        						AND z.current_bed_nr=c.hbid AND c.hrid=b.hrid
                                AND d.regpid='{$regpid}')";        
        $rs_bayi = $base->dbquery($databayi);


		if (!$rs_ce->EOF)
		{
			$tpl->Assign(array(
				'BABYNAME'					=>  $rs_ce->fields['baby_name'],
				'MOMPID'					=>  $pid,
				'REGPID'					=>  $regpid,
                'VPID'                      =>  $this->get_medical_record_id($pid),
				'RUANGAN'				    =>  $rs_bayi->fields['room'],
				'RUANGANHRID'				=>  $rs_bayi->fields['hrid'],
				'BIRTHDATE'					=>  $rs_ce->fields['baby_birth'],
                'KELAMINF'                  =>  ($rs_ce->fields['sex']=='f') ? 'checked' : '',
                'KELAMINM'                  =>  ($rs_ce->fields['sex']=='m') ? 'checked' : '',
                'NAMAIBU'                   =>   $rs_bayi->fields['name_family'],
                'BIRTHIBU'                  =>  $base->dbGetOne("SELECT to_char(date_birth,'dd-mm-yyyy') as mombirth FROM person where pid='".$pid."'"),
                'AGAMAIBU'                  =>  $base->dbGetOne("SELECT religion FROM person where pid='".$pid."'"),
                'SUKUIBU'                   =>  $base->dbGetOne("SELECT ethnic_orig FROM person where pid='".$pid."'"),
                'PENDIDIKANIBU'             =>  $base->dbGetOne("SELECT last_education FROM person where pid='".$pid."'"),
                'PEKERJAANIBU'              =>  $base->dbGetOne("SELECT workplace FROM person where pid='".$pid."'"),
                'ALAMATIBU'                 =>  $base->dbGetOne("SELECT addr_str1 FROM person where pid='".$pid."'"),
 
                'NAMAAYAH'                   =>  $rs_ce->fields['namaayah'],
                'BIRTHAYAH'                  =>  $rs_ce->fields['birthayah'],
                'AGAMAAYAH'                  =>  $rs_ce->fields['agamaayah'],
                'SUKUAYAH'                   =>  $rs_ce->fields['sukuayah'],
                'PENDIDIKANAYAH'             =>  $rs_ce->fields['pendidikanayah'],
                'PEKERJAANAYAH'              =>  $rs_ce->fields['pekerjaanayah'],

                'PENDARAHAAN'                =>  $rs_ce->fields['pendarahan'],
                'PREEKLAMSIA'                =>  $rs_ce->fields['preeklamsia'],
                'EKLAMSIA'                   =>  $rs_ce->fields['eklamsia'],
                'LAINKEHAMILAN'              =>  $rs_ce->fields['lainlainkehamilan'],
                'PENYAKITKELAMIN'            =>  $rs_ce->fields['penyakitkelamin'],

                'MAKANAN'                    =>  $rs_ce->fields['makanan'],
                'MEROKOK'                    =>  $rs_ce->fields['merokok'],
                'OBATOBATAN'                 =>  $rs_ce->fields['obatobatan'],
                'LAINKEBIASAANHAMIL'         =>  $rs_ce->fields['lainlainkebiasaanhamil'],

                'WARNA'                       =>  $rs_ce->fields['warna'],
                'DITOLONGOLEH'                =>  $rs_ce->fields['ditolongoleh'],
                'KOMPLIKASIIBU'               =>  $rs_ce->fields['komplikasiibu'],
                'KOMPLIKASIBAYI'              =>  $rs_ce->fields['komplikasibayi'],
                'WARNA2A'                     =>  ($rs_ce->fields['warna2']=='a') ? 'checked' : '',
                'WARNA2B'                     =>  ($rs_ce->fields['warna2']=='b') ? 'checked' : '',
                'JENISPERSALINAN'             =>  $rs_ce->fields['jenispersalinan'],
                'LAMASATU'                    =>  $rs_ce->fields['lamasatu'],
                'LAMADUA'                     =>  $rs_ce->fields['lamadua'],
                'KETUBANA'                     =>  ($rs_ce->fields['ketuban']=='a') ? 'checked' : '',
                'KETUBANB'                     =>  ($rs_ce->fields['ketuban']=='b') ? 'checked' : '',

                'APEREANCE1'                  =>  $rs_ce->fields['apereance1'],
                'APEREANCE2'                  =>  $rs_ce->fields['apereance2'],
                'NADI1'                       =>  $rs_ce->fields['nadi1'],
                'NADI2'                       =>  $rs_ce->fields['nadi2'],
                'GRIMACE1'                    =>  $rs_ce->fields['grimace1'],
                'GRIMACE2'                    =>  $rs_ce->fields['grimace2'],
                'OTOT1'                       =>  $rs_ce->fields['otot1'],
                'OTOT2'                       =>  $rs_ce->fields['otot2'],
                'RESPIRATORY1'                =>  $rs_ce->fields['respiratory1'],
                'RESPIRATORY2'                =>  $rs_ce->fields['respiratory2'],
                'TOTAL1'                      =>  $rs_ce->fields['total1'],
                'TOTAL2'                      =>  $rs_ce->fields['total2'],

                'LENDIR1'                       =>  ($rs_ce->fields['lendir']=='1') ? 'checked' : '',
                'LENDIR2'                       =>  ($rs_ce->fields['lendir']=='2') ? 'checked' : '',
                'AMBU1'                         =>  ($rs_ce->fields['ambu']=='1') ? 'checked' : '',
                'AMBU2'                         =>  ($rs_ce->fields['ambu']=='2') ? 'checked' : '',
                'LAMANYAAMBU'                   =>  $rs_ce->fields['total2'],
                'RANGSANG1'                     =>  ($rs_ce->fields['rangsang']=='1') ? 'checked' : '',
                'RANGSANG2'                     =>  ($rs_ce->fields['rangsang']=='2') ? 'checked' : '',
                'MJANTUNG1'                     =>  ($rs_ce->fields['mjantung']=='1') ? 'checked' : '',
                'MJANTUNG2'                     =>  ($rs_ce->fields['mjantung']=='2') ? 'checked' : '',
                'LAMANYAMJANTUNG'               =>  $rs_ce->fields['lamanyamjantung'],
                'INTUBASI1'                     =>  ($rs_ce->fields['intubasi']=='1') ? 'checked' : '',
                'INTUBASI2'                     =>  ($rs_ce->fields['intubasi']=='2') ? 'checked' : '',
                'LAMANYAINTUBASI'               =>  $rs_ce->fields['lamanyaintubasi'],
                'OKSIGEN1'                      =>  ($rs_ce->fields['oksigen']=='1') ? 'checked' : '',
                'OKSIGEN2'                      =>  ($rs_ce->fields['oksigen']=='2') ? 'checked' : '',
                'LAMANYAOKSIGEN'                =>  $rs_ce->fields['lamanyaoksigen'],
                'TERAPI'                        =>  $rs_ce->fields['terapi'],
                'KETERANGAN'                    =>  $rs_ce->fields['keterangan'],
                
                
//TAB PEMERIKSAAN 
				'KEADAANUMUM'					=>  $rs_ce2->fields['keadaanumum'],
				'SUHU'					        =>  $rs_ce2->fields['suhu'],
				'BERATBADAN'					=>  $rs_ce2->fields['beratbadan'],
				'PERNAPASAN'					=>  $rs_ce2->fields['pernapasan'],
                'PERNAPASANT'                   =>  ($rs_ce2->fields['pernapasan2']=='t') ? 'checked' : '',
                'PERNAPASANF'                   =>  ($rs_ce2->fields['pernapasan2']=='f') ? 'checked' : '',
				'PANJANGBADAN'					=>  $rs_ce2->fields['panjangbadan'],
				'DENYUTNADI'					=>  $rs_ce2->fields['denyutnadi'],
                'DENYUTNADIT'                   =>  ($rs_ce2->fields['denyut']=='t') ? 'checked' : '',
                'DENYUTNADIF'                   =>  ($rs_ce2->fields['denyut']=='f') ? 'checked' : '',
                'BENTUKKEPALAT'                 =>  ($rs_ce2->fields['bentukkepala']=='t') ? 'checked' : '',
                'BENTUKKEPALAF'                 =>  ($rs_ce2->fields['bentukkepala']=='f') ? 'checked' : '',
				'MOLDING'				       	=>  $rs_ce2->fields['molding'],
				'FONTANEL'	     				=>  $rs_ce2->fields['fontanel'],
				'MUKA'      					=>  $rs_ce2->fields['muka'],
				'CAPUT1'				    	=>  ($rs_ce2->fields['caput_succedaneum']=='1') ? 'checked' : '',
				'CAPUT2'				    	=>  ($rs_ce2->fields['caput_succedaneum']=='2') ? 'checked' : '',
				'CEPHAL1'				    	=>  ($rs_ce2->fields['cephal_hematoorn']=='1') ? 'checked' : '',
				'CEPHAL2'				       	=>  ($rs_ce2->fields['cephal_hematoorn']=='2') ? 'checked' : '',
				'CONJUNGTIVA1'					=>  ($rs_ce2->fields['conjungtiva']=='1') ? 'checked' : '',
				'CONJUNGTIVA2'					=>  ($rs_ce2->fields['conjungtiva']=='2') ? 'checked' : '',
				'SCLERA1'					    =>  ($rs_ce2->fields['sclera']=='1') ? 'checked' : '',
				'SCLERA2'				       	=>  ($rs_ce2->fields['sclera']=='2') ? 'checked' : '',
				'ELIMINASIMIKSIT'			    =>  ($rs_ce2->fields['eliminasimiksi']=='t') ? 'checked' : '',
				'ELIMINASIMIKSIF'		       	=>  ($rs_ce2->fields['eliminasimiksi']=='f') ? 'checked' : '',
				'ELIMINASIMECONEUMT'			=>  ($rs_ce2->fields['eliminasimeconeum']=='t') ? 'checked' : '',
				'ELIMINASIMECONEUMF'		    =>  ($rs_ce2->fields['eliminasimeconeum']=='f') ? 'checked' : '',
				'ANTROPOMETRIT'			        =>  ($rs_ce2->fields['antropometrilenganatas']=='t') ? 'checked' : '',
				'ANTROPOMETRIF'		       	    =>  ($rs_ce2->fields['antropometrilenganatas']=='f') ? 'checked' : '',
				'ANUST'		           	        =>  ($rs_ce2->fields['anus']=='t') ? 'checked' : '',
				'ANUSF'	        	       	    =>  ($rs_ce2->fields['anus']=='f') ? 'checked' : '',
				'TALIPUSAT1'		           	=>  ($rs_ce2->fields['talipusat']=='1') ? 'checked' : '',
				'TALIPUSAT2'	         	    =>  ($rs_ce2->fields['talipusat']=='2') ? 'checked' : '',
				'DADA1'		                   	=>  ($rs_ce2->fields['dada']=='t') ? 'checked' : '',
				'DADA2'	         	            =>  ($rs_ce2->fields['dada']=='f') ? 'checked' : '',
				'BIBIR1'		                =>  ($rs_ce2->fields['bibir']=='1') ? 'checked' : '',
				'BIBIR2'	         	        =>  ($rs_ce2->fields['bibir']=='2') ? 'checked' : '',
				'BIBIR3'	         	        =>  ($rs_ce2->fields['bibir']=='3') ? 'checked' : '',
				'LOBANGTELINGA1'	         	=>  ($rs_ce2->fields['lobangtelinga']=='1') ? 'checked' : '',
				'LOBANGTELINGA2'	         	=>  ($rs_ce2->fields['lobangtelinga']=='2') ? 'checked' : '',
				'BOLAMATA1'	         	        =>  ($rs_ce2->fields['bolamata']=='1') ? 'checked' : '',
				'BOLAMATA2'	         	        =>  ($rs_ce2->fields['bolamata']=='2') ? 'checked' : '',






				'GERAKANBOLAMATA'	     		=>  $rs_ce2->fields['gerakanbolamata'],
				'BENTUKTELINGA' 	     		=>  $rs_ce2->fields['bentuktelinga'],
				'POSISITELINGA' 	     		=>  $rs_ce2->fields['posisitelinga'],
				'LEHER'	     		            =>  $rs_ce2->fields['leher'],
				'POSISIPUNGGUNG'	     		=>  $rs_ce2->fields['posisipunggung'],
				'TULANGPUNGGUNG'	     		=>  $rs_ce2->fields['tulangpunggung'],
				'KELAINANPUNGGUNG'	     		=>  $rs_ce2->fields['kelainanpunggung'],
				'EKSTERNITASATAS'	     		=>  $rs_ce2->fields['eksternitasatas'],
				'EKSTERNITASBAWAH'	     		=>  $rs_ce2->fields['eksternitasbawah'],                
				'ABDOMENBENTUK'	     		    =>  $rs_ce2->fields['abdomenbentuk'],
				'KELAINANABDOMEN'	     		=>  $rs_ce2->fields['kelainanabdomen'],
				'ABDOMENPALPASI'	     		=>  $rs_ce2->fields['abdomenpalpasi'],
				'GENETALIAJENISKELAMIN'	     	=>  $rs_ce2->fields['genetaliajeniskelamin'],
				'KELAINANGENETALIA'	     		=>  $rs_ce2->fields['kelainangenetalia'],
				'REFLEKSSUCKING'	     		=>  $rs_ce2->fields['reflekssucking'],
				'REFLEKSGRASP'	     		    =>  $rs_ce2->fields['refleksgrasp'],
				'REFLEKSMORO'	     		    =>  $rs_ce2->fields['refleksmoro'],
				'REFLEKSROOLING'	     		=>  $rs_ce2->fields['refleksrooling'],
				'REFLEKSBABINSKI'	     		=>  $rs_ce2->fields['refleksbabinski'],
				'REFLEKSTONIC'	     		    =>  $rs_ce2->fields['reflekstonic'],
				'ANTROPOMETRIKEPALA'	     	=>  $rs_ce2->fields['antropometrikepala'],
				'ANTROPOMETRIDADA'	     		=>  $rs_ce2->fields['antropometridada'],
				'LABHB'	     	              	=>  $rs_ce2->fields['labhb'],
				'LABBILIRUBIN'	           		=>  $rs_ce2->fields['labbilirubin'],
				'LABGOL'	                  	=>  $rs_ce2->fields['labgol'],
				'LABHT'	     	              	=>  $rs_ce2->fields['labht'],
                
//END TAB PEMERIKSAAN                
           ));        
        
        }else{
            
			$tpl->Assign(array(
				'BABYNAME'					=>  $rs_bayi->fields['name_real'],
				'MOMPID'					=>  $pid,
				'REGPID'					=>  $regpid,
                'VPID'                      =>  $this->get_medical_record_id($pid),
				'RUANGAN'				    =>  $rs_bayi->fields['room'],
				'RUANGANHRID'				=>  $rs_bayi->fields['hrid'],
				'BIRTHDATE'					=>  ($rs_bayi->fields['birth_date']=='')? date('d-m-Y') : $rs_bayi->fields['birth_date'],
                'KELAMINF'                  =>  ($rs_bayi->fields['sex']=='f') ? 'checked' : '',
                'KELAMINM'                  =>  ($rs_bayi->fields['sex']=='m') ? 'checked' : '',
                'NAMAIBU'                   =>   ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'],
                'BIRTHIBU'                  =>  $base->dbGetOne("SELECT to_char(date_birth,'dd-mm-yyyy') as mombirth FROM person where pid='".$pid."'"),
                'AGAMAIBU'                  =>  $base->dbGetOne("SELECT religion FROM person where pid='".$pid."'"),
                'SUKUIBU'                   =>  $base->dbGetOne("SELECT ethnic_orig FROM person where pid='".$pid."'"),
                'PENDIDIKANIBU'             =>  $base->dbGetOne("SELECT last_education FROM person where pid='".$pid."'"),
                'PEKERJAANIBU'              =>  $base->dbGetOne("SELECT workplace FROM person where pid='".$pid."'"),
                'ALAMATIBU'                 =>  $base->dbGetOne("SELECT addr_str1 FROM person where pid='".$pid."'"),
 
                'NAMAAYAH'                   =>  '',
                'BIRTHAYAH'                  =>   date('d-m-Y'),
                'AGAMAAYAH'                  =>  '',
                'SUKUAYAH'                   =>  '',
                'PENDIDIKANAYAH'             =>  '',
                'PEKERJAANAYAH'              =>  '',
                'ALAMATAYAH'                 =>  '',

                'PENDARAHAAN'                =>  '',
                'PREEKLAMSIA'                =>  '',
                'EKLAMSIA'                   =>  '',
                'LAINKEHAMILAN'              =>  '',
                'PENYAKITKELAMIN'            =>  '',

                'MAKANAN'                    =>  '',
                'MEROKOK'                    =>  '',
                'OBATOBATAN'                 =>  '',
                'LAINKEBIASAANHAMIL'         =>  '',

                'WARNA'                       =>  '',
                'DITOLONGOLEH'                =>  '',
                'KOMPLIKASIIBU'               =>  '',
                'KOMPLIKASIBAYI'              =>  '',
                'WARNA'                       =>  '',
                'JENISPERSALINAN'             =>  '',
                'LAMASATU'                    =>  '',
                'LAMADUA'                     =>  '',

                'APEREANCE1'                  =>  '',
                'APEREANCE2'                  =>  '',
                'NADI1'                       =>  '',
                'NADI2'                       =>  '',
                'GRIMACE1'                    =>  '',
                'GRIMACE2'                    =>  '',
                'OTOT1'                       =>  '',
                'OTOT2'                       =>  '',
                'RESPIRATORY1'                =>  '',
                'RESPIRATORY2'                =>  '',
                'TOTAL1'                      =>  '',
                'TOTAL2'                      =>  '',

                'LENDIR1'                       =>  '',
                'LENDIR2'                       =>  '',
                'AMBU1'                         =>  '',
                'AMBU2'                         =>  '',
                'LAMANYAAMBU'                   =>  '',
                'RANGSANG1'                     =>  '',
                'RANGSANG2'                     =>  '',
                'MJANTUNG1'                     =>  '',
                'MJANTUNG2'                     =>  '',
                'LAMANYAMJANTUNG'               =>  '',
                'INTUBASI1'                     =>  '',
                'INTUBASI2'                     =>  '',
                'LAMANYAINTUBASI'               =>  '',
                'OKSIGEN1'                      =>  '',
                'OKSIGEN2'                      =>  '',
                'LAMANYAOKSIGEN'                =>  '',
                'TERAPI'                        =>  '',
                'KETERANGAN'                    =>  '',

//TAB PEMERIKSAAN 

                'KEADAANUMUM'                    =>  '',
                'SUHU'                           =>  '0',
                'BERATBADAN'                     =>  '0',
                'PERNAPASAN'                     =>  '0',
                'PANJANGBADAN'                   =>  '0',
                'DENYUTNADI'                     =>  '0',
                'MOLDING'                        =>  '',
                'FONTANEL'                       =>  '',
                'MUKA'                           =>  '',
                'GERAKANBOLAMATA'                =>  '',
                'BENTUKTELINGA'                  =>  '',
                'POSISITELINGA'                  =>  '',
                'LEHER'                          =>  '',
                'POSISIPUNGGUNG'                 =>  '',
                'TULANGPUNGGUNG'                 =>  '',
                'KELAINANPUNGGUNG'               =>  '',
                'EKSTERNITASATAS'                =>  '',
                'EKSTERNITASBAWAH'               =>  '',
                'ABDOMENBENTUK'                  =>  '',
                'ABDOMENPALPASI'                 =>  '',
                'KELAINANABDOMEN'                =>  '',
                'GENETALIAJENISKELAMIN'          =>  '',
                'KELAINANGENETALIA'              =>  '',
                'REFLEKSSUCKING'                 =>  '',
                'REFLEKSGRASP'                   =>  '',
                'REFLEKSMORO'                    =>  '',
                'REFLEKSROOLING'                 =>  '',
                'REFLEKSBABINSKI'                =>  '',
                'REFLEKSTONIC'                   =>  '',
                'ANTROPOMETRIKEPALA'             =>  '',
                'ANTROPOMETRIDADA'               =>  '',
                'LABHB'                          =>  '',
                'LABGOL'                         =>  '',
                'LABBILIRUBIN'                   =>  '',
                'LABHT'                          =>  '',

                
                
//END TAB PEMERIKSAAN                

           ));                    
        }

		if (!$rs2->EOF)
		{
			$tpl->Assign(array(
				'vmode'					=> 'edit',
				'voddid'				=> $rs2->fields['oddid'],
				'vsuhu'					=> $rs2->fields['suhu'],
				'vpernapasan'			=> $rs2->fields['pernapasan'],
				'vdenyutnadi'			=> $rs2->fields['denyutnadi'],
				'vtensi'				=> $rs2->fields['tensi'],
				'vreasonrs'				=> $rs2->fields['reasonrs'],
				'vpertumbuhan'			=> $rs2->fields['pertumbuhan'],
				'vlahirdi'				=> $rs2->fields['lahirdi'],
				'vlahir'				=> $rs2->fields['lahir'],
				'vanakke'				=> $rs2->fields['anakke'],
				'vlahirditolong'		=> $rs2->fields['lahirditolong'],
				'vkelainan'				=> $rs2->fields['kelainan'],
				'vimunisasidasar'		=> $rs2->fields['imunisasidasar'],
				'vimunisasiulang'		=> $rs2->fields['imunisasiulang'],
				'vperkembangan'			=> $rs2->fields['perkembangan'],
				'vbalikbadan'			=> $rs2->fields['balikbadan'],
				'vduduk'				=> $rs2->fields['duduk'],
				'vberjalan'				=> $rs2->fields['berjalan'],
				'vberdiri'				=> $rs2->fields['berdiri'],
				'vmengoceh'				=> $rs2->fields['mengoceh'],
				'vberbicara'			=> $rs2->fields['berbicara'],
				'vmerangkak'			=> $rs2->fields['merangkak'],
				'vsiklusmens'			=> $rs2->fields['siklusmens'],
				'vlamamens'				=> $rs2->fields['lamamens'],
				'vmasalahmens'			=> $rs2->fields['masalahmens'],
				'vmensakhir'			=> $rs2->fields['mensakhir'],
				'vauskultasi'			=> $rs2->fields['auskultasi'],
				'vpalpasi'				=> $rs2->fields['palpasi'],
				'vpresentasi'			=> $rs2->fields['resentasi'],
				'vmasukpap'				=> $rs2->fields['masukpap'],
				'vpergerakan'			=> $rs2->fields['pergerakan'],
				'vposisi'				=> $rs2->fields['posisi'],
				'vumurhamil'			=> $rs2->fields['umurhamil'],
				'vmasalahhamil'			=> $rs2->fields['masalahhamil'],
				'vprilakunonverbal'		=> $rs2->fields['prilakunonverbal'],
				'vprilakuverbal'		=> $rs2->fields['prilakuverbal'],
				'vkeadaanemosi'			=> $rs2->fields['keadaanemosi'],
				'vmasalahemosi'			=> $rs2->fields['masalahemosi'],
				'vkomunikasisosial'		=> $rs2->fields['komunikasisosial'],
				'vhuboranglain'			=> $rs2->fields['huboranglain'],
				'vlingkungankeluarga'	=> $rs2->fields['lingkungankeluarga'],
				'voranglainberarti'		=> $rs2->fields['oranglainberarti'],
				'voranglainpelindung'	=> $rs2->fields['oranglainpelindung'],
				'vlingkungantinggal'	=> $rs2->fields['lingkungantinggal'],
				'vlingkungankerja'		=> $rs2->fields['lingkungankerja'],
				'vmasalahsosial'		=> $rs2->fields['masalahsosial'],
				'vagama'				=> $rs2->fields['agama'],
				'vibadah'				=> $rs2->fields['ibadah'],
				'vkeyakinanpenyembuhan'	=> $rs2->fields['keyakinanpenyembuhan'],
				'vdiagnosismedik'		=> $rs2->fields['diagnosismedik'],
				'vpemeriksaandiagnostik'=> $rs2->fields['pemeriksaandiagnostik'],
				'vlaboratorium'			=> $rs2->fields['laboratorium'],
				'vrontgen'				=> $rs2->fields['rontgen'],
				'vekg'					=> $rs2->fields['ekg'],
				'vterapimedik'			=> $rs2->fields['terapimedik'],
				'votherremark'			=> $rs2->fields['otherremark'],
				'vpernapasanmelalui' 	=> $rs2->fields['pernapasanmelalui'],
				'vmasalahpernapasan' 	=> $rs2->fields['masalahpernapasan'],
				'vjenismakan' 			=> $rs2->fields['jenismakan'],
				'vmakan' 				=> $rs2->fields['makan'],
				'vmasalahmakan' 		=> $rs2->fields['masalahmakan'],
				'vjenisminum' 			=> $rs2->fields['jenisminum'],
				'vbanyakminum' 			=> $rs2->fields['banyakminum'],
				'vmasalahminum' 		=> $rs2->fields['masalahminum'],
				'vwarnakulit' 			=> $rs2->fields['warnakulit'],
				'vturgorkulit' 			=> $rs2->fields['turgorkulit'],
				'vtexturekulit' 		=> $rs2->fields['texturekulit'],
				'vmasalahkulit' 		=> $rs2->fields['masalahkulit'],
				'vmasalahkebersihankulit' => $rs2->fields['masalahkebersihankulit'],
				'vkebersihankulit' 		=> $rs2->fields['kebersihankulit'],
				'vmulutgigi' 			=> $rs2->fields['mulutgigi'],
				'vmasalahmulutgigi' 	=> $rs2->fields['masalahmulutgigi'],
				'vrambutkuku' 			=> $rs2->fields['rambutkuku'],
				'vmasalahrambutkuku' 	=> $rs2->fields['masalahrambutkuku'],
				'vindra' 				=> $rs2->fields['indra'],
				'vmasalahindra' 		=> $rs2->fields['masalahindra'],
				'vcarajalan' 			=> $rs2->fields['carajalan'],
				'vreflekgerak' 			=> $rs2->fields['reflekgerak'],
				'vmasalahrekreasi' 		=> $rs2->fields['masalahrekreasi'],
				'vrekreasi' 			=> $rs2->fields['rekreasi'],
				'anakdapat1'			=> ($rs2->fields['anakdapat']=='1') ? 'checked' : '',
				'anakdapat2'			=> ($rs2->fields['anakdapat']=='2') ? 'checked' : '',
				'anakdapat3'			=> ($rs2->fields['anakdapat']=='3') ? 'checked' : '',
				'jawaban_imunisasidasarcheck'  => ($rs2->fields['is_imunisasidasar']=='t') ? 'checked' : '',
				'jawaban_imunisasiulangcheck'  => ($rs2->fields['is_imunisasiulang'] =='t') ? 'checked' : '',
				'is_finishyes'  => ($rs2->fields['is_finish']=='t') ? 'checked' : '',
				'is_finishno'   => ($rs2->fields['is_finish'] =='f') ? 'checked' : '',
				'shift'			=> $rs2->fields['shift'],
				
			));
			
			
			$sql3 = "SELECT *
				FROM regpatient 
				WHERE
				  regpid='{$regpid}' and is_discharged = 'false'";
			//$base->db->debug = true; 
			$rs3 = $base->dbquery($sql3);
			
	    	if ($rs2->fields['is_finish']=='t' or $rs3->EOF)
			{
				$disable = 'disabled';
			}
			else
			{
				$disable = '';
			}
		
		}
		else
		{
				$tpl->Assign(array(
				'vmode'			=> 'add',
				'vsuhu'			=> '',
				'vpernapasan'	=> '',
				'vdenyutnadi'	=> '',
				'vtensi'		=> '',
				'vreasonrs'		=> '',
				'vpertumbuhan'	=> '',
				'vlahirdi'		=> '',
				'vlahir'		=> '',
				'vanakke'		=> '',
				'vlahirditolong'=> '',
				'vkelainan'		=> '',
				'vimunisasidasar'=> '',
				'vimunisasiulang'=> '',
				'vperkembangan'	=> '',
				'vbalikbadan'	=> '',
				'vduduk'		=> '',
				'vberjalan'		=> '',
				'vberdiri'		=> '',
				'vmengoceh'		=> '',
				'vberbicara'		=> '',
				'vmerangkak'		=> '',
				'vsiklusmens'		=> '',
				'vlamamens'		=> '',
				'vmasalahmens'		=> '',
				'vmensakhir'		=> '',
				'vauskultasi'		=> '',
				'vpalpasi'		=> '',
				'vpresentasi'		=> '',
				'vmasukpap'		=> '',
				'vpergerakan'		=> '',
				'vposisi'		=> '',
				'vumurhamil'		=> '',
				'vmasalahhamil'		=> '',
				'vprilakunonverbal'		=> '',
				'vprilakuverbal'		=> '',
				'vkeadaanemosi'		=> '',
				'vmasalahemosi'		=> '',
				'vkomunikasisosial'		=> '',
				'vhuboranglain'		=> '',
				'vlingkungankeluarga'		=> '',
				'voranglainberarti'		=> '',
				'voranglainpelindung'		=> '',
				'vlingkungantinggal'		=> '',
				'vlingkungankerja'		=> '',
				'vmasalahsosial'		=> '',
				'vagama'		=> '',
				'vibadah'		=> '',
				'vkeyakinanpenyembuhan'		=> '',
				'vdiagnosismedik'		=> '',
				'vpemeriksaandiagnostik'		=> '',
				'vlaboratorium'		=> '',
				'vrontgen'		=> '',
				'vekg'		=> '',
				'vterapimedik'		=> '',
				'votherremark'		=> '',
				'vpernapasanmelalui' => '',
				'vmasalahpernapasan' => '',
				'vjenismakan' => '',
				'vmakan' => '',
				'vmasalahmakan' => '',
				'vjenisminum' => '',
				'vbanyakminum' => '',
				'vmasalahminum' => '',
				'vwarnakulit' => '',
				'vturgorkulit' => '',
				'vtexturekulit' => '',
				'vmasalahkulit' => '',
				'vmasalahkebersihankulit' => '',
				'vkebersihankulit' => '',
				'vmulutgigi' => '',
				'vmasalahmulutgigi' => '',
				'vrambutkuku' => '',
				'vmasalahrambutkuku' => '',
				'vindra' => '',
				'vmasalahindra' => '',
				'vcarajalan' => '',
				'vreflekgerak' => '',
				'vmasalahrekreasi' => '',
				'vrekreasi' => '',
			));
		}
		
		$tpl->Assign(array(
				'VNAMA'   => ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'],
				'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
				'VUMUR'   => str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp'])))),
				'VLANTAI' => $rs->fields['room'],
				'VJK'     => $this->get_sex($rs->fields['sex']),
				'VTGLIN'  => $d->dbtstamp2string($rs->fields['reg_date']),
				'VTGLOUT' => $d->dbtstamp2string($rs->fields['discharge_date']),
				'VSK'     => $rs->fields['ethnic_orig'],
				'VAGAMA'  => $rs->fields['religion'],
				'ICON'   => 'patient_report.gif',
				'JUDUL'  => $base->getLang('Form Data Dasar / Ringkasan Pengkajian'),
				'ERRMSG' => $this->errormsg,
				'REGPID' => $regpid,
				'RRPID'  => $rrppid,
				'PID'    => $pid,
				'VDOCTOR'=> $rs->fields['doctor'],
				'vmrn'	 => $rs->fields['pid'],
				'vregpid' => $regpid,
				'Data_dasar'=>$base->getLang('Data Dasar / Ringkasan Pengkajian'),
				'Nama_Lengkap'=>$base->getLang('Nama lengkap'),
				'Umur'			=>$base->getLang('Umur'),
				'Jenis_Kelamin'	=>$base->getLang('Jenis Kelamin'),
				'Suku_Bangsa'	=>$base->getLang('Suku'),
				'Agama'			=>$base->getLang('Agama'),
				'Alamat'		=>$base->getLang('Alamat'),
				'No.Rekam_Medis'=>$base->getLang('No. rekam medis'),
				'Ruang/Lantai'	=>$base->getLang('Ruang/Lantai'),
				'Tgl.Masuk'		=>$base->getLang('Tanggal Masuk'),
				'Tgl.Keluar'	=>$base->getLang('Tanggal Keluar'),
				'Dokter'		=>$base->getLang('Dokter'),
				'v_button'		=>$base->getLang('simpan'),
				'CANCEL'		=>$base->getLang('batal'),
				'VDISABLE'		=> $disable,
				'VADDR'			=> $rs->fields['addr_str'],
		));
		
		$this->tpl=$tpl;
	  
	  }

    function sub_add_kajian_bayi($base){
     //identitas dan diagnosa medik
     
        $rec["mompid"]        = $this->get_var('mompid');
        $rec["regpid"]        = $this->get_var('regpid');
        $rec["baby_name"]     = $this->get_var('babyname');
        $rec["sex"]           = $this->get_var('sex');
        $rec["baby_birth"]    = $this->get_var('birthdate');
        $rec["hrid"]          = $this->get_var('ruanganhrid');
        $rec["namaayah"]      = $this->get_var('namaayah');
        $rec["birthayah"]         = $this->get_var('birthayah');
        $rec["agamaayah"]         = $this->get_var('agamaayah');
        $rec["sukuayah"]          = $this->get_var('sukuayah');
        $rec["pendidikanayah"]    = $this->get_var('pendidikanayah');
        $rec["pekerjaanayah"]     = $this->get_var('pekerjaanayah');
        $rec["alamat"]            = $this->get_var('alamatibu');
        
//riwayat kehamilan
       $rec["pendarahan"]        = $this->get_var('pendarahan');
       $rec["preeklamsia"]       = $this->get_var('preeklamsia');
       $rec["eklamsia"]          = $this->get_var('eklamsia');
       $rec["lainlainkehamilan"] = $this->get_var('lainlainkehamilan');
       $rec["penyakitkelamin"]   = $this->get_var('penyakitkelaimn');
         
//KEBIASAAN WAKTU HAMIL
       $rec["makanan"]        = $this->get_var('makanan');
       $rec["merokok"]       = $this->get_var('merokok');
       $rec["obatobatan"]          = $this->get_var('obatobatan');
       $rec["lainlainkebiasaanhamil"] = $this->get_var('lainlainkebiasaanhamil');


//RIWAYAT PERSALINAN SEKARANG

       $rec["jenispersalinan"]        = $this->get_var('jenis_persalinan');
       $rec["lamasatu"]               = $this->get_var('satu');
       $rec["lamadua"]                = $this->get_var('dua');
       $rec["warna"]                  = $this->get_var('warna');
       $rec["warna2"]                 = $this->get_var('warna2');
       $rec["ditolongoleh"]           = $this->get_var('ditolongoleh');
       $rec["ketuban"]                = $this->get_var('ketuban');
       $rec["komplikasiibu"]          = $this->get_var('komplikasiibu');
       $rec["komplikasibayi"]         = $this->get_var('komplikasibayi');
       
//KEADAAN PERSALINAN SEKARANG | NILAI APGAR       

       $rec["apereance1"]               = $this->get_var('apereance1');
       $rec["apereance2"]               = $this->get_var('apereance2');
       $rec["nadi1"]                    = $this->get_var('nadi1');
       $rec["nadi2"]                    = $this->get_var('nadi2');
       $rec["grimace1"]                 = $this->get_var('grimace1');
       $rec["grimace2"]                 = $this->get_var('grimace2');
       $rec["otot1"]                    = $this->get_var('otot1');
       $rec["otot2"]                    = $this->get_var('otot2');
       $rec["respiratory1"]             = $this->get_var('respiratory1');
       $rec["respiratory2"]             = $this->get_var('respiratory2');
       $rec["total1"]                   = $this->get_var('total1');
       $rec["total2"]                   = $this->get_var('total2');
 
//RETUTIASI       

       $rec["lendir"]                      = $this->get_var('lendir');
       $rec["ambu"]                        = $this->get_var('ambu');
       $rec["lamanyaambu"]                 = $this->get_var('lamanyaambu');
       $rec["rangsang"]                    = $this->get_var('rangsang');
       $rec["mjantung"]                    = $this->get_var('mjantung');
       $rec["lamanyamjantung"]             = $this->get_var('lamanyamjantung');
       $rec["intubasi"]                    = $this->get_var('intubasi');
       $rec["lamanyaintubasi"]             = $this->get_var('lamanyaintubasi');
       $rec["oksigen"]                     = $this->get_var('oksigen');
       $rec["lamanyaoksigen"]              = $this->get_var('lamanyaoksigen');
       $rec["terapi"]                      = $this->get_var('terapi');
       $rec["keterangan"]                  = $this->get_var('keterangan');


/*
        echo '<pre>';
        print_r($rec);
        echo '</pre>';
*/
        
        $sql_ce         = "SELECT idkb, mompid,regpid FROM pengkajian_bayi WHERE regpid='".$this->get_var('regpid')."' AND mompid='".$this->get_var('mompid')."'";
        $rs_ce          = $base->dbquery($sql_ce);
        
        $regpidcek      = $rs_ce->fields['regpid'];
        $pidcek         = $rs_ce->fields['mompid'];
        $idkb           = $rs_ce->fields['idkb'];
        
        if( $this->get_var('regpid')== $regpidcek AND $this->get_var('mompid')== $pidcek ){
        
            $mode   = 'edit';
            }else{
            $mode   = 'add';
          }

        if($mode == 'edit')
		{
			
			$sql = "SELECT * FROM pengkajian_bayi  WHERE idkb ='".$idkb."'";
			
			$rs = $base->db->Execute($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $rec);
			
//			$base->db->debug=true;
		}
		else{

			$sql = "SELECT * FROM pengkajian_bayi WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $rec);
//			$base->db->debug=true;
		}
        
		if ($rs)
		{
		  
        //TAB PEMERIKSAAN
        
                $rec2["keadaanumum"]        = $this->get_var('keadaanumum');
                $rec2["suhu"]               = $this->get_var('suhu');
                $rec2["beratbadan"]         = $this->get_var('beratbadan');
                $rec2["pernapasan"]         = $this->get_var('pernapasan');
                $rec2["pernapasan2"]        = $this->get_var('pernapasan2');
                $rec2["panjangbadan"]       = $this->get_var('panjangbadan');
                $rec2["denyutnadi"]         = $this->get_var('denyutnadi');
                $rec2["denyut"]             = $this->get_var('denyut');
                
        //KEPALA        
                $rec2["bentukkepala"]       = $this->get_var('bentukkepala');
                $rec2["fontanel"]           = $this->get_var('fontanel');
                $rec2["molding"]            = $this->get_var('molding');
                $rec2["muka"]               = $this->get_var('muka');
                $rec2["caput_succedaneum"]  = $this->get_var('caput_succedaneum');
                $rec2["cephal_hematoorn"]   = $this->get_var('cephal_hematoorn');
                
        // MATA
                $rec2["conjungtiva"]         = $this->get_var('conjungtiva');
                $rec2["bolamata"]            = $this->get_var('bolamata');
                $rec2["sclera"]              = $this->get_var('sclera');
                $rec2["gerakanbolamata"]     = $this->get_var('gerakanbolamata');
                
        //TELINGA
        
                $rec2["bentuktelinga"]       = $this->get_var('bentuktelinga');
                $rec2["posisitelinga"]       = $this->get_var('posisitelinga');
                $rec2["lobangtelinga"]       = $this->get_var('lobangtelinga');
             
                $rec2["bibir"]               = $this->get_var('bibir');
                $rec2["leher"]               = $this->get_var('leher');
                $rec2["dada"]                = $this->get_var('dada');
                $rec2["talipusat"]           = $this->get_var('talipusat');

                $rec2["posisipunggung"]      = $this->get_var('posisipunggung');
        
        // PUNGGUNG
                $rec2["tulangpunggung"]      = $this->get_var('tulangpunggung');
                $rec2["kelainanpunggung"]    = $this->get_var('kelainanpunggung');
        
        //EKSTERNITAS
                $rec2["eksternitasatas"]     = $this->get_var('eksternitasatas');
                $rec2["eksternitasbawah"]    = $this->get_var('eksternitasbawah');
        
        // ABDOMEN
                $rec2["abdomenbentuk"]      = $this->get_var('abdomenbentuk');
                $rec2["kelainanabdomen"]    = $this->get_var('kelainanabdomen');
                $rec2["abdomenpalpasi"]     = $this->get_var('abdomenpalpasi');
        
        //GENETALIA
                $rec2["genetaliajeniskelamin"]     = $this->get_var('genetaliajeniskelamin');
                $rec2["kelainangenetalia"]         = $this->get_var('kelainangenetalia');
        
                $rec2["anus"]                      = $this->get_var('anus');
        
        //REFLEKS
                $rec2["reflekssucking"]         = $this->get_var('reflekssucking');
                $rec2["refleksrooling"]         = $this->get_var('refleksrooling');
                $rec2["refleksgrasp"]           = $this->get_var('refleksgrasp');
                $rec2["refleksmoro"]            = $this->get_var('refleksmoro');
                $rec2["refleksbabinski"]        = $this->get_var('refleksbabinski');
                $rec2["reflekstonic"]           = $this->get_var('reflekstonic');
        
        // ANTROPOMETRI
                $rec2["antropometrikepala"]            = $this->get_var('antropometrikepala');
                $rec2["antropometridada"]              = $this->get_var('antropometridada');
                $rec2["antropometrilenganatas"]        = $this->get_var('antropometrilenganatas');
            
        // ELIMINASI
                $rec2["eliminasimiksi"]                = $this->get_var('eliminasimiksi');
                $rec2["eliminasimeconeum"]             = $this->get_var('eliminasimeconeum');
        
        // LAB
                $rec2["labhb"]                        = $this->get_var('labhb');
                $rec2["labgol"]                       = $this->get_var('labgol');
                $rec2["labbilirubin"]                 = $this->get_var('labbilirubin');
                $rec2["labht"]                        = $this->get_var('labht');
  
        $sql_periksa        = "SELECT kpbid, mompid,regpid FROM pengkajian_pemeriksaan_bayi WHERE regpid='".$this->get_var('regpid')."' AND mompid='".$this->get_var('mompid')."'";
        $rs_periksa         = $base->dbquery($sql_periksa);
        
        $kpbid              = $rs_periksa->fields['kpbid'];
        //$rec2["idkb"]       = $idkb;
        $rec2["mompid"]        = $this->get_var('mompid');
        $rec2["regpid"]        = $this->get_var('regpid');
               
/*
         echo '<pre>';
            print_r($rec2);
         echo '</pre>';
*/

        if ($kpbid==''){
            $modeperiksa    = 'add';
        }else{
            $modeperiksa    = 'edit';
        }


        if($modeperiksa == 'edit')
		{
			
			$sqlp = "SELECT * FROM pengkajian_pemeriksaan_bayi  WHERE regpid='".$this->get_var('regpid')."' AND mompid='".$this->get_var('mompid')."'";
			$rsp     = $base->db->Execute($sqlp);
			$newsqlp = $base->db->GetUpdateSQL($rsp, $rec2);
	//		$base->db->debug=true;
		}
		else{

			$sqlp = "SELECT * FROM pengkajian_pemeriksaan_bayi WHERE 1=2";
			$rsp  = $base->dbQuery($sqlp);
			$newsqlp = $base->db->GetInsertSQL($rsp, $rec2);
			//$base->db->debug=true;
		}


          	if ($rsp)
        		{
        			$base->db->commitTrans();        
                }else{
                    
        			$emsg = $base->db->errormsg();
        			$base->db->rollBackTrans();
        		}
        		$base->kcfg['soft_error'] = false;
        		$rsp = $base->dbquery($newsqlp);
        		$base->kcfg['soft_error'] = false;

        		$base->db->commitTrans();
		}
		else
		{
    			$emsg = $base->db->errormsg();
    			$base->db->rollBackTrans();
		}
		$base->kcfg['soft_error'] = true;
		$rs = $base->dbquery($newsql);
		$base->kcfg['soft_error'] = false;
	
    
			//if error ...
			if ($rs == FALSE){
				//$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
				die("<script language>alert('".$base->db->errormsg()."');</script>");
			 	return;
			}
		  else
		  {
			//die();
            
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');
            window.location.replace('?mod=kajian_pasien_bayi&page=pengkajian&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('mompid')."&".MYSID."')
            </script>");
		  }
        
        
        
      }
}
?>
