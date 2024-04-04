<?php
/**
 * @author Andy Agustian
 * Last edited: 2015/04/07 
*/
loadClass('dateparse');
class kiosk extends Modules{
	
	function kiosk(&$base,$submenu=""){
		if (!defined("BASE_LOADED")) die("KIOSK: base class not loaded");

		 //run parent's constructor
	    $this->Modules();

	    if (method_exists($this,"sub_$submenu"))
	    {
	      $func = "sub_$submenu";
	      $this->$func($base);
	    }
	    else htmldie("KIOSK: no submenu '$submenu' function");
	    return $this;
	}

	function sub_controller($base)/*{{{*/
	{

		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else return $this->sub_view_flow($base);
	}/*}}}*/

	function sub_regtype($base){
		$tpl = $base->_get_tpl('regtype.html');
		$this->tpl = $tpl;
	}

	function sub_mobileapps($base){
		$tpl = $base->_get_tpl('verify_qr.html');
		$this->tpl = $tpl;
	}

	/*
		name 		: view_flow
		description : function untuk menampilkan  menu kiosk outpatient 
	*/	
	function sub_view_flow($base)/*{{{*/
	{

		$tpl = $base->_get_tpl('reg-input.html');
		#$tpl->assign('title', 'Walk In');
		$tpl->assign('title', 'Pendaftaran Langsung');

		// sfii
		$doc_id = $this->get_var('doc_id');
		$did = $this->get_var('did');
		$dsid = $this->get_var('dsid');
		$tp = $this->get_var('tp');
		//sfiii
		$nobpjs = $this->get_var('nobpjs','');
		$tpl->assign('nobpjs', $nobpjs);
		$tpl->assign('tp',$tp);
		$tpl->assign('doc_id', $doc_id);		
		$tpl->assign('did', $did);
		$tpl->assign('dsid', $dsid);

		//$tpl->assign('IMG','images/doctor_flow.png');
		$this->tpl =& $tpl;
    //print_r($this->S['userdata']);
	}/*}}}*/

	// sfii
	function sub_view_flow_reg_new($base)/*{{{*/
	{

		$tpl = $base->_get_tpl('reg-input-baru.html');
		#$tpl->assign('title', 'Walk In');
		$tpl->assign('title', 'Pendaftaran Langsung');

		// sfii
		$doc_id = $this->get_var('doc_id');
		$did = $this->get_var('did');
		$dsid = $this->get_var('dsid');
		$tpl->assign('doc_id', $doc_id);		
		$tpl->assign('did', $did);
		$tpl->assign('dsid', $dsid);

		//$tpl->assign('IMG','images/doctor_flow.png');
		$this->tpl =& $tpl;
    //print_r($this->S['userdata']);
	}/*}}}*/

	/*
		name 		: appointment
		description : function untuk menampilkan  menu 
		              kiosk outpatient appointment
	*/	
	function sub_appointment($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('reg-input.html');
		$tpl->assign('title','');
		$this->tpl =& $tpl;

	}/*}}}*/

	/*
		name 		: appointment
		description : function untuk menampilkan  menu kiosk checkin 
					  outpatient appointment
	*/	
	function sub_appointment_checkin($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('reg-input.html');
		#$tpl->assign('title','Check In');
		$tpl->assign('title', 'Registrasi Ulang');
		$this->tpl =& $tpl;

	}/*}}}*/

	function sub_info($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('index-mini.html');
		$this->tpl =& $tpl;

	}/*}}}*/

	function sub_mini_menu($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('mini_menu.html');
		$this->tpl =& $tpl;

	}/*}}}*/

	function sub_mini_services($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('mini_services.html');
		$this->tpl =& $tpl;

	}/*}}}*/

	function sub_walk_verification($base)
	{
		$tpl = $base->_get_tpl('reg-birthdate.html');
		// sfii
		$tpl->defineDynamicBlock('row_dok');
		$doc_id = $this->get_var('doc_id');
		$did = $this->get_var('did');
		$dsid = $this->get_var('dsid');
		$nama = $this->get_var('nama');
		$tgl_lahir = $this->get_var('tgl_lahir');

		$pid = $this->get_var('rm');

		//sfiii
		$tpl->assign('nobpjs', $this->get_var('nobpjs',''));

		// sfii
		if($pid !=''){
			$pid_q = 'AND a.pid='.$pid.'';
		}else{
			$pid_q = '';
		};
		if($nama !=''){
			$nama_q = "AND a.name_real like '%".strtoupper($nama)."%'";
		}else{
			$nama_q = '';
		};

		if($tgl_lahir !=''){
			$tgl_lahir_q = "AND  a.date_birth = DATE('".$tgl_lahir."')";
		}else{
			$tgl_lahir_q = '';
		};





		$d = new Dateparse();
		//sfii2 : tambah AND a.pid<>'0' AND a.pid > 1 AND a.merge_pid is null
		$sql  = " SELECT a.*,IS_PATIENT_ADMIT(a.pid) AS is_admitted, get_patient_regpid(a.pid) AS regpid, age(a.date_birth) as usia 
					FROM person a 
					-- sfii
					--WHERE a.pid='{$pid}' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f' 
					WHERE a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f' AND a.pid<>'0' AND a.pid > 1 AND a.merge_pid is null  ".$pid_q.$nama_q.$tgl_lahir_q."


					--tatambah jadi NIKES
					--WHERE a.nikes='{$pid}' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f'
					";

	    // if ($this->S['userdata']->pid=='1') var_dump($sql);die();
		// $this->myprint_r($sql);
		$rs = $base->dbquery($sql);
    	if ($rs->EOF){
    		$this->tpl = $base->getMessagePage($base->getLang("Data #{$pid} ".$base->getLang('tidak ditemukan').""));
      		return;
    	}
    	// sfii tambah while
    	$no =0; 
    	while (!$rs->EOF) {

	    	//$tpl->assign('VERIFY_MSG',$base->getLang('Medical Record Number & Birth Date Is Verified <br/>Click <b>Next</b> Button To Continue'));
			$tpl->assign('VERIFY_MSG',$base->getLang('Nomor Rekam Medis & Tanggal Lahir Telah Sesuai <br/>Klik Tombol <b>Lanjut</b> Untuk Melanjutkan Proses Registrasi'));

	    	$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs->fields['usia'])));
			$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';
			// sfii
	    	// $tpl->assign(array(
	    	$tpl->assignDynamic('row_dok',array(
		      	'PHOTO'         =>  $this->show_person_photo($rs->fields['pid'],$rs->fields['photo']),
		      	'VNOREKMED'     => $this->get_medical_record_id($rs->fields['pid']),
		      	'VNAMA_PASIEN'  => ucwords($rs->fields['name_real']),
		      	'VTP_LAHIR'     => "{$rs->fields['birth_place']} &nbsp;",
		      	'VTGL_LAHIR'    => $rs->fields['date_birth'],
				'AGE'			=>	$usia,
		      	'VJK'           => ucwords($base->getLang($this->get_sex($rs->fields['sex']))),// . "&nbsp;",
		      	'VJLN_RUMAH'    => ($rs->fields['addr_str1']=='') ? "{$rs->fields['addr_str']}" : "{$rs->fields['addr_str1']}", // v2 nyimpannya di addr_str
		      	// sfii
		      	'DOC_ID' => $doc_id,
		      	'DID' => $did,
		      	// 'RM' => $pid,
		      	'RM' => $rs->fields['pid'],
		      	'DSID' =>$dsid,
		      	'NO' => $no,
		      ));
	    	$no++;
	    	$tpl->parseConcatDynamic('row_dok');
			$rs->movenext();
    	}

		 /* add gi 2018 07 25 */
                $nobpjs = $this->get_var('nobpjs');
                $pid = $this->get_var('rm');
                $did = $this->get_var('did');
                $dnow = date('Y-m-d');
                $alert = $talert = 'no';
                if($nobpjs) {
                        $lastreg = $base->dbGetOne("SELECT DATE(discharge_date + interval '5 days') FROM regpatient WHERE pid = $pid and ifirm_id IN (6777) /*(6730,6728,6744)*/ ORDER BY regpid DESC LIMIT 1");
                        if( $lastreg && $lastreg > $dnow) {

                                if($did == '18') { // daftar ke igd
                                        $alert = $base->getlang("pasien berobat kurang dari 5 hari");
                                        $talert = "allow";
                                }else{ // blok
                                        $alert = $base->getlang("pasien berobat kurang dari 5 hari");
                                        $talert = "block";
                                }

                        }
                }

                $tpl->assign(array(
                        "ALERTBPJS"     => $alert,
                        "TALERTBPJS"    => $talert
                ));

                /* end add gi */


		$this->tpl =& $tpl;
	}


	function sub_walk_services($base){

		$tpl = $base->_get_tpl('reg-walk.html');
		$this->tpl =& $tpl;

	}

	/*
		name        : walk_list_doctor
		descriptoin : menampilkan daftar doctor walkin registration
	*/
	function sub_walk_list_doctor($base){

		$tpl = $base->_get_tpl('docsel.html');
		$this->tpl =& $tpl;
	}

	/*
		name        : display_polyclinic
		descriptoin : menampilkan daftar polyclinic
	*/
	function sub_display_polyclinic($base){

#		$base->db->debug=true;

		$is_appointment = $this->get_var('is_appointment');

		//untuk tanggal
		$year  = date('Y'); 
		$month = date('m') ;
		$day   = date('j');
		$tstamp = mktime(date('G'),0,0,$month,$day,$year);
		$dates  = getdate($tstamp);
		$numday = $dates['wday'];

		$result = array();

		if($is_appointment=='false'){
			 $sql = " SELECT ls.did ,ls.name_short,ls.name_formal, count(ls.doc_id) as available
				   , (select x.urutan_tampilan_kiosk from department x where x.did = ls.did) as urutan_kios	
				   FROM fn_kiosk_get_schedule_dcoter_by_numday($numday) ls 
				  WHERE ls.dept_type=0
				   AND DATE_PART('HOUR',now())>= (ls.start_hour-3)
      			   AND DATE_PART('HOUR',now())<= ls.end_hour
      			   --AND ls.did not in (4,43)
    			  GROUP BY ls.did , ls.name_short ,ls.name_formal
				ORDER BY ls.name_short
				  ";
			$sql = "SELECT data_poli.*  FROM (".$sql.") data_poli ORDER BY data_poli.urutan_kios";
		}else{
			
			$sql = "SELECT x.did,x.name_short,x.name_formal,count(x.did) as available FROM (
						SELECT ls.did ,ls.name_short,ls.name_formal
				   		 FROM fn_kiosk_get_all_schedule_docter() ls 
				  		WHERE ls.dept_type=0 --AND ls.did not in (4,43)
    			  		GROUP BY ls.did , ls.name_short ,ls.name_formal ,ls.doc_id
				  		ORDER BY ls.name_short) x
                  group by x.did,x.name_short,x.name_formal
                  order by x.did";
		}
       
		//echo $sql;		  
    	$rs = $base->dbquery($sql);

    	if(!$rs->EOF){
    		$x=0;
    		while(!$rs->EOF){

    			$rows[$x]['did'] = $rs->fields['did'];
    			//$rows[$x]['dept_code'] = $rs->fields['dept_code'];
    			$rows[$x]['short_name'] = $rs->fields['name_short'];
    			$rows[$x]['full_name'] = $rs->fields['name_formal'];
    			$rows[$x]['available_doctor'] = $rs->fields['available'];
    			$rs->moveNext();
    			$x++;
    		}
    		$result = array(
    				'success'=>true,
    				'data'=>$rows,
    				'message'=>''
    			);

    	}else{
    		$result = array(
    				'success'=>false,
    				'data'=>null,
    				'message'=>'Poliklinik not found!'
    			);

    	}
    	echo json_encode($result);
    	die();
	}

	/*
		name        : display_doctor
		description : model untuk menampilkan list dokter
	*/
	function sub_display_doctor($base){
		// $base->db->debug=true;
		//untuk tanggal
		$year  = date('Y'); 
		$month = date('m') ;
		$day   = date('j');
		$tstamp = mktime(date('G'),0,0,$month,$day,$year);
		$dates  = getdate($tstamp);
		$numday = $dates['wday'];
		$today = date('Ymd');

		$did = $this->get_var('did');
		$appointment = $this->get_var('appointment');
		$debug = $this->get_var('debug',false);

		$base->db->debug = $debug;

		
		if($appointment!=""){
			$sql = "SELECT ds.doc_id,ds.name_real,ds.name_formal,ds.photo,ds.sex,ds.birth_place,ds.date_birth,ds.did 
						   ,(SELECT  array_to_string( ARRAY(                     
								select  fn_dow(x.weekday)
								FROM fn_kiosk_get_all_schedule_docter()x 
								WHERE x.did=ds.did and x.doc_id=ds.doc_id
								order by x.weekday asc ),', ')) as sch
					  FROM fn_kiosk_get_all_schedule_docter() ds 
					 WHERE ds.did=$did
					 GROUP BY ds.doc_id,ds.name_real,ds.name_formal,ds.photo,ds.sex,ds.birth_place,ds.date_birth,ds.did 
					 ORDER BY ds.name_real";

		}else{

			$sql = " SELECT * ,lpad(ls.start_hour::varchar,2,'0')||':'||lpad(ls.end_minute::varchar,2,'0') as start
       					,lpad(ls.end_hour::varchar,2,'0')||':'||lpad(ls.end_minute::varchar,2,'0') as end
       					,(CASE WHEN (select count(dwb.dsid)  from doctor_work_begin dwb where dwb.doc_id=ls.doc_id and dwb.dsid=ls.dsid and DATE(dwb.date_work)='{$today}')=0 then
                     false else true END) as is_started
				   FROM fn_kiosk_get_schedule_dcoter_by_numday($numday) ls 
				     WHERE ls.did NOT IN (5) and ls.did = $did										
					order by
						case when ls.did = 50 then 0 
                                        		when ls.did = 253 then 1 
                                        		when ls.did = 8 then 2
                                        		when ls.did = 10 then 3 
                                        		when ls.did = 256 then 4 else 99 end,  
						ls.name_formal ASC
				   -- sfii
				  -- WHERE ls.did=$did

				    --AND DATE_PART('HOUR',now())>= (ls.start_hour-3) OLD
				    --AND DATE_PART('HOUR',now())<= ls.end_hour

				    ";
				    /*sfii
				    AND ls.end_hour >= '".date('H')."'  AND ls.end_minute >= '".date('i')."'*/
		}

// var_dump(date("d"));die();
		
	    // echo $sql;	

		$rs = $base->dbquery($sql);	

		if(!$rs->EOF){
    		$x=0;
    		while(!$rs->EOF){
	    		// sfii
	 			// cek toleransi waktu

    			
    			

    			
    			



				
				// $sminuu = $rs->fields['start_minute'];
				// $shourr = $rs->fields['start_hour'];
				// $start_timee = mktime($shourr,$sminuu,0,$month,$day,$year);
				
				//sfiii
				//$toleransi= $base->dbgetOne("select data from configs_rs WHERE confname = 'reg_praktek_dr_before'");
				$toleransi= $base->dbgetOne("select data from configs_rs WHERE confname = 'reg_praktek_dr_before_kiosk'");

				$toleransii = explode(":",$toleransi);

				// $jam = intval($shourr)-intval($toleransii[0]);
				// $menit = intval($sminuu)-intval($toleransii[1]);
				// $jam = $this->add_zero($jam,2);
				// $menit = $this->add_zero($menit,2);
				// if($jam == -3){
				// 	$jam = 21;
				// }else if($jam == -2){
				// 	$jam = 22;
				// }else if($jam == -1){
				// 	$jam = 23;
				// }
				// $waktu_toleransi = "".$year."-".$month."-".$day." ".$jam.":".$menit.":00";
				// $waktu_sekerang = "".$year."-".$month."-".$day." ".date("H:i:s");
				
				// // var_dump(date("H:i:s"));die();

				
				// $awal  = strtotime($waktu_toleransi);
				// $akhir = strtotime($waktu_sekerang);
				
				// $diff  = $awal - $akhir;

				// $jamt   = floor($diff / (60 * 60));
				// $menit = $diff - $jam * (60 * 60);
				// $menit = $menit/60;

				




				// print_r(intval($jamt));
				// print_r('    :');
				// print_r($rs->fields['start_hour']);



				// if(intval($jamt)>0){
				// 	$closed = 'style="position: relative; z-index: -17;"';
				// 	print_r('   :sukses');
				// }else{
				// 	$closed = '';
				// }
				// print_r('<pre>');

		
				//sfiii :di hide
				/*$hour_toleransi = intval($rs->fields['start_hour']) - intval($toleransii[0]);
				
				if(intval(date("H")) <= intval($rs->fields['end_hour']) AND intval(date("H")) >= $hour_toleransi){
    				$closed ='aman';
    			}else{
    				$closed = 'waktu_habis';
    			}*/
				
			

			//sfiii : waktu toleransi
				//cek waktu malam / siang
				$start_hourr = intval($rs->fields['start_hour']);
				// if($start_hourr >= 12){
				// 	$am_pm = 'PM';
				// }else{
				// 	$am_pm = 'AM';
				// }

				// if($am_pm != date("A")){
				// 		$start_hourr = 	$start_hourr + 24;				
				// }
				
				$start_hour_toleransi = $start_hourr - (intval($toleransii[0]));
				$start_hour_toleransii = $start_hour_toleransi * 60;
				$start_menit_toleransi = intval($rs->fields['start_minute']) - intval($toleransii[1]);
				$start_all_toleransi = $start_hour_toleransii +  $menit_toleransi;

				$end_hour_toleransi = intval($rs->fields['end_hour']);
				$end_hour_toleransii = $end_hour_toleransi * 60;
				$end_menit_toleransi = intval($rs->fields['end_minute']);
				$end_all_toleransi = $end_hour_toleransii +  $end_menit_toleransi;




				$jam_sekarang = intval(date("H")) * 60;
				$menit_sekarang = intval(date("i"));
				$waktu_sekarang = $jam_sekarang + $menit_sekarang;

				// print_r($waktu_sekarang);print_r('<br>');
				// print_r($start_all_toleransi);print_r('<br>');
				// print_r($end_all_toleransi);print_r('<br>');print_r('<br>');



				if(intval($waktu_sekarang) <= intval($end_all_toleransi) AND intval($waktu_sekarang) >= $start_all_toleransi){
    				$closed ='aman';
    			}else{
    				$closed = 'waktu_habis';
    			}


				//sfiii end





			if($rs->fields['max_slot'] != '' OR $rs->fields['max_slot'] != NULL){
				$vkuota = intval($rs->fields['max_slot']);
			}else{
				// sfii disesuaikan dengan coding di Jadwal Dokter Harian (jadwal_Dokter.inc)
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
				$nom = 1;
				while($next_time < $finish_time)
				{	

					$next_time = mktime($shour,$minute+$add_minute,0,$month,$day,$year);
					$until_time = mktime($shour,$minute+$add_minute+$per_duration,0-1,$month,$day,$year);
					$add_minute += $per_duration;
					$nom++;
				}
				$vkuota = $nom-1;
			}


    			// sfii
    			// $spesial = ($rs->fields['dsid']) ? $base->dbGetOne('SELECT keterangan FROM doctor_schedule WHERE dsid = '.$rs->fields['dsid']) : '-';
				$jml = ($appointment!="")?"":$this->_sum_patient_by($base,$rs->fields['dsid'],$today);
				if(($vkuota-$jml)<=0){
					$closed = 'kuota_habis';
				}

    			$spesial = ($spesial) ? $spesial : '-';
    			$rows[$x]['pid'] = $rs->fields['doc_id'];
    			$rows[$x]['did'] = $rs->fields['did'];
    			$rows[$x]['dsid'] = ($appointment!="")?"": $rs->fields['dsid'];
    			$rows[$x]['sch'] = ($appointment!="")?$rs->fields['sch']:""; 
    			$rows[$x]['name_formal'] = $rs->fields['name_formal'];
    			$rows[$x]['name_real'] = $rs->fields['name_real'];
    			$rows[$x]['start_hour'] = ($appointment!="")?"":$rs->fields['start'];
    			$rows[$x]['end_hour'] = ($appointment!="")?"":$rs->fields['end'];
    			// sfii
    			// $rows[$x]['is_started'] = ($appointment!="")?"":$rs->fields['is_started'];
    			$rows[$x]['is_started'] = "t";

    			// $rows[$x]['jml'] = ($appointment!="")?"":$this->_sum_patient_by($base,$rs->fields['dsid'],$today);
    			$rows[$x]['jml'] = $jml;
    			$rows[$x]['daily_room'] = ($appointment!="")?"":$rs->fields['daily_room'];
    			
    			$rows[$x]['photo'] = $this->show_dokter_photo($rs->fields['doc_id'],$rs->fields['photo']);
    			/// sfii
    			// $rows[$x]['kuota']	= ($appointment!="")?"":$rs->fields['max_slot'];
    			$rows[$x]['kuota']	= $vkuota-$jml;
    			$rows[$x]['spesialis'] = $spesial;

    			// cek toleransi

				$rows[$x]['close_class'] = $closed;    			
    			$rs->moveNext();
    			$x++;
    		}
    	
    		$result = array(
    				'success'=>true,
    				'data'=>$rows,
    				'message'=>''
    			);

    	}else{
    		$result = array(
    				'success'=>false,
    				'data'=>null,
    				'message'=>'Poliklinik not found!'
    			);

    	}
    	echo json_encode($result);
    	die();
	}

	function sub_walkin_confrmation_patient($base){

		$tpl = $base->_get_tpl('reg-confirm.html');
		
		$did 	= $this->get_var('did');
		$mrid 	= $this->get_var('rm');
		$doc_id = $this->get_var('doc_id');
		$dsid 	= $this->get_var('dsid');
		//$date 	= $this->get_var('date');
		$is_appointment = $this->get_var('is_appointment');
		$date 	= date('Y-m-d');
		$nobpjs = $this->get_var('nobpjs');

		$tpl->assign('nobpjs',$nobpjs);

		// nomor urut
		$sql = "SELECT fn_kiosk_get_no_urut('$date',$dsid) as urutan";
        $nomer_urut = ((int) $base->dbGetOne($sql));

		// Jam praktek dokter
		$sql_sc = "SELECT start_hour,start_minute,end_hour,spare_time FROM doctor_schedule WHERE dsid='$dsid'";
  		$rs_sc=$base->dbquery($sql_sc);
    	$start_hour = $rs_sc->fields['start_hour'];
    	$start_minute = $rs_sc->fields['start_minute'];

		// waktu periksa
		$tstamp_periksa = mktime(intval($start_hour),intval($start_minute)*$nomer_urut,00,date("m",strtotime($date)),date("d",strtotime($date)),date("Y",strtotime($date)));
		$reg_date = date('d M Y - H:i',$tstamp_periksa);
		$tpl->assign('waktu',$reg_date);


		// data department
		$sql_dept = "SELECT * FROM department where did=$did";
		$rs_dept = $base->dbquery($sql_dept);
		if (!$rs_dept->EOF){
			$tpl->assign(array(
					'department_name'=>ucwords($rs_dept->fields['name_formal']),
				));

		}

		// data doctor
		$sql_doctor = "SELECT *,age(date_birth) as usia  FROM person where pid=$doc_id";
		$rs_doctor = $base->dbquery($sql_doctor);
		if (!$rs_doctor->EOF){
			$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs_doctor->fields['usia'])));
			$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';
			$tpl->assign(array(
					'doctor_name_real'=>ucwords($rs_doctor->fields['name_real']),
				));

		}

		// data person 
		$sql_person = "SELECT *,age(date_birth) as usia  FROM person where pid=$mrid"; //tatambah jadi NIKES
		//$sql_person = "SELECT *,age(date_birth) as usia  FROM person where nikes='{$mrid}'";
		$rs_person = $base->dbquery($sql_person);
		if (!$rs_person->EOF){
			$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs_person->fields['usia'])));
			$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';
			$tpl->assign(array(
					'rm'=>$this->get_medical_record_id($rs_person->fields['pid']),
					'name_real'=>ucwords($rs_person->fields['name_real']),
					'birth_place'=>$rs_person->fields['birth_place'],
					'birth_date'=>$rs_person->fields['date_birth'],
					'sex'=>ucwords($base->getLang($this->get_sex($rs_person->fields['sex']))),
					'usia'=>$usia
					
				));
		}


		#$label = ($is_appointment=="true") ? 'CheckIn' : 'Register';
		$label = ($is_appointment=="true") ? 'Registrasi Ulang' : 'Registrasi';
		$tpl->assign('label',$label);	

		$this->tpl =& $tpl;
	}

	/*
		name  		: sub_walkin_registration_patient
		description : 
	*/
	function sub_walkin_registration_patient($base){
		// $base->db->debug=true;

		$dsid 	= $this->get_var('dsid');
		$doc_id = $this->get_var('doc_id');
		$did 	= $this->get_var('did');
		$mrid 	= $this->get_var('mrid');
		$verification = $this->get_var('verification');
		$date 	= date('Y-m-d');
		//sfiii
		$nobpjs = trim($this->get_var('nobpjs',''));

		//print_r($_POST);
		$chek = $this->_kiosk_check_is_admitted($base,$mrid,$did);
		//print_r($chek);
		$type = $this->get_var("type");
		$peids          = $this->get_var('peid');

		$jum_kunjungan = $base->dbGetOne("SELECT count(regpid) as jumlah FROM regpatient WHERE pid = $mrid AND current_dept_nr = 23 AND reg_date > now()- interval '1 week'");
		if($jum_kunjungan < 2){
		if($chek['success']==true){

			$base->db->beginTrans();	

		    // Nomor Urut
	        //ver 4
	        // $sql = "SELECT fn_kiosk_get_no_urut('$date',$dsid) as urutan";
		    // $nomer_urut = ((int) $base->dbGetOne($sql));	
		    //$nomer_urut = $base->dbGetOne("SELECT MAX(urutan) FROM regpatient_sequence WHERE doc_id = $doc_id AND dsid = $dsid AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = DATE(NOW())") + 1;
		//$new_no_urut_sequence = $base->dbGetOne("SELECT COUNT(*) FROM regpatient_sequence WHERE doc_id=".$doc_id." AND dsid = {$dsid} AND is_perjanjian='f' AND date(reg_date) =date(now())");
		$new_no_urut_sequence = $base->dbGetOne("SELECT MAX(urutan_orig) FROM regpatient_sequence WHERE doc_id=".$doc_id." AND dsid = {$dsid} AND date(reg_date) =date(now())");
                $this->P['urutan'] = $new_no_urut_sequence+1;

		$cek_clot = $base->dbGetOne("
			SELECT
				(CASE WHEN count(a.regpid) > COALESCE(b.max_slot,0) THEN 't' ELSE 'f' END) as is_full
			FROM
				regpatient a
			LEFT JOIN doctor_schedule b ON (a.dsid=b.dsid)
			WHERE
				date(a.reg_date)=date(now())
			AND a.dsid=".$dsid." and a.doctor_id=".$doc_id."
			AND b.is_slot IS TRUE
			GROUP BY b.max_slot, b.is_slot
		");

		if($cek_clot=='t'){
			$result = array(
                                'success'	=> false,
                                'message'	=> $base->getLang('Slot jadwal dokter sudah penuh'),
                                'data'		=> null
                        );

	                echo json_encode($result);
			die();
		}

                $lock_sql = "SELECT * FROM regpatient_sequence WHERE doc_id = ".$doc_id." AND dsid=$dsid AND is_perjanjian='f' AND date(reg_date) =date(now()) FOR UPDATE";
                $base->dbQuery($lock_sql);
               // $nourutannya = $base->dbGetOne("SELECT COUNT(*) FROM regpatient_sequence WHERE doc_id=".$doc_id." AND dsid=$dsid AND is_perjanjian='f' AND date(reg_date) =date(now())");
                $nourutannya = $base->dbGetOne("SELECT MAX(urutan_orig) FROM regpatient_sequence WHERE doc_id=".$doc_id." AND dsid=$dsid AND date(reg_date) =date(now())");
                $nomer_urut = $nourutannya+1;

		/* Registrasi dari mobile */
		if($peids != ''){
                        $c_peid = $base->dbQuery("SELECT * FROM perjanjian WHERE peid = {$peids}");
                        $nomer_urut = $c_peid->fields['no_urut'];
                }
	
			// new regpid
			$newregpid = $base->dbGetOne("select nextval('regpatient_regpid_seq')");

			// Jam praktek dokter
			$sql_doc = "SELECT start_hour,start_minute,end_hour,spare_time FROM doctor_schedule WHERE dsid='$dsid'";
      		$rs_doc=$base->dbquery($sql_doc);
        	$start_hour = $rs_doc->fields['start_hour'];
        	$start_minute = $rs_doc->fields['start_minute'];
        	$spare_time = $rs_doc->fields['spare_time'];
        	$end_hour 	= $rs_doc->fields['end_hour']+$this->toleransi_jadwal;

        	// docter & poli
        	$sql_poli = "select name_real,name_formal FROM fn_kiosk_get_all_schedule_docter() where dsid='$dsid'";
        	$rs_poli=$base->dbquery($sql_poli);
        	$doc_name = $rs_poli->fields['name_real'];
        	$poli     = $rs_poli->fields['name_formal'];

			// waktu periksa
			//$start_minute = ($nomer_urut!=1)?(($rs_doc->fields['start_minute']==0)?(($rs_doc->fields['spare_time']==0)?$base->kcfg['lama_periksa']:$rs_doc->fields['spare_time']):$rs_doc->fields['start_minute']):0;
		    $kali = ($nomer_urut>1)?($nomer_urut-1):$nomer_urut;
            $tambahan = (($rs_doc->fields['spare_time']==0)?$base->kcfg['lama_periksa']:$rs_doc->fields['spare_time'])*kali;
		    $tstamp_periksa = mktime(intval($start_hour),(intval($start_minute+$tambahan)),00,date("m",strtotime($date)),date("d",strtotime($date)),date("Y",strtotime($date)));
			//$tstamp_periksa = mktime(intval($start_hour),intval($start_minute)*$nomer_urut,00,date("m"),date("d"),date("Y"));
			$reg_date = date('Y-m-d H:i:s',$tstamp_periksa);

			// person
			 $sql_person = "SELECT *,age(date_birth) as usia  FROM person where pid=$mrid"; //tatambah jadi NIKES
			//$sql_person = "SELECT *,age(date_birth) as usia  FROM person where nikes='{$mrid}'";
			$rs_person = $base->dbquery($sql_person);

			if($peids != ''){
				$sql_appointment = "
				      SELECT peid, pid, true AS status
				      FROM perjanjian
				      WHERE
				      referrer_dr = 'mobile appointment'
				      AND DATE(tgl_janji) = DATE(NOW())
				      AND pid = $mrid AND peid = $peids
				      ORDER BY peid DESC LIMIT 1
				";
				$cek_appointment = $base->dbQuery($sql_appointment);
			
			  $ok = $base->dbQuery("
			    INSERT INTO perjanjian_for_backup (
			      peid, pid, nama, alamat, telp_kantor, nama_kantor, tgl_janji, did, doctor_id, telp, create_id, create_time, dsid, hcid, sex, urutan, date_birth, birth_place, no_urut, hrid, hbid, notes, pid_call, time_call, tipe_janji, regpid, is_refer, doc_change, referrer_dr, kode_booking, no_rujukan_bpjs, no_bpjs, is_asuransi, delete_id, delete_time
			    )
			    SELECT
			      peid, pid, nama, alamat, telp_kantor, nama_kantor, tgl_janji, did, doctor_id, telp, create_id, create_time, dsid, hcid, sex, urutan, date_birth, birth_place, no_urut, hrid, hbid, notes, pid_call, time_call, tipe_janji, regpid, is_refer, doc_change, referrer_dr, kode_booking, no_rujukan_bpjs, no_bpjs, is_asuransi, -9999, 'now()'
			    FROM
			      perjanjian
			    WHERE peid = $peids;
			  ");
			}

			$name_real = ucwords($rs_person->fields['name_real']) ;
			$birthdate = $rs_person->fields['date_birth'];
			$sex  	= $rs_person->fields['sex'];
			$medrec = $this->get_medical_record_id($rs_person->fields['pid']);
			$usia 	= str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs_person->fields['usia'])));
			$usia 	= ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';
			$age 	= $usia;


			$sql = "SELECT * FROM regpatient WHERE regpid=-1";
			$rs = $base->dbquery($sql);
			$ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM person WHERE pid = ".$rs_person->fields['pid']);
			$record['regpid'] 			= $newregpid;
			$record['pid'] 				= $mrid; //tatambah jadi NIKES
			//$record['pid'] 				= $rs_person->fields['pid'];
			$record['dsid'] 			= $dsid;
			$record['doctor_id'] 		= $doc_id;
			$record['current_dept_nr'] 	= $did;
			$record['referrer_dr'] 		= 'kiosk walkin';
			$record['reg_date']    		= "now()";
			$record['create_time']		= "now()";
			$record['is_inpatient'] 	= 'f';
			$record['is_icu'] 			= 'f';
			$record['is_discharged'] 	= 'f';		 
			$record['is_in_dept']  		= 'f';
			$record['is_perjanjian'] 	= 'f';
			$record['v_counter'] 		= $nomer_urut;
			$record['urutan'] 			= $nomer_urut;
			$record['no_urut'] 			= $nomer_urut;
			$record['reg_type'] 		= 'V';
			$record['create_id']   		= $base->kcfg['kiosk'];//'-1';//$this->S['userdata']->pid;   // butuh penanda jika registrasi dari kiosk       	  
			$record['waktu_periksa'] = "'". $base->db->dbtimestamp($tstamp_periksa) ."'";
			
			//sfiii
			//$record['ifirm_id'] = (!empty($ifirm_id))?(int) $ifirm_id : 'null';
			//sfii2
			//$record['ifirm_id'] = (!empty($nobpjs))? (int)'6744' : 'null'; //umum proses jkn
			$record['ifirm_id'] = (!empty($nobpjs))? (int)'6777' : 'null'; //umum proses Kiosk
			$record['nopeg']	= $nobpjs;

	#		$nosep = $this->get_var('nosep');
        #                if( $nosep ){
        		$nosep = '';
                        $norujuk = $this->get_var('norujuk');
                        if( $norujuk ){
	                	
				$pid            = $this->get_var('pid',0);
                                $codedoc        = $this->get_var('codedoc');
                                $nohp           = $this->get_var('nohp');
                                $norujukan           = $this->get_var('norujuk');
                                $data_rujukan = $ret_rujuk  =  $this->get_data_rujukan($base,$norujukan);

                                $data2 = $ret_rujuk['response'];
                                LoadClass("modules.webservice");

                                $get_no_kontrol = $base->dbGetOne("SELECT nextval('generate_no_skdp')");
                                $noskdp = str_pad($get_no_kontrol, 6, 0, STR_PAD_LEFT);

                                if( @intval($nohp) <= 0 || $nohp == ''){
                                        $nohp = '00000000';
                                }

				$q['asalrujukan']       = $data2['tera']['faskes'];
                                $q['nokartu']           = $data2['rujukan']['peserta']['noKartu'];
                                $q['diagnosa']          = $data2['rujukan']['diagnosa']['kode'];
                                $q['catatan']           = '';
                                $q['poly']              = $data2['rujukan']['poliRujukan']['kode'];
                                $q['no_rujukan']        = $data2['rujukan']['noKunjungan'];
                                $q['jp']                = '2';
                                $q['pid']               = $pid;
                                $q['namapeserta']       = $data2['rujukan']['peserta']['nama'];
                                $q['tgl_rujukan']       = $data2['rujukan']['tglKunjungan'];
                                $q['perujuk_rs']        = $data2['rujukan']['provPerujuk']['kode'];
                                $q['nmkelas']           = $data2['rujukan']['peserta']['hakKelas']['keterangan'];
                                $q['tgl_sep']           = date('Y-m-d');
                                $q['katarak']           = '0';
                                $q['lakalantas']        = '0';
                                $q['tgl_kejadian']      = '';
                                $q['kelas_kartu']       = $data2['rujukan']['peserta']['hakKelas']['keterangan'];
                                $q['provinsi']          = '';
                                $q['kabupaten']         = '';
                                $q['kecamatan']         = '';
                                $q['keterangan']        = '';
                                $q['suplesi']           = '0';
                                $q['no_suplesi']        = '';
                                $q['noskdp']            = $noskdp;
                                $q['kodeDPJP']          = $codedoc;
                                $q['eksekutif']         = '0';
                                $q['cob']               = '0';
                                $q['penjamin']          = '';
                                $q['notelp']            = $nohp;
                                $q["from_kiosk"]        = 't';

				$bpjs = New Webservice($base);
                                $bpjs->Q = $q;

                                $get_sep = $bpjs->sub_get_sep($base);

                                $ret_sep = json_decode($get_sep,true);

                                if( $ret_sep['code'] != '200' ){
                                  /*      $msg = $ret_sep['message'];
                                  
                                        $loc = "index.php?mod=walk_registration&cmd=regtype";
                                        die("<script>alert('$msg');window.location='$loc'</script>");
                                  */
                                #       $chek['message'] = $ret_sep['message'];

                                        $ret = false;
                                        $errmsg = $ret_sep['message'] ;
                                        $data = null;

                                        $result = array(
                                                'success'=>$ret,
                                                'message'=>$errmsg,
                                                'data'=>$data
                                        );

                                        echo json_encode($result);
                                        die();

                                }

				$nosep = $ret_sep["nosep"];

			        $record['no_sep'] = $nosep;
                                $record['tgl_sep'] = date('Y-m-d')." 00:00:00";
				$record['ifirm_id'] = '6728';
                        }

			$sql = $base->db->getInsertSQL($rs,$record);
			$ok = $base->dbquery($sql);

			if(!$ok)
			{
			  	//simpen dulu error messages
			  	$errmsg = $base->db->errormsg();
				$base->db->rollBackTrans();
				$ret = false;
				$data = null;
			}
			else{

				if( !empty($nosep) ){

                                        LoadClass("modules.person.patient");
                                        $patient = New Patient($base);
                                        $drujuk = $this->S['data_rujukan']['response']['rujukan'];
                                        $kiosk_session = json_decode($this->S['kiosk_session'],true);
                                        $patient->S = array(
                                                "userdata"      => (object) array(
                                                        "pid"   => "-491"
                                                ),
                                                "session_bpjs_new"      => $kiosk_session['for_kiosk']['session_bpjs_new'],
                                                "session_bpjs_response" => $this->S['session_bpjs_response'],//$kiosk_session['for_kiosk']['session_bpjs_response'] 
                                        );
                                        $patient->Q = array(
                                        'verifikasi_bpjs'       => 'ok',
                                        'namapeserta'           => $drujuk['peserta']['nama'],
                                        'nmjnspeserta'          => $drujuk['peserta']['jenisPeserta']['keterangan'],
                                        'nokartu'               => $drujuk['peserta']['noKartu'],
                                        'nmkelas'               => $drujuk['peserta']['hakKelas']['keterangan'],
                                        'nik'                   => $drujuk['peserta']['nik'],
                                        'no_sjp'                => $nosep,
                                        'kdProvider'            => $drujuk['provPerujuk']['kode'],
                                        'nmProvider'            => $drujuk['provPerujuk']['nama'],
                                        'bypass'                => 't',
                                        'tgl_lahirbpjs'         => $drujuk['peserta']['tglLahir'],
                                        'is_manual'             => 'f',
                                        'no_rujukan'            => $drujuk['noKunjungan'],
                                        'tgl_rujukan'           => $drujuk['tglKunjungan'],
                                        'jenis_pelayanan'       => $drujuk['pelayanan']['nama'],
                                        'diagnosa_awal'         => $drujuk['diagnosa']['nama'],
                                        'catatan_bpjs'          => '',
                                        'poli_tujuan'           => $drujuk['poliRujukan']['nama'],
                                        'from_kiosk'              => 't',
                                        'tglSep'                => date('Y-m-d H:i:s')
                                );
	                                $patient->_add_for_bpjs($base,$mrid,$newregpid,'6728');

                                }


				$base->db->commitTrans();

				$cekmobile      = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='mobileapps'");
				$apimobile      = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='apimobile'");
				$rsid           = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='rsidmobile'");
				if ($peids != '' && $cekmobile == 't'){
				  if ($cek_appointment->fields['status'] == true){
				    $json_data = array(
				      "token"     => "09888gtgdbjkei838ksmsbgysbx8",
				      "peid"      => $cek_appointment->fields['peid'],
				      "pid"       => $cek_appointment->fields['pid'],
				      "regpid"    => $newregpid,
				      "rsid"      => $rsid
				    );

				    $json_data = json_encode($json_data);
				    $ch = curl_init($apimobile.'/Push/updateRegPatient');
				    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
				    curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
				    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
				      'Content-Type: application/json',
				      'Content-Length: ' . strlen($json_data))
				    );
				    $result_app = curl_exec($ch);
				  }
				}

				$ret = true;
				$data = array(
						'regpid'=>$newregpid,
						'no_urut'=>$nomer_urut,
						'doc_id'=>$doc_id,
						'mrid'=>$mrid,
						'medrec'=>str_replace("-", "", $medrec),
						'name_real'=>$name_real,
						'birthdate'=>$birthdate,
						'age'=>$age,
						'sex'=>$sex,
						'dsid'=>$dsid,
						'did'=>$did,
						'doc_name'=>$doc_name,
						'tgl_perjanjian'=>'',
						'poli'=>$poli,
						'path'	=> $base->kcfg['url_prod']
					);
				$errmsg = '';
			}

			
				
		}else{
			$ret = false;
			$errmsg = $chek['message'] ;
			$data = null;
		}
		}else{
			$ret 	= true;
			$errmsg = '';
			$data 	= array(
				'status'  => 'limit',
				'message' => 'Kunjungan Rehabilitasi Medik Maksimal 2 kali perminggu'
			);
		}

		$result = array(
				'success'=>$ret,
				'message'=>$errmsg,
				'data'=>$data
			);

		echo json_encode($result);
    	die();
	}

	function sub_appointment_services($base){

		$tpl = $base->_get_tpl('reg-appt.html');
		$this->tpl =& $tpl;

	}

	/*
		name        : app_list_doctor
		descriptoin : menampilkan daftar doctor appointment registration
	*/
	function sub_app_list_doctor($base){

		$tpl = $base->_get_tpl('docsel-appt.html');
		$this->tpl =& $tpl;
	}


	function sub_appointment_dateselect($base){
		//reg-appdate.html
		$tpl = $base->_get_tpl('reg-appdate.html');
		$doc_id = $this->get_var('doc_id');

		$sql = "SELECT distinct ds.pid,p.name_real,ds.did,d.name_short,d.name_formal 
				FROM doctor_schedule ds , person p , department d
				where ds.pid=$doc_id
				and ds.pid=p.pid
				and ds.did=d.did";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF){
			$tpl->assign(array(
					'DOC_ID'=>$rs->fields['pid'],
					'NAME'=>$rs->fields['name_real'],
					'DID'=>$rs->fields['did'],
					'DEPT'=>$rs->fields['name_short'],
					'DEPT_NAME'=>$rs->fields['name_formal'],
				));
		}

		$this->tpl =& $tpl;
	}

	function sub_appointment_confirm($base){
		
		$tpl = $base->_get_tpl('reg-appconfirm.html');

		$did 	= $this->get_var('did');
		$mrid 	= $this->get_var('rm');
		$doc_id = $this->get_var('doc_id');
		$dsid 	= $this->get_var('dsid');
		$date 	= $this->get_var('date');
		$is_appointment = $this->get_var('is_appointment');

		// Nomor urut            
		// versi 4
		$sql = "SELECT fn_kiosk_get_no_urut('$date',$dsid) as urutan";
		//echo $sql;
		$nomer_urut = ((int) $base->dbGetOne($sql));	

		// Jam praktek dokter
		$sql_sc = "SELECT start_hour,start_minute,end_hour,spare_time FROM doctor_schedule WHERE dsid='$dsid'";
  		$rs_sc=$base->dbquery($sql_sc);
    	$start_hour = $rs_sc->fields['start_hour'];
    	$start_minute = $rs_sc->fields['start_minute'];

		// waktu periksa
		$start_minute = ($nomer_urut!=1)?(($rs_sc->fields['start_minute']==0)?(($rs_sc->fields['spare_time']==0)?$base->kcfg['lama_periksa']:$rs_sc->fields['spare_time']):$rs_sc->fields['start_minute']):0;
		$kali = ($nomer_urut>1)?($nomer_urut-1):$nomer_urut;
		$tstamp_periksa = mktime(intval($start_hour),intval($start_minute)*$kali,00,date("m",strtotime($date)),date("d",strtotime($date)),date("Y",strtotime($date)));
			
		$reg_date = date('d M Y - H:i',$tstamp_periksa);
		$tpl->assign('waktu',$reg_date);


		// data department
		$sql_dept = "SELECT * FROM department where did=$did";
		$rs_dept = $base->dbquery($sql_dept);
		if (!$rs_dept->EOF){
			$tpl->assign(array(
					'department_name'=>ucwords($rs_dept->fields['name_formal']),
				));

		}

		// data doctor
		$sql_doctor = "SELECT *,age(date_birth) as usia  FROM person where pid=$doc_id";
		$rs_doctor = $base->dbquery($sql_doctor);
		if (!$rs_doctor->EOF){
			$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs_doctor->fields['usia'])));
			$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';
			$tpl->assign(array(
					'doctor_name_real'=>ucwords($rs_doctor->fields['name_real']),
				));

		}

		// data person 
		$sql_person = "SELECT *,age(date_birth) as usia  FROM person where pid=$mrid"; //tatambah jadi NIKES
		//$sql_person = "SELECT *,age(date_birth) as usia  FROM person where nikes='{$mrid}'";
		$rs_person = $base->dbquery($sql_person);
		if (!$rs_person->EOF){
			$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs_person->fields['usia'])));
			$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';
			$tpl->assign(array(
					'rm'=>$this->get_medical_record_id($rs_person->fields['pid']),
					'name_real'=>ucwords($rs_person->fields['name_real']),
					'birth_place'=>$rs_person->fields['birth_place'],
					'birth_date'=>$rs_person->fields['date_birth'],
					'sex'=>ucwords($base->getLang($this->get_sex($rs_person->fields['sex']))),
					'usia'=>$usia
					
				));
		}




		$this->tpl =& $tpl;

	}

	## ADD AFJ08012018RB ##

	function sub_app_list_schedule($base)/*{{{*/
	{

		$tpl = $base->_get_tpl('schedulef-appt.html');
		$tpl->assign('datef',date('Y-m-d'));
		$this->tpl =& $tpl;

	}/*}}}*/

	## END ##

	function sub_appointment_verification($base)
	{
		//$tpl = $base->_get_tpl('reg-appbirthdate.html');
		$tpl = $base->_get_tpl('reg-birthdate.html');

		$pid = $this->get_var('rm');

		$d = new Dateparse();

		$sql  = " SELECT a.*,IS_PATIENT_ADMIT(a.pid) AS is_admitted, get_patient_regpid(a.pid) AS regpid, age(a.date_birth) as usia 
					FROM person a 
					WHERE a.pid='{$pid}' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f' --tatambah jadi NIKES
					--WHERE a.nikes='{$pid}' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f'
					";

		$rs = $base->dbquery($sql);
	    #if ($this->S['userdata']->pid=='1') var_dump($sql);
    	if ($rs->EOF){
    		$this->tpl = $base->getMessagePage($base->getLang("Data #{$pid} ".$base->getLang('tidak ditemukan').""));
      		return;
    	}

    	$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs->fields['usia'])));
		$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';

		//$tpl->assign('VERIFY_MSG',$base->getLang('Medical Record Number & Birth Date Is Verified <br/>Click <b>Next</b> Button To Continue'));
		$tpl->assign('VERIFY_MSG',$base->getLang('Nomor Rekam Medis & Tanggal Lahir Telah Sesuai <br/>Klik Tombol <b>Lanjut</b> Untuk Melanjutkan Proses Registrasi'));

    	$tpl->assign(array(
	      	'PHOTO'         =>  $this->show_person_photo($rs->fields['pid'],$rs->fields['photo']),
	      	'VNOREKMED'     => $this->get_medical_record_id($rs->fields['pid']),
	      	'VNAMA_PASIEN'  => ucwords($rs->fields['name_real']),
	      	'VTP_LAHIR'     => "{$rs->fields['birth_place']} &nbsp;",
	      	'VTGL_LAHIR'    => $rs->fields['date_birth'],
			'AGE'			=>	$usia,
	      	'VJK'           => ucwords($base->getLang($this->get_sex($rs->fields['sex']))),// . "&nbsp;",
	      	'VJLN_RUMAH'    => ($rs->fields['addr_str1']=='') ? "{$rs->fields['addr_str']}" : "{$rs->fields['addr_str1']}", // v2 nyimpannya di addr_str
	      ));
	
		$this->tpl =& $tpl;
	}

	function sub_appointment_remove($base){

		$peid 	= $this->get_var('peid');
		$pid 	= $this->get_var('pid');


		$sql = "SELECT peid FROM perjanjian WHERE peid='".$peid."'  and pid='".$pid."' ";
		$found = $base->dbGetOne($sql);
		$base->db->beginTrans();
		if($found!=''){
			$ok = $base->dbQuery("DELETE FROM perjanjian WHERE peid = '".$peid."' and pid='".$pid."' ");
			if (!$ok){      
                $base->db->rollbackTrans();
                //$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
                $ret = array(
                	'success'=>false,
                	'message'=>$base->db->errormsg()
                	);
            }else{
                $base->db->commitTrans();
                 $ret = array(
                	'success'=>true,
                	'message'=>'Delete success!'
                	);
            }
		}

		echo json_encode($ret);
		die();

	}

	/*
		name : sub_checkin_registration_act
		description : action save perjanjian menjadi regpatient
	*/
	function sub_checkin_registration_act($base){

		$peid 	= $this->get_var('peid');
		$dsid 	= $this->get_var('dsid');
		$doc_id = $this->get_var('doc_id');
		$did 	= $this->get_var('did');
		$mrid 	= $this->get_var('mrid');
		$date 	= urldecode($this->get_var('date'));
		$urutan 	= $this->get_var('urutan');
		$verification = $this->get_var('verification');
		$verification = $this->get_var('is_appointment');

		//print_r($date);
		//echo $mrid.'-'.$did;
		$chek = $this->_kiosk_check_is_admitted($base,$mrid,$did);
		$check_date = $this->_kiosk_checkin_check_date($base,$peid);

		if($chek['success']==true){

			if($check_date['found'] == true){
				$base->db->beginTrans();
	
                $nomer_urut = $urutan;  

				// new regpid
				$newregpid = $base->dbGetOne("select nextval('regpatient_regpid_seq')");

				// docter & poli
	        	$sql_poli = "select name_real,name_formal FROM fn_kiosk_get_all_schedule_docter() where dsid='$dsid'";
	        	$rs_poli=$base->dbquery($sql_poli);
	        	$doc_name = $rs_poli->fields['name_real'];
	        	$poli     = $rs_poli->fields['name_formal'];


				// Jam praktek dokter
				$sql_sc = "SELECT start_hour,start_minute,end_hour,spare_time FROM doctor_schedule WHERE dsid='$dsid'";
		  		$rs_sc=$base->dbquery($sql_sc);
		    		$start_hour = $rs_sc->fields['start_hour'];
		    		$start_minute = $rs_sc->fields['start_minute'];

				// waktu periksa
				
				$kali = ($nomer_urut>1)?($nomer_urut-1):$nomer_urut;
				$start_minute = ($nomer_urut!=1)?(($rs_sc->fields['start_minute']==0)?(($rs_sc->fields['spare_time']==0)?$base->kcfg['lama_periksa']:$rs_sc->fields['spare_time']):$rs_sc->fields['start_minute']):0;
		        	$tstamp_periksa = mktime(intval($start_hour),intval($start_minute)*$kali,00,date("m",strtotime($date)),date("d",strtotime($date)),date("Y",strtotime($date)));
				$janji_periksa = mktime(intval($start_hour),intval($start_minute)*$kali,00,date("m",strtotime($date)),date("d",strtotime($date)),date("Y",strtotime($date)));
				// echo "<br/>";
				// print_r($tstamp_periksa);
				// print_r($janji_periksa);
				// echo "</pre>";	

				// person
			  $sql_person = "SELECT *,age(date_birth) as usia  FROM person where pid=$mrid"; //tatambah jadi NIKES
				//$sql_person = "SELECT *,age(date_birth) as usia  FROM person where nikes='{$mrid}'";
				$rs_person = $base->dbquery($sql_person);
				$name_real = ucwords($rs_person->fields['name_real']) ;
				$birthdate = $rs_person->fields['date_birth'];
				$medrec = $this->get_medical_record_id($rs_person->fields['pid']);
				$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs_person->fields['usia'])));
				$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';
				$age = $usia;

				$sql = "SELECT * FROM regpatient WHERE regpid=-1";
				$rs = $base->dbquery($sql);

				$record['regpid'] 			= $newregpid;
				$record['pid'] 				= $mrid; //tatambah jadi NIKES
				//$record['pid'] 				= $rs_person->fields['pid'];
				$record['dsid'] 			= $dsid;
				$record['doctor_id'] 		= $doc_id;
				$record['current_dept_nr'] 	= $did;
				$record['referrer_dr'] 		= 'kiosk checkin appointment';
				$record['reg_date']    		= "now()";
				$record['create_time']		= "now()";
				$record['is_inpatient'] 	= 'f';
				$record['is_icu'] 			= 'f';
				$record['is_discharged'] 	= 'f';		 
				$record['is_in_dept']  		= 'f';
				$record['is_perjanjian'] 	= 'f';
				$record['v_counter'] 		= $nomer_urut;
				$record['urutan'] 			= $nomer_urut;
				$record['no_urut'] 			= $nomer_urut;
				$record['reg_type'] 		= 'V';
				$record['create_id']   		= $base->kcfg['kiosk'];// '-1';//$this->S['userdata']->pid;   // butuh penanda jika registrasi dari kiosk       	  
				$record['waktu_periksa'] 	= "'". $base->db->dbtimestamp($tstamp_periksa) ."'";
				$record['tgl_perjanjian'] 	=  "'". $base->db->dbtimestamp($janji_periksa) ."'";//$tgl_janji;

				
				$sql = $base->db->getInsertSQL($rs,$record);
				$ok = $base->dbquery($sql);
				

				if(!$ok)
				{
				  	//simpen dulu error messages
				  	$errmsg = $base->db->errormsg();
					$base->db->rollBackTrans();
					$ret = false;
					$data = null;
				}
				else{
					$base->db->commitTrans();
					$ret = true;
					$data = array(
							'regpid'=>$newregpid,
							'no_urut'=>$nomer_urut,
							'doc_id'=>$doc_id,
							'mrid'=>$mrid,
							'dsid'=>$dsid,
							'did'=>$did,
							'tgl_perjanjian'=>$base->db->dbtimestamp($tstamp_periksa),
							'medrec'=>$medrec,
							'name_real'=>$name_real,
							'doc_name'=>$doc_name,
							'poli'=>$poli,
							'age'=>$age,
							'sex'=>$sex,
							'path'	=> $base->kcfg['url_prod']
						);
					$errmsg = '';
				}

			}else{

				$ret    = false;
				#$errmsg = "Your Appointment Can Not chekin for this time!" ;
				$errmsg = "Registrasi yang anda pilih belum bisa dilakukan pada saat ini!";
				$data   = null;
			}
				
		}else{
			$ret = false;
			$errmsg = $chek['message'] ;
			$data = null;
		}

		$result = array(
				'success'=>$ret,
				'message'=>$errmsg,
				'data'=>$data
			);

		echo json_encode($result);
    	die();

	}

	/*
		name : sub_act_appointment
		desription : save data to perjanjian
	*/
	function sub_act_appointment($base)/*{{{*/
	{
		//print_r($this->P);exit();
        //die();
        $base->db->debug = false;
		$d = new DateParse();	
		$data=array();

        // init
        $dsid 	= $this->get_var('dsid');
		$doc_id = $this->get_var('doc_id');
		$did 	= $this->get_var('did');
		$mrid 	= $this->get_var('mrid');
		$date 	= $this->get_var('date');
		$verification = $this->get_var('verification');
		$verification = $this->get_var('is_appointment');

		// informasi data pasien
		$sql_person = "SELECT *,age(date_birth) as usia  FROM person where pid=$mrid"; //tatambah jadi NIKES
		//$sql_person = "SELECT *,age(date_birth) as usia  FROM person where nikes='{$mrid}'";
		$rs_person = $base->dbquery($sql_person);
		if (!$rs_person->EOF){
			$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs_person->fields['usia'])));
			$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';

			$data['pid']		  = $mrid; //tatambah jadi NIKES
			//$data['pid']		  = $rs_person->fields['pid'];
			$data['nama']		  = ucwords($rs_person->fields['name_real']);
			$data['alamat']		  = $rs_person->fields['addr_str'];
			$data['telp_kantor']  = "";
			$data['birth_place']  = $rs_person->fields['birth_place'];
			$data['date_birth']   = $rs_person->fields['date_birth'];
			$data['nama_kantor']  = "";
			$data['telp']		  = $rs_person->fields['contact_ph_nr'];
			$data['sex']		  = $rs_person->fields['sex'];
			$medrec = $this->get_medical_record_id($rs_person->fields['pid']);
			$patient_name = ucwords($rs_person->fields['name_real']);
			$sex = $rs_person->fields['sex'];

		}

		// docter & poli
    	$sql_poli = "select name_real,name_formal FROM fn_kiosk_get_all_schedule_docter() where dsid='$dsid'";
    	$rs_poli=$base->dbquery($sql_poli);
    	$doc_name = $rs_poli->fields['name_real'];
    	$poli     = $rs_poli->fields['name_formal'];

		// no urut
		// versi 4
		$sql = "SELECT fn_kiosk_get_no_urut('$date',$dsid) as urutan";
		$nourut = ((int) $base->dbGetOne($sql));	
		
		$data['peid']		  = $base->dbGetOne("SELECT NEXTVAL('perjanjian_peid_seq')"); // sequential perjanjian id
		$data['did']		  = $did;	// department id
		$data['doctor_id']	  = $doc_id; // doctor id
		$data['create_id']	  = $base->kcfg['kiosk'];//-1; // user created ,disarankan menggunakan user khusus 
		$data['dsid']		  = $dsid;
		$data['notes']		  = "";
		$data['urutan']       = $nourut;
		$data['no_urut']      = $nourut;
		$data['doc_change']	  = "";	
		$data['tipe_janji']   = 0;
		$data['referrer_dr']  = 'kiosk appointment';

		 // Jam praktek dokter
		$sql_sc  = "SELECT start_hour,start_minute,end_hour,spare_time FROM doctor_schedule WHERE dsid='$dsid'";
  		$rs_sc   = $base->dbquery($sql_sc);
    	        $start_hour = $rs_sc->fields['start_hour'];
                //$start_minute = $rs_sc->fields['start_minute'];
    	        $start_minute = ($nourut!=1)?(($rs_sc->fields['start_minute']==0)?(($rs_sc->fields['spare_time']==0)?$base->kcfg['lama_periksa']:$rs_sc->fields['spare_time']):$rs_sc->fields['start_minute']):0;
	  
	  	// waktu periksa
	  	$kali = ($nourut>1)?($nourut-1):$nourut;
		$tstamp_periksa = mktime(intval($start_hour),intval($start_minute)*$kali,00,date("m",strtotime($date)),date("d",strtotime($date)),date("Y",strtotime($date)));
	  	//$tgl_jan        =  date("Y-m-d H:i:s", $tstamp_periksa);
	    $date_tgl_jan	=  date("Y-m-d", $tstamp_periksa);	

	    $check = $this->_kiosk_check_perjanjian_is_addmited($base,$mrid,$dsid); //tatambah jadi NIKES
	    //$check = $this->_kiosk_check_perjanjian_is_addmited($base,$rs_person->fields['pid'],$dsid);

	    if($check['found']==1){

    		$ret = false;
			$data = null;
			$errmsg = $base->getLang('Proses gagal, perjanjian sudah digunakan. \n Silahkan pilih jam perjanjian lain.');

	    }else{

	    	$data['tgl_janji'] =  "'". $base->db->dbtimestamp($tstamp_periksa) ."'";		// field tgl janji
	    	$sql ="SELECT tgl_janji FROM perjanjian WHERE tgl_janji='".$data['tgl_janji']."' AND dsid=".$data['dsid']." AND DATE(tgl_janji)='".$date_tgl_jan."' FOR UPDATE";
			$cek_tgl_jan = $base->dbGetOne($sql);
			if($cek_tgl_jan != '')
			{
				// jika tgl perjanjian sama
			   	$ret = false;
				$data = null;
				$errmsg = $base->getLang('Proses gagal, jam perjanjian sudah digunakan pasien lain. \n Silahkan pilih jam perjanjian lain.');
			}else{

				$sql = "SELECT * FROM perjanjian WHERE 1=2";
				$rs  = $base->dbquery($sql);

				//bila ada error jgn langsung die, tp kembali ke page awal 	  	
				$base->kcfg['soft_error'] = true;
				$base->db->beginTrans();

				$sqli = $base->db->getInsertSQL($rs,$data);
				$ok = $base->dbquery($sqli);

				if($base->db->debug)
				{
					// rollback 
					$base->db->rollBackTrans();
					die('END OF DEBUGING');
				}	
				
				if(!$ok)
				{
				  	//simpen dulu error messages
				  	$errmsg = $base->db->errormsg();
					$base->db->rollBackTrans();
					$ret = false;
					$data = null;
				}
				else{
					$base->db->commitTrans();
					$ret = true;
					$data = array(
							'peid'=>$peid,
							'no_urut'=>$nourut,
							'doc_id'=>$doc_id,
							'doc_name'=>$doc_name,
							'poli'=>$poli,
							'mrid'=>$mrid,
							'medrec'=>$medrec,
							'dsid'=>$dsid,
							'did'=>$did,
							'name_real'=>$patient_name,
							'age'=>$usia,
							'sex'=>$sex,
							'regpid'=>'',
							'tgl_perjanjian'=>$base->db->dbtimestamp($tstamp_periksa)
						);
					$errmsg = '';
					$base->kcfg['soft_error'] = false;
				}
			}


	    }
	  
		
		
    		
		$result = array(
				'success'=>$ret,
				'message'=>$errmsg,
				'data'=>$data
			);

		echo json_encode($result);
    	die();
      
	}/*}}}*/

	function sub_display_doc_jampraktek($base)
	{
		$numday = $this->get_var('numday');
		$today = date('Ymd');

		$sql = "SELECT * ,lpad(ls.start_hour::varchar,2,'0')||':'||lpad(ls.end_minute::varchar,2,'0') as start
       					,lpad(ls.end_hour::varchar,2,'0')||':'||lpad(ls.end_minute::varchar,2,'0') as end
       					,ROW_NUMBER() OVER () AS number
				  FROM fn_kiosk_get_schedule_dcoter_by_numday($numday) ls
				  WHERE ls.did = '9'";

		$rs = $base->dbquery($sql);

		if(!$rs->EOF){
    		$x=0;
    		while(!$rs->EOF){
    			$pasien = $this->_sum_patient_by($base,$rs->fields['dsid'],$today);
    			$disable = '';
    			if($pasien >= $rs->fields['max_slot'])
    			{
    				$disable = ' disable="disable"';
    			}
    			$rows[$x]['doctor_id']	= $rs->fields['doc_id'];
    			$rows[$x]['dokter'] = $rs->fields['name_real'];
    			$rows[$x]['number'] = $rs->fields['number'];
    			$rows[$x]['pid'] = $rs->fields['doc_id'];
    			$rows[$x]['did'] = $rs->fields['did'];
    			$rows[$x]['dsid'] = $rs->fields['dsid'];
    			$rows[$x]['start'] = $rs->fields['start'];
    			$rows[$x]['end'] = $rs->fields['end'];
    			$rows[$x]['kuota']	= $rs->fields['max_slot'];
    			$rows[$x]['pasien']	= $pasien;
    			$rows[$x]['disable'] = $disable;
    		
    			$rs->moveNext();
    			$x++;
    		}
    		//print '<pre>';print_r($rows);die();
    		$result = array(
    				'success'=>true,
    				'data'=>$rows,
    				'message'=>''
    			);

    	}else{
    		$result = array(
    				'success'=>false,
    				'data'=>null,
    				'message'=>'Data not found!'
    			);

    	}
    	echo json_encode($result);
    	die();
	}

	function sub_display_jampraktek($base)
	{

		$numday = $this->get_var('numday');
		$doc_id = $this->get_var('doc_id');
		$sql = "SELECT * ,lpad(ls.start_hour::varchar,2,'0')||':'||lpad(ls.end_minute::varchar,2,'0') as start
       					,lpad(ls.end_hour::varchar,2,'0')||':'||lpad(ls.end_minute::varchar,2,'0') as end
       					,ROW_NUMBER() OVER () AS number
				  FROM fn_kiosk_get_schedule_dcoter_by_numday($numday) ls 
		         WHERE ls.doc_id={$doc_id} ";

		$rs = $base->dbquery($sql);


		if(!$rs->EOF){
    		$x=0;
    		while(!$rs->EOF){

    			$rows[$x]['number'] = $rs->fields['number'];
    			$rows[$x]['pid'] = $rs->fields['doc_id'];
    			$rows[$x]['did'] = $rs->fields['did'];
    			$rows[$x]['dsid'] = $rs->fields['dsid'];
    			$rows[$x]['start'] = $rs->fields['start'];
    			$rows[$x]['end'] = $rs->fields['end'];
    		
    			$rs->moveNext();
    			$x++;
    		}
    		$result = array(
    				'success'=>true,
    				'data'=>$rows,
    				'message'=>''
    			);

    	}else{
    		$result = array(
    				'success'=>false,
    				'data'=>null,
    				'message'=>'Data not found!'
    			);

    	}
    	echo json_encode($result);
    	die();
	}


	function sub_checkin_confirm($base){
		//chk-birthdate.html
		//$tpl = $base->_get_tpl('chk-birthdate.html');
		$tpl = $base->_get_tpl('reg-birthdate.html');

		$pid = $this->get_var('rm');

		$d = new Dateparse();
		$sql  = " SELECT a.*,IS_PATIENT_ADMIT(a.pid) AS is_admitted, get_patient_regpid(a.pid) AS regpid, age(a.date_birth) as usia 
					FROM person a 
					WHERE a.pid='{$pid}' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f' --tatambah jadi NIKES
					--WHERE a.nikes='{$pid}' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f'
					";

		$rs = $base->dbquery($sql);
	    #if ($this->S['userdata']->pid=='1') var_dump($sql);
    	if ($rs->EOF){
    		$this->tpl = $base->getMessagePage($base->getLang("Data #{$pid} ".$base->getLang('tidak ditemukan').""));
      		return;
    	}

    	$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs->fields['usia'])));
		$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';

		//$tpl->assign('VERIFY_MSG',$base->getLang('Medical Record Number & Birth Date Is Verified <br/>Click <b>Next</b> Button To Continue'));
		$tpl->assign('VERIFY_MSG',$base->getLang('Nomor Rekam Medis & Tanggal Lahir Telah Sesuai <br/>Klik Tombol <b>Lanjut</b> Untuk Melanjutkan Proses Registrasi'));

    	$tpl->assign(array(
	      	'PHOTO'         =>  $this->show_person_photo($rs->fields['pid'],$rs->fields['photo']),
	      	'VNOREKMED'     => $this->get_medical_record_id($rs->fields['pid']),
	      	'VNAMA_PASIEN'  => ucwords($rs->fields['name_real']),
	      	'VTP_LAHIR'     => "{$rs->fields['birth_place']} &nbsp;",
	      	'VTGL_LAHIR'    => $rs->fields['date_birth'],
			'AGE'			=>	$usia,
	      	'VJK'           => ucwords($base->getLang($this->get_sex($rs->fields['sex']))),// . "&nbsp;",
	      	'VJLN_RUMAH'    => ($rs->fields['addr_str1']=='') ? "{$rs->fields['addr_str']}" : "{$rs->fields['addr_str1']}", // v2 nyimpannya di addr_str
	      ));
	
		$this->tpl =& $tpl;
	}


	function sub_checkin_services($base){
		//chk-services.html

		$tpl = $base->_get_tpl('chk-services.html');

		$pid = $this->get_var('rm');
		$this->tpl =& $tpl;
	}

	function sub_checkin_registration_list($base){
		$pid = $this->get_var('pid');
		$real_pid = $base->dbGetOne("SELECT pid FROM person WHERE pid = {$this->get_var('pid')}");

		$sql = "SELECT pj.peid, pj.pid , pj.doctor_id , p.name_real,pj.did, dpt.name_formal, pj.tgl_janji , pj.dsid,pj.urutan ,to_char(pj.tgl_janji, 'DD Month YYYY') as dt ,to_char(pj.tgl_janji, 'HH24:MI') as tm
				  FROM perjanjian pj
				  LEFT JOIN person p on (pj.doctor_id=p.pid)
				  LEFT JOIN department dpt on (pj.did=dpt.did)
				 WHERE pj.pid=$real_pid
				 AND date(pj.tgl_janji)>='now()' 
				 ORDER BY pj.tgl_janji asc ";
		$rs = $base->dbquery($sql);


		if(!$rs->EOF){
    		$x=0;
    		while(!$rs->EOF){

    			$rows[$x]['peid'] = $rs->fields['peid'];
    			$rows[$x]['pid'] 	= $rs->fields['pid'];
    			$rows[$x]['doctor_id'] 	= $rs->fields['doctor_id'];
    			$rows[$x]['name_real'] 	= $rs->fields['name_real'];
    			$rows[$x]['did'] 	= $rs->fields['did'];
    			$rows[$x]['name_formal'] 	= $rs->fields['name_formal'];
    			$rows[$x]['tgl_janji'] 	= $rs->fields['tgl_janji'];
    			$rows[$x]['dsid'] 	= $rs->fields['dsid'];
    			$rows[$x]['urutan'] 	= $rs->fields['urutan'];
    			$rows[$x]['dt'] 	= $rs->fields['dt'];
    			$rows[$x]['tm'] 	= $rs->fields['tm'];
    		
    			$rs->moveNext();
    			$x++;
    		}
    		$result = array(
    				'success'=>true,
    				'data'=>$rows,
    				'message'=>''
    			);

    	}else{
    		$result = array(
    				'success'=>false,
    				'data'=>null,
    				'message'=>'Data not found!'
    			);

    	}
    	echo json_encode($result);
    	die();


	}

	function sub_checkin_confrmation_patient($base){

		$tpl = $base->_get_tpl('reg-confirm.html');
		
		$did 	= $this->get_var('did');
		$mrid 	= $this->get_var('rm');
		$doc_id = $this->get_var('doc_id');
		$dsid 	= $this->get_var('dsid');
		$urutan = $this->get_var('urutan');
		$date 	= $this->get_var('tgl_janji');
		$is_appointment = $this->get_var('is_appointment');

		// Nomor Urut
		$sql = "SELECT fn_kiosk_get_no_urut('$date',$dsid) as urutan";
 		$nomer_urut = ((int) $base->dbGetOne($sql));

		// Jam praktek dokter
		$sql_sc = "SELECT start_hour,start_minute,end_hour,spare_time FROM doctor_schedule WHERE dsid='$dsid'";
  		$rs_sc=$base->dbquery($sql_sc);
    		$start_hour = $rs_sc->fields['start_hour'];
    		$start_minute = $rs_sc->fields['start_minute'];

		// waktu periksa
		$tstamp_periksa = mktime(intval($start_hour),intval($start_minute)*$nomer_urut,00,date("m",strtotime($date)),date("d",strtotime($date)),date("Y",strtotime($date)));
		$reg_date = date('d M Y - H:i',$tstamp_periksa);
		$tpl->assign('waktu',$reg_date);


		// data department
		$sql_dept = "SELECT * FROM department where did=$did";
		$rs_dept = $base->dbquery($sql_dept);
		if (!$rs_dept->EOF){
			$tpl->assign(array(
					'department_name'=>ucwords($rs_dept->fields['name_formal']),
				));

		}

		// data doctor
		$sql_doctor = "SELECT *,age(date_birth) as usia  FROM person where pid=$doc_id";
		$rs_doctor = $base->dbquery($sql_doctor);
		if (!$rs_doctor->EOF){
			$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs_doctor->fields['usia'])));
			$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';
			$tpl->assign(array(
					'doctor_name_real'=>ucwords($rs_doctor->fields['name_real']),
				));

		}

		// data person 
		$sql_person = "SELECT *,age(date_birth) as usia  FROM person where pid=$mrid";
		$rs_person = $base->dbquery($sql_person);
		if (!$rs_person->EOF){
			$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs_person->fields['usia'])));
			$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';
			$tpl->assign(array(
					'rm'=>$this->get_medical_record_id($rs_person->fields['pid']),
					'name_real'=>ucwords($rs_person->fields['name_real']),
					'birth_place'=>$rs_person->fields['birth_place'],
					'birth_date'=>$rs_person->fields['date_birth'],
					'sex'=>ucwords($base->getLang($this->get_sex($rs_person->fields['sex']))),
					'usia'=>$usia
					
				));
		}

		#$label = ($is_appointment==true) ? 'CheckIn' : 'Regsitrasi';
		$label = ($is_appointment=="true") ? 'Registrasi Ulang' : 'Registrasi';
		$tpl->assign('label',$label);	
    

		$this->tpl =& $tpl;
	}

	function sub_print_struk($base)
	{
		$tpl = $base->_get_tpl('print.html');

		$no_urut 	= $this->get_var('no_urut');
		$doc_name 	= $this->get_var('doc_name');
		$poli 		= $this->get_var('poli');
		$patient_name = $this->get_var('patient_name');
		$medrec 	= $this->get_var('medrec');
		$age 		= $this->get_var('age');
		$regpid 	= $this->get_var('regpid');
		$tgl_janji 	= $this->get_var('waktu');
		$sex 		= $this->get_var('sex');
		$sex 		= ucwords($base->getLang($this->get_sex($sex)));
		$regpid 	= ($regpid=='undefined' && $regpid=='')?'':$regpid;
		$no_urut 	= ($no_urut=='undefined' && $no_urut=='')?'':$no_urut;
		$tgl_janji 	= ($tgl_janji=='undefined' && $tgl_janji=='')?'':$tgl_janji;

		$tpl->assign(array(
	      	'doc_name'  => $doc_name ,
	      	'poli'     	=> $poli ,
	      	'patient_name'  => $patient_name ,
	      	'medrec'    => $medrec ,
	      	'age'    	=> $age ,
			'regpid'	=> $regpid ,
			'waktu'		=> $tgl_janji ,
			'urutan'	=> $no_urut ,
			'sex'		=> $sex ,
	      	'disp'      => ($regpid=="")?'style="display:none";':'',
	      	'disp_janji'      => ($tgl_janji=="")?'style="display:none";':'',
	      	'disp_urut'      => ($no_urut=="")?'style="display:none";':''
	      
	      ));

		$this->tpl =& $tpl;
	}

	function sub_list_doctor_by_dept($base){
   
		$did = $this->get_var('did');
		$didgrup=$base->dbGetOne("SELECT array_agg(did) FROM department where dept_type='0' and did NOT IN(18,81,8,52,10,20,23,68,50)");
		
		$didgrup=str_replace("{","",$didgrup);
		$didgrup=str_replace("}","",$didgrup);
		if($this->get_var('gb')=='yes'){$or="OR dd.did IN($didgrup)";}
		else{$or="";}
		$sql  = " SELECT dd.ddid,dd.did,d.name_short,d.name_formal, d.description,e.pid,p.name_real,p.sex,p.birth_place,p.date_birth,p.photo
					FROM doctor_dept dd
					left join emp e on dd.empid=e.empid
					left join department d on d.did=dd.did
					left join person p on e.pid=p.pid
				   WHERE e.is_discharged='f' 
					 AND p.is_doctor is TRUE
					AND dd.did='$did'
					$or
					 order by dd.did,p.name_real";
		
		$rs = $base->dbquery($sql);


		if(!$rs->EOF){
    		$x=0;
    		while(!$rs->EOF){

    			$rows[$x]['ddid'] 	= $rs->fields['ddid'];
    			$rows[$x]['did'] 	= $rs->fields['did'];
    			$rows[$x]['name_short']  =  $rs->fields['name_short'];
    			$rows[$x]['name_formal'] = $rs->fields['name_formal']; 
    			$rows[$x]['description'] = $rs->fields['description'];
    			$rows[$x]['pid'] 		= $rs->fields['pid'];
    			$rows[$x]['name_real'] 	= $rs->fields['name_real'];
    			$rows[$x]['sex'] 		= $rs->fields['sex'];
    			$rows[$x]['birth_place'] = $rs->fields['birth_place'];
    			$rows[$x]['date_birth'] = $rs->fields['date_birth'];
                $rows[$x]['src_photo'] = $rs->fields['photo'];
    			$rows[$x]['photo'] 		= $this->show_dokter_photo($rs->fields['pid'],$rs->fields['photo']);
        
    			$rs->moveNext();
    			$x++;
    		}
    		$result = array(
    				'success'=>true,
    				'data'=>$rows,
    				'message'=>''
    			);

    	}else{
    		$result = array(
    				'success'=>false,
    				'data'=>null,
    				'message'=>'data not found!'
    			);

    	}
    	echo json_encode($result);
    	die();
	}
    
   	function sub_get_text_detail_doctor($base){

		$pid = $this->get_var('pid');
        $data = file_get_contents(dirname(__FILE__)."/detail_doctor/$pid.txt");
        $convert = explode("\n", $data);
        $temp="";
        for ($i=0;$i<count($convert);$i++) 
        {
            $temp .= $convert[$i].'<br/>'; //write value by index
        }
    	echo json_encode($temp);
    	die();
	}

	/*
		name :
		function : model data untuk menjumlahkan pasien yang registrasi di jadwal 
	*/
	
	function _sum_patient_by_old27feb2018($base,$dsid,$today){


		$sql_old = "SELECT count(reg.regpid) as jml
			      FROM regpatient reg 
			      LEFT join regpatient_sequence rs on (reg.regpid=rs.regpid)
			     WHERE DATE(reg.reg_date) BETWEEN DATE('$today') AND DATE('$today') 
			       AND rs.dsid=$dsid
			       AND rs.is_done=false";
		$sql = "SELECT count(x.pid) as jml FROM (                   
						SELECT pid
									      FROM regpatient reg 
									      LEFT join regpatient_sequence rs on (reg.regpid=rs.regpid)
									     WHERE DATE(reg.reg_date) BETWEEN DATE('$today') AND DATE('$today') 
									       AND rs.dsid=$dsid
									       AND rs.is_done=false
						UNION                   
						SELECT pid FROM perjanjian WHERE DATE(tgl_janji) = DATE('$today') AND dsid = $dsid
						) as x";
		$this->myprint_r($sql);
		$rs = $base->dbGetOne($sql);
		return $rs;
	}
	// sfii
	function _sum_patient_by($base,$dsid,$today){


		$sql_old = "SELECT count(reg.regpid) as jml
			      FROM regpatient reg 
			      LEFT join regpatient_sequence rs on (reg.regpid=rs.regpid)
			     WHERE DATE(reg.reg_date) BETWEEN DATE('$today') AND DATE('$today') 
			       AND rs.dsid=$dsid
			       AND rs.is_done=false";
		$sql= "SELECT count(x.pid) as jml FROM (                   
						SELECT pid
									      FROM regpatient reg 
									      --LEFT join regpatient_sequence rs on (reg.regpid=rs.regpid)
									     WHERE DATE(reg.reg_date) BETWEEN DATE('$today') AND DATE('$today') 
									       AND reg.dsid=$dsid
									      -- AND rs.is_done=false
						UNION                   
						SELECT pid FROM perjanjian WHERE DATE(tgl_janji) = DATE('$today') AND dsid = $dsid
						) as x";
		// $rs = $base->dbGetOne($sql);
		// get no urut dari regpatient
		$sql_one = 	"SELECT count(x.pid) as jml FROM (                   
					SELECT pid
								      FROM regpatient reg 
								     -- LEFT join regpatient_sequence rs on (reg.regpid=rs.regpid)
								     WHERE DATE(reg.reg_date) BETWEEN DATE('$today') AND DATE('$today') 
								       AND reg.dsid=$dsid
								      -- AND rs.is_done=false
					) as x";
		$rs_one = intval($base->dbGetOne($sql_one));
		// get no urut dari perjanjian
		$sql_two= "SELECT count(y.pid) as jml FROM (                   
						SELECT pid FROM perjanjian WHERE DATE(tgl_janji) = DATE('$today') AND dsid = $dsid
						) as y";
		$rs_two = intval($base->dbGetOne($sql_two));
		$rs = $rs_one + $rs_two;
		return $rs;
	}

	function _kiosk_check_is_admitted($base,$upid,$did)/*{{{*/
	{
		$msg = "";
		$ret = true;
		
		//$real_pid = ($upid) ? $base->dbGetOne("SELECT pid FROM person WHERE nikes='{$upid}'") : '';
		$real_pid = ($upid) ? $base->dbGetOne("SELECT pid FROM person WHERE pid=$upid") : '';
		$sql = "SELECT a.pid,a.is_dead,IS_PATIENT_ADMIT('$real_pid') as sudah,MAX(b.regpid) as regpid ,b.current_dept_nr,b.reg_date
		    	  FROM person a 
		    	  LEFT JOIN regpatient b ON a.pid=b.pid 
		    	 WHERE 
					 a.pid='$upid'  --tatambah jadi NIKES
		    	 --a.nikes = '{$upid}'
		    	 and date(b.reg_date)='now()'
                 and b.current_dept_nr='$did'
		    	 group by a.pid,a.is_dead,b.current_dept_nr,b.reg_date";
		//echo $upid.'-'.$sql;
    	$rs = $base->dbquery($sql);
    

		if ($rs->fields['sudah'] == 't')
	    {
	    	$ret = false;
      		$msg = $base->getLang('Status Pasien Masih Menjalani Perawatan,<br/>Silahkan Discharge Pasien Terlebih Dahulu Untuk Melakukan Registrasi Perawatan Lanjutan ');
      		#$msg = $base->getLang('Patient Status Still Undergoing Maintenance, Please Discharge Patient Registration preemptively To Perform Advanced Care');
	    }

	    if ($rs->fields['is_dead'] == 't')
	    {
	        //return $base->getMessagePage($base->getLang('Pasien sudah meninggal.'));
	    	$ret = false;
      		$msg = $base->getLang('Pasien sudah meninggal.');
      		#$msg = $base->getLang('Patients Deceased.');
	    }
    
    	$result = array(
				'success'=>$ret,
				'message'=>$msg
			);

		return $result;

	}/*}}}*/

	function sub_disp_msg($base){

		$msg = $this->get_var('msg','');
		$flag = $this->get_var('error');
		$is_appointment = $this->get_var('is_appointment');
		$is_checkin = $this->get_var('is_chekin');

		$tpl = $base->_get_tpl('reg-success.html');

		$disp_error  = ($flag=="true")?"":"display:none;";
		$disp_message = ($flag=="true")?"display:none;":"";
		$app_disp_error = ($is_appointment=="yes" && $is_checkin=="no")?"":"display:none;";
		$chek_disp_error = ($is_appointment=="yes" && $is_checkin=="no")?"display:none;":"";

		// echo $is_appointment."<---";
		// echo $is_checkin."<---";
		// echo $app_disp_error."<---";
		// echo $chek_disp_error."<---";

		#$title_label = ($flag=="true")?"Main Menu":"Registration Success";
		$title_label = ($flag=="true") ? "Menu Utama" : "Registrasi Berhasil";
		$app_disp_error = ($app_disp_error=="")?$app_disp_error:$chek_disp_error;
		//app_disp_error

		// sfii...
		$time_reload = $this->get_var('time','slow');

		$tpl->assign(array(
	      	'message'  => $msg ,
	      	'disp_error'  => $disp_error,
	      	'disp_success'   => $disp_message,
	      	'app_disp_error'   => $app_disp_error,
	      	'title_label'   => $title_label,
		// sfii...
	      	'time_reload' => $time_reload
	      
	      ));

		
		$this->tpl =& $tpl;


	}


	function sub_validate_checkin_date($base){

		$peid = $this->get_var('peid');
		$result = array();

		$sql = "SELECT 1 from perjanjian p
				left join doctor_schedule ds on (p.dsid=ds.dsid)
				where p.peid=$peid 
				 and date(p.tgl_janji)='now()'
				 and date_part('hour',now())::int>=(ds.start_hour-1)::int";
		$found = $base->dbGetOne($sql);
		if($found){
			$result = array('found'=>true);
		}else{
			$result = array('found'=>false);
		}
		echo json_encode($result);
		die();


	}


	function sub_validate_app_schedule($base){

		$dsid = $this->get_var('dsid');
		$date = $this->get_var('date');
		$result = array();

		$sql = "SELECT 1 from doctor_schedule ds 
				where ds.dsid=$dsid
				and date_part('hour',now())::int>(ds.start_hour-3)::int
				and date_part('minute',now())::int>(ds.start_minute)::int";
		$lewat = $base->dbGetOne($sql);
		if($lewat){
			$result = array('found'=>true);
		}else{
			$result = array('found'=>false);
		}
		echo json_encode($result);
		die();


	}

	
	function _kiosk_checkin_check_date($base,$peid){

		//$sql = "select 1 from perjanjian where peid=$peid and date(tgl_janji)='now()' ";
		$sql = "SELECT 1 from perjanjian p
				left join doctor_schedule ds on (p.dsid=ds.dsid)
				where p.peid=$peid 
				 and date(p.tgl_janji)='now()'
				 and date_part('hour',now())::int>=(ds.start_hour-2)::int";
		$found = $base->dbGetOne($sql);
		if($found){
			$result = array('found'=>true);
		}else{
			$result = array('found'=>false);
		}
		return $result;
	}

	function _kiosk_check_perjanjian_is_addmited($base,$pid,$dsid){
		$sql = "SELECT 1 from perjanjian p
				left join doctor_schedule ds on (p.dsid=ds.dsid)
				where p.pid=$pid 
				 and p.dsid=$dsid";
		//echo $sql;
		$found = $base->dbGetOne($sql);
		//print_r($found);
		if($found==1){
			$result = array('found'=>1);
		}else{
			$result = array('found'=>0);
		}
		return $result;
	}

	function sub_validate_rm($base){

		$rm = $this->get_var('mrid');
		$result = array();

		$found = $base->dbGetOne("select 1 from person where pid=$rm and pid<>0"); //tatambah jadi NIKES
		//$found = $base->dbGetOne("select 1 from person where nikes='{$rm}' and pid<>0");
		if($found){
			$result = array('found'=>true);
		}else{
			$result = array('found'=>false);
		}
		echo json_encode($result);
		die();
	}

	function sub_verify_rm_birthdate($base){
		#$base->db->debug = true;
		$rm = $this->get_var('mrid');
		$birthdate = $this->get_var('birthdate');
		$result = array();

		$found = $base->dbGetOne("select 1 from person where pid=$rm  and date(date_birth)='$birthdate' "); //tatambah jadi NIKES
		//$found = $base->dbGetOne("select 1 from person where nikes='{$rm}'  and date(date_birth)='$birthdate' ");
		if($found){
			$result = array('found'=>true);
		}else{
			$result = array('found'=>false);
		}
		echo json_encode($result);
		die();
	}

	// sfii
	function sub_walkin_registration_patient_new($base){
		// $base->db->debug=true;


		$d = new DateParse();	
		$date_birth = $this->get_var('byear')."-".$this->get_var('bmonth')."-".$this->get_var('bdate');
		$peid = $this->get_var('peid','');
		$data=array();
		if($peid==''){
			$data['peid']		  =$base->dbGetOne("SELECT NEXTVAL('perjanjian_peid_seq')");
		}
		// $data['pid']		  ='';
		$data['nama']		  =$this->get_var('nama');
		$data['alamat']		  =$this->get_var('alt');
		// $data['tgl_janji']		  =;
		$data['did']		  =$this->get_var('did'); 
		$data['doctor_id']	  =$this->get_var('doc_id');
		$data['telp']		  =$this->get_var('tlp1');
		$data['create_id']	  =$this->S['userdata']->pid;
		$data['dsid']		  =$this->get_var('dsid');

		$data['sex']		  =$this->get_var('sex');
		// $data['urutan']		  =;
		$data['date_birth']   =$date_birth;
		$data['birth_place']  =$this->get_var('birth_place');
		$data['note']		  ='daftar pasien baru kiosk';
		$data['pid'] = 0;
		$data['tipe_janji']		  =0;//rawat jalan
		// print_r('ieu data : ');
		// print_r($data);die();

		if($peid==''){
			$sql = "SELECT * FROM perjanjian WHERE 1=2";
			$rs  = $base->dbquery($sql);
			$sqli = $base->db->getInsertSQL($rs,$data);
		}else{
			$sql = "SELECT * FROM perjanjian WHERE peid = $peid";
			$rs = $base->db->Execute($sql);
			$sqli = $base->db->GetUpdateSQL($rs,$data);
		}
		$base->db->beginTrans();
		// foreach($sqli as $k => $v)
		// {
  //           $ok = $base->dbquery($v);
		// 	if(!$ok)
		// 	{
  //               $this->errormsg = $base->getLang('kesalahan: ') . $base->db->errormsg();
		// 		$base->db->rollBackTrans();
		// 		break;
		// 	}
            
		// }
		// if($ok) $base->db->commitTrans();













		$dsid 	= $this->get_var('dsid');
		$doc_id = $this->get_var('doc_id');
		$did 	= $this->get_var('did');
		// $mrid 	= $this->get_var('mrid');
		$verification = $this->get_var('verification');
		$date 	= date('Y-m-d');

		

			// $base->db->beginTrans();	

		    // Nomor Urut
	        
		    $nomer_urut = $base->dbGetOne("SELECT COUNT(*) FROM regpatient_sequence WHERE doc_id = $doc_id AND dsid = $dsid AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = DATE(NOW())") + 1;
			// new regpid
			$newregpid = $base->dbGetOne("select nextval('regpatient_regpid_seq')");

			// Jam praktek dokter
			$sql_doc = "SELECT start_hour,start_minute,end_hour,spare_time FROM doctor_schedule WHERE dsid='$dsid'";
      		$rs_doc=$base->dbquery($sql_doc);
        	$start_hour = $rs_doc->fields['start_hour'];
        	$start_minute = $rs_doc->fields['start_minute'];
        	$spare_time = $rs_doc->fields['spare_time'];
        	$end_hour 	= $rs_doc->fields['end_hour']+$this->toleransi_jadwal;

        	// docter & poli
        	$sql_poli = "select name_real,name_formal FROM fn_kiosk_get_all_schedule_docter() where dsid='$dsid'";
        	$rs_poli=$base->dbquery($sql_poli);
        	$doc_name = $rs_poli->fields['name_real'];
        	$poli     = $rs_poli->fields['name_formal'];

			// waktu periksa
			
		    $kali = ($nomer_urut>1)?($nomer_urut-1):$nomer_urut;
            $tambahan = (($rs_doc->fields['spare_time']==0)?$base->kcfg['lama_periksa']:$rs_doc->fields['spare_time'])*kali;
		    $tstamp_periksa = mktime(intval($start_hour),(intval($start_minute+$tambahan)),00,date("m",strtotime($date)),date("d",strtotime($date)),date("Y",strtotime($date)));
			//$tstamp_periksa = mktime(intval($start_hour),intval($start_minute)*$nomer_urut,00,date("m"),date("d"),date("Y"));
			$reg_date = date('Y-m-d H:i:s',$tstamp_periksa);

			// person
			 // $sql_person = "SELECT *,age(date_birth) as usia  FROM person where pid=$mrid"; //tatambah jadi NIKES
			
			// $rs_person = $base->dbquery($sql_person);
			// $name_real = ucwords($rs_person->fields['name_real']) ;
			// $birthdate = $rs_person->fields['date_birth'];
			// $sex  	= $rs_person->fields['sex'];
			// $medrec = $this->get_medical_record_id($rs_person->fields['pid']);
			// $usia 	= str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs_person->fields['usia'])));
			// $usia 	= ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';
			// $age 	= $usia;


			// $sql = "SELECT * FROM regpatient WHERE regpid=-1";
			// $rs = $base->dbquery($sql);
			// $ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM person WHERE pid = ".$rs_person->fields['pid']);
			// $record['regpid'] 			= $newregpid;
			// $record['pid'] 				= $mrid; //tatambah jadi NIKES
			
			// $record['dsid'] 			= $dsid;
			// $record['doctor_id'] 		= $doc_id;
			// $record['current_dept_nr'] 	= $did;
			// $record['referrer_dr'] 		= 'kiosk walkin';
			// $record['reg_date']    		= "now()";
			// $record['create_time']		= "now()";
			// $record['is_inpatient'] 	= 'f';
			// $record['is_icu'] 			= 'f';
			// $record['is_discharged'] 	= 'f';		 
			// $record['is_in_dept']  		= 'f';
			// $record['is_perjanjian'] 	= 'f';
			// $record['v_counter'] 		= $nomer_urut;
			// $record['urutan'] 			= $nomer_urut;
			// $record['no_urut'] 			= $nomer_urut;
			// $record['reg_type'] 		= 'V';
			// $record['create_id']   		= $base->kcfg['kiosk'];//'-1';//$this->S['userdata']->pid;   // butuh penanda jika registrasi dari kiosk       	  
			// $record['waktu_periksa'] = "'". $base->db->dbtimestamp($tstamp_periksa) ."'";
			// $record['ifirm_id'] = (!empty($ifirm_id))?(int) $ifirm_id : 'null';

			// $sql = $base->db->getInsertSQL($rs,$record);
			$ok = $base->dbquery($sqli);

			if(!$ok)
			{
			  	//simpen dulu error messages
			  	$errmsg = $base->db->errormsg();
				$base->db->rollBackTrans();
				$ret = false;
				$data = null;
			}
			else{
				$base->db->commitTrans();
				$ret = true;
				$data = array(
						'regpid'=>$newregpid,
						'no_urut'=>$nomer_urut,
						'doc_id'=>$doc_id,
						// 'mrid'=>$mrid,
						// 'medrec'=>str_replace("-", "", $medrec),
						'name_real'=>$data['nama'],
						// 'birthdate'=>$birthdate,
						// 'age'=>$age,
						'sex'=>$data['sex'],
						'dsid'=>$dsid,
						'did'=>$did,
						'doc_name'=>$doc_name,
						'tgl_perjanjian'=>'',
						'poli'=>$poli,
						'tgl_lahir' => $date_birth,
						'path'	=> $base->kcfg['url_prod']
					);
				$errmsg = '';
			}

			
				
		

		$result = array(
				'success'=>$ret,
				'message'=>$errmsg,
				'data'=>$data
			);

		echo json_encode($result);
    	die();
	}


	// sfii
	function sub_tipe_pendaftaran($base){
		$tpl = $base->_get_tpl('reg-input-type.html');
		$tpl->assign('title', 'Pendaftaran Langsung');
		$doc_id = $this->get_var('doc_id');
		$did = $this->get_var('did');
		$dsid = $this->get_var('dsid');
		$tpl->assign('doc_id', $doc_id);		
		$tpl->assign('did', $did);
		$tpl->assign('dsid', $dsid);

		
		$this->tpl =& $tpl;

	}



	// sfii
	function sub_verifikasi_bpjs($base){
		$tpl = $base->_get_tpl('reg-input-verifikasi-bpjs.html');
		$tpl->assign('title', 'Pendaftaran Langsung');
		$doc_id = $this->get_var('doc_id');
		$did = $this->get_var('did');
		$dsid = $this->get_var('dsid');
		$tpl->assign('doc_id', $doc_id);		
		$tpl->assign('did', $did);
		$tpl->assign('dsid', $dsid);

		
		$this->tpl =& $tpl;

	}

	//sfii
       function HashBPJS($base){
        $uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
        $timestmp = time();
        $str = $uid."&".$timestmp;
        $secret =  $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
        $hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;
        return $hasher; //array($uid, $timestmp, $hasher);
      }



	// sfii
	function sub_bpjs_verification($base){
		
		$uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
		$timestmp   = time();
		$cari       = $this->get_var('nama');
		$method     = $this->get_var('method');
		if($method == '' OR $method == NULL){
			$method = 'Peserta/nokartu';
		}
		$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
		$completeurl = "$uri".$method."/".$ciari;
		 if ($method=='Peserta/nokartu' || $method=='Peserta/nik')
                $completeurl = "$uri".$method."/".$cari.'/tglSEP/'.date('Y-m-d');

		$response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);


        if(!$response){
            die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
        }


        $data_peserta  = json_decode($response, true);
        $codestatus     = $data_peserta['metaData']['code'];
        $message        = $data_peserta['metaData']['message'];

	$status = $data_peserta['response']['peserta']['statusPeserta']['keterangan'];
	//print_r('ini statusnya : ');print_r($status);

        //if ($codestatus!=200){
	 if ($status!='AKTIF'){
	

                // $message    = strtoupper($message);
                // die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." '); window.location.replace('index.php')</script>");
        		$result = array(
                'success'=>false,
                'message'=>$message,
                'data'=>''
            );
        }else{
 

	        $result = array(
	                'success'=>true,
	                'message'=>$message,
	                'data'=>''
	            );
        }

        echo json_encode($result);
        die();		
	}

	// sfii
	function _send_request($url, $hashsignature, $uid, $timestmp){
        $session = curl_init($url);
        $arrheader =  array(
          'X-cons-id: '.$uid,
          'X-timestamp: '.$timestmp,
          'X-signature: '.$hashsignature,
          'Accept: application/xml'
          );

        curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
        curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);
	curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
	//var_dump($url);die();
        $response = curl_exec($session);
        return $response;

      }


	function sub_verifikasi_bpjs_v2($base){
                $tpl = $base->_get_tpl('reg-input-verifikasi-bpjs-v2.html');
                $tpl->assign('title', 'Pendaftaran BPJS');
                $doc_id = $this->get_var('doc_id');
                $did = $this->get_var('did');
                $dsid = $this->get_var('dsid');
                $tpl->assign('doc_id', $doc_id);
                $tpl->assign('did', $did);
                $tpl->assign('dsid', $dsid);

                $this->tpl =& $tpl;

        }

	function sub_walk_verification_v2($base)
        {
                $tpl = $base->_get_tpl('reg-birthdate-v2.html');
                // sfii
                $tpl->defineDynamicBlock('row_dok');
                $doc_id = $this->get_var('doc_id');
                $did = $this->get_var('did');
                $dsid = $this->get_var('dsid');
                $nama = $this->get_var('nama');
                $tgl_lahir = $this->get_var('tgl_lahir');

                $pid = $this->get_var('rm');

                //sfiii
                $tpl->assign('nobpjs', $this->get_var('nobpjs',''));

                // sfii
                if($pid !=''){
                        $pid_q = 'AND a.pid='.$pid.'';
                }else{
                        $pid_q = '';
                };
                if($nama !=''){
                        $nama_q = "AND a.name_real like '%".strtoupper($nama)."%'";
                }else{
                        $nama_q = '';
                };

                if($tgl_lahir !=''){
                        $tgl_lahir_q = "AND  a.date_birth = DATE('".$tgl_lahir."')";
                }else{
                        $tgl_lahir_q = '';
                };





                $d = new Dateparse();
                //sfii2 : tambah AND a.pid<>'0' AND a.pid > 1 AND a.merge_pid is null
                $sql  = " SELECT a.*,IS_PATIENT_ADMIT(a.pid) AS is_admitted, get_patient_regpid(a.pid) AS regpid, age(a.date_birth) as usia 
                                        FROM person a 
                                        -- sfii
                                        --WHERE a.pid='{$pid}' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f' 
                                        WHERE a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f' AND a.pid<>'0' AND a.pid > 1 AND a.merge_pid is null  ".$pid_q.$nama_q.$tgl_lahir_q."


                                        --tatambah jadi NIKES
                                        --WHERE a.nikes='{$pid}' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f'
                                        ";

            // if ($this->S['userdata']->pid=='1') var_dump($sql);die();
                // $this->myprint_r($sql);
                $rs = $base->dbquery($sql);
        if ($rs->EOF){
                $this->tpl = $base->getMessagePage($base->getLang("Data #{$pid} ".$base->getLang('tidak ditemukan').""));
                return;
        }
        // sfii tambah while
        $no =0;
        while (!$rs->EOF) {

                //$tpl->assign('VERIFY_MSG',$base->getLang('Medical Record Number & Birth Date Is Verified <br/>Click <b>Next</b> Button To Continue'));
                        $tpl->assign('VERIFY_MSG',$base->getLang('Nomor Rekam Medis & Tanggal Lahir Telah Sesuai <br/>Klik Tombol <b>Lanjut</b> Untuk Melanjutkan Proses Registrasi'));

                $usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs->fields['usia'])));
                        $usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';
                        // sfii
                // $tpl->assign(array(
                $tpl->assignDynamic('row_dok',array(
                        'PHOTO'         =>  $this->show_person_photo($rs->fields['pid'],$rs->fields['photo']),
                        'VNOREKMED'     => $this->get_medical_record_id($rs->fields['pid']),
                        'VNAMA_PASIEN'  => ucwords($rs->fields['name_real']),
                        'VTP_LAHIR'     => "{$rs->fields['birth_place']} &nbsp;",
                        'VTGL_LAHIR'    => $rs->fields['date_birth'],
                                'AGE'                   =>      $usia,
                        'VJK'           => ucwords($base->getLang($this->get_sex($rs->fields['sex']))),// . "&nbsp;",
                        'VJLN_RUMAH'    => ($rs->fields['addr_str1']=='') ? "{$rs->fields['addr_str']}" : "{$rs->fields['addr_str1']}", // v2 nyimpannya di addr_str
                        // sfii
                        'DOC_ID' => $doc_id,
                        'DID' => $did,
                        // 'RM' => $pid,
                        'RM' => $rs->fields['pid'],
                        'DSID' =>$dsid,
                        'NO' => $no,
                      ));
                $no++;
                $tpl->parseConcatDynamic('row_dok');
                        $rs->movenext();
        }

                 /* add gi 2018 07 25 */
                $nobpjs = $this->get_var('nobpjs');
                $pid = $this->get_var('rm');
                $did = $this->get_var('did');
                $dnow = date('Y-m-d');
                $alert = $talert = 'no';
                if($nobpjs) {
                        $lastreg = $base->dbGetOne("SELECT DATE(discharge_date + interval '5 days') FROM regpatient WHERE pid = $pid and ifirm_id IN (6777) /*(6730,6728,6744)*/ ORDER BY regpid DESC LIMIT 1");
                        if( $lastreg && $lastreg > $dnow) {

                                if($did == '18') { // daftar ke igd
                                        $alert = $base->getlang("pasien berobat kurang dari 5 hari");
                                        $talert = "allow";
                                }else{ // blok
                                        $alert = $base->getlang("pasien berobat kurang dari 5 hari");
                                        $talert = "block";
                                }

                        }
                }

                $tpl->assign(array(
                        "ALERTBPJS"     => $alert,
                        "TALERTBPJS"    => $talert
                ));
                /* end add gi */


                $this->tpl =& $tpl;
        }

	function sub_walkin_confrmation_patient_rujukan($base)/*{{{*/
        {
		//if($this->S['userdata']->pid==1)$base->db->debug=true;
                $tpl = $base->_get_tpl("verifikasi-rujukan.html");
                $pid    = $this->get_var('rm');
                $doc_id = $this->get_var('doc_id');
                $did    = $this->get_var('did');
                $dsid   = $this->get_var('dsid');
                $is_appointment = $this->get_var('is_appointment');

                //LIST DOKTER DPJP
                $tipe_pelayanan = 1; // 1. Rawat Inap, 2. Rawat Jalan
                $tgl_pelayanan = date('Y-m-d');
                $kode_spesialis = 'ALL';
                $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
                $url_get_dokter_dpjp = $uri."referensi/dokter/pelayanan/{$tipe_pelayanan}/tglPelayanan/{$tgl_pelayanan}/Spesialis/{$kode_spesialis}";
                 $uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
                $lastdpjp = $base->dbGetOne("SELECT kodedpjp FROM verifikasi_bpjs WHERE pid = $pid ORDER BY bpjsid DESC LIMIT 1");

                $dokter_dpjp = $this->get_dokter_dpjp($base, $url_get_dokter_dpjp, $uid);
//echo $this->S['userdata']->pid;
		if($this->S['userdata']->pid == 1) $this->myprint_r($dokter_dpjp);
		if($this->S['userdata']->pid ==1)die();

		if( $this->get_var('gi')=='t' ){
//			die( json_encode($dokter_dpjp) );
		}

                $select_dpjp = "<select id='combobox' class='custom-select' name='dokter_dpjp' style='background: rgba(255,255,255); font-size: 2em; width: 100%; text-align: center; box-shadow: 0 0 3px rgba(0,0,0,.2), 0 0 1px 1px rgba(255,255,255,.2) inset; padding: 25px; line-height: 1.5em;'><option></option>";

                if(count($dokter_dpjp) > 0) {
/*                        foreach ($dokter_dpjp as $key => $value) {
                                $same = ( $value['kode'] == $lastdpjp ) ? 'selected' : '';
                                $select_dpjp .= "<option value='".$value['kode']."' class='select-items' $same>{$value['nama']}</option>";
                        }
*/
		$dokter = array();
		$realdok = array();
		
		foreach( $dokter_dpjp as $d ){
	
			$realdok[ $d['kode'] ] = $d['nama'];
	
			$clean = strtolower($d["nama"]);
			$clean = str_replace(array("dr.","drg."),"",$clean);
			$clean = explode(", ",$clean);
	
			$_nama = trim($clean[0]);
	
			$dokter[] = $_nama."|".$d['kode'];
		}
		sort($dokter);

		foreach( $dokter as $nama ){
	
			$value = explode("|",$nama);
			$same = ( $value[1] == $lastdpjp ) ? 'selected' : '';
	
			$namadok = $realdok[ $value[1] ];
	
			$select_dpjp .= "<option value='".$value[1]."' class='select-items' $same>{$namadok}</option>";
	
	
		}

                }else{
                        if($pid == '88771')
                                $select_dpjp .= "<option value='xxx' class='select-items'>Dummy Dokter</option>";
                }

                $select_dpjp .= "</select>";

                $nohp = $base->dbGetOne("SELECT COALESCE(mobile_nr,'00000000') FROM person where pid = $pid");

                $tpl->assign(array(
                        'DOKTER_DPJP'   => $select_dpjp,
                        'NOHP'          => $nohp
                ));

                $this->tpl = $tpl;
        }/*}}}*/

	function get_dokter_dpjp($base, $url, $uid) {
	      $timestamp = time();
	      $response = $this->_send_request($url, $this->HashBPJS($base), $uid, $timestamp);
		//echo $timestamp;
	      $data = json_decode($response, true);
		//if($this->S['userdata']->pid==1){
	#	myprint_r($response);
	#	echo 'ada';
	#	die();
		//}
	      $hasil = array();
	      if($data['metaData']['code'] == '200') {
	        foreach ($data['response']['list'] as $key => $value) {
	          array_push($hasil, $value);
	        }
	      }
	      return $hasil;
	    }


	function sub_verif_rujukan_act($base)/*{{{*/
        {

                $pid            = $this->get_var('pid',0);
                $doc_id         = $this->get_var('doc_id');
                $did            = $this->get_var('did');
                $dsid           = $this->get_var('dsid');
                $codedoc        = $this->get_var('codedoc');
                $norujukan      = $this->get_var('norujukan');
                $nohp           = $this->get_var('nohp');
                $peid           = $this->get_var('peid');

		#if ($this->S['userdata']->pid=='1') die();

                $data_rujukan = $ret  =  $this->get_data_rujukan($base,$norujukan);
		
		//$cekk = $ret['response']['rujukan']['peserta']['nik'];
		//$ktp_patient = $base->dbGetOne("SELECT nat_id_nr from person where pid = ".$pid);

		//if($cekk != $ktp_patient){
		//	 die("<script>alert('Data KTP Tidak sesuai dengan No RM yang anda masukan');window.location='$loc'</script>");      
		//}

		$bpjs_dept_code = $base->dbGetOne("SELECT bpjs_dept_code from department where did = ".$did);
		if($bpjs_dept_code ==''){

                        $loc = "index.php?mod=walk_registration&cmd=walkin_confrmation_patient_rujukan&verification=true&rm=$pid&doc_id=$doc_id&did=$did&dsid=$dsid&is_appointment=false";
                         die("<script>alert('Departmen / Poliklinik Yang Anda Tuju Belum Terhubung Dengan BPJS. Silahkan Hubungi Petugas Kami.');window.location='$loc'</script>");

                }

                if($bpjs_dept_code != $ret['response']['rujukan']['poliRujukan']['kode']){

                        $loc = "index.php?mod=walk_registration&cmd=walkin_confrmation_patient_rujukan&verification=true&rm=$pid&doc_id=$doc_id&did=$did&dsid=$dsid&is_appointment=false";
                         die("<script>alert('Nomor Rujukan Yang Anda Masukan Tidak Sesuai Depan Poli Tujuan Anda. Silahkan Periksa Kembali Nomor Rujukan Anda.');window.location='$loc'</script>");

                }
                if( $ret['metaData']['code'] != '200' ){
                        $msg = $ret['metaData']['message'];
                        $loc = "index.php?mod=walk_registration&cmd=walkin_confrmation_patient_rujukan&verification=true&rm=$pid&doc_id=$doc_id&did=$did&dsid=$dsid&is_appointment=false";
                        die("<script>alert('$msg');window.location='$loc'</script>");
                }

                $data = $ret['response'];
                LoadClass("modules.webservice");

                $get_no_kontrol = $base->dbGetOne("SELECT nextval('generate_no_skdp')");
                $noskdp = str_pad($get_no_kontrol, 6, 0, STR_PAD_LEFT);

                if( @intval($nohp) <= 0 || $nohp == ''){
                        $nohp = '00000000';
                }

                $q['asalrujukan']       = $data['tera']['faskes'];
                $q['nokartu']           = $data['rujukan']['peserta']['noKartu'];
                $q['diagnosa']          = $data['rujukan']['diagnosa']['kode'];
                $q['catatan']           = '';
                $q['poly']              = $data['rujukan']['poliRujukan']['kode'];
                $q['no_rujukan']        = $data['rujukan']['noKunjungan'];
                $q['jp']                = '2';
                $q['pid']               = $pid;
                $q['namapeserta']       = $data['rujukan']['peserta']['nama'];
                $q['tgl_rujukan']       = $data['rujukan']['tglKunjungan'];
                $q['perujuk_rs']        = $data['rujukan']['provPerujuk']['kode'];
                $q['nmkelas']           = $data['rujukan']['peserta']['hakKelas']['keterangan'];
                $q['tgl_sep']           = date('Y-m-d');
                $q['katarak']           = '0';
                $q['lakalantas']        = '0';
                $q['tgl_kejadian']      = '';
                $q['kelas_kartu']       = $data['rujukan']['peserta']['hakKelas']['keterangan'];
                $q['provinsi']          = '';
                $q['kabupaten']         = '';
                $q['kecamatan']         = '';
                $q['keterangan']        = '';
                $q['suplesi']           = '0';
                $q['no_suplesi']        = '';
                $q['noskdp']            = $noskdp;
                $q['kodeDPJP']          = $codedoc;
                $q['eksekutif']         = '0';
                $q['cob']               = '0';
                $q['penjamin']          = '';
                $q['notelp']            = $nohp;
                $q["from_kiosk"]        = 't';
		/*
                $bpjs = New Webservice($base);
                $bpjs->Q = $q;

                $get_sep = $bpjs->sub_get_sep($base);

                $ret = json_decode($get_sep,true);

                if( $ret['code'] != '200' ){
                        $msg = $ret['message'];
                        $loc = "index.php?mod=walk_registration&cmd=regtype";
                        die("<script>alert('$msg');window.location='$loc'</script>");
                }

                $_SESSION['kiosk_session'] = $get_sep;
                */
		$_SESSION['data_rujukan'] = $data_rujukan;

                $tpl = $base->_get_tpl("confirm-bpjs-rujukan.html");

                $rs = $base->dbQuery("SELECT *,AGE(date_birth) as usia FROM person WHERE pid = $pid");

                if( $rs->EOF ) {
                        die("<script>alert('Pasien tidak ditemukan');window.location='index.php'</script>");
                }

                $usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs->fields['usia'])));
                $usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';

                #$verify_msg = "NO SEP : {$ret['nosep']} <br/><br/> Klik Tombol Lanjut Untuk Melanjutkan Proses Registrasi ";
		$verify_msg = "No. Rujukan : {$norujukan} <br/><br/>Departmen / Poli Tujuan : {$ret['response']['rujukan']['poliRujukan']['nama']} <br/><br/> Klik Tombol Lanjut Untuk Melanjutkan Proses Registrasi ";

                $tpl->assign(array(
                        "pid"   => $pid,
                        "doc_id"        => $doc_id,
                        "did"           => $did,
                        "dsid"          => $dsid,
                        "norujukan"     => $norujukan,
                        "codedoc"       => $codedoc,
                        "nosep"         => $ret["nosep"],
			"poli_tujuan"   => $ret['response']['rujukan']['poliRujukan']['nama'],
                        "PHOTO"         => $this->show_person_photo($rs->fields['pid'],$rs->fields['photo']),
                        'VNOREKMED'     => $this->get_medical_record_id($rs->fields['pid']),
                        'VNAMA_PASIEN'  => ucwords($rs->fields['name_real']),
                        'VTP_LAHIR'     => "{$rs->fields['birth_place']} &nbsp;",
                        'VTGL_LAHIR'    => $rs->fields['date_birth'],
                        'AGE'           => $usia,
                        'VJK'           => ucwords($base->getLang($this->get_sex($rs->fields['sex']))),// . "&nbsp;",
                        'VJLN_RUMAH'    => ($rs->fields['addr_str1']=='') ? "{$rs->fields['addr_str']}" : "{$rs->fields['addr_str1']}",
                        'VERIFY_MSG'    => $verify_msg,
                        'nobpjs'        => $q['nokartu'],
			'nohp'                  => $nohp,
                        'peid'			=> $peid
                ));

                $this->tpl = $tpl;

        }/*}}}*/

	function get_data_rujukan($base,$norujukan){
        $main_uri   = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
        $main_uri   = rtrim($main_uri,"/");
        $url        = "$main_uri/Rujukan/$norujukan";
        $uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");

        LoadClass("modules.webservice");

        $timestamp = time();
        $response = $this->_send_request($url, $this->HashBPJS($base), $uid, $timestamp);
        $faskes = 1;
        $decode = json_decode($response,true);
        if( $decode['metaData']['code'] != '200' ){
                $url        = "$main_uri/Rujukan/RS/$norujukan";
                $timestamp = time();
                $response = $this->_send_request($url, $this->HashBPJS($base), $uid, $timestamp);
                $faskes = 2;
        }

        $decode = json_decode($response,true);
        $decode['response']['tera'] = array(
                "faskes"        => $faskes
        );

        return $decode;

        }

	function sub_print_sep_tracer($base)/*{{{*/
        {
                $regpid = $this->get_var('regpid');

                if(!$regpid){
    die("<script>alert('GAGAL PRINT SEP[1]');window.close();</script>");
}

$hasil_counter          = 1;

$sql    = "SELECT b.*,to_char(b.tgl_lahir,'dd/mm/YYYY') as tgl_lahir_bpjs,
        (CASE WHEN c.sex='m' THEN  'L' ELSE 'P' END) AS sex,
        (CASE WHEN b.jenis_pelayanan='t' THEN  'Rawat Inap' ELSE 'Rawat Jalan' END) AS jenis_rawat,
        (CASE WHEN b.no_kartu='-' THEN a.nopeg ELSE b.no_kartu END) as no_kartu,
        (CASE WHEN b.nama_peserta='-'  THEN c.name_real WHEN  b.nama_peserta='' THEN c.name_real ELSE b.nama_peserta END) as nama_peserta,
        to_char(a.tgl_sep,'dd MON YYYY / HH24:MI:SS') as tgl_sep,a.current_dept_nr,d.name_formal, AGE(b.tgl_lahir) as umur,a.current_bed_nr,a.is_inpatient
        ,a.referrer_dr, c.old_rm, a.no_reg,e.nama as nama_icd,e.kode,get_doctor_name(a.doctor_id) as dokternya,DATE(a.reg_date) as tgl_masuk,
	CASE WHEN f.ifirm_id IS NULL THEN 'umum' ELSE f.ifirm_name END as nama_penjamin

        FROM regpatient a 
        LEFT JOIN verifikasi_bpjs b ON (a.regpid=b.regpid) 
        LEFT JOIN person c ON (a.pid=c.pid)
        LEFT JOIN department d ON (b.poli_tujuan=d.bpjs_dept_code)
        LEFT JOIN icd10 e ON (lower(e.nama)=lower(b.diagnosa_awal) OR (e.kode=b.diagnosa_awal))
	LEFT JOIN insurance_firm f ON a.ifirm_id=f.ifirm_id
        WHERE a.regpid=$regpid";

$rs = $base->dbQuery($sql);

if($rs->EOF){
    die("<script>alert('GAGAL PRINT SEP[2]');window.close();</script>");
}

if($rs->fields['kode'] != '' && $rs->fields['nama_icd'] != '') {
    $diagnosa = $rs->fields['kode'].'-'.$rs->fields['nama_icd'];
} else {
    $diagnosa = $rs->fields['diagnosa_awal'];
}

$umur = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs->fields['umur'])));

    $VRS            = $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'");
    $VNOSEP         = $rs->fields['sep'];
    $KET_PRB        = ($rs->fields['prolanis_prb'] != '' && strtoupper($rs->fields['prolanis_prb']) != 'NULL' ) ? "<b>* PASIEN POTENSI PRB</b>" : "";
    $VTGLSEP        = str_replace("/ 00:00:00","",$rs->fields['tgl_sep']);
    $VNOKARTU       = $rs->fields['no_kartu'];
    $VNOREG         = $rs->fields['no_reg'];
    $VNOTELP        = $rs->fields['no_telp'];
    $NMPESERTA      = $rs->fields['nama_peserta'];
    $VLAHIR         = $rs->fields['tgl_lahir_bpjs'];
    $VPENJAMIN      = $penjamin;
    $VKELAMIN       = $rs->fields['sex'];
    $VPESERTA       = $rs->fields['jenis_peserta'];
    $VJNSRAWAT      = $rs->fields['jenis_rawat'];
    $VKRAWAT        = $rs->fields['nama_kelas_jaminan'];
    $VDIAG          = $diagnosa;
    $VASAL          = ($rs->fields['nmprovider']=='')?$rs->fields['referrer_dr']:$rs->fields['nmprovider'];
    $VCATATAN       = $rs->fields['catatan'];
    $VTUJUAN        = ($rs->fields['is_inpatient']=='f')?'Sub/Spesialis':'Ruangan Tujuan';
    $VPOLY          = ($rs->fields['is_inpatient']=='f')?$base->dbgetOne("select a.name_formal from department a where a.did=".$rs->fields['current_dept_nr'])/*$rs->fields['name_formal']*/:$base->dbgetOne("select class_name ||' - '|| room_location from vhotel_allbed where hbid=".$rs->fields['current_bed_nr']);
    $VNOPID         = $this->get_medical_record_id($rs->fields['pid']);
    $VOLDRM         = ($rs->fields['old_rm']=='' || $rs->fields['old_rm']==0) ? "-" : $rs->fields['old_rm'];
    $UMUR           = $umur;
    $VREGPID        = $regpid;
    $COUNTER_PRINT  = $hasil_counter;
    $VNOW           = date_format(date_create($base->dbGetOne("SELECT now();")), 'd/m/Y H:i:s A');
    $VLOGIN         = $base->dbgetOne("SELECT name_real FROM person WHERE pid='-491'");

    $layout = "<div style='border: none;font-size: 14pt;' id='print'>
            <div style='width:auto; margin:auto; text-align:center'>
            <img src='data:image/jpeg;base64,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AAAAAADQAgAAQAIAAAAAAAAAAAAAGAMAAGQCAAAAAcADAACwBAAAAQAPJwEAbGx1bgAAAAAAAAAAAAA4QklNA+0AAAAAABAASAJOAAEAAgBIAk4AAQACOEJJTQQmAAAAAAAOAAAAAAAAAAAAAD+AAAA4QklNBA0AAAAAAAQAAAB4OEJJTQQZAAAAAAAEAAAAHjhCSU0D8wAAAAAACQAAAAAAAAAAAQA4QklNBAoAAAAAAAEAADhCSU0nEAAAAAAACgABAAAAAAAAAAI4QklNA/UAAAAAAEgAL2ZmAAEAbGZmAAYAAAAAAAEAL2ZmAAEAoZmaAAYAAAAAAAEAMgAAAAEAWgAAAAYAAAAAAAEANQAAAAEALQAAAAYAAAAAAAE4QklNA/gAAAAAAHAAAP////////////////////////////8D6AAAAAD/////////////////////////////A+gAAAAA/////////////////////////////wPoAAAAAP////////////////////////////8D6AAAOEJJTQQAAAAAAAACAAA4QklNBAIAAAAAAAIAADhCSU0EMAAAAAAAAQEAOEJJTQQtAAAAAAAGAAEAAAACOEJJTQQIAAAAAAAQAAAAAQAAAkAAAAJAAAAAADhCSU0EHgAAAAAABAAAAAA4QklNBBoAAAAAA0kAAAAGAAAAAAAAAAAAAABPAAAB/AAAAAoAVQBuAHQAaQB0AGwAZQBkAC0AMgAAAAEAAAAAAAAAAAAAAAAAAAAAAAAAAQAAAAAAAAAAAAAB/AAAAE8AAAAAAAAAAAAAAAAAAAAAAQAAAAAAAAAAAAAAAAAAAAAAAAAQAAAAAQAAAAAAAG51bGwAAAACAAAABmJvdW5kc09iamMAAAABAAAAAAAAUmN0MQAAAAQAAAAAVG9wIGxvbmcAAAAAAAAAAExlZnRsb25nAAAAAAAAAABCdG9tbG9uZwAAAE8AAAAAUmdodGxvbmcAAAH8AAAABnNsaWNlc1ZsTHMAAAABT2JqYwAAAAEAAAAAAAVzbGljZQAAABIAAAAHc2xpY2VJRGxvbmcAAAAAAAAAB2dyb3VwSURsb25nAAAAAAAAAAZvcmlnaW5lbnVtAAAADEVTbGljZU9yaWdpbgAAAA1hdXRvR2VuZXJhdGVkAAAAAFR5cGVlbnVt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dD0iaW1hZ2UvanBlZyIgeGFwOkNyZWF0b3JUb29sPSJBZG9iZSBQaG90b3Nob3AgQ1MzIFdpbmRvd3MiIHhhcDpDcmVhdGVEYXRlPSIyMDEzLTExLTA3VDA4OjIxOjA4KzA3OjAwIiB4YXA6TW9kaWZ5RGF0ZT0iMjAxMy0xMS0wN1QwODoyMTowOCswNzowMCIgeGFwOk1ldGFkYXRhRGF0ZT0iMjAxMy0xMS0wN1QwODoyMTowOCswNzowMCIgeGFwTU06RG9jdW1lbnRJRD0idXVpZDowNjZCNzM1NDRBNDdFMzExODlGNUYxNTQwMzUwRDcxRCIgeGFwTU06SW5zdGFuY2VJRD0idXVpZDowNzZCNzM1NDRBNDdFMzExODlGNUYxNTQwMzUwRDcxRCIgcGhvdG9zaG9wOkNvbG9yTW9kZT0iMyIgcGhvdG9zaG9wOklDQ1Byb2ZpbGU9InNSR0IgSUVDNjE5NjYtMi4xIiBwaG90b3Nob3A6SGlzdG9yeT0iIiB0aWZmOk9yaWVudGF0aW9uPSIxIiB0aWZmOlhSZXNvbHV0aW9uPSI3MjAwOTAvMTAwMDAiIHRpZmY6WVJlc29sdXRpb249IjcyMDA5MC8xMDAwMCIgdGlmZjpSZXNvbHV0aW9uVW5pdD0iMiIgdGlmZjpOYXRpdmVEaWdlc3Q9IjI1NiwyNTcsMjU4LDI1OSwyNjIsMjc0LDI3NywyODQsNTMwLDUzMSwyODIsMjgzLDI5NiwzMDEsMzE4LDMxOSw1MjksNTMyLDMwNiwyNzAsMjcxLDI3MiwzMDUsMzE1LDMzNDMyO0JGRTU4NEVBMTFERjlFMzk1NkJGRjhCNTczODY2REI3IiBleGlmOlBpeGVsWERpbWVuc2lvbj0iNTA4IiBleGlmOlBpeGVsWURpbWVuc2lvbj0iNzkiIGV4aWY6Q29sb3JTcGFjZT0iMSIgZXhpZjpOYXRpdmVEaWdlc3Q9IjM2ODY0LDQwOTYwLDQwOTYxLDM3MTIxLDM3MTIyLDQwOTYyLDQwOTYzLDM3NTEwLDQwOTY0LDM2ODY3LDM2ODY4LDMzNDM0LDMzNDM3LDM0ODUwLDM0ODUyLDM0ODU1LDM0ODU2LDM3Mzc3LDM3Mzc4LDM3Mzc5LDM3MzgwLDM3MzgxLDM3MzgyLDM3MzgzLDM3Mzg0LDM3Mzg1LDM3Mzg2LDM3Mzk2LDQxNDgzLDQxNDg0LDQxNDg2LDQxNDg3LDQxNDg4LDQxNDkyLDQxNDkzLDQxNDk1LDQxNzI4LDQxNzI5LDQxNzMwLDQxOTg1LDQxOTg2LDQxOTg3LDQxOTg4LDQxOTg5LDQxOTkwLDQxOTkxLDQxOTkyLDQxOTkzLDQxOTk0LDQxOTk1LDQxOTk2LDQyMDE2LDAsMiw0LDUsNiw3LDgsOSwxMCwxMSwxMiwxMywxNCwxNSwxNiwxNywxOCwyMCwyMiwyMywyNCwyNSwyNiwyNywyOCwzMDtBQzQyRURCOUM5RTJBOTBCM0YwRTA5NDNGNTIxQjIyQSI+IDx4YXBNTTpEZXJpdmVkRnJvbSBzdFJlZjppbnN0YW5jZUlEPSJ1dWlkOjA1NkI3MzU0NEE0N0UzMTE4OUY1RjE1NDAzNTBENzFEIiBzdFJlZjpkb2N1bWVudElEPSJ1dWlkOjA1NkI3MzU0NEE0N0UzMTE4OUY1RjE1NDAzNTBENzFEIi8+IDwvcmRmOkRlc2NyaXB0aW9uPiA8L3JkZjpSREY+IDwveDp4bXBtZXRhPiAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgIDw/eHBhY2tldCBlbmQ9InciPz7/4gxYSUNDX1BST0ZJTEUAAQEAAAxITGlubwIQAABtbnRyUkdCIFhZWiAHzgACAAkABgAxAABhY3NwTVNGVAAAAABJRUMgc1JHQgAAAAAAAAAAAAAAAQAA9tYAAQAAAADTLUhQICAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAABFjcHJ0AAABUAAAADNkZXNjAAABhAAAAGx3dHB0AAAB8AAAABRia3B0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'
            style='height:35px; float:left; margin-right:100px;margin-left:20px'>
                <h1 style='font-size:.8em; float:left; border:none'>SURAT ELEGIBILITAS PESERTA<br>RSU KASIH BUNDA</h1>
                <h1 style='border: none; font-size:.8em;float:right;'>
                     No. RM BARU <br/><span>$VNOPID</span>
                </h1>
            </div>
            <br/><br/><br/>
                <div style='margin-left:1cm;'>
            <table width='100%' border='0' style='font-size:.7em' class='cleared' id='datasep'>
                <tr>
                    <td width='100'>No SEP</td>
                    <td>: $VNOSEP</td>
                    <td colspan='2'></td>
                </tr>
                <tr>
                    <td>Tgl. SEP</td>
                    <td>: $VTGLSEP</td>
                    <td width='100'>Peserta</td>
                    <td>: $VPESERTA</td>
                </tr>
                <tr>
                    <td>No. Kartu</td>
                    <td>: $VNOKARTU</td>
                    <td>COB</td>
                    <td>:</td>
                </tr>
                <tr>
                    <td>Nama Peserta</td>
                    <td>: $NMPESERTA</td>
                    <td>Jns Rawat</td>
                    <td>: $VJNSRAWAT</td>
                </tr>
                <tr>
                    <td>Tgl Lahir</td>
                    <td>: $VLAHIR ($UMUR)</td>
                    <td>Penjamin</td>
                    <td>: $VPENJAMIN</td>
                </tr>
                <tr>
                    <td>No. Telepon</td>
                    <td>: $VNOTELP</td>
                    <td colspan='2'></td>
                </tr>
                <tr>
                    <td>Jns Kelamin</td>
                    <td>: $VKELAMIN</td>
                    <td colspan='2' rowspan='4' align='left'>
                        <table width='30%' border='0' style=' border:none; margin:auto;float: left;'>
                            <tr style=' border:none;'>
                                <td width='' valign='top' style=' border:none; border-bottom:solid 1px;'>Pasien/<br>Keluarga
                                    Pasien <br><br><br></td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td>Sub/Spesialis</td>
                    <td>: $VPOLY</td>
                </tr>
                <tr>
                    <td valign='top'>Faskes Perujuk</td>
                    <td valign='top'>: $VASAL </td>
                </tr>
                <tr valign='top'>
                    <td valign='top'>Diagnosa Awal</td>
                    <td valign='top'>: $VDIAG</td>
                </tr>
                <tr valign='top'>
                    <td valign='top'>Catatan</td>
                    <td valign='top'>: $VCATATAN</td>
                </tr>
            </table>
        </div>
            <br />
            <div style='padding-top:5px;margin-left:1cm;'><span style='font-size:.6em; font-style:italic;'>* Saya Menyetujui BPJS
                    Kesehatan menggunakan informasi Medis Pasien jika diperlukan.<br></span></div>
            <div style='padding-top:5px;margin-left:1cm;'><span style='font-size:.6em; font-style:italic;'>* SEP bukan sebagai bukti
                    penjaminan peserta<br></span></div>
            <div style='padding-top:5px;margin-left:1cm;'><span style='font-size:.6em; font-style:italic;'>* Peserta PBI sesuai dengan
                    hak kelas tanggungan nya (<strong>tidak boleh naik kelas</strong>)</span></div>
            <div style='padding-top:5px;margin-left:1cm;'><span style='font-size:.6em; font:bolder'><strong>Cetakan ke 1 - $VNOW</strong></span></div>
        </div>
        </body>";

//echo $layout;die;

        $ip = "192.168.1.79";

	$namaprinter = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'printer_sep_kiosk'");

	if( !$namaprinter ) $namaprinter = "HP LaserJet Professional P1102";
        $data = base64_encode($layout);

        $url = "http://$ip/TeraPrint/TeraPrint.php";

        $ch = curl_init( $url );
        curl_setopt( $ch, CURLOPT_POST, true);
        curl_setopt( $ch, CURLOPT_POSTFIELDS, array(
                'html_data' => $data,
                'printer_location' => $namaprinter
        ));
        curl_setopt( $ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt( $ch, CURLOPT_HEADER, 0);
        curl_setopt( $ch, CURLOPT_RETURNTRANSFER, 1);

        $ret = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        $ret = json_decode($ret,true);

	// AUTO PRINT LABEL
	$this->sub_print_label_auto($base,$rs->fields);

        die('<script>window.close()</script>');
        }/*}}}*/

        function print_zpl($data, $urls, $jumlah, $tprinter) {
         $timestamp = date("Y-m-d_His");
            $tmpdir = "/tmp/";

            $thefile = $tmpdir.'KIOSK-'.$timestamp.".zpl";
            $handle = fopen($thefile, 'w');
            for($x=0; $x<$jumlah; $x++) {
                fwrite($handle, $data);
            }
        fclose($handle);
        $url = "http://".$urls.":11345";

        $ch = curl_init( $url );

        curl_setopt( $ch, CURLOPT_POST, true);

        $filetype = "text/plain";
        $filename = 'ip1-'.$timestamp.".zpl";

            curl_setopt(
                $ch,
                CURLOPT_POSTFIELDS,
                array(
                    'data' => $data,
                    'filename' => $filename,
                            'tipe' => $tprinter
                )
            );
        curl_setopt( $ch, CURLOPT_SAFE_UPLOAD, false);
        curl_setopt( $ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt( $ch, CURLOPT_HEADER, 0);
        curl_setopt( $ch, CURLOPT_RETURNTRANSFER, 1);

        echo curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        unlink($thefile);
        curl_close($ch);
	
            die("<script>window.close();</script>");
        }

	function sub_print_label_auto($base,$data=false){
		
				if( !$data )die;


                $d = New Dateparse;

                $layout____ = "
^XA

^CF0,33,33
^FO25,25^FB540,1,0,C^FD{$data['nama_peserta']}, ({$data['sex']})^FS

^CF0,20,20
^FO25,55^FB540,1,0,C^FD*".$this->get_medical_record_id($data["pid"])."* / ".$d->isodate2string( date("Y-m-d",strtotime($data['tgl_lahir'])) )." (". str_replace(array("years","mon","days"),array("Th","Bln","Hr"),$data['umur']) ." )^FS

^CF0,25,25
^FO90,80^FD{$data['name_formal']}^FS
^FO90,105^FD{$data['dokternya']}^FS
^FO90,135^FD*{$data['nama_penjamin']}*^FS

^FO260,155^FDTgl Masuk : ".$d->isodate2string( date("Y-m-d",strtotime($data['tgl_masuk'])))."^FS

^XZ";


	$layout = "
^XA

^CF0,30,30
^FO25,25^FB710,1,0,C^FD{$data['nama_peserta']}, ({$data['sex']})^FS

^CF0,20,20
^FO25,55^FB720,1,0,C^FD*".$this->get_medical_record_id($data["pid"])."* / ".$d->isodate2string( date("Y-m-d",strtotime($data['tgl_lahir'])) )." (". str_replace(array("years","mon","days"),array("Th","Bln","Hr"),$data['umur']) ." )^FS

^CF0,25,25
^FO210,80^FD{$data['name_formal']}^FS
^FO210,105^FD{$data['dokternya']}^FS
^FO210,135^FD*{$data['nama_penjamin']}*^FS

^FO280,155^FDTgl Masuk : ".$d->isodate2string( date("Y-m-d",strtotime($data['tgl_masuk'])))."^FS

^XZ";

        $forprint = false;

        #$jumlahCetak = 8;
        $jumlahCetak = 5;
	if( $data['current_dept_nr'] == '4' ) $jumlahCetak = 11;

        for($i=1;$i<=$jumlahCetak;$i++){
                $forprint .= $layout;
        }
        
        $PrinterName = "\\\Kiosk-k\LabelKiosk";
        $HostIP = "192.168.1.79";
        $data = base64_encode($forprint);
        $url = "http://$HostIP/TeraPrint/TeraZPL.php";
        $ch = curl_init( $url );
        curl_setopt( $ch, CURLOPT_POST, true);

            curl_setopt(
                $ch,
                CURLOPT_POSTFIELDS,
                array(
                    'data' => $data,
                    'printer'   => $PrinterName,
                    'ip_printer'        => $HostIP
                )
            );

        curl_setopt( $ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt( $ch, CURLOPT_HEADER, false);
        curl_setopt( $ch, CURLOPT_RETURNTRANSFER, 1);

        $exec = curl_exec($ch);
        $info = curl_getinfo($ch);
        $err = curl_error($ch);
        curl_close($ch);


        }

	function sub_print_label_tracer($base){ /*{{{*/
		$regpid = $this->get_var('regpid');


		$sql    = "SELECT b.*,to_char(b.tgl_lahir,'dd/mm/YYYY') as tgl_lahir_bpjs,
        (CASE WHEN c.sex='m' THEN  'L' ELSE 'P' END) AS sex,
        (CASE WHEN b.jenis_pelayanan='t' THEN  'Rawat Inap' ELSE 'Rawat Jalan' END) AS jenis_rawat,
        (CASE WHEN b.no_kartu='-' THEN a.nopeg ELSE b.no_kartu END) as no_kartu,
        (CASE WHEN b.nama_peserta='-'  THEN c.name_real WHEN  b.nama_peserta='' THEN c.name_real ELSE b.nama_peserta END) as nama_peserta,
        to_char(a.tgl_sep,'dd MON YYYY / HH24:MI:SS') as tgl_sep,a.current_dept_nr,d.name_formal, AGE(b.tgl_lahir) as umur,a.current_bed_nr,a.is_inpatient
        ,a.referrer_dr, c.old_rm, a.no_reg,e.nama as nama_icd,e.kode,get_doctor_name(a.doctor_id) as dokternya,DATE(a.reg_date) as tgl_masuk,
        CASE WHEN f.ifirm_id IS NULL THEN 'umum' ELSE f.ifirm_name END as nama_penjamin

        FROM regpatient a 
        LEFT JOIN verifikasi_bpjs b ON (a.regpid=b.regpid) 
        LEFT JOIN person c ON (a.pid=c.pid)
        LEFT JOIN department d ON (b.poli_tujuan=d.bpjs_dept_code)
        LEFT JOIN icd10 e ON (lower(e.nama)=lower(b.diagnosa_awal) OR (e.kode=b.diagnosa_awal))
        LEFT JOIN insurance_firm f ON a.ifirm_id=f.ifirm_id
        WHERE a.regpid=$regpid";

	$rs = $base->dbQuery($sql);

	$this->sub_print_label_auto($base,$rs->fields);

	}/*}}*/

	function sub_validate_qr($base){

		$rm = $this->get_var('mrid');
		$result = array();

		$found = $base->dbGetOne("select 1 from perjanjian where kode_booking = UPPER('".$rm."') AND date(tgl_janji) = date(now())");
		if($found){
			$result = array('found'=>true);
		}else{
			$result = array('found'=>false);
		}
		echo json_encode($result);
		die();
	}

	function sub_verify_qr_janji($base){
		// $base->db->debug = true;
		$rm 	= $this->get_var('mrid');
		$result = array();

		$found 	= $base->dbGetOne("select 1 from perjanjian where kode_booking = UPPER('".$rm."') AND date(tgl_janji) = date(now()) ");

		if($found){
			$sql_janji = "
				SELECT
					A.peid, A.pid, A.did, A.doctor_id, A.dsid, A.telp,
					(CASE WHEN A.is_asuransi IS TRUE THEN 't' ELSE 'f' END) as is_asuransi,
					A.no_rujukan_bpjs, A.no_bpjs, B.kd_dpjp
				FROM
					perjanjian A
				JOIN emp B ON B.pid = A.doctor_id
				WHERE
					A.kode_booking = UPPER('".$rm."')
				AND date(A.tgl_janji) = date(now())";
			$rs			= $base->dbQuery($sql_janji);
			$did 		= $rs->fields['did'];
			$doctor_id 	= $rs->fields['doctor_id'];
			$dsid 		= $rs->fields['dsid'];

			$result 	= array(
				'found'			=> true,
				'rmnya'			=> $rs->fields['pid'],
				'doc_id'		=> $doctor_id,
				'dsid'			=> $dsid,
				'did'			=> $did,
				'is_asuransi'	=> $rs->fields['is_asuransi'],
				'peid'			=> $rs->fields['peid'],
				'telp'			=> $rs->fields['telp'],
				'no_rujukan'	=> $rs->fields['no_rujukan_bpjs'],
				'no_bpjs'		=> $rs->fields['no_bpjs'],
				'kd_dpjp'		=> $rs->fields['kd_dpjp']
			);
		}else{
			$result = array('found'=>false,'doc_id'=>0,'dsid'=>0,'did'=>0);
		}
		echo json_encode($result);
		die();
	}
	
}

?>
