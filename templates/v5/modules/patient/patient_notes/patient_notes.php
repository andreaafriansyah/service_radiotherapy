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
    // if($this->S['userdata']->pid==1)$base->db->debug = true;
      
      $regnum = $this->get_var('regnum');
      $regpid = $this->get_var('regpid');
      $pid    = $this->get_var('pid');
      
      # cegah_salah
      $cek_salah = $base->dbGetOne("SELECT 'ada' FROM regpatient WHERE regpid = $regpid AND pid = $pid");
      if ( $cek_salah !== 'ada' ) {
        die("<script>alert('Parameter pasien tidak valid, halaman akan diarahkan ke profil pasien dengan No RM : ".$pid."'); window.location.replace('index5.php#m/patient/patient_profile/?pid=".$pid."')</script>");
      }

      $tab    = $this->get_var('tab', '');
      $subtab = $this->get_var('subtab', '');

      # data ini ada jika di akses dari worklist doctor > tab referral
      $konsul_id   = $this->get_var('kdid',0);
      if ($konsul_id == 0)
      {
        $cek_konsul = $base->db->GetOne("SELECT kdid FROM konsul_dokter WHERE regpid = ? AND doctor_id = ? AND COALESCE(finish_by, 0) = 0", array($regpid, $user));
        if (intval($cek_konsul) <> 0) $konsul_id = $cek_konsul;
      }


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

      $doc_dpjp   = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");
      $user       = $_SESSION['userdata']->pid;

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

      # task_soap_perawat
      # myTask : soap perawat dept , kasih alias as name dan as id
      $qdept = "SELECT 'SOAP Perawat (Default)' as name, '' as id UNION ALL
                SELECT 'Farmasi Klinis' as name, 'farmasi' as id UNION ALL
                SELECT 'Fisioterapi' as name, 'fisio' as id UNION ALL
                SELECT 'Speech Therapist' as name, 'speech' as id UNION ALL
                SELECT 'Occupation Therapist' as name, 'occupation' as id UNION ALL
                SELECT 'Gizi' as name, 'gizi' as id";

      # s : myTask : soap perawat dept
      if ( $is_perawat )
      {
        $curr_nurse_dept = $base->dbGetOne("SELECT nurse_dept FROM person WHERE pid = " . $_SESSION['userdata']->pid);
        $qdept = "SELECT * FROM ($qdept) x WHERE id = '$curr_nurse_dept'";
      }
      # e : myTask : soap perawat dept

      $rdept = $base->dbQuery($qdept);
      $nurse_dept = $rdept->getMenu2('nurse_dept', $did_nurse, false, false, 0, 'class="input-sm" id="dept-soap"');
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
        $q = "SELECT pid as doctor_id, subjective, objective, assesment, planning, intruksi, is_verif -- readback
                    , NULL AS verif_date
                    , NULL AS verif_time
                    , get_name(verif_by) AS verif_by -- readback
                    , tgl_kunjungan as diagnosa_date
                    , TO_CHAR(tgl_kunjungan, 'DD Month YYYY') as diag_date
                    , TO_CHAR(tgl_kunjungan, 'HH24:MI:SS') as diag_time
                    , kdid as id, get_name(pid) as doctor
                    , 'Dokter' as source
                    , NULL::integer as gambar -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]: eksplisit cast supaya UNION dgn tabel sbar tidak ambigu
                    , verif_by as verif_id -- readback
                    , rev
                    , TO_CHAR(modify_time, 'DD Month YYYY') as diag_date_ori
                    , TO_CHAR(modify_time, 'HH24:MI:SS') as diag_time_ori
                    , (CASE WHEN modify_id <> 0 THEN get_name(modify_id) ELSE '' END) as modified_by
                    , regpid AS regpid_from -- hapus_soap_dokter
                    , NULL::integer as verifikator_id -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , NULL::varchar as verifikator_name -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , false as tbak_baca_ulang -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , false as tbak_konfirmasi -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
              FROM kunjungan_dokter
              WHERE 1 = 1 AND status IS NULL $condition
              UNION ALL
              SELECT create_id as doctor_id, subjective, objective, assesment, planning, intruksi, is_verif
                    , TO_CHAR(verif_time, 'DD Month YYYY') as verif_date
                    , TO_CHAR(verif_time, 'HH24:MI') as verif_time
                    , get_name(verif_by) as verif_by
                    , create_time as diagnosa_date
                    , TO_CHAR(create_time, 'DD Month YYYY') as diag_date
                    , TO_CHAR(create_time, 'HH24:MI:SS') as diag_time
                    , catperid as id, get_name(create_id::integer) as doctor
                    , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis'
                       WHEN is_fisioterapi = 't' THEN 'Fisioterapi'
                       WHEN is_gizi = 't' THEN 'Gizi'
                       WHEN is_speech = 't' THEN 'Speech Therapist' -- task_soap_perawat
                       WHEN is_occupation = 't' THEN 'Occupation Therapist' -- task_soap_perawat
                       ELSE 'Perawat' END) as source
                    , NULL::integer as gambar -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , verif_by as verif_id -- readback
                    , rev
                    , TO_CHAR(modify_time, 'DD Month YYYY') as diag_date_ori
                    , TO_CHAR(modify_time, 'HH24:MI:SS') as diag_time_ori
                    , (CASE WHEN modify_id <> 0 THEN get_name(modify_id) ELSE '' END) as modified_by
                    , regpid AS regpid_from -- hapus_soap_dokter
                    , NULL::integer as verifikator_id -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , NULL::varchar as verifikator_name -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , false as tbak_baca_ulang -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , false as tbak_konfirmasi -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
              FROM ops_catper
              WHERE 1 = 1 $condition";
      }
      else
      {
        $q = "SELECT doctor_id, subjective, objective, assesment, planning, intruksi, is_verif -- readback
                  , TO_CHAR(verif_time, 'DD Month YYYY') as verif_date
                  , TO_CHAR(verif_time, 'HH24:MI') as verif_time
                  , get_name(verif_by) as verif_by
                  , diag_date as diagnosa_date
                  , TO_CHAR(diag_date, 'DD Month YYYY') as diag_date
                  , TO_CHAR(diag_date, 'HH24:MI:SS') as diag_time
                  , odid as id, get_name(doctor_id) as doctor
                  , 'Dokter' as source
                  , odid as gambar
                  , verif_by as verif_id -- readback
                  , rev
                  , TO_CHAR(modify_time, 'DD Month YYYY') as diag_date_ori
                  , TO_CHAR(modify_time, 'HH24:MI:SS') as diag_time_ori
                  , (CASE WHEN modify_id <> 0 THEN get_name(modify_id) ELSE '' END) as modified_by
                  , regpid AS regpid_from -- hapus_soap_dokter
                  , NULL::integer as verifikator_id -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , NULL::varchar as verifikator_name -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                  , false as tbak_baca_ulang -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                  , false as tbak_konfirmasi -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
              FROM ops_diagnosa
              WHERE 1 = 1 $condition
              AND is_perawat is false

              UNION ALL
              SELECT create_id as doctor_id, subjective, objective, assesment, planning, intruksi, is_verif
                    , TO_CHAR(verif_time, 'DD Month YYYY') as verif_date
                    , TO_CHAR(verif_time, 'HH24:MI') as verif_time
                    , get_name(verif_by) as verif_by
                    , diag_date as diagnosa_date
                    , TO_CHAR(diag_date, 'DD Month YYYY') as diag_date
                    , TO_CHAR(diag_date, 'HH24:MI:SS') as diag_time
                    , odpid as id, get_name(create_id) as doctor

                    -- myTask : soap perawat dept
                    , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis' 
                       WHEN is_fisio = 't' THEN 'Fisioterapi' 
                       WHEN is_gizi = 't' THEN 'Gizi' 
                       WHEN is_speech = 't' THEN 'Speech Therapist'
                       WHEN is_occupation = 't' THEN 'Occupation Therapist'
                       ELSE 'Perawat' END) as source

                    , NULL::integer as gambar -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , verif_by as verif_id -- readback
                    , rev
                    , TO_CHAR(modify_time, 'DD Month YYYY') as diag_date_ori
                    , TO_CHAR(modify_time, 'HH24:MI:SS') as diag_time_ori
                    , (CASE WHEN modify_id <> 0 THEN get_name(modify_id) ELSE '' END) as modified_by
                    , regpid AS regpid_from -- hapus_soap_dokter
                    , NULL::integer as verifikator_id -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , NULL::varchar as verifikator_name -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , false as tbak_baca_ulang -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , false as tbak_konfirmasi -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
              FROM ops_diagnosa_perawat
              WHERE 1 = 1 $condition";
      }

      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
      // sertakan SBAR ke dalam feed Catatan Terintegrasi yang sama dengan SOAP (tidak mengubah query SOAP di atas)
      $q .= " UNION ALL
              SELECT create_id as doctor_id, situation as subjective, background as objective, assesment, recommendation as planning
                    , NULL as intruksi, false as is_verif
                    , NULL as verif_date
                    , NULL as verif_time
                    , NULL as verif_by
                    , create_time as diagnosa_date
                    , TO_CHAR(create_time, 'DD Month YYYY') as diag_date
                    , TO_CHAR(create_time, 'HH24:MI:SS') as diag_time
                    , sbarid as id, get_name(create_id) as doctor
                    , 'SBAR' as source
                    , NULL::integer as gambar
                    , NULL::integer as verif_id
                    , 0 as rev
                    , TO_CHAR(modify_time, 'DD Month YYYY') as diag_date_ori
                    , TO_CHAR(modify_time, 'HH24:MI:SS') as diag_time_ori
                    , (CASE WHEN modify_id IS NOT NULL THEN get_name(modify_id) ELSE '' END) as modified_by
                    , regpid AS regpid_from
                    , verifikator_id
                    , get_name(verifikator_id) as verifikator_name
                    , tbak_baca_ulang
                    , tbak_konfirmasi
              FROM sbar
              WHERE 1 = 1 $condition";
      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END

      // KONSOLIDASI
      $pid_primary = $base->dbGetOne("SELECT coalesce(primary_pid,0) as primary_pid FROM person WHERE pid = ".$pid);
      $initialSite = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'inisial_site'");
      $use_konsol = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsol'");
      // KONSOLIDASI

      $cekConfigPmk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'limitasi_revisi_soap'");
      $cekAuthUserRev = $base->dbGetOne("SELECT autid FROM auth WHERE pid = $user AND autgid = 30");

      if($use_konsol == 'f'){ 
        // get data default teramedik
        $q = "SELECT * FROM ($q) x ORDER BY x.diagnosa_date DESC";
        $r = $base->dbQuery($q);

        // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
        // ambil semua log verifikasi/revisi SBAR sekaligus (bukan query di dalam loop)
        $sbar_logs_by_id = array();
        $rs_sbar_log = $base->dbQuery("SELECT l.sbarid, l.tipe, l.catatan, get_name(l.create_id) as petugas
                                          , to_char(l.create_time,'DD FMMonth YYYY HH24:MI:SS') as tgl
                                        FROM sbar_log l
                                        INNER JOIN sbar s ON s.sbarid = l.sbarid
                                        WHERE s.regpid = $regpid
                                        ORDER BY l.create_time ASC");
        while ( !$rs_sbar_log->EOF )
        {
          $sbar_logs_by_id[$rs_sbar_log->fields['sbarid']][] = array(
            'tipe'         => $rs_sbar_log->fields['tipe'],
            'tipeLabel'    => $rs_sbar_log->fields['tipe'] == 'verifikasi' ? 'Verifikasi' : 'Revisi',
            'isVerifikasi' => $rs_sbar_log->fields['tipe'] == 'verifikasi',
            'catatan'      => $rs_sbar_log->fields['catatan'],
            'petugas'      => $rs_sbar_log->fields['petugas'],
            'tgl'          => $rs_sbar_log->fields['tgl'],
          );
          $rs_sbar_log->moveNext();
        }
        // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END

        $inc = 1;
        $data = array();

        while( !$r->EOF )
        {

          $sub = $obj = $ass = $pla = $int = array();
          $is_sbar = $r->fields['source'] == 'SBAR'; // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
          // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]: SBAR dianggap selesai jika sudah Verifikasi ATAU Revisi (bisa pilih salah satu, bukan revisi = otomatis verifikasi)
          $sbar_log_row    = isset($sbar_logs_by_id[$r->fields['id']]) ? $sbar_logs_by_id[$r->fields['id']] : array();
          $sbar_ada_revisi     = false;
          $sbar_tgl_verifikasi = '';
          foreach ( $sbar_log_row as $sbar_log_item )
          {
            if ( $sbar_log_item['tipe'] == 'revisi' )
              $sbar_ada_revisi = true;
            $sbar_tgl_verifikasi = $sbar_log_item['tgl']; // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]: log terakhir (urut ASC) = tanggal jam Verifikasi/Revisi terbaru
          }

          ### PARSING SUBJECTIVE
          # GET CONTENT BETWEEN CERTAIN TAGS

          # myTask : soap perawat dept
          if ( $r->fields['source'] != 'Dokter' )
          {
            $r->fields['subjective'] = htmlentities($r->fields['subjective']);
            $r->fields['objective'] = htmlentities($r->fields['objective']);
            $r->fields['assesment'] = htmlentities($r->fields['assesment']);
            $r->fields['planning'] = htmlentities($r->fields['planning']);
            $r->fields['intruksi'] = htmlentities($r->fields['intruksi']);
          }
  
          $cchpi  = getContents($r->fields['subjective'],'[CCHPI]','[/CCHPI]');
          // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
          $cchpi_ss = getContents($r->fields['subjective'],'[CCHPI_SS]','[/CCHPI_SS]');
          // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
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

          // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
          if ( isset($cchpi_ss[0]) && trim($cchpi_ss[0]) != '' )
          {
            $exist = true;
            $sub['cc_hpi_ss'] = array('data_cc_hpi_ss' => trim($cchpi_ss[0]));
          }
          // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
  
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
  
          if ( !$exist ){
            $sub['data_subjective'] = trim($r->fields['subjective']);
           }
  
           if($is_sbar){ // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
              $sub['sub_text'] = 'SITUATION';
          }else if($r->fields['source'] == 'Gizi'){
              $sub['sub_text'] = 'ASSESMENT';
          }else{
              $sub['sub_text'] = 'SUBJECTIVE';
          }
          ### END SUBJECTIVE
  
          ### PARSING OBJECTIVE
          # GET CONTENT BETWEEN CERTAIN TAGS
          $vital  = getContents($r->fields['objective'],'[VITAL]','[/VITAL]');
          $pexam  = getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]');
          $sexam  = getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]');
          $obser  = getContents($r->fields['objective'],'[OBSER]','[/OBSER]');
          $o_other= getContents($r->fields['objective'],'[OTHER]','[/OTHER]');
          $refraksi = getContents($r->fields['objective'],'[REFRAKSI]','[/REFRAKSI]');
          $o_lainnya= getContents($r->fields['objective'],'[O_LAINNYA]','[/O_LAINNYA]');
          $imgs   = $r->fields['gambar'];
  
  
  
          $exist  = false;
          
          # ADD TO ARRAY IF DATA EXIST
  
          /* [TID: 56618]> JPR: NEW ASSESMENT */
          if ( isset($o_lainnya[0]) )
          {
            $exist = true;
            $obj['O_LAINNYA'] = array('o_lainnya' => trim($o_lainnya[0]));
          }
          /* [TID: 56618]< JPR: NEW ASSESMENT */
    
          if ( isset($vital[0]) )
          {
            $exist = true;
            $obj['vital'] = array('data_vital' => trim($vital[0]));
          }
  
          if ( isset($pexam[0]) )
          {
            $exist = true;
            /*if($imgs)
            {
              $data_img = $base->dbGetOne("SELECT image FROM ops_diagnosa WHERE odid = " . $imgs);
              if ( $data_img != 'null' || strlen($data_img) > 4 )
                $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"Lihat Gambar","odids"=>$r->fields['gambar']);
              else
                $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"","odids"=>0);
  
            }
            else
            {*/
               $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"","odids"=>0);
            #}
          }
  
          if ( $imgs )
          {
            $data_img = $base->dbGetOne("SELECT image FROM ops_diagnosa WHERE odid = " . $imgs);
            if ( $data_img != 'null' || strlen($data_img) > 4 )
            {
              $obj['data_gambar'] = array('img' => 'Lihat Gambar', 'odids' => $r->fields['gambar']);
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
  
          if ( isset($refraksi[0]) )
          {
            $exist = true;
            $obj['refraksi'] = array('data_refraksi' => trim($refraksi[0]));
          }
  
          if ( !$exist ){
             $obj['data_objective'] = trim($r->fields['objective']);
          }
  
           if($is_sbar){ // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                $obj['obj_text'] = 'BACKGROUND';
            }else if($r->fields['source'] == 'Gizi'){
                $obj['obj_text'] = 'DIAGNOSIS';
            }else{
                $obj['obj_text'] = 'OBJECTIVE';
            }
          ### END OBJECTIVE
  
          ### PARSING ASSESMENT
          # GET CONTENT BETWEEN CERTAIN TAGS
          $diagnosis  = getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
          $problem    = getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]');
          $pnote      = getContents($r->fields['assesment'],'[PNOTE]','[/PNOTE]');
          $a_other    = getContents($r->fields['assesment'],'[OTHER]','[/OTHER]');
          $diagnosis_freetext  = getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]'); //[TID: 56518]
          $a_lainnya = getContents($r->fields['assesment'],'[A_LAINNYA]','[/A_LAINNYA]');
          $exist  = false;
          
          # ADD TO ARRAY IF DATA EXIST
          /* [TID: 56518]> JPR: NEW DIAGNOSIS FREE TEXT */
          if ( isset($diagnosis_freetext[0]) )
          {
            $exist = true;
            $ass['diagnosis_freetext'] = array('diagnosis_freetext' => trim($diagnosis_freetext[0]));
          }
          /* [TID: 56518]< JPR: NEW DIAGNOSIS FREE TEXT */
  
          /* [TID: 56618]> JPR: NEW ASSESMENT */
          if ( isset($a_lainnya[0]) )
          {
            $exist = true;
            $ass['A_LAINNYA'] = array('a_lainnya' => trim($a_lainnya[0]));
          }
          /* [TID: 56618]< JPR: NEW ASSESMENT */
    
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
  
          if ( !$exist ){
            $ass['data_assesment'] = trim($r->fields['assesment']);
          }
  
          if($r->fields['source'] == 'Gizi'){
              $ass['ass_text'] = 'INTERVENSI';
          }else{
              $ass['ass_text'] = 'ASSESMENT';
          }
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
  
          if ( !$exist ){
            $pla['data_planning'] = trim($r->fields['planning']);
          }

          if($is_sbar){ // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
              $pla['pla_text'] = 'RECOMMENDATION';
          }else if($r->fields['source'] == 'Gizi'){
              $pla['pla_text'] = 'EVALUASI';
          }else{
              $pla['pla_text'] = 'INSTRUKSI';
          }
          ### END ASSESMENT
  
          if($is_sbar){ // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]: SBAR cuma 4 kolom, kolom ke-5 (Instruksi/Planning) tidak dipakai
              // sengaja tidak set int_text, biar $int tetap kosong -> section DataIntruksi tidak tampil
          }else if($r->fields['source'] == 'Gizi'){
              $int['int_text'] = 'MONITORING';
          }else{
              $int['int_text'] = 'PLANNING (TARGET TERUKUR)';
          }


          $i_target    = getContents($r->fields['intruksi'],'[TARGET]','[/TARGET]');
          $exist      = false;
          //myprint_r($r->fields['intruksi']);
          # ADD TO ARRAY IF DATA EXIST
          if ( isset($i_target[0]) )
          {
            $exist = true;
            $int['target'] = array('data_target' => trim($i_target[0]));
          }
  
          if ( !$exist ){
            $int['data_intruksi'] = trim($r->fields['intruksi']);
          }


        


  
          $exist = false;

          $block_verif = '';

  
          /* s: limitasi revisi SOAP, max 2 x 24 jam sesuai peraturan PMK. 24 2022 */
          $is_granted   = ($r->fields['doctor_id'] == $_SESSION['userdata']->pid || $_SESSION['userdata']->is_admin == 't') ? TRUE : FALSE;
          $none_revisi = '';
          $diagDate     = date('Y-m-d H:i:s', strtotime($r->fields['diagnosa_date']));
          if($is_bill == 't'){
            $maxDate      = date('Y-m-d H:i:s', strtotime('+ 1 hours', strtotime($diagDate)));
            $maxx = '1';
          }else{
            $maxDate      = date('Y-m-d H:i:s', strtotime('+ 2 hours', strtotime($diagDate)));
            $maxx = '2';
          }
          $authUserRev  = false;
          $isExp        = false;
          if ( $cekConfigPmk == 't' )
          {
            if ( date('Y-m-d H:i:s') > $maxDate ) {
              $is_granted = FALSE;
              $isExp = true;
  
              if ( $cekAuthUserRev ) $authUserRev = true;
  
              $authUserRev = false;
            }
          }
          /* e: limitasi revisi SOAP, max 2 x 24 jam sesuai peraturan PMK. 24 2022 */
  
          // if ($data_intruksi != '')
          // {
            
              
  
  
            if ( $r->fields['is_verif'] == 't' )
            {
              $ctn_verif = array('ctn_verif_true' => true);
            }
            else
            {
              # readback , muncul tombol verif hanaya untuk dokter dpjp saja
              if ( $user == $r->fields['verif_id'] || $is_admin)
                $ctn_verif = array('ctn_verif_false' => true);
              else
                $ctn_verif = array('ctn_verif_false' => false);
            }
  
            if($r->fields['revision_by'] != NULL) {
              $revision = array(
                'rev_date'=> $r->fields['rev_date'],
                'rev_time'=> $r->fields['rev_time'],
                'rev_by' => $r->fields['revision_by']
              );
            } else {
              $revision = FALSE;
            }
  
            //	echo $r->fields['source'];
  
            /*	  if($r->fields['source'] == 'Gizi'){
                  $sub_text = 'ASSESMEN';
                $obj_text = 'DIAGNOSIS';
                $ass_text = 'INTERVENSI';
                $plan_text = 'MONITORING DAN EVALUASI';
                }else{
                $sub_text = 'SUBJECTIVE';
                $obj_text = 'OBJECTIVE';
                      $ass_text = 'ASSESMENT';
                $plan_text = 'PLANNING';	
                }
            */
            ## ADD TO DATA
//					echo $r->fields['diag_date'];

            $data['DataSOAP'][] = array_merge(
                                    array(
                                      'id'          => $r->fields['id'],
                                      'regpid_from' => $r->fields['regpid_from'], // hapus_soap_dokter
                                      'inc'         => $inc++,
                                      'source'      => $r->fields['source'],
                                      'diag_date'   => $r->fields['diag_date'],
                                      'diag_time'   => $r->fields['diag_time'],
                                      'doctor'      => $r->fields['doctor'],
                                      'doctor_id'		=> $r->fields['doctor_id'],
                                      'is_verif'    => $r->fields['is_verif'],
                                      'verif_date'  => $r->fields['verif_date'],
                                      'verif_time'  => $r->fields['verif_time'],
                                      'verif_by'    => $r->fields['verif_by'],
                                      'is_inp'      => $is_inp,
                                      'disp_hapus'  => $is_admin && strtolower($r->fields['source']) == 'perawat' ? true : false,
                                      'disp_hapus_dok' => $user == 1 && strtolower($r->fields['source']) == 'dokter' ? true : false,
                                      'Data_Rev'    => $revision,
                                      'is_granted'  => $is_granted,
                                      'authUserRev' => $authUserRev,
                                      'isExp'       => $isExp,
                                      'maxx'			  => $maxx,
                                      'showLogRev'  => $r->fields['rev'] > 0 ? TRUE : FALSE,
                                      'rev'         => $r->fields['rev'],
                                      'diag_date_ori'         => $r->fields['diag_date_ori'],
                                      'diag_time_ori'         => $r->fields['diag_time_ori'],
                                      'modified_by'         => $r->fields['modified_by'],
                                      //'sub_text'	  => $sub_text,
                                      //'obj_text'	  => $obj_text,
                                      //'ass_text'	  => $ass_text,
                                      //'plan_text'	  => $plan_text,
                                      #'nomor_class' => '2'
                                      'nomor_class' => '12',
                                      'konsol' => false,
                                      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
                                      // atribut checkbox dihitung penuh di PHP (string siap pakai) supaya template tidak perlu section sama sekali
                                      'is_sbar'          => $is_sbar,
                                      'tbak_baca_ulang_attr'  => $r->fields['tbak_baca_ulang'] == 't' ? 'checked disabled' : '',
                                      'tbak_konfirmasi_attr'  => ($r->fields['tbak_konfirmasi'] == 't' || $sbar_ada_revisi) ? 'checked disabled' : ( !($is_sbar && ($r->fields['verifikator_id'] == $user || $user == 1)) ? 'disabled' : '' ),
                                      'disp_hapus_sbar'  => $is_sbar && $user == 1,
                                      'sbar_log'         => $sbar_log_row,
                                      'sbar_verifikator_name' => $r->fields['verifikator_name'],
                                      'sbar_tgl_verifikasi'   => $sbar_tgl_verifikasi,
                                      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END
                                    ),

                                    array('BlockVerifPerawat'  => $ctn_verif),
                                    array('DataSubjective'     => $sub),
                                    array('DataObjective'      => $obj),
                                    array('DataAssesment'      => $ass),
                                    array('DataPlanning'       => $pla),
                                    array('DataIntruksi'       => $int)
                                  );
          $r->moveNext();
        }
      }else{
        $data['DataSOAP'] = array(); //get datanya dari API REQUEST BY KLIK TAB CPPT
      }


      $tpl = $base->_get_tpl('modules/patient/patient_notes/patient_notes_new.html');

      $_JWT = create_token();

      // FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] START : tambah bpjs_dept_code (dept registrasi) & poli_tujuan (dept SEP) untuk konfirmasi rencana kontrol
      $data_regis = $base->dbQuery("SELECT is_inpatient, current_dept_nr, ifirm_id, b.dept_code, c.sep, b.bpjs_dept_code, c.poli_tujuan 
	      			FROM regpatient a 
				JOIN department b ON a.current_dept_nr = b.did 
				LEFT JOIN verifikasi_bpjs c ON a.regpid = c.regpid
				WHERE a.regpid = $regpid");
      // FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] END
      
      $ifirm = $data_regis->fields['ifirm_id'];

      if($ifirm!='')
      {
        $penjamin = 1;
      }
      else
      {
        $penjamin = 0;
      }
 
      $dept = $data_regis->fields['current_dept_nr'];
      $inpatient = $data_regis->fields['is_inpatient'];
      $dept_code = $data_regis->fields['dept_code'];
      $disp_status_refraksi = $dept_code == 'mata' ? '' : 'none';

      # combo box dokter untuk SOAP rawat inap
      $sqd = "SELECT a.name_real,a.pid FROM person a,emp b WHERE a.pid=b.pid AND a.is_dead='f' AND a.is_doctor='t' ORDER BY a.name_real   ";
      $rd = $base->dbquery($sqd);

      $dispdokter = 'hidden';
      $doc_id = '';

      if ( $is_admin ) $dispdokter = '';
      if ( $this->S['userdata']->is_doctor == 't' ) $doc_id = $this->S['userdata']->pid;

      $cbdok = $rd->getMenu2('soap_doc_id', $doc_id, true, false, 0, 'id="soap_doc_id" class="input-sm '.$dispdokter.'"');

      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
      $rd->movefirst();
      $cb_verifikator_sbar = $rd->getMenu2('verifikator_id', $doc_dpjp, true, false, 0, 'id="verifikator_id" class="input-sm"');

      // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: tambah opsi "Pesan Tertulis"
      $rs_cara_instruksi_sbar = $base->dbQuery("SELECT 'Lisan' AS nama, 'Lisan' AS id UNION ALL SELECT 'Telepon', 'Telepon' UNION ALL SELECT 'Pesan Tertulis', 'Pesan Tertulis'");
      $cb_cara_instruksi_sbar = $rs_cara_instruksi_sbar->getMenu2('cara_pemberian_instruksi', 'Telepon', false, false, 0, 'id="cara_pemberian_instruksi" class="textbox"');
      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END

      if ( $konsul_id > 0 )
      {
	$data_konsul = $base->dbQuery("SELECT b.name_real, konsul_note FROM konsul_dokter a JOIN person b ON a.doctor_reg = b.pid WHERE kdid = $konsul_id");
        $dokter_ref = $data_konsul->fields['name_real'];
        $konsul_notes = $data_konsul->fields['konsul_note'];
      }

      $doc_dept = 0;

      if ( $is_dokter == 1 )
      {
        $doc_dept = $base->dbGetOne("SELECT COUNT(a.ddid) 
                                     FROM doctor_dept a 
                                      JOIN emp b ON a.empid = b.empid 
                                      JOIN person c ON b.pid = c.pid 
                                     WHERE c.pid = " . $this->S['userdata']->pid);
      }

      //NEW NEXT PATIENT
      // FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] START : satu query ops_diagnosa untuk cek SOAP dokter ini sekaligus SOAP pertama di registrasi
      $rs_soap_reg = $base->dbQuery("SELECT MAX(odid) AS odid_reg,
                                            MAX(CASE WHEN doctor_id = ".$this->S['userdata']->pid." THEN odid END) AS odid_dokter
                                     FROM ops_diagnosa
                                     WHERE regpid = ".$regpid);

      $cek_soap     = $rs_soap_reg->fields['odid_dokter'];
      $soap_pertama = $rs_soap_reg->fields['odid_reg'];
      // FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] END
      //NEW NEXT PATIENT

      //CEK PAKET ASKEP ATAU TIDAK
      $cek_askep = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 901");
      if ($cek_askep != 't') {
        $hide_askep = 'none;';
        $act_askep = '';
        $act_soap = 'active';
        $def_soap = 't';
      }else{
        $hide_askep = '';
        $act_askep = 'active';
        $act_soap = '';
        $def_soap = '';
      }

      // cek mandatory : rhx
      $cek_mand = $base->dbQuery("SELECT * FROM list_konten_soap ORDER BY lksid");
      while (!$cek_mand->EOF) {
        $mand[strtolower($cek_mand->fields['grup'])][strtolower($cek_mand->fields['param_name'])][str_replace(' ','',strtolower($cek_mand->fields['param_name']))] = $cek_mand->fields['mandatory'];
        $cek_mand->moveNext();
      }
      foreach ($mand as $k => $param) {
        foreach ($param as $k2 => $xparam) {
          foreach ($xparam as $key => $value) {
            if ($value == 't') {
              $val_param .= ucwords($k2).";";
              $det_param .= ucwords($k2).", ";
            }
            $tpl->assign(array(
              'mand'.$k.''.$key => $value == 't' ? 'border-left: 5px solid #d54848 ;' : 'border-left: 5px solid #FFE6E6;',
            ));
          }
        }
      }
      $val_param = explode(';', substr($val_param,0,-1));
      $lks = $base->dbQuery("SELECT  * FROM list_konten_soap WHERE mandatory = 't' ORDER BY lksid");
      while (!$lks->EOF) {
        foreach ($val_param as $key => $value) {
          if (strtolower($value) == strtolower($lks->fields['param_name'])) {
            $input_validasi .= '<input type="hidden" class="mand" name="mand'.$key.'" id="mand'.$key.'" data-id="'.$lks->fields['param_name'].'" value="'.$lks->fields['param_def'].'">';
          }
        }
        $lks->moveNext();
      }
      // cek mandatory : rhx

			//hardcode AMID 34 = FORMBUILDER
      $arr_perm = $this->S['userdata']->permission[34];
      $def_provider = '';
      if (count($arr_perm) == 1) {
          foreach ($arr_perm as $key => $val) {
              $def_provider = $base->dbGetOne("SELECT description FROM appsubmodule where asmid = ".$val);
          }
      }else{
          $def_provider = '';
      }

			$sqlMed = "SELECT a.name_real,a.pid FROM person a , emp b WHERE a.pid = b.pid AND (a.is_doctor = 't' OR a.is_nurse = 't') ORDER BY name_real";
			$rMed = $base->dbQuery($sqlMed);
      $cbMedis = $rMed->getMenu2('petugas_medis', '', true, false, 0, 'class="select" id="petugas_medis" type="select" style="width:100%;"'); // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI]

      $is_use_esign_configs = (!empty($this->S['userdata']->esign_configs)) ? 't' : 'f';

      // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] START
      $rs_cfg_batal_final = $base->dbQuery("SELECT confname, data FROM configs_rs WHERE confname IN ('enable_batal_final_document', 'pid_batal_final_document')");
      $enable_batal_final_document = 'f';
      $pid_batal_final_document = '';
      while (!$rs_cfg_batal_final->EOF)
      {
        if ($rs_cfg_batal_final->fields['confname'] == 'enable_batal_final_document') $enable_batal_final_document = $rs_cfg_batal_final->fields['data'];
        if ($rs_cfg_batal_final->fields['confname'] == 'pid_batal_final_document') $pid_batal_final_document = $rs_cfg_batal_final->fields['data'];
        $rs_cfg_batal_final->moveNext();
      }
      $pid_batal_final_document_array = array_map('intval', array_map('trim', explode(',', $pid_batal_final_document)));
      $can_batal_final_document = ($enable_batal_final_document == 't' && in_array($this->S['userdata']->pid, $pid_batal_final_document_array)) ? 't' : 'f';
      // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] END
      // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
      // option Prognosis Term (SNOMED-CT), pola sama dengan opt_prognosis_term di patient_medical_document
      $rs_impresi = $base->dbQuery("SELECT code_hl7, display_en FROM mst_prognosis_term ORDER BY mptid");

      $opt_prognosis_term = '';
      while ( $rs_impresi && !$rs_impresi->EOF )
      {
        $opt_prognosis_term .= '<option value="'.$rs_impresi->fields['code_hl7'].'">'.$rs_impresi->fields['code_hl7'].' - '.$rs_impresi->fields['display_en'].'</option>';
        $rs_impresi->moveNext();
      }
      // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END

      $tpl->assign(array(
        // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
        'opt_prognosis_term' => $opt_prognosis_term,
        // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
				'CBMEDIS' => $cbMedis,
				'def_provider' => $def_provider,
        'det_param' => substr($det_param,0,-2), // cek mandatory : rhx
        'input_validasi' => $input_validasi, // cek mandatory : rhx
        'hide_askep' => $hide_askep,
        'act_soap' => $act_soap,
        'act_askep' => $act_askep,
        'DEF_SOAP' => $def_soap,
        'disp_next'       => $cek_soap == '' ? 'none' : '', //NEW NEXT PATIENT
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
        //'ranap_konten'    => $is_inp == 't' ? '' : 'hidden',
        'perawat_konten'  => $is_perawat || $is_admin ? '' : '',
        'dokter_konten'   => $is_dokter || $is_admin ? '' : 'hidden',
        'CBDOK'           => $cbdok,
        'CBVERIFIKATORSBAR'   => $cb_verifikator_sbar,   // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
        'CBCARAINSTRUKSISBAR' => $cb_cara_instruksi_sbar, // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
        'randomId'        => uniqid('',true),
        'KDID'            => $konsul_id,
        'dokter_ref'      => $dokter_ref,
        'konsul_notes'    => $konsul_notes,
        'block_konsul'    => $konsul_id > 0 ? '' : 'hidden',
        'doc_dept'        => $doc_dept,
        'class_hidden_rajal'        => $inpatient == 't' ? 'hidden' : '',
        'class_hidden_ranap'        => $inpatient == 't' ? '' : 'hidden',
        'DATE_NOW'        => date('d-m-Y'),
        'TIME_NOW'        => date('H:i'),
				'PATH_ASSETS'               => '',
				'disp_status_refraksi'  => $disp_status_refraksi,
        'IS_USE_ESIGN_CONFIGS' => $is_use_esign_configs,
        'use_konsol' => $use_konsol,
        'disp_all_soap' => $use_konsol == 't' ? 'hidden' : '',
      ));

      # readback
      $checked_need_verif = 0;
      if ( $doc_dpjp != $user ) {
        $checked_need_verif = 1;
      }

      $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs' ");
      $sep = $data_regis->fields['sep'];

      if($ifirm == $ifirm_bpjs){
        $disp_bpjs = '';
      }else{
        $disp_bpjs = 'none';
      }

      if($ifirm != $ifirm_bpjs){
        $disp_rk = '';
      }else{
        $disp_rk = 'none';
      }

      // FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] START
      /* konfirmasi buat rencana kontrol saat simpan SOAP:
         hanya pasien BPJS rawat jalan, dept SEP = dept registrasi,
         dan baru muncul sekali yaitu pada simpan SOAP pertama di registrasi ini */
      $poli_sep   = trim($data_regis->fields['poli_tujuan']);
      $poli_regis = trim($data_regis->fields['bpjs_dept_code']);
      $rk_confirm = 'f';
      if ( $disp_bpjs == '' && $inpatient != 't' && trim($sep) != '' && $poli_sep != '' && $poli_sep == $poli_regis && $soap_pertama == '' )
      {
        $rk_confirm = 't';
      }
      // FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] END

      //B: icare_jkn
      if($this->S['userdata']->pid == 1) // Info dari tim adhoc, katanya untuk admin pid 1 tetep boleh
        $kode_dokter = $base->dbGetOne("SELECT a.kd_dpjp FROM emp a, regpatient b WHERE a.pid = b.doctor_id AND b.regpid = ".$regpid);
      else
        $kode_dokter = $base->dbGetOne("SELECT kd_dpjp FROM emp WHERE pid = ".$this->S['userdata']->pid);
      $is_inpatient = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
      $tpl->assign(array(
        'VDIS_ICARE'    => (trim($kode_dokter) != '' || !$is_inpatient) ? '' : 'none',
        'VKODE_DOKTER'  => trim($kode_dokter),
      	'VDIS_BPJS'     => $disp_bpjs,
        'VDIS_RK'       => $disp_rk,
        'SEP'           => $sep,
        // FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] START
        'VRK_CONFIRM'   => $rk_confirm,
        // FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] END
        'REGPID'        => $regpid,
      ));
      //E: icare_jkn

      # tombol SATUSEHAT RME hanya untuk DPJP registrasi ini, admin (pid 1) tetap boleh
      $user_pid   = $this->S['userdata']->pid;
      $show_ssrme = $user_pid == 1 || ( $doc_dpjp > 0 && $user_pid == $doc_dpjp );

      $tpl->assign(array(
        'DIS_SSRME_OPEN' => $show_ssrme ? '' : 'none',
        'ICON_SSRME'     => $base->kcfg['relpath'] . 'images/icon_satusehat.png',
      ));

			$sq_ages = "SELECT DATE_PART('year', AGE(a.date_birth)) as umur
              FROM person a
              WHERE a.pid = $pid";
      $r_ages = $base->dbgetone($sq_ages);

      $ages       = $r_ages;

      if ($this->get_var('show_soap') == 1) $tab = 'tabSOAP';


      $stp = $base->dbGetOne("SELECT is_inpatient FROM regpatient p WHERE p.regpid = $regpid AND p.pid = $pid");

      $rs_react = $base->dbQuery("SELECT reaction as val,reaction FROM mst_reaction_alergi");
      $cbreact =  $rs_react->getMenu2('reaction','-1',true,false,0, 'id="reaction" class="textbox" onchange="show_other(this)"');

      $rs_clinical = $base->dbQuery("SELECT display as val,code FROM mst_clinical_status_alergi");
      $cbclinical =  $rs_clinical->getMenu2('clinical','-1',true,false,0, 'id="clinical" class="textbox"');

      $rs_verif = $base->dbQuery("SELECT display as val,code FROM mst_verif_status_alergi");
      $cbverif =  $rs_verif->getMenu2('verif_stat','-1',true,false,0, 'id="verif_stat" class="textbox"');

      $check_alergi = $base->dbGetOne("SELECT count(palid) FROM patient_alergi WHERE pid = $pid AND data NOT LIKE '%Tidak Ada Alergi%'");
      $check_tidak_ada_alergi = $base->dbGetOne("SELECT count(palid) FROM patient_alergi WHERE pid = $pid AND data LIKE '%Tidak Ada Alergi%'");

      if($check_alergi > 0){
      	$ada_alergi = 't';
      } else {
      	$ada_alergi = 'f';
	if($check_tidak_ada_alergi > 0) $tidak_ada_alergi = 't';
	else $tidak_ada_alergi = 'f';
      }

      $tpl->assign(array(
        'cbreact' => $cbreact,
        'cbclinical' => $cbclinical,
        'cbverif' => $cbverif,
	'ADA_ALERGI' => $ada_alergi,
	'TIDAK_ADA_ALERGI' => $tidak_ada_alergi,
      ));


      # set javascript variable
      echo "<script>
              var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
              var _JWT = '".$_JWT."';
              var REGNUM = ".$regnum.";
              var REGPID = ".$regpid.";
              var KDID = ".$konsul_id.";
              var PID = ".$pid.";
              var IS_PERAWAT = ".$is_perawat.";
              var IS_DOKTER = ".$is_dokter.";
              var IS_ADMIN = ".$is_admin.";
              var SHOW_DEPT = ".$show_dept.";
              var TAB = '".$tab."';
              var SUBTAB = '".$subtab."';
              var INP = '".$inpatient."';
              var _ISBILL = '".$is_bill."';
              var SAVESUCCESS = '".$saveSuccess."';
              var DEPT = '".$dept."';
              var DOC_DEPT = '".$doc_dept."';
              var CHECKED_NEED_VERIF = ".$checked_need_verif.";
              var MPPID = ".$this->get_var('mppid', -1).";
							var _AGES = ".$ages.";
							var USE_KONSOL = '".$use_konsol."';
							var INITIAL_SITE = '".$initialSite."';
							var RM_PUSAT = '".$pid_primary."';
	     var stp_st = '".$stp."';
	     var TIDAK_ADA_ALERGI = '".$tidak_ada_alergi."';
	     var DOC_DPJP_ID = ".intval($doc_dpjp).";
	     var DOC_DPJP_NAME = '".addslashes($base->dbGetOne("SELECT name_real FROM person WHERE pid = ".intval($doc_dpjp)))."'; // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
	     var CAN_BATAL_FINAL = '".$can_batal_final_document."';
            </script>";

      $tpl->echoParsedPage();
    }

    function sub_apiRmeNasionalOpen($base)
    {
      $pid    = $this->get_var('pid', 0, 'int');
      $regpid = $this->get_var('regpid', 0, 'int');

      $reg_doctor_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = " . $regpid);
      $user_pid      = $this->S['userdata']->pid;

      if ( !$reg_doctor_id ) {
        die(json_encode(array('success'=>false, 'url'=>'', 'message'=>'Registrasi ini belum punya dokter penanggung jawab.')));
      }

      # akses hanya untuk DPJP registrasi ini, admin (pid 1) tetap boleh
      if ( $user_pid != 1 && $user_pid != $reg_doctor_id ) {
        die(json_encode(array('success'=>false, 'url'=>'', 'message'=>'Hanya DPJP registrasi ini yang dapat membuka SATUSEHAT RME.')));
      }

      $emergency = $this->get_var('emergency', 0, 'int') == 1 ? 1 : 0;

      loadClass('modules.satusehat');

      die(json_encode(SatuSehat::rme_nasional_request($base, 'api/rme-nasional/open', $pid, $reg_doctor_id, $regpid, array('emergency' => $emergency))));
    }

    function sub_apiGetLogRevisi($base)
    {
      $id           = $this->get_var('id');
      $is_inpatient = $this->get_var('is_inp');
      $source       = strtolower($this->get_var('source'));

      if($is_inpatient == "t") {

        if($source == "dokter") {
          $updateTable = "kunjungan_dokter";
          $pk = "kdid";

          $q = "SELECT a.subjective, a.objective, a.assesment, a.planning, intruksi, is_verif -- readback
                  , NULL AS verif_date
                  , NULL AS verif_time
                  , get_name(verif_by) AS verif_by -- readback
                  , a.revision_on AS diagnosa_date_ori
                  , TO_CHAR(a.revision_on, 'DD Month YYYY') as diag_date_ori
                  , TO_CHAR(a.revision_on, 'HH24:MI:SS') as diag_time_ori
                  , get_name(a.modify_id) as modified_by
                  , a.tgl_kunjungan AS diagnosa_date
                  , TO_CHAR(a.tgl_kunjungan, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.tgl_kunjungan, 'HH24:MI:SS') as diag_time
                  , a.kdid as id, get_name(a.pid) as doctor
                  , 'Dokter' as source
                  , 0 as gambar
                  , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                  , b.doctor_id AS doc_dpjp
                  , rev
            FROM kunjungan_dokter_revision_history a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 AND {$pk} = $id";

        } else {
          $updateTable = "ops_catper";
          $pk = "catperid";
          $is_perawat = TRUE;

          $q = "SELECT a.subjective, a.objective, a.assesment, a.planning, a.intruksi, a.is_verif
                  , TO_CHAR(a.verif_time, 'DD Month YYYY') as verif_date
                  , TO_CHAR(a.verif_time, 'HH24:MI') as verif_time
                  , get_name(a.verif_by) as verif_by
                  , a.revision_on AS diagnosa_date_ori
                  , TO_CHAR(a.revision_on, 'DD Month YYYY') as diag_date_ori
                  , TO_CHAR(a.revision_on, 'HH24:MI:SS') as diag_time_ori
                  , get_name(a.modify_id) as modified_by
                  , a.create_time AS diagnosa_date
                  , TO_CHAR(a.create_time, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.create_time, 'HH24:MI:SS') as diag_time
                  , a.catperid as id, get_name(a.create_id::integer) as doctor
                  , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis' 
                       WHEN is_fisioterapi = 't' THEN 'Fisioterapi' 
                       WHEN is_gizi = 't' THEN 'Gizi' 
                       WHEN is_speech = 't' THEN 'Speech Therapist' -- task_soap_perawat
                       WHEN is_occupation = 't' THEN 'Occupation Therapist' -- task_soap_perawat
                       ELSE 'Perawat' END) as source
                  , 0 as gambar
                  , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                  , b.doctor_id AS doc_dpjp
                  , rev
            FROM ops_catper_revision_history a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1  AND {$pk} = $id";
        }

      } else { //Rajal

        if($source == "dokter") {
          $updateTable = "ops_diagnosa";
          $pk = "odid";

          $q = "SELECT a.subjective, a.objective, a.assesment, a.planning, intruksi, is_verif -- readback
                , NULL AS verif_date
                , NULL AS verif_time
                , NULL AS verif_by
                , a.revision_on AS diagnosa_date_ori
                , TO_CHAR(a.revision_on, 'DD Month YYYY') as diag_date_ori
                , TO_CHAR(a.revision_on, 'HH24:MI:SS') as diag_time_ori
                , get_name(a.modify_id) as modified_by
                , a.diag_date AS diagnosa_date
                , TO_CHAR(a.diag_date, 'DD Month YYYY') as diag_date
                , TO_CHAR(a.diag_date, 'HH24:MI:SS') as diag_time
                , a.odid as id, get_name(a.doctor_id) as doctor
                , 'Dokter' as source
                , a.odid as gambar
                , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                , b.doctor_id AS doc_dpjp
                , rev
            FROM ops_diagnosa_revision_history a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 AND {$pk} = $id::text";

        } else {
          $updateTable = "ops_diagnosa_perawat";
          $pk = "odpid";
          $is_perawat = TRUE;

          $q = "SELECT a.subjective, a.objective, a.assesment, a.planning, a.intruksi, a.is_verif
                  , TO_CHAR(a.verif_time, 'DD Month YYYY') as verif_date
                  , TO_CHAR(a.verif_time, 'HH24:MI') as verif_time
                  , get_name(a.verif_by) as verif_by
                  , a.revision_on AS diagnosa_date_ori
                  , TO_CHAR(a.revision_on, 'DD Month YYYY') as diag_date_ori
                  , TO_CHAR(a.revision_on, 'HH24:MI:SS') as diag_time_ori
                  , get_name(a.modify_id) as modified_by
                  , a.diag_date AS diagnosa_date
                  , TO_CHAR(a.diag_date, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.diag_date, 'HH24:MI:SS') as diag_time
                  , a.odpid as id, get_name(a.create_id) as doctor

                  -- myTask : soap perawat dept
                  , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis' 
                     WHEN is_fisio = 't' THEN 'Fisioterapi' 
                     WHEN is_gizi = 't' THEN 'Gizi' 
                     WHEN is_speech = 't' THEN 'Speech Therapist'
                     WHEN is_occupation = 't' THEN 'Occupation Therapist'
                     ELSE 'Perawat' END) as source

                  , 0 as gambar
                  , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                  , b.doctor_id AS doc_dpjp
                  , rev
            FROM ops_diagnosa_perawat_revision_history a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 AND {$pk} = $id";
        }

      }

      $r = $base->dbQuery($q);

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

        if ( !$exist ){
          $sub['data_subjective'] = trim($r->fields['subjective']);
        }

        if($r->fields['source'] == 'Gizi'){
            $sub['sub_text'] = 'ASSESMENT';
        }else{
            $sub['sub_text'] = 'SUBJECTIVE';
        } 
        ### END SUBJECTIVE

        ### PARSING OBJECTIVE
        # GET CONTENT BETWEEN CERTAIN TAGS
        $vital  = getContents($r->fields['objective'],'[VITAL]','[/VITAL]');
        $pexam  = getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]');
        $sexam  = getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]');
        $obser  = getContents($r->fields['objective'],'[OBSER]','[/OBSER]');
        $o_other= getContents($r->fields['objective'],'[OTHER]','[/OTHER]');
				$refraksi= getContents($r->fields['objective'],'[REFRAKSI]','[/REFRAKSI]');
        $o_lainnya= getContents($r->fields['objective'],'[O_LAINNYA]','[/O_LAINNYA]');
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
          /*$exist = true;
          if($imgs)
          {

            $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"Lihat Gambar","odids"=>$r->fields['gambar']);
          }
          else
          {*/
             $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"","odids"=>0);
          #}
        }

        if ( $imgs )
        {
          $data_img = $base->dbGetOne("SELECT image FROM ops_diagnosa WHERE odid = " . $imgs);
          if ( $data_img != 'null' || strlen($data_img) > 4 )
          {
            $obj['data_gambar'] = array('img' => 'Lihat Gambar', 'odids' => $r->fields['gambar']);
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

				if ( isset($refraksi[0]) )
        {
          $exist = true;
          $obj['refraksi'] = array('data_refraksi' => trim($refraksi[0]));
        }
	
				if ( isset($o_lainnya[0]) )
        {
          $exist = true;
          $obj['O_LAINNYA'] = array('o_lainnya' => trim($o_lainnya[0]));
        }

        if ( !$exist ){
          $obj['data_objective'] = trim($r->fields['objective']);
        }

        if($r->fields['source'] == 'Gizi'){
            $obj['obj_text'] = 'DIAGNOSIS';
        }else{
            $obj['obj_text'] = 'OBJECTIVE';
        }          
        ### END OBJECTIVE

        ### PARSING ASSESMENT
        # GET CONTENT BETWEEN CERTAIN TAGS
        $diagnosis  = getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
        $problem    = getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]');
        $pnote      = getContents($r->fields['assesment'],'[PNOTE]','[/PNOTE]');
        $a_other    = getContents($r->fields['assesment'],'[OTHER]','[/OTHER]');
        $a_freetext    = getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]');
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

        if ( isset($a_freetext[0]) )
        {
          $exist = true;
          $ass['diagnosis_freetext'] = array('diagnosis_freetext' => trim($a_freetext[0]));
        }

        if ( !$exist ){
          $ass['data_assesment'] = trim($r->fields['assesment']);
        }

        if($r->fields['source'] == 'Gizi'){
            $ass['ass_text'] = 'INTERVENSI';
        }else{
            $ass['ass_text'] = 'ASSESMENT';
        }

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

        if ( !$exist ){
          $pla['data_planning'] = trim($r->fields['planning']);
        }

        if($r->fields['source'] == 'Gizi'){
            $pla['pla_text'] = 'MONITORING';
        }else{
            $pla['pla_text'] = 'INSTRUKSI';
        }
        ### END ASSESMENT

        $i_target    = getContents($r->fields['intruksi'],'[TARGET]','[/TARGET]');
        $exist      = false;
        //myprint_r($r->fields['intruksi']);
        # ADD TO ARRAY IF DATA EXIST
        if ( isset($i_target[0]) )
        {
          $exist = true;
          $int['target'] = array('data_target' => trim($i_target[0]));
        }

        if ( !$exist ){
          $int['data_intruksi'] = trim($r->fields['intruksi']);
        }

        

        $block_verif = '';

          if($r->fields['source'] == 'Gizi'){
            $int['int_text'] = 'EVALUASI';
          }else{
              $int['int_text'] = 'PLANNING (TARGET TERUKUR)';
          }

          if ( $r->fields['is_verif'] == 't' )
          {
            $ctn_verif = array('ctn_verif_true' => true);
          }
          else
          {
            # muncul tombol verif hanaya untuk dokter dpjp saja
            if ( $user == $r->fields['doc_dpjp'] || $is_admin)
              $ctn_verif = array('ctn_verif_false' => true);
            else
              $ctn_verif = array('ctn_verif_false' => false);

            // $ctn_verif = array('ctn_verif_false' => true);
          }

          ## ADD TO DATA
          $data['DataSOAP'][] = array_merge(
                                  array(
                                    'id'                => $r->fields['id'],
                                    'inc'               => $inc++,
                                    'source'            => $r->fields['source'],
                                    'tipe'              => $r->fields['tipe'],
                                    'diag_date'         => $r->fields['diag_date'],
                                    'diag_time'         => $r->fields['diag_time'],
                                    'diag_date_format'  => date_format(date_create("{$r->fields['diag_date']}"), "d-m-Y"),
                                    'doctor'            => $r->fields['doctor'],
                                    'is_verif'          => $r->fields['is_verif'],
                                    'verif_date'        => $r->fields['verif_date'],
                                    'verif_time'        => $r->fields['verif_time'],
                                    'verif_by'          => $r->fields['verif_by'],
                                    'nomor_class'       => '2',
                                    'rev'               => $r->fields['rev'],
                                    'showLogRev'        => $r->fields['rev'] > 0 ? true : false,
                                    'forLog'            => true,
                                    'diag_date_ori'     => $r->fields['diag_date_ori'],
                                    'diag_time_ori'     => $r->fields['diag_time_ori'],
                                    'modified_by'       => $r->fields['modified_by'],
                                  ),

                                  array('BlockVerifPerawat'  => $ctn_verif),
                                  array('DataSubjective'     => $sub),
                                  array('DataObjective'      => $obj),
                                  array('DataAssesment'      => $ass),
                                  array('DataPlanning'       => $pla),
                                  array('DataIntruksi'       => $int)
                                );
        //}
        // else
        // {
        //   ## ADD TO DATA
        //   $data['DataSOAP'][] = array_merge(
        //                           array(
        //                             'id'                => $r->fields['id'],
        //                             'inc'               => $inc++,
        //                             'source'            => $r->fields['source'],
        //                             'tipe'              => $r->fields['tipe'],
        //                             'diag_date'         => $r->fields['diag_date'],
        //                             'diag_time'         => $r->fields['diag_time'],
        //                             'diag_date_format'  => date_format(date_create("{$r->fields['diag_date']}"), "d-m-Y"),
        //                             'doctor'            => $r->fields['doctor'],
        //                             'nomor_class'       => '2',
        //                             'rev'               => $r->fields['rev'],
        //                             'showLogRev'        => $r->fields['rev'] > 0 ? true : false,
        //                             'forLog'            => true,
        //                             'diag_date_ori'     => $r->fields['diag_date_ori'],
        //                             'diag_time_ori'     => $r->fields['diag_time_ori'],
        //                             'modified_by'       => $r->fields['modified_by'],
        //                           ),

        //                           array('DataSubjective' => $sub),
        //                           array('DataObjective'  => $obj),
        //                           array('DataAssesment'  => $ass),
        //                           array('DataPlanning'   => $pla)
        //                         );
        // }

        $r->moveNext();
      }

      die(json_encode(array('success'=>true, 'data'=>json_encode($data))));

    }

    // add by man
    function save_askepRajal($type,$pid,$regpid,$alid,$subjective,$objective,$assesment,$kesadarannya,$intruksi,$obser,$other,$lk,$parseAssesment,$parsePnote,$alergi,$parseSubjectiveOther,$base){
      $keadaan_umum = $assesment[0];
      
      $pemeriksaan_fisik = $obser[0];

      $kesadaran = $planning;
      
      $labels = [
        'Height/Length',
        'Weight',
        'BMI',
        'BP Systolic',
        'BP Diastolic',
        'MAP',
        'HR',
        'RR',
        'Temp',
        'SpO2'
       ];

      // Pisahkan berdasarkan koma
      $pairs = explode(',', $objectiveString);
      
            $objectiveString = $objective[0];

      // Pisahkan berdasarkan koma
      $pairs = explode(',', $objectiveString);

      $temp = [];

      foreach ($pairs as $pair) {
            $pair = trim($pair); // hilangkan spasi depan belakang
            if ($pair === '') continue; // skip yang kosong

            // Pisahkan antara label dan value
            $parts = explode('=', $pair);
            if (count($parts) === 2) {
                $label = trim($parts[0]);
                $value = trim($parts[1]);
                $temp[$label] = $value;
            }
      }

      // --- Pastikan semua label diisi (kalau tidak ada isi kosong) ---
      foreach ($labels as $label) {
            if (!isset($temp[$label])) {
                $temp[$label] = '';
            }
      }	

      // --- Buat array label dan value terpisah ---
      $label_values = [];
      foreach ($labels as $label) {
            $label_values[] = [
                'label' => $label,
                'value' => $temp[$label],
            ];
      }      

      $bp = $temp['BP Systolic'] . '/' . $temp['BP Diastolic'] . 'mmHg';

      $suhu = $temp['Temp'];

      $pr = $temp['PR'];

      $rr = $temp['RR'];

      $sql = "SELECT (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS name_real, b.addr_str1,
                        (CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE b.sex END) AS sex, a.no_reg, a.reg_date,
                        AGE(DATE(a.reg_date), DATE(CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END)) AS age,
                        (CASE WHEN a.is_inpatient = 'f' THEN 'OP' ELSE 'IP' END) as code_inpatient, c.name_formal,d.room_prefix,
                        (COALESCE(d.class_name, '') || ' - ' || COALESCE(d.room_prefix, '')) AS class_name,d.bed_prefix,
                        e.name_real AS doctor, f.weight, f.height, f.bmi, b.blood_group, b.photo, format_rm(b.pid) AS norm,
                        b.pid, a.regpid, (CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END) AS date_of_birth,
                        a.referrer_dr, a.referrer_internal_dr, a.referrer_name, a.referrer_individu_perujuk, a.referrer_address,
                        a.kode_provider, a.nama_provider, a.alamat_provider, b.birth_place,
                        COALESCE(g.ifirm_name,'Pribadi') as penjamin, b.nat_id_nr
                    FROM person b
                    LEFT JOIN regpatient a ON b.pid = a.pid
                    LEFT JOIN department c ON a.current_dept_nr = c.did
                    LEFT JOIN vhotel_allbed d ON a.current_bed_nr = d.hbid
                    LEFT JOIN person e ON a.doctor_id = e.pid
                    LEFT JOIN general f ON a.regpid = f.regpid
                    LEFT JOIN insurance_firm g ON a.ifirm_id = g.ifirm_id
                    WHERE a.regpid = ".$regpid;

      $rs_header = $base->dbQuery($sql);

      $keterangan_poli = $rs_header->fields['name_formal'] . '-' . $rs_header->fields['class_name'];

      $tanggal = date('Y-m-d');

      $datetime_tgl = date('Y-m-d H:i:s');

      $jam = date('H:i');

      $text_animesa = 'Keluhan Utama : ' . $subjective[0] . "\n";
      $text_animesa .= 'Riwayat Alergi : ' . $alergi[0] . ' ' . $parseSubjectiveOther[0];

      // echo $text_animesa;exit;

      // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] START
      // Tindakan & terapi diisi dari order pasien, sumber sama dengan popup "Pilih Order" (registrasi + rujukannya)
      $rujukan_regpid = $base->dbGetOne("SELECT COALESCE(referral_registration, 0) FROM regpatient WHERE regpid = $regpid");
      $order_regpids  = array($regpid, $rujukan_regpid ? $rujukan_regpid : 0);

      // Tindakan: order procedure / OK / VK beserta ICD9 (Pilih Order type 5)
      $list_tindakan = array();
      foreach ( $this->_getListOrder($base, 5, $order_regpids, 'array') as $row_tindakan )
      {
        if ( $row_tindakan['nama'] != '' && !in_array($row_tindakan['nama'], $list_tindakan) )
          $list_tindakan[] = $row_tindakan['nama'];
      }
      $text_tindakan = implode("\n", $list_tindakan);

      // Terapi: hanya obat (tanpa alkes), format resep durasi/signa, tanpa resep pulang (Pilih Order type 10)
      $rs_obat = $base->dbQuery("SELECT c.nama_brg || ' / durasi (' || COALESCE(a.duration::int, 1) || ') / signa ' || COALESCE(a.signa, '') AS nama
                                 FROM transaksi_daily d
                                 JOIN transaksi_daily_d a ON d.kode_trans = a.kode_trans
                                 JOIN mst_barang c ON c.kode_brg = a.kode_brg AND c.kel_brg = 'OBAT'
                                 WHERE d.noreg IN (" . implode(',', $order_regpids) . ")
                                   AND COALESCE(d.jns_resep, 0) NOT IN (3)
                                 ORDER BY a.kode_trans_d");
      $list_terapi = array();
      while ( $rs_obat && !$rs_obat->EOF )
      {
        if ( !in_array($rs_obat->fields['nama'], $list_terapi) )
          $list_terapi[] = $rs_obat->fields['nama'];
        $rs_obat->MoveNext();
      }
      $text_terapi = implode("\n", $list_terapi);
      // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] END

      // Buat JSON string
      $json_rajal = json_encode([
        "icd" => $parseAssesment[0],
        "pid" => $pid,
        "alid" => $alid,
        "mode" => "{mode}",
        "nadi" => $pr,
        "suhu" => $suhu,
        "final" => "",
        "regnum" => "0",
        "regpid" => $regpid,
        // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] START
        "terapi" => $text_terapi,
        "terapi_obat_selama_dirawat" => $text_terapi,
        "tindakan_selama_di_rs" => $text_tindakan,
        // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] END
        "anjuran" => "",
        "lainnya" => $lk[0],
        "tanggal" => $tanggal,
        "user_id" => "1",
        "anamnesa" => $text_animesa,
        "diagnosa" => "",
        "dpjp_ttd" => "",
        // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] START
        "tindakan" => $text_tindakan,
        // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] END
        "kesadaran" => $kesadarannya[0],
        "pukul_ttd" => $jam,
        "paraf_dpjp" => "",
        "Poli_tujuan" => $keterangan_poli,
        "butuh_verif" => "f",
        "tanggal_ttd" => $tanggal,
        "keadaan_umum" => $keadaan_umum,
        "tekanan_darah" => $bp,
        "status_lokalis" => $other[0],
        "catatan_penting" => "",
        "frekuensi_nafas" => $rr,
        "diagnosa_banding" => $parsePnote[0],
        "pemeriksaan_fisik" => "$obser[0]",
        "pemeriksaan_penunjang" => ""
      ],JSON_UNESCAPED_UNICODE);

      // Escape biar aman untuk SQL
      $json_rajal_safe = pg_escape_string($json_rajal);

      $user_id = $this->S['userdata']->pid;

      // Query
      $sql = "
        INSERT INTO askep_data_list (
          alid, tanggal, regpid, pid,create_id, modify_id, data_json, is_final, create_time, modify_time
        ) VALUES (
          $alid,
          'now()',
          $regpid,
          $pid,
          $user_id,
          $user_id,
          '$json_rajal_safe',
          'false',
          'now()',
          'now()'
        );
      ";

      // Eksekusi
      $rs = $base->dbQuery($sql);


    }

    // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
    /*
     * Sumber autocomplete "Keluhan Utama SNOMED CT" pada SOAP.
     * Format balikan mengikuti pola sub_apiGetIcd (id + value) agar bisa langsung
     * dipakai jQuery UI autocomplete di patient_notes.js
     */
    function sub_apiGetKeluhanSnomed($base)
    {
      validate_token();

      $param = strtolower($this->get_var('param', '', 'txt'));

      if ( !$param )
        die(json_encode(array()));

      // id pakai mkid (bukan code) karena temp_soap_data.data_id bertipe integer,
      // sedangkan kode SNOMED bisa melebihi jangkauan integer
      $q = "SELECT mkid AS id, COALESCE(code::text,'') || ' - ' || COALESCE(ket_keluhan,'') AS value
            FROM mst_keluhan
            -- FT-249309-Melakukan_penambahan_master_data_keluhan_utama_snomed_CT[AI] START
            WHERE COALESCE(is_aktif, TRUE) IS TRUE
              AND ( LOWER(ket_keluhan) LIKE '%$param%'
                 OR LOWER(display) LIKE '%$param%'
                 OR code::text LIKE '%$param%' )
            -- FT-249309-Melakukan_penambahan_master_data_keluhan_utama_snomed_CT[AI] END
            ORDER BY ket_keluhan";

      $r = $base->db->Execute($q);

      $data = array();

      while ( $r && !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      header('Content-Type: application/json');
      die(json_encode($data));
    }

    // PF-248408-Melakukan_penyesuaian_terhadap_inputan_Keluhan_Utama_Snomed_CT[AI] START
    /*
     * Keluhan Utama SNOMED CT yang sudah diinput supaya tetap "tertinggal" di form SOAP,
     * perilakunya disamakan dengan Tanda Vital (TTV) yang selalu ditarik ulang per registrasi.
     *
     * Urutan sumber data:
     *   1. temp_soap_data (tipe 'keluhan_ss') -> draft SOAP yang belum disimpan, paling update
     *   2. kalau draft kosong (SOAP sudah disimpan, temp sudah dihapus) -> tag [CCHPI_SS] pada
     *      SOAP terakhir di registrasi yang sama (ops_diagnosa / kunjungan_dokter)
     *
     * Balikan dibuat sama persis dengan sub_getTempSoapData ({data_id, data_text}) supaya bisa
     * langsung dipakai modal Keluhan SNOMED CT di patient_notes.js tanpa penyesuaian lain.
     */
    public function sub_getKeluhanSnomedSoap($base)
    {
      $regpid = $this->get_var('regpid', '', 'int');

      if ( !$regpid )
        die(json_encode(array('success'=>false, 'msg'=>'REGPID cannot be NULL')));

      $user = $this->S['userdata']->pid;
      $data = array();

      // 1. draft yang masih tersimpan di temp_soap_data
      $rs_temp = $base->dbQuery("SELECT data_id, data_text
                                 FROM temp_soap_data
                                 WHERE tipe = 'keluhan_ss' AND regpid = $regpid AND user_id = $user
                                 ORDER BY tsdid");

      while ( $rs_temp && !$rs_temp->EOF )
      {
        $data[] = array(
          'data_id'   => $rs_temp->fields['data_id'],
          'data_text' => $rs_temp->fields['data_text'],
        );
        $rs_temp->moveNext();
      }

      if ( count($data) > 0 )
        die(json_encode(array('success'=>true, 'data'=>$data)));

      // 2. SOAP terakhir yang sudah tersimpan di registrasi ini
      $is_inpatient = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");

      if ( $is_inpatient == 't' )
        $subjective = $base->dbGetOne("SELECT subjective FROM kunjungan_dokter
                                       WHERE regpid = $regpid AND subjective LIKE '%[CCHPI_SS]%'
                                       ORDER BY kdid DESC LIMIT 1");
      else
        $subjective = $base->dbGetOne("SELECT subjective FROM ops_diagnosa
                                       WHERE regpid = $regpid AND subjective LIKE '%[CCHPI_SS]%'
                                       ORDER BY odid DESC LIMIT 1");

      if ( !$subjective )
        die(json_encode(array('success'=>true, 'data'=>array())));

      // isi tag berupa baris-baris "<kode SNOMED> - <nama keluhan>"
      $kode_urut = array();

      foreach ( explode("\n", $this->_getSoapTag($subjective, 'CCHPI_SS')) as $baris )
      {
        $baris = trim($baris);
        if ( $baris == '' ) continue;

        $kode = preg_replace('/[^0-9]/', '', substr($baris, 0, strpos($baris . ' - ', ' - ')));
        if ( $kode != '' ) $kode_urut[] = $kode;
      }

      if ( count($kode_urut) == 0 )
        die(json_encode(array('success'=>true, 'data'=>array())));

      // mkid di-resolve sekali untuk semua kode (data_id temp_soap_data bertipe integer,
      // sedangkan kode SNOMED bisa melebihi jangkauan integer)
      $rs_mk = $base->dbQuery("SELECT mkid, code::text AS code,
                                      COALESCE(code::text,'') || ' - ' || COALESCE(ket_keluhan,'') AS value
                               FROM mst_keluhan
                               WHERE code::text IN ('" . implode("','", $kode_urut) . "')");

      $keluhan = array();

      while ( $rs_mk && !$rs_mk->EOF )
      {
        $keluhan[$rs_mk->fields['code']] = array(
          'data_id'   => $rs_mk->fields['mkid'],
          'data_text' => $rs_mk->fields['value'],
        );
        $rs_mk->moveNext();
      }

      // urutan mengikuti isi SOAP, bukan urutan hasil query
      foreach ( $kode_urut as $kode )
      {
        if ( isset($keluhan[$kode]) ) $data[] = $keluhan[$kode];
      }

      die(json_encode(array('success'=>true, 'data'=>$data)));
    }
    // PF-248408-Melakukan_penyesuaian_terhadap_inputan_Keluhan_Utama_Snomed_CT[AI] END

    /*
     * Ambil isi satu tag SOAP (mis. [CCHPI]...[/CCHPI]) dari string hasil _parseDataSOAP().
     * Mengembalikan string kosong kalau tag tidak ada.
     */
    function _getSoapTag($str, $tag)
    {
      $isi = getContents($str, '['.$tag.']', '[/'.$tag.']');

      return isset($isi[0]) ? trim($isi[0]) : '';
    }

    /*
     * Auto-generate dokumen askep kelengkapan SATUSEHAT (kode_askep_satusehat = 'FSMIX00028')
     * saat dokter menyimpan SOAP rawat jalan. Field yang diisi dari SOAP:
     *   mst_keluhan                -> Keluhan Utama SNOMED CT   [CCHPI_SS]
     *   prognosis_term_code/_txt   -> Prognosis Term            [PROGNOSIS_CODE] / [PROGNOSIS_TXT]
     *   keluhan_utama              -> Keluhan Utama free text   [CCHPI]
     *   riwayat_penyakit_terdahulu -> Riwayat Penyakit Dahulu   [PMH]
     *   rencana_terapi             -> Rencana Terapi            [ADVICE]
     *   diagnosa_utama/_sekunder   -> Diagnosis ICD 10          [DIAGNOSIS]
     *   nurse_ttd                  -> perawat pengisi TTV terakhir (patient_vital_signs.entry_by)
     *
     * alid di-resolve lewat kolom kode_askep_satusehat (bukan hardcode angka) supaya konsisten
     * antar environment. Jika form belum dibuat di Form Builder -> dilewati diam-diam.
     *
     * Satu registrasi = satu dokumen, jadi kalau sudah ada (mis. dokter sudah mengisi manual
     * lewat tab "Dokumen Kelengkapan SATUSEHAT") baris lama di-update, bukan ditambah baru.
     *
     * Dipanggil dari sub_apiSaveSOAP setelah save_askepRajal(), dengan string SOAP hasil
     * _parseDataSOAP() supaya semua field bisa diambil di satu tempat.
     */
    function save_askepSatusehatRajal($base, $regpid, $pid, $subjective, $assesment, $planning)
    {
      $keluhan_ss     = $this->_getSoapTag($subjective, 'CCHPI_SS');       // Keluhan Utama SNOMED CT
      $prognosis_code = $this->_getSoapTag($assesment,  'PROGNOSIS_CODE');
      $prognosis_txt  = $this->_getSoapTag($assesment,  'PROGNOSIS_TXT');
      $keluhan_utama  = $this->_getSoapTag($subjective, 'CCHPI');          // Keluhan Utama (free text)
      $riwayat_dahulu = $this->_getSoapTag($subjective, 'PMH');            // Riwayat Penyakit Dahulu
      $rencana_terapi = $this->_getSoapTag($planning,   'ADVICE');         // Rencana Terapi

      // Diagnosis ICD 10 dari SOAP disimpan satu textarea dengan awalan "Utama : " / "Tambahan : ",
      // dipisah jadi diagnosa utama & sekunder
      $diagnosa_utama = $diagnosa_sekunder = '';

      foreach ( explode("\n", $this->_getSoapTag($assesment, 'DIAGNOSIS')) as $baris )
      {
        $baris = trim($baris);
        if ( $baris == '' ) continue;

        if ( strpos($baris, 'Utama :') === 0 )
          $diagnosa_utama .= trim(substr($baris, strlen('Utama :'))) . "\n";
        else if ( strpos($baris, 'Tambahan :') === 0 )
          $diagnosa_sekunder .= trim(substr($baris, strlen('Tambahan :'))) . "\n";
      }

      $diagnosa_utama    = trim($diagnosa_utama);
      $diagnosa_sekunder = trim($diagnosa_sekunder);

      // perawat yang mengisi TTV terakhir -> penanda tangan perawat
      $nurse_ttd = $base->dbGetOne("SELECT entry_by FROM patient_vital_signs WHERE regpid = $regpid ORDER BY pvsid DESC");

      $data_field = array(
        'mst_keluhan'                => $keluhan_ss,
        'prognosis_term_code'        => $prognosis_code,
        'prognosis_term_txt'         => $prognosis_txt,
        'keluhan_utama'              => $keluhan_utama,
        'riwayat_penyakit_terdahulu' => $riwayat_dahulu,
        'rencana_terapi'             => $rencana_terapi,
        'diagnosa_utama'             => $diagnosa_utama,
        'diagnosa_sekunder'          => $diagnosa_sekunder,
      );

      $data_field['nurse_ttd'] = $nurse_ttd;

      // field yang kosong dibuang supaya tidak menimpa isian yang sudah ada di dokumen
      // (mis. dokter sudah melengkapi manual lewat tab "Dokumen Kelengkapan SATUSEHAT")
      foreach ( $data_field as $k => $v )
      {
        if ( trim($v) == '' ) unset($data_field[$k]);
      }

      // SOAP tidak mengisi satupun field -> tidak perlu bikin dokumen
      if ( count($data_field) == 0 ) return;

      $alid_ss = $base->dbGetOne("SELECT alid FROM askep_list WHERE kode_askep_satusehat = 'FSMIX00028' AND is_active = 't' ORDER BY alid ASC");
      if ( !$alid_ss ) return; // form kelengkapan SATUSEHAT belum tersedia -> lewati

      $user_id = $this->S['userdata']->pid;

      $data_askep = array_merge(array(
        'pid'    => $pid,
        'alid'   => $alid_ss,
        'regpid' => $regpid,
      ), $data_field);

      $rs_exist = $base->dbQuery("SELECT adlid, data_json FROM askep_data_list WHERE regpid = $regpid AND alid = $alid_ss ORDER BY adlid DESC");

      if ( $rs_exist && !$rs_exist->EOF )
      {
        $data_lama = json_decode($rs_exist->fields['data_json'], true);
        if ( is_array($data_lama) ) $data_askep = array_merge($data_lama, $data_askep);

        $json_safe = pg_escape_string(json_encode($data_askep, JSON_UNESCAPED_UNICODE));
        $adlid     = intval($rs_exist->fields['adlid']);

        $base->dbQuery("UPDATE askep_data_list
                           SET data_json = '$json_safe', modify_id = $user_id, modify_time = 'now()'
                         WHERE adlid = $adlid");
      }
      else
      {
        $json_safe = pg_escape_string(json_encode($data_askep, JSON_UNESCAPED_UNICODE));

        $base->dbQuery("INSERT INTO askep_data_list
                          (alid, tanggal, regpid, pid, create_id, modify_id, data_json, is_final, create_time, modify_time)
                        VALUES
                          ($alid_ss, 'now()', $regpid, $pid, $user_id, $user_id, '$json_safe', 'false', 'now()', 'now()')");
      }
    }
    // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END

    /*
     * Auto-generate "Formulir Rujukan / Konsul Internal Rawat Jalan" sebagai instance askep (askep_data_list)
     * saat dokter menyimpan SOAP rawat jalan. Hanya dibuat jika pasien memiliki data konsul / rujuk internal
     * (form patient_konsul_form) yang masih tersimpan di temp_soap_data (tipe = 'konsul').
     *
     * Catatan urutan eksekusi (sub_apiSaveSOAP):
     *   1. save_askepRajal()              -> resume rajal
     *   2. save_rujukanInternalRajal()    <- fungsi ini, data konsul masih ada di temp_soap_data
     *   3. _insertKonsul()                -> pindah ke order_konsul
     *   4. DELETE temp_soap_data          -> temp dibersihkan
     *
     * alid template di-resolve via listcode 'RUJUKAN_INTERNAL_RAJAL' (dibuat lewat menu Form Builder),
     * sehingga konsisten antar environment tanpa hardcode angka alid.
     */
    function save_rujukanInternalRajal($base, $regpid, $pid, $dokter, $subjective, $objectiveVital, $alergi, $subjectiveOther)
    {
      // template form harus sudah dibuat di Form Builder dengan listcode di bawah
      $alid_rujukan = $base->dbGetOne("SELECT alid FROM askep_list WHERE listcode = 'RUJUKAN_INTERNAL_RAJAL' AND is_active = 't' ORDER BY alid ASC");
      if ( !$alid_rujukan ) return; // template belum tersedia -> lewati

      $user_id = $this->S['userdata']->pid;

      // ambil data konsul / rujuk internal (masih tersedia di temp_soap_data saat SOAP disimpan)
      // sekaligus join ke jadwal dokter -> dokter & departemen tujuan (hindari query di dalam loop)
      $rs_konsul = $base->dbQuery("SELECT t.tipe_konsul, t.tgl_konsul, t.data_id, t.other_notes, t.notes, t.notes_freetext,
                                     get_name(ds.pid) AS dokter_tujuan, dp.name_formal AS dept_tujuan
                                   FROM temp_soap_data t
                                   LEFT JOIN doctor_schedule ds ON t.data_id = ds.dsid
                                   LEFT JOIN department dp ON ds.did = dp.did
                                   WHERE LOWER(t.tipe) = 'konsul' AND t.user_id = $user_id AND t.regpid = $regpid");
      if ( $rs_konsul->EOF ) return; // tidak ada konsul/rujuk internal -> tidak membuat form

      // data pasien + dokter perujuk (dokter pembuat SOAP) + no reg + departemen pasien
      $rs_h = $base->dbQuery("SELECT (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS nama_pasien,
                                format_rm(b.pid) AS no_rm,
                                TO_CHAR((CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END), 'DD-MM-YYYY') AS tgl_lahir,
                                a.no_reg, c.name_formal AS dept_perujuk, get_name($dokter) AS dokter_perujuk
                              FROM regpatient a
                              LEFT JOIN person b ON a.pid = b.pid
                              LEFT JOIN department c ON a.current_dept_nr = c.did
                              WHERE a.regpid = $regpid");

      $nama_pasien    = $rs_h->fields['nama_pasien'];
      $no_rm          = $rs_h->fields['no_rm'];
      $tgl_lahir      = $rs_h->fields['tgl_lahir'];
      $no_reg         = $rs_h->fields['no_reg'];
      $dept_perujuk   = $rs_h->fields['dept_perujuk'];
      $dokter_perujuk = $rs_h->fields['dokter_perujuk'];

      $lokasi_rujuk = 'Cibinong';
      $tgl_rujuk    = date('d-m-Y');

      // kondisi klinis saat ini = subjective (keluhan/alergi) + tanda vital dari SOAP dokter
      $kondisi_klinis = '';
      if ( trim($subjective[0]) != '' ) $kondisi_klinis .= 'Keluhan Utama : ' . trim($subjective[0]) . "\n";
      $riwayat_alergi = trim($alergi[0] . ' ' . $subjectiveOther[0]);
      if ( $riwayat_alergi != '' ) $kondisi_klinis .= 'Riwayat Alergi : ' . $riwayat_alergi . "\n";
      $ttv = $this->_formatTTVRujukan($objectiveVital[0]);
      if ( $ttv != '' ) $kondisi_klinis .= 'Tanda Vital : ' . $ttv;
      $kondisi_klinis = trim($kondisi_klinis);

      // satu lembar per dokter tujuan
      while ( !$rs_konsul->EOF )
      {
        $tipe_konsul = $rs_konsul->fields['tipe_konsul'];
        $dsid        = intval($rs_konsul->fields['data_id']);
        $tgl_konsul  = $rs_konsul->fields['tgl_konsul'];
        $diagnosis   = $rs_konsul->fields['other_notes']; // diagnosa perujuk
        $diagnosis_freetext   = $rs_konsul->fields['notes_freetext']; // diagnosa freetext perujuk
        $alasan      = $rs_konsul->fields['notes'];        // catatan / alasan konsultasi

        if ( $dsid <= 0 ) { $rs_konsul->moveNext(); continue; } // lewati konsul ranap (dsid negatif)

        $jenis_lembar  = ($tipe_konsul == 'rujuk_internal') ? 'Lembar Rujukan Internal' : 'Lembar Konsultasi';
        $dokter_tujuan = $rs_konsul->fields['dokter_tujuan'];
        $dept_tujuan   = $rs_konsul->fields['dept_tujuan'];
        $tgl_kunjungan = $tgl_konsul ? date('d-m-Y', strtotime($tgl_konsul)) : '';

        $data = array(
          'jenis_lembar'      => $jenis_lembar,
          'nama_pasien'       => $nama_pasien,
          'no_rm'             => $no_rm,
          'tgl_lahir'         => $tgl_lahir,
          'dokter_perujuk'    => $dokter_perujuk,
          'dept_perujuk'      => $dept_perujuk,
          'no_reg'            => $no_reg,
          'dokter_tujuan'     => $dokter_tujuan,
          'dept_tujuan'       => $dept_tujuan,
          'tgl_kunjungan'     => $tgl_kunjungan,
          'diagnosis'         => $diagnosis,
          'diagnosis_freetext'=> $diagnosis_freetext,
          'kondisi_klinis'    => $kondisi_klinis,
          'alasan_konsultasi' => $alasan,
          'lokasi_rujuk'      => $lokasi_rujuk,
          'tgl_rujuk'         => $tgl_rujuk,
          'nama_dokter_soap'  => $dokter_perujuk,
          'alid'              => $alid_rujukan,
          'regpid'            => $regpid,
          'pid'               => $pid,
        );

        $json_safe = pg_escape_string(json_encode($data, JSON_UNESCAPED_UNICODE));

        $base->dbQuery("INSERT INTO askep_data_list
                          (alid, tanggal, regpid, pid, create_id, modify_id, data_json, is_final, create_time, modify_time)
                        VALUES
                          ($alid_rujukan, 'now()', $regpid, $pid, $user_id, $user_id, '$json_safe', 'false', 'now()', 'now()')");

        $rs_konsul->moveNext();
      }
    }

    /*
     * Format string [VITAL] SOAP (contoh: "BP Systolic=120, BP Diastolic=80, HR=88, RR=20, Temp=36.5, SpO2=98")
     * menjadi teks tanda vital yang ringkas dan mudah dibaca pada lembar rujukan.
     */
    function _formatTTVRujukan($vitalString)
    {
      $temp = array();
      foreach ( explode(',', (string)$vitalString) as $pair )
      {
        $pair = trim($pair);
        if ( $pair === '' ) continue;
        $parts = explode('=', $pair);
        if ( count($parts) === 2 ) $temp[trim($parts[0])] = trim($parts[1]);
      }

      $out = array();
      $sys = isset($temp['BP Systolic'])  ? $temp['BP Systolic']  : '';
      $dia = isset($temp['BP Diastolic']) ? $temp['BP Diastolic'] : '';
      if ( $sys !== '' || $dia !== '' ) $out[] = 'TD ' . $sys . '/' . $dia . ' mmHg';
      if ( isset($temp['HR'])   && $temp['HR']   !== '' ) $out[] = 'Nadi ' . $temp['HR'] . ' x/mnt';
      if ( isset($temp['RR'])   && $temp['RR']   !== '' ) $out[] = 'RR ' . $temp['RR'] . ' x/mnt';
      if ( isset($temp['Temp']) && $temp['Temp'] !== '' ) $out[] = 'Suhu ' . $temp['Temp'] . ' C';
      if ( isset($temp['SpO2']) && $temp['SpO2'] !== '' ) $out[] = 'SpO2 ' . $temp['SpO2'] . ' %';

      return implode(', ', $out);
    }

    function sub_apiSaveSOAP($base)
    {
      // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

      $regpid = @intval($this->get_var('regpid'));
      $pid    = @intval($this->get_var('pid')); # cegah_salah

      # cegah_salah
      $cek_salah = $base->dbGetOne("SELECT 'ada' FROM regpatient WHERE regpid = $regpid AND pid = $pid");
      if ( $cek_salah !== 'ada' ) {
        die(json_encode(array('success'=>false, 'msg'=>'missmatch_pid_regpid')));
      }

      $data   = $this->get_var('data');

      $subjective = $this->_parseDataSOAP($data['subjective'], 'subjective');
      $objective  = $this->_parseDataSOAP($data['objective'], 'objective');
      $assesment  = $this->_parseDataSOAP($data['assesment'], 'assesment');
      $planning   = $this->_parseDataSOAP($data['planning'], 'planning');
      $intruksi   = $this->_parseDataSOAP($data['intruksi'], 'intruksi');

      /*$subjective = html_entity_decode($subjective); # htmlentiti
      $objective  = html_entity_decode($objective); # htmlentiti
      $assesment  = html_entity_decode($assesment); # htmlentiti
      $planning   = html_entity_decode($planning); # htmlentiti*/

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

      # readback
      if ( isset($data['need_verif']) && $data['need_verif'] !== false && $data['dok_verifikator'] != '' )
      {
        $addField .= ",verif_by";
        $addFieldValue .= ','.$data['dok_verifikator'];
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

          $q = "INSERT INTO kunjungan_dokter(subjective, objective, assesment, planning, intruksi, tgl_kunjungan, regpid, pid, hcid, create_id, modify_id $addField)
                VALUES('$subjective', '$objective', '$assesment', '$planning', '$intruksi', '$diag_date', $regpid, $dokter,'".$get_hcid."', $user, $user $addFieldValue)";
        }
        else if ( $tipe_soap == 'perawat' )
        {

          /*
            task_soap_perawat
            ALTER TABLE public.ops_catper ADD COLUMN is_speech BOOLEAN;
            ALTER TABLE public.ops_catper ADD COLUMN is_occupation BOOLEAN;
          */

          $fisio = 'f'; $gizi = 'f'; $farmasi = 'f'; $speech = 'f'; $occupation = 'f';
          if ( $nurse_dept == 'fisio' ) $fisio = 't';
          if ( $nurse_dept == 'farmasi' ) $farmasi = 't';
          if ( $nurse_dept == 'gizi' ) $gizi = 't';
          if ( $nurse_dept == 'speech' ) $speech = 't';
          if ( $nurse_dept == 'occupation' ) $occupation = 't';

          $d = array();
          $d['subjective']         = str_replace(array('"',"'",'&quot;'),array('``','`','``'),$data['subjective']);
          $d['objective']          = str_replace(array('"',"'",'&quot;'),array('``','`','``'),$data['objective']);
          $d['assesment']          = str_replace(array('"',"'",'&quot;'),array('``','`','``'),$data['assesment']);
          $d['planning']           = str_replace(array('"',"'",'&quot;'),array('``','`','``'),$data['planning']);
          $d['intruksi']           = str_replace(array('"',"'",'&quot;'),array('``','`','``'),$data['intruksi']);
          $d['verif_by']           = $data['need_verif'] && $data['dok_verifikator'] ? $data['dok_verifikator'] : ''; # readback
          //$d['intruksi']           = $data['need_verif'] && $data['dok_verifikator'] ? 'auto_fill_intruksi' : ''; # readback
          $d['regpid']             = $regpid;
          $d['tanggal']            = $diag_date;
          $d['is_farmasi']         = $farmasi;
          $d['is_gizi']            = $gizi;
          $d['is_fisioterapi']     = $fisio;
          $d['is_speech']          = $speech; # task_soap_perawat
          $d['is_occupation']      = $occupation; # task_soap_perawat
          $d['create_id']          = $user;

          if($gizi == 't'){
            $updateInstruksi = $base->dbQuery("UPDATE regpatient set instruksi_pulang = '".$d['planning']."' WHERE regpid = ".$regpid);
          }

          $sql = "SELECT * FROM ops_catper WHERE catperid = -1";
          $rs = $base->dbQuery($sql);
          $q = $base->db->getInsertSQL($rs,$d);
        }
      }
      else # rawat jalan masuk kesini
      {
        if ( $tipe_soap == 'dokter' )
        {
          $q = "INSERT INTO ops_diagnosa(subjective, objective, assesment, planning, intruksi, diag_date, referrer_diag_date, regpid, doctor_id, image, create_id $addField)
                VALUES('$subjective', '$objective', '$assesment', '$planning', '$intruksi', $diag_date, 'NOW()', $regpid, $dokter,'".$data_img."', $user $addFieldValue)"; 

          // parsing ke getContents add by man
          $parseSubjective = getContents($subjective,'[CCHPI]','[/CCHPI]');
          $parseObjective = getContents($objective, '[VITAL]', '[/VITAL]');
          $parsePexam    =  getContents($objective, '[PEXAM]', '[/PEXAM]');
          $parseSexam    = getContents($objective, '[SEXAM]', '[/SEXAM]');
          $parseObser   = getContents($objective, '[OBSER]', '[/OBSER]');
          $parseAssesment = getContents($assesment, '[DIAGNOSIS_FREETEXT]', '[/DIAGNOSIS_FREETEXT]');
          $parseAdvice    = getContents($planning, '[ADVICE]', '[/ADVICE]');
          $parseOther    = getContents($objective, '[OTHER]', '[/OTHER]');
          $parseLk    = getContents($objective, '[O_LAINNYA]', '[/O_LAINNYA]');
	        $parseBanding = getContents($assesment,'[PNOTE]','[/PNOTE]');
          $parseAlergi = getContents($subjective,'[ALERGI]','[/ALERGI]');
          $parseSubjectiveOther = getContents($subjective,'[OTHER]','[/OTHER]');

          // add by man alid_11 = 613 alid_devel = 745 alid_prod = 882 
          $alidna = 882;
          if($_SERVER['HTTP_HOST'] == '192.168.0.31:56'){
            $alidna = 610;
          }
          // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] START
          // save_askepRajal dipindah ke setelah insert tindakan/resep/OK VK, supaya order dari SOAP ini ikut masuk resume
          // $this->save_askepRajal('dokter',$pid,$regpid,$alidna,$parseSubjective,$parseObjective,$parsePexam,$parseSexam,$parseAdvice,$parseObser,$parseOther,$parseLk,$parseAssesment,$parseBanding,$parseAlergi,$parseSubjectiveOther,$base);
          $buat_resume_rajal = true;
          // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] END

          // Auto-generate Formulir Rujukan/Konsul Internal Rawat Jalan (hanya jika ada data konsul/rujuk internal di temp_soap_data)
          $this->save_rujukanInternalRajal($base, $regpid, $pid, $dokter, $parseSubjective, $parseObjective, $parseAlergi, $parseSubjectiveOther);

          // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
          // Auto-generate dokumen kelengkapan SATUSEHAT (FSMIX00028) dari data SOAP
          $this->save_askepSatusehatRajal($base, $regpid, $pid, $subjective, $assesment, $planning);
          // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END

        }
        else if ( $tipe_soap == 'perawat' )
        {
          $d = array();

          # myTask : soap perawat dept
          $fisio = 'f'; $gizi = 'f'; $farmasi = 'f'; $speech = 'f'; $occupation = 'f';
          if ( $nurse_dept == 'fisio' ) $fisio = 't';
          if ( $nurse_dept == 'farmasi' ) $farmasi = 't';
          if ( $nurse_dept == 'gizi' ) $gizi = 't';
          if ( $nurse_dept == 'speech' ) $speech = 't';
          if ( $nurse_dept == 'occupation' ) $occupation = 't';

          $d['subjective']         = str_replace(array('"',"'",'&quot;'),array('``','`','``'),$data['subjective']);
          $d['objective']          = str_replace(array('"',"'",'&quot;'),array('``','`','``'),$data['objective']);
          $d['assesment']          = str_replace(array('"',"'",'&quot;'),array('``','`','``'),$data['assesment']);
          $d['planning']           = str_replace(array('"',"'",'&quot;'),array('``','`','``'),$data['planning']);
          $d['intruksi']           = str_replace(array('"',"'",'&quot;'),array('``','`','``'),$data['intruksi']);
          $d['verif_by']           = $data['need_verif'] && $data['dok_verifikator'] ? $data['dok_verifikator'] : ''; #readback
         // $d['intruksi']           = $data['need_verif'] && $data['dok_verifikator'] ? 'auto_fill_intruksi' : ''; #readback
          $d['regpid']             = $regpid;
          $d['diag_date']          = $diag_date;
          $d['referrer_diag_date'] = 'NOW()';
          $d['doctor_id']          = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");
          $d['create_id']          = $user;
          $d['is_farmasi']         = $farmasi; # myTask : soap perawat dept
          $d['is_gizi']            = $gizi; # myTask : soap perawat dept
          $d['is_fisio']           = $fisio; # myTask : soap perawat dept
          $d['is_speech']          = $speech; # myTask : soap perawat dept
          $d['is_occupation']      = $occupation; # myTask : soap perawat dept

          if($gizi == 't'){
            $updateInstruksi = $base->dbQuery("UPDATE regpatient set instruksi_pulang = '".$d['planning']."' WHERE regpid = ".$regpid);
          }

          $sql = "SELECT * FROM ops_diagnosa_perawat WHERE odpid = -1";
          $rs = $base->dbQuery($sql);
          $q = $base->db->getInsertSQL($rs,$d);
        }
      }

      $ok = true;

      if ( $tipe_soap == 'dokter' )
      {
        # CEK DATA OK VK
        $cek_okvk = $base->dbGetOne("SELECT(
                                      (SELECT COUNT(ootid) FROM or_order_temp WHERE regpid = $regpid AND create_id = $user) +
                                      (SELECT COUNT(obtid) FROM ob_order_temp WHERE regpid = $regpid AND create_id = $user)
                                    )");
        if ( strpos($planning, '[/ORDEROKVK]') && $cek_okvk == 0 )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'deleted_temp_data', 'source'=>'OT/IBS/Kamar Bedah / LDS')));
        }

        # CEK DATA RESEP
        $cek_resep = $base->dbGetOne("SELECT COUNT(kode_trans) FROM transaksi_daily WHERE is_draft = 't' AND noreg = $regpid AND create_id = $user");
        if ( strpos($planning, '[/PRESCRIP]') && $cek_resep == 0 )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'deleted_temp_data', 'source'=>'RESEP')));
        }

        $q_cek = "SELECT (
                    (SELECT COUNT(tsdid) FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user) +
                    (SELECT COUNT(kode_trans) FROM transaksi_daily WHERE is_draft = 't' AND noreg = $regpid AND create_id = $user) +
                    (SELECT COUNT(ootid) FROM or_order_temp WHERE regpid = $regpid AND create_id = $user) +
                    (SELECT COUNT(obtid) FROM ob_order_temp WHERE regpid = $regpid AND create_id = $user)
                  )";
        $cek_temp_data = $base->dbGetOne($q_cek);

        if ( $cek_temp_data == 0 ) {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'deleted_temp_data', 'source'=>'ALL')));
        }

	      $locid  = $base->dbGetone("SELECT NEXTVAL('laboratory_order_chem_locid_seq') AS maks");
       	$order_lab    = $base->dbGetOne("SELECT count(*) FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'lab' AND user_id = $user");

      	$locid_pa  = $base->dbGetone("SELECT NEXTVAL('laboratory_order_chem_locid_seq') AS maks");
      	$order_lab_pa    = $base->dbGetOne("SELECT count(*) FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'lab_pa' AND user_id = $user");
	

        $ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");

        # insert laboratorium
        $ok = $this->_insertOrderLab($base, $regpid, $ifirm_id, 'f', $locid);
        if ( !$ok ){
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert lab')));
        }

	
	      $ok = $this->_insertOrderLab($base, $regpid, $ifirm_id, 't', $locid_pa);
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

        # insert radiotherapy
        $ok = $this->_insertOrderRdt($base, $regpid, $ifirm_id);
        if ( !$ok ){
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert radiotherapy')));
        }

        # insert paket radiotherapy
        $ok = $this->_insertOrderPaketRdt($base, $regpid, $ifirm_id);
        if ( !$ok ){
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert paket radiotherapy')));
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

        // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] START
        # resume medis rajal dibuat setelah semua order SOAP ini tersimpan (masih satu transaksi)
        if ( !empty($buat_resume_rajal) )
          $this->save_askepRajal('dokter',$pid,$regpid,$alidna,$parseSubjective,$parseObjective,$parsePexam,$parseSexam,$parseAdvice,$parseObser,$parseOther,$parseLk,$parseAssesment,$parseBanding,$parseAlergi,$parseSubjectiveOther,$base);
        // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] END

      }

      /* myTask : Fitur Save Temporary SOAP Perawat, proses hapus temporary dipindah keluar scope dokter, karena skrg perawat juga ada temporary */
      $q_del = "DELETE FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user";
      $ok = $base->db->Execute($q_del);

      if ( !$ok ){
        $err_msg = $base->db->errormsg();
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'gagal hapus temp_soap_data : ' . $err_msg)));
      }

        if ( $ok )
        {
          # PENTING !!!!!!
          # catatan untuk membuat alert warning
          # eksekusi query nya harus pakai dibawah ini, jangan pakai $base->dbQuery
          # error message ditampung dulu di variable sebelum rollback, kalau setelah rollback error msg dari db sudah kosong
          $ok = $base->db->Execute($q);

          if($ok){
            if ($inpatient == 't' && $tipe_soap == 'dokter' && $data['konsul_id'] > 0)
            {
              $type_konsul = $base->db->GetOne("SELECT type_konsul FROM konsul_dokter WHERE kdid = ?", array($data['konsul_id']));

              $arr_type_konsul = array(
                'konsul_1x' => 1,
							  'konsul_igd'=> 1,
              );

              if (array_key_exists($type_konsul, $arr_type_konsul))
              {
                $sql_cs = "SELECT COUNT(a.kdid)
                          FROM kunjungan_dokter a
                          LEFT JOIN konsul_dokter b ON a.pid = b.doctor_id AND b.regpid = a.regpid
                          WHERE a.regpid = ? AND a.pid = ?";
                $jml_soap = $base->db->GetOne($sql_cs, array($regpid, $dokter));

//              echo $arr_type_konsul[$type_konsul].'tes';
                if ($jml_soap == $arr_type_konsul[$type_konsul] || $jml_soap >= $arr_type_konsul[$type_konsul])
                {
                  $sqlu_ukd = "UPDATE konsul_dokter SET finish_by = $user, finish_time = 'NOW()' WHERE regpid = ? AND kdid = ?";
                  $ok = $base->db->Execute($sqlu_ukd, array($regpid, $data['konsul_id']));
                }
              }
            }
          }

          if ( !$ok ) {
            $err_msg = $base->db->errormsg();
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'gagal insert SOAP : ' . $err_msg)));
          }
        }

        // FT-255593-TC115626-Ticket_Medis_-_Report_Laporan_Kunjungan_Peserta[AI] START
        /* simpan pilihan popup konfirmasi rencana kontrol (t = perlu kontrol, f = tidak perlu kontrol)
           untuk status rencana kontrol di Laporan Kunjungan Peserta */
        $perlu_rk = $this->get_var('perlu_rk', '', 'txt');
        if ( $ok && ($perlu_rk == 't' || $perlu_rk == 'f') )
        {
          $ok = $base->dbQuery("UPDATE verifikasi_bpjs SET perlu_rencana_kontrol = '$perlu_rk'
                                WHERE regpid = $regpid AND COALESCE(is_del, FALSE) = FALSE");
          if ( !$ok ) {
            $err_msg = $base->db->errormsg();
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'gagal simpan status rencana kontrol : ' . $err_msg)));
          }
        }
        // FT-255593-TC115626-Ticket_Medis_-_Report_Laporan_Kunjungan_Peserta[AI] END

        if ( $base->db->debug  )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'DEBUG')));
        }

				if ($inpatient == 'f') {
					//B: mobile_jknv2_new
					// Taskid 5 dipindah ke simpan SOAP
					$is_exists = $base->dbGetOne("SELECT TRUE FROM log_waktu_jkn WHERE regpid = {$regpid} AND status = '5' LIMIT 1");
					if ( $ok && $is_exists != 't' ) {
						LoadClass('modules.webservice_jknv2');
						$jkn = new webservice_jknv2($base);
						$petugas_id = $_SESSION['userdata']->pid;
						$data_req = array(); // DIkosongkan, pengambilan data di webservice_jknv2
						$kode_update = 5; // akhir waktu tunggu poli/mulai waktu layan poli
						$ok_jkn = $jkn->sub_save_log_jkn_new($base, '', $kode_update, $data_req, $petugas_id, $regpid); // save lokal // nama variabel $ok dibedain biar gak ganggu save SOAP
					}
					//E: mobile_jknv2_new
				}

        # commit data & unset SOAP session
        if ( $ok )
        {
          $base->db->commitTrans();
          unset($_SESSION['SOAP'][$regpid][$user]);
          die(json_encode(array('success'=>true, 'msg'=>'SOAP berhasil disimpan')));
        }
      /*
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
            WHERE a.noreg = $regpid AND a.create_id = $user AND a.is_draft = 't'";
      $r = $base->dbQuery($q);

      if( $r->EOF )
        return true;

      # ubah status resep elektronik
      if ( !$r->EOF )
      {
			 $is_orderable = $this->is_orderable($base,$regpid);
        if( $is_orderable != 1 ){
          die(json_encode(array('success'=>false, 'msg'=>'Proses dibatalkan (RESEP). PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.')));
        }
        $ok = true;
        while ( !$r->EOF )
        {
          $ok = $base->dbQuery("UPDATE transaksi_daily SET is_draft = 'f', tanggal = NOW(), tgl_resep = NOW() WHERE kode_trans = " . $r->fields['kode_trans']);

          if ( !$ok )
            break;

          if($ok)
          {
            $reco = array();
            $reco['regpid']       = $regpid;
            $reco['pid']          = $_SESSION['userdata']->pid;
            $reco['src']          = 'Dokter';
            $reco['description']  = 'Resep Dokter';
            $reco['create_id']    = $_SESSION['userdata']->pid;
            $reco['modify_id']    = $_SESSION['userdata']->pid;
            $reco['kode_trans']   = $r->fields['kode_trans'];
            $sql = "SELECT * FROM note_patient WHERE 1=2";
            $rs  = $base->dbQuery($sql);
            $sqli = $base->db->getInsertSql($rs,$reco);
            $ok = $base->dbQuery($sqli);
          }

          if ( !$ok )
            break;

          $r->moveNext();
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
				# setup is_order
        $is_orderable = $this->is_orderable($base,$regpid);
        if( $is_orderable != 1 ){
          die(json_encode(array('success'=>false, 'msg'=>'Proses dibatalkan (OK/VK). PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.')));
        }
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

      $q = "SELECT * FROM temp_soap_data WHERE LOWER(tipe) = 'konsul' AND user_id = $user AND regpid = $regpid";
      $r = $base->dbQuery($q);

      $is_inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient where regpid = $regpid");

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
        $is_rujuk   = $r->fields['other_data'];

        if ( $dsid < 0 )
        {
          $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
          $ok = $this->sub_apiSaveKonsulRanapSoap($base, $regpid, $pid, $dsid, $d_perujuk, $catatan, $tipe);

          if ( !$ok )
          {
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=> _clearErrorMsg($base->db->errormsg()) )));
          }
        }
        else
        {
          $ok = $this->sub_apiSaveKonsulSingle($base, $regpid, $tipe, $tgl_konsul, $dsid, $d_perujuk, $catatan, $is_rujuk);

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
    function _insertOrderLab($base, $regpid, $ifirm_id, $is_pa = 'f', $locid)
    {
	// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
      $user   = $this->S['userdata']->pid;
      $create_id = $this->S['userdata']->pid;
      $regpid = @intval($regpid);

      $is_inpatient           = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
      $ifirm_id               = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");

      if ( !$regpid ) die('regpid kosong (lab) '.$regpid);

	if($is_pa == 't'){
		$q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'lab_pa' AND user_id = $user";
	}else{
      		$q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'lab' AND user_id = $user";
      	}
			$r = $base->dbQuery($q);

      $cek_jml = $base->dbGetOne("SELECT COUNT(tsdid) FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'lab' AND user_id = $user");
      //echo $cek_jml;
      if ( $r->EOF )
        return true;

      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      $fgid   = $this->get_patient_fgid($base, $regpid);

      if ( !$fgid ) die('fgid kosong');
      
      $periode_date  = $this->_get_tanggal_periode_tarif($base, $regpid, 'now()');
       
      $locid_bapak = $locid;
      $doc_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");
      $cito   = $r->fields['cito'] == 't' ? 'on' : '';
      
      $conclucion = json_decode($r->fields['other_data']);
      $type_con = is_object($conclucion) ? $conclucion->conclucion->type : $conclucion;
      $finish_note = is_object($conclucion) ? $conclucion->conclucion->text : $conclucion;

      // FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] START
      $lab_pa_temp_data_json = !empty($r->fields['data_json']) ? json_decode($r->fields['data_json'], true) : array();
      // FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] END

      if ($doc_id == '') $doc_id = NULL;
            
      $data = array();
      $sqli = array();

      # perj_lab, cek jika order adalah perjanjian
      $table_ins = 'laboratory_order_chem';
      $table_ins_d = 'laboratory_order_chem_detail';
      $perj_lab = $base->dbQuery("SELECT data_text FROM temp_soap_data WHERE tipe = 'LAB_PERJ' AND regpid = $regpid AND user_id = $user");
      
      $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      if ( !$perj_lab->EOF )
      {
        $table_ins = 'laboratory_order_chem_perj';
        $table_ins_d = 'laboratory_order_chem_detail_perj';
        $tgl_perjanjian = $perj_lab->fields['data_text'];

        # set data khusus perjanjian
        if ( $pid )
        {
          $pasien = $base->dbQuery("SELECT name_real as nama, date_birth as tgl_lahir, birth_place as tempat_lahir, addr_str1 as alamat
                                          , sex, ph_nr1 as telp, mobile_nr1 as hp
                                    FROM person WHERE pid = $pid");
          $data['nama_pasien']          = $pasien->fields['nama'];
          $data['tgl_lahir_pasien']     = $pasien->fields['tgl_lahir'];
          $data['tempat_lahir_pasien']  = $pasien->fields['tempat_lahir'];
          $data['alamat_pasien']        = $pasien->fields['alamat'];
          $data['jk_pasien']            = $pasien->fields['sex'];
          $data['kantor_pasien']        = '';
          $data['telp_pasien']          = $pasien->fields['telp'];
          $data['hp_pasien']            = $pasien->fields['hp'];
          $data['pid_pasien']           = $pid;
          $data['sampling_date']= $tgl_perjanjian; # perj_lab
          $data['order_date']   = $tgl_perjanjian; # perj_lab
        }
      }
      else
      {
          $data['sampling_date']= $r->fields['tgl_konsul']; # perj_lab
          $data['order_date']   = 'now()'; # perj_lab
      }

			# setup is_order
      $is_orderable = $this->is_orderable($base,$regpid);
      if( $is_orderable != 1 ){
        die(json_encode(array('success'=>false, 'msg'=>'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.')));
      }

      # insert into lab_order_chem
      $data['locid']        = $locid;
      $data['regpid']       = $regpid;
      $data['doctor_id']    = $doc_id;
      
      $data['tester_id']    = $r->fields['doc_id'];
      $data['create_id']    = $user;
      $data['hcid']         = $hcid;
      $data['status']       = $cito;
      $data['diag_klinik']  = $r->fields['other_notes'];
      $data['order_note']   = $r->fields['notes'];
      // FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] START
      $diag_klinik = $r->fields['other_notes'];
      $order_note  = $r->fields['notes'];
      // FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] END
      $data['type_conclusion'] = $type_con;
      $data['finish_note'] = $finish_note;
			$data['is_pa']        = $is_pa;
      $sql = "SELECT * FROM $table_ins WHERE 1=2"; # perj_lab
      $rs  = $base->db->Execute($sql);
      $sqli[] = $base->db->getInsertSql($rs,$data);

      $no_urut = 1;
      $first = 1;
      $sudah_update = false;
	
      $sum_tarif = 0;
      $lpid_arr = array();
      while(!$r->EOF){
        $lpids = $r->fields['data_id'];
	$lpid_arr[] = $lpids;
        $check_tarif = "SELECT d.tarif
                                FROM laboratory_tarif d
                                WHERE d.hcid = $hcid and d.lpid = $lpids and d.fgid = $fgid
                                  AND DATE(periode_start) <= DATE('$periode_date') AND is_active IS TRUE AND tarif > 0
                                ORDER BY periode_start DESC
                                LIMIT 1";
        $harga = $base->dbGetone($check_tarif);
        $sum_tarif += $harga;

        $r->moveNext();
      }

			$r->moveFirst();

      while( !$r->EOF )
      {

        $lpid = $r->fields['data_id'];
        $qty  = $r->fields['qty'];
        $cito = $r->fields['cito'];
        $ppid = $r->fields['ppid'];
        if($ppid=='') $ppid = 0;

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
	 $arr_harga = array();
                $arr_harga[$lpid] = $harga;        
        # kalau masih nol, gagal input
        if( ($harga == null) || ($harga < 1) )
          die(json_encode(array('success'=>false, 'msg'=>'BELUM ADA TARIF untuk tindakan : ' . $tdkname)));

        $sql_nn = "SELECT tipe_hasil FROM laboratory_param WHERE lpid = $lpid";
        $rs_nn = $base->db->Execute($sql_nn);
 
        for ( $i = 1; $i <= $qty; $i++ )
        {
          $nreff_p = explode('::',$this->_get_nilai_normal2($base, $regpid, $lpid, $sql_nn->fields['tipe_hasil'], ''));
          $nilai_normal_p = $nreff_p[2];
          $note_nnormal_p = $nreff_p[4];
/*
	  if(intval($arr_harga[$lpid]) > 150000){
                $locid = $locid_bapak;
            }else{
                if($first == 1 AND $cek_jml > 1){
					$first = 2;
					$locid  = $base->dbGetone("SELECT NEXTVAL('laboratory_order_chem_locid_seq') AS maks");
					$locid_anak = $locid;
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
					$sql = "SELECT * FROM $table_ins WHERE 1=2";
					$rs  = $base->db->Execute($sql);

					if ( !$ext_locid )
					$sqli[] = $base->db->getInsertSql($rs,$data);

					# insert into note_patient
					$notes['locid']        = $locid;
					$notes['regpid']       = $regpid;
					$notes['pid']          = $pid;
					$notes['src']          = 'laboratorium';
					$notes['description']  = 'Order Laboratorium';
					$notes['create_id']    = $create_id; 
					$note['modify_id'	] 	 = $create_id;
					$notes['is_closed']    = 't';
					$sql = "SELECT * FROM note_patient WHERE 1=2";
					$rs  = $base->db->Execute($sql);
					$sqli[] = $base->db->getInsertSql($rs,$notes);
              	}else{
										if($harga <= 150000 && $cek_jml < 2){
							        $locid = $locid_bapak;
											$locid_anak = $locid_bapak;

										  $notes['locid']        = $locid;
			                $notes['regpid']       = $regpid;
             					$notes['pid']          = $pid;
             					$notes['src']          = 'laboratorium';
             					$notes['description']  = 'Order Laboratorium';
             					$notes['create_id']    = $create_id;
											$note['modify_id'] 		 = $create_id;
             					$notes['is_closed']    = 't';
             					$sql = "SELECT * FROM note_patient WHERE 1=2";

             					$rs  = $base->db->Execute($sql);
             					$sqli[] = $base->db->getInsertSql($rs,$notes);

							        $sudah_update = true;

      					}else{
                    $locid = $locid_anak;
                }
            }
					}
*/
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
          $data['ppid']           = $ppid;
          $sql = "SELECT * FROM $table_ins_d WHERE 1=2"; # perj_lab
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
                     
            # perj_lab
            $sqli[] = "INSERT INTO $table_ins_d(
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
              # perj_lab
              $sqli[] = "INSERT INTO $table_ins_d(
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
                # perj_lab
                $sqli[] = "INSERT INTO $table_ins_d(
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
        }

        $no_urut++;
        $r->moveNext();
      }


      # perj_lab , kalo perjanjian ga usah masukan note_patient & ubah flagging is_valid
      if ( $perj_lab->EOF )
      {
        # semua order yg dari modal order planning is_validnya false, diubah saat simpan SOAP
        $recConfirm = array();
        $note       = array();

        /* s : myTask : konfirmasi kedatangan penunjang */
        $inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");

        if ( $ifirm_id )
        {
          if ( $inp == 't' )
          {
            $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'lab_confirm_ranap_firm'"); # ranap asuransi
          }
          else
          {
            $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'lab_confirm_rajal_firm'"); # rajal asuransi
          }

          if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
          {
            $cek_konfirm = 'f';
          }
        }
        else
        {
          if ( $inp == 't' )
          {
            $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'laboratori_confirm_ranap'"); # ranap umum
          }
          else
          {
            $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'laboratori_confirm'"); # rajal umum
          }

          if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
          {
            $cek_konfirm = 't';
          }
        }


        /*if ( $ifirm_id )
        {
          $recConfirm['is_valid'] = 'f';
          $note['is_closed']      = 'f';
        }
        else
        {
          $recConfirm['is_valid'] = 't';
          $note['is_closed']      = 't';
        }*/

        /* e : myTask : konfirmasi kedatangan penunjang */

				if($is_inpatient != 't' && $ifirm_id != ''){
           /* if($ifirm_id == 1000){
              if($sum_tarif > 250000){
                $cek_konfirm = 'f';
              }else{
                $cek_konfirm = 't';
              }
            }else{*/
						// Menonaktifkan kondisi auto-confirm untuk pasien BPJS
              $cek_konfirm = 'f';
           // }
         }
				$didnya = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = $regpid");
          if($didnya == 27){
            $cek_konfirm = 't';
          }
				$ifirm_bpjs_penunjang = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_penunjang' ");
        if($ifirm_id == $ifirm_bpjs_penunjang){
					$cek_konfirm = 't';
				}
				$recConfirm['is_valid'] = ''.$cek_konfirm.'';
        $note['is_closed']      = ''.$cek_konfirm.'';

        # update is_valid laboratory_order_chem
				if($sudah_update == false){
  	      $sql = "SELECT * from laboratory_order_chem WHERE locid = $locid_bapak";
	        $rs = $base->db->Execute($sql);
        	$sqli[] = $base->db->getUpdateSql($rs,$recConfirm);
				
        	# insert into note_patient
        	$note['locid']        = $locid_bapak;
        	$note['regpid']       = $regpid;
        	$note['pid']          = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
        	$note['src']          = 'laboratorium';
        	$note['description']  = 'Order Laboratorium';
        	$note['create_id']    = $user;
					$note['modify_id'] 	  = $user;

        	$sql = "SELECT * FROM note_patient WHERE 1=2"; 
        	$rs  = $base->db->Execute($sql);
        	$sqli[] = $base->db->getInsertSql($rs,$note);
				}		
	
      }

      # $base->db->beginTrans();
/*
			if($locid_anak){
          $recConfirm['is_valid'] = 't';
          $sql = "SELECT * from laboratory_order_chem WHERE locid = $locid_anak";
          $rs = $base->db->Execute($sql);
          $sqli[] = $base->db->getUpdateSql($rs,$recConfirm);

        }
*/

      # isnert form builder FORMULIR PEMERIKSAAN PATOLOGI ANATOMI
        $alid = $base->dbGetOne("SELECT alid FROM askep_list WHERE listcode = 'LAB-FPPA-01'");
        if($alid && $is_pa == 't'){
        // FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] START
        $bahan_berasal      = !empty($lab_pa_temp_data_json['bahan_berasal'])      ? $lab_pa_temp_data_json['bahan_berasal']      : '';
        $mulai_fiksasi      = !empty($lab_pa_temp_data_json['mulai_fiksasi'])      ? $lab_pa_temp_data_json['mulai_fiksasi']      : '';
        $lokasi_jaringan    = !empty($lab_pa_temp_data_json['lokasi_sakit'])       ? $lab_pa_temp_data_json['lokasi_sakit']       : '';
        $reagen_fiksasi     = !empty($lab_pa_temp_data_json['reagen_fiksasi'])     ? $lab_pa_temp_data_json['reagen_fiksasi']     : '';
        $bahan_berasal_lain = !empty($lab_pa_temp_data_json['bahan_berasal_lain']) ? $lab_pa_temp_data_json['bahan_berasal_lain'] : '';
        $reagen_fiksasi_lain= !empty($lab_pa_temp_data_json['reagen_fiksasi_lain'])? $lab_pa_temp_data_json['reagen_fiksasi_lain']: '';
        // FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] END

	if(count($lpid_arr) > 0){
        	$tindakan_pemeriksaan = $base->dbGetOne("SELECT string_agg(lpname::text, '\n') FROM laboratory_param WHERE lpid IN (".implode(',',$lpid_arr).")");
		if(!$tindakan_pemeriksaan) $tindakan_pemeriksaan = "";
	} else $tindakan_pemeriksaan = '';

        $reg = $base->dbQuery("SELECT format_rm(p1.pid) as formatted_rm, p1.name_real as nama_pasien, p2.name_real as dpjp_name, r.no_reg, p2.pid as dpjp_id, p1.date_birth, p1.sex, if.ifirm_name, STRING_AGG(if2.ifirm_name, ', ') as penjamin_kedua
                FROM regpatient r
                JOIN person p1 ON p1.pid = r.pid
                JOIN person p2 ON p2.pid = r.doctor_id
                LEFT JOIN insurance_firm if ON if.ifirm_id = r.ifirm_id
                LEFT JOIN regpatient_insurance ri ON ri.regpid = r.regpid
                LEFT JOIN insurance_firm if2 ON if2.ifirm_id = ri.ifirm_id
                WHERE r.regpid = $regpid
                GROUP BY p1.pid, p1.name_real, p2.name_real, r.no_reg, p2.pid, p1.date_birth, p1.sex, if.ifirm_name");
        $user_login = $base->dbQuery("SELECT name_real, pid FROM person WHERE pid = $create_id");
        $data_json = array(
                'pid' => $pid,
                'alid' => $alid,
                'dpjp' => $reg->fields['dpjp_name'],
                'final' => '',
                'no_rm' => $reg->fields['formatted_rm'],
                'regnum' => $reg->fields['no_reg'],
                'regpid' => $regpid,
                'dpjp_id' => $reg->fields['dpjp_id'],
                'user_id' => $create_id,
                'tgl_lahir' => date('d-m-Y',strtotime($reg->fields['date_birth'])),
                'butuh_verif' => 'f',
                'nama_pasien' => $reg->fields['nama_pasien'],
                'bahan_berasal' => $bahan_berasal,
                'jenis_jaminan' => $reg->fields['ifirm_name'] ? $reg->fields['ifirm_name'] . ", " . $reg->fields['penjamin_kedua'] : '-',
                'jenis_kelamin' => $reg->fields['sex'] == 'm' ? 'Laki-laki' : 'Perempuan',
                'mulai_fiksasi' => $mulai_fiksasi,
                'diagnosa_klinik' => $diag_klinik,
                'keterangan_lain' => $order_note,
                'dokter_pengirim' => $user_login->fields['name_real'],
                'lokasi_jaringan' => $lokasi_jaringan,
                'reagen_fiksasi' => $reagen_fiksasi,
                'jenis_pemeriksaan' => '',
                'bahan_berasal_lain' => $bahan_berasal_lain,
                'reagen_fiksasi_lain' => $reagen_fiksasi_lain,
                'tindakan_pemeriksaan' => $tindakan_pemeriksaan,
                'tanggal_form' => date('d-m-Y'),
        );
        $data_json = json_encode($data_json,JSON_UNESCAPED_UNICODE);
        $rec_askep = array(
                'alid' => $alid,
                'locid' => $locid,
                'tanggal' => 'now()',
                'regpid' => $regpid,
                'pid' => $pid,
                'create_id' => $create_id,
                'modify_id' => $create_id,
                'data_json' => $data_json,
                'is_final' => 'f',
                'create_time' => 'now()',
                'modify_time' => 'now()',
        );
        $rs_askep = $base->dbQuery("SELECT * FROM askep_data_list WHERE 1=2");
        $sqli[] = $base->db->getInsertSql($rs_askep, $rec_askep);
        }

      # loop setiap query dan execute
      foreach($sqli as $k => $v)
      {
        $ok = $base->db->Execute($v);
        if( !$ok )
          break;
      }
	
      if($ok){
				$user_auto = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_autocharge_upj'");
				if($cek_konfirm=='t'){
                    $rs = $base->dbQuery("SELECT * FROM laboratory_order_chem_detail WHERE locid = $locid_bapak");
                    while(!$rs->EOF){
                        $sql = "UPDATE bill_patient_row
                         SET is_dijamin = 't',
                             is_fix = 0,
                             --confirm_pid = ".$this->S['userdata']->pid.",
														 confirm_pid = ".$user_auto.",
                             confirm_date = NOW()
                        WHERE bphid = 4 AND bill_id = ".$rs->fields['lodid'];
                        $sqli = $base->dbquery($sql);
                        $rs->moveNext();
                    }
                } 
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
        $this->errmsg = $base->getLang('Kesalahan Insert Order Lab.' . _clearErrorMsg($base->db->errormsg()) ); # fix_qty
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg )));
      }          
      # $base->db->commitTrans();
      $base->kcfg['soft_error'] = false;
      return true;
    }

    // jika ada perubahan di function ini, harus update juga di function sub_apiSaveOrderRad($base)
    function _insertOrderRad($base, $regpid, $ifirm_id)
    {
      //if($_SESSION['userdata']->pid==1) $base->db->debug = true;

      $user   = $this->S['userdata']->pid;
      $regpid = @intval($regpid);
			$is_inpatient           = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
      $ifirm_id               = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");

      if ( !$regpid ) die('regpid kosong (rad) '.$regpid);

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'rad' AND user_id = $user";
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

     // $romid = $base->dbGetOne("SELECT NEXTVAL('radiologi_order_mst_romid_seq')");

      $doc_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");

      # perj_lab, cek jika order adalah perjanjian
      $table_ins = 'radiologi_order_mst';
      $table_ins_d = 'radiologi_order';
      $perj_lab = $base->dbQuery("SELECT data_text FROM temp_soap_data WHERE tipe = 'RAD_PERJ' AND regpid = $regpid AND user_id = $user");
      $sampling_date = 'NOW()';
      $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $fields = '';
      $values = '';
			$dari_janji = '';
//		if($_SESSION{'userdata']->pid==1) myprint_r($perj_lab->fields[]);
			//if($_SESSION['userdata']->pid==1) myprint_r($perj_lab->fields);

			 # setup is_order
      $is_orderable = $this->is_orderable($base,$regpid);
      if( $is_orderable != 1 ){
        die(json_encode(array('success'=>false, 'msg'=>'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.')));
      }

      if ( !$perj_lab->EOF )
      {
        $table_ins = 'radiologi_order_mst_perj';

        $table_ins_d = 'radiologi_order_perj';
				$dari_janji = 't';
				$periode_date =  $perj_lab->fields['data_text'];
        # set data khusus perjanjian
        if ( $pid )
        {
          $pasien = $base->dbQuery("SELECT name_real as nama, date_birth as tgl_lahir, birth_place as tempat_lahir, addr_str1 as alamat
                                          , sex, ph_nr1 as telp, mobile_nr1 as hp
                                    FROM person WHERE pid = $pid");

          $fields = ",nama_pasien,tgl_lahir_pasien,tempat_lahir_pasien,alamat_pasien,jk_pasien,telp_pasien,hp_pasien,pid_pasien";
          $values = ",'".$pasien->fields['nama']."','".$pasien->fields['tgl_lahir']."','".$pasien->fields['tempat_lahir']."','".$pasien->fields['alamat']."','".$pasien->fields['sex']."','".$pasien->fields['telp']."','".$pasien->fields['hp']."',$pid";
        }
      }

      while ( !$r->EOF )
      {
			$romid = $base->dbGetOne("SELECT NEXTVAL('radiologi_order_mst_romid_seq')");

				if( $r->fields['doc_id'] == '' )
      {
        $sql_inst = "INSERT INTO $table_ins(romid, tgl_order, regpid, diag_klinik, perujuk_id, notes $fields)
                                             VALUES ($romid, '{$periode_date}', $regpid, '".$r->fields['other_notes']."', ".$doc_id.", '".$r->fields['notes']."' $values)";
      }
      else
      {
        $sql_inst = "INSERT INTO $table_ins(romid, tgl_order, regpid, tester_id, diag_klinik, perujuk_id, notes $fields)
                                             VALUES ($romid, '{$periode_date}', $regpid, ".$r->fields['doc_id'].", '".$r->fields['other_notes']."', ".$doc_id.", '".$r->fields['notes']."' $values)";
      }

      if($ok) $ok = $base->db->Execute($sql_inst);

      $ins_failed += (!$ok) ? 1 : 0;

        $is_notread = 'f';

        $cito = $r->fields['cito'];
          
        $qty = $r->fields['qty'];

        $ppid = $r->fields['ppid'];
        if($ppid=='') $ppid = 0;
        
        for ( $i = 1; $i <= $qty; $i++ )
        {
          if($r->fields['doc_id'] == '')
          {
            $sql = "INSERT INTO $table_ins_d(
                                  regpid, tgl_order, rsid, hcid, modify_id, create_id
                                  ,romid, is_cito, is_notread, ppid) 
                            VALUES(
                                  '$regpid', '{$periode_date}', ".$r->fields['data_id'].", ".$hcid.", $user, $user
                                  ,$romid, '$cito', '$is_notread', '$ppid')";
          }
          else
          {
            $sql = "INSERT INTO $table_ins_d(
                                  regpid,tgl_order,tester_id,rsid,hcid,modify_id,create_id
                                  ,romid,is_cito,is_notread, ppid)
                                VALUES(
                                  '$regpid', '{$periode_date}', ".$r->fields['doc_id'].", ".$r->fields['data_id'].", ".$hcid.", $user, $user
                                  ,$romid, '$cito', '$is_notread', '$ppid')";
          }

          $ok = $base->dbQuery($sql);
          if (!$ok )
          {
            $base->db->rollBackTrans();
            die( json_encode(array('success'=>false, 'msg'=>'Kesalahan insert radiologi ' . _clearErrorMsg($base->db->errormsg())))  );
          }

        }

			$data = array();

      /* s : myTask : konfirmasi kedatangan penunjang */
      $inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");
      if ( $ifirm_id )
      {
        if ( $inp == 't' )
        {
          $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_ranap_firm'"); # ranap asuransi
        }
        else
        {
          $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_rajal_firm'"); # rajal asuransi
        }

        if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
        {
          $cek_konfirm = 'f';
        }
      }
      else
      {
        if ( $inp == 't' )
        {
          $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_ranap'"); # ranap umum
        }
        else
        {
          $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'"); # rajal umum
        }

        if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
        {
          $cek_konfirm = 't';
        }
      }

			$id_group = $base->dbGetOne("SELECT rgrid FROM radiologi_setup WHERE rsid = ".$r->fields['data_id']);
      $tipe_group = $base->dbGetOne("SELECT tipe_group FROM radiologi_group WHERE rgrid = $id_group");

			if($dari_janji != 't'){	
      $q = "SELECT d.tarif_khusus as tarif
                    FROM radiologi_tarif d
                    WHERE d.rsid = ".$r->fields['data_id']." AND d.hcid = $hcid AND d.fgid = $fgid AND d.periode_start <= '$periode_date' AND d.is_active IS TRUE
                    ORDER BY d.periode_start DESC LIMIT 1";
      $harga = $base->dbGetOne($q);
      $roidnya = $base->dbGetOne("SELECT CURRVAL('radiologi_order_roid_seq') as maks_roid");
//      echo $roidnya.' - '.intval($harga);
/*        if($tipe_group == 'CT SCAN' || $tipe_group == 'MRI'){
          $cek_konfirm = $cek_konfirm;
        }else if($tipe_group == 'RADIOLOGI'){
          if(intval($harga) < 250000){
            $cek_konfirm = 't';
        }else{
            $cek_konfirm = $cek_konfirm;
          }
        }else if($tipe_group == 'USG'){
          if(intval($harga) < 500000){
            $cek_konfirm = 't';
        }else{
            $cek_konfirm = $cek_konfirm;
          }
        }
*/
      if($tipe_group == 'CT SCAN' || $tipe_group == 'MRI'){
          $cek_konfirm = $cek_konfirm;
        }else{
				// Menonaktifkan kondisi auto-confirm untuk pasien BPJS
          if($is_inpatient != 't' && $ifirm_id != ''){
           /* if($ifirm_id == 1000){
              if($harga > 250000){
                $cek_konfirm = 'f';
              }else{
                $cek_konfirm = 't';
              }
            }else{*/
              $cek_konfirm = 'f';
           // }
          }
        }

			$didnya = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = $regpid");
          if($didnya == 27){
            $cek_konfirm = 't';
          }

			$ifirm_bpjs_penunjang = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_penunjang' ");
      if($ifirm_id == $ifirm_bpjs_penunjang){
      	$cek_konfirm = 't';
      }

      $ok = $base->dbQuery("UPDATE radiologi_order_mst SET is_valid = '".$cek_konfirm."' WHERE romid = $romid");
      $data['is_closed'] = ''.strtolower($cek_konfirm).'';
      /* e : myTask : konfirmasi kedatangan penunjang */
			if(strtolower($cek_konfirm) == 't' && $ifirm_id == 1000){
						$user_auto = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_autocharge_upj'");
            $ok = $base->dbQuery("UPDATE bill_patient_row
                         SET is_dijamin = 't',
                             is_fix = 0,
                             --confirm_pid = ".$this->S['userdata']->pid.",
														 confirm_pid = ".$user_auto.",
                             confirm_date = NOW()
                        WHERE bphid = 5 AND bill_id = ".$roidnya);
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
	}

 							

        $r->moveNext();
      }

     
      if( !$ok || $base->db->debug )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'DEBUG ERROR : ' . _clearErrorMsg($base->db->errormsg()) )));
      } 

      # $base->db->commitTrans();

      # $base->kcfg['soft_error'] = false;
      
      return true;
    }

    function _insertOrderRdt($base, $regpid, $ifirm_id)
    {
      //if($_SESSION['userdata']->pid==1) $base->db->debug = true;

      $user         = $this->S['userdata']->pid;
      $regpid       = @intval($regpid);

      $get_reg_data = $base->dbQuery("SELECT * FROM regpatient WHERE regpid = $regpid");

			$is_inpatient = $get_reg_data->fields['is_inpatient'];
      $ifirm_id     = $get_reg_data->fields['ifirm_id'];
      $pid        = $get_reg_data->fields['pid'];      

      if ( !$regpid ) die('regpid kosong (radiotherapy) '.$regpid);

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'rdt' AND user_id = $user";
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

     // $romid = $base->dbGetOne("SELECT NEXTVAL('radiologi_order_mst_romid_seq')");

      $doc_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");

      # perj_lab, cek jika order adalah perjanjian
      $table_ins = 'radio_therapy_order_mst';
      $table_ins_d = 'radio_therapy_order';
      $perj_lab = $base->dbQuery("SELECT data_text FROM temp_soap_data WHERE tipe = 'rdt' AND regpid = $regpid AND user_id = $user");
      $sampling_date = 'NOW()';
      $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $fields = '';
      $values = '';
			$dari_janji = '';
      
    

      while ( !$r->EOF )
      {
			$rtomid = $base->dbGetOne("SELECT NEXTVAL('radio_therapy_order_mst_rtomid_seq')");

				if( $r->fields['doc_id'] == '' )
      {
        $sql_inst = "INSERT INTO $table_ins(rtomid, tgl_order, regpid, diag_klinik, perujuk_id, notes $fields)
                                             VALUES ($rtomid, '{$periode_date}', $regpid, '".$r->fields['other_notes']."', ".$doc_id.", '".$r->fields['notes']."' $values)";
      }
      else
      {
        $sql_inst = "INSERT INTO $table_ins(rtomid, tgl_order, regpid, tester_id, diag_klinik, perujuk_id, notes $fields)
                                             VALUES ($rtomid, '{$periode_date}', $regpid, ".$r->fields['doc_id'].", '".$r->fields['other_notes']."', ".$doc_id.", '".$r->fields['notes']."' $values)";
      }

      if($ok) $ok = $base->db->Execute($sql_inst);

      $ins_failed += (!$ok) ? 1 : 0;

        $is_notread = 'f';

        $cito = $r->fields['cito'];
          
        $qty = $r->fields['qty'];

        $ppid = $r->fields['ppid'];
        if($ppid=='') $ppid = 0;
        
        for ( $i = 1; $i <= $qty; $i++ )
        {

          $radiotherapy_ke = $this->get_radiotherapy_ke($base,$pid,$r->fields['data_id']);

          if($r->fields['doc_id'] == '')
          {
          
            $sql = "INSERT INTO $table_ins_d(
                                  regpid, tgl_order, rtsid, hcid, modify_id, create_id
                                  ,rtomid, is_cito, is_notread, ppid, radiotherapy_ke) 
                            VALUES(
                                  '$regpid', '{$periode_date}', ".$r->fields['data_id'].", ".$hcid.", $user, $user
                                  ,$rtomid, '$cito', '$is_notread', '$ppid', $radiotherapy_ke)";
          }
          else
          {
            $sql = "INSERT INTO $table_ins_d(
                                  regpid,tgl_order,tester_id,rtsid,hcid,modify_id,create_id
                                  ,rtomid,is_cito,is_notread, ppid, radiotherapy_ke )
                                VALUES(
                                  '$regpid', '{$periode_date}', ".$r->fields['doc_id'].", ".$r->fields['data_id'].", ".$hcid.", $user, $user
                                  ,$rtomid, '$cito', '$is_notread', '$ppid', $radiotherapy_ke)";
          }

          $ok = $base->dbQuery($sql);
          if (!$ok )
          {
            $base->db->rollBackTrans();
            die( json_encode(array('success'=>false, 'msg'=>'Kesalahan insert radiotherapy ' . _clearErrorMsg($base->db->errormsg())))  );
          }

        }

			$data = array();

      /* s : myTask : konfirmasi kedatangan penunjang */
      $inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");
      if ( $ifirm_id )
      {
        if ( $inp == 't' )
        {
          $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_ranap_firm'"); # ranap asuransi
        }
        else
        {
          $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_rajal_firm'"); # rajal asuransi
        }

        if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
        {
          $cek_konfirm = 'f';
        }
      }
      else
      {
        if ( $inp == 't' )
        {
          $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_ranap'"); # ranap umum
        }
        else
        {
          $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'"); # rajal umum
        }

        if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
        {
          $cek_konfirm = 't';
        }
      }

			$id_group = $base->dbGetOne("SELECT rtgrid FROM radio_therapy_setup WHERE rtsid = ".$r->fields['data_id']);
      $tipe_group = $base->dbGetOne("SELECT tipe_group FROM radio_therapy_group WHERE rtgrid = $id_group");

			if($dari_janji != 't'){	
      $q = "SELECT d.tarif_khusus as tarif
                    FROM radio_therapy_tarif d
                    WHERE d.rtsid = ".$r->fields['data_id']." AND d.hcid = $hcid AND d.fgid = $fgid AND d.periode_start <= '$periode_date' 
                    ORDER BY d.periode_start DESC LIMIT 1";
      $harga = $base->dbGetOne($q);
      $roidnya = $base->dbGetOne("SELECT CURRVAL('radio_therapy_order_rtoid_seq') as maks_roid");

      if($tipe_group == 'CT SCAN' || $tipe_group == 'MRI'){
          $cek_konfirm = $cek_konfirm;
        }else{

          if($is_inpatient != 't' && $ifirm_id != ''){
              $cek_konfirm = 'f';
          }
        }
			
      $ok = $base->dbQuery("UPDATE radio_therapy_order_mst SET is_valid = '".$cek_konfirm."' WHERE rtomid = $rtomid");
      $data['is_closed'] = ''.strtolower($cek_konfirm).'';
      
			if(strtolower($cek_konfirm) == 't' && $ifirm_id == 1000){
						$user_auto = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_autocharge_upj'");
            $ok = $base->dbQuery("UPDATE bill_patient_row
                         SET is_dijamin = 't',
                             is_fix = 0,
                             --confirm_pid = ".$this->S['userdata']->pid.",
														 confirm_pid = ".$user_auto.",
                             confirm_date = NOW()
                        WHERE bphid = 53 AND bill_id = ".$roidnya);
        }
		
      # insert into note_patient
      $data['pid']          = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $data['create_id']    = $data['modify_id'] = $this->S['userdata']->pid;
      $data['src']          = 'Radiotherapy';
      $data['description']  = 'Radiotherapy Test Order';
      $data['regpid']       = $regpid;
      $data['romid']        = $romid;

      $sql = 'SELECT * FROM note_patient WHERE 1=2';
      $rs  = $base->db->Execute($sql);
      $sql = $base->db->getInsertSql($rs, $data);
		
			if($ok) $ok = $base->dbQuery($sql);
	}

 							

        $r->moveNext();
      }

     
      if( !$ok || $base->db->debug )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'DEBUG ERROR : ' . _clearErrorMsg($base->db->errormsg()) )));
      } 

      # $base->db->commitTrans();

      # $base->kcfg['soft_error'] = false;
      
      return true;
    }


    function get_radiotherapy_ke($base, $pid, $rtsid) {
    $sql = "WITH patient_orders AS (
            SELECT rto.radiotherapy_ke, rto.is_closed
            FROM radio_therapy_order rto
            JOIN regpatient rp ON rto.regpid = rp.regpid
            WHERE rp.pid = $pid
              AND rto.rtsid = $rtsid
        ),
        last_order AS (
            SELECT *
            FROM patient_orders
            ORDER BY radiotherapy_ke DESC
            LIMIT 1
        )
        SELECT
            CASE
                WHEN last_order.is_closed = TRUE THEN 1
                ELSE last_order.radiotherapy_ke + 1
            END AS next_radiotherapy_ke
        FROM last_order
    ";

    $result = $base->dbquery($sql);    
    // Jika tidak ada order sebelumnya, maka mulai dari 1
    return isset($result->fields['next_radiotherapy_ke']) ? (int)$result->fields['next_radiotherapy_ke'] : 1;
}

    function _insertOrderPaketRdt($base, $regpid, $ifirm_id)
    {
     // if($_SESSION['userdata']->pid==1) $base->db->debug = true;

      $user         = $this->S['userdata']->pid;
      $regpid       = @intval($regpid);

      $rs_reg = $base->dbquery("SELECT * 
									FROM regpatient a 
									WHERE a.regpid = ".$this->get_var('regpid'));

			$is_inpatient = $rs_reg->fields['is_inpatient']; 
      $ifirm_id     = $rs_reg->fields['ifirm_id']; 

      if ( !$regpid ) die('regpid kosong (paket radiotherapy) '.$regpid);

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'RDT_PERJ' AND user_id = $user";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        return true;

      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      $fgid   = $this->get_patient_fgid($base, $regpid);
		  
      if ( !$fgid ) die('fgid kosong');
      
      $periode_date  = $this->_get_tanggal_periode_tarif($base, $regpid, 'now()');

      $ok = true;
      $base->kcfg['soft_error'] = true;
 
      $doc_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");

      $perj_rdt = $base->dbQuery("SELECT * FROM temp_soap_data WHERE tipe = 'RDT_PERJ' AND regpid = $regpid AND user_id = $user");
      $sampling_date = 'NOW()';
      $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $fields = '';
      $values = '';
			$dari_janji = '';
      
      if ( !$perj_rdt->EOF )
      {
	      $add_prid = $perj_rdt->fields['data_id'];

	$cek_rdt_berjalan = $base->dbgetone("SELECT count(ppkid) FROM paket_pasien_kunjungan ppk 
						JOIN paket_rawat pr ON pr.prid = ppk.prid AND pr.is_paket_radiotherapy = 't' 
						WHERE 
							pid = ".$pid." 
							AND prid <> ".$add_prid." AND status = 0");
	if($cek_rdt_berjalan > 0){
		     die(json_encode(array('success'=>false, 'msg'=>'Paket radioterapi tidak bisa disimpan, ada paket radioterapi lain yang sedang berjalan')));
	} 

        
        $cek_lanjutan_sudah_ada = $base->dbgetone("SELECT count(pppid)  from paket_pasien_perjanjian WHERE pid = ".$pid." AND prid = ".$add_prid." AND status = 0");
        if ( $cek_lanjutan_sudah_ada  > 0){
          $update_lanjutan_paketnya = $base->dbquery("UPDATE paket_pasien_perjanjian SET tgl_register_paket = '".$perj_rdt->fields['data_text']."' WHERE pid = ".$pid." AND prid = ".$add_prid." AND status = 0");
        } else {
	      				
        if ( $pid )
        {
          $pasien = $base->dbQuery("SELECT name_real as nama, date_birth as tgl_lahir, birth_place as tempat_lahir, addr_str1 as alamat,
							sex, ph_nr1 as telp, mobile_nr1 as hp
						FROM person WHERE pid = $pid");

          $fields = ", nama_pasien, tgl_lahir_pasien, tempat_lahir_pasien, alamat_pasien, jk_pasien, telp_pasien, hp_pasien, pid_pasien";
          $values = ", '{$pasien->fields['nama']}', '{$pasien->fields['tgl_lahir']}', '{$pasien->fields['tempat_lahir']}', '{$pasien->fields['alamat']}', '{$pasien->fields['sex']}', '{$pasien->fields['telp']}', '{$pasien->fields['hp']}', {$pid}";
      
        }


		    $add_hcid = 0;
						
		    $pid			= $rs_reg->fields['pid'];		  
		
		    $rs_paket = $base->dbquery('SELECT *, COALESCE(paket_nama_bill,paket_nama) as nama_paket
									FROM paket_rawat 
									WHERE                   
                  prid = '.$add_prid);	
		    $text_for_bill		= $rs_paket->fields['nama_paket'];	
		    $coaid_in			= $rs_paket->fields['coaid'];
		    $coaid_out			= $rs_paket->fields['coaid_out'];
		    $is_paket_kunjungan = $rs_paket->fields['is_paket_kunjungan'];
		    $jumlah_kunjungan 	= $rs_paket->fields['jumlah_paket_kunjungan'];

		    $sql = "SELECT tarif
				FROM paket_tarif 
				WHERE prid=".$add_prid." AND hcid=".$add_hcid." AND fgid= ".$fgid;
		    $rs_tarif = $base->dbQuery($sql);
		    $tarif = $rs_tarif->fields['tarif'];
				
		    if($tarif == '' || $tarif == 0)
		    {
			    die("<script language='javascript'>
					  alert('Gagal menyimpan. Belum ada tarif untuk paket ini.');
					  window.location.replace('?mod=kasir_paket_detail&cmd=daftar_paket_pasien&regpid=".$regpid."&".MYSID."');
				    </script>");
		    }
		
		    if($is_paket_kunjungan=='t')
		    {
			    // jika paket kunjungan masukkan ke paket_pasien perjanjian
			    $ppkid = $base->dbgetone("SELECT nextval('paket_pasien_perjanjian_pppid_seq')");
			    // var_dump($ppkid);die();
			    $rec_kunj = array();
			    $rec_kunj['pppid'] 		= $ppkid;
			    $rec_kunj['prid'] 		= $add_prid;
			    $rec_kunj['pid'] 		= $pid;
			    $rec_kunj['status'] 	= 0;
			    $rec_kunj['regpid'] 	= $regpid;
			    $rec_kunj['tgl_register_paket'] = $perj_rdt->fields['data_text'];
			    $rec_kunj['create_id'] 	= $this->S['userdata']->pid;
			    $rec_kunj['modify_id'] 	= $this->S['userdata']->pid;
			    $rec_kunj['hcid'] 		= $add_hcid;
			    $rec_kunj['ifirm_id'] 	= $ifirm_id;
			    $rec_kunj['tarif'] 		= $tarif;
			    $rec_kunj['jumlah_kunjungan'] = $jumlah_kunjungan;

			    $rs_kunj   = $base->dbquery("SELECT * FROM paket_pasien_perjanjian WHERE 1=2");

			    $sqli = $base->db->getInsertSql($rs_kunj, $rec_kunj);

			    $ok = $base->dbquery($sqli);
		    }
		    else
		    {
			    $ppkid = 'null';
		    }

		    // insert ke paket pasien
		    /*$new_ppid = $base->dbgetone("SELECT nextval('paket_pasien_ppid_seq')");
		
		    $rec = array();
		    $rec['ppid']			= $new_ppid;
		    $rec['regpid']			= $regpid;
		    $rec['prid']			= $add_prid;
		    $rec['text_for_bill']	= $text_for_bill;
		    $rec['create_id']		= $_SESSION['userdata']->pid;
		    $rec['modify_id']		= $_SESSION['userdata']->pid;
		    $rec['hcid']			= $add_hcid;
		    $rec['amount']			= $tarif;
		    $rec['ppkid']			= $ppkid;
		
		    $sql = "SELECT * FROM paket_pasien WHERE 1=2";
		    $rs = $base->dbquery($sql);
		    $sqli = $base->db->getInsertSQL($rs,$rec); 
		
		    $ok = $base->dbquery($sqli);
		
		    // insert ke bill_patient_row		
		    $rec_p = array();
		    $rec_p['regpid'] 		= $regpid;
		    $rec_p['bphid'] 		= 31;
		    $rec_p['bill_id'] 		= $new_ppid;
		    $rec_p['coaid'] 		= ($is_inpatient=='t') ? $coaid_in : $coaid_out;
		    $rec_p['amount'] 		= $tarif;
		    $rec_p['potongan']		= 0;
		    $rec_p['real_amount'] 	= $tarif;
		    $rec_p['sales_rs'] 		= $tarif;
		    $rec_p['sales_rs_orig'] = $tarif;
		    $rec_p['numcount'] 		= 1;
		    $rec_p['title'] 		= 'Paket Rawat';
		    $rec_p['description'] 	= $text_for_bill;
		    $rec_p['modify_id'] 	= $_SESSION['userdata']->pid;
		    $rec_p['create_id'] 	= $_SESSION['userdata']->pid;		
		    $rec_p['ifirm_id'] 		= $ifirm_id;
		    $rec_p['fgid'] 			= $fgid;
		    $rec_p['paket_id'] 		= $add_prid;
		    $rec_p['base_id'] 		= $add_prid;

		    $sql = "SELECT * FROM bill_patient_row WHERE 1=2";
		    $rs  = $base->dbQuery($sql);
		    $sql_i = $base->db->getInsertSql($rs, $rec_p);
		    $ok  = $base->dbQuery($sql_i);
		     */
        				
        $r->moveNext();
      }
    }

     
      if( !$ok || $base->db->debug )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'DEBUG ERROR : ' . _clearErrorMsg($base->db->errormsg()) )));
      }  
      # $base->db->commitTrans();

      # $base->kcfg['soft_error'] = false;
      
      return true;
    }

    // jika ada perubahan di function ini, harus update juga di function sub_apiSaveTindakan($base)
    function _insertTindakan($base, $regpid, $ifirm_id)
    {
      //if ($this->S['userdata']->pid == 1) $base->db->debug = true;

      if ( !$regpid ) die('regpid kosong (tdk) ' . $regpid);

      $pid  = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $user = $this->S['userdata']->pid;

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND (tipe = 'tdk' OR lower(tipe) IN (SELECT lower(x.dept_code) FROM department x WHERE x.dept_type='1' AND x.is_dept_list='3')) AND user_id = $user";
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        return true;

      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      $kebtid = $this->get_var('kebtid','1');
      $foc    = $this->get_var('foc', 'n');
      $foc    = ($kebtid == '2') ? 'n' : 'n';

      $regsql = "SELECT current_dept_nr, to_char(reg_date,'dd-mm-yyyy hh:mi') as regdet, reg_date, is_phone_call, plid
                 FROM regpatient
                 WHERE regpid = $regpid";
      $regres = $base->dbQuery($regsql);
      $mydid      = $regres->fields['current_dept_nr'];
      $reg_date   = $regres->fields['regdet'];
      $tgl_reg_db = $regres->fields['reg_date'];
      $oncall     = $regres->fields['is_phone_call'];
      $myplid     = $regres->fields['plid']; // FT-227527-TC92142-Discount_Bertingkat[AI]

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
      $record['disc_type']          = $this->get_var('disc_type');

      if( $oncall == 't' )
      {
        $oncall_persen = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'oncall_konsul_percen'");
        if($oncall_persen=='') $oncall_persen = 0;
        $record['is_oncall']                  = 't';
        $record['persentase_penambah_tarif']  = $oncall_persen;
      }

      $sqli = array();
			$catper = ""; // tambah ke Catatan Perawat
      $sqli_radiologi = array();
      $tindakan_pos = 0;

      while ( !$r->EOF )
      {
        $doc_id = $r->fields['doc_id'];
				$perawat_id = $r->fields['perawat_id'];
        if($doc_id!=''){
            $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
        }

        if( $ttid == '' || $doc_id == 0 ) $ttid=1;

        $record['doctor_id']  = ($doc_id == '')? 0 : $doc_id;
        $record['ptiid']      = $r->fields['data_id'];
        $record['jumlah']     = $r->fields['qty'];
        $record['did']        = $r->fields['did'];
        $record['ppid']       = $r->fields['ppid'];
        $record['perawat_id'] = $perawat_id;
        $record['notes']      = $r->fields['notes'];
        
        $record['is_disc']      = $r->fields['is_disc'];
        $record['disc_value']   = $r->fields['disc_value'];
        $record['disc_type']   = $r->fields['disc_type'];

        $tdkname = $base->dbGetOne('SELECT tdkname FROM poly_tdk_list WHERE ptiid = '.$r->fields['data_id']);
 				$catper .= "- " . $tdkname . "\n"; // tambah ke Catatan Perawat

        $is_rad = $base->dbGetOne('SELECT is_rad FROM poly_tdk_list WHERE ptiid = '.$r->fields['data_id']);
        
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
        if( ($tarifnya == null) || ($tarifnya < 1) ) {
          $tipe_tarif = $base->dbGetOne("SELECT ttname FROM tariff_type WHERE ttid = $ttid");
          $class_name = $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid = $hcid");
                    die(json_encode(array('success'=>false, 'msg'=>'BELUM ADA TARIF untuk tindakan : '.$tdkname.', Tarif Dokter : ' . $tipe_tarif . ', Kelas ' . $class_name)));
        }
         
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

        // FT-227527-TC92142-Discount_Bertingkat[AI] START
        // cek promo utk tindakan baru ini sebelum insert, pakai tarif per-unit ($tarifnya) sbg acuan price
        if ($record['disc_type'] == 'f' && $record['is_disc'] == 't' && $this->_isPromoEligible($base, $myplid, $r->fields['did'], $r->fields['data_id'], $tarifnya))
          $record['disc_type'] = 'c';
        // FT-227527-TC92142-Discount_Bertingkat[AI] END

        $sqli[] = $base->db->getInsertSQL($rs,$record);

        if($is_rad == 't')
        {
          // Simpan data radiologi untuk diproses setelah insert patient_tindakan
          $rad_data = array(
            'ptiid' => $r->fields['data_id'],
            'tdkname' => $tdkname,
            'qty' => $r->fields['qty'],
            'ppid' => $r->fields['ppid'],
            'doctor_id' => ($doc_id == '')? 0 : $doc_id,
            'notes' => $r->fields['notes'],
            'did' => $r->fields['did'],
	    'ptid_pos'  => $tindakan_pos
          );
          $sqli_radiologi[] = $rad_data;
        }

	$tindakan_pos++;
        $r->moveNext();
      }
				$ifirm_bpjs_penunjang = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_penunjang' ");
        if($ifirm_id == $ifirm_bpjs_penunjang){
          $cek_konfirm = 't';
        }	

        # if ( $ifirm_id == 0 || $ifirm_id == '' )
        if ( $cek_konfirm == 't' )
        /* e : myTask : konfirmasi kedatangan penunjang */
        {
          $curr_ptid = $record['ptid'];
	}
          // tindakan_hemodialisa, sub_medical_treatment_confirm
          //LoadClass('modules.person.patient.tindakan_hemodialisa');
          // $cf = new medical_treatment_confirm($base,$curr_ptid,$newregpid,$pid,$newjmid);
          //$konfirm = new tindakan_hemodialisa($base,'_dummy');

			//B: tambah ke Catatan Perawat
      $is_perawat = $this->_is_perawat($base, $this->S['userdata']->pid) == 't' ? 1 : 0;
			if (!empty($catper) && !empty($perawat_id) && ($is_perawat || $this->S['userdata']->is_admin)) {
				$rec = array();
				$rec['regpid'] = $regpid;
				$rec['diag_date'] = $rec['referrer_diag_date'] = 'now()';
				$rec['modify_id'] = $rec['create_id'] = $_SESSION['userdata']->pid;
				$rec['status_resep'] = 'f';
				$rec['doctor_id']	  = ($is_perawat) ? $this->S['userdata']->pid : $perawat_id;
				$rec['is_perawat'] = 't';
				$rec['diagnosa'] = trim($catper);

				$sql = "select * from ops_diagnosa where 1=2";
				$rs = $base->dbQuery($sql);
				$sqli[] = $base->db->getInsertSql($rs, $rec);
			}
			//E: tambah ke Catatan Perawat

      # $base->kcfg['soft_error'] = false;
      # $base->db->beginTrans();

      $rs = TRUE;
      $ptid_arr = array();
      foreach( $sqli as $x => $y )
      {
        $rs = $base->db->Execute($y);
        if ( strpos(strtolower($y), 'insert into patient_tindakan') !== false && $rs )
        {
          $ptid = $base->dbGetOne("SELECT CURRVAL('patient_tindakan_ptid_seq') as newest_ptid");
          if ( $ptid ) {
            $ptid_arr[] = $ptid;  // Simpan ptid untuk referensi radiologi
          }
        }

        if( !$rs ) break;
      }

      if( $rs && !empty($sqli_radiologi) )
      {
        foreach($sqli_radiologi as $idx => $rad_item)
        {
	  $ptid = isset($ptid_arr[$rad_item['ptid_pos']]) ? $ptid_arr[$rad_item['ptid_pos']] : null;
          
          if( $ptid )
          {
            // Ambil data yang diperlukan untuk radiologi
            $tgl_o = date('Y-m-d H:i:s');
            $vrom = $base->dbGetOne("SELECT NEXTVAL('radiologi_order_mst_romid_seq')");
            $doc_id_rad = $rad_item['doctor_id'];
            if($doc_id_rad == '') $doc_id_rad = 'NULL';
            
            // Insert ke radiologi_order_mst dengan no_photo = ptid
            $sql_rad = "INSERT INTO radiologi_order_mst(romid, tgl_order, regpid, diag_klinik, tester_id, perujuk_id, no_photo, notes, source)
                        VALUES ({$vrom}, '{$tgl_o}', {$regpid}, '{$rad_item['notes']}', {$doc_id_rad}, {$doc_id_rad}, {$ptid}, '{$rad_item['tdkname']}', 'tindakan')";
            
            $rs = $base->db->Execute($sql_rad);
            
            if( !$rs ) {
              $this->errmsg = $base->getLang('Kesalahan Insert Radiologi. ' . _clearErrorMsg($base->db->errormsg()) );
              break;
            }
            
          }
        }
      }
        
      if( $base->db->debug == true )
      {
        $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'DEBUG' ))); # fix_qty
      }

      # error_reporting('E_ALL');
          
      if (!$rs)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert Tindakan.' . _clearErrorMsg($base->db->errormsg()) );
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=> $this->errmsg))); # fix_qty
      }
      
      # $base->db->commitTrans();       
      # $base->kcfg['soft_error'] = false;
      return true;
    }

    // jika ada perubahan di function ini, harus update juga di function sub_apiSaveEquipment($base)
    function _insertEquipment($base, $regpid, $ifirm_id)
    {

      # $base->db->debug = true;

      if ( !$regpid ) die('regpid kosong (equ) ' . $regpid);

      $pid  = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $user = $this->S['userdata']->pid;

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'equ' AND user_id = $user";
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
      if($doc_id!=''){
          $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
      }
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
        $record['ppid']  = $r->fields['ppid'];          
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
          die(json_encode(array('success'=>false, 'msg'=>'BELUM ADA TARIF untuk pemakaian alat : '.$longname)));
         
        $record['etid'] = $etid_new;        
        
        $sqli[] = $base->db->getInsertSQL($rs,$record);

        $r->moveNext();
      }

      # $base->kcfg['soft_error'] = false;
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
        die(json_encode(array('success'=>false, 'msg'=>'DEBUG')));
      }
          
      if ($rs == false)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert Equipment.' . $base->db->errormsg());
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      
      # $base->db->commitTrans();       
      # $base->kcfg['soft_error'] = false;
      return true;
    }

    // jika ada perubahan di function ini, harus update juga di function sub_apiSaveOrderHemo($base)
    function _insertOrderHemo($base, $regpid, $ifirm_id)
    {

      // if ($base->db->debug = true) $base->db->debug = true;

      if ( !$regpid ) die('regpid kosong (hemo) ' . $regpid);

      $pid  = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $user = $this->S['userdata']->pid;

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'hemo' AND user_id = $user";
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
      if($doc_id!=''){
          $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
      }
      if( $ttid == '' || $doc_id == 0 ) $ttid=1;
      
      # setup is_order
      $is_orderable = $this->is_orderable($base,$regpid);
      if( $is_orderable != 1 )
        die(json_encode(array('success'=>false, 'msg'=>'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.')));

      $tm = date('Y-m-d H:i',time());

      # $base->kcfg['soft_error'] = true;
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
        $record['notes']       = $r->fields['notes'];
        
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
        $record['ppid'] = $r->fields['ppid'];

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
          die(json_encode(array('success'=>false, 'msg'=>'BELUM ADA TARIF untuk hemodialisa : '.$tdkname)));

				$last_hemo = $base->dbGetOne("SELECT MAX(hemodialisa_ke)+1 FROM hemodialisa_tindakan_list WHERE regpid IN (SELECT regpid FROM regpatient WHERE pid = $pid) ");
		    if(!$last_hemo)$last_hemo = 1;

        $record['ptid']            = $base->dbGetOne("SELECT NEXTVAL('hemodialisa_tindakan_list_ptid_seq')");
        $record['pttid']           = $pttid_new;
        $record['tgl_tindakan']    = $tm;
        $record['hemodialisa_ke']     = $last_hemo;
        $record['ptiid']           = $ptiid;  
        $record['doctor_id']       = $doc_id;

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

        /* s : myTask : konfirmasi kedatangan penunjang */
        $inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");
        if ( $ifirm_id )
        {
          if ( $inp == 't' )
          {
            $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'hemo_confirm_ranap_firm'"); # ranap asuransi
          }
          else
          {
            $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'hemo_confirm_rajal_firm'"); # rajal asuransi
          }

          if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
          {
            $cek_konfirm = 'f';
          }
        }
        else
        {
          if ( $inp == 't' )
          {
            $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'hemo_confirm_ranap'"); # ranap umum
          }
          else
          {
            $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'hemo_confirm_rajal'"); # rajal umum
          }

          if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
          {
            $cek_konfirm = 't';
          }
        }

        # if ( $ifirm_id == 0 || $ifirm_id == '' )
        if ( $cek_konfirm == 't' )
        /* e : myTask : konfirmasi kedatangan penunjang */
				$ifirm_bpjs_penunjang = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_penunjang' ");
      	if($ifirm_id == $ifirm_bpjs_penunjang){
        	$cek_konfirm = 't';
      	}

        if ($cek_konfirm == 't')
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
        die(json_encode(array('success'=>false, 'msg'=>'DEBUG')));
      }
          
      if ($ok == false)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert Hemo.' . $base->db->errormsg());
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      
      # $base->db->commitTrans();       
      # $base->kcfg['soft_error'] = false;
      return true;
    }

    // jika ada perubahan di function ini, harus update juga di function sub_apiSaveOrderRehab($base)
    function _insertOrderRehab($base, $regpid, $ifirm_id)
    {

			// if($_SESSION['userdata']->pid==1) $base->db->debug = true;
      if ( !$regpid ) die(json_encode(array('success'=>false, 'msg'=>'regpid kosong')));

      $pid  = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $user = $this->S['userdata']->pid;

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'rhb' AND user_id = $user";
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
      if($doc_id!=''){     
        $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
      }
      if( $ttid == '' || $doc_id == 0 ) $ttid=1;
      
      # setup is_order
      $is_orderable = $this->is_orderable($base,$regpid);
      if( $is_orderable != 1 )
        die(json_encode(array('success'=>false, 'msg'=>'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.')));

      $tm = date('Y-m-d H:i',time());

      # $base->kcfg['soft_error'] = true;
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
      $record['diagnosa']    = $r->fields['other_notes'];
      $record['notes']       = $r->fields['notes'];
      $record['consul_ordered'] = $r->fields['data_text'];
      
      $sql  = "SELECT * FROM rehab_jangmed_order WHERE jmid = -1";
      $rs   = $base->dbquery($sql);
      $sqli = $base->db->getInsertSql($rs,$record);
      $ok = $base->dbquery($sqli);

      

      $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);

      $sql = "SELECT * FROM rehab_medik_tindakan_list WHERE 1=2";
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
          die(json_encode(array('success'=>false, 'msg'=>'BELUM ADA TARIF untuk rehab medik : '.$tdkname)));

        $record['ptid']            = $base->dbGetOne("SELECT NEXTVAL('rehab_medik_tindakan_list_ptid_seq')");
        $record['pttid']           = $pttid_new;
        $record['tgl_tindakan']    = $tm;
        $record['ptiid']           = $ptiid;  
				$record['doctor_id'] 			 = $doc_id;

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

				$inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");

        if ( $ifirm_id )
        {
          if ( $inp == 't' )
          {
            $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rehab_confirm_ranap_firm'"); # ranap asuransi
          }
          else
          {
            if($ifirm_id == 1000){
              $cek_konfirm = 't';
            }else{
              $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rehab_confirm_rajal_firm'"); # rajal asuransi
            }
          }

          if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
          {
            $cek_konfirm = 'f';
          }
        }
        else
        {
          if ( $inp == 't' )
          {
            $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rehab_confirm_ranap'"); # ranap umum
          }
          else
          {
            $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rehab_confirm_rajal'"); # rajal umum
          }

          if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
          {
            $cek_konfirm = 't';
          }
        }


        if ($cek_konfirm == 't')
        {
          $curr_ptid = $record['ptid'];

          // tindakan_rehab_medik, sub_medical_treatment_confirm
          //LoadClass('modules.person.patient.tindakan_rehab_medik');
          //$konfirm = new tindakan_rehab_medik($base,'_dummy');

          $desc_tindakan  = $tdkname;//$base->dbGetOne("SELECT b.tdkname FROM hemodialisa_tindakan_list a LEFT JOIN poly_tdk_list b ON a.ptiid = b.ptiid WHERE a.ptid = ".$curr_ptid);

          $this->Q['billid']        = $curr_ptid;
          $this->Q['regpid']        = $regpid;
          $this->Q['pid']           = $pid;
          $this->Q['jmid']          = $record['jmid'];
          $this->Q['is_orderable']  = 'true';
          $this->Q['desc']          = $desc_tindakan;
          $this->Q['from']          = 'patient';

          $this->sub_medical_treatment_confirm_rehab($base);
        }

        $r->moveNext();
      }
     
			if($ok){
        if($cek_konfirm == 't'){
					$user_auto = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_autocharge_upj'");
          $rs = $base->dbQuery("SELECT * FROM rehab_medik_tindakan_list WHERE jmid = ".$record['jmid']);
                    while(!$rs->EOF){
                        $sql = "UPDATE bill_patient_row
                         SET is_dijamin = 't',
                             is_fix = 0,
                             --confirm_pid = ".$this->S['userdata']->pid.",
														 confirm_pid = ".$user_auto.",
                             confirm_date = NOW()
                        WHERE bphid = 48 AND bill_id = ".$rs->fields['ptid'];
                        $sqli = $base->dbquery($sql);
                        $rs->moveNext();
                    }

        }
      } 
        
      if( $base->db->debug == true )
      {
        $base->db->rollBackTrans();
        echo"<pre>";
        print_r($record);
        die(json_encode(array('success'=>false, 'msg'=>'DEBUG')));
      }
          
      if ($ok == false)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert Rehab.' . $base->db->errormsg());
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      
      # $base->db->commitTrans();       
      #$base->kcfg['soft_error'] = false;
      return true;
    }

    // jika ada perubahan di function ini, harus update juga di function sub_apiSaveGizi($base)
    function _insertGizi($base, $regpid, $ifirm_id)
    {

      # $base->db->debug = true;

      if ( !$regpid ) die(json_encode(array('success'=>false, 'msg'=>'regpid kosong'))); 

      $user = $this->S['userdata']->pid;  

      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND tipe = 'gizi' AND user_id = $user";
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
      $rec['notes'] = $r->fields['notes'];
      $rec['regpid'] = $regpid;
      $rec['create_id'] = $user;
      $rec['hcid'] = $hcid;
      $rec['did'] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='gizi'");
      $rec['from_doctor_id'] = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid={$regpid}");

      $sqli[] = $base->db->getInsertSQL($rs, $rec);

      #$base->kcfg['soft_error'] = false;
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
        die(json_encode(array('success'=>false, 'msg'=>'DEBUG'))); 
      }
          
      if ($rs == false)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      
      # $base->db->commitTrans();       
      #$base->kcfg['soft_error'] = false;
      return true;
    }

    function _insertAlergi($base, $regpid)
    {
      // $base->db->debug = true;

      if ( !$regpid ) die(json_encode(array('success'=>false, 'msg'=>'regpid kosong'))); 

      $regpid = @intval($regpid);

      $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");

      if ( !$pid ) die(json_encode(array('success'=>false, 'msg'=>'pid kosong'))); 

      $q = "SELECT * FROM temp_soap_data WHERE tipe = 'alg' AND regpid = $regpid AND user_id = " . $_SESSION['userdata']->pid;
      $r = $base->dbQuery($q);

      if ( $r->EOF )
        return true;

      # $base->db->beginTrans();

      $ok = true;

      $obt_alergi = '';
      $ket_alergi = '';

      while ( !$r->EOF )
      {
        $palid = $base->dbGetOne("SELECT palid FROM patient_alergi WHERE data = '".$r->fields['data_text']."' AND pid = $pid");
        $data     = $r->fields['data_text'];
        
        if($data == 'Other : Tidak Ada Alergi'){
          $severity = $r->fields['qty'];
          $nor      = $r->fields['other_notes'] ? $r->fields['other_notes'] : 'NULL';
          $tipe     = strpos($r->fields['qty'], 'Other') === false ? 1 : 2;
          $entry_by = $r->fields['user_id'];

          $notes = $r->fields['notes'];

	  $data_notes = json_decode($notes, true);

	  // ubah value
	  $data_notes['code_alergi'] = '716186003';
	  $data_notes['nama_alergi'] = 'No Known Allergy';
	  $data_notes['category'] = 'Environment';
	  $data_notes['clinical']    = 'active';
	  $data_notes['verif_stat']  = 'confirmed';

	  $notes = json_encode($data_notes);

          $q = "DELETE FROM patient_alergi WHERE pid = ".$pid;
          $ok = $base->dbQuery($q);

          $q = "INSERT INTO patient_alergi(pid, regpid, data, severity, nature_of_reaction, tipe, entry_by,notes) VALUES($pid, $regpid, '$data', $severity, '$nor', $tipe, $entry_by,'$notes')";
          $ok = $base->dbQuery($q);
        }else{
          $severity = $r->fields['qty'];
          $nor      = $r->fields['other_notes'] ? $r->fields['other_notes'] : 'NULL';
          $tipe     = strpos($r->fields['qty'], 'Other') === false ? 1 : 2;
          $entry_by = $r->fields['user_id'];

          $notes = $r->fields['notes'];

          if ( !$palid ){
            $q = "INSERT INTO patient_alergi(pid, regpid, data, severity, nature_of_reaction, tipe, entry_by,notes) VALUES($pid, $regpid, '$data', $severity, '$nor', $tipe, $entry_by,'$notes')";
            $ok = $base->dbQuery($q);
          }else{
            $q = "UPDATE patient_alergi
                    SET
                    data = '$data',
                    severity = '$severity',
                    nature_of_reaction = '$nor',
                    tipe = '$tipe',
                    entry_by = '$entry_by',
                    notes = '$notes'
                  WHERE palid = ".$palid;
            $ok = $base->dbQuery($q); 
          }

        }

        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'gagal insert patient_alergi'))); 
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
            die(json_encode(array('success'=>false, 'msg'=>'gagal update general > alergi'))); 
          }
        }
        else
        {
          $q = "INSERT INTO general(regpid, alergi, obt_alergi, ket_alergi) VALUES($regpid, 't', '$obt_alergi', '$ket_alergi')";
          $ok = $base->dbQuery($q);

          if ( !$ok ){
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'gagal update general > alergi'))); 
          }
        }
      }

      # $base->db->commitTrans();
      return true;
    }

    // kalau ada perubahan di function ini, harus ikut update untuk function sub_apiSaveICD10($base)
    function _insertICD($base, $regpid)
    {
      # $base->db->debug = true;

      if ( !$regpid ) die(json_encode(array('success'=>false, 'msg'=>'regpid kosong'))); 

      $regpid = @intval($regpid);

      $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");

      if ( !$pid ) die(json_encode(array('success'=>false, 'msg'=>'pid kosong'))); 

      $q = "SELECT * FROM temp_soap_data WHERE tipe = 'icd' AND regpid = $regpid AND user_id = " . $_SESSION['userdata']->pid;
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

$sql = "SELECT * FROM patient_icd WHERE regpid = $regpid AND icdid = $icdid";
$rs  = $base->dbquery($sql);

if (!$rs || $rs->EOF) {
    // Jika tidak ditemukan, insert
    $q = "INSERT INTO patient_icd(regpid, icdid, is_utama, create_time, create_id, umur, umur_bln, umur_hari) 
          VALUES($regpid, $icdid, '$is_utama', NOW(), $user, $umur, $umur_bln, $umur_hari)";
    $ok = $base->db->Execute($q);

    if ( !$ok ) {
        $errormsg = $base->db->errormsg();
        $base->db->rollBackTrans();

        if ( strpos($errormsg, 'duplicate key value violates unique constraint "unik_regpid_id"') > 0 ) {
            $parsedMsg = getContents($errormsg, '=(', ')');
            $x_parsedMsg = explode(',', trim($parsedMsg[0]));
            $icd = $base->dbGetOne("SELECT kode || ' ' || nama FROM icd10 WHERE icdid = " . $x_parsedMsg[0]);
            $errormsg = "Diagnosa " . $icd . " sudah ada di dalam database, tidak boleh input Diagnosa yg sama dalam satu registrasi. Silakan sesuaikan kembali inputan Diagnosa pada SOAP ini untuk melanjutkan proses.";
        }

        die(json_encode(array('success'=>false, 'msg'=>"Terdapat kesalahan pada proses input Diagnosa : \n " . $errormsg)));
    }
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
            $ret .= '['.$k.']'.str_replace(array("'",'"','&quot;','<'), array('`','``','``','&lt;'), $v).'[/'.$k.']';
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
		 #if ($this->S['userdata']->pid == 1) $base->db->debug = true; # DEBUG
      # validate_token();
    
      $regpid                 = @intval($this->get_var('regpid'));
			$is_inpatient           = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
      $ifirm_id               = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");
      $tester_id              = @intval($this->get_var('tester_id'));
      #$jml                    = @intval($this->Get_Jumlah_Antri_Lab($base));
      #$num                    = $jml+1;
      $pid                    = @intval($this->get_var('pid'));
      #$no_urut                = $num;
      $create_id              = $this->S['userdata']->pid;
      
      $hcid                   = $this->get_patient_default_hcid($base, $regpid);
      //      $order_note             = $this->get_var('order_note', '');
      $order_note             = $this->get_var('klinotes', '');
      //      $sampling_date          = $this->get_var('ys').'-'.$this->get_var('ms').'-'.$this->get_var('ds') . ' ' . $this->get_var('js') . ':' . date("s");
      $tgl_perjanjian = $this->get_var('tgl_perjanjian');
      $sampling_date          = $this->get_var('tgl_sampling');
      $jam_sampling          = $this->get_var('jam_sampling');
      $tgl_order              = date('d-m-Y H:i:s');

      $table_ins = 'laboratory_order_chem';
      $table_ins_d = 'laboratory_order_chem_detail';

      if($tgl_perjanjian!='')
      {
          $table_ins = 'laboratory_order_chem_perj';
          $table_ins_d = 'laboratory_order_chem_detail_perj';

          # set data khusus perjanjian
          $pasien = $base->dbQuery("SELECT a.pid, b.name_real as nama, b.date_birth as tgl_lahir, b.birth_place as tempat_lahir, b.addr_str1 as alamat
              , sex, ph_nr1 as telp, mobile_nr1 as hp
              FROM regpatient a, person b WHERE a.pid=b.pid and a.regpid = $regpid");

          $sampling_date = (strtotime($sampling_date) < strtotime($tgl_perjanjian) ) ? $tgl_perjanjian:$sampling_date;//jika tanggal sampling kurang dari tanggal order maka tanggal sampling default ke tanggal perjanjian saja
          $data['nama_pasien']          = $pasien->fields['nama'];
          $data['tgl_lahir_pasien']     = $pasien->fields['tgl_lahir'];
          $data['tempat_lahir_pasien']  = $pasien->fields['tempat_lahir'];
          $data['alamat_pasien']        = $pasien->fields['alamat'];
          $data['jk_pasien']            = $pasien->fields['sex'];
          $data['kantor_pasien']        = '';
          $data['telp_pasien']          = $pasien->fields['telp'];
          $data['hp_pasien']            = $pasien->fields['hp'];
          $data['pid_pasien']           = $pid;
          $data['sampling_date']        = $sampling_date.' '.$jam_sampling; # perj_lab
          $data['order_date']           = $tgl_perjanjian; # perj_lab
          $data['ifirm_id']             = $ifirm_id;
      }
      else
      {
          //$data['sampling_date']  = $sampling_date.' '.$jam_sampling; //tanggal di htmlnya di komen
          $data['order_date']     = $tgl_order;
      }

      # disini tanggal sampling nya dioverride aja dengan tanggal skrg
//      $sampling_date          = date('Y-m-d H:i:s');
      //      $data['sampling_date']  = date('Y-m-d H:i');
      //SAYA KOMEN KARENA DI EDELWEIS MAH ENGGA KE TANGGAL SEKARANG

      $periode_date           = $this->_get_tanggal_periode_tarif($base, $regpid, $tgl_order);
      $lpid_arr               = $this->get_var('lpids');
      $qty_arr                = $this->get_var('qtys');
      $lgdid_arr              = $this->get_var('lgdids');
      $ppid_arr              = $this->get_var('ppids');
      $citos                  = $this->get_var('citos');
      $diag_klinik            = $this->get_var('diag_klinik');
      $ext_locid              = @intval($this->get_var('ext_locid', ''));
      $type_con               = $this->get_var('type_con','','txt');
      $finish_note            = $this->get_var('finish_note','','txt');
			$is_pa            = $this->get_var('is_pa','f');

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
	 	    $locid_bapak = $locid;
			
        $sql = "SELECT * FROM $table_ins WHERE 1=2";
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
        $data['type_conclusion'] = $type_con;
        $data['finish_note'] = $finish_note;
				$data['is_pa']			= $is_pa;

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
        $msg_double_order = "";
	$no_double = 0;
	$lpid_length = count($lpid_arr);
	$sudah_update = false;
	//echo $lpid_length;
	$first=1;
	
	$lpid_arr_cek = $lpid_arr;
  $sum_tarif = 0;
  foreach($lpid_arr_cek as $lpids){
  	$check_tarif = "SELECT d.tarif
                                FROM laboratory_tarif d
                                WHERE d.hcid = $hcid and d.lpid = $lpids and d.fgid = $fgid
                                  AND DATE(periode_start) <= DATE('$periode_date') AND is_active IS TRUE AND tarif > 0
                                ORDER BY periode_start DESC
                                LIMIT 1";
     $harga = $base->dbGetone($check_tarif);
     $sum_tarif += $harga;
  }

        foreach( $lpid_arr as $lpid )
	{
	//	echo $lpid;
          if( $qty_arr[$lpid] > 0 )
          {
            for( $qty=0; $qty < $qty_arr[$lpid]; $qty++ )
            {
              if( $lgdid_arr[$lpid] != '' )
                $val_lgdid = $lgdid_arr[$lpid];
              else
                $val_lgdid = 'null';

              $nil = $qty+1;

		$tdkname = $base->dbgetone("SELECT lpname FROM laboratory_param WHERE lpid = $lpid");

		/*
		#cek tindakan sebelumnya
		$cek_order = $base->dbgetone("select count(lodid) from laboratory_order_chem_detail a,laboratory_order_chem b where a.locid = b.locid AND b.regpid = $regpid AND a.lpid = $lpid AND date(a.create_time) = date(now())");	

    if($cek_order > 0){
        if ( $no_double == 1 ) $enter_double = "<br>";
        else $enter_double = "";
        $msg_double_order .= $enter_double.'Tindakan : '.$tdkname.' Sudah Diorder !!';
        $no_double = 1;
        //echo json_encode(array('success'=>false, 'msg'=>'Tindakan : '.$tdkname.' Sudah Diorder !!'));
    }
		*/
          
              # cek tarif lpid jika nol maka standarkan dan jika standar nol gagalkan
            
              $check_tarif = "SELECT d.tarif
                              FROM laboratory_tarif d
                              WHERE d.hcid = $hcid and d.lpid = $lpid and d.fgid = $fgid
                                AND DATE(periode_start) <= DATE('$periode_date') AND is_active IS TRUE AND tarif > 0
                              ORDER BY periode_start DESC
                              LIMIT 1";
		$harga = $base->dbGetone($check_tarif);
		$arr_harga = array();
		$arr_harga[$lpid] = $harga;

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
	   
/*	      if(intval($arr_harga[$lpid]) > 150000){
                $locid = $locid_bapak;
	      }else{ 
		      if($first == 1 AND $lpid_length > 1){

			 $first = 2;
			 $locid	 = $base->dbGetone("SELECT NEXTVAL('laboratory_order_chem_locid_seq') AS maks");
			 $locid_anak = $locid;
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
			 $sql = "SELECT * FROM $table_ins WHERE 1=2";
		         $rs  = $base->db->Execute($sql);

			 if ( !$ext_locid )
 		  	 	$sqli[] = $base->db->getInsertSql($rs,$data);

		 	 # insert into note_patient
		         $notes['locid']        = $locid;
	        	 $notes['regpid']       = $regpid;
        		 $notes['pid']          = $pid;
	        	 $notes['src']          = 'laboratorium';
        		 $notes['description']  = 'Order Laboratorium';
			 			 $notes['create_id']    = $create_id;
						 $note['modify_id'] 		= $create_id;
			 			 $notes['is_closed']    = 't';
			 			 $sql = "SELECT * FROM note_patient WHERE 1=2";
		         $rs  = $base->db->Execute($sql);
        	 	$sqli[] = $base->db->getInsertSql($rs,$notes);
		     }else{
						if($harga <= 150000 && $lpid_length < 2){
							$locid = $locid_bapak;
			  			$locid_anak = $locid_bapak;
						
							$notes['locid']        = $locid;
            	$notes['regpid']       = $regpid;
            	$notes['pid']          = $pid;
            	$notes['src']          = 'laboratorium';
            	$notes['description']  = 'Order Laboratorium';
       				$notes['create_id']    = $create_id;
							$note['modify_id'] 		 = $create_id;
       				$notes['is_closed']    = 't';
       				$sql = "SELECT * FROM note_patient WHERE 1=2";
             
							$rs  = $base->db->Execute($sql);
            	$sqli[] = $base->db->getInsertSql($rs,$notes);
	
							$sudah_update = true;

						}else{
							$locid = $locid_anak;
						}
				 }
     }

*/

// komen dulu kata kang ervil 04012024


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
              $data['ppid']           = $ppid_arr[$lpid];

              $sql = "SELECT * FROM $table_ins_d WHERE 1=2";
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
                $sqli[] = "INSERT INTO $table_ins_d(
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
                  $sqli[] = "INSERT INTO $table_ins_d(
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
                    $sqli[] = "INSERT INTO $table_ins_d(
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
        if ( !$ext_locid AND $tgl_perjanjian =='')
        {
          # semua order yg dari modal order planning is_validnya false, diubah saat simpan SOAP
          /*if ( $ifirm_id )
          {
            $recConfirm['is_valid'] = 'f';
            $note['is_closed']      = 'f';
          }
          else
          {
            $recConfirm['is_valid'] = 't';
            $note['is_closed']      = 't';
          }*/

          /* s : myTask : konfirmasi kedatangan penunjang */
          $inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");

          if ( $ifirm_id )
          {
            if ( $inp == 't' )
            {
              $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'lab_confirm_ranap_firm'"); # ranap asuransi
            }
            else
            {
              $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'lab_confirm_rajal_firm'"); # rajal asuransi
            }

            if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
            {
              $cek_konfirm = 'f';
            }
          }
          else
          {
            if ( $inp == 't' )
            {
              $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'laboratori_confirm_ranap'"); # ranap umum
            }
            else
            {
              $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'laboratori_confirm'"); # rajal umum
            }

            if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
            {
              $cek_konfirm = 't';
            }
          }

					if($is_inpatient != 't' && $ifirm_id != ''){
           // Menonaktifkan kondisi auto-confirm untuk pasien BPJS
					/* if($ifirm_id == 1000){
              if($sum_tarif > 250000){
                $cek_konfirm = 'f';
              }else{
                $cek_konfirm = 't';
              }
            }else{*/
              $cek_konfirm = 'f';
           // }
          }

					$didnya = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = $regpid");
					if($didnya == 27){
						$cek_konfirm = 't';
					}

					$ifirm_bpjs_penunjang = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_penunjang' ");
        	if($ifirm_id == $ifirm_bpjs_penunjang){
          	$cek_konfirm = 't';
        	}

          $recConfirm['is_valid'] = ''.strtolower($cek_konfirm).'';
          $note['is_closed']      = ''.strtolower($cek_konfirm).'';
          /* e : myTask : konfirmasi kedatangan penunjang */
					if($sudah_update == false){
					
          	$sql = "SELECT * from laboratory_order_chem WHERE locid = $locid_bapak";
          	$rs = $base->db->Execute($sql);
          	$sqli[] = $base->db->getUpdateSql($rs,$recConfirm);
            
						# insert into note_patient
            $note['locid']        = $locid_bapak;
            $note['regpid']       = $regpid;
            $note['pid']          = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
         	 	$note['src']          = 'laboratorium';
		        $note['description']  = 'Order Laboratorium';
    	      $note['create_id']    = $create_id;
						$note['modify_id'] 		= $create_id;

          	$sql = "SELECT * FROM note_patient WHERE 1=2"; 
          	$rs  = $base->db->Execute($sql);
          	$sqli[] = $base->db->getInsertSql($rs,$note);
		/*				if($recConfirm['is_valid'] == 't'){
              $sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
              if($sysmex_mode == 't')
              {
                $this->_write_sysmax_file($base, $locid_bapak, 'NW','modul_pasien');
              }

            }
*/

					}
    
	}

/*				if($locid_anak){
					$recConfirm['is_valid'] = 't';
					$sql = "SELECT * from laboratory_order_chem WHERE locid = $locid_anak";
          $rs = $base->db->Execute($sql);
          $sqli[] = $base->db->getUpdateSql($rs,$recConfirm);

				}
*/

	# isnert form builder FORMULIR PEMERIKSAAN PATOLOGI ANATOMI
	$alid = $base->dbGetOne("SELECT alid FROM askep_list WHERE listcode = 'LAB-FPPA-01'");
	if($alid && $is_pa == 't'){
	$bahan_berasal = $this->get_var('lab_pa_bahan_berasal');
	$mulai_fiksasi = $this->get_var('lab_pa_mulai_fiksasi');
	$lokasi_jaringan = $this->get_var('lab_pa_lokasi_sakit');
	$reagen_fiksasi = $this->get_var('lab_pa_reagen_fiksasi');
	$bahan_berasal_lain = $this->get_var('lab_pa_bahan_berasal_lain');
	$reagen_fiksasi_lain = $this->get_var('lab_pa_reagen_fiksasi_lain');

	$tindakan_pemeriksaan = $base->dbGetOne("SELECT string_agg(lpname::text, '\n') FROM laboratory_param WHERE lpid IN (".implode(',',$lpid_arr).")");
	if(!$tindakan_pemeriksaan) $tindakan_pemeriksaan = "";

	$reg = $base->dbQuery("SELECT format_rm(p1.pid) as formatted_rm, p1.name_real as nama_pasien, p2.name_real as dpjp_name, r.no_reg, p2.pid as dpjp_id, p1.date_birth, p1.sex, if.ifirm_name, STRING_AGG(if2.ifirm_name, ', ') as penjamin_kedua
		FROM regpatient r
		JOIN person p1 ON p1.pid = r.pid
		JOIN person p2 ON p2.pid = r.doctor_id
		LEFT JOIN insurance_firm if ON if.ifirm_id = r.ifirm_id
                LEFT JOIN regpatient_insurance ri ON ri.regpid = r.regpid
                LEFT JOIN insurance_firm if2 ON if2.ifirm_id = ri.ifirm_id
		WHERE r.regpid = $regpid
		GROUP BY p1.pid, p1.name_real, p2.name_real, r.no_reg, p2.pid, p1.date_birth, p1.sex, if.ifirm_name");
	$user_login = $base->dbQuery("SELECT name_real, pid FROM person WHERE pid = $create_id");
	$data_json = array(
		'pid' => $pid,
		'alid' => $alid,
		'dpjp' => $reg->fields['dpjp_name'],
		'final' => '',
		'no_rm' => $reg->fields['formatted_rm'],
		'regnum' => $reg->fields['no_reg'],
		'regpid' => $regpid,
		'dpjp_id' => $reg->fields['dpjp_id'],
		'user_id' => $create_id,
		'tgl_lahir' => date('d-m-Y',strtotime($reg->fields['date_birth'])),
		'butuh_verif' => 'f',
		'nama_pasien' => $reg->fields['nama_pasien'],
		'bahan_berasal' => $bahan_berasal,
		'jenis_jaminan' => $reg->fields['ifirm_name'] ? $reg->fields['ifirm_name'] . ", " . $reg->fields['penjamin_kedua'] : '-',
		'jenis_kelamin' => $reg->fields['sex'] == 'm' ? 'Laki-laki' : 'Perempuan',
		'mulai_fiksasi' => $mulai_fiksasi,
		'diagnosa_klinik' => $diag_klinik,
		'keterangan_lain' => $order_note,
		'dokter_pengirim' => $user_login->fields['name_real'],
		'lokasi_jaringan' => $lokasi_jaringan,
		'reagen_fiksasi' => $reagen_fiksasi,
		'jenis_pemeriksaan' => '',
		'bahan_berasal_lain' => $bahan_berasal_lain,
		'reagen_fiksasi_lain' => $reagen_fiksasi_lain,
		'tindakan_pemeriksaan' => $tindakan_pemeriksaan,
		'tanggal_form' => date('d-m-Y'),
	);
	$data_json = json_encode($data_json,JSON_UNESCAPED_UNICODE);
	$rec_askep = array(
		'alid' => $alid,
		'locid' => $locid,
		'tanggal' => 'now()',
		'regpid' => $regpid,
		'pid' => $pid,
		'create_id' => $create_id,
		'modify_id' => $create_id,
		'data_json' => $data_json,
		'is_final' => 't',
		'final_id' => $create_id,
		'final_time' => 'now()',
		'create_time' => 'now()',
		'modify_time' => 'now()',
	);
	$rs_askep = $base->dbQuery("SELECT * FROM askep_data_list WHERE 1=2");
	$sqli[] = $base->db->getInsertSql($rs_askep, $rec_askep);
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
          //die('D.E.B.U.G.');
        }
      
        if( !$ok )
        {
          $base->db->rollBackTrans();
          die("error : ".$v);
        }
        else
        {
		$base->db->commitTrans();

/*			if($locid_bapak){
				$cek_anak = $base->dbGetOne("SELECT a.locid FROM laboratory_order_chem a JOIN laboratory_order_chem_detail b ON (a.locid = b.locid) WHERE a.locid = $locid_bapak");
				//echo $locid_bapak.' - '.$cek_anak;
				if(!$cek_anak){
					//echo "tidak ada anak";
					$base->dbQuery("DELETE FROM laboratory_order_chem WHERE locid = $locid_bapak");
				}
		}
*/	
	

  	        if($ifirm_id == 1000 && $cek_konfirm=='t'){
							$user_auto = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_autocharge_upj'");
					    $rs = $base->dbQuery("SELECT * FROM laboratory_order_chem_detail WHERE locid = $locid_bapak");
		  			  while(!$rs->EOF){
				    	$sql = "UPDATE bill_patient_row
                         SET is_dijamin = 't',
                             is_fix = 0,
                             --confirm_pid = ".$this->S['userdata']->pid.",
														 confirm_pid = ".$user_auto.",
                             confirm_date = NOW()
                        WHERE bphid = 4 AND bill_id = ".$rs->fields['lodid'];
						$sqli = $base->dbquery($sql);
		        $rs->moveNext();
				    }
	  	  	}
        }
            
        $base->kcfg['soft_error'] = false;

        /*if( $recConfirm['is_valid'] == 't' )
        {
          $sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
          if($sysmex_mode == 't')
          {
            $this->_write_sysmax_file($base, $locid_bapak, 'NW','modul_pasien');
          } 
        }
*/
        # return berhasil

        if ( isset($_SESSION['SOAP'][$regpid][$create_id]['planning']['LOCIDS']) )
        {
          $_SESSION['SOAP'][$regpid][$create_id]['planning']['LOCIDS'] .= ', ' . $locid;
        }
        else
        {
          $_SESSION['SOAP'][$regpid][$create_id]['planning']['LOCIDS'] = $locid;
        }

        die(json_encode(array('success'=>true, 'msg'=>'Order berhasil disimpan, hubungi bagian lab untuk mengkonfirmasi','msg_double_order' => $msg_double_order)));
      }
    }

    // jika ada perubahan di function ini, harus update juga di function _insertOrderRad($base)
    function sub_apiSaveOrderRad($base)
    {
			// if($this->S['userdata']->pid==1)$base->db->debug = true;
      # validate_token();

      $pid            = $this->get_var('pid');
      $regpid_parent  = $this->get_var('regpid');
			$is_inpatient           = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid_parent);
      $ifirm_id       = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid_parent");
      $ref_notes      = $this->get_var('ref_notes');
      # $jml            = $this->Get_Jumlah_Antri_Radiologi($base);
      # $num            = $jml+1;
      # $no_urut        = $num;
      $create_id      = $this->S['userdata']->pid;
      $hcid           = $this->get_patient_default_hcid($base, $regpid_parent);
      $tester_id      = $this->get_var('tester_id',null);
	    $fgid     = $this->get_patient_fgid($base, $regpid_parent);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid_parent,'now()');


      # override ke tanggal skrg
      $tgl_o = date('Y-m-d H:i:s');

      $class_arr[0] = $hcid;
      $class_arr[1] = $base->dbGetOne("SELECT a.class_name FROM hotel_class a WHERE a.hcid = $hcid");
      
      $doc_id    = $base->dbGetOne("SELECT doctor_id,current_bed_nr FROM regpatient WHERE regpid = $regpid_parent");

      $rsid_arr = $this->get_var('rsids');
      $citos    = $this->get_var('citos');
      $ppids    = $this->get_var('ppids');

      $tgl_sampling    = $this->get_var('tgl_sampling');
      if($tgl_sampling !=''){
				$tgl_sampling = $tgl_sampling; 
			} else{
				$tgl_sampling = date('Y-m-d H:i:s');
			}

      $tgl_perj_rad    = $this->get_var('tgl_perj_rad');
			$dari_janji = 'f';
			$table_ins = 'radiologi_order_mst';
			$table_ins_d = 'radiologi_order';
			$fields = ", tgl_sampling";
			$values = ", '{$tgl_sampling}'";
			if ($tgl_perj_rad != '') {
				$tgl_o = $tgl_perj_rad;
				$dari_janji = 't';
				$table_ins = 'radiologi_order_mst_perj';
				$table_ins_d = 'radiologi_order_perj';
        # set data khusus perjanjian
        if ( $pid )
        {
          $pasien = $base->dbQuery("SELECT name_real as nama, date_birth as tgl_lahir, birth_place as tempat_lahir, addr_str1 as alamat,
							sex, ph_nr1 as telp, mobile_nr1 as hp
						FROM person WHERE pid = $pid");

          $fields = ", nama_pasien, tgl_lahir_pasien, tempat_lahir_pasien, alamat_pasien, jk_pasien, telp_pasien, hp_pasien, pid_pasien";
          $values = ", '{$pasien->fields['nama']}', '{$pasien->fields['tgl_lahir']}', '{$pasien->fields['tempat_lahir']}', '{$pasien->fields['alamat']}', '{$pasien->fields['sex']}', '{$pasien->fields['telp']}', '{$pasien->fields['hp']}', {$pid}";
        }
			}

      $klinotes = $this->get_var('klinotes','');

      $qtys = $this->get_var('qtys',''); /* fix bug qty rad */

      if($doc_id == '') $doc_id = 'NULL';
      
      if( $rsid_arr == "" )
      {
        die(json_encode(array('success'=>false, 'msg'=>'Tidak ada parameter radiologi yg dipilih')));
      }
      else
      {
        foreach($rsid_arr as $k=>$v)
        {

				  $ok = true;
					$base->kcfg['soft_error'] = true;
					$base->db->beginTrans();
					$ins_failed = 0;
					$vrom = $base->dbGetOne("SELECT NEXTVAL('radiologi_order_mst_romid_seq')");

					if( $tester_id == '' ){
						$sql_inst = "INSERT INTO $table_ins(romid,tgl_order,regpid,diag_klinik,perujuk_id,no_photo,notes $fields)
													VALUES ($vrom,'{$tgl_o}',$regpid_parent,'{$ref_notes}',".$doc_id.",$vrom,'$klinotes' $values)";
					}
					else{
						$sql_inst = "INSERT INTO $table_ins(romid,tgl_order,regpid,tester_id,diag_klinik,perujuk_id,no_photo,notes $fields)
													VALUES ($vrom,'{$tgl_o}',$regpid_parent,".$tester_id.",'{$ref_notes}',".$doc_id.",$vrom,'$klinotes' $values)";
					}

					if($ok) $ok = $base->db->Execute($sql_inst);

					$ins_failed += (!$ok) ? 1 : 0;

						# Ambil romid yang baru di input
						$romid = $base->dbGetOne("SELECT CURRVAL('radiologi_order_mst_romid_seq') as maks_romid");

						$class_arr[0] = ($class_arr[0]=='NULL') ? 0 : $class_arr[0];
						$is_notread = 'f';

						$cito = ($citos[$v] == 'true') ? 't' : 'f';
						$ppid = $ppids[$v]!='' ? $ppids[$v] : 'NULL';
						$janis_periksa = $base->dbgetone("select jenis_periksa from radiologi_setup where rsid = $v");

						/*
						#cek order
						$cek_order = $base->dbgetone("select count(roid) from radiologi_order where regpid = $regpid_parent AND rsid = $v AND date(create_time) = date(now())");
						if( $cek_order > 0 )
						{
							die(json_encode(array('success'=>false, 'msg'=>$janis_periksa.' : Sudah di order !!')));
						}
						*/

						/* fix bug qty rad */
						if ( $qtys[$v] > 0 )
						{
							for ( $i = 1; $i <= $qtys[$v]; $i++ )
							{
								if($tester_id=='')
								{
									$sql = "INSERT INTO $table_ins_d(
																				regpid, tgl_order, rsid, hcid, modify_id, create_id
																				,romid, is_cito, is_notread, ppid) 
																	VALUES(
																				'$regpid_parent', '{$tgl_o}', '$v', ".$class_arr[0].", $create_id, $create_id
																				,$romid, '{$cito}', '$is_notread', $ppid)";
								}
								else
								{
									$sql = "INSERT INTO $table_ins_d(
																				regpid,tgl_order,tester_id,rsid,hcid,modify_id,create_id
																				,romid,is_cito,is_notread, ppid)
																			VALUES(
																				'$regpid_parent', '{$tgl_o}', $tester_id, '$v', ".$class_arr[0].", $create_id, $create_id
																				,$romid, '{$cito}', '$is_notread', $ppid)";
								}

								if($ok) $ok = $base->db->Execute($sql);
								else break;
								$ins_failed += (!$rs) ? 1 : 0;
							}
						}
						else
						{
							if($tester_id=='')
							{
								$sql = "INSERT INTO $table_ins_d(
																			regpid, tgl_order, rsid, hcid, modify_id, create_id
																			,romid, is_cito, is_notread, ppid) 
																VALUES(
																			'$regpid_parent', '{$tgl_o}', '$v', ".$class_arr[0].", $create_id, $create_id
																			,$romid, '{$cito}', '$is_notread', $ppid)";
							}
							else
							{
								$sql = "INSERT INTO $table_ins_d(
																			regpid,tgl_order,tester_id,rsid,hcid,modify_id,create_id
																			,romid,is_cito,is_notread, ppid)
																		VALUES(
																			'$regpid_parent', '{$tgl_o}', $tester_id, '$v', ".$class_arr[0].", $create_id, $create_id
																			,$romid, '{$cito}', '$is_notread', $ppid)";
							}

							if($ok) $ok = $base->db->Execute($sql);
							else break;
							$ins_failed += (!$rs) ? 1 : 0;
						}

					/* s : myTask : konfirmasi kedatangan penunjang */
					$inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid_parent");
					if ( $ifirm_id )
					{
						if ( $inp == 't' )
						{
							$cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_ranap_firm'"); # ranap asuransi
						}
						else
						{
							$cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_rajal_firm'"); # rajal asuransi
						}

						if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
						{
							$cek_konfirm = 'f';
						}
					}
					else
					{
						if ( $inp == 't' )
						{
							$cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_ranap'"); # ranap umum
						}
						else
						{
							$cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'"); # rajal umum
						}

						if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
						{
							$cek_konfirm = 't';
						}
					}

				$id_group = $base->dbGetOne("SELECT rgrid FROM radiologi_setup WHERE rsid = $v ");
				$tipe_group = $base->dbGetOne("SELECT tipe_group FROM radiologi_group WHERE rgrid = $id_group");

				if ($dari_janji != 't') {
					$q = "SELECT d.tarif_khusus as tarif
												FROM radiologi_tarif d
												WHERE d.rsid = ".$v." AND d.hcid = $hcid AND d.fgid = $fgid AND d.periode_start <= '$periode' AND d.is_active IS TRUE
												ORDER BY d.periode_start DESC LIMIT 1";
					$harga = $base->dbGetOne($q);
					$roidnya = $base->dbGetOne("SELECT CURRVAL('radiologi_order_roid_seq') as maks_roid");
		//			echo $roidnya.' - '.intval($harga);
		/*				if($tipe_group == 'CT SCAN' || $tipe_group == 'MRI'){
							$cek_konfirm = $cek_konfirm;
						}else if($tipe_group == 'RADIOLOGI'){
							if(intval($harga) < 250000){
								$cek_konfirm = 't';
						}else{
								$cek_konfirm = $cek_konfirm;
							}
						}else if($tipe_group == 'USG'){
							if(intval($harga) < 500000){
								$cek_konfirm = 't';
						}else{
								$cek_konfirm = $cek_konfirm;
							}
						}
		*/
						if($tipe_group == 'CT SCAN' || $tipe_group == 'MRI'){
							$cek_konfirm = $cek_konfirm;
						}else{
						// Menonaktifkan kondisi auto-confirm untuk pasien BPJS
							if($is_inpatient != 't' && $ifirm_id != ''){
							/*	if($ifirm_id == 1000){
									if($harga > 250000){
										$cek_konfirm = 'f';
									}else{
										$cek_konfirm = 't';
									}
								}else{*/
									$cek_konfirm = 'f';
							//	}
							}
						}

						$didnya = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = $regpid_parent");
						if($didnya == 27){
							$cek_konfirm = 't';
						}

						if($ok) $ok = $base->dbQuery("UPDATE radiologi_order_mst SET is_valid = '".strtolower($cek_konfirm)."' WHERE romid = $romid");
						$data['is_closed'] = ''.strtolower($cek_konfirm).'';
						/* e : myTask : konfirmasi kedatangan penunjang */

						if(strtolower($cek_konfirm) == 't' && $ifirm_id == 1000){
								$user_auto = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_autocharge_upj'");
								$ok = $base->dbQuery("UPDATE bill_patient_row
														 SET is_dijamin = 't',
																 is_fix = 0,
																 --confirm_pid = ".$this->S['userdata']->pid.",
																 confirm_pid = ".$user_auto.",
																 confirm_date = NOW()
														WHERE bphid = 5 AND bill_id = ".$roidnya);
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
					}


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

        /*if ( $ifirm_id )
        {
          if($ok) $ok = $base->dbQuery("UPDATE radiologi_order_mst SET is_valid = 'f' WHERE romid = $romid");
          $data['is_closed'] = 'f';
        }
        else
        {
          if($ok) $ok = $base->dbQuery("UPDATE radiologi_order_mst SET is_valid = 't' WHERE romid = $romid");
          $data['is_closed'] = 't';
        }*/

        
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

    function sub_apiSaveOrderPaket($base){

    //  if($this->S['userdata']->pid==1)$base->db->debug = true;
    	$base->db->beginTrans(); 
      $add_prid      = $this->get_var('add_prid');
      $tgl_perj_rad  = $this->get_var('tgl_perj_rad');
      $add_hcid      = $this->get_var('add_hcid');
      $rs_reg = $base->dbquery("SELECT * 
									FROM regpatient a 
									WHERE a.regpid = ".$this->get_var('regpid'));

      $pid            = $this->get_var('pid');
      $regpid_parent  = $this->get_var('regpid');
      $regpid  = $this->get_var('regpid');
			$is_inpatient   = $rs_reg->fields['is_inpatient']; //$base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid_parent);
      $ifirm_id       = $rs_reg->fields['ifirm_id']; // $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid_parent");
      $create_id      = $this->S['userdata']->pid;
      $hcid           = $this->get_patient_default_hcid($base, $regpid_parent);
      $tester_id      = $this->get_var('tester_id',null);
	    $fgid     = $this->get_patient_fgid($base, $regpid_parent);

      $dari_janji = 'f';
		  $table_ins = 'radio_therapy_order_mst';
		  $table_ins_d = 'radio_therapy_order';
		  $fields = ", tgl_sampling";
		  $values = ", '{$tgl_sampling}'";
		  if ($tgl_perj_rad != '') {
				$tgl_o = $tgl_perj_rad;
				$dari_janji = 't';
				$table_ins = 'radio_therapy_order_mst_perj';
				$table_ins_d = 'radio_therapy_order_perj';
        # set data khusus perjanjian
        if ( $pid )
        {
          $pasien = $base->dbQuery("SELECT name_real as nama, date_birth as tgl_lahir, birth_place as tempat_lahir, addr_str1 as alamat,
							sex, ph_nr1 as telp, mobile_nr1 as hp
						FROM person WHERE pid = $pid");

          $fields = ", nama_pasien, tgl_lahir_pasien, tempat_lahir_pasien, alamat_pasien, jk_pasien, telp_pasien, hp_pasien, pid_pasien";
          $values = ", '{$pasien->fields['nama']}', '{$pasien->fields['tgl_lahir']}', '{$pasien->fields['tempat_lahir']}', '{$pasien->fields['alamat']}', '{$pasien->fields['sex']}', '{$pasien->fields['telp']}', '{$pasien->fields['hp']}', {$pid}";
      
        }
	
        $add_prid = $this->get_var('add_prid');
	$add_hcid = $this->get_var('add_hcid', 0);	
						
	$pid			= $rs_reg->fields['pid'];		 

	$cek_rdt_berjalan = $base->dbgetone("SELECT count(ppkid) FROM paket_pasien_kunjungan ppk 
						JOIN paket_rawat pr ON pr.prid = ppk.prid AND pr.is_paket_radiotherapy = 't' 
						WHERE 
							pid = ".$pid." 
							AND prid <> ".$add_prid." AND status = 0");
	if($cek_rdt_berjalan > 0){
		     die(json_encode(array('success'=>false, 'msg'=>'Paket radioterapi tidak bisa disimpan, ada paket radioterapi lain yang sedang berjalan')));
	} 


			$cek_lanjutan_sudah_ada = $base->dbgetone("SELECT count(ppkid)  from paket_pasien_kunjungan WHERE pid = ".$pid." AND prid = ".$add_prid." AND status = 0");
        			if ( $cek_lanjutan_sudah_ada  > 0){
					$ok = $base->dbquery("UPDATE paket_pasien_kunjungan SET tgl_register_paket = '".$tgl_perj_rad."' WHERE pid = ".$pid." AND prid = ".$add_prid." AND status = 0");
					$ok_perjanjian = $base->dbquery("UPDATE paket_pasien_perjanjian SET tgl_register_paket = '".$tgl_perj_rad."' WHERE pid = ".$pid." AND prid = ".$add_prid." AND status = 0");

        			} else {
	 
		
		    $rs_paket = $base->dbquery('SELECT *, COALESCE(paket_nama_bill,paket_nama) as nama_paket
									FROM paket_rawat 
									WHERE prid = '.$add_prid);	
		    $text_for_bill		= $rs_paket->fields['nama_paket'];	
		    $coaid_in			= $rs_paket->fields['coaid'];
		    $coaid_out			= $rs_paket->fields['coaid_out'];
		    $is_paket_kunjungan = $rs_paket->fields['is_paket_kunjungan'];
		    $jumlah_kunjungan 	= $rs_paket->fields['jumlah_paket_kunjungan'];
		
		    if($is_inpatient=='t' && $coaid_in =='')
		    {
			    die("<script language='javascript'>
					  alert('Gagal menyimpan. Set COA rawat inap untuk paket ini.');
				    </script>");
		    }
		    if($is_inpatient=='f' && $coaid_out =='')
		    {
			    die("<script language='javascript'>
					  alert('Gagal menyimpan. Set COA rawat jalan untuk paket ini.');
				    </script>");
		    }
		
		    $sql = "SELECT tarif
				FROM paket_tarif 
				WHERE prid=".$add_prid." AND hcid=".$add_hcid." AND fgid= ".$fgid;
		    $rs_tarif = $base->dbQuery($sql);
		    $tarif = $rs_tarif->fields['tarif'];

		    if($tarif == '' || $tarif == 0)
		    {
			    die("<script language='javascript'>
					  alert('Gagal menyimpan. Belum ada tarif untuk paket ini.');
				    </script>");
		    }
		
		    if($is_paket_kunjungan=='t')
		    {
			    // jika paket kunjungan masukkan ke paket_pasien_kunjungan
			    $ppkid = $base->dbgetone("SELECT nextval('paket_pasien_perjanjian_pppid_seq')");
			    // var_dump($ppkid);die();
			    $rec_kunj = array();
			    $rec_kunj['pppid'] 		= $ppkid;
			    $rec_kunj['prid'] 		= $add_prid;
			    $rec_kunj['pid'] 		= $pid;
			    $rec_kunj['status'] 	= 0;
			    $rec_kunj['regpid'] 	= $regpid;
			    $rec_kunj['tgl_register_paket'] = $tgl_perj_rad;
			    $rec_kunj['create_id'] 	= $this->S['userdata']->pid;
			    $rec_kunj['modify_id'] 	= $this->S['userdata']->pid;
			    $rec_kunj['hcid'] 		= $add_hcid;
			    $rec_kunj['ifirm_id'] 	= $ifirm_id;
			    $rec_kunj['tarif'] 		= $tarif;
			    $rec_kunj['jumlah_kunjungan'] = $jumlah_kunjungan;

			    $rs_kunj   = $base->dbquery("SELECT * FROM paket_pasien_perjanjian WHERE 1=2");

			    $sqli = $base->db->getInsertSql($rs_kunj, $rec_kunj);

			    $ok = $base->dbquery($sqli);
		    }
		    else
		    {
			    $ppkid = 'null';
		    }

		    /*
		    // insert ke paket pasien
		    $new_ppid = $base->dbgetone("SELECT nextval('paket_pasien_ppid_seq')");
		
		    $rec = array();
		    $rec['ppid']			= $new_ppid;
		    $rec['regpid']			= $regpid;
		    $rec['prid']			= $add_prid;
		    $rec['text_for_bill']	= $text_for_bill;
		    $rec['create_id']		= $_SESSION['userdata']->pid;
		    $rec['modify_id']		= $_SESSION['userdata']->pid;
		    $rec['hcid']			= $add_hcid;
		    $rec['amount']			= $tarif;
		    $rec['ppkid']			= $ppkid;
		
		    $sql = "SELECT * FROM paket_pasien WHERE 1=2";
		    $rs = $base->dbquery($sql);
		    $sqli = $base->db->getInsertSQL($rs,$rec); 
		
		    $ok = $base->dbquery($sqli);
		
		    // insert ke bill_patient_row		
		    $rec_p = array();
		    $rec_p['regpid'] 		= $regpid;
		    $rec_p['bphid'] 		= 31;
		    $rec_p['bill_id'] 		= $new_ppid;
		    $rec_p['coaid'] 		= ($is_inpatient=='t') ? $coaid_in : $coaid_out;
		    $rec_p['amount'] 		= $tarif;
		    $rec_p['potongan']		= 0;
		    $rec_p['real_amount'] 	= $tarif;
		    $rec_p['sales_rs'] 		= $tarif;
		    $rec_p['sales_rs_orig'] = $tarif;
		    $rec_p['numcount'] 		= 1;
		    $rec_p['title'] 		= 'Paket Rawat';
		    $rec_p['description'] 	= $text_for_bill;
		    $rec_p['modify_id'] 	= $_SESSION['userdata']->pid;
		    $rec_p['create_id'] 	= $_SESSION['userdata']->pid;		
		    $rec_p['ifirm_id'] 		= $ifirm_id;
		    $rec_p['fgid'] 			= $fgid;
		    $rec_p['paket_id'] 		= $add_prid;
		    $rec_p['base_id'] 		= $add_prid;

		    $sql = "SELECT * FROM bill_patient_row WHERE 1=2";
		    $rs  = $base->dbQuery($sql);
		    $sql_i = $base->db->getInsertSql($rs, $rec_p);
		    $ok  = $base->dbQuery($sql_i);
        		*/
				}
		  }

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

        die(json_encode(array('success'=>true, 'msg'=>'Order radioterapi berhasil disimpan')));


    }

    function sub_apiSaveOrderRdt($base)
    {
 	//if($this->S['userdata']->pid==1)$base->db->debug = true;
      # validate_token();

      $rs_reg = $base->dbquery("SELECT * 
									FROM regpatient a 
									WHERE a.regpid = ".$this->get_var('regpid'));

      $pid            = $this->get_var('pid');
      $regpid_parent  = $this->get_var('regpid');
      $regpid  = $this->get_var('regpid');
			$is_inpatient   = $rs_reg->fields['is_inpatient']; //$base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid_parent);
      $ifirm_id       = $rs_reg->fields['ifirm_id']; // $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid_parent");
      $ref_notes      = $this->get_var('ref_notes');
      $create_id      = $this->S['userdata']->pid;
      $hcid           = $this->get_patient_default_hcid($base, $regpid_parent);
      $tester_id      = $this->get_var('tester_id',null);
	    $fgid     = $this->get_patient_fgid($base, $regpid_parent);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid_parent,'now()');

      $tgl_o = date('Y-m-d H:i:s');

      $class_arr[0] = $hcid;
      $class_arr[1] = $base->dbGetOne("SELECT a.class_name FROM hotel_class a WHERE a.hcid = $hcid");
      
      $doc_id    = $base->dbGetOne("SELECT doctor_id,current_bed_nr FROM regpatient WHERE regpid = $regpid_parent");

      $rsid_arr = $this->get_var('rsids');
      $citos    = $this->get_var('citos');
      $ppids    = $this->get_var('ppids');

      $tgl_sampling    = $this->get_var('tgl_sampling');
      if($tgl_sampling !=''){
				$tgl_sampling = $tgl_sampling; 
			} else{
				$tgl_sampling = date('Y-m-d H:i:s');
			}

      $tgl_perj_rad    = $this->get_var('tgl_perj_rad');
			$dari_janji = 'f';
			$table_ins = 'radio_therapy_order_mst';
			$table_ins_d = 'radio_therapy_order';
			$fields = ", tgl_sampling";
			$values = ", '{$tgl_sampling}'";


      $klinotes = $this->get_var('klinotes','');

      $qtys = $this->get_var('qtys',''); /* fix bug qty rad */

      if($doc_id == '') $doc_id = 'NULL';
      
      if( $rsid_arr == "" )
      {
        die(json_encode(array('success'=>false, 'msg'=>'Tidak ada parameter radiotherapy yg dipilih')));
      }
      else
      {
        // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] START
        // Pre-load flag PACS/Ekspertise untuk semua parameter yg diorder (hindari query di dalam loop)
        $rtsFlagMap = array();
        $in_rtsid = implode(',', array_map('intval', $rsid_arr));
        if ($in_rtsid != '')
        {
          $rsFlag = $base->dbQuery("SELECT rtsid, is_pacs, is_ekspertise FROM radio_therapy_setup WHERE rtsid IN ($in_rtsid)");
          while (!$rsFlag->EOF)
          {
            $rtsFlagMap[$rsFlag->fields['rtsid']] = array(
              'is_pacs'       => $rsFlag->fields['is_pacs'],
              'is_ekspertise' => $rsFlag->fields['is_ekspertise'],
            );
            $rsFlag->moveNext();
          }
        }
        // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] END
        foreach($rsid_arr as $k=>$v)
        {

				  $ok = true;
					$base->kcfg['soft_error'] = true;
					$base->db->beginTrans();
					$ins_failed = 0;

          			   if($tgl_perj_rad != '') {
				            $vrom = $base->dbGetOne("SELECT NEXTVAL('radio_therapy_order_mst_perj_rtompid_seq')");
          			    } else {
					    $vrom = $base->dbGetOne("SELECT NEXTVAL('radio_therapy_order_mst_rtomid_seq')");
          			    }

					if( $tester_id == '' ){
						$sql_inst = "INSERT INTO $table_ins(rtomid,tgl_order,regpid,diag_klinik,perujuk_id,no_photo,notes $fields)
													VALUES ($vrom,'{$tgl_o}',$regpid_parent,'{$ref_notes}',".$doc_id.",$vrom,'$klinotes' $values)";
					}
					else{
						$sql_inst = "INSERT INTO $table_ins(rtomid,tgl_order,regpid,tester_id,diag_klinik,perujuk_id,no_photo,notes $fields)
													VALUES ($vrom,'{$tgl_o}',$regpid_parent,".$tester_id.",'{$ref_notes}',".$doc_id.",$vrom,'$klinotes' $values)";
					}

					if($ok) $ok = $base->db->Execute($sql_inst);

					$ins_failed += (!$ok) ? 1 : 0;

						# Ambil romid yang baru di input
            if($tgl_perj_rad != '') {
              $romid = $base->dbGetOne("SELECT CURRVAL('radio_therapy_order_mst_perj_rtompid_seq') as maks_romid");
            } else {
						$romid = $base->dbGetOne("SELECT CURRVAL('radio_therapy_order_mst_rtomid_seq') as maks_romid");
            }

						$class_arr[0] = ($class_arr[0]=='NULL') ? 0 : $class_arr[0];
						$is_notread = 'f';

						$cito = ($citos[$v] == 'true') ? 't' : 'f';
						$ppid = $ppids[$v]!='' ? $ppids[$v] : 'NULL';
						$janis_periksa = $base->dbgetone("select jenis_periksa from radio_therapy_setup where rtsid = $v");

						/* fix bug qty rad */
						if ( $qtys[$v] > 0 )
						{
							for ( $i = 1; $i <= $qtys[$v]; $i++ )
							{

                $radiotherapy_ke = $this->get_radiotherapy_ke($base,$pid,$v);

								if($tester_id=='')
								{
									$sql = "INSERT INTO $table_ins_d(
																				regpid, tgl_order, rtsid, hcid, modify_id, create_id
																				,rtomid, is_cito, is_notread, ppid, radiotherapy_ke) 
																	VALUES(
																				'$regpid_parent', '{$tgl_o}', '$v', ".$class_arr[0].", $create_id, $create_id
																				,$romid, '{$cito}', '$is_notread', $ppid, $radiotherapy_ke)";
								}
								else
								{
									$sql = "INSERT INTO $table_ins_d(
																				regpid,tgl_order,tester_id,rtsid,hcid,modify_id,create_id
																				,rtomid,is_cito,is_notread, ppid, radiotherapy_ke)
																			VALUES(
																				'$regpid_parent', '{$tgl_o}', $tester_id, '$v', ".$class_arr[0].", $create_id, $create_id
																				,$romid, '{$cito}', '$is_notread', $ppid, $radiotherapy_ke)";
								}

								if($ok) $ok = $base->db->Execute($sql);
								else break;
								$ins_failed += (!$rs) ? 1 : 0;
							}
						}
						else
						{
							if($tester_id=='')
							{
								$sql = "INSERT INTO $table_ins_d(
																			regpid, tgl_order, rtsid, hcid, modify_id, create_id
																			,rtomid, is_cito, is_notread, ppid) 
																VALUES(
																			'$regpid_parent', '{$tgl_o}', '$v', ".$class_arr[0].", $create_id, $create_id
																			,$romid, '{$cito}', '$is_notread', $ppid)";
							}
							else
							{
								$sql = "INSERT INTO $table_ins_d(
																			regpid,tgl_order,tester_id,rtsid,hcid,modify_id,create_id
																			,rtomid,is_cito,is_notread, ppid)
																		VALUES(
																			'$regpid_parent', '{$tgl_o}', $tester_id, '$v', ".$class_arr[0].", $create_id, $create_id
																			,$romid, '{$cito}', '$is_notread', $ppid)";
							}

							if($ok) $ok = $base->db->Execute($sql);
							else break;
							$ins_failed += (!$rs) ? 1 : 0;
						}

					/* s : myTask : konfirmasi kedatangan penunjang */
					$inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid_parent");
					if ( $ifirm_id )
					{
						if ( $inp == 't' )
						{
							$cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_ranap_firm'"); # ranap asuransi
						}
						else
						{
							$cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_rajal_firm'"); # rajal asuransi
						}

						if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
						{
							$cek_konfirm = 'f';
						}
					}
					else
					{
						if ( $inp == 't' )
						{
							$cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_ranap'"); # ranap umum
						}
						else
						{
							$cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'"); # rajal umum
						}

						if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
						{
							$cek_konfirm = 't';
						}
					}

				$id_group = $base->dbGetOne("SELECT rtgrid FROM radio_therapy_setup WHERE rtsid = $v ");
				$tipe_group = $base->dbGetOne("SELECT tipe_group FROM radio_therapy_group WHERE rtgrid = $id_group");

				if ($dari_janji != 't') {
					$q = "SELECT d.tarif_khusus as tarif
												FROM radio_therapy_tarif d
												WHERE d.rtsid = ".$v." AND d.hcid = $hcid AND d.fgid = $fgid AND d.periode_start <= '$periode' AND d.is_active IS TRUE
												ORDER BY d.periode_start DESC LIMIT 1";
					$harga = $base->dbGetOne($q);
					$roidnya = $base->dbGetOne("SELECT CURRVAL('radio_therapy_order_rtoid_seq') as maks_roid");

						if($tipe_group == 'CT SCAN' || $tipe_group == 'MRI'){
							$cek_konfirm = $cek_konfirm;
						}else{
						// Menonaktifkan kondisi auto-confirm untuk pasien BPJS
							if($is_inpatient != 't' && $ifirm_id != ''){
					
									$cek_konfirm = 'f';
							
						}

						$didnya = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = $regpid_parent");
						if($didnya == 27){
							$cek_konfirm = 't';
						}

						if($ok) $ok = $base->dbQuery("UPDATE radio_therapy_order_mst SET is_valid = '".strtolower($cek_konfirm)."' WHERE rtomid = $romid");
						$ifirm_bpjs_penunjang = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_penunjang' ");
        		if($ifirm_id == $ifirm_bpjs_penunjang){
          		$cek_konfirm = 't';
        		}

						if($ok) $ok = $base->dbQuery("UPDATE radiologi_order_mst SET is_valid = '".strtolower($cek_konfirm)."' WHERE romid = $romid");
						$data['is_closed'] = ''.strtolower($cek_konfirm).'';
						/* e : myTask : konfirmasi kedatangan penunjang */

						if(strtolower($cek_konfirm) == 't' && $ifirm_id == 1000){
								$user_auto = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_autocharge_upj'");
								$ok = $base->dbQuery("UPDATE bill_patient_row
														 SET is_dijamin = 't',
																 is_fix = 0,
																 --confirm_pid = ".$this->S['userdata']->pid.",
																 confirm_pid = ".$user_auto.",
																 confirm_date = NOW()
														WHERE bphid = 5 AND bill_id = ".$roidnya);
						}

						# insert into note_patient
						$data['pid']          = $pid;
						$data['create_id']    = $data['modify_id'] = $this->S['userdata']->pid;
						$data['src']          = 'Radiotherapy';
						$data['description']  = 'Radiotherapy Test Order';
						$data['regpid']       = $regpid_parent;
						$data['romid']        = $romid;

						$sql = 'SELECT * FROM note_patient WHERE 1=2';
						$rs  = $base->db->Execute($sql);
						$sql = $base->db->getInsertSql($rs, $data);
						if($ok) $ok = $base->dbQuery($sql);
						// FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] START
						// Bridging ke radiologi_order_mst (source='radiotheraphy') jika parameter ber-flag PACS/Ekspertise
						$rtsFlag = isset($rtsFlagMap[$v]) ? $rtsFlagMap[$v] : null;
						if ($ok && $rtsFlag && ($rtsFlag['is_pacs'] == 't' || $rtsFlag['is_ekspertise'] == 't'))
						{
							$recRad = array();
							$recRad['regpid']      = $regpid_parent;
							$recRad['tgl_order']   = $tgl_o;
							$recRad['diag_klinik'] = $ref_notes;
							$recRad['tester_id']   = ($tester_id == '' || $tester_id === null) ? null : $tester_id;
							$recRad['perujuk_id']  = ($doc_id == 'NULL' || $doc_id == '') ? null : $doc_id;
							$recRad['no_photo']    = $roidnya; // tautan ke radio_therapy_order (per parameter)
							$recRad['notes']       = $janis_periksa;
							$recRad['source']      = 'radiotheraphy';
							$rsRad  = $base->dbQuery("SELECT * FROM radiologi_order_mst WHERE 1=2");
							$sqlRad = $base->db->getInsertSql($rsRad, $recRad);
							if ($ok) $ok = $base->dbQuery($sqlRad);
						}
						// FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] END
					}


        }

        if( !$ok || $base->db->debug )
        {
          $base->db->rollBackTrans();
          //die('DEBUG ERROR');
        } 
        else
        {
          $base->db->commitTrans();
        }

        $base->kcfg['soft_error'] = false;

	die(json_encode(array('success'=>true, 'msg'=>'Order paket radioterapi berhasil disimpan')));
      }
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
      $ppids   = $this->get_var('ppids');

      $rec            = $this->Q;      
      $rec['regpid']  = $this->get_var('regpid');
      $rec['pid']     = $this->get_var('pid');
      $ptiid          = $this->get_var('ptiid');
      $rec['hcid']    = $this->get_patient_default_hcid($base, $rec['regpid']);
      $rec['did']     = $base->dbGetOne("SELECT did FROM department WHERE dept_code='hemodialisa'");
      
      $rec['doctor_id']         = $rec['doc_id'];
      $rec['create_id']         = $this->S['userdata']->pid;
      $rec['modify_id']         = $this->S['userdata']->pid;            
      
      if($rec['doc_id']!=''){
	      $ttid = $base->dbGetOne("SELECT A.ttid FROM person A WHERE A.pid = {$rec['doc_id']}");
      }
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
					$tdk_name = $base->dbgetone("select tdkname from poly_tdk_list where ptiid = $ptiid");

					/*
					# cek double
					$cek_order = $base->dbgetone("select count(ptid) from hemodialisa_tindakan_list where regpid = $regpid AND ptiid = $ptiid AND date(create_time) = date(now())");
					if($cek_order > 0){
						die(json_encode(array('success'=>false, 'msg'=>$tdk_name.' : Sudah Diorder')));
					}
					*/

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
          
					$last_hemo = $base->dbGetOne("SELECT MAX(hemodialisa_ke)+1 FROM hemodialisa_tindakan_list WHERE regpid IN (SELECT regpid FROM regpatient WHERE pid = $pid) ");
	        if(!$last_hemo)$last_hemo = 1;

          $rec['ptid']            = $base->dbGetOne("SELECT NEXTVAL('hemodialisa_tindakan_list_ptid_seq')");
          $rec['pttid']           = $pttid;
          $rec['tgl_tindakan']    = $tm;
          $rec['hemodialisa_ke']  = $last_hemo;
          $rec['ptiid']           = $v;    
          $rec['ppid']            = $ppids[$v];          
          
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

          /* s : myTask : konfirmasi kedatangan penunjang */
          $inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");
          if ( $ifirm_id )
          {
            if ( $inp == 't' )
            {
              $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'hemo_confirm_ranap_firm'"); # ranap asuransi
            }
            else
            {
              $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'hemo_confirm_rajal_firm'"); # rajal asuransi
            }

            if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
            {
              $cek_konfirm = 'f';
            }
          }
          else
          {
            if ( $inp == 't' )
            {
              $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'hemo_confirm_ranap'"); # ranap umum
            }
            else
            {
              $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'hemo_confirm_rajal'"); # rajal umum
            }

            if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
            {
              $cek_konfirm = 't';
            }
          }

					$ifirm_bpjs_penunjang = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_penunjang' ");
        	if($ifirm_id == $ifirm_bpjs_penunjang){
          	$cek_konfirm = 't';
        	}

          # if ( $ifirm_id == 0 )
          /* e : myTask : konfirmasi kedatangan penunjang */
          if ( strtolower($cek_konfirm) == 't' )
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
        $this->errmsg = $base->getLang('Debug Database.' . $base->db->errormsg());
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
          
      if( !$ok)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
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
      // if ($this->S['userdata']->pid == 1) $base->db->debug = true; # DEBUG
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
      if($rec['doc_id']!=''){
	      $ttid = $base->dbGetOne("SELECT A.ttid FROM person A WHERE A.pid = {$rec['doc_id']}");
      }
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
			$newjmid = $rec['jmid'];
      $rec['status']      = 'f';
      $rec['tgl_order']   = $tm;        
      $rec['diagnosa']    = $rec['diag'];
      $rec['notes']       = $rec['notes'];
      $rec['consul_ordered'] = implode('|', $rec['consul_ordered']);
      
      $sql  = "SELECT * FROM rehab_jangmed_order WHERE jmid = -1";
      $rs   = $base->dbquery($sql);
      $sqli = $base->db->getInsertSql($rs,$rec);
      $ok = $base->dbquery($sqli);      

                  
      $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);
      $datas = array();
      if( !empty($ptiid) )
      {
	      $sqli = array();
	      $no = 1;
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
          
          $sql = "SELECT * FROM rehab_medik_tindakan_list WHERE 1=2";
          $rs_tdk = $base->db->Execute($sql);
          
          $rec['ptid']            = $base->dbGetOne("SELECT NEXTVAL('rehab_medik_tindakan_list_ptid_seq')");
          $rec['pttid']           = $pttid;
          $rec['tgl_tindakan']    = $tm;
          $rec['ptiid']           = $v;          
         	$rec['doctor_id']       = $rec['doc_id'];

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

	  $datas[$ptiid]['jmid'] = $rec['jmid'];
          $datas[$ptiid]['id'] = $rec['ptid'];
          $datas[$ptiid]['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid = ".$v);

          $sqli = $base->db->getInsertSql($rs_tdk,$rec);
          if($ok) $ok = $base->db->Execute($sqli);
          
          # autoconfirm jika config true          
          //LoadClass('modules.person.patient.tindakan_rehab_medik');                
          //$konfirm = new tindakan_rehab_medik($base,'_dummy');
          //$cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_hemo' ");
	  //if($cekaut=='t')
 /*         if ( $ifirm_id == 0 )
          {  
            $this->Q['jmid']   = $rec['jmid'];
            $this->Q['pid']    = $pid;
            $this->Q['billid'] = $rec['ptid'];
            $this->Q['regpid'] = $regpid;
            $this->Q['desc']   = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid = ".$v);
            $this->Q['from']   = 'patient';

//            $this->sub_medical_treatment_confirm_rehab($base);
          }
  */       
        }

      } // end if( !empty($ptiid) )
//myprint_r($datas);
//	$this->sub_medical_treatment_confirm_rehab($base);
$inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");
  if ( $ifirm_id )
        {
          if ( $inp == 't' )
          {
            $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rehab_confirm_ranap_firm'"); # ranap asuransi
          }
          else
          {
            if($ifirm_id == 1000){
              $cek_konfirm = 't';
            }else{
              $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rehab_confirm_rajal_firm'"); # rajal asuransi
            }
          }

          if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
          {
            $cek_konfirm = 'f';
          }
        }
        else
        {
          if ( $inp == 't' )
          {
            $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rehab_confirm_ranap'"); # ranap umum
          }
          else
          {
            $cek_konfirm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rehab_confirm_rajal'"); # rajal umum
          }

          if ( !in_array(strtolower($cek_konfirm), array('t','f')) )
          {
            $cek_konfirm = 't';
          }
        }

				$ifirm_bpjs_penunjang = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_penunjang' ");
      	if($ifirm_id == $ifirm_bpjs_penunjang){
        	$cek_konfirm = 't';
      	}

				if($cek_konfirm == 't'){
				foreach($datas as $key => $value){
						$this->Q['jmid']   = $value['jmid'];
            $this->Q['pid']    = $pid;
   	        $this->Q['billid'] = $value['id'];
            $this->Q['regpid'] = $regpid;
           	$this->Q['desc']   = $value['desc'];
						$this->Q['from']   = 'patient';
					  $this->sub_medical_treatment_confirm_rehab($base);
			 }
			}                
      if( $base->db->debug == true )
      {
        $this->errmsg = $base->getLang('Debug Database.' . $base->db->errormsg());
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
          
      if( !$ok)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      else
      {
        $base->db->commitTrans();

				if($cek_konfirm == 't'){
          $rs = $base->dbQuery("SELECT * FROM rehab_medik_tindakan_list WHERE jmid = $newjmid");
					$user_auto = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_autocharge_upj'");
                    while(!$rs->EOF){
                        $sql = "UPDATE bill_patient_row
                         SET is_dijamin = 't',
                             is_fix = 0,
                             --confirm_pid = ".$this->S['userdata']->pid.",
														 confirm_pid = ".$user_auto.",
                             confirm_date = NOW()
                        WHERE bphid = 48 AND bill_id = ".$rs->fields['ptid'];
                        $sqli = $base->dbquery($sql);
                        $rs->moveNext();
                    }

        }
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
      $gizi_catatan_klinik = $this->get_var('gizi_catatan_klinik');
      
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
      $rec['notes'] = $gizi_catatan_klinik;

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
        $this->errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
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

    function sub_apiUpdateDisc($base)
    {
      // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
      $regpid = $this->get_var('regpid', '', 'int');
      $disc_value          = $this->get_var('discall',0, 'int');
      $disc_type          = $this->get_var('disc_type','n', 'text');
      $idorder  = $this->get_var('idorder', '', 'int');

      // FT-227527-TC92142-Discount_Bertingkat[AI] START
      // cek dulu apakah regis ini ada promo dan tindakan yang diedit masuk rules promo-nya;
      // kalau iya baru kirim disc_type 'c' supaya trigger patient_tindakan menggabungkan diskon promo + diskon dr
      if ($disc_type == 'f' && $this->_isPromoEligibleForDisc($base, $regpid, $idorder))
        $disc_type = 'c';
      // FT-227527-TC92142-Discount_Bertingkat[AI] END

      $base->kcfg['soft_error'] = false;
      $base->db->beginTrans();

      $sql = "SELECT * FROM patient_tindakan WHERE ptid = '{$idorder}'";
      $rs = $base->db->Execute($sql);
     
      $record['is_disc']          = 't';
      $record['disc_value']       = $disc_value;
      $record['disc_type']        = $disc_type;
      $sqli = $base->db->getUpdateSql($rs,$record);
      $ok = $base->dbQuery($sqli);
     
      if( $base->db->debug == true )
      {
        $base->db->rollBackTrans();
        echo"<pre>";
        print_r($record);
        die('DEBUG');
      }
          
      if ($rs == false)
      {
        $this->errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>$this->errmsg)));
      }
      else
      {
        $base->db->commitTrans();       
      }

      $base->kcfg['soft_error'] = false;

      # return berhasil
      die(json_encode(array('success'=>true, 'msg'=>'Berhasil Update Diskon')));
    }

    // FT-227527-TC92142-Discount_Bertingkat[AI] START
    // cek apakah regis punya promo aktif dan tindakan ini masuk rules promo-nya (bukan untuk hitung nilai, cuma cek ada/tidak)
    function _isPromoEligibleForDisc($base, $regpid, $idorder)
    {
      $sqlb = "SELECT a.amount, a.potongan, a.discount, a.numcount, a.base_id, t.did, r.plid
                FROM bill_patient_row a
                    INNER JOIN patient_tindakan t ON t.ptid = a.bill_id
                    INNER JOIN regpatient r ON r.regpid = a.regpid
                WHERE a.bphid = 3 AND a.bill_id = ".intval($idorder)." AND a.regpid = ".intval($regpid);
      $rsb = $base->dbQuery($sqlb);

      if ($rsb->EOF || $rsb->fields['plid'] == '')
        return false;

      $myprice = ($rsb->fields['amount'] + $rsb->fields['potongan'] + $rsb->fields['discount']) / $rsb->fields['numcount'];

      return $this->_isPromoEligible($base, $rsb->fields['plid'], $rsb->fields['did'], $rsb->fields['base_id'], $myprice);
    }

    // cek promo utk tindakan yang BELUM punya bill_patient_row (tambah tindakan baru / save soap),
    // dipanggil dgn plid/did/base_id/price yg dihitung langsung dari tarif master (poly_tdk_tarif)
    function _isPromoEligible($base, $plid, $did, $base_id, $price)
    {
      if ($plid == '')
        return false;

      loadclass('modules.kasir.view_bill');
      $vb = new view_bill($base, '_dummy');
      $mypromodiscount = $vb->sub_get_diskon_promo($base, $plid, 3, $did, $base_id, $price);

      return ($mypromodiscount['disc_type'] != '');
    }
    // FT-227527-TC92142-Discount_Bertingkat[AI] END

    // jika ada perubahan di function ini, harus update juga di function _insertTindakan($base)
    function sub_apiSaveTindakan($base)
    {
      //if ($this->S['userdata']->pid == 1) $base->db->debug = true;
      # validate_token();
      
      $tdkdid = $this->get_var('did');
        
      $regpid = $this->get_var('regpid');
      $pid    = $this->get_var('pid');
      $doc_id = $this->get_var('doc_id',0);
      $dr_anastesi = $this->get_var('dr_anastesi');
      $ptiid  = $this->get_var('ptiid');
      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      $qtys   = $this->get_var('qtys');
      $ppid  = $this->get_var('ppid');
      
      $kebtid = $this->get_var('kebtid','1');
      $foc    = $this->get_var('foc');
      $foc    = ($kebtid == '2') ? 'n' : 'n';

      $perawat_id = $this->get_var('tdk_perawat_id',null);

      $is_disc             = $this->get_var('cdis', 'f');
      $disc_value          = $this->get_var('discall',0);
      $disc_type          = $this->get_var('disc_type','n');

      if($is_disc=='f')
      {
        $disc_value = 0;
        $disc_type = 'n';
      }

      $regsql = "SELECT current_dept_nr, ifirm_id, to_char(reg_date,'dd-mm-yyyy hh:mi') as regdet, reg_date, is_phone_call, plid
                 FROM regpatient
                 WHERE regpid = $regpid";
      $regres = $base->dbQuery($regsql);
      $mydid      = $regres->fields['current_dept_nr'];
      $ifirm_id   = $regres->fields['ifirm_id'];
      $reg_date   = $regres->fields['regdet'];
      $tgl_reg_db = $regres->fields['reg_date'];
      $oncall     = $regres->fields['is_phone_call'];
      $myplid     = $regres->fields['plid']; // FT-227527-TC92142-Discount_Bertingkat[AI]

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
      if($doc_id!=''){    
        $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
      }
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
      $record['is_disc']          = $is_disc;
      $record['disc_value']       = $disc_value;
      $record['disc_type']        = $disc_type;

      $record['perawat_id']	  = $perawat_id;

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
        $catper = ""; // tambah ke Catatan Perawat
        $sqli_radiologi = array(); 
	$tindakan_pos = 0;

        foreach( $ptiid as $k => $v )
        {
          $record['ptiid']  = $v;
          # $record['jumlah'] = $this->P['jumlah'][$v];
          $record['jumlah'] = $qtys[$v];
          $record['ppid'] = $ppid[$v];
          $tdkname = $base->dbGetOne('SELECT tdkname FROM poly_tdk_list WHERE ptiid = '.$v);
					$catper .= "- " . $tdkname . "\n"; // tambah ke Catatan Perawat

          $is_rad = $base->dbGetOne('SELECT is_rad FROM poly_tdk_list WHERE ptiid = '.$v);
          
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

					/*
          # cek jika pasien melakukan tindakan yang sama
          $sqltdk_pasien = $base->dbGetOne("select count(ptid) from patient_tindakan where tgl_tindakan::date = now()::date AND regpid = $regpid AND ptiid = $v");

          if($sqltdk_pasien > 0) {
						http_response_code(400);
						die(json_encode(array('success'=>false, 'msg'=>'Pasian sudah melakukan pemeriksaan: '.$tdkname)));
					}
					*/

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

          // FT-227527-TC92142-Discount_Bertingkat[AI] START
          // cek promo utk tindakan baru ini sebelum insert, pakai tarif per-unit ($tarifnya) sbg acuan price
          $record['disc_type'] = ($disc_type == 'f' && $is_disc == 't' && $this->_isPromoEligible($base, $myplid, $tdkdid, $v, $tarifnya)) ? 'c' : $disc_type;
          // FT-227527-TC92142-Discount_Bertingkat[AI] END

          $sqli[] = $base->db->getInsertSQL($rs,$record);

          if($is_rad == 't') 
          {
            $rad_data = array(
              'ptiid' => $v,
              'tdkname' => $tdkname,
              'qty' => $qtys[$v],
              'ppid' => $ppid[$v],
              'doctor_id' => ($doc_id == '')? 0 : $doc_id,
              'notes' => $this->get_var('notes', ''),
	      'ptid_pos'  => $tindakan_pos
            );
            $sqli_radiologi[] = $rad_data;
          }

	  $tindakan_pos++;

          // s: khusus untuk penunjang medis, jika memerlukan dr anastesi
          if($dr_anastesi[$v] != '' && $dr_anastesi[$v] < 0) {

            $ptiid_anastesi = $base->dbGetone("SELECT ptiid FROM poly_tdk_list WHERE ptiid_header = {$v}");

            // jika ternyata id master tindakannya ada, maka dilanjut
            if($ptiid_anastesi > 0) 
            {
              if($dr_anastesi[$v]!=''){
                $ttid_anastesi = $base->dbGetone("SELECT ttid FROM person WHERE pid = {$dr_anastesi[$v]}");
              }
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
              // FT-227527-TC92142-Discount_Bertingkat[AI] START
              $record['disc_type'] = ($disc_type == 'f' && $is_disc == 't' && $this->_isPromoEligible($base, $myplid, $tdkdid, $ptiid_anastesi, $tarif_pttid_anastesi)) ? 'c' : $disc_type;
              // FT-227527-TC92142-Discount_Bertingkat[AI] END
              $sqli[] = $base->db->getInsertSQL($rs,$record);

              $record['doctor_id']        = ($doc_id == '')? 0 :$doc_id;
            } // if($ptiid_anastesi > 0)        
          }
          // e: khusus untuk penunjang medis, jika memerlukan dr anastesi
        } # end foreach

				//B: tambah ke Catatan Perawat
				$is_perawat = $this->_is_perawat($base, $this->S['userdata']->pid) == 't' ? 1 : 0;
				if (!empty($catper) && !empty($perawat_id) && ($is_perawat || $this->S['userdata']->is_admin)) {
					$rec = array();
					$rec['regpid'] = $regpid;
					$rec['diag_date'] = $rec['referrer_diag_date'] = 'now()';
					$rec['modify_id'] = $rec['create_id'] = $_SESSION['userdata']->pid;
					$rec['status_resep'] = 'f';
					$rec['doctor_id']	= ($is_perawat) ? $this->S['userdata']->pid : $perawat_id;
					$rec['is_perawat'] = 't';
					$rec['diagnosa'] = trim($catper);

					$sql = "select * from ops_diagnosa where 1=2";
					$rs = $base->dbQuery($sql);
					$sqli[] = $base->db->getInsertSql($rs, $rec);
				}
				//E: tambah ke Catatan Perawat
      } # end cek tarif

      $base->kcfg['soft_error'] = false;
      $base->db->beginTrans();

      $rs = TRUE;
      $ptid_arr = array();

      foreach( $sqli as $x => $y )
      {
        $rs = $base->db->Execute($y);

        if ( strpos(strtolower($y), 'insert into patient_tindakan') !== false && $rs )
        {
          $ptid = $base->dbGetOne("SELECT CURRVAL('patient_tindakan_ptid_seq') as newest_ptid");
          if ( $ptid )
          {
            $ptid_arr[] = $ptid;
            if ( isset($_SESSION['SOAP'][$regpid][$user]['planning']['PTIDS']) )
              $_SESSION['SOAP'][$regpid][$user]['planning']['PTIDS'] .= ', ' . $ptid;
            else
              $_SESSION['SOAP'][$regpid][$user]['planning']['PTIDS'] = $ptid;
          }
        }

        if( !$rs ) break;
      }

      if( $rs && !empty($sqli_radiologi) )
      {
        foreach($sqli_radiologi as $idx => $rad_item)
        {
	  $ptid = isset($ptid_arr[$rad_item['ptid_pos']]) ? $ptid_arr[$rad_item['ptid_pos']] : null;
          
          if( $ptid )
          {
            $tgl_o = date('Y-m-d H:i:s');
            $vrom = $base->dbGetOne("SELECT NEXTVAL('radiologi_order_mst_romid_seq')");
            $doc_id_rad = $rad_item['doctor_id'];
            if($doc_id_rad == '') $doc_id_rad = 'NULL';
            
            $sql_rad = "INSERT INTO radiologi_order_mst(romid, tgl_order, regpid, diag_klinik, tester_id, perujuk_id, no_photo, notes, source)
                        VALUES ({$vrom}, '{$tgl_o}', {$regpid}, '{$rad_item['notes']}', {$doc_id_rad}, {$doc_id_rad}, {$ptid}, '{$rad_item['tdkname']}', 'tindakan')";
            
            $rs = $base->db->Execute($sql_rad);
            
            if( !$rs ) {
              $this->errmsg = $base->getLang('Kesalahan Insert Radiologi. ' . $base->db->errormsg());
              break;
            }
          }
        }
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
        $this->errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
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
      $ppid   = $this->get_var('ppid');
      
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
          $record['ppid'] = $ppid[$v];            
          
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
            $etid_new = $check_rs->fields['etid'];  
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
        $this->errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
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

      $text = html_entity_decode($text); # htmlentiti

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
        die(json_encode(array('success'=>false, 'msg'=>'Gagal insert temp_soap_data ' . $base->db->errormsg())));

      die(json_encode(array('success'=>true, 'msg'=>'data temp_soap_data berhasil disimpan')));
    }

    function sub_saveTempDataSoapArray($base)
    {
    	//if($this->S['userdata']->pid == 1) $base->db->debug = true;
      # validate_token();

      $regpid = @intval($this->get_var('regpid', ''));
      $tipe   = $this->get_var('tipe', '');
      $id     = $this->get_var('id', array());
      $text   = $this->get_var('text', array());
      $diag   = $this->get_var('diag', '');
      $notes   = $this->get_var('notes', '');
      $qty    = $this->get_var('qty', array());
      $cito   = $this->get_var('cito', array());
      $did    = $this->get_var('did', 'NULL');
      $tsdid  = $this->get_var('tsdid', array());
      $ppid  = $this->get_var('ppid', array());
      $doc_id = $this->get_var('doc_id', 'NULL');
      $dr_anastesi = $this->get_var('dr_anastesi');
      $tgl_sampling = $this->get_var('tgl_sampling');
      $palid   = $this->get_var('palid', '','txt');
      $user   = $this->S['userdata']->pid;

      $type_con = $this->get_var('type_con', '','txt');
      $finish_note = $this->get_var('finish_note', '','txt');

      $perawat_id = $this->get_var('perawat_id');

      $is_disc      = $this->get_var('cdis','f');
      $disc_value   = $this->get_var('discall',0);
      $disc_type   = $this->get_var('disc_type','n');
      // FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] START
      $data_json    = html_entity_decode($this->get_var('data_json', '', 'txt'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
      // FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] END
      if($is_disc=='f')
      {
        $disc_value = 0;
        $disc_type = 'n';
      }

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

        $q = "DELETE FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user AND tipe = 'gizi'";
        $r = $base->dbQuery($q);

        if ( !$r )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Gagal hapus temp_soap_data gizi' . _clearErrorMsg($base->db->errormsg()) )));
        }

        $nvtext = str_replace(array('"',"'"), array('',''), $vtext);

        $q = "INSERT INTO temp_soap_data(regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, user_id, entry_time, notes) 
                                  VALUES($regpid, '$tipe', $id, '$nvtext', $vqty, '$vcito', $did, '$nvtext', $doc_id, $user, 'NOW()', '$notes')";
        $r = $base->dbQuery($q);

        if ( !$r )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Gagal insert temp_soap_data ' . $base->db->errormsg())));
        }

      } elseif($tipe=='rhbs') {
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

        $q = "DELETE FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user AND tipe = 'rhb'";
        $r = $base->dbQuery($q);

        if ( !$r )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Gagal hapus temp_soap_data rehab' . _clearErrorMsg($base->db->errormsg()) )));
        }


        $nvtext = str_replace(array('"',"'"), array('',''), $vtext);
        $nvdiag = str_replace(array('"',"'"), array('',''), $vdiag);

        $q = "INSERT INTO temp_soap_data(regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, user_id, entry_time, notes) 
                                  VALUES($regpid, '$tipe', $id, '$nvtext', $vqty, '$vcito', $did, '$nvdiag', $doc_id, $user, 'NOW()', '$notes')";
        $r = $base->dbQuery($q);

        if ( !$r )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Gagal insert temp_soap_data ' . $base->db->errormsg())));
        }
      } else {

        $q = "DELETE FROM temp_soap_data WHERE  regpid=$regpid AND user_id=$user AND tipe='$tipe'";
        $r = $base->dbQuery($q);

        if ( !$r )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Gagal hapus temp_soap_data ' . $base->db->errormsg())));
        }
        
        foreach ($id as $v)
        {
          if ( $text[$v] ) $vtext = $text[$v];
          else $vtext = '';

          if ( $qty[$v] ) $vqty = $qty[$v];
          else $vqty = 'NULL';

          if ( $cito[$v] ) $vcito = $cito[$v];
          else $vcito = 'f';

          if($ppid[$v]) $vppid = $ppid[$v];
          else $vppid = 0;

          if ( is_array($diag) )
          {
            $vdiag = $diag[$v];
          }
          else
          {
            $vdiag = $diag;
          }

          if($tipe == 'alg'){
            $arrNotes = explode('|||',$notes[$v]);
            $arrAlergi = array(
                'code_alergi' => $arrNotes[0],
                'nama_alergi' => $arrNotes[1],
                'notes_alergi' => $arrNotes[2],
                'category' => $arrNotes[3],
                'reaction' => $arrNotes[4],
                'reaksi_alergi_lain' => $arrNotes[5],
                'ket_alergi_lain' => $arrNotes[6],
                'severity' => $arrNotes[7],
                'clinical' => $arrNotes[8],
                'verif_stat' => $arrNotes[9]
            );
            $notes_alergi = json_encode($arrAlergi);
            $arrNotes = array();
            $arrAlergi = array();
          }

          $nvtext = str_replace(array('"',"'"), array('',''), $vtext);
          $nvdiag = str_replace(array('"',"'"), array('',''), $vdiag);

          $add_value = $add_field = '';
          

          // if($tipe == 'lab' AND $tgl_sampling !='')
          // {
          //    $add_field = ", tgl_konsul";
          //    $add_value = ", '".$tgl_sampling."'";
          // }

	  if($tipe=='tdk'){
		$add_field = ", perawat_id";
		$add_value = ", ".(($perawat_id)?$perawat_id:"null")." ";
	  }

          // FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] START
          if ($tipe == 'lab_pa' && !empty($data_json)) {
            $safe_json = str_replace("'", "''", $data_json);
            $add_field .= ', data_json';
            $add_value .= ", '$safe_json'::jsonb";
          }
          // FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] END

    if($tipe == 'alg'){
      $q = "INSERT INTO temp_soap_data(regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, user_id, entry_time, notes, ppid, is_disc, disc_value, disc_type {$add_field}) 
                                VALUES($regpid, '$tipe', $v, '$nvtext', $vqty, '$vcito', $did, '$nvdiag', $doc_id, $user, 'NOW()', '$notes_alergi', '$vppid', '$is_disc', $disc_value, '$disc_type' {$add_value})";
    }else{
      $q = "INSERT INTO temp_soap_data(regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, user_id, entry_time, notes, ppid, is_disc, disc_value, disc_type {$add_field}) 
                                VALUES($regpid, '$tipe', $v, '$nvtext', $vqty, '$vcito', $did, '$nvdiag', $doc_id, $user, 'NOW()', '$notes', '$vppid', '$is_disc', $disc_value, '$disc_type' {$add_value})";
    }
          $r = $base->dbQuery($q);

          if ( !$r ) break;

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
              if($dr_anastesi[$v]!=''){
                $ttid_anastesi = $base->dbGetone("SELECT ttid FROM person WHERE pid = {$dr_anastesi[$v]}");
              }
              if( $ttid_anastesi == '' ) $ttid_anastesi = 1;

              $sql_pttid_anastesi = "SELECT pttid,tarif_tdk 
                                    FROM poly_tdk_tarif 
                                    WHERE hcid = $hcid AND fgid = $fgid AND ttid = $ttid_anastesi AND ptiid = {$ptiid_anastesi} 
                                      AND DATE(periode_start) <= DATE('".$periode_date."') AND COALESCE(tarif_tdk,0) > 0
                                      AND is_active = 't'
                                    ORDER BY periode_start DESC
                                    LIMIT 1";          
              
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

              $q = "INSERT INTO temp_soap_data(regpid, tipe, data_id, data_text, qty, cito, did, other_notes, doc_id, user_id, entry_time, ptiid_header, notes) 
                    VALUES($regpid, '$tipe', {$ptiid_anastesi}, '$vtext', $vqty, '$vcito', $did, '$vdiag', {$dr_anastesi[$v]}, $user, 'NOW()', $v, '$notes')";
              $r = $base->dbQuery($q);

              if ( !$r ) break;
            } 
          }
          // e: khusus untuk penunjang medis, jika memerlukan dr anastesi
        }

        if ( !$r )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Gagal insert temp_soap_data ' . _clearErrorMsg($base->db->errormsg()) )));
        }

      }

      $checksum = uniqid('',true);

      $cek = $base->dbGetOne("SELECT data_text FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user AND LOWER(tipe) = 'checksum'");

      if ( $cek )
      {
        $ok = $base->dbQuery("UPDATE temp_soap_data SET data_text = '$checksum', other_notes = '$tipe' WHERE LOWER(tipe) = 'checksum' AND regpid = $regpid AND user_id = $user");
        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Update CHECKSUM')));
        }
      }
      else
      {
        $q_i = "INSERT INTO temp_soap_data(regpid, tipe, data_text, other_notes, user_id, entry_time) 
                                    VALUES($regpid, 'checksum', '$checksum', '$tipe', $user, 'NOW()')";
        $ok = $base->dbQuery($q_i);
        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Insert CHECKSUM')));
        }
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'data temp_soap_data berhasil disimpan', 'checksum' => $checksum)));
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

      if ( $tipe == 'orders' )
      {
        # query nya di filter per hari
        $q = "SELECT *
              FROM temp_soap_data x
              WHERE regpid = $regpid AND tipe IN ('lab','lab_pa','rad','tdk','hemo','rhb','gizi','equ','LAB_PERJ','LAB_PERJ_PA','RAD_PERJ')
                AND user_id = $user
                --AND DATE(entry_time) = DATE('$time')
              ORDER BY tipe, cito";
        $r = $base->dbQuery($q);

        $data = array();

        while ( !$r->EOF )
        {
          if ( $r->fields['tipe'] == 'LAB_PERJ' ) {
            $data['lab']['perj'] = $r->fields['data_text'];
          } else if ( $r->fields['tipe'] == 'LAB_PERJ_PA' ) {
            $data['lab_pa']['perj'] = $r->fields['data_text'];
          } else if ( $r->fields['tipe'] == 'RAD_PERJ' ) {
            $data['rad']['perj'] = $r->fields['data_text'];
          } else if ( $r->fields['tipe'] == 'RDT_PERJ' ) {
            $data['rdt']['perj'] = $r->fields['data_text'];
          } else {
            $data[$r->fields['tipe']][] = $r->fields;
          }
          $r->moveNext();
        }
      }
      else
      {

      # query nya di filter per hari
      $q = "SELECT *, -- (SELECT y.doc_id FROM temp_soap_data y WHERE y.ptiid_header = x.data_id AND y.tipe = 'endoscopy') as anas_doc_id
    (CASE WHEN x.tipe = 'endoscopy' THEN x.doc_id ELSE NULL END) AS anas_doc_id
            FROM temp_soap_data x
            WHERE regpid = $regpid AND tipe = '$tipe'
              AND user_id = $user
              --AND DATE(entry_time) = DATE('$time')
            ORDER BY cito, ptiid_header";
      $r = $base->dbQuery($q);

      $data = array();

      while ( !$r->EOF )
      {
        if ($r->fields['tipe'] == 'rehab')
        {
          $param = $r->fields['data_id'] != '' ? $base->dbgetone("SELECT tdkname FROM poly_tdk_list WHERE ptiid = ".$r->fields['data_id']) : '';

          $r->fields['param'] = $param;
        }

        $data[] = $r->fields;
        $r->moveNext();
      }

      # perj_lab , cel jika data lab adalah perjanjian
      $perj = false;
      if ( $tipe == 'lab' )
      {
        $perj = $base->dbGetOne("SELECT data_text FROM temp_soap_data WHERE user_id = $user AND regpid = $regpid AND tipe = 'LAB_PERJ'");
        if ( !$perj ) $perj = false;
      }

      # perj_lab , cel jika data rad adalah perjanjian
      if ( $tipe == 'rad' )
      {
        $perj = $base->dbGetOne("SELECT data_text FROM temp_soap_data WHERE user_id = $user AND regpid = $regpid AND tipe = 'RAD_PERJ'");
        if ( !$perj ) $perj = false;
      }

      if ( $tipe == 'rdt' )
      {
        $perj = $base->dbGetOne("SELECT data_text FROM temp_soap_data WHERE user_id = $user AND regpid = $regpid AND tipe = 'RDT_PERJ'");
        if ( !$perj ) $perj = false;
      }
  }

      header('Content-Type: application/json');

      if ( count($data) > 0 )
        die(json_encode(array('success'=>true, 'data'=>$data, 'perj'=>$perj))); # perj_lab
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
      
      $q = "DELETE FROM temp_soap_data WHERE regpid = $regpid AND tipe = '$tipe' AND user_id = $user --AND DATE(entry_time) = DATE('$time')";
      $r = $base->dbQuery($q);

      if ( !$r ) {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'gagal menghapus temp_soap_data tipe : ' . $tipe)));
      } else {

        $checksum = uniqid('',true);

        $cek = $base->dbGetOne("SELECT data_text FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user AND LOWER(tipe) = 'checksum'");

        if ( $cek )
        {
          $ok = $base->dbQuery("UPDATE temp_soap_data SET data_text = '$checksum', other_notes = '$tipe' WHERE LOWER(tipe) = 'checksum' AND regpid = $regpid AND user_id = $user");
          if ( !$ok )
          {
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Update CHECKSUM')));
          }
        }
        else
        {
          $q_i = "INSERT INTO temp_soap_data(regpid, tipe, data_text, other_notes, user_id, entry_time) 
                                      VALUES($regpid, 'checksum', '$checksum', '$tipe', $user, 'NOW()')";
          $ok = $base->dbQuery($q_i);
          if ( !$ok )
          {
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Insert CHECKSUM')));
          }
        }

        $base->db->commitTrans();
        die(json_encode(array('success'=>true, 'msg'=>'temp_soap_data tipe : '.$tipe.' berhasil dihapus', 'checksum'=>$checksum)));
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

      $q = "SELECT a.odid as id, to_char(a.diag_date, 'DD Mon YYYY') as tgl,date(a.diag_date) as tanggal
                  ,'Rawat Jalan' as tipe, a.create_id
            FROM ops_diagnosa a
              JOIN regpatient b ON a.regpid = b.regpid AND b.is_inpatient IS NOT TRUE
            WHERE b.pid = $pid
            UNION ALL
            SELECT a.kdid as id, to_char(a.tgl_kunjungan, 'DD Mon YYYY') as tgl,date(a.tgl_kunjungan) as tanggal
                  ,'Rawat Inap' as tipe, a.create_id
            FROM kunjungan_dokter a
              JOIN regpatient b ON a.regpid = b.regpid AND b.is_inpatient IS TRUE
            WHERE b.pid = $pid AND a.diagnosa IS NULL /*<> 'Entry to system for billing concern'*/";
      $q = "SELECT x.*, y.name_real as dokter FROM ($q) x, person y WHERE y.pid = x.create_id ORDER BY x.tanggal DESC";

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
      # $base->db->debug = 1;
      # validate_token();

      $title  = $this->get_var('title');
      $id     = @intval($this->get_var('id'));

      /*if ( $title == 'Rawat Jalan' )
      {*/
        if ( $title == 'Rawat Jalan' ) {
          $q = "SELECT get_name(doctor_id) as doc_name, to_char(diag_date, 'DD Month YYYY HH24:MI') as tgl_diag, subjective, objective, assesment, planning, intruksi
                FROM ops_diagnosa
                WHERE odid = $id";
        } else {
          $q = "SELECT get_name(pid) as doc_name, to_char(tgl_kunjungan, 'DD Month YYYY HH24:MI') as tgl_diag, subjective, objective, assesment, planning, intruksi
                FROM kunjungan_dokter
                WHERE kdid = $id";
        }
        $r = $base->dbQuery($q);

        $data = array();

        if (1==2) // ngga di pakai karena sudah pasti formatnya bukan yg sederhana //count(getContents($r->fields['subjective'], '[OTHER]', '[/OTHER]')) == 0 )
        {
          $data['subjective'] = $r->fields['subjective'];
          $data['objective']  = $r->fields['objective'];
          $data['assesment']  = $r->fields['assesment'];
          $data['planning']   = $r->fields['planning'];
          $data['intruksi']   = $r->fields['intruksi'];
        }
        else
        {
          $sub = $obj = $ass = $pla = $int = array();

          ### PARSING SUBJECTIVE
          $cchpi  = getContents($r->fields['subjective'],'[CCHPI]','[/CCHPI]');
          $pmh    = getContents($r->fields['subjective'],'[PMH]','[/PMH]');
          $psh    = getContents($r->fields['subjective'],'[PSH]','[/PSH]');
          $alergi = getContents($r->fields['subjective'],'[ALERGI]','[/ALERGI]');
          $other = getContents($r->fields['subjective'],'[OTHER]','[/OTHER]');

          $sub['Keluhan Utama']               = trim($cchpi[0]);
          // $sub['Riwayat Penyakit Dahulu']     = trim($pmh[0]);
          // $sub['Riwayat Operasi Sebelumnya']  = trim($psh[0]);
          $sub['Riwayat Alergi']              = trim($alergi[0]);
          $sub['Lainnya']                     = trim($other[0]);

          ### PARSING OBJECTIVE
          $vital  = getContents($r->fields['objective'],'[VITAL]','[/VITAL]');
          $pexam  = getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]');
          $sexam  = getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]');
          $obser  = getContents($r->fields['objective'],'[OBSER]','[/OBSER]');
          $o_other  = getContents($r->fields['objective'],'[OTHER]','[/OTHER]');
					$refraksi = getContents($r->fields['objective'],'[REFRAKSI]','[/REFRAKSI]');
          $o_lainnya  = getContents($r->fields['objective'],'[O_LAINNYA]','[/O_LAINNYA]');

          $obj['Tanda Vital']         = trim($vital[0]);
          $obj['Keadaan Umum']        = trim($pexam[0]);
          $obj['Kesadaran']           = trim($sexam[0]);
          $obj['Status Generalis']    = trim($obser[0]);
          $obj['Status Lokalis']      = trim($o_other[0]);
					$obj['Status Oftamologi']   = trim($refraksi[0]);
          $obj['Lainnya']             = trim($o_lainnya[0]);

          ### PARSING ASSESMENT
          $diagnosis_freetext = getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]');
          $diagnosis          = getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
          $problem          = getContents($r->fields['assesment'],'[PROBLEM]','[/PROBLEM]');
          $pnote            = getContents($r->fields['assesment'],'[PNOTE]','[/PNOTE]');
          $a_lainnya            = getContents($r->fields['assesment'],'[OTHER]','[/OTHER]');
          $a_other          = getContents($r->fields['assesment'],'[A_LAINNYA]','[/A_LAINNYA]');
          $exist  = false;
          
          $ass['Diagnosis (Free Text)'] = $diagnosis_freetext[0];//trim($problem[0]);
          $ass['Diagnosis (ICD 10)']    = trim($diagnosis[0]);
          $ass['Diagnosis Banding']     = trim($pnote[0]);
          $ass['Lainnya']               = trim($a_lainnya[0]);
          // $ass['Problem']             = trim($problem[0]);
          // $ass['Progress Note']       = trim($pnote[0]);

          ### PARSING PLANNING
          $order      = getContents($r->fields['planning'],'[ORDER]','[/ORDER]');
          $advice     = getContents($r->fields['planning'],'[ADVICE]','[/ADVICE]');
          $konsul     = getContents($r->fields['planning'],'[KONSUL]','[/KONSUL]');
          $orderokvk  = getContents($r->fields['planning'],'[ORDEROKVK]','[/ORDEROKVK]');
          $prescrip   = getContents($r->fields['planning'],'[PRESCRIP]','[/PRESCRIP]');
          $p_other    = getContents($r->fields['planning'],'[OTHER]','[/OTHER]');
          $exist  = false;
          
          $pla['Instruksi']       = trim($order[0]);
          $pla['Rencana Terapi']  = trim($advice[0]);
          $pla['Konsul Internal'] = trim($konsul[0]);
          $pla['Order OK / VK']   = trim($orderokvk[0]);
          $pla['Peresepan Obat']  = trim($prescrip[0]);
          $pla['Lainnya']         = trim($p_other[0]);

          $i_target    = getContents($r->fields['intruksi'],'[TARGET]','[/TARGET]');
          $int['Target Terukur'] = trim($i_target[0]);

          $data['subjective'] = $sub;
          $data['objective']  = $obj;
          $data['assesment']  = $ass;
          $data['planning']   = $pla;
          $data['intruksi']   = $int;
        }

        #die(json_encode(array('success'=>true, 'data'=>$data, 'doc_name'=>$r->fields['doc_name'], 'tgl_diag'=>$r->fields['tgl_diag'],'tipe'=>'Rawat Jalan')));
        die(json_encode(array('success'=>true, 'data'=>$data, 'doc_name'=>$r->fields['doc_name'], 'tgl_diag'=>$r->fields['tgl_diag'],'tipe'=>$title)));
      /*}
      else
      {
        $q = "SELECT diagnosa, get_name(pid) as doc_name, to_char(tgl_kunjungan, 'DD Month YYYY HH24:MI') as tgl_diag, subjective, objective, assesment, planning
              FROM kunjungan_dokter
              WHERE kdid = $id";
        $r = $base->dbQuery($q);


        die(json_encode(array('success'=>true, 'data'=>$r->fields, 'doc_name'=>$r->fields['doc_name'], 'tgl_diag'=>$r->fields['tgl_diag'],'tipe'=>'Rawat Inap')));
      }*/
    }

    function sub_apiGetCatper($base)
    {
      # $base->db->debug = true;
      # validate_token();

      $regpid = intval($this->get_var('regpid'));
      $pid = intval($this->get_var('pid'));
      $is_all = $this->get_var('all') == 't';

      if ( !$regpid && !$is_all )
        die(json_encode(array('success'=>false, 'msg'=>'regpid kosong')));
      if ( $is_all && !$pid )
        die(json_encode(array('success'=>false, 'msg'=>'pid kosong')));

			$addSQL = "";
      if ($regpid && !$is_all) $addSQL .= " AND b.regpid = $regpid";
      if ($pid && $is_all) $addSQL .= " AND b.pid = $pid";

      $sql = "SELECT to_char(a.create_time,'YYYY-MM-dd HH24:MI') as tgl_input
                , to_char(a.diag_date,'YYYY-MM-dd HH24:MI') as tgl
                , a.diagnosa
                , a.tindakan
                , get_name(a.doctor_id) as perawat
                , CASE WHEN a.shift = '1' THEN 'Pagi' WHEN a.shift = '2' THEN 'Siang' WHEN a.shift = '3' THEN 'Malam' END as shift 
                , to_char(a.diag_date,'HH24:MI') as jam
                , a.odid,a.doctor_id
								, b.no_reg, c.name_formal
              FROM ops_diagnosa a,regpatient b, department c
              WHERE a.regpid = b.regpid AND b.current_dept_nr = c.did AND a.is_perawat = 't' $addSQL
              ORDER BY a.diag_date";
      $rs = $base->dbQuery($sql);

      $data = array();

      while ( !$rs->EOF )
      {

				if($this->S['userdata']->pid==1){
					$boleh_hapus = 't';
				}else{
					if($this->S['userdata']->pid== $rs->fields['doctor_id']){
						$boleh_hapus = 't';
					}else{
						$boleh_hapus = 'f';
					}
				}
        $data[] = array(
          $rs->fields['tgl_input'],
          $rs->fields['no_reg'],
          $rs->fields['name_formal'],
          $rs->fields['tgl'],
          nl2br($rs->fields['diagnosa']),
          $rs->fields['perawat'],
          $rs->fields['shift'],
          $rs->fields['odid'],
					$boleh_hapus,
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

    // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
    public function sub_apiSaveSBAR($base)
    {
      $regpid                   = $this->get_var('regpid', '', 'int');
      $situation                = $this->get_var('situation', '', 'string');
      $background               = $this->get_var('background', '', 'string');
      $assesment                = $this->get_var('assesment', '', 'string');
      $recommendation           = $this->get_var('recommendation', '', 'string');
      $need_verif               = $this->get_var('need_verif', '', 'string') == 't' ? 't' : 'f';
      $verifikator_id           = $this->get_var('verifikator_id', '', 'int');
      $cara_pemberian_instruksi = $this->get_var('cara_pemberian_instruksi', 'Telepon', 'string');
      $sudah_baca_ulang         = $this->get_var('sudah_baca_ulang', '', 'string') == 't' ? 't' : 'f';
      $user                     = $_SESSION['userdata']->pid;

      if ( !$regpid )
        die(json_encode(array('success'=>false, 'msg'=>'regpid kosong')));

      if ( !$verifikator_id )
        $verifikator_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");

      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();

      $record = array();
      $record['regpid']                   = $regpid;
      $record['situation']                = $situation;
      $record['background']               = $background;
      $record['assesment']                = $assesment;
      $record['recommendation']           = $recommendation;
      $record['need_verif']               = $need_verif;
      $record['verifikator_id']           = $verifikator_id;
      $record['cara_pemberian_instruksi'] = $cara_pemberian_instruksi;
      $record['tbak_baca_ulang']          = $sudah_baca_ulang;
      $record['create_id']                = $user;
      $record['create_time']              = date('Y-m-d H:i:s');

      $sql  = "SELECT * FROM sbar WHERE 1 = 2";
      $rs   = $base->dbQuery($sql);
      $sqli = $base->db->GetInsertSQL($rs, $record);
      $ok   = $base->dbQuery($sqli);

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        $base->kcfg['soft_error'] = false;
        die(json_encode(array('success'=>false, 'msg'=>'SBAR gagal disimpan')));
      }

      $base->db->commitTrans();
      $base->kcfg['soft_error'] = false;
      die(json_encode(array('success'=>true, 'msg'=>'SBAR berhasil disimpan')));
    }

    public function sub_apiDeleteSBAR($base)
    {
      $id   = $this->get_var('id', '', 'int');
      $user = $_SESSION['userdata']->pid;

      if ( !$id )
        die(json_encode(array('success'=>false, 'msg'=>'id kosong')));

      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]: Hapus SBAR hanya untuk admin pid 1
      if ( $user != 1 )
        die(json_encode(array('success'=>false, 'msg'=>'Anda tidak memiliki akses untuk menghapus SBAR')));

      $base->db->beginTrans();

      $ok = $base->dbQuery("INSERT INTO sbar_backup SELECT nextval('sbar_backup_sbbid_seq'::regclass), *, $user AS delete_id, 'NOW()' AS delete_time FROM sbar WHERE sbarid = $id");
      if ( $ok ) $ok = $base->dbQuery("DELETE FROM sbar WHERE sbarid = $id");

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'SBAR gagal dihapus')));
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'SBAR berhasil dihapus')));
    }

    public function sub_apiTbakBacaUlangSBAR($base)
    {
      $id   = $this->get_var('id', '', 'int');
      $user = $_SESSION['userdata']->pid;

      if ( !$id )
        die(json_encode(array('success'=>false, 'msg'=>'id kosong')));

      // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: cegah aksi ganda - jangan disimpan ulang jika sudah dicentang
      $sudah_baca_ulang = $base->dbGetOne("SELECT tbak_baca_ulang FROM sbar WHERE sbarid = $id");
      if ( $sudah_baca_ulang == 't' )
        die(json_encode(array('success'=>false, 'msg'=>'TBAK "Baca ulang dan Konfirmasi" sudah pernah disimpan sebelumnya')));

      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();

      $sql = "SELECT * FROM sbar WHERE sbarid = $id";
      $rs  = $base->dbQuery($sql);

      $record = array();
      $record['tbak_baca_ulang'] = 't';
      $record['modify_id']       = $user;
      $record['modify_time']     = date('Y-m-d H:i:s');

      $sqlu = $base->db->GetUpdateSQL($rs, $record);
      $ok   = $base->dbQuery($sqlu);

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        $base->kcfg['soft_error'] = false;
        die(json_encode(array('success'=>false, 'msg'=>'TBAK "Baca ulang dan Konfirmasi" gagal disimpan')));
      }

      $base->db->commitTrans();
      $base->kcfg['soft_error'] = false;
      die(json_encode(array('success'=>true, 'msg'=>'TBAK "Baca ulang dan Konfirmasi" berhasil disimpan')));
    }

    public function sub_apiVerifikasiSBAR($base)
    {
      $id   = $this->get_var('id', '', 'int');
      $user = $_SESSION['userdata']->pid;

      if ( !$id )
        die(json_encode(array('success'=>false, 'msg'=>'id kosong')));

      $sbar_row = $base->dbQuery("SELECT verifikator_id, tbak_baca_ulang, tbak_konfirmasi FROM sbar WHERE sbarid = $id");
      if ( $sbar_row->fields['verifikator_id'] != $user && $user != 1 )
        die(json_encode(array('success'=>false, 'msg'=>'Hanya dokter Verifikator atau admin yang bisa melakukan Verifikasi')));
      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]: blocking - tidak bisa Verifikasi sebelum TBAK "Baca ulang dan Konfirmasi" dilakukan
      if ( $sbar_row->fields['tbak_baca_ulang'] != 't' )
        die(json_encode(array('success'=>false, 'msg'=>'TBAK "Baca ulang dan Konfirmasi" harus dilakukan terlebih dahulu sebelum Verifikasi')));
      // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: cegah aksi ganda - jangan verifikasi ulang entry yang sudah diverifikasi
      if ( $sbar_row->fields['tbak_konfirmasi'] == 't' )
        die(json_encode(array('success'=>false, 'msg'=>'SBAR ini sudah diverifikasi sebelumnya')));
      $sudah_ada_revisi = $base->dbGetOne("SELECT TRUE FROM sbar_log WHERE sbarid = $id AND tipe = 'revisi'");
      if ( $sudah_ada_revisi == 't' )
        die(json_encode(array('success'=>false, 'msg'=>'SBAR ini sudah diselesaikan lewat Revisi')));

      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();

      $sql = "SELECT * FROM sbar WHERE sbarid = $id";
      $rs  = $base->dbQuery($sql);

      $record = array();
      $record['tbak_konfirmasi'] = 't';
      $record['modify_id']       = $user;
      $record['modify_time']     = date('Y-m-d H:i:s');

      $sqlu = $base->db->GetUpdateSQL($rs, $record);
      $ok   = $base->dbQuery($sqlu);

      if ( $ok ) $ok = $base->dbQuery("INSERT INTO sbar_log(sbarid, tipe, create_id, create_time) VALUES ($id, 'verifikasi', $user, 'NOW()')");

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        $base->kcfg['soft_error'] = false;
        die(json_encode(array('success'=>false, 'msg'=>'Verifikasi SBAR gagal')));
      }

      $base->db->commitTrans();
      $base->kcfg['soft_error'] = false;
      die(json_encode(array('success'=>true, 'msg'=>'SBAR berhasil diverifikasi')));
    }

    public function sub_apiRevisiSBAR($base)
    {
      $id      = $this->get_var('id', '', 'int');
      $catatan = $this->get_var('catatan', '', 'string');
      $user    = $_SESSION['userdata']->pid;

      if ( !$id )
        die(json_encode(array('success'=>false, 'msg'=>'id kosong')));
      if ( trim($catatan) == '' )
        die(json_encode(array('success'=>false, 'msg'=>'Catatan revisi tidak boleh kosong')));

      $sbar_row = $base->dbQuery("SELECT verifikator_id, tbak_baca_ulang, tbak_konfirmasi FROM sbar WHERE sbarid = $id");
      if ( $sbar_row->fields['verifikator_id'] != $user && $user != 1 )
        die(json_encode(array('success'=>false, 'msg'=>'Hanya dokter Verifikator atau admin yang bisa melakukan Revisi')));
      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]: blocking - tidak bisa Revisi sebelum TBAK "Baca ulang dan Konfirmasi" dilakukan
      if ( $sbar_row->fields['tbak_baca_ulang'] != 't' )
        die(json_encode(array('success'=>false, 'msg'=>'TBAK "Baca ulang dan Konfirmasi" harus dilakukan terlebih dahulu sebelum Revisi')));
      // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: cegah aksi ganda - jangan revisi ulang entry yang sudah selesai
      if ( $sbar_row->fields['tbak_konfirmasi'] == 't' )
        die(json_encode(array('success'=>false, 'msg'=>'SBAR ini sudah diverifikasi sebelumnya')));
      $sudah_ada_revisi = $base->dbGetOne("SELECT TRUE FROM sbar_log WHERE sbarid = $id AND tipe = 'revisi'");
      if ( $sudah_ada_revisi == 't' )
        die(json_encode(array('success'=>false, 'msg'=>'SBAR ini sudah pernah direvisi sebelumnya')));

      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();

      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]: Revisi TIDAK mengubah tbak_konfirmasi - Verifikasi dan Revisi adalah 2 pilihan independen,
      // SBAR dianggap selesai jika salah satu sudah dilakukan (dihitung di query/tampilan, bukan dengan menyamakan datanya)
      $ok = $base->dbQuery("INSERT INTO sbar_log(sbarid, tipe, catatan, create_id, create_time) VALUES ($id, 'revisi', '".addslashes($catatan)."', $user, 'NOW()')");

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        $base->kcfg['soft_error'] = false;
        die(json_encode(array('success'=>false, 'msg'=>'Revisi SBAR gagal disimpan')));
      }

      $base->db->commitTrans();
      $base->kcfg['soft_error'] = false;
      die(json_encode(array('success'=>true, 'msg'=>'Revisi SBAR berhasil disimpan')));
    }
    // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END

    # readback
    function sub_apiVerifSOAP ($base)
    {
      # $base->db->debug = true;

      $id = intval($this->get_var('id'));
      $source = strtolower($this->get_var('source'));
      $inp = $this->get_var('inp');
      $user_id = $_SESSION['userdata']->pid;

      if ( $inp == 't' )
      {
        $table = 'kunjungan_dokter';
        $table_id = 'kdid';

        if ( $source != 'dokter' )
        {
          $table = 'ops_catper';
          $table_id = 'catperid';
        }
      }
      else
      {
        $table = 'ops_diagnosa';
        $table_id = 'odid';

        if ( $source != 'dokter' )
        {
          $table = 'ops_diagnosa_perawat';
          $table_id = 'odpid';
        }
      }

      if ( !$id )
        die(json_encode(array('success' => false, 'msg' => 'id kosong')));

      $cek_verif = $base->dbGetone("SELECT is_verif FROM $table WHERE $table_id = ".$id);
      $verif_by = $this->S['userdata']->pid;
      $verif_time = 'NOW()';

      # if ( $source != 'perawat')
      #  die(json_encode(array('success' => false, 'msg' => 'Verifikasi Khusus SOAP Perawat')));
              
      if ( $cek_verif == 't' )
        die(json_encode(array('success' => false, 'msg' => 'SOAP Sudah Diverifikasi')));

      $base->db->BeginTrans();
      $sql = "UPDATE $table SET is_verif = 't', verif_time = '$verif_time', modify_id = $user_id /*, modify_time = 'NOW()'*/ WHERE $table_id = ".$id;
      $ok = $base->dbQuery($sql);

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success' => false, 'msg' => 'proses verifikasi GAGAL')));
      }
      else
      {
        $base->db->commitTrans();
        die(json_encode(array(
					'success' => true,
					'msg' => 'verifikasi berhasil diproses',
					'data' => array(
						'verif_date' => date('d F Y'),
						'verif_time' => date('H:i'),
						'verif_by' => $_SESSION['userdata']->real_name,
					),
				)));
      }
    }

    function sub_apiVerifDPJP ($base)
    {
//       $base->db->debug = true;

      $adlid = intval($this->get_var('adlid'));
      
      $user_id = $_SESSION['userdata']->pid;

      if( !$adlid )
        die(json_encode(array('success' => false, 'msg' => 'adlid kosong')));

      $cek_verif = $base->dbGetone("SELECT is_verif FROM askep_data_list WHERE adlid = ".$adlid);
      $verif_by = $this->S['userdata']->pid;
      $verif_time = 'NOW()';

      # if ( $source != 'perawat')
      #  die(json_encode(array('success' => false, 'msg' => 'Verifikasi Khusus SOAP Perawat')));
              
      if ( $cek_verif == 't' )
        die(json_encode(array('success' => false, 'msg' => 'Assesment Sudah Diverifikasi')));

      $base->db->BeginTrans();
      $sql = "UPDATE askep_data_list SET is_verif = 't', verif_time = '$verif_time', modify_time = 'NOW()' WHERE adlid = ".$adlid;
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
						$coaid_doctor  = $base->dbgetone("SELECT coaid_doctor FROM department_coa WHERE did = 23 AND mytype = 'consult_in'");
            $konsultasi = 'Konsultasi';
          }
          else
          {
            $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'treatment_in'");
            $coaid_cost   = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 23 AND mytype = 'treatment_in'");
            $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 23 AND mytype = 'treatment_in'");
						$coaid_doctor  = $base->dbgetone("SELECT coaid_doctor FROM department_coa WHERE did = 23 AND mytype = 'treatment_in'");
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
						$coaid_doctor  = $base->dbgetone("SELECT coaid_doctor FROM department_coa WHERE did = 23 AND mytype = 'consult_out'");
            $konsultasi = 'Konsultasi';
          }
          else
          {
            $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'treatment_out'");
            $coaid_cost   = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 23 AND mytype = 'treatment_out'");
            $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 23 AND mytype = 'treatment_out'");
						$coaid_doctor  = $base->dbgetone("SELECT coaid_doctor FROM department_coa WHERE did = 23 AND mytype = 'treatment_out'");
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
				$rec["coaid_doctor"]      =   $coaid_doctor;
        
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
//        $alert = $base->getLang('TINDAKAN SUDAH DIKONFIRMASI');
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
	   if($from!='patient'){
		   die("<script>alert('".$alert."');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>"); 
	   }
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
      $sql = "SELECT paket_parent_ptid,pttid,doctor_id, ppid FROM hemodialisa_tindakan_list WHERE ptid = ".$ptid;
      $rs_hemo = $base->dbquery($sql);
      
      $paket_parent = $rs_hemo->fields['paket_parent_ptid'];
      $pttid = $rs_hemo->fields['pttid'];
      $doctor_id = $rs_hemo->fields['doctor_id'];
      $ppid = $rs_hemo->fields['ppid'];
      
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
                          skb, periode_id, hcid, fgid
                      FROM poly_tdk_tarif 
                      WHERE pttid = ".$pttid); 
        
        $ptiid = $rs_tarif->fields['ptiid'];
        $hcid = $rs_tarif->fields['hcid'];
        $fgid = $rs_tarif->fields['fgid'];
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
                
        $cost_dr_orig      = $cost_dr;
        $cost_jp_orig      = $cost_jp;
        $sales_bahp_orig   = $sales_bahp;
        $cost_other_orig   = $cost_other;
        $sales_rs_orig     = $sales_rs;
        $kso_orig          = $kso;

        // kondisi kalau paket rawat
        if($ppid > 0)
        {
            // cek paketnya masih ada atau udah di hapus
            $rs_pp = $base->dbquery("SELECT ppid, prid FROM paket_pasien WHERE regpid = ".$regpid." AND ppid = ".$ppid);

            $ppid = $rs_pp->fields['ppid'];
            $prid = $rs_pp->fields['prid'];
                    
            if($ppid > 0)
            {
                $my_is_paket = 't';
                      
                $rs_tarif_paket = $base->dbquery("SELECT *
                                                  FROM paket_rawat_detail
                                                  WHERE prid = ".$prid." AND hcid = ".$hcid." AND fgid = ".$fgid."
                                                          AND bphid = 42 AND item_id = ".$ptiid);
                                                    
                $tarif          = 0;
                $cost_dr        = $rs_tarif_paket->fields['cost_dr'];
                $sales_rs       = 0;
                $sales_paket    = $rs_tarif_paket->fields['sales_rs'];
                $cost_jp        = 0;
                $sales_bahp     = 0;
                $cost_other     = 0;
                        
                $coaid_paket_sales = $coaid;
                $coaid_paket_cost  = $coaid_cost; 
            }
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

        $rec["cost_dr_orig"] = number_format($cost_dr_orig,0,'','');
        $rec["cost_jp_orig"] = number_format($cost_jp_orig,0,'','');
        $rec["sales_bahp_orig"] = number_format($sales_bahp_orig,0,'','');
        $rec["cost_other_orig"] = number_format($cost_other_orig,0,'','');
        $rec["sales_rs_orig"] = number_format($sales_rs_orig,0,'','');

        $rec["base_id"] = $ptiid;
        $rec["coaid"] = $coaid;
        $rec["coaid_cost"] = $coaid_cost;
        $rec["coaid_charges"] = $coaid_charges;
        $rec["is_dijamin"] = ($ifirm_id > 0) ? 't' : 'f';
        $rec["create_id"] = $_SESSION['userdata']->pid;
        $rec["modify_id"] = $_SESSION['userdata']->pid;
        
        $rec["kso"] = number_format($kso,0,'','');
        $rec["kso_orig"] = number_format($kso_orig,0,'','');
        
        $rec["periode_id"] = $periode_id;
        
        $rec["coaid_cost_jp"]     =   $coaid_cost_jp ;
        $rec["coaid_cost_other"]  =   $coaid_cost_other;
        $rec["coaid_sales_bahp"]  =   $coaid_sales_bahp;

        $rec["ppid"]                =   $ppid;  
        $rec["is_paket"]            =   $my_is_paket;  
        $rec["sales_paket"]         =   $sales_paket;        
        $rec["coaid_paket_sales"]   =   $coaid_paket_sales;
        $rec["coaid_paket_cost"]    =   $coaid_paket_cost;
        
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
      $is_admin   = $this->S['userdata']->is_admin == 't' ? 1 : 0;
      $user       = $_SESSION['userdata']->pid;

      if ( !$pid ) { die(json_encode(array('success'=>false, 'msg'=>'PID kosong'))); }

      $condition = " AND b.pid = $pid ";
      // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] START
      // Hanya ambil SOAP pada rentang tanggal tertentu (default 30 hari terakhir) agar respons tidak membengkak
      $start_date_param = $this->get_var('start_date', '', 'string');
      $end_date_param   = $this->get_var('end_date', '', 'string');
      $start_dt = DateTime::createFromFormat('d-m-Y', $start_date_param);
      $end_dt   = DateTime::createFromFormat('d-m-Y', $end_date_param);

      if ( !$start_dt || !$end_dt )
      {
        $end_dt   = new DateTime();
        $start_dt = new DateTime('-3 month');
      }

      $start_dt->setTime(0, 0, 0);
      $end_dt->setTime(0, 0, 0);

      if ( $start_dt > $end_dt )
      {
        die(json_encode(array('success'=>false, 'msg'=>'Tanggal mulai tidak boleh lebih dari tanggal akhir')));
      }

      // Nonaktif maksimal filter
      /*$max_range_days = 731;
      if ( $start_dt->diff($end_dt)->days > $max_range_days )
      {
        die(json_encode(array('success'=>false, 'msg'=>'Rentang tanggal maksimal 2 tahun')));
      }*/

      $end_next_dt  = clone $end_dt;
      $end_next_dt->modify('+1 day');
      $start_sql    = $start_dt->format('Y-m-d');
      $end_next_sql = $end_next_dt->format('Y-m-d');
      // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] END

      $q = "SELECT a.pid as doctor_id,a.subjective, a.objective, a.assesment, a.planning, intruksi, is_verif -- readback
                  , NULL AS verif_date
                  , NULL AS verif_time
                  , d.name_real AS verif_by -- readback
		  , verif_by as verif_id
                  , TO_CHAR(a.modify_time, 'DD Month YYYY') as diag_date_ori
                  , TO_CHAR(a.modify_time, 'HH24:MI:SS') as diag_time_ori
                  , (CASE WHEN a.modify_id <> 0 THEN e.name_real ELSE '' END) as modified_by
                  , a.tgl_kunjungan AS diagnosa_date
                  , TO_CHAR(a.tgl_kunjungan, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.tgl_kunjungan, 'HH24:MI:SS') as diag_time
                  , a.kdid as id, doc.name_real as doctor
                  , 'Dokter' as source
                  , 0 as gambar
                  , c.name_formal || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                  , b.doctor_id AS doc_dpjp
                  , b.regpid AS regpid_from -- hapus_soap_dokter
                  , rev
                  , NULL::integer as verifikator_id -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , NULL::varchar as verifikator_name -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                  , NULL::boolean as tbak_baca_ulang -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                  , NULL::boolean as tbak_konfirmasi -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
	    FROM kunjungan_dokter a
	    INNER JOIN regpatient b ON b.regpid = a.regpid
	    JOIN department c ON b.current_dept_nr = c.did
	    LEFT JOIN person d ON a.verif_by = d.pid
	    LEFT JOIN person e ON a.modify_id = e.pid
	    LEFT JOIN person doc ON a.pid = doc.pid
            WHERE 1 = 1 AND a.status IS NULL $condition AND a.tgl_kunjungan >= '$start_sql' AND a.tgl_kunjungan < '$end_next_sql' -- BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI]
            UNION ALL
            SELECT a.create_id as doctor_id,a.subjective, a.objective, a.assesment, a.planning, a.intruksi, a.is_verif
                  , TO_CHAR(a.verif_time, 'DD Month YYYY') as verif_date
                  , TO_CHAR(a.verif_time, 'HH24:MI') as verif_time
                  , d.name_real as verif_by
		  , a.verif_by as verif_id
                  , TO_CHAR(a.modify_time, 'DD Month YYYY') as diag_date_ori
                  , TO_CHAR(a.modify_time, 'HH24:MI:SS') as diag_time_ori
                  , (CASE WHEN a.modify_id <> 0 THEN e.name_real ELSE '' END) as modified_by
                  , a.create_time AS diagnosa_date
                  , TO_CHAR(a.create_time, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.create_time, 'HH24:MI:SS') as diag_time
                  , a.catperid as id, doc.name_real as doctor
                  , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis' 
                       WHEN is_fisioterapi = 't' THEN 'Fisioterapi' 
                       WHEN is_gizi = 't' THEN 'Gizi' 
                       WHEN is_speech = 't' THEN 'Speech Therapist' -- task_soap_perawat
                       WHEN is_occupation = 't' THEN 'Occupation Therapist' -- task_soap_perawat
                       ELSE 'Perawat' END) as source
                  , 0 as gambar
                  , c.name_formal || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                  , b.doctor_id AS doc_dpjp
                  , b.regpid AS regpid_from -- hapus_soap_dokter
                  , rev
                  , NULL::integer as verifikator_id -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , NULL::varchar as verifikator_name -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                  , NULL::boolean as tbak_baca_ulang -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                  , NULL::boolean as tbak_konfirmasi -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
	    FROM ops_catper a
	    INNER JOIN regpatient b ON b.regpid = a.regpid
            JOIN department c ON b.current_dept_nr = c.did
	    LEFT JOIN person d ON a.verif_by = d.pid
	    LEFT JOIN person e ON a.modify_id = e.pid
            LEFT JOIN person doc ON a.create_id::integer = doc.pid
            WHERE 1 = 1 $condition AND a.create_time >= '$start_sql' AND a.create_time < '$end_next_sql' -- BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI]
            UNION ALL
            SELECT a.doctor_id, a.subjective, a.objective, a.assesment, a.planning, intruksi, is_verif -- readback
                , NULL AS verif_date
                , NULL AS verif_time
                , NULL AS verif_by
		, a.verif_by as verif_id
                , TO_CHAR(a.modify_time, 'DD Month YYYY') as diag_date_ori
                , TO_CHAR(a.modify_time, 'HH24:MI:SS') as diag_time_ori
                , (CASE WHEN a.modify_id <> 0 THEN d.name_real ELSE '' END) as modified_by
                , a.diag_date AS diagnosa_date
                , TO_CHAR(a.diag_date, 'DD Month YYYY') as diag_date
                , TO_CHAR(a.diag_date, 'HH24:MI:SS') as diag_time
                , a.odid as id, doc.name_real as doctor
                , 'Dokter' as source
                , a.odid as gambar
                , c.name_formal || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                , b.doctor_id AS doc_dpjp
                , b.regpid AS regpid_from -- hapus_soap_dokter
                , rev
                , NULL::integer as verifikator_id -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , NULL::varchar as verifikator_name -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                , NULL::boolean as tbak_baca_ulang -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                , NULL::boolean as tbak_konfirmasi -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
	    FROM ops_diagnosa a
	    INNER JOIN regpatient b ON b.regpid = a.regpid
	    JOIN department c ON b.current_dept_nr = c.did
	    LEFT JOIN person d ON a.modify_id = d.pid
            LEFT JOIN person doc ON a.doctor_id::integer = doc.pid
            WHERE 1 = 1 $condition AND is_perawat is false AND a.diag_date >= '$start_sql' AND a.diag_date < '$end_next_sql' -- BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI]
            UNION ALL
            SELECT a.create_id as doctor_id,a.subjective, a.objective, a.assesment, a.planning, a.intruksi, a.is_verif
                  , TO_CHAR(a.verif_time, 'DD Month YYYY') as verif_date
                  , TO_CHAR(a.verif_time, 'HH24:MI') as verif_time
                  , d.name_real as verif_by
		  , a.verif_by as verif_id
                  , TO_CHAR(a.modify_time, 'DD Month YYYY') as diag_date_ori
                  , TO_CHAR(a.modify_time, 'HH24:MI:SS') as diag_time_ori
                  , (CASE WHEN a.modify_id <> 0 THEN e.name_real ELSE '' END) as modified_by
                  , a.diag_date AS diagnosa_date
                  , TO_CHAR(a.diag_date, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.diag_date, 'HH24:MI:SS') as diag_time
                  , a.odpid as id, doc.name_real as doctor

                  -- myTask : soap perawat dept
                  , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis' 
                     WHEN is_fisio = 't' THEN 'Fisioterapi' 
                     WHEN is_gizi = 't' THEN 'Gizi' 
                     WHEN is_speech = 't' THEN 'Speech Therapist'
                     WHEN is_occupation = 't' THEN 'Occupation Therapist'
                     ELSE 'Perawat' END) as source
                  , 0 as gambar
                  , c.name_formal || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                  , b.doctor_id AS doc_dpjp
                  , b.regpid AS regpid_from -- hapus_soap_dokter
                  , rev
                  , NULL::integer as verifikator_id -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                    , NULL::varchar as verifikator_name -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                  , NULL::boolean as tbak_baca_ulang -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
                  , NULL::boolean as tbak_konfirmasi -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
	    FROM ops_diagnosa_perawat a
	    INNER JOIN regpatient b ON b.regpid = a.regpid
	    JOIN department c ON b.current_dept_nr = c.did
	    LEFT JOIN person d ON a.verif_by = d.pid
	    LEFT JOIN person e ON a.modify_id = e.pid
            LEFT JOIN person doc ON a.create_id::integer = doc.pid
            WHERE 1 = 1 $condition AND a.diag_date >= '$start_sql' AND a.diag_date < '$end_next_sql' -- BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI]
            UNION ALL
            -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
            SELECT a.create_id as doctor_id, a.situation as subjective, a.background as objective, a.assesment, a.recommendation as planning
                  , NULL as intruksi, false as is_verif
                  , NULL as verif_date
                  , NULL as verif_time
                  , NULL as verif_by
                  , NULL::integer as verif_id
                  , TO_CHAR(a.modify_time, 'DD Month YYYY') as diag_date_ori
                  , TO_CHAR(a.modify_time, 'HH24:MI:SS') as diag_time_ori
                  , (CASE WHEN a.modify_id IS NOT NULL THEN get_name(a.modify_id) ELSE '' END) as modified_by
                  , a.create_time AS diagnosa_date
                  , TO_CHAR(a.create_time, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.create_time, 'HH24:MI:SS') as diag_time
                  , a.sbarid as id, get_name(a.create_id) as doctor
                  , 'SBAR' as source
                  , NULL::integer as gambar
                  , c.name_formal || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                  , b.doctor_id AS doc_dpjp
                  , b.regpid AS regpid_from
                  , 0 as rev
                  , a.verifikator_id
                  , get_name(a.verifikator_id) as verifikator_name
                  , a.tbak_baca_ulang
                  , a.tbak_konfirmasi
	    FROM sbar a
	    INNER JOIN regpatient b ON b.regpid = a.regpid
	    JOIN department c ON b.current_dept_nr = c.did
            WHERE 1 = 1 $condition AND a.create_time >= '$start_sql' AND a.create_time < '$end_next_sql' -- BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI]
            -- FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END
            ORDER BY diagnosa_date DESC";
      $r = $base->dbQuery($q);

      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
      $sbar_logs_by_id = array();
      $rs_sbar_log = $base->dbQuery("SELECT l.sbarid, l.tipe, l.catatan, get_name(l.create_id) as petugas
                                        , to_char(l.create_time,'DD FMMonth YYYY HH24:MI:SS') as tgl
                                      FROM sbar_log l
                                      INNER JOIN sbar s ON s.sbarid = l.sbarid
                                      INNER JOIN regpatient rp ON rp.regpid = s.regpid
                                      WHERE rp.pid = $pid
                                        AND s.create_time >= '$start_sql' AND s.create_time < '$end_next_sql' -- BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI]
                                      ORDER BY l.create_time ASC");
      while ( !$rs_sbar_log->EOF )
      {
        $sbar_logs_by_id[$rs_sbar_log->fields['sbarid']][] = array(
          'tipe'         => $rs_sbar_log->fields['tipe'],
          'tipeLabel'    => $rs_sbar_log->fields['tipe'] == 'verifikasi' ? 'Verifikasi' : 'Revisi',
          'isVerifikasi' => $rs_sbar_log->fields['tipe'] == 'verifikasi',
          'catatan'      => $rs_sbar_log->fields['catatan'],
          'petugas'      => $rs_sbar_log->fields['petugas'],
          'tgl'          => $rs_sbar_log->fields['tgl'],
        );
        $rs_sbar_log->moveNext();
      }
      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END

      $data = array();

      if( $r->EOF )
      {
        // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] START
        die(json_encode(array('success' => true, 'data' => json_encode(array('DataSOAP' => array())), 'empty' => true, 'start_date' => $start_dt->format('d-m-Y'), 'end_date' => $end_dt->format('d-m-Y'))));
        // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] END
      }
      else
      {
        while ( !$r->EOF )
        {
          $sub = $obj = $ass = $pla = $int = array();
          $is_sbar = $r->fields['source'] == 'SBAR'; // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
          // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]: SBAR dianggap selesai jika sudah Verifikasi ATAU Revisi (bisa pilih salah satu, bukan revisi = otomatis verifikasi)
          $sbar_log_row    = isset($sbar_logs_by_id[$r->fields['id']]) ? $sbar_logs_by_id[$r->fields['id']] : array();
          $sbar_ada_revisi     = false;
          $sbar_tgl_verifikasi = '';
          foreach ( $sbar_log_row as $sbar_log_item )
          {
            if ( $sbar_log_item['tipe'] == 'revisi' )
              $sbar_ada_revisi = true;
            $sbar_tgl_verifikasi = $sbar_log_item['tgl']; // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]: log terakhir (urut ASC) = tanggal jam Verifikasi/Revisi terbaru
          }

          ### PARSING SUBJECTIVE
          # GET CONTENT BETWEEN CERTAIN TAGS
          $cchpi  = getContents($r->fields['subjective'],'[CCHPI]','[/CCHPI]');
          // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
          $cchpi_ss = getContents($r->fields['subjective'],'[CCHPI_SS]','[/CCHPI_SS]');
          // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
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

          // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
          if ( isset($cchpi_ss[0]) && trim($cchpi_ss[0]) != '' )
          {
            $exist = true;
            $sub['cc_hpi_ss'] = array('data_cc_hpi_ss' => trim($cchpi_ss[0]));
          }
          // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END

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

          if ( !$exist ){
            $sub['data_subjective'] = trim($r->fields['subjective']);
          }

          if($is_sbar){ // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
              $sub['sub_text'] = 'SITUATION';
          }else if($r->fields['source'] == 'Gizi'){
              $sub['sub_text'] = 'ASSESMENT';
          }else{
              $sub['sub_text'] = 'SUBJECTIVE';
          }
          ### END SUBJECTIVE

          ### PARSING OBJECTIVE
          # GET CONTENT BETWEEN CERTAIN TAGS
          $vital  = getContents($r->fields['objective'],'[VITAL]','[/VITAL]');
          $pexam  = getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]');
          $sexam  = getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]');
          $obser  = getContents($r->fields['objective'],'[OBSER]','[/OBSER]');
          $o_other= getContents($r->fields['objective'],'[OTHER]','[/OTHER]');
					$refraksi= getContents($r->fields['objective'],'[REFRAKSI]','[/REFRAKSI]');
          $o_lainnya= getContents($r->fields['objective'],'[O_LAINNYA]','[/O_LAINNYA]');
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
            /*$exist = true;
            if($imgs)
            {

              $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"Lihat Gambar","odids"=>$r->fields['gambar']);
            }
            else
            {*/
               $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"","odids"=>0);
            #}
          }

          if ( $imgs )
          {
            $data_img = $base->dbGetOne("SELECT image FROM ops_diagnosa WHERE odid = " . $imgs);
            if ( $data_img != 'null' || strlen($data_img) > 4 )
            {
              $obj['data_gambar'] = array('img' => 'Lihat Gambar', 'odids' => $r->fields['gambar']);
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

				  if ( isset($refraksi[0]) )
          {
            $exist = true;
            $obj['refraksi'] = array('data_refraksi' => trim($refraksi[0]));
          }

          if ( isset($o_lainnya[0]) )
          {
            $exist = true;
            $obj['O_LAINNYA'] = array('o_lainnya' => trim($o_lainnya[0]));
          }

          if ( !$exist ){
            $obj['data_objective'] = trim($r->fields['objective']);
          }

          if($is_sbar){ // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
              $obj['obj_text'] = 'BACKGROUND';
          }else if($r->fields['source'] == 'Gizi'){
              $obj['obj_text'] = 'DIAGNOSIS';
          }else{
              $obj['obj_text'] = 'OBJECTIVE';
          }
          ### END OBJECTIVE

          ### PARSING ASSESMENT
          # GET CONTENT BETWEEN CERTAIN TAGS
          $diagnosis  = getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
          $problem    = getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]');
          $pnote      = getContents($r->fields['assesment'],'[PNOTE]','[/PNOTE]');
          $a_other    = getContents($r->fields['assesment'],'[OTHER]','[/OTHER]');
          $a_freetext    = getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]');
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

          if ( isset($a_freetext[0]) )
          {
            $exist = true;
            $ass['diagnosis_freetext'] = array('diagnosis_freetext' => trim($a_freetext[0]));
          }

          if ( !$exist ){
            $ass['data_assesment'] = trim($r->fields['assesment']);
          }

          if($r->fields['source'] == 'Gizi'){
              $ass['ass_text'] = 'INTERVENSI';
          }else{
              $ass['ass_text'] = 'ASSESMENT';
          }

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

          if ( !$exist ){
            $pla['data_planning'] = trim($r->fields['planning']);
          }

          if($is_sbar){ // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]
              $pla['pla_text'] = 'RECOMMENDATION';
          }else if($r->fields['source'] == 'Gizi'){
              $pla['pla_text'] = 'EVALUASI';
          }else{
              $pla['pla_text'] = 'INSTRUKSI';
          }
          ### END ASSESMENT

          // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]: SBAR cuma 4 kolom, kolom ke-5 (Instruksi/Planning) sengaja dilewati
          if ( !$is_sbar ) {
          $i_target    = getContents($r->fields['intruksi'],'[TARGET]','[/TARGET]');
          $exist      = false;
          //myprint_r($r->fields['intruksi']);
          # ADD TO ARRAY IF DATA EXIST
          if ( isset($i_target[0]) )
          {
            $exist = true;
            $int['target'] = array('data_target' => trim($i_target[0]));
          }

          if ( !$exist ){
            $int['data_intruksi'] = trim($r->fields['intruksi']);
          }


          $block_verif = '';

          // if ($data_intruksi != '')
          // {
            //$exist = true;
            //$int['data_intruksi'] = $data_intruksi;

            if($r->fields['source'] == 'Gizi'){
                $int['int_text'] = 'MONITORING';
            }else{
                $int['int_text'] = 'PLANNING (TARGET TERUKUR)';
            }
          }

            if ( $r->fields['is_verif'] == 't' )
            {
              $ctn_verif = array('ctn_verif_true' => true);
            }
            else
            {
              # muncul tombol verif hanaya untuk dokter dpjp saja
              if ( $user == $r->fields['verif_id'] || $is_admin)
                $ctn_verif = array('ctn_verif_false' => true);
              else
                $ctn_verif = array('ctn_verif_false' => false);

              // $ctn_verif = array('ctn_verif_false' => true);
            }

            ## ADD TO DATA
            $data['DataSOAP'][] = array_merge(
                                    array(
                                      'id'          => $r->fields['id'],
                                      'regpid_from' => $r->fields['regpid_from'], // hapus_soap_dokter
                                      'inc'         => $inc++,
                                      'source'      => $r->fields['source'],
                                      'tipe'        => $r->fields['tipe'],
                                      'diag_date'   => $r->fields['diag_date'],
                                      'diag_time'   => $r->fields['diag_time'],
                                      'diag_date_format'  => date_format(date_create("{$r->fields['diag_date']}"), "d-m-Y"),
                                      'doctor'      => $r->fields['doctor'],
																			'doctor_id'		=> $r->fields['doctor_id'],
                                      'is_verif'    => $r->fields['is_verif'],
                                      'verif_date'  => $r->fields['verif_date'],
                                      'verif_time'  => $r->fields['verif_time'],
                                      'verif_by'    => $r->fields['verif_by'],
                                      'nomor_class' => '12',
                                      'showLogRev'  => $r->fields['rev'] > 0 ? TRUE : FALSE,
                                      'rev'         => $r->fields['rev'],
                                      'diag_date_ori'         => $r->fields['diag_date_ori'],
                                      'diag_time_ori'         => $r->fields['diag_time_ori'],
                                      'modified_by'         => $r->fields['modified_by'],
                                      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
                                      // atribut checkbox dihitung penuh di PHP (string siap pakai) supaya template tidak perlu section sama sekali
                                      'is_sbar'          => $is_sbar,
                                      'tbak_baca_ulang_attr'  => $r->fields['tbak_baca_ulang'] == 't' ? 'checked disabled' : '',
                                      'tbak_konfirmasi_attr'  => ($r->fields['tbak_konfirmasi'] == 't' || $sbar_ada_revisi) ? 'checked disabled' : ( !($is_sbar && ($r->fields['verifikator_id'] == $user || $user == 1)) ? 'disabled' : '' ),
                                      'disp_hapus_sbar'  => false, // popup semua data SOAP bersifat read-only
                                      'sbar_log'         => $sbar_log_row,
                                      'sbar_verifikator_name' => $r->fields['verifikator_name'],
                                      'sbar_tgl_verifikasi'   => $sbar_tgl_verifikasi,
                                      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END
                                    ),

                                    array('BlockVerifPerawat'  => $ctn_verif),
                                    array('DataSubjective'     => $sub),
                                    array('DataObjective'      => $obj),
                                    array('DataAssesment'      => $ass),
                                    array('DataPlanning'       => $pla),
                                    array('DataIntruksi'       => $int)
                                  );
          // }
          // else
          // {
          //   ## ADD TO DATA
          //   $data['DataSOAP'][] = array_merge(
          //                           array(
          //                             'id'          => $r->fields['id'],
          //                             'regpid_from' => $r->fields['regpid_from'], // hapus_soap_dokter
          //                             'inc'         => $inc++,
          //                             'source'      => $r->fields['source'],
          //                             'tipe'        => $r->fields['tipe'],
          //                             'diag_date'   => $r->fields['diag_date'],
          //                             'diag_time'   => $r->fields['diag_time'],
          //                             'diag_date_format'  => date_format(date_create("{$r->fields['diag_date']}"), "d-m-Y"),
          //                             'doctor'      => $r->fields['doctor'],
          //                             'nomor_class' => '2',
          //                             'showLogRev'  => $r->fields['rev'] > 0 ? TRUE : FALSE,
          //                             'rev'         => $r->fields['rev'],
          //                             'diag_date_ori'         => $r->fields['diag_date_ori'],
          //                             'diag_time_ori'         => $r->fields['diag_time_ori'],
          //                             'modified_by'         => $r->fields['modified_by'],
          //                           ),

          //                           array('DataSubjective' => $sub),
          //                           array('DataObjective'  => $obj),
          //                           array('DataAssesment'  => $ass),
          //                           array('DataPlanning'   => $pla)
          //                         );
          // }

          $r->moveNext();
        }

        die(json_encode(array('success'=>true, 'data'=>json_encode($data), 'start_date'=>$start_dt->format('d-m-Y'), 'end_date'=>$end_dt->format('d-m-Y')))); // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI]

      }

    }


    function sub_apiGetAllDataSoap24092020($base)
    {
      $pid = intval($this->get_var('pid'));
      $is_admin   = $this->S['userdata']->is_admin == 't' ? 1 : 0;
      $user       = $_SESSION['userdata']->pid;

      if ( !$pid ) { die(json_encode(array('success'=>false, 'msg'=>'PID kosong'))); }

      $condition = " AND b.pid = $pid ";

      $q = "SELECT a.subjective, a.objective, a.assesment, a.planning, intruksi, is_verif -- readback
                  , NULL AS verif_date
                  , NULL AS verif_time
                  , get_name(verif_by) AS verif_by -- readback
                  , a.tgl_kunjungan AS diagnosa_date
                  , TO_CHAR(a.tgl_kunjungan, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.tgl_kunjungan, 'HH24:MI:SS') as diag_time
                  , a.kdid as id, get_name(a.pid) as doctor
                  , 'Dokter' as source
                  , 0 as gambar
                  , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                  , b.doctor_id AS doc_dpjp
            FROM kunjungan_dokter a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 $condition
            UNION ALL
            SELECT a.subjective, a.objective, a.assesment, a.planning, a.intruksi, a.is_verif
                  , TO_CHAR(a.verif_time, 'DD Month YYYY') as verif_date
                  , TO_CHAR(a.verif_time, 'HH24:MI') as verif_time
                  , get_name(a.verif_by) as verif_by
                  , a.create_time AS diagnosa_date
                  , TO_CHAR(a.create_time, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.create_time, 'HH24:MI:SS') as diag_time
                  , a.catperid as id, get_name(a.create_id::integer) as doctor
                  , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis' 
                       WHEN is_fisioterapi = 't' THEN 'Fisioterapi' 
                       WHEN is_gizi = 't' THEN 'Gizi' 
                       WHEN is_speech = 't' THEN 'Speech Therapist' -- task_soap_perawat
                       WHEN is_occupation = 't' THEN 'Occupation Therapist' -- task_soap_perawat
                       ELSE 'Perawat' END) as source
                  , 0 as gambar
                  , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                  , b.doctor_id AS doc_dpjp
            FROM ops_catper a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 $condition
            UNION ALL
            SELECT a.subjective, a.objective, a.assesment, a.planning, intruksi, is_verif -- readback
                , NULL AS verif_date
                , NULL AS verif_time
                , NULL AS verif_by
                , a.diag_date AS diagnosa_date
                , TO_CHAR(a.diag_date, 'DD Month YYYY') as diag_date
                , TO_CHAR(a.diag_date, 'HH24:MI:SS') as diag_time
                , a.odid as id, get_name(a.doctor_id) as doctor
                , 'Dokter' as source
                , a.odid as gambar
                , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                , b.doctor_id AS doc_dpjp
            FROM ops_diagnosa a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 $condition AND is_perawat is false
            UNION ALL
            SELECT a.subjective, a.objective, a.assesment, a.planning, a.intruksi, a.is_verif
                  , TO_CHAR(a.verif_time, 'DD Month YYYY') as verif_date
                  , TO_CHAR(a.verif_time, 'HH24:MI') as verif_time
                  , get_name(a.verif_by) as verif_by
                  , a.diag_date AS diagnosa_date
                  , TO_CHAR(a.diag_date, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.diag_date, 'HH24:MI:SS') as diag_time
                  , a.odpid as id, get_name(a.create_id) as doctor

                  -- myTask : soap perawat dept
                  , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis' 
                     WHEN is_fisio = 't' THEN 'Fisioterapi' 
                     WHEN is_gizi = 't' THEN 'Gizi' 
                     WHEN is_speech = 't' THEN 'Speech Therapist'
                     WHEN is_occupation = 't' THEN 'Occupation Therapist'
                     ELSE 'Perawat' END) as source

                  , 0 as gambar
                  , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                  , b.doctor_id AS doc_dpjp
            FROM ops_diagnosa_perawat a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 $condition ORDER BY diagnosa_date DESC";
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

          if ( !$exist ){
            $sub['data_subjective'] = trim($r->fields['subjective']);
	    if($r->fields['source'] == 'Gizi'){
                $sub['sub_text'] = 'ASSESMENT';
            }else{
                $sub['sub_text'] = 'SUBJECTIVE';
            }	
	  }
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
            /*$exist = true;
            if($imgs)
            {

              $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"Lihat Gambar","odids"=>$r->fields['gambar']);
            }
            else
            {*/
               $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"","odids"=>0);
            #}
          }

          if ( $imgs )
          {
            $data_img = $base->dbGetOne("SELECT image FROM ops_diagnosa WHERE odid = " . $imgs);
            if ( $data_img != 'null' || strlen($data_img) > 4 )
            {
              $obj['data_gambar'] = array('img' => 'Lihat Gambar', 'odids' => $r->fields['gambar']);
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
	    if($r->fields['source'] == 'Gizi'){
                $obj['obj_text'] = 'DIAGNOSIS';
            }else{
                $obj['obj_text'] = 'OBJECTIVE';
            }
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

          if ( !$exist ){
            $ass['data_assesment'] = trim($r->fields['assesment']);
	    if($r->fields['source'] == 'Gizi'){
                $ass['ass_text'] = 'INTERVENSI';
            }else{
                $ass['ass_text'] = 'ASSESMENT';
            }
          }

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

          if ( !$exist ){
            $pla['data_planning'] = trim($r->fields['planning']);
            if($r->fields['source'] == 'Gizi'){
                $pla['pla_text'] = 'MONITORING DAN EVALUASI';
            }else{
                $pla['pla_text'] = 'INSTRUKSI';
            }
	  }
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
              # muncul tombol verif hanaya untuk dokter dpjp saja
              if ( $user == $r->fields['doc_dpjp'] || $is_admin)
                $ctn_verif = array('ctn_verif_false' => true);
              else
                $ctn_verif = array('ctn_verif_false' => false);

              // $ctn_verif = array('ctn_verif_false' => true);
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
                                      'diag_date_format'  => date_format(date_create("{$r->fields['diag_date']}"), "d-m-Y"),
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
                                      'diag_date_format'  => date_format(date_create("{$r->fields['diag_date']}"), "d-m-Y"),
                                      'doctor'      => $r->fields['doctor'],
                                      'nomor_class' => '2'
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

    function sub_apiPrintSoap($base){
      $data = $this->get_var('data');
      
      $start_date = $data['start_date'];
      $end_date = $data['end_date'];
      $regpid = $data['regpid'];
      $pid = $data['pid'];
      // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] START
      $petugas_medis = intval($data['petugas_medis']);
      // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] END

      $is_admin   = $this->S['userdata']->is_admin == 't' ? 1 : 0;
      $user       = $_SESSION['userdata']->pid;

      $response = array(
        'success' => true,
        'msg' => '',
        'data' => NULL
      );

      if (!$pid) { 
        $response['success'] = false;
        $response['msg'] = 'PID kosong';
      }

      $condition = " AND b.pid = {$pid}";
      $condition_date = " AND DATE(a.create_time) BETWEEN DATE('{$start_date}') AND DATE('{$end_date}')";

      // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] START
      // filter petugas medis (kosong = semua); kolom petugas berbeda di tiap tabel
      $cond_medis_dokter = $cond_medis_catper = $cond_medis_diag = $cond_medis_perawat = '';
      if ( $petugas_medis != 0 ) // pid petugas medis bisa negatif
      {
        $cond_medis_dokter  = " AND a.pid = {$petugas_medis}";
        $cond_medis_catper  = " AND a.create_id::integer = {$petugas_medis}";
        $cond_medis_diag    = " AND a.doctor_id = {$petugas_medis}";
        $cond_medis_perawat = " AND a.create_id = {$petugas_medis}";
      }
      // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] END

      $q = "SELECT a.subjective, a.objective, a.assesment, a.planning, intruksi, 't' AS is_verif
                  , NULL AS verif_date
                  , NULL AS verif_time
                  , NULL AS verif_by
                  , TO_CHAR(a.tgl_kunjungan, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.tgl_kunjungan, 'HH24:MI') as diag_time
                  , a.kdid as id, get_name(a.pid) as doctor
                  , 'Dokter' as source
                  , 0 as gambar
                  , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                  , b.doctor_id AS doc_dpjp
            FROM kunjungan_dokter a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 $condition $condition_date $cond_medis_dokter -- PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI]
            UNION ALL
            SELECT a.subjective, a.objective, a.assesment, a.planning, a.intruksi, a.is_verif
                  , TO_CHAR(a.verif_time, 'DD Month YYYY') as verif_date
                  , TO_CHAR(a.verif_time, 'HH24:MI') as verif_time
                  , get_name(a.verif_by) as verif_by
                  , TO_CHAR(a.create_time, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.create_time, 'HH24:MI') as diag_time
                  , a.catperid as id, get_name(a.create_id::integer) as doctor
                  , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis' WHEN is_fisioterapi = 't' THEN 'Fisioterapi' WHEN is_gizi = 't' THEN 'Gizi' ELSE 'Perawat' END) as source
                  , 0 as gambar
                  , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                  , b.doctor_id AS doc_dpjp
            FROM ops_catper a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 $condition $condition_date $cond_medis_catper -- PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI]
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
                , b.doctor_id AS doc_dpjp
            FROM ops_diagnosa a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 $condition $condition_date AND is_perawat is false $cond_medis_diag -- PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI]
            UNION ALL
            SELECT a.subjective, a.objective, a.assesment, a.planning, a.intruksi, a.is_verif
                  , TO_CHAR(a.verif_time, 'DD Month YYYY') as verif_date
                  , TO_CHAR(a.verif_time, 'HH24:MI') as verif_time
                  , get_name(a.verif_by) as verif_by
                  , TO_CHAR(a.diag_date, 'DD Month YYYY') as diag_date
                  , TO_CHAR(a.diag_date, 'HH24:MI') as diag_time
                  , a.odpid as id, get_name(a.create_id) as doctor
                  --, 'Perawat' as source
		  , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis'
                     WHEN is_fisio = 't' THEN 'Fisioterapi'
                     WHEN is_gizi = 't' THEN 'Gizi'
                     WHEN is_speech = 't' THEN 'Speech Therapist'
                     WHEN is_occupation = 't' THEN 'Occupation Therapist'
                     ELSE 'Perawat' END) as source 
		, 0 as gambar
                  , (SELECT x.name_formal FROM department x WHERE x.did = b.current_dept_nr) || ' - ' || TO_CHAR(b.reg_date, 'DD Mon YYYY') as tipe
                  , b.doctor_id AS doc_dpjp
            FROM ops_diagnosa_perawat a INNER JOIN regpatient b ON b.regpid = a.regpid
            WHERE 1 = 1 $condition $condition_date $cond_medis_perawat -- PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI]
            ";
      $r = $base->dbQuery($q);

      $data = array();

      if( $r->EOF )
      {
        $response['success'] = false;
        $response['msg'] = 'Tidak terdapat data SOAP';
      }
      else
      {
        while ( !$r->EOF )
        {
          $sub = $obj = $ass = $pla = array();

          ### PARSING SUBJECTIVE
          # GET CONTENT BETWEEN CERTAIN TAGS
          $cchpi  = getContents($r->fields['subjective'],'[CCHPI]','[/CCHPI]');
          // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
          $cchpi_ss = getContents($r->fields['subjective'],'[CCHPI_SS]','[/CCHPI_SS]');
          // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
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

          // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
          if ( isset($cchpi_ss[0]) && trim($cchpi_ss[0]) != '' )
          {
            $exist = true;
            $sub['cc_hpi_ss'] = array('data_cc_hpi_ss' => trim($cchpi_ss[0]));
          }
          // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END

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

          if ( !$exist ){
            $sub['data_subjective'] = trim($r->fields['subjective']);
	         if($r->fields['source'] == 'Gizi'){
                $sub['sub_text'] = 'ASSESMENT';
            }else{
                $sub['sub_text'] = 'SUBJECTIVE';
            }
	  }
          ### END SUBJECTIVE

          ### PARSING OBJECTIVE
          # GET CONTENT BETWEEN CERTAIN TAGS
          $vital  = getContents($r->fields['objective'],'[VITAL]','[/VITAL]');
          $pexam  = getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]');
          $sexam  = getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]');
          $obser  = getContents($r->fields['objective'],'[OBSER]','[/OBSER]');
          $o_other= getContents($r->fields['objective'],'[OTHER]','[/OTHER]');
					$refraksi= getContents($r->fields['objective'],'[REFRAKSI]','[/REFRAKSI]');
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
            /*$exist = true;
            if($imgs)
            {

              $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"Lihat Gambar","odids"=>$r->fields['gambar']);
            }
            else
            {*/
               $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"","odids"=>0);
            #}
          }

          if ( $imgs )
          {
            $data_img = $base->dbGetOne("SELECT image FROM ops_diagnosa WHERE odid = " . $imgs);
            if ( $data_img != 'null' || strlen($data_img) > 4 )
            {
              $obj['data_gambar'] = array('img' => 'Lihat Gambar', 'odids' => $r->fields['gambar']);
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

					if ( isset($refraksi[0]) )
          {
            $exist = true;
            $obj['refraksi'] = array('data_refraksi' => trim($refraksi[0]));
          }


          if ( !$exist ){
            $obj['data_objective'] = trim($r->fields['objective']);
	    if($r->fields['source'] == 'Gizi'){
                $obj['obj_text'] = 'DIAGNOSIS';
            }else{
                $obj['obj_text'] = 'OBJECTIVE';
            }
	  }




          ### END OBJECTIVE

          ### PARSING ASSESMENT
          # GET CONTENT BETWEEN CERTAIN TAGS
          $diagnosis  = getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
          $problem    = getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]');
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

          if ( !$exist ){
            $ass['data_assesment'] = trim($r->fields['assesment']);
	    if($r->fields['source'] == 'Gizi'){
                $ass['ass_text'] = 'INTERVENSI';
            }else{
                $ass['ass_text'] = 'ASSESMENT';
            }    
	  }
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

          if ( !$exist ){
            $pla['data_planning'] = trim($r->fields['planning']);
	    if($r->fields['source'] == 'Gizi'){
                $pla['pla_text'] = 'MONITORING';
            }else{
                $pla['pla_text'] = 'INSTRUKSI';
            }
	  }
          ### END ASSESMENT

          $i_target    = getContents($r->fields['intruksi'],'[TARGET]','[/TARGET]');
          $exist      = false;
          //myprint_r($r->fields['intruksi']);
          # ADD TO ARRAY IF DATA EXIST
          if ( isset($i_target[0]) )
          {
            $exist = true;
            $int['target'] = array('data_target' => trim($i_target[0]));
          }

          if ( !$exist ){

            $int['data_intruksi'] = trim($r->fields['intruksi']);
            if($r->fields['source'] == 'Gizi'){
                $int['int_text'] = 'EVALUASI';
            }else{
                $int['int_text'] = 'PLANNING (TARGET TERUKUR)';
            }
          }

          

          $block_verif = '';

          // if ($data_intruksi != '')
          // {
            
            

            if ( $r->fields['is_verif'] == 't' )
            {
              $ctn_verif = array('ctn_verif_true' => true);
            }
            else
            {
              # muncul tombol verif hanaya untuk dokter dpjp saja
              if ( $user == $r->fields['doc_dpjp'] || $is_admin)
                $ctn_verif = array('ctn_verif_false' => true);
              else
                $ctn_verif = array('ctn_verif_false' => false);

              // $ctn_verif = array('ctn_verif_false' => true);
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
          //}
          // else
          // {
          //   ## ADD TO DATA
          //   $data['DataSOAP'][] = array_merge(
          //                           array(
          //                             'id'          => $r->fields['id'],
          //                             'inc'         => $inc++,
          //                             'source'      => $r->fields['source'],
          //                             'tipe'        => $r->fields['tipe'],
          //                             'diag_date'   => $r->fields['diag_date'],
          //                             'diag_time'   => $r->fields['diag_time'],
          //                             'doctor'      => $r->fields['doctor'],
          //                             'nomor_class' => '2'
          //                           ),

          //                           array('DataSubjective' => $sub),
          //                           array('DataObjective'  => $obj),
          //                           array('DataAssesment'  => $ass),
          //                           array('DataPlanning'   => $pla)
          //                         );
          // }

          $r->moveNext();
        }

        $response['success'] = true;
        $response['data'] = json_encode($data);
      }

      $result = json_encode($response);
      die($result);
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
      //$base->db->debug=true;
      $regpid = intval($this->get_var('regpid'));
      $data = $this->get_var('data');
      $tipe = $this->get_var('tipe');
      $grup = $this->get_var('grup');
      $user = $_SESSION['userdata']->pid;

      $prid = $this->get_var('prid');

      $data = html_entity_decode($data); # htmlentiti

      if ( !$regpid ) { die(json_encode(array('success'=>false, 'msg'=>'regpid kosong'))); }

      $base->db->beginTrans();

      $rec = array();

      $rec['tipe']      = $tipe;
      $rec['data_text'] = $data;
      $rec['grup']      = $grup;
      $rec['regpid']    = $regpid;
      $rec['user_id']   = $user;

      if($prid > 0)
      {
        $rec['data_id'] = $prid;
        $fields_prid = 'data_id';
        $values_prid = $prid;
      }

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

      $checksum = uniqid('',true);

      //myprint_r($checksum);

      $cek = $base->dbGetOne("SELECT data_text FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user AND LOWER(tipe) = 'checksum'");

      if ( $cek )
      {
        $ok = $base->dbQuery("UPDATE temp_soap_data SET data_text = '$checksum', other_notes = '$tipe' WHERE LOWER(tipe) = 'checksum' AND regpid = $regpid AND user_id = $user");
        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Update CHECKSUM')));
        }
      }
      else
      {

        if($prid > 0)
        {
          $q_i = "INSERT INTO temp_soap_data(data_id, regpid, tipe, data_text, other_notes, user_id, entry_time) 
                                    VALUES($values_prid, $regpid, 'checksum', '$checksum', '$tipe', $user, 'NOW()')";
        }
        else
        {
          $q_i = "INSERT INTO temp_soap_data(regpid, tipe, data_text, other_notes, user_id, entry_time) 
                                    VALUES($regpid, 'checksum', '$checksum', '$tipe', $user, 'NOW()')";  
        }


        $ok = $base->dbQuery($q_i);
        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Insert CHECKSUM')));
        }
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'data temp berhasil disimpan', 'checksum'=>$checksum)));
    }

    function sub_apiGetTempData($base)
    {
      $regpid = intval($this->get_var('regpid'));
      $user   = $_SESSION['userdata']->pid;

      if ( !$regpid ) { die(json_encode(array('success'=>false, 'msg'=>'regpid kosong'))); }

      $inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");

###### TEMP DATA TABLE
      $q = "SELECT * FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user ORDER BY tipe";
      $r = $base->dbQuery($q);

      $data = array();

      while ( !$r->EOF )
      {
        // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
        // 'keluhan_ss' ikut dikecualikan seperti 'alg' & 'icd': barisnya punya data_id, tapi bukan
        // order penunjang. Kalau masuk ke bucket ORDERLIST, isinya ikut tertulis ke kolom Instruksi.
        if ( $r->fields['data_id'] && ($r->fields['tipe'] != 'alg' && $r->fields['tipe'] != 'icd' && $r->fields['tipe'] != 'keluhan_ss') )
        // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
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
              LEFT JOIN person c ON c.pid = a.doc_op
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

      $q = "SELECT a.*, to_char(a.tanggal_order, 'DD Month YYYY') || ' ' || TO_CHAR(a.jam_order, 'HH24:MI') as tgl
            FROM ob_order_temp a 
            WHERE a.regpid = $regpid AND a.create_id = $user";
      $r = $base->dbQuery($q);

      if ( !$r->EOF )
      {
        $data['planning']['ORDERLIST_OKVK']['VK']['obtid'] = $r->fields['obtid'];
        $data['planning']['ORDERLIST_OKVK']['VK']['text']  = "\n" . 'VK ' . $r->fields['tgl'];
      }

###### OBAT / RESEP
      $q = "SELECT b.nama_barang, b.satuan_dosis as kode_satuan, b.signa
              , (CASE WHEN a.type_data = '1' THEN b.banyak * b.duration::integer ELSE b.banyak END) as banyak
              , a.kode_trans, b.kode_brg, b.kode_trans_d, b.peringatan, b.duration, a.resep_manual
            FROM transaksi_daily a 
              LEFT JOIN transaksi_daily_d b ON b.kode_trans = a.kode_trans
            WHERE a.noreg = $regpid AND a.create_id = $user AND a.is_draft = 't' AND a.type_data <> '3'
            ORDER BY b.kode_trans_d";
      $r = $base->dbQuery($q);

      if ( !$r->EOF )
      {
        $data['planning']['ORDERLIST_OBAT']['RESEP']['kode_trans'] = $r->fields['kode_trans'];

        if ( $inp == 't' )
        {
          $data['planning']['ORDERLIST_OBAT']['RESEP']['text'] = $r->fields['resep_manual'] . "\n";
          $data['planning']['ORDERLIST_OBAT']['RESEP']['text'] .= 'UDD / NON UDD' . "\n";
          $data['planning']['ORDERLIST_OBAT']['RESEP']['text'] .= 'Input Elektronik' . "\n" . '---------------------------------------------------';
        }
        else
        {
          $data['planning']['ORDERLIST_OBAT']['RESEP']['text'] = $r->fields['resep_manual'] . "\n";
          $data['planning']['ORDERLIST_OBAT']['RESEP']['text'] .= 'Input Elektronik' . "\n" . '---------------------------------------------------';
        }
        $tot_resep_racikan = $tot_resep_nonracikan = 0;
        while ( !$r->EOF )
        {
          $data['planning']['ORDERLIST_OBAT']['RESEP']['text'] .= "\n /R " . $r->fields['nama_barang'] . ' ' 
                                                                       #. floatval($r->fields['banyak']) . ' ' 
                                                                       . $r->fields['signa'] . ' '
                                                                       . $r->fields['kode_satuan'] . ', ' 
                                                                       . $r->fields['duration'] . ' Hari, ' 
                                                                       . $r->fields['peringatan'];

          if ( $r->fields['kode_brg'] == 'OBT00000' )
          {
            $q_puyer = "SELECT b.nama_barang, b.kode_satuan, b.banyak
                        FROM transaksi_daily_d a 
                          LEFT JOIN transaksi_daily_puyer_d b ON b.kode_trans_d = a.kode_trans_d
                        WHERE a.kode_trans_d = " . $r->fields['kode_trans_d'] . " ORDER BY b.kode_trans_d_pd ";
            $r_puyer = $base->dbQuery($q_puyer);

            while ( !$r_puyer->EOF )
            {
              $data['planning']['ORDERLIST_OBAT']['RESEP']['text'] .= "\n     "  . $r_puyer->fields['nama_barang'] . ' ' 
                                                                                 . floatval($r_puyer->fields['banyak']) . ' ' 
                                                                                 . $r_puyer->fields['kode_satuan'];
              $r_puyer->moveNext();
            }

            $tot_resep_racikan++;
          }
          else
            $tot_resep_nonracikan++;

          $r->moveNext();
        }
        $data['tot_resep_nonracikan'] = $tot_resep_nonracikan;
        $data['tot_resep_racikan'] = $tot_resep_racikan;
      }

      if ( $inp == 't' )
      {
        # HOME MEDICINE
        $q_homeMed = "SELECT b.nama_barang, b.satuan_dosis as kode_satuan, b.signa
                , b.banyak
                , a.kode_trans, b.kode_brg, b.kode_trans_d, b.peringatan, b.duration
								, a.resep_manual, c.judul AS jns_resep
              FROM transaksi_daily a 
                LEFT JOIN transaksi_daily_d b ON b.kode_trans = a.kode_trans
								LEFT JOIN mst_jenis_resep c ON a.jns_resep = c.mjrid
              WHERE a.noreg = $regpid AND a.create_id = $user AND a.is_draft = 't' AND a.type_data = '3'
              ORDER BY b.kode_trans_d";
        $r_homeMed = $base->dbQuery($q_homeMed);

        if ( !$r_homeMed->EOF )
        {
          $data['planning']['ORDERLIST_OBAT']['RESEP']['kode_trans_homeMed'] = $r_homeMed->fields['kode_trans'];
					$data['planning']['ORDERLIST_OBAT']['RESEP']['text'] .= "\n\n" . $r_homeMed->fields['resep_manual'] . "\n";
					$data['planning']['ORDERLIST_OBAT']['RESEP']['text'] .= $r_homeMed->fields['jns_resep'] . "\n";
          $data['planning']['ORDERLIST_OBAT']['RESEP']['text'] .= 'Input Elektronik' . "\n" . '---------------------------------------------------';

          while ( !$r_homeMed->EOF )
          {
            $data['planning']['ORDERLIST_OBAT']['RESEP']['text'] .= "\n /R " . $r_homeMed->fields['nama_barang'] . ' ' 
                                                                         #. floatval($r_homeMed->fields['banyak']) . ' ' 
                                                                         . $r_homeMed->fields['signa'] . ' '
                                                                         . $r_homeMed->fields['kode_satuan'] . ', ' 
                                                                         . $r_homeMed->fields['duration'] . ' Hari, ' 
                                                                         . $r_homeMed->fields['peringatan'];

            if ( $r_homeMed->fields['kode_brg'] == 'OBT00000' )
            {
              $q_puyer = "SELECT b.nama_barang, b.kode_satuan, b.banyak
                          FROM transaksi_daily_d a 
                            LEFT JOIN transaksi_daily_puyer_d b ON b.kode_trans_d = a.kode_trans_d
                          WHERE a.kode_trans_d = " . $r_homeMed->fields['kode_trans_d'] . " ORDER BY b.kode_trans_d_pd ";
              $r_puyer = $base->dbQuery($q_puyer);

              while ( !$r_puyer->EOF )
              {
                $data['planning']['ORDERLIST_OBAT']['RESEP']['text'] .= "\n     "  . $r_puyer->fields['nama_barang'] . ' ' 
                                                                                   . floatval($r_puyer->fields['banyak']) . ' ' 
                                                                                   . $r_puyer->fields['kode_satuan'];
                $r_puyer->moveNext();
              }
            }

            $r_homeMed->moveNext();
          }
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

      $ok = $base->dbQuery("DELETE FROM transaksi_daily WHERE noreg = $regpid AND create_id = $user AND is_draft = 't'");

      if ( !$ok ) {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=> _clearErrorMsg($base->db->errormsg()) )));
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'Data temp berhasil dihapus' )));
    }

    function sub_apiDeleteSpecialOrder($base)
    {
      $regpid = intval($this->get_var('regpid'));
      $tipe = $this->get_var('tipe');
      $user = $_SESSION['userdata']->pid;

      $checksum = $this->get_var('checksum','');
      $insert_checksum = false;

      if ( !$regpid ) { die(json_encode(array('success'=>false, 'msg'=>'regpid kosong'))); }
      if ( !$tipe ) { die(json_encode(array('success'=>false, 'msg'=>'tipe kosong'))); }

      switch ($tipe) {
        case 'konsul':
          $q = "DELETE FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user AND LOWER(tipe) = 'konsul'";
          break;

        case 'operation':
          $q = "DELETE FROM or_order_temp WHERE regpid = $regpid AND create_id = $user";
          break;

        case 'labor':
          $q = "DELETE FROM ob_order_temp WHERE regpid = $regpid AND create_id = $user";
          break;

        case 'prescrip':
          $q = "DELETE FROM transaksi_daily WHERE noreg = $regpid AND create_id = $user AND is_draft = 't'";
          break;
      }

      $base->db->beginTrans();

      # LOCK SQL TEMP SOAP DATA
      $base->dbQuery("SELECT * FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user AND LOWER(tipe) = 'checksum' FOR UPDATE");

      $cek = $base->dbGetOne("SELECT data_text FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user AND LOWER(tipe) = 'checksum'");

      if ( $checksum )
      {
        if ( $cek != $checksum )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'checksum:::Terdapat perubahan data S O A P ! Silakan memuat ulang halaman')));
        }
        else if ( $cek == $checksum )
        {
          $insert_checksum = true;
        }
      }
      else
      {
        if ( $cek )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'checksum:::Terdapat perubahan data S O A P ! Silakan memuat ulang halaman')));
        }
        else
        {
          $insert_checksum = true;
        }
      }

      $ok = $base->dbQuery($q);

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Proses : ' . _clearErrorMsg($base->db->errormsg()) )));
      }

      if ( $base->db->debug )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'D E B U G')));
      }

      if ( $insert_checksum )
      {
        $checksum = uniqid('',true);

        if ( $cek )
        {
          $ok = $base->dbQuery("UPDATE temp_soap_data SET data_text = '$checksum', other_notes = '$tipe' WHERE LOWER(tipe) = 'checksum' AND regpid = $regpid AND user_id = $user");
          if ( !$ok )
          {
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Update CHECKSUM')));
          }
        }
        else
        {
          $q_i = "INSERT INTO temp_soap_data(regpid, tipe, data_text, other_notes, user_id, entry_time) 
                                      VALUES($regpid, 'checksum', '$checksum', '$tipe', $user, 'NOW()')";
          $ok = $base->dbQuery($q_i);
          if ( !$ok )
          {
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Insert CHECKSUM')));
          }
        }
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'Data berhasil dihapus', 'checksum'=>$checksum)));

    }

    // kalau ada perubahan di function ini, harus ikut update untuk function _insertICD($base, $regpid)
    function sub_apiSaveICD10($base)
    {

      // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $regpid = $this->get_var('regpid');

      $mdl = $this->get_var('mdl',''); # myTask : ICD 9 CM di Laporan Operasi

      if ( !$regpid ) die(json_encode(array('success'=>false, 'msg'=>'regpid kosong'))); 

      $regpid = @intval($regpid);

      $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");

      if ( !$pid ) die(json_encode(array('success'=>false, 'msg'=>'pid kosong'))); 

      $id = $this->get_var('id');

      if ( !is_array($id) && count($id) < 1 ) die(json_encode(array('success'=>false, 'msg'=>'Tidak ada diagnosa yang dipilih'))); 

      $id = $this->get_var('id');
			$id = array_unique((array)$id);
      $is_utama = $this->get_var('cito');
      $procedure = $this->get_var('procedure','','txt');
      $user = $this->S['userdata']->pid;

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

      # myTask : ICD 9 CM di Laporan Operasi
      $did = false;
      if ( $mdl == 'ICD9' )
      {
        $did = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = $regpid");
      }
			 $id = array_unique((array)$id);
      foreach ( $id as $k => $icdid )
      {
        # myTask : ICD 9 CM di Laporan Operasi
        if ( $mdl == 'ICD9' )
        {
          $q = "INSERT INTO patient_icd9 (pid,regpid,did,code,aui,kode_procedure) VALUES ({$pid},{$regpid},{$did},'{$icdid}','{$icdid}','{$procedure[$icdid]}')";
        }
        else
        {
          $q = "INSERT INTO patient_icd(regpid, icdid, is_utama, create_time, create_id, umur, umur_bln, umur_hari) 
                                 VALUES($regpid, $icdid, '{$is_utama[$icdid]}', 'NOW()', $user, $umur, $umur_bln, $umur_hari)";
        }
        
        $ok = $base->db->Execute($q);

        if ( !$ok )
        {

          $errormsg = $base->db->errormsg();

          $base->db->rollBackTrans();

          if ( strpos($errormsg, 'duplicate key value violates unique constraint "unik_regpid_id"') > 0 )
          {
            $parsedMsg = getContents($errormsg, '=(', ')');
            $x_parsedMsg = explode(',', trim($parsedMsg[0]));
            $icd = $base->dbGetOne("SELECT kode || ' ' || nama FROM icd10 WHERE icdid = " . $x_parsedMsg[0]);
            $errormsg = "Diagnosa " . $icd . " sudah ada di dalam database, tidak boleh input Diagnosa yg sama dalam satu registrasi. Silakan sesuaikan kembali inputan Diagnosa untuk melanjutkan proses.";
          }

          die(json_encode(array('success'=>false, 'msg'=>"Terdapat kesalahan pada proses input Diagnosa : \n " . $errormsg))); 
        }
      }

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Proses : ' . _clearErrorMsg($base->db->errormsg()) )));
      }

      if ( $base->db->debug )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'D E B U G')));
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'Data berhasil disimpan')));
    }

    function sub_apiCekChecksum($base)
    {
      $base->db->debug=true;
      $regpid = $this->get_var('regpid');
      $tipe = $this->get_var('tipe', 'cekChecksum');
      $user = $_SESSION['userdata']->pid;

      $checksum = $this->get_var('checksum', '');
      $insert_checksum = false;

      if ( !$regpid ) die(json_encode(array('success'=>false, 'msg'=>'regpid kosong'))); 

      $base->db->beginTrans();

      # LOCK SQL TEMP SOAP DATA
      $base->dbQuery("SELECT * FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user AND LOWER(tipe) = 'checksum' FOR UPDATE");

      $cek = $base->dbGetOne("SELECT data_text FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user AND LOWER(tipe) = 'checksum'");

      if ( $checksum )
      {
        if ( $cek != $checksum )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'checksum:::Terdapat perubahan data S O A P ! Silakan memuat ulang halaman')));
        }
        else if ( $cek == $checksum )
        {
          $insert_checksum = true;
        }
      }
      else
      {
        if ( $cek )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'checksum:::Terdapat perubahan data S O A P ! Silakan memuat ulang halaman')));
        }
        else
        {
          $insert_checksum = true;
        }
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'Checksum Up to date', 'checksum'=>$checksum)));
    }

    function sub_apiSetChecksum($base)
    {
      $regpid = $this->get_var('regpid');
      $tipe = $this->get_var('tipe', 'RESEP');
      $user = $_SESSION['userdata']->pid;

      if ( !$regpid ) die(json_encode(array('success'=>false, 'msg'=>'regpid kosong'))); 

      $base->db->beginTrans();

      $cek = $base->dbGetOne("SELECT data_text FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user AND LOWER(tipe) = 'checksum'");

      $checksum = uniqid('',true);

      if ( $cek )
      {
        $ok = $base->dbQuery("UPDATE temp_soap_data SET data_text = '$checksum', other_notes = '$tipe' WHERE LOWER(tipe) = 'checksum' AND regpid = $regpid AND user_id = $user");
        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Update CHECKSUM')));
        }
      }
      else
      {
        $q_i = "INSERT INTO temp_soap_data(regpid, tipe, data_text, other_notes, user_id, entry_time) 
                                    VALUES($regpid, 'checksum', '$checksum', '$tipe', $user, 'NOW()')";
        $ok = $base->dbQuery($q_i);
        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Insert CHECKSUM')));
        }
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'Checksum Updated', 'checksum'=>$checksum)));
    }

    # readback
    function sub_apiGetListVerifikator($base)
    {
      $regpid = $this->get_var('regpid');

      if ( !$regpid ) {
        die(json_encode(array('success'=>false, 'msg'=>'parameter regpid tidak boleh kosong')));
      }

      $dpjp = $base->dbGetone("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");

      $q = "SELECT b.name_real, b.pid FROM regpatient a JOIN person b ON b.pid = a.doctor_id WHERE a.regpid = $regpid
            UNION ALL
            SELECT DISTINCT b.name_real, b.pid FROM konsul_dokter a JOIN person b ON b.pid = a.doctor_id WHERE a.regpid = $regpid";

      $q = "SELECT * FROM ($q) x WHERE pid <> " . $_SESSION['userdata']->pid;

      $r = $base->dbQuery($q);

      die(json_encode(array('success'=>true, 'data'=>$r->getMenu2('dokter_verifikator', $dpjp, true, false, 0, 'id="dokter_verifikator" class="input-sm"'))));
    }

    function sub_checkVisitRate($base) {
      // $base->db->debug = true;
      /* Variable List Start */
      $doc_pid = $this->get_var('doc_pid', 0 , 'int');
      $patient_regpid = $this->get_var('regpid');
      /* Variable List End */
    
      $is_doc = $base->dbGetOne("SELECT is_doctor FROM person WHERE pid = ". $this->S['userdata']->pid);

      $find_patient = $base->dbQuery("SELECT a.fgid, b.hcid FROM regpatient a LEFT JOIN vhotel_allbed b ON (b.hbid = a.current_bed_nr) WHERE regpid = '{$patient_regpid}'");
      $hcid = ($find_patient->fields['hcid'] != "") ? $find_patient->fields['hcid'] : '0';
      $find_rate = $base->dbQuery("SELECT * FROM doctor_tarif_visite WHERE pid='$doc_pid' and fgid='".$find_patient->fields['fgid']."' AND hcid='".$hcid."'");
      $total = $find_rate->fields['tarif_khusus'] + $find_rate->fields['tarif_khusus_p'] + $find_rate->fields['skb']; 
      if(($find_rate->EOF || $total == 0) && ($is_doc === TRUE || $is_doc == 'true' )) {
        $json['status'] = "error";
        $json['msg'] = "Visit Belum Diset, Proses Tetap Dapat Dilanjutkan..";
      } else {
        $json['status'] = "success";
        $json['msg'] = "";
      }
      echo json_encode($json);
    }

    function sub_SoapRevisionAuth($base)
    {
      $tpl = $base->_get_tpl('modules/patient/patient_notes/soap_revision_auth.html');

      $username = $_SESSION['userdata']->login_name;

      if ( $this->get_var('process') == 'askw380' )
      {
        $username = $this->get_var('username');
        $password = md5($this->get_var('password'));
        $cekUser = $base->dbGetOne("SELECT login_id FROM web_users WHERE login_name = '$username' AND login_pass = '$password'");

        if ( $cekUser)
        {
          return $this->sub_SoapRevision($base);
        }
        else
        {
          die('0');
        }
      }

      $tpl->assign(array(
        'username' => $username,
        'is_inpatient' => $this->get_var('is_inpatient'),
        'soap_id' => $this->get_var('soap_id'),
        'source' => $this->get_var('source'),
      ));

      echo $tpl->echoParsedPage();
    }
   
    /* [TID: 56631]> Japar: API Templating Modal Untuk Revisi SOAP */
    function sub_SoapRevision($base) {
      $soapid = $this->get_var('soap_id');
      $is_inpatient = $this->get_var('is_inpatient');
      $source = strtolower($this->get_var('source'));
      $is_perawat = FALSE;

      if($is_inpatient == "t") {

        if($source == "dokter") {
          $sql = "SELECT subjective, objective, assesment, planning, intruksi, is_verif -- readback
                    , NULL AS verif_date
                    , NULL AS verif_time
                    , get_name(verif_by) AS verif_by -- readback
                    , tgl_kunjungan as diagnosa_date
                    , TO_CHAR(tgl_kunjungan, 'DD Month YYYY') as diag_date
                    , TO_CHAR(tgl_kunjungan, 'HH24:MI:SS') as diag_time
                    , kdid as id, get_name(pid) as doctor
                    , 'Dokter' as source
                    , null as gambar
                    , verif_by as verif_id -- readback
                    ,regpid
              FROM kunjungan_dokter
              WHERE kdid = '{$soapid}'";
        } else {
          $sql = "SELECT subjective, objective, assesment, planning, intruksi, is_verif
                    , TO_CHAR(verif_time, 'DD Month YYYY') as verif_date
                    , TO_CHAR(verif_time, 'HH24:MI') as verif_time
                    , get_name(verif_by) as verif_by
                    , create_time as diagnosa_date
                    , TO_CHAR(create_time, 'DD Month YYYY') as diag_date
                    , TO_CHAR(create_time, 'HH24:MI:SS') as diag_time
                    , catperid as id, get_name(create_id::integer) as doctor
                    , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis'
                       WHEN is_fisioterapi = 't' THEN 'Fisioterapi'
                       WHEN is_gizi = 't' THEN 'Gizi'
                       WHEN is_speech = 't' THEN 'Speech Therapist' -- task_soap_perawat
                       WHEN is_occupation = 't' THEN 'Occupation Therapist' -- task_soap_perawat
                       ELSE 'Perawat' END) as source
                    , null as gambar
                    , verif_by as verif_id -- readback
                    ,regpid
              FROM ops_catper
              WHERE catperid = '{$soapid}'";
              $is_perawat = TRUE;
        }

      } else { //Rajal
        if($source == "dokter") {
          $sql = "SELECT subjective, objective, assesment, planning, intruksi, is_verif -- readback
                  , NULL AS verif_date
                  , NULL AS verif_time
                  , NULL AS verif_by
                  , diag_date as diagnosa_date
                  , TO_CHAR(diag_date, 'DD Month YYYY') as diag_date
                  , TO_CHAR(diag_date, 'HH24:MI:SS') as diag_time
                  , odid as id, get_name(doctor_id) as doctor
                  , 'Dokter' as source
                  , odid as gambar
                  , verif_by as verif_id -- readback
                  ,regpid
              FROM ops_diagnosa
              WHERE odid = '{$soapid}'";

        } else {
          $sql = "SELECT subjective, objective, assesment, planning, intruksi, is_verif
                    , TO_CHAR(verif_time, 'DD Month YYYY') as verif_date
                    , TO_CHAR(verif_time, 'HH24:MI') as verif_time
                    , get_name(verif_by) as verif_by
                    , diag_date as diagnosa_date
                    , TO_CHAR(diag_date, 'DD Month YYYY') as diag_date
                    , TO_CHAR(diag_date, 'HH24:MI:SS') as diag_time
                    , odpid as id, get_name(create_id) as doctor

                    -- myTask : soap perawat dept
                    , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis'
                       WHEN is_fisio = 't' THEN 'Fisioterapi'
                       WHEN is_gizi = 't' THEN 'Gizi'
                       WHEN is_speech = 't' THEN 'Speech Therapist'
                       WHEN is_occupation = 't' THEN 'Occupation Therapist'
                       ELSE 'Perawat' END) as source

                    , null as gambar
                    , verif_by as verif_id -- readback
                    ,regpid
              FROM ops_diagnosa_perawat
              WHERE odpid = '{$soapid}'";
              $is_perawat = TRUE;
        }
      }

      $soap = $base->dbQuery($sql);
      if($soap->EOF) {
        die('<center><h1><i class="fa fa-warning"></i> ERROR: SOAP ID IS SEEMS TO BE INVALID.</h1></center>'); //Gak ada soap nya
      }

      $is_bill = _getIsBill($base,$soap->fields['regpid']);

      if($is_perawat == TRUE)
        $tpl = $base->_get_tpl('modules/patient/patient_notes/soap_revision_perawat.html');
      else
        $tpl = $base->_get_tpl('modules/patient/patient_notes/soap_revision.html');

      /* SUBJECTIVE */
      $cchpi  = getContents($soap->fields['subjective'],'[CCHPI]','[/CCHPI]');
      $pmh    = getContents($soap->fields['subjective'],'[PMH]','[/PMH]');
      $psh    = getContents($soap->fields['subjective'],'[PSH]','[/PSH]');
      $alergi = getContents($soap->fields['subjective'],'[ALERGI]','[/ALERGI]');
      $s_other= getContents($soap->fields['subjective'],'[OTHER]','[/OTHER]');

      /* OBJECTIVE */
      $vital  = getContents($soap->fields['objective'],'[VITAL]','[/VITAL]');
      $pexam  = getContents($soap->fields['objective'],'[PEXAM]','[/PEXAM]');
      $sexam  = getContents($soap->fields['objective'],'[SEXAM]','[/SEXAM]');
      $obser  = getContents($soap->fields['objective'],'[OBSER]','[/OBSER]');
      $o_other= getContents($soap->fields['objective'],'[OTHER]','[/OTHER]');
			$refraksi = getContents($soap->fields['objective'],'[REFRAKSI]','[/REFRAKSI]');
      $o_lainnya= getContents($soap->fields['objective'],'[O_LAINNYA]','[/O_LAINNYA]');

      /* ASSESMENT */
      $diagnosis  = getContents($soap->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
      $problem    = getContents($soap->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]');
      $pnote      = getContents($soap->fields['assesment'],'[PNOTE]','[/PNOTE]');
      
      /*$a_other    = getContents($soap->fields['assesment'],'[OTHER]','[/OTHER]');
      $diagnosis_freetext  = getContents($soap->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]'); //[TID: 56518]
      $a_lainnya = getContents($soap->fields['assesment'],'[A_LAINNYA]','[/A_LAINNYA]');*/

      $a_other    = getContents($soap->fields['assesment'],'[PNOTE]','[/PNOTE]');
      $diagnosis_freetext  = getContents($soap->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]'); //[TID: 56518]
      $a_lainnya = getContents($soap->fields['assesment'],'[OTHER]','[/OTHER]');

      /* PLANNING */
      $order      = getContents($soap->fields['planning'],'[ORDER]','[/ORDER]');
      $advice     = getContents($soap->fields['planning'],'[ADVICE]','[/ADVICE]');
      $konsul     = getContents($soap->fields['planning'],'[KONSUL]','[/KONSUL]');
      $orderokvk  = getContents($soap->fields['planning'],'[ORDEROKVK]','[/ORDEROKVK]');
      $prescrip   = getContents($soap->fields['planning'],'[PRESCRIP]','[/PRESCRIP]');
      $p_other    = getContents($soap->fields['planning'],'[OTHER]','[/OTHER]');

      /*INTRUKSI*/
      $target      = getContents($soap->fields['intruksi'],'[TARGET]','[/TARGET]');


      $cekConfigPmk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'limitasi_revisi_soap'");

      $tpl->assign(array(
        //Subjective
        'SUBJECTIVE_PLAIN' => $soap->fields['subjective'],
        'dispWarningPmk' => $cekConfigPmk == 't' ? '' : 'none',
        'cc_hpi'  => $cchpi,
        'pmh'     => $pmh,
        'data_psh'=> $psh,
        'alergi'=> $alergi,
        's_other'=> $s_other,

        //Objective
        'OBJECTIVE_PLAIN' => $soap->fields['objective'],
        'vital' => $vital,
        'pexam' => $pexam,
        'sexam' => $sexam,
        'obser' => $obser,
        'o_other'=> $o_other,
				'refraksi' => $refraksi,
        'o_lainnya'=>$o_lainnya,

        //Assesment
        'ASSESMENT_PLAIN' => $soap->fields['assesment'],
        'diagnosis_freetext' => $diagnosis_freetext,
        'diagnosis_icd10'    => $diagnosis,
        'a_lainnya'          => $a_lainnya,
        'a_other'            => $a_other,

        //Planning
        'PLANNING_PLAIN' => $soap->fields['planning'],
        'data_order' => $order,
        'data_advice' => $advice,
        'data_prescrip' => $prescrip,
        'data_konsul' => $konsul,
        'data_orderokvk' => $orderokvk,
        'data_other_p' => $p_other,

        'INTRUKSI_PLAIN' => $soap->fields['intruksi'],
        'data_target' => $target,

        'soapid' => $soapid,
        'source' => $source,
        'inpatient' => $is_inpatient,
        'time'  => time(),

        'RELPATH'                         => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'REGPID'    => $soap->fields['regpid'],
				'maxx' => $is_bill ? '1' : '2',
      ));

      echo $tpl->echoParsedPage();
    }

    /* JAPAR: ACT REVISI SOAP */
    function sub_ActSoapRevision($base) {
      //$base->db->debug = 1;

      $soapid = $this->get_var('soapid');
      $is_inpatient = $this->get_var('is_inpatient');
      $source = $this->get_var('source');
      $is_perawat = FALSE;

      if($is_inpatient == "t") {

        if($source == "dokter") {
          $updateTable = "kunjungan_dokter";
          $pk = "kdid";
        } else {
          $updateTable = "ops_catper";
          $pk = "catperid";
          $is_perawat = TRUE;
        }

      } else { //Rajal

        if($source == "dokter") {
          $updateTable = "ops_diagnosa";
          $pk = "odid";
        } else {
          $updateTable = "ops_diagnosa_perawat";
          $pk = "odpid";
          $is_perawat = TRUE;
        }

      }

      if($is_perawat == FALSE) {
        $subjective = $this->_parseDataSOAP($this->get_var('SUBJECTIVE'), 'subjective');
        $objective  = $this->_parseDataSOAP($this->get_var('OBJECTIVE'), 'objective');
        $assesment  = $this->_parseDataSOAP($this->get_var('ASSESMENT'), 'assesment');
        $planning   = $this->_parseDataSOAP($this->get_var('PLANNING'), 'planning');
        $intruksi   = $this->_parseDataSOAP($this->get_var('INTRUKSI'), 'intruksi');
      } else {
        $subjective = $this->get_var('SUBJECTIVE');
        $objective  = $this->get_var('OBJECTIVE');
        $assesment  = $this->get_var('ASSESMENT');
        $planning   = $this->get_var('PLANNING');
        $intruksi   = $this->get_var('INTRUKSI');
      }

      $base->db->beginTrans();

      $up['subjective'] = $subjective;
      $up['objective'] = $objective;
      $up['assesment'] = $assesment;
      $up['intruksi'] = $intruksi;

      if($is_perawat == FALSE) // dokter
      {
        // untuk Planning 
        // hanya bisa update bagian Lainnya (OTHER)
        $rs_lama = $base->dbquery("SELECT b.pid, a.regpid, a.planning FROM {$updateTable} a, regpatient b WHERE a.regpid = b.regpid AND a.{$pk} = ".$soapid);
        $regpid = $rs_lama->fields['regpid'];
        $p_lama = $rs_lama->fields['planning'];
        $pid    = $rs_lama->fields['pid'];
        //echo 'P : '.$p_lama."<br>";

        // cek apakah ada tag OTHER
        if (strlen(strstr($p_lama,"[OTHER]"))>0) 
        {
          $p_other_tmp = explode("[OTHER]", $p_lama);
          $p_other_tmp = explode("[/OTHER]", $p_other_tmp[1]); // $p_other_tmp[1] = text setelah tag [OTHER]
          $p_other_lama = "[OTHER]".$p_other_tmp[0]."[/OTHER]"; // $p_other_tmp[0] = text setelah tag [/OTHER]

          $p_other_baru = $planning;

          //echo 'P - OTHER Lama :'.$p_other_lama."<br>";
          //echo 'P - OTHER Baru :'.$p_other_baru."<br>";

          // ubah bagian lainnya saja
          $up['planning'] = str_replace($p_other_lama, $p_other_baru, $p_lama);        
        }
        else // kalau ngga ada tag OTHER, ditambahin aja
        {
          $up['planning'] .= $planning;
        }

        // untuk ICD 10
        $icdid = $this->get_var('icdid');
        $is_utama = $this->get_var('is_utama');

        if(!empty($icdid))
        {
          $sql = "SELECT * FROM patient_icd WHERE 1=2";
          $rsi  = $base->dbQuery($sql);

          foreach ($icdid as $key => $value) 
          {
            $record = array();
            $record['regpid'] = $regpid;
            $record['icdid'] = $value;
            $record['is_utama'] = $is_utama[$key];
            $record['create_id'] = $this->S['userdata']->pid;
            $record['modify_id'] = $this->S['userdata']->pid;

            $sqp = "SELECT DATE_PART('year', AGE(a.date_birth)) as umur
                          , DATE_PART('month', AGE(a.date_birth)) as umur_bln
                          , DATE_PART('day', AGE(a.date_birth)) as umur_hari 
                    FROM person a
                    WHERE a.pid = $pid";
            $rp = $base->dbQuery($sqp);

            $umur       = ($rp->fields['umur']) ? $rp->fields['umur'] : 0;
            $umur_bln   = ($rp->fields['umur_bln']) ? $rp->fields['umur_bln'] : date('m');
            $umur_hari  = ($rp->fields['umur_hari']) ? $rp->fields['umur_hari'] : date('d');

            $record['umur'] = $umur;
            $record['umur_bln'] = $umur_bln;
            $record['umur_hari'] = $umur_hari;

            $sqli = $base->db->getInsertSql($rsi, $record);

            if($sqli!='')
              $ok = $base->dbquery($sqli);            
          }
        }
      }
      else // perawat
      {
        $up['planning'] = $planning;
      }

      //$this->my_print_r($up);

      $backupFirst = $base->dbQuery("INSERT INTO {$updateTable}_revision_history SELECT *, '{$_SESSION['userdata']->pid}', NOW() FROM {$updateTable} WHERE {$pk} = '{$soapid}'");
      if(!$backupFirst) {
        $base->db->rollBackTrans();
        die('<b>Error:</b> Backup Failed, Check Query Error.');
      } else {
        /* UPDATE SOAP NYA KALO BACKUP BERHASIL MAH */
        $sql = "SELECT * FROM {$updateTable} WHERE {$pk} = '{$soapid}'";
        $rs = $base->db->Execute($sql);
        $up['rev'] = $rs->fields['rev'] + 1;
        $up['modify_time'] = 'NOW()';
        $up['modify_id'] = $_SESSION['userdata']->pid;
        $sqli = $base->db->getUpdateSql($rs,$up);

        if($base->db->debug == true)
        {
           $base->db->rollBackTrans();
          die($sqli);
        }

        if($sqli!='')
          $updateSOAPNow = $base->dbQuery($sqli);
        else
          $updateSOAPNow = true;
	
	if(!$updateSOAPNow) {  
           $base->db->rollBackTrans();
          //die('<b>Error:</b> Update Failed, Check Query Error.');
               header('Content-Type: application/json');
                echo json_encode([
                        'status' => 400,
                        'message' => 'Update Failed, Check Query Error'
               ]);
        } else {    
                $base->db->commitTrans();
                header('Content-Type: application/json');
                echo json_encode([
                        'status' => 200,
                        'message' => 'OK'
                ]);
                                    
          //die("200 OK");
        }

      }

      if($base->db->debug == 1) {
         $base->db->rollBackTrans();
         die('DEBUG');
      }


    }
    //== END ACT SOAP REVISION

    /* s : coding_darah */
    function sub_apiSaveDarah($base)
    {
      // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
      # validate_token();
        
      $regpid = $this->get_var('regpid');
      $pid    = $this->get_var('pid');
      $doctor_id = $this->get_var('doctor_id',0);      
      // $hcid   = $this->get_patient_default_hcid($base, $regpid);
      $tgl_diperlukan   = $this->get_var('tgl_diperlukan');
      $darah_diagnosa_klinik   = $this->get_var('darah_diagnosa_klinik');
      $transfusi_sebelum   = $this->get_var('transfusi_sebelum');
      $kadar_hb   = $this->get_var('kadar_hb');
      $indikasi_transfusi   = $this->get_var('indikasi_transfusi');
      $gejala   = $this->get_var('gejala');
      $jenis_darah   = $this->get_var('jenis_darah');
      $rhesus   = $this->get_var('rhesus');
      $gol_darah   = $this->get_var('gol_darah');
      $jumlah   = $this->get_var('jumlah');
      $vol   = $this->get_var('vol');
      $user_order   = $this->S['userdata']->pid;
      $tgl_order   = 'now()';
      $keterangan   = $this->get_var('keterangan');
      $tgl_transfusi_sebelum   = $this->get_var('tgl_transfusi_sebelum');
      $kadar_trombosit   = $this->get_var('kadar_trombosit');
      $penerimaan_darah   = $this->get_var('penerimaan');
      $tipe_order = $this->get_var('tipe_order');
      $transfusi_ke = $this->get_var('transfusi_ke');

      $sql = "SELECT * FROM bank_darah_order WHERE 1=2";
      $rs = $base->dbquery($sql);

      $rec = array();
      $rec['doctor_id'] = $doctor_id;
      $rec['regpid'] = $regpid;
      $rec['tgl_diperlukan'] = $tgl_diperlukan;      
      $rec['darah_diagnosa_klinik'] = $darah_diagnosa_klinik;      
      $rec['transfusi_sebelum'] = $transfusi_sebelum; 
      $rec['kadar_hb'] = $kadar_hb; 
      $rec['indikasi_transfusi'] = $indikasi_transfusi;
      $rec['gejala'] = $gejala;
      $rec['jenis_darah'] = $jenis_darah;
      $rec['rhesus'] = $rhesus;
      $rec['gol_darah'] = $gol_darah;
      $rec['jumlah'] = $jumlah;
      $rec['vol'] = $vol;
      $rec['user_order'] = $user_order;
      $rec['tgl_order'] = $tgl_order;
      $rec['keterangan'] = $keterangan;
      $rec['tgl_transfusi_sebelum'] = $tgl_transfusi_sebelum;
      $rec['kadar_trombosit'] = $kadar_trombosit;
      $rec['penerimaan_darah'] = $penerimaan_darah;
      $rec['tipe_order'] = $tipe_order;
      $rec['transfusi_ke'] = $transfusi_ke;

      $sqli[] = $base->db->getInsertSQL($rs, $rec);

      $sqli[] = "UPDATE person SET blood_group = '{$gol_darah}' WHERE pid = {$pid}";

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
        $this->errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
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
    /* s : coding_darah */

    function sub_apiGetAlergi($base)
    {
      $param = strtolower($this->get_var('param','','txt'));
      $tipe = $this->get_var('tipe','','txt');
      if($tipe == 'snomed'){
        $q = "SELECT code as id, display||' / '||display_id as value,category FROM mst_alergi WHERE (lower(display) like '%$param%' OR lower(display_id) like '%$param%') ORDER BY code";
      }elseif($tipe == 'zat'){
        $q = "SELECT scode as id, sdesc as value,'' as category FROM signa WHERE type = 5 AND lower(sdesc) LIKE '%$param%' ORDER BY sdesc";
      }elseif($tipe == 'kel_alergi'){
        $q = "SELECT code as id, grup_alergi as value,'' as category FROM mst_grup_alergi WHERE lower(grup_alergi) LIKE '%$param%' ORDER BY code";
      }
      $r = $base->db->Execute($q);

      $data = array();

      while ( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      die(json_encode($data));
    }



    function sub_apiDataResumeMPP($base)
    {
      $regpid = intval($this->get_var('regpid'));
      $pid = intval($this->get_var('pid'));
      $mppid = intval($this->get_var('mppid'));

      if (!empty($regpid)) $addSQL = " AND b.regpid = {$regpid}";
      if (!empty($mppid)) $addSQL = " AND a.mppid = {$mppid}";
      $rs = $base->dbQuery("SELECT a.*, get_name(a.create_id) AS create_name, 
        to_char(COALESCE(a.modify_time, a.create_time), 'DD MONTH YYYY') AS timestamp_date,
        to_char(COALESCE(a.modify_time, a.create_time), 'HH24:MI:SS') AS timestamp_time,
        to_char(a.tgl_mpp, 'DD MONTH YYYY') AS tgl_mpp_txt,
        to_char(a.jam_mpp, 'HH24:MI') AS jam_mpp_txt
        FROM manajemen_pelayanan_pasien a 
        LEFT JOIN regpatient b ON a.regpid = b.regpid
        WHERE b.pid = {$pid} {$addSQL}
				ORDER BY mppid DESC");
      $data = $rs->GetArray();
      foreach ((array) $data as $k => $mpp) {
        $data[$k]['data_mpp'] = unserialize($data[$k]['data_mpp']);
      }

      header('Content-Type: application/json');
      die(json_encode(array('success' => true, 'data' => $data, 'msg' => 'OK' )));
    }

    function sub_apiDeleteMPP($base)
    {
      $regpid = intval($this->get_var('regpid'));
      $pid = intval($this->get_var('pid'));
      $mppid = intval($this->get_var('mppid'));

      $base->db->BeginTrans();

      $sql = "DELETE FROM manajemen_pelayanan_pasien WHERE regpid = $regpid AND mppid = $mppid";
      $ok = $base->dbQuery($sql);

      if ($base->db->debug) {
        $base->db->RollbackTrans();
        die("DEBUG");
      } else if (!$ok) {
        $base->db->RollbackTrans();
        $message = "Data gagal dihapus";
      } else {
        $base->db->CommitTrans();
        $message = "Data berhasil dihapus";
      }

      header('content-type: application/json');
      echo json_encode(array(
        'message' => $message,
        'error' => (bool) !$ok,
      ));
      die();
    }

		    function sub_apiGetCopySoapLast ($base) /*{{{*/
    {
      // if($this->S['userdata']->pid==1)$base->db->debug=true;
      $regpid = intval($this->get_var('regpid', 0));
      $source = $this->get_var('source', '');

      if (!$regpid)
      {
        $dataJson = array(
          'success' => false,
          'msg'     => 'Regpid tidak ada'
        );

        die(json_encode($dataJson));
      }

      if (!$source)
      {
        $dataJson = array(
          'success' => false,
          'msg'     => 'Source tidak ada'
        );

        die(json_encode($dataJson));
      }

      $inp = $base->db->GetOne("SELECT is_inpatient FROM regpatient WHERE regpid = ?", array($regpid));
      $rs_reg = $base->dbQuery("SELECT pid,doctor_id from regpatient where regpid=".$regpid);

      if($_SESSION['userdata']->pid==1){
        $id_user = $rs_reg->fields['doctor_id'];
      }else{
        $id_user = $_SESSION['userdata']->pid;
      }

      // if ($inp == 't')
      // {
        $table = "kunjungan_dokter a,regpatient b";
        $id = "a.tgl_kunjungan as id";
        // $addsql = "status ISNULL AND";
        $addsql = "AND a.pid = '".$id_user."'";

        if ($source == 'Perawat')
        {
          $table = "ops_catper a,regpatient b";
          $id = "a.tanggal as id";
          $addsql = "AND a.pid = '".$id_user."'";
        }
      // }
      /*else
      {*/
        $table2 = "ops_diagnosa a,regpatient b";
        $id2 = "a.diag_date as id";
        $addsql2 = "AND a.is_perawat <> 't' AND a.doctor_id = '".$id_user."'";

        if ($source == 'Perawat')
        {
          $table2 = "ops_diagnosa_perawat a,regpatient b";
          $id2 = "a.diag_date as id";
          $addsql2 = "AND a.doctor_id = '".$id_user."'";
        }
      //}

      //$sql = "SELECT subjective, objective, assesment, planning FROM $table WHERE regpid = ? $addsql ORDER BY $id DESC LIMIT 1";
      $sql = "SELECT z.* FROM (SELECT subjective, objective, assesment, planning, $id FROM $table WHERE b.pid = ".$rs_reg->fields['pid']." AND b.regpid = a.regpid $addsql
                UNION ALL
              SELECT subjective, objective, assesment, planning, $id2 FROM $table2 WHERE b.pid = ".$rs_reg->fields['pid']." AND b.regpid = a.regpid $addsql2) as z ORDER BY z.id DESC LIMIT 1";
			
      // $r = $base->db->Execute($sql, array($regpid));
      $r = $base->dbQuery($sql);
			$list_mandatory = $base->dbQuery("SELECT * FROM list_konten_soap WHERE mandatory IS TRUE");
			$subjective = $objective =  $assesment = $planning = array();
			if(!$r->EOF){
		  $success = true;
			while(!$list_mandatory->EOF){
				if($list_mandatory->fields['grup'] == 's'){
			  	$subjective[$list_mandatory->fields['param_def']] = getContents($r->fields['subjective'], '['.$list_mandatory->fields['param_def'].']', '[/'.$list_mandatory->fields['param_def'].']');				
				}else if($list_mandatory->fields['grup'] == 'o'){
					$objective[$list_mandatory->fields['param_def']] = getContents($r->fields['objective'], '['.$list_mandatory->fields['param_def'].']', '[/'.$list_mandatory->fields['param_def'].']');		
				}else if($list_mandatory->fields['grup'] == 'a'){
          $assesment[$list_mandatory->fields['param_def']] = getContents($r->fields['assesment'], '['.$list_mandatory->fields['param_def'].']', '[/'.$list_mandatory->fields['param_def'].']');
        }else if($list_mandatory->fields['grup'] == 'p'){
          $planning[$list_mandatory->fields['param_def']]  = getContents($r->fields['planning'], '['.$list_mandatory->fields['param_def'].']', '[/'.$list_mandatory->fields['param_def'].']');
        }



				$list_mandatory->moveNext();
		  }

			// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
			// Keluhan Utama SNOMED CT & Prognosis Term sengaja tidak didaftarkan di list_konten_soap
			// (biar tidak ikut jadi field mandatory saat simpan SOAP), jadi diambil manual di sini
			$subjective['CCHPI_SS']      = getContents($r->fields['subjective'], '[CCHPI_SS]', '[/CCHPI_SS]');
			$assesment['PROGNOSIS_CODE'] = getContents($r->fields['assesment'], '[PROGNOSIS_CODE]', '[/PROGNOSIS_CODE]');
			$assesment['PROGNOSIS_TXT']  = getContents($r->fields['assesment'], '[PROGNOSIS_TXT]', '[/PROGNOSIS_TXT]');
			// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END

		 }else{
			 $success = false;
			}
//		myprint_r($subjective);

      $data = array(
        'success' => $success,
        'data'    => array(
          'subjective'  => $subjective,
          'objective'   => $objective,
          'assesment'   => $assesment,
          'planning'    => $planning,
        )
      );
//	myprint_r($data);
      die(json_encode($data));
    } /*}}}*/

		function sub_patientCreateAppointment($base) /*{{{*/
		{
      			$tpl = $base->_get_tpl('modules/patient/patient_create_appointment.html');
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$from = $this->get_var('from');

			$sql_dept = "SELECT name_formal,did FROM department WHERE (is_sub_dept='t' OR dept_type = '0')";
			$rs_dept = $base->dbquery($sql_dept);
			$cb_dept = $rs_dept->getMenu2('did-label', null, true, false, 0, 'id="did-label" class="textbox"');

			$sql_doc = "SELECT nama, pid FROM list_dokter WHERE (is_dead OR is_discharged) IS NOT TRUE";
			$rs_doc = $base->dbquery($sql_doc);
			$cb_doc = $rs_doc->getMenu2('doctor_id-label', null, true, false, 0, 'id="doctor_id-label" class="textbox"');

			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_new'");
			$rs_reg = $base->dbQuery("SELECT ifirm_id, no_sep FROM regpatient WHERE regpid = {$regpid}");
			$arr_ifirm_bpjs     = explode(",",$ifirm_bpjs);
		

			$tpl->assign(array(
				'CB_DEPT' => $cb_dept,
				'CB_DOC' => $cb_doc,
				'VTGL' => date('d-m-Y'),
				'REGPID' => $regpid,
				'PID' => $pid,
				'FROM' => $from,
				'SEP' => $rs_reg->fields['no_sep'],
				'IS_BPJS' => (in_array($rs_reg->fields['ifirm_id'],$arr_ifirm_bpjs)) ? TRUE : FALSE,
				'DISP_BPJS' => (in_array($rs_reg->fields['ifirm_id'],$arr_ifirm_bpjs))? '' : 'style="display: none;"',
				'DISP_BPJS2' => (in_array($rs_reg->fields['ifirm_id'],$arr_ifirm_bpjs))? 'style="display: none;"' : '',
			));

			// , '{VPEID}','{VTGL}','{VDSID}', '{VDID}', '{VDOCTOR_ID}'

			$tpl->defineDynamicBlock(array('row'));
			$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
			$sql = "SELECT a.pid, get_name(a.pid) AS nama_pasien, a.peid, a.tgl_janji, a.dsid, a.did, a.doctor_id,
          get_department_name(a.did) AS dept_name, get_name(a.doctor_id) AS doctor_name,b.no_surat,b.jns_kontrol
        FROM perjanjian a LEFT JOIN vclaim_rencana_kontrol_inap b ON (a.kode_booking_jkn = b.kode_booking_jkn)
        WHERE a.pid = {$pid} AND a.tipe_janji = 0 AND a.tgl_janji::date >= now()::date";
			$rs = $base->dbQuery($sql);
			$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

			if ($rs->EOF) {
				$tpl->assign('row', '<tr><td colspan="3" class="text-center text-danger">Tidak ada perjanjian</td></tr>');
			}

			while (!$rs->EOF) {
				$tgl = date('d-m-Y H:i', strtotime($rs->fields['tgl_janji'])) . ' WIB';
				$tpl->assignDynamic('row', array(
					'TGL' => $tgl,
					'DID' => $rs->fields['dept_name'],
					'VTXT' => "Perjanjian Rawat Jalan pada {$tgl} ke dokter {$rs->fields['doctor_name']}",
					'VDATA' => base64_encode(json_encode($rs->fields)),
					'VNO_SURAT' => $rs->fields['no_surat'],
          'VJNS_KONTROL' => $rs->fields['jns_kontrol'],
          'DISP_SURKON' => ($rs->fields['no_surat']) ? '' : 'display:none',
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}

			$tpl->echoParsedPage();
		} /*}}}*/

		function sub_delImgTemp($base){
      # $base->db->debug = true;
      $regpid = @intval($this->get_var('regpid'));
      // $tipe   = $this->get_var('tipe');
      $user   = $this->S['userdata']->pid;
      $time   = date('Y-m-d');
      $img_id = $this->get_var('img_id');


      if ( !$regpid )
        die(json_encode(array('success'=>false, 'msg'=>'regpid tidak boleh kosong')));
      // if ( !$tipe )
      //   die(json_encode(array('success'=>false, 'msg'=>'tipe tidak boleh kosong')));

      $base->db->beginTrans();


      $q2 = "DELETE FROM temp_soap_data WHERE regpid = $regpid AND tsdid IN ($img_id) AND user_id = $user --AND DATE(entry_time) = DATE('$time')";
      $r = $base->dbQuery($q);
      $r2 = $base->dbQuery($q2);

      if ( !$r && !$r2 ) {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'gagal menghapus temp_soap_data tipe : image')));
      } else {

        $checksum = uniqid('',true);

        $base->db->commitTrans();
        die(json_encode(array('success'=>true, 'msg'=>'temp_soap_data tipe : image berhasil dihapus', 'checksum'=>$checksum)));
      }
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

