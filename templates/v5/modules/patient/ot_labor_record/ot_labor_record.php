<?php

    # load class patient
    require_once('../patient.php');
    LoadClass('dateparse');

    class ot_labor_record extends patient
    {

        function __construct (&$base)
        {
            parent::__construct($base);
        }

        function run (&$base)
        {
            $submenu = $this->get_var('cmd');
            if (method_exists($this, "sub_$submenu") && (!eregi('run', $submenu)))
            {
                $func = "sub_$submenu";
                $this->$func($base);
            }
            else 
                $this->index($base);
        }

        function index (&$base)
        {
            $tpl = $base->_get_tpl('modules/patient/ot_labor_record/ot_labor_record.html');

            $pid = $this->get_var('pid');
            $regnum = $this->get_var('regnum');
            $regpid = $this->get_var('regpid');
            $mdl = $this->get_var('mdl', 'Operation');
            $jwt = create_token();
            $back = $this->get_var('back', '');
            $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];

            $is_bill = _getIsBill($base,$regpid);

            $sql = " SELECT did,lower(dept_code) as dept_code,name_formal,need_anastesi FROM department WHERE dept_type='1' AND is_dept_list='3' ORDER BY name_short";
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            $rs = $base->db->Execute($sql);

            # s : myTask : penunjang lainnya
            $tpl->defineDynamicBlock(array('dyn_tab_medical_support','dyn_div_medical_support'));
            $sql = " SELECT did,dept_code,name_formal FROM department WHERE dept_type='1' AND is_dept_list='3' ORDER BY name_short";
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            $rs = $base->db->Execute($sql);

            if($rs->EOF) $tpl->assign('dyn_tab_medical_support','');
            while(!$rs->EOF) {
              $tpl->assignDynamic('dyn_tab_medical_support', $rs->fields);
              $tpl->parseConcatDynamic('dyn_tab_medical_support');

              $tpl->assignDynamic('dyn_div_medical_support', array(
                'div_dept_code' => $rs->fields['dept_code'],
								'required_eswl' => ($rs->fields['dept_code'] == 'ESWL')? 'required-label' : '', 
              ));
              $tpl->parseConcatDynamic('dyn_div_medical_support');
              $rs->moveNext();
            }
            # e : myTask : penunjang lainnya

            $tpl->assign(array(
                'RELPATH'           => $realpath,
                'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),
                'PROFILE_HEADER'    => _getProfilePasientHeader($base, $pid, $regnum, $jwt, $regpid),
                'PID'               => $pid,
                'REGNUM'            => $regnum,
                'REGPID'            => $regpid,
                'MDL'               => $mdl,
                'JWT'               => $jwt,
                'BACK'              => $back,
                'randomId'          => uniqid('',true),
                'JS_COMMAND'        => ($this->get_var('openeyes') == "yes") ? "setTimeout(function() { $('#callView').click(); },2500);" : "",
                'HIDE_LDS_MALE'     => ($base->dbGetOne("SELECT sex FROM person WHERE pid = $pid") == 'm') ? 'style="display: none;"' : '',
            ));

            # set javascript variable
            echo "<script>
                    var _PATH = '".$realpath."';
                    var _JWT = '".$jwt."';
                    var _PID = '".$pid."';
                    var _MDL = '".$mdl."';
                    var _REGPID = '".$regpid."';
                    var _REGNUM = '".$regnum."';
                    var _ISBACK = '".$back."';
                    var _SID = '".MYSID."';
                    var _ISBILL = '".$is_bill."';
                  </script>";

            $tpl->echoParsedPage();
        }

        function sub_apiGetResultPatient ($base)
        {
            # untuk function api harus validasi token dulu
            // validate_token();

            $type = $this->get_var('type', 'Operation');
            switch ($type)
            {
                case 'Operation':
                    $this->_OperationData($base);
                    break;

                case 'Labor':
                    $this->_LaborData($base);
                    break;

                case 'All':
                    $this->_AllData($base);
                    break;

                case 'Rdt':
                    $this->_RadiotherapyData($base);
                    break;

                default:
                    $this->_MedicalSupportData($base, $type); /* myTask : penunjang lainnya */
                    break;
            }
        }

        /* myTask : penunjang lainnya */
        function _MedicalSupportData(&$base, $type)
        {
         //$base->db->debug = 1; 
          $dp = New DateParse;
          $pid = $this->get_var('pid');
          $regpid = $this->get_var('regpid');
          $regnum = $this->get_var('regnum');

          $type = $this->get_var('type', 'Operation');

          $osjid = $base->dbGetOne("SELECT osjid FROM or_sub_jenis WHERE code = '$type'");
          $approval_warning = "<span style=\"color: red;\">Terdapat perubahan jadwal saat approval!</span>\\b\\r";

          if ( !$osjid ) $osjid = 0;

          /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
          # untuk tab Cathlab (type=CL), join ke radiologi_order_mst (1 baris per header order)
          # supaya diketahui apakah order ini punya tindakan ber-flag PACS (romid ada isinya).
          # Endoskopi tidak di-bridge ke radiologi_order_mst -> romid selalu kosong utk tab ini,
          # tombol PACS/Ekspertise endoskopi digate dari has_pacs_flag/has_eksp_flag di bawah (bukan romid)
          $join_pacs_cl = '';
          $col_pacs_cl  = 'NULL::integer';
          if ( $type == 'CL' )
          {
              $join_pacs_cl = "LEFT JOIN radiologi_order_mst ro ON ro.no_photo = a.ooid AND ro.source = 'cathlab'";
              $col_pacs_cl  = 'ro.romid';
          }
          /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */

          $sql = "SELECT aa.*
                  FROM
                      (
                          SELECT a.ooid, a.regpid, a.doctor_id, a.tgl_operasi, a.tgl_selesai, a.hcid, a.orrid, a.tgl_bl,
                              b.room_name, 'f' AS is_perjanjian, get_name(a.create_id) AS user, a.log_operasi AS diagnosa_awal,
                              a.use_type AS tipe, d.sex AS gender, a.status_approve, get_name(a.approve_by) AS user_appv, a.approve_date
                              , (SELECT (CASE WHEN tgl_operasi <> tgl_operasi_orig
                                  THEN E'{$approval_warning}'
                                  ELSE ''
                                END)||approval_note FROM history_approval_ok
                                WHERE from_order = 'or_order' AND ooid = a.ooid ORDER BY haoid DESC LIMIT 1) AS approval_note
                              , {$col_pacs_cl} AS romid
                              , (SELECT bool_or(t.is_pacs = 't') FROM or_order_rencana_tdk r INNER JOIN or_tindakan t ON t.otdkid = r.otdkid WHERE r.ooid = a.ooid) AS has_pacs_flag
                              , (SELECT bool_or(t.is_ekspertise = 't') FROM or_order_rencana_tdk r INNER JOIN or_tindakan t ON t.otdkid = r.otdkid WHERE r.ooid = a.ooid) AS has_eksp_flag
                          FROM or_order a
                          {$join_pacs_cl}
                          , or_room b, regpatient c, person d
                          WHERE b.orrid = a.orrid AND c.regpid = a.regpid AND d.pid = c.pid AND a.osjid = $osjid

                          UNION ALL

                          SELECT x.povid AS ooid, z.regpid, x.doctor_id, x.tgl_operasi AS tgl_operasi, NULL AS tgl_selesai, NULL AS hcid,
                              x.orrid, NULL AS tgl_bl, y.room_name, 't' AS is_perjanjian, get_name(x.create_id) AS user, x.log_operasi AS diagnosa_awal,
                              NULL AS tipe, 'm' AS gender, NULL AS status_approve, NULL AS user_appv, NULL AS approve_date
                              , (SELECT (CASE WHEN tgl_operasi <> tgl_operasi_orig
                                  THEN E'{$approval_warning}'
                                  ELSE ''
                                END)||approval_note FROM history_approval_ok
                                WHERE from_order = 'perjanjian_ok_vk' AND ooid = x.povid ORDER BY haoid DESC LIMIT 1) AS approval_note
                              , NULL::integer AS romid
                              , NULL::boolean AS has_pacs_flag
                              , NULL::boolean AS has_eksp_flag
                          FROM perjanjian_ok_vk x, or_room y, perjanjian z
                          WHERE y.orrid = x.orrid AND z.peid = x.peid AND x.is_valid = FALSE

                          UNION ALL

                          SELECT x.poid AS ooid, x.regpid, x.dr_operator, x.tgl_operasi AS tgl_operasi, NULL AS tgl_selesai,
                              NULL AS hcid, x.orrid, NULL AS tgl_bl, y.room_name, 't' AS is_perjanjian, get_name(x.create_id) AS user,
                              x.diagnosa AS diagnosa_awal, NULL AS tipe, x.sex AS gender, NULL AS status_approve, NULL AS user_appv, NULL AS approve_date
                              , (SELECT (CASE WHEN tgl_operasi <> tgl_operasi_orig
                                  THEN E'{$approval_warning}'
                                  ELSE ''
                                END)||approval_note FROM history_approval_ok
                                WHERE from_order = 'perjanjian_operasi' AND ooid = x.poid ORDER BY haoid DESC LIMIT 1) AS approval_note
                              , NULL::integer AS romid
                              , NULL::boolean AS has_pacs_flag
                              , NULL::boolean AS has_eksp_flag
                          FROM perjanjian_operasi x, or_room y
                          WHERE y.orrid = x.orrid AND x.regpid IS NOT NULL AND (SELECT MAX(z.regpid) FROM or_order z WHERE z.regpid = x.regpid AND z.osjid = $osjid) IS NULL
                      ) aa
                  WHERE aa.regpid = ?
                  ORDER BY aa.ooid DESC";
          $base->dbsetMode(ADODB_FETCH_ASSOC);

          $rs = $base->db->Execute($sql, array($regpid));

          /* PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] START */
          // kolom Realisasi Tindakan: tindakan yg benar-benar dilakukan (Tindakan Operasi yang Dilakukan, or_order_tdk).
          // diambil sekali utk semua order pasien lalu dikelompokkan per ooid, supaya tidak query di dalam loop
          $realisasi_per_order = array();
          if ($type == 'CL' || $type == 'Endoscopy')
          {
              $sql_realisasi = "SELECT ot.ooid, tdk.tdkname
                      FROM or_order_tdk ot
                      INNER JOIN or_order oo ON oo.ooid = ot.ooid
                      INNER JOIN or_tindakan tdk ON tdk.otdkid = ot.otdkid
                      WHERE oo.regpid = ? AND oo.osjid = $osjid
                      ORDER BY ot.ootid";
              $rs_realisasi = $base->db->Execute($sql_realisasi, array($regpid));

              while ($rs_realisasi && !$rs_realisasi->EOF)
              {
                  $realisasi_per_order[$rs_realisasi->fields['ooid']][] = $rs_realisasi->fields['tdkname'];
                  $rs_realisasi->moveNext();
              }
          }
          /* PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] END */

          $data = array();
          $no = 1;
          while ( !$rs->EOF )
          {
              $tgl_operasi = $rs->fields['tgl_operasi'] != '' ? $dp->dbtstamp2stringlong($rs->fields['tgl_operasi']) : '';
              $tipe_operasi = $rs->fields['tipe'] != '' ? $base->dbGetOne("SELECT utname FROM use_type WHERE utid = ".$rs->fields['tipe']) : "";
              $approve_date = $rs->fields['approve_date'] != '' ? $dp->dbtstamp2stringlong($rs->fields['approve_date']) : '';

              /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
              // kolom Tindakan: daftar SEMUA tindakan yg diorder pada order ini (tanpa filter is_pacs/is_ekspertise),
              // khusus tab Cathlab & Endoskopi -- 1 order bisa punya lebih dari 1 tindakan
              $list_tindakan = '';
              if ($type == 'CL' || $type == 'Endoscopy')
              {
                  $sql_tdk = "SELECT ot.tdkname
                          FROM or_order_rencana_tdk ort
                          INNER JOIN or_tindakan ot ON ot.otdkid = ort.otdkid
                          WHERE ort.ooid = ".$rs->fields['ooid']."
                          ORDER BY ot.tdkname";
                  $rs_tdk = $base->dbQuery($sql_tdk);

                  $list_tindakan = "<ul style='list-style-type: square; padding-left: 15px; margin: 0;'>";
                  while (!$rs_tdk->EOF)
                  {
                      $list_tindakan .= '<li>'.$rs_tdk->fields['tdkname'].'</li>';
                      $rs_tdk->moveNext();
                  }
                  $list_tindakan .= '</ul>';
              }
              /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */

              /* PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] START */
              // baris perjanjian memakai id perjanjian di kolom ooid, jadi tidak boleh dicocokkan ke or_order_tdk
              $list_realisasi = '';
              if ($rs->fields['is_perjanjian'] == 'f' && isset($realisasi_per_order[$rs->fields['ooid']]))
              {
                  $list_realisasi = "<ul style='list-style-type: square; padding-left: 15px; margin: 0;'>";
                  foreach ($realisasi_per_order[$rs->fields['ooid']] as $nama_realisasi)
                  {
                      $list_realisasi .= '<li>'.$nama_realisasi.'</li>';
                  }
                  $list_realisasi .= '</ul>';
              }
              /* PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] END */

              $data[] = array(
                  /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START: tambah romid + flag pacs/ekspertise di akhir composite key */
                  $rs->fields['ooid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|'.$rs->fields['is_perjanjian'].'|'.$rs->fields['status_approve'].'|Operation|'.$rs->fields['romid'].'|'.$rs->fields['has_pacs_flag'].'|'.$rs->fields['has_eksp_flag'],
                  /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
                  $tgl_operasi,
                  /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
                  // kolom No. Order, disamakan persis dgn nomor yg tercetak di label:
                  // Cathlab (print_label_rad&from=cathlab) cetak romid dipad 6 digit tanpa huruf,
                  // Endoskopi (print_label_rdt) cetak 'E'+ooid dipad 6 digit
                  ($type == 'CL') ? ($rs->fields['romid'] != '' ? $this->get_admit_key($rs->fields['romid']) : '') : (($type == 'Endoscopy') ? 'E'.$this->get_admit_key($rs->fields['ooid']) : ''),
                  /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
                  /* PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] START */
                  $list_realisasi,
                  /* PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] END */
                  /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
                  $list_tindakan,
                  /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
                  ucfirst(strtolower($rs->fields['user'])),
                  $tipe_operasi,
                  $rs->fields['diagnosa_awal'],
                  ucfirst(strtolower($rs->fields['user_appv'])),
                  $approve_date,
                  nl2br($rs->fields['approval_note']),
                  ''
              );

              $rs->MoveNext();
          }

          header('Content-Type: application/json');
          die(json_encode($data));
        }

        function _OperationData (&$base) /*{{{*/
        {
            // validate_token();

            // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $dp = New DateParse;
            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');
            $approval_warning = "<span style=\"color: red;\">Terdapat perubahan jadwal saat approval!</span>\\b\\r";

            $sql = "SELECT aa.*
                    FROM
                        (
                            SELECT a.ooid, a.regpid, a.doctor_id, a.tgl_operasi, a.tgl_selesai, a.hcid, a.orrid, a.tgl_bl,
                                b.room_name, 'f' AS is_perjanjian, get_name(a.create_id) AS user, a.log_operasi AS diagnosa_awal,
                                a.use_type AS tipe, d.sex AS gender, a.status_approve, get_name(a.approve_by) AS user_appv, a.approve_date
                                , (SELECT (CASE WHEN tgl_operasi <> tgl_operasi_orig 
                                    THEN E'{$approval_warning}'
                                    ELSE ''
                                  END)||approval_note FROM history_approval_ok 
                                  WHERE from_order = 'or_order' AND ooid = a.ooid ORDER BY haoid DESC LIMIT 1) AS approval_note
                            FROM or_order a LEFT JOIN or_room b ON b.orrid = a.orrid, regpatient c, person d
                            WHERE c.regpid = a.regpid AND d.pid = c.pid AND a.osjid ISNULL -- myTask : penunjang lainnya

                            UNION ALL

                            SELECT x.povid AS ooid, z.regpid, x.doctor_id, x.tgl_operasi AS tgl_operasi, NULL AS tgl_selesai, NULL AS hcid,
                                x.orrid, NULL AS tgl_bl, y.room_name, 't' AS is_perjanjian, get_name(x.create_id) AS user, x.log_operasi AS diagnosa_awal,
                                NULL AS tipe, 'm' AS gender, NULL AS status_approve, NULL AS user_appv, NULL AS approve_date
                                , (SELECT (CASE WHEN tgl_operasi <> tgl_operasi_orig 
                                    THEN E'{$approval_warning}'
                                    ELSE ''
                                  END)||approval_note FROM history_approval_ok 
                                  WHERE from_order = 'perjanjian_ok_vk' AND ooid = x.povid ORDER BY haoid DESC LIMIT 1) AS approval_note
                            FROM perjanjian_ok_vk x, or_room y, perjanjian z
                            WHERE y.orrid = x.orrid AND z.peid = x.peid AND x.is_valid = FALSE

                            UNION ALL

                            SELECT x.poid AS ooid, x.regpid, x.dr_operator, x.tgl_operasi AS tgl_operasi, NULL AS tgl_selesai,
                                NULL AS hcid, x.orrid, NULL AS tgl_bl, y.room_name, 't' AS is_perjanjian, get_name(x.create_id) AS user,
                                x.diagnosa AS diagnosa_awal, NULL AS tipe, x.sex AS gender, NULL AS status_approve, NULL AS user_appv, NULL AS approve_date
                                , (SELECT (CASE WHEN tgl_operasi <> tgl_operasi_orig 
                                    THEN E'{$approval_warning}'
                                    ELSE ''
                                  END)||approval_note FROM history_approval_ok 
                                  WHERE from_order = 'perjanjian_operasi' AND ooid = x.poid ORDER BY haoid DESC LIMIT 1) AS approval_note
                            FROM perjanjian_operasi x, or_room y
                            WHERE y.orrid = x.orrid AND x.regpid IS NOT NULL AND (SELECT MAX(z.regpid) FROM or_order z WHERE z.regpid = x.regpid AND z.osjid ISNULL) IS NULL -- myTask : penunjang lainnya
                        ) aa
                    WHERE aa.regpid = ?
                    ORDER BY aa.ooid DESC";
    
            // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
            $base->dbsetMode(ADODB_FETCH_ASSOC);

            $rs = $base->db->Execute($sql, array($regpid));

            $data = array();
            $no = 1;
            while ( !$rs->EOF )
            {
                $tgl_operasi = $rs->fields['tgl_operasi'] != '' ? $dp->dbtstamp2stringlong($rs->fields['tgl_operasi']) : '';
                $tipe_operasi = $rs->fields['tipe'] != '' ? $base->dbGetOne("SELECT utname FROM use_type WHERE utid = ".$rs->fields['tipe']) : "";
                $approve_date = $rs->fields['approve_date'] != '' ? $dp->dbtstamp2stringlong($rs->fields['approve_date']) : '';

                $data[] = array(
                    $rs->fields['ooid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|'.$rs->fields['is_perjanjian'].'|'.$rs->fields['status_approve'].'|Operation',
                    $tgl_operasi,
                    ucfirst(strtolower($rs->fields['user'])),
                    $tipe_operasi,
                    $rs->fields['diagnosa_awal'],
                    ucfirst(strtolower($rs->fields['user_appv'])),
                    $approve_date,
                    nl2br($rs->fields['approval_note']),
                    ''
                );

                $rs->MoveNext();
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

        function _LaborData (&$base) /*{{{*/
        {
            // validate_token();

            // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

            $dp = New DateParse;
            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');

            $sql = "SELECT a.orvkid, a.tanggal_order, a.jam_order, a.regpid,
                        get_name(a.create_id) AS user, b.pid, b.no_reg AS regnum, a.pjid
                    FROM ob_order_vk a
                    INNER JOIN regpatient b ON b.regpid = a.regpid
                    WHERE a.regpid = ?";

            // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
            $base->dbsetMode(ADODB_FETCH_ASSOC);

            $rs = $base->db->Execute($sql, array($regpid));

            $data = array();
            $no = 1;
            while ( !$rs->EOF )
            {
                $orvkid = $rs->fields['orvkid'];
                $regpid = $rs->fields['regpid'];

                $tanggal_order = $rs->fields['tanggal_order'] != '' ? $dp->dbtstamp2stringlong($rs->fields['tanggal_order']) : '';
                $cek_oboid = $base->dbGetone("SELECT COUNT(oboid) FROM ob_order WHERE regpid = $regpid AND orvkid = ".$orvkid);

                if ($cek_oboid > 0) $sudah_tdk = 1;
                else $sudah_tdk = 0;

                if ($rs->fields['pjid'] != '') $tdk_vk = $base->dbGetOne("SELECT a.nama FROM vpersalinan_jenis a WHERE a.pjid = {$rs->fields['pjid']}");
                else $tdk_vk = '-';

                $data[] = array(
                    $orvkid.'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$regpid.'|'.$sudah_tdk.'|Labor',
                    $tanggal_order.' '.$rs->fields['jam_order'],
                    ucfirst(strtolower($rs->fields['user'])),
                    $tdk_vk,
                    ''
                );

                $rs->MoveNext();
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

function _RadiotherapyData($base)
    {    

      //validate_token();
      //$base->db->debug = 1; 
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $param = $this->get_var('param','regpid');

      if($param=='regpid' || $param=='reload') $addsql = " AND b.regpid=?";
      elseif($param=='all') $addsql = " AND b.pid=?";

      $sql = "SELECT a.rtomid, a.tgl_order, 
                    get_doctor_name(a.tester_id) as nama_dokter, 
                    (SELECT y.name_real FROM radio_therapy_order x, person y WHERE x.create_id=y.pid AND x.rtomid=a.rtomid LIMIT 1) as usercreate, 
                    get_name(a.confirmed_id::integer) as nama_confirm, 
                    (CASE WHEN b.is_inpatient='t' THEN 'IP' ELSE 'OP' END) as type_rawat, b.pid, b.regpid, b.no_reg as regnum, a.is_valid,a.tgl_sampling
                    , a.tgl_konfirm
                    , a.konfirm_id,f.name_real as confirm_by,e.confirm_date
                    , json_agg(json_build_object('signer_id', y.pid, 'signer_name_real', z.name_real, 'sign_url', y.sign_url)) AS data_signer
                    , (CASE
                      WHEN bool_and(y.signer_status = 1) THEN 2
                      WHEN bool_or(y.signer_status = 1) THEN 1
                      WHEN x.edid IS NOT NULL THEN 0
                      ELSE -1
                    END) AS esign_status, a.tester_id
              FROM radio_therapy_order_mst a
              INNER JOIN regpatient b ON b.regpid=a.regpid
							LEFT JOIN 
              (
                  SELECT a.rtomid,c.confirm_pid,c.confirm_date 
                  FROM radio_therapy_order_mst a 
                  JOIN radio_therapy_order b ON (a.rtomid = b.rtomid)
                  LEFT JOIN bill_patient_row c ON (b.rtoid = c.bill_id AND c.bphid = 53)
                  WHERE b.regpid = $regpid
                  GROUP BY a.rtomid,c.confirm_pid,c.confirm_date 
              ) e ON (a.rtomid = e.rtomid)
              LEFT JOIN person f ON (e.confirm_pid = f.pid)
              LEFT JOIN esign_document x ON a.rtomid = x.reff_id AND source = 'radiotherapy'
              LEFT JOIN esign_document_signer y ON x.edid = y.edid
              LEFT JOIN person z ON y.pid = z.pid
              WHERE 1=1 $addsql
              GROUP BY a.rtomid, b.regpid, e.confirm_pid, e.confirm_date, f.pid, x.edid
              ORDER BY a.tgl_order DESC";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      if($param=='regpid' || $param=='reload') $rs = $base->db->Execute($sql,array($regpid));
      else $rs = $base->db->Execute($sql,array($pid));

      $data = array();
      $no = 1;
      loadClass('modules.e_sign');
      $e_s = new e_sign($base, '_dummy');
      // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] START
      // Config penonaktif tombol view (tombol tampil kecuali di-set 'f')
      $cfg_view_pacs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiotherapy_view_pacs'");
      $cfg_view_eksp = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiotherapy_view_ekspertise'");
      // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] END
      while( !$rs->EOF )
      {
        $no_order = $rs->fields['type_rawat'].'-RAD#' . $this->get_admit_key($rs->fields['rtomid']);

        $status_valid = "f";
	if($rs->fields['is_valid']!='f') $status_valid = "t";

	$sql_tes="select c.jenis_periksa, a.rtsid, a.tgl_order, a.hcid, c.is_pacs, c.is_ekspertise, SUM(x.amount + x.potongan) as tarif
          FROM radio_therapy_order a
            LEFT JOIN bill_patient_row x ON a.rtoid = x.bill_id AND x.bphid = 53,
            regpatient b,person d ,radio_therapy_setup c,radio_therapy_order_mst e
          WHERE   a.regpid=b.regpid AND b.pid=d.pid AND a.rtomid=e.rtomid
              and e.tester_id = a.tester_id
              AND a.rtomid='".$rs->fields['rtomid']."' AND c.rtsid=a.rtsid
          group by c.jenis_periksa, a.rtsid, a.tgl_order, a.hcid, c.is_pacs, c.is_ekspertise ";
      $rs4 = $base->dbquery($sql_tes);
      $list_test = '';
      $a = 0;
      // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] START
      $has_pacs = false;
      $has_eksp = false;
      // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] END
      LoadClass('dateparse');
      $d = new dateparse;
      while (!$rs4->EOF)
      {

        $list_test .= '&nbsp; - '.$rs4->fields['jenis_periksa'].'<br>';
        // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] START
        if ($rs4->fields['is_pacs'] == 't')       $has_pacs = true;
        if ($rs4->fields['is_ekspertise'] == 't') $has_eksp = true;
        // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] END
        $a++;
        $rs4->moveNext();
      }
      // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] START
      // Penanda tampil/tidak tombol view (1 = tampil) untuk dibaca oleh JS render
      $show_pacs = ($has_pacs && $cfg_view_pacs != 'f') ? '1' : '0';
      $show_eksp = ($has_eksp && $cfg_view_eksp != 'f') ? '1' : '0';
      // Flag is_pacs mentah (tanpa config) utk tombol Cetak Label PACS
      $has_pacs_label = $has_pacs ? '1' : '0';
      // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] END

        $data[] = array(
          // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] : tambah arr[6]=show_pacs, arr[7]=show_eksp, arr[8]=is_pacs(label)
          $rs->fields['rtomid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Radiotherapy|'.$status_valid.'|'.$show_pacs.'|'.$show_eksp.'|'.$has_pacs_label,
          '',
          $no_order,
          // date('F d, Y',strtotime($rs->fields['tgl_order'])),
          (!empty($rs->fields['tgl_order'])) ? $d->dbtstamp2stringlong($rs->fields['tgl_order']) : '-',
          // $rs->fields['tgl_sampling'] == '' ? '-' : date('F d, Y',strtotime($rs->fields['tgl_sampling'])),
          (!empty($rs->fields['tgl_sampling'])) ? $d->dbtstamp2stringina($rs->fields['tgl_sampling']) : '-',
          $rs->fields['nama_dokter'],
          // $rs->fields['usercreate'],
          // $rs->fields['nama_confirm'],          
          $list_test,
          $rs->fields['usercreate'],
          $rs->fields['nama_confirm'],
          (!empty($rs->fields['konfirm_id'])) ? $d->dbtstamp2stringlong($rs->fields['tgl_konfirm']) : '',
					($rs->fields['confirm_by']) ?  date('d F Y H:i',strtotime($rs->fields['confirm_date']))."<br><b> By : ".$rs->fields['confirm_by']."</b>" : '',
          $e_s->status_req_disp[$rs->fields['esign_status']] ?: '-',
          '',
          $rs->fields['esign_status'].'|'.$rs->fields['tester_id'].'|'.$rs->fields['data_signer'],
        );

        $rs->moveNext();
      }
        
      header('Content-Type: application/json');
      die(json_encode($data));
    }

        function _AllData (&$base) /*{{{*/
        {
            // validate_token();

            // $base->db->debug = true;

            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');

            $sql = "SELECT b.hdrname, b.no_urut, a.bprid, a.is_confirmed, a.confirm_date, a.description, a.input_date, a.numcount, c.name_real AS dokter,
                        (CASE WHEN a.bphid = 2 THEN
                                e.class_name
                            WHEN a.bphid = 3 THEN
                                d.class_name 
                            WHEN a.bphid IN (4, 5) THEN
                                i.name_formal
                            WHEN a.bphid IN (16, 40) THEN
                                (CASE WHEN f.is_inpatient = 'f' THEN 'RAWAT JALAN' ELSE 'RAWAT INAP' END)
                            WHEN a.bphid = 42 THEN g.class_name
                            WHEN a.bphid = 48 THEN h.class_name
                            ELSE
                                ''
                            END) AS kelas, j.name_real AS usercreate
                    FROM bill_patient_row a
                    INNER JOIN bill_patient_header b ON b.bphid = (CASE WHEN a.bphid_assign IS NOT NULL THEN a.bphid_assign ELSE a.bphid END)
                    LEFT JOIN person c ON c.pid = a.doctor_id
                    LEFT JOIN (SELECT x.ptid, z.hcid, z.class_name
                        FROM patient_tindakan x, poly_tdk_tarif y, hotel_class z
                        WHERE x.pttid = y.pttid AND y.hcid = z.hcid) d ON a.bill_id = d.ptid AND a.bphid = 3
                    LEFT JOIN (SELECT x.paid, z.hcid, z.class_name
                        FROM patient_alat x, equipment_tarif y, hotel_class z
                        WHERE x.etid = y.etid AND y.hcid = z.hcid) e ON a.bill_id = e.paid AND a.bphid = 2
                    INNER JOIN regpatient f ON f.regpid = a.regpid
                    LEFT JOIN (SELECT x.ptid, z.hcid, z.class_name
                        FROM hemodialisa_tindakan_list x, poly_tdk_tarif y, hotel_class z
                        WHERE x.pttid = y.pttid AND y.hcid = z.hcid) g ON a.bill_id = e.paid AND a.bphid = 42
                    LEFT JOIN (SELECT x.ptid, z.hcid, z.class_name
                        FROM rehab_medik_tindakan_list x, poly_tdk_tarif y, hotel_class z
                        WHERE x.pttid = y.pttid AND y.hcid = z.hcid) h ON a.bill_id = h.ptid AND a.bphid = 48
                        INNER JOIN department i ON i.did = f.current_dept_nr
                    LEFT JOIN person j ON j.pid = a.create_id
                    WHERE (a.bpid IS NULL OR a.is_billed = 'f') AND a.parent_bprid IS NULL AND b.bphid IN (2, 3, 4, 5, 16, 40, 42, 48) AND a.regpid = ?
                    ORDER BY b.no_urut, a.skb_amount, a.is_paket, a.ppid, a.input_date";

            // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            $rs = $base->db->Execute($sql, array($regpid));

            $data = array();
            $no = 1;
            while ( !$rs->EOF )
            {
                $diagnosa = nl2br(str_replace(" ", "&nbsp;", $rs->fields['diagnosa']));

                if ($res->fields['is_finished'] == 't')
                    $hsl_pemeriksaan = nl2br($res->fields['hsl_pemeriksaan']);
                else
                    $hsl_pemeriksaan = "<font color=red><i>".$base->getLang('(Belum ada jawaban / jawaban belum selesai)')."</i></font>";

                $data[] = array(
                    $rs->fields['bprid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|All',
                    $rs->fields['is_confirmed'].'|'.date('F d, Y H:i',strtotime($rs->fields['confirm_date'])),
                    $rs->fields['hdrname'] . ' - ' . $rs->fields['description'],
                    date('H:i',strtotime($rs->fields['input_date'])),
                    $rs->fields['numcount'],
                    $rs->fields['dokter'],
                    $rs->fields['kelas'],
                    $rs->fields['usercreate']
                );

                $rs->MoveNext();
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

        function sub_apiUpdateBillConfirmation ($base)
        {
            // $base->db->debug = true;

            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $arr = $this->get_var('arr');
            $userid = $_SESSION["userdata"]->pid;
            $date_now = date("d-m-Y H:i:s", time());

            foreach ($arr as $k => $bprid)
            {
                $rec["modify_time"] = $date_now;
                $rec["modify_id"] = $userid;
                $rec["is_confirmed"] = "t"; 
                $rec["confirm_date"] = $date_now;
                $rec["confirm_pid"] = $userid;

                $sql = "SELECT * FROM bill_patient_row WHERE bprid = " . $bprid;
                $rs  = $base->dbQuery($sql);
                $sqlu = $base->db->GetUpdateSQL($rs, $rec);
                $ok = $base->dbQuery($sqlu);

                if (!$ok) break;

                $rec = ''; // membersihkan array
            }

            $base->kcfg['soft_error'] = true;
            $base->db->BeginTrans();

            if ($base->db->debug == true)
            {
                $base->db->RollbackTrans();
                die('DEBUG');
            }

            if (!$ok)
            {
                $data['msg'] = 'Error!';
                $base->db->RollbackTrans();
            }
            else
            {
                $data['msg'] = 'Success';
                $base->db->CommitTrans();
            }

            $base->kcfg['soft_error'] = false;

            header('Content-Type: application/json');
            die(json_encode($data));
        }

        function sub_apiInsertOrder ($base)
        {
            # untuk function api harus validasi token dulu
            // validate_token();

            $type = $this->get_var('type', 'Operation');

            switch ($type)
            {
                case 'Operation':
                    $this->_OperationAdd($base);
                    break;

                case 'Labor':
                    $this->_LaborAdd($base);
                    break;

                default:
                    $this->_OperationAdd($base);
                    break;
            }
        }

        function _OperationAdd ($base) /*{{{*/
        {
            // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

            $base->kcfg['soft_error'] = true;
            $base->db->BeginTrans();

            $regpid = $this->get_var('regpid', -1);
            $mode = $this->get_var('mode');
            $orderid = $this->get_var('orderid', 0);
            $tgl_op = $this->get_var('tgl_op', date('d-m-Y'));
            $jam_op = $this->get_var('jam_op', date('H:i'));
            $tgl_operasi = $tgl_op.' '.$jam_op;
            $orkid = $this->get_var('orkid');
            $orjid = $this->get_var('orjid');
            $otdkid = $this->get_var('otdkid');
            $use_type = $this->get_var('use_type');
            $lama_ok = $this->get_var('lama_ok', 0);
            $is_draft = $this->get_var('is_draft', 'f');
            $is_perjanjian = $this->get_var('is_perjanjian', 'f');
            $userid = $_SESSION['userdata']->pid;
            $list_rancana_tdk_op = $this->get_var('list_rancana_tdk_op');
            $list_rancana_tdk_op_ppid = $this->get_var('list_rancana_tdk_op_ppid');


            

            # myTask : penunjang lainnya
            $type = $this->get_var('type', '');

            // cek kalo-kalo odc
            $sql = "SELECT a.pid, a.current_dept_nr, a.doctor_id, b.dept_code, a.fgid, a.ifirm_id
                    FROM regpatient a, department b
                    WHERE b.did = a.current_dept_nr AND a.regpid = ?";
            $base->dbSetMode(ADODB_FETCH_ASSOC);
            $rsinfo = $base->db->Execute($sql, array($regpid));

            $fgid = $rsinfo->fields['fgid'];
            $ifirm_id = $rsinfo->fields['ifirm_id'];

            if($use_type == 2 && $ifirm_id != ''){
                $use_type = $base->dbGetOne("SELECT COALESCE(
                  (SELECT utid FROM use_type WHERE utname LIKE '%CITO%' AND fgid = $fgid AND ifirm_id = $ifirm_id LIMIT 1),
                  (SELECT utid FROM use_type WHERE utname LIKE '%CITO%' AND fgid = $fgid AND ifirm_id != $ifirm_id LIMIT 1),
                2) AS utid");
            }

            if ($rsinfo->fields['dept_code'] == 'odc')
            {
                $is_odc = 't';
                $hcid_odc = 0;
            }
            else
                $is_odc = 'f';

            $sql = "SELECT reg_date FROM regpatient WHERE regpid = ?";
            $tgl_registrasi = $base->db->GetOne($sql, array($regpid));

            if (strtotime($tgl_operasi) < strtotime($tgl_registrasi))
            {
                $data['success']    = false;
                $data['title']      = 'Peringatan';
                $data['msg']        = 'Tanggal Dan Jam Tidak Boleh Sebelum Tanggal Dan Jam Registrasi';

                header('Content-Type: application/json');
                die(json_encode($data));
            }

            $tgl_op = date('d-m-Y H:i:s', strtotime($tgl_operasi));
            $wkt_end = $base->dbGetone("SELECT TO_TIMESTAMP('$tgl_op', 'DD-MM-YYYY hh24:mi:ss') + interval '$lama_ok minutes'");

            $hcid = $this->get_var('hcid', $hcid_odc);
            if ($hcid == '')
            {
                $data['success']    = false;
                $data['title']      = 'Peringatan';
                $data['msg']        = 'Kelas Masih Kosong, Silahkan Pilih Terlebih Dahulu !!! Kelas Mempengaruhi Terhadap Tarif';

                header('Content-Type: application/json');
                die(json_encode($data));
            }

            $diagnosa_ok = str_replace("and", "dan", $this->get_var('diagnosa_ok'));

            $record = array();
            $record['is_odc']           = $is_odc;
            $record['regpid']           = $regpid;
            $record['doctor_id']        = $rsinfo->fields['doctor_id'];
            $record['tgl_operasi']      = $record['tgl_operasi_tmp'] = $record['wkt_mulai'] = $tgl_operasi;
            $record['log_operasi']      = $this->get_var('diagnosa_ok');
            // $record['log_operasi']      = $diagnosa_ok;
            $record['hcid']             = $this->get_var('hcid', $hcid_odc);
            $record['modify_id']        = $userid;  
            $record['orrid']            = $this->get_var('orrid',NULL);
            $record['status_approve']   = 0;
            $record['wkt_selesai']      = $wkt_end;
            $record['estimasi_waktu']   = $lama_ok;
            $record['use_type']         = $use_type;
            $record['create_id']        = $userid;
            $record['berat_badan']      = $this->get_var('berat_badan');
            $record['tensi_suhu']       = $this->get_var('tensi_suhu');
            $record['doc_op']           = $this->get_var('doc_op');
            $record['program_ok']       = $this->get_var('rencana_tdk_op');
            $record['jenis_anestesi']   = $this->get_var('oaid');
            $record['riwayat_penyakit'] = $this->get_var('riwayat_penyakit');
            $record['spo']              = $this->get_var('spo');
            $record['is_draft']         = $is_draft;
            $record['is_perjanjian']    = $is_perjanjian;
						$record['is_bpjs']          = $this->get_var('is_perjanjian_bpjs') == 't' ? 't' : 'f';
            $record['no_kartu_bpjs']    = trim($this->get_var('no_kartu_bpjs'));
            $record['did']              = $this->get_var('did');
            $depan                      = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 1);
            $huruf                      = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 4);
            $tahun                      = date('y');
            $bulan                      = date('m');
            $kode_booking               = $tahun.$depan.$bulan.$huruf;
            $record['kode_booking']     = $kode_booking;

            # myTask : penunjang lainnya
            if ( $type )
            {
                # syarat sah ---> kode departmen dan kode or_sub_jenis harus sama
                $osjid = $base->dbGetOne("SELECT osjid FROM or_sub_jenis WHERE code = '$type'");
                $record['osjid']    = $osjid ? $osjid : NULL;
            }

            if ($orkid) $record['orkid'] = $orkid;

            if ($orkid) $record['orjid'] = $this->get_var('orjid');

            if ($otdkid) $record['otdkid'] = $otdkid;

            if ($is_draft == 'true')
            {
                # ini jadinya dihapus dulu aja data or_order_temp nya karena masih temporary, baru insert baru lagi
                # $sqlc = "SELECT ootid FROM or_order_temp WHERE regpid = ? AND DATE(tgl_operasi) = ?";
                # $oldootid = $base->db->GetOne($sqlc, array($regpid, $tgl_operasi));

                # if ($oldootid != '')
                # {
                    # $data['success']    = false;
                    # $data['title']      = 'Peringatan';
                    # $data['msg']        = 'Sudah Ada Orderan Operasi Untuk Hari Ini';

                    # header('Content-Type: application/json');
                    # die(json_encode($data));
                # }

                $q_delete = "DELETE FROM or_order_temp WHERE regpid = $regpid AND DATE(tgl_operasi) = '$tgl_op' AND create_id = $userid";
                $ok = $base->dbQuery($q_delete);

                if ( !$ok )
                {
                    $data['success']    = false;
                    $data['title']      = 'Terdapat kesalahan';
                    $data['msg']        = _clearErrorMsg($base->db->errormsg());

                    die(json_encode($data));
                }

                $sql = "SELECT * FROM or_order_temp WHERE 1 = 2";
                $rs = $base->dbQuery($sql);
                $sql = $base->db->GetInsertSQL($rs, $record);
                $ok = $base->dbQuery($sql);

                // rencana tindakan
                if(is_array($list_rancana_tdk_op))
                {
                    $sql_rencana = "SELECT * FROM or_order_rencana_tdk_temp WHERE 1 = 2";
                    $rs_rencana = $base->dbQuery($sql_rencana);

                    $curr_ootid = $base->dbGetone("SELECT CURRVAL('or_order_temp_ootid_seq')");

                    foreach ($list_rancana_tdk_op as $idx => $rencana_otdkid) {
                        $record_rencana = array();
                        $record_rencana['ootid'] = $curr_ootid;
                        $record_rencana['otdkid'] = $rencana_otdkid;
                        $record_rencana['ppid'] = $list_rancana_tdk_op_ppid[$idx];

                        $sql = $base->db->GetInsertSQL($rs_rencana, $record_rencana);
                        $ok = $base->dbQuery($sql);
                    }
                }
            }
            else
            {
								if($record['is_perjanjian'] == 't'){
                    $ret = $this->_PostingOrderOperation($base, $orderid, $record);
                    $ok = $ret['status'];
                    $poid = $ret['poid'];
                }else
                		$ok = $this->_PostingOrderOperation($base, $orderid, $record);

                // rencana tindakan
                if(is_array($list_rancana_tdk_op))
                {
									if($record['is_perjanjian'] != 't'){
                    $sql_rencana = "SELECT * FROM or_order_rencana_tdk WHERE 1 = 2";
                    $rs_rencana = $base->dbQuery($sql_rencana);

                    if($orderid=='' || $orderid==0)
                        $curr_ooid = $base->dbGetone("SELECT CURRVAL('or_order_ooid_seq')");
                    else
                    {
                        $curr_ooid = $orderid;
                        
                        // hapus yang lama
                        $ok = $base->dbquery("DELETE FROM or_order_rencana_tdk WHERE ooid = ".$curr_ooid);
                    }

                    foreach ($list_rancana_tdk_op as $idx => $rencana_otdkid) {
                        $record_rencana = array();
                        $record_rencana['ooid'] = $curr_ooid;
                        $record_rencana['otdkid'] = $rencana_otdkid;

                        $sql = $base->db->GetInsertSQL($rs_rencana, $record_rencana);
                        $ok = $base->dbQuery($sql);
                    }

                    /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
                    # bridging order cathlab -> radiologi_order_mst (1 baris per header order),
                    # hanya jika minimal 1 tindakan pada order ini flag PACS true.
                    # Endoskopi TIDAK di-bridge ke radiologi_order_mst (tombol PACS/Ekspertise endoskopi
                    # digate langsung dari flag is_pacs/is_ekspertise di or_tindakan, lihat _MedicalSupportData)
                    $source_rad = ($type == 'CL') ? 'cathlab' : '';

                    if ($ok && $source_rad != '')
                    {
                        $otdkid_list = implode(',', array_map('intval', $list_rancana_tdk_op));
                        $flag_where = "is_pacs = 't'";
                        $has_flag = $otdkid_list != '' ? $base->dbGetOne("SELECT otdkid FROM or_tindakan WHERE otdkid IN ($otdkid_list) AND $flag_where LIMIT 1") : false;

                        if ($has_flag)
                        {
                            $exists_rad = $base->dbGetOne("SELECT romid FROM radiologi_order_mst WHERE no_photo = $curr_ooid AND source = '$source_rad'");

                            if (!$exists_rad)
                            {
                                $record_rad = array();
                                $record_rad['regpid']      = $regpid;
                                $record_rad['tgl_order']   = $tgl_operasi;
                                $record_rad['diag_klinik'] = $record['log_operasi'];
                                $record_rad['tester_id']   = $record['doc_op'];
                                $record_rad['perujuk_id']  = $rsinfo->fields['doctor_id'];
                                $record_rad['no_photo']    = $curr_ooid;
                                $record_rad['source']      = $source_rad;

                                $rs_rad  = $base->dbQuery("SELECT * FROM radiologi_order_mst WHERE 1 = 2");
                                $sql_rad = $base->db->GetInsertSQL($rs_rad, $record_rad);
                                $ok      = $base->dbQuery($sql_rad);
                            }
                        }
                    }
                    /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
									}else{
                    if($poid != ''){
                        $sql_rencana = "SELECT * FROM perjanjian_or_order_rencana_tdk WHERE 1 = 2";
                        $rs_rencana = $base->dbQuery($sql_rencana);
                        foreach ($list_rancana_tdk_op as $idx => $rencana_otdkid) {
                                $record_rencana = array();
                                $record_rencana['poid'] = $poid;
                                $record_rencana['otdkid'] = $rencana_otdkid;

                                $sql = $base->db->GetInsertSQL($rs_rencana, $record_rencana);
                                $ok = $base->dbQuery($sql);
                        }
                    }
                  }
                }
            }

            if ($base->db->debug == true)
            {
                $base->db->RollbackTrans();

                $data['success']    = false;
                $data['title']      = 'Peringatan';
                $data['msg']        = 'Order Operasi Sedang Di Debug Developer';

                header('Content-Type: application/json');
                die(json_encode($data));
            }

            if (!$ok)
            {
                $base->db->RollbackTrans();

                $data['success']    = false;
                $data['title']      = 'Peringatan';
                $data['msg']        = 'Order Operasi Gagal Disimpan';
            }
            else
            {

              if ( $is_draft == 'true' )
              {
                $checksum = uniqid('',true);

                $cek = $base->dbGetOne("SELECT data_text FROM temp_soap_data WHERE regpid = $regpid AND user_id = $userid AND LOWER(tipe) = 'checksum'");

                if ( $cek )
                {
                  $ok = $base->dbQuery("UPDATE temp_soap_data SET data_text = '$checksum', other_notes = '$tipe' 
                                        WHERE LOWER(tipe) = 'checksum' AND regpid = $regpid AND user_id = $userid");
                  if ( !$ok )
                  {
                    $base->db->rollBackTrans();
                    die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Update CHECKSUM')));
                  }
                }
                else
                {
                  $q_i = "INSERT INTO temp_soap_data(regpid, tipe, data_text, other_notes, user_id, entry_time) 
                                              VALUES($regpid, 'checksum', '$checksum', '$tipe', $userid, 'NOW()')";
                  $ok = $base->dbQuery($q_i);
                  if ( !$ok )
                  {
                    $base->db->rollBackTrans();
                    die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Insert CHECKSUM')));
                  }
                }

                $data['checksum'] = $checksum;
              }

								if($poid != ''){
                  LoadClass('modules.webservice');
                  $tpr = new webservice($base);
                  $ok = $tpr->sub_send_jkn_ok($base,'tambah_janji',$poid);
                }

                $base->db->CommitTrans();

                $data['success']    = true;
                $data['title']      = 'Informasi';
                $data['msg']        = 'Order Operasi Berhasil Disimpan';
                $data['idTemp']     = ($is_draft == 'true') ? $base->dbGetOne("SELECT CURRVAL('or_order_temp_ootid_seq')") : 0;
            }

            $base->kcfg['soft_error'] = false;

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

        function _PostingOrderOperation ($base, $orderid = 0, $record = array()) /*{{{*/
        {
            # if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

            $ok = true;

            if ($record['is_perjanjian'] != 't')
            {
                $tblname = 'or_order';
                $idtable = 'ooid';
                $regpid_field  = 'regpid';
            }
            else
            {
                #$tblname = 'perjanjian_ok_vk';
                #$idtable = 'povid';
                $tblname = 'perjanjian_operasi';
                $idtable = 'poid';
                $regpid_field  = 'regpid';

                $data_p = $base->dbQuery("SELECT a.pid, a.name_real, a.birth_place, a.date_birth, a.sex
                                                , a.workplace, a.ph_nr, a.mobile_nr as mobile_phone, a.addr_str as alamat
                                          FROM person a
                                            INNER JOIN regpatient b ON a.pid = b.pid
                                          WHERE b.regpid = " . $record['regpid']);
                
                $record['pid']          = $data_p->fields['pid'];
                $record['name_real']    = $data_p->fields['name_real'];
                $record['birth_place']  = $data_p->fields['birth_place'];
                $record['date_birth']   = $data_p->fields['date_birth'];
                $record['sex']          = $data_p->fields['sex'];
                $record['workplace']    = $data_p->fields['workplace'];
                $record['ph_nr']        = $data_p->fields['ph_nr'];
                $record['mobile_phone'] = $data_p->fields['mobile_phone'];
                $record['jam_operasi']  = date('H:i', strtotime($record['wkt_mulai']));
                $record['dr_operator']  = $record['doc_op'];
                $record['dr_anas']      = 0;
                $record['oaid']         = $record['jenis_anestesi'];
                $record['diagnosa']     = $record['log_operasi'];
                $record['alamat']       = $data_p->fields['alamat'];
                //$record['otdkid']       = $base->dbGetOne("SELECT MAX(otdkid) FROM or_order_rencana_tdk_temp WHERE ootid = " . $record['ootid']);
								$record['poid']         = $base->dbGetone("SELECT NEXTVAL('perjanjian_operasi_poid_seq')");
            }

            $sql = "SELECT * FROM $tblname WHERE $idtable = ".$orderid;
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
            {
                $regpid = $record['regpid'];
                $tgl_operasi = $record['tgl_operasi'];

                # myTask : penunjang lainnya
                $osjid = $record['osjid'];
                $cond = '';
                if ( $tblname == 'or_order' )
                {
                  if ( $osjid )
                  {
                    $cond = " AND osjid = $osjid AND orrid IS NOT NULL"; //ditambah kondisi karna ada case ordernya ada tapi orridnya null
                  }
                  else
                  {
                    $cond = " AND osjid ISNULL ";
                  }
                }
                $oldorder = $base->dbGetOne("SELECT $idtable FROM $tblname WHERE $regpid_field = $regpid AND DATE(tgl_operasi) = '$tgl_operasi' {$cond}"); # myTask : penunjang lainnya

                if ( $record['is_perjanjian'] == 't' )
                    $record['regpid'] = NULL;

                $sqli = $base->db->GetInsertSQL($rs, $record);
            }
            else
            {
                $regpid = $record['regpid'];
                $tgl_operasi = date('d-m-Y', strtotime($record['tgl_operasi']));
                $tgl_operasi_db = date('d-m-Y', strtotime($rs->fields['tgl_operasi']));

                if ($tgl_operasi == $tgl_operasi_db)
                    $oldorder = '';
                else
                    $oldorder = $base->dbGetOne("SELECT $idtable FROM $tblname WHERE $regpid_field = $regpid AND DATE(tgl_operasi) = '$tgl_operasi'");

                if ( $record['is_perjanjian'] == 't' )
                    $record['regpid'] = NULL;

                $sqli = $base->db->GetUpdateSQL($rs, $record);
            }

            $ok = $base->dbQuery($sqli);

            if ($oldorder != '')
            {
                $base->db->RollbackTrans();

                $data['success']    = false;
                $data['title']      = 'Peringatan';
                $data['msg']        = 'Sudah Ada Orderan Operasi Untuk Hari Ini';

                header('Content-Type: application/json');
                die(json_encode($data));
            }

            if ($base->db->debug == true)
            {
                $base->db->RollbackTrans();

                $data['success']    = false;
                $data['title']      = 'Peringatan';
                $data['msg']        = 'Order Operasi Sedang Di Debug Developer';

                header('Content-Type: application/json');
                die(json_encode($data));
            }

						if($record['is_perjanjian'] == 't'){
                $ret['status'] = $ok;
                $ret['poid'] = $record['poid'];
                return $ret;
            }

            return $ok;
        } /*}}}*/

        function sub_apiDelOrder ($base)
        {
            # untuk function api harus validasi token dulu
            // validate_token();

            $type = $this->get_var('type', 'Operation');

            switch ($type)
            {
                case 'Operation':
                    $this->_OperationDel($base);
                    break;

                case 'Labor':
                    $this->_LaborDel($base);
                    break;

                default:
                    $this->_OperationDel($base);
                    break;
            }
        }

        function _OperationDel ($base) /*{{{*/
        {
            if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

            $regpid = $this->get_var('regpid');
            $ooid = @intval($this->get_var('idorder'));
            $notes = $this->get_var('val');
            $userid = $_SESSION["userdata"]->pid;

            $sql = "SELECT status_approve FROM or_order WHERE ooid = ?";
            $cek_approve = $base->db->GetOne($sql, array($ooid));

            if ($cek_approve == 1 || $cek_approve == 2)
            {
                $data['status'] = 'approve';

                header('Content-Type: application/json');
                die(json_encode($data));
            }

            $sql = "SELECT bpid
                    FROM bill_patient_row
                    WHERE regpid = ? AND bphid = 9
                        AND bill_id = (SELECT a.oodid FROM or_order_dokter a, or_order_tdk b WHERE a.status_dokter = 1 AND a.ooid = ? AND a.ootid = b.ootid LIMIT 1)";
            $cek_bpid = $base->db->GetOne($sql, array($regpid, $ooid));

            if ($cek_bpid != '')
            {
                $data['status'] = 'billPayment';

                header('Content-Type: application/json');
                die(json_encode($data));
            }

            $base->kcfg['soft_error'] = true;
            $base->db->BeginTrans();

            $sql = "INSERT INTO or_order_backup SELECT *, '$notes' AS delete_note, $userid AS delete_id, NOW() AS delete_time FROM or_order WHERE ooid = ".$ooid;
            $ok = $base->dbQuery($sql);

            $sql = "INSERT INTO or_order_rencana_tdk_backup SELECT *, $userid AS delete_id, NOW() AS delete_time FROM or_order_rencana_tdk WHERE ooid = ".$ooid;
            $ok = $base->dbQuery($sql);

            $sql = "DELETE FROM or_order WHERE ooid = ".$ooid;
            $ok = $base->dbQuery($sql);

            $sql = "DELETE FROM or_order_rencana_tdk WHERE ooid = ".$ooid;
            $ok = $base->dbQuery($sql);
            
            if ($base->db->debug == true)
            {
                $base->db->RollbackTrans();

                $data['status'] = '';

                header('Content-Type: application/json');
                die(json_encode($data));
            }

            if (!$ok)
            {
                $base->db->RollbackTrans();

                $data['status'] = 'failed';
            }
            else
            {
                $base->db->CommitTrans();

                $data['status'] = 'success';
            }

            $base->kcfg['soft_error'] = false;

            header('Content-Type: application/json');
            die(json_encode($data));

            return $ok;
        } /*}}}*/

        function sub_apiUpdateTempToReal($base)
        {
            #$base->db->debug=true
            $param = $this->get_var('param');
            $idTemp = @intval($this->get_var('idTemp'));

            if ( !$idTemp ) die(json_encode(array('success'=>false, 'msg'=>'ID order kosong')));

            if ($param == 'labor')
            {
                $tblname = 'ob_order_temp';
                $tblname2 = 'ob_order_vk';
                $idtable = 'obtid';
                $msg = 'persalinan';
            }
            else
            {
                $tblname = 'or_order_temp';
                $tblname2 = 'or_order';
                $idtable = 'ootid';
                $msg = 'operasi';
            }

            $r = $base->dbQuery("SELECT * FROM $tblname WHERE $idtable = $idTemp");

            if ( !$r->EOF )
            {
                $base->db->BeginTrans();

                $ok = $this->_PostingOrder($base, $param, $r->fields);

                if($param == 'operation')
                {
                    // masukkan rencana tindakan operasi temp ke rencana tindakan operasi
                    $curr_ooid = $base->dbGetone("SELECT CURRVAL('or_order_ooid_seq')");
                    $sqli = "INSERT INTO or_order_rencana_tdk (ooid,otdkid)
                             SELECT ".$curr_ooid.",otdkid
                             FROM or_order_rencana_tdk_temp
                             WHERE ootid = ".$idTemp;
                    $ok = $base->dbquery($sqli);

                    $ok = $base->dbQuery("DELETE FROM or_order_rencana_tdk_temp WHERE ootid = ".$idTemp);
                }

                if ( !$ok )
                {
                    $base->db->RollbackTrans();
                    die(json_encode(array('success'=>false, 'msg'=>'gagal insert ke tabel '.$tblname2)));
                }
                else
                {
                    $regpid = $r->fields['regpid'];
                    $create_id = $r->fields['create_id'];

                    $ok = $base->dbQuery("DELETE FROM $tblname WHERE regpid = $regpid AND create_id = $create_id");

                    if ( !$ok )
                    {
                        $base->db->RollbackTrans();
                        die(json_encode(array('success'=>false, 'msg'=>'gagal hapus temp data')));
                    }

                    $base->db->CommitTrans();
                    die(json_encode(array('success'=>true, 'msg'=>'order '.$msg.' berhasil dibuat')));
                }
            }
            else
                die(json_encode(array('success'=>false, 'msg'=>'tidak ada data untuk ID ORDER : ' . $idTemp)));
        }

        function _updateTempToRealFromSoap($base, $param, $idTemp)
        {
          # $base->db->debug=true;

          $ok = true;

          if ( !$idTemp ) die(json_encode(array('success'=>false, 'msg'=>'ID order kosong')));

          if ($param == 'labor')
          {
            $tblname = 'ob_order_temp';
            $tblname2 = 'ob_order_vk';
            $idtable = 'obtid';
            $msg = 'persalinan';
          }
          else
          {
            $tblname = 'or_order_temp';
            $tblname2 = 'or_order';
            $idtable = 'ootid';
            $msg = 'operasi';
          }

          $r = $base->dbQuery("SELECT * FROM $tblname WHERE $idtable = $idTemp");

          if ( !$r->EOF )
          {
            $ok = $this->_PostingOrder($base, $param, $r->fields);

            if($param == 'operation' && $r->fields['is_perjanjian'] != 't')
            {
              # masukkan rencana tindakan operasi temp ke rencana tindakan operasi
              $curr_ooid = $base->dbGetone("SELECT CURRVAL('or_order_ooid_seq')");
              $sqli = "INSERT INTO or_order_rencana_tdk (ooid,otdkid,ppid)
                       SELECT ".$curr_ooid.",otdkid, ppid
                       FROM or_order_rencana_tdk_temp
                       WHERE ootid = ".$idTemp;
              $ok = $base->dbquery($sqli);

              $ok = $base->dbQuery("DELETE FROM or_order_rencana_tdk_temp WHERE ootid = ".$idTemp);
            } 
            else if ( $param == 'operation' && $r->fields['is_perjanjian'] == 't' ) 
            {
                # masukkan rencana tindakan operasi temp ke rencana tindakan operasi
              $curr_ooid = $base->dbGetone("SELECT CURRVAL('perjanjian_operasi_poid_seq')");
              $sqli = "INSERT INTO perjanjian_or_order_rencana_tdk (poid,otdkid)
                       SELECT ".$curr_ooid.",otdkid
                       FROM or_order_rencana_tdk_temp
                       WHERE ootid = ".$idTemp;
              $ok = $base->dbquery($sqli);

              $ok = $base->dbQuery("DELETE FROM or_order_rencana_tdk_temp WHERE ootid = ".$idTemp);
            }

            if ( !$ok )
            {
              $base->db->RollbackTrans();
              die(json_encode(array('success'=>false, 'msg'=>'gagal insert ke tabel '.$tblname2)));
            }
            else
            {
              $regpid = $r->fields['regpid'];
              $create_id = $r->fields['create_id'];

              $ok = $base->dbQuery("DELETE FROM $tblname WHERE regpid = $regpid AND create_id = $create_id");

              if ( !$ok )
              {
                $base->db->RollbackTrans();
                die(json_encode(array('success'=>false, 'msg'=>'gagal hapus temp data')));
              }
            }
          }
          else
            die(json_encode(array('success'=>false, 'msg'=>'tidak ada data untuk ID ORDER : ' . $idTemp)));

          return $ok;
        }

        function _PostingOrder ($base, $param = '', $record = array()) /*{{{*/
        {
            switch ($param)
            {
                case 'operation':
                    $ok = $this->_PostingOrderOperation($base, 0, $record);
                    break;

                case 'labor':
                    $ok = $this->_PostingOrderLabor($base, 0, $record);
                    break;

                default:
                    $ok = $this->_PostingOrderOperation($base, 0, $record);
                    break;
            }

            return $ok;
        } /*}}}*/

        function _LaborAdd ($base) /*{{{*/
        {
            // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

            $base->kcfg['soft_error'] = true;
            $base->db->BeginTrans();

            $regpid = $this->get_var('regpid', -1);
            $mode = $this->get_var('mode');
            $orderid = $this->get_var('orderid', 0);
            $tgl_vk = $this->get_var('tgl_vk', date('d-m-Y'));
            $jam_vk = $this->get_var('jam_vk', date('H:i'));
            $tgl_labor = $tgl_vk.' '.$jam_vk;
            $pjid = $this->get_var('pjid');
            $ppid = $this->get_var('ppid');
            $is_draft = $this->get_var('is_draft', 'f');
            $is_perjanjian = $this->get_var('is_perjanjian', 'f');
            $userid = $_SESSION['userdata']->pid;

            $sql = "SELECT a.pid, a.current_dept_nr, a.doctor_id, b.dept_code, a.fgid
                    FROM regpatient a, department b
                    WHERE b.did = a.current_dept_nr AND a.regpid = ?";
            $base->dbSetMode(ADODB_FETCH_ASSOC);
            $rsinfo = $base->db->Execute($sql, array($regpid));

            $fgid = $rsinfo->fields['fgid'];

            if($use_type == 2 && $ifirm_id != ''){
                $use_type = $base->dbGetOne("SELECT COALESCE(
                  (SELECT utid FROM use_type WHERE utname LIKE '%CITO%' AND fgid = $fgid AND ifirm_id = $ifirm_id LIMIT 1),
                  (SELECT utid FROM use_type WHERE utname LIKE '%CITO%' AND fgid = $fgid AND ifirm_id != $ifirm_id LIMIT 1),
                2) AS utid");
            } 

            if ($rsinfo->fields['dept_code'] == 'odc')
            {
                $is_odc = 't';
                $hcid_odc = 0;
            }
            else
                $is_odc = 'f';

            $sql = "SELECT reg_date FROM regpatient WHERE regpid = ?";
            $tgl_registrasi = $base->db->GetOne($sql, array($regpid));

            if (strtotime($tgl_labor) < strtotime($tgl_registrasi))
            {
                $data['success']    = false;
                $data['title']      = 'Peringatan';
                $data['msg']        = 'Tanggal Dan Jam Tidak Boleh Sebelum Tanggal Dan Jam Registrasi';

                header('Content-Type: application/json');
                die(json_encode($data));
            }

            $hcid = $this->get_var('hcid', $hcid_odc);
            if ($hcid == '')
            {
                $data['success']    = false;
                $data['title']      = 'Peringatan';
                $data['msg']        = 'Kelas Masih Kosong, Silahkan Pilih Terlebih Dahulu !!! Kelas Mempengaruhi Terhadap Tarif';

                header('Content-Type: application/json');
                die(json_encode($data));
            }

            $record = array();
            $record['regpid']           = $regpid;
            $record['tanggal_order']    = $tgl_vk;
            $record['jam_order']        = $jam_vk;
            $record['hcid']             = $this->get_var('hcid', $hcid_odc);
            $record['pjid']             = $pjid;
            $record['ppid']             = $ppid;
            $record['is_draft']         = $is_draft;
            $record['is_perjanjian']    = $is_perjanjian;
            $record['create_id']        = $userid;
            $record['modify_id']        = $userid;

            if ($is_draft == 'true')
            {
                // Condition From SOAP
                $sqlc = "SELECT obtid FROM ob_order_temp WHERE regpid = ? AND DATE(tanggal_order) = ? AND jam_order = ?";
                $oldobtid = $base->db->GetOne($sqlc, array($regpid, $tgl_vk, $jam_vk));

                if ($oldobtid != '')
                {
                    $data['success']    = false;
                    $data['title']      = 'Peringatan';
                    $data['msg']        = 'Tanggal Dan Jam Tidak Boleh Sebelum Tanggal Dan Jam Registrasi';

                    header('Content-Type: application/json');
                    die(json_encode($data));
                }

                $sql = "SELECT * FROM ob_order_temp WHERE 1 = 2";
                $rs = $base->dbQuery($sql);
                $sql = $base->db->GetInsertSQL($rs, $record);
                $ok = $base->dbQuery($sql);
            }
            else
                $ok = $this->_PostingOrderLabor($base, $orderid, $record);

            if ($base->db->debug == true)
            {
                $base->db->RollbackTrans();

                $data['success']    = false;
                $data['title']      = 'Peringatan';
                $data['msg']        = 'Order VK Sedang Di Debug Developer';

                header('Content-Type: application/json');
                die(json_encode($data));
            }

            if (!$ok)
            {
                $base->db->RollbackTrans();

                $data['success']    = false;
                $data['title']      = 'Peringatan';
                $data['msg']        = 'Order VK Gagal Disimpan';
            }
            else
            {

              if ( $is_draft == 'true' )
              {
                $checksum = uniqid('',true);

                $cek = $base->dbGetOne("SELECT data_text FROM temp_soap_data WHERE regpid = $regpid AND user_id = $userid AND LOWER(tipe) = 'checksum'");

                if ( $cek )
                {
                  $ok = $base->dbQuery("UPDATE temp_soap_data SET data_text = '$checksum', other_notes = '$tipe' 
                                        WHERE LOWER(tipe) = 'checksum' AND regpid = $regpid AND user_id = $userid");
                  if ( !$ok )
                  {
                    $base->db->rollBackTrans();
                    die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Update CHECKSUM')));
                  }
                }
                else
                {
                  $q_i = "INSERT INTO temp_soap_data(regpid, tipe, data_text, other_notes, user_id, entry_time) 
                                              VALUES($regpid, 'checksum', '$checksum', '$tipe', $userid, 'NOW()')";
                  $ok = $base->dbQuery($q_i);
                  if ( !$ok )
                  {
                    $base->db->rollBackTrans();
                    die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Insert CHECKSUM')));
                  }
                }

                $data['checksum'] = $checksum;
              }

              $base->db->CommitTrans();

              $data['success']    = true;
              $data['title']      = 'Informasi';
              $data['msg']        = 'Order VK Berhasil Disimpan';
            }

            $base->kcfg['soft_error'] = false;

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

        function _PostingOrderLabor ($base, $orderid = 0, $record = array()) /*{{{*/
        {
            // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

            $ok = true;

            if ($record['is_perjanjian'] == 'false' || $record['is_perjanjian'] == 'f' || $record['is_perjanjian'] != 't' || $record['is_perjanjian'] != 'true')
            {
                $tblname = 'ob_order_vk';
                $idtable = 'orvkid';
            }
            else
            {
                // Condition From SOAP
            }

            $sql = "SELECT * FROM $tblname WHERE $idtable = ".$orderid;
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $sqli = $base->db->GetInsertSQL($rs, $record);
            else
                $sqli = $base->db->GetUpdateSQL($rs, $record);

            $ok = $base->dbQuery($sqli);

            if ($base->db->debug == true)
            {
                $base->db->RollbackTrans();

                $data['success']    = false;
                $data['title']      = 'Peringatan';
                $data['msg']        = 'Order VK Sedang Di Debug Developer';

                header('Content-Type: application/json');
                die(json_encode($data));
            }

            return $ok;
        } /*}}}*/

        function _LaborDel ($base) /*{{{*/
        {
            // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

            $regpid = $this->get_var('regpid');
            $orvkid = @intval($this->get_var('idorder'));
            $notes = $this->get_var('val');
            $userid = $_SESSION["userdata"]->pid;

            $sql = "SELECT COUNT(oboid) FROM ob_order WHERE orvkid = ?";
            $cek_oboid = $base->db->GetOne($sql, array($orvkid));

            if ($cek_oboid > 0)
            {
                $data['status'] = 'tindakan';

                header('Content-Type: application/json');
                die(json_encode($data));
            }

            $base->kcfg['soft_error'] = true;
            $base->db->BeginTrans();

            $sql = "DELETE FROM ob_order_vk WHERE orvkid = ".$orvkid;
            $ok = $base->dbQuery($sql);

            if ($base->db->debug == true)
            {
                $base->db->RollbackTrans();

                $data['status'] = '';

                header('Content-Type: application/json');
                die(json_encode($data));
            }

            if (!$ok)
            {
                $base->db->RollbackTrans();

                $data['status'] = 'failed';
            }
            else
            {
                $base->db->CommitTrans();

                $data['status'] = 'success';
            }

            $base->kcfg['soft_error'] = false;

            header('Content-Type: application/json');
            die(json_encode($data));

            return $ok;
        } /*}}}*/
    }

    auto_exec(__FILE__);
?>

