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
			
			$regnum = $this->get_var('regnum', '1711020021');
      $regpid = $this->get_var('regpid');
      $pid 		= $this->get_var('pid');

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

      $q = "SELECT subjective, objective, assesment, planning
                  , TO_CHAR(diag_date, 'DD Month YYYY') as diag_date
                  , TO_CHAR(diag_date, 'HH24:MI') as diag_time
                  , odid as id, get_name(doctor_id) as doctor
            FROM ops_diagnosa
            WHERE 1 = 1 $condition
            ORDER BY diag_date";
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

        if ( !$exist )
          $sub['data_subjective'] = trim($r->fields['subjective']);

        ### END SUBJECTIVE

        ### PARSING OBJECTIVE
        # GET CONTENT BETWEEN CERTAIN TAGS
        $vital  = getContents($r->fields['objective'],'[VITAL]','[/VITAL]');
        $pexam  = getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]');
        $sexam  = getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]');
        $obser  = getContents($r->fields['objective'],'[OBSER]','[/OBSER]');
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
          $obj['pexam'] = array('data_pexam' => trim($pexam[0]));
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

        if ( !$exist )
          $obj['data_objective'] = trim($r->fields['objective']);

        ### END OBJECTIVE

        ### PARSING ASSESMENT
        # GET CONTENT BETWEEN CERTAIN TAGS
        $diagnosis  = getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
        $problem    = getContents($r->fields['assesment'],'[PROBLEM]','[/PROBLEM]');
        $pnote      = getContents($r->fields['assesment'],'[PNOTE]','[/PNOTE]');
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

        if ( !$exist )
          $ass['data_assesment'] = trim($r->fields['assesment']);

        ### END ASSESMENT

        ### PARSING PLANNING
        # GET CONTENT BETWEEN CERTAIN TAGS
        $order    = getContents($r->fields['planning'],'[ORDER]','[/ORDER]');
        $advice   = getContents($r->fields['planning'],'[ADVICE]','[/ADVICE]');
        $prescrip = getContents($r->fields['planning'],'[PRESCRIP]','[/PRESCRIP]');
        $exist  = false;
        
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
        
        if ( isset($prescrip[0]) )
        {
          $exist = true;
          $pla['prescrip'] = array('data_prescrip' => trim($prescrip[0]));
        }

        if ( !$exist )
          $pla['data_planning'] = trim($r->fields['planning']);

        ### END ASSESMENT

        ## ADD TO DATA
        $data['DataSOAP'][] = array_merge(
                                array(
                                  'id'        => $r->fields['id'],
                                  'inc'       => $inc++,
                                  'diag_date' => $r->fields['diag_date'],
                                  'diag_time' => $r->fields['diag_time'],
                                  'doctor'    => $r->fields['doctor']
                                ),
                                array( 'DataSubjective' => $sub ),
                                array( 'DataObjective'  => $obj ),
                                array( 'DataAssesment'  => $ass ),
                                array( 'DataPlanning'   => $pla )
                              );
        $r->moveNext();
      }

      $tpl = $base->_get_tpl('modules/patient/patient_notes/patient_notes.html');

      $_JWT = create_token();

      $tpl->assign(array(
        'RELPATH'         => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'PROFILE_HEADER'  => _getProfilePasientHeader ($base, $pid, $regnum, $_JWT, $regpid),
        'NAV'             => _getNav($base, $pid, $regnum, $_JWT, $regpid),
        'TPL_DATA'        => json_encode($data),
        'REGPID'          => $regpid,
        'ALERT'           => $alert,
      ));

      # set javascript variable
      echo "<script>
              var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
              var _JWT = '".$_JWT."';
              var REGPID = ".$regpid.";
              var PID = ".$pid.";
            </script>";

      $tpl->echoParsedPage();
		}

    function sub_apiSaveSOAP($base)
    {

      # $base->db->debug = true;

      $regpid = @intval($this->get_var('regpid'));
      $data   = $this->get_var('data');

      $subjective = $this->_parseDataSOAP($data['subjective'], 'subjective');
      $objective  = $this->_parseDataSOAP($data['objective'], 'objective');
      $assesment  = $this->_parseDataSOAP($data['assesment'], 'assesment');
      $planning   = $this->_parseDataSOAP($data['planning'], 'planning');

      $doctor_id  = $this->S['userdata']->pid;

      $q = "INSERT INTO ops_diagnosa(subjective, objective, assesment, planning, diag_date, referrer_diag_date, regpid, doctor_id)
                  VALUES('$subjective', '$objective', '$assesment', '$planning', 'NOW()', 'NOW()', $regpid, $doctor_id)";
      $ok = $base->db->Execute($q);

      if ( $ok )
      {
        $locid = @intval($this->S['SOAP'][$regpid]['planning']['LOCIDS']);
        $romid = @intval($this->S['SOAP'][$regpid]['planning']['ROMIDS']);

        $ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");

        if ( !$ifirm_id )
        {
          # SET IS_VALID TRUE LAB
          if ( $locid )
          {
            $ok = $base->dbGetOne("UPDATE laboratory_order_chem SET is_valid = 't', confirmation_time = 'NOW()' WHERE locid = $locid");
            if ( $ok )
              $ok = $base->dbGetOne("UPDATE note_patient SET is_closed = 't' WHERE locid = $locid");
          }

          # SET IS_VALID TRUE RAD
          if ( $romid )
          {
            $ok = $base->dbGetOne("UPDATE radiologi_order_mst SET is_valid = 't', confirmation_time = 'NOW()' WHERE romid = $romid");
            if ( $ok )
              $ok = $base->dbGetOne("UPDATE note_patient SET is_closed = 't' WHERE romid = $romid");
          }
        }

        if ( $ok )
        {
          # clear session
          unset($_SESSION['SOAP'][$regpid]);
          die(json_encode(array('success'=>true, 'msg'=>'SOAP berhasil disimpan')));
        }
        else
        {
          die(json_encode(array('success'=>false, 'msg'=>'GAGAL saat update lab_chem / note_patient')));
        }
      }
      else
      {
        die(json_encode(array('success'=>false, 'msg'=>'SOAP GAGAL disimpan')));
      }

    }

    function _parseDataSOAP($data, $field)
    {
      $ret = '';

      if ( is_array($data) )
      {
        foreach ($data as $k => $v) {
          if ( $v )
            $ret .= '['.$k.']'.$v.'[/'.$k.']';
        }
      }

      return $ret;
    }

    function sub_apiGetIcd($base)
    {
      validate_token();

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

    function sub_apiSaveOrderLab($base)
    {
      # if ($this->S['userdata']->pid == 1) $base->db->debug = true; # DEBUG
      # validate_token();
    
      $regpid                 = @intval($this->get_var('regpid'));
      $tester_id              = @intval($this->get_var('tester_id'));
      #$jml                    = @intval($this->Get_Jumlah_Antri_Lab($base));
      #$num                    = $jml+1;
      $pid                    = @intval($this->get_var('pid'));
      #$no_urut                = $num;
      $create_id              = $this->S['userdata']->pid;
      
      $hcid                   = $this->get_patient_hcid($base, $regpid);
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
                
                    $rs_sub_sub->movenext();
                  }
                             
                  $rs_sub->movenext(); 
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
          $recConfirm['is_valid'] = 'f';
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

        if ( isset($_SESSION['SOAP'][$regpid]['planning']['LOCIDS']) )
        {
          $_SESSION['SOAP'][$regpid]['planning']['LOCIDS'] .= ', ' . $locid;
        }
        else
        {
          $_SESSION['SOAP'][$regpid]['planning']['LOCIDS'] = $locid;
        }

        die(json_encode(array('success'=>true, 'msg'=>'Order berhasil disimpan, hubungi bagian lab untuk mengkonfirmasi')));
      }
    }

    function sub_apiSaveOrderRad($base)
    {
      # $base->db->debug = true;
      # validate_token();

      $pid            = $this->get_var('pid');
      $regpid_parent  = $this->get_var('regpid');
      $ref_notes      = $this->get_var('ref_notes');
      # $jml            = $this->Get_Jumlah_Antri_Radiologi($base);
      # $num            = $jml+1;
      # $no_urut        = $num;
      $create_id      = $this->S['userdata']->pid;
      $hcid           = $this->get_patient_hcid($base, $regpid_parent);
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

        $ok = $base->dbQuery("UPDATE radiologi_order_mst SET is_valid = 'f' WHERE romid = $romid");
        
        # insert into note_patient
        $data['is_closed'] = 'f';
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

        if ( isset($_SESSION['SOAP'][$regpid]['planning']['ROMIDS']) )
        {
          $_SESSION['SOAP'][$regpid]['planning']['ROMIDS'] .= ', ' . $romid;
        }
        else
        {
          $_SESSION['SOAP'][$regpid]['planning']['ROMIDS'] = $romid;
        }

        die(json_encode(array('success'=>true, 'msg'=>'Order radiologi berhasil disimpan')));
      }
    }

    function sub_apiSaveOrderHemo($base)
    {
      # if ($this->S['userdata']->pid == 1) $base->db->debug = true; # DEBUG
      # validate_token();

      $rec            = $this->P;
      $rec['regpid']  = $this->get_var('regpid');
      $rec['pid']     = $this->get_var('pid');
      $ptiid          = $this->get_var('ptiid');
      $hcid           = $this->get_var('hcid');
    
      $base->db->beginTrans();
      
      $rec['create_id']         = $this->S['userdata']->pid;
      $rec['modify_id']         = $this->S['userdata']->pid;
      $rec['is_subspecialist']  = $this->get_var('is_subspecialist','f');
      $rec['doctor_id']         = $rec['doc_id'];
      $doc_id                   = $rec['doc_id'];
      $pttid = $rec['pttid'];   
      $pid = (int) $this->get_var('pid');
      
      $cek_id_doc = "SELECT A.ttid FROM person A WHERE A.pid = '$doc_id'";
      $ttid_2 = $base->dbGetOne($cek_id_doc);

      $regpid = (int) $this->get_var('regpid');
      $pid = (int) $this->get_var('pid');
      
      # $tm = $this->get_var('thn').'-'.$this->get_var('bln').'-'.$this->get_var('tgl').' '.$this->get_var('waktu').':00';
      # dioverride ke tanggal sekarang
      $tm = date('Y-m-d H:i');
      $sqli = array();
      
      $cek_fgid_pasien = "SELECT B.fgid 
                          FROM regpatient A, insurance_firm B 
                          WHERE A.ifirm_id = B.ifirm_id 
                            AND A.pid = '$pid'
                            AND A.regpid = '$regpid'";
      $fgid_= $base->dbGetOne($cek_fgid_pasien);

      if( !$fgid_ )
        $fgid_ = 1;
      
      # jangmed order di registrasi yg sama

      $sqc = "SELECT jmid 
              FROM jangmed_order
              WHERE did = (SELECT did FROM department WHERE dept_code='hemodialisa') AND regpid = $regpid
                AND date(tgl_order) = date(now())
              ORDER BY tgl_order DESC ";
      $rc = $base->db->Execute($sqc);

      if($rc->EOF) # kalau belum ada jangmednya buat baru
      {
        $sql = "SELECT NEXTVAL('jangmed_order_jmid_seq')";
        $newjmid = $base->dbGetOne($sql);
        $rec['jmid']        = $newjmid;
        $rec['status']      = 'f';
        $rec['tgl_order']   = $tm;
        $rec['did']         = $base->dbGetOne("SELECT did FROM department WHERE dept_code='hemodialisa'");
        $rec['diagnosa']    = $this->get_var('diagnosa');
        $rec['hcid']        = $this->get_var('hcid');
        
        $sql  = "SELECT * FROM jangmed_order WHERE jmid = -1";
        $rs   = $base->dbquery($sql);
        $sqli = $base->db->getInsertSql($rs,$rec);
        $ok = $base->dbquery($sqli);
      }
      else # kalau sudah ada pakai jangmed lama
        $rec['jmid'] = $rc->fields['jmid'];
            
      $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);
      
      $jmltdkpaket = $this->get_var('jmltdkpaket');
      
      foreach($ptiid as $k => $v)
      {
        $hcid_ = $hcid[$k];
        $ptiid = $v;
        $sql_cek_="SELECT A.pttid 
              FROM poly_tdk_tarif A 
              WHERE A.hcid = '$hcid_' 
                  AND A.ptiid = '$ptiid' 
                  AND A.ttid = '$ttid_2' 
                  AND A.fgid = '$fgid_'
                  AND periode_start <= '".$periode_date."' 
                  AND is_active ='t' 
                  AND tarif_tdk > 0 
              ORDER BY periode_start DESC 
              LIMIT 1";
        $pttid_new = $base->dbGetOne($sql_cek_);
        
        # kalau ngga ada tarif cek tarif umum
        if( $pttid_new == '' ) # kalo belum ada tarif
        {
          $sql_cek_ = "SELECT A.pttid 
                       FROM poly_tdk_tarif A 
                       WHERE A.hcid='$hcid_' 
                          AND A.ptiid='$ptiid' 
                          AND A.ttid='$ttid_2' 
                          AND A.fgid=1
                          AND periode_start <= '".$periode_date."' 
                          AND is_active ='t' 
                          AND tarif_tdk > 0 
                       ORDER BY periode_start DESC 
                       LIMIT 1";
          $pttid_new = $base->dbGetOne($sql_cek_);
        }
        
        # kalau masih belum ada juga, batal input
        if( $pttid_new == '' ) # kalo belum ada tarif
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'BELUM ADA TARIF')));
        }
        
        $sql = "SELECT * FROM hemodialisa_tindakan_list WHERE 1=2";
        $rs_tdk = $base->db->Execute($sql);
        
        $ptid = $base->dbGetOne("SELECT NEXTVAL('hemodialisa_tindakan_list_ptid_seq')");
        
        $rec['ptid']            = $ptid;
        $rec['pttid']           = $pttid_new;
        $rec['tgl_tindakan']    = $tm;
        $rec['ptiid']           = $v;
        $rec['hemodialisa_ke']  = $this->get_var('hemo_ke');
        
        if( $jmltdkpaket[$k] > 1 )
        {
          $rec['paket_parent_ptid'] = $ptid;
          $rec['jml_tdk_paket']     = $jmltdkpaket[$k];
        }
        else
        {
          $rec['paket_parent_ptid'] = 'null';
          $rec['jml_tdk_paket']     = 'null';
        }
                
        $sqli = $base->db->getInsertSql($rs_tdk,$rec);
        $ok = $base->db->Execute($sqli);
        
        # autoconfirm jika config true
        LoadClass('modules.person.patient.tindakan_hemodialisa');                
        $konfirm = new tindakan_hemodialisa($base,'_dummy');
        $cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_hemo' ");
        if($cekaut=='t')
        {  
          $konfirm->Q['jmid']   = $rec['jmid'];
          $konfirm->Q['pid']    = $pid;
          $konfirm->Q['billid'] = $ptid;
          $konfirm->Q['regpid'] = $regpid;
          $konfirm->Q['desc']   = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$ptiid);
          $konfirm->Q['from']   = 'registrasi';
          $konfirm->sub_medical_treatment_confirm($base);
        }
      }
                    
      # start transaksi
      foreach( $sqli as $k => $v )
      {
        $ok = $base->db->Execute($v);
        if(!$ok) break;
      }
                
      if( $base->db->debug == true )
      {
        $base->db->rollBackTrans();
        die("Insert Failed...");
      }
          
      if( !$ok || $base->db->debug )
      {
        $base->db->rollBackTrans();
        die("Insert Failed...");
      }
      else
      {
        $base->db->commitTrans();
      }

      $base->kcfg['soft_error'] = false;

      die(json_encode(array('success'=>true,'msg'=>'Order hemodialisa berhasil disimpan')));
    }

    function sub_apiSaveTindakan($base)
    {
      # $base->db->debug = true;
      # validate_token();
      
      $tdkdid = $this->get_var('did');
        
      $regpid = $this->get_var('regpid');
      $pid    = $this->get_var('pid');
      $doc_id = $this->get_var('doc_id',0);
      $ptiid  = $this->get_var('ptiid');
      $hcid   = $this->get_patient_hcid($base, $regpid);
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
            if ( isset($_SESSION['SOAP'][$regpid]['planning']['PTIDS']) )
              $_SESSION['SOAP'][$regpid]['planning']['PTIDS'] .= ', ' . $ptid;
            else
              $_SESSION['SOAP'][$regpid]['planning']['PTIDS'] = $ptid;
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
      $qty    = $this->get_var('qty', 1);
      $cito   = $this->get_var('cito', 'f');

      if ( !$regpid )
        die(json_encode(array('success'=>false, 'msg'=>'regpid tidak boleh kosong')));
      if ( !$tipe )
        die(json_encode(array('success'=>false, 'msg'=>'tipe tidak boleh kosong')));
      if ( !$id )
        die(json_encode(array('success'=>false, 'msg'=>'id tidak boleh kosong')));

      if ( $cito == 'true' ) $cito = 't';
      if ( $cito == 'false' ) $cito = 'f';

      $q = "INSERT INTO temp_soap_data(regpid, tipe, data_id, data_text, qty, cito, other_notes) VALUES($regpid, '$tipe', $id, '$text', $qty, '$cito', '$diag')";
      $r = $base->dbQuery($q);

      if ( !$r )
        die(json_encode(array('success'=>false, 'msg'=>'Gagal insert temp_data_soap')));

      die(json_encode(array('success'=>true, 'msg'=>'data temp_data_soap berhasil disimpan')));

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
