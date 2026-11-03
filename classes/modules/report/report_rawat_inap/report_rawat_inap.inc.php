<?php
/*
	* @author nur.ihsan@teramedik.com
	* @createtime 2024-03-18 08:30 AM
*/

loadClass('dateparse');
Class report_rawat_inap extends report
{
	var $tpl = "";
	var $modname = "Report Rawat Inap";
	var $errormsg="";

	function report_rawat_inap(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("report_rawat_inap: base class not loaded");

		$this->modules();

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("report_rawat_inap: no submenu '$submenu' function");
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
		else htmldie("report_rawat_inap: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	function sub_laporan_tagihan_pasien_dirawat($base) /*{{{*/
	{
		# if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$is_excel = $this->get_var('mode') == 'is_excel';
		$is_print = $this->get_var('mode') == 'is_print';
		if ($is_excel)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_tagihan_pasien_dirawat.xls');
			$tpl = $base->_get_tpl('laporan_tagihan_pasien_dirawat_prn.html');

			$filename   = $base->kcfg['basedir']."/images/style.css";
			$fd         = fopen ($filename, "r");
			$css        = fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS', $css);
			$this->no_format_money = true;

			$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
			$tpl->assign('XLSHIDE', '');
			$tpl->assign('XLSHIDE_2', '');
		} elseif ($is_print) {
			$tpl = $base->_get_tpl('laporan_tagihan_pasien_dirawat_prn.html');
		} else {
			$tpl = $base->_get_tpl('laporan_tagihan_pasien_dirawat.html');
		}

		$this->info_rs($base, $tpl);

		$header_excel = $this->temp_kop_excel($base);
    		$tpl->assign(array(
      			'header_excel' => ($is_excel) ? $header_excel : ''
    		));

		$dp = new DateParse;
		$tpl->defineDynamicBlock('row');
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$norm = trim($this->get_var('norm'));
		$pid = intval(preg_replace('/\D/', '', $norm));
		$nama = trim($this->get_var('nama'));
		$ifirm_id = $this->get_var('ifirm_id');
		$room = $this->get_var('room');

		$addSQL = "";

		if ($nama)
			$addSQL .= " AND d.name_real ILIKE '%$nama%'";

		if ($pid)
			$addSQL .= " AND d.pid = $pid";

		if ($room)
			$addSQL .= " AND c.room_prefix = '$room'";

		if ($ifirm_id)
			$addSQL .= " AND a.ifirm_id = $ifirm_id";

		$perhitungan_biaya_adm = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='perhitungan_biaya_adm'");
		switch ($perhitungan_biaya_adm) {
			case 'Persentasi':
				$admSQL = "SELECT ROUND((CASE
						WHEN ia.is_min='t' AND ia.persentasi * f.total_tagihan / 100 < ia.harga_min THEN harga_min
						WHEN ia.is_max='t' AND ia.persentasi * f.total_tagihan / 100 > ia.harga_max THEN harga_max
							ELSE ia.persentasi * f.total_tagihan / 100
					END)) AS administrasi
					FROM adm_firm_group_inap ia
					WHERE ia.fgid = COALESCE(a.fgid, 1)
						AND ia.periode_start <= now()
						AND ia.is_active ='t'
						AND ia.persentasi > 0 
					ORDER BY ia.periode_start DESC 
					LIMIT 1";
				break;
			case 'Perkelas':
				$admSQL = "SELECT ia.tarif_adm AS administrasi
					FROM adm_inap_tarif ia
					WHERE ia.fgid = COALESCE(a.fgid, 1) AND ia.hcid = get_effective_hcid(c.hcid, b.regpid)
						AND ia.periode_start <= now()
						AND ia.is_active ='t'
						AND ia.tarif_adm > 0 
					ORDER BY ia.periode_start DESC 
					LIMIT 1";
				break;
			default:
				die("INVALID 'perhitungan_biaya_adm' VALUE");
				break;
		}

		$sql = "SELECT b.regpid, COALESCE(a.ifirm_name, 'Umum') AS nama_penjamin, c.room_prefix, b.kode_reg||'#'||b.no_reg AS no_reg,
				format_rm(b.pid) AS norm, d.name_real, e.name_real AS nama_dokter, c.bed_prefix, c.class_name,
				now()::date - b.reg_date::date AS hari_rawat, f.total_tagihan, f.total_diskon, b.reg_date,
				g.total_deposit, h.total_plafon, i.administrasi,
				(f.total_tagihan + i.administrasi - f.total_diskon - g.total_deposit) AS sisa_tagihan
			FROM regpatient b
			-- LEFT JOIN insurance_firm a ON a.ifirm_id = b.ifirm_id
			LEFT JOIN LATERAL (
				SELECT aa.ifirm_id, aa.ifirm_name, aa.fgid
				FROM insurance_firm aa
				LEFT JOIN regpatient_insurance ab ON ab.regpid = b.regpid
				WHERE aa.ifirm_id = COALESCE(ab.ifirm_id, b.ifirm_id)
				ORDER BY ab.riid
				LIMIT 1
			) a ON TRUE
			INNER JOIN vhotel_allbed c ON b.current_bed_nr = c.hbid
			INNER JOIN person d ON b.pid = d.pid
			INNER JOIN person e ON b.doctor_id = e.pid
			LEFT JOIN LATERAL (
				SELECT COALESCE(SUM(fa.amount + fa.potongan), 0) AS total_tagihan,
					COALESCE(SUM(fa.potongan), 0) AS total_diskon
				FROM bill_patient_row fa
				WHERE fa.regpid = b.regpid AND fa.bphid NOT IN (24)
			) f ON TRUE
			LEFT JOIN LATERAL (
				SELECT COALESCE(SUM(ga.amount), 0) AS total_deposit
				FROM bill_patient_deposit ga
				WHERE ga.pid = b.pid AND ga.deposit_date >= b.reg_date
			) g ON TRUE
			LEFT JOIN LATERAL (
				SELECT ha.inacbg AS total_plafon
				FROM monitoring_biaya ha
				WHERE ha.regpid = b.regpid
				ORDER BY ha.create_time DESC
				LIMIT 1
			) h ON TRUE
			LEFT JOIN LATERAL (
				$admSQL
			) i ON TRUE
			WHERE b.reg_date::date BETWEEN '{$tgl1}'::date AND '{$tgl2}'::date
				AND b.is_inpatient IS TRUE
				AND b.is_discharged IS NOT TRUE
				{$addSQL}
			ORDER BY a.ifirm_name, c.room_prefix, b.reg_date";

    if(!empty($this->P))  
			$arr=$this->P;
    else if(!empty($this->Q)) 
			$arr=$this->Q;
    $base->kcfg['maxnum'] = 50;
    // add---------------
    $p = new TeraNavbar($base,'row');
    // $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($is_excel) {
      $rs = $base->dbquery($sql); //ngga ada paging
    } else {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
    }

    $l= "";
    $links = $p->getlinks("all","on");
    if(count($links) > 0) {
      for ($y = 0; $y < count($links); $y++) {
        $l .= $links[$y] ."&nbsp;&nbsp;"; 
      }
      $tpl->assign('PREVNEXT',$l);
    } else {
      $tpl->assign('PREVNEXT','');
    }

		if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="19">Data Tidak Ditemukan</td></tr>');

		$no = 1;
		$last = false;
		loadClass('modules.report');
		$rp = new report($base,'_dummy');
		while(!$rs->EOF || $last)
		{
			$vfirm = $vroom = $vtotal_firm = $vtotal_room = '';
			$curr_firm = $rs->fields['nama_penjamin'];
			$curr_room = $rs->fields['room_prefix'];
			if ($curr_room !== $last_room || $curr_firm !== $last_firm) {
				$no = 1;
				$vroom = '<tr><td class="label text-blue" colspan="14"><b>Unit: '.$curr_room.'</b></td></tr>';

				$vt_firm['BILLING'] 			+= $vt_room['BILLING'];
				$vt_firm['ADMIN'] 				+= $vt_room['ADMIN'];
				$vt_firm['DP'] 						+= $vt_room['DP'];
				$vt_firm['DISKON'] 				+= $vt_room['DISKON'];
				$vt_firm['PLAFOND'] 			+= $vt_room['PLAFOND'];
				$vt_firm['SISA_TAGIHAN'] 	+= $vt_room['SISA_TAGIHAN'];

				$vt_room['BILLING'] 			= $this->format_money($base, $vt_room['BILLING']);
				$vt_room['ADMIN'] 				= $this->format_money($base, $vt_room['ADMIN']);
				$vt_room['DP'] 						= $this->format_money($base, $vt_room['DP']);
				$vt_room['DISKON'] 				= $this->format_money($base, $vt_room['DISKON']);
				$vt_room['PLAFOND'] 			= $this->format_money($base, $vt_room['PLAFOND']);
				$vt_room['SISA_TAGIHAN'] 	= $this->format_money($base, $vt_room['SISA_TAGIHAN']);

				$vtotal_room = '<tr>
					<td class="label text-blue" align="right" colspan="8"><b>Total Unit: '.$last_room.'</b></td>
					<td class="label" align="right">'.$vt_room['BILLING'].'</td>
					<td class="label" align="right">'.$vt_room['ADMIN'].'</td>
					<td class="label" align="right">'.$vt_room['DP'].'</td>
					<td class="label" align="right">'.$vt_room['DISKON'].'</td>
					<td class="label" align="right">'.$vt_room['PLAFOND'].'</td>
					<td class="label" align="right">'.$vt_room['SISA_TAGIHAN'].'</td>
				</tr>';
				$vt_room = array(
					'BILLING' => 0,
					'ADMIN' => 0,
					'DP' => 0,
					'DISKON' => 0,
					'PLAFOND' => 0,
					'SISA_TAGIHAN' => 0,
				);
			}
			if ($curr_firm !== $last_firm) {
				$vfirm = '<tr><td class="label text-danger" colspan="14"><b>Penjamin: '.$curr_firm.'</b></td></tr>';

				$vt_firm['BILLING'] 			= $this->format_money($base, $vt_firm['BILLING']);
				$vt_firm['ADMIN'] 				= $this->format_money($base, $vt_firm['ADMIN']);
				$vt_firm['DP'] 						= $this->format_money($base, $vt_firm['DP']);
				$vt_firm['DISKON'] 				= $this->format_money($base, $vt_firm['DISKON']);
				$vt_firm['PLAFOND'] 			= $this->format_money($base, $vt_firm['PLAFOND']);
				$vt_firm['SISA_TAGIHAN'] 	= $this->format_money($base, $vt_firm['SISA_TAGIHAN']);

				$vtotal_firm = '<tr>
					<td class="label text-danger" align="right" colspan="8"><b>Total Penjamin: '.$last_firm.'</b></td>
					<td class="label" align="right">'.$vt_firm['BILLING'].'</td>
					<td class="label" align="right">'.$vt_firm['ADMIN'].'</td>
					<td class="label" align="right">'.$vt_firm['DP'].'</td>
					<td class="label" align="right">'.$vt_firm['DISKON'].'</td>
					<td class="label" align="right">'.$vt_firm['PLAFOND'].'</td>
					<td class="label" align="right">'.$vt_firm['SISA_TAGIHAN'].'</td>
				</tr>';
				$vt_firm = array(
					'BILLING' => 0,
					'ADMIN' => 0,
					'DP' => 0,
					'DISKON' => 0,
					'PLAFOND' => 0,
					'SISA_TAGIHAN' => 0,
				);
			}

			if (!$last) $lama_rawat = $rp->_hari_perawatan_pasien($base,'','','',$rs->fields['reg_date'],'now()',$rs->fields['regpid']);

			$tpl->assignDynamic('row', array(
				'VFIRM' => $last_row ? '' : $vfirm,
				'VROOM' => $last_row ? '' : $vroom,
				'VTOTAL_FIRM' => $last_firm == '' || $last_row ? '' : $vtotal_firm,
				'VTOTAL_ROOM' => $last_room == '' || $last_row ? '' : $vtotal_room,

				'VNO' => $no++,
				'VNOREG' => $rs->fields['no_reg'],
				'VMRN' => $rs->fields['norm'],
				'VNAMA' => $rs->fields['name_real'],
				'VDOKTER' => $rs->fields['nama_dokter'],
				'VNOBED' => $rs->fields['bed_prefix'],
				'VKELASRAWAT' => $rs->fields['class_name'],
				// 'VLAMARAWAT' => $rs->fields['hari_rawat'],
				'VLAMARAWAT' => $lama_rawat['hp'],
				'VTOTAL_BILLING' => $this->format_money($base, $rs->fields['total_tagihan']),
				'VADMIN' => $this->format_money($base, $rs->fields['administrasi']),
				'VDP' => $this->format_money($base, $rs->fields['total_deposit']),
				'VDISKON' => $this->format_money($base, $rs->fields['total_diskon']),
				'VPLAFOND' => $this->format_money($base, $rs->fields['total_plafond']),
				'VSISA_TAGIHAN' => $this->format_money($base, $rs->fields['sisa_tagihan']),
			));
			$vt_room['BILLING'] += $rs->fields['total_tagihan'];
			$vt_room['ADMIN'] += $rs->fields['administrasi'];
			$vt_room['DP'] += $rs->fields['total_deposit'];
			$vt_room['DISKON'] += $rs->fields['total_diskon'];
			$vt_room['PLAFOND'] += $rs->fields['total_plafond'];
			$vt_room['SISA_TAGIHAN'] += $rs->fields['sisa_tagihan'];
			if (!$last) $tpl->parseConcatDynamic('row');

			$last_firm = $curr_firm;
			$last_room = $curr_room;
			$rs->MoveNext();
			if ($rs->EOF && !$last) $last = true;
			else if ($rs->EOF) $last = false;
		}
		$tpl->assign(array(
			'VLAST_TOTAL_FIRM' => $rs->RecordCount() == 0 ? '' : $vtotal_firm,
			'VLAST_TOTAL_ROOM' => $rs->RecordCount() == 0 ? '' : $vtotal_room,
		));
		// myprint_r($tpl->_content['row']['INPUT']->_content);

		$sql = "SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
		$rspenjamin = $base->dbQuery($sql);
		$cbpenjamin = $rspenjamin->getMenu2('ifirm_id', $ifirm_id, true, 0, true, 'id="ifirm_id" class="textbox"');

		$sql = "SELECT DISTINCT room_prefix FROM hotel_room ORDER BY room_prefix";
		$rsroom = $base->dbQuery($sql);
		$cbroom = $rsroom->getMenu2('room', $room, true, 0, true, 'id="room" class="textbox"');

		$this->_infors($base, $tpl);
		$tpl->assign(array(
			'TITLE' => $base->getlang('Laporan Tagihan Pasien Masih Dirawat'),
			'tgl1'	=> $tgl1,
			'tgl2'	=> $tgl2,
			'nama'	=> $nama,
			'norm'	=> $norm,
			'CBFIRM' => $cbpenjamin,
			'CBROOM' => $cbroom,
			'vuser' => $this->S['userdata']->real_name,
			'timestamp' => date('d-m-Y H:i:s'),
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_report_monitoring_igd ($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('report_monitoring_igd.html');
		$dp = new dateparse;
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$norm = trim($this->get_var('norm'));
		$pid = intval(preg_replace('/\D/', '', $norm));
		$nama = trim($this->get_var('nama'));
		$ifirm_id = intval($this->get_var('ifirm_id'));


		set_time_limit(0);
		$sql = "set statement_timeout=0";
		$base->dbquery($sql);

		//B: use_db_mirror
		$this->_check_use_db_mirror($base);
		if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
		$base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

		$base->dbQuery("set statement_timeout=0"); // no timeout
		$base->dbQuery("set work_mem to '1GB'"); // set work memory
		}
		//E: use_db_mirror

		$is_excel = $this->get_var('mode') == 'is_excel';
		$doTampil = $this->get_var('tampil_button');

		$tpl->defineDynamicBlock(array('row'));

		if ($is_excel)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_monitoring_igd.xls');
			$tpl = $base->_get_tpl('report_monitoring_igd_exc.html');

			$filename   = $base->kcfg['basedir']."/images/style.css";
			$fd         = fopen ($filename, "r");
			$css        = fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS', $css);
			$this->no_format_money = true;

			$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
			$tpl->assign('XLSHIDE', '');
			$tpl->assign('XLSHIDE_2', '');

			$this->no_format_money = true;
		} elseif ($is_print) {
			$tpl = $base->_get_tpl('report_monitoring_igd_exc.html');
		}

		$sql_firm = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
		$rs_firm = $base->dbQuery($sql_firm);
		$cb_firm = $rs_firm->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"');

		$tpl->assign(array(
			'TITLE' => 'Report Monitoring IGD',
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'norm' => $norm,
			'nama' => $nama,
			'CBFIRM' => $cb_firm,
		));

		$addSQL = " AND date(a.reg_date) BETWEEN date('$tgl1') AND date('$tgl2')";

		if ($pid) $addSQL .= " AND a.pid = $pid";
		if ($nama) $addSQL .= " AND b.name_real ILIKE '%$nama%'";
		if ($ifirm_id == -1) $addSQL .= " AND a.ifirm_id IS NULL";
		if ($ifirm_id > 0) $addSQL .= " AND a.ifirm_id = $ifirm_id";

		$sql = "SELECT a.regpid, b.pid, a.no_reg, b.name_real, format_rm(b.pid) AS norm, c.ifirm_id, COALESCE(c.ifirm_name, 'UMUM') AS ifirm_name,
				a.reg_date::timestamp(0), NULL AS triage_date, NULL AS kriteria_triage, NULL AS assesment_date, d.order_date::timestamp(0) AS lab_order_date,
				MAX(f.confirm_date)::timestamp(0) AS lab_acc_upj_date, d.tgl_konfirm::timestamp(0) AS lab_confirm_date, d.finish_date::timestamp(0) AS lab_finish_date,
				g.tgl_order::timestamp(0) AS rad_order_date, MAX(i.confirm_date)::timestamp(0) AS rad_acc_upj_date, g.tgl_konfirm::timestamp(0) AS rad_confirm_date,
				g.tgl_selesai::timestamp(0) AS rad_finish_date, j.tanggal::timestamp(0) AS resep_order_date, k.tanggal::timestamp(0) AS resep_finish_date,
				NULL AS pengantar_pulang_date, m.reg_date::timestamp(0) AS ranap_date, n.room_prefix AS ranap_room, a.discharge_date::timestamp(0),
				l.name_real AS dpjp_igd, o.name_real AS dpjp_ranap
			FROM regpatient a
			INNER JOIN person b ON a.pid = b.pid
			LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id
			LEFT JOIN laboratory_order_chem d ON a.regpid = d.regpid
			LEFT JOIN laboratory_order_chem da ON a.regpid = da.regpid AND d.locid > da.locid
			LEFT JOIN laboratory_order_chem_detail e ON d.locid = e.locid
			LEFT JOIN bill_patient_row f ON e.lodid = f.bill_id AND f.bphid = 4
			LEFT JOIN radiologi_order_mst g ON a.regpid = g.regpid
			LEFT JOIN radiologi_order_mst ga ON a.regpid = ga.regpid AND g.romid > ga.romid
			LEFT JOIN radiologi_order h ON g.romid = h.romid
			LEFT JOIN bill_patient_row i ON h.romid = i.bill_id AND f.bphid = 5
			LEFT JOIN transaksi_daily j ON a.regpid = j.noreg
			LEFT JOIN transaksi_daily ja ON a.regpid = ja.noreg AND j.kode_trans > ja.kode_trans
			LEFT JOIN transaksi k ON j.kode_trans = k.kode_trans_daily
			LEFT JOIN person l ON a.doctor_id = l.pid
			LEFT JOIN regpatient m ON a.regpid = m.referral_registration
			LEFT JOIN vhotel_allbed n ON m.current_bed_nr = n.hbid
			LEFT JOIN person o ON m.doctor_id = o.pid
			WHERE 1=1
				AND a.current_dept_nr = 18
				$addSQL
			GROUP BY a.regpid, b.pid, c.ifirm_id, d.locid, g.romid, j.kode_trans, k.kode_trans, l.pid, m.regpid, n.room_prefix, o.pid
			HAVING 1=1
				AND count(da.locid) < 1
				AND count(ga.romid) < 1
				AND count(ja.kode_trans) < 1";


		if ($is_excel) {
			$rs = $base->dbQuery($sql);
			$no = 1; // nomor urut tetap dimulai dari 1 saat Excel
		} else {
			$p = New TeraNavbar($base, 'row');
			$maxnum = $base->kcfg['maxnum'];
			$p->show_page_num = false;
			$rs = $p->Execute($sql, $maxnum, $maxnum);

			$page = $this->get_var('row', 0, 'int'); 
			$offset = $page  * $maxnum; 
			$no = $offset + 1;

			$l = "";
			$links = $p->getlinks("all","on");
			if (count($links) > 0) {
				for ($y = 0; $y < count($links); $y++) $l .= $links[$y] ."&nbsp;&nbsp;";
				$tpl->assign('PREVNEXT', $l);
			} else $tpl->assign('PREVNEXT','');
		}
		
		$tpl->defineDynamicBlock(array('row'));


		while (!$rs->EOF) {
			if ($rs->fields['ifirm_id'] == '') {
				$rs->fields['lab_acc_upj_date'] = '';
				$rs->fields['rad_acc_upj_date'] = '';
			}

			$pemisahan = array(
				'reg_date', 'triage_date', 'assesment_date',
				'lab_order_date', 'lab_acc_upj_date', 'lab_confirm_date', 'lab_finish_date',
				'rad_order_date', 'rad_acc_upj_date', 'rad_confirm_date', 'rad_finish_date',
				'resep_order_date', 'resep_finish_date',
				'pengantar_pulang_date', 'ranap_date', 'discharge_date',
			);
			foreach($pemisahan as $field) {
				$rs->fields[str_replace('date', 'time', $field)] = '';
				if ($rs->fields[$field] != '') {
					$rs->fields[str_replace('date', 'time', $field)] = date('H:i', strtotime($rs->fields[$field]));
					$rs->fields[$field] = date('Y-m-d', strtotime($rs->fields[$field]));
				}
			}

			$tpl->assignDynamic('row', $rs->fields);
			$tpl->assignDynamic('row', array(
				'no' => $no++,
			));
			$tpl->parseConcatDynamic('row');

			$rs->moveNext();
		}


		if($this->use_db_mirror == 't') {
			$base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
			$base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
			$base->db = $db; // kembalikan variabel $base->db ke state awal
		}

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_laporan_visite_dokter_ranap ($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'), 'txt');
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'), 'txt');
		$norm = trim($this->get_var('norm', '', 'txt'));
		$pid = intval(preg_replace('/\D/', '', $norm));
		$noreg = trim($this->get_var('noreg', '', 'txt'));
		$nama = trim($this->get_var('nama', '', 'txt'));
		$mode = $this->get_var('mode', '', 'txt');
		$is_print = $mode == 'is_print';
		$is_excel = $mode == 'is_excel';
		$is_excel_light = $mode == 'is_excel_light';
		$is_dokter_umum = $this->get_var('is_dokter_umum', 't', 'txt') == 't';

    if ($is_excel)
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=laporan_visite_dokter_ranap.xls');
      $tpl = $base->_get_tpl('laporan_visite_dokter_ranap_excel.html');
			$this->no_format_money = true;
    } else {
			$tpl = $base->_get_tpl('laporan_visite_dokter_ranap.html');
		}

		$ifirm_id = $this->get_var('ifirm_id', 0, 'int');
		$sql = "SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
		$rspenjamin = $base->dbQuery($sql);
		$cbpenjamin = $rspenjamin->getMenu2('ifirm_id', $ifirm_id, true, 0, true, 'id="ifirm_id" class="textbox"');

		$tpl->assign(array(
			'TITLE' => $base->getLang('Laporan Visite Dokter'),
			'mod' => $this->get_var('mod', '', 'txt'),
			'mode' => $this->get_var('mode', '', 'txt'),
			'CBPENJAMIN' => $cbpenjamin,
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'norm' => $norm,
			'nama' => $nama,
			'noreg' => $noreg,
			'DISP_INC' => ($is_excel_light) ? 'hidden' : '',
			'is_dokter_umum' => $is_dokter_umum ? 't' : 'f',
		));

		$addSQL = "";

		if (!empty($pid)) {
			$addSQL .= " AND a.pid = {$pid}";
		}

		if (!empty($noreg)) {
			$addSQL .= " AND a.no_reg = '{$noreg}'";
		}

		if (!empty($nama)) {
			$addSQL .= " AND ab.name_real ILIKE '%{$nama}%'";
		}

		if (!empty($ifirm_id)) {
			$addSQL .= " AND a.ifirm_id = {$ifirm_id}";
		}

		$addJOINttid .= " AND c.ttid ".($is_dokter_umum ? '' : 'NOT')." IN (1)";

		$rs_tgl = $base->dbQuery("SELECT date(tgl) AS tgl FROM generate_series(date('$tgl1'), date('$tgl2'), '1 day') tgl");

		$sql = "SELECT format_rm(a.pid) AS norm, a.regpid, a.no_reg, COALESCE(af.ifirm_name, 'Pribadi') AS ifirm_name,
				to_char(a.reg_date, 'DD-MM-YYYY') AS reg_date, to_char(a.discharge_date, 'DD-MM-YYYY') AS discharge_date,
				ab.name_real AS nama_pasien, ac.room_prefix, DENSE_RANK() OVER (ORDER BY a.regpid) AS regpid_rank,
				array_to_json(array_remove(array_agg(ad ORDER BY ad.kdid), NULL)) AS soap, ae.name_real AS nama_dokter
			FROM regpatient a
			LEFT JOIN kunjungan_dokter b ON a.regpid = b.regpid AND date(b.tgl_kunjungan) BETWEEN date('$tgl1') AND date('$tgl2')
			LEFT JOIN person c ON b.pid = c.pid {$addJOINttid}
			INNER JOIN person ab ON a.pid = ab.pid
			INNER JOIN vhotel_allbed ac ON a.current_bed_nr = ac.hbid
			INNER JOIN LATERAL (
				SELECT b.kdid, date(b.tgl_kunjungan) AS tgl_kunjungan_raw, to_char(b.tgl_kunjungan, 'DD-MM-YYYY') AS tgl_kunjungan,
					to_char(b.tgl_kunjungan, 'HH24:MI') AS jam_kunjungan, c.name_real AS nama_dokter
				WHERE 1=1 {$addJOINttid}
			) ad ON TRUE
			INNER JOIN person ae ON a.doctor_id = ae.pid
			LEFT JOIN insurance_firm af ON a.ifirm_id = af.ifirm_id
			WHERE 1=1
				AND a.is_inpatient IS TRUE
				AND date(a.reg_date) <= date('$tgl2')
				AND date(COALESCE(a.discharge_date, now())) >= date('$tgl1')
				{$addSQL}
			GROUP BY a.regpid, ab.pid, ac.room_prefix, ae.pid, af.ifirm_id";

		$p = New TeraNavbar($base, 'row');
		$maxnum = $base->kcfg['maxnum'];
		$p->show_page_num = false; // ngga ada paging

		if ($is_excel || $is_print || $is_excel_light) $rs = $base->dbQuery($sql);
		else $rs = $p->Execute($sql, $maxnum, $maxnum);

		// $rs = $p->Execute($sql, $maxnum, $maxnum);

		$l = "";
		$links = $p->getlinks("all","on");
		for ($y = 0; $y < count($links); $y++) $l .= $links[$y] ."&nbsp;&nbsp;";
		$tpl->assign('PREVNEXT', $l);

		$tpl->defineDynamicBlock(array('row', 'bln', 'tgl', 'inc'));

		if ($rs_tgl->EOF) {
			$tpl->assign('tgl', '<tr><th>Pastikan periode diinput dengan benar...</th></tr>');
		}

		$arr_tgl = [];
		$periode = [];
		while(!$rs_tgl->EOF) {
			$tmp = strtotime($rs_tgl->fields['tgl']);
			$bln = date('F Y', $tmp);
			$tgl = date('j', $tmp);
			$arr_tgl[$bln][] = $tgl;
			$periode[] = $rs_tgl->fields['tgl'];
			$rs_tgl->moveNext();
		}

		$c = 0;
		$times = ($is_excel || $is_excel_light) ? 3 : 1;
		foreach($arr_tgl as $bln => $tmp) {
			$tpl->assignDynamic('bln', array(
				'cols' => count($tmp) * $times,
				'bln' => $bln,
			));
			$tpl->parseConcatDynamic('bln');
			foreach($tmp as $tgl) {
				if ($is_excel_light) {
					foreach (['Tanggal', 'Jam', 'Dokter'] as $tl) {
						$tgl_txt = "{$tgl} {$bln} | {$tl}";
						$tpl->assignDynamic('tgl', array( 'tgl' => $tgl_txt ));
						$tpl->parseConcatDynamic('tgl');
					}
				} else {
					$tpl->assignDynamic('tgl', array( 'tgl' => $tgl ));
					$tpl->parseConcatDynamic('tgl');
				}
				$c++;
			}
		}

		for ($i = 1; $i <= ($c*$times)+9; $i++) {
			$tpl->assignDynamic('inc', array( 'inc' => $this::romanNumerals($i) ));
			$tpl->parseConcatDynamic('inc');
		}

		if ($rs->EOF) {
			$tpl->assign('row', '<tr><td align="center" colspan="99">Tidak ada data ditemukan...</td></tr>');
		}

		$no = 1;
		$kosong = '<td></td>';
		$berisi = '<td align="center">
			<p>{nama_dokter}</p>
			<p>{jam_kunjungan}</p>
			<p>{tgl}</p>
		</td>';
		if ($is_excel || $is_excel_light) {
			$kosong = '<td></td><td></td><td></td>';
			$berisi = '<td>{tgl}</td>
				<td align="center">{jam_kunjungan}</td>
				<td align="center">{nama_dokter}</td>';
		}

		while(!$rs->EOF) {
			$kdid = json_decode($rs->fields['soap'], true);
			$data = NULL;
			foreach ($kdid as $soap) {
				$data[$soap['tgl_kunjungan_raw']][] = $soap;
			}

			$html = [];
			$max_rows = 1;
			foreach ($periode as $tgl) {
				$row = 0;
				foreach ((array) $data[$tgl] as $k => $soap) {
					$html[$row][$tgl] = strtr($berisi, array(
						'{nama_dokter}' => $soap['nama_dokter'],
						'{jam_kunjungan}' => $soap['jam_kunjungan'],
						'{tgl}' => $soap['tgl_kunjungan'],
					));
					$row++;
				}
				if ($row > $max_rows) $max_rows = $row;
			}

			$more = '';
			for ($i = 0; $i < $max_rows; $i++) {
				foreach ($periode as $tgl) {
					if (!$html[$i][$tgl]) $html[$i][$tgl] = $kosong;
				}
				$res = implode($html[$i], '');
				if ($i == 0 || $is_excel_light) $fill = $res;
				else $more .= '<tr>'.$res.'</tr>';

				$rs->fields['fill'] = $fill;
				$rs->fields['more'] = $more;
				$rs->fields['cols'] = ($is_excel_light) ? 1 : $max_rows;

				$tpl->assignDynamic('row', $rs->fields);
				if ($is_excel_light) $tpl->parseConcatDynamic('row');
			}

			if (!$is_excel_light) $tpl->parseConcatDynamic('row');

			$rs->moveNext();
		}

		if ($is_excel_light) {
			header('Content-Type: application/json');
			echo json_encode($tpl->parsedPage());
			die();
		}

		$this->tpl = $tpl;
	} /*}}}*/

	static function romanNumerals($num)/*{{{*/ 
	{
		$n = intval($num);
		$res = '';
		/*** roman_numerals array  ***/
		$roman_numerals = array(
			'M'  => 1000,
			'CM' => 900,
			'D'  => 500,
			'CD' => 400,
			'C'  => 100,
			'XC' => 90,
			'L'  => 50,
			'XL' => 40,
			'X'  => 10,
			'IX' => 9,
			'V'  => 5,
			'IV' => 4,
			'I'  => 1
		);

		foreach ($roman_numerals as $roman => $number) 
		{
			/*** divide to get  matches ***/
			$matches = intval($n / $number);
			/*** assign the roman char * $matches ***/
			$res .= str_repeat($roman, $matches);
			/*** substract from the number ***/
			$n = $n % $number;
		}

		/*** return the res ***/
		return $res;
	}/*}}}*/

}

?>
