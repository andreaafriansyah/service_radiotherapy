<?php

  /**
  *
  *  "...good code is easy to understand and readable..."
  *
  **/

  # load patient class
  require '../patient.php';

  class patient_notes extends patient
  {
    function __construct(&$base)
    {
      parent::__construct($base);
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

    function index(&$base)
    {
      # $base->db->debug = true;
      
      $regnum = $this->get_var('regnum');
      $regpid = $this->get_var('regpid');
      $pid    = $this->get_var('pid');
      
      $tab    = $this->get_var('tab', '');

      # data ini ada jika di akses dari worklist doctor > tab referral
      $konsul_id   = $this->get_var('kdid',0);

      $saveSuccess = $this->get_var('saveSuccess','');

      # s: config soap
      # config ini untuk keperluan penyesuaian konten SOAP
      # menyesuaikan dengan flagging is_doctor atau is_nurse
      $is_perawat = $this->_is_perawat($base, $this->S['userdata']->pid) == 't' ? 1 : 0;
      $is_dokter  = $this->_is_doctor($base, $this->S['userdata']->pid) == 't' ? 1 : 0;
      $is_admin   = $this->S['userdata']->is_admin == 't' ? 1 : 0;
      $show_dept  = 0;
      $nurse_dept = '';
      $did_nurse  = '';

      $is_bill = _getIsBill($base,$regpid);

      $did_gizi           = $base->dbGetOne("SELECT COALESCE(data,'0')::integer FROM configs_rs WHERE confname = 'soap_did_gizi'");
      $did_fisio          = $base->dbGetOne("SELECT COALESCE(data,'0')::integer FROM configs_rs WHERE confname = 'soap_did_fisio'");
      $did_farmasi_klinis = $base->dbGetOne("SELECT COALESCE(data,'0')::integer FROM configs_rs WHERE confname = 'soap_did_farmasi_klinis'");

      if ( $is_perawat && !$is_admin )
      {
        $did_gizi           = $did_gizi ? intval($did_gizi) : 0;
        $did_fisio          = $did_fisio ? intval($did_fisio) : 0;
        $did_farmasi_klinis = $did_farmasi_klinis ? intval($did_farmasi_klinis) : 0;

        $q = "SELECT COUNT(a.ddid)
              FROM doctor_dept a
                JOIN emp b ON a.empid = b.empid
                JOIN person c ON b.pid = c.pid
              WHERE a.did IN ($did_gizi,$did_fisio,$did_farmasi_klinis) AND c.pid = " . intval($this->S['userdata']->pid);
        $r = $base->dbGetOne($q);
        
        if ( $r > 1 )
          $show_dept = 1;
        else if ( $r == 1 )
          $did_nurse = $base->dbGetOne("SELECT a.did FROM doctor_dept a, emp b, person c WHERE a.empid = b.empid AND b.pid = c.pid AND c.pid = " . intval($this->S['userdata']->pid));
      }

      $qdept = "SELECT 'Farmasi Klinis', 'farmasi' UNION ALL SELECT 'Fisioterapi', 'fisio' UNION ALL SELECT 'Gizi', 'gizi'";
      $rdept = $base->dbQuery($qdept);
      $nurse_dept = $rdept->getMenu2('nurse_dept', $did_nurse, true, false, 0, 'class="input-sm" id="dept-soap"');
      # e: config soap

      $alert  = '';

      if ( !$regpid )
      {
        $alert .= '<div class="alert alert-danger fade in">';
        $alert .= '<button class="close" data-dismiss="alert"> × </button>';
        $alert .= '<strong>Error !</strong> Parameter ID Registrasi kosong.';
        $alert .= '</div>';
      }

      if ( !$pid )
      {
        $alert .= '<div class="alert alert-danger fade in">';
        $alert .= '<button class="close" data-dismiss="alert"> × </button>';
        $alert .= '<strong>Error !</strong> Parameter No RM pasien kosong.';
        $alert .= '</div>';
      }

      if ( !$regnum )
      {
        $alert .= '<div class="alert alert-danger fade in">';
        $alert .= '<button class="close" data-dismiss="alert"> × </button>';
        $alert .= '<strong>Error !</strong> Parameter No Registrasi kosong.';
        $alert .= '</div>';
      }

      if ( $regnum && !$regpid )
        $regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg = '$regnum'");

      $condition = '';

      if ( $regpid )
        $condition .= " AND regpid = $regpid ";

      $is_inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");

      if ( $is_inp == 't' )
      {
        $q = "SELECT subjective, objective, assesment, planning, NULL AS intruksi, 't' AS is_verif
                    , NULL AS verif_date
                    , NULL AS verif_time
                    , NULL AS verif_by
                    , TO_CHAR(tgl_kunjungan, 'DD Month YYYY') as diag_date
                    , TO_CHAR(tgl_kunjungan, 'HH24:MI') as diag_time
                    , kdid as id, get_name(pid) as doctor
                    , 'Dokter' as source
                    , null as gambar
              FROM kunjungan_dokter
              WHERE 1 = 1 $condition
              UNION ALL
              SELECT subjective, objective, assesment, planning, intruksi, is_verified as is_verif
                    , TO_CHAR(verified_time, 'DD Month YYYY') as verif_date
                    , TO_CHAR(verified_time, 'HH24:MI') as verif_time
                    , get_name(verified_id) as verif_by
                    , TO_CHAR(create_time, 'DD Month YYYY') as diag_date
                    , TO_CHAR(create_time, 'HH24:MI') as diag_time
                    , catperid as id, get_name(create_id::integer) as doctor
                    , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis' WHEN is_fisioterapi = 't' THEN 'Fisioterapi' WHEN is_gizi = 't' THEN 'Gizi' ELSE 'Perawat' END) as source
                    , null as gambar
              FROM ops_catper
              WHERE 1 = 1 $condition";
      }
      else
      {
        $q = "SELECT subjective, objective, assesment, planning, NULL AS intruksi, 't' AS is_verif
                  , NULL AS verif_date
                  , NULL AS verif_time
                  , NULL AS verif_by
                  , TO_CHAR(diag_date, 'DD Month YYYY') as diag_date
                  , TO_CHAR(diag_date, 'HH24:MI') as diag_time
                  , odid as id, get_name(doctor_id) as doctor
                  , 'Dokter' as source,odid as gambar
              FROM ops_diagnosa
              WHERE 1 = 1 $condition
              AND is_perawat is false

              UNION ALL
              SELECT subjective, objective, assesment, planning, intruksi, is_verif
                    , TO_CHAR(verif_time, 'DD Month YYYY') as verif_date
                    , TO_CHAR(verif_time, 'HH24:MI') as verif_time
                    , get_name(verif_by) as verif_by
                    , TO_CHAR(diag_date, 'DD Month YYYY') as diag_date
                    , TO_CHAR(diag_date, 'HH24:MI') as diag_time
                    , odpid as id, get_name(create_id) as doctor
                    , 'Perawat' as source,null as gambar
              FROM ops_diagnosa_perawat
              WHERE 1 = 1 $condition";
      }

      $q = "SELECT * FROM ($q) x ORDER BY x.diag_date";
      $r = $base->dbQuery($q);

      $inc = 1;
      $data = array();

      while( !$r->EOF )
      {

        $sub = $obj = $ass = $pla = array();

        ### PARSING SUBJECTIVE
        # GET CONTENT BETWEEN CERTAIN TAGS
        $cchpi  = getContents($r->fields['subjective'],'[CCHPI]','[/CCHPI]');
        $pmh    = getContents($r->fields['subjective'],'[PMH]','[/PMH]');
        $psh    = getContents($r->fields['subjective'],'[PSH]','[/PSH]');
        $alergi = getContents($r->fields['subjective'],'[ALERGI]','[/ALERGI]');
        $s_other= getContents($r->fields['subjective'],'[OTHER]','[/OTHER]');
        $exist  = false;
        
        # ADD TO ARRAY IF DATA EXIST
        if ( isset($cchpi[0]) )
        {
          $exist = true;
          $sub['cc_hpi'] = array('data_cc_hpi' => trim($cchpi[0]));
        }

        if ( isset($pmh[0]) )
        {
          $exist = true;
          $sub['pmh'] = array('data_pmh' => trim($pmh[0]));
        }
        
        if ( isset($psh[0]) )
        {
          $exist = true;
          $sub['psh'] = array('data_psh' => trim($psh[0]));
        }

        if ( isset($alergi[0]) )
        {
          $exist = true;
          $sub['alergi'] = array('data_alergi' => trim($alergi[0]));
        }

        # fix_other
        if ( isset($s_other[0]) )
        {
          $exist = true;
          $sub['other'] = array('data_other' => trim($s_other[0]));
        }

        if ( !$exist )
          $sub['data_subjective'] = trim($r->fields['subjective']);

        ### END SUBJECTIVE

        ### PARSING OBJECTIVE
        # GET CONTENT BETWEEN CERTAIN TAGS
        $vital  = getContents($r->fields['objective'],'[VITAL]','[/VITAL]');
        $pexam  = getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]');
        $sexam  = getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]');
        $obser  = getContents($r->fields['objective'],'[OBSER]','[/OBSER]');
        $o_other= getContents($r->fields['objective'],'[OTHER]','[/OTHER]');
        $imgs   = $r->fields['gambar'];



        $exist  = false;
        
        # ADD TO ARRAY IF DATA EXIST
        if ( isset($vital[0]) )
        {
          $exist = true;
          $obj['vital'] = array('data_vital' => trim($vital[0]));
        }

        if ( isset($pexam[0]) )
        {
          $exist = true;
          if($imgs)
          {

            $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"Lihat Gambar","odids"=>$r->fields['gambar']);
          }
          else
          {
             $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"","odids"=>0);
          }
        }
        
        if ( isset($sexam[0]) )
        {
          $exist = true;
          $obj['sexam'] = array('data_sexam' => trim($sexam[0]));
        }

        if ( isset($obser[0]) )
        {
          $exist = true;
          $obj['obser'] = array('data_obser' => trim($obser[0]));
        }

        # fix_other
        if ( isset($o_other[0]) )
        {
          $exist = true;
          $obj['other'] = array('data_other' => trim($o_other[0]));
        }

        if ( !$exist ){
          $obj['data_objective'] = trim($r->fields['objective']);
        }




        ### END OBJECTIVE

        ### PARSING ASSESMENT
        # GET CONTENT BETWEEN CERTAIN TAGS
        $diagnosis  = getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
        $problem    = getContents($r->fields['assesment'],'[PROBLEM]','[/PROBLEM]');
        $pnote      = getContents($r->fields['assesment'],'[PNOTE]','[/PNOTE]');
        $a_other    = getContents($r->fields['assesment'],'[OTHER]','[/OTHER]');
        $exist  = false;
        
        # ADD TO ARRAY IF DATA EXIST
        if ( isset($diagnosis[0]) )
        {
          $exist = true;
          $ass['diagnosis'] = array('data_diagnosis' => trim($diagnosis[0]));
        }

        if ( isset($problem[0]) )
        {
          $exist = true;
          $ass['problem'] = array('data_problem' => trim($problem[0]));
        }
        
        if ( isset($pnote[0]) )
        {
          $exist = true;
          $ass['pnote'] = array('data_pnote' => trim($pnote[0]));
        }

        # fix_other
        if ( isset($a_other[0]) )
        {
          $exist = true;
          $ass['other'] = array('data_other' => trim($a_other[0]));
        }

        if ( !$exist )
          $ass['data_assesment'] = trim($r->fields['assesment']);

        ### END ASSESMENT

        ### PARSING PLANNING
        # GET CONTENT BETWEEN CERTAIN TAGS
        $order      = getContents($r->fields['planning'],'[ORDER]','[/ORDER]');
        $advice     = getContents($r->fields['planning'],'[ADVICE]','[/ADVICE]');
        $konsul     = getContents($r->fields['planning'],'[KONSUL]','[/KONSUL]');
        $orderokvk  = getContents($r->fields['planning'],'[ORDEROKVK]','[/ORDEROKVK]');
        $prescrip   = getContents($r->fields['planning'],'[PRESCRIP]','[/PRESCRIP]');
        $p_other    = getContents($r->fields['planning'],'[OTHER]','[/OTHER]');
        $exist      = false;
        
        # ADD TO ARRAY IF DATA EXIST
        if ( isset($order[0]) )
        {
          $exist = true;
          $pla['order'] = array('data_order' => trim($order[0]));
        }

        if ( isset($advice[0]) )
        {
          $exist = true;
          $pla['advice'] = array('data_advice' => trim($advice[0]));
        }
        
        if ( isset($konsul[0]) )
        {
          $exist = true;
          $pla['konsul'] = array('data_konsul' => trim($konsul[0]));
        }

        if ( isset($orderokvk[0]) )
        {
          $exist = true;
          $pla['orderokvk'] = array('data_orderokvk' => trim($orderokvk[0]));
        }

        if ( isset($prescrip[0]) )
        {
          $exist = true;
          $pla['prescrip'] = array('data_prescrip' => trim($prescrip[0]));
        }

        # fix_other
        if ( isset($p_other[0]) )
        {
          $exist = true;
          $pla['other'] = array('data_other' => trim($p_other[0]));
        }

        if ( !$exist )
          $pla['data_planning'] = trim($r->fields['planning']);

        ### END ASSESMENT

        $data_intruksi = trim($r->fields['intruksi']);
        $exist = false;

        $block_verif = '';

        if ($data_intruksi != '')
        {
          $exist = true;
          $int['data_intruksi'] = $data_intruksi;

          if ( $r->fields['is_verif'] == 't' )
          {
            $ctn_verif = array('ctn_verif_true' => true);
          }
          else
          {
            $ctn_verif = array('ctn_verif_false' => true);
          }

          ## ADD TO DATA
          $data['DataSOAP'][] = array_merge(
                                  array(
                                    'id'          => $r->fields['id'],
                                    'inc'         => $inc++,
                                    'source'      => $r->fields['source'],
                                    'diag_date'   => $r->fields['diag_date'],
                                    'diag_time'   => $r->fields['diag_time'],
                                    'doctor'      => $r->fields['doctor'],
                                    'is_verif'    => $r->fields['is_verif'],
                                    'verif_date'  => $r->fields['verif_date'],
                                    'verif_time'  => $r->fields['verif_time'],
                                    'verif_by'    => $r->fields['verif_by'],
                                    'nomor_class' => '2'
                                  ),

                                  array('BlockVerifPerawat'  => $ctn_verif),
                                  array('DataSubjective'     => $sub),
                                  array('DataObjective'      => $obj),
                                  array('DataAssesment'      => $ass),
                                  array('DataPlanning'       => $pla),
                                  array('DataIntruksi'       => $int)
                                );
        }
        else
        {
          ## ADD TO DATA
          $data['DataSOAP'][] = array_merge(
                                  array(
                                    'id'          => $r->fields['id'],
                                    'inc'         => $inc++,
                                    'source'      => $r->fields['source'],
                                    'diag_date'   => $r->fields['diag_date'],
                                    'diag_time'   => $r->fields['diag_time'],
                                    'doctor'      => $r->fields['doctor'],
                                    'nomor_class' => '3'
                                  ),

                                  array('DataSubjective' => $sub),
                                  array('DataObjective'  => $obj),
                                  array('DataAssesment'  => $ass),
                                  array('DataPlanning'   => $pla)
                                );
        }

        $r->moveNext();
      }

      $tpl = $base->_get_tpl('modules/patient/patient_notes/patient_notes.html');

      $_JWT = create_token();

      $ifirm = $base->dbGetone("SELECT ifirm_id FROM regpatient where regpid = '".$regpid."'");

      if($ifirm!='')
      {
        $penjamin = 1;
      }
      else
      {
        $penjamin = 0;
      }

      $data_regis = $base->dbQuery("SELECT is_inpatient, current_dept_nr FROM regpatient WHERE regpid = $regpid");
      $dept = $data_regis->fields['current_dept_nr'];
      $inpatient = $data_regis->fields['is_inpatient'];

      # combo box dokter untuk SOAP rawat inap
      $sqd = "SELECT a.name_real,a.pid FROM person a,emp b WHERE a.pid=b.pid AND a.is_dead='f' AND a.is_doctor='t' ORDER BY a.name_real   ";
      $rd = $base->dbquery($sqd);

      $dispdokter = 'hidden';
      $doc_id = '';

      if ( $is_admin ) $dispdokter = '';
      if ( $this->S['userdata']->is_doctor == 't' ) $doc_id = $this->S['userdata']->pid;

      $cbdok = $rd->getMenu2('soap_doc_id', $doc_id, true, false, 0, 'id="soap_doc_id" class="input-sm '.$dispdokter.'"');

      if ( $konsul_id > 0 )
      {
        $dokter_ref = $base->dbGetOne("SELECT get_name(doctor_reg) FROM konsul_dokter WHERE kdid = $konsul_id");
        $konsul_notes = $base->dbGetOne("SELECT konsul_note FROM konsul_dokter WHERE kdid = $konsul_id");
      }

      $tpl->assign(array(
        'RELPATH'         => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'PROFILE_HEADER'  => _getProfilePasientHeader ($base, $pid, $regnum, $_JWT, $regpid),
        'NAV'             => _getNav($base, $pid, $regnum, $_JWT, $regpid),
        'TPL_DATA'        => json_encode($data),
        'REGPID'          => $regpid,
        'ALERT'           => $alert,
        'VIFIRM'          => $penjamin,
        'IS_PERAWAT'      => $is_perawat,
        'IS_DOKTER'       => $is_dokter,
        'IS_ADMIN'        => $is_admin,
        'NURSE_DEPT'      => $nurse_dept,
        'admin_konten'    => $is_admin ? '' : 'hidden',
        'ranap_konten'    => $is_inp == 't' ? '' : 'hidden',
        'perawat_konten'  => $is_perawat || $is_admin ? '' : 'hidden',
        'dokter_konten'   => $is_dokter || $is_admin ? '' : 'hidden',
        'CBDOK'           => $cbdok,
        'randomId'        => uniqid('',true),
        'KDID'            => $konsul_id,
        'dokter_ref'      => $dokter_ref,
        'konsul_notes'    => $konsul_notes,
        'block_konsul'    => $konsul_id > 0 ? '' : 'hidden',
      ));

      # set javascript variable
      echo "<script>
              var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
              var _JWT = '".$_JWT."';
              var REGPID = ".$regpid.";
              var KDID = ".$konsul_id.";
              var PID = ".$pid.";
              var IS_PERAWAT = ".$is_perawat.";
              var IS_DOKTER = ".$is_dokter.";
              var IS_ADMIN = ".$is_admin.";
              var SHOW_DEPT = ".$show_dept.";
              var TAB = '".$tab."';
              var INP = '".$inpatient."';
              var _ISBILL = '".$is_bill."';
              var SAVESUCCESS = '".$saveSuccess."';
              var DEPT = '".$dept."';
            </script>";

      $tpl->echoParsedPage();
    }

    function sub_apiSaveSOAP($base)
    {
      # if ($this->S['userdata']->pid == 1) $base->db->debug = true;

      $regpid = @intval($this->get_var('regpid'));
      $data   = $this->get_var('data');

      $subjective = $this->_parseDataSOAP($data['subjective'], 'subjective');
      $objective  = $this->_parseDataSOAP($data['objective'], 'objective');
      $assesment  = $this->_parseDataSOAP($data['assesment'], 'assesment');
      $planning   = $this->_parseDataSOAP($data['planning'], 'planning');

      $nurse_dept = $data['nurse_dept'];

      $user       = $this->S['userdata']->pid;
      $inpatient  = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");
      $tipe_soap  = $this->get_var('tipe');
      $kode_trans = intval($this->get_var('kode_trans', 0));
      $dokter     = intval($this->get_var('doc_id'));

      $okvk_id    = intval($data['okvk_id']);
      $okvk_tipe  = $data['okvk_tipe'];

      $base->db->beginTrans();

      /* start ambil data gambar dari temp soap */
      $data_img = "null";

      $get_img = $base->dbGetone("SELECT other_notes FROM temp_soap_data WHERE tipe = 'img' AND regpid = '".$regpid."'");

      $addField = ''; $addFieldValue = ''; $diag_date = 'NOW()';

      # masuk kesini jika revisi SOAP
      if ( $data['revisi_id'] )
      {
        $addField = ",revisi_id,revisi_time";
        $addFieldValue = ",".$data['revisi_id'].",'NOW()'";
      }

      if ( $data['konsul_id'] > 0 )
      {
        $addField = ",konsul_id";
        $addFieldValue = ",".$data['konsul_id'];
      }

      if($get_img)
      {
        $data_img = $get_img;
      }
      /* end ambil data gambar dari temp soap */

      if ( $inpatient == 't' ) # rawat inap masuk kesini
      {
        if ( $tipe_soap == 'dokter' )
        {
          $get_hcid = $this->get_patient_default_hcid($base, $regpid);

          $q = "INSERT INTO kunjungan_dokter(subjective, objective, assesment, planning, tgl_kunjungan, regpid, pid, hcid, create_id, modify_id $addField)
                VALUES('$subjective', '$objective', '$assesment', '$planning', '$diag_date', $regpid, $dokter,'".$get_hcid."', $user, $user $addFieldValue)";
        }
        else if ( $tipe_soap == 'perawat' )
        {
          $fisio = 'f'; $gizi = 'f'; $farmasi = 'f';
          if ( $nurse_dept == 'fisio' ) $fisio = 't';
          if ( $nurse_dept == 'farmasi' ) $farmasi = 't';
          if ( $nurse_dept == 'gizi' ) $gizi = 't';

          $d = array();
          $d['subjective']         = $data['subjective'];
          $d['objective']          = $data['objective'];
          $d['assesment']          = $data['assesment'];
          $d['planning']           = $data['planning'];
          $d['intruksi']           = $data['intruksi'];
          $d['regpid']             = $regpid;
          $d['tanggal']            = $diag_date;
          $d['is_farmasi']         = $farmasi;
          $d['is_gizi']            = $gizi;
          $d['is_fisioterapi']     = $fisioterapi;
          $d['create_id']          = $user;

          $sql = "SELECT * FROM ops_catper WHERE catperid = -1";
          $rs = $base->dbQuery($sql);
          $q = $base->db->getInsertSQL($rs,$d);
        }
      }
      else # rawat jalan masuk kesini
      {
        if ( $tipe_soap == 'dokter' )
        {
          $q = "INSERT INTO ops_diagnosa(subjective, objective, assesment, planning, diag_date, referrer_diag_date, regpid, doctor_id, image $addField)
                VALUES('$subjective', '$objective', '$assesment', '$planning', $diag_date, 'NOW()', $regpid, $dokter,'".$data_img."' $addFieldValue)";
        }
        else if ( $tipe_soap == 'perawat' )
        {
          $d = array();
          $d['subjective']         = $data['subjective'];
          $d['objective']          = $data['objective'];
          $d['assesment']          = $data['assesment'];
          $d['planning']           = $data['planning'];
          $d['intruksi']           = $data['intruksi'];
          $d['regpid']             = $regpid;
          $d['diag_date']          = $diag_date;
          $d['referrer_diag_date'] = 'NOW()';
          $d['doctor_id']          = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");
          $d['create_id']          = $user;

          $sql = "SELECT * FROM ops_diagnosa_perawat WHERE odpid = -1";
          $rs = $base->dbQuery($sql);
          $q = $base->db->getInsertSQL($rs,$d);
        }
      }

      /*if ( $ok )
      {*/
        $ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");

        # insert laboratorium
        $ok = $this->_insertOrderLab($base, $regpid, $ifirm_id);
        if ( !$ok ){
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert lab')));
        }

        # insert radiologi
        $ok = $this->_insertOrderRad($base, $regpid, $ifirm_id);
        if ( !$ok ){
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert rad')));
        }
        
        # insert tindakan
        $ok = $this->_insertTindakan($base, $regpid, $ifirm_id);
        if ( !$ok ){
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert tdk')));
        }

        # insert peralatan
        $ok = $this->_insertEquipment($base, $regpid, $ifirm_id);
        if ( !$ok ){
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert equ')));
        }

        # insert hemodialisa
        $ok = $this->_insertOrderHemo($base, $regpid, $ifirm_id);
        if ( !$ok ){
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert equ')));
        }

        # insert rehab medik
        $ok = $this->_insertOrderRehab($base, $regpid, $ifirm_id);
        if ( !$ok ){
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert equ')));
        }

        # insert gizi
        $ok = $this->_insertGizi($base, $regpid, $ifirm_id);
        if ( !$ok ){
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert equ')));
        }

        # insert alergi
        $ok = $this->_insertAlergi($base, $regpid, $ifirm_id);
        if ( !$ok ){
          $base->db->rollBackTrans();
         die(json_encode(array('success'=>false, 'msg'=>'gagal insert alergi')));
        }

        # insert ICD
        $ok = $this->_insertICD($base, $regpid, $ifirm_id);
        if ( !$ok ){
          $base->db->rollBackTrans();
         die(json_encode(array('success'=>false, 'msg'=>'gagal insert ICD')));
        }

        # insert Konsul
        $ok = $this->_insertKonsul($base, $regpid, $ifirm_id);
        if ( !$ok ){
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert konsul')));
        }

        # insert resep
        $ok = $this->_insertResep($base, $regpid, $ifirm_id);
        if ( !$ok ){
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert resep')));
        }

        # insert OK / VK
        $ok = $this->_insertOKVK($base, $regpid, $ifirm_id);
        if ( !$ok ){
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert OK VK')));
        }

        $q_del = "DELETE FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user AND DATE(entry_time) = DATE(NOW())";
        $ok = $base->dbQuery($q_del);

        if ( !$ok ){
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal hapus temp_soap_data')));
        }

        if ( $ok )
        {
          $ok = $base->dbQuery($q);

          if ( !$ok ) {
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'gagal insert SOAP : ' . _clearErrorMsg($base->db->errormsg()) )));
          }
        }

        if ( $base->db->debug  )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'DEBUG')));
        }

        # commit data & unset SOAP session
        if ( $ok )
        {
          $base->db->commitTrans();
          unset($_SESSION['SOAP'][$regpid][$user]);
          die(json_encode(array('success'=>true, 'msg'=>'SOAP berhasil disimpan')));
        }
      /*}
      else
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'SOAP GAGAL disimpan')));
      }*/

    }

    function _insertResep($base, $regpid, $ifirm_id)
    {

      $user = $_SESSION['userdata']->pid;

      $q = "SELECT a.kode_trans
            FROM transaksi_daily a
            WHERE a.noreg = $regpid AND a.create_id = $user AND a.is_draft = 't' AND DATE(a.create_time) = DATE('NOW()')";
      $r = $base->dbQuery($q);

      if( $r->EOF )
        return true;

      # ubah status resep elektronik
      if ( !$r->EOF )
      {
        $ok = $base->dbQuery("UPDATE transaksi_daily SET is_draft = 'f' WHERE kode_trans = " . $r->fields['kode_trans']);

        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=> _clearErrorMsg($base->db->errormsg()) )));
        }

        if($ok)
        {
          $reco = array();
          $reco['regpid']       = $regpid;
          $reco['pid']          = $_SESSION['userdata']->pid;
          $reco['src']          = 'Dokter';
          $reco['description']  = 'Resep Dokter';
          $reco['create_id']    = $_SESSION['userdata']->pid;
          $reco['modify_id']    = $_SESSION['userdata']->pid;
          $reco['kode_trans']   = $kode_trans;
          $sql = "SELECT * FROM note_patient WHERE 1=2";
          $rs  = $base->dbQuery($sql);
          $sqli = $base->db->getInsertSql($rs,$reco);
          $ok = $base->dbQuery($sqli);
        }

        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=> _clearErrorMsg($base->db->errormsg()) )));
        }
      }

      if ( $base->db->debug )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=> 'DEBUG RESEP' )));
      }

      return true;
    }

    function _insertOKVK($base, $regpid, $ifirm_id)
    {
      $user = $_SESSION['userdata']->pid;

      $q = "SELECT ootid as id, 'operation' as tipe
            FROM or_order_temp
            WHERE regpid = $regpid AND create_id = $user

            UNION ALL

            SELECT obtid as id, 'labor' as tipe
            FROM ob_order_temp
            WHERE regpid = $regpid AND create_id = $user";

      $r = $base->dbQuery($q);

      if ( $r->EOF )
        return true;

      # jika ada order OK / VK
      if ( !$r->EOF )
      {
        require_once('../ot_labor_record/ot_labor_record.php');
        $ot = new ot_labor_record($base, '_dummy');

        while ( !$r->EOF )
        {
          $ok = $ot->_updateTempToRealFromSoap($base, $r->fields['tipe'], $r->fields['id']);

          if ( !$ok )
          {
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'gagal insert OK VK ' . _clearErrorMsg($base->db->errormsg()) )));
          }

          $r->moveNext();
        }
        
      }

      if ( $base->db->debug )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=> 'DEBUG RESEP' )));
      }

      return true;
    }

    function _insertKonsul($base, $regpid, $ifirm_id)
    {
      # $base->db->debug = true;
      $user = $_SESSION['userdata']->pid;

      if ( !$regpid ) { die(json_encode(array('success'=>false, 'msg'=>'regpid kosong (konsul)'))); }

      $q = "SELECT * FROM temp_soap_data WHERE LOWER(tipe) = 'konsul' AND user_id = $user AND date(entry_time) = date('NOW()') AND regpid = $regpid";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        return true;

      $ok = true;

      while ( !$r->EOF )
      {
        $tipe       = $r->fields['tipe_konsul'];
        $tgl_konsul = $r->fields['tgl_konsul'];
        $dsid       = $r->fields['data_id'];
        $d_perujuk  = $r->fields['other_notes'];
        $catatan    = $r->fields['notes'];

        if ( $dsid < 0 )
        {
          $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
          $ok = $this->sub_apiSaveKonsulRanapSoap($base, $regpid, $pid, $dsid, $d_perujuk, $catatan);

          if ( !$ok )
          {
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=> _clearErrorMsg($base->db->errormsg()) )));
          }
        }
        else
        {
          $ok = $this->sub_apiSaveKonsulSingle($base, $regpid, $tipe, $tgl_konsul, $dsid, $d_perujuk, $catatan);

          if ( !$ok )
          {
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=> _clearErrorMsg($base->db->errormsg()) )));
          }
        }

        $r->moveNext();
      }

      if( $base->db->debug == true )
      {
        $base->db->rollBackTrans();
        echo "DEBUG INSERT KONSUL";
        return false;
        die();
      }

      return true;
    }

    // jika ada perubahan di function ini, harus update juga di function sub_apiSaveOrderLab($base)
    function _insertOrderLab($base, $regpid, $ifirm_id)
    {
      // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

      $user   = $this->S['userdata']->pid;
      $regpid = @intval($regpid);

      if ( !$regpid ) die('regpid kosong (lab) '.$regpid);

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'lab' AND user_id = $user AND DATE(entry_time) = DATE(NOW())";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        return true;

      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      $fgid   = $this->get_patient_fgid($base, $regpid);

      if ( !$fgid ) die('fgid kosong');
      
      $periode_date  = $this->_get_tanggal_periode_tarif($base, $regpid, 'now()');

      
      $locid  = $base->dbGetone("SELECT NEXTVAL('laboratory_order_chem_locid_seq') AS maks");
      $doc_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");
      $cito   = $r->fields['cito'] == 't' ? 'on' : '';

      if ($doc_id == '') $doc_id = NULL;
            
      $data = array();
      $sqli = array();

      # insert into lab_order_chem
      $data['locid']        = $locid;
      $data['regpid']       = $regpid;
      $data['doctor_id']    = $doc_id;
      $data['sampling_date']= 'NOW()';
      $data['tester_id']    = $r->fields['doc_id'];
      $data['create_id']    = $user;
      $data['hcid']         = $hcid;
      $data['status']       = $cito;
      $data['diag_klinik']  = $r->fields['other_notes'];
      $sql = "SELECT * FROM laboratory_order_chem WHERE 1=2";
      $rs  = $base->db->Execute($sql);
      $sqli[] = $base->db->getInsertSql($rs,$data);

      $no_urut = 1;

      while( !$r->EOF )
      {

        $lpid = $r->fields['data_id'];
        $qty  = $r->fields['qty'];
        $cito = $r->fields['cito'];

        $tdkname = $base->dbgetone("SELECT lpname FROM laboratory_param WHERE lpid = $lpid");

        $check_tarif = "SELECT d.tarif
                        FROM laboratory_tarif d
                        WHERE d.hcid = $hcid and d.lpid = $lpid and d.fgid = $fgid
                          AND DATE(periode_start) <= DATE('$periode_date') AND is_active IS TRUE AND tarif > 0
                        ORDER BY periode_start DESC
                        LIMIT 1";
        $harga = $base->dbGetone($check_tarif);

        # kalau harga nol, cek tarif standard
        if( ($harga == null) || ($harga < 1) )
        {
          $tdkname = $base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid = $lpid");
          $check_tarif = "SELECT d.tarif
                          FROM laboratory_tarif d
                          WHERE d.hcid = $hcid and d.lpid = $lpid and d.fgid = 1
                            AND DATE(periode_start) <= DATE('$periode_date') AND is_active IS TRUE AND tarif > 0
                          ORDER BY periode_start DESC
                          LIMIT 1";
          $harga = $base->dbGetone($check_tarif);
        }
        
        # kalau masih nol, gagal input
        if( ($harga == null) || ($harga < 1) )
          die(json_encode(array('success'=>false, 'msg'=>'BELUM ADA TARIF untuk tindakan : ' . $tdkname)));

        $sql_nn = "SELECT tipe_hasil FROM laboratory_param WHERE lpid = $lpid";
        $rs_nn = $base->db->Execute($sql_nn);
  
        $nreff_p = explode('::',$this->_get_nilai_normal2($base, $regpid, $lpid, $sql_nn->fields['tipe_hasil'], ''));
        $nilai_normal_p = $nreff_p[2];
        $note_nnormal_p = $nreff_p[4];
  
        $data['locid']          = $locid;
        $data['lpid']           = $lpid;
        $data['create_id']      = $user;
        $data['harga_rujukan']  = $harga;
        $data['is_cito']        = $cito;
        $data['is_bill']        = true;
        $data['no_urut']        = $no_urut;
        $data['nnormal']        = $nilai_normal_p;
        $data['note_nnormal']   = $note_nnormal_p;
        $data['id_parent']      = 1;
        $sql = "SELECT * FROM laboratory_order_chem_detail WHERE 1=2";
        $rs = $base->db->Execute($sql);
        $sqli[] = $base->db->getInsertSql($rs,$data);

        $sql_child = "SELECT * FROM laboratory_param_detail a, laboratory_param b WHERE a.lpid = b.lpid and a.lpid_parent = $lpid ORDER BY a.lpid_urut";
        $rs_child = $base->dbquery($sql_child);

        while( !$rs_child->EOF )
        {
          $nreff = explode('::',$this->_get_nilai_normal2($base, $regpid, $rs_child->fields['lpid'], $rs_child->fields['tipe_hasil'], ''));
          $nilai_normal = $nreff[2];
          $note_nnormal = $nreff[4];
                      
          $sql_sub = "SELECT b.lpid, '' AS hasil, a.lpid_urut 
                      FROM laboratory_param_detail a, laboratory_param b 
                      WHERE a.lpid = b.lpid AND a.lpid_parent = ".$rs_child->fields['lpid']." 
                      ORDER BY a.lpid_urut";
          $rs_sub = $base->dbquery($sql_sub);
                  
          $sub_data    = '';
          $sub_nnormal = '';
                   
          $sqli[] = "INSERT INTO laboratory_order_chem_detail(
                                  locid, lpid_parent, lpid, modify_id, create_id, harga_rujukan, is_cito, is_bill
                                  ,subdata, nnormal, nnormal_sub, no_urut, lgdid, id_parent, note_nnormal) 
                            VALUES(
                                  $locid, $lpid, ".$rs_child->fields['lpid'].", $user, $user, 0, false, false
                                  ,'$sub_data', '$nilai_normal', '$sub_nnormal', $no_urut, NULL, 2, '$note_nnormal')";

          while( !$rs_sub->EOF )
          {
            $sub_nreff = explode('::',$this->_get_nilai_normal2($base,$regpid,$rs_sub->fields['lpid'],$rs_sub->fields['tipe_hasil'],''));
            $sub_nilai_normal = $sub_nreff[2];
            $sub_note_nnormal = $sub_nreff[4];
                          
            $sql_sub_sub = "SELECT b.lpid, '' AS hasil 
                            FROM laboratory_param_detail a, laboratory_param b 
                            WHERE a.lpid = b.lpid AND a.lpid_parent = ".$rs_sub->fields['lpid']." 
                            ORDER BY a.lpid_urut";
            $rs_sub_sub = $base->dbquery($sql_sub_sub);
             
            # untuk membuat lodid baru
            $sqli[] = "INSERT INTO laboratory_order_chem_detail(
                                    locid, lpid_parent, lpid, modify_id, create_id, harga_rujukan, is_cito, is_bill
                                    ,nnormal, no_urut, lgdid, id_parent, note_nnormal)
                              VALUES(
                                    $locid, ".$rs_child->fields['lpid'].", ".$rs_sub->fields['lpid'].", $user, $user, 0, false, false
                                    ,'".$sub_nilai_normal."', $no_urut, NULL, 3, '$sub_note_nnormal')";
          
            while( !$rs_sub_sub->EOF )
            {            
              $sub2_nreff        = explode('::',$this->_get_nilai_normal2($base,$regpid,$rs_sub_sub->fields['lpid'],$rs_sub_sub->fields['tipe_hasil'],''));
              $sub2_nilai_normal = $sub2_nreff[2];
              $sub2_note_nnormal = $sub2_nreff[4];
              
              # untuk membuat lodid baru
              $sqli[] = "INSERT INTO laboratory_order_chem_detail(
                                      locid, lpid_parent, lpid, modify_id, create_id, harga_rujukan, is_cito, is_bill
                                      ,nnormal, no_urut, lgdid, id_parent, note_nnormal)
                                VALUES(
                                      $locid, ".$rs_sub->fields['lpid'].", ".$rs_sub_sub->fields['lpid'].", $user, $user, 0, false, false
                                      ,'".$sub2_nilai_normal."', $no_urut, NULL, 4, '$sub2_note_nnormal')";
          
              $rs_sub_sub->movenext();
            }
                       
            $rs_sub->movenext(); 
          }

          $rs_child->moveNext();
        }

        $no_urut++;
        $r->moveNext();
      }

      # semua order yg dari modal order planning is_validnya false, diubah saat simpan SOAP
      $recConfirm = array();
      $note       = array();

      if ( $ifirm_id )
      {
        $recConfirm['is_valid'] = 'f';
        $note['is_closed']      = 'f';
      }
      else
      {
        $recConfirm['is_valid'] = 't';
        $note['is_closed']      = 't';
      }

      # update is_valid laboratory_order_chem
      $sql = "SELECT * from laboratory_order_chem WHERE locid = $locid";
      $rs = $base->db->Execute($sql);
      $sqli[] = $base->db->getUpdateSql($rs,$recConfirm);

      # insert into note_patient
      $note['locid']        = $locid;
      $note['regpid']       = $regpid;
      $note['pid']          = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $note['src']          = 'laboratorium';
      $note['description']  = 'Order Laboratorium';
      $note['create_id']    = $note['modify_id'] = $user;

      $sql = "SELECT * FROM note_patient WHERE 1=2"; 
      $rs  = $base->db->Execute($sql);
      $sqli[] = $base->db->getInsertSql($rs,$note);

      # $base->db->beginTrans();

      # loop setiap query dan execute
      foreach($sqli as $k => $v)
      {
        $ok = $base->db->Execute($v);
        if( !$ok )
          break;
      }
    
      if( $base->db->debug == true )
      {
        $base->db->rollBackTrans();
        echo "DEBUG INSERT LAB";
        return false;
        die();
      }

      if( !$ok )
      {
        $this->errmsg = $base->getLang('Kesalahan Insert Order Lab.' . _clearErrorMsg($base->db->errormsg()) );
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
          
      # $base->db->commitTrans();
      $base->kcfg['soft_error'] = false;
      return true;
    }

    // jika ada perubahan di function ini, harus update juga di function sub_apiSaveOrderRad($base)
    function _insertOrderRad($base, $regpid, $ifirm_id)
    {
      # $base->db->debug = true;

      $user   = $this->S['userdata']->pid;
      $regpid = @intval($regpid);

      if ( !$regpid ) die('regpid kosong (rad) '.$regpid);

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'rad' AND user_id = $user AND DATE(entry_time) = DATE(NOW())";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        return true;

      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      $fgid   = $this->get_patient_fgid($base, $regpid);

      if ( !$fgid ) die('fgid kosong');
      
      $periode_date  = $this->_get_tanggal_periode_tarif($base, $regpid, 'now()');

      $ok = true;
      $base->kcfg['soft_error'] = true;
      # $base->db->beginTrans();
      $ins_failed = 0;      

      $romid = $base->dbGetOne("SELECT NEXTVAL('radiologi_order_mst_romid_seq')");

      $doc_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");

      if( $r->fields['doc_id'] == '' )
      {
        $sql_inst = "INSERT INTO radiologi_order_mst(romid, tgl_order, regpid, diag_klinik, perujuk_id)
                                             VALUES ($romid, '{$periode_date}', $regpid, '".$r->fields['other_notes']."', ".$doc_id.")";
      }
      else
      {
        $sql_inst = "INSERT INTO radiologi_order_mst(romid, tgl_order, regpid, tester_id, diag_klinik, perujuk_id) 
                                             VALUES ($romid, '{$periode_date}', $regpid, ".$r->fields['doc_id'].", '".$r->fields['other_notes']."', ".$doc_id.")";
      }

      if($ok) $ok = $base->db->Execute($sql_inst);
      
      $ins_failed += (!$ok) ? 1 : 0;

      while ( !$r->EOF )
      {
        $is_notread = 'f';

        $cito = $r->fields['cito'];
          
        if($r->fields['doc_id'] == '')
        {
          $sql = "INSERT INTO radiologi_order(
                                regpid, tgl_order, rsid, hcid, modify_id, create_id
                                ,romid, is_cito, is_notread) 
                          VALUES(
                                '$regpid', '{$periode_date}', ".$r->fields['data_id'].", ".$hcid.", $user, $user
                                ,$romid, '$cito', '$is_notread')";
        }
        else
        {
          $sql = "INSERT INTO radiologi_order(
                                regpid,tgl_order,tester_id,rsid,hcid,modify_id,create_id
                                ,romid,is_cito,is_notread)
                              VALUES(
                                '$regpid', '{$periode_date}', ".$r->fields['doc_id'].", ".$r->fields['data_id'].", ".$hcid.", $user, $user
                                ,$romid, '$cito', '$is_notread')";
        }

        if($ok) $ok = $base->db->Execute($sql);
        else break;
        $ins_failed += (!$rs) ? 1 : 0;

        $r->moveNext();
      }

      $data = array();

      if ( $ifirm_id )
      {
        $ok = $base->dbQuery("UPDATE radiologi_order_mst SET is_valid = 'f' WHERE romid = $romid");
        $data['is_closed'] = 'f';
      }
      else
      {
        $ok = $base->dbQuery("UPDATE radiologi_order_mst SET is_valid = 't' WHERE romid = $romid");
        $data['is_closed'] = 't';
      }
      
      # insert into note_patient
      $data['pid']          = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $data['create_id']    = $data['modify_id'] = $this->S['userdata']->pid;
      $data['src']          = 'Radiologi';
      $data['description']  = 'Radiologi Test Order';
      $data['regpid']       = $regpid;
      $data['romid']        = $romid;
      
      $sql = 'SELECT * FROM note_patient WHERE 1=2';
      $rs  = $base->db->Execute($sql);
      $sql = $base->db->getInsertSql($rs, $data);

      if($ok) $ok = $base->dbQuery($sql);
      
      if( !$ok || $base->db->debug )
      {
        $base->db->rollBackTrans();
        die('DEBUG ERROR');
      } 

      # $base->db->commitTrans();

      $base->kcfg['soft_error'] = false;
      
      return true;
    }

    // jika ada perubahan di function ini, harus update juga di function sub_apiSaveTindakan($base)
    function _insertTindakan($base, $regpid, $ifirm_id)
    {
      // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

      if ( !$regpid ) die('regpid kosong (tdk) ' . $regpid);

      $pid  = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $user = $this->S['userdata']->pid;

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND (tipe = 'tdk' OR lower(tipe) IN (SELECT lower(x.dept_code) FROM department x WHERE x.dept_type='1' AND x.is_dept_list='3')) AND user_id = $user AND DATE(entry_time) = DATE(now())";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        return true;

      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      $kebtid = $this->get_var('kebtid','1');
      $foc    = $this->get_var('foc', 'n');
      $foc    = ($kebtid == '2') ? 'n' : 'n';

      $regsql = "SELECT current_dept_nr, to_char(reg_date,'dd-mm-yyyy hh:mi') as regdet, reg_date, is_phone_call 
                 FROM regpatient 
                 WHERE regpid = $regpid";
      $regres = $base->dbQuery($regsql);
      $mydid      = $regres->fields['current_dept_nr'];
      $reg_date   = $regres->fields['regdet'];
      $tgl_reg_db = $regres->fields['reg_date'];
      $oncall     = $regres->fields['is_phone_call'];

      # setup fgid
      if( !$ifirm_id )
        $fgid = "1";
      else
        $fgid = $base->dbGetone("SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = $regpid");

      if( ( $fgid == null ) || ( $fgid == "" ) ){ die(json_encode(array('success'=>false, 'msg'=>'FGID null'))); }
      
      # setup is_order
      $is_orderable = $this->is_orderable($base,$regpid);
      if( $is_orderable != 1 )
        die(json_encode(array('success'=>false, 'msg'=>'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.')));

      $sql   = "SELECT * FROM patient_tindakan WHERE 1=2";
      $rs    = $base->db->Execute($sql);

      $tm = date('Y-m-d H:i',time());

      $record = array();
      $record['tgl_tindakan']     = $tm;
      $record['regpid']           = $regpid;
      $record['diagnosa']         = $this->get_var('diagnosa','');
      $record['create_id']        = $this->S['userdata']->pid;
      $record['modify_id']        = $this->S['userdata']->pid;   
      $record['paket_id']         = $this->get_var('paket_id', null);
      $record['is_tub']           = $foc;
      $record['doctor_id_k']      = $this->get_var('nurse_id','');
      $record['kebijakan_tarif']  = $kebtid;
      
      //disc
      $record['is_disc']             = $this->get_var('cdis','f');
      $record['disc_value']          = $this->get_var('discall');

      if( $oncall == 't' )
      {
        $oncall_persen = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'oncall_konsul_percen'");
        if($oncall_persen=='') $oncall_persen = 0;
        $record['is_oncall']                  = 't';
        $record['persentase_penambah_tarif']  = $oncall_persen;
      }

      $sqli = array();

      while ( !$r->EOF )
      {
        $doc_id = $r->fields['doc_id'];

        $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");

        if( $ttid == '' || $doc_id == 0 ) $ttid=1;

        $record['doctor_id']  = ($doc_id == '')? 0 : $doc_id;
        $record['ptiid']      = $r->fields['data_id'];
        $record['jumlah']     = $r->fields['qty'];
        $record['did']        = $r->fields['did'];

        $tdkname = $base->dbGetOne('SELECT tdkname FROM poly_tdk_list WHERE ptiid = '.$r->fields['data_id']);
        
        $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);
        
        $check_sql = "SELECT pttid,tarif_tdk 
                      FROM poly_tdk_tarif 
                      WHERE hcid = $hcid AND fgid = $fgid AND ttid = $ttid AND ptiid = ".$r->fields['data_id']." 
                        AND DATE(periode_start) <= DATE('".$periode_date."') AND COALESCE(tarif_tdk,0) > 0
                        AND is_active = 't'
                      ORDER BY periode_start DESC
                      LIMIT 1";
                
        $check_rs  = $base->db->Execute($check_sql);
        $tarifnya  = $check_rs->fields['tarif_tdk'];
        $pttid_new = $check_rs->fields['pttid'];
              
        # kalau masih kosong coba cek tarif group standard
        if( ($tarifnya == null) || ($tarifnya < 1) )
        {
          $check_sql = "SELECT pttid,tarif_tdk 
                        FROM poly_tdk_tarif 
                        WHERE hcid = $hcid AND fgid = 1 AND ttid = $ttid
                          AND ptiid = ".$r->fields['data_id']." AND DATE(periode_start) <= DATE('".$periode_date."')
                          AND COALESCE(tarif_tdk,0) > 0
                          AND is_active = 't'
                        ORDER BY periode_start DESC
                        LIMIT 1";
          $check_rs  = $base->db->Execute($check_sql);
          $tarifnya  = $check_rs->fields['tarif_tdk'];
          $pttid_new = $check_rs->fields['pttid'];  
        }
        
        # kalau masih kosong, batal input
        if( ($tarifnya == null) || ($tarifnya < 1) )
          die('BELUM ADA TARIF untuk tindakan : '.$tdkname);
         
        $record['pttid'] = $pttid_new;

        if( $r->fields['data_id'] == '-1' )
        {
          # cek dulu bill_patient_row
          $sql = "SELECT * FROM bill_patient_row WHERE regpid = $regpid AND bphid=6 ORDER BY cost_dr DESC LIMIT 1";
          $rscek = $base->dbQuery($sql);

          if( !$rscek->EOF )
          {
            if($foc == 'f' && $rscek->fields['bill_type'] != 'f')
            {
              $sqli[] = "UPDATE bill_patient_row SET bill_type = 'f', cost_dr = 0, amount = sales_rs_orig, discount = cost_dr_orig
                         WHERE regpid = $regpid AND bphid = 6";
            }
            elseif ($foc == 'n' && $rscek->fields['bill_type']!='n')
            {
              $sqli[] = "UPDATE bill_patient_row SET bill_type = 'n', cost_dr = cost_dr_orig, amount = (sales_rs_orig + cost_dr_orig), discount = 0
                         WHERE regpid = $regpid AND bphid = 6";
            }
          }
        }
        
        $sqli[] = $base->db->getInsertSQL($rs,$record);

        $r->moveNext();
      }

      $base->kcfg['soft_error'] = false;
      # $base->db->beginTrans();

      $rs = TRUE;
      foreach( $sqli as $x => $y )
      {
        $rs = $base->db->Execute($y);
        if( !$rs ) break;
      }
        
      if( $base->db->debug == true )
      {
        $base->db->rollBackTrans();
        die('DEBUG');
      }

      # error_reporting('E_ALL');
          
      if ($rs == false)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert Tindakan.' . _clearErrorMsg($base->db->errormsg()) );
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      
      # $base->db->commitTrans();       
      $base->kcfg['soft_error'] = false;
      return true;
    }

    // jika ada perubahan di function ini, harus update juga di function sub_apiSaveEquipment($base)
    function _insertEquipment($base, $regpid, $ifirm_id)
    {

      # $base->db->debug = true;

      if ( !$regpid ) die('regpid kosong (equ) ' . $regpid);

      $pid  = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $user = $this->S['userdata']->pid;

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'equ' AND user_id = $user AND DATE(entry_time) = DATE(now())";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        return true;

      $tdkdid = $r->fields['did'];
      $doc_id = $r->fields['doc_id'];

      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      $kebtid = $this->get_var('kebtid','1');
      $foc    = $this->get_var('foc', 'n');
      $foc    = ($kebtid == '2') ? 'n' : 'n';

      $regsql = "SELECT current_dept_nr, to_char(reg_date,'dd-mm-yyyy hh:mi') as regdet, reg_date, is_phone_call 
                 FROM regpatient 
                 WHERE regpid = $regpid";
      $regres = $base->dbQuery($regsql);
      $mydid      = $regres->fields['current_dept_nr'];
      $reg_date   = $regres->fields['regdet'];
      $tgl_reg_db = $regres->fields['reg_date'];
      $oncall     = $regres->fields['is_phone_call'];

      # setup fgid
      if( !$ifirm_id )
        $fgid = "1";
      else
        $fgid = $base->dbGetone("SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = $regpid");

      if( ( $fgid == null ) || ( $fgid == "" ) ){ die(json_encode(array('success'=>false, 'msg'=>'FGID null'))); }
            
      $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
      if( $ttid == '' || $doc_id == 0 ) $ttid=1;
      
      # setup is_order
      $is_orderable = $this->is_orderable($base,$regpid);
      if( $is_orderable != 1 )
        die(json_encode(array('success'=>false, 'msg'=>'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.')));
      
      $sql   = "SELECT * FROM patient_alat WHERE 1=2";
      $rs    = $base->db->Execute($sql);

      $tm = date('Y-m-d H:i',time());

      $record = array();
      $record['tgl_pakai'] = $tm;
      $record['regpid']    = $regpid;
      $record['doctor_id'] = $doc_id;
      $record['create_id'] = $this->S['userdata']->pid;
      $record['modify_id'] = $this->S['userdata']->pid;

      $sqli = array();

      while ( !$r->EOF )
      {
        $record['eqid']  = $r->fields['data_id'];          
        $record['numcount'] = $r->fields['qty'];

        $longname = $base->dbGetOne('SELECT longname FROM equipment WHERE eqid = '.$r->fields['data_id']);
        
        $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);

        $check_sql = "SELECT tarif_khusus,etid 
                        FROM equipment_tarif 
                        WHERE hcid=$hcid AND fgid=$fgid AND eqid=".$r->fields['data_id']." AND 
                            periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_khusus > 0 
                        ORDER BY periode_start DESC 
                        LIMIT 1";
                
        $check_rs  = $base->db->Execute($check_sql);
        $tarifnya  = $check_rs->fields['tarif_khusus'];
        $etid_new = $check_rs->fields['etid'];
              
        # kalau masih kosong coba cek tarif group standard
        if( ($tarifnya == null) || ($tarifnya < 1) )
        {
          $check_sql = "SELECT tarif_khusus,etid 
                        FROM equipment_tarif 
                        WHERE hcid=$hcid AND fgid=1 AND eqid=".$r->fields['data_id']." AND 
                            periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_khusus > 0 
                        ORDER BY periode_start DESC 
                        LIMIT 1";
          $check_rs  = $base->db->Execute($check_sql);
          $tarifnya  = $check_rs->fields['tarif_khusus'];
          $etid_new = $check_rs->fields['etid'];  
        }
        
        # kalau masih kosong, batal input
        if( ($tarifnya == null) || ($tarifnya < 1) )
          die('BELUM ADA TARIF untuk pemakaian alat : '.$longname);
         
        $record['etid'] = $etid_new;        
        
        $sqli[] = $base->db->getInsertSQL($rs,$record);

        $r->moveNext();
      }

      $base->kcfg['soft_error'] = false;
      # $base->db->beginTrans();

      $rs = TRUE;
      foreach( $sqli as $x => $y )
      {
        $rs = $base->db->Execute($y);
        if( !$rs ) break;
      }
        
      if( $base->db->debug == true )
      {
        $base->db->rollBackTrans();
        echo"<pre>";
        print_r($record);
        die('DEBUG');
      }
          
      if ($rs == false)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert Equipment.' . _clearErrorMsg($base->db->errormsg()) );
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      
      # $base->db->commitTrans();       
      $base->kcfg['soft_error'] = false;
      return true;
    }

    // jika ada perubahan di function ini, harus update juga di function sub_apiSaveOrderHemo($base)
    function _insertOrderHemo($base, $regpid, $ifirm_id)
    {

      # $base->db->debug = true;

      if ( !$regpid ) die('regpid kosong (hemo) ' . $regpid);

      $pid  = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $user = $this->S['userdata']->pid;

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'hemo' AND user_id = $user AND DATE(entry_time) = DATE(now())";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        return true;

      $tdkdid = $r->fields['did'];
      $doc_id = $r->fields['doc_id'];

      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      $kebtid = $this->get_var('kebtid','1');
      $foc    = $this->get_var('foc', 'n');
      $foc    = ($kebtid == '2') ? 'n' : 'n';

      $regsql = "SELECT current_dept_nr, to_char(reg_date,'dd-mm-yyyy hh:mi') as regdet, reg_date, is_phone_call 
                 FROM regpatient 
                 WHERE regpid = $regpid";
      $regres = $base->dbQuery($regsql);
      $mydid      = $regres->fields['current_dept_nr'];
      $reg_date   = $regres->fields['regdet'];
      $tgl_reg_db = $regres->fields['reg_date'];
      $oncall     = $regres->fields['is_phone_call'];

      # setup fgid
      if( !$ifirm_id )
        $fgid = "1";
      else
        $fgid = $base->dbGetone("SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = $regpid");

      if( ( $fgid == null ) || ( $fgid == "" ) ){ die(json_encode(array('success'=>false, 'msg'=>'FGID null'))); }
            
      $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
      if( $ttid == '' || $doc_id == 0 ) $ttid=1;
      
      # setup is_order
      $is_orderable = $this->is_orderable($base,$regpid);
      if( $is_orderable != 1 )
        die(json_encode(array('success'=>false, 'msg'=>'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.')));

      $tm = date('Y-m-d H:i',time());

      $base->kcfg['soft_error'] = true;
      # $base->db->beginTrans();
      $ok = true;

      $record = array();      
      $record['regpid']    = $regpid;
      $record['tester_id'] = $doc_id;
      $record['did'] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='hemodialisa'");
      $record['hcid'] = $hcid;
      $record['create_id'] = $this->S['userdata']->pid;
      $record['modify_id'] = $this->S['userdata']->pid;

      # jangmed order di registrasi yg sama
      $sqc = "SELECT jmid 
              FROM jangmed_order
              WHERE did = {$record['did']} AND regpid = $regpid
                AND date(tgl_order) = date(now())
              ORDER BY tgl_order DESC ";
      $rc = $base->db->Execute($sqc);

      if($rc->EOF) # kalau belum ada jangmednya buat baru
      {        
        $record['jmid']        = $base->dbGetOne("SELECT NEXTVAL('jangmed_order_jmid_seq')");
        $record['status']      = 'f';
        $record['is_billed']   = 'f';
        $record['tgl_order']   = $tm;        
        $record['diagnosa']    = $r->fields['other_notes'];
        
        $sql  = "SELECT * FROM jangmed_order WHERE jmid = -1";
        $rs   = $base->dbquery($sql);
        $sqli = $base->db->getInsertSql($rs,$record);
        $ok = $base->dbquery($sqli);
      }
      else # kalau sudah ada pakai jangmed lama
        $record['jmid'] = $rc->fields['jmid'];

      $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);

      $sql = "SELECT * FROM hemodialisa_tindakan_list WHERE 1=2";
      $rs_tdk = $base->db->Execute($sql);

      $sqli = array();

      while ( !$r->EOF )
      {
        $ptiid  = $r->fields['data_id'];          
        $record['numcount'] = $r->fields['qty'];

        $tdkname = $base->dbGetOne('SELECT tdkname FROM poly_tdk_list WHERE ptiid = '.$r->fields['data_id']);        

        $check_sql = "SELECT A.pttid, A.tarif_tdk  FROM poly_tdk_tarif A 
                      WHERE A.hcid = {$hcid} AND A.ptiid = {$r->fields['data_id']}                          
                          AND A.ttid = {$ttid} AND A.fgid = {$fgid}                          
                          AND periode_start <= '".$periode_date."' 
                          AND is_active ='t' AND tarif_tdk > 0 
                      ORDER BY periode_start DESC LIMIT 1";                
        $check_rs  = $base->db->Execute($check_sql);
        $tarifnya  = $check_rs->fields['tarif_tdk'];
        $pttid_new = $check_rs->fields['pttid'];
              
        # kalau masih kosong coba cek tarif group standard
        if( ($tarifnya == null) || ($tarifnya < 1) )
        {
          $check_sql = "SELECT A.pttid, A.tarif_tdk  FROM poly_tdk_tarif A 
                      WHERE A.hcid = {$hcid} AND A.ptiid = {$r->fields['data_id']}                          
                          AND A.ttid = {$ttid} AND A.fgid = 1                     
                          AND periode_start <= '".$periode_date."' 
                          AND is_active ='t' AND tarif_tdk > 0 
                      ORDER BY periode_start DESC LIMIT 1";
          $check_rs  = $base->db->Execute($check_sql);
          $tarifnya  = $check_rs->fields['tarif_tdk'];
          $pttid_new = $check_rs->fields['pttid'];
        }
        
        # kalau masih kosong, batal input
        if( ($tarifnya == null) || ($tarifnya < 1) )
          die('BELUM ADA TARIF untuk hemodialisa : '.$tdkname);

        $record['ptid']            = $base->dbGetOne("SELECT NEXTVAL('hemodialisa_tindakan_list_ptid_seq')");
        $record['pttid']           = $pttid_new;
        $record['tgl_tindakan']    = $tm;
        $record['ptiid']           = $ptiid;  

        if( $r->fields['qty'] > 1 )
        {
          $record['paket_parent_ptid'] = $rec['ptid'];
          $record['jml_tdk_paket']     = $r->fields['qty'];
        }
        else
        {
          $record['paket_parent_ptid'] = 'null';
          $record['jml_tdk_paket']     = 'null';
        }
        
        $sqli = $base->db->getInsertSql($rs_tdk,$record);
        if($ok) $ok = $base->db->Execute($sqli);
        else break;

        if ( $ifirm_id == 0 || $ifirm_id == '' )
        {
          $curr_ptid = $record['ptid'];

          // tindakan_hemodialisa, sub_medical_treatment_confirm
          //LoadClass('modules.person.patient.tindakan_hemodialisa');
          // $cf = new medical_treatment_confirm($base,$curr_ptid,$newregpid,$pid,$newjmid);
          //$konfirm = new tindakan_hemodialisa($base,'_dummy');

          $desc_tindakan  = $base->dbGetOne("SELECT b.tdkname FROM hemodialisa_tindakan_list a LEFT JOIN poly_tdk_list b ON a.ptiid = b.ptiid WHERE a.ptid = ".$curr_ptid);

          $this->Q['billid']        = $curr_ptid;
          $this->Q['regpid']        = $regpid;
          $this->Q['pid']           = $pid;
          $this->Q['jmid']          = $record['jmid'];
          $this->Q['is_orderable']  = 'true';
          $this->Q['desc']          = $desc_tindakan;
          $this->Q['from']          = 'patient';

          $this->sub_medical_treatment_confirm_hemo($base);
        }

        $r->moveNext();
      }      
        
      if( $base->db->debug == true )
      {
        $base->db->rollBackTrans();
        echo"<pre>";
        print_r($record);
        die('DEBUG');
      }
          
      if ($ok == false)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert Hemo.' . _clearErrorMsg($base->db->errormsg()) );
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      
      # $base->db->commitTrans();       
      $base->kcfg['soft_error'] = false;
      return true;
    }

    // jika ada perubahan di function ini, harus update juga di function sub_apiSaveOrderRehab($base)
    function _insertOrderRehab($base, $regpid, $ifirm_id)
    {

      # if($_SESSION['userdata']->pid==1) $base->db->debug = true;

      if ( !$regpid ) die('regpid kosong (rehab) ' . $regpid);

      $pid  = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $user = $this->S['userdata']->pid;

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'rhb' AND user_id = $user AND DATE(entry_time) = DATE(now())";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        return true;

      $tdkdid = $r->fields['did'];
      $doc_id = $r->fields['doc_id'];

      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      $kebtid = $this->get_var('kebtid','1');
      $foc    = $this->get_var('foc', 'n');
      $foc    = ($kebtid == '2') ? 'n' : 'n';

      $regsql = "SELECT current_dept_nr, to_char(reg_date,'dd-mm-yyyy hh:mi') as regdet, reg_date, is_phone_call 
                 FROM regpatient 
                 WHERE regpid = $regpid";
      $regres = $base->dbQuery($regsql);
      $mydid      = $regres->fields['current_dept_nr'];
      $reg_date   = $regres->fields['regdet'];
      $tgl_reg_db = $regres->fields['reg_date'];
      $oncall     = $regres->fields['is_phone_call'];

      # setup fgid
      if( !$ifirm_id )
        $fgid = "1";
      else
        $fgid = $base->dbGetone("SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = $regpid");

      if( ( $fgid == null ) || ( $fgid == "" ) ){ die(json_encode(array('success'=>false, 'msg'=>'FGID null'))); }
            
      $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
      if( $ttid == '' || $doc_id == 0 ) $ttid=1;
      
      # setup is_order
      $is_orderable = $this->is_orderable($base,$regpid);
      if( $is_orderable != 1 )
        die(json_encode(array('success'=>false, 'msg'=>'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.')));

      $tm = date('Y-m-d H:i',time());

      $base->kcfg['soft_error'] = true;
      # $base->db->beginTrans();
      $ok = true;

      $record = array();      
      $record['regpid']    = $regpid;
      $record['tester_id'] = $doc_id;
      $record['did'] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
      $record['hcid'] = $hcid;
      $record['create_id'] = $this->S['userdata']->pid;
      $record['modify_id'] = $this->S['userdata']->pid;

      # jangmed order di registrasi yg sama
      $record['jmid']        = $base->dbGetOne("SELECT NEXTVAL('rehab_jangmed_order_jmid_seq')");
      $record['status']      = 'f';
      $record['tgl_order']   = $tm;        
      $record['diagnosa']    = $r->fields['data_text'];
      $record['consul_ordered'] = $r->fields['other_notes'];
      
      $sql  = "SELECT * FROM rehab_jangmed_order WHERE jmid = -1";
      $rs   = $base->dbquery($sql);
      $sqli = $base->db->getInsertSql($rs,$record);
      $ok = $base->dbquery($sqli);      
        
      if( $base->db->debug == true )
      {
        $base->db->rollBackTrans();
        echo"<pre>";
        print_r($record);
        die('DEBUG');
      }
          
      if ($ok == false)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert Rehab.' . _clearErrorMsg($base->db->errormsg()) );
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      
      # $base->db->commitTrans();       
      $base->kcfg['soft_error'] = false;
      return true;
    }

    // jika ada perubahan di function ini, harus update juga di function sub_apiSaveGizi($base)
    function _insertGizi($base, $regpid, $ifirm_id)
    {

      # $base->db->debug = true;

      if ( !$regpid ) die('regpid kosong (gizi) ' . $regpid);    

      $user = $this->S['userdata']->pid;  

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'gizi' AND user_id = $user AND DATE(entry_time) = DATE(now())";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        return true;

      $doc_id = $r->fields['doc_id'];
      $diag = $r->fields['other_notes'];
      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      
      # setup is_order
      $is_orderable = $this->is_orderable($base,$regpid);
      if( $is_orderable != 1 )
        die(json_encode(array('success'=>false, 'msg'=>'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.')));           

      $sql = "SELECT * FROM jangmed_order WHERE 1=2";
      $rs = $base->dbquery($sql);

      $rec = array();
      $rec['tester_id'] = $doc_id;
      $rec['diagnosa'] = $diag;
      $rec['regpid'] = $regpid;
      $rec['create_id'] = $user;
      $rec['hcid'] = $hcid;
      $rec['did'] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='gizi'");
      $rec['from_doctor_id'] = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid={$regpid}");

      $sqli[] = $base->db->getInsertSQL($rs, $rec);

      $base->kcfg['soft_error'] = false;
      # $base->db->beginTrans();

      $rs = TRUE;
      foreach( $sqli as $x => $y )
      {
        $rs = $base->db->Execute($y);
        if( !$rs ) break;
      }
        
      if( $base->db->debug == true )
      {
        $base->db->rollBackTrans();
        echo"<pre>";
        print_r($record);
        die('DEBUG');
      }
          
      if ($rs == false)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert.' . _clearErrorMsg($base->db->errormsg()) );
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      
      # $base->db->commitTrans();       
      $base->kcfg['soft_error'] = false;
      return true;
    }

    function _insertAlergi($base, $regpid)
    {
      # $base->db->debug = true;

      if ( !$regpid ) die('regpid kosong (alg) ' . $regpid);

      $regpid = @intval($regpid);

      $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");

      if ( !$pid ) die('pid kosong');

      $q = "SELECT * FROM temp_soap_data WHERE tipe = 'alg' AND regpid = $regpid";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        return true;

      # $base->db->beginTrans();

      $ok = true;

      $obt_alergi = '';
      $ket_alergi = '';

      while ( !$r->EOF )
      {
        $data     = $r->fields['data_text'];
        $severity = $r->fields['qty'];
        $nor      = $r->fields['other_notes'] ? $r->fields['other_notes'] : 'NULL';
        $tipe     = strpos($r->fields['qty'], 'Other') === false ? 1 : 2;
        $entry_by = $r->fields['user_id'];

        # insert ke tabel baru
        $q = "INSERT INTO patient_alergi(pid, regpid, data, severity, nature_of_reaction, tipe, entry_by) VALUES($pid, $regpid, '$data', $severity, '$nor', $tipe, $entry_by)";
        $ok = $base->dbQuery($q);

        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die('gagal insert patient_alergi');
        }

        if ( $tipe == 1 )
          $obt_alergi .= $obt_alergi ? $data : ', ' . $data;
        else
          $ket_alergi .= $ket_alergi ? $data : ', ' . $data;

        $r->moveNext();
      }

      # insert / update ke tabel lama
      if ( $ok && ( $obt_alergi != '' || $ket_alergi != '' ) )
      {
        $check_exist = $base->dbGetOne("SELECT COUNT(genid) FROM general WHERE regpid = $regpid");
        if ( $check_exist > 0 )
        {
          $q = "UPDATE general SET alergi = 't', obt_alergi = '$obt_alergi', ket_alergi = '$ket_alergi' WHERE regpid = $regpid";
          $ok = $base->dbQuery($q);

          if ( !$ok )
          {
            $base->db->rollBackTrans();
            die('gagal update general > alergi');
          }
        }
        else
        {
          $q = "INSERT INTO general(regpid, alergi, obt_alergi, ket_alergi) VALUES($regpid, 't', '$obt_alergi', '$ket_alergi')";
          $ok = $base->dbQuery($q);

          if ( !$ok ){
            $base->db->rollBackTrans();
            die('gagal update general > alergi');
          }
        }
      }

      # $base->db->commitTrans();
      return true;
    }

    function _insertICD($base, $regpid)
    {
      # $base->db->debug = true;

      if ( !$regpid ) die('regpid kosong (icd) ' . $regpid);

      $regpid = @intval($regpid);

      $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");

      if ( !$pid ) die('pid kosong');

      $q = "SELECT * FROM temp_soap_data WHERE tipe = 'icd' AND regpid = $regpid";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        return true;

      $sqp = "SELECT DATE_PART('year', AGE(a.date_birth)) as umur
                    , DATE_PART('month', AGE(a.date_birth)) as umur_bln
                    , DATE_PART('day', AGE(a.date_birth)) as umur_hari 
              FROM person a
              WHERE a.pid = $pid";
      $rp = $base->dbQuery($sqp);

      $umur       = ($rp->fields['umur']) ? $rp->fields['umur'] : 0;
      $umur_bln   = ($rp->fields['umur_bln']) ? $rp->fields['umur_bln'] : date('m');
      $umur_hari  = ($rp->fields['umur_hari']) ? $rp->fields['umur_hari'] : date('d');

      # $base->db->beginTrans();

      $ok = true;

      while ( !$r->EOF )
      {
        $icdid    = $r->fields['data_id'];
        $is_utama = $r->fields['cito'];
        $user     = $r->fields['user_id'];

        $q = "INSERT INTO patient_icd(regpid, icdid, is_utama, create_time, create_id, umur, umur_bln, umur_hari) 
                            VALUES($regpid, $icdid, '$is_utama', 'NOW()', $user, $umur, $umur_bln, $umur_hari)";
        $ok = $base->dbQuery($q);

        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die('gagal insert patient_icd');
        }

        $r->moveNext();
      }

      # $base->db->commitTrans();
      return true;
    }

    function _parseDataSOAP($data, $field)
    {
      $ret = '';

      if ( is_array($data) )
      {
        foreach ($data as $k => $v) {
          if ( $v )
            $ret .= '['.$k.']'.str_replace("'", '"', $v).'[/'.$k.']';
        }
      }

      return $ret;
    }

    function sub_apiGetIcd($base)
    {
      # validate_token();

      # $base->db->debug = true;

      $param = strtolower($this->get_var('param'));

      $data = array();

      if ( $param )
      {
        $q = "SELECT icdid as id, kode || ' ' || nama as value
              FROM icd10
              WHERE 1 = 1 AND (LOWER(kode) LIKE '%$param%' OR LOWER(nama) LIKE '%$param%')";
        $r = $base->db->Execute($q);

        while ( !$r->EOF )
        {
          $data[] = $r->fields;
          $r->moveNext();
        }

        die(json_encode($data));
      }
      else
      {
        die(json_encode(array('success'=>false)));
      }
    }

    function sub_apiGetParamLab($base)
    {
      # validate_token();
      $param = strtolower($this->get_var('param'));
      $q = "SELECT b.lpid as id, COALESCE(a.lpgrname,'Undefined') || ' - ' || b.lpname as value
            FROM lab_paramgroup a
              INNER JOIN laboratory_param b ON b.lpgid = a.lpgid
            WHERE b.is_active IS TRUE AND (LOWER(a.lpgrname) LIKE '%$param%' OR LOWER(b.lpname) LIKE '%$param%')";
      $r = $base->db->Execute($q);

      $data = array();

      while( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      die(json_encode($data));
    }

    function sub_apiGetZatAktif($base)
    {
      $param = strtolower($this->get_var('param'));
      $q = "SELECT scode as id, sdesc as value FROM signa WHERE type = 5 AND lower(sdesc) LIKE '%$param%' ORDER BY sdesc";
      $r = $base->db->Execute($q);

      $data = array();

      while ( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      die(json_encode($data));
    }

    // jika ada perubahan di function ini, harus update juga di function _insertOrderLab($base)
    function sub_apiSaveOrderLab($base)
    {
      # if ($this->S['userdata']->pid == 1) $base->db->debug = true; # DEBUG
      # validate_token();
    
      $regpid                 = @intval($this->get_var('regpid'));
      $ifirm_id               = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");
      $tester_id              = @intval($this->get_var('tester_id'));
      #$jml                    = @intval($this->Get_Jumlah_Antri_Lab($base));
      #$num                    = $jml+1;
      $pid                    = @intval($this->get_var('pid'));
      #$no_urut                = $num;
      $create_id              = $this->S['userdata']->pid;
      
      $hcid                   = $this->get_patient_default_hcid($base, $regpid);
      $order_note             = $this->get_var('order_note', '');
      $sampling_date          = $this->get_var('ys').'-'.$this->get_var('ms').'-'.$this->get_var('ds') . ' ' . $this->get_var('js') . ':' . date("s");
      $data['sampling_date']  = $sampling_date;

      # disini tanggal sampling nya dioverride aja dengan tanggal skrg
      $sampling_date          = date('Y-m-d H:i:s');
      $data['sampling_date']  = date('Y-m-d H:i');

      $periode_date           = $this->_get_tanggal_periode_tarif($base, $regpid, $sampling_date);
      $lpid_arr               = $this->get_var('lpids');
      $qty_arr                = $this->get_var('qtys');
      $lgdid_arr              = $this->get_var('lgdids');
      $citos                  = $this->get_var('citos');
      $diag_klinik            = $this->get_var('diag_klinik');
      $ext_locid              = @intval($this->get_var('ext_locid', ''));

      if( $lpid_arr == "" )
      {
        die(json_encode(array('success'=>false, 'msg'=>'Parameter is null')));
      }
      else
      {
        $doc_id_reg = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");

        if ($doc_id_reg == '')
        {
          $sql_update = "UPDATE regpatient SET doctor_id = $tester_id, modify_id = '$create_id' WHERE regpid = '$regpid'" ;
          $rs_update = $base->db->Execute($sql_update);
        }

        $locid = $base->dbGetone("SELECT NEXTVAL('laboratory_order_chem_locid_seq') AS maks");

        $sql = "SELECT * FROM laboratory_order_chem WHERE 1=2";
        $rs  = $base->db->Execute($sql);

        $cito    = $this->get_var('cito', '');
        $doc_id  = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");

        if ($doc_id == '') $doc_id = NULL;
              
        # insert into lab_order_chem
        $data['locid']        = $locid;
        $data['regpid']       = $regpid;
        $data['doctor_id']    = $doc_id;
        $data['tester_id']    = $tester_id;
        $data['order_note']   = $order_note;
        $data['modify_id']    = $create_id;
        $data['create_id']    = $create_id;      
        $data['hcid']         = $hcid;
        $data['status']       = $cito;
        $data['diag_klinik']  = $diag_klinik;

        if ( !$ext_locid )
          $sqli[] = $base->db->getInsertSql($rs,$data);

        # insert into note_patient
        $note['locid']        = $locid;
        $note['regpid']       = $regpid;
        $note['pid']          = $pid;
        $note['src']          = 'laboratorium';
        $note['description']  = 'Order Laboratorium';
        $note['create_id']    = $note['modify_id'] = $create_id;
      
        # cari fgid
        $ifirm_id = $base->dbGetone("SELECT a.ifirm_id FROM regpatient a WHERE a.regpid = $regpid");
        if( !$ifirm_id ) $fgid = "1";
        else
        {
          $fgid = $base->dbGetone("SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = '$regpid'");
        }

        if( count(trim($hcid)) == 0 ){ die(json_encode(array('success'=>false, 'msg'=>"error.Parameter fgid null, cek tarif gagal"))); }
                  
        if( count(trim($hcid)) == 0 ){ die(json_encode(array('success'=>false, 'msg'=>"error.Parameter hcid null, cek tarif gagal"))); }

        # jika ext_locid ada / proses edit, berarti harus hapus dulu detailnya
        if ( $ext_locid )
        {
          $q = "DELETE FROM laboratory_order_chem_detail WHERE locid = $ext_locid";
          $ok = $base->dbQuery($q);
          $locid = $ext_locid;
        }

        $no_urut = 1;

        foreach( $lpid_arr as $lpid )
        {
          if( $qty_arr[$lpid] > 0 )
          {
            for( $qty=0; $qty < $qty_arr[$lpid]; $qty++ )
            {
              if( $lgdid_arr[$lpid] != '' )
                $val_lgdid = $lgdid_arr[$lpid];
              else
                $val_lgdid = 'null';

              $nil = $qty+1;
          
              # cek tarif lpid jika nol maka standarkan dan jika standar nol gagalkan
              $tdkname = $base->dbgetone("SELECT lpname FROM laboratory_param WHERE lpid = $lpid");
              $check_tarif = "SELECT d.tarif
                              FROM laboratory_tarif d
                              WHERE d.hcid = $hcid and d.lpid = $lpid and d.fgid = $fgid
                                AND DATE(periode_start) <= DATE('$periode_date') AND is_active IS TRUE AND tarif > 0
                              ORDER BY periode_start DESC
                              LIMIT 1";
              $harga = $base->dbGetone($check_tarif);

              # kalau harga nol, cek tarif standard
              if( ($harga == null) || ($harga < 1) )
              {
                $tdkname = $base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid = $lpid");
                $check_tarif = "SELECT d.tarif
                                FROM laboratory_tarif d
                                WHERE d.hcid = $hcid and d.lpid = $lpid and d.fgid = 1
                                  AND DATE(periode_start) <= DATE('$periode_date') AND is_active IS TRUE AND tarif > 0
                                ORDER BY periode_start DESC
                                LIMIT 1";
                $harga = $base->dbGetone($check_tarif);
              }
              
              # kalau masih nol, gagal input
              if( ($harga == null) || ($harga < 1) )
                die(json_encode(array('success'=>false, 'msg'=>'BELUM ADA TARIF untuk tindakan : ' . $tdkname)));
        
              $sql_nn = "SELECT tipe_hasil FROM laboratory_param WHERE lpid = $lpid";
              $rs_nn = $base->db->Execute($sql_nn);
        
              $nreff_p = explode('::',$this->_get_nilai_normal2($base, $regpid, $lpid, $sql_nn->fields['tipe_hasil'], ''));
              $nilai_normal_p = $nreff_p[2];
              $note_nnormal_p = $nreff_p[4];
        
              $data['locid']          = $locid;
              $data['lpid']           = $lpid;
              $data['modify_id']      = $create_id;
              $data['create_id']      = $create_id;
              $data['harga_rujukan']  = $harga;
              $data['group_deases']   = $this->get_var('gr'.$lpid.'');
              $data['is_cito']        = ($citos[$lpid] == 'true') ? 't' : 'f';
              $data['is_bill']        = true;
              $data['no_urut']        = $no_urut;
              $data['nnormal']        = $nilai_normal_p;
              $data['note_nnormal']   = $note_nnormal_p;
              $data['lgdid']          = $val_lgdid;
              $data['id_parent']      = 1;

              $sql = "SELECT * FROM laboratory_order_chem_detail WHERE 1=2";
              $rs = $base->db->Execute($sql);
              $sqli[] = $base->db->getInsertSql($rs,$data);
        
              $sql_child = "SELECT * FROM laboratory_param_detail a, laboratory_param b WHERE a.lpid = b.lpid and a.lpid_parent = $lpid ORDER BY a.lpid_urut";
              $rs_child = $base->dbquery($sql_child);

              while( !$rs_child->EOF )
              {
                $nreff = explode('::',$this->_get_nilai_normal2($base, $regpid, $rs_child->fields['lpid'], $rs_child->fields['tipe_hasil'], ''));
                $nilai_normal = $nreff[2];
                $note_nnormal = $nreff[4];
                            
                $sql_sub = "SELECT b.lpid, '' AS hasil, a.lpid_urut 
                            FROM laboratory_param_detail a, laboratory_param b 
                            WHERE a.lpid = b.lpid AND a.lpid_parent = ".$rs_child->fields['lpid']." 
                            ORDER BY a.lpid_urut";
                $rs_sub = $base->dbquery($sql_sub);
                        
                $sub_data    = array();
                $sub_nnormal = array();
                         
                $sqli[] = "INSERT INTO laboratory_order_chem_detail(
                                        locid, lpid_parent, lpid, modify_id, create_id, harga_rujukan, is_cito, is_bill
                                        ,subdata, nnormal, nnormal_sub, no_urut, lgdid, id_parent, note_nnormal) 
                                  VALUES(
                                        $locid, $lpid, ".$rs_child->fields['lpid'].", $create_id, $create_id, 0, false, false
                                        ,'$sub_data', '$nilai_normal', '$sub_nnormal', $no_urut, $val_lgdid, 2, '$note_nnormal')";

                while( !$rs_sub->EOF )
                {
                  $sub_nreff = explode('::',$this->_get_nilai_normal2($base,$regpid,$rs_sub->fields['lpid'],$rs_sub->fields['tipe_hasil'],''));
                  $sub_nilai_normal = $sub_nreff[2];
                  $sub_note_nnormal = $sub_nreff[4];
                                
                  $sql_sub_sub = "SELECT b.lpid, '' AS hasil 
                                  FROM laboratory_param_detail a, laboratory_param b 
                                  WHERE a.lpid = b.lpid AND a.lpid_parent = ".$rs_sub->fields['lpid']." 
                                  ORDER BY a.lpid_urut";
                  $rs_sub_sub = $base->dbquery($sql_sub_sub);
                   
                  # untuk membuat lodid baru
                  $sqli[] = "INSERT INTO laboratory_order_chem_detail(
                                          locid, lpid_parent, lpid, modify_id, create_id, harga_rujukan, is_cito, is_bill
                                          ,nnormal, no_urut, lgdid, id_parent, note_nnormal)
                                    VALUES(
                                          $locid, ".$rs_child->fields['lpid'].", ".$rs_sub->fields['lpid'].", $create_id, $create_id, 0, false, false
                                          ,'".$sub_nilai_normal."', $no_urut, $val_lgdid, 3, '$sub_note_nnormal')";
                
                  while( !$rs_sub_sub->EOF )
                  {            
                    $sub2_nreff        = explode('::',$this->_get_nilai_normal2($base,$regpid,$rs_sub_sub->fields['lpid'],$rs_sub_sub->fields['tipe_hasil'],''));
                    $sub2_nilai_normal = $sub2_nreff[2];
                    $sub2_note_nnormal = $sub2_nreff[4];
                    
                    # untuk membuat lodid baru
                    $sqli[] = "INSERT INTO laboratory_order_chem_detail(
                                            locid, lpid_parent, lpid, modify_id, create_id, harga_rujukan, is_cito, is_bill
                                            ,nnormal, no_urut, lgdid, id_parent, note_nnormal)
                                      VALUES(
                                            $locid, ".$rs_sub->fields['lpid'].", ".$rs_sub_sub->fields['lpid'].", $create_id, $create_id, 0, false, false
                                            ,'".$sub2_nilai_normal."', $no_urut, $val_lgdid, 4, '$sub2_note_nnormal')";
                
                    $rs_sub_sub->moveNext();
                  }
                             
                  $rs_sub->moveNext(); 
                }

                $rs_child->moveNext();
              }

              $no_urut++;
            } # end loop for qty
          }
          else # tidak ada qty
          {
            die(json_encode(array('success'=>false, 'msg'=>'Jumlah harus lebih besar dari nol atau harus bilangan integer.')));
          }
        } # end foreach

        # $is_inpatient = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");

        # jika edit ga usah masuk sini
        if ( !$ext_locid )
        {
          # semua order yg dari modal order planning is_validnya false, diubah saat simpan SOAP
          if ( $ifirm_id )
          {
            $recConfirm['is_valid'] = 'f';
            $note['is_closed']      = 'f';
          }
          else
          {
            $recConfirm['is_valid'] = 't';
            $note['is_closed']      = 't';
          }

          $sql = "SELECT * from laboratory_order_chem WHERE locid = $locid";
          $rs = $base->db->Execute($sql);
          $sqli[] = $base->db->getUpdateSql($rs,$recConfirm);
            

          $sql = "SELECT * FROM note_patient WHERE 1=2"; 
          $rs  = $base->db->Execute($sql);
          $sqli[] = $base->db->getInsertSql($rs,$note);
        }

        $base->db->beginTrans();

        # loop setiap query dan execute
        foreach($sqli as $k => $v)
        {
          $ok = $base->db->Execute($v);

          if( !$ok )
            break;
        }
      
        if($base->db->debug == true)
        {
          $base->db->rollBackTrans();
          die('D.E.B.U.G.');
        }
      
        if( !$ok )
        {
          $base->db->rollBackTrans();
          die("error : ".$v);
        }
        else
        {
          $base->db->commitTrans();
        }
            
        $base->kcfg['soft_error'] = false;

        if( $cek_ada_konfirmasi == 'f' )
        {
          $sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
          if($sysmex_mode == 't')
          {
            $this->_write_sysmax_file($base, $locid, 'NW');
          } 
        }

        # return berhasil

        if ( isset($_SESSION['SOAP'][$regpid][$create_id]['planning']['LOCIDS']) )
        {
          $_SESSION['SOAP'][$regpid][$create_id]['planning']['LOCIDS'] .= ', ' . $locid;
        }
        else
        {
          $_SESSION['SOAP'][$regpid][$create_id]['planning']['LOCIDS'] = $locid;
        }

        die(json_encode(array('success'=>true, 'msg'=>'Order berhasil disimpan, hubungi bagian lab untuk mengkonfirmasi')));
      }
    }

    // jika ada perubahan di function ini, harus update juga di function _insertOrderRad($base)
    function sub_apiSaveOrderRad($base)
    {
      # $base->db->debug = true;
      # validate_token();

      $pid            = $this->get_var('pid');
      $regpid_parent  = $this->get_var('regpid');
      $ifirm_id       = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid_parent");
      $ref_notes      = $this->get_var('ref_notes');
      # $jml            = $this->Get_Jumlah_Antri_Radiologi($base);
      # $num            = $jml+1;
      # $no_urut        = $num;
      $create_id      = $this->S['userdata']->pid;
      $hcid           = $this->get_patient_default_hcid($base, $regpid_parent);
      $tester_id      = $this->get_var('tester_id',null);

      # override ke tanggal skrg
      $tgl_o = date('Y-m-d H:i:s');

      $class_arr[0] = $hcid;
      $class_arr[1] = $base->dbGetOne("SELECT a.class_name FROM hotel_class a WHERE a.hcid = $hcid");
      
      $doc_id    = $base->dbGetOne("SELECT doctor_id,current_bed_nr FROM regpatient WHERE regpid = $regpid_parent");

      $rsid_arr = $this->get_var('rsids');
      $citos    = $this->get_var('citos');

      if($doc_id == '') $doc_id = 'NULL';
      
      if( $rsid_arr == "" )
      {
        die(json_encode(array('success'=>false, 'msg'=>'Tidak ada parameter radiologi yg dipilih')));
      }
      else
      {
        $ok = true;
        $base->kcfg['soft_error'] = true;
        $base->db->beginTrans();
        $ins_failed = 0;      
        $vrom = $base->dbGetOne("SELECT NEXTVAL('radiologi_order_mst_romid_seq')");

        if( $tester_id == '' )
          $sql_inst = "INSERT INTO radiologi_order_mst(romid,tgl_order,regpid,diag_klinik,perujuk_id,no_photo) VALUES ($vrom,'{$tgl_o}',$regpid_parent,'{$ref_notes}',".$doc_id.",$vrom)";
        else
          $sql_inst = "INSERT INTO radiologi_order_mst(romid,tgl_order,regpid,tester_id,diag_klinik,perujuk_id,no_photo) VALUES ($vrom,'{$tgl_o}',$regpid_parent,".$tester_id.",'{$ref_notes}',".$doc_id.",$vrom)";

        if($ok) $ok = $base->db->Execute($sql_inst);
        
        $ins_failed += (!$ok) ? 1 : 0;
    
        # Ambil romid yang baru di input
        $romid = $base->dbGetOne("SELECT CURRVAL('radiologi_order_mst_romid_seq') as maks_romid");

        foreach($rsid_arr as $k=>$v)
        {
          $class_arr[0] = ($class_arr[0]=='NULL') ? 0 : $class_arr[0];
          $is_notread = 'f';

          $cito = ($citos[$v] == 'true') ? 't' : 'f';
            
          if($tester_id=='')
          {
            $sql = "INSERT INTO radiologi_order(
                                  regpid, tgl_order, rsid, hcid, modify_id, create_id
                                  ,romid, is_cito, is_notread) 
                            VALUES(
                                  '$regpid_parent', '{$tgl_o}', '$v', ".$class_arr[0].", $create_id, $create_id
                                  ,$romid, '{$cito}', '$is_notread')";
          }
          else
          {
            $sql = "INSERT INTO radiologi_order(
                                  regpid,tgl_order,tester_id,rsid,hcid,modify_id,create_id
                                  ,romid,is_cito,is_notread)
                                VALUES(
                                  '$regpid_parent', '{$tgl_o}', $tester_id, '$v', ".$class_arr[0].", $create_id, $create_id
                                  ,$romid, '{$cito}', '$is_notread')";
          }

          if($ok) $ok = $base->db->Execute($sql);
          else break;
          $ins_failed += (!$rs) ? 1 : 0;
        }
        
        # Di pakai jika tidak ada konfirmasi tindakan
        # $cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'");

        /**
          SEMUA YG DIINPUT DARI MODAL ORDER TIDAK AUTOCONFIRM / DICONFIRM SAAT SAVE SOAP
        **/

        # if( $cek_ada_konfirmasi == 'f' )
        # {
          # $recConfirm['is_valid'] = 't';
          # $recConfirm['is_valid'] = 'f';
          # $sql = "SELECT * FROM radiologi_order_mst WHERE romid = $romid";
          # $rs = $base->db->Execute($sql);
          # $sqli = $base->db->getUpdateSql($rs,$recConfirm);
          # if ($ok) $ok = $base->dbQuery($sqli);
          # $data['is_closed'] = 't';
        # }
        # else
        # {
          # $recConfirm['is_valid'] = 'f';
        # }

        if ( $ifirm_id )
        {
          if($ok) $ok = $base->dbQuery("UPDATE radiologi_order_mst SET is_valid = 'f' WHERE romid = $romid");
          $data['is_closed'] = 'f';
        }
        else
        {
          if($ok) $ok = $base->dbQuery("UPDATE radiologi_order_mst SET is_valid = 't' WHERE romid = $romid");
          $data['is_closed'] = 't';
        }
        
        # insert into note_patient
        $data['pid']          = $pid;
        $data['create_id']    = $data['modify_id'] = $this->S['userdata']->pid;
        $data['src']          = 'Radiologi';
        $data['description']  = 'Radiologi Test Order';
        $data['regpid']       = $regpid_parent;
        $data['romid']        = $romid;
        
        $sql = 'SELECT * FROM note_patient WHERE 1=2';
        $rs  = $base->db->Execute($sql);
        $sql = $base->db->getInsertSql($rs, $data);

        if($ok) $ok = $base->dbQuery($sql);
        
        if( !$ok || $base->db->debug )
        {
          $base->db->rollBackTrans();
          die('DEBUG ERROR');
        } 
        else
        {
          $base->db->commitTrans();
        }

        $base->kcfg['soft_error'] = false;
        
        # return berhasil

        if ( isset($_SESSION['SOAP'][$regpid][$create_id]['planning']['ROMIDS']) )
        {
          $_SESSION['SOAP'][$regpid][$create_id]['planning']['ROMIDS'] .= ', ' . $romid;
        }
        else
        {
          $_SESSION['SOAP'][$regpid][$create_id]['planning']['ROMIDS'] = $romid;
        }

        die(json_encode(array('success'=>true, 'msg'=>'Order radiologi berhasil disimpan')));
      }
    }

    // jika ada perubahan di function ini, harus update juga di function _insertOrderHemo($base)
    function sub_apiSaveOrderHemo($base)
    {      
      # if ($this->S['userdata']->pid == 1) $base->db->debug = true; # DEBUG
      # validate_token();

      $regpid = (int) $this->get_var('regpid');
      $ifirm_id = $base->dbGetOne("SELECT COALESCE(ifirm_id,0) FROM regpatient WHERE regpid = $regpid");
      $pid = (int) $this->get_var('pid');
      $qtys   = $this->get_var('qtys');

      $rec            = $this->Q;      
      $rec['regpid']  = $this->get_var('regpid');
      $rec['pid']     = $this->get_var('pid');
      $ptiid          = $this->get_var('ptiid');
      $rec['hcid']    = $this->get_patient_default_hcid($base, $rec['regpid']);
      $rec['did']     = $base->dbGetOne("SELECT did FROM department WHERE dept_code='hemodialisa'");
      
      $rec['doctor_id']         = $rec['doc_id'];
      $rec['create_id']         = $this->S['userdata']->pid;
      $rec['modify_id']         = $this->S['userdata']->pid;            
            
      $ttid = $base->dbGetOne("SELECT A.ttid FROM person A WHERE A.pid = {$rec['doc_id']}");
      if( $ttid == '' || $rec['doc_id'] == 0 ) $ttid = 1;
      
      # $tm = $this->get_var('thn').'-'.$this->get_var('bln').'-'.$this->get_var('tgl').' '.$this->get_var('waktu').':00';
      # dioverride ke tanggal sekarang
      $tm = date('Y-m-d H:i:s');
      $sqli = array();
    
      $fgid = $base->dbGetOne("SELECT B.fgid FROM regpatient A, insurance_firm B 
                              WHERE A.ifirm_id = B.ifirm_id 
                                    AND A.pid = {$pid} AND A.regpid = {$regpid}");
      if( !$fgid ) $fgid = 1;

      // start transaction
      $base->db->beginTrans();
      $ok = true;
      
      # jangmed order di registrasi yg sama
      $sqc = "SELECT jmid 
              FROM jangmed_order
              WHERE did = {$rec['did']} AND regpid = $regpid
                AND date(tgl_order) = date(now())
              ORDER BY tgl_order DESC ";
      $rc = $base->db->Execute($sqc);

      if($rc->EOF) # kalau belum ada jangmednya buat baru
      {        
        $rec['jmid']        = $base->dbGetOne("SELECT NEXTVAL('jangmed_order_jmid_seq')");
        $rec['status']      = 'f';
        $rec['tgl_order']   = $tm;        
        $rec['diagnosa']    = $rec['notes'];
        
        $sql  = "SELECT * FROM jangmed_order WHERE jmid = -1";
        $rs   = $base->dbquery($sql);
        $sqli = $base->db->getInsertSql($rs,$rec);
        $ok = $base->dbquery($sqli);
      }
      else # kalau sudah ada pakai jangmed lama
        $rec['jmid'] = $rc->fields['jmid'];
            
      $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);

      if( !empty($ptiid) )
      {
        $sqli = array();
        foreach( $ptiid as $k => $v )
        {          
          $ptiid = $v;
          $sql_cek = "SELECT A.pttid FROM poly_tdk_tarif A 
                      WHERE A.hcid = {$rec['hcid']} AND A.ptiid = {$v}                          
                          AND A.ttid = {$ttid} AND A.fgid = {$fgid}                          
                          AND periode_start <= '".$periode_date."' 
                          AND is_active ='t' AND tarif_tdk > 0 
                      ORDER BY periode_start DESC LIMIT 1";
          $pttid = $base->dbGetOne($sql_cek);
          
          # kalau ngga ada tarif cek tarif umum
          if( $pttid == '' ) # kalo belum ada tarif
          {
            $sql_cek = "SELECT A.pttid FROM poly_tdk_tarif A 
                      WHERE A.hcid = {$rec['hcid']} AND A.ptiid = {$v}                          
                          AND A.ttid = {$ttid} AND A.fgid = 1                          
                          AND periode_start <= '".$periode_date."' 
                          AND is_active ='t' AND tarif_tdk > 0 
                      ORDER BY periode_start DESC LIMIT 1";
            $pttid = $base->dbGetOne($sql_cek);
          }
          
          # kalau masih belum ada juga, batal input
          if( $pttid == '' ) # kalo belum ada tarif
          {
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'BELUM ADA TARIF')));
          }
          
          $sql = "SELECT * FROM hemodialisa_tindakan_list WHERE 1=2";
          $rs_tdk = $base->db->Execute($sql);
          
          $rec['ptid']            = $base->dbGetOne("SELECT NEXTVAL('hemodialisa_tindakan_list_ptid_seq')");
          $rec['pttid']           = $pttid;
          $rec['tgl_tindakan']    = $tm;
          $rec['ptiid']           = $v;          
          
          if( $qtys[$v] > 1 )
          {
            $rec['paket_parent_ptid'] = $rec['ptid'];
            $rec['jml_tdk_paket']     = $qtys[$v];
          }
          else
          {
            $rec['paket_parent_ptid'] = 'null';
            $rec['jml_tdk_paket']     = 'null';
          }
                  
          $sqli = $base->db->getInsertSql($rs_tdk,$rec);
          if($ok) $ok = $base->db->Execute($sqli);
          
          # autoconfirm jika config true          
          //LoadClass('modules.person.patient.tindakan_hemodialisa');                
          //$konfirm = new tindakan_hemodialisa($base,'_dummy');
          //$cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_hemo' ");
          //if($cekaut=='t')
          if ( $ifirm_id == 0 )
          {  
            $this->Q['jmid']   = $rec['jmid'];
            $this->Q['pid']    = $pid;
            $this->Q['billid'] = $rec['ptid'];
            $this->Q['regpid'] = $regpid;
            $this->Q['desc']   = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid = ".$v);
            $this->Q['from']   = 'patient';

            $this->sub_medical_treatment_confirm_hemo($base);
          }
          
        }

      } // end if( !empty($ptiid) )
                
      if( $base->db->debug == true )
      {
        $this->errmsg = $base->getLang('Debug Database.' . _clearErrorMsg($base->db->errormsg()) );
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
          
      if( !$ok)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert.' . _clearErrorMsg($base->db->errormsg()) );
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      else
      {
        $base->db->commitTrans();
      }

      $base->kcfg['soft_error'] = false;

      die(json_encode(array('success'=>true,'msg'=>'Order hemodialisa berhasil disimpan')));
    }

    // jika ada perubahan di function ini, harus update juga di function _insertOrderRehab($base)
    function sub_apiSaveOrderRehab($base)
    {      
      # if ($this->S['userdata']->pid == 1) $base->db->debug = true; # DEBUG
      # validate_token();

      $regpid = (int) $this->get_var('regpid');
      $ifirm_id = $base->dbGetone("SELECT COALESCE(ifirm_id,0) FROM regpatient WHERE regpid = {$regpid}");
      $pid = (int) $this->get_var('pid');
      $qtys   = $this->get_var('qtys');

      $rec            = $this->Q;      
      $rec['regpid']  = $this->get_var('regpid');
      $rec['pid']     = $this->get_var('pid');
      $ptiid          = $this->get_var('ptiid');
      $rec['hcid']    = $this->get_patient_default_hcid($base, $rec['regpid']);
      $rec['did']     = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
      
      $rec['tester_id']         = $rec['doc_id'];
      $rec['create_id']         = $this->S['userdata']->pid;
      $rec['modify_id']         = $this->S['userdata']->pid;            
            
      $ttid = $base->dbGetOne("SELECT A.ttid FROM person A WHERE A.pid = {$rec['doc_id']}");
      if( $ttid == '' || $rec['doc_id'] == 0 ) $ttid = 1;
      
      # $tm = $this->get_var('thn').'-'.$this->get_var('bln').'-'.$this->get_var('tgl').' '.$this->get_var('waktu').':00';
      # dioverride ke tanggal sekarang
      $tm = date('Y-m-d H:i:s');
      $sqli = array();
    
      $fgid = $base->dbGetOne("SELECT B.fgid FROM regpatient A, insurance_firm B 
                              WHERE A.ifirm_id = B.ifirm_id 
                                    AND A.pid = {$pid} AND A.regpid = {$regpid}");
      if( !$fgid ) $fgid = 1;

      // start transaction
      $base->db->beginTrans();
      $ok = true;
      
      $rec['jmid']        = $base->dbGetOne("SELECT NEXTVAL('rehab_jangmed_order_jmid_seq')");
      $rec['status']      = 'f';
      $rec['tgl_order']   = $tm;        
      $rec['diagnosa']    = $rec['notes'];
      $rec['consul_ordered'] = implode('|', $rec['consul_ordered']);
      
      $sql  = "SELECT * FROM rehab_jangmed_order WHERE jmid = -1";
      $rs   = $base->dbquery($sql);
      $sqli = $base->db->getInsertSql($rs,$rec);
      $ok = $base->dbquery($sqli);
                
      if( $base->db->debug == true )
      {
        $this->errmsg = $base->getLang('Debug Database.' . _clearErrorMsg($base->db->errormsg()) );
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
          
      if( !$ok)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert.' . _clearErrorMsg($base->db->errormsg()) );
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      else
      {
        $base->db->commitTrans();
      }

      $base->kcfg['soft_error'] = false;

      die(json_encode(array('success'=>true,'msg'=>'Order Rehab Medik berhasil disimpan')));
    }

    // jika ada perubahan di function ini, harus update juga di function _insertGizi($base)
    function sub_apiSaveGizi($base)
    {
      # $base->db->debug = true;
      # validate_token();
        
      $regpid = $this->get_var('regpid');
      $pid    = $this->get_var('pid');
      $doc_id = $this->get_var('doc_id',0);      
      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      $diag   = $this->get_var('diag');
      $user   = $this->S['userdata']->pid;
      
      $sql = "SELECT * FROM jangmed_order WHERE 1=2";
      $rs = $base->dbquery($sql);

      $rec = array();
      $rec['tester_id'] = $doc_id;
      $rec['diagnosa'] = $diag;
      $rec['regpid'] = $regpid;
      $rec['create_id'] = $user;
      $rec['hcid'] = $hcid;
      $rec['did'] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='gizi'");
      $rec['from_doctor_id'] = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid={$regpid}");

      $sqli[] = $base->db->getInsertSQL($rs, $rec);

      $base->kcfg['soft_error'] = false;
      $base->db->beginTrans();

      $rs = TRUE;
      foreach( $sqli as $x => $y )
      {
        $rs = $base->db->Execute($y);
        if( !$rs ) break;
      }
        
      if( $base->db->debug == true )
      {
        $base->db->rollBackTrans();
        echo"<pre>";
        print_r($record);
        die('DEBUG');
      }
          
      if ($rs == false)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert.' . _clearErrorMsg($base->db->errormsg()) );
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      else
      {
        $base->db->commitTrans();       
      }

      $base->kcfg['soft_error'] = false;

      # return berhasil
      die(json_encode(array('success'=>true, 'msg'=>'Konsultasi Gizi berhasil disimpan')));
    }

    // jika ada perubahan di function ini, harus update juga di function _insertTindakan($base)
    function sub_apiSaveTindakan($base)
    {
      # $base->db->debug = true;
      # validate_token();
      
      $tdkdid = $this->get_var('did');
        
      $regpid = $this->get_var('regpid');
      $pid    = $this->get_var('pid');
      $doc_id = $this->get_var('doc_id',0);
      $dr_anastesi = $this->get_var('dr_anastesi');
      $ptiid  = $this->get_var('ptiid');
      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      $qtys   = $this->get_var('qtys');
      
      $kebtid = $this->get_var('kebtid','1');
      $foc    = $this->get_var('foc');
      $foc    = ($kebtid == '2') ? 'n' : 'n';

      $regsql = "SELECT current_dept_nr, ifirm_id, to_char(reg_date,'dd-mm-yyyy hh:mi') as regdet, reg_date, is_phone_call 
                 FROM regpatient 
                 WHERE regpid = $regpid";
      $regres = $base->dbQuery($regsql);
      $mydid      = $regres->fields['current_dept_nr'];
      $ifirm_id   = $regres->fields['ifirm_id'];
      $reg_date   = $regres->fields['regdet'];
      $tgl_reg_db = $regres->fields['reg_date'];
      $oncall     = $regres->fields['is_phone_call'];

      $user       = $this->S['userdata']->pid;
      
      if ( $regpid )
      {
        $cek = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");
        if ( !$cek )
          $sqll_update = $base->dbQuery("UPDATE regpatient SET doctor_id = $doc_id WHERE regpid = $regpid");
      }
      
      # setup fgid
      if( !$ifirm_id )
        $fgid = "1";
      else
        $fgid = $base->dbGetone("SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = $regpid");

      if( ( $fgid == null ) || ( $fgid == "" ) ){ die(json_encode(array('success'=>false, 'msg'=>'FGID null'))); }
            
      $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
      if( $ttid == '' || $doc_id == 0 ) $ttid=1;
      
      # setup is_order
      $is_orderable = $this->is_orderable($base,$regpid);
      if( $is_orderable != 1 )
        die(json_encode(array('success'=>false, 'msg'=>'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.')));
      
      # nyari tm
      # $tm    = $this->get_var('tgl1').' '.$this->get_var('waktu');
      $sql   = "SELECT * FROM patient_tindakan WHERE 1=2";
      $rs    = $base->db->Execute($sql);
      # $tm    = $rs->UserTimeStamp($tm);
      # if ($tm == '') 

      $tm = date('Y-m-d H:i',time());
            
      $cek_rd = strtotime($reg_date);
      $cek_tm = strtotime($tm);
            
      # $arr_tgl_input = explode('-', $this->get_var('tgl1'));
      # $arr_jam_input = explode(':', $this->get_var('waktu'));
      # $waktu_input = mktime($arr_jam_input[0], $arr_jam_input[1], 0, $arr_tgl_input[1], $arr_tgl_input[0], $arr_tgl_input[2]);
      # $format_waktu_input = date('Y-m-d H:i:s', $waktu_input);
      $format_waktu_input = date('Y-M-d H:i:s');
        
      # $arr_date_reg = explode(' ', $tgl_reg_db);
      # $arr_tgl_reg = explode('-', $arr_date_reg[0]);    
      # $arr_jam_reg = explode(':', $arr_date_reg[1]);
      # $waktu_reg = mktime($arr_jam_reg[0], $arr_jam_reg[1], 0, $arr_tgl_reg[1], $arr_tgl_reg[2], $arr_tgl_reg[0]);
      $format_waktu_reg= date('Y-M-d H:i:s', $waktu_reg);
      
      if($waktu_input < $waktu_reg)
        die(json_encode(array('success'=>false, 'msg'=>'Proses dibatalkan. WAKTU DAN TANGGAL TINDAKAN ('.$format_waktu_input.') HARUS DI ATAS WAKTU DAN TANGGAL REGISTRASI ('.$format_waktu_reg.')')));

      $record = array();
      $record['tgl_tindakan']     = $tm;
      $record['regpid']           = $regpid;
      $record['doctor_id']        = ($doc_id == '')? 0 :$doc_id;
      $record['diagnosa']         = $this->get_var('diagnosa','');
      $record['create_id']        = $this->S['userdata']->pid;
      $record['modify_id']        = $this->S['userdata']->pid;   
      $record['paket_id']         = $this->get_var('paket_id', null);
      $record['is_tub']           = $foc;
      $record['doctor_id_k']      = $this->get_var('nurse_id','');
      $record['kebijakan_tarif']  = $kebtid;
      $record['did']              = $tdkdid;
      //disc
      $record['is_disc']             = $this->get_var('cdis', 'f');
      $record['disc_value']          = $this->get_var('discall');
      // cek jika dari penunjang lainnya
      $myceksql = "SELECT did FROM department WHERE dept_type='1' AND is_dept_list='3' AND did={$tdkdid}";
      $rsceksql = $base->dbquery($myceksql);
      if(!$rsceksql->EOF) {
        $record['order_status'] = 'f';
        $record['diagnosa'] = $this->get_var('notes');
      }

      if( $oncall == 't' )
      {
        $oncall_persen = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'oncall_konsul_percen'");
        if($oncall_persen=='') $oncall_persen = 0;
        $record['is_oncall']      = 't';
        $record['persentase_penambah_tarif'] = $oncall_persen;
      }
      
      # cek tarif
      if( !empty($ptiid) )
      {
        $sqli = array();
        foreach( $ptiid as $k => $v )
        {
          $record['ptiid']  = $v;
          # $record['jumlah'] = $this->P['jumlah'][$v];
          $record['jumlah'] = $qtys[$v];
          $tdkname = $base->dbGetOne('SELECT tdkname FROM poly_tdk_list WHERE ptiid = '.$v);
          
          $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);
          
          $check_sql = "SELECT pttid,tarif_tdk 
                        FROM poly_tdk_tarif 
                        WHERE hcid = $hcid AND fgid = $fgid AND ttid = $ttid AND ptiid = $v 
                          AND DATE(periode_start) <= DATE('".$periode_date."') AND COALESCE(tarif_tdk,0) > 0
                          AND is_active = 't'
                        ORDER BY periode_start DESC
                        LIMIT 1";
                  
          $check_rs  = $base->db->Execute($check_sql);
          $tarifnya  = $check_rs->fields['tarif_tdk'];
          $pttid_new = $check_rs->fields['pttid'];
                
          # kalau masih kosong coba cek tarif group standard
          if( ($tarifnya == null) || ($tarifnya < 1) )
          {
            $check_sql = "SELECT pttid,tarif_tdk 
                          FROM poly_tdk_tarif 
                          WHERE hcid = $hcid AND fgid = 1 AND ttid = $ttid
                            AND ptiid = $v AND DATE(periode_start) <= DATE('".$periode_date."')
                            AND COALESCE(tarif_tdk,0) > 0
                            AND is_active = 't'
                          ORDER BY periode_start DESC
                          LIMIT 1";
            $check_rs  = $base->db->Execute($check_sql);
            $tarifnya  = $check_rs->fields['tarif_tdk'];
            $pttid_new = $check_rs->fields['pttid'];  
          }
          
          # kalau masih kosong, batal input
          if( ($tarifnya == null) || ($tarifnya < 1) )
            die(json_encode(array('success'=>false, 'msg'=>'BELUM ADA TARIF untuk tindakan : '.$tdkname)));
           
          $record['pttid'] = $pttid_new;
          if( $v == '-1' )
          {
            # cek dulu bill_patient_row
            $sql = "SELECT * FROM bill_patient_row WHERE regpid = $regpid AND bphid=6 ORDER BY cost_dr DESC LIMIT 1";
            $rscek = $base->dbQuery($sql);

            if( !$rscek->EOF )
            {
              if($foc == 'f' && $rscek->fields['bill_type'] != 'f')
              {
                $sqli[] = "UPDATE bill_patient_row SET bill_type = 'f', cost_dr = 0, amount = sales_rs_orig, discount = cost_dr_orig
                           WHERE regpid = $regpid AND bphid = 6";
              }
              elseif ($foc == 'n' && $rscek->fields['bill_type']!='n')
              {
                $sqli[] = "UPDATE bill_patient_row SET bill_type = 'n', cost_dr = cost_dr_orig, amount = (sales_rs_orig + cost_dr_orig), discount = 0
                           WHERE regpid = $regpid AND bphid = 6";
              }
            }
          }
          
          $sqli[] = $base->db->getInsertSQL($rs,$record);

          // s: khusus untuk penunjang medis, jika memerlukan dr anastesi
          if($dr_anastesi[$v] != '' && $dr_anastesi[$v] < 0) {

            $ptiid_anastesi = $base->dbGetone("SELECT ptiid FROM poly_tdk_list WHERE ptiid_header = {$v}");

            // jika ternyata id master tindakannya ada, maka dilanjut
            if($ptiid_anastesi > 0) 
            {
              $ttid_anastesi = $base->dbGetone("SELECT ttid FROM person WHERE pid = {$dr_anastesi[$v]}");
              if( $ttid_anastesi == '' ) $ttid_anastesi = 1;

              $sql_pttid_anastesi = "SELECT pttid,tarif_tdk 
                                    FROM poly_tdk_tarif 
                                    WHERE hcid = $hcid AND fgid = $fgid AND ttid = $ttid_anastesi AND ptiid = {$ptiid_anastesi} 
                                      AND DATE(periode_start) <= DATE('".$periode_date."') AND COALESCE(tarif_tdk,0) > 0
                                      AND is_active = 't'
                                    ORDER BY periode_start DESC
                                    LIMIT 1";          
              //echo "XYX {$ptiid_anastesi}>> <pre>{$check_sql}</pre> << XYX";
              $rs_pttid_anastesi = $base->db->Execute($sql_pttid_anastesi);
              $tarif_pttid_anastesi  = $rs_pttid_anastesi->fields['tarif_tdk'];
              $pttid_anastesi = $rs_pttid_anastesi->fields['pttid'];
                    
              # kalau masih kosong coba cek tarif group standard
              if( ($tarif_pttid_anastesi == null) || ($tarif_pttid_anastesi < 1) )
              {
                $sql_pttid_anastesi = "SELECT pttid,tarif_tdk 
                              FROM poly_tdk_tarif 
                              WHERE hcid = $hcid AND fgid = 1 AND ttid = $ttid_anastesi
                                AND ptiid = {$ptiid_anastesi} AND DATE(periode_start) <= DATE('".$periode_date."')
                                AND COALESCE(tarif_tdk,0) > 0
                                AND is_active = 't'
                              ORDER BY periode_start DESC
                              LIMIT 1";
                $rs_pttid_anastesi  = $base->db->Execute($sql_pttid_anastesi);
                $tarif_pttid_anastesi  = $rs_pttid_anastesi->fields['tarif_tdk'];
                $pttid_anastesi = $rs_pttid_anastesi->fields['pttid'];  
              }

              $record['ptiid']      = $ptiid_anastesi;
              $record['pttid']      = $pttid_anastesi;
              $record['doctor_id']  = $dr_anastesi[$v];
              $sqli[] = $base->db->getInsertSQL($rs,$record);

              $record['doctor_id']        = ($doc_id == '')? 0 :$doc_id;
            } // if($ptiid_anastesi > 0)        
          }
          // e: khusus untuk penunjang medis, jika memerlukan dr anastesi
        } # end foreach
      } # end cek tarif

      $base->kcfg['soft_error'] = false;
      $base->db->beginTrans();

      $rs = TRUE;
      foreach( $sqli as $x => $y )
      {
        $rs = $base->db->Execute($y);

        if ( strpos(strtolower($y), 'insert into patient_tindakan') )
        {
          $ptid = $base->dbGetOne("SELECT CURRVAL('patient_tindakan_ptid_seq') as newest_ptid");
          if ( $ptid )
          {
            if ( isset($_SESSION['SOAP'][$regpid][$user]['planning']['PTIDS']) )
              $_SESSION['SOAP'][$regpid][$user]['planning']['PTIDS'] .= ', ' . $ptid;
            else
              $_SESSION['SOAP'][$regpid][$user]['planning']['PTIDS'] = $ptid;
          }
        }

        if( !$rs ) break;
      }
        
      if( $base->db->debug == true )
      {
        $base->db->rollBackTrans();
        echo"<pre>";
        print_r($record);
        die('DEBUG');
      }
          
      if ($rs == false)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert.' . _clearErrorMsg($base->db->errormsg()) );
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      else
      {
        $base->db->commitTrans();       
      }

      $base->kcfg['soft_error'] = false;

      # return berhasil
      die(json_encode(array('success'=>true, 'msg'=>'Tindakan berhasil disimpan')));
    }

    // jika ada perubahan di function ini, harus update juga di function _insertEquipment($base)
    function sub_apiSaveEquipment($base)
    {
      # $base->db->debug = true;
      # validate_token();
        
      $regpid = $this->get_var('regpid');
      $pid    = $this->get_var('pid');
      $doc_id = $this->get_var('doc_id',0);
      $eqid  = $this->get_var('eqid');
      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      $qtys   = $this->get_var('qtys');
      
      $kebtid = $this->get_var('kebtid','1');

      $regsql = "SELECT current_dept_nr, ifirm_id, to_char(reg_date,'dd-mm-yyyy hh:mi') as regdet, reg_date
                 FROM regpatient 
                 WHERE regpid = $regpid";
      $regres = $base->dbQuery($regsql);
      $mydid      = $regres->fields['current_dept_nr'];
      $ifirm_id   = $regres->fields['ifirm_id'];
      $reg_date   = $regres->fields['regdet'];
      $tgl_reg_db = $regres->fields['reg_date'];      
      $user       = $this->S['userdata']->pid;      

      if ( $regpid )
      {
        $cek = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");
        if ( !$cek )
          $sqll_update = $base->dbQuery("UPDATE regpatient SET doctor_id = $doc_id WHERE regpid = $regpid");
      }
      
      # setup fgid
      if( !$ifirm_id )
        $fgid = "1";
      else
        $fgid = $base->dbGetone("SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = $regpid");

      if( ( $fgid == null ) || ( $fgid == "" ) ){ die(json_encode(array('success'=>false, 'msg'=>'FGID null'))); }
      
      # setup is_order
      $is_orderable = $this->is_orderable($base,$regpid);
      if( $is_orderable != 1 )
        die(json_encode(array('success'=>false, 'msg'=>'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.')));
      
      # nyari tm      
      $sql   = "SELECT * FROM patient_alat WHERE 1=2";
      $rs    = $base->db->Execute($sql);

      $tm = date('Y-m-d H:i',time());            
      $cek_rd = strtotime($reg_date);
      $cek_tm = strtotime($tm);

      $format_waktu_input = date('Y-M-d H:i:s');
      $format_waktu_reg= date('Y-M-d H:i:s', $waktu_reg);

      $record = array();
      $record['tgl_pakai'] = $tm;
      $record['regpid']    = $regpid;
      $record['doctor_id'] = $doc_id;      
      $record['create_id'] = $user;
      $record['modify_id'] = $user;
      
      # cek tarif
      if( !empty($eqid) )
      {
        $sqli = array();
        foreach( $eqid as $k => $v )
        {
          $record['eqid']  = $v;          
          $record['numcount'] = $qtys[$v];          
          
          $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);
          $check_sql = "SELECT tarif_khusus,etid 
                        FROM equipment_tarif 
                        WHERE hcid=$hcid AND fgid=$fgid AND eqid=$v AND 
                            periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_khusus > 0 
                        ORDER BY periode_start DESC 
                        LIMIT 1";                  
          $check_rs  = $base->db->Execute($check_sql);
          $tarifnya  = $check_rs->fields['tarif_khusus'];
          $etid_new = $check_rs->fields['etid'];
                
          # kalau masih kosong coba cek tarif group standard
          if( ($tarifnya == null) || ($tarifnya < 1) )
          {
            $check_sql = "SELECT tarif_khusus,etid 
                        FROM equipment_tarif 
                        WHERE hcid=$hcid AND fgid=1 AND eqid=$v AND 
                            periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_khusus > 0 
                        ORDER BY periode_start DESC 
                        LIMIT 1";
            $check_rs  = $base->db->Execute($check_sql);
            $tarifnya  = $check_rs->fields['tarif_khusus'];
            $etid_new = $check_rs->fields['pttid'];  
          }
          
          # kalau masih kosong, batal input
          if( ($tarifnya == null) || ($tarifnya < 1) )
            die(json_encode(array('success'=>false, 'msg'=>'BELUM ADA TARIF untuk tindakan : '.$tdkname)));
           
          $record['etid'] = $etid_new;          
          
          $sqli[] = $base->db->getInsertSQL($rs,$record);
        } # end foreach
      } # end cek tarif

      $base->kcfg['soft_error'] = false;
      $base->db->beginTrans();

      $rs = TRUE;
      foreach( $sqli as $x => $y )
      {
        $rs = $base->db->Execute($y);
        if( !$rs ) break;
      }
        
      if( $base->db->debug == true )
      {
        $base->db->rollBackTrans();
        echo"<pre>";
        print_r($record);
        die('DEBUG');
      }
          
      if ($rs == false)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert.' . _clearErrorMsg($base->db->errormsg()) );
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      else
      {
        $base->db->commitTrans();       
      }

      $base->kcfg['soft_error'] = false;

      # return berhasil
      die(json_encode(array('success'=>true, 'msg'=>'Pemakaian alat berhasil disimpan')));
    }

    function sub_getDataLabFromSession($base)
    {

      # $base->db->debug = true;
      # validate_token();

      $regpid = $this->get_var('regpid');
      $locids = $this->S['SOAP'][$regpid]['planning']['LOCIDS'];

      if ( $locids )
      {
        $ids = explode(',', $locids);

        $addCond = " AND a.locid IN (";

        foreach ($ids as $v)
        {
          $addCond .= $v . ',';
        }

        $addCond = substr($addCond, 0, -1);

        $addCond .= ") ";

        $q = "SELECT a.lpid as id, b.lpname as name, a.lgdid, a.is_cito
              FROM laboratory_order_chem_detail a 
                INNER JOIN laboratory_param b ON b.lpid = a.lpid
              WHERE 1 = 1 $addCond";
        $r = $base->db->Execute($q);

        $data = array();

        while ( !$r->EOF )
        {
          $data[] = $r->fields;
          $r->moveNext();
        }

        die(json_encode(array('success'=>true, 'data'=>$data, 'locid'=>$locids)));

      }

    }

    function sub_getDataRadFromSession($base)
    {

      # $base->db->debug = true;
      # validate_token();

      $regpid = $this->get_var('regpid');
      $romids = $this->S['SOAP'][$regpid]['planning']['ROMIDS'];

      if ( $romids )
      {
        $ids = explode(',', $romids);

        $addCond = " AND a.romid IN (";

        foreach ($ids as $v)
        {
          $addCond .= $v . ',';
        }

        $addCond = substr($addCond, 0, -1);

        $addCond .= ") ";

        $q = "SELECT a.lpid as id, b.lpname as name, a.is_cito
              FROM radiologi_order a 
                INNER JOIN radiologi_setup b ON b.rsid = a.rsid
              WHERE 1 = 1 $addCond";
        $r = $base->db->Execute($q);

        $data = array();

        while ( !$r->EOF )
        {
          $data[] = $r->fields;
          $r->moveNext();
        }

        die(json_encode(array('success'=>true, 'data'=>$data, 'romid'=>$romids)));

      }

    }

    function sub_saveTempDataSoap($base)
    {
      $regpid = @intval($this->get_var('regpid', ''));
      $tipe   = $this->get_var('tipe', '');
      $id     = $this->get_var('id', '');
      $text   = $this->get_var('text', '');
      $diag   = $this->get_var('diag', '');
      $qty    = $this->get_var('qty', 'NULL');
      $did    = $this->get_var('did', 'NULL');
      $cito   = $this->get_var('cito', 'f');
      $doc_id = $this->get_var('doc_id', 'NULL');
      $user   = $this->S['userdata']->pid;

      if ( !$regpid )
        die(json_encode(array('success'=>false, 'msg'=>'regpid tidak boleh kosong')));
      if ( !$tipe )
        die(json_encode(array('success'=>false, 'msg'=>'tipe tidak boleh kosong')));
      if ( !$id )
        die(json_encode(array('success'=>false, 'msg'=>'id tidak boleh kosong')));

      if ( strtolower($cito) == 'true' ) $cito = 't';
      if ( strtolower($cito) == 'false' ) $cito = 'f';

      $q = "INSERT INTO temp_soap_data(regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, user_id, entry_time)
                                VALUES($regpid, '$tipe', $id, '$text', $qty, '$cito', $did, '$diag', $doc_id, $user, 'NOW()')";
      $r = $base->dbQuery($q);

      if ( !$r )
        die(json_encode(array('success'=>false, 'msg'=>'Gagal insert temp_soap_data ' . _clearErrorMsg($base->db->errormsg()) )));

      die(json_encode(array('success'=>true, 'msg'=>'data temp_soap_data berhasil disimpan')));
    }

    function sub_saveTempDataSoapArray($base)
    {
      # $base->db->debug = true;
      # validate_token();

      $regpid = @intval($this->get_var('regpid', ''));
      $tipe   = $this->get_var('tipe', '');
      $id     = $this->get_var('id', array());
      $text   = $this->get_var('text', array());
      $diag   = $this->get_var('diag', '');
      $qty    = $this->get_var('qty', array());
      $cito   = $this->get_var('cito', array());
      $did    = $this->get_var('did', 'NULL');
      $tsdid  = $this->get_var('tsdid', array());
      $doc_id = $this->get_var('doc_id', 'NULL');
      $dr_anastesi = $this->get_var('dr_anastesi');
      $user   = $this->S['userdata']->pid;

      if ( !$regpid )
        die(json_encode(array('success'=>false, 'msg'=>'regpid tidak boleh kosong')));
      if ( !$tipe )
        die(json_encode(array('success'=>false, 'msg'=>'tipe tidak boleh kosong')));
      if ( count($id) == 0 )
        die(json_encode(array('success'=>false, 'msg'=>'id tidak boleh kosong')));

      $base->db->beginTrans();

      if($tipe=='gizi') {
        $id = $this->get_var('id');
        $text   = $this->get_var('text');

        if ( $text ) $vtext = $text;
        else $vtext = '';

        $vqty = 'NULL';
        $vcito = 'f';

        $did = $base->dbGetOne("SELECT did FROM department WHERE dept_code='gizi'");

        # jika ada id database nya ada proses hapus dulu, baru insert baru
        $tsdid  = $this->get_var('gizi_tsdid');
        if ( $tsdid > 0 )
        {
          $q = "DELETE FROM temp_soap_data WHERE tsdid = " . $tsdid;
          $r = $base->dbQuery($q);

          if ( !$r )
          {
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'Gagal hapus temp_soap_data ' . _clearErrorMsg($base->db->errormsg()) )));
          }
        }

        $q = "INSERT INTO temp_soap_data(regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, user_id, entry_time, grup) 
                                  VALUES($regpid, '$tipe', $id, '$vtext', $vqty, '$vcito', $did, '$vtext', $doc_id, $user, 'NOW()', 'planning')";
        $r = $base->dbQuery($q);

        if ( !$r )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Gagal insert temp_soap_data ' . _clearErrorMsg($base->db->errormsg()) )));
        }

      } elseif($tipe=='rhb') {
        $id = $this->get_var('id');
        $text   = $this->get_var('text');

        if ( $text ) $vtext = $text;
        else $vtext = '';

        if ( is_array($diag) )
        {
          $vdiag = $diag[$v];
        }
        else
        {
          $vdiag = $diag;
        }

        $vqty = 'NULL';
        $vcito = 'f';

        $did = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");

        # jika ada id database nya ada proses hapus dulu, baru insert baru
        $tsdid  = $this->get_var('rehab_tsdid');
        if ( $tsdid > 0 )
        {
          $q = "DELETE FROM temp_soap_data WHERE tsdid = " . $tsdid;
          $r = $base->dbQuery($q);

          if ( !$r )
          {
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'Gagal hapus temp_soap_data ' . _clearErrorMsg($base->db->errormsg()) )));
          }
        }

        $q = "INSERT INTO temp_soap_data(regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, user_id, entry_time, grup) 
                                  VALUES($regpid, '$tipe', $id, '$vtext', $vqty, '$vcito', $did, '$vdiag', $doc_id, $user, 'NOW()', 'planning')";
        $r = $base->dbQuery($q);

        if ( !$r )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Gagal insert temp_soap_data ' . _clearErrorMsg($base->db->errormsg()) )));
        }
      } else {

        $q = "DELETE FROM temp_soap_data WHERE  regpid=$regpid AND user_id=$user AND tipe='$tipe'";
        $r = $base->dbQuery($q);

        if ( !$r )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Gagal hapus temp_soap_data ' . _clearErrorMsg($base->db->errormsg()) )));
        }
        
        foreach ($id as $v)
        {
          if ( $text ) $vtext = $text[$v];
          else $vtext = '';

          if ( $qty ) $vqty = $qty[$v];
          else $vqty = 'NULL';

          if ( $cito ) $vcito = $cito[$v];
          else $vcito = 'f';

          if ( is_array($diag) )
          {
            $vdiag = $diag[$v];
          }
          else
          {
            $vdiag = $diag;
          }

          # jika ada id database nya ada proses hapus dulu, baru insert baru
          /*if ( $tsdid[$v] > 0 )
          {
            $q = "DELETE FROM temp_soap_data WHERE tsdid = " . $tsdid[$v];
            $r = $base->dbQuery($q);

            if ( !$r )
            {
              $base->db->rollBackTrans();
              die(json_encode(array('success'=>false, 'msg'=>'Gagal hapus temp_soap_data')));
            }
          }*/

          if ( $tipe == 'alg' )
            $grup = 'subjective';
          else if ( $tipe == 'icd' )
            $grup = 'assesment';
          else
            $grup = 'planning';

          $q = "INSERT INTO temp_soap_data(regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, user_id, entry_time, grup) 
                                    VALUES($regpid, '$tipe', $v, '$vtext', $vqty, '$vcito', $did, '$vdiag', $doc_id, $user, 'NOW()', '$grup')";
          $r = $base->dbQuery($q);

          // s: khusus untuk penunjang medis, jika memerlukan dr anastesi
          if($dr_anastesi[$v] != '' && $dr_anastesi[$v] < 0) {
            $tm = date('Y-m-d H:i',time());
            $hcid   = $this->get_patient_default_hcid($base, $regpid);
            $fgid   = $this->get_patient_fgid($base, $regpid);
            $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);

            $ptiid_anastesi = $base->dbGetone("SELECT ptiid FROM poly_tdk_list WHERE ptiid_header = {$v}");

            // jika ternyata id master tindakannya ada, maka dilanjut
            if($ptiid_anastesi > 0) 
            {
              $ttid_anastesi = $base->dbGetone("SELECT ttid FROM person WHERE pid = {$dr_anastesi[$v]}");
              if( $ttid_anastesi == '' ) $ttid_anastesi = 1;

              $sql_pttid_anastesi = "SELECT pttid,tarif_tdk 
                                    FROM poly_tdk_tarif 
                                    WHERE hcid = $hcid AND fgid = $fgid AND ttid = $ttid_anastesi AND ptiid = {$ptiid_anastesi} 
                                      AND DATE(periode_start) <= DATE('".$periode_date."') AND COALESCE(tarif_tdk,0) > 0
                                      AND is_active = 't'
                                    ORDER BY periode_start DESC
                                    LIMIT 1";          
              //echo "XYX {$ptiid_anastesi}>> <pre>{$check_sql}</pre> << XYX";
              $rs_pttid_anastesi = $base->db->Execute($sql_pttid_anastesi);
              $tarif_pttid_anastesi  = $rs_pttid_anastesi->fields['tarif_tdk'];
              $pttid_anastesi = $rs_pttid_anastesi->fields['pttid'];
                    
              # kalau masih kosong coba cek tarif group standard
              if( ($tarif_pttid_anastesi == null) || ($tarif_pttid_anastesi < 1) )
              {
                $sql_pttid_anastesi = "SELECT pttid,tarif_tdk 
                              FROM poly_tdk_tarif 
                              WHERE hcid = $hcid AND fgid = 1 AND ttid = $ttid_anastesi
                                AND ptiid = {$ptiid_anastesi} AND DATE(periode_start) <= DATE('".$periode_date."')
                                AND COALESCE(tarif_tdk,0) > 0
                                AND is_active = 't'
                              ORDER BY periode_start DESC
                              LIMIT 1";
                $rs_pttid_anastesi  = $base->db->Execute($sql_pttid_anastesi);
                $tarif_pttid_anastesi  = $rs_pttid_anastesi->fields['tarif_tdk'];
                $pttid_anastesi = $rs_pttid_anastesi->fields['pttid'];  
              }

              if( ($tarif_pttid_anastesi == null) || ($tarif_pttid_anastesi < 1) ) {
                $base->db->rollBackTrans();
                die(json_encode(array('success'=>false, 'msg'=>'Endoscopy!Belum ada tarif untuk dr anastesinya')));
              }

              $q = "INSERT INTO temp_soap_data(regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, user_id, entry_time) 
                    VALUES($regpid, '$tipe', {$ptiid_anastesi}, '$vtext', $vqty, '$vcito', $did, '$vdiag', {$dr_anastesi[$v]}, $user, 'NOW()')";
              if($r) $r = $base->dbQuery($q);
            } // if($ptiid_anastesi > 0)        
          }
          // e: khusus untuk penunjang medis, jika memerlukan dr anastesi

          if ( !$r )
          {
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'Gagal insert temp_soap_data ' . _clearErrorMsg($base->db->errormsg()) )));
          }
        }

      }      

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'data temp_soap_data berhasil disimpan')));
    }

    function sub_getTempSoapData($base)
    {
      # $base->db->debug = true;
      $regpid = @intval($this->get_var('regpid'));
      $tipe   = $this->get_var('tipe');
      $user   = $this->S['userdata']->pid;
      $time   = date('Y-m-d');

      if ( !$regpid )
        die(json_encode(array('success'=>false, 'msg'=>'regpid tidak boleh kosong')));
      if ( !$tipe )
        die(json_encode(array('success'=>false, 'msg'=>'tipe tidak boleh kosong')));

      # query nya di filter per hari
      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = '$tipe' AND user_id = $user AND DATE(entry_time) = DATE('$time') ORDER BY cito";
      $r = $base->dbQuery($q);

      $data = array();

      while ( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      header('Content-Type: application/json');

      if ( count($data) > 0 )
        die(json_encode(array('success'=>true, 'data'=>$data)));
      else
        die(json_encode(array('success'=>false)));
    }

    function sub_deleteTempDataSoap($base)
    {
      # $base->db->debug = true;
      $regpid = @intval($this->get_var('regpid'));
      $tipe   = $this->get_var('tipe');
      $user   = $this->S['userdata']->pid;
      $time   = date('Y-m-d');

      if ( !$regpid )
        die(json_encode(array('success'=>false, 'msg'=>'regpid tidak boleh kosong')));
      if ( !$tipe )
        die(json_encode(array('success'=>false, 'msg'=>'tipe tidak boleh kosong')));

      $base->db->beginTrans();
      
      $q = "DELETE FROM temp_soap_data WHERE regpid = $regpid AND tipe = '$tipe' AND user_id = $user AND DATE(entry_time) = DATE('$time')";
      $r = $base->dbQuery($q);

      if ( !$r ) {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'gagal menghapus temp_soap_data tipe : ' . $tipe)));
      } else {
        $base->db->commitTrans();
        die(json_encode(array('success'=>true, 'msg'=>'temp_soap_data tipe : '.$tipe.' berhasil dihapus')));
      }
    }

    function sub_saveIcdByCode($base)
    {
      # base->db->debug = true;
      # validate_token();

      $regpid = @intval($this->get_var('regpid'));
      $codes  = $this->get_var('codes');
      $flags  = $this->get_var('flags');
      $from   = $this->get_var('from','');
      
      $bedah  = $this->get_var('bedah', array());
      $kasus  = $this->get_var('kasus', array());
      $stat   = $this->get_var('status', array());
      $dead   = $this->get_var('dead', array());

      $user = $this->S['userdata']->pid;

      if ( !$regpid )
        die(json_encode(array('success'=>false, 'msg'=>'parameter regpid kosong')));

      $sqp = "SELECT DATE_PART('year', AGE(a.date_birth)) as umur
                    , DATE_PART('month', AGE(a.date_birth)) as umur_bln
                    , DATE_PART('day', AGE(a.date_birth)) as umur_hari 
              FROM person a JOIN regpatient b ON b.pid = a.pid 
              WHERE b.regpid = $regpid";
      $rp = $base->dbQuery($sqp);

      $umur       = ($rp->fields['umur']) ? $rp->fields['umur'] : 0;
      $umur_bln   = ($rp->fields['umur_bln']) ? $rp->fields['umur_bln'] : date('m');
      $umur_hari  = ($rp->fields['umur_hari']) ? $rp->fields['umur_hari'] : date('d');

      if ( is_array($codes) && count($codes) > 0 )
      {
        $base->db->beginTrans();

        if ( $from == 'soap' )
        {
          $q = "DELETE FROM patient_icd WHERE regpid = $regpid AND keterangan = 'soap'";
          $r = $base->dbQuery($q);

          if ( !$r ) {
            die(json_encode(array('success'=>false, 'msg'=>'Gagal hapus patient_icd')));
            break;
          }
        }

        foreach ($codes as $code)
        {
          $icdid = $base->dbGetOne("SELECT icdid FROM icd10 WHERE kode = '$code'");
          if ( $icdid )
          {
            $is_utama     = ($flags[$code] == 'Utama') ? 't' : 'f';
            $d            = $is_utama == 't' ? 1 : $base->dbGetOne("SELECT MAX(urut) FROM patient_icd WHERE regpid = $regpid")+1;
            $is_b         = ($bedah[$code]=='true') ? 't' : 'f';
            $kasus_baru   = ($kasus[$code]) ? $kasus[$code] : 1;
            $status       = ($stat[$code]) ? $stat[$code] : '';
            $is_dead      = ($dead[$code]=='true') ? 't' : 'f';

            $q = "INSERT INTO patient_icd(regpid, icdid, status, is_utama, is_bedah, create_time, create_id, kasus, umur, umur_bln, umur_hari, is_dead, urut, keterangan) 
                                   VALUES($regpid, $icdid, '$status', '$is_utama', '$is_b', 'NOW()', $user, $kasus_baru, $umur, $umur_bln, $umur_hari, '$is_dead', $d, '$from')";
            $r = $base->dbQuery($q);

            if ( !$r ) {
              $base->db->rollBackTrans();
              die(json_encode(array('success'=>false, 'msg'=>'Gagal insert patient_icd')));
              break;
            }
          }
        }

        $base->db->commitTrans();
      }

      die(json_encode(array('success'=>true, 'msg'=>'ICD berhasil disimpan')));
    }

    function sub_getListTanggalSoap($base)
    {
      $pid = @intval($this->get_var('pid'));

      if ( !$pid ) die(json_encode(array('success'=>false, 'msg'=>'pid kosong')));

      $q = "SELECT a.odid as id, to_char(a.diag_date, 'DD Mon YYYY') as tgl
                  ,'Rawat Jalan' as tipe
            FROM ops_diagnosa a
              JOIN regpatient b ON a.regpid = b.regpid AND b.is_inpatient IS NOT TRUE
            WHERE b.pid = $pid
            UNION ALL
            SELECT a.kdid as id, to_char(a.tgl_kunjungan, 'DD Mon YYYY') as tgl
                  ,'Rawat Inap' as tipe
            FROM kunjungan_dokter a
              JOIN regpatient b ON a.regpid = b.regpid AND b.is_inpatient IS TRUE
            WHERE b.pid = $pid AND a.diagnosa <> 'Entry to system for billing concern'";
      $q = "SELECT * FROM ($q) x ORDER BY x.tgl";

      $r = $base->dbQuery($q);

      $data = array();

      while( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      die(json_encode(array('success'=>true, 'data'=>$data, 'length'=>count($data))));
    }

    function sub_getSoapHistory($base)
    {
      # base->db->debug;
      # validate_token();

      $title  = $this->get_var('title');
      $id     = @intval($this->get_var('id'));

      if ( $title == 'Rawat Jalan' )
      {
        $q = "SELECT get_name(doctor_id) as doc_name, to_char(diag_date, 'DD Month YYYY HH24:MI') as tgl_diag, subjective, objective, assesment, planning
              FROM ops_diagnosa
              WHERE odid = $id";
        $r = $base->dbQuery($q);

        $data = array();

        if ( count(getContents($r->fields['subjective'], '[CCHPI]', '[/CCHPI]')) == 0 )
        {
          $data['subjective'] = $r->fields['subjective'];
          $data['objective']  = $r->fields['objective'];
          $data['assesment']  = $r->fields['assesment'];
          $data['planning']   = $r->fields['planning'];
        }
        else
        {
          $sub = $obj = $ass = $pla = array();

          ### PARSING SUBJECTIVE
          $cchpi  = getContents($r->fields['subjective'],'[CCHPI]','[/CCHPI]');
          $pmh    = getContents($r->fields['subjective'],'[PMH]','[/PMH]');
          $psh    = getContents($r->fields['subjective'],'[PSH]','[/PSH]');
          $alergi = getContents($r->fields['subjective'],'[ALERGI]','[/ALERGI]');

          $sub['CC HPI']                = trim($cchpi[0]);
          $sub['Past Medical History']  = trim($pmh[0]);
          $sub['Past Surgical History'] = trim($psh[0]);
          $sub['Allergies']             = trim($alergi[0]);

          ### PARSING OBJECTIVE
          $vital  = getContents($r->fields['objective'],'[VITAL]','[/VITAL]');
          $pexam  = getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]');
          $sexam  = getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]');
          $obser  = getContents($r->fields['objective'],'[OBSER]','[/OBSER]');

          $obj['Vitals']                = trim($vital[0]);
          $obj['Physical Examination']  = trim($pexam[0]);
          $obj['Systemic Examination']  = trim($sexam[0]);
          $obj['Observation']           = trim($obser[0]);

          ### PARSING ASSESMENT
          $diagnosis  = getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
          $problem    = getContents($r->fields['assesment'],'[PROBLEM]','[/PROBLEM]');
          $pnote      = getContents($r->fields['assesment'],'[PNOTE]','[/PNOTE]');
          $exist  = false;
          
          $ass['Diagnosis']     = trim($diagnosis[0]);
          $ass['Problem']       = trim($problem[0]);
          $ass['Progress Note'] = trim($pnote[0]);

          ### PARSING PLANNING
          $order    = getContents($r->fields['planning'],'[ORDER]','[/ORDER]');
          $advice   = getContents($r->fields['planning'],'[ADVICE]','[/ADVICE]');
          $prescrip = getContents($r->fields['planning'],'[PRESCRIP]','[/PRESCRIP]');
          $exist  = false;
          
          $pla['Order']         = trim($order[0]);
          $pla['Advice']        = trim($advice[0]);
          $pla['Prescription']  = trim($prescrip[0]);

          $data['subjective'] = $sub;
          $data['objective']  = $obj;
          $data['assesment']  = $ass;
          $data['planning']   = $pla;
        }

        die(json_encode(array('success'=>true, 'data'=>$data, 'doc_name'=>$r->fields['doc_name'], 'tgl_diag'=>$r->fields['tgl_diag'])));
      }
      else
      {
        $q = "SELECT diagnosa, get_name(pid) as doc_name, to_char(tgl_kunjungan, 'DD Month YYYY HH24:MI') as tgl_diag
              FROM kunjungan_dokter
              WHERE kdid = $id";
        $r = $base->dbGetOne($q);

        die(json_encode(array('success'=>true, 'data'=>$r, 'doc_name'=>$r->fields['doc_name'], 'tgl_diag'=>$r->fields['tgl_diag'])));
      }
    }

    function sub_apiGetCatper($base)
    {
      # base->db->debug = true;
      # validate_token();

      $regpid = intval($this->get_var('regpid'));

      if ( !$regpid )
        die(json_encode(array('success'=>false, 'msg'=>'regpid kosong')));

      $sql = "SELECT to_char(a.diag_date,'YYYY-MM-dd') as tgl
                , a.diagnosa
                , a.tindakan
                , get_name(a.doctor_id) as perawat
                , CASE WHEN a.shift = '1' THEN 'Pagi' WHEN a.shift = '2' THEN 'Siang' WHEN a.shift = '3' THEN 'Malam' END as shift 
                , to_char(a.diag_date,'HH24:MI') as jam
                , a.odid
              FROM ops_diagnosa a,regpatient b 
              WHERE a.regpid = b.regpid AND a.is_perawat = 't' AND b.regpid = '$regpid'
              ORDER BY a.diag_date";
      $rs = $base->dbQuery($sql);

      $data = array();

      while ( !$rs->EOF )
      {
        $data[] = array(
          $rs->fields['tgl'],
          $rs->fields['diagnosa'],
          $rs->fields['perawat'],
          $rs->fields['shift'],
          $rs->fields['jam'],
          $rs->fields['odid']
        );
        $rs->moveNext();
      }

      die(json_encode(array('success'=>true, 'data'=>$data, 'length'=>count($data))));
    }

    function sub_apiDeleteCatper($base)
    {

      # $base->db->debug = true;

      $id = intval($this->get_var('id'));

      if ( !$id )
        die(json_encode(array('success'=>false, 'msg'=>'id kosong')));

      $base->db->beginTrans();
      $ok = $base->dbQuery("DELETE FROM ops_diagnosa WHERE odid = $id");

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'proses hapus catatan perawat GAGAL')));
      }
      else
      {
        $base->db->commitTrans();
        die(json_encode(array('success'=>true, 'msg'=>'catatan perawat berhasil disimpan')));
      }
    }    

    function sub_apiVerifSOAP ($base)
    {
      # $base->db->debug = true;

      $id = intval($this->get_var('id'));
      $source = strtolower($this->get_var('source'));
      $cek_verif = $base->dbGetone("SELECT is_verif FROM ops_diagnosa_perawat WHERE odpid = ".$id);
      $verif_by = $this->S['userdata']->pid;
      $verif_time = 'NOW()';

      if ( !$id )
        die(json_encode(array('success' => false, 'msg' => 'id kosong')));

      if ( $source != 'perawat')
        die(json_encode(array('success' => false, 'msg' => 'Verifikasi Khusus SOAP Perawat')));

      if ( $cek_verif == 't' )
        die(json_encode(array('success' => false, 'msg' => 'SOAP Sudah Diverifikasi')));

      $base->db->BeginTrans();
      $sql = "UPDATE ops_diagnosa_perawat SET is_verif = 't', verif_by = $verif_by, verif_time = '$verif_time' WHERE odpid = ".$id;
      $ok = $base->dbQuery($sql);

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success' => false, 'msg' => 'proses verifikasi GAGAL')));
      }
      else
      {
        $base->db->commitTrans();
        die(json_encode(array('success' => true, 'msg' => 'verifikasi berhasil diproses')));
      }
    }

    function sub_medical_treatment_confirm_rehab ($base)
    {
      // ------------ ATURAN PEKET KUNJUNGAN ---------------
    
      // kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
      // kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
      // jadi jangan hitung jasa dokter di kepala paket
      // komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
      // kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
      // kalau ada yang mau modifikasi konsep harap hubungi JO_AMB
      
      #$base->db->debug = true;

      $ptid = $this->get_var("billid");
      $regpid = $this->get_var("regpid");
      $pid = $this->get_var("pid");
      $jmid = $this->get_var("jmid");
      $from = $this->get_var('from');
          
      // cek pasien masih bisa di tambahin bill atau tidak
      $cek_orderable = $this->is_orderable($base,$regpid);      
      
      if($cek_orderable== false)
      {
        die("<script>alert('".$base->getLang("Tidah dapat di konfirmasi karena pasien sudah dikeluarkan atau dikonfirmasi oleh bagian keuangan.")."');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
      }
      
          //Jika dari registrasi jangan ada begin & commit (sudah ada di registrasinya)
          if($from!='registrasi' && $from!='kasir')   
      $base->db->beginTrans();
      
      // cek dulu apakah masuk ke dalam paket atau tidak lihat paket_parent_ptid
      $sql = "SELECT paket_parent_ptid,pttid,doctor_id FROM rehab_medik_tindakan_list WHERE ptid = ".$ptid;
      $rs_hemo = $base->dbquery($sql);
      
      $paket_parent = $rs_hemo->fields['paket_parent_ptid'];
      $pttid = $rs_hemo->fields['pttid'];
      $doctor_id = $rs_hemo->fields['doctor_id'];
      
      
      if($regpid=='')
        $use_skb = 'f';
      else
        $use_skb = $base->dbgetone("SELECT is_use_skb(".$regpid.")");   
      
      if($use_skb == '') $use_skb = 'f';
      
      if($pttid!='') // jika ada id tarif
      {
        $rs_tarif = $base->dbquery("SELECT ptiid, coalesce(cost_dr,0) as cost_dr, coalesce(cost_jp,0) as cost_jp, 
                          coalesce(cost_other,0) as cost_other, coalesce(sales_rs,0) as sales_rs,
                          coalesce(sales_bahp,0) as sales_bahp, coalesce(kso,0) as kso,
                          skb, periode_id
                      FROM poly_tdk_tarif 
                      WHERE pttid = ".$pttid);      
        $ptiid = $rs_tarif->fields['ptiid'];
        $periode_id = $rs_tarif->fields['periode_id'];
        $cost_dr = $rs_tarif->fields['cost_dr'];
        $cost_jp = $rs_tarif->fields['cost_jp'];
        $sales_bahp = $rs_tarif->fields['sales_bahp'];
        $cost_other = $rs_tarif->fields['cost_other'];
        $sales_rs = $rs_tarif->fields['sales_rs'];
        $skb = $rs_tarif->fields['skb'];
        $kso = $rs_tarif->fields['kso'];
        
        $tarif = $cost_dr + $sales_rs;
      }
      else
        $tarif = 0;
        
      if($tarif > 0) //jika ada tarif
      { 
        // jika tindakan bagian dari paket maka jasa dokter nya harus di bagi dengan jumlah tindakan dalam paket tersebut
        if($paket_parent!='' && $paket_parent != $ptid) 
        {
          #echo 'test1';
          $jumlah_paket = $base->dbgetone("SELECT jml_tdk_paket FROM rehab_medik_tindakan_list WHERE ptid = ".$paket_parent);
          if($jumlah_paket < 1)
          {
            $base->db->rollBackTrans();
            $alert = $base->getLang('Jumlah tindakan untuk paket harus lebih dari 1');
            die("<script>alert('".$alert."');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
          }
                  $jumlah_paket   = 1;//direset jadi satu karena ini adalah data lanjutan paket, agar numcount di bill_patient_row satu
          $cost_dr    = $cost_dr;
          $cost_jp    = 0;
          $sales_bahp   = 0;
          $cost_other   = 0;
          $kso      = 0;      // kso dihitung tari paket
          $sales_rs     = 0;
          $tarif      = 0;
          $skb      = 0;
          $ket      = ($this->get_var('tindakan_ke','1')=='1')?' [Tindakan Ke '.$this->get_var('tindakan_ke','1').']':' [Paket Lanjutan Tindakan Ke '.$this->get_var('tindakan_ke','1').']';
                  
        }
        elseif($paket_parent == $ptid) // jika paket
        {
          // kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
          // kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
          // jadi jangan hitung jasa dokter, JP, BAHP, OTHER di kepala paket
                  $jumlah_paket   = $base->dbgetone("SELECT jml_tdk_paket FROM rehab_medik_tindakan_list WHERE ptid = ".$paket_parent);
                  $tarif      = $tarif * $jumlah_paket;       
          $cost_dr    = 0;
          $cost_jp    = $cost_jp * $jumlah_paket;
          $sales_bahp   = $sales_bahp * $jumlah_paket;
          $cost_other   = $cost_other * $jumlah_paket;
          $sales_rs     = $tarif;
          $kso      = $kso * $jumlah_paket; // kso dihitung tari paket
          $skb      = $skb * $jumlah_paket; // skb dihitung tari paket
          
          $ket      = ' [PAKET]';
        }
        elseif(($paket_parent=='')&&($jumlah_paket==''))
        {
          $jumlah_paket = 1;//satu agar numcount dibill_patient_row 1
          $ket = '';
        }
        
        $is_inpatient = $base->dbgetone("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
        $ifirm_id = $base->dbgetone("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
        
        $is_consul = $base->dbgetone("SELECT b.is_konsul FROM rehab_medik_tindakan_list a, poly_tdk_list b WHERE a.ptiid = b.ptiid AND a.ptid = ".$ptid);
        
        if($is_inpatient=='t')
        {
          if($is_consul=='t')
          {
            $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'consult_in'");
            $coaid_cost   = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 23 AND mytype = 'consult_in'");
            $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 23 AND mytype = 'consult_in'");
            $konsultasi = 'Konsultasi';
          }
          else
          {
            $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'treatment_in'");
            $coaid_cost   = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 23 AND mytype = 'treatment_in'");
            $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 23 AND mytype = 'treatment_in'");
            $konsultasi = 'Treatment';
          }
          
          $coaid_cost_jp    = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'jp_in'");
          $coaid_cost_other = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'other_in'");
          $coaid_sales_bahp = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'bahp_in'");
        }
        else
        {
          if($is_consul=='t')
          {
            $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'consult_out'");
            $coaid_cost   = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 23 AND mytype = 'consult_out'");
            $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 23 AND mytype = 'consult_out'");
            $konsultasi = 'Konsultasi';
          }
          else
          {
            $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'treatment_out'");
            $coaid_cost   = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 23 AND mytype = 'treatment_out'");
            $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 23 AND mytype = 'treatment_out'");
            $konsultasi = 'Treatment';
          }
          
          $coaid_cost_jp    = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'jp_out'");
          $coaid_cost_other = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'other_out'");
          $coaid_sales_bahp = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'bahp_out'");
        }
        
        if($coaid=='')
        {
          die("<script>alert('COA untuk ".$konsultasi." belum di set');window.location.replace('?mod=tindakan_pasien_inap&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
        }
        
        $tgl_tindakan = $base->dbGetOne("SELECT x.tgl_tindakan FROM rehab_medik_tindakan_list x WHERE x.ptid =  $ptid");
        $rec["regpid"] = $regpid;
        $rec["bill_id"] = $ptid;
        $rec["doctor_id"] = $doctor_id;
        $rec["description"] = $this->get_var("desc").$ket;
        $rec["bphid"] = 48;
        $rec["amount"] = number_format($tarif,0,'','');
        $rec["numcount"] = number_format($jumlah_paket,0,'','');
        if($use_skb == 't')
          $rec["skb_amount"] = number_format($skb,0,'','');
        else
          $rec["skb_amount"] = 0;
          
        $rec["cost_dr"] = number_format($cost_dr,0,'','');
        $rec["cost_jp"] = number_format($cost_jp,0,'','');
        $rec["sales_bahp"] = number_format($sales_bahp,0,'','');
        $rec["cost_other"] = number_format($cost_other,0,'','');
        $rec["sales_rs"] = number_format($sales_rs,0,'','');
        $rec["real_amount"] = number_format($tarif,0,'','');
        $rec["cost_dr_orig"] = number_format($cost_dr,0,'','');
        $rec["cost_jp_orig"] = number_format($cost_jp,0,'','');
        $rec["sales_bahp_orig"] = number_format($sales_bahp,0,'','');
        $rec["cost_other_orig"] = number_format($cost_other,0,'','');
        $rec["sales_rs_orig"] = number_format($sales_rs,0,'','');
        $rec["input_date"] = $tgl_tindakan;
        $rec["base_id"] = $ptiid;
        $rec["coaid"] = $coaid;
        $rec["coaid_cost"] = $coaid_cost;
        $rec["coaid_charges"] = $coaid_charges;
        
        $rec["kso"] = number_format($kso,0,'','');
        $rec["kso_orig"] = number_format($kso,0,'','');
        
        $rec["is_dijamin"] = ($ifirm_id > 0) ? 't' : 'f';
        
        $rec["create_id"] = $_SESSION['userdata']->pid;
        $rec["modify_id"] = $_SESSION['userdata']->pid;
        $rec["periode_id"] = $periode_id;
        
        $rec["coaid_cost_jp"]     =   $coaid_cost_jp ;
        $rec["coaid_cost_other"]  =   $coaid_cost_other;
        $rec["coaid_sales_bahp"]  =   $coaid_sales_bahp;
        
        $sql = "SELECT * FROM bill_patient_row WHERE 1=2";
        $rs = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$rec);
        $rs = $base->dbquery($sql);
            
        if(!$rs)
        {
          $base->db->rollBackTrans();
          $alert = $base->getLang('GAGAL KONFIRMASI TINDAKAN');
        }
               
        $ok = $base->dbquery("UPDATE rehab_medik_tindakan_list SET is_confirmed = true WHERE ptid = ".$ptid);
      }
      else
      {
        $base->db->rollBackTrans();
        $alert = $base->getLang('BELUM ADA TARIF');
      }
      
          
      if($base->db->debug == true)
      {
        $base->db->rollBackTrans();
        die('DEBUG');
      }
                
      if($ok)
      {
          //Jika dari registrasi jangan ada begin & commit (sudah ada di registrasinya)
              if($from!='registrasi')  
        $base->db->commitTrans();
        $alert = $base->getLang('TINDAKAN SUDAH DIKONFIRMASI');
      } 
      else  
      {
          //Jika dari registrasi jangan ada begin & commit (sudah ada di registrasinya)
              if($from!='registrasi')
        $base->db->rollBackTrans();
        $alert = $base->getLang('GAGAL KONFIRMASI TINDAKAN');
      }

          if($from=='kasir'){ 
              die("<script>alert('".$alert."');
                  window.opener.location.replace('?mod=view_bill_controller&add_treatment=t&pid=".$pid."&regpid=".$regpid."&".MYSID."');
                  window.close();
                  </script>");
          }        

      if($from!='registrasi'){
          if($from == 'Auto Confirm Kasir')
          {
            die("<script languange='javascript'>alert('Sudah Dikonfirmasi'); window.location.replace('?mod=kasir_controller&cmd=konfirmasi_penunjang_medis&".MYSID."');</script>"); 
          }
          else
          {
            die("<script>alert('".$alert."');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>"); 
          }
      }
    }

    function sub_medical_treatment_confirm_hemo($base)
    {
      // ------------ ATURAN PEKET KUNJUNGAN ---------------
    
      // kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
      // kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
      // jadi jangan hitung jasa dokter di kepala paket
      // komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
      // kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
      // kalau ada yang mau modifikasi konsep harap hubungi JO_AMB'
      
        //$base->db->debug = true;
      $from = $this->get_var("from");
      
      $ptid = $this->get_var("billid");
      $regpid = $this->get_var("regpid");
      $pid = $this->get_var("pid");
      $jmid = $this->get_var("jmid");

      // cek pasien masih bisa di tambahin bill atau tidak
      $cek_orderable = $this->is_orderable($base,$regpid);      
      
      if($cek_orderable== false)
      {
        die("<script>alert('".$base->getLang("Tidah dapat di konfirmasi karena pasien sudah dikeluarkan atau dikonfirmasi oleh bagian keuangan.")."');window.location.replace('?mod=tindakan_hemodialisa&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
      }
          
      $base->db->beginTrans();
      
      // cek dulu apakah masuk ke dalam paket atau tidak lihat paket_parent_ptid
      $sql = "SELECT paket_parent_ptid,pttid,doctor_id FROM hemodialisa_tindakan_list WHERE ptid = ".$ptid;
      $rs_hemo = $base->dbquery($sql);
      
      $paket_parent = $rs_hemo->fields['paket_parent_ptid'];
      $pttid = $rs_hemo->fields['pttid'];
      $doctor_id = $rs_hemo->fields['doctor_id'];
      
      if($regpid=='')
        $use_skb = 'f';
      else
        $use_skb = $base->dbgetone("SELECT is_use_skb(".$regpid.")");   
      
      if($use_skb == '') $use_skb = 'f';
      
      if($pttid!='') // jika ada id tarif
      {
        $rs_tarif = $base->dbquery("SELECT ptiid, coalesce(cost_dr,0) as cost_dr, coalesce(cost_jp,0) as cost_jp, 
                          coalesce(cost_other,0) as cost_other, coalesce(sales_rs,0) as sales_rs,
                          coalesce(sales_bahp,0) as sales_bahp, coalesce(kso,0) as kso,
                          skb, periode_id
                      FROM poly_tdk_tarif 
                      WHERE pttid = ".$pttid); 
        
        $ptiid = $rs_tarif->fields['ptiid'];
        $periode_id = $rs_tarif->fields['periode_id'];
        $cost_dr = $rs_tarif->fields['cost_dr'];
        $cost_jp = $rs_tarif->fields['cost_jp'];
        $sales_bahp = $rs_tarif->fields['sales_bahp'];
        $cost_other = $rs_tarif->fields['cost_other'];
        $sales_rs = $rs_tarif->fields['sales_rs'];
        $skb = $rs_tarif->fields['skb'];
        $kso = $rs_tarif->fields['kso'];
          
        $tarif = $cost_dr + $sales_rs;
      }
      else
        $tarif = 0;
                
      if($tarif > 0) //jika ada tarif
      { 
        // jika tindakan bagian dari paket maka jasa dokter nya harus di bagi dengan jumlah tindakan dalam paket tersebut
        if($paket_parent!='' && $paket_parent != $ptid) 
        {
          //echo 'test1';
          $jumlah_paket = $base->dbgetone("SELECT jml_tdk_paket FROM hemodialisa_tindakan_list WHERE ptid = ".$paket_parent);
          if($jumlah_paket < 1)
          {
            $base->db->rollBackTrans();
            $alert = $base->getLang('Jumlah tindakan untuk paket harus lebih dari 1');
            die("<script>alert('".$alert."');window.location.replace('?mod=tindakan_hemodialisa&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
          }
                  $jumlah_paket   = 1;//direset jadi satu karena ini adalah data lanjutan paket, agar numcount di bill_patient_row satu       
          $cost_dr = $rs_tarif->fields['cost_dr'];
          $cost_jp = 0;
          $sales_bahp   = 0;
          $cost_other = 0;
          $sales_rs = 0;
          $tarif = 0;
          $kso      = 0;      // kso dihitung tari paket
          $skb = 0;
          $ket      = ($this->get_var('tindakan_ke','1')=='1')?' [Tindakan Ke '.$this->get_var('tindakan_ke','1').']':' [Paket Lanjutan Tindakan Ke '.$this->get_var('tindakan_ke','1').']';
        }
        elseif($paket_parent == $ptid)
        {
          // kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
          // kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
          // jadi jangan hitung jasa dokter, JP, BAHP, OTHER di kepala paket
                  $jumlah_paket   = $base->dbgetone("SELECT jml_tdk_paket FROM hemodialisa_tindakan_list WHERE ptid = ".$paket_parent);       
                  $tarif      = $tarif * $jumlah_paket;       
          $cost_dr    = 0;
          $cost_jp    = $cost_jp * $jumlah_paket;
          $sales_bahp   = $sales_bahp * $jumlah_paket;
          $cost_other   = $cost_other * $jumlah_paket;
          $sales_rs     = $tarif;
          $kso      = $kso * $jumlah_paket; // kso dihitung tari paket
          $skb      = $skb * $jumlah_paket; // skb dihitung tari paket
                  
          $ket = ' [PAKET]';
        }
        elseif(($paket_parent=='')&&($jumlah_paket==''))
        {
          $jumlah_paket = 1;//satu agar numcount dibill_patient_row 1       
          $ket = '';
        }
                      
        $is_inpatient = $base->dbgetone("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
        $ifirm_id = $base->dbgetone("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
        
        $is_consul = $base->dbgetone("SELECT b.is_konsul FROM hemodialisa_tindakan_list a, poly_tdk_list b WHERE a.ptiid = b.ptiid AND a.ptid = ".$ptid);
        
        if($is_inpatient=='t')
        {
          if($is_consul=='t')
          {
            $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'consult_in'");
            $coaid_cost   = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 81 AND mytype = 'consult_in'");
            $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 81 AND mytype = 'consult_in'");
            $konsultasi = 'Konsultasi';
          }
          else
          {
            $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'treatment_in'");
            $coaid_cost   = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 81 AND mytype = 'treatment_in'");
            $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 81 AND mytype = 'treatment_in'");
            $konsultasi = 'Treatment';
          }
          $coaid_cost_jp    = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'jp_in'");
          $coaid_cost_other = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'other_in'");
          $coaid_sales_bahp = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'bahp_in'");
        }
        else
        {
          if($is_consul=='t')
          {
            $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'consult_out'");
            $coaid_cost   = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 81 AND mytype = 'consult_out'");
            $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 81 AND mytype = 'consult_out'");
            $konsultasi = 'Konsultasi';
          }
          else
          {
            $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'treatment_out'");
            $coaid_cost   = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 81 AND mytype = 'treatment_out'");
            $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 81 AND mytype = 'treatment_out'");
            $konsultasi = 'Treatment';
          }
          $coaid_cost_jp    = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'jp_out'");
          $coaid_cost_other = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'other_out'");
          $coaid_sales_bahp = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'bahp_out'");
        }
        
        if($coaid=='')
        {
          die("<script>alert('COA untuk ".$konsultasi." belum di set');window.location.replace('?mod=tindakan_pasien_inap&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
        }
            
        $rec["regpid"] = $regpid;
        $rec["bill_id"] = $ptid;
        $rec["doctor_id"] = $doctor_id;
        $rec["description"] = $this->get_var("desc").$ket;
        $rec["bphid"] = 42;
        $rec["amount"] = number_format($tarif,0,'','');
        
        if($use_skb == 't')
          $rec["skb_amount"] = number_format($skb,0,'','');
        else
          $rec["skb_amount"] = 0;
          
        $rec["cost_dr"] = number_format($cost_dr,0,'','');
        $rec["cost_jp"] = number_format($cost_jp,0,'','');
        $rec["sales_bahp"] = number_format($sales_bahp,0,'','');
        $rec["cost_other"] = number_format($cost_other,0,'','');
        $rec["sales_rs"] = number_format($sales_rs,0,'','');
        $rec["real_amount"] = number_format($tarif,0,'','');
        $rec["cost_dr_orig"] = number_format($cost_dr,0,'','');
        $rec["cost_jp_orig"] = number_format($cost_jp,0,'','');
        $rec["sales_bahp_orig"] = number_format($sales_bahp,0,'','');
        $rec["cost_other_orig"] = number_format($cost_other,0,'','');
        $rec["sales_rs_orig"] = number_format($sales_rs,0,'','');
        $rec["base_id"] = $ptiid;
        $rec["coaid"] = $coaid;
        $rec["coaid_cost"] = $coaid_cost;
        $rec["coaid_charges"] = $coaid_charges;
        $rec["is_dijamin"] = ($ifirm_id > 0) ? 't' : 'f';
        $rec["create_id"] = $_SESSION['userdata']->pid;
        $rec["modify_id"] = $_SESSION['userdata']->pid;
        
        $rec["kso"] = number_format($kso,0,'','');
        $rec["kso_orig"] = number_format($kso,0,'','');
        
        $rec["periode_id"] = $periode_id;
        
        $rec["coaid_cost_jp"]     =   $coaid_cost_jp ;
        $rec["coaid_cost_other"]  =   $coaid_cost_other;
        $rec["coaid_sales_bahp"]  =   $coaid_sales_bahp;
        
        $sql = "SELECT * FROM bill_patient_row WHERE 1=2";
        $rs = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$rec);
        $rs = $base->dbquery($sql);
            
        if(!$rs)
        {
          $base->db->rollBackTrans();
          $alert = $base->getLang('GAGAL KONFIRMASI TINDAKAN');
        }
               
        $ok = $base->dbquery("UPDATE hemodialisa_tindakan_list SET is_confirmed = true WHERE ptid = ".$ptid);
      }
      else
      {
        $base->db->rollBackTrans();
        $alert = $base->getLang('BELUM ADA TARIF');
      }
              
      if($base->db->debug == true)
      {
        $base->db->rollBackTrans();
        die('DEBUG');
      }
          
      if($ok)
      {
        $base->db->commitTrans();
        $alert = $base->getLang('TINDAKAN SUDAH DIKONFIRMASI');
      } 
      else  
      {
        $base->db->rollBackTrans();
        $alert = $base->getLang('GAGAL KONFIRMASI TINDAKAN');
      }
          
          if($from=='kasir'){ 
              die("<script>alert('".$alert."');
                  window.opener.location.replace('?mod=view_bill_controller&add_treatment=t&pid=".$pid."&regpid=".$regpid."&".MYSID."');
                  window.close();
                  </script>");
          }
      
      if($from!='registrasi'){
        if($from == 'Auto Confirm Kasir')
        {
            die("<script languange='javascript'>alert('Sudah Dikonfirmasi'); window.location.replace('?mod=kasir_controller&cmd=konfirmasi_penunjang_medis&".MYSID."');</script>");
        }
        else
        {

          # die("<script>alert('".$alert."');window.location.replace('?mod=tindakan_hemodialisa&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
          return true;
        }
      }
    }

    # FUNGSI INI HANYA HARUS DIGUNAKAN DARI REVISI SOAP, JANGAN DIGUNAKAN OLEH PROSES LAIN
    function sub_apiGetSoapById($base)
    {
      $regpid  = intval($this->get_var('regpid',0));
      $soap_id = intval($this->get_var('soap_id',0));
      $source  = $this->get_var('source','');

      if ( !$regpid ) die(json_encode(array('success'=>false,'msg'=>'regpid tidak ada')));
      if ( !$soap_id ) die(json_encode(array('success'=>false,'msg'=>'SOAP id tidak ada')));
      if ( !$source ) die(json_encode(array('success'=>false,'msg'=>'source tidak ada')));

      $inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");

      if ( $inp == 't' ) {
        $table = "kunjungan_dokter";
        $id = "kdid";
        if ( $source == 'Perawat' )
        {
          $table = "ops_catper";
          $id = "catperid";
        }
      } else {
        $table = "ops_diagnosa";
        $id = "odid";
        if ( $source == 'Perawat' )
        {
          $table = "ops_diagnosa_perawat";
          $id = "odpid";
        }
      }

      $r = $base->dbQuery("SELECT subjective, objective, assesment, planning FROM $table WHERE $id = $soap_id");

      # data subjektif
      $subjective = array(
        'CCHPI'   => getContents($r->fields['subjective'],'[CCHPI]','[/CCHPI]'),
        'PMH'     => getContents($r->fields['subjective'],'[PMH]','[/PMH]'),
        'PSH'     => getContents($r->fields['subjective'],'[PSH]','[/PSH]'),
        'ALERGI'  => getContents($r->fields['subjective'],'[ALERGI]','[/ALERGI]'),
        'OTHER'   => getContents($r->fields['subjective'],'[OTHER]','[/OTHER]'),
      );

      # data objective
      $objective = array(
        'VITAL' => getContents($r->fields['objective'],'[VITAL]','[/VITAL]'),
        'PEXAM' => getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]'),
        'SEXAM' => getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]'),
        'OBSER' => getContents($r->fields['objective'],'[OBSER]','[/OBSER]'),
        'OTHER' => getContents($r->fields['objective'],'[OTHER]','[/OTHER]'),
      );

      # data assesment
      $assesment = array(
        'DIAGNOSIS' => getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]'),
        'PROBLEM'   => getContents($r->fields['assesment'],'[PROBLEM]','[/PROBLEM]'),
        'PNOTE'     => getContents($r->fields['assesment'],'[PNOTE]','[/PNOTE]'),
        'OTHER'     => getContents($r->fields['assesment'],'[OTHER]','[/OTHER]'),
      );

      # data planning
      $planning = array(
        'ORDER'     => getContents($r->fields['planning'],'[ORDER]','[/ORDER]'),
        'ADVICE'    => getContents($r->fields['planning'],'[ADVICE]','[/ADVICE]'),
        'KONSUL'    => getContents($r->fields['planning'],'[KONSUL]','[/KONSUL]'),
        'ORDEROKVK' => getContents($r->fields['planning'],'[ORDEROKVK]','[/ORDEROKVK]'),
        'PRESCRIP'  => getContents($r->fields['planning'],'[PRESCRIP]','[/PRESCRIP]'),
        'OTHER'     => getContents($r->fields['planning'],'[OTHER]','[/OTHER]'),
      );
      
      $data = array(
        'success' => true,
        'data'    => array(
          'subjective'  => $subjective,
          'objective'   => $objective,
          'assesment'   => $assesment,
          'planning'    => $planning,
        )
      );

      # INSERT KE temp_soap_data
      # masih develop
      # $this->_insertToTempData($base, $link_id);

      die(json_encode($data));

    }

    function _insertToTempData($base, $link_id)
    {
      $qi = array();
      $user = $_SESSION['userdata']->pid;

########## *** TINDAKAN ***
      $q_tdk = "SELECT a.regpid, 'tdk' as tipe, a.ptiid as data_id, b.tdkname as data_text, a.jumlah as qty, 'f' as cito
                  , a.did as did, a.diagnosa as other_notes, a.doctor_id as doc_id, '' as notes
                  , 'f' as cek
                FROM patient_tindakan a
                  INNER JOIN poly_tdk_list b ON b.locid = a.locid
                WHERE a.link_id = $link_id AND a.did NOT IN (SELECT x.did FROM department x WHERE x.dept_type='1' AND x.is_dept_list='3')";
      $r_tdk = $base->dbQuery($q_tdk);

      if ( $r_tdk->fields['cek'] == 't' )
      {
        die(json_encode(array('success'=>false, 'msg'=>'Tindakan sudah dikonfirmasi, tidak bisa melanjutkan proses')));
      }
      elseif ( !$r_tdk->EOF )
      {
        while( !$r_tdk->EOF )
        {
          $regpid       = $r_tdk->fields['regpid'];
          $tipe         = $r_tdk->fields['tipe'];
          $data_id      = $r_tdk->fields['data_id'];
          $data_text    = $r_tdk->fields['data_text'];
          $qty          = $r_tdk->fields['qty'];
          $cito         = $r_tdk->fields['cito'];
          $did          = $r_tdk->fields['did'];
          $other_notes  = $r_tdk->fields['other_notes'];
          $doc_id       = $r_tdk->fields['doc_id'];
          $notes        = $r_tdk->fields['notes'];

          $qi[] = "INSERT INTO temp_soap_data (regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, notes, user_id, entry_time)
                    VALUES($regpid, '$tipe', $data_id, '$data_text', $qty, '$cito', $did, '$other_notes', $doc_id, '$notes', $user, 'NOW()')";

          $r_tdk->moveNext();
        }
      }

########## *** LAB ***
      $q_lab = "SELECT a.regpid, 'lab' as tipe, b.lpid as data_id, c.lpname as data_text, 1 as qty, is_cito as cito
                  , 'null' as did, a.diag_klinik as other_notes, a.tester_id as doc_id, a.order_note as notes
                  , a.is_valid as cek
                FROM laboratory_order_chem a
                  INNER JOIN laboratory_order_chem_detail b ON b.locid = a.locid
                  INNER JOIN laboratory_param c ON c.lpid = b.lpid
                WHERE a.link_id = $link_id";
      $r_lab = $base->dbQuery($q_lab);

      if ( $r_lab->fields['cek'] == 't' )
      {
        die(json_encode(array('success'=>false, 'msg'=>'Order Lab sudah dikonfirmasi, tidak bisa melanjutkan proses')));
      }
      elseif ( !$r_lab->EOF )
      {
        while( !$r_lab->EOF )
        {
          $regpid       = $r_lab->fields['regpid'];
          $tipe         = $r_lab->fields['tipe'];
          $data_id      = $r_lab->fields['data_id'];
          $data_text    = $r_lab->fields['data_text'];
          $qty          = $r_lab->fields['qty'];
          $cito         = $r_lab->fields['cito'];
          $did          = $r_lab->fields['did'];
          $other_notes  = $r_lab->fields['other_notes'];
          $doc_id       = $r_lab->fields['doc_id'];
          $notes        = $r_lab->fields['notes'];

          $qi[] = "INSERT INTO temp_soap_data (regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, notes, user_id, entry_time)
                    VALUES($regpid, '$tipe', $data_id, '$data_text', $qty, '$cito', $did, '$other_notes', $doc_id, '$notes', $user, 'NOW()')";

          $r_lab->moveNext();
        }
      }

########## *** RAD ***
      $q_rad = "SELECT a.regpid, 'rad' as tipe, b.rsid as data_id, c.jenis_periksa as data_text, 1 as qty, is_cito as cito
                  , 'null' as did, a.diag_klinik as other_notes, a.tester_id as doc_id, a.notes
                  , a.is_valid as cek
                FROM radiologi_order_mst a
                  INNER JOIN radiologi_order b ON b.romid = a.romid
                  INNER JOIN radiologi_setup c ON c.rsid = b.rsid
                WHERE a.link_id = $link_id";
      $r_rad = $base->dbQuery($q_rad);

      if ( $r_rad->fields['cek'] == 't' )
      {
        die(json_encode(array('success'=>false, 'msg'=>'Order Rad sudah dikonfirmasi, tidak bisa melanjutkan proses')));
      }
      elseif ( !$r_rad->EOF )
      {
        while( !$r_rad->EOF )
        {
          $regpid       = $r_rad->fields['regpid'];
          $tipe         = $r_rad->fields['tipe'];
          $data_id      = $r_rad->fields['data_id'];
          $data_text    = $r_rad->fields['data_text'];
          $qty          = $r_rad->fields['qty'];
          $cito         = $r_rad->fields['cito'];
          $did          = $r_rad->fields['did'];
          $other_notes  = $r_rad->fields['other_notes'];
          $doc_id       = $r_rad->fields['doc_id'];
          $notes        = $r_rad->fields['notes'];

          $qi[] = "INSERT INTO temp_soap_data (regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, notes, user_id, entry_time)
                    VALUES($regpid, '$tipe', $data_id, '$data_text', $qty, '$cito', $did, '$other_notes', $doc_id, '$notes', $user, 'NOW()')";

          $r_rad->moveNext();
        }
      }

########## *** EQUIPMENT ***
      $q_equ = "SELECT a.regpid, 'equ' as tipe, b.eqid as data_id, b.longname as data_text, a.numcount as qty, 'f' as cito
                  , a.did as did, 'null' as other_notes, a.doctor_id as doc_id, a.notes
                  , 'f' as cek
                FROM patient_alat a
                  INNER JOIN equipment b ON b.eqid = a.eqid
                WHERE a.link_id = $link_id";
      $r_equ = $base->dbQuery($q_equ);

      if ( $r_equ->fields['cek'] == 't' )
      {
        die(json_encode(array('success'=>false, 'msg'=>'Equipment sudah dikonfirmasi, tidak bisa melanjutkan proses')));
      }
      elseif ( !$r_equ->EOF )
      {
        while( !$r_equ->EOF )
        {
          $regpid       = $r_equ->fields['regpid'];
          $tipe         = $r_equ->fields['tipe'];
          $data_id      = $r_equ->fields['data_id'];
          $data_text    = $r_equ->fields['data_text'];
          $qty          = $r_equ->fields['qty'];
          $cito         = $r_equ->fields['cito'];
          $did          = $r_equ->fields['did'];
          $other_notes  = $r_equ->fields['other_notes'];
          $doc_id       = $r_equ->fields['doc_id'];
          $notes        = $r_equ->fields['notes'];

          $qi[] = "INSERT INTO temp_soap_data (regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, notes, user_id, entry_time)
                    VALUES($regpid, '$tipe', $data_id, '$data_text', $qty, '$cito', $did, '$other_notes', $doc_id, '$notes', $user, 'NOW()')";

          $r_equ->moveNext();
        }
      }

########## *** HEMODIALISA ***
      $q_hemo = "SELECT a.regpid, 'hemo' as tipe, b.ptiid as data_id, c.tdkname as data_text, b.numcount as qty, 'f' as cito
                  , a.did as did, 'null' as other_notes, a.tester_id as doc_id, a.notes
                  , (CASE WHEN (SELECT COUNT(x.ptid) FROM hemodialisa_tindakan_list x WHERE x.jmid = a.jmid) > 0 THEN 't' ELSE 'f' END) as cek
                FROM jangmed_order a
                  INNER JOIN hemodialisa_tindakan_list b ON b.jmid = a.jmid
                  INNER JOIN poly_tdk_list c ON c.ptiid = b.ptiid
                WHERE a.link_id = $link_id AND a.did = SELECT did FROM department WHERE dept_code='hemodialisa'";
      $r_hemo = $base->dbQuery($q_hemo);

      if ( $r_hemo->fields['cek'] == 't' )
      {
        die(json_encode(array('success'=>false, 'msg'=>'Equipment sudah dikonfirmasi, tidak bisa melanjutkan proses')));
      }
      elseif ( !$r_hemo->EOF )
      {
        while( !$r_hemo->EOF )
        {
          $regpid       = $r_hemo->fields['regpid'];
          $tipe         = $r_hemo->fields['tipe'];
          $data_id      = $r_hemo->fields['data_id'];
          $data_text    = $r_hemo->fields['data_text'];
          $qty          = $r_hemo->fields['qty'];
          $cito         = $r_hemo->fields['cito'];
          $did          = $r_hemo->fields['did'];
          $other_notes  = $r_hemo->fields['other_notes'];
          $doc_id       = $r_hemo->fields['doc_id'];
          $notes        = $r_hemo->fields['notes'];

          $qi[] = "INSERT INTO temp_soap_data (regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, notes, user_id, entry_time)
                    VALUES($regpid, '$tipe', $data_id, '$data_text', $qty, '$cito', $did, '$other_notes', $doc_id, '$notes', $user, 'NOW()')";

          $r_hemo->moveNext();
        }
      }
    }

    function sub_apiGetAllDataSoap($base)
    {
      $pid = intval($this->get_var('pid'));

      if ( !$pid ) { die(json_encode(array('success'=>false, 'msg'=>'PID kosong'))); }

      $condition = " AND b.pid = $pid ";

      $q = "SELECT a.subjective, a.objective, a.assesment, a.planning, NULL AS intruksi, 't' AS is_verif
                  , NULL AS verif_date
                  , NULL AS verif_time
                  , NULL AS verif_by
                  , TO_CHAR(a.tgl_kunjungan, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.tgl_kunjungan, 'HH24:MI') as diag_time
                  , a.kdid as id, get_name(a.pid) as doctor
                  , 'Dokter' as source
                  , 0 as gambar
                  , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
            FROM kunjungan_dokter a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 $condition
            UNION ALL
            SELECT a.subjective, a.objective, a.assesment, a.planning, a.intruksi, a.is_verified as is_verif
                  , TO_CHAR(a.verified_time, 'DD Month YYYY') as verif_date
                  , TO_CHAR(a.verified_time, 'HH24:MI') as verif_time
                  , get_name(a.verified_id) as verif_by
                  , TO_CHAR(a.create_time, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.create_time, 'HH24:MI') as diag_time
                  , a.catperid as id, get_name(a.create_id::integer) as doctor
                  , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis' WHEN is_fisioterapi = 't' THEN 'Fisioterapi' WHEN is_gizi = 't' THEN 'Gizi' ELSE 'Perawat' END) as source
                  , 0 as gambar
                  , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
            FROM ops_catper a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 $condition
            UNION ALL
            SELECT a.subjective, a.objective, a.assesment, a.planning, NULL AS intruksi, 't' AS is_verif
                , NULL AS verif_date
                , NULL AS verif_time
                , NULL AS verif_by
                , TO_CHAR(a.diag_date, 'DD Month YYYY') as diag_date
                , TO_CHAR(a.diag_date, 'HH24:MI') as diag_time
                , a.odid as id, get_name(a.doctor_id) as doctor
                , 'Dokter' as source
                , a.odid as gambar
                , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
            FROM ops_diagnosa a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 $condition
            UNION ALL
            SELECT a.subjective, a.objective, a.assesment, a.planning, a.intruksi, a.is_verif
                  , TO_CHAR(a.verif_time, 'DD Month YYYY') as verif_date
                  , TO_CHAR(a.verif_time, 'HH24:MI') as verif_time
                  , get_name(a.verif_by) as verif_by
                  , TO_CHAR(a.diag_date, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.diag_date, 'HH24:MI') as diag_time
                  , a.odpid as id, get_name(a.create_id) as doctor
                  , 'Perawat' as source
                  , 0 as gambar
                  , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
            FROM ops_diagnosa_perawat a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 $condition";
      $r = $base->dbQuery($q);

      $data = array();

      if( $r->EOF )
      {
        die(json_encode(array('success' => false, 'data' => null)));
      }
      else
      {
        while ( !$r->EOF )
        {
          $sub = $obj = $ass = $pla = array();

          ### PARSING SUBJECTIVE
          # GET CONTENT BETWEEN CERTAIN TAGS
          $cchpi  = getContents($r->fields['subjective'],'[CCHPI]','[/CCHPI]');
          $pmh    = getContents($r->fields['subjective'],'[PMH]','[/PMH]');
          $psh    = getContents($r->fields['subjective'],'[PSH]','[/PSH]');
          $alergi = getContents($r->fields['subjective'],'[ALERGI]','[/ALERGI]');
          $s_other= getContents($r->fields['subjective'],'[OTHER]','[/OTHER]');
          $exist  = false;
          
          # ADD TO ARRAY IF DATA EXIST
          if ( isset($cchpi[0]) )
          {
            $exist = true;
            $sub['cc_hpi'] = array('data_cc_hpi' => trim($cchpi[0]));
          }

          if ( isset($pmh[0]) )
          {
            $exist = true;
            $sub['pmh'] = array('data_pmh' => trim($pmh[0]));
          }
          
          if ( isset($psh[0]) )
          {
            $exist = true;
            $sub['psh'] = array('data_psh' => trim($psh[0]));
          }

          if ( isset($alergi[0]) )
          {
            $exist = true;
            $sub['alergi'] = array('data_alergi' => trim($alergi[0]));
          }

          # fix_other
          if ( isset($s_other[0]) )
          {
            $exist = true;
            $sub['other'] = array('data_other' => trim($s_other[0]));
          }

          if ( !$exist )
            $sub['data_subjective'] = trim($r->fields['subjective']);

          ### END SUBJECTIVE

          ### PARSING OBJECTIVE
          # GET CONTENT BETWEEN CERTAIN TAGS
          $vital  = getContents($r->fields['objective'],'[VITAL]','[/VITAL]');
          $pexam  = getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]');
          $sexam  = getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]');
          $obser  = getContents($r->fields['objective'],'[OBSER]','[/OBSER]');
          $o_other= getContents($r->fields['objective'],'[OTHER]','[/OTHER]');
          $imgs   = $r->fields['gambar'];



          $exist  = false;
          
          # ADD TO ARRAY IF DATA EXIST
          if ( isset($vital[0]) )
          {
            $exist = true;
            $obj['vital'] = array('data_vital' => trim($vital[0]));
          }

          if ( isset($pexam[0]) )
          {
            $exist = true;
            if($imgs)
            {

              $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"Lihat Gambar","odids"=>$r->fields['gambar']);
            }
            else
            {
               $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"","odids"=>0);
            }
          }
          
          if ( isset($sexam[0]) )
          {
            $exist = true;
            $obj['sexam'] = array('data_sexam' => trim($sexam[0]));
          }

          if ( isset($obser[0]) )
          {
            $exist = true;
            $obj['obser'] = array('data_obser' => trim($obser[0]));
          }

          # fix_other
          if ( isset($o_other[0]) )
          {
            $exist = true;
            $obj['other'] = array('data_other' => trim($o_other[0]));
          }

          if ( !$exist ){
            $obj['data_objective'] = trim($r->fields['objective']);
          }




          ### END OBJECTIVE

          ### PARSING ASSESMENT
          # GET CONTENT BETWEEN CERTAIN TAGS
          $diagnosis  = getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
          $problem    = getContents($r->fields['assesment'],'[PROBLEM]','[/PROBLEM]');
          $pnote      = getContents($r->fields['assesment'],'[PNOTE]','[/PNOTE]');
          $a_other    = getContents($r->fields['assesment'],'[OTHER]','[/OTHER]');
          $exist  = false;
          
          # ADD TO ARRAY IF DATA EXIST
          if ( isset($diagnosis[0]) )
          {
            $exist = true;
            $ass['diagnosis'] = array('data_diagnosis' => trim($diagnosis[0]));
          }

          if ( isset($problem[0]) )
          {
            $exist = true;
            $ass['problem'] = array('data_problem' => trim($problem[0]));
          }
          
          if ( isset($pnote[0]) )
          {
            $exist = true;
            $ass['pnote'] = array('data_pnote' => trim($pnote[0]));
          }

          # fix_other
          if ( isset($a_other[0]) )
          {
            $exist = true;
            $ass['other'] = array('data_other' => trim($a_other[0]));
          }

          if ( !$exist )
            $ass['data_assesment'] = trim($r->fields['assesment']);

          ### END ASSESMENT

          ### PARSING PLANNING
          # GET CONTENT BETWEEN CERTAIN TAGS
          $order      = getContents($r->fields['planning'],'[ORDER]','[/ORDER]');
          $advice     = getContents($r->fields['planning'],'[ADVICE]','[/ADVICE]');
          $konsul     = getContents($r->fields['planning'],'[KONSUL]','[/KONSUL]');
          $orderokvk  = getContents($r->fields['planning'],'[ORDEROKVK]','[/ORDEROKVK]');
          $prescrip   = getContents($r->fields['planning'],'[PRESCRIP]','[/PRESCRIP]');
          $p_other    = getContents($r->fields['planning'],'[OTHER]','[/OTHER]');
          $exist      = false;
          
          # ADD TO ARRAY IF DATA EXIST
          if ( isset($order[0]) )
          {
            $exist = true;
            $pla['order'] = array('data_order' => trim($order[0]));
          }

          if ( isset($advice[0]) )
          {
            $exist = true;
            $pla['advice'] = array('data_advice' => trim($advice[0]));
          }
          
          if ( isset($konsul[0]) )
          {
            $exist = true;
            $pla['konsul'] = array('data_konsul' => trim($konsul[0]));
          }

          if ( isset($orderokvk[0]) )
          {
            $exist = true;
            $pla['orderokvk'] = array('data_orderokvk' => trim($orderokvk[0]));
          }

          if ( isset($prescrip[0]) )
          {
            $exist = true;
            $pla['prescrip'] = array('data_prescrip' => trim($prescrip[0]));
          }

          # fix_other
          if ( isset($p_other[0]) )
          {
            $exist = true;
            $pla['other'] = array('data_other' => trim($p_other[0]));
          }

          if ( !$exist )
            $pla['data_planning'] = trim($r->fields['planning']);

          ### END ASSESMENT

          $data_intruksi = trim($r->fields['intruksi']);
          $exist = false;

          $block_verif = '';

          if ($data_intruksi != '')
          {
            $exist = true;
            $int['data_intruksi'] = $data_intruksi;

            if ( $r->fields['is_verif'] == 't' )
            {
              $ctn_verif = array('ctn_verif_true' => true);
            }
            else
            {
              $ctn_verif = array('ctn_verif_false' => true);
            }

            ## ADD TO DATA
            $data['DataSOAP'][] = array_merge(
                                    array(
                                      'id'          => $r->fields['id'],
                                      'inc'         => $inc++,
                                      'source'      => $r->fields['source'],
                                      'tipe'        => $r->fields['tipe'],
                                      'diag_date'   => $r->fields['diag_date'],
                                      'diag_time'   => $r->fields['diag_time'],
                                      'doctor'      => $r->fields['doctor'],
                                      'is_verif'    => $r->fields['is_verif'],
                                      'verif_date'  => $r->fields['verif_date'],
                                      'verif_time'  => $r->fields['verif_time'],
                                      'verif_by'    => $r->fields['verif_by'],
                                      'nomor_class' => '2'
                                    ),

                                    array('BlockVerifPerawat'  => $ctn_verif),
                                    array('DataSubjective'     => $sub),
                                    array('DataObjective'      => $obj),
                                    array('DataAssesment'      => $ass),
                                    array('DataPlanning'       => $pla),
                                    array('DataIntruksi'       => $int)
                                  );
          }
          else
          {
            ## ADD TO DATA
            $data['DataSOAP'][] = array_merge(
                                    array(
                                      'id'          => $r->fields['id'],
                                      'inc'         => $inc++,
                                      'source'      => $r->fields['source'],
                                      'tipe'        => $r->fields['tipe'],
                                      'diag_date'   => $r->fields['diag_date'],
                                      'diag_time'   => $r->fields['diag_time'],
                                      'doctor'      => $r->fields['doctor'],
                                      'nomor_class' => '3'
                                    ),

                                    array('DataSubjective' => $sub),
                                    array('DataObjective'  => $obj),
                                    array('DataAssesment'  => $ass),
                                    array('DataPlanning'   => $pla)
                                  );
          }

          $r->moveNext();
        }

        die(json_encode(array('success'=>true, 'data'=>json_encode($data))));

      }

    }

    function sub_apiCekDischarge($base)
    {
      $regpid = intval($this->get_var('regpid'));

      if ( !$regpid ) { die(json_encode(array('success'=>false, 'msg'=>'regpid kosong'))); }

      $dis = _getIsBill($base,$regpid);

      die(json_encode(array('success'=>true, 'dis'=>$dis)));
    }

    function sub_apiSaveTempData($base)
    {
      $regpid = intval($this->get_var('regpid'));
      $data = $this->get_var('data');
      $tipe = $this->get_var('tipe');
      $grup = $this->get_var('grup');
      $user = $_SESSION['userdata']->pid;

      if ( !$regpid ) { die(json_encode(array('success'=>false, 'msg'=>'regpid kosong'))); }

      $rec = array();

      $rec['tipe']      = $tipe;
      $rec['data_text'] = $data;
      $rec['grup']      = $grup;
      $rec['regpid']    = $regpid;
      $rec['user_id']   = $user;

      $base->db->beginTrans();

      $ok = $base->dbQuery("DELETE FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user AND tipe = '$tipe' AND grup = '$grup'");

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'terdapat kesalahan data saat hapus temp_data ' . _clearErrorMsg($base->db->errormsg()) )));
      }

      $rs   = $base->dbQuery("SELECT * FROM temp_soap_data WHERE 1 = 2");
      $sqli = $base->db->getInsertSql($rs, $rec);
      $ok   = $base->dbQuery($sqli);

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'terdapat kesalahan data saat insert temp_data ' . _clearErrorMsg($base->db->errormsg()) )));
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'data temp berhasil disimpan')));
    }

    function sub_apiGetTempData($base)
    {
      $regpid = intval($this->get_var('regpid'));
      $user   = $_SESSION['userdata']->pid;

      if ( !$regpid ) { die(json_encode(array('success'=>false, 'msg'=>'regpid kosong'))); }

###### TEMP DATA TABLE
      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user ORDER BY tipe";
      $r = $base->dbQuery($q);

      $data = array();

      while ( !$r->EOF )
      {
        if ( $r->fields['data_id'] && ($r->fields['tipe'] != 'alg' && $r->fields['tipe'] != 'icd') )
        {
          $data[$r->fields['grup']]['ORDERLIST'][$r->fields['tipe']][] = $r->fields['data_text'] . "\n";
        }
        else
        {
          $data[$r->fields['grup']][$r->fields['tipe']] = $r->fields['data_text'];
        }

        $r->moveNext();
      }

###### OK / VK
      $q = "SELECT a.*, c.name_real as doc, d.tdkname, to_char(a.tgl_operasi, 'DD Month YYYY HH24:MI') as tgl
            FROM or_order_temp a 
              LEFT JOIN or_order_rencana_tdk_temp b ON b.ootid = a.ootid
              LEFT JOIN or_tindakan d ON b.otdkid = d.otdkid
              LEFT JOIN person c ON c.pid = a.doctor_id
            WHERE a.regpid = $regpid AND a.create_id = $user ORDER BY b.oorttid";
      $r = $base->dbQuery($q);

      if ( !$r->EOF )
      {
        $data['planning']['ORDERLIST_OKVK']['OK']['ootid'] = $r->fields['ootid'];
        $data['planning']['ORDERLIST_OKVK']['OK']['text']  = $r->fields['doc'] . "\n" . $r->fields['tgl'];

        while( !$r->EOF )
        {
          $data['planning']['ORDERLIST_OKVK']['OK']['text'] .= "\n" . $r->fields['tdkname'];
          $r->moveNext();
        }
      }

      $q = "SELECT a.*, to_char(a.tanggal_order, 'DD Month YYYY HH24:MI') as tgl
            FROM ob_order_temp a 
            WHERE a.regpid = $regpid AND a.create_id = $user";
      $r = $base->dbQuery($q);

      if ( !$r->EOF )
      {
        $data['planning']['ORDERLIST_OKVK']['VK']['obtid'] = $r->fields['obtid'];
        $data['planning']['ORDERLIST_OKVK']['VK']['text']  = "\n" . 'VK ' . $r->fields['tgl'];
      }

###### OBAT / RESEP
      $q = "SELECT b.nama_barang, b.kode_satuan, b.signa, b.banyak, a.kode_trans, b.kode_brg, b.kode_trans_d
            FROM transaksi_daily a 
              LEFT JOIN transaksi_daily_d b ON b.kode_trans = a.kode_trans
            WHERE a.noreg = $regpid AND a.create_id = $user AND a.is_draft = 't'
            ORDER BY b.kode_trans_d";
      $r = $base->dbQuery($q);

      if ( !$r->EOF )
      {
        $data['planning']['ORDERLIST_OBAT']['RESEP']['kode_trans'] = $r->fields['kode_trans'];
        $data['planning']['ORDERLIST_OBAT']['RESEP']['text'] = 'Input Elektronik' . "\n" . '---------------------------------------------------';

        while ( !$r->EOF )
        {
          $data['planning']['ORDERLIST_OBAT']['RESEP']['text'] .= "\n /R " . $r->fields['nama_barang'] . ' ' 
                                                                       . floatval($r->fields['banyak']) . ' ' 
                                                                       . $r->fields['kode_satuan'] . ' ' 
                                                                       . $r->fields['signa'];

          if ( $r->fields['kode_brg'] == 'OBT00000' )
          {
            $q_puyer = "SELECT b.nama_barang, b.kode_satuan, b.jumlah
                        FROM transaksi_daily_d a 
                          LEFT JOIN transaksi_daily_puyer_d b ON b.kode_trans_d = a.kode_trans_d
                        WHERE a.kode_trans_d = " . $r->fields['kode_trans_d'] . " ORDER BY b.kode_trans_d_pd ";
            $r_puyer = $base->dbQuery($q);

            while ( !$r_puyer->EOF )
            {
              $data['planning']['ORDERLIST_OBAT']['RESEP']['text'] .= "\n     "  . $r->fields['nama_barang'] . ' ' 
                                                                                 . $r->fields['jumlah'] . ' ' 
                                                                                 . $r->fields['kode_satuan'];
              $r_puyer->moveNext();
            }
          }

          $r->moveNext();
        }
      }

      die(json_encode(array('success'=>true, 'data'=>$data, 'count'=>count($data))));
    }

    function sub_apiDeleteTempData($base)
    {
      $regpid = intval($this->get_var('regpid'));
      $user = $_SESSION['userdata']->pid;

      if ( !$regpid ) { die(json_encode(array('success'=>false, 'msg'=>'regpid kosong'))); }

      $base->db->beginTrans();

      $ok = $base->dbQuery("DELETE FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user");

      if ( !$ok ) {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=> _clearErrorMsg($base->db->errormsg()) )));
      }

      $ok = $base->dbQuery("DELETE FROM or_order_temp WHERE regpid = $regpid AND create_id = $user");

      if ( !$ok ) {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=> _clearErrorMsg($base->db->errormsg()) )));
      }

      $ok = $base->dbQuery("DELETE FROM ob_order_temp WHERE regpid = $regpid AND create_id = $user");

      if ( !$ok ) {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=> _clearErrorMsg($base->db->errormsg()) )));
      }

      $ok = $base->dbQuery("DELETE FROM transaksi_daily WHERE noreg = $regpid AND create_id = $user");

      if ( !$ok ) {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=> _clearErrorMsg($base->db->errormsg()) )));
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'Data temp berhasil dihapus' )));
    }

  }

  # thanks to raina77ow from stackoverflow who did this pretty function  
  function getContents($str, $startDelimiter, $endDelimiter)
  {
    $contents = array();
    $startDelimiterLength = strlen($startDelimiter);
    $endDelimiterLength = strlen($endDelimiter);
    $startFrom = $contentStart = $contentEnd = 0;

    while (false !== ($contentStart = strpos($str, $startDelimiter, $startFrom))) {
      $contentStart += $startDelimiterLength;
      $contentEnd = strpos($str, $endDelimiter, $contentStart);
      if (false === $contentEnd) {
        break;
      }
      $contents[] = substr($str, $contentStart, $contentEnd - $contentStart);
      $startFrom = $contentEnd + $endDelimiterLength;
    }
    
    return $contents;
  }  

  auto_exec(__FILE__);
