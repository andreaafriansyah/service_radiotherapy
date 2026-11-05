<?php
/**
 * @author  Sarkodan  <developer@gmail.com>
*/
loadClass('dateparse');
class report_jangmed extends report
{
	var $tpl = "";
	var $modname = "Report Penunjang Medis";
	var $errormsg="";
	
	var $arr_jangmed = array(
														15 => 'Laboratorium',
														16 => 'Radiology',
														23 => 'Fisioterapy',
														27 => 'MCU'
													);

	//parameter 'base' is a caller class that extends base class
	function report_jangmed(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("report_jangmed: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report_jangmed: no submenu '$submenu' function");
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
	
	function sub_report_jangmed($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('report_jangmed.html');
		
		$did = $this->get_var('did');
		
		$sql = "SELECT 'Laboratorium' AS jangmed,15 AS did
						UNION SELECT 'Radiologi' AS jangmed,16 AS did
						UNION SELECT 'Fisioterapy' AS jangmed,23 AS did
						UNION SELECT 'MCU' AS jangmed,27 AS did
						ORDER BY did";
		$rsj = $base->dbQuery($sql);
		$cbj = $rsj->GetMenu2('did',$did,false,false,0,'');
		
		$dt = $this->fill_date_options($base,$tpl);
		
		$tpl->assign(array(
			'JANGMED_TYPE'	=> $cbj,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_gen_report_jangmed($base)/*{{{*/
	{
		#$base->db->debug = true;
		$did = $this->get_var('did');
		
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=report_'.$this->arr_jangmed[$did].'.xls');
		$tpl=$base->_get_tpl('report_jangmed_'.$did.'.html');
		$tpl->defineDynamicBlock('row');
		
		$dt = $this->fill_date_options($base,$tpl);
		
		$sqlr = array();
		$sqlr[15] = "SELECT DATE(a.order_date) AS date
												 ,(CASE WHEN b.pid=0 THEN b.nama_bebas  ELSE c.name_real END) AS name_real
												 ,format_rm(b.pid) AS mrn,f.lpname AS treatment
												 ,CASE WHEN b.is_inpatient='t' THEN 'IP'
												 ELSE 'OP' END AS regtype
									FROM   lab_order_chem a, regpatient b, person c, lab_order_chem_detail d, lab_test_param e, lab_param f
									WHERE  a.regpid=b.regpid AND b.pid=c.pid AND a.locid=d.locid AND d.ltpid=e.ltpid AND f.lpid=e.lpid
												 AND DATE(a.order_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
												 AND a.is_valid='t'
									ORDER BY a.order_date;";
		$sqlr[16] = "SELECT DATE(a.tgl_order) AS date
											 ,(CASE WHEN b.pid=0 THEN b.nama_bebas||'(OTC)' ELSE c.name_real END) AS name_real
											 ,format_rm(b.pid) AS mrn,e.jenis_periksa AS treatment
											 ,CASE WHEN b.is_inpatient='t' THEN 'IP'
											 ELSE 'OP' END AS regtype
								FROM   radiologi_order_mst a, regpatient b, person c, radiologi_order d, radiologi_setup e
								WHERE  a.regpid=b.regpid AND b.pid=c.pid AND d.romid=a.romid AND e.rsid=d.rsid
											 AND DATE(a.tgl_order) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
											 AND a.is_valid='t'
								ORDER BY a.tgl_order
								";
		$sqlr[23] = "SELECT DATE(a.tgl_tindakan) AS date
												 ,(CASE WHEN b.pid=0 THEN b.nama_bebas||'(OTC)' ELSE c.name_real END) AS name_real
												 ,format_rm(b.pid) AS mrn,d.tdkname AS treatment
												 ,CASE WHEN b.is_inpatient='t' THEN 'IP'
												 ELSE 'OP' END AS regtype
									FROM   patient_tindakan a, regpatient b, person c, poly_tdk_list d
									WHERE  a.regpid=b.regpid AND b.pid=c.pid AND a.ptiid=d.ptiid
												 AND d.ptsid=30
												 AND DATE(a.tgl_tindakan) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
									ORDER BY a.tgl_tindakan";
		$sqlr[27] = "SELECT  DATE(a.reg_date) AS date
												 ,(CASE WHEN a.pid=0 THEN a.nama_bebas||'(OTC)' ELSE b.name_real END) AS name_real
												 ,format_rm(a.pid) AS mrn, d.paket_name AS paket_name
												 ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.ifirm_id) AS ifirm_name
									FROM   regpatient a, person b, mcu_pasien c, mcu_paket d
									WHERE  a.pid=b.pid AND c.regpid=a.regpid AND d.mpid=c.mpid
												 --AND a.ifirm_id IS NOT NULL
												 AND a.current_dept_nr=27
												 AND DATE(a.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
									ORDER BY c.mpaid";
		
		$rs  = $base->dbQuery($sqlr[$did]);
		
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="6">No Data Found</td></tr>');
		}
		
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'NO'					=> $no,
				'DATE'				=> $rs->fields['date'],
				'NAME_REAL'		=> $rs->fields['name_real'],
				'MRN'					=> $rs->fields['mrn'],
				'TREATMENT'		=> $rs->fields['treatment'],
				'REGTYPE'			=> $rs->fields['regtype'],
				'PAKET_NAME'	=> $rs->fields['paket_name'],
				'IFIRM_NAME'	=> $rs->fields['ifirm_name'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
									
		$this->tpl = $tpl;	
		
	}/*}}}*/
	
	/*	fungsi 			: sub_report_jangmed_list
	 *	author 			: dadan <developer7@gmail.com>
	 *	create_date : 2008-04-22
	 */
	function sub_report_jangmed_list($base) /*{{{*/
	{
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_unbill.xls');
			$tpl=$base->_get_tpl('report_jangmed_excel.html');
		}
		else
			$tpl=$base->_get_tpl('report_jangmed.html');
			
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);			
		
		
		
		$this->tpl = $tpl;
	}/*}}}*/

  function sub_report_konfirmasi_penunjang($base) /*{{{*/
  {
		$is_excel = $this->get_var('mode') == 'is_excel';
		$is_print = $this->get_var('mode') == 'is_print';
		$is_bpjs = $this->get_var('is_bpjs');
		if ($is_excel)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_konfirmasi_penunjang_'.($is_bpjs ? 'bpjs' : 'jaminan').'.xls');
			$tpl = $base->_get_tpl('report_konfirmasi_penunjang_prn.html');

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
			$tpl = $base->_get_tpl('report_konfirmasi_penunjang_prn.html');
		} else {
			$tpl = $base->_get_tpl('report_konfirmasi_penunjang.html');
		}

		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$ifirm_id = $this->get_var('ifirm_id');
		$did = $this->get_var('did');
		$is_inpatient = $this->get_var('is_inpatient');
		$norm = preg_replace('/\D/', '', $this->get_var('norm'));
		$noreg = $this->get_var('noreg');
		$nama = $this->get_var('nama');
		$no_sep = $this->get_var('no_sep');

		$header_excel = $this->temp_kop_excel($base);
                $header_print = $this->temp_kop_surat($base);
                $tpl->assign(array(
                        'header_excel' => ($is_excel) ? $header_excel : '',
                        'header_print' => ($is_print) ?  $header_print : '',
			'PERIODE' => 'Periode: '.$tgl1.' s/d '.$tgl2,
                ));

		if (empty($is_bpjs)) {
			die('ERROR: parameter is_bpjs is empty!');
		}

		$addSQL = $addJOIN = $addFILTER = "";

		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_new'");
		if ($is_bpjs == 't'){
			$addFILTER .= $addSQL .= " AND COALESCE(dd.ifirm_id, 0) IN ($ifirm_bpjs)";
			$tableDiagnosa = "patient_icd_eklaim";
		}else{
			$addFILTER .= $addSQL .= " AND COALESCE(dd.ifirm_id, 0) NOT IN (0, $ifirm_bpjs)";
			$tableDiagnosa = "patient_icd";
		}

		if ($did != '') $addSQL .= " AND aa.did = $did";
		if ($ifirm_id != '') $addSQL .= " AND dd.ifirm_id = $ifirm_id";
		if ($is_inpatient != '') $addSQL .= " AND dd.is_inpatient = '$is_inpatient'";
		if ($norm != '') $addSQL .= " AND dd.pid = $norm";
		if ($noreg != '') $addSQL .= " AND dd.no_reg = '$noreg'";
		if ($nama != '') $addSQL .= " AND ee.name_real ILIKE '%$nama%'";
		if ($no_sep != '') $addSQL .= " AND dd.no_sep = '$no_sep'";

		$sql_j = "SELECT dd.ifirm_name, dd.ifirm_id FROM insurance_firm dd WHERE dd.is_penjamin = 't' $addFILTER ORDER BY dd.ifirm_name";
		$rj = $base->dbquery($sql_j);
		$penjamin = $rj->GetMenu2('ifirm_id', $ifirm_id, true, false, 0, "class='textboxt' id='ifirm_id'");

		$sql_i = "SELECT '[ALL]', '' UNION ALL
			SELECT 'Rawat Jalan', 'f' UNION ALL
			SELECT 'Rawat Inap', 't'";
		$rs_i = $base->dbquery($sql_i);
		$cb_i = $rs_i->GetMenu2('is_inpatient', $is_inpatient, false, false, 0, "class='textboxt' id='is_inpatient'");

		$sql_p = "SELECT UPPER(aa.name_short) AS penunjang, aa.did
			FROM (
				/* SELECT 'Konsultasi Gizi' AS name_short, 61 AS did UNION ALL */
				SELECT 'Laboratorium' AS name_short, 15 AS did UNION ALL
				SELECT 'Radiologi' AS name_short, 16 AS did UNION ALL
				SELECT 'Rehab Medik' AS name_short, 23 AS did UNION ALL
				SELECT 'Hemodialisa' AS name_short, 81 AS did
			) aa
			ORDER BY penunjang";
		$rs_p  = $base->dbQuery($sql_p);
		$penunjang = $rs_p->GetMenu2('did', $did, true, false, 0, "class='textbox' id='did'");

		$tpl->assign(array(
			'TITLE' => 'Laporan Konfirmasi Penunjang Medis '.($is_bpjs ? 'BPJS' : 'Jaminan'),
			'is_bpjs' => $is_bpjs,
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'VPENJAMIN' => $penjamin,
			'VIS_INPATIENT' => $cb_i,
			'VPENUNJANG' => $penunjang,
			'norm' => $this->get_var('norm'),
			'noreg' => $noreg,
			'nama' => $nama,
			'no_sep' => $no_sep,

			'mod' => $this->get_var('mod'),
		));

		$pid_autocharge_upj = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_autocharge_upj'");
    $sql = "SELECT aa.order_id, aa.bill_id, aa.regpid, (cc.amount + cc.potongan) AS nominal,
				SUM(cc.amount + cc.potongan) OVER (PARTITION BY aa.order_id, aa.did) AS total_nominal,
				dd.reg_date, dd.no_reg, dd.is_inpatient, dd.pid, format_rm(dd.pid) AS norm, ee.name_real AS nama_pasien,
				STRING_AGG(DISTINCT ll.kode|| ' - '||ll.nama,',' ORDER BY ll.kode|| ' - '||ll.nama) AS diagnosa,
				dd.no_sep, ff.ifirm_name, bb.name_formal, aa.bill_name, cc.amount, cc.potongan, (cc.amount + cc.potongan) AS nominal,
				cc.confirm_pid, gg.name_real AS confirm_user, cc.confirm_date, cc.is_dijamin AS is_dijamin_bill, hh.name_formal AS kunjungan
			FROM (
				SELECT a.locid AS order_id, a.regpid, 15 AS did, a.order_date AS tgl_tindakan, b.lpid AS base_id, b.lodid AS bill_id,
					c.lpname AS bill_name, a.hcid, 0 AS tarif_id,a.order_note AS notes
				FROM laboratory_order_chem a
				LEFT JOIN laboratory_order_chem_detail b ON a.locid = b.locid AND b.id_parent = 1 AND b.is_bill IS TRUE
				LEFT JOIN laboratory_param c ON b.lpid = c.lpid
				WHERE date(a.order_date) BETWEEN '{$tgl1}' AND '{$tgl2}'
				UNION ALL
				SELECT a.romid AS order_id, a.regpid, 16 AS did, a.tgl_order AS tgl_tindakan, b.rsid AS base_id, b.roid AS bill_id, 
					c.jenis_periksa AS bill_name, b.hcid, 0 AS tarif_id,a.notes AS notes
				FROM radiologi_order_mst a
				INNER JOIN radiologi_order b ON a.romid = b.romid 
				LEFT JOIN radiologi_setup c ON b.rsid = c.rsid
				WHERE date(a.tgl_order) BETWEEN '{$tgl1}' AND '{$tgl2}'
				UNION ALL
				SELECT a.jmid AS order_id, a.regpid, 23 AS did, a.tgl_tindakan AS tgl_tindakan, b.ptiid AS base_id, a.ptid AS bill_id, 
					b.tdkname AS bill_name, c.hcid, c.pttid AS tarif_id,d.notes AS notes
				FROM rehab_medik_tindakan_list a
				LEFT JOIN poly_tdk_list b ON a.ptiid = b.ptiid 
				LEFT JOIN poly_tdk_tarif c ON a.pttid = c.pttid
				LEFT JOIN jangmed_order d ON (a.jmid = d.jmid)
				WHERE date(a.tgl_tindakan) BETWEEN '{$tgl1}' AND '{$tgl2}'
				UNION ALL
				SELECT a.jmid AS order_id, a.regpid, 81 AS did, a.tgl_tindakan AS tgl_tindakan, b.ptiid AS base_id, a.ptid AS bill_id, 
					b.tdkname AS bill_name, c.hcid, c.pttid AS tarif_id,d.notes AS notes
				FROM hemodialisa_tindakan_list a
				LEFT JOIN poly_tdk_list b ON a.ptiid = b.ptiid
				LEFT JOIN poly_tdk_tarif c ON a.pttid = c.pttid
				LEFT JOIN jangmed_order d ON(a.jmid = d.jmid)
				WHERE date(a.tgl_tindakan) BETWEEN '{$tgl1}' AND '{$tgl2}'
				UNION ALL
				SELECT NULL AS order_id, a.regpid, a.did, a.tgl_tindakan AS tgl_tindakan, b.ptiid AS base_id, a.ptid AS bill_id, 
					b.tdkname AS bill_name, c.hcid, c.pttid AS tarif_id, NULL AS notes
				FROM patient_tindakan a
				LEFT JOIN poly_tdk_list b ON a.ptiid = b.ptiid
				LEFT JOIN poly_tdk_tarif c ON a.pttid = c.pttid
				WHERE date(a.tgl_tindakan) BETWEEN '{$tgl1}' AND '{$tgl2}'
					AND a.did IN (SELECT did FROM department WHERE dept_type = '1' AND is_dept_list = '3')
				UNION ALL
				SELECT a.bdid AS order_id, a.regpid, 46 AS did, a.tgl_order, NULL AS base_id, NULL AS bill_id,
					a.jenis_darah AS bill_name, NULL AS hcid, NULL AS tarif_id,
					COALESCE(a.keterangan,'')||' <br> Transfusi ke : '||COALESCE(a.transfusi_ke,'') AS notes
				FROM bank_darah_order a 
				WHERE DATE(a.tgl_order) BETWEEN '{$tgl1}' AND '{$tgl2}'
			) aa
			INNER JOIN regpatient dd ON aa.regpid = dd.regpid
			INNER JOIN person ee ON dd.pid = ee.pid
			LEFT JOIN department bb ON aa.did = bb.did
			LEFT JOIN bill_patient_row cc ON aa.bill_id = cc.bill_id 
				AND cc.bphid = (CASE WHEN aa.did = 15 THEN 4 -- LAB
					WHEN aa.did = 16 THEN 5 -- RAD
					WHEN aa.did = 23 THEN 48 -- REHAB
					WHEN aa.did = 81 THEN 42 -- HEMO
					ELSE 3
				END)
			LEFT JOIN $tableDiagnosa kk ON (aa.regpid = kk.regpid)
			LEFT JOIN icd10 ll ON (kk.icdid = ll.icdid)
			LEFT JOIN insurance_firm ff ON (dd.ifirm_id = ff.ifirm_id)
			LEFT JOIN person gg ON (cc.confirm_pid = gg.pid)
			LEFT JOIN department hh ON dd.current_dept_nr = hh.did
			WHERE 1=1
				AND dd.current_dept_nr NOT IN (27)
				$addSQL
			GROUP BY aa.regpid, dd.regpid, ee.pid, aa.order_id, aa.did, aa.tgl_tindakan, aa.base_id, aa.bill_id,
				aa.bill_name, aa.hcid, aa.tarif_id, aa.notes, cc.bprid, bb.did, ff.ifirm_id, gg.pid, hh.did
			ORDER BY aa.regpid, aa.tgl_tindakan, aa.bill_id";

    $p = New TeraNavbar($base, 'row');
    $maxnum = $base->kcfg['maxnum'];
    // $p->show_page_num = false; // ngga ada paging

    if ($is_excel || $is_print) $rs = $base->dbQuery($sql);
    else $rs = $p->Execute($sql, $maxnum, $maxnum);

    $l = "";
    $links = $p->getlinks("all","on");
		for ($y = 0; $y < count($links); $y++) $l .= $links[$y] ."&nbsp;&nbsp;";
    $tpl->assign('PREVNEXT', $l);

		$tpl->defineDynamicBlock(array('row'));

		if ($rs->EOF) {
			$tpl->assign('row', '<tr><td align="center" colspan="99"></td></tr>');
		}

    $no = @intval($this->get_var('row') * $maxnum) + 1;
		while (!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'no' => $no++,
				'reg_date' => date('d-m-Y H:i', strtotime($rs->fields['reg_date'])),
				'no_reg' => $rs->fields['no_reg'],
				'tipe_kunjungan' => $rs->fields['is_inpatient'] == 't' ? 'RAWAT INAP' : 'RAWAT JALAN',
				'kunjungan' => $rs->fields['kunjungan'],
				'norm' => $rs->fields['norm'],
				'nama' => $rs->fields['nama_pasien'],
				'diagnosa' => $rs->fields['diagnosa'],
				'no_sep' => $rs->fields['no_sep'],
				'penjamin' => $rs->fields['ifirm_name'],
				'tipe_penunjang' => $rs->fields['name_formal'],
				'no_order' => $rs->fields['order_id'],
				'bill_name' => $rs->fields['bill_name'],
				'nominal' => $this->format_money($base, $rs->fields['nominal']),
				'total_nominal' => $this->format_money($base, $rs->fields['total_nominal']),
				'status_verifikasi' => $rs->fields['confirm_pid'] == $pid_autocharge_upj ? 'AUTO' : 'MANUAL',
				'user_verifikasi' => $rs->fields['confirm_user'],
				'waktu_verifikasi' => $rs->fields['confirm_date'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

    $this->tpl = $tpl;
  } /*}}}*/

}
?>
