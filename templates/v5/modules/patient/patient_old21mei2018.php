<?php 

  // include(dirname(__FILE__)."/../tera.php");
	require_once(dirname(__FILE__)."/../tera.php");
	
	class patient extends tera
	{
		
		function __construct(&$base)
		{
      		$this->tera($base);
		}

    function index (&$base)
    {
    	$tpl = $base->_get_tpl('modules/patient/patient.html');
    	$tpl->echoParsedPage();
    }

  	function run(&$base)
  	{
  		check_login($base);

      $base->dbsetMode(ADODB_FETCH_ASSOC);

			$submenu = $this->get_var('cmd');
      if (method_exists($this,"sub_{$submenu}") && (!eregi('run',$submenu)))
      {
        $func = "sub_{$submenu}";
        $this->$func($base);
      }
      else 
				$this->index($base);
  	}

  	function sub_apiGetTpl($base)
  	{
      // $base->db->debug = true;

      $filename = $this->get_var('filename');
      $from     = $this->get_var('from','soap');
      $diag     = $this->get_var('diag');
  		$regpid   = @intval($this->get_var('regpid'));
      $sql_info = "SELECT pid, current_dept_nr, doctor_id, is_inpatient FROM regpatient WHERE regpid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs_info = $base->db->Execute($sql_info,array($regpid));      
      $pid      = $rs_info->fields['pid'];
      $mdl      = $this->get_var('mdl');
      $idx      = $this->get_var('idx');
      $tgl      = $this->get_var('tgl', date('d-m-Y'));
      $tpl      = $base->_get_tpl('/modules/patient/'.$filename.'.html');
      $idorder  = $this->get_var('idorder');
      $tpl->defineDynamicBlock(array('dyn_tab_medical_support','dyn_div_medical_support','dyn_script_medical_support'));

      if($filename=='patient_order_form') {
        $sql = " SELECT did,lower(dept_code) as dept_code,name_formal FROM department WHERE dept_type='1' AND is_dept_list='3' ORDER BY name_short";
        $base->dbsetMode(ADODB_FETCH_ASSOC);
        $rs = $base->db->Execute($sql);

        $tab_disp_medical_support_block = ''; $tab_disp_medical_support_none = '';
        if($rs->EOF) $tpl->assign(array('dyn_tab_medical_support' => '', 'dyn_div_medical_support' => '', 'dyn_script_medical_support' => ''));
        while(!$rs->EOF) {
          $tab_disp_medical_support_block .= '$(\'#li'.$rs->fields['dept_code'].'\').css("display", "block");'; $tab_disp_medical_support_none .= '$(\'#li'.$rs->fields['dept_code'].'\').css("display", "none");';
          $tpl->assignDynamic('dyn_tab_medical_support', $rs->fields);
          $tpl->parseConcatDynamic('dyn_tab_medical_support');

          $tpl->assignDynamic('dyn_div_medical_support', array(
            'supportdid' => $rs->fields['did'],
            'div_dept_code' => $rs->fields['dept_code']
          ));
          $tpl->parseConcatDynamic('dyn_div_medical_support');

          $tpl->assignDynamic('dyn_script_medical_support', array(
            'script_did' => $rs->fields['did'],
            'script_dept_code' => $rs->fields['dept_code']
          ));
          $tpl->parseConcatDynamic('dyn_script_medical_support');
          $rs->moveNext();
        }
      }

      if ($filename == 'patient_order_ot_labor_form')
      {
        if ($mdl == 'AddLabor') {
          $sql = "SELECT * FROM ob_order_vk WHERE orvkid = ?";
          $base->dbsetMode(ADODB_FETCH_ASSOC);
          $rsl = $base->db->Execute($sql, array($idorder));

          if (!$rsl->EOF)
          {
            $orvkid = $rsl->fields['orvkid'];
            $tgl_vk = date('d-m-Y', strtotime($rsl->fields['tanggal_order']));
            $jam_vk = date('H:i', strtotime($rsl->fields['jam_order']));
          }
        }
        else
        {
          $sql = "SELECT * FROM or_order WHERE ooid = ?";
          $base->dbsetMode(ADODB_FETCH_ASSOC);
          $rso = $base->db->Execute($sql, array($idorder));

          if ($rso->EOF)
          {
            $ooid = $idorder;
            $doc_op = $rsinfo->fields['doctor_id'];
            $lama_ok = '';
            $tgl_op = date('d-m-Y');
            $jam_op = date('H:i');
            $use_type = '';
            $oaid = '';
            $berat_badan = '';
            $riwayat_penyakit = '';
            $orrid = '';
            $def_hcid = $this->get_patient_default_hcid($base, $regpid);
            $program_ok = '';
            $tensi_suhu = '';
            $spo = 1;

            $sqicd10 = "SELECT b.nama, b.kode, a.is_utama
                        FROM patient_icd a, icd10 b
                        WHERE b.icdid = a.icdid AND a.regpid = ?";
            $rsicd10 = $base->db->Execute($sqicd10, array($regpid));

            $mulai_icd = $br_icd = $diagnosa_ok = '';
            while (!$rsicd10->EOF)
            {
              if ($mulai_icd) $br_icd = "\n";

              $is_utama = $rsicd10->fields['is_utama'] == 't' ? 'Utama' : 'Tambahan';
              $diagnosa_ok .= $br_icd.$is_utama.' : '.$rsicd10->fields['kode'].' '.$rsicd10->fields['nama'];
              $mulai_icd = true;

              $rsicd10->MoveNext();
            }
          }
          else
          {
            $ooid = $rso->fields['ooid'];
            $doc_op = $rso->fields['doc_op'];
            $lama_ok = $rso->fields['estimasi_waktu'];
            $tgl_op = date('d-m-Y', strtotime($rso->fields['tgl_operasi']));
            $jam_op = date('H:i', strtotime($rso->fields['tgl_operasi']));
            $use_type = $rso->fields['use_type'];
            $oaid = $rso->fields['jenis_anestesi'];
            $berat_badan = $rso->fields['berat_badan'];
            $riwayat_penyakit = $rso->fields['riwayat_penyakit'];
            $orrid = $rso->fields['orrid'];
            $def_hcid = $rso->fields['hcid'];
            $diagnosa_ok = $rso->fields['log_operasi'];
            $program_ok = $rso->fields['program_ok'];
            $tensi_suhu = $rso->fields['tensi_suhu'];
            $spo = $rso->fields['spo'];
          }
        }
      }

      $q_lab = "(SELECT '' as nama,'null' as pid ) UNION(SELECT b.nama as nama,(b.pid)::TEXT as pid 
              FROM doctor_dept a,list_dokter b  
              WHERE a.did=15 AND b.empid=a.empid AND b.is_dead='f' AND b.is_discharged='f')
              ORDER BY nama";
      $r_lab = $base->db->Execute($q_lab);
      $CBDOK_LAB = $r_lab->getMenu2('lab_tester_id','',true,false,$size=0, ' id="lab_tester_id" class="input-sm"');

      $q_rad = "SELECT a.name_real AS doctor,a.pid
                FROM person a 
                  INNER JOIN emp b ON a.pid=b.pid 
                  INNER JOIN doctor_dept c ON b.empid=c.empid
                WHERE a.is_doctor='t' AND b.is_discharged='f' 
                  AND a.is_dead='f'
                  AND c.did IN (SELECT did FROM department WHERE LOWER(dept_code)='rad') 
                ORDER BY a.name_real";
      $r_rad = $base->dbQuery($q_rad);
      $CBDOK_RAD = $r_rad->getMenu2('rad_tester_id','',true,false,$size=0, ' id="rad_tester_id" class="input-sm"');
      
      $dok_tdk   = $base->dbQuery("SELECT nama,pid FROM list_dokter_perawat WHERE is_discharged IS NOT TRUE AND is_dead IS NOT TRUE");  
      $CBDOK_TDK = $dok_tdk->getMenu2('doc_id',$rs_info->fields['doctor_id'],true,false,0,'class="input-sm" id="tdk_doc_id"');

      #get did pasien
      $did_pasien = $base->dbgetone("SELECT current_dept_nr FROM regpatient WHERE regpid =".$regpid);
      $did_tdk    = $base->dbGetone("SELECT did FROM department where dept_code = 'poli_tdk'");
      #end did pasien

      if($did_tdk)
        $did_pasien .= ",".$did_tdk;

      // 16 Mei 2018 (pas gajian)
      // omni: jika pasien rawat inap, default did nya ke tindakan rawat inap
      if($rs_info->fields['is_inpatient']=='t') $did_pasien = $base->dbGetOne("SELECT did FROM department WHERE dept_code='t_perawatan'");

      $q_did = "SELECT c.name_short,c.did 
                FROM poly_tdk_list a
                  INNER JOIN poly_tdk_list_sub BBB ON a.ptiid=BBB.ptiid
                  INNER JOIN poly_tdk_sub b ON BBB.ptsid=b.ptsid
                  INNER JOIN department c ON  c.did=b.did AND ((c.did = 27 OR c.is_dept_list <> '3') AND c.dept_type ='0')
                WHERE c.is_del <> 't' 
                AND c.did in ($did_pasien)
                GROUP BY c.did,c.name_short ORDER BY c.name_short ASC";
      //echo "<pre>$q_did</pre>";
      $r_did  = $base->dbquery($q_did);
      $CBDID  = $r_did->getMenu2('tdk_did',$rs_info->fields['current_dept_nr'],true,false,$size=0, ' id="tdk_did" class="input-sm selectpicker" data-size="5"');

      # ini untuk kebutuhan konsul
      $this->P['tgl'] = $tgl;
      $CBDOKAV = $this->sub_getJadwalDokterByTgl($base);

      $sqlr = "SELECT room_name, orrid FROM or_room ORDER BY orrid";
      $rsr = $base->dbQuery($sqlr);

      $sqlut = "SELECT UPPER(utname), utid FROM use_type ORDER BY utname ASC";
      $rsut = $base->dbQuery($sqlut);

      $sqlc = "SELECT class_name, hcid FROM hotel_class WHERE is_delete = 'f' AND is_aktif = 't' ORDER BY urutan";

      $cek_hcid = $base->db->GetOne("SELECT a.hcid FROM vhotel_allbed a, regpatient b WHERE a.hbid = b.current_bed_nr AND b.regpid = ".$regpid);
      if ($cek_hcid == '46')
        $sqlc = "SELECT class_name, hcid FROM hotel_class WHERE hcid = ".$def_hcid;

      $rsc = $base->dbQuery($sqlc);

      $sql_doc_op = "SELECT a.nama AS dokter, a.pid FROM list_dokter a, doctor_dept b WHERE a.empid = b.empid AND b.did NOT IN (0) GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
      $rs_doc_op = $base->dbQuery($sql_doc_op);

      $sqlja = "SELECT oa_name, oaid FROM or_anastesi ORDER BY oa_name";
      $rsja = $base->dbQuery($sqlja);

      $tpl->assign(array(
        'RELPATH'                         => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'from'                            => $from,
        'idx'                             => $idx,
        'REGPID'                          => $regpid,
        'PID'                             => $pid,
        'CBDOK_LAB'                       => $CBDOK_LAB,
        'CBDOK_RAD'                       => $CBDOK_RAD,
        'CBDOK_TDK'                       => $CBDOK_TDK,
        'CBDID'                           => $CBDID,
        'CBDOKAV'                         => $CBDOKAV,
        'NOW'                             => date('d M Y'),
        'tab_disp_medical_support_block'  => $tab_disp_medical_support_block,
        'tab_disp_medical_support_none'   => $tab_disp_medical_support_none,
        'DIAGNOSIS'                       => $diag,
        'VRUANG'                          => $rsr->GetMenu2('orrid', $orrid, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="orrid"'),
        'VUSE_TYPE'                       => $rsut->GetMenu2('use_type', $use_type, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="use_type"'),
        'VKELAS'                          => $rsc->GetMenu2('hcid', $def_hcid, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="hcid"'),
        'VDOC_OP'                         => $rs_doc_op->getMenu2('doc_op', $doc_op, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="doc_op"'),
        'VJENIS_ANAS'                     => $rsja->getMenu2('oaid', $oaid, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="oaid"'),
        'VOOID'                           => $ooid,
        'VLAMA_OK'                        => $lama_ok,
        'VTGL_OP'                         => $tgl_op,
        'VJAM_OP'                         => $jam_op,
        'VBERAT_BADAN'                    => $berat_badan,
        'VRIWAYAT_PENYAKIT'               => $riwayat_penyakit,
        'VDIAG_OK'                        => $diagnosa_ok,
        'VTDK_OK'                         => $program_ok,
        'VTENSI_SUHU'                     => $tensi_suhu,
        'VCHK_SPO1'                       => $spo == 1 ? 'checked=""' : '',
        'VCHK_SPO0'                       => $spo == 0 ? 'checked=""' : '',

        'VORVKID'                         => $orvkid,
        'VTGL_VK'                         => $tgl_vk,
        'VJAM_VK'                         => $jam_vk,
      ));

      # set javascript variable
      echo "<script>var module = '".$mdl."'; var _JWT = '".create_token()."'; var _FROM = '".$from."'; REGPID = ".$regpid.";</script>";

  		$tpl->echoParsedPage();
  	}

    function sub_getJadwalDokterByTgl($base)
    {
      $tgl  = $this->get_var('tgl', date('d-m-Y'));
      $ajax = $this->get_var('ajax', false);

      $weekday  = date('w', strtotime($tgl));
      $n_hour   = date('H');
      $n_minute = date('i');
      $s_dok_av = "SELECT COALESCE(a.dsid, c.dsid_change) as dsid
                    , get_name(COALESCE(a.pid, c.pid_change)) || ' (' || LPAD(a.start_hour::text, 2, '0') || '.00 - ' || LPAD(a.end_hour::text, 2, '0') || '.00) ' as doc
                    , b.name_formal as dept
                   FROM doctor_schedule a
                    INNER JOIN emp y ON y.pid = a.pid AND y.is_discharged IS NOT TRUE
                    INNER JOIN department b ON b.did = a.did
                    LEFT JOIN (SELECT x.dsid_change, x.pid_change, x.pid, x.mulai, x.akhir
                               FROM doctor_unschedule x
                               WHERE DATE(NOW()) BETWEEN DATE(x.mulai) AND DATE(x.akhir)
                              ) c ON c.pid = a.pid AND DATE_PART('hour',c.mulai)::int <= a.start_hour::int AND DATE_PART('hour',c.akhir)::int >= a.start_hour::int
                   WHERE a.weekday = $weekday
                    AND ( ((a.end_hour + 24) = $n_hour AND a.end_minute >= $n_minute) OR (a.end_hour + 24) > $n_hour )
                   ORDER BY b.name_formal, get_name(COALESCE(a.pid, c.pid_change)) || ' (' || LPAD(a.start_hour::text, 2, '0') || '.00 - ' || LPAD(a.end_hour::text, 2, '0') || '.00) '";
      $r_dok_av = $base->dbQuery($s_dok_av);

      $p_dept   = '';
      $CBDOKAV  = '<select name="konsul_dsid" id="konsul_dsid" class="input-sm" multiple>';
      while( !$r_dok_av->EOF )
      {
        if ( $p_dept != $r_dok_av->fields['dept'] )
          $CBDOKAV .= '<optgroup label="'.$r_dok_av->fields['dept'].'">';

        $CBDOKAV .= '<option value="'.$r_dok_av->fields['dsid'].'"> '.$r_dok_av->fields['doc'].' </option>';

        $p_dept = $r_dok_av->fields['dept'];

        $r_dok_av->moveNext();
      }
      $CBDOKAV .= '</select> <i></i>';

      if ( $ajax )
        die(json_encode(array('success'=>true, 'data'=>$CBDOKAV)));
      else
        return $CBDOKAV;
    }

    function sub_apiGetParamRad($base)
    {
      # validate_token();
      $param    = strtolower($this->get_var('param'));
      $regpid   = @intval($this->get_var('regpid'));
      $hcid     = $this->get_patient_hcid($base, $regpid);
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

      $q = "SELECT b.rsid as id, COALESCE(a.rad_group_name,'Undefined') || ' : ' || b.jenis_periksa as value
                  ,(SELECT d.tarif_khusus 
                    FROM radiologi_tarif d 
                    WHERE d.rsid = b.rsid AND d.hcid = $hcid AND d.fgid = $fgid AND d.periode_start <= '$periode' AND d.is_active IS TRUE 
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif
            FROM radiologi_group a
              INNER JOIN radiologi_setup b ON b.rgrid = a.rgrid
            WHERE b.is_active IS TRUE AND (LOWER(a.rad_group_name) LIKE '%$param%' OR LOWER(b.jenis_periksa) LIKE '%$param%')
            ORDER BY COALESCE(a.rad_group_name,'Undefined') || ' : ' || b.jenis_periksa";
      $q = "SELECT x.id, x.value FROM ($q) x WHERE COALESCE(x.tarif, 0) > 0 ORDER BY x.value";
      $r = $base->db->Execute($q);

      $data = array();

      while( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      die(json_encode($data));
    }

    function sub_apiGetParamLab($base)
    {
      # $base->db->debug = true;
      # validate_token();
      $param = '%' . strtolower($this->get_var('param')) . '%';
      if ($param == '%%') $param = '%' . $this->get_var('q') . '%';

      $regpid   = @intval($this->get_var('regpid'));
      $hcid     = $this->get_patient_hcid($base, $regpid);
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

      $q = "SELECT b.lpid as id, COALESCE(a.lpgrname,'Undefined') || ' : ' || b.lpname as value
                  ,(SELECT d.tarif 
                    FROM laboratory_tarif d 
                    WHERE d.lpid = b.lpid AND d.periode_start <= '$periode' AND d.is_active IS TRUE AND d.hcid = $hcid AND d.fgid = $fgid
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif
            FROM lab_paramgroup a
              INNER JOIN laboratory_param b ON b.lpgid = a.lpgid
            WHERE b.is_active IS TRUE AND (LOWER(a.lpgrname) LIKE '$param' OR LOWER(b.lpname) LIKE '$param')
            ORDER BY COALESCE(a.lpgrname,'Undefined') || ' : ' || b.lpname";
      $q = "SELECT x.id, x.value FROM ($q) x WHERE COALESCE(x.tarif,0) > 0 ORDER BY x.value";
      $r = $base->db->Execute($q);

      $data = array();

      while( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      if ($this->get_var('q') == '')
        die(json_encode($data));
      else //versi lama
      {
        foreach ($data as $k=>$v) 
        {
          echo $v['value'] . '|' . $v['id'] . "\n";
        }
        exit;
      }

    }

    function sub_apiGetParamHemo($base)
    {
      # validate_token();
      $param = strtolower($this->get_var('param'));
      $param = '%' . $this->get_var('param') . '%';
      if ($param == '%%') $param = '%' . $this->get_var('q') . '%';
      $q = "SELECT a.ptiid as id, a.tdkname as value
            FROM poly_tdk_list a, poly_tdk_list_sub aa, poly_tdk_sub b
            WHERE a.ptiid = aa.ptiid AND aa.ptsid = b.ptsid and b.did = 81 AND a.is_del <> 't' AND LOWER(a.tdkname) LIKE ?
            ORDER BY LOWER(a.tdkname)";

      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $r = $base->db->Execute($q, array($param));
      $data = array();

      while( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      if ($this->get_var('q') == '')
        die(json_encode($data));
      else //versi lama
      {
        foreach ($data as $k=>$v) 
        {
          echo $v['value'] . '|' . $v['id'] . "\n";
        }
        exit;
      }

    }

    function sub_apiGetParamRehab($base)
    {
      # validate_token();
      $param = strtolower($this->get_var('param'));
      $param = '%' . $this->get_var('param') . '%';
      if ($param == '%%') $param = '%' . $this->get_var('q') . '%';
      $q = "SELECT a.ptiid as id, a.tdkname as value
            FROM poly_tdk_list a, poly_tdk_list_sub aa, poly_tdk_sub b
            WHERE a.ptiid = aa.ptiid AND aa.ptsid = b.ptsid and b.did = 251 AND a.is_del <> 't' AND LOWER(a.tdkname) LIKE ?
            ORDER BY LOWER(a.tdkname)";
      //echo "<pre>$q</pre>";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $r = $base->db->Execute($q, array($param));
      $data = array();

      while( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      if ($this->get_var('q') == '') {
        header("Content-type:application/json");
        die(json_encode($data));
      }      
      else //versi lama
      {
        foreach ($data as $k=>$v) 
        {
          echo $v['value'] . '|' . $v['id'] . "\n";
        }
        exit;
      }

    }

    function sub_apiGetParamProcedure($base)
  	{
      // $base->db->debug = true;
  		// validate_token();
  		$param    = strtolower($this->get_var('param'));
      $did      = @intval($this->get_var('did'));
      $regpid   = @intval($this->get_var('regpid'));
      $doc_id   = @intval($this->get_var('doc_id'));
      $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
      if( $ttid == '' || $doc_id == 0 ) $ttid = 1;
      $hcid     = $this->get_patient_hcid($base, $regpid);
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

      $q = "SELECT a.ptiid as id, x.name_formal || ' : ' || a.tdkname as value
                  ,(SELECT d.tarif_tdk 
                    FROM poly_tdk_tarif d 
                    WHERE d.ptiid = a.ptiid AND d.periode_start <= '$periode' AND d.is_active IS TRUE AND d.hcid = $hcid AND d.fgid = $fgid AND d.ttid = $ttid 
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif
            FROM poly_tdk_list a
              INNER JOIN poly_tdk_list_sub c ON (c.ptiid = a.ptiid)
              INNER JOIN (SELECT * FROM poly_tdk_sub b INNER JOIN department c ON c.did = b.did WHERE b.did = $did) x ON x.ptsid = c.ptsid
            WHERE a.is_del IS FALSE AND LOWER(a.tdkcode||a.tdkname) LIKE LOWER('%$param%')
            ORDER BY x.name_formal || ' : ' || a.tdkname";
      $q = "SELECT x.id, x.value FROM ($q) x WHERE COALESCE(x.tarif,0) > 0 ORDER BY x.value";
  		$r = $base->db->Execute($q);

  		$data = array();

  		while( !$r->EOF )
  		{
  			$data[] = $r->fields;
  			$r->moveNext();
  		}

  		die(json_encode($data));
  	}

    function sub_apiGetParamEquipment($base)
    {
      // $base->db->debug = true;
      // validate_token();
      $param    = strtolower($this->get_var('param'));      
      $regpid   = @intval($this->get_var('regpid'));
      $hcid     = $this->get_patient_hcid($base, $regpid);
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

      $q = "SELECT b.longname as value, b.eqid as id,
                    (SELECT a.tarif_khusus 
                      FROM equipment_tarif a
                      WHERE a.hcid=$hcid AND a.fgid=$fgid AND a.eqid=b.eqid AND 
                          periode_start <= '".$periode."' AND is_active ='t' AND a.tarif_khusus > 0 
                      ORDER BY a.periode_start DESC LIMIT 1) as tarif
            FROM equipment b WHERE LOWER(b.longname) LIKE LOWER('%$param%') ORDER BY b.longname";
      $q = "SELECT x.id, x.value FROM ($q) x WHERE COALESCE(x.tarif,0) > 0 ORDER BY x.value";
      $r = $base->db->Execute($q);

      $data = array();
      while( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      header("Content-type:application/json");
      die(json_encode($data));
    }

    function sub_apiGetLabGroupDisease($base)
    {
      # validate_token();

      $q = "SELECT a.name, a.lgdid, substring(a.ltpid from 2) as ids, b.name_formal as dept
            FROM lab_group_deases a
              INNER JOIN department b ON b.did = a.did
            WHERE a.is_delete IS NOT TRUE
            ORDER BY b.name_formal  , a.name";
      $r = $base->db->Execute($q);

      $data = array();
      $detail = array();
      $ret = array();

      $pdept = '';

      while ( !$r->EOF )
      {
        $spl = explode(';', $r->fields['ids']);
        $names = array();
        if ( count($spl) > 0 )
        {
          for ( $i = 0; $i < count($spl); $i++ )
          {
            $name = $base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid = ".$spl[$i]);
            array_push($names, $name);
          }
        }

        $detail[] = array(
          'name'  => $r->fields['name'],
          'lgdid' => $r->fields['lgdid'],
          'ids'   => $r->fields['ids'],
          'names' => implode(';', $names)
        );

        $pdept = $r->fields['dept'];

        $r->moveNext();

        if ( $pdept != '' && $pdept != $r->fields['dept'] ) {
          $data[] = array(
            'dept'    => $pdept,
            'detail'  => $detail
          );
          $detail = array();
        }
      }

      if ( count($data) > 0 )
      {
        $ret['GroupDisease'] = $data;
      }

      die(json_encode($ret));
    }

    function sub_apiSaveSessionSOAP($base)
    {
      # $base->db->debug = true;
      # validate_token();
      $data   = $this->get_var('data');
      $regpid = $this->get_var('regpid');
      $user   = $this->S['userdata']->pid;

      if ( $data )
      {
        $_SESSION['SOAP'][$regpid][$user] = $data;
        die(json_encode(array('success' => true)));
      }

    }

    function sub_apiClearSessionSOAP($base)
    {
      # $base->db->debug = true;
      # validate_token();
      $regpid = $this->get_var('regpid');
      $user   = $this->S['userdata']->pid;

      if ( $regpid ) {
        unset($_SESSION['SOAP'][$regpid][$user]);
        die(json_encode(array('success'=>true,'msg'=>'berhasil hapus session SOAP')));
      } else {
        die(json_encode(array('success'=>false,'msg'=>'gagal hapus session SOAP')));
      }
    }

    function sub_apiGetSessionSOAP($base)
    {
      # validate_token();
      $regpid = $this->get_var('regpid');
      $user   = $this->S['userdata']->pid;
      
      if ( !$regpid )
        die(json_encode(array('success'=>false, 'msg'=>'REGPID cannot be NULL')));
      else
        die(json_encode(array('success'=>true, 'data'=>json_encode($this->S['SOAP'][$regpid][$user]))));
    }

    function sub_apiGetDidByName($base)
    {
      $name = strtolower($this->get_var('name'));
      $did = null;
      if ( $name )
      {
        $did = $base->dbGetOne("SELECT did FROM department WHERE LOWER(name_formal) = '$name'");
      }

      die(json_encode(array('success'=>true,'did'=>$did)));
    }

    function sub_getDataAlergi($base)
    {
      $pid    = @intval($this->get_var('pid'));
      $limit  = $this->get_var('limit',5);

      if ( !$pid ) die(json_encode(array('success'=>false,'msg'=>'pid kosong')));

      $q = "SELECT tipe, data, TO_CHAR(entry_time, 'DD Month YYYY') as tgl
              , severity, nature_of_reaction, palid
            FROM patient_alergi 
            WHERE pid = $pid 
            ORDER BY entry_time DESC";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        die(json_encode(array('success'=>false, 'msg'=>'tidak ada data')));

      $data = array();

      while( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      die(json_encode(array('success'=>true, 'data'=>$data)));

    }

    function sub_apiSaveAlergi($base)
    {
      # $base->db->debug = true;

      $regpid = @intval($this->get_var('regpid'));

      if ( !$regpid ) die(json_encode(array('success'=>false, 'msg'=>'regpid kosong')));

      $pid       = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $ids       = $this->get_var('id');
      $severitys = $this->get_var('severity');
      $nors      = $this->get_var('nor');
      $texts     = $this->get_var('text');
      $entry_by  = $this->S['userdata']->pid;

      $base->db->beginTrans();

      foreach ($ids as $id)
      {
        $data     = $texts[$id];
        $nor      = $nors[$id];
        $severity = $severitys[$id];
        $tipe     = strpos($texts[$id], 'Other') === false ? 1 : 2;

        # insert ke tabel baru
        $q = "INSERT INTO patient_alergi(pid, regpid, data, severity, nature_of_reaction, tipe, entry_by) VALUES($pid, $regpid, '$data', $severity, '$nor', $tipe, $entry_by)";
        $ok = $base->dbQuery($q);

        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert patient_alergi')));
        }
      }

      if ( $base->db->debug )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'DEBUG')));
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'berhasil insert patient_alergi')));
    }

    function sub_getDataVitalSigns($base)
    {
      $pid    = @intval($this->get_var('pid'));
      $limit  = $this->get_var('limit',5);

      if ( !$pid ) die(json_encode(array('success'=>false,'msg'=>'pid kosong')));

      $q = "SELECT bp, bp_diastolik, rr, pr, temperature, weight, height, bmi, TO_CHAR(entry_time, 'DD Mon YYYY HH24:MI') as tgl, pvsid as id
            FROM patient_vital_signs
            WHERE pid = $pid 
            ORDER BY entry_time DESC LIMIT $limit";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        die(json_encode(array('success'=>false, 'msg'=>'tidak ada data')));

      $data = array();

      while( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      die(json_encode(array('success'=>true, 'data'=>$data)));
    }

    function sub_getDataImgTemps($base)/*{{{*/
    {
       $regpid = $this->get_var('regpid');

       $img = $base->dbGetone("SELECT other_notes FROM temp_soap_data WHERE tipe='img' AND regpid = '".$regpid."'");

       if($img!='')
       {
        die(json_encode(array('success'=>true, 'data'=>$img)));
       }
       else
       {
        die(json_encode(array('success'=>true, 'data'=>'1')));
       }

    }/*}}}*/

    function sub_apiSaveVitalSigns($base)
    {
      # $base->db->debug = true;

      $regpid = @intval($this->get_var('regpid'));

      if ( !$regpid ) die(json_encode(array('success'=>false, 'msg'=>'regpid kosong')));

      $pid          = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $bp           = $this->get_var('bp','');
      $bp_diastolik = $this->get_var('bp_diastolik','');
      $rr           = $this->get_var('rr','');
      $pr           = $this->get_var('pr','');
      $temperature  = $this->get_var('temperature','');
      $weight       = $this->get_var('weight','');
      $height       = $this->get_var('height','');
      $bmi          = $this->get_var('bmi','');
      $entry_by     = $this->S['userdata']->pid;

      if ( intval($weight) > 0 )
        $weight = $weight / 1000;

      $base->db->beginTrans();

      $q = "INSERT INTO patient_vital_signs(pid, regpid, bp, bp_diastolik, rr, pr, temperature, weight, height, bmi, entry_by)
                                     VALUES($pid, $regpid, '$bp', '$bp_diastolik', '$rr', '$pr', '$temperature', '$weight', '$height', '$bmi', $entry_by)";
      $ok = $base->dbQuery($q);

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'gagal insert patient_vital_signs')));
      }

      if ( $base->db->debug )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'DEBUG')));
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'berhasil insert patient_vital_signs')));
    }

    function sub_getDataIcd($base)
    {
      $regpid = @intval($this->get_var('regpid'));
      $limit  = $this->get_var('limit',5);

      if ( !$regpid ) die(json_encode(array('success'=>false,'msg'=>'regpid kosong')));

      $q = "SELECT b.kode || ' ' || b.nama as nama, CASE WHEN a.is_utama = 't' THEN 'Utama' ELSE 'Tambahan' END as is_utama
            FROM patient_icd a INNER JOIN icd10 b ON b.icdid = a.icdid
            WHERE a.regpid = $regpid 
            ORDER BY b.nama";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        die(json_encode(array('success'=>false, 'msg'=>'tidak ada data')));

      $data = array();

      while( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      die(json_encode(array('success'=>true, 'data'=>$data)));

    }

    function sub_apiSaveIcd($base)
    {
      # $base->db->debug = true;

      $regpid = @intval($this->get_var('regpid'));

      if ( !$regpid ) die(json_encode(array('success'=>false, 'msg'=>'regpid kosong')));

      $pid       = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $ids       = $this->get_var('id');
      $Utamas    = $this->get_var('utama');
      $user      = $this->S['userdata']->pid;

      $sqp = "SELECT DATE_PART('year', AGE(a.date_birth)) as umur
                    , DATE_PART('month', AGE(a.date_birth)) as umur_bln
                    , DATE_PART('day', AGE(a.date_birth)) as umur_hari 
              FROM person a
              WHERE a.pid = $pid";
      $rp = $base->dbQuery($sqp);

      $umur       = ($rp->fields['umur']) ? $rp->fields['umur'] : 0;
      $umur_bln   = ($rp->fields['umur_bln']) ? $rp->fields['umur_bln'] : date('m');
      $umur_hari  = ($rp->fields['umur_hari']) ? $rp->fields['umur_hari'] : date('d');

      $base->db->beginTrans();

      $ok = true;

      foreach ($ids as $id)
      {
        $is_utama = $Utamas[$id];
        $q = "INSERT INTO patient_icd(regpid, icdid, is_utama, create_time, create_id, umur, umur_bln, umur_hari) 
                            VALUES($regpid, $id, '$is_utama', 'NOW()', $user, $umur, $umur_bln, $umur_hari)";
        $ok = $base->dbQuery($q);

        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert patient_icd')));
        }
      }

      if ( $base->db->debug )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'DEBUG')));
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'berhasil insert patient_icd')));
    }

    function sub_apiSaveKonsul($base)
    {
      # $base->db->debug = true;

      $regpid     = @intval($this->get_var('regpid'));

      if ( !$regpid ) die(json_encode(array('success'=>false, 'msg'=>'regpid kosong')));

      $tipe       = $this->get_var('tipe_regis');
      $tgl_konsul = $this->get_var('tgl_konsul', date('d-m-Y'));
      $dsid       = $this->get_var('konsul_dsid');
      $d_perujuk  = $this->get_var('diagnosa_perujuk');
      $catatan    = $this->get_var('catatan','');
      $pid        = @intval($base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid"));

      $base->db->beginTrans();    

      # cek doble registrasi yang sudah ke rawat inap
      $sql_ri = $base->dbGetOne("SELECT 'ada' FROM regpatient WHERE pid=".$pid." AND current_dept_nr='5' AND is_discharged='f' ORDER BY reg_date DESC limit 1");
      
      if ( $sql_ri != '' )
        die(json_encode(array('success'=>false, 'msg'=>'Pasien telah terdaftar di rawat inap')));
  
      $ref_dr     = "Dalam R.S.";
      $ref_name   = "";
      $ref_ind_per= "";
      $ref_addr   = "";
      $rdid       = NULL;
      $ref_int_dr = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");

      $doctor_id  = $base->dbGetOne("SELECT pid FROM doctor_schedule WHERE dsid = $dsid");
      $newregpid  = $base->dbGetOne("SELECT NEXTVAL('regpatient_regpid_seq')");

      $record = array();

      if ( $tipe == 'now' )
      {
        $sql_info = "SELECT * FROM regpatient WHERE regpid = $regpid";
        $rs_info  = $base->dbquery($sql_info);

        $record['regpid']                     = $newregpid;
        $record['doctor_id']                  = $doctor_id;
        $record['pid']                        = $pid;
        $record['is_inpatient']               = 'f';
        $record['is_icu']                     = 'f';
        $record['is_discharged']              = 'f';
        $record['is_in_dept']                 = 'f';
        $record['create_time']                = "now()";
        $record['create_id']                  = $this->S['userdata']->pid;
        $record['dsid']                       = $dsid;
        $record['referrer_name']              = $ref_name;
        $record['referrer_individu_perujuk']  = $ref_ind_per;
        $record['referrer_address']           = $ref_addr;
        $record['referrer_internal_dr']       = $ref_int_dr;
        $record['reg_procedure']              = 'Unit Rawat Jalan';
        $record['referrer_dr']                = $ref_dr;
        $record['rdid']                       = $rdid;
        $record['current_dept_nr']            = $base->dbGetOne("SELECT did FROM doctor_schedule WHERE dsid = $dsid");
        $record['modify_id']                  = $this->S['userdata']->pid;
        $record['modify_time']                = 'NOW()';
        $record['referrer_notes']             = $d_perujuk;
        $record['financial_class_nr']         = $rs_info->fields['financial_class_nr'];
        $record['insurance_class_nr']         = $rs_info->fields['insurance_class_nr'];
        $record['ifirm_id']                   = $rs_info->fields['ifirm_id'];
        $record['firm_member']                = $rs_info->fields['firm_member'];
        $record['bagian']                     = $rs_info->fields['bagian'];
        $record['subgroup']                   = $rs_info->fields['subgroup'];
        $record['nopeg']                      = $rs_info->fields['nopeg'];
        $record['nama_pegawai']               = $rs_info->fields['nama_pegawai'];
        $record['hub_pegawai']                = $rs_info->fields['hub_pegawai'];
        $record['fgid']                       = $rs_info->fields['fgid'];
        $record['is_perjanjian']              = $rs_info->fields['is_perjanjian'];
        $record['no_sep']                     = $rs_info->fields['no_sep'];
        $record['tgl_sep']                    = $rs_info->fields['tgl_sep'];
        $record['kode_provider']              = $rs_info->fields['kode_provider'];
        $record['nama_provider']              = $rs_info->fields['nama_provider'];
        $record['alamat_provider']            = $rs_info->fields['alamat_provider'];
        $record['reg_date']                   = "now()";
        $record['kartu_pasien']               = 'f';
        $record['bebas_biaya_reg']            = 't';
        $record['surat_rujukan']              = 'f';
        $record['catatan_tambahan']           = $catatan;

        $lock_sql = "SELECT * FROM regpatient_sequence WHERE doc_id = $doctor_id AND dsid = $dsid AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = DATE(NOW()) FOR UPDATE";
        $base->dbQuery($lock_sql);

        /* s: que reg */   
        $que = $this->_quereg($base, $dsid, date('d'), date('m'), date('Y'), 'f', 0);
        $urutan = $que['quereg'];
        /* e : que reg */

        $record['urutan']           = $urutan;
        $record['no_urut']          = $urutan;
        $record['status']           = $urutan;    
        $record['waktu_periksa']    = $que['waktu_periksa'];
            
        $sql = "SELECT * FROM regpatient WHERE regpid=-1";
        $rs  = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$record);
        $ok  = $base->dbQuery($sql);

        if ( $base->db->debug )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'DEBUG')));
        }

        if ( $ok )
        {
          $base->db->commitTrans();
          die(json_encode(array('success'=>true, 'msg'=>'Data konsul pasien berhasil disimpan')));
        }
        else
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Data konsul pasien GAGAL disimpan')));
        }
      }
      else
      {
        $p_info = $base->dbQuery("SELECT * FROM person WHERE pid = $pid");

        /* s: que reg */   
        $que = $this->_quereg($base, $dsid, date('d'), date('m'), date('Y'), 't', 0);
        $urutan = $que['quereg'];
        /* e : que reg */

        $record['peid']           = $base->dbGetOne("SELECT NEXTVAL('perjanjian_peid_seq')");
        $record['pid']            = $pid;
        $record['nama']           = $p_info->fields['name_real'];
        $record['alamat']         = $p_info->fields['addr_str1'];
        $record['telp_kantor']    = $p_info->fields['office_ph_nr'];
        $record['birth_place']    = $p_info->fields['birth_place'];
        $record['date_birth']     = $p_info->fields['date_birth'];
        $record['nama_kantor']    = $p_info->fields['nopeg'];
        $record['did']            = $base->dbGetOne("SELECT did FROM doctor_schedule WHERE dsid = $dsid");
        $record['doctor_id']      = $base->dbGetOne("SELECT pid FROM doctor_schedule WHERE dsid = $dsid");
        $record['telp']           = $p_info->fields['ph_nr'];
        $record['create_id']      = $this->S['userdata']->pid;
        $record['dsid']           = $dsid;
        $record['sex']            = $p_info->fields['sex'];
        $record['notes']          = 'Pasien Kontrol Dari Tanggal : ' . $tgl_konsul . ', ' . $d_perujuk;
        $record['urutan']         = $urutan;
        $record['tipe_janji']     = 0;
        $record['tgl_janji']      = $tgl_konsul;
        $record['catatan_tambahan']      = $catatan;

        $sql  = "SELECT * FROM perjanjian WHERE 1 = 2";
        $rs   = $base->dbquery($sql);
        $sqli = $base->db->getInsertSQL($rs,$record);
        $ok   = $base->dbQuery($sqli);

        if ( $base->db->debug )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'DEBUG')));
        }

        if ( $ok )
        {
          $base->db->commitTrans();
          die(json_encode(array('success'=>true, 'msg'=>'Data kontrol pasien berhasil disimpan')));
        }
        else
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Data kontrol GAGAL disimpan')));
        }
      }

    }

    function sub_apiGetParamOperation ($base)
    {
      // validate_token();

      // $base->db->debug = true;

      $param = strtolower($this->get_var('param'));
      $regpid = @intval($this->get_var('regpid'));

      $q = "SELECT a.otdkid AS id, a.tdkname AS value
            FROM or_tindakan a
            WHERE a.is_active = 't' AND LOWER(a.tdkname) LIKE LOWER('%$param%')
            ORDER BY a.tdkname";
      $r = $base->db->Execute($q);

      $data = array();

      while( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      header("Content-type:application/json");
      die(json_encode($data));
    }

	}

	auto_exec(__FILE__);