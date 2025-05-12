<?php

loadClass('dateparse');
class report_bill_cancel extends report
{
	var $tpl = "";
	var $modname = "Report Registration Cancel";
	var $errormsg="";
	
	function report_bill_cancel(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("report_bill_cancel: base class not loaded");
    $this->modules();
    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report_bill_cancel: no submenu '$submen\u' function");
    return $this;
	}

 	function sub_report_bill_cancel($base)
	{
		$is_excel = $this->get_var('is_excel');
		$rawat = $this->get_var('rawat','semua');
		
		if ($is_excel == 1) 
		{
			$tpl=$base->_get_tpl('report_bill_cancel_xls.html');
			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_bill_cancel_'.$row.'.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_bill_cancel.html');
		}
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);	
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));	
        
		if($rawat=='inap')
			$sqlfil = " AND b.is_inpatient = 't' ";
		if($rawat=='jalan')
			$sqlfil = " AND b.is_inpatient = 'f' ";
		/*		
		$sql = "
						select a.cbphid,a.create_time as cancel_date,
							   get_name(a.create_id) as user,
							   get_name(b.pid) as nama,
							   get_doctor_name(b.doctor_id) as doctor,
							   a.note,
							   get_department_name(b.current_dept_nr) as dept,
							   b.reg_date as reg_date,
							   format_rm(b.pid) as mrn, a.bill_no, a.bill_type
						from cancel_bill_patient_header a, regpatient b
						where a.regpid = b.regpid ".$sqlfil."
							AND date(a.create_time) BETWEEN date('$start') and date('$end')
						ORDER BY a.bill_type, a.bill_no";*/
        //icep 140613
        $sql = "
		select a.regpid,b.pid,a.cbphid,a.create_time as cancel_date,
               get_name(a.create_id) as user,
               (CASE WHEN b.pid IS NULL THEN
               get_name(c.pid)
               WHEN b.pid=0 THEN
               b.nama_bebas || ' (OTC)'
               ELSE
               get_name(b.pid) END) as nama,
               (CASE WHEN b.pid IS NULL THEN 
               get_doctor_name(c.doctor_id)
               ELSE
               get_doctor_name(b.doctor_id)
               END) as doctor,
               a.note,
               (CASE WHEN b.pid IS NULL THEN 
               get_department_name(c.did)
               ELSE
               get_department_name(b.current_dept_nr)
               END) as dept,
               (CASE WHEN b.pid IS NULL THEN 
               c.reg_date
               ELSE
               b.reg_date
               END) as reg_date,
               (CASE WHEN b.pid IS NULL THEN 
               format_rm(c.pid) 
               ELSE
               format_rm(b.pid) 
               END) as mrn, a.bill_no, a.bill_type,
               -- add icep
               CASE WHEN a.no_reg <>'' THEN a.no_reg ELSE b.no_reg END as no_reg --ngambil ke a karena pernah kejadian di b nya udah gak ada
               ,(CASE WHEN b.pid <> 0 THEN get_name(b.pid) ELSE
                    CASE WHEN (b.nama_bebas = '' OR b.nama_bebas IS NULL) THEN a.nama_pasien ELSE b.nama_bebas END
               END)as nama_pasien
        from cancel_bill_patient_header a left join regpatient b on a.regpid = b.regpid
        left join regcancel c on a.regpid = c.regpid
		where  date(a.create_time) BETWEEN date('$start') and date('$end') ".$sqlfil."
		ORDER BY a.bill_type, a.bill_no";
		$rs = $base->dbQuery($sql);
		
				
		if($rs->EOF) $tpl->assign('row','<tr><td colspan="12">'.$base->getLang('Data Tidak Ada').'</td></tr>');
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
				$date = explode(' ', $rs->fields['reg_date']);				
				$time_x = explode(':', $date[1]);
				$time1 = $time_x[0].':'.$time_x[1];
				$adm_date = $dp->dbtstamp2string($date[0]);
				
				$date = explode(' ', $rs->fields['cancel_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$cancel_date = $dp->dbtstamp2string($date[0]);
				
				if($rs->fields['mrn']!='0') {
					$mrn = $rs->fields['mrn'];
					//$nama = $rs->fields['nama'];
				} else {
					$mrn = $this->get_medical_record_id($rs->fields['mrn']);
					//$nama = ($rs->fields['mrn']==0)?$rs->fields['nama_bebas']:$rs->fields['nama'];
				}
                $nama = $rs->fields['nama_pasien']; //icep
				
				$detail = '[<a href="?mod=report_bill_cancel_view&cbphid='.$rs->fields['cbphid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'viewcancel\',\'1000\',\'500\',\'yes\');return false;" enable>'.$base->getLang('detail').'</a>]';
				
				$tpl->assignDynamic('row', array(
					'VNO'			=>	$i++,
					'VMRN'			=>	$mrn,
					'VNAME'			=>	$nama,
					'VADMDATE'		=>	$adm_date.' - '.$time1,	
					'VCANCELDATE'	=>	$cancel_date.' - '.$time,
					'VWARD'			=>	$rs->fields['dept'],
					'VDOCTOR'		=>  $rs->fields['doctor'],
					'VDESC'			=>  $rs->fields['note'],
					'VUSER'			=>	$rs->fields['user'],
					'VBILLNO'		=>  ($rs->fields['bill_type']=='') ? '-' : $rs->fields['bill_type'].'-'.str_pad($rs->fields('bill_no'),8,"0", STR_PAD_LEFT),
					'UDETAIL'		=> 	$detail,
                    'VNOREG'        =>  $rs->fields['no_reg'],
				));
				
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}

		$save_to_excel = '<input class="btn btn-default" type="button" value="Excel" onClick="window.location.replace(\'?mod=report_bill_cancel&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&'.MYSID.'\');" />';

		$tpl->assign(array(
            'JUDUL'		    =>	$base->getLang('Laporan Cancel Bill'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'DESC'			=>	$base->getLang('Note'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'TIME'			=>	$base->getLang('Jam Masuk'),
			'Tutup'			=>	$base->getLang('Tutup'),
			'RAWAT'			=>	$base->getLang('Rawat'),
			'Semua'			=>	$base->getLang('Semua'),
			'Rawat Inap'	=>	$base->getLang('Rawat Inap'),
			'Rawat Jalan'	=>	$base->getLang('Rawat Jalan'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'			=>	$tipe,
			'SID'			=>	MYSID,
			'NO'			=>	$base->getLang('No'),
			'USER'			=> 	$base->getLang('User'),
			'CANCEL DATE'	=>	$base->getLang('Tgl. Cancel'),
			'DETAIL'		=> 	$base->getLang('Detail'),
			'CHKALL'		=> ($rawat=='semua') ? 'checked' : '',
			'CHKIP'			=> ($rawat=='inap') ? 'checked' : '',
			'CHKOP'			=> ($rawat=='jalan') ? 'checked' : '',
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
            'Tutup'=> $base->getLang('Tutup'),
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
		//echo $sql;			
		$rs = $base->dbQuery($sql);
		$rs2 = $base->dbQuery($sql);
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
	
	function sub_report_bill_cancel_payment_baruuuu($base)
	{
		#$base->db->debug=true;
        $is_excel = $this->get_var('is_excel');
		$tpl=$base->_get_tpl('report_bill_cancel_payment.html');
		if ($is_excel == 1) {
			$tpl=$base->_get_tpl('report_bill_cancel_payment_excel.html');
			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_cancel_payment.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/cetak.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign(array(
					'STYLE.CSS'			=> $css
				));			
		} 
		
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_optionss($base,$tpl);		
		//echo "'{$dt['start']}'";
		$sql = "SELECT DISTINCT d.name_real as paid_user, e.name_real as bill_oleh,
										(CASE WHEN a.paid_by = '' or a.paid_by IS NULL THEN
														(CASE WHEN b.pid = 0 THEN
																	b.nama_bebas
														ELSE			
																	c.name_real	
														END)
										 ELSE
										 				a.paid_by
										 END) as bayar_oleh,
										 b.pid as pasien_id,
										 (CASE WHEN b.pid = 0 THEN
														b.nama_bebas
											ELSE			
														c.name_real	
											END) as nama_pasien,
											f.name_real as cancel_user,
											g.note
						FROM cancel_payment a,regpatient b, person c, person d, person e, person f, cancel_bill_patient_header g
						where a.regpid = b.regpid 
									AND b.regpid = g.regpid
									AND b.pid = c.pid
									AND a.paid_user = d.pid
									AND a.bill_user = e.pid
									AND a.create_id = f.pid
									AND date(a.tanggal) >= '{$dt['start']}'
									AND date(a.tanggal) <= '{$dt['end']}'
							";
        // sql closed by Icep 25 Juli 2011
        /*
		$sql = "SELECT a.create_time as tgl_cancel, b.name_real as cancel_oleh,
									 a.bill_no, a.pay_date, c.name_real as bill_user, d.no_reg,
									 e.pid, (CASE WHEN b.pid = 0 THEN d.nama_bebas ELSE	e.name_real	END) as nama_pasien, 
									 a.pay_date, a.paid_id, f.name_real as user_bayar, a.bill_type, a.note,
									 (CASE WHEN a.pay_type = 1 THEN 'Cash'
									 WHEN a.pay_type = 2 THEN 'Credit Card'
									 WHEN a.pay_type = 3 THEN 'Asuransi'
									 WHEN a.pay_type = 4 THEN 'Company'
									 WHEN a.pay_type = 5 THEN 'Uang Muka'
									 WHEN a.pay_type = 6 THEN 'All Discount'
									 WHEN a.pay_type = 7 THEN 'Transfer'
									 WHEN a.pay_type = 8 THEN 'Balikin uang muka dgn kartu kredit'
									 WHEN a.pay_type = 9 THEN 'Deposit via CC'
									 ELSE 'Retur' END) as pay_type, a.cc_number, a.amount
						FROM cancel_payment a, person b, person c, regpatient d, person e, person f
						WHERE a.create_id = b.pid AND a.paid_id = c.pid AND 
									a.regpid = d.regpid AND d.pid = e.pid AND a.paid_id = f.pid AND 
									date(a.create_time) >= '{$dt['start']}' AND date(a.create_time) <= '{$dt['end']}'
						ORDER BY a.create_time";
        */ 
        //new query by Icep dari kang gunab 25 juli 2011             
        $sql = "SELECT a.create_time as tgl_cancel, b.name_real as cancel_oleh,h.name_real as auth_oleh,
                        a.bill_no, a.pay_date, c.name_real as bill_user, d.no_reg,
                        e.pid, (CASE WHEN b.pid = 0 THEN d.nama_bebas ELSE    e.name_real    END) as nama_pasien,
                        a.pay_date, a.paid_id, f.name_real as user_bayar, a.bill_type, a.note,
                             (CASE WHEN a.pay_type = 1 THEN 'Cash'
                             WHEN a.pay_type = 2 THEN 'Credit Card'
                             WHEN a.pay_type = 3 THEN 'Asuransi'
                             WHEN a.pay_type = 4 THEN 'Company'
                             WHEN a.pay_type = 5 THEN 'Uang Muka'
                             WHEN a.pay_type = 6 THEN 'All Discount'
                             WHEN a.pay_type = 7 THEN 'Transfer'
                             WHEN a.pay_type = 8 THEN 'Balikin uang muka dgn kartu kredit'
                             WHEN a.pay_type = 9 THEN 'Deposit via CC'
                                     ELSE 'Retur' END) as pay_type, a.cc_number, a.amount
                        FROM cancel_payment a, person b, person c, regpatient d, person e, person f, auth_history g, person h
                        WHERE a.create_id = b.pid AND a.paid_id = c.pid AND h.pid=g.autid AND
                            a.regpid = d.regpid AND d.pid = e.pid AND a.paid_id = f.pid
                            AND (SELECT replace(myarray[i],'bpid','') as element
                            FROM  (select string_to_array(g.description,'_') AS myarray) as foo
                            CROSS JOIN generate_series(1, 4) As i
                            WHERE myarray[i] LIKE 'bpid%')::INTEGER = a.bpid
                            AND
                            date(a.create_time) >= '{$dt['start']}' AND date(a.create_time) <= '{$dt['end']}'
                        ORDER BY a.create_time ";
		$rs = $base->dbQuery($sql);
		
				
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{				
				$tpl->assignDynamic('row', array(
						'VNO'				=> $i++,
						'VTGLCANCEL'		=> $dp->dbtstamp2stringlong($rs->fields['tgl_cancel']),
						'VCANCELOLEH'		=> $rs->fields['cancel_oleh'],
                        'VOTORISASIOLEH'	=> $rs->fields['auth_oleh'], // nambah ku Icep 25Juli 2011
						'VBILLNO'			=> $rs->fields['bill_type']."-".str_pad($rs->fields('bill_no'),6,"0", STR_PAD_LEFT),
						'VTGLBILL'			=> $dp->dbtstamp2stringlong($rs->fields['pay_date']),
						'VBILLOLEH'			=> $rs->fields['bill_user'],
						'VNOREG'			=> $rs->fields['no_reg'],
						'VMRN'				=> $this->get_medical_record_id($rs->fields['pid']),
						'VNAME'				=> $rs->fields['nama_pasien'],
						'VTGLBAYAR'			=> $rs->fields['pay_date'],
						'VBAYAROLEH'		=> $rs->fields['paid_by'],
						'VBAYARUSER'		=> $rs->fields['user_bayar'],
						'VTIPEBAYAR'		=> $rs->fields['pay_type']." ".$rs->fields['cc_number'],
						'VALASAN'			=> $rs->fields['note'],
						'VAMOUNT'			=> $rs->fields['amount'],
				));
				
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print.php?mod=report_bill_cancel_payment&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'NO'			=> 'NO',
			'TGLCANCEL'		=> $base->getLang('Tanggal Cancel'),
			'CANCELOLEH'	=> $base->getLang('Cancel Oleh'),
            'OTORISASIOLEH' => $base->getLang('Otorisasi Oleh'), // nambahku Icep 25 Juli 2011
			'BILLNO'		=> $base->getLang('Bill No.'),
			'TGLBILL'		=> $base->getLang('Tanggal Bill'),
			'BILLOLEH'		=> $base->getLang('Bill User'),
			'NOREG'			=> $base->getLang('No. Reg'),
			'MRN'			=> $base->getLang('No. Rm'),
			'NAME'			=> $base->getLang('Nama Pasien'),
			'TGLBAYAR'		=> $base->getLang('Tanggal bayar'),
			'BAYAROLEH'		=> $base->getLang('Bayar Oleh'),
			'BAYARUSER'		=> $base->getLang('User Bayar'),
			'TIPEBAYAR'		=> $base->getLang('Tipe Bayar'),
			'AMOUNT'				=> $base->getLang('Jumlah'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'PERIODA'=>	$base->getLang('Periode'),
			'Tampil'=>	$base->getLang('Tampil'),
			'Tutup'=>	$base->getLang('Tutup'),
			'ALASAN'=>  $base->getLang('Alasan'),
			'TGLS'	=>  $dp->dbtstamp2string($dt['start']),
			'TGLE'	=>  $dp->dbtstamp2string($dt['end']),
		));
		
		$this->tpl=$tpl;	
	}
	
	function sub_report_bill_cancel_payment($base)
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug=true;
        $is_excel = $this->get_var('is_excel');
		$tpl=$base->_get_tpl('report_bill_cancel_payment.html');
		if ($is_excel == 1) {
			$tpl=$base->_get_tpl('report_bill_cancel_payment_excel.html');
			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_cancel_payment.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/cetak.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign(array(
					'STYLE.CSS'			=> $css
				));			
		} 
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_optionss($base,$tpl);	
		/* comment by zuly biar ga bingung
		$sql = "SELECT DISTINCT d.name_real as paid_user, e.name_real as bill_oleh,
										(CASE WHEN a.paid_by = '' or a.paid_by IS NULL THEN
														(CASE WHEN b.pid = 0 THEN
																	b.nama_bebas
														ELSE			
																	c.name_real	
														END)
										 ELSE
										 				a.paid_by
										 END) as bayar_oleh,
										 b.pid as pasien_id,
										 (CASE WHEN b.pid = 0 THEN
														b.nama_bebas
											ELSE			
														c.name_real	
											END) as nama_pasien,
											f.name_real as cancel_user,
											g.note
						FROM cancel_payment a,regpatient b, person c, person d, person e, person f, cancel_bill_patient_header g
						where a.regpid = b.regpid 
									AND b.regpid = g.regpid
									AND b.pid = c.pid
									AND a.paid_user = d.pid
									AND a.bill_user = e.pid
									AND a.create_id = f.pid
									AND date(a.tanggal) >= '{$dt['start']}'
									AND date(a.tanggal) <= '{$dt['end']}'
							";
		*/
        // sql closed by Icep 25 Juli 2011
        
		$sql = "SELECT a.create_time as tgl_cancel, b.name_real as cancel_oleh,
									 a.bill_no, a.pay_date, c.name_real as bill_user, d.no_reg,
									 e.pid, (CASE WHEN d.pid = 0 THEN d.nama_bebas ELSE	e.name_real	END) as nama_pasien, 
									 a.pay_date, a.paid_id, f.name_real as user_bayar, a.bill_type, a.note, a.bpid,
									 (CASE WHEN a.pay_type = 1 THEN 'Cash'
									 WHEN a.pay_type = 2 THEN 'Credit Card'
									 WHEN a.pay_type = 3 THEN 'Asuransi'
									 WHEN a.pay_type = 4 THEN 'Company'
									 WHEN a.pay_type = 5 THEN 'Uang Muka'
									 WHEN a.pay_type = 6 THEN 'All Discount'
									 WHEN a.pay_type = 7 THEN 'Transfer'
									 WHEN a.pay_type = 8 THEN 'Balikin uang muka dgn kartu kredit'
									 WHEN a.pay_type = 9 THEN 'Deposit via CC'
									 ELSE 'Retur' END) as pay_type, a.cc_number, a.amount
									 , coalesce(da.ifirm_name, 'UMUM') AS ifirm_name 
									 , coalesce(db.type_name, 'UMUM') AS ifirm_type
						FROM cancel_payment a, person b, person c, regpatient d
						LEFT JOIN insurance_firm da ON d.ifirm_id = da.ifirm_id
						LEFT JOIN firm_type db ON da.ftid = db.ftid, person e, person f
						WHERE a.create_id = b.pid AND a.paid_id = c.pid AND 
									a.regpid = d.regpid AND d.pid = e.pid AND a.paid_id = f.pid AND 
									date(a.create_time) >= '{$dt['start']}' AND date(a.create_time) <= '{$dt['end']}'
						ORDER BY a.create_time";
         
        //new query by Icep dari kang gunab 25 juli 2011             
        /*$sql = "SELECT a.create_time as tgl_cancel, b.name_real as cancel_oleh,h.name_real as auth_oleh,
                        a.bill_no, a.pay_date, c.name_real as bill_user, d.no_reg,
                        e.pid, (CASE WHEN b.pid = 0 THEN d.nama_bebas ELSE    e.name_real    END) as nama_pasien,
                        a.pay_date, a.paid_id, f.name_real as user_bayar, a.bill_type, a.note,
                             (CASE WHEN a.pay_type = 1 THEN 'Cash'
                             WHEN a.pay_type = 2 THEN 'Credit Card'
                             WHEN a.pay_type = 3 THEN 'Asuransi'
                             WHEN a.pay_type = 4 THEN 'Company'
                             WHEN a.pay_type = 5 THEN 'Uang Muka'
                             WHEN a.pay_type = 6 THEN 'All Discount'
                             WHEN a.pay_type = 7 THEN 'Transfer'
                             WHEN a.pay_type = 8 THEN 'Balikin uang muka dgn kartu kredit'
                             WHEN a.pay_type = 9 THEN 'Deposit via CC'
                                     ELSE 'Retur' END) as pay_type, a.cc_number, a.amount
                        FROM cancel_payment a, person b, person c, regpatient d, person e, person f, auth_history g, person h
                        WHERE a.create_id = b.pid AND a.paid_id = c.pid AND h.pid=g.autid AND
                            a.regpid = d.regpid AND d.pid = e.pid AND a.paid_id = f.pid
                            AND (SELECT replace(myarray[i],'bpid','') as element
                            FROM  (select string_to_array(g.description,'_') AS myarray) as foo
                            CROSS JOIN generate_series(1, 4) As i
                            WHERE myarray[i] LIKE 'bpid%')::INTEGER = a.bpid
                            AND
                            date(a.create_time) >= '{$dt['start']}' AND date(a.create_time) <= '{$dt['end']}'
                        ORDER BY a.create_time ";*/
		$rs = $base->dbQuery($sql);
		
			//echo "<pre>$sql</pre>";	
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{				
				/*$sq="select c.name_real from auth_history a, auth b, person c 
					where a.autgid=1 AND a.autid=b.autid AND c.pid=b.pid 
							AND (SELECT replace(myarray[i],'bpid','') as element FROM  (select string_to_array(a.description,'_') AS myarray) as foo
								CROSS JOIN generate_series(1, 4) As i
						WHERE myarray[i] LIKE 'bpid%')::VARCHAR = '".$rs->fields['bpid']."' LIMIT 1";*/
				$bpidd = $rs->fields['bpid'];
				$bpid = "bpid$bpidd";
				$sq ="SELECT c.name_real --,a.description ,split_part(split_part(a.description,'_',4),' ',1) AS bbb
						FROM auth_history a, auth b, person c 
						WHERE a.autgid=1 AND a.autid=b.autid AND c.pid=b.pid 
						AND split_part(split_part(a.description,'_',4),' ',1)='$bpid'";
				$autby=$base->dbGetOne($sq);
				//echo "<pre>$sq</pre>";
				$tpl->assignDynamic('row', array(
						'VNO'				=> $i++,
						'VTGLCANCEL'		=> $dp->dbtstamp2stringlong($rs->fields['tgl_cancel']),
						'VCANCELOLEH'		=> $rs->fields['cancel_oleh'],
            			'VOTORISASIOLEH'	=> $autby, // (nambah ku Icep 25Juli 2011) ganti ku rino 19april 2012
						'VBILLNO'			=> $rs->fields['bill_type']."-".str_pad($rs->fields('bill_no'),6,"0", STR_PAD_LEFT),
						'VTGLBILL'			=> $dp->dbtstamp2stringlong($rs->fields['pay_date']),
						'VBILLOLEH'			=> $rs->fields['bill_user'],
						'VNOREG'			=> $rs->fields['no_reg'],
						'VMRN'				=> $this->get_medical_record_id($rs->fields['pid']),
						'VNAME'				=> $rs->fields['nama_pasien'],
						'VTGLBAYAR'			=> $rs->fields['pay_date'],
						'VBAYAROLEH'		=> $rs->fields['paid_by'],
						'VBAYARUSER'		=> $rs->fields['user_bayar'],
						'VTIPEBAYAR'		=> $rs->fields['pay_type']." ".$rs->fields['cc_number'],
						'VALASAN'			=> $rs->fields['note'],
						'VAMOUNT'			=> $rs->fields['amount'],
						'VFIRM_NAME'	=> $rs->fields['ifirm_name'],
						'VFIRM_TYPE'	=> $rs->fields['ifirm_type'],
				));
				
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}

		$save_to_excel = '<input class="btn btn-default" type="button" value="Excel" onClick="window.location.replace(\'print.php?mod=report_bill_cancel_payment&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&'.MYSID.'\');" />';

		$tpl->assign(array(
			'NO'			=> 'NO',
			'TGLCANCEL'		=> $base->getLang('Tanggal Cancel'),
			'CANCELOLEH'	=> $base->getLang('Cancel Oleh'),
            'OTORISASIOLEH' => $base->getLang('Otorisasi Oleh'), // nambahku Icep 25 Juli 2011
			'BILLNO'		=> $base->getLang('Bill No.'),
			'TGLBILL'		=> $base->getLang('Tanggal Bill'),
			'BILLOLEH'		=> $base->getLang('Bill User'),
			'NOREG'			=> $base->getLang('No. Reg'),
			'MRN'			=> $base->getLang('No. Rm'),
			'NAME'			=> $base->getLang('Nama Pasien'),
			'TGLBAYAR'		=> $base->getLang('Tanggal bayar'),
			'BAYAROLEH'		=> $base->getLang('Bayar Oleh'),
			'BAYARUSER'		=> $base->getLang('User Bayar'),
			'TIPEBAYAR'		=> $base->getLang('Tipe Bayar'),
			'AMOUNT'				=> $base->getLang('Jumlah'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'PERIODA'=>	$base->getLang('Periode'),
			'Tampil'=>	$base->getLang('Tampil'),
			'Tutup'=>	$base->getLang('Tutup'),
			'ALASAN'=>  $base->getLang('Alasan'),
			'TGLS'	=>  $dp->dbtstamp2string($dt['start']),
			'TGLE'	=>  $dp->dbtstamp2string($dt['end']),
		));
		
		$this->tpl=$tpl;	
	}	
	
	function sub_report_bill_cancel_payment__asli($base)
	{
		$is_excel = $this->get_var('is_excel');
		$tpl=$base->_get_tpl('report_bill_cancel_payment.html');
		if ($is_excel == 1) {
			$tpl=$base->_get_tpl('report_bill_cancel_payment_excel.html');
			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_cancel_payment.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/cetak.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign(array(
					'STYLE.CSS'			=> $css
				));			
		} 
		
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);			
		$sql = "SELECT DISTINCT d.name_real as paid_user, e.name_real as bill_oleh,
										(CASE WHEN a.paid_by = '' or a.paid_by IS NULL THEN
														(CASE WHEN b.pid = 0 THEN
																	b.nama_bebas
														ELSE			
																	c.name_real	
														END)
										 ELSE
										 				a.paid_by
										 END) as bayar_oleh,
										 b.pid as pasien_id,
										 (CASE WHEN b.pid = 0 THEN
														b.nama_bebas
											ELSE			
														c.name_real	
											END) as nama_pasien,
											f.name_real as cancel_user,
											g.note
						FROM cancel_payment a,regpatient b, person c, person d, person e, person f, cancel_bill_patient_header g
						where a.regpid = b.regpid 
									AND b.regpid = g.regpid
									AND b.pid = c.pid
									AND a.paid_user = d.pid
									AND a.bill_user = e.pid
									AND a.create_id = f.pid
									AND date(a.tanggal) >= '{$dt['start']}'
									AND date(a.tanggal) <= '{$dt['end']}'
							";
		$sql = "SELECT a.create_time as tgl_cancel, b.name_real as cancel_oleh,
									 a.bill_no, a.pay_date, c.name_real as bill_user, d.no_reg,
									 e.pid, (CASE WHEN b.pid = 0 THEN d.nama_bebas ELSE	e.name_real	END) as nama_pasien, 
									 a.pay_date, a.paid_id, f.name_real as user_bayar, a.bill_type, a.note,
									 (CASE WHEN a.pay_type = 1 THEN 'Cash'
									 WHEN a.pay_type = 2 THEN 'Credit Card'
									 WHEN a.pay_type = 3 THEN 'Asuransi'
									 WHEN a.pay_type = 4 THEN 'Company'
									 WHEN a.pay_type = 5 THEN 'Uang Muka'
									 WHEN a.pay_type = 6 THEN 'All Discount'
									 WHEN a.pay_type = 7 THEN 'Transfer'
									 WHEN a.pay_type = 8 THEN 'Balikin uang muka dgn kartu kredit'
									 WHEN a.pay_type = 9 THEN 'Deposit via CC'
									 ELSE 'Retur' END) as pay_type, a.cc_number, a.amount
						FROM cancel_payment a, person b, person c, regpatient d, person e, person f
						WHERE a.create_id = b.pid AND a.paid_id = c.pid AND 
									a.regpid = d.regpid AND d.pid = e.pid AND a.paid_id = f.pid AND 
									date(a.create_time) >= '{$dt['start']}' AND date(a.create_time) <= '{$dt['end']}'
						ORDER BY a.create_time";
		$rs = $base->dbQuery($sql);
		
				
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{				
				$tpl->assignDynamic('row', array(
						'VNO'				=> $i++,
						'VTGLCANCEL'		=> $dp->dbtstamp2stringlong($rs->fields['tgl_cancel']),
						'VCANCELOLEH'		=> $rs->fields['cancel_oleh'],
						'VBILLNO'			=> $rs->fields['bill_type']."-".str_pad($rs->fields('bill_no'),6,"0", STR_PAD_LEFT),
						'VTGLBILL'			=> $dp->dbtstamp2stringlong($rs->fields['pay_date']),
						'VBILLOLEH'			=> $rs->fields['bill_user'],
						'VNOREG'			=> $rs->fields['no_reg'],
						'VMRN'				=> $this->get_medical_record_id($rs->fields['pid']),
						'VNAME'				=> $rs->fields['nama_pasien'],
						'VTGLBAYAR'			=> $rs->fields['pay_date'],
						'VBAYAROLEH'		=> $rs->fields['paid_by'],
						'VBAYARUSER'		=> $rs->fields['user_bayar'],
						'VTIPEBAYAR'		=> $rs->fields['pay_type']." ".$rs->fields['cc_number'],
						'VALASAN'			=> $rs->fields['note'],
						'VAMOUNT'			=> $rs->fields['amount'],
				));
				
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print.php?mod=report_bill_cancel_payment&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'NO'						=> 'NO',
			'TGLCANCEL'		=> $base->getLang('Tanggal Cancel'),
			'CANCELOLEH'		=> $base->getLang('Cancel Oleh'),
			'BILLNO'				=> $base->getLang('Bill No.'),
			'TGLBILL'			=> $base->getLang('Tanggal Bill'),
			'BILLOLEH'			=> $base->getLang('Bill User'),
			'NOREG'				=> $base->getLang('No. Reg'),
			'MRN'					=> $base->getLang('No. Rm'),
			'NAME'					=> $base->getLang('Nama Pasien'),
			'TGLBAYAR'			=> $base->getLang('Tanggal bayar'),
			'BAYAROLEH'		=> $base->getLang('Bayar Oleh'),
			'BAYARUSER'		=> $base->getLang('User Bayar'),
			'TIPEBAYAR'		=> $base->getLang('Tipe Bayar'),
			'AMOUNT'				=> $base->getLang('Jumlah'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'PERIODA'=>	$base->getLang('Periode'),
			'Tampil'=>	$base->getLang('Tampil'),
			'Tutup'=>	$base->getLang('Tutup'),
			'ALASAN'=>  $base->getLang('Alasan'),
			'TGLS'	=>  $dp->dbtstamp2string($dt['start']),
			'TGLE'	=>  $dp->dbtstamp2string($dt['end']),
		));
		
		$this->tpl=$tpl;	
	}
	
}
?>
