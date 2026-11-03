<?php 

	# load class patient
	require_once('../patient.php');

	class patient_profile extends patient
	{
		function __construct(&$base)
		{
			parent::__construct($base);
		}

		function run(&$base)/*{{{*/
		{
      check_login($base);
			$submenu = $this->get_var('cmd');
	        if (method_exists($this,"sub_{$submenu}") && (!eregi('run',$submenu)))
	        {

	            $func = "sub_{$submenu}";
	            $this->$func($base);
	        }
	        else 
	            $this->index($base);
		}/*}}}*/

		function index(&$base)/*{{{*/
		{
      // $base->db->debug = true;

      $pid = $this->get_var('pid'); //demo
      $regnum = $this->get_var('regnum');
      $regpid = $this->get_var('regpid');
      if (($regnum != '') || ($regpid != ''))
      {
        if ($regnum != '')
        {
          $where = 'b.no_reg=?';
          $param = $regnum;
        }
        else
        {
          $where = 'b.regpid=?';
          $param = intval($regpid);
        }
        $sql = "SELECT a.photo,a.pid,a.email,a.mobile_nr,a.mobile_nr1,a.esign_uuid,a.primary_pid, a.ihs_pasien, a.is_send_satusehat FROM person a, regpatient b WHERE a.pid=b.pid AND $where";
        $rs = $base->db->Execute($sql, array($param));
        $photo = $this->show_person_photo($rs->fields['pid'],$rs->fields['photo'],50,50);
        $pid = $rs->fields['pid'];
      }
      else //gunakan pid sbg base
      {
        $sql = "SELECT a.photo,a.pid,b.no_reg,a.email,a.mobile_nr,a.mobile_nr1,a.esign_uuid,a.primary_pid, a.ihs_pasien, a.is_send_satusehat FROM person a LEFT JOIN regpatient b ON (a.pid=b.pid) WHERE a.pid=? ORDER BY regpid DESC LIMIT 1";
        $rs = $base->db->Execute($sql, array($pid));
        $regnum = $rs->fields['no_reg'];
        $photo = $this->show_person_photo($pid,$rs->fields['photo'],50,50);
      }

      $tpl = $base->_get_tpl('modules/patient/patient_profile/patient_profile.html');

      $sql = "SELECT MAX(regpid) AS last_regpid FROM regpatient WHERE pid = ?";
      $last_regpid = intval($base->db->Getone($sql, array($pid)));

      $reg_status = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE reg_status = 'dead' AND pid = ".$pid);
			$is_use_esign_configs = !empty($this->S['userdata']->esign_configs);
      $email = $rs->fields['email'] ? $rs->fields['email'] : '';
      $mobile_nr = $rs->fields['mobile_nr'] ? $rs->fields['mobile_nr'] : '';
      $esign_uuid = json_decode($rs->fields['esign_uuid']);
      $is_send_satusehat = $rs->fields['is_send_satusehat'];

      $use_konsol  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsol'");
      $use_single_rm  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_single_rm'");
    
      $jwt = create_token(null,600);
			$tpl->assign(array(
				'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
				'url' 		=> $kcfg['url'] . 'index5.php#templates/v5/modules',
        'PID'     => $pid,
        'REGNUM'  => $regnum,
        'PHOTO'   => $photo,
        'uniq'    => uniqid('',true),
        'JWT'     => $jwt,
        'LAST_REGPID'     => $last_regpid,
        'NAV'     => _getNav($base, $pid, $regnum, $jwt, $regpid),
        'hide_pasien_luar' => $pid == 0 ? 'hidden' : '',
        'DISP_BTN_DEAD' => !$reg_status ? 'hidden' : '',
        'ESIGN_NAME' => $email,
        'ESIGN_EMAIL' => $rs->fields['email'],
        'ESIGN_PHONE' => $rs->fields['mobile_nr1'],
        'IS_USE_ESIGN_CONFIGS' => $is_use_esign_configs == 't' ? '' : 'hidden',
        'hide_konsol' => $rs->fields['primary_pid'] ? '' : 'hidden', 
	'primary_pid' => $rs->fields['primary_pid'], 
	'ihs_pasien'  => $rs->fields['ihs_pasien'],
        'VDRIVER' => $this->S['userdata']->esign_configs->driver,
        'use_konsol' => $use_konsol == 't' ? '' : 'hidden',
        'use_single_rm' => $use_single_rm,
        'hide_button_send_konsol' => ($rs->fields['primary_pid'] && $use_single_rm == 't') ? 'hidden' : '', 
        'SATUSEHAT' => ($is_send_satusehat == 't') ? 'btn-danger' : 'btn-default',
        'DATA_SEND' => ($is_send_satusehat == 't') ? 'true' : 'false',
        'SID'     => MYSID
			));

      $catatan = $base->dbGetOne("SELECT vip_position FROM person WHERE pid = ".$pid);
      $tpl->assign(array(
        'CATATAN' => $catatan,
        'disp' => $catatan == '' ? 'none' : '',
      ));

      $rsa = $base->dbQuery("SELECT data FROM patient_alergi WHERE pid = $pid ORDER BY entry_time");
      if (!$rsa->EOF) {
          if(strpos($rsa->fields['data'], 'Tidak Ada Alergi') !== 0){
		  $tpl->assign(array(
                    'disp_alergi' => '',
                    'alergi pasien' => 'Pasien tidak memiliki alergi',
                  ));
		}else{
	          $tpl->assign(array(
        	    'disp_alergi' => '',
	            'alergi pasien' => 'Pasien memiliki alergi , klik ikon sebelah kanan untuk melihat informasi alergi pasien.',
		  ));      
	 }      
      }else{
        $tpl->assign(array(
            'disp_alergi' => 'none',
            'alergi pasien' => 'Pasien belum memiliki riwayat alergi di sistem',
          ));      
      }

      echo "<script>
              var _PID = ".$pid.";
              var _LAST_REGPID = ".$last_regpid.";
              var _DRIVER = '".$this->S['userdata']->esign_configs->driver."';
              var _EMAIL = '".$email."';
              var _MOBILE_NR = '".$mobile_nr."';
              var _REGISTRATION_URL = '".$esign_uuid->registration_url."';
              var _USE_SINGLE_RM = '".$use_single_rm."';
              var _SID = '".MYSID."';
            </script>";

	   	$tpl->echoParsedPage();
		}/*}}}*/

    function sub_edit ($base)/*{{{*/
    {
      $pid = intval($this->get_var('pid'));
      $sql = "SELECT a.photo,a.pid,b.no_reg FROM person a WHERE a.pid=?";
      $rs = $base->db->Execute($sql, array($pid));
      if ($rs->EOF)
      {
        $tpl = $base->getMessagePage($base->getLang('Profile not found!'));
        $tpl->echoParsedPage();
        return;
      }
      $photo = $this->show_person_photo($pid,$rs->fields['photo'],50,50);
			$tpl = $base->_get_tpl('modules/patient/patient_profile/patient_profile_edit.html');
      $jwt = create_token(null,600);

			$tpl->assign(array(
				'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
				'url' 		=> $kcfg['url'] . 'index5.php#templates/v5/modules',
        'PID'     => $pid,
        'REGNUM'  => $regnum,
        'PHOTO'   => $photo,
        'JWT'     => $jwt,
        'NAV'     => _getNav($base, $pid, $regnum, $jwt),
			));
	   	$tpl->echoParsedPage();

    }/*}}}*/

//====================api=====================
    function sub_apites(&$base)/*{{{*/
      {
        echo "Tes";
      }/*}}}*/
		function sub_apiGetProfile(&$base)/*{{{*/
		{
      // if ($this->S['userdata']->pid == 1) $base->db->debug=true;
       if($this->get_var('from')=='')
      {
        validate_token();
      }
      
      $pid= $this->get_var('pid');

      $field_custom = "format_rm(a.pid)";
      $use_single_rm  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_single_rm'");
      if($use_single_rm == 't'){
        $field_custom = "format_rm_konsol(a.pid)";
      }

      $sql = "SELECT replace(replace(replace(replace(age(a.date_birth)::VARCHAR,'years','Tahun'),'days','Hari'),'mons','Bulan'),'mon','Bulan') AS myage,$field_custom AS pidnum,to_char(a.date_birth,'DD Mon YYYY') AS birth_date
        , (CASE WHEN a.sex='f' THEN 'Perempuan' ELSE 'Laki-laki' END) AS mysex
        ,  COALESCE(a.birth_place,a.kabupaten)||' , ' ||to_char(a.date_birth,'DD Mon YYYY') AS place_birth
        ,to_char(a.date_birth,'DD-MM-YYYY') AS tgl_lahir, COALESCE(a.ph_code,'') || ' - ' || COALESCE(a.ph_nr,'') as notelp
        , COALESCE(a.contact_ph_code,'') || ' - ' || COALESCE(a.contact_ph_nr,'') as contact_notelp
        , COALESCE(a.ph_code_ktp,'') || ' - ' || COALESCE(a.ph_nr_ktp,'') as ph_dom
        , COALESCE(a.office_ph_code,'') || ' - ' || COALESCE(a.office_ph_nr,'') as ph_kantor
        , COALESCE(a.office_ph_code,'') || ' - ' || COALESCE(a.office_ph_nr,'') as ph_kantor2
        , a.name_real || ' ,' || COALESCE(a.title,'') as nama_pasien
        ,  a.* , bs.bsname, bs.bscolor ,a.office_ph_nr as office_ph_nr2,a.photo as photo2,b.name_real as orang_rs
        ,format_rm_konsol(a.primary_pid) as primary_pidnum
        FROM person a 
        LEFT JOIN blacklist_status bs ON bs.bsid = a.bsid
        LEFT JOIN person b ON b.pid::text = a.karyawan_rumah_sakit
        WHERE a.pid=?";
      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($pid));
			die(json_encode($rs->fields));
		}/*}}}*/

    function sub_apiGetActiveReg ($base)/*{{{*/
    {
      validate_token();

      // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $pid = $this->get_var('pid');

      $sql = "SELECT a.regpid,a.pid,(date(a.reg_date))as tgl_periksa,to_char(a.reg_date,'DD Mon YYYY') AS myregdate,
            a.is_perjanjian,b.did,b.dept_code,b.name_short,is_inpatient,reg_type,
            v_counter,a_counter, a.reg_status, a.konfirmasi_perawat,a.no_reg AS regnum,
            (CASE WHEN COALESCE(a.ifirm_id, 0) = 0 THEN 'UMUM' ELSE c.ifirm_name END) AS penjamin
          FROM regpatient a
          JOIN department b ON b.did=a.current_dept_nr
          LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id
          WHERE a.pid=? AND a.is_discharged=FALSE AND a.parent_regpid IS NULL
          ORDER BY a.regpid DESC";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($pid));
      $res = array();
      while ($rs->EOF !== true)
      {
        $res[] = $rs->fields;
        $rs->moveNext();
      }

			die(json_encode($res));

    }/*}}}*/

    function sub_apiCheckBillStatus ($base)/*{{{*/
    {
      validate_token();
      $pid = $this->get_var('pid');

      $res = $this->_check_bill_status($base, $pid);

			die(json_encode($res['status']));

    }/*}}}*/

    function sub_apiGetAdminMenu($base)/*{{{*/
    {
      # validate_token();

      $pid = $this->get_var('pid');      
      $rsRMAktif = _cekRMAktif($base, $pid);

      $rs_cb = _cekRM_backup($base, $pid);

      if(!$rsRMAktif->EOF) {     
        $res['rec'][] = array(
                        'title_menu' => 'Pasien ini tidak diaktifkan dan dialihkan ke : <br>No RM : '.$rsRMAktif->fields['norm'].'<br>Nama : ' . $rsRMAktif->fields['name_real'],
                        'link'    => '',
                      );
        //E: cv
      } else if(!$rs_cb->EOF && $rs_cb->fields['status_backup']=='0'){
        $res['rec'][] = array(
                        'title_menu' => 'Pasien dengan no. rm <strong>'.$rs_cb->fields['norm'].'</strong><br>sudah di non aktifkan<br>Tanggal backup : <strong>'.date('d M Y H:i',strtotime($rs_cb->fields['backup_time'])).'</strong><br>User backup : <strong>'.$rs_cb->fields['user'].'</strong><br><strong>Silakan lakukan restore atau<br> edit data identitas untuk mengaktifkan<br>nomor RM ini</strong>',
                        'link'    => '',
                      );
        //E: cv
      } else {      
        //cek 'dead'
        $dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid={$pid} AND reg_status='dead'");
        $data_app = $base->dbQuery("SELECT * FROM perjanjian WHERE pid = {$pid} AND pid <> 0 AND date(tgl_janji) = date(now())");

        if (!$data_app->EOF) {
	$arrlistmenu = array();
	$arrlistmenu['Radiologi'] = $base->kcfg['listmenu']['Radiologi'];
	$arrlistmenu['Laboratorium'] = $base->kcfg['listmenu']['Laboratorium'];

          $d = date('d',strtotime($data_app->fields['tgl_janji']));
          $m = date('m',strtotime($data_app->fields['tgl_janji']));
          $y = date('Y',strtotime($data_app->fields['tgl_janji']));
          $h = date('H',strtotime($data_app->fields['tgl_janji']));
          $i = date('i',strtotime($data_app->fields['tgl_janji']));
          $arrlistmenu['Pasien Memiliki Perjanjian Hari Ini'] = 'main.php?mod=patient_admit&tipe=1&pid='.$data_app->fields['pid'].'&dsid='.$data_app->fields['dsid'].'&did='.$data_app->fields['did'].'&doctor_id='.$data_app->fields['doctor_id'].'&d='.$d.'&m='.$m.'&y='.$y.'&h='.$h.'&i='.$i.'&peid='.$data_app->fields['peid'].'&'.MYSID;

					foreach($arrlistmenu AS $key => $value)
					{
						$res['rec'][] = array(
							'title_menu' => $key,
							'onclick'    => 'window.location.assign(\''.$value.'\');',
						);
					}
          $res['title_header'] = 'Note';
          $res['tipe'] = 'appointment';
        }else{
          if (!$dead)
          {     

	    $is_blacklist = $base->dbGetOne("SELECT is_blacklist FROM person WHERE pid={$pid}");
                  if($is_blacklist == 't'){
                $ket_blacklist = $base->dbGetOne("SELECT ket_blacklist FROM person WHERE pid={$pid}");
                $maxregpid = $base->dbGetOne("SELECT max(regpid) FROM regpatient WHERE pid=$pid");
                $res['title_header'] = 'Note';
                $res['tipe'] = 'dead';
                $res['rec'][] = array(
                         #'title_menu' => 'Perkembangan Ra-In',
                'title_menu' => 'Pasien Blacklist Catatan : '.$ket_blacklist,
                'link'      => '?mod=patient_ops&cmd=select_catper&regpid='.$maxregpid.'&pid='.$pid.'&'.MYSID,
                'pid'       => $pid,
                'regpid'    => $maxregpid,
                'sid'       => MYSID
                );
          }else{
  
            $blocked = check_is_blocked($base, $pid);

            if($blocked)
            {
							$arrlistmenu = array();
							$arrlistmenu['Radiologi'] = $base->kcfg['listmenu']['Radiologi'];
							$arrlistmenu['Laboratorium'] = $base->kcfg['listmenu']['Laboratorium'];
							$arrlistmenu['Radiotherapy'] = $base->kcfg['listmenu']['Radiotherapy'];

							foreach($arrlistmenu AS $key => $value)
							{
								$res['rec'][] = array(
									'title_menu' => $key,
									'onclick'    => 'window.location.replace(\''.$value.'\');',
								);
							}

              $res['title_header'] = 'Note';
              $res['rec'][] = array(
                'title_menu' => 'Diblokir oleh sistem<br>(Masih ada registrasi Rawat Inap Aktif)',
                'link'    => '',
              );
            }
            else
            {

              $is_doc = $base->dbGetOne("SELECT is_doctor FROM person WHERE pid={$this->S['userdata']->pid}");
              if($is_doc=='t')
              {

                $arrlistmenu = $base->kcfg['listmenu'];

                // plus unit penunjang lainnya
                $sql_os = "SELECT did,name_short FROM department WHERE dept_type='1' AND is_dept_list='3' ORDER BY name_short";
                $rsos = $base->dbquery($sql_os);

                while(!$rsos->EOF) {

                  $arrlistmenu[$rsos->fields['name_short']] = 'onclick="alert(\'Akses ditolak!!\'); return false;";';

                  $rsos->moveNext();
                }

                foreach($arrlistmenu AS $key => $value)
                {
                  if ( in_array($key, array("Rawat Inap","Poliklinik","IGD","One Day Care (ODC)")) && $pid == 0 ) { continue; }

									if ( in_array($key, array("One Day Care (ODC)")) ) { continue; }

                  if ( in_array($key, array("Hospital Facility")) && $pid != 0 ) { continue; }

                  $res['rec'][] = array(                    
                                    'title_menu' => $key,
                                    'onclick'    => 'onclick="alert(\'Akses ditolak!!\'); return false;";',
                                  );
                }
              }
              else 
              {

                $arrlistmenu = $base->kcfg['listmenu'];

                // plus unit penunjang lainnya
                $sql_os = "SELECT did, initcap(name_short) as name_short, dept_code FROM department WHERE dept_type='1' AND is_dept_list='3' ORDER BY name_short";
                $rsos = $base->dbquery($sql_os);

                while(!$rsos->EOF) {

                  if ($rsos->fields['dept_code'] == 'cssd') {
                    $arrlistmenu[$rsos->fields['name_short']] = "main.php?mod=patient_admit_cssd&cmd=admit_cssd_dev&is_perj=false&pid='+pid+'";
                  } else {
                    $arrlistmenu[$rsos->fields['name_short']] = "main.php?mod=patient_admit_other_support&did=".$rsos->fields['did']."&pid='+pid+'";
                  }

                  $rsos->moveNext();
                }

                //B: mobile_jknv2_new
                $block_nik = $block_hp = 'f';
                $rs_np = $base->dbQuery("SELECT nat_id_nr, mobile_nr1 FROM person WHERE pid = ".$pid);
                $nik = $rs_np->fields['nat_id_nr'];//$base->dbGetOne("SELECT nat_id_nr FROM person where pid = $pid");
                $no_hp = $rs_np->fields['mobile_nr1'];

                if(trim($nik) == '' || trim($nik) == '-') $block_nik = 't';
                if(trim($no_hp) == '') $block_hp = 't1';
                if(trim($no_hp) != ''){
                  $str_no_hp = preg_replace('/[0-9]+/', '', trim($no_hp));
                  if($str_no_hp != '') $block_hp = 't2'; // jika ada karakter selain angka
                }
                //E: mobile_jknv2_new

                if ($this->S['userdata']->pid == 1)
                {
                  // $this->myprint_r($base->kcfg['listmenu']);
                }

                
                $cek_lab = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 4");
                $cek_igd = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 5");
                $cek_rad = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 6");
                $cek_fis = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 7");
                $cek_ranap = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 15");
                $cek_mcu = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 17");
                $cek_hemo = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 19");

                foreach($arrlistmenu AS $key => $value)
                {
                  if ( in_array($key, array("Rawat Inap","Poliklinik","IGD","One Day Care (ODC)")) && $pid == 0 ) { continue; }

									if ( in_array($key, array("One Day Care (ODC)")) ) { continue; }

//                  if ( in_array($key, array("Hospital Facility")) && $pid != 0 ) { continue; }

                  if ($cek_lab != 't') {
                    if ( in_array($key, array("Laboratorium"))) { continue; }                  
                  }

                  if ($cek_igd != 't') {
                    if ( in_array($key, array("IGD"))) { continue; }                  
                  }

                  if ($cek_rad != 't') {
                    if ( in_array($key, array("Radiologi"))) { continue; }                  
                  }

                  if ($cek_fis != 't') {
                    if ( in_array($key, array("Fisioterapi"))) { continue; }                  
                  }

                  if ($cek_ranap != 't') {
                    if ( in_array($key, array("Rawat Inap"))) { continue; }                  
                  }

                  if ($cek_mcu != 't') {
                    if ( in_array($key, array("Medical Checkup"))) { continue; }                  
                  }

                  if ($cek_hemo != 't') {
                    if ( in_array($key, array("Hemodialisa"))) { continue; }                  
                  }

                  if($key=='IGD') $value .='&tipe=1';

                  //B: mobile_jknv2_new
                  if($block_hp != 'f' && $pid != '0'){
                    if($block_hp == 't1') $msg_blok = 'Nomor HP Tidak Boleh Kosong';
                    else $msg_blok = 'Nomor HP Tidak Sesuai';

                    $res['rec'][] = array(
                      'title_menu' => $key,
                      'onclick'    => 'alert(\''.$msg_blok.'\');$(\'#edit_data_pasien_only\').click();return false;',
                    );
                  }elseif($block_nik == 't' && $pid != '0'){
                    $res['rec'][] = array(
                      'title_menu' => $key,
                      //'onclick'    => 'alert(\'Mohon Lengkapi data NIK Pasien\');window.location.replace(\'index.php?mod=person_add&pid='.$pid.'&' . MYSID. '\');',
                      'onclick'    => 'alert(\'Mohon Lengkapi data NIK Pasien\');$(\'#edit_data_pasien_only\').click();return false;',
                    );
                  }else {
                  //E: mobile_jknv2_new
                    $res['rec'][] = array(
											'title_menu' => $key,
											'onclick'    => 'window.location.replace(\''.$value.'\');',
										);
                  }  // mobile_jknv2_new
                }
              }
            }
					}
          } else {          
            $maxregpid = $base->dbGetOne("SELECT max(regpid) FROM regpatient WHERE pid=$pid");
            $res['title_header'] = 'Note';
            $res['tipe'] = 'dead';
            $res['rec'][] = array(
              #'title_menu' => 'Perkembangan Ra-In',
              'title_menu' => 'Pasien sudah meninggal',
              'link'      => '?mod=patient_ops&cmd=select_catper&regpid='.$maxregpid.'&pid='.$pid.'&'.MYSID,
              'pid'       => $pid,
              'regpid'    => $maxregpid,
              'sid'       => MYSID
            );
          } 
        }
      }

      die(json_encode($res));

    }/*}}}*/

		function sub_apiGetMedicine(&$base)/*{{{*/
		{
      validate_token();
      $regnum = $this->get_var('regnum');
      $pid = $this->get_var('pid');
      if ($regnum != '')
      {
        $where = "h.no_reg=?";
        $param = $regnum;
      }      
      else
      {
        $where = "a.norm=?";
        $param = $pid;
      }



      $sql = "SELECT (CASE WHEN g.kode_brg IS NULL THEN e.nama_brg ELSE 'Puyer:'||e.nama_brg END) AS obat, to_char(a.tanggal,'DD Mon YYYY') AS tgl,b.signa
        FROM regpatient h,transaksi a, transaksi_d b LEFT JOIN transaksi_puyer_d g ON (b.kode_trans_d=g.kode_trans_d), mst_barang e
        WHERE a.kode_trans=b.kode_trans AND e.kode_brg=(CASE WHEN g.kode_brg IS NOT NULL THEN g.kode_brg ELSE b.kode_brg END)
        AND a.noreg=h.regpid
        AND {$where}
        GROUP BY (CASE WHEN g.kode_brg IS NULL THEN e.nama_brg ELSE 'Puyer:'||e.nama_brg END) ,a.tanggal,b.signa
        ORDER BY a.tanggal DESC";
      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($param));
      $res = array();
      while (!$rs->EOF)
      {
        $res[] = $rs->fields;
        $rs->moveNext();
      }

			die(json_encode($res));
		}/*}}}*/

		function sub_apiGetOperation(&$base)/*{{{*/
		{
      validate_token();
      $pid= $this->get_var('pid',0);
      $sql = "SELECT tdkname,to_char(tgl_operasi,'DD Mon YYYY') AS tgl
        FROM or_order a, or_order_tdk b, or_tindakan c, regpatient d
        WHERE a.ooid=b.ooid AND b.otdkid=c.otdkid AND a.regpid=d.regpid AND d.pid=?
        ORDER BY tgl_operasi DESC";
      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($pid));
      $res = array();
      while (!$rs->EOF)
      {
        $res[] = $rs->fields;
        $rs->moveNext();
      }

			die(json_encode($res));
		}/*}}}*/

		function sub_apiGetLabRad(&$base)/*{{{*/
		{
      validate_token();
      $pid= $this->get_var('pid');
      $regnum= $this->get_var('regnum');
      if ($regnum != '')
      {
        $where = "g.no_reg=?";
        $param = $regnum;
      }      
      else
      {
        $where = "g.pid=?";
        $param = $pid;
      }


      $sql = "SELECT f.lpname,a.result, nnormal, f.lpsatuan,h.order_date
      FROM laboratory_order_chem_detail a,laboratory_param_detail b 
      , laboratory_param f, regpatient g, laboratory_order_chem h
      WHERE {$where}
      AND a.lpid_parent=b.lpid_parent AND a.lpid=b.lpid 
      AND f.lpid=b.lpid AND a.locid=h.locid AND h.regpid=g.regpid
      AND a.result <> ''
      Order by h.order_date,a.lodid
      ";
      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($param));
      $res = array();
      while (!$rs->EOF)
      {
        $res[] = $rs->fields;
        $rs->moveNext();
      }

			die(json_encode($res));
		}/*}}}*/


		function sub_apiUpdateProfile(&$base)/*{{{*/
		{
      validate_token();
      $data = $_POST;
      if (!is_array($data)) $data = $_GET;
      //sesuaikan data yg gaboleh diubah
      $notchanged = array('death_date','death_encounter_nr','death_cause','death_cause_code','is_dead','is_emp','is_doctor','is_nurse','history','modify_id','modify_time','create_id','create_time','is_del','is_doc_tamu','name_nick','ttid','is_person_listed','modify_id_listed','modify_time_listed','member_id','member_date','merge_pid','merge_by','status_id','lastvisit_date','merge_note','old_rm','tmid','sutri_nat_id_nr','is_backup','status_backup','pbid','fgid','vip','karyawan_rumah_sakit','is_pemutihan','user_putih','time_putih');
      foreach ($notchanged as $k=>$v)
      {
        if (isset($data[$v]))
          unset($data[$v]);
      }

      $pid= $this->get_var('pid');
      $sql = "SELECT * FROM person WHERE pid=?";
      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $rs = $base->db->Execute($sql,array($pid));

      $sql2 = $base->db->getUpdateSQL($rs,$data);

      $base->db->beginTrans();
      $ok = $base->db->Execute($sql2,array($pid));
      if ($ok) $base->db->commitTrans();
      else $base->db->rollbackTrans();

      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($pid));
			die(json_encode($rs->fields));
		}/*}}}*/

    function sub_form_ringkasan_pasien_pulang_meninggal ($base)/*{{{*/
    {
      $tpl = $base->_get_tpl('modules/patient/patient_profile/form_ringkasan_pasien_pulang_meninggal.html');

      loadClass('dateparse');
      $dp = New DateParse;
      $pid = intval($this->get_var('pid'));
      $no_rm = $this->get_medical_record_id($pid);
      $relpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
      $jwt = create_token(null, 600);

      $sql = "SELECT pid, name_real, nat_id_nr AS nik, sex, birth_place AS temp_lhr,
                TO_CHAR(date_birth, 'DD-MM-YYYY') AS tgl_lhr, religion, addr_str1 AS addr,
                kelurahan, kecamatan, kabupaten, addr_zip AS kode_pos,
                COALESCE(ph_code,'') || ' - ' || COALESCE(ph_nr,'') AS telp
              FROM person
              WHERE pid = ?";
      $rs_info = $base->db->Execute($sql, array($pid));

      $sql = "SELECT MAX(regpid) AS last_regpid FROM regpatient WHERE pid = ?";
      $last_regpid = intval($base->db->Getone($sql, array($pid)));

      $sql = "SELECT no_reg FROM regpatient WHERE regpid = ?";
      $last_regnum = intval($base->db->Getone($sql, array($last_regpid)));

      $sql = "SELECT * FROM ringkasan_pulang_meninggal WHERE pid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql, array($pid));

      if (!$rs->EOF)
      {
        $form_data = json_decode($rs->fields['data_ringkasan']);

        $data_form = array();
        $data_form['no_kematian'] = $rs->fields['no_kematian'];
        foreach ($form_data as $k => $v)
        {
          $data_form[$k] = str_replace(array("'", '"'), '', $v);
          $data_form[$k] = str_replace('\\', '/', $data_form[$k]);
        }

        $data_ringkasan = json_encode($data_form);

        # set javascript variable
        echo "<script>var _MYDATA = '".$data_ringkasan."';</script>";
      }

      $sqld = "SELECT nama, pid FROM list_dokter WHERE is_discharged = 'f' AND is_dead = 'f' ORDER BY UPPER(nama)";
      $rsd = $base->dbQuery($sqld);

      if ($rsd->EOF) $opt_doctor = '';

      while (!$rsd->EOF)
      {
        $opt_doctor .= '<option value="'.$rsd->fields['pid'].'">'.$rsd->fields['nama'].'</option>';

        $rsd->MoveNext();
      }

      $this->_infors($base, $tpl);

      $rscode = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'kode_rs'");
      $rsname = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
      $rsname_short = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name_sort'");
      $rscity = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'city'");

      $tpl->Assign(array(
        'RELPATH'           => $relpath,
        'PROFILE_HEADER'    => _getProfilePasientHeader($base, $pid, $last_regnum, $jwt, $last_regpid),
        'NAV'               => _getNav($base, $pid, $last_regnum, $jwt, $last_regpid),
        'OPT_DOCTOR'        => $opt_doctor,
        'OPT_DAY'           => $dp->get_combo_option_date(date('d')),
        'OPT_MONTH'         => $dp->get_combo_option_month(date('m')),
        'OPT_YEAR'          => $dp->get_combo_option_year(date('Y'), date('Y') - 2, date('Y')),
        'RND'               => uniqid('', true),
      ));

      # set javascript variable
      echo "<script>
              var _PATH = '".$relpath."';
              var _JWT = '".$jwt."';
              var _PID = '".$pid."';
              var _LAST_REGPID = '".$last_regpid."';
              var _LAST_REGNUM = '".$last_regnum."';
              var _RSCODE = '".$rscode."';
              var _RSNAME = '".$rsname."';
              var _RSNAME_SHORT = '".$rsname_short."';
              var _RSCITY = '".$rscity."';
              var _NORM = '".$no_rm."';
              var _NAMA_PASIEN = '".strtoupper($rs_info->fields['name_real'])."';
              var _NIK = '".$rs_info->fields['nik']."';
              var _SEX = '".$rs_info->fields['sex']."';
              var _TEMP_LHR = '".$rs_info->fields['temp_lhr']."';
              var _TGL_LHR = '".$rs_info->fields['tgl_lhr']."';
              var _RELIGION = '".ucfirst(strtolower($rs_info->fields['religion']))."';
              var _ADDR = '".$rs_info->fields['addr']."';
              var _KEL = '".ucfirst(strtolower($rs_info->fields['kelurahan']))."';
              var _KEC = '".ucfirst(strtolower($rs_info->fields['kecamatan']))."';
              var _KAB = '".ucfirst(strtolower($rs_info->fields['kabupaten']))."';
              var _KODE_POS = '".$rs_info->fields['kode_pos']."';
              var _TELP = '".$rs_info->fields['telp']."';
            </script>";

      $tpl->echoParsedPage();
    } /*}}}*/

    function sub_apiInsertRingkasanPulangDead (&$base) /*{{{*/
    {
      // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

      $base->kcfg['soft_error'] = true;
      $base->db->BeginTrans();

      $pid = $this->get_var('pid', 0);
      $regpid = $this->get_var('regpid', 0);
      $userid = $_SESSION["userdata"]->pid;

      $form_data = array();
      foreach ($this->P as $k => $v)
      {
        $form_data[$k] = str_replace(array("'", '"', '?'), '`', $v);
        $form_data[$k] = str_replace('\\', '/', $form_data[$k]);
      }

      $sql = "SELECT * FROM ringkasan_pulang_meninggal WHERE pid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql, array($pid));

      $record = array();
      $record['pid']            = $pid;
      $record['regpid_dead']    = $regpid;
      $record['data_ringkasan'] = json_encode($form_data);

      if ($rs->EOF)
      {
        $format_kode = '/'.date('m/Y');

        $generate_no = intval($base->dbGetOne("SELECT MAX(split_part(no_kematian, '/', 1))
                                              FROM ringkasan_pulang_meninggal
                                              WHERE no_kematian LIKE '%' || '$format_kode' || '%' AND LENGTH(no_kematian) > 11")) + 1;

        $no_kematian = str_pad($generate_no, 3, "0", STR_PAD_LEFT).$format_kode;

        $record['no_kematian']  = $no_kematian;
        $record['create_id']    = $userid;
        $record['modify_id']    = $userid;

        $sqli = $base->db->GetInsertSQL($rs, $record);
        $ok = $base->dbQuery($sqli);
      }
      else
      {
        $sql = "INSERT INTO ringkasan_pulang_meninggal_history SELECT *, $userid, NOW(), 'Update' FROM ringkasan_pulang_meninggal WHERE pid = ?";
        $ok = $base->db->Execute($sql, array($pid));

        $record['modify_id']    = $userid;
        $record['modify_time']  = 'NOW()';

        $sqli = $base->db->GetUpdateSQL($rs, $record);
        if ($ok) $ok = $base->db->Execute($sqli, array($pid));
      }

      if ($base->db->debug == true)
      {
        $base->db->RollbackTrans();

        $data['success']    = false;
        $data['title']      = 'Peringatan';
        $data['msg']        = 'Ringkasan Pasien Pulang Meninggal Sedang Di Debug Developer';

        header('Content-Type: application/json');
        die(json_encode($data));
      }

      if (!$ok)
      {
        $base->db->RollbackTrans();

        $data['success']    = false;
        $data['title']      = 'Peringatan';
        $data['msg']        = 'Ringkasan Pasien Pulang Meninggal Gagal Disimpan';
      }
      else
      {
        $base->db->CommitTrans();

        $data['success']    = true;
        $data['title']      = 'Informasi';
        $data['msg']        = 'Ringkasan Pasien Pulang Meninggal Berhasil Disimpan';
      }

      $base->kcfg['soft_error'] = false;

      header('Content-Type: application/json');
      die(json_encode($data));
    } /*}}}*/

    function sub_apiDelChkRingkasanPulangDead (&$base) /*{{{*/
    {
      if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

      $pid = $this->get_var('pid');
      $notes = $this->get_var('notes');
      $userid = $_SESSION['userdata']->pid;

      $sql = "SELECT is_discharged FROM regpatient WHERE regpid = ?";
      $is_discharged = $base->db->GetOne($sql, $regpid);

      if ($is_discharged == 't') $data['status'] = 'discharge';
      else
      {
        $base->kcfg['soft_error'] = true;
        $base->db->BeginTrans();

        $sql = "INSERT INTO ringkasan_pulang_meninggal_history SELECT *, $userid, NOW(), '$notes' FROM ringkasan_pulang_meninggal WHERE pid = ?";
        $ok = $base->db->Execute($sql, array($pid));

        $sql = "DELETE FROM ringkasan_pulang_meninggal WHERE pid = ?";
        if ($ok) $ok = $base->db->Execute($sql, array($pid));

        if ($base->db->debug == true)
        {
          $base->db->RollbackTrans();

          $data['status'] = 'debug';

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
      }

      header('Content-Type: application/json');
      die(json_encode($data));
    } /*}}}*/

    function sub_printRingkasanPulangDead (&$base) /*{{{*/
    {
      // $base->db->debug = true;

      $tpl = $base->_get_tpl('modules/patient/printFormPatient.html');

      $tpl2 = $base->_get_tpl('modules/patient/patient_profile/printRingkasanPulangDead.html');

      loadClass('dateparse');
      $dp = New DateParse;

      $pid = intval($this->get_var('pid'));
      $regnum = $this->get_var('regnum');
      $regpid = intval($this->get_var('regpid'));

      $sql = "SELECT pid, name_real, nat_id_nr AS nik, sex, birth_place AS temp_lhr,
                TO_CHAR(date_birth, 'DD-MM-YYYY') AS tgl_lhr, religion, addr_str1 AS addr,
                kelurahan, kecamatan, kabupaten, addr_zip AS kode_pos,
                COALESCE(ph_code,'') || ' - ' || COALESCE(ph_nr,'') AS telp
              FROM person
              WHERE pid = ?";
      $rs_info = $base->db->Execute($sql, array($pid));

      $sql = "SELECT * FROM ringkasan_pulang_meninggal WHERE pid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql, array($pid));

      if (!$rs->EOF)
      {
        $data = json_decode($rs->fields['data_ringkasan']);
        foreach ($data as $k => $v)
        {
          if (is_array($v))
          {
            $s = '';
            foreach ($v as $kk => $vv)
            {
              if ($s != '') $s .= ";";

              $s .= $vv;
            }

            $t[$k] = $s;
          }
          else
          {
            if ($k == 'dokter_menerangkan1' || $k == 'dokter_menerangkan2' || $k == 'dokter_merawat') $v = $this->_get_doctor_name($base, $v);

            $t[$k] = nl2br($v);
          }
        }

        $tpl2->assign($t);
      }

      $tpl->assign('DATA_BODY', $tpl2, 'template');

      $tpl->assign(array(
        'PATH_ASSETS'               => '../../../../../',
      ));

      $this->_infors($base, $tpl);

      $tpl->echoParsedPage();
    } /*}}}*/

    function sub_apiCheckCertificateEsign(&$base)
    {
      loadClass('esign');
      $this->cfg = json_decode($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='esign_configs'"));

      $es = new esign('peruri', $this->cfg);
      $cek = $es->check_user($this->get_var('esign_name'));
        if($cek['status']=='ok')
        {
            $ret = array(
                'status' => 'ok',
                'msg'    => 'User ditemukan',
                'data'   => $cek['data']
            );
        }
        else
        {
            $ret = array(
                'status' => 'error',
                'msg'    => $cek['msg']
            );
        }

        echo json_encode($ret);
        exit;
    } /*}}}*/

    function sub_apiGenerateOnboardingLink(&$base)
    {
      loadClass('esign');
      $this->cfg = json_decode($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='esign_configs'"));

      $es = new esign('peruri', $this->cfg);
      $cek = $es->generate_onboarding_link($this->get_var('esign_name'));
        if($cek['status']=='ok')
        {
            $ret = array(
                'status' => 'ok',
                'msg'    => 'Berhasil generate onboarding link',
                'data'   => $cek['data']
            );
        }
        else
        {
            $ret = array(
                'status' => 'error',
                'msg'    => $cek['msg']->resultDesc
            );
        }

        echo json_encode($ret);
        exit;
    }
	}

	auto_exec(__FILE__);
