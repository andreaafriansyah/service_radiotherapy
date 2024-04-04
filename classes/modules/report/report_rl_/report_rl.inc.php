<?php
/**
 * @author  Rio  <rio@terakorp.com>
 * @updated Jaya [Tue Jan 20 11:02:37 WIB 2004]
 * @updated luki <luki@terakorp.com> [Mon Jun 20 11:28:50 WIT 2005]
  * @updated antio <antio_7@yahoo.com> [Thurs Feb 21 16:16:50 2008]  --- > line 8699 ; line 8997 ; line 8999
*/
loadClass('dateparse');
class report_rl extends report
{
	var $tpl = "";
	var $modname = "Report RL";
	var $errormsg="";

	//parameter 'base' is a caller class that extends base class
	function report_rl(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("report_rl: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report_rl: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

 	function sub_controller($base)/*{{{*/
	{
			$submenu = $this->get_var('cmd');
			if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
			{
					$func = "sub_$submenu";
					$this->$func($base);
			}
			else return $this->sub_view_flow($base);
	}/*}}}*/
	
	function sub_report_rl_list($base)
	{
		$exc = $this->get_var('exc');
		$prn = $this->get_var('prn');		
		$submit = $this->get_var('submit');		
		$tpl = $base->_get_tpl('report_rl_list.html');
		if($exc) {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Laporan-RL1.xls');
			$tpl = $base->_get_tpl('report_rl_list_exc.html');
		} elseif($prn) {
			$tpl = $base->_get_tpl('report_rl_list_exc.html');
			$tpl->assign('PRINT', 'window.print();window.location.replace(\'?mod=report_rl2&cmd=report_rl_list&tgl1='.$this->get_var('tgl1',date('d-m-Y')).'&tgl2='.$this->get_var('tgl2',date('d-m-Y')).'&submit=Tampil&'.MYSID.'\');');
		}
		$tpl->defineDynamicBlock(array('row', 'hclass', 'noclass'));
		$dp = new dateparse;
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
						'tgl1' => $start,
						'tgl2' => $end,
						'vtgl1' => $dp->dbtstamp2string($start),
						'vtgl2' => $dp->dbtstamp2string($end),
        ));	
				
		# start : array kelas perawatan
		$sqlKelas = "SELECT a.hcid, a.class_name
								FROM hotel_class a 
								WHERE a.is_temp_closed = false AND a.is_delete = false AND a.hcid NOT IN (0,13)
								ORDER BY a.urutan";
		$rsKelas = $base->dbQuery($sqlKelas);
		if(!$rsKelas->EOF) while(!$rsKelas->EOF) {
				$arrClass[$rsKelas->fields['hcid']] = $rsKelas->fields['class_name'];
				$rsKelas->moveNext();
		}
		
		$countClass = 0;
		$nClass = 12;
		if($arrClass && is_array($arrClass)) foreach($arrClass as $hcid => $className) {
				$tpl->assignDynamic('hclass', array(
						'header_kelas'		=>	$className,
				));				
				$tpl->parseConcatDynamic('hclass');
				
				$tpl->assignDynamic('noclass', array(
						'nClass'		=>	$nClass,
				));
				$countClass++;
				$nClass++;
				$tpl->parseConcatDynamic('noclass');
		}
		
		$tpl->assign(array(
			'colspanKelas'	=> $countClass,
			'lNo'						=> $nClass,
			));
		# end : array kelas perawatan
		
		if($submit || $exc || $prn)
		{
				//$sql = "SELECT did,name_formal FROM department ORDER BY did";
				$sql = "SELECT p.did, p.name_short, 
									(SELECT count(r.regpid)
								FROM regpatient r, list_dokter l 
								INNER JOIN doctor_dept d 
									 ON (l.empid = d.empid AND d.did = (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid LIMIT 1))
								WHERE r.doctor_id = l.pid
									AND r.is_inpatient = 't'
									AND DATE(r.reg_date) < ('$start') AND DATE(r.discharge_date) >= ('$start') 
									AND d.did = p.did) as pasien_awal,
								 (SELECT count(r.regpid)
								FROM regpatient r, list_dokter l 
								INNER JOIN doctor_dept d 
									 ON (l.empid = d.empid AND d.did = (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid LIMIT 1))
								WHERE r.doctor_id = l.pid
									AND r.is_inpatient = 't'
									AND DATE(r.reg_date) BETWEEN DATE('$start') AND DATE('$end') 
									AND d.did = p.did) as pasien_masuk,
								 (SELECT count(r.regpid)
								FROM regpatient r, list_dokter l 
								INNER JOIN doctor_dept d 
									 ON (l.empid = d.empid AND d.did = (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid LIMIT 1))
								WHERE r.doctor_id = l.pid
									AND r.is_inpatient = 't'
									AND r.reg_status not LIKE 'dead'
									AND DATE(r.reg_date) BETWEEN DATE('$start') AND DATE('$end') 
									AND d.did = p.did) as pasien_keluar_hidup,
								 (SELECT count(r.regpid)
								FROM regpatient r, list_dokter l 
								INNER JOIN doctor_dept d 
									 ON  (l.empid = d.empid AND d.did = (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid LIMIT 1))
								WHERE r.doctor_id = l.pid
									AND r.is_inpatient = 't'
									AND r.reg_status LIKE 'dead'
									AND DATE(r.reg_date) BETWEEN DATE('$start') AND DATE('$end') 
									AND (SELECT (date_part('year',age(r.discharge_date,r.reg_date))*8640)::integer
														+ (date_part('month',age(r.discharge_date,r.reg_date))*720)::integer
														+ (date_part('day',age(r.discharge_date,r.reg_date))*24)::integer 
												+ (date_part('hour',age(r.discharge_date,r.reg_date)))::integer) < 48 
									AND d.did = p.did) as pasien_keluar_mati1,
								 (SELECT count(r.regpid)
								FROM regpatient r, list_dokter l 
								INNER JOIN doctor_dept d 
									 ON  (l.empid = d.empid AND d.did = (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid LIMIT 1))
								WHERE r.doctor_id = l.pid
									AND r.is_inpatient = 't'
									AND r.reg_status LIKE 'dead'
									AND DATE(r.reg_date) BETWEEN DATE('$start') AND DATE('$end') 
									AND (SELECT (date_part('year',age(r.discharge_date,r.reg_date))*8640)::integer
														+ (date_part('month',age(r.discharge_date,r.reg_date))*720)::integer
														+ (date_part('day',age(r.discharge_date,r.reg_date))*24)::integer 
												+ (date_part('hour',age(r.discharge_date,r.reg_date)))::integer) >= 48 
									AND d.did = p.did) as pasien_keluar_mati2,
									(SELECT SUM(DATE(r.discharge_date) - DATE(r.reg_date))
								FROM regpatient r, list_dokter l 
								INNER JOIN doctor_dept d 
									 ON (l.empid = d.empid AND d.did = (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid LIMIT 1))
								WHERE r.doctor_id = l.pid
									AND r.is_inpatient = 't'
									AND DATE(r.reg_date) BETWEEN DATE('$start') AND DATE('$end') 
									AND d.did = p.did) as lama_rawat 
						FROM poly_list p
						WHERE p.did IN (select did from poly_tdk_sub) 
						ORDER BY p.name_short";
							
					$rs_cek = $base->dbquery($sqlcek);
					if (!$rs_cek->EOF){
						$awal_date  = $rs_cek->fields['start_date'];
						$akhir_date = $rs_cek->fields['exit_date'];
					}else{
						$awal_date  = $rs->fields['reg_date'];
						$akhir_date = $rs->fields['discharge_date'];
					}
						
				if($_SESSION['userdata']->pid==1) echo "<pre>$sql</pre>";
				$rs  = $base->dbquery($sql);
				$no  = 1;
				$totalValClass = 0;
				while(!$rs->EOF)
				{
					$did=$rs->fields['did'];
					//cek pasien mati di didnya
					$pasien_kecil = $rs->fields['pasien_keluar_mati1'];
					$pasien_besar = $rs->fields['pasien_keluar_mati2'];
					$pasien_mati  = $pasien_kecil + $pasien_besar;
					$pasien_akhir = ($rs->fields['pasien_awal']+$rs->fields['pasien_masuk']) - ($rs->fields['pasien_keluar_hidup']+$pasien_mati);
					
					$tpl->assignDynamic('row',array(
					'vno' 					=> $no,
					'vjenis_pelayanan'  	=> $rs->fields['name_short'],
					'v3'	  				=> $rs->fields['pasien_awal'],
					'vpasien_masuk'			=> $rs->fields['pasien_masuk'],
					'vpasien_keluar_hidup' 	=> $rs->fields['pasien_keluar_hidup'],
					'vpasien_mati_kecil'	=> $pasien_kecil,
					'vpasien_mati_besar'	=> $pasien_besar,
					'vpasien_mati'	  		=> $pasien_mati,
					'v9'	  => intval($rs->fields['lama_rawat']),
					'v10'	  => $pasien_akhir,
					
					'v12'	  => '&nbsp;',
					'v13'	  => '&nbsp;',
					'v14'	  => '&nbsp;',
					'v15'	  => '&nbsp;',
					'v16'	  => '&nbsp;',
					'v17'	  =>$no,
					));
					
					# start : array kelas perawatan
					$valClass = "";
					$totValClass = 0;
					if($arrClass && is_array($arrClass)) foreach($arrClass as $hcid => $className) {	
							$sqdClass = "(SELECT SUM(CASE WHEN date(b.dates) BETWEEN date(a.start_date) AND date(a.exit_date) THEN 1 ELSE 0 END)
														FROM patient_bed_usage a, 
																 (select mydatequery.mydate as dates 
																	from (select ( date('$start') + myintervalquery.myinterval)::date as mydate
																			 from (select (s.t ||' days')::interval as myinterval
																						from generate_series(0,(date('$end') - date('$start'))::integer) as s(t)
																						) as myintervalquery 
																	)
														as mydatequery) b, regpatient c, list_dokter d
																	INNER JOIN doctor_dept e ON d.empid = e.empid AND e.did = " . $rs->fields['did'] . " 
														WHERE date(a.start_date) >= date('$start') AND date(a.exit_date) <= date('$end')
																	AND a.hbid IN (SELECT x.hbid FROM hotel_bed x, hotel_room y WHERE x.hrid = y.hrid AND y.hcid = ".$hcid.") 
																	AND c.regpid = a.regpid AND c.doctor_id = d.pid)
														UNION ALL
														(SELECT SUM(CASE WHEN date(b.dates) BETWEEN date(a.reg_date) AND date(COALESCE(a.discharge_date, now())) THEN 1 ELSE 0 END)
														FROM regpatient a, 
																 (select mydatequery.mydate as dates 
																	from (select ( date('$start') + myintervalquery.myinterval)::date as mydate
																			 from (select (s.t ||' days')::interval as myinterval
																						from generate_series(0,(date('$end') - date('$start'))::integer) as s(t)
																						) as myintervalquery 
																	)
														as mydatequery) b, list_dokter d
																	INNER JOIN doctor_dept e ON d.empid = e.empid AND e.did = " . $rs->fields['did'] . " 
														WHERE date(a.reg_date) >= date('$start') AND date(COALESCE(a.discharge_date, now())) <= date('$end')
																	AND a.current_bed_nr IN (SELECT x.hbid FROM hotel_bed x, hotel_room y WHERE x.hrid = y.hrid AND y.hcid = ".$hcid.") 
																	AND a.doctor_id = d.pid AND a.regpid NOT IN (SELECT x.regpid FROM patient_bed_usage x))";
							#echo $sqdClass . '<hr>';
							$vClass = $base->dbGetOne($sqdClass);
							$vClass = intval($vClass);
							$totValClass += $vClass;							
							$valClass .= '<td align="right">'.$vClass.'&nbsp</td>';
					}
					
					$tpl->assignDynamic('row',array(
						'valClass'		=>	$valClass,
						'v11'	  			=>  $totValClass,
					));
					$totalValClass += $totValClass;
					# end : array kelas perawatan
					
					$tpl->parseConcatDynamic('row');
					$no++;
					$rs->MoveNext();
				};		
				#echo $totalValClass;
		} else {
				$tpl->assign(array(
						'row'		=> '',						
				));
		}
		
		$tpl->assign(array(
		'Jenis_Pelayanan'=>$base->getlang('JENIS PELAYANAN'),
		'Pasien'=>$base->getlang('Pasien'),
		'Awal'=>$base->getlang('Awal'),
		'Triwulan'=>$base->getlang('Triwulan'),
		'Pasien_Masuk'=>$base->getlang('Pasien Masuk'),
		'Pasien_Keluar_Hidup'=>$base->getlang('Pasien Keluar Hidup'),
		'Pasien_Keluar_Mati'=>$base->getlang('Pasien Keluar Mati'),
		'Jumlah_Lama_Rawat'=>$base->getlang('Jumlah Lama Rawat'),
		'Jam'=>$base->getlang('Jam '),
		'Jumlah'=>$base->getlang('Jumlah'),
		'Pasien'=>$base->getlang('Pasien'),
		'Akhir'=>$base->getlang('Akhir'),
		'Triwulan'=> 'Triwulan',
		'Hari'=>$base->getlang('Hari'),
		'Perawatan'=>$base->getlang('Perawatan'),
		'Rincian_Hari_Perawatan_per_Kelas'=>$base->getlang('Rincian Hari Perawatan Per Kelas'),
		'Kelas_Utama'=>$base->getlang('Kelas Utama'),
		'Tanpa_Kelas'=>$base->getlang('Tanpa Kelas'),
		'Kelas_I'=>$base->getlang('Kelas')." I",
		'Kelas_II'=>$base->getlang('Kelas')." II",
		'Kelas_III'=>$base->getlang('Kelas')." III",
		'REPORT_RL'=>$base->getlang('Laporan RL1'),
		'Tampil'=>$base->getlang('Tampil'),
		'Pilih Triwulan'=>$base->getlang('Pilih Triwulan'),
		'Tutup'=>$base->getLang('Tutup'),
		'Periode'=>$base->getLang('Periode'),
		'SID'		=>	MYSID
		));
		$this->tpl = $tpl;
	}/*}}}*/
    
    
    function sub_rl_data_dasar($base){
	$is_excel = $this->get_var('is_excel');
	if ($is_excel == "1") 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rl53penyakitranap_xls.xls');
		$tpl = $base->_get_tpl('rl_datadasar_baru.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl = $base->_get_tpl('rl_datadasar_baru.html');
	}
    
	$tpl->defineDynamicBlock(array('row', 'row1'));
	
	//hitung tempat tidur
	$sql_row = "SELECT * FROM hotel_class WHERE hcid not in (0,1,4,8,9,10,11,12,13,14) ORDER BY hcid";
	$rs_row = $base->dbquery($sql_row);
	$no = 1;
	while(!$rs_row->EOF) {
		
		$vjum_bed = $base->dbgetone("SELECT count(a.hbid) FROM vhotel_allbed a,hotel_bed b WHERE a.hbid=b.hbid AND b.is_del='f' and a.hcid=".$rs_row->fields['hcid']);
		$tpl->assignDynamic('row', array(
				'TTNO' 		=> '13.'.$no++,
				'VCLASS' 	=> $rs_row->fields['class_name'],
				'vjum_bed'	=> $vjum_bed,
			));
			
		$tpl->parseConcatDynamic('row');
		$rs_row->moveNext();	
	}
	//tenaga medis
	$sql_row1 = "SELECT * FROM tenaga_medis WHERE rl1='t' ORDER BY status";
	$rs_row1 = $base->dbquery($sql_row1);
	$no = 1;
	while(!$rs_row1->EOF) {
		
		$vjum = $base->dbgetone("SELECT count(pid) FROM person WHERE tmid=".$rs_row1->fields['tmid']);
		$tpl->assignDynamic('row1', array(
				'TNO' 		=> ($rs_row1->fields['status']!=6)?'14.'.$no++:'',
				'TNO1' 		=> ($rs_row1->fields['status']==6)?'15':'',
				'TITLE' 	=> ($rs_row1->fields['status']==1)?'Dokter '.$rs_row1->fields['title']:$rs_row1->fields['description'],
				'vjum'		=> $vjum,
			));
			
			$tpl->parseConcatDynamic('row1');
			$rs_row1->moveNext();	
	}
    $save_to_excel = '<input type="submit" value = "Excel" name="is_excel"  class="buttons">';



		$logo =  $base->dbGetOne("select data from configs where confname='logo_print'");
		$company =  $base->dbGetOne("select data from configs where confname='company_name'");
		$address =  $base->dbGetOne("select data from configs where confname='company_address'");
		$phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
		$fax   =  $base->dbGetOne("select data from configs where confname='company_fax'");
		$city    =  $base->dbGetOne("select data from configs where confname='city'");
		$provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
	
	    $sql = "SELECT data FROM configs_rs WHERE confname='ar_company_rek'";
		$scomp_rek = $base->dbGetOne($sql);
		$sql = "SELECT data FROM configs_rs WHERE confname='ar_phone'";
		$iniphone = $base->dbGetOne($sql);
		$sql = "SELECT data FROM configs_rs WHERE confname='ar_fax'";
		$inifax = $base->dbGetOne($sql);
		$sql = "SELECT data FROM configs_rs WHERE confname='ar_jabatan_finance'";
		$jabfin = $base->dbGetOne($sql);
		$kode_rs = $base->dbgetone("SELECT data FROM configs WHERE confname = 'kode_rs'");
		$registrasi_rs = $base->dbgetone("SELECT data FROM configs WHERE confname = 'registrasi_rs'");
		$jenis_rs = $base->dbgetone("SELECT data FROM configs WHERE confname = 'jenis_rs'");
		$kelas_rs = $base->dbgetone("SELECT array(SELECT class_name FROM hotel_class WHERE hcid not in (0,1,4,8,9,10,11,12,13,14) ORDER BY hcid)");
		$kelas_rs = str_replace('{','',$kelas_rs);
		$kelas_rs = str_replace('}','',$kelas_rs);
		$kelas_rs = str_replace("\"",'',$kelas_rs);
		$direktur = $base->dbgetone("SELECT data FROM configs WHERE confname = 'nama_direktur'");
		$penyelenggara = $base->dbgetone("SELECT data FROM configs WHERE confname = 'nama_penyelenggara'");
		$kode_pos = $base->dbgetone("SELECT data FROM configs WHERE confname = 'kode_pos'");
		$no_humas = $base->dbgetone("SELECT data FROM configs WHERE confname = 'no_humas'");
		$website = $base->dbgetone("SELECT data FROM configs WHERE confname = 'website'");
		$luas_tanah = $base->dbgetone("SELECT data FROM configs WHERE confname = 'luas_tanah'");
		$luas_bangunan = $base->dbgetone("SELECT data FROM configs WHERE confname = 'luas_bangunan'");
		$no_izin = $base->dbgetone("SELECT data FROM configs WHERE confname = 'no_izin'");
		$tgl_izin = $base->dbgetone("SELECT data FROM configs WHERE confname = 'tgl_izin'");
		$oleh_izin = $base->dbgetone("SELECT data FROM configs WHERE confname = 'oleh_izin'");
		$sifat_izin = $base->dbgetone("SELECT data FROM configs WHERE confname = 'sifat_izin'");
		$masa_berlaku_izin = $base->dbgetone("SELECT data FROM configs WHERE confname = 'masa_berlaku_izin'");
		$status_penyelenggara = $base->dbgetone("SELECT data FROM configs WHERE confname = 'status_penyelenggara'");
		$akreditasi_pertahapan = $base->dbgetone("SELECT data FROM configs WHERE confname = 'akreditasi_pertahapan'");
		$akreditasi_status = $base->dbgetone("SELECT data FROM configs WHERE confname = 'akreditasi_status'");
		$akreditasi_tgl = $base->dbgetone("SELECT data FROM configs WHERE confname = 'akreditasi_tgl'");
		
		$tpl->assign(array(
		  'VTAHUN'                     => date('Y'),
          'EXCEL'                      => $save_to_excel,
		  'VLOGO'                      => $base->getLang($logo),
		  'VCOMPANY'                   => $base->getLang($company),
		  'VADDRESS'                   => $base->getLang($address),
		  'PHONEFAX'                   => $base->getLang('Phone/Fax'),
		  'VPHONE'                     => $phone,
		  'VFAX'                       => $fax,
		  'VCITY'                      => $city,
		  'VPROV'                      => $base->getLang($provinsi),
		  'COMPANY_REK'                => $scomp_rek,
		  'COMPANY_PHONE'              => $iniphone,
		  'COMPANY_FAX'                => $inifax,
		  'JABFIN'                     => $jabfin,
          'VMAIL'                      => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_email'") ,
		  'VKODERS'					   => $kode_rs,
		  'VREGISTRASI_RS'				=> $registrasi_rs,
		  'VJENIS_RS'					=> $jenis_rs,
		  'VKELAS'						=> $kelas_rs,
		  'VDIREKTUR'					=> $direktur,
		  'VPENYELENGGARA'				=> $penyelenggara,
		  'VKODE_POS'					=> $kode_pos,
		  'VNO_HUMAS'					=> $no_humas,
		  'VWEBSITE'					=> $website,
		  'VLUAS_TANAH'					=> $luas_tanah,
		  'VLUAS_BANGUNAN'				=> $luas_bangunan,
		  'VNO_IZIN'					=> $no_izin,
		  'VTGL_IZIN'					=> $tgl_izin,
		  'VOLEH_IZIN'					=> $oleh_izin,
		  'SIFAT_IZIN'					=> $sifat_izin,
		  'VMASA_BERLAKU_IZIN'			=> $masa_berlaku_izin,
		  'VSTATUS_PENYELENGGARA'		=> $status_penyelenggara,
		  'VAKREDITASI_PERTAHAPAN'		=> $akreditasi_pertahapan,
		  'VAKREDITASI_STATUS'			=> $akreditasi_status,
		  'VAKREDITASI_TGL'				=> $akreditasi_tgl,
		  'VSHOW'						=> ($is_excel==1)?'none':'',
		));
		$this->tpl = $tpl;
    }	

	function sub_indikator_pelayanan($base){
		$m1=$m2=$this->get_var('m1',date("m"));
		$y=$this->get_var('y',date("Y"));
        
    if($this->get_var('is_excel')=='1') {
      $tpl = $base->_get_tpl('rl_indikator_dasar_xls.html');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename='.$type_name.'_'.date('Y-m-d').'.xls');
    } else $tpl = $base->_get_tpl('rl_indikator_dasar.html');

		
		$tpl->defineDynamicBlock('row');
		
		$ynow  = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear" id="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		if($this->get_var('is_excel')==1){
			$vshow='none'	;
			
		}
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
			'VSHOW'			=> $vshow,
		));
        
        
		$company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name_sort\'');
		$tpl->assign(array(
            'COMPANY' => strtoupper($company),
            'TAMPIL'  => $base->getLang('Tampil')
        ));
		$dt = new dateparse;
	 
	 //nirwan feb 2009 ... ini bikin salah mendefinisikan m2
    //if(date("m-d-Y")<date("m-d-Y", mktime (0,0,0,$m2,1,$y)))$m2=date("m");

    $ed=(($m2==date("m"))&&($y==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y));
		
    $tgla=date ("z", mktime (0,0,0,$m1,1,$y));
		$tglb=date ("z", mktime (0,0,0,$m2,$ed,$y));
		$jangka=($tglb-$tgla)+1;
    
  #echo 'bulan 1 ' . $m1 . 'bulan 2 '. $m2; 
    
    if ($m1>$m2)
		{
			die("<script language='javascript'>
          alert('".$base->getLang('Bulan Ke-1 Lebih Besar dari pada bulan Ke-2')." !!!');
          window.location.replace('?mod=perb_kinerja_prof_bln&".MYSID."');</script>");
		}
    
    $tgls = "<select name=\"m1\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
		$tpl->Assign('BLN1',$tgls);
		$tgls = "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tpl->Assign('BLN2',$tgls);
    $tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('THN',$tgls);
	
    /*
		$sql="SELECT SUM(msk) AS msk, SUM(msk_pin) AS msk_pin, SUM(krl_hdp) AS krl_hdp, SUM(krl_pin) AS krl_pin, 
      SUM(krlk2) AS krlk2, SUM(krll2) AS krll2, SUM(hp) AS hp, SUM(los) AS los, hcid, class
      FROM report_static WHERE bulan >='{$m1}' AND bulan <='{$m2}' AND tahun='{$y}' 
      GROUP BY hcid, class, roomprefix
      ORDER BY roomprefix";*/
   
	 	$start = $y.'-'.$m1.'-01';		
		
		if($m2==12) 
		{
			$m2 = 0;
			$y = $y+1;
		}
		
	 	$end = $y.'-'.($m2+1).'-01';
	 			
		$sql="select x.hcid,x.class_name,max(xx.kapasitas),sum(coalesce(xx.sebelum,0)) as sebelum,
								sum(coalesce(xx.masuk,0)) as masuk, sum(coalesce(xx.keluar,0)) as keluar, 
								sum(coalesce(xx.meninggal_48,0)) as meninggal_48, sum(coalesce(xx.meninggal,0)) as meninggal
					from
							(select hcid,class_name from hotel_class where hcid NOT IN(0,8,9,52)) x
							LEFT JOIN
							(select c.hcid,c.class_name,
											 (select count(hbid) from vhotel_allbed where hcid = c.hcid) as kapasitas,
											 count(case when a.start_date < '$start' and a.exit_date > '$start' then
																	1
														 else
																 null
														 end) as sebelum,
											 count(case when a.start_date >= '$start' and a.start_date < '$end' then
																	1
														 else
																 null
														 end) as masuk,
											 count(case when a.exit_date >= '$start' and a.exit_date < '$end' then
																	1
														 else
																 null
														 end) as keluar,
											 count(case when a.exit_date >= '$start' and a.exit_date < '$end' and b.reg_status = 'dead' and date_part('day',age(DATE(a.exit_date),DATE(a.start_date))) >= 2 then
											 					1
														 else
														 		null
														 end) as meninggal_48,
											 count(case when a.exit_date >= '$start' and a.exit_date < '$end' and b.reg_status = 'dead' then
											 					1
														 else
														 		null
														 end) as meninggal
								from vhotel_allbed c LEFT JOIN patient_bed_usage a ON a.hbid = c.hbid 
														LEFT JOIN regpatient b ON a.regpid = b.regpid
								group by c.class_name,c.hcid
								UNION ALL
								select c.hcid,c.class_name,
											 0 as kapasitas,
											 count(case when b.is_discharged is not true and b.reg_date < '$start' then
																	1
														 else
																 null
														 end) as sebelum,
											 count(case when b.reg_date >= '$start' and b.reg_date < '$end' then
																	1
														 else
																 null
														 end) as masuk,
											 0 as keluar,
											 0 as meninggal_48,
											 0 as meninggal
								from regpatient b, vhotel_allbed c
								where b.current_bed_nr = c.hbid and b.is_discharged is false
											and b.is_inpatient is true
								group by c.class_name,c.hcid) xx ON x.hcid = xx.hcid
						group by x.hcid,x.class_name
						order by x.hcid
						";
							
		$rs = $base->dbquery($sql);
		#echo '<pre>'.$sql.'</pre>';
    
		$jml_hari = $base->dbGetOne("select date('".$end."') - date('".$start."')");
		#echo $jml_hari;				
		
		if ($rs->EOF)
		$tpl->assign('row','<tr><td colspan="21" align="center" >'.$base->getLang('Data Tidak Ditemukan').' !</td></tr>');
		
		
		$no=$tot3=$tot4=$tot5=$tot6=$tot7=$tot8=$tot9=$tot10=$tot11=$tot12=$tothp=$totlos=$totkap=0;
		$totndr = $totgdr = $hariRawat = $totBor = $vthr = 0;
		while(!$rs->EOF)
        {
        	$lm_rawat=$base->dbGetOne("SELECT SUM(CASE WHEN (DATE(a.exit_date) - DATE(a.start_date)) = 0 THEN
																								 1 ELSE (DATE(a.exit_date) - DATE(a.start_date)) END)
																			FROM patient_bed_usage a, regpatient b, hotel_bed c, hotel_room d, hotel_nurse_station e
																			WHERE date(a.exit_date) >= '$start' and date(a.exit_date) < '$end' and
																							b.regpid=a.regpid $sql_add
																							AND a.hbid=c.hbid AND c.hrid=d.hrid AND 
																							e.hnsid=d.hnsid and d.hcid=".$rs->fields['hcid']);
					
					if($lm_rawat=='') $lm_rawat =0;
																												
        	$bed_tot=$base->dbGetOne("select count(a.hbid) 
																		from hotel_room d,hotel_bed a 
																		where d.hrid=a.hrid $sql_add AND d.hcid='".$rs->fields['hcid']."'");
																												
        	$pasien_old=$rs->fields['sebelum'];
        	$pasien_in=$rs->fields['masuk'];
			
			#echo 'start: ' . $start . ' :: end: ' . $end . '<br>'; 
			$end_of_the_day = mktime(0, 0, 0, $m2+1, 0, $y);
			$intervalDay = $next_of_the_day = $jmlPasien = $jmlPasienKeluar = $jmlPasienKeluarHidup = $jmlPasienMatiKurang48 = $jmlPasienMatiLebih48 = 0;
			while($next_of_the_day < $end_of_the_day) {			
				$next_of_the_day = mktime(0, 0, 0, $m1, 1+$intervalDay, $y);
				$theDay	= date('Y-m-d', $next_of_the_day);
				$sql_pasien_lama = "SELECT SUM(x.jml) FROM (
									SELECT COUNT(a.regpid) as jml
									FROM regpatient a, hotel_bed b, hotel_room c
									WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
										  DATE(a.reg_date) < '".$theDay."' AND DATE(a.discharge_date) > '".$theDay."' AND
										  c.hcid=".$rs->fields['hcid']."
									UNION ALL
									SELECT COUNT(a.regpid) as jml
									FROM regpatient a, hotel_bed b, hotel_room c
									WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
										  DATE(a.reg_date) < '".$theDay."' AND a.discharge_date IS NULL AND
										  c.hcid=".$rs->fields['hcid'].") x";
				$jmlPasienLamaPerDay = $base->dbGetOne($sql_pasien_lama);
				
				$sql_pasien_masuk = "SELECT SUM(x.jml) FROM (
									SELECT COUNT(a.regpid) as jml
									FROM regpatient a, hotel_bed b, hotel_room c
									WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
										  DATE(a.reg_date) >= '".$theDay."' AND DATE(a.discharge_date) < '".$theDay."' AND
										  c.hcid=".$rs->fields['hcid']."
									UNION ALL
									SELECT COUNT(a.regpid) as jml
									FROM regpatient a, hotel_bed b, hotel_room c
									WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
										  DATE(a.reg_date) >= '".$theDay."' AND a.discharge_date IS NULL AND
										  c.hcid=".$rs->fields['hcid'].") x";
				$jmlPasienMasukPerDay = $base->dbGetOne($sql_pasien_masuk);
				
				# JUMLAH PASIEN
				$jmlPasien+=(intval($jmlPasienLamaPerDay)+intval($jmlPasienMasukPerDay));
				
				# PASIEN KELUAR HIDUP-HIDUP
				$sql_pasien_keluar_hidup = "SELECT COUNT(CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
										 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
								   ELSE
										 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
								   END) as keluar_mati_kurang_samadengan_dari_24
							FROM regpatient a, hotel_bed b, hotel_room c
							WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND c.hcid=".$rs->fields['hcid']." AND
								  DATE(a.discharge_date) = '".$theDay."' AND (a.reg_status<>'dead' OR a.reg_status IS NULL) AND
								  a.is_inpatient=true AND a.is_discharged=true";				
				$vkh = $base->dbGetOne($sql_pasien_keluar_hidup);
				$jmlPasienKeluarHidup+=$vkh;
						
				# PASIEN KELUAR MATI KURANG SAMADENGAN DARI 48 JAM
				$sql_pasien_mati_kurang_samadengan_48 = "SELECT COUNT(CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
										 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
								   ELSE
										 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
								   END) as keluar_mati_kurang_samadengan_dari_24
							FROM regpatient a, hotel_bed b, hotel_room c
							WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND c.hcid=".$rs->fields['hcid']." AND
								  DATE(a.discharge_date) = '".$theDay."' AND a.reg_status='dead' AND
								  a.is_inpatient=true AND a.is_discharged=true AND
								  (CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
										 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
								   ELSE
										 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
								   END) <= 48";
				$vmk48 = $base->dbGetOne($sql_pasien_mati_kurang_samadengan_48);
				$jmlPasienMatiKurang48+=$vmk48;
				
				# PASIEN KELUAR MATI LEBIH DARI 48 JAM
				$sql_pasien_mati_lebih_48 = "SELECT COUNT(CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
										 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
								   ELSE
										 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
								   END) as keluar_mati_kurang_samadengan_dari_24
							FROM regpatient a, hotel_bed b, hotel_room c
							WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND c.hcid=".$rs->fields['hcid']." AND
								  DATE(a.discharge_date) = '".$theDay."' AND a.reg_status='dead' AND
								  a.is_inpatient=true AND a.is_discharged=true AND
								  (CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
										 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
								   ELSE
										 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
								   END) > 48";
				$vml48 = $base->dbGetOne($sql_pasien_mati_lebih_48);			
				$jmlPasienMatiLebih48+=$vml48;
				
				$intervalDay++;
			}
			
			# JUMLAH PASIEN KELUAR = JUMLAH PASIEN KELUAR HIDUP + JUMLAH PASIEN KELUAR MATI KURANG SAMADENGAN DARI 48 JAM + JUMLAH PASIEN KELUAR MATI LEBIH DARI 48 JAM;
			$jmlPasienKeluar+=$jmlPasienKeluarHidup+$jmlPasienMatiKurang48+$jmlPasienMatiLebih48;
			
			# HARI RAWAT 
			$hariRawat = $jmlPasien - $jmlPasienKeluar;
			
			# BOR 
			$borNewFormat = ($bed_tot==0) ? 0 : round((($hariRawat/($bed_tot * $jml_hari)) * 100),2);
			$totBor+=$borNewFormat;
			#$pasien_out=$rs->fields['keluar'];
			$pasien_out=$jmlPasienKeluarHidup+$jmlPasienMatiKurang48+$jmlPasienMatiLebih48;
        	//$bed_tot=$rs->fields['bed_tot'];
			$pasien_tot=$pasien_old+$pasien_in;
        	$pasien_tot_sisa=$pasien_tot-$pasien_out;
					
        	if($bed_tot!=0)			$bor=round(((($lm_rawat/$jml_hari)/$bed_tot)*100),2);
        	else	$bor=0;
					
        	if($pasien_out!=0)	$tol=round(((($bed_tot * $jml_hari)*(1-($bor/100)))/($pasien_out*1)),2);
        	else	$tol=0;
					
        	if($pasien_out!=0)	$los=round(($lm_rawat/($pasien_out*1)),2);
        	else	$los=0;
					
					if($bed_tot==0)
						$bto =0;
					else
        		$bto=round($pasien_out/$bed_tot,2);
					
					//echo $rs->fields['meninggal_48']."-".$rs->fields['keluar']."<br>";
					
					if($rs->fields['keluar']==0)
						$ndr = 0;
					else	
						$ndr = round(($rs->fields['meninggal_48']/$rs->fields['keluar']) * 1000,2);
        	
					if($rs->fields['keluar']==0)
						$gdr = 0;
					else	
						$gdr = round(($rs->fields['meninggal']/$rs->fields['keluar']) * 1000,2);
					
					//echo $rs->fields['meninggal'];
			
        	$tot1=$tot1+$bed_tot;
        	$tot2=$tot2+$pasien_old;
        	$tot3=$tot3+$pasien_in;
        	$tot4=$tot4+$pasien_tot;
        	$tot5=$tot5+$pasien_out;
        	$tot6=$tot6+$pasien_tot_sisa;
        	$tot7=$tot7+$lm_rawat;
			
			$vtkh+=$jmlPasienKeluarHidup;
			$vtmk48+=$jmlPasienMatiKurang48;
			$vtml48+=$jmlPasienMatiLebih48;
			$vthr+=$hariRawat;
					
					$totmeninggal_48 += $rs->fields['meninggal_48'];
					$totmeninggal += $rs->fields['meninggal'];
					
					$totndr = $totndr + $ndr;
					$totgdr = $totgdr + $gdr;
        	
					$tpl->assignDynamic('row',array(
			            'VNO'			=>  $no+1,
			            'VCLASS'	=>  $rs->fields['class_name'],
			            'V1'			=>  $bed_tot,
			            'V2'			=>  $pasien_old,
			            'V3'			=>	$pasien_in,
			            'V4'			=>	$pasien_tot,
			            'V5'			=>	$pasien_out,
			            'V6'			=>	$pasien_tot_sisa,
			            'V7'			=>	$lm_rawat,
			            #'V8'			=>	$bor,
						'V8'			=>	$borNewFormat,
			            'V9'			=>	$los,
			            'V10'			=>	$tol,
			            'V11'			=>	$bto, 
						'VNDR'		=> $ndr,
						'VGDR'		=> $gdr,
						
						'VKH'		=> $jmlPasienKeluarHidup,
						'VMK24'		=> $jmlPasienMatiKurang48,
						'VML24'		=> $jmlPasienMatiLebih48,
						'VHR'		=> $hariRawat,
					));
					$tpl->parseConcatDynamic('row');
					$rs->MoveNext();
					$no++;
        } 
				
	    if($this->get_var('tipe')=='2') $selectd="selected='selected'";
	    if($tot1!=0)$tot8=round(((($tot7/$jml_hari)/$tot1)*100),2);
	    if($tot5!=0)$tot9=round(($tot7/$tot5),2);
			
	    //if($tot5!=0)$tot10=round((($tot7-$tot6)/($tot5)),2);																	
			if($tot5!=0)$tot10=round(((($tot1 * $jml_hari) * (1-($tot8/100)) )/($tot5)),2);			
						
			if($tot5!=0)$totndr = round(($totmeninggal_48/$tot5)*1000,2);
			if($tot5!=0)$totgdr = round(($totmeninggal/$tot5) * 1000,2);
			
	    $tot11=($tot7==0) ? 0 : round($tot5/$tot7,2);
		#echo $tot5."/".$tot7;
		//echo $m2;
	    $tpl->assign(array(
			'XBLN1'		=>	$dt->monthname[$m1],
			'XBLN2'		=>	$dt->monthname[$this->get_var('m2',date("m"))],
			'XTHN'		=>	$y,
			            'VT1'	=>  	$tot1,
			            'VT2'	=>  	$tot2,
			            'VT3'	=>	$tot3,
			            'VT4'	=>	$tot4,
			            'VT5'	=>	$tot5,
			            'VT6'	=>	$tot6,
			            'VT7'	=>	$tot7,
			            #'VT8'	=>	$tot8,
						'VT8'	=>	$totBor,
			            'VT9'	=>	$tot9,
			            'VT10'	=>	$tot10,
			            'VT11'	=>	$tot11, 
									'TVNDR'		=> $totndr,
									'TVGDR'		=> $totgdr,
									
						'VTKH'		=> $vtkh,
						'VTMK24'		=> $vtmk48,
						'VTML24'		=> $vtml48,
						'VTHR'			=> $vthr,
						
			            'SELEC'	=>	$selectd, 
	          'SID'       => MYSID
						));

	$tpl->assign(array(
		'PERIODA'=>$base->getlang('PERIODE'),
		'NO'=>$base->getlang('NO'),
		'RAWAT INAP'=>$base->getlang('RAWAT INAP'),
		'JML TT'=>$base->getlang('JML TT'),
		'JML TEMPAT TIDUR'=>$base->getlang('JML TEMPAT TIDUR'),
		'Tersedia'=>$base->getlang('Kapasitas'),
		'JML PASIEN SEBELUM'=>$base->getlang('JML PASIEN SEBELUM'),
		'JML PASIEN MASUK'=>$base->getlang('JML PASIEN MASUK'),
		'JUMLAH PASIEN'=>$base->getlang('JML PASIEN'),
		'JUMLAH PASIEN KELUAR'=>$base->getlang('JML PASIEN KELUAR'),
		'JUMLAH PASIEN SISA'=>$base->getlang('JML PASIEN SISA'),
		'LAMA RAWAT'=>$base->getlang('LAMA RAWAT'),
		'LAPORAN REKAPITULASI HARIAN PERBANDINGAN DATA KINERJA PROFESIONAL'	=> $base->getlang('LAPORAN REKAPITULASI HARIAN PERBANDINGAN DATA KINERJA PROFESIONAL'),
		'RUANGAN'	=> $base->getlang('RUANGAN'),
		'Hari'		=> $base->getlang('Hari'),
		'Kali'		=> $base->getlang('Kali'),
		'Tutup'		=> $base->getlang('tutup'),
		'Keterangan'=> $base->getlang('Keterangan'),
		'Terakhir'	=> $base->getlang('Terakhir'),
		'JAM'		=> $base->getlang('JAM '),
		'DI PND'	=> $base->getlang('DI PND'),
		'MSK'		=> $base->getlang('MSK'),
		'PND'		=> $base->getlang('PND'),
		'JUMLAH'	=> $base->getlang('JUMLAH'),
		'HARI'		=> $base->getlang('HARI'),
		'KALI'		=> $base->getlang('kali'),
		'Pasien Sisa'=> $base->getlang('Pasien Sisa'),
		'HIDUP'		=> $base->getlang('HIDUP'),
		'MATI'		=> $base->getlang('MATI'),
		'Jml'		=> $base->getlang('JML'),
		'HARI RAWAT'=> $base->getlang('HARI RAWAT'),
		));

	$tpl->assign(array(
		  'VTAHUN'                     => $ynow,
    		'TAHUN'			=> $base->getLang('Tahun'),
    		'CARI'	=> $base->getLang('Cari'),
          'VRS'                        => $base->dbGetOne("select data from configs where confname='company_name'"),

          ));
		$this->tpl = $tpl;	   
	}
        
    function sub_popup4rl($base){
      $tipe = $this->get_var('tipe', 1);
      if($tipe==1){
        $title      = '4A';
        $url        = 'penyakit_ranap';
      }else{
        $title      = '4B';
        $url        = 'penyakit_rajal';
      }
      
    $tpl = $base->_get_tpl('rl4aranap_popup.html');
    $tgl	= $this->get_var('tgl1',date('d-m-Y'));		
	$tgl2	= $this->get_var('tgl2',date('d-m-Y'));	

    	$tpl->assign(array(
             'tgl1' => $tgl,
             'tgl2' => $tgl2,
             'TIPE' => $tipe,
             'vrl'  => $url,
             'TITLE' => $title,
    		  'Tampil'                     => $base->getlang('Tampil'),
    		  'VTAHUN'                     => date('Y'),
              'VRS'                        => $base->dbGetOne("select data from configs where confname='company_name'"),
    
              ));

		$this->tpl = $tpl;	   
    }    

	function sub_penyakit_rajal_old($base){
  	
//  	$base->db->debug = true;
    $tipe = $this->get_var('tipe', 1);
    $kecelakaan = $this->get_var('kecelakaan', 'f');

    if($this->get_var('to_excel')) {
      $tpl = $base->_get_tpl('rl2_detail_diagnosa_excel.html');
      if($tipe==2) $type_name = "rl2a";
      elseif($tipe==1) $type_name = "rl2b";
      elseif($tipe==3) $type_name = "rl2b1";
      else $type_name = "rl2a1";
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename='.$type_name.'_'.date('Y-m-d').'.xls');
    } else $tpl = $base->_get_tpl('rl4aranap.html');
    $tpl->defineDynamicBlock('row');        
    

    $tgl	= $this->get_var('tgl1',date('d-m-Y'));		
	$tgl2	= $this->get_var('tgl2',date('d-m-Y'));	

		
	$ynow = $this->get_var('ryear',date('Y'));
	//$base->db->debug = 2;
	$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
						FROM gl_period ORDER BY thn";
	$rs = $base->dbQuery($sql);
	$ryear = '<select name="ryear">';
	while (!$rs->EOF)
	{
	  $sel = '';
	  $i = $rs->fields['thn'];
	  if ($i == $ynow) $sel = 'selected';
	  $ryear .= "<option value='$i' $sel>$i</option>";
	  $rs->moveNext();
	}
	$ryear .= "</select>";
	
	$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
	$rs = $base->dbQuery($sql);
	
	$tpl->assign(array(
	));
    
    if($kecelakaan=='t'){
        
        $tpl->assign(array(
        'PENYEBAB' => 'Penyebab Kecelakaan',
        'ACTION'    => 'index.php?mod=report_rl_list&cmd=penyakit_rajal&rep=daily&tipe=2&kecelakaan=t',
       ));
    }else if($kecelakaan=='f'){
        $tpl->assign(array(
        'PENYEBAB' => '',
        'ACTION'    => 'index.php?mod=report_rl_list&cmd=penyakit_rajal&rep=daily&tipe=2&kecelakaan=f',
        ));
    }
    
    $tpl->assign(array(
    'tgl1' => $tgl,
    'tgl2' => $tgl2,
    'JUDUL' => 'DATA KEADAAN MORBIDITAS PASIEN RAWAT JALAN RUMAH SAKIT',        
    'VRS'       => $base->dbGetOne("select data from configs where confname='company_name'"),
	'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
	'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
	'VCB_YEAR'		=> $ryear,
	'VTAHUN'		=> $ynow,
	'CARI'		=> 'Cari',
	'TAHUN'		=> 'Tahun',
));
    
    if($tipe==2) $sqltipe = " WHERE a.uncheck_rl2a <> 't'";
    elseif($tipe==1) $sqltipe = " WHERE a.uncheck_rl2b <> 't'";
    elseif($tipe==3) $sqltipe = " WHERE a.check_rl2b1 = 't'";
    else $sqltipe = " WHERE a.check_rl2a1 = 't'";
    
    $sql = "SELECT a.icddid, a.no_dtd, a.no_terperinci, a.diagnosa_name           
        FROM icd_diagnosa a 
        $sqltipe 
        AND a.penyebab_kecelakaan = '".$kecelakaan."'
       ORDER BY  a.page,a.no_urut ";    
	   //-- ORDER BY lower(a.no_dtd), lower(a.diagnosa_name)";
    $p = new TeraNavbar($base);   
    if($this->get_var('to_excel'))
    {
      $rs = $base->dbquery($sql);
    }
    else
    {
      $rs = $rss = $p->Execute($sql,'47','47');
    }
	
    $l = "";
    $links = $p->getlinks("all", "on");
	$tot_page = 0;
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
	  $tot_page++;
    }
    $tpl->assign('PREVNEXT',$l);
    
    if($rs->EOF) $tpl->assign('row', '');
    else {    
	  // -------------------------- START: ngitung jumlah totalnya ----------------------------------
	  $rs2 = $base->dbQuery($sql);
	  while(!$rs2->EOF && (intval($this->get_var('row'))>=($tot_page-3)))
	  { 
	  	$sqd = "
          SELECT DISTINCT w.pid
               , DATE_PART('year', AGE(z.discharge_date, w.date_birth)) as umur 
               , DATE_PART('month', AGE(z.discharge_date, w.date_birth)) as umur_bln 
               , DATE_PART('days', AGE(z.discharge_date, w.date_birth)) as umur_hari 
               , w.sex , x.kasus
                --, x.umur, x.umur_bln, x.umur_hari
          FROM patient_icd x
             JOIN icd10 y ON y.icdid=x.icdid
             JOIN regpatient z ON z.regpid=x.regpid AND z.is_discharged=true 
             JOIN person w ON w.pid=z.pid
          --WHERE DATE(z.reg_date) BETWEEN DATE('$tgl') AND DATE('$tgl2')
			-- WHERE DATE(z.discharge_date) BETWEEN DATE('$tgl') AND DATE('$tgl2')
                WHERE TO_CHAR(z.discharge_date,'YYYY') = '".$ynow."'
							AND z.is_inpatient='f'
		AND x.is_utama='t'
              AND y.icddid = ".$rs2->fields['icddid']."
			  ";        
        #$rd2 = $base->dbQuery($sqd . " GROUP BY w.pid,w.sex, x.kasus, z.discharge_date, w.date_birth"); 
        $rd2 = $base->dbQuery($sqd); 
        $data = array();        
        if($rd2->EOF) {
          $data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0;
          $data['kbl'] = $data['kbp'] = 0;
        } else {
          $data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0; 
          $data['kbl'] = $data['kbp'] = 0;
          while(!$rd2->EOF)
          {
            if($rd2->fields['kasus']==1) 
            {
              if ($rd2->fields['umur'] < 1 && $rd2->fields['umur_bln'] < 1 && $rd2->fields['umur_hari'] < 29) {
                $data['hr0_28'] += 1;
              } elseif($rd2->fields['umur'] < 1) {
                $data['hr_28_1'] += 1;
              } elseif($rd2->fields['umur'] < 5) {
                $data['bln1_4'] += 1;
              } elseif($rd2->fields['umur'] < 15) {
                $data['bln5_14'] += 1;
              } elseif($rd2->fields['umur'] < 25) {
                $data['bln15_24'] += 1;
              } elseif($rd2->fields['umur'] < 45) {
                $data['bln25_44'] += 1;
              } elseif($rd2->fields['umur'] <= 65) {
                $data['bln45_65'] += 1;
              } else {
                $data['bln65'] += 1;
              }
            
              if($rd2->fields['sex']=='m') $data['kbl']++;
              else $data['kbp']++;
            }
          
            $rd2->moveNext();
          }
        }
                
        $vhr0_28  = $vhr0_28 + $data['hr0_28'];
        $vhr_28_1 = $vhr_28_1 + $data['hr_28_1'];
        $vbln1_4  = $vbln1_4 + $data['bln1_4'];
        $vbln5_14 = $vbln5_14 + $data['bln5_14'];
        $vbln15_24  = $vbln15_24 + $data['bln15_24'];
        $vbln25_44  = $vbln25_44 + $data['bln25_44'];
        $vbln45_65  = $vbln45_65 + $data['bln45_65'];
        $vbln65   = $vbln65 + $data['bln65'];
        
        $vkbl += $data['kbl'];
        $vkbp += $data['kbp'];
				
				if($tipe == 1 || $tipe == 3) {
          $sql_tp = "SELECT COUNT(x.pid) FROM (";
          $sql_tp .= $sqd;
          $sql_tp .= ") x";
          $rs_tp = $base->dbGetOne($sql_tp);            
          $vtp += @intval($rs_tp);
        } elseif($tipe == 2 || $tipe == 4) {
          $sql_tp = "select count(b.regpid)
            from patient_icd a, regpatient b
            where a.regpid=b.regpid and b.reg_status='dead' and a.icdid={$rs2->fields['icddid']}";
          $rs_tp = $base->dbGetOne($sql_tp);                  
          $vtp += @intval($rs_tp);
        }
				$rs2->moveNext();
	  }
	  // -------------------------- END: ngitung jumlah totalnya ------------------------------------
      $row = $this->get_var('row');
      $i = ($row * 47) + 1;   
      #$vhr0_28 = $vhr_28_1 = $vbln1_4 = $vbln5_14 = $vbln15_24 = $vbln25_44 = $vbln45_65 = $vbln65 = 0;
      #$vkbl = $vkbp = 0;
      #$vtp = 0;
      while(!$rs->EOF)
      {	
        $sqd = "
          SELECT DISTINCT w.pid
               , DATE_PART('year', AGE(z.discharge_date, w.date_birth)) as umur 
               , DATE_PART('month', AGE(z.discharge_date, w.date_birth)) as umur_bln 
               , DATE_PART('days', AGE(z.discharge_date, w.date_birth)) as umur_hari 
               , w.sex , x.kasus
                --, x.umur, x.umur_bln, x.umur_hari
          FROM patient_icd x
             JOIN icd10 y ON y.icdid=x.icdid
             JOIN regpatient z ON z.regpid=x.regpid AND z.is_discharged=true 
             JOIN person w ON w.pid=z.pid
          --WHERE DATE(z.reg_date) BETWEEN DATE('$tgl') AND DATE('$tgl2')
		  -- WHERE DATE(z.discharge_date) BETWEEN DATE('$tgl') AND DATE('$tgl2')
            WHERE TO_CHAR(z.discharge_date,'YYYY') = '".$ynow."'
							AND z.is_inpatient='f'
		AND x.is_utama='t'
              AND y.icddid = ".$rs->fields['icddid']."
			  ";        
        #$rd = $base->dbQuery($sqd . " GROUP BY w.pid,w.sex, x.kasus, z.discharge_date, w.date_birth"); 
        $rd = $base->dbQuery($sqd); 
        $data = array();        
        if($rd->EOF) {
          $data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0;
          $data['kbl'] = $data['kbp'] = 0;
        } else {
          $data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0; 
          $data['kbl'] = $data['kbp'] = 0;
          while(!$rd->EOF)
          {
            if($rd->fields['kasus']==1) 
            {
              if ($rd->fields['umur'] < 1 && $rd->fields['umur_bln'] < 1 && $rd->fields['umur_hari'] < 29) {
                $data['hr0_28'] += 1;
              } elseif($rd->fields['umur'] < 1) {
                $data['hr_28_1'] += 1;
              } elseif($rd->fields['umur'] < 5) {
                $data['bln1_4'] += 1;
              } elseif($rd->fields['umur'] < 15) {
                $data['bln5_14'] += 1;
              } elseif($rd->fields['umur'] < 25) {
                $data['bln15_24'] += 1;
              } elseif($rd->fields['umur'] < 45) {
                $data['bln25_44'] += 1;
              } elseif($rd->fields['umur'] <= 65) {
                $data['bln45_65'] += 1;
              } else {
                $data['bln65'] += 1;
              }
            
              if($rd->fields['sex']=='m') $data['kbl']++;
              else $data['kbp']++;
            }
          
            $rd->moveNext();
          }
        }
                
/*        $vhr0_28  = $vhr0_28 + $data['hr0_28'];
        $vhr_28_1 = $vhr_28_1 + $data['hr_28_1'];
        $vbln1_4  = $vbln1_4 + $data['bln1_4'];
        $vbln5_14 = $vbln5_14 + $data['bln5_14'];
        $vbln15_24  = $vbln15_24 + $data['bln15_24'];
        $vbln25_44  = $vbln25_44 + $data['bln25_44'];
        $vbln45_65  = $vbln45_65 + $data['bln45_65'];
        $vbln65   = $vbln65 + $data['bln65'];
        
        $vkbl += $data['kbl'];
        $vkbp += $data['kbp'];  
*/        
        if($tipe == 1 || $tipe == 3) {
          $sql_tp = "SELECT COUNT(x.pid) FROM (";
          $sql_tp .= $sqd;
          $sql_tp .= ") x";
          $rs_tp = $base->dbGetOne($sql_tp);            
          #$vtp += @intval($rs_tp);
        } elseif($tipe == 2 || $tipe == 4) {
          $sql_tp = "select count(b.regpid)
            from patient_icd a, regpatient b
            where a.regpid=b.regpid and b.reg_status='dead' and a.icdid={$rs->fields['icddid']}";
          $rs_tp = $base->dbGetOne($sql_tp);                  
          #$vtp += @intval($rs_tp);
        }
		$link_detail='?kabupaten='.$kabupaten.'&mod=report_noheader&tipe='.$tipe.'&start='.$ynow.'&end=2012&cmd=rl_detail&in=f&icdid='.$rs->fields['icddid'];
        if($data['hr0_28']<=0) $umur_1=0;
        else  $umur_1='<a href="'.$link_detail.'&umur=1" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['hr0_28'].'</font></a>';
        
        if($data['hr_28_1']<=0) $umur_2='0';
        else  $umur_2='<a href="'.$link_detail.'&umur=2" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['hr_28_1'].'</font></a>';
        
        if($data['bln1_4']<=0) $umur_3='0';
        else  $umur_3='<a href="'.$link_detail.'&umur=3" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['bln1_4'].'</font></a>';
        
        if($data['bln5_14']<=0) $umur_4='0';
        else  $umur_4='<a href="'.$link_detail.'&umur=4" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['bln5_14'].'</font></a>';
        
        if($data['bln15_24']<=0) $umur_5='0';
        else  $umur_5='<a href="'.$link_detail.'&umur=5" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['bln15_24'].'</font></a>';
        
        if($data['bln25_44']<=0) $umur_6='0';
        else  $umur_6='<a href="'.$link_detail.'&umur=6" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['bln25_44'].'</font></a>';
        
        if($data['bln45_65']<=0) $umur_7='0';
        else  $umur_7='<a href="'.$link_detail.'&umur=7" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['bln45_65'].'</font></a>';
        
        if($data['bln65']<=0) $umur_8='0';
        else  $umur_8='<a href="'.$link_detail.'&umur=8" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['bln65'].'</font></a>';
        
        $tpl->assignDynamic('row', array(
            'no'    =>  $i,
            'dtd'   =>  $rs->fields['no_dtd'],
            'ndt'   =>  $rs->fields['no_terperinci'],
            'diag'    =>  $rs->fields['diagnosa_name'], 
            
            // kieu lah mangga weh
            'hr0_28'  =>  $umur_1,//$data['hr0_28'],
            'hr_28_1' =>  $umur_2,//$data['hr_28_1'],
            'bln1_4'  =>  $umur_3,//$data['bln1_4'],
            'bln5_14' =>  $umur_4,//$data['bln5_14'],
            'bln15_24'  =>  $umur_5,//$data['bln15_24'],
            'bln25_44'  =>  $umur_6,//$data['bln25_44'],
            'bln45_65'  =>  $umur_7,//$data['bln45_65'],
            'bln65'   =>  $umur_8,//$data['bln65'],
            
            'kbl'   =>  $data['kbl'],
            'kbp'   =>  $data['kbp'],
            'jkb'   =>  ($data['kbl'] + $data['kbp']),
            
            'tp'    =>  @intval($rs_tp),
        ));               
        unset($data);       
        $i++;
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }       
    
    if ($tipe==1 || $tipe==3) {
      $tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
      $tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH KUNJUNGAN'));
    } else { 
      $tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
      $tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH PASIEN KELUAR KARENA MATI'));
    }
    if($tipe==2) $type_name = "RL2a";
      elseif($tipe==1) $type_name = "RL2b";
      elseif($tipe==3) $type_name = "RL2b1";
      else $type_name = "RL2a1";
      
    $tpl->assign(array(
	  'DISP_TOTAL' => (intval($this->get_var('row'))>=($tot_page-3))?'':'none',
      'hr0_28'  =>  $vhr0_28,
      'hr_28_1' =>  $vhr_28_1,
      'bln1_4'  =>  $vbln1_4,
      'bln5_14' =>  $vbln5_14,
      'bln15_24'  =>  $vbln15_24,
      'bln25_44'  =>  $vbln25_44,
      'bln45_65'  =>  $vbln45_65,
      'bln65'   =>  $vbln65,
      
      'kbl'   =>  $vkbl,
      'kbp'   =>  $vkbp,
      'jkb'   =>  ($vkbl + $vkbp),
      
      'tp'    =>  $vtp,
      
     // 'vd1'   =>  $day,
      //'vm1'   =>  $bln,
      //'vy1'   =>  $thn,
      //'vd2'   =>  $day2,
      //'vm2'   =>  $bln2,
      //'vy2'   =>  $thn2,
    
      'TIPE'            =>  $tipe,
      'MORBIDITAS'        =>  $base->getlang("Tingkat Morbiditas Pasien ($type_name)"),
      'Periode'         =>  $base->getlang('Periode'),
      'Tampil'          =>  $base->getlang('Tampil'),
      'No. Urut'          =>  $base->getlang('No.'),
      'No. DTD'         =>  $base->getlang('No. DTD'),
      'No. Daftar Terperinci'         =>  $base->getlang('No. Daftar Terperinci'),
      'GOLONGAN SEBAB-SEBAB SAKIT'      =>  $base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
      'KASUS BARU MENURUT GOLONGAN U M U R' =>  $base->getlang('KASUS BARU MENURUT GOLONGAN UMUR'),
      'KASUS BARU'        => $base->getlang('KASUS BARU'),
      'MENURUT SEX'       => $base->getlang('MENURUT SEX'),
      'JUMLAH'          => $base->getlang('JUMLAH'),
      'KASUS BARU'        => $base->getlang('KASUS BARU'),
      //'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
      'L'             => 'M',
      'P'             => 'F',
      'hr'            => $base->getLang('hari'),
      'Tutup'           => $base->getLang('Tutup'),   

      'vrl'           =>  'rl2b',
      'SID'           =>  MYSID,
      'TITLE'         => '4B',
	  'colom'		=> $row,	
      ));
    
	$this->info_rs($base, $tpl);
    $this->tpl = $tpl;
  
    }
	
	function sub_penyakit_rajal($base)
	{
		$tipe = $this->get_var('tipe', 1);
		$kecelakaan = $this->get_var('kecelakaan', 'f');
		
		if($this->get_var('to_excel')) 
		{
			$tpl = $base->_get_tpl('rl4rajal_xls.html');
			if($tipe==2) $type_name = "rl2a";
			elseif($tipe==1) $type_name = "rl2b";
			elseif($tipe==3) $type_name = "rl2b1";
			else $type_name = "rl2a1";
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename='.$type_name.'_'.date('Y-m-d').'.xls');
		} else 
			$tpl = $base->_get_tpl('rl4rajal.html');
		$tpl->defineDynamicBlock('row');		
		$ynow = $this->get_var('ryear',date('Y'));
		
		if($tipe==2) $sqltipe = " WHERE a.uncheck_rl2a <> 't'";
		elseif($tipe==1) $sqltipe = " WHERE a.uncheck_rl2b <> 't'";
		elseif($tipe==3) $sqltipe = " WHERE a.check_rl2b1 = 't'";
		else $sqltipe = " WHERE a.check_rl2a1 = 't'";
		
		$sql = "SELECT a.icddid, a.no_dtd, a.no_terperinci, a.diagnosa_name           
				FROM icd_diagnosa a 
				{$sqltipe} 
				AND a.penyebab_kecelakaan = '".$kecelakaan."'
				ORDER BY  a.page,a.no_urut ";
		if($this->get_var('to_excel'))
			$rs = $base->dbquery($sql);
		else 
		{
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
		
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,50,50);
			$l= "";
			$links = $p->getlinks("all","on");
		
			if($count_row > 50)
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
		
		if($rs->EOF) {
			$tpl->assign('row','');
			$tpl->assign('PREVNEXT','');
		} else {
			$no = ($this->get_var('row') * 50)+1;
			$vhr_m_0_6 = $vhr_m_7_28 = $vhr_m_28_1 = $vbln_m_1_4 = $vbln_m_5_14 = $vbln_m_15_24 = $vbln_m_25_44 = $vbln_m_45_65 = $vbln_m_65 = 0;
			$vhr_f_0_6 = $vhr_f_7_28 = $vhr_f_28_1 = $vbln_f_1_4 = $vbln_f_5_14 = $vbln_f_15_24 = $vbln_f_25_44 = $vbln_f_45_65 = $vbln_f_65 = 0;
			$vkbl = $vkbp = 0;
			$vtp = 0;
			
			while(!$rs->EOF) 
			{
				$sqd = "SELECT DISTINCT w.pid
							, DATE_PART('year', AGE(z.discharge_date, w.date_birth)) as umur 
							, DATE_PART('month', AGE(z.discharge_date, w.date_birth)) as umur_bln 
							, DATE_PART('days', AGE(z.discharge_date, w.date_birth)) as umur_hari 
							, w.sex , x.kasus
						FROM patient_icd x
							INNER JOIN icd10 y ON y.icdid=x.icdid
							INNER JOIN regpatient z ON z.regpid=x.regpid AND z.is_discharged=true 
							INNER JOIN person w ON w.pid=z.pid
						WHERE TO_CHAR(z.discharge_date,'YYYY') = '".$ynow."' AND z.is_inpatient='f' AND x.kasus=1
								AND x.is_utama='t' AND y.icddid = ".$rs->fields['icddid'];
				$rd = $base->dbQuery($sqd);       
				$data = array();        
				if($rd->EOF) {
					$data['hr_m_0_6'] = $data['hr_m_7_28'] = $data['hr_m_28_1'] = $data['bln_m_1_4'] = $data['bln_m_5_14'] = $data['bln_m_15_24'] = $data['bln_m_25_44'] = $data['bln_m_45_65'] = $data['bln_m_65'] = 0;
					$data['hr_f_0_6'] = $data['hr_f_7_28'] = $data['hr_f_28_1'] = $data['bln_f_1_4'] = $data['bln_f_5_14'] = $data['bln_f_15_24'] = $data['bln_f_25_44'] = $data['bln_f_45_65'] = $data['bln_f_65'] = 0;
					$data['kbl'] = $data['kbp'] = 0;
				} else {
					$data['hr_m_0_6'] = $data['hr_m_7_28'] = $data['hr_m_28_1'] = $data['bln_m_1_4'] = $data['bln_m_5_14'] = $data['bln_m_15_24'] = $data['bln_m_25_44'] = $data['bln_m_45_65'] = $data['bln_m_65'] = 0;
					$data['hr_f_0_6'] = $data['hr_f_7_28'] = $data['hr_f_28_1'] = $data['bln_f_1_4'] = $data['bln_f_5_14'] = $data['bln_f_15_24'] = $data['bln_f_25_44'] = $data['bln_f_45_65'] = $data['bln_f_65'] = 0;
					$data['kbl'] = $data['kbp'] = 0;
					
					while(!$rd->EOF)
					{
						if($rd->fields['sex']=='m') // male
						{
							if ($rd->fields['umur'] < 1 && $rd->fields['umur_bln'] < 1 && $rd->fields['umur_hari'] < 7) {
								$data['hr_m_0_6'] += 1;
							} elseif ($rd->fields['umur'] < 1 && $rd->fields['umur_bln'] < 1 && $rd->fields['umur_hari'] > 6 && $rd->fields['umur_hari'] < 29) {
								$data['hr_m_7_28'] += 1;
							} elseif($rd->fields['umur'] < 1) {
								$data['hr_m_28_1'] += 1;
							} elseif($rd->fields['umur'] < 5) {
								$data['bln_m_1_4'] += 1;
							} elseif($rd->fields['umur'] < 15) {
								$data['bln_m_5_14'] += 1;
							} elseif($rd->fields['umur'] < 25) {
								$data['bln_m_15_24'] += 1;
							} elseif($rd->fields['umur'] < 45) {
								$data['bln_m_25_44'] += 1;
							} elseif($rd->fields['umur'] <= 65) {
								$data['bln_m_45_65'] += 1;
							} else {
								$data['bln_m_65'] += 1;
							}
							
							$data['kbl']++;
						}
						else // female
						{
							if ($rd->fields['umur'] < 1 && $rd->fields['umur_bln'] < 1 && $rd->fields['umur_hari'] < 7) {
								$data['hr_f_0_6'] += 1;
							} elseif ($rd->fields['umur'] < 1 && $rd->fields['umur_bln'] < 1 && $rd->fields['umur_hari'] > 6 && $rd->fields['umur_hari'] < 29) {
								$data['hr_f_7_28'] += 1;
							} elseif($rd->fields['umur'] < 1) {
								$data['hr_f_28_1'] += 1;
							} elseif($rd->fields['umur'] < 5) {
								$data['bln_f_1_4'] += 1;
							} elseif($rd->fields['umur'] < 15) {
								$data['bln_f_5_14'] += 1;
							} elseif($rd->fields['umur'] < 25) {
								$data['bln_f_15_24'] += 1;
							} elseif($rd->fields['umur'] < 45) {
								$data['bln_f_25_44'] += 1;
							} elseif($rd->fields['umur'] <= 65) {
								$data['bln_f_45_65'] += 1;
							} else {
								$data['bln_f_65'] += 1;
							}
							
							$data['kbp']++;
						}
			
						$rd->moveNext();
					}
				}
				
				$vhr_m_0_6  = $vhr_m_0_6 + $data['hr_m_0_6'];
				$vhr_m_7_28  = $vhr_m_7_28 + $data['hr_m_7_28'];
				$vhr_m_28_1 = $vhr_m_28_1 + $data['hr_m_28_1'];
				$vbln_m_1_4  = $vbln_m_1_4 + $data['bln_m_1_4'];
				$vbln_m_5_14 = $vbln_m_5_14 + $data['bln_m_5_14'];
				$vbln_m_15_24  = $vbln_m_15_24 + $data['bln_m_15_24'];
				$vbln_m_25_44  = $vbln_m_25_44 + $data['bln_m_25_44'];
				$vbln_m_45_65  = $vbln_m_45_65 + $data['bln_m_45_65'];
				$vbln_m_65   = $vbln_m_65 + $data['bln_m_65'];
				
				$vhr_f_0_6  = $vhr_f_0_6 + $data['hr_f_0_6'];
				$vhr_f_7_28  = $vhr_f_7_28 + $data['hr_f_7_28'];
				$vhr_f_28_1 = $vhr_f_28_1 + $data['hr_f_28_1'];
				$vbln_f_1_4  = $vbln_f_1_4 + $data['bln_f_1_4'];
				$vbln_f_5_14 = $vbln_f_5_14 + $data['bln_f_5_14'];
				$vbln_f_15_24  = $vbln_f_15_24 + $data['bln_f_15_24'];
				$vbln_f_25_44  = $vbln_f_25_44 + $data['bln_f_25_44'];
				$vbln_f_45_65  = $vbln_f_45_65 + $data['bln_f_45_65'];
				$vbln_f_65   = $vbln_f_65 + $data['bln_f_65'];
				
				$vkbl += $data['kbl'];
				$vkbp += $data['kbp'];
				
				if($tipe == 1 || $tipe == 3) {
					$sql_tp = "SELECT COUNT(x.pid) FROM (";
					$sql_tp .= $sqd;
					$sql_tp .= ") x";
					$rs_tp = $base->dbGetOne($sql_tp);        
				} elseif($tipe == 2 || $tipe == 4) {
					$sql_tp = "select count(b.regpid)
								from patient_icd a, regpatient b
								where a.regpid=b.regpid and b.reg_status='dead' and a.icdid={$rs->fields['icddid']}";      
					$rs_tp = $base->dbGetOne($sql_tp);        
				}
				$vtp += @intval($rs_tp);
				
				/*				$link_detail='?kabupaten='.$kabupaten.'&mod=report_noheader&tipe='.$tipe.'&start='.$ynow.'&end=2012&cmd=rl_detail&in=f&icdid='.$rs->fields['icddid'];
				if($data['hr0_28']<=0) $umur_1=0;
				else  $umur_1='<a href="'.$link_detail.'&umur=1" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['hr0_28'].'</font></a>';
				
				if($data['hr_28_1']<=0) $umur_2='0';
				else  $umur_2='<a href="'.$link_detail.'&umur=2" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['hr_28_1'].'</font></a>';
				*/
				
				$tpl->assignDynamic('row', array(
					'no' => $no++,
					'dtd' => $rs->fields['no_dtd'],
					'ndt' =>  $rs->fields['no_terperinci'],
					'diag' =>  $rs->fields['diagnosa_name'],
					
					'hr_m_0_6'  =>  $data['hr_m_0_6'],
					'hr_m_7_28'  =>  $data['hr_m_7_28'],
					'hr_m_28_1' =>  $data['hr_m_28_1'],
					'bln_m_1_4'  =>  $data['bln_m_1_4'],
					'bln_m_5_14' =>  $data['bln_m_5_14'],
					'bln_m_15_24'  =>  $data['bln_m_15_24'],
					'bln_m_25_44'  =>  $data['bln_m_25_44'],
					'bln_m_45_65'  =>  $data['bln_m_45_65'],
					'bln_m_65'   =>  $data['bln_m_65'],					
					'hr_f_0_6'  =>  $data['hr_f_0_6'],
					'hr_f_7_28'  =>  $data['hr_f_7_28'],
					'hr_f_28_1' =>  $data['hr_f_28_1'],
					'bln_f_1_4'  =>  $data['bln_f_1_4'],
					'bln_f_5_14' =>  $data['bln_f_5_14'],
					'bln_f_15_24'  =>  $data['bln_f_15_24'],
					'bln_f_25_44'  =>  $data['bln_f_25_44'],
					'bln_f_45_65'  =>  $data['bln_f_45_65'],
					'bln_f_65'   =>  $data['bln_f_65'],
					'kbl'   =>  $data['kbl'],
					'kbp'   =>  $data['kbp'],
					'jkb'   =>  ($data['kbl'] + $data['kbp']),					
					'tp'    =>  @intval($rs_tp),
				));
				
				unset($data);
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
				FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear" id="ryear">';
		while (!$rs->EOF)
		{
			$sel = '';
			$i = $rs->fields['thn'];
			if ($i == $ynow) $sel = 'selected';
			$ryear .= "<option value='$i' $sel>$i</option>";
			$rs->moveNext();
		}
		$ryear .= "</select>";
		
		if($kecelakaan=='t'){
			$penyebab = 'Penyebab Kecelakaan';
			$action = 'index.php?mod=report_rl_list&cmd=penyakit_rajal&rep=daily&tipe=1&kecelakaan=t';
		}else if($kecelakaan=='f'){
			$penyebab = '';
			$action = 'index.php?mod=report_rl_list&cmd=penyakit_rajal&rep=daily&tipe=1&kecelakaan=f';
		}
		
		if ($tipe==1 || $tipe==3) 
		{
			$jnspasien = $base->getLang('RAWAT JALAN');
			$type_pasien = $base->getLang('JUMLAH KUNJUNGAN');
		} else { 
			$jnspasien = $base->getLang('RAWAT INAP');
			$type_pasien = $base->getLang('JUMLAH KUNJUNGAN');
		}
		
		if($tipe==2) $type_name = "RL2a";
		elseif($tipe==1) $type_name = "RL2b";
		elseif($tipe==3) $type_name = "RL2b1";
		else $type_name = "RL2a1";
		
		$tpl->assign(array(
			'hr_m_0_6'  =>  $vhr_m_0_6,
			'hr_m_7_28'  =>  $vhr_m_7_28,
			'hr_m_28_1' =>  $vhr_m_28_1,
			'bln_m_1_4'  =>  $vbln_m_1_4,
			'bln_m_5_14' =>  $vbln_m_5_14,
			'bln_m_15_24'  =>  $vbln_m_15_24,
			'bln_m_25_44'  =>  $vbln_m_25_44,
			'bln_m_45_65'  =>  $vbln_m_45_65,
			'bln_m_65'   =>  $vbln_m_65,
			
			'hr_f_0_6'  =>  $vhr_f_0_6,
			'hr_f_7_28'  =>  $vhr_f_7_28,
			'hr_f_28_1' =>  $vhr_f_28_1,
			'bln_f_1_4'  =>  $vbln_f_1_4,
			'bln_f_5_14' =>  $vbln_f_5_14,
			'bln_f_15_24'  =>  $vbln_f_15_24,
			'bln_f_25_44'  =>  $vbln_f_25_44,
			'bln_f_45_65'  =>  $vbln_f_45_65,
			'bln_f_65'   =>  $vbln_f_65,
			
			'kbl'   =>  $vkbl,
			'kbp'   =>  $vkbp,
			'jkb'   =>  ($vkbl + $vkbp),			
			'tp'    =>  $vtp,
			
			'PENYEBAB' => $penyebab,
			'ACTION' => $action,
			'JUDUL' => 'DATA KEADAAN MORBIDITAS PASIEN RAWAT JALAN RUMAH SAKIT',        
			'VCB_YEAR' => $ryear,
			'VTAHUN' => $ynow,
			'CARI' => 'Cari',
			'TAHUN'	=> 'Tahun',
			'JNSPASIEN' => $jnspasien,
			'TYPE_PASIEN' => $type_pasien,
			'TIPE' => $tipe,
			'MORBIDITAS' => $base->getlang("Tingkat Morbiditas Pasien ($type_name)"),
			'Periode' => $base->getlang('Periode'),
			'Tampil' => $base->getlang('Tampil'),
			'No. Urut' => $base->getlang('No.'),
			'No. DTD' => $base->getlang('No. DTD'),
			'No. Daftar Terperinci' => $base->getlang('No. Daftar Terperinci'),
			'GOLONGAN SEBAB-SEBAB SAKIT' => $base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
			'KASUS BARU MENURUT GOLONGAN U M U R' => $base->getlang('KASUS BARU MENURUT GOLONGAN UMUR'),
			'KASUS BARU' => $base->getlang('KASUS BARU'),
			'MENURUT SEX' => $base->getlang('MENURUT SEX'),
			'JUMLAH' => $base->getlang('JUMLAH'),
			'KASUS BARU' => $base->getlang('KASUS BARU'),
			'L' => 'M',
			'P' => 'F',
			'hr' => $base->getLang('hari'),
			'Tutup' => $base->getLang('Tutup'),   
			'vrl' => 'rl2b',
			'SID' => MYSID,
			'TITLE' => '4B',
			'VKEC'	=> $kecelakaan,
		));
		
		$this->info_rs($base, $tpl);
    	$this->tpl = $tpl;
	}
    
	function sub_penyakit_ranap($base)
	{
		$tipe = $this->get_var('tipe', 1);
		$kecelakaan = $this->get_var('kecelakaan', 'f');
		
		if($this->get_var('to_excel')) 
		{
			//$tpl = $base->_get_tpl('rl4aranap_popup.html');
			$tpl = $base->_get_tpl('rl4ranap_xls.html');
			if($tipe==2) $type_name = "rl2a";
			elseif($tipe==1) $type_name = "rl2b";
			elseif($tipe==3) $type_name = "rl2b1";
			else $type_name = "rl2a1";
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename='.$type_name.'_'.date('Y-m-d').'.xls');
		} 
		else 
			$tpl = $base->_get_tpl('rl4aranap.html');
		
		$tpl->defineDynamicBlock('row');		
		$ynow = $this->get_var('ryear',date('Y'));
		
		if($tipe==2) $sqltipe = " WHERE a.uncheck_rl2a <> 't'";
		elseif($tipe==1) $sqltipe = " WHERE a.uncheck_rl2b <> 't'";
		elseif($tipe==3) $sqltipe = " WHERE a.check_rl2b1 = 't'";
		else $sqltipe = " WHERE a.check_rl2a1 = 't'";
    
		$sql = "SELECT a.icddid, a.no_dtd, a.no_terperinci, a.diagnosa_name           
				FROM icd_diagnosa a 
				$sqltipe 
				AND a.penyebab_kecelakaan='".$kecelakaan."' 
				ORDER BY LOWER(a.no_dtd) ASC";
		if($this->get_var('to_excel'))
			$rs = $base->dbquery($sql);
		else 
		{
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
		
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,50,50);
			$l= "";
			$links = $p->getlinks("all","on");
		
			if($count_row > 50)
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
		
		if($rs->EOF) {
			$tpl->assign('row','');
			$tpl->assign('PREVNEXT','');
		} else {
			$no = ($this->get_var('row') * 50)+1;
			$vhr_m_0_6 = $vhr_m_7_28 = $vhr_m_28_1 = $vbln_m_1_4 = $vbln_m_5_14 = $vbln_m_15_24 = $vbln_m_25_44 = $vbln_m_45_65 = $vbln_m_65 = 0;
			$vhr_f_0_6 = $vhr_f_7_28 = $vhr_f_28_1 = $vbln_f_1_4 = $vbln_f_5_14 = $vbln_f_15_24 = $vbln_f_25_44 = $vbln_f_45_65 = $vbln_f_65 = 0;
			$vkbl = $vkbp = 0;
			$vtp = 0;
			
			while(!$rs->EOF) 
			{
				$sqd = "SELECT DISTINCT w.pid
							   , DATE_PART('year', AGE(z.discharge_date, w.date_birth)) as umur 
							   , DATE_PART('month', AGE(z.discharge_date, w.date_birth)) as umur_bln 
							   , DATE_PART('days', AGE(z.discharge_date, w.date_birth)) as umur_hari 
							   , w.sex , x.kasus
						FROM patient_icd x
							 INNER JOIN icd10 y ON y.icdid=x.icdid
							 INNER JOIN regpatient z ON z.regpid=x.regpid AND z.is_discharged=true 
							 INNER JOIN person w ON w.pid=z.pid
						WHERE TO_CHAR(z.discharge_date,'YYYY') = '".$ynow."' AND z.is_inpatient='t'
								AND x.is_utama='t' AND y.icddid = ".$rs->fields['icddid'];				
				$rd = $base->dbQuery($sqd);       
				$data = array();        
				if($rd->EOF) {
					$data['hr_m_0_6'] = $data['hr_m_7_28'] = $data['hr_m_28_1'] = $data['bln_m_1_4'] = $data['bln_m_5_14'] = $data['bln_m_15_24'] = $data['bln_m_25_44'] = $data['bln_m_45_65'] = $data['bln_m_65'] = 0;
					$data['hr_f_0_6'] = $data['hr_f_7_28'] = $data['hr_f_28_1'] = $data['bln_f_1_4'] = $data['bln_f_5_14'] = $data['bln_f_15_24'] = $data['bln_f_25_44'] = $data['bln_f_45_65'] = $data['bln_f_65'] = 0;
					$data['kbl'] = $data['kbp'] = 0;
				} else {
					$data['hr_m_0_6'] = $data['hr_m_7_28'] = $data['hr_m_28_1'] = $data['bln_m_1_4'] = $data['bln_m_5_14'] = $data['bln_m_15_24'] = $data['bln_m_25_44'] = $data['bln_m_45_65'] = $data['bln_m_65'] = 0;
					$data['hr_f_0_6'] = $data['hr_f_7_28'] = $data['hr_f_28_1'] = $data['bln_f_1_4'] = $data['bln_f_5_14'] = $data['bln_f_15_24'] = $data['bln_f_25_44'] = $data['bln_f_45_65'] = $data['bln_f_65'] = 0;
					$data['kbl'] = $data['kbp'] = 0;
					
					while(!$rd->EOF)
					{
						
						if($rd->fields['sex']=='m') // male
						{
							if ($rd->fields['umur'] < 1 && $rd->fields['umur_bln'] < 1 && $rd->fields['umur_hari'] < 7) {
								$data['hr_m_0_6'] += 1;
							} elseif ($rd->fields['umur'] < 1 && $rd->fields['umur_bln'] < 1 && $rd->fields['umur_hari'] > 6 && $rd->fields['umur_hari'] < 29) {
								$data['hr_m_7_28'] += 1;
							} elseif($rd->fields['umur'] < 1) {
								$data['hr_m_28_1'] += 1;
							} elseif($rd->fields['umur'] < 5) {
								$data['bln_m_1_4'] += 1;
							} elseif($rd->fields['umur'] < 15) {
								$data['bln_m_5_14'] += 1;
							} elseif($rd->fields['umur'] < 25) {
								$data['bln_m_15_24'] += 1;
							} elseif($rd->fields['umur'] < 45) {
								$data['bln_m_25_44'] += 1;
							} elseif($rd->fields['umur'] <= 65) {
								$data['bln_m_45_65'] += 1;
							} else {
								$data['bln_m_65'] += 1;
							}
							
							$data['kbl']++;
						}
						else // female
						{
							if ($rd->fields['umur'] < 1 && $rd->fields['umur_bln'] < 1 && $rd->fields['umur_hari'] < 7) {
								$data['hr_f_0_6'] += 1;
							} elseif ($rd->fields['umur'] < 1 && $rd->fields['umur_bln'] < 1 && $rd->fields['umur_hari'] > 6 && $rd->fields['umur_hari'] < 29) {
								$data['hr_f_7_28'] += 1;
							} elseif($rd->fields['umur'] < 1) {
								$data['hr_f_28_1'] += 1;
							} elseif($rd->fields['umur'] < 5) {
								$data['bln_f_1_4'] += 1;
							} elseif($rd->fields['umur'] < 15) {
								$data['bln_f_5_14'] += 1;
							} elseif($rd->fields['umur'] < 25) {
								$data['bln_f_15_24'] += 1;
							} elseif($rd->fields['umur'] < 45) {
								$data['bln_f_25_44'] += 1;
							} elseif($rd->fields['umur'] <= 65) {
								$data['bln_f_45_65'] += 1;
							} else {
								$data['bln_f_65'] += 1;
							}
							
							$data['kbp']++;
						}						
						
						$rd->moveNext();
					}
				}
				
				$vhr_m_0_6  = $vhr_m_0_6 + $data['hr_m_0_6'];
				$vhr_m_7_28  = $vhr_m_7_28 + $data['hr_m_7_28'];
				$vhr_m_28_1 = $vhr_m_28_1 + $data['hr_m_28_1'];
				$vbln_m_1_4  = $vbln_m_1_4 + $data['bln_m_1_4'];
				$vbln_m_5_14 = $vbln_m_5_14 + $data['bln_m_5_14'];
				$vbln_m_15_24  = $vbln_m_15_24 + $data['bln_m_15_24'];
				$vbln_m_25_44  = $vbln_m_25_44 + $data['bln_m_25_44'];
				$vbln_m_45_65  = $vbln_m_45_65 + $data['bln_m_45_65'];
				$vbln_m_65   = $vbln_m_65 + $data['bln_m_65'];
				
				$vhr_f_0_6  = $vhr_f_0_6 + $data['hr_f_0_6'];
				$vhr_f_7_28  = $vhr_f_7_28 + $data['hr_f_7_28'];
				$vhr_f_28_1 = $vhr_f_28_1 + $data['hr_f_28_1'];
				$vbln_f_1_4  = $vbln_f_1_4 + $data['bln_f_1_4'];
				$vbln_f_5_14 = $vbln_f_5_14 + $data['bln_f_5_14'];
				$vbln_f_15_24  = $vbln_f_15_24 + $data['bln_f_15_24'];
				$vbln_f_25_44  = $vbln_f_25_44 + $data['bln_f_25_44'];
				$vbln_f_45_65  = $vbln_f_45_65 + $data['bln_f_45_65'];
				$vbln_f_65   = $vbln_f_65 + $data['bln_f_65'];
				
				$vkbl += $data['kbl'];
				$vkbp += $data['kbp'];
				
				if($tipe == 1 || $tipe == 3) {
					$sql_tp = "SELECT COUNT(x.pid) FROM (";
					$sql_tp .= $sqd;
					$sql_tp .= ") x";
					$rs_tp = $base->dbGetOne($sql_tp);        
				} elseif($tipe == 2 || $tipe == 4) {
					$sql_tp = "select count(a.paid)
								FROM patient_icd a
								JOIN icd10 c ON c.icdid=a.icdid
								WHERE c.icddid={$rs->fields['icddid']} and is_dead = true";      
					$rs_tp = $base->dbGetOne($sql_tp);        
				}
				$vtp += @intval($rs_tp);
				
				$tpl->assignDynamic('row', array(
					'no' => $no++,
					'dtd' => $rs->fields['no_dtd'],
					'ndt' =>  $rs->fields['no_terperinci'],
					'diag' =>  $rs->fields['diagnosa_name'],
					
					'hr_m_0_6'  =>  $data['hr_m_0_6'],
					'hr_m_7_28'  =>  $data['hr_m_7_28'],
					'hr_m_28_1' =>  $data['hr_m_28_1'],
					'bln_m_1_4'  =>  $data['bln_m_1_4'],
					'bln_m_5_14' =>  $data['bln_m_5_14'],
					'bln_m_15_24'  =>  $data['bln_m_15_24'],
					'bln_m_25_44'  =>  $data['bln_m_25_44'],
					'bln_m_45_65'  =>  $data['bln_m_45_65'],
					'bln_m_65'   =>  $data['bln_m_65'],					
					'hr_f_0_6'  =>  $data['hr_f_0_6'],
					'hr_f_7_28'  =>  $data['hr_f_7_28'],
					'hr_f_28_1' =>  $data['hr_f_28_1'],
					'bln_f_1_4'  =>  $data['bln_f_1_4'],
					'bln_f_5_14' =>  $data['bln_f_5_14'],
					'bln_f_15_24'  =>  $data['bln_f_15_24'],
					'bln_f_25_44'  =>  $data['bln_f_25_44'],
					'bln_f_45_65'  =>  $data['bln_f_45_65'],
					'bln_f_65'   =>  $data['bln_f_65'],
					'kbl'   =>  $data['kbl'],
					'kbp'   =>  $data['kbp'],
					'jkb'   =>  ($data['kbl'] + $data['kbp']),					
					'tp'    =>  @intval($rs_tp),
				));
				
				unset($data);
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear" id="ryear">';
		while (!$rs->EOF)
		{
			$sel = '';
			$i = $rs->fields['thn'];
			if ($i == $ynow) $sel = 'selected';
			$ryear .= "<option value='$i' $sel>$i</option>";
			$rs->moveNext();
		}
		$ryear .= "</select>";
		
		if($kecelakaan=='t')
		{			
			$penyebab = 'Penyebab Kecelakaan';
			$action = 'index.php?mod=report_rl_list&cmd=penyakit_ranap&rep=daily&tipe=2&kecelakaan=t';
		}
		else if($kecelakaan=='f')
		{
			$penyebab = '';
			$action = 'index.php?mod=report_rl_list&cmd=penyakit_ranap&rep=daily&tipe=2&kecelakaan=f';
		}
		
		if ($tipe==1 || $tipe==3) {
			
			$jnspasien = $base->getLang('RAWAT JALAN');
			$type_pasien = $base->getLang('JUMLAH KUNJUNGAN');
		} else { 
			$jnspasien = $base->getLang('RAWAT INAP');
			$type_pasien = $base->getLang('Jumlah Pasien Keluar Mati');
		}
		
		$tpl->assign(array(
			'hr_m_0_6'  =>  $vhr_m_0_6,
			'hr_m_7_28'  =>  $vhr_m_7_28,
			'hr_m_28_1' =>  $vhr_m_28_1,
			'bln_m_1_4'  =>  $vbln_m_1_4,
			'bln_m_5_14' =>  $vbln_m_5_14,
			'bln_m_15_24'  =>  $vbln_m_15_24,
			'bln_m_25_44'  =>  $vbln_m_25_44,
			'bln_m_45_65'  =>  $vbln_m_45_65,
			'bln_m_65'   =>  $vbln_m_65,
			
			'hr_f_0_6'  =>  $vhr_f_0_6,
			'hr_f_7_28'  =>  $vhr_f_7_28,
			'hr_f_28_1' =>  $vhr_f_28_1,
			'bln_f_1_4'  =>  $vbln_f_1_4,
			'bln_f_5_14' =>  $vbln_f_5_14,
			'bln_f_15_24'  =>  $vbln_f_15_24,
			'bln_f_25_44'  =>  $vbln_f_25_44,
			'bln_f_45_65'  =>  $vbln_f_45_65,
			'bln_f_65'   =>  $vbln_f_65,
			
			'kbl'   =>  $vkbl,
			'kbp'   =>  $vkbp,
			'jkb'   =>  ($vkbl + $vkbp),			
			'tp'    =>  $vtp,
			
			'TITLE'         => '4A',
			'JUDUL' 		=> 'DATA KEADAAN MORBIDITAS PASIEN RAWAT INAP RUMAH SAKIT',			
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
			'CARI'          => 'Cari',
			'TAHUN'         => 'Tahun',
			'No. Urut'      =>  $base->getlang('No. Urut'),
			'No. DTD'       =>  $base->getlang('No. DTD'),
			'No. Daftar Terperinci'         =>  $base->getlang('No. Daftar Terperinci'),
			'GOLONGAN SEBAB-SEBAB SAKIT'    =>  $base->getlang('Golongan Sebab Penyakit'),
			'KASUS BARU MENURUT GOLONGAN U M U R' =>  $base->getlang('Jumlah Pasien Hidup dan Mati Menurut Golongan Umur & Jenis Kelamin'),
			'KASUS BARU'        => $base->getlang('Pasien Keluar Hidup'),
			'MENURUT SEX'       => $base->getlang('(Hidup & Mati) Menurut Jenis Kelamin'),
			'JUMLAH'			=> $base->getlang('Jumlah'),
			'L'             => 'LK',
			'P'             => 'PR',
			'hr'            => $base->getLang('hr'),
			'Tutup'         => $base->getLang('Tutup'),   
			'vrl'           => 'rl2a',
			'SID'           => MYSID,
			'PENYEBAB' 		=> $penyebab,
			'ACTION'        => $action,
			'JNSPASIEN'		=> $jnspasien,
			'TYPE_PASIEN'	=> $type_pasien,
			'VKEC'			=> $kecelakaan,
		));
		
		$this->info_rs($base, $tpl);
		$this->tpl = $tpl;
	}

    function sub_rl51_pengunjung($base)
	{
 
    $tpl = $base->_get_tpl('rl51pengunjung.html');       
    
    $bulan = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
    $nowbln      = date("m");
    $bln = "<select name='bulan' style=' font-size:11px'>";
    for($y=1;$y<=12;$y++){    
    if($this->get_var('bulan') =='' AND $y == $nowbln){$pilih="selected";}elseif($y==$this->get_var('bulan')){ $pilih="selected";}else{$pilih="";}
    $bln    .="<option value=\"$y\" $pilih>$bulan[$y]</option>"."\n";
            }
    $bln .= "</select>";

    $now      = date("Y");
    $tahun    =  "<select name=tahun style=' font-size:11px'>";
        for($thn=2009; $thn<=$now; $thn++){
        if($this->get_var('tahun') =='' AND $thn == $now){$pilih="selected";}elseif($thn==$this->get_var('tahun')){ $pilih="selected";}else{$pilih="";}
    $tahun    .= "<option value=$thn $pilih>$thn</option>";}
    $tahun    .= "</select>";

    $blnx      = ($this->get_var('bulan')=='') ? $nowbln : $this->get_var('bulan');
    $thnx      = ($this->get_var('tahun')=='') ? $now : $this->get_var('tahun');



    $pbaru        = $base->dbGetOne("
                                    SELECT
                                    	COUNT (pid) 
                                        	FROM ( SELECT DISTINCT x.* ,
                                              (SELECT ARRAY(SELECT diagnosa_name FROM patient_icd a, icd10 b,icd_diagnosa c WHERE a.regpid=x.regpid AND a.icdid=b.icdid AND c.icddid=b.icddid)) AS diagnosa,
                                              (SELECT ARRAY(SELECT kode FROM patient_icd a, icd10 b WHERE a.regpid=x.regpid AND a.icdid=b.icdid)) AS kode,
                                              (SELECT ARRAY(SELECT nama FROM patient_icd a, icd10 b WHERE a.regpid=x.regpid AND a.icdid=b.icdid)) AS nama
                                          FROM (
                                              SELECT A.pid, (CASE WHEN A.pid=0 THEN B.nama_bebas ELSE A.name_real END) as name_real 
                                                            ,A.addr_city,A.addr_str1,A.sex
                                                            , AGE(cast(cast(A.date_birth as text) as timestamp)) as umur
                                                            , B.regpid, B.reg_date, B.is_perjanjian, B.rdid, --D.kode, D.nama,
                                                            (select count(regpid) from regpatient where pid=B.pid) as bl,
                                                            B.ifirm_id, B.current_dept_nr, (CASE WHEN AA.pid=0 THEN '-' ELSE AA.name_real END) as nama_dokter,
                                                            B.referrer_dr, B.referrer_name, B.referrer_address, B.referrer_internal_dr,
                                                            (CASE WHEN AB.pid=0 THEN '-' ELSE AB.name_real END) as nama_user 
                                                      FROM person A
                                                          INNER JOIN regpatient B ON A.pid=B.pid
                                                          LEFT JOIN person AA ON B.doctor_id=AA.pid
                                                          LEFT JOIN person AB ON B.create_id=AB.pid
                                                      WHERE B.is_inpatient = 'f' AND date_part('month', B.reg_date) = '".$blnx."' AND
                                                            date_part('year', B.reg_date) = '".$thnx."'
                                                      ORDER BY B.regpid
                                    		) AS x ORDER BY x.regpid
                                            			) AS ff WHERE bl = 1");
                          
    $plama        = $base->dbGetOne("
                                    SELECT
                                    	COUNT (pid) 
                                        	FROM ( SELECT DISTINCT x.* ,
                                              (SELECT ARRAY(SELECT diagnosa_name FROM patient_icd a, icd10 b,icd_diagnosa c WHERE a.regpid=x.regpid AND a.icdid=b.icdid AND c.icddid=b.icddid)) AS diagnosa,
                                              (SELECT ARRAY(SELECT kode FROM patient_icd a, icd10 b WHERE a.regpid=x.regpid AND a.icdid=b.icdid)) AS kode,
                                              (SELECT ARRAY(SELECT nama FROM patient_icd a, icd10 b WHERE a.regpid=x.regpid AND a.icdid=b.icdid)) AS nama
                                          FROM (
                                              SELECT A.pid, (CASE WHEN A.pid=0 THEN B.nama_bebas ELSE A.name_real END) as name_real 
                                                            ,A.addr_city,A.addr_str1,A.sex
                                                            , AGE(cast(cast(A.date_birth as text) as timestamp)) as umur
                                                            , B.regpid, B.reg_date, B.is_perjanjian, B.rdid, --D.kode, D.nama,
                                                            (select count(regpid) from regpatient where pid=B.pid) as bl,
                                                            B.ifirm_id, B.current_dept_nr, (CASE WHEN AA.pid=0 THEN '-' ELSE AA.name_real END) as nama_dokter,
                                                            B.referrer_dr, B.referrer_name, B.referrer_address, B.referrer_internal_dr,
                                                            (CASE WHEN AB.pid=0 THEN '-' ELSE AB.name_real END) as nama_user 
                                                      FROM person A
                                                          INNER JOIN regpatient B ON A.pid=B.pid
                                                          LEFT JOIN person AA ON B.doctor_id=AA.pid
                                                          LEFT JOIN person AB ON B.create_id=AB.pid
                                                      WHERE date_part('month', B.reg_date) = '".$blnx."' AND
                                                            date_part('year', B.reg_date) = '".$thnx."'
                                                      ORDER BY B.regpid
                                    		) AS x ORDER BY x.regpid
                                            			) AS ff WHERE bl > 1");
                                                              
                                                    
    $tpl->assign(array(
	  'TITLE' => '5.1',
	  'JUDUL' => 'PENGUNJUNG RUMAH SAKIT',
	  'VTAHUN'                     => $tahun,
	  'VJMBR'                      => $pbaru,
	  'VJMLM'                      => $plama,
	  'VBULAN'                     => $bln,
      'VRS'                        => $base->dbGetOne("select data from configs where confname='company_name'"),
      ));
    $this->tpl = $tpl;
    }
    
    function sub_rl52_kunjunganrajal($base){

    $bulan = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
    $nowbln      = date("m");
    $bln = "<select name='bulan' style=' font-size:11px'>";
    for($y=1;$y<=12;$y++){    
    if($this->get_var('bulan') =='' AND $y == $nowbln){$pilih="selected";}elseif($y==$this->get_var('bulan')){ $pilih="selected";}else{$pilih="";}
    $bln    .="<option value=\"$y\" $pilih>$bulan[$y]</option>"."\n";
            }
    $bln .= "</select>";

    $now      = date("Y");
    $tahun    =  "<select name=tahun style=' font-size:11px'>";
        for($thn=2009; $thn<=$now; $thn++){
        if($this->get_var('tahun') =='' AND $thn == $now){$pilih="selected";}elseif($thn==$this->get_var('tahun')){ $pilih="selected";}else{$pilih="";}
    $tahun    .= "<option value=$thn $pilih>$thn</option>";}
    $tahun    .= "</select>";

    $blnx      = ($this->get_var('bulan')=='') ? $nowbln : $this->get_var('bulan');
    $thnx      = ($this->get_var('tahun')=='') ? $now : $this->get_var('tahun');



	$is_excel = $this->get_var('is_excel');
	if ($is_excel == "Excel") 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rl52_kunjungan_rajal.xls');
        $tpl = $base->_get_tpl('rl52kunjunganrajal_xls.html');       
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
    $tpl = $base->_get_tpl('rl52kunjunganrajal.html');       
	}
    
$save_to_excel = '<input type="submit" value = "Excel" name="is_excel"  class="buttons">';


//MAIN SQL

$sql   ="SELECT count (a.pid)
                    FROM 	regpatient a, department b
                    WHERE	a.current_dept_nr = b.did
                    --AND b.dept_type = '0'
                    AND a.is_inpatient = 'f'
                    AND date_part('year', a.reg_date) = '".$thnx."'
                    AND date_part('month', a.reg_date) = '".$blnx."'
                    AND a.current_dept_nr=";
                    

    $tpl->assign(array(
	  'TITLE'                      => '5.2',
      'EXCEL'	                   => $save_to_excel,
	  'JUDUL'                      => 'KUNJUNGAN RAWAT JALAN',
	  'VTAHUN'                     => $tahun,
	  'VTAHUN2'                     => $thnx,
	  'VBULAN2'                     => $blnx,
	  'VJMBR'                      => $pbaru,
	  'VJMLM'                      => $plama,
	  'VBULAN'                     => $bln,
      'VRS'                        => $base->dbGetOne("select data from configs where confname='company_name'"),
//mulai
      'JMLOBGYN'                   => $base->dbGetOne("".$sql."8"),
      'JMLBEDAH'                   => $base->dbGetOne("".$sql."20"),
      'JMLUGD'                     => $base->dbGetOne("".$sql."18"),
      'JMLNEOTAL'                  => $base->dbGetOne("".$sql."10"),
      'JMLNEOTAL2'                 => '-',
      'JMLOBGYN2'                  => '-',
      'KB'                         => '',
      'BEDAHSARAF'                 => $base->dbGetOne("".$sql."91"),
      'SARAF'                      => '-',
      'JIWA'                       => '-',
      'NAPZA'                      => '-',
      'PSIKOLOGI'                  => '-',
      'JMLTHT'                     => $base->dbGetOne("".$sql."86"),
      'JMLMATA'                    => $base->dbGetOne("".$sql."9"),
      'JMLKULITKELAMIN'            => $base->dbGetOne("".$sql."14"),
      'JMLGIGIMULUT'               => $base->dbGetOne("".$sql."4"),
      'JMLGERIATRI'                => '-',
      'JMLKARDIOLOGI'              => '-',
      'JMLRADIOLOGI'               => $base->dbGetOne("".$sql."16"),
      'JMLORTHOPEDI'               => $base->dbGetOne("".$sql."68"),
      'JMLPARU'                    => $base->dbGetOne("".$sql."153"),
      'JMLKUSTA'                   => '-',
      'JMLUMUM'                    => $base->dbGetOne("".$sql."43"),
      'JMLREHABMEDIK'              => $base->dbGetOne("".$sql."23"),
      'JMLAKUPUNGTUR'              => $base->dbGetOne("".$sql."157"),
      'JMLKONSULGIZI'              => $base->dbGetOne("".$sql."61"),
      'JMLDAYCARE'                 => $base->dbGetOne("".$sql."26"),
      'JMLLAINLAIN'                => $base->dbGetOne("SELECT count (a.pid)
                                                            FROM 	regpatient a, department b
                                                            WHERE	a.current_dept_nr = b.did
                                                            --AND b.dept_type = '0'
                                                            AND a.is_inpatient = 'f'
                                                            AND date_part('year', a.reg_date) = '".$thnx."'
                                                            AND date_part('month', a.reg_date) = '".$blnx."'
                                                            AND a.current_dept_nr NOT IN(8,20,18,10,91,86,9,14,4,16,68,153,43,23,157,61,26)"),
      'TMLTOT'                  => $base->dbGetOne("SELECT count (a.pid)
                                                            FROM 	regpatient a, department b
                                                            WHERE	a.current_dept_nr = b.did
                                                            --AND b.dept_type = '0'
                                                            AND a.is_inpatient = 'f'
                                                            AND date_part('year', a.reg_date) = '".$thnx."'
                                                            AND date_part('month', a.reg_date) = '".$blnx."'
                                                           "),
      'JMLDLM'                     => '',
      ));
      

    $this->tpl = $tpl;
        
    }   
     
 function sub_rl53_pennyakitranaprajal($base){

	$is_excel = $this->get_var('is_excel');
	$tipe = $this->get_var('tipe'); # tipe rawat jalan / inap
	if ($is_excel == "Excel") 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rl53penyakitranap_xls.xls');
		$tpl = $base->_get_tpl('rl53penyakitranap_xls.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
    $tpl = $base->_get_tpl('rl53penyakitranap.html'); 
	}
    
    $now      = date("Y");
    $tahun    =  "<select name=tahun style=' font-size:11px'>";
        for($thn=2009; $thn<=$now; $thn++){
        if($this->get_var('tahun') =='' AND $thn == $now){$pilih="selected";}elseif($thn==$this->get_var('tahun')){ $pilih="selected";}else{$pilih="";}
    $tahun    .= "<option value=$thn $pilih>$thn</option>";}
    $tahun    .= "</select>";

    $thnx      = ($this->get_var('tahun')=='') ? $now : $this->get_var('tahun');
    $save_to_excel = '<input type="submit" value = "Excel" name="is_excel"  class="buttons">';

    $tpl->assign(array(
      'EXCEL'	                   => $save_to_excel,
      'VTAHUN'                     => $tahun,
      'VRS'                        => $base->dbGetOne("select data from configs where confname='company_name'"),
            ));

    
		$dp = new dateparse;

		$tpl->defineDynamicBlock('row');
		
		# get variable
        
		$rep = $this->get_var('rep'); # tipe laporan tahunan / harian
		$yy = $this->get_var('yy'); # laporan tahuan
		$tgl1 = $this->get_var('tgl1', date('d-m-Y')); # laporan harian periode tanggal awal
		$arr_tgl1 = explode('-', $tgl1);
		$tgl1 = $arr_tgl1['2'].'-'.$arr_tgl1['1'].'-'.$arr_tgl1['0'];
		$tgl2 = $this->get_var('tgl2', date('d-m-Y')); # laporan harian periode tanggal awal
		$arr_tgl2 = explode('-', $tgl2);
		$tgl2 = $arr_tgl2['2'].'-'.$arr_tgl2['1'].'-'.$arr_tgl2['0'];
		$tinggi = $this->get_var('tinggi');
		
		if($tipe=="jalan") {
			$addSql .= " and b.is_inpatient=false";
                $tpl->assign(array(
                      'tipe'                      => 'jalan',
                      'VTAHUNXLS'                  => $thnx,
                	  'TITLE'                      => '5.4',
                	  'JUDUL'                      => 'Daftar 10 Besar Penyakit Rawat Jalan',
                ));            
		}else {
			$addSql .= " and b.is_inpatient=true";
                $tpl->assign(array(
                      'tipe'                      => 'inap',
                	  'TITLE'                      => '5.3',
                      'VTAHUNXLS'                  => $thnx,
                	  'JUDUL'                      => 'Daftar 10 Besar Penyakit Rawat Inap',
                ));            
		}
		
		
		$sql = "        
                    select x.*
                          from (select a.kode, a.nama
                                           , sum(case when a.sex='m' then 1 else 0 end) as male
                                           , sum(case when a.sex='f' then 1 else 0 end) as female,
                    						(case when a.is_dead = 't' Then count(a.is_dead) ELSE 0 END) as mati,
                    						(case when a.is_dead = 'f' Then count(a.is_dead) ELSE 0 END) as hidup
                              from (select d.kode, d.nama, 
                                           (case when b.pid=0 then b.lahir_bebas else c.date_birth end)::timestamp as date_birth, 
                                           (case when b.discharge_date is null then now() 
                                              else b.discharge_date end)::timestamp as discharge_date,
                                           (case when b.pid=0 then b.sex_bebas else c.sex end) as sex,a.is_dead,
                                           c.pid as pid
                    
                              from patient_icd a, regpatient b, person c, icd10 d
                    
                          where a.is_utama=true and a.regpid=b.regpid and 
                                      b.pid=c.pid and a.icdid=d.icdid and a.kasus=1 
                                      ".$addSql." and date_part('year', a.create_time) = ".$thnx.") a
                          group by a.kode, a.nama, pid,a.is_dead) x
                          order by (x.male+x.female) desc limit 10 ";

		$rs = $base->dbQuery($sql);
		
        $no =1;
		while (!$rs->EOF)
		{

			$tpl->assignDynamic('row', array(
                'VNO'   => $no++,
				'kode' => $rs->fields['kode'],
				'nama' => $rs->fields['nama'],
				'male' => $rs->fields['male'],
				'female' => $rs->fields['female'],
				'hidup' => $rs->fields['hidup'],
				'mati' => $rs->fields['mati'],
				'13' => $rs->fields['male'] + $rs->fields['female'],
				'14' => '-',				
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		$city =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
		$company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
		$address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
		$phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
		$province = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");

		$tpl->assign(array(
				'VCOMPANY'  => $company,
				'VADDRESS'  => $address,
				'PHONEFAX'  => 'Phone/Fax',
				'VPHONE'    => $phone,
				'VCITY'     => $city,
				'VPROV'     => $province
		));
		
		$tpl->assign(array(
			'KASUS BARU MENURUT SEX' => $base->getlang('KASUS BARU MENURUT SEX'),
			'GOLONGAN SEBAB-SEBAB SAKIT' => $base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
			'KASUS BARU MENURUT GOLONGAN&nbsp;&nbsp;U M U R' => $base->getlang('KASUS BARU MENURUT GOLONGAN UMUR'),
			'KASUS BARU' => $base->getlang('KASUS BARU'),
			'MENURUT SEX' => $base->getlang('MENURUT SEX'),
			'JUMLAH' => $base->getlang('JUMLAH'),
			'TYPE_PASIEN' => $base->getlang('TIPE PASIEN'),			
			'MORBIDITAS' => $base->getLang('Morbiditas')." of ",
			'hr' => $base->getLang('hari'),
			'L' => $base->getLang('L'),
			'P' => $base->getLang('P'),
			'JNSPASIEN' => $tipe==1 ? $base->getLang('Rawat Jalan') : $base->getLang('Rawat Inap'),
			'VPERIODE' => $this->get_var('rep') == 'daily' ? $dp->dbtstamp2string($tgl1) .' - '. $dp->dbtstamp2string($tgl2) : $dp->monthname[1].' - '.$dp->monthname[12].' '.$yy,

                'VNO'   => '',
				'kode' => '',
				'nama' =>'',
				'male' => '',
				'female' => '',
				'hidup' =>'',
				'mati' => '',
				'13' => '',
				'14' => '',				
		));
		
		$this->tpl = $tpl;
	    
     }
     
     function sub_tempattidur($base)
	{

     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_tempat_tidur.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'tempat_tidur'.'.xls');
        } else $tpl=$base->_get_tpl('tempat_tidur.html');

		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
		


        $sqlbed       = "SELECT
        				(SELECT COUNT(c.hbid) 
        					FROM hotel_bed c,hotel_room d 
        					WHERE c.hrid=d.hrid 
        					AND d.hcid=a.hcid 
        					AND c.is_del='f'
        				) AS jml_bed
        			FROM hotel_class a 
        			LEFT JOIN dept_cost_center b ON a.dccid=b.dccid
        			WHERE a.is_temp_closed='f'";



            
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'LAYANAN'		=> $base->getLang('Layanan'),
		'JUMLAH'		=> $base->getLang('Jumlah'),
		'CARI'			=> $base->getLang('Cari'),
        'JMLKMRICU'     => $base->dbGetOne($sqlbed.'and a.hcid=8'),
        'JMLKMRICCU'     => $base->dbGetOne($sqlbed.'and a.hcid=8'),
        'PICU'     => $base->dbGetOne($sqlbed.'and a.hcid=10'),
        'BAYI'     => $base->dbGetOne($sqlbed.'and a.hcid=12'),
        'ISOLASI'     => $base->dbGetOne($sqlbed.'and a.hcid=11'),
		'SID'			=> MYSID,
		));
        
		
		$this->tpl = $tpl;
	}        


     function sub_ketenagaan($base)
	{

     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_ketenagaan.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.'_'.'ketenagaan'.'.xls');
        } else $tpl=$base->_get_tpl('ketenagaan.html');

		
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'LAYANAN'		=> $base->getLang('Layanan'),
		'JUMLAH'		=> $base->getLang('Jumlah'),
		'CARI'			=> $base->getLang('Cari'),
		'SID'			=> MYSID,
		));
		
		$this->tpl = $tpl;
	}       
             
}
?>
