<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2010-04-14 11:19:49 AM
**/  
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('akun');

class pph extends modules
{
  var $tpl = '';

  function pph(&$base,$submenu="")/*{{{*/
  {
    //$base->db->debug = true;
    if (!defined("BASE_LOADED")) die("payroll: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("pph: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    //echo( "HERE submenu=$submenu <br>\r\n");
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return;
  }/*}}}*/
	
	function sub_search_list($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('payroll_pph_search_list.html');
		$tpl->defineDynamicBlock('row');
		$m = $this->get_var('bulan', date('n'));
		$y = $this->get_var('tahun', date('Y'));
		$employee = $this->get_var('employee');
		
		$d = new DateParse();
		
		$addsql = "";
		$addsql .= ($employee != "") ? " AND LOWER(a.name_real) LIKE '%%".strtolower($employee)."%%'" : "";
		
		$sql = "SELECT a.name_real, b.nik, a.pid
						FROM person a, emp b, p_person_salary_rep c 
						WHERE a.pid=b.pid AND COALESCE(b.nik,'') <> '' AND c.pid=a.pid AND c.bulan=$m AND c.tahun=$y
						{$addsql}";
		$p = new TeraNavbar($base);
		$p -> build_geturl();
		$rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
		$links = $p->getlinks("all", "on");
		$l = "";

		$rss = $base->db->Execute($sql);
		$count_row	= $rss->RecordCount();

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
		
		if($rs->EOF)
			$tpl->assign('row', '<tr><td colspan=2>No Data</td></tr>');
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VNIK'	=> $rs->fields['nik'],
				'VNAME'	=> $rs->fields['name_real'],
				'HREF'	=> '?mod=payroll_pph_popup&cmd=report_detail_pph21&bulan='.$m.'&tahun='.$y.'&pid='.$rs->fields['pid']
			));
			$tpl->parseConcatDynamic('row');
			
			$rs->moveNext();
		}
		
		
		$tpl->Assign(array(
			'BULAN_MENUITEM'			=> $d->get_combo_option_month_long($m),
			'TAHUN_MENUITEM'			=> $d->get_combo_option_year($y, $y-10, $y+10),
			'VEMPLOYEE'	=> $employee
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_report_detail_pph21($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('payroll_report_detail_pph21.html');
		$tpl->defineDynamicBlock('row');
		$pid = $this->get_var('pid');
		$m = $this->get_var('bulan', date('n'));
		$y = $this->get_var('tahun', date('Y'));
		$d = new DateParse();
		
		$fld_salary = array(
				'r01_gaji',								
				'r02_tunjangan_pph',		
				'r03_tunjangan_lain',			
				'r04_honorarium',					
				'r05_premi_asuransi',			
				'r06_natura',							
				'r07_jml_r01_r06',					
				'r08_bonus',								
				'r09_jml_r07_r08',					
				'r10_biaya_jabatan_r07',		
				'r11_biaya_jabatan_r08',		
				'r12_iuran_pensiun',				
				'r13_jml_r10_r12',					
				'r14_jml_netto_r09_r13',		
				'r15_penghasilan_sblm',		
				'r16_penghasilan_setahun',	
				'r17_ptkp',								
				'r18_ptkp_setahun',				
				'r19_pph_setahun',				
				'r20_pph_dipotong_sblm',
        'r21_pph_nonbonus',
				'r22_pph_bonus',
        'r23_pph_dipotong',
		);
		
		foreach($fld_salary as $k => $v)
		{
			$addsql .= ", format_money(SUM(CASE WHEN c.bulan = ".$m." THEN c.".$v." ELSE 0 END)) AS ".$v."
							, format_money(SUM(CASE WHEN c.bulan <= ".$m." THEN c.".$v." ELSE 0 END)) AS ".$v."_sd_bln_ini
							, format_money(SUM(CASE WHEN c.bulan < ".$m." THEN c.".$v." ELSE 0 END)) AS ".$v."_sd_bln_lalu";
		}
		
		$sql = "SELECT a.name_real, b.nik, e.npwp, CASE WHEN e.ptkp_is_kawin='t' THEN 'Kawin' ELSE 'Tidak Kawin' END AS status_kawin,
							e.ptkp_jml_tanggungan, d.dtname as jabatan
							{$addsql}
						FROM person a, emp b, p_person_salary_rep c, p_departement_title d, p_person_salary_rep e
						WHERE a.pid=b.pid AND a.pid=c.pid AND b.job_type_nr=d.dtid
							AND a.pid={$pid} AND c.bulan <= ".$m." AND c.tahun=".$y." 
							AND e.pid=a.pid AND e.bulan= ".$m." AND e.tahun=".$y."
						GROUP BY a.name_real, b.nik, e.npwp, status_kawin,e.ptkp_jml_tanggungan, d.dtname";
		$rs = $base->dbQuery($sql);
						
		$data = array(
			'Gaji / Pensiun / THT' => array(1,$rs->fields['r01_gaji'],
																				$rs->fields['r01_gaji_sd_bln_lalu'],
																				$rs->fields['r01_gaji_sd_bln_ini']),
			'Tunjangan PPh'	=> array(2,$rs->fields['r02_tunjangan_pph'],
																 $rs->fields['r02_tunjangan_pph_sd_bln_lalu'],
																 $rs->fields['r02_tunjangan_pph_sd_bln_ini']),
			'Tunjangan Lainnya, Lembur, dsb'	=> array(3,$rs->fields['r03_tunjangan_lain'],
																									 $rs->fields['r03_tunjangan_lain_sd_bln_lalu'],
																									 $rs->fields['r03_tunjangan_lain_sd_bln_ini']),
			'Honorarium'	=> array(4,$rs->fields['r04_honorarium'],
															 $rs->fields['r04_honorarium_sd_bln_lalu'],
															 $rs->fields['r04_honorarium_sd_bln_ini']),
			'Premi Asuransi'	=> array(5,$rs->fields['r05_premi_asuransi'],
																	 $rs->fields['r05_premi_asuransi_sd_bln_lalu'],
																	 $rs->fields['r05_premi_asuransi_sd_bln_ini']),
			'Bentuk Natura'	=> array(6,$rs->fields['r06_natura'],
																 $rs->fields['r06_natura_sd_bln_lalu'],
																 $rs->fields['r06_natura_sd_bln_ini']),
			'Jumlah (1 s.d 6)'	=> array(7,$rs->fields['r07_jml_r01_r06'],
																		 $rs->fields['r07_jml_r01_r06_sd_bln_lalu'],
																		 $rs->fields['r07_jml_r01_r06_sd_bln_ini']),
			'Bonus, THR, dll'	=> array(8,$rs->fields['r08_bonus'],
																	 $rs->fields['r08_bonus_sd_bln_lalu'],
																	 $rs->fields['r08_bonus_sd_bln_ini']),
			'Jumlah Penghasilan (7+8)'	=> array(9,$rs->fields['r09_jml_r07_r08'],
																						 $rs->fields['r09_jml_r07_r08_sd_bln_lalu'],
																						 $rs->fields['r09_jml_r07_r08_sd_bln_ini']),
			'Biaya Jabatan (Angka 7)'	=> array(10,$rs->fields['r10_biaya_jabatan_r07'],
																						$rs->fields['r10_biaya_jabatan_r07_sd_bln_lalu'],
																						$rs->fields['r10_biaya_jabatan_r07_sd_bln_ini']),
			'Biaya Jabatan (Angka 8)'	=> array(11,$rs->fields['r11_biaya_jabatan_r08'],
																						$rs->fields['r11_biaya_jabatan_r08_sd_bln_lalu'],
																						$rs->fields['r11_biaya_jabatan_r08_sd_bln_ini']),
			'Iuran Pensiun, THT'	=> array(12,$rs->fields['r12_iuran_pensiun'],
																				$rs->fields['r12_iuran_pensiun_sd_bln_lalu'],
																				$rs->fields['r12_iuran_pensiun_sd_bln_ini']),
			'Jumlah Pengurangan (10+11+12)'	=> array(13,$rs->fields['r13_jml_r10_r12'],
																									$rs->fields['r13_jml_r10_r12_sd_bln_lalu'],
																									$rs->fields['r13_jml_r10_r12_sd_bln_ini']),
			'Jumlah Penghasilan Netto (9-13)'	=> array(14,$rs->fields['r14_jml_netto_r09_r13'],
																										$rs->fields['r14_jml_netto_r09_r13_sd_bln_lalu'],
																										$rs->fields['r14_jml_netto_r09_r13_sd_bln_ini']),
			'Penghasilan Sebelumnya'	=> array(15,$rs->fields['r15_penghasilan_sblm'],
																						$rs->fields['r15_penghasilan_sblm_sd_bln_lalu'],
																						$rs->fields['r15_penghasilan_sblm_sd_bln_ini']),
			'Penghasilan Setahun / Disetahunkan'	=> array(16,'','',$rs->fields['r16_penghasilan_setahun']),
			'PTKP'	=> array(17,'','',$rs->fields['r17_ptkp']),
			'PKP Setahun / Disetahunkan (16-17)'	=> array(18,'','',$rs->fields['r18_ptkp_setahun']),
			'PPh Setahun / Disetahunkan'	=> array(19,'','',$rs->fields['r19_pph_setahun']),
			'PPh Dipotong Masa Sebelumnya'	=> array(20,'','',$rs->fields['r20_pph_dipotong_sblm']),
			'PPh 21 Terhutang atas Non Bonus'	=> array(21,$rs->fields['r21_pph_nonbonus'],$rs->fields['r21_pph_nonbonus_sd_bln_lalu'],$rs->fields['r21_pph_nonbonus_sd_bln_ini']),
			'PPh 21 Terhutang atas Bonus/THR'	=> array('',$rs->fields['r22_pph_bonus'],$rs->fields['r22_pph_bonus_sd_bln_lalu'],$rs->fields['r22_pph_bonus_sd_bln_ini']),
			'PPh 21 Yang Harus Dipotong'	=> array('',$rs->fields['r23_pph_dipotong'],$rs->fields['r23_pph_dipotong_sd_bln_lalu'],$rs->fields['r23_pph_dipotong_sd_bln_ini']),
			'PPh Yang Distor'	=> array(22,0,0,0),
			'22a. SSP DTP'	=> array('',0,0,0),
			'22b. SSP'	=> array('',0,0,0),
			'PPh Yang Kurang / Lebih Disetor'	=> array(23,0,0,0)
		);
		
		foreach($data as $k => $v)
		{
			$tpl->assignDynamic('row', array(
				'VKETERANGAN'	=> $k,
				'VNO'	=> $v[0],
				'VGAJI_1'	=> $v[1],
				'VGAJI_2'	=> $v[2],
				'VGAJI_3'	=> $v[3],
			));
			$tpl->parseConcatDynamic('row');
		}
		
		$m_beff = ($m == 1) ? 12 : $m-1; 
		$tpl->assign(array(
			'BULAN'	=> $d->namabulan[$m],
			'BULAN_BEFF'	=> $d->namabulan[$m_beff],
			'TAHUN'	=> $y,
			'VNIK'	=> $rs->fields['nik'],
			'VNAME'	=> $rs->fields['name_real'],
			'VNPWP'	=> $rs->fields['npwp'],
			'VKAWIN'	=> $rs->fields['status_kawin'],
			'VJML_TANGGUNGAN'	=> $rs->fields['ptkp_jml_tanggungan'],
			'VJABATAN'	=> $rs->fields['jabatan']
		));
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_daftar_bukti_pemotongan_pph21($base)/*{{{*/
	{
		//$base->db->debug = true;
		$xls = $this->get_var('xls');
		
		$did = $this->get_var('did');
		$etid = $this->get_var('etid');
		$cari = $this->get_var('cari');
				
		$m = $this->get_var('m',date('m'));
		$y = $this->get_var('y',date('Y'));
		
		$tpl = $base->_get_tpl('payroll_daftar_bukti_pemotongan_pph21.html');
		$tpl->defineDynamicBlock('row');		
		$tpl->defineDynamicBlock('frmexcel');				
		$dp = new dateparse;
		
		if ($xls == 'XLS') 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=daftar_bukti_pemotongan_pph21-'.$m.'-'.$y.'.xls');
			$this->no_format_money = true;
			$tpl->assign('frmexcel','');
		}
		
		$sql_cb1 = "select name_short,did from p_department order by name_short";
		$rs_cb1 = $base->dbquery($sql_cb1);					
		$cmb1 = $rs_cb1->getmenu2('did',$did,true,false,0,'class="textbox"');	
		
		$sql_cb2 = "select typename, etid from p_emp_type order by typename";
		$rs_cb2 = $base->dbquery($sql_cb2);					
		$cmb2 = $rs_cb2->getmenu2('etid',$etid,true,false,0,'class="textbox"');	
		
		$tpl->assign(array(		
			'TITLE' 	=> $base->getlang('Daftar Bukti Pemotongan PPh21'),
			
			'PERIODE' 	=> $base->getLang('Periode'),
			'VMM' 		=> '<select name="m" class="textbox">'.$dp->get_combo_option_month_long($m).'</select>',
			'VYY' 		=> '<select name="y" class="textbox">'.$dp->get_combo_option_year($y,date('Y')-3,date('Y')).'</select>',
			'DEPT' 		=> $base->getLang('Departement'),
			'VDEPT' 	=> $cmb1,
			'TIPE' 		=> $base->getLang('Tipe Pegawai'),
			'VTIPE' 	=> $cmb2,
			
			'cari'    	=> $base->getlang('Cari'),
			'SID'		=> MYSID,
			
			'no'    	=> $base->getlang('No'),
			'pegawai'   => $base->getlang('Pegawai'),
			'JMLOBJ'	=> $base->getlang('Jumlah Objek PPh Pasal 21'),
			'PPHDIPOTONG'=> $base->getlang('Jumlah Objek PPh Pasal 21 yang Dipotong'),
		));
		
		if($cari == 'ok')	
		{	
			if($did!='')
				$sqlsrc .= ' AND c.did = '.$did;
			if($etid!='')
				$sqlsrc .= ' AND c.etid = '.$etid;
		
			$sql = "SELECT c.npwp, b.name_real, a.r17_ptkp, a.r18_ptkp_setahun, a.r23_pph_dipotong
					FROM p_person_salary_rep a,
						 person b,
						 emp c
					WHERE a.pid = b.pid AND
						  a.pid = c.pid AND
						  a.bulan = ".$m." AND
						  a.tahun = ".$y."
						  $sqlsrc 
					ORDER BY b.name_real";
						  
			$rs = $base->dbquery($sql);
			
			if($rs->EOF)
			{
				$tpl->assign(array(
						'row' => '<tr><td colspan=5 align="center">'.$base->getlang('Kosong').'</td></tr>',
						'TOTAL1' => '',
						'TOTAL2' => '',
				));
			}
			else
			{
				$total1 = 0;
				$total2 = 0;
				$no = 1;
				
				while(!$rs->EOF)
				{					
					$tpl->assignDynamic('row',array(
						'VNO' => $no++,
						'VNPWP' => $rs->fields['npwp'],
						'VPEGAWAI' => $rs->fields['name_real'],
						'VJMLOBJ' => $this->format_money($base,$rs->fields['r18_ptkp_setahun']),
						'VPPH' => $this->format_money($base,$rs->fields['r23_pph_dipotong']),
					));
					$tpl->parseConcatDynamic('row');
					
					$total1 += $rs->fields['r18_ptkp_setahun'];
					$total2 += $rs->fields['r23_pph_dipotong'];
					
					$rs->movenext();
				}
				$tpl->assign(array(
						'TOTAL1' => $this->format_money($base,$total1),
						'TOTAL2' => $this->format_money($base,$total2),
				));
			}			
		}
		else
		{
				$tpl->assign(array(
						'row' => '<tr><td colspan=5 align="center">'.$base->getlang('Kosong').'</td></tr>',
						'TOTAL1' => '',
						'TOTAL2' => '',
				));
		}
		
    	$this->tpl =& $tpl;	
		
	}/*}}}*/

}

?>
