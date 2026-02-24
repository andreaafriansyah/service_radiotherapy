<?php
/** 
  * @author Iwan S <deon_tom@yahoo.com>
  * September 2007
*/
loadClass('dateparse');
class report_discharge extends report
{
	var $tpl = "";
	var $modname = "Report Discharge Patient";
	var $errormsg="";
	
	function report_discharge(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report_discharge: base class not loaded");

    		//run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("report: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
  	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_report_discharge($base);
	}/*}}}*/

	function sub_lap_pasien_keluar($base)/*{{{*/
	{
		$this->sub_report_discharge($base);
	}/*}}}*/
	
  	function sub_report_discharge($base)/*{{{*/
  	{
  		// $base->db->debug = true;
  		$cmd = $this->get_var('cmd');
			$is_inp = $this->get_var('is_inp', 't');
  		$is_excel = $this->get_var('is_excel');


		set_time_limit(0);
		$sql = "set statement_timeout=0";
		$base->dbquery($sql);

		//B: use_db_mirror
		$this->_check_use_db_mirror($base);
		if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
		$base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

		$base->dbQuery("set statement_timeout=0"); // no timeout
		$base->dbQuery("set work_mem to '1GB'"); // set work memory
		}
		//E: use_db_mirror
  		
  		if ($is_excel == 1) 
  		{
  			if($is_inp=='f') $row = 'outpatient';
  			else $row = 'inpatient';
  			
  			if($cmd=='lap_pasien_keluar') 
  			{
  				header('content-type: application/vnd.ms-excel');
  				header('Content-Disposition: attachment; filename=report_pasien_keluar_'.$row.'.xls');
  				$tpl=$base->_get_tpl('report_pasien_keluar_excel.html');
  			}
  			else
  			{
  				header('content-type: application/vnd.ms-excel');
  				header('Content-Disposition: attachment; filename=report_discharge_patient_'.$row.'.xls');
  				$tpl=$base->_get_tpl('report_discharge_excel.html');
  			}  			
  			
  			$filename 	= $base->kcfg['basedir']."/images/style.css";
  			$fd 		= fopen ($filename, "r");
  			$css 		= fread ($fd, filesize ($filename));
  			fclose ($fd);
  			
  			$tpl->assign('STYLE.CSS'	, $css);
  		}
  		else
  		{
  			if($cmd=='lap_pasien_keluar') $tpl=$base->_get_tpl('report_pasien_keluar.html');
  			else $tpl=$base->_get_tpl('report_discharge.html');
  		}
  		$this->info_rs($base, $tpl);
  		$tpl->defineDynamicBlock('row');
  		$dp = new dateparse;
  		//$dt = $this->fill_date_options($base,$tpl);		
          $start	= $this->get_var('tgl1',date('d-m-Y'));		
      	$end	= $this->get_var('tgl2',date('d-m-Y'));	
		$hrid	= $this->get_var('hrid');
		$room_prefix	= $this->get_var('room_prefix');

		    $doctor_id = $this->get_var('doctor_id');
		    $sqldoc = "SELECT nama, pid FROM list_dokter WHERE (is_dead OR is_discharged) IS NOT TRUE ORDER BY nama";
		    $rsdoc = $base->dbquery($sqldoc);
		    $cbdoc = $rsdoc->getMenu2('doctor_id', $doctor_id, true, false, 0, 'id="doctor_id"');

		    $ifirm_id = $this->get_var('ifirm_id');
		    $sqlfirm = "SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
		    $rsfirm = $base->dbquery($sqlfirm);
		    $cbfirm = $rsdoc->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'id="ifirm_id"');

          $tpl->assign(array(
              'tgl1' => $start,
              'tgl2' => $end,
              'room_prefix' => $room_prefix,
              'CBDOC' => $cbdoc,
              'CBFIRM' => $cbfirm,
          ));
        	 
				$sql = "
						SELECT b.pid, a.no_reg, b.name_real, a.reg_date, a.discharge_date, get_name(a.discharge_by) as disuser, b.sex, DATE_PART('YEAR', AGE(a.reg_date,b.date_birth)) as umur_year, AGE(a.reg_date,b.date_birth) as umur, b.addr_str1
								 , a.referrer_dr, a.referrer_name, a.reg_status, DATE(a.discharge_date)-DATE(a.reg_date) as lama_rawat
							   , a.current_dept_nr as did, c.name_formal, d.name_real as nama, a.doctor_id
							   , (CASE WHEN a.referrer_internal_dr IS NULL THEN a.referrer_name ELSE h.name_real END) AS referrer_name
							   , g.name_real AS user_name
							   , a.is_inpatient AS inpatient
							   , a.regpid 
							   , e.name_real as confirmed_by
							   , tm.description as smf,
							   a.keterangan_rujuk
							   , COALESCE(i.ifirm_name, 'UMUM') as ifirm_name, COALESCE(j.type_name,'PRIBADI') as tipe_penjamin
						FROM regpatient a
							LEFT JOIN person b ON b.pid=a.pid
							LEFT JOIN person e ON a.validator_id=e.pid
							LEFT JOIN department c ON c.did=a.current_dept_nr
							LEFT JOIN person d ON d.pid=a.doctor_id
							LEFT JOIN person g ON g.pid = a.create_id
							LEFT JOIN person h ON h.pid = a.referrer_internal_dr
							LEFT JOIN tenaga_medis tm ON tm.tmid = d.tmid
							LEFT JOIN vhotel_allbed f ON (a.current_bed_nr = f.hbid)
							LEFT JOIN insurance_firm i ON (a.ifirm_id = i.ifirm_id)
							LEFT JOIN firm_type j ON (i.ftid = j.ftid)
						WHERE 
							DATE(a.discharge_date) BETWEEN date('$start') AND date('$end')";
					if($is_inp=='f'){$sql.= " AND a.current_dept_nr <> 5";}
					else {$sql.= " AND a.current_dept_nr = 5";}

					if ($hrid)
						$sql .= " AND f.hrid IN ($hrid)";
					
					if ($room_prefix)
						$sql .= " AND f.room_prefix = '$room_prefix'";

					if (!empty($doctor_id)) {
						$sql .= " AND a.doctor_id = '$doctor_id'";
					}

					if (!empty($ifirm_id)) {
						$sql .= " AND a.ifirm_id = '$ifirm_id'";
					}

				$sql .= " ORDER BY DATE(a.discharge_date)";
					
 #echo $sql;

		$rs = $base->dbQuery($sql);
		if($rs->EOF) $tpl->assign('row','<tr><td colspan="22">'.$base->getLang('Data Tidak Ada').'</td></tr>');
		else {
			if ($_SERVER['REQUEST_METHOD'] == 'POST' || empty($is_excel)) {

			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
				$date = explode(' ', $rs->fields['reg_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$adm_date = $dp->dbtstamp2string($date[0]);
				
				$date = explode(' ', $rs->fields['discharge_date']);				
				$time_x = explode(':', $date[1]);
				$time_y = $time_x[0].':'.$time_x[1];
				$discharge_date = $dp->dbtstamp2string($date[0]);

				$rujuk_luar = unserialize($rs->fields['keterangan_rujuk']);
				
				if($pid==$rs->fields['pid']) {
					$mrn = '';
					$nama = '';
				} else {
					$mrn = $this->get_medical_record_id($rs->fields['pid']);
					$nama = ($rs->fields['pid']==0)?$rs->fields['nama_bebas']:$rs->fields['nama'];
				}
				
				if($rs->fields['did']==5) { // inpatient
					/*$sqw = "SELECT b.class_name, c.bed_prefix
							FROM regpatient a
								 JOIN hotel_class b ON b.hcid=a.req_hcid
								 JOIN hotel_bed c ON c.hbid=a.current_bed_nr
							WHERE a.regpid=".$rs->fields['regpid'];*/
					$sqw = "SELECT b.class_name, d.bed_prefix, c.room_prefix
							FROM regpatient a ,hotel_class b,hotel_room c, hotel_bed d
								 where  b.hcid=c.hcid
								 and  d.hrid=c.hrid
								 and  d.hbid=a.current_bed_nr
							and  a.regpid=".$rs->fields['regpid'];
							
					$rw = $base->dbQuery($sqw);
					$ward = '('.$rw->fields['class_name'].'/'.$rw->fields['room_prefix'].'/'.$rw->fields['bed_prefix'].')';
					$classname = $rw->fields['class_name'];
					$ruang = $rw->fields['room_prefix'].' '.$rw->fields['bed_prefix'];
				} else { // outpatient
					$ward = '';
					$classname = '';
					$ruang = $rs->fields['name_formal'];
				}
				
				$sqlicd = "select a.kode, a.nama from icd10 a,patient_icd b where a.icdid = b.icdid and b.regpid = ".$rs->fields['regpid'];
				$icd = $base->dbQuery($sqlicd);
				$icdcode =''; $icdtext ='';
				while(!$icd->EOF) 
				{
					$icdcode .= $icd->fields['kode'] . "\n";
					$icdtext .= $icd->fields['nama'] . "\n";
					$icd->movenext();
				}

				$sqlicd9 = "SELECT a.*,b.str FROM patient_icd9 a JOIN icd9_rel b ON (a.aui=b.aui) WHERE a.pid={$rs->fields['pid']} and a.regpid={$rs->fields['regpid']} order by no_urut";
				//$sqlicd9 = "select a.kode, a.nama from icd10 a,patient_icd b where a.icdid = b.icdid and b.regpid = ".$rs->fields['regpid'];
				$icd9 = $base->dbQuery($sqlicd9);
				$icd9code =''; $icd9text ='';
				while(!$icd9->EOF) 
				{
					$icd9code .= $icd9->fields['code'] . "\n";
					$icd9text .= $icd9->fields['str'] . "\n";
					$icd9->movenext();
				}
				
				#echo $rs->fields['doctor_id'];
				$sex = ($rs->fields['sex']=='m')?$base->getLang('Laki-Laki'):$base->getLang('Perempuan');
				if($cmd=='lap_pasien_keluar') $sex = ($rs->fields['sex']=='m')?$base->getLang('L'):$base->getLang('P');
				$tpl->assignDynamic('row', array(
					'NO'			=>	$i++,
					'NOREG'			=>	$rs->fields['no_reg'],
					'MRN'			=>	$mrn,
					'NAME'			=>	$rs->fields['name_real'],
					'SEX'			=>	$sex,
					'UMUR'		=>	($cmd=='lap_pasien_keluar') ? $rs->fields['umur_year'] : $rs->fields['umur'],
					'ALAMAT'	=>	$rs->fields['addr_str1'],
					'TIPE_PENJAMIN' => $rs->fields['tipe_penjamin'],
					'ASAL PERUJUK'	=>	$rs->fields['referrer_dr'],
					'REF DOCTOR'	=>	$rs->fields['referrer_name'],
					'DISCHARGE KET'	=>	$rs->fields['reg_status'],
					'DISCHMODE'	=>	$rs->fields['reg_status'],
					'DISCHARGE DIAGNOSA' =>	$icdcode,
					'DISCHARGE KET DIAGNOSA' =>	$icdtext,
					'ICD9' =>	$icd9code,
					'ICD9NAME' =>	$icd9text,
					'RS RUJUK'	=>	$rujuk_luar['nama_luar'],
					'LAMA RAWAT'	=>	($rs->fields['lama_rawat']==0) ? 1 : $rs->fields['lama_rawat'],
					'ADM DATE'		=>	$adm_date.' - '.$time,						
					'CANCEL DATE'	=>	$discharge_date.' - '.$time_y,
					'REGDATE'		=>	$adm_date,	
					'REGHOUR'		=>	$time,	
					'DISCHARGEDATE'	=>	$discharge_date,	
					'DISCHARGEHOUR'		=>	$time_y,	
					'WARD'			=>	$rs->fields['name_formal'] . ' ' . $ward,
					'RUANG'			=>	$ruang,
					'CLASSNAME'		=>	$classname,
					'DOCTOR'			=>  $rs->fields['nama'],
					'SMF'			=> $rs->fields['smf'],
					'DESC'			=>  $rs->fields['cancel_reason'],
					'RUSER'			=>	$rs->fields['user_name'],
					'CUSER'			=>	$rs->fields['confirmed_by'],
					'DUSER'			=>	$rs->fields['disuser'],
					'IFIRM'			=>	$rs->fields['ifirm_name'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
			} else {
				$tpl->assign('row','<tr><td colspan="22">'.$base->getLang('Data Tidak Ada').'</td></tr>');
			}
		}
		
		if($is_inp=='f') {
			$out = 'selected';
			$in = '';
			$tipe = 'OUTPATIENT';
            $tpl->assign('TIPEC',$base->getLang('Rawat Jalan'));
		} else {
			$out = '';
			$in = 'selected';
			$tipe = 'INPATIENT';
             $tpl->assign('TIPEC',$base->getLang('Rawat Inap'));
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=report_discharge&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&hrid='.$hrid.'&'.MYSID.'\');"  class="buttons btn btn-default">';
		if($cmd=='lap_pasien_keluar')
			$save_to_excel = '<input type="button" value = "Excel" onclick="document.getElementById(\'is_excel\').value = \'1\';document.login_form.submit();"  class="btn btn-default">';
		
		$sqlr = "SELECT a.room_location, ARRAY_TO_STRING((SELECT ARRAY(SELECT hrid FROM hotel_room WHERE room_location = a.room_location)), ',', '') AS hrid
                	FROM hotel_room a
                	WHERE 1 = 1 $addSQL
                	GROUP BY a.room_location
                	ORDER BY a.room_location";		
		$rsr = $base->dbQuery($sqlr);
		
		$sql_rp ="SELECT DISTINCT UPPER(room_prefix),UPPER(room_prefix) 
							FROM hotel_room 
							WHERE is_del='f' AND LOWER(room_location)<>'rwi campuran' 
							ORDER BY UPPER(room_prefix) ";
		$rs_rp = $base->dbQuery($sql_rp);
				
		$tpl->assign(array(
			'UNBILL REPORT'	=>	$base->getLang('UNBILL REPORT'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'ROOM'			=>	$base->getLang('Ruangan'),
			// 'CBROOM'		=>	$rsr->getMenu2('hrid', $hrid, true, false, 0, 'class="textbox" id="hrid"'),
			'CBROOM'		=>	$rs_rp->getMenu2('room_prefix', $room_prefix, true, false, 0, 'class="textbox" id="room_prefix"'),
			'OUTPATIENT'	=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'		=>	$base->getLang('Rawat Inap'),
			'SEX'			=>	$base->getLang('Jenis Kelamin'),
			'UMUR'		=>	$base->getLang('Umur'),
			'ALAMAT'	=>	$base->getLang('Alamat'),
			'ASAL PERUJUK'	=>	$base->getLang('Asal Perujuk'),
			'REF DOCTOR'	=>	$base->getLang('Dokter Perujuk'),
			'DISCHARGE KET'	=>	$base->getLang('Alasan Keluar'),
			'LAMA RAWAT'	=>	$base->getLang('LAMA RAWAT'),
			'DISCHARGE DIAGNOSA'	=>	$base->getLang('Diagnosa Keluar'),
			'RS RUJUK'		=>	$base->getLang('Dirujuk Ke'),
			'DAY'			=>	$base->getLang('Hari'),
			'OUT'			=>	$out,
			'IN'			=>	$in,
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'TIME'			=>	$base->getLang('Jam Masuk'),
			'TIME2'			=>	$base->getLang('Jam Keluar'),
			'CORP CODE'		=>	$base->getLang('Kode Perusahaan'),
			'WARD'			=>	$base->getLang('Info Ruang Inap'),
			'TOTAL'			=>	$base->getLang('Total'),
			'VTOTAL'		=>	$this->format_money($base, $vtotal),
			'Tutup'			=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'			=>	$tipe,
			'SID'			=>	MYSID,
            'JUDUL'         =>  $base->GetLang('Discharge Patient Report'),
		));

		if($this->use_db_mirror == 't') {
                        $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
                        $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
                        $base->db = $db; // kembalikan variabel $base->db ke state awal
                }
		
		$this->tpl=$tpl;

	}/*}}}*/

	function sub_report_discharge_per_penjamin($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('report_discharge_per_penjamin.html');

		$exc = $this->get_var('exc');
		
		//ke yg baru
	    
		if ($exc == 't') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_discharge_per_penjamin.'.xls);

			// CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

			$tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
		}


		$tpl->assign('TD','');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;

		// echo $this->get_var('d2')." - ".$this->get_var('m2')." - ".$this->get_var('y2')."deui";
		$d2 = date('t',strtotime('01-'.$this->get_var('m2',date('m'))."-".$this->get_var('y2',date('Y'))));//$this->get_var('d2');
		if($d2) $m2 = $this->get_var('m2',date('m'));
		// if(!$d2) $d2 = date("d");
		if($m2) $y2 = $this->get_var('y2',date('Y'));
		// if(!$m2) $m2 = date("m");
		if($y2) $tgl_reg2 = $y2.'-'.$m2.'-'.$d2;
		// if(!$y2) $y2 = date("Y");
		// if(!$tgl_reg2) $tgl_reg2 = date("Y-m-d");

		$d = 1;//$this->get_var('d');
		$m = $m2;
		$y = $y2;
		$tgl_reg = $y.'-'.$m.'-'.$d;
		// if ($d) $m = $this->get_var('m');
	 //    if (!$d) $d = date("d");
	 //    if ($m) $y = $this->get_var('y');
	 //    if (!$m) $m = date("m");
	 //    if ($y) $tgl_reg = $y.'-'.$m.'-'.$d;
	 //    if (!$y) $y = date("Y");
	 //    if (!$tgl_reg) $tgl_reg = date("Y-m-d");

		$hariini = date("Y-m-d H:i:s");
	    $tstamp = mktime(date('G'), 0, 0, $m, $d, $y);
	    $tstamp2 = mktime(date('G'), 0, 0, $m2, $d2, $y2);
		$tgl_key = date('Y-m-d', $tstamp);
		$tgl_key2 = date('Y-m-d', $tstamp2);
		$type_report = $this->get_var('type_report','monthly');
		//Dibuat setahuneun, biar sekalian bisa YTD
		$tgl_key = '01-01-'.$y2;
		$tgl_key2 = '31-12-'.$y2;
		

		// echo $tgl_reg2."test - ".$tgl_key."";

		$rs_type_report = $base->dbQuery("SELECT 'Daily' as ket, 'daily' as id UNION ALL
											SELECT 'Weekly' as ket, 'weekly' as id UNION ALL
											SELECT 'Monthly' as ket, 'monthly' as id");
		$cb_type_report = $rs_type_report->getMenu2('type_report', $type_report, true, false, 0, 'class="textbox" id="type_report"');

		$tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($d)."</select>\r\n";
	    $tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n";
	    $tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";

	    $tgls2 .= "<select style='display:none;' name=\"d2\" >\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";
	    $tgls2 .= "<select name=\"m2\" ><option value='-1'></option>\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
	    $tgls2 .= "<select name=\"y2\" >\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";

		if ($exc == 't') {
			$tgls = $dp->dbtstamp2string($tgl_key);
			$tgls2 = $dp->dbtstamp2string($tgl_key2);
			$tampil = '';
			$excel = '';
		} else {
			$tampil = '<input class="btn btn-default" type="button" name="login_button" value="'.$base->getLang('Tampil').'" onclick="loadSearch(this.form);" />';
			$excel = '<input class="btn btn-default" name="bExcel" type="button" id="bExcel" value="Save to Excel" onclick="saveToExcel(this.form);" />';
		}


		//erik
	    $tpl->Assign(array(
			'mod'	 => $this->get_var('mod'),
			'AWAL'	 => $tgls,
			'AKHIR'	 => $tgls2,
			'TAMPIL' => $tampil,
			'depan'	=> ($exc == 't') ? '' : '<!--',
			'belakang'	=> ($exc == 't') ? '' : '-->',
			'EXCEL'	 => $excel,
			'tglkey'=> date('d M Y',strtotime($tgl_key)),
			'tglkey2'=> date('d M Y',strtotime($tgl_key2)),
			'CB_TYPE_REPORT'	=> $cb_type_report,
			'TH' => '', 
			'TD_LR_POLI' => '', 
			'TD_LR_EMER' => '', 
			'TD_LR_INP' => '', 
			'TD_LR_LANGSUNG' => '', 
			'TD_LR_TOTAL' => '', 
			'TD_IO_POLI' => '', 
			'TD_IO_EMER' => '', 
			'TD_IO_INP' => '', 
			'TD_IO_LANGSUNG' => '', 
			'TD_IO_TOTAL' => '', 
			'TD_R_POLI' => '', 
			'TD_R_EMER' => '', 
			'TD_R_INP' => '', 
			'TD_R_LANGSUNG' => '', 
			'TD_R_TOTAL' => '',
			 'YTD'		=> 'YTD '.$y2,
		));

		
		if ($this->get_var('aksi') == "act") {

			$addSQL = "";
	        
	    $th = '';

	    $sql_hcid = "SELECT * FROM hotel_class ORDER BY hcid";
	    $rs_hcid = $base->dbQuery($sql_hcid);
	    $no=1;
	    while (!$rs_hcid->EOF) {
			$th .= '<th style="text-align:center;">'.$rs_hcid->fields['class_name'].'</th>';
			$no++;
	    	$rs_hcid->moveNext();
	    }
	    $th .= '<th style="text-align:center;">Total</th>';
	    $tpl->assign('TH',$th);
	    $tpl->assign('VCOLS',($no+1));

			$sql = "SELECT a.regpid,a.ifirm_id,a.discharge_date,
				e.class_name,COALESCE(e.hcid,0) as hcid,
				f.ifirm_name,f.ftid
				,(CASE WHEN a.ifirm_id IS NOT NULL THEN 
					(CASE WHEN SUM(b.potongan) > 0 OR SUM(c.amount) > 0 THEN 1 ELSE 0 END)
				    ELSE
				    0 END) as is_bayar_dijamin
				FROM regpatient a
				JOIN bill_patient_row b ON (a.regpid = b.regpid)
				LEFT JOIN insurance_firm f ON (a.ifirm_id = f.ifirm_id)
				LEFT JOIN bill_patient_payment c ON (b.bpid = c.bpid AND c.pay_type = 3)
				LEFT JOIN vhotel_allbed d ON (d.hbid = a.current_bed_nr)
				LEFT JOIN hotel_class e ON (d.hcid = e.hcid)
				WHERE a.is_discharged IS TRUE
				AND DATE_PART('year',a.discharge_date) = '{$y2}'
				GROUP BY a.regpid,a.ifirm_id,a.discharge_date,
				e.class_name,COALESCE(e.hcid,0),
				f.ifirm_name,f.ftid
				ORDER BY a.discharge_date ASC";

			// echo "<pre>$sql</pre>";
			$ifirm_id_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
			$ifirm_id_inhealth = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_inhealth'");
			$rs = $base->dbQuery($sql);
			while (!$rs->EOF) {
				if($type_report == 'daily'){}
				elseif($type_report == 'monthly'){
					if($rs->fields['ifirm_id']){
						if($rs->fields['ifirm_id'] == $ifirm_id_bpjs) $data_temp['BPJS'][date('m',strtotime($rs->fields['discharge_date']))][$rs->fields['hcid']]++;
						elseif($rs->fields['ifirm_id'] == $ifirm_id_inhealth) $data_temp['INHEALTH'][date('m',strtotime($rs->fields['discharge_date']))][$rs->fields['hcid']]++;
						elseif($rs->fields['ftid'] == 1) $data_temp['ASURANSI'][date('m',strtotime($rs->fields['discharge_date']))][$rs->fields['hcid']]++;
						elseif($rs->fields['ftid'] == 2) $data_temp['PERUSAHAAN'][date('m',strtotime($rs->fields['discharge_date']))][$rs->fields['hcid']]++;
					}else{
						$data_temp['PRIBADI'][date('m',strtotime($rs->fields['discharge_date']))][$rs->fields['hcid']]++;
					}
				}
				elseif($type_report == 'weekly'){}
				$rs->moveNext();
			}
			
			$td = '';
			// echo '<pre>'.var_export($data_temp,true).'</pre>';
			for($x=1;$x<=12;$x++){
				$td_pribadi = $td_asuransi = $td_perusahaan = $td_inhealth = $td_bpjs = '';
				$tot_pribadi = $tot_asuransi = $tot_perusahaan = $tot_inhealth = $tot_bpjs = 0;
				// $tot_td[$x] = 0;
				$rs_hcid->moveFirst();
				if($m2 != -1){
						if($m2 == $x){
							$td .= '<tr class="id_tr_'.$x.'"><td colspan="'.($no+2).'"></td></tr>';
							$td .= '<tr class="id_tr_'.$x.'"><td colspan="2" style="background-color:yellow;"><b>'.date('M',strtotime('01-'.$x.'-'.$y2)).' - '.$y2.'</b></td></tr>';
						}
				}else{
					$td .= '<tr class="id_tr_'.$x.'"><td colspan="'.($no+2).'"></td></tr>';
					$td .= '<tr class="id_tr_'.$x.'"><td colspan="2" style="background-color:yellow;"><b>'.date('M',strtotime('01-'.$x.'-'.$y2)).' - '.$y2.'</b></td></tr>';
				}
					
				while (!$rs_hcid->EOF) {
					$jum_pribadi 	= floatval($data_temp['PRIBADI'][(str_pad($x,2,"0",STR_PAD_LEFT))][$rs_hcid->fields['hcid']]);
					$jum_asuransi 	= floatval($data_temp['ASURANSI'][(str_pad($x,2,"0",STR_PAD_LEFT))][$rs_hcid->fields['hcid']]);
					$jum_perusahaan = floatval($data_temp['PERUSAHAAN'][(str_pad($x,2,"0",STR_PAD_LEFT))][$rs_hcid->fields['hcid']]);
					$jum_inhealth 	= floatval($data_temp['INHEALTH'][(str_pad($x,2,"0",STR_PAD_LEFT))][$rs_hcid->fields['hcid']]);
					$jum_bpjs 		= floatval($data_temp['BPJS'][(str_pad($x,2,"0",STR_PAD_LEFT))][$rs_hcid->fields['hcid']]);

					if($m2 != -1){
						if($m2 == $x){
							$td_pribadi 	.= '<td style="text-align:center;">'.$jum_pribadi.'</td>';
							$td_asuransi 	.= '<td style="text-align:center;">'.$jum_asuransi.'</td>';
							$td_perusahaan 	.= '<td style="text-align:center;">'.$jum_perusahaan.'</td>';
							$td_inhealth 	.= '<td style="text-align:center;">'.$jum_inhealth.'</td>';
							$td_bpjs 		.= '<td style="text-align:center;">'.$jum_bpjs.'</td>';
						}
					}else{
						$td_pribadi 	.= '<td style="text-align:center;">'.$jum_pribadi.'</td>';
						$td_asuransi 	.= '<td style="text-align:center;">'.$jum_asuransi.'</td>';
						$td_perusahaan 	.= '<td style="text-align:center;">'.$jum_perusahaan.'</td>';
						$td_inhealth 	.= '<td style="text-align:center;">'.$jum_inhealth.'</td>';
						$td_bpjs 		.= '<td style="text-align:center;">'.$jum_bpjs.'</td>';
					}
						

					$tot_pribadi	+= $jum_pribadi;
					$tot_asuransi	+= $jum_asuransi;
					$tot_perusahaan	+= $jum_perusahaan;
					$tot_inhealth	+= $jum_inhealth;
					$tot_bpjs		+= $jum_bpjs;

					$tot_td[$x][$rs_hcid->fields['hcid']]		+= $jum_pribadi;
					$tot_td[$x][$rs_hcid->fields['hcid']]		+= $jum_asuransi;
					$tot_td[$x][$rs_hcid->fields['hcid']]		+= $jum_perusahaan;
					$tot_td[$x][$rs_hcid->fields['hcid']]		+= $jum_inhealth;
					$tot_td[$x][$rs_hcid->fields['hcid']]		+= $jum_bpjs;

					//B:Buat Paling Bawah
					$total_all['PRIBADI'][$rs_hcid->fields['hcid']]		+= $jum_pribadi;
					$total_all['ASURANSI'][$rs_hcid->fields['hcid']]		+= $jum_asuransi;
					$total_all['PERUSAHAAN'][$rs_hcid->fields['hcid']]		+= $jum_perusahaan;
					$total_all['INHEALTH'][$rs_hcid->fields['hcid']]		+= $jum_inhealth;
					$total_all['BPJS'][$rs_hcid->fields['hcid']]		+= $jum_bpjs;
					//E:Buat Paling Bawah

					$rs_hcid->moveNext();
				}

				if($m2 != -1){
						if($m2 == $x){
							$td .= '<tr class="id_tr_'.$x.'"><td></td><td>PRIBADI</td>'.$td_pribadi.'<td style="text-align:center;"><b>'.$tot_pribadi.'</b></td></tr>';
							$td .= '<tr class="id_tr_'.$x.'"><td></td><td>ASURANSI</td>'.$td_asuransi.'<td style="text-align:center;"><b>'.$tot_asuransi.'</b></td></tr>';
							$td .= '<tr class="id_tr_'.$x.'"><td></td><td>PERUSAHAAN</td>'.$td_perusahaan.'<td style="text-align:center;"><b>'.$tot_perusahaan.'</b></td></tr>';
							$td .= '<tr class="id_tr_'.$x.'"><td></td><td>INHEALTH</td>'.$td_inhealth.'<td style="text-align:center;"><b>'.$tot_inhealth.'</b></td></tr>';
							$td .= '<tr class="id_tr_'.$x.'"><td></td><td>BPJS</td>'.$td_bpjs.'<td style="text-align:center;"><b>'.$tot_bpjs.'</b></td></tr>';
							$td .= '<tr class="id_tr_'.$x.'"><td colspan="2"><b>SUBTOTAL</b></td>';

							$rs_hcid->moveFirst();
							$totot = 0;
							while (!$rs_hcid->EOF) {

								$td .= '<td style="text-align:center;"><b>'.$tot_td[$x][$rs_hcid->fields['hcid']].'</b></td>';
								$totot += $tot_td[$x][$rs_hcid->fields['hcid']];
								$rs_hcid->moveNext();
							}
							$td .= '<td style="text-align:center;"><b>'.$totot.'</b></td></tr>';
						}
				}else{
					$td .= '<tr class="id_tr_'.$x.'"><td></td><td>PRIBADI</td>'.$td_pribadi.'<td style="text-align:center;"><b>'.$tot_pribadi.'</b></td></tr>';
					$td .= '<tr class="id_tr_'.$x.'"><td></td><td>ASURANSI</td>'.$td_asuransi.'<td style="text-align:center;"><b>'.$tot_asuransi.'</b></td></tr>';
					$td .= '<tr class="id_tr_'.$x.'"><td></td><td>PERUSAHAAN</td>'.$td_perusahaan.'<td style="text-align:center;"><b>'.$tot_perusahaan.'</b></td></tr>';
					$td .= '<tr class="id_tr_'.$x.'"><td></td><td>INHEALTH</td>'.$td_inhealth.'<td style="text-align:center;"><b>'.$tot_inhealth.'</b></td></tr>';
					$td .= '<tr class="id_tr_'.$x.'"><td></td><td>BPJS</td>'.$td_bpjs.'<td style="text-align:center;"><b>'.$tot_bpjs.'</b></td></tr>';
					$td .= '<tr class="id_tr_'.$x.'"><td colspan="2"><b>SUBTOTAL</b></td>';

					$rs_hcid->moveFirst();
					$totot = 0;
					while (!$rs_hcid->EOF) {

						$td .= '<td style="text-align:center;"><b>'.$tot_td[$x][$rs_hcid->fields['hcid']].'</b></td>';
						$totot += $tot_td[$x][$rs_hcid->fields['hcid']];
						$rs_hcid->moveNext();
					}
					$td .= '<td style="text-align:center;"><b>'.$totot.'</b></td></tr>';
				}

					
					
			}

			$td_pribadi = $td_asuransi = $td_perusahaan = $td_inhealth = $td_bpjs = '';
			$tot_pribadi = $tot_asuransi = $tot_perusahaan = $tot_inhealth = $tot_bpjs = 0;
			$td .= '<tr><td colspan="'.($no+2).'"></td></tr>';
			$td .= '<tr><td colspan="2"><b>YTD Desember '.$y2.'</b></td></tr>';
			$rs_hcid->moveFirst();
			while (!$rs_hcid->EOF) {

				$td_pribadi 	.= '<td style="text-align:center;"><b>'.$total_all['PRIBADI'][$rs_hcid->fields['hcid']].'</b></td>';
				$td_asuransi 	.= '<td style="text-align:center;"><b>'.$total_all['ASURANSI'][$rs_hcid->fields['hcid']].'</b></td>';
				$td_perusahaan 	.= '<td style="text-align:center;"><b>'.$total_all['PERUSAHAAN'][$rs_hcid->fields['hcid']].'</b></td>';
				$td_inhealth 	.= '<td style="text-align:center;"><b>'.$total_all['INHEALTH'][$rs_hcid->fields['hcid']].'</b></td>';
				$td_bpjs 		.= '<td style="text-align:center;"><b>'.$total_all['BPJS'][$rs_hcid->fields['hcid']].'</b></td>';

				$td_pribadi_variance 		.= '<td style="text-align:center;"><b>'.($total_all['PRIBADI'][$rs_hcid->fields['hcid']]/100).'</b></td>';
				$td_asuransi_variance 		.= '<td style="text-align:center;"><b>'.($total_all['ASURANSI'][$rs_hcid->fields['hcid']]/100).'</b></td>';
				$td_perusahaan_variance 	.= '<td style="text-align:center;"><b>'.($total_all['PERUSAHAAN'][$rs_hcid->fields['hcid']]/100).'</b></td>';
				$td_inhealth_variance 		.= '<td style="text-align:center;"><b>'.($total_all['INHEALTH'][$rs_hcid->fields['hcid']]/100).'</b></td>';
				$td_bpjs_variance 			.= '<td style="text-align:center;"><b>'.($total_all['BPJS'][$rs_hcid->fields['hcid']]/100).'</b></td>';

				$tot_pribadi	+= $total_all['PRIBADI'][$rs_hcid->fields['hcid']];
				$tot_asuransi	+= $total_all['ASURANSI'][$rs_hcid->fields['hcid']];
				$tot_perusahaan	+= $total_all['PERUSAHAAN'][$rs_hcid->fields['hcid']];
				$tot_inhealth	+= $total_all['INHEALTH'][$rs_hcid->fields['hcid']];
				$tot_bpjs		+= $total_all['BPJS'][$rs_hcid->fields['hcid']];

				$tot_all[$rs_hcid->fields['hcid']] += ($total_all['PRIBADI'][$rs_hcid->fields['hcid']])+($total_all['ASURANSI'][$rs_hcid->fields['hcid']])+($total_all['PERUSAHAAN'][$rs_hcid->fields['hcid']])+($total_all['INHEALTH'][$rs_hcid->fields['hcid']])+($total_all['BPJS'][$rs_hcid->fields['hcid']]);

				$rs_hcid->moveNext();
			}

			$td .= '<tr><td></td><td>PRIBADI</td>'.$td_pribadi.'<td style="text-align:center;"><b>'.$tot_pribadi.'</b></td></tr>';
			$td .= '<tr><td></td><td>ASURANSI</td>'.$td_asuransi.'<td style="text-align:center;"><b>'.$tot_asuransi.'</b></td></tr>';
			$td .= '<tr><td></td><td>PERUSAHAAN</td>'.$td_perusahaan.'<td style="text-align:center;"><b>'.$tot_perusahaan.'</b></td></tr>';
			$td .= '<tr><td></td><td>INHEALTH</td>'.$td_inhealth.'<td style="text-align:center;"><b>'.$tot_inhealth.'</b></td></tr>';
			$td .= '<tr><td></td><td>BPJS</td>'.$td_bpjs.'<td style="text-align:center;"><b>'.$tot_bpjs.'</b></td></tr>';
			$td .= '<tr><td colspan="2"><b>TOTAL YTD Desember '.$y2.'</b></td>';

			$tot_all_all = $tot_pribadi+$tot_asuransi+$tot_perusahaan+$tot_inhealth+$tot_bpjs;

			$rs_hcid->moveFirst();
			while (!$rs_hcid->EOF) {
				$td .= '<td style="text-align:center;"><b>'.$tot_all[$rs_hcid->fields['hcid']].'</b></td>';
				$td_variance .= '<td style="text-align:center;"><b>'.($tot_all[$rs_hcid->fields['hcid']]/100).'</b></td>';
				$rs_hcid->moveNext();
			}

			$td .= '<td style="text-align:center;"><b>'.$tot_all_all.'</b></td>';
			$td_variance .= '<td style="text-align:center;"><b>'.($tot_all_all/100).'</b></td>';

			$td .= '<tr><td colspan="'.($no+2).'"></td></tr>';
			$td .= '<tr><td colspan="2"><b>VARIANCE (%)</b></td></tr>';			

			$td .= '<tr><td></td><td>PRIBADI</td>'.$td_pribadi_variance.'<td style="text-align:center;"><b>'.($tot_pribadi/100).'</b></td></tr>';
			$td .= '<tr><td></td><td>ASURANSI</td>'.$td_asuransi_variance.'<td style="text-align:center;"><b>'.($tot_asuransi/100).'</b></td></tr>';
			$td .= '<tr><td></td><td>PERUSAHAAN</td>'.$td_perusahaan_variance.'<td style="text-align:center;"><b>'.($tot_perusahaan/100).'</b></td></tr>';
			$td .= '<tr><td></td><td>INHEALTH</td>'.$td_inhealth_variance.'<td style="text-align:center;"><b>'.($tot_inhealth/100).'</b></td></tr>';
			$td .= '<tr><td></td><td>BPJS</td>'.$td_bpjs_variance.'<td style="text-align:center;"><b>'.($tot_bpjs/100).'</b></td></tr>';
			$td .= '<tr><td colspan="2"><b>TOTAL VARIANCE (%)</b></td>'.$td_variance;

			$tpl->assign('TD',$td);
			$tpl->assign('MM',$m2);
			
		} 

		$tpl->assign(array(
			'TD_TOTAL'			=> $td_total,
			'Periode'							=> $base->getlang('Periode'),
			'FIRM'								=> $base->getlang('Penjamin'),
			'Tampil'							=> $base->getlang('Tampil'),
			'Sederhana'							=> $base->getlang('Sederhana'),
			'Sedang'							=> $base->getlang('Sedang'),
			'RAJAL'								=> $base->getlang('Rawat Jalan'),
			'RANAP'								=> $base->getlang('Rawat Inap'),
			'Total'								=> $base->getlang('Total'),
			'Total_uang'						=> $base->getlang('Total Uang'),
			'Tutup'								=> $base->getlang('Tutup'),
			's/d'								=> $base->getlang('s/d'),
			'Canggih'							=> $base->getlang('Canggih'),
			'total_sederhana'					=> $base->getlang(''),
			'total_sedang'						=> $base->getlang(''),
			'total_canggih'						=> $base->getlang(''),
			'Jumlah'							=> $base->getlang('Jumlah'),
			'Jumlah_all'						=> $base->getlang('Total Semua'),
			'Tes'								=> $base->getlang('Tes'),
			'total_rj'							=> $total_rj,
			'total_ri'							=> $total_ri,
			'total_all'							=> $total,
			'total_all_uang'					=> $exc == 't' ? $total_all_uang : $this->format_money($base, $total_all_uang),
			'totall_rj'							=> $totall_rj,
			'totall_ri'							=> $totall_ri,
			'totall_all'						=> $totall,
			'totall_all_uang'					=> $exc == 't' ? $totall_all_uang : $this->format_money($base, $totall_all_uang),
			'TD_TOTAL'							=> $td_total,
			'TD_TOTAL_ALL'							=> $td_total_all,
		));

		$this->tpl = $tpl;
	}/*}}}*/

}
?>
