<?php

loadClass('dateparse');
class report_bill_uncheck extends report
{
	var $tpl = "";
	var $modname = "Report Registration Cancel";
	var $errormsg="";
	
	function report_bill_uncheck(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("report_bill_uncheck: base class not loaded");
    $this->modules();
    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report_bill_uncheck: no submenu '$submen\u' function");
    return $this;
	}

 	function sub_report_bill_uncheck($base)
	{
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $is_excel = $this->get_var('is_excel');
		
		if ($is_excel == 1) 
		{
			$tpl=$base->_get_tpl('report_bill_uncheck_xls.html');
			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_bill_uncheck_'.$row.'.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_bill_uncheck.html');
		}
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);	
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
		
		$addsql = '';
		$vpid_pasien 	= $this->get_var('pid_pasien');
		if($vpid_pasien!='') $addsql .= " AND b.pid = $vpid_pasien ";
		
		$vnama_pasien 	= $this->get_var('nama_pasien');
		if($vnama_pasien!='') $addsql .= " AND UPPER(p.name_real) LIKE '%".strtoupper($vnama_pasien)."%' ";
		
		$vnoreg_pasien 	= $this->get_var('noreg_pasien');
		if($vnoreg_pasien!='') $addsql .= " AND b.no_reg = '".$vnoreg_pasien."' ";

		$header_print = $this->temp_kop_surat($base);
                $header_excel = $this->temp_kop_excel($base);
                $tpl->assign(array(
                        'header_print' => ($is_excel != 1) ? $header_print : '',
			'header_excel' => ($is_excel == 1) ? $header_excel : '',
			'PERIODE' => 'Periode : '.$start.' s/d '.$end,
                ));
		
        $tpl->assign(array(
		'tgl1' => $start,
		'tgl2' => $end,
		'vpid_pasien'	=> $vpid_pasien,
		'vnama_pasien'	=> $vnama_pasien,
		'vnoreg_pasien'	=> $vnoreg_pasien,
		));	
        		
		$sql = "select  a.create_time as uncheck_date,
					   get_name(a.create_id) as user,
					   get_name(b.pid) as nama,
					   a.amount,
					   a.numcount,
					   a.description,
					   get_doctor_name(b.doctor_id) as doctor,
					   a.note,
					   get_department_name(b.current_dept_nr) as dept,
					   b.reg_date as reg_date,
					   format_rm(b.pid) as mrn
				from uncheck_bill_patient_row a, regpatient b left join person p on b.pid = p.pid 
				where a.regpid = b.regpid
				  AND date(a.create_time) between date('$start') and date('$end')
				  $addsql 
				";
		if ($is_excel == 1) 
		{
			$rs = $base->dbQuery($sql);
		}else{
			
			$p = new TeraNavbar($base,'row');
			$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
	
			$l= "";
			$links = $p->getlinks("all","on");
			if(count($links) > 0)
			{
			  for ($y = 0; $y < count($links); $y++)
			  {
				$l .= $links[$y] ."&nbsp;&nbsp;"; 
			  }
			  $tpl->assign('PREVNEXT',$l);
			}
			else
			{
			  $tpl->assign('PREVNEXT','');
			}
		}
		
		if($rs->EOF) $tpl->assign('row','<tr><td colspan=12>'.$base->getLang('Data Tidak Ada').'</td></tr>');
		else {
			$vtotal = 0;
			$i = 1+($this->get_var('row')*$base->kcfg['maxnum']);
			while(!$rs->EOF) 
			{
				$date = explode(' ', $rs->fields['reg_date']);				
				$time_x = explode(':', $date[1]);
				$time1 = $time_x[0].':'.$time_x[1];
				$adm_date = $dp->dbtstamp2string($date[0]);
				
				$date = explode(' ', $rs->fields['uncheck_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$uncheck_date = $dp->dbtstamp2string($date[0]);
				
				if($rs->fields['mrn']!='0') {
					$mrn = $rs->fields['mrn'];
					$nama = $rs->fields['nama'];
				} else {
					$mrn = $this->get_medical_record_id($rs->fields['mrn']);
					$nama = ($rs->fields['mrn']==0)?$rs->fields['nama_bebas']:$rs->fields['nama'];
				}
				
				$tpl->assignDynamic('row', array(
				'VNO'			=>	$i++,
				'VMRN'			=>	$mrn,
				'VNAME'			=>	$nama,
				'VADMDATE'		=>	$adm_date.' - '.$time1,	
				'VUNCHECKDATE'	=>	$uncheck_date.' - '.$time,
				'VWARD'			=>	$rs->fields['dept'],
				'VDOCTOR'		=>  $rs->fields['doctor'],
				'VDESC'			=>  $rs->fields['note'],
				'VAMOUNT'		=>	$rs->fields['amount'],
				'VQTY'			=>	$rs->fields['numcount'],
				'VITEM'			=>	$rs->fields['description'],
				'VUSER'			=>	$rs->fields['user'],
				));
				
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
	
		$save_to_excel = '<input class="btn btn-default" type="button" value = "Excel" onClick="window.location.replace(\'?mod=report_bill_uncheck&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
		'JUDUL'		    =>	$base->getLang('Laporan Uncheck Bill'),
		'PERIODA'		=>	$base->getLang('Periode'),
		'norm'			=>	$base->getLang('No. RM'),
		'nama'			=>	$base->getLang('Nama Pasien'),
		'noreg'			=>	$base->getLang('No. Registrasi'),
		'nobill'		=>	$base->getLang('No. Bill'),
		
		'DESC'			=>	$base->getLang('Note'),
		'Tampil'		=>	$base->getLang('Tampil'),
		'MRN'			=>	$base->getLang('No.RM'),
		'NAME'			=>	$base->getLang('Nama'),
		'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
		'TIME'			=>	$base->getLang('Jam Masuk'),
		'Tutup'			=>	$base->getLang('Tutup'),
		'SAVE_TO_EXCEL'	=>	$save_to_excel,
		'TIPE'			=>	$tipe,
		'SID'			=>	MYSID,
		'NO'			=>	$base->getLang('No'),
		'USER'			=> 	$base->getLang('User'),
		'CANCEL DATE'	=>	$base->getLang('Tgl. Cancel'),
		'DETAIL'		=> 	$base->getLang('Detail'),

		));
		
		$this->tpl=$tpl;	
	}
	
	function sub_cancel_bill_view($base)
	{
		$cbphid = $this->get_var('cbphid');
		
		$tpl = $base->_get_tpl('detail_cancel_bill.html');
		$tpl->defineDynamicBlock('row');
		
		$dp = new dateparse;
		
		$tpl->assign(array(
			'Tagihan Pasien'=> $base->getLang('Tagihan Pasien'),
			'Tindakan'	=> $base->getLang('Tindakan'),
			'Tanggal'	=> $base->getLang('Tanggal'),
			'Jumlah'	=> $base->getLang('Jumlah'),
			'Harga Satuan'=> $base->getLang('Harga Satuan'),
			'Harga'		=> $base->getLang('Harga SubTotal'),
			'Potongan'	=> $base->getLang('Discount'),
			'Wajib Bayar' => $base->getLang('Wajib Bayar'),
		));
		
	
		$sql = "select b.title,b.description,b.amount,b.numcount,b.discount,c.hdrname,b.input_date,b.bphid
				from cancel_bill_patient_header a,cancel_bill_patient_row b,bill_patient_header c
				where
					 a.cbphid = b.cbphid
					 and b.bphid = c.bphid
					 and b.bphid  <> 39
					 and a.cbphid = " . $cbphid ." order by b.bphid";
					
		$rs = $rs2 = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr><td>Data Tidak Ditemukan</td></tr>');
		}
		$no = 1;
		
		while(!$rs->EOF)
		{
		
			// HEADER name
			if($curr_bphid2 != $rs2->fields['bphid'])
			{
				$curr_bphid2 = $rs2->fields['bphid'];
			}
			if($curr_bphid != $rs->fields['bphid'])
			{
				$curr_bphid = $rs->fields['bphid'];
				$hdrname = '<tr bgcolor="#DADDDF"><td colspan="10" height="20px" valign="bottom"><strong>'.$rs->fields['hdrname'].'</strong></td></tr>';
			}
			else
				$hdrname = "";
			
			$jum			= $rs->fields['numcount'];
			$harga_satuan 	= ($rs->fields['amount']+$rs->fields['discount'])/$rs->fields['numcount'];
			$amount 		= $rs->fields['amount']+$rs->fields['discount'];
			$pot			= $rs->fields['discount'];
			$bayar			= $rs->fields['amount'];
						
			//TOTAL
			$tot_harga	+= $harga_satuan;
			$tot_pot   	+= $pot;
			$tot_bayar 	+= $bayar;
			$tot_amount += $amount;
			
			
			$rs2->movenext();
								
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VBPRID'	=> $rs->fields['bprid'],
				'VHDRNAME'	=> $hdrname,
				'VDATE'		=> $dp->dbtstamp2stringlong($rs->fields['input_date']," "),
				'VTINDAKAN'	=> $rs->fields['description'],
				'VHARGA'	=> $this->format_money2($base,$harga_satuan),
				'VHARGA_ALL'=> $this->format_money2($base,$amount),
				'VJUM'		=> round($jum,0),
				'VPOT'		=> $this->format_money2($base,$pot),
				'VBAYAR'	=> $this->format_money2($base,$bayar),
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}
			
		$tpl->assign(array(
			'VTOT_HARGA_ALL'=> $this->format_money($base,$tot_amount),
			'VTOT_POT'		=> $this->format_money2($base,$tot_pot),
			'VTOT_BAYAR'	=> $this->format_money2($base,$tot_bayar),
		));
		
		$this->tpl=$tpl;	
	}
	
}
?>
