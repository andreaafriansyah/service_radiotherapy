<?php

  # load class doctor
  require_once('../doctor.php');

  class doctor_worklist extends doctor
  {
    
    function __construct(&$base)
    {
      parent::__construct($base);
    }

    function run(&$base)
    {
      $submenu = $this->get_var('cmd');
      if (method_exists($this,"sub_$submenu") && (!eregi('run',$submenu)))
      {
        $func = "sub_$submenu";
        $this->$func($base);
      }
      else 
        $this->index($base);
    }

    function index(&$base)
    {
      // $base->db->debug=true;
      $tpl = $base->_get_tpl('modules/doctor/doctor_worklist/doctor_worklist.html');

      $is_dokter = 'f';
      $tmid      = 0;
      if($this->S['userdata']->pid < 0)
      {
        $is_dokter = $base->dbgetone("SELECT is_doctor FROM person WHERE pid = ".$this->S['userdata']->pid);
        if($is_dokter =='t')
        {
          $tmid = $base->dbgetone("SELECT tmid FROM person WHERE pid = '".$this->S['userdata']->pid."'");
        }
      }

    $day= date('j');
    $month = date('m');
    $year = date('Y');
    
    //untuk tanggal
    $tstamp = mktime(date('G'),0,0,$month,$day,$year);
    $dates = getdate($tstamp);

    $numday = $dates['wday'];

      $jml_jad = $base->dbGetOne("SELECT count(dsid) FROM doctor_schedule WHERE pid = ".$this->S['userdata']->pid);
      if ($jml_jad>1) {
        $dsid = $base->dbGetOne("SELECT dsid FROM doctor_schedule WHERE pid = ".$this->S['userdata']->pid." and TO_CHAR(NOW(),'HH24:MI') between TO_CHAR((date(NOW())::text|| ' ' ||start_hour||':'||start_minute)::TIMESTAMP, 'HH24:MI') AND TO_CHAR((date(NOW())::text|| ' ' ||end_hour||':'||end_minute)::TIMESTAMP, 'HH24:MI') AND weekday = ".$numday);
      }else{
        $dsid = $base->dbGetOne("SELECT dsid FROM doctor_schedule WHERE pid = ".$this->S['userdata']->pid." AND weekday = ".$numday);
      }

      $rs_status = $base->dbQuery(" SELECT 'Semua','-1' 
                                    UNION ALL 
                                    SELECT 'Menunggu','0' 
                                    UNION ALL 
                                    SELECT 'Periksa','1' 
                                    UNION ALL 
                                    SELECT 'Selesai','2'");
      $cbstat = $rs_status->getMenu2('stat',$this->get_var('stat',-1),false,false,0,'style="margin-right:10px;" class="form-control input-sm" id="stat"');

      $cfg_call_patient = $base->dbGetOne("SELECT  data FROM configs_rs WHERE confname = 'call_plasma_from'"); //1=NURSE 2=DOCTOR

      $weekday = date('w');
			if (strpos($_SERVER['REQUEST_URI'], 'migrasi') !== false) $weekday .= " AND 1=2";
      $qr = "SELECT a.dsid,a.pid,c.name_real,b.name_short as dept,
                    (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s/d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) as jadwal, a.is_vip
              FROM doctor_schedule a
              LEFT JOIN department b ON b.did = a.did
              LEFT JOIN person c ON c.pid = a.pid
              WHERE a.pid = ".$this->S['userdata']->pid." AND a.weekday = ".$weekday."
              ORDER BY a.start_hour,a.end_hour";
      $rsj = $base->dbQuery($qr);
      $no = 1;
      $active = '';
      $first_dsid = '';
      $tab = '<div class="clearfix" style="border-top: 1px solid #DDD;"></div>';
      $tab .= '<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">';
      $tab .= '<ul id="myTab1" class="nav nav-tabs bordered">';
      while (!$rsj->EOF) {
				$is_vip = ($rsj->fields['is_vip'] == 't') ? ' <span class="text-danger">[Eksekutif]</span>' : '';
        if($no == 1){
          $active = "active";
          $first_dsid = $rsj->fields["dsid"];
        }
        $tab .= '<li id="tab'.$no.'" class="'.$active.'">
                      <a href="#tab-panel'.$no.'" data-toggle="tab" onclick="update_list_pat('.$rsj->fields["dsid"].')">
                        <b>'.$rsj->fields["name_real"].$is_vip.'</b>
                        <br>
                        <i>'.$rsj->fields["dept"].' - '.$rsj->fields["jadwal"].'</i>
                      </a>
                    </li>';
        $no++;
        $active = '';
        $rsj->moveNext();
      }
      $tab .= '</ul>';
      $tab .= '</div>';

			$local_addr = explode(' ', exec('hostname -I'))[0];
			$ipnodejs = $local_addr === $_SERVER['SERVER_ADDR'] ? 'ip_nodejs' : 'tunneling_ip_nodejs';
			$ipnodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = '{$ipnodejs}'");
      $tpl->assign(array(
        'RELPATH'   => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'randomId'  => uniqid('', true),
        'dsid' => $dsid,
        'ipnodejs' => $ipnodejs,
        'USER_ID' => $this->S['userdata']->pid,
        'CBSTAT' => $cbstat,
        'tanggal' => date('d-m-Y'),
        'TABS' => $tab,
        'first_dsid' => $first_dsid,
        'CALL' => $cfg_call_patient == '1' ? '<a></a>' : '<a href="#" class="btn btn-default btn-xs" rel="tooltip" data-placement="top" title="Call Patient" data-original-title="Call Patient" id="callPatient"><i class="fa fa-bullhorn"></i></a>',
      ));

      if ($_SESSION['userdata']->is_doctor != 't') {
      } else {
        $user_id = $_SESSION['userdata']->pid;
				if($_SESSION['userdata']->pid == 1) $user_id = -11;
        /*$sql_verif = "SELECT SUM(id) FROM (
            SELECT count(odid) AS id FROM ops_diagnosa a
						INNER JOIN regpatient b ON a.regpid = b.regpid
						WHERE COALESCE(is_verif, FALSE) IS NOT TRUE AND verif_by = $user_id
            UNION ALL 
            SELECT count(odpid) AS id FROM ops_diagnosa_perawat a
						INNER JOIN regpatient b ON a.regpid = b.regpid
						WHERE COALESCE(is_verif, FALSE) IS NOT TRUE AND verif_by = $user_id
            UNION ALL 
            SELECT count(catperid) AS id FROM ops_catper a
						INNER JOIN regpatient b ON a.regpid = b.regpid
						WHERE COALESCE(is_verif, FALSE) IS NOT TRUE AND verif_by = $user_id
            UNION ALL 
            SELECT count(kdid) AS id FROM kunjungan_dokter a
						INNER JOIN regpatient b ON a.regpid = b.regpid
						WHERE COALESCE(is_verif, FALSE) IS NOT TRUE AND verif_by = $user_id
          ) x";
          $count_verif = $base->dbGetOne($sql_verif);

          $sql_verifs = "SELECT SUM(id) FROM (
            SELECT count(a.adlid) AS id FROM askep_data_list a JOIN regpatient b ON (a.regpid = b.regpid) WHERE a.butuh_verif IS TRUE AND COALESCE(a.is_verif, FALSE) IS NOT TRUE AND b.doctor_id = $user_id GROUP BY b.regpid, a.adlid
          ) x";
          $count_verifs = $base->dbGetOne($sql_verifs);

          if ($count_verifs > 0) {
              $note_askep =" dan ".$count_verifs." Assesment";
          }

          if ($count_verif > 0) {
            // $notif_verif = 'alert(\'Ada '.$count_verif.' '.$note_askep.' SOAP yang perlu verifikasi anda\');';
						$notif_verif = "var notif_verif = 'Ada {$count_verif} {$note_askep} SOAP yang perlu verifikasi anda';";
	  }*/
      }

			// FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START
			/* notifikasi popup saat login jika ada SOAP/SBAR/Dokumen yang perlu diverifikasi, muncul sekali per sesi login */
			$verifNotif = array('show' => false, 'total' => 0);
			if ( $is_dokter == 't' && empty($_SESSION['verifikasi_notif_shown']) )
			{
				$countVerif = $this->_countVerifikasi($base, $this->S['userdata']->pid);
				if ( $countVerif['total'] > 0 )
				{
					$verifNotif = array('show' => true, 'total' => $countVerif['total']);
					$_SESSION['verifikasi_notif_shown'] = true;
				}
			}
			$verifNotifJson = json_encode($verifNotif);
			// FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END

			if (!$notif_verif) $notif_verif = "var notif_verif;";
    	$use_nomor_antrian = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_nomor_antrian'");
    	$use_konsep_blocking_encounter = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsep_blocking_encounter'");
			$out_order_by = $use_nomor_antrian == 't' ? 1 : 2;
      # set javascript variable
      echo "<script>
              var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
              var _JWT = '".create_token()."';
              var _ISDOCTOR = '".$is_dokter."';
              var _TMID     = '".$tmid."';
              var USE_NOMOR_ANTRIAN = '".$use_nomor_antrian."';
              var USE_KONSEP_BLOCKING_ENCOUNTER = '".$use_konsep_blocking_encounter."';
              var _OUT_ORDER_BY = ".$out_order_by.";
              var _VERIF_NOTIF = ".$verifNotifJson.";
              ".$notif_verif."
            </script>";

      $tpl->echoParsedPage();
    }

    function sub_apiGetPatient($base)
    {
      # untuk function api harus validasi token dulu
      # validate_token();
//      if($this->S['userdata']->pid==1)$base->db->debug = true;

      $type = $this->get_var('type', 'out');
      $stat = $this->get_var('stat', '-2');
      $id_jadwal = $this->get_var('id_jadwal', '');
      $id_kelas = $this->get_var('id_kelas', '');
      $id_ruang = $this->get_var('id_ruang', '');

      switch ($type) {
        case 'inp':
          $this->_inpatientData($base,$id_kelas,$id_ruang);
          break;

        case 'igd':
          $this->_emergencyData($base);
          break;

        case 'sur':
          $this->_surgeryData($base);
          break;

        case 'ref':
          $this->_referralData($base);
          break;
        
        case 'onc':
          $this->_oncallData($base);
          break;

        case 'odc':
          $this->_odcData($base);
          break;

        # myTask : tab appointment ok
        case 'rop':
          $this->_rencanaOperasiData($base);
          break;

        # myTask : tab MCU
        case 'mcu':
          $this->_mcuData($base);
          break;

        case 'inp_all':
          $this->_inpatientData($base);
          break;

				case 'pengganti':
          $this->_penggantiData($base);
          break;

        // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
        case 'sbar':
          $this->_sbarData($base);
          break;

        // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START
        case 'soap_verif':
          $this->_soapVerifData($base);
          break;

        case 'dokumen_verif':
          $this->_dokumenVerifData($base);
          break;
        // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END

        default:
          $this->_outpatientData($base,$stat,$id_jadwal);
          break;
      }
    }

	      function _penggantiData($base,$stat='')
    {
      // if($this->S['userdata']->pid == 1)$base->db->debug = true;

            $doctor_id = $this->S['userdata']->pid;

            if($this->S['userdata']->pid==1){
                    // $doctor_id = -3;
                    $doctor_id = -18;
          }

      $dsid = $this->get_var('dsid');

      $now = date('Y-m-d');
      if ($stat!='-1') {
        if ($stat == '0') {
           $addsql = "AND (a.patient_status = '0' OR a.patient_status is null)";
        }elseif ($stat == '1') {
           $addsql = "AND a.patient_status = '1'";
        }elseif ($stat == '2') {
           $addsql = "AND a.patient_status = '2'";
        }elseif ($stat == '3') {
           $addsql = "AND a.patient_status = '3'";
        }elseif ($stat == '4') {
           $addsql = "AND a.patient_status = '4'";
      }elseif ($stat =='-2'){
         $addsql = "AND (a.patient_status IN ('0','1','3','4') OR a.patient_status is null)";
      }
      }

      // if ($dsid == '')
      // {
        $day = date('j');
        $month = date('m');
        $year = date('Y');

        // untuk tanggal
        $tstamp = mktime(date('G'), 0, 0, $month, $day, $year);
        $dates = getdate($tstamp);
        $numday = $dates['wday'];

        $dsid = $base->dbGetOne("SELECT STRING_AGG(dsid::VARCHAR , ',') as dsid FROM doctor_schedule WHERE pid = ".$doctor_id." AND weekday = ".$numday."");
        if($dsid == ''){
          $dsid = '0';
        }
      // }

      $sql = "SELECT x.*, y.urutan, y.urutan_orig FROM ( ";
		
      $sql .= "SELECT a.regpid as sid, 'f' as is_appoinment, TO_CHAR(a.waktu_periksa, 'HH24:MI') as jam
                    , format_rm(a.pid) as no_rm, get_name(a.pid) as nama
                    , (CASE WHEN b.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                    , (CASE WHEN b.date_birth IS NOT NULL THEN date_part('year', age(b.date_birth)) || ' Years' ELSE '-' END) as umur
                    , (CASE WHEN a.referrer_dr IN (NULL, 'Inisiatif Sendiri', 'Keinginan Sendiri') THEN 'Walk In' ELSE 'Referral' END) as src
                    , (SELECT COUNT(x.regpid) FROM regpatient x WHERE x.pid = a.pid AND x.current_dept_nr=a.current_dept_nr AND x.doctor_id = $doctor_id LIMIT 1) as cnt
                    , (CASE WHEN a.patient_status IS NULL THEN 'Waiting'
                            WHEN a.patient_status = '1' THEN 'Engaged'
                            WHEN a.patient_status = '2' AND a.is_discharged IS NOT TRUE THEN 'Completed'
                            WHEN a.patient_status = '3' AND a.is_discharged IS NOT TRUE THEN 'Hold'
                            WHEN a.patient_status = '4' AND a.is_discharged IS NOT TRUE THEN 'Hold By Doctor'
                            WHEN a.patient_status = '2' AND a.is_discharged IS TRUE THEN 'Discharged' END) as status
                    , a.regpid, a.pid, a.no_reg, a.no_urut as num
                    ,(SELECT COALESCE((SELECT w.pvsid FROM patient_vital_signs w WHERE w.regpid = a.regpid ORDER BY w.pvsid LIMIT 1),-1)) as data_sign
                    , a.is_waiting_list, a.dsid, a.is_discharged
                    , a.doctor_id
              FROM regpatient a
                  INNER JOIN person b ON b.pid = a.pid
                  LEFT JOIN department c ON c.did = a.current_dept_nr
              WHERE date(a.reg_date) = date('{$now}') AND a.doctor_id = $doctor_id AND a.is_inpatient IS NOT TRUE --AND a.is_discharged IS NOT TRUE
              $addsql
              GROUP BY a.regpid, b.sex, b.date_birth";

      $sql .= " ) x
                INNER JOIN regpatient_sequence y ON y.regpid = x.sid AND y.doc_id = $doctor_id
                --AND date(y.reg_date) = date('{$now}')
                AND y.dsid = x.dsid
                WHERE x.dsid NOT IN ($dsid) AND x.doctor_id = $doctor_id
                ORDER BY y.urutan";

      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->dbQuery($sql);

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {
        if ($rs->fields['cnt'] == 0) $newStat = 'New';
        else $newStat = 'Follow Up';

        if ($rs->fields['is_waiting_list'] == 't') $is_waiting_list = '<span style="color: #f00; float: right;">[Waiting List]</span>';
        else $is_waiting_list = '';

        if ($rs->fields['is_appoinment'] == 'f' && $rs->fields['is_discharged'] == 't') $visit_type = '<span style="color: #f00; float: right;">[ Tutup Kunjungan ]</span>';
        else $visit_type = '';

        # set data sesuai dengan urutan di HTML nya
        $data[] = array(
          $rs->fields['jenis'],
          $rs->fields['urutan'],
          $rs->fields['num'],
          $rs->fields['no_rm'],
          $rs->fields['nama']. $is_waiting_list,
          $rs->fields['sex'] .', '. $rs->fields['umur'],
          $rs->fields['src']. $visit_type,
          $newStat,
          $rs->fields['status'],
          $rs->fields['regpid'] .'|'. $rs->fields['pid'] .'|'. $rs->fields['no_reg'].'|'.$rs->fields['data_sign'],
          ''
        );

        $rs->moveNext();
      }

      die(json_encode($data));
    }
 
    function _outpatientData($base,$stat='',$id_jadwal='')
    {
      // if($this->S['userdata']->pid==1) $base->db->debug = true;
      $doctor_id = $this->S['userdata']->pid;
      if ($this->S['userdata']->pid == 1) $doctor_id = -18;
      $now_lama = date('d-m-Y');
      $now = ($this->get_var('tanggal') != '')?date('d-m-Y',strtotime($this->get_var('tanggal'))):date('d-m-Y');
      $kondisi = $now_lama < $now;

      if ($stat!='-1') {
        if ($stat == '0') {
           $addsql = "AND (a.patient_status = '0' OR a.patient_status is null)";
        }elseif ($stat == '1') {
           $addsql = "AND a.patient_status = '1'";
        }elseif ($stat == '2') {
           $addsql = "AND a.patient_status = '2'";
        }elseif ($stat == '3') {
           $addsql = "AND a.patient_status = '3'";
        }elseif ($stat == '4') {
           $addsql = "AND a.patient_status = '4'";
      	}elseif ($stat =='-2'){
      	   $addsql = "AND (a.patient_status IN ('0','1','3','4') OR a.patient_status is null)";
      	}
      }

      if($id_jadwal != ''){
        $addsql2 = " AND a.dsid = ".$id_jadwal;
      }
	
	if($kondisi){
$sql = "	
	SELECT x.* FROM (
SELECT a.peid as sid, 'f' as is_appoinment, TO_CHAR(a.tgl_janji, 'HH24:MI') as jam
                    , format_rm(a.pid) as no_rm, get_name(a.pid) as nama
                    , (CASE WHEN b.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                    , (CASE WHEN b.date_birth IS NOT NULL THEN date_part('year', age(b.date_birth)) || ' Years' ELSE '-' END) as umur
                    ,(case when a.asal_booking is null or a.asal_booking = '' then 'Onsite' else a.asal_booking end ) as src
                    , 0 as cnt
                    , 'Waiting' as status
                    , a.regpid, a.pid, '' as no_reg, a.no_urut as num
                    ,(SELECT COALESCE((SELECT w.pvsid FROM patient_vital_signs w WHERE w.regpid = a.regpid ORDER BY w.pvsid LIMIT 1),-1)) as data_sign
		    , a.is_waiting_list,d.plid,e.suara_plasma,a.dsid,e.is_spesialis,e.name_short as dept,a.urutan as urutan
		    ,a.no_urut as urutan_orig
				, c.start_hour, c.start_minute, c.end_hour, c.end_minute, c.is_vip, 'f' AS is_prioritas
				, a.tgl_janji AS reg_date
				, a.ifirm_id
              FROM perjanjian a
                  INNER JOIN person b ON b.pid = a.pid
                  LEFT JOIN doctor_schedule c ON c.dsid = a.dsid
              LEFT JOIN list_dokter_loket d ON c.dsid = d.dsid
              LEFT JOIN department e ON e.did = c.did
              WHERE date(a.tgl_janji) = date('$now') --AND a.is_discharged IS NOT TRUE
              $addsql2
) x 	
	";
	}else{
      $sql = "SELECT x.*, y.urutan, y.urutan_orig FROM ( ";

      $sql .= "SELECT 'f' AS is_appointment, a.regpid as sid, 'f' as is_appoinment, TO_CHAR(a.waktu_periksa, 'HH24:MI') as jam
                    , format_rm(a.pid) as no_rm, get_name(a.pid) as nama
                    , (CASE WHEN b.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                    , (CASE WHEN b.date_birth IS NOT NULL THEN date_part('year', age(b.date_birth)) || ' Years' ELSE '-' END) as umur
                    ,(case when a.asal_booking is null or a.asal_booking = '' then 'Onsite' else a.asal_booking end ) as src
                    , (SELECT COUNT(x.regpid) FROM regpatient x WHERE x.pid = a.pid AND x.current_dept_nr=a.current_dept_nr AND x.doctor_id = $doctor_id LIMIT 1) as cnt
                    , (CASE WHEN a.patient_status IS NULL THEN 'Waiting' 
                            WHEN a.patient_status = '1' THEN 'Engaged' 
                            WHEN a.patient_status = '2' AND a.is_discharged IS NOT TRUE THEN 'Completed'
                            WHEN a.patient_status = '3' AND a.is_discharged IS NOT TRUE THEN 'Hold'
                            WHEN a.patient_status = '4' AND a.is_discharged IS NOT TRUE THEN 'Hold By Doctor'
                            WHEN a.patient_status = '2' AND a.is_discharged IS TRUE THEN 'Discharged' END) as status
                    , a.regpid, a.pid, a.no_reg, a.no_urut as num
                    ,(SELECT COALESCE((SELECT w.pvsid FROM patient_vital_signs w WHERE w.regpid = a.regpid ORDER BY w.pvsid LIMIT 1),-1)) as data_sign
            , a.is_waiting_list,d.plid,e.suara_plasma,a.dsid,e.is_spesialis,e.name_short as dept
            , c.start_hour, c.start_minute, c.end_hour, c.end_minute, c.is_vip, COALESCE(a.is_prioritas, 'f') AS is_prioritas
            , a.reg_date
            , f.ifirm_name||(CASE WHEN a.ifirm_id IS NOT NULL 
					THEN '<br>'||COALESCE((SELECT string_agg('- '||fb.ifirm_name, '<br>') 
							FROM regpatient_insurance fa, insurance_firm fb WHERE fa.regpid = a.regpid AND fa.ifirm_id = fb.ifirm_id), '')
					ELSE ''
				END) AS guarantor
				, a.single_antrian, (CASE WHEN a.peid IS NOT NULL THEN g.is_rujuk 
                              WHEN a.peid is null AND a.referrer_internal_dr IS NOT NULL THEN a.is_rujuk END) as is_rujuk,
                (CASE WHEN h.pid = 0 THEN '' ELSE h.name_real END) as nama_perujuk
              FROM regpatient a
                  INNER JOIN person b ON b.pid = a.pid
                  LEFT JOIN doctor_schedule c ON c.dsid = a.dsid
              LEFT JOIN list_dokter_loket d ON c.dsid = d.dsid
              LEFT JOIN department e ON e.did = c.did
              LEFT JOIN insurance_firm f ON f.ifirm_id = a.ifirm_id
              LEFT JOIN perjanjian_for_backup g ON g.peid = a.peid
              LEFT JOIN person h ON h.pid = (CASE WHEN a.peid IS NOT NULL and g.is_rujuk is true THEN g.create_id WHEN a.peid is null AND a.referrer_internal_dr IS NOT NULL THEN a.referrer_internal_dr END)
              WHERE date(a.reg_date) = date('{$now}') AND a.doctor_id = $doctor_id AND a.is_inpatient IS NOT TRUE --AND a.is_discharged IS NOT TRUE
              $addsql
              $addsql2
              GROUP BY a.regpid, h.pid, b.sex, b.date_birth,d.plid,e.suara_plasma,a.dsid,e.is_spesialis,e.name_short
							, c.start_hour, c.start_minute, c.end_hour, c.end_minute, c.is_vip, f.ifirm_name, g.is_rujuk, h.name_real";

      $sql .= " UNION ALL ";

      $sql .= "SELECT 't' AS is_appointment, a.peid as sid, 't' as is_appoinment, TO_CHAR(a.tgl_janji, 'HH24:MI') as jam
                    , format_rm(a.pid) as no_rm, a.nama
                    , (CASE WHEN b.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                    , (CASE WHEN b.date_birth IS NOT NULL THEN date_part('year', age(b.date_birth)) || ' Years' ELSE '-' END) as umur
                    ,'Perjanjian - ' || a.asal_booking as src
                    , (SELECT COUNT(x.regpid) FROM regpatient x WHERE x.pid = a.pid AND x.current_dept_nr=a.did AND x.doctor_id = $doctor_id LIMIT 1) as cnt
                    , 'Waiting' as status
                    , NULL as regpid, a.pid, null as no_reg, a.no_urut as num
                    ,-1 as data_sign
		    , a.is_waiting_list,0 as plid,null as suara_plasma,a.dsid,'f' as is_spesialis,d.name_short as dept
				, c.start_hour, c.start_minute, c.end_hour, c.end_minute, c.is_vip, 'f' AS is_prioritas
				, a.tgl_janji AS reg_date
				, f.ifirm_name AS guarantor
				, NULL AS single_antrian, a.is_rujuk, h.name_real as nama_perujuk
              FROM perjanjian a
							LEFT JOIN person b ON b.pid = a.pid
							LEFT JOIN doctor_schedule c on c.dsid = a.dsid
							LEFT JOIN department d on d.did = c.did
              LEFT JOIN insurance_firm f ON f.ifirm_id = a.ifirm_id
              LEFT JOIN person h ON a.create_id = h.pid
              WHERE date(a.tgl_janji) = date('{$now}') AND a.doctor_id = $doctor_id AND COALESCE(a.tipe_janji,0) = 0
              $addsql2
              GROUP BY a.peid, b.sex, b.date_birth,a.dsid,d.name_short
							, c.start_hour, c.start_minute, c.end_hour, c.end_minute, c.is_vip, f.ifirm_name, a.is_rujuk, h.name_real";

      $sql .= " ) x 
                  INNER JOIN regpatient_sequence y ON (CASE WHEN x.is_appoinment='f' THEN y.regpid ELSE y.peid END) = x.sid AND y.doc_id = $doctor_id AND date(y.reg_date) = date('{$now}')
                ORDER BY x.is_appointment ASC, x.reg_date";
	}
      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql);

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {

        if ( $rs->fields['cnt'] == 0 )
          $newStat = 'New';
        else
          $newStat = 'Follow Up';

	$is_waiting_list = '';
        // if($rs->fields['is_waiting_list']=='t') $is_waiting_list = '<span style="color: #f00; float: right;">[Waiting List]</span>';

        # set data sesuai dengan urutan di HTML nya
        $data[] = array(
          $rs->fields['num'],
          $rs->fields['urutan_orig'],
          $rs->fields['single_antrian'],
          $no++,
	  // date('d-m-Y H:i', strtotime($rs->fields['reg_date'])),
	  ($rs->fields['is_appoinment'] == 't' ? '' : date('Y-m-d H:i', strtotime($rs->fields['reg_date']))),
          $rs->fields['no_rm'],
          $rs->fields['nama']. $is_waiting_list,
          $rs->fields['sex'] .', '. $rs->fields['umur'],
          ucwords($rs->fields['src']),
          $rs->fields['guarantor'],
          $rs->fields['dept'],
					$rs->fields['start_hour'].'|'.$rs->fields['start_minute'].'|'.$rs->fields['end_hour'].'|'.$rs->fields['end_minute'].'|'.$rs->fields['is_vip'],
          $rs->fields['status'],
          $rs->fields['regpid'] .'|'. $rs->fields['pid'] .'|'. $rs->fields['no_reg'].'|'.$rs->fields['data_sign'].'|'.$rs->fields['is_prioritas'],
          '',
          $rs->fields['plid'],
          $rs->fields['suara_plasma'],
          $rs->fields['dsid'],
          $rs->fields['is_spesialis'],
          $rs->fields['is_rujuk'],
          $rs->fields['nama_perujuk'],
        );

        $rs->moveNext();
      }
        
      die(json_encode($data));
    }

    function _odcData($base)
    {
//      if($this->S['userdata']->pid==1)$base->db->debug = true;
      $doctor_id = $this->S['userdata']->pid;
      $now = date('Y-m-d');
      //$now = $this->get_var('tanggal','now()');

      $sql = "SELECT format_rm(a.pid) as no_rm, get_name(a.pid) as nama
                    , (CASE WHEN b.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                    , (CASE WHEN b.date_birth IS NOT NULL THEN date_part('year', age(b.date_birth)) || ' Years' ELSE '-' END) as umur
                    , (CASE WHEN a.referrer_dr IN (NULL, 'Inisiatif Sendiri', 'Keinginan Sendiri') THEN 'Walk In' ELSE 'Referral' END) as src
                    , a.regpid, a.pid, a.history, a.no_reg
              FROM regpatient a
                  INNER JOIN person b ON b.pid = a.pid
              --WHERE date(a.reg_date) <= date('{$now}') AND a.doctor_id = $doctor_id 
              WHERE date(a.reg_date) = date('{$now}') AND a.doctor_id = $doctor_id 
                AND a.current_dept_nr = 26 AND a.is_discharged IS NOT TRUE
              GROUP BY a.regpid, b.sex, b.date_birth";

      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql);

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {
        # set data sesuai dengan urutan di HTML nya
        $data[] = array(
          $rs->fields['no_rm'],
          $rs->fields['nama'],
          $rs->fields['sex'] .', '. $rs->fields['umur'],
          $rs->fields['regpid'] .'|'. $rs->fields['pid'] .'|'. $rs->fields['no_reg'] . '|' . $rs->fields['history'],
        );

        $rs->moveNext();
      }

      die(json_encode($data));
    }

    // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
    function _sbarData($base)
    {
      $doctor_id = $this->S['userdata']->pid;

      $sql = "SELECT a.pid, format_rm(a.pid) as no_rm, get_name(a.pid) as nama
                    , a.regpid, a.no_reg, c.name_formal as departemen
                    , COALESCE(hb.bed_prefix, '-') as ruangan
                    , COUNT(s.sbarid) as jml_belum_verif
              FROM sbar s
              INNER JOIN regpatient a ON a.regpid = s.regpid
              INNER JOIN department c ON a.current_dept_nr = c.did
              LEFT JOIN hotel_bed hb ON hb.regpid = a.regpid AND hb.is_del IS NOT TRUE
              WHERE s.verifikator_id = $doctor_id AND s.tbak_konfirmasi IS NOT TRUE
                AND NOT EXISTS (SELECT 1 FROM sbar_log l WHERE l.sbarid = s.sbarid AND l.tipe = 'revisi')
              GROUP BY a.pid, a.regpid, a.no_reg, c.name_formal, hb.bed_prefix
              ORDER BY a.regpid";

      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql);

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {
        $data[] = array(
          $no++,
          $rs->fields['no_rm'],
          $rs->fields['no_reg'],
          $rs->fields['nama'],
          $rs->fields['departemen'],
          $rs->fields['ruangan'],
          $rs->fields['jml_belum_verif'],
          $rs->fields['regpid'], // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]: kolom tersembunyi, dipakai render link nama & popup
          $rs->fields['pid'],    // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
        );

        $rs->moveNext();
      }

      die(json_encode($data));
    }

    function sub_apiGetSbarBelumVerif($base)
    {
      $regpid    = $this->get_var('regpid', '', 'int');
      $doctor_id = $this->S['userdata']->pid;

      $sql = "SELECT sbarid, situation, background, assesment, recommendation
                    , to_char(create_time,'DD FMMonth YYYY HH24:MI:SS') as tgl_input
                    , get_name(create_id) as petugas
              FROM sbar
              WHERE regpid = $regpid AND verifikator_id = $doctor_id AND tbak_konfirmasi IS NOT TRUE
                AND NOT EXISTS (SELECT 1 FROM sbar_log l WHERE l.sbarid = sbar.sbarid AND l.tipe = 'revisi')
              ORDER BY create_time DESC";

      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql);

      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]: ambil semua Notasi (revisi) sekaligus, bukan query di dalam loop
      $logs_by_id = array();
      $rs_log = $base->db->Execute("SELECT l.sbarid, l.catatan, get_name(l.create_id) as petugas
                                       , to_char(l.create_time,'DD FMMonth YYYY HH24:MI:SS') as tgl
                                     FROM sbar_log l
                                     INNER JOIN sbar s ON s.sbarid = l.sbarid
                                     WHERE s.regpid = $regpid AND l.tipe = 'revisi'
                                     ORDER BY l.create_time ASC");
      while ( !$rs_log->EOF )
      {
        $logs_by_id[$rs_log->fields['sbarid']][] = array(
          'catatan' => $rs_log->fields['catatan'],
          'petugas' => $rs_log->fields['petugas'],
          'tgl'     => $rs_log->fields['tgl'],
        );
        $rs_log->moveNext();
      }

      $data = array();
      while ( !$rs->EOF )
      {
        $data[] = array(
          'sbarid'         => $rs->fields['sbarid'],
          'tgl_input'      => $rs->fields['tgl_input'],
          'petugas'        => $rs->fields['petugas'],
          'situation'      => nl2br($rs->fields['situation']),
          'background'     => nl2br($rs->fields['background']),
          'assesment'      => nl2br($rs->fields['assesment']),
          'recommendation' => nl2br($rs->fields['recommendation']),
          'sbar_log'       => isset($logs_by_id[$rs->fields['sbarid']]) ? $logs_by_id[$rs->fields['sbarid']] : array(),
        );
        $rs->moveNext();
      }

      die(json_encode(array('success'=>true, 'data'=>$data)));
    }
    // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END

    // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START
    /* hitung jumlah item Verifikasi (SOAP/SBAR/Dokumen) milik dokter, dipakai untuk dashboard, badge tab, dan notifikasi login */
    function _countVerifikasi($base, $doctor_id)
    {
      $regAktifFilter = "b.is_inpatient IS TRUE AND b.is_discharged IS NOT TRUE AND b.reg_date >= (NOW() - INTERVAL '1 month')";

      $sqlSoap = "SELECT COUNT(*)
                  FROM (
                      SELECT odid AS id, regpid FROM ops_diagnosa WHERE COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id
                      UNION ALL
                      SELECT odpid, regpid FROM ops_diagnosa_perawat WHERE COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id
                      UNION ALL
                      SELECT catperid, regpid FROM ops_catper WHERE COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id
                      UNION ALL
                      SELECT kdid, regpid FROM kunjungan_dokter WHERE COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id
                  ) s
                  INNER JOIN regpatient b ON b.regpid = s.regpid
                  WHERE $regAktifFilter";
      $countSoap = intval($base->dbGetOne($sqlSoap));

      $sqlSbar = "SELECT COUNT(*) FROM sbar s
                  WHERE s.verifikator_id = $doctor_id AND s.tbak_konfirmasi IS NOT TRUE
                    AND NOT EXISTS (SELECT 1 FROM sbar_log l WHERE l.sbarid = s.sbarid AND l.tipe = 'revisi')";
      $countSbar = intval($base->dbGetOne($sqlSbar));

      $sqlDokumen = "SELECT COUNT(*) FROM askep_data_list a
                    INNER JOIN regpatient b ON b.regpid = a.regpid
                    WHERE a.is_final IS TRUE AND a.butuh_verif IS TRUE AND COALESCE(a.is_verif,FALSE) IS NOT TRUE
                      AND b.doctor_id = $doctor_id AND $regAktifFilter";
      $countDokumen = intval($base->dbGetOne($sqlDokumen));

      return array(
        'total'   => $countSoap + $countSbar + $countDokumen,
        'soap'    => $countSoap,
        'sbar'    => $countSbar,
        'dokumen' => $countDokumen,
      );
    }

    function sub_apiGetVerifikasiDashboard($base)
    {
      $doctor_id = $this->S['userdata']->pid;
      $count = $this->_countVerifikasi($base, $doctor_id);
      die(json_encode(array('success'=>true, 'data'=>$count)));
    }

    /* list pasien untuk sub-tab SOAP: rawat inap, registrasi aktif, dalam 1 bulan terakhir */
    function _soapVerifData($base)
    {
      $doctor_id = $this->S['userdata']->pid;

      $sql = "SELECT a.pid, format_rm(a.pid) as no_rm, get_name(a.pid) as nama
                    , a.regpid, a.no_reg, c.name_formal as departemen
                    , COALESCE(hb.bed_prefix, '-') as ruangan
                    , COUNT(*) as jml_belum_verif
              FROM (
                  SELECT odid AS id, regpid FROM ops_diagnosa WHERE COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id
                  UNION ALL
                  SELECT odpid, regpid FROM ops_diagnosa_perawat WHERE COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id
                  UNION ALL
                  SELECT catperid, regpid FROM ops_catper WHERE COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id
                  UNION ALL
                  SELECT kdid, regpid FROM kunjungan_dokter WHERE COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id
              ) s
              INNER JOIN regpatient a ON a.regpid = s.regpid
              INNER JOIN department c ON a.current_dept_nr = c.did
              LEFT JOIN hotel_bed hb ON hb.regpid = a.regpid AND hb.is_del IS NOT TRUE
              WHERE a.is_inpatient IS TRUE AND a.is_discharged IS NOT TRUE
                AND a.reg_date >= (NOW() - INTERVAL '1 month')
              GROUP BY a.pid, a.regpid, a.no_reg, c.name_formal, hb.bed_prefix
              ORDER BY a.regpid";

      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql);

      $data = array();
      $no = 1;
      while ( !$rs->EOF )
      {
        $data[] = array(
          $no++,
          $rs->fields['no_rm'],
          $rs->fields['no_reg'],
          $rs->fields['nama'],
          $rs->fields['departemen'],
          $rs->fields['ruangan'],
          $rs->fields['jml_belum_verif'],
          $rs->fields['regpid'],
          $rs->fields['pid'],
        );
        $rs->moveNext();
      }

      die(json_encode($data));
    }

    /* list pasien untuk sub-tab Dokumen: askep_data_list yang sudah Final dan belum diverifikasi DPJP */
    function _dokumenVerifData($base)
    {
      $doctor_id = $this->S['userdata']->pid;

      $sql = "SELECT a.pid, format_rm(a.pid) as no_rm, get_name(a.pid) as nama
                    , a.regpid, a.no_reg, c.name_formal as departemen
                    , COALESCE(hb.bed_prefix, '-') as ruangan
                    , COUNT(dl.adlid) as jml_belum_verif
              FROM regpatient a
              INNER JOIN askep_data_list dl ON dl.regpid = a.regpid
                AND dl.is_final IS TRUE AND dl.butuh_verif IS TRUE AND COALESCE(dl.is_verif,FALSE) IS NOT TRUE
              INNER JOIN department c ON a.current_dept_nr = c.did
              LEFT JOIN hotel_bed hb ON hb.regpid = a.regpid AND hb.is_del IS NOT TRUE
              WHERE a.doctor_id = $doctor_id
                AND a.is_inpatient IS TRUE AND a.is_discharged IS NOT TRUE
                AND a.reg_date >= (NOW() - INTERVAL '1 month')
              GROUP BY a.pid, a.regpid, a.no_reg, c.name_formal, hb.bed_prefix
              ORDER BY a.regpid";

      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql);

      $data = array();
      $no = 1;
      while ( !$rs->EOF )
      {
        $data[] = array(
          $no++,
          $rs->fields['no_rm'],
          $rs->fields['no_reg'],
          $rs->fields['nama'],
          $rs->fields['departemen'],
          $rs->fields['ruangan'],
          $rs->fields['jml_belum_verif'],
          $rs->fields['regpid'],
          $rs->fields['pid'],
        );
        $rs->moveNext();
      }

      die(json_encode($data));
    }

    /* popup "Verifikasi Dokumen": list tanggal + jumlah dokumen jurnal belum verifikasi, dipakai SOAP & Dokumen */
    function sub_apiGetVerifByTanggal($base)
    {
      $jenis     = $this->get_var('jenis', 'soap', 'string');
      $regpid    = $this->get_var('regpid', '', 'int');
      $doctor_id = $this->S['userdata']->pid;

      if ( !$regpid )
        die(json_encode(array('success'=>false, 'msg'=>'regpid kosong')));

      if ( $jenis == 'dokumen' )
      {
        $sql = "SELECT DATE(dl.tanggal) as tgl, COUNT(*) as jml
                FROM askep_data_list dl
                INNER JOIN regpatient b ON b.regpid = dl.regpid AND b.doctor_id = $doctor_id
                WHERE dl.regpid = $regpid AND dl.is_final IS TRUE AND dl.butuh_verif IS TRUE AND COALESCE(dl.is_verif,FALSE) IS NOT TRUE
                GROUP BY DATE(dl.tanggal)
                ORDER BY DATE(dl.tanggal) ASC";
      }
      else
      {
        $jenis = 'soap';
        $sql = "SELECT tgl, COUNT(*) as jml
                FROM (
                    SELECT DATE(diag_date) as tgl FROM ops_diagnosa WHERE regpid = $regpid AND COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id
                    UNION ALL
                    SELECT DATE(diag_date) FROM ops_diagnosa_perawat WHERE regpid = $regpid AND COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id
                    UNION ALL
                    SELECT tanggal FROM ops_catper WHERE regpid = $regpid AND COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id
                    UNION ALL
                    SELECT DATE(tgl_kunjungan) FROM kunjungan_dokter WHERE regpid = $regpid AND COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id
                ) x
                GROUP BY tgl
                ORDER BY tgl ASC";
      }

      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql);

      $data = array();
      while ( !$rs->EOF )
      {
        $data[] = array(
          'tanggal'       => date('Y-m-d', strtotime($rs->fields['tgl'])),
          'tanggal_label' => date('d M Y', strtotime($rs->fields['tgl'])),
          'jumlah'        => $rs->fields['jml'],
        );
        $rs->moveNext();
      }

      die(json_encode(array('success'=>true, 'regpid'=>$regpid, 'jenis'=>$jenis, 'data'=>$data)));
    }

    /* posting/verifikasi bulk per tanggal untuk SOAP (4 tabel sumber), simpan catatan verifikasi ke log */
    function sub_apiPostingVerifSOAP($base)
    {
      $regpid    = $this->get_var('regpid', '', 'int');
      $tanggal   = $this->get_var('tanggal', '', 'string');
      $catatan   = trim($this->get_var('catatan', '', 'string'));
      $doctor_id = $this->S['userdata']->pid;

      if ( !$regpid || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) )
        die(json_encode(array('success'=>false, 'msg'=>'Parameter tidak valid')));

      if ( $catatan == '' )
        $catatan = 'Asuhan yang dilakukan sudah sesuai';

      $catatanEsc = addslashes($catatan);

      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();

      $ok = true;

      /* log dulu selagi masih belum verified, baru update -> supaya hanya baris yg memang ikut batch ini yg tercatat */
      $ok = $ok && $base->dbQuery("INSERT INTO verifikasi_soap_log(source_table, source_id, regpid, catatan, create_id, create_time)
                                    SELECT 'ops_diagnosa', odid, regpid, '$catatanEsc', $doctor_id, NOW()
                                    FROM ops_diagnosa
                                    WHERE regpid = $regpid AND DATE(diag_date) = '$tanggal' AND COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id");
      $ok = $ok && $base->dbQuery("UPDATE ops_diagnosa SET is_verif = 't', verif_time = NOW()
                                    WHERE regpid = $regpid AND DATE(diag_date) = '$tanggal' AND COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id");

      $ok = $ok && $base->dbQuery("INSERT INTO verifikasi_soap_log(source_table, source_id, regpid, catatan, create_id, create_time)
                                    SELECT 'ops_diagnosa_perawat', odpid, regpid, '$catatanEsc', $doctor_id, NOW()
                                    FROM ops_diagnosa_perawat
                                    WHERE regpid = $regpid AND DATE(diag_date) = '$tanggal' AND COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id");
      $ok = $ok && $base->dbQuery("UPDATE ops_diagnosa_perawat SET is_verif = 't', verif_time = NOW()
                                    WHERE regpid = $regpid AND DATE(diag_date) = '$tanggal' AND COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id");

      $ok = $ok && $base->dbQuery("INSERT INTO verifikasi_soap_log(source_table, source_id, regpid, catatan, create_id, create_time)
                                    SELECT 'ops_catper', catperid, regpid, '$catatanEsc', $doctor_id, NOW()
                                    FROM ops_catper
                                    WHERE regpid = $regpid AND tanggal = '$tanggal' AND COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id");
      $ok = $ok && $base->dbQuery("UPDATE ops_catper SET is_verif = 't', verif_time = NOW()
                                    WHERE regpid = $regpid AND tanggal = '$tanggal' AND COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id");

      $ok = $ok && $base->dbQuery("INSERT INTO verifikasi_soap_log(source_table, source_id, regpid, catatan, create_id, create_time)
                                    SELECT 'kunjungan_dokter', kdid, regpid, '$catatanEsc', $doctor_id, NOW()
                                    FROM kunjungan_dokter
                                    WHERE regpid = $regpid AND DATE(tgl_kunjungan) = '$tanggal' AND COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id");
      $ok = $ok && $base->dbQuery("UPDATE kunjungan_dokter SET is_verif = 't', verif_time = NOW()
                                    WHERE regpid = $regpid AND DATE(tgl_kunjungan) = '$tanggal' AND COALESCE(is_verif,FALSE) IS NOT TRUE AND verif_by = $doctor_id");

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        $base->kcfg['soft_error'] = false;
        die(json_encode(array('success'=>false, 'msg'=>'Verifikasi SOAP gagal disimpan')));
      }

      $base->db->commitTrans();
      $base->kcfg['soft_error'] = false;
      die(json_encode(array('success'=>true, 'msg'=>'Verifikasi SOAP berhasil disimpan')));
    }

    /* posting/verifikasi bulk per tanggal untuk Dokumen (askep_data_list) - langsung, tanpa catatan */
    function sub_apiPostingVerifDokumen($base)
    {
      $regpid    = $this->get_var('regpid', '', 'int');
      $tanggal   = $this->get_var('tanggal', '', 'string');
      $doctor_id = $this->S['userdata']->pid;

      if ( !$regpid || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) )
        die(json_encode(array('success'=>false, 'msg'=>'Parameter tidak valid')));

      $is_dpjp = $base->dbGetOne("SELECT TRUE FROM regpatient WHERE regpid = $regpid AND doctor_id = $doctor_id");
      if ( $is_dpjp != 't' )
        die(json_encode(array('success'=>false, 'msg'=>'Hanya DPJP yang bisa melakukan Verifikasi Dokumen ini')));

      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();

      $ok = $base->dbQuery("UPDATE askep_data_list SET is_verif = 't', verif_time = NOW()
                             WHERE regpid = $regpid AND DATE(tanggal) = '$tanggal'
                               AND is_final IS TRUE AND butuh_verif IS TRUE AND COALESCE(is_verif,FALSE) IS NOT TRUE");

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        $base->kcfg['soft_error'] = false;
        die(json_encode(array('success'=>false, 'msg'=>'Verifikasi Dokumen gagal disimpan')));
      }

      $base->db->commitTrans();
      $base->kcfg['soft_error'] = false;
      die(json_encode(array('success'=>true, 'msg'=>'Verifikasi Dokumen berhasil disimpan')));
    }
    // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END

    # myTask : tab appointment ok
    function _rencanaOperasiData($base)
    {
      // $base->db->debug = true;
      $doctor_id = $this->S['userdata']->pid;

      $sql = "SELECT format_rm(a.pid) as no_rm, get_name(a.pid) as nama
                    , (CASE WHEN b.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                    , (CASE WHEN b.date_birth IS NOT NULL THEN date_part('year', age(b.date_birth)) || ' Years' ELSE '-' END) as umur
                    , a.pid, a.diagnosa, TO_CHAR(a.tgl_operasi, 'DD Mon YYYY') as tgl, c.utname as tipe_ok, a.poid
              FROM perjanjian_operasi a
                  INNER JOIN person b ON b.pid = a.pid
                  LEFT JOIN use_type c ON c.utid = a.use_type
              WHERE (a.dr_operator = $doctor_id OR a.dr_anas = $doctor_id) AND a.regpid ISNULL";

      $sql = "SELECT a.*, array_to_string(array_agg(c.tdkname),',') as tdk
              FROM ($sql) a 
                LEFT JOIN perjanjian_or_order_rencana_tdk b ON b.poid = a.poid
                INNER JOIN or_tindakan c ON c.otdkid = b.otdkid
              GROUP BY a.no_rm, a.nama, a.sex, a.umur, a.pid, a.diagnosa, a.tgl, a.tipe_ok, a.poid";

      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql);

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {
        # set data sesuai dengan urutan di HTML nya
        $data[] = array(
          $rs->fields['no_rm'],
          $rs->fields['nama'],
          $rs->fields['sex'] .', '. $rs->fields['umur'],
          $rs->fields['tgl'],
          $rs->fields['tipe_ok'],
          $rs->fields['tdk'],
          $rs->fields['diagnosa']
        );

        $rs->moveNext();
      }
        
      die(json_encode($data));
    }

    # myTask : tab MCU
    function _mcuData($base)
    {
      // $base->db->debug = true;
      $doctor_id = $this->S['userdata']->pid;

      $sql = "SELECT format_rm(y.pid) as no_rm, y.no_reg, (CASE WHEN y.pid = 0 THEN y.nama_bebas ELSE get_name(y.pid) END) as nama
                    , (CASE WHEN z.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                    , (CASE WHEN z.date_birth IS NOT NULL THEN date_part('year', age(z.date_birth)) || ' Years' ELSE '-' END) as umur
                    , y.pid, y.regpid, d.module_name, a.mpaid, c.mpdid, c.mmid, d.mstid, e.is_old, a.mcudid, 'dokter' as source
                    , (CASE WHEN a.is_finished = 't' THEN 'Selesai' ELSE 'Belum Selesai' END) as finish_flag
              FROM mcu_dokter a
                JOIN regpatient y ON y.regpid = a.regpid AND y.is_discharged IS NOT TRUE AND y.current_dept_nr = 27
                JOIN person z ON z.pid = y.pid
                JOIN mcu_paket_d c ON c.mpdid = a.mpdid
                JOIN mcu_module d ON d.mmid = c.mmid
                LEFT JOIN mcu_setup_template e ON e.mstid = d.mstid
              WHERE a.doctor_id = $doctor_id AND a.is_cancel IS NOT TRUE

              UNION ALL

              SELECT DISTINCT ON (b.regpid) format_rm(y.pid) as no_rm, y.no_reg, (CASE WHEN y.pid = 0 THEN y.nama_bebas ELSE get_name(y.pid) END) as nama
                    , (CASE WHEN z.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                    , (CASE WHEN z.date_birth IS NOT NULL THEN date_part('year', age(z.date_birth)) || ' Years' ELSE '-' END) as umur
                    , y.pid, y.regpid, d.module_name, a.mpaid, c.mpdid, c.mmid, d.mstid, e.is_old, b.mcudid, 'koor' as source
                    , (CASE WHEN b.is_finished = 't' THEN 'Selesai' ELSE 'Belum Selesai' END) as finish_flag
              FROM mcu_pasien a
                LEFT JOIN mcu_dokter b ON b.mpaid = a.mpaid
                JOIN regpatient y ON y.regpid = a.regpid AND y.is_discharged IS NOT TRUE AND y.current_dept_nr = 27
                JOIN person z ON z.pid = y.pid
                JOIN mcu_paket_d c ON c.mpid = a.mpid
                JOIN mcu_module d ON d.mmid = c.mmid
                LEFT JOIN mcu_setup_template e ON e.mstid = d.mstid
              WHERE a.doc_id = $doctor_id
              GROUP BY y.pid,z.sex,z.date_birth,y.regpid, d.module_name, a.mpaid, c.mpdid, c.mmid, d.mstid, e.is_old, b.mcudid";

      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql);

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {
        # set data sesuai dengan urutan di HTML nya
        $data[] = array(
          $rs->fields['no_rm'],
          $rs->fields['nama'],
          $rs->fields['sex'] .', '. $rs->fields['umur'],
          $rs->fields['module_name'],
          $rs->fields['pid'],
          $rs->fields['regpid'],
          $rs->fields['mpaid'],
          $rs->fields['mpdid'],
          $rs->fields['mmid'],
          $rs->fields['mstid'],
          $rs->fields['is_old'],
          $rs->fields['mcudid'],
          $rs->fields['source'],
	  $rs->fields['finish_flag'],
	  $rs->fields['no_reg']
        );

        $rs->moveNext();
      }
        
      die(json_encode($data));
    }

    function _oncallData($base)
    {
      //$base->db->debug = true;
      $doctor_id = $this->S['userdata']->pid;
      $now = date('Y-m-d');
      //$now = $this->get_var('tanggal','now()');

      $sql = "SELECT x.*, 0 as urutan_new, 0 as urutan_orig FROM ( ";

      $sql .= "SELECT a.regpid as sid, 'f' as is_appoinment, TO_CHAR(a.waktu_periksa, 'HH24:MI') as jam
                    , format_rm(a.pid) as no_rm, get_name(a.pid) as nama
                    , (CASE WHEN b.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                    , (CASE WHEN b.date_birth IS NOT NULL THEN date_part('year', age(b.date_birth)) || ' Years' ELSE '-' END) as umur
                    , (CASE WHEN a.referrer_dr IN (NULL, 'Inisiatif Sendiri', 'Keinginan Sendiri') THEN 'Walk In' ELSE 'Referral' END) as src
                    , (SELECT COUNT(x.regpid) FROM regpatient x WHERE x.pid = a.pid AND x.current_dept_nr=a.current_dept_nr AND x.doctor_id = $doctor_id LIMIT 1) as cnt
                    , (CASE WHEN a.patient_status IS NULL THEN 'Waiting' 
                            WHEN a.patient_status = '1' THEN 'Engaged' 
                            WHEN a.patient_status = '2' AND a.is_discharged IS NOT TRUE THEN 'Completed'
                            WHEN a.patient_status = '3' AND a.is_discharged IS NOT TRUE THEN 'Hold'
                            WHEN a.patient_status = '2' AND a.is_discharged IS TRUE THEN 'Discharged' END) as status
                    , a.regpid, a.pid, a.no_reg, 0 as num
                    ,(SELECT COALESCE((SELECT w.pvsid FROM patient_vital_signs w WHERE w.regpid = a.regpid ORDER BY w.pvsid LIMIT 1),-1)) as data_sign
              FROM regpatient a
                  INNER JOIN person b ON b.pid = a.pid
              WHERE date(a.reg_date) = date('{$now}') AND a.doctor_id = $doctor_id AND a.is_inpatient IS NOT TRUE AND a.current_dept_nr <> 115
              AND (a.urutan = 1 AND a.dsid is null)
              GROUP BY a.regpid, b.sex, b.date_birth";

      $sql .= " ) x 
                ORDER BY x.regpid";

      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql);

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {

        if ( $rs->fields['cnt'] == 0 )
          $newStat = 'New';
        else
          $newStat = 'Follow Up';

        # set data sesuai dengan urutan di HTML nya
        $data[] = array(
          $rs->fields['no_rm'],
          $rs->fields['nama'],
          $rs->fields['sex'] .', '. $rs->fields['umur'],
          $newStat,
          $rs->fields['status'],
          $rs->fields['regpid'] .'|'. $rs->fields['pid'] .'|'. $rs->fields['no_reg'].'|'.$rs->fields['data_sign'],
          ''
        );

        $rs->moveNext();
      }
        
      die(json_encode($data));
    }

    function _inpatientData($base,$id_kelas='',$id_ruang='')
    {
     // $base->db->debug=true;
      $doctor_id = $this->S['userdata']->pid;
			if ($this->S['userdata']->pid == 1) $doctor_id = -13;

      $addsql = " AND b.doctor_id = $doctor_id ";

      if($this->get_var('type')=='inp_all')
      {
        $addsql = "";
      }

      if($id_kelas!='' && $id_kelas != '-1'){
        $addsql .= " and x.hcid = ".$id_kelas;
      }

      if($id_ruang!='' && $id_ruang != '-1'){
        $addsql .= " and x.hrid = ".$id_ruang;
      }
     
      $tanggal = $this->get_var('tanggal','now()');

      $sql = "SELECT *
              FROM (
                    (SELECT 
                        TO_CHAR(b.reg_date, 'DD Mon YYYY HH24:MI') as reg_date, format_rm(a.pid) as no_rm
                        , a.name_real as nama, (CASE WHEN a.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                        , (CASE WHEN a.date_birth IS NOT NULL THEN date_part('year', age(a.date_birth)) || ' Years' ELSE '-' END) as umur
                        , COALESCE(d.ifirm_name,'') as insurance, b.regpid, b.no_reg
                        , x.room_prefix || ' / ' || x.bed_prefix as ward
                        , b.doctor_id
                        , ARRAY_TO_STRING(ARRAY(SELECT TO_CHAR(x.konsul_date, 'DD Mon YYYY') || '::' || y.name_real
                                                FROM konsul_dokter x 
                                                    INNER JOIN person y ON x.doctor_id=y.pid 
                                                WHERE x.regpid=b.regpid AND x.doctor_id = b.doctor_id AND x.finish_by IS NULL),'|') as konsul
												, (SELECT SUM(x.verif) as jml_verif FROM (
                            SELECT COUNT(v.regpid) as verif 
                            FROM ops_catper v
                            WHERE v.regpid = b.regpid AND v.verif_by = ".$this->S['userdata']->pid."  AND (v.is_verif ISNULL OR v.is_verif = 'f')
                            UNION ALL     
                            SELECT COUNT(w.regpid) as verif 
                            FROM kunjungan_dokter w
                            WHERE w.regpid = b.regpid AND w.verif_by = ".$this->S['userdata']->pid." AND (w.is_verif ISNULL OR w.is_verif = 'f')
                           ) x
                         ) as belum_verif
                    FROM person a, department c, regpatient b
                      LEFT JOIN vregpatient x ON x.regpid = b.regpid
                      LEFT JOIN insurance_firm d on (d.ifirm_id = b.ifirm_id), hotel_bed hb, hotel_room hr, hotel_class hc
                    WHERE b.current_bed_nr = hb.hbid AND hb.hrid = hr.hrid AND hr.hcid = hc.hcid AND a.pid = b.pid
                      AND b.current_dept_nr = c.did AND b.current_dept_nr = '5' AND b.is_discharged = 'f'
                      AND is_perjanjian = 'f' $addsql
                      AND DATE(b.reg_date) <= date('NOW()')
                      --AND DATE(b.reg_date) = date('$tanggal')
		      --AND DATE(b.reg_date) = date('20-05-2022')
                    ORDER BY b.reg_date)
                  ) aa";
      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql);

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {

        if ( $rs->fields['cnt'] == 0 )
          $newStat = 'New';
        else
          $newStat = 'Follow Up';
        $arr = explode('|', $rs->fields['konsul']);
        $arr_konsul = $arr;
        $is_val = 'f';
        $vtxt    = '';   
        foreach ($arr_konsul as $key => $value) {
          if($value != '') $is_val    = 't';
          $arrs = explode('::', $value);

          $vtxt .= $arrs[0].' - '.$arrs[1] ;
          
        }

        $vtxt .= '';

        if($is_val == 'f') 
          $kons = '';
        else
          $kons = '<button class="btn btn-success input-xs" rel="tooltip" data-html="true" title="'.$vtxt.'" id="finish-konsul-from_dpjp" data-regpid="'.$rs->fields['regpid'].'" data-doctor_id="'.$rs->fields['doctor_id'].'">SELESAI KONSUL</button>';

				$count_soap_today = $base->dbgetone("SELECT COUNT(kdid) FROM kunjungan_dokter WHERE regpid = ".$rs->fields['regpid']." AND create_id = ".$this->S['userdata']->pid." AND DATE(tgl_kunjungan) = DATE('NOW()')");
				$ada_soap_today = '';
				
				//jumlah belum verifikasi soap oleh dpjp
				$jml_verif = '';
				if($rs->fields['belum_verif'] > 0 ){
					$jml_verif = '<br><span class="text-warning" style="font-weight: bold;">Belum Verifikasi : '.$rs->fields['belum_verif'].'</span>';				
				}

				if($count_soap_today > 0) $ada_soap_today = '<i class="fa fa-check"></i>';
        # set data sesuai dengan urutan di HTML nya
        $data[] = array(
          $no++,
          $rs->fields['reg_date'],
          // $rs->fields['no_rm'] . '|' . $rs->fields['regpid'] . '|' . $rs->fields['no_reg'] . '|' . $rs->fields['doctor_id'],
          $rs->fields['no_rm'],
          '<a href="index5.php#m/patient/patient_dashboard/?pid='.$rs->fields['no_rm'].'&regpid='.$rs->fields['regpid'].'&regnum='.$rs->fields['no_reg'].'" title="View Profile" rel="tooltip">'.$rs->fields['nama'].'</a>'.$jml_verif,
          //$rs->fields['nama'],
          $rs->fields['sex'] .', '. $rs->fields['umur'],
          $rs->fields['insurance'],
          $rs->fields['ward'],
          $ada_soap_today,
          //$rs->fields['konsul']
          $kons,
        );

        $rs->moveNext();
      }
        
      die(json_encode($data));
    }

    function _emergencyData($base)
    {
      $doctor_id = $this->S['userdata']->pid;
      $tanggal = $this->get_var('tanggal','now()');

      $sql = "SELECT *
              FROM (
                    (SELECT 
                        TO_CHAR(b.reg_date, 'DD Mon YYYY HH24:MI') as reg_date, format_rm(a.pid) as no_rm
                        , a.name_real as nama, (CASE WHEN a.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                        , (CASE WHEN a.date_birth IS NOT NULL THEN date_part('year', age(a.date_birth)) || ' Years' ELSE '-' END) as umur
                        , COALESCE(d.ifirm_name,'') as insurance, b.regpid, b.no_reg, b.reg_date as tglregis
                    FROM person a, regpatient b
                      LEFT JOIN insurance_firm d on (d.ifirm_id = b.ifirm_id)
                    WHERE a.pid = b.pid
                      AND b.current_dept_nr = '18' AND b.is_discharged = 'f'
                      AND b.doctor_id = $doctor_id
                      AND DATE(b.reg_date) = date('NOW()')
                      --AND DATE(b.reg_date) = date('$tanggal')
                    ORDER BY b.reg_date DESC)
                  ) aa
              ORDER BY tglregis DESC";

      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql);

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {
        # cek untuk keterangan triage
        $triage = $base->dbGetOne("SELECT COALESCE((a.data_json->>'jumlah')::numeric, -1) as triage
                                   FROM askep_data_list a 
                                    INNER JOIN askep_list b ON b.alid = a.alid AND b.listcode IN ('RM000007','RM000008','RM000009')
                                   WHERE a.is_final IS TRUE AND a.regpid = " . $rs->fields['regpid'] . "
                                   ORDER BY adlid DESC LIMIT 1");

        # hijau = 0 - 2, kuning = 3 - 4, orange = 5 - 6, merah = 7 >
        $color = '';
        if ( $triage != '' || !is_null($triage) ) {
          if ( $triage >= 0 && $triage <= 2 )      { $color = 'green'; }
          elseif ( $triage > 2 && $triage <= 4 )  { $color = 'yellow'; }
          elseif ( $triage > 4 && $triage <= 6 )  { $color = 'orange'; }
          elseif ( $triage >= 7 )                 { $color = 'red'; }
        }

        # set data sesuai dengan urutan di HTML nya
        $data[] = array(
          $no++,
          $rs->fields['reg_date'],
          $rs->fields['no_rm'] . '|' . $rs->fields['regpid'] . '|' . $rs->fields['no_reg'] . '|' . $color,
          $rs->fields['nama'],
          $rs->fields['sex'] .', '. $rs->fields['umur'],
          $rs->fields['insurance']
        );

        $rs->moveNext();
      }
        
      die(json_encode($data));
    }

    function _surgeryData($base)
    {
      // $base->db->debug = true;
			$doctor_id = $_SESSION['userdata']->pid;
      $tanggal = $this->get_var('tanggal','now()');
      $sql = "(";
      $sql .= "SELECT * FROM (
                (SELECT a.orvkid AS ooid, a.regpid, '' AS doctor
                  , TO_CHAR((a.tanggal_order || ' ' || a.jam_order)::TIMESTAMP, 'DD Mon YYYY HH24:MI') AS tgl_operasi, NULL AS diagnoses
                  , NULL as peid, (CASE WHEN (b.current_dept_nr=26) THEN TRUE ELSE FALSE END) AS is_odc
                  , a.create_time AS tgl_pesan, get_name(b.pid) AS nama,'f' AS is_perjanjian
                  , (SELECT f.name_real FROM person f WHERE f.pid=a.create_id) as petugas, a.create_time
                  , a.tgl_selesai, 0 as bed
                  , '' as doc_op, '[VK]' as tdk
                  , format_rm(b.pid) as no_rm
                  , (CASE WHEN o.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                  , (CASE WHEN o.date_birth IS NOT NULL THEN date_part('year', age(o.date_birth)) || ' Years' ELSE '-' END) as umur
									, o.pid
									, b.no_reg
                FROM ob_order_vk a,regpatient b
                  LEFT JOIN person o ON o.pid = b.pid
                WHERE a.regpid=b.regpid AND b.is_inpatient = 't' AND a.tgl_selesai ISNULL)
                
                UNION ALL

                (SELECT x.povid AS ooid, y.regpid AS regpid, get_name(x.doctor_id) as doctor
                  , TO_CHAR(x.tgl_operasi, 'DD Mon YYYY HH24:MI'), x.log_operasi as diagnoses
                  , x.peid, (CASE WHEN (y.tipe_janji=2) THEN TRUE ELSE FALSE END) AS is_odc
                  , x.tgl_pesan, get_name(y.pid) AS nama, 't' AS is_perjanjian
                  , (SELECT f.name_real FROM person f WHERE f.pid=x.create_id) as petugas, x.create_time
                  , NULL AS tgl_selesai, 0 as bed
                  , '' as doc_op, '[VK]' as tdk
                  , format_rm(y.pid) as no_rm
                  , (CASE WHEN o.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                  , (CASE WHEN o.date_birth IS NOT NULL THEN date_part('year', age(o.date_birth)) || ' Years' ELSE '-' END) as umur
									, o.pid
									, '' as no_reg
                FROM perjanjian_ok_vk x,perjanjian y
                  LEFT JOIN person o ON o.pid = y.pid
                WHERE x.peid=y.peid AND tipe_operasi=2 AND x.is_valid='f')
              ) AS TBL 
              WHERE date(tgl_operasi) = date(now())
              ORDER BY tgl_operasi)

              UNION ALL

              (SELECT * FROM (
              (
                SELECT a.orrid as ooid, a.regpid, get_name(a.doctor_id) as doctor
                  , TO_CHAR(a.tgl_operasi, 'DD Mon YYYY HH:MI') AS tgl_operasi, a.log_operasi as diagnoses
                  , NULL AS peid, a.is_odc
                  , a.tgl_pesan, get_name(b.pid) as nama, 'f' AS is_perjanjian
                  , (SELECT f.name_real FROM person f WHERE f.pid=a.create_id) as petugas, a.create_time
                  , a.tgl_selesai, b.current_bed_nr as bed
                  , get_name(a.doc_op) as doc_op
									--, '[OK] ' || program_ok as tdk
									, (CASE WHEN a.orrid = 12 THEN '[ESWL - Verified]' ELSE '[OK] ' || program_ok END ) as tdk
                  , format_rm(b.pid) as no_rm
                  , (CASE WHEN o.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                  , (CASE WHEN o.date_birth IS NOT NULL THEN date_part('year', age(o.date_birth)) || ' Years' ELSE '-' END) as umur
									, o.pid
									, b.no_reg
                FROM or_order a, regpatient b
                  LEFT JOIN person o ON o.pid = b.pid
                WHERE a.regpid=b.regpid AND a.status_approve = 1 AND b.current_dept_nr <> 115  $add_sql
                AND a.tgl_selesai is null
              )
              UNION ALL
              (
                SELECT x.orrid as ooid, y.regpid, get_name(x.doctor_id) as doctor
                  , TO_CHAR(x.tgl_operasi, 'DD Mon YYYY HH24:MI'), x.log_operasi as diagnoses
                  , x.peid, (CASE WHEN (y.tipe_janji=2) THEN TRUE ELSE FALSE END) AS is_odc
                  , x.tgl_pesan, get_name(y.pid) AS nama, 't' AS is_perjanjian
                  , (SELECT f.name_real FROM person f WHERE f.pid=x.create_id) as petugas, x.create_time
                  , NULL AS tgl_selesai, y.hbid as bed
                  , get_name(x.doctor_id) as doc_op, '[OK]' as tdk
                  , format_rm(y.pid) as no_rm
                  , (CASE WHEN o.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                  , (CASE WHEN o.date_birth IS NOT NULL THEN date_part('year', age(o.date_birth)) || ' Years' ELSE '-' END) as umur
									, o.pid
									, '' as no_reg
                FROM perjanjian_ok_vk x,perjanjian y
                  LEFT JOIN person o ON o.pid = y.pid
                WHERE x.peid=y.peid AND tipe_operasi=1 AND x.is_valid='f'
              )

              UNION ALL

              (
                SELECT x.orrid as ooid, x.regpid, get_name(x.dr_operator) as doctor
                  , TO_CHAR(x.wkt_mulai, 'DD Mon YYYY HH24:MI') AS tgl_operasi, x.diagnosa as diagnoses
                  , NULL as peid, NULL as is_odc
                  , x.wkt_mulai as tgl_pesan, get_name(x.pid) as nama, 't' AS is_perjanjian
                  , (SELECT f.name_real FROM person f WHERE f.pid=x.create_id) as petugas, x.create_time
                  , x.wkt_selesai as tgl_selesai, 0 as bed
                  , get_name(x.dr_operator) AS doc_op, '[OK] ' || z.tdkname AS tdk
                  , format_rm(x.pid) as no_rm
                  , (CASE WHEN o.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                  , (CASE WHEN o.date_birth IS NOT NULL THEN date_part('year', age(o.date_birth)) || ' Years' ELSE '-' END) as umur
									, o.pid
									, '' as no_reg
                FROM  perjanjian_operasi x
                  LEFT JOIN or_room y ON (x.orrid=y.orrid)
                  LEFT JOIN or_tindakan z ON (x.otdkid = z.otdkid)
                  LEFT JOIN person o ON o.pid = x.pid
                WHERE x.regpid IS NOT NULL AND (SELECT z.regpid from or_order z where z.regpid = x.regpid) IS NULL
              )
            ) AS TBL
            WHERE date(tgl_operasi) = date(now())
									AND ( doctor = get_name($doctor_id) OR doc_op = get_name($doctor_id))
            --WHERE date(tgl_operasi) = date('$tanggal')
            ORDER BY tgl_operasi)

						UNION ALL

            (
                SELECT NULL as ooid, es.regpid, get_name(es.doctor_id) as doctor
                  , TO_CHAR(es.reg_date, 'DD Mon YYYY HH24:MI') AS tgl_operasi, es.referrer_notes as diagnoses
                  , NULL as peid, NULL as is_odc
                  , NULL as tgl_pesan, get_name(es.pid) as nama, 'f' AS is_perjanjian
                  , (SELECT f.name_real FROM person f WHERE f.pid=es.create_id) as petugas, es.create_time
                  , es.discharge_date as tgl_selesai, 0 as bed
                  , get_name(oos.doc_op) AS doc_op, (CASE WHEN oos.status_approve = 1 THEN '[ESWL - Verified]' ELSE '[ESWL]' END) AS tdk
                  , format_rm(es.pid) as no_rm
                  , (CASE WHEN os.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                  , (CASE WHEN os.date_birth IS NOT NULL THEN date_part('year', age(os.date_birth)) || ' Years' ELSE '-' END) as umur
									, es.pid
									, es.no_reg
                FROM  regpatient es
                  LEFT JOIN person os ON os.pid = es.pid
                  LEFT JOIN or_order oos ON es.regpid = oos.regpid  AND oos.orrid = 12 --Room ESWL
                WHERE (es.current_dept_nr = 115 OR (es.current_dept_nr <> 115 AND oos.orrid = 12)) -- ESWL
                AND es.is_discharged IS NOT TRUE
								AND (  get_name(es.doctor_id) = get_name($doctor_id) OR get_name(oos.doc_op) = get_name($doctor_id))
								
              )";

      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql);

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {
        $ward = '-';

        if ( $rs->fields['bed'] )
        {
          $sql_ward = "SELECT CONCAT(a.class_name ,' - ', b.room_location ,' - ', c.bed_nr) as ward
                  FROM hotel_room b 
                    LEFT JOIN hotel_class a ON (a.hcid = b.hcid) 
                    LEFT JOIN hotel_bed c ON (b.hrid = c.hrid) 
                  WHERE c.hbid = " . $rs->fields['bed'];
          $rs_ward = $base->db->Execute($sql_ward);
          if ( !$rs_ward->EOF )
            $ward = $rs_ward->fields['ward'];
        }

        # set data sesuai dengan urutan di HTML nya
        $data[] = array(
          $no++,
          $rs->fields['tgl_operasi'],
          $rs->fields['no_rm'],
          $rs->fields['nama'],
          $rs->fields['sex'] .', '. $rs->fields['umur'],
          $rs->fields['doctor'],
          $rs->fields['doc_op'],
          $rs->fields['diagnoses'],
          $rs->fields['tdk'],
          $ward,
          $rs->fields['petugas'],
          //'',
					$rs->fields['regpid'] .'|'. $rs->fields['pid'].'|'.$rs->fields['no_reg'],
        );

        $rs->moveNext();
      }
        
      die(json_encode($data));
    }

    function _referralData($base)
    {
      $doctor_id = $_SESSION['userdata']->pid;

      $stat = $this->get_var('stat',-2);

      if ($stat =='-1') {
        $addsql = " ";
      }else if ($stat == '-2'){
        $addsql = " AND COALESCE(a.finish_by,0) = 0";
      }else if($stat == '2'){
        $addsql = " AND a.finish_by IS NOT NULL";
      }else{
        $addsql = " AND COALESCE(a.finish_by,0) = 0";
      }

      $tanggal = $this->get_var('tanggal','now()');

      $sql = "SELECT *
              FROM (
                    SELECT format_rm(b.pid) as no_rm, TO_CHAR(b.reg_date, 'DD Mon YYYY HH24:MI') as reg_date
                      , c.name_real as nama, (CASE WHEN c.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                      , (CASE WHEN c.date_birth IS NOT NULL THEN date_part('year', age(c.date_birth)) || ' Years' ELSE '-' END) as umur
                      , get_name(b.doctor_id) as doctor
                      , e.ifirm_name as insurance, a.type_konsul,a.finish_by
                      , (CASE WHEN b.current_dept_nr = 18 THEN 'Emergency Room' ELSE d.room_prefix || ' / ' || d.bed_prefix END) as ward -- myTask : multi konsul dokter
                      , b.regpid || '|' || b.pid || '|'  || b.no_reg || '|' || a.kdid as regpid_pid
                      , (SELECT COUNT(x.kdid) FROM kunjungan_dokter x WHERE x.konsul_id = a.kdid AND x.pid = $doctor_id) as data_soap
                    FROM konsul_dokter a
                      INNER JOIN regpatient b ON b.regpid = a.regpid
                      INNER JOIN person c ON c.pid = b.pid
                      LEFT JOIN vhotel_allbed d ON d.hbid = b.current_bed_nr
                      LEFT JOIN insurance_firm e ON b.ifirm_id = e.ifirm_id
                    WHERE b.is_discharged IS NOT TRUE AND b.is_perjanjian IS NOT TRUE
                        AND a.doctor_id = $doctor_id  $addsql
                        AND DATE(b.reg_date) <= 'now()' AND (b.is_inpatient IS TRUE OR b.current_dept_nr = 18)
                    ORDER BY a.konsul_date
                  ) aa";


      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql);

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {

        if ($rs->fields['type_konsul'] == 'konsul_1x') $type_konsul = 'Konsul 1x';
				elseif ($rs->fields['type_konsul'] == 'konsul_igd') $type_konsul = 'Konsul IGD';
        elseif ($rs->fields['type_konsul'] == 'raber') $type_konsul = 'Rawat Bersama';
        elseif ($rs->fields['type_konsul'] == 'alih_rawat') $type_konsul = 'Alih Rawat';
        elseif ($rs->fields['type_konsul'] == 'dokter_pengganti') $type_konsul = 'Dokter Pengganti';

        $arr_type_konsul = array(
                'konsul_1x' => 1,
								'konsul_igd' => 1,
        );

        if ($rs->fields['data_soap'] == $arr_type_konsul[$rs->fields['type_konsul']] || $rs->fields['data_soap'] >= $arr_type_konsul[$rs->fields['type_konsul']])
        {
                $ada = 1;
        }else{
                $ada = 0;
        }


        # set data sesuai dengan urutan di HTML nya
        $data[] = array(
          $no++,
          $rs->fields['reg_date'],
          $rs->fields['no_rm'].' <span style="color: red;">[ '.$type_konsul.' ]</span>',
          $rs->fields['nama'],
          $rs->fields['sex'] .', '. $rs->fields['umur'],
          $rs->fields['doctor'],
          #$rs->fields['insurance'],
          $rs->fields['ward'],
          $rs->fields['regpid_pid'] .'|'.$ada.'|'.$rs->fields['finish_by'].'|'.$rs->fields['data_soap']
        );

        $rs->moveNext();
      }
        
      die(json_encode($data));
    }

    function sub_apiGetPatientReferralFromDPJP($base)
    {
      //$base->db->debug = 1;
      $regpid = $this->get_var('regpid');
      $doctor_id = $this->get_var('doctor_id');

      $sql = "SELECT a.kdid, c.name_real as docname, TO_CHAR(a.konsul_date, 'DD Mon YYYY') as konsul_date, a.konsul_note, b.regpid, b.pid
              FROM konsul_dokter a
                INNER JOIN regpatient b ON b.regpid = a.regpid
                INNER JOIN person c ON c.pid = a.doctor_id                      
              WHERE b.is_discharged IS NOT TRUE AND b.is_perjanjian IS NOT TRUE 
                  AND a.doctor_reg = $doctor_id AND a.finish_by IS NULL
                  AND DATE(b.reg_date) <= 'now()' AND (b.is_inpatient IS TRUE OR b.current_dept_nr = 18)
                  AND a.regpid = {$regpid}
              ORDER BY a.konsul_date";

      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql);

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {
        # set data sesuai dengan urutan di HTML nya
        $data['ConsultResult'][] = array(
          'no' => $no++, 
          'konsul_date' => $rs->fields['konsul_date'],
          'docname' => $rs->fields['docname'],
          'kdid' => $rs->fields['kdid'],
          'regpid' => $rs->fields['regpid'],
          'pid' => $rs->fields['pid'],
        );

        $rs->moveNext();
      }
        
      die(json_encode(array('success'=>true, 'data'=>$data)));
    }

    function sub_apiUpdateStatusPatient($base)
    {
      # untuk function api harus validasi token dulu
      # validate_token();

      # $base->db->debug = true;

      $status = $this->get_var('status','1');
      $regpid = $this->get_var('regpid');
			$pid_login = $this->S['userdata']->pid;

			$use_konsep_blocking_encounter = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'use_konsep_blocking_encounter'");
			if ($use_konsep_blocking_encounter == 't') {
				$cek_current = $base->dbGetOne("SELECT COALESCE(b.title||' ', '')||b.name_real
					FROM regpatient a, person b
					WHERE 1=1
						AND a.pid = b.pid
						AND a.doctor_id = {$pid_login}
						AND a.regpid <> {$regpid}
						AND date(a.reg_date) = date(now())
						AND patient_status = '1'");

				if ($cek_current != '') {
					die(json_encode(array(
						'success' => false,
						'message' => 'Silahkan selesaikan pasien a/n '.$cek_current.' sebelum masuk ke pasien lainnya!',
					)));
				}
			}

	$check = $base->dbQuery("SELECT regpid FROM regpatient WHERE regpid = $regpid AND doctor_id = $pid_login");
	if($check->EOF){
		die(json_encode(array(
			'success' => false,
			'message' => 'Anda tidak memiliki akses untuk melakukan aksi ini. Pastikan akun yang sedang login saat ini sudah sesuai.',
		)));
	}

      if ( isset($regpid) && isset($status) )
      {
        
        # PATIENT STATUS :
        $stat = array(
          '0' => 'Waiting',
          '1' => 'Engaged',
          '2' => 'Completed',
          '3' => 'Hold',
          '4' => 'Hold By Doctor',
        );

        $q = "SELECT status_log FROM regpatient WHERE regpid = $regpid";
        $r = $base->db->Execute($q);

        $newData = array(
          $stat[$status] => date('Y-m-d H:i')
        );

        $exsData = json_decode($r->fields['status_log'],true);

        if ( $exsData )
          $updData = json_encode(array_merge($exsData,$newData));
        else
          $updData = json_encode($newData);

        $sql = "UPDATE regpatient SET patient_status = '$status', status_log = '$updData', status_modify_time = now() WHERE regpid = $regpid";
        $res = $base->db->Execute($sql);

        //B: mobile_jknv2_new
        if( $res ){
          $rs_pasien = $base->dbQuery("SELECT * FROM regpatient WHERE regpid = ".$regpid);
          if($rs_pasien->fields['dsid'] != ''){
            LoadClass('modules.webservice_jknv2');
            $jkn = new webservice_jknv2($base);
            $petugas_id = $_SESSION['userdata']->pid;
            $custom_waktu = 4; // Info kang eko, khusus taskid 5 di padang, dibatas 4 detik aja saat aksi dari worklist dokter
            $data_req = array(); // DIkosongkan, pengambilan data di webservice_jknv2
						$use_konsep_blocking_encounter = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsep_blocking_encounter'");
            if($status == '1') {
              $kode_update = 4; // akhir waktu tunggu poli/mulai waktu layan poli

              // KomenAutoJKN (Jika taskid 5 pasien sblmnya ingin dibuat auto bareng taskid 4 pasien selanjutnya, bisa di uncomment)
              /*
              //B: Request user jika mulai pasien, maka pasien no urut sebelumnya dibuat mengirim taskid 5
              $rs_pasien_before = $base->dbGetOne("SELECT regpid FROM regpatient
              WHERE dsid = ".$rs_pasien->fields['dsid']."
              AND DATE(reg_date) = DATE('".$rs_pasien->fields['reg_date']."')
              AND no_urut < ".$rs_pasien->fields['no_urut']."
              ORDER BY no_urut DESC LIMIT 1");
              if($rs_pasien_before != ''){
                $ok = $jkn->sub_save_log_jkn_new($base, '', 5, $data_req, $petugas_id, $rs_pasien_before);
                if($ok){
                  if($jkn->sub_get_config_send_jkn($base,5)){ // Cek config pengiriman
                    $jkn->sub_send_log_jkn($base, '', 5, $rs_pasien_before, $custom_waktu);
                  }
                }
              }
              */
              //E: Request user jika mulai pasien, maka pasien no urut sebelumnya dibuat mengirim taskid 5
            }
            elseif($status == '2' && $use_konsep_blocking_encounter != 't') { // Dikomen karena taskid 5 dipindah ke simpan SOAP
              $kode_update = 5; // akhir waktu layan poli/mulai waktu tunggu farmasi
            }

            if($kode_update != ''){
              $ok = $jkn->sub_save_log_jkn_new($base, '', $kode_update, $data_req, $petugas_id, $regpid); // save lokal
              if($ok){
                if($jkn->sub_get_config_send_jkn($base,$kode_update)){ // Cek config pengiriman
                  //if($kode_update == 4)
                  //  $jkn->sub_send_log_jkn($base, '', 3, $regpid); // Khusus padang, untuk taskid 3 dibuat kirim berbarengan dengan taskid 4

                  if($kode_update == 4) $custom_waktu = ''; // Jika 4, waktu kirim sesuai bawaan

                  if($kode_update != 5) $jkn->sub_send_log_jkn($base, '', $kode_update, $regpid, $custom_waktu); // Kirim taskid  // antfarm_jkn
                }
              }
            }
          }
        }
        //E: mobile_jknv2_new

        if ( $res )
          die(json_encode(array('success'=>true)));
        else
          die(json_encode(array('success'=>false)));
      }
      else
      {
        die(json_encode(array('success'=>false)));
      }

    }

    function sub_apiFinishKonsul($base)
    {
      $regpid = intval($this->get_var('regpid'));
      $pid    = intval($this->get_var('pid'));
      $kdid   = intval($this->get_var('kdid'));
      $user   = $_SESSION['userdata']->pid;

      if ( !$regpid ) { die(json_encode(array('success'=>false, 'msg'=>'data regpid kosong'))); }
      if ( !$pid ) { die(json_encode(array('success'=>false, 'msg'=>'data pid kosong'))); }
      if ( !$kdid ) { die(json_encode(array('success'=>false, 'msg'=>'data kdid kosong'))); }

      $u = "UPDATE konsul_dokter SET finish_by = $user, finish_time = 'NOW()' WHERE kdid = $kdid AND regpid = $regpid AND pid = $pid ";
      $ok = $base->dbQuery($u);

      if ( $ok )
        die(json_encode(array('success'=>true, 'msg'=>'konsul berhasil diupdate')));
      else
        die(json_encode(array('success'=>false, 'msg'=>'gagal update konsul')));

    }

    function sub_apiMultpleFinishKonsul($base)
    {
      $regpid = $this->get_var('regpid');
      $pid    = $this->get_var('pid');
      $kdid   = $this->get_var('kdid');
      $user   = $_SESSION['userdata']->pid;

      $base->db->beginTrans();
      $ok = true;

      if(is_array($kdid) && count($kdid) > 0) foreach($kdid as $k => $vkdid) {
        if ( !$regpid[$k] ) { $base->db->rollBackTrans(); die(json_encode(array('success'=>false, 'msg'=>'data regpid kosong'))); }
        if ( !$pid[$k] ) { $base->db->rollBackTrans(); die(json_encode(array('success'=>false, 'msg'=>'data pid kosong'))); }
        if ( !$vkdid ) { $base->db->rollBackTrans(); die(json_encode(array('success'=>false, 'msg'=>'data kdid kosong'))); }

        $u = "UPDATE konsul_dokter SET finish_by = $user, finish_time = 'NOW()' WHERE kdid = $vkdid AND regpid = {$regpid[$k]} AND pid = {$pid[$k]}";
        if($ok) $ok = $base->dbQuery($u);
      }

      if ( $ok ) {
        $base->db->commitTrans();
        die(json_encode(array('success'=>true, 'msg'=>'konsul berhasil diupdate')));
      } else {
        $base->db->rollBackTrans(); 
        die(json_encode(array('success'=>false, 'msg'=>'gagal update konsul')));
      }
    }

  function sub_apiAlternateIndex($base)
  {
    $is_dokter = 'f';

  	$tanggal = strtotime($this->get_var('tanggal'));
    $day= date('j',$tanggal);
    $month = date('m',$tanggal);
    $year = date('Y',$tanggal);
    
    //untuk tanggal
    $tstamp = mktime(date('G'),0,0,$month,$day,$year);
    $dates = getdate($tstamp);

    $numday = $dates['wday'];

    $jml_jad = $base->dbGetOne("SELECT count(dsid) FROM doctor_schedule WHERE pid = ".$this->S['userdata']->pid);
    if ($jml_jad>1) {
      $dsid = $base->dbGetOne("SELECT dsid FROM doctor_schedule WHERE pid = ".$this->S['userdata']->pid." and TO_CHAR(NOW(),'HH24:MI') between TO_CHAR((date(NOW())::text|| ' ' ||start_hour||':'||start_minute)::TIMESTAMP, 'HH24:MI') AND TO_CHAR((date(NOW())::text|| ' ' ||end_hour||':'||end_minute)::TIMESTAMP, 'HH24:MI') AND weekday = ".$numday);
    }else{
      $dsid = $base->dbGetOne("SELECT dsid FROM doctor_schedule WHERE pid = ".$this->S['userdata']->pid." AND weekday = ".$numday);
    }

    $weekday = date('w',$tanggal);
    $qr = "SELECT a.dsid,a.pid,c.name_real,b.name_short as dept,
            (COALESCE(LPAD(a.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.start_minute::VARCHAR,2,'0')) || ' s/d ' || COALESCE(LPAD(a.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(a.end_minute::VARCHAR,2,'0'))) as jadwal
      FROM doctor_schedule a
      LEFT JOIN department b ON b.did = a.did
      LEFT JOIN person c ON c.pid = a.pid
      WHERE a.pid = ".$this->S['userdata']->pid." AND a.weekday = ".$weekday."
      ORDER BY a.start_hour,a.end_hour";
    $rsj = $base->dbQuery($qr);
    $no = 1;
    $active = '';
  	$tangkapdsid = $rsj->fields['dsid'];
    while (!$rsj->EOF) {
      if($no == 1){
        $active = "active";
      }
      $tab .= '<li id="tab'.$no.'" class="'.$active.'">
        <a href="#tab-panel'.$no.'" data-toggle="tab" onclick="update_list_pat('.$rsj->fields["dsid"].')">
          <b>'.$rsj->fields["name_real"].'</b>
          <br>
          <i>'.$rsj->fields["dept"].' - '.$rsj->fields["jadwal"].'</i>
        </a>
      </li>';
      $no++;
      $active = '';
      $rsj->moveNext();
    }

  	$data = array();
  	$data['tab'] = $tab;
  	$data['dsid'] = $tangkapdsid;

  	die(json_encode($data));
  }

    // LL-223647-optimalisasi_request_get_notification_wl_dokter_setiap_tab[AI] START
    function sub_apiGetNotification($base) /*{{{*/
    {
      $doctor_id = $this->S['userdata']->pid;

      $allowed = ['out','inp','igd','sur','ref','onc','odc','rop','mcu','inp_all','pengganti','verifikasi']; // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: 'sbar' diganti 'verifikasi' (SBAR jadi sub-tab di dalam Verifikasi)
      $raw     = isset($_GET['types']) ? (array)$_GET['types'] : [];
      $types   = array_values(array_filter(array_map('trim', $raw), function($t) use ($allowed) {
        return in_array($t, $allowed);
      }));

      $data = [];
      foreach ($types as $type) {
        // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START
        if ( $type == 'verifikasi' )
        {
          $countVerif = $this->_countVerifikasi($base, $doctor_id);
          $data[$type] = $countVerif['total'];
          continue;
        }
        // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END

        switch ($type) {
          case 'out':
            $sql = "SELECT TRUE
              FROM perjanjian a
              INNER JOIN regpatient_sequence y ON y.peid = a.peid
              INNER JOIN person b ON b.pid = a.pid
                AND a.doctor_id = $doctor_id
                AND a.tgl_janji::date = now()::date
              UNION ALL
              SELECT TRUE
              FROM regpatient a
              INNER JOIN regpatient_sequence y ON y.regpid = a.regpid
              WHERE COALESCE(patient_status, '0') <> '2'
                AND a.is_inpatient IS NOT TRUE
                AND a.is_discharged IS NOT TRUE
                AND a.doctor_id = $doctor_id
                AND a.reg_date::date = now()::date
              LIMIT 1";
            break;
          case 'inp':
            $sql = "SELECT TRUE FROM regpatient r
              WHERE is_discharged IS NOT TRUE
                AND is_inpatient IS TRUE
                AND doctor_id = $doctor_id
              LIMIT 1";
            break;
          case 'igd':
            $sql = "SELECT TRUE FROM regpatient r
              WHERE is_discharged IS NOT TRUE
                AND current_dept_nr = 18
                AND doctor_id = $doctor_id
                AND reg_date::date = now()::date
              LIMIT 1";
            break;
          case 'sur':
            $sql = "SELECT TRUE
              FROM ob_order_vk a,regpatient b
              WHERE a.regpid = b.regpid AND b.is_inpatient = 't' AND a.tgl_selesai ISNULL
                AND a.tanggal_order::date = now()::date
              UNION ALL
              SELECT TRUE
              FROM perjanjian_ok_vk x,perjanjian y
              WHERE x.peid = y.peid AND tipe_operasi IN (1, 2) AND x.is_valid='f'
                AND x.tgl_operasi::date = now()::date
              UNION ALL
              SELECT TRUE
              FROM or_order a, regpatient b
              WHERE a.regpid = b.regpid AND a.status_approve = 1 AND a.tgl_selesai IS NULL
                AND a.tgl_operasi::date = now()::date
              UNION ALL
              SELECT TRUE
              FROM perjanjian_operasi x
              WHERE x.regpid IS NOT NULL AND (SELECT z.regpid from or_order z where z.regpid = x.regpid) IS NULL
                AND x.tgl_operasi::date = now()::date
              LIMIT 1";
            break;
          case 'ref':
            $sql = "SELECT TRUE
              FROM konsul_dokter a
              INNER JOIN regpatient b ON b.regpid = a.regpid
              INNER JOIN person c ON c.pid = b.pid
              WHERE b.is_discharged IS NOT TRUE
                AND a.doctor_id = $doctor_id AND a.finish_by IS NULL
                AND DATE(b.reg_date) <= now()::date
                AND (b.is_inpatient IS TRUE OR b.current_dept_nr = 18)
              LIMIT 1";
            break;
          case 'onc':
            $sql = "SELECT TRUE
              FROM regpatient a
              INNER JOIN person b ON b.pid = a.pid
              WHERE date(a.reg_date) = now()::date
                AND a.doctor_id = $doctor_id
                AND a.is_inpatient IS NOT TRUE
                AND (a.urutan = 1 AND a.dsid is null)
              LIMIT 1";
            break;
          case 'odc':
            $sql = "SELECT TRUE
              FROM regpatient a
              INNER JOIN person b ON b.pid = a.pid
              WHERE date(a.reg_date) = now()::date
                AND a.doctor_id = $doctor_id
                AND a.current_dept_nr = 26
                AND a.is_discharged IS NOT TRUE
              LIMIT 1";
            break;
          case 'rop':
            $sql = "SELECT TRUE
              FROM perjanjian_operasi a
              INNER JOIN person b ON b.pid = a.pid
              LEFT JOIN use_type c ON c.utid = a.use_type
              WHERE (a.dr_operator = $doctor_id OR a.dr_anas = $doctor_id)
                AND a.regpid ISNULL
              LIMIT 1";
            break;
          case 'mcu':
            $sql = "SELECT TRUE
              FROM mcu_dokter a
              JOIN regpatient y ON y.regpid = a.regpid
                AND y.is_discharged IS NOT TRUE
                AND y.current_dept_nr = 27
              JOIN person z ON z.pid = y.pid
              JOIN mcu_paket_d c ON c.mpdid = a.mpdid
              JOIN mcu_module d ON d.mmid = c.mmid
              LEFT JOIN mcu_setup_template e ON e.mstid = d.mstid
              WHERE a.doctor_id = $doctor_id AND a.is_cancel IS NOT TRUE
              UNION ALL
              SELECT TRUE
              FROM mcu_pasien a
              LEFT JOIN mcu_dokter b ON b.mpaid = a.mpaid
              JOIN regpatient y ON y.regpid = a.regpid
                AND y.is_discharged IS NOT TRUE
                AND y.current_dept_nr = 27
              JOIN person z ON z.pid = y.pid
              JOIN mcu_paket_d c ON c.mpid = a.mpid
              JOIN mcu_module d ON d.mmid = c.mmid
              LEFT JOIN mcu_setup_template e ON e.mstid = d.mstid
              WHERE a.doc_id = $doctor_id
              LIMIT 1";
            break;
          default:
            $sql = "SELECT FALSE";
            break;
        }

        $status = $base->dbGetOne($sql);
        $data[$type] = ($status == 't');
      }

      if (!$base->db->debug) header('Content-type: application/json; charset=utf-8');
      die(json_encode(['error' => false, 'data' => $data]));
    } /*}}}*/
    // LL-223647-optimalisasi_request_get_notification_wl_dokter_setiap_tab[AI] END

  }

  auto_exec(__FILE__);
