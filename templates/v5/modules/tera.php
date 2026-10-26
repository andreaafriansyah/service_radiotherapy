<?php 
  $path = $_SERVER['SCRIPT_FILENAME'];
  if ( strpos($path, 'templates') ) {
    $fullpath = explode('templates', $path)[0];
  } else if (strpos($path, 'index.php')) {
    $fullpath = explode('index.php', $path)[0];
  }
	require_once($fullpath."config/config.inc.php");
  # require_once(dirname(__FILE__)."/../../../config/config.inc.php");
  LoadClass("base");

	class tera extends modules
	{		

		function __construct(&$base)
		{
			$this->Modules();
		}

		function tera(&$base)
		{
			global $kcfg;
      if (!isset($base->db))
      {
        $base = new Base;
        $base->init($kcfg,'v5');
      }
			$this->modules($base);
      //luki. suka ketimpah, jadi dihardcode ..
      if ($_SESSION['template'] == '')
        $_SESSION['template'] = 'v5';

      //berlaku untuk semua pages !!
       if($this->get_var('ext') != 't'){
        check_login($base);
      }

		}

    function sub_apiGetToken(&$base)
    {
      check_login($base);
      $param = $this->get_var('param');
      if (!is_array($param)) $param = array();
      $expired = intval($this->get_var('expired'));
      if ($expired <= 0) $expired = 400;
      echo json_encode(array("token"=>create_token($param, $expired)));
      exit;
    }

    function sub_cToken(&$base)
    {
      check_login($base);
      $xToken = _decrypt($_REQUEST['XJWT']);
      if ( is_array($xToken) && isset($xToken['timestamp']) && isset($xToken['expire']) && ($xToken['timestamp'] + $xToken['expire'] < time()) )
        die(json_encode(array('status'=>'Valid Request','JWT'=>create_token())));
      else
        die(json_encode(array('status'=>'Invalid Request')));
    }

	}

	function auto_exec($param)
	{
    $urldir = basename(dirname($_SERVER['PHP_SELF']));
    $filedir = basename(dirname($param));
		if ($urldir == $filedir)
		{
      $classname = $urldir;
			//$g = explode('.', $param);
			//$x = new $g[0]($base);
  		$x = new $classname($base);
  		$x->run($base);
		}
	}

	function _encrypt($s)
	{
		$output = false;
    $encrypt_method = "AES-256-CBC";
    $secret_key = 't3r@K0rp'; # ini bisa diubah2
    $secret_iv = 's4lt'; # ini bisa diubah2
    $key = hash('sha256', $secret_key);
    $iv = substr(hash('sha256', $secret_iv), 0, 16);
    $output = openssl_encrypt($s, $encrypt_method, $key, 0, $iv);
    $output = base64_encode($output);
    return $output;
	}

	function _decrypt($s)
	{
    $output = false;
    $encrypt_method = "AES-256-CBC";
    $secret_key = 't3r@K0rp'; # ini bisa diubah2
    $secret_iv = 's4lt'; # ini bisa diubah2
    $key = hash('sha256', $secret_key);
    $iv = substr(hash('sha256', $secret_iv), 0, 16);
	  $output = unserialize(openssl_decrypt(base64_decode($s), $encrypt_method, $key, 0, $iv));
    return $output;
	}

	function validate_token()
	{
    $s = $_REQUEST['JWT'];
    $arr = _decrypt($s);
    if ($arr['timestamp'] + $arr['expire'] < time())
    {
      die(json_encode(array("status"=>'expired')));
    }
	}

  function authorize_token ($mods = array())/*{{{*/
  {
    $s = $_REQUEST['JWT'];
	  $arr = _decrypt($s);
    if ($arr['timestamp'] + $arr['expire'] < time())
    {
      die(json_encode(array("status"=>'expired')));
    }

    if (!in_array($arr['module'],$mods))
    {
      //die('Token not authorized');
      die(json_encode(array("status"=>'not_authorized')));
    }
  }/*}}}*/

  function _getIsBill($base,$regpid) /*{{{*/
  {
    
    $sql = "SELECT current_dept_nr,is_inpatient,is_discharged,bill_status FROM regpatient WHERE regpid = ".$regpid;
    $rs  = $base->dbquery($sql);
    
    // POLI rehab medik    
    if($rs->fields['current_dept_nr']==23 && $rs->fields['is_discharged']=='f')
    {
      return 'f';
    }
    
    // RAWAT inap & poli/ugd
    # if($rs->fields['is_inpatient']=='t' && $rs->fields['is_discharged']=='t')
    if($rs->fields['is_discharged']=='t')
    {
      return 't';
    }
    elseif($rs->fields['is_inpatient']=='t' && $rs->fields['bill_status']==2)
    {
      return 't';
    }
    #elseif($rs->fields['is_inpatient']=='f' && is_bill_created($base,$regpid))
		/*
    elseif($rs->fields['is_inpatient']=='t' && is_bill_created($base,$regpid))
    {
      return 't';
    }
		*/
    else
    {
      return 'f';
    }
    

    /*
     $sql = "SELECT is_discharged FROM regpatient WHERE regpid = ".$regpid;
     $is_bill  = $base->dbGetone($sql);

     return $is_bill;
    */
  } /*}}}*/

  function is_bill_created($base, $regpid) /*{{{*/
  {
    $sql = "SELECT COUNT(bpid) FROM bill_patient WHERE regpid='".$regpid."'";
    $jum = $base->dbGetOne($sql);
    if($jum > 0)
      return true;
    else
      return false;   
  } /*}}}*/

	function create_token($param=array(),$expired=400)
	{
		if ( !is_array($param) ) $param = array();
    $param['timestamp'] = time();
    $param['expire'] = $expired;
    $s = serialize($param);
    $token = _encrypt($s);
    return $token;
	}

  function check_login(&$base, $regpid='', $is_input='false')
  {
    $app = new User($base,'_dummy');
    $app->Q['auth_input'] = $is_input;
    if ($regpid != '') $app->Q['regpid'] = $regpid;
    $me = $app->sub_auth($base);
    return $me;
  }

  function _cekSatu()
  {
    if ( $this->S['userdata']->pid == 1 )
      return true;
    else
      return false;
  }

  function _getnav (&$base, $pid, $regnum, $jwt, $regpid = false) /*{{{*/
  {
    $tpl = $base->_get_tpl('modules/patient/patient_profile/patient_profile_nav.html');

    if($regpid)
    {
      $rs_pat = $base->dbquery("SELECT *,format_rm(pid) AS norm FROM regpatient WHERE regpid = ".intval($regpid));
      $is_inp = $rs_pat->fields['is_inpatient'];
      $none_regpid = $is_inp == 't' ? '' : 'none';
      $none_regpid_inp_igd = 'none';
      if($rs_pat->fields['is_inpatient'] == 't' || in_array($rs_pat->fields['current_dept_nr'], array(18,27,81,153))) $none_regpid_inp_igd = '';
      $pid = $rs_pat->fields['pid'];
      $regnum = $rs_pat->fields['no_reg'];
      $norm = $rs->fields['norm'];

			$user_id = $_SESSION['userdata']->pid;
			if($_SESSION['userdata']->pid == 1 && strpos($_SERVER['REQUEST_URI'], 'pelatihan') !== false) {
				if (!empty($regpid)) {
					$cek_akses = $base->dbGetOne("SELECT TRUE FROM konsul_dokter WHERE regpid = $regpid AND doctor_id = $user_id LIMIT 1");
					if (($cek_akses != 't' && $user_id != $rs_pat->fields['doctor_id']) && $_SESSION['userdata']->is_admin != 't') {
					echo '<script>
						alert(\'Anda tidak dapat mengakses registrasi ini!\');
						history.go(-1);
					</script>';
					}
				}
			}
    }
    else
    {
      $none_regpid = 'none';
      $none_regpid_inp_igd = 'none';
      $pid = $pid;
      $regnum = $regnum;
      $norm = $pid;
    }
	
	$ppid = $base->dbgetone("SELECT ppid FROM paket_pasien WHERE regpid = ".intval($regpid)." LIMIT 1");

    //CEK PAKET CLINIC PATHWAY ATAU TIDAK
    $cek_cp = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 904");

		// PERMISSION MODUL PASIEN
		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$rs_permission = $base->dbQuery("SELECT asmid, modname, varname, varvalue FROM appsubmodule WHERE amid = 33 ORDER BY asmid");
		$permission = $rs_permission->GetArray();
		$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

		$asmid_billing = $base->dbGetOne("SELECT asmid FROM appsubmodule WHERE modname = '/modules/patient/patient_billing' AND varname = 'hide_harga' AND varvalue = 'f'");
		$asmid_pelayanan = $base->dbGetOne("SELECT asmid FROM appsubmodule WHERE modname = '/modules/patient/patient_billing' AND varname = 'hide_harga' AND varvalue = 't'");

		$access_billing = $access_pelayanan = $_SESSION['userdata']->is_admin == 't';
		foreach ((array) $_SESSION['userdata']->group_permission AS $k => $v) {
			if ($access_billing && $access_pelayanan) break;
			foreach ((array) $v AS $kk => $vv) {
				if ($access_billing && $access_pelayanan) break;
				if ($asmid_billing == $vv) {
					$access_billing = true;
				}
				if ($asmid_pelayanan == $vv) {
					$access_pelayanan = true;
				}
			}
		}
		foreach ((array) $_SESSION['userdata']->permission AS $kk => $vv) {
			if ($access_billing && $access_pelayanan) break;
			if ($asmid_billing == $vv) {
				$access_billing = true;
			}
			if ($asmid_pelayanan == $vv) {
				$access_pelayanan = true;
			}
		}
    $tpl->assign(array(
      'RELPATH'         => $base->kcfg['relpath'] . 'templates/' . $_session['template'],
      'url'             => $kcfg['url'] . 'index5.php#templates/v5/modules',
      'PID'             => $pid,
      'REGNUM'          => $regnum,
      'JWT'             => $jwt,
      'REGPID'          => $regpid,
      'none_regpid'     => $regpid > 0 ? '' : 'none',
      'none_regpid_inp' => $none_regpid,
      'none_regpid_inp_igd' => $none_regpid_inp_igd,
	    'none_paket'		  => $ppid > 0 ? '' : 'none',
      'MRNUMBER'        => $norm,
      'hide_cp'         => $cek_cp == 't' ? '' : 'none',
      'HIDE_BILLING'    => $access_billing ? '' : 'hidden',
      'HIDE_PELAYANAN'  => $access_pelayanan ? '' : 'hidden',
    ));

    return $tpl->parsedpage();
  } /*}}}*/

  function _getProfilePasientHeader (&$base, $pid, $regnum, $jwt, $regpid=false) /*{{{*/
  {    
    // $base->db->debug = 1;
    $tpl = $base->_get_tpl('modules/patient/patient_profile/patient_profile_header.html');  
    loadClass('dateparse');
    $dp = new dateparse;
    $md = new Modules($base);

     $paket = "";

    if($regpid > 0)
      $where = "a.regpid";
    else 
      $where = "b.pid";
    $sql = "SELECT (CASE WHEN a.pid=0 THEN a.nama_bebas ELSE b.name_real END) as name_real,
                  (CASE WHEN a.pid=0 THEN a.sex_bebas ELSE b.sex END) as sex,
                  (CASE WHEN a.pid=0 THEN (CASE WHEN a.sex_bebas='f' THEN 'Female' ELSE 'Male' END) ELSE (CASE WHEN b.sex='f' THEN 'Female' ELSE 'Male' END) END) as gender, AGE(DATE(a.reg_date), DATE(b.date_birth)) as age, 
                  --(CASE WHEN a.is_inpatient='f' THEN 'OP' ELSE 'IP' END) as code_inpatient, 
                  a.kode_reg as code_inpatient, 
                  a.no_reg, a.reg_date, c.name_formal
                  , (CASE WHEN a.req_hcid IS NOT NULL THEN
                      (COALESCE(d.class_name,'') || ' - ' || COALESCE(d.room_prefix,'')) || '<br>(Titipan dari : ' || hc.class_name || ')'
                    ELSE
                      (COALESCE(d.class_name,'') || ' - ' || COALESCE(d.room_prefix,''))
                    END) as class_name,
                  e.name_real as doctor, 
                  f.weight, f.height, f.bmi, b.blood_group, b.photo, format_rm(b.pid) AS norm,
                  b.pid, a.regpid, (CASE WHEN a.pid=0 THEN a.lahir_bebas ELSE b.date_birth END) as date_of_birth,
                  a.referrer_dr, a.referrer_internal_dr, a.referrer_name, a.referrer_individu_perujuk, a.referrer_address,
                  a.kode_provider, a.nama_provider, a.alamat_provider,a.ifirm_id,b.vip_position, b.is_blacklist, bs.bsname, bs.bscolor, f.map -- [TID: 57187]
		              , a.is_prioritas, b.ihs_pasien, vb.prolanis_prb
                  , a.eocid, a.eocno, mteoc.display AS eoc_display
            FROM person b
                LEFT JOIN regpatient a ON b.pid=a.pid
                LEFT JOIN department c ON c.did=a.current_dept_nr
                LEFT JOIN vhotel_allbed d ON d.hbid=a.current_bed_nr
                LEFT JOIN hotel_class hc ON hc.hcid = a.req_hcid
                LEFT JOIN person e ON e.pid=a.doctor_id
                -- LEFT JOIN general f ON f.regpid=a.regpid
                LEFT JOIN (SELECT aa.* FROM patient_vital_signs aa WHERE aa.pid = ? ORDER BY aa.entry_time DESC LIMIT 1) f ON b.pid = f.pid
                LEFT JOIN blacklist_status bs ON bs.bsid = b.bsid
                LEFT JOIN verifikasi_bpjs vb ON vb.regpid = a.regpid
                LEFT JOIN episodeofcare eoc ON eoc.eocid = a.eocid
                LEFT JOIN mst_type_episodeofcare mteoc ON mteoc.mteocid = eoc.jenis
            WHERE {$where}=?";
    $base->dbsetMode(ADODB_FETCH_ASSOC);
    if($regpid > 0)
      $rs = $base->db->Execute($sql,array($pid, $regpid));
    else 
      $rs = $base->db->Execute($sql,array($pid, $pid));


    // FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] START
    $vpenjamin_flags = '';
    if($rs->fields['ifirm_id']!='')
    {
      $rs_ifirm = $base->dbQuery("SELECT ifirm_name, is_gl, is_ba, is_pks FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']);
      $tipe_pasien = " Pasien Asuransi ".$rs_ifirm->fields['ifirm_name'];

      $penjamin_flag_colors = array('GL' => '#e74c3c', 'BA' => '#e67e22', 'PKS' => '#8e44ad');
      $penjamin_flags = array();
      if($rs_ifirm->fields['is_gl'] == 't') $penjamin_flags[] = 'GL';
      if($rs_ifirm->fields['is_ba'] == 't') $penjamin_flags[] = 'BA';
      if($rs_ifirm->fields['is_pks'] == 't') $penjamin_flags[] = 'PKS';

      if(!empty($penjamin_flags))
      {
        $vpenjamin_flags_chips = '';
        foreach($penjamin_flags as $pf)
        {
          $vpenjamin_flags_chips .= '<span style="background-color:'.$penjamin_flag_colors[$pf].'; color:#fff; font-weight:bold; font-size:10px; letter-spacing:.5px; padding:2px 8px; border-radius:10px; margin-right:4px; display:inline-block; box-shadow:0 1px 2px rgba(0,0,0,.25);">'.$pf.'</span>';
        }
        $vpenjamin_flags = '<p class="font-xs" style="margin: 3px 0 0;"><i class="fa fa-exclamation-triangle" style="color:#e67e22; margin-right:4px;"></i>' . $vpenjamin_flags_chips . '</p>';
      }
    }
    else
    {
      $tipe_pasien = " Pasien Umum ";
    }
    // FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END



    ## s : show data plafon bpjs 

    $ifirm_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

    if($rs->fields['ifirm_id'] == $ifirm_bpjs) {
            $display_prb = '';
    } else {
            $display_prb = 'none';
    }

    $display_bpjs = 'none';

    if($rs->fields['ifirm_id'] == $ifirm_bpjs)
    {

        $addsql = "";

        if($regpid > 0)
        {
              $sqla = "SELECT a.no_reg,a.pid,a.regpid,a.is_inpatient,b.old_rm,d.nama_kelas_jaminan,
                  b.name_real as nama_pasien,
                  c.name_real as nama_dokter,
                  d.no_kartu,
                  d.sep,
                  date (b.date_birth) as tanggal_lahir,
                  date (a.reg_date) as tanggal_masuk,
                  date (a.discharge_date) as tanggal_keluar,
                  to_char (a.reg_date,'dd Mon YYYY') as tanggal_masuk_view,
                  to_char (a.discharge_date,'dd Mon YYYY') as tanggal_keluar_view,
                  (CASE WHEN b.sex='m' THEN 1 ELSE 2 END) as gender,e.finalisasi,
                  (CASE WHEN l.dijamin_sejumlah_uang > 0 
                   THEN l.dijamin_sejumlah_uang ELSE k.dijamin END) as dijamin,
                  e.tarif_alternatif_kelas1,e.tarif_alternatif_kelas2,e.tarif_alternatif_kelasvip,
                  e.naik_kelas,e.value_naik_kelas,e.kelas_kirim,
                  tarif_cbg,tarif_sp,tarif_prothesis,tarif_sinv,tarif_sdrug,tarif_subacute,tarif_cronic,k.allbill                                     
              FROM regpatient a
                  INNER JOIN person b ON (a.pid = b.pid)
                  INNER JOIN person c ON (a.doctor_id = c.pid)
                  INNER JOIN verifikasi_bpjs d ON (a.regpid = d.regpid)
                  LEFT JOIN history_cbg e ON (a.regpid=e.regpid)
                  LEFT JOIN (
                      SELECT SUM(amount+potongan) AS allbill,SUM(potongan) as dijamin,regpid
                      FROM bill_patient_row 
                      GROUP BY regpid
                  ) k ON (a.regpid=k.regpid)
                  LEFT JOIN (
                      SELECT SUM(bb.amount) AS dijamin_sejumlah_uang,aa.regpid, bb.ifirm_id
                      FROM bill_patient aa
                          LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
                      WHERE bb.pay_type=3 AND ifirm_id=7086
                      GROUP BY regpid, bb.ifirm_id
                  ) l ON (a.regpid=l.regpid)
                  LEFT JOIN (
                      SELECT SUM(bb.amount) AS wajib_bayar,aa.regpid
                      FROM bill_patient aa
                          LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
                      WHERE bb.pay_type=1
                      GROUP BY regpid
                  ) m ON (a.regpid=m.regpid)
              WHERE (CASE WHEN l.dijamin_sejumlah_uang > 0 
                     THEN l.dijamin_sejumlah_uang ELSE k.dijamin END) > 0                              
                    AND a.regpid = ".$regpid."
              ";
          
              $rsa = $base->dbQuery($sqla);

              $ket_plafon_bpjs = $base->dbGetone("SELECT tarif_cbg FROM history_cbg WHERE regpid = ".$regpid);
              $ket_total_tag   = $rsa->fields['allbill'];


              if($ket_total_tag > $ket_plafon_bpjs)
              {
                 $display_bpjs = '';
              }
        }
        else
        {
          $ket_plafon_bpjs = 0;
          $ket_total_tag = 0;
        }
    }

    ## e : show plafon bpjs


    if($regpid > 0)
      {
          $sql_paket = "SELECT * FROM paket_pasien WHERE regpid = '".$regpid."'";
          $rp        = $base->dbquery($sql_paket);

           if(!$rp->EOF)
               {
                      while(!$rp->EOF)
                             {
                                       $paket .= "- ".$rp->fields['text_for_bill'].'<br>';
                                               $rp->moveNext();
                                                    }
                        }

      }

    $sqla = "SELECT * FROM patient_alergi WHERE pid = ? ORDER BY entry_time";
    $rsa = $base->db->Execute($sqla, array($pid));

    $patient_alergi = "";
    if($rsa->EOF){
      $btn_alergi = 'btn-warning';
    }else{
      while (!$rsa->EOF)
      {
        if (strpos($rsa->fields['data'], 'Tidak Ada Alergi') !== false){
          $btn_alergi = 'btn-success';
        }else{
          $btn_alergi = 'btn-danger';
        }

        if ($mulai) $koma = ', ';

        $patient_alergi .= $koma.$rsa->fields['data'];
        $mulai = true;
  
        $rsa->MoveNext();
      }
    }

    $ipnodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");

    // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
    $jml_sbar_belum_verif = $regpid > 0 ? $base->dbGetOne("SELECT COUNT(*) FROM sbar WHERE regpid = $regpid AND tbak_konfirmasi IS NOT TRUE
                                                              AND NOT EXISTS (SELECT 1 FROM sbar_log l WHERE l.sbarid = sbar.sbarid AND l.tipe = 'revisi')") : 0;
    // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END

    $tpl->assign(array(
      'ipnodejs' => $ipnodejs,
      'IFIRM_PLAFON' => $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'"),
    'CURRENT_IFIRM' => ($regpid != '') ? $base->dbGetone("SELECT ifirm_id FROM regpatient WHERE regpid = '$regpid'") : '',
    'COLOR' => _ifirmColor($base, $rs->fields['ifirm_id']),

      'norm' => $rs->fields['norm'],
        'VPAKET'=>$paket,
      'name_real' => $rs->fields['name_real'],
      'gender' => $rs->fields['gender'],
      'age' => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs->fields['age'])))),
      'no_reg' => $rs->fields['code_inpatient'].'#'.$rs->fields['no_reg'],      
      'reg_date' => date('d F, Y', strtotime($rs->fields['reg_date'])),
      'name_formal' => $rs->fields['name_formal'] . ($rs->fields['code_inpatient']=='IP' ? ', ' . $rs->fields['class_name'] : ''),
      'doctor' => $rs->fields['doctor'],
      'weight' => $rs->fields['weight'] ? $rs->fields['weight'] : '-',
      'height' => $rs->fields['height'] ? $rs->fields['height'] : '-',
      'bmi' => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
      'blood_group' => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
      'photo' => _show_person_photo($pid, $regpid, $rs->fields['sex'], $rs->fields['photo']),
      'date_birth' => $dp->dbtstamp2string($rs->fields['date_of_birth']),
      'referrer_dr' => $rs->fields['referrer_dr'],
      'none_referrer_internal_dr' => $rs->fields['referrer_dr'] == 'Dalam R.S.' ? '' : 'none',
      'referrer_internal_dr' => $rs->fields['referrer_internal_dr']<0?$md->_get_doctor_name($base,$rs->fields['referrer_internal_dr']):'',
      'referrer_name' => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
      'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
      'referrer_address' => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
      'tipe_pasien'=> $tipe_pasien,
      'VPENJAMIN_FLAGS' => $vpenjamin_flags,
      'VNOMINAL_PLAFON'=> number_format($ket_plafon_bpjs,'0',',','.'),
      'VNOMINAL_TAGIHAN'=> number_format($ket_total_tag,'0',',','.'),
      // start hendri 13-05-2018
      'vip_position'=> $rs->fields['vip_position'],
      'VNONE_BPJS'=> $display_bpjs,
      // end hendri 13-05-2018
      'BTN_ALERGI' => $btn_alergi,
      'VALERGI' => $patient_alergi,
      'bc_blacklist_status' => $rs->fields['is_blacklist'] == 't' ? '(BLACKLIST)' : '', // blacklist_status
      'VBLACKLIST_STATUS' => $rs->fields['bsname'],
      'blacklist_color' => $rs->fields['bscolor'],
      'map'   => $rs->fields['map'], //[TID: 57187]
      'VIS_PRIORITAS' => $rs->fields['is_prioritas'] == 't' ? 'PRIORITAS' : 'REGULER',
      'prioritas_color' => $rs->fields['is_prioritas'] == 't' ? 'orange' : 'black',
      'VIHS_PASIEN'	=> $rs->fields['ihs_pasien'] == '' ? 'BELUM TERISI' : $rs->fields['ihs_pasien'],
      'VTEXT_IHS'	=> $rs->fields['ihs_pasien'] == '' ? 'text-danger' : 'text-success',
      'KET_PRB'       => ($rs->fields['prolanis_prb'] != '' && strtoupper($rs->fields['prolanis_prb']) != 'NULL' ) ? "PASIEN POTENSI PRB" : "",
      'VDISP_PRB'=> $display_prb,
      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
      'VSBAR_NOTICE' => 'Ada SBAR yang perlu dilakukan verifikasi pada registrasi ini.',
      'VDISP_SBAR_NOTICE' => $jml_sbar_belum_verif > 0 ? '' : 'none',
      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END
      'VEOC_LABEL' => $rs->fields['eocid'] ? $rs->fields['eoc_display'] . ' &mdash; Kunjungan ke-' . $rs->fields['eocno'] : '',
      'VNONE_EOC'  => $rs->fields['eocid'] ? '' : 'none',
    ));

    $tpl->assign(array(
      'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_session['template'],
      'url'     => $kcfg['url'] . 'index5.php#templates/v5/modules',
      'PID'     => $rs->fields['pid'], // assign sesuai dari hasil query, biar tidak sembarang user ngasih post data
      'REGNUM'  => $rs->fields['regnum'], // assign sesuai dari hasil query, biar tidak sembarang user ngasih post data
      'JWT'     => $jwt,
      'REGPID'  => $regpid,
      'MRNUMBER' => $rs->fields['norm'],
    ));
    return $tpl->parsedpage();
  }/*}}}*/

  function _show_person_photo($pid, $regpid, $sex, $photo)
  {
    if($photo=="jpg" || !$photo)
    {
      if($sex=='f')      
        $ret = "photo/female.jpg";      
      else      
        $ret = "photo/male.jpeg";      
    }
    else
      $ret = "photo/".$photo;
      //$ret = "photo/".$pid.".".$photo;    

    return $ret;
  }

  function _cekRMAktif($base, $pid)
  {
    //$base->db->debug = 1;
    $sqc = "SELECT b.pid, format_rm(b.pid) as norm, b.name_real, b.sex FROM person a,person b WHERE a.merge_pid=b.pid AND a.pid=$pid";
    return $base->dbQuery($sqc);    
  }

  function _cekRM_backup($base, $pid)/*{{{*/
  {
    $sql = "SELECT b.pid, format_rm(b.pid) as norm, b.name_real, b.title, b.sex ,b.is_backup ,b.status_backup,a.backup_id, get_name(a.backup_id) as user, a.backup_time ,a.is_restore ,b.pbid
            FROM person_backup a,person b 
            WHERE a.pid=b.pid AND a.pid=".$pid;
    return $base->dbQuery($sql);
  }/*}}}*/

  function check_is_blocked($base, $upid)
  {
    /***** BUAT NGECEK APAKAH PASIEN MASIH PUNYA TAGIHAN *****/
    if($_SESSION['force_register'][$upid]!='t')
    {
      $sql = "SELECT  't' 
          FROM  bill_patient_row a, regpatient b 
          WHERE   a.bpid IS NOT NULL AND a.is_paid='f'
              AND b.pid=".$upid." AND b.pid<>0
              AND a.regpid = b.regpid
          LIMIT 1";//echo $sql;
      $ada_belum_bayar = $base->dbGetOne($sql);
      $blocked = ($ada_belum_bayar == 't')? true : false;
    }
    else
    {
      unset($_session['force_register'][$upid]);
      $blocked = false;
    }
    // ---------------- //
      $blocked = false;
    // ---------------- //
    
    $sql = "SELECT  't' 
            FROM    regpatient b
            WHERE   b.is_discharged='f' AND b.is_inpatient='t' AND b.pid<>0
                    AND b.pid='".$upid."'
            LIMIT 1";//echo $sql;
    $ada_belum_keluar = $base->dbGetOne($sql);
    $blocked = ($ada_belum_keluar == 't')? true : false;
    
    return $blocked;
    /***               ----------------                  *****/ 
  }

  function _saveDokumen ($base, $pid = '', $regpid = '', $alid = '', $data_askep = '', $adlid = '') /*{{{*/
  {
    $login_id = $_SESSION['userdata']->pid;

    $data['alid']       = $alid;
    $data['regpid']     = $regpid;
    $data['pid']        = $pid;
    $data['data_askep'] = $data_askep;

    $sql = "SELECT * FROM askep_data_list WHERE adlid = ".intval($adlid);
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
    {
      $data['create_id']  = $login_id;
      $data['modify_id']  = $login_id;

      $sqli = $base->db->GetInsertSQL($rs, $data);
    }
    else
    {
      $data['modify_id']    = $login_id;
      $data['modify_time']  = 'NOW()';

      $sqli = $base->db->GetUpdateSQL($rs, $data);
    }

    $ok = $base->dbQuery($sqli);

    return $ok;
  } /*}}}*/

  function _clearErrorMsg($msg)
  {
    $txt_to_replace = array(
      '<script language="javascript">',
      "<script language='javascript'>",
      'alert("',
      "alert('",
      "history.go(-1);",
      "</script>",
      "window.location.replace(",
      "window.opener.location.replace(",
      "die(",
      '|| ->',
      '<h2>',
      '</h2>',
      '<font color=red>',
      '</font>',
      '<h1>',
      '</h1>',
      "'",
      '"',
      ");"
    );

    $replace_txt = array(
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      '',
      ''
    );

    $new_msg = str_replace($txt_to_replace, $replace_txt, $msg);
    return $new_msg;
  }

  function _ifirmColor($base, $ifirm_id = '') {
    $ifirm_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");
    $ifirm_inhealth = "1123";

    if($ifirm_id == 0 || $ifirm_id == "") {
      $code = '#001aa7';
    } else if($ifirm_id == $ifirm_bpjs) {
      $code = '#f79200';
    } else if($ifirm_id == $ifirm_inhealth) {
      $code = '#ff2c11';
    } else {
      $code = '#00961c';
    }
    return $code;
  }
