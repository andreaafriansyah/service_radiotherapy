<?php
/** 
  * @author Iwan S <deon_tom@yahoo.com>
  * September 2007
*/
loadClass('dateparse');
class monthly_report_ri extends modules
{
	var $tpl = "";
	var $modname = "Monthly Report RI";
	var $errormsg="";
	
	function monthly_report_ri(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report: base class not loaded");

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
    		else return $this->sub_report_per_month($base);
	}/*}}}*/
	
  	function sub_report_per_month($base)/*{{{*/
  	{
  		$is_excel = $this->get_var('is_excel');
        	$m=$this->get_var('m');		
		$y=$this->get_var('y');
		if($is_excel=="1"){        		
        		header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_all_dept.xls');
			$tpl = $base->_get_tpl('report_all_department.html');			
			$tpl->assign('DISPLAY2', "none");
			$tpl->assign('DISPLAY', "none");
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd = fopen ($filename, "r");
			$css = fread ($fd, filesize ($filename));
			fclose ($fd);		
			$tpl->assign('STYLE.CSS' , $css);			
		}
		else{
			$tpl=&$base->_get_tpl('monthly_report_ri.html');
			$tpl->assign('DISPLAY', "");			
			$tpl->assign('DISPLAY2', "");			
		}  		
  		
  		$tpl->defineDynamicBlock('hc1');
  		$tpl->defineDynamicBlock('hc2');
  		  		
		$tpl->Assign('m',$m);
	    	$tpl->Assign('y',$y);
		if (!$m) $m=date("m");
		if (!$y) $y=date("Y");
		$d1=1;
		if (intval($y)%4==0) {//tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}
			else{
				$d2=31;
			}				
		}
		else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}
			else{
				$d2=31;
			}
		}
	    	//aldo
	    	$hariini = date("Y-m-d H:i:s");		
		//bulan&tahun
		$tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
	    	$tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
	    	$tpl->Assign('BLN',$tgls);			    	
		$tstamp = mktime(date('G'),0,0,$m,$d1,$y);
	   	$tgl_key1 = date('Y-m-d',$tstamp);
  		
  		// GET LENGTH DAY
		$day = date('d',mktime(0,0,0,$m+1,0,$y));
		$month = date('F',mktime(0,0,0,$m+1,0,$y));					
		
        $this->info_rs($base, $tpl);
		$tpl->assign(array(
			'TITLE1'	=> $base->getLang('Laporan Pasien Rawat Inap'),
			//'TITLE2'  	=> 'BRAWIJAYA WOMEN AND CHILDREN HOSPITAL',
			'TITLE3'  	=> 'BULAN,'. $month .' '. $y,
			'Tampil'	=> $base->getLang('Tampil'),
			'BULAN'		=> $base->getLang('Bulan'),
		));
		$tpl->assign(array(
			'CLOSE'		=> $base->getLang('Tutup'),			
			'TOTAL'		=> $base->getLang('Total'),
			'JUMLAH' 	=> $base->getLang('Jumlah'),
			'BAGIAN' 	=> $base->getLang('Bagian'),
			'TANGGAL' 	=> $base->getLang('Tanggal'),
		));				
		$sql = "SELECT class_name FROM hotel_class";
		$rs_hc = $base->dbQuery($sql);
		$cols =0;
		while(!$rs_hc->EOF){
			
			$tpl->assignDynamic('hc1', array(
				'HOTEL_CLASS'		=> $rs_hc->fields['class_name'],			
			));
			$tpl->parseConcatDynamic('hc1');
			$tpl->assignDynamic('hc2', array(
				'HOTEL_CLASS'		=> $rs_hc->fields['class_name'],			
			));
			$tpl->parseConcatDynamic('hc2');
			$rs_hc->moveNext();			
			$cols++;
		}
		//echo $cols;
		$tpl->assign('COLS_HC' , $cols);
		
		
  		$this->tpl=$tpl;  
	}/*}}}*/
	
	function sub_detail_hari_perawatan($base) /*{{{*/
	{
		$dp = new dateparse;
		$tpl = $base->_get_tpl("detail_hari_perawatan.html");		
		
		$tpl->defineDynamicBlock('row');
		
		$hcid = $this->get_var('hcid');
		$room_prefix = $this->get_var('room_prefix');
		$start = $this->get_var('start');
		$end = $this->get_var('end');
		$startX = dateparse::iddate2isodate($start);
		$endX = dateparse::iddate2isodate($end);
		
		$addSql1 = $addSql2 = "";
		if ($hcid != '' ) {
			$addSql1 .= " AND a.hcid IN ($hcid) ";
			$addSql2 .= " AND a.hcid IN ($hcid) ";
		}
		
		if ($room_prefix != '' ) {
			$addSql1 .= " AND a.room_prefix = '$room_prefix' ";
			$addSql2 .= " AND a.room_prefix = '$room_prefix' ";
		}
		
		$sql = "select get_name(bb.pid) nma_pasien, bb.pid, bb.no_reg, date(aa.tgl_masuk) as tgl_masuk,
								date(aa.tgl_keluar) as tgl_keluar, ((aa.exit_date - aa.start_date) + 1) as hp,
								aa.start_date, aa.exit_date,
								(cc.class_name||' - '||cc.room_prefix||' - '||cc.bed_prefix) as kamar,
								(case when (date(aa.tgl_keluar) - date(aa.tgl_masuk))= 0 then 1
										else (date(aa.tgl_keluar) - date(aa.tgl_masuk))
								end) as ld
						from (
								--untuk pasien yg udah pulang
								SELECT a.regpid
										,(case when date(a.start_date) <= date('$start') then date('$start') else date(a.start_date) end) as start_date
										,(case when date(a.exit_date) >= date('$end') then date('$end') else date(a.exit_date) end) as exit_date
										,a.start_date as tgl_masuk, a.exit_date as tgl_keluar  
										,a.hcid,a.hbid
								FROM v_pbu_class_hrid a
								WHERE date(a.exit_date) >= date('$start') AND date(a.start_date) <= date('$end')
										$addSql1
								UNION ALL
								--untuk pasien yg belum pulang    
								SELECT a.regpid
										,(case when b.hbid_to is not null then date(b.exit_date)
												when date(a.reg_date) <= date('$start') then date('$start') 
												else date(a.reg_date) end) as start_date
										,(case when to_char(now(),'MM-YYYY')=to_char(date('$start'),'MM-YYYY') then date(now()) else date('$end') end) as exit_date
										,(case when b.hbid_to is not null then b.exit_date else a.reg_date end) as tgl_masuk, a.discharge_date as tgl_keluar
										,a.hcid,a.hbid
								FROM v_reg_bed_class_hrid a
										LEFT JOIN v_pbu_class_hrid b ON (a.regpid=b.regpid AND a.hbid=b.hbid_to::INTEGER)
								WHERE a.is_discharged='f'
										AND (CASE WHEN b.hbid_to is not null THEN date(b.exit_date) ELSE date(a.reg_date) END) <= date('$end')
										$addSql2
						) aa
								left join regpatient bb on (aa.regpid=bb.regpid)
								left join vhotel_allbed cc on (aa.hbid=cc.hbid)
						order by aa.tgl_masuk";
		
		// if ($_SESSION['userdata']->pid==1)$this->myprint_r($sql);
		
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF){
			$tpl->assign('row',"<tr><td colspan='7'>tidak ada data.</td></tr>");
		} else {
			$no = 1;
			$total_hp = $total_ld = 0;
			$total_in = $total_out = 0;
			while(!$rs->EOF){
				$tpl->assignDynamic('row',array(
					'VNO'		=> $no++,
					'VNAMA_PASIEN'	=> $rs->fields['nma_pasien'],
					'VRM'	=> $this->get_medical_record_id($rs->fields['pid']),
					'VNO_REG'	=> $rs->fields['no_reg'],
					'VKAMAR_AWAL'	=> $rs->fields['kamar'],
					'VTGL_MASUK'	=> $dp->iddate2isodate($rs->fields['tgl_masuk']),
					'VTGL_KELUAR'	=> ($rs->fields['tgl_keluar']!='') ? $dp->iddate2isodate($rs->fields['tgl_keluar']) : '',
					'VHP'	=> $rs->fields['hp'],
					'VLD'	=> $rs->fields['ld'],
				));
				$tpl->parseConcatDynamic('row');
					
				$total_in ++; 
				if($rs->fields['tgl_keluar']!='') $total_out ++;
				$total_hp += $rs->fields['hp'];
				$total_ld += $rs->fields['ld'];
				
				$rs->moveNext();
			}
		}
		
		if ($hcid !='') {
			$class_room = 'Kelas';
			$vclass_room = $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid=$hcid");
		} else {
			$class_room = 'Ruangan';
			$vclass_room = $room_prefix;
		}
		
		$tpl->assign(array(
			'CLASS_ROOM'	=> $class_room,
			'VCLASS_ROOM'	=> $vclass_room,
			'PERIODE'			=> 'Periode',
			'TGL1'				=> $startX,
			'TGL2'				=> $endX,
			'VTOTAL_IN'		=> $total_in,
			'VTOTAL_OUT'	=> $total_out,
			'VTOTAL_HP'		=> $total_hp,
			'VTOTAL_LD'		=> $total_ld,
		));
		
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_report_icu($base) /*{{{*/
	{
		$dp = new dateparse;
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');		
		if($is_print=='t') {
			$tpl = $base->_get_tpl("laporan_icu_print.html");
			if($is_excel=='t') {
				$this->no_format_money =true;
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=laporan_ruang_icu.xls');
				$tpl->defineDynamicBlock('prn_xls');
				$tpl->assign('prn_xls','');
			}
		} else {
			$tpl = $base->_get_tpl("laporan_icu.html");
		}
		
		$m1 = str_pad($this->get_var('m1',date("m")),2,"0",STR_PAD_LEFT);
		$y1 = $this->get_var('y1',date("Y"));
		$mm_yy = $m1.'-'.$y1;
		
		$tpl->defineDynamicBlock(array('row','row1','row2','row3','row4','row5','row6','row7','row8'));
		
		$tgls = "<select name='m1' id='m1' class='textbox'>\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
		$tpl->Assign('BLN1',$tgls);
		$tgls = "<select name='y1' id='y1' class='textbox'\r\n".dateparse::get_combo_option_year($y1,date('Y')-3,date('Y'))."</select>\r\n";
		$tpl->Assign('THN1',$tgls);
		
		$sql = "SELECT a.regpid,date(a.start_date) as tgl_masuk_kamar, get_name(b.pid) nma_pasien, b.pid,
								a.pbuid, get_department_name(b.current_dept_nr) dept_name , get_name(b.doctor_id) dokter,
								(     
									select array
										(select bc.nama
										 from patient_icd ba 
												left join icd10 bc on (ba.icdid=bc.icdid)
										 where ba.regpid=b.regpid
										)
								) as diagnosa, bb.ifirm_name,bb.ifirm_id,
								(CASE WHEN a.hbid_to IS NOT NULL THEN 
									d.room_prefix ELSE b.reg_status
								END) ruang_tujuan,
								((date(a.exit_date)-date(a.start_date)) + 1) as hp,
								b.ins_pay_type, e.jml_tagihan,e.jml_icu,
								(CASE WHEN b.ins_pay_type=1 THEN f.jamin_plafon ELSE e.jamin_cover END) jml_dijamin,
								g.tarif_cbg,g.tarif_sp,g.tarif_prothesis,g.tarif_sinv,g.tarif_sdrug,g.tarif_subacute,g.tarif_cronic
						FROM patient_bed_usage a
								LEFT JOIN regpatient b ON (a.regpid=b.regpid)
								LEFT JOIN insurance_firm bb ON (b.ifirm_id=bb.ifirm_id)
								LEFT JOIN vhotel_allbed c ON (a.hbid=c.hbid)
								LEFT JOIN vhotel_allbed d ON (a.hbid_to::INTEGER=d.hbid)
								LEFT JOIN (
									select sum(amount+potongan) as jml_tagihan,sum(potongan) as jamin_cover,regpid,
											sum(case when dccid=346 then (amount+potongan) else 0 end) jml_icu
										from bill_patient_row 
										group by regpid
								) e ON (a.regpid=e.regpid)
								LEFT JOIN (
									select sum(bb.amount) AS jamin_plafon,aa.regpid
										from bill_patient aa
												left join bill_patient_payment bb on (aa.bpid=bb.bpid)  
										where bb.pay_type=3
										group by regpid, bb.ifirm_id
								) f ON (a.regpid=f.regpid)
								LEFT JOIN history_cbg g ON (b.regpid=g.regpid)
						WHERE c.room_prefix = 'ICU' AND to_char(a.start_date,'MM-YYYY')='$mm_yy'
						ORDER BY a.start_date";
		
		// $this->myprint_r($sql);
		
		$rs = $base->dbQuery($sql);
		
		$arr_masuk = $arr_keluar = $jml_masuk = $jml_keluar = array();
		if($rs->EOF) {
			$tpl->assign('row',"<tr><td colspan='14' align='center'>Tidak ada data.</td></tr>");
		} else {
			$no = 1;
			$vt_total_bill = $vt_dijamin = $vt_wajib_bayar = $vt_biaya_icu =0;
			$arr_dokter = $arr_jamin_hp = array();
			while(!$rs->EOF) {
				$room_asal = $base->dbGetOne("select aa.room_prefix from v_pbu_class_hrid aa 
																			where aa.regpid={$rs->fields['regpid']} 
																				and aa.pbuid < {$rs->fields['pbuid']}
																			order by aa.pbuid desc limit 1");
				if ($room_asal == '') {
					$room_asal = $base->dbGetOne("select get_department_name(xa.current_dept_nr)
																				from regpatient xa
																				where xa.pid={$rs->fields['pid']} and xa.regpid < {$rs->fields['regpid']}
																				order by xa.regpid desc limit 1");
				}
				
				
				if($rs->fields['diagnosa'] != '{}'){
					$diagnosa = '';
					$diagnosa_arr = substr($rs->fields['diagnosa'],2,-2);
					$diagnosa_arr = explode('","',$diagnosa_arr);
					$diagnosa = "<ul class='diagnosa'>";
					foreach($diagnosa_arr as $k => $v){
						$diagnosa .= "<li>$v;</li>";
					}
					$diagnosa .= "</ul>";
				} else {
					$diagnosa = '';
				}
				
				//jml_tagihan (total biling pasien di RS)
				$jml_tagihan = $rs->fields['jml_tagihan'];
				
				//jml_icu (total biling ICU dari dccid yg ICU)
				$jml_icu = $rs->fields['jml_icu'];
				
				//selisih(wajib bayar)
				$wajib_bayar = $rs->fields['jml_tagihan'] - $rs->fields['jml_dijamin'];
				
				//yang dibayarkan (dijamin)				
				$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs' ");
				if($rs->fields['ifirm_id'] == $ifirm_bpjs || $rs->fields['ifirm_id'] == '7032') {
					// $tagihan = $rs->fields['ifirm_name'];
					$tagihan = ($rs->fields['ins_pay_type']=='1') ? 'JKN PLAF' : 'JKN COV';
					$total_dijamin  = $rs->fields['tarif_cbg']+$rs->fields['tarif_sp']+$rs->fields['tarif_prothesis']+$rs->fields['tarif_sinv']+$rs->fields['tarif_sdrug']+$rs->fields['tarif_subacute']+$rs->fields['tarif_cronic'];
				} else if ($rs->fields['ifirm_id'] !='') {
					$tagihan = $rs->fields['ifirm_name'];
					$total_dijamin = $rs->fields['jml_dijamin'];
				} else {
					$tagihan = 'Pribadi';
					$total_dijamin = 0;
				}
				
				switch ($rs->fields['ruang_tujuan']) {
					case "belum_sembuh" : $next_room = "Belum Sembuh"; break;
					case "dead" : $next_room = "Meninggal"; break;
					case "pulang_paksa" : $next_room = "Pulang Paksa"; break;
					case "permintaan_sendiri" : $next_room = "Atas Permintaan Sendiri"; break;
					case "tidak_tahu" : $next_room = "Tidak Tahu"; break;
					case "" : $next_room = "Keluar Membaik"; break;
					default : $next_room = ucwords(strtolower($rs->fields['ruang_tujuan'])); break;
				}
				
				$vt_total_bill += $jml_tagihan;
				$vt_dijamin += $total_dijamin;
				$vt_wajib_bayar += $wajib_bayar;
				$vt_biaya_icu += $jml_icu;
				
				//1) ngitung tabel masuk-keluar (row1)
				$arr_masuk[$room_asal]++;
				$arr_keluar[$next_room]++;
				
				//2) ngitung tabel dokter
				$arr_dokter[$rs->fields['dokter']]++;
				
				$arr_jamin_hp[$tagihan]['jml'] ++; //4) jumlah tagihan/penjamin
				$arr_jamin_hp[$tagihan]['hp'] += $rs->fields['hp']; //3) ngtung rata-rata HP
				$arr_jamin_hp[$tagihan]['jml_dijamin'] += $total_dijamin; //5) Rata2 dibayar
				$arr_jamin_hp[$tagihan]['jml_tagihan'] += $jml_tagihan; //6) Rata2 Total Tagihan
				$arr_jamin_hp[$tagihan]['jml_icu'] += $jml_icu; //7) Rata2 biaya ICU
				$arr_jamin_hp[$tagihan]['wajib_bayar'] += $wajib_bayar; //8) Rata2 Selisih
				
				$tpl->assignDynamic('row',array(
					'VNO'					  => $no++,
					'VTGL'				  => dateparse::iddate2isodate($rs->fields['tgl_masuk_kamar']),
					'VNMA_PASIEN'	  => $rs->fields['nma_pasien'],
					'VROOM_ASAL'	  => $room_asal,
					'VRM'					  => $this->get_medical_record_id($rs->fields['pid']),
					'VDPJP'				  => $rs->fields['dokter'],
					'VDIAGNOSA'		  => $diagnosa,
					'VTAGIHAN'		  => $tagihan,
					'VPINDAH_KE'	  => $next_room,
					'VHP'					  => $rs->fields['hp'],
					'VTOTAL_BILL'	  => $this->format_money($base,$jml_tagihan),
					'VWAJIB_BAYAR'	    => $this->format_money($base,$wajib_bayar),
					'VDIJAMIN'	=> $this->format_money($base,$total_dijamin),
					'VBIAYA_ICU'	  => $this->format_money($base,$jml_icu),
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		//1) BEGIN show data masuk-keluar
		ksort($arr_masuk);
		ksort($arr_keluar);
		$jml_data = (count($arr_keluar) >= count($arr_masuk)) ? count($arr_keluar) :count($arr_masuk) ;

		if ($jml_data < 1) {
			$tpl->assign(array(
				'row1'	=> '<tr><td colspan="4" align="center">Tidak ada data.</td></tr>',
			));
		}
		
		$idx = 0;
		foreach($arr_masuk as $k => $v) {
			$idx++;
			$masuk[$idx] = $k;
			$jml_masuk[$idx] = $v;
		}
		
		$idx = 0;
		foreach($arr_keluar as $k => $v) {
			$idx++;
			$keluar[$idx] = strtoupper($k);
			$jml_keluar[$idx] = $v;
		}
		
		for($i=1;$i<=$jml_data;$i++) {
			$tpl->assignDynamic('row1',array(
				'VMASUK'			=> $masuk[$i],
				'VJML_MASUK'	=> $jml_masuk[$i],
				'VKELUAR'			=> $keluar[$i],
				'VJML_KELUAR'	=> $jml_keluar[$i],
			));
			$tpl->parseConcatDynamic('row1');
		}
		$tpl->assign(array(
			'VTOT_MASUK'	=> array_sum($jml_masuk),
			'VTOT_KELUAR'	=> array_sum($jml_keluar),
		));
		//1) END show data masuk-keluar 
		
		//2) BEGIN Show data dokter
		if (!is_array($arr_dokter)) {
			$tpl->assign(array(
				'row2'			=> '<tr><td colspan="2" align="center">Tidak ada data.</td></tr>',
				'VTOTAL_DOK'	=> 0,
			));
		} else {
			ksort($arr_dokter);
			foreach($arr_dokter as $k => $v) {
				$tpl->assignDynamic('row2',array(
					'VDOKTER'	=> $k,
					'VJML'		=> $v,
				));
				$tpl->parseConcatDynamic('row2');
			}

			$tpl->assign('VTOTAL_DOK',array_sum($arr_dokter));
		}
		//2) END Show data dokter
		
		if (!is_array($arr_jamin_hp)) {
			$tpl->assign(array(
				'row3'			=> '<tr><td align="center">Tidak ada data.</td></tr>',
				'row4'			=> '<tr><td align="center">Tidak ada data.</td></tr>',
				'row5'			=> '<tr><td align="center">Tidak ada data.</td></tr>',
				'row6'			=> '<tr><td align="center">Tidak ada data.</td></tr>',
				'row7'			=> '<tr><td align="center">Tidak ada data.</td></tr>',
				'row8'			=> '<tr><td align="center">Tidak ada data.</td></tr>',
			));
		} else {
			//3) BEGIN Show data rata-rata hp
			foreach($arr_jamin_hp as $k => $v) {
				$tpl->assignDynamic('row3',array(
					'VPENJAMIN'	=> $k,
					'VRATA2_HP'		=> ($v['jml'] !=0) ? round($v['hp']/$v['jml']) : 0, 
				));
				$tpl->parseConcatDynamic('row3');
			}
			//3) END Show data rata-rata hp
			
			//4) BEGIN Show data tagihan
			foreach($arr_jamin_hp as $k => $v) {
				$tpl->assignDynamic('row4',array(
					'VPENJAMIN'	=> $k,
					'VJML'			=> $v['jml'],
				));
				$tpl->parseConcatDynamic('row4');
			}
			//4) END Show data tagihan
			
			foreach($arr_jamin_hp as $k => $v) {
				//8) BEGIN Show data rata2 selisih
				$tpl->assignDynamic('row8',array(
					'VPENJAMIN'	=> $k,
					'VJML'			=> ($v['jml'] !=0) ? $this->format_money($base,$v['wajib_bayar']/$v['jml']) : 0,
				));
				$tpl->parseConcatDynamic('row8');
				//8) END Show data rata2 selisih
				
				//6) BEGIN Show data rata2 Total Tagihan
				$tpl->assignDynamic('row6',array(
					'VPENJAMIN'	=> $k,
					'VJML'			=> ($v['jml'] !=0) ? $this->format_money($base,$v['jml_tagihan']/$v['jml']) : 0,
				));
				$tpl->parseConcatDynamic('row6');
				//6) END Show data rata2 Total Tagihan
				
				//7) BEGIN Show data rata2 biaya ICU
				$tpl->assignDynamic('row7',array(
					'VPENJAMIN'	=> $k,
					'VJML'			=> ($v['jml'] !=0) ? $this->format_money($base,$v['jml_icu']/$v['jml']) : 0,
				));
				$tpl->parseConcatDynamic('row7');	
				//7) END Show data rata2 biaya ICU
				
				//5) BEGIN Show data rata2 dibayar
				$tpl->assignDynamic('row5',array(
					'VPENJAMIN'	=> $k,
					'VJML'			=> ($v['jml'] !=0) ? $this->format_money($base,$v['jml_dijamin']/$v['jml']) : 0,
				));
				$tpl->parseConcatDynamic('row5');
				//5) END Show data rata2 dibayar
			}
		}
		
		// $this->myprint_r($arr_jamin_hp);
		
		$tpl->assign(array(
			'TITLE'		      => $base->getLang('Laporan Bulanan Ruang ICU'),
			'VPERIOD'	      => $dp->monthname[$this->get_var('m1',date("m"))] . ' - ' . $y1,
			
			'VT_TOTAL_BILL' => $this->format_money($base,$vt_total_bill),
			'VT_DIJAMIN'    => $this->format_money($base,$vt_dijamin),
			'VT_WAJIB_BAYAR'=> $this->format_money($base,$vt_wajib_bayar),
			'VT_BIAYA_ICU'	=> $this->format_money($base,$vt_biaya_icu),
			
			'URL_XLS'	      => str_replace("&is_excel=t", "", $_SERVER["QUERY_STRING"])."&is_excel=t",
			'SID'			      => MYSID,
		));
		
		$this->tpl = $tpl;
	} /*}}}*/


	function sub_detail_sisapasien($base) /*{{{*/
	{
		$dp = new dateparse;
		$tpl = $base->_get_tpl("detail_sisapasien.html");		
		
		$tpl->defineDynamicBlock('row');
		
		$hcid = $this->get_var('hcid');
		$room_prefix = $this->get_var('room_prefix');
		$start = $this->get_var('start');
		$end = $this->get_var('end');
		$startX = dateparse::iddate2isodate($start);
		$endX = dateparse::iddate2isodate($end);
		
		$addSql1 = $addSql2 = "";
		if ($hcid != '' ) {
			$addSql1 .= " AND a.hcid IN ($hcid) ";
			$addSql2 .= " AND a.hcid IN ($hcid) ";
		}
		
		if ($room_prefix != '' ) {
			$addSql1 .= " AND a.room_prefix = '$room_prefix' ";
			$addSql2 .= " AND a.room_prefix = '$room_prefix' ";
		}
		
		$sql = "select get_name(bb.pid) nma_pasien, bb.pid, bb.no_reg, date(aa.tgl_masuk) as tgl_masuk,
								date(aa.tgl_keluar) as tgl_keluar, ((aa.exit_date - aa.start_date) + 1) as hp,
								aa.start_date, aa.exit_date,
								(cc.class_name||' - '||cc.room_prefix||' - '||cc.bed_prefix) as kamar,
								(case when (date(aa.tgl_keluar) - date(aa.tgl_masuk))= 0 then 1
										else (date(aa.tgl_keluar) - date(aa.tgl_masuk))
								end) as ld
						from (
				
								--untuk pasien yg belum pulang    
								SELECT a.regpid
										,(case when b.hbid_to is not null then date(b.exit_date)
												when date(a.reg_date) <= date('$start') then date('$start') 
												else date(a.reg_date) end) as start_date
										,(case when to_char(now(),'MM-YYYY')=to_char(date('$start'),'MM-YYYY') then date(now()) else date('$end') end) as exit_date
										,(case when b.hbid_to is not null then b.exit_date else a.reg_date end) as tgl_masuk, a.discharge_date as tgl_keluar
										,a.hcid,a.hbid
								FROM v_reg_bed_class_hrid a
										LEFT JOIN v_pbu_class_hrid b ON (a.regpid=b.regpid AND a.hbid=b.hbid_to::INTEGER)
								WHERE a.is_discharged='f'
										AND (CASE WHEN b.hbid_to is not null THEN date(b.exit_date) ELSE date(a.reg_date) END) <= date('$end')
										$addSql2
						) aa
								left join regpatient bb on (aa.regpid=bb.regpid)
								left join vhotel_allbed cc on (aa.hbid=cc.hbid)
						order by aa.tgl_masuk";
		
		// if ($_SESSION['userdata']->pid==1)$this->myprint_r($sql);
		
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF){
			$tpl->assign('row',"<tr><td colspan='7'>tidak ada data.</td></tr>");
		} else {
			$no = 1;
			$total_hp = $total_ld = 0;
			$total_in = $total_out = 0;
			while(!$rs->EOF){
				$tpl->assignDynamic('row',array(
					'VNO'		=> $no++,
					'VNAMA_PASIEN'	=> $rs->fields['nma_pasien'],
					'VRM'	=> $this->get_medical_record_id($rs->fields['pid']),
					'VNO_REG'	=> $rs->fields['no_reg'],
					'VKAMAR_AWAL'	=> $rs->fields['kamar'],
					'VTGL_MASUK'	=> $dp->iddate2isodate($rs->fields['tgl_masuk']),
					'VTGL_KELUAR'	=> ($rs->fields['tgl_keluar']!='') ? $dp->iddate2isodate($rs->fields['tgl_keluar']) : '',
					'VHP'	=> $rs->fields['hp'],
					'VLD'	=> $rs->fields['ld'],
				));
				$tpl->parseConcatDynamic('row');
					
				$total_in ++; 
				if($rs->fields['tgl_keluar']!='') $total_out ++;
				$total_hp += $rs->fields['hp'];
				$total_ld += $rs->fields['ld'];
				
				$rs->moveNext();
			}
		}
		
		if ($hcid !='') {
			$class_room = 'Kelas';
			$vclass_room = $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid=$hcid");
		} else {
			$class_room = 'Ruangan';
			$vclass_room = $room_prefix;
		}
		
		$tpl->assign(array(
			'CLASS_ROOM'	=> $class_room,
			'VCLASS_ROOM'	=> $vclass_room,
			'PERIODE'			=> 'Periode',
			'TGL1'				=> $startX,
			'TGL2'				=> $endX,
			'VTOTAL_IN'		=> $total_in,
			'VTOTAL_OUT'	=> $total_out,
			'VTOTAL_HP'		=> $total_hp,
			'VTOTAL_LD'		=> $total_ld,
		));
		
		$this->tpl = $tpl;
	} /*}}}*/


}
?>
