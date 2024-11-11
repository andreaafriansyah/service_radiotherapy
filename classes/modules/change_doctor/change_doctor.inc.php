<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki on 2003-12-28
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class Change_Doctor extends Modules
{
  var $tpl     = "";
  var $modname = "Ganti Dokter";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function Change_Doctor(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Change_Doctor: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Change_Doctor: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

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
		else return $this->sub_edit_dokter($base);
	}/*}}}*/

	function sub_edit_dokter($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('change_doctor.html');
		$tipe = $this->get_var('tipe');
		$sql = "SELECT nama,pid FROM list_dokter";
		$rs = $base->dbquery($sql);
		$tpl->assign(array(
			'REGPID' => $this->get_var('regpid',-1),
			'VDOCTOR'    => $rs->getMenu2('doctor_id',$this->get_var('doctor_id',-1),false,false,0,'class="textbox"'),
			'SID'    => MYSID,
			'TIPE'    => $tipe,
			
			'Form Penggantian Dokter'	=> $base->getLang('Form Penggantian Dokter'),
			'Form ini akan mengganti dokter pemeriksa'	=> $base->getLang('Form ini akan mengganti dokter pemeriksa'),
			'pada registrasi pasien bersangkutan'	=> $base->getLang('pada registrasi pasien bersangkutan'),
			'Nama dokter pengganti'		=> $base->getLang('Nama dokter pengganti'),
			'Simpan'	=> $base->getLang('Simpan'),
			'Anda yakin untuk mengganti dokter'		=> $base->getLang('Anda yakin untuk mengganti dokter'),
			'Tutup'		=> $base->getLang('Tutup'),
		));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_edit_dokter($base)
	{
		$regpid = $this->get_var('regpid',-1);
		$doctor_id = $this->get_var('doctor_id',-1);
		$tipe = $this->get_var('tipe');

		if ($regpid <= 0)
		{
			htmldie("Error: ".$base->getLang('Dokter tidak diketahui').".");
		}

		$pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid='$regpid'");

		if ($tipe == 'inap')
		{
			//ganti regpatient
			$sql = "UPDATE regpatient SET doctor_id={$doctor_id} WHERE regpid={$regpid}";
			$base->dbquery($sql);
            //jika departementnya ugd maka oto matis ganti konsulnya jd ugd lg
            //kusus pri kasih dah.. krn isu ugdnya riweuh jd suka salah dokter
            // 6869 tuh id tindakan konsul dokter ugd... hardcode mangs :D
            /*$cekdepreg = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid={$regpid}");
            if($cekdepreg==18){
                $seljikaadatdk = $base->dbGetOne("SELECT count(a.ptid) FROM patient_tindakan a WHERE a.ptiid = 6869 AND a.regpid={$regpid} ");
                if(($seljikaadatdk>0)&&($seljikaadatdk!="")){
                    $sql = "UPDATE patient_tindakan SET doctor_id={$doctor_id} WHERE ptiid = 6869 AND regpid={$regpid}";
        			$base->dbquery($sql);
                }
                $seljikaadabil = $base->dbGetOne("SELECT count(a.bprid) FROM bill_patient_row a WHERE a.base_id = 6869 AND a.regpid={$regpid} AND a.bphid = 3 ");
                if(($seljikaadabil>0)&&($seljikaadabil!="")){
                    $nmdokter = $base->dbGetOne("SELECT a.name_real FROM person a WHERE a.pid = $doctor_id");
                    $sql = "UPDATE bill_patient_row SET 
                            doctor_id = {$doctor_id} ,
                            description = 'Dokter UGD [ $nmdokter ]' 
                            WHERE base_id = 6869 
                              AND bphid = 3  
                              AND regpid={$regpid}";
        			$base->dbquery($sql);
                }
            }*/
			$rnd = rand(0,10000);
			# die("<script language=\"javascript\">window.opener.location.replace('?mod=patient_view_admit&pid={$pid}&regpid={$regpid}&rnd={$rnd}&".MYSID."');window.close();</script>");
			die("<script language=\"javascript\">window.opener.location.reload();window.close();</script>");
		}
		
		die('Maaf hanya pasien rawat inap yang dapat diganti ... ');
	}


	function sub_edit_dokter_rawat_jalan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('change_doctor_rawat_jalan.html');
		
		$pid = $base->dbgetone("SELECT pid FROM regpatient WHERE regpid = ".$this->get_var('regpid',-1));
		$old_did = $base->dbgetone("SELECT current_dept_nr FROM regpatient WHERE regpid = ".$this->get_var('regpid',-1));
		$old_doctor = $base->dbgetone("SELECT doctor_id FROM regpatient WHERE regpid = ".$this->get_var('regpid',-1));
		$old_dsid = $base->dbgetone("SELECT dsid FROM regpatient WHERE regpid = ".$this->get_var('regpid',-1));
		$old_no_urut = $base->dbgetone("SELECT no_urut FROM regpatient WHERE regpid = ".$this->get_var('regpid',-1));
		
		$did = $this->get_var('did',$old_did);
		$dsid =  $this->get_var('dsid',$old_dsid);
		$no_urut = $old_no_urut;
		
		// cari no urut baru
		if($this->get_var('dsid')!='' && $this->get_var('dsid') != $old_dsid)
		{
      /*
        	$no_urut_sequence = $base->dbGetOne("SELECT COUNT(*) 
												 FROM regpatient_sequence 
												 WHERE doc_id=".$this->get_var('doctor_id',-1)." AND 
												 	   is_perjanjian='f' AND 
													   date(reg_date) =date(now())");
			$no_urut = $no_urut_sequence + 1;
      */

      /* s: que reg */   
//        $que = $this->_quereg($base, $this->get_var('dsid'), date('d'), date('m'), date('Y'), 'f', 0);
//        $no_urut = $que['quereg'];    
        /* e : que reg */

			        $no_urut = $base->dbGetOne("SELECT COALESCE(MAX(urutan) , 0)  FROM regpatient_sequence WHERE doc_id = ".$this->get_var('doctor_id',-1)." AND dsid = ".$this->get_var('dsid')." AND did = ".$did." AND is_perjanjian IN ('f') AND DATE(reg_date) = DATE(NOW())") + 1;

        $no_urut_sequence = $base->dbGetOne("SELECT MAX(urutan) FROM regpatient_sequence
                                        WHERE dsid = $dsid AND date(reg_date) =date(now())
                                        AND urutan NOT IN
                                        (
                                            SELECT urutan FROM perjanjian_for_backup
                                            WHERE dsid = $dsid AND date(tgl_janji) =date(now())
                                            AND regpid IS NOT NULL
                                            UNION ALL
                                            SELECT urutan FROM perjanjian WHERE dsid = $dsid AND date(tgl_janji) =date(now())
                        )");

        $ls_ant_janji = $base->dbQuery("SELECT DISTINCT xx.urutan FROM (
                                            SELECT urutan FROM perjanjian_for_backup WHERE dsid = $dsid
                                            AND regpid IS NOT NULL AND date(tgl_janji) =date(now())
                                            UNION ALL
                                            SELECT urutan FROM perjanjian WHERE dsid = $dsid AND date(tgl_janji) =date(now())
                                    ) xx ORDER BY xx.urutan");

        $tgl_perjanjian = date('d-m-Y');

        $arr_tgl_perjanjian = explode('-', $tgl_perjanjian);

        $year=$arr_tgl_perjanjian[2];
        $month=$arr_tgl_perjanjian[1];
        $day=$arr_tgl_perjanjian[0];

        $tstamp = mktime(date('G'),0,0,$month,$day,$year);
        $dates = getdate($tstamp);
        $numday = $dates['wday'];

        $sql_jadwal = "SELECT   a.name_real,b.*
        FROM    person a, doctor_schedule b
        WHERE   a.pid=b.pid
                        AND b.weekday=".$numday."
                        AND b.dsid=".$dsid;

        $rs_jadwal  = $base->dbQuery($sql_jadwal);

        if($rs_jadwal->EOF)
        {
                $pasien['status'] = 0;
        }
        else
        {
                $per_duration = $rs_jadwal->fields['spare_time'];
                $shour = $rs_jadwal->fields['start_hour'];
                $ehour = $rs_jadwal->fields['end_hour'];
                $sminu = $rs_jadwal->fields['start_minute'];
                $eminu = $rs_jadwal->fields['end_minute'];
                $start_time = mktime($shour,$sminu,0,$month,$day,$year);
                $finish_time = mktime($ehour,$eminu,0,$month,$day,$year);
                //$end_day = mktime(23,50,0,$month,$day,$year);
                $end_day = mktime($rs->fields['end_hour']+1,$rs->fields['end_minute'],0,$month,$day,$year);

                if($per_duration == '' || $per_duration < 1) $per_duration = 10;

                $minute = $sminu;
                $add_minute = 0;
                $next_time = 0;
                $no = 1;

  /*              while($next_time < $finish_time)
                {
                        $pasien = array();
                        $next_time = mktime($shour,$minute+$add_minute,0,$month,$day,$year);
                        $until_time = mktime($shour,$minute+$add_minute+$per_duration,0-1,$month,$day,$year);
                        $timeToAssign = getdate($next_time);
                        $jamToPrint = date('H:i',$next_time);

                        $add_minute += $per_duration;

                        $data_slot[] = $no."_".$jamToPrint;

                        $no++;
                }
							*/
        }


        $temp_urutan = $no_urut_sequence+1;
        if(!$ls_ant_janji->EOF){
            while(!$ls_ant_janji->EOF){
                    $rs_ls_ant_janji[] = $ls_ant_janji->fields['urutan'];
                    $ls_ant_janji->moveNext();
            }
            foreach($rs_ls_ant_janji as $k => $v){
                    if($temp_urutan == $v){
                            $temp_urutan++;
                    }
            }
            $no_urut = $temp_urutan;
        }else{
            $no_urut = $temp_urutan;
        }
        //E: Cek antrian perjanjian dan registrasi dari perjanjian


		}
				
		$tipe = $this->get_var('tipe');
		$weekday = date("w");
		
		$sql = "SELECT nama,pid FROM list_dokter";		
		$rs = $base->dbquery($sql);
		
    	$sql = "SELECT name_formal,did FROM department WHERE (is_sub_dept='t' OR dept_type = '0')";
    	$rs2 = $base->dbquery($sql);
				
		$sql = "SELECT to_char(start_hour,'00')||':'||to_char(start_minute,'00')||' - '||to_char(end_hour,'00')||':'||to_char(end_minute,'00'), dsid
				FROM doctor_schedule 
				WHERE did = ".$did." AND pid = ".$this->get_var('doctor_id',-1)." AND weekday = ".$weekday;
		$rs3 = $base->dbquery($sql);
		
		//echo '<pre>'.$sql.'</pre>';
		
		$tpl->assign(array(
			'REGPID' 					=> $this->get_var('regpid',-1),
			'PID' 						=> $this->get_var('pid',0),
			'VDOCTOR'    				=> $rs->getMenu2('doctor_id',$this->get_var('doctor_id',-1),false,false,0,'class="textbox" onfocus="this.initialSelect = this.selectedIndex;" onchange="this.selectedIndex = this.initialSelect;" disabled'),
			'SID'    					=> MYSID,
			'TIPE'    					=> $tipe,
        	'numday' 					=> $weekday,
			'currYear'					=> date('Y'),
			'currMonth'					=> date('m'),
			'currDay'					=> date('d'),
          	'VTUJUAN'          			=> $rs2->getMenu2('did',$did,true,false,0,'class="textbox" onfocus="this.initialSelect = this.selectedIndex;" onchange="this.selectedIndex = this.initialSelect;" '),
			'VWAKTUPERIKSA'				=> $rs3->getMenu2('dsid',$dsid,true,false,0,'class="textbox" id="dsid" onfocus="this.initialSelect = this.selectedIndex;" onchange="this.selectedIndex = this.initialSelect;" '),
			'VNOURUT'					=> $no_urut,
			
			'Form Penggantian Dokter'					=> $base->getLang('Form Penggantian Dokter Rawat Jalan'),
			'Form ini akan mengganti dokter pemeriksa'	=> $base->getLang('Form ini akan mengganti dokter pemeriksa'),
			'pada registrasi pasien bersangkutan'		=> $base->getLang('pada registrasi pasien bersangkutan'),
			'Nama dokter pengganti'						=> $base->getLang('Nama dokter pengganti'),
			'Klinik/Unit Tujuan'						=> $base->getLang('Klinik/Unit Tujuan'),
			'Waktu Praktek'								=> $base->getLang('Waktu Praktek'),
			'No Urut'									=> $base->getLang('No Urut'),
			'Simpan'									=> $base->getLang('Simpan'),
			'Anda yakin untuk mengganti dokter'			=> $base->getLang('Anda yakin untuk mengganti dokter'),
			'Tutup'										=> $base->getLang('Tutup'),
			'VDOKTOR_ID'								=> $this->get_var('doctor_id'),
			'BFR_DSID'								=> $old_dsid,
			'BFR_DOCTORID'								=> $old_doctor,
		));

		$this->tpl = $tpl;
	}/*}}}*/
	
	
	function sub_act_edit_dokter_rawat_jalan($base)/*{{{*/
	{
		#$base->db->debug = true;
		
		$base->db->beginTrans();

		$regpid 	= $this->get_var('regpid');
		$did 		= $this->get_var('did');
		$dsid 		= $this->get_var('dsid');
		$no_urut 	= $this->get_var('no_urut');
		$doc_id 	= $this->get_var('doctor_id');
		$before_doctor_id 	= $this->get_var('before_doctor_id');
		$before_dsid 	= $this->get_var('before_dsid');
		
		//echo $regpid.'::'.$did.'::'.$dsid.'::'.$no_urut.'::'.$doc_id.'<br>';
		
		$old_dept = $base->dbgetone("SELECT current_dept_nr FROM regpatient WHERE regpid = ".$regpid);
		$old_doctor = $base->dbgetone("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid);
		$fgid     = $base->dbgetone("SELECT b.fgid
									 FROM regpatient a 
									 	  LEFT JOIN insurance_firm b ON a.ifirm_id = b.ifirm_id
									 WHERE regpid = ".$regpid);
		if($fgid == '' || $fgid == 0)
			$fgid = 1;		

		//$lock_sql = "SELECT * FROM regpatient_sequence WHERE doc_id = $doc_id AND dsid = $dsid AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = DATE(NOW()) FOR UPDATE";
      $lock_sql = "SELECT * FROM global_setup WHERE setup_name = 'registration_sequence' FOR UPDATE";
        $base->dbQuery($lock_sql);

        //$no_urut = $base->dbGetOne("SELECT COUNT(*) FROM regpatient_sequence WHERE doc_id = $doc_id AND dsid = $dsid AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = DATE(NOW())") + 1;

    /* s: que reg */   
//      $que = $this->_quereg($base, $dsid, date('d'), date('m'), date('Y'), 'f', 0);
//      $no_urut = $que['quereg'];    
      /* e : que reg */

        $no_urut_sequence = $base->dbGetOne("SELECT MAX(urutan) FROM regpatient_sequence
                                        WHERE dsid = $dsid AND date(reg_date) =date(now())
                                        AND urutan NOT IN
                                        (
                                            SELECT urutan FROM perjanjian_for_backup
                                            WHERE dsid = $dsid AND date(tgl_janji) =date(now())
                                            AND regpid IS NOT NULL
                                            UNION ALL
                                            SELECT urutan FROM perjanjian WHERE dsid = $dsid AND date(tgl_janji) =date(now())
                        )");

        $ls_ant_janji = $base->dbQuery("SELECT DISTINCT xx.urutan FROM (
                                            SELECT urutan FROM perjanjian_for_backup WHERE dsid = $dsid
                                            AND regpid IS NOT NULL AND date(tgl_janji) =date(now())
                                            UNION ALL
                                            SELECT urutan FROM perjanjian WHERE dsid = $dsid AND date(tgl_janji) =date(now())
                                    ) xx ORDER BY xx.urutan");

        $tgl_perjanjian = date('d-m-Y');

        $arr_tgl_perjanjian = explode('-', $tgl_perjanjian);

        $year=$arr_tgl_perjanjian[2];
        $month=$arr_tgl_perjanjian[1];
        $day=$arr_tgl_perjanjian[0];

        $tstamp = mktime(date('G'),0,0,$month,$day,$year);
        $dates = getdate($tstamp);
        $numday = $dates['wday'];

        $sql_jadwal = "SELECT   a.name_real,b.*
        FROM    person a, doctor_schedule b
        WHERE   a.pid=b.pid
                        AND b.weekday=".$numday."
                        AND b.dsid=".$dsid;

        $rs_jadwal  = $base->dbQuery($sql_jadwal);

        if($rs_jadwal->EOF)
        {
                $pasien['status'] = 0;
        }
        else
        {
                $per_duration = $rs_jadwal->fields['spare_time'];
                $shour = $rs_jadwal->fields['start_hour'];
                $ehour = $rs_jadwal->fields['end_hour'];
                $sminu = $rs_jadwal->fields['start_minute'];
                $eminu = $rs_jadwal->fields['end_minute'];
                $start_time = mktime($shour,$sminu,0,$month,$day,$year);
                $finish_time = mktime($ehour,$eminu,0,$month,$day,$year);
                //$end_day = mktime(23,50,0,$month,$day,$year);
                $end_day = mktime($rs->fields['end_hour']+1,$rs->fields['end_minute'],0,$month,$day,$year);

                if($per_duration == '' || $per_duration < 1) $per_duration = 10;

                $minute = $sminu;
                $add_minute = 0;
                $next_time = 0;
                $no = 1;
        }


        $temp_urutan = $no_urut_sequence+1;
        if(!$ls_ant_janji->EOF){
            while(!$ls_ant_janji->EOF){
                    $rs_ls_ant_janji[] = $ls_ant_janji->fields['urutan'];
                    $ls_ant_janji->moveNext();
            }
            foreach($rs_ls_ant_janji as $k => $v){
                    if($temp_urutan == $v){
                            $temp_urutan++;
                    }
            }
            $no_urut = $temp_urutan;
        }else{
            $no_urut = $temp_urutan;
        }
        //E: Cek antrian perjanjian dan registrasi dari perjanjian


		$record = array(
				'doctor_id'			=> $doc_id,
				'current_dept_nr'	=> $did,
				'dsid'				=> $dsid,
				'status'			=> $no_urut,
                'urutan'			=> $no_urut,
				'no_urut'			=> $no_urut,
				'modify_id'    	 	=> $_SESSION['userdata']->pid,
				'modify_time'		=> 'now()',
		);
		
		$sql = "SELECT doctor_id, current_dept_nr, dsid, status, urutan, no_urut, modify_id, modify_time
				FROM regpatient
				WHERE regpid = ".$regpid;
		$rs = $base->dbquery($sql);
		
		$sqlu = $base->db->getUpdateSql($rs, $record);		
		//echo $sqlu.'<br>';
		$ok = $base->dbquery($sqlu);
				
		if($ok)
		{
			$record = array(
					'doc_id'			=> $doc_id,
					'did'				=> $did,
					'dsid'				=> $dsid,
					'urutan'			=> $no_urut,
					'urutan_orig'		=> $no_urut,
					'is_perjanjian'		=> 'f',
					'is_done'			=> 'f',
					'modify_id'    	 	=> $_SESSION['userdata']->pid,
					'modify_time'		=> 'now()',
			);
			
			$sql = "SELECT *
					FROM regpatient_sequence
					WHERE regpid = ".$regpid;
			$rs = $base->dbquery($sql);
			
			$sqlu = $base->db->getUpdateSql($rs, $record);
			//echo $sqlu.'<br>';
			$ok = $base->dbquery($sqlu);
		}
				
		// Auto charge treatment harus dicek dulu
		// auto charge treatment hanya di ubah jika departemen nya berbeda atau dokternya berbeda
		if($old_dept != $did || $old_doctor != $doc_id)
		{
			// cek apakah aplikasi menggunakan ato charge treatment
			$use_autocharge = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'use_autocharge_treatment_reg_rj'");
			
			if($use_autocharge == 't')  // jika menggunakan,  regenerate auto treatment with new doctor
			{
				// hapus dulu auto treatment yang ada
				$ok = $base->dbquery("DELETE FROM patient_tindakan 
									  WHERE ptiid IN (SELECT a.ptiid
														FROM poly_tdk_list a, poly_tdk_tarif b, poly_tdk_list_sub c, poly_tdk_sub d
														WHERE a.ptiid = b.ptiid AND
															  c.ptiid = a.ptiid AND
															  d.ptsid = c.ptsid AND 
															  b.ttid = (SELECT ttid FROM person WHERE pid = ".$old_doctor.") AND
															  b.fgid = ".$fgid." AND
															  b.hcid = 0 AND
															  d.did = ".$old_dept." AND
															  a.is_autocharge = 't')
											AND regpid = ".$regpid);
				
				// insert ulang auto treatment yang baru
				$ok = $base->dbquery("INSERT INTO patient_tindakan (regpid, tgl_tindakan, doctor_id, ptiid, modify_id, create_id, pttid, jumlah, did )
										SELECT ".$regpid.", now(), ".$doc_id.", a.ptiid, ".$_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.", b.pttid, 1, $did
										FROM poly_tdk_list a, poly_tdk_tarif b, poly_tdk_list_sub c, poly_tdk_sub d
										WHERE a.ptiid = b.ptiid AND
											  c.ptiid = a.ptiid AND
											  c.ptsid = d.ptsid AND 
											  b.ttid = (SELECT ttid FROM person WHERE pid = ".$doc_id.") AND
											  b.fgid = ".$fgid." AND
											  b.hcid = 0 AND
											  d.did = ".$did." AND
											  a.is_autocharge = 't'");

			}
		}
		
		
		
		/*-----------------DEBUG-----------------*/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/
		
		if($ok)
		{
			$base->db->CommitTrans();		

			//TRIGGER WORKLIST
    	$ipnodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");
    	$url = $ipnodejs.'/pendaftaran/refresh-doctor';
    	$data['regpid'] = $regpid;
    	$data['doctor_id'] = $doc_id;
    	$data['dsid'] = $dsid;
    	$data['bfr_doctor_id'] = $before_doctor_id;
    	$data['bfr_dsid'] = $before_dsid;
    	$payload = json_encode($data);
    	$session = curl_init($url);
    	curl_setopt($session, CURLOPT_HTTPHEADER, array(
          'Content-Type: application/json',
          'Content-Length: ' . strlen($payload))
      );
      curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);    
      curl_setopt($session, CURLOPT_POST, 1);
      curl_setopt($session,CURLOPT_CONNECTTIMEOUT,3); //Limit
      curl_setopt($session,CURLOPT_TIMEOUT,3); //Limit
      curl_setopt($session, CURLOPT_POSTFIELDS, $payload);
      $response = curl_exec($session);
    	//TRIGGER WORKLIST

			$error_msg = 'Dokter SUDAH diedit.';
		}		
		else
		{
			$base->db->rollBackTrans();		
			$error_msg = 'Dokter GAGAL diedit.';
		}
		
		die("<script>alert('".$error_msg."'); window.opener.location.reload(); window.close();</script>");
	}/*}}}*/


	//[TID: 58146] BIAR GAK NGEBUG KARNA MCU GAK NGERUBAH REGISTRASI
	function sub_edit_dokter_mcu($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('change_doctor_mcu.html');
		
		$pid = $base->dbgetone("SELECT pid FROM regpatient WHERE regpid = ".$this->get_var('regpid',-1));
		$old_did = $base->dbgetone("SELECT current_dept_nr FROM regpatient WHERE regpid = ".$this->get_var('regpid',-1));
		$old_dsid = $base->dbgetone("SELECT dsid FROM regpatient WHERE regpid = ".$this->get_var('regpid',-1));
		$old_no_urut = $base->dbgetone("SELECT no_urut FROM regpatient WHERE regpid = ".$this->get_var('regpid',-1));
		
		$did = $this->get_var('did',$old_did);
		$dsid =  $this->get_var('dsid',$old_dsid);
		$no_urut = $old_no_urut;
		
		// cari no urut baru
		if($this->get_var('dsid')!='' && $this->get_var('dsid') != $old_dsid)
		{
      /*
        	$no_urut_sequence = $base->dbGetOne("SELECT COUNT(*) 
												 FROM regpatient_sequence 
												 WHERE doc_id=".$this->get_var('doctor_id',-1)." AND 
												 	   is_perjanjian='f' AND 
													   date(reg_date) =date(now())");
			$no_urut = $no_urut_sequence + 1;
      */

      /* s: que reg */   
        $que = $this->_quereg($base, $this->get_var('dsid'), date('d'), date('m'), date('Y'), 'f', 0);
        $no_urut = $que['quereg'];    
        /* e : que reg */

		}
				
		$tipe = $this->get_var('tipe');
		$weekday = date("w");

		# DEFAULT ID DEPARTEMEN DOKTER KOORDINATOR MCU
			$conf_did_koor_dok = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='dokter_koordinator_mcu'");
				
		$sql = "SELECT person.name_real, person.pid 
						FROM person
							INNER JOIN (emp INNER JOIN doctor_dept ON doctor_dept.empid = emp.empid) 
								ON  emp.pid = person.pid
						WHERE  doctor_dept.did= $conf_did_koor_dok AND person.pid<0 AND person.is_doctor=TRUE
						ORDER BY UPPER(person.name_real)";		
		$rs = $base->dbquery($sql);
		
    	$sql = "SELECT name_formal,did FROM department WHERE (is_sub_dept='t' OR dept_type = '0')";
    	$rs2 = $base->dbquery($sql);
				
		$sql = "SELECT to_char(start_hour,'00')||':'||to_char(start_minute,'00')||' - '||to_char(end_hour,'00')||':'||to_char(end_minute,'00'), dsid
				FROM doctor_schedule 
				WHERE did = ".$did." AND pid = ".$this->get_var('doctor_id',-1)." AND weekday = ".$weekday;
		$rs3 = $base->dbquery($sql);
		
		//echo '<pre>'.$sql.'</pre>';
		
		$tpl->assign(array(
			'REGPID' 					=> $this->get_var('regpid',-1),
			'PID' 						=> $this->get_var('pid',0),
			'VDOCTOR'    				=> $rs->getMenu2('doctor_id',$this->get_var('doctor_id',-1),false,false,0,'class="textbox" id="doctor_id"'),
			'SID'    					=> MYSID,
			'TIPE'    					=> $tipe,
        	'numday' 					=> $weekday,
			'currYear'					=> date('Y'),
			'currMonth'					=> date('m'),
			'currDay'					=> date('d'),
          	'VTUJUAN'          			=> $rs2->getMenu2('did',$did,true,false,0,'class="textbox" onfocus="this.initialSelect = this.selectedIndex;" onchange="this.selectedIndex = this.initialSelect;" '),
			'VWAKTUPERIKSA'				=> $rs3->getMenu2('dsid',$dsid,true,false,0,'class="textbox" id="dsid" onfocus="this.initialSelect = this.selectedIndex;" onchange="this.selectedIndex = this.initialSelect;" '),
			'VNOURUT'					=> $no_urut,
			
			'Form Penggantian Dokter'					=> $base->getLang('Form Penggantian Dokter Rawat Jalan'),
			'Form ini akan mengganti dokter pemeriksa'	=> $base->getLang('Form ini akan mengganti dokter pemeriksa'),
			'pada registrasi pasien bersangkutan'		=> $base->getLang('pada registrasi pasien bersangkutan'),
			'Nama dokter pengganti'						=> $base->getLang('Nama dokter pengganti'),
			'Klinik/Unit Tujuan'						=> $base->getLang('Klinik/Unit Tujuan'),
			'Waktu Praktek'								=> $base->getLang('Waktu Praktek'),
			'No Urut'									=> $base->getLang('No Urut'),
			'Simpan'									=> $base->getLang('Simpan'),
			'Anda yakin untuk mengganti dokter'			=> $base->getLang('Anda yakin untuk mengganti dokter'),
			'Tutup'										=> $base->getLang('Tutup'),
			'VDOKTOR_ID'								=> $this->get_var('doctor_id'),
		));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_edit_mcu($base) {
		// $base->db->debug = 1;
		$base->db->beginTrans();
		$sql = "UPDATE regpatient SET doctor_id = '{$this->get_var('doctor_id')}' WHERE regpid = '{$this->get_var('regpid')}'";
		$do = $base->dbQuery($sql);
		if($do) {
			if($base->db->debug != TRUE) {
				$base->db->CommitTrans();	
				echo "<script>window.opener.location.reload(); window.close();</script>";
			}	else {
				echo "DEBUG";
			}
			
		} else {
			echo "<b>Error: DEBUG Required.";
		}
	}



}

?>
