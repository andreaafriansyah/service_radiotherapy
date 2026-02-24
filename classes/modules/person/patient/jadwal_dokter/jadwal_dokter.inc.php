<?php
/**
 * @author Jaya <jaya_wm@jtk.polban.ac.id>
 * TODO:
 * - Pop Up Jadwal Kunjungan Dokter
*/

loadClass("calendar_jl");
class jadwal_dokter extends patient
{
	var $tpl = "";
	var $modname = "Jadwal Dokter";
	var $from = "";

	function sub_lihat_jadwal_dokter($base)/*{{{*/
	{
	
		/* --------- dadan < developer7@gmail.com > --------- */			
		if($this->get_var('from')=='janji')
		{			
			return $this->sub_lihat_jadwal_dokter_new($base);
		}
		/*
		elseif($this->get_var('is_perj')=='t')
		{
			return $this->sub_lihat_jadwal_dokter_perj($base);
		}
		*/
		else
		{
			return $this->sub_lihat_jadwal_dokter_poly($base);
		}
		/* -------------------------------------------------- */
		
	}/*}}}*/

  	function sub_cek_slot($base)/*{{{*/
  	{
		$site_sid = $this->get_var('site_sid', null, 'int');
		$site_initial = $this->get_var('site_initial', null, 'txt');

		$initial_site = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'inisial_site'");

		$is_get_from_console = true;
		if($site_initial == '' || $initial_site == $site_initial){
			$is_get_from_console = false;
		}

		$myurl = str_replace('?mod=perjanjian_baru&cmd=janji_baru', '', $this->get_var('myurl'));
		$arrurl = explode('&', $myurl);

		foreach($arrurl as $k => $myvar)
		{
			$arrvar = explode('=', $myvar);
			$arr[$arrvar[0]] = $arrvar[1];
		}

		$dsid = $arr['dsid'];
		$doctor_id = $arr['doctor_id'];
		$nourut = $arr['nourut'];
		$reg_date = $arr['y'].'-'.$arr['m'].'-'.$arr['d'];

		$data['taken'] = 'f';

		if($is_get_from_console == true){
			LoadClass('modules.konsolidasi');
            $console = new konsolidasi($base);
            $console->Q['sid'] = $site_sid;
            $console->Q['dsid'] = $dsid;
            $console->Q['doc_id'] = $doctor_id;
            $console->Q['no_urut'] = $nourut;
            $console->Q['reg_date'] = $reg_date;
			$getCheckSlot = $console->sub_cekSlot($base);

			$checkSlot = json_decode($getCheckSlot,true);
			$checkSlot = $checkSlot['response']['data'];

			if($checkSlot['is_exist'] == true){
				$data['msg'] = 'Pasien '.$checkSlot['name_real'].' ('.$this->get_medical_record_id($checkSlot['pid']).') sudah melakukan perjanjian';
				$data['taken'] = 't';
			}
		} else {
	
			// s: cek que
			$sql_que = "SELECT a.regseq, d.name_real, d.pid
				FROM regpatient_sequence a                    
					LEFT JOIN perjanjian c ON c.peid = a.peid
					LEFT JOIN person d ON d.pid = c.pid
				WHERE a.doc_id = {$doctor_id} AND a.dsid = {$dsid} 
					AND a.is_perjanjian IN ('f','t') AND DATE(a.reg_date_orig) = DATE('{$reg_date}') 
					AND a.urutan = {$nourut}";
			$rs_que = $base->dbquery($sql_que);
	
			if(!$rs_que->EOF)
			{             
				$data['msg'] = 'Pasien '.$rs_que->fields['nama'].' ('.$this->get_medical_record_id($rs_que->fields['pid']).') sudah melakukan perjanjian';
				$data['taken'] = 't';
			}
			// e: cek que
		}
		
		$myurl = $this->get_var('myurl');
		$myurl = $myurl."&site_initial=".$site_initial."&site_sid=".$site_sid;
		$data['url'] = $myurl;
		header("Content-Type: application/json");
		die(json_encode($data));
	}/*}}}*/

	function sub_lihat_jadwal_dokter_new($base)/*{{{*/
	{	
		#if($this->S['userdata']->pid==1) $base->db->debug = true;	
		$d = new dateparse;
		$kal = new calendar_jl;
		//$kal->deactivateFutureDay();
		$tpl1 = $base->_get_tpl('jadwal_dokter.html');
		$tpl1->defineDynamicBlock('row');
		$tpl1->defineDynamicBlock('row_dok');
		$tpl2 =& $tpl1->defineDynamicBlock('row1');
		$tpl3 =& $tpl2->defineDynamicBlock('row2');
		$tpl1->defineDynamicBlock('row_schedule');
		
		// INITIAL id(s)
		$did = @intval($this->get_var('did'));
		$pid = @intval($this->get_var('pid'));
		$doc_id = @intval($this->get_var('doc_id'));
		$dsid = @intval($this->get_var('dsid'));
		$is_perj = $this->get_var('is_perj');
		$mode = $this->get_var('mode');
		$peid = $this->get_var('peid');
		
		$tpl1->assign(array(
		'MODE' => $mode,
		'PEID' => $this->get_var('peid'),
    'sid' => MYSID,
		));

		# konsol
		# kalo pilih site dai sendiri / kosong seperti biasa ngambil ke site
		$initial_site = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'inisial_site'");

		$site_initial = $this->get_var('site_initial',null,'txt');
		$site_sid = $this->get_var('site_sid',null,'int');
		$site_bid = $this->get_var('site_bid',null,'int');
		$use_konsol  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsol'");

		if($use_konsol == 't'){
			$is_get_from_console = true;
			if($site_initial == '' || $initial_site == $site_initial){
				$is_get_from_console = false;
			}
	
			if($is_get_from_console == true){
				LoadClass('modules.konsolidasi');
				$console = new konsolidasi($base);
				$console->Q['sid'] = $site_sid;
				$console->Q['bid'] = $site_bid;
			}
		}
				
		// INITIAL date n time
		$dates = getdate($tstamp);
		$year=intval($this->get_var('currYear'));
		$month=$this->get_var('currMonth');
		$day=intval($this->get_var('currDay'));
		$numday = @intval($this->get_var('numday'));
		$tstamp = mktime(date('G'),0,0,$month,$day,$year);
		$dates = getdate($tstamp);
		
		$mdate = $year.'-'.$month.'-'.$day;
		$tpl1->assign(array(
				'VTGL'	=> $d->isodate2string($year.'-'.$month.'-'.$day),
			));
		
		if (!$numday) $numday = $dates['wday'];		
		
		# konsol: ambil dari site lain	
		if($is_get_from_console == true){

			// setup required parameter
			$console->Q['doctor_id'] = $doc_id;
			$console->Q['weekday'] = $numday;

			// get jadwal dokter
			$get_jadwal = $console->sub_masterdataListDoctorSchedule($base);
			$get_jadwal = json_decode($get_jadwal,true);
			$jadwals = $get_jadwal['response']['data'];

			// untuk filter nama dokter
			if($keyword != ''){
				$jadwals = array_filter($jadwals, function($data) use ($keyword){
					return stripos($data['doc_name'],$keyword) !== false;
				});
			}

			if(count($jadwals) != 0){
				foreach($jadwals as $jadwal){
					$tpl1->assignDynamic('row_dok',array(
						'VRES_DOK' => $jadwal['doc_name'],
						'VDEPTNAME' => $jadwal['name_formal'],
						'VWHOUR' => $jadwal['jam_praktek'],
						'VDSID' => $jadwal['dsid'],
						'VDOC_ID' => $jadwal['doc_id'],
						'VDID' => $jadwal['poly_id'],
						'IS_PERJ' => $is_perj,
					));
					$tpl1->parseConcatDynamic('row_dok');
				}
			}
			else{
				$tpl1->assign('row_dok' , '<tr align="center"><td colspan="2">Tidak ada jadwal dokter</td></tr>');
			}
		} else {
			// DOCTOR Selection ---------
			$keyword = strtolower($this->get_var('keyword'));
			$sql = "SELECT 	a.*,c.*, d.name_short
					FROM 	person a, emp b, doctor_schedule c, department d
					WHERE	a.pid=b.pid AND a.pid=c.pid AND c.did=d.did AND b.is_discharged='f'
							AND c.weekday=".$numday."
							";
			if($did > 0)
				$sql .= " AND d.did=".$did;
			if($keyword!='')
				$sql .= " AND LOWER(a.name_real) LIKE '%%".$keyword."%%'";
			$sql .= " ORDER BY LOWER(a.name_real), c.start_hour";

			//echo $sql."\n\n";
			$rs  = $rss = $base->dbQuery($sql);
			$jum = $rss->recordCount();
			if($jum == 1)
			{
				$doc_id = $rs->fields['pid'];
				$did = $rs->fields['did'];
			}
			if($rs->EOF)
			{
				$tpl1->assign('row_dok' , '<tr align="center"><td colspan="2">'.$base->getLang('Tidak ada jadwal dokter').'</td></tr>');
			}
			while(!$rs->EOF)
			{
				if($dokname != $rs->fields['pid'])
				{
					$warna = ($warna=='#E1F5FF')?'#FFFFFF':'#E1F5FF';
					$dokname = $rs->fields['pid'];
				}
				$shift = ($rs->fields['start_hour']<12) ? 'pagi' : 'sore';
				$rs->fields['start_hour'] = $this->add_zero($rs->fields['start_hour'],2);
				$rs->fields['end_hour'] = $this->add_zero($rs->fields['end_hour'],2);
				$rs->fields['start_minute'] = $this->add_zero($rs->fields['start_minute'],2);
				$rs->fields['end_minute'] = $this->add_zero($rs->fields['end_minute'],2);
				if($rs->fields['is_vip']=='t')
					$vip = " <font style='color:red!important'>[Poli Eksekutif]</font>";
				else
						$vip = "";

				$tpl1->assignDynamic('row_dok',array(
					'VBGCOLOR'	=> $warna,
					'VRES_DOK'	=> $rs->fields['name_real'].$vip,
					'VDEPTNAME'	=> $rs->fields['name_short'],//."(".$shift.")",
					'VWHOUR'	=> $rs->fields['start_hour'].":".$rs->fields['start_minute']." - ".$rs->fields['end_hour'].":".$rs->fields['end_minute']." ",
					'VDSID'		=> $rs->fields['dsid'],
					'VDOC_ID'	=> $rs->fields['pid'],
					'VDID'		=> $rs->fields['did'],
					'IS_PERJ'	=> $is_perj,
				));
				$tpl1->parseConcatDynamic('row_dok');
				$rs->movenext();
			}
		}
		
		$tpl1->assign(array(
			'VKEYWORD' 		=> $keyword,
			'VDISP_DET_DOK'	=> ($doc_id=='')?'none':'',
		));
		
		if($doc_id!='')
		{
// -----------------------------------------------------------------------------------------------------------------------
			$mod  = $this->get_var('mod');
			$this->S['from']='';
			$from = $this->Q['from'];
			if(($from=='janji') || $is_perj=='t')
			{							
				$tam="&nama=".$this->get_var('nama')."&is_perj=".$this->get_var('is_perj')."&alt=".$this->get_var('alt')."&ktr=".$this->get_var('ktr')."&tlp=".$this->get_var('tlp')."&tlp1=".$this->get_var('tlp1')."&sex=".$this->get_var('sex')."&birth_place=".$this->get_var('birth_place')."&byear=".$this->get_var('byear')."&bdate=".$this->get_var('bdate')."&bmonth=".$this->get_var('bmonth')."&ifirm_id=".$this->get_var('ifirm_id')."&nik=".$this->get_var('nik');
				$from.=$tam;				
			}
			//untk tanggal
			$numday = @intval($this->get_var('numday'));
	
			$tstamp = mktime(date('G'),0,0,$month,$day,$year);
			$dates = getdate($tstamp);
			if (!$numday) $numday = $dates['wday'];
			
			$harini= date('l, j M Y',$tstamp);
	
			//===============define untuk calendar
			$link = "doctor_schedule_detail_link";
			$ref = "lihat_jadwal_dokter";
			define('URL_REDIRECT_APPEND',"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&doc_id=$doc_id&did=$did&mode=$mode&site_initial=$site_initial&site_sid=$site_sid&site_bid=$site_bid&".MYSID);
			define('URL_APPEND'			,"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&doc_id=$doc_id&did=$did&mode=$mode&site_initial=$site_initial&site_sid=$site_sid&site_bid=$site_bid&".MYSID);
		
			$strcal = '';
			$jamin  = '';
			if ($from == 'ugd')
			{
				$this->Q['from']="ugd";
				$dari = "patient_admit_ugd&cmd=admit_ugd" ;
			}
			elseif($from  == 'radio')
			{				
				$this->Q['from']="radio";
				$dari = "patient_admit_radiologi&cmd=admit_radiologi" ;
			}
			elseif($from  == 'jalan')
			{				
				$jamin="&ifirm_id=".$this->get_var('ifirm_id')."&firm_member=".$this->get_var('firm_member');	
				$jamin.="&bagian=".$this->get_var('bagian')."&subgroup=".$this->get_var('subgroup');
				$jamin.="&nopeg=".$this->get_var('nopeg')."&nama_pegawai=".$this->get_var('nama_pegawai');
				$jamin.="&hub_pegawai=".$this->get_var('hub_pegawai');
				$jamin.="&pasien_tipe=".$this->get_var('pasien_tipe');
				$this->Q['from']="jalan";
				$dari ="patient_admit&tipe=1".$jamin;
			}
			else
			{								
				$this->Q['from']="janji".$tam;	
				$dari ="perjanjian_baru&cmd=janji_baru&lay=2".$tam;
				//$day.=$tam;
				$strcal =	$kal->mkcalendar($year,$month,$day);				
			}
			
// -----------------------------------------------------------------------------------------------------------------------		

			$dp = new dateparse;
			if($is_get_from_console == true){
				$jadwal = $this->_filterArray($jadwals,function($val, $key) use ($dsid){
					return $val['dsid'] === $dsid;
				})[0];
			} else {
				$sql = "SELECT 	a.name_real,b.* 
						FROM 	person a, doctor_schedule b 
						WHERE 	a.pid=b.pid 
								AND b.pid=".$doc_id." AND b.did=".$did." AND b.weekday=".$numday."
								AND b.dsid=".$dsid;
				//echo $sql;
				$rs  = $base->dbQuery($sql);
			}
			if(($is_get_from_console == false && $rs->EOF) || ($is_get_from_console == true && count($jadwals) == 0))
			{
				$tpl1->assign('row_schedule' , '');
			}
			else
			{
				// s: pola antrian
				// aturan pola antrian yang didahulukan, apakah yg WALKIN atau APPOINTMENT
				if($is_get_from_console == true){
					$console->Q['confname'] = 'queuing_first';
					$the_first_queue_pattern = $console->sub_getConfigsRs($base);
					$the_first_queue_pattern = json_decode($the_first_queue_pattern,true);
					$the_first_queue_pattern = $the_first_queue_pattern['response']['data']['data'];
				} else {
					$the_first_queue_pattern = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='queuing_first'");
				}

  			if($the_first_queue_pattern=='WI') { // WALKIN yang didahulukan
  				// aturan antrian untuk dokter bersangkutan,
      		// setting nya ada di setup dokter
				if($is_get_from_console == true){
					$queuing_rules = $jadwal['queuing_rules'];
					$queuing_rules = explode(':',$queuing_rules); // [0] walkin | [1] appointment

					$sum_queuing_rules = $queuing_rules[0] + $queuing_rules[1];
					$rs_queue_role->fields['walkin'] = $queuing_rules[0];
					$rs_queue_role->fields['appointment'] = $queuing_rules[1];
				} else {
					$sql_queue_role = "SELECT (string_to_array(a.queuing_rules,':'))[1]::INTEGER as walkin, 
									  (string_to_array(a.queuing_rules,':'))[2]::INTEGER as appointment
														FROM person a, doctor_schedule b WHERE a.pid=b.pid AND b.dsid = {$dsid}";
					$rs_queue_role = $base->dbquery($sql_queue_role);
				}
				
				$sum_queuing_rules = $rs_queue_role->fields['walkin'] + $rs_queue_role->fields['appointment'];


      		if($sum_queuing_rules == 0) { 
				if($is_get_from_console == true){
					$console->Q['confname'] = 'queuing_rules';
					$queuing_rules = $console->sub_getConfigsRs($base);
					$queuing_rules = json_decode($queuing_rules,true);
					$queuing_rules = $queuing_rules['response']['data']['data'][0]['data'];

					$queuing_rules = explode(':',$queuing_rules); // [0] walkin | [1] appointment
					$rs_queue_role->fields['walkin'] = $queuing_rules[0];
					$rs_queue_role->fields['appointment'] = $queuing_rules[1];
				} else {
					// JIKA DOKTER BELUM DI SETTING AMBIL DEFAULT KE table configs_rs
					$sql_queue_role = "SELECT (string_to_array(a.data,':'))[1]::INTEGER as walkin, 
										(string_to_array(a.data,':'))[2]::INTEGER as appointment
														FROM configs_rs a WHERE a.confname = 'queuing_rules'";        
					$rs_queue_role = $base->dbquery($sql_queue_role);
				}

				$sum_queuing_rules = $rs_queue_role->fields['walkin'] + $rs_queue_role->fields['appointment'];
				
        		if($sum_queuing_rules == 0) { 
          		// belum tau tindakan apa, untuk sementara sy kosongin dulu
        		}
      		}

				// mencari id mod appoinment berdasarkan rumus mod      		
				$mymodappointment = $rs_queue_role->fields['walkin'];   
				for($idarray=1;$idarray<=$mymodappointment;$idarray++) {
					$myidappointment[] = $idarray;
				}
  			} else { // APPOINTMENT yang didahulukan
  				// aturan antrian untuk dokter bersangkutan,
				// setting nya ada di setup dokter
				if($is_get_from_console == true){
					$queuing_rules = $jadwal['queuing_rules'];
					$queuing_rules = explode(':',$queuing_rules); // [0] walkin | [1] appointment

					$sum_queuing_rules = $queuing_rules[0] + $queuing_rules[1];
					$rs_queue_role->fields['walkin'] = $queuing_rules[1];
					$rs_queue_role->fields['appointment'] = $queuing_rules[0];
				} else {
					$sql_queue_role = "SELECT (string_to_array(a.queuing_rules,':'))[1]::INTEGER as appointment, 
										(string_to_array(a.queuing_rules,':'))[2]::INTEGER as walkin
														FROM person a, doctor_schedule b WHERE a.pid=b.pid AND b.dsid = {$dsid}";
					$rs_queue_role = $base->dbquery($sql_queue_role);
				}

				$sum_queuing_rules = $rs_queue_role->fields['walkin'] + $rs_queue_role->fields['appointment'];

				if($sum_queuing_rules == 0) { 
					// JIKA DOKTER BELUM DI SETTING AMBIL DEFAULT KE table configs_rs
					if($is_get_from_console == true){
						$console->Q['confname'] = 'queuing_rules';
						$queuing_rules = $console->sub_getConfigsRs($base);
						$queuing_rules = json_decode($queuing_rules,true);
						$queuing_rules = $queuing_rules['response']['data']['data'][0]['data'];

						$queuing_rules = explode(':',$queuing_rules); // [0] walkin | [1] appointment
						$rs_queue_role->fields['walkin'] = $queuing_rules[1];
						$rs_queue_role->fields['appointment'] = $queuing_rules[0];
					} else {
						$sql_queue_role = "SELECT (string_to_array(a.data,':'))[1]::INTEGER as appointment, 
											(string_to_array(a.data,':'))[2]::INTEGER as walkin
															FROM configs_rs a WHERE a.confname = 'queuing_rules'";        
						$rs_queue_role = $base->dbquery($sql_queue_role);
					}

					$sum_queuing_rules = $rs_queue_role->fields['walkin'] + $rs_queue_role->fields['appointment'];

					if($sum_queuing_rules == 0) { 
					// belum tau tindakan apa, untuk sementara sy kosongin dulu
					}
				}

				// mencari id mod wi berdasarkan rumus mod
				$myidwi[] = 0;
				$mymodwi = $rs_queue_role->fields['appointment'] + 1;   
				for($idarray=$mymodwi;$idarray<$sum_queuing_rules;$idarray++) {
					$myidwi[] = $idarray;
				}
  			}
  			// e: pola antrian  	

				if($is_get_from_console == true){
					$per_duration = $jadwal['spare_time'];
					$shour = $jadwal['start_hour'];
					$ehour = $jadwal['end_hour'];
					$sminu = $jadwal['start_minute'];
					$eminu = $jadwal['end_minute'];
				} else {
					$per_duration = $rs->fields['spare_time'];
					$shour = $rs->fields['start_hour'];
					$ehour = $rs->fields['end_hour'];
					$sminu = $rs->fields['start_minute'];
					$eminu = $rs->fields['end_minute'];
				}
				
				$start_time = mktime($shour,$sminu,0,$month,$day,$year);
				$finish_time = mktime($ehour,$eminu,0,$month,$day,$year);
				if($ehour < 23){
					$ehours = $ehour+2;
				}else{
					$ehours = $ehour;
				}
				$end_day = mktime($ehours,$eminu,0,$month,$day,$year); // kalau di 24:00 atau 00:00 nanti loopingnya sampai hari esok, makanya manual dibatas ampe 23:50
				
				if($per_duration == '' || $per_duration < 1) $per_duration = 10;
				
				$minute = $sminu;
				$add_minute = 0;
				$next_time = 0;
				$no = 1;
				$next_time = mktime($shour,$minute+$add_minute,0,$month,$day,$year);
				$pasiens = $this->check_slot_time_all($base,$next_time,$dsid,$is_get_from_console,$console);
				// myprint_r($pasiens);
				// die('hayu');
				while(true)
				{										
					//$next_time = mktime($shour,$minute+$add_minute,0,$month,$day,$year);
					//$until_time = mktime($shour,$minute+$add_minute+$per_duration,0-1,$month,$day,$year);
					
					// hitung waktu mulai slot
					$next_time = mktime($shour, $minute + $add_minute,0,$month,$day,$year);

					// hitung waktu selesai slot
					$slot_end = mktime($shour,$minute + $add_minute + $per_duration, 0, $month,$day, $year);

					// STOP jika slot melewati jam praktik
					if ($slot_end > $finish_time) {
						break;
					}
					$timeToAssign = getdate($next_time);
					$jamToPrint = date('H:i',$next_time);
					$startToPrint = date('H:i',$start_time);
					$finishToPrint = date('H:i',$finish_time);
					
					$add_minute += $per_duration;
					$pasien = $pasiens[$no];//$this->check_slot_time_boo($base,$doc_id,$did,$next_time,$until_time,$rs->fields['dsid'],$no);

					if(!isset($pasiens[$no])){
						$nd = getdate();
						$now = mktime($nd['hours'],$nd['minutes'],$nd['seconds'],$nd['mon'],$nd['mday'],$nd['year']);
						if($next_time < $now) // waktunya sudah lewat
						{				
							$pasien['func'] = '';
							$pasien['color'] = '#E4E4E4';
						}
						else
						{			
							$pasien['func'] = '<input type="button" value="'.$base->getLang('Pilih waktu ini').'" class="btn btn-small btn-default" onclick="{CLICK}">';
						}
					}
					
					/*$sqc = "select a.duid from doctor_unschedule a,all_doctor_schedule b
                            where a.pid='".$rs->fields['pid']."' and b.dsid='".$rs->fields['dsid']."' and (select EXTRACT(month from mulai))='$month'
                                  and '$day' BETWEEN (select EXTRACT(day from mulai)) and (select EXTRACT(day from akhir))
                                  and (select EXTRACT(year from mulai))='$year'
                                  and (b.start_hour BETWEEN (select EXTRACT(hour from mulai)) 
								  and (select EXTRACT(hour from akhir)) or b.end_hour BETWEEN (select EXTRACT(hour from mulai)) 
								  and (select EXTRACT(hour from akhir)))";									 
					$rc = $base->dbQuery($sqc);
					
					if(!$rc->EOF)
					{
					   $vun = 't';						 
					} else {
					   $vun = 'f';					 
					}
										
					$sqm = "
							select CASE WHEN (count(a.regpid) > b.maks_pasien_perjanjian) THEN
									 't'
									 ELSE
									 'f'
									 END as kondisi
							from regpatient a
								 LEFT JOIN doctor_schedule b ON (a.dsid=b.dsid)
							where date(a.reg_date)='".$mdate."'
								  and a.dsid=".$rs->fields['dsid']." and a.doctor_id=".$rs->fields['pid']." 
							group by b.maks_pasien_kunjungan, b.maks_pasien_perjanjian
							";
					$max_kunjungan = $base->dbGetOne($sqm);*/
					/*
					if(date('Y-m-d',$tstamp) <= date('Y-m-d')) {
						die('<script language="javascript">alert(\'Jadwal Perjanjian Tidak Boleh Untuk Hari Ini\');window.location.replace(\'?mod=lihat_jadwal_dokter&pid='.$pid.'&numday='.$numday.'&currYear='.$year.'&currMonth='.$month.'&currDay='.$day.'&from=janji\');</script>');
					}
					*/
					
					//$click = "if('".$vun."' == 't') {alert(\"".$base->getLang('Jadwal Dokter Tutup')."\");return false;}";
					//$click .= "if('".$max_kunjungan."' == 't') {alert(\"".$base->getLang('Jadwal Dokter Penuh')."\");return false;}";
					//$click = "window.opener.location.replace('?mod=".	$dari."&pid=".$pid."&d=".$day."&m=".$month."&y=".$year."&doctor_id=".$doc_id."&did=".$did."&dsid=".$rs->fields['dsid']."&".MYSID."&h=".$timeToAssign['hours']."&i=".$timeToAssign['minutes']."&mode=".$mode."&peid=".$this->get_var('peid')."&nourut=".$no."&pilih=yes');window.close();";
          $click = "cek_slot('?mod=". $dari."&pid=".$pid."&d=".$day."&m=".$month."&y=".$year."&doctor_id=".$doc_id."&did=".$did."&dsid=".$dsid."&".MYSID."&h=".$timeToAssign['hours']."&i=".$timeToAssign['minutes']."&mode=".$mode."&peid=".$this->get_var('peid')."&jamToPrint=".$jamToPrint."&startToPrint=".$startToPrint."&finishToPrint=".$finishToPrint."&nourut=".$no."&pilih=yes');";
					//$click = "on_pilih(".$dari.",".$pid.",".$day.",".$month.",".$year.",".$doc_id.",".$did.",".$rs->fields['dsid'].",".MYSID.",".$timeToAssign['hours'].",".$timeToAssign['minutes'].");";

					// s: pola antrian
					if($the_first_queue_pattern=='WI') { // WALKIN yang didahulukan
						$modappointment = ($no % $sum_queuing_rules);
						if (in_array($modappointment, $myidappointment))
					  {
					  	//echo $no . ' : ' . $modwi . '<pre>';
					  	$pasien['color'] = '#ffeecc';
					  	$pasien['func'] = 'WALK IN';
					  }
					} else {
						$modwi = ($no % $sum_queuing_rules);
						if (in_array($modwi, $myidwi))
					  {
					  	//echo $no . ' : ' . $modwi . '<pre>';
					  	$pasien['color'] = '#ffeecc';
					  	$pasien['func'] = 'WALK IN';
					  }						
					}
					// e: pola antrian

					$waiting_list = ''; $bgcolor = '';
					if($next_time > $finish_time) {
						$bgcolor = '#FFDAB9';
						$waiting_list = '<span style="color: #f00; float: right;">[Waiting List]</span>';
					}

					$tpl1->assignDynamic('row_schedule',array(
						'BG'			=> $bgcolor,
						'VNO'		=> $no,
						'VJAM'		=> $jamToPrint,
						'VPASIEN'	=> $pasien['name'] . $waiting_list,
						'VFUNC'		=> $pasien['func'],
						'VBGCLOR'	=> $pasien['color'],
						'CLICK'		=> $click,
					));
					$tpl1->parseConcatDynamic('row_schedule');
					$no++;
				}
			}		
			$tgl_prak = date("Y-m-d",mktime(0,0,0,$month,$day,$year));
			$tpl1->assign(array(
				'VNAMA_DOKTER'		=> $rs->fields['name_real'],
				'VTGL_PRAKTEK'		=> $dp->isodate2string($tgl_prak),
				'VJAM_PRAKTEK'		=> $shour." S/d ".$ehour,
				'VLAMA_PER_PASIEN'	=> $per_duration." Menit",
			));			
		}
		else
		{
			$tpl1->assign('row_schedule' , '<tr align="center" bgcolor="#FFFFFF"><td colspan="2">'.$base->getLang('Pilih Dokter yang dituju').'</td></tr>');
		}
		
		$year=intval($this->get_var('currYear'));
		$month= intval($this->get_var('currMonth'));
		$day= intval($this->get_var('currDay'));

		$mod=$this->get_var('mod');
		$this->S['from']='';
		$from = $this->Q['from'];
		if(($from=='janji') || ($is_perj=='t'))
    	{			
			$tam="&nama=".$this->get_var('nama')."&alt=".$this->get_var('alt')."&ktr=".$this->get_var('ktr')."&tlp=".$this->get_var('tlp')."&tlp1=".$this->get_var('tlp1')."&sex=".$this->get_var('sex')."&birth_place=".$this->get_var('birth_place')."&byear=".$this->get_var('byear')."&bdate=".$this->get_var('bdate')."&bmonth=".$this->get_var('bmonth')."&ifirm_id=".$this->get_var('ifirm_id')."&nik=".$this->get_var('nik');
			$from.=$tam;
		}
		//untk tanggal
		$numday = @intval($this->get_var('numday'));

		$tstamp = mktime(date('G'),0,0,$month,$day,$year);
		$dates = getdate($tstamp);
		if (!$numday) $numday = $dates['wday'];
		
		$harini= date('l, j M Y',$tstamp);

		//===============define untuk calendar
		$link = "doctor_schedule_detail_link";
		$ref = "lihat_jadwal_dokter";
			define('URL_REDIRECT_APPEND',"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&doc_id=$doc_id&did=$did&mode=$mode&peid=$peid&site_initial=$site_initial&site_sid=$site_sid&site_bid=$site_bid&".MYSID);
			define('URL_APPEND'			,"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&doc_id=$doc_id&did=$did&mode=$mode&peid=$peid&site_initial=$site_initial&site_sid=$site_sid&site_bid=$site_bid&".MYSID);
	
		$strcal = '';
    $jamin  = '';
		if ($from == 'ugd')
    {
				$this->Q['from']="ugd";
				$dari = "patient_admit_ugd&cmd=admit_ugd" ;
		}
    else	if($from  == 'radio')
    {
				$this->Q['from']="radio";
				$dari = "patient_admit_radiologi&cmd=admit_radiologi" ;
		}
    else	if($from  == 'jalan')
    {
      $jamin="&ifirm_id=".$this->get_var('ifirm_id')."&firm_member=".$this->get_var('firm_member');	
      $jamin.="&bagian=".$this->get_var('bagian')."&subgroup=".$this->get_var('subgroup');
      $jamin.="&nopeg=".$this->get_var('nopeg')."&nama_pegawai=".$this->get_var('nama_pegawai');
      $jamin.="&hub_pegawai=".$this->get_var('hub_pegawai');
      $jamin.="&pasien_tipe=".$this->get_var('pasien_tipe');
      $this->Q['from']="jalan";
      $dari ="patient_admit&tipe=1".$jamin;
		}
    else
    {
			//$kal->activateFutureDay();
				//janji
				
				$this->Q['from']="janji".$tam;	
				$dari ="perjanjian_baru&cmd=janji_baru&lay=2".$tam;				
				//$day.=$tam;
				$strcal =	$kal->mkcalendar($year,$month,$day);
		//die($dari);
		}

		# konsol: ambil dari site lain
		if($is_get_from_console){
            $get_dept = $console->sub_masterdataListDepartment($base);
			$get_dept = json_decode($get_dept,true);
			$combo_dept = $this->_getMenuFromArray('did',$get_dept['response']['data'],['did','name_short'],$did,true,'','class="textbox"');
		} else {
			//info department
			$sql = "SELECT name_formal,did FROM department where dept_type='0' ORDER BY name_formal desc"; //kecuali adm(17),rawat inap(5),lab(15)
			$rs = $base->dbquery($sql);
			$combo_dept = $rs->getmenu2('did',$did,true,false,0,'class="textbox"');
			//assign department
			//$tpl->assign(');
		}
		
		$tpl1->assign(array(
					'VDEPT'			=> $combo_dept,
					'TUTUP'			=>	$base->getLang('Tutup'),
					'PILIH'			=> $base->getLang('Pilih Departemen'),
					'VHARI_VTGL'	=>	$harini,
					'BUTTON'=>"<input name=\"Button\" type=\"button\" class=\"btn btn-default\" value=\"".$base->getLang('TUTUP')."\" onClick=\"window.close();\">",
					'LIHAT'			=>	$base->getLang('Lihat'),
//					'KALENDER'	=>	$kal->mkcalendar($year,$month,$day),
					'KALENDER'	=>	$strcal,
					'VNUMDAY'		=>	$numday,
					'YEAR'			=>	$year,
					'VFROM'			=>	$this->get_var('from'),
					'FROM'			=>	$dari,
					'MONTH'			=>	$month,
					'DAY'				=>	$day,
					'LINK'			=> $link,
					'DID'				=>	$did,
					'PID'				=>	$pid,
					'IS_PERJ'			=>	$is_perj,
					'VMOD'			=> $ref,
					'Jadwal_Dokter_Harian'=>$base->getLang('Jadwal Dokter Harian'),
					'Pilih_Tanggal'		=>$base->getLang('Pilih Tanggal'),
					'Departemen'		=>$base->getLang('Departemen'),
					'Daftar_Dokter'		=>$base->getLang('daftar dokter'),
					'Nama_Dokter'		=>$base->getLang('Nama Dokter'),
					'Tgl_Praktek'		=>$base->getLang('Tgl Praktek'),
					'Jam_Praktek'		=>$base->getLang('Jam Praktek'),
					'Lama_Periksa/Pasien'=>$base->getLang('Lama Periksa/Pasien'),
					'No.Urut'			=>$base->getLang('No Urut'),
					'Waktu'				=>$base->getLang('Jam'),
					'Nama_Pasien'		=>$base->getLang('Nama Pasien'),
					'Aksi'				=>$base->getLang('Aksi'),
					'Cari'				=>$base->getLang('Cari'),
					'Dokter'			=>$abs,
          			'VJAMIN'    => $jamin,
	  				'VSITE_INITIAL' => $site_initial,
	  				'VSITE_SID' => $site_sid,
					'VSITE_BID' => $site_bid,
					'SID'				=>	MYSID
					));
		
	  $jamin="&ifirm_id=".$this->get_var('ifirm_id')."&firm_member=".$this->get_var('firm_member');	
    $jamin.="&bagian=".$this->get_var('bagian')."&subgroup=".$this->get_var('subgroup');
    $jamin.="&nopeg=".$this->get_var('nopeg')."&nama_pegawai=".$this->get_var('nama_pegawai');
    $jamin.="&hub_pegawai=".$this->get_var('hub_pegawai');
		
		$this->tpl = $tpl1;
	}/*}}}*/
	
	function sub_lihat_jadwal_dokter_new_08052018($base)/*{{{*/
	{	
		//if($_SESSION['userdata']->pid==1) $base->db->debug = true;	
		$d = new dateparse;
		$kal = new calendar_jl;
		//$kal->deactivateFutureDay();
		$tpl1 = $base->_get_tpl('jadwal_dokter.html');
		$tpl1->defineDynamicBlock('row');
		$tpl1->defineDynamicBlock('row_dok');
		$tpl2 =& $tpl1->defineDynamicBlock('row1');
		$tpl3 =& $tpl2->defineDynamicBlock('row2');
		$tpl1->defineDynamicBlock('row_schedule');
		
		// INITIAL id(s)
		$did = @intval($this->get_var('did'));
		$pid = @intval($this->get_var('pid'));
		$doc_id = @intval($this->get_var('doc_id'));
		$dsid = @intval($this->get_var('dsid'));
		$is_perj = $this->get_var('is_perj');
		$mode = $this->get_var('mode');
		$peid = $this->get_var('peid');
		
		$tpl1->assign(array(
		'MODE' => $mode,
		'PEID' => $this->get_var('peid'),
		));
				
		// INITIAL date n time
		$dates = getdate($tstamp);
		$year=intval($this->get_var('currYear'));
		$month=$this->get_var('currMonth');
		$day=intval($this->get_var('currDay'));
		$numday = @intval($this->get_var('numday'));
		$tstamp = mktime(date('G'),0,0,$month,$day,$year);
		$dates = getdate($tstamp);
		
		$mdate = $year.'-'.$month.'-'.$day;
		$tpl1->assign(array(
				'VTGL'	=> $d->isodate2string($year.'-'.$month.'-'.$day),
			));
		
		if (!$numday) $numday = $dates['wday'];		
		
		// DOCTOR Selection ---------
		$keyword = strtolower($this->get_var('keyword'));
		/*
		$sql = "SELECT a.*
				FROM   person a, emp b,doctor_dept c,department d, emp f
				WHERE  a.pid=b.pid AND b.empid=c.empid AND c.did=d.did AND a.is_dead='f' AND a.is_doctor='t'
						AND e.pid=a.pid AND e.did=d.did AND e.weekday=".$numday."
						AND f.pid=a.pid AND f.is_discharged='f'
					   ";
		if($keyword!='')
			$sql .= " AND LOWER(a.name_real) LIKE '%%".$keyword."%%'";
		if($did > 0)
			$sql .= " AND d.did=".$did;
		if(empty($keyword) && empty($did))
			$sql .= " AND 1=2";
		*/
		$sql = "SELECT 	a.*,c.*, d.name_short,
					(SELECT COALESCE(aa.dsid_change::TEXT, '0') || ':' || COALESCE(aa.pid_change, '0') AS mychange
					FROM doctor_unschedule aa
					WHERE aa.pid = a.pid
						AND DATE_PART('hour', aa.mulai)::INTEGER <= c.start_hour::INTEGER
						AND DATE_PART('hour', aa.akhir)::INTEGER >= c.start_hour::INTEGER
						AND DATE(NOW()) BETWEEN DATE(aa.mulai) AND DATE(aa.akhir)
					LIMIT 1) AS dsid_change
				FROM 	person a, emp b, doctor_schedule c, department d
				WHERE	a.pid=b.pid AND a.pid=c.pid AND c.did=d.did AND b.is_discharged='f'
						AND c.weekday=".$numday."
						";
		if($did > 0)
			$sql .= " AND d.did=".$did;
		if($keyword!='')
			$sql .= " AND LOWER(a.name_real) LIKE '%%".$keyword."%%'";
		$sql .= " ORDER BY LOWER(a.name_real), c.start_hour";
        //echo "<pre>".$sql."</pre>";
		/*
		if($dsid > 0)
			$sql .= " AND c.dsid=".$dsid;
		*/
		/*
		if($did > 0)
			$sql .= " AND d.did=".$did;
		*/
		/*
		if(empty($keyword))
			$sql .= " AND 1=2";
		*/
		
		//echo $sql."\n\n";
		$rs  = $rss = $base->dbQuery($sql);
		$jum = $rss->recordCount();
		if($jum == 1)
		{
			$doc_id = $rs->fields['pid'];
			$did = $rs->fields['did'];
		}
		if($rs->EOF)
		{
			$tpl1->assign('row_dok' , '<tr align="center"><td colspan="2">'.$base->getLang('Tidak ada jadwal dokter').'</td></tr>');
		}
		while(!$rs->EOF)
		{
			if($dokname != $rs->fields['pid'])
			{
				$warna = ($warna=='#E1F5FF')?'#FFFFFF':'#E1F5FF';
				$dokname = $rs->fields['pid'];
			}

			$mychange = explode(':', $rs->fields['dsid_change']);
			if ($rs->fields['dsid_change'] != '')
				$tutup = '<br><font color="red">Dokter Sedang Cuti ( Pengganti '.$this->_get_doctor_name($base,$mychange[1]).' )</font>';
			else
				$tutup = '';

			$shift = ($rs->fields['start_hour']<12) ? 'pagi' : 'sore';
			$rs->fields['start_hour'] = $this->add_zero($rs->fields['start_hour'],2);
			$rs->fields['end_hour'] = $this->add_zero($rs->fields['end_hour'],2);
			$rs->fields['start_minute'] = $this->add_zero($rs->fields['start_minute'],2);
			$rs->fields['end_minute'] = $this->add_zero($rs->fields['end_minute'],2);

			$from = $this->Q['from'];
			if(($from=='janji') || $is_perj=='t')
			{							
				$tam="&nama=".$this->get_var('nama')."&is_perj=".$this->get_var('is_perj')."&alt=".$this->get_var('alt')."&ktr=".$this->get_var('ktr')."&tlp=".$this->get_var('tlp')."&tlp1=".$this->get_var('tlp1')."&sex=".$this->get_var('sex')."&birth_place=".$this->get_var('birth_place')."&byear=".$this->get_var('byear')."&bdate=".$this->get_var('bdate')."&bmonth=".$this->get_var('bmonth');
				$from.=$tam;				
			}
			$this->Q['from']="janji".$tam;	
			$dari ="perjanjian_baru&cmd=janji_baru&lay=2".$tam;
			$queclick = "window.opener.location.replace('?mod=".	$dari."&pid=".$pid."&d=".$day."&m=".$month."&y=".$year."&doctor_id=".$rs->fields['pid']."&did=".$rs->fields['did']."&dsid=".$rs->fields['dsid']."&".MYSID."&h=".$timeToAssign['hours']."&i=".$timeToAssign['minutes']."&mode=".$mode."&peid=".$this->get_var('peid')."&pilih=yes');window.close();";

			$tpl1->assignDynamic('row_dok',array(
				'VBGCOLOR'	=> $warna,
				'VRES_DOK'	=> $rs->fields['name_real'].$tutup,
				'VDEPTNAME'	=> $rs->fields['name_short'],//."(".$shift.")",
				'VWHOUR'	=> $rs->fields['start_hour'].":".$rs->fields['start_minute']." - ".$rs->fields['end_hour'].":".$rs->fields['end_minute']." ",
				'VDSID'		=> $rs->fields['dsid'],
				'VDOC_ID'	=> $rs->fields['pid'],
				'VDID'		=> $rs->fields['did'],
				'IS_PERJ'	=> $is_perj,
				'QUECLICK'=> $queclick,
			));
			$tpl1->parseConcatDynamic('row_dok');
			$rs->movenext();
		}
		
		$tpl1->assign(array(
			'VKEYWORD' 		=> $keyword,
			'VDISP_DET_DOK'	=> ($doc_id=='')?'none':'',
		));
		
		// jika pake slot time (versi alam)
		if($doc_id!='')
		{
// -----------------------------------------------------------------------------------------------------------------------
			$mod  = $this->get_var('mod');
			$_SESSION['from']='';
			$from = $this->Q['from'];
			if(($from=='janji') || $is_perj=='t')
			{							
				$tam="&nama=".$this->get_var('nama')."&is_perj=".$this->get_var('is_perj')."&alt=".$this->get_var('alt')."&ktr=".$this->get_var('ktr')."&tlp=".$this->get_var('tlp')."&tlp1=".$this->get_var('tlp1')."&sex=".$this->get_var('sex')."&birth_place=".$this->get_var('birth_place')."&byear=".$this->get_var('byear')."&bdate=".$this->get_var('bdate')."&bmonth=".$this->get_var('bmonth');
				$from.=$tam;				
			}
			//untk tanggal
			$numday = @intval($this->get_var('numday'));
	
			$tstamp = mktime(date('G'),0,0,$month,$day,$year);
			$dates = getdate($tstamp);
			if (!$numday) $numday = $dates['wday'];
			
			$harini= date('l, j M Y',$tstamp);
	
			//===============define untuk calendar
			$link = "doctor_schedule_detail_link";
			$ref = "lihat_jadwal_dokter";
			define('URL_REDIRECT_APPEND',"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&doc_id=$doc_id&did=$did&".MYSID);
			define('URL_APPEND'			,"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&doc_id=$doc_id&did=$did&".MYSID);
		
			$strcal = '';
			$jamin  = '';
			if ($from == 'ugd')
			{
				$this->Q['from']="ugd";
				$dari = "patient_admit_ugd&cmd=admit_ugd" ;
			}
			elseif($from  == 'radio')
			{				
				$this->Q['from']="radio";
				$dari = "patient_admit_radiologi&cmd=admit_radiologi" ;
			}
			elseif($from  == 'jalan')
			{				
				$jamin="&ifirm_id=".$this->get_var('ifirm_id')."&firm_member=".$this->get_var('firm_member');	
				$jamin.="&bagian=".$this->get_var('bagian')."&subgroup=".$this->get_var('subgroup');
				$jamin.="&nopeg=".$this->get_var('nopeg')."&nama_pegawai=".$this->get_var('nama_pegawai');
				$jamin.="&hub_pegawai=".$this->get_var('hub_pegawai');
				$jamin.="&pasien_tipe=".$this->get_var('pasien_tipe');
				$this->Q['from']="jalan";
				$dari ="patient_admit&tipe=1".$jamin;
			}
			else
			{								
				$this->Q['from']="janji".$tam;	
				$dari ="perjanjian_baru&cmd=janji_baru&lay=2".$tam;
				//$day.=$tam;
				$strcal =	$kal->mkcalendar($year,$month,$day);				
			}
			
// -----------------------------------------------------------------------------------------------------------------------		
		
			$dp = new dateparse;
			$sql = "SELECT 	a.name_real,b.* 
					FROM 	person a, doctor_schedule b 
					WHERE 	a.pid=b.pid 
							AND b.pid=".$doc_id." AND b.did=".$did." AND b.weekday=".$numday."
							AND b.dsid=".$dsid;
			//echo $sql;
			$rs  = $base->dbQuery($sql);
			if($rs->EOF)
			{
				$tpl1->assign('row_schedule' , '');
			}
			else
			{
				$per_duration = $rs->fields['spare_time'];
				$shour = $rs->fields['start_hour'];
				$ehour = $rs->fields['end_hour'];
				$sminu = $rs->fields['start_minute'];
				$eminu = $rs->fields['end_minute'];
				$start_time = mktime($shour,$sminu,0,$month,$day,$year);
				$finish_time = mktime($ehour,$eminu,0,$month,$day,$year);
				
				if($per_duration == '' || $per_duration < 1) $per_duration = 10;
				
				$minute = $sminu;
				$add_minute = 0;
				$next_time = 0;
				$no = 1;
				while($next_time < $finish_time)
				{										
					$next_time = mktime($shour,$minute+$add_minute,0,$month,$day,$year);
					$until_time = mktime($shour,$minute+$add_minute+$per_duration,0-1,$month,$day,$year);
					$timeToAssign = getdate($next_time);
					$jamToPrint = date('H:i',$next_time);
					
					$add_minute += $per_duration;
					$pasien = $this->check_slot_time_boo($base,$doc_id,$did,$next_time,$until_time,$rs->fields['dsid'],$no);
					
					$sqc = "select a.duid from doctor_unschedule a,all_doctor_schedule b
                            where a.pid='".$rs->fields['pid']."' and b.dsid='".$rs->fields['dsid']."' and (select EXTRACT(month from mulai))='$month'
                                  and '$day' BETWEEN (select EXTRACT(day from mulai)) and (select EXTRACT(day from akhir))
                                  and (select EXTRACT(year from mulai))='$year'
                                  and (b.start_hour BETWEEN (select EXTRACT(hour from mulai)) 
								  and (select EXTRACT(hour from akhir)) or b.end_hour BETWEEN (select EXTRACT(hour from mulai)) 
								  and (select EXTRACT(hour from akhir)))";									 
					$rc = $base->dbQuery($sqc);
					
					if(!$rc->EOF)
					{
					   $vun = 't';						 
					} else {
					   $vun = 'f';					 
					}
										
					$sqm = "
							select CASE WHEN (count(a.regpid) > b.maks_pasien_perjanjian) THEN
									 't'
									 ELSE
									 'f'
									 END as kondisi
							from regpatient a
								 LEFT JOIN doctor_schedule b ON (a.dsid=b.dsid)
							where date(a.reg_date)='".$mdate."'
								  and a.dsid=".$rs->fields['dsid']." and a.doctor_id=".$rs->fields['pid']." 
							group by b.maks_pasien_kunjungan, b.maks_pasien_perjanjian
							";
					$max_kunjungan = $base->dbGetOne($sqm);					
					/*
					if(date('Y-m-d',$tstamp) <= date('Y-m-d')) {
						die('<script language="javascript">alert(\'Jadwal Perjanjian Tidak Boleh Untuk Hari Ini\');window.location.replace(\'?mod=lihat_jadwal_dokter&pid='.$pid.'&numday='.$numday.'&currYear='.$year.'&currMonth='.$month.'&currDay='.$day.'&from=janji\');</script>');
					}
					*/
					
					//$click = "if('".$vun."' == 't') {alert(\"".$base->getLang('Jadwal Dokter Tutup')."\");return false;}";
					//$click .= "if('".$max_kunjungan."' == 't') {alert(\"".$base->getLang('Jadwal Dokter Penuh')."\");return false;}";
					$click = "window.opener.location.replace('?mod=".	$dari."&pid=".$pid."&d=".$day."&m=".$month."&y=".$year."&doctor_id=".$doc_id."&did=".$did."&dsid=".$rs->fields['dsid']."&".MYSID."&h=".$timeToAssign['hours']."&i=".$timeToAssign['minutes']."&mode=".$mode."&nourut=".$no."&peid=".$this->get_var('peid')."&pilih=yes');window.close();";
					//$click = "on_pilih(".$dari.",".$pid.",".$day.",".$month.",".$year.",".$doc_id.",".$did.",".$rs->fields['dsid'].",".MYSID.",".$timeToAssign['hours'].",".$timeToAssign['minutes'].");";
					$tpl1->assignDynamic('row_schedule',array(
						'VNO'		=> $no,
						'VJAM'		=> $jamToPrint,
						'VPASIEN'	=> $pasien['name'],
						'VFUNC'		=> $pasien['func'],
						'VBGCLOR'	=> $pasien['color'],
						'CLICK'		=> $click,
					));
					$tpl1->parseConcatDynamic('row_schedule');
					$no++;
				}
			}		
			$tgl_prak = date("Y-m-d",mktime(0,0,0,$month,$day,$year));
			$tpl1->assign(array(
				'VNAMA_DOKTER'		=> $rs->fields['name_real'],
				'VTGL_PRAKTEK'		=> $dp->isodate2string($tgl_prak),
				'VJAM_PRAKTEK'		=> $shour." S/d ".$ehour,
				'VLAMA_PER_PASIEN'	=> $per_duration." Menit",
			));			
		}
		else
		{
			$tpl1->assign('row_schedule' , '<tr align="center" bgcolor="#FFFFFF"><td colspan="2">'.$base->getLang('Pilih Dokter yang dituju').'</td></tr>');
		}
		
		$year=intval($this->get_var('currYear'));
		$month= intval($this->get_var('currMonth'));
		$day= intval($this->get_var('currDay'));

		$mod=$this->get_var('mod');
		$_SESSION['from']='';
		$from = $this->Q['from'];
		if(($from=='janji') || ($is_perj=='t'))
    	{			
			$tam="&nama=".$this->get_var('nama')."&alt=".$this->get_var('alt')."&ktr=".$this->get_var('ktr')."&tlp=".$this->get_var('tlp')."&tlp1=".$this->get_var('tlp1')."&sex=".$this->get_var('sex')."&birth_place=".$this->get_var('birth_place')."&byear=".$this->get_var('byear')."&bdate=".$this->get_var('bdate')."&bmonth=".$this->get_var('bmonth');
				$from.=$tam;
		}
		//untk tanggal
		$numday = @intval($this->get_var('numday'));

		$tstamp = mktime(date('G'),0,0,$month,$day,$year);
		$dates = getdate($tstamp);
		if (!$numday) $numday = $dates['wday'];
		
		$harini= date('l, j M Y',$tstamp);

		//===============define untuk calendar
		$link = "doctor_schedule_detail_link";
		$ref = "lihat_jadwal_dokter";
			define('URL_REDIRECT_APPEND',"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&doc_id=$doc_id&did=$did&mode=$mode&peid=$peid&".MYSID);
			define('URL_APPEND'			,"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&doc_id=$doc_id&did=$did&mode=$mode&peid=$peid&".MYSID);
	
		$strcal = '';
    $jamin  = '';
		if ($from == 'ugd')
    {
				$this->Q['from']="ugd";
				$dari = "patient_admit_ugd&cmd=admit_ugd" ;
		}
    else	if($from  == 'radio')
    {
				$this->Q['from']="radio";
				$dari = "patient_admit_radiologi&cmd=admit_radiologi" ;
		}
    else	if($from  == 'jalan')
    {
      $jamin="&ifirm_id=".$this->get_var('ifirm_id')."&firm_member=".$this->get_var('firm_member');	
      $jamin.="&bagian=".$this->get_var('bagian')."&subgroup=".$this->get_var('subgroup');
      $jamin.="&nopeg=".$this->get_var('nopeg')."&nama_pegawai=".$this->get_var('nama_pegawai');
      $jamin.="&hub_pegawai=".$this->get_var('hub_pegawai');
      $jamin.="&pasien_tipe=".$this->get_var('pasien_tipe');
      $this->Q['from']="jalan";
      $dari ="patient_admit&tipe=1".$jamin;
		}
    else
    {
			//$kal->activateFutureDay();
				//janji
				
				$this->Q['from']="janji".$tam;	
				$dari ="perjanjian_baru&cmd=janji_baru&lay=2".$tam;				
				//$day.=$tam;
				$strcal =	$kal->mkcalendar($year,$month,$day);
		//die($dari);
		}
		
		//info department
		$sql = "SELECT name_formal,did FROM department where dept_type='0' ORDER BY name_formal desc"; //kecuali adm(17),rawat inap(5),lab(15)
		$rs = $base->dbquery($sql);
		//assign department
		//$tpl->assign(');
		
		$tpl1->assign(array(
					'VDEPT'			=>$rs->getmenu2('did',$did,true,false,0,'class="textbox"'),
					'TUTUP'			=>	$base->getLang('Tutup'),
					'PILIH'			=> $base->getLang('Pilih Departemen'),
					'VHARI_VTGL'	=>	$harini,
					'BUTTON'=>"<input name=\"Button\" type=\"button\" class=\"btn btn-default\" value=\"".$base->getLang('TUTUP')."\" onClick=\"window.close();\">",
					'LIHAT'			=>	$base->getLang('Lihat'),
//					'KALENDER'	=>	$kal->mkcalendar($year,$month,$day),
					'KALENDER'	=>	$strcal,
					'VNUMDAY'		=>	$numday,
					'YEAR'			=>	$year,
					'VFROM'			=>	$this->get_var('from'),
					'FROM'			=>	$dari,
					'MONTH'			=>	$month,
					'DAY'				=>	$day,
					'LINK'			=> $link,
					'DID'				=>	$did,
					'PID'				=>	$pid,
					'IS_PERJ'			=>	$is_perj,
					'VMOD'			=> $ref,
					'Jadwal_Dokter_Harian'=>$base->getLang('Jadwal Dokter Harian'),
					'Pilih_Tanggal'		=>$base->getLang('Pilih Tanggal'),
					'Departemen'		=>$base->getLang('Departemen'),
					'Daftar_Dokter'		=>$base->getLang('daftar dokter'),
					'Nama_Dokter'		=>$base->getLang('Nama Dokter'),
					'Tgl_Praktek'		=>$base->getLang('Tgl Praktek'),
					'Jam_Praktek'		=>$base->getLang('Jam Praktek'),
					'Lama_Periksa/Pasien'=>$base->getLang('Lama Periksa/Pasien'),
					'No.Urut'			=>$base->getLang('No Urut'),
					'Waktu'				=>$base->getLang('Jam'),
					'Nama_Pasien'		=>$base->getLang('Nama Pasien'),
					'Aksi'				=>$base->getLang('Aksi'),
					'Cari'				=>$base->getLang('Cari'),
					'Dokter'			=>$abs,
          'VJAMIN'    => $jamin,
					'SID'				=>	MYSID
					));
		
	  $jamin="&ifirm_id=".$this->get_var('ifirm_id')."&firm_member=".$this->get_var('firm_member');	
    $jamin.="&bagian=".$this->get_var('bagian')."&subgroup=".$this->get_var('subgroup');
    $jamin.="&nopeg=".$this->get_var('nopeg')."&nama_pegawai=".$this->get_var('nama_pegawai');
    $jamin.="&hub_pegawai=".$this->get_var('hub_pegawai');
		
		$this->tpl = $tpl1;
	}/*}}}*/
	
	/* -------------- begin : jangir ------------------ */
	function sub_lihat_jadwal_dokter_perj($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('jadwal_dokter_perj.html');
		$tpl->defineDynamicBlock('row_dok');
		$dp = new dateparse;
		$kal = new calendar_jl;
					
		$pid 		= $this->get_var('pid');
		$did 		= $this->get_var('did');
		$doc_id 	= $this->get_var('doc_id');
		$is_perj 	= $this->get_var('is_perj');
		$numday 	= @intval($this->get_var('numday'));
		$key 		= $this->get_var('keyword');
		$day 		= $this->get_var('currDay', date('d'));
		$month 		= $this->get_var('currMonth', date('m'));
		$year 		= $this->get_var('currYear', date('Y'));
		$tgl_prak = $year.'-'.$month.'-'.$day;
		$tstamp = mktime(date('G'),date('i'),0,$month,$day,$year);
		$dates = getdate($tstamp);		
		if (!$numday) $numday = $dates['wday'];
				
		//info department
		$sqd = "SELECT name_formal,did FROM department where did NOT IN(17,5,15) ORDER BY name_formal desc"; //kecuali adm(17),rawat inap(5),lab(15)
		$rd = $base->dbquery($sqd);
		$vdept = $rd->getMenu2('did', $did, true, false, 0, 'class="textbox"');
		
		$mode 		= $this->get_var('mode');
		$peid 		= $this->get_var('peid');
		define('URL_REDIRECT_APPEND',"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&is_perj=$is_perj&keyword=$key&mode=$mode&peid=$peid&".MYSID);
		define('URL_APPEND'			,"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&is_perj=$is_perj&keyword=$key&mode=$mode&peid=$peid&".MYSID);
					
		$tpl->assign(array(
				'KALENDER'	=>	$kal->mkcalendar($year,$month,$day),
				'VDEPT'		=>	$vdept,
				'VKEYWORD'	=>	$key,
				'IS_PERJ'	=>	$is_perj,
				'VNUMDAY'	=>	$numday,
				'YEAR'		=>	$year,
				'MONTH'		=>	$month,
				'DAY'		=>	$day,
				'PID'		=>	$pid,	
				'VMOD'		=>	'lihat_jadwal_dokter',
				'VTGL'		=>	$dp->isodate2string($tgl_prak),
				'VDISP_DET_DOK'	=>	'none',
				'BUTTON'	=>	'<input name="button" type="button" id="button" value="'.$base->getLang('Tutup').'" class="btn btn-default" onClick="window.close();">',		
			));
			
		// DOCTOR Selection ---------
		$keyword = strtolower($key);
		$sql = "SELECT 	a.*,c.*, d.name_short
				FROM 	person a, emp b, doctor_schedule c, department d
				WHERE	a.pid=b.pid AND a.pid=c.pid AND c.did=d.did AND b.is_discharged='f'
						AND c.weekday=".$numday;
		if($did!='')
			$sql .= " AND d.did=".$did;
		if($keyword!='')
			$sql .= " AND LOWER(a.name_real) LIKE '%%".$keyword."%%'";
		//$sql .= " ORDER BY LOWER(a.name_real), c.start_hour";
		$sql .= " ORDER BY d.did";
		$rs = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row_dok','tidak Ada Jadwal Untuk Tanggal '.$dp->isodate2string($tgl_prak));
		}
		
		$no = 1;
		while(!$rs->EOF)
		{
			$sqc = "select a.* from doctor_unschedule a,all_doctor_schedule b
                    where a.pid='".$rs->fields['pid']."' and b.dsid='".$rs->fields['dsid']."' 
							and (select EXTRACT(month from mulai))='$month'
                            and '$day' BETWEEN (select EXTRACT(day from mulai)) and (select EXTRACT(day from akhir))
                            and (select EXTRACT(year from mulai))='$year'
                            and (b.start_hour BETWEEN (select EXTRACT(hour from mulai)) 
							and (select EXTRACT(hour from akhir)) or b.end_hour BETWEEN (select EXTRACT(hour from mulai)) 
							and (select EXTRACT(hour from akhir)))";												 
			$rc = $base->dbQuery($sqc);
			$overload = 'f';
			if($rc->EOF) {
			//?mod=patient_admit&tipe=1&is_perj=t&d='.$day.'&m='.$month.'&y='.$year.'&did='.$rs->fields['did'].'&dsid='.$rs->fields['dsid'].'&pid='.$pid.'&doctor_id='.$rs->fields['pid'].'&'.MYSID
				$name_real = '<a href="#" onClick="window.opener.location.replace(\'?mod=patient_admit&tipe=1&is_perj=t&d='.$day.'&m='.$month.'&y='.$year.'&h='.$rs->fields['start_hour'].'&i='.$rs->fields['start_minute'].'&did='.$rs->fields['did'].'&dsid='.$rs->fields['dsid'].'&pid='.$pid.'&doctor_id='.$rs->fields['pid'].'&'.MYSID.'\');window.close();">'.$rs->fields['name_real'].'</a>';
			} else {
				$name_real = $rs->fields['name_real'];
			}
			
			$tpl->assignDynamic('row_dok',array(				
				'VBGCOLOR'		=>	($no++%2==1)?'#FFFFFF':'#E1F5FF',
				'VRES_DOK'		=>	$name_real,
				'VDEPTNAME'		=>	$rs->fields['name_short'],
				'VWHOUR'		=>	$rs->fields['start_hour']."<sup>".$rs->fields['start_minute']."</sup> - ".$rs->fields['end_hour']."<sup>".$rs->fields['end_minute']."</sup>",
			));
			
			$tpl->parseConcatDynamic('row_dok');
			$rs->moveNext();
		}
			
		$this->tpl = $tpl;
	}/*}}}*/
	/* --------------- end : jangir ------------------- */

	function sub_phone_call_doctor($base)
	{
		$tpl = $base->_get_tpl('phone_call_doctor.html');
		$tpl->defineDynamicBlock('row_dok');
		$d = new dateparse;
		
		// INITIAL id(s)
		$did = $this->get_var('did');
		$pid = @intval($this->get_var('pid'));
		$doc_id = @intval($this->get_var('doc_id'));
		$is_perj = $this->get_var('is_perj');
		$vpeid = $this->get_var('peid');
		$search = $this->get_var('search');
		$dokter = $this->get_var('dokter');
		
		$phone_call_doc_link = '&numday='.$this->get_var('numday');
		#$phone_call_doc_link .= '&did='.$this->get_var('did');
		$phone_call_doc_link .= '&pasien_tipe='.$this->get_var('pasien_tipe');
		$phone_call_doc_link .= '&ifirm_id='.$this->get_var('ifirm_id');
		$phone_call_doc_link .= '&firm_member='.$this->get_var('firm_member');
		$phone_call_doc_link .= '&bagian='.$this->get_var('bagian');
		$phone_call_doc_link .= '&subgroup='.$this->get_var('subgroup');
		$phone_call_doc_link .= '&nopeg='.$this->get_var('nopeg');
		$phone_call_doc_link .= '&nama_pegawai='.$this->get_var('nama_pegawai');
		$phone_call_doc_link .= '&hub_pegawai='.$this->get_var('hub_pegawai');		
		
		$sql = "SELECT DISTINCT(a.pid) as pid,a.name_real, d.name_short, d.did
				FROM person a
					 INNER JOIN emp b ON (a.pid=b.pid)
					 LEFT JOIN doctor_dept c ON (c.empid=b.empid)
					 LEFT JOIN department d ON (d.did=c.did and d.dept_type='0')
				WHERE a.is_dead='f' AND a.is_doctor='t' and d.did is not null";
		if($search=='') $sql .= " AND c.did='0'";
		else {
			$sql .= ($did!="")?" AND c.did='$did'":"";				
			$sql .= ($dokter!='')?" AND ((lower(a.name_real) like '%%".strtolower($dokter)."%%') or (lower(a.name_nick) like '%%".strtolower($dokter)."%%') or (lower(a.name_family) like '%%".strtolower($dokter)."%%'))":"";
		}
		$sql .= " ORDER BY d.name_short, a.name_real";
		
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF) 
			$tpl->assign(array(
				'row_dok'	=> '',
				'DISP_NOTE'	=> 'none;'
			));
		else {
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row_dok',array(
					'VRES_DOK'	=>	$rs->fields['name_real'],
					'VDEPTNAME'	=>	$rs->fields['name_short'],
					'VMOD'		=>	$this->get_var('mod'),
					
					'TIPE'		=>	$this->get_var('tipe'),
					'DOC_ID'	=>	$rs->fields['pid'],
					'DID'		=>	$this->get_var('did', $rs->fields['did']),
					'IS_PERJ'	=>	$is_perj,
					'PID'		=>	$pid,
					'SID'		=>	MYSID
				));
				
				$tpl->parseConcatDynamic('row_dok');
				$rs->moveNext();
			}
		}
		
		$sql = "select '' as name_short, 0 as did union all select name_short,did from department where dept_type='0' order by name_short";
		$rd = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'phone_call_doc_link'=> $phone_call_doc_link,
			'VMOD'				=>	$this->get_var('mod'),
			'VDEPT'				=>	$rd->getMenu2('did', $did, true, false, 0, ' class="textbox"'),
			'dokter'			=>	$this->get_var('dokter'),
			'DEPT'				=>	$base->getLang('Departemen'),
			'DOK'				=>	$base->getLang('Dokter'),
			'Daftar_Dokter'		=>	$base->getLang('Daftar Dokter'),
			'Departemen'		=>	$base->getLang('Departemen'),
			'CARI'				=>	$base->getLang('Cari'),
			'TUTUP'				=>	$base->getLang('Tutup'),
			'Jadwal_Dokter_Telephone'	=>	$base->getLang('Jadwal Dokter Telepon'),
			'YEAR'				=>	$this->get_var('currYear'),
			'MONTH'				=>	$this->get_var('currMonth'),
			'DAY'				=>	$this->get_var('currDay'),
			'PID'				=>	$pid,
			'IS_PERJ'			=>	$is_perj,
			'VPEID'				=>	$vpeid,
			'TIPE'				=>	$this->get_var('tipe'),
			'Pilihan Tarif'		=>  $base->getLang('Set Tariff'),
			'Catatan On Call'	=>  $base->getLang('On Call Note'),
			'SID'				=>	MYSID
		));
		
		$this->tpl = $tpl;
	}

	function sub_lihat_jadwal_dokter_poly($base)/*{{{*/
	{	
        #if ($_SESSION['userdata']->pid ==1) $base->db->debug = true;
				
		$d = new dateparse;
		$kal = new calendar_jl;
		//$kal->deactivateFutureDay();
		$tpl1 = $base->_get_tpl('jadwal_dokter_poly.html');
		$tpl1->defineDynamicBlock('row');
		$tpl1->defineDynamicBlock('row_dok');
		$tpl2 =& $tpl1->defineDynamicBlock('row1');
		$tpl3 =& $tpl2->defineDynamicBlock('row2');
		$tpl1->defineDynamicBlock('row_schedule');
		
		// INITIAL id(s)
		$did = @intval($this->get_var('did'));
		$pid = @intval($this->get_var('pid'));
		$doc_id = @intval($this->get_var('doc_id'));
		$doc_cad = @intval($this->get_var('doc_cad'));
		$dsid_cad = @intval($this->get_var('dsid_cad'));
		$dsid = @intval($this->get_var('dsid'));
		$is_perj = $this->get_var('is_perj');
		$vpeid = $this->get_var('peid');
		
		// untuk edit dokter rawat jalan
		$edit_doctor_rj = $this->get_var('edit_doctor_rj','f');
		$myregpid = $this->get_var('myregpid');
		
		$tpl1->assign(array(
		'EDITDOCTORRJ'	=> $edit_doctor_rj,
		'MYREGPID'		=> $myregpid,
		));
		
        //add icep 220213, kalo peid nya gak ada berarti dia bukan pasien perjanjian
        if($vpeid==""){
            $is_perj = "f";
        }
		// INITIAL date n time
		$dates = getdate($tstamp);
		$year=$this->get_var('currYear');
		$month=$this->get_var('currMonth');
		$day=$this->get_var('currDay');
		$numday = @intval($this->get_var('numday'));
		$tstamp = mktime(date('G'),date('i'),0,$month,$day,$year);
		$dates = getdate($tstamp);
		
		$d = @intval($this->get_var('d',date('j')));
		$m = @intval($this->get_var('m',date('m')));
		$y = @intval($this->get_var('y',date('Y')));
		$mdate = $y.'-'.$m.'-'.$d;
		
		if (!$numday) $numday = $dates['wday'];		
				
		$phone_call_link = '&numday='.$this->get_var('numday');
		$phone_call_link .= '&did='.$this->get_var('did');
		$phone_call_link .= '&pasien_tipe='.$this->get_var('pasien_tipe');
		$phone_call_link .= '&ifirm_id='.$this->get_var('ifirm_id');
		$phone_call_link .= '&firm_member='.$this->get_var('firm_member');
		$phone_call_link .= '&bagian='.$this->get_var('bagian');
		$phone_call_link .= '&subgroup='.$this->get_var('subgroup');
		$phone_call_link .= '&nopeg='.$this->get_var('nopeg');
		$phone_call_link .= '&nama_pegawai='.$this->get_var('nama_pegawai');
		$phone_call_link .= '&hub_pegawai='.$this->get_var('hub_pegawai');		
		
		$tpl1->assign('Phone_Doc', "<input class='btn btn-default' type='button' onClick=\"window.location.replace('?mod=pop_phone_call_doctor&tipe=1&pid=".$pid."&currYear=".$year."&currMonth=".$month."&currDay=".$day."&is_perj=".$is_perj."&peid=$vpeid&from=jalan".$phone_call_link."&".MYSID."')\" value='".$base->getLang('On Call Doctor')."' >");
		
		// DOCTOR Selection ---------
		$keyword = strtolower($this->get_var('keyword'));
        
    $hour = 2;
		$sql = "
        SELECT 	* FROM ( SELECT a.*,c.*, d.name_short,
         (SELECT COALESCE(aa.dsid_change::text,'0')||':'||COALESCE(aa.pid_change,'0') AS mychange
          FROM   doctor_unschedule aa
          WHERE  aa.pid=a.pid
               AND DATE_PART('hour',aa.mulai)::int <= c.start_hour::int
               AND DATE_PART('hour',aa.akhir)::int >= c.start_hour::int
               AND DATE(NOW()) BETWEEN DATE(aa.mulai) AND DATE(aa.akhir)
          LIMIT 1) AS dsid_change,
        (SELECT 'ada' FROM regpatient
        WHERE  dsid=c.dsid
             AND is_discharged='f'
             AND is_inpatient='f'
             AND reg_date BETWEEN (now() - (INTERVAL '".$hour." hour')) AND now()
             AND pid=$pid LIMIT 1) AS cekdoble
				FROM 	person a, emp b, doctor_schedule c, department d
				WHERE	a.pid=b.pid AND a.pid=c.pid AND c.did=d.did AND b.is_discharged='f'
						AND c.weekday=".$numday."
						AND (((c.end_hour+".$this->toleransi_jadwal.") = ".$dates['hours']." AND c.end_minute >= ".$dates['minutes'].") OR (c.end_hour+".$this->toleransi_jadwal.") > ".$dates['hours'].")
						";
		$sql .= ($did!='')? " AND d.did=".$did : "";
		if($keyword!='')
			$sql .= " AND LOWER(a.name_real) LIKE '%%".$keyword."%%'";
		$sql .= " ORDER BY LOWER(a.name_real), c.start_hour
      ";
		//echo "<pre>$sql</pre>";

      $sql .= " ) x WHERE x.did IN (SELECT did FROM doctor_dept)";
		
		$rs  = $base->dbQuery($sql);
		$jum = $rs->recordCount();
        
        //ngambil data ke configs_rs untuk setup jam dan menitnya, setting ada di master data->general setup --> Registrasi sebelum jam praktek dokter, Registrasi setelah jam praktek dokter [by icep]
        $before_cek = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'reg_praktek_dr_before' ");
        $after_cek = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'reg_praktek_dr_after' ");
        // pengambilan jam dan menitnya dari before_cek dan after_cek by icep
        list($hour_start,$minute_start) = split(":",$before_cek);
        list($hour_end,$minute_end) = split(":",$after_cek);
            
		if($jum == 1)
		{
		    //new edit by icep 300412
        	$check_double = $rs->fields['cekdoble'];
			if($check_double!=''){
                echo "<script>alert('pasien sudah terdaftar pada dokter yang sama (".$rs->fields['name_real'].")');location.replace('?mod=lihat_jadwal_dokter&pid=".$pid."&currYear=".$year."&currMonth=".$month."&currDay=".$day."&is_perj=".$is_perj."&from=jalan&".MYSID."');</script>";
                return;
            }
			/*
			$check_schedule = $this->check_schedule_registration_poly_lkp($base, $rs, $hour_start, $minute_start,$hour_end,$minute_end);
        
			if($check_schedule!=''){
                echo "<script>alert('Tidak dapat melanjutkan pendaftaran! Jadwal dokter {$check_schedule}');location.replace('?mod=lihat_jadwal_dokter&pid=".$pid."&currYear=".$year."&currMonth=".$month."&currDay=".$day."&is_perj=".$is_perj."&from=jalan&".MYSID."');</script>";
                return;
            }
			*/
            //end icep
            $doc_id = $rs->fields['pid'];
			$did = $rs->fields['did'];
			$dsid = $rs->fields['dsid'];
		}
		#echo '<pre>'.$sql.'</pre>';
		if($rs->EOF)
		{
			$tpl1->assign('row_dok' , '<tr align="center"><td colspan="2">'.$base->getLang('Tidak ada jadwal dokter').'</td></tr>');
		}
    
		while(!$rs->EOF)
		{			
			$shift = '';
			if($dokname != $rs->fields['pid'])
			{
				$warna = ($warna=='#E1F5FF')?'#FFFFFF':'#E1F5FF';
				$dokname = $rs->fields['pid'];
			}
			$shift = ($rs->fields['start_hour']<12) ? 'pagi' : 'sore';
				
			$rs->fields['start_hour'] = $this->add_zero($rs->fields['start_hour'],2);
			$rs->fields['end_hour'] = $this->add_zero($rs->fields['end_hour'],2);
			$rs->fields['start_minute'] = $this->add_zero($rs->fields['start_minute'],2);
			$rs->fields['end_minute'] = $this->add_zero($rs->fields['end_minute'],2);
			
      /*
			// Dadan : kayanya query ini lebih precise
			$sqc = "
					SELECT *
					FROM   doctor_unschedule a
					WHERE  a.pid=".$rs->fields['pid']."
						   AND DATE_PART('hour',a.mulai)='".$rs->fields['start_hour']."'
						   AND DATE_PART('hour',a.akhir)='".$rs->fields['end_hour']."'
						   
						   AND DATE(a.mulai)=DATE(NOW())
						   AND DATE(a.akhir)=DATE(NOW())
			";
			// END HAEKAL : 16 November 2007
			#echo $sqc.'<br><br>';
			
			$rc = $base->dbQuery($sqc);
      */
      $mychange = explode(':', $rs->fields['dsid_change']);
			if($rs->fields['dsid_change'] != '')	{
				$vun = 't';
				$tutup = '<br><font color="red">Dokter Sedang Cuti ( Pengganti '.$this->_get_doctor_name($base,$mychange[1]).' )</font>';
				$docchange = $mychange[1];		
				$dsidchange	 = $mychange[0];	
			} else {
				$vun = 'f';
				$tutup = '';
				$docchange = '';
				$dsidchange = 0;
			}
			
			if ( $tutup ) {
				$a = "SELECT aa.alasan_cuti
		          FROM   doctor_unschedule aa
		          WHERE  aa.pid=".$rs->fields['pid']."
		               AND DATE_PART('hour',aa.mulai)::int <= ".$rs->fields['start_hour']."::int
		               AND DATE_PART('hour',aa.akhir)::int >= ".$rs->fields['start_hour']."::int
		               AND DATE(NOW()) BETWEEN DATE(aa.mulai) AND DATE(aa.akhir)
		          LIMIT 1";
		    $alasan_cuti = $base->dbGetOne($a);

		    if ( $alasan_cuti )
		    	$tutup .= ' ( '.$alasan_cuti.' ) ';

          $aaa = "SELECT TO_CHAR(mulai, 'DD-MM-YYYY HH24:MI') || ' S/D ' || TO_CHAR(akhir, 'DD-MM-YYYY HH24:MI')
                  FROM doctor_unschedule aa
                  WHERE aa.pid = ".$rs->fields['pid']."
                    AND DATE_PART('HOUR', aa.mulai)::INT <= ".$rs->fields['start_hour']."::INT
                    AND DATE_PART('HOUR', aa.akhir)::INT >= ".$rs->fields['start_hour']."::INT
                    AND DATE(NOW()) BETWEEN DATE(aa.mulai) AND DATE(aa.akhir)
                    LIMIT 1";
          $tgl_cuti = $base->dbGetOne($aaa);

          $tutup .= '( Tanggal Cuti : '.$tgl_cuti.' )</font>';
		      #$tutup .= '( Pengganti '.$this->_get_doctor_name($base,$mychange[1]).' )</font>';
			}
			
			if($is_perj=='t') $addsql = " b.maks_pasien_perjanjian ";
			else $addsql = " b.maks_pasien_kunjungan ";
			$sqm = "
					select CASE WHEN (count(a.regpid) > ".$addsql.") THEN
							 't'
							 ELSE
							 'f'
							 END as kondisi
					from regpatient a
						 LEFT JOIN doctor_schedule b ON (a.dsid=b.dsid)
					where date(a.reg_date)='".$mdate."'
						  and a.dsid=".$rs->fields['dsid']." and a.doctor_id=".$rs->fields['pid']." 
					group by b.maks_pasien_kunjungan, b.maks_pasien_perjanjian
					";
			
			//yahya(22-06-2010, khusus daftar bukan perjanjian tidak usah cek maksimal kunjungan)
			if($is_perj=='f') $max_kunjungan = "f";
      else
      {
			  $max_kunjungan = $base->dbGetOne($sqm);
      }
			
			//$check_double = $this->check_double_registration($base, $pid, $rs->fields['dsid'], $hour=2);
            $check_double = $rs->fields['cekdoble'];

			if($check_double!='')
				$alert_double = "alert('pasien sudah terdaftar pada dokter yang sama (".$rs->fields['name_real'].")');return false;";
			else
				$alert_double = '';
			
            //echo $menitna;
            //$minutye_ck = $base->dbGetOne();	
			// $check_schedule = $this->check_schedule_registration_poly_lkp($base, $rs, $hour_start, $minute_start,$hour_end,$minute_end);
            //end coding icep
			/*
			$alert_schedule = '';
			if($check_schedule!=''){
				$alert_schedule = "alert('Tidak dapat melanjutkan pendaftaran! Jadwal dokter {$check_schedule}');return false;";
			}
			*/
			
			if($rs->fields['is_vip']=='t')
                   $vip = " <font style='color:red!important'>[Poli Eksekutif]</font>";
            else
                    $vip = "";


			$tpl1->assignDynamic('row_dok',array(
				'VBGCOLOR'	=> $warna,
				'VRES_DOK'	=> $rs->fields['name_real'].$vip.$tutup,
				'VDEPTNAME'	=> $rs->fields['name_short'],//."(".$shift.")",
				'VWHOUR'	=> $rs->fields['start_hour'].":".$rs->fields['start_minute']."</sup> - ".$rs->fields['end_hour'].":".$rs->fields['end_minute']."</sup>",
				'VDSID'		=> $rs->fields['dsid'],
				'VDOC_ID'	=> $rs->fields['pid'],
				'VDID'		=> $rs->fields['did'],
				'VUN'		=>	$vun,
				'VM'		=>	($max_kunjungan!='')?$max_kunjungan:'f',
				'IS_PERJ'	=> $this->get_var('is_perj'),
				'VDOCCHANGE'=> $docchange,
				'VDSID_CAD' => $dsidchange,
				'CHECK_DOUBLE'	=> $alert_double,
				'CHECK_SCHEDULE'	=>	$alert_schedule,
			));
			
			$tpl1->parseConcatDynamic('row_dok');
			$rs->movenext();
		}
		$tpl1->assign(array(
			'VKEYWORD' 		=> $keyword,
			'VDISP_DET_DOK'	=> ($doc_id=='' || $edit_doctor_rj == 't')?'none':'',
			'IS_PERJ'		=> $this->get_var('is_perj'),
			'VPEID'			=> $this->get_var('peid'),
					'Dr'					=> $base->getLang('Dokter'),
					'Dokter'					=> $base->getLang('Dokter'),
		));
		
		if($doc_id!='')
		{						
// -----------------------------------------------------------------------------------------------------------------------
			$mod=$this->get_var('mod');
			$_SESSION['from']='';
			$from = $this->Q['from'];
			if($from=='janji')
			{
				$tam="&nama=".$this->get_var('nama')."&alt=".$this->get_var('alt')."&ktr=".$this->get_var('ktr')."&tlp=".$this->get_var('tlp')."&tlp1=".$this->get_var('tlp1')."&sex=".$this->get_var('sex');
				$from.=$tam;
			}
			//untk tanggal
			$numday = @intval($this->get_var('numday'));
	
			$tstamp = mktime(date('G'),0,0,$month,$day,$year);
			$dates = getdate($tstamp);
			if (!$numday) $numday = $dates['wday'];
			
			$harini= date('l, j M Y',$tstamp);
	
			//===============define untuk calendar
			$link = "doctor_schedule_detail_link";
			$ref = "lihat_jadwal_dokter";
			define('URL_REDIRECT_APPEND',"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&is_perj=$is_perj&doc_id=$doc_id&doc_cad=$doc_cad&peid=$vpeid&".MYSID);
			define('URL_APPEND'			,"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&is_perj=$is_perj&doc_id=$doc_id&doc_cad=$doc_cad&peid=$vpeid&".MYSID);
		
			$strcal = '';
			$jamin  = '';
			if ($from == 'ugd')
			{
				$this->Q['from']="ugd";
				$dari = "patient_admit_ugd&cmd=admit_ugd" ;
			}
			elseif($from  == 'radio')
			{
				$this->Q['from']="radio";
				$dari = "patient_admit_radiologi&cmd=admit_radiologi" ;
			}
			elseif($from  == 'jalan')
			{
				$jamin="&ifirm_id=".$this->get_var('ifirm_id')."&firm_member=".$this->get_var('firm_member');	
				$jamin.="&bagian=".$this->get_var('bagian')."&subgroup=".$this->get_var('subgroup');
				$jamin.="&nopeg=".$this->get_var('nopeg')."&nama_pegawai=".$this->get_var('nama_pegawai');
				$jamin.="&hub_pegawai=".$this->get_var('hub_pegawai');
				$jamin.="&pasien_tipe=".$this->get_var('pasien_tipe');
				$jamin.="&is_perj=".$this->get_var('is_perj');
				$this->Q['from']="jalan";
				$dari ="patient_admit&tipe=1".$jamin;
			}
			else
			{
				$this->Q['from']="janji".$tam;	
				$dari ="perjanjian_baru&cmd=janji_baru&lay=2".$tam;
				//$day.=$tam;
				$strcal =	$kal->mkcalendar($year,$month,$day);
			}
// -----------------------------------------------------------------------------------------------------------------------		
		
			$dp = new dateparse;
			$sql = "SELECT 	a.name_real,b.* 
					FROM 	person a, doctor_schedule b 
					WHERE 	a.pid=b.pid 
							AND b.pid=".$doc_id." AND b.did=".$did." AND b.weekday=".$numday."
							AND b.dsid=".$dsid."
							
							";
			#echo $sql;
			$rs  = $base->dbQuery($sql);
			if($rs->EOF)
			{
				$tpl1->assign('row_schedule' , '');
			}
			else
			{
				$per_duration = $rs->fields['spare_time'];
				
				//kalau durasi kosong
				if($per_duration <= 0) $per_duration = 10;
				
				$shour = $rs->fields['start_hour'];
				$ehour = $rs->fields['end_hour']+$this->toleransi_jadwal;
				$sminu = $rs->fields['start_minute'];
				$eminu = $rs->fields['end_minute'];
				$start_time = mktime($shour,$sminu,0,$month,$day,$year);
				$finish_time = mktime($ehour,$eminu,0,$month,$day,$year);
				// EXTENDED time (for overload patient)
				$extend_time = mktime(23,59,0,$month,$day,$year);
				
				$minute = $sminu;
				$add_minute = 0;
				$next_time = 0;
				$overload = 'no';
				$no_panggil = 1;
				//while($next_time < $finish_time)
				while($next_time < $extend_time)
				{
					$now_time = mktime(date('H'),date('i'),0,date('m'),date('d'),date('Y'));
					$next_time = mktime($shour,$minute+$add_minute,0,$month,$day,$year);
					$until_time = mktime($shour,$minute+$add_minute+$per_duration,0-1,$month,$day,$year);
					$timeToAssign = getdate($next_time);
					$jamToPrint = date('H:i',$next_time);
					$add_minute += $per_duration;
					
					// KALO jam udah kadaluarsa, cut sajah
					if($next_time < $now_time)
					{
						//continue;
					}
					
					if($next_time > $finish_time) // overload patient..!!!
					{
						$overload = 'yes';						
					}
					
					$pasien = $this->check_slot_time($base,$doc_id,$did,$next_time,$until_time,$rs->fields['dsid']);
					$click = "window.opener.location.replace('?mod=".$dari."&pid=".$pid."&d=".$day."&m=".$month."&y=".$year."&doctor_id=".$doc_id."&did=".$did."&dsid=".$rs->fields['dsid']."&h=".$timeToAssign['hours']."&i=".$timeToAssign['minutes']."&overload=".$overload."&no_panggil=".$no_panggil."&no_urut=".$pasien['no_urut']."&is_perj=".$is_perj."&doc_cad=".$doc_cad."&peid=$vpeid&dsid_cad=".$dsid_cad."&".MYSID."');window.close();";
							
					// ---------- AUTO SELECT SCHEDULE : dadan --------------
					# (please don't delete lines below)
					# use condition below to activate auto select schedule, use comment flag to deactivate
					# no panggil 1 & 2 = reserved
					if($pasien['func']!='' && $no_panggil>2 && $edit_doctor_rj != 't')
					{						
						die("<script language='javascript'>".$click."</script>");
					}
					// ----------------------------------------------
					
					$tpl1->assignDynamic('row_schedule',array(
						'VJAM'		=> $jamToPrint,
						'VPASIEN'	=> ucwords($pasien['name'])." ".$pasien['no_urut'],
						'VFUNC'		=> $pasien['func'],
						'VBGCLOR'	=> $pasien['color'],
						'CLICK'		=> $click,
						'IS_PERJ'	=> $this->get_var('is_perj'),
					));
					$tpl1->parseConcatDynamic('row_schedule');
					$no_panggil++;
				}
			}		
			$tgl_prak = date("Y-m-d",mktime(0,0,0,$month,$day,$year));
			$tpl1->assign(array(
				'VNAMA_DOKTER'		=> $rs->fields['name_real'],
				'VTGL_PRAKTEK'		=> $dp->isodate2string($tgl_prak),
				'VJAM_PRAKTEK'		=> $shour." S/d ".$ehour,
				'VLAMA_PER_PASIEN'	=> $per_duration." Menit",
				'IS_PERJ'	=> $this->get_var('is_perj'),
			));
		}
		else
		{			
			$tpl1->assign('row_schedule' , '<tr align="center" bgcolor="#FFFFFF"><td colspan="2">Pilih Dokter yang dituju</td></tr>');
		}

		$year=$this->get_var('currYear');
		$month=$this->get_var('currMonth');
		$day=$this->get_var('currDay');

		$mod=$this->get_var('mod');
		$_SESSION['from']='';
		$from = $this->Q['from'];
		if($from=='janji')
    	{
			$tam="&nama=".$this->get_var('nama')."&alt=".$this->get_var('alt')."&ktr=".$this->get_var('ktr')."&tlp=".$this->get_var('tlp')."&tlp1=".$this->get_var('tlp1')."&sex=".$this->get_var('sex');
			$from.=$tam;
		}
		//untk tanggal
		$numday = @intval($this->get_var('numday'));

		$tstamp = mktime(date('G'),0,0,$month,$day,$year);
		$dates = getdate($tstamp);
		if (!$numday) $numday = $dates['wday'];
		
		$harini= date('l, j M Y',$tstamp);

		/*echo '<script language="javascript">alert(\''..'\');</script>';*/
		//===============define untuk calendar
		$link = "doctor_schedule_detail_link";
		$ref = "lihat_jadwal_dokter";
			define('URL_REDIRECT_APPEND',"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&doc_id=$doc_id&did=$did&is_perj=$is_perj&peid=$vpeid&".MYSID);
			define('URL_APPEND'			,"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&doc_id=$doc_id&did=$did&is_perj=$is_perj&peid=$vpeid&".MYSID);
	
		$strcal = '';
    $jamin  = '';

		if ($from == 'ugd')
    {
				$this->Q['from']="ugd";
				$dari = "patient_admit_ugd&cmd=admit_ugd" ;
	}
    else	if($from  == 'radio')
    {
				$this->Q['from']="radio";
				$dari = "patient_admit_radiologi&cmd=admit_radiologi" ;
	}
    else	if($from  == 'jalan')
    {		
      $jamin="&ifirm_id=".$this->get_var('ifirm_id')."&firm_member=".$this->get_var('firm_member');	
      $jamin.="&bagian=".$this->get_var('bagian')."&subgroup=".$this->get_var('subgroup');
      $jamin.="&nopeg=".$this->get_var('nopeg')."&nama_pegawai=".$this->get_var('nama_pegawai');
      $jamin.="&hub_pegawai=".$this->get_var('hub_pegawai');
      $jamin.="&pasien_tipe=".$this->get_var('pasien_tipe');
	  $jamin.="&is_perj=".$this->get_var('is_perj');
	 
      $this->Q['from']="jalan";
      $dari ="patient_admit&tipe=1".$jamin;
	}
    else
    {
			//$kal->activateFutureDay();
				//janji
				$this->Q['from']="janji".$tam;	
				$dari ="perjanjian_baru&cmd=janji_baru&lay=2".$tam;
				//$day.=$tam;
				$strcal =	$kal->mkcalendar($year,$month,$day);
		//die($dari);
		}
		
		//info department
		$sql = "SELECT name_formal,did FROM department where dept_type='0' ORDER BY name_formal desc"; //kecuali adm(17),rawat inap(5),lab(15)
		$rs = $base->dbquery($sql);
		//assign department
		//$tpl->assign(');

		$tpl1->assign(array(
					'VDEPT'			=>	$rs->getmenu2('did',$did,true,false,0,'class="textbox"'),
					'TUTUP'			=>	$base->getLang('Tutup'),
					'PILIH'			=> 	$base->getLang('Pilih Departemen'),
					'VHARI_VTGL'	=>	$harini,
					'BUTTON'		=>	"<input name=\"Button\" type=\"button\" class=\"btn btn-default\" value=\"".$base->getLang('TUTUP')."\" onClick=\"window.close();\">",
					'LIHAT'			=>	$base->getLang('Lihat'),
//					'KALENDER'		=>	$kal->mkcalendar($year,$month,$day),
					'KALENDER'		=>	$strcal,
					'VNUMDAY'		=>	$numday,
					'YEAR'			=>	$year,
					'VFROM'			=>	$this->get_var('from'),
					'FROM'			=>	$dari,
					'MONTH'			=>	$month,
					'DAY'			=>	$day,
					'LINK'			=> $link,
					'DID'			=>	$did,
					'PID'			=>	$pid,
					'VMOD'			=> $ref,
          			'VJAMIN'    	=> $jamin,
		  			'IS_PERJ'		=> $this->get_var('is_perj'),

		  			'Jadwal_Dokter_Harian'		=> $base->getLang('Jadwal Dokter Harian'),
					'Departemen'				=> $base->getLang('Bagian'),
					'Dr'					=> $base->getLang('Dokter'),
					'Daftar_Dokter'				=> $base->getLang('Daftar Dokter'),
					'Jam_Praktek'				=> $base->getLang('Jam Praktek'),
					'Cari'						=> $base->getLang('Cari'),
					'DOKTER_BERHALANGAN_TAPI_ADA_DOKTER_PENGGANTI'	=> $base->getLang('Dokter berhalangan tapi ada dokter pengganti'),
		  			
					'SID'			=>	MYSID
					));
		
		$this->tpl = $tpl1;
	}/*}}}*/

	function sub_lihat_jadwal_dokter_poly_old($base)/*{{{*/
	{	
        //$base->db->debug = true;
				
		$d = new dateparse;
		$kal = new calendar_jl;
		//$kal->deactivateFutureDay();
		$tpl1 = $base->_get_tpl('jadwal_dokter_poly.html');
		$tpl1->defineDynamicBlock('row');
		$tpl1->defineDynamicBlock('row_dok');
		$tpl2 =& $tpl1->defineDynamicBlock('row1');
		$tpl3 =& $tpl2->defineDynamicBlock('row2');
		$tpl1->defineDynamicBlock('row_schedule');
		
		// INITIAL id(s)
		$did = @intval($this->get_var('did'));
		$pid = @intval($this->get_var('pid'));
		$doc_id = @intval($this->get_var('doc_id'));
		$doc_cad = @intval($this->get_var('doc_cad'));
		$dsid_cad = @intval($this->get_var('dsid_cad'));
		$dsid = @intval($this->get_var('dsid'));
		$is_perj = $this->get_var('is_perj');
		$vpeid = $this->get_var('peid');
		
		// untuk edit dokter rawat jalan
		$edit_doctor_rj = $this->get_var('edit_doctor_rj','f');
		$myregpid = $this->get_var('myregpid');
		
		$tpl1->assign(array(
		'EDITDOCTORRJ'	=> $edit_doctor_rj,
		'MYREGPID'		=> $myregpid,
		));
		
        //add icep 220213, kalo peid nya gak ada berarti dia bukan pasien perjanjian
        if($vpeid==""){
            $is_perj = "f";
        }
		// INITIAL date n time
		$dates = getdate($tstamp);
		$year=$this->get_var('currYear');
		$month=$this->get_var('currMonth');
		$day=$this->get_var('currDay');
		$numday = @intval($this->get_var('numday'));
		$tstamp = mktime(date('G'),date('i'),0,$month,$day,$year);
		$dates = getdate($tstamp);
		
		$d = @intval($this->get_var('d',date('j')));
		$m = @intval($this->get_var('m',date('m')));
		$y = @intval($this->get_var('y',date('Y')));
		$mdate = $y.'-'.$m.'-'.$d;
		
		if (!$numday) $numday = $dates['wday'];		
				
		$phone_call_link = '&numday='.$this->get_var('numday');
		$phone_call_link .= '&did='.$this->get_var('did');
		$phone_call_link .= '&pasien_tipe='.$this->get_var('pasien_tipe');
		$phone_call_link .= '&ifirm_id='.$this->get_var('ifirm_id');
		$phone_call_link .= '&firm_member='.$this->get_var('firm_member');
		$phone_call_link .= '&bagian='.$this->get_var('bagian');
		$phone_call_link .= '&subgroup='.$this->get_var('subgroup');
		$phone_call_link .= '&nopeg='.$this->get_var('nopeg');
		$phone_call_link .= '&nama_pegawai='.$this->get_var('nama_pegawai');
		$phone_call_link .= '&hub_pegawai='.$this->get_var('hub_pegawai');		
		
		$tpl1->assign('Phone_Doc', "<input type='button' onClick=\"window.location.replace('?mod=pop_phone_call_doctor&tipe=1&pid=".$pid."&currYear=".$year."&currMonth=".$month."&currDay=".$day."&is_perj=".$is_perj."&peid=$vpeid&from=jalan".$phone_call_link."&".MYSID."')\" value='".$base->getLang('On Call Doctor')."' >");
		
		// DOCTOR Selection ---------
		$keyword = strtolower($this->get_var('keyword'));
        
    		$hour = 2;

		// kalau sudah ada dsid yang dipilih, filter langsing dsid itu saja
		if($dsid!='')
		{
			$sql_filter = " AND c.dsid = ".$dsid." ";
			$sql_filter2 = " AND e.dsid = ".$dsid." ";
		}

		$sql = "
        		SELECT 	a.*,c.*, d.name_short,
        			 (SELECT COALESCE(aa.dsid_change::text,'0')||':'||COALESCE(aa.pid_change,'0') AS mychange
          			  FROM   doctor_unschedule aa
          			  WHERE  aa.pid=a.pid
               				AND DATE_PART('hour',aa.mulai)::int <= c.start_hour::int
               				AND DATE_PART('hour',aa.akhir)::int >= c.start_hour::int
               				AND DATE(NOW()) BETWEEN DATE(aa.mulai) AND DATE(aa.akhir)
          			  LIMIT 1) AS dsid_change,
        			 (SELECT 'ada' FROM regpatient
        			  WHERE  dsid=c.dsid
				             AND is_discharged='f'
             				     AND is_inpatient='f'
				             AND reg_date BETWEEN (now() - (INTERVAL '".$hour." hour')) AND now()
						".$sql_filter2."
           				     AND pid=$pid LIMIT 1) AS cekdoble
				FROM 	person a, emp b, doctor_schedule c, department d
				WHERE	a.pid=b.pid AND a.pid=c.pid AND c.did=d.did AND b.is_discharged='f'
					AND c.weekday=".$numday."
					AND (((c.end_hour+".$this->toleransi_jadwal.") = ".$dates['hours']." 
						AND c.end_minute >= ".$dates['minutes'].") 
						OR (c.end_hour+".$this->toleransi_jadwal.") > ".$dates['hours'].")
						";
		$sql .= ($did!='')? " AND d.did=".$did : "";
		if($keyword!='')
			$sql .= " AND LOWER(a.name_real) LIKE '%%".$keyword."%%'";
		$sql .= " ORDER BY LOWER(a.name_real), c.start_hour
      ";
		//echo "<pre>$sql</pre>";
		
		$rs  = $base->dbQuery($sql);
		$jum = $rs->recordCount();
        
        //ngambil data ke configs_rs untuk setup jam dan menitnya, setting ada di master data->general setup --> Registrasi sebelum jam praktek dokter, Registrasi setelah jam praktek dokter [by icep]
        $before_cek = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'reg_praktek_dr_before' ");
        $after_cek = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'reg_praktek_dr_after' ");
        // pengambilan jam dan menitnya dari before_cek dan after_cek by icep
        list($hour_start,$minute_start) = split(":",$before_cek);
        list($hour_end,$minute_end) = split(":",$after_cek);
            
		if($jum == 1)
		{
		    //new edit by icep 300412
        	$check_double = $rs->fields['cekdoble'];
			if($check_double!=''){
                echo "<script>alert('pasien sudah terdaftar pada dokter yang sama (".$rs->fields['name_real'].")');location.replace('?mod=lihat_jadwal_dokter&pid=".$pid."&currYear=".$year."&currMonth=".$month."&currDay=".$day."&is_perj=".$is_perj."&from=jalan&".MYSID."');</script>";
                return;
            }
			$check_schedule = $this->check_schedule_registration_poly_lkp($base, $rs, $hour_start, $minute_start,$hour_end,$minute_end);
        
			if($check_schedule!=''){
                echo "<script>alert('Jadwal Dokter Belum Dimulai');location.replace('?mod=lihat_jadwal_dokter&pid=".$pid."&currYear=".$year."&currMonth=".$month."&currDay=".$day."&is_perj=".$is_perj."&from=jalan&".MYSID."');</script>";
                return;
            }
            //end icep
            $doc_id = $rs->fields['pid'];
			$did = $rs->fields['did'];
			$dsid = $rs->fields['dsid'];
		}
		#echo '<pre>'.$sql.'</pre>';
		if($rs->EOF)
		{
			$tpl1->assign('row_dok' , '<tr align="center"><td colspan="2">'.$base->getLang('Tidak ada jadwal dokter').'</td></tr>');
		}
    
		while(!$rs->EOF)
		{			
			$shift = '';
			if($dokname != $rs->fields['pid'])
			{
				$warna = ($warna=='#E1F5FF')?'#FFFFFF':'#E1F5FF';
				$dokname = $rs->fields['pid'];
			}
			$shift = ($rs->fields['start_hour']<12) ? 'pagi' : 'sore';
				
			$rs->fields['start_hour'] = $this->add_zero($rs->fields['start_hour'],2);
			$rs->fields['end_hour'] = $this->add_zero($rs->fields['end_hour'],2);
			$rs->fields['start_minute'] = $this->add_zero($rs->fields['start_minute'],2);
			$rs->fields['end_minute'] = $this->add_zero($rs->fields['end_minute'],2);
			
      /*
			// Dadan : kayanya query ini lebih precise
			$sqc = "
					SELECT *
					FROM   doctor_unschedule a
					WHERE  a.pid=".$rs->fields['pid']."
						   AND DATE_PART('hour',a.mulai)='".$rs->fields['start_hour']."'
						   AND DATE_PART('hour',a.akhir)='".$rs->fields['end_hour']."'
						   
						   AND DATE(a.mulai)=DATE(NOW())
						   AND DATE(a.akhir)=DATE(NOW())
			";
			// END HAEKAL : 16 November 2007
			#echo $sqc.'<br><br>';
			
			$rc = $base->dbQuery($sqc);
      */
      $mychange = explode(':', $rs->fields['mychange']);
			if($rs->fields['mychange'] != '')	{
				$vun = 't';
				$tutup = '<br>(Subtituted by '.$this->_get_doctor_name($base,$mychange[1]).')';
				$docchange = $mychange[1];		
				$dsidchange	 = $mychange[0];	
			} else {
				$vun = 'f';
				$tutup = '';
				$docchange = '';
				$dsidchange = 0;
			}
			
			if($is_perj=='t') $addsql = " b.maks_pasien_perjanjian ";
			else $addsql = " b.maks_pasien_kunjungan ";
			$sqm = "
					select CASE WHEN (count(a.regpid) > ".$addsql.") THEN
							 't'
							 ELSE
							 'f'
							 END as kondisi
					from regpatient a
						 LEFT JOIN doctor_schedule b ON (a.dsid=b.dsid)
					where date(a.reg_date)='".$mdate."'
						  and a.dsid=".$rs->fields['dsid']." and a.doctor_id=".$rs->fields['pid']." 
					group by b.maks_pasien_kunjungan, b.maks_pasien_perjanjian
					";
			
			//yahya(22-06-2010, khusus daftar bukan perjanjian tidak usah cek maksimal kunjungan)
			if($is_perj=='f') $max_kunjungan = "f";
      else
      {
			  $max_kunjungan = $base->dbGetOne($sqm);
      }
			
			//$check_double = $this->check_double_registration($base, $pid, $rs->fields['dsid'], $hour=2);
            $check_double = $rs->fields['cekdoble'];

			if($check_double!='')
				$alert_double = "alert('pasien sudah terdaftar pada dokter yang sama (".$rs->fields['name_real'].")');return false;";
			else
				$alert_double = '';
			
            //echo $menitna;
            //$minutye_ck = $base->dbGetOne();	
			//$check_schedule = $this->check_schedule_registration_poly($base, $rs->fields['dsid'], $hour_start, $minute_start,$hour_end,$minute_end);
			$check_schedule = $this->check_schedule_registration_poly_lkp($base, $rs, $hour_start, $minute_start,$hour_end,$minute_end);
            //$check_schedule = $this->check_schedule_registration_poly($base, $rs->fields['dsid'], $hour=1, $minute=50);
            //end coding icep
			if($check_schedule=='ada')
				$alert_schedule = "alert('Jadwal Dokter Belum Dimulai');return false;";
			else if ($check_schedule=='adaa')
				$alert_schedule = "alert('Jadwal Dokter Sudah Lewat');return false;";
			else
				$alert_schedule = '';
			
			$tpl1->assignDynamic('row_dok',array(
				'VBGCOLOR'	=> $warna,
				'VRES_DOK'	=> $rs->fields['name_real'].$tutup,
				'VDEPTNAME'	=> $rs->fields['name_short'],//."(".$shift.")",
				'VWHOUR'	=> $rs->fields['start_hour'].":".$rs->fields['start_minute']."</sup> - ".$rs->fields['end_hour'].":".$rs->fields['end_minute']."</sup>",
				'VDSID'		=> $rs->fields['dsid'],
				'VDOC_ID'	=> $rs->fields['pid'],
				'VDID'		=> $rs->fields['did'],
				'VUN'		=>	$vun,
				'VM'		=>	($max_kunjungan!='')?$max_kunjungan:'f',
				'IS_PERJ'	=> $this->get_var('is_perj'),
				'VDOCCHANGE'=> $docchange,
				'VDSID_CAD' => $dsidchange,
				'CHECK_DOUBLE'	=> $alert_double,
				'CHECK_SCHEDULE'	=>	$alert_schedule,
			));
			
			$tpl1->parseConcatDynamic('row_dok');
			$rs->movenext();
		}
		$tpl1->assign(array(
			'VKEYWORD' 		=> $keyword,
			'VDISP_DET_DOK'	=> ($doc_id=='' || $edit_doctor_rj == 't')?'none':'',
			'IS_PERJ'		=> $this->get_var('is_perj'),
			'VPEID'			=> $this->get_var('peid'),
					'Dr'					=> $base->getLang('Dokter'),
					'Dokter'					=> $base->getLang('Dokter'),
		));
		
		if($doc_id!='')
		{						
// -----------------------------------------------------------------------------------------------------------------------
			$mod=$this->get_var('mod');
			$_SESSION['from']='';
			$from = $this->Q['from'];
			if($from=='janji')
			{
				$tam="&nama=".$this->get_var('nama')."&alt=".$this->get_var('alt')."&ktr=".$this->get_var('ktr')."&tlp=".$this->get_var('tlp')."&tlp1=".$this->get_var('tlp1')."&sex=".$this->get_var('sex');
				$from.=$tam;
			}
			//untk tanggal
			$numday = @intval($this->get_var('numday'));
	
			$tstamp = mktime(date('G'),0,0,$month,$day,$year);
			$dates = getdate($tstamp);
			if (!$numday) $numday = $dates['wday'];
			
			$harini= date('l, j M Y',$tstamp);
	
			//===============define untuk calendar
			$link = "doctor_schedule_detail_link";
			$ref = "lihat_jadwal_dokter";
			define('URL_REDIRECT_APPEND',"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&is_perj=$is_perj&doc_id=$doc_id&doc_cad=$doc_cad&peid=$vpeid&".MYSID);
			define('URL_APPEND'			,"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&is_perj=$is_perj&doc_id=$doc_id&doc_cad=$doc_cad&peid=$vpeid&".MYSID);
		
			$strcal = '';
			$jamin  = '';
			if ($from == 'ugd')
			{
				$this->Q['from']="ugd";
				$dari = "patient_admit_ugd&cmd=admit_ugd" ;
			}
			elseif($from  == 'radio')
			{
				$this->Q['from']="radio";
				$dari = "patient_admit_radiologi&cmd=admit_radiologi" ;
			}
			elseif($from  == 'jalan')
			{
				$jamin="&ifirm_id=".$this->get_var('ifirm_id')."&firm_member=".$this->get_var('firm_member');	
				$jamin.="&bagian=".$this->get_var('bagian')."&subgroup=".$this->get_var('subgroup');
				$jamin.="&nopeg=".$this->get_var('nopeg')."&nama_pegawai=".$this->get_var('nama_pegawai');
				$jamin.="&hub_pegawai=".$this->get_var('hub_pegawai');
				$jamin.="&pasien_tipe=".$this->get_var('pasien_tipe');
				$jamin.="&is_perj=".$this->get_var('is_perj');
				$this->Q['from']="jalan";
				$dari ="patient_admit&tipe=1".$jamin;
			}
			else
			{
				$this->Q['from']="janji".$tam;	
				$dari ="perjanjian_baru&cmd=janji_baru&lay=2".$tam;
				//$day.=$tam;
				$strcal =	$kal->mkcalendar($year,$month,$day);
			}
// -----------------------------------------------------------------------------------------------------------------------		
		
			$dp = new dateparse;
			$sql = "SELECT 	a.name_real,b.* 
					FROM 	person a, doctor_schedule b 
					WHERE 	a.pid=b.pid 
							AND b.pid=".$doc_id." AND b.did=".$did." AND b.weekday=".$numday."
							AND b.dsid=".$dsid."
							
							";
			#echo $sql;
			$rs  = $base->dbQuery($sql);
			if($rs->EOF)
			{
				$tpl1->assign('row_schedule' , '');
			}
			else
			{
				$per_duration = $rs->fields['spare_time'];
				
				//kalau durasi kosong
				if($per_duration <= 0) $per_duration = 10;
				
				$shour = $rs->fields['start_hour'];
				$ehour = $rs->fields['end_hour']+$this->toleransi_jadwal;
				$sminu = $rs->fields['start_minute'];
				$eminu = $rs->fields['end_minute'];
				$start_time = mktime($shour,$sminu,0,$month,$day,$year);
				$finish_time = mktime($ehour,$eminu,0,$month,$day,$year);
				// EXTENDED time (for overload patient)
				$extend_time = mktime(23,59,0,$month,$day,$year);
				
				$minute = $sminu;
				$add_minute = 0;
				$next_time = 0;
				$overload = 'no';
				$no_panggil = 1;
				//while($next_time < $finish_time)
				while($next_time < $extend_time)
				{
					$now_time = mktime(date('H'),date('i'),0,date('m'),date('d'),date('Y'));
					$next_time = mktime($shour,$minute+$add_minute,0,$month,$day,$year);
					$until_time = mktime($shour,$minute+$add_minute+$per_duration,0-1,$month,$day,$year);
					$timeToAssign = getdate($next_time);
					$jamToPrint = date('H:i',$next_time);
					$add_minute += $per_duration;
					
					// KALO jam udah kadaluarsa, cut sajah
					if($next_time < $now_time)
					{
						continue;
					}
					
					if($next_time > $finish_time) // overload patient..!!!
					{
						$overload = 'yes';						
					}
					
					$pasien = $this->check_slot_time($base,$doc_id,$did,$next_time,$until_time,$rs->fields['dsid']);
					$click = "window.opener.location.replace('?mod=".$dari."&pid=".$pid."&d=".$day."&m=".$month."&y=".$year."&doctor_id=".$doc_id."&did=".$did."&dsid=".$rs->fields['dsid']."&h=".$timeToAssign['hours']."&i=".$timeToAssign['minutes']."&overload=".$overload."&no_panggil=".$no_panggil."&no_urut=".$pasien['no_urut']."&is_perj=".$is_perj."&doc_cad=".$doc_cad."&peid=$vpeid&dsid_cad=".$dsid_cad."&".MYSID."');window.close();";
							
					// ---------- AUTO SELECT SCHEDULE : dadan --------------
					# (please don't delete lines below)
					# use condition below to activate auto select schedule, use comment flag to deactivate
					# no panggil 1 & 2 = reserved
					if($pasien['func']!='' && $no_panggil>2 && $edit_doctor_rj != 't')
					{						
						die("<script language='javascript'>".$click."</script>");
					}
					// ----------------------------------------------
					
					$tpl1->assignDynamic('row_schedule',array(
						'VJAM'		=> $jamToPrint,
						'VPASIEN'	=> ucwords($pasien['name'])." ".$pasien['no_urut'],
						'VFUNC'		=> $pasien['func'],
						'VBGCLOR'	=> $pasien['color'],
						'CLICK'		=> $click,
						'IS_PERJ'	=> $this->get_var('is_perj'),
					));
					$tpl1->parseConcatDynamic('row_schedule');
					$no_panggil++;
				}
			}		
			$tgl_prak = date("Y-m-d",mktime(0,0,0,$month,$day,$year));
			$tpl1->assign(array(
				'VNAMA_DOKTER'		=> $rs->fields['name_real'],
				'VTGL_PRAKTEK'		=> $dp->isodate2string($tgl_prak),
				'VJAM_PRAKTEK'		=> $shour." S/d ".$ehour,
				'VLAMA_PER_PASIEN'	=> $per_duration." Menit",
				'IS_PERJ'	=> $this->get_var('is_perj'),
			));
		}
		else
		{			
			$tpl1->assign('row_schedule' , '<tr align="center" bgcolor="#FFFFFF"><td colspan="2">Pilih Dokter yang dituju</td></tr>');
		}

		$year=$this->get_var('currYear');
		$month=$this->get_var('currMonth');
		$day=$this->get_var('currDay');

		$mod=$this->get_var('mod');
		$_SESSION['from']='';
		$from = $this->Q['from'];
		if($from=='janji')
    	{
			$tam="&nama=".$this->get_var('nama')."&alt=".$this->get_var('alt')."&ktr=".$this->get_var('ktr')."&tlp=".$this->get_var('tlp')."&tlp1=".$this->get_var('tlp1')."&sex=".$this->get_var('sex');
			$from.=$tam;
		}
		//untk tanggal
		$numday = @intval($this->get_var('numday'));

		$tstamp = mktime(date('G'),0,0,$month,$day,$year);
		$dates = getdate($tstamp);
		if (!$numday) $numday = $dates['wday'];
		
		$harini= date('l, j M Y',$tstamp);

		/*echo '<script language="javascript">alert(\''..'\');</script>';*/
		//===============define untuk calendar
		$link = "doctor_schedule_detail_link";
		$ref = "lihat_jadwal_dokter";
			define('URL_REDIRECT_APPEND',"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&doc_id=$doc_id&did=$did&is_perj=$is_perj&peid=$vpeid&".MYSID);
			define('URL_APPEND'			,"?mod=lihat_jadwal_dokter&did=$did&pid=$pid&from=$from&doc_id=$doc_id&did=$did&is_perj=$is_perj&peid=$vpeid&".MYSID);
	
		$strcal = '';
    $jamin  = '';

		if ($from == 'ugd')
    {
				$this->Q['from']="ugd";
				$dari = "patient_admit_ugd&cmd=admit_ugd" ;
	}
    else	if($from  == 'radio')
    {
				$this->Q['from']="radio";
				$dari = "patient_admit_radiologi&cmd=admit_radiologi" ;
	}
    else	if($from  == 'jalan')
    {		
      $jamin="&ifirm_id=".$this->get_var('ifirm_id')."&firm_member=".$this->get_var('firm_member');	
      $jamin.="&bagian=".$this->get_var('bagian')."&subgroup=".$this->get_var('subgroup');
      $jamin.="&nopeg=".$this->get_var('nopeg')."&nama_pegawai=".$this->get_var('nama_pegawai');
      $jamin.="&hub_pegawai=".$this->get_var('hub_pegawai');
      $jamin.="&pasien_tipe=".$this->get_var('pasien_tipe');
	  $jamin.="&is_perj=".$this->get_var('is_perj');
	 
      $this->Q['from']="jalan";
      $dari ="patient_admit&tipe=1".$jamin;
	}
    else
    {
			//$kal->activateFutureDay();
				//janji
				$this->Q['from']="janji".$tam;	
				$dari ="perjanjian_baru&cmd=janji_baru&lay=2".$tam;
				//$day.=$tam;
				$strcal =	$kal->mkcalendar($year,$month,$day);
		//die($dari);
		}
		
		//info department
		$sql = "SELECT name_formal,did FROM department where dept_type='0' ORDER BY name_formal desc"; //kecuali adm(17),rawat inap(5),lab(15)
		$rs = $base->dbquery($sql);
		//assign department
		//$tpl->assign(');

		$tpl1->assign(array(
					'VDEPT'			=>	$rs->getmenu2('did',$did,true,false,0,'class="textbox"'),
					'TUTUP'			=>	$base->getLang('Tutup'),
					'PILIH'			=> 	$base->getLang('Pilih Departemen'),
					'VHARI_VTGL'	=>	$harini,
					'BUTTON'		=>	"<input name=\"Button\" type=\"button\" class=\"btn btn-default\" value=\"".$base->getLang('TUTUP')."\" onClick=\"window.close();\">",
					'LIHAT'			=>	$base->getLang('Lihat'),
//					'KALENDER'		=>	$kal->mkcalendar($year,$month,$day),
					'KALENDER'		=>	$strcal,
					'VNUMDAY'		=>	$numday,
					'YEAR'			=>	$year,
					'VFROM'			=>	$this->get_var('from'),
					'FROM'			=>	$dari,
					'MONTH'			=>	$month,
					'DAY'			=>	$day,
					'LINK'			=> $link,
					'DID'			=>	$did,
					'PID'			=>	$pid,
					'VMOD'			=> $ref,
          			'VJAMIN'    	=> $jamin,
		  			'IS_PERJ'		=> $this->get_var('is_perj'),
		  
		  			'Jadwal_Dokter_Harian'		=> $base->getLang('Jadwal Dokter Harian'),
					'Departemen'				=> $base->getLang('Departemen'),
					'Dr'					=> $base->getLang('Dokter'),
					'Daftar_Dokter'				=> $base->getLang('Daftar Dokter'),
					'Jam_Praktek'				=> $base->getLang('Jam Praktek'),
					'Cari'						=> $base->getLang('Cari'),
					'DOKTER_BERHALANGAN_TAPI_ADA_DOKTER_PENGGANTI'	=> $base->getLang('Dokter berhalangan tapi ada dokter pengganti'),
		  			
					'SID'			=>	MYSID
					));
		
		$this->tpl = $tpl1;
	}/*}}}*/

	function check_slot_time_all($base,$next_time,$dsid, $is_get_from_console = false, $console = null)
	{
		$from = $this->get_var('from');
		$date_dimaksud = date("Y-m-d",$next_time);
		
		//$base->db->debug = false;

		$pasiens = array();
		if($is_get_from_console == true){
			$console->Q['dsid'] = $dsid;
			$console->Q['tanggal'] = $date_dimaksud;
			$slots = $console->sub_getRegSlotTime($base);
			$slots = json_decode($slots,true);
			$slots = $slots['response']['data'];
			
			foreach($slots as $slot){
				$pasien['pid'] = $slot['pid'];
				$pasien['nama_janji'] = $slot['nama'];
				$pasien['peid'] = $slot['peid'];
				$pasien['color'] = '#FFFFFF';
				$pasien['name'] = $slot['nama'];
				$pasien['color'] = '#FFDDDD';
				$pasien['no_urut'] = $slot['no_urut'];

				$pasiens[$slot['urutan']] = $pasien;
			}
		} else {
			$sql = "SELECT * FROM (
					SELECT a.regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
						, CASE WHEN d.pid=0 THEN a.nama_bebas ELSE d.name_real END as nama
						, 'f' as is_janji, b.urutan, b.dsid
					FROM regpatient a
					LEFT JOIN regpatient_sequence b ON b.regpid=a.regpid
									AND b.is_perjanjian='f'
									AND a.is_discharged='f'
									AND a.is_inpatient='f'
					INNER JOIN doctor_schedule c ON c.dsid=b.dsid
					LEFT JOIN person d ON d.pid=a.pid
					WHERE b.dsid = ".$dsid." AND DATE(b.reg_date) = '".$date_dimaksud."'
					UNION ALL
					SELECT NULL as regpid, a.pid, a.doctor_id, a.tgl_janji as waktu_periksa
						,CASE WHEN d.pid=0 THEN a.nama ELSE d.name_real END as nama
						, 't' AS is_janji, a.urutan, a.dsid
					FROM perjanjian a
					INNER JOIN doctor_schedule c ON c.dsid=a.dsid
					LEFT JOIN person d ON d.pid=a.pid
					WHERE a.dsid = ".$dsid." AND DATE(a.tgl_janji) = '".$date_dimaksud."'
				) x
				WHERE x.waktu_periksa IS NOT NULL
					AND x.dsid=".$dsid." AND DATE(x.waktu_periksa) = '".$date_dimaksud."'";
			$rs  = $base->dbQuery($sql);

			while(!$rs->EOF){
				$pasien['pid'] = $rs->fields['pid'];
				$pasien['nama_janji'] = $rs->fields['nama'];
				$pasien['peid'] = $rs->fields['peid'];
				$pasien['color'] = '#FFFFFF';
				
				if(!$rs->EOF) // ada pasien
				{
					$pasien['name'] = $rs->fields['nama'];
					$pasien['color'] = '#FFDDDD';
					$pasien['no_urut'] = $rs->fields['no_urut'];
				}
				$pasiens[$rs->fields['urutan']] = $pasien;
				$rs->moveNext();
			}
		}
		
		#$base->db->debug = true;
		return $pasiens;
	}
	
	function check_slot_time_boo($base,$doc_id,$did,$next_time,$until_time,$dsid,$no)
	{
		$from = $this->get_var('from');
		$timeToCheck['next_time'] = date("Y-m-d H:i:s",$next_time);
		$timeToCheck['until_time'] = date("Y-m-d H:i:s",$until_time);
		$date_dimaksud = date("Y-m-d",$next_time);
		//$max_no_urut = $this->get_max_no_urut($base,$dsid);
		$max_no_urut = 0; // ga kepakai
		
		//$base->db->debug = false;
		/*
		$sql = "SELECT * FROM (
					SELECT a.regpid, a.pid
						   ,a.doctor_id
						   ,a.waktu_periksa
						   ,c.name_real AS nama
						   ,'f' AS is_janji
						   ,a.no_urut
					FROM   regpatient a, doctor_schedule b, person c
					WHERE  a.is_discharged='f'
						   AND a.is_inpatient='f'
						   AND a.dsid=b.dsid
						   AND a.pid=c.pid
						   AND a.dsid=".$dsid."
						   AND a.waktu_periksa IS NOT NULL
						   AND a.waktu_periksa BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
					UNION ALL
					SELECT NULL AS regpid,a.pid, a.doctor_id, a.tgl_janji
						   ,(CASE WHEN b.pid IS NOT NULL THEN b.name_real
						   ELSE a.nama
						   END) AS nama
						   ,'t' AS is_janji
						   ,a.no_urut
					FROM   perjanjian a
					LEFT JOIN person b
					ON     a.pid=b.pid
					WHERE  a.dsid=".$dsid."
						   AND a.tgl_janji IS NOT NULL
						   AND a.tgl_janji BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
				) x";
		*/
			$sql = "
					SELECT * FROM (
					SELECT a.regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
					--		   , myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')'))) as nama
					, CASE WHEN d.pid=0 THEN a.nama_bebas ELSE d.name_real END as nama
						   , 'f' as is_janji, b.urutan, b.dsid
					FROM regpatient a
						 LEFT JOIN regpatient_sequence b ON b.regpid=a.regpid
													   AND b.is_perjanjian='f'
													   AND a.is_discharged='f'
													   AND a.is_inpatient='f'
						 INNER JOIN doctor_schedule c ON c.dsid=b.dsid
						 LEFT JOIN person d ON d.pid=a.pid
					WHERE b.urutan=".$no." AND b.dsid = ".$dsid." AND DATE(b.reg_date) = '".$date_dimaksud."'
					UNION ALL
					SELECT NULL as regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
--				   ,(CASE WHEN a.pid IS NOT NULL THEN myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')'))	 ELSE a.nama END) AS nama
					,CASE WHEN d.pid=0 THEN a.nama ELSE d.name_real END as nama
					, 't' AS is_janji, b.urutan, b.dsid
					FROM perjanjian a
						 LEFT JOIN regpatient_sequence b ON b.regpid=a.peid
						 INNER JOIN doctor_schedule c ON c.dsid=b.dsid
						 LEFT JOIN person d ON d.pid=a.pid
					WHERE b.urutan=".$no." AND b.dsid = ".$dsid." AND DATE(b.reg_date) = '".$date_dimaksud."'
					) x
					WHERE x.waktu_periksa IS NOT NULL
							AND x.urutan=".$no." AND x.dsid=".$dsid." AND DATE(x.waktu_periksa) = '".$date_dimaksud."' 
							--AND x.waktu_periksa BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
					";			
    $sql = "SELECT * FROM (
          SELECT a.regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
          --       , myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')'))) as nama
          , (CASE WHEN d.pid=0 THEN a.nama_bebas ELSE d.name_real END)||' '||(CASE WHEN a.is_discharged='t' THEN '<font>[PASIEN PULANG]</font>' ELSE ' ' END) as nama
               , 'f' as is_janji, b.urutan, b.dsid
          FROM regpatient a
             LEFT JOIN regpatient_sequence b ON b.regpid=a.regpid
                             AND b.is_perjanjian='f'
                             --AND a.is_discharged='f'
                             AND a.is_inpatient='f'
             INNER JOIN doctor_schedule c ON c.dsid=b.dsid
             LEFT JOIN person d ON d.pid=a.pid
          WHERE b.urutan=".$no." AND b.dsid = ".$dsid." AND DATE(b.reg_date) = '".$date_dimaksud."'
          UNION ALL
          /*SELECT NULL as regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
--           ,(CASE WHEN a.pid IS NOT NULL THEN myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')'))  ELSE a.nama END) AS nama
          ,CASE WHEN d.pid=0 THEN a.nama ELSE d.name_real END as nama
          , 't' AS is_janji, b.urutan, b.dsid
          FROM perjanjian a
             LEFT JOIN regpatient_sequence b ON b.regpid=a.peid
             INNER JOIN doctor_schedule c ON c.dsid=b.dsid
             LEFT JOIN person d ON d.pid=a.pid
          WHERE b.urutan=".$no." AND b.dsid = ".$dsid." AND DATE(b.reg_date) = '".$date_dimaksud."'*/

          SELECT NULL as regpid, a.pid, a.doctor_id, a.tgl_janji as waktu_periksa
--           ,(CASE WHEN a.pid IS NOT NULL THEN myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')'))  ELSE a.nama END) AS nama
          ,CASE WHEN d.pid=0 THEN a.nama ELSE d.name_real END as nama
          , 't' AS is_janji, a.urutan, a.dsid
          FROM perjanjian a
             INNER JOIN doctor_schedule c ON c.dsid=a.dsid
             LEFT JOIN person d ON d.pid=a.pid
          WHERE a.urutan=".$no." AND a.dsid = ".$dsid." AND DATE(a.tgl_janji) = '".$date_dimaksud."'
          ) x
          WHERE x.waktu_periksa IS NOT NULL
              AND x.urutan=".$no." AND x.dsid=".$dsid." AND DATE(x.waktu_periksa) = '".$date_dimaksud."' 
              --AND x.waktu_periksa BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'";
				//echo "<pre>".$sql."</pre><br><br>\n\n";
		$rs  = $base->dbQuery($sql);
		
		//$base->db->debug = false;
	
		$rs->fields['nama'] = str_replace('<font>','<font color="red" style="font-weight:bold;margin-left:20px">',$rs->fields['nama']);
		$pasien['pid'] = $rs->fields['pid'];
		$pasien['nama_janji'] = $rs->fields['nama'];
		$pasien['peid'] = $rs->fields['peid'];
		$pasien['color'] = '#FFFFFF';
		
		if(!$rs->EOF) // ada pasien
		{
			$pasien['name'] = $rs->fields['nama'];
			$pasien['color'] = '#FFDDDD';
			$pasien['no_urut'] = $rs->fields['no_urut'];
		}
		else
		{
			$nd = getdate();
			$now = mktime($nd['hours'],$nd['minutes'],$nd['seconds'],$nd['mon'],$nd['mday'],$nd['year']);
			#echo $next_time." - ".$now."<br>";
			if($next_time < $now) // waktunya sudah lewat
			{				
				$pasien['func'] = '';
				$pasien['color'] = '#E4E4E4';
			}
			else
			{				
				$pasien['func'] = '<input type="button" value="'.$base->getLang('Pilih waktu ini').'" class="btn btn-small btn-default" onclick="{CLICK}">';
				$pasien['no_urut'] = $max_no_urut + 1;
			}
		}
		#$base->db->debug = true;
		return $pasien;
	}

	function check_slot_time($base,$doc_id,$did,$next_time,$until_time,$dsid)
	{
		$from = $this->get_var('from');
		$timeToCheck['next_time'] = date("Y-m-d H:i:s",$next_time);
		$timeToCheck['until_time'] = date("Y-m-d H:i:s",$until_time);
		//$max_no_urut = $this->get_max_no_urut($base,$dsid);
		$max_no_urut = 1;
		
		$base->db->debug = false;
		/*
		$sql = "SELECT * FROM (
					SELECT a.regpid, a.pid
						   ,a.doctor_id
						   ,a.waktu_periksa
						   ,c.name_real AS nama
						   ,'f' AS is_janji
						   ,a.no_urut
					FROM   regpatient a, doctor_schedule b, person c
					WHERE  a.is_discharged='f'
						   AND a.is_inpatient='f'
						   AND a.dsid=b.dsid
						   AND a.pid=c.pid
						   AND a.dsid=".$dsid."
						   AND a.waktu_periksa IS NOT NULL
						   AND a.waktu_periksa BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
					UNION ALL
					SELECT NULL AS regpid,a.pid, a.doctor_id, a.tgl_janji
						   ,(CASE WHEN b.pid IS NOT NULL THEN b.name_real
						   ELSE a.nama
						   END) AS nama
						   ,'t' AS is_janji
						   ,a.no_urut
					FROM   perjanjian a
					LEFT JOIN person b
					ON     a.pid=b.pid
					WHERE  a.dsid=".$dsid."
						   AND a.tgl_janji IS NOT NULL
						   AND a.tgl_janji BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
				) x";
		*/
			$sql = "
					SELECT * FROM (
					SELECT a.regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
						   , myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')'))) as nama
						   , 'f' as is_janji, b.urutan
					FROM regpatient a
						 LEFT JOIN regpatient_sequence b ON b.regpid=a.regpid
													   AND b.is_perjanjian='f'
													   AND a.is_discharged='f'
													   AND a.is_inpatient='f'
						 INNER JOIN doctor_schedule c ON c.dsid=b.dsid
						 LEFT JOIN person d ON d.pid=a.pid
					UNION ALL
					SELECT NULL as regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
						   ,(CASE WHEN a.pid IS NOT NULL THEN myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')')))
							 ELSE a.nama END) AS nama, 't' AS is_janji, b.urutan
					FROM perjanjian a
						 LEFT JOIN regpatient_sequence b ON b.regpid=a.peid
						 INNER JOIN doctor_schedule c ON c.dsid=b.dsid
						 LEFT JOIN person d ON d.pid=a.pid
					) x
					WHERE x.waktu_periksa IS NOT NULL
							AND x.waktu_periksa BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
					";			
	
		// yang atas lemot
		
		$sql = "
		SELECT * FROM (
						SELECT a.regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
							, myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')'))) as nama
							, 'f' as is_janji, b.urutan
						FROM regpatient a
							LEFT JOIN regpatient_sequence b ON b.regpid=a.regpid
								AND b.is_perjanjian='f'
								AND a.is_discharged='f'
								AND a.is_inpatient='f'
							INNER JOIN doctor_schedule c ON c.dsid=b.dsid
							LEFT JOIN person d ON d.pid=a.pid
						WHERE b.reg_date IS NOT NULL
							AND a.dsid = ".$dsid."
							AND b.reg_date BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
						UNION ALL
						SELECT NULL as regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
								,(CASE WHEN a.pid IS NOT NULL THEN myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')')))
								ELSE a.nama END) AS nama, 't' AS is_janji, b.urutan
						FROM perjanjian a
								LEFT JOIN regpatient_sequence b ON b.regpid=a.peid
								INNER JOIN doctor_schedule c ON c.dsid=b.dsid
								LEFT JOIN person d ON d.pid=a.pid
						WHERE b.reg_date IS NOT NULL
							AND a.dsid = ".$dsid."
							AND b.reg_date BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
		) x
		";
		
		$rs  = $base->dbQuery($sql);
		
		$base->db->debug = false;
		
		$pasien['pid'] = $rs->fields['pid'];
		$pasien['nama_janji'] = $rs->fields['nama'];
		$pasien['peid'] = $rs->fields['peid'];
		$pasien['color'] = '#FFFFFF';
		
		if(!$rs->EOF) // ada pasien
		{
			$pasien['name'] = $rs->fields['nama'];
			$pasien['color'] = '#FFDDDD';
			$pasien['no_urut'] = $rs->fields['no_urut'];
		}
		else
		{
			$nd = getdate();
			$now = mktime($nd['hours'],$nd['minutes'],$nd['seconds'],$nd['mon'],$nd['mday'],$nd['year']);
			#echo $next_time." - ".$now."<br>";
			if($next_time < $now) // waktunya sudah lewat
			{
				$pasien['func'] = '';
				$pasien['color'] = '#E4E4E4';
			}
			else
			{
				$pasien['func'] = '<input type="button" value="'.$base->getLang('Pilih waktu ini').'" class="buttons" onclick="{CLICK}">';
				$pasien['no_urut'] = $max_no_urut + 1;
			}
		}
		#$base->db->debug = true;
		return $pasien;
	}

	function check_slot_time_old($base,$doc_id,$did,$next_time,$until_time,$dsid)
	{
		$from = $this->get_var('from');
		$timeToCheck['next_time'] = date("Y-m-d H:i:s",$next_time);
		$timeToCheck['until_time'] = date("Y-m-d H:i:s",$until_time);
		$max_no_urut = $this->get_max_no_urut($base,$dsid);
		
		$base->db->debug = false;
		/*
		$sql = "SELECT * FROM (
					SELECT a.regpid, a.pid
						   ,a.doctor_id
						   ,a.waktu_periksa
						   ,c.name_real AS nama
						   ,'f' AS is_janji
						   ,a.no_urut
					FROM   regpatient a, doctor_schedule b, person c
					WHERE  a.is_discharged='f'
						   AND a.is_inpatient='f'
						   AND a.dsid=b.dsid
						   AND a.pid=c.pid
						   AND a.dsid=".$dsid."
						   AND a.waktu_periksa IS NOT NULL
						   AND a.waktu_periksa BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
					UNION ALL
					SELECT NULL AS regpid,a.pid, a.doctor_id, a.tgl_janji
						   ,(CASE WHEN b.pid IS NOT NULL THEN b.name_real
						   ELSE a.nama
						   END) AS nama
						   ,'t' AS is_janji
						   ,a.no_urut
					FROM   perjanjian a
					LEFT JOIN person b
					ON     a.pid=b.pid
					WHERE  a.dsid=".$dsid."
						   AND a.tgl_janji IS NOT NULL
						   AND a.tgl_janji BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
				) x";
		*/
			$sql = "
					SELECT * FROM (
					SELECT a.regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
						   , myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')'))) as nama
						   , 'f' as is_janji, b.urutan
					FROM regpatient a
						 LEFT JOIN regpatient_sequence b ON b.regpid=a.regpid
													   AND b.is_perjanjian='f'
													   AND a.is_discharged='f'
													   AND a.is_inpatient='f'
						 INNER JOIN doctor_schedule c ON c.dsid=b.dsid
						 LEFT JOIN person d ON d.pid=a.pid
					UNION ALL
					SELECT NULL as regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
						   ,(CASE WHEN a.pid IS NOT NULL THEN myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')')))
							 ELSE a.nama END) AS nama, 't' AS is_janji, b.urutan
					FROM perjanjian a
						 LEFT JOIN regpatient_sequence b ON b.regpid=a.peid
						 INNER JOIN doctor_schedule c ON c.dsid=b.dsid
						 LEFT JOIN person d ON d.pid=a.pid
					) x
					WHERE x.waktu_periksa IS NOT NULL
							AND x.waktu_periksa BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
					";			

		$sql = "
		SELECT * FROM (
						SELECT a.regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
							, myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')'))) as nama
							, 'f' as is_janji, b.urutan
						FROM regpatient a
							LEFT JOIN regpatient_sequence b ON b.regpid=a.regpid
								AND b.is_perjanjian='f'
								AND a.is_discharged='f'
								AND a.is_inpatient='f'
							INNER JOIN doctor_schedule c ON c.dsid=b.dsid
							LEFT JOIN person d ON d.pid=a.pid
						WHERE b.reg_date IS NOT NULL
							AND b.reg_date BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
						UNION ALL
						SELECT NULL as regpid, a.pid, a.doctor_id, b.reg_date as waktu_periksa
								,(CASE WHEN a.pid IS NOT NULL THEN myconcats(d.name_real,myconcats(' (', myconcats(d.name_nick,')')))
								ELSE a.nama END) AS nama, 't' AS is_janji, b.urutan
						FROM perjanjian a
								LEFT JOIN regpatient_sequence b ON b.regpid=a.peid
								INNER JOIN doctor_schedule c ON c.dsid=b.dsid
								LEFT JOIN person d ON d.pid=a.pid
						WHERE b.reg_date IS NOT NULL
							AND b.reg_date BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
		) x
		";
	
		$rs  = $base->dbQuery($sql);
		
		$base->db->debug = false;
		
		$pasien['pid'] = $rs->fields['pid'];
		$pasien['nama_janji'] = $rs->fields['nama'];
		$pasien['peid'] = $rs->fields['peid'];
		$pasien['color'] = '#FFFFFF';
		
		if(!$rs->EOF) // ada pasien
		{
			$pasien['name'] = $rs->fields['nama'];
			$pasien['color'] = '#FFDDDD';
			$pasien['no_urut'] = $rs->fields['no_urut'];
		}
		else
		{
			$nd = getdate();
			$now = mktime($nd['hours'],$nd['minutes'],$nd['seconds'],$nd['mon'],$nd['mday'],$nd['year']);
			#echo $next_time." - ".$now."<br>";
			if($next_time < $now) // waktunya sudah lewat
			{
				$pasien['func'] = '';
				$pasien['color'] = '#E4E4E4';
			}
			else
			{
				$pasien['func'] = '<input type="button" value="'.$base->getLang('Pilih waktu ini').'" class="buttons" onclick="{CLICK}">';
				$pasien['no_urut'] = $max_no_urut + 1;
			}
		}
		#$base->db->debug = true;
		return $pasien;
	}
	
	function add_zero($str,$dstDigit=2)
	{
		$strLen = strlen($str);
		if($strLen >= $dstDigit) return $str;
		
		$numZero = $dstDigit - $strLen;
		$addZero = str_repeat("0", $numZero);
		$new_str = $addZero . $str;
		
		return $new_str;
	}
	
	function check_double_registration($base, $pid, $dsid, $hour=3) /*{{{*/
	{
		$sql = "SELECT 'ada' FROM regpatient
				WHERE  dsid=".$dsid."
					   AND is_discharged='f'
					   AND is_inpatient='f'
					   AND reg_date BETWEEN (now() - (INTERVAL '".$hour." hour')) AND now()
					   AND pid=".$pid."
				";
		$ada = $base->dbGetOne($sql);		
		return $ada;
	} /*}}}*/
	
	//function check_schedule_registration_poly($base, $dsid, $hour:1, $minute:50)
    function check_schedule_registration_poly($base, $dsid, $hour_start, $minute_start,$hour_end,$minute_end)
	{
		$sql = "SELECT a.start_hour, a.start_minute, a.end_hour, a.end_minute
				FROM doctor_schedule a
					 JOIN person b ON b.pid=a.pid
				WHERE a.dsid=$dsid";
		$rs = $base->dbQuery($sql);
		#echo $sql."<br><br>";
/*		$schedule_start = date('H:i', mktime($rs->fields['start_hour']-$hour,$rs->fields['start_minute']-$minute,0,date('m'),date('d'),date('Y')));
		$schedule_end = date('H:i', mktime($rs->fields['end_hour']+$hour,$rs->fields['end_minute']+$minute,0,date('m'),date('d'),date('Y')));
		$now = date('H:i', mktime(date('G'),date('i'),0,date('m'),date('d'),date('Y')));		
*/		//$schedule_start = mktime($rs->fields['start_hour']-$hour,$rs->fields['start_minute']-$minute,0,date('m'),date('d'),date('Y'));
		//$schedule_end = mktime($rs->fields['end_hour']+$hour,$rs->fields['end_minute']+$minute,0,date('m'),date('d'),date('Y'));
        //edit by icep
        $schedule_start = mktime($rs->fields['start_hour']-$hour_start,$rs->fields['start_minute']-$minute_start,0,date('m'),date('d'),date('Y'));
		$schedule_end = mktime($rs->fields['end_hour']+$hour_end,$rs->fields['end_minute']+$minute_end,0,date('m'),date('d'),date('Y'));
		$now = mktime(date('G'),date('i'),0,date('m'),date('d'),date('Y'));		
				
		if($now < $schedule_start || $now > $schedule_end)
		{
			return 'ada';
		}
		else
		{
			return '';
		}		
	}


	//Penyesuaian Blocking 1 jam sebelum estimasi pelayanan
	function check_schedule_registration_poly_lkp($base, $jam_janji)
	{
		$now = time();

		if (strlen($jam_janji) <= 5) {
			$jam_janji = date('Y-m-d') . ' ' . $jam_janji;
		}

		$before_time= $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='blocking_estimation'");

		$timestamp_janji = strtotime($jam_janji);
		$allowed_checkin_start = strtotime("-" . $before_time . " minutes", $timestamp_janji);

		if ($now < $allowed_checkin_start) {
			return 'Belum bisa check-in. Check-in dibuka mulai pukul ' . date('H:i', $allowed_checkin_start);
		}

		return '';
	}


    function check_schedule_registration_poly_lkp_old($base, $rs, $hour_start, $minute_start,$hour_end,$minute_end)
	{
		#echo $sql."<br><br>";
/*		$schedule_start = date('H:i', mktime($rs->fields['start_hour']-$hour,$rs->fields['start_minute']-$minute,0,date('m'),date('d'),date('Y')));
		$schedule_end = date('H:i', mktime($rs->fields['end_hour']+$hour,$rs->fields['end_minute']+$minute,0,date('m'),date('d'),date('Y')));
		$now = date('H:i', mktime(date('G'),date('i'),0,date('m'),date('d'),date('Y')));		
*/		//$schedule_start = mktime($rs->fields['start_hour']-$hour,$rs->fields['start_minute']-$minute,0,date('m'),date('d'),date('Y'));
		//$schedule_end = mktime($rs->fields['end_hour']+$hour,$rs->fields['end_minute']+$minute,0,date('m'),date('d'),date('Y'));
        //edit by icep
        $schedule_start = mktime($rs->fields['start_hour']-$hour_start,$rs->fields['start_minute']-$minute_start,0,date('m'),date('d'),date('Y'));
		$schedule_end = mktime($rs->fields['end_hour']+$hour_end,$rs->fields['end_minute']+$minute_end,0,date('m'),date('d'),date('Y'));
		$now = mktime(date('G'),date('i'),0,date('m'),date('d'),date('Y'));		
				
		if($now < $schedule_start)
		{
			return 'belum dimulai! Pasien dapat mulai didaftarkan pada jam '.date('H:i', $schedule_start).'!';
		}else if ($now > $schedule_end){
			return 'sudah selesai! Pasien hanya dapat didaftarkan hingga jam '.date('H:i', $schedule_end).'!';
		}
		else
		{
			return '';
		}		
	}

	function check_schedule_registration_poly_lkp_walk_in($base, $rs, $hour_start, $minute_start, $hour_end, $minute_end)
	{
		$schedule_start = mktime($rs->fields['start_hour']-$hour_start, $rs->fields['start_minute']-$minute_start, 0, date('m'), date('d'), date('Y'));
		$schedule_end = mktime($rs->fields['end_hour']+$hour_end, $rs->fields['end_minute']+$minute_end, 0, date('m'), date('d'), date('Y'));
		$now = mktime(date('G'), date('i'), 0, date('m'), date('d'), date('Y'));

		// Blocking sebelum jadwal praktek dimulai
		$minutes = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='blocking_estimation_walkin_bpjs'");
		$walk_in_allowed_start = mktime($rs->fields['start_hour'], $rs->fields['start_minute']-$minutes, 0, date('m'), date('d'), date('Y'));

		// Pengecekan khusus untuk walk-in
		if ($now < $walk_in_allowed_start) {
			return 'Untuk pasien walk-in BPJS dibuka '.$minutes. ' menit sebelum jam praktek. Silakan datang kembali pukul '.date('H:i', $walk_in_allowed_start);
		}

		// Pengecekan waktu reguler
		if($now < $schedule_start) {
			return 'belum dimulai! Pasien dapat mulai didaftarkan pada jam '.date('H:i', $schedule_start).'!';
		} else if ($now > $schedule_end) {
			return 'sudah selesai! Pasien hanya dapat didaftarkan hingga jam '.date('H:i', $schedule_end).'!';
		} else {
			return '';
		}
	}

	function sub_cek_jadwal_valid($base) /*{{{*/
	{
		$dsid = $this->get_var('dsid');
		$tgl = $this->get_var('tgl', date('Y-m-d'));
		$valid = true;

		$rs = $base->dbQuery("SELECT TRUE AS unschedule, b.pid_change, get_name(b.pid_change) AS nama_change, a.did
			FROM doctor_schedule a, doctor_unschedule b
			WHERE a.pid = b.pid
				AND a.dsid = $dsid
				AND to_date('$tgl', 'YYYY-MM-DD') BETWEEN b.mulai::date AND b.akhir::date");

		if ($rs->fields['unschedule'] == 't') {
			$valid = false;
			if ($rs->fields['pid_change'] != 0) {
				$list_dokter = array(
					array(
						'pid' => $rs->fields['pid_change'],
						'nama' => $rs->fields['nama_change'],
					),
				);
			} else {
  			$base->dbsetMode(ADODB_FETCH_ASSOC);
				$rs_dokter = $base->dbQuery("SELECT pid, nama FROM list_dokter a, doctor_dept b
					WHERE a.empid = b.empid
						AND b.did = {$rs->fields['did']}");
				$list_dokter = $rs_dokter->GetArray();
  			$base->dbsetMode(ADODB_FETCH_DEFAULT);
			}
		}

    header('Content-Type: application/json; charset=utf-8');
		echo json_encode(array(
			'valid' => $valid,
			'list_dokter' => $list_dokter,
		));
		die();

	} /*}}}*/

	/*
         * PARAM:
         * $name = name dari element select nya
         * $arrayData = array data option
         * $keyVal = index ke 0: value option | index ke 1: label option nya
         *         = bisa custom kalo key nya string: ['id', 'name'] / ['namena', 'labelna']
         * $selectedVal = selected value
         * $addEmpty = add empty option
         * $defaultText = text untuk opsi kosong
         * $attrs = atribut tambahan pada element
         *
         * kurang lebih sama kaya getmenu2
         *
         * */
        function _getMenuFromArray($name, $arrayData, $keyVal, $selectedVal = '', $addEmpty = false, $defaultText = '', $attrs = '') {
                $html = "<select name=\"$name\" $attrs>\n";

                // Tambahkan opsi kosong jika diminta
                if ($addEmpty) {
                    $label = $defaultText ?: '-- Pilih --';
                    $html .= "<option value=\"\">$label</option>\n";
                }

                // Loop isi array
                foreach ($arrayData as $key => $data) {
                    $selected = ($data[$keyVal[0]] == $selectedVal) ? 'selected' : '';
                    $html .= "<option value=\"".$data[$keyVal[0]]."\" $selected>".$data[$keyVal[1]]."</option>\n";
                }

                $html .= "</select>\n";
                return $html;
        }

		function _filterArray(array $array, callable $callback){
			$res = array();
			foreach ($array as $key => $value) {
				if ($callback($value, $key)) {
					array_push($res, $value);
				}
			}
			return $res;
		}
	
}
?>
