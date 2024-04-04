<?php
/**
 * @author  Rio  <rio@terakorp.com>
 * @updated Jaya [Tue Jan 20 11:02:37 WIB 2004]
 * @updated luki <luki@terakorp.com> [Mon Jun 20 11:28:50 WIT 2005]
  * @updated antio <antio_7@yahoo.com> [Thurs Feb 21 16:16:50 2008]  --- > line 8699 ; line 8997 ; line 8999
*/
loadClass('dateparse');
class ugd_order_labrad extends report
{
	var $tpl = "";
	var $modname = "";
	var $errormsg="";

	//parameter 'base' is a caller class that extends base class
	function ugd_order_labrad(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("report_usg: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("ugd_order_labrad: no submenu '$submenu' function");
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
			else return $this->sub_ugd_order_labrad_list($base);
	}/*}}}*/
	
	function sub_ugd_order_labrad_list($base)
	{
		#$base->db->debug=true;
		$labrad = $this->get_var('labrad');
		$is_confirm = $this->get_var('is_confirm');
		
		#print_r($this->P);
		#die();
		
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_ugd_order_labrad.'.xls);
			$tpl=$base->_get_tpl('report_ugd_order_labrad_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('report_ugd_order_labrad.html');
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
                
		switch($is_confirm)
		{
			case 't' :
						$select_t = 'selected';
						break;
			case 'f' :
						$select_f = 'selected';
						break;
			default :
						$select1_all = 'selected';
		}
		
		switch($labrad)
		{
			case 'Laboratory' :
						$select_lab = 'selected';
						break;
			case 'Radiology' :
						$select_rad = 'selected';
						break;
			default :
						$select2_all = 'selected';
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_ugd_order_labrad&is_excel=1&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&treat='.$treat.'&baris='.$this->get_var('baris').'&'.MYSID.'\');"  class="buttons">';
		
		$tpl->assign(array(
            'JUDUL'		        => $base->getLang('Laporan Pasien UGD Yang Order Laboratorium/Radiologi'),        
			'ALL1'				=> $select1_all,
			'NCONFIRM'			=> $select_f,
			'CONFIRM'			=> $select_t,
			'ALL2'				=> $select2_all,
			'LAB'				=> $select_lab,
			'RAD'				=> $select_rad,
			'UNBILL REPORT'		=> $base->getLang('UNBILL REPORT'),
			'PERIODA'			=> $base->getLang('Perioda'),
			'LABORATORY'		=> $base->getLang('Laboratorium'),
			'RADIOLOGY'			=> $base->getLang('Radiologi'),
			'CONFIRMED'			=> $base->getLang('Telah Dikonfirmasi'),
			'NOT CONFIRMED'		=> $base->getLang('Belum Dikonfirmasi'),
			'NO REG'			=> $base->getLang('No Reg'),
			'DOCTOR'			=> $base->getLang('Dokter'),
			'ORDER DATE'		=> $base->getLang('Tgl Order'),
			'ORDER'				=> $base->getLang('Order'),
			'Tampil'			=> $base->getLang('Tampil'),
			'MRN'				=> $base->getLang('No.RM'),
			'NAME'				=> $base->getLang('Nama'),
			'TREATMENT' 		=> $base->getLang('Tindakan'),
			'TREATMENT DATE' 	=> $base->getLang('Tanggal Tindakan'),
			'REGISTRATION NO.'  => $base->getLang('no.registrasi'),
			'UNIT / DEPARTMENT' => $base->getLang('Unit / Departemen'),
			'TIME'				=> $base->getLang('Jam Masuk'),
			'Tutup'				=> $base->getLang('Tutup'),
			'SAVE_TO_EXCEL'		=> $save_to_excel,
			'TIPE'				=> $tipe,
			'ALL'				=> $base->getLang('semua'),
			'SID'				=> MYSID,
		));
		
		$sql = "SELECT * FROM (SELECT b.no_reg, format_rm(b.pid) as mrn, a.order_date as order_date, 'Laboratory' as orders
              , (CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) as name_real
              , a.is_valid, a.doctor_id, a.locid as id, b.current_dept_nr
              FROM laboratory_order_chem a, regpatient b, person c
              WHERE a.regpid=b.regpid AND b.pid=c.pid 
              UNION ALL
              SELECT b.no_reg, format_rm(b.pid) as mrn, a.tgl_order as order_date, 'Radiology' as orders
              , (CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) as name_real
              , a.is_valid, a.perujuk_id, a.romid as id, b.current_dept_nr
              FROM radiologi_order_mst a, regpatient b, person c
              WHERE a.regpid=b.regpid AND b.pid=c.pid
              ) a
			WHERE current_dept_nr=18 AND order_date  between date('$start') and date('$end')";
		$sql .= ($is_confirm!= '')?" AND is_valid='$is_confirm'":" ";
		$sql .= ($labrad!='')?" AND orders='$labrad'":" ";
		$sql .= " ORDER BY order_date";
		// echo "<pre>".$sql."</pre>";
		/* TERA NAVBAR */
		foreach($this->P as $k => $v){
	      		$add_link .= "&".$k."=".$v;
	  }  
    $link .= "mod=report_ugd_order_labrad".$add_link;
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
	
		if($rs->EOF) 
		{
			$tpl->assign('PREVNEXT',"");
			$tpl->assign('row','<tr><td colspan=12>'.$base->getLang('Data Tidak Ada').'</td></tr>');
		}
		/* END TERA NAVBAR */
		
		while(!$rs->EOF) 
		{			
			$doctor_name = ($rs->fields['doctor_id']!='')?$base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rs->fields['doctor_id']):'';
			
			if($rs->fields['orders']=='Laboratory')
			{
				$sql2 = "SELECT a.locid,c.lpname as treat,a.lodid
						FROM laboratory_order_chem_detail a, laboratory_param c
						WHERE a.lpid=c.lpid AND a.locid=".$rs->fields['id'];
			}
			else if($rs->fields['orders']=='Radiology'){
				$sql2 = "SELECT a.jenis_periksa as treat, b.romid
						FROM radiologi_setup a, radiologi_order b
						WHERE a.rsid=b.rsid AND b.romid=".$rs->fields['id'];	
			} else $sql2 = "SELECT 1=2";		
			
			$rs2 = $base->dbQuery($sql2);
			$treatment = array();
			while(!$rs2->EOF)
			{
				$treatment[] = $rs2->fields['treat'];
				$rs2->moveNext();
			}
			#print_r($treatment);
			$treat = implode('<br>',$treatment);
			
			$tpl->assignDynamic('row', array(
				'NO'							=>	++$i,
				'ORDER DATE'			=>	$dp->dbtstamp2stringlong($rs->fields['order_date']),
				'MRN'							=>	$rs->fields['mrn'],
				'NAME'						=>	$rs->fields['name_real'],
				'NO REG'  				=>	$rs->fields['no_reg'],
				'ORDER'						=>	$rs->fields['orders'],
				'DOCTOR'					=>  $doctor_name,
				'STATUS' 					=> 	($rs->fields['is_valid']=='t')? $base->getLang('Telah Dikonfirmasi'): $base->getLang('Belum Dikonfirmasi'),	
				'TREATMENT'				=>	$treat,
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl=$tpl;
	}/*}}}*/

	function sub_list_lap_ugd_old($base)
	{	//die('masuk');
		#$base->db->debug=true;
		
		$is_excel = $this->get_var('is_excel');
		$m=$this->get_var('m',date('m'));
        $y=$this->get_var('y',date('Y'));
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_pasien_ugd.'.xls);
			$tpl=$base->_get_tpl('lap_pasien_ugd_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('lap_pasien_ugd.html');
		}
		$tpl->defineDynamicBlock(array('row'));
		$dp  = new dateparse;
    	$yy  = $this->get_var('yy',date('Y'));
    	$tanggil = "<select name=\"yy\" id=\"yy\" class=\"textbox\" id=\"yy\">\r\n".dateparse::get_combo_option_year($yy,date('Y')-3,date('Y')+3)."</select>\r\n";
		
		$tpl->assign(array(
			'YY'		=>	$tanggil,
			'PERIODE'	=>	$base->getLang('Perioda'),
			'BULAN'		=>	$base->getLang('Bulan'),
			'VTAHUN'	=>	$base->getLang('Tahun').' '.$yy,
			'RAJAL'		=>	$base->getLang('Rawat Jalan'),
			'RANAP'		=>	$base->getLang('Rawat Inap'),
			'RUJUK'		=>	$base->getLang('Rujuk'),
			'MENINGGAL'	=>	$base->getLang('Meninggal'),
			'PASIEN_ANAK'	=>	$base->getLang('Pasien Anak'),
			'PASIEN_DEWASA'	=>	$base->getLang('Pasien Dewasa'),
			'PASIEN_EMER'	=>	$base->getLang('Pasien Emergency'),
			'PASIEN_NON_EMER'	=>	$base->getLang('Pasien Non Emergency'),
			'PASIEN_BEDAH'	=>	$base->getLang('Pasien Bedah'),
			'PASIEN_NON_BEDAH'	=>	$base->getLang('Pasien Non Bedah'),
			'Tutup'			=> $base->getLang('Tutup'),
			'Tampil'		=> $base->getLang('Tampil'),
			'JUDUL'			=> $base->getLang('Laporan Pasien UGD'),
		));
		
		$bulan=array("","Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec");//var_dump($bulan);
        $jml = count($bulan);
		$i = 1;
		$no = 1;
		
		for($i==1;$i<$jml;$i++){
			$lastday = $jmlHari = date('t',mktime (0,0,0,$i,1,$yy));
			$start_date = date('Y-m-d',mktime (0,0,0,$i,1,$yy));
			$end_date = date('Y-m-d',mktime (0,0,0,$i,$lastday,$yy));
			
			$sql = "SELECT 
						(SELECT count(regpid) FROM regpatient WHERE is_discharged = 't' AND (reg_status = 'sembuh' or reg_status = 'normal' ) AND date(reg_date) between date('".$start_date."') and date('".$end_date."') AND current_dept_nr = did) as rajal,
						(SELECT count(regpid) FROM regpatient WHERE is_discharged = 't' AND reg_status = 'inpatient'  AND current_dept_nr = did AND date(reg_date) between date('".$start_date."') and date('".$end_date."')) as ranap,
						(SELECT count(regpid) FROM regpatient WHERE is_discharged = 't' AND reg_status = 'rujuk'  AND current_dept_nr = did AND date(reg_date) between date('".$start_date."') and date('".$end_date."')) as rujuk,
						(SELECT count(regpid) FROM regpatient WHERE is_discharged = 't' AND reg_status = 'dead'  AND current_dept_nr = did AND date(reg_date) between date('".$start_date."') and date('".$end_date."')) as meninggal,
						(SELECT count(regpid) FROM regpatient a,person b WHERE is_discharged = 't' AND a.pid=b.pid AND b.title='An.'  AND current_dept_nr = did AND date(reg_date) between date('".$start_date."') and date('".$end_date."')) as anak,
						(SELECT count(regpid) FROM regpatient a,person b WHERE is_discharged = 't' AND a.pid=b.pid AND (b.title<>'An.' AND b.title<>'By.') AND date(reg_date) between date('".$start_date."') and date('".$end_date."')  AND current_dept_nr = did) as dewasa,
						(SELECT count(regpid) FROM regpatient WHERE is_discharged = 't' AND (emg_type = 'Darurat' OR emg_type='Gawat Darurat') AND date(reg_date) between date('".$start_date."') and date('".$end_date."')  AND current_dept_nr = did) as darurat,
						(SELECT count(regpid) FROM regpatient WHERE is_discharged = 't' AND (emg_type = 'Gawat Tidak Darurat' OR emg_type='Darurat Tidak Gawat') AND date(reg_date) between date('".$start_date."') and date('".$end_date."')  AND current_dept_nr = did) as tidak_darurat,
						(SELECT count(regpid) FROM regpatient WHERE is_discharged = 't' AND illnes_category = '1' AND date(reg_date) between date('".$start_date."') and date('".$end_date."')  AND current_dept_nr = did) as bedah,
						(SELECT count(regpid) FROM regpatient WHERE is_discharged = 't' AND illnes_category = '2' AND date(reg_date) between date('".$start_date."') and date('".$end_date."')  AND current_dept_nr = did) as non_bedah
					FROM department WHERE did = 18";
			//echo "<pre>$sql</pre>";
			$rs = $base->dbquery($sql);
			
			$vpasien = $rs->fields['rajal'] + $rs->fields['ranap'] + $rs->fields['rujuk'] + $rs->fields['meninggal'];
			$vtot_pasien += $vpasien;
			$vtot_rajal += $rs->fields['rajal'];
			$vtot_ranap += $rs->fields['ranap'];
			$vtot_rujuk += $rs->fields['rujuk'];
			$vtot_meninggal += $rs->fields['meninggal'];
			
			$tpl->assignDynamic('row', array(
				'NO'		=> $no++,
				'VBULAN'	=> $bulan[$i],
				'VRAJAL'	=> $rs->fields['rajal'],
				'VRANAP'	=> $rs->fields['ranap'],
				'VRUJUK'	=> $rs->fields['rujuk'],
				'VMENINGGAL'	=> $rs->fields['meninggal'],
				'VPASIEN_ANAK'	=> $rs->fields['anak'],
				'VPASIEN_DEWASA'	=> $rs->fields['dewasa'],
				'VPASIEN_EMER'	=> $rs->fields['darurat'],
				'VPASIEN_NON_EMER'	=> $rs->fields['tidak_darurat'],
				'VPASIEN_BEDAH'	=> $rs->fields['bedah'],
				'VPASIEN_NON_BEDAH'	=> $rs->fields['non_bedah'],
				'VPASIEN'	=> $vpasien,
			));	
			$tpl->parseConcatDynamic('row');
		}
		
		$tpl->assign(array(
			'vtot_rajal'		=>	$vtot_rajal,
			'vtot_ranap'		=>	$vtot_ranap,
			'vtot_rujuk'		=>	$vtot_rujuk,
			'vtot_meninggal'		=>	$vtot_meninggal,
			'vtot_pasien'		=> $vtot_pasien,
			
		));
		
		$this->tpl=$tpl;
	
	}/*}}}*/

	function sub_lap_ranap_labrad($base) /*}}}*/
	{
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$excel = $this->get_var('excel');
		$d = new dateparse;
		if ($excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_pasien_inap.'.xls);
			$tpl=$base->_get_tpl('lap_ranap_labrad_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('lap_ranap_labrad.html');
		}
		$tpl->defineDynamicBlock(array('row'));
		
		$sql = "SELECT * FROM(
					SELECT a.regpid,a.pid,date(a.reg_date) as tanggal_masuk ,romid as jum_rad ,sum(locid) as jum_lab  
							,(SELECT name_real FROM person WHERE pid = a.pid) as nama
							,a.no_reg
						
					FROM regpatient a
						LEFT JOIN(SELECT (CASE WHEN COUNT(romid) > 1 THEN 1 WHEN COUNT(romid) = 1 THEN 1 ELSE 0 END) as romid,regpid 
								FROM radiologi_order_mst WHERE date(tgl_order) between date('".$tgl1."') and date('".$tgl2."') 
								GROUP BY date(tgl_order),regpid) c on (a.regpid = c.regpid)
						LEFT JOIN (SELECT (CASE WHEN COUNT(locid) > 1 THEN 1 WHEN COUNT(locid) = 1 THEN 1 ELSE 0 END) as locid,regpid 
								FROM laboratory_order_chem WHERE date(order_date) between date('".$tgl1."') and date('".$tgl2."')
								GROUP BY date(order_date),regpid) b on (a.regpid = b.regpid)
					WHERE is_inpatient = 't' 
						AND (a.regpid in (SELECT regpid FROM laboratory_order_chem WHERE date(order_date) between date('".$tgl1."') and date('".$tgl2."') ) 
							OR a.regpid in (SELECT regpid FROM radiologi_order_mst WHERE date(tgl_order) between date('".$tgl1."') and date('".$tgl2."') ) )
						
						
					group by a.regpid,a.pid,a.reg_date ,c.romid ,a.no_reg--,date(b.order_date),date(b.order_date)
					order by reg_date desc
					) a
				WHERE (jum_rad > 0 OR jum_lab > 0)
				";
		$rs = $base->dbquery($sql);
		while(!$rs->EOF){
			$total_sel_lab += $rs->fields['jum_lab'];
			$total_sel_rad += $rs->fields['jum_rad'];	
			
			$tpl->assignDynamic('row', array(
				'VNO'						=>	++$i,
				'VMRN'						=>	$this->get_medical_record_id($rs->fields['pid']),
				'VNAME'						=>	$rs->fields['nama'],
				'VNO REG'  					=>	$rs->fields['no_reg'],
				'VLAB'						=>	$rs->fields['jum_lab'],
				'VRAD'						=>  $rs->fields['jum_rad'],
				'VTREATMENT'				=>	$treat,
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
				
		$tpl->assign(array(
			'VTOTAL_LAB'	=> $total_sel_lab,
			'VTOTAL_RAD'	=> $total_sel_rad,
			'tgl1'			=>	$tgl1,
			'tgl2'			=>	$tgl2,
			'PERIODA'		=>	$base->getlang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'vtot_pasien'		=> $vtot_pasien,
			'NO REG'			=> $base->getLang('No Reg'),
			'DOCTOR'			=> $base->getLang('Dokter'),
			'ORDER DATE'		=> $base->getLang('Tgl Order'),
			'ORDER'				=> $base->getLang('Order'),
			'Tampil'			=> $base->getLang('Tampil'),
			'MRN'				=> $base->getLang('No.RM'),
			'NAME'				=> $base->getLang('Nama'),
			'TREATMENT' 		=> $base->getLang('Tindakan'),
			'TREATMENT DATE' 	=> $base->getLang('Tanggal Tindakan'),
			'REGISTRATION NO.'  => $base->getLang('no.registrasi'),
			'UNIT / DEPARTMENT' => $base->getLang('Unit / Departemen'),
			'TIME'				=> $base->getLang('Jam Masuk'),
			'Tutup'				=> $base->getLang('Tutup'),
			'SAVE_TO_EXCEL'		=> $save_to_excel,
			'TIPE'				=> $tipe,
			'ALL'				=> $base->getLang('semua'),
			'LAB'				=> $base->getLang('Laboratory'),
			'RAD'				=> $base->getLang('Radiologi'),
			'JUDUL'		        => $base->getLang('Laporan Pasien Inap Yang Order Laboratorium/Radiologi'), 
			'SID'				=> MYSID,
			
		));
				
		$this->tpl=$tpl;
	}/*}}}*/

	function sub_list_lap_ugd ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('list_lap_ugd_new.html');

		$is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        if ($is_excel == 'yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=list_lap_ugd_new.xls');
            $tpl = $base->_get_tpl('list_lap_ugd_new_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print == 'yes')
            $tpl = $base->_get_tpl('list_lap_ugd_new_prn.html');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('bln');
        $y = $this->get_var('y', date('Y'));
        $did = $this->get_var('did');
        $bulan = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
        for ($i = 1; $i <= 12; $i++) {
            $tpl->assignDynamic('bln', array(
                'VBLN'  => $bulan[$i],
            ));

            $tpl->parseConcatDynamic('bln');
        }

        $data[1] = 'Kunjungan UGD';
        $data[2] = 'Rawat Inap';
        $data[3] = 'Rawat Jalan';
        $data[4] = 'True Emergency';
        $data[5] = 'False Emergency';
        $data[6] = 'Kasus Bedah';
        $data[7] = 'Kasus Non Bedah';
        $data[8] = 'Pasien Rujuk';
        $data[9] = 'DOA (Death On Arrival)';
        $data[10] = 'Meninggal Di UGD';
        $data[11] = 'Jumlah Pasien UGD Berdasarkan Penjamin Lain';
        $data[12] = 'Jumlah Pasien UGD Berdasarkan BPJS';
        $data[13] = 'Jumlah Pasien UGD Berdasarkan KPS';
        $data[14] = 'Jumlah Pasien UGD Umum atau Pribadi';
        $data[15] = 'Jenis Kasus : Kecelakaan';

        $addSQL = '';
        if ($did)
        	$addSQL .= ' AND a.current_dept_nr = '.$did;

        $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
        $ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");

        $sql = "SELECT a.did, b.thn, b.bln, b.jml, b.rajal, b.ranap, b.true_e, b.false_e, b.bedah, b.non_bedah, b.rujuk, b.doa, b.dead, b.firm, b.bpjs, b.kps, b.umum, b.kecelakaan
				FROM department a
				LEFT JOIN (SELECT a.current_dept_nr, DATE_PART('MONTH', a.reg_date) AS bln, DATE_PART('YEAR', a.reg_date) AS thn, COUNT(a.regpid) AS jml,
						COUNT(CASE WHEN a.reg_status = 'sembuh' OR a.reg_status = 'pulang_paksa' OR a.reg_status = 'tidak_tahu' OR a.reg_status = 'normal' THEN a.regpid END) AS rajal,
				        COUNT(CASE WHEN a.reg_status = 'inpatient' THEN a.regpid END) AS ranap,
				        COUNT(CASE WHEN a.emg_type = 'Darurat' OR a.emg_type = 'Gawat Darurat' OR a.emg_type = 'True Emergency' THEN a.regpid END) AS true_e,
				        COUNT(CASE WHEN a.emg_type = 'Gawat Tidak Darurat' OR a.emg_type = 'Darurat Tidak Gawat' OR a.emg_type = 'False Emergency' OR a.emg_type = 'Tidak Darurat' THEN a.regpid END) AS false_e,
				        COUNT(CASE WHEN a.illnes_category = '1' THEN a.regpid END) AS bedah,
				        COUNT(CASE WHEN a.illnes_category = '2' THEN a.regpid END) AS non_bedah,
				        COUNT(CASE WHEN a.reg_status = 'rujuk' THEN a.regpid END) AS rujuk,
					COUNT(CASE WHEN a.reg_status = 'dead' AND LOWER(a.js_kematian) = 'doa' THEN a.regpid END) AS doa,
				        COUNT(CASE WHEN a.reg_status = 'dead' AND COALESCE(a.keadaan_keluar, '') IN ('', '4', '5') AND LOWER(COALESCE(a.js_kematian, 'dnr')) = 'dnr' THEN a.regpid END) AS dead,
				        --COUNT(CASE WHEN a.keadaan_keluar = '4' THEN a.regpid END) AS doa,
				        --COUNT(CASE WHEN a.keadaan_keluar = '5' THEN a.regpid END) AS dnr,
				        --COUNT(CASE WHEN b.doa = 't' THEN b.regpid END) AS doa,
				        --COUNT(CASE WHEN a.reg_status = 'dead' THEN a.regpid END) AS dead,
				        COUNT(CASE WHEN COALESCE(a.ifirm_id, 0) > 0 AND a.ifirm_id NOT IN ($ifirm_jaspel_bpjs) THEN a.regpid END) AS firm,
				        COUNT(CASE WHEN a.ifirm_id = $ifirm_bpjs THEN a.regpid END) AS bpjs,
				        COUNT(CASE WHEN a.ifirm_id = 6961 THEN a.regpid END) AS kps,
				        COUNT(CASE WHEN COALESCE(a.ifirm_id, 0) = 0 THEN a.regpid END) AS umum,
				        COUNT(CASE WHEN COALESCE(a.reg_reason,0)= 1 THEN a.regpid END) as kecelakaan
				    FROM regpatient a
				    LEFT JOIN patient_igd_triage_pengkajian b ON a.regpid = b.regpid
				    WHERE a.is_discharged = 't' AND DATE_PART('YEAR', a.reg_date) = $y $addSQL
				    GROUP BY a.current_dept_nr, bln, thn) b ON a.did = b.current_dept_nr
				WHERE a.dept_code IN ('ugd', 'ponek')";
		$rs = $base->dbQuery($sql);


		//echo "<pre>".$sql."</pre>";
		$record = array();
		while (!$rs->EOF) {
			$record[1][$rs->fields['bln']] += $rs->fields['jml'];
			$record[2][$rs->fields['bln']] += $rs->fields['ranap'];
			$record[3][$rs->fields['bln']] += $rs->fields['rajal'];
			$record[4][$rs->fields['bln']] += $rs->fields['true_e'];
			$record[5][$rs->fields['bln']] += $rs->fields['false_e'];
			$record[6][$rs->fields['bln']] += $rs->fields['bedah'];
			$record[7][$rs->fields['bln']] += $rs->fields['non_bedah'];
			$record[8][$rs->fields['bln']] += $rs->fields['rujuk'];
			$record[9][$rs->fields['bln']] += $rs->fields['doa'];
			$record[10][$rs->fields['bln']] += $rs->fields['dead'];
			$record[11][$rs->fields['bln']] += $rs->fields['firm'];
			$record[12][$rs->fields['bln']] += $rs->fields['bpjs'];
			$record[13][$rs->fields['bln']] += $rs->fields['kps'];
			$record[14][$rs->fields['bln']] += $rs->fields['umum'];
			$record[15][$rs->fields['bln']] += $rs->fields['kecelakaan'];

			$rs->MoveNext();
		}

        $tpl->defineDynamicBlock('row');
        $no = 1;
        foreach ($data as $k => $uraian) {
        	for ($i = 1; $i <= 12; $i++) {
        		$jumlah = $record[$k][$i] > 0 ? $record[$k][$i] : 0;
        		$td_bln .= '<td align="center">'.$jumlah.'</td>';

        		$tot_bln += $jumlah;
        	}

        	$tpl->assignDynamic('row', array(
	            'VNO'  	=> $no++,
	            'VURAI'	=> $uraian,
	            'VJML'  => $td_bln,
	            'VTOT'  => $tot_bln,
	            'VKET'  => $keterangan,
	        ));

	        $td_bln = $tot_bln = '';

	        $tpl->parseConcatDynamic('row');
        }

        $sqld = "SELECT name_formal, did FROM department WHERE dept_code IN ('ugd', 'ponek') ORDER BY name_formal";
        $rsd = $base->dbQuery($sqld);

        $this->_infors($base, $tpl);
		$tpl->assign(array(
			'TITLE'		=> $base->getLang('Laporan Pasien UGD'),
			'PERIODE'   => $base->getLang('Periode'),
            'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
            'VTHN'      => $y,
            'DEPT'   	=> $base->getLang('Departement'),
            'CBDEPT'	=> $rsd->GetMenu2('did', $did, true, false, 0, 'class="textbox" id="did"'),
            'VDEPT'		=> $did ? $base->dbGetOne("SELECT name_formal FROM department WHERE did = ".$did) : "ALL",
            'VIEW'      => $base->getLang('View'),
			'URAI'		=> $base->getLang('Uraian Kerja'),
			'BLN'		=> $base->getLang('Bulan'),
			'TOT'		=> $base->getLang('Total'),
			'KET'		=> $base->getLang('Keterangan'),
			'SID'		=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/
}
?>
