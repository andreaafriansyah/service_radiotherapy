<?php
/** 
  * @author Antio <antio_7@yahoo.com>
  * January 2008
*/
loadClass('dateparse');
class report_vk extends report
{
	var $tpl = "";
	var $modname = "Report Patient VK";
	var $errormsg="";
	
	function report_vk(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report_vk: base class not loaded");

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
    		else return $this->sub_report_vk($base);
	}/*}}}*/
	
	function sub_report_vk($base)/*{{{*/
	{
		$dp = new dateparse;
		$is_inp = $this->get_var('is_inp', 't');
		$is_excel = $this->get_var('is_excel');
		$is_print = $this->get_var('is_print');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_vk.xls');
			$tpl=$base->_get_tpl('report_vk_excel.html');
			
		}
		elseif($is_print == 1)
		{
			$tpl=$base->_get_tpl('report_vk_prn.html');
		}
		else
		{
			$tpl=$base->_get_tpl('report_vk.html');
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
		
		if($this->get_var('tindakan') != '')
		{
			//$get_ptiid = $base->dbgetone("SELECT ptiid from poly_tdk_list where tdkcode = '".."'");
			//$get_pttid = $base->dbgetone("SELECT pttid from poly_tdk_tarif where ptiid = '".$this->get_var('tindakan')."'");

			// $add_sql = " AND lower(d.tdkname) like  lower('%".$this->get_var('tindakan')."%')";
			
			$add_sql = " and lower(ac.tdkname) like  lower('%".$this->get_var('tindakan')."%')";
		}
		$icd = $this->get_var('diagnosa');
		$icd_name = $this->get_var('nama_diagnosa');


		// if($icd_name != "")
		// {
		// 	$add_sql .= ($icd != "") ? " AND f.icdid='".$icd."' " : "";
		// }
		
		/*
		$sql = "select b.pid as mrn,
								get_name(b.pid) as name,
								--get_doctor_name(a.handle_by) as doctor,
								get_name(a.handle_by) as doctor,
								a.tgl_bersalin as tanggl_bersalin,
								b.reg_date as tanggl_daftar,
								b.discharge_date as tanggl_keluar,
								get_department_name(b.current_dept_nr) as department,
								a.oboid,a.prstid,a.icdid---,f.kode,f.nama as nama_diag,g.diagnosa_name as nama_diag2
						from ob_order a
								JOIN regpatient b on a.regpid = b.regpid
								JOIN poly_tdk_tarif c on c.pttid = a.prstid
								JOIN poly_tdk_list d on c.ptiid = d.ptiid
								---LEFT JOIN icd10 f on a.icdid = f.icdid
								---LEFT JOIN icd_diagnosa g on (g.icddid=f.icddid)
						where date(a.tgl_bersalin) between date('$start') and date('$end')									
								{$add_sql}
						order by a.tgl_bersalin asc";
		*/
						$addsq = "";

						if($this->get_var('ifirm_id')!='')
						{
							$addsq .= " AND a.ifirm_id ='".$this->get_var('ifirm_id')."'";
						}

		$sql = "SELECT b.regpid, a.pid as mrn, get_name(a.pid) as name,a.reg_date,--a.discharge_date,
				b.tgl_selesai AS discharge_date,(CASE WHEN a.ifirm_id is null THEN 'UMUM' ELSE (SELECT ifirm_name FROM insurance_firm where ifirm_id=a.ifirm_id)END) as penjamina,
							get_department_name(a.current_dept_nr) as dept_name,
							(select array (
									select aa.oboid||'|'||get_name(aa.handle_by)||'|'||aa.tgl_bersalin
											||'|'||aa.prstid||'|'||aa.icdid
										from ob_order aa
											join poly_tdk_tarif ab on ab.pttid = aa.prstid
											join poly_tdk_list ac on ab.ptiid = ac.ptiid
										where aa.regpid=a.regpid 
											and date(aa.tgl_bersalin) between date('$start') and date('$end')
											$add_sql
										order by aa.oboid asc
								 )
							) as data_ob
						FROM regpatient a
							INNER JOIN (
									select aa.regpid , aa.tgl_selesai
										from ob_order_vk aa, ob_order ab
										where aa.orvkid = ab.orvkid AND date(ab.tgl_bersalin) between date('$start') and date('$end')
										group by aa.regpid, aa.tgl_selesai
								) b ON (a.regpid=b.regpid)
								$addsq
						WHERE 1=1";
		// echo "<pre>".$sql."</pre>";
		$rs = $base->dbQuery($sql);
		
		
		if($rs->EOF) $tpl->assign('row','<tr><td colspan=12>'.$base->getLang('Data Tidak Ada').'</td></tr>');
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
		
				$arr_data_ob = explode('","',(substr(trim($rs->fields['data_ob']),2,-2)));
				
				// $this->myprint_r($arr_data_ob);
				
				$tgl_bersalin = $doctor = $icdid = '';
				$arr_oboid = array();
				$jj = 1;
				foreach ($arr_data_ob as $k => $v) {
					$k++;
					$arr_data_ob2 = explode('|',$v);
					// oboid|doctor|tgl_bersalin|prstid|icdid
					$oboid = $arr_data_ob2[0];
					$arr_oboid[$jj++] = $arr_data_ob2[0];
					$doc = $arr_data_ob2[1];
					$tgl_ob = $dp->dbtstamp2stringlong($arr_data_ob2[2]);
					$icd = $arr_data_ob2[4];
					
					if($tgl_bersalin=='') $br1 = ''; else $br1='<br>';
					
					$tgl_bersalin .= $br1.$k.") ".$tgl_ob;
					$doctor .= $br1.$k.") ".$doc;
					$icdid .= $br1.$k.") ".$icd;
				}
				
				$arr_oboid2 = implode(",",$arr_oboid);
				// $date = explode(' ', $rs->fields['tgl_kunjungan']);				
				// $time_x = explode(':', $date[1]);
				// $time = $time_x[0].':'.$time_x[1];
				// $adm_date = $dp->dbtstamp2string($date[0]);
				
				$treatment = '';
				if ($arr_oboid2 != '') {
					$sql = "SELECT c.tdkname
								FROM ob_order a, poly_tdk_tarif b, poly_tdk_list c
								WHERE a.prstid=b.pttid AND b.ptiid=c.ptiid
										AND a.oboid IN ($arr_oboid2)
										/* AND b.hcid=a.hcid
											 AND (UPPER(c.tdkname) LIKE '%NORMAL%'
											 OR
											 UPPER(c.tdkname) LIKE '%VAKUM%'
											 OR
											 UPPER(c.tdkname) LIKE '%SECTIO%')
										*/
								ORDER BY a,oboid";
					// $this->myprint_r($sql);
					$rt = $base->dbQuery($sql);
					
					$treatment = '';
					$ii = 1;
					while(!$rt->EOF)
					{
						if($treatment=='') $tanda=''; else $tanda='<br>';
						$treatment .= $tanda.$ii++.") ".$rt->fields['tdkname'];
						$rt->moveNext();
					}
				}
				
				// $tanggl_daftar = substr($dp->dbtstamp2stringlong($rs->fields['reg_date']),0,-3);
				$tanggl_daftar = $dp->dbtstamp2stringlong($rs->fields['reg_date']);
				$tanggl_keluar = ($rs->fields['discharge_date'] != '') ? $dp->dbtstamp2stringlong($rs->fields['discharge_date']) : '';
				
				$tpl->assignDynamic('row', array(
					'VNO'			            => $i++,
					
					'VKODE'			          => $rs->fields['kode'],
					'VNAMA_DIAG'	        => $icdid,
					'VMRN'			          => $this->get_medical_record_id($rs->fields['mrn']),
					'VNAMA'			          => $rs->fields['name'],
					'VDOCTOR'		          => $doctor,
					'VTANGGAL_BERSALIN'	  => $tgl_bersalin,
					'VTANGGAL_DAFTAR'			=> $tanggl_daftar,
					'VTANGGALKELUAR'			=> $tanggl_keluar,
					'VPENJAMIN'				=> $rs->fields['penjamina'],
					'VDEPARTMENT'			    => $rs->fields['dept_name'],
					'VTREATMENT'		      => $treatment,
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_vk&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';

		$sql = "SELECT a.nama,a.nama
						FROM vpersalinan_jenis a
							/*a.pjid in(SELECT pjid FROM vpersalinan_tarif)*/
						ORDER BY a.nama";
		$rs		= $base->dbQuery($sql);
		$combo_tindakan = $rs->getMenu2('tindakan',$this->get_var('tindakan'),true,false,0,"class='textboxt'");

		//CARI DIAG


		// COMBO PENJAMIN

		$sqj = "SELECT ifirm_name,ifirm_id FROM insurance_firm where is_penjamin = 't'";
		$rj  = $base->dbQuery($sqj);
		$combo_j = $rj->getMenu2('ifirm_id',$this->get_var('ifirm_id'),true,false,0,"class='textbox'");
				
		$tpl->assign(array(
			'JUDUL'		      =>	$base->getLang('Laporan Kunjungan VK'),
			'PERIODA'		    =>	$base->getLang('Perioda'),
			'COMBO_PENJAMIN'   => $combo_j,
 			'Tampil'		    =>	$base->getLang('Tampil'),
			'MRN'			      =>	$base->getLang('No.RM'),
			'NAME'			    =>	$base->getLang('Nama'),
			'VDIAGNOSA'     => $this->get_var('nama_diagnosa') == '' ? '' : $base->dbgetone("SELECT (kode || ' - ' || nama) FROM icd10  WHERE icdid=".$this->get_var('diagnosa')),

			/*'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'WARD'			    =>	$base->getLang('Info Ruang Inap'),*/
			'Tutup'			    =>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'COMBO_TINDAKAN'=> $combo_tindakan,
			'new_diag'      => $icd,
			//'TIPE'			  =>	$tipe,
		));
		
		$this->tpl=$tpl;
	}/*}}}*/

	function sub_daily_report($base)/*{{{*/
	{
		$type = $this->get_var('type','Daily');
		$prn = $this->get_var('prn');
		$tpl = $base->_get_tpl('vk_daily_report.html');
		if($prn=='xls') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=vk_daily_report.xls');
			if($type=='Daily') $tpl = $base->_get_tpl('vk_daily_report_xls.html');
			else $tpl = $base->_get_tpl('vk_monthly_report_xls.html');
		}
		else $tpl = $base->_get_tpl('vk_daily_report.html');
		$tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('row_d');
		$tplw =& $tpl1->defineDynamicBlock('row_w');
		$dp = new dateparse;

		// s: filter
		$m = $this->get_var('m');    
    if ($m) $y = $this->get_var('y');
    if (!$m) $m = date("m");    
    if (!$y) $y = date("Y");
    $ifirm_id = $this->get_var('ifirm_id');

    $sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION ALL
						SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
		$rsf = $base->dbQuery($sqlf);

    $tpl->Assign(array(
    	'sid' => MYSID,
    	'cbm' => $dp->get_combo_option_month_long($m),
    	'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
    	'cbfirm' => $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
      'Tanggal' => $type=='Daily' ? $base->getLang('Tanggal') : $base->getLang('Bulan'),
      'selected_daily' => $type=='Daily' ? 'selected' : '',
      'selected_monthly' => $type=='Daily' ? '' : 'selected',
      'type_report' => $type,
    ));
    // e: filter
		
		$m = str_pad($m, 2, "0", STR_PAD_LEFT);		
		$ifirm_id = $this->get_var('ifirm_id');

		$addsql = "";
		$addsql .= $ifirm_id > 0 ? " AND ad.ifirm_id = {$ifirm_id}" : "";

		if($type=='Daily')
		{
			$sql = "SELECT ac.ptiid as id, ac.tdkname as name, 
								TO_CHAR(aa.tgl_bersalin, 'DD') as day, COUNT(aa.oboid) as count
							FROM ob_order aa
								INNER JOIN poly_tdk_tarif ab ON ab.pttid = aa.prstid
								INNER JOIN poly_tdk_list ac on ab.ptiid = ac.ptiid
								INNER JOIN regpatient ad ON ad.regpid = aa.regpid
							WHERE TO_CHAR(aa.tgl_bersalin,'MM') = '{$m}' AND TO_CHAR(aa.tgl_bersalin,'YYYY') = '{$y}' {$addsql}
							GROUP BY ac.ptiid, ac.tdkname, TO_CHAR(aa.tgl_bersalin, 'DD')
							ORDER BY TO_CHAR(aa.tgl_bersalin, 'DD')";
			$rs = $base->dbquery($sql);			

			$number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
			$display_daily = '';
		} // e: Daily
		else
		{
			$sql = "SELECT ac.ptiid as id, ac.tdkname as name, 
								TO_CHAR(aa.tgl_bersalin, 'MM') as day, COUNT(aa.oboid) as count,
    						SUM(CASE WHEN DATE(aa.tgl_bersalin) <= DATE(now()) THEN 1 ELSE 0 END) as ytd
							FROM ob_order aa
								INNER JOIN poly_tdk_tarif ab ON ab.pttid = aa.prstid
								INNER JOIN poly_tdk_list ac on ab.ptiid = ac.ptiid
								INNER JOIN regpatient ad ON ad.regpid = aa.regpid
							WHERE TO_CHAR(aa.tgl_bersalin,'YYYY') = '{$y}' {$addsql}
							GROUP BY ac.ptiid, ac.tdkname, TO_CHAR(aa.tgl_bersalin, 'MM')
							ORDER BY TO_CHAR(aa.tgl_bersalin, 'MM')";
			$rs = $base->dbquery($sql);

			$number_of_days = 12;
			$display_daily = 'none';
		} // e: monthly

		$r = array(); $ritem = array(); $ytd = array(); $s = 0;
		while(!$rs->EOF) 
		{
      $ritem[$rs->fields['id']] = $rs->fields['name'];
			$r[$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
			$ytd[$rs->fields['id']] += $rs->fields['ytd'];
			$s++;
			$rs->moveNext();
    }

		if(is_array($ritem) && count($ritem) > 0) 
		{
			$no = 1; $total = 0; $dtotal = array();
			foreach($ritem as $id => $name)
			{			
				$subtotal = 0; $wnumber = 1; $wcount = 0; $rw = array();
				for($day=1;$day<=$number_of_days;$day++)
				{
					$vday = str_pad($day, 2, "0", STR_PAD_LEFT);
					$tpl1->assignDynamic('row_d', array(
						'vd' => $r[$id][$vday] ? $r[$id][$vday] : 0
					));

					$dtotal[$vday] += $r[$id][$vday] ? $r[$id][$vday] : 0;
					$subtotal += $r[$id][$vday] ? $r[$id][$vday] : 0;
					$total += $r[$id][$vday] ? $r[$id][$vday] : 0;
					$tpl1->parseConcatDynamic('row_d');

					// s: generate array weekly
					$rw['wcount'][$wcount] += $r[$id][$vday] ? $r[$id][$vday] : 0;
					if($wnumber == 1) $rw['weekly'][$wcount] .= $day . '~';

					if($wnumber <= 7)	{
						$wnumber++;
					}

					if($wnumber > 7) {
						$rw['weekly'][$wcount] .= $day;
						$wcount++;
						$wnumber=1;
					}
					// e: generate array weekly
				}

				$rw['weekly'][$wcount] .= $day - 1;

				// s: result weekly
				foreach($rw['weekly'] as $wk => $wv) 
				{
					$tpl1->assignDynamic('row_w', array(
						'vw' => $rw['wcount'][$wk]
					));
					$wtotal[$wv] += $rw['wcount'][$wk];
					$tpl1->parseConcatDynamic('row_w');
				}
				// e: result weekly

				$tpl->assignDynamic('row', array(
					'vno' => $no++,
					'vpelayanan' => $name,					
					'vd_subtotal' => $type=='Daily' ? $subtotal : $ytd[$id]
				));

				$tpl->parseConcatDynamic('row');
				$tpl2->emptyParsedPage(); // ngosongin yg row_d
				$tplw->emptyParsedPage(); // ngosongin yg row_w
			}
		} else { // jika tidak ada data
			$tpl1->assignDynamic('row_d', array(
				'vd' => ''
			));

			$tpl1->assignDynamic('row_w', array(
				'vw' => ''
			));

			$tpl->assignDynamic('row', array(
				'vno' => '',
				'vpelayanan' => '',
				'vd_subtotal' => ''
			));

			$tpl->parseConcatDynamic('row');
		}

		for($day=1;$day<=$number_of_days;$day++)
		{
			$vday = str_pad($day, 2, "0", STR_PAD_LEFT);
			$tpl->assignDynamic('head_d', array(
				'd' => $vday
			));

			$tpl->parseConcatDynamic('head_d');
			
			$tpl->assignDynamic('foot_d', array(
				'fd' => $dtotal[$vday]
			));

			$tpl->parseConcatDynamic('foot_d');
		}

		// s: header weekly
		if(is_array($rw) && count($rw) > 0)
		{
			foreach($rw['weekly'] as $wk => $wv) 
			{
				$tpl->assignDynamic('head_w', array(
					'w' => $wv
				));

				$tpl->parseConcatDynamic('head_w');

				$tpl->assignDynamic('foot_w', array(
					'fw' => $wtotal[$wv]
				));

				$tpl->parseConcatDynamic('foot_w');
			}
		} else {
			$tpl->assignDynamic('head_w', array(
				'w' => '-'
			));

			$tpl->assignDynamic('foot_w', array(
				'fw' => '-'
			));
		}
		// e: header weekly
		
		$tpl->assign(array(
			'colspan' => $number_of_days,
			'colspan_weekly' => count($rw['weekly']),
			'display_daily' => $display_daily,
			'fd_total'	=> $total,
			'Total' => $type=='Daily' ? $base->getLang('Total') : $base->getLang('YTD') . ' ' . $y,
			'Daily Report' => $type=='Daily' ? $base->getLang('Daily Report') : $base->getLang('Monthly Report'),
			'vperiode' => $type=='Daily' ? ($dp->monthnamelong[ltrim($m,'0')] . ' ' . $y) : $y,
			'vifirm_name' => $ifirm_id > 0 ? $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id={$ifirm_id}") : '',
		));

		$this->tpl=$tpl;
	}/*}}}*/

}
?>
