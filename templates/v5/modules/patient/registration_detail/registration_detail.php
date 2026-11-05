<?php

  # load class patient
  require_once('../patient.php');

  class registration_detail extends patient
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
	    //$base->db->debug = 1;i
      //if($this->S['userdata']->pid == 1)$base->db->debug = true;
      $tpl = $base->_get_tpl('modules/patient/registration_detail/registration_detail.html');
      $pid = $this->get_var('pid', '', 'int'); 
      $regnum = $this->get_var('regnum', '', 'txt'); 
      $regpid = $this->get_var('regpid', '', 'int'); 
      $jwt = create_token();

      $edit_dokter_status = 'dokter';

      $cek_edit_dokter = $base->dbGetOne("SELECT 'iya' FROM regpatient WHERE current_dept_nr <> 18 AND is_inpatient IS NOT TRUE AND regpid = " . intval($regpid));

      if ( $cek_edit_dokter == 'iya' ) {
        $edit_dokter_status = 'dokter_rj';
      }

      $get_title = $base->dbGetone("SELECT title FROM person where pid = ".$pid);
      $is_inpatient = $base->dbGetone("SELECT is_inpatient FROM regpatient where regpid = ".$regpid);
      $sql = "SELECT b.dept_code, b.name_formal, a.is_prioritas, a.is_inpatient, a.ifirm_id, a.no_sep, a.current_dept_nr, a.doctor_id, c.fgid
                FROM regpatient a
                JOIN department b ON a.current_dept_nr = b.did
                LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id
                WHERE a.regpid=?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs_reg = $base->db->Execute($sql,array($regpid));
      $dept = $rs_reg->fields['name_formal'];
      $dept_code = $rs_reg->fields['dept_code'];
                        $hcid = ($rs_reg->fields['is_prioritas'] == 't') ? 0 : $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'hcid_prioritas'");

      $ifirm_bpjs     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_new'");
      $arr_ifirm_bpjs = explode(",", $ifirm_bpjs);
      $is_bpjs        = in_array($rs_reg->fields['ifirm_id'], $arr_ifirm_bpjs) ? 'true' : 'false';
      $fgid = $rs_reg->fields['fgid'];

      if($is_bpjs === 'true' && $fgid == 5){
              $is_bpjs = 'false';
      } 

      $tpl->assign(array(
        'edit_dokter_status' => $edit_dokter_status,
        'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'NAV'     => _getNav($base, $pid, $regnum, $jwt, $regpid),
        'PROFILE_HEADER'  => _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),
        'randomId'  => uniqid('', true),
        'hiddenranap' => $is_inpatient=='t' ? '' : 'style="display:none;"',
        'button_edit_perusahaan' => $rs_reg->fields['ifirm_id'] != '' && $is_bpjs == 'false' ? '<i class="fa fa-edit pointer" title="{{Edit Perusahaan}}" id="edit_perusahaan"></i>'  : '',
        'button_edit_otc' => $pid > 0 ? '' : '<button type="button" class="btn btn-success font-xs" id="edit_info_otc">EDIT PASIEN OTC</button>',
        'button_cover_mcu' => $dept_code == 'mcu' ? '<button type="button" class="btn btn-warning font-xs" id="cover_mcu">COVER MCU</button>' : '',
        # tombol consent RME Nasional (SSRME) hanya relevan bila registrasi punya DPJP
        'LOGO_SSRME'        => $base->kcfg['relpath'] . 'images/logo_satusehat.png',
      ));
	
	    $patient_did = $rs_reg->fields['current_dept_nr'];
      if($patient_did == 27) {
        $is_mcu = 't';
      } else {
        $is_mcu = 'f';
      }

    

      # set javascript variable
      echo "<script>
              var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
              var _JWT = '".$jwt."';
              var _PID = '".$pid."';
              var _REGPID = '".$regpid."';
              var _REGNUM = '".$regnum."';
              var _PATHOLD = '".$base->kcfg['relpath']."';
              var _SID = '".MYSID."';
              var _DEPT = '".$dept."';
              var _TITLE = '".$get_title."';
              var is_perj = false;
              var poid = '';
              var pid = '".$pid."';
              var edit_dokter_status = '".$edit_dokter_status."';
              var _USERID = '".$this->S['userdata']->pid."';
							var _ISMCU = '".$is_mcu."';
              var _HCID = '".intval($hcid)."';
              var _IS_BPJS = {$is_bpjs}; 
              var _SEP     = '{$no_sep}';  
	    </script>";

      $tpl->echoParsedPage();      
    }

    function sub_apiRmeNasionalConsentLink($base)
    {
      $pid    = $this->get_var('pid', 0, 'int');
      $regpid = $this->get_var('regpid', 0, 'int');

      $doctor_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = " . $regpid);

      if ( !$doctor_id ) {
        die(json_encode(array('success'=>false, 'url'=>'', 'message'=>'Registrasi ini belum punya dokter penanggung jawab.')));
      }

      loadClass('modules.satusehat');

      die(json_encode(SatuSehat::rme_nasional_request($base, 'api/rme-nasional/consent-link', $pid, $doctor_id, $regpid)));
    }

    function sub_apiGetDetailRegistration($base)
    {
      # untuk function api harus validasi token dulu
      validate_token();
      //if($this->S['userdata']->pid==1) $base->db->debug = 1;

      $pid = $this->get_var('pid', '', 'int'); 
      $regnum = $this->get_var('regnum', '', 'txt'); 
      $regpid = $this->get_var('regpid', '', 'int');

      $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

      $sql = "SELECT (CASE WHEN a.is_discharged='t' THEN to_char(a.discharge_date,'DD Mon YYYY') ELSE 'Pasien masih dalam perawatan' END) AS discharge_date, 
                    (CASE WHEN a.is_inpatient='f' THEN 
                      (CASE WHEN a.current_dept_nr = 26 THEN c.name_formal || a.history ELSE c.name_formal END)
                      ELSE COALESCE(d.class_name,'') || ' - ' || COALESCE(d.room_prefix,'') || ' ' || COALESCE(d.room_nr,'') || ' - ' || COALESCE(d.bed_nr::varchar,'') END) as ruang
		      , e.name_real as docname, f.ifirm_name
		 	, CASE
				WHEN icr.corporate_source = 'insurance_firm' THEN corp_f.ifirm_name
			ELSE corp_m.coorporate_name
			END as ifirm_member
			, a.nopeg, a.no_sep,
                    a.nama_pegawai, a.bagian, a.subgroup, a.hub_pegawai, a.referrer_notes as diag, h.name_real as usercreate,
                    (CASE WHEN a.req_hcid=NULL THEN '' ELSE i.class_name END) detail_reqclass, f.ifirm_id
					, j.plname, k.pmcode,(CASE WHEN a.referrer_dr ='Keinginan Sendiri' THEN 'Keinginan Sendiri'
                                     WHEN a.referrer_dr = 'Dalam R.S.' THEN get_doctor_name(a.referrer_internal_dr) --(SELECT name_real FROM person where pid = a.referrer_internal_dr)
                                     WHEN a.referrer_dr = 'Dari Luar' THEN a.referrer_name
				     WHEN a.ifirm_id IN ($ifirm_bpjs) THEN vb.nmprovider
                                     ELSE a.referrer_dr END) as detail_rujuk,
                                     (CASE WHEN b.title = 'By.' THEN (SELECT mompid FROM mom_child WHERE childpid = b.pid AND child_regpid = a.regpid) END) as detail_mom_child
                                     , a.doctor_id as dpjp_id, a.reg_procedure as prosedur_masuk, COALESCE('OP#'||l.no_reg||'<br>'||m.name_formal||'<br>'||n.name_real,'-') as prosedur_reg
              FROM regpatient a
                  INNER JOIN person b ON b.pid=a.pid 
                  INNER JOIN department c ON c.did=a.current_dept_nr
                  LEFT JOIN vhotel_allbed d ON d.hbid=a.current_bed_nr
                  LEFT JOIN person e ON e.pid=a.doctor_id
                  LEFT JOIN insurance_firm f ON f.ifirm_id=a.ifirm_id
                  LEFT JOIN insurance_firm g ON g.ifirm_id=a.firm_member
                  INNER JOIN person h ON h.pid=a.create_id 
                  LEFT JOIN hotel_class i ON i.hcid=a.req_hcid
        				  LEFT JOIN promo_list j ON a.plid = j.plid
        				  LEFT JOIN promo_member k ON a.pmid = k.pmid
                  LEFT JOIN regpatient l ON a.referral_registration = l.regpid
                  LEFT JOIN department m ON l.current_dept_nr = m.did 
                  LEFT JOIN person n ON l.doctor_id = n.pid
		 -- S : Coorporate Insurance
		LEFT JOIN insurance_corporate_rel icr ON (icr.ifirm_id = b.ifirm_id AND icr.corporate_ifirm_id = a.coorperate_id)
		LEFT JOIN mst_coorporate_insurance corp_m ON (a.coorperate_id = corp_m.mcid AND (icr.corporate_source = 'mst_coorporate' OR icr.corporate_source IS NULL))
		LEFT JOIN insurance_firm corp_f ON (a.coorperate_id = corp_f.ifirm_id AND icr.corporate_source = 'insurance_firm')
		-- E: Coorporate Insurance
		LEFT JOIN verifikasi_bpjs vb ON (a.regpid=vb.regpid) 
              WHERE a.regpid=?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($regpid));

      $sqicd10 = "SELECT b.nama, b.kode, a.is_utama
                  FROM patient_icd a, icd10 b
                  WHERE b.icdid = a.icdid AND a.regpid = ?
                  ORDER BY is_utama DESC";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rsicd10 = $base->db->Execute($sqicd10,array($regpid));

      $mulai_icd = $br_icd = $diag10 = '';
      while (!$rsicd10->EOF) {
        if ($mulai_icd) $br_icd = "<br />";

        $is_utama = $rsicd10->fields['is_utama'] == 't' ? '(Utama)' : '(Tambahan)';
        $diag10 .= $br_icd.'- '.$rsicd10->fields['kode'].' '.$rsicd10->fields['nama'].' '.$is_utama;
        $mulai_icd = true;

        $rsicd10->MoveNext();
      }
      $rs->fields['icd'] = $diag10;

      $sqlmou = "SELECT COUNT(a.iffid)
                FROM insurance_firm_files a, insurance_firm b, regpatient c
                WHERE b.ifirm_id = a.ifirm_id AND c.ifirm_id = b.ifirm_id AND b.is_mou = 't' AND c.regpid = $regpid";
      $mou = $base->db->GetOne($sqlmou);

      $file_mou = "";
      if ($mou > 0) $file_mou = $base->getLang('View File');

      $rs->fields['file_mou'] = $file_mou;

      // multiple penjamin
      $penjamin_tambahan = '';
      if ($rs->fields['ifirm_id'] > 0)
      {
        $sql_pt = "SELECT c.ifirm_id, c.ifirm_name
                  FROM regpatient_insurance a, insurance_firm c
                  WHERE a.regpid = ? AND a.ifirm_id = c.ifirm_id AND a.ifirm_id <> ".$rs->fields['ifirm_id'];
        $rs_pt = $base->db->Execute($sql_pt, array($regpid));

        $mulai_ft = $br_ft = '';
        while (!$rs_pt->EOF)
        {
          if ($mulai_ft) $br_ft = '<br />';

          $penjamin_tambahan .= $br_ft."- ".$rs_pt->fields['ifirm_name'];
          $mulai_ft = true;

          $rs_pt->MoveNext();
        }
      }

      $rs->fields['ifirm_tambahan'] = $penjamin_tambahan;

      header("Content-type:application/json");
      die(json_encode($rs->fields));
    }

    function sub_apiGetRegMenu($base)
    {
      validate_token();

      $pid = $this->get_var('pid', '', 'int');
      $regpid = $this->get_var('regpid', '', 'int');
      //$base->db->debug = 1;
      //      $sql = "SELECT is_inpatient, bill_status, is_discharged FROM regpatient WHERE regpid = ? LIMIT 1";
      $sql = "SELECT b.is_inpatient, b.bill_status, b.is_discharged,b.reg_status,(SELECT a.name_real from person a where a.pid=b.validator_id) as user_konfirm, TO_CHAR(b.konfirmasi_perawat, 'DD-MM-YYYY HH24:MI') AS tgl_konfirm,(SELECT a.name_real from person a where a.pid=b.perawat_konfirmasi_by) as user_konfirmasi FROM regpatient b WHERE b.regpid = ? LIMIT 1";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($regpid));

      if($rs->fields['is_inpatient'] == 't') 
      {            
        switch ($rs->fields['bill_status']) {
          case 0:              
              $bill_status_text = 'Belum siap pulang';
              break;
          case 1:
              $bill_status_text = 'Pasien siap pulang';              
              break;
          case 2:
      //              $bill_status_text = 'Telah dikonfirmasi';
     		$bill_status_text = '<br>Telah dikonfirmasi Oleh '.$rs->fields['user_konfirm'].'';
              break;
          case 3:
		//              $bill_status_text = 'Telah dikonfirmasi';
		$bill_status_text = '<br>Telah dikonfirmasi Oleh '.$rs->fields['user_konfirm'].'';
              break;
	}

	if($rs->fields['user_konfirmasi']!=''){
			    if($rs->fields['reg_status']=='sembuh'){
				                    $alasan_keluar = 'Sembuh';
						                }
			                elseif($rs->fields['reg_status']=='belum_sembuh'){
						                $alasan_keluar = 'Belum Sembuh';
								            }
			                elseif($rs->fields['reg_status']=='rujuk'){
						                $alasan_keluar = 'Dirujuk';
								            }
			                elseif($rs->fields['reg_status']=='dead'){
						                $alasan_keluar = 'Meninggal';
								            }
			                elseif($rs->fields['reg_status']=='pulang_paksa'){
						                $alasan_keluar = 'Pulang Paksa';
								            }
			                elseif($rs->fields['reg_status']=='permintaan_sendiri'){
						                $alasan_keluar = 'Permintaan Sendiri';
								            }elseif($rs->fields['reg_status']=='tidak_tahu'){
										                    $alasan_keluar = 'Tidak Tahu';
												                }
			                else{
						                $alasan_keluar = '';
								            }
		            $status_keluar = ' - '.$alasan_keluar.'<br> [ '.$rs->fields['user_konfirmasi'].' - '.$rs->fields['tgl_konfirm'].' ]';
			            }

        $res['rec'][] = array(
                        'title_menu' => 'Status tagihan: '.$bill_status_text,
                        'link'    => 'index.php?mod=patient_bill_status&bill_stat='.$rs->fields['bill_status'].'&cmd=update&regpid='.$regpid.'&'.MYSID,
                      );
      }

      if($rs->fields['is_discharged'] != 't') {
				$res['rec'][] = array(
					'title_menu' 	=> 'Rencana Kontrol',
					'link' 				=> '',
				);
        $res['rec'][] = array(
                        'title_menu' => 'Batal Registrasi',
                        'link'    => 'index.php?mod=patient_cancel&cmd=cancel_registration&regpid='.$regpid.'&pid='.$pid.'&'.MYSID,
                      );

        $res['rec'][] = array(
                        'title_menu' => 'Pasien Keluar'.$status_keluar,
                        'link'    => 'index.php?mod=patient_discharge&act_ref=patient&regpid='.$regpid.'&pid='.$pid.'&'.MYSID,
                      );
      }



      die(json_encode($res));

    }

  }

  auto_exec(__FILE__);
