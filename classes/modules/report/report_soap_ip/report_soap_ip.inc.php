<?php
/** 
  * @author Antio <antio_7@yahoo.com>
  * January 2008
*/
loadClass('dateparse');
class report_soap_ip extends report
{
	var $tpl = "";
	var $modname = "Report Patient OK";
	var $errormsg="";
	
	function report_soap_ip(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report_ok: base class not loaded");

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
    		else return $this->sub_report_soap_ip($base);
	}/*}}}*/
	
  	function sub_report_soap_ip($base)/*{{{*/
  	{
  		$is_inp = $this->get_var('is_inp', 't');
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_soap_ip.xls');
			$tpl=$base->_get_tpl('report_soap_ip_excel.html');
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_soap_ip.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);		
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));	
        
		if($this->get_var('varicd') != '')
		{
			$tambahan = "and a.regpid in (select regpid from  icd10 b,patient_icd c where c.icdid=b.icdid  and b.kode like '%". $this->get_var('varicd')."%' )" ;
		}
		else
		{
			$tambahan ='';
			 
		}
			
		/*$sql = "SELECT c.paid, to_char(a.reg_date,'DD-Mon-YYYY HH24:MI:ss') as reg_date ,
							 b.pid as mrn,
							 b.name_real as nama,
							 age(b.date_birth) as age,
							 b.sex as sex,
							 a.a_counter as visit,
							 get_doctor_name(a.doctor_id) as doctor,
							 (select no_dtd from icd_diagnosa,icd10 where icd_diagnosa.icddid=icd10.icddid and
											 c.icdid=icd10.icdid) as dtd,
							 (select no_terperinci from icd_diagnosa,icd10 where icd_diagnosa.icddid=icd10.icddid and
											 c.icdid=icd10.icdid) as dtdsub,
							 (select diagnosa_name from icd_diagnosa,icd10 where icd_diagnosa.icddid=icd10.icddid and
											 c.icdid=icd10.icdid) as diagnosa,
								 f.diagnosa AS soap,
								to_char(a.discharge_date,'DD-Mon-YYYY HH24:MI:ss') as dischargedate
						FROM person b,
							 kunjungan_dokter f,
							 regpatient a full outer join patient_icd c on (a.regpid = c.regpid)
						WHERE a.pid=b.pid
							AND DATE(a.reg_date)  between '{$dt['start']}' and '{$dt['end']}'
							AND a.regpid=f.regpid
							AND a.is_inpatient=true order by date(a.reg_date)
									";*/

		$sql = "SELECT a.regpid,  to_char(a.reg_date,'DD-Mon-YYYY HH24:MI:ss') as reg_date ,
							 b.pid as mrn,
							 b.name_real as nama,
							 age(b.date_birth) as age,
							 b.sex as sex,
							 a.a_counter as visit,
							 get_doctor_name(a.doctor_id) as doctor,
							 --(select diagnosa_name from icd_diagnosa,icd10 where icd_diagnosa.icddid=icd10.icddid and
								--			 c.icdid=icd10.icdid) as diagnosa,
								 f.diagnosa AS soap,
								 -- a.referrer_notes as diagnosa,
								to_char(a.discharge_date,'DD-Mon-YYYY HH24:MI:ss') as dischargedate
						FROM person b,
							 kunjungan_dokter f,
							 regpatient a 
						WHERE a.pid=b.pid
							AND DATE(a.reg_date)  between date('$start') and date('$end')
							AND a.regpid=f.regpid
							AND a.is_inpatient=true $tambahan  order by date(a.reg_date)
									";

 		if ($is_excel != '1') 
		{
		/* TERA NAVBAR */
			foreach($this->P as $k => $v){
					$add_link .= "&".$k."=".$v;
		  	}  
			$link .= $add_link;
		  //$link_excel .= $add_link;
		  global $QUERY_STRING;
		  $QUERY_STRING = $link; 
			
			$p = new TeraNavbar($base,'baris');
		  //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		  	$maxnum = 40;
			$rs = $p->Execute($sql,$maxnum,$maxnum);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		
			$i=@intval($this->get_var('baris') * $maxnum);
			braeak;
		}	
		else
		{
			$rs= $base->db->Execute($sql);
			//$rss = $p->Execute($sql);
		}
		
		if($rs->EOF) 
		{
			$tpl->assign('PREVNEXT',"");
			$tpl->assign('row','<tr><td colspan=12>'.$base->getLang('Data Tidak Ada').'</td></tr>');
		}
		/* END TERA NAVBAR */
		
			$vtotal = 0;
			#$i = 1;

			while(!$rs->EOF) 
			{						
					$reg_date = $rs->fields['reg_date'];
					$soap = $rs->fields['soap'];
					
					$sqldtd = "select no_dtd from icd_diagnosa a,icd10 b,patient_icd c where a.icddid=b.icddid and
											 c.icdid=b.icdid and c.regpid = ".$rs->fields['regpid'];
					$rsdtd= $base->db->Execute($sqldtd);
					$dtd = '';
					while (!$rsdtd->EOF)
					{
						$dtd .= $rsdtd->fields['no_dtd'] .", <br> ";
						$rsdtd -> moveNext();
					}
					
					$sqlicdrin = "select no_terperinci from icd_diagnosa a,icd10 b, patient_icd c where a.icddid=b.icddid and  c.icdid=b.icdid and  c.regpid = ".$rs->fields['regpid'];
					$rsicdrin= $base->db->Execute($sqlicdrin);
					$dtdsub = '';
					while (!$rsicdrin->EOF)
					{
						$dtdsub .= $rsicdrin->fields['no_terperinci'] .", <br> ";
						$rsicdrin -> moveNext();
					}
					
					$sqldiag = "select diagnosa_name from icd_diagnosa a,icd10 b,patient_icd c  where a.icddid=b.icddid and c.icdid=b.icdid and  c.regpid = ".$rs->fields['regpid'];
					$rsdiag= $base->db->Execute($sqldiag);
					$diagnosa = '';
					while (!$rsdiag->EOF)
					{
						$diagnosa .= $rsdiag->fields['diagnosa_name'] .", <br>";
						$rsdiag -> moveNext();
					}
					if($rs->fields['sex'] == 'f')
						$gender = 'Female';
					else if ($rs->fields['sex'] == 'm')
						$gender = 'Male';
					
					$tpl->assignDynamic('row', array(
						#'VNO'				=>	++$i,
						'VMRN'			=>	$rs->fields['mrn'],
						'VNAMA'			=>	$rs->fields['nama'],
						'VDOCTOR'		=>	$rs->fields['doctor'],
						'VSOAP'			=>	$soap,
						'VTANGGAL_DAFTAR'	=>	$reg_date,
						'VTANGGALKELUAR'	=>  $rs->fields['dischargedate'],
						'VDIAGNOSA'		=>  $diagnosa,
						'VDTD'			=>  $dtd,
						'VDTDSUB'		=>  $dtdsub,
						'VSEX'			=>  $gender,
						'VAGE'			=>  $rs->fields['age'],
						'VVISIT'		=>  $rs->fields['visit'],
					));

					$rs->moveNext();
					
					if(($rs->fields['reg_date']==$reg_date && $rs->fields['soap']==$soap)==false)
					{
						$tpl->assignDynamic('row', array(
							'VNO'				=>	++$i,
						));
						$tpl->parseConcatDynamic('row');
					}
			}
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=report_soap_ip&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
            'JUDUL'		    =>	$base->getLang('Laporan Soap IP'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'ADM DATE'      =>  $base->getLang('Addmit Date'),
			'VVARICD'		=> '',
		));
		
		$this->tpl=$tpl;
	}/*}}}*/

	function sub_laporan_konsul_internal($base) /*{{{*/
	{
		// if($this->S['userdata']->pid == 1) $base->db->debug = true;
		$is_excel = $this->get_var('mode') == 'is_excel';
		$is_print = $this->get_var('mode') == 'is_print';
		if ($is_excel) {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_konsul_internal.xls');
			$tpl = $base->_get_tpl('laporan_konsul_internal_prn.html');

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
			$tpl = $base->_get_tpl('laporan_konsul_internal_prn.html');
		} else {
			$tpl = $base->_get_tpl('laporan_konsul_internal.html');
		}

		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));

		$rs_doc = $base->dbQuery("SELECT nama, pid FROM list_dokter WHERE (is_dead OR is_discharged) IS NOT TRUE ORDER BY nama");

		$dpjp = $this->get_var('dpjp');
		$rs_doc->moveFirst();
		$cb_dpjp = $rs_doc->getMenu2('dpjp', $dpjp, true, false, 0, 'id="dpjp" class="textbox"');
		$konsul_by = $this->get_var('konsul_by');
		$rs_doc->moveFirst();
		$cb_konsul_by = $rs_doc->getMenu2('konsul_by', $konsul_by, true, false, 0, 'id="konsul_by" class="textbox"');
		$konsul_to = $this->get_var('konsul_to');
		$rs_doc->moveFirst();
		$cb_konsul_to = $rs_doc->getMenu2('konsul_to', $konsul_to, true, false, 0, 'id="konsul_to" class="textbox"');

		$stat = $this->get_var('stat');
		$rs_stat = $base->dbQuery("SELECT 'OPEN', 'f' UNION ALL SELECT 'DONE', 't'");
		$cb_stat = $rs_stat->getMenu2('stat', $stat, true, false, 0, 'id="stat" class="textbox"');

		$type = $this->get_var('type');
		$rs_type = $base->dbQuery("SELECT 'Konsul 1x' AS konsul_type, 'konsul_1x' AS type_konsul UNION ALL
			SELECT 'Konsul IGD', 'konsul_igd' UNION ALL
			SELECT 'Rawat Bersama', 'raber' UNION ALL
			SELECT 'Alih Rawat', 'alih_rawat' UNION ALL
			SELECT 'Dokter Pengganti', 'dokter_pengganti'");
		$cb_type = $rs_type->getMenu2('type', $type, true, false, 0, 'id="type" class="textbox"');

		$tpl->assign(array(
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'CB_DPJP' => $cb_dpjp,
			'CB_KONSUL_BY' => $cb_konsul_by,
			'CB_KONSUL_TO' => $cb_konsul_to,
			'CB_STAT' => $cb_stat,
			'CB_TYPE' => $cb_type,

			'TITLE' => $base->getLang('Laporan Konsul Internal'),
		));

		$addSQL = "";

		if ($dpjp != '') $addSQL .= " AND b.doctor_id = {$dpjp}";
		if ($konsul_by != '') $addSQL .= " AND a.create_id = {$konsul_by}";
		if ($konsul_to != '') $addSQL .= " AND a.doctor_id = {$konsul_to}";
		if ($stat != '') $addSQL .= " AND (a.finish_by IS NOT NULL) = '{$stat}'";
		if ($type != '') $addSQL .= " AND a.type_konsul = '{$type}'";

		$base->db->setFetchMode(ADODB_SET_ASSOC);
		$sql = "SELECT TO_CHAR(a.konsul_date, 'DD Mon YYYY HH24:MI') AS konsul_date, format_rm(b.pid) as no_rm, b.no_reg
				, TO_CHAR(b.reg_date, 'DD Mon YYYY HH24:MI') as reg_date, c.name_real AS nama_pasien
				, e.ifirm_name as insurance
				, get_name(b.doctor_id) as dpjp
				, get_name(a.create_id) AS konsul_by
				, get_name(a.doctor_id) AS konsul_to
				, (SELECT COUNT(x.kdid) FROM kunjungan_dokter x WHERE x.konsul_id = a.kdid AND x.pid = a.doctor_id) as data_soap
				, (CASE WHEN a.finish_by IS NOT NULL THEN 'DONE' ELSE 'OPEN' END) AS status
				, f.konsul_type
			FROM konsul_dokter a
				INNER JOIN regpatient b ON b.regpid = a.regpid
				INNER JOIN person c ON c.pid = b.pid
				LEFT JOIN vhotel_allbed d ON d.hbid = b.current_bed_nr
				LEFT JOIN insurance_firm e ON b.ifirm_id = e.ifirm_id
				LEFT JOIN (
					SELECT 'konsul_1x' AS type_konsul, 'Konsul 1x' AS konsul_type UNION ALL
					SELECT 'konsul_igd', 'Konsul IGD' UNION ALL
					SELECT 'raber', 'Rawat Bersama' UNION ALL
					SELECT 'alih_rawat', 'Alih Rawat' UNION ALL
					SELECT 'dokter_pengganti', 'Dokter Pengganti'
				) f ON a.type_konsul = f.type_konsul
			WHERE 1=1 {$addSQL}
				AND (b.is_inpatient IS TRUE OR b.current_dept_nr = 18)
				AND a.konsul_date BETWEEN '{$tgl1}'::date AND '{$tgl2}'::date
			ORDER BY a.konsul_date";

		if ($is_print || $is_excel) {
			$this->info_rs($base, $tpl);
			$rs = $base->dbQuery($sql);
		} else {
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}

		$base->db->setFetchMode(ADODB_SET_DEFAULT);

		$tpl->defineDynamicBlock(array('row'));

		if ($rs->EOF) {
			$tpl->assign('row', '<tr><td align="center" colspan="99">Data tidak ditemukan...</td></tr>');
		}

		$no = 1;
		while (!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'no' => $no++,
			));
			$tpl->assignDynamic('row', $rs->fields);
			$tpl->parseConcatDynamic('row');

			$rs->moveNext();
		}

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_laporan_soap_tanpa_konsul_internal($base) /*{{{*/
	{
		$is_excel = $this->get_var('mode') == 'is_excel';
		$is_print = $this->get_var('mode') == 'is_print';
		if ($is_excel) {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_soap_tanpa_konsul_internal.xls');
			$tpl = $base->_get_tpl('laporan_soap_tanpa_konsul_internal_prn.html');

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
			$tpl = $base->_get_tpl('laporan_soap_tanpa_konsul_internal_prn.html');
		} else {
			$tpl = $base->_get_tpl('laporan_soap_tanpa_konsul_internal.html');
		}

		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));

		$rs_doc = $base->dbQuery("SELECT nama, pid FROM list_dokter WHERE (is_dead OR is_discharged) IS NOT TRUE ORDER BY nama");

		$dpjp = $this->get_var('dpjp');
		$rs_doc->moveFirst();
		$cb_dpjp = $rs_doc->getMenu2('dpjp', $dpjp, true, false, 0, 'id="dpjp" class="textbox"');
		$pid = $this->get_var('pid');
		$rs_doc->moveFirst();
		$cb_pid = $rs_doc->getMenu2('pid', $pid, true, false, 0, 'id="pid" class="textbox"');

		$tpl->assign(array(
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'CB_DPJP' => $cb_dpjp,
			'CB_PID' => $cb_pid,

			'TITLE' => $base->getLang('Laporan SOAP Tanpa Konsul Internal'),
		));

		$addSQL = "";

		if ($dpjp != '') $addSQL .= " AND b.doctor_id = {$dpjp}";
		if ($pid != '') $addSQL .= " AND a.pid = {$pid}";

		$base->db->setFetchMode(ADODB_SET_ASSOC);
		$sql = "SELECT DISTINCT TO_CHAR(a.tgl_kunjungan, 'DD Mon YYYY HH24:MI') AS soap_date, format_rm(b.pid) as no_rm, b.no_reg
				, TO_CHAR(b.reg_date, 'DD Mon YYYY HH24:MI') as reg_date, c.name_real as nama_pasien
				, e.ifirm_name as insurance
				, (CASE WHEN b.current_dept_nr = 18 THEN 'Emergency Room' ELSE d.room_prefix || ' / ' || d.bed_prefix END) as ward
				, get_name(b.doctor_id) as dpjp
				, get_name(a.pid) as doctor_name
			FROM kunjungan_dokter a
				INNER JOIN regpatient b ON b.regpid = a.regpid
				INNER JOIN person c ON c.pid = b.pid
				LEFT JOIN vhotel_allbed d ON d.hbid = b.current_bed_nr
				LEFT JOIN insurance_firm e ON b.ifirm_id = e.ifirm_id
			WHERE 1=1 {$addSQL}
				AND a.pid <> b.doctor_id
				AND a.konsul_id IS NULL
				AND (b.is_inpatient IS TRUE OR b.current_dept_nr = 18)
				AND a.tgl_kunjungan::date BETWEEN '{$tgl1}'::date AND '{$tgl2}'::date
			ORDER BY soap_date";

		if ($is_print || $is_excel) {
			$this->info_rs($base, $tpl);
			$rs = $base->dbQuery($sql);
		} else {
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}

		$base->db->setFetchMode(ADODB_SET_DEFAULT);

		$tpl->defineDynamicBlock(array('row'));

		if ($rs->EOF) {
			$tpl->assign('row', '<tr><td align="center" colspan="99">Data tidak ditemukan...</td></tr>');
		}

		$no = 1;
		while (!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'no' => $no++,
			));
			$tpl->assignDynamic('row', $rs->fields);
			$tpl->parseConcatDynamic('row');

			$rs->moveNext();
		}


		$this->tpl = $tpl;
	}/*}}}*/

}
?>
