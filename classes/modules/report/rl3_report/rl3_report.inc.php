<?php
loadClass('dateparse');
class rl3_report extends report
{
	var $tpl = "";
	var $modname = "Report RL";
	var $errormsg="";
	
	function rl3_report(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("rl3_report: base class not loaded");

    		//run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("report: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
  	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_rawat_inap($base);
	}/*}}}*/
	
	function sub_rawat_inap ($base) /*{{{*/
	{		
		$dp = new dateparse;
		$mod = $this->get_var('mod');
		$cmd = $this->get_var('cmd');
		$is_excel = $this->get_var('is_excel');
		$submit = $this->get_var('submit');
		$y = $this->get_var('y',date('Y'));
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rl31_rawat_inap.xls');
			$tpl=$base->_get_tpl('rl31_rawat_inap_excel.html');
		}
		else
		{
			$tpl=$base->_get_tpl('rl31_rawat_inap.html');
		}
		$tpl->defineDynamicBlock(array('row','row1', 'hclass', 'noclass'));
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
		$nClass = 11;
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
		
		if($submit || $is_excel || $prn)
		{
				//$sql = "SELECT did,name_formal FROM department ORDER BY did";
				$sql = "SELECT p.did, p.name_short, 
							(SELECT count(r.regpid)
							FROM regpatient r, list_dokter l 
							INNER JOIN doctor_dept d 
								 ON (l.empid = d.empid AND d.did = (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid LIMIT 1))
							WHERE r.doctor_id = l.pid AND r.current_dept_nr = 5
								AND r.is_inpatient = 't'
								AND DATE(r.reg_date) < ('$start') AND DATE(r.discharge_date) >= ('$start') 
								AND d.did = p.did) as pasien_awal,
							(SELECT count(r.regpid)
							FROM regpatient r, list_dokter l 
							INNER JOIN doctor_dept d 
								 ON (l.empid = d.empid AND d.did = (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid LIMIT 1))
							WHERE r.doctor_id = l.pid AND r.current_dept_nr = 5
								AND r.is_inpatient = 't'
								AND DATE(r.reg_date) BETWEEN DATE('$start') AND DATE('$end') 
								AND d.did = p.did) as pasien_masuk,
							(SELECT count(r.regpid)
							FROM regpatient r, list_dokter l 
							INNER JOIN doctor_dept d 
								 ON (l.empid = d.empid AND d.did = (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid LIMIT 1))
							WHERE r.doctor_id = l.pid AND r.current_dept_nr = 5
								AND r.is_inpatient = 't'
								AND r.reg_status not LIKE 'dead'
								AND DATE(r.reg_date) BETWEEN DATE('$start') AND DATE('$end') 
								AND d.did = p.did) as pasien_keluar_hidup,
							(SELECT count(r.regpid)
							FROM regpatient r, list_dokter l 
							INNER JOIN doctor_dept d 
								 ON  (l.empid = d.empid AND d.did = (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid LIMIT 1))
							WHERE r.doctor_id = l.pid AND r.current_dept_nr = 5
								AND r.is_inpatient = 't'
								AND r.reg_status LIKE 'dead'
								AND DATE(r.reg_date) BETWEEN DATE('$start') AND DATE('$end') 
								AND (SELECT (date_part('year',age(r.discharge_date,r.reg_date))*8640)::integer
													+ (date_part('month',age(r.discharge_date,r.reg_date))*720)::integer
													+ (date_part('day',age(r.discharge_date,r.reg_date))*24)::integer 
											+ (date_part('hour',age(r.discharge_date,r.reg_date)))::integer) <= 48 
								AND d.did = p.did) as pasien_keluar_mati1,
							(SELECT count(r.regpid)
							FROM regpatient r, list_dokter l 
							INNER JOIN doctor_dept d 
								 ON  (l.empid = d.empid AND d.did = (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid LIMIT 1))
							WHERE r.doctor_id = l.pid AND r.current_dept_nr = 5
								AND r.is_inpatient = 't'
								AND r.reg_status LIKE 'dead'
								AND DATE(r.reg_date) BETWEEN DATE('$start') AND DATE('$end') 
								AND (SELECT (date_part('year',age(r.discharge_date,r.reg_date))*8640)::integer
													+ (date_part('month',age(r.discharge_date,r.reg_date))*720)::integer
													+ (date_part('day',age(r.discharge_date,r.reg_date))*24)::integer 
											+ (date_part('hour',age(r.discharge_date,r.reg_date)))::integer) > 48 
								AND d.did = p.did) as pasien_keluar_mati2,
							(SELECT SUM(DATE(r.discharge_date) - DATE(r.reg_date))
							FROM regpatient r, list_dokter l 
							INNER JOIN doctor_dept d 
								 ON (l.empid = d.empid AND d.did = (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid LIMIT 1))
							WHERE r.doctor_id = l.pid AND r.current_dept_nr = 5
								AND r.is_inpatient = 't'
								AND DATE(r.reg_date) BETWEEN DATE('$start') AND DATE('$end') 
								AND d.did = p.did) as lama_rawat 
						FROM poly_list p
						WHERE p.did IN (select did from poly_tdk_sub)AND p.admit_inpatient='t'
						ORDER BY p.name_short";
							
					$rs_cek = $base->dbquery($sqlcek);
					if (!$rs_cek->EOF){
						$awal_date  = $rs_cek->fields['start_date'];
						$akhir_date = $rs_cek->fields['exit_date'];
					}else{
						$awal_date  = $rs->fields['reg_date'];
						$akhir_date = $rs->fields['discharge_date'];
					}
						
				//if($_SESSION['userdata']->pid==1) echo "<pre>$sql</pre>";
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
						'VNO'			=> $no,
						'VJNS_LAYANAN'	=> strtoupper($rs->fields['name_short']),
						'VPAWAL'	  	=> $rs->fields['pasien_awal'],
						'VPMSK'			=> $rs->fields['pasien_masuk'],
						'VKHDP' 		=> $rs->fields['pasien_keluar_hidup'],
						'VMATI1'		=> $pasien_kecil,
						'VMATI2'		=> $pasien_besar,
						'VLMRWT'	  	=> intval($rs->fields['lama_rawat']),
						'VAKHIR'	  	=> $pasien_akhir,
					));					
					
					# start : array kelas perawatan
					$valClass = "";
					$totValClass = 0;
					if($arrClass && is_array($arrClass)) 
						foreach($arrClass as $hcid => $className) {	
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
							//echo "<pre>$sqdClass</pre>" . '<hr>';
							$vClass = $base->dbGetOne($sqdClass);
							$vClass = intval($vClass);
							$totValClass += $vClass;							
							$valClass .= '<td align="right">'.$vClass.'&nbsp</td>';
						}
					
					$tpl->assignDynamic('row',array(
						'valClass'	=>	$valClass,
						'VJML_HR_RWT'	 	=>  $totValClass,
					));
					
					$jml[3] +=  $rs->fields['pasien_awal'];
					$jml[4] +=  $rs->fields['pasien_masuk'];
					$jml[5] +=  $rs->fields['pasien_keluar_hidup'];
					$jml[6] +=  $pasien_kecil;
					$jml[7] +=  $pasien_besar;
					$jml[8] +=  $rs->fields['lama_rawat'];
					$jml[9] +=  $pasien_akhir;
					$jml[10] += $totValClass;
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
		
		for($i=3;$i<=10;$i++) {
			$tpl->assign("VJML$i", $jml[$i]);
		}
		
		$tpl->assign(array(
			'PERIODA'			=> $base->getLang('Awal Periode'),
			'YEAR'				=> dateparse::get_combo_option_year($y,date('Y')-3,date('Y')),
			'RAWAT_INAP'		=> $base->getLang('KEGIATAN PELAYANAN RAWAT INAP'),
			'JNS_PAYANAN'		=> $base->getLang('JENIS PELAYANAN'),
			'AWAL'				=> $base->getLang('PASIEN AWAL TAHUN'),
			'MASUK'				=> $base->getLang('PASIEN MASUK'),
			'KLR_HIDUP'			=> $base->getLang('PASIEN KELUAR HIDUP'),
			'MENINGGAL'			=> $base->getLang('PASIEN KELUAR MATI'),
			'JAM'				=> $base->getLang(' JAM'),
			'JML_LAMA_RAWAT'	=> $base->getLang('JUMLAH LAMA DIRAWAT'),
			'AKHIR'				=> $base->getLang('PASIEN AKHIR TAUN'),
			'JML_HARI_RAWAT'	=> $base->getLang('JUMLAH HARI PERAWATAN'),
			'RINCI_PER_KELAS'	=> $base->getLang('RINCIAN HARI PERAWATAN PER KELAS'),
			'Kelas_Khusus'		=> $base->getLang('Kelas Khusus'),
			'Tampil'			=> $base->getLang('Tampil'),
			
			'mod'				=> $mod,
			'cmd'				=> $cmd,
			'SID'				=> MYSID,
		));
		
		$this->tpl = $tpl;
		
	} /*}}}*/
	
	function sub_rekap_ok_3bln($base)/*{{{*/
	{
		$dp = new dateparse;
		$mod = $this->get_var('mod');
		$is_excel = $this->get_var('is_excel');
		$m = $this->get_var('m',date('m'));
		$y = $this->get_var('y',date('Y'));

		$lastday = $this->_lastday($m, $y);
		$date1 = $lastday[0];
		$date2 = $lastday[1];
		$date3 = $lastday[2];
		$day3  = $lastday[3];				
		
		$awal  = "01-".$date1;
		$akhir = $day3."-".$date3;
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_ok_3bln.xls');
			$tpl=$base->_get_tpl('rekap_ok_3bln_excel.html');
		}
		else
		{
			$tpl=$base->_get_tpl('rekap_ok_3bln.html');
		}
		
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		
		$sql = "
				SELECT 
					q.tdkname, 
					sum((case when to_char(o.tgl_operasi,'MM-YYYY') = '$date1' then 1 end)) as bln1,
					sum((case when to_char(o.tgl_operasi,'MM-YYYY') = '$date2' then 1 end)) as bln2,
					sum((case when to_char(o.tgl_operasi,'MM-YYYY') = '$date3' then 1 end)) as bln3
				FROM or_order o
					LEFT JOIN or_order_tdk p ON (o.ooid = p.ooid)
					 JOIN or_tindakan q ON (p.otdkid=q.otdkid)
					LEFT JOIN regpatient r ON (o.regpid = r.regpid)
				WHERE
					o.tgl_operasi BETWEEN date('$awal') AND date('$akhir')
				GROUP BY q.tdkname
				ORDER BY q.tdkname
			   ";
		
		//echo("<pre>".$sql."</pre>");
		
		$rs = $base->dbQuery($sql);		
				
		if($rs->EOF) {
			$tpl->assign("row","<tr><td colspan='6' align='center'>".$base->getLang("Tidak ada data.")."</td></tr>");
		} else {
			$i = 1;
			while(!$rs->EOF) {
				
				$tpl->assignDynamic('row',array(
					'VNO'		=> $i++,
					'VTINDAKAN'	=> $rs->fields['tdkname'],
					'VBLN1'	=> $rs->fields['bln1'],
					'VBLN2'	=> $rs->fields['bln2'],
					'VBLN3'	=> $rs->fields['bln3'],
					'VJML'	=> $rs->fields['bln1']+$rs->fields['bln2']+$rs->fields['bln3'],
				));
				
				$bln1 +=$rs->fields['bln1'];
				$bln2 +=$rs->fields['bln2'];
				$bln3 +=$rs->fields['bln3'];
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod='.$mod.'&m='.$m.'&y='.$y.'&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
		if (date('Y',strtotime("01-".$date1)) != date('Y',strtotime("01-".$date3))) {
			$period = date('F Y',strtotime("01-".$date1))." - ".date('F Y',strtotime("01-".$date3));
		} else {
			$period = date('F',strtotime("01-".$date1))." - ".date('F Y',strtotime("01-".$date3));
		}
		
		$tpl->assign(array(
			'JUDUL'			=> $base->getLang('REKAPITULASI LAPORAN OPERASI (PER 3 BULAN)'),
			'PERIODA'		=> $base->getLang('Awal Periode'),
			'Tampil'		=> $base->getLang('Tampil'),
			'mod'			=> $mod,			
			'Tutup'			=> $base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=> $save_to_excel,
			'MONTH' 		=> dateparse::get_combo_option_month_long($m),			
			'YEAR' 			=> dateparse::get_combo_option_year($y,date('Y')-3,date('Y')),
			'PERIODE' 		=> $base->getlang('PERIODE') . ' : '.$period,
			
			'BLN1'		=> date('M Y',strtotime("01-".$date1)),
			'BLN2'		=> date('M Y',strtotime("01-".$date2)),
			'BLN3'		=> date('M Y',strtotime("01-".$date3)),
			'VBLN1_TOT'	=> $bln1,
			'VBLN2_TOT'	=> $bln2,
			'VBLN3_TOT'	=> $bln3,
			'VTOT'		=> $bln1+$bln2+$bln3,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_rekap_ok_tahunan($base)/*{{{*/
	{
		$dp = new dateparse;
		$mod = $this->get_var('mod');
		$cmd = $this->get_var('cmd');
		$is_excel = $this->get_var('is_excel');
		$y = $this->get_var('y',date('Y'));
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_ok_tahunan.xls');
			$tpl=$base->_get_tpl('rekap_ok_tahunan_excel.html');
		}
		else
		{
			$tpl=$base->_get_tpl('rekap_ok_tahunan.html');
		}
		
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		
		$sql = "
				SELECT 
					q.tdkname,
					sum((case when to_char(o.tgl_operasi,'MM') = '01' then 1 end)) as bln1,
					sum((case when to_char(o.tgl_operasi,'MM') = '02' then 1 end)) as bln2,
					sum((case when to_char(o.tgl_operasi,'MM') = '03' then 1 end)) as bln3,
					sum((case when to_char(o.tgl_operasi,'MM') = '04' then 1 end)) as bln4,
					sum((case when to_char(o.tgl_operasi,'MM') = '05' then 1 end)) as bln5,
					sum((case when to_char(o.tgl_operasi,'MM') = '06' then 1 end)) as bln6,
					sum((case when to_char(o.tgl_operasi,'MM') = '07' then 1 end)) as bln7,
					sum((case when to_char(o.tgl_operasi,'MM') = '08' then 1 end)) as bln8,
					sum((case when to_char(o.tgl_operasi,'MM') = '09' then 1 end)) as bln9,
					sum((case when to_char(o.tgl_operasi,'MM') = '10' then 1 end)) as bln10,
					sum((case when to_char(o.tgl_operasi,'MM') = '11' then 1 end)) as bln11,
					sum((case when to_char(o.tgl_operasi,'MM') = '12' then 1 end)) as bln12
				FROM or_order o
					LEFT JOIN or_order_tdk p ON (o.ooid = p.ooid)
					 JOIN or_tindakan q ON (p.otdkid=q.otdkid)
					LEFT JOIN regpatient r ON (o.regpid = r.regpid)
				WHERE
					to_char(o.tgl_operasi,'YYYY') = '$y' 
				GROUP BY q.tdkname
				ORDER BY q.tdkname
			   ";
		$rs = $base->dbQuery($sql);			
		
		if($rs->EOF) {
			$tpl->assign("row","<tr><td colspan='6' align='center'>".$base->getLang("Tidak ada data.")."</td></tr>");
		} else {
			$i = 1;
			$vjml = 0;
			while(!$rs->EOF) {
				
				for ($j=1;$j<=12;$j++) {
					$tpl->assignDynamic("row","VBLN$j", $rs->fields["bln$j"]);
					$vjml += $rs->fields["bln$j"];
					$bln[$j] +=$rs->fields["bln$j"];
				}
				
				$tpl->assignDynamic('row',array(
					'VNO'		=> $i++,
					'VTINDAKAN'	=> $rs->fields['tdkname'],
					'VJML'	=> $vjml,
				));
				
				 
				$vjml = 0;				
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod='.$mod.'&cmd='.$cmd.'&y='.$y.'&is_excel=1&'.MYSID.'\');"  class="buttons">';		
		
		for ($i=1;$i<=12;$i++){
			$tpl->assign('VBLN'.$i.'_TOT', $bln[$i]);
			$tot += $bln[$i];
		}
		
		$tpl->assign(array(
			'JUDUL'			=> $base->getLang('REKAPITULASI LAPORAN OPERASI (PER 3 BULAN)'),
			'PERIODA'		=> $base->getLang('Awal Periode'),
			'Tampil'		=> $base->getLang('Tampil'),
			'mod'			=> $mod,			
			'cmd'			=> $cmd,			
			'Tutup'			=> $base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=> $save_to_excel,
			'MONTH' 		=> dateparse::get_combo_option_month_long($m),			
			'YEAR' 			=> dateparse::get_combo_option_year($y,date('Y')-3,date('Y')),
			'PERIODE' 		=> $base->getlang('PERIODE') . ' : '.$y,
			// 'VBLN1_TOT'	=> $bln1,
			// 'VBLN2_TOT'	=> $bln2,
			// 'VBLN3_TOT'	=> $bln3,
			'VTOT'		=> $tot,
		));
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function _lastday($month = '', $year = '') 
	{
		if (empty($month)) {
			$month = date('m');
		}
		if (empty($year)) {
			$year = date('Y');
		}
		$result = strtotime("{$year}-{$month}-01");
		$date1 = date('m-Y', strtotime('-1 second', strtotime('+1 month', $result)));
		$date2 = date('m-Y', strtotime('-1 second', strtotime('+2 month', $result)));
		$date3 = date('m-Y', strtotime('-1 second', strtotime('+3 month', $result)));
		$day3  = date('d',strtotime('-1 second', strtotime('+3 month', $result)));		
		
		
		return array($date1,$date2,$date3,$day3);
	}
}
?>