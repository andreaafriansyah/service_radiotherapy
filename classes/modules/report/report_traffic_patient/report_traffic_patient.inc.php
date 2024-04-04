<?php
/****************************************************
	Hari/Tanggal	: kamis 28 mei 2008
  @author  			: Chairil Dahran  <chairil@terakorp.com> 	
	@date  				: 2008-03-19
****************************************************/

loadClass('dateparse');
class report_traffic_patient extends report
{
	var $tpl = "";
	var $modname = "Report Traffic Patient";
	var $errormsg="";
	
	function report_traffic_patient(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("report_traffic_patient: base class not loaded");

    
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report_traffic_patient: no submenu '$submenu' function");
    return $this;
	}/*}}}*/
	
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
				$func = "sub_$submenu";
				$this->$func($base);
		}
		else htmldie("report_traffic_patient: no submenu '$submenu' function");
		return $this;
	}/*}}}*/
	
	function sub_report_traffic_patient($base) /*{{{*/
	{	
		#$base->db->debug = true;
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_traffic_patient.xls');
			$tpl=$base->_get_tpl('report_traffic_patient_excel.html');
		}
		else
			$tpl=$base->_get_tpl('report_traffic_patient.html');
			

		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));
        
		$sql = "SELECT dep.did,dep.name_formal
									 ,(SELECT
													 (SELECT COUNT(a.regpid) FROM regpatient a
													 WHERE  DATE(a.reg_date)  between date('$start') and date('$end')
																	AND a.current_dept_nr=dep.did)
													 +
													 (SELECT COUNT(rc.regpid) FROM regcancel rc
													 WHERE   DATE(rc.reg_date)  between date('$start') and date('$end')
																	 AND rc.did=dep.did)
													 +
													 (SELECT COUNT(od.regpid)
													 FROM   ops_diagnosa od,regpatient r
													 WHERE  od.regpid=r.regpid
																	AND DATE(r.reg_date)  between date('$start') and date('$end')
																	AND r.current_dept_nr=23
																	AND DATE(od.diag_date)<>DATE(r.reg_date)
																	AND r.current_dept_nr=dep.did)
									 ) AS traffic
									 ,(SELECT
													 (SELECT COUNT(a.regpid) FROM regpatient a
													 WHERE  DATE(a.reg_date) between date('$start') and date('$end')
																	AND a.current_dept_nr=dep.did)
													 +
													 (SELECT COUNT(rc.regpid) FROM regcancel rc
													 WHERE   DATE(rc.reg_date) between date('$start') and date('$end')
																	 AND rc.did=dep.did)
									 ) AS admit
									 ,(SELECT COUNT(od.regpid)
													 FROM   ops_diagnosa od,regpatient r
													 WHERE  od.regpid=r.regpid
																	AND DATE(r.reg_date) between date('$start') and date('$end')
																	AND r.current_dept_nr=23
																	AND DATE(od.diag_date)<>DATE(r.reg_date)
																	AND r.current_dept_nr=dep.did
									) AS unadmit
									 ,(SELECT COUNT(rc.regpid) FROM regcancel rc
													 WHERE   DATE(rc.reg_date) between date('$start') and date('$end')
																	 AND rc.did=dep.did
									 ) AS cancel
									 ,(SELECT COUNT(DISTINCT r.regpid)
														FROM   regpatient r,ops_diagnosa od
														WHERE  r.regpid=od.regpid
																	 AND DATE(r.reg_date) between date('$start') and date('$end')
																	 AND r.current_dept_nr=dep.did
									 ) AS treated
									 ,(SELECT COUNT(r.regpid)
														FROM   regpatient r
														WHERE  DATE(r.reg_date) between date('$start') and date('$end')
																	 AND r.regpid NOT IN(SELECT od.regpid FROM ops_diagnosa od
																								WHERE DATE(od.diag_date)>='".$start."')
																	 AND r.current_dept_nr=dep.did
									 ) AS untreated
									 ,(SELECT COUNT(DISTINCT r.regpid)
														FROM   regpatient r, bill_patient bp
														WHERE  r.regpid=bp.regpid
														AND DATE(r.reg_date) between date('$start') and date('$end')
														AND r.current_dept_nr=dep.did
									 ) AS billed
						FROM   department dep
						WHERE  dep.is_sub_dept='t' AND dep.dept_type='0'
						ORDER BY dep.name_formal";	
		#echo $sql;
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF) 
			$tpl->assign('row',$base->getLang('Data Tidak Ada'));

		while(!$rs->EOF) 
		{
			$sum['traffic'] 	+= $rs->fields['traffic'];
			$sum['admit'] 		+= $rs->fields['admit'];
			$sum['unadmit'] 	+= $rs->fields['unadmit'];
			$sum['cancel'] 		+= $rs->fields['cancel'];
			$sum['treated'] 	+= $rs->fields['treated'];
			$sum['untreated'] += $rs->fields['untreated'];
			$sum['billed'] += $rs->fields['billed'];
			
			$tpl->assignDynamic('row', array(
				'POLIKLINIK'	=> $rs->fields['name_formal'],
				'TRAFFIC'			=> $rs->fields['traffic'],
				'ADMIT'				=> $rs->fields['admit'],
				'UNADMIT'				=> $rs->fields['unadmit'],
				'CANCEL'			=> $rs->fields['cancel'],
				'TREATED'			=> $rs->fields['treated'],
				'UNTREATED'		=> $rs->fields['untreated'],
				'BILLED'			=> $rs->fields['billed'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
				
		$save_to_excel = '<input type="button" value = "Export to Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_traffic_patient&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
		$tpl->assign(array(
			'SUMTRAFFIC'	=> $sum['traffic'],
			'SUMADMIT'		=> $sum['admit'],
			'SUMUNADMIT'		=> $sum['unadmit'],
			'SUMCANCEL'		=> $sum['cancel'],
			'SUMTREATED'	=> $sum['treated'],
			'SUMUNTREATED'=> $sum['untreated'],
			'SUMBILLED'		=> $sum['billed'],
			
			'DATE'				=> $dp->dbtstamp2string($start)." - ".$dp->dbtstamp2string($end),
			'REPORT_TRAFFIC_PATIENT'	=> $base->getLang('Report Traffic Patient'),
			'PERIODA'			=> $base->getLang('PERIODE'),
			'Tampil'			=> $base->getLang('SHOW'),
			'Tutup'				=> $base->getLang('CLOSE'),
			'SAVE_TO_EXCEL'	=> $save_to_excel,
			'SID'					=> MYSID,
		));
		
		$this->tpl=$tpl;	

	} /*}}}*/
	
	function sub_laporan_sep($base) /*{{{*/
	{
		//alihkan ke webservice & menunya pindah ke BPJS Kesehatan >> SEP >> Laporan SEP
		die("<script language='javascript'>window.location.replace('?mod=verifikasi_bpjs_new&cmd=laporan_sep&".MYSID."');</script>");
		
		$dp = new dateparse;
		
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');
		
		if($is_print=='t'){
			$tpl = $base->_get_tpl("laporan_sep_print.html");
			if($is_excel=='t'){
				$tpl->defineDynamicBlock('print');
				$tpl->assign('print','');
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=laporan_sep.xls');
			}
		} else {
			$tpl = $base->_get_tpl("laporan_sep.html");
		}
		$tpl->defineDynamicBlock('row');
		
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$no_sep = trim($this->get_var('no_sep'));
		$no_reg = trim($this->get_var('no_reg'));
		$pid = trim($this->get_var('pid'));
		$pasien = $this->get_var('pasien');
		$status_sep = $this->get_var('status_sep');
		$tipe_sep = $this->get_var('tipe_sep');
		
		$pidX = str_replace('-','',$pid);
		$tgl1X = $dp->iddate2isodate($tgl1);
		$tgl2X = $dp->iddate2isodate($tgl2);
		
		$addSql = "";
		
		if ($tgl1 !='' AND $tgl2 != '') {
			$addSql .= " AND (date(b.tgl_sep) BETWEEN date('$tgl1X') AND date('$tgl2X'))";
		} else if ($tgl1 !='' OR $tgl2 != '') {
			$tglX = ($tgl1 == '') ? $tgl2X : $tgl1X;
			$addSql .= " AND date(a.tgl_sep) = date('$tglX')";
		}
		
		$addSql .= ($no_sep != '' ) ? " AND LOWER(a.sep) = LOWER('$no_sep')" : "";
		$addSql .= ($no_reg != '' ) ? " AND b.no_reg='$no_reg' " : "";
		$addSql .= ($pidX != '' ) ? " AND a.pid=$pidX " : "";
		$addSql .= ($pasien != '' ) ? " AND a.nama_peserta ILIKE '%$pasien%' " : "";
		$addSql .= ($status_sep != '' ) ? " AND a.keterangan = '$status_sep' " : "";
		$addSql .= ($tipe_sep != '' ) ? " AND b.is_inpatient = '$tipe_sep' " : "";
		
		$sql = "SELECT a.pid, a.nama_peserta, a.no_kartu, date(b.tgl_sep) tgl_sep,
							b.no_reg, a.keterangan, a.sep, b.is_inpatient, 
							get_name(COALESCE(a.create_id,b.create_id)) as user_input
						FROM verifikasi_bpjs a
							INNER JOIN regpatient b ON (a.regpid=b.regpid)
						WHERE 1=1 $addSql
						ORDER BY b.tgl_sep DESC, a.nama_peserta ASC";
		
		//$this->myprint_r($sql);
							
		if($is_print=='t'){
			$rs = $base->dbQuery($sql);
			
			$no = 1;
		} else {
			$p = new TeraNavbar($base);
			// $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			$max_row = 25;
			$max_page = 20;
			$rs = $rss = $p->Execute($sql,$max_row,$max_page);
		
			$l = "";
			$links = $p->getlinks("all", "on");
			$tot_page = 0;
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
				$tot_page++;
			}
	
			$tpl->assign('PREVNEXT',$l);
			
			$no = $max_row * $this->get_var('row') + 1;
		}
		
		if ($rs->EOF) {
			$tpl->assign('row',"<tr><td colspan='10' align='center'>data tidak ada.</td></tr>");
		} else {
			while(!$rs->EOF) {
				
				$tpl->assignDynamic('row',array(
					'VNO'				=> $no++,
					'VRM'				=> $this->get_medical_record_id($rs->fields['pid']),
					'VPASIEN'		=> $rs->fields['nama_peserta'],
					'VNO_KARTU'	=> $rs->fields['no_kartu'],
					'VNOREG'		=> $rs->fields['no_reg'],
					'VTGL_SEP'	=> ($is_excel=='t') ? $rs->fields['tgl_sep'] : $dp->iddate2isodate($rs->fields['tgl_sep']),
					'VSTATUS_SEP'		=> ($rs->fields['keterangan'] == 'susulan') ? 'SEP Susulan' : 'Generate From TeraMedik',
					'VTIPE_SEP'	=> ($rs->fields['is_inpatient']=='t') ? 'Rawat Inap' : 'Rawat Jalan',
					'VNO_SEP'		=> $rs->fields['sep'],
					'VUSER'			=> $rs->fields['user_input'],
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$sql_tipe = "select * from (
											SELECT 'Rawat Jalan' as txt, 'f' ket UNION
											SELECT 'Rawat Inap' as txt, 't' ket
									 ) a ";
		$rs_tipe = $base->dbQuery($sql_tipe);
		$cb_tipe = $rs_tipe->getMenu2("tipe_sep",$tipe_sep,true,false,0," id='tipe_sep' ");
		
		$sql_status = "select * from (
											SELECT 'Generate From TeraMedik' as txt, 'verifikasi' ket UNION
											SELECT 'SEP Susulan' as txt, 'susulan' ket
									 ) a ";
		$rs_status = $base->dbQuery($sql_status);
		$cb_status = $rs_status->getMenu2("status_sep",$status_sep,true,false,0," id='status_sep' ");
		
		$tpl->assign(array(
			'TITLE'			=> 'Laporan SEP',
			
			'TGL1'			=> $tgl1,
			'TGL2'			=> $tgl2,
			'NO_SEP'		=> $no_sep,
			'NO_REG'		=> $no_reg,
			'PID'				=> $pid,
			'PASIEN'		=> $pasien,
			'CB_STATUS'	=> $cb_status,
			'CB_TIPE'		=> $cb_tipe,
			
			'URL_XLS'		=> str_replace("&is_excel=t", "", $_SERVER["QUERY_STRING"])."&is_excel=t",
			'SID'				=> MYSID,
		));
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	
}
?>
