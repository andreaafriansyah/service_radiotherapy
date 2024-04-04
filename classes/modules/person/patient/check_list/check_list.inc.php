<?php

loadClass('dateparse');
class check_list extends Patient
{
  var $modname = 'check list';
	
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
			$this->sub_check_list($base);
			
		}
	} /*}}}*/
	
	function sub_check_list($base)
	{
		//last modifikasi icep 290413
		$is_print	= $this->get_var('is_print');
        //$base->db->debug = true;
        if ($is_print != 't' )
			$tpl=$base->_get_tpl('dok_keperawatan_checklist.html');
		else
			$tpl=$base->_get_tpl('dok_keperawatan_checklist_prn.html');
        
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


		$sql3 = "SELECT *
            FROM regpatient 
            WHERE
              regpid='{$regpid}' and is_discharged = 'false'";
		//$base->db->debug = true; 
        $rs3 = $base->dbquery($sql3);
	  	//$base->db->debug = false; 
		if ($rs3->EOF)
		{
			$disable = 'disabled';
		}
		else
		{
			$disable = '';
		}
		
 		
		$sql2 = "SELECT *
            FROM ops_checklist 
            WHERE
              regpid='{$regpid}'";
		//$base->db->debug = true; 
        $rs2 = $base->dbquery($sql2);
	  	//$base->db->debug = false; 
		if (!$rs2->EOF)
		{
			$tpl->Assign(array(
				'vmode'					=> 'edit',
				'voclid'				=> $rs2->fields['oclid'],
				'vnote1'					=> $rs2->fields['note1'],
				'vnote2'					=> $rs2->fields['note2'],
				'vnote3'					=> $rs2->fields['note3'],
				'vnote4'					=> $rs2->fields['note4'],
				'vnote5'					=> $rs2->fields['note5'],
				'vnote6'					=> $rs2->fields['note6'],
				'vnote7'					=> $rs2->fields['note7'],
				'vnote8'					=> $rs2->fields['note8'],
				'check1_y'				=> ($rs2->fields['check1']=='t') ? 'checked' : '',
				'check1_t'				=> ($rs2->fields['check1']=='f') ? 'checked' : '',
				'check2_y'				=> ($rs2->fields['check2']=='t') ? 'checked' : '',
				'check2_t'				=> ($rs2->fields['check2']=='f') ? 'checked' : '',
				'check3_y'				=> ($rs2->fields['check3']=='t') ? 'checked' : '',
				'check3_t'				=> ($rs2->fields['check3']=='f') ? 'checked' : '',
				'check4_y'				=> ($rs2->fields['check4']=='t') ? 'checked' : '',
				'check4_t'				=> ($rs2->fields['check4']=='f') ? 'checked' : '',
				'check5_y'				=> ($rs2->fields['check5']=='t') ? 'checked' : '',
				'check5_t'				=> ($rs2->fields['check5']=='f') ? 'checked' : '',
				'check6_y'				=> ($rs2->fields['check6']=='t') ? 'checked' : '',
				'check6_t'				=> ($rs2->fields['check6']=='f') ? 'checked' : '',
				'check7_y'				=> ($rs2->fields['check7']=='t') ? 'checked' : '',
				'check7_t'				=> ($rs2->fields['check7']=='f') ? 'checked' : '',
				'check8_y'				=> ($rs2->fields['check8']=='t') ? 'checked' : '',
				'check8_t'				=> ($rs2->fields['check8']=='f') ? 'checked' : '',
				'is_finishyes'  => ($rs2->fields['is_finish']=='t') ? 'checked' : '',
				'is_finishno'   => ($rs2->fields['is_finish'] =='f') ? 'checked' : '',
				'shift'			=> $rs2->fields['shift'],
                //icep
                'vcheck1'       => ($rs2->fields['check1']=='t') ? $base->getLang('Ya') : $base->getLang('Tidak'),
                'vcheck2'       => ($rs2->fields['check2']=='t') ? $base->getLang('Ya') : $base->getLang('Tidak'),
                'vcheck3'       => ($rs2->fields['check3']=='t') ? $base->getLang('Ya') : $base->getLang('Tidak'),
                'vcheck4'       => ($rs2->fields['check4']=='t') ? $base->getLang('Ya') : $base->getLang('Tidak'),
                'vcheck5'       => ($rs2->fields['check5']=='t') ? $base->getLang('Ya') : $base->getLang('Tidak'),
                'vcheck6'       => ($rs2->fields['check6']=='t') ? $base->getLang('Ya') : $base->getLang('Tidak'),
                'vcheck7'       => ($rs2->fields['check7']=='t') ? $base->getLang('Ya') : $base->getLang('Tidak'),
                'vcheck8'       => ($rs2->fields['check8']=='t') ? $base->getLang('Ya') : $base->getLang('Tidak'),
			));
			
			if ($rs2->fields['is_finish']=='t')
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
				'vmode'						=> 'add',
				'vnote1'					=> '',
				'vnote2'					=> '',
				'vnote3'					=> '',
				'vnote4'					=>	'',
				'vnote5'					=> '',
				'vnote6'					=> '',
				'vnote7'					=> '',
				'vnote8'					=> '',
				/*'check1_y'				=> ($rs2->fields['check1']=='t') ? 'checked' : '',
				'check1_t'				=> ($rs2->fields['check1']=='f') ? 'checked' : '',
				'check2_y'				=> ($rs2->fields['check2']=='t') ? 'checked' : '',
				'check2_t'				=> ($rs2->fields['check2']=='f') ? 'checked' : '',
				'check3_y'				=> ($rs2->fields['check3']=='t') ? 'checked' : '',
				'check3_t'				=> ($rs2->fields['check3']=='f') ? 'checked' : '',
				'check4_y'				=> ($rs2->fields['check4']=='t') ? 'checked' : '',
				'check4_t'				=> ($rs2->fields['check4']=='f') ? 'checked' : '',
				'check5_y'				=> ($rs2->fields['check5']=='t') ? 'checked' : '',
				'check5_t'				=> ($rs2->fields['check5']=='f') ? 'checked' : '',
				'check6_y'				=> ($rs2->fields['check6']=='t') ? 'checked' : '',
				'check6_t'				=> ($rs2->fields['check6']=='f') ? 'checked' : '',
				'check7_y'				=> ($rs2->fields['check7']=='t') ? 'checked' : '',
				'check7_t'				=> ($rs2->fields['check7']=='f') ? 'checked' : '',
				'check8_y'				=> ($rs2->fields['check8']=='t') ? 'checked' : '',
				'check8_t'				=> ($rs2->fields['check8']=='f') ? 'checked' : '',*/
                //icep
                'vcheck1'       => '',
                'vcheck2'       => '',
                'vcheck3'       => '',
                'vcheck4'       => '',
                'vcheck5'       => '',
                'vcheck6'       => '',
                'vcheck7'       => '',
                'vcheck8'       => '',
				
			));
		}
        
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
		
		$tpl->Assign(array(
				'VNAMA'   => ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'],
				'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
				'VUMUR'   => str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp'])))),
				'VLANTAI' => $rs->fields['room'],
				'VJK'     => $this->get_sex($rs->fields['sex']),
				'VTGLIN'  => $d->dbtstamp2string($rs->fields['reg_date']),
				'VTGLOUT' 		=> $d->dbtstamp2string($rs->fields['discharge_date']),
				'VSK'     		=> $rs->fields['ethnic_orig'],
				'VAGAMA'  		=> $rs->fields['religion'],
				'ICON'   		=> 'patient_report.gif',
				'JUDUL'  		=> $base->getLang('Check List Pasien Baru'),
				'ERRMSG' 		=> $this->errormsg,
				'REGPID' 		=> $regpid,
				'RRPID'  		=> $rrppid,
				'PID'    		=> $pid,
				'VDOCTOR'		=> $rs->fields['doctor'],
				'vmrn'	 		=> $rs->fields['pid'],
				'vregpid' 		=> $regpid,
				'Check_List'	=>$base->getLang('Check List Pasien Baru'),
				'Nama_Lengkap'	=>$base->getLang('Nama lengkap'),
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
				'VADDR'			=> $rs->fields['addr_str'],
				'VDISABLE'		=> $disable,
                //icep
                'print'		    => $base->getLang('print'),
                'sl_shift0' => ($rs2->fields['shift']=='0')? 'selected="selected"' : '',
				'sl_shift1' => ($rs2->fields['shift']=='1')? 'selected="selected"' : '',
                'sl_shift2' => ($rs2->fields['shift']=='2')? 'selected="selected"' : '',
                'sl_shift3' => ($rs2->fields['shift']=='3')? 'selected="selected"' : '',
                'vshift'        => $vshift,
                'vis_finish'    => ($rs2->fields['is_finish']=='t') ? $base->getLang('Yes') : $base->getLang('No'),
                'TITLE'     => $base->getLAng('Check List'),
                'V_NOW'         => $d->dbtstamp2stringlong(date("Y-m-d H:i:s")),
                'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
                                                   'WHERE confname = \'city\''),
                'NOREG'         => $this->get_admit_id($regpid),				
    			'NORM'          => $this->get_medical_record_id($pid),
                'PASIEN'        => $base->dbGetOne('SELECT name_real FROM person WHERE pid='.$pid),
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
		$rec["note1"]			= $this->P['note1'];	
		$rec["note2"]			= $this->P['note2'];	
		$rec["note3"]			= $this->P['note3'];	
		$rec["note4"]			= $this->P['note4'];	
		$rec["note5"]			= $this->P['note5'];		
		$rec["note6"]			= $this->P['note6'];	
		$rec["note7"]			= $this->P['note7'];		
 		$rec["note8"]			= $this->P['note8'];		
  	
		$rec["check1"]  		= $this->P['check1'];
		$rec["check2"]  		= $this->P['check2'];
		$rec["check3"]  		= $this->P['check3'];
		$rec["check4"]  		= $this->P['check4'];
		$rec["check5"]  		= $this->P['check5'];
		$rec["check6"]  		= $this->P['check6'];
		$rec["check7"]  		= $this->P['check7'];
		$rec["check8"]  		= $this->P['check8'];
		$rec["shift"]  			= $this->P['shift'];
		$rec["is_finish"]  		= ($this->P['is_finish']=='true') ? 't' : 'f';
			
		//echo $rec["shift"]; die();
		if($mode == 'edit')
		{
			
			$rec["update_id"]		= $created_id;
  			$rec["update_date"] 	= $tgl;
			$sql = "SELECT * FROM ops_checklist WHERE oclid =". $this->P['oclid'];
			
			$base->db->debug = false; 
			$rs = $base->db->Execute($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $rec);
			$base->db->debug = false; 
			
		}
		else
		{
			$rec["create_id"]		= $created_id;
  			$rec["create_date"] 	= $tgl;
			$rec["update_id"]		= $created_id;
  			$rec["update_date"] 	= $tgl;
			$sql = "SELECT * FROM ops_checklist WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $rec);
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
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=check_list&page=pengkajian&regpid=".$regpid."&pid=".$mrn."&".MYSID."');</script>");
		  }
    $this->tpl = $tpl;
	}

}
?>
