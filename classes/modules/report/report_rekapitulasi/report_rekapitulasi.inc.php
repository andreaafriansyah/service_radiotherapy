<?php
/** 
  * @author Antio <antio_7@yahoo.com>
  * January 2008
*/
loadClass('dateparse');
class report_rekapitulasi extends report
{
	var $tpl = "";
	var $modname = "Report Rekapitulasi";
	var $errormsg="";
	
	function report_rekapitulasi(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die($modname . ": base class not loaded");

    		//run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie($modname . ": no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
				$func = "sub_$submenu";
				$this->$func($base);
		}
		else return '';
	}/*}}}*/
	
	//Edit By Zuly
    //last edit by icep 
	function sub_kunjungan_pasien($base)/*{{{*/
	{
		//$base->db->debug=true;
		$exc = $this->get_var('exc');
		
		if($exc) {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_rekapitulasi_kunjungan_pasien.xls');
			$tpl=$base->_get_tpl('report_rekapitulasi_kunjungan_pasien_exc.html');
		} else $tpl=$base->_get_tpl('report_rekapitulasi_kunjungan_pasien.html');
		$tpl1 = & $tpl->defineDynamicBlock('row_h');
		$tpl2 = & $tpl1->defineDynamicBlock('row');
		$dp = new dateparse;
		
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
		$doc_id = $this->get_var('doc_id');
		
		$sqlDok = "SELECT nama, pid FROM list_dokter ORDER BY UPPER(nama)";
		$rsDok = $base->dbQuery($sqlDok);
		$cbDok = $rsDok->getMenu2('doc_id', $doc_id, true, false, 0, ' class="textbox"');
		
		/*
        $sqh = "SELECT a.did, a.name_formal FROM department a
						WHERE a.is_sub_dept='t' AND a.dept_type='0' and a.is_del = 'f' AND a.did NOT IN (29,54,56,66) 
						ORDER BY LOWER(a.name_formal)";
        //edit icep 2-5-12*/

		$userid_vct = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'userid_show_poli_vct'");
        $did_vct = $base->dbGetOne("SELECT did FROM department WHERE LOWER(dept_code) = 'vct'");
        $arr_userid_vct = explode(',', $userid_vct);

        $addDID = ', '.$did_vct;
        if ($_SESSION['userdata']->pid == 1 || $_SESSION['userdata']->is_admin == 't' OR in_array($_SESSION['userdata']->pid, $arr_userid_vct))
            $addDID = '';

        $sqh = "SELECT a.did, a.name_formal FROM department a
						WHERE   a.is_dept_list IN ('2','3') AND a.is_del = FALSE AND a.is_inactive = FALSE AND a.did NOT IN (29,54,56,66 $addDID) 
						ORDER BY LOWER(a.name_formal)";
		$rh = $base->dbQuery($sqh);
		$tb = $tl = $tkb = $tkl = $vall_total = 0;
		if(!$rh->EOF) while(!$rh->EOF) {
			$tpl->assignDynamic('row_h',array(
					'vdept' =>	$rh->fields['name_formal'],											
			));
			
			$addSql = ($doc_id) ? " AND a.doctor_id = $doc_id" : "";
			//edited by yahya bugs.
			//karena odc departement dokternya bisa dari mana saja maka
			/*if($rh->fields['did'] == 26)
			{
				$sql_odc = " ";
			}
			else
			{
				$sql_odc = " AND d.did = ".$rh->fields['did']." ";
			}*/
			$sql_odc = " AND d.did = ".$rh->fields['did']." ";
			$sql = "SELECT COUNT(a.regpid) as jml, b.pid, b.name_real as doctor, d.did
							FROM regpatient a, person b, emp c, doctor_dept d
							WHERE a.doctor_id = b.pid AND a.is_inpatient = 'f' AND 
										b.pid = c.pid AND c.empid = d.empid $sql_odc  AND a.current_dept_nr = d.did AND
										DATE(a.reg_date) BETWEEN '".$start."' AND '".$end."'	
										$addSql								
							GROUP BY b.pid, b.name_real, d.did
							ORDER BY UPPER(b.name_real)";
			$rs = $base->dbQuery($sql);
			$tot_reg_dep = $base->dbGetOne("SELECT COUNT(regpid) as jml_dep FROM regpatient WHERE is_inpatient = 'f' and current_dept_nr={$rh->fields['did']} AND doctor_id is not null AND DATE(reg_date) BETWEEN '".$start."' AND '".$end."'");
			
			$no = 1;			
			if($rs->EOF) {
				$tpl1->assignDynamic('row',array(						
						'row'				=>	'',
						'eusi'			=>	''
					));
					$tpl1->assign('total_detail','');
			} else while(!$rs->EOF) {
				$sqlD = "SELECT SUM(CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x 
											 WHERE x.pid = a.pid AND x.is_inpatient = 'f') = 1 THEN
														 1
											 ELSE 
														 0
											 END) as baru,
											 SUM(CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x 
											 WHERE x.pid = a.pid AND x.is_inpatient = 'f') > 1 THEN
														 1
											 ELSE 
														 0
											 END) as lama,
											 SUM(CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x 
											 WHERE
														 x.pid = a.pid AND x.current_dept_nr = a.current_dept_nr AND x.is_inpatient = 'f') = 1 THEN
														 1
											 ELSE 
														 0
											 END) as kunjungan_baru,
											 SUM(CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x 
											 WHERE 
														 x.pid = a.pid AND x.current_dept_nr = a.current_dept_nr AND x.is_inpatient = 'f') > 1 THEN
														 1
											 ELSE 
														 0
											 END) as kunjungan_lama
								FROM regpatient a 
								WHERE DATE(a.reg_date) BETWEEN '".$start."' AND '".$end."' AND a.is_inpatient = 'f' 
											AND a.doctor_id = " . $rs->fields['pid'] ." AND a.current_dept_nr =".$rs->fields['did'];
				$rd = $base->dbQuery($sqlD);
				
				if($tot_reg_dep != '0')// or ($rs->fields['jml'] != '1'))
				{
					$vpersentase = ((@intval($rs->fields['jml']) / @intval($tot_reg_dep)) * 100);
				}
				else
				{
					$vpersentase = 0;
				}
				
				$eusi = '<tr style="display:{noneeusi}">
									<td align="right">{vno}.&nbsp;</td> 
									<td>{vdok}&nbsp;</td>
									<td align="right">{jml_b}</td>
									<td align="right">{jml_l}</td>
									<td align="right">{jml_kb}</td>
									<td align="right">{jml_kl}</td>
									<td align="right">{vtotal_pasien}</td>
									<td align="right">'.round($vpersentase,2).'%</td>
									{detail}
								</tr>
								';
				
				$tpl1->assignDynamic('row', array(
						'eusi'					=>	$eusi,
						'vno'					=> $no++,
						'vdok'					=> $rs->fields['doctor'],
						'jml_b'					=> $rd->fields['baru'],
						'jml_l'					=> $rd->fields['lama'],
						'jml_kb'				=> $rd->fields['kunjungan_baru'],
						'jml_kl'				=> $rd->fields['kunjungan_lama'],
						'vtotal_pasien'			=> $rs->fields['jml'],	
						'detail'				=> ($exc=='1')?'':'<td align="center"><a onclick="NewWindow(this.href,\'poli_detail\',\'900\',\'650\',\'yes\');return false;" href="?mod=report_poli_detail&start='.$start.'&end='.$end.'&dok='.$rs->fields['pid'].'&poli='.$rh->fields['did'].'&is_malam=&tipe_pasien=&SID=TMV3=f70bb28c8cd90e92dc4821b0aae0e65c">[ Detail ]</a></td>',
				));
				
				# TOTAL
				$tb += $rd->fields['baru'];
				$tl += $rd->fields['lama'];
				$tkb += $rd->fields['kunjungan_baru'];
				$tkl += $rd->fields['kunjungan_lama'];
				$vall_total += $rs->fields['jml'];
				
				$tot_tb = $base->dbGetOne("SELECT SUM(CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x 
											 WHERE x.pid = a.pid AND x.is_inpatient = 'f') = 1 THEN
														 1
											 ELSE 
														 0
											 END) as baru FROM regpatient a 
								WHERE DATE(a.reg_date) BETWEEN '".$start."' AND '".$end."' AND a.is_inpatient = 'f' AND a.doctor_id is not null AND a.current_dept_nr = {$rh->fields['did']}");
				$tot_tl = $base->dbGetOne("SELECT SUM(CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x 
											 WHERE x.pid = a.pid AND x.is_inpatient = 'f') > 1 THEN
														 1
											 ELSE 
														 0
											 END) as lama FROM regpatient a 
								WHERE DATE(a.reg_date) BETWEEN '".$start."' AND '".$end."' AND a.is_inpatient = 'f' AND a.doctor_id is not null AND a.current_dept_nr = {$rh->fields['did']}");
				$tot_tkb = $base->dbGetOne("SELECT SUM(CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x 
											 WHERE
														 x.pid = a.pid AND x.current_dept_nr = a.current_dept_nr AND x.is_inpatient = 'f') = 1 THEN
														 1
											 ELSE 
														 0
											 END) as kunjungan_baru FROM regpatient a 
								WHERE DATE(a.reg_date) BETWEEN '".$start."' AND '".$end."' AND a.is_inpatient = 'f' AND a.doctor_id is not null AND a.current_dept_nr = {$rh->fields['did']}");
				
				$tot_tkl = $base->dbGetOne("SELECT SUM(CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x 
											 WHERE 
														 x.pid = a.pid AND x.current_dept_nr = a.current_dept_nr AND x.is_inpatient = 'f') > 1 THEN
														 1
											 ELSE 
														 0
											 END) as kunjungan_lama FROM regpatient a 
								WHERE DATE(a.reg_date) BETWEEN '".$start."' AND '".$end."' AND a.is_inpatient = 'f' AND a.doctor_id is not null AND a.current_dept_nr = {$rh->fields['did']}");
				
				$vall_sub_total = $tot_tkb + $tot_tkl;
				$tpl1->assign('total_detail','<tr>
									<td colspan="2"><b><font color="green">Total '.$rh->fields['name_formal'].'</font></b></td>
									<td align="right"><b><font color="green">'.$tot_tb.'</font></b></td>
									<td align="right"><b><font color="green">'.$tot_tl.'</font></b></td>
									<td align="right"><b><font color="green">'.$tot_tkb.'</font></b></td>
									<td align="right"><b><font color="green">'.$tot_tkl.'</font></b></td>
									<td align="right"><b><font color="green">'.$vall_sub_total.'</font></b></td>
								</tr>');
				
				$tpl1->parseConcatDynamic('row');
				$rs->moveNext();
			}
			
			$tpl->parseConcatDynamic('row_h');
			$tpl2->emptyparsedpage();
			$rh->moveNext();
		}
		
		# ASSIGN TOTAL
		$tpl->assign(array(
			'tb' 				=> $tb,
			'tl' 				=> $tl,
			'tkb' 			=> $tkb,
			'tkl' 			=> $tkl,
			'vall_total'=> $vall_total,
		));	
		
		$arr_start = explode('-', $start);
		$vstart = $dp->dbtstamp2string($arr_start[2].'-'.$arr_start[1].'-'.$arr_start[0]);
		$arr_end = explode('-', $end);
		$vend = $dp->dbtstamp2string($arr_end[2].'-'.$arr_end[1].'-'.$arr_end[0]);
		$vDok = ($doc_id) ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = $doc_id") : "Semua Dokter";
		
		$tpl->assign(array(
				'Rekapitulasi Data Kunjungan Pasien'	=>	$base->getLang('Rekapitulasi Data Kunjungan Pasien'),
				'TANGGAL'	=> $base->getLang('Tanggal Registrasi'),
				'tgl1' 		=> $start,
				'tgl2' 		=> $end,
				'vtgl1' 		=> $vstart,
				'vtgl2' 		=> $vend,
				'Dokter'	=> $base->getLang('Dokter'),
				'cbDok'		=> $cbDok,
				'vDok'		=> $vDok,
				'Tampil'	=> $base->getLang('Tampil'),
				'Tutup'		=> $base->getLang('Tutup'),
				'Jml_Pasien'	=> $base->getLang('Jml Pasien'),
				'Baru'				=> $base->getLang('Baru'),
				'Lama'				=> $base->getLang('Lama'),
				'Total_Pasien'=> $base->getLang('Total Pasien'),
				'Total'				=> $base->getLang('Total'),
				'SID'					=> MYSID
		));	
		
		$this->tpl=$tpl;
	}/*}}}*/

}
?>
