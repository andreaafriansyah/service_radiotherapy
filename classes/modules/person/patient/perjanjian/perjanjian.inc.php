<?php
/**
  * @author Adit(a_d_i_t[at]yahoo[dot]com)
  * last: Mon March  8, 18:00:00 WIB 2004
  * Updated: Tue, Oct 05, 2004 14:35:10 Firman Wandayandi <firman@php.net>
*/
loadclass('dateparse');
class perjanjian extends Patient
{
  var $modname = 'Pasien Perjanjian';
  var $errmsg = '';
	
  function perjanjianxxx(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Pasien Perjanjian: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
		      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Pasien Perjanjian: no submenu '$submenu' function");
    return $this;
	
  }
  /*}}}*/

  //B: cv, 28-10-14, bikin controller biar gak usah bikin file xml yang banyak
	
	function perjanjian(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("no submenu '$submenu' function");
		return $this;
	} /*}}}*/
    //E:cv


  function sub_cari_janji($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('search_janji.html');
	$doctor_id = $this->get_var('doctor_id');
	$did = $this->get_var('did');
	$is_inpatient = $this->get_var('is_inpatient');
	#$is_mobile = $this->get_var('is_mobile');
	$asal_booking = $this->get_var('asal_booking', '');
	$kode_booking = $this->get_var('kode_booking');
	$stat_penjamin = $this->get_var('stat_penjamin');
	$stat_pasien = $this->get_var('stat_pasien');
	$nik = $this->get_var('nik');
	
	//List Dokter
	$sql_dok = "SELECT nama,pid FROM list_dokter order by nama";
	$rs_dok = $base->dbquery($sql_dok);
	$cb_dok = $rs_dok->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox"');
	
	// departemen || poly //edit icep
	//$sql 	 = "SELECT name_formal,did FROM department WHERE is_sub_dept='t' ORDER BY LOWER(name_formal)";
    //$sql 	 = "SELECT name_formal,did FROM department WHERE is_dept_list IN ('2') AND  is_del = FALSE AND is_inactive = FALSE ORDER BY LOWER(name_formal)";	
	//$rs_dept = $base->dbQuery($sql);
	$rs_dept = $this->_get_data_department($base, 'f', '0', 't');
	$cb_dept = $rs_dept->getMenu2('did',$did,true,false,0,'class="textbox"');
	
	// tanggal and jam 
	$dp = new dateparse;
	$d=$this->get_var('d',date("d"));
	$m=$this->get_var('m',date("m"));
	$y=$this->get_var('y',date("Y"));
	$dd=$this->get_var('dd',date("d"));
	$mm=$this->get_var('mm',date("m"));
	$yy=$this->get_var('yy',date("Y"));
/*	$h1=$this->get_var('h1','00');
	$i1=$this->get_var('i1','00');
	$h2=$this->get_var('h2','23');
	$i2=$this->get_var('i2','59');
*/		
	$start = $y."-".$m."-".$d;
	$end = $yy."-".$mm."-".$dd;
	$tgl1=$this->get_var('tgl1',date("d-m-Y"));
	$tgl2=$this->get_var('tgl2',date("d-m-Y"));
	// -------------------
		
    //add cv 161116, list kelas
    $hcid = $this->get_var('hcid');
	$sql_kelas= "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' AND status <> '2' and hcid!=0 ORDER BY urutan";
	$rs_kelas = $base->dbquery($sql_kelas);
	$cb_kelas = $rs_kelas->getMenu2('hcid',$hcid,true,false,0,'class="textbox" id="hcid" ');

	$rs_penj = $base->dbQuery("SELECT 'Belum Verifikasi','x' 
														UNION ALL 
														SELECT 'Approved','t' 
														UNION ALL 
														SELECT 'Rejected','f' 
														");
	$CBVERIF_PENJAMIN = $rs_penj->getMenu2('stat_penjamin',$stat_penjamin,true,false,0,'class="textbox" id="stat_penjamin" ');	

	$rs_pas = $base->dbQuery("SELECT 'Belum Konfirmasi','f' 
														UNION ALL 
														SELECT 'Sudah Konfirmasi','t'
														");
	$CBVERIF_PASIEN = $rs_pas->getMenu2('stat_pasien',$stat_pasien,true,false,0,'class="textbox" id="stat_pasien" ');	

  $rs_asal = $base->dbQuery("SELECT '- Semua -', '' UNION ALL
    SELECT 'Mobile Apps', 'mobile' UNION ALL
    SELECT 'KiosK', 'kiosk' UNION ALL
    SELECT 'On Call', 'on-call' UNION ALL
    SELECT 'Website', 'website' UNION ALL
    SELECT 'Alo Doc', 'alodoc' UNION ALL
    SELECT 'JKN Mobile', 'jkn_mobile' UNION ALL
    SELECT 'Rencana Kontrol JKN', 'rencana_kontrol_jkn' UNION ALL
    SELECT 'On Site', 'other' UNION ALL
    SELECT 'Chatbot', 'Chatbot'");
  $CBASAL_BOOKING = $rs_asal->getMenu2('asal_booking',$asal_booking,false,false,0,'class="textbox" id="asal_booking" ');

    $tpl->assign(array(
          //'AHREF'   => '?' . MYSID,
          'AHREF'   => '?mod=patient_perjanjian&is_inpatient='.$is_inpatient.'&' . MYSID,
			'SID'	=> MYSID,
		'INPATIENT'	=> $is_inpatient,	
		#'CHK_MOBILE0'	=> $is_mobile == '' ? 'selected="selected"' : '',	
		#'CHK_MOBILE1'	=> $is_mobile == 't' ? 'selected="selected"' : '',	
		#'CHK_MOBILE2'	=> $is_mobile == 'f' ? 'selected="selected"' : '',	

    'CBASAL_BOOKING'  => $CBASAL_BOOKING,

		'VDOCTOR'	=> $cb_dok,
		'VDEPT'		=> $cb_dept,
		'tgl1'		=> $tgl1,
		'tgl2'		=> $tgl2,
		'DD'		=> $dp->get_combo_option_date($d),
		'MM'		=> $dp->get_combo_option_month_long($m),
		'YY'		=> $dp->get_combo_option_year($y,$y-5,$y+5),
		'DDD'		=> $dp->get_combo_option_date($dd),
		'MMM'		=> $dp->get_combo_option_month_long($mm),
		'YYY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
/*		'H1'		=> $dp->get_combo_option_hour($h1),
		'I1'		=> $dp->get_combo_option_minute($i1),
		'H2'		=> $dp->get_combo_option_hour($h2),
		'I2'		=> $dp->get_combo_option_minute($i2),
*/		
  		'NAMA'    => $base->getLang('Nama'),
        'ALAMAT'  => $base->getLang('Alamat'),
        'FIND'    => '&nbsp;'.$base->getLang('Cari').'&nbsp;',
        'HIDDEN'  => "<input type=hidden name=mod value='patient_perjanjian'>",
		
		'Pilih_Nama_Dokter'    => $base->getLang('Pilih Nama Dokter'),
        'Departemen'  => $base->getLang('Departemen'),
		'Tanggal'    => $base->getLang('Tanggal'),
        'Jam'  => $base->getLang('Jam'),
		'S/D'    => $base->getLang('S/D'),
        'Pencarian_Lebih_Lanjut'  => $base->getLang('Pencarian Lebih Lanjut'),
		
        'TITLE'   => $base->getLang('Cari Pasien Perjanjian'),
        
        'CB_KELAS'  => $cb_kelas, //add cv 161116
        'DSP_KLS'   => ($is_inpatient == 't' && $is_odc != 't')? '' : 'none', //add cv 161116    

        'pid' => $this->get_var('pid'),
        'nama' => $this->get_var('nama'),
        'alamat' => $this->get_var('alamat'),
        'nik' => $this->get_var('nik'),
        'kode_booking' => $this->get_var('kode_booking'),
        'CBVERIF_PENJAMIN' => $CBVERIF_PENJAMIN,
        'CBVERIF_PASIEN' => $CBVERIF_PASIEN,

				// B: mobile_jknv2_new
				'VREFF'	    => $this->get_var('no_reff_mobile'),
				'VKODEBOOK' => $this->get_var('kode_booking_jkn'),
				'CHKJUSTJKN'	=> ($this->get_var('is_just_jkn') == 't') ? 'checked' : '' ,
				'VKARTU_JKN' => $this->get_var('no_kartu_jkn'),
				//E: mobile_jknv2_new

    ));
        

    $this->tpl = $tpl;
  }/*}}}*/
  
	function sub_menu_sub_perjanjian($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub2.html");
    $tpl->Assign(array(
      'SUBMODULENAME' => $this->modname));

    $tpl->defineDynamicBlock('lst');
    $menus = array(
				/*
				$base->getLang('Pasien Perjanjian Rawat Jalan') => '?mod=patient_perjanjian_new&is_inpatient=f&' . MYSID,
     			//$base->getLang('Pasien Perjanjian Entry Hari Ini') => '?mod=patient_perjanjian_hari_ini&' . MYSID,
     			$base->getLang('Pasien Perjanjian Rawat Inap') => '?mod=patient_perjanjian_new&is_inpatient=t&' . MYSID);
				*/
          //$base->getLang('Registrasi Perjanjian') => '?mod=perjanjian&' . MYSID,
				$base->getLang('Pasien Perjanjian Rawat Jalan') => '?mod=patient_perjanjian&is_inpatient=f&' . MYSID,
     			$base->getLang('Pasien Perjanjian Rawat Inap') => '?mod=patient_perjanjian&is_inpatient=t&' . MYSID,
     			$base->getLang('Pasien Perjanjian Entry Hari Ini') => '?mod=patient_perjanjian_hari_ini&' . MYSID);

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }/*}}}*/

  //last edited by : RIOO
  // Last edited by Antio (16-12-08)
  function sub_perjanjian_list($base)/*{{{*/
  {
        //if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
        $is_inpatient = $this->get_var('is_inpatient');
        # $is_mobile = $this->get_var('is_mobile');
        $asal_booking = $this->get_var('asal_booking');
        $kode_booking = $this->get_var('kode_booking');
        $stat_penjamin = $this->get_var('stat_penjamin');
        $stat_pasien = $this->get_var('stat_pasien');
        $nik = $this->get_var('nik');
      	$printable = $this->get_var('printable');
      	$xls = $this->get_var('xls');
		if($printable != '')
		{
			//$tpl = $base->_get_tpl('print_pasien_perjanjian.html');
            
            //edit cv 161116
            if($is_inpatient=='f') //rajal
                $tpl = $base->_get_tpl('print_pasien_perjanjian.html');
            else
                $tpl = $base->_get_tpl('print_pasien_perjanjian_inap.html');
		}
		else // preview
		{
			if($xls == 'yes'){
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=list_pasien_perjanjian_rajal.xls');
				$tpl = $base->_get_tpl('patient_list_rawat_perjanjian_xls.html');
			}else{
				if($is_inpatient=='f') // RAwat jalan
					$tpl = $base->_get_tpl('patient_list_rawat_perjanjian.html');
				else // Rawat inap
					$tpl = $base->_get_tpl('patient_list_rawat_perjanjian_inap.html');
			}
				
		}
		$tpl->defineDynamicBlock(array('row','row2'));
		$pid=@intval(preg_replace('/\D/', '', $this->get_var('pid')));
		$doctor_id=@intval($this->get_var('doctor_id'));	
		$did=@intval($this->get_var('did'));	
		$nama=strtolower($this->get_var('nama'));	
		$alamat=strtolower($this->get_var('alamat'));
        $hcid=trim($this->get_var('hcid'));//add cv 161116
		
		/*-----------------Luthbro Try to help Sarkodan---------------------*/
		// tanggal and jam 
		$dp = new dateparse;
		$d=$this->get_var('d',date("d"));
		$m=$this->get_var('m',date("m"));
		$y=$this->get_var('y',date("Y"));
		$dd=$this->get_var('dd',date("d"));
		$mm=$this->get_var('mm',date("m"));
		$yy=$this->get_var('yy',date("Y"));
		$tgl1=$this->get_var('tgl1');
		$tgl2=$this->get_var('tgl2');
/*		$h1=$this->get_var('h1','00');
		$i1=$this->get_var('i1','00');
		$h2=$this->get_var('h2','23');
		$i2=$this->get_var('i2','59');
*/		
//		$today = date("y","m","d");								
		$start = date('d-m-Y',strtotime($tgl1));
		$end = date('d-m-Y',strtotime($tgl2));
		/*----------------------------------------------------------*/
		
		$links = '?mod=patient_perjanjian&is_inpatient='.$is_inpatient;
		unset($this->P['mod'],$this->P['is_inpatient'],$this->P['Submit']);
		foreach($this->P as $k => $v)
		{
			$links .= '&'.$k.'='.$v;
		}
		global $QUERY_STRING;
		$QUERY_STRING = $links;
		
		//-----------------------------------------------------------
		$addsql = "";
		if($doctor_id != '')				
			$addsql .= " 	AND a.doctor_id=".$doctor_id;
		if($did != '')				
			$addsql .= " 	AND a.did=".$did;
		if($pid != '')				
			$addsql .= " 	AND a.pid=".$pid;
		if($nama != '')				
			$addsql .= " 	AND LOWER(a.nama) LIKE '%%".$nama."%%'";
		if($alamat != '')				
			$addsql .= " 	AND LOWER(a.alamat) LIKE '%%".$alamat."%%'";
		if($is_inpatient=='f')
		{
			$addsql .= "	AND tipe_janji = 0";
			$tipe = '0';
		}
		// if($is_inp=='t')
		if($is_inpatient=='t')
		{
			$tipe = '1';
			$addsql .= "	AND tipe_janji IN(1,2)";
		}	

		/*if($is_mobile=='t')
		{
			$addsql .= "AND a.referrer_dr = 'mobile appointment'";
		}
		elseif($is_mobile=='f')
		{
			$addsql .= "AND a.referrer_dr IS NULL";
		}
		else{
			$addsql .= "";	
		}*/

    /*
    if ( $asal_booking == '0' ) {
      $addsql .= " AND a.referrer_dr IS NULL ";
    } else if  ( $asal_booking == '1' ) {
      $addsql .= " AND a.referrer_dr = 'mobile appointment' ";
    } else if ( $asal_booking == '2' ) {
      $addsql .= " AND a.referrer_dr = 'kiosk' ";
    }
    */
    $mst_asal = "'mobile', 'kiosk', 'on-call', 'website', 'alodoc', 'jkn_mobile', 'rencana_kontrol_jkn', 'Chatbot'";
    if ( $asal_booking == 'other' ) $addsql .= " AND (a.asal_booking NOT IN ({$mst_asal}) OR a.asal_booking IS NULL) ";
    else if ( $asal_booking ) $addsql .= " AND a.asal_booking = '{$asal_booking}' ";

		if($kode_booking != '')				
			$addsql .= " 	AND (a.kode_booking = '".$kode_booking."' OR a.kode_booking_jkn = '".trim($kode_booking)."') "; // mobile_jknv2_new (kode_booking_jkn)

		if($nik != '')				
			$addsql .= " 	AND d.nat_id_nr = '".$nik."'";

		if($stat_penjamin){
			if($stat_penjamin == 'x'){
					$addsql .= " 	AND (a.verif_penjamin_by = '0' OR a.verif_penjamin_by is null) ";
			}elseif($stat_penjamin == 't'){
					$addsql .= " 	AND a.is_verif_penjamin = 't'";
			}elseif($stat_penjamin == 'f'){
					$addsql .= " 	AND a.is_verif_penjamin = 'f'";
			}
		}

		if($stat_pasien){
			if($stat_pasien == 't'){
					$addsql .= " 	AND a.peid IN (SELECT peid FROM histori_konf_call GROUP BY peid)";
			}elseif($stat_pasien == 'f'){
					$addsql .= " 	AND a.peid NOT IN (SELECT peid FROM histori_konf_call GROUP BY peid)";
			}
		}
		
		if($is_inpatient != 't') {
			//B: mobile_jknv2_new
			if($this->get_var('no_reff_mobile') != ''){
				$addsql .= " AND TRIM(a.no_referensi_jkn) = '".trim($this->get_var('no_reff_mobile'))."' ";
			}

			if($this->get_var('kode_booking_jkn') != ''){
				$addsql .= " AND TRIM(a.kode_booking_jkn) = '".trim($this->get_var('kode_booking_jkn'))."' ";
			}

			if($this->get_var('no_kartu_jkn') != ''){
				$addsql .= " AND TRIM(a.no_kartu_jkn) = '".trim($this->get_var('no_kartu_jkn'))."' ";
			}

			if($this->get_var('is_just_jkn') == 't'){
				$addsql .= " AND TRIM(a.kode_booking_jkn) != '' ";
			}
			//E: mobile_jknv2_new

			$tipe = '1';
			$sql = "SELECT 	a.*,date(a.tgl_janji) as hari,date(a.time_call) as time_call,b.start_hour,b.start_minute,b.end_hour,b.end_minute, c.name_real
                ,0 AS status, a.peid, to_char(a.create_time, 'yyyy-mm-dd hh:ii:ss') as tgl_create
                ,to_char(a.create_time, 'yyyy-mm-dd') as tgl_buat , a.kode_booking,
				to_char(a.create_time, 'HH24:MI:SS') AS jam_buat, a.referrer_dr, a.is_verif_penjamin, a.verif_penjamin_by, a.ifirm_id, COALESCE(ins.ifirm_name, 'umum') as penjamin
				--to_char(a.create_time, 'hh:ii:ss') as jam_buat
                --d.reg_date as tgl_masuk
                , a.no_referensi_jkn as noreff_mobile  -- mobile_jknv2_new
								-- B: mobile_jknv2_new
								, (CASE WHEN a.no_kartu_jkn IS NOT NULL AND a.no_kartu_jkn <> '' AND a.kode_booking_jkn <> '' THEN 't' ELSE 'f' END) as is_mobile_jkn
								, a.is_checkin_jkn
								-- E: mobile_jknv2_new
                ,d.nat_id_nr,to_char(e.start_hour,'00')||':'|| to_char(e.start_minute,'00') ||' - '||to_char(e.end_hour,'00') ||':'|| to_char(e.end_minute,'00') AS jam_praktik,f.name_short,d.mobile_nr1,d.email,g.name_real as verif_by
								, d.name_real AS nama_asli
								, e.is_vip, (CASE WHEN a.asal_booking IN ('website', 'Chatbot') THEN a.mobile_nr ELSE d.mobile_nr1 END) as janji_hp, (CASE WHEN a.asal_booking IN ('website', 'Chatbot') THEN a.email ELSE d.email END)  as janji_email, 
 (CASE WHEN a.asal_booking IN ('website', 'Chatbot') THEN a.nat_id_nr ELSE d.nat_id_nr END) as janji_nik, ins.ftid, d.is_mjkn
					FROM 	perjanjian a
							LEFT JOIN insurance_firm ins ON ins.ifirm_id = a.ifirm_id
							LEFT JOIN person c ON (a.doctor_id=c.pid)
							LEFT JOIN  person d ON d.pid = a.pid
							LEFT JOIN doctor_schedule e ON e.dsid = a.dsid
							LEFT JOIN department f ON f.did = a.did
							LEFT JOIN person g ON g.pid = a.verif_penjamin_by
                            --LEFT JOIN regpatient d ON (a.regpid=d.regpid AND a.pid=d.pid)
							,doctor_schedule b 
					WHERE 	a.dsid=b.dsid 
							AND a.hcid is NULL
							AND DATE(a.tgl_janji) BETWEEN DATE('".$start."') AND DATE('".$end."')
							".$addsql;	
            if($printable != ''){
                $sql .= " ORDER BY a.doctor_id";
            }else{
                $sql .= " ORDER BY a.tgl_janji,b.start_hour,b.pid,a.dsid";
            }
			
		} else {	
		    
            if($hcid!='' && $is_inpatient=='t') //add cv 240316
            {
                $addsql .= " AND a.hcid=".$hcid;
            }
        
			$tipe = '0';
			$sql = "SELECT 	a.*,DATE(a.tgl_janji) as hari, to_char(a.create_time, 'yyyy-mm-dd hh:ii:ss') as tgl_create
							,b.log_operasi,b.doctor_id AS doc_id_operator, a.kode_booking
                            , x.class_name as kelas, a.referrer_dr, a.is_verif_penjamin, a.verif_penjamin_by, a.ifirm_id, COALESCE(ins.ifirm_name, 'umum') as penjamin, ins.ftid
					FROM 	perjanjian a
						LEFT JOIN hotel_class x ON x.hcid = a.hcid
							LEFT JOIN insurance_firm ins ON ins.ifirm_id = a.ifirm_id
					left join perjanjian_ok_vk b on a.peid=b.peid
					WHERE 	DATE(a.tgl_janji) BETWEEN DATE('".$start."') AND DATE('".$end."')
							".$addsql;	
			$sql .= " ORDER BY a.tgl_janji";
			$sql = "SELECT x.*,c.is_discharged, c.reg_date as tgl_masuk 
                    FROM
					(".$sql.") x
					LEFT JOIN regpatient c ON x.regpid=c.regpid
					WHERE (c.is_discharged='f' OR c.is_discharged IS NULL)
					";
		}
			// echo "<pre>".$sql."</pre>";
			#die();
	$rwt['f'] = 'JALAN';
	$rwt['t'] = 'INAP';
    $tpl->Assign('TITLE', $base->getLang('LIST PERJANJIAN PASIEN RAWAT '.$rwt[$is_inpatient]));
    $tpl->Assign('SID', MYSID);
    $tpl->Assign('FUNGSI', $base->getLang("Fungsi"));

    $rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		if($xls == 'yes'){
			$rs = $base->dbQuery($sql);
		}else{
			$rs = $p->Execute($sql,50,50);
		}
		$l= "";
		$links = $p->getlinks("all","on");
	
		if($xls != 'yes'){
		if($count_row >50)
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}
		}
		
		$kosong ="<tr align=\"center\" style=\"BACKGROUND-COLOR:#F5F5F5\"><td align=\"center\" colspan=\"18\"><font color=\"maroon\"><em>".$base->getlang('Tidak ada pasien perjanjian')."<em></font></td></tr>";
		if ($rs->EOF)
		{
			$tpl->assign('row','');
			$tpl->assign('KOSONG',$kosong);
		}else{
			$tpl->assign('KOSONG','');
		}
	//	echo "is_inpatient=".$is_inpatient." is_odc=".$is_odc;
        $num = @intval($this->get_var('row') * $base->kcfg['maxnum']); //add cv 161116
        $no = 1;  //add cv 161116

		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
		$arr_ifirm_bpjs = array_map('trim', explode(",", $ifirm_bpjs));
		while (!$rs->EOF)
		{
			$alert_admit =(date('Y-m-d') <= substr($rs->fields['tgl_janji'],0,10))? "".$base->getLang('Pasien Tidak dijadwalkan registrasi untuk hari ini').",\\n".$base->getLang('Apakah Pasien akan diregistrasi untuk hari ini')." ?" :"".$base->getLang('Pasien akan diregistrasi')." ? ";
			//$end_hour= ($rs->fields['dsid'] !='')?$base->dbgetOne("select end_hour from doctor_schedule where dsid='".$rs->fields['dsid']."'").":00:00":"23:59:59";
			$bg = (date('Y-m-d') >= $rs->fields['tgl_janji'])? "background-color:rgb(255,215,215);" :"" ;
			//$bg = (date('Y-m-d') == $d->dbtstamp2string($rs->fields['tgl_janji']))?"#000000" :$bg ;

			//B: mobile_jknv2_new
			$disjkn = '';
			if($rs->fields['is_mobile_jkn'] == 't'){
				$disjkn = 'none'; // Sesuai ACC, tombol edit dihilangkan jika pasien JKN
				if($rs->fields['is_checkin_jkn'] != 't' && $rs->fields['is_checkin_jkn_manual'] != 't'){ // Jika belum di check-in
					$checkin_manual = '<li><span title="Manual Check-IN JKN Mobile" alt="Manual Check-IN JKN Mobile" style="cursor:pointer;" onClick="jkn_manual_checkin('.$rs->fields['peid'].')"><i class="fa fa fa-paper-plane" style="font-size: 14px; color: #1a75ff; margin-right: 5px;"></i><b>Manual Check-IN JKN</b></span></li>';
				}else{
					$checkin_manual = '';
				}
			}else{
				$checkin_manual = '';
			}
			/*
			if($rs->fields['is_mobile_jkn'] == 't' && $rs->fields['is_checkin_jkn'] != 't'){ // Jikas pasien mobile JKN belum Checkin, warna kuning
				$bg =  "background-color:#ffffd0;";
			}
			 */
			//E: mobile_jknv2_new

			if($rs->fields['pid'])
			{
				$tgl_janji = explode(" ",$rs->fields['tgl_janji']);
                $tgl_create = explode(" ",$rs->fields['tgl_create']);
				$date_janji = explode("-",$tgl_janji[0]);
				$wkt_janji = explode(":",$tgl_janji[1]);
				
				if($rs->fields['regpid']=='')
				{
					if($rs->fields['tipe_janji']==2) // tipe janji 2 = ODC
						$mod = "patient_admit_odc&tipe=7&cmd=hal_odc&is_perj=yes&pid=".$rs->fields['pid']."&peid=".$rs->fields['peid']."&".MYSID;
					else
					{
						$pasien_tipe = "";
						if($rs->fields['ifirm_id']){
							if(in_array($rs->fields['ifirm_id'], $arr_ifirm_bpjs)) $pasien_tipe = "&pasien_tipe=bpjs";
							else if($rs->fields['ftid'] == 1) $pasien_tipe = "&pasien_tipe=asuransi";
							else if($rs->fields['ftid'] == 2) $pasien_tipe = "&pasien_tipe=perusahaan";
						}
						$mod="patient_admit&tipe=".$tipe."&pid=".$rs->fields['pid']."&dsid=".$rs->fields['dsid']."&did=".$rs->fields['did']."&doctor_id=".$rs->fields['doctor_id']
							."&d=".$date_janji[2]."&m=".$date_janji[1]."&y=".$date_janji[0]."&h=".$wkt_janji[0]."&i=".$wkt_janji[1]."&peid=".$rs->fields['peid']."$pasien_tipe";
					}
				}
				else
				{
					$mod="patient_select&pid=".$rs->fields['pid']."&cmd=view_detail&".MYSID;
				}
			}
			else
			{
				$tgl = $rs->fields['date_birth'];
				$hariday  = $this->date_part_day($tgl);
				$bln = $this->date_part_month($tgl);
				$thn = $this->date_part_year($tgl);
				
				
				$mod="person_add&name_real=".rawurlencode(ucwords($rs->fields['nama']))."&birth_place=".rawurlencode($rs->fields['birth_place'])."&bdate=".$hariday."&bmonth=".$bln."&byear=".$thn."&addr_ktp=".rawurlencode($rs->fields['alamat'])."&mobile_nr1=".rawurlencode($rs->fields['mobile_nr'])."&email=".rawurlencode($rs->fields['email'])."&nat_idnr=".rawurlencode($rs->fields['nat_id_nr'])."";

                if($rs->fields['asal_booking'] == 'mobile'){
                    $mod="cek_pasienada&name_real=".rawurlencode(ucwords($rs->fields['nama']))."&birth_place=".rawurlencode($rs->fields['birth_place'])."&bdate=".$hariday."&nat_idnr=".$rs->fields['nik']."&bmonth=".$bln."&byear=".$thn."&addr_str1=".rawurlencode($rs->fields['alamat'])."";
                }

				$mod.="&sex=".$rs->fields['sex']."&ph_nr_ktp=".$rs->fields['telp_kantor']."&mobile_nr1=".$rs->fields['telp']."&peid=".$rs->fields['peid']."";
                if($rs->fields['tipe_janji']==2)
                {
                    $mod.="&odc=yes";
                }
				/*$mod_edit="perjanjian_baru&name_real=".rawurlencode(ucwords($rs->fields['nama']))."&birth_place=".rawurlencode($rs->fields['birth_place'])."&bdate=".$hariday."&bmonth=".$bln."&byear=".$thn."&addr_str=".rawurlencode($rs->fields['alamat'])."";
				$mod_edit.="&sex=".$rs->fields['sex']."&ph_nr=".$rs->fields['telp_kantor']."&contact_phnr=".$rs->fields['telp']."&peid=".$rs->fields['peid']."&cmd=janji_baru&peid={$rs->fields['peid']}";
			$tpl->assignDynamic('row', array(
				//'HREF'    => "?mod=perjanjian_baru&peid={$rs->fields['peid']}&cmd=janji_baru&".MYSID."",
				'LINK1'	  => "?mod=$mod_edit",	
				));*/
			}

			$data_json = json_decode($rs->fields['data_lain'], true);
			$no_kartu = $data_json['info_asuransi']['nomor'];

			$mod .= "&nopeg=".$no_kartu."&ifirm_id=".$rs->fields['ifirm_id']."";
				
				$nottoday = (date('Y-m-d') == $rs->fields['hari'])?" ":" onClick=\"return bukan();\"";
				$mod .="&hcid=".$rs->fields['hcid']."&hrid=".$rs->fields['hrid']."&hbid=".$rs->fields['hbid']."&vip_position=".$rs->fields['notes']."";            
			$tgl_janji = explode(" ",$rs->fields['tgl_janji']);			
			if(date('Y-m-d') >= $rs->fields['tgl_janji'])
			{
				$nama = '<img src="img/icons/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle" >'.ucwords($rs->fields['nama']).' <span class="text-danger">['.$rs->fields['nama_asli'].']</span>';
				$url_pasien = "";
			}
			// B: mobile_jknv2_new
			elseif($rs->fields['is_mobile_jkn'] == 't' && $rs->fields['is_checkin_jkn'] != 't' && $rs->fields['is_checkin_jkn_manual'] != 't'){ // Jikas pasien mobile JKN belum Checkin, warna kuning
				$nama = '<img src="img/icons/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle" >'.ucwords($rs->fields['nama']).' <span class="text-danger">['.$rs->fields['nama_asli'].']</span>'.'<br><span style="color:red;"><b>[Belum Checkin Mobile JKN]</b></span>';
				$url_pasien = "onClick='alert(\"Pasien Belum Melakukan Check-IN JKN Mobile\");return false;'";
				$url_pasien = 'onclick="window.top.location.replace(\'main.php?mod='.$mod.'&'.MYSID.'\');return false;"';
			}
			//E: mobile_jknv2_new
			elseif(date('Y-m-d') < substr($rs->fields['tgl_janji'],0,10))
			{
				$nama = '<a href="#" onClick="alert(\''.$base->getLang('Tidak boleh registrasi sebelum hari ini').'\'); return false;">
							<img src="img/icons/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle" >'.ucwords($rs->fields['nama']).' <span class="text-danger">['.$rs->fields['nama_asli'].']</span>'.' </a>';
				$url_pasien = "";
			}
			else
			{
				$nama = '<a href="" onclick="window.top.location.replace(this.href);return false;">
							<img src="img/icons/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle" >'.ucwords($rs->fields['nama']).' <span class="text-danger">['.$rs->fields['nama_asli'].']</span>'.' </a>';
				$url_pasien = 'onclick="window.top.location.replace(\'main.php?mod='.$mod.'&'.MYSID.'\');return false;"';
			}


			if ($rs->fields['pid'] == '0' && $rs->fields['asal_booking'] == 'mobile') {
				$url_pasien = 'onclick="alert(\'Pasien belum memiliki RM, Silahkan verifikasi pasien terlebih dahulu.\')"';
			}

			if($rs->fields['is_mjkn'] == 't'){
				$pid = $rs->fields['pid'];
				$url_pasien = 'onclick="window.top.location.replace(\'index.php?mod=person_add&pid='.$pid.'&'.MYSID.'\');return false;"';
			}

			
			$odcrow = "";
			if($rs->fields['tipe_janji']==2)
			{
				$nama .= "[ODC]";
				$odcrow = "odc";
                $bg = "background-color: rgb(200,255,200);";
			}

			$m_apps = '';
			if ( $rs->fields['referrer_dr'] == 'mobile appointment' ) {
				$m_apps = '&nbsp;<img src="img/icons/hp.png" border="0" align="absmiddle" width="18" title="Registrasi via mobile">';
			}
			
			//$temp_=$rs->fields['pid_call'];
			//if($temp_=='')
				//$color="";
			//else
				//$color="punk";
		
			
			// ------------- BEGIN HISTORI KONFIRMASI CALL -------------- //
			
				$peid=$rs->fields['peid'];
				$sq_his="SELECT pid_call,TO_CHAR(create_time,'DD Mon YYYY') AS tgl,TO_CHAR(create_time,'HH24:MI') AS jam FROM histori_konf_call WHERE peid='$peid' ORDER BY id_call DESC limit 1";
				$rs_his=$base->dbquery($sq_his);
				
				$ket2="";
				
				if($rs_his->EOF)
					$color="";
				else
				{
					$color="redstyle";
					while(!$rs_his->EOF)
					{
						
						$pid_call=$rs_his->fields['pid_call'];
						$hari=$rs_his->fields['tgl'];
						$jam=$rs_his->fields['jam'];
						
						
						$ket2.= "By phone: ".$pid_call . ' || ' . $hari . ' || ' . $jam;
						$rs_his->MoveNext();
					}
				}			
			// ------------- END HISTORI KONFIRMASI CALL --------------- //
	    //CEK punya no HP atau gak, kalo gak checkbox nya disable
      if(str_replace('-','',$rs->fields['telp'])!='')
      {
        $vopt="<input type=\"checkbox\" name=\"pilih[]\" id=\"pilih[]\" value=\"".$rs->fields['peid']."\"  onclick=\"checkAllFields(2);\"/>";
      }
      else
      {
        $vopt="";
      }
      //Show status apakah sudah dikirim SMS?
      if($rs->fields['status']>0)
      {
        $status="SMS SENT";
      }
      else
      {
        $status="-";
      }
			
			$onEdit = "onclick=\"alert('Maaf..lagi proses development.');\"";
			
			$on_cancel = "onclick='	if(confirm(\"".$base->getLang('Perjanjian akan dihapus')." ? \"))
									window.location.replace(\"?mod=patient_perjanjian_do_admit&act=del&pid=".$rs->fields['pid']."&peid=".$rs->fields['peid']."&".MYSID."\");
									return false;'";

			$dok_pengganti = "";
			if($is_inpatient=='t') //$on_cancel='';
            $on_cancel = "onclick='	if(confirm(\"".$base->getLang('Perjanjian akan dihapus')." ? \"))
									window.location.replace(\"?mod=patient_perjanjian_do_admit&act=del&pid=".$rs->fields['pid']."&peid=".$rs->fields['peid']."&is_inpatient=t&".MYSID."\");
									return false;'";
			else {
				if($rs->fields['doc_change']) $dok_pengganti = '<span style="font-weight: bold;color:#ff0000;">ada dok. pengganti: '.$this->_get_doctor_name($base,$rs->fields['doc_change']).'</span>';
			}

			if($rs->fields['referrer_dr']=='mobile appointment'){
					$is_teramobile = '<img src="images/tick.png">';
				}
				else{
 					$is_teramobile = '';
				}


			$btn_verif_penjamin = '';
			$stat_verif_penjamin = '';

			// if ( !$rs->fields['verif_penjamin_by'] && strtoupper($rs->fields['penjamin']) != 'UMUM' )
			if ( strtoupper($rs->fields['penjamin']) != 'UMUM' && $rs->fields['pid'] != '0')
      {
        // $url_reject = "?mod=perjanjian_cmd_noheader&cmd=do_verif_penjamin&act=reject&peid=".$rs->fields['peid']."&is_inpatient=".$is_inpatient;
        // $url_approve = "?mod=perjanjian_cmd_noheader&cmd=do_verif_penjamin&act=verif&peid=".$rs->fields['peid']."&is_inpatient=".$is_inpatient;

        $url_reject = "?mod=perjanjian_cmd_noheader&cmd=reject_penjamin&peid=".$rs->fields['peid']."&is_inpatient=".$is_inpatient;
        $url_approve = "?mod=perjanjian_cmd_noheader&cmd=verif_penjamin&act=verif&peid=".$rs->fields['peid']."&is_inpatient=".$is_inpatient;
        $btn_verif_penjamin = '<li><span onClick="if ( confirm(\'Anda akan memverifikasi data perjanjian ini, lanjutkan ?\') ) { NewWindow(\''.$url_approve.'\',\'tambah\',\'1000\',\'1000\',\'yes\') } else { return false; }" ><i class="fa fa-check" style="font-size: 14px; color: #1a75ff; margin-right: 5px;"></i><b>Verifikasi Penjamin</b></span></li>';
        $btn_verif_penjamin .= '<li><span  onClick="if ( confirm(\'Anda akan menolak data perjanjian ini, lanjutkan ?\') ) { NewWindow(\''.$url_reject.'\',\'tambah\',\'1000\',\'1000\',\'yes\') } else { return false; }" ><i class="fa fa-ban" style="font-size: 14px; color: #1a75ff; margin-right: 5px;"></i><b>Reject Penjamin</b></span></li>';
      }

			if ( ($rs->fields['verif_penjamin_by'] != '0' || !is_null($rs->fields['verif_penjamin_by'])) && strtoupper($rs->fields['penjamin']) != 'UMUM')
			{
				if($rs->fields['is_verif_penjamin'] == 't'){
					$data_penj = 'V';
					$ket_verif= "By : ".$rs->fields['verif_by'] . ' || ' . $dp->dbtstamp2string($rs->fields['verif_penjamin_at']);
					$penj = '<i class="fa fa-check-circle" style="font-size: 20px; color: #00cc66;" alt="'.$ket_verif.'" title="'.$ket_verif.'"></i>';
				}elseif($rs->fields['is_verif_penjamin'] == 'f'){
					$ket_verif= "By : ".$rs->fields['verif_by'] . ' || ' . $dp->dbtstamp2string($rs->fields['verif_penjamin_at']);
					$data_penj = 'X';
					$penj = '<i class="fa fa-times-circle" style="font-size: 20px; color: #ff1a1a;" alt="'.$ket_verif.'" title="'.$ket_verif.'"></i>';
				}else{
					$data_penj = 'V';
					$ket_verif= "By : ".$rs->fields['verif_by'] . ' || ' . $dp->dbtstamp2string($rs->fields['verif_penjamin_at']);
					$penj = '<i class="fa fa-minus" style="font-size: 20px; color: #cfcfcf;" alt="'.$ket_verif.'" title="'.$ket_verif.'"></i>';
				}
				$stat_verif_penjamin = 'Terverifikasi';
			}else{
				$data_penj = '-';
				$penj = '<i class="fa fa-minus" style="font-size: 20px; color: #cfcfcf;"></i>';
			}
			

			// $data_asal_booking = strtoupper($rs->fields['referrer_dr']);
			$data_asal_booking = '';
			if ( $rs->fields['asal_booking'] == 'mobile' ){
					$data_asal_booking = 'Mobile Apps';
					$asal_booking = '<span class="w-badge w-badge-warning">Mobile Apps</span>';
					$disp_edit = "none;";
			}elseif( $rs->fields['asal_booking'] == 'kiosk' ){
					$asal_booking = '<span class="w-badge w-badge-danger">KiosK</span>';
					$data_asal_booking = 'KiosK';
					$disp_edit = "none;";
			}elseif( $rs->fields['asal_booking'] == 'on-call' ){
					$asal_booking = '<span class="w-badge w-badge-success">On Call</span>';
					$data_asal_booking = 'On Call';
					$disp_edit = "";
			}elseif( strtolower($rs->fields['asal_booking']) == 'website' ){
					$asal_booking = '<span class="w-badge w-badge-info">Website</span>';
					$data_asal_booking = 'Website';
					$disp_edit = "";
			}elseif( $rs->fields['asal_booking'] == 'alodoc' ){
					$data_asal_booking = 'Alo Doc';
					$asal_booking = '<span class="w-badge w-badge-pink">Alo Doc</span>';
					$disp_edit = "";
			}
			//B: mobile_jknv2_new
			elseif( $rs->fields['asal_booking'] == 'jkn_mobile' ){
					$data_asal_booking = 'JKN Mobile';
					$asal_booking = '<span class="w-badge w-badge-info">JKN Mobile</span>';
					$disp_edit = "none";

					$btn_verif_penjamin = '';
					$stat_verif_penjamin = '';
			}
			elseif( $rs->fields['asal_booking'] == 'rencana_kontrol_jkn' ){
					$data_asal_booking = 'Rencana Kontrol JKN';
					$asal_booking = '<span class="w-badge w-badge-info">Rencana Kontrol JKN</span>';
					$disp_edit = "none";

					$btn_verif_penjamin = '';
					$stat_verif_penjamin = '';
			}
			//E: mobile_jknv2_new
			elseif( $rs->fields['asal_booking'] == 'Chatbot' ){
                $data_asal_booking = 'Chatbot';
                $asal_booking = '<span class="w-badge w-badge-success">Chatbot</span>';
                $disp_edit = "";
            } else{
					$data_asal_booking = 'On Site';
					$asal_booking = '<span class="w-badge w-badge-primary">On Site</span>';
					$disp_edit = "";
			}

			if($ket2 == ''){
				$checkin = '<i class="fa fa-minus" style="font-size: 20px; color: #cfcfcf;"></i>';
				$data_checkin = '-';
			}else{
				$data_checkin = 'V';
				$checkin = '<i class="fa fa-check-circle" style="font-size: 20px; color: #00cc66;" alt="'.$ket2.'" title="'.$ket2.'"></i>';
			}
			
			//B: mobile_jknv2_new
			$data_jkn = '';
			if($is_inpatient != 't'){
				$on_cancel = "onclick='NewWindow(\"?mod=perjanjian_cmd_nh&cmd=alasan_cancel_janji&peid=".$rs->fields['peid']."\",\"cnl_janji\",\"500\",\"500\",\"yes\");'"; 
				if($rs->fields['kode_booking_jkn'] != ''){
					$data_jkn .= 'No. Kartu : '.$rs->fields['no_kartu_jkn'].'<br>'.'No. Referensi : '.$rs->fields['noreff_mobile'];
				}
			}
			//E: mobile_jknv2_new

			$addUserSite = ($rs->fields['name_user_site']) ? "[ <b>".$rs->fields['name_user_site']."</b> ]" : "";
			$vsite_info = "<div>".$rs->fields['from_site']." $addUserSite</div>";

			if($rs->fields['is_mjkn']=='t') {
				$jml_p = $base->dbgetone("SELECT count(x.peid) from (
							select peid from perjanjian_for_backup where pid = ".$rs->fields['pid']."
							UNION ALL
							select peid from perjanjian where pid = ".$rs->fields['pid']." ) x
						");
			}

			$tpl->assignDynamic('row', array(
			//edit perjanjian
			'asal_booking'  => $asal_booking,
			'btn_verif_penjamin'  => $btn_verif_penjamin,
			'url_pasien'  => $url_pasien,
			'data_asal_booking'  => $data_asal_booking,
			'data_checkin'  => $data_checkin,
			'data_penj'  => $data_penj,
			'dispi'	=> $rs->fields['is_mjkn']=='t' && $jml_p <= 1 ? '' : 'none',
			'kode_booking'    	  => ($rs->fields['kode_booking_jkn'] != '') ? $rs->fields['kode_booking_jkn'] : ($rs->fields['kode_booking'] == '' ? ($xls == 'yes' ? '-' : '-<br>') : $rs->fields['kode_booking']."<br>"), // mobile_jknv2_new (tambah kondisi kode_booking_jkn)
			'stat_verif_penjamin' => $stat_verif_penjamin,
			'penjamin' => strtoupper($rs->fields['penjamin']),
			'HREF'    	  	=> "?mod=perjanjian_baru&peid={$rs->fields['peid']}&cmd=janji_baru&lay=2&mode=edit&".MYSID."",
			'disp_edit'	=> $disp_edit,
			'IS_TERAMOBILE'		=> $is_teramobile,
			'BGCOLOR'		=> $color,
			'COLOR' 		=> $bg,
			'ODCROW'		=> $odcrow,
			'VPENJAMIN'		=> $penj,
			'VNAMA_PENJAMIN'	=> $rs->fields['penjamin'],
			'VCHECKIN'		=> $checkin,
			'VNORM'   		=> $this->get_medical_record_id($rs->fields['pid']),
			'VALAMAT' 		=> $rs->fields['alamat'],
			'VNIK' 			=> $is_inpatient=='f' ? $rs->fields['janji_nik'] : $rs->fields['nat_id_nr'],
			'VTELP' 		=> $is_inpatient=='f' ? $rs->fields['janji_hp'] : $rs->fields['mobile_nr1'],
			'VMAIL' 		=> $is_inpatient=='f' ? $rs->fields['janji_email'] : $rs->fields['email'],
			'DEPT' 		=> $rs->fields['name_short']." | ".$rs->fields['jam_praktik'],
			'DIS_VIP' 		=> $rs->fields['is_vip'] == 't' ? '' : 'none',
			'VNOTES' 		=> $rs->fields['notes'],
			'VALASAN' 		=> $rs->fields['alasan'],
			'VTGL_JANJI'    => $dp->dbtstamp2string($tgl_janji[0]),
			'VTGL_BOOK'    => $dp->dbtstamp2string($rs->fields['create_time']),
			'VTGL_MASUK'    => $rs->fields['tgl_masuk'] ? $dp->dbtstamp2string($rs->fields['tgl_masuk']) : "",
			'VJAM_JANJI'	=> $tgl_janji[1],
            //nambah tgl create by Icep 20 Juli 2011
            'VTGL_CREATE'    => $dp->dbtstamp2string($rs->fields['tgl_buat']),//$dp->dbtstamp2string($tgl_create[0]),
			'VJAM_CREATE'	=> $rs->fields['jam_buat'],//$tgl_create[1],
			// 'VDEPT'   		=> $base->dbGetOne("SELECT c.name_short FROM department c WHERE c.did=".$rs->fields['did']."")." / "
			// 					.$this->_get_doctor_name($base,$rs->fields['doctor_id']).$dok_pengganti,
			'VDOC'			=> $rs->fields['telp'],
			'VOPT'			=> $vopt,
			'VDOKTER'		=> $rs->fields['name_real'],
			//'VDOK'			=> $this->_get_doctor_name($base, ($is_inpatient=='t')?$rs->fields['doc_id_operator']:$rs->fields['doctor_id']).$dok_pengganti,
            
            /***** BEGIN : add or edit cv 161116 perjanjian ranap kelas *****/
            'VDOK'			=> $this->_get_doctor_name($base, $rs->fields['doctor_id']).$dok_pengganti, //edit cv 161116
            'VKELAS'        => ($is_inpatient == 't' && $is_odc!='t')? $rs->fields['kelas'] : '', 
            'DSP_KLS'       => ($is_inpatient == 't')? '' : 'none', 
            'VNO'           => $no+$num,
            /***** END : add or edit cv 161116 perjanjian ranap kelas *****/
			
            'HARI'			=> $nottoday,
			'KET'			=> $ket2,//$rs->fields['pid_call'] . '  ' . $rs->fields['time_call'],
			'STAT' 	 		=> "<font color=red><i>".$status."</i></font>",
			'VPEID'			=> $rs->fields['peid'],
			'VJAM'			=> $rs->fields['start_hour'].".00 - ".$rs->fields['end_hour'].".00",
			'VNOURUT' 		=> $rs->fields['urutan'],
			'VNAMA'   		=> $nama . $m_apps,
			'VNAME'   		=> ucwords($rs->fields['nama']),
			'VDIAGNOSA' 	=> $rs->fields['log_operasi'],
			//'VTIPE'   => $this->get_admit_type_name($base,$rs->fields['regpid']),
			'PILIH'   		=> "<a href='?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".SID."'>".$base->getLang('Pilih')."</a>",
			'ONCLICK_ADMIT' =>"onclick='if(confirm(\"$alert_admit  \")) window.location.replace(\"?mod=patient_perjanjian_do_admit&act=admit&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID."\");return false;'",
			'ON_EDIT'		=>	$onEdit,
			'ONCLICK_CANCEL'=>"onclick='if(confirm(\"".$base->getLang('Pemesanan akan dihapus')." ? \"))window.location.replace(\"?mod=patient_perjanjian_do_admit&act=del&pid=".$rs->fields['pid']."&peid=".$rs->fields['peid']."&".MYSID."\");return false;'",
			'ON_CANCEL'		=> $on_cancel,
			'CREATE'   		=> $rs->fields['create_time'],
			'VUSER'			=> $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rs->fields['create_id']),
			'VSITE_INFO'		=> $vsite_info,
			//B: mobile_jknv2_new
			'VNOREFF_MOBILE'		=> $rs->fields['noreff_mobile'],
			'VNOKARTU_JKN'          => $rs->fields['no_kartu_jkn'],
			'VDISJKN'				=> $disjkn,
			'VKODE_BOOKING_JKN'     => ($rs->fields['kode_booking_jkn'] != '') ? '<br><b style="color:red;">Kode Booking : '.$rs->fields['kode_booking_jkn'].'</b>' : '',
			'MANUAL_CHECKIN_JKN'	=> $checkin_manual,
			'VDATA_JKN'				=> $data_jkn,
			//E: mobile_jknv2_new
			'VNAMA_NEW' => ucwords($rs->fields['nama']),
			'VNAMA_REAL' => ucwords($rs->fields['nama_asli']),
			'VSEX' => $this->get_sex_image($rs->fields['sex']),
			'VSEX_ALT' => $this->get_sex($rs->fields['sex']),
			'DISP_NAME_REAL' => $rs->fields['nama_asli'] == $rs->fields['nama'] ? 'none' : '',
            
			));

			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
            $no++; //add cv 161116
		}
		
		//$url2 = "?mod=print_patient_perjanjian&printable=yes";
		//$url = "?mod=print_patient_perjanjian&printable=yes";
        $url = "?mod=print_patient_perjanjian&xls=yes&is_inpatient=".$is_inpatient."&is_odc=".$is_odc."";//edit cv 161116
		if(!empty($this->P))
		{
			foreach($this->P as $k => $v)
			{
				if($k=='mod' || $k=='Submit' ) continue;
				$url .= "&".$k."=".$v;
			}
		}
		/*sarkodan*/
		$dok = $this->_get_doctor_name($base,$doctor_id);
		$tanggal_perjanjian = $y."-".$m."-".$d;
		if($did!='')
		{
			$depdok = $base->dbGetOne("SELECT c.name_short FROM department c WHERE c.did=".$did."");
		}
		/*-----------------------------------*/
	
		//start coding icep ---------------------
        $tanggal_perjanjian1 = $y."-".$m."-".$d;
        $tanggal_perjanjian2 = $yy."-".$mm."-".$dd;
        
        if($printable != '' && $doctor_id!='' && $did!=''){           
            //$cek_j = $base->dbGetOne("SELECT COUNT(a.dsid) FROM   doctor_schedule a WHERE a.pid=".$doctor_id." AND a.did=".$did." $addDay");
            //$cek_j = 2;

            $pecah1 = explode("-", $start);
            $date1 = $pecah1[2];
            $month1 = $pecah1[1];
            $year1 = $pecah1[0];
            $pecah2 = explode("-", $end);
            $date2 = $pecah2[2];
            $month2 = $pecah2[1];
            $year2 = $pecah2[0];
            
            $jd1 = GregorianToJD($month1, $date1, $year1);
            $jd2 = GregorianToJD($month2, $date2, $year2);
            $selisih = $jd2 - $jd1;
            $tstamp = mktime(date('G'),0,0,$month1,$date1,$year1);
			$dates = getdate($tstamp);
            $weekday = $dates['wday'];
            //if($selisih<1)
            if($tanggal_perjanjian1==$tanggal_perjanjian2)
                $addDay = " AND a.weekday=".$weekday;
                
            $sql_j = "SELECT a.weekday,to_char(a.start_hour,'00')||':'|| to_char(a.start_minute,'00') ||' - '||to_char(a.end_hour,'00') ||':'|| to_char(a.end_minute,'00') AS poe,a.dsid, a.daily_room
                        FROM   doctor_schedule a
                        WHERE  a.pid=".$doctor_id."
                               AND a.did=".$did." $addDay
                        ORDER BY weekday";
            //echo "<pre>".$sql_j."</pre>";
            $rj = $base->dbQuery($sql_j);
            $onClick = array("","-","-","-","-","-","-","-");
            $onClick = array();
            while (!$rj->EOF){
                // memperbaiki tampilan jam
		        $rj->fields['poe'] = str_replace(': ',':',$rj->fields['poe']);
                $onClick[$rj->fields['weekday']] = $rj->fields['poe'];
                $rj->movenext();
            }
            //if($selisih>0){
            if($tanggal_perjanjian1!=$tanggal_perjanjian2){
                $show1 = 'none';
                $show2 = '';
                $tpl->assignDynamic('row2',array(
                        'VSENIN'         => $onClick[1],//($rj->fields['weekday']==1)? $rj->fields['poe'] :'',
                        'VSELASA'        => $onClick[2],//($rj->fields['weekday']==2)? $rj->fields['poe'] :'',
                        'VRABU'          => $onClick[3],//($rj->fields['weekday']==3)? $rj->fields['poe'] :'',
                        'VKAMIS'         => $onClick[4],//($rj->fields['weekday']==4)? $rj->fields['poe'] :'',
                        'VJUMAT'         => $onClick[5],//($rj->fields['weekday']==5)? $rj->fields['poe'] :'',
                        'VSABTU'         => $onClick[6],//($rj->fields['weekday']==6)? $rj->fields['poe'] :'',
                        'VMINGGU'        => $onClick[0],//($rj->fields['weekday']==7)? $rj->fields['poe'] :'',
                    ));
                $tpl->parseConcatDynamic('row2');
            }else{
                $show1 = '';
                $show2 = 'none';
                $tpl->assign('VJAMNEW',$onClick[$weekday]);
            }
            
        }else{
            $show1 = 'none';
            $show2 = 'none';
        }
        //end icep 3-5-12
        
		$tpl->assign(array(
			'PRINT_URL' => $url,
			//'PRINT_URL2' => $url2,
			'VDOC'		=> $dok,
			'VTGL'		=> ($tanggal_perjanjian1!=$tanggal_perjanjian2)? $dp->isodate2string($tanggal_perjanjian1)." &nbsp; s/d &nbsp; ".$dp->isodate2string($tanggal_perjanjian2) : $dp->isodate2string($tanggal_perjanjian1),//$dp->isodate2string($tanggal_perjanjian), //edit by icep
			'VDEPT'		=> $depdok,
			//'VJAM1'		=> $h1.":".$i1,
			//'VJAM2'		=> $h2.":".$i2,
			//'HREF'    => "?mod=perjanjian_baru&peid={$rss->fields['peid']}&cmd=janji_baru&lay=1&".MYSID."",
			'No.Urut'		=> $base->getLang('No. Urut'),
			'No.RM'			=> $base->getLang('No. RM'),
			'Jam_Masuk'		=> $base->getLang('Jam Masuk'),
			'Tgl_Masuk'		=> $base->getLang('Tanggal Janji'),
            'Tgl_Masuk2'		=> $base->getLang('Tanggal Masuk'),
			'Nama'			=> $base->getLang('Nama'),
			'Alamat'		=> $base->getLang('Alamat'),
			'Notes'			=> $base->getLang('Notes'),
			'Telepon'		=> $base->getLang('Telepon'),
			'Waktu_Perjanjian_Pasien_Sudah_Lewat'	=>	$base->getLang('Waktu Perjanjian Pasien Sudah Lewat'),
			'Dokter'		=> $base->getLang('Dokter'),
			'Dept'		=> $base->getLang('Departemen'),	
			'Daftar Pasien Perjanjian'	=>$base->getLang('Daftar Pasien Perjanjian'),
			'Departemen'	=>$base->getLang('Departemen'),
			'Tanggal'		=>$base->getLang('Tanggal'),
			'Jam'			=>$base->getLang('Jam'),
			'Konfirmasi'	=>$base->getLang('Konfirmasi'),
			'No. RM'		=>$base->getLang('No. RM'),
			'Jam Masuk'		=>$base->getLang('Jam Masuk'),
            'Create_Time'   =>$base->getLang('Tanggal Input'), //nambah tgl create by Icep 20 Juli 2011
			'Diagnosa'		=>$base->getLang('Diagnosa'),
			'Pasien Tidak dijadwalkan registrasi untuk hari ini'=> $base->getLang('Pasien Tidak dijadwalkan registrasi untuk hari ini'),
			'ODC'			=>$base->getLang('ODC'),
			'Rubah Perjanjian Pasien'	=>	$base->getLang('Rubah pasien perjanjian'),
            //tambahan icep 3-5-12
            'VJAM1'         => $rs->fields['start_hour'].":".$rs->fields['start_minute'],
            'VJAM2'         => $rs->fields['end_hour'].":".$rs->fields['end_minute'],
            'HARI'          => $base->getlang('HARI'),
            'WAKTU'         => $base->getlang('WAKTU'),
            'SENIN'         => $base->getlang('SENIN'),
            'SELASA'        => $base->getlang('SELASA'),
            'RABU'          => $base->getlang('RABU'),
            'KAMIS'         => $base->getlang('KAMIS'),
            'JUMAT'         => $base->getlang('JUMAT'),
            'SABTU'         => $base->getlang('SABTU'),
            'MINGGU'        => $base->getlang('MINGGU'),
            'SHOW1'         => $show1,
            'SHOW2'         => $show2,
            'cols1'         => ($doctor_id!='' && $did!='') ? '8' : '2',
            'cols2'         => ($doctor_id!='' && $did!='') ? '7' : '0',
            'DSP_KLS'       => ($is_inpatient == 't')? '' : 'none', //add cv 161116
            'VDEPTRI'       => ($is_inpatient == 't' && $is_odc != 't')? $base->getLang('Rawat Inap') : $base->getLang('ODC'), //add cv 161116
		));
    $this->tpl = $tpl;
  }/*}}}*/

  //B: mobile_jknv2_new
  function sub_alasan_cancel_janji($base) /**/
  {
  	$tpl = $base->_get_tpl("alasan_cancel_janji.html");
	$peid = $this->get_var('peid');
	$rs = $base->dbQuery("SELECT * FROM perjanjian WHERE peid = ".$peid);

	if($rs->EOF){
		die("<script>alert('Data janji tidak ditemukan !');window.close();</script>");
	}else{
		$tpl->assign(array(
			'VPEID'		=> $peid,
			'VPID'		=> $rs->fields['pid'],
		));
	}

	$this->tpl = $tpl;
  }
  //E: mobile_jknv2_new

  	function sub_do_verif_penjamin($base)
	  {
	  	// if ( $this->S['userdata']->pid == 1 ) $base->db->debug = 1;

	  	$act 		= $this->get_var('act');
	  	$peid 		= $this->get_var('peid');
	  	$is_inpatient 	= $this->get_var('is_inpatient');
	  	$user 		= $this->S['userdata']->pid;
	  	$datetime 	= date('Y-m-d H:i:s');
	  	$is_verif	= $act == 'verif' ? 't' : 'f';

	  	$alasan_tidak_diverifikasi = $this->get_var('alasan_tidak_diverifikasi');
	  	if($alasan_tidak_diverifikasi == '1'){
          $alasan_tidak_diverifikasinya = 'Data Pribadi tidak sesuai dgn Data Penjamin';
        }else if($alasan_tidak_diverifikasi == '2'){
          $alasan_tidak_diverifikasinya = 'Data ditolak oleh Asuransi';
        }else if($alasan_tidak_diverifikasi == '3'){
          $alasan_tidak_diverifikasinya = 'Data Tidak Lengkap';
        }else if($alasan_tidak_diverifikasi =='4'){
          $alasan_tidak_diverifikasinya = 'Lainnya';
        }

	  	if($is_verif == 'f'){
	  		$data_tambahan = ", is_tidak_verifikasi='t',alasan_tidak_diverifikasi = '".$alasan_tidak_diverifikasinya."'";
	  	}

	  	$base->db->beginTrans();

	  	$sql = "UPDATE perjanjian SET is_verif_penjamin = '$is_verif', verif_penjamin_at = '$datetime', verif_penjamin_by = $user ".$data_tambahan." WHERE peid = $peid";
	  	$ok  = $base->dbQuery($sql);

	  	if ( $ok )
	  	{
				$url = '/push/updateJanjiAsuransi';
				$json_data = array(
					"peid"  => $peid,
					"status_asuransi"  => $is_verif == 't' ? 1 : -1,
					"alasanreject"  => $is_verif == 't' ? '' : $alasan_tidak_diverifikasinya,
				);
				$modRequest	= $this->mobileRequest($url, $json_data, false);

				// SEND NOTIF WA
				$hp = $base->dbGetOne("SELECT telp FROM perjanjian WHERE peid = ".$peid);
				if ($hp) {
					if ($is_verif == 'f') {
						$msg = 'Data kepesertaan asuransi anda ditolak oleh sistem karena '.$alasan_tidak_diverifikasinya.'. Silahkan ajukan proses verifikasi ulang atau hubungi call center Rumah Sakit untuk informasi lebih lanjut.';
					}else{
						$msg = 'Data kepesertaan asuransi anda berhasil diverifikasi. Silahkan lakukan proses checkin melalui aplikasi / mesin KiosK yang ada di Rumah Sakit.';
					}
					$token = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'token_wablas'");
		    	$url_master = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'url_wablas'");
	    		$curl = curl_init();
	    		$data = array(
			        'phone'   => $hp,
			        'message' => $msg,
			    );
			    $api_method = 'send-message';
			    $arrheader =  array(
			      "Authorization: ".$token,
			    );

			    curl_setopt($curl, CURLOPT_HTTPHEADER, $arrheader);
			    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
			    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
			    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
			    curl_setopt($curl, CURLOPT_URL, $url_master."api/".$api_method);
			    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
			    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);

			    $result = curl_exec($curl);
			    curl_close($curl);
			    // $data_return = json_decode($result, true);
			    // if ($data_return['message'] == 'successfully sent text' || $data_return['message'] == 'successfully sent image message from local' || $data_return['status'] == 1)
			    //   echo "Pesan terkirim";
			    // else
			    //   echo "Pesan gagal terkirim";
				}
				// die();
				// SEND NOTIF WA
	  	}

	  	if ( $base->db->debug || !$ok )
	  	{
	  		$emsg = $base->db->errormsg();
	  		$base->db->rollBackTrans();
	  		var_dump($emsg); die;
	  	}

	  	$base->db->commitTrans();
	  	if($is_verif == 'f'){
	  		die("<script language=javascript>window.alert('Data berhasil diproses!');window.close();window.opener.location.reload();window.location.replace('?mod=patient_perjanjian&is_inpatient=".$is_inpatient."&".SID."');</script>");
	  	}else{
	  		die("<script language=javascript>window.alert('Data berhasil diproses!');window.close();window.opener.location.reload();window.location.replace('?mod=patient_perjanjian&is_inpatient=".$is_inpatient."&".SID."');</script>");
	  	}

	  }

  function sub_perjanjian_list_OLDD($base)/*{{{*/
  {
  	$is_inpatient = $this->get_var('is_inpatient');
  	$printable = $this->get_var('printable');
		if($printable != '')
		{
			$tpl = $base->_get_tpl('print_pasien_perjanjian.html');
		}
		else // preview
		{
			if($is_inpatient=='f') // RAwat jalan
				$tpl = $base->_get_tpl('patient_list_rawat_perjanjian.html');
			else // Rawat inap
				$tpl = $base->_get_tpl('patient_list_rawat_perjanjian_inap.html');
				
		}
		$tpl->defineDynamicBlock(array('row'));
		$pid=@intval($this->get_var('pid'));	
		$doctor_id=@intval($this->get_var('doctor_id'));	
		$did=@intval($this->get_var('did'));	
		$nama=strtolower($this->get_var('nama'));	
		$alamat=strtolower($this->get_var('alamat'));
		
		/*-----------------Luthbro Try to help Sarkodan---------------------*/
		// tanggal and jam 
		$dp = new dateparse;
		$d=$this->get_var('d',date("d"));
		$m=$this->get_var('m',date("m"));
		$y=$this->get_var('y',date("Y"));
		$dd=$this->get_var('dd',date("d"));
		$mm=$this->get_var('mm',date("m"));
		$yy=$this->get_var('yy',date("Y"));
/*		$h1=$this->get_var('h1','00');
		$i1=$this->get_var('i1','00');
		$h2=$this->get_var('h2','23');
		$i2=$this->get_var('i2','59');
*/		
//		$today = date("y","m","d");								
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;		
		/*----------------------------------------------------------*/
		
		$links = '?mod=patient_perjanjian&is_inpatient='.$is_inpatient;
		unset($this->P['mod'],$this->P['is_inpatient'],$this->P['Submit']);
		foreach($this->P as $k => $v)
		{
			$links .= '&'.$k.'='.$v;
		}
		global $QUERY_STRING;
		$QUERY_STRING = $links;
		
		//-----------------------------------------------------------
		$addsql = "";
		if($doctor_id != '')				
			$addsql .= " 	AND a.doctor_id=".$doctor_id;
		if($did != '')				
			$addsql .= " 	AND a.did=".$did;
		if($pid != '')				
			$addsql .= " 	AND a.pid=".$pid;
		if($nama != '')				
			$addsql .= " 	AND LOWER(a.nama) LIKE '%%".$nama."%%'";
		if($alamat != '')				
			$addsql .= " 	AND LOWER(a.alamat) LIKE '%%".$alamat."%%'";
		if($is_inpatient=='f')
		{
			$addsql .= "	AND tipe_janji = 0";
			$tipe = '0';
		}
		if($is_inp=='t')
		{
			$tipe = '1';
			$addsql .= "	AND tipe_janji IN(1,2)";
		}	
		if($is_inpatient != 't') {	 			
			$tipe = '1';
			$sql = "SELECT 	a.*,date(a.tgl_janji) as hari,date(a.time_call) as time_call,b.start_hour,b.end_hour, c.name_real
                ,(0) AS status, a.peid
                --d.reg_date as tgl_masuk
					FROM 	perjanjian a
							LEFT JOIN person c ON (a.doctor_id=c.pid)
                            --LEFT JOIN regpatient d ON (a.regpid=d.regpid AND a.pid=d.pid)
							,doctor_schedule b 
					WHERE 	a.dsid=b.dsid 
							AND a.hcid is NULL
							AND DATE(a.tgl_janji) BETWEEN DATE('".$start."') AND DATE('".$end."')
							".$addsql;	
			$sql .= " ORDER BY a.tgl_janji,b.start_hour,b.pid,a.dsid";
			
		} else {			
			$tipe = '0';
			$sql = "SELECT 	a.*,DATE(a.tgl_janji) as hari
							,b.log_operasi,b.doctor_id AS doc_id_operator
					FROM 	perjanjian a, perjanjian_ok_vk b
					WHERE 	a.peid=b.peid
							AND DATE(a.tgl_janji) BETWEEN DATE('".$start."') AND DATE('".$end."')
							".$addsql;	
			$sql .= " ORDER BY a.tgl_janji";
			$sql = "SELECT x.*,c.is_discharged, c.reg_date as tgl_masuk 
                    FROM
					(".$sql.") x
					LEFT JOIN regpatient c ON x.regpid=c.regpid
					WHERE (c.is_discharged='f' OR c.is_discharged IS NULL)
					";
		}
			#echo $sql;
			#die();
	$rwt['f'] = 'JALAN';
	$rwt['t'] = 'INAP';
    $tpl->Assign('TITLE', $base->getLang('LIST PERJANJIAN PASIEN RAWAT '.$rwt[$is_inpatient]));
    $tpl->Assign('SID', MYSID);
    $tpl->Assign('FUNGSI', $base->getLang("Fungsi"));

    $rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$rs = $p->Execute($sql,50,50);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row >50)
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}
		
		$kosong ="<tr align=\"center\" style=\"BACKGROUND-COLOR:#F5F5F5\"><td align=\"center\" colspan=\"9\"><font color=\"maroon\"><em>".$base->getlang('Tidak ada pasien perjanjian')."<em></font></td></tr>";
		if ($rs->EOF)
		{
			$tpl->assign('row','');
			$tpl->assign('KOSONG',$kosong);
		}else{
			$tpl->assign('KOSONG','');
		}
		
		while (!$rs->EOF)
		{
			$alert_admit =(date('Y-m-d') <= substr($rs->fields['tgl_janji'],0,10))? "".$base->getLang('Pasien Tidak dijadwalkan registrasi untuk hari ini').",\\n".$base->getLang('Apakah Pasien akan diregistrasi untuk hari ini')." ?" :"".$base->getLang('Pasien akan diregistrasi')." ? ";
			//$end_hour= ($rs->fields['dsid'] !='')?$base->dbgetOne("select end_hour from doctor_schedule where dsid='".$rs->fields['dsid']."'").":00:00":"23:59:59";
			$bg = (date('Y-m-d') >= $rs->fields['tgl_janji'])? "background-color:rgb(255,215,215);" :"" ;
			//$bg = (date('Y-m-d') == $d->dbtstamp2string($rs->fields['tgl_janji']))?"#000000" :$bg ;
			if($rs->fields['pid'])
			{
				$tgl_janji = explode(" ",$rs->fields['tgl_janji']);
				$date_janji = explode("-",$tgl_janji[0]);
				$wkt_janji = explode(":",$tgl_janji[1]);
				
				if($rs->fields['regpid']=='')
				{
					if($rs->fields['tipe_janji']==2) // tipe janji 2 = ODC
						$mod = "patient_admit_odc&tipe=7&cmd=hal_odc&is_perj=yes&pid=".$rs->fields['pid']."&peid=".$rs->fields['peid']."&".MYSID;
					else
						$mod="patient_select_admit&tipe=".$tipe."&pid=".$rs->fields['pid']."&dsid=".$rs->fields['dsid']."&did=".$rs->fields['did']."&doctor_id=".$rs->fields['doctor_id']
							."&d=".$date_janji[2]."&m=".$date_janji[1]."&y=".$date_janji[0]."&h=".$wkt_janji[0]."&i=".$wkt_janji[1]."&peid=".$rs->fields['peid']."";
				}
				else
				{
					$mod="patient_select&pid=".$rs->fields['pid']."&cmd=view_detail&".MYSID;
				}
			}
			else
			{
				$tgl = $rs->fields['date_birth'];
				$hariday  = $this->date_part_day($tgl);
				$bln = $this->date_part_month($tgl);
				$thn = $this->date_part_year($tgl);
				
				
				$mod="person_add&name_real=".rawurlencode(ucwords($rs->fields['nama']))."&birth_place=".rawurlencode($rs->fields['birth_place'])."&bdate=".$hariday."&bmonth=".$bln."&byear=".$thn."&addr_str1=".rawurlencode($rs->fields['alamat'])."";
				$mod.="&sex=".$rs->fields['sex']."&ph_nr=".$rs->fields['telp_kantor']."&contact_phnr=".$rs->fields['telp']."&peid=".$rs->fields['peid']."";
                if($rs->fields['tipe_janji']==2)
                {
                    $mod.="&odc=yes";
                }
				/*$mod_edit="perjanjian_baru&name_real=".rawurlencode(ucwords($rs->fields['nama']))."&birth_place=".rawurlencode($rs->fields['birth_place'])."&bdate=".$hariday."&bmonth=".$bln."&byear=".$thn."&addr_str=".rawurlencode($rs->fields['alamat'])."";
				$mod_edit.="&sex=".$rs->fields['sex']."&ph_nr=".$rs->fields['telp_kantor']."&contact_phnr=".$rs->fields['telp']."&peid=".$rs->fields['peid']."&cmd=janji_baru&peid={$rs->fields['peid']}";
			$tpl->assignDynamic('row', array(
				//'HREF'    => "?mod=perjanjian_baru&peid={$rs->fields['peid']}&cmd=janji_baru&".MYSID."",
				'LINK1'	  => "?mod=$mod_edit",	
				));*/
			}
				
				$nottoday = (date('Y-m-d') == $rs->fields['hari'])?" ":" onClick=\"return bukan();\"";
				$mod .="&hcid=".$rs->fields['hcid']."&hrid=".$rs->fields['hrid']."&hbid=".$rs->fields['hbid']."";            
			$tgl_janji = explode(" ",$rs->fields['tgl_janji']);			
			if(date('Y-m-d') >= $rs->fields['tgl_janji'])
			{
				$nama = '<img src="img/icons/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle" >'.ucwords($rs->fields['nama']).'
						 ';
			}
			elseif(date('Y-m-d') < substr($rs->fields['tgl_janji'],0,10))
			{
				$nama = '<a href="#" onClick="alert(\''.$base->getLang('Tidak boleh registrasi sebelum hari ini').'\'); return false;">
							<img src="img/icons/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle" >'.ucwords($rs->fields['nama']).'
						 </a>';
			}
			else
			{
				$nama = '<a href="?mod='.$mod.'&'.MYSID.'">
							<img src="img/icons/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle" >'.ucwords($rs->fields['nama']).'
						 </a>';
			}
			
			$odcrow = "";
			if($rs->fields['tipe_janji']==2)
			{
				$nama .= "[ODC]";
				$odcrow = "odc";
                $bg = "background-color: rgb(200,255,200);";
			}
			
			//$temp_=$rs->fields['pid_call'];
			//if($temp_=='')
				//$color="";
			//else
				//$color="punk";
		
			
			// ------------- BEGIN HISTORI KONFIRMASI CALL -------------- //
			
				$peid=$rs->fields['peid'];
				$sq_his="SELECT pid_call,TO_CHAR(create_time,'DD Mon YYYY') AS tgl,TO_CHAR(create_time,'HH24:MI') AS jam FROM histori_konf_call WHERE peid='$peid'";
				$rs_his=$base->dbquery($sq_his);
				
				$ket2="";
				
				if($rs_his->EOF)
					$color="";
				else
				{
					$color="redstyle";
					while(!$rs_his->EOF)
					{
						
						$pid_call=$rs_his->fields['pid_call'];
						$hari=$rs_his->fields['tgl'];
						$jam=$rs_his->fields['jam'];
						
						
						$ket2.= "By phone: ".$pid_call . '<br>' . $hari . '<br>' . $jam . '<br><br>';
						$rs_his->MoveNext();
					}
				}			
			// ------------- END HISTORI KONFIRMASI CALL --------------- //
	    //CEK punya no HP atau gak, kalo gak checkbox nya disable
      if(str_replace('-','',$rs->fields['telp'])!='')
      {
        $vopt="<input type=\"checkbox\" name=\"pilih[]\" id=\"pilih[]\" value=\"".$rs->fields['peid']."\"  onclick=\"checkAllFields(2);\"/>";
      }
      else
      {
        $vopt="";
      }
      //Show status apakah sudah dikirim SMS?
      if($rs->fields['status']>0)
      {
        $status="SMS SENT";
      }
      else
      {
        $status="-";
      }
			
			$onEdit = "onclick=\"alert('Maaf..lagi proses development.');\"";
			
			$on_cancel = "onclick='	if(confirm(\"".$base->getLang('Pemesanan akan dihapus')." ? \"))
									window.location.replace(\"?mod=patient_perjanjian_do_admit&act=del&pid=".$rs->fields['pid']."&peid=".$rs->fields['peid']."&".MYSID."\");
									return false;'";
			if($is_inpatient=='t') $on_cancel='';
			
			
			$tpl->assignDynamic('row', array(
			//edit perjanjian
			'HREF'    	  	=> "?mod=perjanjian_baru&peid={$rs->fields['peid']}&cmd=janji_baru&lay=2&mode=edit&".MYSID."",

			'BGCOLOR'		=> $color,
			'COLOR' 		=> $bg,
			'ODCROW'		=> $odcrow,
			'VNORM'   		=> $this->get_medical_record_id($rs->fields['pid']),
			'VALAMAT' 		=> $rs->fields['alamat'],
			'VNOTES' 		=> $rs->fields['notes'],
			'VTGL_JANJI'    => $dp->dbtstamp2string($tgl_janji[0]),
			'VTGL_MASUK'    => $rs->fields['tgl_masuk'] ? $dp->dbtstamp2string($rs->fields['tgl_masuk']) : "",
			'VJAM_JANJI'	=> $tgl_janji[1],
			'VDEPT'   		=> $base->dbGetOne("SELECT c.name_short FROM department c WHERE c.did=".$rs->fields['did']."")." / "
								.$this->_get_doctor_name($base,$rs->fields['doctor_id']),
			'VDOC'			=> $rs->fields['telp'],
			'VOPT'			=> $vopt,
			'VDOKTER'		=> $rs->fields['name_real'],
			'VDOK'			=> $this->_get_doctor_name($base, ($is_inpatient=='t')?$rs->fields['doc_id_operator']:$rs->fields['doctor_id']),
			'HARI'			=> $nottoday,
			'KET'			=> $ket2,//$rs->fields['pid_call'] . '  ' . $rs->fields['time_call'],
			'STAT' 	 		=> "<font color=red><i>".$status."</i></font>",
			'VPEID'			=> $rs->fields['peid'],
			'VJAM'			=> $rs->fields['start_hour'].".00 - ".$rs->fields['end_hour'].".00",
			'VNOURUT' 		=> $rs->fields['urutan'],
			'VNAMA'   		=> $nama,
			'VNAME'   		=> ucwords($rs->fields['nama']),
			'VDIAGNOSA' 	=> $rs->fields['log_operasi'],
			//'VTIPE'   => $this->get_admit_type_name($base,$rs->fields['regpid']),
			'PILIH'   		=> "<a href='?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".SID."'>".$base->getLang('Pilih')."</a>",
			'ONCLICK_ADMIT' =>"onclick='if(confirm(\"$alert_admit  \")) window.location.replace(\"?mod=patient_perjanjian_do_admit&act=admit&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID."\");return false;'",
			'ON_EDIT'		=>	$onEdit,
			'ONCLICK_CANCEL'=>"onclick='if(confirm(\"".$base->getLang('Pemesanan akan dihapus')." ? \"))window.location.replace(\"?mod=patient_perjanjian_do_admit&act=del&pid=".$rs->fields['pid']."&peid=".$rs->fields['peid']."&".MYSID."\");return false;'",
			'ON_CANCEL'		=> $on_cancel,
			'CREATE'   		=> $rs->fields['create_time'],
			'VUSER'			=> $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rs->fields['create_id']),
			));

			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		//$url2 = "?mod=print_patient_perjanjian&printable=yes";
		$url = "?mod=print_patient_perjanjian&printable=yes";
		if(!empty($this->P))
		{
			foreach($this->P as $k => $v)
			{
				if($k=='mod' || $k=='Submit' ) continue;
				$url .= "&".$k."=".$v;
			}
		}
		/*sarkodan*/
		$dok = $this->_get_doctor_name($base,$doctor_id);
		$tanggal_perjanjian = $y."-".$m."-".$d;
		if($did!='')
		{
			$depdok = $base->dbGetOne("SELECT c.name_short FROM department c WHERE c.did=".$did."");
		}
		/*-----------------------------------*/
		
		
		
		
		$tpl->assign(array(
			'PRINT_URL' => $url,
			//'PRINT_URL2' => $url2,
			'VDOC'		=> $dok,
			'VTGL'		=> $dp->isodate2string($tanggal_perjanjian),
			'VDEPT'		=> $depdok,
			'VJAM1'		=> $h1.":".$i1,
			'VJAM2'		=> $h2.":".$i2,
			//'HREF'    => "?mod=perjanjian_baru&peid={$rss->fields['peid']}&cmd=janji_baru&lay=1&".MYSID."",
			'No.Urut'		=> $base->getLang('No. Urut'),
			'No.RM'			=> $base->getLang('No. RM'),
			'Jam_Masuk'		=> $base->getLang('Jam Masuk'),
			'Tgl_Masuk'		=> $base->getLang('Tanggal Janji'),
            'Tgl_Masuk2'		=> $base->getLang('Tanggal Masuk'),
			'Nama'			=> $base->getLang('Nama'),
			'Alamat'		=> $base->getLang('Alamat'),
			'Notes'			=> $base->getLang('Notes'),
			'Telepon'		=> $base->getLang('Telepon'),
			'Waktu_Perjanjian_Pasien_Sudah_Lewat'	=>	$base->getLang('Waktu Perjanjian Pasien Sudah Lewat'),
			'Dokter'		=> $base->getLang('Dokter'),
			'Dept'		=> $base->getLang('Departemen'),	
			'Daftar Pasien Perjanjian'	=>$base->getLang('Daftar Pasien Perjanjian'),
			'Departemen'	=>$base->getLang('Departemen'),
			'Tanggal'		=>$base->getLang('Tanggal'),
			'Jam'			=>$base->getLang('Jam'),
			'Konfirmasi'	=>$base->getLang('Konfirmasi'),
			'No. RM'		=>$base->getLang('No. RM'),
			'Jam Masuk'		=>$base->getLang('Jam Masuk'),
			'Diagnosa'		=>$base->getLang('Diagnosa'),
			'Pasien Tidak dijadwalkan registrasi untuk hari ini'=> $base->getLang('Pasien Tidak dijadwalkan registrasi untuk hari ini'),
			'ODC'			=>$base->getLang('ODC'),
			'Rubah Perjanjian Pasien'	=>	$base->getLang('Rubah pasien perjanjian'),
		));
    $this->tpl = $tpl;
  }/*}}}*/
  
 
 function sub_patient_call($base)/*{{{*/
 { 
 	// 110681 rabu
  	$tpl  = $base->_get_tpl('patient_call.html');
	$pid  = $_SESSION['userdata']->pid;	
	$peid = $this->get_var('peid',0);
	
	$login_name=$base->dbGetOne("SELECT A.name_real FROM person A WHERE A.pid='$pid'");
			
		$tpl->assign(array(
			'KONFIRMASI_PASIEN'=>$base->getLang('Konfirmasi Pasien'),
			'NAMA_PENELPON'=>$base->getLang('Nama Penelpon'),
			'LOGIN_SEBAGAI'=>$base->getLang('Login Sebagai'),
			'VLOGIN'=>ucfirst($login_name),
			'Simpan'=>$base->getLang('Simpan'),
			'Batal'=>$base->getLang('Batal'),
			'VPID_LOGIN'=>$pid,
			'VPEID'=>$peid,
			'SID' => MYSID,
			));
 
 	$this->tpl=$tpl;
 
 }/*}}}*/


 function sub_patient_act($base)/*{{{*/
 {
	//$base->db->debug = true;
 	$peid=$this->get_var('PEID');
	$pid=$this->get_var('PID_LOGIN');
	$kategori=$this->get_var('kategori','');
	
	if($kategori=='')
		$in_=$pid;
	else
		$in_=$kategori;
	
	
	$record=array();
	
	$record['pid_call']=$in_;
	$record['peid']=$peid;
	
	$sql	 = "SELECT * FROM histori_konf_call WHERE id_call = -1";
	$rs		 = $base->dbquery($sql);
	$sql_reg = $base->db->getInsertSql($rs,$record);

	$ok = $base->dbquery($sql_reg);
	$base->kcfg['soft_error'] = true;
	$base->db->beginTrans();
	
	if ($base->db->debug == true) {
		$base->db->rollBackTrans();
		die('DEBUG');
	}
	if($ok)
		$base->db->commitTrans();	
	else	
	{
		$emsg = $base->db->errormsg();
		$base->db->rollBackTrans();
	}
		
	
	die('<script language="javascript">window.opener.location.reload();window.close();</script>');	
 
 }/*}}}*/

 function sub_perjanjian_list_hari_ini($base)/*{{{*/
  {
  		$printable = $this->get_var('printable');
		if($printable != '')
		{
			$tpl = $base->_get_tpl('print_pasien_perjanjian_hari_ini.html');
		}
		else
			$tpl = $base->_get_tpl('patient_list_rawat_perjanjian_hari_ini.html');
		
		$tpl->defineDynamicBlock(array('row'));
		$pid=@intval($this->get_var('pid'));	
		$doctor_id=@intval($this->get_var('doctor_id'));	
		$did=@intval($this->get_var('did'));	
		$nama=strtolower($this->get_var('nama'));	
		$alamat=strtolower($this->get_var('alamat'));
   		
		/*-----------------Luthbro Try to help Sarkodan---------------------*/
		// tanggal and jam 
		$dp = new dateparse;
		$d=date("d");
		$m=date("m");
		$y=date("Y");
		//$h1=$this->get_var('h1','00');
		//$i1=$this->get_var('i1','00');
		//$h2=$this->get_var('h2','23');
		//$i2=$this->get_var('i2','59');
		$h1=00;
		$i1=00;
		$h2=23;
		$i2=59;
		$todayd = date ("d");
		$todaydd = date ("d");
		$todaym = date ("m");
		$todayy = date ("Y");
		$todayh = 00;
		$todayi = 00;
		$todays = 00;
		
		
		
		$start = $y."-".$m."-".$d." ".$h1.":".$i1.":00";
		$end = $y."-".$m."-".$d." ".$h2.":".$i2.":00";		
		/*----------------------------------------------------------*/
			//echo "$today"; echo "$today2"; 
		$sql = "SELECT 	a.*,date(a.tgl_janji) as hari,b.start_hour,b.end_hour 
				FROM 	perjanjian a,doctor_schedule b 
				WHERE 	a.dsid=b.dsid AND a.hcid is NULL 
						AND a.create_time BETWEEN '$start' AND '$end'
				";
						
		if($doctor_id != '')				
			$sql .= " 	AND a.doctor_id=".$doctor_id;
		if($did != '')				
			$sql .= " 	AND a.did=".$did;
		if($pid != '')				
			$sql .= " 	AND a.pid=".$pid;
		if($nama != '')				
			$sql .= " 	AND LOWER(a.nama) LIKE '%%".$nama."%%'";
		if($alamat != '')				
			$sql .= " 	AND LOWER(a.alamat) LIKE '%%".$alamat."%%'";
		$sql .= " ORDER BY a.tgl_janji asc, a.did asc, a.doctor_id asc";
				#echo $sql;
			#die();
    $tpl->Assign('TITLE',$base->getLang('LIST PERJANJIAN PASIEN RAWAT JALAN HARI INI '.$today2));

    $rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row > $base->kcfg['maxnum'])
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}
		
		$kosong ="<tr align=\"center\" style=\"BACKGROUND-COLOR:#F5F5F5\"><td align=\"center\" colspan=\"9\"><font color=\"maroon\"><em>".$base->getlang('Tidak ada pasien perjanjian')."<em></font></td></tr>";
		if ($rs->EOF)
		{
			$tpl->assign('row','');
			$tpl->assign('KOSONG',$kosong);
		}else{
			$tpl->assign('KOSONG','');
		}
		
		while (!$rs->EOF)
		{
			$jumlah = $jumlah + 1;
			$alert_admit =(date('Y-m-d') <= substr($rs->fields['tgl_janji'],0,10))? "Pasien Tidak dijadwalkan registrasi untuk hari ini,\\nApakah Pasien akan diregistrasi untuk hari ini ?" :"Pasien akan diregistrasi ? ";
			//$end_hour= ($rs->fields['dsid'] !='')?$base->dbgetOne("select end_hour from doctor_schedule where dsid='".$rs->fields['dsid']."'").":00:00":"23:59:59";
			$bg = (date('Y-m-d') >= $rs->fields['tgl_janji'])?"#939393" :"#F5F5F5" ;
			//$bg = (date('Y-m-d') == $d->dbtstamp2string($rs->fields['tgl_janji']))?"#000000" :$bg ;
			
			if($rs->fields['pid'] !== null)
			{
				$tgl_janji = explode(" ",$rs->fields['tgl_janji']);
				$date_janji = explode("-",$tgl_janji[0]);
				$wkt_janji = explode(":",$tgl_janji[1]);
				$mod="patient_admit&tipe=1&pid=".$rs->fields['pid']."&dsid=".$rs->fields['dsid']."&did=".$rs->fields['did']."&doctor_id=".$rs->fields['doctor_id']
					."&d=".$date_janji[2]."&m=".$date_janji[1]."&y=".$date_janji[0]."&h=".$wkt_janji[0]."&i=".$wkt_janji[1]."&peid=".$rs->fields['peid']."";
			}
			else
			{
				$tgl = $rs->fields['date_birth'];
				$hariday  = $this->date_part_day($tgl);
				$bln = $this->date_part_month($tgl);
				$thn = $this->date_part_year($tgl);
				
			
				$mod="person_add&name_real=".rawurlencode(ucwords($rs->fields['nama']))."&birth_place=".rawurlencode($rs->fields['birth_place'])."&bdate=".$hariday."&bdmonth=".$bln."&byear=".$thn."&addr_str=".rawurlencode($rs->fields['alamat'])."";
				$mod.="&sex=".$rs->fields['sex']."&ph_nr=".$rs->fields['telp_kantor']."&contact_phnr=".$rs->fields['telp']."&peid=".$rs->fields['peid']."";
			}
				
				$nottoday = (date('Y-m-d') == $rs->fields['hari'])?" ":" onClick=\"return bukan();\"";
            
			$tgl_janji = explode(" ",$rs->fields['tgl_janji']);
			if(date('Y-m-d') >= $rs->fields['tgl_janji'])
			{
				$nama = '<img src="img/icons/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle" >'.ucwords($rs->fields['nama']).'
						 ';
			}
			else
			{
				$nama = '<a href="?mod='.$mod.'&'.MYSID.'">
							<img src="img/icons/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle" >'.ucwords($rs->fields['nama']).'
						 </a>';
			}
			$tpl->assignDynamic('row', array(
				'BG'			=>$bg,
				'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
				'VALAMAT' => $rs->fields['alamat'],
				'VTGL_JANJI'    => $dp->dbtstamp2string($tgl_janji[0]),
				'VJAM_JANJI'	=> $tgl_janji[1],
				'VDEPT'   => $base->dbGetOne("SELECT c.name_short FROM department c WHERE c.did=".$rs->fields['did']."")." / ".$this->_get_doctor_name($base,$rs->fields['doctor_id']),
				'VDOC'		=> $rs->fields['telp'],
				'HARI'		=> $nottoday,
				'VJAM'		=> $rs->fields['start_hour'].".00 - ".$rs->fields['end_hour'].".00",
                'VNOURUT' => $rs->fields['urutan'],
				'VNAMA'   => $nama,
//				'VTIPE'   => $this->get_admit_type_name($base,$rs->fields['regpid']),
				'PILIH'   => "<a href='?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".SID."'>".$base->getLang('Pilih')."</a>",
				'ONCLICK_ADMIT'=>"onclick='if(confirm(\"$alert_admit  \")) window.location.replace(\"?mod=patient_perjanjian_do_admit&act=admit&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID."\");return false;'",
				'ONCLICK_CANCEL'=>"onclick='if(confirm(\"".$base->getLang('Pemesanan tempat akan dihapus')." ? \"))window.location.replace(\"?mod=patient_perjanjian_do_admit&act=del&pid=".$rs->fields['pid']."&peid=".$rs->fields['peid']."&".MYSID."\");return false;'",
				'CREATE'   => $rs->fields['create_time'],
				'NOJUMLAH' => $jumlah,
				));

			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		//$url2 = "?mod=print_patient_perjanjian&printable=yes";
		$url2 = "?mod=print_patient_perjanjian&printable=yes";
		if(!empty($this->P))
		{
			foreach($this->P as $k => $v)
			{
				if($k=='mod' || $k=='Submit' ) continue;
				$url2 .= "&".$k."=".$v;
			}
		}
		/*sarkodan*/
		$dok = $this->_get_doctor_name($base,$doctor_id);
		$tanggal_perjanjian = $y."-".$m."-".$d;
		if($did!='')
		{
			$depdok = $base->dbGetOne("SELECT c.name_short FROM department c WHERE c.did=".$did."");
		}
		/*-----------------------------------*/
		$tpl->assign(array(
			'PRINT_URL2' => $url2,
			//'PRINT_URL2' => $url2,
			'VDOC'		=> $dok,
			'VTGL'		=> $dp->isodate2string($tanggal_perjanjian),
			'VDEPT'		=> $depdok,
			'VJAM1'		=> $h1.":".$i1,
			'VJAM2'		=> $h2.":".$i2,
			
			'No.Urut'		=> $base->getLang('No. Urut'),
			'No.RM'			=> $base->getLang('No. RM'),
			'Tgl_Janji'		=> $base->getLang('Tgl Janji'),
			'Nama'			=> $base->getLang('Nama'),
			'Alamat'		=> $base->getLang('Alamat'),
			'Dokter'		=> $base->getLang('Dokter'),
			'Waktu_Perjanjian_Pasien_Sudah_Lewat'	=>	$base->getLang('Waktu Perjanjian Pasien Sudah Lewat'),
			//Tidak ada pasien perjanjian
		));
    $this->tpl = $tpl;
  }/*}}}*/

	function sub_perjanjian_do_admit($base)/*{{{*/
	{
		$peid = @intval($this->get_var('peid'));
		$pid = @intval($this->get_var('pid'));
		$act = $this->get_var('act');
		$from = $this->get_var('from','perjanjian');
		$date_now = 'now()';
        //add icep
        $pid	= $_SESSION['userdata']->pid;
	    $date = date("Y-n-d H:m:s");
        $is_inpatient = $this->get_var('is_inpatient');

		if($act == 'admit')
		{
			die('not yet.');
			$base->dbquery("update regpatient set is_perjanjian='f',reg_date='$date_now' where regpid='$regpid'");
			die("<script language=javascript>window.location.replace('?mod=patient_view_admit&pid=$pid&regpid=$regpid&".SID."');</script>");
		}elseif($act=='del'){
		    //add icep 190412 untuk membackup data yang akan di hapus
			//die($is_inpatient);
					if($from == 'perjanjian_fisioterapi'){
						$ok = $base->dbquery("INSERT INTO perjanjian_fisioterapi_for_backup SELECT {$pid},'now()','DELETE FISIO',* FROM perjanjian_fisioterapi where peid='$peid'");
						$base->dbquery("delete from perjanjian_fisioterapi where peid='$peid'");
					}else{
						$usql = $base->dbQuery("UPDATE perjanjian SET cancel_from = 'teramedik' WHERE peid = ".$peid);
            $ok = $base->dbquery("INSERT INTO perjanjian_for_backup SELECT {$pid},'now()','".$this->get_var('alasan','')."',* FROM perjanjian where peid='$peid'"); // mobile_jknv2_new (tambah alasan)
            if(!$ok){
                if($is_inpatient=='t')
                die("<script language=javascript>window.alert('Backup data lab order detail Failed...!');window.location.replace('?mod=patient_perjanjian&is_inpatient=t&".SID."');</script>");
                else
                die("<script language=javascript>window.alert('Backup data lab order detail Failed...!');window.location.replace('?mod=patient_perjanjian&is_inpatient=f&".SID."');</script>");
            }
					
						$base->dbquery("delete from perjanjian where peid='$peid'");
					}

			//B: mobile_jknv2_new
			if($is_inpatient!='t'){
				$cek_is_jkn = $base->dbQuery("SELECT (CASE WHEN no_kartu_jkn IS NOT NULL AND no_kartu_jkn <> '' AND kode_booking_jkn IS NOT NULL THEN 't' ELSE 'f' END) as is_mobile_jkn, kode_booking_jkn
					FROM perjanjian_for_backup
					WHERE peid = ".$peid." AND delete_id = {$pid} ORDER BY peid DESC LIMIT 1");

				if($cek_is_jkn->fields['is_mobile_jkn'] == 't'){ // Jika pasien JKN
					LoadClass('modules.webservice_jknv2');
					$jkn = new webservice_jknv2($base);
					$kode_update = 99; // tidak hadir/batal
					$data_req['kodebooking'] = $cek_is_jkn->fields['kode_booking_jkn'];
					$data_req['taskid'] = @intval($kode_update);
					$data_req['waktu'] = @intval(strtotime(date('d-m-Y H:i:s'))*1000); //Waktu realtime
					$ok_save_jkn = $jkn->sub_save_log_jkn_new($base, $cek_is_jkn->fields['kode_booking_jkn'], $kode_update, $data_req, $this->S['userdata']->pid);
					if($ok_save_jkn) {
						if($jkn->sub_get_config_send_jkn($base,8)){ // Cek config pengiriman
							$jkn->sub_send_log_jkn($base, $cek_is_jkn->fields['kode_booking_jkn'], $kode_update); // Kirim taskid 99
						}
					}

					//B: Proses API batal
					$kode_update = -4; // API Batal
					$data_req = array();
					$data_req['kodebooking'] = $cek_is_jkn->fields['kode_booking_jkn'];
					$data_req['keterangan'] = $this->get_var('alasan','');
					$ok_save_jkn = $jkn->sub_save_log_jkn_new($base, $cek_is_jkn->fields['kode_booking_jkn'], $kode_update, $data_req, $this->S['userdata']->pid);
					if($ok_save_jkn) {
						if($jkn->sub_get_config_send_jkn($base,10)){ // Cek config pengiriman
							$jkn->sub_send_log_jkn($base, $cek_is_jkn->fields['kode_booking_jkn'], $kode_update); // Kirim taskid -2
						}
					}
					//E: Proses API batal
				}
			}
			//E: mobile_jknv2_new

			//B: teramobilev3
			$url		= "/push/cancelPerjanjian";
			$json_data = array(
				"peid"  => $peid
			);
			$modRequest	= $this->mobileRequest($url, $json_data, false);
            //E: teramobilev3        

            if($is_inpatient=='t')
			die("<script language=javascript>window.location.replace('?mod=patient_perjanjian&is_inpatient=t&".SID."');</script>");
            else
            die("<script language=javascript>window.location.replace('?mod=patient_perjanjian&is_inpatient=f&".SID."');</script>");
		}

	}/*}}}*/

	function sub_cari_janji_new($base)
	{
		$tpl = $base->_get_tpl('search_janji_new.html');
		
		// tanggal and jam 
		$dp = new dateparse;
		$d=$this->get_var('d',date("d"));
		$m=$this->get_var('m',date("m"));
		$y=$this->get_var('y',date("Y"));
		$d2=$this->get_var('d2',date("d"));
		$m2=$this->get_var('m2',date("m"));
		$y2=$this->get_var('y2',date("Y"));
			
		$start = $y."-".$m."-".$d;
		$end = $y2."-".$m2."-".$d2;
		// -------------------
			
		$tpl->assign(array(
			'AHREF'   => '?' . MYSID,
			'SID'	=> MYSID,
			'DD'		=> $dp->get_combo_option_date($d),
			'MM'		=> $dp->get_combo_option_month_long($m),
			'YY'		=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'D2'		=> $dp->get_combo_option_date($d2),
			'M2'		=> $dp->get_combo_option_month_long($m2),
			'Y2'		=> $dp->get_combo_option_year($y2,$y2-5,$y2+5),
			'INP'		=> $this->get_var('is_inpatient','f'),
			
			'FIND'    => '&nbsp;'.$base->getLang('Cari').'&nbsp;',
			'HIDDEN'  => "<input type=hidden name=mod value='patient_perjanjian_new'>",
			'TITLE'   => ($this->get_var('is_inpatient')=='f')?$base->getLang('Cari Pasien Perjanjian Rawat Jalan'):$base->getLang('Cari Pasien Perjanjian Rawat Inap')
		));
	
		$this->tpl = $tpl;
	}
	
	function sub_perjanjian_list_new($base)
	{
		$printable = $this->get_var('printable');
		$is_inpatient = $this->get_var('is_inpatient');
		$dp = new dateparse;
		if($printable != '') $tpl = $base->_get_tpl('print_pasien_perjanjian_new.html');
		else $tpl = $base->_get_tpl('patient_list_rawat_perjanjian_new.html');		
		$tpl->defineDynamicBlock(array('row'));
		
		$d=$this->get_var('d',date("d"));
		$m=$this->get_var('m',date("m"));
		$y=$this->get_var('y',date("Y"));
		$d2=$this->get_var('d2',date("d"));
		$m2=$this->get_var('m2',date("m"));
		$y2=$this->get_var('y2',date("Y"));
			
		$start = $y."-".$m."-".$d;
		$end = $y2."-".$m2."-".$d2;
		
		if($is_inpatient=='f') {
			$tpl->assign(array(
				'TITLE'	=>	'List Perjanjian Pasien Rawat Jalan',
				'rawat'	=>	'Jalan',
				));
		} else {
			$tpl->assign(array(
				'TITLE'	=>	'List Perjanjian Pasien Rawat Inap',
				'rawat'	=>	'Inap',
				));
		}
		$tpl->assign(array(
				'start'		=>	$dp->dbtstamp2string($start),
				'end'		=>	$dp->dbtstamp2string($end),
				'PRINT_URL'	=>	'?mod=print_patient_perjanjian_new&is_inpatient='.$is_inpatient.'&d='.$d.'&m='.$m.'&y='.$y.'&d2='.$d2.'&m2='.$m2.'&y2='.$y2.'&printable=yes&'.MYSID
			));
		
		$sql = "
				select a.pid,b.regpid,a.name_real,a.addr_str
					   ,a.ph_code, a.ph_nr, c.name_formal
					   , e.name_real as dokter, d.start_hour, d.end_hour
				from person a, regpatient b
							   LEFT JOIN doctor_schedule d ON (b.dsid=d.dsid)
							   LEFT JOIN person e ON (d.pid=e.pid)
					 , department c
				where a.pid=b.pid and b.is_perjanjian='t' 
					  and b.is_inpatient = '$is_inpatient' 
					  and date(b.reg_date) between '$start' and '$end' 
					  and b.current_dept_nr=c.did
				";		
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$rs = $p->Execute($sql,50,50);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row >50)
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}
		
		if($rs->EOF) {
			$tpl->assign('KOSONG','Tidak Ada Pasien Perjanjian Untuk Periode '.$dp->dbtstamp2string($start).' s/d '.$dp->dbtstamp2string($end));
			$tpl->assign('row','');
		}else $tpl->assign('KOSONG','');
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'BG'			=>	($no++%2==1)?"#939393" :"#F5F5F5",
				'VNOURUT'		=>	$no,
				'VNORM'   		=> 	$this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'			=>	$rs->fields['name_real'],
				'VALAMAT' 		=> 	$rs->fields['alamat'],
				'VDOC'			=>	$rs->fields['ph_code'].' '.$rs->fields['ph_nr'],
				'UNIT'			=>	$rs->fields['name_formal'],	
				'DK'			=>	$rs->fields['dokter'],
				'JP'			=>	$rs->fields['start_hour'].' - '.$rs->fields['end_hour'],
				'ONCLICK_CANCEL'=>	"?mod=patient_perjanjian_cancel&cmd=cancel_registration&act=is_perj&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID,
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}

	/**
     * sub_perjanjian_grouping
     * digunakan untuk menampilkan gruping appoitment dokter per jam jadwal dokternya
     * @author cv icep@terakorp.com, 28-10-2014
    */
	function sub_perjanjian_grouping($base)/*{{{*/
	{
		//$base->db->debug = true;
        $tpl = $base->_get_tpl('perjanjian_grouping_list.html');
        
        $tgl1       = $this->get_var('tgl1',date('d-m-Y'));
        $doctor_id  = $this->get_var('doctor_id','');
        $did        = $this->get_var('did','');
        //$tipeid     = $this->get_var('tipeid','');
        $d = new dateparse;
        
        $tpl->defineDynamicBlock(array('search','print'));
        $tpl2 =& $tpl->defineDynamicBlock('row');
        $tpl3 =& $tpl2->defineDynamicBlock('row_detail');
        
        //XLS ATAU HTML ?
        if ($this->get_var('xls') == 't')
        {
            $tpl->Assign('search','');
            $tpl->Assign('print','');
            $tableTitle = 'tableTitle';
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=Group_appointments_schedule.xls');
            
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
            $fd         = fopen ($filename, "r");
            $css        .= fread ($fd, filesize ($filename));
            fclose ($fd);
            $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
            $fd         = fopen ($filename, "r");
            $css        .= fread ($fd, filesize ($filename));
            fclose ($fd);
            $newtpl     = $base->_get_tpl('one_var.html');
            $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
            $newtpl->parseConcat();
            $this->no_format_money = true;
        }
        else if($this->get_var('prn') == 't')
        {
            $tpl->Assign('search','');
            $tableTitle = 'print';
        }else{
            $tpl->Assign('print','');
            $tableTitle = 'tableTitle';
        }
        
        
        //------------- START STATIC --------------------------------------------------
        //language weekday names
        //note : 0 = minggu, 1 = senin, 2 = selasa, ...... , 6 = sabtu
        $dayname   = array("Minggu","Senin","Selasa","Rabu","Kamis", "Jum'at","Sabtu");
        
        //group names
        $groupname   = array("","A","B","C","D","E","F","G","H","I","J","K","L","M","N","O","P","Q","R","S","T","U","V","W","X","Y","Z");
        
        //List Dokter
    	$sql_dok = "SELECT nama,pid FROM list_dokter order by nama";
    	$rs_dok = $base->dbquery($sql_dok);
    	$cb_dok = $rs_dok->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox" id="doctor_id"');
        
        //$rs_dept = $this->_get_data_department($base, 'f', '0', 't');
        $rs_dept = $base->dbquery("SELECT a.name_formal, a.did FROM department a 
                            	    WHERE a.did NOT IN(17,5,15) 
                        	    	  AND   a.did IN(
                          	  	              SELECT b.did FROM doctor_schedule b
                        		              WHERE b.did=a.did)
                        	    	ORDER BY a.name_formal");
	    $cb_dept = $rs_dept->getMenu2('did',$did,true,false,0,'class="textbox" id="did"');
        
        $sqlt = "  SELECT '".$base->getLang('Rawat Jalan')."' as tipe, 'f' as id UNION ALL
                   SELECT '".$base->getLang('Rawat Inap')."' as tipe, 't' as id";
        $rs_t = $base->dbquery($sqlt);     
        $cb_tiper = $rs_t->getmenu2('tipeid',$tipeid,false,false,0,'class="textbox" id="tipeid"');
        
		$tpl->assign(array(
			'TITLE'		    => $base->getLang('Group appointments schedule'),
            'DAFTAR_PASIEN_DR'    => $base->getLang('DAFTAR PASIEN DOKTER'),
			'HARI'	=> $base->getLang('HARI'),
			'TANGGAL'	    => $base->getLang('TANGGAL'),
			'KELOMPOK'	    => $base->getLang('KELOMPOK'),
            
            'Periode'	    => $base->getLang('Tanggal'),
            'Dokter'        => $base->getLang('Pilih Nama Dokter'),
            'Departemen'    => $base->getLang('Departemen'),
            'Tipe rawat'    => $base->getLang('Tipe Rawat'),
            'Nama'		    => $base->getLang('Nama'),
			'MR_TTL'	    => $base->getLang('No. MR/ Tgl. Lahir'),
            'No. Telp'	    => $base->getLang('No. Telp'),
            'Pasien_diminta'=> $base->getLang('Pasien diminta hadir'),
            'sebelum'       => $base->getLang('menit sebelum jam'),
            'Departemen belum di pilih' => $base->getLang('Departemen belum di pilih'), 
                       
            'mod_action'    => '?mod=perjanjian_cmd&cmd=perjanjian_grouping',
            'mod_excel'     => '?mod=perjanjian_cmd_noheader&cmd=perjanjian_grouping',
            'tgl1'          => $tgl1,
            'VDOCTOR'	    => $cb_dok,
            'VDEPT'		    => $cb_dept,  
            'VTIPE'         => $cb_tiper, 
            
            'VTGL'          => strtoupper($d->isodate2stringina(date('Y-m-d', strtotime($tgl1 )))), 
            'VHARI'         => strtoupper($dayname[date('w', strtotime($tgl1))]),
            'listing'       => ($this->get_var('prn') == 't')? 'print' : 'listing',
			'sid'		    => MYSID,
            
		));        
        //------------- END STATIC --------------------------------------------------
        
        
        //------------- START DYNAMIC --------------------------------------------------
        
        if($this->get_var('aksi')){
            $weekday= date('w', strtotime($tgl1));
            $year   = date('Y',strtotime($tgl1));
            $month  = date('m',strtotime($tgl1));
            $day    = date('d',strtotime($tgl1));
            //echo $year." ".$month." ".$day;
            $addSQL = '';
            
            if($doctor_id!='')
                $addSQL .= " AND a.pid=".$doctor_id;
            
            if($did!='')
                $addSQL .= " AND a.did=".$did;
                
            $sql = "SELECT a.weekday,to_char(a.start_hour,'00')||':'|| to_char(a.start_minute,'00') ||' - '||to_char(a.end_hour,'00') ||':'|| to_char(a.end_minute,'00') AS jadwal
                        ,a.start_hour,a.start_minute,a.end_hour,a.end_minute,a.spare_time,a.dsid,a.pid, get_name(a.pid) as dokter,a.did
                    FROM   doctor_schedule a
                    	JOIN perjanjian b ON b.dsid=a.dsid
                    WHERE DATE(b.tgl_janji) = DATE('".$tgl1."')
                    ".$addSQL."
                    GROUP BY a.dsid,a.weekday,a.start_hour,a.start_minute,a.end_hour,a.end_minute,a.spare_time,a.pid,a.did
                    ORDER BY a.start_hour";
        	$rs = $base->dbQuery($sql);
            //echo "<pre>".$sql."</pre>";
            
            if ($rs->EOF) 
                $tpl->assign('row',""); 
                
    	    $no =  1;
            
            while(!$rs->EOF){
                
                $tpl->assignDynamic('row',array(
                    'VDR'       => $rs->fields['dokter'],
                )); 
                
                $per_duration = $rs->fields['spare_time'];
    			$shour = str_pad($rs->fields['start_hour'],2,'0',STR_PAD_LEFT);
    			$ehour = str_pad($rs->fields['end_hour'],2,'0',STR_PAD_LEFT);
    			$sminu = str_pad($rs->fields['start_minute'],2,'0',STR_PAD_LEFT);
    			$eminu = str_pad($rs->fields['end_minute'],2,'0',STR_PAD_LEFT);
    			$start_time = mktime($shour,$sminu,0,$month,$day,$year);
    			$finish_time = mktime($ehour,$eminu,0,$month,$day,$year);
    			
    			if($per_duration == '' || $per_duration < 1) $per_duration = 10;
    			//echo "<br><br>per_duration=".$per_duration." starttime=".$start_time." finishtime=".$finish_time." shour=".$shour." sminu=".$sminu." ehour=".$ehour." eminu=".$eminu;
                
                //hitung durasi waktu
                $durasi= $finish_time - $start_time;
                $totalMenit = $durasi/60;
                $totalJam = explode(".",$totalMenit/60);
                $sisaMenit = ($totalMenit/60)-$totalJam[0];
                $sisaMenitFinal = $sisaMenit*60;
                
                if($per_duration < 10){
                    $bagiGroup = 30;
                }else{
                    $bagiGroup = 60;
                }
                $jmlGroup = ceil($totalMenit/$bagiGroup); // pembulatan ke atas
                //echo "<br>jmlGroup=".$jmlGroup." durasi=".$durasi." totalMenit=".$totalMenit." totalJam=".$totalJam[0]." sisaMenit=".$sisaMenit." sisaMenitFinal=".$sisaMenitFinal;
                
    			$minute = $sminu;
    			$add_minute = 0;
    			$next_time = 0;
    			$no_urut = 1;
                $x = 1;
                
                $vhour = $shour.':'.$sminu;
                for($i=1;$i<=$jmlGroup;$i++){
                    $no = 1;
                    $jamAwal = $vhour;
                    $jamAkhir = date('H:i',mktime($shour,$minute+(($bagiGroup)*$i),0,$month,$day,$year));
                    
                    $myheader ="<div class='".$tableTitle."' style='font-size:14px;'>KELOMPOK ".$groupname[$i]." <span style='font-size:14px;float:right;'>".$jamAwal." - ".$jamAkhir."</span></div>
                                <table width='100%'>
                                <thead>
                                <tr> 
                                    <th>No.</th>
                                    <th>{Nama}</th>
                                    <th>{MR_TTL}</th>
                                    <th>{No. Telp}</th>
                                </tr>
                                </thead>
                                <tbody>
                                ";
                    $tpl2->assignDynamic("row_detail",array(
                            'MYHEADER'       => $myheader,
                            'MYFOOTER'       => '',
                            'vno'       => '',
                            'vnama'     => '',
                            'vmr_ttl'   => '',
                            'vtelp'     => '',
                    ));
                    $tpl2->parseConcatDynamic("row_detail");
                    
                    $finish_times = mktime($shour,$minute+($bagiGroup*($i)),0,$month,$day,$year);
                    
                    while($next_time < $finish_times)
        			{
                   		$next_time = mktime($shour,$minute+$add_minute,0,$month,$day,$year);							
        				
        				$until_time = mktime($shour,$minute+$add_minute+$per_duration,0-1,$month,$day,$year);
        				$timeToAssign = getdate($next_time);
        				$vhour = date('H:i',$next_time);
        				
        				$add_minute += $per_duration;
                        $pasien = $this->check_patient_app_time($base,$rs->fields['pid'],$did,$tgl1,$rs->fields['dsid'],$no_urut);
                        //echo "<br>next_time=".$next_time." until_time=".$until_time." timeToAssign=".$timeToAssign['hours'].":".$timeToAssign['minutes']." jamToPrint=".$jamToPrint." add_minute=".$add_minute." urutan=".$no_urut." pasien=".$pasien['nama_janji']." ".$pasien['telp'];
                        $mt_ttl = $this->get_medical_record_id($pasien['pid'])." / ".$d->isodate2stringina($pasien['date_birth']);
                        $tpl2->assignDynamic("row_detail",array(
                            'vno'       => $no++,
                            'vnama'     => ($pasien['nama_janji']=='')? '' : $pasien['nama_janji']."&nbsp;&nbsp;<strong style=\"font-style: italic;\">[nomor urut : ".$no_urut." ]</strong>",
                            'vmr_ttl'   => ($pasien['nama_janji']=='')? '' : $mt_ttl,
                            'vtelp'     => $pasien['telp'],
                            'MYHEADER'       => '',
                            'MYFOOTER'  => ''
                        ));
                        $tpl2->parseConcatDynamic("row_detail");
                        
                        $no_urut++;
                    }
                    $cek_spare = $rs->fields['spare_time'];
                    if($cek_spare == '' || $cek_spare < 10){
                        $menit_hadir = 30;
                    }else{
                        $menit_hadir = 15;
                    }
                    
                    $myfooter ="</tbody>
                                <tfoot>
                                    <tr><td colspan='4'>{Pasien_diminta} ".$menit_hadir." {sebelum} ".$jamAwal."</td></tr>
                                </tfoot>
                                </table>";
                    $tpl2->assignDynamic("row_detail",array(
                            'MYFOOTER'       => $myfooter,
                            'MYHEADER'       => '',
                            'vno'       => '',
                            'vnama'     => '',
                            'vmr_ttl'   => '',
                            'vtelp'     => '',
                    ));
                    $tpl2->parseConcatDynamic("row_detail");
                }    
                $tpl->parseConcatDynamic('row');
                $tpl3->emptyparsedpage();
                $rs->movenext();
                
            }   
        }else{
            $tpl->assign(array(
			 'row' => '',
            ));
        }//end if act  
        //------------- END DYNAMIC --------------------------------------------------
        
		$this->tpl = $tpl;	
		
	}/*}}}*/
    
    /**
     * check_patient_app_time
     * digunakan untuk mengecek jadwa yang di pilih pasien, jadwal pasien perjanjian itu yang di simpatnnya adalah no_urut, dan itu dipengaruhi juga oleh spare_time 
     * dari jadwal dokter (doctor_schedule), sehingga jika spare_time di doctor_schedule maka otomatis waktu yang di pilih pasien di perjanjian juga akan berubah
     * @author cv icep@terakorp.com, 28-10-2014
    */
    function check_patient_app_time($base,$doc_id,$did,$tgl,$dsid,$no)/*{{{*/
	{
		$base->db->debug = false;
        $sql = "SELECT a.peid,a.dsid,a.did,a.doctor_id,a.pid,a.nama,a.date_birth,COALESCE(a.telp,a.telp_kantor) as telp,a.no_urut
                FROM perjanjian a
                WHERE a.dsid = ".$dsid." AND a.did = ".$did." AND a.doctor_id = ".$doc_id." AND a.no_urut=".$no." AND DATE(a.tgl_janji) = DATE('".$tgl."')";
                //echo "<pre>".$sql."</pre>";
		$rs  = $base->dbQuery($sql);
		
		$base->db->debug = false;
		
		$pasien['peid'] = $rs->fields['peid'];
        $pasien['dsid'] = $rs->fields['dsid'];
        $pasien['pid']  = $rs->fields['pid'];
        $pasien['nama_janji'] = $rs->fields['nama'];
        $pasien['date_birth'] = $rs->fields['date_birth'];
        $pasien['telp'] = $rs->fields['telp'];
        $pasien['no_urut'] = $rs->fields['no_urut'];
		
		return $pasien;
	}/*}}}*/

	function sub_reject_penjamin($base)
	{
		$tpl = $base->_get_tpl('batal_verifikasi_pasien_perjanjian.html');
		$peid = $this->get_var('peid');
		$is_inpatient = $this->get_var('is_inpatient');
    $tpl->assign(array(
                'TITLE' =>  $base->getLang('Batal verifikasi pasien perjanjian'),
                'VPEID'    =>  $peid,
                'is_inpatient'    =>  $is_inpatient,
                'SUBMIT'    =>  $base->getLang('Simpan')
                ));

    $this->tpl = $tpl;
	}

	function sub_verif_penjamin($base)
	{
		$tpl = $base->_get_tpl('verifikasi_pasien_perjanjian.html');
		$peid = $this->get_var('peid');
		$rs = $base->dbquery("SELECT * FROM perjanjian WHERE peid = ".$peid);
		$data_json = json_decode($rs->fields['data_lain'], true);
    $ext = substr($data_json['info_asuransi']['surat_jaminan'],-3);
    $foto = md5(str_replace('insurance/','',$data_json['info_asuransi']['surat_jaminan']));
		$is_inpatient = $this->get_var('is_inpatient');
    $tpl->assign(array(
                'TITLE' =>  $base->getLang('Verifikasi Pasien Perjanjian'),
                'VPEID'    =>  $peid,
                'is_inpatient'    =>  $is_inpatient,
                'img'    =>  'ektpmobile/'.$foto.'_suratjamin.'.$ext.'',
                'SUBMIT'    =>  $base->getLang('Approve')
                ));

    $this->tpl = $tpl;
	}
			

}
?>
