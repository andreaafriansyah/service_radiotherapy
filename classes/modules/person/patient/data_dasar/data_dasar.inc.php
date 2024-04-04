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
	
	function sub_data_dasar($base) /*{{{*/
	{
		//echo "icep";
        //last modifikasi icep 290413
        $is_print	= $this->get_var('is_print');
		//$tpl=$base->_get_tpl('dok_keperawatan_data_dasar_pengkajian.html');
  		$regpid = @intval($this->get_var('regpid'));
	  	$pid=intval($this->get_var('pid'));
	 	$d = new dateparse;
        //$base->db->debug = true;
        if ($is_print != 't' )
			$tpl=$base->_get_tpl('dok_keperawatan_data_dasar_pengkajian.html');
		else
			$tpl=$base->_get_tpl('dok_keperawatan_data_dasar_pengkajian_prn.html');
        
  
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
                //icep
                'sl_shift0' => ($rs2->fields['shift']=='0')? 'selected="selected"' : '',
				'sl_shift1' => ($rs2->fields['shift']=='1')? 'selected="selected"' : '',
                'sl_shift2' => ($rs2->fields['shift']=='2')? 'selected="selected"' : '',
                'sl_shift3' => ($rs2->fields['shift']=='3')? 'selected="selected"' : '',
                
			));
            //icep
			if($rs2->fields['shift']=='1'){
			     $vshift = $base->getLang('Pagi');
			}else if($rs2->fields['shift']=='2'){
			     $vshift = $base->getLang('Siang');
			}else if($rs2->fields['shift']=='3'){
			     $vshift = $base->getLang('Sore');
			}else{
			     $vshift = '';
			}
            
            if($rs2->fields['anakdapat']=='1'){
                $vanakmendapat = $base->getLang('Asi');
            }else if ($rs2->fields['anakdapat']=='2'){
                $vanakmendapat = $base->getLang('Susu buatan');
            }else if ($rs2->fields['anakdapat']=='3'){
                $vanakmendapat = $base->getLang('Lainnya');
            }else{
                $vanakmendapat = '';
            }
			
			$sql3 = "SELECT *
				FROM regpatient 
				WHERE
				  regpid='{$regpid}' and is_discharged = 'false'";
			 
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
                //icep
                'vdisable'		=> $disable,
                'print'		    => $base->getLang('print'),
                'vshift'        => $vshift,
                'vis_finish'    => ($rs2->fields['is_finish']=='t') ? $base->getLang('Yes') : $base->getLang('No'),
                'vanakmendapat' => $vanakmendapat,
                'TITLE'         => $base->getLang('Data Dasar Pengkajian'),
                'V_NOW'         => $d->dbtstamp2stringlong(date("Y-m-d H:i:s")),
                'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
                                                   'WHERE confname = \'city\''),
                'NOREG'         => $this->get_admit_id($regpid),				
    			'NORM'          => $this->get_medical_record_id($pid),
                'PASIEN'        => $base->dbGetOne('SELECT name_real FROM person WHERE pid='.$pid),
                'SID'           => MYSID,
                'edit'          => $base->getLang('edit'),
                'SHOWEDIT'      =>  ($rs2->fields['is_finish']=='t') ? '' : 'none',
		));
		
		$this->tpl=$tpl;
	  
	  }/*}}}*/
      
    function sub_otorisasi_editdatadasar($base)/*{{{*/
	{
        $pid    = $this->get_var('pid');
        $regpid = $this->get_var('regpid');
        $oddid  = $this->get_var('oddid');
        $created_id =  $_SESSION['userdata']->pid;
		$tgl = Date('Y-m-d H:i:s');
        $berhasil = 0;
         
        $rec["update_id"]		= $created_id;
        $rec["update_date"] 	= $tgl;
        $rec["is_finish"] 	    = 'f';
        $sql = "SELECT * FROM ops_data_dasar WHERE oddid =". $this->P['oddid'];
        
        $base->debug=true;
        $rs = $base->db->Execute($sql);
        $newsql = $base->db->GetUpdateSQL($rs, $rec); 
        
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
        	$berhasil = 0;
        }
        else
        {
            $berhasil = 1;
        }
        
        /*if($pid=='')
            $berhasil = 0;
        else
            $berhasil = 1;*/
            
        die("$berhasil");
	}/*}}}*/
	
	function sub_add_datadasar($base) /*{{{*/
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
  		//$rec["is_imunisasidasar"]	= $this->P['datemovement'];	
        $rec["is_imunisasidasar"]	= $this->P['imunisasidasarcheck'];	//icep
 		$rec["imunisasiulang"]	= $this->P['imunisasiulang'];
  		//$rec["is_imunisasiulang"]	= $this->P['datemovement'];	
        $rec["is_imunisasiulang"]	= $this->P['imunisasiulangcheck'];	//icep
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
  		
        //echo "dasar".$rec["is_imunisasidasar"]." ulang".$rec["is_imunisasiulang"];
		//die();	
		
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
	
	function _get_value_radiobutton($value) { /*{{{*/
	
		//echo($value);
	
		if ($value == '0') {
			$var0 = 'checked="checked"';
			$var1 = $var2 = $var3 = $var4 = '';
		} elseif ($value == '1') {
			$var0 = $var2 = $var3 = $var4 = '';
			$var1 = 'checked="checked"';
		} elseif ($value == '2') {
			$var0 = $var1 = $var3 = $var4 = '';
			$var2 = 'checked="checked"';
		}  elseif ($value == '3') {
			$var0 = $var1 = $var2 = $var4 = '';
			$var3 = 'checked="checked"';
		}  elseif ($value == '3') {
			$var0 = $var1 = $var2 = $var3 = '';
			$var4 = 'checked="checked"';
		}else {
			$var0 = $var1 = $var2 = $var3 = '';
		}
		//echo($var0.":".$var1.":".$var2.":".$var3.":".$var4);
		//die($var0.$var1.$var2.$var3.$var4);
		return array($var0,$var1,$var2,$var3,$var4);
	}
	
	function _data_dasar_fisik($base,$tpl,$rs,$rs_ce) {
		
		//===== PEMERIKSAAN FISIK =====//
		$radio_sakit = $rs_ce->fields['radio_sakit']; 
		if ( $radio_sakit== '1' ) {
			$checked_sedang = 'checked="checked"' ;
			$checked_ringan = '' ;
			$checked_berat = '' ;
			$checked_tidak_sakit = '' ;
			$tpl->assign('KEADAAN_SAKIT','Sakit Sedang');
		} elseif($radio_sakit== '2') {
			$checked_sedang = '' ;
			$checked_ringan = 'checked="checked"' ;
			$checked_berat = '' ;
			$checked_tidak_sakit = '' ;
			$tpl->assign('KEADAAN_SAKIT','Sakit Ringan');
		} elseif($radio_sakit== '3') {
			$checked_sedang = '' ;
			$checked_ringan = '' ;
			$checked_berat = 'checked="checked"' ;
			$checked_tidak_sakit = '' ;
			$tpl->assign('KEADAAN_SAKIT','Sakit Berat');
		} elseif($radio_sakit== '4') {
			$checked_sedang = '' ;
			$checked_ringan = '' ;
			$checked_berat = '' ;
			$checked_tidak_sakit = 'checked="checked"' ;
			$tpl->assign('KEADAAN_SAKIT','Tidak Sakit');
		} else {
			$checked_sedang = '' ;
			$checked_ringan = '' ;
			$checked_berat = '' ;
			$checked_tidak_sakit = '' ;
			$tpl->assign('KEADAAN_SAKIT','');
		}
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['simpul_kesadaran']);
		$sadar1 = $checked[1]; $sadar0 = $checked[0];
		if ($checked[0] !='') $sadar='Sadar Sebagian';
		elseif ($checked[1] !='') $sadar='Sadar Penuh';
		else $sadar='';		
		$tpl->assign("SADAR",$sadar);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['kulit_turgor']);
		$turgor1 = $checked[1]; $turgor0 = $checked[0];
		if ($checked[0] !='') $turgor='Tidak Elastis';
		elseif ($checked[1] !='') $turgor='Elastis';
		else $turgor='';		
		$tpl->assign("TUGOR",$turgor);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['kulit_lesi']);
		$kulit_lesi1 = $checked[1]; $kulit_lesi0 = $checked[0];
		if ($checked[0] !='') $kulit_lesi='Tidak Ada';
		elseif ($checked[1] !='') $kulit_lesi='Ada';
		else $kulit_lesi='';		
		$tpl->assign("KULIT_LESI",$kulit_lesi);
				
		$checked = $this->_get_value_radiobutton($rs_ce->fields['mata_palpebrae']);
		$mata_palpebrae1 = $checked[1]; $mata_palpebrae0 = $checked[0];		
		if ($checked[0] !='') $mata_palpebrae='Tidak Oedem';
		elseif ($checked[1] !='') $mata_palpebrae='Oedem';
		else $mata_palpebrae='';		
		$tpl->assign("MATA_PALPEBRAE",$mata_palpebrae);
				
		$checked = $this->_get_value_radiobutton($rs_ce->fields['mata_sclera']);
		$mata_sclera1 = $checked[1]; $mata_sclera0 = $checked[0];			
		if ($checked[0] !='') $mata_sclera='Tidak Ikterik';
		elseif ($checked[1] !='') $mata_sclera='Ikterik';
		else $mata_sclera='';		
		$tpl->assign("MATA_SCLERA",$mata_sclera);
					
		$checked = $this->_get_value_radiobutton($rs_ce->fields['mata_konjungtiva']);
		$mata_konjungtiva1 = $checked[1]; $mata_konjungtiva0 = $checked[0];			
		if ($checked[0] !='') $mata_konjungtiva='Tidak Anemik';
		elseif ($checked[1] !='') $mata_konjungtiva='Anemik';
		else $mata_konjungtiva='';		
		$tpl->assign("MATA_KONJ",$mata_konjungtiva);
						
		$checked = $this->_get_value_radiobutton($rs_ce->fields['mata_pupil']);
		$mata_pupil1 = $checked[1]; $mata_pupil0 = $checked[0];			
		if ($checked[0] !='') $pupil='Tidak Isokor';
		elseif ($checked[1] !='') $pupil='Isokor';
		else $pupil='';		
		$tpl->assign("PUPIL",$pupil);
							
		$checked = $this->_get_value_radiobutton($rs_ce->fields['mata_bantu']);
		$mata_bantu1 = $checked[1]; $mata_bantu0 = $checked[0];		
		if ($checked[0] !='') $mata_bantu='Tidak Ada';
		elseif ($checked[1] !='') $mata_bantu='Ada';
		else $mata_bantu='';		
		$tpl->assign("MATA_BANTU",$mata_bantu);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['hidung_hygiene']);
		$hidung_hygiene1 = $checked[1]; $hidung_hygiene0 = $checked[0];	
		if ($checked[0] !='') $hidung_hygiene='Tidak Bersih';
		elseif ($checked[1] !='') $hidung_hygiene='Bersih';
		else $hidung_hygiene='';		
		$tpl->assign("HIDUNG_HYGIENE",$hidung_hygiene);
				
		$checked = $this->_get_value_radiobutton($rs_ce->fields['hidung_septum']);
		$hidung_septum1 = $checked[1]; $hidung_septum0 = $checked[0];	
		if ($checked[0] !='') $hidung_septum='Tidak Simitris';
		elseif ($checked[1] !='') $hidung_septum='Simitris';
		else $hidung_septum='';		
		$tpl->assign("HIDUNG_SEPTUM",$hidung_septum);
						
		$checked = $this->_get_value_radiobutton($rs_ce->fields['hidung_sekret']);
		$hidung_sekret1 = $checked[1]; $hidung_sekret0 = $checked[0];	
		if ($checked[0] !='') $hidung_sekret='Tidak Ada';
		elseif ($checked[1] !='') $hidung_sekret='Ada';
		else $hidung_sekret='';		
		$tpl->assign("HIDUNG_SEKRET",$hidung_sekret);
								
		$checked = $this->_get_value_radiobutton($rs_ce->fields['telinga_hygiene']);
		$telinga_hygiene1 = $checked[1]; $telinga_hygiene0 = $checked[0];	
		if ($checked[0] !='') $telinga_hygiene='Tidak Bersih';
		elseif ($checked[1] !='') $telinga_hygiene='Bersih';
		else $telinga_hygiene='';		
		$tpl->assign("TELINGA_HYGIENE",$telinga_hygiene);
										
		$checked = $this->_get_value_radiobutton($rs_ce->fields['telinga_sekrat']);
		$telinga_sekrat1 = $checked[1]; $telinga_sekrat0 = $checked[0];			
		if ($checked[0] !='') $telinga_sekrat='Tidak Ada';
		elseif ($checked[1] !='') $telinga_sekrat='Ada';
		else $telinga_sekrat='';		
		$tpl->assign("TELINGA_SEKRAT",$telinga_sekrat);
										
		$checked = $this->_get_value_radiobutton($rs_ce->fields['bantu_telinga']);
		$bantu_telinga1 = $checked[1]; $bantu_telinga0 = $checked[0];		
		if ($checked[0] !='') $bantu_telinga='Tidak Ada';
		elseif ($checked[1] !='') $bantu_telinga='Ada';
		else $bantu_telinga='';		
		$tpl->assign("BANTU_TELINGA",$bantu_telinga);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['rongga_mulut']);
		$rongga_mulut1 = $checked[1]; $rongga_mulut0 = $checked[0];			
		if ($checked[0] !='') $rongga_mulut='Tidak Bersih';
		elseif ($checked[1] !='') $rongga_mulut='Bersih';
		else $rongga_mulut='';		
		$tpl->assign("RONGGA_MULUT",$rongga_mulut);
			
		$checked = $this->_get_value_radiobutton($rs_ce->fields['lidah']);
		$lidah1 = $checked[1]; $lidah0 = $checked[0];		
		if ($checked[0] !='') $lidah='Tidak Bersih';
		elseif ($checked[1] !='') $lidah='Bersih';
		else $lidah='';		
		$tpl->assign("LIDAH",$lidah);
			
		$checked = $this->_get_value_radiobutton($rs_ce->fields['gusi']);
		$gusi1 = $checked[1]; $gusi0 = $checked[0];		
		if ($checked[0] !='') $gusi='Tidak Bersih';
		elseif ($checked[1] !='') $gusi='Bersih';
		else $gusi='';		
		$tpl->assign("GUSI",$gusi);
			
		$checked = $this->_get_value_radiobutton($rs_ce->fields['gigi_geligi']);
		$gigi_geligi1 = $checked[1]; $gigi_geligi0 = $checked[0];	
		if ($checked[0] !='') $gigi_geligi='Tidak Bersih';
		elseif ($checked[1] !='') $gigi_geligi='Bersih';
		else $gigi_geligi='';		
		$tpl->assign("GIGI_GELIGI",$gigi_geligi);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['tonsil']);
		$tonsil0 = $checked[0]; $tonsil1 = $checked[1];
		$tonsil2 = $checked[2];
		if ($checked[0] !='') $tonsil='T0';
		elseif ($checked[1] !='') $tonsil='T1';
		elseif ($checked[2] !='') $tonsil='T2';
		else $tonsil='';		
		$tpl->assign("TONSIL",$tonsil);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['mukosa_mulut']);
		$mukosa_mulut1 = $checked[1]; $mukosa_mulut0 = $checked[0];		
		if ($checked[0] !='') $mukosa_mulut='Kering';
		elseif ($checked[1] !='') $mukosa_mulut='Lembab';
		else $mukosa_mulut='';		
		$tpl->assign("MUKOSA_MULUT",$mukosa_mulut);
		
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['getah_bening']);
		$getah_bening1 = $checked[1]; $getah_bening0 = $checked[0];		
		if ($checked[0] !='') $getah_bening='Tidak Teraba';
		elseif ($checked[1] !='') $getah_bening='Teraba';
		else $getah_bening='';		
		$tpl->assign("KGB",$getah_bening);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['tyroid']);
		$tyroid1 = $checked[1]; $tyroid0 = $checked[0];			
		if ($checked[0] !='') $tyroid='Tidak Teraba';
		elseif ($checked[1] !='') $tyroid='Teraba';
		else $tyroid='';		
		$tpl->assign("TYROID",$tyroid);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['tengkuk']);
		$tengkuk1 = $checked[1]; $tengkuk0 = $checked[0];			
		if ($checked[0] !='') $tengkuk='Positif';
		elseif ($checked[1] !='') $tengkuk='Negatif';
		else $tengkuk='';		
		$tpl->assign("TENGKUK",$tengkuk);
		
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['thorax_btk']);
		$thorax_btk1 = $checked[1]; $thorax_btk0 = $checked[0];			
		if ($checked[0] !='') $thorax_btk='Tidak Simitrik';
		elseif ($checked[1] !='') $thorax_btk='Simitrik';
		else $thorax_btk='';		
		$tpl->assign("THRAX_BTK",$thorax_btk);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['thorax_nafas']);
		$thorax_nafas1 = $checked[1]; $thorax_nafas0 = $checked[0];		
		if ($checked[0] !='') $thorax_nafas='Tidak';
		elseif ($checked[1] !='') $thorax_nafas='Versikuler';
		else $thorax_nafas='';		
		$tpl->assign("THRAX_NFS",$thorax_nafas);
		
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['jantung_bunyi']);
		$jantung_bunyi1 = $checked[1]; $jantung_bunyi0 = $checked[0];	
		if ($checked[0] !='') $jantung_bunyi='Tidak';
		elseif ($checked[1] !='') $jantung_bunyi='Tunggal';
		else $jantung_bunyi='';		
		$tpl->assign("JNTUNG_BUNYI",$jantung_bunyi);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['jantung_irama']);
		$jantung_irama1 = $checked[1]; $jantung_irama0 = $checked[0];	
		if ($checked[0] !='') $jantung_irama='Tidak Teratur';
		elseif ($checked[1] !='') $jantung_irama='Teratur';
		else $jantung_irama='';		
		$tpl->assign("JNTUNG_IRAMA",$jantung_irama);
		
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['bentuk_payudara']);
		$bentuk_payudara1 = $checked[1]; $bentuk_payudara0 = $checked[0];	
		if ($checked[0] !='') $bentuk_payudara='Tidak Simitrik';
		elseif ($checked[1] !='') $bentuk_payudara='Simitrik';
		else $bentuk_payudara='';		
		$tpl->assign("BTK_PD",$bentuk_payudara);
				
		$checked = $this->_get_value_radiobutton($rs_ce->fields['benjolan_payudara']);
		$benjolan_payudara1 = $checked[1]; $benjolan_payudara0 = $checked[0];
		if ($checked[0] !='') $benjolan_payudara='Tidak Teraba';
		elseif ($checked[1] !='') $benjolan_payudara='Teraba';
		else $benjolan_payudara='';		
		$tpl->assign("BENJOL_PD",$benjolan_payudara);
				
		$checked = $this->_get_value_radiobutton($rs_ce->fields['lok_payudara']);
		$lok_payudara1 = $checked[1]; $lok_payudara0 = $checked[0];
		if ($checked[0] !='') $lok_payudara='Tidak Ada';
		elseif ($checked[1] !='') $lok_payudara='Ada, di daerah '.$rs_ce->fields['daerah_payudara'];
		else $lok_payudara='';		
		$tpl->assign("LOK_PD",$lok_payudara);
				
		$checked = $this->_get_value_radiobutton($rs_ce->fields['cairan_susu']);
		$cairan_susu1 = $checked[1]; $cairan_susu0 = $checked[0];
		if ($checked[0] !='') $cairan_susu='Tidak Ada';
		elseif ($checked[1] !='') $cairan_susu='Ada';
		else $cairan_susu='';		
		$tpl->assign("CAIRAN_SUSU",$cairan_susu);	
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['keadaan_abdomen']);
		$keadaan_abdomen0 = $checked[0]; $keadaan_abdomen1 = $checked[1];
		$keadaan_abdomen2 = $checked[2];
		if ($checked[0] !='') $keadaan_abdomen='Supel';
		elseif ($checked[1] !='') $keadaan_abdomen='Tegang';
		elseif ($checked[2] !='') $keadaan_abdomen='Kembung';
		else $keadaan_abdomen='';		
		$tpl->assign("KEADAAN_ABDOMEN",$keadaan_abdomen);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['nyeri_tekan']);
		$nyeri_tekan1 = $checked[1]; $nyeri_tekan0 = $checked[0];
		if ($checked[0] !='') $nyeri_tekan='Tidak Ada';
		elseif ($checked[1] !='') $nyeri_tekan='Ada';
		else $nyeri_tekan='';		
		$tpl->assign("NYERI_TEKAN",$nyeri_tekan);	
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['lok_abdomen']);
		$lok_abdomen1 = $checked[1]; $lok_abdomen0 = $checked[0];	
		if ($checked[0] !='') $lok_abdomen='Tidak Ada';
		elseif ($checked[1] !='') $lok_abdomen='Ada, di daerah '.$rs_ce->fields['daerah_abdomen'];
		else $lok_abdomen='';		
		$tpl->assign("LOK_ABDOMEN",$lok_abdomen);	
		
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['pembesaran_kelenjar']);
		$pembesaran_kelenjar1 = $checked[1]; $pembesaran_kelenjar0 = $checked[0];	
		if ($checked[0] !='') $pembesaran='Tidak Teraba';
		elseif ($checked[1] !='') $pembesaran='Teraba';
		else $pembesaran='';		
		$tpl->assign("PEMBESARAN",$pembesaran);	
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['nyeri_kelenjar']);
		$nyeri_kelenjar1 = $checked[1]; $nyeri_kelenjar0 = $checked[0];	
		if ($checked[0] !='') $nyeri_kelenjar='Tidak Ada';
		elseif ($checked[1] !='') $nyeri_kelenjar='Ada';
		else $nyeri_kelenjar='';		
		$tpl->assign("NYERI_KLJR",$nyeri_kelenjar);	
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['genitalia_hygiene']);
		$genitalia_hygiene1 = $checked[1]; $genitalia_hygiene0 = $checked[0];
		if ($checked[0] !='') $genitalia_hygiene='Tidak Bersih';
		elseif ($checked[1] !='') $genitalia_hygiene='Bersih';
		else $genitalia_hygiene='';		
		$tpl->assign("GENITALIA_HYGIENE",$genitalia_hygiene);	
		
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['anus_hygiene']);
		$anus_hygiene1 = $checked[1]; $anus_hygiene0 = $checked[0];
		if ($checked[0] !='') $anus='Tidak Bersih';
		elseif ($checked[1] !='') $anus='Bersih';
		else $anus='';		
		$tpl->assign("ANUS",$anus);	
		
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['lengan_oedema']);
		$lengan_oedema1 = $checked[1]; $lengan_oedema0 = $checked[0];
		if ($checked[0] !='') $lengan_oedema='Tidak Ada';
		elseif ($checked[1] !='') $lengan_oedema='Ada';
		else $lengan_oedema='';		
		$tpl->assign("LENGAN_OEDEMA",$lengan_oedema);	
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['lengan_lemah']);
		$lengan_lemah1 = $checked[1]; $lengan_lemah0 = $checked[0];
		if ($checked[0] !='') $lengan_lemah='Tidak Ada';
		elseif ($checked[1] !='') $lengan_lemah='Ada';
		else $lengan_lemah='';		
		$tpl->assign("LENGAN_LEMAH",$lengan_lemah);	
				
		$checked = $this->_get_value_radiobutton($rs_ce->fields['lengan_akral']);
		$lengan_akral1 = $checked[1]; $lengan_akral0 = $checked[0];
		if ($checked[0] !='') $lengan_akral='Dingin';
		elseif ($checked[1] !='') $lengan_akral='Hangat';
		else $lengan_akral='';		
		$tpl->assign("LENGAN_AKRAL",$lengan_akral);	
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['lengan_hygiene']);
		$lengan_hygiene1 = $checked[1]; $lengan_hygiene0 = $checked[0];
		if ($checked[0] !='') $lengan_hygiene='Tidak Bersih';
		elseif ($checked[1] !='') $lengan_hygiene='Bersih';
		else $lengan_hygiene='';		
		$tpl->assign("LENGAN_HYGIENE",$lengan_hygiene);	
		
		
		$tpl->Assign(array(
			'checked_sedang'		=> $checked_sedang,
			'checked_ringan'		=> $checked_ringan,
			'checked_berat'			=> $checked_berat,
			'checked_tidak_sakit'	=> $checked_tidak_sakit,
			'VALASAN_SAKIT'			=> $rs_ce->fields['alasan_fisik'],
			'VRESPON_MATA'			=> $rs_ce->fields['respon_mata'],
			'VRESPON_VERBAL'		=> $rs_ce->fields['respon_verbal'],
			'VRESPON_MOTORIK'		=> $rs_ce->fields['respon_motorik'],
			'VJML_KESADARAN'		=> $rs_ce->fields['jml_kesadaran'],
			'sadar1' 				=> $sadar1,
			'sadar0' 				=> $sadar0,
			'turgor1' 				=> $turgor1,
			'turgor0' 				=> $turgor0,
			'kulit_lesi1' 			=> $kulit_lesi1,
			'kulit_lesi0' 			=> $kulit_lesi0,
			'VJNS_LESI'				=> $rs_ce->fields['jns_lesi'],
			'VLAIN_KULIT'			=> $rs_ce->fields['lain_kulit'],
			'mata_palpebrae1' 		=> $mata_palpebrae1,
			'mata_palpebrae0' 		=> $mata_palpebrae0,
			'mata_sclera1' 			=> $mata_sclera1,
			'mata_sclera0' 			=> $mata_sclera0,
			'mata_konjungtiva1' 	=> $mata_konjungtiva1,
			'mata_konjungtiva0' 	=> $mata_konjungtiva0,
			'mata_pupil1' 			=> $mata_pupil1,
			'mata_pupil0' 			=> $mata_pupil0,
			'mata_bantu1' 			=> $mata_bantu1,
			'mata_bantu0' 			=> $mata_bantu0,
			'VMATA_KN' 				=> $rs_ce->fields['mata_kn'],
			'VMATA_KR' 				=> $rs_ce->fields['mata_kr'],
			'VLAIN_MATA' 			=> $rs_ce->fields['lain_mata'],
			'hidung_hygiene1' 		=> $hidung_hygiene1,
			'hidung_hygiene0' 		=> $hidung_hygiene0,
			'hidung_septum1' 		=> $hidung_septum1,
			'hidung_septum0' 		=> $hidung_septum0,
			'hidung_sekret1' 		=> $hidung_sekret1,
			'hidung_sekret0' 		=> $hidung_sekret0,
			'VLAIN_HIDUNG' 			=> $rs_ce->fields['lain_hidung'],
			'telinga_hygiene1' 		=> $telinga_hygiene1,
			'telinga_hygiene0' 		=> $telinga_hygiene0,
			'telinga_sekrat1' 		=> $telinga_sekrat1,
			'telinga_sekrat0' 		=> $telinga_sekrat0,
			'bantu_telinga1' 		=> $bantu_telinga1,
			'bantu_telinga0' 		=> $bantu_telinga0,
			'VLAIN_TELINGA' 		=> $rs_ce->fields['lain_telinga'],
			'rongga_mulut1' 		=> $rongga_mulut1,
			'rongga_mulut0' 		=> $rongga_mulut0,
			'lidah1' 				=> $lidah1,
			'lidah0' 				=> $lidah0,
			'gusi1' 				=> $gusi1,
			'gusi0' 				=> $gusi0,
			'gigi_geligi1' 			=> $gigi_geligi1,
			'gigi_geligi0' 			=> $gigi_geligi0,
			'VJML_GIGI' 			=> $rs_ce->fields['jml_gigi'],
			'tonsil0' 				=> $tonsil0,
			'tonsil1' 				=> $tonsil1,
			'tonsil2' 				=> $tonsil2,
			'mukosa_mulut1' 		=> $mukosa_mulut1,
			'mukosa_mulut0' 		=> $mukosa_mulut0,
			'VLAIN_RONGGA_MULUT' 	=> $rs_ce->fields['lain_rongga_mulut'],
			'getah_bening1' 		=> $getah_bening1,
			'getah_bening0' 		=> $getah_bening0,
			'tyroid1' 				=> $tyroid1,
			'tyroid0' 				=> $tyroid0,
			'tengkuk1' 				=> $tengkuk1,
			'tengkuk0' 				=> $tengkuk0,
			'VLAIN_LEHER' 			=> $rs_ce->fields['lain_leher'],
			'thorax_btk1' 			=> $thorax_btk1,
			'thorax_btk0' 			=> $thorax_btk0,
			'thorax_nafas1' 		=> $thorax_nafas1,
			'thorax_nafas0' 		=> $thorax_nafas0,
			'VLAIN_THORAX' 			=> $rs_ce->fields['lain_thorax'],
			'jantung_bunyi1' 		=> $jantung_bunyi1,
			'jantung_bunyi0' 		=> $jantung_bunyi0,
			'jantung_irama1' 		=> $jantung_irama1,
			'jantung_irama0' 		=> $jantung_irama0,
			'VICTUS_CORDIS' 		=> $rs_ce->fields['lok_ictus_cordis'],
			'VHEART_RATE' 			=> $rs_ce->fields['heart_rate'],
			'VLAIN_JANTUNG' 		=> $rs_ce->fields['lain_jantung'],
			'bentuk_payudara1' 		=> $bentuk_payudara1,
			'bentuk_payudara0'		=> $bentuk_payudara0,
			'benjolan_payudara1'	=> $benjolan_payudara1,
			'benjolan_payudara0'	=> $benjolan_payudara0,
			'lok_payudara1'			=> $lok_payudara1,
			'VDAERAH_PAYUDARA'		=> $rs_ce->fields['daerah_payudara'],
			'lok_payudara0'			=> $lok_payudara0,
			'dis_payudara'			=> ($lok_payudara0 != '')? 'disabled="disabled"' : '',
			'cairan_susu1' 			=> $cairan_susu1,
			'cairan_susu0' 			=> $cairan_susu0,
			'VLAIN_PAYUDARA'		=> $rs_ce->fields['lain_payudara'],
			'keadaan_abdomen0'		=> $keadaan_abdomen0,
			'keadaan_abdomen1'		=> $keadaan_abdomen1,
			'keadaan_abdomen2'		=> $keadaan_abdomen2,
			'nyeri_tekan1' 			=> $nyeri_tekan1,
			'nyeri_tekan0' 			=> $nyeri_tekan0,
			'VSKALA_ABDOMEN'		=> $rs_ce->fields['skala_abdomen'],
			'VDAERAH_ABDOMEN'		=> $rs_ce->fields['daerah_abdomen'],
			'lok_abdomen1' 			=> $lok_abdomen1,
			'lok_abdomen0' 			=> $lok_abdomen0,
			'dis_abdomen' 			=> ($lok_abdomen0 != '')?'disabled="disabled"' : '',
			'VLAIN_ABDOMEN'			=> $rs_ce->fields['lain_abdomen'],
			'pembesaran_kelenjar1'	=> $pembesaran_kelenjar1,
			'pembesaran_kelenjar0'	=> $pembesaran_kelenjar0,
			'nyeri_kelenjar1'		=> $nyeri_kelenjar1,
			'nyeri_kelenjar0'		=> $nyeri_kelenjar0,
			'genitalia_hygiene1'	=> $genitalia_hygiene1,
			'genitalia_hygiene0'	=> $genitalia_hygiene0,
			'VLAIN_GENITALIA'		=> $rs_ce->fields['lain_genitalia'],
			'anus_hygiene1'			=> $anus_hygiene1,
			'anus_hygiene0'			=> $anus_hygiene0,
			'VLAIN_ANUS' 			=> $rs_ce->fields['lain_anus'],
			'lengan_oedema1'		=> $lengan_oedema1,
			'lengan_oedema0'		=> $lengan_oedema0,
			'lengan_lemah1'			=> $lengan_lemah1,
			'lengan_lemah0'			=> $lengan_lemah0,
			'VLINGKAR_LENGAN'		=> $rs_ce->fields['lingkar_lengan'],
			'lengan_akral1'			=> $lengan_akral1,
			'lengan_akral0'			=> $lengan_akral0,
			'lengan_hygiene1'		=> $lengan_hygiene1,
			'lengan_hygiene0'		=> $lengan_hygiene0,
			
		));
		//===== PEMERIKSAAN FISIK =====//
	}
	
	function _data_dasar_pola_sehat($base,$tpl,$rs,$rs_ce) {
		$checked = $this->_get_value_radiobutton($rs_ce->fields['tampil_umum']);
		$tampil_umum0 = $checked[0]; $tampil_umum1 = $checked[1];
		if ($checked[0] !='') $pola_sehat1='Tidak Bersih';
		elseif ($checked[1] !='') $pola_sehat1='Bersih';
		else $pola_sehat1='';		
		$tpl->assign("POLA_SEHAT1",$pola_sehat1);	
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['mengatasi_sakit']);
		$tampil_umum0 = $checked[0]; $tampil_umum1 = $checked[1];
		if ($checked[0] !='') $pola_sehat2='Obat Warung';
		elseif ($checked[1] !='') $pola_sehat2='Berobat Dokter';
		else $pola_sehat2='';		
		$tpl->assign("POLA_SEHAT2",$pola_sehat2);					
				
		$checked = $this->_get_value_radiobutton($rs_ce->fields['kebiasaan_rugi']);
		$kebiasaan_rugi0 = $checked[0]; $kebiasaan_rugi1 = $checked[1];
		if ($checked[0] !='') $pola_sehat3='Tidak Ada';
		elseif ($checked[1] !='') $pola_sehat3='Ada';
		else $pola_sehat3='';		
		$tpl->assign("POLA_SEHAT3",$pola_sehat3);	
				
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['rad_keluh_makan']);
		$rad_keluh_makan0 = $checked[0]; $rad_keluh_makan1 = $checked[1];
		if ($checked[0] !='') $pola_sehat4='Tidat Ada';
		elseif ($checked[1] !='') $pola_sehat4='Ada, '.$rs_ce->fields['keluh_makan'];
		else $pola_sehat4='';		
		$tpl->assign("POLA_SEHAT4",$pola_sehat4);	
				
		$checked = $this->_get_value_radiobutton($rs_ce->fields['rad_keluh_minum']);
		$rad_keluh_minum0 = $checked[0]; $rad_keluh_minum1 = $checked[1];
		if ($checked[0] !='') $pola_sehat5='Tidat Ada';
		elseif ($checked[1] !='') $pola_sehat5='Ada '.$rs_ce->fields['keluh_minum'];
		else $pola_sehat5='';		
		$tpl->assign("POLA_SEHAT5",$pola_sehat5);	
				
		$checked = $this->_get_value_radiobutton($rs_ce->fields['rad_nyeri_telan']);
		$rad_nyeri_telan0 = $checked[0]; $rad_nyeri_telan1 = $checked[1];
		if ($checked[0] !='') $pola_sehat6='Tidat Ada';
		elseif ($checked[1] !='') $pola_sehat6='Ada, '.$rs_ce->fields['nyeri_telan'];
		else $pola_sehat6='';		
		$tpl->assign("POLA_SEHAT6",$pola_sehat6);	
				
		$checked = $this->_get_value_radiobutton($rs_ce->fields['rad_pantang_makan']);
		$rad_pantang_makan0 = $checked[0]; $rad_pantang_makan1 = $checked[1];
		if ($checked[0] !='') $pola_sehat7='Tidat Ada';
		elseif ($checked[1] !='') $pola_sehat7='Ada, '.$rs_ce->fields['pantang_makan'];
		else $pola_sehat7='';		
		$tpl->assign("POLA_SEHAT7",$pola_sehat7);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['rad_pantang_minum']);
		$rad_pantang_minum0 = $checked[0]; $rad_pantang_minum1 = $checked[1];
		if ($checked[0] !='') $pola_sehat8='Tidat Ada';
		elseif ($checked[1] !='') $pola_sehat8='Ada, '.$rs_ce->fields['pantang_minum'];
		else $pola_sehat8='';		
		$tpl->assign("POLA_SEHAT8",$pola_sehat8);
		

		$checked = $this->_get_value_radiobutton($rs_ce->fields['warna_bak']);
		$warna_bak0 = $checked[0]; $warna_bak1 = $checked[1]; 
		$warna_bak2 = $checked[2]; $warna_bak3 = $checked[3];
		if ($checked[0] !='') $pola_sehat9='Kuning';
		elseif ($checked[1] !='') $pola_sehat9='Jernih';
		elseif ($checked[2] !='') $pola_sehat9='Keruh';
		elseif ($checked[3] !='') $pola_sehat9='Merah';
		else $pola_sehat9='';		
		$tpl->assign("POLA_SEHAT9",$pola_sehat9);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['rad_lain_bak']);
		$rad_lain_bak0 = $checked[0]; $rad_lain_bak1 = $checked[1];
		if ($checked[0] !='') $pola_sehat10='Tidat Ada';
		elseif ($checked[1] !='') $pola_sehat10='Ada, '.$rs_ce->fields['lain_bak'];
		else $pola_sehat10='';		
		$tpl->assign("POLA_SEHAT10",$pola_sehat10);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['warna_bab']);
		$warna_bab0 = $checked[0]; $warna_bab1 = $checked[1];
		if ($checked[0] !='') $pola_sehat11='Kuning';
		elseif ($checked[1] !='') $pola_sehat11='Coklat';
		else $pola_sehat11='';		
		$tpl->assign("POLA_SEHAT11",$pola_sehat11);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['btk_bab']);
		$btk_bab0 = $checked[0]; $btk_bab1 = $checked[1]; $btk_bab2 = $checked[2];
		if ($checked[0] !='') $pola_sehat12='Padat';
		elseif ($checked[1] !='') $pola_sehat12='Cair';
		elseif ($checked[2] !='') $pola_sehat12='Lembek';
		else $pola_sehat12='';		
		$tpl->assign("POLA_SEHAT12",$pola_sehat12);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['keluh_bab']);
		$keluh_bab0 = $checked[0]; $keluh_bab1 = $checked[1];
		if ($checked[0] !='') $pola_sehat13='Tidak Ada';
		elseif ($checked[1] !='') $pola_sehat13='Ada';
		else $pola_sehat13='';		
		$tpl->assign("POLA_SEHAT13",$pola_sehat13);
		

		$checked = $this->_get_value_radiobutton($rs_ce->fields['biasa_aktivitas']);
		$biasa_aktivitas0 = $checked[0]; $biasa_aktivitas1 = $checked[1];
		if ($checked[0] !='') $pola_sehat14='Dibantu';
		elseif ($checked[1] !='') $pola_sehat14='Jalan';
		else $pola_sehat14='';		
		$tpl->assign("POLA_SEHAT14",$pola_sehat14);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['mobilisasi']);
		$mobilisasi0 = $checked[0]; $mobilisasi1 = $checked[1];
		if ($checked[0] !='') $pola_sehat15='Dibantu';
		elseif ($checked[1] !='') $pola_sehat15='Mandiri';
		else $pola_sehat15='';		
		$tpl->assign("POLA_SEHAT15",$pola_sehat15);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['bantu_aktivitas']);
		$bantu_aktivitas0 = $checked[0]; $bantu_aktivitas1 = $checked[1];
		if ($checked[0] !='') $pola_sehat16='Tidak Ada';
		elseif ($checked[1] !='') $pola_sehat16='Ada';
		else $pola_sehat16='';		
		$tpl->assign("POLA_SEHAT16",$pola_sehat16);
		

		$checked = $this->_get_value_radiobutton($rs_ce->fields['ganggu_tidur']);
		$ganggu_tidur0 = $checked[0]; $ganggu_tidur1 = $checked[1];
		if ($checked[0] !='') $pola_sehat17='Tidak Ada';
		elseif ($checked[1] !='') $pola_sehat17='Ada';
		else $pola_sehat17='';		
		$tpl->assign("POLA_SEHAT17",$pola_sehat17);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['obat_tidur']);
		$obat_tidur0 = $checked[0]; $obat_tidur1 = $checked[1];
		if ($checked[0] !='') $pola_sehat18='Tidak Ada';
		elseif ($checked[1] !='') $pola_sehat18='Ada';
		else $pola_sehat18='';		
		$tpl->assign("POLA_SEHAT18",$pola_sehat18);
		

		$checked = $this->_get_value_radiobutton($rs_ce->fields['hub_pasien_keluarga']);
		$hub_pasien_keluarga0 = $checked[0]; $hub_pasien_keluarga1 = $checked[1];
		if ($checked[0] !='') $pola_sehat19='Tidak Baik';
		elseif ($checked[1] !='') $pola_sehat19='Baik';
		else $pola_sehat19='';		
		$tpl->assign("POLA_SEHAT19",$pola_sehat19);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['bahasa']);
		$hub_pasien_keluarga0 = $checked[0]; $hub_pasien_keluarga1 = $checked[1];
		if ($checked[0] !='') $pola_sehat20='Daerah, '.$rs_ce->fields['bhs_daerah'];
		elseif ($checked[1] !='') $pola_sehat20='Indonesia';
		else $pola_sehat20='';		
		$tpl->assign("POLA_SEHAT20",$pola_sehat20);

		$checked = $this->_get_value_radiobutton($rs_ce->fields['menarche']);
		$menarche0 = $checked[0]; $menarche1 = $checked[1];
		if ($checked[0] !='') $pola_sehat21='Belum';
		elseif ($checked[1] !='') $pola_sehat21='Sudah';
		else $pola_sehat21='';		
		$tpl->assign("POLA_SEHAT21",$pola_sehat21);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['ganggu_seks']);
		$ganggu_seks0 = $checked[0]; $ganggu_seks1 = $checked[1];
		if ($checked[0] !='') $pola_sehat22='Tidak Ada';
		elseif ($checked[1] !='') $pola_sehat22='Ada';
		else $pola_sehat22='';		
		$tpl->assign("POLA_SEHAT22",$pola_sehat22);		

		$checked = $this->_get_value_radiobutton($rs_ce->fields['biasa_ibadah']);
		$biasa_ibadah0 = $checked[0]; $biasa_ibadah1 = $checked[1];
		if ($checked[0] !='') $pola_sehat23='Tidak';
		elseif ($checked[1] !='') $pola_sehat23='Ya';
		else $pola_sehat23='';		
		$tpl->assign("POLA_SEHAT23",$pola_sehat23);						
		
		
		$tpl->assign(array(
			'bahasa1'=> $bahasa1,
			'bahasa2'=> $bahasa2,
			'dis_bahasa'=>($bahasa2=='')? 'disabled="disbled"' : '',
			'mengatasi_sakit1'=> $mengatasi_sakit1,
			'mengatasi_sakit2'=> $mengatasi_sakit2,
			'tampil_umum0'=> $tampil_umum0,
			'tampil_umum1'=> $tampil_umum1,
			'kebiasaan_rugi0'=> $kebiasaan_rugi0,
			'kebiasaan_rugi1'=> $kebiasaan_rugi1,
			'rad_keluh_makan0'=> $rad_keluh_makan0,
			'rad_keluh_makan1'=> $rad_keluh_makan1,
			'dis_keluh_makan'=> ($rad_keluh_makan0 != '' ) ? 'disabled="disbled"' : '' ,
			'rad_keluh_minum0'=> $rad_keluh_minum0,
			'rad_keluh_minum1'=> $rad_keluh_minum1,
			'dis_keluh_minum'=> ($rad_keluh_minum0 != '' ) ? 'disabled="disbled"' : '' ,
			'rad_nyeri_telan0'=> $rad_nyeri_telan0,
			'rad_nyeri_telan1'=> $rad_nyeri_telan1,
			'dis_nyeri_telan'=> ($rad_nyeri_telan0 != '' ) ? 'disabled="disbled"' : '' ,
			'rad_pantang_makan0'=> $rad_pantang_makan0,
			'rad_pantang_makan1'=> $rad_pantang_makan1,
			'dis_pantang_makan'=> ($rad_pantang_makan0 != '' ) ? 'disabled="disbled"' : '',
			'rad_pantang_minum0'=> $rad_pantang_minum0,
			'rad_pantang_minum1'=> $rad_pantang_minum1,
			'dis_pantang_minum'=> ($rad_pantang_minum0 != '' ) ? 'disabled="disbled"' : '',
			'warna_bak0'=> $warna_bak0,
			'warna_bak1'=> $warna_bak1,
			'rad_lain_bak0'=> $rad_lain_bak0,
			'rad_lain_bak1'=> $rad_lain_bak1,
			'dis_lain_bak'=> ($rad_lain_bak0 != '' ) ? 'disabled="disbled"' : '',
			'warna_bab0'=> $warna_bab0,
			'warna_bab1'=> $warna_bab1,
			'btk_bab0'=> $btk_bab0,
			'btk_bab1'=> $btk_bab1,
			'btk_bab2'=> $btk_bab2,
			'keluh_bab0'=> $keluh_bab0,
			'keluh_bab1'=> $keluh_bab1,
			'biasa_aktivitas0'=> $biasa_aktivitas0,
			'biasa_aktivitas1'=> $biasa_aktivitas1,
			'mobilisasi0'=> $mobilisasi0,
			'mobilisasi1'=> $mobilisasi1,
			'bantu_aktivitas0'=> $bantu_aktivitas0,
			'bantu_aktivitas1'=> $bantu_aktivitas1,
			'ganggu_tidur0'=> $ganggu_tidur0,
			'ganggu_tidur1'=> $ganggu_tidur1,
			'obat_tidur0'=> $obat_tidur0,
			'obat_tidur1'=> $obat_tidur1,
			'hub_pasien_keluarga0'=> $hub_pasien_keluarga0,
			'hub_pasien_keluarga1'=> $hub_pasien_keluarga1,
			'menarche0'=> $menarche0,
			'menarche1'=> $menarche1,
			'ganggu_seks0'=> $ganggu_seks0,
			'ganggu_seks1'=> $ganggu_seks1,
			'biasa_ibadah0'=> $biasa_ibadah0,
			'biasa_ibadah1'=> $biasa_ibadah1,
			
			'VTB'=>$rs_ce->fields['tb'],
			'VBB'=>$rs_ce->fields['bb'],
			'VWAKTU_MAKAN'=>$rs_ce->fields['waktu_makan'],
			'VJNS_MAKAN'=>$rs_ce->fields['jns_makan'],
			'VKELUH_MAKAN'=>$rs_ce->fields['keluh_makan'],
			'VBANYAK_MINUM'=>$rs_ce->fields['banyak_minum'],
			'VJNS_MINUM'=>$rs_ce->fields['jns_minum'],
			'VKELUH_MINUM'=>$rs_ce->fields['keluh_minum'],
			'VNYERI_TELAN'=>$rs_ce->fields['nyeri_telan'],
			'VPANTANG_MAKAN'=>$rs_ce->fields['pantang_makan'],
			'VPANTANG_MINUM'=>$rs_ce->fields['pantang_minum'],
			'VLAIN_PANTANGAN'=>$rs_ce->fields['lain_pantangan'],
			'VBIASA_BAK'=>$rs_ce->fields['biasa_bak'],
			'VBANYAK_BAK'=>$rs_ce->fields['banyak_bak'],
			'VKELUH_BAK'=>$rs_ce->fields['keluh_bak'],
			'VLAIN_BAK'=>$rs_ce->fields['lain_bak'],
			'VBIASA_BAB'=>$rs_ce->fields['biasa_bab'],
			'VLAIN_BAB'=>$rs_ce->fields['lain_bab'],
			'VLAIN_AKTIVITAS'=>$rs_ce->fields['lain_aktivitas'],
			'VTIDUR_PAGI'=>$rs_ce->fields['tidur_pagi'],
			'VTIDUR_SIANG'=>$rs_ce->fields['tidur_sian'],
			'VTIDUR_MALAM'=>$rs_ce->fields['tidur_malam'],
			'VLAIN_TIDUR'=>$rs_ce->fields['lain_tidur'],
			'VPERAN_PASIEN'=>$rs_ce->fields['peran_pasien'],
			'VBICARA'=>$rs_ce->fields['bicara'],
			'VBHS_DAERAH'=>$rs_ce->fields['bhs_daerah'],
			'VLAIN_PERAN_HUB'=>$rs_ce->fields['lain_peran_hub'],
			'VUSIA'=>$rs_ce->fields['usia'],
			'LAIN_REPRODUKSI'=>$rs_ce->fields['lain_reproduksi'],
			'VLAIN_KEPERCAYAAN'=>$rs_ce->fields['lain_kepercayaan'],
		));
	}
	
	function sub_data_dasar_kajian_dewasa($base)
	{
		//die();
  		$regpid		= @intval($this->get_var('regpid'));
	  	$pid		= intval($this->get_var('pid'));
	  	$tipe		= $this->get_var('tipe');
	  	$is_print	= $this->get_var('is_print');
	 	$d 			= new dateparse;
		
		if ($is_print != 't' )
			$tpl=$base->_get_tpl('dok_keperawatan_kajian_pasien_dewasa.html');
		else
			$tpl=$base->_get_tpl('print_kajian_pasien_dewasa.html');

		$sql_cek = "SELECT a.pid,a.is_inpatient,a.regpid,b.ifirm_name, a.dsid ,a.ifirm_id 
                    FROM regpatient a left join insurance_firm b on a.ifirm_id = b.ifirm_id
                    WHERE a.regpid={$regpid}";
		$rs_cek = $base->dbquery($sql_cek);

		if($rs_cek->fields['is_inpatient']=='t') 
		{			 
			$view_table = 'vregpatient';
			$add_sql = ",'[IP] - '|| COALESCE(roomprefix, '') ||' - '|| COALESCE(room_prefix, '') AS unit";
			$unit = $base->dbGetOne("SELECT d.class_name || ' - ' || COALESCE(c.room_nr,'') || ' - ' || COALESCE(b.bed_nr::VARCHAR,'')
						FROM regpatient a, hotel_bed b, hotel_room c, hotel_class d 
						WHERE a.current_bed_nr = b.hbid AND b.hrid = c.hrid AND c.hcid = d.hcid AND a.regpid = $regpid");
			$shownextpatient = 'none';
		}
		else 
		{
			$view_table = 'vregpatient_jalan';
			$add_sql = ",'[OP] - '||name_formal AS unit";
			$unit = $base->dbGetOne("SELECT b.name_formal FROM regpatient a, department b WHERE a.current_dept_nr = b.did AND a.regpid = $regpid");
		}
		
		$sql = "SELECT *,AGE(date_birth) AS age,to_char(date_birth, 'dd-mm-yyyy') as date_birth,
					to_char(reg_date, 'dd-mm-yyyy') as tgl_reg,
					date_part('day', now() - reg_date) as bedahari{$add_sql} 
				FROM {$view_table} 
				WHERE regpid=".$regpid;

        $rs  = $base->dbquery($sql);
        
		//print_r("<pre>$sql</pre>");        

        $konversi_age = str_replace('mons',$base->getlang('bulan'),$rs->fields['age']);
        $konversi_age = str_replace('years',$base->getlang('tahun'),$konversi_age);
        $konversi_age = str_replace('days',$base->getlang('hari'),$konversi_age);
    
        $konversi_age = str_replace('mon',$base->getlang('bulan'),$konversi_age);
        $konversi_age = str_replace('year',$base->getlang('tahun'),$konversi_age);
        $konversi_age = str_replace('day',$base->getlang('hari'),$konversi_age);

        $sql_ce = "SELECT *,
                        to_char(birth_date_ibu, 'dd-mm-yyyy') as birth_date_ibu,
                        age(birth_date_ibu) as umur_ibu,
                        to_char(birth_date_ayah, 'dd-mm-yyyy') as birth_date_ayah,
                        age(birth_date_ayah) as umur_ayah,
                        to_char(tgl_masuk_rs, 'dd-mm-yyyy') as tgl_masuk_rs,
                        to_char(wakturawat, 'dd-mm-yyyy') as wakturawat,
                        to_char(waktuoperasi, 'dd-mm-yyyy') as waktuoperasi,
                        to_char(tgl_masuk_pr, 'dd-mm-yyyy') as tgl_masuk_pr
                        FROM pengkajian WHERE regpid='".$regpid."' AND pid='".$pid."' AND jenis_pengkajian = '$tipe'";
        $rs_ce          = $base->dbquery($sql_ce);
		
		//print_r("<pre>$sql_ce</pre>");
		
		$this->_data_dasar_fisik($base,$tpl,$rs,$rs_ce);
		$this->_data_dasar_pola_sehat($base,$tpl,$rs,$rs_ce);
		
        $idpengkajian   = $rs_ce->fields['idpengkajian'];        	
		
		//anamnese radio
		$checked = $this->_get_value_radiobutton($rs_ce->fields['pernah_rawat']);
		$pernah_rawat0 = $checked[0]; $pernah_rawat1 = $checked[1];
		if ($checked[0] !='') $pernah_rawat='Tidak';
		elseif ($checked[1] !='') $pernah_rawat='Ya';
		else $pernah_rawat='';		
		$tpl->assign("PERNAH_RAWAT",$pernah_rawat);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['pernah_operasi']);
		$pernah_operasi0 = $checked[0]; $pernah_operasi1 = $checked[1];
		if ($checked[0] !='') $pernah_operasi='Tidak';
		elseif ($checked[1] !='') $pernah_operasi='Ya';
		else $pernah_operasi='';		
		$tpl->assign("PERNAH_OP",$pernah_operasi);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['ada_alergi_obat']);
		$ada_alergi_obat0 = $checked[0]; $ada_alergi_obat1 = $checked[1];
		if ($checked[0] !='') $ada_alergi_obat='Tidak Ada';
		elseif ($checked[1] !='') $ada_alergi_obat='Ada, '.$rs_ce->fields('alergi_obat');
		else $ada_alergi_obat='';		
		$tpl->assign("ALERGI_OBAT",$ada_alergi_obat);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['ada_alergi_makan']);
		$ada_alergi_makan0 = $checked[0]; $ada_alergi_makan1 = $checked[1];		
		if ($checked[0] !='') $ada_alergi_makan='Tidak Ada';
		elseif ($checked[1] !='') $ada_alergi_makan='Ada, '.$rs_ce->fields('alergi_makan');
		else $ada_alergi_makan='';		
		$tpl->assign("ALERGI_MAKAN",$ada_alergi_makan);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['persalinan']);
		$persalinan0 = $checked[0]; $persalinan1 = $checked[1]; $persalinan2 = $checked[2];
		if ($checked[0] !='') $persalinan='Dokter';
		elseif ($checked[1] !='') $persalinan='Bidan';
		elseif ($checked[2] !='') $persalinan='Dukun';
		else $persalinan='';		
		$tpl->assign("PERSALINAN",$persalinan);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['cara_persalinan']);
		$cara_persalinan0 = $checked[0]; $cara_persalinan1 = $checked[1];
		$cara_persalinan2 = $checked[2]; $cara_persalinan3 = $checked[3];
		if ($checked[0] !='') $cara_persalinan='Spontan';
		elseif ($checked[1] !='') $cara_persalinan='Forsep';
		elseif ($checked[2] !='') $cara_persalinan='Vakum Extrasi';
		elseif ($checked[3] !='') $cara_persalinan='Seksio Caesaria';
		else $cara_persalinan='';		
		$tpl->assign("CR_PERSALINAN",$cara_persalinan);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['bcg']);
		$bcg0 = $checked[0]; $bcg1 = $checked[1];
		if ($checked[0] !='') $bcg='Tidak';
		elseif ($checked[1] !='') $bcg='Spontan';
		else $bcg='';		
		$tpl->assign("BCG",$bcg);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['dpt']);
		$dpt0 = $checked[0]; $dpt1 = $checked[1];
		if ($checked[0] !='') $dpt='Tidak';
		elseif ($checked[1] !='') $dpt='Spontan';
		else $dpt='';		
		$tpl->assign("DPT",$dpt);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['polio']);
		$polio0 = $checked[0]; $polio1 = $checked[1];
		if ($checked[0] !='') $polio='Tidak';
		elseif ($checked[1] !='') $polio='Spontan';
		else $polio='';		
		$tpl->assign("POLIO",$polio);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['hepatitis']);
		$hepatitis0 = $checked[0]; $hepatitis1 = $checked[1];
		if ($checked[0] !='') $hepatitis='Tidak';
		elseif ($checked[1] !='') $hepatitis='Spontan';
		else $hepatitis='';		
		$tpl->assign("HEPATITIS",$hepatitis);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['campak']);
		$campak0 = $checked[0]; $campak1 = $checked[1];
		if ($checked[0] !='') $campak='Tidak';
		elseif ($checked[1] !='') $campak='Spontan';
		else $campak='';		
		$tpl->assign("CAMPAK",$campak);
		
		
		//fisik anak
		$checked = $this->_get_value_radiobutton($rs_ce->fields['kualitatif']);
		$kualitatif0 = $checked[0]; $kualitatif1 = $checked[1];
		$kualitatif2 = $checked[2]; $kualitatif3 = $checked[3]; $kualitatif4 = $checked[4];
		if ($checked[0] !='') $kualitatif='Compos Mentis';
		elseif ($checked[1] !='') $kualitatif='Somnolens';
		elseif ($checked[2] !='') $kualitatif='Soppor';
		elseif ($checked[3] !='') $kualitatif='Apatis';
		elseif ($checked[4] !='') $kualitatif='Coma';
		else $kualitatif='';		
		$tpl->assign("KUALITATIF",$kualitatif);		
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['cara_ukur_suhu']);
		$cara_ukur_suhu0 = $checked[0]; $cara_ukur_suhu1 = $checked[1];
		$cara_ukur_suhu2 = $checked[2];
		if ($checked[0] !='') $ukur_suhu='Oral';
		elseif ($checked[1] !='') $ukur_suhu='Axila';
		elseif ($checked[2] !='') $ukur_suhu='Rektal';
		else $ukur_suhu='';		
		$tpl->assign("UKUR_SUHU",$ukur_suhu);	
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['frekuensi']);
		$frekuensi0 = $checked[0]; $frekuensi1 = $checked[1];
		if ($checked[0] !='') $frekuensi='Teratur';
		elseif ($checked[1] !='') $frekuensi='Tidak Teratur';
		else $frekuensi='';		
		$tpl->assign("FREKUENSI",$frekuensi);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['kekuatan']);
		$kekuatan0 = $checked[0]; $kekuatan1 = $checked[1];
		$kekuatan2 = $checked[2];
		if ($checked[0] !='') $kekuatan='Kuat';
		elseif ($checked[1] !='') $kekuatan='Lemah';
		elseif ($checked[2] !='') $kekuatan='Tidak Teraba';
		else $kekuatan='';		
		$tpl->assign("KEKUATAN",$kekuatan);	
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['irama']);
		$irama0 = $checked[0]; $irama1 = $checked[1];
		if ($checked[0] !='') $irama='Teratur';
		elseif ($checked[1] !='') $irama='Tidak Teratur';
		else $irama='';		
		$tpl->assign("IRAMA",$irama);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['jns_napas']);
		$jns_napas0 = $checked[0]; $jns_napas1 = $checked[1];
		$jns_napas2 = $checked[2];
		if ($checked[0] !='') $jns_napas='Dada';
		elseif ($checked[1] !='') $jns_napas='Perut';
		elseif ($checked[2] !='') $jns_napas='Perut Dada';
		else $jns_napas='';		
		$tpl->assign("JNS_NAPAS",$jns_napas);	
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['cara_ukur_darah']);
		$cara_ukur_darah0 = $checked[0]; $cara_ukur_darah1 = $checked[1];
		$cara_ukur_darah2 = $checked[2];
		if ($checked[0] !='') $cr_ukur_darah='Duduk';
		elseif ($checked[1] !='') $cr_ukur_darah='Berdiri';
		elseif ($checked[2] !='') $cr_ukur_darah='Berbaring';
		else $cr_ukur_darah='';		
		$tpl->assign("CR_UKUR_DARAH",$cr_ukur_darah);	
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['lok_ukur_darah']);
		$lok_ukur_darah0 = $checked[0]; $lok_ukur_darah1 = $checked[1];
		if ($checked[0] !='') $lok_ukur_darah='Lengan Kanan';
		elseif ($checked[1] !='') $lok_ukur_darah='Lengan Kiri';
		else $lok_ukur_darah='';		
		$tpl->assign("LOK_UKUR_DARAH",$lok_ukur_darah);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['ubun_ubun']);
		$ubun_ubun0 = $checked[0]; $ubun_ubun1 = $checked[1];
		if ($checked[0] !='') $ubun_ubun='Menutup';
		elseif ($checked[1] !='') $ubun_ubun='Belum Menutup';
		else $ubun_ubun='';		
		$tpl->assign("UBUN_UBUN",$ubun_ubun);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['kondisi_kepala']);
		$kondisi_kepala0 = $checked[0]; $kondisi_kepala1 = $checked[1];
		$kondisi_kepala2 = $checked[2];
		if ($checked[0] !='') $kondisi_kepala='Cekung';
		elseif ($checked[1] !='') $kondisi_kepala='Rata';
		elseif ($checked[2] !='') $kondisi_kepala='Menonjol';
		else $kondisi_kepala='';		
		$tpl->assign("KONDISI_KEPALA",$kondisi_kepala);	
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['hygiene_kepala']);
		$hygiene_kepala0 = $checked[0]; $hygiene_kepala1 = $checked[1];
		if ($checked[0] !='') $hygiene_kepala='Bersih';
		elseif ($checked[1] !='') $hygiene_kepala='Tidak Bersih';
		else $hygiene_kepala='';		
		$tpl->assign("HYGIENE_KPL",$hygiene_kepala);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['btk_wajah']);
		$btk_wajah0 = $checked[0]; $btk_wajah1 = $checked[1];
		if ($checked[0] !='') $btk_wajah='Simitrik';
		elseif ($checked[1] !='') $btk_wajah='Tidak Simitrik';
		else $btk_wajah='';		
		$tpl->assign("BTK_WAJAH",$btk_wajah);
		
		$checked = $this->_get_value_radiobutton($rs_ce->fields['kelainan_kepala']);
		$kelainan_kepala0 = $checked[0]; $kelainan_kepala1 = $checked[1];
		if ($checked[0] !='') $kelainan_kepala='Ada';
		elseif ($checked[1] !='') $kelainan_kepala='Tidak Ada';
		else $kelainan_kepala='';		
		$tpl->assign("KELAINAN_KPL",$kelainan_kepala);
		
		if ($tipe == '1') {
			$dewasa1 = '<!--'; $dewasa2 = '-->';
			$anak1 = ''; $anak2 = '';
		} elseif ($tipe == '2') {
			$dewasa1 = ''; $dewasa2 = '';
			$anak1 = '<!--'; $anak2 = '-->';
		}
		
		if ($rs->fields['sex']=='m'){
			$tpl->assign(array(
				'PD_BEGIN'	=> '<!--',
				'PD_END'	=> '-->',
			));
		} else {
			$tpl->assign(array(
				'PD_BEGIN'	=> '',
				'PD_END'	=> '',
			));
		}
        
        //icep
        $cbsql = "(SELECT 'Tidak sekolah' as name, 'Tidak sekolah' as id, 1 as urut 
              UNION SELECT 'TK' as name, 'TK' as id, 2 as urut 
              UNION SELECT 'SD' as name, 'SD' as id, 3 as urut 
              UNION SELECT 'SMP/MTS' as name, 'SMP/MTS' as id, 4 as urut 
              UNION SELECT 'SMA/SMK/MA' as name, 'SMA/SMK/MA' as id, 5 as urut 
              UNION SELECT 'Diploma 1' as name, 'Diploma 1' as id, 6 as urut 
              UNION SELECT 'Diploma 2' as name, 'Diploma 2' as id, 7 as urut 
              UNION SELECT 'Diploma 3' as name, 'Diploma 3' as id, 8 as urut 
              UNION SELECT 'Strata 1' as name, 'Strata 1' as id, 9 as urut 
              UNION SELECT 'Strata 2' as name, 'Strata 2' as id, 10 as urut 
              UNION SELECT 'Strata 3' as name, 'Strata 3' as id, 11 as urut )
              ORDER by urut ASC
              ";
        $cbsqlxx = "(SELECT 'Tidak sekolah' as name, 'Tidak sekolah' as id, 1 as urut 
              UNION SELECT 'TK' as name, 'TK' as id, 2 as urut 
              UNION SELECT 'Belum / Tidak tamat SD' as name, 'Belum / Tidak tamat SD' as id, 3 as urut 
              UNION SELECT 'Tamat SD' as name, 'Tamat SD' as id, 4 as urut 
              UNION SELECT 'Tamat SMTP' as name, 'Tamat SMTP' as id, 5 as urut 
              UNION SELECT 'Tamat SLTA' as name, 'Tamat SLTA' as id, 6 as urut 
              UNION SELECT 'Tamat PT' as name, 'Tamat PT' as id, 7 as urut)
              ORDER by urut ASC
              ";
    	$cbrs  = $base->dbQuery($cbsql);
    	$cb_edu =  $cbrs->getMenu2('pendidikan',$rs_ce->fields['pendidikan'],true,false,0, 'id="pendidikan" class="textbox"');

		$tpl->Assign(array(
			'PENGKAJIAN'	=> ($tipe =='1') ? $base->getlang('Pengkajian Pasien Dewasa') : $base->getlang('Pengkajian Pasien Anak'),
			'VLABORATORIUM'	=> $rs_ce->fields['laboratorium'],
			'VRADIOLOGI'	=> $rs_ce->fields['radiologi'],
			'VLAIN_LAIN'	=> $rs_ce->fields['lain_lain'],
			
			//fisik anak
			'VSUHU' => $rs_ce->fields['suhu'],
			'VPERNAPASAN' => $rs_ce->fields['pernapasan'],
			'VTEKAN_DARAH' => $rs_ce->fields['tekan_darah'],
			'VLINGKAR_KEPALA' => $rs_ce->fields['lingkar_kepala'],
			'VWARNA_RAMBUT' => $rs_ce->fields['warna_rambut'],
			'VLAIN_KEPALA' => $rs_ce->fields['lain_kepala'],
			
			'kualitatif0'=>$kualitatif0,
			'kualitatif1'=>$kualitatif1,
			'kualitatif2'=>$kualitatif2,
			'kualitatif3'=>$kualitatif3,
			'kualitatif4'=>$kualitatif4,
			'cara_ukur_suhu0'=>$cara_ukur_suhu0,
			'cara_ukur_suhu1'=>$cara_ukur_suhu1,
			'cara_ukur_suhu2'=>$cara_ukur_suhu2,
			'frekuensi0'=>$frekuensi0,
			'frekuensi1'=>$frekuensi1,
			'kekuatan0'=>$kekuatan0,
			'kekuatan1'=>$kekuatan1,
			'kekuatan2'=>$kekuatan2,
			'irama0'=>$irama0,
			'irama1'=>$irama1,
			'jns_napas0'=>$jns_napas0,
			'jns_napas1'=>$jns_napas1,
			'jns_napas2'=>$jns_napas2,
			'cara_ukur_darah0'=>$cara_ukur_darah0,
			'cara_ukur_darah1'=>$cara_ukur_darah1,
			'cara_ukur_darah2'=>$cara_ukur_darah2,
			'lok_ukur_darah0'=>$lok_ukur_darah0,
			'lok_ukur_darah1'=>$lok_ukur_darah1,
			'ubun_ubun0'=>$ubun_ubun0,
			'ubun_ubun1'=>$ubun_ubun1,
			'kondisi_kepala0'=>$kondisi_kepala0,
			'kondisi_kepala1'=>$kondisi_kepala1,
			'kondisi_kepala2'=>$kondisi_kepala2,
			'hygiene_kepala0'=>$hygiene_kepala0,
			'hygiene_kepala1'=>$hygiene_kepala1,
			'btk_wajah0'=>$btk_wajah0,
			'btk_wajah1'=>$btk_wajah1,
			'kelainan_kepala0'=>$kelainan_kepala0,
			'kelainan_kepala1'=>$kelainan_kepala1,

			
			'KHUSUS_DEWASA1'=>$dewasa1,
			'KHUSUS_DEWASA2'=>$dewasa2,
			'KHUSUS_ANAK1'=>$anak1,
			'KHUSUS_ANAK2'=>$anak2,
			
			//anamnase
			'pernah_rawat0'=>$pernah_rawat0,
			'pernah_rawat1'=>$pernah_rawat1,
			'pernah_operasi0'=>$pernah_operasi0,
			'pernah_operasi1'=>$pernah_operasi1,
			'ada_alergi_obat0'=>$ada_alergi_obat0,
			'ada_alergi_obat1'=>$ada_alergi_obat1,
			'dis_alergi_obat'	=> ($ada_alergi_obat0 != '')? 'disabled="disabled"' : '',
			'ada_alergi_makan0'=>$ada_alergi_makan0,
			'ada_alergi_makan1'=>$ada_alergi_makan1,
			'dis_alergi_makan'	=> ($ada_alergi_makan0 != '')? 'disabled="disabled"' : '',
			'persalinan0'=>$persalinan0,
			'persalinan1'=>$persalinan1,
			'persalinan2'=>$persalinan2,
			'cara_persalinan0'=>$cara_persalinan0,
			'cara_persalinan1'=>$cara_persalinan1,
			'cara_persalinan2'=>$cara_persalinan2,
			'cara_persalinan3'=>$cara_persalinan3,
			'bcg0'=>$bcg0,
			'bcg1'=>$bcg1,
			'dpt0'=>$dpt0,
			'dpt1'=>$dpt1,
			'polio0'=>$polio0,
			'polio1'=>$polio1,
			'hepatitis0'=>$hepatitis0,
			'hepatitis1'=>$hepatitis1,
			'campak0'=>$campak0,
			'campak1'=>$campak1,
			'SID'=>MYSID,
            //icep 010513
            'Islam'=>$base->getLang('Islam'),
            'Kristen'=>$base->getLang('Kristen'),
            'Katholik'=>$base->getLang('Katholik'),
            'Budha'=>$base->getLang('Budha'),
            'Hindu'=>$base->getLang('Hindu'),
            'Kepercayaan'=>$base->getLang('Kepercayaan'),
            'Lain_lain'=>$base->getLang('Lain-lain'),
            'VEDU'=>$cb_edu,
		));
		
		if($idpengkajian ==''){							
			
			
			$tpl->Assign(array(				
				'SBR'          	=> $sumber,
				'UMURAYAH'      => '',
				'UMURAYAHP'     => '',
				'UMURIBU'       => '',
				'UMURIBUP'      => '',
				'PID'	      	=> $this->get_medical_record_id($pid),
				'PIDHIDE'	    => $pid,
				'REGPID'		=> $regpid,
				'NAME_REAL'     => $rs->fields('name_real'),
				'UMUR'          => $rs->fields('date_birth'),
				'UMURP'         => $konversi_age,
				'AGAMA'         => $base->dbGetOne("select religion from person where pid={$pid}"),
				'PENDIDIKAN'    => $rs->fields('last_education'),
				'SUKU'          => $base->dbGetOne("select ethnic_orig from person where pid={$pid}"),
				'PEKERJAAN'     => $rs->fields('workplace'),
				'DOKTER'        => ($rs->fields['doctor_id']=='')?'<i>none</i>':$rs->fields('nama_dokter'),
				'DIAGNOSA'      => $rs->fields('referrer_notes'),
				'ALAMAT'        => $rs->fields('addr_str'),
				'RUANG'         => $rs->fields('room_prefix'),
				'KELAS'         => ($regpid=='')?'<i>none</i>':$unit,
				'NAMAAYAH'      => '',
				'PEKERJAANAYAH' => '',
				'TGLMSKRS'      => $rs->fields['tgl_reg'],
				'TGLMSKPR'      => date('d-m-Y'),
				'NAMAIBU'       => '',
				'PEKERJAANIBU'  => '',
				'NAMALAIN'      => '',
				'HUBUNGAN_NAMALAIN'      => '',
				
				//anamnese
				'KELUHANUTAMA'      => '',
				'VSAKIT_SEKARANG'      => '',
				'VSAKIT_APA'      => '',
				'DIRAWATDIMANA'      => '',
				'OPERASIDIMANA'      => '',
				'OPERASIAPA'      => '',
				'KAPANDIRAWAT'      => '',
				'KAPANOPERASI'      => '',
				'VLAIN_SAKIT_DULU'      => '',
				'PENYAKITMENURUN1'   => '',
				'PENYAKITMENURUN2'   => '',
				'VALERGI_OBAT'   => '',
				'VALERGI_MAKAN'   =>'',
				'VLAIN_ALERGI'   =>'',
				'ANAKKE'   => '',
				'BBGRAM'        =>'',
				'DILAHIRKANWAKTUBULAN'   => '',
				'PENOLONGPERSALINAN'   => '',
				'BCG'   => '',
				'DPT'   => '',
				'HEPATITIS'   => '',
				'CAMPAK'   => '',
				'VLAIN_IMUNISASI'   => '',
				'ASISAMPAI'   => '',
				'ASILAIN'   => '',
				'TIPE'   => $tipe,
			));
		} else {  
			$sumber     = $rs_ce->fields('sumberdata');
            $umur_ayah = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs_c->fields['umur_ayah'])));
			$umur_ayah = str_replace("year","Thn",str_replace("mon","Bln",str_replace("day","Hr",$umur_ayah)));
	
			$umur_ibu = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs_c->fields['umur_ibu'])));
			$umur_ibu = str_replace("year","Thn",str_replace("mon","Bln",str_replace("day","Hr",$umur_ibu)));
			
			$tpl->Assign(array(
				'TGLMSKRS'        => $rs->fields['tgl_reg'],
				'TGLMSKPR'        => $rs_ce->fields('tgl_masuk_pr'),
				'SBR1'             => ($sumber=='Alloanamnese')?'checked=""':'',
				'SBR2'             => ($sumber=='Autoanamnese')?'checked=""':'',
				'SBR'             => $sumber,
				'NAMAAYAH'             => $rs_ce->fields('nama_ayah'),
				'PEKERJAANAYAH'        => $rs_ce->fields('pekerjaan_ayah'),
				'UMURAYAH'        => $rs_ce->fields('birth_date_ayah'),
				'UMURAYAHP'     => $umur_ayah,
				'NAMAIBU'             => $rs_ce->fields('nama_ibu'),
				'PEKERJAANIBU'        => $rs_ce->fields('pekerjaan_ibu'),
				'UMURIBU'        => $rs_ce->fields('birth_date_ibu'),
				'UMURIBUP'      => $umur_ibu,
				'NAMALAIN'            => $rs_ce->fields('namalain'),
				'HUBUNGAN_NAMALAIN'   => $rs_ce->fields('hubungan_namalain'),
				'DIAGNOSA'           => $rs_ce->fields('diagnosa'),
				'PID'	      	=> /*date('Y').*/$this->get_medical_record_id($rs_ce->fields['pid']),
				'PIDHIDE'       => $rs_ce->fields['pid'],
				'REGPID'		=> $rs_ce->fields['regpid'],
				'NAME_REAL'     => $rs->fields('name_real'),
				'UMUR'          => $rs->fields('date_birth'),
				'UMURP'         => $konversi_age,
				'AGAMA'         => $rs_ce->fields('religion'),
				'PENDIDIKAN'    => $rs_ce->fields('pendidikan'),
				'SUKU'          => $rs_ce->fields('ethnic_orig'),
				'PEKERJAAN'     => $rs_ce->fields('pekerjaan'),
				'DOKTER'        => ($rs->fields['doctor_id']=='')?'<i>none</i>':$rs->fields('nama_dokter'),
				'ALAMAT'        => $rs->fields('addr_str'),
				'RUANG'         => $rs->fields('room_prefix'),
				'KELAS'         => ($regpid=='')?'<i>none</i>':$unit,

				//anamnese
				'KELUHANUTAMA'      => $rs_ce->fields('keluhanutama'),
				'VSAKIT_SEKARANG'      => $rs_ce->fields('sakit_sekarang'),
				'VSAKIT_APA'      => $rs_ce->fields('sakit_apa'),
				'DIRAWATDIMANA'      => $rs_ce->fields('dirawatdimana'),
				'OPERASIAPA'      => $rs_ce->fields('operasiapa'),
				'OPERASIDIMANA'      => $rs_ce->fields('operasidimana'),
				'KAPANDIRAWAT'      => $rs_ce->fields('wakturawat'),
				'KAPANOPERASI'      => $rs_ce->fields('waktuoperasi'),
				'VLAIN_SAKIT_DULU'      => $rs_ce->fields('lain_sakit_dulu'),
				'PENYAKITMENURUN1'   => $rs_ce->fields('penyakitmenurun1'),
				'PENYAKITMENURUN2'   => $rs_ce->fields('penyakitmenurun2'),
				'VALERGI_OBAT'   => $rs_ce->fields('alergi_obat'),
				'VALERGI_MAKAN'   => $rs_ce->fields('alergi_makan'),
				'VLAIN_ALERGI'   => $rs_ce->fields('lain_alergi'),
				'ANAKKE'   => $rs_ce->fields('anakke'),
				'BBGRAM'        =>$rs_ce->fields('weight'),
				'DILAHIRKANWAKTUBULAN'   => $rs_ce->fields('dilahirkanbulan'),
				'PENOLONGPERSALINAN'   => $rs_ce->fields('persalinan'),
				'BCG'   => $rs_ce->fields('bcg'),
				'DPT'   => $rs_ce->fields('dpt'),
				'HEPATITIS'   => $rs_ce->fields('hepatitis'),
				'CAMPAK'   => $rs_ce->fields('campak'),
				'VLAIN_IMUNISASI'   => $rs_ce->fields('lain_imunisasi'),
				'ASISAMPAI'   => $rs_ce->fields('asisampai'),
				'ASILAIN'   => $rs_ce->fields('lain_asi'),
				'TIPE'   => $tipe,
                //icep 010513
                'CHK_AGAMA_1'	=> ($rs_ce->fields['religion']=='islam') ? 'checked':'',
    			'CHK_AGAMA_2'	=> ($rs_ce->fields['religion']=='kristen') ? 'checked':'',
    			'CHK_AGAMA_3'	=> ($rs_ce->fields['religion']=='katholik') ? 'checked':'',
    			'CHK_AGAMA_4'	=> ($rs_ce->fields['religion']=='budha') ? 'checked':'',
    			'CHK_AGAMA_5'	=> ($rs_ce->fields['religion']=='hindu') ? 'checked':'',
    			'CHK_AGAMA_6'	=> ($rs_ce->fields['religion']=='kepercayaan') ? 'checked':'',
    			'CHK_AGAMA_7'	=> ($rs_ce->fields['religion']=='lain2') ? 'checked':'',
			));    
		}
		
		$this->tpl=$tpl;
	  
	  }/*}}}*/
	  
	function sub_data_dasar_kajian_anak($base)
	{
		
		$tpl=$base->_get_tpl('dok_keperawatan_kajian_pasien_anak.html');
		//$tpl=$base->_get_tpl('dok_keperawatan_kajian_pasien_anak_old.html');
  		$regpid = @intval($this->get_var('regpid'));
	  	$pid=intval($this->get_var('pid'));
	  	$tipe=$this->get_var('tipe');
	 	$d = new dateparse;

		$sql_cek = "SELECT a.pid,a.is_inpatient,a.regpid,b.ifirm_name, a.dsid ,a.ifirm_id 
                    FROM regpatient a left join insurance_firm b on a.ifirm_id = b.ifirm_id
                    WHERE a.regpid={$regpid}";
		$rs_cek = $base->dbquery($sql_cek);

		if($rs_cek->fields['is_inpatient']=='t') 
		{			 
			$view_table = 'vregpatient';
			$add_sql = ",'[IP] - '|| COALESCE(roomprefix, '') ||' - '|| COALESCE(room_prefix, '') AS unit";
			$unit = $base->dbGetOne("SELECT d.class_name || ' - ' || COALESCE(c.room_nr,'') || ' - ' || COALESCE(b.bed_nr::VARCHAR,'')
						FROM regpatient a, hotel_bed b, hotel_room c, hotel_class d 
						WHERE a.current_bed_nr = b.hbid AND b.hrid = c.hrid AND c.hcid = d.hcid AND a.regpid = $regpid");
			$shownextpatient = 'none';
		}
		else 
		{
			$view_table = 'vregpatient_jalan';
			$add_sql = ",'[OP] - '||name_formal AS unit";
			$unit = $base->dbGetOne("SELECT b.name_formal FROM regpatient a, department b WHERE a.current_dept_nr = b.did AND a.regpid = $regpid");
		}
		
		$sql = "SELECT *,AGE(date_birth) AS age,to_char(date_birth, 'dd-mm-yyyy') as date_birth,
					to_char(reg_date, 'Mon dd yyyy') as tanggal,
					date_part('day', now() - reg_date) as bedahari{$add_sql} 
				FROM {$view_table} 
				WHERE regpid=".$regpid;

        $rs  = $base->dbquery($sql);
                

        $konversi_age = str_replace('mons',$base->getlang('bulan'),$rs->fields['age']);
        $konversi_age = str_replace('years',$base->getlang('tahun'),$konversi_age);
        $konversi_age = str_replace('days',$base->getlang('hari'),$konversi_age);
    
        $konversi_age = str_replace('mon',$base->getlang('bulan'),$konversi_age);
        $konversi_age = str_replace('year',$base->getlang('tahun'),$konversi_age);
        $konversi_age = str_replace('day',$base->getlang('hari'),$konversi_age);

        $sql_ce = "SELECT *,
                        to_char(birth_date_ibu, 'dd-mm-yyyy') as birth_date_ibu,
                        to_char(birth_date_ayah, 'dd-mm-yyyy') as birth_date_ayah,
                        to_char(tgl_masuk_rs, 'dd-mm-yyyy') as tgl_masuk_rs,
                        to_char(wakturawat, 'dd-mm-yyyy') as wakturawat,
                        to_char(waktuoperasi, 'dd-mm-yyyy') as waktuoperasi,
                        to_char(tgl_masuk_pr, 'dd-mm-yyyy') as tgl_masuk_pr
                        FROM pengkajian WHERE regpid='".$regpid."' AND pid='".$pid."' AND jenis_pengkajian = '$tipe'";
        $rs_ce          = $base->dbquery($sql_ce);
		
		$this->_data_dasar_fisik($base,$tpl,$rs,$rs_ce);
		$this->_data_dasar_pola_sehat($base,$tpl,$rs,$rs_ce);
		
        $idpengkajian   = $rs_ce->fields['idpengkajian'];        	
		
		//anamnese radio
		$checked = $this->_get_value_radiobutton($rs_ce->fields['pernah_rawat']);
		$pernah_rawat0 = $checked[0]; $pernah_rawat1 = $checked[1];
		$checked = $this->_get_value_radiobutton($rs_ce->fields['pernah_operasi']);
		$pernah_operasi0 = $checked[0]; $pernah_operasi1 = $checked[1];
		$checked = $this->_get_value_radiobutton($rs_ce->fields['ada_alergi_obat']);
		$ada_alergi_obat0 = $checked[0]; $ada_alergi_obat1 = $checked[1];
		$checked = $this->_get_value_radiobutton($rs_ce->fields['ada_alergi_makan']);
		$ada_alergi_makan0 = $checked[0]; $ada_alergi_makan1 = $checked[1];
		$checked = $this->_get_value_radiobutton($rs_ce->fields['persalinan']);
		$persalinan0 = $checked[0]; $persalinan1 = $checked[1]; $persalinan2 = $checked[2];
		$checked = $this->_get_value_radiobutton($rs_ce->fields['cara_persalinan']);
		$cara_persalinan0 = $checked[0]; $cara_persalinan1 = $checked[1];
		$cara_persalinan2 = $checked[2]; $cara_persalinan3 = $checked[3];
		$checked = $this->_get_value_radiobutton($rs_ce->fields['bcg']);
		$bcg0 = $checked[0]; $bcg1 = $checked[1];
		$checked = $this->_get_value_radiobutton($rs_ce->fields['dpt']);
		$dpt0 = $checked[0]; $dpt1 = $checked[1];
		$checked = $this->_get_value_radiobutton($rs_ce->fields['polio']);
		$polio0 = $checked[0]; $polio1 = $checked[1];
		$checked = $this->_get_value_radiobutton($rs_ce->fields['hepatitis']);
		$hepatitis0 = $checked[0]; $hepatitis1 = $checked[1];
		$checked = $this->_get_value_radiobutton($rs_ce->fields['campak']);
		$campak0 = $checked[0]; $campak1 = $checked[1];

		$tpl->Assign(array(
			'VLABORATORIUM'	=> $rs_ce->fields['laboratorium'],
			'VRADIOLOGI'	=> $rs_ce->fields['radiologi'],
			'VLAIN_LAIN'	=> $rs_ce->fields['lain_lain'],
			
			//anamnase
			'pernah_rawat0'=>$pernah_rawat0,
			'pernah_rawat1'=>$pernah_rawat1,
			'pernah_operasi0'=>$pernah_operasi0,
			'pernah_operasi1'=>$pernah_operasi1,
			'ada_alergi_obat0'=>$ada_alergi_obat0,
			'ada_alergi_obat1'=>$ada_alergi_obat1,
			'dis_alergi_obat'	=> ($ada_alergi_obat0 != '')? 'disabled="disabled"' : '',
			'ada_alergi_makan0'=>$ada_alergi_makan0,
			'ada_alergi_makan1'=>$ada_alergi_makan1,
			'dis_alergi_makan'	=> ($ada_alergi_makan0 != '')? 'disabled="disabled"' : '',
			'persalinan0'=>$persalinan0,
			'persalinan1'=>$persalinan1,
			'persalinan2'=>$persalinan2,
			'cara_persalinan0'=>$cara_persalinan0,
			'cara_persalinan1'=>$cara_persalinan1,
			'cara_persalinan2'=>$cara_persalinan2,
			'cara_persalinan3'=>$cara_persalinan3,
			'bcg0'=>$bcg0,
			'bcg1'=>$bcg1,
			'dpt0'=>$dpt0,
			'dpt1'=>$dpt1,
			'polio0'=>$polio0,
			'polio1'=>$polio1,
			'hepatitis0'=>$hepatitis0,
			'hepatitis1'=>$hepatitis1,
			'campak0'=>$campak0,
			'campak1'=>$campak1,
		));
		
		if($idpengkajian ==''){
			$tpl->Assign(array(
				'UMURAYAH'      => date('d-m-Y'),
				'UMURIBU'       =>   date('d-m-Y'),
				'PID'	      	=> $this->get_medical_record_id($pid),
				'PIDHIDE'	    => $pid,
				'REGPID'		=> $regpid,
				'NAME_REAL'     => $rs->fields('name_real'),
				'UMUR'          => $rs->fields('date_birth'),
				'AGAMA'         => $base->dbGetOne("select religion from person where pid={$pid}"),
				'PENDIDIKAN'    => $rs->fields('last_education'),
				'SUKU'          => $base->dbGetOne("select ethnic_orig from person where pid={$pid}"),
				'PEKERJAAN'     => $rs->fields('workplace'),
				'DOKTER'        => ($rs->fields['doctor_id']=='')?'<i>none</i>':$rs->fields('nama_dokter'),
				'DIAGNOSA'      => $rs->fields('referrer_notes'),
				'ALAMAT'        => $rs->fields('addr_str'),
				'RUANG'         => $rs->fields('room_prefix'),
				'KELAS'         => ($regpid=='')?'<i>none</i>':$unit,
				'NAMAAYAH'      => '',
				'PEKERJAANAYAH' => '',
				'TGLMSKRS'      => date('d-m-Y'),
				'TGLMSKPR'      => date('d-m-Y'),
				'NAMAIBU'       => '',
				'PEKERJAANIBU'  => '',
				'NAMALAIN'      => '',
				'HUBUNGAN_NAMALAIN'      => '',
				
				//anamnese
				'KELUHANUTAMA'      => '',
				'VSAKIT_SEKARANG'      => '',
				'DIRAWATDIMANA'      => '',
				'OPERASIDIMANA'      => '',
				'OPERASIAPA'      => '',
				'KAPANDIRAWAT'      => date('d-m-Y'),
				'KAPANOPERASI'      => date('d-m-Y'),
				'PENYAKITMENURUN1'   => '',
				'PENYAKITMENURUN2'   => '',
				'VALERGI_OBAT'   => '',
				'VALERGI_MAKAN'   =>'',
				'VLAIN_ALERGI'   =>'',
				'ANAKKE'   => '',
				'BBGRAM'        =>'',
				'DILAHIRKANWAKTUBULAN'   => '',
				'PENOLONGPERSALINAN'   => '',
				'BCG'   => '',
				'DPT'   => '',
				'HEPATITIS'   => '',
				'CAMPAK'   => '',
				'VLAIN_IMUNISASI'   => '',
				'ASISAMPAI'   => '',
				'ASILAIN'   => '',
				'TIPE'   => $tipe,
			));
		} else {  
			$sumber     = $rs_ce->fields('sumberdata');
            		
			$tpl->Assign(array(
				'UMURAYAH'             => DATE('d-m-Y'),
				'UMURIBU'              => DATE('d-m-Y'),
				'TGLMSKRS'        => $rs_ce->fields('tgl_masuk_rs'),
				'TGLMSKPR'        => $rs_ce->fields('tgl_masuk_pr'),
				'SBR1'             => ($sumber=='Alloanamnese')?'checked=""':'',
				'SBR2'             => ($sumber=='Autoanamnese')?'checked=""':'',
				'SBR'             => $sumber,
				'NAMAAYAH'             => $rs_ce->fields('nama_ayah'),
				'PEKERJAANAYAH'        => $rs_ce->fields('pekerjaan_ayah'),
				'UMURAYAH'        => $rs_ce->fields('birth_date_ayah'),
				'NAMAIBU'             => $rs_ce->fields('nama_ibu'),
				'PEKERJAANIBU'        => $rs_ce->fields('pekerjaan_ibu'),
				'UMURIBU'        => $rs_ce->fields('birth_date_ibu'),
				'NAMALAIN'            => $rs_ce->fields('namalain'),
				'HUBUNGAN_NAMALAIN'   => $rs_ce->fields('hubungan_namalain'),
				'DIAGNOSA'           => $rs_ce->fields('diagnosa'),
				'PID'	      	=> date('Y').$this->get_medical_record_id($rs_ce->fields['pid']),
				'PIDHIDE'       => $rs_ce->fields['pid'],
				'REGPID'		=> $rs_ce->fields['regpid'],
				'NAME_REAL'     => $rs->fields('name_real'),
				'UMUR'          => $rs->fields('date_birth'),
				'AGAMA'         => $rs_ce->fields('religion'),
				'PENDIDIKAN'    => $rs_ce->fields('pendidikan'),
				'SUKU'          => $rs_ce->fields('ethnic_orig'),
				'PEKERJAAN'     => $rs_ce->fields('pekerjaan'),
				'DOKTER'        => ($rs->fields['doctor_id']=='')?'<i>none</i>':$rs->fields('nama_dokter'),
				'ALAMAT'        => $rs->fields('addr_str'),
				'RUANG'         => $rs->fields('room_prefix'),
				'KELAS'         => ($regpid=='')?'<i>none</i>':$unit,

				//anamnese
				'KELUHANUTAMA'      => $rs_ce->fields('keluhanutama'),
				'VSAKIT_SEKARANG'      => $rs_ce->fields('sakit_sekarang'),
				'DIRAWATDIMANA'      => $rs_ce->fields('dirawatdimana'),
				'OPERASIAPA'      => $rs_ce->fields('operasiapa'),
				'OPERASIDIMANA'      => $rs_ce->fields('operasidimana'),
				'KAPANDIRAWAT'      => $rs_ce->fields('wakturawat'),
				'KAPANOPERASI'      => $rs_ce->fields('waktuoperasi'),
				'PENYAKITMENURUN1'   => $rs_ce->fields('penyakitmenurun1'),
				'PENYAKITMENURUN2'   => $rs_ce->fields('penyakitmenurun2'),
				'VALERGI_OBAT'   => $rs_ce->fields('alergi_obat'),
				'VALERGI_MAKAN'   => $rs_ce->fields('alergi_makan'),
				'VLAIN_ALERGI'   => $rs_ce->fields('lain_alergi'),
				'ANAKKE'   => $rs_ce->fields('anakke'),
				'BBGRAM'        =>$rs_ce->fields('weight'),
				'DILAHIRKANWAKTUBULAN'   => $rs_ce->fields('dilahirkanbulan'),
				'PENOLONGPERSALINAN'   => $rs_ce->fields('persalinan'),
				'BCG'   => $rs_ce->fields('bcg'),
				'DPT'   => $rs_ce->fields('dpt'),
				'HEPATITIS'   => $rs_ce->fields('hepatitis'),
				'CAMPAK'   => $rs_ce->fields('campak'),
				'VLAIN_IMUNISASI'   => $rs_ce->fields('lain_imunisasi'),
				'ASISAMPAI'   => $rs_ce->fields('asisampai'),
				'ASILAIN'   => $rs_ce->fields('lain_asi'),
				'TIPE'   => $tipe,
			));    
		}
		
		$this->tpl=$tpl;
	  
	}/*}}}*/

	function _fill_static_checkbox($base,&$tpl,$rs_ce,$rs_ce2){
		
		if ($rs_ce->fields['sex'] == 'f') $CHK1 = 'Perempuan';elseif ($rs_ce->fields['sex'] == 't') $CHK1 = 'Laki-laki';else $CHK1='';

		if ($rs_ce->fields['warna2'] == 'a') $CHK2 = 'Spontan';elseif ($rs_ce->fields['warna2'] == 'b') $CHK2 = 'Amniotomi';else $CHK2='';
		if ($rs_ce->fields['ketuban'] == 'a') $CHK3 = 'Spontan';elseif ($rs_ce->fields['ketuban'] == 'b') $CHK3 = 'Amniotomi';else $CHK3='';

		if ($rs_ce->fields['lendir'] == '1') $CHK4 = 'Ya'; elseif ($rs_ce->fields['lendir'] == '2') $CHK4 = 'Tidak'; else $CHK4 = '';
		if ($rs_ce->fields['ambu'] == '1') $CHK5 = 'Ya'; elseif ($rs_ce->fields['ambu'] == '2') $CHK5 = 'Tidak'; else $CHK5 = '';
		if ($rs_ce->fields['rangsang'] == '1') $CHK6 = 'Ya'; elseif ($rs_ce->fields['rangsang'] == '2') $CHK6 = 'Tidak'; else $CHK6 = '';
		if ($rs_ce->fields['mjantung'] == '1') $CHK7 = 'Ya'; elseif ($rs_ce->fields['mjantung'] == '2') $CHK7 = 'Tidak'; else $CHK7 = '';
		if ($rs_ce->fields['intubasi'] == '1') $CHK8 = 'Ya'; elseif ($rs_ce->fields['intubasi'] == '2') $CHK8 = 'Tidak'; else $CHK8 = '';
		if ($rs_ce->fields['oksigen'] == '1') $CHK9 = 'Ya'; elseif ($rs_ce->fields['oksigen'] == '2') $CHK9 = 'Tidak'; else $CHK9 = '';

		if ($rs_ce->fields['pernapasan2'] == 't') $CHK10 = 'Teratur'; elseif ($rs_ce->fields['pernapasan2'] == 'f') $CHK10 = 'Tidak'; else $CHK10 = '';
		if ($rs_ce->fields['denyut'] == 't') $CHK11 = 'Teratur'; elseif ($rs_ce->fields['denyut'] == 'f') $CHK11 = 'Tidak'; else $CHK11 = '';

		if ($rs_ce2->fields['bentukkepala'] == 't') $CHK12 = 'Simitris '; elseif ($rs_ce2->fields['bentukkepala'] == 'f') $CHK12 = 'Tidak Simitris '; else $CHK12 = '';
		if ($rs_ce2->fields['caput_succedaneum'] == '1') $CHK13 = 'Ada '; elseif ($rs_ce2->fields['caput_succedaneum'] == '2') $CHK13 = 'Tidak Ada '; else $CHK13 = '';
		if ($rs_ce2->fields['cephal_hematoorn'] == '1') $CHK14 = 'Ada '; elseif ($rs_ce2->fields['cephal_hematoorn'] == '2') $CHK14 = 'Tidak Ada '; else $CHK14 = '';

		if ($rs_ce2->fields['conjungtiva'] == '1') $CHK15 = 'Iktrus '; elseif ($rs_ce2->fields['conjungtiva'] == '2') $CHK15 = 'Normal'; else $CHK15 = '';
		if ($rs_ce2->fields['sclera'] == '1') $CHK16 = 'Iktrus'; elseif ($rs_ce2->fields['sclera'] == '2') $CHK16 = 'Normal'; else $CHK16 = '';
		if ($rs_ce2->fields['bolamata'] == '1') $CHK26 = 'Normal '; elseif ($rs_ce2->fields['bolamata'] == '2') $CHK26 = 'Juling'; else $CHK26 = '';

		if ($rs_ce2->fields['lobangtelinga'] == '1') $CHK25 = 'Ada '; elseif ($rs_ce2->fields['lobangtelinga'] == '2') $CHK25 = 'Tidak Ada'; else $CHK25 = '';

		if ($rs_ce2->fields['bibir'] == '1') $CHK24 = 'Normal '; elseif ($rs_ce2->fields['bibir'] == '2') $CHK24 = 'Hazelip (Sumbing)'; elseif ($rs_ce2->fields['bibir'] == '3') $CHK24 = 'Lain-lain'; else $CHK24 = '';

		if ($rs_ce2->fields['dada'] == 't') $CHK22 = 'Simitris '; elseif ($rs_ce2->fields['dada'] == 'f') $CHK22 = 'Tidak Simitris '; else $CHK22 = '';

		if ($rs_ce2->fields['talipusat'] == '1') $CHK21 = 'Normal '; elseif ($rs_ce2->fields['talipusat'] == '2') $CHK21 = 'Besar dan Rapuh'; else $CHK21 = '';

		if ($rs_ce2->fields['anus'] == 't') $CHK20 = 'Ada Lobang'; elseif ($rs_ce2->fields['anus'] == 'f') $CHK20 = 'Atresia Ani '; else $CHK20 = '';

		if ($rs_ce2->fields['antropometrilenganatas'] == 't') $CHK19 = 'Sudah'; elseif ($rs_ce2->fields['antropometrilenganatas'] == 'f') $CHK19 = 'Belum'; else $CHK19 = '';

		if ($rs_ce2->fields['eliminasimiksi'] == 't') $CHK17 = 'Sudah '; elseif ($rs_ce2->fields['eliminasimiksi'] == 'f') $CHK17 = 'Belum'; else $CHK17 = '';
		if ($rs_ce2->fields['eliminasimeconeum'] == 't') $CHK18 = 'Sudah'; elseif ($rs_ce2->fields['eliminasimeconeum'] == 'f') $CHK18 = 'Belum'; else $CHK18 = '';
		
		$tpl->assign(array(
			'CHK1' => $CHK1,
			'CHK2' => $CHK2,
			'CHK3' => $CHK3,
			'CHK4' => $CHK4,
			'CHK5' => $CHK5,
			'CHK6' => $CHK6,
			'CHK7' => $CHK7,
			'CHK8' => $CHK8,
			'CHK9' => $CHK9,
			'CHK10' => $CHK10,
			'CHK11' => $CHK11,
			'CHK12' => $CHK12,
			'CHK13' => $CHK13,
			'CHK14' => $CHK14,
			'CHK15' => $CHK15,
			'CHK16' => $CHK16,
			'CHK17' => $CHK17,
			'CHK18' => $CHK18,
			'CHK19' => $CHK19,
			'CHK20' => $CHK20,
			'CHK21' => $CHK21,
			'CHK22' => $CHK22,
			'CHK23' => $CHK23,
			'CHK24' => $CHK24,
			'CHK25' => $CHK25,
			'CHK26' => $CHK26,
		));
	}
	
    function sub_data_dasar_bayi($base)
    {
		//$base->db->debug = true;
  		$regpid		= @intval($this->get_var('regpid'));
	  	$pid	   	= intval($this->get_var('pid'));		
	  	$is_print	= $this->get_var('is_print');
	 	$d = new dateparse;
		
		if ($is_print != 't')
			$tpl=$base->_get_tpl('dok_keperawatan_kajian_pasien_bayi.html');
		else
			$tpl=$base->_get_tpl('print_kajian_pasien_bayi.html');				                

        $databayi   ="SELECT a.name_real, a.name_marga, a.birth_place, to_char(a.date_birth,'dd-mm-yyyy') as birth_date, a.sex
							, (SELECT name_real FROM person e WHERE e.pid=d.mompid) as name_family
							, (SELECT AGE(date(now()),date(e.date_birth)) FROM person e WHERE e.pid=d.mompid) as umur_ibu
							, get_doctor_name(z.doctor_id) as doctor, a.blood_group, c.bed_prefix 
							,b.hcid,b.hrid,b.room_prefix AS room,z.reg_status,c.hbid,
							d.*, z.discharge_notes, z.discharge_date    
					  FROM person a,regpatient z,hotel_bed c,hotel_room b,mom_child d 
					  WHERE ((d.mompid={$pid} OR d.childpid={$pid}) AND a.pid=z.pid and a.pid=d.childpid 
							AND z.current_bed_nr=c.hbid AND c.hrid=b.hrid
							AND (d.regpid='{$regpid}' or d.child_regpid='{$regpid}'))";        
        $rs_bayi = $base->dbquery($databayi);
		
		$mompid = $rs_bayi->fields['mompid'];
		$childpid = $rs_bayi->fields['childpid'];
		$mom_regpid = $rs_bayi->fields['regpid'];
		$child_regpid = $rs_bayi->fields['child_regpid'];
        
        if ($rs_bayi->EOF) {
            /*// ini buat apa yah? ngaco masa mompid=childpid? lieur sugan....
			$mompid = $childpid = $pid;
			$mom_regpid = $child_regpid = $regpid;*/
            $mompid = $pid;
			$mom_regpid = $regpid;
		}
		
		$sql_ce2 = "SELECT * FROM pengkajian_pemeriksaan_bayi  WHERE regpid='".$mom_regpid."' and mompid='".$mompid."'";
        $rs_ce2 = $base->dbquery($sql_ce2);
		
		$sql_ce = "	SELECT *,
						to_char(baby_birth,'dd-mm-yyyy') as baby_birth,
						to_char(birthayah,'dd-mm-yyyy') as birthayah,
						AGE(date(now()),date(birthayah)) as umur_ayah
					FROM pengkajian_bayi WHERE regpid='".$mom_regpid."' AND mompid='".$mompid."'";
        $rs_ce  = $base->dbquery($sql_ce); 
		
		//untuk checkbox
		$this->_fill_static_checkbox($base,$tpl,$rs_ce,$rs_ce2);
		//untuk checkbox
		
		$umur_ibu = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs_bayi->fields['umur_ibu'])));
		$umur_ibu = str_replace("year","Thn",str_replace("mon","Bln",str_replace("day","Hr",$umur_ibu)));
        
        //icep
        $cbsqlxx = "(SELECT 'Tidak sekolah' as name, 'Tidak sekolah' as id, 1 as urut 
              UNION SELECT 'TK' as name, 'TK' as id, 2 as urut 
              UNION SELECT 'SD' as name, 'SD' as id, 3 as urut 
              UNION SELECT 'SMP/MTS' as name, 'SMP/MTS' as id, 4 as urut 
              UNION SELECT 'SMA/SMK/MA' as name, 'SMA/SMK/MA' as id, 5 as urut 
              UNION SELECT 'Diploma 1' as name, 'Diploma 1' as id, 6 as urut 
              UNION SELECT 'Diploma 2' as name, 'Diploma 2' as id, 7 as urut 
              UNION SELECT 'Diploma 3' as name, 'Diploma 3' as id, 8 as urut 
              UNION SELECT 'Strata 1' as name, 'Strata 1' as id, 9 as urut 
              UNION SELECT 'Strata 2' as name, 'Strata 2' as id, 10 as urut 
              UNION SELECT 'Strata 3' as name, 'Strata 3' as id, 11 as urut )
              ORDER by urut ASC
              ";
        $cbsql = "(SELECT 'Tidak sekolah' as name, 'Tidak sekolah' as id, 1 as urut 
              UNION SELECT 'Belum / Tidak tamat SD' as name, 'Belum / Tidak tamat SD' as id, 3 as urut 
              UNION SELECT 'Tamat SD' as name, 'Tamat SD' as id, 4 as urut 
              UNION SELECT 'Tamat SMTP' as name, 'Tamat SMTP' as id, 5 as urut 
              UNION SELECT 'Tamat SLTA' as name, 'Tamat SLTA' as id, 6 as urut 
              UNION SELECT 'Tamat PT' as name, 'Tamat PT' as id, 7 as urut)
              ORDER by urut ASC
              ";
    	$cbrs  = $base->dbQuery($cbsql);
    	$cb_eduayah =  $cbrs->getMenu2('pendidikanayah',$rs_ce->fields['pendidikanayah'],true,false,0, 'id="pendidikanayah" class="textbox"');
        //echo "pid bayi".$childpid;
		if (!$rs_ce->EOF)
		{
			$umur_ayah = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs_ce->fields['umur_ayah'])));
			$umur_ayah = str_replace("year","Thn",str_replace("mon","Bln",str_replace("day","Hr",$umur_ayah)));
			
			$tpl->Assign(array(
				'BABYNAME'					=>  $rs_bayi->fields['name_real'],
				'CHILDPID'					=>  ($childpid!='')?$this->get_medical_record_id($childpid):'',
				'VCHILDPID'					=>  $childpid,
				'MOMPID'					=>  $this->get_medical_record_id($mompid),
				'VMOMPID'					=>  $mompid,
				'PID'						=>  $pid,
				'REGPID'					=>  $regpid,
				'MOM_REGPID'				=>  $mom_regpid,
				'CHILD_REGPID'				=>  $child_regpid,
                'VPID'                      =>  $this->get_medical_record_id($pid),
				'RUANGAN'				    =>  $rs_bayi->fields['room'],
				'RUANGANHRID'				=>  $rs_bayi->fields['hrid'],
				'BIRTHDATE'					=>  $rs_ce->fields['baby_birth'],
                'KELAMINF'                  =>  ($rs_ce->fields['sex']=='f') ? 'checked' : '',
                'KELAMINM'                  =>  ($rs_ce->fields['sex']=='m') ? 'checked' : '',
                'NAMAIBU'                   =>  $base->dbGetOne("SELECT name_real FROM person where pid='".$mompid."'"),
                'BIRTHIBU'                  =>  $base->dbGetOne("SELECT to_char(date_birth,'dd-mm-yyyy') as mombirth FROM person where pid='".$mompid."'"),
				'UMUR_IBU'                  =>  $umur_ibu,
                'AGAMAIBU'                  =>  $base->dbGetOne("SELECT religion FROM person where pid='".$mompid."'"),
                'SUKUIBU'                   =>  $base->dbGetOne("SELECT ethnic_orig FROM person where pid='".$mompid."'"),
                'PENDIDIKANIBU'             =>  $base->dbGetOne("SELECT last_education FROM person where pid='".$mompid."'"),
                'PEKERJAANIBU'              =>  $base->dbGetOne("SELECT workplace FROM person where pid='".$mompid."'"),
                'ALAMATIBU'                 =>  $base->dbGetOne("SELECT addr_str1 FROM person where pid='".$mompid."'"),
 
                'NAMAAYAH'                   =>  $rs_ce->fields['namaayah'],
                'BIRTHAYAH'                  =>  $rs_ce->fields['birthayah'],
				'UMUR_AYAH'                  =>  $umur_ayah,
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
				'CHILDPID'					=>  ($childpid!='')?$this->get_medical_record_id($childpid):'',
				'VCHILDPID'					=>  $childpid,
				'MOMPID'					=>  $this->get_medical_record_id($mompid),
				'VMOMPID'					=>  $mompid,
				'PID'						=>  $pid,
				'REGPID'					=>  $regpid,
				'MOM_REGPID'				=>  $mom_regpid,
				'CHILD_REGPID'				=>  $child_regpid,
                'VPID'                      =>  $this->get_medical_record_id($pid),
				'RUANGAN'				    =>  $rs_bayi->fields['room'],
				'RUANGANHRID'				=>  $rs_bayi->fields['hrid'],
				'BIRTHDATE'					=>  ($rs_bayi->fields['birth_date']=='')? date('d-m-Y') : $rs_bayi->fields['birth_date'],
                'KELAMINF'                  =>  ($rs_bayi->fields['sex']=='f') ? 'checked' : '',
                'KELAMINM'                  =>  ($rs_bayi->fields['sex']=='m') ? 'checked' : '',
                'NAMAIBU'                   =>  $base->dbGetOne("SELECT name_real FROM person where pid='".$mompid."'"),
                'BIRTHIBU'                  =>  $base->dbGetOne("SELECT to_char(date_birth,'dd-mm-yyyy') as mombirth FROM person where pid='".$mompid."'"),
                'UMUR_IBU'                  =>  $umur_ibu,
                'AGAMAIBU'                  =>  $base->dbGetOne("SELECT religion FROM person where pid='".$mompid."'"),
                'SUKUIBU'                   =>  $base->dbGetOne("SELECT ethnic_orig FROM person where pid='".$mompid."'"),
                'PENDIDIKANIBU'             =>  $base->dbGetOne("SELECT last_education FROM person where pid='".$mompid."'"),
                'PEKERJAANIBU'              =>  $base->dbGetOne("SELECT workplace FROM person where pid='".$mompid."'"),
                'ALAMATIBU'                 =>  $base->dbGetOne("SELECT addr_str1 FROM person where pid='".$mompid."'"),
 
                'NAMAAYAH'                   =>  '',
                'BIRTHAYAH'                  =>  '',
                'UMUR_AYAH'                  =>  '',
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
				'SID'			=> MYSID,
                //icep
                'VEDUAYAH'=>$cb_eduayah,
                'Islam'=>$base->getLang('Islam'),
                'Kristen'=>$base->getLang('Kristen'),
                'Katholik'=>$base->getLang('Katholik'),
                'Budha'=>$base->getLang('Budha'),
                'Hindu'=>$base->getLang('Hindu'),
                'Kepercayaan'=>$base->getLang('Kepercayaan'),
                'Lain_lain'=>$base->getLang('Lain-lain'),
                 'CHK_AGAMA_1'	=> ($rs_ce->fields['agamaayah']=='islam') ? 'checked':'',
    			'CHK_AGAMA_2'	=> ($rs_ce->fields['agamaayah']=='kristen') ? 'checked':'',
    			'CHK_AGAMA_3'	=> ($rs_ce->fields['agamaayah']=='katholik') ? 'checked':'',
    			'CHK_AGAMA_4'	=> ($rs_ce->fields['agamaayah']=='budha') ? 'checked':'',
    			'CHK_AGAMA_5'	=> ($rs_ce->fields['agamaayah']=='hindu') ? 'checked':'',
    			'CHK_AGAMA_6'	=> ($rs_ce->fields['agamaayah']=='kepercayaan') ? 'checked':'',
    			'CHK_AGAMA_7'	=> ($rs_ce->fields['agamaayah']=='lain2') ? 'checked':'',
		));
		
		$this->tpl=$tpl;
	  
	}

    function sub_add_kajian_bayi($base){
     //identitas dan diagnosa medik
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		$child_pid = $this->get_var('vchildpid');
		$child_regpid = $this->get_var('child_regpid');
		$mompid = $this->get_var('vmompid');
		$mom_regpid = $this->get_var('mom_regpid');
	 
        $rec["mompid"]        = $mompid ;
        $rec["regpid"]        = $mom_regpid;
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
		//Update data bayi (nama,jk,tgl_lahir) ke person
        //kalo bayi nya udah lahir !!!!, nah kalo bayi blo lahir masa pake pid ibu? ngaco banget sih..., tambahin kondisi lah
        if($child_pid!=''){
    		$name_real = $this->get_var('babyname');
    		$date_birth = $this->get_var('birthdate');
    		$sex = $this->get_var('sex');
    		$sql_u_person = "UPDATE person SET name_real='$name_real',date_birth='$date_birth',sex='$sex' WHERE pid=$child_pid";
    		$base->dbQuery($sql_u_person);
        }
        
        $sql_ce         = "SELECT idkb, mompid,regpid FROM pengkajian_bayi WHERE regpid='".$mom_regpid."' AND mompid='".$mompid."'";
        $rs_ce          = $base->dbquery($sql_ce);
        
        $regpidcek      = $rs_ce->fields['regpid'];
        $pidcek         = $rs_ce->fields['mompid'];
        $idkb           = $rs_ce->fields['idkb'];
        
        if( $mom_regpid== $regpidcek AND $mompid== $pidcek ){
        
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
  
        $sql_periksa        = "SELECT kpbid, mompid,regpid FROM pengkajian_pemeriksaan_bayi WHERE regpid='".$mom_regpid."' AND mompid='".$mompid."'";
        $rs_periksa         = $base->dbquery($sql_periksa);
        
        $kpbid              = $rs_periksa->fields['kpbid'];
        //$rec2["idkb"]       = $idkb;
        $rec2["mompid"]        = $mompid;
        $rec2["regpid"]        = $mom_regpid;
               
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
			
			$sqlp = "SELECT * FROM pengkajian_pemeriksaan_bayi  WHERE regpid='".$mom_regpid."' AND mompid='".$mompid."'";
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
            window.location.replace('?mod=kajian_pasien_bayi&page=pengkajian&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."')
            </script>");
		  }
        
        
        
    }

	function sub_data_dasar_bayi_oldss($base)
	{
		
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
      
    function sub_add_kajian_dewasa($base){
		//$base->db->debug=true;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$tipe = $this->get_var("tipe");
		//identitas dan diagnosa medik
        $rec["namalengkap"]        = $this->get_var('namalengkap');
        $rec["jenis_pengkajian"]   = $this->get_var('tipe');
        $rec["pid"]                = $this->get_var('rm');
        $rec["regpid"]             = $this->get_var('regpid');
        $rec["ruang"]              = $this->get_var('ruang');
        $rec["tgl_masuk_rs"]       = $this->get_var('tglmasukrs');
        $rec["tgl_masuk_pr"]       = $this->get_var('tglmasukpr');
        $rec["pekerjaan"]          = $this->get_var('pekerjaan');
        $rec["birth_date"]         = $this->get_var('umur');
        $rec["religion"]           = $this->get_var('agama');
        $rec["pendidikan"]         = $this->get_var('pendidikan');
        $rec["ethnic_orig"]        = $this->get_var('suku');
        $rec["dokter"]             = $this->get_var('dokter');
        $rec["nama_ayah"]          = $this->get_var('namaayah');
        $rec["pekerjaan_ayah"]     = $this->get_var('pekerjaanayah');
        $rec["birth_date_ayah"]    = $this->get_var('umurayah');
        $rec["nama_ibu"]           = $this->get_var('namaibu');
        $rec["pekerjaan_ibu"]      = $this->get_var('pekerjaanibu');
        $rec["birth_date_ibu"]     = $this->get_var('umuribu');
        $rec["sumberdata"]         = $this->get_var('sumberdata');
        $rec["namalain"]           = $this->get_var('nama');
        $rec["hubungan_namalain"]  = $this->get_var('hubunganpasien');
        $rec["diagnosa"]           = $this->get_var('diagnosa');
        
		// anamnese
        $rec["keluhanutama"]           	= $this->get_var('keluhanutama');
        $rec["sakit_sekarang"]			= $this->get_var('sakit_sekarang');
        $rec["sakit_apa"]				= $this->get_var('sakit_apa');
        $rec["dirawatdimana"]           = $this->get_var('dirawatdimana');
        $rec["operasiapa"]           	= $this->get_var('operasiapa');
        $rec["operasidimana"]           = $this->get_var('dimanaoperasi');
        $rec["wakturawat"]          	= $this->get_var('kapandirawat');
        $rec["waktuoperasi"]           	= $this->get_var('kapanoperasi');
        $rec["lain_sakit_dulu"]         = $this->get_var('lain_sakit_dulu');
        $rec["penyakitmenurun1"]      	= $this->get_var('penyakitmenurun1');
        $rec["penyakitmenurun2"]      	= $this->get_var('penyakitmenurun2');
        $rec["alergi_obat"]      		= $this->get_var('alergi_obat');
        $rec["alergi_makan"]      		= $this->get_var('alergi_makan');
        $rec["lain_alergi"]      		= $this->get_var('lain_alergi');
        $rec["anakke"]           		= $this->get_var('anakke');
        $rec["weight"]           		= $this->get_var('bbgram');
        $rec["dilahirkanbulan"]        	= $this->get_var('dilahirkanwaktubulan');
        $rec["anakke"]           		= $this->get_var('anakke');
        $rec["lain_imunisasi"]= $this->get_var('lain_imunisasi');
        $rec["asisampai"]           	= $this->get_var('asisampai');
        $rec["lain_asi"]           	= $this->get_var('lain_asi');
		$rec['pernah_rawat']=$this->get_var('pernah_rawat');
		$rec['pernah_operasi']=$this->get_var('pernah_operasi');
		$rec['ada_alergi_obat']=$this->get_var('ada_alergi_obat');
		$rec['ada_alergi_makan']=$this->get_var('ada_alergi_makan');
		$rec['persalinan']=$this->get_var('persalinan');
		$rec['cara_persalinan']=$this->get_var('cara_persalinan');
		$rec['bcg']=$this->get_var('bcg');
		$rec['dpt']=$this->get_var('dpt');
		$rec['polio']=$this->get_var('polio');
		$rec['hepatitis']=$this->get_var('hepatitis');
		$rec['campak']=$this->get_var('campak');

		
		//pemeriksaan fisik
		$rec['radio_sakit']			= $this->get_var('radio_sakit');
		$rec['alasan_fisik']		= $this->get_var('alasan_fisik');
		$rec['respon_mata']			= $this->get_var('respon_mata');
		$rec['respon_verbal']		= $this->get_var('respon_verbal');
		$rec['respon_motorik']		= $this->get_var('respon_motorik');
		$rec['jml_kesadaran']		= $this->get_var('jml_kesadaran');
		$rec['simpul_kesadaran']	= $this->get_var('simpul_kesadaran');
		$rec['kulit_turgor']		= $this->get_var('kulit_turgor');
		$rec['kulit_lesi']			= $this->get_var('kulit_lesi');
		$rec['jns_lesi']			= $this->get_var('jns_lesi');
		$rec['lain_kulit']			= $this->get_var('lain_kulit');
		$rec['mata_palpebrae']		= $this->get_var('mata_palpebrae');
		$rec['mata_sclera']			= $this->get_var('mata_sclera');
		$rec['mata_konjungtiva']	= $this->get_var('mata_konjungtiva');
		$rec['mata_pupil']			= $this->get_var('mata_pupil');
		$rec['mata_kn']				= $this->get_var('mata_kn');
		$rec['mata_kr']				= $this->get_var('mata_kr');
		$rec['mata_bantu']			= $this->get_var('mata_bantu');
		$rec['lain_mata']			= $this->get_var('lain_mata');
		$rec['hidung_hygiene']		= $this->get_var('hidung_hygiene');
		$rec['hidung_septum']		= $this->get_var('hidung_septum');
		$rec['hidung_sekret']		= $this->get_var('hidung_sekret');
		$rec['lain_hidung']			= $this->get_var('lain_hidung');
		$rec['telinga_hygiene']		= $this->get_var('telinga_hygiene');		
		$rec['telinga_sekrat']		= $this->get_var('telinga_sekrat');		
		$rec['bantu_telinga']		= $this->get_var('bantu_telinga');		
		$rec['lain_telinga']		= $this->get_var('lain_telinga');
		$rec['rongga_mulut']		= $this->get_var('rongga_mulut');
		$rec['lidah']				= $this->get_var('lidah');
		$rec['gusi']				= $this->get_var('gusi');
		$rec['gigi_geligi']			= $this->get_var('gigi_geligi');
		$rec['jml_gigi']			= $this->get_var('jml_gigi');
		$rec['tonsil']				= $this->get_var('tonsil');
		$rec['mukosa_mulut']		= $this->get_var('mukosa_mulut');
		$rec['lain_rongga_mulut']	= $this->get_var('lain_rongga_mulut');
		$rec['getah_bening']		= $this->get_var('getah_bening');
		$rec['tyroid']				= $this->get_var('tyroid');
		$rec['tengkuk']				= $this->get_var('tengkuk');
		$rec['lain_leher']			= $this->get_var('lain_leher');
		$rec['thorax_btk']			= $this->get_var('thorax_btk');
		$rec['thorax_nafas']		= $this->get_var('thorax_nafas');
		$rec['lain_thorax']			= $this->get_var('lain_thorax');
		$rec['jantung_bunyi']		= $this->get_var('jantung_bunyi');
		$rec['jantung_irama']		= $this->get_var('jantung_irama');
		$rec['lok_ictus_cordis']	= $this->get_var('lok_ictus_cordis');
		$rec['heart_rate']			= $this->get_var('heart_rate');
		$rec['lain_jantung']		= $this->get_var('lain_jantung');
		$rec['bentuk_payudara']		= $this->get_var('bentuk_payudara');
		$rec['benjolan_payudara']	= $this->get_var('benjolan_payudara');
		$rec['lok_payudara']		= $this->get_var('lok_payudara');
		$rec['daerah_payudara']		= $this->get_var('daerah_payudara');
		$rec['cairan_susu']			= $this->get_var('cairan_susu');
		$rec['lain_payudara']		= $this->get_var('lain_payudara');
		$rec['keadaan_abdomen']		= $this->get_var('keadaan_abdomen');
		$rec['nyeri_tekan']			= $this->get_var('nyeri_tekan');
		$rec['skala_abdomen']		= $this->get_var('skala_abdomen');
		$rec['lok_abdomen']			= $this->get_var('lok_abdomen');
		$rec['daerah_abdomen']		= $this->get_var('daerah_abdomen');
		$rec['lain_abdomen']		= $this->get_var('lain_abdomen');
		$rec['pembesaran_kelenjar']	= $this->get_var('pembesaran_kelenjar');
		$rec['nyeri_kelenjar']		= $this->get_var('nyeri_kelenjar');
		$rec['genitalia_hygiene']	= $this->get_var('genitalia_hygiene');
		$rec['lain_genitalia']		= $this->get_var('lain_genitalia');
		$rec['anus_hygiene']		= $this->get_var('anus_hygiene');
		$rec['lain_anus']			= $this->get_var('lain_anus');
		$rec['lengan_oedema']		= $this->get_var('lengan_oedema');
		$rec['lengan_lemah']		= $this->get_var('lengan_lemah');
		$rec['lingkar_lengan']		= $this->get_var('lingkar_lengan');
		$rec['lengan_akral']		= $this->get_var('lengan_akral');
		$rec['lengan_hygiene']		= $this->get_var('lengan_hygiene');
        
		// Pengkajian Pola Kesehatan
		$rec['tampil_umum'] 	= $this->get_var('tampil_umum');
		
		$rec['mengatasi_sakit'] = $this->get_var('mengatasi_sakit');
		
		$rec['kebiasaan_rugi'] = $this->get_var('kebiasaan_rugi');
		$rec['tb'] = $this->get_var('TB');
		$rec['bb'] = $this->get_var('BB');
		$rec['waktu_makan'] = $this->get_var('waktu_makan');
		$rec['jns_makan'] = $this->get_var('jns_makan');
		$rec['rad_keluh_makan'] 	= $this->get_var('rad_keluh_makan');
		$rec['keluh_makan'] 		= $this->get_var('keluh_makan');
		$rec['banyak_minum'] 		= $this->get_var('banyak_minum');
		$rec['jns_minum'] 			= $this->get_var('jns_minum');
		$rec['rad_keluh_minum'] 	= $this->get_var('rad_keluh_minum');
		$rec['keluh_minum'] 		= $this->get_var('keluh_minum');
		$rec['rad_nyeri_telan'] 	= $this->get_var('rad_nyeri_telan');
		$rec['nyeri_telan'] 		= $this->get_var('nyeri_telan');
		$rec['rad_pantang_makan']	= $this->get_var('rad_pantang_makan');
		$rec['pantang_makan'] = $this->get_var('pantang_makan');
		$rec['rad_pantang_minum'] = $this->get_var('rad_pantang_minum');
		$rec['pantang_minum'] = $this->get_var('pantang_minum');
		$rec['lain_pantangan'] = $this->get_var('lain_pantangan');
		$rec['biasa_bak'] = $this->get_var('biasa_bak');
		$rec['banyak_bak'] = $this->get_var('banyak_bak');
		$rec['warna_bak'] = $this->get_var('warna_bak');
		$rec['keluh_bak'] = $this->get_var('keluh_bak');
		$rec['rad_lain_bak'] = $this->get_var('rad_lain_bak');
		$rec['lain_bak'] = $this->get_var('lain_bak');
		$rec['biasa_bab'] = $this->get_var('biasa_bab');
		$rec['warna_bab'] = $this->get_var('warna_bab');
		$rec['btk_bab'] = $this->get_var('btk_bab');
		$rec['keluh_bab'] = $this->get_var('keluh_bab');
		$rec['lain_bab'] = $this->get_var('lain_bab');
		$rec['biasa_aktivitas'] = $this->get_var('biasa_aktivitas');
		$rec['mobilisasi'] = $this->get_var('mobilisasi');
		$rec['bantu_aktivitas'] = $this->get_var('bantu_aktivitas');
		$rec['lain_aktivitas'] = $this->get_var('lain_aktivitas');
		$rec['tidur_pagi'] = $this->get_var('tidur_pagi');
		$rec['tidur_sian'] = $this->get_var('tidur_sian');
		$rec['tidur_malam'] = $this->get_var('tidur_malam');
		$rec['ganggu_tidur'] = $this->get_var('ganggu_tidur');
		$rec['obat_tidur'] = $this->get_var('obat_tidur');
		$rec['lain_tidur'] = $this->get_var('lain_tidur');
		$rec['peran_pasien'] = $this->get_var('peran_pasien');
		$rec['hub_pasien_keluarga'] = $this->get_var('hub_pasien_keluarga');
		$rec['bicara'] = $this->get_var('bicara');
		
		$rec['bahasa'] = $this->get_var('bahasa');
		
		$rec['bhs_daerah'] = $this->get_var('bhs_daerah');
		$rec['lain_peran_hub'] = $this->get_var('lain_peran_hub');
		$rec['menarche'] = $this->get_var('menarche');
		$rec['usia'] = $this->get_var('usia');
		$rec['ganggu_seks'] = $this->get_var('ganggu_seks');
		$rec['lain_reproduksi'] = $this->get_var('lain_reproduksi');
		$rec['biasa_ibadah'] = $this->get_var('biasa_ibadah');
		$rec['lain_kepercayaan'] = $this->get_var('lain_kepercayaan');
		
		$rec['laboratorium'] = $this->get_var('laboratorium');
		$rec['radiologi'] = $this->get_var('radiologi');
		$rec['lain_lain'] = $this->get_var('lain_lain');
		
		//fisik anak
		$rec['kualitatif']=$this->get_var('kualitatif');
		$rec['suhu']=$this->get_var('suhu');
		$rec['cara_ukur_suhu']=$this->get_var('cara_ukur_suhu');
		$rec['frekuensi']=$this->get_var('frekuensi');
		$rec['kekuatan']=$this->get_var('kekuatan');
		$rec['pernapasan']=$this->get_var('pernapasan');
		$rec['irama']=$this->get_var('irama');
		$rec['jns_napas']=$this->get_var('jns_napas');
		$rec['tekan_darah']=$this->get_var('tekan_darah');
		$rec['cara_ukur_darah']=$this->get_var('cara_ukur_darah');
		$rec['lok_ukur_darah']=$this->get_var('lok_ukur_darah');
		$rec['lingkar_kepala']=$this->get_var('lingkar_kepala');
		$rec['ubun_ubun']=$this->get_var('ubun_ubun');
		$rec['kondisi_kepala']=$this->get_var('kondisi_kepala');
		$rec['warna_rambut']=$this->get_var('warna_rambut');
		$rec['hygiene_kepala']=$this->get_var('hygiene_kepala');
		$rec['btk_wajah']=$this->get_var('btk_wajah');
		$rec['kelainan_kepala']=$this->get_var('kelainan_kepala');
		$rec['lain_kepala']=$this->get_var('lain_kepala');

		
		//var_dump($rec);
		
        $sql_ce = "SELECT idpengkajian, pid,regpid,jenis_pengkajian as jp FROM pengkajian WHERE regpid='".$this->get_var('regpid')."' AND pid='".$this->get_var('rm')."' AND jenis_pengkajian='$tipe'";
        $rs_ce          = $base->dbquery($sql_ce);
        $regpidcek      = $rs_ce->fields['regpid'];
        $pidcek         = $rs_ce->fields['pid'];
        $jp         	= $rs_ce->fields['jp'];
        $idpengkajian   = $rs_ce->fields['idpengkajian'];
        
		//var_dump($sql_ce);
		
        if( $this->get_var('regpid')== $regpidcek AND $this->get_var('rm')== $pidcek AND $jp==$tipe){
            $mode   = 'edit';
        }else{
            $mode   = 'add';
        }
        
        if($mode == 'edit')
		{			
			$sql = "SELECT * FROM pengkajian  WHERE idpengkajian ='".$idpengkajian."' AND jenis_pengkajian='$tipe'";
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->getUpdateSQL($rs, $rec);
		}
		else{

			$sql = "SELECT * FROM pengkajian WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->getInsertSQL($rs, $rec);
		}			        	
		
		
		
		
		$rs = $base->dbquery($newsql);
		
		if ($base->db->debug==true) {
			$base->db->rollBackTrans();
			die('debug 5995');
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
					
	
		//if error ...
		if ($rs == FALSE){
			//$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
			die("<script language>alert('".$base->db->errormsg()."');</script>");
			return;
		} else {
			//die();
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');
            window.location.replace('?mod=kajian_pasien_dewasa&page=pengkajian&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('rm')."&tipe=$tipe&".MYSID."')
            </script>");
		}
        
		$base->kcfg['soft_error'] = false;
        // echo '<pre>';
        // print_r($rec);
        // echo '</pre>';
		die();
		//Anamnese
        $keluhanutama            = $this->get_var('keluhanutama');
        $riwayatpenyakit         = $this->get_var('riwayatpenyakit');
        $pernahdirawat           = $this->get_var('pernahdirawat');
        $dimanapernahdirawat     = $this->get_var('dimanapernahdirawat');
        $kapanpernahdirawat      = $this->get_var('kapanpernahdirawat');
        $pernahoperasi           = $this->get_var('pernahoperasi');
        $dimanapernahoperasi     = $this->get_var('dimanapernahoperasi');
        $kapanpernahoperasi      = $this->get_var('kapanpernahoperasi');

        $diagnosamedik     = $this->get_var('diagnosa');
        $diagnosamedik     = $this->get_var('diagnosa');
        $diagnosamedik     = $this->get_var('diagnosa');
        $diagnosamedik     = $this->get_var('diagnosa');
        $diagnosamedik     = $this->get_var('diagnosa');
        $diagnosamedik     = $this->get_var('diagnosa');
        $diagnosamedik     = $this->get_var('diagnosa');
        $diagnosamedik     = $this->get_var('diagnosa');
    }
    
    /*
    * fungsi sub_search_suku
    * digunakan untuk mencari nama2 suku di indonesia
    * @author : icep
    * 27-05-2013
    */
    function sub_search_suku($base)/*{{{*/
    {
		$q = $this->get_var("q");
		$sql = "select nama_suku, (nama_suku ||' - '|| provinsi) as nama
				from suku_bangsa
				where lower(nama_suku) like lower('%".$q."%')";
		$rs = $base->dbQuery($sql);
		while(!$rs->EOF)
		{ 
			echo ($rs->fields['nama'].'|'.$rs->fields['nama_suku']."\n");
            //echo ($rs->fields['nama']."\n");
			$rs->moveNext();
		}
		
		die();
	}/*}}}*/
}
?>