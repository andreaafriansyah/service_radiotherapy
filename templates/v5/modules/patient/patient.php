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

    function sub_apiGetTplPrint($base) {
      
	    $filename = $this->get_var('filename');

      $tpl      = $base->_get_tpl('/modules/patient/print/'.$filename.'.html');

      $tpl->defineDynamicBlock('row');

      if($filename == 'print_soap') {
        $start_date = $this->get_var('start_date');
        $end_date = $this->get_var('end_date');
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] START
        $petugas_medis = $this->get_var('petugas_medis', '', 'int');
        // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] END

        $data_pasien = $base->dbQuery("SELECT *, to_char(date_birth, 'DD Mon YYYY') AS date_birth, AGE(date_birth) AS umur FROM person WHERE pid = {$pid}");

        $tpl->assign(array( 
          'start_date' => $start_date,
          'end_date' => $end_date,
          'petugas_medis' => $petugas_medis, // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI]
          'regpid' => $regpid,
          'pid' => $pid,
          'VNAMA_PASIEN' => $data_pasien->fields['name_real'],
          'VNORM' => $this->get_medical_record_id($data_pasien->fields['pid']),
          'VSEX' => ($data_pasien->fields['sex'] == 'm') ? 'Laki-laki' : 'Perempuan',
          'VDATE_BIRTH' => $data_pasien->fields['date_birth'],
          'VUMUR' => $data_pasien->fields['umur'],
        ));
      }

      $tpl->echoParsedPage();
    }

  	function sub_apiGetTpl($base)
  	{
       		//if($this->S['userdata']->pid == 1)$base->db->debug = true;

      $filename = $this->get_var('filename');
      $from     = $this->get_var('from','soap');
      $diag     = $this->get_var('diag');
      $soap_nurse     = $this->get_var('soap_nurse');
  		$regpid   = @intval($this->get_var('regpid'));

      check_login($base, $regpid, 't');

      $sql_info = "SELECT pid, current_dept_nr, doctor_id, is_inpatient, referral_registration FROM regpatient WHERE regpid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs_info = $base->db->Execute($sql_info,array($regpid));      
      $pid      = $rs_info->fields['pid'];
      $is_inpatient = $rs_info->fields['is_inpatient'];
      $current_dept_nr = $rs_info->fields['current_dept_nr'];
      $dpjp = $rs_info->fields['doctor_id'];

      $mdl      = $this->get_var('mdl');
      $idx      = $this->get_var('idx');
      $tgl      = $this->get_var('tgl', date('d-m-Y'));
      $tpl      = $base->_get_tpl('/modules/patient/'.$filename.'.html');
      $idorder  = $this->get_var('idorder');
      $gcs      = $this->get_var('gcs');
      $is_gabung = $this->get_var('is_gabung');

      $is_query_doctor = true;
      $arr_data_doctor = $arr_data_doctor_lab = $arr_data_doctor_rad = $arr_data_doctor_rehab = $arr_data_doctor_rehab_id = $arr_data_doctor_anas = $arr_data_doctor_rdt = array();
      $use_data_configs = true;
      $use_data_nurse = true;

      $exclude_query_doctor = array(
        'patient_alergi_form',
        'patient_vital_sign_form',
        'patient_vital_sign_log',
        'patient_icd_form'
      );
      if (in_array($filename, $exclude_query_doctor)) $is_query_doctor = false;

      $exclude_query_configs = array(
        'patient_alergi_form',
        'patient_vital_sign_form',
        'patient_vital_sign_log',
        'patient_icd_form'
      );
      if (in_array($filename, $exclude_query_configs)) $use_data_configs = false;

      $rujukan_regpid = intval($rs_info->fields['referral_registration']);
      $tpl->defineDynamicBlock(array('dyn_tab_medical_support','dyn_div_medical_support','dyn_script_medical_support'));
      $tpl->assign('_ISINPATIENT', $rs_info->fields['is_inpatient']); //01092020

      if($this->S['userdata']->pid==1){
          $tpl->assign(array(
            'DISP_ADMIN'  => '',
          ));
      }
      else{
          $tpl->assign(array(
            'DISP_ADMIN'  => 'none',
          ));
      }

      // paket pasien
      if($filename=='patient_order_form')
      {
        $tpl->defineDynamicBlock(array('dyn_paket_procedure','dyn_paket_alat','dyn_paket_lab','dyn_paket_rad','dyn_paket_hemo', 'dyn_paket_rdt' ));
      }
      elseif($filename=='patient_order_ot_labor_form')
      {
        $tpl->defineDynamicBlock(array('dyn_paket_ok','dyn_paket_vk', 'dyn_paket_rdt'));        
      }

      $sql_paket = "SELECT b.paket_nama, a.ppid
                    FROM paket_pasien a
                          JOIN paket_rawat b ON a.prid = b.prid AND b.is_paket_radiotherapy != 't'
                    WHERE a.regpid = ".$regpid."
                    ORDER BY a.ppid";
      $rs_paket = $base->dbquery($sql_paket);

      if($rs_paket->EOF)
      {
        $tpl->assign(array(
          'DISPPAKET'           => 'display:none;',
          'dyn_paket_procedure' => '',
          'dyn_paket_alat'      => '',
          'dyn_paket_lab'       => '',
          'dyn_paket_rad'       => '',
          'dyn_paket_hemo'      => '',
          'dyn_paket_ok'        => '',
          'dyn_paket_vk'        => '',
        ));

          $sql = "SELECT 	a.paket_nama,a.prid
				          FROM paket_rawat a 
					  WHERE DATE('".$tgl."') BETWEEN period_from AND period_to
						AND a.is_paket_radiotherapy = 't'
				          ORDER BY a.prid";
		      $rs_pkt = $base->dbQuery($sql);
		      $dropd_pkt = $rs_pkt->GetMenu2('add_prid',$add_prid,true,false,0, 'class="texbox" id="add_prid"');
		
             $sql = "SELECT a.class_name,a.hcid
				  FROM hotel_class a
				  WHERE a.hcid = 0
				  ORDER BY a.urutan";
		      $rs_cls = $base->dbQuery($sql);
		      $dropd_cls = $rs_cls->GetMenu2('add_hcid',$def_hcid,false,false,0, 'class="texbox hidden" id=add_hcid');
		    
		      $tpl->assign(array(			      
			      'DROPD_PAKET'		=> $dropd_pkt,			
            'HIDE_ADA_PAKET'	=> 'display:none;',
             'DROPD_KELAS'		=> $dropd_cls,
          ));
      }

      while(!$rs_paket->EOF) {

        if($filename=='patient_order_form')
        {
          // tdk
          $tpl->assignDynamic('dyn_paket_procedure', array(
            'VNAMAPAKET' => $rs_paket->fields['paket_nama'],
            'PPID'       => $rs_paket->fields['ppid'],
            'BPHID'      => 3,
          ));
          $tpl->parseConcatDynamic('dyn_paket_procedure');

          // alat
          $tpl->assignDynamic('dyn_paket_alat', array(
            'VNAMAPAKET' => $rs_paket->fields['paket_nama'],
            'PPID'       => $rs_paket->fields['ppid'],
            'BPHID'      => 2,
          ));
          $tpl->parseConcatDynamic('dyn_paket_alat');

          // lab
          $tpl->assignDynamic('dyn_paket_lab', array(
            'VNAMAPAKET' => $rs_paket->fields['paket_nama'],
            'PPID'       => $rs_paket->fields['ppid'],
            'BPHID'      => 4,
          ));
          $tpl->parseConcatDynamic('dyn_paket_lab');

          // rad
          $tpl->assignDynamic('dyn_paket_rad', array(
            'VNAMAPAKET' => $rs_paket->fields['paket_nama'],
            'PPID'       => $rs_paket->fields['ppid'],
            'BPHID'      => 5,
          ));
          
          $tpl->parseConcatDynamic('dyn_paket_rad');

                     $tpl->assignDynamic('dyn_paket_rdt', array(
            'VNAMAPAKET' => $rs_paket->fields['paket_nama'],
            'PPID'       => $rs_paket->fields['ppid'],
            'BPHID'      => 53,
          ));
          $tpl->parseConcatDynamic('dyn_paket_rdt');



          // hemo
          $tpl->assignDynamic('dyn_paket_hemo', array(
            'VNAMAPAKET' => $rs_paket->fields['paket_nama'],
            'PPID'       => $rs_paket->fields['ppid'],
            'BPHID'      => 42,
          ));
          $tpl->parseConcatDynamic('dyn_paket_hemo');

                    $sql = "SELECT 	a.paket_nama,a.prid
				          FROM paket_rawat a 
					  WHERE DATE('".$tgl."') BETWEEN period_from AND period_to
						and a.is_paket_radiotherapy = 't'
				          ORDER BY a.prid";
		      $rs_pkt = $base->dbQuery($sql);
		      $dropd_pkt = $rs_pkt->GetMenu2('add_prid',$add_prid,true,false,0, 'class="texbox" id="add_prid"');
		
             $sql = "SELECT a.class_name,a.hcid
				  FROM hotel_class a
				  WHERE a.hcid = 0
				  ORDER BY a.urutan";
		      $rs_cls = $base->dbQuery($sql);
		      $dropd_cls = $rs_cls->GetMenu2('add_hcid',$def_hcid,false,false,0, 'class="texbox hidden" id=add_hcid');
		    
		      $tpl->assign(array(			      
			      'DROPD_PAKET'		=> $dropd_pkt,			
            'HIDE_ADA_PAKET'	=> 'display:none;',
             'DROPD_KELAS'		=> $dropd_cls,
          ));

        }
        elseif($filename=='patient_order_ot_labor_form')
        {
          // OK

          $tpl->assignDynamic('dyn_paket_ok', array(
            'VNAMAPAKET' => $rs_paket->fields['paket_nama'],
            'PPID'       => $rs_paket->fields['ppid'],
            'BPHID'      => 10,
          ));
          $tpl->parseConcatDynamic('dyn_paket_ok');   

          // VK
          $tpl->assignDynamic('dyn_paket_vk', array(
            'VNAMAPAKET' => $rs_paket->fields['paket_nama'],
            'PPID'       => $rs_paket->fields['ppid'],
            'BPHID'      => 14,
          ));
          $tpl->parseConcatDynamic('dyn_paket_vk');         

            $tpl->assignDynamic('dyn_paket_rdt', array(
            'VNAMAPAKET' => $rs_paket->fields['paket_nama'],
            'PPID'       => $rs_paket->fields['ppid'],
            'BPHID'      => 53,
          ));
          $tpl->parseConcatDynamic('dyn_paket_rdt');

          $sql = "SELECT 	a.paket_nama,a.prid
					  FROM paket_rawat a 
					  WHERE DATE('".$tgl."') BETWEEN period_from AND period_to
					  AND a.is_paket_radiotherapy = 't'
				          ORDER BY a.prid";
		      $rs_pkt = $base->dbQuery($sql);
		      $dropd_pkt = $rs_pkt->GetMenu2('add_prid',$add_prid,true,false,0, 'class="texbox" id="add_prid"');
		
          $sql = "SELECT a.class_name,a.hcid
				  FROM hotel_class a
				  WHERE a.hcid = 0
				  ORDER BY a.urutan";
		      $rs_cls = $base->dbQuery($sql);
		      $dropd_cls = $rs_cls->GetMenu2('add_hcid',$def_hcid,false,false,0, 'class="texbox" id=add_hcid');
			
		      $tpl->assign(array(			      
			      'DROPD_PAKET'		=> $dropd_pkt,			
            'HIDE_ADA_PAKET'	=> 'display:none;',
            'DROPD_KELAS'		=> $dropd_cls,
          ));
        }
        
        $rs_paket->moveNext();
      } 
      // END - paket pasien

      $script_load = "";

	/* JPR: KATEGORI COMBOBOX */
        $rgrid = $this->get_var('rgrid');
        $sqltype = "SELECT rad_group_name,rgrid FROM radiologi_group ORDER BY rad_group_name";
        $rstype  = $base->dbQuery($sqltype);
        $cb_type_rad =  $rstype->getMenu2('rgrid',$rgrid,true,false,0, ' class="textbox"');
        $tpl->assign('CB_KATRAD', $cb_type_rad);

        $rgrid = $this->get_var('rgrid');
        $sqltype = "SELECT rad_group_name,rtgrid FROM radio_therapy_group ORDER BY rad_group_name";
        $rstype  = $base->dbQuery($sqltype);
        $cb_type_rdt =  $rstype->getMenu2('rgrid',$rgrid,true,false,0, ' class="textbox"');
        $tpl->assign('CB_KATRDT', $cb_type_rdt);


      # myTask : penunjang lainnya
      # if($filename=='patient_order_form') {
      if($filename=='patient_order_ot_labor_form') {

        # cegah_salah
        // $cek_salah = $base->dbGetOne("SELECT 'ada' FROM regpatient WHERE regpid = $regpid AND pid = $pid");
        // if ( $from == 'soap' && $cek_salah !== 'ada' ) {
        if ( $from == 'soap' && $pid == '' )
        {
          header($_SERVER["SERVER_PROTOCOL"].' 888 Terdapat kesalahan pada cache browser, silakan klik tombol refresh dibawah untuk muat ulang halaman.');
          header('Content-Type: application/json; charset=UTF-8');
          die(json_encode(array('message' => 'Terdapat kesalahan pada cache browser, silakan klik tombol refresh dibawah untuk muat ulang halaman.', 'code' => 888)));
        }

        # myTask : penunjang lainnya, hilangkan LOWER(dept_code) jadi dept_code aja
        // $sql = " SELECT did,dept_code,name_formal,need_anastesi FROM department WHERE dept_type='1' AND is_dept_list='3' ORDER BY name_short";
        $sql = "SELECT a.did, a.dept_code, a.name_formal, a.need_anastesi, b.code
                FROM department a
                JOIN or_sub_jenis b ON b.code = a.dept_code
                WHERE a.dept_type = '1' AND a.is_dept_list = '3'
                ORDER BY a.name_short";
        $base->dbsetMode(ADODB_FETCH_ASSOC);
        $rs = $base->db->Execute($sql);

        $tab_disp_medical_support_block = ''; $tab_disp_medical_support_none = '';
        if($rs->EOF) $tpl->assign(array('dyn_tab_medical_support' => '', 'dyn_div_medical_support' => '', 'dyn_script_medical_support' => ''));
        while(!$rs->EOF) {
          $tab_disp_medical_support_block .= '$(\'#li'.$rs->fields['dept_code'].'\').css("display", "block");'; $tab_disp_medical_support_none .= '$(\'#li'.$rs->fields['dept_code'].'\').css("display", "none");';
          $tpl->assignDynamic('dyn_tab_medical_support', $rs->fields);
          $tpl->parseConcatDynamic('dyn_tab_medical_support');

          $tpl->assignDynamic('dyn_div_medical_support', array(
            'disp_only_laser_ok'  => $rs->fields['code'] == 'laserkap' ? '' : 'hidden',
            'supportdid' => $rs->fields['did'],
            'div_dept_code' => $rs->fields['dept_code'],
            'none_head_dranastesi' => $rs->fields['need_anastesi']=='t' ? '' : 'none',
						'required_eswl' => ($rs->fields['dept_code'] == 'ESWL')? 'required-label' : '',
          ));
          $tpl->parseConcatDynamic('dyn_div_medical_support');

          $tpl->assignDynamic('dyn_script_medical_support', array(
            'script_did' => $rs->fields['did'],
            'script_dept_code' => $rs->fields['dept_code'],
            'is_anastesi' => $rs->fields['need_anastesi'],
          ));
          $tpl->parseConcatDynamic('dyn_script_medical_support');
          $rs->moveNext();
        }
      }

      if($filename == 'modal_icd9'){
	$type = $this->get_var('type', null, 'txt');
        $tpl->assign(array(
          'MYIDX' => $this->get_var('idx'),
	  'MYINPUT_NAME' => $this->get_var('inputname'),
	  'JUDUL' => $type == 'icd10' ? 'Pilih ICD 10' : 'Pilih ICD 9',
	  'TYPE_ICD' => $type,
        ));
      }

      if($filename == 'prosedure_icd9_laporan_operasi'){
	$alid = $this->get_var('alid', null, 'int');
	$tpl->assign(array(
		'MYIDX' => $this->get_var('idx'),
		'MYALID' => $alid,
		'MYREGPID' => $regpid,
	));
      }

      if ($filename == 'patient_list_order_form')
      {
        $type = $this->get_var('type');

        $tpl->defineDynamicBlock('row_order');

				$src = $this->get_var('src', '', 'txt');
				if(method_exists($this, "_getData$src") && $src != '') {
					$func = "_getData$src";
					$rs = $this->$func($base, array($regpid, $rujukan_regpid), $this->Q);
				} else {
					$rs = $this->_getListOrder($base, $type, array($regpid, $rujukan_regpid));
				}

        $tipe = "";
        if($rs->EOF)
        {
          $tpl->assign('row_order','<tr><td>Tidak ada data</td></tr>');
        }
        else
        {
          while(!$rs->EOF)
          {
            if($tipe != $rs->fields['id'].$rs->fields['dept'])
            {
              switch ($rs->fields['id']) {
                case 1: $head = "Laboratorium";
                  # code...
                  break;
                case 2: $head = "Radiologi";
                  # code...
                  break;
                case 3: $head = "Diagnosa ICD";
                  # code...
                  break;
                case 4: $head = "Resep Pasien";
                  break;
                case 5: $head = "OK";
                  break;
                case 6: $head = "VK";
                  break;
                case 7: $head = $rs->fields['dept'] != '' ? $rs->fields['dept'] : "Procedure";
                  break;
                case 9: $head = "Resep Pasien";
                  break;
                case 10: $head = "OT/IBS/Kamar Bedah";
                  break;
                default:
									$head = $this->get_var('judul');
                  # code...
                  break;
              }
              $sub = "<tr><td colspan='2' style='background-color:#ccc'><i><b>".$head." - Type ".$rs->fields['id']."</b></i></tr>";
            }
            else
            {
              $sub = "";
            }


            /* $tipe_utama = "";
            if($rs->fields['id']==3)
            {
              if($rs->fields['utama']=='t')
              {
                $tipe_utama = " - Utama";
              }
              else
              {
                $tipe_utama = " - Sekunder";
              }
            }
            elseif($rs->fields['id']==4)
            {
              if($rs->fields['utama']=='t')
              {
                $tipe_utama = " - UDD";
              }
              else
              {
                $tipe_utama = " - Non UDD";
              }
            } */

            $tpl->assignDynamic('row_order',array(
              'VNAMA' => $rs->fields['nama'].' '.$tipe_utama,
              'VID'   => $rs->fields['id'],
              'VID_ORDER'=> $rs->fields['id_order'],
              'VIS_UTAMA'=> $rs->fields['utama'],
              'VSUB'  => $sub,
              'VIDX'  => $this->get_var('idx'),
            ));
            $tpl->parseConcatDynamic('row_order');
            $tipe = $rs->fields['id'].$rs->fields['dept'];
            $rs->moveNext();
          }
        }
      }

      if ($filename == 'patient_order_ot_labor_form')
      {
        $def_hcid = $this->get_patient_default_hcid($base, $regpid);
        $def_hcid_vk = $def_hcid;

        if ($mdl == 'AddLabor') {
          if ( $from == 'newsoap' )
          {
            $tbl = 'ob_order_temp';
            $id_field = 'obtid';
          }
          else
          {
            $tbl = 'ob_order_vk';
            $id_field = 'orvkid';
          }

          $sql = "SELECT * FROM $tbl WHERE $id_field = ?";
          $base->dbsetMode(ADODB_FETCH_ASSOC);
          $rsl = $base->db->Execute($sql, array($idorder));

          if (!$rsl->EOF)
          {
            $orvkid = $rsl->fields[$id_field];
            $tgl_vk = date('d-m-Y', strtotime($rsl->fields['tanggal_order']));
            $jam_vk = date('H:i', strtotime($rsl->fields['jam_order']));
            $def_hcid_vk = $rsl->fields['hcid'];
            $pjid = $rsl->fields['pjid'];
            $vk_ppid = $rsl->fields['ppid'];
          }
        }
        else
        {
          if ( $from == 'newsoap' )
          {
            $tbl1 = 'or_order_temp';
            $tbl2 = 'or_order_rencana_tdk_temp';

            $id_field = 'ootid';
          }
          else
          {
            $tbl1 = 'or_order';
            $tbl2 = 'or_order_rencana_tdk';

            $id_field = 'ooid';
          }

          $sql = "SELECT * FROM $tbl1 WHERE $id_field = ?";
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
            $program_ok = '';
            $tensi_suhu = '';
            $spo = 1;

            $sqicd10 = "SELECT b.nama, b.kode, a.is_utama
                        FROM patient_icd a, icd10 b
                        WHERE b.icdid = a.icdid AND a.regpid = ?
                        ORDER BY a.is_utama DESC, b.kode";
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

            // rencana ok
            $sql = "SELECT * FROM $tbl2 a, or_tindakan b WHERE a.otdkid = b.otdkid AND $id_field = ".$idorder;
            $rs_ort = $base->dbquery($sql);
            while(!$rs_ort->EOF)
            {
              $script_load .= "insertProcedure(".$rs_ort->fields['otdkid'].", '".$rs_ort->fields['tdkname']."', listProcedure, '".$rs_ort->fields['ppid']."' ); ";
              $rs_ort->MoveNext();
            }
          }
        }
      }

      $dataConfig = [];
      if ($use_data_configs)
      {
        $sConfigs = "SELECT confname, data 
                    FROM configs_rs c
		    WHERE confname IN ('pid_doc_lab', 'pid_doc_lab_pa', 'pid_doc_rad', 'pid_doc_hem', 'pid_doc_fis', 'diskon_pada_input_tindakan', 'id_procedures_ranap', 'id_procedures_igd', 'reg_praktek_dr_before', 'reg_praktek_dr_after' 
			, 'pid_doc_rdt')";
        $configSet = $base->db->Execute($sConfigs);

        while ( !$configSet->EOF )
        {
          $dataConfig[$configSet->fields['confname']] = $configSet->fields['data'];

          $configSet->MoveNext();
        }
      }

      if ($is_query_doctor)
      {
        $sql_doc = "SELECT a.name_real AS nama, a.pid, STRING_AGG(c.did::VARCHAR, ';') AS did,
                      STRING_AGG(d.dept_code, ';') AS dept_code
                    FROM person a, emp b, doctor_dept c, department d
                    WHERE a.pid = b.pid AND b.empid = c.empid AND d.did = c.did AND a.pid < 0
                      AND b.is_discharged = 'f' AND a.is_dead = 'f' AND a.is_doctor = 't'
                    GROUP BY nama, a.pid
                    ORDER BY nama";
        $rs_doc = $base->db->Execute($sql_doc);

        while (!$rs_doc->EOF)
        {
          $arr_doctor_did = explode(';', $rs_doc->fields['did']);
          $arr_doctor_dept_code = explode(';', $rs_doc->fields['dept_code']);

          $arr_data_doctor[$rs_doc->fields['pid']] = $rs_doc->fields['nama'];

          if (in_array(15, $arr_doctor_did))
            $arr_data_doctor_lab[$rs_doc->fields['pid']] = $rs_doc->fields['nama'];

          if (in_array(16, $arr_doctor_did))
            $arr_data_doctor_rad[$rs_doc->fields['pid']] = $rs_doc->fields['nama'];

            
          if (in_array(205, $arr_doctor_did) || in_array(201, $arr_doctor_did))
            $arr_data_doctor_rdt[$rs_doc->fields['pid']] = $rs_doc->fields['nama'];

          if (in_array('rehab', $arr_doctor_dept_code) || in_array(10, $arr_doctor_did) ){
            $arr_data_doctor_rehab[$rs_doc->fields['pid']] = $rs_doc->fields['nama'];
            $arr_data_doctor_rehab_id[$rs_doc->fields['pid']] = $rs_doc->fields['pid'];
          }

          if (in_array(66, $arr_doctor_did))
            $arr_data_doctor_anas[$rs_doc->fields['pid']] = $rs_doc->fields['nama'];

          $rs_doc->MoveNext();
        }
      }

      $exclude_query_nurse = array(
        'patient_alergi_form',
        'patient_vital_sign_form',
        'patient_vital_sign_log',
        'patient_icd_form',
        'patient_order_ot_labor_form'
      );
      if (in_array($filename, $exclude_query_nurse)) $use_data_nurse = false;

      if ($use_data_nurse)
      {
        $sql_nurse = "SELECT name_real, pid FROM person WHERE pid < 0 AND is_nurse = 't' ORDER BY UPPER(name_real)";
        $nurse_tdk = $base->dbQuery($sql_nurse);
        $CBNURSE_TDK = $nurse_tdk->GetMenu2('nurse_id', $nurse_id, true, false, 0, 'class="input-sm" id="tdk_nurse_id"');
      }

      $userlogin = $this->S['userdata']->pid;

      $def_lab = $dataConfig['pid_doc_lab'];
      $def_lab_pa = $dataConfig['pid_doc_lab_pa'];

      // S: Combo Doctor Tabs Lab
      $CBDOK_LAB = '<select name="lab_tester_id" id="lab_tester_id" class="input-sm"><option value=""></option>';
      $CBDOK_LAB_PA = '<select name="lab_pa_tester_id" id="lab_pa_tester_id" class="input-sm"><option value=""></option>';

      if (!empty($arr_data_doctor_lab))
      {
        foreach ($arr_data_doctor_lab as $id_doc => $doc_name)
        {
          $sel_lab = $id_doc == $def_lab ? 'selected' : '';
          $sel_lab_pa = $id_doc == $def_lab_pa ? 'selected' : '';

          $CBDOK_LAB .= "<option value='$id_doc' $sel_lab>$doc_name</option>";
          $CBDOK_LAB_PA .= "<option value='$id_doc' $sel_lab_pa>$doc_name</option>";
        }
      }

      $CBDOK_LAB .= '</select>';
      $CBDOK_LAB_PA .=  '</select>';
        

      $def_rad = $dataConfig['pid_doc_rad'];
      $CBDOK_RAD = '<select name="rad_tester_id" id="rad_tester_id" class="input-sm"><option value=""></option>';

      if ($def_rad != '')
      {
        if (array_key_exists($def_rad, $arr_data_doctor_rad))
        {
          $CBDOK_RAD .= "<option value='$def_rad' selected>".$arr_data_doctor_rad[$def_rad]."</option>";
        }
      }
      else
      {
        if (!empty($arr_data_doctor_rad))
        {
          foreach ($arr_data_doctor_rad as $id_doc => $doc_name)
          {
            $sel_rad = $id_doc == $def_rad ? 'selected' : '';

            $CBDOK_RAD .= "<option value='$id_doc' $sel_rad>$doc_name</option>";
          }
        }
      }

      $CBDOK_RAD .= '</select>';

      $def_rdt = ''; // $dataConfig['pid_doc_rdt'];
      $CBDOK_RDT = '<select name="rdt_tester_id" id="rdt_tester_id" class="input-sm"><option value=""></option>';

      if ($def_rdt != '')
      {
        if (array_key_exists($def_rdt, $arr_data_doctor_rdt))
        {
          $CBDOK_RDT .= "<option value='$def_rdt' selected>".$arr_data_doctor_rdt[$def_rdt]."</option>";
        }
      }
      else
      {


        if (!empty($arr_data_doctor_rdt))
	{

	$def_rdt = ($from == 'soap' || $from == 'ot_labor') ? $dpjp : '';
          foreach ($arr_data_doctor_rdt as $id_doc => $doc_name)
          {
		  $sel_rdt = $id_doc == $def_rdt ? 'selected' : '';		  

            $CBDOK_RDT .= "<option value='$id_doc' $sel_rdt>$doc_name</option>";
          }
        }
      }

      $CBDOK_RDT .= '</select>';
      
      if ($def_tdk == '') $def_tdk = $userlogin;

      $def_hem = $dataConfig['pid_doc_hem'];
      if ($def_hem == '') $def_hem = $def_tdk;

      $def_fis = $dataConfig['pid_doc_fis'];
      if ($def_fis == '') $def_fis = $userlogin;

      // S: Combo Doctor
      if ($current_dept_nr != 18 && $current_dept_nr != 5)
        $lock_dokter = "pointer-events: none;";
      
      $CBDOK_TDK = '<select name="doc_id" id="tdk_doc_id" class="input-sm" style="$lock_dokter"><option value=""></option>';
      $CBDOK_TDK_HEMO = '<select name="doc_id" id="tdk_doc_id" class="input-sm"><option value=""></option>';
      $CBDOK_TDK_THALA = '<select name="doc_id" id="tdk_doc_id" class="input-sm"><option value=""></option>'; /* s : coding_thalasemia */
      $CBDOK_DARAH = '<select name="doc_id" id="tdk_doc_id" class="input-sm"><option value=""></option>'; /* s : coding_darah */
      $CBDOK_TDK2 = '<select name="doc_id" id="tdk_doc_id" class="input-sm"><option value=""></option>';

      $sql_nurse = "SELECT name_real, pid FROM person WHERE pid < 0 AND is_nurse = 't' ORDER BY UPPER(name_real)";
      $nurse_tdk = $base->dbQuery($sql_nurse);
      $CBPER_TDK = $nurse_tdk->GetMenu2('perawat_id', $this->S['userdata']->pid, true, false, 0, 'class="input-sm" id="tdk_perawat_id"');

      if (!empty($arr_data_doctor))
      {
        foreach ($arr_data_doctor as $id_doc => $doc_name)
        {
          $sel_tdk = $id_doc == $dpjp ? 'selected' : '';
          $sel_hemo = $id_doc == $def_hem ? 'selected' : '';
          $sel_thala = $id_doc == $def_tdk ? 'selected' : '';
          $sel_darah = $id_doc == $dpjp ? 'selected' : '';
          $sel_fisio = $id_doc == $def_fis ? 'selected' : '';

          $CBDOK_TDK .= "<option value='$id_doc' $sel_tdk>$doc_name</option>";
          $CBDOK_TDK_HEMO .= "<option value='$id_doc' $sel_hemo>$doc_name</option>";
          $CBDOK_TDK_THALA .= "<option value='$id_doc' $sel_thala>$doc_name</option>";
          $CBDOK_DARAH .= "<option value='$id_doc' $sel_darah>$doc_name</option>";
          $CBDOK_TDK2 .= "<option value='$id_doc' $sel_fisio>$doc_name</option>";
        }
      }

      $CBDOK_TDK .= '</select>';
      $CBDOK_TDK_HEMO .= '</select>';
      $CBDOK_TDK_THALA .= '</select>';
      $CBDOK_DARAH .= '</select>';
      $CBDOK_TDK2 .= '</select>';



      $CBDOK_TDK_REHAB = '<select name="doc_id" id="tdk_doc_rehab" class="input-sm rehab_doc"><option value=""></option>';

      if (!empty($arr_data_doctor_rehab))
      {
        foreach ($arr_data_doctor_rehab as $id_doc => $doc_name)
        {
          $sel_rehab = $id_doc == $def_tdk ? 'selected' : '';

          $CBDOK_TDK_REHAB .= "<option value='$id_doc' $sel_rehab>$doc_name</option>";
        }
      }

      $CBDOK_TDK_REHAB .= '</select>';
      // E: Combo Doctor Tabs rehab

      $conf_disk = $dataConfig['diskon_pada_input_tindakan'];
      if ($conf_disk == '0')
      {
        $disp_disk = 'none';
        $arr_disk = array("n");
      }
      else
      {
        $disp_disk = '';
        $tmp_disk = explode(',', $conf_disk); 
        $arr_disk = array();

        if (!empty($tmp_disk))
        {
          foreach ($tmp_disk as $idxx => $val)
          {
            if ($val == 1) $arr_disk[] = "f";
            elseif ($val == 2) $arr_disk[] = "s";
            elseif ($val == 3) $arr_disk[] = "d";
          }
        }
      }

      $arr_type_diskon = array(
        'f' => 'Diskon Jasa Dokter',
        's' => 'Diskon Rumah Sakit',
        'd' => 'Diskon Jasa Dokter & Rumah Sakit'
      );

      $CBDISK = '<select name="disc_type" id="disc_type" class="input-sm selectpicker">';

      foreach ($arr_disk as $id_disc)
      {
        $sel_disc = $id_disc == $disc_type ? 'selected' : '';
        $disc_name = $arr_type_diskon[$id_disc];

        $CBDISK .= "<option value='$id_disc' $sel_disc>$disc_name</option>";
      }

      $CBDISK .= '</select>';

      $rs_procedure = $base->dbQuery("SELECT prosedur as val,code FROM mst_tdk_medis");
      $cbprocedure =  $rs_procedure->getMenu2('procedure','',true,false,0, 'id="procedure" class="textbox"');

      // s: kebutuhan penunjang lainnya, jika ada dr anastesi
      $cbAnastesi = '<select name="dr_anastesi" id="dr_anastesi" class="clsanastesi"><option value=""></option>';

      if (!empty($arr_data_doctor_anas))
      {
        foreach ($arr_data_doctor_anas as $id_doc => $doc_name)
        {
          $cbAnastesi .= '<option value="'.$id_doc.'">'.$doc_name.'</option>';
        }
      }

      $cbAnastesi .= '</select>';

      if ($filename == 'patient_order_form')
      {
        // get did pasien
        $did_pasien = $current_dept_nr;
        $did_tdk    = $base->dbGetone("SELECT did FROM department WHERE dept_code = 'poli_tdk'");
        // end did pasien

        if ($did_tdk)
          $did_pasien .= ",".$did_tdk;

        // 16 Mei 2018 (pas gajian)
        // omni: jika pasien rawat inap, default did nya ke tindakan rawat inap
        if ($is_inpatient == 't' || $current_dept_nr == 26) $did_pasien = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 't_perawatan'");

        if ($did_pasien == '') $did_pasien = 0;

        # start acuan tindakan rawat inap ambil ke config - isal (16 september 2020)
        $cek = $current_dept_nr;
        if ($cek == 5)
        {
          $ini = "AND b.ptsid IN (".$dataConfig['id_procedures_ranap'].")";
        }
        elseif ($cek == 18)
        {
          $ini =  "AND b.ptsid IN (".$dataConfig['id_procedures_igd'].")";
        }
        else
        {
          $ini = "AND c.did IN ($did_pasien)";
        }
        # end acuan tindakan rawat inap ambil ke config - isal (16 september 2020)

        $q_did = "SELECT c.name_short, c.did
                  FROM poly_tdk_sub b
                  INNER JOIN department c ON c.did = b.did AND ((c.did = 27 OR c.is_dept_list <> '3' OR c.did IN (81, 205)) AND c.dept_type = '0')
                  WHERE c.is_del <> 't'
                    -- AND c.did IN ($did_pasien)
                    $ini
                  GROUP BY c.did, c.name_short
                  ORDER BY c.name_short ASC";
        $r_did  = $base->dbquery($q_did);
        $CBDID  = $r_did->GetMenu2('tdk_did', ($current_dept_nr == 5 ? $did_pasien : $current_dept_nr), true, false, 0, 'id="tdk_did" class="input-sm selectpicker" data-size="5"');
      }

      # ini untuk kebutuhan konsul
      $exclude_query_schedule = array(
        'patient_order_form',
        'patient_vital_sign_form',
        'patient_vital_sign_log',
        'patient_alergi_form',
        'patient_icd_form',
        'patient_order_ot_labor_form'
      );

      $this->P['tgl'] = $tgl;
      if ( $filename == 'patient_konsul_form_ranap' || $filename == 'patient_konsul_form_igd' )
      {
        $CBDOKAV  = '<select name="konsul_dsid" id="konsul_dsid" class="input-sm" style="width:400px;" multiple>'; # myTask : multi konsul dokter

        $CBDOKAV .= '<option></option>';
        if (!empty($arr_data_doctor))
        {
          foreach ($arr_data_doctor as $id_doc => $doc_name)
          {
            $CBDOKAV .= "<option value='$id_doc'>$doc_name</option>";
          }
        }
        $CBDOKAV .= '</select> <i></i>';
      }
      elseif (in_array($filename, $exclude_query_schedule))
      {
        $CBDOKAV = '';
      }
      else
      {
        $CBDOKAV = $this->sub_getJadwalDokterByTgl($base);
      }

      # myTask : penunjang lainnya
      $addCondRoom = "  WHERE osjid ISNULL ";
      if ( $mdl != '' && $filename == 'patient_order_ot_labor_form' )
      {
        # syarat sah ---> kode departmen dan kode or_sub_jenis harus sama
        $osjid = $base->dbGetOne("SELECT osjid FROM or_sub_jenis WHERE code = '".str_replace(array('Add'), array(''), $mdl)."'");
        if ( $osjid )
        {
          $addCondRoom = " WHERE osjid = $osjid ";
        }
        $tpl->assign('OSJID', $osjid);

        $sqlr = "SELECT room_name, orrid FROM or_room $addCondRoom ORDER BY orrid"; # myTask : penunjang lainnya
        $rsr = $base->dbQuery($sqlr);
        $cb_room_ok = $rsr->GetMenu2('orrid', $orrid, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="orrid"');

        if($use_type > 3){
          $use_type = 2;
        }

        $sqlut = "SELECT UPPER(utname), utid FROM use_type WHERE fgid IS NULL ORDER BY utname ASC";
        $rsut = $base->dbQuery($sqlut);
        $cb_usetype = $rsut->GetMenu2('use_type', $use_type, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="use_type"');

        $cek_hcid = $base->db->GetOne("SELECT a.hcid FROM vhotel_allbed a, regpatient b WHERE a.hbid = b.current_bed_nr AND b.regpid = ".$regpid);
        if ($cek_hcid == '46')
          $sqlc = "SELECT class_name, hcid FROM hotel_class WHERE hcid = ".$def_hcid;
        else
          $sqlc = "SELECT class_name, hcid FROM hotel_class WHERE is_delete = 'f' AND is_aktif = 't' ORDER BY urutan";

        $rsc = $base->dbQuery($sqlc);
        $cb_kls_ok = $rsc->GetMenu2('hcid', $def_hcid, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="hcid"');

        $rsc->MoveFirst();
        $cb_kls_vk = $rsc->GetMenu2('hcid_vk', $def_hcid_vk, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="hcid_vk"');

        $cb_doc_op = '<select name="doc_op" id="doc_op" class="input-sm selectpicker" data-size="5"><option value=""></option>';

        if (!empty($arr_data_doctor))
        {
          foreach ($arr_data_doctor as $id_doc => $doc_name)
          {
            $sel_doc_op = $id_doc == $doc_op ? 'selected' : '';

            $cb_doc_op .= "<option value='$id_doc' $sel_doc_op>$doc_name</option>";
          }
        }

        $cb_doc_op .= '</select>';
        $sqlja = "SELECT oa_name, oaid FROM or_anastesi ORDER BY oa_name";
        $rsja = $base->dbQuery($sqlja);
        $cb_ja = $rsja->GetMenu2('oaid', $oaid, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="oaid"');

        $sql_tdk_vk = "SELECT a.nama, a.pjid FROM vpersalinan_jenis a WHERE a.is_del IS FALSE ORDER BY a.nama";
        $rs_tdk_vk = $base->dbQuery($sql_tdk_vk);
        $cb_tdk_vk = $rs_tdk_vk->GetMenu2('pjid', $pjid, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="pjid"');
      }

      $sqlr = "SELECT room_name, orrid FROM or_room $addCondRoom ORDER BY orrid"; # myTask : penunjang lainnya
      $rsr = $base->dbQuery($sqlr);

      $sqlut = "SELECT UPPER(utname), utid FROM use_type ORDER BY utname ASC";
      $rsut = $base->dbQuery($sqlut);

      $sqlc = "SELECT class_name, hcid FROM hotel_class WHERE is_delete = 'f' AND is_aktif = 't' ORDER BY urutan";

      $cek_hcid = $base->db->GetOne("SELECT a.hcid FROM vhotel_allbed a, regpatient b WHERE a.hbid = b.current_bed_nr AND b.regpid = ".$regpid);
      if ($cek_hcid == '46')
        $sqlc = "SELECT class_name, hcid FROM hotel_class WHERE hcid = ".$def_hcid;

      $rsc = $base->dbQuery($sqlc);
      $cb_kls_ok = $rsc->GetMenu2('hcid', $def_hcid, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="hcid"');

      $rsc->MoveFirst();
      
      $cb_kls_vk = $rsc->GetMenu2('hcid_vk', $def_hcid_vk, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="hcid_vk"');

      $cb_doc_op = '<select name="doc_op" id="doc_op" class="input-sm selectpicker" data-size="5"><option value=""></option>';

      if (!empty($arr_data_doctor))
      {
        foreach ($arr_data_doctor as $id_doc => $doc_name)
        {
          $sel_doc_op = $id_doc == $doc_op ? 'selected' : '';

          $cb_doc_op .= "<option value='$id_doc' $sel_doc_op>$doc_name</option>";
        }
      }
      $cb_doc_op .= '</select>';



      $sqlja = "SELECT oa_name, oaid FROM or_anastesi ORDER BY oa_name";
      $rsja = $base->dbQuery($sqlja);
      $cb_ja = $rsja->GetMenu2('oaid', $oaid, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="oaid"');

      $sql_tdk_vk = "SELECT a.nama, a.pjid FROM vpersalinan_jenis a WHERE a.is_del IS FALSE ORDER BY a.nama";
      $rs_tdk_vk = $base->dbQuery($sql_tdk_vk);
      $cb_tdk_vk = $rs_tdk_vk->GetMenu2('pjid', $pjid, true, false, 0, 'class="input-sm selectpicker" data-size="5" id="pjid"');

      /* myTask : multi konsul dokter */
      $before_cek = $dataConfig['reg_praktek_dr_before'];
      $after_cek = $dataConfig['reg_praktek_dr_after'];
      list($hour_start,$minute_start) = explode(":",$before_cek);
      list($hour_end,$minute_end) = explode(":",$after_cek);

      if ($pid != '' && $pid != '0' && $filename == 'patient_vital_sign_form')
      {
        $umur_pasien = $base->dbGetOne("SELECT DATE_PART('YEAR', AGE(date_birth)) AS tahun
                                        FROM person
                                        WHERE pid = ".$pid);
        $umur_pasien = intval($umur_pasien);
      }
      else
      {
        // FT-234460-Melakukan_penyesuaian_terhadap_Composition_SATUSEHAT[AI] START
        $umur_pasien = 0;
        // FT-234460-Melakukan_penyesuaian_terhadap_Composition_SATUSEHAT[AI] END
      }

			$nopeg = $base->dbGetOne("SELECT (CASE WHEN a.nopeg IS NOT NULL AND a.nopeg <> '' THEN a.nopeg ELSE b.nopeg END) as nopeg FROM regpatient a, person b WHERE a.pid = b.pid AND a.regpid = ".$regpid." ");
      $rsdept = $base->dbQuery("SELECT xx.name_formal, xx.did FROM department xx WHERE xx.bpjs_dept_code IS NOT NULL AND xx.bpjs_dept_code <> ''
                                ORDER BY (CASE WHEN xx.did = 5 THEN 1 ELSE 2 END), xx.name_formal");

      # s : coding_darah
      $kode_jenis = $this->get_var('kode_jenis');
      $sql_jenis = "SELECT nama_jenis, kode_jenis FROM mst_jenis_darah ORDER BY nama_jenis ASC";
      $rs_jenis  = $base->dbQuery($sql_jenis);
      $cb_jenis  = $rs_jenis->getMenu2('kode_jenis',$kode_jenis,true,false,0,'class="input-sm" id="kode_jenis"');

      $gol_darah = intval($pid) != 0 ? $base->dbGetOne("SELECT blood_group FROM person WHERE pid = " . $pid) : '';
      $gol_darah = $this->get_var('gol_darah', $gol_darah);
      $sql_gol = "(SELECT gol_darah, kode_gol FROM mst_gol_darah ORDER BY gol_darah ASC) UNION ALL
									SELECT 'Lain-lain' as gol_darah, '' kode_gol";
      $rs_gol  = $base->dbQuery($sql_gol);
      $cb_gol  = $rs_gol->getMenu2('gol_darah',$gol_darah,false,false,0,'class="input-sm" id="gol_darah"');
      # e : coding_darah

      $is_dok_rehab = in_array($_SESSION['userdata']->pid, $arr_data_doctor_rehab_id) ? 1 : 0;
      // echo $is_dok_rehab;
			
			$did_reg = $base->dbgetone("SELECT current_dept_nr FROM regpatient WHERE regpid = ".$regpid);
      $did_allow = array(3, 23, 21, 135, 133, 134);

      if ($is_dok_rehab == 1 || $_SESSION['userdata']->pid == 1 || in_array($did_reg, $did_allow))
      {
              $show_rehab = '1';
      }
      else
      {
	      if($mdl == 'Rehab') $mdl = 'Lab';
              $show_rehab = '0';
      }

			$rsv = $base->dbQuery("SELECT weight, height FROM patient_vital_signs WHERE regpid = $regpid ORDER BY pvsid DESC");
			$weight = ($is_inpatient == 't') ? $rsv->fields['weight'] : '';
			$height = ($is_inpatient == 't') ? $rsv->fields['height'] : '';

     
			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
			$cek_ifirm = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");
			if($cek_ifirm == $ifirm_bpjs){
				$disp_bpjs = 'none;';
        			$is_bpjs = '1';
			}else{
				$disp_bpjs = '';
			        $is_bpjs = '0';
			}
      
      $rs_react = $base->dbQuery("SELECT reaction as val,reaction FROM mst_reaction_alergi");
      $cbreact =  $rs_react->getMenu2('reaction','-1',true,false,0, 'id="reaction" class="textbox reaction" style="display:; width:100%" onchange="show_other(this)"');

      $rs_clinical = $base->dbQuery("SELECT display as val,code FROM mst_clinical_status_alergi");
      $cbclinical =  $rs_clinical->getMenu2('clinical','-1',true,false,0, 'id="clinical" class="textbox"');

      $rs_verif = $base->dbQuery("SELECT display as val,code FROM mst_verif_status_alergi");
      $cbverif =  $rs_verif->getMenu2('verif_stat','-1',true,false,0, 'id="verif_stat" class="textbox"');

      $rs_type_con_lab = $base->dbquery("SELECT * FROM (VALUES ('text', 'text'), ('snomed-ct', 'snomed-ct'), ('loinc', 'loinc'), ('hl7', 'hl7')) AS type_con_lab (display, id)");
			$cb_type_con_lab = $rs_type_con_lab->getMenu2('type_con_lab',(false),false,false,0, ' id="type_con_lab" class="textbox" style="width: 100%;" ');

      $rs_conclusion_lab = $base->dbquery("SELECT display, code FROM snomedct_conclusion");
			$cb_snomedct_conclusion_lab = $rs_conclusion_lab->getMenu2('finish_note_lab[snomed-ct]',(false),true,false,0, ' id="finish_note_lab_snomed-ct" class="textbox" style="width: 100%;" ');

			$rs_loinc_answer_lab = $base->dbquery("SELECT DISTINCT displaytext, answerstringid FROM loinc_answer WHERE answerstringid IS NOT NULL ORDER BY displaytext");
			$cb_loinc_answer_lab = $rs_loinc_answer_lab->getMenu2('finish_note_lab[loinc]',(false),true,false,0, ' id="finish_note_lab_loinc" class="textbox" style="width: 100%;" ');

			$rs_hl7_lab = $base->dbquery("SELECT * FROM (VALUES ('Normal', 'N'), ('Abnormal', 'A')) AS hl7 (display, id)");
			$cb_hl7_lab = $rs_hl7_lab->getMenu2('finish_note_lab[hl7]',(false),true,false,0, ' id="finish_note_lab_hl7" class="textbox" style="width: 100%;" ');

      $rs_dept = $base->dbQuery("SELECT 'ALL' AS name_formal, -1 AS did UNION ALL
                                SELECT xx.name_formal, xx.did 
                                FROM department xx 
                                WHERE dept_type='0' and is_inactive is not true and xx.is_dept_list = '2'
                                ORDER BY name_formal ASC");

      $rs_diagnosa = $base->dbQuery("SELECT MAX(CASE WHEN tipe = 'DIAGNOSIS' THEN data_text END) as diagnosa_icd10,
                                    MAX(CASE WHEN tipe = 'DIAGNOSIS_FREETEXT' THEN data_text END) as diagnosa_freetext
                                    FROM temp_soap_data 
                                    where regpid = $regpid AND tipe IN ('DIAGNOSIS','DIAGNOSIS_FREETEXT')");

      $tpl->assign(array(
        'tol_start_hour'                  => $hour_start, # myTask : multi konsul dokter
        'tol_start_min'                   => $minute_start, # myTask : multi konsul dokter
        'tol_end_hour'                    => $hour_end, # myTask : multi konsul dokter
        'tol_end_min'                     => $minute_end, # myTask : multi konsul dokter
        'RELPATH'                         => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'VDISPLAY_REHAB'                  => $show_rehab == '1' ? '' : 'none',
        'VISDOKREHAB'                     => $show_rehab,
        'from'                            => $from,
        'soap_nurse'                      => $soap_nurse,
        'idx'                             => $idx,
        'REGPID'                          => $regpid,
        'PID'                             => $pid,
        /* FT-234460-Melakukan_penyesuaian_terhadap_Composition_SATUSEHAT[AI] START */
        'VUMUR_PASIEN'                    => $umur_pasien,
        /* FT-234460-Melakukan_penyesuaian_terhadap_Composition_SATUSEHAT[AI] END */
        'DISPKELUHANUTAMA'                => ($from=='nurse_worklist') ? '' : 'display:none;', 
        'CBDOK_LAB'                       => $CBDOK_LAB,
        'CBDOK_LAB_PA'                    => $CBDOK_LAB_PA,
        'CBDOK_RAD'                       => $CBDOK_RAD,
        'CBDOK_RDT'                       => $CBDOK_RDT,
        'CBDOK_TDK'                       => $CBDOK_TDK,
        'CBDOK_TDK_HEMO'                  => $CBDOK_TDK_HEMO,
        'CBDOK_TDK_REHAB'                 => $CBDOK_TDK_REHAB,
        'CBDOK_DARAH'                     => $CBDOK_DARAH,/* s : coding_darah */
        'CBDOK_TDK2'                      => $CBDOK_TDK2,
        'DISP_DISK'                       => $disp_disk,
        'CBDISK'                          => $CBDISK,
        'cbprocedure' => $cbprocedure,
        'cbAnastesi'                      => $cbAnastesi,
        'CBDID'                           => $CBDID,
        'CBDOKAV'                         => $CBDOKAV,
        'CBJENIS_DARAH'                   => $cb_jenis,/* s : coding_darah */
        'CBGOL_DARAH'                     => $cb_gol,/* s : coding_darah */
        'NOW'                             => date('d-m-Y'),
        'JAMNOW'                          => date('H:i'),
        'tab_disp_medical_support_block'  => $tab_disp_medical_support_block,
        'tab_disp_medical_support_none'   => $tab_disp_medical_support_none,
        'DIAGNOSIS'                       => $diag,
        'VRUANG'                          => $cb_room_ok,
        'VUSE_TYPE'                       => $cb_usetype,
        'VKELAS'                          => $cb_kls_ok,
        'VKELAS_VK'                       => $cb_kls_vk,
        'VDOC_OP'                         => $cb_doc_op,
        'VJENIS_ANAS'                     => $cb_ja,
        'VCMB_TDK_VK'                     => $cb_tdk_vk,
        'VVKPPID'                         => ($vk_ppid=='') ? 0 : $vk_ppid,
        'VOOID'                           => $ooid,
        'VLAMA_OK'                        => $lama_ok,
        'CB_DEPT_RANAP'                   => $rs_dept->getMenu2('dept', $current_dept_nr, true, false, 0, 'class="input-sm" id="dept" style="width: 400px;background-color: white"'),
        'VTGL_OP'                         => $tgl_op,
        'VJAM_OP'                         => $jam_op,
        'VBERAT_BADAN'                    => $berat_badan,
        'VRIWAYAT_PENYAKIT'               => $riwayat_penyakit,
        'VDIAG_OK'                        => $diagnosa_ok,
        'VTDK_OK'                         => $program_ok,
        'VTENSI_SUHU'                     => $tensi_suhu,
        'VCHK_SPO1'                       => $spo == 1 ? 'checked="checked"' : '',
        'VCHK_SPO0'                       => $spo == 0 ? 'checked="checked"' : '',
        'VORVKID'                         => $orvkid,
        'VTGL_VK'                         => $tgl_vk,
        'VJAM_VK'                         => $jam_vk,
        'IS_BPJS'                         => $is_bpjs,
        'scriptload'                      => $script_load,
        'is_gabung'                       => $is_gabung,
				'VNOKA_PASIEN'                    => $nopeg,
        'CBDEPT'                          => $rsdept->getMenu2('did', $current_dept_nr, false, false, 0, 'class="textbox" id="did"'),
        'for'                       			=> $this->get_var('for'),
        'idx'                       			=> $this->get_var('idx'),
	 'hide_rdt_perj'                => $from != 'soap' ? 'style="display:none;"' : '',
				'CBPER_TDK'			  => $CBPER_TDK,

        // 'gcs'                             => $gcs, // new layout tidak perlu
        // 'weight'                           => $weight, // new layout tidak perlu
        // 'height'                           => $height, // new layout tidak perlu
        'VDIAG_10'        => $rs_diagnosa->fields['diagnosa_icd10'],
        'VDIAG_FT'        => $rs_diagnosa->fields['diagnosa_freetext'],
        'PVSID'                           => $this->get_var('pvsid', 0, 'int'),
				'DISPBPJS'	=> $disp_bpjs, 
        'cbreact' => $cbreact,
        'cbclinical' => $cbclinical,
        'cbverif' => $cbverif,
        'CB_TYPE_CON_LAB' => $cb_type_con_lab,
        'CB_SNOMEDCT_CON_LAB' => $cb_snomedct_conclusion_lab,
        'CB_LOINC_ANS_LAB' => $cb_loinc_answer_lab,
        'CB_HL7_LAB' => $cb_hl7_lab,
        'SID'                             => MYSID
      ));

      # set javascript variable
      echo "<script>var module = '".$mdl."'; var _JWT = '".create_token()."'; var _FROM = '".$from."'; REGPID = ".$regpid.";</script>";

  		$tpl->echoParsedPage();
  	}

    function sub_getDokterByDept($base){
      $tgl  = $this->get_var('tgl', date('d-m-Y'));
      $today = date('d-m-Y');
      $ajax = $this->get_var('ajax', false);
      $did = $this->get_var('did', '');


      $weekday  = date('w', strtotime($tgl));
      $n_hour   = date('H');
      $n_minute = date('i');

      $addSql = '';
      if($did != '' && $did > 0){
        $addSql = " AND a.did = $did";
      }

      $s_dok_av = "SELECT COALESCE((CASE WHEN c.pid_change = 0 THEN null ELSE c.pid_change END), a.pid) AS doc_id,
                        get_name(COALESCE((CASE WHEN c.pid_change = 0 THEN null ELSE c.pid_change END), a.pid)) AS doc,
                        b.name_formal AS dept
                    FROM doctor_schedule a
                    INNER JOIN emp y
                        ON y.pid = a.pid
                        AND y.is_discharged IS NOT TRUE
                    INNER JOIN department b
                        ON b.did = a.did
                    LEFT JOIN doctor_unschedule c
                        ON c.pid = a.pid
                        AND CURRENT_DATE BETWEEN DATE(c.mulai) AND DATE(c.akhir)
                        AND EXTRACT(HOUR FROM c.mulai) <= a.start_hour
                        AND EXTRACT(HOUR FROM c.akhir) >= a.start_hour
                    WHERE 1=1
                      $addSql
                    GROUP BY COALESCE((CASE WHEN c.pid_change = 0 THEN null ELSE c.pid_change END), a.pid), b.name_formal
                    ORDER BY b.name_formal, get_name(COALESCE((CASE WHEN c.pid_change = 0 THEN null ELSE c.pid_change END), a.pid));";
      $r_dok_av = $base->dbQuery($s_dok_av);
      
      $p_dept   = '';
      $CBDOKAV  = '<select name="konsul_dsid" id="konsul_dsid" class="input-sm" multiple>';
      while( !$r_dok_av->EOF )
      {
        if ( $p_dept != $r_dok_av->fields['dept'] )
          $CBDOKAV .= '<optgroup label="'.$r_dok_av->fields['dept'].'">';
        $CBDOKAV .= '<option value="'.$r_dok_av->fields['doc_id'].'"> '.$r_dok_av->fields['doc'].' </option>';

        $p_dept = $r_dok_av->fields['dept'];
        
        $r_dok_av->moveNext();
      }
      $CBDOKAV .= '</select> <i></i>';

      if ( $ajax )
        die(json_encode(array('success'=>true, 'data'=>$CBDOKAV)));
      else
        return $CBDOKAV;
    }

    function sub_getJadwalDokterByTgl($base)
    {
      // if($this->S['userdata']->pid == 1)$base->db->debug = true;
      $tgl  = $this->get_var('tgl', date('d-m-Y'));
      $today = date('d-m-Y');
      $ajax = $this->get_var('ajax', false);

      $addSql = "";
      if($tgl == $today){
        $addSql = "AND (
                  make_time(a.end_hour, a.end_minute, 0) - CURRENT_TIME::time
                ) > interval '15 minutes'";
      }  
      
      $weekday  = date('w', strtotime($tgl));
      $n_hour   = date('H');
      $n_minute = date('i');
      $s_dok_av = "SELECT COALESCE(a.dsid, c.dsid_change) as dsid
                    , get_name(COALESCE(a.pid, c.pid_change)) as doc
                    , ' (' || LPAD(a.start_hour::text, 2, '0') || '.00 - ' || LPAD(a.end_hour::text, 2, '0') || '.00) ' as waktu_praktek
                    , b.name_formal as dept
                   FROM doctor_schedule a
                    INNER JOIN emp y ON y.pid = a.pid AND y.is_discharged IS NOT TRUE
                    INNER JOIN department b ON b.did = a.did
                    LEFT JOIN (SELECT x.dsid_change, x.pid_change, x.pid, x.mulai, x.akhir
                      FROM doctor_unschedule x
                      WHERE DATE(NOW()) BETWEEN DATE(x.mulai) AND DATE(x.akhir)
                    ) c ON c.pid = a.pid AND DATE_PART('hour',c.mulai)::int <= a.start_hour::int 
                    AND DATE_PART('hour',c.akhir)::int >= a.start_hour::int
                   WHERE a.weekday = $weekday
                     AND ( ((a.end_hour + 24) = $n_hour AND a.end_minute >= $n_minute) OR (a.end_hour + 24) > $n_hour )
                     $addSql
                     and c.pid_change is null
                   ORDER BY b.name_formal, get_name(COALESCE(a.pid, c.pid_change)) || ' (' || LPAD(a.start_hour::text, 2, '0') || '.00 - ' || LPAD(a.end_hour::text, 2, '0') || '.00) '";
      $r_dok_av = $base->dbQuery($s_dok_av);

      $p_dept   = '';
      $CBDOKAV  = '<select name="konsul_dsid" id="konsul_dsid" class="input-sm" style="width:500px;" multiple>';
      while( !$r_dok_av->EOF )
      {
        if ( $p_dept != $r_dok_av->fields['dept'] )
          $CBDOKAV .= '<optgroup label="'.$r_dok_av->fields['dept'].'">';

          $CBDOKAV .= '<option value="'.$r_dok_av->fields['dsid'].'"> '.$r_dok_av->fields['doc'].' || '.$r_dok_av->fields['waktu_praktek'].' </option>';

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
	// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
      # validate_token();
      $param    = strtolower($this->get_var('param'));
      $regpid   = @intval($this->get_var('regpid'));
    //  $hcid     = $this->get_patient_hcid($base, $regpid);
      $hcid     = $this->get_patient_default_hcid($base, $regpid);
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');
	$rgrid = $this->get_var('rgrid');
      if($rgrid != "") $c = " AND b.rgrid = '{$rgrid}' ";

			// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
//			if ($fgid == 3) $addsql .= " AND LOWER(b.jenis_periksa) LIKE '%inhealth%'";
//			else $addsql .= " AND LOWER(b.jenis_periksa) NOT LIKE '%inhealth%'";

      $q = "SELECT b.rsid as id, COALESCE(a.rad_group_name,'Undefined') || ' : ' || b.jenis_periksa as value
                  ,(SELECT d.tarif_khusus 
                    FROM radiologi_tarif d 
                    WHERE d.rsid = b.rsid AND d.hcid = $hcid AND d.fgid = $fgid AND d.periode_start <= '$periode' AND d.is_active IS TRUE 
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif,
                    b.is_kontras
            FROM radiologi_group a
              INNER JOIN radiologi_setup b ON b.rgrid = a.rgrid
            WHERE b.is_active IS TRUE {$c} AND (LOWER(a.rad_group_name) LIKE '%$param%' OR LOWER(b.jenis_periksa) LIKE '%$param%') {$addsql}
            ORDER BY COALESCE(a.rad_group_name,'Undefined') || ' : ' || b.jenis_periksa";
      // $q = "SELECT x.id, x.value FROM ($q) x WHERE COALESCE(x.tarif, 0) > 0 ORDER BY x.value";
       $q = "SELECT x.id, (CASE WHEN x.tarif > 0  THEN x.value ELSE x.value || ' (BELUM ADA TARIF)' END) AS value FROM ($q) x WHERE 1=1 --COALESCE(x.tarif,0) > 0 
            ORDER BY x.value";
      $r = $base->db->Execute($q);

      $data = array();

      while( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      die(json_encode($data));
    }


    function sub_apiGetParamRdt($base)
    {
	    //if ($this->S['userdata']->pid == 1) $base->db->debug = true;
      $param    = strtolower($this->get_var('param'));
      $regpid   = @intval($this->get_var('regpid'));
      $hcid     = $this->get_patient_default_hcid($base, $regpid);
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');
	    $rgrid = $this->get_var('rgrid');
      if($rgrid != "") $c = " AND b.rtgrid = '{$rgrid}' ";

      $q = "SELECT b.rtsid as id, COALESCE(a.rad_group_name,'Undefined') || ' : ' || b.jenis_periksa as value
                  ,(SELECT d.tarif_khusus 
                    FROM radio_therapy_tarif d 
                    WHERE d.rtsid = b.rtsid AND d.hcid = $hcid AND d.fgid = $fgid AND d.periode_start <= '$periode' 
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif,
                    b.is_kontras
            FROM radio_therapy_group a
              INNER JOIN radio_therapy_setup b ON b.rtgrid = a.rtgrid
            WHERE b.is_active IS TRUE {$c} AND (LOWER(a.rad_group_name) LIKE '%$param%' OR LOWER(b.jenis_periksa) LIKE '%$param%') {$addsql}
            ORDER BY COALESCE(a.rad_group_name,'Undefined') || ' : ' || b.jenis_periksa";
      
      $q = "SELECT x.id, (CASE WHEN x.tarif > 0  THEN x.value ELSE x.value || ' (BELUM ADA TARIF)' END) AS value FROM ($q) x WHERE 1=1 --COALESCE(x.tarif,0) > 0 
            ORDER BY x.value";
      $r = $base->db->Execute($q);

      $data = array();

      while( !$r->EOF )
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      die(json_encode($data));
    }

    function sub_apiGetDiet_gagal($base)/*{{{*/
    {
      /*$key = $this->get_var('q');
    
      $sql="SELECT 'Lain Lain' as nama_diet,'false' as mdid UNION ALL
          SELECT a.nama_diet,a.mdid FROM mst_diet a WHERE a.is_aktif is true";
      
      $rs  = $base->dbQuery($sql);
      while(!$rs->EOF)
      {    
        echo ($rs->fields['nama_diet']."\n");
        $rs->moveNext();
      }*/
    }/*}}}*/

    function sub_apiGetDiet($base)
    {
      // $base->db->debug = true;

      $param = strtolower($this->get_var('param'));

      $q = "SELECT *
            FROM (SELECT 'Lain Lain' AS value, -1 AS id UNION ALL
              SELECT a.nama_diet AS value, a.mdid AS id FROM mst_diet a WHERE a.is_aktif = 't') x
            WHERE LOWER(x.value) LIKE LOWER('%$param%')
            ORDER BY x.value";
      $r = $base->db->Execute($q);

      $data = array();

      while( !$r->EOF )
      {
        $data[] = $r->fields;

        $r->MoveNext();
      }

      header("Content-type:application/json");
      die(json_encode($data));
    }

    function sub_apiGetParamLab($base)
    {
      # $base->db->debug = true;
      # validate_token();
      $param = '%' . strtolower($this->get_var('param')) . '%';
      if ($param == '%%') $param = '%' . $this->get_var('q') . '%';

      $regpid   = @intval($this->get_var('regpid'));
      //  $hcid     = $this->get_patient_hcid($base, $regpid);
      $hcid     = $this->get_patient_default_hcid($base, $regpid);
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

			// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
//			if ($fgid == 3) $addsql .= " AND LOWER(b.lpname) LIKE '%inhealth%'";
	//		else $addsql .= " AND LOWER(b.lpname) NOT LIKE '%inhealth%'";

      $q = "SELECT b.lpid as id, COALESCE(a.lpgrname,'Undefined') || ' : ' || b.lpname as value
                  ,(SELECT d.tarif 
                    FROM laboratory_tarif d 
                    WHERE d.lpid = b.lpid AND d.periode_start <= '$periode' AND d.is_active IS TRUE AND d.hcid = $hcid AND d.fgid = $fgid
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif
            FROM lab_paramgroup a
              INNER JOIN laboratory_param b ON b.lpgid = a.lpgid
            WHERE b.is_active IS TRUE AND a.is_pa IS NOT TRUE AND b.is_test IS TRUE AND (LOWER(a.lpgrname) LIKE '$param' OR LOWER(b.lpname) LIKE '$param') $addsql
            ORDER BY COALESCE(a.lpgrname,'Undefined') || ' : ' || b.lpname";
      // $q = "SELECT x.id, x.value FROM ($q) x WHERE COALESCE(x.tarif,0) > 0 ORDER BY x.value";
       $q = "SELECT x.id, (CASE WHEN x.tarif > 0  THEN x.value ELSE x.value || ' (BELUM ADA TARIF)' END) AS value FROM ($q) x WHERE 1=1 --COALESCE(x.tarif,0) > 0 
            ORDER BY x.value";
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

    function sub_apiGetParamLabPa($base)
    {
      # $base->db->debug = true;
      # validate_token();
      $param = '%' . strtolower($this->get_var('param')) . '%';
      if ($param == '%%') $param = '%' . $this->get_var('q') . '%';

      $regpid   = @intval($this->get_var('regpid'));
      //  $hcid     = $this->get_patient_hcid($base, $regpid);
      $hcid     = $this->get_patient_default_hcid($base, $regpid);
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

      $q = "SELECT b.lpid as id, COALESCE(a.lpgrname,'Undefined') || ' : ' || b.lpname as value
                  ,(SELECT d.tarif
                    FROM laboratory_tarif d
                    WHERE d.lpid = b.lpid AND d.periode_start <= '$periode' AND d.is_active IS TRUE AND d.hcid = $hcid AND d.fgid = $fgid
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif
            FROM lab_paramgroup a
              INNER JOIN laboratory_param b ON b.lpgid = a.lpgid
            WHERE b.is_active IS TRUE AND b.is_test IS TRUE AND (LOWER(a.lpgrname) LIKE '$param' OR LOWER(b.lpname) LIKE '$param') AND a.is_pa is true
            ORDER BY COALESCE(a.lpgrname,'Undefined') || ' : ' || b.lpname";
      // $q = "SELECT x.id, x.value FROM ($q) x WHERE COALESCE(x.tarif,0) > 0 ORDER BY x.value";
       $q = "SELECT x.id, (CASE WHEN x.tarif > 0  THEN x.value ELSE x.value || ' (BELUM ADA TARIF)' END) AS value FROM ($q) x WHERE 1=1 --COALESCE(x.tarif,0) > 0
            ORDER BY x.value";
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
      //$base->db->debug=true;
      $param = strtolower($this->get_var('param'));
      $param = '%' . $this->get_var('param') . '%';
      $did      = @intval($this->get_var('did'));
      $regpid   = @intval($this->get_var('regpid'));
      $hcid     = $this->get_patient_default_hcid($base, $regpid);
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

      $doc_id   = @intval($this->get_var('doc_id'));
      $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");

      if ($param == '%%') $param = '%' . $this->get_var('q') . '%';

			// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
//			if ($fgid == 3) $addsql .= " AND LOWER(a.tdkname) LIKE '%inhealth%'";
//			else $addsql .= " AND LOWER(a.tdkname) NOT LIKE '%inhealth%'";

      $q = "SELECT a.ptiid as id, x.name_formal || ' : ' || a.tdkname as value
                  ,(SELECT d.tarif_tdk 
                    FROM poly_tdk_tarif d 
                    WHERE d.ptiid = a.ptiid AND d.periode_start <= '$periode' AND d.is_active IS TRUE AND d.hcid = $hcid AND d.fgid = $fgid AND d.ttid = $ttid 
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif
            FROM poly_tdk_list a
              INNER JOIN poly_tdk_list_sub c ON (c.ptiid = a.ptiid)
              INNER JOIN (SELECT * FROM poly_tdk_sub b INNER JOIN department c ON c.did = b.did WHERE b.did = 81 $ini) x ON x.ptsid = c.ptsid
            WHERE a.is_del <> 't' AND LOWER(a.tdkcode||a.tdkname) LIKE LOWER('%$param%') {$addsql}
            ORDER BY x.name_formal || ' : ' || a.tdkname";
      // $q = "SELECT x.id, x.value FROM ($q) x WHERE COALESCE(x.tarif,0) > 0 ORDER BY x.value";
      $q = "SELECT x.id, (CASE WHEN x.tarif > 0  THEN x.value ELSE x.value || ' (BELUM ADA TARIF)' END) AS value FROM ($q) x WHERE 1=1 --COALESCE(x.tarif,0) > 0 
            ORDER BY x.value";

      // $q = "SELECT a.ptiid as id, a.tdkname as value
      //       FROM poly_tdk_list a, poly_tdk_list_sub aa, poly_tdk_sub b
      //       WHERE a.ptiid = aa.ptiid AND aa.ptsid = b.ptsid and b.did = 81 AND a.is_del <> 't' AND LOWER(a.tdkname) LIKE ?
      //       ORDER BY LOWER(a.tdkname)";

      $base->dbsetMode(ADODB_FETCH_ASSOC);
      //$r = $base->db->Execute($q, array($param));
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

    function sub_apiGetParamRehab($base)
    {
	  //  if($this->S['userdata']->pid==1)$base->db->debug=true;
      # validate_token();
      $param = strtolower($this->get_var('param'));
      $param = '%' . $this->get_var('param') . '%';
      $doc_id   = @intval($this->get_var('doc_id'));
      $regpid = $this->get_var('regpid');
      $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
      if( $ttid == '' || $doc_id == 0 ) $ttid = 1;
      //$hcid     = $this->get_patient_hcid($base, $regpid);
      $hcid     = $this->get_patient_default_hcid($base, $regpid);
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

			// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
//			if ($fgid == 3) $addsql .= " AND LOWER(a.tdkname) LIKE '%inhealth%'";
//			else $addsql .= " AND LOWER(a.tdkname) NOT LIKE '%inhealth%'";

      if ($param == '%%') $param = '%' . $this->get_var('q') . '%';
      $q = "SELECT a.ptiid as id, c.name_formal||' : '||a.tdkname as value,(SELECT d.tarif_tdk
                    FROM poly_tdk_tarif d
                    WHERE d.ptiid = a.ptiid AND d.periode_start <= '$periode' AND d.is_active IS TRUE AND d.hcid = $hcid AND d.fgid = $fgid AND d.ttid = $ttid
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif
            FROM poly_tdk_list a, poly_tdk_list_sub aa, poly_tdk_sub b, department c
            WHERE a.ptiid = aa.ptiid AND aa.ptsid = b.ptsid AND b.did = c.did and b.did = 23 AND a.is_del <> 't' AND LOWER(a.tdkname) LIKE LOWER(?) {$addsql}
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
      die(json_encode($data));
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
      // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
  		// validate_token();
  		$param    = strtolower($this->get_var('param'));
      $did      = @intval($this->get_var('did'));
      $regpid   = @intval($this->get_var('regpid'));
      $is_anastesi = @intval($this->get_var('is_anastesi'));
      $doc_id   = @intval($this->get_var('doc_id'));
      $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
      if( $ttid == '' || $doc_id == 0 ) $ttid = 1;
      //$hcid     = $this->get_patient_hcid($base, $regpid);
      $hcid     = $this->get_patient_default_hcid($base, $regpid);
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');
//			var_dump($fgid);

      $addsql = "";
      if($is_anastesi == 't') $addsql .= " AND COALESCE(a.ptiid_header,0) = 0";
      # start acuan tindakan rawat inap ambil ke config - isal (16 september 2020)
      $cek = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = ".$regpid);
      if ($cek=='5') {
        $ini =  "AND b.ptsid IN (".$base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'id_procedures_ranap'").")";
      }else if ($cek=='18') {
        $ini =  "AND b.ptsid IN (".$base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'id_procedures_igd'").")";
      }else{
        $ini = "AND c.did in ($did)";
      }

			// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
//			if ($fgid == 3) $addsql .= " AND LOWER(a.tdkcode||a.tdkname) LIKE '%inhealth%'";
//			else $addsql .= " AND LOWER(a.tdkcode||a.tdkname) NOT LIKE '%inhealth%'";

      # end acuan tindakan rawat inap ambil ke config - isal (16 september 2020)
      $q = "SELECT a.ptiid as id, x.name_formal || ' : ' || a.tdkname as value
                  ,(SELECT d.tarif_tdk 
                    FROM poly_tdk_tarif d 
                    WHERE d.ptiid = a.ptiid AND d.periode_start <= '$periode' AND d.is_active IS TRUE AND d.hcid = $hcid AND d.fgid = $fgid AND d.ttid = $ttid 
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif
            FROM poly_tdk_list a
              INNER JOIN poly_tdk_list_sub c ON (c.ptiid = a.ptiid)
              INNER JOIN (SELECT * FROM poly_tdk_sub b INNER JOIN department c ON c.did = b.did WHERE b.did = $did $ini) x ON x.ptsid = c.ptsid
            WHERE a.is_del IS FALSE AND LOWER(a.tdkcode||a.tdkname) LIKE LOWER('%$param%') {$addsql}
            ORDER BY x.name_formal || ' : ' || a.tdkname";
      // $q = "SELECT x.id, x.value FROM ($q) x WHERE COALESCE(x.tarif,0) > 0 ORDER BY x.value";
      $q = "SELECT x.id, (CASE WHEN x.tarif > 0  THEN x.value ELSE x.value || ' (BELUM ADA TARIF)' END) AS value FROM ($q) x WHERE 1=1 --COALESCE(x.tarif,0) > 0 
            ORDER BY x.value";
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
    //  if($this->S['userdata']->pid==1)$base->db->debug = true;
      // validate_token();
      $param    = strtolower($this->get_var('param'));      
      $regpid   = @intval($this->get_var('regpid'));
      //  $hcid     = $this->get_patient_hcid($base, $regpid);
      $hcid     = $this->get_patient_default_hcid($base, $regpid);
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

			// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
//			if ($fgid == 3) $addsql .= " AND LOWER(b.longname) LIKE '%inhealth%'";
//			else $addsql .= " AND LOWER(b.longname) NOT LIKE '%inhealth%'";

      $q = "SELECT b.longname as value, b.eqid as id,
                    (SELECT a.tarif_khusus 
                      FROM equipment_tarif a
                      WHERE a.hcid=$hcid AND a.fgid=$fgid AND a.eqid=b.eqid AND 
                          periode_start <= '".$periode."' AND is_active ='t' --AND a.tarif_khusus > 0 
                      ORDER BY a.periode_start DESC LIMIT 1) as tarif
            FROM equipment b WHERE LOWER(b.longname) LIKE LOWER('%$param%') AND b.is_aktif IS TRUE {$addsql} ORDER BY b.longname";
      //$q = "SELECT x.id, x.value FROM ($q) x WHERE COALESCE(x.tarif,0) > 0 ORDER BY x.value";
      $q = "SELECT x.id, (CASE WHEN x.tarif > 0  THEN x.value ELSE x.value || ' (BELUM ADA TARIF)' END) AS value FROM ($q) x WHERE 1=1 --COALESCE(x.tarif,0) > 0 
            ORDER BY x.value";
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
              , severity, nature_of_reaction, palid,*
            FROM patient_alergi 
            WHERE pid = $pid AND data <> 'Other : Tidak Ada Alergi'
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

      foreach ($data as &$entry) {
        $dataSnomed = json_decode($entry['notes'], true);

        // Update the entry with data from the decoded 'notes'
        $entry['code_alergi'] = isset($dataSnomed['code_alergi']) ? $dataSnomed['code_alergi'] : '-';
        $entry['nama_alergi'] = isset($dataSnomed['nama_alergi']) ? $dataSnomed['nama_alergi'] : '-';
        $entry['notes_alergi'] = isset($dataSnomed['notes_alergi']) ? $dataSnomed['notes_alergi'] : '-';
        $entry['category'] = isset($dataSnomed['category']) ? $dataSnomed['category'] : '';
        $entry['reaction'] = isset($dataSnomed['reaction']) ? $dataSnomed['reaction'] : '-';
        $entry['reaksi_alergi_lain'] = isset($dataSnomed['reaksi_alergi_lain']) ? $dataSnomed['reaksi_alergi_lain'] : '-';
        $entry['ket_alergi_lain'] = isset($dataSnomed['ket_alergi_lain']) ? $dataSnomed['ket_alergi_lain'] : '-';
        $entry['severity'] = isset($dataSnomed['severity']) ? $dataSnomed['severity'] : '-';
        $entry['clinical'] = isset($dataSnomed['clinical']) ? $dataSnomed['clinical'] : '-';
        $entry['verif_stat'] = isset($dataSnomed['verif_stat']) ? $dataSnomed['verif_stat'] : '-';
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

    function sub_getKeluhanUtama($base) 
    {
      $regpid    = @intval($this->get_var('regpid',0));

      $q = "SELECT COALESCE(keluhan_utama,'-') AS keluhan_utama
            FROM regpatient
            WHERE regpid = $regpid";

      $r = $base->dbQuery($q);

      die(json_encode(array('success'=>true, 'data'=>$r->fields['keluhan_utama'])));
    }

    function sub_getDataVitalSigns($base)
    {
      $pid    = @intval($this->get_var('pid'));
      $limit  = $this->get_var('limit',18);
      $is_gabung = $this->get_var('is_gabung');

      $regpid    = @intval($this->get_var('regpid',0));
      $pvsid = @intval($this->get_var('pvsid', 0, 'int'));

      //if ( !$pid ) die(json_encode(array('success'=>false,'msg'=>'pid kosong')));

      if ( !$pid && !$regpid) die(json_encode(array('success'=>false,'msg'=>'pid / regpid kosong')));

      $sql_filter = "";

      #if($pid) $sql_filter .= " AND pid = $pid  ";

      #if($regpid) $sql_filter .= " AND regpid = $regpid  ";

      $sql = "SELECT referral_registration FROM regpatient WHERE regpid = ?";
      $rujukan_regpid = intval($base->db->Getone($sql, array($regpid)));

      $hasTTV = $base->dbGetOne("SELECT TRUE FROM patient_vital_signs WHERE regpid = {$regpid}") ?: false;

      $additionalWhereQuery = '';
      if ($hasTTV && $is_gabung == 't')
        $additionalWhereQuery .= " AND regpid IN ($regpid, $rujukan_regpid) ";
      else if ($hasTTV)
        $additionalWhereQuery .= " AND regpid = $regpid ";

      if ($pvsid) {
        $additionalWhereQuery .= " AND pvsid = {$pvsid} ";
      }

      $q = "SELECT bp, bp_diastolik, rr, pr, temperature, weight, height, bmi, TO_CHAR(entry_time, 'DD Mon YYYY HH24:MI') as tgl, TO_CHAR(entry_time, 'DD-MM-YYYY') as entry_time, pvsid as id,
              gcse, gcsm, gcsv, gcs, pain_level, map, COALESCE(keluhan_utama,'-') AS keluhan_utama, structure, bp_interpretation, bp_diastolik_interpretation, pr_interpretation,
              rr_interpretation, temperature_interpretation, oxygen_saturation, oxygen_saturation_interpretation, bmi_interpretation, bmi_interpretation_code, head_circumference,
              arm_circumference, waist_circumference, hip_circumference, gcs_interpretation, person.name_real as entry_user
            FROM patient_vital_signs
            LEFT JOIN person ON person.pid = patient_vital_signs.entry_by
            WHERE patient_vital_signs.pid = {$pid} $additionalWhereQuery
            ORDER BY patient_vital_signs.entry_time DESC --LIMIT $limit"; //[TID: 57187] TAMBAHIN MAP

      $r = $base->dbQuery($q);

      //if ( $r->EOF )
      //  die(json_encode(array('success'=>false, 'msg'=>'tidak ada data')));

      $data = array(
        'hasTTV' => $hasTTV,
        'ttv' => array(),
      );

      while( !$r->EOF )
      {
        $data[] = $r->fields;
        $data['ttv'][] = $r->fields;
        $r->moveNext();
      }

      die(json_encode(array('success'=>true, 'data'=>$data)));
    }

    function sub_getDataImgTemps($base)/*{{{*/
    {
       $regpid = $this->get_var('regpid');

       //$img = $base->dbGetone("SELECT other_notes FROM temp_soap_data WHERE tipe='img' AND regpid = '".$regpid."'");

			 $sql_img = "SELECT tsdid, other_notes, tipe FROM temp_soap_data WHERE tipe IN ('img', 'desc_img') AND regpid = '".$regpid."'";
       $rs = $base->dbQuery($sql_img);
       $img = "";
       while (!$rs->EOF) {

          $img_id = $rs->fields['tsdid'];
          $img_src = $rs->fields['other_notes'];

					$img .= "<div class='div-border padding-5 margin-10v'>
                      <a id='del_img' class='btn btn-danger pull-right' data-img-id='$img_id'>
                        <i class='fa fa-times fa-fw'></i>
                      </a>
                      <img src='$img_src' class='img-responsive'>
                  </div>";
       
        $rs->moveNext();
       }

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

      $pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");
      $from = $this->get_var('from','','txt');
      $keluhan_utama = $this->get_var('keluhan_utama','','txt');
      $bp = $this->get_var('bp','','txt');
      $bp_diastolik = $this->get_var('bp_diastolik','','txt');
      $structure = $this->get_var('structure', '', 'txt');
      $map = $this->get_var('map','','txt'); //[TID: 57187]
      $bp_interpretation = $this->get_var('bp_interpretation');
      $bp_diastolik_interpretation = $this->get_var('bp_diastolik_interpretation');
      $pr = $this->get_var('pr','','txt');
      $pr_interpretation = $this->get_var('pr_interpretation','','txt');
      $rr = $this->get_var('rr','','txt');
      $rr_interpretation = $this->get_var('rr_interpretation','','txt');
      $temperature = $this->get_var('temperature','','txt');
      $temperature_interpretation = $this->get_var('temperature_interpretation','','txt');
      $oxygen_saturation = $this->get_var('oxygen_saturation', '', 'txt');
      $oxygen_saturation_interpretation = $this->get_var('oxygen_saturation_interpretation', '', 'txt');
      $weight = $this->get_var('weight','','txt');
      $height = $this->get_var('height','','txt');
      $bmi = $this->get_var('bmi','','txt');
      $bmi_interpretation = $this->get_var('bmi_interpretation','','txt');
      // FT-234460-Melakukan_penyesuaian_terhadap_Composition_SATUSEHAT[AI] START
      $bmi_interpretation_code = $this->get_var('bmi_interpretation_code','','txt');
      // FT-234460-Melakukan_penyesuaian_terhadap_Composition_SATUSEHAT[AI] END
      $head_circumference = $this->get_var('head_circumference', 0, 'int');
      $head_circumference = $head_circumference < 1 ? 'NULL' : $head_circumference;
      $arm_circumference = $this->get_var('arm_circumference', 0, 'int');
      $arm_circumference = $arm_circumference < 1 ? 'NULL' : $arm_circumference;
      $waist_circumference = $this->get_var('waist_circumference', 0, 'int');
      $waist_circumference = $waist_circumference < 1 ? 'NULL' : $waist_circumference;
      $hip_circumference = $this->get_var('hip_circumference', 0, 'int');
      $hip_circumference = $hip_circumference < 1 ? 'NULL' : $hip_circumference;
      $gcse = $this->get_var('gcse','','txt');
      $gcsv = $this->get_var('gcsv','','txt');
      $gcsm = $this->get_var('gcsm','','txt');
      $gcs = $this->get_var('gcs','','txt');
      $gcs_interpretation = $this->get_var('gcs_interpretation','','txt');
      $pain_level = $this->get_var('pain_level','','txt');
      $entry_time = $this->get_var('entry_time','','txt');
      $entry_by = $this->S['userdata']->pid;
			//$map_interpretation = $this->get_var('map_interpretation');
      

			if ($entry_time !== '') {
        $entry_time = "'$entry_time'";
      } else {
        $entry_time = "current_timestamp";
      }

      # dikomen soalnya inputnya sudah menggunakan Kg
      # if ( intval($weight) > 0 )
      #  $weight = $weight / 1000;

      $base->db->beginTrans();

      if($from=='nurse_worklist') 
      {
        $q = "UPDATE regpatient
              SET keluhan_utama = '$keluhan_utama'
              WHERE regpid = ".$regpid;
        $ok = $base->dbQuery($q);
      }

			// TID 129025 add spo2
      $q = "INSERT INTO patient_vital_signs(pid, regpid, bp, bp_diastolik, rr, pr, temperature, weight, height, bmi,
              entry_by, gcse, gcsm, gcsv, gcs, pain_level, map, keluhan_utama, structure, bp_interpretation, bp_diastolik_interpretation, pr_interpretation,
              rr_interpretation, temperature_interpretation, oxygen_saturation, oxygen_saturation_interpretation, bmi_interpretation, bmi_interpretation_code,
              head_circumference, arm_circumference, waist_circumference, hip_circumference, gcs_interpretation, entry_time)
            VALUES
              ($pid, $regpid, '$bp', '$bp_diastolik', '$rr', '$pr', '$temperature', '$weight', '$height', '$bmi',
              $entry_by, '$gcse', '$gcsm', '$gcsv', '$gcs', '$pain_level', '$map', '$keluhan_utama',
              '$structure', '$bp_interpretation', '$bp_diastolik_interpretation', '$pr_interpretation', '$rr_interpretation', '$temperature_interpretation',
              $oxygen_saturation, '$oxygen_saturation_interpretation', '$bmi_interpretation', '$bmi_interpretation_code', $head_circumference, $arm_circumference,
              $waist_circumference, $hip_circumference, '$gcs_interpretation', $entry_time)";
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

      $mdl  = $this->get_var('mdl',''); # myTask : ICD 9 CM di Laporan Operasi

      if ( !$regpid ) die(json_encode(array('success'=>false,'msg'=>'regpid kosong')));

      # myTask : ICD 9 CM di Laporan Operasi
      if ( $mdl == 'ICD9' )
      {
        $q = "SELECT a.picd9 as paid, b.code || ' - ' || b.str as nama, 'f' as is_utama
                    , c.pid, c.no_reg as regnum, c.regpid, b.aui as id
              FROM patient_icd9 a 
                  INNER JOIN icd9_rel b ON b.aui = a.aui
                  INNER JOIN regpatient c ON c.regpid=a.regpid
              WHERE a.regpid = $regpid
              ORDER BY b.code, b.str";
      }
      else
      {
        $q = "SELECT b.kode || ' ' || b.nama as nama, CASE WHEN a.is_utama = 't' THEN 'Utama' ELSE 'Tambahan' END as is_utama,b.icdid as id, a.paid 
              FROM patient_icd a INNER JOIN icd10 b ON b.icdid = a.icdid
              WHERE a.regpid = $regpid 
              ORDER BY a.is_utama DESC";
      }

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

      $mdl = $this->get_var('mdl',''); # myTask : ICD 9 CM di Laporan Operasi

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

      # myTask : ICD 9 CM di Laporan Operasi
      $did = false;
      if ( $mdl == 'ICD9' )
      {
        $did = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = $regpid");
      }

      foreach ($ids as $id)
      {
        $is_utama = $Utamas[$id];

        if ( $mdl == 'ICD9' )
        {
          $q = "INSERT INTO patient_icd9 (pid,regpid,did,aui) VALUES ({$pid},{$regpid},{$did},'{$id}')";
        }
        else
        {
          $q = "INSERT INTO patient_icd(regpid, icdid, is_utama, create_time, create_id, umur, umur_bln, umur_hari) 
                                 VALUES($regpid, $id, '$is_utama', 'NOW()', $user, $umur, $umur_bln, $umur_hari)";
        }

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

     function sub_deleteDataTempFromTable($base)/*{{{*/
    {
        $id = $this->get_var('data_id');
        $regpid = $this->get_var('regpid');
        $tipe = $this->get_var('tipe');


        $sql = "DELETE FROM temp_soap_data WHERE regpid = '".$regpid."' and data_id = '".$id."' AND tipe='".$tipe."'";
        $ok  = $base->dbquery($sql);

    }/*}}}*/

    function sub_apiSaveKonsulSingle($base, $regpid, $tipe, $tgl_konsul, $dsid, $d_perujuk, $catatan, $is_rujuk = false)
    {
      # $base->db->debug = true;

      if ( !$regpid ) die(json_encode(array('success'=>false, 'msg'=>'regpid kosong')));

      $pid = @intval($base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid"));

      # cek doble registrasi yang sudah ke rawat inap
      $sql_ri = $base->dbGetOne("SELECT 'ada' FROM regpatient WHERE pid = ".$pid." AND current_dept_nr='5' AND is_discharged='f' ORDER BY reg_date DESC limit 1");
      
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

      $today = date('d-m-Y');
      
      $tgl_konsul_date = date('d-m-Y', strtotime($tgl_konsul));

      $ok = true;
      
      $sql_info = "SELECT * FROM regpatient WHERE regpid = $regpid";
      $rs_info  = $base->dbquery($sql_info);

      if ( $tgl_konsul_date == $today )
      {      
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
        // FT-226854-Melakukan_penyesuaian_terhadap_TPA_atas_beberapa_kondisi[AI] START
        $record['coorperate_id']              = $rs_info->fields['coorperate_id'];
        // FT-226854-Melakukan_penyesuaian_terhadap_TPA_atas_beberapa_kondisi[AI] END
        $record['reg_date']                   = "now()";
        $record['kartu_pasien']               = 'f';
        $record['bebas_biaya_reg']            = 't';
        $record['surat_rujukan']              = 'f';
        $record['catatan_tambahan']           = $catatan;
	$record['referral_registration']      = $regpid;
        $record['is_rujuk'] = $is_rujuk;

        $lock_sql = "SELECT * FROM regpatient_sequence WHERE doc_id = $doctor_id AND dsid = $dsid AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = DATE(NOW()) FOR UPDATE";
        $base->dbQuery($lock_sql);

        //B: Cek antrian perjanjian dan registrasi dari perjanjian
        $no_urut_sequence = $base->dbGetOne("SELECT MAX(urutan) FROM regpatient_sequence
                        WHERE dsid = $dsid AND date(reg_date) =date(now())
                        AND urutan NOT IN
                        (
                            SELECT coalesce(urutan,0) as urutan FROM perjanjian_for_backup
                            WHERE dsid = $dsid AND date(tgl_janji) =date(now())
                            AND regpid IS NOT NULL
                            UNION ALL
                            SELECT coalesce(urutan,0) as urutan FROM perjanjian WHERE dsid = $dsid AND date(tgl_janji) =date(now())
        )");

        $ls_ant_janji = $base->dbQuery("SELECT xx.urutan FROM (
                                            SELECT coalesce(urutan,0) as urutan FROM perjanjian_for_backup WHERE dsid = $dsid
                                            AND regpid IS NOT NULL AND date(tgl_janji) =date(now())
                                            UNION ALL
                                            SELECT coalesce(urutan,0) as urutan FROM perjanjian WHERE dsid = $dsid AND date(tgl_janji) =date(now())
                                    ) xx ORDER BY xx.urutan");

        $tgl_perjanjian = date('d-m-Y');

        $arr_tgl_perjanjian = explode('-', $tgl_perjanjian);

        $year=$arr_tgl_perjanjian[2];
        $month=$arr_tgl_perjanjian[1];
        $day=$arr_tgl_perjanjian[0];

        $tstamp = mktime(date('G'),0,0,$month,$day,$year);
        $dates = getdate($tstamp);
        $numday = $dates['wday'];

        $sql_jadwal = "SELECT   a.name_real,b.*
        FROM    person a, doctor_schedule b
        WHERE   a.pid=b.pid
                        AND b.weekday=".$numday."
                        AND b.dsid=".$dsid;

        $rs_jadwal  = $base->dbQuery($sql_jadwal);
        if($rs_jadwal->EOF)
        {
                $pasien['status'] = 0;
                myprint_r($pasien);
        }
        else
        {
                $per_duration = $rs_jadwal->fields['spare_time'];
	                $shour = $rs_jadwal->fields['start_hour'];
                $ehour = $rs_jadwal->fields['end_hour'];
                $sminu = $rs_jadwal->fields['start_minute'];
                $eminu = $rs_jadwal->fields['end_minute'];
                $start_time = mktime($shour,$sminu,0,$month,$day,$year);
                $finish_time = mktime($ehour,$eminu,0,$month,$day,$year);
                //$end_day = mktime(23,50,0,$month,$day,$year);
                $end_day = mktime($rs->fields['end_hour']+1,$rs->fields['end_minute'],0,$month,$day,$year);
                if($per_duration == '' || $per_duration < 1) $per_duration = 10;

                $minute = $sminu;
                $add_minute = 0;
                $next_time = 0;
                $no = 0;

                while($next_time < $finish_time)
                {
                        $pasien = array();
                        $add_minute += $per_duration;
                        $next_time = mktime($shour,$minute+$add_minute,0,$month,$day,$year);
                        $until_time = mktime($shour,$minute+$add_minute+$per_duration,0-1,$month,$day,$year);
                        $timeToAssign = getdate($next_time);
                        $jamToPrint = date('H:i',$next_time);

//                                      $add_minute += $per_duration;

                        $data_slot[] = $no."_".$jamToPrint;

                        $no++;
                }
        }

        $temp_urutan = $no_urut_sequence+1;
                if(!$ls_ant_janji->EOF){
            while(!$ls_ant_janji->EOF){
                    $rs_ls_ant_janji[] = $ls_ant_janji->fields['urutan'];
                    $ls_ant_janji->moveNext();
            }

            foreach($rs_ls_ant_janji as $k => $v){
                    if($temp_urutan == $v){
                            $temp_urutan++;
                    }
            }
	            $urutan = $temp_urutan;
        }else{
            $urutan = $temp_urutan;
        }
//E: Cek antrian perjanjian dan registrasi dari perjanjian	

        $record['urutan']           = $urutan;
        $record['no_urut']          = $urutan;
        $record['status']           = $urutan;    
        $record['waktu_periksa']    = $que['waktu_periksa'];

        $base->kcfg['soft_error'] = true;

        $sql = "SELECT * FROM regpatient WHERE regpid=-1";
        $rs  = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$record);
        $ok  = $base->dbQuery($sql);

        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>$base->db->errormsg())));
        }
      }
      else
      {

        if ($pid != '')
        {
          $did = $base->dbGetOne("SELECT did FROM doctor_schedule WHERE dsid = $dsid");
          $cek_janji = $base->dbQuery("SELECT a.pid, a.nama, get_name(a.doctor_id) as dokter,
                                          get_department_name(a.did) as dept, a.tgl_janji,
                                          a.tipe_janji,a.hbid
                                        FROM perjanjian a 
                                        WHERE a.pid=$pid and did=$did
                                           AND date(a.tgl_janji) = date('$tgl_konsul')
                                        ORDER BY a.tgl_janji DESC LIMIT 1");
          if ( !$cek_janji->EOF )
          {
            $msg = 'Pasien '.$cek_janji->fields['nama'].' sudah melakukan perjanjian rawat jalan ke '.$cek_janji->fields['dept']. ' untuk tanggal '.$tgl_konsul;
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>$msg)));
          }
        }

        $p_info = $base->dbQuery("SELECT * FROM person WHERE pid = $pid");

        /* s: que reg */   
        $que = $this->_quereg($base, $dsid, date('d', strtotime($tgl_konsul)), date('m', strtotime($tgl_konsul)), date('Y', strtotime($tgl_konsul)), 't', 0);
        $urutan = $que['quereg'];
        /* e : que reg */

        if($is_rujuk == true){
          $notes = 'Rujuk Internal - ' . $this->S['userdata']->real_name;
        }else{
          $notes = 'Konsul Internal - ' . $this->S['userdata']->real_name;
        }

        $record['peid']             = $base->dbGetOne("SELECT NEXTVAL('perjanjian_peid_seq')");
        $record['pid']              = $pid;
        $record['nama']             = $p_info->fields['name_real'];
        $record['alamat']           = $p_info->fields['addr_str1'];
        $record['telp_kantor']      = $p_info->fields['office_ph_nr'];
        $record['birth_place']      = $p_info->fields['birth_place'];
        $record['date_birth']       = $p_info->fields['date_birth'];
        $record['nama_kantor']      = $p_info->fields['nopeg'];
        $record['did']              = $base->dbGetOne("SELECT did FROM doctor_schedule WHERE dsid = $dsid");
        $record['doctor_id']        = $base->dbGetOne("SELECT pid FROM doctor_schedule WHERE dsid = $dsid");
        $record['telp']             = $p_info->fields['ph_nr'];
        $record['create_id']        = $this->S['userdata']->pid;
        $record['dsid']             = $dsid;
        $record['sex']              = $p_info->fields['sex'];
        $record['notes']            = $notes;
        $record['urutan']           = $urutan;
        $record['tipe_janji']       = 0;
        $record['tgl_janji']        = $tgl_konsul;
	$record['catatan_tambahan'] = $catatan;
	$record['regpid']	    = $regpid;
        $record['is_rujuk'] = $is_rujuk;
        $record['ifirm_id']         = $rs_info->fields['ifirm_id'];
        $base->kcfg['soft_error'] = true;
        
        $sql  = "SELECT * FROM perjanjian WHERE 1 = 2";
        $rs   = $base->dbquery($sql);
        $sqli = $base->db->getInsertSQL($rs,$record);
        $ok   = $base->dbQuery($sqli);

        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>$base->db->errormsg())));
        }
      }

      return $ok;
    }

    function sub_apiSaveKonsulNew($base)
    {
      $base->db->debug = true;

      $regpid     = @intval($this->get_var('regpid'));

      if ( !$regpid ) die(json_encode(array('success'=>false, 'msg'=>'regpid kosong')));

      $tipe       = $this->get_var('tipe_regis');
      $tgl_konsul = $this->get_var('tgl_konsul', date('d-m-Y'));
      $dsid       = $this->get_var('konsul_dsid');
      $d_perujuk  = $this->get_var('diagnosa_perujuk');
      $catatan    = $this->get_var('catatan','');
      $konsul_now = $this->get_var('konsul_now','');
      $pid        = @intval($base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid"));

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

      $sqli = array();

      foreach ($dsid as $k => $v)
      {
        $record = array();

        if ( $konsul_now === true )
        {

          $doctor_id  = $base->dbGetOne("SELECT pid FROM doctor_schedule WHERE dsid = $v");
          $newregpid  = $base->dbGetOne("SELECT NEXTVAL('regpatient_regpid_seq')");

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
          $record['dsid']                       = $v;
          $record['referrer_name']              = $ref_name;
          $record['referrer_individu_perujuk']  = $ref_ind_per;
          $record['referrer_address']           = $ref_addr;
          $record['referrer_internal_dr']       = $ref_int_dr;
          $record['reg_procedure']              = 'Unit Rawat Jalan';
          $record['referrer_dr']                = $ref_dr;
          $record['rdid']                       = $rdid;
          $record['current_dept_nr']            = $base->dbGetOne("SELECT did FROM doctor_schedule WHERE dsid = $v");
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
          // FT-226854-Melakukan_penyesuaian_terhadap_TPA_atas_beberapa_kondisi[AI] START
          $record['coorperate_id']              = $rs_info->fields['coorperate_id'];
          // FT-226854-Melakukan_penyesuaian_terhadap_TPA_atas_beberapa_kondisi[AI] END
          $record['reg_date']                   = "now()";
          $record['kartu_pasien']               = 'f';
          $record['bebas_biaya_reg']            = 't';
          $record['surat_rujukan']              = 'f';
          $record['catatan_tambahan']           = $catatan;

          $lock_sql = "SELECT * FROM regpatient_sequence WHERE doc_id = $doctor_id AND dsid = $v AND is_perjanjian IN ('f','t') AND DATE(reg_date_orig) = DATE(NOW()) FOR UPDATE";
          $base->dbQuery($lock_sql);

          /* s: que reg */   
          $que = $this->_quereg($base, $v, date('d'), date('m'), date('Y'), 'f', 0);
          $urutan = $que['quereg'];
          /* e : que reg */

          $record['urutan']           = $urutan;
          $record['no_urut']          = $urutan;
          $record['status']           = $urutan;    
          $record['waktu_periksa']    = $que['waktu_periksa'];
              
          $sql = "SELECT * FROM regpatient WHERE regpid=-1";
          $rs  = $base->dbquery($sql);
          $sqli[] = $base->db->getInsertSQL($rs,$record);
        }
        else
        {
          $p_info = $base->dbQuery("SELECT * FROM person WHERE pid = $pid");

          /* s: que reg */   
          $que = $this->_quereg($base, $v, date('d'), date('m'), date('Y'), 't', 0);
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
          $record['did']            = $base->dbGetOne("SELECT did FROM doctor_schedule WHERE dsid = $v");
          $record['doctor_id']      = $base->dbGetOne("SELECT pid FROM doctor_schedule WHERE dsid = $v");
          $record['telp']           = $p_info->fields['ph_nr'];
          $record['create_id']      = $this->S['userdata']->pid;
          $record['dsid']           = $v;
          $record['sex']            = $p_info->fields['sex'];
          $record['notes']          = 'Pasien Kontrol Dari Tanggal : ' . $tgl_konsul . ', ' . $d_perujuk;
          $record['urutan']         = $urutan;
          $record['tipe_janji']     = 0;
          $record['tgl_janji']      = $tgl_konsul;
          $record['catatan_tambahan']      = $catatan;

          $sql  = "SELECT * FROM perjanjian WHERE 1 = 2";
          $rs   = $base->dbquery($sql);
          $sqli[] = $base->db->getInsertSQL($rs,$record);
        }
      }

      $base->db->beginTrans();

      foreach ($sqli as $k => $v)
      {
        $ok = $base->dbQuery($v);

        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Data kontrol pasien berhasil disimpan ' . $base->db->errormsg())));
          break;
        }
      }

      if ( $base->db->debug )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'DEBUG')));
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'Konsul pasien berhasil disimpan')));
    }

    function sub_apiSaveKonsulTemp($base)
    {
      // $base->db->debug = true;

      $regpid     = @intval($this->get_var('regpid'));

      if ( !$regpid ) die(json_encode(array('success'=>false, 'msg'=>'regpid kosong')));

      $tipe_konsul = $this->get_var('tipe_regis');
      $tgl_konsul = $this->get_var('tgl_konsul', date('d-m-Y'));
      $dsid       = $this->get_var('konsul_dsid');
      $d_perujuk  = $this->get_var('diagnosa_perujuk');
      $d_ft  = $this->get_var('diagnosa_ft');
      $catatan    = $this->get_var('catatan','');
      $konsul_now = $this->get_var('konsul_now','');
      $pid        = @intval($base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid"));
      $user       = $_SESSION['userdata']->pid;
      $inp        = $this->get_var('inp');

      # cek doble registrasi yang sudah ke rawat inap
      if ( $inp != t )
      {
        $sql_ri = $base->dbGetOne("SELECT 'ada' FROM regpatient WHERE pid=".$pid." AND current_dept_nr='5' AND is_discharged='f' ORDER BY reg_date DESC limit 1");
      
        if ( $sql_ri != '' )
          die(json_encode(array('success'=>false, 'msg'=>'Pasien telah terdaftar di rawat inap')));
      }

      $base->db->beginTrans();

      $ok = $base->dbQUery("DELETE FROM temp_soap_data WHERE LOWER(tipe) = 'konsul' AND user_id = $user AND regpid = $regpid");

      if ( !$ok )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>"Warning \n" . $base->db->errormsg())));
        break;
      }

      if ( $inp == 't' )
      {

        if ($tipe_konsul == 'konsul_1x') $type_konsul = "Konsul 1x";
				elseif ($tipe_konsul == 'konsul_igd') $type_konsul = "Konsul IGD";
        elseif ($tipe_konsul == 'raber') $type_konsul = "Rawat Bersama";
        elseif ($tipe_konsul == 'alih_rawat') $type_konsul = "Alih Rawat"; 
        elseif ($tipe_konsul == 'dokter_pengganti') $type_konsul = "Dokter Pengganti"; 

        # myTask : multi konsul dokter
        foreach ($dsid as $k => $v)
        {
          $rec = array();

          $rec['tipe']        = 'KONSUL';
          $rec['regpid']      = $regpid;
          $rec['data_id']     = $v; # myTask : multi konsul dokter, dan query dibawah ganti dari $dsid jadi $v
          $rec['data_text']   = "Tipe. Konsul : ".$type_konsul."\n" .$base->dbGetOne("SELECT get_name(pid) FROM person WHERE pid = $v") . " \n Tgl. Konsul : " . $tgl_konsul . " \n Catatan : " . $catatan;
          $rec['other_notes'] = $d_perujuk;
          $rec['notes']       = $catatan;
          $rec['tipe_konsul'] = $tipe_konsul;
          $rec['tgl_konsul']  = 'now()';
          $rec['user_id']     = $user;
          $rec['grup']        = 'planning';
          $rec['notes_freetext'] = $d_ft;

          $rs   = $base->dbQuery("SELECT * FROM temp_soap_data WHERE 1 = 2");
          $sqli = $base->db->getInsertSQL($rs, $rec);
          $ok   = $base->dbQuery($sqli);

          if ( !$ok )
          {
            $errormsg = $base->db->errormsg();
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'Data konsul pasien gagal disimpan ' . $errormsg)));
            break;
          } 
        }
      }
      else
      {
        foreach ($dsid as $k => $v)
        {
          $data_doc = $base->dbQuery("SELECT get_name(pid) as nama_dokter, b.name_formal
                                      FROM doctor_schedule a
                                      JOIN department b ON a.did = b.did
                                      WHERE dsid = $v");

          $rec = array();

          if($tipe_konsul == 'rujuk_internal'){
            $is_rujuk = 'true';
          }else{
            $is_rujuk = 'false';
          }

          $rec['tipe']        = 'KONSUL';
          $rec['regpid']      = $regpid;
          $rec['data_id']     = $v;
          $rec['data_text']   = $data_doc->fields['name_formal'] . "\n". $data_doc->fields['nama_dokter'] . " \n Tgl. Konsul : " . $tgl_konsul . " \n Catatan : " . $catatan;
          $rec['other_notes'] = $d_perujuk;
          $rec['notes']       = $catatan;
          $rec['tipe_konsul'] = $tipe_konsul;
          $rec['tgl_konsul']  = $tgl_konsul;
          $rec['user_id']     = $user;
          $rec['grup']        = 'planning';
          $rec['other_data'] = $is_rujuk;
          $rec['notes_freetext'] = $d_ft;

          $rs   = $base->dbQuery("SELECT * FROM temp_soap_data WHERE 1 = 2");
          $sqli = $base->db->getInsertSQL($rs, $rec);
          $ok   = $base->dbQuery($sqli);

          if ( !$ok )
          {
            $errormsg = $base->db->errormsg();
            $base->db->rollBackTrans();
            die(json_encode(array('success'=>false, 'msg'=>'Data konsul pasien gagal disimpan ' . $errormsg)));
            break;
          }
        }
      }

      $checksum = uniqid('',true);

      $cek = $base->dbGetOne("SELECT data_text FROM temp_soap_data WHERE regpid = $regpid AND user_id = $user AND LOWER(tipe) = 'checksum'");

      if ( $cek )
      {
        $ok = $base->dbQuery("UPDATE temp_soap_data SET data_text = '$checksum', other_notes = 'konsul' 
                              WHERE LOWER(tipe) = 'checksum' AND regpid = $regpid AND user_id = $user");
        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Update CHECKSUM')));
        }
      }
      else
      {
        $q_i = "INSERT INTO temp_soap_data(regpid, tipe, data_text, other_notes, user_id, entry_time) 
                                    VALUES($regpid, 'checksum', '$checksum', 'konsul', $user, 'NOW()')";
        $ok = $base->dbQuery($q_i);
        if ( !$ok )
        {
          $base->db->rollBackTrans();
          die(json_encode(array('success'=>false, 'msg'=>'Kesalahan Insert CHECKSUM')));
        }
      }

      if ( $base->db->debug )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'DEBUG')));
      }

      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'Konsul pasien berhasil disimpan', 'checksum'=>$checksum)));
    }

    function sub_apiGetParamOperation ($base)
    {
      // validate_token();

      # $base->db->debug = true;

      $param = strtolower($this->get_var('param'));
      $regpid = @intval($this->get_var('regpid'));
      $fgid     = $this->get_patient_fgid($base, $regpid);

      # myTask : penunjang lainnya
      $type = $this->get_var('type','Operation');
      $osjid = $base->dbGetOne("SELECT osjid FROM or_sub_jenis WHERE code = '$type'");
      $addJoin = '';
      if ( $osjid ) {
        $addJoin = " JOIN or_jenis b ON a.orjid = b.orjid AND b.osjid = $osjid ";
      }

			// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
//			if ($fgid == 3) $addsql .= " AND LOWER(a.tdkname) LIKE '%inhealth%'";
//			else $addsql .= " AND LOWER(a.tdkname) NOT LIKE '%inhealth%'";

      /*$q = "SELECT a.otdkid AS id, a.tdkname AS value
            FROM or_tindakan a
              {$addJoin} -- myTask : penunjang lainnya
            WHERE a.is_active = 't' AND LOWER(a.tdkname) LIKE LOWER('%$param%')
            ORDER BY a.tdkname";*/
        $q = "SELECT or_jenis.nama as jenis_operasi--, or_type.ortype_name as tipe_operasi
              , a.otdkid AS id, a.tdkname AS value
            FROM or_tindakan a
            -- LEFT JOIN or_type ON (or_type.otid = a.otid)
            LEFT JOIN or_jenis ON (or_jenis.orjid = a.orjid)
              {$addJoin} -- myTask : penunjang lainnya
            WHERE a.is_active = 't' AND LOWER(a.tdkname) LIKE LOWER('%$param%') {$addsql}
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


    //sfii
    function sub_diagnosa_gizi($base){
      // $base->db->debug = true;
      $tpl = $base->_get_tpl('modules/patient/patient_diagnosa_gizi.html');
      $tpl->defineDynamicBlock('row');
      $from = $this->get_var('from');
      $val = $this->get_var('val');
      $rval = str_replace(";", "','", $val);
      $diag = substr($rval, 0, -3);
      if ($from == 'diag') {
          #$rs     = $base->dbQUery("select * from gizi_terminologi_diagnosis_gizi_master where kode IN ('$diag') order by kode asc");
          $rs     = $base->dbQuery("SELECT * FROM gizi_terminologi_diagnosis_gizi_master ORDER BY kode");
      }else{
          $rs     = $base->dbQUery("select * from gizi_master where tipe = '$from' order by domain asc");
      }
      while(!$rs->EOF)
      {
        if ($from == 'diag') {
                $id = $rs->fields['tdgid'];
        }else{
                $id = $rs->fields['gmid'];
        }
        if ($rs->fields['domain'] !=$domain){
          $tpl->assignDynamic('row',array(
                  'DOMAIN'                        => $rs->fields['domain'],
                  'KODE'                          => $rs->fields['kode'],
                  'DIAGNOSA'                      => $rs->fields['diagnosa'],
                  'HASIL'                         => $rs->fields['hasil'],
                  'GMID'                          => $id,
          ));

        }else{
          $tpl->assignDynamic('row',array(
                  'DOMAIN'                        => '',
                  'KODE'                          => $rs->fields['kode'],
                  'DIAGNOSA'                      => $rs->fields['diagnosa'],
                  'HASIL'                         => $rs->fields['hasil'],
                  'GMID'                          => $id,
          ));
        }

              $domain         =$rs->fields['domain'];
                              $tpl->parseConcatDynamic('row');
                              $rs->moveNext();
      }

      $tpl->Assign(array(
              'from'    => $this->get_var('from'),
              'diagnosa' => ($from == 'diag') ? "Terminologi Dagnosis Gizi" : "Diagnosis",
              'display' => ($from == 'diag') ? "none" : "",
              ));
      $tpl->echoParsedPage();


    }

    //sfii
    function sub_get_data_json($base){
      
      $adlid = $this->get_var('adlid');
      $sql = "select data_json from  askep_data_list where adlid =".$adlid;
      $r = $base->db->Execute($sql);
      $data = array();
      while( !$r->EOF )
      {
        $data[] = $r->fields['data_json'];
        $r->moveNext();
      }
      header("Content-type:application/json");
      die(json_encode($data));
    }

    function sub_apiGetIsKontras($base)
    {
      # $base->db->debug = true;
      $rsid = $this->get_var('rsid');
      $sql = "SELECT is_kontras FROM radiologi_setup WHERE rsid = {$rsid}";
      $is_kontras = $base->dbGetOne($sql);
      if($is_kontras=='t') {
        $rec['is_kontras'] = 't';
        $idlab = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='id_kontras_lab'");
        if($idlab=='') {
          $base->dbquery("INSERT INTO configs_rs (confname,data,description,data_type,cgid) VALUES ('id_kontras_lab', '2294,2976', 'Parameter Kontras. Order Laboratorium juga untuk parameter Ureum dan Creatinin !','varchar (ex. 2294,2976)', 2)");
          $idlab = '2294,2976';
        }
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
              WHERE b.is_active IS TRUE AND b.lpid IN ($idlab)
              ORDER BY COALESCE(a.lpgrname,'Undefined') || ' : ' || b.lpname";
        $q = "SELECT x.id, x.value FROM ($q) x WHERE COALESCE(x.tarif,0) > 0 ORDER BY x.value";
        $r = $base->dbquery($q);

        while(!$r->EOF) {
          $rec['rec'][] = $r->fields;
          $r->moveNext();
        }
      } else $rec['is_kontras'] = 'f';

      header("Content-type:application/json");
      die(json_encode($rec));
    }

    function sub_apiSaveKonsulRanapSoap($base, $regpid, $pid, $doc_id, $diagnosa, $konsul_note, $tipe)
    {
      if ( !$regpid ) { die(json_encode(array('success'=>false, 'msg'=>'Data regpid kosong'))); }
      if ( !$pid ) { die(json_encode(array('success'=>false, 'msg'=>'Data pid kosong'))); }
      if ( !$doc_id ) { die(json_encode(array('success'=>false, 'msg'=>'Data doc_id kosong'))); }
      if ( !$diagnosa ) { die(json_encode(array('success'=>false, 'msg'=>'Data diagnosa kosong'))); }
      if ( !$konsul_note ) { die(json_encode(array('success'=>false, 'msg'=>'Data konsul_note kosong'))); }

      $doc_dpjp = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");

      $rec = array();

      $rec['regpid']      = $regpid;
      $rec['pid']         = $pid;
      $rec['doctor_reg']  = $doc_dpjp;
      $rec['doctor_id']   = $doc_id;
      $rec['konsul_note'] = $konsul_note;
      $rec['konsul_date'] = 'NOW()';
      $rec['diagnosa']    = $diagnosa;
      $rec['type_konsul'] = $tipe;
      $rec['create_id']   = $_SESSION['userdata']->pid;
      $rec['create_time'] = 'NOW()';
      $rec['is_draft']    = 'f';

      if ($tipe == 'alih_rawat')
      {
        $rec['finish_by']   = $_SESSION['userdata']->pid;
        $rec['finish_time'] = 'NOW()';

        $update_dpjp = true;
        $dr_from = $this->_get_doctor_name($base, $doc_dpjp);
        $dr_to = $this->_get_doctor_name($base, $doc_id);
        // $alasan = "Konsul : Alih Rawat ".$dr_from." Ke ".$dr_to;
      }
      else $update_dpjp = false;


      $q  = "SELECT * FROM konsul_dokter WHERE 1 = 2";
      $r  = $base->dbQuery($q);
      $s  = $base->db->getInsertSQL($r,$rec);
      $ok = $base->dbQuery($s);

      if ($update_dpjp)
      {
        $sql = "UPDATE regpatient SET doctor_id = $doc_id WHERE regpid = ".$regpid;
        if ($ok) $ok = $base->dbquery($sql);

        $sql = "INSERT INTO history_edit_dpjp (regpid, dpjp_from, dpjp_to, alasan, create_id, modify_id)
                VALUES ($regpid, $doc_dpjp, $doc_id, '$konsul_note', {$_SESSION['userdata']->pid}, {$_SESSION['userdata']->pid})";
        if ($ok) $ok = $base->dbquery($sql);
      }


      return $ok;
    }

    function sub_apiSaveKonsulRanap($base)
    {
      $regpid       = $this->get_var('regpid');
      $pid          = $this->get_var('pid');
      $tipe         = $this->get_var('jenis_konsul');
      $doc_id       = $this->get_var('doc_id');
      $diagnosa     = $this->get_var('diagnosa');
      $konsul_note  = $this->get_var('konsul_note');
      $from         = $this->get_var('from', 'newsoap');

      if ( !$regpid ) { die(json_encode(array('success'=>false, 'msg'=>'Data regpid kosong'))); }
      if ( !$pid ) { die(json_encode(array('success'=>false, 'msg'=>'Data pid kosong'))); }
      if ( !$tipe ) { die(json_encode(array('success'=>false, 'msg'=>'Data tipe kosong'))); }
      if ( !$doc_id ) { die(json_encode(array('success'=>false, 'msg'=>'Data doc_id kosong'))); }
      if ( !$diagnosa ) { die(json_encode(array('success'=>false, 'msg'=>'Data diagnosa kosong'))); }
      if ( !$konsul_note ) { die(json_encode(array('success'=>false, 'msg'=>'Data konsul_note kosong'))); }

      $doc_dpjp = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");

      $rec = array();

      $rec['regpid']      = $regpid;
      $rec['pid']         = $pid;
      $rec['doctor_reg']  = $doc_dpjp;
      $rec['doctor_id']   = $doc_id;
      $rec['konsul_note'] = $konsul_note;
      $rec['konsul_date'] = 'NOW()';
      $rec['diagnosa']    = $diagnosa;
      $rec['type_konsul'] = $tipe;
      $rec['create_id']   = $_SESSION['userdata'];
      $rec['create_time'] = 'NOW()';
      $rec['is_draft']    = 'f';

      if ($tipe == 'alih_rawat')
      {
        $rec['finish_by']   = $_SESSION['userdata']->pid;
        $rec['finish_time'] = 'NOW()';

        $update_dpjp = true;
        $dr_from = $this->_get_doctor_name($base, $doc_dpjp);
        $dr_to = $this->_get_doctor_name($base, $doc_id);
        $alasan = "Konsul : Alih Rawat ".$dr_from." Ke ".$dr_to;
      }
      else $update_dpjp = false;

      $q  = "SELECT * FROM konsul_dokter WHERE 1 = 2";
      $r  = $base->dbQuery($q);
      $s  = $base->db->getInsertSQL($r,$rec);
      $ok = $base->dbQuery($s);

      $id = $base->dbGetOne("SELECT CURRVAL('konsul_dokter_kdid_seq')");

      if ($update_dpjp)
      {
        $sql = "UPDATE regpatient SET doctor_id = $doc_id WHERE regpid = ".$regpid;
        if ($ok) $ok = $base->dbquery($sql);

        $sql = "INSERT INTO history_edit_dpjp (regpid, dpjp_from, dpjp_to, alasan, create_id, modify_id)
                VALUES ($regpid, $doc_dpjp, $doc_id, '$alasan', {$_SESSION['userdata']->pid}, {$_SESSION['userdata']->pid})";
        if ($ok) $ok = $base->dbquery($sql);
      }

      if ( $ok )
        die(json_encode(array('success'=>true, 'id'=>$id)));
      else
        die(json_encode(array('success'=>false)));
    }

    function sub_apiCekTempData($base)
    {
      $user = $_SESSION['userdata']->pid;

      # cek data temporary SOAP
      # di tabel temp_soap_data
      # di tabel transaksi_daily > is_draft = 'f'
      # di tabel or_order_temp

      $r = $base->dbGetOne("SELECT COUNT(tsdid) FROM temp_soap_data WHERE user_id = $user");
      $r1 = $base->dbGetOne("SELECT COUNT(kode_trans) FROM transaksi_daily WHERE create_id = $user AND is_draft IS TRUE");
      $r2 = $base->dbGetOne("SELECT COUNT(ootid) FROM or_order_temp WHERE create_id = $user");
      $r3 = $base->dbGetOne("SELECT COUNT(obtid) FROM ob_order_temp WHERE create_id = $user");

      if ( $r > 0 || $r1 > 0 || $r2 > 0 || $r3 > 0) {
        die(json_encode(true));
      } else {
        die(json_encode(false));
      }
    }

    function sub_apiGetNeedAnastesi($base)
    {
      # $base->db->debug = true;
      $id = $this->get_var('id');

      $sql = "SELECT ptiid FROM poly_tdk_list WHERE ptiid_header = {$id}";
      $rs = $base->dbquery($sql);

      if(!$rs->EOF) $rec['need_anastesi'] = 't';
      else $rec['need_anastesi'] = 'f';

      header("Content-type:application/json");
      die(json_encode($rec));
    }

    function sub_apiGetTarifAnastesi($base)
    {
      $dr_anastesi = $this->get_var('regpid');
      $ptiid = $this->get_var('id');
      $ptiid_anastesi = $base->dbGetone("SELECT ptiid FROM poly_tdk_list WHERE ptiid_header = {$ptiid}");

      $regpid   = @intval($this->get_var('regpid'));
      $hcid     = $this->get_patient_hcid($base, $regpid);
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode_date  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

      $ttid_anastesi = $base->dbGetone("SELECT ttid FROM person WHERE pid = {$dr_anastesi}");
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

      if( ($tarif_pttid_anastesi == null) || ($tarif_pttid_anastesi < 1) ) $rec['tarif'] = 0;
      else $rec['tarif'] = $tarif_pttid_anastesi;
      

      header("Content-type:application/json");
      die(json_encode($rec));
    }

    function sub_delOrderICD10($base)
    {
      $paid = $this->get_var('paid');
      $delete_id = $this->S['userdata']->pid;
      $delete_notes = $this->get_var('delete_notes');

      $mdl = $this->get_var('mdl', ''); # myTask : ICD 9 CM di Laporan Operasi

      # $base->db->debug = true;
      $base->db->beginTrans();

      # myTask : ICD 9 CM di Laporan Operasi
      if ( $mdl == 'ICD9' )
      {
        $sqlu = "INSERT INTO patient_icd9_backup SELECT *, {$delete_id}, now(), '{$delete_notes}' FROM patient_icd9 WHERE picd9 = {$paid}";
        $ok = $base->dbquery($sqlu);

        $sqlu = "DELETE FROM patient_icd9 WHERE picd9 = $paid"; 
        $ok = $base->dbquery($sqlu);
      }
      else
      {
        $sqlu = "INSERT INTO patient_icd_b SELECT {$delete_id}, now(), '{$delete_notes}', * FROM patient_icd WHERE paid = {$paid}";
        $ok = $base->dbquery($sqlu);

        $sqlu = "DELETE FROM patient_icd WHERE paid=$paid"; 
        if($ok) $ok = $base->dbquery($sqlu);
      }

      if ( $base->db->debug )
      {
        $data['msg'] = 'DEVEL DEBUG';
        $data['status'] = '2';
        $base->db->rollBackTrans();        
      }

      if($ok) {
        $data['status'] = '1';
        $data['msg'] = 'Success.';
        $base->db->commitTrans();
      } else {
        $data['msg'] = 'Failed!';
        $data['status'] = '2';
        $base->db->rollBackTrans();
      }

      header("Content-type:application/json");
      die(json_encode($data));
    }

    function sub_apiIsBill($base)
    {
      $regpid = $this->get_var('regpid');
      $data['isbill'] = _getIsBill($base,$regpid);
      header("Content-type:application/json");
      die(json_encode($data)); 
    }

    function sub_cek_tarif_lab($base)
    {
      $lpid = $this->get_var('lpid');
      $regpid = $this->get_var('regpid');
      $hcid     = $this->get_patient_default_hcid($base, $regpid); # biar baca kondisi juga kalo ada kelas bayi ikut tarif ibu - isal (8 februari 2020)
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

      $q = "SELECT d.tarif 
                    FROM laboratory_tarif d 
                    WHERE d.lpid = ".$lpid." AND d.periode_start <= '$periode' AND d.is_active IS TRUE AND d.hcid = $hcid AND d.fgid = $fgid
                    ORDER BY d.periode_start DESC LIMIT 1";
      $r = $base->db->Execute($q);

      $data = array();

      //myprint_r($r->fields);
      if(!$r->EOF){

        while( !$r->EOF )
        {
          $data[] = $r->fields;
          $r->moveNext();
        }


      }else{
        $data[0]['0'] = 0;
        $data[0]['tarif'] = 0;
      }
//      myprint_r($data);

      //echo $data['tarif'];

      if ($this->get_var('q') == ''){

        die(json_encode($data));
      }
      else //versi lama
      {
        foreach ($data as $k=>$v) 
        {
          echo $v['tarif'] . "\n";  
          
        }
        exit;
      }
    }

    function sub_cek_tarif_rad($base)
    {
      $rsid = $this->get_var('rsid');
      $regpid = $this->get_var('regpid');
      $hcid     = $this->get_patient_default_hcid($base, $regpid); # biar baca kondisi juga kalo ada kelas bayi ikut tarif ibu - isal (8 februari 2020)
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

      $q = "SELECT d.tarif_khusus as tarif 
                    FROM radiologi_tarif d 
                    WHERE d.rsid = ".$rsid." AND d.hcid = $hcid AND d.fgid = $fgid AND d.periode_start <= '$periode' AND d.is_active IS TRUE 
                    ORDER BY d.periode_start DESC LIMIT 1";
      $r = $base->db->Execute($q);

      $data = array();

      if(!$r->EOF){

        while( !$r->EOF )
        {
          $data[] = $r->fields;
          $r->moveNext();
        }


      }else{
        $data[0]['0'] = 0;
        $data[0]['tarif'] = 0;
      }

      if ($this->get_var('q') == '')
        die(json_encode($data));
      else //versi lama
      {
        foreach ($data as $k=>$v) 
        {
          echo $v['tarif'] . "\n";  
          
        }
        exit;
      }
    }

    function sub_cek_tarif_rdt($base)
    {
      $rsid = $this->get_var('rsid');
      $regpid = $this->get_var('regpid');
      $hcid     = $this->get_patient_default_hcid($base, $regpid); # biar baca kondisi juga kalo ada kelas bayi ikut tarif ibu - isal (8 februari 2020)
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

      $q = "SELECT d.tarif_khusus as tarif 
                    FROM radio_therapy_tarif d 
                    WHERE d.rtsid = ".$rsid." AND d.hcid = $hcid AND d.fgid = $fgid AND d.periode_start <= '$periode' 
                    ORDER BY d.periode_start DESC LIMIT 1";
      $r = $base->db->Execute($q);

      $data = array();

      if(!$r->EOF){

        while( !$r->EOF )
        {
          $data[] = $r->fields;
          $r->moveNext();
        }


      }else{
        $data[0]['0'] = 0;
        $data[0]['tarif'] = 0;
      }

      if ($this->get_var('q') == '')
        die(json_encode($data));
      else //versi lama
      {
        foreach ($data as $k=>$v) 
        {
          echo $v['tarif'] . "\n";  
          
        }
        exit;
      }
    }

    function sub_cek_tarif_tdk($base)
    {
      $ptiid = $this->get_var('ptiid');
      $regpid = $this->get_var('regpid');
      $hcid     = $this->get_patient_default_hcid($base, $regpid); # biar baca kondisi juga kalo ada kelas bayi ikut tarif ibu - isal (8 februari 2020)
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

      $doc_id   = @intval($this->get_var('doc_id'));
      $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
      if( $ttid == '' || $doc_id == 0 ) $ttid = 1;

      $q = "SELECT d.tarif_tdk as tarif
                    FROM poly_tdk_tarif d 
                    WHERE d.ptiid = ".$ptiid." AND d.periode_start <= '$periode' AND d.is_active IS TRUE AND d.hcid = $hcid AND d.fgid = $fgid AND d.ttid = $ttid 
                    ORDER BY d.periode_start DESC LIMIT 1";
      $r = $base->db->Execute($q);

      $data = array();

      if(!$r->EOF){

        while( !$r->EOF )
        {
          $data[] = $r->fields;
          $r->moveNext();
        }


      }else{
        $data[0]['0'] = 0;
        $data[0]['tarif'] = 0;
      }

      if ($this->get_var('q') == '')
        die(json_encode($data));
      else //versi lama
      {
        foreach ($data as $k=>$v) 
        {
          echo $v['tarif'] . "\n";  
          
        }
        exit;
      }
    }

    function sub_cek_tarif_hemo($base)
    {
     // $base->db->debug=true;
      $ptiid = $this->get_var('ptiid');
      $regpid = $this->get_var('regpid');
      $hcid     = $this->get_patient_default_hcid($base, $regpid); # biar baca kondisi juga kalo ada kelas bayi ikut tarif ibu - isal (8 februari 2020)
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

      $doc_id   = @intval($this->get_var('doc_id'));
      $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
      if( $ttid == '' || $doc_id == 0 ) $ttid = 1;

      $q = "SELECT d.tarif_tdk as tarif
                    FROM poly_tdk_tarif d 
                    WHERE d.ptiid = ".$ptiid." AND d.periode_start <= '$periode' AND d.is_active IS TRUE AND d.hcid = $hcid AND d.fgid = $fgid AND d.ttid = $ttid 
                    ORDER BY d.periode_start DESC LIMIT 1";
      $r = $base->db->Execute($q);

      $data = array();

      if(!$r->EOF){

        while( !$r->EOF )
        {
          $data[] = $r->fields;
          $r->moveNext();
        }


      }else{
        $data[0]['0'] = 0;
        $data[0]['tarif'] = 0;
      }

      if ($this->get_var('q') == '')
        die(json_encode($data));
      else //versi lama
      {
        foreach ($data as $k=>$v) 
        {
          echo $v['tarif'] . "\n";  
          
        }
        exit;
      }
    }

    function sub_cek_tarif_rehab($base)
    {
     // $base->db->debug=true;
      $ptiid = $this->get_var('ptiid');
      $regpid = $this->get_var('regpid');
      $hcid     = $this->get_patient_default_hcid($base, $regpid); # biar baca kondisi juga kalo ada kelas bayi ikut tarif ibu - isal (8 februari 2020)
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

      $doc_id   = @intval($this->get_var('doc_id'));
      $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
      if( $ttid == '' || $doc_id == 0 ) $ttid = 1;

      $q = "SELECT d.tarif_tdk as tarif
                    FROM poly_tdk_tarif d
                    WHERE d.ptiid = ".$ptiid." AND d.periode_start <= '$periode' AND d.is_active IS TRUE AND d.hcid = $hcid AND d.fgid = $fgid AND d.ttid = $ttid
                    ORDER BY d.periode_start DESC LIMIT 1";
      $r = $base->db->Execute($q);

      $data = array();

      if(!$r->EOF){

        while( !$r->EOF )
        {
          $data[] = $r->fields;
          $r->moveNext();
        }


      }else{
        $data[0]['0'] = 0;
        $data[0]['tarif'] = 0;
      }

      if ($this->get_var('q') == '')
        die(json_encode($data));
      else //versi lama
      {
        foreach ($data as $k=>$v)
        {
          echo $v['tarif'] . "\n";

        }
        exit;
      }
    }
    

    function sub_cek_tarif_alat($base)
    {
      $eqid = $this->get_var('eqid');
      $regpid = $this->get_var('regpid');
      $hcid     = $this->get_patient_default_hcid($base, $regpid); # biar baca kondisi juga kalo ada kelas bayi ikut tarif ibu - isal (8 februari 2020)
      $fgid     = $this->get_patient_fgid($base, $regpid);
      $periode  = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');


      $q = "SELECT a.tarif_khusus as tarif 
                      FROM equipment_tarif a
                      WHERE a.hcid=$hcid AND a.fgid=$fgid AND a.eqid=".$eqid." AND 
                          periode_start <= '".$periode."' AND is_active ='t' 
                      ORDER BY a.periode_start DESC LIMIT 1";
      $r = $base->db->Execute($q);

      $data = array();

      if($r->EOF)
              $data[0]['tarif'] = 0;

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
          echo $v['tarif'] . "\n";  
          
        }
        exit;
      }
    }

		function sub_apiGetListOrder($base) /*{{{*/
		{
			$type = $this->get_var('type');
			$regpid = $this->get_var('regpid');
      $sql_info = "SELECT pid, current_dept_nr, doctor_id, is_inpatient, referral_registration FROM regpatient WHERE regpid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs_info = $base->db->Execute($sql_info,array($regpid));      
      $base->dbsetMode(ADODB_FETCH_DEFAULT);
			$rujukan_regpid = $rs_info->fields['referral_registration'] ?: 0;
			
			$rs = $this->_getListOrder($base, $type, array($regpid, $rujukan_regpid), 'array');
			
			echo json_encode($rs);
			die();
		} /*}}}*/

		function _getListOrder($base, $type, $regpids = array(0), $return_type = null) /*{{{*/
		{
			#$base->db->debug = 1;
			$in_regpid = implode(',', $regpids);

			$addsql = " WHERE x.id = ".$type;

			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

			if ($this->get_var('bypass_default') != 't') {
				if ($type == 6)
					$addsql = " WHERE x.id IN (1, 2)";
				elseif ($type == 5)
					$addsql = " WHERE x.id IN (5, 6, 7)";
				elseif ($type == 4)
                                        $addsql = " WHERE x.id IN (10, 6, 7)";
				elseif ($type == 'icd9'){
					$addsql = " WHERE x.id IN (9)";
				}
			}

			$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
			if ($type == 9 || $type == 10) {
				$type_data = $this->get_var('type_data');
				$jns_resep = $this->get_var('jns_resep');
				$addSQL = "";
				if($type_data != '') {
					if ($type_data[0] == '!') {
						$type_data = ltrim($type_data, $type_data[0]);
						$addSQL .= " AND COALESCE(d.type_data::INT, 0) NOT IN ($type_data)";
					} else {
						$addSQL .= " AND d.type_data::INT IN ($type_data)";
					}
				}
				if($jns_resep != '') {
					if ($jns_resep[0] == '!') {
						$jns_resep = ltrim($jns_resep, $jns_resep[0]);
						$addSQL .= " AND COALESCE(d.jns_resep, 0) NOT IN ($jns_resep)";
					} else {
						$addSQL .= " AND d.jns_resep IN ($jns_resep)";
					}
				}
				if ($type == 9) {
					$sql = "SELECT 9 AS id, a.kode_trans_d AS id_order, c.nama_brg || ' / durasi (' || COALESCE(a.duration::int, 1) || ') / signa ' || a.signa AS nama,
							(CASE WHEN d.type_data::INTEGER = 1 THEN TRUE ELSE FALSE END) AS utama, NULL AS dept
						FROM transaksi b
						JOIN transaksi_d a ON b.kode_trans = a.kode_trans
						JOIN mst_barang c ON c.kode_brg = a.kode_brg AND kel_brg = 'OBAT'
						LEFT JOIN transaksi_daily d ON b.kode_trans_daily = d.kode_trans AND d.noreg IN ($in_regpid)
						WHERE b.noreg IN ($in_regpid) $addSQL";
				} else {
					$sql = "SELECT 10 AS id, a.kode_trans_d AS id_order, c.nama_brg || ' / durasi (' || COALESCE(a.duration::int, 1) || ') / signa ' || a.signa AS nama,
              (CASE WHEN d.type_data::INTEGER = 1 THEN TRUE ELSE FALSE END) AS utama, NULL AS dept
            FROM transaksi_daily d
            JOIN transaksi_daily_d a ON d.kode_trans = a.kode_trans
            JOIN mst_barang c ON c.kode_brg = a.kode_brg AND kel_brg = 'OBAT'
            WHERE d.noreg IN ($in_regpid) $addSQL";
				}
			} else {
				$sql = "SELECT *
					FROM (
						-- LAB
						SELECT 1 AS id, locd.lodid AS id_order
						,  CASE
                                                    WHEN r.ifirm_id IN ($ifirm_bpjs) THEN
                                                        lp.lpname
                                                    WHEN STRING_AGG(e.code || ' ' || e.str, ', ') IS NOT NULL THEN
                                                        lp.lpname || ' -- ICD9 : ' || STRING_AGG(e.code || ' ' || e.str, ', ')
                                                    ELSE
                                                        lp.lpname
                                                 END AS nama 
						, FALSE AS utama, NULL AS dept
						FROM laboratory_order_chem loc
						JOIN laboratory_order_chem_detail locd ON loc.locid = locd.locid
						JOIN laboratory_param lp ON lp.lpid = locd.lpid
						LEFT JOIN icd9_for_mst d ON d.reff_id = lp.lpid AND d.bphid = 4
						LEFT JOIN icd9_rel e ON e.code = d.code AND e.is_aktif IS TRUE
						JOIN regpatient r ON loc.regpid = r.regpid
						WHERE locd.lpid_parent IS NULL AND locd.is_billed = 't'
							AND loc.regpid IN ($in_regpid)
						GROUP BY id_order, lp.lpname, r.ifirm_id

						UNION ALL

						-- RAD
						SELECT 2 AS id, rom.romid AS id_order
							, CASE
	                                                    WHEN r.ifirm_id IN ($ifirm_bpjs) THEN
        	                                                rs.jenis_periksa
                	                                    WHEN STRING_AGG(e.code || ' ' || e.str, ', ') IS NOT NULL THEN
                        	                                rs.jenis_periksa || ' -- ICD9 : ' || STRING_AGG(e.code || ' ' || e.str, ', ')
                                	                    ELSE
                                        	                rs.jenis_periksa
                                                	   END AS nama 
							, FALSE AS utama, NULL AS dept
						FROM radiologi_order_mst rom
						JOIN radiologi_order ro ON rom.romid = ro.romid
						JOIN radiologi_setup rs ON rs.rsid = ro.rsid
						LEFT JOIN icd9_for_mst d ON d.reff_id = rs.rsid AND d.bphid = 5
						LEFT JOIN icd9_rel e ON e.code = d.code AND e.is_aktif IS TRUE
						JOIN regpatient r ON rom.regpid = r.regpid
						WHERE rom.regpid IN ($in_regpid)
						GROUP BY id_order, rs.jenis_periksa, r.ifirm_id

						UNION ALL

						-- ICD
						SELECT 3 AS id, pi.paid AS id_order, icd.kode || ' - ' || icd.nama || (CASE WHEN pi.is_utama IS TRUE THEN ' - Utama' ELSE ' - Sekunder' END) AS nama,
							pi.is_utama AS utama, NULL AS dept
						FROM patient_icd pi
						JOIN icd10 icd ON icd.icdid = pi.icdid
						WHERE pi.regpid IN ($in_regpid)

						UNION ALL

						-- RESEP
						SELECT 4 AS id, a.kode_trans_d AS id_order, c.nama_brg || ' ' || a.banyak || '(' || a.kode_satuan || ')' 
								|| (CASE WHEN d.type_data::INTEGER = 1 THEN ' - UDD' ELSE ' - Non UDD' END) AS nama,
							(CASE WHEN d.type_data::INTEGER = 1 THEN TRUE ELSE FALSE END) AS utama, NULL AS dept
						FROM transaksi b
						JOIN transaksi_d a ON b.kode_trans = a.kode_trans
						JOIN mst_barang c ON c.kode_brg = a.kode_brg
						LEFT JOIN transaksi_daily d ON b.kode_trans_daily = d.kode_trans AND d.noreg IN ($in_regpid)
						WHERE b.noreg IN ($in_regpid)

						UNION ALL

						-- OK
						SELECT 5 AS id, b.ootid AS id_order
					 	, CASE
                                                    WHEN r.ifirm_id IN ($ifirm_bpjs) THEN
                                                        c.tdkname
                                                    WHEN STRING_AGG(e.code || ' ' || e.str, ', ') IS NOT NULL THEN
                                                        c.tdkname || ' -- ICD9 : ' || STRING_AGG(e.code || ' ' || e.str, ', ')
                                                    ELSE
                                                        c.tdkname
                                                 END AS nama	
						, FALSE AS utama, NULL AS dept
						FROM or_order a
						JOIN or_order_tdk b ON a.ooid = b.ooid
						JOIN or_tindakan c ON c.otdkid = b.otdkid
						LEFT JOIN icd9_for_mst d ON d.reff_id = c.otdkid AND d.bphid = 9
						LEFT JOIN icd9_rel e ON e.code = d.code AND e.is_aktif IS TRUE
						JOIN regpatient r ON a.regpid = r.regpid
						WHERE a.regpid IN ($in_regpid)
						GROUP BY id_order, c.tdkname, r.ifirm_id

						UNION ALL

						-- VK
						SELECT 6 AS id, a.oboid AS id_order, d.tdkname AS nama, FALSE AS utama, NULL AS dept
						FROM ob_order a
						JOIN vpersalinan_tarif b ON b.prstid = a.prstid
						JOIN vpersalinan_jenis c ON c.pjid = b.pjid
						JOIN poly_tdk_list d ON d.ptiid = b.pjid
						WHERE a.regpid IN ($in_regpid)

						UNION ALL

						-- Procedures & Other Penunjang
						SELECT 7 AS id, a.ptid AS id_order
							, CASE
                                                            WHEN r.ifirm_id IN ($ifirm_bpjs) THEN
                                                                b.tdkname
                                                            WHEN STRING_AGG(e.code || ' ' || e.str, ', ') IS NOT NULL THEN
                                                                b.tdkname || ' -- ICD9 : ' || STRING_AGG(e.code || ' ' || e.str, ', ')
                                                            ELSE
                                                                b.tdkname
                                                         END AS nama	
							, FALSE AS utama,
							(CASE WHEN c.dept_type = '1' AND c.is_dept_list = '3' THEN c.name_formal ELSE NULL END) AS dept
						FROM patient_tindakan a 
						JOIN poly_tdk_list b ON b.ptiid = a.ptiid
						JOIN department c ON c.did = a.did
                                                LEFT JOIN icd9_for_mst d ON d.reff_id = b.ptiid AND d.bphid = 3
						LEFT JOIN icd9_rel e ON e.code = d.code AND e.is_aktif IS TRUE
						JOIN regpatient r ON a.regpid = r.regpid	
						WHERE a.regpid IN ($in_regpid)
						GROUP BY id_order, b.tdkname, dept, r.ifirm_id

						UNION ALL

						-- RESEP PULANG
						SELECT 8 AS id, a.kode_trans_d AS id_order, c.nama_brg || ' ' || a.banyak || '(' || a.kode_satuan || ')'
								|| (CASE WHEN d.type_data::INTEGER = 1 THEN ' - UDD' ELSE ' - Non UDD' END) AS nama,
							(CASE WHEN d.type_data::INTEGER = 1 THEN TRUE ELSE FALSE END) AS utama, NULL AS dept
						FROM transaksi b
						JOIN transaksi_d a ON b.kode_trans = a.kode_trans
						JOIN mst_barang c ON c.kode_brg = a.kode_brg
						JOIN transaksi_daily d ON b.kode_trans_daily = d.kode_trans AND d.noreg IN ($in_regpid)
						WHERE b.noreg IN ($in_regpid) AND d.jns_resep = 3

						UNION ALL
						
						-- OK NON CATHLAB, ESWL, ENDOSKOPI
                                                SELECT 10 AS id, b.ootid AS id_order	
						, CASE
                                                      WHEN r.ifirm_id IN ($ifirm_bpjs) THEN
                                                            c.tdkname
                                                       WHEN STRING_AGG(e.code || ' ' || e.str, ', ') IS NOT NULL THEN
                                                            c.tdkname || ' -- ICD9 : ' || STRING_AGG(e.code || ' ' || e.str, ', ')
                                                       ELSE
                                                            c.tdkname
                                                END AS nama
                                                , FALSE AS utama, NULL AS dept
                                                FROM or_order a
                                                JOIN or_order_tdk b ON a.ooid = b.ooid
                                                JOIN or_tindakan c ON c.otdkid = b.otdkid
                                                LEFT JOIN or_sub_jenis f ON f.osjid = a.osjid
                                                LEFT JOIN icd9_for_mst d ON d.reff_id = c.otdkid AND d.bphid = 9
						LEFT JOIN icd9_rel e ON e.code = d.code AND e.is_aktif IS TRUE
						JOIN regpatient r ON a.regpid = r.regpid
                                                WHERE a.regpid IN ($in_regpid) AND f.osjid IN (2,3,4)
                                                GROUP BY id_order, c.tdkname, r.ifirm_id

						UNION ALL

						-- ICD9
                                                SELECT 9 AS id, -1 AS id_order, icd.code || ' - ' || icd.str AS nama,
                                                        NULL AS utama, NULL AS dept
                                                FROM icd9_rel icd
                                                WHERE icd.is_aktif IS TRUE

					) x
					$addsql
					ORDER by x.id, x.dept";
			}
			$rs = $base->dbQuery($sql);
			$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

			switch ($return_type) {
				case 'array':
					return $rs->GetArray();
					break;
				default:
					return $rs;
			}
		} /*}}}*/

		function sub_getICD9($base){

			#$base->db->debug = 1;
			$fsearch = $this->get_var('fsearch', null, 'txt');
			$type = $this->get_var('type', 'icd9', 'txt');

			if($fsearch){
				if($type == 'icd10'){
					$addSql = "AND (LOWER(nama) LIKE LOWER('%$fsearch%') OR kode = '$fsearch')";
				} else {
					$addSql = "AND (LOWER(str) LIKE LOWER('%$fsearch%') OR code = '$fsearch')";
				}
			}

			if($type == 'icd10'){
				$sql = "SELECT kode as code, nama as name, icdid as id
                        	FROM icd10
                        	WHERE is_aktif IS TRUE $addSql";
			} else {
				$sql = "SELECT code as code, str as name, code as id
                                FROM icd9_rel
                                WHERE is_aktif IS TRUE $addSql";
			}

			$rs = $base->dbQuery($sql);

			$result = array();
			while(!$rs->EOF){
				$res = array(
					'code' => $rs->fields['code'],
					'str' => $rs->fields['name'],
					'id' => $rs->fields['id'],
				);
				$result[] = $res;
				$rs->moveNext();
			}

			die(json_encode($result));
		}

		function sub_getLaporanOperasi($base){
			#$base->db->debug = 1;
			$alid = $this->get_var('alid', null, 'int');
			$regpid = $this->get_var('regpid', null, 'int');

			$rs = $base->dbQuery("SELECT DISTINCT ON (b.alid) b.alid, b.listname, a.data_json, a.adlid, b.iform
			FROM askep_data_list a 
			JOIN askep_list b ON b.alid = a.alid
			WHERE a.regpid = $regpid AND b.iform IN ('Laporan Operasi','SMHG.02.064_04','SMHG.02.064_03','SMHG.02.064_02')
			ORDER BY alid ASC, adlid DESC");

			$actual_data = array();
			while(!$rs->EOF){
				$nama_form = $rs->fields['listname'];
				$data_json = $rs->fields['data_json'];
				$data_json = json_decode($data_json, true);
				if($rs->fields['iform'] === 'Laporan Operasi'){
					foreach($data_json as $key => $data){
						if(strpos($key, 'tindakan_') === 0 && $data){
							$explode_key = explode("_", $key);
							$getno = $explode_key[1];
							$get_icd = $data_json['diagnosa9_' . $getno];

							if($get_icd){
								$get_icd = str_replace(array("\r\n", "\r", "\n"), ", ", $get_icd);
								$inject_icd = " -- ICD9 : $get_icd";
							} else $inject_icd = "";

							$temp = array(
								'nama_form' => $nama_form,
								'nama' => $data.$inject_icd
							);

							$actual_data[] = $temp;
						}
					}
				} else if ($rs->fields['iform'] === 'SMHG.02.064_04'){
					foreach($data_json as $key => $data){
						if($key === 'tindakan_pembedahan' && $data){
							$get_icd = $data_json['diagnosa9'];
							if($get_icd){
                                                                $get_icd = str_replace(array("\r\n", "\r", "\n"), ", ", $get_icd);
                                                                $inject_icd = " -- ICD9 : $get_icd";
                                                        } else $inject_icd = "";

                                                        $temp = array(
                                                                'nama_form' => $nama_form,
                                                                'nama' => $data.$inject_icd
							);

							$actual_data[] = $temp;
						} else if(strpos($key, 'tindakan_pembedahan') === 0 && $data){
							$getno = substr($key, -1);
							$get_icd = $data_json['diagnosa9_' . $getno];

							if($get_icd){
                                                                $get_icd = str_replace(array("\r\n", "\r", "\n"), ", ", $get_icd);
                                                                $inject_icd = " -- ICD9 : $get_icd";
                                                        } else $inject_icd = "";

                                                        $temp = array(
                                                                'nama_form' => $nama_form,
                                                                'nama' => $data.$inject_icd
                                                        );

                                                        $actual_data[] = $temp;
						}
					}
				}
				$rs->moveNext();
			}

			$fsearch = $this->get_var('fsearch', null, 'txt');

			$filtered = $actual_data;
			if($fsearch){
				$filtered = array();
				foreach($actual_data as $data){
					$nama = strtolower(trim($data['nama']));
					if (strpos($nama, strtolower($fsearch)) !== false) {
						$filtered[] = $data;
					}
				}
			}

			die(json_encode($filtered));
		}

		function _getDataRealisasiProgramOK ($base, $regpids = array(0), $req, $return_type = null) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$in_regpid = implode(',', $regpids);

			$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
			$sql = "SELECT 0 AS id, MIN(b.ootid) AS id_order, a.realisasi_program_ok AS nama, FALSE AS utama, NULL AS dept
				FROM or_order a
				JOIN or_order_tdk b ON a.ooid = b.ooid
				WHERE a.regpid IN ($in_regpid)
				GROUP BY a.ooid
				ORDER BY a.ooid";
			$rs = $base->dbQuery($sql);
			$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

			switch ($return_type) {
				case 'array':
					return $rs->GetArray();
					break;
				default:
					return $rs;
			}
			var_dump($rs);
		} /*}}}*/


	function sub_apiGetDataPenunjangByRegpid($base) {

		if($this->S['userdata']->pid == 1) $base->db->debug = 1;
        $in_regpid = $this->get_var('regpid'); // bisa array atau string yang dipisahkan koma

	$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");	

        $sql = "SELECT *
					FROM (
						-- LAB
						SELECT 1 AS id, locd.lodid AS id_order
						, CASE 
						    WHEN r.ifirm_id IN ($ifirm_bpjs) THEN 
						        lp.lpname
						    WHEN STRING_AGG(e.code || ' ' || e.str, ', ') IS NOT NULL THEN
						        lp.lpname || ' -- ICD9 : ' || STRING_AGG(e.code || ' ' || e.str, ', ')
						    ELSE
						        lp.lpname
						 END AS nama
						, FALSE AS utama, NULL AS dept, CASE 
				         WHEN  finish_date IS NOT NULL THEN 'Hasil Terlampir'
				         ELSE 'Belum ada Hasil'
				       END as st_hs_ord, loc.locid as id_st_hs_ord, 'lab' as alias_st_hs_order
						FROM laboratory_order_chem loc
						JOIN laboratory_order_chem_detail locd ON loc.locid = locd.locid
						JOIN laboratory_param lp ON lp.lpid = locd.lpid
						LEFT JOIN icd9_for_mst d ON d.reff_id = lp.lpid AND d.bphid = 4
						LEFT JOIN icd9_rel e ON e.code = d.code AND e.is_aktif IS TRUE
						JOIN regpatient r ON loc.regpid = r.regpid
						WHERE locd.lpid_parent IS NULL AND locd.is_billed = 't'
							AND loc.regpid IN ($in_regpid)
						GROUP BY id_order, lp.lpname, st_hs_ord, id_st_hs_ord, r.ifirm_id

						UNION ALL

						-- RAD
						SELECT 2 AS id, rom.romid AS id_order
						, CASE
                                                    WHEN r.ifirm_id IN ($ifirm_bpjs) THEN
                                                        rs.jenis_periksa
                                                    WHEN STRING_AGG(e.code || ' ' || e.str, ', ') IS NOT NULL THEN
                                                        rs.jenis_periksa || ' -- ICD9 : ' || STRING_AGG(e.code || ' ' || e.str, ', ')
                                                    ELSE
                                                        rs.jenis_periksa
                                                 END AS nama
						, FALSE AS utama, NULL AS dept, CASE WHEN rom.tgl_selesai IS NOT NULL THEN 'Hasil Terlampir' ELSE 'Belum ada Hasil' END as st_hs_ord, null as id_st_hs_ord, 'rad' as alias_st_hs_order
						FROM radiologi_order_mst rom
						JOIN radiologi_order ro ON rom.romid = ro.romid
						JOIN radiologi_setup rs ON rs.rsid = ro.rsid
						LEFT JOIN icd9_for_mst d ON d.reff_id = rs.rsid AND d.bphid = 5
						LEFT JOIN icd9_rel e ON e.code = d.code AND e.is_aktif IS TRUE
						JOIN regpatient r ON rom.regpid = r.regpid
						WHERE rom.regpid IN ($in_regpid)
						GROUP BY id_order, rs.jenis_periksa, r.ifirm_id

						UNION ALL

						-- ICD
						SELECT 3 AS id, pi.paid AS id_order, icd.kode || ' - ' || icd.nama || (CASE WHEN pi.is_utama IS TRUE THEN ' - Utama' ELSE ' - Sekunder' END) AS nama,
							pi.is_utama AS utama, NULL AS dept, null as st_hs_ord, null as id_st_hs_ord, 'icd' as alias_st_hs_order
						FROM patient_icd pi
						JOIN icd10 icd ON icd.icdid = pi.icdid
						WHERE pi.regpid IN ($in_regpid)

						UNION ALL

						-- RESEP
						SELECT 4 AS id, a.kode_trans_d AS id_order, c.nama_brg || ' ' || a.banyak || '(' || a.kode_satuan || ')' 
								|| (CASE WHEN d.type_data::INTEGER = 1 THEN ' - UDD' ELSE ' - Non UDD' END) AS nama,
							(CASE WHEN d.type_data::INTEGER = 1 THEN TRUE ELSE FALSE END) AS utama, NULL AS dept, null as st_hs_ord, null as id_st_hs_ord, 'resep' as alias_st_hs_order
						FROM transaksi b
						JOIN transaksi_d a ON b.kode_trans = a.kode_trans
						JOIN mst_barang c ON c.kode_brg = a.kode_brg
						LEFT JOIN transaksi_daily d ON b.kode_trans_daily = d.kode_trans AND d.noreg IN ($in_regpid)
						WHERE b.noreg IN ($in_regpid)

						UNION ALL

						-- OK
						SELECT 5 AS id, b.ootid AS id_order
						, CASE
                                                    WHEN r.ifirm_id IN ($ifirm_bpjs) THEN
                                                        c.tdkname
                                                    WHEN STRING_AGG(e.code || ' ' || e.str, ', ') IS NOT NULL THEN
                                                        c.tdkname || ' -- ICD9 : ' || STRING_AGG(e.code || ' ' || e.str, ', ')
                                                    ELSE
                                                        c.tdkname
                                                 END AS nama	
						, FALSE AS utama, NULL AS dept, null as st_hs_ord, null as id_st_hs_ord, 'ok' as alias_st_hs_order
						FROM or_order a
						JOIN or_order_tdk b ON a.ooid = b.ooid
						JOIN or_tindakan c ON c.otdkid = b.otdkid
						LEFT JOIN icd9_for_mst d ON d.reff_id = c.otdkid AND d.bphid = 9
						LEFT JOIN icd9_rel e ON e.code = d.code AND e.is_aktif IS TRUE
						JOIN regpatient r ON a.regpid = r.regpid
						WHERE a.regpid IN ($in_regpid)
						GROUP BY id_order, c.tdkname, r.ifirm_id

						UNION ALL

						-- VK
						SELECT 6 AS id, a.oboid AS id_order, d.tdkname AS nama, FALSE AS utama, NULL AS dept, null as st_hs_ord, null as id_st_hs_ord, 'vk' as alias_st_hs_order
						FROM ob_order a
						JOIN vpersalinan_tarif b ON b.prstid = a.prstid
						JOIN vpersalinan_jenis c ON c.pjid = b.pjid
						JOIN poly_tdk_list d ON d.ptiid = b.pjid
						WHERE a.regpid IN ($in_regpid)

						UNION ALL

						-- Procedures & Other Penunjang
						SELECT 7 AS id, a.ptid AS id_order
							, CASE
	                                                    WHEN r.ifirm_id IN ($ifirm_bpjs) THEN
        	                                                b.tdkname
                	                                    WHEN STRING_AGG(e.code || ' ' || e.str, ', ') IS NOT NULL THEN
                        	                                b.tdkname || ' -- ICD9 : ' || STRING_AGG(e.code || ' ' || e.str, ', ')
                                	                    ELSE
                                        	                b.tdkname
                                                	 END AS nama
							, FALSE AS utama,
							(CASE WHEN c.dept_type = '1' AND c.is_dept_list = '3' THEN c.name_formal ELSE NULL END) AS dept, null as st_hs_ord, null as id_st_hs_ord, 'pop' as alias_st_hs_order
						FROM patient_tindakan a 
						JOIN poly_tdk_list b ON b.ptiid = a.ptiid
						JOIN department c ON c.did = a.did
						LEFT JOIN icd9_for_mst d ON d.reff_id = b.ptiid AND d.bphid = 3
						LEFT JOIN icd9_rel e ON e.code = d.code AND e.is_aktif IS TRUE
						JOIN regpatient r ON a.regpid = r.regpid
						WHERE a.regpid IN ($in_regpid)
						GROUP BY id_order, b.tdkname, dept, r.ifirm_id

						UNION ALL

						-- RESEP PULANG
						SELECT 8 AS id, a.kode_trans_d AS id_order, c.nama_brg || ' ' || a.banyak || '(' || a.kode_satuan || ')'
								|| (CASE WHEN d.type_data::INTEGER = 1 THEN ' - UDD' ELSE ' - Non UDD' END) AS nama,
							(CASE WHEN d.type_data::INTEGER = 1 THEN TRUE ELSE FALSE END) AS utama, NULL AS dept, null as st_hs_ord, null as id_st_hs_ord, 'RP' as alias_st_hs_order
						FROM transaksi b
						JOIN transaksi_d a ON b.kode_trans = a.kode_trans
						JOIN mst_barang c ON c.kode_brg = a.kode_brg
						JOIN transaksi_daily d ON b.kode_trans_daily = d.kode_trans AND d.noreg IN ($in_regpid)
						WHERE b.noreg IN ($in_regpid) AND d.jns_resep = 3

					) x WHERE x.id IN (1, 2, 7) ORDER by x.id, x.dept";

       
        $rs = $base->dbQuery($sql);

        $result = [];

        while (!$rs->EOF) {
            $alias = $rs->fields['alias_st_hs_order'];
            $row = $rs->fields;
            unset($row['alias_st_hs_order']);
            $result[$alias][] = $row;
            $rs->MoveNext();
        }

        header('Content-Type: application/json');
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
	}

    function sub_apiGetDataTindakanDiRumahSakitByRegpid($base) {

        $in_regpid = $this->get_var('regpid'); // bisa array atau string yang dipisahkan koma

        $sql = "SELECT *
					FROM (
						-- LAB
						SELECT 1 AS id, locd.lodid AS id_order, lp.lpname AS nama, FALSE AS utama, NULL AS dept, CASE 
				         WHEN  finish_date IS NOT NULL THEN 'Hasil Terlampir'
				         ELSE 'Belum ada Hasil'
				       END as st_hs_ord, loc.locid as id_st_hs_ord, 'lab' as alias_st_hs_order
						FROM laboratory_order_chem loc
						JOIN laboratory_order_chem_detail locd ON loc.locid = locd.locid
						JOIN laboratory_param lp ON lp.lpid = locd.lpid
						WHERE locd.lpid_parent IS NULL AND locd.is_billed = 't'
							AND loc.regpid IN ($in_regpid)

						UNION ALL

						-- RAD
						SELECT 2 AS id, rom.romid AS id_order, rs.jenis_periksa AS nama, FALSE AS utama, NULL AS dept, CASE WHEN rom.tgl_selesai IS NOT NULL THEN 'Hasil Terlampir' ELSE 'Belum ada Hasil' END as st_hs_ord, null as id_st_hs_ord, 'rad' as alias_st_hs_order
						FROM radiologi_order_mst rom
						JOIN radiologi_order ro ON rom.romid = ro.romid
						JOIN radiologi_setup rs ON rs.rsid = ro.rsid
						WHERE rom.regpid IN ($in_regpid)

						UNION ALL

						-- ICD
						SELECT 3 AS id, pi.paid AS id_order, icd.kode || ' - ' || icd.nama || (CASE WHEN pi.is_utama IS TRUE THEN ' - Utama' ELSE ' - Sekunder' END) AS nama,
							pi.is_utama AS utama, NULL AS dept, null as st_hs_ord, null as id_st_hs_ord, 'icd' as alias_st_hs_order
						FROM patient_icd pi
						JOIN icd10 icd ON icd.icdid = pi.icdid
						WHERE pi.regpid IN ($in_regpid)

						UNION ALL

						-- RESEP
						SELECT 4 AS id, a.kode_trans_d AS id_order, c.nama_brg || ' ' || a.banyak || '(' || a.kode_satuan || ')' 
								|| (CASE WHEN d.type_data::INTEGER = 1 THEN ' - UDD' ELSE ' - Non UDD' END) AS nama,
							(CASE WHEN d.type_data::INTEGER = 1 THEN TRUE ELSE FALSE END) AS utama, NULL AS dept, null as st_hs_ord, null as id_st_hs_ord, 'resep' as alias_st_hs_order
						FROM transaksi b
						JOIN transaksi_d a ON b.kode_trans = a.kode_trans
						JOIN mst_barang c ON c.kode_brg = a.kode_brg
						LEFT JOIN transaksi_daily d ON b.kode_trans_daily = d.kode_trans AND d.noreg IN ($in_regpid)
						WHERE b.noreg IN ($in_regpid)

						UNION ALL

						-- OK
						SELECT 5 AS id, b.ootid AS id_order, c.tdkname AS nama, FALSE AS utama, NULL AS dept, null as st_hs_ord, null as id_st_hs_ord, 'ok' as alias_st_hs_order
						FROM or_order a
						JOIN or_order_tdk b ON a.ooid = b.ooid
						JOIN or_tindakan c ON c.otdkid = b.otdkid
						WHERE a.regpid IN ($in_regpid)

						UNION ALL

						-- VK
						SELECT 6 AS id, a.oboid AS id_order, d.tdkname AS nama, FALSE AS utama, NULL AS dept, null as st_hs_ord, null as id_st_hs_ord, 'vk' as alias_st_hs_order
						FROM ob_order a
						JOIN vpersalinan_tarif b ON b.prstid = a.prstid
						JOIN vpersalinan_jenis c ON c.pjid = b.pjid
						JOIN poly_tdk_list d ON d.ptiid = b.pjid
						WHERE a.regpid IN ($in_regpid)

						UNION ALL

						-- Procedures & Other Penunjang
						SELECT 7 AS id, a.ptid AS id_order, b.tdkname AS nama, FALSE AS utama,
							(CASE WHEN c.dept_type = '1' AND c.is_dept_list = '3' THEN c.name_formal ELSE NULL END) AS dept, null as st_hs_ord, null as id_st_hs_ord, 'pop' as alias_st_hs_order
						FROM patient_tindakan a 
						JOIN poly_tdk_list b ON b.ptiid = a.ptiid
						JOIN department c ON c.did = a.did
						WHERE a.regpid IN ($in_regpid)

						UNION ALL

						-- RESEP PULANG
						SELECT 8 AS id, a.kode_trans_d AS id_order, c.nama_brg || ' ' || a.banyak || '(' || a.kode_satuan || ')'
								|| (CASE WHEN d.type_data::INTEGER = 1 THEN ' - UDD' ELSE ' - Non UDD' END) AS nama,
							(CASE WHEN d.type_data::INTEGER = 1 THEN TRUE ELSE FALSE END) AS utama, NULL AS dept, null as st_hs_ord, null as id_st_hs_ord, 'RP' as alias_st_hs_order
						FROM transaksi b
						JOIN transaksi_d a ON b.kode_trans = a.kode_trans
						JOIN mst_barang c ON c.kode_brg = a.kode_brg
						JOIN transaksi_daily d ON b.kode_trans_daily = d.kode_trans AND d.noreg IN ($in_regpid)
						WHERE b.noreg IN ($in_regpid) AND d.jns_resep = 3

					) x WHERE x.id IN (7) ORDER by x.id, x.dept";

       
        $rs = $base->dbQuery($sql);

        $result = [];

        while (!$rs->EOF) {
            $alias = $rs->fields['alias_st_hs_order'];
            $row = $rs->fields;
            unset($row['alias_st_hs_order']);
            $result[$alias][] = $row;
            $rs->MoveNext();
        }

        header('Content-Type: application/json');
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }

	    function sub_apiGetDataObatRawatByRegpid($base){
       $in_regpid = $this->get_var('regpid');
       $in_value = $this->get_var('in');
       if($in_value == 3){
        $sqladd = " AND d.jns_resep IN (3) ";
      }else{
        
        $sqladd = "AND COALESCE(d.jns_resep, 0) NOT IN (3)";
       }
      		$sql = "SELECT 10 AS id, a.kode_trans_d AS id_order, c.nama_brg || ' / durasi (' || COALESCE(a.duration::int, 1) || ') / signa ' || a.signa AS nama,
              (CASE WHEN d.type_data::INTEGER = 1 THEN TRUE ELSE FALSE END) AS utama, NULL AS dept
            FROM transaksi_daily d
            JOIN transaksi_daily_d a ON d.kode_trans = a.kode_trans
            JOIN mst_barang c ON c.kode_brg = a.kode_brg AND kel_brg = 'OBAT'
            WHERE d.noreg IN ($in_regpid) $sqladd ";

       $rs = $base->dbQuery($sql);

        $result = [];

        while (!$rs->EOF) { 
            $row = $rs->fields;
            $result[] = $row;
            $rs->MoveNext();
        }

        header('Content-Type: application/json');
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
	    }

		function sub_apiGetDataPerjanjianByRegpid($base){
			$pid = $this->get_var('pid');
			$sql = "SELECT pid, get_name(pid) AS nama_pasien, peid, tgl_janji, dsid, did, doctor_id,
					get_department_name(did) AS dept_name, get_name(doctor_id) AS doctor_name
				FROM perjanjian WHERE pid = {$pid} AND tipe_janji = 0 AND tgl_janji::date >= now()::date";
			$rs = $base->dbQuery($sql);
			        $result = [];

        while (!$rs->EOF) {
            $row = $rs->fields;
            $result[] = $row;
            $rs->MoveNext();
        }

        header('Content-Type: application/json');
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;

			
		
		}


	function sub_apiGetSoapByMan($base){
	       if($this->S['userdata']->pid==1)$base->db->debug = true;
              $pid = $this->get_var('pid','','txt');
              $regpid = $this->get_var('regpid','','txt');
              $all = $this->get_var('all','f','txt');
              $tipe_user = $this->get_var('tipe_user','','txt');
       	      // 0 = Semua tipe user
              // 1 = Dokter
              // 2 = Perawat
              // 3 = Farmasi Klinis
              // 4 = Fisioterapi
              // 5 = Speech Terapist
              // 6 = Occupation Terapist
              // 7 = Gizi

	                  $condition = '';
            $condition2 = '';
            $wh = '1=1';
            $wh2 = '1=1';

            $regis = $base->dbQuery("SELECT is_inpatient,pid FROM regpatient WHERE regpid = $regpid");
            $is_inp = $regis->fields['is_inpatient'];
            $rm = $regis->fields['pid'];

            if ( $rm ){
                $condition .= " AND b.pid = $rm  AND b.regpid = $regpid";
            }
            if ( $is_inp == 't' )
            {
                if($sdate && $edate){
                    $condition .= " AND date(tgl_kunjungan) BETWEEN date('".$sdate."') AND date('".$edate."')";
                    $condition2 .= " AND date(create_time) BETWEEN date('".$sdate."') AND date('".$edate."')";
                }
                if($tipe_user){
                    switch ($tipe_user) {
                        case '1':
                            $wh = '1=1';
                            $wh2 = '1=2';
                            break;
                        case '2':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_farmasi = 'f' AND is_fisioterapi = 'f' AND is_gizi = 'f' AND is_speech = 'f' AND is_occupation = 'f'";
                            break;
                        case '3':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_farmasi = 't'";
                            break;
                        case '4':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_fisioterapi = 't'";
                            break;
                        case '5':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_speech = 't'";
                            break;
                        case '6':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_occupation = 't'";
                            break;
                        case '7':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_gizi = 't'";
                            break;
                        default:
                            $wh = '1=1';
                            $wh2 = '1=1';
                            break;
                    }
                }
                $q = "SELECT
                            a.pid AS doctor_id,a.subjective,a.objective,a.assesment,a.planning,a.intruksi,
                            a.is_verif, -- readback
                            NULL AS verif_date,NULL AS verif_time,get_name(a.verif_by) AS verif_by, -- readback
                            a.tgl_kunjungan AS diagnosa_date,TO_CHAR(a.tgl_kunjungan, 'DD Month YYYY') AS diag_date,TO_CHAR(a.tgl_kunjungan, 'HH24:MI:SS') AS diag_time,
                            a.kdid AS id,get_name(a.pid) AS doctor,'Dokter' AS source,NULL AS gambar,
                            a.verif_by AS verif_id, -- readback
                            a.rev,TO_CHAR(a.modify_time, 'DD Month YYYY') AS diag_date_ori,TO_CHAR(a.modify_time, 'HH24:MI:SS') AS diag_time_ori,
                            (CASE WHEN a.modify_id <> 0 THEN get_name(a.modify_id) ELSE '' END) AS modified_by,a.regpid AS regpid_from -- hapus_soap_dokter
                        FROM kunjungan_dokter a
                        INNER JOIN regpatient b ON b.regpid = a.regpid
                        WHERE $wh AND a.status IS NULL $condition
                        UNION ALL
                        SELECT
                            a.create_id AS doctor_id,a.subjective,a.objective,a.assesment,a.planning,a.intruksi,a.is_verif,
                            TO_CHAR(a.verif_time, 'DD Month YYYY') AS verif_date,TO_CHAR(a.verif_time, 'HH24:MI') AS verif_time,
                            get_name(a.verif_by) AS verif_by,a.create_time AS diagnosa_date,TO_CHAR(a.create_time, 'DD Month YYYY') AS diag_date,
                            TO_CHAR(a.create_time, 'HH24:MI:SS') AS diag_time,a.catperid AS id,
                            get_name(a.create_id::integer) AS doctor,
                            (CASE
                                WHEN a.is_farmasi = 't' THEN 'Farmasi Klinis'
                                WHEN a.is_fisioterapi = 't' THEN 'Fisioterapi'
                                WHEN a.is_gizi = 't' THEN 'Gizi'
                                WHEN a.is_speech = 't' THEN 'Speech Therapist' -- task_soap_perawat
                                WHEN a.is_occupation = 't' THEN 'Occupation Therapist' -- task_soap_perawat
                                ELSE 'Perawat'
                            END) AS source,
                            NULL AS gambar,a.verif_by AS verif_id, -- readback
                            a.rev,TO_CHAR(a.modify_time, 'DD Month YYYY') AS diag_date_ori,TO_CHAR(a.modify_time, 'HH24:MI:SS') AS diag_time_ori,
                            (CASE WHEN a.modify_id <> 0 THEN get_name(a.modify_id) ELSE '' END) AS modified_by,a.regpid AS regpid_from -- hapus_soap_dokter
                        FROM ops_catper a
                        INNER JOIN regpatient b ON b.regpid = a.regpid
                        WHERE $wh2 $condition $condition2
                    ";
            }
            else
            {
                if($sdate && $edate){
                    $condition .= " AND date(diag_date) BETWEEN date('".$sdate."') AND date('".$edate."')";
                }
                if($tipe_user){
                    switch ($tipe_user) {
                        case '1':
                            $wh = '1=1';
                            $wh2 = '1=2';
                            break;
                        case '2':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_farmasi = 'f' AND is_fisio = 'f' AND is_gizi = 'f' AND is_speech = 'f' AND is_occupation = 'f'";
                            break;
                        case '3':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_farmasi = 't'";
                            break;
                        case '4':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_fisio = 't'";
                            break;
                        case '5':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_speech = 't'";
                            break;
                        case '6':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_occupation = 't'";
                            break;
                        case '7':
                            $wh = '1=2';
                            $wh2 = '1=1';
                            $condition2 .= " AND is_gizi = 't'";
                            break;
                        default:
                            $wh = '1=1';
                            $wh2 = '1=1';
                            break;
                    }
                }
                $q = "SELECT
                            a.doctor_id,a.subjective,a.objective,a.assesment,a.planning,
                            a.intruksi,a.is_verif, -- readback
                            TO_CHAR(a.verif_time, 'DD Month YYYY') AS verif_date,TO_CHAR(a.verif_time, 'HH24:MI') AS verif_time,
                            get_name(a.verif_by) AS verif_by,a.diag_date AS diagnosa_date,
                            TO_CHAR(a.diag_date, 'DD Month YYYY') AS diag_date,TO_CHAR(a.diag_date, 'HH24:MI:SS') AS diag_time,
                            a.odid AS id,get_name(a.doctor_id) AS doctor,'Dokter' AS source,a.odid AS gambar,
                            a.verif_by AS verif_id, -- readback
                            a.rev,TO_CHAR(a.modify_time, 'DD Month YYYY') AS diag_date_ori,
                            TO_CHAR(a.modify_time, 'HH24:MI:SS') AS diag_time_ori,
                            (CASE WHEN a.modify_id <> 0 THEN get_name(a.modify_id) ELSE '' END) AS modified_by,a.regpid AS regpid_from -- hapus_soap_dokter
                        FROM ops_diagnosa a
                        INNER JOIN regpatient b ON b.regpid = a.regpid
                        WHERE $wh $condition
                        AND a.is_perawat IS FALSE
                        UNION ALL
                        SELECT
                            a.create_id AS doctor_id,a.subjective,a.objective,a.assesment,a.planning,a.intruksi,a.is_verif,
                            TO_CHAR(a.verif_time, 'DD Month YYYY') AS verif_date,
                            TO_CHAR(a.verif_time, 'HH24:MI') AS verif_time,
                            get_name(a.verif_by) AS verif_by,a.diag_date AS diagnosa_date,
                            TO_CHAR(a.diag_date, 'DD Month YYYY') AS diag_date,
                            TO_CHAR(a.diag_date, 'HH24:MI:SS') AS diag_time,a.odpid AS id,get_name(a.create_id) AS doctor,
                            -- myTask : soap perawat dept
                            (CASE
                                WHEN a.is_farmasi = 't' THEN 'Farmasi Klinis'
                                WHEN a.is_fisio = 't' THEN 'Fisioterapi'
                                WHEN a.is_gizi = 't' THEN 'Gizi'
                                WHEN a.is_speech = 't' THEN 'Speech Therapist'
                                WHEN a.is_occupation = 't' THEN 'Occupation Therapist'
                                ELSE 'Perawat'
                            END) AS source,NULL AS gambar,a.verif_by AS verif_id, -- readback
                            a.rev,TO_CHAR(a.modify_time, 'DD Month YYYY') AS diag_date_ori,TO_CHAR(a.modify_time, 'HH24:MI:SS') AS diag_time_ori,
                            (CASE WHEN a.modify_id <> 0 THEN get_name(a.modify_id) ELSE '' END) AS modified_by,a.regpid AS regpid_from -- hapus_soap_dokter
                        FROM ops_diagnosa_perawat a
                        INNER JOIN regpatient b ON b.regpid = a.regpid
                        WHERE $wh2 $condition $condition2
                    ";
            }
            $user = $_SESSION['userdata']->pid;
            $cekConfigPmk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'limitasi_revisi_soap'");
            $cekAuthUserRev = $base->dbGetOne("SELECT autid FROM auth WHERE pid = $user AND autgid = 30");

            $q = "SELECT * FROM ($q) x ORDER BY x.diagnosa_date DESC";
            $r = $base->dbQuery($q);
            $inc = 1;
            $data = array();

            while( !$r->EOF )
            {
                $sub = $obj = $ass = $pla = $int = array();

                ### PARSING SUBJECTIVE
                if ( $r->fields['source'] != 'Dokter' )
                {
                    $r->fields['subjective'] = htmlentities($r->fields['subjective']);
                    $r->fields['objective'] = htmlentities($r->fields['objective']);
                    $r->fields['assesment'] = htmlentities($r->fields['assesment']);
                    $r->fields['planning'] = htmlentities($r->fields['planning']);
                    $r->fields['intruksi'] = htmlentities($r->fields['intruksi']);
                }

                $cchpi  = $this->getContents($r->fields['subjective'],'[CCHPI]','[/CCHPI]');
                $pmh    = $this->getContents($r->fields['subjective'],'[PMH]','[/PMH]');
                $psh    = $this->getContents($r->fields['subjective'],'[PSH]','[/PSH]');
                $alergi = $this->getContents($r->fields['subjective'],'[ALERGI]','[/ALERGI]');
                $s_other= $this->getContents($r->fields['subjective'],'[OTHER]','[/OTHER]');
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
                $vital  = $this->getContents($r->fields['objective'],'[VITAL]','[/VITAL]');
                $pexam  = $this->getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]');
                $sexam  = $this->getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]');
                $obser  = $this->getContents($r->fields['objective'],'[OBSER]','[/OBSER]');
                $o_other= $this->getContents($r->fields['objective'],'[OTHER]','[/OTHER]');
                $refraksi = $this->getContents($r->fields['objective'],'[REFRAKSI]','[/REFRAKSI]');
                $o_lainnya= $this->getContents($r->fields['objective'],'[O_LAINNYA]','[/O_LAINNYA]');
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

                if($r->fields['source'] == 'Gizi'){
                        $obj['obj_text'] = 'DIAGNOSIS';
                    }else{
                        $obj['obj_text'] = 'OBJECTIVE';
                    }
                ### END OBJECTIVE

                ### PARSING ASSESMENT
                # GET CONTENT BETWEEN CERTAIN TAGS
                $diagnosis  = $this->getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
                $problem    = $this->getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]');
                $pnote      = $this->getContents($r->fields['assesment'],'[PNOTE]','[/PNOTE]');
                $a_other    = $this->getContents($r->fields['assesment'],'[OTHER]','[/OTHER]');
                $diagnosis_freetext  = $this->getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]'); //[TID: 56518]
                $a_lainnya = $this->getContents($r->fields['assesment'],'[A_LAINNYA]','[/A_LAINNYA]');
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
                $order      = $this->getContents($r->fields['planning'],'[ORDER]','[/ORDER]');
                $advice     = $this->getContents($r->fields['planning'],'[ADVICE]','[/ADVICE]');
                $konsul     = $this->getContents($r->fields['planning'],'[KONSUL]','[/KONSUL]');
                $orderokvk  = $this->getContents($r->fields['planning'],'[ORDEROKVK]','[/ORDEROKVK]');
                $prescrip   = $this->getContents($r->fields['planning'],'[PRESCRIP]','[/PRESCRIP]');
                $p_other    = $this->getContents($r->fields['planning'],'[OTHER]','[/OTHER]');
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
                    $pla['pla_text'] = 'EVALUASI';
                }else{
                    $pla['pla_text'] = 'INSTRUKSI';
                }
                ### END ASSESMENT

                if($r->fields['source'] == 'Gizi'){
                    $int['int_text'] = 'MONITORING';
                }else{
                    $int['int_text'] = 'PLANNING (TARGET TERUKUR)';
                }


                $i_target    = $this->getContents($r->fields['intruksi'],'[TARGET]','[/TARGET]');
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
                    // echo $r->fields['diag_date'];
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
                                            'disp_hapus'  => $user == 1 && strtolower($r->fields['source']) == 'perawat' ? true : false,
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
            $response_data['metadata']['message'] = 'Ok';
            $response_data['metadata']['code'] = 200;

            $response_data['response']['data'] = $data;

            // HANDLING UNTUK CPPT V5

           die(json_encode($response_data));

	}





	}

	auto_exec(__FILE__);
