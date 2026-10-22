<?php

  # load class nurse
  require_once('../nurse.php');

  class nurse_worklist extends nurse
  {
    
    function __construct(&$base)
    {
      parent::__construct($base);
    }

    function run(&$base)
    {

      $base->dbsetMode(ADODB_FETCH_ASSOC);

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
      $tpl = $base->_get_tpl('modules/nurse/nurse_worklist/nurse_worklist.html');

      // if($this->S['userdata']->pid==1)$base->db->debug = true;

      $tpl->assign(array(
        'RELPATH'   => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'LOGGED_USER' => $this->S['userdata']->pid,
      ));

      $weekday = intval(date('N'));
      if($weekday==7){
      	$weekday = 0;
      }

      $sql = "SELECT DISTINCT a.dsid, a.did as poly_id, b.name_formal
                , b.name_formal ||' : '|| LPAD(a.start_hour::text, 2, '0') ||'.'|| LPAD(a.start_minute::text, 2, '0')
									||' - '||
									LPAD(a.end_hour::text, 2, '0') ||'.'|| LPAD(a.end_minute::text, 2, '0') as poly_name
                , c.pid as doc_id, c.name_real as doc_name, a.is_vip
								, e.plname||' - '||d.prname AS utility
								, (CASE
									WHEN f.stop_time IS NOT NULL THEN 3
									WHEN f.is_paused IS TRUE THEN 2
									WHEN f.puid IS NOT NULL THEN 1
								END) AS utility_status
              FROM doctor_schedule a
                INNER JOIN department b ON b.did = a.did
                INNER JOIN person c ON c.pid = a.pid AND c.is_del IS NOT TRUE
								LEFT JOIN poly_ruang d ON a.prid = d.prid
								LEFT JOIN poly_lantai e ON d.plid = e.plid
								LEFT JOIN poly_utilisasi f ON date(f.start_time) = date(now()) AND a.dsid = f.dsid
              WHERE a.weekday = $weekday
              GROUP BY a.dsid, a.did, b.name_formal, c.pid, c.name_real, e.plname||' - '||d.prname, f.puid
              ORDER BY b.name_formal, doc_name";
      $res = $base->db->Execute($sql);

      $result = array();
      $data = array();
      $header = array();
      $detail = array();

      $p_dept = '';
      $counter = 0;

      while( !$res->EOF )
      {
        if ( $p_dept != $res->fields['poly_name'] )
        {
          if ( $counter > 0 )
          {
            $data[] = array_merge($header, array('DoctorList'=>$detail));
            $header = array();
            $detail = array();
          }
          
          $header = array(
            'poly_id'   => $res->fields['poly_id'],
            'poly_name' => $res->fields['poly_name'],
          );

          $counter++;
        }

        $detail[] = array(
          'dsid'      => $res->fields['dsid'],
          'doc_id'    => $res->fields['doc_id'],
          'doc_name'  => $res->fields['doc_name'],
          'is_vip'  	=> $res->fields['is_vip'] == 't' ? true : false,
          'utility'   => $res->fields['utility'],
          'utility_status' => $res->fields['utility_status'],
        );

         /*$data[] = array_merge($header, array('DoctorList'=>$detail));
            $header = array();
            $detail = array();*/

        $p_dept = $res->fields['poly_name'];

        #$counter++;

        $res->moveNext();

        if ($res->EOF)
        {
                $data[] = array_merge($header, array('DoctorList'=>$detail));
            $header = array();
            $detail = array();
        }
      }

      $result['DataList'] = $data;

      $cfg_call_patient = $base->dbGetOne("SELECT  data FROM configs_rs WHERE confname = 'call_plasma_from'"); //1=NURSE 2=DOCTOR
      $ipnodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");

      $rs_status = $base->dbQuery(" SELECT 'Semua','-1' 
                                    UNION ALL 
                                    SELECT 'Menunggu','0' 
                                    UNION ALL 
                                    SELECT 'Periksa','1' 
                                    UNION ALL 
                                    SELECT 'Selesai','2'");
      $cbstat = $rs_status->getMenu2('stat',$this->get_var('stat',-1),false,false,0,'style="margin-right:10px;" class="form-control input-sm" id="stat"');


      $tpl->assign(array(
        'randomId' => uniqid('',true),
        'CALL' => $cfg_call_patient == '2' ? '<a></a>' : '<a href="#" class="btn btn-default btn-xs" rel="tooltip" data-placement="top" data-original-title="Call Patient" id="callPatient"><i class="fa fa-bullhorn"></i></a>',
        'DISP' => $cfg_call_patient == '2' ? 'none' : '',
        'ipnodejs' => $ipnodejs,
        'CBSTAT' => $cbstat,
      ));


			$use_nomor_antrian = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_nomor_antrian'");
			$out_order_by = $use_nomor_antrian == 't' ? 0 : 2;
      # set javascript variable
      echo "<script>
              var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
              var _JWT = '".create_token()."';
              var dataList = ".json_encode($result).";
              var LOGGED_USER = ".$this->S['userdata']->pid.";
              var USE_NOMOR_ANTRIAN = '".$use_nomor_antrian."';
              var _OUT_ORDER_BY = ".$out_order_by.";
              var _MDL = '';
            </script>";

      $tpl->echoParsedPage();
    }

    function sub_apiGetPatient($base)
    {
      # untuk function api harus validasi token dulu
      validate_token();

      $type = $this->get_var('type', 'out');

      switch ($type) {
        case 'inp':
          $this->_inpatientData($base);
          break;

        case 'sur':
          $this->_surgeryData($base);
          break;

        case 'ref':
          $this->_referralData($base);
          break;

        case 'mcu':
          $this->_mcuData($base);
          break;
        
        default:
          $this->_outpatientData($base);
          break;
      }
    }

    function _outpatientData($base)
    {
      $doctor_id = $this->get_var('doc_id');
      $dsid = $this->get_var('dsid',-1);
      $stat = $this->get_var('stat');

			// if($this->S['userdata']->pid==1) $base->db->debug = true;

      if ($stat!='-1') {
        if ($stat == '0') {
           $addsql = "AND (a.nurse_patient_status = '0' OR a.nurse_patient_status is null)";
        }elseif ($stat == '1') {
           $addsql = "AND a.nurse_patient_status = '1'";
        }elseif ($stat == '2') {
           $addsql = "AND a.nurse_patient_status = '2'";
        }elseif ($stat == '3') {
           $addsql = "AND a.nurse_patient_status = '3'";
        }elseif ($stat == '4') {
           $addsql = "AND a.nurse_patient_status = '4'";
        }elseif ($stat =='-2'){
           $addsql = "AND (a.nurse_patient_status IN ('0','1','3','4') OR a.nurse_patient_status is null)";
        }
      }
//		if($this->S['userdata']->pid==1){
	//		if($doctor_id == -39 && $dsid == 5826 && $stat == -1){
//				$addlimit = "LIMIT 46";
		//	}
//}

      $sql = "SELECT x.*, x.col8 || '|' || y.regseq as col9, y.urutan, y.urutan_orig FROM ( ";

      $sql .= "SELECT a.regpid as sid, 'f' as is_appoinment, a.no_urut as num,TO_CHAR(a.reg_date, 'HH24:MI') as jam
                    , format_rm(a.pid) as no_rm, get_name(a.pid) as nama
                    , (CASE WHEN b.sex = 'm' THEN 'Male' ELSE 'Female' END) as sex
                    , (CASE WHEN b.date_birth IS NOT NULL THEN date_part('year', age(b.date_birth)) || ' Years' ELSE ' ' END) as umur
                    ,(case when a.asal_booking is null or a.asal_booking = '' then 'Onsite' else a.asal_booking end ) as src
                    , (SELECT COUNT(x.regpid) FROM regpatient x WHERE x.pid = a.pid AND x.current_dept_nr=a.current_dept_nr AND x.doctor_id = $doctor_id LIMIT 1) as cnt
                    , (CASE WHEN a.nurse_patient_status IS NULL THEN 'Waiting' 
                            WHEN a.nurse_patient_status = '1' THEN 'Engaged' 
                            WHEN a.nurse_patient_status = '2' AND a.is_discharged IS NOT TRUE THEN 'Completed'
                            WHEN a.nurse_patient_status = '3' AND a.is_discharged IS NOT TRUE THEN 'Hold'
                            WHEN a.nurse_patient_status = '4' AND a.is_discharged IS NOT TRUE THEN 'Hold By Doctor'
                            WHEN a.nurse_patient_status = '2' AND a.is_discharged IS TRUE THEN 'Discharged' END) as status,a.reg_status
                    , a.no_reg || '|' || a.regpid || '|' || a.pid || '|' || (SELECT COALESCE((SELECT w.pvsid FROM patient_vital_signs w WHERE w.regpid = a.regpid ORDER BY w.pvsid LIMIT 1),-1)) as col8
		    , a.is_waiting_list,d.plid,e.suara_plasma,e.is_spesialis,e.name_short as dept
				, f.ifirm_name||(CASE WHEN a.ifirm_id IS NOT NULL 
					THEN '<br>'||COALESCE((SELECT string_agg('- '||fb.ifirm_name, '<br>') 
							FROM regpatient_insurance fa, insurance_firm fb WHERE fa.regpid = a.regpid AND fa.ifirm_id = fb.ifirm_id), '')
					ELSE ''
				END) AS guarantor
				, g.name_real as doc_ref, i.name_formal as dept_ref,a.dsid
				, a.reg_date
				, a.single_antrian, j.is_rujuk,(CASE WHEN k.pid = 0 THEN '' ELSE k.name_real END) as nama_perujuk
              FROM regpatient a
              INNER JOIN person b ON b.pid = a.pid
              LEFT JOIN doctor_schedule c ON c.dsid = a.dsid
              LEFT JOIN list_dokter_loket d ON c.dsid = d.dsid
              LEFT JOIN department e ON e.did = c.did
							LEFT JOIN insurance_firm f ON (a.ifirm_id = f.ifirm_id)
							LEFT JOIN person g ON (a.referrer_internal_dr = g.pid AND a.referrer_dr = 'Dalam R.S.')
							LEFT JOIN regpatient h ON (h.regpid = a.referral_registration)
							LEFT JOIN department i ON (h.current_dept_nr = i.did)
              LEFT JOIN perjanjian_for_backup j ON j.peid = a.peid
              LEFT JOIN person k ON k.pid = (CASE WHEN a.peid IS NOT NULL AND j.is_rujuk is true THEN j.create_id WHEN a.peid is null AND a.referrer_internal_dr IS NOT NULL THEN a.referrer_internal_dr END)
              WHERE date(a.reg_date) = date(now()) AND a.doctor_id = $doctor_id AND a.dsid = $dsid AND a.is_inpatient IS NOT TRUE
              $addsql
              GROUP BY a.regpid, b.sex, b.date_birth,d.plid,e.suara_plasma,e.is_spesialis,e.name_short, k.pid
                   , g.name_real, i.name_formal, f.ifirm_name, j.is_rujuk, k.name_real";

      $sql .= " UNION ALL ";

      $sql .= "SELECT a.peid as sid, 't' as is_appoinment, a.no_urut as num,TO_CHAR(a.tgl_janji, 'HH24:MI') as jam
                    , format_rm(a.pid) as no_rm, a.nama
                    , (CASE WHEN (CASE WHEN a.pid = 0 THEN a.sex ELSE b.sex END) = 'm' THEN 'Male' ELSE 'Female' END) as sex
                    , (CASE WHEN a.pid = 0 THEN (CASE WHEN a.date_birth IS NOT NULL THEN date_part('year', age(a.date_birth)) || ' Years' ELSE '-' END) ELSE (CASE WHEN b.date_birth IS NOT NULL THEN date_part('year', age(b.date_birth)) || ' Years' ELSE '-' END) END)as umur
                    ,'Perjanjian - ' || a.asal_booking as src
                    , (SELECT COUNT(x.regpid) FROM regpatient x WHERE x.pid = a.pid AND x.current_dept_nr=a.did AND x.doctor_id = $doctor_id LIMIT 1) as cnt
                    , 'Waiting' as status, '' as reg_status
                    , 'NULL|NULL|' || COALESCE(a.pid,0) || '|-1' as col8
		    , a.is_waiting_list,0 as plid,null as suara_plasma,'f' as is_spesialis,d.name_short as dept
		    , (CASE WHEN f.ifirm_id IS NULL THEN 'UMUM' ELSE f.ifirm_name END) as guarantor
		    , '' as doc_ref
		    , '' as dept_ref	,a.dsid
				, a.tgl_janji AS reg_date
				, NULL AS single_antrian, a.is_rujuk, h.name_real as nama_perujuk
              FROM perjanjian a
              LEFT JOIN person b ON b.pid = a.pid
              left join doctor_schedule c on c.dsid = a.dsid
              left join department d on d.did = c.did
              LEFT JOIN insurance_firm f ON (a.ifirm_id = f.ifirm_id)
              LEFT JOIN person h ON a.create_id = h.pid
              WHERE date(a.tgl_janji) = date(now()) AND a.doctor_id = $doctor_id AND a.dsid = $dsid AND COALESCE(a.tipe_janji,0) = 0
              GROUP BY a.peid, b.sex, b.date_birth,d.name_short
                   , (CASE WHEN f.ifirm_id IS NULL THEN 'UMUM' ELSE f.ifirm_name END), a.is_rujuk, h.name_real";

      $sql .= " ) x 
                  INNER JOIN regpatient_sequence y ON (CASE WHEN x.is_appoinment='f' THEN y.regpid ELSE y.peid END)=x.sid AND x.dsid = y.dsid
                ORDER BY x.is_appoinment ASC ,x.reg_date,y.urutan_orig $addlimit";

      $rs = $base->db->Execute($sql);

      $eoc_filter_conf = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'satusehat_wln_eoc_filter_options'");
      if (empty($eoc_filter_conf) || $eoc_filter_conf == 'f') {
        $has_eoc_type = 't';
      } else {
        $has_eoc_type = $base->dbGetOne("
          SELECT 1
          FROM doctor_schedule ds
            INNER JOIN department_episodeofcare deo ON deo.did = ds.did
          WHERE ds.dsid = $dsid
          LIMIT 1
        ") ? 't' : 'f';
      }
      // BG-238784-Penyesuaian_EOC_di_site_POC[AI] END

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
          $rs->fields['urutan_orig'],
          $rs->fields['num'],
          $rs->fields['single_antrian'],
	        $no++,
	        // date('Y-m-d H:i', strtotime($rs->fields['reg_date'])),
          ($rs->fields['is_appoinment'] == 't' ? '' : date('Y-m-d H:i', strtotime($rs->fields['reg_date']))),
          $rs->fields['no_rm'],
          $rs->fields['nama'] . $is_waiting_list,
	  			$rs->fields['guarantor'], // $rs->fields['nama_penjamin'],
          $rs->fields['sex'] .', '. $rs->fields['umur'],
          ucwords($rs->fields['src']),
          $newStat,
          $rs->fields['status'],
					($rs->fields['doc_ref'] != '') ? $rs->fields['dept_ref']." | ".$rs->fields['doc_ref'] : '',
          $rs->fields['reg_status'],
          $rs->fields['col9'],
          '',
          $rs->fields['plid'],
          $rs->fields['suara_plasma'],
          $rs->fields['is_spesialis'],
          $rs->fields['is_rujuk'],
          $rs->fields['nama_perujuk'],
          $has_eoc_type, // row[21]
        );

        $rs->moveNext();
      }
        
      die(json_encode($data));
    }

    function sub_apiUpdateStatusPatient($base)
    {
      # untuk function api harus validasi token dulu
      validate_token();

      # $base->db->debug = true;

      $status = $this->get_var('status','1');
      $regpid = $this->get_var('regpid');

      if ( isset($regpid) && isset($status) )
      {
        
        # PATIENT STATUS :
        $stat = array(
          '0' => 'Waiting',
          '1' => 'Engaged',
          '2' => 'Completed',
          '3' => 'Hold',
        );

        $q = "SELECT nurse_status_log FROM regpatient WHERE regpid = $regpid";
        $r = $base->db->Execute($q);

        $newData = array(
          $stat[$status] => date('Y-m-d H:i')
        );

        $exsData = json_decode($r->fields['nurse_status_log'],true);

        if ( $exsData )
          $updData = json_encode(array_merge($exsData,$newData));
        else
          $updData = json_encode($newData);

        $sql = "UPDATE regpatient SET nurse_patient_status = '$status', nurse_status_log = '$updData' WHERE regpid = $regpid";
        $res = $base->db->Execute($sql);

        if ( $res )
        {
          die(json_encode(array('success'=>true)));
        }
        else
        {
          die(json_encode(array('success'=>false)));
        }
      }
      else
      {
        die(json_encode(array('success'=>false)));
      }

    }

    function sub_apiInputVitalSign($base)
    {
      # untuk function api harus validasi token dulu
      validate_token();

      # $base->db->debug = true;

      $data = $this->get_var('data');

      if ( $data && isset($data['regpid']) )
      {
        $weight = $data['weight']/1000;
        $height = $data['height'] ? $data['height'] : 0;
        $bmi = $data['bmi'] ? $data['bmi'] : 0;
        $bp = $data['bp'] ? $data['bp'] : 0;
        $pr = $data['pr'] ? $data['pr'] : 0;
        $rr = $data['rr'] ? $data['rr'] : 0;
        $temperature = $data['temperatur'] ? $data['temperatur'] : 0;
        $alergi = $data['alergi'] ? $data['alergi'] : 'f';
        $regpid = $data['regpid'];
        $genid = $data['genid'] ? $data['genid'] : -1;
        $ket_alergi = $data['ket_alergi'];
        $ket_tubuh = $data['ket_tubuh'];
        $head_circumference = $data['head_circumference'];
        
        $data = array();
        $data['weight']             = $weight;
        $data['height']             = $height;
        $data['bmi']                = $bmi;
        $data['bp']                 = $bp;
        $data['pr']                 = $pr;
        $data['rr']                 = $rr;
        $data['temperatur']         = $temperature;
        $data['alergi']             = $alergi;
        $data['regpid']             = $regpid;
        $data['head_circumference'] = $head_circumference;
        $data['ket_alergi']         = $ket_alergi;
        $data['ket_tubuh']          = $ket_tubuh;
        $data['create_id']          = $this->S['userdata']->pid;
        $data['create_time']        = 'NOW()';
            
        if( $genid == -1 )
        {
          $sql    = "SELECT * FROM general WHERE 1=2";
          $hasil  = $base->db->Execute($sql);
          $q      = $base->db->getInsertSQL($hasil,$data);
          $ok     = $base->db->Execute($q);
        }
        else
        {
          $data['modify_id']    = $this->S['userdata']->pid;
          $data['modify_time']  = 'NOW()';
          $sqc = "SELECT * FROM general WHERE genid = '$genid'";
          $rc = $base->db->Execute($sqc);
          $sq = $base->db->getUpdateSQL($rc,$data);
          $ok = $base->db->Execute($sq);  
        }

        if ( $ok )
          die(json_encode(array('success'=>true)));
        else
          die(json_encode(array('success'=>false)));
      }
    }

    function sub_apiGetVitalSigns($base)
    {
      # $base->db->debug = true;

      $genid = intval($this->get_var('genid'));
      $regpid = intval($this->get_var('regpid'));

      $condition = '';

      if ( $genid )
      {
        $condition .= " AND a.genid = $genid";
      }

      if ( $regpid )
      {
        $condition .= " AND b.regpid = $regpid";
      }

      $s = "SELECT a.regpid,b.pid,a.genid,a.bp,a.pr
                  ,a.weight,a.height,a.bmi
                  ,a.rr,a.temperatur,a.head_circumference
                  ,a.alergi,a.ket_alergi
            FROM general a
              INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 $condition";
      $r = $base->db->Execute($s);

      $data = array();

      while ( !$r->EOF )
      {
        $data = $r->fields;
        $r->moveNext();
      }

      die(json_encode(array('success'=>true, 'data'=>$data)));
    }

    function sub_apiCancelRegistration($base)
    {

      # untuk function api harus validasi token dulu
      validate_token();

      # $base->db->debug = true;

      $regpid = $this->get_var('regpid');
      $pid = $this->get_var('pid');

      if ( !isset($regpid) || !isset($pid) )
        die(json_encode(array('success'=>false,'msg'=>'Parameter Cannot be null')));
    
      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();
    
      $ok = true;

      # cek apakah ada dp
      $sqlDP = "SELECT deposit FROM person WHERE pid = $pid";
      $deposit = $base->db->Execute($sqlDP);
      if( $deposit->fields['deposit'] > 0 )
        die(json_encode(array('success'=>false,'msg'=>'Patient has Deposit')));

      # check pid & regpid
      $sql = "SELECT a.regpid, a.no_sep, a.ifirm_id, a.no_reg, a.doctor_id, a.current_dept_nr, a.reg_date, a.is_discharged, b.rcid
              FROM regpatient a 
                LEFT JOIN regcancel b ON (a.regpid=b.regpid AND a.pid=b.pid)
              WHERE a.pid = '$pid' AND a.regpid = '$regpid'";
      $rs = $base->db->Execute($sql);

      # check discharged
      if ($rs->fields['is_discharged'] == 't')
        die(json_encode(array('success'=>true)));

      # check if allready submitted
      if ( $rs->fields['rcid'] != '' )
        die(json_encode(array('success'=>true)));

      $sep = $rs->fields['no_sep'];
      $ifirm_reg = $rs->fields['ifirm_id'];
      
      # sheck mom_child
      $sql = "SELECT mcid FROM mom_child WHERE regpid = '{$regpid}' OR child_regpid='{$regpid}'";
      $mom_child = $base->db->Execute($sql);
      if( $mom_child->fields['mcid'] != '' )
        die(json_encode(array('success'=>false,'msg'=>'Mom Child exist!')));
    
      # check paket
      $sql_cekpaket = "SELECT b.bprid
                       FROM paket_pasien a 
                        LEFT JOIN bill_patient_row b on b.regpid = a.regpid and b.bphid = 31 and b.bill_id = a.ppid
                       WHERE a.regpid = $regpid 
                       ORDER BY b.bprid DESC limit 1";
      $cek_ppid = $base->db->Execute($sql_cekpaket);

      if( $cek_ppid->fields['bprid'] != '' )
        die(json_encode(array('success'=>false,'msg'=>'Patient has treatment package')));
      else
      {
        $sqlu_paket = "DELETE FROM paket_pasien WHERE regpid = $regpid";
        $ok = $base->db->Execute($sqlu_paket);
      }
    
      # clean the history bed
      $sql_hbid = "UPDATE hotel_bed
                   SET  
                    is_booked='f',
                    start_booked=NULL,
                    modify_id='{$_SESSION['userdata']->pid}',
                    modify_time=NOW()
                   WHERE hbid IN (SELECT b.current_bed_nr FROM regpatient b WHERE (b.regpid=$regpid OR b.parent_regpid=$regpid) AND b.is_inpatient='t')";
      $rs_hbid = $base->db->Execute($sql_hbid);

      # copy all data from previous inserted actions
      $old_data = array();
      
      # payment
      $old_data['bill_patient_payment'] = array();
      $sql = "SELECT * FROM bill_patient_payment WHERE bpid IN (SELECT b.bpid FROM bill_patient b WHERE b.regpid='$regpid')";
      $rss = $base->db->Execute($sql);
      if (!$rss->EOF)
        $old_data['bill_patient_payment'] = $rss->getRows();

      # bill_detail
      $old_data['bill_patient_row'] = array();
      $sql = "SELECT * FROM bill_patient_row WHERE regpid='$regpid'";
      $rss = $base->db->Execute($sql);
      if (!$rss->EOF)
        $old_data['bill_patient_row'] = $rss->getRows();

      # bill
      $old_data['bill_patient'] = array();
      $sql = "SELECT * FROM bill_patient WHERE regpid='$regpid'";
      $rss = $base->db->Execute($sql);
      if (!$rss->EOF)
        $old_data['bill_patient'] = $rss->getRows();

      loadClass('modules.kasir');
      $totpay = @floatval(kasir::get_total_paid($base,$regpid,$pid));
      $record = array();
      $record['regpid']         = $regpid;
      $record['pid']            = $pid;
      $record['did']            = $rs->fields['current_dept_nr'];
      $record['doctor_id']      = $rs->fields['doctor_id'];
      $record['reg_date']       = $rs->fields['reg_date'];
      $record['cancel_date']    = str_replace("'",'',$base->db->dbtimestamp(time()));
      $record['cancel_by']      = $_SESSION['userdata']->pid;
      $record['amount_paid']    = $totpay;
      $record['amount_repaid']  = '0.00';
      $record['cancel_reason']  = $this->get_var('cancel_reason');
      $record['modify_id']      = $_SESSION['userdata']->pid;
      $record['create_id']      = $_SESSION['userdata']->pid;
      $record['history']        = serialize($old_data);
      $record['no_reg']         = $rs->fields['no_reg'];
      $record['no_rm']          = $this->get_medical_record_id($pid);
      $record['nama_pasien']    = $base->dbGetOne("SELECT name_real FROM person WHERE pid = " . $pid);
      $sql = "SELECT * FROM regcancel WHERE 1=2";
      $rs = $base->db->Execute($sql);

      $sqlx = array();
      
      # delete all payment
      $sqlx[0] = "DELETE FROM bill_patient_payment WHERE bpid IN (SELECT b.bpid FROM bill_patient b WHERE b.regpid = '$regpid')";
      
      # RADIOLOGI
      $sqlx[1] = "DELETE FROM radiologi_order WHERE regpid = '$regpid'";
      $sqlx[2] = "DELETE FROM radiologi_order_mst WHERE regpid = '$regpid'";
      
      # LABORATORIUM
      $sqlLab = "SELECT x.locid FROM laboratory_order_chem x WHERE x.regpid = '$regpid'";
      $rsLab = $base->db->Execute($sqlLab);
      if(!$rsLab->EOF) while(!$rsLab->EOF) {
        $locidArray[] = $rsLab->fields['locid'];
        $rsLab->moveNext();
      }
      $sqlx[3] = "DELETE FROM laboratory_order_chem_detail WHERE locid IN (SELECT x.locid FROM laboratory_order_chem x WHERE x.regpid='$regpid')";
      $sqlx[4] = "DELETE FROM laboratory_order_chem WHERE regpid='$regpid'";
      
      # delete regpatient
      $sqlx[5] = "DELETE FROM regpatient WHERE regpid='$regpid'";

      if (($totpay <= 0) || ($totpay==''))
      {
        $record['amount_paid'] = '0.00';
        $record['is_repaid']   = 't';
        $record['repaid_by']   = $_SESSION['userdata']->pid;
        $record['repaid_date'] = $record['cancel_date'];
      }

      $sqlx[6] = $base->db->getInsertSQL($rs,$record); 

      foreach ($sqlx as $k=>$v)
      {
        if ($ok) $ok = $base->db->Execute($v);
        else break;
        $sql = $v;
      }

      $base->kcfg['soft_error'] = false;

      /* E : HAPUS SEP */
      $ifirm_bpjs     = $base->db->Execute("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");

      if($ifirm_reg == $ifirm_bpjs)
      {
        LoadClass('modules.webservice');
        $tpr = new webservice($base);
        $hapus = $tpr->sub_hapus_sep($base,$sep);

        UNSET($_SESSION['session_bpjs']);
        UNSET($_SESSION['bpjs_sep_sess']);
        UNSET($_SESSION['verifikasi_bpjs_sess']);
      }
      /* E : HAPUS SEP */

      if($base->db->debug == true)
      {     
        $base->db->RollbackTrans();
        die('DEBUG'.$this->get_var('act'));
      }

      if ($ok)
      {
        # SYSMEX
        if($locidArray && is_array($locidArray)) foreach($locidArray as $k => $locid) {
          $wsf = $this->_write_sysmax_file($base, $locid, 'CA');
        }
        
        $base->db->CommitTrans();
      }
      else //rollback
      {
        $this->tpl = $base->getMessagePage('Error: '.$base->db->errormsg() . $sql);
        $base->db->RollbackTrans();
        return;
      }
          
      die(json_encode(array('success'=>true,'msg'=>'Proses Done!')));

    }

    /* untuk mempercepat/lebih awal nomor antrian pasien */
    function sub_apiUpQueue($base)
    {
      $regpid = $this->get_var('regpid');
      $num    = intval($this->get_var('num'));
      $dsid   = $this->get_var('dsid');
      $regseq   = $this->get_var('regseq');

      # $base->db->debug = true;

      if ( !isset($regpid) || !isset($num) || !isset($regseq))
        die(json_encode(array('success'=>false,'msg'=>'Parameter cannot be null')));

      /* grab the data you want to update */
      $q = "SELECT * FROM regpatient_sequence WHERE regseq={$regseq}";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $s = $base->db->Execute($q);

      /* take data before the patient will update */
      $q = "SELECT a.* FROM regpatient_sequence a 
            WHERE a.dsid={$s->fields['dsid']} AND DATE(a.reg_date) = DATE('{$s->fields['reg_date']}') 
                  AND a.urutan < {$s->fields['urutan']} AND a.regseq <> {$s->fields['regseq']}
            ORDER BY a.urutan DESC LIMIT 1";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $g = $base->db->Execute($q);

      /* update the data before the patient will update */
      $q = "UPDATE regpatient_sequence SET urutan = {$s->fields['urutan']} WHERE regseq={$g->fields['regseq']}";
      $u = $base->db->Execute($q);

      /* update the data you want to update */
      $q = "UPDATE regpatient_sequence SET urutan = {$g->fields['urutan']} WHERE regseq={$s->fields['regseq']}";
      if($u) $u = $base->db->Execute($q);

      if($u)
        die(json_encode(array('success'=>true,'msg'=>'Process Success')));
      else
        die(json_encode(array('success'=>false,'msg'=>'Process Up Queue Failed')));
/*
      $q = "SELECT MAX(urutan) as max_antrian FROM regpatient_sequence WHERE nurse_patient_status IN ('1','2') AND dsid = $dsid AND DATE(reg_date)=DATE(now())";
      $r = $base->db->Execute($q);

      if ( $r->EOF )
        $max = 1;
      else
        $max = $r->fields['max_antrian'] + 1;

      $qu = "UPDATE regpatient_sequence 
             SET no_urut = no_urut+1, modify_id = ".$_SESSION['userdata']->pid.", modify_time = NOW() 
             WHERE dsid = $dsid AND (urutan >= $max AND urutan < $num) AND DATE(reg_date)=DATE(now())";
      $ok = $base->db->Execute($qu);

      if ( $ok )
      {
        $qu = "UPDATE regpatient_sequence SET urutan = $max, modify_id = ".$_SESSION['userdata']->pid.", modify_time = NOW() WHERE regpid = $regpid";
        $ok = $base->db->Execute($qu);
        
        if ( $ok )
          die(json_encode(array('success'=>true,'msg'=>'Process Success')));
        else
          die(json_encode(array('success'=>false,'msg'=>'Process Up Queue Failed on (2)')));
      }
      else
      {
        die(json_encode(array('success'=>false,'msg'=>'Process Up Queue Failed on (1)')));
      }
*/
    }

    /* untuk memperlambat/lebih mundur nomor antrian pasien */
    function sub_apiDownQueue($base)
    {
      $regpid = $this->get_var('regpid');
      $num    = intval($this->get_var('num'));
      $dsid   = $this->get_var('dsid');
      $regseq   = $this->get_var('regseq');

      # $base->db->debug = true;

      if ( !isset($regpid) || !isset($num) || !isset($regseq))
        die(json_encode(array('success'=>false,'msg'=>'Parameter cannot be null')));

      /* grab the data you want to update */
      $q = "SELECT * FROM regpatient_sequence WHERE regseq={$regseq}";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $s = $base->db->Execute($q);

      /* take data before the patient will update */
      $q = "SELECT a.* FROM regpatient_sequence a 
            WHERE a.dsid={$s->fields['dsid']} AND DATE(a.reg_date) = DATE('{$s->fields['reg_date']}') 
                  AND a.urutan > {$s->fields['urutan']} AND a.regseq <> {$s->fields['regseq']}
            ORDER BY a.urutan ASC LIMIT 1";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $g = $base->db->Execute($q);

      /* update the data before the patient will update */
      $q = "UPDATE regpatient_sequence SET urutan = {$s->fields['urutan']} WHERE regseq={$g->fields['regseq']}";
      $u = $base->db->Execute($q);

      /* update the data you want to update */
      $q = "UPDATE regpatient_sequence SET urutan = {$g->fields['urutan']} WHERE regseq={$s->fields['regseq']}";
      if($u) $u = $base->db->Execute($q);

      if($u)
        die(json_encode(array('success'=>true,'msg'=>'Process Success')));
      else
        die(json_encode(array('success'=>false,'msg'=>'Process Up Queue Failed')));
    }

    function sub_apiSetSessionDoc($base)
    {
      # validate_token();
      $data = $this->get_var('data');
      $pid = $this->S['userdata']->pid;
      $_SESSION['doc_ids'][$pid] = $data;
      die(json_encode(array('success'=>true)));
    }

    function sub_apiGetSessionDoc($base)
    {
      # validate_token();
      $pid = $this->get_var('user');
      die(json_encode(array('success'=>true, 'data'=>$_SESSION['doc_ids'][$pid])));
    }

    function sub_insert_antrian($base)
    {
      // $base->db->debug=true;
      $regpid = $this->get_var('regpid');
      $doctor_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid);
      $urutan = $base->dbGetOne("SELECT urutan FROM regpatient WHERE regpid = ".$regpid);
      $is_panggil = 't';

      $q = "INSERT INTO list_panggil_antri (doctor_id,regpid,urutan,tanggal,is_panggil) VALUES ($doctor_id,$regpid,$urutan,'NOW()','".$is_panggil."')";
      $insert = $base->db->Execute($q);
    }

    function _mcuData($base)
    {
      // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $doctor_id = $this->get_var('doc_id');

      $sql = "SELECT reg.regpid, reg.pid, (CASE WHEN reg.pid = 0 THEN reg.nama_bebas ELSE ps.name_real END) AS nama_pasien
                , (CASE WHEN if.ifirm_id ISNULL THEN 'UMUM' ELSE if.ifirm_name END) AS nama_penjamin
                , (CASE WHEN (CASE WHEN reg.pid = 0 THEN reg.sex_bebas ELSE ps.sex END) = 'm' THEN 'Male' ELSE 'Female' END) AS sex
                , (DATE_PART('YEAR', AGE((CASE WHEN reg.pid = 0 THEN reg.lahir_bebas ELSE ps.date_birth END))) || ' Years') AS umur
              FROM regpatient reg
              INNER JOIN person ps ON ps.pid = reg.pid
              LEFT JOIN insurance_firm if ON reg.ifirm_id = if.ifirm_id
              WHERE DATE(reg.reg_date) = DATE(NOW()) /*AND reg.doctor_id = $doctor_id*/ AND reg.current_dept_nr = 27
              ORDER BY reg.reg_date, reg.regpid";
      $rs = $base->db->Execute($sql);

      $data = array();

      while ( !$rs->EOF )
      {

        # set data sesuai dengan urutan di HTML nya
        $data[] = array(
          $this->get_medical_record_id($rs->fields['pid']),
          $rs->fields['nama_pasien'],
          $rs->fields['nama_penjamin'],
          $rs->fields['sex'] .', '. $rs->fields['umur']
        );

        $rs->moveNext();
      }
        
      die(json_encode($data));
    }

		function sub_actUtilization ($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$dsid = $this->get_var('dsid', '', 'int');
			$act = $this->get_var('act', '', 'int');
			$user_id = $this->S['userdata']->pid;

			if (!$dsid) {
				die('Empty dsid!');
			}

			if (!$act) {
				die('Empty act!');
			}

			$mst_act = array(null, 'start', 'pause', 'stop');

			$rs_dsid = $base->db->Execute("SELECT a.prid, a.did, b.plid FROM doctor_schedule a, poly_ruang b WHERE a.prid = b.prid AND a.dsid = ?", array($dsid));

			$base->db->beginTrans();

			$rs = $base->db->Execute("SELECT * FROM poly_utilisasi WHERE dsid = ? AND start_time::date = CURRENT_DATE FOR UPDATE", array($dsid));

			$record = array();
			if ($act == 1 && $rs->EOF) {
				$record['dsid'] = $dsid;
				$record['did'] = $rs_dsid->fields['did'];
				$record['prid'] = $rs_dsid->fields['prid'];
				$record['plid'] = $rs_dsid->fields['plid'];
				$record['start_time'] = 'now()';
				$record['create_id'] = $user_id;
				$record['create_time'] = 'now()';

				$sql = $base->db->GetInsertSQL($rs, $record);
				$ok = $base->db->Execute($sql);
			} else if ($act == 1) {
				$pause_log = json_decode($rs->fields['pause_log'], true);
				$record['pause_log'] = $pause_log;
				$record['pause_log'][] = $rs->fields['pause_time'];
				$record['pause_log'] = json_encode($record['pause_log']);
				$record['pause_time'] = null;
				$record['is_paused'] = 'f';

				$sql = $base->db->GetUpdateSQL($rs, $record, true);
				$ok = $base->db->Execute($sql, array($dsid));
			} else if ($act == 2) {
				$record['pause_time'] = 'now()';
				$record['is_paused'] = 't';
				$record['modify_id'] = $user_id;
				$record['modify_time'] = 'now()';

				$sql = $base->db->GetUpdateSQL($rs, $record, true);
				$ok = $base->db->Execute($sql, array($dsid));
			} else if ($act == 3) {
				$record['is_paused'] = 'f';
				$record['stop_time'] = 'now()';
				$record['modify_id'] = $user_id;
				$record['modify_time'] = 'now()';

				$sql = $base->db->GetUpdateSQL($rs, $record, true);
				$ok = $base->db->Execute($sql, array($dsid));
			}

			if ($base->db->debug) {
				myprint_r($record);
				$base->db->rollbackTrans();
				die('D.E.B.U.G');
			}

			if (!$ok) {
				$base->db->rollbackTrans();
			} else {
				$base->db->commitTrans();
			}

			echo json_encode(array(
				'success' => (bool) $ok,
				'message' => $ok ? 'Ok' : 'Error',
			));
			die();
		} /*}}}*/

  }

  auto_exec(__FILE__);
